<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Sponsor\SponsorRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * QA Feature 15, Nachprüfung des fünften Fehlerauftrags (2026-12-11, siebte Prüfung) — Leerprüfung der Regeln.
 *
 * - H-30 (Hinweis, Erweiterung von H-13/H-16; seit 2026-12-11 Befund BF-237, behoben im sechsten Bau — die Reproduktion
 *   läuft scharf): Eine Kurzbeschreibung oder ein Zitat nur aus unsichtbaren
 *   Zeichen (geschütztes Leerzeichen, schmales geschütztes Leerzeichen, Nullbreite, ideografisches Leerzeichen) gilt der
 *   Regel nicht als leer, weil `trim()` nur ASCII-Leerraum entfernt. Die Seite zeigt in dieser Sprache trotzdem nichts:
 *   `Sponsor::descriptionParagraphs()` verwirft Zeilen aus `\s`, `\p{Z}` und `\p{Cf}`; ein solches Zitat steht als leerer
 *   Zitatkasten da. AK-51 verspricht für eine leere Sprache einen roten Prüflauf, AK-20 „kein leerer Zitatkasten“.
 * - Kontrolle (läuft immer): ein gewöhnliches Leerzeichen meldet die Regel — der Prüflauf ist nicht leer grün.
 *
 * Die Reproduktion prüft das gewünschte Verhalten und war beim Schreiben rot. Seit der Behebung (BF-237) läuft sie ohne
 * `self::offen(…)`; die Methode bleibt für künftige Reproduktionen.
 */
final class Qa15Nachpruefung7Test extends TestCase
{
    private const string LOGOS = __DIR__.'/../../Fixtures/Sponsor/logos';
    private const array SPRACHEN = ['lb', 'de', 'fr', 'en', 'pt'];

    private static function offen(string $befund): void
    {
        if ('1' !== getenv('QA15_REPRO')) {
            self::markTestSkipped($befund.' offen (Hinweis) — Reproduktion, siehe features/15-sponsoren/qa-report.md (2026-12-11, siebte Prüfung). Scharf mit QA15_REPRO=1.');
        }
    }

    /** @return list<string> */
    private static function meldungen(Sponsor $sponsor, string $worueber): array
    {
        return array_values(array_filter(
            SponsorRules::violations([$sponsor], [], self::LOGOS, self::SPRACHEN),
            static fn (string $zeile): bool => str_contains($zeile, $worueber),
        ));
    }

    private static function mitBeschreibung(string $de): Sponsor
    {
        return new Sponsor('probe', 'Probe S.A.', 'acme.png', [new SponsorPeriod('2026-01-01')],
            description: [...array_fill_keys(self::SPRACHEN, 'Wir bauen Rampen.'), 'de' => $de]);
    }

    /** @return iterable<string, array{string}> */
    public static function unsichtbar(): iterable
    {
        yield 'geschütztes Leerzeichen U+00A0' => ["\u{00A0}"];
        yield 'schmales geschütztes Leerzeichen U+202F' => ["\u{202F}"];
        yield 'Nullbreite U+200B' => ["\u{200B}"];
        yield 'ideografisches Leerzeichen U+3000' => ["\u{3000}"];
        yield 'zwei Zeilen aus U+00A0' => ["\u{00A0}\n\u{00A0}"];
    }

    /** Kontrolle: Der Fall, an den die Regel gedacht hat, wird gemeldet — und die Seite zeigt dort nichts. */
    public function testKontrolleGewoehnlichesLeerzeichenWirdGemeldet(): void
    {
        $sponsor = self::mitBeschreibung('   ');

        self::assertSame([], $sponsor->descriptionParagraphs('de'));
        self::assertCount(1, $sponsor->descriptionParagraphs('fr'));
        self::assertSame(['Sponsor `probe`: Kurzbeschreibung in `de` ist leer.'], self::meldungen($sponsor, 'Kurzbeschreibung'));
    }

    /**
     * H-30 · Was die Seite als leer behandelt, muss die Regel als leer melden (AK-51: „ist leer … dann schlägt einer
     * fehl und nennt Sponsor, Sprache und Angabe“).
     */
    #[DataProvider('unsichtbar')]
    public function testH30BeschreibungAusUnsichtbarenZeichenGiltAlsLeer(string $text): void
    {
        $sponsor = self::mitBeschreibung($text);
        self::assertSame([], $sponsor->descriptionParagraphs('de'), 'Vorbedingung: Die Seite zeigt in dieser Sprache keinen Absatz.');

        self::assertSame(['Sponsor `probe`: Kurzbeschreibung in `de` ist leer.'], self::meldungen($sponsor, 'Kurzbeschreibung'));
    }

    /** H-30 · Ein Zitat nur aus unsichtbaren Zeichen ist leer — „dann ganz weglassen“ (AK-20). */
    #[DataProvider('unsichtbar')]
    public function testH30ZitatAusUnsichtbarenZeichenGiltAlsLeer(string $text): void
    {
        $sponsor = new Sponsor('probe', 'Probe S.A.', 'acme.png', [new SponsorPeriod('2026-01-01')], quote: $text, quoteLocale: 'fr');

        self::assertSame(['Sponsor `probe`: Zitat ist leer — dann ganz weglassen (AK-20).'], self::meldungen($sponsor, 'Zitat'));
    }
}
