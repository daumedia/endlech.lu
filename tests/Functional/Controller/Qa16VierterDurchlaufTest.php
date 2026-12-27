<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Board\BoardModerator;
use App\Board\BoardVoteService;
use App\Entity\BoardIdea;
use App\Entity\User;
use App\Tests\AbstractWebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * Vierte QA von Feature 16 (2026-12-27, `features/16-roadmap-und-ideen/qa-report.md`).
 */
final class Qa16VierterDurchlaufTest extends AbstractWebTestCase
{
    /**
     * BF-260, EC-03: Eine Kette aus der Zeit vor der Behebung wird an ihrem Ende noch einmal zusammengeführt.
     * `merge()` hängt nur das direkte Glied um — jede alte Adresse führt trotzdem in zwei Sprüngen ans neue Ende.
     */
    public function testBf260AltketteFuehrtNachWeitererZusammenfuehrungAnsNeueEnde(): void
    {
        $client = static::createClient();
        $kette = [];
        foreach (['a', 'b', 'c'] as $i => $name) {
            $kette[$i] = $this->idee($client, 'qa16v-kette-' . $name);
            if ($i > 0) {
                $kette[$i - 1]->setDuplicateOf($kette[$i]);
            }
        }
        $neu = $this->idee($client, 'qa16v-neues-ende');
        $client->getContainer()->get(EntityManagerInterface::class)->flush();

        self::assertTrue($client->getContainer()->get(BoardModerator::class)->merge($kette[2], $neu));

        $ziel = sprintf('/de/roadmap/ideen/%d-qa16v-neues-ende', $neu->getId());
        $alt = array_map(static fn (BoardIdea $glied): string => $glied->getId() . '-' . $glied->getSlug(), $kette);
        foreach ($alt as $adresse) {
            $client->request('GET', '/de/community/ideen/' . $adresse);
            self::assertResponseRedirects('/de/roadmap/ideen/' . $adresse, 301);
            $client->followRedirect();
            self::assertResponseRedirects($ziel, 302, $adresse);
        }
    }

    /**
     * BF-262 (Rest von BF-257, 06/EC-06): Die Zusammenführung wird gespeichert, nachdem `vote()` die Idee gelesen
     * und geprüft hat. Am Server mit echten gleichzeitigen Anfragen gemessen (43 von 150 Runden); hier nachgestellt,
     * indem die Zeile unter der schon geladenen Idee geändert wird.
     */
    public function testBf262StimmeNebenGleichzeitigerZusammenfuehrung(): void
    {
        $client = static::createClient();
        $original = $this->idee($client, 'qa16v-original');
        $dublette = $this->idee($client, 'qa16v-dublette');
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'user@endlech.lu']);
        self::assertInstanceOf(User::class, $user);

        $em->getConnection()->executeStatement('UPDATE board_idea SET duplicate_of_id = ? WHERE id = ?', [$original->getId(), $dublette->getId()]);
        self::assertNull($client->getContainer()->get(BoardVoteService::class)->toggle($dublette, $user), 'Verworfen, nicht gezählt.');

        self::assertSame(0, (int) $em->getConnection()->fetchOne('SELECT COUNT(*) FROM board_vote WHERE idea_id = ?', [$dublette->getId()]), 'Keine Stimme an einer Idee, die niemand mehr sieht.');
    }

    /** BF-262, Gegenrichtung: Das Ziel wurde selbst zusammengeführt, nachdem `merge()` es geladen hat. */
    public function testBf262ZielDasInzwischenSelbstDubletteIstWirdNichtMehrGenommen(): void
    {
        $client = static::createClient();
        [$ende, $ziel, $quelle] = [$this->idee($client, 'qa16v-ende'), $this->idee($client, 'qa16v-ziel'), $this->idee($client, 'qa16v-quelle')];
        $db = $client->getContainer()->get(EntityManagerInterface::class)->getConnection();

        $db->executeStatement('UPDATE board_idea SET duplicate_of_id = ? WHERE id = ?', [$ende->getId(), $ziel->getId()]);

        self::assertFalse($client->getContainer()->get(BoardModerator::class)->merge($quelle, $ziel));
        self::assertNull($db->fetchOne('SELECT duplicate_of_id FROM board_idea WHERE id = ?', [$quelle->getId()]));
    }

    /** BF-262: Wird die Idee gelöscht, während die Zustimmung läuft, zählt nichts und nichts stürzt ab. */
    public function testBf262StimmeAnInzwischenGeloeschterIdeeWirdVerworfen(): void
    {
        $client = static::createClient();
        $idee = $this->idee($client, 'qa16v-weg');
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'user@endlech.lu']);
        self::assertInstanceOf(User::class, $user);

        $em->getConnection()->executeStatement('DELETE FROM board_idea WHERE id = ?', [$idee->getId()]);

        self::assertNull($client->getContainer()->get(BoardVoteService::class)->toggle($idee, $user));
    }

    private function idee(KernelBrowser $client, string $slug): BoardIdea
    {
        $idee = (new BoardIdea())
            ->setTitle($slug)
            ->setDescription('Beschreibung')
            ->setSlug($slug)
            ->setLocale('de')
            ->setPublishedAt(new \DateTimeImmutable());
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $em->persist($idee);
        $em->flush();

        return $idee;
    }
}
