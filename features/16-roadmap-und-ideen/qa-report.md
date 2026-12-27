# 16 · Roadmap und Ideen in einem Bereich — Testbericht

Stand: 2026-12-27 · **Fünfter Durchlauf** (nach dem Fehlerauftrag zu BF-261 bis BF-263) · Geprüft gegen `spec.md` in der
Fassung vom 2026-12-26 (AK-01 bis AK-37, EC-01 bis EC-07) und 06/AK-36 in der Fassung vom 2026-12-27 · in eigener Session, ohne
Bauverlauf · Vorstufe `building`, Abschlussbericht vom 2026-12-27 als Suchliste gelesen. Der vierte Durchlauf samt
Behebungsvermerken: `qa/16/qa-report-vierter-durchlauf-2026-12-27.md`.

**Prüfumgebung.** Wegwerf-Klone des Branchs (`44b66fe`) und von `main` (`7736a6f`), beide als gebautes Produktions-Image
(PHP 8.4.29, `prod`) auf derselben eigenen MySQL 8.0, Mails über einen eigenen Worker nach Mailpit. Browser: Chromium headless
über Playwright, axe-core. Dev-Datenbank blieb unberührt, Container und Images sind wieder weg.

## Fazit

**Production-ready: ja**

Alle 37 Kriterien und alle sieben Randfälle sind bestanden. BF-261, BF-262 und BF-263 sind behoben:

- **BF-263:** Der Verfasser einer wartenden Idee bekommt beim Zusammenführen genau eine Mail in seiner Sprache, mit Titel und
  Link des Originals.
- **BF-262:** Bei gleichzeitigen Anfragen landet keine Stimme mehr an der Dublette (0 von 150 Runden, `main` 36 von 60).
- **BF-261:** Der Prüflauf von Feature 17 ist mit den heiklen Listennummern grün.

Offen ist ein neuer Befund, vorbestehend und nicht blockierend:

- **BUG-20 / BF-264 (niedrig)** — Eine schon zusammengeführte Idee lässt sich aus einem noch offenen Verwaltungsfenster
  freigeben, ablehnen oder ein zweites Mal zusammenführen. Der Admin liest eine falsche Erfolgsmeldung.

**Vorbehalte.** AK-06: Belegt ist `aria-current="page"` im Dokument; eine Screenreader-Ausgabe wurde nicht abgehört. AK-28:
Gezählt sind die Verstöße von axe, die Rubrik „incomplete“ wurde in diesem Durchlauf nicht ausgewertet. An den geprüften Seiten
hat der Fehlerauftrag nichts geändert, seine einzige neue Vorlage ist eine Mail.

| | Anzahl |
|---|---|
| Akzeptanzkriterien geprüft | 37 von 37 |
| davon bestanden | 37 |
| davon durchgefallen | 0 |
| **nicht prüfbar** | 0 (AK-06, AK-28 mit Vorbehalt) |
| Edge Cases belegt | 7 von 7, alle bestanden |
| Nachprüfung früherer Befunde | 3 von 3 behoben |
| Tests neu geschrieben | 7 Fälle (3 übersprungen, Reproduktion BF-264) |
| Volle Suite gelaufen | 2999 Tests, 0 Fehlschläge, 34 übersprungen (ohne die neuen: 2992 / 0 / 31) |
| Regression: berührte Features | 9, davon Hauptweg bestanden 9 |

## Nachprüfung der früheren Befunde

| BF | Ergebnis | Nachweis |
|---|---|---|
| BF-261 | ✅ behoben | `testAk53FremdeListe…` mit `AUTO_INCREMENT` 20, 22 und 200: je 3 von 3 grün |
| BF-262 | ✅ behoben | 150 Runden mit 0–10 ms Abstand: 0 an der Dublette, 94 am Original, 56 verworfen, kein Fehler. 40 gegenläufige Zusammenführungen: je genau eine Dublette, keine Verklemmung. Doppelklick, drei Konten gleichzeitig und Zurückziehen neben Zusammenführen: ohne Fehler |
| BF-263 | ✅ behoben | Über das Formular der Verwaltung, fünf Sprachen: je eine Mail, der Link antwortet mit 200, kein Beschreibungstext (`QA5-BF-263-mail-de.png`). Keine Mail bei veröffentlichter Dublette, ohne Verfasser und bei abgewiesener Zusammenführung |

