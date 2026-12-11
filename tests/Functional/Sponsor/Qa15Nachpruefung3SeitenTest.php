<?php

declare(strict_types=1);

namespace App\Tests\Functional\Sponsor;

use App\Entity\OrganisationWaitlistEntry;
use App\Enum\OrganisationType;
use App\Repository\OrganisationWaitlistEntryRepository;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * QA Feature 15, Nachprüfung des Fehlerauftrags (2026-12-11) — Wege über HTTP.
 *
 * - BF-195 auf dem ganzen Weg: Formular absenden → Bestätigungslink → interne Meldung. Der Prüflauf des Baus legt den
 *   Eintrag direkt in der Datenbank an; hier entsteht er so, wie ein Unternehmen ihn anlegt.
 * - BF-153 (2): Die Statuscodes, die der berichtigte Docblock von `testBf151…` nennt, gemessen statt gelesen.
 */
final class Qa15Nachpruefung3SeitenTest extends AbstractWebTestCase
{
    /** @param array<string, mixed> $extra */
    private function absenden(KernelBrowser $client, string $email, array $extra): void
    {
        $crawler = $client->request('GET', self::LOCALE.'/organisationen/unternehmen');
        $raw = $this->formWithField($crawler, 'organisation_waitlist[email]', [
            'organisation_waitlist[type]' => 'company',
            'organisation_waitlist[organisationName]' => 'Qa15 Probe S.à r.l.',
            'organisation_waitlist[contactName]' => 'Alex Muster',
            'organisation_waitlist[email]' => $email,
            'organisation_waitlist[consent]' => true,
        ])->getPhpValues();
        foreach ($extra as $feld => $wert) {
            $raw['organisation_waitlist'][$feld] = $wert;
        }

        $client->request('POST', self::LOCALE.'/organisationen', $raw, [], [
            'HTTP_REFERER' => 'http://localhost'.self::LOCALE.'/organisationen/unternehmen',
        ]);
    }

    private function eintrag(KernelBrowser $client, string $email): ?OrganisationWaitlistEntry
    {
        return $client->getContainer()->get(OrganisationWaitlistEntryRepository::class)->findOneBy(['email' => $email]);
    }

    /** Bestätigt den Eintrag und liefert den Text der internen Meldung (die letzte Mail des Bestätigungsaufrufs). */
    private function interneMeldung(KernelBrowser $client, OrganisationWaitlistEntry $eintrag): string
    {
        $client->request('GET', self::LOCALE.'/organisationen/confirmation/'.$eintrag->getConfirmationToken());
        self::assertResponseIsSuccessful();
        self::assertEmailCount(1);

        return trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) self::getMailerMessage()?->getHtmlBody())));
    }

    /** BF-195 · Ein frisch abgesendetes Unternehmen mit Laufzeit: Laufzeit genannt, keine Zeile mit früheren Angaben. */
    public function testBf195NeuerEintragMitLaufzeitOhneAltzeile(): void
    {
        $client = static::createClient();
        $this->absenden($client, 'qa15-jaehrlich@example.lu', ['sponsorshipTerm' => 'yearly']);
        self::assertResponseRedirects();

        $text = $this->interneMeldung($client, $this->eintrag($client, 'qa15-jaehrlich@example.lu') ?? self::fail('Kein Eintrag.'));

        self::assertStringContainsString('Sponsoring Ja, jährlich', $text);
        self::assertStringNotContainsString('Frühere Angabe', $text);
    }

    /** BF-195 · Ohne Laufzeit (nur Zusammenarbeit ohne Geld): „Sponsoring —“, keine Altzeile. */
    public function testBf195NeuerEintragOhneLaufzeitOhneAltzeile(): void
    {
        $client = static::createClient();
        $this->absenden($client, 'qa15-ohne@example.lu', ['collaborationInterests' => ['referrals']]);
        self::assertResponseRedirects();

        $text = $this->interneMeldung($client, $this->eintrag($client, 'qa15-ohne@example.lu') ?? self::fail('Kein Eintrag.'));

        self::assertStringContainsString('Sponsoring —', $text);
        self::assertStringNotContainsString('Frühere Angabe', $text);
    }

    /**
     * BF-195 · Ein Alteintrag mit zwei früheren Formaten, der erst jetzt bestätigt wird: beide Formate in einer Zeile
     * mit einfacher Klammer, keine Laufzeit erfunden.
     */
    public function testBf195AlteintragNenntBeideFormateInEinerZeile(): void
    {
        $client = static::createClient();
        $alt = (new OrganisationWaitlistEntry())
            ->setType(OrganisationType::COMPANY)
            ->setOrganisationName('Qa15 Alt S.A.')
            ->setContactName('Alex Muster')
            ->setEmail('qa15-alt@example.lu')
            ->setLocale('fr')
            ->setSponsorshipInterests(['inclusion_boxes', 'workshops']);
        $alt->generateConfirmationToken();
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($alt);
        $em->flush();

        $text = $this->interneMeldung($client, $alt);

        self::assertStringContainsString('Sponsoring —', $text, 'Eine Laufzeit gibt es beim Alteintrag nicht.');
        self::assertMatchesRegularExpression('/Sponsoring – Frühere Angabe \(vor dem Paket\) [^()]*Inclusion-Box[^()]*, [^()]*Workshop/u', $text);
        self::assertSame(1, substr_count($text, 'Frühere Angabe'));
    }

    /** BF-153 (2) · Was der Docblock von `testBf151…` jetzt behauptet, gemessen: 404 ohne Präfix, 405 auf der Zielgruppenseite. */
    public function testBf153StatuscodesWieImDocblock(): void
    {
        $client = static::createClient();

        $client->request('POST', '/organisationen', ['organisation_waitlist' => ['type' => 'company']]);
        self::assertResponseStatusCodeSame(404);

        $client->request('POST', self::LOCALE.'/organisationen/unternehmen', ['organisation_waitlist' => ['type' => 'company']]);
        self::assertResponseStatusCodeSame(405);

        $client->request('POST', '/fr/organisationen', ['organisation_waitlist' => ['type' => 'company']]);
        self::assertResponseStatusCodeSame(422, 'Die Sprachroute nimmt den POST an (unvollständig → 422).');
    }
}
