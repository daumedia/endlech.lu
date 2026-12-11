<?php

declare(strict_types=1);

namespace App\Tests\Functional\Sponsor;

use App\Sponsor\Sponsor;
use App\Sponsor\SponsorPeriod;
use App\Tests\AbstractWebTestCase;
use App\Tests\Support\Sponsor\TestSponsors;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * QA Feature 15, Nachprüfung des dritten Fehlerauftrags (BF-234, 2026-12-11).
 *
 * - BF-234 · Der Knopf „Website von <Name> ↗“ trägt seinen Text seit der Reparatur in einem eigenen `span`. Geprüft
 *   wird, dass der sichtbare Text — und damit der zugängliche Name des Links (WCAG 2.5.3) — dabei gleich geblieben ist.
 * - BF-235 · Reproduktion, seit der Behebung (2026-12-11, vierter Bau) scharf: Ein Knopf, der einen Sponsornamen
 *   trägt, darf mehrzeilig werden — mit `rounded-full` schnitt die Rundung ab fünf Zeilen durch die Schrift (gemessen
 *   bei 320 px, `qa/15/QA5-BF-235-*`); seither `rounded-3xl`. Geprüft wird die Ursache, die Wirkung misst nur ein
 *   Browser.
 * - Footer und Unternehmensseite führen den Namen nur im `alt` einer festen Kachel. Deshalb findet
 *   `SponsorNamenUmbruchTest` dort keine Textstelle (Mindestzahl 0) und prüft nichts. Dieser Prüflauf hält fest, dass
 *   es dabei bleibt — erscheint der Name dort einmal als Text, wird er rot und verlangt eine Mindestzahl über 0.
 */
final class Qa15Nachpruefung5Test extends AbstractWebTestCase
{
    private const string NAME = 'Grundstücksverwaltungs- und Projektentwicklungsgesellschaft Lux';

    private const array WEBSITE = [
        'lb' => 'Websäit vun %s',
        'de' => 'Website von %s',
        'fr' => 'Site web de %s',
        'en' => 'Website of %s',
        'pt' => 'Website de %s',
    ];

    /** @return iterable<string, array{string}> */
    public static function sprachen(): iterable
    {
        foreach (array_keys(self::WEBSITE) as $sprache) {
            yield $sprache => [$sprache];
        }
    }

    #[DataProvider('sprachen')]
    public function testBf234SichtbarerTextUndNameDesWebsiteLinksUnveraendert(string $sprache): void
    {
        $links = $this->websiteLinks($sprache);

        self::assertCount(1, $links, 'Genau ein Website-Link mit Namen erwartet.');
        $link = $links[0];
        $sichtbar = '';
        foreach ($link->childNodes as $kind) {
            if ($kind instanceof \Dom\Element && 'true' === $kind->getAttribute('aria-hidden')) {
                continue;
            }
            $sichtbar .= $kind->textContent;
        }
        self::assertSame(\sprintf(self::WEBSITE[$sprache], self::NAME), trim((string) preg_replace('/\s+/u', ' ', $sichtbar)));
        self::assertNull($link->getAttribute('aria-label'), 'Der Name kommt aus dem sichtbaren Text, nicht aus aria-label.');
        self::assertSame('↗', trim((string) $link->querySelector('[aria-hidden="true"]')?->textContent));
    }

    #[DataProvider('sprachen')]
    public function testBf235KnopfMitSponsornamenRundetNichtMitRoundedFull(string $sprache): void
    {
        $links = $this->websiteLinks($sprache);
        self::assertNotEmpty($links);
        foreach ($links as $link) {
            self::assertNotContains(
                'rounded-full',
                self::klassen($link),
                "/$sprache/sponsoren/lang: Der Knopf mit dem Namen kann mehrzeilig werden — rounded-full schneidet ab fünf Zeilen durch die Schrift.",
            );
        }
    }

    /** @return iterable<string, array{string}> */
    public static function seitenMitKachelnStattText(): iterable
    {
        yield 'Footer' => ['/de/'];
        yield 'Unternehmensseite' => ['/de/organisationen/unternehmen'];
    }

    #[DataProvider('seitenMitKachelnStattText')]
    public function testNameStehtDortNurImAltEinerFestenKachel(string $pfad): void
    {
        $client = static::createClient();
        TestSponsors::use($client, [self::sponsor()]);
        $client->request('GET', $pfad);
        self::assertResponseIsSuccessful();
        $dom = \Dom\HTMLDocument::createFromString((string) $client->getResponse()->getContent(), \LIBXML_NOERROR);
        $body = $dom->body;
        self::assertNotNull($body);

        // Ohne Präfix trifft XPath im HTML-Namensraum kein Element (`//body` liefert nichts) —
        // deshalb über local-name(); die erste Fassung dieses Tests war so leer (Gegenprobe g7).
        $text = (new \Dom\XPath($dom))->query('//text()[contains(., "Projektentwicklungsgesellschaft")][not(ancestor::*[local-name()="script" or local-name()="template" or local-name()="head"])]');
        self::assertCount(0, $text, "$pfad: Der Name steht als Text — dann braucht SponsorNamenUmbruchTest hier eine Mindestzahl über 0.");

        $bilder = $body->querySelectorAll('img[alt="'.self::NAME.'"]');
        self::assertGreaterThanOrEqual(1, $bilder->length, "$pfad: Kein Logo mit dem Namen gefunden — der Prüflauf liefe leer.");
        foreach ($bilder as $bild) {
            $kachel = $bild->parentElement;
            self::assertNotNull($kachel);
            $klassen = self::klassen($kachel);
            self::assertContains('shrink-0', $klassen, "$pfad: Die Kachel um das Logo ist nicht fest.");
            self::assertContains('w-36', $klassen, "$pfad: Die Kachel um das Logo hat keine feste Breite.");
        }
    }

    /** @return list<\Dom\Element> die Links der Hauptfläche, deren sichtbarer Text den Namen trägt */
    private function websiteLinks(string $sprache): array
    {
        $client = static::createClient();
        TestSponsors::use($client, [self::sponsor()]);
        $client->request('GET', "/$sprache/sponsoren/lang");
        self::assertResponseIsSuccessful();
        $dom = \Dom\HTMLDocument::createFromString((string) $client->getResponse()->getContent(), \LIBXML_NOERROR);

        $links = [];
        foreach ($dom->querySelectorAll('main a[rel~="sponsored"]') as $a) {
            if (str_contains((string) $a->textContent, 'Projektentwicklungsgesellschaft')) {
                $links[] = $a;
            }
        }

        return $links;
    }

    private static function sponsor(): Sponsor
    {
        return new Sponsor(
            slug: 'lang',
            name: self::NAME,
            logo: 'acme.png',
            periods: [new SponsorPeriod('2026-03-01')],
            website: 'https://lang.example',
            profiles: ['linkedin' => 'https://lu.linkedin.com/company/lang'],
        );
    }

    /** @return list<string> */
    private static function klassen(\Dom\Element $element): array
    {
        return preg_split('/\s+/', trim((string) $element->getAttribute('class')), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /** Reproduktion eines offenen Befunds: übersprungen, scharf mit `QA15_REPRO=1`. */
    private static function offen(string $befund): void
    {
        if ('1' !== getenv('QA15_REPRO')) {
            self::markTestSkipped($befund.' offen — Reproduktion, siehe features/15-sponsoren/qa-report.md (2026-12-11, fünfte Prüfung). Scharf mit QA15_REPRO=1.');
        }
    }
}
