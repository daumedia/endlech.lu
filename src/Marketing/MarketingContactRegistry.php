<?php

namespace App\Marketing;

use App\Entity\MarketingContact;
use App\Entity\AppWaitlistEntry;
use App\Entity\OrganisationWaitlistEntry;
use App\Entity\PartnerWaitlistEntry;
use App\Entity\User;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Enum\WaitlistStatus;
use App\Repository\MarketingContactRepository;
use App\Waitlist\WaitlistEntryInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Führt das Auftragsbuch `marketing_contact` (Feature 04).
 *
 * ⚠ **Diese Klasse ruft Brevo nicht.** Sie schreibt nur, was dort stehen soll;
 * ein wiederkehrender Konsolenbefehl arbeitet das ab. Das ist keine Vorliebe,
 * sondern die einzige Bauweise, die hier trägt: Auf Production läuft
 * `MESSENGER_TRANSPORT_DSN=sync://` und kein Worker (BF-48). Eine per Messenger
 * „asynchron" verschickte Nachricht liefe dort **synchron im Request** – und
 * damit hinge jede Wartelisten-Anmeldung an der Erreichbarkeit eines fremden
 * Dienstes. Genau das verbietet AK-17.
 *
 * ⚠ **Kein `flush()`.** Die Aufrufer stehen mitten in einem eigenen Vorgang
 * (Bestätigung, Kontolöschung) und schließen ihn selbst ab. Ein `flush()` von
 * hier aus schriebe deren halbfertigen Zustand mit.
 */
class MarketingContactRegistry
{
    /**
     * In diesem Vorgang angelegte, noch nicht geschriebene Zeilen.
     *
     * ⚠ BF-85: `findOneByEmail()` fragt die Datenbank und sieht eine mit
     * `persist()` vorgemerkte Zeile **nicht**. Zwei `record()`-Aufrufe für
     * dieselbe Adresse ohne `flush()` dazwischen legten deshalb zwei Entities
     * an, und der gemeinsame `flush()` scheiterte am Unique-Index — mit einer
     * `UniqueConstraintViolationException`, die den ganzen Vorgang mitriss.
     * `MarketingImportCommand` musste aus genau diesem Grund von Hand
     * entdoppeln.
     *
     * @var array<string, MarketingContact> kleingeschriebene Adresse => Zeile
     */
    private array $vorgemerkt = [];