Gegenproben: Acht Teile der Reparatur einzeln zurückgenommen, sechs färben den Bestand rot. Zwei blieben grün: die Sperre selbst
und die Bedingung `notifiedAt IS NULL`. Beide halten jetzt neue Prüfläufe fest (siehe *Neue Tests*).

## Akzeptanzkriterien im Einzelnen

Messwerte: `qa/16/QA5-messwerte.txt`.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01 | ✅ bestanden | 11 Seiten × 5 Sprachen: genau ein Bereichslink, Ziel `/<Sprache>/roadmap`; Gruppe „Mitmachen“ auf der deutschen Startseite gelesen, Fußzeile sonst gleich zu `main` |
| AK-02 | ✅ bestanden | Dieselben 55 Fußzeilen: kein zweiter Verweis, keine alte Beschriftung |
| AK-03 | ✅ bestanden | Ein Rückmeldeweg, ohne `target` (Kontaktzeile nach OF-03 nicht gezählt) |
| AK-04 | ✅ bestanden | Anonym, 3 Reiter × 5 Sprachen: 15 × 200, kein Anmeldefeld |
| AK-05 | ✅ bestanden | Reiter und Reihenfolge gleich (20 von 20); Lage auf vier Seitenarten identisch, 5 Sprachen × 3 Breiten, mit und ohne Banner (30 von 30) |
| AK-06 | ✅ bestanden (Vorbehalt) | Genau ein `aria-current="page"`, Einzelseite „Ideen“ (20 von 20); aktiver Reiter mit Unterstrich |
| AK-07 | ✅ bestanden | Ohne JavaScript 60 von 60 Klicks am Ziel, mit JavaScript drei Turbo-Wechsel ohne Neuladen |
| AK-08 | ✅ bestanden | 320 px, 4 Seitenarten × 5 Sprachen, mit und ohne Banner: kein Querscrollen, Reiter ≥ 44 × 44 px (40 von 40) |
| AK-09 | ✅ bestanden | Knopf und drei Reiter in Folge, je 2 px durchgehend, am Knopf weiß auf dem Band (15 von 15); Enter löst aus |
| AK-10 | ✅ bestanden | 1280 und 375 × 800, mit und ohne Banner: 60 von 60 frei sichtbar |
| AK-11 | ✅ bestanden | „In Arbeit“, 5 Sprachen, zwei Breiten, mit und ohne Banner: 20 von 20 frei |
| AK-12 | ✅ bestanden | Über den Knopf und das echte Anmeldeformular: bestätigt → Einreichformular, unbestätigt → Hinweis unter `/verify` (10 von 10) |
| AK-13 | ✅ bestanden | Drei verschiedene Titel je Sprache, je Seite eine `h1`, Ebenen lückenlos (20 von 20) |
| AK-14 | ✅ bestanden | Drei Spalten, zehn Community-Ideen, „Bewusst nicht gebaut“, kein „Weiterlesen“; gleich zu `main` |
| AK-15 | ✅ bestanden | 50 Ideenverweise: 200 ohne Weiterleitung |
| AK-16 | ✅ bestanden | Verweis auf `?status=planned`, Ziel zeigt alle zwölf geplanten Ideen (5 von 5) |
| AK-17 | ✅ bestanden | Liste, Folgeseite, Sortierung und zwei Filter, als Gast und angemeldet, 5 Sprachen: 0 Abweichungen zu `main` |
| AK-18 | ✅ bestanden | `/<Sprache>/roadmap/ideen/1-qa16e-idee-1` → 200 mit Bereichskopf (5 von 5) |
| AK-19 | ✅ bestanden | Fünf Einreichungen im Browser → `/eingereicht`, alle wartend; Formular und Bestätigung verweisen auf `/de/roadmap/ideen` |
| AK-20 | ✅ bestanden | Zustimmen (de, pt) und Zurückziehen landen unter `/…/roadmap/ideen` |
| AK-21 | ✅ bestanden | 3 alte Adressen × 5 Sprachen: 15 × 301 in dieselbe Sprache |
| AK-22 | ✅ bestanden | Alter Mail-Link, 5 Sprachen: 301 → 200 |
| AK-23 | ✅ bestanden | Fünf Freigaben und eine Ablehnung in Mailpit: Link unter `/…/roadmap/ideen/…`. Für reine Statuswechsel gibt es keine Mail (06/AK-38) |
| AK-24 | ✅ bestanden | 12 Angriffsadressen: 301 auf feste Pfade, 404 oder 400; kein fremdes Ziel |
| AK-25 | ✅ bestanden | Sitemap: je Sprache einmal Ideen, Roadmap, Changelog; `community/ideen` 0 × |
| AK-26 | ✅ bestanden | 5 Sprachen × 5 Parametersätze: canonical und Sprachverweise stimmen, `page=2` bleibt (25 von 25) |
| AK-27 | ✅ bestanden | 4 Seitenarten × 5 Sprachen: kein roher Schlüssel in Text und Attributen; Vollständigkeit der Kataloge über `CatalogueCompletenessTest` |
| AK-28 | ✅ bestanden (Vorbehalt) | axe, 6 Seitenarten × 5 Sprachen × 1280/375, angemeldet: 60 Läufe, einziger Treffer die Wortmarke (OF-02) |
| AK-29 | ✅ bestanden | 350 Anfragen, vier Konten und Gast: kein Titel einer wartenden Idee in Text oder Kopfzeilen |
| AK-30 | ✅ bestanden | 600 Aufrufe, 6006 Protokollzeilen des Produktions-Images: Titel, Texte, Namen, Adressen 0 |
| AK-31 | ✅ bestanden | `Qa16RoadmapIdeenTest::testAk31…` am nachgebildeten Eingang |
| AK-32 | ✅ bestanden | Netzwerkmitschnitt der Browserläufe: 0 fremde Hosts, Konsole ohne Fehler |
| AK-33 | ✅ bestanden | Wartende Ideen 101, 102, 105: nur der Verfasser bekommt 200, sonst 404 (75 von 75) |
| AK-34 | ✅ bestanden | Einreichung 6 und 7 → 429 mit Wartezeit; nach genau 60 gezählten Zustimmungen abgewiesen, mit Wartezeit |
| AK-35 | ✅ bestanden | Abfragen: Ideen `LIMIT 20`, Roadmap `LIMIT 10` |
| AK-36 | ✅ bestanden | Datenexport auf `main` und Branch: gleiche Schlüssel, gleiche Felder je Idee |
| AK-37 | ✅ bestanden | Roadmap, Liste, Einzelseite in 5 Sprachen ohne „Board“; Formular, Bestätigung, Mail über `testAk37…`/`testBf201…` |

