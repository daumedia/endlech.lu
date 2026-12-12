<?php

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Entity\Cuisine;
use App\Entity\Restaurant;
use App\Repository\RestaurantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * BF-229 · Die Küchen-Etiketten eines Restaurants stehen alphabetisch — auf jedem Weg, auf dem sie geladen werden.
 *
 * Ohne `#[ORM\OrderBy]` folgten sie der Zeilenreihenfolge der Abfrage: zwei Abrufe derselben Liste zeigten
 * „Vegetarisch, Vegan“ und „Vegan, Vegetarisch“, und `SponsorIntegrityTest` (AK-08) wurde zufällig rot. Die Küchen
 * werden hier gegen das Alphabet angelegt (die spätere Nummer gehört dem früheren Buchstaben), damit die Reihenfolge
 * der Fremdschlüssel nicht zufällig die richtige ist.
 */
final class Bf229KuechenReihenfolgeTest extends KernelTestCase
{
    private const string ERWARTET = 'Alpha Bf229, Mitte Bf229, Zeta Bf229';

    private EntityManagerInterface $em;
    private RestaurantRepository $repo;
    private int $id;

    protected function setUp(): void
    {
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->repo = static::getContainer()->get(RestaurantRepository::class);

        $kuechen = [];
        foreach (['Zeta', 'Mitte', 'Alpha'] as $name) {
            $kuechen[] = $kueche = (new Cuisine())->setName($name.' Bf229')->setSlug(strtolower($name).'-bf229');
            $this->em->persist($kueche);
            $this->em->flush();
        }

        $restaurant = (new Restaurant())->setName('Reihenfolgeprobe Bf229')->setCity('Bf229-Stadt');
        foreach ($kuechen as $kueche) {
            $restaurant->addCuisine($kueche);
        }
        $this->em->persist($restaurant);
        $this->em->flush();
        $this->id = (int) $restaurant->getId();
        $this->em->clear();
    }

    public function testNachgeladen(): void
    {
        $restaurant = $this->em->find(Restaurant::class, $this->id);

        self::assertSame(self::ERWARTET, $restaurant?->getCuisineNames());
    }

    public function testInDerListe(): void
    {
        $treffer = iterator_to_array($this->repo->findPaginated('name', 1, 6, ['city' => 'Bf229-Stadt']));

        self::assertCount(1, $treffer);
        self::assertSame(self::ERWARTET, $treffer[0]->getCuisineNames());
    }

    public function testInDenKarten(): void
    {
        $karten = $this->repo->findForCards([$this->id]);

        self::assertCount(1, $karten);
        self::assertSame(self::ERWARTET, $karten[0]->getCuisineNames());
    }
}
