<?php

declare(strict_types=1);

namespace App\Sponsor;

/**
 * Ein Sponsor von Endlech.lu (Feature 15).
 *
 * ⚠ **Es gibt kein Feld für einen Betrag, eine Laufzeitart oder eine Person** —
 * und das ist die Zusage, nicht ein Versäumnis. Alle zahlen dasselbe Paket,
 * und ob monatlich oder jährlich, verriete den Betrag (AK-14). Das Zitat ist mit
 * dem Firmennamen gezeichnet, nie mit einem Personennamen (AK-44). Wer hier ein
 * Feld ergänzt, ändert, was die Website über Sponsoren sagen kann.
 *
 * ⚠ **Name, Zitat und Kurzbeschreibung stehen nicht im Übersetzungskatalog.** Eigennamen werden
 * nicht übersetzt, und das Zitat bleibt in der Sprache, in der der Sponsor es
 * geschrieben hat (AK-18). Deshalb braucht ein neuer Sponsor keine Änderung an
 * den fünf Katalogen (AK-26).
 *
 * Was ein gültiger Eintrag ist, prüft `SponsorRules` (AK-27).
 */
final readonly class Sponsor
{
    /**
     * Zeichen ohne Glyphe (BF-238), als Inhalt einer Zeichenklasse: Steuerzeichen (`\p{Cc}`), Formatzeichen
     * (`\p{Cf}` — Nullbreite, weiches Trennzeichen, Richtungsmarken, BOM, Tag-Zeichen), die übrigen
     * Default_Ignorable_Code_Points aus Unicode — Grapheme-Joiner U+034F, Hangul-Füller U+115F, U+1160, U+3164, U+FFA0,
     * Khmer-Vokale U+17B4/U+17B5, mongolische Variantenwähler U+180B–U+180F, Variantenwähler U+FE00–U+FE0F und
     * U+E0100–U+E01EF samt der reservierten Stellen U+2065, U+FFF0–U+FFF8 und U+E0000–U+E0FFF — und das leere
     * Braille-Muster U+2800.
     *
     * ⚠ **Ausgeschrieben statt `\p{DI}`:** Die Eigenschaft kennt PCRE2 erst ab 10.40; mit einer älteren Bibliothek
     * scheiterte das Muster beim Übersetzen, `preg_match()` gäbe `false`, und jeder Text gälte als nicht leer.
     * `SponsorRulesTest` gleicht die Liste mit ICU ab.
     */
    public const string GLYPHLESS = '\p{Cc}\p{Cf}\x{034F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{2065}'
        .'\x{2800}\x{3164}\x{FE00}-\x{FE0F}\x{FFA0}\x{FFF0}-\x{FFF8}\x{E0000}-\x{E0FFF}';

    /**
     * @param string              $slug        letzter Teil der Adresse, nur a–z, 0–9 und Bindestrich
     * @param string              $name        Anzeigename, höchstens 80 Zeichen
     * @param string              $logo        Dateiname unter `assets/images/sponsors/`, PNG oder WebP
     * @param list<SponsorPeriod> $periods     zeitlich geordnet, ohne Überlappung
     * @param string|null         $website     `https://…`, wird nur verlinkt, solange der Sponsor aktiv ist
     * @param string|null         $quote       höchstens 300 Zeichen, in der Originalsprache
     * @param string|null         $quoteLocale Sprache des Zitats (ISO 639-1), Pflicht, sobald es ein Zitat gibt
     * @param array<string, string>|null $description Kurzbeschreibung je Sprache (`lb`, `de`, `fr`, `en`, `pt`),
     *                                                je höchstens 500 Zeichen — alle fünf oder keine (AK-49, AK-51)
     * @param array<string, string> $profiles Profiladressen je Plattform, Schlüssel aus `SponsorPlatform`
     *                                        (`instagram`, `facebook`, `linkedin`), AK-52, AK-53
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $logo,
        public array $periods,
        public ?string $website = null,
        public ?string $quote = null,
        public ?string $quoteLocale = null,
        public ?array $description = null,
        public array $profiles = [],
    ) {
    }

    /** Die Kurzbeschreibung in einer Sprache — oder null, wenn keine vereinbart ist (AK-50). */
    public function descriptionIn(string $locale): ?string
    {
        return $this->description[$locale] ?? null;
    }

    /**
     * Ein Text ohne sichtbares Zeichen: nur Leerraum (`\s`), Trennzeichen wie geschütztes oder ideografisches
     * Leerzeichen (`\p{Z}`) und Zeichen ohne Glyphe (`GLYPHLESS`) — was `trim()` und Twigs `trim` nicht kennen.
     * Dieselbe Regel für die Absätze der Seite, das Zitat (`hasQuote()`) und die Leerprüfung in `SponsorRules` (BF-198,
     * BF-237, BF-238): Was die Seite als leer behandelt, meldet der Prüflauf als leer.
     *
     * Ungültiges UTF-8 gilt als nicht leer (das Muster passt dann nicht); `SponsorRules` meldet es eigens (BF-239).
     */
    public static function isBlank(string $text): bool
    {
        return 1 === preg_match('/^[\s\p{Z}'.self::GLYPHLESS.']*$/u', $text);
    }

    /**
     * Ob das Zitat auf der Seite steht: vereinbart und mit sichtbarem Text (AK-16, AK-20). Die Vorlage fragt hier statt
     * Twigs Wahrheitswert, der ein Zitat „0“ verschluckte und eines aus geschütztem Leerzeichen als leeren Kasten zeigte
     * (BF-238, H-32) — so sperrt die Seite einen leeren Kasten auch dann, wenn der Prüflauf übersprungen wurde.
     */
    public function hasQuote(): bool
    {
        return null !== $this->quote && !self::isBlank($this->quote);
    }

    /**
     * Die Kurzbeschreibung als Absätze: je Zeile einer, Leerzeilen fallen weg (EC-13, BF-198) — auch solche aus
     * geschütztem Leerzeichen, Geviertleerzeichen oder Zeichen ohne Glyphe (`isBlank()`).
     *
     * @return list<string> leer, wenn keine Beschreibung vereinbart ist oder sie nur aus Leerraum besteht
     */
    public function descriptionParagraphs(string $locale): array
    {
        $zeilen = preg_split('/\r\n|\r|\n/', $this->descriptionIn($locale) ?? '') ?: [];

        return array_values(array_filter($zeilen, static fn (string $zeile): bool => !self::isBlank($zeile)));
    }

    /**
     * Die Profile in der Reihenfolge von `SponsorPlatform` (Instagram, Facebook, LinkedIn).
     * Unbekannte Schlüssel fallen hier weg; `SponsorRules` meldet sie.
     *
     * @return list<array{platform: SponsorPlatform, url: string}>
     */
    public function profileLinks(): array
    {
        $links = [];
        foreach (SponsorPlatform::cases() as $platform) {
            if (isset($this->profiles[$platform->value])) {
                $links[] = ['platform' => $platform, 'url' => $this->profiles[$platform->value]];
            }
        }

        return $links;
    }

    /** Logischer Pfad für AssetMapper (`asset()`). */
    public function logoPath(): string
    {
        return SponsorRegistry::LOGO_DIRECTORY.'/'.$this->logo;
    }
}
