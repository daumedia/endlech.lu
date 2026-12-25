<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Repository\MarketingContactRepository;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * BF-249 über die echten Wege: Brevo meldet den Kontakt als gelöscht, dieselbe Adresse bestätigt eine neue Einwilligung
 * auf der Warteliste und klickt dort auf den Abmeldelink.
 */
final class Bf249WiderrufWartelisteTest extends AbstractWebTestCase
{
    private const string TOKEN = 'bf249-geheimnis';
    private const string ADRESSE = 'bf249-http@example.org';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();
        $_ENV['BREVO_WEBHOOK_TOKEN'] = $_SERVER['BREVO_WEBHOOK_TOKEN'] = self::TOKEN;
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    protected function tearDown(): void
    {
        unset($_ENV['BREVO_WEBHOOK_TOKEN'], $_SERVER['BREVO_WEBHOOK_TOKEN']);
        parent::tearDown();
    }

    public function testAbmeldelinkBeendetDieWerbungTrotzUeberholterEinwilligungAmKonto(): void
    {
        $vorhin = new \DateTimeImmutable('-1 hour');
        $this->em()->persist((new User())->setName('Bf249')->setEmail(self::ADRESSE)->setPassword('unbenutzt')->setRoles([])
            ->setIsVerified(true)->setMarketingConsentAt($vorhin));
        $this->em()->persist((new MarketingContact())->setEmail(self::ADRESSE)->setOrigin(MarketingOrigin::ACCOUNT)->setLocale('de')
            ->setConsentAt($vorhin)->setSyncedAt($vorhin)->setSyncState(MarketingSyncState::SYNCED));
        $this->em()->flush();

        $this->client->request('POST', '/marketing/brevo/webhook', server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.self::TOKEN,
        ], content: json_encode(['event' => 'contactDeleted', 'email' => self::ADRESSE], \JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        self::assertTrue($this->kontakt()->isBlocked(), 'Voraussetzung: Die Meldung hat gesperrt.');

        // Die Sperre liegt sonst in derselben Sekunde wie die neue Einwilligung.
        $this->em()->getConnection()->executeStatement(
            'UPDATE marketing_contact SET revoked_at = revoked_at - INTERVAL 10 MINUTE WHERE email = ?',
            [self::ADRESSE],
        );
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Haus')->setContactName('Kontakt')->setEmail(self::ADRESSE)
            ->setLocality('Esch-Uelzecht')->setMarketingConsentAt(new \DateTimeImmutable());
        $token = $eintrag->generateConfirmationToken();
        $this->em()->clear();
        $this->em()->persist($eintrag);
        $this->em()->flush();

        $this->client->request('GET', self::LOCALE.'/partner/confirmation/'.$token);
        self::assertResponseIsSuccessful();
        self::assertFalse($this->kontakt()->isBlocked(), 'Voraussetzung: Die neue Einwilligung gilt.');

        $this->client->request('GET', self::LOCALE.'/partner/abmelden/'.$token);
        self::assertResponseIsSuccessful();

        self::assertTrue($this->kontakt()->isBlocked(), 'Nach dem Widerruf darf keine Werbung mehr hinausgehen.');
        self::assertSame(MarketingSyncState::BLACKLIST_PENDING, $this->kontakt()->getSyncState());
        self::assertNull($this->em()->getRepository(PartnerWaitlistEntry::class)->findOneBy(['email' => self::ADRESSE]));

        $this->loginAs($this->client, self::ADRESSE);
        $profil = $this->client->request('GET', self::LOCALE.'/profile');
        self::assertCount(1, $profil->selectButton('Newsletter abonnieren'));
    }

    private function em(): EntityManagerInterface
    {
        return $this->client->getContainer()->get(EntityManagerInterface::class);
    }

    private function kontakt(): MarketingContact
    {
        $this->em()->clear();
        $kontakt = $this->client->getContainer()->get(MarketingContactRepository::class)->findOneByEmail(self::ADRESSE);
        self::assertNotNull($kontakt);

        return $kontakt;
    }
}
