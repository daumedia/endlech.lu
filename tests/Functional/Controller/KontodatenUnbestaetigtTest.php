<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\AppWaitlistEntry;
use App\Entity\MarketingContact;
use App\Entity\User;
use App\Enum\AppPlatform;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * 12/OF-08 und 12/OF-09: Ein Konto, das seine Adresse nie bestätigt hat, belegt nicht, dass sie ihm gehört. Beim Löschen
 * bleibt stehen, was unter der Adresse liegt (08/AK-50, 04/AK-14), und der Datenexport zeigt es nicht (08/AK-51).
 */
final class KontodatenUnbestaetigtTest extends AbstractWebTestCase
{
    private const string INHABER = 'of08-inhaber@example.org';
    private const string PASSWORT = 'Sicher-Passwort-2026!';

    /** @return iterable<string, array{bool}> Hat der Inhaber sich vom Newsletter abgemeldet? */
    public static function inhaber(): iterable
    {
        yield 'Inhaber eingewilligt' => [false];
        // Ein Löschauftrag nähme hier die Abmeldung des Inhabers mit.
        yield 'Inhaber abgemeldet' => [true];
    }

    #[DataProvider('inhaber')]
    public function testOf08LoeschenLaesstDieDatenDerAdresseUnveraendert(bool $abgemeldet): void
    {
        $client = $this->client();
        $this->vormerkung($client, $abgemeldet);
        $vorher = $this->bild($client);
        self::assertCount(1, $vorher['app']);
        self::assertCount(1, $vorher['kontakt']);

        $this->loeschen($client, $this->konto($client, bestaetigt: false));

        self::assertSame($vorher, $this->bild($client), 'App-Vormerkung und Marketing-Kontakt des Inhabers bleiben, wie sie waren.');
    }

    /** Gegenprobe: Die bestätigte Adresse gehört dem Konto, dann geht beides mit (08/AK-50, 04/AK-14). */
    public function testOf08BestaetigtesKontoNimmtSeineDatenMit(): void
    {
        $client = $this->client();
        $this->vormerkung($client, false);

        $this->loeschen($client, $this->konto($client, bestaetigt: true));

        $nachher = $this->bild($client);
        self::assertSame([], $nachher['app']);
        self::assertSame([MarketingSyncState::REMOVAL_PENDING->value], array_column($nachher['kontakt'], 'sync_state'));
    }

    public function testOf09ExportSiehtAusWieOhneVormerkung(): void
    {
        $client = $this->client();
        $client->loginUser($this->konto($client, bestaetigt: false));
        $ohne = $this->export($client);

        $this->vormerkung($client, false);
        $mit = $this->export($client);

        self::assertArrayHasKey('appWaitlist', $ohne);
        self::assertSame($ohne, $mit, 'Der Export darf nicht verraten, dass die Adresse vorgemerkt ist.');
    }

    /** Gegenprobe: Mit der Bestätigung erscheint der Eintrag (08/AK-51). */
    public function testOf09BestaetigtesKontoSiehtSeineVormerkung(): void
    {
        $client = $this->client();
        $this->vormerkung($client, false);
        $client->loginUser($this->konto($client, bestaetigt: true));

        self::assertSame('ios', $this->export($client)['appWaitlist']['platform'] ?? null);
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

    private function konto(KernelBrowser $client, bool $bestaetigt): User
    {
        $user = (new User())->setName('Fritz Fremd')->setEmail(self::INHABER)->setRoles([])->setIsVerified($bestaetigt);
        $user->setPassword($client->getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORT));
        $this->em($client)->persist($user);
        $this->em($client)->flush();

        return $user;
    }

    private function vormerkung(KernelBrowser $client, bool $abgemeldet): void
    {
        $seit = new \DateTimeImmutable('-3 days');
        $eintrag = (new AppWaitlistEntry())->setEmail(self::INHABER)->setPlatform(AppPlatform::IOS)->setLocale('de');
        $eintrag->setConsentAt($seit);
        $eintrag->setMarketingConsentAt($abgemeldet ? null : $seit);
        $eintrag->confirm();
        $kontakt = (new MarketingContact())->setEmail(self::INHABER)->setContactName('Inga Inhaber')->setOrigin(MarketingOrigin::APP)
            ->setLocale('de')->setConsentAt($seit)->setSyncState(MarketingSyncState::SYNCED);
        $kontakt->setRevokedAt($abgemeldet ? new \DateTimeImmutable('-1 day') : null);
        $this->em($client)->persist($eintrag);
        $this->em($client)->persist($kontakt);
        $this->em($client)->flush();
    }

    private function loeschen(KernelBrowser $client, User $user): void
    {
        $client->loginUser($user);
        $formular = $this->formByAction($client->request('GET', self::LOCALE.'/profile'), '/profile/loeschen');
        $formular['password'] = self::PASSWORT;
        $client->submit($formular);
        $this->em($client)->clear();

        self::assertResponseRedirects();
        self::assertNull($this->em($client)->getRepository(User::class)->findOneBy(['email' => self::INHABER]), 'Voraussetzung: Das Konto ist gelöscht.');
    }

    /** @return array<string, mixed> der Export ohne den Zeitpunkt seiner Erstellung */
    private function export(KernelBrowser $client): array
    {
        $client->request('GET', self::LOCALE.'/profile/daten');
        self::assertResponseIsSuccessful();
        $daten = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        unset($daten['exportedAt']);

        return $daten;
    }

    /** @return array{app: list<array<string, mixed>>, kontakt: list<array<string, mixed>>} */
    private function bild(KernelBrowser $client): array
    {
        $db = $this->em($client)->getConnection();

        return [
            'app' => $db->fetchAllAssociative('SELECT * FROM app_waitlist_entry WHERE email = ?', [self::INHABER]),
            'kontakt' => $db->fetchAllAssociative('SELECT * FROM marketing_contact WHERE email = ?', [self::INHABER]),
        ];
    }
}
