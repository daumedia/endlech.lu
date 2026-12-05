<?php

declare(strict_types=1);

namespace App\Tests\Unit\Press;

use App\Press\BoilerplateLength;
use App\Press\PressAssetKind;
use App\Press\PressRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Intl\Languages;

/**
 * Struktur des Presse-Kits (Feature 05).
 *
 * Die Spec verspricht Eigenschaften, die man der Seite nicht ansieht: drei
 * Textlängen, jede Markenvariante genau einmal, mindestens zwei freigegebene
 * Zitate, ein Fotocredit am Porträt. Ohne diesen Lauf verschwindet all das beim
 * ersten Mal, an dem jemand unter Zeitdruck eine Datei austauscht.
 *
 * ⚠ Der schärfste Test ist `testJedeMaterialartGenauEinmal`. Ein Paket ohne
 * Dunkelvariante zwingt eine Redaktion, die auf dunklem Grund layoutet, das Logo
 * selbst umzufärben — und genau das verbieten die Nutzungsbedingungen, die im
 * selben Paket liegen.
 */
final class PressRegistryTest extends TestCase
{
    private PressRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new PressRegistry();
    }

    /** AK-07: drei Längen, jede genau einmal. */
    public function testDreiBeschreibungstexteInDreiLaengen(): void
    {
        $laengen = $this->registry->boilerplates();

        self::assertCount(3, $laengen);
        self::assertSame(
            [BoilerplateLength::SHORT, BoilerplateLength::MEDIUM, BoilerplateLength::LONG],
            $laengen,
            'Die Reihenfolge ist die Leserichtung: kurz vor mittel vor lang.',
        );
    }

    /** AK-08: Die Grenzen stehen im Enum und sind aufsteigend und disjunkt-sinnvoll. */
    public function testDieWortgrenzenSindPlausibel(): void
    {
        foreach ($this->registry->boilerplates() as $laenge) {
            self::assertLessThan(
                $laenge->maxWords(),
                $laenge->minWords(),
                sprintf('%s: Untergrenze liegt nicht unter der Obergrenze.', $laenge->value),
            );
            self::assertGreaterThanOrEqual($laenge->minWords(), $laenge->approxWords());
            self::assertLessThanOrEqual($laenge->maxWords(), $laenge->approxWords());
        }
    }

    /** AK-18: jede der fünf Materialarten genau einmal — keine fehlt, keine doppelt. */
    public function testJedeMaterialartGenauEinmal(): void
    {
        $arten = array_map(static fn ($a) => $a->kind, $this->registry->assets());

        self::assertCount(\count(PressAssetKind::cases()), $arten);
        foreach (PressAssetKind::cases() as $art) {
            self::assertSame(
                1,
                \count(array_filter($arten, static fn ($a) => $a === $art)),
                sprintf('Materialart %s ist nicht genau einmal vertreten.', $art->value),
            );
        }
    }

    /** AK-16/AK-35: jede Datei trägt Pfad, Format und eine Bezeichnung. */
    public function testJedesMaterialTraegtPfadFormatUndBezeichnung(): void
    {
        foreach ($this->registry->assets() as $asset) {
            self::assertNotSame('', trim($asset->publicPath));
            self::assertStringStartsNotWith('/', $asset->publicPath, 'Pfade sind relativ zu public/.');
            self::assertNotSame('', trim($asset->format));
            self::assertNotSame('', trim($asset->labelKey()));
            self::assertNotSame('', trim($asset->fileName()));
        }
    }

    /** AK-24: Ein Porträt ohne Urheberangabe ist nicht freigabefähig. */
    public function testDasPortraetTraegtEinenBildnachweis(): void
    {
        foreach ($this->registry->assets() as $asset) {
            if ($asset->kind->isPortrait()) {
                self::assertNotNull($asset->creditKey, 'Das Porträt hat keinen Fotocredit.');
                self::assertNotSame('', trim((string) $asset->creditKey));

                return;
            }
        }

        self::fail('Es gibt kein Porträt im Material.');
    }

    /** AK-25: mindestens zwei Zitate, jedes mit Name und Funktion. */
    public function testMindestensZweiZitateMitNameUndFunktion(): void
    {
        $zitate = $this->registry->quotes();

        self::assertGreaterThanOrEqual(2, \count($zitate));
        foreach ($zitate as $zitat) {
            self::assertNotSame('', trim($zitat->textKey));
            self::assertNotSame('', trim($zitat->personName));
            self::assertNotSame('', trim($zitat->roleKey));
        }
    }

    /** AK-26: Meldungen stehen absteigend — die neueste zuerst. */
    public function testMeldungenStehenAbsteigend(): void
    {
        $daten = array_map(
            static fn ($r) => $r->date->getTimestamp(),
            $this->registry->releases(),
        );
        $sortiert = $daten;
        rsort($sortiert);

        self::assertSame($sortiert, $daten, 'Die Meldungen stehen nicht mit der neuesten zuerst.');
    }

    /** AK-45: Berichte stehen absteigend — der neueste zuerst. */
    public function testBerichteStehenAbsteigend(): void
    {
        $daten = array_map(
            static fn ($b) => $b->date->getTimestamp(),
            $this->registry->coverage(),
        );
        $sortiert = $daten;
        rsort($sortiert);

        self::assertSame($sortiert, $daten, 'Die Berichte stehen nicht mit dem neuesten zuerst.');
    }

    /**
     * AK-45: Jeder Bericht trägt Medium, Titel, eine gültige Sprache und eine
     * HTTPS-Adresse.
     *
     * ⚠ Die Sprache wird gegen die Intl-Sprachliste geprüft, nicht gegen die
     * Sprachen der Website: Ein Bericht darf auch auf Niederländisch erschienen
     * sein. Ein Tippfehler wie `eng` ergäbe aber ein `lang`, das kein Screenreader
     * kennt, und einen leeren Sprachhinweis.
     */
    public function testJederBerichtIstVollstaendig(): void
    {
        foreach ($this->registry->coverage() as $bericht) {
            self::assertNotSame('', trim($bericht->outlet));
            self::assertNotSame('', trim($bericht->headline));
            self::assertTrue(Languages::exists($bericht->language), sprintf(
                '„%s" ist kein Sprachcode (%s).', $bericht->language, $bericht->headline,
            ));
            self::assertStringStartsWith('https://', $bericht->url, sprintf(
                'Der Bericht „%s" verweist nicht auf eine HTTPS-Adresse.', $bericht->headline,
            ));
            self::assertNotFalse(filter_var($bericht->url, \FILTER_VALIDATE_URL));
            if (null !== $bericht->author) {
                self::assertNotSame('', trim($bericht->author));
            }
        }
    }

    /**
     * BF-95 / OF-09 · Jede Materialdatei muss unter `public/` liegen.
     *
     * ⚠ **Das ist die Antwort auf OF-09, und sie lautet: ein Prüflauf statt eines
     * Fehlerzustands.** Die Frage war, ob eine fehlende Vorschaudatei ihre Kachel
     * ausblenden soll. Dagegen sprechen drei Dinge: Es kostete bei **jedem**
     * Seitenaufruf vier Dateisystemzugriffe für einen Fall, der nur durch einen
     * Fehler im Repository entsteht; eine ausgeblendete Kachel verbirgt den Mangel
     * vor dem Besucher **und** vor dem Betreiber; und die Dateien sind committet,
     * ihre Existenz ist damit zur Bauzeit entscheidbar. Am 2026-08-30 liefen genau
     * vier Bildanfragen in HTTP 404 und zeigten dem Leser das Bruchbild-Symbol des
     * Browsers — dieser Lauf wäre damals rot gewesen.
     *
     * Dasselbe Muster wie `RouteDirectoryCollisionTest` (BF-100): die Ursache
     * prüfen, nicht das Verhalten abfangen.
     */
    public function testJedeMaterialdateiLiegtUnterPublic(): void
    {
        $public = \dirname(__DIR__, 3).'/public/';

        foreach ($this->registry->assets() as $asset) {
            $pfad = $public.$asset->publicPath;

            self::assertFileExists(
                $pfad,
                sprintf(
                    'BF-95: „%s" steht in der Materialliste, fehlt aber unter public/ — '
                    .'die Vorschaukachel zeigte dem Leser ein Bruchbild.',
                    $asset->publicPath,
                ),
            );
            self::assertGreaterThan(
                0,
                (int) filesize($pfad),
                sprintf('„%s" ist leer.', $asset->publicPath),
            );
        }
    }
}
