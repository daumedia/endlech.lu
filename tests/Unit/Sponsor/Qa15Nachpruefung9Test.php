<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Sponsor\SponsorRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * QA Feature 15, Nachprüfung des siebten Fehlerauftrags (2026-12-11, neunte Prüfung) — Betragsregel nach BF-238.
 *
 * - Kontrolle (läuft immer): Ein Betrag mit gewöhnlichem Leerzeichen, ein in Wort und Betrag durch ein Formatzeichen
 *   getrenntes „Eu­ro“ und ein „Euro“ mitten im Wort („Europa“) verhalten sich wie vor dem siebten Bau.
 * - BF-240 (Befund, niedrig): Seit `INVISIBLE_PATTERN` dieselbe Menge entfernt wie `Sponsor::isBlank()` als „ohne
 *   Glyphe“ führt, besteht ein Eurobetrag die Regel in zwei Richtungen, die der freigegebene Stand 6 meldete:
 *   (a) Trennen — U+180E steht in PCREs `\s`, der Vorgriff `(?!\s)` lässt ihn stehen, „E᠎UR“ ist kein „EUR“ mehr;
 *   (b) Verkleben — Zeichen ohne Glyphe, die keine Buchstaben sind (leeres Braille-Muster, Steuerzeichen,
 *   Khmer-Vokal, Variantenwähler), werden jetzt entfernt statt als Nicht-Buchstabe stehen zu bleiben; aus
 *   „fünfzig⠀Euro“ wird „fünfzigEuro“, und `(?<!\p{L})` greift nicht. Auf der Seite steht dort eine sichtbare
 *   Lücke (U+2800: 10,94 px, das Leerzeichen 4,5 px; `qa/15/QA9-BF-240-betrag-browser.ausgabe.txt`).
 *   ⚠ Nicht für jeden Fall der Reihe (H-36, zehnte Prüfung): Khmer-Vokal U+17B4 und Variantenwähler U+E0100 zeichnen
 *   0 px, die Seite zeigt „fünfzigEuro“ verklebt. Für diese beiden prüft die Reihe ein strengeres Verhalten als die
 *   Darstellung — gemeldet wird wie in Stand 6 —, nicht eine sichtbare Lücke (`qa/15/QA10-BF-241-auswertung.*`).
 *   Vergleich der beiden Stände über alle Codepunkte: `qa/15/QA9-BF-240-flip.ausgabe.txt`.
 *
 * BF-240 ist seit dem achten Fehlerauftrag (2026-12-11) behoben: Die Regel prüft zwei Fassungen des Textes — Zeichen
 * ohne Glyphe entfernt und durch ein Leerzeichen ersetzt —, Leerraum ist ausdrücklich aufgezählt. Die Reproduktionen
 * laufen deshalb immer; der Hangul-Füller (verklebte schon in Stand 6) kam mit dem Auftrag hinzu.
 */
final class Qa15Nachpruefung9Test extends TestCase
{
    private const string LOGOS = __DIR__.'/../../Fixtures/Sponsor/logos';
    private const array SPRACHEN = ['lb', 'de', 'fr', 'en', 'pt'];
    private const string MELDUNG = 'Sponsor `probe`: Kurzbeschreibung in `de` nennt einen Eurobetrag (AK-51, AK-14).';

