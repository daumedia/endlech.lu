<?php

namespace App\Marketing;

use App\Entity\MarketingContact;
use App\Enum\MarketingSyncState;
use App\Repository\MarketingContactRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Arbeitet das Auftragsbuch ab – der einzige Ort im Projekt, der Brevos
 * Kontaktverwaltung ruft (Feature 04).
 *
 * Läuft ausschließlich aus einem Konsolenbefehl heraus, nie in einer Anfrage.
 * Damit hängt keine Anmeldung an der Erreichbarkeit eines fremden Dienstes
 * (AK-17), und ein Ausfall verzögert die Übertragung, statt sie zu verlieren.
 */
class MarketingSyncService
{
    public function __construct(
        private readonly MarketingContactRepository $contacts,
        private readonly MarketingPayloadMapper $mapper,
        private readonly BrevoContactClient $client,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        #[Autowire('%app.brevo_sync_batch%')]
        private readonly int $batchSize = 200,
        #[Autowire('%app.brevo_sync_delay_ms%')]
        private readonly int $delayMs = 200,
    ) {
    }

    /**
     * Ein Durchlauf.
     *
     * ⚠ **Fehlt der Schlüssel, wird nichts angefasst** (AK-47). Die Aufträge
     * bleiben stehen und gehen beim ersten Lauf mit gesetztem Schlüssel hinaus
     * – die Einwilligung geht nicht verloren, sie wartet.
     *
     * @param int|null $limit überschreibt den Deckel dieses Laufs (für Tests
     *                        und für einen bewusst kleinen ersten Lauf)
     */
    public function run(?int $limit = null): MarketingSyncResult
    {
        if (!$this->client->isConfigured()) {
            return new MarketingSyncResult(configured: false);
        }

        // AK-39: Deckel je Lauf. Der Rest bleibt im Auftragsbuch und kommt
        // beim nächsten Durchgang – ein einzelner Lauf gefährdet damit weder
        // das Kontingent des Anbieters noch die Zustellrate.
        $open = $this->contacts->findOpenForSync($limit ?? $this->batchSize);

        $synced = 0;
        $removed = 0;
        $failed = 0;
        $skipped = 0;
        $first = true;

        foreach ($open as $ausDemStapel) {
            // AK-39: Mindestabstand zwischen zwei Aufrufen. Vor dem ersten
            // nicht – dort gäbe es nichts, wovon Abstand zu halten wäre.
            if (!$first && $this->delayMs > 0) {
                usleep($this->delayMs * 1000);
            }
            $first = false;

            // ⚠ BF-242: Der Stapel wurde am Anfang des Laufs gelesen, ein Lauf dauert Minuten. Wer in dieser Zeit
            // abbestellte, wurde mit dem alten Stand trotzdem angelegt — und die Willkommens-Mail startet beim Eintritt
            // in die Liste (AK-46). Deshalb jede Zeile neu lesen, NACH der Wartezeit und direkt vor ihrem Aufruf.
            $contact = $this->contacts->findOpenForSyncFresh((int) $ausDemStapel->getId());

            if (null === $contact) {
                ++$skipped;

                continue;
            }

            // ⚠ BF-248: nicht `getSyncState()` — eine gesperrte Zeile auf `pending` oder `failed` ist ein Sperrauftrag.
            $auftrag = $contact->dueSyncState();

            // Gürtel und Hosenträger: `dueSyncState()` macht aus jeder
            // gesperrten offenen Zeile einen Sperrauftrag (AK-12). Sollte sich
            // das je ändern, geht hier trotzdem keine Werbung an jemanden, der
            // widersprochen hat. Lösch- und Sperraufträge sind ausgenommen:
            // Sie betreffen gerade Gesperrte.
            if ($contact->isBlocked()
                && MarketingSyncState::REMOVAL_PENDING !== $auftrag
                && MarketingSyncState::BLACKLIST_PENDING !== $auftrag) {
                ++$skipped;

                continue;
            }

            $gelesen = $this->stand($contact);
            $gelungen = match ($auftrag) {
                MarketingSyncState::REMOVAL_PENDING => $this->removeOne($contact),
                // Feature 12: Abbestellt über Endlech.lu — die Zeile ist gesperrt, der Kontakt
                // muss es bei Brevo auch werden.
                MarketingSyncState::BLACKLIST_PENDING => $this->blacklistOne($contact),
                default => $this->upsertOne($contact),
            };
            $entfernt = $gelungen && MarketingSyncState::REMOVAL_PENDING === $auftrag;

            if (!$this->festhalten($contact, $gelesen, $entfernt) || !$gelungen) {
                ++$failed;
            } elseif ($entfernt) {
                ++$removed;
            } else {
                ++$synced;
            }
        }

        return new MarketingSyncResult(
            synced: $synced,
            removed: $removed,
            failed: $failed,
            skipped: $skipped,
        );
    }