## Edge Cases

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-01 | ✅ bestanden | `Qa16RoadmapIdeenTest::testEc01OhneFreigegebeneIdee` |
| EC-02 | ✅ bestanden | `/<Sprache>/community/ideen/1-ganz-alter-titel` → 301 → 200 |
| EC-03 | ✅ bestanden | Einfache Dublette und drei Glieder einer Altkette × 5 Sprachen: höchstens zwei Sprünge, Ziel ist das Original (20 von 20) |
| EC-04 | ✅ bestanden | `/roadmap` mit `Accept-Language: fr` → `/fr/roadmap`; `/roadmap/ideen` ohne Sprache → 404 |
| EC-05 | ✅ bestanden | 320 px, alle fünf Sprachen: kein Querscrollen, kein Reiter abgeschnitten |
| EC-06 | ✅ bestanden | `?status=planned&page=2` → 301 → 200 |
| EC-07 | ✅ bestanden | „Stand:“ auf Roadmap und Changelog, nicht auf Ideen und Einzelseite |

## Regression

Volle Testsuite: `php -d memory_limit=2G bin/phpunit` → 2992 Tests, 0 Fehlschläge, 31 übersprungen; mit den neuen Fällen
2999 / 0 / 34. Letzter Bericht: 2978, nichts fehlt.

