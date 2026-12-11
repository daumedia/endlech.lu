<?php

declare(strict_types=1);

namespace App\Sponsor;

/**
 * Was ein gültiger Sponsoreneintrag ist (Feature 15, AK-27, AK-28, AK-10).
 *
 * `SponsorRegistryTest` legt jeden Eintrag der Produktionsquelle hier vor und
 * wird rot, sobald eine Angabe fehlt oder widersprüchlich ist — mit Sponsor und
 * Angabe im Text, damit der Fehler ohne Suchen zu beheben ist.
 *
 * ⚠ **Geprüft wird im Prüflauf, nicht zur Laufzeit.** Eine Regel, die beim
 * Rendern würfe, nähme wegen eines Tippfehlers in einem Logo-Namen jede Seite
 * mit — der Footer steht überall.
 */
final class SponsorRules
{
    public const int NAME_MAX = 80;
    public const int QUOTE_MAX = 300;
    public const int DESCRIPTION_MAX = 500;
    public const int LOGO_MAX_BYTES = 25 * 1024;
    public const int FOOTER_MAX_BYTES = 150 * 1024;

    private const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * BF-196, AK-51: €, EUR, Euro, euros — in jeder Schreibung, mit und ohne Leerzeichen
     * („50EUR“, „500 euros“, „Eur.“, „500-Euro-Paket“). „eur“ zählt nur, wo kein Buchstabe
     * davor und keiner dahinter steht: „Europa“, „leur“, „Eure“, „heure“ bleiben erlaubt.
     * BF-233: dazu die kaufmännischen Kurzformen mit Mengenzeichen („TEUR“, „kEUR“, „MEUR“)
     * und „Eurocent“ — „auteur“, „secteur“, „moteur“, „meurt“ bleiben erlaubt, weil vor dem
     * Mengenzeichen ein Buchstabe steht bzw. nach „eur“ einer folgt. „Cent“ allein zählt nicht.
     * Laufzeitwörter („monatlich“) prüft die Regel bewusst nicht — sie verraten keinen
     * Preis (Betreiber, 2026-11-14).
     */
    private const string AMOUNT_PATTERN = '/€|(?<!\p{L})(?:[tkm]?eur(?:os?)?|euro-?cents?)(?!\p{L})/iu';

    /**
     * Zeichen ohne Glyphe, wie `Sponsor::isBlank()` sie kennt (`Sponsor::GLYPHLESS` — Formatzeichen, Steuerzeichen,
     * Grapheme-Joiner, Variantenwähler, Hangul-Füller, leeres Braille-Muster …, BF-238), **ohne Leerraum**: Ein
     * Zeilenumbruch oder Tabulator trennt Wörter, die Seite zeigt zwei Absätze bzw. zwei Wörter. Fiele er in der Fassung
     * „entfernt“ weg, meldete die Regel aus „Eu⏎ro“ ein „Euro“, das niemand liest (H-35; gehalten von
     * `Qa15Nachpruefung10Test::testKontrolleLeerraumImWortErgibtKeinenBetrag`). „le⏎EUR“ meldet seit BF-240 ohnehin die
     * Fassung „als Lücke“.
     *
     * ⚠ Der Leerraum ist ausgeschrieben, nicht `\s` (BF-240): PCRE zählt den mongolischen Vokaltrenner U+180E zu `\s`,
     * Unicode nicht zu White_Space — mit `(?!\s)` blieb er stehen, und „500 E᠎UR“ war für die Regel kein „EUR“.
     */
    private const string INVISIBLE_PATTERN = '/(?![\t\n\x{0B}\f\r\x{85}])['.Sponsor::GLYPHLESS.']/u';

    /**
     * Zeichen ohne Breite: alle Formatzeichen (weiches Trennzeichen, Nullbreiten, Wortverbinder, Richtungsmarken, BOM,
     * Tag-Zeichen), der Grapheme-Joiner und die Variantenwähler 1 bis 16 — die Menge, die die Regel bis zum siebten
     * Fehlerauftrag allein entfernte. In der Fassung „als Lücke“ werden sie entfernt statt ersetzt: Sie stehen im
     * Wortinneren, und als Leerzeichen stünde in „Ak­teur“ ein freies „teur“, die Regel meldete ein „TEUR“.
     */
    private const string ZERO_WIDTH_PATTERN = '/[\p{Cf}\x{034F}\x{FE00}-\x{FE0F}]/u';

