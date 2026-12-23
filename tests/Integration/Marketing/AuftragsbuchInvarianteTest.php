<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Account\NewsletterSubscription;
use App\Entity\AppWaitlistEntry;
use App\Entity\MarketingContact;
use App\Entity\User;
use App\Enum\AppPlatform;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Marketing\BrevoContactClient;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Repository\RepositoryFactory;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BF-185, Muster „Der Rückweg einer Abmeldung nach Brevo wird Fall für Fall geflickt" — die Invariante des
 * Auftragsbuchs, geprüft über Ereignisfolgen statt über einzelne Fälle.
 *
 * Nach JEDEM Ereignis muss für jede Zeile gelten:
 *
 * 1. **lokal gesperrt ⇒ bei Brevo gesperrt (oder dort nicht vorhanden), oder ein Lösch-/Sperrauftrag ist offen** und
 *    wird vom nächsten Lauf wirklich abgeholt (`findOpenForSync()`, nicht nur der Zustand);
 * 2. **lokal eingewilligt und bei Brevo gesperrt ⇒ die Aufhebung steht aus**: Die Zeile ist offen, und der Rumpf, den der
 *    Mapper für sie baut, trägt `emailBlacklisted: false`;
 * 3. **unter der Adresse einer Zeile steht keine Quelle mehr ⇒ ein Löschauftrag ist offen** (BF-169);
 * 4. **die Zeile der Kontoadresse ist gesperrt ⇒ das Konto gilt nicht als abonniert** (AK-69) — das Profil sagt, was gilt.
 *
 * Statt Folgen fester Länge werden die erreichbaren Zustände abgesucht: Von jedem noch nicht gesehenen Zustand aus läuft
 * jedes Ereignis einmal. Das deckt beliebig lange Folgen ab, solange zwei Zustände mit gleichem Fingerabdruck sich gleich
 * verhalten — der Fingerabdruck führt deshalb alles, woran der Code entscheidet, Zeitpunkte als Reihenfolge.
 *
 * ⚠ Die vollständige Suche dauert rund acht Minuten. Im gewöhnlichen Lauf endet sie nach
 * `TIEFE` Ereignissen; die längeren Folgen, die schon einmal einen Fehler gezeigt haben, stehen einzeln in `folgen()`.
 * **Wer `MarketingContactRegistry`, `MarketingSyncService`, den Mapper oder `findOpenForSync()` ändert, lässt sie ganz
 * laufen:** `INVARIANTE_VOLL=1 php bin/phpunit tests/Integration/Marketing/AuftragsbuchInvarianteTest.php` — und trägt
 * eine neu gefundene Folge in `folgen()` ein.
 *
 * Eine gleichzeitige zweite Anfrage läuft innerhalb des Aufrufs an Brevo, mit eigenem EntityManager und dem ECHTEN Code
 * (`NewsletterSubscription`, `MarketingContactRegistry`) — nicht als nachgebildetes SQL.
 *
 * Ausgenommen, weil nicht aus der Zeile zu beheben: (2) gilt nicht, solange Brevo eine Abmeldung noch nicht gemeldet hat
 * oder deren Meldung an eine inzwischen gewechselte Adresse ging (dann weiß die Anwendung nichts davon).
 */
final class AuftragsbuchInvarianteTest extends KernelTestCase
{
    private const string ALT = 'inv-alt@qa.lu';
    private const string NEU = 'inv-neu@qa.lu';

    private const int TIEFE = 3;

    /** Was gleichzeitig zu einem Lauf geschehen kann. */
    private const array NEBENHER = ['abo', 'ab', 'link', 'meldung', 'wechsel'];

    private Connection $db;
    private EntityManagerInterface $haupt;

    /** Nachgebautes Brevo: ext_id => gesperrt? */
    private array $brevo = [];

    /** @var list<string> Adressen, deren Abmeldung Brevo noch nicht gemeldet hat */
    private array $ausstehend = [];

    /** @var array<int, true> Kontakte, deren Sperre die Anwendung nicht kennen kann */
    private array $unbekannt = [];

    protected function setUp(): void
    {
        // Ohne Debug: Sonst sammeln Profiler und Protokoll jede der vielen Tausend Abfragen im Speicher.
        self::bootKernel(['debug' => false]);
        $this->haupt = static::getContainer()->get(EntityManagerInterface::class);
        $this->db = $this->haupt->getConnection();
    }

