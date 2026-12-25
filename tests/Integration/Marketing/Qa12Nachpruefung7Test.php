<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Marketing\BrevoContactClient;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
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
 * QA Feature 12 — achter Durchlauf (siebte Nachprüfung, 2026-12-25).
 *
 * BF-255: `changeEmail()` las die Zeile der NEUEN Adresse ohne Sperre; `withdraw()` sperrte nur die alte. Widerrief im
 * selben Augenblick jemand den Wartelisten-Eintrag unter der neuen Adresse, stand danach `pending` über dem Löschauftrag.
 * Mit echten Anfragen: `qa/12/nachpruefung7/a24-…`, Fall `wechsel-widerruf-neu-ohne-abo`.
 *
 * ⚠ Zwei echte Verbindungen, an DAMA vorbei — was hier geschrieben wird, entfernt `aufraeumen()`.
 * Behoben 2026-12-25: `withdraw()` bekommt beim Adresswechsel auch die neue Adresse und sperrt beide.
 */
final class Qa12Nachpruefung7Test extends KernelTestCase
{
    private const string ALT = 'qa12h-alt@example.org';
    private const string NEU = 'qa12h-neu@example.org';

    private EntityManagerInterface $konto;
    private EntityManagerInterface $mensch;
    private Connection $db;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->konto = $this->eigeneVerbindung();
        $this->mensch = $this->eigeneVerbindung();
        $this->db = $this->mensch->getConnection();
        $this->aufraeumen();
    }

    protected function tearDown(): void
    {
        foreach ([$this->konto->getConnection(), $this->db] as $db) {
            while ($db->isTransactionActive()) {
                $db->rollBack();
            }
        }
        $this->aufraeumen();
        $this->konto->getConnection()->close();
        $this->db->close();
        parent::tearDown();
    }

    /** @return iterable<string, array{bool}> */
    public static function reihenfolgen(): iterable
    {
        yield 'Widerruf vor dem Wechsel' => [false];
        yield 'Widerruf während des Wechsels' => [true];
    }

    #[DataProvider('reihenfolgen')]
    public function testWiderrufAnDerNeuenAdresseUeberlebtDenAdresswechsel(bool $gleichzeitig): void
    {
        // Das Konto hat abbestellt (gesperrte Zeile unter der alten Adresse); unter der neuen steht ein Partner-Eintrag.
        $konto = (new User())->setName('Qa')->setEmail(self::ALT)->setPassword('unbenutzt')->setRoles([])->setIsVerified(true);
        $konto->requestEmailChange(self::NEU);
        $seit = new \DateTimeImmutable('-1 day');
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Qa')->setContactName('Qa')->setLocality('Esch')
            ->setEmail(self::NEU)->setLocale('de')->setConsentAt($seit)->setMarketingConsentAt($seit);
        $eintrag->confirm();
        $this->konto->persist($konto);
        $this->mensch->persist($eintrag);
        $this->mensch->persist($this->zeile(self::ALT, MarketingOrigin::ACCOUNT, new \DateTimeImmutable('-1 hour')));
        $this->mensch->persist($this->zeile(self::NEU, MarketingOrigin::PARTNER, null));
        $this->konto->flush();
        $this->mensch->flush();

        $gelaufen = false;
        $widerruf = function () use ($eintrag, &$gelaufen): void {
            $registry = new MarketingContactRegistry($this->kontakte($this->mensch), $this->mensch);
            $gelaufen = $registry->withdraw($eintrag, function () use ($registry, $eintrag): void {
                $registry->scheduleRemoval($eintrag->getEmail(), $eintrag);
                $this->mensch->remove($eintrag);
            });
        };
        if (!$gleichzeitig) {
            $widerruf();
        }

        $registry = new MarketingContactRegistry($this->kontakte($this->konto, $gleichzeitig ? $widerruf : null), $this->konto);
        $registry->withdraw($konto, static function () use ($konto, $registry): void {
            $konto->confirmEmailChange();
            $registry->changeEmail(self::ALT, $konto->getEmail());
        }, self::NEU);

        self::assertTrue($gelaufen, 'Voraussetzung: Der Widerruf lief durch.');
        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM partner_waitlist_entry WHERE email = ?', [self::NEU]));
        self::assertSame(self::NEU, $this->db->fetchOne('SELECT email FROM `user` WHERE id = ?', [$konto->getId()]));
        self::assertContains($this->db->fetchOne('SELECT sync_state FROM marketing_contact WHERE email = ?', [self::NEU]), [false, 'removal_pending'], 'Der Löschauftrag des Widerrufs ist überschrieben.');
        $id = (int) $this->db->fetchOne('SELECT id FROM marketing_contact WHERE email = ?', [self::NEU]);
        self::assertContains("DELETE $id", $this->lauf(), 'Der nächste Lauf muss den Kontakt bei Brevo löschen.');
    }

    /** @return list<string> Methode und `ext_id` je Aufruf */
    private function lauf(): array
    {
        $aufrufe = [];
        $em = $this->eigeneVerbindung();
        (new MarketingSyncService(
            $this->kontakte($em),
            new MarketingPayloadMapper('7'),
            new BrevoContactClient(new MockHttpClient(static function (string $methode, string $url) use (&$aufrufe): MockResponse {
                $aufrufe[] = $methode.' '.(int) basename((string) parse_url($url, \PHP_URL_PATH));

                return new MockResponse('', ['http_code' => 204]);
            }), new NullLogger(), 'qa12-key', '7'),
            $em,
            new NullLogger(),
            200,
            0,
        ))->run();
        $em->getConnection()->close();

        return $aufrufe;
    }

    private function zeile(string $email, MarketingOrigin $herkunft, ?\DateTimeImmutable $sperre): MarketingContact
    {
        return (new MarketingContact())->setEmail($email)->setOrigin($herkunft)->setLocale('de')
            ->setConsentAt(new \DateTimeImmutable('-1 day'))->setRevokedAt($sperre)
            ->setSyncState(MarketingSyncState::SYNCED)->setSyncedAt(new \DateTimeImmutable('-5 minutes'));
    }

    private function aufraeumen(): void
    {
        foreach (['marketing_contact', 'partner_waitlist_entry', '`user`'] as $tabelle) {
            foreach ($this->db->fetchFirstColumn("SELECT id FROM $tabelle WHERE email LIKE 'qa12h-%@example.org'") as $id) {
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

        return new EntityManager(DriverManager::getConnection($vorlage->getConnection()->getParams()), $konfiguration, $vorlage->getEventManager());
    }

    /** @param (\Closure(): void)|null $danach läuft einmal, nachdem die Zeile der neuen Adresse gelesen wurde */
    private function kontakte(EntityManagerInterface $em, ?\Closure $danach = null): MarketingContactRepository
    {
        $doctrine = self::createStub(ManagerRegistry::class);
        $doctrine->method('getManagerForClass')->willReturn($em);
        $kontakte = new class($doctrine) extends MarketingContactRepository {
            public string $adresse = '';
            public ?\Closure $danach = null;

            public function findOneByEmail(string $email): ?MarketingContact
            {
                $gefunden = parent::findOneByEmail($email);
                if ($email === $this->adresse && null !== $this->danach) {
                    [$danach, $this->danach] = [$this->danach, null];
                    $danach();
                }

                return $gefunden;
            }
        };
        $kontakte->adresse = self::NEU;
        $kontakte->danach = $danach;

        return $kontakte;
    }
}
