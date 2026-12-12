<?php

namespace App\Tests\Functional\Controller;

use App\Entity\OrganisationWaitlistEntry;
use App\Enum\OrganisationType;
use App\Enum\SponsorshipTerm;
use App\Enum\WaitlistStatus;
use App\Repository\OrganisationWaitlistEntryRepository;
use App\Tests\AbstractWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final class OrganisationControllerTest extends AbstractWebTestCase
{
    /** @return array<string, string|bool> */
    private static function base(string $type): array
    {
        return [
            'organisation_waitlist[type]' => $type,
            'organisation_waitlist[organisationName]' => 'Testorganisation',
            'organisation_waitlist[contactName]' => 'Alex Muster',
            'organisation_waitlist[email]' => 'alex@example.lu',
            'organisation_waitlist[consent]' => true,
        ];
    }

    public function testLandingPageRendersAllSections(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('h1')->count(), 'Die Seite muss genau eine h1 haben.');

        // Die ausführlichen Inhalte liegen auf den Unterseiten; die Übersicht
        // führt hin und trägt das Formular.
        self::assertGreaterThan(0, $crawler->filter('#anfrage')->count());

        // Der Typ-Selektor muss eine echte Radiogruppe sein, keine klickbaren Divs.
        self::assertSame(2, $crawler->filter('input[type="radio"][name="organisation_waitlist[type]"]')->count());

        // Ohne JavaScript müssen alle typspezifischen Blöcke vorhanden sein.
        self::assertSame(2, $crawler->filter('[data-organisation-type-target="block"]')->count());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function typePages(): array
    {
        return [
            'Gemeinden' => ['gemeinden', 'commune'],
            'Unternehmen' => ['unternehmen', 'company'],
        ];
    }

    #[DataProvider('typePages')]
    public function testTypePageRendersWithPreselectedType(string $slug, string $expectedType): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen/' . $slug);

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('h1')->count(), 'Jede Unterseite braucht genau eine h1.');

        // Der Typ ist vorgewählt, damit das Formular direkt passt.
        self::assertNotNull(
            $crawler->filter('input[value="' . $expectedType . '"]')->attr('checked'),
            "Typ {$expectedType} muss auf /{$slug} vorgewählt sein.",
        );

        // Das Formular ist auf jeder Unterseite erreichbar.
        self::assertGreaterThan(0, $crawler->filter('#anfrage')->count());
    }

    public function testUnknownTypeSlugReturns404(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE . '/organisationen/gibtesnicht');

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * Die frühere Vereinsseite (Beirat, entfallen 2026-10-14) ist verlinkt und
     * indexiert. Sie leitet dauerhaft auf die gemeinsame Seite für Unternehmen und
     * Vereine, in jeder Sprache — nicht auf eine 404.
     */
    public function testVereineLeitetDauerhaftAufUnternehmenWeiter(): void
    {
        $client = static::createClient();

        foreach (['de', 'en', 'fr', 'lb', 'pt'] as $sprache) {
            $client->request('GET', '/'.$sprache.'/organisationen/vereine');

            self::assertResponseStatusCodeSame(301);
            self::assertResponseRedirects('/'.$sprache.'/organisationen/unternehmen');
        }
    }

    /**
     * Seit 2026-10-14 schließt die Sponsoring-Regel nur noch aus, wer selbst bewertet
     * wird. Umbaufirmen sowie Hersteller und Lieferanten dürfen sponsern — eine
     * öffentliche Regel, die sie weiter ausschlösse, hielte Sponsoren ab, die wir wollen.
     */
    public function testSponsoringSchliesstNurBewerteteBetriebeAus(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE.'/organisationen/unternehmen');

        self::assertResponseIsSuccessful();
        $regel = $crawler->filter('li')->reduce(static fn ($li) => str_contains($li->text(), '✕'));
        self::assertCount(1, $regel, 'Genau ein Ausschluss.');
        self::assertStringContainsString('selbst auf Endlech.lu bewertet', $regel->text());

        $html = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString('Umbauten für Barrierefreiheit', $html);
        self::assertStringNotContainsString('Lieferanten von Produkten', $html);
    }

    /**
     * Der Beirat ist gestrichen — keine Organisationsseite darf ihn noch anbieten,
     * in keiner Sprache. Geprüft wird das Wort selbst, weil es in Texten an
     * Stellen steckte, die kein Schlüsselname verrät (Integritätsblock, Hero).
     */
    public function testKeineSeiteBietetNochEinenBeiratAn(): void
    {
        $client = static::createClient();
        $woerter = ['Beirat', 'Beirot', 'advisory board', 'comité consultatif', 'conselho consultivo'];

        foreach (['de', 'en', 'fr', 'lb', 'pt'] as $sprache) {
            foreach (['', '/gemeinden', '/unternehmen'] as $seite) {
                $client->request('GET', '/'.$sprache.'/organisationen'.$seite);
                self::assertResponseIsSuccessful();
                $html = (string) $client->getResponse()->getContent();

                foreach ($woerter as $wort) {
                    self::assertStringNotContainsStringIgnoringCase($wort, $html, "/{$sprache}/organisationen{$seite} nennt noch „{$wort}“.");
                }
            }
        }
    }

    /**
     * BF-151 · Übersicht und beide Zielgruppenseiten schicken in jeder Sprache an die POST-Route.
     *
     * Geprüft wird das gerenderte `action`, nicht das Absenden: Der Absende-Weg von den Zielgruppenseiten steht in
     * `Qa11ZielgruppenFormularTest`. Dieser Lauf deckt die übrigen Sprachen ab — jede Sprachfassung muss an ihre
     * eigene Sprachroute schicken. Eine sprachfreie Route gibt es nicht: `POST /organisationen` antwortet mit 404,
     * ein Ziel auf die eigene Adresse der Zielgruppenseite mit 405 (BF-151; beides gemessen 2026-12-11). Das Präfix
     * bestimmt außerdem die Sprache des Eintrags (`setLocale($request->getLocale())`), nach der sich die Mails richten.
     *
     * *Berichtigt 2026-12-11 (BF-153):* Hier stand, ein Ziel ohne Präfix ende „in einer Weiterleitung, die den POST
     * verliert“ — eine solche Weiterleitung gibt es nicht.
     */
    public function testBf151JedeSeiteSchicktAnDieAbsenderoute(): void
    {
        $client = static::createClient();

        foreach (['de', 'en', 'fr', 'lb', 'pt'] as $sprache) {
            foreach (['', '/gemeinden', '/unternehmen'] as $seite) {
                $crawler = $client->request('GET', '/'.$sprache.'/organisationen'.$seite);
                self::assertResponseIsSuccessful();

                $formular = $crawler->filter('form[name="organisation_waitlist"]');
                self::assertCount(1, $formular, "/{$sprache}/organisationen{$seite}");
                self::assertSame('/'.$sprache.'/organisationen', $formular->attr('action'), "/{$sprache}/organisationen{$seite}");
                self::assertSame('post', strtolower((string) $formular->attr('method')));
            }
        }
    }

    public function testOverviewLinksToAllTypePages(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen');

        foreach (['gemeinden', 'unternehmen'] as $slug) {
            self::assertGreaterThan(
                0,
                $crawler->filter('a[href="' . self::LOCALE . '/organisationen/' . $slug . '"]')->count(),
                "Die Übersicht muss auf /{$slug} verlinken.",
            );
        }

        // Keine Karte und kein Menüeintrag führt mehr über die Weiterleitung.
        self::assertSame(0, $crawler->filter('a[href="' . self::LOCALE . '/organisationen/vereine"]')->count());
    }

    public function testTypeCanBePreselectedViaQuery(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen?type=company');

        self::assertResponseIsSuccessful();
        self::assertNotNull(
            $crawler->filter('input[value="company"]')->attr('checked'),
            'Der Typ aus ?type= muss vorausgewählt sein.',
        );
    }

    public function testCommuneSubmissionStoresTypeSpecificFields(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen');

        $values = self::base('commune') + [
            'organisation_waitlist[communeName]' => 'Strassen',
            'organisation_waitlist[estimatedVenues]' => '42',
            'organisation_waitlist[timeframe]' => 'next_budget_year',
        ];

        $client->submit($this->formWithField($crawler, 'organisation_waitlist[email]', $values));

        self::assertResponseRedirects(self::LOCALE . '/organisationen');

        $entry = $this->latest($client);
        self::assertSame(OrganisationType::COMMUNE, $entry?->getType());
        self::assertSame('Strassen', $entry->getCommuneName());
        self::assertSame(42, $entry->getEstimatedVenues());
        self::assertSame(WaitlistStatus::PENDING, $entry->getStatus());
        self::assertSame([], $entry->getSponsorshipInterests(), 'Eine Gemeinde darf keine Sponsoring-Interessen haben.');
        self::assertEmailCount(1);
    }

    /** Feature 15 · AK-37: Seit dem Paket fragt das Formular nur noch die Laufzeit. */
    public function testAk37CompanySubmissionStoresSponsorshipTerm(): void
    {
        $client = static::createClient();
        $this->rawSubmit($client, self::base('company'), [
            'sponsorshipTerm' => 'monthly',
        ]);

        self::assertResponseRedirects(self::LOCALE . '/organisationen');

        $entry = $this->latest($client);
        self::assertSame(OrganisationType::COMPANY, $entry?->getType());
        self::assertSame(SponsorshipTerm::MONTHLY, $entry->getSponsorshipTerm());
        self::assertSame(['monthly'], $entry->getSponsorshipInterests());
        self::assertNull($entry->getEstimatedVenues(), 'Ein Unternehmen darf keine Lokal-Zahl haben.');
    }

    /** Feature 15 · AK-37: Die Frage darf leer bleiben — dann geht es um Zusammenarbeit ohne Geld. */
    public function testAk37OhneLaufzeitIstErlaubt(): void
    {
        $client = static::createClient();
        $this->rawSubmit($client, self::base('company'), [
            'collaborationInterests' => ['joint_communication'],
        ]);

        self::assertResponseRedirects(self::LOCALE . '/organisationen');
        self::assertNull($this->latest($client)?->getSponsorshipTerm());
        self::assertSame([], $this->latest($client)->getSponsorshipInterests());
    }

    /**
     * Feature 15 · AK-38: Ein altes Format, als Laufzeit untergeschoben, wird abgewiesen —
     * kein Eintrag, keine Mail.
     */
    public function testAk38AltesFormatAlsLaufzeitWirdAbgelehnt(): void
    {
        $client = static::createClient();
        $this->rawSubmit($client, self::base('company'), [
            'sponsorshipTerm' => 'inclusion_boxes',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->latest($client));
        self::assertEmailCount(0);
    }

    /** Feature 15 · AK-38: Das alte Feld gibt es nicht mehr; wer es mitschickt, bekommt 422. */
    public function testAk38AltesFeldWirdAbgelehnt(): void
    {
        $client = static::createClient();
        $this->rawSubmit($client, self::base('company'), [
            'sponsorshipInterests' => ['inclusion_boxes'],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->latest($client));
        self::assertEmailCount(0);
    }

    /** Feature 15 · AK-37: höchstens eine Laufzeit — zwei Werte auf einmal sind keine Antwort. */
    public function testAk37ZweiLaufzeitenWerdenAbgelehnt(): void
    {
        $client = static::createClient();
        $this->rawSubmit($client, self::base('company'), [
            'sponsorshipTerm' => ['monthly', 'yearly'],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->latest($client));
    }

    /**
     * Unternehmen und Vereine teilen sich seit 2026-10-14 einen Typ: Sponsoring und
     * Zusammenarbeit ohne Geld stehen im selben Eintrag.
     */
    public function testCompanySubmissionStoresBothInterestLists(): void
    {
        $client = static::createClient();
        $this->rawSubmit($client, self::base('company'), [
            'sponsorshipTerm' => 'yearly',
            'collaborationInterests' => ['data_access', 'referrals'],
        ]);

        self::assertResponseRedirects(self::LOCALE . '/organisationen');

        $entry = $this->latest($client);
        self::assertSame(OrganisationType::COMPANY, $entry?->getType());
        self::assertSame(SponsorshipTerm::YEARLY, $entry->getSponsorshipTerm());
        self::assertSame(['data_access', 'referrals'], $entry->getCollaborationInterests());
    }

    /** Der Beirat ist gestrichen: „Sitz im Beirat" ist keine zulässige Auswahl mehr. */
    public function testBeiratIstKeineAuswahlMehr(): void
    {
        $client = static::createClient();
        $this->rawSubmit($client, self::base('company'), [
            'collaborationInterests' => ['advisory_board'],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->latest($client));
    }

    /** Der frühere Typ `association` existiert nicht mehr und erzeugt keinen Eintrag. */
    public function testFruehererVereinstypWirdAbgelehnt(): void
    {
        $client = static::createClient();
        // Über `$extra`, weil der Crawler einen Radiowert ablehnt, den das Formular nicht anbietet.
        $this->rawSubmit($client, self::base('company'), ['type' => 'association']);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->latest($client));
    }

    /**
     * Kern der bedingten Validierung: Ein manipulierter Request, der einer
     * Gemeinde Sponsoring-Interessen unterschiebt, wird abgelehnt – nicht still
     * ignoriert. PRE_SUBMIT baut das Feld für diesen Typ gar nicht auf, Symfony
     * behandelt es damit als unerlaubtes Zusatzfeld.
     */
    public function testCrossTypeFieldsAreRejected(): void
    {
        $client = static::createClient();
        $this->rawSubmit($client, self::base('commune'), [
            'sponsorshipTerm' => 'monthly',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->latest($client), 'Ein typfremdes Feld darf keinen Eintrag erzeugen.');
    }

    /**
     * Die Gegenprobe: Dasselbe Feld ist für den passenden Typ zulässig.
     */
    public function testOwnTypeFieldsAreAccepted(): void
    {
        $client = static::createClient();
        $this->rawSubmit($client, self::base('commune'), ['estimatedVenues' => '7']);

        self::assertResponseRedirects(self::LOCALE . '/organisationen');
        self::assertSame(7, $this->latest($client)?->getEstimatedVenues());
    }

    public function testMissingTypeIsRejected(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen');

        $values = self::base('commune');
        unset($values['organisation_waitlist[type]']);

        $client->submit($this->formWithField($crawler, 'organisation_waitlist[email]', $values));

        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->latest($client));
    }

    public function testInvalidSubmissionFocusesFirstError(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen');

        $values = self::base('commune');
        $values['organisation_waitlist[organisationName]'] = '';

        $crawler = $client->submit($this->formWithField($crawler, 'organisation_waitlist[email]', $values));

        self::assertResponseStatusCodeSame(422);
        self::assertSame(1, $crawler->filter('#organisation_waitlist_organisationName[autofocus]')->count());
        self::assertSame('true', $crawler->filter('#organisation_waitlist_organisationName')->attr('aria-invalid'));
    }

    public function testHoneypotIsSilentlyDiscarded(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen');

        $values = self::base('commune') + ['organisation_waitlist[companyWebsite]' => 'https://spam.example'];
        $client->submit($this->formWithField($crawler, 'organisation_waitlist[email]', $values));

        self::assertResponseRedirects(self::LOCALE . '/organisationen');
        self::assertNull($this->latest($client));
        self::assertEmailCount(0);
    }

    public function testTurboRequestReturnsStream(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen');

        $client->submit(
            $this->formWithField($crawler, 'organisation_waitlist[email]', self::base('commune')),
            [],
            ['HTTP_ACCEPT' => 'text/vnd.turbo-stream.html, text/html'],
        );

        self::assertResponseIsSuccessful();
        self::assertStringContainsString(
            '<turbo-stream action="replace" target="organisation-waitlist-form">',
            (string) $client->getResponse()->getContent(),
        );
    }

    public function testConfirmationActivatesEntryAndNotifiesTeam(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE . '/organisationen');
        $client->submit($this->formWithField($crawler, 'organisation_waitlist[email]', self::base('company')));

        $token = (string) $this->latest($client)?->getConfirmationToken();
        $client->request('GET', self::LOCALE . '/organisationen/confirmation/' . $token);

        self::assertResponseIsSuccessful();
        self::assertSame(WaitlistStatus::CONFIRMED, $this->latest($client)?->getStatus());
        // Nur die interne Meldung – der Client bootet je Request neu.
        self::assertEmailCount(1);
    }

    public function testUnknownTokenReturns404(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE . '/organisationen/confirmation/' . str_repeat('b', 64));

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * Sendet das Formular als Roh-POST. Nötig für die Mehrfachauswahl-Felder
     * (DomCrawler bildet `name[]`-Checkboxen als Array einzelner Felder ab) und
     * um typfremde Felder gezielt unterzuschieben.
     *
     * Der Referer ist Pflicht: Die stateless CSRF-Prüfung akzeptiert den
     * Request nur bei gleicher Herkunft; submit() setzt ihn sonst automatisch.
     *
     * @param array<string, mixed> $values
     * @param array<string, mixed> $extra
     */
    private function rawSubmit(KernelBrowser $client, array $values, array $extra = []): void
    {
        $crawler = $client->request('GET', self::LOCALE . '/organisationen');
        $raw = $this->formWithField($crawler, 'organisation_waitlist[email]', $values)->getPhpValues();

        foreach ($extra as $key => $value) {
            $raw['organisation_waitlist'][$key] = $value;
        }

        $client->request(
            'POST',
            self::LOCALE . '/organisationen',
            $raw,
            [],
            ['HTTP_REFERER' => 'http://localhost' . self::LOCALE . '/organisationen'],
        );
    }

    private function latest(KernelBrowser $client): ?OrganisationWaitlistEntry
    {
        return $client->getContainer()->get(OrganisationWaitlistEntryRepository::class)
            ->findOneBy([], ['id' => 'DESC']);
    }

    /**
     * AK-13: Der zielgruppenspezifische Text steht nur auf der Unterseite; die
     * Übersicht zeigt Teaser. Gemeinsam ist beiden nur der Integritätsblock, und
     * der steht dort mit Absicht.
     */
    public function testAk13ZielgruppentextStehtNurAufDerUnterseite(): void
    {
        $client = static::createClient();

        $client->request('GET', self::LOCALE.'/organisationen/gemeinden');
        $unterseite = $client->getResponse()->getContent();

        $client->request('GET', self::LOCALE.'/organisationen');
        $uebersicht = $client->getResponse()->getContent();

        // Ein Satz aus dem Gemeinden-Abschnitt, der die Übersicht nicht erreichen darf.
        self::assertStringContainsString('Was die Erhebung umfasst', $unterseite);
        self::assertStringNotContainsString('Was die Erhebung umfasst', $uebersicht);

        // Der Integritätsblock dagegen steht auf beiden.
        self::assertStringContainsString('Niemand kann die Bewertung', $unterseite);
        self::assertStringContainsString('Niemand kann die Bewertung', $uebersicht);
    }

    /**
     * AK-04: Das Routen-Requirement fängt unbekannte Slugs ab.
     */
    public function testAk04UnbekannterSlugErgibt404(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE.'/organisationen/erfunden');

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * AK-05 / AK-19: Ohne JavaScript sind alle Feldgruppen im Markup —
     * `PRE_SET_DATA` baut sie alle auf. Wer das auf den aktuellen Typ einschränkt,
     * macht die Seite ohne JavaScript unbenutzbar.
     */
    public function testAk05AlleFeldgruppenStehenImMarkup(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE.'/organisationen/gemeinden');
        $html = $client->getResponse()->getContent();

        foreach (['communeName', 'estimatedVenues', 'timeframe', 'sponsorshipTerm', 'collaborationInterests'] as $feld) {
            self::assertStringContainsString('organisation_waitlist['.$feld.']', $html, "Feld {$feld} fehlt im Markup.");
        }
    }

    /**
     * AK-14 / BF-129 · Bei erschöpftem Kontingent zeigt die Organisationsseite ihre
     * **eigene** Meldung, nicht die der Partnerseite.
     *
     * ⚠ Der Schaden war klein und der Grund, ihn trotzdem zu beheben, liegt in der
     * Zukunft: Der hinterlegte Text war in allen vier Sprachen neutral, ein Besucher
     * las also nichts Falsches. Irreführend war der **Schlüsselname** — und der ist
     * die Stelle, an der jemand den Text später anpasst. Wer ihn für die Partnerseite
     * umschreibt, hätte stillschweigend auch diese Seite mitgeändert.
     *
     * ⚠ Erschöpft wird in einem Zug (Limit 10000 im Test-Env), und der Zähler wird
     * **vor** den Zusicherungen zurückgesetzt: Er liegt im Cache-Pool und übersteht
     * den DAMA-Rollback (BF-136, dieselbe Falle).
     */
    public function testBf129EigeneMeldungBeiErschoepftemKontingent(): void
    {
        $client = static::createClient();

        $factory = $client->getContainer()->get('limiter.organisation_waitlist');
        self::assertInstanceOf(RateLimiterFactoryInterface::class, $factory);

        $kontingent = $factory->create('127.0.0.1');
        $kontingent->reset();
        $kontingent->consume(10_000);

        $crawler = $client->request('GET', self::LOCALE.'/organisationen');
        $client->submit($this->formWithField($crawler, 'organisation_waitlist[email]', [
            'organisation_waitlist[type]' => 'company',
            'organisation_waitlist[organisationName]' => 'Verein BF129',
            'organisation_waitlist[contactName]' => 'Alex Muster',
            'organisation_waitlist[email]' => 'bf129_'.uniqid().'@verein-test.lu',
            'organisation_waitlist[consent]' => true,
        ]));

        $status = $client->getResponse()->getStatusCode();
        $html = (string) $client->getResponse()->getContent();

        $uebersetzer = $client->getContainer()->get('translator');
        $eigene = $uebersetzer->trans('flash.organisation_rate_limited', [], null, 'de');
        $fremde = $uebersetzer->trans('flash.partner_rate_limited', [], null, 'de');

        $kontingent->reset();

        self::assertSame(Response::HTTP_TOO_MANY_REQUESTS, $status, 'Vorbedingung: Der Deckel muss greifen.');
        self::assertStringContainsString($eigene, $html, 'BF-129: Die Seite braucht ihre eigene Meldung.');
        self::assertStringNotContainsString(
            $fremde,
            $html,
            'BF-129: Die Meldung der Partnerseite darf hier nicht erscheinen — daran hing der Befund.',
        );
    }
}
