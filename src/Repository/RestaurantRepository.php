<?php

namespace App\Repository;

use App\Entity\Favorite;
use App\Entity\Restaurant;
use App\Entity\User;
use App\Open\CantonResolver;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Restaurant>
 */
class RestaurantRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly CantonResolver $cantons,
    ) {
        parent::__construct($registry, Restaurant::class);
    }

    /**
     * Die bestbewerteten Häuser für die Startseite.
     *
     * ⚠️ **`Paginator` ist hier Pflicht, nicht Bequemlichkeit.** Die beiden
     * `addSelect()` holen Öffnungszeiten und Küchen mit (gegen N+1) — dadurch
     * erzeugt jedes Restaurant so viele SQL-Zeilen, wie es Kombinationen aus
     * beidem hat. `setMaxResults()` begrenzt aber die **Zeilen**, nicht die
     * Entities: Das bestbewertete Haus allein brachte 14 Zeilen mit, und
     * `findTopRated(6)` lieferte dadurch **ein** Restaurant statt sechs
     * (QA B12, BF-64). Der zweite Parameter `$fetchJoinCollection` ist genau
     * für diesen Fall da.
     *
     * @return Restaurant[]
     */
    public function findTopRated(int $limit = 6): array
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.openingHours', 'oh')
            ->addSelect('oh')
            ->leftJoin('r.cuisines', 'c')
            ->addSelect('c')
            ->orderBy('r.rating', 'DESC')
            ->addOrderBy('r.name', 'ASC')
            ->setMaxResults($limit);

        return iterator_to_array(new Paginator($qb->getQuery(), true), false);
    }

    /**
     * Maskiert die LIKE-Platzhalter `%` und `_`.
     *
     * Das Ausrufezeichen als Maskierzeichen statt des Backslashes: In MySQL hängt
     * die Bedeutung des Backslashes in Zeichenketten am `NO_BACKSLASH_ESCAPES`-Modus,
     * das ESCAPE-Zeichen dagegen steht ausdrücklich in der Abfrage.
     */
    private static function escapeLike(string $wert): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $wert);
    }

    /**
     * Verwaltungsliste: neueste zuerst, blätterbar, optional nach Name gefiltert.
     *
     * ⚠ BF-52: Vorher `findBy([], ['createdAt' => 'DESC'])` — der gesamte Bestand,
     * mit allen Bildern und Beziehungen, bei jedem Aufruf. Die öffentliche Liste
     * blättert seit jeher zu sechst, die API deckelt bei 50; ausgerechnet der
     * Bereich, der jeden Datensatz mit Vorschaubild rendert, lud alles.
     *
     * @return Paginator<Restaurant>
     */
    public function findForAdmin(int $page, int $limit, string $suche = ''): Paginator
    {
        $qb = $this->createQueryBuilder('r')
            ->orderBy('r.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if ('' !== trim($suche)) {
            // Dieselbe Maskierung wie im öffentlichen Ortsfilter (BF-59).
            $qb->andWhere('r.name LIKE :suche ESCAPE \'!\' OR r.city LIKE :suche ESCAPE \'!\'')
                ->setParameter('suche', '%'.self::escapeLike(trim($suche)).'%');
        }

        return new Paginator($qb->getQuery(), true);
    }

    public function findPaginated(string $sort = 'rating', int $page = 1, int $limit = 6, array $filters = []): Paginator
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.openingHours', 'oh')
            ->addSelect('oh')
            ->leftJoin('r.cuisines', 'c')
            ->addSelect('c');

        if (!empty($filters['verified'])) {
            $qb->andWhere('r.isVerified = true');
        }
        if (!empty($filters['wheelchair'])) {
            $qb->andWhere('r.isWheelchairAccessible = true');
        }
        if (!empty($filters['toilet'])) {
            $qb->andWhere('r.hasAccessibleToilet = true');
        }
        if (!empty($filters['dogs'])) {
            $qb->andWhere('r.allowsAssistanceDogs = true');
        }
        if (!empty($filters['lighting'])) {
            $qb->andWhere('r.hasBrightLighting = true');
        }
        if (!empty($filters['changing_table'])) {
            $qb->andWhere('r.hasChangingTable = true');
        }
        if (!empty($filters['disabled_parking'])) {
            $qb->andWhere('r.hasDisabledParking = true');
        }
        if (!empty($filters['open'])) {
            $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Luxembourg'));
            $currentTime = $now->format('H:i:s');
            $currentDay = (int) $now->format('N');
            $previousDay = $currentDay === 1 ? 7 : $currentDay - 1;

            $qb->leftJoin('r.openingHours', 'oh_today', 'WITH', 'oh_today.dayOfWeek = :currentDay')
                ->leftJoin('r.openingHours', 'oh_yesterday', 'WITH', 'oh_yesterday.dayOfWeek = :previousDay')
                ->andWhere(
                    '(oh_today.openTime <= oh_today.closeTime AND oh_today.openTime <= :currentTime AND oh_today.closeTime > :currentTime)' .
                    ' OR ' .
                    '(oh_today.openTime > oh_today.closeTime AND oh_today.openTime <= :currentTime)' .
                    ' OR ' .
                    '(oh_yesterday.openTime > oh_yesterday.closeTime AND oh_yesterday.closeTime > :currentTime)'
                )
                ->distinct()
                ->setParameter('currentDay', $currentDay)
                ->setParameter('previousDay', $previousDay)
                ->setParameter('currentTime', $currentTime);
        }
        if (!empty($filters['vegan'])) {
            $qb->andWhere('r.isVegan = true');
        }
        if (!empty($filters['vegetarian'])) {
            $qb->andWhere('r.isVegetarian = true');
        }
        if (!empty($filters['halal'])) {
            $qb->andWhere('r.isHalal = true');
        }
        if (!empty($filters['city'])) {
            // ⚠ BF-59: `%` und `_` sind LIKE-Platzhalter und müssen maskiert werden.
            // `?city=%` lieferte sonst ALLE Restaurants statt keiner — der Filter
            // fiel lautlos weg. Keine Injection (der Parameter ist gebunden), aber
            // ein Filter, der bei bestimmten Eingaben das Gegenteil tut.
            $bedingung = 'r.city LIKE :city ESCAPE \'!\'';
            $qb->setParameter('city', '%'.self::escapeLike($filters['city']).'%');

            // W-2026-W49-02: Im Bestand steht die französische Schreibweise, gesucht wird auch „Luxemburg“ und
            // „Lëtzebuerg“ — beides fand nichts. Der wörtliche Vergleich bleibt: Es kommen nur Treffer dazu.
            $amtlich = $this->cantons->officialSpelling($filters['city']);
            if (null !== $amtlich) {
                $bedingung .= ' OR r.city LIKE :cityOfficial ESCAPE \'!\'';
                $qb->setParameter('cityOfficial', '%'.self::escapeLike($amtlich).'%');
            }

            $qb->andWhere('('.$bedingung.')');
        }
        if (!empty($filters['cuisine'])) {
            $qb->innerJoin('r.cuisines', 'c_filter')
                ->andWhere('c_filter.id IN (:cuisineIds)')
                ->setParameter('cuisineIds', $filters['cuisine']);
        }
        if (!empty($filters['lang'])) {
            foreach ($filters['lang'] as $i => $langValue) {
                $param = 'lang'.$i;
                $qb->andWhere("JSON_CONTAINS(r.spokenLanguages, :$param) = 1")
                    ->setParameter($param, json_encode($langValue));
            }
        }
        // Feature 17, AK-38: „Nur meine Favoriten“ — eine Bedingung mehr, kombinierbar mit allem
        // obigen. ⚠ Nur ein `User`-Objekt zählt, nie ein Wert aus der Anfrage: Das Konto setzt
        // der Controller aus der Sitzung, sonst läse `?favorites_of=7` fremde Favoriten (AK-52).
        // `EXISTS` statt Join: Ein Join brächte eine Zeile je Favorit mit und änderte nichts an
        // der Zählung — die Unterabfrage berührt die Ergebniszeilen gar nicht.
        if (($filters['favorites_of'] ?? null) instanceof User) {
            $favoriten = $this->getEntityManager()->createQueryBuilder()
                ->select('fav_filter.id')
                ->from(Favorite::class, 'fav_filter')
                ->andWhere('fav_filter.restaurant = r')
                ->andWhere('fav_filter.user = :favoritesOf');

            $qb->andWhere($qb->expr()->exists($favoriten->getDQL()))
                ->setParameter('favoritesOf', $filters['favorites_of']);
        }

        match ($sort) {
            'name' => $qb->orderBy('r.name', 'ASC'),
            'newest' => $qb->orderBy('r.createdAt', 'DESC'),
            default => $qb->orderBy('r.rating', 'DESC')->addOrderBy('r.name', 'ASC'),
        };

        $qb->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        return new Paginator($qb);
    }

    /**
     * Karten zu Nummern, die eine eigene Abfrage geliefert hat — Favoritenseite (zuletzt
     * gemerkt zuerst) und Listen (Feature 17). Dieselben Joins wie `findPaginated()`, damit die
     * Karte nichts nachlädt.
     *
     * ⚠ **Ohne `setMaxResults()`:** Begrenzt hat schon die Nummernabfrage; hier begrenzte es
     * Zeilen statt Lokale (BF-64). ⚠ **Die Reihenfolge kommt aus `$ids`**, nicht aus der
     * Datenbank — `IN (…)` sortiert nach nichts Bestimmtem. Unbekannte Nummern (inzwischen
     * gelöschtes Lokal) fallen weg.
     *
     * @param int[] $ids
     *
     * @return list<Restaurant>
     */
    public function findForCards(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        if ([] === $ids) {
            return [];
        }

        /** @var Restaurant[] $treffer */
        $treffer = $this->createQueryBuilder('r')
            ->leftJoin('r.openingHours', 'oh')
            ->addSelect('oh')
            ->leftJoin('r.cuisines', 'c')
            ->addSelect('c')
            ->andWhere('r.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();

        $nachNummer = [];
        foreach ($treffer as $restaurant) {
            $nachNummer[$restaurant->getId()] = $restaurant;
        }

        $karten = [];
        foreach ($ids as $id) {
            if (isset($nachNummer[$id])) {
                $karten[] = $nachNummer[$id];
            }
        }

        return $karten;
    }

    public function countVerified(): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.isVerified = :verified')
            ->setParameter('verified', true)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countCreatedSince(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.createdAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return Restaurant[]
     */
    public function findRecent(int $limit = 5): array
    {
        return $this->createQueryBuilder('r')
            ->orderBy('r.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Restaurant[]
     */
    public function findBySubmitter(User $user): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.submittedBy = :user')
            ->setParameter('user', $user)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Rohdaten für die Open-Startup-Auswertung: nur die Spalten, die in
     * Abdeckung, Punktzahl und Impact einfließen, als Array statt als Entity.
     *
     * Bewusst keine hydrierten Objekte – die Auswertung liest jede Zeile genau
     * einmal, ein UnitOfWork mit hunderten Entities wäre reiner Ballast. Der
     * Zeitfilter macht die Methode zugleich für nachträglich erzeugte
     * Monats-Snapshots brauchbar.
     *
     * @return list<array{
     *     city: string,
     *     isVerified: bool,
     *     isWheelchairAccessible: bool,
     *     hasAccessibleToilet: bool,
     *     allowsAssistanceDogs: bool,
     *     hasBrightLighting: bool,
     *     hasChangingTable: bool,
     *     hasDisabledParking: bool,
     *     doorWidthCm: int|null,
     *     tableSpacingCm: int|null
     * }>
     */
    public function findMetricRows(?\DateTimeImmutable $createdUntil = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->select(
                'r.city AS city',
                'r.isVerified AS isVerified',
                'r.isWheelchairAccessible AS isWheelchairAccessible',
                'r.hasAccessibleToilet AS hasAccessibleToilet',
                'r.allowsAssistanceDogs AS allowsAssistanceDogs',
                'r.hasBrightLighting AS hasBrightLighting',
                'r.hasChangingTable AS hasChangingTable',
                'r.hasDisabledParking AS hasDisabledParking',
                'r.doorWidthCm AS doorWidthCm',
                'r.tableSpacingCm AS tableSpacingCm',
                // BF-67: Ohne dieses Feld ließe sich „nicht bewertet" nicht von
                // „nichts vorhanden" unterscheiden — und genau daran hing, dass ein
                // leerer Eintrag die veröffentlichte Durchschnittspunktzahl senkte.
                'r.assessedFeatures AS assessedFeatures',
            );

        if ($createdUntil) {
            $qb->andWhere('r.createdAt <= :until')->setParameter('until', $createdUntil);
        }

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * Alle Restaurantnummern, aufsteigend — für die Sitemap (Feature 10).
     *
     * ⚠ **Nur die Nummer, ohne Entität und ohne Beziehungen.** `findAllForExport()` lädt jedes
     * Restaurant vollständig samt Küchen, um am Ende eine Zahl zu brauchen; bei abgelaufener
     * Sitemap-Fassung liefe das für jeden Abruf. Formuliert ohne natives SQL, damit MariaDB auf
     * Produktion dieselbe Abfrage versteht wie MySQL lokal (Stack-Profil § 6).
     *
     * @return list<int>
     */
    public function findAllIdsAscending(): array
    {
        return array_map(
            static fn (mixed $id): int => (int) $id,
            $this->createQueryBuilder('r')
                ->select('r.id')
                ->orderBy('r.id', 'ASC')
                ->getQuery()
                ->getSingleColumnResult(),
        );
    }

    /**
     * Vollständiger Datensatz für den offenen CSV-/JSON-Export unter CC-BY.
     *
     * @return Restaurant[]
     */
    public function findAllForExport(): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.cuisines', 'c')
            ->addSelect('c')
            ->orderBy('r.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
