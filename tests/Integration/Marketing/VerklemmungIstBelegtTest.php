<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Marketing\ContactWriteResult;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use App\Repository\MarketingContactRepository;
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

/**
 * Eine Verklemmung heißt „belegt", nicht HTTP 500 (beim Bau von BF-254 gemessen: 1 von 900 Bestätigungsklicks).
 *
 * MySQL nimmt dabei die GANZE Transaktion zurück, samt Savepoints. Trifft es den `flush()` in `transactional()`, scheitert
 * Doctrines `ROLLBACK TO SAVEPOINT` (1305), und diese Ausnahme verdeckt die Verklemmung (1213).
 *
 * ⚠ Eine echte Verklemmung braucht zwei, die gleichzeitig warten: Die andere Anfrage ist deshalb ein eigener Prozess. Sie
 * schreibt vorher viele Zeilen, damit MySQL die hier geprüfte Seite opfert.
 */
final class VerklemmungIstBelegtTest extends KernelTestCase
{
    private const string EIGENE = 'verklemmung-a@qa.lu';
    private const string ANDERE = 'verklemmung-b@qa.lu';

    /** Obergrenze für hängende Läufe, kein Zeitmaß: Gewartet wird nur, bis die Lage eintritt. Unter der Sperrfrist von MySQL (50 s). */
    private const int HOECHSTENS_SEKUNDEN = 30;

    private const string GEGNER = <<<'CODE'
        [$dsn, $user, $pass, $a, $b] = json_decode(stream_get_contents(STDIN), true);
        $db = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->beginTransaction();
        $db->exec("UPDATE marketing_contact SET contact_name = 'Gegner' WHERE id = $b");
        $db->exec('CREATE TEMPORARY TABLE ballast (n INT PRIMARY KEY)');
        for ($i = 0; $i < 300; ++$i) { $db->exec("INSERT INTO ballast VALUES ($i)"); }
        fwrite(STDOUT, $db->query('SELECT CONNECTION_ID()')->fetchColumn()."\n");
        $db->exec("UPDATE marketing_contact SET contact_name = 'Gegner' WHERE id = $a");
        $db->rollBack();
        CODE;

    private EntityManagerInterface $em;
    private Connection $db;
    private int $a;
    private int $b;

    /** @var resource|null */
    private $prozess = null;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = $this->entityManager();
        $this->db = $this->em->getConnection();
        $this->aufraeumen();

