<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Account\NewsletterSubscription;
use App\Entity\AppWaitlistEntry;
use App\Entity\MarketingContact;
use App\Entity\OrganisationWaitlistEntry;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\AppPlatform;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Enum\OrganisationType;
use App\Enum\WaitlistStatus;
use App\Marketing\BrevoContactClient;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use App\Tests\AbstractWebTestCase;
use App\Waitlist\WaitlistConfirmationService;
use App\Waitlist\WaitlistEntryInterface;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Repository\RepositoryFactory;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * BF-250 und das Restfenster von BF-243 — während die Verwaltung einen Statuswechsel speichert, widerruft jemand, bestellt
 * ab, oder ein Lauf überträgt. Der Statuswechsel stellt als einziger Weg einen Auftrag, ohne dass der betroffene Mensch
 * gehandelt hat: Er darf dessen Auftrag nie überschreiben und selbst nicht verloren gehen.
 *
 * Die zweite Anfrage läuft mit eigenem EntityManager durch den echten Code — in dem Augenblick, in dem die Verwaltung den
 * Eintrag bzw. die Zeile des Auftragsbuchs geladen hat. Alles liegt in einer Verbindung (DAMA); echte Wartezeiten an
 * Sperren sind hier nicht prüfbar.
 */
final class Bf250StatuswechselNebenherTest extends AbstractWebTestCase
{
    private const string ADRESSE = 'bf250@qa.lu';

    private KernelBrowser $client;
    private EntityManagerInterface $em;

    /** @var list<array{string, array<string, mixed>}> */
    private array $aufrufe = [];

