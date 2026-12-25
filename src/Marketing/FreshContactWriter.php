<?php

declare(strict_types=1);

namespace App\Marketing;

use App\Entity\User;
use App\Repository\MarketingContactRepository;
use App\Waitlist\WaitlistEntryInterface;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Der Rahmen für jeden Weg, auf dem eine Quelle ihre Zeile im Auftragsbuch **anlegt oder fortschreibt**, auf dem neuesten
 * Stand der Datenbank: Statuswechsel in der Verwaltung, Bestandsübertragung (BF-250), Bestätigungsklick (BF-253), bestätigtes
 * Konto, Abonnieren. Das Gegenstück zum Zurücknehmen ist `MarketingContactRegistry::withdraw()`.
 *
 * ⚠ Bis 2026-12-24 las die Verwaltung und schrieb am Ende der Anfrage. Widerrief jemand dazwischen, stand `pending` über
 * seinem Löschauftrag, und der nächste Lauf trug ihn ohne Quelle neu ein. Schrieb ein Lauf dazwischen `synced`, ging
 * der neue Status nie hinaus (Restfenster von BF-243). Auch wer selbst bestätigt oder abonniert, braucht das: Neben einem
 * Widerruf oder einer Kontolöschung blieb sonst eine eintragbare Zeile ohne Quelle zurück (Rest von BF-251).
 *
 * ⚠ **Reihenfolge:** Beide Zeilen werden gesperrt, BEVOR irgendetwas ohne Sperre gelesen wird. Unter `REPEATABLE READ`
 * legt erst die erste gewöhnliche Abfrage den Stand der Transaktion fest; stünde sie davor, sähe `refresh()` den alten.
 *
 * ⚠ **Gewartet wird nur auf die Zeile im Auftragsbuch, und da ist noch nichts gesperrt.** Wer zurücknimmt, sperrt erst die
 * Quellen, dann das Auftragsbuch (`MarketingContactRegistry::withdraw()`) — hier ist es umgekehrt. Ist der Eintrag belegt
 * (`SKIP LOCKED`), gibt dieser Weg deshalb alles frei und versucht es neu; beide verklemmen sich nie.
 *
 * ⚠ Nichts Auswärtiges (Mail, HTTP) in `$schreiben`: Es läuft unter der Sperre.
 */
final readonly class FreshContactWriter
{
    private const int VERSUCHE = 10;
    private const int PAUSE_MS = 50;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private MarketingContactRepository $contacts,
    ) {
    }

    /**
     * @param callable(): void $schreiben ändert `$quelle` und das Auftragsbuch, ohne `flush()`. Beide sind dann frisch;
     *                                    was der Aufrufer vorher an `$quelle` änderte, ist verworfen. Ob noch etwas zu
     *                                    tun ist, gehört deshalb hierher und nicht nur davor
     */
    public function write(WaitlistEntryInterface|User $quelle, callable $schreiben): ContactWriteResult
    {
        for ($versuch = 1; $versuch <= self::VERSUCHE; ++$versuch) {
            if ($versuch > 1) {
                usleep(self::PAUSE_MS * 1000);
            }

            try {
                $ergebnis = $this->versuchen($quelle, $schreiben);
            } catch (RetryableException|UniqueConstraintViolationException) {
                // Wartezeit abgelaufen, oder eine andere Anfrage legte dieselbe Adresse an. Die Transaktion ist als Ganzes
                // zurückgenommen, der EntityManager womöglich geschlossen: hier nicht wiederholen.
                return ContactWriteResult::Busy;
            }

            if (ContactWriteResult::Busy !== $ergebnis) {
                return $ergebnis;
            }
        }

        return ContactWriteResult::Busy;
    }

    private function versuchen(WaitlistEntryInterface|User $quelle, callable $schreiben): ContactWriteResult
    {
        $email = $quelle->getEmail();
        // Nur, um zu wissen, welche Zeile zu sperren ist — außerhalb der Transaktion.
        $contact = $this->contacts->findOneByEmail($email);

        return ContactTransaction::run(
            $this->entityManager->getConnection(),
            function () use ($quelle, $schreiben, $email, $contact): ContactWriteResult {
                if (null !== $contact && null === $this->contacts->findForUpdate((int) $contact->getId())) {
                    return ContactWriteResult::Busy;
                }

                if (!$this->sperren($quelle)) {
                    return $this->besteht($quelle) ? ContactWriteResult::Busy : ContactWriteResult::SourceGone;
                }

                // Zwischen Nachschlagen und Sperren angelegt, gelöscht oder auf eine andere Adresse umgezogen.
                if ($contact !== $this->contacts->findOneByEmail($email)) {
                    return ContactWriteResult::Busy;
                }

                $this->entityManager->refresh($quelle);

                // Das Konto trägt inzwischen eine andere Adresse: Nachgeschlagen und gesperrt ist die falsche Zeile.
                if ($quelle->getEmail() !== $email) {
                    return ContactWriteResult::Busy;
                }

                $schreiben();
                $this->entityManager->flush();

                return ContactWriteResult::Written;
            },
        );
    }

    /** @return bool false, wenn die Zeile fehlt oder eine andere Anfrage sie gerade hält */
    private function sperren(WaitlistEntryInterface|User $quelle): bool
    {
        return false !== $this->entityManager->getConnection()->fetchOne(
            'SELECT id FROM '.$this->tabelle($quelle).' WHERE id = ? FOR UPDATE SKIP LOCKED',
            [$quelle->getId()],
        );
    }

    private function besteht(WaitlistEntryInterface|User $quelle): bool
    {
        return false !== $this->entityManager->getConnection()->fetchOne(
            'SELECT id FROM '.$this->tabelle($quelle).' WHERE id = ?',
            [$quelle->getId()],
        );
    }

    private function tabelle(WaitlistEntryInterface|User $quelle): string
    {
        return $this->entityManager->getConfiguration()->getQuoteStrategy()->getTableName(
            $this->entityManager->getClassMetadata($quelle::class),
            $this->entityManager->getConnection()->getDatabasePlatform(),
        );
    }
}
