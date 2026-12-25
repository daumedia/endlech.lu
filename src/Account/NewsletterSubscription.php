<?php

declare(strict_types=1);

namespace App\Account;

use App\Entity\User;
use App\Marketing\ContactWriteResult;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * Newsletter abonnieren und abbestellen aus einem Konto (Feature 12).
 *
 * Profilschalter und Newsletter-Schritt der Einführung rufen beide diesen Dienst — zwei Wege,
 * ein Verhalten (AK-35 = AK-33). Beide Methoden sagen, **ob sich etwas geändert hat**: Nur
 * dann verbraucht der Aufrufer ein Stück des gemeinsamen Kontingents `newsletter_toggle`
 * (AK-60, BF-11). Wer „abonnieren" schickt, obwohl schon abonniert, hat nichts getan.
 *
 * ⚠ **Abonnieren allein bringt niemanden nach Brevo.** Das Auftragsbuch nimmt nur bestätigte
 * Adressen (04/AK-05); bei einem unbestätigten Konto wartet die Einwilligung, bis der
 * Bestätigungslink sie mitnimmt (AK-38). Genau davor warnte `04/OF-02`: Ein Schalter, der nur
 * das Feld setzt, wäre eine folgenlose Zusage.
 */
final readonly class NewsletterSubscription
{
    public function __construct(
        private MarketingContactRegistry $marketingContacts,
        private FreshContactWriter $contactWriter,
    ) {
    }

    /**
     * Gilt dieses Konto als abonniert? **Die eine Stelle für diese Frage** — Profil, Einführung und beide Schalter.
     *
     * ⚠ BF-246: Die Einwilligung am Konto allein genügt nicht. Löscht jemand den Kontakt direkt in Brevo, sperrt der
     * Webhook die Adresse, die Einwilligung bleibt aber als Nachweis stehen (BF-84b). Zugestellt wird dann nichts, also
     * heißt es „nicht abonniert" (Betreiber, 2026-12-24).
     *
     * ⚠ BF-155: Bei einem unbestätigten Konto zählt nur die eigene Einwilligung. Die Adresse kann jemand anderem gehören;
     * ihre Sperre auszuwerten verriete, dass er sich abgemeldet hat.
     */
    public function isSubscribed(User $user): bool
    {
        if (!$user->hasMarketingConsent()) {
            return false;
        }

        return !$user->isVerified() || !$this->marketingContacts->isBlocked($user->getEmail());
    }

    /**
     * ⚠ Unter Sperre (Rest von BF-251): Löscht eine zweite Sitzung gerade das Konto, entstand hier sonst eine Zeile, die
     * niemand mehr zurücknimmt. Das löst auch BF-172: Abonniert dasselbe Konto in zwei Tabs, sieht der zweite das Abo.
     *
     * @param string $locale Sprache der Anfrage — sie wird die Sprache der Willkommens-Mail (AK-40)
     *
     * @throws ServiceUnavailableHttpException wenn kein Platz zu bekommen war. Dann ist nichts geändert
     */
    public function subscribe(User $user, string $locale): bool
    {
        if ($this->isSubscribed($user)) {
            return false;
        }

        $geaendert = false;
        $ergebnis = $this->contactWriter->write($user, function () use ($user, $locale, &$geaendert): void {
            if ($this->isSubscribed($user)) {
                return;
            }

            // Steht noch eine Einwilligung, die eine Sperre überholt hat, tritt die neue an ihre Stelle (BF-246).
            $user->setMarketingConsentAt(
                $this->marketingContacts->consentMomentFor($user->getEmail(), new \DateTimeImmutable()),
            );
            $this->marketingContacts->recordUser($user, $locale);
            $geaendert = true;
        });

        if (ContactWriteResult::Busy === $ergebnis) {
            throw new ServiceUnavailableHttpException(5);
        }

        return $geaendert;
    }

    public function unsubscribe(User $user): bool
    {
        // ⚠ Hier zählt die Einwilligung, nicht `isSubscribed()`: Solange eine steht, nimmt Abbestellen sie zurück — auch
        // aus einem Tab, der noch „abonniert" zeigt, während die Adresse inzwischen gesperrt ist (BF-246).
        if (!$user->hasMarketingConsent()) {
            return false;
        }

        $geaendert = false;
        // ⚠ BF-251: unter Sperre. Das Konto ist danach frisch gelesen — hat ein zweiter Tab eben abbestellt, ist nichts zu tun.
        $this->marketingContacts->withdraw($user, function () use ($user, &$geaendert): void {
            if ($user->hasMarketingConsent()) {
                $this->marketingContacts->revokeForAccount($user);
                $geaendert = true;
            }
        });

        return $geaendert;
    }
}
