<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\AppWaitlistEntry;
use App\Entity\MarketingContact;
use App\Entity\User;
use App\Enum\AppPlatform;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Enum\WaitlistStatus;
use App\Marketing\BrevoContactClient;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * QA Feature 12 — fünfter Durchlauf (vierte Nachprüfung, 2026-12-23).
 *
 * Reproduktionen der in diesem Durchlauf gefundenen Befunde. Sie prüfen das richtige Verhalten, waren beim Schreiben
 * rot und überspringen sich, solange der Befund offen ist. Scharf:
 * `QA12_REPRO=1 php bin/phpunit tests/Functional/Controller/Qa12Nachpruefung5Test.php`.
 * Wer den Befund behebt, entfernt den Aufruf `$this->offen(…)` — und ändert sonst nichts an der Prüfung.
 *
 * Eine gleichzeitige zweite Anfrage ist als das nachgebildet, was sie in die Datenbank schreibt, an der Unit of Work des
 * Laufs vorbei. Mit zwei echten Prozessen steht dasselbe in `qa/12/nachpruefung4/`.
 */
final class Qa12Nachpruefung5Test extends AbstractWebTestCase
{
    /** Der nachgebaute Brevo-Speicher: ext_id => ['email' => …, 'blacklisted' => bool, 'status' => …]. */
    private array $brevo = [];

    /** @var list<array{string, string, array<string, mixed>}> */
    private array $aufrufe = [];

    private function offen(string $befund): void
    {
        if ('1' !== getenv('QA12_REPRO')) {
            self::markTestSkipped($befund.' offen — Reproduktion, siehe features/12-onboarding-neue-nutzer/qa-report.md. Scharf mit QA12_REPRO=1.');
        }
    }

    private function client(): KernelBrowser
    {
        $client = static::createClient();
        $client->disableReboot();

        return $client;
    }

    private function em(KernelBrowser $client): EntityManagerInterface
    {
        return $client->getContainer()->get(EntityManagerInterface::class);
    }

    private function konto(KernelBrowser $client, string $email, bool $bestaetigt = true, ?string $einwilligung = null): User
    {
        $user = new User();
        $user->setName('Qa Fünfte Prüfung');
        $user->setEmail($email);
        $user->setPassword('unbenutzt');
        $user->setRoles([]);
        $user->setIsVerified($bestaetigt);
        $user->setMarketingConsentAt(null === $einwilligung ? null : new \DateTimeImmutable($einwilligung));
        $this->em($client)->persist($user);
        $this->em($client)->flush();

        return $user;
    }

    private function zeile(
        KernelBrowser $client,
        string $email,
        MarketingSyncState $zustand,
        string $einwilligung,
        ?string $sperre = null,
        ?string $uebertragen = null,
        MarketingOrigin $herkunft = MarketingOrigin::ACCOUNT,
    ): MarketingContact {
        $kontakt = (new MarketingContact())
            ->setEmail($email)
            ->setOrigin($herkunft)
            ->setLocale('de')
            ->setConsentAt(new \DateTimeImmutable($einwilligung))
            ->setRevokedAt(null === $sperre ? null : new \DateTimeImmutable($sperre))
            ->setSyncState($zustand);
        $this->em($client)->persist($kontakt);
        $this->em($client)->flush();
        $this->em($client)->getConnection()->executeStatement(
            'UPDATE marketing_contact SET synced_at = ? WHERE id = ?',
            [null === $uebertragen ? null : (new \DateTimeImmutable($uebertragen))->format('Y-m-d H:i:s'), $kontakt->getId()],
        );
        $this->em($client)->refresh($kontakt);

        return $kontakt;
    }

    private function kontakt(KernelBrowser $client, string $email): ?MarketingContact
    {
        $this->em($client)->clear();

        return $client->getContainer()->get(MarketingContactRepository::class)->findOneByEmail($email);
    }

