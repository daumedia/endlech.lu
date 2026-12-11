<?php

declare(strict_types=1);

namespace App\Tests\Functional\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Tests\AbstractWebTestCase;
use App\Tests\Support\Sponsor\TestSponsors;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * QA Feature 15, Nachprüfung des vierten Fehlerauftrags (BF-235, 2026-12-11).
 *
 * Der Bau hat Website- **und** Profilknöpfe der Linkzeile auf `rounded-3xl` gestellt (Freigabe: „beide Knöpfe“).
 * `Qa15Nachpruefung5Test::testBf235…` wählt die Knöpfe über ihren sichtbaren Text mit dem Sponsornamen — ein
 * Profilknopf zeigt nur den Plattformnamen und fällt dort heraus (Gegenprobe: Profilknöpfe zurück auf `rounded-full`,
 * der Lauf bleibt grün, `qa/15/QA6-gegenprobe.ausgabe.txt`). Dieser Prüflauf nimmt jeden bezahlten Link der Linkzeile,
 * auch ohne Website (EC-14), und verlangt die freigegebene Eckform an jedem. Er prüft die Klasse; dass sie im Browser
 * keinen Text schneidet, belegt die Messreihe `qa/15/QA6-messung-auswertung.ausgabe.txt`.
 */
final class Qa15Nachpruefung6Test extends AbstractWebTestCase
{
    /** @return iterable<string, array{string, string, int}> */
    public static function seiten(): iterable
    {
        foreach (['lb', 'de', 'fr', 'en', 'pt'] as $sprache) {
            yield "$sprache mit Website" => [$sprache, 'lang', 4];
            yield "$sprache nur Profile" => [$sprache, 'nur-profil', 3];
        }
    }

    #[DataProvider('seiten')]
    public function testBf235JederKnopfDerLinkzeileTraegtDieFesteRundung(string $sprache, string $slug, int $anzahl): void
    {
        $client = static::createClient();
        TestSponsors::use($client, self::sponsoren());
        $client->request('GET', "/$sprache/sponsoren/$slug");
        self::assertResponseIsSuccessful();
        $dom = \Dom\HTMLDocument::createFromString((string) $client->getResponse()->getContent(), \LIBXML_NOERROR);

        $links = $dom->querySelectorAll('main a[rel~="sponsored"]');
        self::assertSame($anzahl, $links->length, "/$sprache/sponsoren/$slug: Zahl der Knöpfe in der Linkzeile.");
        foreach ($links as $link) {
            $klassen = preg_split('/\s+/', trim((string) $link->getAttribute('class')), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
            $was = "/$sprache/sponsoren/$slug · „".trim((string) $link->textContent).'“';
            self::assertContains('rounded-3xl', $klassen, "$was: nicht die freigegebene Eckform (BF-235).");
            self::assertNotContains('rounded-full', $klassen, "$was: rounded-full schneidet einen mehrzeiligen Knopf (BF-235).");
        }
    }

    /** @return list<Sponsor> */
    private static function sponsoren(): array
    {
        $profile = [
            'instagram' => 'https://www.instagram.com/beispiel/',
            'facebook' => 'https://www.facebook.com/beispiel',
            'linkedin' => 'https://lu.linkedin.com/company/beispiel',
        ];

        return [
            new Sponsor(
                slug: 'lang',
                name: 'Grundstücksverwaltungs- und Projektentwicklungsgesellschaft Lux',
                logo: 'acme.png',
                periods: [new SponsorPeriod('2026-03-01')],
                website: 'https://lang.example',
                profiles: $profile,
            ),
            new Sponsor(
                slug: 'nur-profil',
                name: 'Versicherungsgesellschaftsverbundzentrale Luxemburg',
                logo: 'quadrat.png',
                periods: [new SponsorPeriod('2026-07-01')],
                profiles: $profile,
            ),
        ];
    }
}
