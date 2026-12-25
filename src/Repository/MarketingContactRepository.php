<?php

namespace App\Repository;

use App\Entity\MarketingContact;
use App\Enum\MarketingSyncState;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MarketingContact>
 */
class MarketingContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MarketingContact::class);
    }

    /**
     * Die Adresse ist der fachliche Schlüssel – eine Adresse, ein Kontakt.
     *
     * Kleingeschrieben nachgeschlagen, weil sie auch so gespeichert wird:
     * Sonst entstünden aus „Max@…" und „max@…" zwei Zeilen und der Empfänger
     * bekäme jede Kampagne doppelt (EC-01).
     */
    public function findOneByEmail(string $email): ?MarketingContact
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    /**
     * Sperrt die Zeile bis zum Ende der Transaktion und liest dabei ihren neuesten Stand — `null`, wenn sie weg ist
     * (BF-250). Ohne `HINT_REFRESH` bliebe das schon geladene Objekt auf dem alten.
     */
    public function findForUpdate(int $id): ?MarketingContact
    {
        return $this->createQueryBuilder('m')
            ->where('m.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();
    }

    /**
     * Die eine Abfrage des Sync-Laufs: was ist offen, ältestes zuerst.
     *
     * Deckt sich mit dem Index `(sync_state, updated_at)`. Zeilen, deren
     * Versuchszähler erschöpft ist, bleiben draußen – sie stehen sichtbar in
     * der Verwaltung und warten darauf, von Hand erneut angestoßen zu werden.
     * Ohne diesen Rückzug kostete jede dauerhaft scheiternde Zeile bei jedem
     * Lauf erneut einen Aufruf samt Wartezeit.
     *
     * ⚠ **Auch gesperrte Zeilen sind dabei, eingetragen werden sie nie** (AK-12). Was mit einer Zeile geschieht,
     * entscheidet `MarketingContact::dueSyncState()`: Eine gesperrte, die noch offen ist, wird gesperrt (BF-248), ein
     * Löschauftrag gelöscht. Bis 2026-12-24 blieben gesperrte ohne einen dieser Aufträge draußen — und ein überschriebener
     * Sperrauftrag damit für immer liegen. Maßgeblich ist der jüngere Zeitpunkt: Liegt die Einwilligung nach dem Widerruf,
     * ist die Sperre überholt und die Adresse wieder frei (AK-45).
     *
     * Verdrängen kann eine dauerhaft scheiternde Zeile niemanden: Jeder Versuch setzt `updated_at`, sie rückt ans Ende.
     *
     * @return MarketingContact[]
     */
    public function findOpenForSync(int $limit): array
    {
        return $this->offeneAuftraege()
            ->orderBy('m.updatedAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Liest eine Zeile des Stapels unmittelbar vor ihrem Aufruf neu — `null`, wenn sie nicht mehr offen ist (BF-242).
     *
     * ⚠ `HINT_REFRESH` ist Pflicht: Ohne ihn gäbe Doctrine das schon geladene Objekt mit dem Stand vom Anfang des Laufs
     * zurück. Dieselben Bedingungen wie im Stapel, damit beide Abfragen nie Verschiedenes für offen halten.
     */
    public function findOpenForSyncFresh(int $id): ?MarketingContact
    {
        return $this->offeneAuftraege()
            ->andWhere('m.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();
    }

    private function offeneAuftraege(): QueryBuilder
    {
        return $this->createQueryBuilder('m')
            ->where('m.syncState IN (:states)')
            // ⚠ BF-168: Ein Sperrauftrag kennt keine Versuchsgrenze. Nach fünf Fehlversuchen (etwa ein
            // abgelaufener API-Schlüssel) blieb er sonst für immer liegen — und für Konto-Kontakte zeigt
            // keine Verwaltungsseite das an. Eine Abmeldung, die Brevo nicht erreicht, heißt Werbung nach
            // einem Widerspruch; ein Aufruf je Lauf und gesperrtem Kontakt ist der kleinere Preis.
            // ⚠ BF-248: Für eine gesperrte Zeile, die noch offen ist, gilt dasselbe — auch sie ist ein Sperrauftrag.
            ->andWhere('m.attempts < :maxAttempts OR m.syncState = :sperre OR (m.syncState != :loeschung AND m.consentAt <= m.revokedAt)')
            ->setParameter('sperre', MarketingSyncState::BLACKLIST_PENDING)
            ->setParameter('loeschung', MarketingSyncState::REMOVAL_PENDING)
            ->setParameter('states', [
                MarketingSyncState::PENDING,
                MarketingSyncState::REMOVAL_PENDING,
                MarketingSyncState::BLACKLIST_PENDING,
                // ⚠ BF-86: `FAILED` gehört hierher. Vorher fragte die Abfrage nur
                // die beiden erstgenannten Zustände ab – eine einmal
                // fehlgeschlagene Übertragung wurde damit **nie wieder**
                // aufgegriffen, entgegen AK-19. Ein einzelner 429 von Brevo
                // (bei Lastspitzen der Normalfall) fror den Kontakt dauerhaft
                // ein, ohne dass ein Alarm entstand.
                //
                // Den Rückzug besorgt `attempts < :maxAttempts` weiter unten –
                // darüber und nicht über den Zustand bleibt eine dauerhaft
                // scheiternde Zeile am Ende liegen.
                MarketingSyncState::FAILED,
            ])
            ->setParameter('maxAttempts', MarketingContact::MAX_ATTEMPTS);
    }

    /**
     * Zählung je Zustand – Grundlage der Kopfzeile in der Verwaltung.
     *
     * @return array<string, int> Zustandswert => Anzahl
     */
    public function countBySyncState(): array
    {
        $rows = $this->createQueryBuilder('m')
            ->select('m.syncState AS state, COUNT(m.id) AS total')
            ->groupBy('m.syncState')
            ->getQuery()
            ->getResult();

        $counts = [];

        foreach ($rows as $row) {
            $state = $row['state'];
            $counts[$state instanceof MarketingSyncState ? $state->value : (string) $state] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * Wie viele Adressen tragen eine gültige Werbe-Einwilligung?
     *
     * Gegenstück zur Kontaktzahl in Brevo (AK-27). Gesperrte Zeilen zählen
     * nicht mit – sie stehen nur noch da, damit der nächste Lauf die Adresse
     * nicht erneut einträgt.
     */
    public function countConsented(): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->where('m.revokedAt IS NULL OR m.consentAt > m.revokedAt')
            ->andWhere('m.syncState != :removal')
            ->setParameter('removal', MarketingSyncState::REMOVAL_PENDING)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Zeilen zu einer Menge von Adressen – für die Wartelisten-Verwaltung,
     * die pro Seite bis zu einigen Dutzend Zeilen anzeigt.
     *
     * Eine einzelne Abfrage statt einer je Zeile: Die Liste lädt sonst bei
     * 50 Einträgen 50 Mal nach.
     *
     * @param string[] $emails
     *
     * @return array<string, MarketingContact> kleingeschriebene Adresse => Zeile
     */
    public function findIndexedByEmails(array $emails): array
    {
        $normalised = array_values(array_unique(array_filter(
            array_map(static fn (string $email): string => mb_strtolower(trim($email)), $emails),
            static fn (string $email): bool => '' !== $email,
        )));

        if ([] === $normalised) {
            return [];
        }

        $contacts = $this->createQueryBuilder('m')
            ->where('m.email IN (:emails)')
            ->setParameter('emails', $normalised)
            ->getQuery()
            ->getResult();

        $indexed = [];

        foreach ($contacts as $contact) {
            $indexed[$contact->getEmail()] = $contact;
        }

        return $indexed;
    }
}
