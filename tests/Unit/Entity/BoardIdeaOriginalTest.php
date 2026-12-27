<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\BoardIdea;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * BF-257, BF-259, BF-260: Wohin führt eine Dublette? Eine Antwort für Weiterleitung, Zustimmung und Mail.
 */
final class BoardIdeaOriginalTest extends TestCase
{
    /**
     * Jede Kette beginnt mit der gefragten Idee; „v" ist veröffentlicht, „w" wartet.
     *
     * @return iterable<string, array{string, ?int}>
     */
    public static function ketten(): iterable
    {
        yield 'keine Dublette' => ['v', null];
        yield 'veröffentlichtes Original' => ['vv', 1];
        yield 'wartendes Original (BF-209)' => ['vw', null];
        yield 'Kette' => ['vvvv', 3];
        yield 'Ende wartet' => ['vvw', 1];
        yield 'Mitte wartet' => ['vwv', 2];
        yield 'wartende Dublette' => ['wv', 1];
    }

    #[DataProvider('ketten')]
    public function testLetztesVeroeffentlichtesOriginal(string $kette, ?int $erwartet): void
    {
        $ideen = $this->kette($kette);

        self::assertSame(null === $erwartet ? null : $ideen[$erwartet], $ideen[0]->getPublishedOriginal());
    }

    /** Ein Kreis darf weder hängen noch zwei Seiten aufeinander leiten. */
    public function testKreisHatKeinOriginal(): void
    {
        $ideen = $this->kette('vvv');
        $ideen[2]->setDuplicateOf($ideen[1]);

        foreach ($ideen as $idee) {
            self::assertNull($idee->getPublishedOriginal());
        }
    }

    /** @return list<BoardIdea> */
    private function kette(string $kette): array
    {
        $ideen = [];
        foreach (str_split($kette) as $i => $zustand) {
            $ideen[$i] = (new BoardIdea())->setPublishedAt('v' === $zustand ? new \DateTimeImmutable() : null);
            if ($i > 0) {
                $ideen[$i - 1]->setDuplicateOf($ideen[$i]);
            }
        }

        return $ideen;
    }
}
