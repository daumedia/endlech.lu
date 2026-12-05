<?php

namespace App\Tests\Functional\Controller;

use App\Entity\Restaurant;
use App\Repository\RestaurantRepository;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DomCrawler\Crawler;

final class RestaurantControllerTest extends AbstractWebTestCase
{
    public function testIndexLoads(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE.'/restaurants');

        self::assertResponseIsSuccessful();
    }

    public function testIndexWithSortAndFilters(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE.'/restaurants?sort=name&verified=1&vegan=1&city=Lux');

        self::assertResponseIsSuccessful();
    }

    /**
     * Growth-Loop H-2026-W49-01: Am Telefon steht das Filterpanel zugeklappt vor den Ergebnissen.
     *
     * Vorher begann die erste Karte bei 390 px Breite 1458 px tief, und nach dem Filtern sah der erste
     * Bildschirm aus wie vorher. ⚠ `peer-open:` wirkt nur auf nachfolgende Geschwister — rutscht das
     * `<details>` hinter das Panel oder in ein eigenes Element, ist der Filter am Telefon nicht erreichbar.
     */
    public function testFilterpanelIstAmTelefonZugeklapptUndDirektHinterSeinemSchalter(): void
    {
        $client = static::createClient();

        // ⚠ Auch mit gesetzten Filtern zugeklappt: Offen läge das Panel wieder vor den Ergebnissen.
        foreach (['/restaurants' => 0, '/restaurants?wheelchair=1&toilet=1' => 2] as $pfad => $gesetzt) {
            $seite = $client->request('GET', self::LOCALE.$pfad);
            self::assertResponseIsSuccessful();

            $schalter = $seite->filter('aside > details.peer');
            self::assertCount(1, $schalter, $pfad);
            self::assertNull($schalter->attr('open'), $pfad);
            self::assertStringContainsString('lg:hidden', (string) $schalter->attr('class'));
            self::assertSame(
                'Filter'.(0 < $gesetzt ? ' ('.$gesetzt.')' : ''),
                trim($schalter->filter('summary')->text()),
            );

            $panel = $schalter->nextAll()->first();
            self::assertSame(
                ['hidden', 'peer-open:block', 'lg:block'],
                \array_slice(explode(' ', (string) $panel->attr('class')), 0, 3),
                $pfad,
            );
            self::assertCount(1, $panel->filter('form[data-controller="usage-event"]'), $pfad);
            self::assertCount(1, $seite->filter('form[data-usage-event-name-value="filter_angewandt"]'), $pfad);
        }
    }

    /**
     * H-2026-W49-01: Im zugeklappten Panel wäre „Zurücksetzen“ am Telefon verborgen — es steht deshalb auch
     * über den Ergebnissen, auch wenn kein Lokal passt.
     */
    public function testZuruecksetzenStehtAmTelefonUeberDenErgebnissen(): void
    {
        $client = static::createClient();

        foreach (['/restaurants?wheelchair=1', '/restaurants?city=Nirgendwo'] as $pfad) {
            $link = $client->request('GET', self::LOCALE.$pfad.'&sort=name')->filter('main main a.lg\\:hidden');

            self::assertCount(1, $link, $pfad);
            self::assertSame(self::LOCALE.'/restaurants?sort=name', $link->attr('href'));
        }

        self::assertCount(0, $client->request('GET', self::LOCALE.'/restaurants')->filter('main main a.lg\\:hidden'));
    }

    /**
     * Regression: Der ?lang_…-Filter nutzt JSON_CONTAINS. Ohne die registrierte
     * DQL-Funktion (App\Doctrine\JsonContainsFunction) warf diese Route einen 500er.
     */
    public function testLanguageFilterDoesNotError(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE.'/restaurants?lang_de=1&lang_fr=1');

        self::assertResponseIsSuccessful();
    }

    /** W-2026-W49-02: Der Ort kommt ungeprüft aus der Adresse — ungültiges UTF-8 darf kein 500 ergeben. */
    public function testCityFilterSurvivesInvalidUtf8(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE.'/restaurants?city=%FF');

        self::assertLessThan(500, $client->getResponse()->getStatusCode());
    }

    public function testInvalidSortFallsBackGracefully(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE.'/restaurants?sort=unsinn&page=0');

        self::assertResponseIsSuccessful();
    }

    public function testSortByNameRendersCardsAlphabetically(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', self::LOCALE.'/restaurants?sort=name');

        self::assertResponseIsSuccessful();

        $rendered = $this->cardNames($crawler);
        self::assertNotEmpty($rendered);

        $sorted = $rendered;
        usort($sorted, 'strcasecmp');

        self::assertSame($sorted, $rendered);
    }

    public function testSortByRatingRendersRepositoryOrder(): void
    {
        $client = static::createClient();

        // Erwartete Reihenfolge der 6 sichtbaren Karten direkt aus dem Repository,
        // damit der Test die Controller→Template-Kette prüft, ohne Fixture-Werte zu fixieren.
        $expected = array_map(
            static fn (Restaurant $r) => $r->getName(),
            iterator_to_array(
                $client->getContainer()->get(RestaurantRepository::class)->findPaginated('rating', 1, 6),
            ),
        );

        $crawler = $client->request('GET', self::LOCALE.'/restaurants?sort=rating');

        self::assertResponseIsSuccessful();
        self::assertSame($expected, $this->cardNames($crawler));
    }

    public function testSortByNewestShowsFreshlyCreatedFirst(): void
    {
        $client = static::createClient();

        $fresh = (new Restaurant())->setName('Brandneu Funktional '.uniqid())->setCity('Luxembourg');
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($fresh);
        $em->flush();

        $crawler = $client->request('GET', self::LOCALE.'/restaurants?sort=newest');

        self::assertResponseIsSuccessful();
        self::assertSame($fresh->getName(), $this->cardNames($crawler)[0] ?? null);
    }

    /**
     * Namen der gerenderten Restaurant-Karten in Anzeige-Reihenfolge.
     *
     * @return list<string>
     */
    private function cardNames(Crawler $crawler): array
    {
        return $crawler->filter('article h3')->each(static fn (Crawler $node) => trim($node->text()));
    }

    public function testShowLoads(): void
    {
        $client = static::createClient();
        $id = $client->getContainer()->get(RestaurantRepository::class)->findOneBy([])->getId();

        $client->request('GET', self::LOCALE.'/restaurants/'.$id);

        self::assertResponseIsSuccessful();
    }

    /**
     * Growth H-2026-W46-01: Titel und Kurzbeschreibung fürs Suchergebnis. Genannt wird nur, was vorhanden
     * ist — `false` heißt im Bestand auch „nicht erfasst", ein „nein" im Suchergebnis wäre erfunden.
     */
    public function testShowKurzbeschreibungNenntNurVorhandeneMerkmale(): void
    {
        $client = static::createClient();
        $restaurant = (new Restaurant())
            ->setName('Kurzbeschreibung Mit '.uniqid())
            ->setCity('1, Rue de la Gare, 3555 Dudelange')
            ->setIsWheelchairAccessible(true)
            ->setHasDisabledParking(true);
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($restaurant);
        $em->flush();

        $crawler = $client->request('GET', self::LOCALE.'/restaurants/'.$restaurant->getId());

        self::assertResponseIsSuccessful();
        self::assertSame($restaurant->getName().': Barrierefreiheit – Endlech.lu', $crawler->filter('title')->text());

        $beschreibung = $crawler->filter('meta[name="description"]');
        self::assertCount(1, $beschreibung);
        self::assertSame(
            $restaurant->getName().' – Barrierefreiheit: Rollstuhlgerecht, Behindertenparkplatz. Alle Angaben auf Endlech.lu. 1, Rue de la Gare, 3555 Dudelange.',
            $beschreibung->attr('content'),
        );
    }

    public function testShowKurzbeschreibungOhneMerkmaleBehauptetNichts(): void
    {
        $client = static::createClient();
        $restaurant = (new Restaurant())->setName('Kurzbeschreibung Ohne '.uniqid())->setCity('Esch-sur-Alzette');
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($restaurant);
        $em->flush();

        $crawler = $client->request('GET', '/fr/restaurants/'.$restaurant->getId());

        self::assertResponseIsSuccessful();
        self::assertSame(
            $restaurant->getName().' – accessibilité et contact sur Endlech.lu. Esch-sur-Alzette.',
            $crawler->filter('meta[name="description"]')->attr('content'),
        );
    }

    /**
     * Seit 2026-12 führt Endlech.lu keine Öffnungszeiten mehr (Betreiberentscheidung): kein
     * „Geöffnet“/„Geschlossen“ auf Detailseite, Karte und Startseite, kein Abschnitt
     * „Öffnungszeiten“, kein Filter „Nur geöffnete Lokale“.
     */
    public function testNirgendsMehrOeffnungszeitenOderOffenStatus(): void
    {
        $client = static::createClient();
        $restaurant = $client->getContainer()->get(RestaurantRepository::class)->findOneBy(['name' => 'Pizzeria Bella Vista']);

        foreach ([
            '/restaurants/'.$restaurant->getId(),
            '/restaurants',
            '/',
        ] as $pfad) {
            $seite = $client->request('GET', self::LOCALE.$pfad);
            self::assertResponseIsSuccessful($pfad);
            self::assertSame([], self::offenStatus($seite), $pfad);
            self::assertStringNotContainsString('Öffnungszeiten', $seite->text(), $pfad);
            self::assertStringNotContainsString('Öffnet', $seite->text(), $pfad);
        }

        $liste = $client->request('GET', self::LOCALE.'/restaurants');
        self::assertCount(0, $liste->filter('input[name="open"]'), 'Filter „Nur geöffnete Lokale“ steht noch in der Suche.');
    }

    /**
     * Ein alter Link oder Lesezeichen mit `?open=1` filtert nichts mehr aus — vorher fiel jedes
     * Lokal ohne passende Zeiten heraus, also künftig alle.
     */
    public function testParameterOpenWirdUebergangen(): void
    {
        $client = static::createClient();
        $ort = 'Ohnezeiten'.uniqid();
        $restaurant = (new Restaurant())->setName('Ohne Zeiten '.uniqid())->setCity($ort);
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($restaurant);
        $em->flush();

        $liste = $client->request('GET', self::LOCALE.'/restaurants?open=1&city='.$ort);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString($restaurant->getName(), $liste->text());
        self::assertSame([], self::offenStatus($liste));
    }

    /**
     * @return list<string>
     */
    private static function offenStatus(Crawler $seite): array
    {
        return array_values(array_filter(
            $seite->filter('span')->each(static fn (Crawler $s) => trim($s->text())),
            static fn (string $text) => \in_array($text, ['Geöffnet', 'Geschlossen'], true),
        ));
    }

    public function testShowUnknownReturns404(): void
    {
        $client = static::createClient();
        $client->request('GET', self::LOCALE.'/restaurants/99999999');

        self::assertResponseStatusCodeSame(404);
    }
}
