<?php

namespace App\Press;

/**
 * Ein Bericht über Endlech.lu in einem fremden Medium.
 *
 * Anders als `PressRelease` (unsere eigenen Meldungen) stammt der Inhalt nicht
 * von uns. Deshalb steht hier nichts im Übersetzungskatalog: Medium, Titel und
 * Name der Autorin oder des Autors sind fremde Wortlaute und werden **so
 * wiedergegeben, wie sie erschienen sind** — ein übersetzter Titel wäre ein
 * Titel, den es nie gab, und eine Redaktion fände den Beitrag unter ihm nicht.
 *
 * ⚠ **`language` ist Pflicht und kein Schmuck.** Der Titel steht auf einer Seite
 * in einer anderen Sprache; ohne `lang` am Element läse ein Screenreader einen
 * englischen Titel mit luxemburgischer Aussprache vor (WCAG 3.1.2). Dieselbe
 * Angabe trägt `hreflang` am Link und den Sprachhinweis, wenn die Seite in einer
 * anderen Sprache steht.
 *
 * Bewusst **kein Bild und kein Auszug**: Ein Vorschaubild käme vom Server des
 * Mediums (AK-38) oder wäre eine Kopie ohne Nutzungsrecht; ein Auszug ist eine
 * redaktionelle Auswahl aus fremdem Text, die jemand verantworten muss.
 */
final readonly class PressCoverage
{
    /**
     * @param string  $outlet   Name des Mediums, wie es sich selbst schreibt
     * @param string  $headline Titel des Beitrags im Wortlaut
     * @param string  $language Sprache des Beitrags, ISO 639-1 (`en`, `fr`, `lb` …)
     * @param string  $url      Adresse des Beitrags, `https://`
     * @param ?string $author   Autorin oder Autor, wenn der Beitrag sie nennt
     */
    public function __construct(
        public \DateTimeImmutable $date,
        public string $outlet,
        public string $headline,
        public string $language,
        public string $url,
        public ?string $author = null,
    ) {
    }
}
