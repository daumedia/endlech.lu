<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Entity\MarketingContact;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Enum\WaitlistStatus;
use App\Marketing\BrevoContactClient;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BF-243 — ändert sich während des Aufrufs an Brevo nur, was übertragen wird (Status, Name, Organisation, Sprache,
 * Herkunft, Adresse), muss der nächste Lauf es nachtragen.
 *
 * Die gleichzeitige Anfrage schreibt hier dasselbe wie `MarketingContactRegistry::record()`, an der Unit of Work des
 * Laufs vorbei. Mit dem echten Code der Registry läuft dieselbe Lage in `AuftragsbuchInvarianteTest` („status").
 */
final class Bf243NutzdatenwechselTest extends KernelTestCase
{
    private const string ADRESSE = 'bf243-jose@qa.lu';

    private EntityManagerInterface $em;
    private MarketingContactRepository $contacts;

    /** @var list<array<string, mixed>> Rümpfe aller Aufrufe, in Reihenfolge */
    private array $aufrufe = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->contacts = static::getContainer()->get(MarketingContactRepository::class);
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die eine Zeile laufen.
        $this->em->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
    }

    /** @return iterable<string, array{string, string, string|null, string|null}> Spalte, Attribut, vorher, nachher */
    public static function felder(): iterable
    {
        yield 'Status' => ['funnel_status', 'FUNNEL_STATUS', 'contacted', 'converted'];
        yield 'Status neu gesetzt' => ['funnel_status', 'FUNNEL_STATUS', null, 'confirmed'];
        yield 'Name, nur Akzent' => ['contact_name', 'CONTACT_NAME', 'Jose', 'José'];
        yield 'Name, nur Großschreibung' => ['contact_name', 'CONTACT_NAME', 'jose', 'Jose'];
        yield 'Name weggefallen' => ['contact_name', 'CONTACT_NAME', 'Jose', null];
        yield 'Organisation' => ['organisation_name', 'ORGANISATION', 'Café Müller', 'Cafe Muller'];
        yield 'Organisation neu gesetzt' => ['organisation_name', 'ORGANISATION', null, 'Gemeinde'];
        yield 'Sprache' => ['locale', 'LOCALE', 'de', 'fr'];
        yield 'Herkunft' => ['origin', 'ORIGIN', 'partner', 'account'];
        // Für den Unique-Index und die Sortierregel dieselbe Adresse, für den Empfänger nicht.
        yield 'Adresse, nur Akzent' => ['email', 'EMAIL', self::ADRESSE, 'bf243-josé@qa.lu'];
    }

    #[DataProvider('felder')]
    public function testWechselWaehrendDesAufrufsGehtImNaechstenLaufHinaus(string $spalte, string $attribut, ?string $vorher, ?string $nachher): void
    {
        $id = $this->zeile([$spalte => $vorher]);

        $this->lauf(nebenher: fn () => $this->record($id, [$spalte => $nachher]));

        $zeile = $this->lesen($id);
        self::assertSame('pending', $zeile['sync_state'], 'Der neue Auftrag bleibt offen.');
        self::assertSame(0, (int) $zeile['attempts']);
        self::assertNotNull($zeile['synced_at'], 'Der Aufruf selbst ist gelungen.');

        $this->lauf();
        self::assertCount(2, $this->aufrufe);
        $erwartet = 'origin' === $spalte ? MarketingOrigin::from((string) $nachher)->brevoValue() : (string) $nachher;
        self::assertSame($erwartet, $this->aufrufe[1]['attributes'][$attribut]);
        self::assertSame('synced', $this->lesen($id)['sync_state']);

        $this->lauf();
        self::assertCount(2, $this->aufrufe, 'Danach ist Ruhe — kein Auftrag im Kreis.');
    }

    /** Kommt im Mapper ein Attribut dazu, muss `festhalten()` es mitvergleichen — sonst ist BF-243 dort wieder offen. */
    public function testJedesUebertrageneAttributIstOben(): void
    {
        $id = $this->zeile();
        $this->lauf();

        self::assertEqualsCanonicalizing(
            array_keys($this->aufrufe[0]['attributes']),
            array_values(array_unique(array_column(iterator_to_array(self::felder()), 1))),
        );
        self::assertSame('synced', $this->lesen($id)['sync_state']);
    }

    /** @return iterable<string, array{array<string, string|null>}> */
    public static function unveraendert(): iterable
    {
        yield 'alles leer' => [['contact_name' => null, 'organisation_name' => null, 'funnel_status' => null]];
        yield 'Sonderzeichen' => [['contact_name' => 'Zoë 🍽️ „Ünal"', 'organisation_name' => 'Café d\'Été \\ Söhne ']];
        yield 'leerer Name' => [['contact_name' => '']];
    }

    /**
     * Der Vergleich darf sich nie selbst im Weg stehen: Eine unveränderte Zeile bliebe sonst für immer offen.
     *
     * @param array<string, string|null> $werte
     */
    #[DataProvider('unveraendert')]
    public function testUnveraenderteZeileGiltAlsUebertragen(array $werte): void
    {
        $id = $this->zeile($werte);

        $this->lauf();

        self::assertSame('synced', $this->lesen($id)['sync_state']);
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function aufhebungen(): iterable
    {
        yield 'Status, offene Zeile' => ['pending', ['funnel_status' => 'converted']];
        yield 'Status, vorher gescheiterte Zeile' => ['failed', ['funnel_status' => 'converted']];
        yield 'Adresswechsel' => ['pending', ['email' => 'bf243-neu@qa.lu']];
    }

    /**
     * Der Aufruf hat die Sperre bei Brevo aufgehoben. Ginge die Aufhebung mit dem Nachtrag noch einmal hinaus, höbe sie
     * eine Abmeldung über den Brevo-Link auf, deren Meldung noch unterwegs ist (BF-165).
     *
     * @param array<string, string> $wechsel
     */
    #[DataProvider('aufhebungen')]
    public function testUebertrageneAufhebungGehtNichtNochEinmalHinaus(string $zustand, array $wechsel): void
    {
        $id = $this->zeile(['sync_state' => $zustand, 'revoked_at' => $this->vor('-1 hour'), 'consent_at' => $this->vor('-30 minutes')]);

        $this->lauf(nebenher: fn () => $this->record($id, $wechsel));
        $this->lauf();

        self::assertCount(2, $this->aufrufe, 'Voraussetzung: Der Nachtrag geht hinaus.');
        self::assertFalse($this->aufrufe[0]['emailBlacklisted'] ?? null, 'Voraussetzung: Der erste Aufruf hebt die Sperre auf.');
        self::assertArrayNotHasKey('emailBlacklisted', $this->aufrufe[1]);
    }

    /** Gescheitert ist die Übertragung des alten Stands — der neue Auftrag hat noch keinen Versuch verbraucht. */
    public function testGescheiterterAufrufLaesstDenNeuenAuftragUnberuehrt(): void
    {
        $id = $this->zeile(['revoked_at' => $this->vor('-1 hour'), 'consent_at' => $this->vor('-30 minutes')]);

        $this->lauf(504, fn () => $this->record($id, ['funnel_status' => 'converted']));

        $zeile = $this->lesen($id);
        self::assertSame(['pending', 0, null, null], [$zeile['sync_state'], (int) $zeile['attempts'], $zeile['last_error'], $zeile['synced_at']]);

        $this->lauf();
        self::assertFalse($this->aufrufe[1]['emailBlacklisted'] ?? null, 'Die Aufhebung ist nicht bestätigt und muss mit.');
    }

    /** @return iterable<string, array{string}> */
    public static function abmeldungen(): iterable
    {
        yield 'im Profil abbestellt' => ['blacklist_pending'];
        yield 'von Brevo gemeldet' => ['pending'];
    }

    #[DataProvider('abmeldungen')]
    public function testGleichzeitigeAbmeldungHatVorrang(string $zustand): void
    {
        $id = $this->zeile();

        $this->lauf(nebenher: function () use ($id, $zustand): void {
            $this->record($id, ['funnel_status' => 'converted']);
            $this->record($id, ['sync_state' => $zustand, 'revoked_at' => $this->vor('now')]);
        });

        self::assertSame('blacklist_pending', $this->lesen($id)['sync_state']);
        self::assertNull($this->lesen($id)['synced_at'], 'Der Stand der Sperre bleibt, wie die Abmeldung ihn schrieb.');

        $this->lauf();
        self::assertSame(['emailBlacklisted' => true], $this->aufrufe[1]);
        $this->lauf();
        self::assertCount(2, $this->aufrufe);
    }

    /**
     * Restfenster von BF-243: Liest jemand `pending` und schreibt der Lauf `synced`, bevor er speichert, bleibt der neue
     * Status liegen — Doctrine hält pending → pending für keine Änderung. Die Verwaltung schließt das seit BF-250 mit einer
     * Sperre (`FreshContactWriter`). ⚠ Den Zustand deshalb unbedingt
     * schreiben zu lassen, ist KEINE Lösung: Bestellt in dieser Lücke jemand ab, überschriebe es den Sperrauftrag. Den
     * holt der Lauf seit BF-248 zwar nach, einen überschriebenen Löschauftrag aber nicht.
     */
    public function testStatuswechselUeberschreibtKeinenSperrauftragAusDerLuecke(): void
    {
        $id = $this->zeile();
        $this->em->clear();
        $gelesen = $this->contacts->findOneByEmail(self::ADRESSE);
        self::assertNotNull($gelesen);

        // Eine andere Anfrage bestellt ab, nachdem die Verwaltung gelesen hat.
        $this->record($id, ['sync_state' => 'blacklist_pending', 'revoked_at' => $this->vor('now')]);

        static::getContainer()->get(MarketingContactRegistry::class)->record(
            self::ADRESSE, $gelesen->getOrigin(), $gelesen->getConsentAt(), 'de', funnelStatus: WaitlistStatus::CONVERTED,
        );
        $this->em->flush();

        self::assertSame('converted', $this->lesen($id)['funnel_status'], 'Voraussetzung: Der Statuswechsel wurde geschrieben.');
        self::assertSame('blacklist_pending', $this->lesen($id)['sync_state']);
        $this->lauf();
        self::assertSame([['emailBlacklisted' => true]], $this->aufrufe);
    }

    /** Ab- und wieder abonniert während des Aufrufs: Diese Einwilligung hat der Lauf nicht übertragen. */
    public function testJuengereEinwilligungHebtDieSperreWeiterhinAuf(): void
    {
        $id = $this->zeile();

        $this->lauf(nebenher: fn () => $this->record($id, [
            'funnel_status' => 'converted', 'revoked_at' => $this->vor('now'), 'consent_at' => $this->vor('+1 second'),
        ]));
        self::assertNull($this->lesen($id)['synced_at']);

        $this->lauf();
        self::assertFalse($this->aufrufe[1]['emailBlacklisted'] ?? null);
    }

    /** Lösch- und Sperraufträge übertragen keine Nutzdaten; ein Wechsel dort hält sie nicht offen. */
    public function testRaeumauftraegeHaengenNichtAnDenNutzdaten(): void
    {
        $gesperrt = ['revoked_at' => $this->vor('now')];
        $sperre = $this->zeile($gesperrt + ['sync_state' => 'blacklist_pending']);
        $loeschung = $this->zeile(['sync_state' => 'removal_pending', 'email' => 'bf243-weg@qa.lu']);

        $this->lauf(nebenher: function () use ($sperre, $loeschung): void {
            $this->em->getConnection()->executeStatement(
                "UPDATE marketing_contact SET funnel_status = 'converted', contact_name = 'Neu' WHERE id IN (?, ?)",
                [$sperre, $loeschung],
            );
        });

        self::assertSame('synced', $this->lesen($sperre)['sync_state']);
        self::assertFalse($this->lesen($loeschung));
    }

    // --- Hilfen ---------------------------------------------------------------------------------------------------

    private function lauf(int $status = 204, ?callable $nebenher = null): void
    {
        $handler = function (string $method, string $url, array $options) use ($status, $nebenher): MockResponse {
            $this->aufrufe[] = json_decode((string) ($options['body'] ?? ''), true) ?: [];
            null === $nebenher || $nebenher();

            return new MockResponse('', ['http_code' => $status]);
        };

        $this->em->clear();
        (new MarketingSyncService(
            $this->contacts,
            new MarketingPayloadMapper('7'),
            new BrevoContactClient(new MockHttpClient($handler), new NullLogger(), 'test-key', '7'),
            $this->em,
            new NullLogger(),
            200,
            0,
        ))->run();
    }

    /** @param array<string, string|null> $werte */
    private function zeile(array $werte = []): int
    {
        $kontakt = (new MarketingContact())
            ->setEmail($werte['email'] ?? self::ADRESSE)
            ->setOrigin(MarketingOrigin::PARTNER)
            ->setLocale('de')
            ->setFunnelStatus(WaitlistStatus::CONTACTED)
            ->setConsentAt(new \DateTimeImmutable('-1 day'))
            ->setSyncState(MarketingSyncState::PENDING);
        $this->em->persist($kontakt);
        $this->em->flush();

        if ([] !== $werte) {
            $this->em->getConnection()->update('marketing_contact', $werte, ['id' => $kontakt->getId()]);
        }

        return (int) $kontakt->getId();
    }

    /**
     * Was `record()` schreibt: die neuen Werte, dazu ein frischer Auftrag.
     *
     * @param array<string, string|null> $werte
     */
    private function record(int $id, array $werte): void
    {
        $this->em->getConnection()->update(
            'marketing_contact',
            $werte + ['sync_state' => 'pending', 'attempts' => 0, 'last_error' => null, 'updated_at' => $this->vor('now')],
            ['id' => $id],
        );
    }

    /** @return array<string, mixed>|false */
    private function lesen(int $id): array|false
    {
        return $this->em->getConnection()->fetchAssociative('SELECT * FROM marketing_contact WHERE id = ?', [$id]);
    }

    private function vor(string $abstand): string
    {
        return (new \DateTimeImmutable($abstand))->format('Y-m-d H:i:s');
    }
}
