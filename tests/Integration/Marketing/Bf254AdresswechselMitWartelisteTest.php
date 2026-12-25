<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Account\NewsletterSubscription;
use App\Entity\AppWaitlistEntry;
use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\AppPlatform;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Enum\WaitlistStatus;
use App\Marketing\BrevoContactClient;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use App\Waitlist\WaitlistConfirmationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BF-254 — ein bestätigter Adresswechsel, während unter der alten Adresse auch ein Wartelisten-Eintrag steht. Die Zeile im
 * Auftragsbuch gehört dann (auch) dem Eintrag und darf nicht mit dem Konto umziehen.
 *
 * Zeitachse: überholte Einwilligung -5 h, Sperre -3 h, gültige Einwilligung -1 h.
 */
final class Bf254AdresswechselMitWartelisteTest extends KernelTestCase
{
    private const string ALT = 'bf254-alt@qa.lu';
    private const string NEU = 'bf254-neu@qa.lu';
    private const array ZEITEN = ['ohne' => null, 'gueltig' => '-1 hour', 'ueberholt' => '-5 hours'];

    private EntityManagerInterface $em;
    private MarketingContactRegistry $registry;
    private MarketingContactRepository $contacts;
    private WaitlistConfirmationService $waitlist;
    private NewsletterSubscription $abo;
    private \DateTimeImmutable $jetzt;

    /** @var array<int, array{email: string, gesperrt: bool}> nachgebautes Brevo: ext_id => Kontakt */
    private array $brevo = [];