Berührt laut `git diff main...HEAD`: `BoardIdea`, `BoardIdeaRepository`, `BoardModerator`, `BoardNotifier`, `BoardVoteService`, beide
Board-Controller, `AdminRestaurantController`, `RestaurantApiController`, Kartenpartial, Einzelseite, Mailvorlage, Kataloge,
Prüfläufe von 16 und 17. Keine Migration. 126 Seiten gegen `main` verglichen: Es weichen nur die Überschriftenebene der
Einzelseite (BF-207) und das Pflichtfeld in der Verwaltung (BF-258) ab.

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 06 | Zustimmen, Zusammenführen, beide Mails | ✅ bestanden | Einreichen, Freigeben, Ablehnen, Zustimmen, Zurückziehen, Zusammenführen am Server; Stimmen addieren sich, Doppelte zählen einmal (06/AK-34) |
| 07 | Katalogtext lb | ✅ bestanden | Roadmap und Changelog gleich zu `main`; OF-04 mit elf geplanten Ideen gelesen |
| B20 | Seitenzahl der Verwaltungsliste | ✅ bestanden | Liste gleich zu `main`, riesige Seitenzahl 404 |
| B23 | Seitenzahl der API | ✅ bestanden | Drei Listenabfragen gleich zu `main`, riesige Seitenzahl 200 |
| 17 | Nur Prüfläufe geändert | ✅ bestanden | Suite, BF-261 |
| 10, 11 | Abhängigkeit | ✅ bestanden | AK-25, AK-26, AK-31 |
| 02, B24 | Abhängigkeit | ✅ bestanden | AK-08, AK-09, AK-27, AK-28 |

## Sicherheitsprüfung

Aktiv angegriffen, nicht nur gelesen. Grundlage: `~/.claude/sdd/sicherheit.md`.

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Zugriff auf fremde ID (IDOR) | bestanden | AK-29, AK-33; Zustimmen auf wartende Ideen → 404 ohne `Location`; fremdes Zurückziehen → 403 |
| Zugriffsregeln serverseitig | bestanden | Sechs Verwaltungshandlungen als Konto → 403, als Gast → Anmeldung (12 von 12); falsches Token ändert nichts |
| Rate Limit greift | bestanden | AK-34, am Konto; Verwaltungsdeckel griff beim Dauerlauf ebenfalls (429) |
| Eingaben | bestanden | Leer, ein Zeichen, 10 000 Zeichen, Emoji, SQL, Skript, Pfad: 422; ein gültig langer Beitrag mit Skript steht in Seite, Verwaltung und beiden Mails als Text. 12 Pfade und Seitenzahlen: kein 5xx |
| PII in Logs | bestanden | AK-30 |
| PII an externe Dienste | bestanden | AK-31, AK-32; die neue Mail nennt nur Titel und Link des veröffentlichten Originals |
| Geheimnisse im Repository | bestanden | Muster in den Änderungen: 0 echte Treffer (zwei Zeilen früherer Berichte nennen die Muster selbst) |
| Löschen | trifft nicht zu | Kein neues Feld, keine Migration; Datenexport unverändert |

## Fehler

### BUG-20 / BF-264 · Zusammengeführte Idee lässt sich noch freigeben, ablehnen oder erneut zusammenführen — niedrig, vorbestehend (06)

