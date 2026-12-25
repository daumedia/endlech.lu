<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\AppWaitlistEntry;
use App\Entity\MarketingContact;
use App\Entity\OrganisationWaitlistEntry;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\AppPlatform;
use App\Enum\OrganisationType;
use App\Repository\MarketingContactRepository;
use App\Tests\AbstractWebTestCase;
use App\Waitlist\WaitlistEntryInterface;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * BF-253 und die Restlücke von BF-251 — jemand bestätigt (Warteliste, Konto) oder abonniert, und zwischen dem Laden und dem
 * Schreiben geschieht am selben Eintrag bzw. Konto etwas anderes.
 *
 * Das andere steht als SQL im Augenblick nach dem Laden: Alles liegt in einer Verbindung (DAMA). Was unter der Sperre
 * geschieht, prüft `Bf253BestaetigungUnterSperreTest` mit zwei echten Verbindungen.
 */
final class Bf253BestaetigungNebenherTest extends AbstractWebTestCase
{
    private const string ADRESSE = 'bf253@qa.lu';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Connection $db;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->db = $this->em->getConnection();
    }

    // --- Wartelisten ----------------------------------------------------------------------------------------------

    /** @return iterable<string, array{string, string}> */
    public static function statuswechsel(): iterable
    {
        foreach (['partner', 'organisation', 'app'] as $liste) {
            foreach (['contacted', 'qualified', 'converted', 'declined'] as $status) {
                yield "$liste, $status" => [$liste, $status];
            }
        }
    }

    #[DataProvider('statuswechsel')]
    public function testStatusDerVerwaltungBleibt(string $liste, string $status): void
    {
        [$id, $token] = $this->eintrag($liste);

        $this->bestaetigen($liste, $token, fn () => $this->db->executeStatement(
            "UPDATE {$liste}_waitlist_entry SET status = ?, confirmed_at = NOW() WHERE id = ?", [$status, $id],
        ));

        self::assertResponseIsSuccessful();
        self::assertSame($status, $this->spalte($liste, $id, 'status'));
        self::assertNotNull($this->spalte($liste, $id, 'self_confirmed_at'), 'Bestätigt hat der Mensch trotzdem.');
        self::assertSame(['pending', $status], $this->zeile());
        // BF-91: Das Team arbeitet schon daran. Der App-Zugang geht an den Menschen und immer hinaus.
        self::assertEmailCount('app' === $liste ? 1 : 0);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function widerrufe(): iterable
    {
        foreach (['partner', 'organisation', 'app'] as $liste) {
            yield "$liste, ohne Zeile" => [$liste, false];
            yield "$liste, mit Zeile" => [$liste, true];
        }
    }

    #[DataProvider('widerrufe')]
    public function testWiderrufGewinnt(string $liste, bool $mitZeile): void
    {
        [$id, $token] = $this->eintrag($liste);
        $mitZeile && $this->zeileAnlegen('synced');

        $this->bestaetigen($liste, $token, function () use ($liste, $id): void {
            $this->db->executeStatement("UPDATE marketing_contact SET sync_state = 'removal_pending' WHERE email = ?", [self::ADRESSE]);
            $this->db->executeStatement("DELETE FROM {$liste}_waitlist_entry WHERE id = ?", [$id]);
        });

        self::assertResponseStatusCodeSame(404, 'Wie jeder spätere Klick auf diesen Link.');
        self::assertSame($mitZeile ? 'removal_pending' : false, $this->zeile()[0] ?? false, 'Niemand darf zur Eintragung anstehen.');
        self::assertEmailCount(0);
    }

    /** @return iterable<string, array{string}> */
    public static function listen(): iterable
    {
        yield 'partner' => ['partner'];
        yield 'organisation' => ['organisation'];
        yield 'app' => ['app'];
    }

    /** Zwei Klicks zugleich: eine Bestätigung, eine Folgemail. */
    #[DataProvider('listen')]
    public function testZweiterKlickZugleich(string $liste): void
    {
        [$id, $token] = $this->eintrag($liste);

        $this->bestaetigen($liste, $token, fn () => $this->db->executeStatement(
            "UPDATE {$liste}_waitlist_entry SET status = 'confirmed', confirmed_at = '2026-12-01 10:00:00', self_confirmed_at = '2026-12-01 10:00:00' WHERE id = ?", [$id],
        ));

        self::assertResponseIsSuccessful();
        self::assertSame('2026-12-01 10:00:00', $this->spalte($liste, $id, 'self_confirmed_at'));
        self::assertEmailCount(0);
    }

    #[DataProvider('listen')]
    public function testOhneWettlaufUnveraendert(string $liste): void
    {
        [$id, $token] = $this->eintrag($liste);

        $this->bestaetigen($liste, $token);

        self::assertResponseIsSuccessful();
        self::assertEmailCount(1);
        self::assertSame('confirmed', $this->spalte($liste, $id, 'status'));
        self::assertSame(['pending', 'confirmed'], $this->zeile());

        $this->bestaetigen($liste, $token);
        self::assertResponseIsSuccessful();
        self::assertEmailCount(0);
    }

    /** Eine andere Quelle legt dieselbe Adresse gerade an: nichts geschrieben, nichts versprochen — der nächste Klick gelingt. */
    #[DataProvider('listen')]
    public function testBelegtIstKeinErfolg(string $liste): void
    {
        [$id, $token] = $this->eintrag($liste);
        $this->beimSchreiben(fn () => $this->zeileAnlegen('pending'));

        $this->bestaetigen($liste, $token);

        self::assertResponseStatusCodeSame(503);
        self::assertResponseHeaderSame('Retry-After', '5');
        self::assertNull($this->spalte($liste, $id, 'self_confirmed_at'));
        self::assertSame('pending', $this->spalte($liste, $id, 'status'));
        self::assertEmailCount(0);
    }

    // --- Konto bestätigen -----------------------------------------------------------------------------------------

    public function testKontoloeschungGewinntGegenDieBestaetigung(): void
    {
        [$id, $token] = $this->konto(bestaetigt: false);

        $this->nebenher(User::class, fn () => $this->db->executeStatement('DELETE FROM `user` WHERE id = ?', [$id]),
            fn () => $this->client->request('GET', self::LOCALE.'/verify/'.$token));

        self::assertResponseRedirects(self::LOCALE.'/', message: 'Wie ein unbekannter Link.');
        self::assertNull($this->zeile());
    }

    public function testZweiterKlickAufDenKontolinkZugleich(): void
    {
        [$id, $token] = $this->konto(bestaetigt: false);

        $this->nebenher(User::class, function () use ($id): void {
            $this->db->executeStatement('UPDATE `user` SET is_verified = 1, verification_token = NULL, verification_token_expires_at = NULL WHERE id = ?', [$id]);
            $this->zeileAnlegen('synced');
        }, fn () => $this->client->request('GET', self::LOCALE.'/verify/'.$token));

        self::assertResponseRedirects(self::LOCALE.'/login', message: 'Bestätigt ist bestätigt — kein „ungültiger Link“.');
        self::assertSame('synced', $this->zeile()[0] ?? null, 'Der erste Klick hat alles getan.');
    }

    public function testKontobestaetigungNebenAdresswechsel(): void
    {
        [$id, $token] = $this->konto(bestaetigt: false);

        $this->nebenher(User::class, fn () => $this->db->executeStatement("UPDATE `user` SET email = 'bf253-neu@qa.lu' WHERE id = ?", [$id]),
            fn () => $this->client->request('GET', self::LOCALE.'/verify/'.$token));

        self::assertResponseRedirects(self::LOCALE.'/login');
        self::assertNull($this->zeile(), 'Unter der alten Adresse gibt es keine Quelle mehr.');
        self::assertSame('pending', $this->zeile('bf253-neu@qa.lu')[0] ?? null);
    }

    /** Die Bestätigung selbst scheitert nie am Auftragsbuch — und der Kontakt geht dabei nicht verloren. */
    public function testKontobestaetigungNebenGleichzeitigAngelegterZeile(): void
    {
        [$id, $token] = $this->konto(bestaetigt: false);
        $this->beimSchreiben(fn () => $this->zeileAnlegen('synced'));

        $this->client->request('GET', self::LOCALE.'/verify/'.$token);

        self::assertResponseRedirects(self::LOCALE.'/login');
        self::assertSame([1, null, 1], $this->db->fetchNumeric('SELECT is_verified, verification_token, onboarding_due FROM `user` WHERE id = ?', [$id]));
        self::assertSame('pending', $this->zeile()[0] ?? null);
    }

    public function testKontobestaetigungBeiDauerhaftBelegtemAuftragsbuch(): void
    {
        [$id, $token] = $this->konto(bestaetigt: false);
        $this->zeileAnlegen('synced');
        static::getContainer()->set(MarketingContactRepository::class, new class(static::getContainer()->get(ManagerRegistry::class)) extends MarketingContactRepository {
            public function findForUpdate(int $id): ?MarketingContact
            {
                return null;
            }
        });

        $this->client->request('GET', self::LOCALE.'/verify/'.$token);

        self::assertResponseRedirects(self::LOCALE.'/login');
        self::assertSame([1, null, 1], $this->db->fetchNumeric('SELECT is_verified, verification_token, onboarding_due FROM `user` WHERE id = ?', [$id]));
        self::assertSame('synced', $this->zeile()[0] ?? null, 'An der belegten Zeile vorbei wird nicht geschrieben.');
    }

    /**
     * Unter der NEUEN Adresse bestätigt im selben Augenblick jemand einen Eintrag: kein 500er, und der Link gilt weiter — ob
     * die alte Zeile umzieht oder das Konto eine eigene bekäme, weil unter der alten Adresse ein Eintrag bleibt (BF-254).
     */
    #[TestWith([false])]
    #[TestWith([true])]
    public function testAdresswechselNebenGleichzeitigAngelegterZeile(bool $eintragBleibt): void
    {
        [$id] = $this->konto(bestaetigt: true);
        $konto = $this->em->find(User::class, $id);
        $token = $konto->requestEmailChange('bf253-neu@qa.lu');
        // Ohne Einwilligung nähme das Konto die Zeile nicht mit (BF-254).
        $konto->setMarketingConsentAt(new \DateTimeImmutable('2026-12-01 10:00:00'));
        $this->em->flush();
        $this->zeileAnlegen('synced');
        if ($eintragBleibt) {
            [$eintrag] = $this->eintrag('partner');
            $this->db->update('partner_waitlist_entry', ['self_confirmed_at' => '2026-12-01 10:00:00'], ['id' => $eintrag]);
            $this->em->clear();
        }
        $this->beimSchreiben(fn () => $this->zeileAnlegen('pending', 'bf253-neu@qa.lu'));

        $this->client->request('GET', self::LOCALE.'/verify/email-change/'.$token);

        self::assertResponseStatusCodeSame(503);
        self::assertResponseHeaderSame('Retry-After', '5');
        self::assertSame([self::ADRESSE, $token], $this->db->fetchNumeric('SELECT email, pending_email_token FROM `user` WHERE id = ?', [$id]));
        self::assertSame('synced', $this->zeile()[0] ?? null);
    }

    // --- Abonnieren -----------------------------------------------------------------------------------------------

    public function testKontoloeschungGewinntGegenDasAbonnieren(): void
    {
        [$id] = $this->konto(bestaetigt: true);

        $this->abonnieren(fn () => $this->db->executeStatement('DELETE FROM `user` WHERE id = ?', [$id]));

        self::assertResponseRedirects(self::LOCALE.'/profile');
        self::assertNull($this->zeile());
    }

    public function testAbonnierenNebenAdresswechsel(): void
    {
        [$id] = $this->konto(bestaetigt: true);

        $this->abonnieren(fn () => $this->db->executeStatement("UPDATE `user` SET email = 'bf253-neu@qa.lu' WHERE id = ?", [$id]));

        self::assertNull($this->zeile());
        self::assertSame('pending', $this->zeile('bf253-neu@qa.lu')[0] ?? null);
    }

    public function testAbonnierenBeiBelegterAdresseIstKeinErfolg(): void
    {
        [$id] = $this->konto(bestaetigt: true);

        $this->abonnieren(null, fn () => $this->zeileAnlegen('pending'));

        self::assertResponseStatusCodeSame(503);
        self::assertResponseHeaderSame('Retry-After', '5');
        self::assertNull($this->db->fetchOne('SELECT marketing_consent_at FROM `user` WHERE id = ?', [$id]));
    }

    // --- Hilfen ---------------------------------------------------------------------------------------------------

    private function bestaetigen(string $liste, string $token, ?\Closure $nebenher = null): void
    {
        $pfad = match ($liste) {
            'partner' => '/partner/confirmation/',
            'organisation' => '/organisationen/confirmation/',
            'app' => '/app/confirmation/',
        };
        $this->nebenher(self::klasse($liste), $nebenher, fn () => $this->client->request('GET', self::LOCALE.$pfad.$token));
    }

    private function abonnieren(?\Closure $nebenher, ?\Closure $beimSchreiben = null): void
    {
        $this->loginAs($this->client, self::ADRESSE);
        $form = $this->formByAction($this->client->request('GET', self::LOCALE.'/profile'), '/profile/newsletter');
        self::assertSame('subscribe', $form->get('action')->getValue());
        null === $beimSchreiben || $this->beimSchreiben($beimSchreiben);
        $this->nebenher(User::class, $nebenher, fn () => $this->client->submit($form));
    }

    /**
     * @param class-string  $klasse   nach dem Laden dieser Entity läuft `$nebenher`, einmal
     */
    private function nebenher(string $klasse, ?\Closure $nebenher, \Closure $anfrage): void
    {
        $this->em->clear();
        if (null === $nebenher) {
            $anfrage();

            return;
        }

        $lauscher = new class($klasse, $nebenher) {
            public bool $eingetreten = false;

            public function __construct(private readonly string $klasse, private readonly \Closure $nebenher)
            {
            }

            public function postLoad(PostLoadEventArgs $args): void
            {
                if (!$this->eingetreten && $args->getObject() instanceof $this->klasse) {
                    $this->eingetreten = true;
                    ($this->nebenher)();
                }
            }
        };
        $this->em->getEventManager()->addEventListener(Events::postLoad, $lauscher);
        try {
            $anfrage();
        } finally {
            $this->em->getEventManager()->removeEventListener(Events::postLoad, $lauscher);
        }
        self::assertTrue($lauscher->eingetreten, 'Voraussetzung: Das andere geschah dazwischen.');
    }

    /** Einmal, unmittelbar bevor die nächste Anfrage schreibt. */
    private function beimSchreiben(\Closure $nebenher): void
    {
        $this->em->getEventManager()->addEventListener(Events::preFlush, new class($nebenher) {
            private bool $scharf = true;

            public function __construct(private readonly \Closure $nebenher)
            {
            }

            public function preFlush(): void
            {
                if ($this->scharf) {
                    $this->scharf = false;
                    ($this->nebenher)();
                }
            }
        });
    }

    /** @return array{int, string} Nummer und Token */
    private function eintrag(string $liste): array
    {
        $seit = new \DateTimeImmutable('-1 hour');
        $eintrag = match ($liste) {
            'partner' => (new PartnerWaitlistEntry())->setRestaurantName('Bf253')->setContactName('Bf253')->setLocality('Esch'),
            'organisation' => (new OrganisationWaitlistEntry())->setType(OrganisationType::COMPANY)->setOrganisationName('Bf253')->setContactName('Bf253'),
            'app' => (new AppWaitlistEntry())->setPlatform(AppPlatform::IOS),
        };
        $eintrag->setEmail(self::ADRESSE)->setLocale('de')->setConsentAt($seit)->setMarketingConsentAt($seit);
        $token = $eintrag->generateConfirmationToken();
        $this->em->persist($eintrag);
        $this->em->flush();

        return [(int) $eintrag->getId(), $token];
    }

    /** @return array{int, string} Nummer und Token; ein bestätigtes Konto hat noch nicht abonniert */
    private function konto(bool $bestaetigt): array
    {
        $konto = (new User())->setName('Bf253')->setEmail(self::ADRESSE)->setPassword('unbenutzt')->setRoles([])->setIsVerified($bestaetigt);
        $token = $bestaetigt ? '' : $konto->generateVerificationToken();
        $bestaetigt || $konto->setMarketingConsentAt(new \DateTimeImmutable('-1 hour'));
        $this->em->persist($konto);
        $this->em->flush();

        return [(int) $konto->getId(), $token];
    }

    private function zeileAnlegen(string $zustand, string $email = self::ADRESSE): void
    {
        $this->db->insert('marketing_contact', [
            'email' => $email, 'locale' => 'de', 'origin' => 'partner', 'sync_state' => $zustand, 'attempts' => 0,
            'consent_at' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00',
        ]);
    }

    /** @return class-string<WaitlistEntryInterface> */
    private static function klasse(string $liste): string
    {
        return match ($liste) {
            'partner' => PartnerWaitlistEntry::class,
            'organisation' => OrganisationWaitlistEntry::class,
            'app' => AppWaitlistEntry::class,
        };
    }

    private function spalte(string $liste, int $id, string $spalte): mixed
    {
        return $this->db->fetchOne("SELECT $spalte FROM {$liste}_waitlist_entry WHERE id = ?", [$id]);
    }

    /** @return list<string|null>|null Zustand und Vertriebsstatus der Zeile */
    private function zeile(string $email = self::ADRESSE): ?array
    {
        return $this->db->fetchNumeric('SELECT sync_state, funnel_status FROM marketing_contact WHERE email = ?', [$email]) ?: null;
    }
}
