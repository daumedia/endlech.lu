# 16 · Roadmap und Ideen in einem Bereich — Testbericht

Stand: 2026-12-27 · **Vierter Durchlauf** (nach dem Fehlerauftrag zu BF-257 bis BF-260) · Geprüft gegen `spec.md` in der
Fassung vom 2026-12-26 (AK-01 bis AK-37, EC-01 bis EC-07) · in eigener Session, ohne Bauverlauf · Vorstufe `building`,
Abschlussbericht vom 2026-12-26 als Suchliste gelesen. Der dritte Durchlauf samt Behebungsvermerken:
`qa/16/qa-report-dritter-durchlauf-2026-12-26.md`.

**Prüfumgebung.** Wegwerf-Klon des Branchs `fix/16-restbefunde` samt uncommitteter Änderungen, ein zweiter von `main`
(`7736a6f`), eigene MySQL 8.0, eigenes Mailpit. Die Kriterien liefen gegen das **gebaute Produktions-Image** (Stage
`runtime`, PHP 8.4.29, `prod`), der Vergleich mit `main` im Modus `dev` auf derselben Datenbank. Browser: Chromium headless
über Playwright, axe-core. Dev-Datenbank und Arbeitskopie blieben unberührt, Server und Container sind wieder weg.

## Fazit

**Production-ready: ja**

Alle 37 Kriterien und alle sieben Randfälle sind bestanden, EC-03 erstmals auch bei Ketten. BF-258, BF-259 und BF-260 sind
behoben, BF-257 im gemeldeten Ablauf (Seite offen, Admin führt zusammen, dann Klick). Jede Reparatur ist mit einer Gegenprobe
belegt: einzeln zurückgenommen, wird mindestens ein Prüflauf rot. Gegen `main` weicht der Inhalt der öffentlichen Seiten nur
in der Überschriftenebene der Einzelseite ab (BF-207).

Offen sind drei neue Befunde, alle vorbestehend, keiner blockiert:

- **BUG-17 / BF-263 (mittel, Entscheidung nötig)** — Führt der Admin eine noch **wartende** Idee zusammen, erfährt ihr
  Verfasser nie etwas: keine Mail, die Idee verschwindet aus der Verwaltung.
- **BUG-18 / BF-262 (niedrig)** — Rest von BF-257: Treffen Zustimmung und Zusammenführung im selben Augenblick ein, landet die
  Stimme weiter an der Dublette (43 von 150 Runden mit gleichzeitigen Anfragen).
- **BUG-19 / BF-261 (niedrig, nur Prüflauf)** — Ein Test von Feature 17 wird rot, wenn die Liste zufällig eine Nummer wie 20
  oder 22 bekommt. Der Produktivcode ist nicht betroffen.

**Vorbehalt zu AK-06:** Belegt ist `aria-current="page"` im Dokument; eine Screenreader-Ausgabe wurde nicht abgehört.

| | Anzahl |
|---|---|
| Akzeptanzkriterien geprüft | 37 von 37 |
| davon bestanden | 37 |
| davon durchgefallen | 0 |
| **nicht prüfbar** | 0 (AK-06 mit Vorbehalt) |
| Edge Cases belegt | 7 von 7, alle bestanden |
| Nachprüfung früherer Befunde | 4 von 4 behoben, bei BF-257 mit Rest (BF-262) |
| Tests neu geschrieben | 2 (einer übersprungen, Reproduktion BF-262) |
| Volle Suite gelaufen | 2978 Tests, 0 Fehlschläge, 32 übersprungen (in Projektreihenfolge ohne die zwei neuen: 2976 / 0 / 31) |
| Regression: berührte Features | 9, davon Hauptweg bestanden 9 |

## Nachprüfung der früheren Befunde

| BF | Ergebnis | Nachweis |
|---|---|---|
| BF-257 | ✅ behoben, Rest BF-262 | Im Browser: Einzelseite offen, Admin führt zusammen, Klick → Original, 0 Stimmen an beiden (`QA4-BF-257-nach-klick.png`); zweiter Klick zählt am Original. Ebenso aus der Liste. Bei wartendem Original bleibt der Nutzer auf der Dublette, kein fremder Titelteil. Dubletten verbrauchen kein Kontingent: Der Deckel griff nach genau 60 gezählten Zustimmungen |
| BF-258 | ✅ behoben | 17 unbrauchbare Ziele (leer, fehlend, Buchstaben, negativ, 20 Ziffern, Zeilenumbruch, SQL, wartend, Dublette, die Idee selbst): je Meldung, nichts geändert. Der Browser hält die leere Auswahl an (`QA4-BF-258-pflichtfeld.png`) |
| BF-259 | ✅ behoben | Freigabe einer Dublette mit wartendem Original: Mail nennt nur die eigene Idee. Gegenstück: Kette mit veröffentlichtem Ende → Mail nennt das Ende |
| BF-260 | ✅ behoben | Drei Zusammenführungen nacheinander: alle Zeilen zeigen aufs Ende, 15 alte Adressen mit genau zwei Sprüngen. Altkette mit vier Gliedern ebenso, auch nach einer weiteren Zusammenführung. Ein Kreis in der Datenbank ergibt 200 statt einer Endlosschleife |

