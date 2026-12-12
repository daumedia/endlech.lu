<?php

declare(strict_types=1);

namespace App\Tests\Functional\Sponsor;

use App\Tests\AbstractWebTestCase;
use App\Tests\Support\Sponsor\TestSponsors;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * BF-192, BF-231, BF-232 (H-19) · Eine Logokachel hat eine feste Fläche — dann muss neben ihr etwas nachgeben.
 *
 * Die Kachel schrumpfte in der Karte der Übersicht je nach Namenslänge (BF-192) und bekam `shrink-0`. Damit konnte
 * neben ihr nichts mehr nachgeben, wo der Nachbar nicht schrumpfen durfte: die Übersicht lief bei 320 px über
 * (BF-231), das Kopfband der Sponsorenseite zwischen 640 und 900 px (BF-232). Die Prüfläufe davor sahen je eine
 * Klasse auf einer Seite — grün, während die Nachbarseite überlief.
 *
 * Geprüft wird deshalb die Regel an **jeder** Kachel auf **jeder** Seite, die Kacheln zeigt:
 * - die Kachel ist fest (`shrink-0`);
 * - jedes Element neben ihr darf unter sein längstes Wort schrumpfen (`min-w-0`), sonst schiebt ein langes Wort die
 *   Zeile über den Rand;
 * - eine Zeile aus Kachel und Text darf umbrechen (`flex-wrap`, ggf. erst ab `sm:`), damit ein Name unter das Logo
 *   rücken kann, statt mitten im Wort zu brechen.
 *
 * Die Wirkung (`scrollWidth`) misst nur ein Browser; diese Regel ist ihre Ursache, an allen Stellen zugleich.
 */
final class SponsorKachelInvarianteTest extends AbstractWebTestCase
{
    /** @return iterable<string, array{string}> */
    public static function seitenMitKacheln(): iterable
    {
        yield 'Footer' => ['/de/'];
        yield 'Übersicht' => ['/de/sponsoren'];
        yield 'Sponsorenseite' => ['/de/sponsoren/acme'];
        yield 'Seite eines ehemaligen' => ['/de/sponsoren/ehemals'];
        yield 'Unternehmensseite' => ['/de/organisationen/unternehmen'];
    }

    #[DataProvider('seitenMitKacheln')]
    public function testJedeFesteKachelHatEinenNachgiebigenNachbarn(string $pfad): void
    {
        $client = static::createClient();
        TestSponsors::use($client, TestSponsors::all());
        $client->request('GET', $pfad);
        self::assertResponseIsSuccessful();

        $dom = new \DOMDocument();
        @$dom->loadHTML((string) $client->getResponse()->getContent());
        $kacheln = (new \DOMXPath($dom))->query('//*[img[contains(@src, "/images/sponsors/")]]');
        self::assertNotFalse($kacheln);
        self::assertGreaterThan(0, $kacheln->count(), "Keine Kachel auf $pfad.");

        $verstoesse = [];
        foreach ($kacheln as $kachel) {
            \assert($kachel instanceof \DOMElement);
            $wo = $pfad.' · Kachel '.($kachel->getElementsByTagName('img')->item(0)?->getAttribute('src') ?? '?');

            if (!\in_array('shrink-0', self::klassen($kachel), true)) {
                $verstoesse[] = "$wo: nicht fest (ohne shrink-0, BF-192).";
            }

            $nachbarn = [];
            foreach ($kachel->parentNode?->childNodes ?? [] as $knoten) {
                if ($knoten instanceof \DOMElement && $knoten !== $kachel) {
                    $nachbarn[] = $knoten;
                }
            }
            foreach ($nachbarn as $nachbar) {
                if (!\in_array('min-w-0', self::klassen($nachbar), true)) {
                    $verstoesse[] = "$wo: Nachbar <{$nachbar->tagName}> ohne min-w-0 — ein langes Wort schiebt die Zeile über den Rand.";
                }
            }

            $zeile = $kachel->parentNode;
            if ([] !== $nachbarn && $zeile instanceof \DOMElement) {
                $k = self::klassen($zeile);
                $nebeneinander = \in_array('flex', $k, true) && (!\in_array('flex-col', $k, true) || \in_array('sm:flex-row', $k, true));
                if ($nebeneinander && [] === array_intersect(['flex-wrap', 'sm:flex-wrap'], $k)) {
                    $verstoesse[] = "$wo: Zeile aus Kachel und Text kann nicht umbrechen.";
                }
            }
        }

        self::assertSame([], $verstoesse);
    }

    /** @return list<string> */
    private static function klassen(\DOMElement $element): array
    {
        return preg_split('/\s+/', trim($element->getAttribute('class')), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
