<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Account\AccountDataExporter;
use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Marketing\BrevoContactClient;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use App\Tests\AbstractWebTestCase;
use App\Waitlist\WaitlistConfirmationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BF-246 — jemand löscht den Kontakt direkt in Brevo. Die Zeile ist danach gesperrt, die Einwilligung am Konto bleibt
 * als Nachweis stehen (BF-84b). Entscheidung vom 2026-12-24: Profil und Einführung zeigen „nicht abonniert", solange die
 * Adresse gesperrt ist, und ein Klick abonniert neu.
 *
 * Die Löschung läuft über den echten Webhook, nicht über einen nachgestellten Zustand.
 */
final class Bf246NichtAbonniertBeiGesperrterAdresseTest extends AbstractWebTestCase
{
    private const string TOKEN = 'bf246-geheimnis';
    private const string ALT = 'bf246-alt@example.org';
    private const string NEU = 'bf246-neu@example.org';

    private KernelBrowser $client;

    /** @var list<array{string, array<string, mixed>}> */
    private array $aufrufe = [];

    protected function setUp(): void
    {
        parent::setUp();
        $_ENV['BREVO_WEBHOOK_TOKEN'] = $_SERVER['BREVO_WEBHOOK_TOKEN'] = self::TOKEN;
        $this->client = static::createClient();
        $this->client->disableReboot();
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die eigene Zeile laufen.
        $this->em()->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
        foreach ([self::ALT, self::NEU] as $adresse) {
            $this->client->getContainer()->get('limiter.newsletter_toggle')->create($adresse)->reset();
        }
    }

    protected function tearDown(): void
    {
        unset($_ENV['BREVO_WEBHOOK_TOKEN'], $_SERVER['BREVO_WEBHOOK_TOKEN']);
        parent::tearDown();
    }

    // --- Anzeige und neues Abo ------------------------------------------------------------------------------------

    public function testProfilZeigtNichtAbonniertUndBietetDasAbonnierenAn(): void
    {
        $this->abonniertesKonto();
        self::assertSame('unsubscribe', $this->angeboten($this->profil()), 'Voraussetzung: Vor der Löschung gilt das Abo.');

        $this->kontaktInBrevoGeloescht(self::ALT);
        $profil = $this->profil();

        self::assertStringContainsString('Nicht abonniert', $this->abschnitt($profil));
        self::assertStringNotContainsString('Abonniert seit', $this->abschnitt($profil));
        self::assertSame('subscribe', $this->angeboten($profil));
    }

    public function testEinKlickAbonniertNeuUndHebtDieSperreBeiBrevoAuf(): void
    {
        $this->abonniertesKonto();
        $this->kontaktInBrevoGeloescht(self::ALT);
        $vorher = $this->konto(self::ALT)->getMarketingConsentAt();
        $kontingent = $this->kontingent();

        $this->client->submit($this->schalter($this->profil()));

        self::assertCount(1, $this->client->followRedirect()->selectButton('Newsletter abbestellen'));
        self::assertAnySelectorTextContains('div', 'Du hast den Newsletter abonniert.');
        self::assertSame($kontingent - 1, $this->kontingent(), 'Ein tatsächlicher Wechsel verbraucht genau ein Stück.');
        self::assertGreaterThan($vorher, $this->konto(self::ALT)->getMarketingConsentAt(), 'Es braucht eine neue Einwilligung, die nach der Sperre liegt.');
        self::assertFalse($this->kontakt(self::ALT)?->isBlocked());
        $profil = $this->profil();
        self::assertStringContainsString('Abonniert seit '.(new \DateTimeImmutable())->format('d.m.Y'), $this->abschnitt($profil));
        self::assertSame('unsubscribe', $this->angeboten($profil));

        $this->abgleich();
        self::assertSame(['PUT', 'POST'], array_column($this->aufrufe, 0), 'Den Kontakt gibt es bei Brevo nicht mehr, er wird neu angelegt.');
        self::assertFalse($this->aufrufe[1][1]['emailBlacklisted'] ?? null);
        self::assertSame(MarketingSyncState::SYNCED, $this->kontakt(self::ALT)?->getSyncState());
    }