Gegenproben (je Reparatur einzeln zurückgenommen): 8 von 8 rot. Die Ergebnisse gelten auch unter PHP 8.4, dort lief die
Kettenauflösung über nachgeladene Doctrine-Objekte.

## Akzeptanzkriterien im Einzelnen

Messwerte: `qa/16/QA4-messwerte.txt`.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01 | ✅ bestanden | 10 Seiten × 5 Sprachen: genau ein Bereichslink, Gruppe „Mitmachen“, Ziel `/<Sprache>/roadmap` |
| AK-02 | ✅ bestanden | Dieselben 50 Fußzeilen: kein zweiter Verweis, keine alte Beschriftung |
| AK-03 | ✅ bestanden | Ein Rückmeldeweg, ohne `target` (Kontaktzeile nach OF-03 nicht gezählt) |
| AK-04 | ✅ bestanden | Anonym, 3 Reiter × 5 Sprachen: 15 × 200, kein Anmeldefeld |
| AK-05 | ✅ bestanden | Name, Reiter, Reihenfolge gleich; Lage der Reiter auf vier Seitenarten identisch, 5 Sprachen × 3 Breiten, mit und ohne Banner (30 von 30) |
| AK-06 | ✅ bestanden (Vorbehalt) | Genau ein `aria-current="page"`, Einzelseite „Ideen“, aktiver Reiter mit Unterstrich (20 von 20) |
| AK-07 | ✅ bestanden | Ohne JavaScript 60 von 60 Klicks am Ziel, mit JavaScript drei Turbo-Wechsel ohne Neuladen |
| AK-08 | ✅ bestanden | 320 px, 4 Seitenarten × 5 Sprachen, mit und ohne Banner: kein Querscrollen, Reiter ≥ 44 × 44 px (40 von 40) |
| AK-09 | ✅ bestanden | Knopf und drei Reiter in Folge, je 2 px durchgehend, am Knopf weiß auf dem Band (15 von 15, `QA4-AK-09-knopf-fokus.png`); Enter löst aus |
| AK-10 | ✅ bestanden | 1280 und 375 × 800, mit und ohne Banner: 60 von 60 frei sichtbar |
| AK-11 | ✅ bestanden | „In Arbeit“, 5 Sprachen, zwei Breiten, mit und ohne Banner: 20 von 20 frei |
| AK-12 | ✅ bestanden | Über den Knopf und das echte Anmeldeformular: bestätigt → Einreichformular, unbestätigt → Hinweis unter `/verify` (10 von 10) |
| AK-13 | ✅ bestanden | Drei verschiedene Titel je Sprache, je Seite eine `h1`, Ebenen lückenlos (30 von 30) |
| AK-14 | ✅ bestanden | Drei Spalten, zehn Community-Ideen, „Bewusst nicht gebaut“, kein „Weiterlesen“; gleich zu `main` |
| AK-15 | ✅ bestanden | 50 Ideenverweise: 200 ohne Weiterleitung |
| AK-16 | ✅ bestanden | Verweis auf `?status=planned`, Ziel zeigt alle geplanten Ideen (10 von 10) |
| AK-17 | ✅ bestanden | Liste, Folgeseite, Sortierung und zwei Filter, als Gast und angemeldet, 5 Sprachen: 0 Abweichungen zu `main` |
| AK-18 | ✅ bestanden | `/<Sprache>/roadmap/ideen/1-qa16d-idee-1` → 200 mit Bereichskopf |
| AK-19 | ✅ bestanden | Fünf Einreichungen im Browser → `/eingereicht`, alle wartend; Formular und Bestätigung verweisen auf `/de/roadmap/ideen` |
| AK-20 | ✅ bestanden | Zustimmen (de, pt) und Zurückziehen landen unter `/…/roadmap/ideen` |
| AK-21 | ✅ bestanden | 3 alte Adressen × 5 Sprachen: 15 × 301 in dieselbe Sprache |
| AK-22 | ✅ bestanden | Alter Mail-Link, 5 Sprachen: 301 → 200 |
| AK-23 | ✅ bestanden | Zwei Freigaben in Mailpit: je genau ein Ziel unter `/…/roadmap/ideen/…` |
| AK-24 | ✅ bestanden | 11 Angriffsadressen: 301 auf feste Pfade, 404 oder 400; kein fremdes Ziel |
| AK-25 | ✅ bestanden | Sitemap: je Sprache einmal Ideen, Roadmap, Changelog; `community/ideen` 0 × |
| AK-26 | ✅ bestanden | 5 Sprachen × 5 Parametersätze: canonical und Sprachverweise stimmen, `page=2` bleibt (25 von 25) |
| AK-27 | ✅ bestanden | 4 Seitenarten × 5 Sprachen: übersetzt, kein roher Schlüssel in Text und Attributen |
| AK-28 | ✅ bestanden | axe, 5 Seitenarten und eine Dublette × 5 Sprachen × 1280/375, angemeldet: 60 Läufe, einziger Treffer die Wortmarke bei 1280 px (OF-02) |
| AK-29 | ✅ bestanden | 2240 Anfragen, vier Konten: Titel wartender Ideen nur beim Verfasser |
| AK-30 | ✅ bestanden | 600 Aufrufe, 6207 Protokollzeilen: Titel, Beschreibungen, Adressen 0; im Protokoll des Produktions-Images ebenso |
| AK-31 | ✅ bestanden | `Qa16RoadmapIdeenTest::testAk31…` am nachgebildeten Eingang |
| AK-32 | ✅ bestanden | Netzwerkmitschnitt aller Browserläufe: 0 fremde Hosts, Konsole ohne Fehler |
| AK-33 | ✅ bestanden | Wartende Ideen 101, 102, 105: nur der Verfasser bekommt 200, sonst 404 (60 von 60) |
| AK-34 | ✅ bestanden | Einreichung 6 und 7 → 429 mit Wartezeit; Zustimmung 61 abgewiesen mit Wartezeit |
| AK-35 | ✅ bestanden | Abfragen: Ideen `LIMIT 20`, Roadmap `LIMIT 10` |
| AK-36 | ✅ bestanden | Datenexport auf `main` und Branch: gleiche Schlüssel, gleiche Felder je Idee |
| AK-37 | ✅ bestanden | Roadmap, Liste, Einzelseite in 5 Sprachen ohne „Board“; Formular, Bestätigung, Mail über `testAk37…`/`testBf201…` |