    private int $eingetreten = 0;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die Versuchsanordnung laufen.
        $this->em->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
        $this->loginAs($this->client, 'admin@endlech.lu');
    }

    /** @return iterable<string, array{string, class-string, string}> Warteliste, wann, Zustand der Zeile vorher */
    public static function widerrufe(): iterable
    {
        foreach (['partner', 'organisation', 'app'] as $liste) {
            foreach (['Eintrag' => null, 'Zeile' => MarketingContact::class] as $wann => $klasse) {
                foreach (['synced', 'pending', 'failed'] as $zustand) {
                    yield "$liste, $wann geladen, $zustand" => [$liste, $klasse ?? self::klasse($liste), $zustand];
                }
            }
        }
    }

    /** @param class-string $wann */
    #[DataProvider('widerrufe')]
    public function testWiderrufUeberlebtDenStatuswechsel(string $liste, string $wann, string $zustand): void
    {
        [$id, $kontakt] = $this->aufbauen($liste, $zustand);

        $this->statuswechsel($liste, $id, $wann, fn () => $this->widerrufen($liste));

        self::assertSame('removal_pending', $this->lesen($kontakt)['sync_state']);

        $this->lauf();
        self::assertSame(['DELETE'], array_column($this->aufrufe, 0), 'Gelöscht, nicht neu eingetragen.');
        self::assertSame(0, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM marketing_contact'));
        self::assertSame(404, $this->client->getResponse()->getStatusCode(), 'Der Eintrag ist weg — wie bei jedem späteren Aufruf.');
    }

    /** @return iterable<string, array{class-string, bool}> */
    public static function abmeldungen(): iterable
    {
        yield 'im Profil, Eintrag geladen' => [PartnerWaitlistEntry::class, true];
        yield 'im Profil, Zeile geladen' => [MarketingContact::class, true];
        yield 'von Brevo gemeldet, Eintrag geladen' => [PartnerWaitlistEntry::class, false];
        yield 'von Brevo gemeldet, Zeile geladen' => [MarketingContact::class, false];
    }

    /** @param class-string $wann */
    #[DataProvider('abmeldungen')]
    public function testAbmeldungUeberlebtDenStatuswechsel(string $wann, bool $imProfil): void
    {
        [$id, $kontakt] = $this->aufbauen('partner', 'synced');

        $this->statuswechsel('partner', $id, $wann, fn () => $imProfil ? $this->abbestellen() : $this->meldung());

        self::assertResponseRedirects('/de/admin/warteliste/partner/'.$id);
        self::assertSame('converted', $this->statusVon('partner', $id), 'Der Eintrag besteht weiter, der Vertriebsstatus gilt.');
        self::assertSame($imProfil ? 'blacklist_pending' : 'synced', $this->lesen($kontakt)['sync_state']);
        self::assertNotNull($this->lesen($kontakt)['revoked_at']);

        $this->lauf();
        self::assertSame($imProfil ? [['PUT', ['emailBlacklisted' => true]]] : [], $this->aufrufe);
    }

    /** Restfenster von BF-243: Die Verwaltung liest `pending`, der Lauf schreibt `synced`, dann speichert sie. */
    #[DataProvider('offeneZustaende')]
    public function testStatuswechselGehtNichtVerlorenWennDerLaufDazwischenkommt(string $zustand): void
    {
        [$id, $kontakt] = $this->aufbauen('partner', $zustand);

        $this->statuswechsel('partner', $id, MarketingContact::class, fn () => $this->lauf());

        self::assertCount(1, $this->aufrufe, 'Voraussetzung: Der Lauf hat den alten Stand übertragen.');
        self::assertSame(['pending', 'converted'], [$this->lesen($kontakt)['sync_state'], $this->lesen($kontakt)['funnel_status']]);

        $this->lauf();
        self::assertSame('converted', $this->aufrufe[1][1]['attributes']['FUNNEL_STATUS'] ?? null);
        self::assertSame('synced', $this->lesen($kontakt)['sync_state']);
        $this->lauf();
        self::assertCount(2, $this->aufrufe, 'Danach ist Ruhe.');
    }

    /** @return iterable<string, array{string}> */
    public static function offeneZustaende(): iterable
    {
        yield 'pending' => ['pending'];
        yield 'failed' => ['failed'];
    }

    // --- Anfragen -------------------------------------------------------------------------------------------------

    /**
     * @param class-string $wann nach dem Laden dieser Entity läuft `$nebenher`, einmal
     */
    private function statuswechsel(string $liste, int $id, string $wann, callable $nebenher): void
    {
        $pfad = '/admin/warteliste/'.$liste.'/'.$id;
        $form = $this->formByAction($this->client->request('GET', self::LOCALE.$pfad), $pfad.'/status');
        $form['status'] = WaitlistStatus::CONVERTED->value;
        $this->em->clear();

        $lauscher = new class($wann, function () use ($nebenher): void {
            ++$this->eingetreten;
            $nebenher();
        }) {
            private bool $scharf = true;

            public function __construct(private readonly string $wann, private readonly \Closure $nebenher)
            {
            }

            public function postLoad(PostLoadEventArgs $args): void
            {
                if ($this->scharf && $args->getObject() instanceof $this->wann) {
                    $this->scharf = false;
                    ($this->nebenher)();
                }
            }
        };
        $this->em->getEventManager()->addEventListener(Events::postLoad, $lauscher);
        try {
            $this->client->submit($form);
        } finally {
            $this->em->getEventManager()->removeEventListener(Events::postLoad, $lauscher);
        }
        self::assertSame(1, $this->eingetreten, 'Voraussetzung: Die zweite Anfrage lief dazwischen.');
    }

    private function widerrufen(string $liste): void
    {
        $em = $this->neueAnfrage();
        $dienst = new WaitlistConfirmationService(
            $em,
            self::createStub(MailerInterface::class),
            self::createStub(TranslatorInterface::class),
            self::createStub(UrlGeneratorInterface::class),
            'team@qa.lu',
            $this->registry($em),
            new FreshContactWriter($em, $this->contacts($em)),
        );
        $eintrag = $em->getRepository(self::klasse($liste))->findOneBy(['email' => self::ADRESSE]);
        self::assertInstanceOf(WaitlistEntryInterface::class, $eintrag);
        // Das Konto unter derselben Adresse hat hier nicht eingewilligt — der Widerruf muss löschen.
        $em->getConnection()->update('`user`', ['marketing_consent_at' => null], ['email' => self::ADRESSE]);
        self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $dienst->revoke($eintrag));
    }

    private function abbestellen(): void
    {
        $em = $this->neueAnfrage();
        $konto = $em->getRepository(User::class)->findOneBy(['email' => self::ADRESSE]);
        self::assertTrue((new NewsletterSubscription($this->registry($em), new FreshContactWriter($em, $this->contacts($em))))->unsubscribe($konto));
    }

    /** Wie `BrevoWebhookController` nach `unsubscribed`. */
    private function meldung(): void
    {
        $em = $this->neueAnfrage();
        $this->registry($em)->blockByEmail(self::ADRESSE);
        $em->flush();
    }

    private function lauf(): void
    {
        $em = $this->neueAnfrage();
        $handler = function (string $method, string $url, array $options): MockResponse {
            $this->aufrufe[] = [$method, json_decode((string) ($options['body'] ?? ''), true) ?: []];

            return new MockResponse('', ['http_code' => 204]);
        };

        (new MarketingSyncService(
            $this->contacts($em),
            new MarketingPayloadMapper('7'),
            new BrevoContactClient(new MockHttpClient($handler), new NullLogger(), 'test-key', '7'),
            $em,
            new NullLogger(),
            200,
            0,
        ))->run();
    }

    // --- Aufbau ---------------------------------------------------------------------------------------------------

    /** @return array{int, int} Nummer des Eintrags und der Zeile im Auftragsbuch */
    private function aufbauen(string $liste, string $zustand): array
    {
        $seit = new \DateTimeImmutable('-1 day');
        $konto = (new User())->setName('Bf250')->setEmail(self::ADRESSE)->setPassword('unbenutzt')->setRoles([])
            ->setIsVerified(true)->setMarketingConsentAt($seit);
        $eintrag = match ($liste) {
            'partner' => (new PartnerWaitlistEntry())->setRestaurantName('Bf250')->setContactName('Bf250')->setLocality('Esch'),
            'organisation' => (new OrganisationWaitlistEntry())->setType(OrganisationType::COMPANY)->setOrganisationName('Bf250')->setContactName('Bf250'),
            'app' => (new AppWaitlistEntry())->setPlatform(AppPlatform::IOS),
        };
        $eintrag->setEmail(self::ADRESSE)->setLocale('de')->setConsentAt($seit)->setMarketingConsentAt($seit);
        $eintrag->confirm();
        $kontakt = (new MarketingContact())->setEmail(self::ADRESSE)->setOrigin(MarketingOrigin::PARTNER)->setLocale('de')
            ->setFunnelStatus(WaitlistStatus::CONFIRMED)->setConsentAt($seit)->setSyncState(MarketingSyncState::from($zustand));
        foreach ([$konto, $eintrag, $kontakt] as $objekt) {
            $this->em->persist($objekt);
        }
        $this->em->flush();

        return [(int) $eintrag->getId(), (int) $kontakt->getId()];
    }

    /** @return class-string<WaitlistEntryInterface> */
    private static function klasse(string $liste): string
    {
        return match ($liste) {
            'partner' => PartnerWaitlistEntry::class,
            'organisation' => OrganisationWaitlistEntry::class,
            'app' => AppWaitlistEntry::class,
        };
    }

    /** @return array<string, mixed>|false */
    private function lesen(int $id): array|false
    {
        return $this->em->getConnection()->fetchAssociative('SELECT * FROM marketing_contact WHERE id = ?', [$id]);
    }

    private function statusVon(string $liste, int $id): string|false
    {
        return $this->em->getConnection()->fetchOne('SELECT status FROM '.$liste.'_waitlist_entry WHERE id = ?', [$id]);
    }

    /** Eine eigene Anfrage: eigener EntityManager. Zur eigenen Repository-Fabrik siehe `AuftragsbuchInvarianteTest`. */
    private function neueAnfrage(): EntityManagerInterface
    {
        $konfiguration = clone $this->em->getConfiguration();
        $konfiguration->setRepositoryFactory(new class implements RepositoryFactory {
            public function getRepository(EntityManagerInterface $entityManager, string $entityName): EntityRepository
            {
                return new EntityRepository($entityManager, $entityManager->getClassMetadata($entityName));
            }
        });

        return new EntityManager($this->em->getConnection(), $konfiguration, $this->em->getEventManager());
    }

    private function contacts(EntityManagerInterface $em): MarketingContactRepository
    {
        $registry = self::createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($em);

        return new MarketingContactRepository($registry);
    }

    private function registry(EntityManagerInterface $em): MarketingContactRegistry
    {
        return new MarketingContactRegistry($this->contacts($em), $em);
    }
}