    /** @param (callable(string, string): void)|null $waehrend läuft innerhalb jedes Aufrufs an Brevo */
    private function abgleich(KernelBrowser $client, ?callable $waehrend = null): void
    {
        $handler = function (string $method, string $url, array $options) use ($waehrend): MockResponse {
            $rumpf = json_decode((string) ($options['body'] ?? '{}'), true) ?: [];
            preg_match('#/contacts/(\d+)#', $url, $treffer);
            $id = $treffer[1] ?? (string) ($rumpf['ext_id'] ?? '');
            $this->aufrufe[] = [$method, $id, $rumpf];

            if (null !== $waehrend) {
                $waehrend($method, $id);
            }

            if ('POST' === $method) {
                $this->brevo[$id] = ['email' => $rumpf['email'] ?? null, 'blacklisted' => $rumpf['emailBlacklisted'] ?? false, 'status' => $rumpf['attributes']['FUNNEL_STATUS'] ?? null];

                return new MockResponse('{"id":1}', ['http_code' => 201]);
            }

            if (!isset($this->brevo[$id])) {
                return new MockResponse('', ['http_code' => 404]);
            }

            if (\array_key_exists('emailBlacklisted', $rumpf)) {
                $this->brevo[$id]['blacklisted'] = (bool) $rumpf['emailBlacklisted'];
            }
            if (isset($rumpf['attributes']['EMAIL'])) {
                $this->brevo[$id]['email'] = $rumpf['attributes']['EMAIL'];
                $this->brevo[$id]['status'] = $rumpf['attributes']['FUNNEL_STATUS'] ?? null;
            }

            return new MockResponse('', ['http_code' => 204]);
        };

        $this->em($client)->clear();
        (new MarketingSyncService(
            $client->getContainer()->get(MarketingContactRepository::class),
            new MarketingPayloadMapper('7'),
            new BrevoContactClient(new MockHttpClient($handler), new NullLogger(), 'qa12-key', '7'),
            $this->em($client),
            new NullLogger(),
            200,
            0,
        ))->run();
    }

    /**
     * Neuer Befund (BF-242, Hinweis des code-reviewer, hier nachgestellt) — der Lauf lädt seinen Stapel einmal am Anfang.
     * Wer danach abbestellt, aber bevor seine Zeile an der Reihe ist, wird mit dem alten Stand trotzdem noch angelegt:
     * offen, in der Newsletter-Liste. Die Willkommens-Automation startet beim Eintritt in die Liste (AK-46).
     */
    public function testBf242AbbestelltVorDerEigenenZeileLegtKeinenKontaktMehrAn(): void
    {
        $client = $this->client();
        $this->konto($client, 'qa12f-a@example.org', true, '-2 minutes');
        $this->konto($client, 'qa12f-b@example.org', true, '-2 minutes');
        $a = (string) $this->zeile($client, 'qa12f-a@example.org', MarketingSyncState::PENDING, '-2 minutes')->getId();
        $b = (string) $this->zeile($client, 'qa12f-b@example.org', MarketingSyncState::PENDING, '-2 minutes')->getId();
        $db = $this->em($client)->getConnection();
        $db->executeStatement('UPDATE marketing_contact SET updated_at = DATE_SUB(NOW(), INTERVAL id = ? HOUR) WHERE id IN (?, ?)', [$a, $a, $b]);

        $this->abgleich($client, static function (string $method, string $id) use ($a, $b, $db): void {
            if ($id === $a && 'POST' === $method) {
                $db->executeStatement("UPDATE marketing_contact SET sync_state = 'blacklist_pending', revoked_at = NOW(), attempts = 0 WHERE id = ?", [$b]);
            }
        });

        self::assertArrayHasKey($a, $this->brevo, 'Voraussetzung: die erste Zeile wurde übertragen.');
        self::assertArrayNotHasKey($b, $this->brevo, 'Abbestellt, bevor der erste Aufruf für diese Zeile hinausging — angelegt werden darf er nicht mehr.');
    }

    /**
     * Neuer Befund (BF-243, Hinweis des code-reviewer, hier nachgestellt) — ändert die Verwaltung während des Aufrufs nur
     * den Vertriebsstatus einer noch offenen Zeile, sieht die Bedingung in `festhalten()` keine Änderung: Die Zeile wird
     * `synced`, Brevo behält den alten `FUNNEL_STATUS`. Ebenso Name, Sprache und Herkunft.
     */
    public function testBf243StatuswechselWaehrendDesAufrufsGehtNichtVerloren(): void
    {
        $this->offen('BF-243');
        $client = $this->client();
        $id = (string) $this->zeile($client, 'qa12f-status@example.org', MarketingSyncState::PENDING, '-2 minutes', herkunft: MarketingOrigin::PARTNER)->getId();
        $db = $this->em($client)->getConnection();
        $db->executeStatement("UPDATE marketing_contact SET funnel_status = 'contacted' WHERE id = ?", [$id]);

        $this->abgleich($client, static function (string $method, string $kid) use ($id, $db): void {
            if ($kid === $id && 'POST' === $method) {
                $db->executeStatement("UPDATE marketing_contact SET funnel_status = 'converted', updated_at = NOW() WHERE id = ?", [$id]);
            }
        });
        $this->abgleich($client);

        self::assertSame(WaitlistStatus::CONVERTED->value, $this->brevo[$id]['status'], 'Der nächste Lauf muss den neuen Status nachtragen.');
    }