**Betrifft:** 06/AK-36 und 06/AK-71; kein Kriterium von 16.
**Reproduktion:**
1. Als Admin `/de/admin/ideen/<Nummer>` einer wartenden Idee in zwei Fenstern öffnen.
2. Im ersten Fenster als Dublette zusammenführen.
3. Im zweiten „Freigeben“ klicken.
**Erwartet:** Eine Meldung, dass die Idee schon zusammengeführt ist; nichts ändert sich.
**Tatsächlich:** „Die Idee steht jetzt öffentlich unter „Ideen““ (`QA5-BF-264-falsche-erfolgsmeldung.png`). Sie steht in keiner
Liste, ihre Adresse führt weiter zum Original, und löschen lässt sie sich nicht mehr. Drei Varianten derselben Lücke:
- **Ablehnen** meldet ebenfalls Erfolg, die Begründung liest niemand.
- **Ein zweites Zusammenführen** mit anderem Ziel gelingt: Die Idee zeigt auf das neue, ihre Stimmen und die Mail an den Verfasser
  gehören zum alten.
- **Gleichzeitig** freigegeben und zusammengeführt, bekommt der Verfasser zwar genau eine Mail, aber oft die falsche: 40 von 60 Runden
  „Deine Idee ist jetzt öffentlich“.

Auf `main` ebenso; falsche Angaben in der Zusammenführungs-Mail gibt es erst, seit es sie gibt.
**Ort:** `src/Board/BoardModerator.php` — `publish()` und `decline()` fragen nur `isPublished()` und laufen ohne Sperre,
`zusammenfuehren()` prüft nur das Ziel auf `getDuplicateOf()`. `templates/admin/board/show.html.twig` bietet die Formulare auch an
einer Dublette an und nennt ihr Original nicht.
**Vorschlag:** Alle drei Handlungen unter `lockFresh()` ausführen und eine Dublette abweisen; ihre Verwaltungsseite nennt statt der
Formulare das Original.
**Einordnung:** Braucht zwei Fenster, die Zurück-Taste oder die von Hand eingegebene Adresse. Es fließen keine Daten ab.
**Prüflauf:** `Qa16FuenfterDurchlaufTest::testBf264…` (drei Fälle, scharf mit `QA16_REPRO=1`: rot)

## Code-Review

`code-reviewer`-Agent über die Änderungen, nur lesend. Kein kritischer Fund, kein Leck über wartende Ideen. Seine drei Punkte sind am
Server nachgestellt und haben dieselbe Ursache: BUG-20.

## Hinweise (keine Befunde)

- **Der Prüflauf `testAk36VeralteterStandSchicktKeineZweiteMail` war aus dem falschen Grund grün:** Er setzt `notified_at` auf `NOW()`.
  In derselben Sekunde ändert die Belegung nichts, MySQL meldet null Zeilen, und die Bedingung `IS NULL` wird nie gebraucht. Der neue
  Fall nimmt einen alten Zeitpunkt. Der Produktivcode ist richtig.
- **Kein Nachversand:** Wer vor diesem Stand zusammengeführt wurde, erfährt weiterhin nichts. Als Annahme im Abschlussbericht genannt.
- **Knopf ohne Wirkung, nur Altbestand:** Auf einer Dublette mit wartendem Original steht „Zustimmen“, der Klick tut nichts. Aus dem
  vierten Durchlauf, unverändert.
- `lint:twig`, `lint:yaml` und `lint:container` sind grün.

## Neue Tests

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Functional/Controller/Qa16FuenfterDurchlaufTest.php` | `testBf262ErsteAbfrageDerTransaktionSperrtDieIdee` (2) | BF-262: die Sperre selbst, ohne sie rot |
| | `testAk36FrueherVerschickteNachrichtGehtNichtNocheinmalHinaus` | 06/AK-36, AK-38: ohne `notifiedAt IS NULL` rot |
| | `testZusammenfuehrenEinerInzwischenGeloeschtenIdeeScheitertOhneMail` | Zurückziehen neben Zusammenführen |
| | `testBf264…` (3) | BF-264, übersprungen bis zur Behebung |

## Nächster Schritt

**`/sdd-deploy 16`** — Status `approved`. BF-264 blockiert nicht. Soll er vorher behoben werden: `/sdd-klaeren 16` zur Freigabe, dann
`/sdd-build 16` und `/sdd-qa 16`.
