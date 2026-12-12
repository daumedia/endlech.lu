<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Sponsor\SponsorRules;
use App\Usage\CollectPayloadNormalizer;
use App\Usage\UsageEventCatalogue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * QA Feature 15, Nachprüfung des Fehlerauftrags (2026-12-11) — Prüfregeln und Zählweg.
 *
 * Unabhängig vom Bau geschrieben: andere Schreibweisen und Verzeichnisse als `SponsorRulesTest`, damit ein Prüflauf
 * nicht nur die Fälle bestätigt, an die der Bau gedacht hat.
 * - BF-189: Logodateien ohne Eintrag, auch in Unterverzeichnissen; Punktdateien und Logos ehemaliger Sponsoren nicht.
 * - BF-196: Eurobeträge in Schreibungen, die der Bau nicht aufgezählt hat.
 * - BF-197: `null` in Beschreibung und Profil wird gemeldet, nicht geworfen.
 * - AK-47: Der Zählaufruf einer Sponsorenseite erreicht Umami mit einer Adresse, die nur diesem Sponsor gehört.
 * - BF-233 (Reproduktion, neu): Euro mit vorangestelltem Mengenzeichen („50 TEUR“, „20 kEUR“, „2 MEUR“) und
 *   zusammengeschrieben („99 Eurocent“) passiert die Betragsregel (AK-51).
 *
 * Die Reproduktion prüft das richtige Verhalten und war beim Schreiben rot; BF-233 ist behoben (2026-12-11, zweiter
 * Bau), sie läuft scharf. `self::offen(…)` bleibt für künftige Reproduktionen: Wer einen Befund behebt, entfernt den
 * Aufruf — und ändert sonst nichts an der Prüfung.
 */
final class Qa15Nachpruefung3Test extends TestCase
{
    private const string LOGOS = __DIR__.'/../../Fixtures/Sponsor/logos';
    private const array SPRACHEN = ['lb', 'de', 'fr', 'en', 'pt'];

    private ?string $verzeichnis = null;

    protected function tearDown(): void
    {
        if (null !== $this->verzeichnis && is_dir($this->verzeichnis)) {
            $dateien = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->verzeichnis, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($dateien as $datei) {
                \assert($datei instanceof \SplFileInfo);
                $datei->isDir() ? rmdir($datei->getPathname()) : unlink($datei->getPathname());
            }
            rmdir($this->verzeichnis);
        }
    }

    private static function offen(string $befund): void
    {
        if ('1' !== getenv('QA15_REPRO')) {
            self::markTestSkipped($befund.' offen — Reproduktion, siehe features/15-sponsoren/qa-report.md (2026-12-11). Scharf mit QA15_REPRO=1.');
        }
    }

    /** @param array<string, string|null>|null $beschreibung */
    private static function sponsor(?array $beschreibung = null, array $profile = [], string $slug = 'acme', string $logo = 'acme.png', ?string $ende = null): Sponsor
    {
        return new Sponsor($slug, 'Acme S.à r.l.', $logo, [new SponsorPeriod('2026-01-01', $ende)], description: $beschreibung, profiles: $profile);
    }

    /** @return array<string, string> */
    private static function beschreibung(string $de): array
    {
        return [...array_fill_keys(self::SPRACHEN, 'Wir bauen Rampen.'), 'de' => $de];
    }

    /** @return list<string> */
    private static function pruefe(Sponsor $sponsor): array
    {
        return SponsorRules::violations([$sponsor], [], self::LOGOS, self::SPRACHEN);
    }

    /**
     * BF-189 · Jede Datei ohne Eintrag wird gemeldet, auch in einem Unterverzeichnis (AssetMapper veröffentlicht es
     * mit). Nicht gemeldet: Punktdateien und das Logo eines ehemaligen Sponsors — er bleibt genannt, sein Logo auch.
     */
    public function testBf189DateienOhneEintragAuchImUnterverzeichnis(): void
    {
        $this->verzeichnis = sys_get_temp_dir().'/qa15-logos-'.bin2hex(random_bytes(4));
        mkdir($this->verzeichnis.'/alt', 0o777, true);
        foreach (['aktiv.png', 'ehemalig.webp', 'liegengeblieben.png', 'alt/vergessen.webp', '.DS_Store'] as $datei) {
            file_put_contents($this->verzeichnis.'/'.$datei, 'x');
        }

        $meldungen = SponsorRules::unlistedLogos([
            self::sponsor(slug: 'aktiv', logo: 'aktiv.png'),
            self::sponsor(slug: 'ehemalig', logo: 'ehemalig.webp', ende: '2025-12-31'),
        ], $this->verzeichnis);

        self::assertCount(2, $meldungen, implode("\n", $meldungen));
        self::assertStringContainsString('`alt/vergessen.webp`', $meldungen[0]);
        self::assertStringContainsString('`liegengeblieben.png`', $meldungen[1]);
    }