    /** AK-60: Aus einem zweiten Tab noch einmal abonniert — nichts geschieht, nichts wird verbraucht. */
    public function testZweitesAbonnierenAendertNichts(): void
    {
        $this->abonniertesKonto();
        $this->kontaktInBrevoGeloescht(self::ALT);
        $profil = $this->profil();
        self::assertSame('subscribe', $this->angeboten($profil));
        $formular = $this->schalter($profil);
        $this->client->submit($formular);
        $einwilligung = $this->konto(self::ALT)->getMarketingConsentAt();
        $kontingent = $this->kontingent();

        $this->client->submit($formular);

        self::assertEquals($einwilligung, $this->konto(self::ALT)->getMarketingConsentAt());
        self::assertSame($kontingent, $this->kontingent());
        self::assertSame('unsubscribe', $this->angeboten($this->profil()));
    }

    public function testEinfuehrungBietetDenNewsletterSchrittAn(): void
    {
        $this->abonniertesKonto();
        $this->client->request('GET', self::LOCALE.'/einfuehrung/newsletter');
        self::assertResponseRedirects(self::LOCALE.'/restaurants', null, 'Voraussetzung (AK-13): Wer abonniert hat, hat den Schritt nicht.');

        $this->kontaktInBrevoGeloescht(self::ALT);

        $this->client->request('GET', self::LOCALE.'/einfuehrung/profilbild');
        self::assertSelectorTextContains('h1', 'Schritt 3 von 4');
        $schritt = $this->client->request('GET', self::LOCALE.'/einfuehrung/newsletter');
        self::assertResponseIsSuccessful();

        $formular = $schritt->filter('form[action$="/einfuehrung/newsletter"]')->form();
        $formular['onboarding_newsletter[consent]']->tick();
        $this->client->submit($formular);

        self::assertResponseRedirects(self::LOCALE.'/restaurants');
        self::assertFalse($this->kontakt(self::ALT)?->isBlocked());
        self::assertSame('unsubscribe', $this->angeboten($this->profil()));
    }

    /** Der Tab stammt aus der Zeit vor der Löschung und bietet noch das Abbestellen an. */
    public function testAbbestellenAusEinemAltenTabWirkt(): void
    {
        $this->abonniertesKonto();
        $alterTab = $this->schalter($this->profil());
        $this->kontaktInBrevoGeloescht(self::ALT);

        $this->client->submit($alterTab);

        $this->client->followRedirect();
        self::assertAnySelectorTextContains('div', 'Du hast den Newsletter abbestellt.');
        self::assertNull($this->konto(self::ALT)->getMarketingConsentAt());
        self::assertTrue($this->kontakt(self::ALT)?->isBlocked());
        self::assertSame('subscribe', $this->angeboten($this->profil()));
    }

    /** Der Nachweis nach Art. 7 DSGVO bleibt (BF-84b), im Konto wie im Datenexport. */
    public function testEinwilligungsnachweisBleibtStehen(): void
    {
        $this->abonniertesKonto();
        $vorher = $this->konto(self::ALT)->getMarketingConsentAt();

        $this->kontaktInBrevoGeloescht(self::ALT);
        $this->profil();

        $konto = $this->konto(self::ALT);
        self::assertEquals($vorher, $konto->getMarketingConsentAt());
        $export = $this->client->getContainer()->get(AccountDataExporter::class)->export($konto);
        self::assertTrue($export['account']['marketingConsent']);
    }

    // --- Fremde Adressen ------------------------------------------------------------------------------------------

