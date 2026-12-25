<?php

declare(strict_types=1);

namespace App\Tests\Integration\Marketing;

use App\Account\NewsletterSubscription;
use App\Entity\AppWaitlistEntry;
use App\Entity\MarketingContact;
use App\Entity\User;
use App\Enum\AppPlatform;
use App\Enum\MarketingOrigin;
use App\Enum\MarketingSyncState;
use App\Enum\WaitlistStatus;
use App\Marketing\BrevoContactClient;
use App\Marketing\FreshContactWriter;
use App\Marketing\MarketingContactRegistry;
use App\Marketing\MarketingPayloadMapper;
use App\Marketing\MarketingSyncService;
use App\Repository\MarketingContactRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Repository\RepositoryFactory;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * BF-185, Muster „Der Rückweg einer Abmeldung nach Brevo wird Fall für Fall geflickt" — die Invariante des
 * Auftragsbuchs, geprüft über Ereignisfolgen statt über einzelne Fälle.
 *
 * Nach JEDEM Ereignis muss für jede Zeile gelten:
 *
 * 1. **lokal gesperrt ⇒ bei Brevo gesperrt (oder dort nicht vorhanden), oder ein Lösch-/Sperrauftrag ist offen** und
 *    wird vom nächsten Lauf wirklich abgeholt (`findOpenForSync()`, nicht nur der Zustand);
 * 2. **lokal eingewilligt und bei Brevo gesperrt ⇒ die Aufhebung steht aus**: Die Zeile ist offen, und der Rumpf, den der
 *    Mapper für sie baut, trägt `emailBlacklisted: false`;
 * 3. **unter der Adresse einer Zeile steht keine Quelle mehr ⇒ ein Löschauftrag ist offen** (BF-169);
 * 4. **die Zeile der Kontoadresse ist gesperrt ⇒ das Konto gilt nicht als abonniert** (AK-69, BF-246) — das Profil sagt,
 *    was gilt. Eine Einwilligung darf dort nur stehen bleiben, wenn der Kontakt in Brevo gelöscht wurde (BF-84b);
 * 5. **lokal eingewilligt und bei Brevo steht ein anderer Status ⇒ ein Auftrag ist offen** (BF-243). Der Status steht
 *    stellvertretend für alle Nutzdaten; Feld für Feld prüft sie `Bf243NutzdatenwechselTest`;
 * 6. **ein Adresswechsel abonniert niemanden**: Wer vorher nicht als abonniert galt, gilt es danach auch nicht (BF-246);
 * 7. **lokal eingewilligt ⇒ eine Quelle unter der Adresse trägt eine Einwilligung, die jünger ist als die Sperre**, oder ein
 *    Löschauftrag ist offen (BF-249) — sonst geht Werbung an jemanden, der widerrufen hat;
 * 8. **jede Adresse, die bei Brevo offen steht, hat eine eigene Zeile, und jede Einwilligung auch — eine, die nicht gerade
 *    gelöscht wird** (BF-254, BF-252): Zu
 *    einem offenen Kontakt gibt es die Zeile, unter der bei Brevo stehenden Adresse oder mit offenem Auftrag, und wer
 *    eingewilligt hat, findet beim Widerruf eine. Ob die Einwilligung gilt, sagt dann (7).
 *
 * Statt Folgen fester Länge werden die erreichbaren Zustände abgesucht: Von jedem noch nicht gesehenen Zustand aus läuft
 * jedes Ereignis einmal. Das deckt beliebig lange Folgen ab, solange zwei Zustände mit gleichem Fingerabdruck sich gleich
 * verhalten — der Fingerabdruck führt deshalb alles, woran der Code entscheidet, Zeitpunkte als Reihenfolge.
 *
 * ⚠ Die vollständige Suche dauert einige Minuten (je Ausgangslage parallel: rund drei). Im gewöhnlichen Lauf endet sie nach
 * `TIEFE` Ereignissen; die längeren Folgen, die schon einmal einen Fehler gezeigt haben, stehen einzeln in `folgen()`.
 * **Wer `MarketingContactRegistry`, `MarketingSyncService`, den Mapper oder `findOpenForSync()` ändert, lässt sie ganz
 * laufen:** `INVARIANTE_VOLL=1 php bin/phpunit tests/Integration/Marketing/AuftragsbuchInvarianteTest.php` — und trägt
 * eine neu gefundene Folge in `folgen()` ein.
 *
 * Eine gleichzeitige zweite Anfrage läuft innerhalb des Aufrufs an Brevo, mit eigenem EntityManager und dem ECHTEN Code
 * (`NewsletterSubscription`, `MarketingContactRegistry`) — nicht als nachgebildetes SQL.
 *
 * Ausgenommen, weil nicht aus der Zeile zu beheben: (2) gilt nicht, solange Brevo eine Abmeldung noch nicht gemeldet hat
 * oder deren Meldung an eine inzwischen gewechselte Adresse ging (dann weiß die Anwendung nichts davon).
 */
final class AuftragsbuchInvarianteTest extends KernelTestCase
{
    private const string ALT = 'inv-alt@qa.lu';
    private const string NEU = 'inv-neu@qa.lu';

    private const int TIEFE = 3;

    /** Was gleichzeitig zu einem Lauf geschehen kann. */
    private const array NEBENHER = ['abo', 'ab', 'link', 'meldung', 'wechsel', 'status'];

    private Connection $db;
    private EntityManagerInterface $haupt;

    /** Nachgebautes Brevo: ext_id => gesperrt? */
    private array $brevo = [];

    /** @var array<int, string> der bei Brevo stehende FUNNEL_STATUS: ext_id => Wert */
    private array $brevoStatus = [];

    /** @var array<int, string> die bei Brevo stehende Adresse: ext_id => Adresse */
    private array $brevoAdresse = [];

    /** Steht (oder stand) unter der alten Adresse ein Wartelisten-Eintrag? Dann gehört er zum Zustand (BF-254). */
    private bool $mitAltemEintrag = false;

    /** @var list<string> Adressen, deren Abmeldung Brevo noch nicht gemeldet hat */
    private array $ausstehend = [];

    /** @var array<int, true> Kontakte, deren Sperre die Anwendung nicht kennen kann */
    private array $unbekannt = [];

    /** Hat jemand den Kontakt in Brevo gelöscht? Nur dann überlebt eine Einwilligung ihre Sperre (BF-84b). */
    private bool $karteGeloescht = false;

    protected function setUp(): void
    {
        // Ohne Debug: Sonst sammeln Profiler und Protokoll jede der vielen Tausend Abfragen im Speicher.
        self::bootKernel(['debug' => false]);
        $this->haupt = static::getContainer()->get(EntityManagerInterface::class);
        $this->db = $this->haupt->getConnection();
    }

    /** @return iterable<string, array{string}> */
    public static function ausgangslagen(): iterable
    {
        yield 'neue Adresse unbekannt' => ['frei'];
        yield 'neue Adresse steht auf der App-Warteliste' => ['warteliste'];
        yield 'neue Adresse hat sich über Brevo abgemeldet' => ['abgemeldet'];
        yield 'Konto abonniert, neue Adresse danach abgemeldet' => ['danach-abgemeldet'];
    }