    /** @var list<array{string, int, array<string, mixed>}> */
    private array $aufrufe = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $c = static::getContainer();
        $this->em = $c->get(EntityManagerInterface::class);
        $this->registry = $c->get(MarketingContactRegistry::class);
        $this->contacts = $c->get(MarketingContactRepository::class);
        $this->waitlist = $c->get(WaitlistConfirmationService::class);
        $this->abo = $c->get(NewsletterSubscription::class);
        $this->jetzt = new \DateTimeImmutable();
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die Versuchsanordnung laufen.
        $this->em->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
    }

    // --- Einzelne Lagen -------------------------------------------------------------------------------------------

    /** Der Befund: Eingewilligt hat nur der Eintrag. */
    public function testKontoOhneEinwilligungLaesstDenKontaktStehen(): void
    {
        $id = $this->aufbauen('ohne', 'gueltig', 'synced', 'frei');

        $this->wechseln();

        self::assertNull($this->zeile(self::NEU), 'Das Konto hat nie eingewilligt.');
        self::assertSame($id, $this->zeile(self::ALT)?->getId());
        self::assertSame(MarketingOrigin::PARTNER, $this->zeile(self::ALT)?->getOrigin());

        $this->widerrufen();
        $this->aufrufe = [];
        $this->lauf();
        self::assertSame([['DELETE', $id, []]], $this->aufrufe, 'Der Widerruf an der alten Adresse muss wirken.');
    }

    /** @return iterable<string, array{MarketingOrigin}> von wem die Zeile zuletzt geschrieben wurde */
    public static function herkuenfte(): iterable
    {
        yield 'zuletzt vom Eintrag' => [MarketingOrigin::PARTNER];
        yield 'zuletzt vom Konto' => [MarketingOrigin::ACCOUNT];
    }

    /** Beide haben eingewilligt: Jede Adresse behält ihren eigenen Kontakt, und jeder lässt sich für sich zurücknehmen. */
    #[DataProvider('herkuenfte')]
    public function testBeideEingewilligtErgibtZweiKontakte(MarketingOrigin $herkunft): void
    {
        $id = $this->aufbauen('gueltig', 'gueltig', 'synced', 'frei');
        $this->em->getConnection()->executeStatement('UPDATE marketing_contact SET origin = ?, locale = ? WHERE id = ?', [$herkunft->value, 'fr', $id]);

        $this->wechseln();

        $alt = $this->zeile(self::ALT);
        self::assertSame([$id, MarketingOrigin::PARTNER, 'Haus Bf254', 'Kontakt Bf254'], [$alt?->getId(), $alt?->getOrigin(), $alt?->getOrganisationName(), $alt?->getContactName()]);
        $neu = $this->zeile(self::NEU);
        self::assertSame([MarketingOrigin::ACCOUNT, null, 'Konto Bf254', null], [$neu?->getOrigin(), $neu?->getOrganisationName(), $neu?->getContactName(), $neu?->getFunnelStatus()]);
        self::assertSame('fr', $neu?->getLocale(), 'Das Konto hat keine eigene Sprache, die bisherige geht mit.');
        self::assertSame($this->jetzt->modify('-1 hour')->getTimestamp(), $neu->getConsentAt()->getTimestamp(), 'Ein Wechsel ist keine neue Einwilligung.');

        $this->widerrufen();
        $this->lauf();
        self::assertSame([self::NEU], $this->offeneAdressen());

        $this->abo->unsubscribe($this->konto());
        $this->lauf();
        self::assertSame([], $this->offeneAdressen());
    }

    /** Der Normalfall: Trägt nur das Konto die Zeile, zieht sie um wie bisher — dieselbe Kennung, sonst nichts geändert. */
    public function testNurDasKontoZiehtUnveraendertUm(): void
    {
        $id = $this->aufbauen('gueltig', 'keiner', 'synced', 'frei');
        $vorher = $this->roh($id);

        $this->wechseln();

        $nachher = $this->roh($id);
        self::assertSame(['email' => self::NEU, 'sync_state' => 'pending'], array_diff_assoc(array_diff_key($nachher, ['updated_at' => 1]), $vorher));
        self::assertNull($this->zeile(self::ALT));
    }

    /** Ein nie bestätigter Eintrag trägt keine Zeile. Bestätigt er später, bekommt er seine eigene. */
    public function testNieBestaetigterEintragHaeltDieZeileNicht(): void
    {
        $id = $this->aufbauen('gueltig', 'unbestaetigt', 'synced', 'frei');

        $this->wechseln();
        self::assertSame($id, $this->zeile(self::NEU)?->getId());

        $this->waitlist->confirm($this->eintrag());
        self::assertSame(MarketingOrigin::PARTNER, $this->zeile(self::ALT)?->getOrigin());
        self::assertSame(MarketingOrigin::ACCOUNT, $this->zeile(self::NEU)?->getOrigin());
    }

    /**
     * Kontakt in Brevo gelöscht, das Konto hat neu abonniert, der Eintrag nicht: Unter der alten Adresse steht nur noch eine
     * überholte Einwilligung. Sie braucht ihre Sperre (BF-249), das Abo des Kontos gilt an der neuen Adresse weiter.
     */
    public function testUeberholterEintragBehaeltDieSperreDasAboZiehtMit(): void
    {
        $id = $this->aufbauen('gueltig', 'ueberholt', 'synced', 'frei');

        $this->wechseln();

        self::assertSame($id, $this->zeile(self::ALT)?->getId());
        self::assertTrue($this->zeile(self::ALT)?->isBlocked());
        self::assertTrue($this->abo->isSubscribed($this->konto()));
        $this->lauf();
        self::assertSame([self::NEU], $this->offeneAdressen());
        self::assertTrue($this->eintrag()?->hasMarketingConsent(), 'Der Nachweis am Eintrag bleibt (BF-84b).');
    }

    /** Dieselbe Lage umgekehrt: Neu eingewilligt hat nur der Eintrag. Die überholte Einwilligung des Kontos lebt nicht auf. */
    #[DataProvider('neueAdressen')]
    public function testUeberholteEinwilligungDesKontosLebtNichtAuf(string $neu): void
    {
        $this->aufbauen('ueberholt', 'gueltig', 'synced', $neu);

        $this->wechseln();

        self::assertFalse($this->abo->isSubscribed($this->konto()));
        self::assertSame('eingewilligt' === $neu ? MarketingOrigin::APP : null, $this->zeile(self::NEU)?->getOrigin());
        self::assertFalse($this->zeile(self::ALT)?->isBlocked());
    }

    /** @return iterable<string, array{string}> */
    public static function neueAdressen(): iterable
    {
        yield 'neue Adresse unbekannt' => ['frei'];
        yield 'neue Adresse eingewilligt' => ['eingewilligt'];
    }

    /** Die Sperre zieht mit dem Konto um (AK-12), Name und Organisation des widerrufenen Eintrags nicht. */
    public function testUmziehendeSperreNimmtKeineAngabenDesEintragsMit(): void
    {
        $id = $this->aufbauen('ohne', 'keiner', 'gesperrt', 'frei');

        $this->wechseln();

        $zeile = $this->zeile(self::NEU);
        self::assertSame($id, $zeile?->getId());
        self::assertTrue($zeile->isBlocked());
        self::assertSame(MarketingSyncState::SYNCED, $zeile->getSyncState(), 'BF-248: Der Wechsel stellt keinen neuen Auftrag.');
        self::assertSame([MarketingOrigin::ACCOUNT, null, null, null], [$zeile->getOrigin(), $zeile->getContactName(), $zeile->getOrganisationName(), $zeile->getFunnelStatus()]);
    }

    /** Eine Zeile, für die niemand mehr eingewilligt hat, geht nicht als Kontakt an die neue Adresse. */
    public function testZeileOhneQuelleWirdGeloescht(): void
    {
        $id = $this->aufbauen('ohne', 'keiner', 'synced', 'frei');

        $this->wechseln();
        $this->lauf();

        self::assertSame([['DELETE', $id, []]], $this->aufrufe);
        self::assertNull($this->zeile(self::NEU));
    }

    // --- Die ganze Matrix -----------------------------------------------------------------------------------------

    /** @return iterable<string, array{string, string}> */
    public static function quellen(): iterable
    {
        foreach (array_keys(self::ZEITEN) as $konto) {
            foreach (['keiner', 'gueltig', 'ueberholt', 'unbestaetigt', 'unbestaetigt-ueberholt'] as $eintrag) {
                yield "Konto $konto, Eintrag $eintrag" => [$konto, $eintrag];
            }
        }
    }

    /**
     * Jede Lage der alten × jede der neuen Adresse. Geprüft werden die Zusagen, nicht der Weg: Nach dem Wechsel, nach einem
     * Statuswechsel oder einer späten Bestätigung und nach dem Widerruf steht bei Brevo genau, wer dort gültig eingewilligt hat.
     */
    #[DataProvider('quellen')]
    public function testBeiBrevoStehtNurWerEingewilligtHat(string $konto, string $eintrag): void
    {
        foreach (['synced', 'pending', 'gesperrt', 'sperrauftrag', 'loeschauftrag', 'keine'] as $zeile) {
            // Unerreichbar: Die gültige Einwilligung eines bestätigten Kontos stellt die Zeile auf `pending`, beim Bestätigen wie beim
            // Abonnieren — sie hebt die Sperre auf und löst einen Löschauftrag ab. Überholte Einwilligungen prüft `Bf252…Test`.
            if ('gueltig' === $konto && \in_array($zeile, ['gesperrt', 'sperrauftrag', 'loeschauftrag'], true)) {
                continue;
            }

            foreach (['frei', 'eingewilligt', 'gesperrt'] as $neu) {
                $lage = "Zeile $zeile, neue Adresse $neu";
                $this->aufbauen($konto, $eintrag, $zeile, $neu);
                $eintragGilt = 'gueltig' === $eintrag;
                $aboVorher = $this->abo->isSubscribed($this->konto());

                $this->wechseln();

                $abonniert = $this->abo->isSubscribed($this->konto());
                // Ohne Zeile gibt es keine Sperre, die eine Einwilligung überholt haben könnte.
                $kontoGilt = 'gueltig' === $konto || ('ueberholt' === $konto && 'keine' === $zeile);
                self::assertSame($kontoGilt && 'gesperrt' !== $neu, $abonniert, $lage.': Profil');
                self::assertFalse($abonniert && !$aboVorher, $lage.': Der Wechsel hat ungefragt abonniert.');
                self::assertTrue('gesperrt' !== $neu || $this->zeile(self::NEU)?->isBlocked(), $lage.': Abmeldung der neuen Adresse');
                self::assertSame('eingewilligt' === $neu, $this->neuerEintrag()?->hasMarketingConsent() ?? false, $lage.': fremde Einwilligung');
                self::assertNotSame('Haus Bf254', $this->zeile(self::NEU)?->getOrganisationName(), $lage.': fremde Angaben');
                self::assertNotSame(MarketingOrigin::PARTNER, $this->zeile(self::NEU)?->getOrigin(), $lage.': fremde Herkunft');

                // Ohne Zeile trägt der Bestandsimport nach, nicht der Adresswechsel.
                $neuOffen = $abonniert && 'keine' !== $zeile || 'eingewilligt' === $neu;
                $erwartet = static fn (bool $alt): array => array_values(array_filter([$alt ? self::ALT : null, $neuOffen ? self::NEU : null]));

                $this->lauf();
                self::assertSame($erwartet($eintragGilt && 'keine' !== $zeile), $this->offeneAdressen(), $lage.': nach dem Lauf');

                // Vorbestehend, nicht BF-254: Eine Sperre zieht um, ohne die neue Adresse zu übertragen (BF-248), Brevo führt den gesperrten
                // Kontakt weiter unter der alten Adresse. Bestätigt dort jemand neu, ist sie bei Brevo schon vergeben.
                $adresseVergeben = \in_array($zeile, ['gesperrt', 'sperrauftrag'], true) && 'unbestaetigt' === $eintrag && 'frei' === $neu;

                if (null !== $this->eintrag() && !$adresseVergeben) {
                    $this->statuswechselOderBestaetigung();
                    $this->lauf();
                    $gilt = \in_array($eintrag, ['gueltig', 'unbestaetigt'], true) || 'keine' === $zeile;
                    self::assertSame($erwartet($gilt), $this->offeneAdressen(), $lage.': nach Statuswechsel oder Bestätigung');

                    $this->widerrufen();
                    $this->lauf();
                    self::assertSame($erwartet(false), $this->offeneAdressen(), $lage.': nach dem Widerruf');
                }

                self::assertSame($abonniert, $this->abo->isSubscribed($this->konto()), $lage.': Profil am Ende');
            }
        }
    }

    // --- Vorgänge -------------------------------------------------------------------------------------------------

    /** Wie `EmailVerificationController::confirmEmailChange()`. */
    private function wechseln(): void
    {
        $this->em->clear();
        $konto = $this->konto();
        $this->registry->withdraw($konto, function () use ($konto): void {
            $konto->requestEmailChange(self::NEU);
            $konto->confirmEmailChange();
            $this->registry->changeEmail(self::ALT, self::NEU);
        });
        $this->em->clear();
    }

    private function widerrufen(): void
    {
        $this->em->clear();
        self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $this->waitlist->revoke($this->eintrag()));
        $this->em->clear();
    }

    private function statuswechselOderBestaetigung(): void
    {
        $this->em->clear();
        $eintrag = $this->eintrag();
        if ($eintrag->hasSelfConfirmed()) {
            $eintrag->setStatus(WaitlistStatus::CONTACTED);
            $this->registry->recordWaitlistEntry($eintrag);
            $this->em->flush();
        } else {
            self::assertSame(WaitlistConfirmationService::RESULT_CONFIRMED, $this->waitlist->confirm($eintrag));
        }
        $this->em->clear();
    }

    private function lauf(): void
    {
        $handler = function (string $method, string $url, array $options): MockResponse {
            $rumpf = json_decode((string) ($options['body'] ?? ''), true) ?: [];
            $id = (int) ($rumpf['ext_id'] ?? (preg_match('#/contacts/(\d+)#', $url, $t) ? $t[1] : 0));
            $this->aufrufe[] = [$method, $id, $rumpf];

            if ('POST' !== $method && !isset($this->brevo[$id])) {
                return new MockResponse('', ['http_code' => 404]);
            }
            $email = $rumpf['email'] ?? $rumpf['attributes']['EMAIL'] ?? null;
            if (null !== $email) {
                foreach ($this->brevo as $andere => $kontakt) {
                    self::assertFalse($andere !== $id && $kontakt['email'] === $email, 'Zwei Kontakte mit derselben Adresse — Brevo lehnt das ab.');
                }
                $this->brevo[$id] = ['email' => $email, 'gesperrt' => $rumpf['emailBlacklisted'] ?? $this->brevo[$id]['gesperrt'] ?? false];

                return new MockResponse('{"id":1}', ['http_code' => 'POST' === $method ? 201 : 204]);
            }
            if ('DELETE' === $method) {
                unset($this->brevo[$id]);
            } else {
                $this->brevo[$id]['gesperrt'] = $rumpf['emailBlacklisted'];
            }

            return new MockResponse('', ['http_code' => 204]);
        };

        $this->em->clear();
        $ergebnis = (new MarketingSyncService($this->contacts, new MarketingPayloadMapper('7'), new BrevoContactClient(new MockHttpClient($handler), new NullLogger(), 'test-key', '7'), $this->em, new NullLogger(), 200, 0))->run();
        self::assertSame(0, $ergebnis->failed);
    }

    // --- Aufbau und Ablesen ---------------------------------------------------------------------------------------

    /** @return int|null Kennung der Zeile unter der alten Adresse */
    private function aufbauen(string $konto, string $eintrag, string $zeile, string $neu): ?int
    {
        foreach (['marketing_contact', 'partner_waitlist_entry', 'app_waitlist_entry', '`user`'] as $tabelle) {
            $this->em->getConnection()->executeStatement("DELETE FROM $tabelle WHERE email LIKE 'bf254-%'");
        }
        $this->em->clear();
        $this->brevo = $this->aufrufe = [];
        $um = fn (?string $wann): ?\DateTimeImmutable => null === $wann ? null : $this->jetzt->modify($wann);

        $this->em->persist((new User())->setName('Konto Bf254')->setEmail(self::ALT)->setPassword('unbenutzt')->setRoles([])->setIsVerified(true)
            ->setMarketingConsentAt($um(self::ZEITEN[$konto])));

        if ('keiner' !== $eintrag) {
            $e = (new PartnerWaitlistEntry())->setRestaurantName('Haus Bf254')->setContactName('Kontakt Bf254')->setEmail(self::ALT)->setLocality('Esch-Uelzecht')
                ->setMarketingConsentAt($um(str_ends_with($eintrag, 'ueberholt') ? '-5 hours' : '-1 hour'));
            $e->setLocale('de');
            $e->generateConfirmationToken();
            if (!str_starts_with($eintrag, 'unbestaetigt')) {
                $e->confirm();
            }
            $this->em->persist($e);
        }

        $alte = null;
        if ('keine' !== $zeile) {
            $gesperrt = \in_array($zeile, ['gesperrt', 'sperrauftrag'], true);
            $sperre = $gesperrt || 'ueberholt' === $konto || str_ends_with($eintrag, 'ueberholt');
            $vomKonto = 'gueltig' === $konto && 'gueltig' !== $eintrag;
            $alte = (new MarketingContact())->setEmail(self::ALT)->setLocale('de')
                ->setOrigin($vomKonto ? MarketingOrigin::ACCOUNT : MarketingOrigin::PARTNER)
                ->setContactName($vomKonto ? 'Konto Bf254' : 'Kontakt Bf254')->setOrganisationName($vomKonto ? null : 'Haus Bf254')
                ->setFunnelStatus($vomKonto ? null : WaitlistStatus::CONFIRMED)
                ->setConsentAt($um($gesperrt ? '-5 hours' : '-1 hour'))->setRevokedAt($sperre ? $um('-3 hours') : null)
                ->setSyncedAt('pending' === $zeile ? null : $um($gesperrt ? '-2 hours' : '-30 minutes'))
                ->setSyncState(match ($zeile) {
                    'pending' => MarketingSyncState::PENDING,
                    'sperrauftrag' => MarketingSyncState::BLACKLIST_PENDING,
                    'loeschauftrag' => MarketingSyncState::REMOVAL_PENDING,
                    default => MarketingSyncState::SYNCED,
                });
            $this->em->persist($alte);
        }

        $neue = null;
        if ('frei' !== $neu) {
            $e = new AppWaitlistEntry();
            $e->setEmail(self::NEU);
            $e->setPlatform(AppPlatform::IOS);
            $e->setLocale('de');
            $e->setMarketingConsentAt('eingewilligt' === $neu ? $um('-1 day') : null);
            $e->confirm();
            $this->em->persist($e);
            $neue = (new MarketingContact())->setEmail(self::NEU)->setOrigin(MarketingOrigin::APP)->setLocale('de')
                ->setConsentAt($um('-1 day'))->setSyncedAt($um('-20 minutes'))->setRevokedAt('gesperrt' === $neu ? $um('-30 minutes') : null)
                ->setSyncState(MarketingSyncState::SYNCED);
            $this->em->persist($neue);
        }

        $this->em->flush();
        if (null !== $alte && 'pending' !== $zeile) {
            $this->brevo[(int) $alte->getId()] = ['email' => self::ALT, 'gesperrt' => 'gesperrt' === $zeile];
        }
        if (null !== $neue) {
            $this->brevo[(int) $neue->getId()] = ['email' => self::NEU, 'gesperrt' => 'gesperrt' === $neu];
        }
        $this->em->clear();

        return $alte?->getId();
    }

    /** @return list<string> Adressen, denen Brevo Werbung schickt */
    private function offeneAdressen(): array
    {
        $offen = array_column(array_filter($this->brevo, static fn (array $k): bool => !$k['gesperrt']), 'email');
        sort($offen);

        return $offen;
    }

    private function zeile(string $email): ?MarketingContact
    {
        return $this->contacts->findOneByEmail($email);
    }

    /** @return array<string, mixed> */
    private function roh(?int $id): array
    {
        return $this->em->getConnection()->fetchAssociative('SELECT * FROM marketing_contact WHERE id = ?', [$id]) ?: [];
    }

    private function konto(): User
    {
        $konten = $this->em->getRepository(User::class);

        return $konten->findOneBy(['email' => self::NEU]) ?? $konten->findOneBy(['email' => self::ALT]) ?? throw new \LogicException('Konto fehlt.');
    }

    private function eintrag(): ?PartnerWaitlistEntry
    {
        return $this->em->getRepository(PartnerWaitlistEntry::class)->findOneBy(['email' => self::ALT]);
    }

    private function neuerEintrag(): ?AppWaitlistEntry
    {
        return $this->em->getRepository(AppWaitlistEntry::class)->findOneBy(['email' => self::NEU]);
    }
}
