<?php

declare(strict_types=1);

namespace App\Tests\Functional\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Sponsor\SponsorRules;
use App\Tests\AbstractWebTestCase;
use App\Tests\Support\Sponsor\TestSponsors;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * QA Feature 15, Nachprüfung des sechsten Fehlerauftrags (2026-12-11, achte Prüfung) — die Seite und „leer“.
 *
 * BF-238 (Befund, niedrig), zweite Richtung: `Sponsor::isBlank()` soll dafür sorgen, dass Seite und Prüflauf dasselbe
 * für leer halten. Die Vorlage entscheidet beim Zitat aber mit `{% if sponsor.quote %}` — Twig hält den Text „0“ für
 * falsch. Ein Zitat „0“ besteht die Regeln und fehlt auf der Seite ganz (AK-16: „das Zitat des Sponsors, falls
 * vereinbart“). Die Kontrolle mit „1“ läuft immer und zeigt, dass die Prüfung ein Ein-Zeichen-Zitat findet.
 *
 * Seit dem siebten Fehlerauftrag (2026-12-11) behoben: Die Vorlage fragt `sponsor.hasQuote()`, dieselbe Regel wie
 * der Prüflauf. Die Reproduktion läuft deshalb immer.
 */
final class Qa15Nachpruefung8SeitenTest extends AbstractWebTestCase
{
    private const string LOGOS = __DIR__.'/../../Fixtures/Sponsor/logos';

    /** @return iterable<string, array{string}> */
    public static function sprachen(): iterable
    {
        foreach (['lb', 'de', 'fr', 'en', 'pt'] as $sprache) {
            yield $sprache => [$sprache];
        }
    }

    private static function zitatAufDerSeite(string $sprache, string $zitat): void
    {
        $sponsor = new Sponsor('ziffer', 'Ziffer S.A.', 'acme.png', [new SponsorPeriod('2026-01-01')], 'https://ziffer.example', $zitat, 'fr');
        self::assertSame([], SponsorRules::violations([$sponsor], [], self::LOGOS, ['lb', 'de', 'fr', 'en', 'pt']), 'Vorbedingung: Der Eintrag besteht die Regeln.');

        $client = static::createClient();
        TestSponsors::use($client, [$sponsor]);
        $client->request('GET', "/$sprache/sponsoren/ziffer");
        self::assertResponseIsSuccessful();

        $dom = \Dom\HTMLDocument::createFromString((string) $client->getResponse()->getContent(), \LIBXML_NOERROR);
        $zitate = $dom->querySelectorAll('main figure blockquote[lang="fr"]');
        self::assertSame(1, $zitate->length, "/$sprache/sponsoren/ziffer: Das vereinbarte Zitat „{$zitat}“ fehlt (AK-16).");
        self::assertStringContainsString($zitat, (string) $zitate->item(0)?->textContent);
    }

    /** Kontrolle: Ein Zitat aus einem einzigen Zeichen steht auf der Seite. */
    #[DataProvider('sprachen')]
    public function testKontrolleZitatEinsStehtAufDerSeite(string $sprache): void
    {
        self::zitatAufDerSeite($sprache, '1');
    }

    /** BF-238 · Ein Zitat „0“ besteht die Regeln — dann steht es auch auf der Seite. */
    #[DataProvider('sprachen')]
    public function testBf238ZitatNullStehtAufDerSeite(string $sprache): void
    {
        self::zitatAufDerSeite($sprache, '0');
    }
}