    public function __construct(
        private readonly MarketingContactRepository $contacts,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Sucht die Zeile — erst unter den vorgemerkten, dann in der Datenbank.
     *
     * Eine vorgemerkte Zeile, die der EntityManager nicht mehr führt (nach
     * einem `clear()`, wie es der Trockenlauf des Imports macht), wird
     * verworfen: Sie zeigte sonst auf einen Zustand, den es nicht mehr gibt.
     */
    private function finde(string $email): ?MarketingContact
    {
        $schluessel = mb_strtolower(trim($email));

        if (isset($this->vorgemerkt[$schluessel])) {
            if ($this->entityManager->contains($this->vorgemerkt[$schluessel])) {
                return $this->vorgemerkt[$schluessel];
            }

            unset($this->vorgemerkt[$schluessel]);
        }

        return $this->contacts->findOneByEmail($email);
    }

    /**
     * Trägt eine bestätigte Wartelisten-Anmeldung ins Auftragsbuch ein.
     *
     * Gibt `null` zurück, wenn nichts zu tun war – das ist der Normalfall und
     * kein Fehler.
     */
    public function recordWaitlistEntry(WaitlistEntryInterface $entry): ?MarketingContact
    {
        // AK-05: Wer den Double-Opt-In nie abgeschlossen hat, hat nie belegt,
        // dass die Adresse ihm gehört. Er geht nicht nach Brevo (EC-03).
        //
        // ⚠ BF-89: **`hasSelfConfirmed()`, nicht `isConfirmed()`.** Letzteres
        // ist auch nach einem Verwaltungs-Statuswechsel wahr — darüber gelangte
        // eine nie bestätigte Adresse nach Brevo. Der Unterschied ist der
        // ganze Punkt dieser Zeile.
        if (!$entry->hasSelfConfirmed() || !$entry->hasMarketingConsent()) {
            return null;
        }

        return $this->record(
            email: $entry->getEmail(),
            origin: $this->originOf($entry),
            consentAt: $entry->getMarketingConsentAt() ?? new \DateTimeImmutable(),
            locale: $entry->getLocale(),
            contactName: $entry->getContactName(),
            // ⚠ **BF-120: `getDisplayName()` bedeutet nicht überall dasselbe.**
            // Bei B14 und B15 ist es ein echter Organisationsname und gehört
            // als Brevo-Attribut ORGANISATION hinaus. Bei der App-Warteliste
            // liefert dieselbe Methode das **Plattform-Label** („iOS") — sie
            // erhebt keinen Namen, und die Verwaltungsliste braucht dort etwas
            // Anzeigbares. Über diesen geteilten Aufruf wanderte die
            // Plattformwahl nach Brevo, obwohl AK-54 und der Entwurf sie
            // ausdrücklich ausschließen („Beide Felder bleiben leer").
            //
            // Die Abfrage steht hier und nicht in der Entity: `getDisplayName()`
            // ist für die Anzeige richtig; falsch war allein, sie ungeprüft als
            // Marketing-Attribut weiterzureichen.
            organisationName: $entry instanceof AppWaitlistEntry ? null : $entry->getDisplayName(),
            funnelStatus: $entry->getStatus(),
        );
    }

    /**
     * Trägt ein bestätigtes Nutzerkonto ins Auftragsbuch ein.
     *
     * @param string|null $locale Sprache der Anfrage, in der eingewilligt oder bestätigt wurde
     *                            (Feature 12, AK-40). Ohne Angabe — eine Neuableitung ohne
     *                            Anfrage, etwa nach BF-84 — bleibt die schon gespeicherte
     *                            Sprache stehen. Bis Feature 12 stand hier fest `de`: Ein Konto
     *                            hat keine eigene Sprache, und die Willkommens-Mail aus Brevo
     *                            wäre jedem auf Deutsch gekommen.
     */
    public function recordUser(User $user, ?string $locale = null): ?MarketingContact
    {
        // AK-05: dieselbe Regel wie bei den Wartelisten – erst die bestätigte
        // Adresse, dann der Kontakt.
        if (!$user->isVerified() || !$user->hasMarketingConsent()) {
            return null;
        }

        return $this->record(
            email: $user->getEmail(),
            origin: MarketingOrigin::ACCOUNT,
            consentAt: $user->getMarketingConsentAt() ?? new \DateTimeImmutable(),
            locale: $locale ?? $this->finde($user->getEmail())?->getLocale() ?? 'de',
            contactName: $user->getName(),
            organisationName: null,
            // Ein Konto durchläuft keinen Vertriebstrichter – das Attribut
            // bleibt leer, statt einen Status vorzutäuschen.
            funnelStatus: null,
        );
    }

    /**
     * Legt die Zeile an oder schreibt sie fort und stellt sie auf `pending`.
     *
     * Gibt `null` zurück, wenn eine bestehende **Sperre** die Eintragung
     * verhindert.
     */
    public function record(
        string $email,
        MarketingOrigin $origin,
        \DateTimeImmutable $consentAt,
        string $locale,
        ?string $contactName = null,
        ?string $organisationName = null,
        ?WaitlistStatus $funnelStatus = null,
    ): ?MarketingContact {
        $contact = $this->finde($email);

        if (null === $contact) {
            $contact = new MarketingContact();
            $contact->setEmail($email);
            $this->entityManager->persist($contact);
            $this->vorgemerkt[$contact->getEmail()] = $contact;
        } elseif ($this->wouldStayBlocked($contact, $consentAt)) {
            // AK-12: Wer sich abgemeldet hat, wird vom nächsten Lauf nicht
            // erneut eingetragen. Die Zeile bleibt als Sperre stehen.
            return null;
        }

        $contact
            ->setOrigin($origin)
            // AK-45: Der jüngere Zeitpunkt gewinnt. Liegt die Einwilligung nach
            // dem Widerruf, ist die Sperre überholt und die Adresse wieder
            // frei – `revokedAt` bleibt als Historie stehen, `isBlocked()`
            // vergleicht die beiden Zeitpunkte.
            ->setConsentAt($consentAt)
            ->setLocale($locale)
            ->setContactName($contactName)
            ->setOrganisationName($organisationName)
            ->setFunnelStatus($funnelStatus)
            ->setSyncState(MarketingSyncState::PENDING)
            ->setLastError(null)
            // Ein neuer Auftrag verdient neue Versuche: Sonst bliebe eine
            // Adresse, die vor Wochen fünfmal scheiterte, für immer liegen.
            ->setAttempts(0);

        return $contact;
    }

    /**
     * Schreibt eine bestätigte Adressänderung im Auftragsbuch fort (EC-02).
     *
     * Brevo adressiert den Kontakt über `ext_id`, also über die Kennung dieser
     * Zeile, und bekommt die neue Adresse als Attribut mit. Deshalb ist der
     * Wechsel dort eine Änderung und kein zweiter Kontakt – Voraussetzung ist
     * aber, dass hier **dieselbe** Zeile weitergeführt wird. Ein `record()` mit
     * der neuen Adresse legte eine zweite an; die alte bliebe stehen und würde
     * weiter bespielt.
     *
     * Eine unbekannte Adresse läuft folgenlos durch – wer nie im Auftragsbuch
     * stand, hat auch nichts fortzuschreiben (Muster von `scheduleRemoval()`).
     * Nur eines gilt auch dann: Ist die neue Adresse selbst abgemeldet, endet das Abo des
     * Kontos (`aboAnAbgemeldeterAdresseBeenden()`, Feature 12 / AK-69).
     *
     * ⚠ BF-244: Ein Konto, das seine alte Adresse nie bestätigt hat, nimmt **nichts** mit und räumt nichts auf.
     */
    public function changeEmail(string $previousEmail, string $newEmail): ?MarketingContact
    {
        $this->aboAnAbgemeldeterAdresseBeenden($previousEmail, $newEmail);

        // ⚠ BF-244: Nur eine BESTÄTIGTE Adresse spricht für ihren Inhaber (wie BF-155). Ein Konto mit fremder Adresse
        // kann jeder anlegen; ohne diese Schranke wanderte der Kontakt des echten Inhabers samt Name und Organisation
        // unter die Adresse des Fremden, oder dessen Abmeldung bekam einen Löschauftrag. Ein eigener Kontakt geht dabei
        // nie verloren: Ein unbestätigtes Konto hat keinen (`recordUser()`), er entsteht erst mit der Bestätigung.
        foreach ($this->umgezogeneKonten($previousEmail, mb_strtolower(trim($newEmail))) as $konto) {
            if (!$konto->isVerified()) {
                return null;
            }
        }

        $contact = $this->finde($previousEmail);

        if (null === $contact) {
            return null;
        }

        // Beide Seiten kleingeschrieben vergleichen: `setEmail()` normalisiert,
        // ein reiner Schreibweisenwechsel ist deshalb keine Änderung.
        $normalised = mb_strtolower(trim($newEmail));

        if ($contact->getEmail() === $normalised) {
            return $contact;
        }

        $collision = $this->finde($normalised);

        if (null !== $collision) {
            // ⚠ Unter der neuen Adresse steht bereits eine Zeile – etwa, weil
            // derselbe Mensch sich damit schon auf einer Warteliste eingetragen
            // hat. Ein `setEmail()` liefe hier in den Unique-Index auf `email`,
            // und der Nutzer bekäme beim Bestätigen seiner Adressänderung einen
            // 500er zu sehen. Das ist der schlechteste denkbare Ausgang: Die
            // Änderung ist zu diesem Zeitpunkt bereits am Konto wirksam.
            //
            // Maßgeblich bleibt deshalb die vorhandene Zeile (EC-01: eine
            // Adresse, ein Kontakt), und die alte wird zum Löschauftrag – sonst
            // bespielte der nächste Lauf weiter eine aufgegebene Adresse.
            // Ohne auslösende Quelle, und das ist hier richtig: Der Nutzer
            // trägt zu diesem Zeitpunkt bereits die neue Adresse, taucht unter
            // der alten also gar nicht mehr auf. Steht dort noch eine
            // Warteliste mit gültiger Einwilligung, erkennt `scheduleRemoval()`
            // sie und lässt den Kontakt stehen (BF-84).
            // ⚠ BF-169: „Taucht nicht mehr auf" stimmt erst, seit `sourcesFor()` die
            // Adresse am Objekt nachprüft — die Abfrage findet das Konto noch unter der
            // alten, weil der `flush()` erst nach diesem Aufruf kommt.
            $umgezogen = $this->umgezogeneKonten($previousEmail, $normalised);
            $this->scheduleRemoval($contact->getEmail());

            // Das Konto bringt seine Einwilligung mit an die neue Adresse. Gegen eine jüngere
            // Sperre hat es sie oben schon verloren (AK-69) — dann trägt `recordUser()` nichts ein.
            foreach ($umgezogen as $konto) {
                if (null !== $this->recordUser($konto)) {
                    return $collision;
                }
            }

            $collision
                ->setSyncState($this->zustandNachAdresswechsel($collision))
                ->setLastError(null)
                ->setAttempts(0);

            return $collision;
        }

        // ⚠ Die Umschreibung läuft auch bei einer **gesperrten** Zeile. Die
        // Sperre gehört zum Menschen, nicht zur Adresse; bliebe sie unter der
        // alten stehen, legte die nächste Einwilligung unter der neuen Adresse
        // eine zweite Zeile an und die Abmeldung wäre verloren (AK-12).
        // Übertragen wird trotzdem nichts: `findOpenForSync()` hält gesperrte
        // Zeilen unabhängig vom Zustand draußen.
        $contact
            ->setEmail($normalised)
            ->setSyncState($this->zustandNachAdresswechsel($contact))
            ->setLastError(null)
            ->setAttempts(0);

        return $contact;
    }

    /**
     * Wechselt ein Konto auf eine Adresse, die selbst abgemeldet ist, endet sein Abo (Feature 12, AK-69).
     *
     * Die jüngere Sperre bleibt stehen: Eine Abmeldung hebt nur eine ausdrückliche neue
     * Einwilligung auf, kein Adresswechsel. Ohne diese Zeile stünde im Profil „abonniert",
     * obwohl nichts ankommt — und der Schalter böte nur das Abbestellen an. Eine Einwilligung,
     * die jünger ist als die Sperre, bleibt unberührt.
     *
     * Gilt auch für ein unbestätigtes Konto: Es verliert nur seine eigene Einwilligung (vgl. BF-155).
     */
    private function aboAnAbgemeldeterAdresseBeenden(string $previousEmail, string $newEmail): void
    {
        $normalised = mb_strtolower(trim($newEmail));
        $contact = $this->finde($normalised);

        // Ein reiner Schreibweisenwechsel ist kein Adresswechsel.
        if (null === $contact || mb_strtolower(trim($previousEmail)) === $normalised) {
            return;
        }

        foreach ($this->umgezogeneKonten($previousEmail, $normalised) as $konto) {
            $einwilligung = $konto->getMarketingConsentAt();

            if (null !== $einwilligung && $this->wouldStayBlocked($contact, $einwilligung)) {
                $konto->setMarketingConsentAt(null);
            }
        }
    }

    /**
     * Welcher Zustand nach einem Adresswechsel gilt.
     *
     * ⚠ BF-157: Ein offener Sperr- oder Löschauftrag bleibt stehen. Vorher setzte der Wechsel
     * ohne Ansehen `pending`; eine gesperrte Zeile holt `findOpenForSync()` aber nur mit einem
     * dieser beiden Aufträge ab — die Sperre erreichte Brevo nie, und der Kontakt bekam weiter
     * Kampagnen an die alte Adresse. Brevo adressiert über `ext_id`; der Auftrag trifft also auch
     * nach dem Wechsel den richtigen Kontakt.
     */
    private function zustandNachAdresswechsel(MarketingContact $contact): MarketingSyncState
    {
        $zustand = $contact->getSyncState();

        return MarketingSyncState::REMOVAL_PENDING === $zustand || MarketingSyncState::BLACKLIST_PENDING === $zustand
            ? $zustand
            : MarketingSyncState::PENDING;
    }

    /**
     * Stellt den Auftrag, den Kontakt bei Brevo zu entfernen.
     *
     * ⚠ **Muss laufen, BEVOR die Quelle gelöscht wird** (AK-13, AK-14). Danach
     * gibt es niemanden mehr, der den Auftrag stellen könnte – und die Adresse
     * bliebe für immer in Brevo stehen. Dass diese Tabelle keinen
     * Fremdschlüssel hat, ist genau dafür da: Der Auftrag überlebt seine
     * Quelle.
     *
     * ⚠ Die lokale Löschung hängt **nicht** vom Erfolg bei Brevo ab (AK-16).
     * Sie läuft durch; der Rest steht im Auftragsbuch.
     *
     * Eine unbekannte Adresse läuft folgenlos durch – wer nie übertragen
     * wurde, hat dort nichts zu löschen (EC-04).
     *
     * ⚠ **BF-84: Der Löschauftrag gilt der Adresse, ausgelöst hat ihn aber
     * eine einzelne Quelle.** Das Auftragsbuch führt bewusst **eine Zeile je
     * Adresse** – das löst EC-01 beim Eintragen und kippt beim Austragen:
     * Steht dieselbe Adresse auf einer Warteliste **und** an einem Konto
     * (ein Restaurantbesitzer mit persönlichem Konto), löschte der Widerruf
     * der Warteliste vorher auch den Kontakt des Kontos – dessen Einwilligung
     * niemand zurückgenommen hatte, ohne jede Fehleranzeige.
     *
     * Deshalb wird gelöscht **nur, wenn keine andere Quelle mehr eine gültige
     * Einwilligung trägt**. Andernfalls wandert die Zeile auf die verbleibende
     * Quelle: Herkunft, Namen und Vertriebsstatus werden von dort neu
     * abgeleitet, der Zustand geht auf `pending`, und der nächste Lauf schreibt
     * den Kontakt bei Brevo fort statt ihn zu entfernen.
     *
     * @param object|null $ausloesendeQuelle Der Eintrag bzw. das Konto, das
     *                                       gerade gelöscht wird. Er zählt
     *                                       nicht mehr mit – zum Zeitpunkt des
     *                                       Aufrufs steht er noch in der
     *                                       Datenbank, ist aber im Begriff zu
     *                                       verschwinden.
     */
    public function scheduleRemoval(string $email, ?object $ausloesendeQuelle = null): ?MarketingContact
    {
        $contact = $this->finde($email);

        if (null === $contact) {
            return null;
        }

        $verbleibende = $this->aktiveQuellen($email, $ausloesendeQuelle);

        if ([] !== $verbleibende) {
            return $this->recordSource($verbleibende[0]);
        }

        $contact
            ->setSyncState(MarketingSyncState::REMOVAL_PENDING)
            ->setLastError(null)
            ->setAttempts(0);

        return $contact;
    }

    /**
     * Quellen unter dieser Adresse, die eine **gültige** Werbe-Einwilligung
     * tragen – also bestätigt bzw. verifiziert sind und nicht widerrufen haben.
     *
     * Dieselben Bedingungen wie in `recordWaitlistEntry()`/`recordUser()`; sie
     * stehen hier ein zweites Mal, weil dort eine Quelle **eingetragen** und
     * hier gezählt wird, ob eine übrig bleibt.
     *
     * @return list<PartnerWaitlistEntry|OrganisationWaitlistEntry|User>
     */
    private function aktiveQuellen(string $email, ?object $ausser = null): array
    {
        $aktive = [];

        foreach ($this->sourcesFor($email) as $quelle) {
            if ($quelle === $ausser) {
                continue;
            }

            if (!$quelle->hasMarketingConsent()) {
                continue;
            }

            // ⚠ BF-89: bei Wartelisten `hasSelfConfirmed()`, nicht
            // `isConfirmed()` — sonst hielte ein bloß verwaltungsseitig
            // weitergesetzter Eintrag den Kontakt am Leben.
            $bestaetigt = $quelle instanceof User
                ? $quelle->isVerified()
                : $quelle->hasSelfConfirmed();

            if ($bestaetigt) {
                $aktive[] = $quelle;
            }
        }

        return $aktive;
    }

    /**
     * Trägt eine beliebige Quelle ein – die Fallunterscheidung an einer Stelle.
     */
    private function recordSource(object $quelle): ?MarketingContact
    {
        if ($quelle instanceof User) {
            return $this->recordUser($quelle);
        }

        if ($quelle instanceof WaitlistEntryInterface) {
            return $this->recordWaitlistEntry($quelle);
        }

        return null;
    }

    /**
     * Sperrt eine Adresse, weil Brevo eine Abmeldung, einen harten Bounce oder
     * eine Beschwerde gemeldet hat (AK-11).
     *
     * Zwei Wirkungen, und beide sind nötig:
     *
     * 1. **Die Zeile im Auftragsbuch wird zur Sperre** (`revokedAt`). Ohne sie
     *    trüge der nächste Lauf dieselbe Adresse erneut ein (AK-12) – eine
     *    Abmeldung, von der nur Brevo weiß, wäre nach 5 Minuten überschrieben.
     * 2. **Die Einwilligung an der Quelle wird gelöscht.** Sonst stünde im
     *    Wartelisten-Eintrag bzw. am Konto weiterhin eine Zustimmung, die der
     *    Mensch gerade zurückgenommen hat – und der Datenexport (AK-44) meldete
     *    ihm eine Einwilligung, die es nicht mehr gibt.
     *
     * ⚠ **Es wird keine Zeile angelegt, wenn keine existiert.** Eine Sperre auf
     * Vorrat für eine Adresse, die nie eingewilligt hat, wäre ein Datensatz
     * über einen Menschen, der mit uns nichts zu tun hat.
     *
     * ⚠ **Der Zustand bleibt, wie er ist** — bis auf eine Lage (BF-185, siehe unten im Code): Hat ein
     * Lauf eine frühere Sperre aufgehoben, geht die neue noch einmal hinaus. Insbesondere wird aus einer Sperre
     * kein Löschauftrag: Der Werbewiderspruch lässt die Anmeldung bestehen
     * (Entscheidung 7), und der Kontakt darf in Brevo stehen bleiben – dort ist
     * er nach der Abmeldung ohnehin auf „blacklisted" und bekommt nichts mehr.
     * Ihn zu löschen nähme Brevo die eigene Abmelde-Erinnerung weg.
     *
     * ⚠ **BF-84b: Ohne Zeile im Auftragsbuch geschieht gar nichts.** Brevo
     * meldet `contactDeleted` **auch bei einer Löschung über die API** – also
     * als Echo unseres eigenen `delete()`-Aufrufs. Vorher leerte dieses Echo
     * `marketing_consent_at` an allen Quellen; damit verschwand ein
     * Einwilligungsnachweis nach Art. 7 Abs. 1 DSGVO, den niemand widerrufen
     * hatte. Ist die Zeile weg, war die Löschung unsere eigene – dann gibt es
     * nichts zu sperren und erst recht nichts zu entwerten.
     *
     * @param bool $einwilligungZurueckziehen Nur eine **Willenserklärung des
     *                                        Empfängers** (Abmeldung) oder ein
     *                                        Zustellproblem (Bounce, Beschwerde)
     *                                        entwertet die Einwilligung an der
     *                                        Quelle. Eine gelöschte Karteikarte
     *                                        bei Brevo tut das nicht — sie sagt
     *                                        nichts über den Willen des
     *                                        Menschen aus.
     */
    public function blockByEmail(string $email, bool $einwilligungZurueckziehen = true): void
    {
        $contact = $this->finde($email);

        if (null === $contact) {
            return;
        }

        // ⚠ BF-185: Diese Meldung kann verspätet eintreffen. War die Zeile schon einmal gesperrt und gilt
        // wieder als eingewilligt, hat ein Lauf die Sperre bei Brevo womöglich NACH der gemeldeten Abmeldung
        // aufgehoben (`emailBlacklisted: false`) — dann ist der Kontakt dort offen, obwohl Brevo ihn eben
        // als abgemeldet meldet. Nur in dieser Lage wird die Sperre noch einmal übertragen. Ist die Zeile
        // bereits gesperrt, entsteht kein Auftrag: Meldet Brevo unsere eigene Sperre zurück, liefe er sonst
        // im Kreis.
        $aufhebungMoeglich = null !== $contact->getRevokedAt() && !$contact->isBlocked();
        $this->sperren($contact);

        if ($aufhebungMoeglich && MarketingSyncState::REMOVAL_PENDING !== $contact->getSyncState()) {
            $contact
                ->setSyncState(MarketingSyncState::BLACKLIST_PENDING)
                ->setLastError(null)
                ->setAttempts(0);
        }

        if (!$einwilligungZurueckziehen) {
            return;
        }

        foreach ($this->sourcesFor($email) as $source) {
            $source->setMarketingConsentAt(null);
        }
    }

    /**
     * Ein Konto bestellt über Endlech.lu ab — im Profil oder in der Einführung (Feature 12).
     *
     * Dieselbe Wirkung wie der Abmeldelink einer Brevo-Mail (`blockByEmail()`), mit einem
     * Unterschied: Hier weiß Brevo noch nichts. Deshalb bekommt **jede bestehende Zeile** den
     * Auftrag `BLACKLIST_PENDING`, und der nächste Lauf sperrt den Kontakt dort — auch eine, die
     * nach Aktenlage nie übertragen wurde (BF-181: Verlässlich ablesen lässt sich das nicht). Nur
     * ein Löschauftrag bleibt stehen, er wiegt schwerer.
     *
     * ⚠ **Gesperrt, nicht gelöscht** (design.md, Entscheidung 4). Ein gelöschter und später
     * neu angelegter Kontakt wäre für Brevo ein neuer — die Willkommens-Mail käme ein zweites
     * Mal (AK-44), und Brevos eigene Abmeldeerinnerung wäre weg.
     *
     * ⚠ **Die Einwilligung fällt an allen Quellen der Adresse** (Entscheidung 5): Es gibt einen
     * Brevo-Kontakt je Adresse, und eine Sperre trifft ihn ganz. Ließe man die Einwilligung an
     * einer Warteliste stehen, behauptete der Datenexport eine Zustimmung, die Brevo nicht mehr
     * ausführt.
     *
     * Gibt es den Kontakt bei Brevo nicht, bleibt der Auftrag folgenlos: Das `PUT` legt nichts an,
     * und eine 404 gilt als erledigt (AK-46). Ohne Zeile entsteht keine — eine Sperre auf Vorrat
     * wäre ein Datensatz über jemanden, der nie übertragen wurde.
     */
    public function revokeForAccount(User $user): void
    {
        // Das Konto selbst ist bei einem frisch angelegten, noch nicht geschriebenen Nutzer
        // nicht über die Abfrage zu finden.
        $user->setMarketingConsentAt(null);

        // ⚠ BF-155: Nur eine BESTÄTIGTE Adresse spricht für ihren Inhaber. Ein unbestätigtes Konto
        // kann jeder mit einer fremden Adresse anlegen (B01/AK-13 lässt es sich anmelden) — es
        // nimmt nur seine eigene Einwilligung zurück. Ohne diese Schranke löschte es mit zwei
        // Klicks den Einwilligungsnachweis des echten Inhabers auf einer Warteliste und ließe
        // dessen Brevo-Kontakt sperren (oder einen Löschauftrag in eine Sperre umwandeln).
        if (!$user->isVerified()) {
            return;
        }

        foreach ($this->sourcesFor($user->getEmail()) as $source) {
            $source->setMarketingConsentAt(null);
        }

        $contact = $this->finde($user->getEmail());

        if (null === $contact) {
            return;
        }

        $this->sperren($contact);

        // ⚠ Ein Löschauftrag bleibt einer — die Kontolöschung wiegt schwerer als eine Sperre.
        if (MarketingSyncState::REMOVAL_PENDING === $contact->getSyncState()) {
            return;
        }

        // Sperrauftrag für JEDE bestehende Zeile. ⚠ BF-167/BF-181: Ob es den Kontakt bei Brevo gibt,
        // weiß die Zeile nicht verlässlich — `syncedAt` heißt nur „letzte Übertragung bestätigt", eine
        // verlorene Antwort hinterlässt `failed`, und Adresswechsel wie neue Einwilligung setzen den
        // Versuchszähler zurück. Ein Sperrauftrag auf einen Kontakt, den es dort nicht gibt, ist
        // harmlos: `PUT` legt nichts an, 404 gilt als Erfolg (AK-46 bleibt: Es entsteht kein Kontakt).
        $contact
            ->setSyncState(MarketingSyncState::BLACKLIST_PENDING)
            ->setLastError(null)
            ->setAttempts(0);
    }

    /**
     * Setzt den Zeitpunkt der Sperre.
     *
     * ⚠ BF-160: Die Sperre darf nie VOR der Einwilligung liegen, die sie aufhebt.
     * `consentMomentFor()` legt eine Wieder-Einwilligung eine Sekunde hinter die vorige
     * Sperre; kommt die nächste Abmeldung noch in derselben Sekunde, läge „jetzt" davor —
     * `isBlocked()` (`consentAt <= revokedAt`) hielte die Zeile für eingewilligt, und der
     * nächste Lauf trüge die Adresse als Abonnent ein. Gilt für beide Wege der Abmeldung, den
     * im Profil und den von Brevo gemeldeten.
     */
    private function sperren(MarketingContact $contact): void
    {
        $jetzt = new \DateTimeImmutable();
        $contact->setRevokedAt($contact->getConsentAt() > $jetzt ? $contact->getConsentAt() : $jetzt);
    }

    /**
     * Zeitpunkt für eine neue Einwilligung, der sicher **nach** einer bestehenden Sperre liegt.
     *
     * ⚠ Die Datenbank speichert Sekunden. Bestellt jemand ab und abonniert in derselben Sekunde
     * wieder, wären `consent_at` und `revoked_at` nach dem Neuladen gleich — und
     * `isBlocked()` (`consentAt <= revokedAt`) hielte die neue Einwilligung für überholt. Das
     * Profil zeigte „abonniert", Brevo bekäme nichts. Eine Sekunde Vorsprung ist harmlos.
     */
    public function consentMomentFor(string $email, \DateTimeImmutable $now): \DateTimeImmutable
    {
        $contact = $this->finde($email);
        $revokedAt = $contact?->getRevokedAt();

        if (null === $revokedAt) {
            return $now;
        }

        // ⚠ BF-178: auch hinter die letzte Übertragung. Wurde die Sperre in derselben Sekunde
        // übertragen, in der wieder eingewilligt wird, wären `synced_at` und `consent_at` gleich — und
        // der Mapper schickt die Aufhebung nur, solange `synced_at` VOR der Einwilligung liegt.
        $schranke = $revokedAt;
        $syncedAt = $contact?->getSyncedAt();
        if (null !== $syncedAt && $syncedAt > $schranke) {
            $schranke = $syncedAt;
        }

        $sekunde = $schranke->setTime(
            (int) $schranke->format('H'),
            (int) $schranke->format('i'),
            (int) $schranke->format('s'),
        );

        return $now->getTimestamp() > $sekunde->getTimestamp()
            ? $now
            : $sekunde->modify('+1 second');
    }

    /**
     * Alle Stellen, an denen eine Werbe-Einwilligung zu dieser Adresse stehen
     * kann. Dieselbe Adresse kann in mehreren stehen (EC-01) – deshalb werden
     * alle drei durchsucht und nicht die erste gewinnt.
     *
     * @return list<PartnerWaitlistEntry|OrganisationWaitlistEntry|User>
     */
    private function sourcesFor(string $email): array
    {
        $normalised = mb_strtolower(trim($email));
        $sources = [];

        foreach ([PartnerWaitlistEntry::class, OrganisationWaitlistEntry::class, AppWaitlistEntry::class, User::class] as $class) {
            foreach ($this->entityManager->getRepository($class)->findBy(['email' => $normalised]) as $found) {
                // ⚠ BF-169: Die Abfrage sieht den Stand der Datenbank, das Objekt kann in diesem Vorgang
                // schon eine andere Adresse tragen (bestätigter Adresswechsel vor dem `flush()`).
                if (mb_strtolower(trim($found->getEmail())) === $normalised) {
                    $sources[] = $found;
                }
            }
        }

        return $sources;
    }

    /**
     * Konten, die in diesem Vorgang von der einen auf die andere Adresse wechseln — in der Datenbank
     * noch unter der alten, am Objekt schon unter der neuen.
     *
     * @return list<User>
     */
    private function umgezogeneKonten(string $von, string $nach): array
    {
        return array_values(array_filter(
            $this->entityManager->getRepository(User::class)->findBy(['email' => mb_strtolower(trim($von))]),
            static fn (User $user): bool => mb_strtolower(trim($user->getEmail())) === $nach,
        ));
    }

    /**
     * Herkunft einer Wartelisten-Anmeldung.
     *
     * Die Zuordnung steht hier und nicht im Interface: Der Typ einer
     * Organisation ist typspezifisch, und das Interface hält Typspezifisches
     * bewusst heraus.
     */
    private function originOf(WaitlistEntryInterface $entry): MarketingOrigin
    {
        if ($entry instanceof PartnerWaitlistEntry) {
            return MarketingOrigin::PARTNER;
        }

        if ($entry instanceof OrganisationWaitlistEntry) {
            $type = $entry->getType();

            return null === $type
                ? MarketingOrigin::COMPANY
                : MarketingOrigin::fromOrganisationType($type);
        }

        if ($entry instanceof AppWaitlistEntry) {
            return MarketingOrigin::APP;
        }

        // Ein vierter Wartelisten-Typ müsste hier eingetragen werden. Bis
        // dahin ist ACCOUNT die harmloseste Annahme: kein Vertriebskanal.
        return MarketingOrigin::ACCOUNT;
    }

    /**
     * Bliebe die Zeile auch mit dieser Einwilligung gesperrt?
     *
     * Entscheidung 8 des Entwurfs: AK-12 („nicht erneut anlegen") und AK-45
     * („Adresse wieder frei") stehen sonst gegeneinander. Maßgeblich ist der
     * jüngere Zeitpunkt.
     */
    private function wouldStayBlocked(MarketingContact $contact, \DateTimeImmutable $consentAt): bool
    {
        $revokedAt = $contact->getRevokedAt();

        return null !== $revokedAt && $consentAt <= $revokedAt;
    }
}