    #[DataProvider('ausgangslagen')]
    public function testInvarianteHaeltUeberAlleEreignisfolgen(string $lage): void
    {
        $this->absuchen($lage);
    }

    /**
     * BF-254: Die ALTE Adresse steht selbst auf der Warteliste. Bewusst keine fünfte Ausgangslage, sondern eine eigene Suche:
     * Nur hier gehört dieser Eintrag zum Zustand, und nur hier widerruft er und wird der Kontakt in Brevo gelöscht.
     */
    public function testInvarianteHaeltMitEintragUnterDerAltenAdresse(): void
    {
        $this->absuchen('alte-warteliste');
    }

    private function absuchen(string $lage): void
    {
        $this->aufbauen($lage);
        $this->db->executeStatement('SAVEPOINT invariante_basis');

        $gesehen = [$this->fingerabdruck() => true];
        $offen = [[$this->sichern(), []]];
        $schritte = 0;
        $verstoesse = [];

        $tiefe = '1' === getenv('INVARIANTE_VOLL') ? \PHP_INT_MAX : self::TIEFE;

        while (null !== ($knoten = array_shift($offen))) {
            [$stand, $weg] = $knoten;

            if (\count($weg) >= $tiefe) {
                break;
            }

            foreach ($this->ereignisse() as $ereignis) {
                $this->herstellen($stand);

                if (!$this->ausfuehren($ereignis)) {
                    continue;
                }

                $this->statusVergroebern();
                ++$schritte;
                $folge = [...$weg, $ereignis];

                // Ein schon gesehener Stand ist schon geprüft.
                $abdruck = $this->fingerabdruck();
                if (isset($gesehen[$abdruck])) {
                    continue;
                }
                $gesehen[$abdruck] = true;

                $verstoss = $this->verstoesse()[0] ?? null;
                if (null !== $verstoss) {
                    // Der kürzeste Weg genügt, und aus einem kaputten Zustand wird nicht weitergesucht.
                    $verstoesse[$verstoss] ??= implode(' → ', $folge);

                    continue;
                }

                $offen[] = [$this->sichern(), $folge];
            }
        }

        self::assertSame([], $verstoesse, \sprintf('%d Zustände, %d Übergänge geprüft.', \count($gesehen), $schritte));
        // Wächst der Zustandsraum nicht, sind die Ereignisse ins Leere gelaufen.
        self::assertGreaterThan(20, \count($gesehen));
    }