    /** @return iterable<string, array{string}> */
    public static function ausgangslagen(): iterable
    {
        yield 'neue Adresse unbekannt' => ['frei'];
        yield 'neue Adresse steht auf der App-Warteliste' => ['warteliste'];
        yield 'neue Adresse hat sich über Brevo abgemeldet' => ['abgemeldet'];
        yield 'Konto abonniert, neue Adresse danach abgemeldet' => ['danach-abgemeldet'];
    }

    #[DataProvider('ausgangslagen')]
    public function testInvarianteHaeltUeberAlleEreignisfolgen(string $lage): void
    {
        $this->aufbauen($lage);

        $gesehen = [$this->fingerabdruck() => true];
        $offen = [[$this->sichern(), []]];
        $schritte = 0;
        $verstoesse = [];

        $tiefe = '1' === getenv('INVARIANTE_VOLL') ? \PHP_INT_MAX : self::TIEFE;

        while (null !== ($knoten = array_shift($offen))) {
            [$stand, $weg] = $knoten;

            if (\count($weg) >= $tiefe) {
                break;
            }

            foreach ($this->ereignisse() as $ereignis) {
                $this->herstellen($stand);

                if (!$this->ausfuehren($ereignis)) {
                    continue;
                }

                ++$schritte;
                $folge = [...$weg, $ereignis];

                // Ein schon gesehener Stand ist schon geprüft.
                $abdruck = $this->fingerabdruck();
                if (isset($gesehen[$abdruck])) {
                    continue;
                }
                $gesehen[$abdruck] = true;

                $verstoss = $this->verstoesse()[0] ?? null;
                if (null !== $verstoss) {
                    // Der kürzeste Weg genügt, und aus einem kaputten Zustand wird nicht weitergesucht.
                    $verstoesse[$verstoss] ??= implode(' → ', $folge);

                    continue;
                }

                $offen[] = [$this->sichern(), $folge];
            }
        }

        self::assertSame([], $verstoesse, \sprintf('%d Zustände, %d Übergänge geprüft.', \count($gesehen), $schritte));
        // Wächst der Zustandsraum nicht, sind die Ereignisse ins Leere gelaufen.
        self::assertGreaterThan(20, \count($gesehen));
    }

    /**
     * Folgen, die einmal gegen die Invariante verstießen — jede mit dem Befund, den sie zeigte.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function folgen(): iterable
    {
        yield 'BF-185: Lauf scheitert, während abbestellt wird' => ['frei', 'abo → lauf → zeit → wechsel → lauf-504|ab'];
        yield 'BF-185: Antwort verloren, während abbestellt wird' => ['frei', 'abo → lauf-antwort-verloren|ab'];
        yield 'BF-185: Meldung in derselben Sekunde wie die Wieder-Einwilligung' => ['frei', 'abo → ab → abo → lauf|link'];
        yield 'BF-185: verspätete Meldung nach übertragener Aufhebung' => ['frei', 'abo → lauf|ab → abo → link-spaet → lauf → zeit → meldung'];
        yield 'BF-185: verspätete Meldung, Antwort auf die Aufhebung verloren' => ['frei', 'abo → lauf|ab → abo → link-spaet → lauf-antwort-verloren → zeit → meldung'];
        yield 'BF-185: verspätete Meldung nach erneutem Ab und An' => ['frei', 'abo → lauf|ab → abo → link-spaet → lauf|ab → abo → zeit → meldung'];
        yield 'BF-178: wieder abonniert, während die Sperre hinausgeht' => ['frei', 'abo → lauf → zeit → ab → lauf|abo'];
        yield 'BF-169: Wechsel auf eine Adresse von der Warteliste' => ['warteliste', 'abo → lauf → zeit → wechsel'];
        yield 'BF-169: derselbe Wechsel während eines Laufs' => ['warteliste', 'abo → lauf|wechsel'];
        yield 'BF-169: Wechsel auf eine abgemeldete Adresse, Meldung verspätet' => ['abgemeldet', 'abo → wechsel → lauf-antwort-verloren → link-spaet → lauf → zeit → meldung'];
        yield 'AK-69: Wechsel auf eine abgemeldete Adresse, danach neu abonniert' => ['danach-abgemeldet', 'wechsel → abo → lauf'];
    }

    #[DataProvider('folgen')]
    public function testInvarianteHaeltAufBekanntenFolgen(string $lage, string $folge): void
    {
        $this->aufbauen($lage);

        foreach (explode(' → ', $folge) as $nummer => $ereignis) {
            self::assertTrue($this->ausfuehren($ereignis), \sprintf('Ereignis %d (%s) konnte nicht eintreten.', $nummer + 1, $ereignis));
            self::assertSame([], $this->verstoesse(), \sprintf('Nach Ereignis %d (%s).', $nummer + 1, $ereignis));
        }

        // Und am Ende kommt es bei Brevo an: Zwei störungsfreie Läufe später stimmen beide Seiten überein.
        $this->lauf('lauf', null);
        $this->lauf('lauf', null);
        $em = $this->neueAnfrage();
        foreach ($this->contacts($em)->findIndexedByEmails([self::ALT, self::NEU]) as $adresse => $kontakt) {
            if (!isset($this->unbekannt[(int) $kontakt->getId()])) {
                self::assertSame($kontakt->isBlocked(), $this->brevo[(int) $kontakt->getId()] ?? $kontakt->isBlocked(), $adresse);
            }
        }
    }

    /** @return list<string> */
    private function ereignisse(): array
    {
        $alle = ['abo', 'ab', 'link', 'link-spaet', 'meldung', 'wechsel', 'zeit'];

        foreach (['lauf', 'lauf-504', 'lauf-antwort-verloren'] as $lauf) {
            $alle[] = $lauf;
            foreach (self::NEBENHER as $nebenher) {
                $alle[] = $lauf.'|'.$nebenher;
            }
        }

        // Der Rückzug nach fünf Fehlversuchen (`attempts`) als ein Schritt.
        $alle[] = 'lauf-504-fuenfmal';

        return $alle;
    }

