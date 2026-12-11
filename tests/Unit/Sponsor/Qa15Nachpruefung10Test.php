<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Sponsor\SponsorRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * QA Feature 15, Nachprüfung des achten Fehlerauftrags (2026-12-11/12, zehnte Prüfung) — Betragsregel nach BF-240.
 *
 * - Kontrolle (läuft immer): Die Leerraum-Ausnahme in `INVISIBLE_PATTERN` hält einen Zeilenumbruch oder Tabulator
 *   mitten in „Eu·ro“ als Trennung — die Seite zeigt dort zwei Absätze bzw. „Eu ro“. Ohne die Ausnahme meldete die
 *   Fassung „entfernt“ ein „Euro“; kein anderer Prüflauf hält das fest (Gegenprobe S der zehnten Prüfung blieb grün).
 * - BF-241 (Befund, niedrig): Die Fassung „als Lücke“ entscheidet nach der Unicode-Kategorie, nicht nach der
 *   Darstellung. (1) Formatzeichen (`\p{Cf}`), die auf der Seite eine Lücke ohne Tinte zeichnen (U+FFF9–U+FFFB,
 *   U+0890, U+0891, U+08E2, U+110CD, U+13430–U+1343F; in Chromium 9,6–10,5 px, das Leerzeichen 4,5 px), fallen in beiden
 *   Fassungen weg — „fünfzig<X>Euro“ verklebt zu „fünfzigEuro“. (2) Zeichen ohne Glyphe, die nichts zeichnen, aber nicht
 *   in `ZERO_WIDTH_PATTERN` stehen (U+17B4, U+180B, U+E0100, Rücktaste U+0008 …), werden zur Lücke — mit einer Lücke
 *   vor dem Wort („fünfzig⠀Eu<X>ro“) trifft keine Fassung. In beiden Fällen zeigt die Seite „Ab fünfzig Euro im
 *   Monat.“ (`qa/15/QA10-BF-241-*`). Nicht neu durch den achten Bau: Stand 6 und Stand 7 lassen dieselben Texte durch.
 *
 * BF-241 ist vom Betreiber am 2026-12-12 als bekannte Grenze akzeptiert (`features/befunde.md`, „Akzeptiert“): Die
 * Darstellung hängt von Schrift und Browser ab, und nur der Betreiber trägt ein. Die Reproduktionen bleiben übersprungen
 * und halten fest, was die Regel nicht leistet; scharf mit `QA15_REPRO=1` (15 rot).
 */
final class Qa15Nachpruefung10Test extends TestCase
{
    private const string LOGOS = __DIR__.'/../../Fixtures/Sponsor/logos';
    private const array SPRACHEN = ['lb', 'de', 'fr', 'en', 'pt'];
    private const string MELDUNG = 'Sponsor `probe`: Kurzbeschreibung in `de` nennt einen Eurobetrag (AK-51, AK-14).';

    private static function bekannteGrenze(string $befund): void
    {
        if ('1' !== getenv('QA15_REPRO')) {
            self::markTestSkipped($befund.' als bekannte Grenze akzeptiert (features/befunde.md, 2026-12-12) — Reproduktion, siehe features/15-sponsoren/qa-report.md (zehnte Prüfung). Scharf mit QA15_REPRO=1.');
        }
    }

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

    /** @return iterable<string, array{string}> */
    public static function leerraumImWort(): iterable
    {
        yield 'Zeilenumbruch in „Eu·ro“' => ["Wir bauen Rampen in Eu\nropa und reden über Eu\nro-Normen nicht."];
        yield 'Windows-Zeilenumbruch in „Eu·ro“' => ["Barrierefrei seit Jahren. Eu\r\nro bleibt hier ein Wortrest."];
        yield 'Tabulator in „Eu·ro“' => ["Eu\tro ist hier kein Wort, sondern zwei."];
        yield 'Zeilenumbruch in „E·UR“' => ["Das E\nUR steht auf zwei Zeilen."];
    }

    /** Kontrolle: Leerraum mitten im Wort trennt es — auf der Seite stehen zwei Absätze bzw. zwei Wörter. */
    #[DataProvider('leerraumImWort')]
    public function testKontrolleLeerraumImWortErgibtKeinenBetrag(string $text): void
    {
        self::assertSame([], self::betragsmeldungen($text));
    }

    /** @return iterable<string, array{string}> */
    public static function formatzeichenMitLuecke(): iterable
    {
        foreach ([0xFFF9, 0xFFFA, 0xFFFB, 0x0890, 0x0891, 0x08E2, 0x110CD, 0x13430, 0x1343F] as $cp) {
            $x = mb_chr($cp, 'UTF-8');
            yield \sprintf('U+%04X vor „Euro“', $cp) => ["Mitgliedschaft ab fünfzig{$x}Euro im Monat."];
        }
        yield 'U+FFF9 vor „EUR“' => ["Unser Beitrag\u{FFF9}EUR 500 im Jahr."];
    }

    /**
     * BF-241 (1) · Ein Formatzeichen, das auf der Seite eine Lücke zeichnet, verklebt für die Regel Wort und „Euro“:
     * Beide Fassungen entfernen `\p{Cf}`. Die Seite zeigt „Mitgliedschaft ab fünfzig Euro im Monat.“
     */
    #[DataProvider('formatzeichenMitLuecke')]
    public function testBf241FormatzeichenMitLueckeVerklebtNichtZumWort(string $text): void
    {
        self::assertSame(1, preg_match('/\p{Cf}/u', $text), 'Vorbedingung: Das Zeichen ist ein Formatzeichen.');
        self::bekannteGrenze('BF-241');

        self::assertSame([self::MELDUNG], self::betragsmeldungen($text));
    }

    /** @return iterable<string, array{string}> */
    public static function nullbreiteNachLuecke(): iterable
    {
        foreach (["\u{180B}" => 'U+180B', "\u{17B4}" => 'U+17B4', "\u{E0100}" => 'U+E0100', "\x08" => 'U+0008'] as $x => $name) {
            yield "U+2800 vor „Euro“, {$name} in „Eu·ro“" => ["Mitgliedschaft ab fünfzig\u{2800}Eu{$x}ro im Monat."];
        }
        yield 'U+3164 vor „Euro“, U+180B in „Eu·ro“' => ["Mitgliedschaft ab fünfzig\u{3164}Eu\u{180B}ro im Monat."];
    }

    /**
     * BF-241 (2) · Ein Zeichen, das nichts zeichnet, aber nicht als „ohne Breite“ eingestuft ist, wird in der Fassung
     * „als Lücke“ zum Leerzeichen und trennt „Eu ro“; die Fassung „entfernt“ verklebt „fünfzigEuro“. Die Seite zeigt
     * „Mitgliedschaft ab fünfzig Euro im Monat.“
     */
    #[DataProvider('nullbreiteNachLuecke')]
    public function testBf241ZeichenOhneBreiteImWortNachLueckeWirdGemeldet(string $text): void
    {
        self::bekannteGrenze('BF-241');

        self::assertSame([self::MELDUNG], self::betragsmeldungen($text));
    }
}