    /** @return list<string> */
    private static function betragsmeldungen(string $de): array
    {
        $sponsor = new Sponsor('probe', 'Probe S.A.', 'acme.png', [new SponsorPeriod('2026-01-01')],
            description: [...array_fill_keys(self::SPRACHEN, 'Wir bauen Rampen.'), 'de' => $de]);

        return array_values(array_filter(
            SponsorRules::violations([$sponsor], [], self::LOGOS, self::SPRACHEN),
            static fn (string $zeile): bool => str_contains($zeile, 'Eurobetrag'),
        ));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function kontrollen(): iterable
    {
        yield 'Leerzeichen vor „Euro“' => ['Mitgliedschaft ab fünfzig Euro im Monat.', true];
        yield 'Leerzeichen vor „EUR“' => ['Unser Paket kostet 500 EUR im Jahr.', true];
        yield 'Zeilenumbruch vor „Euro“' => ["Ab fünfzig\nEuro.", true];
        yield 'Tabulator vor „Euro“' => ["Ab fünfzig\tEuro.", true];
        yield 'weiches Trennzeichen in „Eu­ro“' => ["Ab fünfzig Eu\u{00AD}ro.", true];
        yield 'Nullbreiten-Leerzeichen in „E​UR“' => ["Paket 500 E\u{200B}UR.", true];
        yield '„Europa“ ist kein Betrag' => ['Barrierefrei durch Europa.', false];
        yield '„Eu­ropa“ mit weichem Trennzeichen ist kein Betrag' => ["Barrierefrei durch Eu\u{00AD}ropa.", false];
    }

    /** Kontrolle: Was Stand 6 meldete bzw. erlaubte, meldet bzw. erlaubt Stand 7 genauso. */
    #[DataProvider('kontrollen')]
    public function testKontrolleBetragsregelWieVorher(string $text, bool $gemeldet): void
    {
        self::assertSame($gemeldet ? [self::MELDUNG] : [], self::betragsmeldungen($text));
    }

    /** @return iterable<string, array{string}> */
    public static function getrennt(): iterable
    {
        yield 'U+180E in „EUR“' => ["Unser Paket kostet 500 E\u{180E}UR im Jahr."];
        yield 'U+180E in „Euro“' => ["Ab fünfzig Eu\u{180E}ro."];
    }

    /**
     * BF-240 (a) · Der mongolische Vokaltrenner trennt „EUR“ für die Regel wieder (AK-51). Stand 6 entfernte ihn
     * über `\p{Cf}`; jetzt schützt ihn der Vorgriff `(?!\s)`, weil PCRE ihn zu `\s` zählt (Unicode nicht zu
     * White_Space). Im Browser 0 px breit: Der Besucher liest „500 EUR“.
     */
    #[DataProvider('getrennt')]
    public function testBf240VokaltrennerTrenntDenBetragNicht(string $text): void
    {
        self::assertSame(1, preg_match('/^\s$/u', "\u{180E}"), 'Vorbedingung: U+180E gehört in PCRE zu \s.');

        self::assertSame([self::MELDUNG], self::betragsmeldungen($text));
    }

    /** @return iterable<string, array{string}> */
    public static function verklebt(): iterable
    {
        yield 'leeres Braille-Muster U+2800' => ["Mitgliedschaft ab fünfzig\u{2800}Euro im Monat."];
        yield 'U+2800 vor und nach „EUR“' => ["Unser Beitrag\u{2800}EUR\u{2800}fünfhundert."];
        yield 'Steuerzeichen BEL U+0007' => ["Ab fünfzig\x07Euro."];
        yield 'Steuerzeichen U+0081' => ["Ab fünfzig\u{0081}Euro."];
        yield 'Khmer-Vokal U+17B4' => ["Ab fünfzig\u{17B4}Euro."];
        yield 'Variantenwähler-17 U+E0100' => ["Ab fünfzig\u{E0100}Euro."];
        // Achter Fehlerauftrag: Der Hangul-Füller ist ein Buchstabe (`\p{L}`) und verklebte schon in Stand 6.
        yield 'Hangul-Füller U+3164' => ["Ab fünfzig\u{3164}Euro."];
        yield 'halbbreiter Hangul-Füller U+FFA0' => ["Unser Beitrag\u{FFA0}EUR 500."];
    }

    /**
     * BF-240 (b) · Ein Zeichen ohne Glyphe, das kein Buchstabe ist, verklebt Wort und „Euro“ — der Betrag besteht
     * die Regel (AK-51). Stand 6 ließ diese Zeichen stehen; dort galten sie als Nicht-Buchstabe vor „Euro“.
     */
    #[DataProvider('verklebt')]
    public function testBf240ZeichenOhneGlypheVerklebtNichtZumWort(string $text): void
    {
        self::assertSame([self::MELDUNG], self::betragsmeldungen($text));
    }
}
