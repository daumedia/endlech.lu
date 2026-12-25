<?php

namespace App\Waitlist;

use App\Marketing\ContactWriteResult;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Double-Opt-In für beide Wartelisten: Token erzeugen, Bestätigungsmail
 * verschicken, Token einlösen und das Team benachrichtigen.
 *
 * Die Reihenfolge ist überall dieselbe und bewusst so: Token setzen → flush →
 * absolute URL erzeugen → Mail. Erst dadurch ist der Eintrag beim Versand
 * garantiert gespeichert; scheitert der Transport, ist die Anmeldung trotzdem
 * nicht verloren.
 *
 * ⚠ **Zwei Fragen, die nicht dasselbe sind** (BF-119). „Ist das überhaupt eine
 * Adresse?" und „kam die Mail an?" standen bis zum 2026-09-11 beide **hinter**
 * dem `flush()`. Die erste gehört davor: Eine Adresse, die `Mime\Address` nach
 * RFC 2822 ablehnt, ist kein Transportproblem, sondern ein ungültiger Wert —
 * und ein ungültiger Wert darf keine Zeile hinterlassen. Gemessen: 0 → 1 Zeile
 * plus HTTP 500.
 *
 * Die zweite bleibt dahinter, unverändert. Wer die Reihenfolge insgesamt
 * umdreht, „repariert" BF-119 und nimmt dabei die Eigenschaft mit, für die sie
 * überhaupt gewählt wurde.
 */
final class WaitlistConfirmationService
{
    public const RESULT_CONFIRMED = 'confirmed';
    public const RESULT_ALREADY = 'already';
    public const RESULT_INVALID = 'invalid';

    /** Der Link war gültig, ist aber zu alt (BF-36). */
    public const RESULT_EXPIRED = 'expired';

    /** Die Anmeldung wurde zurückgezogen (BF-37). */
    public const RESULT_REVOKED = 'revoked';