    /**
     * Folgen, die einmal gegen die Invariante verstießen — jede mit dem Befund, den sie zeigte.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function folgen(): iterable
    {
        yield 'BF-185: Lauf scheitert, während abbestellt wird' => ['frei', 'abo → lauf → zeit → wechsel → lauf-504|ab'];
        yield 'BF-185: Antwort verloren, während abbestellt wird' => ['frei', 'abo → lauf-antwort-verloren|ab'];
        yield 'BF-185: Meldung in derselben Sekunde wie die Wieder-Einwilligung' => ['frei', 'abo → ab → abo → lauf|link'];
        yield 'BF-185: verspätete Meldung nach übertragener Aufhebung' => ['frei', 'abo → lauf|ab → abo → link-spaet → lauf → zeit → meldung'];
        yield 'BF-185: verspätete Meldung, Antwort auf die Aufhebung verloren' => ['frei', 'abo → lauf|ab → abo → link-spaet → lauf-antwort-verloren → zeit → meldung'];
        yield 'BF-185: verspätete Meldung nach erneutem Ab und An' => ['frei', 'abo → lauf|ab → abo → link-spaet → lauf|ab → abo → zeit → meldung'];
        yield 'BF-178: wieder abonniert, während die Sperre hinausgeht' => ['frei', 'abo → lauf → zeit → ab → lauf|abo'];
        yield 'BF-169: Wechsel auf eine Adresse von der Warteliste' => ['warteliste', 'abo → lauf → zeit → wechsel'];
        yield 'BF-169: derselbe Wechsel während eines Laufs' => ['warteliste', 'abo → lauf|wechsel'];
        yield 'BF-169: Wechsel auf eine abgemeldete Adresse, Meldung verspätet' => ['abgemeldet', 'abo → wechsel → lauf-antwort-verloren → link-spaet → lauf → zeit → meldung'];
        yield 'AK-69: Wechsel auf eine abgemeldete Adresse, danach neu abonniert' => ['danach-abgemeldet', 'wechsel → abo → lauf'];
        yield 'BF-243: Statuswechsel während der Übertragung' => ['frei', 'abo → lauf|status'];
        yield 'BF-245: Sperre der neuen Adresse geht erst nach der Einwilligung hinaus' => ['sperre-offen', 'abo → lauf → wechsel → lauf → status'];
        yield 'BF-245: derselbe Wechsel, während die Sperre hinausgeht' => ['sperre-offen', 'abo → lauf|wechsel → lauf'];
        // „karte-geloescht" steht nur hier: Als allgemeines Ereignis lief die volle Suche am 2026-12-24 ohne Verstoß durch,
        // brauchte aber gut acht Minuten statt drei.
        yield 'BF-246: Kontakt in Brevo gelöscht, danach neu abonniert' => ['frei', 'abo → lauf → karte-geloescht → lauf → abo → lauf'];
        yield 'BF-246: dasselbe nach einer früheren Sperre' => ['frei', 'abo → lauf → ab → lauf → zeit → abo → lauf → karte-geloescht → lauf → zeit → abo → lauf'];
        yield 'BF-246: danach abbestellt und wieder abonniert' => ['frei', 'abo → lauf → karte-geloescht → ab → lauf → abo → lauf'];
        yield 'BF-246: Kontakt gelöscht, während der Lauf ihn überträgt' => ['frei', 'abo → lauf|karte-geloescht → lauf → zeit → abo → lauf'];
        yield 'BF-246: neu abonniert, während der Sperrauftrag hinausgeht' => ['frei', 'abo → lauf → ab → abo → lauf → karte-geloescht → lauf → abo → lauf|ab → lauf → abo'];
        yield 'BF-246: danach Wechsel auf eine unbekannte Adresse' => ['frei', 'abo → lauf → zeit → karte-geloescht → wechsel → lauf → abo → lauf'];
        yield 'BF-246: danach Wechsel auf eine Adresse von der Warteliste' => ['warteliste', 'abo → lauf → zeit → karte-geloescht → wechsel → lauf → abo → lauf'];
        yield 'BF-246: danach Wechsel auf eine zuvor abgemeldete Adresse' => ['abgemeldet', 'abo → lauf → karte-geloescht → wechsel → lauf → abo → lauf'];
        yield 'BF-246: Kontakt erst nach dem Wechsel gelöscht' => ['warteliste', 'abo → lauf → wechsel → lauf → karte-geloescht → lauf → abo → lauf'];
        // „eintragen" und „widerruf" stehen aus demselben Grund nur hier.
        yield 'BF-249: Kontakt gelöscht, auf der Warteliste neu eingewilligt und widerrufen' => ['frei', 'abo → lauf → karte-geloescht → zeit → eintragen → lauf → zeit → widerruf → lauf → abo → lauf'];
        yield 'BF-249: danach Wechsel auf eine unbekannte Adresse' => ['frei', 'abo → lauf → karte-geloescht → zeit → eintragen → lauf → widerruf → lauf → wechsel → lauf → abo → lauf'];
        yield 'BF-249: widerrufen, während der Lauf überträgt' => ['frei', 'abo → lauf → karte-geloescht → zeit → eintragen → lauf|widerruf → lauf → zeit → abo → lauf'];
        yield 'BF-249: widerrufen, Antwort auf die Aufhebung verloren' => ['frei', 'abo → lauf → karte-geloescht → zeit → eintragen → lauf-antwort-verloren|widerruf → lauf'];
        yield 'BF-249: neu abonniert, während der Sperrauftrag hinausgeht' => ['frei', 'abo → lauf → karte-geloescht → zeit → eintragen → lauf → widerruf → lauf|abo → lauf'];
        yield 'BF-249: widerrufen ohne neue Einwilligung' => ['frei', 'abo → zeit → eintragen → lauf → karte-geloescht → widerruf → lauf → abo → lauf'];
        yield 'BF-248: abbestellt, während die Verwaltung einen Statuswechsel speichert' => ['frei', 'abo → lauf → status|ab → lauf → abo → lauf'];
        yield 'BF-248: dasselbe über den Abmeldelink' => ['frei', 'abo → lauf → status|link → lauf → zeit → abo → lauf'];
        yield 'BF-248: Abmeldelink nach einer übertragenen Aufhebung' => ['frei', 'abo → lauf → ab → lauf → zeit → abo → lauf → status|link → lauf'];
        yield 'BF-248: danach scheitert der Lauf bis zur Versuchsgrenze' => ['frei', 'abo → lauf → status|ab → lauf-504-fuenfmal → lauf-antwort-verloren → lauf'];
        yield 'BF-248: gescheiterte Zeile, deren Aufruf ankam' => ['frei', 'abo → lauf-antwort-verloren → status|ab → lauf'];
        yield 'BF-248: neu abonniert, während die nachgeholte Sperre hinausgeht' => ['frei', 'abo → lauf → status|ab → lauf|abo → lauf'];
        yield 'BF-248: danach Adresswechsel' => ['frei', 'abo → lauf → status|ab → wechsel → lauf → abo → lauf'];
        yield 'BF-248: danach Wechsel auf eine Adresse von der Warteliste' => ['warteliste', 'abo → lauf → status|ab → wechsel → lauf → abo → lauf'];
        yield 'BF-250: widerrufen, während die Verwaltung einen Statuswechsel speichert' => ['frei', 'eintragen → lauf → status-eintrag|widerruf → lauf → abo → lauf'];
        yield 'BF-250: dasselbe vor der ersten Übertragung' => ['frei', 'eintragen → status-eintrag|widerruf → lauf'];
        yield 'BF-250: dasselbe, das Konto ist weiter abonniert' => ['frei', 'abo → lauf → zeit → eintragen → lauf → status-eintrag|widerruf → lauf'];
        yield 'BF-250: im Profil abbestellt, Status am Eintrag' => ['frei', 'abo → eintragen → lauf → status-eintrag|ab → lauf → abo → lauf'];
        yield 'BF-250: ein Lauf überträgt, während die Verwaltung speichert' => ['frei', 'eintragen → status-eintrag|lauf → lauf → status-eintrag|lauf → lauf'];
        yield 'BF-243, BF-250: dasselbe am Konto' => ['frei', 'abo → status|lauf → lauf → status|lauf → lauf'];
        yield 'BF-243, BF-250: dasselbe am Konto, Adresse auf der Warteliste' => ['warteliste', 'abo → status|lauf → lauf → wechsel → status|lauf → lauf'];
        yield 'BF-250: Adresswechsel, während die Verwaltung speichert' => ['frei', 'abo → eintragen → lauf → status-eintrag|wechsel → lauf'];
        yield 'BF-84: Widerruf, das Konto ist weiter abonniert' => ['frei', 'abo → lauf → zeit → eintragen → lauf → widerruf → lauf'];
        yield 'BF-254: Wechsel ohne eigene Einwilligung, danach widerruft der Eintrag' => ['frei', 'eintragen → lauf → wechsel → lauf → widerruf-alt → lauf'];
        yield 'BF-254: beide eingewilligt, danach widerruft der Eintrag' => ['frei', 'abo → lauf → zeit → eintragen → lauf → wechsel → lauf → widerruf-alt → lauf → ab → lauf'];
        yield 'BF-254: beide eingewilligt, zuletzt schrieb das Konto' => ['frei', 'eintragen → zeit → abo → lauf → wechsel → lauf → ab → lauf → widerruf-alt → lauf'];
        yield 'BF-254: Wechsel, während der Lauf überträgt' => ['frei', 'eintragen → lauf|wechsel → lauf → widerruf-alt → lauf'];
        yield 'BF-254: widerrufen, während der Lauf nach dem Wechsel überträgt' => ['frei', 'abo → eintragen → lauf → wechsel → lauf|widerruf-alt → lauf'];
        yield 'BF-254: Wechsel auf eine Adresse von der Warteliste' => ['warteliste', 'eintragen → lauf → wechsel → lauf → widerruf-alt → lauf'];
        yield 'BF-254: Wechsel auf eine abgemeldete Adresse' => ['danach-abgemeldet', 'eintragen → lauf → wechsel → lauf → widerruf-alt → lauf → abo → lauf'];
        yield 'BF-254: abbestellt, der Eintrag blieb stehen' => ['frei', 'abo → eintragen → lauf → ab → lauf → wechsel → lauf → widerruf-alt → lauf → abo → lauf'];
        yield 'BF-254: Kontakt gelöscht, beide Einwilligungen überholt' => ['frei', 'abo → eintragen → lauf → karte-geloescht → lauf → wechsel → lauf → abo → lauf → widerruf-alt → lauf'];
        yield 'BF-254: Kontakt gelöscht, nur das Konto willigt neu ein' => ['frei', 'abo → eintragen → lauf → karte-geloescht → zeit → abo → lauf → wechsel → lauf → widerruf-alt → lauf'];
        yield 'BF-254: Kontakt gelöscht, nur der Eintrag ist neu' => ['frei', 'abo → lauf → karte-geloescht → zeit → eintragen → lauf → wechsel → lauf → widerruf-alt → lauf'];
        yield 'BF-254: Abmeldelink vor dem Wechsel, Meldung danach' => ['frei', 'abo → eintragen → lauf → link-spaet → wechsel → meldung → lauf → widerruf-alt → lauf'];
        // Endet eine Folge mit „abo", galt das Konto vorher nicht als abonniert, endet sie mit „ab", dann doch.
        yield 'BF-252: Konto erst nach Sperre und Widerruf bestätigt' => ['unbestaetigt', 'registrieren → eintragen → lauf → karte-geloescht → widerruf → bestaetigen → lauf → abo → lauf'];
        yield 'BF-252: erst nach dem Lauf bestätigt' => ['unbestaetigt', 'registrieren → eintragen → lauf → karte-geloescht → widerruf → lauf → zeit → bestaetigen → lauf → abo → lauf'];
        yield 'BF-252: bestätigt, während der Lauf den Auftrag ausführt' => ['unbestaetigt', 'registrieren → eintragen → lauf → karte-geloescht → zeit → widerruf → lauf-antwort-verloren → bestaetigen → lauf → abo → lauf'];
        yield 'BF-252: dazwischen neu eingetragen und wieder widerrufen' => ['unbestaetigt', 'registrieren → eintragen → lauf → karte-geloescht → widerruf → zeit → eintragen → lauf → widerruf → lauf → bestaetigen → lauf → abo → lauf'];
        yield 'BF-252: nach der Sperre registriert' => ['unbestaetigt', 'eintragen → lauf → karte-geloescht → zeit → registrieren → widerruf → lauf → bestaetigen → lauf → ab → lauf'];
        yield 'BF-252: nach der Sperre registriert, bestätigt vor dem Lauf' => ['unbestaetigt', 'eintragen → lauf → karte-geloescht → zeit → registrieren → widerruf → bestaetigen → lauf → ab → lauf'];
        yield 'BF-252: Kontakt gelöscht, während der Löschauftrag offen steht' => ['unbestaetigt', 'registrieren → eintragen → lauf → widerruf → karte-geloescht → lauf → bestaetigen → lauf → ab → lauf'];
        yield 'BF-252: Adresswechsel des unbestätigten Kontos' => ['unbestaetigt', 'registrieren → eintragen → lauf → karte-geloescht → widerruf → lauf → wechsel → lauf'];
        yield 'AK-13: Widerruf ohne andere Einwilligung' => ['frei', 'eintragen → lauf → widerruf → lauf → abo → lauf'];
    }

    #[DataProvider('folgen')]
    public function testInvarianteHaeltAufBekanntenFolgen(string $lage, string $folge): void
    {
        $this->aufbauen($lage);

        foreach (explode(' → ', $folge) as $nummer => $ereignis) {
            self::assertTrue($this->ausfuehren($ereignis), \sprintf('Ereignis %d (%s) konnte nicht eintreten.', $nummer + 1, $ereignis));
            self::assertSame([], $this->verstoesse(), \sprintf('Nach Ereignis %d (%s).', $nummer + 1, $ereignis));
        }

        // Und am Ende kommt es bei Brevo an: Zwei störungsfreie Läufe später stimmen beide Seiten überein.
        $this->lauf('lauf', null);
        $this->lauf('lauf', null);
        $em = $this->neueAnfrage();
        foreach ($this->contacts($em)->findIndexedByEmails([self::ALT, self::NEU]) as $adresse => $kontakt) {
            if (!isset($this->unbekannt[(int) $kontakt->getId()])) {
                self::assertSame($kontakt->isBlocked(), $this->brevo[(int) $kontakt->getId()] ?? $kontakt->isBlocked(), $adresse);
                if (!$kontakt->isBlocked()) {
                    self::assertSame($kontakt->getFunnelStatus()?->value ?? '', $this->brevoStatus[(int) $kontakt->getId()], $adresse);
                }
            }
        }
    }

    /** @return list<string> */
    private function ereignisse(): array
    {
        if ($this->mitAltemEintrag) {
            // Ohne Statuswechsel, Fehlschläge und verspätete Meldungen: Die prüfen die vier Ausgangslagen. Mit ihnen allen war
            // diese Suche am 2026-12-25 nach einer Viertelstunde noch nicht fertig.
            return ['abo', 'ab', 'link', 'wechsel', 'zeit', 'widerruf-alt', 'karte-geloescht', 'lauf', 'lauf|abo', 'lauf|ab', 'lauf|wechsel', 'lauf|widerruf-alt'];
        }

        // „status|…" (etwas kommt dazwischen, während die Verwaltung den Status speichert) steht nur in `folgen()`: Die volle
        // Suche fand damit am 2026-12-24 keinen Verstoß, brauchte aber spürbar länger (BF-243, BF-250).
        $alle = ['abo', 'ab', 'link', 'link-spaet', 'meldung', 'wechsel', 'status', 'zeit'];

        foreach (['lauf', 'lauf-504', 'lauf-antwort-verloren'] as $lauf) {
            $alle[] = $lauf;
            foreach (self::NEBENHER as $nebenher) {
                $alle[] = $lauf.'|'.$nebenher;
            }
        }

        // Der Rückzug nach fünf Fehlversuchen (`attempts`) als ein Schritt.
        $alle[] = 'lauf-504-fuenfmal';

        return $alle;
    }

