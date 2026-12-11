<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Sponsor\SponsorRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * QA Feature 15, Nachprüfung des sechsten Fehlerauftrags (2026-12-11, achte Prüfung) — Leerprüfung aus BF-237.
 *
 * - Kontrolle (läuft immer): Die freigegebene Klasse (`\s`, `\p{Z}`, `\p{Cf}`) meldet die Regel für Name, Zitat und
 *   Kurzbeschreibung — auch mit Formatzeichen, die die Prüfläufe des Baus nicht nennen (weiches Trennzeichen,
 *   Wortverbinder, BOM, Tag-Leerzeichen), und mit sichtbarem Text daneben nicht.
 * - BF-238 (Befund, niedrig): Zeichen außerhalb dieser Klasse, die ebenso nichts Sichtbares zeichnen, bestehen die
 *   Regel — der Grapheme-Joiner und die Variantenwähler, die `SponsorRules::INVISIBLE_PATTERN` für die Betragsregel
 *   selbst als „unsichtbar“ führt, dazu die Hangul-Füller, der Khmer-Vokal U+17B4, der mongolische Variantenwähler,
 *   das leere Braille-Muster und Steuerzeichen. Die Seite zeigt dann eine leere Überschrift, einen leeren Zitatkasten
 *   bzw. „Über …“ mit einem leeren Absatz (`qa/15/QA8-BF-238-seite.ausgabe.txt`, Bilder `qa/15/QA8-BF-238-*.png`).
 * - BF-239 (Befund, niedrig): Name und Zitat werden nicht auf gültiges UTF-8 geprüft (die Kurzbeschreibung schon).
 *   Ein Latin-1-Byte besteht die Regeln; die Seite zeigt an seiner Stelle das Ersatzzeichen U+FFFD
 *   (`qa/15/QA8-BF-239-*.txt`, Bild `qa/15/QA8-BF-239-latin1-de-375px.png`).
 *
 * BF-238 und BF-239 sind seit dem siebten Fehlerauftrag (2026-12-11) behoben: `Sponsor::isBlank()` kennt die Zeichen
 * ohne Glyphe ausgeschrieben, `SponsorRules` prüft Name und Zitat auf UTF-8. Die Reproduktionen laufen deshalb immer;
 * die Vorbedingung des Beschreibungsfalls ist auf den behobenen Stand gedreht — die Seite bildet aus solchem Text
 * keinen Absatz mehr, Seite und Prüflauf sind sich einig.
 */
final class Qa15Nachpruefung8Test extends TestCase
{
    private const string LOGOS = __DIR__.'/../../Fixtures/Sponsor/logos';
    private const array SPRACHEN = ['lb', 'de', 'fr', 'en', 'pt'];

    /** @return list<string> */
    private static function meldungen(Sponsor $sponsor, string $worueber): array
    {
        return array_values(array_filter(
            SponsorRules::violations([$sponsor], [], self::LOGOS, self::SPRACHEN),
            static fn (string $zeile): bool => str_contains($zeile, $worueber),
        ));
    }

    private static function mitName(string $name): Sponsor
    {
        return new Sponsor('probe', $name, 'acme.png', [new SponsorPeriod('2026-01-01')]);
    }

    private static function mitZitat(string $zitat): Sponsor
    {
        return new Sponsor('probe', 'Probe S.A.', 'acme.png', [new SponsorPeriod('2026-01-01')], quote: $zitat, quoteLocale: 'fr');
    }

    private static function mitBeschreibung(string $de): Sponsor
    {
        return new Sponsor('probe', 'Probe S.A.', 'acme.png', [new SponsorPeriod('2026-01-01')],
            description: [...array_fill_keys(self::SPRACHEN, 'Wir bauen Rampen.'), 'de' => $de]);
    }

    /** @return iterable<string, array{string}> */
    public static function klasseAusBf237(): iterable
    {
        yield 'weiches Trennzeichen U+00AD' => ["\u{00AD}"];
        yield 'Wortverbinder U+2060' => ["\u{2060}"];
        yield 'Byte-Order-Mark U+FEFF' => ["\u{FEFF}"];
        yield 'Tag-Leerzeichen U+E0020' => ["\u{E0020}"];
        yield 'mongolischer Vokaltrenner U+180E' => ["\u{180E}"];
        yield 'Gemisch aus Tab, U+2028 und U+200D' => ["\t\u{2028}\u{200D}"];
    }

    /** Kontrolle: Was BF-237 freigegeben hat, meldet die Regel an allen drei Stellen. */
    #[DataProvider('klasseAusBf237')]
    public function testKontrolleFreigegebeneKlasseWirdUeberallGemeldet(string $text): void
    {
        self::assertSame(['Sponsor `probe`: Name fehlt.'], self::meldungen(self::mitName($text), 'Name'));
        self::assertSame(['Sponsor `probe`: Zitat ist leer — dann ganz weglassen (AK-20).'], self::meldungen(self::mitZitat($text), 'Zitat'));
        self::assertSame(['Sponsor `probe`: Kurzbeschreibung in `de` ist leer.'], self::meldungen(self::mitBeschreibung($text), 'Kurzbeschreibung'));
    }

