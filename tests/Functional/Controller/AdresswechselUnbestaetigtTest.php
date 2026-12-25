<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\MarketingContact;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Repository\MarketingContactRepository;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * BF-244: Ein Konto, das seine Adresse nie bestätigt hat, wechselt auf eine andere. Der Kontakt unter der alten Adresse
 * gehört womöglich jemand anderem und bleibt in jeder Lage unberührt.
 */
final class AdresswechselUnbestaetigtTest extends AbstractWebTestCase
{
    private const string INHABER = 'bf244-inhaber@example.org';
    private const string FREMD = 'bf244-fremd@example.org';

    /** @return iterable<string, array{bool, bool}> Inhaber abgemeldet?, steht die neue Adresse schon im Auftragsbuch? */
    public static function lagen(): iterable
    {
        yield 'eingewilligt, neue Adresse unbekannt' => [false, false];
        yield 'eingewilligt, neue Adresse bekannt' => [false, true];
        yield 'abgemeldet, neue Adresse unbekannt' => [true, false];
        // Hier entstand ein Löschauftrag: Mit der Zeile verschwände auch die Abmeldung des Inhabers.
        yield 'abgemeldet, neue Adresse bekannt' => [true, true];
    }

    #[DataProvider('lagen')]
    public function testBf244KontaktDesInhabersBleibtUnberuehrt(bool $abgemeldet, bool $neueBekannt): void
    {
        $client = $this->client();
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($this->eintrag($abgemeldet));
        $em->persist($this->zeile(self::INHABER, 'Inga Inhaber', $abgemeldet));
        if ($neueBekannt) {
            $em->persist($this->zeile(self::FREMD, 'Fritz Fremd', false));
        }
        $em->flush();
        $vorher = $this->bild($client);

        $this->wechseln($client, bestaetigt: false);

        self::assertSame($vorher, $this->bild($client), 'Der Adresswechsel eines unbestätigten Kontos ändert am Auftragsbuch nichts.');
    }

    /** Gegenprobe: Die bestätigte Adresse spricht für ihren Inhaber, dann zieht der Kontakt mit um (04/EC-02). */
    public function testBf244BestaetigtesKontoNimmtSeinenKontaktMit(): void
    {
        $client = $this->client();
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($this->zeile(self::INHABER, 'Inga Inhaber', false));
        $em->flush();

        $this->wechseln($client, bestaetigt: true);

        self::assertSame([self::FREMD], array_column($this->bild($client), 'email'));
        self::assertSame(MarketingSyncState::PENDING, $client->getContainer()->get(MarketingContactRepository::class)->findOneByEmail(self::FREMD)?->getSyncState());
    }

    private function client(): KernelBrowser
    {
        $client = static::createClient();
        $client->disableReboot();

        return $client;
    }

    private function wechseln(KernelBrowser $client, bool $bestaetigt): void
    {
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $user = (new User())->setName('Fritz Fremd')->setEmail(self::INHABER)->setPassword('unbenutzt')->setRoles([])->setIsVerified($bestaetigt);
        // Mitnehmen darf ein Konto den Kontakt nur, wenn es selbst eingewilligt hat (BF-254).
        $user->setMarketingConsentAt($bestaetigt ? new \DateTimeImmutable('-3 days') : null);
        $token = $user->requestEmailChange(self::FREMD);
        $em->persist($user);
        $em->flush();
        $em->clear();

        $client->request('GET', self::LOCALE.'/verify/email-change/'.$token);
        $em->clear();

        self::assertNotNull($em->getRepository(User::class)->findOneBy(['email' => self::FREMD]), 'Voraussetzung: Der Adresswechsel ist wirksam geworden.');
    }

    /** @return list<array<string, mixed>> alles, was über die beiden Adressen im Auftragsbuch steht */
    private function bild(KernelBrowser $client): array
    {
        return $client->getContainer()->get(EntityManagerInterface::class)->getConnection()->fetchAllAssociative(
            'SELECT * FROM marketing_contact WHERE email IN (?, ?) ORDER BY id',
            [self::INHABER, self::FREMD],
        );
    }

    private function eintrag(bool $abgemeldet): PartnerWaitlistEntry
    {
        $eintrag = (new PartnerWaitlistEntry())->setRestaurantName('Haus Inhaber')->setContactName('Inga Inhaber')
            ->setEmail(self::INHABER)->setLocality('Esch')->setLocale('de');
        $eintrag->setConsentAt(new \DateTimeImmutable('-3 days'));
        $eintrag->setMarketingConsentAt($abgemeldet ? null : new \DateTimeImmutable('-3 days'));
        $eintrag->confirm();

        return $eintrag;
    }

    private function zeile(string $email, string $name, bool $abgemeldet): MarketingContact
    {
        return (new MarketingContact())->setEmail($email)->setOrigin(MarketingOrigin::PARTNER)->setLocale('de')
            ->setContactName($name)->setOrganisationName('Haus Inhaber')
            ->setConsentAt(new \DateTimeImmutable('-3 days'))
            ->setSyncedAt(new \DateTimeImmutable('-3 days'))
            ->setRevokedAt($abgemeldet ? new \DateTimeImmutable('-1 day') : null)
            ->setSyncState(MarketingSyncState::SYNCED);
    }
}