    /** @return bool false, wenn das Ereignis hier nicht vorkommen kann */
    private function ausfuehren(string $ereignis): bool
    {
        [$was, $nebenher] = explode('|', $ereignis) + [1 => null];

        return match ($was) {
            'abo' => $this->schalter(true),
            'ab' => $this->schalter(false),
            'link' => $this->abmeldelink() && $this->meldung(),
            'link-spaet' => $this->abmeldelink(),
            'meldung' => $this->meldung(),
            'wechsel' => $this->adresswechsel(),
            'zeit' => $this->zeitVergeht(),
            'lauf-504-fuenfmal' => $this->mehrmals(MarketingContact::MAX_ATTEMPTS),
            default => $this->lauf($was, $nebenher),
        };
    }

    // --- Ereignisse -----------------------------------------------------------------------------------------------

    private function schalter(bool $an): bool
    {
        $em = $this->neueAnfrage();
        $user = $this->konto($em);
        $dienst = new NewsletterSubscription($this->registry($em), $em);

        return $an ? $dienst->subscribe($user, 'de') : $dienst->unsubscribe($user);
    }

    /** Der Empfänger klickt in einer Brevo-Mail auf „Abmelden": Brevo sperrt sofort, die Meldung kommt getrennt. */
    private function abmeldelink(): bool
    {
        $adresse = $this->konto($this->neueAnfrage())->getEmail();
        $id = $this->db->fetchOne('SELECT id FROM marketing_contact WHERE email = ?', [$adresse]);

        if (false === $id || false !== ($this->brevo[(int) $id] ?? true) || \in_array($adresse, $this->ausstehend, true)) {
            return false;
        }

        $this->brevo[(int) $id] = true;
        $this->ausstehend[] = $adresse;
        $this->unbekannt[(int) $id] = true;

        return true;
    }

    private function meldung(): bool
    {
        $adresse = array_shift($this->ausstehend);

        if (null === $adresse) {
            return false;
        }

        $em = $this->neueAnfrage();
        $kontakt = $this->contacts($em)->findOneByEmail($adresse);
        $this->registry($em)->blockByEmail($adresse);
        $em->flush();

        if (null !== $kontakt) {
            unset($this->unbekannt[(int) $kontakt->getId()]);
        }

        return true;
    }

    /** Wie `EmailVerificationController::confirmEmailChange()`. */
    private function adresswechsel(): bool
    {
        $em = $this->neueAnfrage();
        $user = $this->konto($em);

        if (self::NEU === $user->getEmail()) {
            return false;
        }

        $vorher = $user->getEmail();
        $user->requestEmailChange(self::NEU);
        $user->confirmEmailChange();
        $this->registry($em)->changeEmail($vorher, $user->getEmail());
        $em->flush();

        return true;
    }

