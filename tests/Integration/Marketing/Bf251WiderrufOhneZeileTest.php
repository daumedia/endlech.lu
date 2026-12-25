<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Account\AccountDeleter;
use App\Account\NewsletterSubscription;
use App\Entity\AppWaitlistEntry;
use App\Entity\MarketingContact;
use App\Entity\OrganisationWaitlistEntry;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\AppPlatform;
use App\Enum\OrganisationType;
use App\Enum\WaitlistStatus;
use App\Marketing\ContactWriteResult;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use App\Repository\AppWaitlistEntryRepository;
use App\Repository\BoardIdeaRepository;
use App\Repository\MarketingContactRepository;
use App\Repository\UserRepository;
use App\Service\AvatarUploadService;
use App\Waitlist\WaitlistConfirmationService;
use App\Waitlist\WaitlistEntryInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\PDO\Exception as TreiberFehler;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Event\PreFlushEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Repository\RepositoryFactory;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * BF-251 — jemand nimmt seine Einwilligung zurück, während die Verwaltung (oder der Bestandsimport) für denselben Eintrag
 * die Zeile im Auftragsbuch erst anlegt.
 *
 * ⚠ **Zwei echte Verbindungen, an DAMA vorbei.** Die Reparatur ist eine Sperre, und in einer gemeinsamen Verbindung hält
 * die niemanden auf. Was hier geschrieben wird, bleibt deshalb stehen; `aufraeumen()` entfernt es.
 */
final class Bf251WiderrufOhneZeileTest extends KernelTestCase
{
    private const string ADRESSE = 'bf251@qa.lu';

    /** Der Mensch, der zurücknimmt. */
    private EntityManagerInterface $em;
    private Connection $db;

