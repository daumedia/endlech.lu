<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Account\AccountDeleter;
use App\Account\NewsletterSubscription;
use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Marketing\BrevoContactClient;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use App\Waitlist\WaitlistConfirmationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BF-252 — eine Zeile verschwindet samt ihrer Sperre, und eine Einwilligung, die diese Sperre überholt hatte, gälte wieder,
 * sobald jemand nur seine Adresse bestätigt (AK-12). Betroffen sind die, die beim Löschen noch nicht mitzählen: das
 * unbestätigte Konto und der nie bestätigte Eintrag.
 *
 * Zeitpunkte: überholte Einwilligung -3 h, Sperre -2 h, gültige Einwilligung des Eintrags, der geht, -1 h.
 */
final class Bf252UeberholteEinwilligungOhneZeileTest extends KernelTestCase
{
    private const string ADRESSE = 'bf252@qa.lu';
    private const string NEU = 'bf252-neu@qa.lu';

    private EntityManagerInterface $em;
    private MarketingContactRepository $contacts;
    private MarketingContactRegistry $registry;
    private WaitlistConfirmationService $waitlist;
    private NewsletterSubscription $abo;
    private \DateTimeImmutable $jetzt;

    /** @var list<array{string, array<string, mixed>}> */
    private array $aufrufe = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->contacts = static::getContainer()->get(MarketingContactRepository::class);
        $this->registry = static::getContainer()->get(MarketingContactRegistry::class);
        $this->waitlist = static::getContainer()->get(WaitlistConfirmationService::class);
        $this->abo = static::getContainer()->get(NewsletterSubscription::class);
        $this->jetzt = new \DateTimeImmutable();
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die eigene Zeile laufen.
        $this->em->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
    }

    /** @return iterable<string, array{bool}> */
    public static function reihenfolgen(): iterable
    {
        yield 'bestätigt vor dem Lauf' => [false];
        yield 'bestätigt nach dem Lauf' => [true];
    }

    // --- Das unbestätigte Konto -----------------------------------------------------------------------------------

    /** Der Kern: Die Sperre überlebt, also wirkt sie auch nach der Bestätigung. */
    #[DataProvider('reihenfolgen')]
    public function testBestaetigungBelebtDieUeberholteEinwilligungNicht(bool $erstDerLauf): void
    {
        $id = $this->konto('-3 hours');
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');

        $this->waitlist->revoke($eintrag);
        self::assertTrue($this->abo->isSubscribed($this->user($id)), 'BF-155: Unbestätigt ändert sich die Anzeige nicht.');
        $erstDerLauf && $this->lauf();
        self::assertTrue($this->abo->isSubscribed($this->user($id)), 'BF-155: auch nach dem Lauf nicht.');

        $this->bestaetigen($id);
        $this->lauf();
        $this->lauf();

        self::assertFalse($this->abo->isSubscribed($this->user($id)));
        self::assertTrue($this->lesen()?->isBlocked());
        self::assertSame([['PUT', ['emailBlacklisted' => true]]], $this->aufrufe);

        self::assertTrue($this->abo->subscribe($this->user($id), 'de'), 'Ausdrücklich neu abonnieren geht (AK-45).');
        $this->lauf();
        self::assertFalse($this->aufrufe[1][1]['emailBlacklisted'] ?? null);
        self::assertTrue($this->abo->isSubscribed($this->user($id)));
    }

    /** Gegenrichtung: Wer nach der Sperre eingewilligt hat, ist nach der Bestätigung abonniert. */
    #[DataProvider('reihenfolgen')]
    public function testJuengereEinwilligungDesKontosWirkt(bool $erstDerLauf): void
    {
        $id = $this->konto('-90 minutes');
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');

        $this->waitlist->revoke($eintrag);
        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->lesen()?->getSyncState(), 'AK-13: Hier wird gelöscht.');
        $erstDerLauf && $this->lauf();

        $this->bestaetigen($id);
        $this->lauf();

        self::assertTrue($this->abo->isSubscribed($this->user($id)));
        self::assertFalse($this->lesen()?->isBlocked());
        self::assertSame(MarketingSyncState::SYNCED, $this->lesen()?->getSyncState(), 'Und der Kontakt ist übertragen.');
    }

    /** Die Sperre behält ihren Zeitpunkt: Sonst überholte sie eine Einwilligung, die jünger ist, aber noch unbestätigt. */
    public function testNochUnbestaetigterEintragBehaeltSeineJuengereEinwilligung(): void
    {
        $this->konto('-3 hours');
        $eintrag = $this->partner('-1 hour');
        $spaet = $this->partner('-30 minutes', bestaetigt: false)->getId();
        $this->zeile('-1 hour', '-2 hours');

        $this->waitlist->revoke($eintrag);
        self::assertTrue($this->lesen()?->isBlocked());
        self::assertSame($this->jetzt->modify('-2 hours')->getTimestamp(), $this->lesen()->getRevokedAt()?->getTimestamp());
        $this->lauf();

        self::assertSame(WaitlistConfirmationService::RESULT_CONFIRMED, $this->waitlist->confirm($this->em->find(PartnerWaitlistEntry::class, $spaet)));
        self::assertFalse($this->lesen()?->isBlocked());
        $this->lauf();
        self::assertFalse($this->aufrufe[1][1]['emailBlacklisted'] ?? null, 'Die Sperre bei Brevo wird aufgehoben.');
    }

    /** Steht schon ein Löschauftrag auf der gesperrten Zeile, bleibt er (Art. 17) — dann fällt die Einwilligung beim Bestätigen. */
    #[DataProvider('quellen')]
    public function testLoeschauftragBleibtUndDieEinwilligungFaellt(string $quelle): void
    {
        $id = 'Konto' === $quelle ? $this->konto('-3 hours') : $this->partner('-3 hours', bestaetigt: false)->getId();
        $this->zeile('-4 hours', '-2 hours', MarketingSyncState::REMOVAL_PENDING);

        'Konto' === $quelle ? $this->bestaetigen($id) : $this->waitlist->confirm($this->em->find(PartnerWaitlistEntry::class, $id));

        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->lesen()?->getSyncState());
        $this->lauf();
        self::assertNull($this->lesen());
        $klasse = 'Konto' === $quelle ? User::class : PartnerWaitlistEntry::class;
        self::assertFalse($this->em->find($klasse, $id)?->hasMarketingConsent());
    }

    /** @return iterable<string, array{string}> */
    public static function quellen(): iterable
    {
        yield 'Konto' => ['Konto'];
        yield 'Eintrag' => ['Eintrag'];
    }

    /** Unsere eigene Löschung kommt als `contactDeleted` zurück, bevor der Lauf die Zeile entfernt. Überholt wird damit nichts. */
    public function testEchoDerEigenenLoeschungUeberholtNichts(): void
    {
        $id = $this->konto('-3 hours');
        $this->zeile('-4 hours', null, MarketingSyncState::REMOVAL_PENDING);

        $this->registry->withdraw(self::ADRESSE, fn () => $this->registry->blockByEmail(self::ADRESSE, false));
        self::assertNull($this->lesen()?->getRevokedAt());
        $this->lauf();
        $this->bestaetigen($id);

        self::assertTrue($this->abo->isSubscribed($this->user($id)));
        self::assertSame(MarketingSyncState::PENDING, $this->lesen()?->getSyncState());
    }

    /** Eine Abmeldung dagegen sperrt auch neben einem Löschauftrag. */
    public function testAbmeldungNebenDemLoeschauftragSperrt(): void
    {
        $id = $this->konto('-3 hours');
        $this->zeile('-4 hours', null, MarketingSyncState::REMOVAL_PENDING);

        $this->registry->withdraw(self::ADRESSE, fn () => $this->registry->blockByEmail(self::ADRESSE));

        self::assertTrue($this->lesen()?->isBlocked());
        self::assertFalse($this->user($id)->hasMarketingConsent());
    }

    // --- Der nie bestätigte Eintrag -------------------------------------------------------------------------------

    /** @return iterable<string, array{string}> */
    public static function werGeht(): iterable
    {
        yield 'der Eintrag wird widerrufen' => ['eintrag'];
        yield 'das Konto wird gelöscht' => ['konto'];
    }

    #[DataProvider('werGeht')]
    public function testSpaeteBestaetigungDesEintragsBelebtNichts(string $wer): void
    {
        $spaet = $this->partner('-3 hours', bestaetigt: false)->getId();
        if ('konto' === $wer) {
            $id = $this->konto('-1 hour', bestaetigt: true);
            $this->zeile('-1 hour', '-2 hours');
            static::getContainer()->get(AccountDeleter::class)->delete($this->user($id));
        } else {
            $eintrag = $this->partner('-1 hour');
            $this->zeile('-1 hour', '-2 hours');
            $this->waitlist->revoke($eintrag);
        }
        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->lesen()?->getSyncState());
        $this->lauf();
        self::assertNull($this->lesen());

        self::assertSame(WaitlistConfirmationService::RESULT_CONFIRMED, $this->waitlist->confirm($this->em->find(PartnerWaitlistEntry::class, $spaet)));
        self::assertNull($this->lesen());
    }

    /** Gegenrichtung: Die jüngere Einwilligung eines nie bestätigten Eintrags wirkt, sobald er bestätigt wird. */
    public function testJuengereEinwilligungDesEintragsWirkt(): void
    {
        $spaet = $this->partner('-90 minutes', bestaetigt: false)->getId();
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');
        $this->waitlist->revoke($eintrag);
        $this->lauf();

        $this->waitlist->confirm($this->em->find(PartnerWaitlistEntry::class, $spaet));

        self::assertSame(MarketingSyncState::PENDING, $this->lesen()?->getSyncState());
    }

    // --- Die Sperre verliert ihren Grund --------------------------------------------------------------------------

    /** @return iterable<string, array{string}> */
    public static function abgaenge(): iterable
    {
        yield 'Konto gelöscht' => ['loeschen'];
        yield 'Konto wechselt die Adresse' => ['wechseln'];
    }

    /** Die Zeile stand nur noch wegen des unbestätigten Kontos. Geht es, bleibt keine Adresse ohne Quelle liegen. */
    #[DataProvider('abgaenge')]
    public function testMitDemUnbestaetigtenKontoGehtDieSperre(string $wie): void
    {
        $id = $this->konto('-3 hours');
        $spaet = $this->partner('-4 hours', bestaetigt: false)->getId();
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');
        $this->waitlist->revoke($eintrag);
        $this->lauf();

        $this->gehen($wie, $id);

        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->lesen()?->getSyncState());
        self::assertFalse($this->em->find(PartnerWaitlistEntry::class, $spaet)?->hasMarketingConsent(), 'Überholt und nie bestätigt: fällt mit der Sperre.');
        $this->lauf();
        self::assertNull($this->lesen());
    }

    /** 12/OF-08, BF-244: Gehört die Zeile jemand anderem, fasst das unbestätigte Konto sie nicht an — gesperrt oder nicht. */
    #[DataProvider('fremde')]
    public function testFremdeZeileBleibtUnberuehrt(string $wie, ?string $sperre, bool $eingewilligt): void
    {
        $id = $this->konto('-3 hours');
        $fremd = $this->partner($eingewilligt ? '-4 hours' : null)->getId();
        $this->zeile('-4 hours', $sperre);
        $vorher = $this->roh();

        $this->gehen($wie, $id);

        self::assertSame($vorher, $this->roh());
        self::assertSame($eingewilligt, $this->em->find(PartnerWaitlistEntry::class, $fremd)?->hasMarketingConsent());
    }

    /** @return iterable<string, array{string, ?string, bool}> */
    public static function fremde(): iterable
    {
        foreach (['loeschen', 'wechseln'] as $wie) {
            yield "$wie, Inhaber eingewilligt" => [$wie, null, true];
            yield "$wie, Inhaber abgemeldet" => [$wie, '-2 hours', false];
            yield "$wie, Kontakt des Inhabers in Brevo gelöscht" => [$wie, '-2 hours', true];
        }
    }

    // --- Hilfen ---------------------------------------------------------------------------------------------------

    private function gehen(string $wie, int $id): void
    {
        $this->em->clear();
        $konto = $this->user($id);
        if ('loeschen' === $wie) {
            static::getContainer()->get(AccountDeleter::class)->delete($konto);
        } else {
            // Wie `EmailVerificationController::confirmEmailChange()`.
            $this->registry->withdraw($konto, function () use ($konto): void {
                $konto->requestEmailChange(self::NEU);
                $konto->confirmEmailChange();
                $this->registry->changeEmail(self::ADRESSE, self::NEU);
            });
        }
        $this->em->clear();
    }

    /** Wie `EmailVerificationController::verify()`. */
    private function bestaetigen(int $id): void
    {
        $this->em->clear();
        $user = $this->user($id);
        static::getContainer()->get(FreshContactWriter::class)->write($user, function () use ($user): void {
            $user->setIsVerified(true);
            $this->registry->recordUser($user, 'de');
        });
        $this->em->clear();
    }

    private function user(int $id): User
    {
        return $this->em->find(User::class, $id) ?? throw new \LogicException('Konto fehlt.');
    }

    private function konto(string $einwilligung, bool $bestaetigt = false): int
    {
        $user = (new User())->setName('Konto Bf252')->setEmail(self::ADRESSE)->setPassword('unbenutzt')->setRoles([])
            ->setIsVerified($bestaetigt)->setMarketingConsentAt($this->jetzt->modify($einwilligung));
        $this->em->persist($user);
        $this->em->flush();
        $this->em->refresh($user);

        return (int) $user->getId();
    }

    private function partner(?string $einwilligung, bool $bestaetigt = true): PartnerWaitlistEntry
    {
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Haus Bf252')->setContactName('Kontakt')
            ->setEmail(self::ADRESSE)->setLocality('Esch-Uelzecht')
            ->setMarketingConsentAt(null === $einwilligung ? null : $this->jetzt->modify($einwilligung));
        $eintrag->setLocale('de');
        $bestaetigt ? $eintrag->confirm() : $eintrag->generateConfirmationToken();
        $this->em->persist($eintrag);
        $this->em->flush();
        $this->em->refresh($eintrag);

        return $eintrag;
    }

    private function zeile(string $einwilligung, ?string $sperre, MarketingSyncState $zustand = MarketingSyncState::SYNCED): void
    {
        $zeile = (new MarketingContact())->setEmail(self::ADRESSE)->setOrigin(MarketingOrigin::PARTNER)->setLocale('de')
            ->setContactName('Kontakt')->setOrganisationName('Haus Bf252')
            ->setConsentAt($this->jetzt->modify($einwilligung))
            ->setRevokedAt(null === $sperre ? null : $this->jetzt->modify($sperre))
            ->setSyncedAt($this->jetzt->modify('-10 minutes'))
            ->setSyncState($zustand);
        $this->em->persist($zeile);
        $this->em->flush();
        $this->em->refresh($zeile);
    }

    /** Der Stand der Datenbank, nicht der des Speichers. */
    private function lesen(): ?MarketingContact
    {
        $this->em->clear();

        return $this->contacts->findOneByEmail(self::ADRESSE);
    }

    /** @return array<string, mixed>|false */
    private function roh(): array|false
    {
        return $this->em->getConnection()->fetchAssociative('SELECT * FROM marketing_contact WHERE email = ?', [self::ADRESSE]);
    }

    private function lauf(): void
    {
        $handler = function (string $method, string $url, array $options): MockResponse {
            $this->aufrufe[] = [$method, json_decode((string) ($options['body'] ?? '{}'), true) ?: []];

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
        $this->em->clear();
    }
}