    /** Ohne dieses Ereignis liegt jede Folge in derselben Sekunde — mit ihm sind beide Fälle abgedeckt. */
    private function zeitVergeht(): bool
    {
        foreach (['consent_at', 'revoked_at', 'synced_at', 'updated_at'] as $spalte) {
            $this->db->executeStatement("UPDATE marketing_contact SET $spalte = $spalte - INTERVAL 1 HOUR WHERE email LIKE 'inv-%'");
        }
        $this->db->executeStatement("UPDATE `user` SET marketing_consent_at = marketing_consent_at - INTERVAL 1 HOUR WHERE email LIKE 'inv-%'");

        return true;
    }

    private function mehrmals(int $anzahl): bool
    {
        for ($i = 0; $i < $anzahl; ++$i) {
            $this->lauf('lauf-504', null);
        }

        return true;
    }

    private function lauf(string $art, ?string $nebenher): bool
    {
        $em = $this->neueAnfrage();
        $nochNicht = null !== $nebenher;
        $geschehen = null === $nebenher;

        $handler = function (string $method, string $url, array $options) use ($art, $nebenher, &$nochNicht, &$geschehen): MockResponse {
            if ('lauf-504' !== $art) {
                $status = $this->brevoAntwortet($method, $url, json_decode((string) ($options['body'] ?? ''), true) ?: []);
            } else {
                $status = 504;
            }

            if ($nochNicht && 404 !== $status) {
                $nochNicht = false;
                $geschehen = $this->ausfuehren($nebenher);
            }

            return new MockResponse('', ['http_code' => 'lauf-antwort-verloren' === $art && 404 !== $status ? 504 : $status]);
        };

        (new MarketingSyncService(
            $this->contacts($em),
            new MarketingPayloadMapper('7'),
            new BrevoContactClient(new MockHttpClient($handler), new NullLogger(), 'schluessel', '7'),
            $em,
            new NullLogger(),
            200,
            0,
        ))->run();

        return $geschehen;
    }

    /** @param array<string, mixed> $rumpf */
    private function brevoAntwortet(string $method, string $url, array $rumpf): int
    {
        if ('POST' === $method) {
            $this->brevo[(int) $rumpf['ext_id']] = $rumpf['emailBlacklisted'] ?? false;

            return 201;
        }

        preg_match('#/contacts/(\d+)#', $url, $treffer);
        $id = (int) $treffer[1];

        if (!isset($this->brevo[$id])) {
            return 404;
        }

        if ('DELETE' === $method) {
            unset($this->brevo[$id]);
        } elseif (isset($rumpf['emailBlacklisted'])) {
            $this->brevo[$id] = $rumpf['emailBlacklisted'];
        }

        return 204;
    }

    // --- Prüfung --------------------------------------------------------------------------------------------------