    /**
     * @param list<Sponsor> $sponsors
     * @param list<string>  $removedSlugs
     * @param string        $logoDirectory Verzeichnis auf der Platte, in dem die Logos liegen
     * @param list<string>  $locales       die Sprachen der Website (`framework.enabled_locales`) — eine
     *                                     Kurzbeschreibung braucht genau diese (AK-51)
     *
     * @return list<string> ein Satz je Verstoß; leer heißt gültig
     */
    public static function violations(array $sponsors, array $removedSlugs, string $logoDirectory, array $locales): array
    {
        $violations = [];
        $seen = [];
        $sizes = [];

        foreach ($sponsors as $sponsor) {
            $who = 'Sponsor `'.$sponsor->slug.'`';

            if (1 !== preg_match(self::SLUG_PATTERN, $sponsor->slug)) {
                $violations[] = $who.': Adresse nur aus a–z, 0–9 und einzelnen Bindestrichen (EC-05).';
            }
            if (isset($seen[$sponsor->slug])) {
                $violations[] = $who.': Adresse doppelt vergeben.';
            }
            $seen[$sponsor->slug] = true;
            if (\in_array($sponsor->slug, $removedSlugs, true)) {
                $violations[] = $who.': steht zugleich unter den entfernten Adressen (AK-43).';
            }

            // BF-237: leer heißt „nichts Sichtbares“ — `trim()` ließe einen Namen aus geschütztem Leerzeichen durch.
            // BF-239: ungültiges UTF-8 zuerst, wie bei der Kurzbeschreibung — die Seite zeigte an seiner Stelle „�“.
            $name = trim($sponsor->name);
            if (!mb_check_encoding($sponsor->name, 'UTF-8')) {
                $violations[] = $who.': Name ist kein gültiges UTF-8.';
            } elseif (Sponsor::isBlank($sponsor->name)) {
                $violations[] = $who.': Name fehlt.';
            } elseif (mb_strlen($name) > self::NAME_MAX) {
                $violations[] = \sprintf('%s: Name %d Zeichen, erlaubt %d.', $who, mb_strlen($name), self::NAME_MAX);
            }

            foreach (self::periodViolations($sponsor->periods) as $problem) {
                $violations[] = $who.': '.$problem;
            }

            if (null !== $sponsor->website) {
                $host = parse_url($sponsor->website, \PHP_URL_HOST);
                if (!str_starts_with($sponsor->website, 'https://') || !\is_string($host) || '' === $host
                    || false === filter_var($sponsor->website, \FILTER_VALIDATE_URL)) {
                    $violations[] = $who.': Website muss eine vollständige https://-Adresse sein.';
                }
            }

            if (null !== $sponsor->quote) {
                $length = mb_strlen(trim($sponsor->quote));
                if (!mb_check_encoding($sponsor->quote, 'UTF-8')) {
                    $violations[] = $who.': Zitat ist kein gültiges UTF-8.';
                } elseif (Sponsor::isBlank($sponsor->quote)) {
                    $violations[] = $who.': Zitat ist leer — dann ganz weglassen (AK-20).';
                } elseif ($length > self::QUOTE_MAX) {
                    $violations[] = \sprintf('%s: Zitat %d Zeichen, erlaubt %d (AK-19).', $who, $length, self::QUOTE_MAX);
                }
                if (null === $sponsor->quoteLocale || 1 !== preg_match('/^[a-z]{2}$/', $sponsor->quoteLocale)) {
                    $violations[] = $who.': Sprache des Zitats fehlt oder ist kein zweibuchstabiger Code wie `fr` (AK-18).';
                }
            } elseif (null !== $sponsor->quoteLocale) {
                $violations[] = $who.': Sprache angegeben, aber kein Zitat.';
            }

            foreach (self::descriptionViolations($sponsor->description, $locales) as $problem) {
                $violations[] = $who.': '.$problem;
            }
            foreach (self::profileViolations($sponsor->profiles) as $problem) {
                $violations[] = $who.': '.$problem;
            }

            $logoProblem = self::logoViolation($sponsor->logo, $logoDirectory);
            if (null !== $logoProblem) {
                $violations[] = $who.': '.$logoProblem;
            } else {
                $sizes[] = (int) filesize($logoDirectory.'/'.$sponsor->logo);
            }
        }

        // AK-10: Im Footer stehen höchstens zwölf Logos — geprüft wird der ungünstigste Fall.
        rsort($sizes);
        $footerBytes = array_sum(\array_slice($sizes, 0, SponsorDirectory::FOOTER_LIMIT));
        if ($footerBytes > self::FOOTER_MAX_BYTES) {
            $violations[] = \sprintf('Die zwölf größten Logos wiegen zusammen %d KB, erlaubt 150 KB (AK-10).', (int) ceil($footerBytes / 1024));
        }

        return $violations;
    }

