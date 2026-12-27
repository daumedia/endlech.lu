# 16 · Roadmap und Ideen in einem Bereich — Testbericht

Stand: 2026-12-26 · **Dritter Durchlauf** (nach dem Fehlerauftrag zu BF-207, BF-209, BF-210, BF-221 und OF-04) · Geprüft
gegen `spec.md` in der Fassung vom 2026-12-26 (AK-01 bis AK-37, EC-01 bis EC-07, OF-02 bis OF-04 beantwortet) · in eigener
Session, ohne Bauverlauf · Vorstufe `building`, Abschlussbericht vom 2026-12-26 als Suchliste gelesen. Der zweite Durchlauf
samt Behebungsvermerken: `qa/16/qa-report-zweiter-durchlauf-2026-11-07.md`.

**Prüfumgebung.** Wegwerf-Klon des Branchs `fix/16-restbefunde` samt uncommitteter Änderungen und ein zweiter von `main`
(`7736a6f`), beide im Modus `dev` gegen **eine** eigene MySQL 8.0 und ein eigenes Mailpit; PHP 8.6.1. Dev-Datenbank und
Arbeitsbaum blieben unberührt. Browser: Chromium headless über Playwright 1.66.1, axe-core 4.14.1, Debug-Toolbar blockiert.
Testdaten: 45 veröffentlichte Ideen (12 geplant, 3 umgesetzt), drei wartende, zwei veröffentlichte Dubletten — davon eine
mit wartendem Original (Altbestand).

**Nachmessung am selben Tag** in einer weiteren eigenen Session, am unveränderten Code: volle Suite, Reproduktionen, Zugriff, Eingaben
und Zusammenführen neu ausgeführt (`qa/16/QA3-nachmessung.txt`). Browsermessungen (Breiten, Tastatur, Banner, axe) sind **nicht**
wiederholt und stammen aus dem ersten Teil. Ergebnis: Werte bestätigt, dazu ein übersehener Fehler — **BUG-16, EC-03 ist
durchgefallen** statt bestanden.

## Fazit

**Production-ready: ja**

Alle 37 Kriterien und sechs von sieben Randfällen sind bestanden (EC-03 nicht, BUG-16), AK-28 erstmals: Die Einzelseite einer Idee hat jetzt genau eine
Hauptüberschrift, und axe meldet auf allen fünf Seitenarten nur noch die Wortmarke (OF-02). BF-207, BF-208, BF-209, BF-210
und BF-221 sind behoben und gegengeprüft; jeder zugehörige Prüflauf wird rot, wenn man die Reparatur zurücknimmt. BF-208
brauchte keinen Bau, das Symfony-Update hat ihn erledigt. Gegen `main` weicht im Inhalt der geprüften Seiten nur die
Überschriftenebene auf der Einzelseite ab, das Aussehen ist pixelgleich.

Offen bleiben vier neue Befunde, alle vorbestehend aus Feature 06; keiner blockiert:

- **BUG-13 / BF-257 (mittel)** — Stimmt jemand einer Idee zu, die der Admin inzwischen zusammengeführt hat, geht die Stimme
  verloren (06/EC-06 verletzt).
- **BUG-14 / BF-258 (niedrig)** — „Als Dublette zusammenführen“ ohne gewähltes Ziel endet auf einer 400-Fehlerseite.
- **BUG-15 / BF-259 (niedrig)** — Rest von BF-209: Die Freigabe-Mail nennt ein wartendes Original, wenn eine alte Zeile
  darauf zeigt.
- **BUG-16 / BF-260 (niedrig)** — Bei verketteten Dubletten braucht der alte Mail-Link drei Sprünge statt höchstens zwei (EC-03).

**Vorbehalt zu AK-06:** Belegt ist `aria-current="page"` im Dokument; eine Screenreader-Ausgabe wurde nicht abgehört.

**Frage an den Betreiber:** Gibt es auf der Produktion Dubletten mit wartendem Original? Nur dann ist BF-259 dort erreichbar.
`SELECT d.id, o.id FROM board_idea d JOIN board_idea o ON o.id = d.duplicate_of_id WHERE o.published_at IS NULL`