    /** @return list<string> */
    private function verstoesse(): array
    {
        $em = $this->neueAnfrage();
        $repository = $this->contacts($em);
        $abgeholt = array_map(static fn (MarketingContact $k): ?int => $k->getId(), $repository->findOpenForSync(5000));
        $user = $this->konto($em);
        $gefunden = [];

        foreach ($repository->findIndexedByEmails([self::ALT, self::NEU]) as $adresse => $kontakt) {
            $id = (int) $kontakt->getId();
            $zustand = $kontakt->getSyncState();
            $beiBrevo = $this->brevo[$id] ?? null;
            $raeumtAuf = \in_array($zustand, [MarketingSyncState::REMOVAL_PENDING, MarketingSyncState::BLACKLIST_PENDING], true);

            if ($kontakt->isBlocked()) {
                if (false === $beiBrevo && !($raeumtAuf && (\in_array($id, $abgeholt, true) || $kontakt->hasExhaustedAttempts()))) {
                    $gefunden[] = \sprintf('1: lokal gesperrt, bei Brevo offen, kein Auftrag (%s)', $zustand->value);
                }
                if (false === $beiBrevo && MarketingSyncState::BLACKLIST_PENDING === $zustand && !\in_array($id, $abgeholt, true)) {
                    $gefunden[] = '1: Sperrauftrag wird nicht abgeholt';
                }
            } elseif (true === $beiBrevo && MarketingSyncState::REMOVAL_PENDING !== $zustand && !isset($this->unbekannt[$id])) {
                $rumpf = (new MarketingPayloadMapper('7'))->toBrevoPayload($kontakt);
                // `failed` nach fünf Versuchen gilt als offen: Der Rückzug ist gewollt (04/AK-19).
                $offen = \in_array($zustand, [MarketingSyncState::PENDING, MarketingSyncState::FAILED], true);
                if (!$offen || false !== ($rumpf['emailBlacklisted'] ?? null)) {
                    $gefunden[] = \sprintf('2: lokal eingewilligt, bei Brevo gesperrt, Aufhebung steht nicht aus (%s)', $zustand->value);
                }
            }

            if ($kontakt->isBlocked() && $user->getEmail() === $adresse && $user->hasMarketingConsent()) {
                $gefunden[] = \sprintf('4: Konto gilt als abonniert, seine Adresse ist gesperrt (%s)', $zustand->value);
            }

            $getragen = $user->getEmail() === $adresse || null !== $em->getRepository(AppWaitlistEntry::class)->findOneBy(['email' => $adresse]);
            if (!$getragen && MarketingSyncState::REMOVAL_PENDING !== $zustand) {
                $gefunden[] = \sprintf('3: Kontakt der aufgegebenen Adresse ohne Löschauftrag (%s)', $zustand->value);
            }
        }

        return $gefunden;
    }

    /** Alles, woran der Code entscheidet; Zeitpunkte als Rangfolge, dazu ob der jüngste „eben" war. */
    private function fingerabdruck(): string
    {
        $zeilen = $this->db->fetchAllAssociative("SELECT * FROM marketing_contact WHERE email IN ('inv-alt@qa.lu', 'inv-neu@qa.lu') ORDER BY email");
        $user = $this->db->fetchAssociative("SELECT email, marketing_consent_at FROM `user` WHERE email IN ('inv-alt@qa.lu', 'inv-neu@qa.lu')");
        $eintrag = $this->db->fetchOne('SELECT marketing_consent_at FROM app_waitlist_entry WHERE email = ?', [self::NEU]);
        $bild = [$user['email'], $eintrag ? 1 : 0, $this->ausstehend];

        foreach ($zeilen as $z) {
            $id = (int) $z['id'];
            $erschoepft = (int) $z['attempts'] >= MarketingContact::MAX_ATTEMPTS;

            if (MarketingSyncState::REMOVAL_PENDING->value === $z['sync_state'] && $user['email'] !== $z['email']) {
                // Aufgegebene Adresse: Es zählt nur noch, ob der Löschauftrag durchkommt.
                $bild[] = [$z['email'], $z['sync_state'], $erschoepft, isset($this->brevo[$id])];

                continue;
            }

            $raenge = array_values(array_unique(array_filter([$z['consent_at'], $z['revoked_at'], $z['synced_at'], $user['marketing_consent_at']])));
            sort($raenge);
            $rang = static fn (?string $t): ?int => null === $t ? null : (int) array_search($t, $raenge, true);
            $bild[] = [
                $z['email'], $z['sync_state'], $erschoepft,
                $rang($z['consent_at']), $rang($z['revoked_at']), $rang($z['synced_at']), $rang($user['marketing_consent_at']),
                strtotime((string) end($raenge)) > time() - 1800,
                $this->brevo[$id] ?? null, isset($this->unbekannt[$id]),
            ];
        }

        return json_encode($bild, \JSON_THROW_ON_ERROR);
    }

    // --- Aufbau ---------------------------------------------------------------------------------------------------