    /** BF-155: Die Adresse kann jemand anderem gehören — ihr Sperrzustand geht das unbestätigte Konto nichts an. */
    public function testUnbestaetigtesKontoErfaehrtNichtsVonDerSperre(): void
    {
        $this->anlegen(self::ALT, '-1 hour', bestaetigt: false);
        $this->zeile(self::ALT, '-1 day', '-30 minutes', MarketingOrigin::PARTNER);
        $this->loginAs($this->client, self::ALT);

        $profil = $this->profil();
        self::assertStringContainsString('Abonniert seit', $this->abschnitt($profil));
        self::assertStringContainsString('Wird wirksam, sobald', $this->abschnitt($profil));
        self::assertSame('unsubscribe', $this->angeboten($profil));

        $this->client->submit($this->schalter($profil));
        self::assertNull($this->konto(self::ALT)->getMarketingConsentAt());
        self::assertSame(MarketingSyncState::SYNCED, $this->kontakt(self::ALT)?->getSyncState(), 'Die Zeile des Inhabers bleibt unberührt.');
    }

    /** Ein abgewiesenes Profilformular darf nicht den Stand der eingetippten Adresse zeigen. */
    public function testAbgewiesenesProfilformularZeigtDenStandDerEigenenAdresse(): void
    {
        $this->abonniertesKonto();
        $this->zeile(self::NEU, '-1 day', '-30 minutes', MarketingOrigin::PARTNER);

        $formular = $this->formByAction($this->profil(), '/profile/edit', ['profile[name]' => '', 'profile[email]' => self::NEU]);
        $antwort = $this->client->submit($formular);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Abonniert seit', $this->abschnitt($antwort));
    }

    // --- Adresswechsel, Bestätigung, Neuableitung -------------------------------------------------------------------

    /**
     * Unter der neuen Adresse steht schon ein offener Kontakt. Die alte Einwilligung darf nicht ungefragt dorthin
     * wandern — auch nicht, wenn die neue Adresse eine eigene, ältere Sperre trägt.
     */
    #[DataProvider('neueAdressen')]
    public function testNichtAbonniertUeberlebtDenWechselAufEineBekannteAdresse(?string $sperre): void
    {
        $this->abonniertesKonto();
        $eintrag = $this->wartelisteneintrag(self::NEU, null === $sperre ? '-1 day' : null);
        $this->zeile(self::NEU, '-1 day', $sperre, MarketingOrigin::PARTNER);
        $this->kontaktInBrevoGeloescht(self::ALT);

        $this->adresswechsel();

        self::assertSame('subscribe', $this->angeboten($this->profil()));
        self::assertSame(MarketingOrigin::PARTNER, $this->kontakt(self::NEU)?->getOrigin(), 'Der Kontakt gehört weiter der Warteliste.');
        self::assertSame(null !== $sperre, $this->kontakt(self::NEU)?->isBlocked());
        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->kontakt(self::ALT)?->getSyncState());
        self::assertSame(null === $sperre, $this->em()->find(PartnerWaitlistEntry::class, $eintrag)?->hasMarketingConsent());