        $this->em->persist($eintrag = (new PartnerWaitlistEntry())->setRestaurantName('V')->setContactName('V')->setEmail(self::EIGENE)->setLocality('Esch'));
        $this->em->persist($a = (new MarketingContact())->setEmail(self::EIGENE));
        $this->em->persist($b = (new MarketingContact())->setEmail(self::ANDERE));
        $this->em->flush();
        [$this->a, $this->b] = [(int) $a->getId(), (int) $b->getId()];
    }

    protected function tearDown(): void
    {
        if (null !== $this->prozess) {
            proc_terminate($this->prozess);
            proc_close($this->prozess);
        }
        $this->db->close();
        $this->aufraeumen();
        $this->db->close();
        parent::tearDown();
    }

    /** @return iterable<string, array{string, bool}> */
    public static function lagen(): iterable
    {
        foreach (['anlegen', 'zuruecknehmen'] as $weg) {
            yield "$weg, Verklemmung im flush()" => [$weg, true];
            yield "$weg, Verklemmung davor" => [$weg, false];
        }
    }

    #[DataProvider('lagen')]
    public function testVerklemmungHeisstBelegt(string $weg, bool $imFlush): void
    {
        $eintrag = $this->em->getRepository(PartnerWaitlistEntry::class)->findOneBy(['email' => self::EIGENE]);
        $andere = $this->em->find(MarketingContact::class, $this->b);

        $schreiben = function () use ($imFlush, $andere): void {
            // Die eigene Zeile ist hier gesperrt.
            $this->gegnerWartet();
            $imFlush
                ? $andere->setContactName('Eigene Anfrage')
                : $this->db->executeStatement("UPDATE marketing_contact SET contact_name = 'Eigene Anfrage' WHERE id = ?", [$this->b]);
        };

        if ('anlegen' === $weg) {
            self::assertSame(ContactWriteResult::Busy, (new FreshContactWriter($this->em, $this->contacts($this->em)))->write($eintrag, $schreiben));
        } else {
            try {
                (new MarketingContactRegistry($this->contacts($this->em), $this->em))->withdraw($eintrag, $schreiben);
                self::fail('Die Verklemmung blieb aus.');
            } catch (ServiceUnavailableHttpException) {
            }
        }

        // `EmailVerificationController::verify()` arbeitet nach „belegt" auf derselben Verbindung weiter.
        self::assertFalse($this->db->isTransactionActive());
        $this->warteAufGegner();
        $em = $this->entityManager($this->db);
        $eintrag = $em->getRepository(PartnerWaitlistEntry::class)->findOneBy(['email' => self::EIGENE]);
        self::assertSame(ContactWriteResult::Written, (new FreshContactWriter($em, $this->contacts($em)))->write($eintrag, static function () use ($eintrag): void {
            $eintrag->setContactName('Zweiter Anlauf');
        }));
        $this->db->close();
        self::assertSame('Zweiter Anlauf', $this->db->fetchOne('SELECT contact_name FROM partner_waitlist_entry WHERE id = ?', [$eintrag->getId()]));
        self::assertNull($this->db->fetchOne('SELECT contact_name FROM marketing_contact WHERE id = ?', [$this->b]), 'Vom ersten Anlauf bleibt nichts.');
    }

    /** Ein Fehler, der keine Verklemmung ist, bleibt einer — er darf nicht als „belegt" verschwinden. */
    public function testAndererDatenbankfehlerKommtDurch(): void
    {
        $eintrag = $this->em->getRepository(PartnerWaitlistEntry::class)->findOneBy(['email' => self::EIGENE]);

        try {
            (new FreshContactWriter($this->em, $this->contacts($this->em)))->write($eintrag, fn () => $this->db->executeStatement('SELECT gibt_es_nicht FROM marketing_contact'));
            self::fail('Der Fehler wurde verschluckt.');
        } catch (\Doctrine\DBAL\Exception\InvalidFieldNameException) {
        }
        self::assertFalse($this->db->isTransactionActive());
    }

    /**
     * Startet die andere Anfrage und kehrt zurück, sobald sie auf die hier gesperrte Zeile wartet.
     *
     * ⚠ Nicht über `information_schema.innodb_trx` (BF-256): MySQL frischt diese Ansicht nur auf, wenn sie 100 ms lang niemand
     * gelesen hat. Wer öfter fragt, sieht das Warten nie, sobald die erste Abfrage zu früh kam; ein größerer Abstand hilft
     * nicht, wenn mehrere Läufe denselben Server befragen. `data_lock_waits` liest den Stand bei jeder Abfrage frisch.
     */
    private function gegnerWartet(): void
    {
        $p = $this->db->getParams();
        $this->prozess = proc_open([\PHP_BINARY, '-r', self::GEGNER], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
        $dsn = \sprintf('mysql:host=%s;port=%d;dbname=%s', $p['host'], $p['port'] ?? 3306, $this->db->fetchOne('SELECT DATABASE()'));
        fwrite($pipes[0], json_encode([$dsn, $p['user'], $p['password'] ?? '', $this->a, $this->b], \JSON_THROW_ON_ERROR));
        fclose($pipes[0]);
        $nummer = (int) fgets($pipes[1]);
        self::assertGreaterThan(0, $nummer, 'Der Gegner ist nicht gestartet.');

        $wartet = fn (): bool => 0 < (int) $this->db->fetchOne(
            'SELECT COUNT(*) FROM performance_schema.data_lock_waits w JOIN performance_schema.threads t ON t.THREAD_ID = w.REQUESTING_THREAD_ID WHERE t.PROCESSLIST_ID = ?',
            [$nummer],
        );
        self::assertTrue($this->warteBis($wartet), 'Die andere Anfrage wartet nicht.');
    }

    private function warteAufGegner(): void
    {
        self::assertTrue($this->warteBis(fn (): bool => !proc_get_status($this->prozess)['running']), 'Die andere Anfrage endet nicht.');
    }

    /** @param \Closure(): bool $eingetreten */
    private function warteBis(\Closure $eingetreten): bool
    {
        $ende = hrtime(true) + self::HOECHSTENS_SEKUNDEN * 1_000_000_000;
        while (!$eingetreten()) {
            if (hrtime(true) > $ende) {
                return false;
            }
            usleep(25_000);
        }

        return true;
    }

    private function aufraeumen(): void
    {
        foreach (['marketing_contact', 'partner_waitlist_entry'] as $tabelle) {
            foreach ($this->db->fetchFirstColumn("SELECT id FROM $tabelle WHERE email IN (?, ?)", [self::EIGENE, self::ANDERE]) as $id) {
                $this->db->executeStatement("DELETE FROM $tabelle WHERE id = ?", [$id]);
            }
        }
    }

    private function contacts(EntityManagerInterface $em): MarketingContactRepository
    {
        $doctrine = self::createStub(ManagerRegistry::class);
        $doctrine->method('getManagerForClass')->willReturn($em);

        return new MarketingContactRepository($doctrine);
    }

    /** Ohne die Konfiguration des Containers — darüber hinge die Verbindung an DAMA. */
    private function entityManager(?Connection $db = null): EntityManagerInterface
    {
        $vorlage = static::getContainer()->get(EntityManagerInterface::class);
        $konfiguration = clone $vorlage->getConfiguration();
        $konfiguration->setRepositoryFactory(new class implements RepositoryFactory {
            public function getRepository(EntityManagerInterface $entityManager, string $entityName): EntityRepository
            {
                return new EntityRepository($entityManager, $entityManager->getClassMetadata($entityName));
            }
        });

        return new EntityManager($db ?? DriverManager::getConnection($vorlage->getConnection()->getParams()), $konfiguration, $vorlage->getEventManager());
    }
}