    /** Die Verwaltung. */
    private EntityManagerInterface $verwaltung;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = $this->eigeneVerbindung();
        $this->db = $this->em->getConnection();
        $this->verwaltung = $this->eigeneVerbindung();
        $this->aufraeumen();
    }

    protected function tearDown(): void
    {
        foreach ([$this->verwaltung->getConnection(), $this->db] as $db) {
            while ($db->isTransactionActive()) {
                $db->rollBack();
            }
        }
        $this->aufraeumen();
        $this->verwaltung->getConnection()->close();
        $this->db->close();
        parent::tearDown();
    }

    /** @return iterable<string, array{string}> */
    public static function listen(): iterable
    {
        yield 'Partner' => ['partner'];
        yield 'Organisation' => ['organisation'];
        yield 'App' => ['app'];
    }

    #[DataProvider('listen')]
    public function testWiderrufNebenStatuswechsel(string $liste): void
    {
        $id = $this->eintrag($liste);
        $ergebnis = null;
        $contacts = $this->contacts($this->em, function () use ($liste, $id, &$ergebnis): void {
            $ergebnis = $this->statuswechsel($liste, $id);
        });

        self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $this->widerrufen($liste, $id, $contacts));

        self::assertNotNull($ergebnis, 'Voraussetzung: Der Statuswechsel lief dazwischen.');
        self::assertFalse($this->db->fetchOne("SELECT id FROM {$liste}_waitlist_entry WHERE id = ?", [$id]));
        self::assertContains($this->zustand(), [false, 'removal_pending'], 'Niemand darf mehr zur Eintragung anstehen.');
        self::assertSame(ContactWriteResult::SourceGone, $this->statuswechsel($liste, $id, neu: true));
        self::assertContains($this->zustand(), [false, 'removal_pending']);
    }

    /** `revokeForAccount()` nimmt auch die Einwilligung der Wartelisten zurück — dieselbe Lücke. */
    public function testAbbestellenImProfilNebenStatuswechsel(): void
    {
        $konto = $this->konto();
        $id = $this->eintrag('partner');
        $contacts = $this->contacts($this->em, fn () => $this->statuswechsel('partner', $id));

        self::assertTrue((new NewsletterSubscription(new MarketingContactRegistry($contacts, $this->em), new FreshContactWriter($this->em, $contacts)))->unsubscribe($this->em->find(User::class, $konto)));

        self::assertNull($this->db->fetchOne('SELECT marketing_consent_at FROM partner_waitlist_entry WHERE id = ?', [$id]));
        $this->niemandWirdEingetragen();
        self::assertSame(ContactWriteResult::Written, $this->statuswechsel('partner', $id, neu: true), 'Der Eintrag besteht weiter.');
        $this->niemandWirdEingetragen();
    }

    public function testKontoloeschungNebenStatuswechselDerVormerkung(): void
    {
        $konto = $this->konto();
        $id = $this->eintrag('app');
        $contacts = $this->contacts($this->em, fn () => $this->statuswechsel('app', $id, neu: true));

        $this->loeschen($konto, $contacts);

        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM `user` WHERE email = ?', [self::ADRESSE]));
        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM app_waitlist_entry WHERE email = ?', [self::ADRESSE]));
        self::assertContains($this->zustand(), [false, 'removal_pending']);
    }

    /**
     * Zwei Widerrufe derselben Adresse zugleich. Jeder hielt den Eintrag des anderen noch für eine gültige Quelle, beide
     * schrieben die Zeile auf `pending` fort — und beide Einträge waren weg.
     */
    public function testZweiWiderrufeDerselbenAdresse(): void
    {
        $partner = $this->eintrag('partner');
        $organisation = $this->eintrag('organisation');
        $this->statuswechsel('partner', $partner);
        $this->verwaltung->clear();
        $this->verwaltung->getConnection()->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
        $anderer = function (): bool {
            $eintrag = $this->verwaltung->getRepository(OrganisationWaitlistEntry::class)->findOneBy(['email' => self::ADRESSE]);
            try {
                $this->dienst($this->verwaltung, $this->contacts($this->verwaltung))->revoke($eintrag);

                return true;
            } catch (ServiceUnavailableHttpException) {
                return false;
            }
        };
        $lauscher = new class($this->em, $anderer) {
            public ?bool $fertig = null;

            public function __construct(private readonly EntityManagerInterface $em, private readonly \Closure $anderer)
            {
            }

            public function postLoad(PostLoadEventArgs $args): void
            {
                if (null === $this->fertig && $args->getObjectManager() === $this->em && $args->getObject() instanceof OrganisationWaitlistEntry) {
                    $this->fertig = false;
                    $this->fertig = ($this->anderer)();
                }
            }
        };
        $this->em->getEventManager()->addEventListener(Events::postLoad, $lauscher);
        try {
            self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $this->widerrufen('partner', $partner, $this->contacts($this->em)));
        } finally {
            $this->em->getEventManager()->removeEventListener(Events::postLoad, $lauscher);
        }
        self::assertNotNull($lauscher->fertig, 'Voraussetzung: Der zweite Widerruf lief dazwischen.');
        $lauscher->fertig || self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $this->widerrufen('organisation', $organisation, $this->contacts($this->em)));

        self::assertSame('removal_pending', $this->zustand());
    }

    /** Umgekehrt: Die Verwaltung schreibt gerade. Der Widerruf wartet; bekommt er keinen Platz, ist NICHTS geschehen. */
    public function testWiderrufWartetAufDenStatuswechselUndMeldetKeinenFalschenErfolg(): void
    {
        $id = $this->eintrag('partner');
        $this->db->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
        $gemeldet = null;

        $ergebnis = $this->statuswechsel('partner', $id, waehrenddessen: function () use ($id, &$gemeldet): void {
            try {
                $gemeldet = $this->widerrufen('partner', $id, $this->contacts($this->em));
            } catch (ServiceUnavailableHttpException $e) {
                $gemeldet = $e->getHeaders()['Retry-After'] ?? null;
            }
        });

        self::assertSame(ContactWriteResult::Written, $ergebnis);
        self::assertNotNull($gemeldet);
        self::assertNotSame(WaitlistConfirmationService::RESULT_REVOKED, $gemeldet, 'Nicht als gelungen melden, was nicht gelang.');
        self::assertNotFalse($this->db->fetchOne('SELECT id FROM partner_waitlist_entry WHERE id = ?', [$id]));
        self::assertSame('pending', $this->zustand());

        self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $this->widerrufen('partner', $id, $this->contacts($this->em)));
        self::assertSame('removal_pending', $this->zustand(), 'Der zweite Anlauf sieht die eben angelegte Zeile.');
    }

    /** Bricht MySQL eine Verklemmung zulasten des Widerrufs auf, versucht er es neu. */
    public function testVerklemmungWirdWiederholt(): void
    {
        $id = $this->eintrag('partner');
        $this->statuswechsel('partner', $id);
        $contacts = $this->contacts($this->em);
        $contacts->verklemmungen = 2;

        self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $this->widerrufen('partner', $id, $contacts));

        self::assertSame(0, $contacts->verklemmungen);
        self::assertFalse($this->db->fetchOne('SELECT id FROM partner_waitlist_entry WHERE id = ?', [$id]));
        self::assertSame('removal_pending', $this->zustand());
    }

    public function testDauerndeVerklemmungAendertNichts(): void
    {
        $id = $this->eintrag('partner');
        $this->statuswechsel('partner', $id);
        $contacts = $this->contacts($this->em);
        $contacts->verklemmungen = \PHP_INT_MAX;

        try {
            $this->widerrufen('partner', $id, $contacts);
            self::fail('Ein gescheiterter Widerruf darf nicht gelungen heißen.');
        } catch (ServiceUnavailableHttpException) {
        }

        self::assertNotFalse($this->db->fetchOne('SELECT id FROM partner_waitlist_entry WHERE id = ?', [$id]));
        self::assertSame('pending', $this->zustand());
    }

    /** Scheitert das Schreiben selbst, ist der EntityManager zu — kein neuer Versuch auf halbem Stand. */
    public function testFehlerBeimSchreibenAendertNichts(): void
    {
        $id = $this->eintrag('partner');
        $this->statuswechsel('partner', $id);
        $lauscher = new class(self::verklemmung()) {
            public int $aufrufe = 0;

            public function __construct(private readonly DeadlockException $fehler)
            {
            }

            public function preFlush(PreFlushEventArgs $args): void
            {
                ++$this->aufrufe;
                throw $this->fehler;
            }
        };
        $this->em->getEventManager()->addEventListener(Events::preFlush, $lauscher);
        try {
            $this->widerrufen('partner', $id, $this->contacts($this->em));
            self::fail('Ein gescheiterter Widerruf darf nicht gelungen heißen.');
        } catch (ServiceUnavailableHttpException) {
        } finally {
            $this->em->getEventManager()->removeEventListener(Events::preFlush, $lauscher);
        }

        self::assertSame(1, $lauscher->aufrufe);
        self::assertFalse($this->db->isTransactionActive());
        self::assertNotFalse($this->db->fetchOne('SELECT id FROM partner_waitlist_entry WHERE id = ?', [$id]));
        self::assertSame('pending', $this->zustand());
    }

    /** Zwei Klicks zugleich: Der zweite hat den Eintrag noch geladen, findet ihn unter der Sperre aber nicht mehr. */
    public function testZweiterKlickZugleich(): void
    {
        $id = $this->eintrag('partner');
        $this->statuswechsel('partner', $id);
        $this->verwaltung->clear();
        $geladen = $this->verwaltung->find(PartnerWaitlistEntry::class, $id);
        self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $this->widerrufen('partner', $id, $this->contacts($this->em)));
        // Der Lauf war schon da.
        $this->db->executeStatement('DELETE FROM marketing_contact WHERE email = ?', [self::ADRESSE]);

        self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $this->dienst($this->verwaltung, $this->contacts($this->verwaltung))->revoke($geladen));
        self::assertFalse($this->zustand());
    }

    /** Das Konto trägt inzwischen eine andere Adresse als beim Anfragebeginn: Gesperrt und gelöscht wird unter der neuen. */
    public function testAdresswechselDazwischen(): void
    {
        $konto = $this->em->find(User::class, $this->konto());
        $neu = 'bf251-neu@qa.lu';
        $this->db->executeStatement('UPDATE `user` SET email = ? WHERE id = ?', [$neu, $konto->getId()]);
        $this->db->insert('marketing_contact', [
            'email' => $neu, 'locale' => 'de', 'origin' => 'account', 'sync_state' => 'synced', 'attempts' => 0,
            'consent_at' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00',
        ]);

        self::assertTrue((new NewsletterSubscription(new MarketingContactRegistry($this->contacts($this->em), $this->em), new FreshContactWriter($this->em, $this->contacts($this->em))))->unsubscribe($konto));

        self::assertSame('blacklist_pending', $this->zustand($neu));
    }

    /** @return iterable<string, array{string, string|false}> */
    public static function verschiebungen(): iterable
    {
        yield 'umgezogen' => ["UPDATE marketing_contact SET email = 'bf251-neu@qa.lu' WHERE email = 'bf251@qa.lu'", 'pending'];
        yield 'vom Lauf gelöscht' => ["DELETE FROM marketing_contact WHERE email = 'bf251@qa.lu'", false];
    }

    /** Zwischen Nachschlagen und Sperren: Der Löschauftrag darf nicht an der Zeile einer anderen Adresse landen. */
    #[DataProvider('verschiebungen')]
    public function testZeileVerschwindetVorDerSperre(string $sql, string|false $unterNeuer): void
    {
        $id = $this->eintrag('partner');
        $this->statuswechsel('partner', $id);
        $contacts = $this->contacts($this->em, fn () => $this->verwaltung->getConnection()->executeStatement($sql));

        self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $this->widerrufen('partner', $id, $contacts));

        self::assertFalse($this->zustand());
        self::assertSame($unterNeuer, $this->zustand('bf251-neu@qa.lu'));
    }

    // --- Anfragen -------------------------------------------------------------------------------------------------

    private function widerrufen(string $liste, int $id, MarketingContactRepository $contacts): string
    {
        $this->em->clear();
        $eintrag = $this->em->find(self::klasse($liste), $id);
        self::assertInstanceOf(WaitlistEntryInterface::class, $eintrag);

        return $this->dienst($this->em, $contacts)->revoke($eintrag);
    }

    private function dienst(EntityManagerInterface $em, MarketingContactRepository $contacts): WaitlistConfirmationService
    {
        return new WaitlistConfirmationService(
            $em,
            self::createStub(MailerInterface::class),
            self::createStub(TranslatorInterface::class),
            self::createStub(UrlGeneratorInterface::class),
            'team@qa.lu',
            new MarketingContactRegistry($contacts, $em),
            new FreshContactWriter($em, $contacts),
        );
    }

    private function loeschen(int $konto, MarketingContactRepository $contacts): void
    {
        $doctrine = $this->doctrine($this->em);
        (new AccountDeleter(
            $this->em,
            new UserRepository($doctrine),
            new AvatarUploadService(sys_get_temp_dir().'/bf251-gibt-es-nicht', $this->em),
            new MarketingContactRegistry($contacts, $this->em),
            new BoardIdeaRepository($doctrine),
            new AppWaitlistEntryRepository($doctrine),
        ))->delete($this->em->find(User::class, $konto));
    }

    /** Wie `AdminWaitlistController::applyStatus()`, in der zweiten Verbindung. */
    private function statuswechsel(string $liste, int $id, ?\Closure $waehrenddessen = null, bool $neu = false): ContactWriteResult
    {
        $eintrag = $this->verwaltung->find(self::klasse($liste), $id);
        if ($neu && null === $eintrag) {
            return ContactWriteResult::SourceGone;
        }
        self::assertInstanceOf(WaitlistEntryInterface::class, $eintrag);
        $contacts = $this->contacts($this->verwaltung);
        $registry = new MarketingContactRegistry($contacts, $this->verwaltung);

        return (new FreshContactWriter($this->verwaltung, $contacts))->write($eintrag, static function () use ($eintrag, $registry, $waehrenddessen): void {
            $eintrag->setStatus(WaitlistStatus::CONTACTED);
            $registry->recordWaitlistEntry($eintrag);
            null === $waehrenddessen || $waehrenddessen();
        });
    }

    // --- Aufbau ---------------------------------------------------------------------------------------------------

    private function eintrag(string $liste): int
    {
        $seit = new \DateTimeImmutable('-1 day');
        $eintrag = match ($liste) {
            'partner' => (new PartnerWaitlistEntry())->setRestaurantName('Bf251')->setContactName('Bf251')->setLocality('Esch'),
            'organisation' => (new OrganisationWaitlistEntry())->setType(OrganisationType::COMPANY)->setOrganisationName('Bf251')->setContactName('Bf251'),
            'app' => (new AppWaitlistEntry())->setPlatform(AppPlatform::IOS),
        };
        $eintrag->setEmail(self::ADRESSE)->setLocale('de')->setConsentAt($seit)->setMarketingConsentAt($seit);
        $eintrag->confirm();
        $this->em->persist($eintrag);
        $this->em->flush();

        return (int) $eintrag->getId();
    }

    private function konto(): int
    {
        $konto = (new User())->setName('Bf251')->setEmail(self::ADRESSE)->setPassword('unbenutzt')->setRoles([])
            ->setIsVerified(true)->setMarketingConsentAt(new \DateTimeImmutable('-1 day'));
        $this->em->persist($konto);
        $this->em->flush();

        return (int) $konto->getId();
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

    private function niemandWirdEingetragen(): void
    {
        self::assertSame(0, (int) $this->db->fetchOne(
            "SELECT COUNT(*) FROM marketing_contact WHERE email = ? AND sync_state <> 'removal_pending' AND (revoked_at IS NULL OR consent_at > revoked_at)",
            [self::ADRESSE],
        ), 'Niemand darf mehr zur Eintragung anstehen.');
    }

    private function zustand(string $email = self::ADRESSE): string|false
    {
        return $this->db->fetchOne('SELECT sync_state FROM marketing_contact WHERE email = ?', [$email]);
    }

    private function aufraeumen(): void
    {
        foreach (['marketing_contact', 'partner_waitlist_entry', 'organisation_waitlist_entry', 'app_waitlist_entry', '`user`'] as $tabelle) {
            foreach ($this->db->fetchFirstColumn("SELECT id FROM $tabelle WHERE email LIKE 'bf251%@qa.lu'") as $id) {
                $this->db->executeStatement("DELETE FROM $tabelle WHERE id = ?", [$id]);
            }
        }
    }

    private static function verklemmung(): DeadlockException
    {
        return new DeadlockException(TreiberFehler::new(new \PDOException('Deadlock found')), null);
    }

    private function eigeneVerbindung(): EntityManagerInterface
    {
        $vorlage = static::getContainer()->get(EntityManagerInterface::class);
        $konfiguration = clone $vorlage->getConfiguration();
        $konfiguration->setRepositoryFactory(new class implements RepositoryFactory {
            public function getRepository(EntityManagerInterface $entityManager, string $entityName): EntityRepository
            {
                return new EntityRepository($entityManager, $entityManager->getClassMetadata($entityName));
            }
        });

        // Ohne die Konfiguration des Containers — darüber hinge die Verbindung wieder an DAMA.
        return new EntityManager(DriverManager::getConnection($vorlage->getConnection()->getParams()), $konfiguration, $vorlage->getEventManager());
    }

    private function doctrine(EntityManagerInterface $em): ManagerRegistry
    {
        $doctrine = self::createStub(ManagerRegistry::class);
        $doctrine->method('getManagerForClass')->willReturn($em);

        return $doctrine;
    }

    /** @param \Closure|null $nachDemNachschlagen läuft einmal, nachdem im Auftragsbuch nachgeschlagen wurde */
    private function contacts(EntityManagerInterface $em, ?\Closure $nachDemNachschlagen = null): MarketingContactRepository
    {
        $contacts = new class($this->doctrine($em)) extends MarketingContactRepository {
            public ?\Closure $danach = null;
            public int $verklemmungen = 0;
            public ?DeadlockException $fehler = null;

            public function findOneByEmail(string $email): ?MarketingContact
            {
                $gefunden = parent::findOneByEmail($email);
                [$danach, $this->danach] = [$this->danach, null];
                null === $danach || $danach();

                return $gefunden;
            }

            public function findForUpdate(int $id): ?MarketingContact
            {
                if ($this->verklemmungen > 0) {
                    --$this->verklemmungen;
                    throw $this->fehler;
                }

                return parent::findForUpdate($id);
            }
        };
        $contacts->danach = $nachDemNachschlagen;
        $contacts->fehler = self::verklemmung();

        return $contacts;
    }
}
