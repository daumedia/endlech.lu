<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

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
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BF-254 über die echten Wege: Das Konto bestätigt eine neue Adresse, danach klickt jemand in der Mail an die alte auf den
 * Abmeldelink der Partner-Warteliste. Die ganze Fallmatrix steht in `Bf254AdresswechselMitWartelisteTest`.
 */
final class Bf254AdresswechselWiderrufTest extends AbstractWebTestCase
{
    private const string ALT = 'bf254-alt@example.org';
    private const string NEU = 'bf254-neu@example.org';

    private KernelBrowser $client;
    private string $abmeldetoken;
    private int $zeile;

    /** @var array<int, string> nachgebautes Brevo: ext_id => Adresse, alle offen */
    private array $brevo = [];

    /** @var list<array{string, int}> */
    private array $aufrufe = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->client->disableReboot();
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die eigene Zeile laufen.
        $this->em()->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
    }

    public function testKontoOhneEinwilligungBekommtNachDemWechselKeineWerbung(): void
    {
        $this->adresseWechseln(null);
        self::assertNull($this->kontakt(self::NEU), 'Das Konto hat nie eingewilligt.');

        $this->client->request('GET', self::LOCALE.'/partner/abmelden/'.$this->abmeldetoken);
        self::assertResponseIsSuccessful();
        self::assertSame(MarketingSyncState::REMOVAL_PENDING, $this->kontakt(self::ALT)?->getSyncState());

        $this->abgleich();
        self::assertSame([['DELETE', $this->zeile]], $this->aufrufe);
        self::assertSame([], $this->brevo);
        self::assertNull($this->kontakt(self::ALT));
    }

    public function testEingewilligtesKontoBehaeltNurSeinenEigenenKontakt(): void
    {
        $this->adresseWechseln(new \DateTimeImmutable('-2 days'));
        $this->abgleich();
        self::assertEqualsCanonicalizing([self::ALT, self::NEU], array_values($this->brevo));

        $this->loginAs($this->client, self::NEU);
        self::assertCount(1, $this->client->request('GET', self::LOCALE.'/profile')->selectButton('Newsletter abbestellen'));

        $this->client->request('GET', self::LOCALE.'/partner/abmelden/'.$this->abmeldetoken);
        self::assertResponseIsSuccessful();
        $this->aufrufe = [];
        $this->abgleich();

        self::assertSame([['DELETE', $this->zeile]], $this->aufrufe);
        self::assertSame([self::NEU], array_values($this->brevo), 'Der Widerruf der Warteliste trifft das Abo des Kontos nicht.');
        self::assertFalse($this->kontakt(self::NEU)?->isBlocked());
    }

    private function adresseWechseln(?\DateTimeImmutable $einwilligung): void
    {
        $seit = new \DateTimeImmutable('-1 day');
        $konto = (new User())->setName('Konto')->setEmail(self::ALT)->setPassword('unbenutzt')->setRoles([])->setIsVerified(true)
            ->setMarketingConsentAt($einwilligung);
        $token = $konto->requestEmailChange(self::NEU);
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Haus')->setContactName('Kontakt')->setEmail(self::ALT)
            ->setLocality('Esch-Uelzecht')->setMarketingConsentAt($seit);
        $this->abmeldetoken = $eintrag->generateConfirmationToken();
        $eintrag->confirm();
        $zeile = (new MarketingContact())->setEmail(self::ALT)->setOrigin(MarketingOrigin::PARTNER)->setLocale('de')
            ->setContactName('Kontakt')->setOrganisationName('Haus')->setConsentAt($seit)->setSyncedAt($seit)->setSyncState(MarketingSyncState::SYNCED);
        array_map($this->em()->persist(...), [$konto, $eintrag, $zeile]);
        $this->em()->flush();
        $this->zeile = (int) $zeile->getId();
        $this->brevo = [$this->zeile => self::ALT];

        $this->client->request('GET', self::LOCALE.'/verify/email-change/'.$token);
        self::assertResponseRedirects(self::LOCALE.'/login');
        $this->em()->clear();
        self::assertNotNull($this->em()->getRepository(User::class)->findOneBy(['email' => self::NEU]), 'Voraussetzung: Der Wechsel ist vollzogen.');
    }

    private function abgleich(): void
    {
        $brevo = new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            $rumpf = json_decode((string) ($options['body'] ?? ''), true) ?: [];

            if ('POST' === $method) {
                $this->aufrufe[] = [$method, (int) $rumpf['ext_id']];
                $this->brevo[(int) $rumpf['ext_id']] = $rumpf['email'];

                return new MockResponse('', ['http_code' => 201]);
            }

            self::assertSame(1, preg_match('#/contacts/(\d+)#', $url, $treffer));
            $id = (int) $treffer[1];
            $this->aufrufe[] = [$method, $id];

            if (!isset($this->brevo[$id])) {
                return new MockResponse('', ['http_code' => 404]);
            }
            if ('DELETE' === $method) {
                unset($this->brevo[$id]);
            } else {
                $this->brevo[$id] = $rumpf['attributes']['EMAIL'] ?? $this->brevo[$id];
            }

            return new MockResponse('', ['http_code' => 204]);
        });

        $this->em()->clear();
        (new MarketingSyncService(
            $this->client->getContainer()->get(MarketingContactRepository::class),
            new MarketingPayloadMapper('7'),
            new BrevoContactClient($brevo, new NullLogger(), 'schluessel', '7'),
            $this->em(),
            new NullLogger(),
            200,
            0,
        ))->run();
        $this->em()->clear();
    }

    private function em(): EntityManagerInterface
    {
        return $this->client->getContainer()->get(EntityManagerInterface::class);
    }

    private function kontakt(string $adresse): ?MarketingContact
    {
        $this->em()->clear();

        return $this->client->getContainer()->get(MarketingContactRepository::class)->findOneByEmail($adresse);
    }
}
