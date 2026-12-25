<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Marketing\MarketingContactRegistry;
use App\Repository\MarketingContactRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Repository\RepositoryFactory;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * BF-255 — ein Konto wechselt auf eine Adresse, und im selben Augenblick wird der Wartelisten-Eintrag unter dieser NEUEN
 * Adresse widerrufen. Gesperrt war nur die alte: Mal schrieb der Wechsel `pending` über den Löschauftrag, mal löschte der
 * Widerruf den Kontakt, den das Konto eben mitgebracht hatte.
 *
 * ⚠ Zwei echte Verbindungen, an DAMA vorbei — was hier geschrieben wird, entfernt `aufraeumen()`. Wer auf die Sperre des
 * anderen trifft, gibt nach einer Sekunde auf (503) und versucht es danach noch einmal, wie ein Mensch mit seinem Link.
 */
final class Bf255AdresswechselNeueAdresseTest extends KernelTestCase
{
    private const string ALT = 'bf255-alt@qa.lu';
    private const string NEU = 'bf255-neu@qa.lu';

    private EntityManagerInterface $konto;
    private EntityManagerInterface $mensch;
    private Connection $db;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->konto = $this->eigeneVerbindung();
        $this->mensch = $this->eigeneVerbindung();
        $this->db = $this->eigeneVerbindung()->getConnection();
        $this->aufraeumen();
    }

    protected function tearDown(): void
    {
        $this->konto->getConnection()->close();
        $this->mensch->getConnection()->close();
        $this->aufraeumen();
        $this->db->close();
        parent::tearDown();
    }

    /** @return iterable<string, array{bool, bool, bool}> */
    public static function lagen(): iterable
    {
        foreach (['Konto abonniert' => true, 'Konto abbestellt' => false] as $a => $abo) {
            foreach (['mit Zeile unter der neuen Adresse' => true, 'ohne Zeile dort' => false] as $z => $zeile) {
                yield "$a, $z, nach dem Nachschlagen" => [$abo, $zeile, false];
                yield "$a, $z, vor dem Schreiben" => [$abo, $zeile, true];
            }
        }
    }

    #[DataProvider('lagen')]
    public function testWiderrufWaehrendDesWechsels(bool $abo, bool $zeile, bool $spaet): void
    {
        $this->aufbau($abo, $zeile);
        $fertig = null;
        $widerruf = function () use (&$fertig): void {
            $fertig = $this->versuch($this->widerrufen(...));
        };

        $spaet ? $this->wechseln(vorDemSchreiben: $widerruf) : $this->wechseln(nachDemNachschlagen: $widerruf);

        self::assertNotNull($fertig, 'Voraussetzung: Der Widerruf lief dazwischen.');
        $fertig || $this->widerrufen();
        $this->ergebnisStimmt($abo, $zeile);
    }

    #[DataProvider('lagen')]
    public function testWechselWaehrendDesWiderrufs(bool $abo, bool $zeile, bool $spaet): void
    {
        $this->aufbau($abo, $zeile);
        $fertig = null;
        $wechsel = function () use (&$fertig): void {
            $fertig = $this->versuch(fn () => $this->wechseln());
        };

        $spaet ? $this->widerrufen(vorDemSchreiben: $wechsel) : $this->widerrufen(nachDemNachschlagen: $wechsel);

        self::assertNotNull($fertig, 'Voraussetzung: Der Wechsel lief dazwischen.');
        $fertig || $this->wechseln();
        $this->ergebnisStimmt($abo, $zeile);
    }

    /** Wer den Abmeldelink angemeldet öffnet, hat sein Konto schon geladen — mit der Adresse von vor dem Wechsel. */
    public function testDasSchonGeladeneKontoZaehltAlsQuelle(): void
    {
        $this->aufbau(true, true);
        self::assertSame(self::ALT, $this->mensch->getRepository(User::class)->findOneBy(['email' => self::ALT])?->getEmail());

        $this->widerrufen(nachDemNachschlagen: fn () => $this->wechseln());

        $this->ergebnisStimmt(true, true);
    }

    /** Die Adresse hat eine Zeile, aber noch keine Quelle; Brevo meldet ihre Abmeldung, während das Konto dorthin wechselt. */
    public function testAbmeldungUeberBrevoWaehrendDesWechsels(): void
    {
        $this->aufbau(true, true);
        $this->db->executeStatement('DELETE FROM partner_waitlist_entry WHERE email = ?', [self::NEU]);
        $kontakte = $this->kontakte($this->mensch, fn () => $this->wechseln());
        $registry = new MarketingContactRegistry($kontakte, $this->mensch);

        $registry->withdraw(self::NEU, static fn () => $registry->blockByEmail(self::NEU));

        self::assertNull($this->db->fetchOne('SELECT marketing_consent_at FROM `user` WHERE email = ?', [self::NEU]));
        self::assertSame(1, (int) $this->db->fetchOne('SELECT revoked_at >= consent_at FROM marketing_contact WHERE email = ?', [self::NEU]));
    }

    /** Bekommt der Wechsel keinen Platz, ist nichts geändert, und der Link gilt weiter. */
    public function testBelegteNeueAdresseAendertNichts(): void
    {
        $this->aufbau(true, true);
        $this->db->beginTransaction();
        $this->db->fetchOne('SELECT p.id FROM partner_waitlist_entry p WHERE p.id = (SELECT x.id FROM (SELECT id FROM partner_waitlist_entry WHERE email = ?) x) FOR UPDATE', [self::NEU]);
        try {
            self::assertFalse($this->versuch(fn () => $this->wechseln()));
        } finally {
            $this->db->rollBack();
        }

        self::assertSame([self::ALT, self::NEU], $this->db->fetchNumeric('SELECT email, pending_email FROM `user` WHERE email IN (?, ?) AND pending_email_token IS NOT NULL', [self::ALT, self::NEU]));
        self::assertSame(['synced', 'synced'], $this->db->fetchFirstColumn('SELECT sync_state FROM marketing_contact WHERE email IN (?, ?)', [self::ALT, self::NEU]));

        $this->wechseln();
        self::assertSame('pending', $this->zustand());
    }

    /** Gegen Verklemmungen: Von A nach B und von B nach A wird in derselben Reihenfolge gesperrt. */
    public function testReihenfolgeDerSperrenHaengtNichtAnDerRichtung(): void
    {
        foreach ([self::ALT, self::NEU, self::ALT, self::NEU] as $email) {
            $this->mensch->persist($this->eintrag($email));
            $this->mensch->flush();
        }
        // Umgekehrt zu den Einträgen: Die Nummer zählt, nicht die Adresse.
        foreach ([self::NEU, self::ALT] as $email) {
            $this->mensch->persist($this->zeile($email, MarketingOrigin::PARTNER, null));
            $this->mensch->flush();
        }
        $folgen = [];
        foreach ([[self::ALT, self::NEU], [self::NEU, self::ALT]] as [$von, $nach]) {
            $em = $this->eigeneVerbindung();
            $lauscher = new class {
                /** @var list<string> */
                public array $geladen = [];

                public function postLoad(PostLoadEventArgs $args): void
                {
                    if ($args->getObject() instanceof PartnerWaitlistEntry) {
                        $this->geladen[] = 'Eintrag '.$args->getObject()->getId();
                    }
                }
            };
            $kontakte = $this->kontakte($em);
            $em->getEventManager()->addEventListener(Events::postLoad, $lauscher);
            try {
                (new MarketingContactRegistry($kontakte, $em))->withdraw($von, static function (): void {
                }, $nach);
            } finally {
                $em->getEventManager()->removeEventListener(Events::postLoad, $lauscher);
                $em->getConnection()->close();
            }
            $folgen[] = [...$lauscher->geladen, ...$kontakte->gesperrt];
        }

        self::assertCount(6, $folgen[0]);
        self::assertSame($folgen[0], $folgen[1]);
    }

    // --- Anfragen -------------------------------------------------------------------------------------------------

    /** Wie `EmailVerificationController::confirmEmailChange()`. */
    private function wechseln(?\Closure $nachDemNachschlagen = null, ?\Closure $vorDemSchreiben = null): void
    {
        $this->konto->clear();
        $konto = $this->konto->getRepository(User::class)->findOneBy(['email' => self::ALT]);
        self::assertInstanceOf(User::class, $konto);
        $registry = new MarketingContactRegistry($this->kontakte($this->konto, $nachDemNachschlagen), $this->konto);
        $registry->withdraw($konto, static function () use ($konto, $registry, $vorDemSchreiben): void {
            $konto->confirmEmailChange();
            $registry->changeEmail(self::ALT, $konto->getEmail());
            null === $vorDemSchreiben || $vorDemSchreiben();
        }, self::NEU);
    }

    /** Wie `WaitlistConfirmationService::revoke()`. */
    private function widerrufen(?\Closure $nachDemNachschlagen = null, ?\Closure $vorDemSchreiben = null): void
    {
        $eintrag = $this->mensch->getRepository(PartnerWaitlistEntry::class)->findOneBy(['email' => self::NEU]);
        self::assertInstanceOf(PartnerWaitlistEntry::class, $eintrag);
        $registry = new MarketingContactRegistry($this->kontakte($this->mensch, $nachDemNachschlagen), $this->mensch);
        self::assertTrue($registry->withdraw($eintrag, function () use ($registry, $eintrag, $vorDemSchreiben): void {
            $registry->scheduleRemoval($eintrag->getEmail(), $eintrag);
            $this->mensch->remove($eintrag);
            null === $vorDemSchreiben || $vorDemSchreiben();
        }));
    }

    /** @return bool false, wenn kein Platz zu bekommen war */
    private function versuch(\Closure $anfrage): bool
    {
        try {
            $anfrage();

            return true;
        } catch (ServiceUnavailableHttpException) {
            // Der EntityManager ist nach einem gescheiterten `flush()` geschlossen; die nächste Anfrage hat einen neuen.
            foreach (['konto', 'mensch'] as $wer) {
                if (!$this->{$wer}->isOpen()) {
                    $this->{$wer} = $this->eigeneVerbindung();
                }
            }

            return false;
        }
    }

    // --- Aufbau ---------------------------------------------------------------------------------------------------

    private function aufbau(bool $abo, bool $zeile): void
    {
        $konto = (new User())->setName('Bf255')->setEmail(self::ALT)->setPassword('unbenutzt')->setRoles([])->setIsVerified(true)
            ->setMarketingConsentAt($abo ? new \DateTimeImmutable('-1 day') : null);
        $konto->requestEmailChange(self::NEU);
        $this->konto->persist($konto);
        $this->konto->persist($this->zeile(self::ALT, MarketingOrigin::ACCOUNT, $abo ? null : new \DateTimeImmutable('-1 hour')));
        $this->konto->persist($this->eintrag(self::NEU));
        !$zeile || $this->konto->persist($this->zeile(self::NEU, MarketingOrigin::PARTNER, null));
        $this->konto->flush();
        $this->konto->clear();
    }

    private function eintrag(string $email): PartnerWaitlistEntry
    {
        $seit = new \DateTimeImmutable('-1 day');
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Bf255')->setContactName('Bf255')->setLocality('Esch')
            ->setEmail($email)->setLocale('de')->setConsentAt($seit)->setMarketingConsentAt($seit);
        $eintrag->confirm();

        return $eintrag;
    }

    private function zeile(string $email, MarketingOrigin $herkunft, ?\DateTimeImmutable $sperre): MarketingContact
    {
        return (new MarketingContact())->setEmail($email)->setOrigin($herkunft)->setLocale('de')
            ->setConsentAt(new \DateTimeImmutable('-1 day'))->setRevokedAt($sperre)
            ->setSyncState(MarketingSyncState::SYNCED)->setSyncedAt(new \DateTimeImmutable('-5 minutes'));
    }

    /** Dasselbe Ergebnis, als wären beide Anfragen nacheinander gekommen. */
    private function ergebnisStimmt(bool $abo, bool $zeile): void
    {
        self::assertSame(0, (int) $this->db->fetchOne('SELECT COUNT(*) FROM partner_waitlist_entry WHERE email = ?', [self::NEU]));
        self::assertSame((int) $abo, (int) $this->db->fetchOne('SELECT marketing_consent_at IS NOT NULL FROM `user` WHERE email = ?', [self::NEU]));

        if ($abo) {
            self::assertSame('pending', $this->zustand(), 'Das abonnierte Konto hat seinen Kontakt verloren.');
            self::assertSame('account', $this->db->fetchOne('SELECT origin FROM marketing_contact WHERE email = ?', [self::NEU]));
        } elseif ($zeile) {
            self::assertSame('removal_pending', $this->zustand(), 'Der Löschauftrag des Widerrufs ist überschrieben.');
        } else {
            // Die gesperrte Zeile des Kontos: umgezogen, oder an der alten Adresse gelöscht. Eingetragen wird niemand.
            self::assertSame(0, (int) $this->db->fetchOne(
                "SELECT COUNT(*) FROM marketing_contact WHERE email IN (?, ?) AND sync_state <> 'removal_pending' AND (revoked_at IS NULL OR consent_at > revoked_at)",
                [self::ALT, self::NEU],
            ));
        }
    }

    private function zustand(): string|false
    {
        return $this->db->fetchOne('SELECT sync_state FROM marketing_contact WHERE email = ?', [self::NEU]);
    }

    private function aufraeumen(): void
    {
        foreach (['marketing_contact', 'partner_waitlist_entry', '`user`'] as $tabelle) {
            foreach ($this->db->fetchFirstColumn("SELECT id FROM $tabelle WHERE email LIKE 'bf255-%@qa.lu'") as $id) {
                $this->db->executeStatement("DELETE FROM $tabelle WHERE id = ?", [$id]);
            }
        }
    }

    /** Ohne die Konfiguration des Containers — darüber hinge die Verbindung an DAMA. */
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
        $db = DriverManager::getConnection($vorlage->getConnection()->getParams());
        $db->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');

        return new EntityManager($db, $konfiguration, $vorlage->getEventManager());
    }

    /** @param (\Closure(): void)|null $danach läuft einmal, nachdem die Zeile der neuen Adresse nachgeschlagen wurde */
    private function kontakte(EntityManagerInterface $em, ?\Closure $danach = null): MarketingContactRepository
    {
        $doctrine = self::createStub(ManagerRegistry::class);
        $doctrine->method('getManagerForClass')->willReturn($em);
        $kontakte = new class($doctrine) extends MarketingContactRepository {
            public string $adresse = '';
            public ?\Closure $danach = null;
            /** @var list<string> */
            public array $gesperrt = [];

            public function findOneByEmail(string $email): ?MarketingContact
            {
                $gefunden = parent::findOneByEmail($email);
                if ($email === $this->adresse && null !== $this->danach) {
                    [$danach, $this->danach] = [$this->danach, null];
                    $danach();
                }

                return $gefunden;
            }

            public function findForUpdate(int $id): ?MarketingContact
            {
                $this->gesperrt[] = "Zeile $id";

                return parent::findForUpdate($id);
            }
        };
        $kontakte->adresse = self::NEU;
        $kontakte->danach = $danach;

        return $kontakte;
    }
}