    /** @return bool false, wenn das Ereignis hier nicht vorkommen kann */
    private function ausfuehren(string $ereignis): bool
    {
        [$was, $nebenher] = explode('|', $ereignis) + [1 => null];

        return match ($was) {
            'abo' => $this->schalter(true),
            'ab' => $this->schalter(false),
            'link' => $this->abmeldelink() && $this->meldung(),
            'link-spaet' => $this->abmeldelink(),
            'meldung' => $this->meldung(),
            'karte-geloescht' => $this->karteGeloescht(),
            'eintragen' => $this->eintragen(),
            'registrieren' => $this->registrieren(),
            'bestaetigen' => $this->bestaetigen(),
            'widerruf' => $this->widerruf(),
            'widerruf-alt' => $this->widerruf(self::ALT),
            'wechsel' => $this->adresswechsel(),
            'status' => $this->statuswechsel($nebenher),
            'status-eintrag' => $this->statuswechsel($nebenher, true),
            'zeit' => $this->zeitVergeht(),
            'lauf-504-fuenfmal' => $this->mehrmals(MarketingContact::MAX_ATTEMPTS),
            default => $this->lauf($was, $nebenher),
        };
    }

    // --- Ereignisse -----------------------------------------------------------------------------------------------

    private function schalter(bool $an): bool
    {
        $em = $this->neueAnfrage();
        $user = $this->konto($em);
        $dienst = new NewsletterSubscription($this->registry($em), new FreshContactWriter($em, $this->contacts($em)));

        return $an ? $dienst->subscribe($user, 'de') : $dienst->unsubscribe($user);
    }

    /** Der Empfänger klickt in einer Brevo-Mail auf „Abmelden": Brevo sperrt sofort, die Meldung kommt getrennt. */
    private function abmeldelink(): bool
    {
        $adresse = $this->konto($this->neueAnfrage())->getEmail();
        $id = $this->db->fetchOne('SELECT id FROM marketing_contact WHERE email = ?', [$adresse]);

        if (false === $id || false !== ($this->brevo[(int) $id] ?? true) || \in_array($adresse, $this->ausstehend, true)) {
            return false;
        }

        $this->brevo[(int) $id] = true;
        $this->ausstehend[] = $adresse;
        $this->unbekannt[(int) $id] = true;

        return true;
    }

    private function meldung(): bool
    {
        $adresse = array_shift($this->ausstehend);

        if (null === $adresse) {
            return false;
        }

        $em = $this->neueAnfrage();
        $kontakt = $this->contacts($em)->findOneByEmail($adresse);
        $this->registry($em)->blockByEmail($adresse);
        $em->flush();

        if (null !== $kontakt) {
            unset($this->unbekannt[(int) $kontakt->getId()]);
        }

        return true;
    }

