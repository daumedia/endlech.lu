<?php

namespace App\Tests\Functional\Seo;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/** Was LinkedIn, WhatsApp und Co. aus einem geteilten Link lesen. */
final class LinkVorschauTest extends WebTestCase
{
    private const string BILD = 'https://endlech.lu/images/og/endlech.png';

    private function angabe(Crawler $crawler, string $auswahl): ?string
    {
        $knoten = $crawler->filter($auswahl);
        self::assertLessThanOrEqual(1, $knoten->count(), $auswahl.' steht mehrfach im Kopf.');

        return $knoten->count() ? $knoten->attr('content') : null;
    }

    /** @return iterable<string, array{string}> */
    public static function sprachen(): iterable
    {
        foreach (['lb', 'de', 'fr', 'en', 'pt'] as $sprache) {
            yield $sprache => [$sprache];
        }
    }

    #[DataProvider('sprachen')]
    public function testStartseiteHatVollstaendigeVorschau(string $sprache): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', "/$sprache/");
        self::assertResponseIsSuccessful();

        $untertitel = static::getContainer()->get('translator')->trans('home.hero.subtitle', [], 'messages', $sprache);
        self::assertNotSame('home.hero.subtitle', $untertitel);
        self::assertSame($untertitel, $this->angabe($crawler, 'meta[name="description"]'));
        self::assertSame($untertitel, $this->angabe($crawler, 'meta[property="og:description"]'));
        self::assertSame($crawler->filter('title')->text(), $this->angabe($crawler, 'meta[property="og:title"]'));
        self::assertSame($crawler->filter('link[rel="canonical"]')->attr('href'), $this->angabe($crawler, 'meta[property="og:url"]'));
        self::assertSame(self::BILD, $this->angabe($crawler, 'meta[property="og:image"]'));
    }

    /** Sonderzeichen im Text dürfen nicht doppelt maskiert ankommen (Apostroph im französischen Satz). */
    public function testBeschreibungIstNichtDoppeltMaskiert(): void
    {
        $crawler = static::createClient()->request('GET', '/fr/sponsoren');
        self::assertResponseIsSuccessful();

        $text = (string) $this->angabe($crawler, 'meta[property="og:description"]');
        self::assertStringContainsString("ce qu'ils ne", $text);
        self::assertSame($text, $this->angabe($crawler, 'meta[name="description"]'));
    }

    /** Ohne Beschreibung und ohne maßgebliche Adresse: kein leeres Element, aber Bild und Titel. */
    public function testAnmeldeseiteOhneLeereAngaben(): void
    {
        $crawler = static::createClient()->request('GET', '/de/login');

        self::assertNull($this->angabe($crawler, 'meta[name="description"]'));
        self::assertNull($this->angabe($crawler, 'meta[property="og:description"]'));
        self::assertNull($this->angabe($crawler, 'meta[property="og:url"]'));
        self::assertSame(self::BILD, $this->angabe($crawler, 'meta[property="og:image"]'));
    }

    public function testBildLiegtInDerAngegebenenGroesseVor(): void
    {
        $groesse = getimagesize(\dirname(__DIR__, 3).'/public/images/og/endlech.png');

        self::assertIsArray($groesse);
        self::assertSame([1200, 630, \IMAGETYPE_PNG], \array_slice($groesse, 0, 3));
    }
}