## Edge Cases

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-01 | ✅ bestanden | `Qa16RoadmapIdeenTest::testEc01OhneFreigegebeneIdee` |
| EC-02 | ✅ bestanden | `/<Sprache>/community/ideen/1-ganz-alt` → 301 → 200 |
| EC-03 | ✅ bestanden | Einfache Dublette und drei Glieder einer Altkette × 5 Sprachen: höchstens zwei Sprünge, Ziel ist das Original (20 von 20); neue Ketten 15 von 15 |
| EC-04 | ✅ bestanden | `/roadmap` mit `Accept-Language: fr` → `/fr/roadmap`; `/roadmap/ideen` ohne Sprache → 404 |
| EC-05 | ✅ bestanden | 320 px, alle fünf Sprachen: kein Querscrollen, kein Reiter abgeschnitten |
| EC-06 | ✅ bestanden | `?status=planned&page=2` → 301 → 200 |
| EC-07 | ✅ bestanden | Aktualitätshinweis auf Roadmap und Changelog, nicht auf Ideen und Einzelseite |

## Regression

Volle Testsuite: `php -d memory_limit=2G bin/phpunit` → 2976 Tests, 0 Fehlschläge, 31 übersprungen; mit den beiden neuen
Fällen in acht Teilen 2978 / 0 / 32. Letzter Bericht: 2964, nichts fehlt.

Zwei Zwischenläufe waren rot, beide Ursachen sind geklärt. Einmal liefen durch meine Aufteilung Funktionstests vor den
Unit-Tests (`AssetUrlBuilderTest`, auf `main` ebenso; Hinweis unten). Einmal war es BF-261.