    /** Jemand löscht den Kontakt des Kontos direkt in Brevo; Brevo meldet `contactDeleted` (BF-246). */
    private function karteGeloescht(): bool
    {
        $em = $this->neueAnfrage();
        $adresse = $this->konto($em)->getEmail();
        $id = (int) $this->contacts($em)->findOneByEmail($adresse)?->getId();

        if (!isset($this->brevo[$id])) {
            return false;
        }

        unset($this->brevo[$id], $this->brevoStatus[$id], $this->brevoAdresse[$id], $this->unbekannt[$id]);
        $this->karteGeloescht = true;
        $this->registry($em)->blockByEmail($adresse, false);
        $em->flush();

        return true;
    }

    /** Das Konto entsteht mit Werbe-Häkchen, unbestätigt (nur Lage „unbestaetigt"). */
    private function registrieren(): bool
    {
        $em = $this->neueAnfrage();
        $this->konto($em)->setMarketingConsentAt(new \DateTimeImmutable());
        $em->flush();

        return true;
    }

    /** Wie `EmailVerificationController::verify()`. */
    private function bestaetigen(): bool
    {
        $em = $this->neueAnfrage();
        $user = $this->konto($em);

        if ($user->isVerified()) {
            return false;
        }

        (new FreshContactWriter($em, $this->contacts($em)))->write($user, function () use ($em, $user): void {
            $user->setIsVerified(true);
            $this->registry($em)->recordUser($user, 'de');
        });

        return true;
    }

    /** Der Inhaber des Kontos trägt sich mit Werbe-Einwilligung auf der App-Warteliste ein und bestätigt. */
    private function eintragen(): bool
    {
        $em = $this->neueAnfrage();
        $eintrag = new AppWaitlistEntry();
        $eintrag->setEmail($this->konto($em)->getEmail());
        $eintrag->setPlatform(AppPlatform::IOS);
        $eintrag->setLocale('de');
        $eintrag->setMarketingConsentAt(new \DateTimeImmutable());
        $eintrag->confirm();
        $em->persist($eintrag);
        $kontakt = $this->registry($em)->recordWaitlistEntry($eintrag);
        $em->flush();

        return null !== $kontakt;
    }

    /** Wie `WaitlistConfirmationService::revoke()`. Ohne Adresse: der Eintrag unter der des Kontos. */
    private function widerruf(?string $adresse = null): bool
    {
        $em = $this->neueAnfrage();
        $eintrag = $em->getRepository(AppWaitlistEntry::class)->findOneBy(['email' => $adresse ?? $this->konto($em)->getEmail()]);

        if (null === $eintrag) {
            return false;
        }

        $this->registry($em)->scheduleRemoval($eintrag->getEmail(), $eintrag);
        $em->remove($eintrag);
        $em->flush();

        return true;
    }

    /** Wie `EmailVerificationController::confirmEmailChange()`. */
    private function adresswechsel(): bool
    {
        $em = $this->neueAnfrage();
        $user = $this->konto($em);

        if (self::NEU === $user->getEmail()) {
            return false;
        }

        $dienst = new NewsletterSubscription($this->registry($em), new FreshContactWriter($em, $this->contacts($em)));
        $abonniert = $dienst->isSubscribed($user);
        $vorher = $user->getEmail();
        $user->requestEmailChange(self::NEU);
        $user->confirmEmailChange();
        $this->registry($em)->changeEmail($vorher, $user->getEmail());
        $em->flush();
        self::assertFalse(!$abonniert && $dienst->isSubscribed($user), '6: Der Adresswechsel hat ungefragt abonniert.');

        return true;
    }

    /**
     * Ein Statuswechsel in der Verwaltung, durch den echten `FreshContactWriter` (BF-250). Zwei Werte genügen: Geprüft wird,
     * ob ein Wechsel ankommt, nicht welcher. `$nebenher` läuft, nachdem die Verwaltung beides geladen hat und bevor sie
     * speichert.
     *
     * Quelle ist das Konto — es hat keinen Vertriebsstatus, der Status wechselt deshalb an der Zeile. `$eintrag` nimmt
     * stattdessen die Vormerkung unter seiner Adresse, wie `AdminWaitlistController::applyStatus()`.
     */
    private function statuswechsel(?string $nebenher = null, bool $eintrag = false): bool
    {
        $em = $this->neueAnfrage();
        $quelle = $this->konto($em);
        $adresse = $quelle->getEmail();

        if ($eintrag) {
            $quelle = $em->getRepository(AppWaitlistEntry::class)->findOneBy(['email' => $adresse]);
        }

        if (!$quelle?->hasMarketingConsent() || null === $this->contacts($em)->findOneByEmail($adresse)) {
            return false;
        }

        if (null !== $nebenher && !$this->ausfuehren($nebenher)) {
            return false;
        }

        $ergebnis = null;
        (new FreshContactWriter($em, $this->contacts($em)))->write($quelle, function () use ($em, $quelle, &$ergebnis): void {
            if ($quelle instanceof AppWaitlistEntry) {
                $quelle->setStatus(WaitlistStatus::CONVERTED === $quelle->getStatus() ? WaitlistStatus::CONTACTED : WaitlistStatus::CONVERTED);
                $ergebnis = $this->registry($em)->recordWaitlistEntry($quelle);

                return;
            }

            $kontakt = $this->contacts($em)->findOneByEmail($quelle->getEmail());
            if (null === $kontakt || !$quelle->hasMarketingConsent()) {
                return;
            }
            $ergebnis = $this->registry($em)->record(
                $kontakt->getEmail(),
                $kontakt->getOrigin(),
                $quelle->getMarketingConsentAt(),
                $kontakt->getLocale(),
                $kontakt->getContactName(),
                $kontakt->getOrganisationName(),
                null === $kontakt->getFunnelStatus() ? WaitlistStatus::CONVERTED : null,
            );
        });

        // Kam etwas dazwischen, ist es auf jeden Fall geschehen — auch wenn für den Statuswechsel nichts mehr zu tun war.
        return null !== $nebenher || null !== $ergebnis;
    }

    /** Ohne dieses Ereignis liegt jede Folge in derselben Sekunde — mit ihm sind beide Fälle abgedeckt. */
    private function zeitVergeht(): bool
    {
        foreach (['consent_at', 'revoked_at', 'synced_at', 'updated_at'] as $spalte) {
            $this->db->executeStatement("UPDATE marketing_contact SET $spalte = $spalte - INTERVAL 1 HOUR WHERE email LIKE 'inv-%'");
        }
        $this->db->executeStatement("UPDATE `user` SET marketing_consent_at = marketing_consent_at - INTERVAL 1 HOUR WHERE email LIKE 'inv-%'");
        $this->db->executeStatement('UPDATE app_waitlist_entry SET marketing_consent_at = marketing_consent_at - INTERVAL 1 HOUR WHERE email = ?', [self::ALT]);

        return true;
    }

    private function mehrmals(int $anzahl): bool
    {
        for ($i = 0; $i < $anzahl; ++$i) {
            $this->lauf('lauf-504', null);
        }

        return true;
    }

