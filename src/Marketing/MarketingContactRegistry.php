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
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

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
 * hier aus schriebe deren halbfertigen Zustand mit. Einzige Ausnahme ist
 * `withdraw()`: Dort IST der ganze Vorgang des Aufrufers eingeschlossen.
 */
class MarketingContactRegistry
{
    /** Wo eine Werbe-Einwilligung stehen kann — zugleich die Reihenfolge, in der `withdraw()` sperrt. */
    private const array QUELLEN = [PartnerWaitlistEntry::class, OrganisationWaitlistEntry::class, AppWaitlistEntry::class, User::class];

    private const int VERSUCHE = 10;
    private const int PAUSE_MS = 50;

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

        $contact = $this->record(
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

        return $contact ?? $this->ueberholteMitDerZeileFallenLassen($entry);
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

        $contact = $this->record(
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

        return $contact ?? $this->ueberholteMitDerZeileFallenLassen($user);
    }

    /**
     * BF-252: `record()` hat wegen der Sperre abgelehnt. Steht zugleich ein Löschauftrag, verschwindet die Sperre mit der Zeile,
     * und die überholte Einwilligung gälte wieder — also fällt sie hier. Ohne Löschauftrag bleiben Nachweis und Sperre
     * (BF-84b). Wer hier ankommt, hat seine Adresse bestätigt; BF-155 steht dem nicht entgegen.
     */
    private function ueberholteMitDerZeileFallenLassen(WaitlistEntryInterface|User $quelle): null
    {
        if (MarketingSyncState::REMOVAL_PENDING === $this->finde($quelle->getEmail())?->getSyncState()) {
            $quelle->setMarketingConsentAt(null);
        }

        return null;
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

        return $this->fortschreiben($contact, $origin, $consentAt, $locale, $contactName, $organisationName, $funnelStatus);
    }

    /** Die Zeile gehört ab jetzt dieser Quelle; der nächste Lauf überträgt sie. Ob eine Sperre dagegensteht, prüft der Aufrufer. */
    private function fortschreiben(
        MarketingContact $contact,
        MarketingOrigin $origin,
        \DateTimeImmutable $consentAt,
        string $locale,
        ?string $contactName,
        ?string $organisationName,
        ?WaitlistStatus $funnelStatus,
    ): MarketingContact {
        // ⚠ BF-245: Der Mapper schickt die Aufhebung nur, solange `synced_at` VOR der Einwilligung liegt. Hier kann sie
        // davor liegen: Die Sperre ging erst nach ihr hinaus (Adresswechsel, spät bestätigte Warteliste), oder eine ältere
        // Einwilligung löst die ab, deren Aufhebung noch aussteht. Dann `synced_at` leeren — wie in BF-178.
        // Verglichen in Sekunden, denn so liest der Mapper beide Werte aus der Datenbank.
        if ($this->aufhebungStehtAus($contact) && $contact->getSyncedAt()?->getTimestamp() >= $consentAt->getTimestamp()) {
            $contact->setSyncedAt(null);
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
     * Trägt allein das Konto die Zeile, zieht **dieselbe** Zeile um: Brevo adressiert den Kontakt über `ext_id`, also über
     * ihre Kennung, und bekommt die neue Adresse als Attribut. Der Wechsel ist dort eine Änderung und kein zweiter Kontakt;
     * die Willkommens-Mail kommt nicht noch einmal.
     *
     * ⚠ **BF-254: Steht unter der alten Adresse noch eine andere Quelle, bleibt die Zeile bei ihr.** Vorher zog sie
     * mit um: Der Widerruf auf der Warteliste fand nichts mehr, und ein Konto, das nie eingewilligt hatte, bekam Werbung.
     * Das Konto nimmt nur seine eigene, gültige Einwilligung mit und bekommt dafür eine eigene Zeile. Für Brevo ist die
     * neue Adresse dann ein neuer Kontakt (mit Willkommens-Mail) — unvermeidlich, denn beide Adressen brauchen einen.
     *
     * | Unter der alten Adresse bleibt        | alte Zeile                                | neue Adresse                      |
     * |---------------------------------------|-------------------------------------------|-----------------------------------|
     * | niemand, Konto gültig eingewilligt    | zieht um                                  | dieselbe Zeile                    |
     * | niemand, Zeile gesperrt               | zieht samt Sperre um                      | dieselbe Zeile                    |
     * | niemand, sonst                        | Löschauftrag                              | nichts                            |
     * | gültige Einwilligung eines Eintrags   | bleibt, neu abgeleitet                    | eigene Zeile, falls Konto gültig  |
     * | nur überholte eines Eintrags          | bleibt als Sperre                         | eigene Zeile, falls Konto gültig  |
     *
     * Steht die neue Adresse schon im Auftragsbuch, zieht nie etwas um: Ihre Zeile bleibt maßgeblich (EC-01), ein
     * `setEmail()` liefe in den Unique-Index. Ist sie selbst abgemeldet, endet das Abo des Kontos
     * (`aboAnAbgemeldeterAdresseBeenden()`, Feature 12 / AK-69) — auch, wenn es unter der alten keine Zeile hat.
     *
     * ⚠ Nur innerhalb von `withdraw()` rufen (BF-251), dem auch die neue Adresse genannt wurde (BF-255), und bevor der
     * `flush()` die neue Adresse des Kontos schreibt.
     *
     * ⚠ BF-244: Ein Konto, das seine alte Adresse nie bestätigt hat, nimmt **nichts** mit und räumt nichts auf — außer einer
     * Sperre, die nur noch seinetwegen dasteht (`releaseUnverified()`).
     *
     * @return MarketingContact|null die Zeile unter der neuen Adresse, sofern es eine gibt
     */
    public function changeEmail(string $previousEmail, string $newEmail): ?MarketingContact
    {
        // Kleingeschrieben vergleichen, wie `setEmail()` normalisiert: Ein reiner Schreibweisenwechsel ist keine Änderung.
        $normalised = mb_strtolower(trim($newEmail));

        if (mb_strtolower(trim($previousEmail)) === $normalised) {
            return $this->finde($normalised);
        }

        $konto = $this->umgezogenesKonto($previousEmail, $normalised);
        $neue = $this->finde($normalised);
        $this->aboAnAbgemeldeterAdresseBeenden($konto, $neue);

        // ⚠ BF-244: Nur eine BESTÄTIGTE Adresse spricht für ihren Inhaber (wie BF-155). Ein Konto mit fremder Adresse
        // kann jeder anlegen; ohne diese Schranke wanderte der Kontakt des echten Inhabers samt Name und Organisation
        // unter die Adresse des Fremden, oder dessen Abmeldung bekam einen Löschauftrag. Ein eigener Kontakt geht dabei
        // nie verloren: Ein unbestätigtes Konto hat keinen (`recordUser()`), er entsteht erst mit der Bestätigung.
        if (null !== $konto && !$konto->isVerified()) {
            $this->releaseUnverified($previousEmail, $konto);

            return null;
        }

        $alte = $this->finde($previousEmail);

        if (null === $alte) {
            return null;
        }

        $this->ueberholteUnbestaetigteFallenLassen($alte);

        $einwilligung = $konto?->getMarketingConsentAt();
        $kontoGilt = null !== $einwilligung && !$this->wouldStayBlocked($alte, $einwilligung);

        // Das Konto trägt schon die neue Adresse und zählt unter der alten nicht mehr mit (BF-169).
        if (null === $neue && ($alte->isBlocked() || $kontoGilt) && [] === $this->aktiveQuellen($previousEmail)) {
            return $this->umziehen($alte, $normalised, $konto);
        }

        // BF-246, BF-254: Die alte Zeile kommt nicht mit, und mit ihr nicht die Sperre, die diese Einwilligung überholt
        // hat. An der neuen Adresse gälte sie wieder, und der Wechsel abonnierte ungefragt. Die Sperre dorthin zu
        // verdoppeln geht nicht, sie träfe womöglich die Einwilligung einer Warteliste. Also fällt die Einwilligung.
        if ($alte->isBlocked() || !$kontoGilt) {
            $konto?->setMarketingConsentAt(null);
        }

        // Vor `scheduleRemoval()`: Dort bekommt die alte Zeile womöglich die Sprache des Eintrags.
        $sprache = null === $neue ? $alte->getLocale() : null;

        // ⚠ BF-84: Ohne auslösende Quelle. `scheduleRemoval()` findet, wer unter der alten Adresse bleibt: Dann gehört ihm die
        // Zeile, oder sie bleibt als Sperre stehen (BF-249). Bleibt niemand, wird der Kontakt gelöscht.
        $this->scheduleRemoval($previousEmail);

        // Ist die Sperre an der neuen Adresse jünger (AK-69) oder galt die Einwilligung nicht mehr, trägt das nichts ein.
        $eigene = null === $konto ? null : $this->recordUser($konto, $sprache);

        if (null !== $eigene || null === $neue) {
            return $eigene;
        }

        return $neue
            ->setSyncState($this->zustandNachAdresswechsel($neue))
            ->setLastError(null)
            ->setAttempts(0);
    }

    /**
     * Die Zeile zieht mit dem Konto an die neue Adresse.
     *
     * ⚠ Auch eine **gesperrte**. Die Sperre gehört zum Menschen, nicht zur Adresse (AK-12). Eingetragen wird dadurch
     * nichts: Aus einer gesperrten Zeile macht der Lauf höchstens einen Sperrauftrag (`MarketingContact::dueSyncState()`).
     */
    private function umziehen(MarketingContact $contact, string $email, ?User $konto): MarketingContact
    {
        $zustand = $this->zustandNachAdresswechsel($contact);

        // BF-254: Stammen die Angaben noch von einem Wartelisten-Eintrag, bleiben sie nicht am Konto hängen.
        if (MarketingOrigin::ACCOUNT !== $contact->getOrigin()) {
            if (!$contact->isBlocked() && null !== $einwilligung = $konto?->getMarketingConsentAt()) {
                $this->fortschreiben($contact, MarketingOrigin::ACCOUNT, $einwilligung, $contact->getLocale(), $konto->getName(), null, null);
            } else {
                // Für die Sperre genügt die Adresse.
                $contact->setOrigin(MarketingOrigin::ACCOUNT)->setContactName(null)->setOrganisationName(null)->setFunnelStatus(null);
            }
        }

        return $contact
            ->setEmail($email)
            ->setSyncState($zustand)
            ->setLastError(null)
            ->setAttempts(0);
    }

    /**
     * AK-69: Die neue Adresse ist selbst abgemeldet. Die jüngere Sperre bleibt stehen: Eine Abmeldung hebt nur eine
     * ausdrückliche neue Einwilligung auf, kein Adresswechsel. Ohne diese Zeile stünde im Profil „abonniert",
     * obwohl nichts ankommt — und der Schalter böte nur das Abbestellen an. Eine Einwilligung, die jünger ist als die
     * Sperre, bleibt unberührt. Gilt auch für ein unbestätigtes Konto: Es verliert nur seine eigene Einwilligung (vgl. BF-155).
     */
    private function aboAnAbgemeldeterAdresseBeenden(?User $konto, ?MarketingContact $neue): void
    {
        $einwilligung = $konto?->getMarketingConsentAt();

        if (null !== $neue && null !== $einwilligung && $this->wouldStayBlocked($neue, $einwilligung)) {
            $konto->setMarketingConsentAt(null);
        }
    }

    /**
     * Eine Einwilligung, die eine Sperre überholt hat, bevor ihr Eintrag je bestätigt wurde, belegt nichts. Verlässt die
     * Sperre beim Adresswechsel die Adresse, gälte sie wieder, sobald jemand den Bestätigungslink klickt (BF-254).
     * Ein bestätigter Eintrag behält dagegen Nachweis und Sperre (`scheduleRemoval()`).
     */
    private function ueberholteUnbestaetigteFallenLassen(MarketingContact $contact): void
    {
        foreach ($this->sourcesFor($contact->getEmail()) as $quelle) {
            $einwilligung = $quelle->getMarketingConsentAt();

            if ($quelle instanceof WaitlistEntryInterface && !$quelle->hasSelfConfirmed()
                && null !== $einwilligung && $this->wouldStayBlocked($contact, $einwilligung)) {
                $quelle->setMarketingConsentAt(null);
            }
        }
    }

    /**
     * Der Rahmen für jeden Weg, auf dem eine Quelle ihre Einwilligung verliert, verschwindet oder die Adresse wechselt:
     * Widerruf, Abbestellen, Kontolöschung, Abmeldung über Brevo, bestätigter Adresswechsel. Führt `$zuruecknehmen` samt `flush()` in einer Transaktion aus.
     *
     * ⚠ **BF-251: Erst alle Quellen der Adresse sperren, DANN im Auftragsbuch nachschlagen.** Umgekehrt fand der Widerruf
     * keine Zeile und stellte keinen Auftrag, während die Verwaltung oder der Import sie gerade aus demselben Eintrag
     * anlegte (`FreshContactWriter` hält dabei dessen Sperre) — der nächste Lauf trug jemanden ein, der eben widerrufen hatte.
     *
     * ⚠ **Reihenfolge Quellen → Auftragsbuch, und nach der letzten Sperre wartet niemand mehr.** Deshalb alle Quellen, nicht
     * nur die eigene: `scheduleRemoval()` und `revokeForAccount()` schreiben auch an die anderen. Müsste erst der `flush()`
     * warten, schlösse eine Verklemmung den EntityManager, und ein neuer Versuch wäre nicht mehr möglich.
     *
     * ⚠ **Vor der letzten Sperre nichts ohne Sperre lesen** — unter `REPEATABLE READ` legt die erste gewöhnliche Abfrage
     * den Stand der Transaktion fest. Die Nummern der Quellen und Zeilen kommen deshalb aus Abfragen davor; stimmen sie unter
     * der Sperre nicht mehr, beginnt der Versuch von vorn. Sonst zählte ein Konto, das eben erst auf diese Adresse gewechselt
     * ist, nicht als Quelle, und der Widerruf löschte seinen Kontakt (BF-255).
     *
     * ⚠ **BF-255: Ein Adresswechsel schreibt an zwei Adressen und sperrt deshalb beide.** Sonst schrieb er `pending` über den
     * Löschauftrag eines Widerrufs unter der neuen. Sortiert wird nach Nummer über beide Adressen hinweg, nicht je Adresse:
     * Zwei Wechsel in Gegenrichtung verklemmten sich sonst.
     *
     * ⚠ **Nur zum Zurücknehmen, nie zum Anlegen.** Eine fehlende Zeile wird bewusst nicht gesperrt: Die Lücken-Sperre im
     * Index hielte fremde Anmeldungen auf. Wer Zeilen anlegt, nimmt `FreshContactWriter`.
     *
     * ⚠ Nichts Auswärtiges (Mail, HTTP) in `$zuruecknehmen`: Es läuft unter der Sperre.
     *
     * @param WaitlistEntryInterface|User|string $quelle        was zurückgenommen wird, oder nur die Adresse. Ein Eintrag bzw.
     *                                                          Konto ist danach frisch gelesen
     * @param callable(): void                   $zuruecknehmen
     * @param string|null                        $neueAdresse   wohin das Konto dabei wechselt
     *
     * @return bool `false`, wenn es die Quelle nicht mehr gibt — dann ist nichts geschehen und nichts mehr zu tun
     *
     * @throws ServiceUnavailableHttpException wenn kein Platz zu bekommen war. Dann ist nichts geändert
     */
    public function withdraw(WaitlistEntryInterface|User|string $quelle, callable $zuruecknehmen, ?string $neueAdresse = null): bool
    {
        for ($versuch = 1; $versuch <= self::VERSUCHE; ++$versuch) {
            if ($versuch > 1) {
                usleep(self::PAUSE_MS * 1000);
            }

            $begonnen = false;

            try {
                $ergebnis = $this->unterSperre($quelle, static function () use ($zuruecknehmen, &$begonnen): void {
                    $begonnen = true;
                    $zuruecknehmen();
                }, $neueAdresse);
            } catch (RetryableException|UniqueConstraintViolationException $e) {
                // Die Transaktion ist als Ganzes zurückgenommen — auch, wenn unter der neuen Adresse eines
                // Adresswechsels eben eine Zeile entstand. Neu versucht wird nur, solange an den Objekten noch nichts
                // geändert war — und nicht, wenn schon die Sperrfrist der Datenbank (50 s) verstrichen ist.
                if ($begonnen || $e instanceof LockWaitTimeoutException) {
                    throw new ServiceUnavailableHttpException(5, previous: $e);
                }

                continue;
            }

            if (null !== $ergebnis) {
                return $ergebnis;
            }
        }

        throw new ServiceUnavailableHttpException(5);
    }

    /** @return bool|null `null`, wenn sich zwischen Nachschlagen und Sperren etwas verschoben hat: neu versuchen */
    private function unterSperre(WaitlistEntryInterface|User|string $quelle, callable $zuruecknehmen, ?string $neueAdresse): ?bool
    {
        $email = \is_string($quelle) ? $quelle : $quelle->getEmail();
        $adressen = null === $neueAdresse ? [$email] : [$email, $neueAdresse];
        $nummern = $this->nummernDerQuellen($adressen);
        $zeilen = $this->zeilenDerAdressen($adressen);
        $eigene = \is_string($quelle) || null === $quelle->getId()
            ? null
            : [$this->entityManager->getClassMetadata($quelle::class)->getName(), (int) $quelle->getId()];

        // Trägt das Konto inzwischen eine andere Adresse, steht es nicht in der Liste.
        if (null !== $eigene && !\in_array($eigene[1], $nummern[$eigene[0]], true)) {
            $nummern[$eigene[0]][] = $eigene[1];
            sort($nummern[$eigene[0]]);
        }

        return ContactTransaction::run(
            $this->entityManager->getConnection(),
            function () use ($quelle, $zuruecknehmen, $email, $adressen, $nummern, $zeilen, $eigene): ?bool {
                foreach ($nummern as $class => $ids) {
                    foreach ($ids as $id) {
                        if (!$this->quelleSperren($class, $id) && [$class, $id] === $eigene) {
                            return false;
                        }
                    }
                }

                if (!\is_string($quelle) && $quelle->getEmail() !== $email) {
                    return null;
                }

                foreach (array_keys($zeilen) as $id) {
                    if (null === $this->contacts->findForUpdate($id)) {
                        return null;
                    }
                }

                // Ab hier ist alles gesperrt, und erst jetzt wird gewöhnlich gelesen. Kam inzwischen eine Quelle dazu, oder
                // wurde eine Zeile angelegt, gelöscht oder umgezogen, ist das Falsche gesperrt.
                foreach ($this->nummernDerQuellen($adressen) as $class => $ids) {
                    if ([] !== array_diff($ids, $nummern[$class])) {
                        return null;
                    }
                }

                if ($zeilen !== $this->zeilenDerAdressen($adressen)) {
                    return null;
                }

                $zuruecknehmen();
                $this->entityManager->flush();

                return true;
            },
        );
    }

    /**
     * Sperrt eine Quelle und liest dabei ihren neuesten Stand (wie `MarketingContactRepository::findForUpdate()`).
     *
     * ⚠ Einzeln über die Nummer: Mit der Adresse als Bedingung sperrte MySQL mangels Index die ganze Tabelle.
     *
     * @param class-string $class
     */
    private function quelleSperren(string $class, int $id): bool
    {
        return null !== $this->entityManager->createQueryBuilder()
            ->select('q')
            ->from($class, 'q')
            ->where('q.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();
    }

    /**
     * @param list<string> $adressen
     *
     * @return array<class-string, list<int>> je Klasse aufsteigend, damit alle in derselben Reihenfolge sperren
     */
    private function nummernDerQuellen(array $adressen): array
    {
        $nummern = [];

        foreach (self::QUELLEN as $class) {
            $nummern[$class] = array_map(intval(...), $this->entityManager->createQueryBuilder()
                ->select('q.id')
                ->from($class, 'q')
                ->where('q.email IN (:adressen)')
                ->orderBy('q.id', 'ASC')
                ->setParameter('adressen', array_map(static fn (string $email): string => mb_strtolower(trim($email)), $adressen))
                ->getQuery()
                ->getSingleColumnResult());
        }

        return $nummern;
    }

    /**
     * @param list<string> $adressen
     *
     * @return array<int, string> Nummer => Adresse der vorhandenen Zeilen, nach Nummer aufsteigend
     */
    private function zeilenDerAdressen(array $adressen): array
    {
        $zeilen = [];

        foreach ($adressen as $email) {
            $contact = $this->contacts->findOneByEmail($email);

            if (null !== $contact) {
                $zeilen[(int) $contact->getId()] = $contact->getEmail();
            }
        }

        ksort($zeilen);

        return $zeilen;
    }

    /**
     * Welcher Zustand nach einem Adresswechsel gilt.
     *
     * ⚠ BF-157: Ein offener Sperr- oder Löschauftrag bleibt stehen. Vorher setzte der Wechsel
     * ohne Ansehen `pending`; eine gesperrte Zeile holte `findOpenForSync()` damals aber nur mit einem
     * dieser beiden Aufträge ab — die Sperre erreichte Brevo nie, und der Kontakt bekam weiter
     * Kampagnen an die alte Adresse. Brevo adressiert über `ext_id`; der Auftrag trifft also auch
     * nach dem Wechsel den richtigen Kontakt.
     *
     * BF-248: Eine gesperrte Zeile ohne Auftrag bekommt durch den Wechsel keinen. Als `pending` ginge ihre längst
     * übertragene Sperre noch einmal hinaus.
     */
    private function zustandNachAdresswechsel(MarketingContact $contact): MarketingSyncState
    {
        $zustand = $contact->getSyncState();

        return MarketingSyncState::REMOVAL_PENDING === $zustand || MarketingSyncState::BLACKLIST_PENDING === $zustand
            || (MarketingSyncState::SYNCED === $zustand && $contact->isBlocked())
            ? $zustand
            : MarketingSyncState::PENDING;
    }

    /**
     * Stellt den Auftrag, den Kontakt bei Brevo zu entfernen.
     *
     * ⚠ **Nur innerhalb von `withdraw()` rufen**, wenn dabei eine Quelle verschwindet (BF-251).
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
     * ⚠ **BF-249: Eine Einwilligung, die eine Sperre überholt hat, ist keine gültige.** Sie bleibt als Nachweis stehen,
     * wenn jemand den Kontakt in Brevo löscht (BF-84b). Zählte sie hier mit, blieb die Zeile nach dem Widerruf einer
     * jüngeren Einwilligung unverändert eingewilligt. Löschen allein genügt in dieser Lage nicht: Mit der Zeile ginge die
     * Sperre, und die überholte Einwilligung gälte wieder — das Profil zeigte „abonniert", der nächste Statuswechsel trüge
     * die Adresse ein. Deshalb:
     *
     * - Widerruf und Adresswechsel **sperren** (`BLACKLIST_PENDING`), der Nachweis bleibt.
     * - ⚠ **BF-252: Ebenso, wenn die überholte Einwilligung an einem unbestätigten Konto steht.** Fallen darf sie dort nicht,
     *   seine Anzeige verriete die Sperre einer womöglich fremden Adresse (BF-155). Ginge die Zeile, trüge ein Klick auf den
     *   Bestätigungslink die Adresse wieder ein (AK-12). Die Zeile geht spätestens mit dem Konto (`releaseUnverified()`).
     * - Eine Kontolöschung **löscht** (AK-14, Art. 17), ebenso, wenn schon ein Löschauftrag steht. Dann fällt die überholte
     *   Einwilligung mit, auch die eines nie bestätigten Eintrags — er zeigt sie niemandem.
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

        $ueberholt = [];

        foreach ($this->aktiveQuellen($email, $ausloesendeQuelle) as $quelle) {
            $einwilligung = $quelle->getMarketingConsentAt();

            if (null === $einwilligung || !$this->wouldStayBlocked($contact, $einwilligung)) {
                return $this->recordSource($quelle);
            }

            $ueberholt[] = $quelle;
        }

        // Alle Einwilligungen, deretwegen die Sperre stehen bleiben muss.
        $halten = array_map(static fn (WaitlistEntryInterface|User $quelle): ?\DateTimeImmutable => $quelle->getMarketingConsentAt(), [
            ...$ueberholt,
            ...$this->ueberholteUnbestaetigteKonten($contact, $ausloesendeQuelle),
        ]);

        if ([] !== $halten && !$ausloesendeQuelle instanceof User && MarketingSyncState::REMOVAL_PENDING !== $contact->getSyncState()) {
            // Die Zeile trägt wieder die überholte Einwilligung, damit gilt die Sperre von damals. ⚠ Sie behält ihren Zeitpunkt:
            // Eine neue („jetzt") überholte auch jüngere Einwilligungen, die nur noch nicht bestätigt sind (BF-252).
            if (!$contact->isBlocked()) {
                $contact->setConsentAt(max($halten));
            }

            // Die Zeile überlebt hier ihre Quelle, deren Angaben nicht: Für die Sperre genügt die Adresse. Eine neue
            // Einwilligung bringt eigene mit (`record()`).
            $contact
                ->setContactName(null)
                ->setOrganisationName(null)
                ->setFunnelStatus(null)
                ->setSyncState(MarketingSyncState::BLACKLIST_PENDING)
                ->setLastError(null)
                ->setAttempts(0);

            return $contact;
        }

        foreach ($ueberholt as $quelle) {
            $quelle->setMarketingConsentAt(null);
        }

        $this->ueberholteUnbestaetigteFallenLassen($contact);

        return $this->loeschauftrag($contact);
    }

    private function loeschauftrag(MarketingContact $contact): MarketingContact
    {
        return $contact
            ->setSyncState(MarketingSyncState::REMOVAL_PENDING)
            ->setLastError(null)
            ->setAttempts(0);
    }

    /**
     * Ein unbestätigtes Konto verlässt seine Adresse, durch Löschung oder Wechsel.
     *
     * Den Kontakt eines anderen fasst es nicht an (12/OF-08, BF-244). Eine gesperrte Zeile aber, unter deren Adresse sonst
     * niemand Bestätigtes steht, war nur noch seinetwegen da (BF-252, `scheduleRemoval()`): Ohne diesen Auftrag bliebe sie als
     * Adresse ohne Quelle für immer liegen.
     *
     * ⚠ Nur innerhalb von `withdraw()` rufen (BF-251).
     */
    public function releaseUnverified(string $email, User $konto): void
    {
        $contact = $this->finde($email);

        if (null === $contact || !$contact->isBlocked()) {
            return;
        }

        foreach ($this->sourcesFor($email) as $quelle) {
            if ($quelle !== $konto && $this->istBestaetigt($quelle)) {
                return;
            }
        }

        $this->ueberholteUnbestaetigteFallenLassen($contact);
        $this->loeschauftrag($contact);
    }

    /** @return list<User> */
    private function ueberholteUnbestaetigteKonten(MarketingContact $contact, ?object $ausser): array
    {
        return array_values(array_filter(
            $this->sourcesFor($contact->getEmail()),
            fn (WaitlistEntryInterface|User $quelle): bool => $quelle instanceof User && $quelle !== $ausser && !$quelle->isVerified()
                && null !== $quelle->getMarketingConsentAt() && $this->wouldStayBlocked($contact, $quelle->getMarketingConsentAt()),
        ));
    }

    /**
     * Quellen unter dieser Adresse, die eine Werbe-Einwilligung tragen und
     * bestätigt bzw. verifiziert sind. Ob eine Sperre die Einwilligung überholt
     * hat, prüft `scheduleRemoval()` (BF-249).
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

            if ($this->istBestaetigt($quelle)) {
                $aktive[] = $quelle;
            }
        }

        return $aktive;
    }

    /**
     * ⚠ BF-89: bei Wartelisten `hasSelfConfirmed()`, nicht `isConfirmed()` — sonst hielte ein bloß verwaltungsseitig
     * weitergesetzter Eintrag den Kontakt am Leben.
     */
    private function istBestaetigt(WaitlistEntryInterface|User $quelle): bool
    {
        return $quelle instanceof User ? $quelle->isVerified() : $quelle->hasSelfConfirmed();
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

        // BF-252: `contactDeleted` neben einem Löschauftrag ist das Echo unserer eigenen Löschung, eingetroffen, bevor der Lauf
        // die Zeile entfernt hat. Wie ohne Zeile (BF-84b) ist nichts zu sperren — eine Sperre „jetzt" überholte Einwilligungen,
        // die niemand zurückgenommen hat.
        if (!$einwilligungZurueckziehen && MarketingSyncState::REMOVAL_PENDING === $contact->getSyncState()) {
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
     * Ist diese Adresse gesperrt? Eine unbekannte ist es nicht.
     *
     * ⚠ Sagt etwas über den Inhaber der Adresse aus — nur für ein bestätigtes Konto fragen (BF-155).
     */
    public function isBlocked(string $email): bool
    {
        return $this->finde($email)?->isBlocked() ?? false;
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

        foreach (self::QUELLEN as $class) {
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
     * Das Konto, das in diesem Vorgang von der einen auf die andere Adresse wechselt — in der Datenbank
     * noch unter der alten, am Objekt schon unter der neuen.
     */
    private function umgezogenesKonto(string $von, string $nach): ?User
    {
        $konto = $this->entityManager->getRepository(User::class)->findOneBy(['email' => mb_strtolower(trim($von))]);

        return null !== $konto && mb_strtolower(trim($konto->getEmail())) === $nach ? $konto : null;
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
     * Ist der Kontakt bei Brevo womöglich noch gesperrt, sodass eine gültige Einwilligung die Sperre dort aufheben muss?
     * Zu fragen, BEVOR die neue Einwilligung an der Zeile steht.
     *
     * ⚠ BF-165: Nach einer übertragenen Aufhebung `false`. Wer hier großzügiger antwortet, schickt sie erneut und macht
     * eine Abmeldung über den Brevo-Link rückgängig, deren Meldung noch unterwegs ist. Für eine nicht gesperrte Zeile
     * dieselbe Bedingung wie in `MarketingPayloadMapper`.
     */
    private function aufhebungStehtAus(MarketingContact $contact): bool
    {
        if (null === $contact->getRevokedAt()) {
            return false;
        }

        $syncedAt = $contact->getSyncedAt();

        return $contact->isBlocked() || null === $syncedAt || $syncedAt < $contact->getConsentAt();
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