Berührt laut `git diff main`: `BoardIdea`, `BoardModerator`, `BoardNotifier`, beide Board-Controller,
`AdminRestaurantController`, `RestaurantApiController`, Kartenpartial, Einzelseite, `roadmap.lb.yaml`, Prüfläufe von 16 und 17.
Keine Migration.

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 06 | Zusammenführen, Zustimmen, Mail | ✅ bestanden | Einreichen, Freigeben, Zustimmen, Zusammenführen im Browser; Stimmen addieren sich, Doppelte zählen einmal (06/AK-34) |
| 07 | Katalogtext lb | ✅ bestanden | Roadmap und Changelog gleich zu `main` |
| B20 | Seitenzahl der Verwaltungsliste | ✅ bestanden | Liste gleich zu `main` |
| B23 | Seitenzahl der API | ✅ bestanden | Drei Listenabfragen gleich zu `main`, riesige Seitenzahl 200 statt 500 |
| 17 | Nur ein Prüflauf geändert | ✅ bestanden | Suite; BF-261 betrifft nur den Test |
| 10, 11 | Abhängigkeit | ✅ bestanden | AK-25, AK-26, AK-31 |
| 02, B24 | Abhängigkeit | ✅ bestanden | AK-08, AK-09, AK-27, AK-28 |

## Sicherheitsprüfung

Aktiv angegriffen, nicht nur gelesen. Grundlage: `~/.claude/sdd/sicherheit.md`.

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Zugriff auf fremde ID (IDOR) | bestanden | AK-29, AK-33; Zustimmen auf wartende Ideen → 404 ohne `Location`; fremdes Zurückziehen → 403 |
| Zugriffsregeln serverseitig | bestanden | Zusammenführen als gewöhnliches Konto → 403, als Gast → Anmeldung |
| Rate Limit greift | bestanden | AK-34, am Konto |
| Eingaben | bestanden | Leer, ein Zeichen, 10 000 Zeichen, Emoji, SQL, Skript, Pfad: 302 oder 422; 22 Pfade und Seitenzahlen: kein 5xx, nichts unkodiert |
| PII in Logs | bestanden | AK-30 |
| PII an externe Dienste | bestanden | AK-31, AK-32; Freigabe-Mail nennt kein wartendes Original mehr |
| Geheimnisse im Repository | bestanden | Muster in den Änderungen: 0 echte Treffer (zwei Zeilen früherer Berichte nennen die Muster selbst) |
| Löschen | trifft nicht zu | Kein neues Feld, keine Migration; Datenexport unverändert |

## Fehler

### BUG-17 / BF-263 · Zusammenführen einer wartenden Idee: der Verfasser erfährt nichts — mittel, vorbestehend (06)

**Betrifft:** 06/AK-36 (setzt voraus, dass der Verfasser benachrichtigt wird); kein Kriterium von 16.
**Reproduktion:**
1. Als user@ eine Idee einreichen, sie wartet.
2. Als Admin `/de/admin/ideen/<Nummer>` öffnen, eine veröffentlichte Idee wählen, „Als Dublette zusammenführen“.
3. `/de/admin/ideen` und das Postfach von user@ ansehen.
**Erwartet:** Der Verfasser bekommt eine Mail mit dem Link auf das Original.
**Tatsächlich:** Keine Mail, `published_at` und `notified_at` bleiben leer. Die Idee steht weder in der Warteschlange noch in
der Liste der veröffentlichten; „Veröffentlichen“ erreicht nur, wer die Adresse von Hand eingibt. Ruft der Verfasser seine
Idee auf, landet er ohne Erklärung beim Original. Auf `main` ebenso.
**Ort:** `src/Board/BoardModerator.php:160` — `merge()` benachrichtigt nicht; `BoardIdeaRepository.php:200` und `:212` nehmen
Dubletten aus der Warteschlange
**Vorschlag:** Entscheiden, was gelten soll. Naheliegend: `merge()` benachrichtigt den Verfasser einer wartenden Idee, die Mail
nennt schon heute das Original.
**Warum bisher nicht aufgefallen:** Die Prüfläufe zu AK-36 rufen `publish()` direkt und gehen damit einen Weg, den die
Oberfläche nach dem Zusammenführen nicht mehr anbietet.
> **Behoben im Bau 2026-12-27, wartet auf QA:** eigene Mail „Deine Idee gab es schon“ (`BoardNotifier::notifyMerged()`), 06/AK-36 neu
> gefasst. Prüflauf `BoardMergeNotificationTest` (über das Formular, fünf Sprachen).

### BUG-18 / BF-262 · Stimme landet bei gleichzeitiger Zusammenführung an der Dublette — niedrig, vorbestehend (06)