    private function lauf(string $art, ?string $nebenher): bool
    {
        $em = $this->neueAnfrage();
        $nochNicht = null !== $nebenher;
        $geschehen = null === $nebenher;
        $abgestuerzt = null;

        $handler = function (string $method, string $url, array $options) use ($art, $nebenher, &$nochNicht, &$geschehen, &$abgestuerzt): MockResponse {
            if ('lauf-504' !== $art) {
                $status = $this->brevoAntwortet($method, $url, json_decode((string) ($options['body'] ?? ''), true) ?: []);
            } else {
                $status = 504;
            }

            if ($nochNicht && 404 !== $status) {
                $nochNicht = false;
                try {
                    $geschehen = $this->ausfuehren($nebenher);
                } catch (\Throwable $e) {
                    $abgestuerzt = $e;
                }
            }

            return new MockResponse('', ['http_code' => 'lauf-antwort-verloren' === $art && 404 !== $status ? 504 : $status]);
        };

        (new MarketingSyncService(
            $this->contacts($em),
            new MarketingPayloadMapper('7'),
            new BrevoContactClient(new MockHttpClient($handler), new NullLogger(), 'schluessel', '7'),
            $em,
            new NullLogger(),
            200,
            0,
        ))->run();

        // ⚠ H-26: Der Lauf fängt jede Ausnahme und verbucht sie als Fehlversuch. Ohne diese Zeilen hieße ein Absturz der
        // zweiten Anfrage „kann hier nicht eintreten", und die Suche bliebe grün.
        if (null !== $abgestuerzt) {
            throw $abgestuerzt;
        }

        return $geschehen;
    }

    /** @param array<string, mixed> $rumpf */
    private function brevoAntwortet(string $method, string $url, array $rumpf): int
    {
        if ('POST' === $method) {
            $this->brevo[(int) $rumpf['ext_id']] = $rumpf['emailBlacklisted'] ?? false;
            $this->brevoStatus[(int) $rumpf['ext_id']] = $rumpf['attributes']['FUNNEL_STATUS'];
            $this->brevoAdresse[(int) $rumpf['ext_id']] = $rumpf['email'];

            return 201;
        }

        preg_match('#/contacts/(\d+)#', $url, $treffer);
        $id = (int) $treffer[1];

        if (!isset($this->brevo[$id])) {
            return 404;
        }

        if ('DELETE' === $method) {
            unset($this->brevo[$id], $this->brevoStatus[$id], $this->brevoAdresse[$id]);

            return 204;
        }

        if (isset($rumpf['emailBlacklisted'])) {
            $this->brevo[$id] = $rumpf['emailBlacklisted'];
        }
        if (isset($rumpf['attributes'])) {
            $this->brevoStatus[$id] = $rumpf['attributes']['FUNNEL_STATUS'];
            $this->brevoAdresse[$id] = $rumpf['attributes']['EMAIL'];
        }

        return 204;
    }

    // --- Prüfung --------------------------------------------------------------------------------------------------

    /** @return list<string> */
    private function verstoesse(): array
    {
        $em = $this->neueAnfrage();
        $repository = $this->contacts($em);
        $abgeholt = array_map(static fn (MarketingContact $k): ?int => $k->getId(), $repository->findOpenForSync(5000));
        $user = $this->konto($em);
        $abonniert = (new NewsletterSubscription($this->registry($em), new FreshContactWriter($em, $this->contacts($em))))->isSubscribed($user);
        $gefunden = [];
        $zeilen = $repository->findIndexedByEmails([self::ALT, self::NEU]);
        $nummern = [];

        foreach ($zeilen as $adresse => $kontakt) {
            $id = (int) $kontakt->getId();
            $zustand = $kontakt->getSyncState();
            $nummern[$id] = true;
            $beiBrevo = $this->brevo[$id] ?? null;
            // BF-248: Was der Lauf tut, nicht was in der Spalte steht. Ob er es wirklich abholt, prüft (1) an der Abfrage.
            $auftrag = $kontakt->dueSyncState();
            $raeumtAuf = \in_array($auftrag, [MarketingSyncState::REMOVAL_PENDING, MarketingSyncState::BLACKLIST_PENDING], true);

            if ($kontakt->isBlocked()) {
                if (false === $beiBrevo && !($raeumtAuf && (\in_array($id, $abgeholt, true) || $kontakt->hasExhaustedAttempts()))) {
                    $gefunden[] = \sprintf('1: lokal gesperrt, bei Brevo offen, kein Auftrag (%s)', $zustand->value);
                }
                if (false === $beiBrevo && MarketingSyncState::BLACKLIST_PENDING === $auftrag && !\in_array($id, $abgeholt, true)) {
                    $gefunden[] = '1: Sperrauftrag wird nicht abgeholt';
                }
            } elseif (true === $beiBrevo && MarketingSyncState::REMOVAL_PENDING !== $zustand && !isset($this->unbekannt[$id])) {
                $rumpf = (new MarketingPayloadMapper('7'))->toBrevoPayload($kontakt);
                // `failed` nach fünf Versuchen gilt als offen: Der Rückzug ist gewollt (04/AK-19).
                $offen = \in_array($zustand, [MarketingSyncState::PENDING, MarketingSyncState::FAILED], true);
                if (!$offen || false !== ($rumpf['emailBlacklisted'] ?? null)) {
                    $gefunden[] = \sprintf('2: lokal eingewilligt, bei Brevo gesperrt, Aufhebung steht nicht aus (%s)', $zustand->value);
                }
            }

            if (!$kontakt->isBlocked() && !$raeumtAuf && $this->statusVeraltet($id, $kontakt->getFunnelStatus()?->value)
                && !\in_array($zustand, [MarketingSyncState::PENDING, MarketingSyncState::FAILED], true)) {
                $gefunden[] = \sprintf('5: Status bei Brevo veraltet, kein Auftrag offen (%s)', $zustand->value);
            }

            // BF-155: Ein unbestätigtes Konto zeigt nur seine eigene Einwilligung.
            if ($kontakt->isBlocked() && $user->isVerified() && $user->getEmail() === $adresse) {
                if ($abonniert) {
                    $gefunden[] = \sprintf('4: Konto gilt als abonniert, seine Adresse ist gesperrt (%s)', $zustand->value);
                } elseif ($user->hasMarketingConsent() && !$this->karteGeloescht) {
                    $gefunden[] = \sprintf('4: Einwilligung steht noch, obwohl die Adresse abgemeldet ist (%s)', $zustand->value);
                }
            }

            $quellen = array_filter([
                $user->getEmail() === $adresse ? $user : null,
                $em->getRepository(AppWaitlistEntry::class)->findOneBy(['email' => $adresse]),
            ]);
            if ([] === $quellen && MarketingSyncState::REMOVAL_PENDING !== $zustand) {
                $gefunden[] = \sprintf('3: Kontakt der aufgegebenen Adresse ohne Löschauftrag (%s)', $zustand->value);
            }

            $gueltig = array_filter($quellen, static fn (User|AppWaitlistEntry $quelle): bool => $quelle->hasMarketingConsent()
                && ($quelle instanceof AppWaitlistEntry || $quelle->isVerified())
                && (null === $kontakt->getRevokedAt() || $quelle->getMarketingConsentAt() > $kontakt->getRevokedAt()));
            if ([] === $gueltig && !$kontakt->isBlocked() && MarketingSyncState::REMOVAL_PENDING !== $zustand) {
                $gefunden[] = \sprintf('7: lokal eingewilligt, aber keine Quelle trägt eine gültige Einwilligung (%s)', $zustand->value);
            }
            if ($this->adresseVeraltet($id, $adresse, $zustand->value, $kontakt->isBlocked())) {
                $gefunden[] = '8: Bei Brevo offen unter einer anderen Adresse, kein Auftrag offen';
            }
        }

        if ([] !== array_diff_key(array_filter($this->brevo, static fn (bool $gesperrt): bool => !$gesperrt), $nummern)) {
            $gefunden[] = '8: Bei Brevo offen, aber keine Zeile';
        }
        foreach ([$user, ...$em->getRepository(AppWaitlistEntry::class)->findBy(['email' => [self::ALT, self::NEU]])] as $quelle) {
            // Ein unbestätigtes Konto hat noch keinen Kontakt (04/AK-05).
            if (!$quelle->hasMarketingConsent() || ($quelle instanceof User && !$quelle->isVerified())) {
                continue;
            }
            $zeile = $zeilen[$quelle->getEmail()] ?? null;
            if (null === $zeile) {
                $gefunden[] = \sprintf('8: Einwilligung ohne Zeile (%s)', $quelle instanceof User ? 'Konto' : 'Eintrag');
            } elseif (MarketingSyncState::REMOVAL_PENDING === $zeile->getSyncState()) {
                // BF-252: Der nächste Lauf nimmt die Zeile weg, und eine Sperre mit ihr.
                $gefunden[] = \sprintf('8: Einwilligung, deren Zeile gelöscht wird (%s)', $quelle instanceof User ? 'Konto' : 'Eintrag');
            }
        }

        return $gefunden;
    }