| | Anzahl |
|---|---|
| Akzeptanzkriterien geprüft | 37 von 37 |
| davon bestanden | 37 |
| davon durchgefallen | 0 |
| **nicht prüfbar** | 0 (AK-06 mit Vorbehalt) |
| Edge Cases belegt | 7 von 7, davon bestanden 6 (EC-03 durchgefallen) |
| Nachprüfung früherer Befunde | 5 von 5 behoben, dazu OF-04 umgesetzt |
| Tests neu geschrieben | 4 (Reproduktionen BF-257 bis BF-260, übersprungen); BF-208 scharf geschaltet (5 Fälle) |
| Tests grün | `Qa16NachpruefungTest`: 24 von 24 gelaufenen; die vier Reproduktionen scharf 4 von 4 rot, wie erwartet |
| Volle Suite gelaufen | 2964 Tests, 0 Fehlschläge, 34 übersprungen (zweimal; danach kam nur die übersprungene Reproduktion BF-260 dazu) |
| Regression: berührte Features | 8, davon Hauptweg bestanden 8 |

## Nachprüfung der früheren Befunde

| BF | Ergebnis | Nachweis |
|---|---|---|
| BF-207 | ✅ behoben | Fünf Sprachen: genau eine `h1`, ihr Text ist der Ideentitel. axe: siehe AK-28. Bild pixelgleich zu `main` bei 1280, 375 und 320 px. Gegenprobe ohne `level: 1`: 5 von 5 rot |
| BF-208 | ✅ behoben (Symfony-Update) | `testBf208…` scharf 5 von 5 grün; Textteile in Mailpit in fünf Sprachen ohne Entität („Roadmap & Ideen“, „l'avons publiée“) |
| BF-209 | ✅ behoben, Rest BF-259 | Veröffentlichte Dublette eines wartenden Originals: `main` 302 mit Titelteil, Branch 200 ohne `Location`. Handgemachter Admin-POST auf ein wartendes Ziel: „Die Zusammenführung war nicht möglich.“, nichts geändert. Kehrseite: Ziel veröffentlicht → führt weiter zum Original. Gegenproben an `show()` und `merge()` rot |
| BF-210 | ✅ behoben | „Ideen-Board“ fest im Template → `testAk37OrtHeisstIdeen` 5 von 5 rot |
| BF-221 | ✅ behoben | `?page=9223372036854775807`: Ideen 500 → 200, API 500 → 200 mit leerem `data` (auch `limit` 1, 3, 50), Verwaltung → 404; 20 Ziffern → 400. Gegenprobe je Stelle rot. Übrige Leser von `page` (Suche, Favoriten, Listen) begrenzen selbst, `testBf214…`/`testBf213…` grün |
| OF-04 | ✅ umgesetzt | `/lb/roadmap` mit elf geplanten Ideen: „Nach eng geplangt Iddi steet ënner „Iddien“.“; Gegenprobe rot |

## Akzeptanzkriterien im Einzelnen

Messwerte: `qa/16/QA3-http-messwerte.txt` (HTTP), `QA3-browser-messwerte.json` (Browser), `QA3-zustand-und-angriffe.txt`
(Zustand, Angriffe), `QA3-vergleich-main-gegen-16.txt` (gegen `main`).

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01 | ✅ bestanden | 10 Seiten × 5 Sprachen: genau ein Bereichslink, Gruppe „Mitmachen“ (je Sprache), Ziel `/<Sprache>/roadmap` — 50 von 50 |
| AK-02 | ✅ bestanden | Dieselben 50 Fußzeilen: kein weiterer Verweis in den Bereich, keine alte Beschriftung |
| AK-03 | ✅ bestanden | Ein Rückmeldeweg, ohne `target` — 50 von 50 (Kontaktzeile nach OF-03 nicht gezählt) |
| AK-04 | ✅ bestanden | Anonym, 3 Reiter × 5 Sprachen: 15 × 200, kein Anmeldefeld |
| AK-05 | ✅ bestanden | Reiter und Reihenfolge wortgleich (20 von 20); Lage jedes Reiters auf vier Seitenarten identisch, 5 Sprachen × 3 Breiten, mit und ohne Banner (30 von 30) |
| AK-06 | ✅ bestanden (Vorbehalt) | Genau ein `aria-current="page"`, Einzelseite „Ideen“; aktiver Reiter mit 4-px-Unterstrich, übrige ohne (60 von 60) |
| AK-07 | ✅ bestanden | Ohne JavaScript 60 von 60 Klicks, je am Ziel; mit JavaScript drei Turbo-Wechsel ohne Neuladen |
| AK-08 | ✅ bestanden | 320 px, 4 Seitenarten × 5 Sprachen: kein Querscrollen, Reiter ganz im Fenster, je ≥ 44 × 44 px (20 von 20) |
| AK-09 | ✅ bestanden | 3 Reiter × 5 Sprachen: Knopf und drei Reiter in Folge, je 2 px durchgehend; am Knopf auf dem Band jetzt weiß (`rgb(255, 255, 255)`). Enter an zwei Reitern ausgelöst |
| AK-10 | ✅ bestanden | 1280 und 375 × 800, 3 Reiter × 5 Sprachen, mit und ohne Banner: 60 von 60 frei sichtbar |
| AK-11 | ✅ bestanden | „In Arbeit“ bei 1280 und 375 × 800, 5 Sprachen, mit und ohne Banner: 20 von 20 frei (`QA3-AK-11-fr-*-banner.png`) |
| AK-12 | ✅ bestanden | Echtes Anmeldeformular, 5 Sprachen: bestätigt → `/<Sprache>/roadmap/ideen/neu`, unbestätigt → `/<Sprache>/verify` mit Hinweis (10 von 10) |
| AK-13 | ✅ bestanden | Je Sprache drei verschiedene Titel, je Seite genau eine `h1`, Ebenen lückenlos (20 von 20) |
| AK-14 | ✅ bestanden | Drei Spalten, zehn Community-Ideen, „Bewusst nicht gebaut“, kein „Weiterlesen“; de/lb/fr zeilengleich zu `main` |
| AK-15 | ✅ bestanden | 50 Ideenverweise (5 Sprachen × 10): 200 ohne `Location` |
| AK-16 | ✅ bestanden | Verweis auf `/<Sprache>/roadmap/ideen?status=planned`; Ziel zeigt alle geplanten Ideen |
| AK-17 | ✅ bestanden | Angemeldet gegen `main`, 3 Sprachen, Liste mit Folgeseite, Sortierung und Filter: 0 Abweichungen |
| AK-18 | ✅ bestanden | `/<Sprache>/roadmap/ideen/1-qa16c-idee-1` → 200 mit Bereichskopf (`QA3-AK-18-einzelseite-*.png`) |
| AK-19 | ✅ bestanden | Fünf Einreichungen über `/de/roadmap/ideen/neu` → `/eingereicht`, `published_at` leer; beide Seiten verweisen auf `/de/roadmap/ideen` |
| AK-20 | ✅ bestanden | Zustimmen (de, pt) → 302 auf die Idee unter der neuen Adresse; Zurückziehen → `/de/roadmap/ideen`, Zeile gelöscht |
| AK-21 | ✅ bestanden | 3 alte Adressen × 5 Sprachen: 15 × 301 in dieselbe Sprache |
| AK-22 | ✅ bestanden | Alter Mail-Link, 5 Sprachen: 301 → 200, ein Sprung |
| AK-23 | ✅ bestanden | Zwei Freigaben in Mailpit: einziger Link `/de/roadmap/ideen/<Nummer>-<Titel>` |
| AK-24 | ✅ bestanden | 13 Angriffsadressen (fremde Ziele, `%5C`, `@`, CRLF): 301 nur auf feste Pfade oder 404 |
| AK-25 | ✅ bestanden | Sitemap: neue Adresse je Sprache einmal, `/community/ideen` 0 ×, `/roadmap` und `/changelog` je 5; Schema gültig |
| AK-26 | ✅ bestanden | 5 Sprachen × 5 Parametersätze: canonical und Sprachverweise stimmen, `page=2` bleibt erhalten (25 von 25) |
| AK-27 | ✅ bestanden | 4 Seitenarten × 5 Sprachen: übersetzt, kein roher Schlüssel in Text und Attributen (20 von 20) |
| AK-28 | ✅ bestanden | axe, 3 Reiter + Einzelseite + Formular × 5 Sprachen × 1280/375, angemeldet: 50 Läufe, einziger Treffer die Wortmarke bei 1280 px (25 ×, OF-02) |
| AK-29 | ✅ bestanden | 2720 Anfragen, vier Konten: Titel wartender Ideen nur beim Verfasser selbst |
| AK-30 | ✅ bestanden | 660 Aufrufe, 7260 Protokollzeilen: Titel, Beschreibungen, Verfasser 0; nur die eigene Kennung des angemeldeten Besuchers im `security`-Kanal (DEBUG, vorbestehend) |
| AK-31 | ✅ bestanden | `Qa16RoadmapIdeenTest::testAk31ZaehlaufrufNeuerPfadOhneAbfrageteilUndOhneNeuesFeld` am nachgebildeten Eingang, einzeln grün |
| AK-32 | ✅ bestanden | Netzwerkmitschnitt über alle Browserläufe: 0 fremde Hosts, Konsole ohne Fehler |
| AK-33 | ✅ bestanden | Wartende Ideen 101, 102, 105: Gast, Admin, unbestätigt → 404 ohne Titel; Verfasser → 200 |
| AK-34 | ✅ bestanden | Einreichung 6 und 7 → 429 mit Wartezeit; Zustimmung 61 abgewiesen mit Wartezeit |
| AK-35 | ✅ bestanden | Ideen `LIMIT 20`, Folgeseite `LIMIT 20 OFFSET 20`, Roadmap `LIMIT 10`, alte Adresse ohne Abfrage |
| AK-36 | ✅ bestanden | Datenexport auf `main` und Branch: gleiche Schlüsselmenge, `boardIdeas` wertgleich |
| AK-37 | ✅ bestanden | Roadmap, Liste, Einzelseite in 5 Sprachen ohne „Board“; Formular, Bestätigung und Mail über `testAk37…`/`testBf201…` |

## Edge Cases

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-01 | ✅ bestanden | `Qa16RoadmapIdeenTest::testEc01OhneFreigegebeneIdee` grün |
| EC-02 | ✅ bestanden | `/de/community/ideen/1-ganz-alt` → 301 → 200 |
| EC-03 | ❌ durchgefallen | Einfache Dublette 103: 301 → 302 → Original, zwei Sprünge. Verkettete Dublette (3→2→1): 301 → 302 → 302 → Original, **drei** — BUG-16 |
| EC-04 | ✅ bestanden | `/roadmap` mit `Accept-Language: fr` → `/fr/roadmap`; `/roadmap/ideen` ohne Sprache → 404 |
| EC-05 | ✅ bestanden | 320 px in fr und pt: kein Querscrollen, kein Reiter abgeschnitten |
| EC-06 | ✅ bestanden | `?status=planned&page=2` → 301 auf `/de/roadmap/ideen` |
| EC-07 | ✅ bestanden | Aktualitätshinweis je einmal auf Roadmap und Changelog, 0 auf Ideen und Einzelseite |

## Regression

Volle Testsuite: `php -d memory_limit=2G bin/phpunit` → 2961 Tests, 0 Fehlschläge, 36 übersprungen (Stand des Baus); mit den
drei neuen Reproduktionen und scharfem BF-208 **2964 / 0 / 34**. Letzter Bericht eines anderen Features (12): 2950 — nichts fehlt.

Berührt laut `git diff --name-only`: `BoardModerator`, `BoardController`, `AdminRestaurantController`,
`RestaurantApiController`, Kartenpartial, Einzelseite, `roadmap.lb.yaml`, Prüfläufe von 16 und 17. Keine Migration.

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 06 | Zusammenführen, Einzelseite, Karte | ✅ bestanden | Einreichen, Freigeben mit Mail, Zustimmen, Zusammenführen am Server; neue Befunde vorbestehend |
| 07 | Katalogtext lb | ✅ bestanden | Roadmap und Changelog zeilengleich zu `main` (de, lb, fr) |
| B20 | Seitenzahl der Verwaltungsliste | ✅ bestanden | Liste und Suche zeilengleich zu `main` |
| B23 | Seitenzahl der API | ✅ bestanden | Vier Listenabfragen wortgleich zu `main` |
| 10 | Abhängigkeit | ✅ bestanden | AK-25, AK-26 |
| 11 | Abhängigkeit | ✅ bestanden | AK-31 |
| 02 | Überschriftenebene | ✅ bestanden | AK-08, AK-09, AK-28 |
| B24 | Katalogänderung | ✅ bestanden | AK-27, `CatalogueCompletenessTest` in der Suite |

## Sicherheitsprüfung

Aktiv angegriffen, nicht nur gelesen. Grundlage: `~/.claude/sdd/sicherheit.md`.

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Zugriff auf fremde ID (IDOR) | bestanden (Rest: BUG-15) | Lesend AK-29/AK-33; Zustimmen auf wartende Ideen → 404 ohne `Location`; fremdes Zurückziehen → 403, Zeile bleibt |
| Zugriffsregeln serverseitig | bestanden | Verwaltung und Zusammenführen als gewöhnliches Konto → 403, Formular als Gast → Anmeldung, alter Schreibweg → 405 |
| Rate Limit greift | bestanden | AK-34, am Konto |
| Eingaben | bestanden (BUG-14) | Riesige, negative und falsche Seitenzahlen, Skript- und SQL-Zeichen, 10 000 Zeichen, Emoji im Titelteil: 200, 400 oder 404, nichts unkodiert ausgegeben, kein 500 |
| PII in Logs | bestanden | AK-30 |
| PII an externe Dienste | bestanden | AK-31, AK-32; Freigabe-Mail trägt Titel und Link der eigenen Idee (Ausnahme BUG-15) |
| Geheimnisse im Repository | bestanden | Muster (`sk_live_`, `xkeysib-`, `PRIVATE KEY`) in den Änderungen: 0 Treffer |
| Löschen | trifft nicht zu | Kein neues Feld, keine Migration; Datenexport unverändert (AK-36) |

## Fehler

### BUG-13 / BF-257 · Stimme landet an einer zusammengeführten Dublette — mittel, vorbestehend (06)

**Betrifft:** 06/EC-06 („in keinem Fall an einer Idee, die niemand mehr sieht“); kein Kriterium von 16.
**Reproduktion:**
1. Als user@ die Einzelseite einer veröffentlichten Idee öffnen.
2. Als Admin diese Idee in eine andere veröffentlichte zusammenführen.
3. Im offenen Fenster auf „Zustimmen“ klicken.
**Erwartet:** Die Stimme zählt am Original oder wird verworfen.
**Tatsächlich:** 302 zum Original; `board_vote` hat eine Zeile an der Dublette, keine am Original. Auf `main` ebenso.
**Ort:** `src/Controller/BoardController.php:227` — `vote()` prüft `isPublished()`, nicht `getDuplicateOf()`
**Vorschlag:** In `vote()` bei einer Dublette auf das Original weiterleiten, ohne zu zählen.
**Prüflauf:** `Qa16NachpruefungTest::testBf257…` (scharf mit `QA16_REPRO=1`: rot)

**Behebungsvermerk 2026-12-26 (`/sdd-build 16`):** `vote()` leitet bei jeder Dublette weiter, ohne zu zählen und ohne den Deckel zu belasten. `testBf257StimmeLandetNicht…` (scharf, geschärft) und `testBf257DubletteMitWartendemOriginal…` (neu), beide vorher rot.

### BUG-14 / BF-258 · Zusammenführen ohne gewähltes Ziel endet auf einer 400-Fehlerseite — niedrig, vorbestehend (06)

**Betrifft:** Verwaltung des Boards; kein Kriterium von 16.
**Reproduktion:** `/de/admin/ideen/<Nummer>` öffnen, die Auswahl unverändert lassen, „Als Dublette zusammenführen“ klicken.
**Erwartet:** Rückkehr zur Idee mit „Die Zusammenführung war nicht möglich.“
**Tatsächlich:** HTTP 400, `Input value "target" cannot be converted to "int"`. Auf `main` ebenso.
**Ort:** `src/Controller/AdminBoardController.php:147`; Auswahlfeld ohne `required` in `templates/admin/board/show.html.twig:83`
**Vorschlag:** Feld `required` setzen und den leeren Wert im Controller wie ein unbekanntes Ziel behandeln.
**Prüflauf:** `Qa16NachpruefungTest::testBf258…` (scharf: rot)

**Behebungsvermerk 2026-12-26 (`/sdd-build 16`):** Auswahlfeld `required`; leere, nicht numerische und zu große Werte ergeben die Meldung. `testBf258ZusammenfuehrenOhneZiel…` (scharf, fünf Werte), vorher rot.

### BUG-15 / BF-259 · Freigabe-Mail nennt ein wartendes Original — niedrig, nur Altbestand

**Betrifft:** Rest von BF-209, Spec H·3 („eine wartende Idee sieht nur ihr Verfasser“).
**Reproduktion:** Eine wartende Dublette, deren `duplicate_of_id` auf eine wartende Idee zeigt, im Admin freigeben; Mail lesen.
**Erwartet:** Titel und Link der eigenen Idee.
**Tatsächlich:** Titel „Zebrafink Wartend“ und Link `/de/roadmap/ideen/101-zebrafink-wartend` des wartenden Originals.
**Ort:** `src/Board/BoardNotifier.php:61` — `getDuplicateOf() ?? $idea` ohne `isPublished()`
**Vorschlag:** Das Original nur verwenden, wenn es veröffentlicht ist, sonst die eigene Idee.
**Einordnung:** Neu kann die Lage nicht mehr entstehen, weil `merge()` ein wartendes Ziel ablehnt.
**Prüflauf:** `Qa16NachpruefungTest::testBf259…` (scharf: rot)

**Behebungsvermerk 2026-12-26 (`/sdd-build 16`):** Die Mail nennt nur ein veröffentlichtes Original, sonst die eigene Idee. `testBf259FreigabeMailNenntKeinWartendes…` (scharf) und `testBf259FreigabeMailNenntDasVeroeffentlichte…` (neu), beide vorher rot.

### BUG-16 / BF-260 · Verkettete Dubletten brauchen drei Sprünge — niedrig, vorbestehend (06)

**Betrifft:** EC-03 („höchstens **zwei** Sprünge“).
**Reproduktion:**
1. Drei veröffentlichte Ideen A, B, C. Als Admin A in B zusammenführen, danach B in C.
2. Als Gast `/de/community/ideen/<Nummer A>-<Titel>` öffnen.
**Erwartet:** höchstens zwei Weiterleitungen bis C.
**Tatsächlich:** 301 → `/de/roadmap/ideen/3-gamma-kette`, 302 → `2-beta-mitte`, 302 → `1-alpha-original`, 200. Das Ziel stimmt; jede
weitere Zusammenführung hängt einen Sprung an.
**Ort:** `src/Board/BoardModerator.php:158` — `merge()` lässt Dubletten, die schon auf `$duplicate` zeigen, dort stehen. Die
Bedingung fehlt auf `main` ebenso (im Quelltext verglichen, dort nicht ausgeführt).
**Vorschlag:** In `merge()` alle Dubletten von `$duplicate` auf `$original` umhängen; bestehende Ketten einmalig auflösen.
**Prüflauf:** `Qa16NachpruefungTest::testBf260…` (scharf: rot)

**Behebungsvermerk 2026-12-26 (`/sdd-build 16`):** `merge()` hängt vorhandene Dubletten um, `show()` leitet auf das letzte veröffentlichte Original (`BoardIdea::getPublishedOriginal()`). `testBf260VerketteteDublette…` (scharf), `testBf260BestehendeKette…` und `BoardIdeaOriginalTest` (neu), alle vorher rot.

## Code-Review

`code-reviewer`-Agent über die Änderungen, nur lesend und ohne `git diff` (er hatte keine Shell und las den aktuellen
Stand). Kein Fehler in den Änderungen selbst. Seine beiden Hinweise am Rand sind am Server nachgestellt und bestätigt:
BUG-13 und BUG-15.

## Hinweise (keine Befunde)

- **Wartezeit „61 Minuten“:** Beim Einreichen nennt die Meldung direkt nach dem Ausschöpfen 61 statt 60 Minuten
  (Aufrunden). `wartezeitInMinuten()` ist von diesem Auftrag nicht geändert. Kosmetik.
- **Auswahl beim Zusammenführen** bietet auch bereits zusammengeführte Ideen an; die Aktion wird dann mit Meldung abgelehnt.
- **`meta.page` der API** nennt bei riesigen Werten die geklemmte Zahl, nicht die angefragte — so im Abschlussbericht angenommen.
- **`lint:container`** ist hier nicht gelaufen (laut früheren Berichten vorbestehend rot). `lint:twig` und `lint:yaml` grün.

## Neue Tests

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Functional/Controller/Qa16NachpruefungTest.php` | `testBf257StimmeLandetNichtAnEinerZusammengefuehrtenDublette` | BF-257, übersprungen bis zur Behebung |
| | `testBf258ZusammenfuehrenOhneZielIstKeineFehlerseite` | BF-258, übersprungen |
| | `testBf259FreigabeMailNenntKeinWartendesOriginal` | BF-259, übersprungen |
| | `testBf260VerketteteDubletteBrauchtHoechstensZweiSpruenge` | BF-260 / EC-03, übersprungen |
| | `testBf208…` (5 Sprachen) | läuft jetzt immer mit |

## Nächster Schritt

**`/sdd-deploy 16`** — Status `approved`. Sollen BF-257 bis BF-260 vorher behoben werden: `/sdd-klaeren 16`, danach
`/sdd-build 16` und `/sdd-qa 16`.
