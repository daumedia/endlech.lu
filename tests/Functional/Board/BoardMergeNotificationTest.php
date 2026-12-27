<?php

declare(strict_types=1);

namespace App\Tests\Functional\Board;

use App\Board\BoardModerator;
use App\Board\BoardNotifier;
use App\Entity\BoardIdea;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Mime\Email;

/**
 * 06/AK-36 (neu gefasst nach BF-263): Führt ein Admin eine noch wartende Idee zusammen, bekommt ihr Verfasser
 * genau eine Mail — mit eigenem Text und dem Titel und Link des Originals.
 *
 * ⚠ Der Hauptfall läuft über das Formular der Verwaltung, nicht über den Dienst: Genau daran fiel die Lücke nie auf.
 */
final class BoardMergeNotificationTest extends AbstractWebTestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function sprachen(): iterable
    {
        yield 'lb' => ['lb', 'Deng Iddi gouf et schonn', 'Eng ähnlech Iddi steet schonn'];
        yield 'de' => ['de', 'Deine Idee gab es schon', 'Eine ähnliche Idee steht bereits'];
        yield 'fr' => ['fr', 'Votre idée existait déjà', 'Une idée similaire figure déjà'];
        yield 'en' => ['en', 'Your idea already existed', 'A similar idea is already listed'];
        yield 'pt' => ['pt', 'A sua ideia já existia', 'Já existe uma ideia semelhante'];
    }

    #[DataProvider('sprachen')]
    public function testAk36VerfasserEinerWartendenIdeeBekommtEineMailMitDemOriginal(string $sprache, string $betreff, string $text): void
    {
        $client = static::createClient();
        $original = $this->idee($client, 'Zebrafink Original', veroeffentlicht: true);
        $wartend = $this->idee($client, 'Wartende Dublette', sprache: $sprache);
        $this->loginAs($client, 'admin@endlech.lu');

        $this->fuehreZusammen($client, $wartend, $original);

        self::assertEmailCount(1);
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame(['user@endlech.lu'], array_map(static fn ($a) => $a->getAddress(), $mail->getTo()));
        self::assertSame($betreff, $mail->getSubject());
        $inhalt = (string) $mail->getHtmlBody();
        self::assertStringContainsString($text, $inhalt);
        self::assertStringContainsString('Zebrafink Original', $inhalt);
        self::assertStringContainsString(\sprintf('/%s/roadmap/ideen/%d-', $sprache, $original->getId()), $inhalt);
        self::assertStringNotContainsString('Vertrauliche Beschreibung', $inhalt, 'AK-54: Der Beschreibungstext geht nicht mit.');

        $zeile = $this->zeile($client, $wartend);
        self::assertNull($zeile['published_at'], 'AK-71: Zusammenführen ist keine Freigabe.');
        self::assertNotNull($zeile['notified_at']);
    }

    public function testAk36SpaetereFreigabeSchicktKeineZweiteMail(): void
    {
        $client = static::createClient();
        $original = $this->idee($client, 'Original', veroeffentlicht: true);
        $wartend = $this->idee($client, 'Dublette');
        $moderator = $client->getContainer()->get(BoardModerator::class);

        self::assertTrue($moderator->merge($wartend, $original));
        self::assertTrue($moderator->publish($wartend));

        self::assertEmailCount(1);
    }

    /** Zwei Admin-Fenster: Das eine hat die Idee vor der Nachricht des anderen geladen. */
    public function testAk36VeralteterStandSchicktKeineZweiteMail(): void
    {
        $client = static::createClient();
        $wartend = $this->idee($client, 'Dublette');
        $db = $client->getContainer()->get(EntityManagerInterface::class)->getConnection();
        $db->executeStatement('UPDATE board_idea SET notified_at = NOW() WHERE id = ?', [$wartend->getId()]);

        $client->getContainer()->get(BoardNotifier::class)->notifyPublished($wartend);

        self::assertEmailCount(0);
    }

    public function testVeroeffentlichteIdeeLoestBeimZusammenfuehrenKeineMailAus(): void
    {
        $client = static::createClient();
        $original = $this->idee($client, 'Original', veroeffentlicht: true);
        $oeffentlich = $this->idee($client, 'Öffentliche Dublette', veroeffentlicht: true);

        self::assertTrue($client->getContainer()->get(BoardModerator::class)->merge($oeffentlich, $original));

        self::assertEmailCount(0);
    }

    public function testAbgewieseneZusammenfuehrungLoestKeineMailAus(): void
    {
        $client = static::createClient();
        $wartendesZiel = $this->idee($client, 'Wartendes Ziel');
        $wartend = $this->idee($client, 'Dublette');

        self::assertFalse($client->getContainer()->get(BoardModerator::class)->merge($wartend, $wartendesZiel));

        self::assertEmailCount(0);
        self::assertNull($this->zeile($client, $wartend)['notified_at']);
    }

    public function testOhneVerfasserGehtKeineMailHinaus(): void
    {
        $client = static::createClient();
        $original = $this->idee($client, 'Original', veroeffentlicht: true);
        $wartend = $this->idee($client, 'Dublette')->setSubmittedBy(null);
        $client->getContainer()->get(EntityManagerInterface::class)->flush();

        self::assertTrue($client->getContainer()->get(BoardModerator::class)->merge($wartend, $original));

        self::assertEmailCount(0);
    }

    private function fuehreZusammen(KernelBrowser $client, BoardIdea $dublette, BoardIdea $original): void
    {
        $seite = $client->request('GET', '/de/admin/ideen/'.$dublette->getId());
        self::assertResponseIsSuccessful();
        $formular = $seite->filter('select[name="target"]')->closest('form')?->form();
        self::assertNotNull($formular);
        $client->submit($formular, ['target' => (string) $original->getId()]);
        self::assertResponseRedirects('/de/admin/ideen/'.$original->getId());
    }

    /** @return array{published_at: ?string, notified_at: ?string} */
    private function zeile(KernelBrowser $client, BoardIdea $idee): array
    {
        /** @var array{published_at: ?string, notified_at: ?string} $zeile */
        $zeile = $client->getContainer()->get(EntityManagerInterface::class)->getConnection()
            ->fetchAssociative('SELECT published_at, notified_at FROM board_idea WHERE id = ?', [$idee->getId()]);

        return $zeile;
    }

    private function idee(KernelBrowser $client, string $titel, bool $veroeffentlicht = false, string $sprache = 'de'): BoardIdea
    {
        $idee = (new BoardIdea())
            ->setTitle($titel)
            ->setDescription('Vertrauliche Beschreibung')
            ->setSlug('ak36-idee')
            ->setLocale($sprache)
            ->setSubmittedBy($this->user($client, 'user@endlech.lu'));
        if ($veroeffentlicht) {
            $idee->setPublishedAt(new \DateTimeImmutable());
        }
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($idee);
        $em->flush();

        return $idee;
    }
}