    private function adresseVeraltet(int $id, string $adresse, string $zustand, bool $gesperrt): bool
    {
        return false === ($this->brevo[$id] ?? null) && !$gesperrt && MarketingSyncState::SYNCED->value === $zustand
            && $this->brevoAdresse[$id] !== $adresse;
    }

    /**
     * Hält den Zustandsraum klein: Solange eine Zeile offen oder gesperrt ist, gilt ihr Status bei Brevo als veraltet —
     * der ungünstigste Fall. Verschwiegen wird damit nichts: Nach `synced` kommt die Zeile nur, wenn der Lauf den
     * Status wirklich übertragen hat, sonst greift (5).
     */
    private function statusVergroebern(): void
    {
        foreach ($this->db->fetchFirstColumn("SELECT id FROM marketing_contact WHERE sync_state <> 'synced' OR consent_at <= revoked_at") as $id) {
            if (isset($this->brevoStatus[(int) $id])) {
                $this->brevoStatus[(int) $id] = 'veraltet';
            }
        }
    }

    private function statusVeraltet(int $id, ?string $lokal): bool
    {
        return isset($this->brevoStatus[$id]) && $this->brevoStatus[$id] !== ($lokal ?? '');
    }

    /**
     * Alles, woran der Code entscheidet; Zeitpunkte als Rangfolge, dazu ob der jüngste „eben" war.
     *
     * Der Wert des Status fehlt mit Absicht (mit ihm lief die volle Suche mehr als doppelt so lang): Der Code fragt nur,
     * ob er während des Aufrufs WECHSELTE, nicht welcher dasteht.
     */
    private function fingerabdruck(): string
    {
        $zeilen = $this->db->fetchAllAssociative("SELECT * FROM marketing_contact WHERE email IN ('inv-alt@qa.lu', 'inv-neu@qa.lu') ORDER BY email");
        $user = $this->db->fetchAssociative("SELECT email, marketing_consent_at FROM `user` WHERE email IN ('inv-alt@qa.lu', 'inv-neu@qa.lu')");
        $eintrag = $this->db->fetchOne('SELECT marketing_consent_at FROM app_waitlist_entry WHERE email = ?', [self::NEU]);
        $bild = [$user['email'], $eintrag ? 1 : 0, $this->ausstehend, array_keys(array_diff_key($this->brevo, array_column($zeilen, 'id', 'id')))];
        $alterEintrag = null;

        if ($this->mitAltemEintrag) {
            // `false`: widerrufen. `null`: der Eintrag steht, seine Einwilligung ist gefallen.
            $alterEintrag = $this->db->fetchOne('SELECT marketing_consent_at FROM app_waitlist_entry WHERE email = ?', [self::ALT]);
            array_push($bild, false === $alterEintrag, $this->karteGeloescht);
        }

        foreach ($zeilen as $z) {
            $id = (int) $z['id'];
            $erschoepft = (int) $z['attempts'] >= MarketingContact::MAX_ATTEMPTS;

            if (MarketingSyncState::REMOVAL_PENDING->value === $z['sync_state'] && $user['email'] !== $z['email'] && !$alterEintrag) {
                // Aufgegebene Adresse: Es zählt nur noch, ob der Löschauftrag durchkommt.
                $bild[] = [$z['email'], $z['sync_state'], $erschoepft, isset($this->brevo[$id])];

                continue;
            }

            $raenge = array_values(array_unique(array_filter([$z['consent_at'], $z['revoked_at'], $z['synced_at'], $user['marketing_consent_at'], $alterEintrag])));
            sort($raenge);
            $rang = static fn (?string $t): ?int => null === $t ? null : (int) array_search($t, $raenge, true);
            $bild[] = [
                $z['email'], $z['sync_state'], $erschoepft,
                $rang($z['consent_at']), $rang($z['revoked_at']), $rang($z['synced_at']), $rang($user['marketing_consent_at']), $rang($alterEintrag ?: null),
                strtotime((string) end($raenge)) > time() - 1800,
                $this->brevo[$id] ?? null, isset($this->unbekannt[$id]),
                // Nur bei einem Verstoß gegen (5) wahr — ohne diese Zeile gälte er als schon gesehen und fiele nicht auf.
                MarketingSyncState::SYNCED->value === $z['sync_state'] && $this->statusVeraltet($id, $z['funnel_status'])
                    && (null === $z['revoked_at'] || $z['consent_at'] > $z['revoked_at']),
                // Ebenso für (8).
                $this->adresseVeraltet($id, $z['email'], $z['sync_state'], null !== $z['revoked_at'] && $z['consent_at'] <= $z['revoked_at']),
            ];
        }

        return json_encode($bild, \JSON_THROW_ON_ERROR);
    }

    // --- Aufbau ---------------------------------------------------------------------------------------------------

