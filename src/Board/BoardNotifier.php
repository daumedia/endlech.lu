<?php

declare(strict_types=1);

namespace App\Board;

use App\Entity\BoardIdea;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Die eine Mail des Boards je Idee: „deine Idee ist jetzt öffentlich" (AK-37) —
 * oder, wenn sie noch wartend zusammengeführt wurde, „deine Idee gab es schon" (AK-36).
 *
 * ⚠ **Je Idee geht genau eine, nie beide.** `notifiedAt` ist die Sperre — zwei
 * Admin-Fenster, die dieselbe Idee gleichzeitig freigeben, erzeugen trotzdem nur
 * eine Nachricht (AK-38, EC-05).
 *
 * ⚠ **Auch eine Ablehnung ist eine Veröffentlichung.** Eine abgelehnte Idee
 * bleibt mit ihrer Begründung öffentlich stehen; deshalb ist diese Mail
 * zugleich ihre Benachrichtigung, und es braucht keine zweite Mailart.
 *
 * ⚠ **Der Beschreibungstext geht nicht mit** — nur Titel und Link (AK-54).
 *
 * ⚠ **Der Link zeigt auf das Original, wenn die Idee zusammengeführt wurde**
 * (AK-36). Sonst führte er auf eine Adresse, die nur weiterleitet.
 */
final readonly class BoardNotifier
{
    public function __construct(
        private MailerInterface $mailer,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
        private EntityManagerInterface $em,
    ) {
    }

    /** „Deine Idee ist jetzt öffentlich“ (AK-37). */
    public function notifyPublished(BoardIdea $idea): void
    {
        // Bei einer Dublette das Original (AK-36), aber nur ein veröffentlichtes: Titel und
        // Adresse einer wartenden Idee gehen nur ihren Verfasser an (BF-259).
        $this->benachrichtige($idea, $idea->getPublishedOriginal() ?? $idea, 'email.board_published_subject', 'email/board/published.html.twig');
    }

    /**
     * „Deine Idee gab es schon“ (AK-36, BF-263) — für eine noch wartende Idee, die in eine
     * veröffentlichte überführt wurde.
     *
     * ⚠ Nicht die Freigabe-Mail: Deren „freigegeben“ und „steht ab sofort öffentlich“ stimmten
     * hier nicht, und sie nennte dazu den Titel einer fremden Idee.
     */
    public function notifyMerged(BoardIdea $idea, BoardIdea $original): void
    {
        $this->benachrichtige($idea, $original, 'email.board_merged_subject', 'email/board/merged.html.twig');
    }

    /**
     * Verschickt die Nachricht, sofern zu dieser Idee noch keine verschickt wurde.
     *
     * Ein Versandfehler wird geschluckt: Die Veröffentlichung ist bereits
     * geschehen und darf daran nicht scheitern (AK-39). Seit der Umstellung auf
     * die Messenger-Queue ist der eigentliche Versand ohnehin asynchron — ein
     * dort gescheiterter Versand landet im `failed`-Transport und in Sentry.
     */
    private function benachrichtige(BoardIdea $idea, BoardIdea $ziel, string $betreff, string $vorlage): void
    {
        if (!$this->belege($idea)) {
            return;
        }

        $empfaenger = $idea->getSubmittedBy()?->getEmail();

        // Kein Konto mehr (gelöscht) oder keine Adresse: Es gibt niemanden zu
        // benachrichtigen. Belegt ist die Sperre trotzdem, damit kein
        // späterer Lauf es erneut versucht.
        if (null === $empfaenger || '' === $empfaenger) {
            return;
        }

        $locale = $idea->getLocale();

        $mail = (new TemplatedEmail())
            ->to($empfaenger)
            ->subject($this->translator->trans($betreff, [], null, $locale))
            ->locale($locale)
            ->htmlTemplate($vorlage)
            ->context([
                'ideaTitle' => $ziel->getTitle(),
                'ideaUrl' => $this->urls->generate('app_board_show', [
                    '_locale' => $locale,
                    'id' => $ziel->getId(),
                    'slug' => $ziel->getSlug(),
                ], UrlGeneratorInterface::ABSOLUTE_URL),
            ]);

        try {
            $this->mailer->send($mail);
        } catch (TransportExceptionInterface) {
            // Der Vorgang steht bereits und bleibt bestehen.
        }
    }

    /**
     * Belegt `notifiedAt` — wer es als Erster schafft, verschickt.
     *
     * ⚠ In einer bedingten Anweisung, nicht am geladenen Objekt geprüft: Seit auch das Zusammenführen
     * eine Mail auslöst, bekäme der Verfasser sonst zwei, wenn ein Fenster freigibt und das andere
     * zusammenführt.
     */
    private function belege(BoardIdea $idea): bool
    {
        $jetzt = new \DateTimeImmutable();

        $belegt = $this->em->createQuery('UPDATE '.BoardIdea::class.' i SET i.notifiedAt = :jetzt WHERE i.id = :id AND i.notifiedAt IS NULL')
            ->setParameter('jetzt', $jetzt, Types::DATETIME_IMMUTABLE)
            ->setParameter('id', $idea->getId())
            ->execute();

        if (1 !== $belegt) {
            return false;
        }

        $idea->setNotifiedAt($jetzt);

        return true;
    }
}
