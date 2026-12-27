<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Board\BoardModerator;
use App\Board\BoardNotifier;
use App\Board\BoardVoteService;
use App\Entity\BoardIdea;
use App\Tests\AbstractWebTestCase;
use Doctrine\Bundle\DoctrineBundle\Middleware\BacktraceDebugDataHolder;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * Fünfte QA von Feature 16 (2026-12-27, `features/16-roadmap-und-ideen/qa-report.md`).
 *
 * Die Reproduktionen zu BF-264 sind übersprungen, solange der Befund offen ist; scharf mit `QA16_REPRO=1`.
 */
final class Qa16FuenfterDurchlaufTest extends AbstractWebTestCase
{
    /**
     * BF-262: Die Sperre selbst. Ohne `FOR UPDATE` blieben alle anderen Prüfläufe grün, am Server landeten
     * Stimmen aber wieder an der Dublette. Sie muss die erste Abfrage der Transaktion sein.
     */
    #[TestWith(['zustimmen'])]
    #[TestWith(['zusammenfuehren'])]
    public function testBf262ErsteAbfrageDerTransaktionSperrtDieIdee(string $weg): void
    {
        $client = static::createClient();
        [$quelle, $ziel] = [$this->idee($client, 'qa16f-quelle', true), $this->idee($client, 'qa16f-ziel', true)];
        $user = $this->user($client, 'user@endlech.lu');
        [$moderator, $stimmen] = [$client->getContainer()->get(BoardModerator::class), $client->getContainer()->get(BoardVoteService::class)];
        $abfragen = $client->getContainer()->get('doctrine.debug_data_holder');
        self::assertInstanceOf(BacktraceDebugDataHolder::class, $abfragen);
        $abfragen->reset();

        'zustimmen' === $weg ? $stimmen->toggle($quelle, $user) : $moderator->merge($quelle, $ziel);

        $sql = array_values(array_filter(
            array_column($abfragen->getData()['default'] ?? [], 'sql'),
            static fn (string $s): bool => 1 === preg_match('/^(SELECT|INSERT|UPDATE|DELETE)\b/', $s),
        ));
        self::assertNotEmpty($sql);
        self::assertStringContainsString('FROM board_idea', $sql[0]);
        self::assertStringEndsWith('FOR UPDATE', $sql[0]);
    }

    /**
     * 06/AK-36, AK-38: Die Nachricht ging vor längerer Zeit hinaus, das geladene Objekt weiß es nicht.
     *
     * ⚠ Mit altem Zeitpunkt, nicht mit `NOW()`: In derselben Sekunde ändert die Belegung nichts an der Zeile,
     * MySQL meldet null geänderte Zeilen, und der Lauf bliebe auch ohne `notifiedAt IS NULL` grün.
     */
    public function testAk36FrueherVerschickteNachrichtGehtNichtNocheinmalHinaus(): void
    {
        $client = static::createClient();
        $idee = $this->idee($client, 'qa16f-benachrichtigt', false);
        $db = $client->getContainer()->get(EntityManagerInterface::class)->getConnection();
        $db->executeStatement("UPDATE board_idea SET notified_at = '2026-01-01 08:00:00' WHERE id = ?", [$idee->getId()]);

        $client->getContainer()->get(BoardNotifier::class)->notifyPublished($idee);

        self::assertEmailCount(0);
        self::assertSame('2026-01-01 08:00:00', $db->fetchOne('SELECT notified_at FROM board_idea WHERE id = ?', [$idee->getId()]));
    }

    /** Der Verfasser zieht seine Idee zurück, während der Admin sie zusammenführt. */
    public function testZusammenfuehrenEinerInzwischenGeloeschtenIdeeScheitertOhneMail(): void
    {
        $client = static::createClient();
        [$quelle, $ziel] = [$this->idee($client, 'qa16f-weg', false), $this->idee($client, 'qa16f-ziel', true)];
        $client->getContainer()->get(EntityManagerInterface::class)->getConnection()->executeStatement('DELETE FROM board_idea WHERE id = ?', [$quelle->getId()]);

        self::assertFalse($client->getContainer()->get(BoardModerator::class)->merge($quelle, $ziel));
        self::assertEmailCount(0);
    }

    /** BF-264: Die Verwaltungsseite war noch offen, als die Idee zusammengeführt wurde. */
    #[TestWith(['veroeffentlichen'])]
    #[TestWith(['ablehnen'])]
    public function testBf264ZusammengefuehrteIdeeLaesstSichNichtMehrFreigebenOderAblehnen(string $handlung): void
    {
        self::offen();
        $client = static::createClient();
        [$idee, $ziel] = [$this->idee($client, 'qa16f-dublette', false), $this->idee($client, 'qa16f-ziel', true)];
        $this->loginAs($client, 'admin@endlech.lu');
        $seite = $client->request('GET', '/de/admin/ideen/' . $idee->getId());
        $formular = $seite->filter(\sprintf('form[action$="/%s"]', $handlung))->form();
        $this->fuehreZusammen($client, $idee, $ziel);

        $client->submit($formular, 'ablehnen' === $handlung ? ['reason' => 'Grund'] : []);

        self::assertNull($this->spalte($client, 'published_at', $idee), 'AK-71: Zusammenführen ist keine Freigabe, und danach gibt es nichts mehr freizugeben.');
    }

    /** BF-264: Die Stimmen liegen schon beim ersten Original, und die Mail nennt es. */
    public function testBf264ZusammengefuehrteIdeeWirdNichtEinZweitesMalZusammengefuehrt(): void
    {
        self::offen();
        $client = static::createClient();
        $idee = $this->idee($client, 'qa16f-dublette', false);
        [$erstes, $zweites] = [$this->idee($client, 'qa16f-erstes', true), $this->idee($client, 'qa16f-zweites', true)];
        $moderator = $client->getContainer()->get(BoardModerator::class);
        self::assertTrue($moderator->merge($idee, $erstes));

        $moderator->merge($idee, $zweites);

        self::assertSame($erstes->getId(), (int) $this->spalte($client, 'duplicate_of_id', $idee));
    }

    private static function offen(): void
    {
        if ('1' !== getenv('QA16_REPRO')) {
            self::markTestSkipped('BF-264 offen — Reproduktion, siehe features/16-roadmap-und-ideen/qa-report.md. Scharf mit QA16_REPRO=1.');
        }
    }

    private function fuehreZusammen(KernelBrowser $client, BoardIdea $idee, BoardIdea $ziel): void
    {
        $formular = $client->request('GET', '/de/admin/ideen/' . $idee->getId())->filter('form[action$="/dublette"]')->form();
        $client->submit($formular, ['target' => (string) $ziel->getId()]);
        self::assertSame($ziel->getId(), (int) $this->spalte($client, 'duplicate_of_id', $idee));
    }

    private function spalte(KernelBrowser $client, string $spalte, BoardIdea $idee): mixed
    {
        return $client->getContainer()->get(EntityManagerInterface::class)->getConnection()
            ->fetchOne(\sprintf('SELECT %s FROM board_idea WHERE id = ?', $spalte), [$idee->getId()]);
    }

    private function idee(KernelBrowser $client, string $slug, bool $veroeffentlicht): BoardIdea
    {
        $idee = (new BoardIdea())
            ->setTitle($slug)
            ->setDescription('Beschreibung')
            ->setSlug($slug)
            ->setLocale('de')
            ->setSubmittedBy($this->user($client, 'user@endlech.lu'))
            ->setPublishedAt($veroeffentlicht ? new \DateTimeImmutable() : null);
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($idee);
        $em->flush();

        return $idee;
    }
}
