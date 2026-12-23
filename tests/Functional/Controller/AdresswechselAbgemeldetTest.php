<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\MarketingContact;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Repository\MarketingContactRepository;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * Feature 12, AK-69 (aus OF-07): Ein Konto mit Newsletter wechselt auf eine Adresse, die selbst abgemeldet ist.
 *
 * Der ganze Weg über den Bestätigungslink; geprüft wird, was danach im Profil steht und ob ein Klick genügt.
 */
final class AdresswechselAbgemeldetTest extends AbstractWebTestCase
{
    private const string ALT = 'ak69-alt@example.org';
    private const string NEU = 'ak69-neu@example.org';

    /** @return iterable<string, array{bool, bool}> bestätigtes Konto?, Kontakt unter der alten Adresse? */
    public static function konten(): iterable
    {
        yield 'übertragenes Konto' => [true, true];
        yield 'ohne Zeile im Auftragsbuch' => [true, false];
        yield 'unbestätigtes Konto' => [false, false];
    }

    #[DataProvider('konten')]
    public function testAk69ProfilZeigtNichtAbonniertUndEinKlickAbonniert(bool $bestaetigt, bool $mitKontakt): void
    {
        $client = $this->client();
        $this->wechseln($client, einwilligung: '-3 days', sperre: '-1 day', bestaetigt: $bestaetigt, mitKontakt: $mitKontakt);

        $konto = $this->konto($client);
        self::assertNull($konto->getMarketingConsentAt(), 'Das Konto gilt nach dem Wechsel nicht als abonniert.');
        self::assertTrue($this->kontakt($client, self::NEU)?->isBlocked(), 'Die Abmeldung bleibt bestehen.');
        if ($mitKontakt) {
            self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->kontakt($client, self::ALT)?->getSyncState());
        }

        $client->loginUser($konto);
        $crawler = $client->request('GET', self::LOCALE.'/profile');
        self::assertStringContainsString('Nicht abonniert', $crawler->filter('section[aria-labelledby="newsletter-titel"]')->text());

        if (!$bestaetigt) {
            return;
        }

        $client->submit($this->formByAction($crawler, '/profile/newsletter'));
        self::assertStringContainsString('Abonniert seit', $client->followRedirect()->filter('section[aria-labelledby="newsletter-titel"]')->text());
        $kontakt = $this->kontakt($client, self::NEU);
        self::assertFalse($kontakt?->isBlocked(), 'Ein Klick abonniert die neue Adresse.');
        self::assertSame(MarketingSyncState::PENDING, $kontakt?->getSyncState());
    }

    /** Gegenprobe: Ist die Einwilligung des Kontos die jüngere, bleibt das Abo und gilt an der neuen Adresse. */
    public function testAk69JuengereEinwilligungBleibt(): void
    {
        $client = $this->client();
        $this->wechseln($client, einwilligung: '-1 day', sperre: '-3 days', bestaetigt: true, mitKontakt: true);

        self::assertNotNull($this->konto($client)->getMarketingConsentAt());
        self::assertFalse($this->kontakt($client, self::NEU)?->isBlocked());
    }

    private function client(): KernelBrowser
    {
        $client = static::createClient();
        $client->disableReboot();
        $client->getContainer()->get('limiter.newsletter_toggle')->create(self::NEU)->reset();

        return $client;
    }

    private function wechseln(KernelBrowser $client, string $einwilligung, string $sperre, bool $bestaetigt, bool $mitKontakt): void
    {
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $user = (new User())->setName('Adresswechsel')->setEmail(self::ALT)->setPassword('unbenutzt')->setRoles([])
            ->setIsVerified($bestaetigt)->setMarketingConsentAt(new \DateTimeImmutable($einwilligung));
        $token = $user->requestEmailChange(self::NEU);
        $em->persist($user);

        if ($mitKontakt) {
            $em->persist($this->zeile(self::ALT, $einwilligung));
        }
        $em->persist($this->zeile(self::NEU, '-5 days')->setRevokedAt(new \DateTimeImmutable($sperre)));
        $em->flush();
        $em->clear();

        $client->request('GET', self::LOCALE.'/verify/email-change/'.$token);
        $em->clear();
    }

    private function zeile(string $email, string $einwilligung): MarketingContact
    {
        return (new MarketingContact())->setEmail($email)->setOrigin(MarketingOrigin::ACCOUNT)->setLocale('de')
            ->setConsentAt(new \DateTimeImmutable($einwilligung))
            ->setSyncedAt(new \DateTimeImmutable($einwilligung))
            ->setSyncState(MarketingSyncState::SYNCED);
    }

    private function konto(KernelBrowser $client): User
    {
        $konto = $client->getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->findOneBy(['email' => self::NEU]);
        self::assertNotNull($konto, 'Der Adresswechsel ist nicht wirksam geworden.');

        return $konto;
    }

    private function kontakt(KernelBrowser $client, string $email): ?MarketingContact
    {
        $client->getContainer()->get(EntityManagerInterface::class)->clear();

        return $client->getContainer()->get(MarketingContactRepository::class)->findOneByEmail($email);
    }
}
