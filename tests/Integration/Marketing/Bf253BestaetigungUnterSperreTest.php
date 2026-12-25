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
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Repository\RepositoryFactory;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Rest von BF-251 — jemand bestätigt oder abonniert (legt die Zeile an), während derselbe Eintrag widerrufen bzw. dasselbe
 * Konto gelöscht wird.
 *
 * ⚠ **Zwei echte Verbindungen, an DAMA vorbei**, wie in `Bf251WiderrufOhneZeileTest`. Das andere läuft einmal nach dem
 * ersten Nachschlagen (vor der Sperre) und einmal nach dem zweiten (unter der Sperre; dort bekommt es keinen Platz).
 */
final class Bf253BestaetigungUnterSperreTest extends KernelTestCase
{
    private const string ADRESSE = 'bf253-sperre@qa.lu';

    /** Wer bestätigt oder abonniert. */
    private EntityManagerInterface $em;
    private Connection $db;

    /** Wer zurücknimmt. */
    private EntityManagerInterface $andere;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = $this->eigeneVerbindung();
        $this->db = $this->em->getConnection();
        $this->andere = $this->eigeneVerbindung();
        $this->andere->getConnection()->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
        $this->aufraeumen();
    }

    protected function tearDown(): void
    {
        foreach ([$this->andere->getConnection(), $this->db] as $db) {
            while ($db->isTransactionActive()) {
                $db->rollBack();
            }
        }
        $this->aufraeumen();
        $this->andere->getConnection()->close();
        $this->db->close();
        parent::tearDown();
    }

    /** @return iterable<string, array{string, int}> Warteliste, nach dem wievielten Nachschlagen */
    public static function listen(): iterable
    {
        foreach (['partner', 'organisation', 'app'] as $liste) {
            yield "$liste, vor der Sperre" => [$liste, 1];
            yield "$liste, unter der Sperre" => [$liste, 2];
        }
    }

    #[DataProvider('listen')]
    public function testWiderrufNebenDemBestaetigungsklick(string $liste, int $wann): void
    {
        $id = $this->eintrag($liste);
        $widerrufen = $this->versuch(function () use ($liste, $id): void {
            $this->andere->clear();
            $this->dienst($this->andere, $this->contacts($this->andere))->revoke($this->andere->find(self::klasse($liste), $id));
        });
        $gelungen = null;
        $contacts = $this->contacts($this->em, function () use ($widerrufen, &$gelungen): void {
            $gelungen = $widerrufen();
        }, $wann);

        $ergebnis = $this->dienst($this->em, $contacts)->confirm($this->em->find(self::klasse($liste), $id));

        self::assertSame(1 === $wann, $gelungen, 'Vor der Sperre kommt der Widerruf durch, unter ihr nicht.');
        self::assertSame($gelungen ? WaitlistConfirmationService::RESULT_INVALID : WaitlistConfirmationService::RESULT_CONFIRMED, $ergebnis);

        if (!$gelungen) {
            self::assertSame('pending', $this->zustand());
            self::assertTrue($widerrufen(), 'Der nächste Anlauf sieht die eben angelegte Zeile.');
        }

        self::assertFalse($this->db->fetchOne("SELECT id FROM {$liste}_waitlist_entry WHERE id = ?", [$id]));
        self::assertSame($gelungen ? false : 'removal_pending', $this->zustand());
    }

    /** Beide haben den Eintrag geladen, bevor einer schreibt: genau eine Bestätigung. */
    public function testZweiKlicksEineBestaetigung(): void
    {
        $id = $this->eintrag('app');
        $zweiter = $this->andere->find(AppWaitlistEntry::class, $id);
        $erster = $this->em->find(AppWaitlistEntry::class, $id);

        self::assertSame(WaitlistConfirmationService::RESULT_CONFIRMED, $this->dienst($this->em, $this->contacts($this->em))->confirm($erster));
        self::assertSame(WaitlistConfirmationService::RESULT_ALREADY, $this->dienst($this->andere, $this->contacts($this->andere))->confirm($zweiter));
    }

    /** Zweiter Klick, während der erste noch schreibt: Er bekommt keinen Platz und behauptet keinen Erfolg. */
    public function testZweiterKlickUnterDerSperre(): void
    {
        $id = $this->eintrag('app');
        $zweiter = $this->andere->find(AppWaitlistEntry::class, $id);
        $klicken = $this->versuch(fn () => $this->dienst($this->andere, $this->contacts($this->andere))->confirm($zweiter));
        $gelungen = null;
        $contacts = $this->contacts($this->em, function () use ($klicken, &$gelungen): void {
            $gelungen = $klicken();
        }, 2);

        self::assertSame(WaitlistConfirmationService::RESULT_CONFIRMED, $this->dienst($this->em, $contacts)->confirm($this->em->find(AppWaitlistEntry::class, $id)));
        self::assertFalse($gelungen);
        self::assertSame(WaitlistConfirmationService::RESULT_ALREADY, $this->dienst($this->andere, $this->contacts($this->andere))->confirm($zweiter));
    }

    /** @return iterable<string, array{int}> */
    public static function zeitpunkte(): iterable
    {
        yield 'vor der Sperre' => [1];
        yield 'unter der Sperre' => [2];
    }

    #[DataProvider('zeitpunkte')]
    public function testKontoloeschungNebenDemAbonnieren(int $wann): void
    {
        $konto = (new User())->setName('Bf253')->setEmail(self::ADRESSE)->setPassword('unbenutzt')->setRoles([])->setIsVerified(true);
        $this->em->persist($konto);
        $this->em->flush();
        $id = (int) $konto->getId();
        $loeschen = $this->versuch(function () use ($id): void {
            $this->andere->clear();
            $this->loeschen($this->andere->find(User::class, $id));
        });
        $gelungen = null;
        $contacts = $this->contacts($this->em, function () use ($loeschen, &$gelungen): void {
            $gelungen = $loeschen();
        }, $wann);

        $geaendert = (new NewsletterSubscription(new MarketingContactRegistry($contacts, $this->em), new FreshContactWriter($this->em, $contacts)))->subscribe($konto, 'de');

        self::assertSame(1 === $wann, $gelungen);
        self::assertSame(!$gelungen, $geaendert);
        $gelungen || self::assertTrue($loeschen());
        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM `user` WHERE id = ?', [$id]));
        self::assertSame($gelungen ? false : 'removal_pending', $this->zustand());
    }

    // --- Anfragen -------------------------------------------------------------------------------------------------

    /** @return \Closure(): bool ob es gelang; `false`, wenn kein Platz zu bekommen war */
    private function versuch(\Closure $anfrage): \Closure
    {
        return static function () use ($anfrage): bool {
            try {
                $anfrage();

                return true;
            } catch (ServiceUnavailableHttpException) {
                return false;
            }
        };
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

    private function loeschen(User $konto): void
    {
        $doctrine = $this->doctrine($this->andere);
        (new AccountDeleter(
            $this->andere,
            new UserRepository($doctrine),
            new AvatarUploadService(sys_get_temp_dir().'/bf253-gibt-es-nicht', $this->andere),
            new MarketingContactRegistry($this->contacts($this->andere), $this->andere),
            new BoardIdeaRepository($doctrine),
            new AppWaitlistEntryRepository($doctrine),
        ))->delete($konto);
    }

    // --- Aufbau ---------------------------------------------------------------------------------------------------

    private function eintrag(string $liste): int
    {
        $seit = new \DateTimeImmutable('-1 hour');
        $eintrag = match ($liste) {
            'partner' => (new PartnerWaitlistEntry())->setRestaurantName('Bf253')->setContactName('Bf253')->setLocality('Esch'),
            'organisation' => (new OrganisationWaitlistEntry())->setType(OrganisationType::COMPANY)->setOrganisationName('Bf253')->setContactName('Bf253'),
            'app' => (new AppWaitlistEntry())->setPlatform(AppPlatform::IOS),
        };
        $eintrag->setEmail(self::ADRESSE)->setLocale('de')->setConsentAt($seit)->setMarketingConsentAt($seit);
        $this->em->persist($eintrag);
        $this->em->flush();
        $id = (int) $eintrag->getId();
        $this->em->clear();

        return $id;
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

    private function zustand(): string|false
    {
        return $this->db->fetchOne('SELECT sync_state FROM marketing_contact WHERE email = ?', [self::ADRESSE]);
    }

    private function aufraeumen(): void
    {
        foreach (['marketing_contact', 'partner_waitlist_entry', 'organisation_waitlist_entry', 'app_waitlist_entry', '`user`'] as $tabelle) {
            foreach ($this->db->fetchFirstColumn("SELECT id FROM $tabelle WHERE email = ?", [self::ADRESSE]) as $id) {
                $this->db->executeStatement("DELETE FROM $tabelle WHERE id = ?", [$id]);
            }
        }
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

    /** @param \Closure|null $danach läuft einmal, nachdem zum `$wann`-ten Mal im Auftragsbuch nachgeschlagen wurde */
    private function contacts(EntityManagerInterface $em, ?\Closure $danach = null, int $wann = 1): MarketingContactRepository
    {
        $contacts = new class($this->doctrine($em)) extends MarketingContactRepository {
            public ?\Closure $danach = null;
            public int $wann = 1;

            public function findOneByEmail(string $email): ?MarketingContact
            {
                $gefunden = parent::findOneByEmail($email);
                if (0 === --$this->wann && null !== $this->danach) {
                    ($this->danach)();
                }

                return $gefunden;
            }
        };
        $contacts->danach = $danach;
        $contacts->wann = $wann;

        return $contacts;
    }
}
