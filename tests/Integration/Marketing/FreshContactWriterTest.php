<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Enum\WaitlistStatus;
use App\Marketing\ContactWriteResult;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use App\Repository\MarketingContactRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * BF-250 — die Lagen, die im Statuswechsel nur zwischen zwei Abfragen entstehen: nachgeschlagen, aber noch nicht gesperrt.
 * Das Gesamtbild prüft `Bf250StatuswechselNebenherTest`.
 */
final class FreshContactWriterTest extends KernelTestCase
{
    private const string ADRESSE = 'bf250-jose@qa.lu';

    private EntityManagerInterface $em;
    private Connection $db;
    private MarketingContactRegistry $registry;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->db = $this->em->getConnection();
        $this->registry = static::getContainer()->get(MarketingContactRegistry::class);
    }

    public function testZeileZwischenNachschlagenUndSperrenGeloescht(): void
    {
        $eintrag = $this->eintrag();
        $this->zeile();

        $ergebnis = $this->schreiben($eintrag, fn () => $this->db->executeStatement('DELETE FROM marketing_contact WHERE email = ?', [self::ADRESSE]));

        self::assertSame(ContactWriteResult::Written, $ergebnis);
        self::assertSame(['pending', 'converted'], $this->stand(), 'Der Eintrag gilt weiter, also entsteht die Zeile neu.');
    }

    public function testZeileZwischenNachschlagenUndSperrenAngelegt(): void
    {
        $eintrag = $this->eintrag();

        $ergebnis = $this->schreiben($eintrag, fn () => $this->zeile());

        self::assertSame(ContactWriteResult::Written, $ergebnis);
        self::assertSame(['pending', 'converted'], $this->stand());
        self::assertSame(1, (int) $this->db->fetchOne('SELECT COUNT(*) FROM marketing_contact WHERE email = ?', [self::ADRESSE]));
    }

    public function testZeileZwischenNachschlagenUndSperrenUmgezogen(): void
    {
        $eintrag = $this->eintrag();
        $id = $this->zeile();

        $ergebnis = $this->schreiben($eintrag, fn () => $this->db->update('marketing_contact', ['email' => 'bf250-umgezogen@qa.lu'], ['id' => $id]));

        self::assertSame(ContactWriteResult::Written, $ergebnis);
        self::assertSame(['synced', null], $this->stand('bf250-umgezogen@qa.lu'), 'Die umgezogene Zeile gehört nicht mehr hierher.');
        self::assertSame(['pending', 'converted'], $this->stand());
    }

    /** Für den Unique-Index ist es dieselbe Adresse — sie darf nicht als „umgezogen" gelten und ewig neu versucht werden. */
    public function testZeileMitAndererSchreibweiseWirdGefunden(): void
    {
        $eintrag = $this->eintrag('Bf250-José@qa.lu');
        $this->zeile();

        self::assertSame(ContactWriteResult::Written, $this->schreiben($eintrag));
        self::assertSame(['pending', 'converted'], $this->stand());
    }

    public function testEinwilligungInzwischenZurueckgenommen(): void
    {
        $eintrag = $this->eintrag();
        $this->zeile();
        $this->db->update('partner_waitlist_entry', ['marketing_consent_at' => null], ['id' => $eintrag->getId()]);

        self::assertSame(ContactWriteResult::Written, $this->schreiben($eintrag));
        self::assertSame(['synced', null], $this->stand());
        self::assertSame('converted', $this->statusDesEintrags($eintrag));
    }

    public function testGeloeschterEintrag(): void
    {
        $eintrag = $this->eintrag();
        $this->db->delete('partner_waitlist_entry', ['id' => $eintrag->getId()]);

        self::assertSame(ContactWriteResult::SourceGone, $this->schreiben($eintrag));
        self::assertFalse($this->stand());
    }

    /** Kommt jedes Mal etwas dazwischen, gibt er auf — und hat nichts geschrieben. */
    public function testGibtNachEinigenVersuchenAuf(): void
    {
        $eintrag = $this->eintrag();
        $this->zeile();
        $contacts = new class(static::getContainer()->get(ManagerRegistry::class)) extends MarketingContactRepository {
            public int $versuche = 0;

            public function findForUpdate(int $id): ?MarketingContact
            {
                ++$this->versuche;

                return null;
            }
        };

        $ergebnis = (new FreshContactWriter($this->em, $contacts))->write($eintrag, static fn () => self::fail('Darf nicht schreiben.'));

        self::assertSame(ContactWriteResult::Busy, $ergebnis);
        self::assertSame(10, $contacts->versuche);
        self::assertSame(['synced', null], $this->stand());
        self::assertSame('confirmed', $this->statusDesEintrags($eintrag));
    }

    /** Eine andere Anfrage legt dieselbe Adresse an, während diese schreibt: kein 500er, keine halbe Änderung. */
    #[DataProvider('anlegen')]
    public function testGleichzeitigAngelegteAdresse(string $adresse): void
    {
        $eintrag = $this->eintrag();

        $ergebnis = $this->schreiben($eintrag, null, function () use ($adresse): void {
            $this->db->insert('marketing_contact', [
                'email' => $adresse, 'locale' => 'de', 'origin' => 'account', 'sync_state' => 'pending', 'attempts' => 0,
                'consent_at' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00',
            ]);
        });

        self::assertSame(ContactWriteResult::Busy, $ergebnis);
        self::assertSame('confirmed', $this->statusDesEintrags($eintrag), 'Der Statuswechsel ist mit zurückgenommen.');
    }

    /** @return iterable<string, array{string}> */
    public static function anlegen(): iterable
    {
        yield 'gleich' => [self::ADRESSE];
        yield 'nur für den Index gleich' => ['bf250-josé@qa.lu'];
    }

    // --- Hilfen ---------------------------------------------------------------------------------------------------

    /**
     * Ein Statuswechsel. `$nachDemNachschlagen` läuft einmal, bevor gesperrt wird, `$vorDemSpeichern` unter der Sperre.
     */
    private function schreiben(PartnerWaitlistEntry $eintrag, ?\Closure $nachDemNachschlagen = null, ?callable $vorDemSpeichern = null): ContactWriteResult
    {
        $contacts = new class(static::getContainer()->get(ManagerRegistry::class)) extends MarketingContactRepository {
            public ?\Closure $danach = null;

            public function findOneByEmail(string $email): ?MarketingContact
            {
                $gefunden = parent::findOneByEmail($email);
                [$danach, $this->danach] = [$this->danach, null];
                null === $danach || $danach();

                return $gefunden;
            }
        };
        $contacts->danach = $nachDemNachschlagen;

        return (new FreshContactWriter($this->em, $contacts))->write($eintrag, function () use ($eintrag, $vorDemSpeichern): void {
            $eintrag->setStatus(WaitlistStatus::CONVERTED);
            $this->registry->recordWaitlistEntry($eintrag);
            null === $vorDemSpeichern || $vorDemSpeichern();
        });
    }

    private function eintrag(string $email = self::ADRESSE): PartnerWaitlistEntry
    {
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Bf250')->setContactName('Bf250')->setEmail($email)
            ->setLocality('Esch')->setLocale('de')->setMarketingConsentAt(new \DateTimeImmutable('-1 day'));
        $eintrag->confirm();
        $this->em->persist($eintrag);
        $this->em->flush();

        return $eintrag;
    }

    /** Mit SQL, wie von einer anderen Anfrage. */
    private function zeile(): int
    {
        $this->db->insert('marketing_contact', [
            'email' => self::ADRESSE, 'locale' => 'de', 'origin' => MarketingOrigin::PARTNER->value,
            'sync_state' => MarketingSyncState::SYNCED->value, 'attempts' => 0,
            'consent_at' => '2026-12-01 10:00:00', 'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /** @return list<string|null>|false Zustand und Vertriebsstatus der Zeile */
    private function stand(string $email = self::ADRESSE): array|false
    {
        return $this->db->fetchNumeric('SELECT sync_state, funnel_status FROM marketing_contact WHERE email = ?', [$email]);
    }

    private function statusDesEintrags(PartnerWaitlistEntry $eintrag): string|false
    {
        return $this->db->fetchOne('SELECT status FROM partner_waitlist_entry WHERE email = ?', [$eintrag->getEmail()]);
    }
}