    private function aufbauen(string $lage): void
    {
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die Versuchsanordnung laufen.
        $this->db->executeStatement('DELETE FROM marketing_contact WHERE id > 0');

        $user = (new User())->setName('Invariante')->setEmail(self::ALT)->setPassword('unbenutzt')->setRoles([])->setIsVerified(true);
        $this->haupt->persist($user);

        if ('frei' !== $lage) {
            $abgemeldet = 'warteliste' !== $lage;
            $eintrag = new AppWaitlistEntry();
            $eintrag->setEmail(self::NEU);
            $eintrag->setPlatform(AppPlatform::IOS);
            $eintrag->setLocale('de');
            $eintrag->confirm();
            $eintrag->setMarketingConsentAt($abgemeldet ? null : new \DateTimeImmutable('-3 days'));
            $kontakt = (new MarketingContact())->setEmail(self::NEU)->setOrigin(MarketingOrigin::APP)->setLocale('de')
                ->setConsentAt(new \DateTimeImmutable('-3 days'))
                ->setSyncedAt(new \DateTimeImmutable('-3 days'))
                ->setRevokedAt($abgemeldet ? new \DateTimeImmutable('-2 days') : null)
                ->setSyncState(MarketingSyncState::SYNCED);
            $this->haupt->persist($eintrag);
            $this->haupt->persist($kontakt);
            $this->haupt->flush();
            $this->brevo[(int) $kontakt->getId()] = $abgemeldet;

            if ('danach-abgemeldet' === $lage) {
                // Die Einwilligung des Kontos liegt VOR der Abmeldung der neuen Adresse (AK-69).
                $einwilligung = new \DateTimeImmutable('-60 hours');
                $user->setMarketingConsentAt($einwilligung);
                $eigener = (new MarketingContact())->setEmail(self::ALT)->setOrigin(MarketingOrigin::ACCOUNT)->setLocale('de')
                    ->setConsentAt($einwilligung)->setSyncedAt($einwilligung)->setSyncState(MarketingSyncState::SYNCED);
                $this->haupt->persist($eigener);
                $this->haupt->flush();
                $this->brevo[(int) $eigener->getId()] = false;
            }
        }

        $this->haupt->flush();
    }

    /** @return array<string, mixed> */
    private function sichern(): array
    {
        return [
            'zeilen' => $this->db->fetchAllAssociative("SELECT * FROM marketing_contact WHERE email LIKE 'inv-%'"),
            'user' => $this->db->fetchAssociative("SELECT id, email, marketing_consent_at FROM `user` WHERE email LIKE 'inv-%'"),
            'eintrag' => $this->db->fetchOne('SELECT marketing_consent_at FROM app_waitlist_entry WHERE email = ?', [self::NEU]) ?: null,
            'lage' => [$this->brevo, $this->ausstehend, $this->unbekannt],
        ];
    }

    /** @param array<string, mixed> $stand */
    private function herstellen(array $stand): void
    {
        $this->db->executeStatement("DELETE FROM marketing_contact WHERE email LIKE 'inv-%'");
        foreach ($stand['zeilen'] as $zeile) {
            $this->db->insert('marketing_contact', $zeile);
        }
        $this->db->update('`user`', ['email' => $stand['user']['email'], 'marketing_consent_at' => $stand['user']['marketing_consent_at']], ['id' => $stand['user']['id']]);
        $this->db->update('app_waitlist_entry', ['marketing_consent_at' => $stand['eintrag']], ['email' => self::NEU]);
        [$this->brevo, $this->ausstehend, $this->unbekannt] = $stand['lage'];
    }

    /** Eine eigene Anfrage: eigener EntityManager, nichts aus einer früheren im Speicher. */
    private function neueAnfrage(): EntityManagerInterface
    {
        // ⚠ Eigene Repository-Fabrik: Die des Containers gibt Dienste zurück, die am EntityManager des Containers hängen —
        // die zweite Anfrage läse und schriebe dann still über die erste.
        $konfiguration = clone $this->haupt->getConfiguration();
        $konfiguration->setRepositoryFactory(new class implements RepositoryFactory {
            public function getRepository(EntityManagerInterface $entityManager, string $entityName): EntityRepository
            {
                return new EntityRepository($entityManager, $entityManager->getClassMetadata($entityName));
            }
        });

        return new EntityManager($this->db, $konfiguration, $this->haupt->getEventManager());
    }

    private function contacts(EntityManagerInterface $em): MarketingContactRepository
    {
        $registry = self::createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($em);

        return new MarketingContactRepository($registry);
    }

    private function registry(EntityManagerInterface $em): MarketingContactRegistry
    {
        return new MarketingContactRegistry($this->contacts($em), $em);
    }

    private function konto(EntityManagerInterface $em): User
    {
        return $em->getRepository(User::class)->findOneBy(['email' => self::NEU])
            ?? $em->getRepository(User::class)->findOneBy(['email' => self::ALT])
            ?? throw new \LogicException('Konto fehlt.');
    }
}
