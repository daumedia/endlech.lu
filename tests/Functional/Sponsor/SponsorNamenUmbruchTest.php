<?php

declare(strict_types=1);

namespace App\Tests\Functional\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Tests\AbstractWebTestCase;
use App\Tests\Support\Sponsor\TestSponsors;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * BF-234 · Ein Sponsorname bricht überall um, wo er steht — nicht nur an der Stelle des letzten Befunds.
 *
 * Derselbe Überlauf kam viermal zurück (BF-219, BF-231, BF-232, BF-234), jedes Mal in einem **Flex-Element**: Dessen
 * Mindestbreite ist das längste Wort, und `overflow-wrap: break-word` am `body` senkt sie nicht. Repariert wurde jeweils
 * die Stelle des Befunds; auf derselben Sponsorenseite bekam das Kopfband die Reparatur (BF-232), die Linkzeile darunter
 * („Website von <Name> ↗“) nicht.
 *
 * Geprüft wird deshalb jede Textstelle mit einem Sponsornamen auf jeder Seite, die Namen zeigt, vom Text bis zum
 * `body`:
 * - Text steht nie direkt in einer Flex-Zeile — dort wäre er ein anonymes Flex-Element, dem keine Klasse `min-w-0`
 *   geben kann;
 * - jedes Element auf dem Weg, das Flex-Element einer Zeile ist (oder Element eines Grids ohne feste Spalten), trägt
 *   `min-w-0`;
 * - jedes Element auf dem Weg, das wie ein Wort in der Zeile steht (`inline-flex`, `inline-block`, `inline-grid`), trägt
 *   `max-w-full` — sonst ist es so breit wie sein längstes Wort, auch wenn alles darum nachgibt.
 *
 * Der Name besteht aus einem 31-Zeichen-Wort; die Wirkung (`scrollWidth` bei 320 px) misst nur ein Browser — diese
 * Regel ist ihre Ursache, an allen Stellen zugleich. Grenze: Eine Flex-Spalte mit `items-center` sieht sie nicht.
 */
final class SponsorNamenUmbruchTest extends AbstractWebTestCase
{
    private const string LANG = 'Wirtschaftsprüfungsgesellschaft';
    private const string LANG_EHEMALIG = 'Grundstücksverwaltungsgesellschaft';

    /** @return iterable<string, array{string, int}> Pfad und Mindestzahl der Textstellen mit Namen */
    public static function seitenMitNamen(): iterable
    {
        foreach (['lb', 'de', 'fr', 'en', 'pt'] as $sprache) {
            yield "Sponsorenseite $sprache" => ["/$sprache/sponsoren/lang", 5];
        }
        yield 'Seite eines ehemaligen' => ['/de/sponsoren/lang-ehemals', 3];
        yield 'Übersicht' => ['/de/sponsoren', 2];
        yield 'Footer' => ['/de/', 0];
        yield 'Unternehmensseite' => ['/de/organisationen/unternehmen', 0];
    }

