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
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BF-245 — eine Einwilligung hebt die Sperre auf, liegt aber nicht NACH deren Übertragung an Brevo. Die Aufhebung muss
 * trotzdem hinaus, und zwar genau einmal: Danach gilt wieder BF-165.
 *
 * Zeitpunkte: Sperre -40 min, Einwilligung -30 min, Übertragung der Sperre -20 min, sofern nicht anders angegeben.
 */
final class Bf245AufhebungNachAdresswechselTest extends KernelTestCase
{
    private const string ALT = 'bf245-alt@qa.lu';
    private const string NEU = 'bf245-neu@qa.lu';

    private EntityManagerInterface $em;
    private MarketingContactRepository $contacts;
    private MarketingContactRegistry $registry;
    private \DateTimeImmutable $jetzt;

    /** @var list<array<string, mixed>> Rümpfe aller Aufrufe außer Löschungen, in Reihenfolge */
    private array $aufrufe = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->contacts = static::getContainer()->get(MarketingContactRepository::class);
        $this->registry = static::getContainer()->get(MarketingContactRegistry::class);
        // Ein fester Bezug: Zwei gleiche Abstände sollen dieselbe Sekunde treffen.
        $this->jetzt = new \DateTimeImmutable();
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die eine Zeile laufen.
        $this->em->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
    }

    /** @return iterable<string, array{string}> */
    public static function uebertragungen(): iterable
    {
        yield 'nach der Einwilligung' => ['-20 minutes'];
        yield 'in derselben Sekunde' => ['-30 minutes'];
        yield 'vor der Einwilligung' => ['-35 minutes'];
    }

    #[DataProvider('uebertragungen')]
    public function testAdresswechselHebtDieUebertrageneSperreAuf(string $uebertragen): void
    {
        $this->zeile(self::NEU, '-2 hours', '-40 minutes', $uebertragen);
        $konto = $this->konto(self::ALT, '-30 minutes');

        $konto->setEmail(self::NEU);
        $this->registry->changeEmail(self::ALT, self::NEU);
        $this->em->flush();

        self::assertTrue($konto->hasMarketingConsent(), 'Voraussetzung: Das Profil sagt „abonniert".');
        $this->pruefeGenauEineAufhebung();
    }

    /** Eingetragen nach der Abmeldung, die Sperre geht hinaus, erst dann wird der Bestätigungslink geklickt. */
    #[DataProvider('uebertragungen')]
    public function testSpaetBestaetigteWartelisteHebtDieUebertrageneSperreAuf(string $uebertragen): void
    {
        $this->zeile(self::NEU, '-2 hours', '-40 minutes', $uebertragen);

        $this->registry->recordWaitlistEntry($this->eintrag('-30 minutes'));
        $this->em->flush();

        $this->pruefeGenauEineAufhebung();
    }

    /**
     * Die Aufhebung steht aus (Einwilligung des Kontos -10 min), dann trägt eine ältere, gültige Einwilligung die Zeile
     * neu ein. Sie liegt vor der Übertragung der Sperre — ohne Nachhilfe verlöre die Zeile die ausstehende Aufhebung.
     */
    public function testAeltereEinwilligungNimmtDieAusstehendeAufhebungNichtMit(): void
    {
        $this->zeile(self::NEU, '-10 minutes', '-40 minutes', '-20 minutes', MarketingSyncState::PENDING);
        $konto = $this->konto(self::NEU, '-10 minutes');
        $this->eintrag('-30 minutes');

        $this->registry->scheduleRemoval(self::NEU, $konto);
        $this->em->remove($konto);
        $this->em->flush();

        self::assertSame($this->vor('-30 minutes'), $this->lesen()['consent_at'], 'Voraussetzung: Die Zeile hängt jetzt an der Warteliste.');
        $this->pruefeGenauEineAufhebung();
    }

    /** Zwei Eintragungen in einem Vorgang (Import, Adresswechsel): Die zweite darf die Aufhebung nicht für erledigt halten. */
    public function testZweiEintragungenOhneFlushBehaltenDieAufhebung(): void
    {
        $this->zeile(self::NEU, '-2 hours', '-40 minutes', '-20 minutes');

        $this->registry->recordUser($this->konto(self::NEU, '-10 minutes'));
        $this->registry->recordWaitlistEntry($this->eintrag('-30 minutes'));
        $this->em->flush();

        $this->pruefeGenauEineAufhebung();
    }

    /** @return iterable<string, array{string}> */
    public static function spaetereEinwilligungen(): iterable
    {
        yield 'dieselbe' => ['-30 minutes'];
        yield 'eine ältere' => ['-35 minutes'];
        yield 'eine jüngere, noch vor der Übertragung' => ['-25 minutes'];
        yield 'in der Sekunde der Übertragung' => ['-20 minutes'];
    }

    /**
     * BF-165: Die Aufhebung ist übertragen. Jede weitere ließe eine Abmeldung über den Brevo-Link verschwinden, deren
     * Meldung noch unterwegs ist.
     */
    #[DataProvider('spaetereEinwilligungen')]
    public function testUebertrageneAufhebungGehtNichtNochEinmalHinaus(string $einwilligung): void
    {
        $this->zeile(self::NEU, '-30 minutes', '-40 minutes', '-20 minutes');

        $this->registry->recordWaitlistEntry($this->eintrag($einwilligung));
        $this->em->flush();

        self::assertSame($this->vor('-20 minutes'), $this->lesen()['synced_at']);
        $this->lauf();
        self::assertCount(1, $this->aufrufe, 'Voraussetzung: Der Auftrag geht hinaus.');
        self::assertArrayNotHasKey('emailBlacklisted', $this->aufrufe[0]);
    }

    /** Dasselbe über den Adresswechsel: Die Zeile unter der neuen Adresse ist längst wieder frei. */
    public function testAdresswechselAufLaengstFreigegebeneAdresseSchicktKeineAufhebung(): void
    {
        $this->zeile(self::NEU, '-30 minutes', '-40 minutes', '-20 minutes');
        $konto = $this->konto(self::ALT, '-25 minutes');

        $konto->setEmail(self::NEU);
        $this->registry->changeEmail(self::ALT, self::NEU);
        $this->em->flush();
        $this->lauf();

        self::assertCount(1, $this->aufrufe);
        self::assertArrayNotHasKey('emailBlacklisted', $this->aufrufe[0]);
    }

    /** Ohne Sperre gibt es nichts aufzuheben; der Zeitpunkt der letzten Übertragung bleibt für die Verwaltung stehen. */
    public function testOhneSperreBleibtDerZeitpunktDerUebertragung(): void
    {
        $this->zeile(self::NEU, '-2 hours', null, '-20 minutes');

        $this->registry->recordWaitlistEntry($this->eintrag('-30 minutes'));
        $this->em->flush();

        self::assertSame($this->vor('-20 minutes'), $this->lesen()['synced_at']);
    }

    /** AK-12: Eine Einwilligung vor der Sperre hebt nichts auf und fasst die Zeile nicht an. */
    public function testEinwilligungVorDerSperreAendertNichts(): void
    {
        $this->zeile(self::NEU, '-2 hours', '-40 minutes', '-20 minutes');
        $vorher = $this->lesen();

        self::assertNull($this->registry->recordWaitlistEntry($this->eintrag('-50 minutes')));
        $this->em->flush();

        self::assertSame($vorher, $this->lesen());
    }

    /** BF-178: Ohne `synced_at` rechnet `consentMomentFor()` allein mit der Sperre — auch in derselben Sekunde genügt das. */
    public function testAbUndWiederAbonniertNachDemWechselHebtWeiterhinAuf(): void
    {
        $this->zeile(self::NEU, '-2 hours', '-40 minutes', '-20 minutes');
        $konto = $this->konto(self::NEU, '-30 minutes');
        $this->registry->recordUser($konto);
        $this->em->flush();

        $this->registry->revokeForAccount($konto);
        $this->em->flush();
        self::assertSame('blacklist_pending', $this->lesen()['sync_state']);

        $konto->setMarketingConsentAt($this->registry->consentMomentFor(self::NEU, new \DateTimeImmutable()));
        $this->registry->recordUser($konto);
        $this->em->flush();
        $this->lauf();

        self::assertCount(1, $this->aufrufe, 'Der Sperrauftrag ist überholt, nur die Einwilligung geht hinaus.');
        self::assertFalse($this->aufrufe[0]['emailBlacklisted'] ?? null);
    }

    // --- Hilfen ---------------------------------------------------------------------------------------------------

    private function pruefeGenauEineAufhebung(): void
    {
        $this->lauf();
        self::assertCount(1, $this->aufrufe, 'Voraussetzung: Der Auftrag geht hinaus.');
        self::assertFalse($this->aufrufe[0]['emailBlacklisted'] ?? null, 'Eingewilligt, bei Brevo gesperrt — die Aufhebung muss mit.');

        // BF-165: Der nächste Auftrag trägt sie nicht mehr.
        $zeile = $this->contacts->findOneByEmail(self::NEU);
        self::assertNotNull($zeile);
        $this->registry->record(self::NEU, $zeile->getOrigin(), $zeile->getConsentAt(), 'fr');
        $this->em->flush();
        $this->lauf();
        self::assertCount(2, $this->aufrufe);
        self::assertArrayNotHasKey('emailBlacklisted', $this->aufrufe[1]);
    }

    private function lauf(): void
    {
        $handler = function (string $method, string $url, array $options): MockResponse {
            // Der Löschauftrag der aufgegebenen Adresse läuft mit, ist hier aber nicht die Frage.
            if ('DELETE' !== $method) {
                $this->aufrufe[] = json_decode((string) ($options['body'] ?? ''), true) ?: [];
            }

            return new MockResponse('', ['http_code' => 204]);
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

    private function zeile(
        string $email,
        string $einwilligung,
        ?string $sperre,
        string $uebertragen,
        MarketingSyncState $zustand = MarketingSyncState::SYNCED,
    ): void {
        $kontakt = (new MarketingContact())
            ->setEmail($email)
            ->setOrigin(MarketingOrigin::APP)
            ->setLocale('de')
            ->setConsentAt($this->jetzt->modify($einwilligung))
            ->setRevokedAt(null === $sperre ? null : $this->jetzt->modify($sperre))
            ->setSyncedAt($this->jetzt->modify($uebertragen))
            ->setSyncState($zustand);
        $this->em->persist($kontakt);
        $this->em->flush();
        // Wie in einer echten Anfrage: Zeitpunkte aus der Datenbank, also in ganzen Sekunden.
        $this->em->refresh($kontakt);
    }

    private function konto(string $email, string $einwilligung): User
    {
        $user = (new User())->setName('Bf245')->setEmail($email)->setPassword('unbenutzt')->setRoles([])->setIsVerified(true);
        $user->setMarketingConsentAt($this->jetzt->modify($einwilligung));
        $this->em->persist($user);
        // Der eigene Kontakt des Kontos, falls es noch unter der alten Adresse steht.
        if (self::ALT === $email) {
            $this->zeile($email, $einwilligung, null, $einwilligung);
        }
        $this->em->flush();
        $this->em->refresh($user);

        return $user;
    }

    /** Eine bestätigte Eintragung auf der Partner-Warteliste. */
    private function eintrag(string $einwilligung): PartnerWaitlistEntry
    {
        $entry = (new PartnerWaitlistEntry())->setRestaurantName('Haus Bf245')->setContactName('Kontakt')
            ->setEmail(self::NEU)->setLocality('Esch-Uelzecht');
        $entry->setMarketingConsentAt($this->jetzt->modify($einwilligung));
        $entry->confirm();
        $this->em->persist($entry);
        $this->em->flush();
        $this->em->refresh($entry);

        return $entry;
    }

    /** @return array<string, mixed> */
    private function lesen(): array
    {
        $zeile = $this->em->getConnection()->fetchAssociative('SELECT * FROM marketing_contact WHERE email = ?', [self::NEU]);
        self::assertIsArray($zeile);

        return $zeile;
    }

    private function vor(string $abstand): string
    {
        return $this->jetzt->modify($abstand)->format('Y-m-d H:i:s');
    }
}