    /** Gültigkeitsdauer eines Bestätigungslinks in Tagen. */
    public const TOKEN_LIFETIME_DAYS = 7;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MailerInterface $mailer,
        private readonly TranslatorInterface $translator,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire('%app.contact_email%')]
        private readonly string $contactEmail,
        private readonly MarketingContactRegistry $marketingContacts,
        private readonly FreshContactWriter $contactWriter,
    ) {
    }

    /**
     * Legt den Eintrag mit frischem Token an und verschickt die
     * Bestätigungsmail.
     *
     * @param string $confirmRoute   Route der Bestätigungsseite (Token als {token})
     * @param string $emailTemplate  Twig-Template der Bestätigungsmail
     * @param string $subjectKey     Übersetzungsschlüssel der Betreffzeile
     * @param array<string, mixed> $subjectParams
     *
     * @return bool ob die Nachricht **angenommen** wurde – der Eintrag ist auch
     *              bei `false` gespeichert
     *
     * ⚠ **„Angenommen" ist nicht „zugestellt" (BF-124).** Seit dem 2026-09-02
     * läuft `SendEmailMessage` über den `async`-Transport: `send()` legt die
     * Nachricht in `messenger_messages` und kehrt zurück, ohne je eine
     * `TransportExceptionInterface` zu werfen. Auf Produktion liefert diese
     * Methode deshalb **immer `true`**, und der `if (!$sent)`-Zweig der drei
     * Aufrufer ist unerreichbar — eine stille Regression, denn beim ersten
     * Prüflauf von B14 war der Versand noch synchron, und AK-04 galt zu Recht als
     * erfüllt. Nachgestellt mit gestopptem Mailpit: HTTP 302 ohne Warnung, Eintrag
     * entsteht, Nachricht in `messenger_messages`.
     *
     * ⚠ **Der Zweig bleibt trotzdem stehen**, denn er trägt zweierlei: im Test-Env
     * (dort ist der Versand `sync`) und in jeder Aufstellung ohne async-Routing.
     * Wer ihn entfernt, nimmt der Reparatur von BF-135 die Grundlage.
     *
     * ⚠ **Ob eine Mail tatsächlich hinausgeht, beantwortet auf Produktion nur der
     * Rückstau** — `messenger:stats` bzw. `app:messenger:watch`, das seit dem
     * 2026-09-05 täglich meldet. Den Nutzer kann niemand mehr warnen: Zum
     * Zeitpunkt der Antwort ist die Zustellung noch nicht passiert. Genau das
     * steht als Einschränkung bei AK-04 (B14) und AK-12 (B01) in den
     * Spezifikationen.
     */
    public function register(
        WaitlistEntryInterface $entry,
        string $confirmRoute,
        string $emailTemplate,
        string $subjectKey,
        array $subjectParams = [],
        ?string $revokeRoute = null,
    ): bool {
        // ⚠ BF-119: VOR dem flush. `new Address()` prüft gegen RFC 2822 und wirft
        // bei einer Adresse, die der HTML5-Default des `Email`-Constraints
        // durchgelassen hat. Stünde die Prüfung weiter unten — beim `->to()` —,
        // wäre der Eintrag da schon gespeichert und bliebe als Leiche zurück.
        // Das Ergebnis wird unten weiterverwendet, damit die Prüfung nicht
        // doppelt läuft und niemand sie für entbehrlich hält.
        $empfaenger = new Address($entry->getEmail());

        $token = $entry->generateConfirmationToken();

        $this->entityManager->persist($entry);
        $this->entityManager->flush();

        $confirmUrl = $this->urlGenerator->generate(
            $confirmRoute,
            ['token' => $token],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        // ⚠ BF-10: `->locale()` ist Pflicht, weil der Versand asynchron läuft. Der
        // Worker hat keine Anfrage und damit keine Sprache — er nimmt
        // `default_locale` (lb), und ein französischsprachiger Interessent bekäme
        // seine Bestätigung auf Luxemburgisch.
        //
        // ⚠ **Der Satz stand hier zwei Wochen lang falsch**: „Auf Production fällt
        // es heute nicht auf, weil dort synchron versendet wird (`sync://`); es
        // kippt in dem Moment, in dem ein Messenger-Worker dazukommt." Der Worker
        // läuft seit dem 2026-09-02, und damit ist diese Zeile nicht mehr Vorsorge,
        // sondern das Einzige, was die Sprache der Mail trägt (BF-124).
        //
        // Der Betreff wird ebenfalls in der Sprache des Eintrags übersetzt, nicht
        // in der der aktuellen Anfrage: Beides muss zusammenpassen.
        $locale = $entry->getLocale();

        $email = (new TemplatedEmail())
            ->to($empfaenger)
            ->subject($this->translator->trans($subjectKey, $subjectParams, null, $locale))
            ->locale($locale)
            ->htmlTemplate($emailTemplate)
            ->context([
                'entry' => $entry,
                'confirmUrl' => $confirmUrl,
                // BF-37: Jede Mail trägt den Rückweg. Eine Einwilligung, die sich
                // nur über einen Anruf zurücknehmen lässt, ist nach Art. 7 Abs. 3
                // keine „ebenso einfach" widerrufbare.
                'revokeUrl' => null === $revokeRoute ? null : $this->urlGenerator->generate(
                    $revokeRoute,
                    ['token' => $token, '_locale' => $locale],
                    UrlGeneratorInterface::ABSOLUTE_URL,
                ),
            ]);

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface) {
            return false;
        }

        return true;
    }

    /**
     * Löst den Token ein.
     *
     * Der Token bleibt danach absichtlich stehen – nur so lässt sich ein
     * zweiter Klick auf denselben Link ("bereits bestätigt") von einem
     * unbekannten Token ("Link ungültig") unterscheiden.
     *
     * @return self::RESULT_* Zustand für die Bestätigungsseite
     */
    /**
     * ⚠ BF-36: Der Token hatte kein Ablaufdatum — anders als
     * `User::generateVerificationToken()`, der nach 24 Stunden verfällt. Ein Link
     * aus einer Mail, die vor einem Jahr verschickt wurde, bestätigte weiterhin
     * eine Einwilligung, die inzwischen niemand mehr im Kopf hat.
     *
     * Gemessen wird an `createdAt` statt an einer neuen Spalte: Der Zeitpunkt steht
     * bereits in beiden Entities, und eine Migration für eine Frist, die aus ihm
     * folgt, wäre eine Spalte mehr ohne eigene Aussage.
     *
     * Sieben Tage, nicht 24 Stunden: Eine Wartelisten-Anmeldung ist kein
     * Anmeldevorgang: Wer sie an einem Freitagabend abschickt, liest die Mail
     * vielleicht erst am Montag.
     *
     * ⚠ BF-253: Geschrieben wird auf dem neuesten Stand und unter Sperre. Vorher überschrieb der Klick einen Status, den die
     * Verwaltung im selben Augenblick gesetzt hatte, und neben einem Widerruf blieb eine eintragbare Zeile ohne Quelle.
     * `RESULT_CONFIRMED` bekommt von mehreren gleichzeitigen Klicks genau einer — daran hängt die Folgemail.
     *
     * @throws ServiceUnavailableHttpException wenn kein Platz zu bekommen war. Dann ist nichts geändert, der Link gilt weiter
     */
    public function confirm(?WaitlistEntryInterface $entry): string
    {
        if (!$entry) {
            return self::RESULT_INVALID;
        }

        $ergebnis = $this->nichtsZuBestaetigen($entry);

        if (null !== $ergebnis) {
            return $ergebnis;
        }

        $geschrieben = $this->contactWriter->write($entry, function () use ($entry, &$ergebnis): void {
            // Ein zweiter Klick kann eben schneller gewesen sein.
            $ergebnis = $this->nichtsZuBestaetigen($entry);

            if (null !== $ergebnis) {
                return;
            }

            $entry->confirm();

            // Feature 04 / AK-05: Erst jetzt ist belegt, dass die Adresse dem
            // Anmelder gehört – vorher geht sie nicht nach Brevo. Die Registry
            // schreibt nur ins Auftragsbuch und ruft keinen fremden Dienst; der
            // Versand hinge sonst an dessen Erreichbarkeit (AK-17).
            $this->marketingContacts->recordWaitlistEntry($entry);
            $ergebnis = self::RESULT_CONFIRMED;
        });

        return match ($geschrieben) {
            ContactWriteResult::Written => $ergebnis,
            // Eben widerrufen: dieselbe Antwort wie bei jedem späteren Klick.
            ContactWriteResult::SourceGone => self::RESULT_INVALID,
            ContactWriteResult::Busy => throw new ServiceUnavailableHttpException(5),
        };
    }

    /** @return self::RESULT_ALREADY|self::RESULT_EXPIRED|null `null`, wenn die Bestätigung noch aussteht */
    private function nichtsZuBestaetigen(WaitlistEntryInterface $entry): ?string
    {
        // ⚠ BF-89, die Kehrseite: **`hasSelfConfirmed()`, nicht `isConfirmed()`.**
        //
        // Hat ein Admin den Eintrag zwischenzeitlich weitergesetzt, steht
        // `confirmedAt` bereits — der echte Bestätigungslink lief dann in
        // „bereits bestätigt" und trug **nichts** ein. Wer tatsächlich
        // bestätigte, kam damit nie nach Brevo, obwohl er alles richtig gemacht
        // hatte. Maßgeblich ist deshalb, ob **er selbst** bestätigt hat.
        if ($entry->hasSelfConfirmed()) {
            return self::RESULT_ALREADY;
        }

        return $this->isExpired($entry) ? self::RESULT_EXPIRED : null;
    }

    /**
     * Interne Meldung ans Team – bewusst fest auf Deutsch, unabhängig davon, in
     * welcher Sprache der Interessent bestätigt hat. Ein Zustellproblem hier
     * darf die Bestätigung des Nutzers nicht kaputt machen, deshalb wird die
     * Transport-Exception geschluckt.
     *
     * @param array<string, mixed> $subjectParams
     * @param array<string, mixed> $context
     */
    /**
     * Zieht eine Anmeldung zurück (Art. 7 Abs. 3 DSGVO, BF-37).
     *
     * ⚠ Der Eintrag wird **gelöscht**, nicht auf einen Status gesetzt. Ein
     * Widerruf, nach dem der Datensatz mit Namen, Adresse und
     * Einwilligungszeitpunkt weiterhin in der Datenbank steht, ist keiner.
     *
     * Kein Bestätigungsschritt: Der Link steht in einer Mail, die nur im Postfach
     * des Betroffenen liegt — mehr Nachweis gibt es nicht, und eine Zwischenseite
     * mit „wirklich?" ist bei einem Widerruf eine Hürde auf der falschen Seite.
     */
    public function revoke(?WaitlistEntryInterface $entry): string
    {
        if (!$entry) {
            return self::RESULT_INVALID;
        }

        // Feature 04 / AK-13: Der Löschauftrag muss stehen, BEVOR der Eintrag
        // verschwindet. Danach gäbe es niemanden mehr, der ihn stellen könnte,
        // und die Adresse bliebe für immer in Brevo – ein Widerruf, der bei
        // einem Dritten wirkungslos bleibt, ist keiner. Das Auftragsbuch hat
        // deshalb keinen Fremdschlüssel auf diesen Eintrag.
        // ⚠ BF-84: Der Eintrag geht als auslösende Quelle mit. Steht dieselbe
        // Adresse noch an einer anderen Quelle mit gültiger Einwilligung – etwa
        // an einem Nutzerkonto –, wird der Kontakt **nicht** gelöscht, sondern
        // auf jene Quelle umgeschrieben. Vorher nahm dieser Widerruf die
        // fremde, nie zurückgenommene Einwilligung mit.
        // ⚠ BF-251: beides in `withdraw()`, sonst legt die Verwaltung die Zeile an,
        // nachdem hier keine gefunden wurde. Ist der Eintrag inzwischen weg — ein
        // zweiter Klick zur selben Zeit —, ist erreicht, was verlangt war.
        $this->marketingContacts->withdraw($entry, function () use ($entry): void {
            $this->marketingContacts->scheduleRemoval($entry->getEmail(), $entry);
            $this->entityManager->remove($entry);
        });

        return self::RESULT_REVOKED;
    }

    /**
     * Ein Bestätigungslink verfällt nach dieser Frist.
     */
    public function isExpired(WaitlistEntryInterface $entry): bool
    {
        return $entry->getCreatedAt() < new \DateTimeImmutable('-'.self::TOKEN_LIFETIME_DAYS.' days');
    }

    public function notifyTeam(
        WaitlistEntryInterface $entry,
        string $emailTemplate,
        string $subjectKey,
        array $subjectParams = [],
        array $context = [],
    ): void {
        $email = (new TemplatedEmail())
            ->to($this->contactEmail)
            ->replyTo($entry->getEmail())
            ->subject($this->translator->trans($subjectKey, $subjectParams, null, 'de'))
            ->htmlTemplate($emailTemplate)
            ->context(array_merge(['entry' => $entry], $context));

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface) {
            // Der Eintrag ist bereits bestätigt und gespeichert.
        }
    }

    /**
     * Die **zweite** Mail an den Interessenten – die nach der eingelösten
     * Bestätigung (Feature 08 / AK-21).
     *
     * Sie steht hier und nicht im Controller, obwohl sie heute nur einen
     * Aufrufer hat: Sprache, Abmeldelink und Ausnahmebehandlung sind in diesem
     * Dienst bereits entschieden. Eine zweite Fassung im Controller liefe von
     * dieser irgendwann auseinander – und zwar lautlos, weil beide Wege
     * weiterhin eine Mail verschicken.
     *
     * Anders als `notifyTeam()` geht sie an den Anmelder und deshalb in
     * **seiner** Sprache; anders als `register()` erzeugt sie keinen Token und
     * fasst den Eintrag nicht an.
     *
     * ⚠ BF-10: `->locale()` und der Betreff in derselben Sprache. Ein
     * Messenger-Worker hat keine Anfrage und damit keine Sprache – er nähme
     * `default_locale` (lb), und ein französischsprachiger Interessent bekäme
     * seinen Beta-Zugang auf Luxemburgisch. Ausführlich begründet in
     * `register()`.
     *
     * ⚠ **Der Abmeldelink gehört auch in diese Mail** (BF-37, AK-30). Jede
     * Mail trägt den Rückweg, nicht nur die erste: Ein Widerruf, der das
     * Wiederfinden einer älteren Mail voraussetzt, ist nach Art. 7 Abs. 3
     * DSGVO nicht „ebenso einfach" wie die Einwilligung.
     *
     * ⚠ **`betaLinkSentAt` setzt der Aufrufer.** Das Interface kennt das Feld
     * nicht, und es aufzunehmen zwänge B14 und B15 zu einem Feld, das sie
     * nicht haben. Der Rückgabewert ist die Grundlage dafür.
     *
     * ⚠ „Versendet" heißt bei asynchronem Transport **„in die Warteschlange
     * gelegt"**, nicht „zugestellt". Mehr ist an dieser Stelle nicht
     * feststellbar; wer den tatsächlichen Ausgang sucht, findet ihn im Worker
     * bzw. in `messenger:failed:show`.
     *
     * Die Transport-Ausnahme wird geschluckt wie in `notifyTeam()`: Der
     * Eintrag ist zu diesem Zeitpunkt bereits bestätigt und gespeichert. Eine
     * gescheiterte Mail darf die Bestätigung nicht nachträglich kaputt machen –
     * der Nutzer hat alles richtig gemacht.
     *
     * Kein `$subjectParams` wie bei `register()`/`notifyTeam()`: Diese Betreffe
     * tragen keine Platzhalter. Der Unterschied zwischen „Beta läuft" und
     * „noch nichts gebaut" steckt im **Schlüssel**, den der Aufrufer aus
     * `AppPlatform::hasBeta()` ableitet – nicht in einem Platzhalter darin.
     *
     * @param string               $emailTemplate Twig-Template der Mail
     * @param string               $subjectKey    Übersetzungsschlüssel der Betreffzeile
     * @param string|null          $revokeRoute   Route des Abmeldewegs (Token als {token})
     * @param array<string, mixed> $context       zusätzliche Template-Werte, etwa der
     *                                            TestFlight-Link aus `app.testflight_url`
     *
     * @return bool false, wenn der Versand scheiterte – die Bestätigung bleibt
     *              davon unberührt
     */
    public function notifyRequester(
        WaitlistEntryInterface $entry,
        string $emailTemplate,
        string $subjectKey,
        ?string $revokeRoute = null,
        array $context = [],
    ): bool {
        $locale = $entry->getLocale();
        $token = $entry->getConfirmationToken();

        // ⚠ Ohne Token kein Abmeldelink. `generate()` erzeugte sonst eine
        // Adresse mit leerem Platzhalter, die zwangsläufig auf „Link ungültig"
        // läuft – ein Rückweg, der nirgends hinführt, ist schlimmer als
        // sichtbar keiner. Genau dafür bleibt der Token nach der Bestätigung
        // stehen.
        $revokeUrl = null === $revokeRoute || null === $token ? null : $this->urlGenerator->generate(
            $revokeRoute,
            ['token' => $token, '_locale' => $locale],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        $email = (new TemplatedEmail())
            ->to($entry->getEmail())
            ->subject($this->translator->trans($subjectKey, [], null, $locale))
            ->locale($locale)
            ->htmlTemplate($emailTemplate)
            // ⚠ Die festen Schlüssel stehen **hinter** `$context`, anders als in
            // `notifyTeam()`: Ein Aufrufer darf den Abmeldelink nicht aus
            // Versehen überschreiben – AK-30 hinge sonst an der Sorgfalt jedes
            // künftigen Aufrufs statt an dieser Zeile.
            ->context(array_merge($context, [
                'entry' => $entry,
                'revokeUrl' => $revokeUrl,
            ]));

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface) {
            return false;
        }

        return true;
    }
}