    /**
     * Woran sich erkennen lässt, ob eine andere Anfrage die Zeile während des Aufrufs geändert hat.
     *
     * `nutzdaten` sind die Spalten, aus denen `MarketingPayloadMapper` den Rumpf baut (BF-243) — leer bei Lösch- und
     * Sperraufträgen, die davon nichts übertragen. **Bekommt der Mapper ein Attribut dazu, gehört es auch hierher.**
     *
     * `state` ist, was in der Datenbank steht, `auftrag`, was der Lauf daraus macht (BF-248).
     *
     * @return array{state: string, auftrag: MarketingSyncState, email: string, consent: \DateTimeImmutable, revoked: \DateTimeImmutable|null, nutzdaten: array<string, string|null>}
     */
    private function stand(MarketingContact $contact): array
    {
        $auftrag = $contact->dueSyncState();
        $raeumtAuf = \in_array($auftrag, [MarketingSyncState::REMOVAL_PENDING, MarketingSyncState::BLACKLIST_PENDING], true);

        return [
            'state' => $contact->getSyncState()->value,
            'auftrag' => $auftrag,
            'email' => $contact->getEmail(),
            'consent' => $contact->getConsentAt(),
            'revoked' => $contact->getRevokedAt(),
            'nutzdaten' => $raeumtAuf ? [] : [
                'email' => $contact->getEmail(),
                'contact_name' => $contact->getContactName(),
                'organisation_name' => $contact->getOrganisationName(),
                'locale' => $contact->getLocale(),
                'origin' => $contact->getOrigin()->value,
                'funnel_status' => $contact->getFunnelStatus()?->value,
            ],
        ];
    }