    /**
     * BF-189, AK-43: jede Datei im Logo-Verzeichnis, zu der kein Eintrag gehört.
     *
     * AssetMapper veröffentlicht jede Datei unter `assets/images/sponsors/` — auch die eines
     * entfernten Sponsors, dessen Logodatei liegen blieb; sie antwortete weiter mit 200 unter
     * der bisherigen Adresse. Punktdateien (`.DS_Store`) veröffentlicht AssetMapper nicht.
     *
     * ⚠ **Eigene Methode, nicht in `violations()`:** Die übrigen Prüfläufe legen ihre
     * Testsponsoren gegen ein geteiltes Verzeichnis mit weiteren Logos vor. Die echte Liste
     * prüft `SponsorRegistryTest` mit beiden Methoden.
     *
     * @param list<Sponsor> $sponsors alle Einträge der Quelle — auch ehemalige
     *
     * @return list<string> ein Satz je Datei; leer heißt: jede Datei gehört zu einem Eintrag
     */
    public static function unlistedLogos(array $sponsors, string $logoDirectory): array
    {
        if (!is_dir($logoDirectory)) {
            return [];
        }

        $listed = array_map(static fn (Sponsor $s): string => $s->logo, $sponsors);
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($logoDirectory, \FilesystemIterator::SKIP_DOTS),
        );

        $unlisted = [];
        foreach ($files as $file) {
            \assert($file instanceof \SplFileInfo);
            $relative = ltrim(str_replace('\\', '/', substr($file->getPathname(), \strlen($logoDirectory))), '/');
            if (!$file->isFile() || str_starts_with($file->getFilename(), '.') || \in_array($relative, $listed, true)) {
                continue;
            }
            $unlisted[] = $relative;
        }
        sort($unlisted);

