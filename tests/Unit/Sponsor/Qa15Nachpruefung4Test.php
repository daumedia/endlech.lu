<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Sponsor\SponsorRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * QA Feature 15, Nachprüfung des zweiten Fehlerauftrags (2026-12-11) — Betragsregel nach BF-233.
 *
 * Unabhängig vom Bau geschrieben, mit Schreibweisen, die weder `SponsorRulesTest` noch `Qa15Nachpruefung3Test`
 * aufzählen: das Mengenzeichen vor dem ausgeschriebenen „Euro“, die Kurzform in Klammern, „Eurocents“ ohne
 * Bindestrich, ein weiches Trennzeichen mitten in „Eurocent“ und „TEUR“ in voller Breite. Gegen das Muster vor dem
 * zweiten Bau (`/€|(?<!\p{L})eur(?:os?)?(?!\p{L})/iu`, nach derselben Normalisierung) wäre jeder dieser Fälle
 * ungemeldet geblieben.
 *
 * Die Gegenseite: Wörter, in denen „eur“ hinter einem Buchstaben oder vor einem steht, bleiben erlaubt — auch solche,
 * die mit t, k oder m davor gebaut sind. Bewusst NICHT festgehalten: „Cent“ allein (Entscheidung zu BF-233) und
 * zusammengesetzte Wörter wie „Euroschlüssel“ — beides ist keine Zusage, sondern Folge der Regel.
 */
final class Qa15Nachpruefung4Test extends TestCase
{
    private const string LOGOS = __DIR__.'/../../Fixtures/Sponsor/logos';
    private const array SPRACHEN = ['lb', 'de', 'fr', 'en', 'pt'];

    /** @return iterable<string, array{string, string}> */
    public static function weitereKurzformen(): iterable
    {
        yield 'Tausend Euro ausgeschrieben (de)' => ['de', 'Wir geben 50 TEuro für Rampen.'];
        yield 'Kilo-Euro ausgeschrieben (lb)' => ['lb', 'Mir ginn 20 kEuro all Joer.'];
        yield 'Kurzform in Klammern (fr)' => ['fr', 'Un soutien annuel (5 TEUR) pour les rampes.'];
        yield 'Eurocents ohne Bindestrich (en)' => ['en', 'Only 99 Eurocents per guest.'];
        yield 'Eurocent mit weichem Trennzeichen (pt)' => ['pt', "Apenas 99 Euro\u{00AD}cent por visita."];
        yield 'TEUR in voller Breite (de)' => ['de', 'Ein Beitrag von 5 ＴＥＵＲ.'];
    }

    #[DataProvider('weitereKurzformen')]
    public function testBf233WeitereKurzformenWerdenGemeldet(string $sprache, string $text): void
    {
        $verstoesse = self::pruefe([$sprache => $text]);

        self::assertCount(1, $verstoesse, implode("\n", $verstoesse));
        self::assertStringContainsString('`qa4`', $verstoesse[0]);
        self::assertStringContainsString("`$sprache`", $verstoesse[0]);
        self::assertStringContainsString('Eurobetrag', $verstoesse[0]);
    }

    public function testBf233WoerterMitTkmVorEurBleibenErlaubt(): void
    {
        self::assertSame([], self::pruefe([
            'lb' => 'Eis Feierwon an d’Teuerung: neier Kurs.',
            'de' => 'Die Steuer, die teure Kreuzung, die Feuerwehr und ein neuer Kurs.',
            'fr' => 'Un lecteur, un meurtre au théâtre, le secteur et son moteur.',
            'en' => 'A Keurig machine and an amateur chauffeur.',
            'pt' => 'O teu amigo e o meu monitor.',
        ]));
    }

    /**
     * @param array<string, string> $abweichend Sprache → Text; die übrigen Sprachen tragen einen unauffälligen Satz
     *
     * @return list<string>
     */
    private static function pruefe(array $abweichend): array
    {
        $beschreibung = array_fill_keys(self::SPRACHEN, 'Wir bauen Rampen.');
        $sponsor = new Sponsor('qa4', 'QA4 S.à r.l.', 'acme.png', [new SponsorPeriod('2026-01-01')], description: [...$beschreibung, ...$abweichend]);

        return SponsorRules::violations([$sponsor], [], self::LOGOS, self::SPRACHEN);
    }
}