    /**
     * Schreibt das Ergebnis eines Aufrufs — **nur, wenn die Zeile noch so dasteht, wie dieser Lauf sie gelesen hat**.
     *
     * ⚠ BF-185 (davor BF-166, BF-178): Ein Aufruf an Brevo dauert Sekunden, und in dieser Zeit kann im Profil
     * abbestellt, wieder abonniert oder die Adresse gewechselt werden. Bis 2026-12-22 schrieb ein gemeinsamer `flush()`
     * am Laufende `synced` bzw. `failed` ohne Ansehen darüber; zwei Nachträge danach reparierten einzelne Fälle, aber
     * nur bei gelungenen Zeilen. Ein `failed` über einem Sperrauftrag blieb für immer liegen: Die Zeile war gesperrt,
     * `findOpenForSync()` ließ sie damals aus, und Brevo schrieb weiter an jemanden, der widersprochen hatte.
     *
     * Deshalb **bedingt**: Hat sich die Zeile geändert, gilt der neuere Auftrag, und das Ergebnis des alten verfällt.
     * Der nächste Lauf arbeitet ihn ab; alle drei Aufrufe sind idempotent, ein doppelter schadet nicht. Geschrieben wird
     * je Zeile direkt nach ihrem Aufruf, nicht gesammelt (löst BF-87 mit): Ein Fehler beim Schreiben kostet eine Zeile,
     * nicht den ganzen Lauf.
     *
     * ⚠ BF-243: Dazu gehören die übertragenen Werte selbst. Ein Statuswechsel in der Verwaltung lässt eine offene Zeile
     * auf `pending`; ohne den Vergleich galt sie danach als `synced`, und Brevo behielt den alten Wert. `updated_at`
     * reicht dafür nicht (Sekunden), und verglichen wird **binär** (`CAST … AS BINARY`): Für die Sortierregel der
     * Datenbank sind „Jose“ und „José“ gleich. `<=>` ist MySQLs Gleichheit, die auch `NULL` vergleicht.
     *
     * ⚠ **Kein `flush()` in dieser Klasse.** Er schriebe die im Speicher geänderte Zeile unbedingt.
     *
     * @param array{state: string, auftrag: MarketingSyncState, email: string, consent: \DateTimeImmutable, revoked: \DateTimeImmutable|null, nutzdaten: array<string, string|null>} $gelesen
     */
    private function festhalten(MarketingContact $contact, array $gelesen, bool $entfernt): bool
    {
        $id = (int) $contact->getId();
        $db = $this->entityManager->getConnection();
        $bedingung = ' WHERE id = :id AND sync_state = :alt_state AND email = :alt_email'
            .' AND consent_at = :alt_consent AND (revoked_at = :alt_revoked OR (revoked_at IS NULL AND :alt_revoked IS NULL))';
        $werte = [
            'id' => $id,
            'alt_state' => $gelesen['state'],
            'alt_email' => $gelesen['email'],
            'alt_consent' => $gelesen['consent'],
            'alt_revoked' => $gelesen['revoked'],
        ];
        $typen = ['alt_consent' => Types::DATETIME_IMMUTABLE, 'alt_revoked' => Types::DATETIME_IMMUTABLE];

        foreach ($gelesen['nutzdaten'] as $spalte => $wert) {
            $bedingung .= " AND CAST($spalte AS BINARY) <=> CAST(:nutz_$spalte AS BINARY)";
            $werte['nutz_'.$spalte] = $wert;
        }

        try {
            if ($entfernt) {
                $geschrieben = $db->executeStatement('DELETE FROM marketing_contact'.$bedingung, $werte, $typen);
            } else {
                $geschrieben = $db->executeStatement(
                    'UPDATE marketing_contact SET sync_state = :state, synced_at = :synced, last_error = :fehler,'
                    .' attempts = :versuche, updated_at = :jetzt'.$bedingung,
                    $werte + [
                        'state' => $contact->getSyncState()->value,
                        'synced' => $contact->getSyncedAt(),
                        'fehler' => $contact->getLastError(),
                        'versuche' => $contact->getAttempts(),
                        'jetzt' => new \DateTimeImmutable(),
                    ],
                    $typen + ['synced' => Types::DATETIME_IMMUTABLE, 'jetzt' => Types::DATETIME_IMMUTABLE],
                );
            }

            if (0 === $geschrieben) {
                $uebertragen = MarketingSyncState::SYNCED === $contact->getSyncState() ? $contact->getSyncedAt() : null;
                $this->neuerenAuftragAbsichern($id, $gelesen, $uebertragen);
            }

            // Der Speicherstand muss der Datenbank folgen: Sonst trüge ein späterer `flush()` in
            // demselben Prozess das verfallene Ergebnis doch noch ein.
            if ($entfernt && $geschrieben > 0) {
                $this->entityManager->detach($contact);
            } else {
                $this->entityManager->refresh($contact);
            }

            return true;
        } catch (\Throwable $e) {
            // Protokollieren, nicht abbrechen: Eine unbehandelte Ausnahme ließe den Lauf scheitern
            // und verschwiege, dass der Aufruf bereits stattgefunden hat. Die Zeile behält ihren
            // Auftrag, der nächste Lauf holt sie erneut.
            $this->logger->error('Brevo-Kontaktabgleich: Zustand konnte nicht gespeichert werden', [
                'contact_id' => $id,
                'reason' => $e::class,
            ]);
            $this->entityManager->detach($contact);

            return false;
        }
    }

