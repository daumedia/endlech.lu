<?php

namespace App\Tests\Integration\Repository;

use App\Entity\Cuisine;
use App\Entity\OpeningHour;
use App\Entity\Restaurant;
use App\Entity\User;
use App\Enum\Language;
use App\Repository\RestaurantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Integrationstests gegen echtes MySQL (findPaginated nutzt JSON_CONTAINS).
 * DAMADoctrineTestBundle rollt jeden Test in einer Transaktion zurück.
 */
final class RestaurantRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private RestaurantRepository $repo;

    protected function setUp(): void
    {
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->repo = $container->get(RestaurantRepository::class);
    }

    private function newRestaurant(string $name, string $city = 'Luxembourg'): Restaurant
    {
        return (new Restaurant())->setName($name)->setCity($city);
    }

    private function persist(object ...$entities): void
    {
        foreach ($entities as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
    }

    /** @return int[] */
    private function ids(Paginator $paginator): array
    {
        return array_map(static fn (Restaurant $r) => $r->getId(), iterator_to_array($paginator));
    }

    public function testDefaultReturnsAllFixturesAsPaginator(): void
    {
        $paginator = $this->repo->findPaginated();

        self::assertInstanceOf(Paginator::class, $paginator);
        self::assertGreaterThanOrEqual(11, \count($paginator));
    }

    public function testVerifiedFilter(): void
    {
        $paginator = $this->repo->findPaginated('rating', 1, 100, ['verified' => 1]);

        $items = iterator_to_array($paginator);
        self::assertNotEmpty($items);
        foreach ($items as $restaurant) {
            self::assertTrue($restaurant->isVerified());
        }
        self::assertSame($this->repo->countVerified(), \count($paginator));
    }

    public function testSortByNameIsAscending(): void
    {
        $this->persist($this->newRestaurant('ZZZ Sortprobe'), $this->newRestaurant('AAA Sortprobe'));

        $names = array_map(
            static fn (Restaurant $r) => $r->getName(),
            iterator_to_array($this->repo->findPaginated('name', 1, 200)),
        );

        self::assertLessThan(
            array_search('ZZZ Sortprobe', $names, true),
            array_search('AAA Sortprobe', $names, true),
        );
    }

    public function testSortByNewestPutsFreshlyCreatedFirst(): void
    {
        $fresh = $this->newRestaurant('Brandneu '.uniqid());
        $this->persist($fresh);

        $items = iterator_to_array($this->repo->findPaginated('newest', 1, 1));

        self::assertSame($fresh->getId(), $items[0]->getId());
    }

    public function testSortByRatingIsDescending(): void
    {
        // Eindeutige Marker-Ratings ober-/unterhalb aller Fixtures (9.8 … 7.4),
        // damit die relative Reihenfolge deterministisch ist.
        $top = $this->newRestaurant('Top Rating Probe')->setRating(9.99);
        $low = $this->newRestaurant('Low Rating Probe')->setRating(0.5);
        $this->persist($top, $low);

        $items = iterator_to_array($this->repo->findPaginated('rating', 1, 200));
        $ids = array_map(static fn (Restaurant $r) => $r->getId(), $items);

        self::assertLessThan(
            array_search($low->getId(), $ids, true),
            array_search($top->getId(), $ids, true),
        );

        // Gesamte Liste ist monoton fallend (NULL-Ratings ignorieren – sie landen am Ende).
        $previous = null;
        foreach ($items as $restaurant) {
            $rating = $restaurant->getRating();
            if ($rating === null) {
                continue;
            }
            if ($previous !== null) {
                self::assertLessThanOrEqual($previous, $rating);
            }
            $previous = $rating;
        }
    }

    public function testPaginationLimitsAndPagesDoNotOverlap(): void
    {
        $page1 = $this->repo->findPaginated('name', 1, 5);
        $page2 = $this->repo->findPaginated('name', 2, 5);

        self::assertLessThanOrEqual(5, iterator_count($page1->getIterator()));
        self::assertSame([], array_intersect($this->ids($page1), $this->ids($page2)));
    }

    public function testCityFilterUsesLikeSearch(): void
    {
        $mine = $this->newRestaurant('Stadt Probe', 'Wormeldange-Haut');
        $this->persist($mine);

        $paginator = $this->repo->findPaginated('rating', 1, 100, ['city' => 'Wormeldange']);

        self::assertContains($mine->getId(), $this->ids($paginator));
        foreach (iterator_to_array($paginator) as $restaurant) {
            self::assertStringContainsStringIgnoringCase('Wormeldange', $restaurant->getCity());
        }
    }

    /** W-2026-W49-02 · „Luxemburg“, „Lëtzebuerg“ und „Esch sur Alzette“ fanden nichts, im Bestand steht Französisch. */
    public function testCityFilterFindsOtherSpellingsOfTheSamePlace(): void
    {
        $stadt = $this->newRestaurant('Stadt Probe', '45 Avenue John F. Kennedy, 1855 Luxembourg');
        $esch = $this->newRestaurant('Esch Probe', '4361 Esch-sur-Alzette');
        $sanem = $this->newRestaurant('Sanem Probe', 'Sanem');
        $this->persist($stadt, $esch, $sanem);

        $treffer = fn (string $ort): array => $this->ids($this->repo->findPaginated('rating', 1, 500, ['city' => $ort]));

        foreach (['Luxemburg', 'Lëtzebuerg', 'luxembourg'] as $ort) {
            self::assertContains($stadt->getId(), $treffer($ort), $ort);
            self::assertNotContains($esch->getId(), $treffer($ort), $ort);
        }
        foreach (['Esch sur Alzette', 'Esch/Alzette', 'Esch-Uelzecht', 'Esch'] as $ort) {
            self::assertContains($esch->getId(), $treffer($ort), $ort);
            self::assertNotContains($stadt->getId(), $treffer($ort), $ort);
        }

        // ⚠ Nicht über die Gemeinde verbreitern: „Belval“ zeigt in der Statistik auf Sanem.
        self::assertNotContains($sanem->getId(), $treffer('Belval'));
        self::assertNotContains($stadt->getId(), $treffer('Kirchberg'));
        // BF-59 bleibt: Platzhalter sind keine.
        self::assertSame([], $treffer('%'));
    }

    /** W-2026-W49-02 · Das ODER der beiden Ortsvergleiche darf die übrigen Filter nicht aushebeln. */
    public function testCitySpellingStaysCombinedWithOtherFilters(): void
    {
        $ohne = $this->newRestaurant('Ohne Stufenfrei', '1855 Luxembourg');
        $this->persist($ohne);

        $ids = $this->ids($this->repo->findPaginated('rating', 1, 500, ['city' => 'Luxemburg', 'wheelchair' => true]));
        self::assertNotContains($ohne->getId(), $ids);
    }

    public function testCuisineFilterJoinsManyToMany(): void
    {
        $marker = uniqid();
        $cuisine = (new Cuisine())->setName('Testküche '.$marker)->setSlug('testkueche-'.$marker);

        $withCuisine = $this->newRestaurant('Mit Küche');
        $withCuisine->addCuisine($cuisine);
        $without = $this->newRestaurant('Ohne Küche');

        $this->persist($cuisine, $withCuisine, $without);

        $ids = $this->ids($this->repo->findPaginated('rating', 1, 100, ['cuisine' => [$cuisine->getId()]]));

        self::assertContains($withCuisine->getId(), $ids);
        self::assertNotContains($without->getId(), $ids);
    }

    public function testLanguageFilterUsesJsonContains(): void
    {
        $mine = $this->newRestaurant('Sprach Probe')->setSpokenLanguages([Language::PT]);
        $this->persist($mine);

        $paginator = $this->repo->findPaginated('rating', 1, 200, ['lang' => ['pt']]);

        self::assertContains($mine->getId(), $this->ids($paginator));
        foreach (iterator_to_array($paginator) as $restaurant) {
            $codes = array_map(static fn (Language $l) => $l->value, $restaurant->getSpokenLanguages());
            self::assertContains('pt', $codes);
        }
    }

    public function testBooleanAccessibilityFilter(): void
    {
        $yes = $this->newRestaurant('Rollstuhl Ja')->setIsWheelchairAccessible(true);
        $no = $this->newRestaurant('Rollstuhl Nein')->setIsWheelchairAccessible(false);
        $this->persist($yes, $no);

        $ids = $this->ids($this->repo->findPaginated('rating', 1, 200, ['wheelchair' => 1]));

        self::assertContains($yes->getId(), $ids);
        self::assertNotContains($no->getId(), $ids);
    }

    public function testOpenFilterIncludesOpenAndExcludesClosed(): void
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Luxembourg'));
        $today = (int) $now->format('N');

        // Slot 00:00–23:59:59 deckt fast jeden Zeitpunkt von "heute" ab (deterministisch,
        // unabhängig von der Uhrzeit des Testlaufs; die SQL-Nachtschicht-Logik selbst
        // wird in OpeningHoursServiceTest gesondert geprüft).
        $open = $this->newRestaurant('Immer Offen');
        $open->addOpeningHour(
            (new OpeningHour())->setDayOfWeek($today)
                ->setOpenTime(new \DateTime('00:00:00'))
                ->setCloseTime(new \DateTime('23:59:59'))
        );
        $closed = $this->newRestaurant('Ohne Zeiten'); // keine Slots => geschlossen

        $this->persist($open, $closed);

        $ids = $this->ids($this->repo->findPaginated('rating', 1, 200, ['open' => 1]));

        self::assertContains($open->getId(), $ids);
        self::assertNotContains($closed->getId(), $ids);
    }

    public function testCombinedFiltersAreAndedTogether(): void
    {
        $match = $this->newRestaurant('Alles erfüllt')
            ->setIsVerified(true)
            ->setIsWheelchairAccessible(true)
            ->setIsVegan(true);
        $partial = $this->newRestaurant('Nur verifiziert')->setIsVerified(true);
        $this->persist($match, $partial);

        $filters = ['verified' => 1, 'wheelchair' => 1, 'vegan' => 1];
        $items = iterator_to_array($this->repo->findPaginated('rating', 1, 200, $filters));
        $ids = array_map(static fn (Restaurant $r) => $r->getId(), $items);

        self::assertContains($match->getId(), $ids);
        self::assertNotContains($partial->getId(), $ids);
        foreach ($items as $restaurant) {
            self::assertTrue($restaurant->isVerified());
            self::assertTrue($restaurant->isWheelchairAccessible());
            self::assertTrue($restaurant->isVegan());
        }
    }

    /**
     * BF-64: Die Zählprüfung stand hier vorher als `assertLessThanOrEqual(6, …)` —
     * und war damit auch erfüllt, als `findTopRated(6)` **ein** Restaurant lieferte.
     * Der Test war grün, während die Startseite eine Karte statt sechs zeigte.
     *
     * `assertCount` prüft, was das Kriterium verlangt: genau so viele, wie
     * angefordert (sofern der Bestand reicht).
     */
    public function testFindTopRatedIsLimitedAndDescending(): void
    {
        $vorhanden = \count($this->repo->findAll());
        $top = $this->repo->findTopRated(6);

        self::assertCount(min(6, $vorhanden), $top, 'Die Begrenzung muss Entities zählen, nicht SQL-Zeilen.');

        $previous = null;
        foreach ($top as $restaurant) {
            $rating = $restaurant->getRating();
            if ($previous !== null && $rating !== null) {
                self::assertLessThanOrEqual($previous, $rating);
            }
            if ($rating !== null) {
                $previous = $rating;
            }
        }
    }

    /**
     * BF-64 im Kern: `setMaxResults()` begrenzt zusammen mit `addSelect()`-Joins die
     * SQL-Zeilen, nicht die Entities. Vor der Reparatur lieferte `findTopRated(3)`
     * ein Restaurant, weil das erste allein 14 Zeilen mitbrachte.
     */
    public function testBf64BegrenzungZaehltEntitiesNichtSqlZeilen(): void
    {
        $vorhanden = \count($this->repo->findAll());

        foreach ([1, 3, 6] as $limit) {
            self::assertCount(
                min($limit, $vorhanden),
                $this->repo->findTopRated($limit),
                sprintf('findTopRated(%d) liefert nicht %d Entities.', $limit, min($limit, $vorhanden)),
            );
        }

        // Über dem Bestand: alle, nicht weniger.
        self::assertCount($vorhanden, $this->repo->findTopRated(1000));
    }

    public function testFindBySubmitterReturnsOnlyOwnRestaurants(): void
    {
        $user = (new User())
            ->setName('Einreicher')
            ->setEmail('einreicher_'.uniqid().'@endlech.lu')
            ->setPassword('hashed');
        $r1 = $this->newRestaurant('Eingereicht 1')->setSubmittedBy($user);
        $r2 = $this->newRestaurant('Eingereicht 2')->setSubmittedBy($user);
        $foreign = $this->newRestaurant('Fremd');

        $this->persist($user, $r1, $r2, $foreign);

        $result = $this->repo->findBySubmitter($user);
        $ids = array_map(static fn (Restaurant $r) => $r->getId(), $result);

        self::assertCount(2, $result);
        self::assertContains($r1->getId(), $ids);
        self::assertContains($r2->getId(), $ids);
        self::assertNotContains($foreign->getId(), $ids);
    }

    public function testCountVerifiedMatchesFixtures(): void
    {
        self::assertSame(3, $this->repo->countVerified());
    }

    public function testCountCreatedSince(): void
    {
        self::assertSame(0, $this->repo->countCreatedSince(new \DateTimeImmutable('+1 day')));
        self::assertGreaterThanOrEqual(11, $this->repo->countCreatedSince(new \DateTimeImmutable('-10 years')));
    }

    public function testFindRecentIsLimited(): void
    {
        self::assertLessThanOrEqual(3, \count($this->repo->findRecent(3)));
    }

    /** Feature 10, AK-02 · jede Restaurantnummer genau einmal, aufsteigend, als ganze Zahl. */
    public function testFindAllIdsAscendingListetDenGanzenBestand(): void
    {
        $ids = $this->repo->findAllIdsAscending();
        $bestand = (int) $this->em->createQuery('SELECT COUNT(r.id) FROM '.Restaurant::class.' r')->getSingleScalarResult();

        self::assertCount($bestand, $ids);
        self::assertGreaterThanOrEqual(11, \count($ids), 'Fixture-Bestand');
        self::assertContainsOnlyInt($ids);
        $sortiert = $ids;
        sort($sortiert);
        self::assertSame($sortiert, $ids);
        self::assertSame($ids, array_values(array_unique($ids)));
    }

    /** Feature 10, AK-08 · Ein neu angelegtes Restaurant erscheint sofort in der Abfrage. */
    public function testFindAllIdsAscendingKenntEinNeuesRestaurant(): void
    {
        $vorher = $this->repo->findAllIdsAscending();
        $neu = $this->newRestaurant('Sitemap-Probe');
        $this->persist($neu);

        $nachher = $this->repo->findAllIdsAscending();
        self::assertNotContains($neu->getId(), $vorher, 'Gegenprobe: Die Nummer darf vorher nicht existieren.');
        self::assertContains($neu->getId(), $nachher);
        self::assertCount(\count($vorher) + 1, $nachher);
    }

    /** Feature 10, AK-09, AK-10 · Nach dem Löschen fehlt die Nummer; ohne Bestand kommt eine leere Liste. */
    public function testFindAllIdsAscendingOhneBestand(): void
    {
        $ids = $this->repo->findAllIdsAscending();
        $erstes = $this->em->find(Restaurant::class, $ids[0]);
        self::assertNotNull($erstes);
        $this->em->remove($erstes);
        $this->em->flush();

        self::assertNotContains($ids[0], $this->repo->findAllIdsAscending());

        $this->em->getConnection()->executeStatement('DELETE FROM restaurant');
        self::assertSame([], $this->repo->findAllIdsAscending());
    }
}
