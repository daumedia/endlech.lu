<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Sponsor\SponsorRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Die Regeln für Sponsoreneinträge greifen (Feature 15, T06) — Gegenproben zu
 * `SponsorRegistryTest`, der die echte Liste prüft.
 */
final class SponsorRulesTest extends TestCase
{
    private const string LOGOS = __DIR__.'/../../Fixtures/Sponsor/logos';

    /** Testdaten: die fünf Sprachen. Die echte Liste liest `SponsorRegistryTest` aus `translation.yaml`. */
    private const array SPRACHEN = ['lb', 'de', 'fr', 'en', 'pt'];

    /** @return array<string, string> */
    private static function beschreibung(string $text = 'Wir erfüllen Herzenswünsche.'): array
    {
        return array_fill_keys(self::SPRACHEN, $text);
    }

    private static string $temp;

    public static function setUpBeforeClass(): void
    {
        self::$temp = sys_get_temp_dir().'/sponsor-rules-'.bin2hex(random_bytes(4));
        mkdir(self::$temp);
        // Ein SVG mit Skript, das sich als PNG ausgibt (AK-28).
        file_put_contents(self::$temp.'/getarnt.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        file_put_contents(self::$temp.'/echt.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        // Ein PNG über 25 KB (AK-10): gültige Signatur, aufgefüllt.
        file_put_contents(self::$temp.'/schwer.png', "\x89PNG\r\n\x1a\n".str_repeat("\0", 26 * 1024));
        foreach (range(1, 12) as $i) {
            file_put_contents(self::$temp.\sprintf('/mittel%02d.png', $i), "\x89PNG\r\n\x1a\n".str_repeat("\0", 13 * 1024));
        }
        copy(self::LOGOS.'/acme.png', self::$temp.'/acme.png');
    }

    public static function tearDownAfterClass(): void
    {
        array_map('unlink', glob(self::$temp.'/*') ?: []);
        rmdir(self::$temp);
    }

    private static function gueltig(string $slug = 'acme', ?string $logo = 'acme.png', mixed ...$felder): Sponsor
    {
        return new Sponsor(...[
            'slug' => $slug,
            'name' => 'Acme S.à r.l.',
            'logo' => $logo,
            'periods' => [new SponsorPeriod('2027-01-01')],
            'website' => 'https://acme.lu',
            'quote' => 'Weil Barrierefreiheit uns alle angeht.',
            'quoteLocale' => 'de',
            ...$felder,
        ]);
    }

    /** @param list<Sponsor> $sponsors */
    private static function pruefe(array $sponsors, array $removed = []): array
    {
        return SponsorRules::violations($sponsors, $removed, self::$temp, self::SPRACHEN);
    }

    public function testGueltigerEintragHatKeinenVerstoss(): void
    {
        self::assertSame([], self::pruefe([self::gueltig()]));
        self::assertSame([], self::pruefe([self::gueltig(website: null, quote: null, quoteLocale: null)]));
        self::assertSame([], self::pruefe([self::gueltig(description: self::beschreibung(), profiles: [
            'instagram' => 'https://www.instagram.com/acme/',
            'facebook' => 'https://facebook.com/acme',
            'linkedin' => 'https://lu.linkedin.com/company/acme',
        ])]), 'Überarbeitung: Beschreibung in fünf Sprachen und drei gültige Profile.');
    }

    /** @return iterable<string, array{Sponsor, string}> */
    public static function verstoesse(): iterable
    {
        yield 'AK-27 leerer Name' => [self::gueltig(name: '  '), 'Name'];
        yield 'AK-27 Name über 80 Zeichen' => [self::gueltig(name: str_repeat('ä', 81)), 'Name'];
        yield 'AK-27 Slug mit Großbuchstaben' => [self::gueltig(slug: 'Acme'), 'Adresse'];
        yield 'EC-05 Slug mit Umlaut' => [self::gueltig(slug: 'ëmil-fils'), 'Adresse'];
        yield 'EC-05 Slug mit doppeltem Bindestrich' => [self::gueltig(slug: 'acme--sarl'), 'Adresse'];
        yield 'AK-27 kein Zeitraum' => [self::gueltig(periods: []), 'Zeitraum'];
        yield 'AK-27 Beginn kein Datum' => [self::gueltig(periods: [new SponsorPeriod('2027-02-30')]), 'Beginn'];
        yield 'AK-27 Ende vor Beginn' => [self::gueltig(periods: [new SponsorPeriod('2027-05-01', '2027-04-30')]), 'Ende'];
        yield 'AK-27 überlappende Zeiträume' => [self::gueltig(periods: [new SponsorPeriod('2027-01-01', '2027-06-30'), new SponsorPeriod('2027-06-30')]), 'überlapp'];
        yield 'AK-27 offener Zeitraum nicht zuletzt' => [self::gueltig(periods: [new SponsorPeriod('2026-01-01'), new SponsorPeriod('2027-01-01', '2027-02-01')]), 'überlapp'];
        yield 'AK-27 Zeiträume nicht geordnet' => [self::gueltig(periods: [new SponsorPeriod('2027-01-01', '2027-02-01'), new SponsorPeriod('2025-01-01', '2025-02-01')]), 'Reihenfolge'];
        yield 'AK-19 Zitat über 300 Zeichen' => [self::gueltig(quote: str_repeat('é', 301)), 'Zitat'];
        yield 'AK-27 Zitat ohne Sprache' => [self::gueltig(quoteLocale: null), 'Sprache'];
        yield 'AK-27 Sprache ohne Zitat' => [self::gueltig(quote: null), 'Sprache'];
        yield 'AK-27 Sprachcode ungültig' => [self::gueltig(quoteLocale: 'Deutsch'), 'Sprache'];
        yield 'AK-27 Website ohne https' => [self::gueltig(website: 'http://acme.lu'), 'Website'];
        yield 'AK-27 Website keine Adresse' => [self::gueltig(website: 'https://'), 'Website'];
        yield 'AK-27 Logodatei fehlt' => [self::gueltig(logo: 'fehlt.png'), 'Logo'];
        yield 'AK-28 SVG als PNG getarnt' => [self::gueltig(logo: 'getarnt.png'), 'Logo'];
        yield 'AK-28 echte SVG' => [self::gueltig(logo: 'echt.svg'), 'Logo'];
        yield 'AK-10 Logo über 25 KB' => [self::gueltig(logo: 'schwer.png'), '25 KB'];
        // Überarbeitung 2026-10-28
        yield 'AK-51 Beschreibung ohne Portugiesisch' => [self::gueltig(description: array_diff_key(self::beschreibung(), ['pt' => 1])), 'pt'];
        yield 'AK-51 Beschreibung in fremder Sprache' => [self::gueltig(description: [...self::beschreibung(), 'it' => 'Ciao']), 'it'];
        yield 'AK-51 Beschreibung leer' => [self::gueltig(description: [...self::beschreibung(), 'fr' => '   ']), 'fr'];
        yield 'AK-51 Beschreibung über 500 Zeichen' => [self::gueltig(description: [...self::beschreibung(), 'de' => str_repeat('ü', 501)]), 'de'];
        yield 'AK-51 Beschreibung mit Eurobetrag' => [self::gueltig(description: [...self::beschreibung(), 'en' => 'Sponsoring from 50 € a month.']), 'en'];
        yield 'AK-51 Beschreibung mit EUR' => [self::gueltig(description: [...self::beschreibung(), 'lb' => 'Ab 50 EUR.']), 'lb'];
        yield 'AK-53 Profil ohne https' => [self::gueltig(profiles: ['instagram' => 'http://instagram.com/acme']), 'Instagram'];
        yield 'AK-53 Profil auf fremdem Server' => [self::gueltig(profiles: ['instagram' => 'https://instagram.com.example.org/acme']), 'Instagram'];
        yield 'AK-53 Profil der falschen Plattform' => [self::gueltig(profiles: ['linkedin' => 'https://www.facebook.com/acme']), 'LinkedIn'];
        yield 'AK-53 unbekannte Plattform' => [self::gueltig(profiles: ['tiktok' => 'https://www.tiktok.com/@acme']), 'tiktok'];
    }

    #[DataProvider('verstoesse')]
    public function testVerstossWirdMitSponsorUndAngabeGemeldet(Sponsor $sponsor, string $angabe): void
    {
        $verstoesse = self::pruefe([$sponsor]);

        self::assertNotSame([], $verstoesse, 'Kein Verstoß gemeldet.');
        self::assertStringContainsString('`'.$sponsor->slug.'`', implode("\n", $verstoesse));
        self::assertStringContainsString($angabe, implode("\n", $verstoesse));
    }

    /** @return iterable<string, array{string}> */
    public static function unsichtbar(): iterable
    {
        yield 'geschütztes Leerzeichen U+00A0' => ["\u{00A0}"];
        yield 'schmales geschütztes Leerzeichen U+202F' => ["\u{202F}"];
        yield 'Nullbreite U+200B' => ["\u{200B}"];
        yield 'ideografisches Leerzeichen U+3000' => ["\u{3000}"];
        yield 'gemischt mit gewöhnlichem Leerraum' => [" \u{00A0}\t\u{200B} "];
    }

    /**
     * BF-237 (vorher H-30) · Ein Name nur aus unsichtbaren Zeichen ist leer — auf der Seite stünde eine leere
     * Überschrift. Dieselbe Leerregel wie für Zitat und Beschreibung (`Qa15Nachpruefung7Test`).
     */
    #[DataProvider('unsichtbar')]
    public function testBf237NameAusUnsichtbarenZeichenFehlt(string $text): void
    {
        self::assertContains('Sponsor `acme`: Name fehlt.', self::pruefe([self::gueltig(name: $text)]));
    }

    /** BF-237 · Die Leerregel greift nur, wenn nichts Sichtbares da ist: Typografische Leerzeichen im Text bleiben erlaubt. */
    public function testBf237UnsichtbareZeichenImTextBleibenErlaubt(): void
    {
        self::assertSame([], self::pruefe([self::gueltig(
            name: "Acme\u{00A0}S.à\u{00A0}r.l.",
            quote: "Parce que l’accessibilité nous concerne tous\u{202F}!",
            quoteLocale: 'fr',
            description: self::beschreibung("Wir bauen\u{00A0}Rampen.\n\u{3000}\nIn ganz Luxemburg."),
        )]));
    }

    public function testAk27ZweiSponsorenMitDerselbenAdresse(): void
    {
        $verstoesse = self::pruefe([self::gueltig(), self::gueltig(name: 'Acme Zwei')]);

        self::assertStringContainsString('doppelt', implode("\n", $verstoesse));
    }

    public function testAk43EntfernterSlugDarfNichtZugleichEingetragenSein(): void
    {
        $verstoesse = self::pruefe([self::gueltig()], ['acme']);

        self::assertStringContainsString('entfernt', implode("\n", $verstoesse));
    }

    public function testAk10ZwoelfLogosZusammenHoechstens150Kb(): void
    {
        $sponsoren = [];
        foreach (range(1, 12) as $i) {
            $sponsoren[] = self::gueltig(slug: 's'.$i, logo: \sprintf('mittel%02d.png', $i));
        }

        // 12 × 13 KB = 156 KB — jede Datei für sich erlaubt, zusammen zu schwer.
        self::assertStringContainsString('150 KB', implode("\n", self::pruefe($sponsoren)));
        self::assertSame([], self::pruefe(\array_slice($sponsoren, 0, 11)));
    }

    /**
     * BF-189 · AK-43: Eine Logodatei ohne Eintrag wird gemeldet — AssetMapper veröffentlicht jede Datei im
     * Verzeichnis, also auch die eines entfernten Sponsors, dessen Datei liegen blieb. Punktdateien (`.DS_Store`)
     * veröffentlicht AssetMapper nicht; ein fehlendes Verzeichnis (heute: kein Sponsor) ist kein Verstoß.
     */
    public function testBf189LogodateiOhneEintragWirdGemeldet(): void
    {
        $verzeichnis = sys_get_temp_dir().'/sponsor-verwaist-'.bin2hex(random_bytes(4));
        mkdir($verzeichnis.'/alt', 0o777, true);
        copy(self::LOGOS.'/acme.png', $verzeichnis.'/acme.png');
        copy(self::LOGOS.'/breit.webp', $verzeichnis.'/geloescht.webp');
        copy(self::LOGOS.'/quadrat.png', $verzeichnis.'/alt/quadrat.png');
        file_put_contents($verzeichnis.'/.DS_Store', 'x');

        try {
            $verstoesse = SponsorRules::unlistedLogos([self::gueltig()], $verzeichnis);
        } finally {
            array_map('unlink', [$verzeichnis.'/acme.png', $verzeichnis.'/geloescht.webp', $verzeichnis.'/alt/quadrat.png', $verzeichnis.'/.DS_Store']);
            rmdir($verzeichnis.'/alt');
            rmdir($verzeichnis);
        }

        self::assertCount(2, $verstoesse, implode("\n", $verstoesse));
        self::assertStringContainsString('`geloescht.webp`', $verstoesse[0].$verstoesse[1]);
        self::assertStringContainsString('`alt/quadrat.png`', $verstoesse[0].$verstoesse[1]);
        self::assertStringNotContainsString('acme.png', implode("\n", $verstoesse));
        self::assertStringNotContainsString('DS_Store', implode("\n", $verstoesse));
    }

    public function testBf189FehlendesVerzeichnisIstKeinVerstoss(): void
    {
        self::assertSame([], SponsorRules::unlistedLogos([], sys_get_temp_dir().'/gibt-es-nicht-'.bin2hex(random_bytes(4))));
    }

    /** @return iterable<string, array{string}> */
    public static function betraege(): iterable
    {
        yield 'Zeichen vor der Zahl' => ['Ab €50 im Monat.'];
        yield 'Zeichen ohne Leerzeichen' => ['Ab 50€.'];
        yield 'Abkürzung vor der Zahl' => ['EUR 50 je Monat.'];
        yield 'Abkürzung klein mit Punkt' => ['Ab 50 Eur. im Monat.'];
        yield 'Wort lb' => ['Mir bezuelen 500 Euro.'];
        yield 'Wort fr, Großschreibung' => ['Nous versons 500 EUROS.'];
        yield 'Wort pt, ohne Leerzeichen' => ['Pagamos 500euros.'];
        yield 'Wort mit Bindestrich' => ['Ein 500-Euro-Paket.'];
        yield 'Wort mit weichem Trennzeichen' => ["Wir zahlen 500 Eu\u{00AD}ro."];
        // Unsichtbare Formatzeichen jenseits der ersten Liste (Hinweis des Reviews im Bau, 2026-12-11).
        yield 'Abkürzung mit Links-rechts-Marke' => ["Ab 50 E\u{200E}UR."];
        yield 'Wort mit Richtungssteuerung' => ["Wir zahlen 500 Eu\u{202C}ro."];
        yield 'Wort mit unsichtbarem Mal-Zeichen' => ["Wir zahlen 500 Eu\u{2062}ro."];
        yield 'Wort mit Grapheme-Joiner' => ["Wir zahlen 500 Eu\u{034F}ro."];
        yield 'Wort mit Variantenwähler' => ["Wir zahlen 500 Eu\u{FE0F}ro."];
        yield 'Abkürzung in voller Breite' => ['Ab ５０ ＥＵＲ.'];
        yield 'Abkürzung in mathematischer Fettschrift' => ["Ab 50 \u{1D404}\u{1D414}\u{1D411}."];
        // BF-233: kaufmännische Kurzformen und Cent-Beträge.
        yield 'Tausend Euro ohne Leerzeichen' => ['Ein Paket für 5TEUR.'];
        yield 'Kilo-Euro klein' => ['Rund 20 keur im Jahr.'];
        yield 'Millionen Euro' => ['Umsatz 2 MEUR.'];
        yield 'Eurocent mit Bindestrich, Mehrzahl' => ['Je Gast 99 Euro-Cents.'];
    }

    /**
     * BF-196 · Ein Text, der kein gültiges UTF-8 ist, ist ein Verstoß — die Regel mit `/u` antwortet auf ihn mit
     * `false` statt mit einem Treffer und ließ jeden Betrag darin durch.
     */
    public function testBf196UngueltigesUtf8WirdGemeldet(): void
    {
        foreach (self::SPRACHEN as $sprache) {
            $verstoesse = implode("\n", self::pruefe([self::gueltig(description: [...self::beschreibung(), $sprache => "Wir zahlen 500 Euro.\xC3"])]));

            self::assertStringContainsString("Kurzbeschreibung in `$sprache` ist kein gültiges UTF-8", $verstoesse, $sprache);
        }
    }

    /**
     * BF-196 · AK-51: €, EUR, Euro und euros in jeder Schreibung, mit und ohne Leerzeichen (Entscheidung
     * 2026-11-14). Gemeldet wird in jeder Sprache mit Sponsor und Sprache.
     */
    #[DataProvider('betraege')]
    public function testBf196JedeSchreibungEinesEurobetragsWirdGemeldet(string $text): void
    {
        foreach (self::SPRACHEN as $sprache) {
            $verstoesse = implode("\n", self::pruefe([self::gueltig(description: [...self::beschreibung(), $sprache => $text])]));

            self::assertStringContainsString("Kurzbeschreibung in `$sprache` nennt einen Eurobetrag", $verstoesse, "„{$text}“ ($sprache) passiert.");
        }
    }

    /**
     * BF-196 · Keine Fehlmeldung an Wörtern, die „eur“ nur enthalten, und keine an Laufzeitwörtern — die bleiben
     * erlaubt, weil sie keinen Preis verraten (Betreiber, 2026-11-14).
     */
    public function testBf196WoerterMitEurUndLaufzeitwoerterBleibenErlaubt(): void
    {
        $beschreibung = [
            'lb' => 'Mir ënnerstëtzen Endlech.lu all Joer an Europa; eis Equipe ass monatlech do.',
            'de' => 'Eure Unterstützung zählt: europaweit tätig, jährlich und monatlich, rund um die Uhr, neuer Euro­pa­park, die teure Rampe, Familie Meurer.',
            // BF-233: „auteur“, „secteur“, „moteur“, „meurt“ enthalten t/k/m + „eur“ — kein Betrag.
            'fr' => "Leur valeur : une heure par mois, chaque année, un acteur européen, un auteur du secteur, un moteur qui ne meurt pas et un chauffeur d'Europe.",
            'en' => 'Europe-wide, yearly and monthly, our neurology team and Eurostar staff.',
            'pt' => 'Anualmente e mensalmente, em toda a Europa, com o nosso eurodeputado.',
        ];

        self::assertSame([], self::pruefe([self::gueltig(description: $beschreibung)]));
    }

    /** @return iterable<string, array{string}> */
    public static function betraegeMitZeichenOhneGlyphe(): iterable
    {
        yield 'Hangul-Füller' => ["Ab 50 Eu\u{3164}ro."];
        yield 'Steuerzeichen BEL' => ["Ab 50 E\x07UR."];
        yield 'Variantenwähler-17' => ["Ab 50 Eu\u{E0100}ro."];
        yield 'Khmer-Vokal' => ["Ab 50 Eu\u{17B4}ro."];
        yield 'leeres Braille-Muster' => ["Ab 50 Eu\u{2800}ro."];
    }

    /**
     * BF-238 · Die Betragsregel überspringt dieselben Zeichen ohne Glyphe, die `Sponsor::isBlank()` als leer kennt —
     * vorher nur Formatzeichen, den Grapheme-Joiner und die Variantenwähler 1 bis 16.
     */
    #[DataProvider('betraegeMitZeichenOhneGlyphe')]
    public function testBf238ZeichenOhneGlypheTrennenKeinenBetrag(string $text): void
    {
        foreach (self::SPRACHEN as $sprache) {
            $verstoesse = implode("\n", self::pruefe([self::gueltig(description: [...self::beschreibung(), $sprache => $text])]));

            self::assertStringContainsString("Kurzbeschreibung in `$sprache` nennt einen Eurobetrag", $verstoesse, "„{$text}“ ($sprache) passiert.");
        }
    }

    /**
     * BF-238 · … aber nicht den Leerraum: Ein Zeilenumbruch trennt Wörter. Fiele er mit den übrigen Steuerzeichen weg,
     * würde aus „Beitrag⏎EUR 500“ das erlaubte „BeitragEUR 500“.
     */
    public function testBf238LeerraumTrenntWoerterFuerDieBetragsregel(): void
    {
        foreach (["Unser Beitrag\nEUR 500 im Jahr.", "Unser Beitrag\r\nEUR 500.", "Unser Beitrag\tEUR 500."] as $text) {
            $verstoesse = implode("\n", self::pruefe([self::gueltig(description: [...self::beschreibung(), 'de' => $text])]));

            self::assertStringContainsString('Kurzbeschreibung in `de` nennt einen Eurobetrag', $verstoesse, json_encode($text, \JSON_THROW_ON_ERROR));
        }
    }

    /**
     * BF-240 · Die Regel prüft zwei Fassungen, eine davon mit Zeichen ohne Glyphe als Leerzeichen. Zeichen ohne Breite
     * im Wortinneren — weiches Trennzeichen, Nullbreiten, Wortverbinder, BOM, Richtungsmarke — werden dort entfernt,
     * nicht ersetzt: Sonst stünde in „Ak­teur“ ein freies „teur“, und die Regel meldete ein „TEUR“.
     */
    public function testBf240UnsichtbaresImWortErzeugtKeinenBetrag(): void
    {
        $beschreibung = [
            'lb' => "Mir sinn Ak\u{00AD}teur a Mo\u{200B}teur vun der Inklusioun.",
            'de' => "Ein Ak\u{00AD}teur aus dem Sek\u{200C}teur, kein Amateur, kein Mon\u{200D}teur.",
            'fr' => "Un au\u{2060}teur du sec\u{FEFF}teur, un mo\u{00AD}teur qui ne meurt pas.",
            'en' => "Our hau\u{200E}teur is gone; no chauf\u{00AD}feur, no ama\u{034F}teur.",
            'pt' => "Um ac\u{200B}tor e um au\u{00AD}tor europeu.",
        ];

        self::assertSame([], self::pruefe([self::gueltig(description: $beschreibung)]));
    }

    /**
     * BF-238 · `Sponsor::GLYPHLESS` ist ausgeschrieben statt `\p{DI}` (die Eigenschaft kennt PCRE2 erst ab 10.40).
     * Dieser Abgleich hält die Liste beim Unicode-Stand der ICU: Jeder Default_Ignorable_Code_Point gilt als leer.
     */
    public function testBf238JedesStandardmaessigIgnorierbareZeichenGiltAlsLeer(): void
    {
        $fehlend = [];
        for ($zeichen = 0; $zeichen <= 0x10FFFF; ++$zeichen) {
            if (\IntlChar::hasBinaryProperty($zeichen, \IntlChar::PROPERTY_DEFAULT_IGNORABLE_CODE_POINT)
                && !Sponsor::isBlank((string) \IntlChar::chr($zeichen))) {
                $fehlend[] = \sprintf('U+%04X', $zeichen);
            }
        }

        self::assertSame([], $fehlend, 'In Sponsor::GLYPHLESS nachtragen.');
    }
}