    /**
     * Die Zeile wurde während des Aufrufs geändert. Der neuere Auftrag bleibt; drei Dinge kann er aber nicht wissen, weil
     * sie dieser Lauf gerade erst bei Brevo bewirkt hat.
     *
     * @param array{state: string, auftrag: MarketingSyncState, email: string, consent: \DateTimeImmutable, revoked: \DateTimeImmutable|null, nutzdaten: array<string, string|null>} $gelesen
     * @param \DateTimeImmutable|null $uebertragen Zeitpunkt des gelungenen Aufrufs, `null` nach einem gescheiterten
     */
    private function neuerenAuftragAbsichern(int $id, array $gelesen, ?\DateTimeImmutable $uebertragen): void
    {
        $db = $this->entityManager->getConnection();

        // BF-166: gesperrt, ohne dass ein Auftrag steht (eine Abmeldung, die Brevo meldete) — und dieser Lauf hat den
        // Kontakt womöglich angelegt oder freigegeben.
        $db->executeStatement(
            'UPDATE marketing_contact SET sync_state = :sperre, attempts = 0, last_error = NULL'
            .' WHERE id = :id AND sync_state NOT IN (:auftraege) AND revoked_at IS NOT NULL AND consent_at <= revoked_at',
            [
                'sperre' => MarketingSyncState::BLACKLIST_PENDING->value,
                'id' => $id,
                'auftraege' => [MarketingSyncState::REMOVAL_PENDING->value, MarketingSyncState::BLACKLIST_PENDING->value],
            ],
            ['auftraege' => ArrayParameterType::STRING],
        );

        // BF-178: wieder eingewilligt, während dieser Lauf die Sperre übertrug. `synced_at` leeren, damit der Mapper die
        // Aufhebung mitschickt (seine Bedingung vergleicht mit `synced_at`).
        if (MarketingSyncState::BLACKLIST_PENDING === $gelesen['auftrag']) {
            $db->executeStatement(
                'UPDATE marketing_contact SET synced_at = NULL'
                .' WHERE id = :id AND revoked_at IS NOT NULL AND consent_at > revoked_at',
                ['id' => $id],
            );
        }

        // BF-243: Der Abgleich gelang, nur sein Inhalt ist überholt. Der Auftrag bleibt offen, der Zeitpunkt muss trotzdem
        // stehen: Hat dieser Aufruf eine Sperre aufgehoben, ginge die Aufhebung sonst mit dem Nachtrag noch einmal hinaus
        // und machte eine Abmeldung rückgängig, deren Meldung noch unterwegs ist (BF-165). Nur für dieselbe Einwilligung und
        // Sperre — eine jüngere hat dieser Lauf nicht übertragen.
        if (null !== $uebertragen && [] !== $gelesen['nutzdaten']) {
            $db->executeStatement(
                'UPDATE marketing_contact SET synced_at = :synced WHERE id = :id AND consent_at = :alt_consent'
                .' AND (revoked_at = :alt_revoked OR (revoked_at IS NULL AND :alt_revoked IS NULL))',
                ['synced' => $uebertragen, 'id' => $id, 'alt_consent' => $gelesen['consent'], 'alt_revoked' => $gelesen['revoked']],
                ['synced' => Types::DATETIME_IMMUTABLE, 'alt_consent' => Types::DATETIME_IMMUTABLE, 'alt_revoked' => Types::DATETIME_IMMUTABLE],
            );
        }
    }

    /**
     * Anlegen oder Fortschreiben – bei Brevo derselbe Aufruf.
     */
    private function upsertOne(MarketingContact $contact): bool
    {
        try {
            $this->client->upsert($this->mapper->toBrevoPayload($contact));
            $contact->markSynced();

            return true;
        } catch (\Throwable $e) {
            $this->recordFailure($contact, $e);

            return false;
        }
    }

    /**
     * Sperrauftrag ausführen (Feature 12, AK-36).
     *
     * Danach steht die Zeile auf `synced` und bleibt gesperrt — wie nach einer Abmeldung über
     * den Link einer Brevo-Mail. Sie wird nicht gelöscht: Die Sperre ist auch hier die
     * Erinnerung daran, dass dieser Mensch nichts mehr bekommen will (04/AK-12).
     */
    private function blacklistOne(MarketingContact $contact): bool
    {
        $id = $contact->getId();

        if (null === $id) {
            return false;
        }

        try {
            $this->client->blacklist($id);
            $contact->markSynced();

            return true;
        } catch (\Throwable $e) {
            $this->recordFailure($contact, $e);

            return false;
        }
    }

    /**
     * Löschauftrag ausführen.
     *
     * Erst wenn Brevo die Löschung bestätigt hat, verschwindet die Zeile
     * (in `festhalten()`). Bis dahin bleibt sie stehen – sonst wäre der Auftrag
     * weg und der Kontakt dort geblieben.
     */
    private function removeOne(MarketingContact $contact): bool
    {
        $id = $contact->getId();

        if (null === $id) {
            return false;
        }

        try {
            $this->client->delete($id);

            return true;
        } catch (\Throwable $e) {
            $this->recordFailure($contact, $e);

            return false;
        }
    }

    /**
     * ⚠ Protokolliert **Klasse und Meldung der eigenen Ausnahme**, nie die
     * Antwort des Dienstes im Wortlaut und nie eine vollständige Adresse
     * (AK-31). `BrevoRequestFailed` trägt bereits nur eine sichere Kurzform;
     * bei jeder anderen Ausnahme geht ausschließlich der Klassenname mit.
     */
    private function recordFailure(MarketingContact $contact, \Throwable $e): void
    {
        $reason = $e instanceof BrevoRequestFailed
            ? $e->getMessage()
            : $e::class;

        $contact->markFailed($reason);

        $this->logger->error('Brevo-Kontaktabgleich fehlgeschlagen', [
            'contact_id' => $contact->getId(),
            'state' => $contact->getSyncState()->value,
            'attempts' => $contact->getAttempts(),
            'reason' => $reason,
        ]);
    }
}