    /**
     * Neuer Befund (BF-246, vorbestehend in 04, Umfeld von BF-90; Hinweis des code-reviewer) — ein `contactDeleted` sperrt ein Konto,
     * das wieder eingewilligt hat, ohne dessen Einwilligung zu nehmen: Das Profil sagt „abonniert", die Zeile ist gesperrt.
     */
    public function testBf246GeloeschteKarteikarteLaesstKeinAbonniertesKontoGesperrtZurueck(): void
    {
        $this->offen('BF-246');
        $client = $this->client();
        $this->konto($client, 'qa12f-karte@example.org', true, '-1 hour');
        $this->zeile($client, 'qa12f-karte@example.org', MarketingSyncState::SYNCED, '-1 hour', '-2 hours', '-50 minutes');

        $client->getContainer()->get(MarketingContactRegistry::class)->blockByEmail('qa12f-karte@example.org', false);
        $this->em($client)->flush();

        $kontakt = $this->kontakt($client, 'qa12f-karte@example.org');
        $konto = $this->em($client)->getRepository(User::class)->findOneBy(['email' => 'qa12f-karte@example.org']);
        self::assertSame($konto?->hasMarketingConsent(), !$kontakt?->isBlocked(), 'Profil und Auftragsbuch müssen dasselbe sagen.');
    }

    /**
     * Neuer Befund (BF-244, vorbestehend in 04/B04; Hinweis des code-reviewer, hier nachgestellt) — ein Konto, das seine
     * Adresse nie bestätigt hat, wechselt auf eine eigene Adresse und nimmt dabei die Zeile des echten Inhabers mit
     * (Muster BF-155: Nur eine bestätigte Adresse spricht für ihren Inhaber).
     */
    public function testBf244UnbestaetigtesKontoNimmtFremdenKontaktNichtMit(): void
    {
        $client = $this->client();
        $opfer = 'qa12f-opfer@example.org';
        $angreifer = 'qa12f-angreifer@example.org';

        $eintrag = new AppWaitlistEntry();
        $eintrag->setEmail($opfer);
        $eintrag->setPlatform(AppPlatform::IOS);
        $eintrag->setConsentAt(new \DateTimeImmutable('-1 day'));
        $eintrag->setMarketingConsentAt(new \DateTimeImmutable('-1 day'));
        $eintrag->setLocale('de');
        $eintrag->confirm();
        $this->em($client)->persist($eintrag);
        $this->zeile($client, $opfer, MarketingSyncState::SYNCED, '-1 day', null, '-1 day', MarketingOrigin::APP);

        $konto = $this->konto($client, $opfer, false);
        $konto->requestEmailChange($angreifer);
        $this->em($client)->flush();
        $client->request('GET', self::LOCALE.'/verify/email-change/'.$konto->getPendingEmailToken());

        self::assertNull($this->kontakt($client, $angreifer), 'Der Kontakt des Inhabers darf nicht auf die Adresse des fremden Kontos wandern.');
        self::assertNotNull($this->kontakt($client, $opfer), 'Der Inhaber hat auf der App-Warteliste eingewilligt und bleibt Kontakt.');
    }

    /**
     * Neuer Befund (BF-245, Nebenweg von AK-69; Hinweis des code-reviewer, hier nachgestellt) — die Sperre der neuen Adresse
     * wurde erst NACH der Einwilligung des Kontos an Brevo übertragen. Nach dem Wechsel gilt das Abo (Einwilligung jünger
     * als die Abmeldung), die Aufhebung geht aber nicht mit hinaus.
     */
    public function testBf245WechselAufAdresseMitSpaetUebertragenerSperreHebtSieBeiBrevoAuf(): void
    {
        $this->offen('BF-245');
        $client = $this->client();
        $alt = 'qa12f-alt@example.org';
        $neu = 'qa12f-neu@example.org';
        $konto = $this->konto($client, $alt, true, '-30 minutes');
        $this->zeile($client, $alt, MarketingSyncState::SYNCED, '-30 minutes', null, '-29 minutes');
        $id = (string) $this->zeile($client, $neu, MarketingSyncState::SYNCED, '-2 hours', '-40 minutes', '-20 minutes', MarketingOrigin::APP)->getId();
        $this->brevo[$id] = ['email' => $neu, 'blacklisted' => true, 'status' => null];

        $konto->requestEmailChange($neu);
        $this->em($client)->flush();
        $client->request('GET', self::LOCALE.'/verify/email-change/'.$konto->getPendingEmailToken());
        $this->em($client)->clear();
        self::assertTrue($this->em($client)->getRepository(User::class)->findOneBy(['email' => $neu])?->hasMarketingConsent(), 'Voraussetzung: Das Profil sagt „abonniert".');

        $this->abgleich($client);

        self::assertFalse($this->brevo[$id]['blacklisted'], 'Das Profil sagt „abonniert", also muss Brevo zustellen.');
    }
}
