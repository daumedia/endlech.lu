<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Enum\WaitlistStatus;
use App\Marketing\BrevoContactClient;
use App\Marketing\ContactWriteResult;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use App\Tests\AbstractWebTestCase;
use App\Waitlist\WaitlistConfirmationService;
use DAMA\DoctrineTestBundle\Doctrine\DBAL\StaticDriver;
use Doctrine\DBAL\DriverManager;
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
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * QA Feature 12 — siebter Durchlauf (sechste Nachprüfung, 2026-12-24) nach dem siebten Auftrag.
 *
 * Regressionsprüfungen zu BF-246 und Reproduktionen der in diesem Durchlauf gefundenen Befunde. Letztere überspringen sich,
 * solange der Befund offen ist; scharf mit `QA12_REPRO=1`. Wer behebt, entfernt den Aufruf `$this->offen(…)`.
 */
final class Qa12Nachpruefung6Test extends AbstractWebTestCase
{
    private const string EIGENE = 'qa12g-eigene@example.org';
    private const string FREMDE = 'qa12g-fremde@example.org';

    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die eigene Zeile laufen.
        $this->em->getConnection()->executeStatement('DELETE FROM marketing_contact WHERE id > 0');
    }

    /**
     * BF-246, Kehrseite: Nach einem abgewiesenen Profilformular trägt die Entity kurz die EINGEGEBENE Adresse. Läse die
     * Anzeige die, verriete sie, dass jemand anderes sich abgemeldet hat — und zeigte den falschen eigenen Stand.
     */
    #[DataProvider('eingaben')]
    public function testBf246AbgewiesenesFormularFragtNichtNachDerEingegebenenAdresse(string $adresse, string $name): void
    {
        $this->konto(self::EIGENE, true, '-1 day');
        $this->zeile(self::EIGENE, MarketingSyncState::SYNCED, '-1 day');
        $this->zeile(self::FREMDE, MarketingSyncState::SYNCED, '-2 days', '-1 hour');
        $this->loginAs($this->client, self::EIGENE);

        $form = $this->formWithField($this->client->request('GET', self::LOCALE.'/profile'), 'profile[email]');
        $form['profile[email]'] = $adresse;
        $form['profile[name]'] = $name;
        $seite = $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('unsubscribe', $this->angebot($seite));
    }

    /** @return iterable<string, array{string, string}> */
    public static function eingaben(): iterable
    {
        yield 'fremde gesperrte Adresse, Name leer' => [self::FREMDE, ''];
        yield 'keine Adresse' => ['keine-adresse', 'Qa'];
        yield 'Adresse leer' => ['', 'Qa'];
    }

    /** BF-155 im Profil: Ein unbestätigtes Konto erfährt nichts über die Sperre einer womöglich fremden Adresse. */
    public function testBf155UnbestaetigtesKontoSiehtDieFremdeSperreNicht(): void
    {
        $this->konto(self::FREMDE, false, '-3 days');
        $this->loginAs($this->client, self::FREMDE);
        $ohne = $this->abschnitt($this->client->request('GET', self::LOCALE.'/profile'));

        $this->zeile(self::FREMDE, MarketingSyncState::SYNCED, '-2 days', '-1 hour');
        $mit = $this->abschnitt($this->client->request('GET', self::LOCALE.'/profile'));

        self::assertStringContainsString('Abonniert seit', $ohne);
        self::assertSame($ohne, $mit);
    }

    /**
     * BF-252 (behoben 2026-12-25) — die Lage, die der Abschlussbericht nur gelesen hat. Konto mit Häkchen registriert, unbestätigt;
     * unter derselben Adresse steht ein Kontakt, den jemand direkt in Brevo gelöscht hat (gesperrt, überholt). Der
     * Eintrag auf der Warteliste wird widerrufen (Löschauftrag), und bevor der nächste Lauf ihn ausführt, bestätigt der
     * Mensch sein Konto. `record()` lehnt wegen der Sperre ab, der Lauf löscht die Zeile samt Sperre — danach steht im
     * Profil dauerhaft „Abonniert seit …", und bei Brevo gibt es keinen Kontakt und keinen Auftrag (AK-34). Seit der
     * Behebung stellt der Widerruf hier einen Sperr- statt eines Löschauftrags.
     */
    public function testBestaetigungNebenOffenemLoeschauftragHinterlaesstKeinLeeresAbo(): void
    {
        $konto = $this->konto(self::EIGENE, false, '-3 hours');
        $token = $konto->generateVerificationToken();
        $this->em->flush();
        $eintrag = $this->eintrag('-4 hours');
        $this->zeile(self::EIGENE, MarketingSyncState::SYNCED, '-4 hours', '-2 hours');

        static::getContainer()->get(WaitlistConfirmationService::class)->revoke($eintrag);
        self::assertSame('blacklist_pending', $this->lesen()['sync_state'] ?? null, 'Die Zeile bleibt, sonst ginge die Sperre mit ihr.');

        $this->client->request('GET', self::LOCALE.'/verify/'.$token);
        self::assertResponseRedirects(self::LOCALE.'/login');
        $this->lauf();
        $this->lauf();

        $this->loginAs($this->client, self::EIGENE);
        $abonniert = 'unsubscribe' === $this->angebot($this->client->request('GET', self::LOCALE.'/profile'));
        $zeile = $this->lesen();
        self::assertFalse($abonniert, 'Die Einwilligung ist überholt, die Bestätigung der Adresse belebt sie nicht (AK-12).');
        self::assertSame($abonniert, false !== $zeile && null === $zeile['revoked_at'], 'Profil und Auftragsbuch müssen dasselbe sagen.');
    }

    /**
     * BF-253 (behoben 2026-12-24) — die zweite Lage aus dem Abschlussbericht. Die Verwaltung setzt den Status („kontaktiert"), während
     * der Bestätigungsklick läuft: `confirm()` hat noch `pending` gelesen und schreibt `confirmed` darüber.
     */
    public function testBestaetigungsklickUeberschreibtKeinenGleichzeitigenStatus(): void
    {
        $eintrag = $this->eintrag('-1 hour', bestaetigt: false);
        $token = $eintrag->generateConfirmationToken();
        $this->em->flush();
        $id = $eintrag->getId();
        $db = $this->em->getConnection();
        $this->em->clear();

        $lauscher = new class(static fn () => $db->executeStatement("UPDATE partner_waitlist_entry SET status = 'contacted', confirmed_at = NOW() WHERE id = ?", [$id])) {
            private bool $scharf = true;

            public function __construct(private readonly \Closure $nebenher)
            {
            }

            public function postLoad(PostLoadEventArgs $args): void
            {
                if ($this->scharf && $args->getObject() instanceof PartnerWaitlistEntry) {
                    $this->scharf = false;
                    ($this->nebenher)();
                }
            }
        };
        $this->em->getEventManager()->addEventListener(Events::postLoad, $lauscher);
        try {
            $this->client->request('GET', self::LOCALE.'/partner/confirmation/'.$token);
        } finally {
            $this->em->getEventManager()->removeEventListener(Events::postLoad, $lauscher);
        }

        self::assertResponseIsSuccessful();
        self::assertNotNull($db->fetchOne('SELECT self_confirmed_at FROM partner_waitlist_entry WHERE id = ?', [$id]));
        self::assertSame('contacted', $db->fetchOne('SELECT status FROM partner_waitlist_entry WHERE id = ?', [$id]));
        self::assertSame('contacted', $this->lesen()['funnel_status'] ?? null);
    }

    /**
     * BF-251 (behoben 2026-12-24) — die Lücke, die BF-250 offen ließ: Der Eintrag hat eine gültige Einwilligung, aber noch KEINE
     * Zeile im Auftragsbuch (nie übertragener Bestand, oder die Zeile ist mit einem Adresswechsel des Kontos umgezogen). Der
     * Widerruf findet keine Zeile und stellt deshalb keinen Löschauftrag; bevor er den Eintrag löscht, speichert die
     * Verwaltung den Status und legt die Zeile an. Zurück bleibt `pending` ohne Quelle — der nächste Lauf trägt jemanden
     * in den Newsletter ein, der gerade widerrufen hat. Mit echten Prozessen: `qa/12/nachpruefung6/a23-…`.
     */
    public function testWiderrufOhneZeileNebenStatuswechselHinterlaesstKeinenKontakt(): void
    {
        // ⚠ Zwei echte Verbindungen (seit der Behebung, 2026-12-24): Die Reparatur ist eine Sperre, und in der gemeinsamen
        // Verbindung von DAMA hält sie niemanden auf. Ohne Reparatur bleibt der Lauf auch so rot. Vorher die Transaktion
        // des Prüflaufs leeren — das DELETE aus `setUp()` sperrte sonst das ganze Auftragsbuch.
        StaticDriver::rollBack();
        StaticDriver::beginTransaction();
        $mensch = $this->eigeneVerbindung();
        $verwaltung = $this->eigeneVerbindung();
        $db = $mensch->getConnection();

        try {
            $eintrag = $this->neuerEintrag('-1 day');
            $mensch->persist($eintrag);
            $mensch->flush();
            $id = $eintrag->getId();
            $mensch->clear();

            // Die Verwaltung: eigener EntityManager, echter Code.
            $ergebnis = null;
            $statuswechsel = function () use ($verwaltung, $id, &$ergebnis): void {
                $eintrag = $verwaltung->find(PartnerWaitlistEntry::class, $id);
                $kontakte = $this->kontakte($verwaltung);
                $registry = new MarketingContactRegistry($kontakte, $verwaltung);
                $ergebnis = (new FreshContactWriter($verwaltung, $kontakte))->write($eintrag, static function () use ($eintrag, $registry): void {
                    $eintrag->setStatus(WaitlistStatus::CONTACTED);
                    $registry->recordWaitlistEntry($eintrag);
                });
            };

            // Der Widerruf: gleich nachdem er im Auftragsbuch nachgeschlagen hat, läuft der Statuswechsel.
            $kontakte = $this->kontakte($mensch, $statuswechsel);
            $dienst = new WaitlistConfirmationService(
                $mensch,
                self::createStub(MailerInterface::class),
                self::createStub(TranslatorInterface::class),
                self::createStub(UrlGeneratorInterface::class),
                'team@qa.lu',
                new MarketingContactRegistry($kontakte, $mensch),
                new FreshContactWriter($mensch, $kontakte),
            );
            self::assertSame(WaitlistConfirmationService::RESULT_REVOKED, $dienst->revoke($mensch->find(PartnerWaitlistEntry::class, $id)));
            self::assertInstanceOf(ContactWriteResult::class, $ergebnis, 'Voraussetzung: Der Statuswechsel lief dazwischen.');
            self::assertFalse($db->fetchOne('SELECT id FROM partner_waitlist_entry WHERE id = ?', [$id]), 'Voraussetzung: Der Eintrag ist weg.');

            $zustand = $db->fetchOne('SELECT sync_state FROM marketing_contact WHERE email = ?', [self::EIGENE]);
            self::assertTrue(false === $zustand || 'removal_pending' === $zustand, 'Nach dem Widerruf darf niemand mehr zur Eintragung anstehen.');
        } finally {
            foreach (['marketing_contact', 'partner_waitlist_entry'] as $tabelle) {
                $db->executeStatement("DELETE FROM $tabelle WHERE email = ?", [self::EIGENE]);
            }
            $verwaltung->getConnection()->close();
            $db->close();
        }
    }

    /** @param (\Closure(): void)|null $nachDemNachschlagen läuft einmal, nachdem `findOneByEmail()` gelesen hat */
    private function kontakte(EntityManagerInterface $em, ?\Closure $nachDemNachschlagen = null): MarketingContactRepository
    {
        $doctrine = self::createStub(ManagerRegistry::class);
        $doctrine->method('getManagerForClass')->willReturn($em);
        $kontakte = new class($doctrine) extends MarketingContactRepository {
            public ?\Closure $danach = null;

            public function findOneByEmail(string $email): ?MarketingContact
            {
                $gefunden = parent::findOneByEmail($email);
                [$danach, $this->danach] = [$this->danach, null];
                null === $danach || $danach();

                return $gefunden;
            }
        };
        $kontakte->danach = $nachDemNachschlagen;

        return $kontakte;
    }

    /** An DAMA vorbei: ohne die Konfiguration des Containers. Was darüber geschrieben wird, bleibt stehen. */
    private function eigeneVerbindung(): EntityManagerInterface
    {
        $konfiguration = clone $this->em->getConfiguration();
        $konfiguration->setRepositoryFactory(new class implements RepositoryFactory {
            public function getRepository(EntityManagerInterface $entityManager, string $entityName): EntityRepository
            {
                return new EntityRepository($entityManager, $entityManager->getClassMetadata($entityName));
            }
        });

        return new EntityManager(DriverManager::getConnection($this->em->getConnection()->getParams()), $konfiguration, $this->em->getEventManager());
    }

    // --- Hilfen ---------------------------------------------------------------------------------------------------

    private function abschnitt(Crawler $seite): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $seite->filter('section[aria-labelledby="newsletter-titel"]')->text()));
    }

    private function angebot(Crawler $seite): ?string
    {
        return $seite->filter('form[action$="/profile/newsletter"] input[name="action"]')->attr('value');
    }

    private function konto(string $email, bool $bestaetigt, string $einwilligung): User
    {
        $konto = (new User())->setName('Qa Siebte')->setEmail($email)->setPassword('unbenutzt')->setRoles([])
            ->setIsVerified($bestaetigt)->setMarketingConsentAt(new \DateTimeImmutable($einwilligung));
        $this->em->persist($konto);
        $this->em->flush();

        return $konto;
    }

    private function eintrag(string $einwilligung, bool $bestaetigt = true): PartnerWaitlistEntry
    {
        $eintrag = $this->neuerEintrag($einwilligung, $bestaetigt);
        $this->em->persist($eintrag);
        $this->em->flush();

        return $eintrag;
    }

    private function neuerEintrag(string $einwilligung, bool $bestaetigt = true): PartnerWaitlistEntry
    {
        $seit = new \DateTimeImmutable($einwilligung);
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Qa')->setContactName('Qa')->setLocality('Esch')
            ->setEmail(self::EIGENE)->setLocale('de')->setConsentAt($seit)->setMarketingConsentAt($seit);
        if ($bestaetigt) {
            $eintrag->confirm();
        }

        return $eintrag;
    }

    private function zeile(string $email, MarketingSyncState $zustand, string $einwilligung, ?string $sperre = null): void
    {
        $this->em->persist((new MarketingContact())->setEmail($email)->setOrigin(MarketingOrigin::ACCOUNT)->setLocale('de')
            ->setConsentAt(new \DateTimeImmutable($einwilligung))
            ->setRevokedAt(null === $sperre ? null : new \DateTimeImmutable($sperre))
            ->setSyncState($zustand)->setSyncedAt(new \DateTimeImmutable($sperre ?? $einwilligung)));
        $this->em->flush();
    }

    /** @return array<string, mixed>|false */
    private function lesen(): array|false
    {
        return $this->em->getConnection()->fetchAssociative('SELECT * FROM marketing_contact WHERE email = ?', [self::EIGENE]);
    }

    private function lauf(): void
    {
        $this->em->clear();
        (new MarketingSyncService(
            static::getContainer()->get(MarketingContactRepository::class),
            new MarketingPayloadMapper('7'),
            new BrevoContactClient(new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 204])), new NullLogger(), 'qa12-key', '7'),
            $this->em,
            new NullLogger(),
            200,
            0,
        ))->run();
    }
}