    #[DataProvider('seitenMitNamen')]
    public function testJedeStelleMitNamenDarfUmbrechen(string $pfad, int $mindestens): void
    {
        $client = static::createClient();
        TestSponsors::use($client, [self::lang(), self::langEhemalig()]);
        $client->request('GET', $pfad);
        self::assertResponseIsSuccessful();

        $dom = \Dom\HTMLDocument::createFromString((string) $client->getResponse()->getContent(), \LIBXML_NOERROR);
        $stellen = (new \Dom\XPath($dom))->query(\sprintf(
            '//text()[contains(., "%s") or contains(., "%s")]',
            self::LANG,
            self::LANG_EHEMALIG,
        ));

        $verstoesse = [];
        $gezaehlt = 0;
        foreach ($stellen as $text) {
            $eltern = $text->parentElement;
            if (null === $eltern || self::imKopf($eltern)) {
                continue;
            }
            ++$gezaehlt;
            $wo = $pfad.' · „'.mb_substr(trim((string) $text->textContent), 0, 40).'…“';

            if (self::istFlexZeile($eltern)) {
                $verstoesse[] = "$wo: Text direkt in <{$eltern->localName}> (Flex-Zeile) — anonymes Flex-Element, braucht ein eigenes Element mit min-w-0.";
            }

            for ($element = $eltern; null !== $element && 'body' !== $element->localName; $element = $element->parentElement) {
                $klassen = self::klassen($element);
                $behaelter = $element->parentElement;
                if (null !== $behaelter && !\in_array('min-w-0', $klassen, true)) {
                    if (self::istFlexZeile($behaelter)) {
                        $verstoesse[] = "$wo: <{$element->localName}> ist Flex-Element ohne min-w-0.";
                    } elseif (self::istGridOhneSpalten($behaelter)) {
                        $verstoesse[] = "$wo: <{$element->localName}> steht in einem Grid ohne feste Spalten, ohne min-w-0.";
                    }
                }
                if ([] !== array_intersect(['inline-flex', 'inline-block', 'inline-grid'], $klassen) && !\in_array('max-w-full', $klassen, true)) {
                    $verstoesse[] = "$wo: <{$element->localName}> steht wie ein Wort in der Zeile, ohne max-w-full.";
                }
            }
        }

        self::assertGreaterThanOrEqual($mindestens, $gezaehlt, "Zu wenige Stellen mit Namen auf $pfad.");
        self::assertSame([], $verstoesse);
    }

    private static function lang(): Sponsor
    {
        return new Sponsor(
            slug: 'lang',
            name: self::LANG.' Hoffmann & Partner S.à r.l.',
            logo: 'acme.png',
            periods: [new SponsorPeriod('2026-03-01')],
            website: 'https://lang.example',
            quote: 'Barrierefreiheit geht uns alle an.',
            quoteLocale: 'de',
            description: TestSponsors::beschreibung(),
            profiles: [
                'linkedin' => 'https://lu.linkedin.com/company/lang',
                'instagram' => 'https://www.instagram.com/lang/',
            ],
        );
    }

    private static function langEhemalig(): Sponsor
    {
        return new Sponsor(
            slug: 'lang-ehemals',
            name: self::LANG_EHEMALIG.' Ehemals AG',
            logo: 'quadrat.png',
            periods: [new SponsorPeriod('2025-01-01', '2026-12-31')],
            website: 'https://lang-ehemals.example',
            quote: 'Wir waren dabei.',
            quoteLocale: 'de',
        );
    }

    /** Flex-Behälter, dessen Elemente an mindestens einer Breite nebeneinander stehen. */
    private static function istFlexZeile(\Dom\Element $element): bool
    {
        $klassen = self::klassen($element);
        $flex = [] !== preg_grep('/^(?:[a-z0-9]+:)?(?:inline-)?flex$/', $klassen);
        $spalte = [] !== array_intersect(['flex-col', 'flex-col-reverse'], $klassen);
        $zeileAb = [] !== preg_grep('/^[a-z0-9]+:flex-row(?:-reverse)?$/', $klassen);

        return $flex && (!$spalte || $zeileAb);
    }

    /** Grid mit impliziter `auto`-Spalte: Sie ist so breit wie das längste Wort (`grid-cols-*` setzt minmax(0, 1fr)). */
    private static function istGridOhneSpalten(\Dom\Element $element): bool
    {
        $klassen = self::klassen($element);

        return [] !== preg_grep('/^(?:[a-z0-9]+:)?(?:inline-)?grid$/', $klassen)
            && [] === preg_grep('/^(?:[a-z0-9]+:)?grid-cols-/', $klassen);
    }

    private static function imKopf(\Dom\Element $element): bool
    {
        for ($e = $element; null !== $e; $e = $e->parentElement) {
            if (\in_array($e->localName, ['head', 'script', 'template'], true)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function klassen(\Dom\Element $element): array
    {
        return preg_split('/\s+/', trim((string) $element->getAttribute('class')), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