    /** Kontrolle: Ein sichtbares Zeichen neben den unsichtbaren macht den Text gültig. */
    public function testKontrolleSichtbaresZeichenNebenUnsichtbarenIstText(): void
    {
        $text = "\u{3164}\u{00A0}A\u{200B}";

        self::assertSame([], self::meldungen(self::mitName($text), 'Name'));
        self::assertSame([], self::meldungen(self::mitZitat($text), 'Zitat'));
        self::assertSame([], self::meldungen(self::mitBeschreibung($text), 'Kurzbeschreibung'));
    }

    /** @return iterable<string, array{string}> */
    public static function ohneSichtbaresZeichen(): iterable
    {
        // In `SponsorRules::INVISIBLE_PATTERN` als unsichtbar geführt, in `Sponsor::isBlank()` nicht
        yield 'Grapheme-Joiner U+034F' => ["\u{034F}"];
        yield 'Variantenwähler-16 U+FE0F' => ["\u{FE0F}"];
        // Default_Ignorable_Code_Point außerhalb von \p{Cf}
        yield 'Variantenwähler-17 U+E0100' => ["\u{E0100}"];
        yield 'Hangul-Füller U+3164' => ["\u{3164}"];
        yield 'halbbreiter Hangul-Füller U+FFA0' => ["\u{FFA0}"];
        yield 'Hangul-Choseong-Füller U+115F' => ["\u{115F}"];
        yield 'Khmer-Vokal U+17B4' => ["\u{17B4}"];
        yield 'mongolischer Variantenwähler U+180B' => ["\u{180B}"];
        // kein Default_Ignorable, zeichnet aber nichts
        yield 'leeres Braille-Muster U+2800' => ["\u{2800}\u{2800}"];
        // Steuerzeichen (Cc) außer Leerraum: der Browser zeichnet sie nicht, NUL verwirft der HTML-Parser
        yield 'Steuerzeichen BEL U+0007' => ["\x07\x07"];
        yield 'Steuerzeichen NUL U+0000' => ["\0"];
    }

    /** BF-238 · Ein Name ohne sichtbares Zeichen fehlt (AK-27) — die Seite zeigt sonst eine leere Überschrift. */
    #[DataProvider('ohneSichtbaresZeichen')]
    public function testBf238NameOhneSichtbaresZeichenFehlt(string $text): void
    {
        self::assertSame(['Sponsor `probe`: Name fehlt.'], self::meldungen(self::mitName($text), 'Name'));
    }

    /** BF-238 · Ein Zitat ohne sichtbares Zeichen ist leer — „dann ganz weglassen“ (AK-20). */
    #[DataProvider('ohneSichtbaresZeichen')]
    public function testBf238ZitatOhneSichtbaresZeichenIstLeer(string $text): void
    {
        self::assertSame(['Sponsor `probe`: Zitat ist leer — dann ganz weglassen (AK-20).'], self::meldungen(self::mitZitat($text), 'Zitat'));
    }

    /**
     * BF-238 · Eine Kurzbeschreibung ohne sichtbares Zeichen ist leer (AK-51). Vor der Reparatur bildete die Seite
     * daraus einen Absatz — „Über …“ stand da, darunter nichts; jetzt sind sich Seite und Prüflauf einig.
     */
    #[DataProvider('ohneSichtbaresZeichen')]
    public function testBf238BeschreibungOhneSichtbaresZeichenIstLeer(string $text): void
    {
        $sponsor = self::mitBeschreibung($text);
        self::assertSame([], $sponsor->descriptionParagraphs('de'), 'Die Seite bildet aus diesem Text keinen Absatz.');

        self::assertSame(['Sponsor `probe`: Kurzbeschreibung in `de` ist leer.'], self::meldungen($sponsor, 'Kurzbeschreibung'));
    }

    /** @return iterable<string, array{string}> */
    public static function ungueltigesUtf8(): iterable
    {
        yield 'Name' => ['name'];
        yield 'Zitat' => ['quote'];
    }

    /** BF-239 · Ungültiges UTF-8 in Name oder Zitat meldet die Regel — wie bei der Kurzbeschreibung. */
    #[DataProvider('ungueltigesUtf8')]
    public function testBf239UngueltigesUtf8InNameUndZitatWirdGemeldet(string $feld): void
    {
        $latin1 = "D\xE9j\xE0 l\xE0 S.A.";
        $sponsor = 'name' === $feld
            ? self::mitName($latin1)
            : new Sponsor('probe', 'Probe S.A.', 'acme.png', [new SponsorPeriod('2026-01-01')], quote: $latin1, quoteLocale: 'fr');
        self::assertFalse(mb_check_encoding($latin1, 'UTF-8'), 'Vorbedingung: kein gültiges UTF-8.');
        $meldungen = array_filter(
            SponsorRules::violations([$sponsor], [], self::LOGOS, self::SPRACHEN),
            static fn (string $zeile): bool => str_contains($zeile, 'UTF-8'),
        );
        self::assertCount(1, $meldungen, "$feld in ungültigem UTF-8 meldet keine Regel.");
    }
}