    private function aufbauen(string $lage): void
    {
        // Ein Lauf nimmt den ganzen offenen Bestand mit; hier soll nur die Versuchsanordnung laufen.
        $this->db->executeStatement('DELETE FROM marketing_contact WHERE id > 0');

        $user = (new User())->setName('Invariante')->setEmail(self::ALT)->setPassword('unbenutzt')->setRoles([])->setIsVerified('unbestaetigt' !== $lage);
        $this->haupt->persist($user);

        if ('alte-warteliste' === $lage) {
            $this->mitAltemEintrag = true;
            $seit = new \DateTimeImmutable('-3 days');
            $eintrag = new AppWaitlistEntry();
            $eintrag->setEmail(self::ALT);
            $eintrag->setPlatform(AppPlatform::IOS);
            $eintrag->setLocale('de');
            $eintrag->confirm();
            $eintrag->setMarketingConsentAt($seit);
            $kontakt = (new MarketingContact())->setEmail(self::ALT)->setOrigin(MarketingOrigin::APP)->setLocale('de')
                ->setConsentAt($seit)->setSyncedAt($seit)->setSyncState(MarketingSyncState::SYNCED);
            $this->haupt->persist($eintrag);
            $this->haupt->persist($kontakt);
            $this->haupt->flush();
            $this->brevo[(int) $kontakt->getId()] = false;
            $this->brevoStatus[(int) $kontakt->getId()] = '';
            $this->brevoAdresse[(int) $kontakt->getId()] = self::ALT;
        } elseif (!\in_array($lage, ['frei', 'unbestaetigt'], true)) {
            $abgemeldet = 'warteliste' !== $lage;
            // Nur für feste Folgen: abgemeldet, aber die Sperre ist noch nicht übertragen (BF-245).
            $sperreOffen = 'sperre-offen' === $lage;
            $eintrag = new AppWaitlistEntry();
            $eintrag->setEmail(self::NEU);
            $eintrag->setPlatform(AppPlatform::IOS);
            $eintrag->setLocale('de');
            $eintrag->confirm();
            $eintrag->setMarketingConsentAt($abgemeldet ? null : new \DateTimeImmutable('-3 days'));
            $kontakt = (new MarketingContact())->setEmail(self::NEU)->setOrigin(MarketingOrigin::APP)->setLocale('de')
                ->setConsentAt(new \DateTimeImmutable('-3 days'))
                ->setSyncedAt(new \DateTimeImmutable('-3 days'))
                ->setRevokedAt($abgemeldet ? new \DateTimeImmutable('-2 days') : null)
                ->setSyncState($sperreOffen ? MarketingSyncState::BLACKLIST_PENDING : MarketingSyncState::SYNCED);
            $this->haupt->persist($eintrag);
            $this->haupt->persist($kontakt);
            $this->haupt->flush();
            $this->brevo[(int) $kontakt->getId()] = $abgemeldet && !$sperreOffen;
            $this->brevoStatus[(int) $kontakt->getId()] = '';
            $this->brevoAdresse[(int) $kontakt->getId()] = self::NEU;

            if ('danach-abgemeldet' === $lage) {
                // Die Einwilligung des Kontos liegt VOR der Abmeldung der neuen Adresse (AK-69).
                $einwilligung = new \DateTimeImmutable('-60 hours');
                $user->setMarketingConsentAt($einwilligung);
                $eigener = (new MarketingContact())->setEmail(self::ALT)->setOrigin(MarketingOrigin::ACCOUNT)->setLocale('de')
                    ->setConsentAt($einwilligung)->setSyncedAt($einwilligung)->setSyncState(MarketingSyncState::SYNCED);
                $this->haupt->persist($eigener);
                $this->haupt->flush();
                $this->brevo[(int) $eigener->getId()] = false;
                $this->brevoStatus[(int) $eigener->getId()] = '';
                $this->brevoAdresse[(int) $eigener->getId()] = self::ALT;
            }
        }

        $this->haupt->flush();
    }

    /** @return array<string, mixed> */
    private function sichern(): array
    {
        return [
            'zeilen' => $this->db->fetchAllAssociative("SELECT * FROM marketing_contact WHERE email LIKE 'inv-%'"),
            'user' => $this->db->fetchAssociative("SELECT id, email, marketing_consent_at FROM `user` WHERE email LIKE 'inv-%'"),
            'eintrag' => $this->db->fetchOne('SELECT marketing_consent_at FROM app_waitlist_entry WHERE email = ?', [self::NEU]) ?: null,
            'alter_eintrag' => $this->mitAltemEintrag ? $this->db->fetchAssociative('SELECT * FROM app_waitlist_entry WHERE email = ?', [self::ALT]) : false,
            'lage' => [$this->brevo, $this->ausstehend, $this->unbekannt, $this->brevoStatus, $this->brevoAdresse, $this->karteGeloescht],
        ];
    }

    /** @param array<string, mixed> $stand */
    private function herstellen(array $stand): void
    {
        // Alles läuft in einer einzigen Transaktion: Ohne diesen Rücksprung sammelt die Datenbank jede je gelöschte Zeile
        // an, und jede Abfrage wird mit der Dauer der Suche langsamer.
        $this->db->executeStatement('ROLLBACK TO SAVEPOINT invariante_basis');
        $this->db->executeStatement("DELETE FROM marketing_contact WHERE email LIKE 'inv-%'");
        foreach ($stand['zeilen'] as $zeile) {
            $this->db->insert('marketing_contact', $zeile);
        }
        $this->db->update('`user`', ['email' => $stand['user']['email'], 'marketing_consent_at' => $stand['user']['marketing_consent_at']], ['id' => $stand['user']['id']]);
        $this->db->update('app_waitlist_entry', ['marketing_consent_at' => $stand['eintrag']], ['email' => self::NEU]);
        if ($this->mitAltemEintrag) {
            $this->db->delete('app_waitlist_entry', ['email' => self::ALT]);
            if (false !== $stand['alter_eintrag']) {
                $this->db->insert('app_waitlist_entry', $stand['alter_eintrag']);
            }
        }
        [$this->brevo, $this->ausstehend, $this->unbekannt, $this->brevoStatus, $this->brevoAdresse, $this->karteGeloescht] = $stand['lage'];
    }

    /** Eine eigene Anfrage: eigener EntityManager, nichts aus einer früheren im Speicher. */
    private function neueAnfrage(): EntityManagerInterface
    {
        // ⚠ Eigene Repository-Fabrik: Die des Containers gibt Dienste zurück, die am EntityManager des Containers hängen —
        // die zweite Anfrage läse und schriebe dann still über die erste.
        $konfiguration = clone $this->haupt->getConfiguration();
        $konfiguration->setRepositoryFactory(new class implements RepositoryFactory {
            public function getRepository(EntityManagerInterface $entityManager, string $entityName): EntityRepository
            {
                return new EntityRepository($entityManager, $entityManager->getClassMetadata($entityName));
            }
        });

        return new EntityManager($this->db, $konfiguration, $this->haupt->getEventManager());
    }

    private function contacts(EntityManagerInterface $em): MarketingContactRepository
    {
        $registry = self::createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($em);

        return new MarketingContactRepository($registry);
    }

    private function registry(EntityManagerInterface $em): MarketingContactRegistry
    {
        return new MarketingContactRegistry($this->contacts($em), $em);
    }

    private function konto(EntityManagerInterface $em): User
    {
        return $em->getRepository(User::class)->findOneBy(['email' => self::NEU])
            ?? $em->getRepository(User::class)->findOneBy(['email' => self::ALT])
            ?? throw new \LogicException('Konto fehlt.');
    }
}
