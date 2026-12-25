<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Account\NewsletterSubscription;
use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Enum\WaitlistStatus;
use App\Marketing\BrevoContactClient;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncResult;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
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
 * BF-248 — bestellt jemand ab, während die Verwaltung einen Statuswechsel speichert, schreibt deren `flush()` `pending`
 * über den Sperrauftrag. Die Zeile ist gesperrt und offen; der Lauf muss das als Sperrauftrag lesen, nie als Abgleich.
 *
 * Jede Anfrage hat ihren eigenen EntityManager und läuft durch den echten Code.
 */
final class Bf248VerlorenerSperrauftragTest extends KernelTestCase
{
    private const string ADRESSE = 'bf248@qa.lu';
    private const array SPERRE = ['PUT', ['emailBlacklisted' => true]];

    private EntityManagerInterface $haupt;

    /** @var list<array{string, array<string, mixed>}> Methode und Rumpf aller Aufrufe, in Reihenfolge */
    private array $aufrufe = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $this->haupt = static::getContainer()->get(EntityManagerInterface::class);
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die Versuchsanordnung laufen.
        $this->haupt->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
    }

    /** @return iterable<string, array{string, bool}> Zustand, den die Verwaltung liest; Abmeldung im Profil? */
    public static function wettlaeufe(): iterable
    {
        yield 'übertragene Zeile, im Profil abbestellt' => ['synced', true];
        yield 'gescheiterte Zeile, im Profil abbestellt' => ['failed', true];
        yield 'übertragene Zeile, von Brevo gemeldet' => ['synced', false];
    }

    #[DataProvider('wettlaeufe')]
    public function testAbmeldungUeberlebtDenGleichzeitigenStatuswechsel(string $zustand, bool $imProfil): void
    {
        $id = $this->abonniert($zustand);

        $this->statuswechselWaehrend(fn () => $imProfil ? $this->abbestellen() : $this->meldung());

        $zeile = $this->lesen($id);
        self::assertSame(['pending', 'converted'], [$zeile['sync_state'], $zeile['funnel_status']], 'Voraussetzung: Der Sperrauftrag ist überschrieben.');
        self::assertNotNull($zeile['revoked_at'], 'Voraussetzung: Die Zeile ist gesperrt.');
        self::assertSame(['pending' => 1], $this->contacts($this->neueAnfrage())->countBySyncState());

        $ergebnis = $this->lauf();

        self::assertSame([self::SPERRE], $this->aufrufe, 'Genau die Sperre: keine Attribute, keine Liste, kein Anlegen.');
        self::assertSame([1, 0, 0], [$ergebnis->synced, $ergebnis->failed, $ergebnis->skipped]);
        self::assertSame(['synced' => 1], $this->contacts($this->neueAnfrage())->countBySyncState());
        self::assertSame(0, $this->contacts($this->neueAnfrage())->countConsented());

        $this->lauf();
        self::assertCount(1, $this->aufrufe, 'Danach ist Ruhe.');
    }

    /** Wer danach wieder abonniert, bekommt die Aufhebung — einmal (BF-165). */
    public function testWiederEinwilligungHebtDieNachgeholteSperreAuf(): void
    {
        $id = $this->abonniert('synced');
        $this->statuswechselWaehrend(fn () => $this->abbestellen());
        $this->lauf();

        $this->abonnieren();
        $this->lauf();
        self::assertFalse($this->aufrufe[1][1]['emailBlacklisted'] ?? null);

        // Eine Stunde später: In derselben Sekunde ginge sie noch einmal mit (`consentMomentFor()` liegt eine Sekunde voraus).
        $this->haupt->getConnection()->executeStatement(
            "UPDATE marketing_contact SET sync_state = 'pending', consent_at = consent_at - INTERVAL 1 HOUR,"
            .' revoked_at = revoked_at - INTERVAL 1 HOUR, synced_at = synced_at - INTERVAL 30 MINUTE WHERE id = ?',
            [$id],
        );
        $this->lauf();
        self::assertArrayNotHasKey('emailBlacklisted', $this->aufrufe[2][1]);
    }

    /** BF-178 für den abgeleiteten Auftrag: wieder abonniert, während die Sperre hinausgeht. */
    #[DataProvider('offeneZustaende')]
    public function testWiederEinwilligungWaehrendDerUebertragung(string $zustand): void
    {
        $id = $this->gesperrt($zustand);

        $this->lauf(nebenher: fn () => $this->abonnieren());

        self::assertSame([self::SPERRE], $this->aufrufe, 'Voraussetzung: Die Sperre ging hinaus.');
        self::assertSame(['pending', null], [$this->lesen($id)['sync_state'], $this->lesen($id)['synced_at']]);

        $this->lauf();
        self::assertFalse($this->aufrufe[1][1]['emailBlacklisted'] ?? null, 'Sonst bliebe Brevo gesperrt, während das Profil „abonniert" sagt.');
        self::assertSame('synced', $this->lesen($id)['sync_state']);
    }

    /** @return iterable<string, array{string}> */
    public static function offeneZustaende(): iterable
    {
        yield 'pending' => ['pending'];
        yield 'failed' => ['failed'];
    }

    /** Wie jeder Sperrauftrag: keine Versuchsgrenze (BF-168), auch nicht für Zeilen, die sie schon erreicht hatten. */
    #[DataProvider('offeneZustaende')]
    public function testFehlversucheVerlierenDenAuftragNicht(string $zustand): void
    {
        $id = $this->gesperrt($zustand, ['attempts' => MarketingContact::MAX_ATTEMPTS]);

        $this->lauf(504);
        $zeile = $this->lesen($id);
        self::assertSame(['blacklist_pending', MarketingContact::MAX_ATTEMPTS + 1, 'HTTP 504'], [$zeile['sync_state'], (int) $zeile['attempts'], $zeile['last_error']]);

        $this->lauf();
        self::assertSame([self::SPERRE, self::SPERRE], $this->aufrufe);
        self::assertSame('synced', $this->lesen($id)['sync_state']);
    }

    /** Brevo meldet die Abmeldung selbst, bevor die Zeile je übertragen war: ein überflüssiges `PUT`, mehr nicht. */
    public function testUnbekannterKontaktEntstehtNicht(): void
    {
        $id = $this->abonniert('pending');
        $em = $this->neueAnfrage();
        $this->registry($em)->blockByEmail(self::ADRESSE, false); // `contactDeleted`
        $em->flush();

        $this->lauf(404);
        $this->lauf(404);

        self::assertSame([self::SPERRE], $this->aufrufe, 'Auf die 404 folgt kein Anlegen.');
        self::assertSame('synced', $this->lesen($id)['sync_state']);
    }

    /** Meldet Brevo unsere eigene Sperre zurück, entsteht daraus kein neuer Auftrag. */
    public function testRueckmeldungDerEigenenSperreLaeuftNichtImKreis(): void
    {
        $id = $this->gesperrt('pending');

        // Einmal während des Aufrufs, einmal danach.
        $this->lauf(nebenher: fn () => $this->meldung());
        $this->lauf();
        $this->meldung();
        $anzahl = \count($this->aufrufe);
        $this->lauf();

        self::assertCount($anzahl, $this->aufrufe);
        self::assertLessThanOrEqual(2, $anzahl);
        self::assertSame('synced', $this->lesen($id)['sync_state']);
    }

    /** Was nicht zum Sperrauftrag wird: Lösch- und erledigte Aufträge, und jede gültige Einwilligung. */
    public function testAndereZeilenBleibenWieSieSind(): void
    {
        $erschoepft = ['attempts' => MarketingContact::MAX_ATTEMPTS];
        $this->gesperrt('synced');
        $this->gesperrt('removal_pending', $erschoepft + ['email' => 'bf248-loeschung-erschoepft@qa.lu']);
        $this->gesperrt('failed', $erschoepft + ['email' => 'bf248-eingewilligt@qa.lu', 'revoked_at' => $this->vor('-3 days')]);
        $this->lauf();
        self::assertSame([], $this->aufrufe);

        $loeschung = $this->gesperrt('removal_pending', ['email' => 'bf248-loeschung@qa.lu']);
        $this->lauf();
        self::assertSame(['DELETE'], array_column($this->aufrufe, 0), 'Der Löschauftrag wiegt schwerer als die Sperre.');
        self::assertFalse($this->lesen($loeschung));
    }

    /**
     * Ein Adresswechsel stellt für eine schon übertragene Sperre keinen Auftrag — für eine offene bleibt er stehen.
     *
     * @param list<array{string, array<string, mixed>}> $aufrufe
     */
    #[DataProvider('adresswechsel')]
    public function testAdresswechselEinerGesperrtenZeile(string $zustand, array $aufrufe): void
    {
        $id = $this->gesperrt($zustand);
        // Eine Abmeldung nimmt die Einwilligung an allen Quellen zurück; stünde sie noch am Eintrag, bliebe die Sperre bei ihm (BF-254).
        $this->haupt->getConnection()->update('partner_waitlist_entry', ['marketing_consent_at' => null], ['email' => self::ADRESSE]);

        $em = $this->neueAnfrage();
        $user = $this->konto($em);
        $user->requestEmailChange('bf248-neu@qa.lu');
        $user->confirmEmailChange();
        $this->registry($em)->changeEmail(self::ADRESSE, $user->getEmail());
        $em->flush();
        self::assertSame('bf248-neu@qa.lu', $this->lesen($id)['email']);

        $this->lauf();
        self::assertSame($aufrufe, $this->aufrufe);
        self::assertSame('synced', $this->lesen($id)['sync_state']);
    }

    /** @return iterable<string, array{string, list<array{string, array<string, mixed>}>}> */
    public static function adresswechsel(): iterable
    {
        yield 'übertragen' => ['synced', []];
        yield 'überschriebener Sperrauftrag' => ['pending', [self::SPERRE]];
        yield 'gescheitert' => ['failed', [self::SPERRE]];
        yield 'Sperrauftrag' => ['blacklist_pending', [self::SPERRE]];
    }

    /** Altbestand nach dem Ausrollen: Auch dauerhaft scheiternde Sperren verdrängen keinen anderen Auftrag. */
    public function testScheiterndeSperrenHungernAndereAuftraegeNichtAus(): void
    {
        foreach ([1, 2, 3] as $nummer) {
            $this->gesperrt('pending', ['email' => "bf248-alt-$nummer@qa.lu", 'updated_at' => $this->vor('-30 days')]);
        }
        $neu = $this->abonniert('pending');
        $this->schreiben($neu, ['updated_at' => $this->vor('-1 minute')]);

        // Deckel 2, vier offene Zeilen: Nach zwei Läufen war jede einmal dran.
        $this->lauf(504, deckel: 2);
        $this->lauf(504, deckel: 2);

        self::assertSame(1, (int) $this->lesen($neu)['attempts']);
        self::assertCount(4, $this->aufrufe);
    }

    // --- Anfragen -------------------------------------------------------------------------------------------------

    /**
     * Lesen, dann ohne Sperre schreiben — so speicherte die Verwaltung bis BF-250, und so entstand der Altbestand. Seither
     * verhindert sie es selbst (`FreshContactWriter`); hier geht es darum, dass der Lauf es trotzdem auffängt.
     * `$dazwischen` läuft nach dem Lesen und vor dem Speichern.
     */
    private function statuswechselWaehrend(callable $dazwischen): void
    {
        $em = $this->neueAnfrage();
        $eintrag = $em->getRepository(PartnerWaitlistEntry::class)->findOneBy(['email' => self::ADRESSE]);
        self::assertNotNull($eintrag);
        $eintrag->setStatus(WaitlistStatus::CONVERTED);
        self::assertNotNull($this->registry($em)->recordWaitlistEntry($eintrag));
        $dazwischen();
        $em->flush();
    }

    private function abbestellen(): void
    {
        $em = $this->neueAnfrage();
        self::assertTrue((new NewsletterSubscription($this->registry($em), new FreshContactWriter($em, $this->contacts($em))))->unsubscribe($this->konto($em)));
    }

    private function abonnieren(): void
    {
        $em = $this->neueAnfrage();
        self::assertTrue((new NewsletterSubscription($this->registry($em), new FreshContactWriter($em, $this->contacts($em))))->subscribe($this->konto($em), 'de'));
    }

    /** Wie `BrevoWebhookController` nach `unsubscribed`. */
    private function meldung(): void
    {
        $em = $this->neueAnfrage();
        $this->registry($em)->blockByEmail(self::ADRESSE);
        $em->flush();
    }

    private function lauf(int $status = 204, ?callable $nebenher = null, int $deckel = 200): MarketingSyncResult
    {
        $em = $this->neueAnfrage();
        $handler = function (string $method, string $url, array $options) use ($status, $nebenher): MockResponse {
            $this->aufrufe[] = [$method, json_decode((string) ($options['body'] ?? ''), true) ?: []];
            null === $nebenher || $nebenher();

            return new MockResponse('', ['http_code' => $status]);
        };

        return (new MarketingSyncService(
            $this->contacts($em),
            new MarketingPayloadMapper('7'),
            new BrevoContactClient(new MockHttpClient($handler), new NullLogger(), 'test-key', '7'),
            $em,
            new NullLogger(),
            $deckel,
            0,
        ))->run();
    }

    // --- Aufbau ---------------------------------------------------------------------------------------------------

    /** Bestätigtes Konto und bestätigte Partner-Vormerkung unter einer Adresse, beide eingewilligt. */
    private function abonniert(string $zustand): int
    {
        $seit = new \DateTimeImmutable('-1 day');
        $user = (new User())->setName('Bf248')->setEmail(self::ADRESSE)->setPassword('unbenutzt')->setRoles([])
            ->setIsVerified(true)->setMarketingConsentAt($seit);
        $eintrag = new PartnerWaitlistEntry();
        $eintrag->setRestaurantName('Bf248')->setContactName('Bf248')->setEmail(self::ADRESSE)->setLocality('Esch')
            ->setLocale('de')->setMarketingConsentAt($seit)->setConsentAt($seit);
        $eintrag->confirm();
        $this->haupt->persist($user);
        $this->haupt->persist($eintrag);
        $this->haupt->flush();

        return $this->zeile($zustand, ['consent_at' => $seit->format('Y-m-d H:i:s')]);
    }

    /** @param array<string, mixed> $werte */
    private function gesperrt(string $zustand, array $werte = []): int
    {
        if (!isset($werte['email'])) {
            $id = $this->abonniert($zustand);
            $this->haupt->getConnection()->update('`user`', ['marketing_consent_at' => null], ['email' => self::ADRESSE]);
            $this->schreiben($id, $werte + ['revoked_at' => $this->vor('-1 hour')]);

            return $id;
        }

        return $this->zeile($zustand, $werte + ['revoked_at' => $this->vor('-1 hour')]);
    }

    /** @param array<string, mixed> $werte */
    private function zeile(string $zustand, array $werte): int
    {
        $kontakt = (new MarketingContact())->setEmail($werte['email'] ?? self::ADRESSE)->setOrigin(MarketingOrigin::PARTNER)
            ->setLocale('de')->setConsentAt(new \DateTimeImmutable('-1 day'))->setSyncState(MarketingSyncState::from($zustand));
        $this->haupt->persist($kontakt);
        $this->haupt->flush();
        $this->schreiben((int) $kontakt->getId(), $werte + ['synced_at' => $this->vor('-20 hours')]);

        return (int) $kontakt->getId();
    }

    /** @param array<string, mixed> $werte */
    private function schreiben(int $id, array $werte): void
    {
        $this->haupt->getConnection()->update('marketing_contact', $werte, ['id' => $id]);
    }

    /** @return array<string, mixed>|false */
    private function lesen(int $id): array|false
    {
        return $this->haupt->getConnection()->fetchAssociative('SELECT * FROM marketing_contact WHERE id = ?', [$id]);
    }

    private function vor(string $abstand): string
    {
        return (new \DateTimeImmutable($abstand))->format('Y-m-d H:i:s');
    }

    private function konto(EntityManagerInterface $em): User
    {
        return $em->getRepository(User::class)->findOneBy(['email' => self::ADRESSE]) ?? throw new \LogicException('Konto fehlt.');
    }

    /** Eine eigene Anfrage: eigener EntityManager. Zur eigenen Repository-Fabrik siehe `AuftragsbuchInvarianteTest`. */
    private function neueAnfrage(): EntityManagerInterface
    {
        $konfiguration = clone $this->haupt->getConfiguration();
        $konfiguration->setRepositoryFactory(new class implements RepositoryFactory {
            public function getRepository(EntityManagerInterface $entityManager, string $entityName): EntityRepository
            {
                return new EntityRepository($entityManager, $entityManager->getClassMetadata($entityName));
            }
        });

        return new EntityManager($this->haupt->getConnection(), $konfiguration, $this->haupt->getEventManager());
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
}