    /** @return iterable<string, array{string}> */
    public static function weitereSchreibungen(): iterable
    {
        yield 'Zeichen allein am Satzende' => ['Unser Beitrag in €.'];
        yield 'Zeichen mit Strich-Null' => ['Wir geben 500,– € für Rampen.'];
        yield 'Abkürzung allein' => ['Ein Betrag in EUR.'];
        yield 'Wort in Großbuchstaben' => ['FÜNFHUNDERT EURO IM MONAT.'];
        yield 'Wort in Anführungszeichen' => ['Unser „Euro“-Beitrag.'];
        yield 'Abkürzung mit Schrägstrich' => ['50 EUR/Monat.'];
        yield 'Wort fr mit geschütztem Leerzeichen' => ["Nous versons 500\u{00A0}euros."];
        yield 'Wort pt in Klammern' => ['(quinhentos euros)'];
        yield 'Wort mit Breite-null-Leerzeichen' => ["Wir zahlen 500 Eu\u{200B}ro."];
        yield 'Abkürzung nach Zahl mit Punkt' => ['Rund 1.000.EUR'];
    }

    /** BF-196 · Schreibungen, die der Bau nicht aufgezählt hat, werden ebenfalls gemeldet — mit Sponsor und Sprache. */
    #[DataProvider('weitereSchreibungen')]
    public function testBf196WeitereSchreibungenWerdenGemeldet(string $text): void
    {
        $meldungen = self::pruefe(self::sponsor(self::beschreibung($text)));

        self::assertCount(1, $meldungen, implode("\n", $meldungen));
        self::assertStringContainsString('`acme`', $meldungen[0]);
        self::assertStringContainsString('`de`', $meldungen[0]);
        self::assertStringContainsString('Eurobetrag', $meldungen[0]);
    }

    /** BF-196 · Wörter, die „eur“ nur enthalten, bleiben erlaubt (sonst müsste ein Sponsor „Europa“ umschreiben). */
    public function testBf196WoerterMitEurInnenBleibenErlaubt(): void
    {
        $text = 'Neurologie, Europa, leur équipe, à l’heure, Eure Rampe, Amateure, Feuerwehr, Neuro-Reha, européen.';

        self::assertSame([], self::pruefe(self::sponsor(self::beschreibung($text))));
    }

    /** @return iterable<string, array{string}> */
    public static function vorangestellteMengen(): iterable
    {
        yield 'Tausend Euro (TEUR)' => ['Wir haben 50 TEUR in Rampen investiert.'];
        yield 'Kilo-Euro (kEUR)' => ['Ein Beitrag von 20 kEUR.'];
        yield 'Millionen Euro (MEUR)' => ['Umsatz 2 MEUR.'];
        yield 'Eurocent' => ['Je Gast 99 Eurocent.'];
    }

    /** BF-233 · Reproduktion: Euro mit vorangestelltem Mengenzeichen oder zusammengeschrieben ist ein Eurobetrag (AK-51). */
    #[DataProvider('vorangestellteMengen')]
    public function testBf233EuroMitMengenzeichenWirdGemeldet(string $text): void
    {
        $meldungen = self::pruefe(self::sponsor(self::beschreibung($text)));

        self::assertCount(1, $meldungen, 'Kein Verstoß gemeldet für: '.$text);
        self::assertStringContainsString('Eurobetrag', $meldungen[0]);
    }

    /** BF-197 · `null` an zwei Stellen zugleich: beide gemeldet, mit Sprache bzw. Plattform, kein TypeError. */
    public function testBf197NullInBeschreibungUndProfilZugleich(): void
    {
        $meldungen = self::pruefe(self::sponsor(
            [...array_fill_keys(self::SPRACHEN, 'Wir bauen Rampen.'), 'fr' => null, 'pt' => null],
            ['linkedin' => null],
        ));

        self::assertCount(3, $meldungen, implode("\n", $meldungen));
        self::assertStringContainsString('`fr`', $meldungen[0]);
        self::assertStringContainsString('`pt`', $meldungen[1]);
        self::assertStringContainsString('LinkedIn', $meldungen[2]);
    }

    /**
     * AK-47 · Der Zählaufruf einer Sponsorenseite erreicht Umami mit dem Pfad dieses Sponsors — ohne Abfrage (dort
     * könnte eine Adresse stehen), ohne Anker, ohne Host.
     */
    public function testAk47SponsorenseiteWirdMitEigenerAdresseGezaehlt(): void
    {
        $kennung = '00000000-0000-4000-8000-000000000015';
        $normalizer = new CollectPayloadNormalizer(new UsageEventCatalogue(), $kennung, 'https://endlech.lu');

        $ergebnis = $normalizer->normalize(['type' => 'event', 'payload' => [
            'website' => $kennung,
            'hostname' => 'endlech.lu',
            'url' => 'https://endlech.lu/pt/sponsoren/alpha-sarl?utm_source=newsletter&email=person%40example.lu#oben',
            'title' => 'Alpha S.à r.l. · Patrocinadores · Endlech.lu',
            'referrer' => 'https://mail.example.org/inbox?user=person@example.lu',
            'screen' => '390x844',
            'language' => 'pt-PT',
        ]]);

        self::assertSame('/pt/sponsoren/alpha-sarl', $ergebnis['payload']['url']);
        self::assertStringNotContainsString('person', (string) json_encode($ergebnis));
    }
}
