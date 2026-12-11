<?php

declare(strict_types=1);

namespace App\Tests\Functional\Sponsor;

use App\Tests\AbstractWebTestCase;
use App\Tests\Support\Sponsor\TestSponsors;

/**
 * BF-188 · Die Entfernung gewinnt (EC-08) auch dort, wo die Reproduktion der QA nicht hinsieht.
 *
 * `Qa15SponsorSeitenTest::testBf188…` prüft Footer, Übersicht und Sitemap. Der Testbericht nennt außerdem die
 * Faktenblatt-Zahl auf `/presse` (13 statt 12) und die Logoreihe auf der Unternehmensseite — beide fragen
 * `SponsorDirectory`, aber über andere Wege (`active()`, `footer()`).
 */
final class Bf188EntfernungGewinntTest extends AbstractWebTestCase
{
    public function testFaktenblattZaehltDenEntferntenNichtMit(): void
    {
        $client = static::createClient();
        TestSponsors::use($client, TestSponsors::all(), ['acme']);
        $fakten = $client->request('GET', '/de/presse')->filter('#fakten')->text();

        self::assertStringNotContainsString('2 aktive Sponsoren', $fakten, 'Faktenblatt zählt den entfernten Sponsor mit.');
        self::assertStringContainsString('Ein aktiver Sponsor', $fakten);
    }

    public function testLogoreiheDerUnternehmensseiteNenntIhnNicht(): void
    {
        $client = static::createClient();
        TestSponsors::use($client, TestSponsors::all(), ['acme']);
        $reihe = $client->request('GET', '/de/organisationen/unternehmen')->filter('#anfrage');

        self::assertCount(0, $reihe->filter('img[alt="Acme S.à r.l."]'), 'Logoreihe nennt den entfernten Sponsor.');
        self::assertCount(1, $reihe->filter('img[alt="Ëmil & Fils S.à r.l."]'), 'Der übrige aktive Sponsor fehlt.');
    }
}