        return array_map(
            static fn (string $datei): string => "Logodatei `$datei` unter assets/images/sponsors/ gehört zu keinem Eintrag — AssetMapper liefert sie weiter aus; löschen (AK-43).",
            $unlisted,
        );
    }

    /**
     * @param list<SponsorPeriod> $periods
     *
     * @return list<string>
     */
    private static function periodViolations(array $periods): array
    {
        if ([] === $periods) {
            return ['kein Zeitraum — mindestens einer mit Beginn.'];
        }

        $problems = [];
        $previous = null;
        foreach ($periods as $i => $period) {
            $nr = $i + 1;
            if (!self::isDay($period->start)) {
                $problems[] = "Beginn von Zeitraum $nr ist kein Tag im Format JJJJ-MM-TT.";
                continue;
            }
            if (null !== $period->end && !self::isDay($period->end)) {
                $problems[] = "Ende von Zeitraum $nr ist kein Tag im Format JJJJ-MM-TT.";
                continue;
            }
            if (null !== $period->end && $period->end < $period->start) {
                $problems[] = "Ende von Zeitraum $nr liegt vor dem Beginn.";
            }
            if (null !== $previous) {
                if ($period->start < $previous->start) {
                    $problems[] = "Zeitraum $nr steht vor einem früheren — Reihenfolge nach Beginn.";
                } elseif (null === $previous->end || $previous->end >= $period->start) {
                    $problems[] = "Zeitraum $nr überlappt den vorigen (nur der letzte darf ohne Ende sein).";
                }
            }
            $previous = $period;
        }

        return $problems;
    }

    /**
     * AK-51: alle Sprachen der Website oder keine, je 1–500 Zeichen, kein Betrag. Ein Betrag
     * in der Beschreibung verriete, was gezahlt wird — oder machte aus der Seite eine Anzeige
     * (AK-14, VB-01).
     *
     * @param array<string, string|null>|null $description
     * @param list<string>               $locales
     *
     * @return list<string>
     */
    private static function descriptionViolations(?array $description, array $locales): array
    {
        if (null === $description) {
            return [];
        }

        $problems = [];
        foreach (array_diff($locales, array_keys($description)) as $fehlt) {
            $problems[] = "Kurzbeschreibung fehlt in der Sprache `$fehlt` — alle Sprachen der Website oder keine (AK-51).";
        }
        foreach ($description as $locale => $text) {
            if (!\in_array($locale, $locales, true)) {
                $problems[] = "Kurzbeschreibung in `$locale`, einer Sprache, die die Website nicht führt.";
                continue;
            }
            // BF-197: `null` („kommt noch“) ist ein Verstoß mit Sprache, kein TypeError, der alle weiteren verschluckt.
            if (!\is_string($text)) {
                $problems[] = "Kurzbeschreibung in `$locale` fehlt (kein Text) — alle Sprachen der Website oder keine (AK-51).";
                continue;
            }
            // Mit `/u` antwortet die Betragsregel auf ungültiges UTF-8 mit `false` statt mit einem Treffer.
            if (!mb_check_encoding($text, 'UTF-8')) {
                $problems[] = "Kurzbeschreibung in `$locale` ist kein gültiges UTF-8.";
                continue;
            }
            $length = mb_strlen(trim($text));
            if (Sponsor::isBlank($text)) {
                $problems[] = "Kurzbeschreibung in `$locale` ist leer.";
            } elseif ($length > self::DESCRIPTION_MAX) {
                $problems[] = \sprintf('Kurzbeschreibung in `%s` hat %d Zeichen, erlaubt %d (AK-51).', $locale, $length, self::DESCRIPTION_MAX);
            }
            if (self::namesAmount($text)) {
                $problems[] = "Kurzbeschreibung in `$locale` nennt einen Eurobetrag (AK-51, AK-14).";
            }
        }

        return $problems;
    }

    /**
     * Ob ein Text einen Eurobetrag nennt (AK-51, AK-14). Geprüft werden zwei Fassungen (BF-240), gemeldet wird, wenn
     * eine von beiden einen Betrag enthält:
     * - **entfernt** — Zeichen ohne Glyphe fallen weg: „Eu­ro“ und „E​UR“ sind wieder „Euro“ und „EUR“;
     * - **als Lücke** — dieselben Zeichen werden zum Leerzeichen, die ohne Breite fallen weg: „fünfzig⠀Euro“ bleibt
     *   „fünfzig Euro“ statt zu „fünfzigEuro“ zu verkleben, wo die Wortgrenze vor „Euro“ fehlte.
     * Was Stand 6 (nur Zeichen ohne Breite entfernt) meldete, meldet so mindestens eine der beiden Fassungen.
     * Breite Formen („ＥＵＲ“) bildet danach NFKC auf gewöhnliche Buchstaben ab.
     */
    private static function namesAmount(string $text): bool
    {
        $entfernt = (string) preg_replace(self::INVISIBLE_PATTERN, '', $text);
        $alsLuecke = (string) preg_replace(self::INVISIBLE_PATTERN, ' ', (string) preg_replace(self::ZERO_WIDTH_PATTERN, '', $text));

        foreach ([$entfernt, $alsLuecke] as $fassung) {
            $vergleichbar = (string) (\Normalizer::normalize($fassung, \Normalizer::FORM_KC) ?: $fassung);
            if (1 === preg_match(self::AMOUNT_PATTERN, $vergleichbar)) {
                return true;
            }
        }

        return false;
    }

    /**
     * AK-53: nur bekannte Plattformen, nur `https://`, und der Host gehört zur Plattform.
     *
     * @param array<string, string|null> $profiles
     *
     * @return list<string>
     */
    private static function profileViolations(array $profiles): array
    {
        $problems = [];
        foreach ($profiles as $key => $url) {
            $platform = SponsorPlatform::tryFrom((string) $key);
            if (null === $platform) {
                $problems[] = "Profil `$key` ist keine erlaubte Plattform (Instagram, Facebook, LinkedIn).";
                continue;
            }
            // BF-197: wie bei der Beschreibung — `null` wird gemeldet, nicht geworfen.
            if (!\is_string($url) || !str_starts_with($url, 'https://') || false === filter_var($url, \FILTER_VALIDATE_URL) || !$platform->owns($url)) {
                $problems[] = \sprintf('Profil %s muss eine https://-Adresse auf %s sein (AK-53).', $platform->label(), implode(' oder ', $platform->hosts()));
            }
        }

        return $problems;
    }

    private static function isDay(string $value): bool
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return false !== $day && $day->format('Y-m-d') === $value;
    }

    /** AK-28: nur PNG und WebP, erkannt am Inhalt, nicht an der Endung; AK-10: höchstens 25 KB. */
    private static function logoViolation(string $logo, string $directory): ?string
    {
        if ('' === $logo || str_contains($logo, '/') || str_contains($logo, '\\')) {
            return 'Logo muss ein Dateiname ohne Pfad sein.';
        }

        $extension = strtolower(pathinfo($logo, \PATHINFO_EXTENSION));
        if (!\in_array($extension, ['png', 'webp'], true)) {
            return "Logo `$logo` muss PNG oder WebP sein (AK-28).";
        }

        $path = $directory.'/'.$logo;
        if (!is_file($path)) {
            return "Logo `$logo` liegt nicht unter assets/images/sponsors/.";
        }

        $head = (string) file_get_contents($path, false, null, 0, 12);
        $isPng = str_starts_with($head, "\x89PNG\r\n\x1a\n");
        $isWebp = str_starts_with($head, 'RIFF') && 'WEBP' === substr($head, 8, 4);
        if (('png' === $extension && !$isPng) || ('webp' === $extension && !$isWebp)) {
            return "Logo `$logo` ist dem Inhalt nach kein ".strtoupper($extension).' (AK-28).';
        }

        $size = (int) filesize($path);
        if ($size > self::LOGO_MAX_BYTES) {
            return \sprintf('Logo `%s` wiegt %d KB, erlaubt 25 KB (AK-10).', $logo, (int) ceil($size / 1024));
        }

        return null;
    }
}