        $this->client->submit($this->schalter($this->profil()));
        self::assertSame('unsubscribe', $this->angeboten($this->profil()));
        self::assertFalse($this->kontakt(self::NEU)?->isBlocked());
        self::assertSame(MarketingOrigin::ACCOUNT, $this->kontakt(self::NEU)?->getOrigin());
    }

    /** @return iterable<string, array{string|null}> */
    public static function neueAdressen(): iterable
    {
        yield 'neue Adresse offen' => [null];
        yield 'neue Adresse vor der Einwilligung des Kontos abgemeldet' => ['-2 hours'];
    }

    /** BF-155: Die Sperre der nie bestätigten alten Adresse gehört jemand anderem und kostet das Konto nichts. */
    public function testUnbestaetigtesKontoBehaeltSeineEinwilligungBeimWechsel(): void
    {
        $this->anlegen(self::ALT, '-1 hour', bestaetigt: false);
        $this->zeile(self::ALT, '-1 day', '-30 minutes', MarketingOrigin::PARTNER);
        $this->zeile(self::NEU, '-1 day', null, MarketingOrigin::PARTNER);
        $this->loginAs($this->client, self::ALT);

        $this->adresswechsel();

        self::assertNotNull($this->konto(self::NEU)->getMarketingConsentAt());
        self::assertTrue($this->kontakt(self::ALT)?->isBlocked(), 'Die Zeile des Inhabers bleibt unberührt.');
    }

    /** Ohne Zeile unter der neuen Adresse wandert die Sperre mit. */
    public function testNichtAbonniertUeberlebtDenWechselAufEineUnbekannteAdresse(): void
    {
        $this->abonniertesKonto();
        $this->kontaktInBrevoGeloescht(self::ALT);

        $this->adresswechsel();

        self::assertSame('subscribe', $this->angeboten($this->profil()));
        self::assertTrue($this->kontakt(self::NEU)?->isBlocked());
        $this->abgleich();
        self::assertSame([], $this->aufrufe);

        $this->client->submit($this->schalter($this->profil()));
        self::assertSame('unsubscribe', $this->angeboten($this->profil()));
    }

    /** Gegenprobe: Ein geltendes Abo wandert weiterhin mit. */
    public function testGeltendesAboWandertBeimWechselMit(): void
    {
        $this->abonniertesKonto();
        $this->wartelisteneintrag(self::NEU, '-1 day');
        $this->zeile(self::NEU, '-1 day', null, MarketingOrigin::PARTNER);

        $this->adresswechsel();

        self::assertSame('unsubscribe', $this->angeboten($this->profil()));
        self::assertSame(MarketingOrigin::ACCOUNT, $this->kontakt(self::NEU)?->getOrigin());
    }

    /** Eingewilligt vor der Sperre, bestätigt danach: Der Bestätigungslink hebt keine Sperre auf. */
    public function testBestaetigungNachDerSperreZeigtNichtAbonniert(): void
    {
        $konto = $this->anlegen(self::ALT, '-1 hour', bestaetigt: false);
        $token = $konto->generateVerificationToken();
        $this->em()->flush();
        $this->zeile(self::ALT, '-1 day', '-30 minutes', MarketingOrigin::PARTNER);

        $this->client->request('GET', self::LOCALE.'/verify/'.$token);
        $this->loginAs($this->client, self::ALT);

        self::assertSame('subscribe', $this->angeboten($this->profil()));
        $this->client->request('GET', self::LOCALE.'/einfuehrung/newsletter');
        self::assertResponseIsSuccessful();
    }

    /** Die Warteliste derselben Adresse wird widerrufen, die Zeile aus dem Konto neu abgeleitet. */
    public function testNeuableitungAusDemKontoHebtDieSperreNichtAuf(): void
    {
        $this->abonniertesKonto();
        $eintrag = $this->wartelisteneintrag(self::ALT, '-2 hours');
        $this->kontaktInBrevoGeloescht(self::ALT);

        $this->client->getContainer()->get(WaitlistConfirmationService::class)->revoke($this->em()->find(PartnerWaitlistEntry::class, $eintrag));

        self::assertTrue($this->kontakt(self::ALT)?->isBlocked());
        self::assertSame('subscribe', $this->angeboten($this->profil()));
    }

    // --- Aufbau ---------------------------------------------------------------------------------------------------

    private function em(): EntityManagerInterface
    {
        return $this->client->getContainer()->get(EntityManagerInterface::class);
    }

    /** Bestätigt, seit einer Stunde abonniert, bei Brevo eingetragen, angemeldet. */
    private function abonniertesKonto(): void
    {
        $this->anlegen(self::ALT, '-1 hour');
        $this->zeile(self::ALT, '-1 hour', null, MarketingOrigin::ACCOUNT);
        $this->loginAs($this->client, self::ALT);
    }

    private function anlegen(string $email, string $einwilligung, bool $bestaetigt = true): User
    {
        $user = (new User())->setName('Bf246')->setEmail($email)->setPassword('unbenutzt')->setRoles([])->setIsVerified($bestaetigt);
        $user->setMarketingConsentAt(new \DateTimeImmutable($einwilligung));
        $this->em()->persist($user);
        $this->em()->flush();

        return $user;
    }

    private function zeile(string $email, string $einwilligung, ?string $sperre, MarketingOrigin $herkunft): void
    {
        $this->em()->persist((new MarketingContact())
            ->setEmail($email)->setOrigin($herkunft)->setLocale('de')
            ->setConsentAt(new \DateTimeImmutable($einwilligung))
            ->setRevokedAt(null === $sperre ? null : new \DateTimeImmutable($sperre))
            ->setSyncedAt(new \DateTimeImmutable($sperre ?? $einwilligung))
            ->setSyncState(MarketingSyncState::SYNCED));
        $this->em()->flush();
    }

    private function wartelisteneintrag(string $email, ?string $einwilligung): int
    {
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Haus')->setContactName('Kontakt')->setEmail($email)->setLocality('Esch-Uelzecht')
            ->setMarketingConsentAt(null === $einwilligung ? null : new \DateTimeImmutable($einwilligung));
        $eintrag->confirm();
        $this->em()->persist($eintrag);
        $this->em()->flush();

        return (int) $eintrag->getId();
    }

    private function kontaktInBrevoGeloescht(string $email): void
    {
        $this->client->request('POST', '/marketing/brevo/webhook', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.self::TOKEN,
        ], content: json_encode(['event' => 'contactDeleted', 'email' => $email], \JSON_THROW_ON_ERROR));

        self::assertResponseIsSuccessful();
        self::assertTrue($this->kontakt($email)?->isBlocked(), 'Voraussetzung: Die Meldung hat die Zeile gesperrt.');
    }

    private function adresswechsel(): void
    {
        $konto = $this->konto(self::ALT);
        $token = $konto->requestEmailChange(self::NEU);
        $this->em()->flush();
        $this->client->request('GET', self::LOCALE.'/verify/email-change/'.$token);
        // Der Wechsel beendet die Sitzung (die Adresse ist der Anmeldename) — hier, beim nächsten Aufruf.
        $this->client->followRedirect();
        $this->em()->clear();
        $this->loginAs($this->client, self::NEU);
    }

    private function abgleich(): void
    {
        $handler = function (string $method, string $url, array $options): MockResponse {
            $this->aufrufe[] = [$method, json_decode((string) ($options['body'] ?? '{}'), true) ?: []];

            return new MockResponse('POST' === $method ? '{"id":1}' : '', ['http_code' => 'POST' === $method ? 201 : 404]);
        };

        $this->em()->clear();
        (new MarketingSyncService(
            $this->client->getContainer()->get(MarketingContactRepository::class),
            new MarketingPayloadMapper('7'),
            new BrevoContactClient(new MockHttpClient($handler), new NullLogger(), 'bf246-key', '7'),
            $this->em(),
            new NullLogger(),
            200,
            0,
        ))->run();
    }

    // --- Lesen ----------------------------------------------------------------------------------------------------

    private function profil(): Crawler
    {
        $profil = $this->client->request('GET', self::LOCALE.'/profile');
        self::assertResponseIsSuccessful();

        return $profil;
    }

    private function abschnitt(Crawler $seite): string
    {
        return $seite->filter('section[aria-labelledby="newsletter-titel"]')->text();
    }

    private function schalter(Crawler $seite): Form
    {
        return $seite->filter('form[action$="/profile/newsletter"]')->form();
    }

    /** Was der Knopf tut — und dass seine Beschriftung dasselbe sagt. */
    private function angeboten(Crawler $seite): string
    {
        $aktion = (string) $this->schalter($seite)['action']->getValue();
        self::assertSame(
            'subscribe' === $aktion ? 'Newsletter abonnieren' : 'Newsletter abbestellen',
            $seite->filter('form[action$="/profile/newsletter"] button')->text(),
        );

        return $aktion;
    }

    private function konto(string $email): User
    {
        $this->em()->clear();

        return $this->user($this->client, $email);
    }

    private function kontakt(string $email): ?MarketingContact
    {
        $this->em()->clear();

        return $this->client->getContainer()->get(MarketingContactRepository::class)->findOneByEmail($email);
    }

    private function kontingent(): int
    {
        return $this->client->getContainer()->get('limiter.newsletter_toggle')->create(self::ALT)->consume(0)->getRemainingTokens();
    }
}