**Betrifft:** 06/EC-06, Rest von BF-257. Im Abschlussbericht als möglich genannt, hier nachgestellt.
**Reproduktion:** Je Runde eine neue Idee; Zustimmung (user@) und Zusammenführung (admin@) mit 0 bis 10 ms Abstand abschicken,
danach `board_vote` zählen.
**Erwartet:** Stimme am Original oder verworfen.
**Tatsächlich:** 43 von 150 an der Dublette, 57 am Original, 50 verworfen (`main`: 17 von 50 an der Dublette). Zurücknehmen
lässt sich eine solche Stimme nicht mehr.
**Ort:** `src/Controller/BoardController.php:231` prüft, `src/Board/BoardVoteService.php` speichert ohne Sperre
**Vorschlag:** Zustimmen und Zusammenführen sperren die Zeile der Idee und lesen `duplicate_of_id` unter der Sperre neu.
**Einordnung:** Beide Anfragen müssen binnen Millisekunden eintreffen; betroffen ist eine Stimme.
**Prüflauf:** `Qa16VierterDurchlaufTest::testBf262…` (scharf mit `QA16_REPRO=1`: rot)
> **Behoben im Bau 2026-12-27, wartet auf QA:** beide Wege sperren und lesen neu (`BoardIdeaRepository::lockFresh()`). Je 150 Runden mit
> 0–10 ms Abstand: vorher 43 an der Dublette, jetzt 0. Drei Prüfläufe `testBf262…`, nicht mehr übersprungen.

### BUG-19 / BF-261 · Prüflauf von Feature 17 wird je nach Listennummer rot — niedrig, vorbestehend (17, nur Test)

**Betrifft:** `SavedPagesTest::testAk53FremdeListeIstNichtGefundenWieEineUnbekannte`
**Reproduktion:** In der Test-Datenbank `ALTER TABLE saved_list AUTO_INCREMENT=20`, dann den Test laufen lassen.
**Erwartet:** grün
**Tatsächlich:** rot. `ohneNummer()` ersetzt die Listennummer überall in der Fehlerseite, auch in `2000/svg`, `222` oder
`1.2em`. Auf `main` mit 20, 21, 22 und 200 je rot; 24 der Nummern 1 bis 100 kommen als Ziffernfolge in der Seite vor. Die
Nummer wächst mit jedem Lauf auf derselben Test-Datenbank.
**Ort:** `tests/Functional/Saved/SavedPagesTest.php:338`
**Vorschlag:** Nur die Nummer im Pfad `/gespeichert/listen/<Nummer>` ersetzen oder der Liste eine hohe Nummer geben.
> **Behoben im Bau 2026-12-27, wartet auf QA:** Ersetzt wird nur im Pfad; der Prüflauf läuft fest mit 20, 22 und 200.

## Code-Review

`code-reviewer`-Agent über die Änderungen, nur lesend. Kein Fehler, den der Bau in neu erzeugte Daten einträgt. Sein Fund zur
wartenden Idee ist über die Oberfläche bestätigt: BUG-17. Sein zweiter steht unter den Hinweisen.

## Hinweise (keine Befunde)

- **Knopf ohne Wirkung, nur Altbestand:** Auf einer Dublette mit wartendem Original steht „Zustimmen“, der Klick tut nichts und
  sagt nichts. Als Annahme im Abschlussbericht genannt; neu kann die Lage nicht entstehen.
- **Kein Hinweis nach der Weiterleitung:** Wer bei BF-257 zum Original kommt, sieht dort 0 Zustimmungen und den Knopf, aber
  keine Erklärung. Ebenfalls eine genannte Annahme. Der Messauslöser zählt diesen Klick trotzdem als `zustimmung_gegeben`.
- **`target[]` als Liste** (nur von Hand gebaut, nur Admin) ergibt weiterhin 400.
- **`AssetUrlBuilderTest` hängt an der Reihenfolge:** Läuft vorher ein Funktionstest, scheitert er an „Untrusted Host“. In der
  Projektreihenfolge (Unit zuerst) tritt es nicht auf.
- `lint:twig`, `lint:yaml` und `lint:container` sind grün.

## Neue Tests

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Functional/Controller/Qa16VierterDurchlaufTest.php` | `testBf260AltketteFuehrtNachWeitererZusammenfuehrung…` | EC-03, BF-260: Altkette, die weiter zusammengeführt wird; auf `main` rot |
| | `testBf262StimmeNebenGleichzeitigerZusammenfuehrung` | BF-262, übersprungen bis zur Behebung |

## Nächster Schritt

**`/sdd-deploy 16`** — Status `approved`. Unabhängig davon `/sdd-klaeren 16`: BF-263 braucht eine Entscheidung, BF-261 und
BF-262 eine Freigabe; danach `/sdd-build 16` und `/sdd-qa 16`.
