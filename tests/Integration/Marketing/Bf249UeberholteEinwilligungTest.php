<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Account\AccountDeleter;
use App\Account\NewsletterSubscription;
use App\Entity\AppWaitlistEntry;
use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\AppPlatform;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Marketing\BrevoContactClient;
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
 * BF-249 — eine Quelle geht, und an einer anderen steht nur noch eine Einwilligung, die eine Sperre überholt hat
 * (Kontakt in Brevo gelöscht, BF-84b). Sie hält den Kontakt nicht am Leben, und sie lebt nicht wieder auf.
 *
 * Zeitpunkte, sofern nicht anders angegeben: Konto -3 h, Sperre -2 h, neue Einwilligung auf der Warteliste -1 h.
 */
final class Bf249UeberholteEinwilligungTest extends KernelTestCase
{
    private const string ADRESSE = 'bf249@qa.lu';
    private const string NEU = 'bf249-neu@qa.lu';

    private EntityManagerInterface $em;
    private MarketingContactRepository $contacts;
    private MarketingContactRegistry $registry;
    private WaitlistConfirmationService $waitlist;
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
        $this->jetzt = new \DateTimeImmutable();
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die eigene Zeile laufen.
        $this->em->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
    }

    // --- Widerruf auf der Warteliste ------------------------------------------------------------------------------

    /** Der Kern: Werbung nach einem Widerruf. */
    public function testWiderrufSperrtStattDieEinwilligungStehenZuLassen(): void
    {
        $konto = $this->konto('-3 hours');
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');

        $this->waitlist->revoke($eintrag);

        $zeile = $this->lesen();
        self::assertTrue($zeile->isBlocked(), 'Nach dem Widerruf gilt keine Einwilligung mehr.');
        self::assertSame(MarketingSyncState::BLACKLIST_PENDING, $zeile->getSyncState());
        self::assertNull($zeile->getContactName(), 'Die Angaben des gelöschten Eintrags gehen mit ihm.');
        self::assertNull($zeile->getOrganisationName());
        self::assertNull($zeile->getFunnelStatus());
        self::assertTrue($this->em->find(User::class, $konto->getId())?->hasMarketingConsent(), 'Der Nachweis am Konto bleibt (BF-84b).');

        $this->lauf();
        self::assertSame([['PUT', ['emailBlacklisted' => true]]], $this->aufrufe);
        self::assertTrue($this->lesen()->isBlocked(), 'Die Sperre überlebt den Lauf.');
    }

    /** Nach dem Lauf darf nichts die überholte Einwilligung wieder aufleben lassen. */
    public function testUeberholteEinwilligungLebtNichtWiederAuf(): void
    {
        $id = $this->konto('-3 hours')->getId();
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');
        $this->waitlist->revoke($eintrag);
        $this->lauf();

        $konto = $this->em->find(User::class, $id);
        $abo = static::getContainer()->get(NewsletterSubscription::class);
        self::assertFalse($abo->isSubscribed($konto));
        self::assertNull($this->registry->recordUser($konto));

        $konto->setEmail(self::NEU);
        $this->registry->changeEmail(self::ADRESSE, self::NEU);
        $this->em->flush();
        self::assertFalse($abo->isSubscribed($konto), 'Auch der Adresswechsel abonniert nicht.');

        self::assertTrue($abo->subscribe($konto, 'de'), 'Ausdrücklich neu abonnieren geht (AK-45).');
        $this->aufrufe = [];
        $this->lauf();
        self::assertFalse($this->aufrufe[0][1]['emailBlacklisted'] ?? null);
    }

    /** Ohne neue Einwilligung: Die Zeile ist schon gesperrt und behält ihren Zeitpunkt, bekommt aber ihren Auftrag. */
    public function testSchonGesperrteZeileBekommtDenSperrauftrag(): void
    {
        $this->konto('-3 hours');
        $eintrag = $this->partner('-4 hours');
        $this->zeile('-3 hours', '-2 hours');

        $this->waitlist->revoke($eintrag);

        $zeile = $this->lesen();
        self::assertSame(MarketingSyncState::BLACKLIST_PENDING, $zeile->getSyncState());
        self::assertSame($this->vor('-2 hours'), $zeile->getRevokedAt()?->getTimestamp());
    }

    /** Einwilligung in derselben Sekunde wie die Sperre gilt als überholt, wie in `isBlocked()`. */
    public function testGleicheSekundeGiltAlsUeberholt(): void
    {
        $this->konto('-2 hours');
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');

        $this->waitlist->revoke($eintrag);

        self::assertTrue($this->lesen()->isBlocked());
    }

    /** BF-160: Die Einwilligung kann eine Sekunde in der Zukunft liegen (`consentMomentFor()`). */
    public function testSperreLiegtNieVorDerWiderrufenenEinwilligung(): void
    {
        $this->konto('-3 hours');
        $eintrag = $this->partner('+5 seconds');
        $this->zeile('+5 seconds', '-2 hours');

        $this->waitlist->revoke($eintrag);

        self::assertTrue($this->lesen()->isBlocked());
    }

    /** Die erste gefundene Quelle ist überholt, erst die zweite gilt. */
    public function testZweiteQuelleTraegtDenKontaktWeiter(): void
    {
        $this->partner('-3 hours');
        $konto = $this->konto('-30 minutes');
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');

        $this->waitlist->revoke($eintrag);

        $zeile = $this->lesen();
        self::assertFalse($zeile->isBlocked());
        self::assertSame(MarketingOrigin::ACCOUNT, $zeile->getOrigin());
        self::assertSame($konto->getName(), $zeile->getContactName());
        self::assertSame(MarketingSyncState::PENDING, $zeile->getSyncState());
    }

    /** BF-89: Ein nie bestätigter Eintrag hält den Kontakt nicht. Überholt fällt seine Einwilligung mit der Zeile (BF-252). */
    public function testUnbestaetigterEintragAendertNichtsAmLoeschauftrag(): void
    {
        $unbestaetigt = $this->partner('-3 hours', bestaetigt: false);
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');

        $this->waitlist->revoke($eintrag);

        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->lesen()->getSyncState());
        self::assertSame($this->vor('-2 hours'), $this->lesen()->getRevokedAt()?->getTimestamp(), 'Keine Sperre auf Vorrat.');
        self::assertFalse($this->em->find(PartnerWaitlistEntry::class, $unbestaetigt->getId())?->hasMarketingConsent());
    }

    /**
     * BF-252: Auch ein unbestätigtes Konto hält den Kontakt nicht, wohl aber die Sperre, die seine Einwilligung überholt hat —
     * mit der Zeile verschwände sie, und die Bestätigung trüge die Adresse wieder ein. Bis 2026-12-25 wurde hier gelöscht.
     */
    public function testUnbestaetigtesKontoHaeltDieSperre(): void
    {
        $konto = $this->konto('-3 hours', bestaetigt: false);
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');

        $this->waitlist->revoke($eintrag);

        self::assertSame(MarketingSyncState::BLACKLIST_PENDING, $this->lesen()->getSyncState());
        self::assertTrue($this->lesen()->isBlocked());
        self::assertSame($this->vor('-2 hours'), $this->lesen()->getRevokedAt()?->getTimestamp(), 'Keine Sperre auf Vorrat.');
        self::assertNull($this->lesen()->getContactName());
        self::assertTrue($this->em->find(User::class, $konto->getId())?->hasMarketingConsent(), 'BF-155');
    }

    /** Gegenprobe AK-13: Steht nirgends sonst eine Einwilligung, wird gelöscht — auch bei einer früheren Sperre. */
    public function testOhneAndereEinwilligungBleibtEsBeimLoeschauftrag(): void
    {
        $this->konto(null);
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours');

        $this->waitlist->revoke($eintrag);
        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->lesen()->getSyncState());

        $this->lauf();
        self::assertSame(['DELETE'], array_column($this->aufrufe, 0));
        self::assertNull($this->contacts->findOneByEmail(self::ADRESSE));
    }

    // --- Kontolöschung --------------------------------------------------------------------------------------------

    /** @return iterable<string, array{string}> */
    public static function zeilen(): iterable
    {
        yield 'Konto hatte neu eingewilligt' => ['-1 hour'];
        yield 'Zeile gesperrt' => ['-3 hours'];
    }

    /**
     * AK-14: Hier genügt eine Sperre nicht, der Name des gelöschten Kontos bliebe bei Brevo stehen. Die überholte
     * Einwilligung der Warteliste fällt mit, sonst trüge der nächste Statuswechsel die Adresse wieder ein.
     */
    #[DataProvider('zeilen')]
    public function testKontoloeschungLoeschtWirklich(string $einwilligung): void
    {
        $eintrag = $this->partner('-3 hours')->getId();
        $konto = $this->konto($einwilligung);
        $this->zeile($einwilligung, '-2 hours');

        static::getContainer()->get(AccountDeleter::class)->delete($konto);
        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->lesen()->getSyncState());

        $this->lauf();
        self::assertSame(['DELETE'], array_column($this->aufrufe, 0));
        self::assertNull($this->contacts->findOneByEmail(self::ADRESSE));

        $uebrig = $this->em->find(PartnerWaitlistEntry::class, $eintrag);
        self::assertNotNull($uebrig, 'Der Eintrag selbst bleibt (BF-84).');
        self::assertNull($this->registry->recordWaitlistEntry($uebrig), 'Ein Statuswechsel trägt die Adresse nicht wieder ein.');
    }

    /** Gegenprobe BF-84: Eine gültige Einwilligung der Warteliste hält den Kontakt auch nach der Kontolöschung. */
    public function testKontoloeschungLaesstDieGueltigeWartelisteStehen(): void
    {
        $this->partner('-1 hour');
        $konto = $this->konto('-3 hours');
        $this->zeile('-1 hour', '-2 hours');

        static::getContainer()->get(AccountDeleter::class)->delete($konto);

        self::assertFalse($this->lesen()->isBlocked());
        self::assertSame(MarketingSyncState::PENDING, $this->lesen()->getSyncState());
        self::assertSame(MarketingOrigin::PARTNER, $this->lesen()->getOrigin());
    }

    // --- Bestehende Aufträge, Adresswechsel -----------------------------------------------------------------------

    /** Ein Löschauftrag bleibt einer. Mit der Zeile ginge die Sperre — also darf auch keine überholte Einwilligung bleiben. */
    public function testBestehenderLoeschauftragBleibt(): void
    {
        $id = $this->konto('-3 hours')->getId();
        $eintrag = $this->partner('-1 hour');
        $this->zeile('-1 hour', '-2 hours', MarketingSyncState::REMOVAL_PENDING);

        $this->waitlist->revoke($eintrag);
        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->lesen()->getSyncState());

        $this->lauf();
        self::assertNull($this->contacts->findOneByEmail(self::ADRESSE));
        self::assertFalse(static::getContainer()->get(NewsletterSubscription::class)->isSubscribed($this->em->find(User::class, $id)));
    }

    /** Das Konto zieht um, unter der alten Adresse steht nur noch eine überholte Einwilligung der App-Warteliste. */
    public function testAufgegebeneAdresseWirdBeimWechselGesperrt(): void
    {
        $eintrag = (new AppWaitlistEntry())->setEmail(self::ADRESSE);
        $eintrag->setPlatform(AppPlatform::IOS);
        $eintrag->setLocale('de');
        $eintrag->confirm();
        $eintrag->setMarketingConsentAt($this->jetzt->modify('-3 hours'));
        $this->em->persist($eintrag);
        $konto = $this->konto('-1 hour');
        $this->zeile('-1 hour', '-2 hours');
        $this->em->persist((new MarketingContact())->setEmail(self::NEU)->setConsentAt($this->jetzt->modify('-1 day')));
        $this->em->flush();

        $konto->setEmail(self::NEU);
        $this->registry->changeEmail(self::ADRESSE, self::NEU);
        $this->em->flush();

        self::assertTrue($this->lesen()->isBlocked());
        self::assertSame(MarketingSyncState::BLACKLIST_PENDING, $this->lesen()->getSyncState());
        self::assertSame(MarketingOrigin::ACCOUNT, $this->contacts->findOneByEmail(self::NEU)?->getOrigin(), 'Das Abo wandert mit.');
        self::assertFalse($this->contacts->findOneByEmail(self::NEU)?->isBlocked());
    }

    // --- Hilfen ---------------------------------------------------------------------------------------------------

    private function konto(?string $einwilligung, bool $bestaetigt = true): User
    {
        $user = (new User())->setName('Konto Bf249')->setEmail(self::ADRESSE)->setPassword('unbenutzt')->setRoles([])->setIsVerified($bestaetigt);
        $user->setMarketingConsentAt(null === $einwilligung ? null : $this->jetzt->modify($einwilligung));
        $this->em->persist($user);
        $this->em->flush();
        // Wie in einer echten Anfrage: Zeitpunkte in ganzen Sekunden.
        $this->em->refresh($user);

        return $user;
    }

    private function partner(string $einwilligung, bool $bestaetigt = true): PartnerWaitlistEntry
    {
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Haus Bf249')->setContactName('Kontakt')
            ->setEmail(self::ADRESSE)->setLocality('Esch-Uelzecht')
            ->setMarketingConsentAt($this->jetzt->modify($einwilligung));
        $bestaetigt ? $eintrag->confirm() : $eintrag->generateConfirmationToken();
        $this->em->persist($eintrag);
        $this->em->flush();
        $this->em->refresh($eintrag);

        return $eintrag;
    }

    private function zeile(string $einwilligung, string $sperre, MarketingSyncState $zustand = MarketingSyncState::SYNCED): void
    {
        $zeile = (new MarketingContact())->setEmail(self::ADRESSE)->setOrigin(MarketingOrigin::PARTNER)->setLocale('de')
            ->setContactName('Kontakt')->setOrganisationName('Haus Bf249')
            ->setConsentAt($this->jetzt->modify($einwilligung))
            ->setRevokedAt($this->jetzt->modify($sperre))
            ->setSyncedAt($this->jetzt->modify('-10 minutes'))
            ->setSyncState($zustand);
        $this->em->persist($zeile);
        $this->em->flush();
        $this->em->refresh($zeile);
    }

    /** Der Stand der Datenbank, nicht der des Speichers. */
    private function lesen(): MarketingContact
    {
        $this->em->clear();
        $zeile = $this->contacts->findOneByEmail(self::ADRESSE);
        self::assertNotNull($zeile);

        return $zeile;
    }

    private function vor(string $abstand): int
    {
        return $this->jetzt->modify($abstand)->getTimestamp();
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
