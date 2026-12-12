# 15 · Sponsoren — Testbericht

Stand: 2026-10-28 · Geprüft gegen `spec.md` vom 2026-10-28 (mit den Klarstellungen zu OF-01 bis OF-03) · in eigener
Session, ohne Bauverlauf · Stand des Baus: uncommittet auf `feature/15-sponsoren` (HEAD = `main`, `ef55a94`)

**Wie geprüft wurde.** Funktionstests laufen gegen `endlech_test`. Für alles Sichtbare lief der Entwicklungsserver
(`symfony server:start --no-tls --port=8000`) gegen eine **eigens angelegte Wegwerf-Datenbank `endlech_qa15`**
(Migrationen + Fixtures, über `DATABASE_URL` in der Umgebung des Servers; eine Datenbank `endlech` gibt es lokal nicht,
`endlech_test` blieb unberührt). In `SponsorRegistry` standen dafür vorübergehend 17 Probe-Einträge mit Logos aus GD
(Abschrift `qa/15/probe-registry.php.txt`): 13 aktive (davon drei mit demselben Beginn, einer mit Pause und Wiederkehr,
einer mit „Ëmil & Fils S.à r.l.“, ein sehr breites 8 : 1-Logo, ein dunkles Logo auf transparentem Grund), zwei
ehemalige, zwei künftige, ein entfernter Slug. Browser: Vorschau-Chrome (1280 × 900, iPhone 12 Pro 390 × 844, 320 und
660 px). Die Produktionsverdrahtung (`app.sponsor_clock` → `clock`, echte Registry) wurde mit einem Kernel `prod`/
`debug=false` und eigenem Cache-Verzeichnis unter `/tmp` gerendert, `var/cache/prod` blieb unberührt. Nachher:
Registry byte-gleich zurück (SHA-256 `642605ee…`), Logo-Verzeichnis leer, Server gestoppt, Entwicklungs-Cache geleert,
die in dieser Session entstandenen Zeilen in `var/log/dev.log` und `var/log/test.log` wieder abgeschnitten. **Die
Wegwerf-Datenbank `endlech_qa15` steht noch** — das Löschen hat die Projekt-Leitplanke zu Recht dem Menschen
vorbehalten (Befehl unter „Nächster Schritt“).

> **Nachprüfung der Überarbeitung (AK-49 bis AK-55, EC-13, EC-14) am Ende dieses Berichts** — 6 von 7 neuen
> Kriterien bestanden (AK-51 durchgefallen), EC-13 durchgefallen, EC-14 bestanden; neu BF-196 (*mittel*), BF-197 und BF-198 (*niedrig*); Production-ready weiterhin ja, mit
> Vorbehalten.
>
> **Nachprüfung des Fehlerauftrags vom 2026-12-11 ganz am Ende** — alle 15 Befunde des Auftrags behoben und mit
> Reproduktion belegt, BF-190 durch die Neufassung von AK-10 erledigt; **Production-ready: nein** wegen der Regression
> BF-232 (*hoch*, Sponsorenseite läuft zwischen 640 und 900 px seitlich über); neu außerdem BF-233 (*mittel*). Status
> `building`, nächster Schritt `/sdd-build 15`.
>
> **Nachprüfung des zweiten Fehlerauftrags (ebenfalls 2026-12-11) im letzten Abschnitt:** BF-232 und BF-233 sind
> behoben und mit Gegenprobe belegt, H-19 ist erledigt. **Production-ready: ja.** Neu ist BF-234 (*niedrig*,
> vorbestehend): Der Website-Knopf der Sponsorenseite läuft bei einem Wort ab etwa 29 Zeichen im Namen über. Status
> `approved`, nächster Schritt `/sdd-deploy 15`.
>
> **Nachprüfung des dritten Fehlerauftrags (BF-234, 2026-12-11) im allerletzten Abschnitt:** BF-234 ist behoben, in
> 1725 Browsermessungen läuft keine Seite über, die Gegenprobe bringt die alten Werte genau zurück. **Production-ready:
> ja.** Neu ist BF-235 (*niedrig*, Folge der Reparatur): Der jetzt mehrzeilige Website-Knopf behält `rounded-full`, ab
> fünf Zeilen schneidet der Rahmen durch die Schrift. Status `approved`, nächster Schritt `/sdd-deploy 15`.

## Fazit

**Production-ready: ja — mit Vorbehalten, die vor `/sdd-deploy 15` gelesen werden müssen.**

Der Kern trägt. Footer, Übersicht, Sponsorenseiten, Faktenblatt, Unternehmensseite, `/open` und Sitemap lesen dieselbe
Auswahl, in allen fünf Sprachen, auf allen 235 Seiten der Sitemap; aktiv, ehemalig und unsichtbar wechseln nach
Luxemburger Kalendertag, auch mit einer Serveruhr in UTC und in der Nacht der Herbstumstellung. Restaurantliste,
Detailseiten, Startseite, Datensatz und API sind mit zwölf aktiven Sponsoren und ohne Sponsor **byte-gleich** bis auf
den Footer (47 Abrufe). Kein Betrag, keine Laufzeitart bei einem Sponsor, kein altes Format auf einer öffentlichen
Seite, keine Datei von fremder Adresse, kein Zählaufruf am Website-Link, die Zielseite erfährt nur den Ursprung.
Das Formular nimmt nur „monatlich“, „jährlich“ oder nichts; alles andere endet in 422 ohne Zeile und ohne Mail. Der
Prüflauf über die Produktionsquelle fängt 19 absichtlich falsche Angaben und nennt jede mit Sponsor und Angabe.

Kein Befund ist *kritisch* oder *hoch*. Acht neue, alle nachgestellt:

- **BF-188 (mittel)** — Ein Slug unter `removedSlugs()`, dessen Eintrag noch steht, erscheint weiter in Footer,
  Übersicht, Sitemap, Faktenblatt-Zahl und Logoreihe; nur die eigene Seite leitet um — auf die Übersicht, die ihn wieder
  nennt. Der Entwurf sagt „ein entfernter Sponsor ist weder aktiv noch ehemalig“, `SponsorDirectory` filtert ihn nicht.
  Es fängt allein `SponsorRegistryTest` — und PHPUnit ist kein Deploy-Gate, die Anleitung „Entfernen“ nennt den
  Prüflauf nicht.
- **BF-190 (mittel, Entscheidung)** — **AK-10 durchgefallen** auf kurzen Seiten: Liegt der Footer innerhalb von Chromes
  Vorlaufzone (gemessen: 761 px unter dem Sichtbereich), lädt Chrome alle zwölf Logos, ohne dass gescrollt wird. Auf
  Startseite (5400 px) und Restaurantliste (4602 px) und auch auf den Sponsorenseiten (1418 px) lädt keins. Der Entwurf
  hat das vorhergesagt (Entscheidung #6), lösbar nur mit JavaScript-Nachladen, das EC-09 bräche — gehört in
  `/sdd-klaeren 15`.
- BF-189 (niedrig) — Die Logodatei eines entfernten Sponsors bleibt mit 200 ausgeliefert, wenn sie liegen bleibt; kein
  Prüflauf merkt es (AK-43 verlangt 404).
- BF-191 bis BF-195 (niedrig) — deutsche Anführungszeichen um das Zitat auf allen Sprachfassungen; ungleich schrumpfende
  Logokacheln auf der Übersicht (102–123 statt 144 px); „Sie sponsern Endlech.lu bereits“ liest sich als Anrede; der
  tragende ⚠-Kommentar zu `app.usage.umami_client` (Feature 11) steht seit dem Bau über dem Sponsorenblock; die interne
  Meldung führt für jede neue Anfrage eine leere Zeile „Sponsoring (Frühere Angabe (vor dem Paket))“.

**Die Vorbehalte:** AK-10 braucht eine Entscheidung (BF-190). AK-26 (zehn Minuten einschließlich Ausrollen), AK-47 (in
Umami gezählt) und AK-48 (Umami-Abfrage) sind aus der lokalen Umgebung nicht prüfbar. BF-188 betrifft die Zusage
„Entfernung auf Wunsch binnen 30 Tagen“ — wer vor der Reparatur einen Sponsor entfernt, löscht Eintrag **und** Logo und
lässt `php bin/phpunit tests/Unit/Sponsor` laufen.

| | Anzahl |
|---|---|
| Akzeptanzkriterien geprüft | 45 von 48 |
| davon bestanden | 44 |
| davon durchgefallen | 1 (AK-10) |
| **nicht prüfbar** | 3 (AK-26, AK-47, AK-48) |
| Edge Cases belegt | 12 von 12 |
| Tests neu geschrieben | 23 in drei Dateien (davon 3 Reproduktionen, übersprungen solange offen) |
| Tests grün | 20 von 20 (die 3 Reproduktionen scharf geschaltet: 3 rot, wie erwartet) |
| Volle Suite gelaufen | **1753 Tests, 0 Fehlschläge**, 10 162 Zusicherungen, 19 übersprungen (16 wie vor dem Bau, 3 Reproduktionen) |
| Regression: berührte Features | 9, davon Hauptweg bestanden 9 |

## Akzeptanzkriterien im Einzelnen

„Server“ heißt: Entwicklungsserver gegen `endlech_qa15` mit den Probe-Einträgen, Uhr = Systemuhr (2026-10-28).

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01 | ✅ bestanden | Server: alle **235** Seiten der Sitemap (21 feste + 11 Restaurants + 15 Sponsoren, × 5 Sprachen — darin Startseite, Liste, alle Detailseiten, `/open`, `/legal`) tragen den Bereich mit Überschrift in Seitensprache (Sponsoren · Sponsors · Patrocinadores) und **dieselben 12 Logos in derselben Reihenfolge** (235/235). Dazu `FooterSponsorsTest::testAk01…` (9 Fälle) |
| AK-02 | ✅ bestanden | Server: Alpha, Ëmil & Fils, Sponsor 03 (alle Beginn 2026-01-01) alphabetisch vorn, dann nach Beginn; alle Kacheln **144 × 56 px** (390 und 320 px gemessen); 8 : 1- und Fast-quadrat-Logo unverzerrt in derselben Fläche, `qa/15/AK-02-AK-29-footer-12-logos-390px.png`; `SponsorDirectoryTest::testAk02…` |
| AK-03 | ✅ bestanden | Browser: Klick auf das Logo „Ëmil & Fils“ im Footer von `/fr/` → `/fr/sponsoren/emil-fils`, gleicher Tab, `<html lang="fr">`; kein `target` am Link; `FooterSponsorsTest::testAk03…` |
| AK-04 | ✅ bestanden | DOM: jeder Logo-Link enthält nur das Bild, `alt` = Name (12/12, „Ëmil &amp; Fils S.à r.l.“ einfach maskiert) — der zugängliche Name des Links. Browser: Tab vom letzten Link davor („Alle Vergleiche“) landet auf dem ersten Logo; Regel `focus:outline-2 focus:outline-offset-2 focus:outline-cyan-400` im ausgelieferten Stylesheet gefunden (das Vorschaufenster hat keinen Systemfokus, `:focus` greift dort nicht — der Rahmen selbst ist deshalb nicht im Bild). Kachel 144 × 56 px bei 390 **und** 320 px |
| AK-05 | ✅ bestanden | Server: mit aktiven und ehemaligen beide Links (`/de/sponsoren`, `/de/organisationen/unternehmen#anfrage`); `FooterSponsorsTest::testAk05NurEhemaligeZeigenAlleSponsorenOhneLogos` für den Fall „nur ehemalige“ |
| AK-06 | ✅ bestanden | Server: 13 aktive → Footer zeigt 12, der dreizehnte (Sponsor 12, Beginn 2026-10-01) steht nur auf `/sponsoren`; `FooterSponsorsTest::testAk06…` |
| AK-07 | ✅ bestanden | Server, Registry leer, fünf Sprachen: Bereich enthält nur „Sponsor werden →“ (bzw. „Sponsor ginn →“, „Devenir sponsor →“ …), 0 Bilder, kein Platzhaltertext |
| AK-08 | ✅ bestanden | Server: **47 Abrufe** (Startseite de/fr, Liste in drei Sortierungen, Seite 2, zwölf Filterkombinationen, drei Küchenfilter, alle 11 Detailseiten, `/api/v1/restaurants` Liste + 11 Details, `/open.json`, `/open/dataset.csv`, `.json`) mit 12 aktiven Sponsoren und mit leerer Registry verglichen: **47 von 47 identisch** nach Entfernen des Footer-Bereichs |
| AK-09 | ✅ bestanden | Server: `<main>` aller 11 Detailseiten ohne Sponsorname, -link oder -logo; dazu der AK-08-Vergleich |
| AK-10 | ❌ durchgefallen | Gewicht ✅: im Browser nach dem Scrollen 12 Logos, zusammen 102 502 Bytes, das größte 12 673; Prüflauf schlägt bei 151 KB an (`qa/15/AK-10-prueflauf-zwoelf-logos-151kb.txt`). Laden ✅ auf Startseite und Restaurantliste bei 390 px mit kaltem Cache: 0 von 12 geladen. **❌ auf kurzen Seiten:** `/de/organisationen/confirmation/…` (Footer 761 px unter dem Sichtbereich) lädt alle 12 ohne Scrollen — siehe BUG-03 (BF-190) |
| AK-11 | ✅ bestanden | Server, fünf Sprachen: Paket (monatlich oder jährlich, Preis auf Anfrage), „bekommt“ (Footer, eigene Seite), vier Punkte „nicht bekommt“, Ausschlussregel, Verwendung mit Link `/xx/open#finance-heading`, „Sponsor werden →“; `SponsorIndexTest` |
| AK-12 | ✅ bestanden | Server: alle 13 aktiven (auch über zwölf) mit Logo, Name, „Sponsor seit <Monat Jahr>“ in Seitensprache, Reihenfolge wie im Footer, je verlinkt |
| AK-13 | ✅ bestanden | Server, Registry leer, fünf Sprachen: „Endlech.lu hat derzeit keine Sponsoren.“ (lb/fr/en/pt entsprechend), keine `<ul>` im Abschnitt, kein Abschnitt „Bisher unterstützt von“, darunter die Inhalte aus AK-11 |
| AK-14 | ✅ bestanden | Server, fünf Sprachen, Footer, Übersicht, sechs Sponsorenseiten, Unternehmensseite, Faktenblatt: kein Eurobetrag; „monatlich/jährlich“ (und Entsprechungen) nur im allgemeinen Paketsatz und in den Formularantworten, nie bei einem Sponsor. Neu: `Qa15SponsorSeitenTest::testAk14…` (Übersichtskarten und Logoreihe, fünf Sprachen — gegengeprüft: rot mit „(monatlich)“ in der Karte); `SponsorIntegrityTest::testAk14…` |
| AK-15 | ✅ bestanden | Server: „Bisher unterstützt von“ mit Ehemals GmbH (Ende 2026-10-27) vor Früh SA (Ende 2025-06-30), Zeiträume, verlinkt, unter den aktiven fehlend |
| AK-16 | ✅ bestanden | Server, fünf Sprachen: Logo, Name als `h1`, „Sponsor seit Januar 2026“ bzw. „Sponsor Januar 2024 – Dezember 2024 und seit Juni 2026“, Zitat, Verwendung mit Link `/open`, „Was <Name> dafür nicht bekommt“ mit vier Punkten, Website-Link, „Sponsor werden →“, „Alle Sponsoren“ |
| AK-17 | ✅ bestanden | Server: `href="https://example.com/alpha?x=1"` — genau der Eintrag samt Abfrage, nichts angehängt; `rel="sponsored noopener"`; Attribute nur `href`, `rel`, `class` |
| AK-18 | ✅ bestanden | Server, fünf Sprachen: `<blockquote lang="fr">` mit unverändertem Zitat, `<html lang>` = Seitensprache. Neu: `Qa15SponsorSeitenTest::testAk18…` (fünf Fälle; gegengeprüft: rot ohne `lang`). Anführungszeichen: BUG-04 |
| AK-19 | ✅ bestanden | Server: `figure` / `blockquote` / `figcaption` „— Alpha S.à r.l.“; Prüflauf: 301 Zeichen rot, 300 Zeichen grün (`qa/15/AK-27-AK-28-…txt`) |
| AK-20 | ✅ bestanden | Server: Seite „Ëmil & Fils“ (ohne Zitat und Website) ohne Zitatblock und ohne Website-Link; `SponsorShowTest::testAk20…` |
| AK-21 | ✅ bestanden | Server: Ehemals GmbH (Website eingetragen) → 200, „Ehemaliger Sponsor · Januar 2025 – Oktober 2026“, **kein** Website-Link; nicht im Footer, nicht unter den aktiven |
| AK-22 | ✅ bestanden | Server: unbekannt, `ALPHA-SARL`, `alpha_sarl`, `alpha-sarl-`, 10 000 Zeichen, `..%2F..%2Fetc%2Fpasswd`, `<script>`, SQL, Emoji → je **404**; Produktionskernel: `/de/sponsoren/gibt-es-nicht` → 404 über dieselbe `NotFoundHttpException` wie jede andere 404 |
| AK-23 | ✅ bestanden | Server: zwei künftige Sponsoren (Beginn morgen bzw. 2026-11-01) fehlen in Footer, Übersicht, Faktenblatt (Zahl 13), Logoreihe, Sitemap; Adresse **404**. Ab dem Beginn: `SponsorDirectoryTest::testAk23…` (Uhr auf 00:00 des Starttags), keine Zwischenspeicherung außer der Sitemap (≤ 60 Min., `SitemapControllerTest`) |
| AK-24 | ✅ bestanden | Server: Ehemals GmbH, Ende gestern, steht heute unter „Bisher unterstützt von“, nicht im Footer. `SponsorDirectoryTest::testAk24…` (23:59 / 00:00 / 00:30 Luxemburg); neu `Qa15SponsorTest::testAk24Ec02…` mit **Serveruhr in UTC** (21:59:59/22:00 UTC im Sommer, 22:59:59/23:00 UTC im Winter) |
| AK-25 | ✅ bestanden | Server: „Pause & Wiederkehr SA“ (2024, dann seit 2026-06-15) zwischen Sponsor 08 (06-01) und 09 (07-01); Seite nennt beide Zeiträume in Reihenfolge |
| AK-26 | ⚠️ nicht prüfbar | Das Ausrollen in Coolify ist lokal nicht messbar. Belegt ist der Rest: ein neuer Eintrag plus Logodatei, sonst nichts angefasst — Footer-Regel, Übersicht, Faktenblatt (14 aktive), eigene Seite in fünf Sprachen sofort da, `tests/Unit/Sponsor` grün (44 Tests); kein Katalog, keine Sitemap, kein Prüflauf geändert |
| AK-27 | ✅ bestanden | Prüflauf über die Produktionsquelle mit 21 absichtlich falschen Einträgen: **19 Verstöße, jeder mit Sponsor und Angabe** — fehlender Name, Logo, Beginn, leerer Beginn, Ende vor Beginn, Überlappung, doppelte Adresse, Zitat 301 Zeichen, Zitat ohne Sprache, Logodatei fehlt, SVG als PNG, 30 KB, Großbuchstaben, `.svg`, `http://`, `javascript:`, Name 81 Zeichen, Slug zugleich entfernt, 30. Februar; der 300-Zeichen-Eintrag bleibt gültig (`qa/15/AK-27-AK-28-prueflauf-fehlerhafte-eintraege.txt`) |
| AK-28 | ✅ bestanden | Prüflauf weist echte SVG und SVG mit `.png`-Namen ab (siehe AK-27). Browser: Logo direkt aufgerufen → `document.contentType = image/webp` bzw. `Content-Type: image/png`, 0 Skripte, 0 weitere Ladevorgänge |
| AK-29 | ✅ bestanden | Screenshot `qa/15/AK-02-AK-29-…png`: das schwarze „ALPHA“-Logo auf transparentem Grund steht lesbar auf der weißen Kachel |
| AK-30 | ✅ bestanden | Server, fünf Sprachen: „Wer uns finanziert →“ (`/xx/sponsoren`) im Block Finanzen, während die Quartalssperre greift („Einnahmen — Noch nicht veröffentlicht“); kein Sponsorname im Finanzblock |
| AK-31 | ✅ bestanden | Server, fünf Sprachen: Logoreihe über dem Formular = Footer-Auswahl, gleiche Reihenfolge, verlinkt; Registry leer → keine Reihe |
| AK-32 | ✅ bestanden | Server: „13 aktive Sponsoren · Alle Sponsoren“ (fünf Sprachen), leer „Derzeit keine · Alle Sponsoren“ (lb „De Moment keng“, fr „Aucun actuellement“, en „None at present“, pt „Nenhum de momento“) |
| AK-33 | ✅ bestanden | Server, fünf Sprachen: ein Paket, monatlich oder jährlich, Preis auf Anfrage, Gegenleistung Footer + eigene Seite, Link `/xx/sponsoren` |
| AK-34 | ✅ bestanden | Server: alle 235 Sitemap-Seiten gegen die Wortlaute der vier Formate, sechs alten Interessen, des alten Formularetiketts und des alten Auswahlsatzes **aus den Katalogen von `main`** durchsucht — 0 Treffer; „wird als Sponsor genannt“ (de); `SponsorIntegrityTest::testAk34…` |
| AK-35 | ✅ bestanden | Kataloge: `no_money_*`, `collaboration.*` in fünf Sprachen gegenüber `main` unverändert (0 Abweichungen); Template-Diff ersetzt nur das Formatraster |
| AK-36 | ✅ bestanden | Kataloge: `exclusion_*` in fünf Sprachen unverändert; Server: Regel steht auf der Seite |
| AK-37 | ✅ bestanden | Server: genau zwei Radios (`monthly`, `yearly`), keins vorgewählt, keine dritte Antwort; ohne JavaScript (curl) abgeschickt: „monatlich“ → 302, `["monthly"]`; leer → 302, `[]` |
| AK-38 | ✅ bestanden | Server: `inclusion_boxes`, Liste `[monthly, yearly]`, altes Feld `sponsorshipInterests[]` → je **422**, 0 Zeilen, Mail-Warteschlange unverändert (2 vor, 2 nach). Gültig → interne Meldung „Sponsoring: Ja, monatlich“ / „Ja, jährlich“ (aus der Warteschlange gerendert), Verwaltung zeigt „Ja, monatlich“ |
| AK-39 | ✅ bestanden | Browser als Admin: Eintrag mit `["inclusion_boxes","employee_engagement","other"]` → 200, „Inclusion-Boxen finanzieren · Frühere Angabe (vor dem Paket)“ usw.; Liste 200; Zeile danach unverändert |
| AK-40 | ✅ bestanden | Server: `/de/sponsoren` und `/de/sponsoren/emil-fils` mit `canonical` auf `https://endlech.lu/…` und sechs `alternate` (fünf Sprachen + `x-default`) |
| AK-41 | ✅ bestanden | Server: Sitemap **235 = (21 + 11 + 15) × 5** Einträge, 15 sichtbare Sponsoren, künftige und entfernte fehlen; gegen `sitemap-mit-sprachverweisen.xsd` gültig (`xmllint`); nach dem Entfernen zweier Sponsoren 225. Frist: `SitemapControllerTest` (3000 + 600 ≤ 3600) |
| AK-42 | ✅ bestanden | Server: auf allen 235 Seiten keine geladene Ressource (`src`, `stylesheet`, `preload`, `icon`, `url()`) von fremder Adresse. Browser: Website-Link auf einen zweiten Ursprung umgelenkt und angeklickt → `document.referrer` dort = `http://127.0.0.1:8000/` (nur Ursprung, ohne Pfad und Abfrage), `window.opener` null; `Referrer-Policy: strict-origin-when-cross-origin` |
| AK-43 | ✅ bestanden | Server, nach der Anleitung (Eintrag und Logo gelöscht, Slug in `removedSlugs()`): `/de/…/alpha-sarl` und `/fr/…` → **301** auf `/xx/sponsoren`; alte Logoadressen → **404**; Name, Logo, Zitat auf Startseite, Liste, Übersicht (de/fr), Faktenblatt (12 statt 13), Unternehmensseite und Sitemap: 0 Treffer. Teilweises Entfernen: BUG-01, BUG-02 |
| AK-44 | ✅ bestanden | `Sponsor` hat kein Feld für eine Person (`SponsorRegistryTest::testAk14Ak44…`); Zitat gezeichnet „— Alpha S.à r.l.“; keine Kontaktperson auf Übersicht, Seiten, Footer |
| AK-45 | ✅ bestanden | Server: Prüfsumme über alle Wartelisten-Zeilen vor und nach dem Entfernen zweier Sponsoren gleich (`31ec63c6…`); umgekehrt Abmeldelink einer Anfrage aufgerufen (Zeile weg, wie B15) → alle Sponsoren unverändert genannt |
| AK-46 | ✅ bestanden | Browser: Zählskript aktiv (Seitenaufruf ging an `/api/send`), Klick auf „Website von Alpha S.à r.l.“ → in 2 s **kein** Aufruf von `fetch`/`sendBeacon`/Ressource |
| AK-47 | ⚠️ nicht prüfbar | Umami ist aus der lokalen Umgebung nicht erreichbar. Belegt: der Seitenaufruf im Browser trägt `url: …/de/sponsoren/alpha-sarl`, keinen Personenbezug (Firmenname im Titel); `SponsorIntegrityTest::testAk47…` (Pfad passiert `CollectPayloadNormalizer`) |
| AK-48 | ⚠️ nicht prüfbar | Plattformeinstellung; T22 beim Betreiber nach dem ersten Sponsor |

## Edge Cases

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-01 | ✅ | `SponsorDirectoryTest::testEc01EinTagSponsoring`; Prüflauf meldet nur Ende **vor** Beginn (AK-27) |
| EC-02 | ✅ | Frühjahr: `SponsorDirectoryTest::testEc02…`; **Herbst** neu: `Qa15SponsorTest::testAk24Ec02…` (31.10.2027, 21:59:59/22:00 UTC, doppelte Stunde 02:30, Ende 22:59:59/23:00 UTC) |
| EC-03 | ✅ | Server: drei Sponsoren mit Beginn 2026-01-01 in allen fünf Sprachen gleich geordnet (Alpha, Ëmil, Sponsor 03) |
| EC-04 | ✅ | Screenshot: 8 : 1-WebP und fast quadratisches PNG in derselben 144 × 56-Kachel, unverzerrt, nichts ragt heraus |
| EC-05 | ✅ | „Ëmil & Fils S.à r.l.“ richtig in `h1`, `<title>` (`&amp;` einfach), `alt`, Karte, „Was … dafür nicht bekommt“; Adresse nur `[a-z0-9-]` (Route-Requirement, Prüflauf) |
| EC-06 | ✅ | Logo mit neuem Inhalt → neue Adresse: `alpha-ONxhlAP.png` → `alpha-YzbAmxV.png` → `alpha-8zgdKmG.png`; Navigationen laufen im Service Worker network-first |
| EC-07 | ✅ | Server: der dreizehnte weder im Footer noch in der Logoreihe, nur auf `/sponsoren` |
| EC-08 | ✅ | Server: Ehemals GmbH entfernt → fehlt auch unter „Bisher unterstützt von“ |
| EC-09 | ✅ | Alle Prüfungen am Server liefen mit curl (ohne JavaScript): Footer, Übersicht, Seiten vollständig; Formular ohne JavaScript abgeschickt (AK-37) |
| EC-10 | ✅ | Siehe AK-45, zweite Hälfte |
| EC-11 | ✅ | Siehe AK-21 |
| EC-12 | ✅ | Ende zählt mit (`SponsorDirectoryTest::testAk24…`, neu mit UTC-Uhr); Jahrespaket ohne Ende läuft weiter (offener Zeitraum aktiv) |

## Regression

Volle Testsuite: `php bin/phpunit` → **1753 Tests, 0 Fehlschläge**, 10 162 Zusicherungen, 19 übersprungen
(`qa/15/volle-suite.ausgabe.txt`). Vor den neuen QA-Tests: 1730, 0 Fehlschläge, 16 übersprungen — gleich der Zahl im
Abschlussbericht. Der letzte Bericht eines anderen Features (12) lief mit 1550; die Zahl ist gewachsen, nicht
geschrumpft.

Berührt laut `git diff --name-only` (HEAD = `main`, alles uncommittet) außerhalb von `features/15-sponsoren/` und
`src/Sponsor/`: `partials/_footer.html.twig` (jede Seite), `organisation/{_form,_section_company,type}.html.twig`,
`OrganisationWaitlistEntry`, `OrganisationWaitlistType`, `admin/waitlist/organisation_show.html.twig`,
`email/organisation/internal_notification.html.twig`, `open/index.html.twig`, `press/_facts.html.twig`,
`SeoRegistry`, `SitemapGenerator`, `services.yaml`, `asset_mapper.yaml`, zehn Kataloge, sechs Seo- und zwei
Barrierefreiheits-Prüfläufe.

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| B15 | Formular, Angebotsseite, Entity, interne Meldung | ✅ | Server: Anfrage Unternehmen → 302 → Bestätigungslink 200 → interne Meldung in der Warteschlange; Deckel greift bei der sechsten (429). US-01 (Gemeinde): `OrganisationControllerTest::testCommuneSubmissionStoresTypeSpecificFields`, `::testConfirmationActivatesEntryAndNotifiesTeam` grün |
| B22 | Verwaltungsansicht der Organisationen | ✅ | Browser als Admin: Liste 200, Einträge mit neuer und alter Angabe 200 |
| B16 | Block Finanzen auf `/open` | ✅ | Server: `/xx/open` 200 in fünf Sprachen, Finanzblock mit Quartalssperre unverändert |
| 05 | Faktenblatt | ✅ | Server: `/xx/presse` 200 in fünf Sprachen; `PressPackageTest`, `PressCatalogueTest` grün |
| 10 | `SeoRegistry`, `SitemapGenerator`, Zählprüfläufe | ✅ | Server: Sitemap 200, gegen das Schema gültig, Deckel greift beim 61. Abruf (429); `SeoRouteCoverageTest`, `RobotsTxtTest`, `Qa10SitemapBestandTest` grün |
| 02 | Footer auf jeder Seite, neue Seiten | ✅ | `HeadingOrderTest`, `AccessibilityStructureTest`, `FooterStructureTest`, `SponsorAccessibilityTest` grün; 320 px ohne waagerechtes Scrollen |
| 11 | neue Seiten werden gezählt | ✅ | Browser: Seitenaufruf der Sponsorenseite geht an `/api/send` mit eigenem Pfad; `CollectControllerTest`, `UsageEventCatalogueTest` grün |
| B13 / B24 | Footer auf jeder Inhaltsseite, fünf Kataloge | ✅ | 235 Seiten 200; `CatalogueCompletenessTest` grün |
| B05 / B06 | Footer unter Liste und Detailseite | ✅ | AK-08: 47 Abrufe identisch |

Weitere Prüfungen: `lint:twig` (139 Dateien) und `lint:yaml` (63 Dateien) grün; `doctrine:schema:validate --skip-sync`
Mapping korrekt — der Abgleich mit der Testdatenbank zeigt Abweichungen (u. a. `cache_items`, Indexnamen), keine davon
an `organisation_waitlist_entry`, also vorbestehend. `lint:container` scheitert an der Webauthn-Aliasdefinition
(`WebauthnCredentialRepository`) — keine Webauthn-Datei im Diff, vorbestehend, wie im Abschlussbericht.

## Sicherheitsprüfung

Aktiv angegriffen, nicht nur gelesen. Grundlage: `~/.claude/sdd/sicherheit.md`.

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Zugriff auf fremde ID (IDOR) | bestanden | Kein Datensatz eines Nutzers im Feature. Künftiger Sponsor (dessen Seite das Template rendern könnte) → 404, entfernter → 301, neun manipulierte Adressen → 404; Wartelisten-Detail anonym → 302 auf `/de/login` |
| Rate Limit greift | bestanden | Formular: gültige Anfragen 4 und 5 → 302, **6 → 429**, 7 → 429; ungültige (422) verbrauchen nichts. Sitemap: **429 beim 61. Abruf**. `/de/sponsoren` 100 × 200 — bewusst ohne Deckel (keine Mail, kein Geheimnis, keine Datenbank, Bestand nicht von außen vergrößerbar; Entwurf, Missbrauchsschutz) |
| PII in Logs | bestanden | Kein Logger im Feature-Code (`src/Sponsor`, Controller, Erweiterung). Die Adressen der Probe-Anfragen stehen in `dev.log` nur über `doctrine.DEBUG` (SQL-Parameter, nur Entwicklung, vorbestehend wie in B15) |
| PII an externe Dienste | bestanden | Umami — tatsächlicher Payload im Browser: `{"website":…,"screen":"1920x1080","language":"en-US","title":"Alpha S.à r.l. · Sponsoren · Endlech.lu","hostname":"127.0.0.1","url":"http://127.0.0.1:8000/de/sponsoren/alpha-sarl","referrer":""}`. Brevo — tatsächlicher Payload eines Eintrags mit Laufzeit: `{"email":…,"ext_id":"503","updateEnabled":true,"attributes":{"CONTACT_NAME":"Probe","ORGANISATION":…,"LOCALE":"de","ORIGIN":"COMPANY","FUNNEL_STATUS":"confirmed"}}` — keine Laufzeit (`Qa15BrevoLaufzeitTest`, gegengeprüft) |
| Zugriffsregeln serverseitig | bestanden | Sichtbarkeit entscheidet `SponsorDirectory` vor dem Rendern; Produktionskernel mit echter Registry und Systemuhr: Seiten 200, unbekannt 404. `access_control` unverändert |
| Geheimnisse im Repository | bestanden | Keine Schlüssel nötig, keine im Diff. **Der Paketpreis steht in keiner Datei der Arbeitskopie.** Hinweis H-2 zu lokalen Checkpoint-Refs |
| Eingaben | bestanden | Slug: 10 000 Zeichen, Pfadsprung, `<script>`, SQL, Emoji → 404; `POST /de/sponsoren` → 405. Formular: drei untergeschobene Werte → 422. Zitat mit `<b>…</b> &` → als Text ausgegeben. Prüflauf weist `javascript:`- und `http:`-Websites ab |
| Löschen | bestanden | Sponsoren hängen an keinem Konto. Entfernen auf Wunsch nach Anleitung vollständig (AK-43); Lücken beim teilweisen Entfernen: BUG-01, BUG-02 |

## Fehler

### BUG-01 · Entfernter Slug mit stehengebliebenem Eintrag bleibt überall genannt — mittel (BF-188)

**Betrifft:** AK-43, EC-08 (Randfall: unvollständiges Entfernen)
**Reproduktion:**
1. In `SponsorRegistry` einen aktiven Eintrag stehen lassen und seinen Slug zusätzlich in `removedSlugs()` eintragen
   (am Server: `alpha-sarl`).
2. `/de/sponsoren/alpha-sarl` aufrufen → 301 auf `/de/sponsoren`.
3. Footer der Startseite, `/de/sponsoren`, `/de/organisationen/unternehmen`, `/sitemap.xml`, `/de/presse` ansehen.
**Erwartet:** Der Sponsor fehlt überall („Ein entfernter Sponsor ist weder aktiv noch ehemalig“, `design.md`; „die
Entfernung gewinnt“, EC-08).
**Tatsächlich:** Footer und Logoreihe zeigen das Logo, die Übersicht die Karte, die Sitemap führt ihn in allen fünf Sprachen
(35 Fundstellen samt Sprachverweisen), das Faktenblatt zählt ihn mit (13 statt 12). Der Klick auf das Logo führt per 301 auf die Übersicht, die ihn wieder nennt. Rot wird nur
`SponsorRegistryTest` — PHPUnit ist kein Deploy-Gate (`CLAUDE.md`), die CI läuft nur von Hand, und die Anleitung
„Entfernen“ in `CLAUDE.md` nennt den Prüflauf nicht (bei „Eintragen“ steht er).
Reproduktionen: `Qa15SponsorTest::testBf188…`, `Qa15SponsorSeitenTest::testBf188…` (scharf mit `QA15_REPRO=1`: rot).
**Ort:** `src/Sponsor/SponsorDirectory.php:44`, `:70`, `:104` — `active()`, `former()`, `visible()` lesen
`entries()` ohne `removedSlugs()`; das liest nur `isRemoved()` (`:132`) für den Controller.
**Vorschlag:** Die Einträge einmal um die entfernten Slugs bereinigen und alle Abfragen daraus lesen; die Anleitung
„Entfernen“ um den Prüflauf ergänzen.

**Behoben 2026-12-11** (`/sdd-build 15`, Fehlerauftrag): `SponsorDirectory::listed()` filtert `removedSlugs()`; `active()`
und `former()` (und damit `footer()`, `visible()`, `hasAny()`, `findVisible()`) lesen nur noch daraus. Die Anleitung
„Entfernen“ in `CLAUDE.md` nennt den Prüflauf. Tests: `Qa15SponsorTest::testBf188…` und
`Qa15SponsorSeitenTest::testBf188…` scharf geschaltet (rot gesehen, grün), neu `Bf188EntfernungGewinntTest` für
Faktenblatt und Logoreihe (rot gegen die zurückgenommene Reparatur).

### BUG-02 · Liegengebliebene Logodatei eines entfernten Sponsors bleibt ausgeliefert — niedrig (BF-189)

**Betrifft:** AK-43 („seine Logodateien antworten mit 404“)
**Reproduktion:** Eintrag löschen, Slug in `removedSlugs()`, die Logodatei aber unter `assets/images/sponsors/`
liegen lassen. `php bin/phpunit tests/Unit/Sponsor/SponsorRegistryTest.php` → grün; die bisherige Adresse
`/assets/images/sponsors/alpha-YzbAmxV.png` → **200** (gleicher Inhalt, gleiche Prüfsumme, gleiche Adresse).
Reproduktion: `Qa15SponsorTest::testBf189…` (scharf: rot).
**Erwartet:** Ein Prüflauf meldet eine Logodatei ohne Eintrag.
**Tatsächlich:** Nichts meldet sie; AssetMapper veröffentlicht jede Datei im Verzeichnis.
**Ort:** `src/Sponsor/SponsorRules.php:34` — prüft nur „Datei fehlt“, nicht „Datei ohne Eintrag“.
**Vorschlag:** Im Prüflauf über die Produktionsquelle jede Datei des Logo-Verzeichnisses einem Eintrag zuordnen.

**Behoben 2026-12-11** (`/sdd-build 15`): neue Methode `SponsorRules::unlistedLogos()`, die `SponsorRegistryTest` neben
`violations()` ruft (eigene Methode, weil die übrigen Prüfläufe ein geteiltes Verzeichnis mit weiteren Logos vorlegen).
Punktdateien zählen nicht, ein fehlendes Verzeichnis ist kein Verstoß. Tests: `Qa15SponsorTest::testBf189…` scharf
(Aufruf um `unlistedLogos()` ergänzt, wie im Docblock vorgesehen; Zusicherung unverändert), neu
`SponsorRulesTest::testBf189…` (2). Handreproduktion: `alpha.png` ohne Eintrag unter `assets/images/sponsors/` →
`SponsorRegistryTest` rot mit Dateinamen.

### BUG-03 · AK-10: Auf kurzen Seiten laden die Footer-Logos ohne Scrollen — mittel, Entscheidung (BF-190)

**Betrifft:** AK-10, erste Hälfte
**Reproduktion:** Zwölf aktive Sponsoren mit noch nie geladenen Logos (neue Prüfsummen), Chrome 390 × 844 (iPhone 12
Pro, `4g`), `/de/organisationen/confirmation/0000…0000` öffnen, nicht scrollen; `performance.getEntriesByType('resource')`.
**Erwartet:** „noch keine Logodatei geladen“ — für „eine Seite“.
**Tatsächlich:** Der Footer liegt 761 px unter dem Sichtbereich, innerhalb von Chromes Vorlaufzone für `loading="lazy"`;
**alle 12 Logos werden geladen**. Startseite (5400 px), Restaurantliste (4602 px), Sponsorenseiten (1418 px) und `/de/app`
(2640 px): 0 von 12. Das Gewicht bleibt in allen Fällen unter 150 KB.
⚠ **Berichtigung zum Abschlussbericht:** Dort lud Chrome die Logos einer Sponsorenseite bei 1716 px Abstand „sofort“.
Mit kaltem Cache wurde das hier nicht beobachtet (1418 px: 0 von 12). Bilder, die schon im Speicher des Browsers
liegen, zeigt Chrome sofort an, ohne Netzabruf — so sah der Selbsttest wohl seine eigenen, vorher geladenen Logos.
**Ort:** `templates/sponsor/_logo.html.twig:33` (`loading="lazy"`); `design.md`, Entscheidung #6, hat den Fall
vorhergesagt und die Messung auf Startseite und Restaurantliste beschränkt — die Spec nicht.
**Vorschlag:** Keine Reparatur ohne Entscheidung: AK-10 auf die gemessenen Seiten fassen oder hinnehmen; JavaScript-
Nachladen bräche EC-09.

**Entschieden 2026-11-14, kein Bau** (Decision Log #34): AK-10 gilt für Startseite und Restaurantliste, auf kurzen
Seiten darf der Browser vorab laden; die Gewichtsgrenze gilt überall. Der Fehlerauftrag vom 2026-12-11 ändert am
Nachladen nichts (`_logo.html.twig` trägt nur zusätzlich `shrink-0`, BF-192). Bestätigung durch die nächste `/sdd-qa 15`.

### BUG-04 · Das Zitat steht auf jeder Sprachfassung in deutschen Anführungszeichen — niedrig (BF-191)

**Betrifft:** AK-18 (Hinweis, das Kriterium selbst ist erfüllt)
**Reproduktion:** `/fr/sponsoren/alpha-sarl` (Zitat französisch) und `/en/…` ansehen.
**Erwartet:** Ein unverändertes Zitat, keine Typografie einer dritten Sprache.
**Tatsächlich:** `<p>„Parce que … “</p>` — „ “ auf allen fünf Fassungen, auch um ein französisches Zitat auf `/fr/`.
**Ort:** `templates/sponsor/show.html.twig:53`
**Vorschlag:** Die Anführungszeichen weglassen (`blockquote` trägt die Bedeutung) oder per CSS `quotes` aus `lang`.

**Behoben 2026-12-11** (`/sdd-build 15`, nach der Entscheidung vom 2026-11-14): Anführungszeichen aus dem Katalog
(`sponsor.show.quote_open`/`quote_close`) — „…“ lb/de, « … » fr, “…” en, «…» pt. Test:
`SponsorShowTest::testBf191AnfuehrungszeichenNachSeitensprache` (fünf Sprachen; fr/en/pt rot gesehen).

### BUG-05 · Logokacheln auf der Übersicht schrumpfen ungleich — niedrig (BF-192)

**Betrifft:** AK-12 (Darstellung), Muster „Ein Element, das schrumpfen darf …“ (BF-107, BF-108)
**Reproduktion:** `/de/sponsoren` mit 13 aktiven bei 320 px und 660 px; Breiten der Kacheln in `#aktive-sponsoren`.
**Erwartet:** gleiche Fläche wie im Footer (144 × 56).
**Tatsächlich:** 102–117 px bei 320 px, 107–123 px bei 660 px, je nach Länge von Name und „Sponsor seit …“
(`qa/15/BF-192-uebersicht-kacheln-660px.png`). Verzerrt wird nichts (`object-contain`); der Footer ist nicht betroffen.
**Ort:** `templates/sponsor/_logo.html.twig:42` (Zweig ohne Link, Kachel ohne `shrink-0`), eingesetzt in
`templates/sponsor/index.html.twig:47` (`flex items-center gap-4`).
**Vorschlag:** `shrink-0` an die Kachel.

**Behoben 2026-12-11** (`/sdd-build 15`): `shrink-0` an der Fläche in `_logo.html.twig` (beide Zweige). Test:
`SponsorIndexTest::testBf192LogokachelnSchrumpfenNicht` (Klasse; rot gesehen). Breiten im Browser gemessen, siehe
Abschlussbericht in `tasks.md`.

### BUG-06 · „Sie sponsern Endlech.lu bereits“ liest sich als Anrede an den Leser — niedrig (BF-193)

**Betrifft:** AK-31 (Text)
**Reproduktion:** `/de/organisationen/unternehmen` mit aktivem Sponsor: Überschrift über der Logoreihe.
**Erwartet:** Dritte Person, wie lb („Si sponseren …“), fr („Ils sponsorisent …“), en („They already sponsor …“), pt.
**Tatsächlich:** Die Seite siezt durchgehend („Was Sie bekommen“); „Sie sponsern Endlech.lu bereits“ spricht damit den
Interessenten an, der gerade noch nicht sponsert.
**Ort:** `translations/messages.de.yaml:1286` (`organisation.company.sponsors_row_title`), festgeschrieben in
`tests/Functional/Sponsor/CompanyPageTest.php`.
**Vorschlag:** etwa „Diese Unternehmen sponsern Endlech.lu bereits“.

**Behoben 2026-12-11** (`/sdd-build 15`): de „Diese Sponsoren unterstützen Endlech.lu bereits“ (Wortlaut der
Entscheidung); lb/fr/en/pt unverändert. Test: `CompanyPageTest::testAk31ReiheMitDenAktivenUeberDemFormular` (rot gesehen).

### BUG-07 · Der tragende Kommentar zum Umami-Client steht über dem Sponsorenblock — niedrig (BF-194)

**Betrifft:** Feature 11 (Dokumentation im Code), kein Kriterium
**Reproduktion:** `config/services.yaml:193–214` lesen.
**Erwartet:** „⚠ `autoconfigure: false` ist der Punkt …“ direkt über `app.usage.umami_client`.
**Tatsächlich:** Der Sponsorenblock (`SponsorSource`, `app.sponsor_clock`) wurde zwischen Kommentar und Dienst gesetzt;
der Kommentar endet ohne Leerzeile in „# Sponsoren (Feature 15) …“, der Umami-Dienst steht ohne Kopf. Wer den Dienst
anfasst, sieht die Begründung nicht mehr — sie schützt die Adresse des Überwachungs-VPS (Feature 11, AK-24/AK-42).
**Ort:** `config/services.yaml:193`–`209`
**Vorschlag:** Den Sponsorenblock über den Umami-Kommentar oder hinter den Dienst setzen.

**Behoben 2026-12-11** (`/sdd-build 15`): Sponsorenblock vor den Umami-Kommentar; Kommentar und
`app.usage.umami_client` stehen wieder zusammen. Test: `UmamiForwarderTest::testBegruendungStehtUnmittelbarUeberDemDienst`
(rot gesehen).

### BUG-08 · Interne Meldung mit leerer Zeile „Sponsoring (Frühere Angabe (vor dem Paket))“ — niedrig (BF-195)

**Betrifft:** AK-38/AK-39 (Darstellung)
**Reproduktion:** Unternehmensanfrage mit „monatlich“ abschicken und bestätigen; die Mail an das Team rendern.
**Erwartet:** Laufzeit; frühere Angaben nur, wenn es welche gibt.
**Tatsächlich:** „Sponsoring: Ja, monatlich · Sponsoring (Frühere Angabe (vor dem Paket)): —“ — die zweite Zeile steht in
jeder neuen Meldung und ist dort immer leer (Altzeilen sind längst gemeldet), mit doppelter Klammer.
**Ort:** `templates/email/organisation/internal_notification.html.twig:42`
**Vorschlag:** Die Zeile nur mit Altwerten ausgeben.

**Behoben 2026-12-11** (`/sdd-build 15`): Zeile nur bei früherer Angabe, Beschriftung „Sponsoring – Frühere Angabe (vor
dem Paket)“. Test: `WaitlistLegacyTest::testBf195AltzeileNurMitAltwertenUndMitEinfacherKlammer` (beide Hälften rot gesehen).

## Hinweise (kein Befund)

- **H-1 · Latente Doppelmaskierung.** `show.html.twig:26/37/39` reicht die Ausgabe von `include('_periods')` als
  `%periods%` in `|trans`; das Ergebnis wird erneut maskiert. Heute ohne Wirkung (kein `'`, `&`, `<` in Monatsnamen und
  `sponsor.period.*`, fünf Sprachen geprüft), aber ein Apostroph im Verbindungswort erschiene als `&#039;`.
- **H-2 · Der Paketpreis steht in zwei lokalen Checkpoint-Refs des Werkzeugs T3** (`refs/t3/checkpoints/…`, Spec und
  Index vor dem Bau). Nicht auf GitHub (`git ls-remote origin`: 0 Refs unter `refs/t3`). Wer je `git push --mirror` oder
  `refs/*` pusht, veröffentlicht ihn (Decision Log #7).
- **H-3 · Drei Prüfläufe des Baus sind schwächer als ihr Kriterium** (Muster BF-64/BF-117):
  `SitemapSponsorTest::testAk41KuenftigeUndEntfernteFehlen` prüft einen entfernten Slug ohne Eintrag (wahr unabhängig
  vom Code, BF-188 bliebe grün); `SponsorAccessibilityTest::testAk04JedesLogoHatAlt` läuft mit `each()` ohne
  Mindestzahl; `SponsorShowTest::testAk18…` fällt bei fehlendem `lang` auf `'de'` zurück und prüft nur `/de/`. AK-18
  und AK-14 sind mit `Qa15SponsorSeitenTest` nachgezogen.
- **H-4** · Der Footer-Bereich erscheint auch im Verwaltungsbereich (laut Abschlussbericht gewollt, unschädlich).
- **H-5** · Französisch „Site web de Alpha S.à r.l.“ (Elision fehlt bei Vokal), Portugiesisch „janeiro 2026“ statt
  „janeiro de 2026“ — Kosmetik, namensabhängig.
- **H-6** · `transliterator_transliterate()` braucht `ext-intl`; `composer.json` verlangt sie nicht, Dockerfile und CI
  installieren sie. Ohne sie bräche die Sortierung bei gleichem Beginn.
- **H-7** · `vendor/bin/php-cs-fixer` fehlt, `lint:container` scheitert vorbestehend (Webauthn) — beides nicht vom
  Feature.

## Neue Tests

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Unit/Sponsor/Qa15SponsorTest.php` | 9 Datenfälle Tageswechsel mit Serveruhr in UTC (Sommer, Winter, Herbstumstellung), 2 Reproduktionen | AK-24, EC-02, EC-12; BF-188, BF-189 (übersprungen, solange offen) |
| `tests/Functional/Sponsor/Qa15SponsorSeitenTest.php` | AK-18 in fünf Sprachen, AK-14 Übersicht + Logoreihe in fünf Sprachen, 1 Reproduktion | AK-14, AK-18; BF-188 (übersprungen) |
| `tests/Integration/Sponsor/Qa15BrevoLaufzeitTest.php` | 1 (beide Laufzeiten) | Katalogfrage 2: Laufzeit geht nicht nach Brevo, am tatsächlichen Payload |

Gegenproben: AK-14/AK-18 rot mit „(monatlich)“ in der Karte bzw. ohne `lang` am Zitat (10 von 10), Brevo rot mit einem
Attribut, das im Payload steht. Scharf: `QA15_REPRO=1 php bin/phpunit tests/Unit/Sponsor/Qa15SponsorTest.php
tests/Functional/Sponsor/Qa15SponsorSeitenTest.php` → 3 rot (`qa/15/reproduktionen-scharf.ausgabe.txt`). Wer einen
Befund behebt, entfernt den Aufruf `offen(…)` bzw. das `markTestSkipped` — und ändert sonst nichts an der Prüfung.

## Nächster Schritt

1. **Wegwerf-Datenbank löschen** (die Leitplanke lässt das nur den Menschen tun):
   `! DATABASE_URL='mysql://root:root@127.0.0.1:3306/endlech_qa15?serverVersion=8.0&charset=utf8mb4' php bin/console doctrine:database:drop --force --env=dev`
2. **`/sdd-klaeren 15`** — BF-190 (AK-10 auf die gemessenen Seiten fassen oder hinnehmen) und die Frage, ob BF-188 vor
   dem ersten Eintrag behoben sein muss.
3. **`/sdd-deploy 15`** — kein blockierender Befund. Bis BF-188 behoben ist: beim Entfernen Eintrag **und** Logodatei
   löschen und `php bin/phpunit tests/Unit/Sponsor` laufen lassen.
4. Nicht blockierend: **`/sdd-build 15`** mit BUG-01 bis BUG-08 (BF-188 bis BF-195), danach `/sdd-qa 15`.
5. AK-26 (gestoppte Zeit beim ersten echten Sponsor einschließlich Ausrollen), AK-47 und AK-48 (T22) nach der
   Auslieferung nachholen und hier eintragen.

---

# Nachprüfung · Überarbeitung vom 2026-10-28 (AK-49 bis AK-55, EC-13, EC-14)

Stand: 2026-10-28 · Geprüft gegen `spec.md` in der Überarbeitung vom 2026-10-28 (Decision Log #29–#33), den Nachtrag in
`design.md` und `tasks.md` (T23–T28, Abschlussbericht-Nachtrag) · in eigener Session, ohne Bauverlauf · Stand des Baus:
weiterhin uncommittet auf `feature/15-sponsoren`. Der erste Abschnitt oben gilt für AK-01 bis AK-48 und bleibt stehen.

**Wie geprüft wurde.** Der Entwicklungsserver lief bereits (`symfony server:start -d --no-tls --port=8000`, gegen die
Wegwerf-Datenbank `endlech_qa15` aus dem ersten Durchlauf) und wurde weder neu gestartet noch umkonfiguriert. In
`SponsorRegistry` standen vorübergehend **sechs Probe-Einträge zusätzlich** zum lokalen Beispiel Wonschstär (Abschrift
`qa/15/N-probe-registry.php.txt`): „Ëmil & Fils "Q" S.à r.l.“ (Website, Zitat, drei Profile, Beschreibung mit
`<script>`, `<b>`, `&amp;`, Anführungszeichen, `{{ 7*7 }}`, `%name%` und Zeilenumbrüchen, eine Instagram-Adresse mit `"`),
„Nur Profil SA“ (nur LinkedIn), „Ohne Alles ASBL“ (weder Website noch Profil noch Beschreibung), „Grenze GmbH“ (genau
500 Zeichen je Sprache), „Ehemals Profil AG“ (beendet, mit Website, drei Profilen, Beschreibung, Zitat), „Künftig SA“
(Beginn 2026-11-15, mit Beschreibung und Profil); dazu drei Logos als Kopien der Testlogos. Für den Prüflauf kamen
danach 14 absichtlich falsche Einträge hinzu. Die Sitemap des Entwicklungsservers antwortete **429** (Deckel 60/Std. vom
ersten Durchlauf verbraucht); sie und vier Sponsorenseiten wurden deshalb mit der **Produktionsverdrahtung** gerendert
(Kernel `prod`, `debug=false`, Cache unter `/tmp`, andere Client-Adresse). Browser: Vorschau-Chrome 1280 × 800 und
390 × 844. Gegenproben der neuen Funktionstests durch vorübergehende Änderungen an `show.html.twig`. **Nachher:**
Registry byte-gleich zum Ausgangszustand (SHA-256 `1dfee822…`, das markierte Beispiel Wonschstär unverändert), im
Logo-Verzeichnis nur `wonschstaer.webp` (`55cca141…`), `show.html.twig` byte-gleich (`a68e4198…`), Server läuft wie
vorgefunden, die Zeilen dieser Session in `var/log/dev.log` und `var/log/test.log` abgeschnitten.

## Fazit (Nachprüfung)

**Production-ready: ja — mit Vorbehalten. Kein Befund ist *kritisch* oder *hoch*.**

Die Überarbeitung trägt im Hauptweg. Die Sponsorenseite zeigt unter „Über <Name>“ die Fassung der Seitensprache, in
allen fünf Sprachen. 500 Zeichen erscheinen vollständig, und ohne Beschreibung fehlt der Abschnitt ganz. Je Profil steht
ein Textlink mit dem Plattformnamen, angesagt als „<Plattform> von <Name>“. Er trägt `rel="sponsored noopener"`, hat kein
Ziel-Fenster und ist 48 px hoch. Bei Ehemaligen fallen alle Links nach außen weg, die Beschreibung bleibt. Nichts wird
von Instagram, Facebook oder LinkedIn geladen. Ein Klick auf ein Profil löst keinen Zählaufruf aus, auch bei echter
Navigation nicht. Auszeichnung in der Beschreibung bleibt Text. 17 Tarnadressen für Profile weist der Prüflauf ab, ebenso
die Rückstrich-Parserdifferenz. Restaurantseiten, Startseite und Liste sind mit und ohne die neuen Einträge byte-gleich
bis auf den Footer (29 Seiten).

Drei neue Befunde, alle nachgestellt:

- **BF-196 (mittel)** — **AK-51 durchgefallen:** Ein ausgeschriebener Eurobetrag passiert den Prüflauf („500 Euro“,
  „500 euros“, „50EUR“, „50 EURO“, „50 eur“). Die Regel kennt nur `€` und `EUR` mit Wortgrenze, Groß-/Kleinschreibung
  zählt. Laufzeitwörter („monatlich“, „jährlich“, AK-14) prüft sie gar nicht. Die Beschreibung ist das erste
  Freitextfeld auf der Sponsorenseite. Sie ist die einzige Stelle, an der ein Betrag in eine Sponsorenseite gelangen
  kann. Dann stünde der Paketpreis öffentlich, den Decision Log #7 bewusst zurückhält.
- **BF-197 (niedrig)** — Ein `null` in Beschreibung oder Profil („kommt noch“) bricht den Prüflauf mit `TypeError` ab.
  Er nennt dann weder Sponsor noch Sprache und verschluckt alle übrigen Verstöße. Auf der Seite fehlt der Abschnitt in
  dieser Sprache lautlos.
- **BF-198 (niedrig)** — **EC-13 durchgefallen, zweite Hälfte:** Ein Zeilenumbruch wird `<br>` im selben `<p>`, kein
  Absatz. Der Entwurf widerspricht sich (Zeile 309 „→ Absatz“, Zeile 320 „`nl2br`“). Der Prüflauf des Baus prüft „bleibt
  ein Umbruch“.

**Die Vorbehalte:** Alle des ersten Durchlaufs gelten weiter: BF-190 braucht eine Entscheidung, AK-26, AK-47 und AK-48
sind nicht prüfbar, BF-188 betrifft das Entfernen. **Neu:** BF-196 sollte behoben sein, bevor der erste Sponsor mit
Kurzbeschreibung eingetragen wird. Bis dahin liest der Betreiber jede Fassung selbst auf Beträge und Laufzeitwörter
gegen. **Und das lokale Beispiel „Fondatioun Wonschstär“ muss vor dem Commit heraus** (H-8): Kein Prüflauf merkt es, und
committet stünde ein Sponsor ohne Vereinbarung im Footer jeder Seite und in der Sitemap.

| | Anzahl |
|---|---|
| Neue Akzeptanzkriterien geprüft | 7 von 7 (AK-49 bis AK-55) |
| davon bestanden | 6 |
| davon durchgefallen | 1 (AK-51) |
| **nicht prüfbar** | 0 |
| Neue Edge Cases | 2 von 2 ausgeführt: EC-14 bestanden, **EC-13 durchgefallen** (zweite Hälfte) |
| Bisherige Kriterien erneut ausgeführt (von der Überarbeitung berührt) | 16, alle bestanden |
| Tests neu geschrieben | 42 in zwei Dateien (davon 9 Reproduktionen, übersprungen, solange offen) |
| Tests grün | 33 von 33; die 9 Reproduktionen scharf geschaltet: 9 rot, wie erwartet |
| Volle Suite gelaufen | **1816 Tests, 0 Fehlschläge**, 10 398 Zusicherungen, 28 übersprungen (vor den neuen QA-Tests: 1774 / 19, gleich dem Abschlussbericht-Nachtrag) |
| Regression: berührte Features | 4 (B24, 10, 11, 02) + Feature 15 selbst, Hauptweg bestanden 4 |

## Neue Akzeptanzkriterien im Einzelnen

„Server“ heißt: Entwicklungsserver mit den Probe-Einträgen, Uhr = Systemuhr (2026-10-28). „Prod-Kernel“: Produktionsverdrahtung, siehe oben.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-49 | ✅ bestanden | Server, fünf Sprachen, Wonschstär und Ëmil & Fils: `h2` „Iwwer / Über / À propos de / About / Sobre <Name>“, darunter genau die Fassung der Seitensprache. Jede Fassung trägt eine Sprachmarke (`LB-EMIL` …) und steht nur auf ihrer eigenen Seite. „Grenze GmbH“ zeigt genau 500 Zeichen je Sprache vollständig (500 von 500, letztes Zeichen erhalten), auch im Prod-Kernel. Tests: `SponsorShowTest::testAk49…` (5 Sprachen) und neu `Qa15NachpruefungSeitenTest::testAk49BeschreibungVon500ZeichenStehtVollstaendig` (5; Gegenprobe: auf 499 Zeichen gekürzt → 5 rot). Screenshot `qa/15/N-AK-49-EC-13-beschreibung-sonderzeichen-390px.png` |
| AK-50 | ✅ bestanden | Server, fünf Sprachen: „Nur Profil SA“ und „Ohne Alles ASBL“ haben weder Überschrift „Über …“ noch einen leeren Kasten (erste `h2` ist „Wofür das Geld verwendet wird“). `SponsorShowTest::testAk50…` |
| AK-51 | ❌ durchgefallen | Prüflauf über die Produktionsquelle (`SponsorRegistryTest`) mit falschen Einträgen. Gemeldet, je mit Sponsor, Sprache und Angabe: fehlendes `pt`, leeres `fr`, 501 Zeichen in `de`, „50 €“ in `en`. **Ungemeldet:** „500 Euro“ (`lb`), „500 euros“ (`fr`), „50EUR“ (`de`) → BUG-09 (BF-196). `'pt' => null` → `TypeError` statt Meldung, ein weiterer Fehler danach fehlt → BUG-10 (BF-197). 500 Zeichen grün, 501 rot in jeder Sprache (neu `Qa15NachpruefungTest::testAk51Grenze…`). Ausgabe `qa/15/N-AK-51-AK-53-prueflauf-fehlerhafte-eintraege.txt` |
| AK-52 | ✅ bestanden | Server, fünf Sprachen: je Profil ein Link mit Text „Instagram“, „Facebook“ oder „LinkedIn“, in der Reihenfolge des Enums. Eingetragen war `linkedin, instagram, facebook`, ausgegeben wird Instagram, Facebook, LinkedIn. `href` ist genau der Eintrag, `rel="sponsored noopener"`, kein `target`, die Attribute sind nur `href`, `rel`, `aria-label`, `class`. Browser: zugänglicher Name „Instagram von Ëmil & Fils "Q" S.à r.l.“ (lb „vun“, fr/pt „de“, en „<Name> on Instagram“, siehe H-12). Bei 390 px sind die Links 48 px hoch, ohne waagerechtes Scrollen. Wonschstär hat kein LinkedIn, also auch keinen LinkedIn-Link. Tests: `SponsorShowTest::testAk52…` und neu `testAk52NameUndAdresseMitSonderzeichen` (Gegenprobe `\|raw` am `aria-label` → rot). Screenshot `qa/15/N-AK-52-profillinks-390px.png` |
| AK-53 | ✅ bestanden | Prüflauf: `http://`, `instagram.com.evil.example`, Facebook-Profil auf `linkedin.com` und `tiktok` → je gemeldet mit Sponsor und Plattform. Angriffsdurchlauf: 17 Tarnadressen abgewiesen — Benutzerteil vor fremdem Host, `?@`, `#@`, Rückstrich vor `@` und im Host, Tabulator, Leerzeichen, `%2e`, Plattform als Pfad oder Präfix, Name ohne Punkt, kyrillisches а, Punycode, `fb.me`, `lnkd.in`, `javascript:`, `//` (neu `Qa15NachpruefungTest::testAk53Tarnadresse…`). Übliche Schreibweisen (`WWW.INSTAGRAM.COM`, `m.facebook.com`, `lu.linkedin.com`) bleiben gültig. Weiterleiter der Plattformen selbst: H-9 |
| AK-54 | ✅ bestanden | Server, fünf Sprachen: „Ehemals Profil AG“ (Website, drei Profile, Beschreibung) zeigt die Beschreibung, 0 Links nach außen, keine Linkzeile. Prod-Kernel `/fr/…`: 200, keine Adresse von Website oder Plattform im Dokument. Neu `testAk54EhemaligBehaeltBeschreibungVerliertAlleLinks` (5; Gegenprobe „Linkzeile auch bei Ehemaligen“ → 5 rot) |
| AK-55 | ✅ bestanden | Browser `/de/sponsoren/emil-fils` (drei Profile, nach Scrollen bis zum Footer): 46 Ressourcen, 0 von fremdem Ursprung, 0 von `instagram`, `facebook`, `fbcdn`, `linkedin`, `licdn`, kein `iframe`, kein `svg` in `<main>`. Server: auf 190 Sitemap-Seiten keine Ressource von einer Plattform. **Klick:** Zählskript mit den Attributen aus `base.html.twig` eingehängt. Positivprobe: Der Seitenaufruf ging an `/api/send`. Danach drei Klicks auf die Profillinks bei unterdrückter Navigation: 0 weitere Aufrufe (`fetch`, `sendBeacon`, XHR). Zweiter Durchgang mit **echter Navigation** auf einen zweiten Ursprung: Netzwerkmitschnitt und Serverprotokoll zeigen den Seitenaufruf (21:25:56 UTC) und die Navigation (21:26:07), dazwischen und danach kein `/api/send`. `data-performance` ist nicht gesetzt, also kein Versand bei `pagehide`. Die Zielseite erfährt `document.referrer` = `http://127.0.0.1:8000/` (nur Ursprung), `opener` ist `null`. Tests: `SponsorIntegrityTest::testAk55…` und neu `testAk55DreiPlattformenNurAlsLinkziel` (Gegenproben: Plattformsymbol von dort → rot, `data-action` am Link → rot) |

## Neue Edge Cases

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-13 | ❌ durchgefallen (zweite Hälfte) | **Erste Hälfte bestanden:** In fünf Sprachen stehen `<script>alert("…")</script>`, `<b>…</b>`, `&amp;`, „…“, '…', "…", `{{ 7*7 }}` und `%name%` als Text da. In `<main>` gibt es 0 `<b>` und 0 `<script>`, im Quelltext steht `&lt;script&gt;` (Screenshot). **Zweite Hälfte nicht:** „ein Zeilenumbruch bleibt ein Absatz“ — `nl2br` setzt `<br />` in dasselbe `<p>`. Ein einzelner Umbruch erscheint als neue Zeile ohne Absatzabstand, und ein Screenreader liest einen einzigen Absatz → BUG-11 (BF-198) |
| EC-14 | ✅ bestanden | Server, fünf Sprachen: „Nur Profil SA“ (LinkedIn, keine Website) hat eine Linkzeile mit genau einem Link. „Ohne Alles ASBL“ hat keine Linkzeile; das einzige `<ul>` in `<main>` ist „Was … nicht bekommt“. Neu `testEc14OhneWebsiteUndOhneProfilKeineLinkzeile` (Gegenprobe „Linkzeile immer“ → rot) |

## Regression

Volle Testsuite: `php bin/phpunit` → **1816 Tests, 0 Fehlschläge**, 10 398 Zusicherungen, 28 übersprungen
(`qa/15/N-volle-suite.ausgabe.txt`). Vor den neuen QA-Tests liefen 1774 Tests mit 0 Fehlschlägen und 19 übersprungenen,
wie im Abschlussbericht-Nachtrag. Der erste Durchlauf lief mit 1753, die Zahl ist gewachsen. Dazu `lint:twig
templates/sponsor` (6 Dateien) und `lint:yaml translations` (30 Dateien) grün.

**Umfang der Überarbeitung.** `git diff` trennt sie nicht vom ersten Bau, alles ist uncommittet. Bestimmt wurde sie über
die Dateien, die nach dem ersten Durchlauf geändert wurden (`find -newermt '2026-10-28 21:56'`):
`src/Sponsor/{Sponsor,SponsorPlatform (neu),SponsorRules,SponsorRegistry}.php`, `templates/sponsor/show.html.twig`, fünf
`messages.*.yaml` (zwei Schlüssel), Tests (`SponsorRulesTest`, `SponsorRegistryTest`, `SponsorShowTest`,
`SponsorIntegrityTest`, `TestSponsors`, `Qa15SponsorTest` nur um das neue Argument erweitert; die Reproduktionen BF-188
und BF-189 bleiben scharf rot), `CLAUDE.md`, `docs/data-model.md`, `docs/datenschutz.md` und das Beispiel-Logo. Außerhalb
von Feature 15 liegen nur die Kataloge und die Dokumentation.

**Von der Überarbeitung berührte bisherige Kriterien, erneut ausgeführt:**

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01 | ✅ | Server: Auf allen 190 Sitemap-Seiten (fünf Sprachen) trägt der Footer dieselben fünf Logos in derselben Reihenfolge, nach Beginn geordnet |
| AK-08 / AK-09 | ✅ | 29 Seiten (fünf Startseiten, Liste de/fr, 22 Detailseiten) mit Probe (fünf aktive, ein ehemaliger) und im Ausgangszustand (ein aktiver) verglichen: 29 von 29 byte-gleich nach Entfernen des Footer-Bereichs und der Debug-Leiste. Keine Beschreibung und kein Profil außerhalb der eigenen Sponsorenseite (190 Seiten durchsucht) |
| AK-12 / AK-15 | ✅ | Übersicht: fünf aktive, „Ehemals Profil AG · Januar 2025 – September 2026“ unter „Bisher unterstützt von“; dort weder Beschreibung noch Profil |
| AK-14 | ✅ | Sponsorenseiten in fünf Sprachen mit Beschreibungen: kein Betrag, keine Laufzeit (Probe-Inhalte). Die Absicherung für echte Einträge ist zu schwach → BF-196 |
| AK-16 / AK-17 / AK-20 / AK-21 | ✅ | Ëmil & Fils: alle Teile aus AK-16; Website-`href` genau `https://example.com/emil?x=1`, `rel="sponsored noopener"`. Ohne Website kein Website-Link, Ehemalige ohne Website-Link — die Bedingung der Linkzeile wurde geändert (Website **oder** Profil) |
| AK-18 / AK-19 | ✅ | Zitat weiter `blockquote lang="fr"`, gezeichnet „— Ëmil & Fils "Q" S.à r.l.“ (`Qa15SponsorSeitenTest` grün) |
| AK-22 | ✅ | `/de/sponsoren/gibt-es-nicht` → 404 |
| AK-23 | ✅ | „Künftig SA“ (mit Beschreibung und Profil) → 404 in fünf Sprachen, auch im Prod-Kernel; nicht in Footer, Übersicht, Sitemap |
| AK-26 (Teil) | ✅ / ⚠️ | Sechs neue Sponsoren mit Beschreibung in fünf Sprachen waren ohne Katalogänderung in allen fünf Sprachen live. Die Ausrolldauer ist weiterhin nicht prüfbar |
| AK-40 / AK-41 | ✅ | Prod-Kernel: Sitemap mit **190 = (21 + 11 + 6) × 5** Einträgen, „Künftig SA“ fehlt, gegen `sitemap-mit-sprachverweisen.xsd` gültig |
| AK-42 / AK-46 | ✅ | siehe AK-55; Website-Link ohne `data-*`, kein Zählaufruf |
| EC-09 | ✅ | alle Serverprüfungen mit curl, also ohne JavaScript |

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| B24 | zwei neue Schlüssel in fünf Katalogen | ✅ | `CatalogueCompletenessTest` grün (volle Suite); Überschrift und Linkname in fünf Sprachen gerendert |
| 10 | Sponsorenseiten in der Sitemap, jetzt mit neuen Daten | ✅ | Prod-Kernel: 190 Einträge, Schema gültig; `SitemapSponsorTest`, `SeoRouteCoverageTest` grün |
| 11 | Seitenaufruf der Sponsorenseite, kein Klickereignis | ✅ | Payload im Browser: `url` `/de/sponsoren/emil-fils`, `title`, `screen`, `language`, kein Ereignis beim Klick; `CollectControllerTest` grün |
| 02 | neue Überschrift und Linkzeile | ✅ | Überschriftenfolge `h1` → `h2` „Über …“ → `h2` …; Links 48 px; 390 px ohne waagerechtes Scrollen (`scrollWidth` = `clientWidth`); `HeadingOrderTest`, `SponsorAccessibilityTest` grün |

Die übrigen Features aus dem ersten Durchlauf (B15, B22, B16, 05, B13, B05/B06) berührt die Überarbeitung mit keiner
Datei. Ihre Prüfläufe sind in der vollen Suite grün, B05/B06 zusätzlich über den AK-08-Vergleich. Ihre Hauptwege wurden
nicht erneut von Hand gegangen; es gelten die Ergebnisse des ersten Abschnitts.

**Abschlussbericht-Nachtrag gegengeprüft:** „6 von 6 Aufgaben“, die Testzahlen (10 Regelfälle, 10 Seitentests,
1 Integritätstest), „1774, 19 übersprungen“ und „fb.me, lnkd.in werden abgewiesen“ stimmen. **Nicht** stimmt „Offene
Akzeptanzkriterien: keine aus der Überarbeitung“: AK-51 (Eurobetrag) und EC-13 sind nicht erfüllt. Die Weiterleiter der
Plattformen selbst passieren (H-9).

## Sicherheitsprüfung (Nachprüfung)

Angriffsdurchlauf für die neuen Eingaben, Kurzbeschreibung und Profiladressen. Sie kommen nur vom Betreiber und
vom Sponsor über die Vereinbarung, nicht von Besuchern. Geprüft wurde trotzdem, was eine fehlerhafte oder
untergeschobene Angabe anrichtet.

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Beschreibung: Auszeichnung, Skript, Vorlagensyntax | bestanden | `<script>`, `<b>`, `&amp;`, drei Arten Anführungszeichen, `{{ 7*7 }}` und `%name%` in fünf Sprachen als Text; 0 ausgeführte Elemente; kein `\|raw`, `nl2br` maskiert vorher |
| Profiladresse: Ausbruch aus dem Attribut | bestanden | `https://www.instagram.com/emil"onmouseover="alert(1)` besteht den Prüflauf (gültige URL) und wird zu `&quot;`. Der Browser sieht einen Link mit den Attributen `href`, `rel`, `aria-label`, `class` und dem Ziel `https://www.instagram.com/emil%22onmouseover=%22alert(1)` |
| Profiladresse: getarnter fremder Server | bestanden | 17 Tarnadressen abgewiesen. Die Parserdifferenz `https://evil.example\@www.instagram.com/` (PHP liest den Host `www.instagram.com`, ein Browser `evil.example`) fängt `FILTER_VALIDATE_URL` ab |
| Profiladresse: Weiterleiter der Plattform | Hinweis H-9 | `l.facebook.com/l.php?u=…`, `l.instagram.com/?u=…`, `www.linkedin.com/redir/redirect?url=…` werden angenommen |
| Name im `aria-label` | bestanden | `Ëmil & Fils "Q" S.à r.l.` → `aria-label="Instagram von Ëmil &amp; Fils &quot;Q&quot; S.à r.l."` |
| Fremde Ressourcen, Einbettungen | bestanden | siehe AK-55 |
| PII an externe Dienste | bestanden | Umami: nur der Seitenaufruf, tatsächlicher Payload `{"website":…,"screen":"1920x1080","language":"en-US","title":"Ëmil & Fils \"Q\" S.à r.l. · Sponsoren · Endlech.lu","hostname":"127.0.0.1","url":"…/de/sponsoren/emil-fils","referrer":""}`, kein Ereignis beim Klick. Die Plattform erfährt beim Klick nur den Ursprung |
| PII in Logs | bestanden | kein Logger in `src/Sponsor`, Controller oder Erweiterung; die Überarbeitung schreibt nichts |
| Zugriff (IDOR) | bestanden | künftiger Sponsor mit Beschreibung und Profil → 404 (fünf Sprachen, Prod-Kernel); die Beschreibung steht nirgends außer auf der eigenen Seite |
| Rate Limit | unverändert | keine neue Route, keine Mail, kein Geheimnis; der Sitemap-Deckel greift weiter (429 am Entwicklungsserver) |
| Prüfung erst im Prüflauf | Hinweis H-10 | eine ungeprüfte Profiladresse (`javascript:` …) landet zur Laufzeit im `href` — wie die Website, so entworfen |

## Fehler (Nachprüfung)

### BUG-09 · Ein ausgeschriebener Eurobetrag in der Kurzbeschreibung passiert den Prüflauf — mittel (BF-196)

**Betrifft:** AK-51 („nennt einen Eurobetrag → ein Prüflauf schlägt fehl“), mittelbar AK-14 und Decision Log #7
**Reproduktion:**
1. In `SponsorRegistry` einen Eintrag mit vollständiger Beschreibung anlegen und eine Fassung auf
   `'lb' => 'Mir bezuelen 500 Euro am Joer.'` setzen (ebenso `'fr' => 'Nous versons 500 euros par an.'` oder
   `'de' => 'Ab 50EUR im Monat.'`).
2. `php bin/phpunit tests/Unit/Sponsor/SponsorRegistryTest.php`
**Erwartet:** rot, mit Sponsor, Sprache und Angabe.
**Tatsächlich:** grün. Gemeldet werden nur `€` und `EUR` als eigenes Wort. Ungemeldet bleiben „Euro“, „euros“, „EURO“,
„eur“ und „50EUR“, also die übliche Schreibweise im Fließtext aller fünf Sprachen. Laufzeitwörter („monatlich“,
„jährlich“, „par an“), die AK-14 auf einer Sponsorenseite ausschließt, prüft die Regel gar nicht. Seit der Überarbeitung
ist die Beschreibung das einzige Freitextfeld der Seite. `CLAUDE.md` nennt „kein Eurobetrag“ als geprüfte Regel. Der
Satz „`Sponsor` hat strukturell kein Feld für Betrag“ trägt nicht mehr, denn die Beschreibung kann alles enthalten.
Reproduktion: `Qa15NachpruefungTest::testBf196…` (8 Fälle, scharf mit `QA15_REPRO=1`: rot).
**Ort:** `src/Sponsor/SponsorRules.php:185` (`/€|\bEUR\b/u`); Entwurf `design.md:342` („kein `€`/`EUR`“).
`SponsorRulesTest.php:113–114` prüft genau die zwei Formen, die die Regel kennt, nicht das Kriterium.
`SponsorIntegrityTest.php:101` hat im selben Feature eine schärfere Definition (`/i`, Dezimalbetrag, Laufzeitwörter in
fünf Sprachen), prüft aber nur die Testsponsoren.
**Vorschlag:** In `SponsorRules` dieselbe Definition wie im Integritätstest verwenden, ergänzt um `euro(s)?` ohne
Wortgrenze vor der Zahl und Groß-/Kleinschreibung. Im Test die ausgeschriebenen Formen je Sprache prüfen.

**Behoben 2026-12-11** (`/sdd-build 15`, nach der Entscheidung: Laufzeitwörter bleiben erlaubt): Regel
`/€|(?<!\p{L})eur(?:os?)?(?!\p{L})/iu` nach Entfernen unsichtbarer Zeichen (weiches Trennzeichen, Breite null).
`design.md:342` berichtigt. Tests: `Qa15NachpruefungTest::testBf196…` scharf (8, rot gesehen), neu
`SponsorRulesTest::testBf196…` (9 Schreibweisen je fünf Sprachen; „Europa“, „leur“, „Eure“, „heure“, Laufzeitwörter
bleiben erlaubt — Gegenprobe ohne Entfernen unsichtbarer Zeichen rot).

### BUG-10 · `null` in Beschreibung oder Profil bricht den Prüflauf ohne Nennung ab — niedrig (BF-197)

**Betrifft:** AK-51 („nennt Sponsor, Sprache und Angabe“), AK-53 („nennt Sponsor und Plattform“)
**Reproduktion:** Eintrag mit `description: [… 'pt' => null]` oder `profiles: ['instagram' => null]`, dazu ein zweiter
Eintrag ohne `pt`; `php bin/phpunit tests/Unit/Sponsor/SponsorRegistryTest.php`.
**Erwartet:** zwei Meldungen mit Sponsor und Sprache bzw. Plattform.
**Tatsächlich:** `TypeError: trim(): Argument #1 ($string) must be of type string, null given` (bzw.
`str_starts_with()`); der zweite Eintrag wird nicht mehr gemeldet. Zur Laufzeit fehlen der Abschnitt auf `/pt/` und der
Instagram-Link lautlos. Der Prüflauf ist immerhin rot, die Zusage hält, nur die Meldung nicht — deshalb niedrig.
Reproduktion: `Qa15NachpruefungTest::testBf197…` (scharf: Fehler).
**Ort:** `src/Sponsor/SponsorRules.php:179` (`trim($text)`), `:209` (`str_starts_with($url, …)`) unter `strict_types`.
**Vorschlag:** Nicht-Zeichenketten wie „fehlt“ bzw. „keine https://-Adresse“ melden, bevor gekürzt oder verglichen wird.

**Behoben 2026-12-11** (`/sdd-build 15`): `null` wird mit Sponsor und Sprache bzw. Plattform gemeldet, die übrigen
Verstöße bleiben. Test: `Qa15NachpruefungTest::testBf197…` scharf (TypeError gesehen, grün).

### BUG-11 · Ein Zeilenumbruch in der Kurzbeschreibung wird kein Absatz — niedrig (BF-198)

**Betrifft:** EC-13, zweite Hälfte („ein Zeilenumbruch bleibt ein Absatz“)
**Reproduktion:** Beschreibung `"Erste Zeile\nZweite Zeile\n\nDritter Absatz"`, Sponsorenseite aufrufen.
**Erwartet:** je Absatz ein `<p>` (oder, falls nur die Leerzeile einen Absatz meinen soll, das so in der Spec).
**Tatsächlich:** ein `<p>` mit `Erste Zeile<br />Zweite Zeile<br /><br />Dritter Absatz`. „Zweite Zeile“ steht ohne
Absatzabstand direkt darunter (Screenshot `qa/15/N-AK-49-EC-13-…png`), und ein Screenreader springt nicht von Absatz zu
Absatz. Der Entwurf widerspricht sich (`design.md:309` „Zeilenumbruch → Absatz“, `:320` „danach `nl2br`“). Der Prüflauf
`SponsorShowTest::testEc13…` heißt im Docblock „ein Zeilenumbruch bleibt ein **Umbruch**“ und prüft `<br>`.
**Ort:** `templates/sponsor/show.html.twig:58`
**Vorschlag:** Die Beschreibung an Leerzeilen in Absätze teilen (je `<p>`, darin `nl2br`). Andernfalls EC-13 in der Spec
neu fassen — dann über `/sdd-klaeren 15`.

**Behoben 2026-12-11** (`/sdd-build 15`, nach der Entscheidung „jede Zeile ein eigenes `<p>`“): je nicht leere Zeile ein
`<p>`, `\r\n` wie `\n`, kein `nl2br`. `design.md` (Zeilen 320, 347) bereinigt. Test:
`SponsorShowTest::testEc13BeschreibungWirdAlsTextGezeigt` neu gefasst (prüfte vorher „bleibt ein Umbruch“; rot gesehen).

## Hinweise (Nachprüfung, kein Befund)

- **H-8 · Das lokale Beispiel „Fondatioun Wonschstär“ muss vor dem Commit heraus**, samt
  `assets/images/sponsors/wonschstaer.webp`, so wie im Eintrag selbst und im Abschlussbericht vermerkt. Kein Prüflauf
  merkt es: `SponsorRegistryTest` ist mit ihm grün, und Footer jeder Seite, Übersicht, Faktenblatt („Ein aktiver Sponsor“)
  und Sitemap (fünf Sprachen) führen es. Committet und ausgerollt stünde ein Sponsor ohne Vereinbarung (VB-01) mit einer
  nicht freigegebenen Beschreibung öffentlich da, und er bliebe im öffentlichen Verlauf. Das ist kein Befund am Feature.
- **H-9 · Die Host-Regel lässt die Weiterleiter der Plattformen durch.** `l.facebook.com/l.php?u=…`,
  `l.instagram.com/?u=…`, `www.linkedin.com/redir/redirect?url=…` und jeder Pfad auf der Plattform (auch die Startseite)
  gelten als Profil. Wie weit das zu einem fremden Ziel trägt, hängt von den Zwischenseiten der Plattformen ab. AK-53
  verlangt nur den Host, deshalb kein Befund. Ebenso wenig unterscheidet die Regel LinkedIn-Personenprofile (`/in/…`) von
  Firmenseiten (`/company/…`). `docs/datenschutz.md` sagt „Kontaktpersonen erscheinen nicht“; ein Personenprofil als
  „LinkedIn von <Firma>“ wäre genau das (AK-44). Abhilfe wäre ein Pfadmuster je Plattform.
- **H-10 · Zur Laufzeit prüft niemand die Adressen.** `profileLinks()` gibt jede eingetragene Adresse aus, `http://`
  und `javascript:` eingeschlossen. Schutz ist allein `SponsorRegistryTest`, und PHPUnit ist kein Deploy-Gate (wie bei
  der Website und bei BF-188). `SponsorPlatform::owns()` könnte dort still filtern, ohne der Regel „nicht zur Laufzeit
  werfen“ zu widersprechen.
- **H-11 · Prüfläufe der Überarbeitung, die schwächer sind als ihr Kriterium** (Muster BF-64/BF-117/H-3):
  `SponsorRulesTest::testVerstossWirdMitSponsorUndAngabeGemeldet` sucht die Angabe ohne Backticks. „en“ steckt auch in
  „n**en**nt ei**n**en“, „it“ in „Webs**it**e“, die Sprache in der Meldung ist für diese Fälle also nicht belegt (Gegenprobe
  per `str_contains`). `SponsorIntegrityTest::testAk14…` läuft gegen die Testsponsoren und ist grün, egal was
  `SponsorRules` prüft. `testAk50…` und `testEc14…` prüfen nur „kein `a[rel~=sponsored]`“, eine leere Linkzeile fiele
  nicht auf. `testAk52…` prüft nur `/de/` und ohne Facebook. EC-14, AK-52, AK-54 und AK-55 sind mit
  `Qa15NachpruefungSeitenTest` nachgezogen.
- **H-12 · Sprachfassungen des Linknamens.** Englisch sagt „<Name> on Instagram“ statt „<Plattform> von <Name>“. WCAG
  2.5.3 ist erfüllt, weil der sichtbare Text im Namen steckt; nur die Reihenfolge weicht ab, und geprüft wird nur Deutsch.
  Französisch und Portugiesisch elidieren nicht: „À propos de Ëmil …“, „Instagram de Ëmil …“, wie H-5.
- **H-13** · Eine Fassung nur aus geschützten Leerzeichen (`U+00A0`) gilt nicht als leer (`trim()`), die Überschrift
  „Über …“ stünde über unsichtbarem Text. Konstruiert, nur der Vollständigkeit halber.
- **H-14 · Dokumentation.** Die Anleitung „Sponsor eintragen“ in `CLAUDE.md` nennt die Inhaltsregeln aus VB-01 nicht:
  keine Personennamen, keine Angebote, Preise oder Rabatte. Sie prüft nur der Betreiber. „Eine Sprache hinzufügen“
  erwähnt die Sponsorenbeschreibungen nicht; eine sechste Sprache macht `SponsorRegistryTest` für jeden Sponsor mit
  Beschreibung rot, bis eine freigegebene Fassung vorliegt. Das ist gewollt, steht dort aber nicht. Der Docblock in
  `SponsorRegistry` zeigt das Beispiel noch ohne `description` und `profiles`.
- **H-15** · Die Profillinks tragen anders als der Website-Link kein „↗“. Reine Kosmetik.

## Neue Tests (Nachprüfung)

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Unit/Sponsor/Qa15NachpruefungTest.php` | 17 Tarnadressen, übliche Schreibweisen, Grenze 500/501 je Sprache, „nur Zeilenumbrüche = leer“; 8 + 1 Reproduktionen | AK-51, AK-53; BF-196, BF-197 (übersprungen, solange offen) |
| `tests/Functional/Sponsor/Qa15NachpruefungSeitenTest.php` | AK-49 an der Grenze (5 Sprachen), AK-52 mit `&`/`"`, AK-54 (5 Sprachen), EC-14 zweite Hälfte, AK-55 mit drei Plattformen | AK-49, AK-52, AK-54, AK-55, EC-14 |

Gegenproben an `show.html.twig`, je vorübergehend und danach byte-gleich zurückgesetzt. Rot wurden: Linkzeile auch bei
Ehemaligen (5 rot), Beschreibung auf 499 Zeichen gekürzt (5), `|raw` am `aria-label` (1), Linkzeile immer (1),
Plattformsymbol von dort (1), `data-action` am Profillink (1). Grün blieb nur „Profile auch bei Ehemaligen“ bei
weiterhin geschützter Linkzeile, also doppelt abgesichert, kein Loch. Scharf: `QA15_REPRO=1 php bin/phpunit
tests/Unit/Sponsor/Qa15NachpruefungTest.php` → 8 Fehlschläge, 1 Fehler (`qa/15/N-reproduktionen-scharf.ausgabe.txt`).
Wer einen Befund behebt, entfernt den Aufruf `self::offen(…)` und ändert sonst nichts an der Prüfung.

## Nächster Schritt (Nachprüfung)

1. **Vor dem Commit:** das lokale Beispiel Wonschstär samt Logo entfernen (H-8, Betreiber).
2. **`/sdd-klaeren 15`** — BF-190 (AK-10, unverändert offen). Dazu BF-198, falls „Absatz“ in EC-13 nur die Leerzeile
   meinen soll.
3. **`/sdd-deploy 15`** — kein blockierender Befund. **BF-196 vor dem ersten Sponsor mit Kurzbeschreibung beheben**, sonst
   jede Fassung von Hand auf Beträge („Euro“, „euros“) und Laufzeitwörter gegenlesen.
4. Nicht blockierend: **`/sdd-build 15`** mit BUG-01 bis BUG-11 (BF-188 bis BF-198), danach `/sdd-qa 15`.
5. Unverändert: AK-26, AK-47, AK-48 nach der Auslieferung nachholen. Die Wegwerf-Datenbank `endlech_qa15` steht weiter
   (Löschbefehl im ersten Abschnitt).

---

# Nachprüfung · Fehlerauftrag vom 2026-12-11 (BF-188 bis BF-198, BF-153, BF-225, BF-229, BF-231)

Stand: 2026-12-11 · Geprüft gegen `spec.md` (AK-10 in der Fassung vom 2026-11-14, Decision Log #34; OF-04 beantwortet)
und den Abschlussbericht vom 2026-12-11 in `tasks.md` · in eigener Session, ohne Bauverlauf · Stand des Baus:
uncommittet auf `fix/15-sponsoren-befunde`, HEAD `d2897a6` (= `main`). Die beiden Abschnitte oben bleiben stehen. Ihre
BUG-01 bis BUG-11 tragen den Vermerk „Behoben 2026-12-11“ des Baus; die Gegenprobe dazu steht hier.

**Wie geprüft wurde.** Eigener Aufbau außerhalb des Repositorys unter `/tmp/qa15/`. Am Repository wurde nichts
verändert außer den neuen Testdateien, den Nachweisen unter `qa/15/QA3-*` und diesem Bericht.
- **Server:** `php -S 127.0.0.1:8151` mit einem Router (Abschrift `qa/15/QA3-router.php.txt`). Er bootet einen von
  `App\Kernel` abgeleiteten Testkernel (Cache und Log unter `/tmp/qa15`) und legt je Anfrage ein Szenario in
  `InMemorySponsorSource` und `app.sponsor_clock`. Die Szenarien:
  - **voll:** 15 Sponsoren mit Beschreibung in fünf Sprachen, Profilen, Zitat, Pause und Wiederkehr, einem 8 : 1-Logo
    und einem dunklen Logo, dazu einem 13. Sponsor, zwei ehemaligen und einem künftigen
  - **leer**
  - **BF-188:** drei Slugs in `removedSlugs()`, deren Eintrag noch steht
  - **Tageswechsel:** die Uhr minutengenau gestellt
  - **lange Wörter im Namen:** von 15 bis 43 Zeichen

  Die Datenbank `endlech_test` wurde nur gelesen. Die Logos sind GD-Bilder, nur im Testkernel gemappt.
- **Ohne JavaScript:** Anfragen gegen alle 235 Sitemap-Seiten (fünf Sprachen); 108 von 108 Prüfungen bestanden
  (`qa/15/QA3-server-pruefungen.txt`).
- **Browser:** Chromium über Playwright bei 320, 375, 660 und 1280 px, für BF-232 zusätzlich von 640 bis 1024 px; fünf
  Sprachen (`QA3-browser-pruefungen.txt`, Skripte `QA3-browser.mjs.txt` und `QA3-browser2.mjs.txt`).
- **Gegenproben gegen `main`:**
  - BF-195: die Vorlage aus `git show main:…` im selben Twig gerendert
  - BF-232: die Kachel im DOM auf den Stand von `main` zurückgesetzt

  Produktionscode wurde dafür nicht angefasst.
- **Nachher:** Server gestoppt. Testdatenbank, Registry und Templates sind unverändert.

## Fazit (Fehlerauftrag)

**Production-ready: nein.** Die Reparatur von BF-192 hat eine Regression erzeugt (BF-232, *hoch*): Die Seite eines
Sponsors läuft zwischen 640 und 900 px seitlich über, sobald sein Name ein Wort ab etwa 22 Zeichen trägt. Auf `main`
lief dieselbe Seite nicht über.

**Der Auftrag selbst ist erfüllt:** Alle 15 Befunde sind behoben. Jeder ist nachgestellt, keiner nur im Code gelesen:
- **BF-188:** Ein entfernter Slug verschwindet überall, auch wenn sein Eintrag noch steht.
- **BF-189:** Der Prüflauf meldet eine liegengebliebene Logodatei, auch in einem Unterverzeichnis.
- **BF-196:** Die Betragsregel fängt neben den acht Fällen der Reproduktion zehn weitere Schreibweisen.
- **BF-198:** Eine Beschreibung mit Zeilenumbrüchen steht als drei Absätze da, in fünf Sprachen.
- **BF-195:** Die interne Meldung führt die Altzeile nur noch bei Altwerten. Gemessen gegen die Vorlage von `main` und
  über den echten Formularweg.
- **BF-229:** Die Küchen-Etiketten stehen auf allen vier Wegen alphabetisch.
- **BF-231:** Die Übersicht läuft in 105 Aufrufen nicht mehr über.
- **BF-190:** AK-10 in der neuen Fassung ist bestanden, der Befund wandert nach „Akzeptiert“.

Zwei neue Befunde:

- **BF-232 (hoch, Regression aus der Reparatur von BF-192).** Wo die Kachel bisher nachgab, kann jetzt keiner mehr
  nachgeben:
  - `shrink-0` sitzt an beiden Kachelgrößen.
  - Im Kopfband der Sponsorenseite hat der Textblock neben der 240 px breiten Kachel keine Mindestbreite 0.

  Gemessen: „Steuerberatungsgesellschaft Muller“ +68 px bei 640 und +25 px bei 768;
  „Wirtschaftsprüfungsgesellschaft Hoffmann“ +127 px bei 640 und +30 px bei 900. 640 px ist ein 1280-px-Fenster bei
  200 % Zoom. Der Prüflauf `testBf192…` prüft nur die Klasse und bleibt grün. Auf der Produktion ist der Fehler derzeit
  ohne Wirkung (`SponsorRegistry::entries()` ist leer); er trifft den ersten Sponsor mit einem langen zusammengesetzten
  Wort im Namen.
- **BF-233 (mittel).** „50 TEUR“, „20 kEUR“, „2 MEUR“ und „99 Eurocent“ passieren die Betragsregel. Die Regel schließt
  Buchstaben vor und nach „eur“ aus, damit „Europa“, „leur“ und „heure“ erlaubt bleiben; damit fallen auch diese
  Kurzformen heraus. Keine Regression, eine Lücke der Reparatur von BF-196.

Unverändert nicht prüfbar sind AK-26 (Ausrolldauer) und AK-48 (Umami nach dem ersten Sponsor). AK-47 ist bis zum Zählweg
belegt, nicht in Umami selbst.

| | Anzahl |
|---|---|
| Befunde des Auftrags | 15 (BF-188, BF-189, BF-191 bis BF-198, BF-153 Teil 2, BF-225, BF-229, BF-231) und BF-190 (entschieden) |
| davon nachweislich behoben | 15; BF-190 durch AK-10 neu bestanden |
| Akzeptanzkriterien geprüft | 55 von 55 |
| davon bestanden | 52 |
| davon durchgefallen | 0 |
| teilweise | 1 (AK-47: Zählweg belegt, Umami nicht) |
| **nicht prüfbar** | 2 (AK-26, AK-48) |
| Edge Cases | 14 von 14; 13 ausgeführt und bestanden, EC-10 nicht erneut ausgeführt (der Auftrag berührt es nicht, Ergebnis aus dem ersten Abschnitt) |
| Neue Befunde | 2: BF-232 (*hoch*, Regression), BF-233 (*mittel*) |
| Tests neu geschrieben | 22 in zwei Dateien (davon 4 Reproduktionen BF-233, übersprungen, solange offen) |
| Tests grün | 18 von 18; die 4 Reproduktionen scharf: 4 rot, wie erwartet |
| Volle Suite | **2425 Tests, 0 Fehlschläge**, 17 362 Zusicherungen, 36 übersprungen (ohne die QA-Tests: 2403 / 32, wie im Abschlussbericht) |
| Regression: berührte Features | 9 (B05, B15, 11, B24, 02, 10, 05, B16, B22); Hauptweg bestanden 9, **eine Regression im Feature selbst** (BF-232) |

## Befunde des Auftrags im Einzelnen

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-188 (mittel) | ✅ behoben | Szenario mit `alpha-sarl` (aktiv) und `ehemals` (beendet) in `removedSlugs()`, Einträge stehen. Beide fehlen in Footer, Übersicht (auch unter „Bisher unterstützt von“), Sitemap und Logoreihe. Das Faktenblatt sagt „12 aktive Sponsoren“. Die Seite antwortet mit 301 auf `/de/sponsoren`, und das Ziel nennt sie nicht. Der Footer rückt nach (`sponsor-13` kommt hinein). Die Sitemap führt 65 = 13 × 5 Sponsorenseiten. Damit ist auch EC-08 erfüllt. Reproduktionen `Qa15SponsorTest::testBf188…` und `Qa15SponsorSeitenTest::testBf188…` laufen scharf, grün |
| BF-189 (niedrig) | ✅ behoben | Neu `Qa15Nachpruefung3Test::testBf189DateienOhneEintragAuchImUnterverzeichnis`: Temp-Verzeichnis mit Unterverzeichnis `alt/`; gemeldet werden die Datei ohne Eintrag und die Datei im Unterverzeichnis. Nicht gemeldet werden `.DS_Store` und das Logo eines ehemaligen Sponsors (der Eintrag steht noch). Reproduktion `Qa15SponsorTest::testBf189…` scharf, grün |
| BF-190 (mittel) | ✅ entschieden | AK-10 in der Fassung vom 2026-11-14 bestanden (siehe AK-Tabelle). Kurze Seiten dürfen vorab laden (Decision Log #34). In `befunde.md` nach „Akzeptiert“ |
| BF-191 (niedrig) | ✅ behoben | Server, fünf Sprachen: lb/de „…“, fr « … » (geschütztes Leerzeichen), en “…”, pt «…». Das Zitat bleibt `blockquote lang="fr"` |
| BF-192 (niedrig) | ✅ behoben, ⚠ mit Regression | Browser, Übersicht: 13 Kacheln je 144 × 56 px bei 320, 375, 660 und 1280 px (vorher 101–131 px). **Die Reparatur sitzt an beiden Kachelgrößen** und lässt die Sponsorenseite überlaufen → BF-232 |
| BF-193 (niedrig) | ✅ behoben | Unternehmensseite de: „Diese Sponsoren unterstützen Endlech.lu bereits“; lb/fr/en/pt unverändert. `CompanyPageTest` grün |
| BF-194 (niedrig) | ✅ behoben | Diff `config/services.yaml`: Der Sponsorenblock steht vor dem ⚠-Kommentar, der Kommentar wieder unmittelbar über `app.usage.umami_client`. Container (dev): `app.usage.umami_client` mit „Autoconfigured: no“. `UmamiForwarderTest::testBegruendungStehtUnmittelbarUeberDemDienst` grün |
| BF-195 (niedrig) | ✅ behoben | Gegenprobe der Vorlage (`QA3-gegenproben.txt`):<br>• `main`, neuer Eintrag: „Sponsoring Ja, monatlich Sponsoring (Frühere Angabe (vor dem Paket)) —“<br>• Arbeitsstand, neuer Eintrag: „Sponsoring Ja, monatlich“<br>• Arbeitsstand, alter Eintrag: „Sponsoring – Frühere Angabe (vor dem Paket) Inclusion-Boxen finanzieren, Workshops finanzieren“<br>Dazu neu drei Tests über den echten Formularweg (`/de/organisationen/unternehmen` → POST → Bestätigung → interne Meldung): mit Laufzeit, ohne Laufzeit, Alteintrag mit zwei Formaten in einer Zeile |
| BF-196 (mittel) | ✅ behoben, ⚠ Lücke | Reproduktion `Qa15NachpruefungTest::testBf196…` scharf (8), grün. Zehn weitere Schreibweisen gemeldet: „€.“, „500,– €“, „EUR“ allein, „FÜNFHUNDERT EURO“, „„Euro“-Beitrag“, „EUR/Monat“, geschütztes Leerzeichen vor „euros“, „(quinhentos euros)“, ein Zeichen mit Breite null in „EUR“, „1.000.EUR“. Erlaubt bleiben „Europa“, „leur“, „heure“, „Eure“ und Laufzeitwörter (OF-04). **Kurzformen mit Mengenzeichen passieren** → BF-233 |
| BF-197 (niedrig) | ✅ behoben | Neu `testBf197NullInBeschreibungUndProfilZugleich`: `null` in einer Sprache und an einem Profil zugleich, dazu ein weiterer Verstoß. Ergebnis: drei Meldungen, je mit Sprache bzw. Plattform, kein `TypeError`. Reproduktion `testBf197…` scharf, grün |
| BF-198 (niedrig) | ✅ behoben | Server, fünf Sprachen: Die Beschreibung mit zwei Umbrüchen und einer Leerzeile steht als genau drei `<p>`, ohne `<br>`. `<script>` und `<b>` bleiben Text (0 Elemente im Hauptbereich) |
| BF-153 Teil 2 (niedrig, B15) | ✅ behoben | Der Docblock nennt das gemessene Verhalten. Neu `Qa15Nachpruefung3SeitenTest::testBf153StatuscodesWieImDocblock`: `POST /organisationen` → 404, `POST /de/organisationen/unternehmen` → 405, `POST /fr/organisationen` → 422. Teil 1 war am 2026-11-14 als Berichtigung in der B15-Spec erledigt |
| BF-225 (niedrig) | ✅ behoben | Sekundengrenze nachgestellt: Zwei Abrufe von `/open/dataset.json` mit `generatedAt` `…16:00:00` und `…16:00:01` sind roh verschieden und ohne `generatedAt` gleich. Der Prüflauf setzt den Wert im JSON-Zweig gleich. `SponsorIntegrityTest` in der vollen Suite grün |
| BF-229 (niedrig, B05) | ✅ behoben | Alphabetische Reihenfolge an allen vier Stellen:<br>• API `/api/v1/restaurants`: 6 von 6 Restaurants mit mindestens zwei Küchen<br>• CC-BY-Datensatz: 6 von 6<br>• Liste: „Französisch, Mediterran“, „Vegan, Vegetarisch“<br>• Detailseite<br>Die Liste ist in drei Sortierungen und auf Seite 2 richtig geordnet. AK-08 vergleicht 44 Abrufe ohne Abweichung |
| BF-231 (niedrig) | ✅ behoben | Browser, Übersicht, 3 Breiten × 5 Sprachen × 7 Seiten = 105 Aufrufe: kein Überlauf, kein gewöhnliches Wort bricht. Nur das 43-Zeichen-Wort bricht, weil es breiter ist als die Karte. Bilder `QA3-BF-192-BF-231-uebersicht-320px.png` und `…-660px.png`. **Die Sponsorenseite deckt BF-231 nicht ab** — dort BF-232 |

## Akzeptanzkriterien (Fehlerauftrag)

Alle Kriterien wurden erneut ausgeführt. Szenario „voll“, wenn nicht anders genannt.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01, AK-02, AK-03, AK-05, AK-06 | ✅ | 235 Sitemap-Seiten (fünf Sprachen, darunter Startseite, Liste, alle Detailseiten, `/open`, `/legal`). Überall dieselben 12 Logos in derselben Reihenfolge, die Überschrift in der Seitensprache und ein Link auf `/xx/sponsoren/<slug>` ohne `target`. `alt` ist der Name, `loading="lazy"`, dazu „Alle Sponsoren“ und „Sponsor werden →“. Browser: 12 Kacheln je 144 × 56 px, `object-fit: contain`, auch für das 8 : 1-Logo und das fast quadratische (EC-04). Bild `QA3-AK-02-AK-29-footer-1280px.png` |
| AK-04 | ✅ | Browser bei 320, 375 und 1280 px. Die Tab-Folge entspricht der Reihenfolge der 12 Logos im Footer, danach `/de/sponsoren` und `/de/organisationen/unternehmen#anfrage`. Angesagt wird der Name. Fokusrahmen 2 px cyan-400, `:focus-visible`, Tippfläche 144 × 56 px. Gemessen nach dem Ende der Überblendung, siehe den Vermerk in `QA3-browser-pruefungen.txt`. Bild `QA3-AK-04-AK-29-footer-fokus-375px.png` |
| AK-07 | ✅ | Footer in fünf Sprachen mit „Sponsoren · Sponsor werden →“ und den Entsprechungen, auch im Szenario „leer“ |
| AK-08, AK-09 | ✅ | 44 Abrufe mit 13 aktiven Sponsoren und ohne Sponsor verglichen: Startseite, Liste in 4 Sortierungen, Seite 2, 10 Filterkombinationen, 11 Detailseiten, API-Liste und 11 API-Details, `/open.json`, Datensatz CSV und JSON. Nach Entfernen des Footers alle 44 gleich. `<main>` der 55 Detailseiten ohne Sponsorname, -link oder -logo |
| AK-10 (Fassung 2026-11-14) | ✅ | Kalter Browser bei 390 px, ohne Scrollen jeweils 0 Logodateien geladen: Startseite (6950 px), Restaurantliste (5213 px), Liste Seite 2 (4707 px). Nach dem Scrollen 12 Dateien, zusammen 86,3 KB, die größte 8,2 KB |
| AK-11 bis AK-13, AK-15 | ✅ | Übersicht in fünf Sprachen: 13 Karten in Footer-Reihenfolge, die 13. am Ende (EC-07). Ehemalige als „Ehemals GmbH · Januar 2025 – Juni 2027“ und „Früh SA“. Szenario „leer“: „Endlech.lu hat derzeit keine Sponsoren.“ ohne Raster. `SponsorIndexTest` grün |
| AK-14 | ✅ | Footer, Übersichtskarten, Logoreihe, Faktenblatt und fünf Sponsorenseiten × 5 Sprachen: kein Betrag, keine Laufzeitart |
| AK-16 bis AK-21 | ✅ | Seite eines aktiven Sponsors in fünf Sprachen: `h1`, Zeiträume, Zitat `blockquote lang="fr"` in Anführungszeichen der Seitensprache, gezeichnet „— Alpha S.à r.l.“. Website-`href` exakt, `rel="sponsored noopener"`, nur `class`, `href` und `rel` als Attribute. Ohne Zitat und Website (Ëmil & Fils): kein Zitatblock, kein Link nach außen. Ehemalige: 0 Links nach außen (EC-11) |
| AK-22, AK-23 | ✅ | Neun Angriffsadressen → 404, darunter `ALPHA-SARL`, `alpha_sarl`, `..%2F..%2Fetc%2Fpasswd`, `%3Cscript%3E` und der künftige Slug. „Morgen GmbH“ (Beginn 16.06.): am 15.06. um 23:59:59 in keiner Sprache sichtbar, Seite 404. Um 00:00:30 überall, Seite 200, Faktenblatt 2 → 3. Nur die Uhr gestellt, kein Neustart |
| AK-24, AK-25 | ✅ | Ende 14.06.: um 23:59 im Footer, um 00:00:30 unter „Bisher unterstützt von“, Seite 200 (EC-12). Pause und Wiederkehr: „Sponsor Januar 2024 – Dezember 2024 und seit Juni 2026“ |
| AK-26 | ⚠️ nicht prüfbar | Ausrolldauer in Coolify; kein Ausrollen in diesem Auftrag |
| AK-27, AK-28 | ✅ | `SponsorRulesTest` und `SponsorRegistryTest` grün. Browser: Logos als `image/png` bzw. `image/webp`, 0 Skripte, 0 fremde Aufrufe |
| AK-29 | ✅ | Jede Kachel hat Hintergrund `rgb(255, 255, 255)` im dunklen Footer, bei 320, 375 und 1280 px |
| AK-30 | ✅ | `/open`, fünf Sprachen: Link „Wer uns finanziert →“ (und Entsprechungen) auf `/xx/sponsoren`, kein Sponsorname im Block |
| AK-31, AK-32 | ✅ | Logoreihe der Unternehmensseite: 12, gleiche Auswahl und Reihenfolge wie der Footer (fünf Sprachen); „leer“: keine Reihe. Faktenblatt: „13 aktive Sponsoren“ (fünf Sprachen), „leer“: „Derzeit keine“ |
| AK-33 bis AK-39 | ✅ | `CompanyPageTest`, `OrganisationControllerTest`, `WaitlistLegacyTest` (u. a. `testAk39…`) grün. Der Formularweg ist zusätzlich mit den BF-195-Tests gegangen |
| AK-40, AK-41 | ✅ | canonical und Sprachverweise fest auf `https://endlech.lu/…`, `x-default` lb. Sitemap 200 mit 235 Einträgen: `/sponsoren` × 5, 75 Sponsorenseiten (15 × 5), ohne künftige und entfernte |
| AK-42, AK-46 | ✅ | Fünf Seiten mit Scrollen: 0 Aufrufe an fremde Adressen. Klick auf Website und drei Profile: 0 Zählaufrufe. Das Ziel erfährt nur den Ursprung (`strict-origin-when-cross-origin`) |
| AK-43, EC-08 | ✅ | siehe BF-188; 301 in de und fr |
| AK-44, AK-45 | ✅ | `SponsorRegistryTest` (kein Feld für Person, Betrag, Laufzeitart) und `SponsorIntegrityTest` (AK-45, keine Verbindung zur Warteliste) grün; Zitate gezeichnet mit dem Firmennamen |
| AK-47 | ⚠️ teilweise | Browser, Zählskript mit umgeleitetem Zielhost: Seitenaufruf mit `url` `/de/sponsoren/alpha-sarl` und `title` „Alpha S.à r.l. · Sponsoren · Endlech.lu“. Neu `Qa15Nachpruefung3Test::testAk47…`: Die Weiterleitung kürzt auf `/pt/sponsoren/alpha-sarl`. Ob Umami die Seite als eigene Zeile führt, ist ohne Umami nicht prüfbar |
| AK-48 | ⚠️ nicht prüfbar | Braucht Umami und einen echten Sponsor |
| AK-49 bis AK-55 | ✅ | Beschreibung in der Seitensprache, ohne Beschreibung kein Abschnitt (AK-50). AK-51: siehe BF-196, BF-197; Lücke BF-233. Profillinks mit Plattformname und `aria-label` „Instagram von …“ (lb „vun“, fr/pt „de“, en „… on Instagram“), Reihenfolge Instagram, Facebook, LinkedIn. Ehemalige ohne Links (AK-54). Nichts von Plattformen geladen (AK-55) |

## Edge Cases (Fehlerauftrag)

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-01, EC-02 | ✅ | `SponsorRulesTest`, `SponsorDirectoryTest`, `Qa15SponsorTest` (UTC und Herbstumstellung) grün |
| EC-03 | ✅ | Drei Sponsoren mit Beginn 2026-01-01 stehen in allen fünf Sprachen als Alpha → Ëmil & Fils → Zeta |
| EC-04 | ✅ | siehe AK-02 |
| EC-05 | ✅ | `h1` und `<title>` „Ëmil & Fils S.à r.l. · Sponsoren · Endlech.lu“, Slug `emil-fils` |
| EC-06 | ✅ | Logos unter `/assets/images/sponsors/<name>-<prüfsumme>.<endung>` (gemessen `s01-ba1V9oV.png`); `SponsorAccessibilityTest::testEc06LogoAdresseTraegtPruefsumme` grün |
| EC-07 | ✅ | `sponsor-13` auf der Übersicht, nicht im Footer und nicht in der Logoreihe |
| EC-08 | ✅ | siehe BF-188 |
| EC-09 | ✅ | alle Serverprüfungen ohne JavaScript |
| EC-10 | — | vom Auftrag nicht berührt, nicht erneut ausgeführt (erster Abschnitt) |
| EC-11 | ✅ | siehe AK-21 |
| EC-12 | ✅ | siehe AK-24 |
| EC-13 | ✅ | siehe BF-198 |
| EC-14 | ✅ | „Nur Profil SA“: genau ein LinkedIn-Link; ohne Website und Profil keine Linkzeile |

## Regression (Fehlerauftrag)

Volle Suite: `php -d memory_limit=-1 bin/phpunit` → **2425 Tests, 0 Fehlschläge**, 17 362 Zusicherungen, 36
übersprungen (`qa/15/QA3-volle-suite.ausgabe.txt`). Ohne die 22 neuen QA-Tests sind es 2403 und 32, wie im
Abschlussbericht. Teillauf Feature 15: 333 Tests, grün. `lint:twig`, `lint:yaml` und `lint:container` sind ohne Befund.

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| B05 | `OrderBy` an `Restaurant::$cuisines` (BF-229) | ✅ | Liste in drei Sortierungen und auf Seite 2 je richtig geordnet, Detailseiten, API und Datensatz; AK-08 ohne Abweichung; `RestaurantRepositoryTest` grün |
| B15 | interne Meldung (BF-195), Docblock (BF-153) | ✅ | echter Formularweg bis zur Meldung (drei neue Tests), Statuscodes 404/405/422; `OrganisationControllerTest` grün |
| 11 | Reihenfolge in `services.yaml` (BF-194) | ✅ | `app.usage.umami_client` weiter ohne Autokonfiguration; `UmamiForwarderTest`, `CollectControllerTest` grün; Zählaufruf der Sponsorenseite gemessen |
| B24 | zwei Schlüssel in fünf Katalogen, ein de-Text | ✅ | `CatalogueCompletenessTest` grün; Anführungszeichen in fünf Sprachen gerendert |
| 02 | Kachel und Karten (BF-192, BF-231) | ⚠️ | Footer: Fokus und Tippfläche bestanden (AK-04). **Die Sponsorenseite läuft zwischen 640 und 900 px über → BF-232** |
| 10 | Sitemap mit entfernten Slugs (BF-188) | ✅ | 235 bzw. 65 Sponsorenseiten richtig; `SitemapSponsorTest`, `SeoRouteCoverageTest` grün |
| 05 | Faktenblatt-Zahl (BF-188) | ✅ | 13 / 12 / „Derzeit keine“ je nach Szenario, fünf Sprachen |
| B16 | Verweis auf `/open` | ✅ | AK-30 in fünf Sprachen |
| B22 | frühere Angaben in der Verwaltung | ✅ | `WaitlistLegacyTest` grün |

**Code-Review.** Den Diff hat zusätzlich der `code-reviewer`-Agent gelesen. Seine Funde wurden geprüft, bevor sie hier
stehen:
- **Verworfen:** „`OrderBy` an einer Sammlung verträgt sich nicht mit dem Paginator der Liste“. Die volle Suite ist
  grün, die Liste ist in drei Sortierungen und auf Seite 2 richtig geordnet und vollständig (6 Karten).
- **Bestätigt:** drei veraltete Docblocks und zwei Prüfläufe, die nur Klassen prüfen (H-19).

**Abschlussbericht gegengeprüft:**
- **Stimmt:**
  - die Testzahlen „2403, 32 übersprungen“
  - „BF-192: alle Kacheln 144 px“ (auf der Übersicht)
  - „BF-231: kein Überlauf, kein gewöhnliches Wort bricht“ (auf der Übersicht)
  - „Aus dem Auftrag ist nichts offen“
- **Fehlt:** Die Seite des Sponsors wurde nach der Änderung an der gemeinsamen Kachel nicht gemessen, dort entstand
  BF-232.

## Sicherheitsprüfung (Fehlerauftrag)

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Rate Limit Sitemap | bestanden | 60 Abrufe mit 200, der 61. mit 429 und `Retry-After` |
| Rate Limit Übersicht | wie entworfen | `/de/sponsoren` 120 × 200 ohne Deckel. Leseseite; die Liste kommt aus dem Code, nicht aus der Datenbank (design.md) |
| Zugriff auf unsichtbare und entfernte Seiten | bestanden | künftiger Slug 404 (fünf Sprachen), entfernter 301 ohne Nennung, neun Tarnadressen 404 |
| Personendaten in Protokollen | bestanden | `/tmp/qa15/log`, `server.log` und `var/log/test.log` nach allen Läufen: keine Mailadresse (auch keine der drei aus den Formulartests), keine Beschreibung; kein Logger in `src/Sponsor` |
| Geheimnisse und Betrag im Diff | bestanden | `git diff` durchsucht: kein Preis, kein Schlüssel, keine Umami- oder Push-Adresse; `.env.local` nicht gelesen |
| Fremde Ressourcen, Referer | bestanden | 0 fremde Aufrufe auf fünf Seiten; die Ziele erfahren nur den Ursprung |
| PII an Umami | bestanden | Zählaufruf ohne Abfrage, Anker oder Adresse; der Normalisierer kürzt auf den Pfad (neuer Test) |
| Eingaben als Auszeichnung | bestanden | `<script>` und `<b>` in Beschreibungen bleiben Text, je ein `<p>`, kein `\|raw` |
| Betragsregel umgehen | Befund | Kurzformen mit Mengenzeichen → BF-233. Doppelgänger-Zeichen → H-18 (kein Angreiferweg: Eingaben kommen vom Betreiber) |

## Fehler (Fehlerauftrag)

### BUG-12 · Die Sponsorenseite läuft zwischen 640 und 900 px seitlich über — hoch, Regression (BF-232)

**Betrifft:** WCAG 1.4.10 und 1.4.4 auf einer neuen Seite (Feature 02 gilt laut Spec für neue Seiten). Regression
gegenüber `main`, entstanden mit der Reparatur von BF-192.

**Reproduktion:**
1. Einen Sponsor mit dem Namen „Steuerberatungsgesellschaft Muller“ eintragen; im Test über `TestSponsors::use()`. Jeder
   Name mit einem Wort ab etwa 22 Zeichen löst es aus, etwa „Kommunikationsberatung“.
2. `/de/sponsoren/<slug>` in Chrome bei 640 px Fensterbreite öffnen. Das entspricht einem 1280-px-Fenster bei 200 %
   Zoom.
3. `document.documentElement.scrollWidth` mit `clientWidth` vergleichen.

**Erwartet:** kein waagerechtes Scrollen, wie auf `main`.

**Tatsächlich** (Messreihe `qa/15/QA3-BF-232-kopfband-messung.txt`, neun Namen, 13 Breiten):

| Name | Arbeitsstand | Stand `main` |
|---|---|---|
| „Steuerberatungsgesellschaft Muller“ | `scrollWidth` 708 bei 640 (+68), 708 bei 700 (+8), 793 bei 768 (+25), 809 bei 800 (+9) | kein Überlauf; die Kachel gibt auf 156–210 px nach |
| „Wirtschaftsprüfungsgesellschaft Hoffmann“ | +127 bei 640, +96 bei 768, +30 bei 900 | kein Überlauf |
| „Versicherungsgesellschaft Lëtzebuerg“ | +35 bei 640, +15 bei 660 | kein Überlauf |
| „Kommunikationsberatung Weber“ | +20 bei 640 | kein Überlauf |

Für „wie `main`“ ist dieselbe Seite gemessen, mit entfernter Klasse `shrink-0` an der großen Kachel; das ist der einzige
Unterschied von `_logo.html.twig` zu `main`.

Bei 320 und 375 px läuft nichts über, weil die Kachel dort über dem Text steht. Ab 1024 px ist genug Platz. Ausnahme ist
ein 43-Zeichen-Wort: Es lief schon auf `main` über und drückte die Kachel dort auf 24 px, das Bild auf 0 px. Bilder:
`QA3-BF-232-sponsorenseite-640px-arbeitsstand.png` und `…-640px-wie-main.png`, ebenso für 768 px.

**Ursache:**
- Ab `sm` (640 px) stehen Kachel (`w-60`, jetzt `shrink-0`) und Textblock nebeneinander.
- Der Textblock ist ein Flex-Kind mit `min-width: auto`, also so breit wie das längste Wort im `h1` (`text-3xl`, ab `md`
  `text-4xl` — deshalb bei 768 px der zweite Sprung).
- Auf `main` gab die Kachel nach. Jetzt kann keiner nachgeben.
- `SponsorIndexTest::testBf192LogokachelnSchrumpfenNicht` prüft die Klasse auf der Übersicht und bleibt grün.

**Ort:**
- `templates/sponsor/_logo.html.twig:36`: `shrink-0` an beiden Größen
- `templates/sponsor/show.html.twig:37`: Kopfband `flex flex-col gap-6 sm:flex-row sm:items-center`
- `templates/sponsor/show.html.twig:40`: Textblock `<div>` ohne `min-w-0`

**Warum hoch:**
- Regressionsfehler sind mindestens *hoch*.
- Die Seite ist die Gegenleistung an den Sponsor, und die Breite ist die eines gewöhnlichen Desktop-Fensters mit Zoom.
- Auf der Produktion ist der Fehler derzeit ohne Wirkung, weil `SponsorRegistry::entries()` leer ist. Er trifft den
  ersten Sponsor mit einem langen zusammengesetzten Wort im Namen; in Luxemburg sind deutsche Firmennamen üblich.

**Vorschlag** (Variante C, im DOM nachgestellt; neun Namen, 320 bis 1280 px, ohne Dateiänderung):
- Textblock immer `min-w-0 wrap-break-word`.
- Ab `sm` an der Zeile `sm:flex-wrap` und am Textblock `sm:w-min sm:grow`. Das ist das Muster aus BF-231.

Ergebnis: kein Überlauf auf keiner Breite, die Kachel bleibt 240 px. Ab 640 px bricht nur das 43-Zeichen-Wort. Bei 320
und 375 px brechen nur Wörter, die breiter sind als die Spalte („Kommunikationsberatung“ 380 px, Spalte 288 bzw.
343 px), was unvermeidlich ist.

Verworfen wurden:
- **A**, nur `min-w-0 wrap-break-word`: bricht „Steuerberatungsgesellschaft“ bis 1280 px mitten im Wort.
- **B**, `flex-wrap` auf allen Breiten: läuft bei 320 und 375 px über.
- **`shrink-0` nur an der kleinen Kachel:** gibt die große Kachel wieder frei, bis 97 px.

Der Prüflauf gehört in den Browser: `scrollWidth` bei 640, 768 und 900 px mit Namen ab 22 Zeichen, nicht die Klasse.

**Behoben 2026-12-11** (`/sdd-build 15`, zweiter Bau; Variante C, Freigabe des Betreibers): Kopfband
`sm:flex-wrap`, Textblock `min-w-0 wrap-break-word sm:w-min sm:grow`. Prüflauf `SponsorKachelInvarianteTest` (jede
feste Kachel auf Footer, Übersicht, Sponsorenseite, Seite eines ehemaligen, Unternehmensseite hat einen Nachbarn mit
`min-w-0` in einer umbrechbaren Zeile) — rot gegen den Stand davor, ersetzt die Klassenprüfungen `testBf192…`/
`testBf231…` (H-19). Browser: sechs Namen × elf Breiten (320–1280 px) ohne Überlauf, Kachel überall 240 px.

### BUG-13 · Eurobeträge in kaufmännischer Kurzform passieren die Betragsregel — mittel (BF-233)

**Betrifft:** AK-51 („nennt einen Eurobetrag → ein Prüflauf schlägt fehl“), OF-04 („die Regel bleibt streng“),
mittelbar Decision Log #7.

**Reproduktion:** `QA15_REPRO=1 php bin/phpunit --filter testBf233 tests/Unit/Sponsor/Qa15Nachpruefung3Test.php`, vier
Fälle:
- „Wir haben 50 TEUR in Rampen investiert.“
- „Ein Beitrag von 20 kEUR.“
- „Umsatz 2 MEUR.“
- „Je Gast 99 Eurocent.“

**Erwartet:** je eine Meldung „Eurobetrag“ mit Sponsor und Sprache.

**Tatsächlich:** keine Meldung; scharf 4 von 4 rot (`qa/15/QA3-reproduktionen-scharf.ausgabe.txt`).

**Ursache:**
- `(?<!\p{L})eur(?:os?)?(?!\p{L})` verlangt, dass vor und nach „eur“ bzw. „euro(s)“ kein Buchstabe steht.
- Das ist gewollt für „Europa“, „leur“ und „heure“, schließt aber die Kurzformen T/k/M + EUR und die Zusammensetzung
  „Eurocent“ aus.
- Die alte Regel `\bEUR\b` fing sie ebenso wenig. Es ist also keine Regression, sondern eine Lücke der Reparatur.

**Ort:** `src/Sponsor/SponsorRules.php:35` (`AMOUNT_PATTERN`).

**Warum mittel:** gleiche Wirkung wie BF-196 — ein Paketpreis würde öffentlich. Die Kurzform „TEUR“ ist in
Geschäftstexten verbreitet. Die Fassungen liest der Betreiber gegen (VB-01), deshalb nicht *hoch*.

**Vorschlag:** zwei Zusatzmuster:
- `(?<![\p{L}\d])[tkm]eur(?!\p{L})`: ein Mengenzeichen als Wortanfang
- `euro-?cents?`

Im Test als erlaubt festhalten: „auteur“, „secteur“, „moteur“, „acteur“, „Europa“, „leur“, „heure“. Wer die Regel
anders zuschneiden will, klärt das über `/sdd-klaeren 15`.

**Behoben 2026-12-11** (`/sdd-build 15`, zweiter Bau): `AMOUNT_PATTERN` meldet zusätzlich `[tkm]eur` und
`euro-?cents?` (ohne Buchstaben davor/dahinter). Reproduktion `Qa15Nachpruefung3Test::testBf233…` scharf (4 rot →
grün), dazu drei Schreibweisen und erlaubte Wörter („auteur“, „secteur“, „moteur“, „acteur“, „meurt“, „teure“,
„Meurer“) in `SponsorRulesTest`.

## Hinweise (Fehlerauftrag, kein Befund)

- **H-16 · H-13 ist halb erledigt.** Eine Sprachfassung nur aus geschützten Leerzeichen, Zeichen mit Breite null oder
  Geviert-Leerzeichen besteht den Prüflauf (0 Verstöße). Die Seite blendet den Abschnitt in dieser Sprache jetzt aus
  (0 Absätze), es steht also keine Überschrift mehr über leerem Text. AK-51 („ist leer → Prüflauf schlägt fehl“) greift
  für diese Fassungen aber nicht. Konstruiert, deshalb weiterhin nur ein Hinweis.
- **H-17 · Ein Betrag im Zitat wird nicht geprüft** („Zitat mit Betrag: Verstöße 0“). AK-51 nennt nur die
  Kurzbeschreibung; AK-14 stützt sich beim Zitat auf den freigegebenen Wortlaut (VB-01). Mit der Kurzbeschreibung ist das
  Zitat die zweite Freitextstelle der Seite.
- **H-18 · Doppelgänger-Zeichen passieren die Betragsregel:** „ЕUR“ mit kyrillischem Е und das Zeichen ₠ (U+20A0, ECU).
  NFKC bildet keins der beiden auf Lateinisch ab. Die Eingaben kommen vom Betreiber, es gibt keinen Angreiferweg.
- **H-19 · Prüfläufe, die schwächer sind als ihr Befund** (Muster H-11):
  - `SponsorIndexTest::testBf192…` und `testBf231…` prüfen Klassen (`shrink-0`, `flex-wrap`, `grid-cols-1`), nicht die
    Wirkung. In genau dieser Lücke entstand BF-232: Die Klasse ist da, der Prüflauf grün, die Nachbarseite läuft über.
  - Drei Docblocks beschreiben den Stand vor der Reparatur. Gefunden hat sie das Code-Review, am Text bestätigt:
    - `tests/Unit/Sponsor/Qa15NachpruefungTest.php:134-136`: „Die Regel erkennt nur `€` und `EUR` mit Wortgrenze“
    - `tests/Unit/Sponsor/Qa15SponsorTest.php:23-26`: „überspringen sich, solange der Befund offen ist“, obwohl die
      Reproduktionen scharf sind
    - `tests/Functional/Sponsor/Qa15SponsorSeitenTest.php:18`: „übersprungen, solange offen“

## Neue Tests (Fehlerauftrag)

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Unit/Sponsor/Qa15Nachpruefung3Test.php` | 18 | BF-189 (Unterverzeichnis, Punktdatei, Logo eines ehemaligen Sponsors), BF-196 (10 weitere Schreibweisen, erlaubte Wörter), BF-197 (`null` an zwei Stellen zugleich), AK-47 (Normalisierer kürzt die Sponsorenseite auf ihren Pfad); dazu 4 Reproduktionen BF-233, übersprungen, solange offen |
| `tests/Functional/Sponsor/Qa15Nachpruefung3SeitenTest.php` | 4 | BF-195 über den echten Formularweg (mit Laufzeit, ohne Laufzeit, Alteintrag in einer Zeile), BF-153 (Statuscodes wie im Docblock) |

Scharf: `QA15_REPRO=1 php bin/phpunit tests/Unit/Sponsor/Qa15Nachpruefung3Test.php` → 4 Fehlschläge, alle BF-233
(`qa/15/QA3-reproduktionen-scharf.ausgabe.txt`). Wer BF-233 behebt, entfernt den Aufruf `self::offen('BF-233')` und
ändert sonst nichts an der Prüfung.

Gegen `main` laufen die neuen Tests nicht: Der Auftrag verbietet, Produktionscode anzufassen, auch vorübergehend. Die
Gegenprobe für BF-195 ist deshalb die gerenderte Vorlage von `main` (siehe oben). Für BF-232 gibt es keinen
PHPUnit-Test; die Wirkung lässt sich nur im Browser messen (Skript `QA3-browser.mjs.txt`, Messreihe).

## Nächster Schritt (Fehlerauftrag)

1. **`/sdd-build 15`** mit BUG-12 (BF-232, *hoch*) und BUG-13 (BF-233, *mittel*). Für BF-232 die Variante C oben, mit
   einem Browser-Prüflauf über 640 bis 900 px, nicht über Klassen. Für BF-233 die beiden Zusatzmuster samt der Liste
   erlaubter Wörter. Dazu, wenn es nichts kostet, die drei Docblocks aus H-19.
2. Danach **`/sdd-qa 15`**: Nachprüfung von BF-232 und BF-233 und erneut BF-192 und BF-231 auf Übersicht **und**
   Sponsorenseite, in allen Breiten von 320 bis 1280 px.
3. Unverändert: AK-26 und AK-48 nach der Auslieferung nachholen.

---

# Nachprüfung · zweiter Fehlerauftrag vom 2026-12-11 (BF-232, BF-233, H-19)

Stand: 2026-12-11 · Geprüft gegen `spec.md` und den Abschlussbericht „zweiter Fehlerauftrag (Nachprüfung)“ in
`tasks.md` · in eigener Session, ohne Bauverlauf · Stand des Baus: uncommittet auf `fix/15-sponsoren-befunde`, HEAD
`d2897a6` (= `main`). Die Abschnitte oben bleiben stehen. BUG-12 und BUG-13 tragen den Vermerk „Behoben 2026-12-11“ des
Baus; die Gegenprobe dazu steht hier. Geändert hat der zweite Bau `templates/sponsor/show.html.twig` (Kopfband) und
`src/Sponsor/SponsorRules.php` (Betragsregel), dazu Tests.

**Wie geprüft wurde.** Eigener Aufbau außerhalb des Repositorys unter `/tmp/qa15b/`. Am Repository wurde nichts
verändert außer einer neuen Testdatei, den Nachweisen unter `qa/15/QA4-*`, diesem Bericht, `features/befunde.md` und
Zeile 15 in `features/index.md`. `tailwind:build` und `typescript:build` schrieben nur nach `var/` (nicht versioniert).
- **Server:** `php -S 127.0.0.1:8161 -t public` mit Router (`QA4-router.php.txt`) und einem von `App\Kernel`
  abgeleiteten Testkernel (`QA4-QaKernel.php.txt`; Cache unter `/tmp/qa15b`, zusätzliche Testlogos unter
  `images/sponsors`). Je Anfrage ein Szenario in `InMemorySponsorSource`, Uhr 2027-06-15:
  - **namen** (`QA4-szenario-namen.php.txt`): 13 aktive Sponsoren, jeder mit Website, französischem Zitat,
    Beschreibung in fünf Sprachen und drei Profilen. Namen von kurz bis 80 Zeichen: „Acme“, „Zahnarztpraxis“,
    „Bäckerei Hoffmann S.à r.l.“, „Ëmil & Fils S.à r.l.“, „Steuerberatungsgesellschaft Muller“,
    „Wirtschaftsprüfungsgesellschaft Hoffmann & Partner S.à r.l.“, „Versicherungsgesellschaft Lëtzebuerg“,
    „Kommunikationsberatung Weber“, „Assurances Luxembourgeoises S.A.“, „Grundstücksverwaltungs- und
    Projektentwicklungsgesellschaft Hoffmann S.à r.l.“ (77 Zeichen), „Lëtzebuerger Bäckereien a Konditoreien
    Kooperativ“, ein Wort mit 73 Zeichen („Rindfleischetikettierungs…gesellschaft mbH“) und eines mit 80
    („Kraftfahrzeughaftpflicht…bevollmächtig“). Dazu zwei ehemalige (eine „Unternehmensberatungsgesellschaft …“) und
    ein künftiger.
  - **faelle** (`QA4-szenario-faelle.php.txt`): voll, nackt (ohne Website, Zitat, Beschreibung), nur Profil, ehemalig
    mit Profil, Beschreibung nur aus Leerraum, künftig, entfernt.
  - **leer.**

  Die Datenbank `endlech_test` wurde nur gelesen.
- **Browser:** Chromium über Playwright, **15 Breiten** (320, 360, 375, 390, 414, 480, 600, 640, 660, 700, 768, 800,
  900, 1024, 1280) × **fünf Sprachen**. Szenario „namen“: Übersicht, alle 15 Sponsorenseiten, Unternehmensseite und
  `/legal` (Footer); „faelle“ 8 Seiten, „leer“ 4. Zusammen **2250 Messungen**. Gemessen je Aufruf:
  - `scrollWidth` gegen `clientWidth` und der Überstand je Bereich (Kopf, Hauptbereich, Footer)
  - Maße jeder Logokachel
  - Überdeckung von Kachel und Text
  - jeder Wortbruch in Namen, mit natürlicher Wortbreite gegen die verfügbare Zeile
  - Aufrufe an fremde Hosts

  Skripte `QA4-messung.mjs.txt`, `QA4-auswerten.js.txt`; Ergebnisse `QA4-messung-{namen,faelle,leer}.ausgabe.txt`;
  Bilder `QA4-*.png`.
- **Ohne JavaScript:** 170 Serverprüfungen auf der Sponsorenseite in fünf Sprachen (`QA4-server-pruefung.*`).
- **Gegenproben**, alle ohne Dateiänderung:
  - BF-232: das Kopfband im DOM auf den Stand vor dem zweiten Bau und auf `main` zurückgesetzt
    (`QA4-gegenprobe-bf232.*`)
  - BF-233: die Betragsregel gegen das Muster vor dem Bau (`QA4-betrag.*`, `QA4-gegenprobe-qa4test.*`)
  - H-19: jede Klasse der Reparatur einzeln entfernt (`QA4-invariante-gegenprobe.*`)
- **Ein Artefakt ausgeschlossen:** Ein erster Durchlauf ohne `-t public` meldete in allen Sprachen Überlauf der
  Kopfzeile bei 320 bis 375 px. Die Wortmarke `/images/logo.png` lieferte 404, und ihr Alt-Text verbreiterte den Link.
  Gegen die Produktion (v2026.11.14, `QA4-prod-kopfzeile.*`) und nach dem Neustart mit Dokumentwurzel: 0 px. Kein Befund.
- **Nachher:** Server gestoppt. Testdatenbank, Registry, Templates und Produktionscode sind unverändert.

## Fazit (zweiter Fehlerauftrag)

**Production-ready: ja**, mit einem neuen *niedrigen* Befund und den bekannten Vorbehalten: AK-26 und AK-48 sind
nicht prüfbar, AK-47 ist bis zum Zählweg belegt.

- **BF-232 ist behoben.** In 1350 Aufrufen mit langen Namen läuft das Kopfband auf keiner Breite und in keiner Sprache
  über. Die große Kachel misst überall 240 × 96 px (1125 Messungen). Die Gegenprobe auf den Stand vor dem Bau bringt
  die alten Werte genau zurück (+68 px bei 640 für „Steuerberatungsgesellschaft Muller“, +127 px für
  „Wirtschaftsprüfungsgesellschaft …“); der Arbeitsstand zeigt an denselben Stellen 0.
- **BF-233 ist behoben.** Die Reproduktion läuft scharf grün (4 von 4). Zehn weitere Schreibweisen werden gemeldet,
  sieben davon erst seit dem Bau. 15 erlaubte Wörter bleiben erlaubt.
- **H-19 ist erledigt.** Die Invariante ersetzt die Klassenprüfungen, und die drei Docblocks sind berichtigt. Die
  Gegenprobe zeigt: Von den Klassen der Reparatur bringt nur das Entfernen von `min-w-0` den Überlauf zurück (+488 bis
  +744 px), und genau diese Klasse prüft die Invariante.
- **Keine Regression.** Übersicht (BF-192, BF-231), Footer, Logoreihe der Unternehmensseite und Seiten ehemaliger
  Sponsoren laufen nicht über, alle Kacheln haben ihr Maß. Die volle Suite ist grün.

**Ein neuer Befund:**

- **BF-234 (niedrig, vorbestehend seit 2026-10-28, keine Regression).** Auf derselben Sponsorenseite läuft die
  Linkzeile über. Der Knopf „Website von <Name> ↗“ kann nicht schmaler werden als das längste Wort des Namens:
  - +23 px bei 320 für „Wirtschaftsprüfungsgesellschaft …“ (31 Zeichen)
  - +21 px bei 320 für „Grundstücksverwaltungs- und Projektentwicklungsgesellschaft …“
  - bei 73 und 80 Zeichen bis 660 bzw. 700 px

  Das Kopfband derselben Seite bricht denselben Namen richtig, die Linkzeile hat die Reparatur nicht bekommen. Es ist
  das Muster aus BF-219, BF-231 und BF-232, zum vierten Mal. Der `code-reviewer` fand dieselbe Stelle unabhängig.

| | Anzahl |
|---|---|
| Befunde des Auftrags | 2 (BF-232, BF-233) und der Hinweis H-19 |
| davon nachweislich behoben | 2; H-19 erledigt |
| Akzeptanzkriterien | 55 von 55: 24 erneut ausgeführt, 31 aus der Nachprüfung davor übernommen (Code nicht berührt, ihre Prüfläufe sind in der vollen Suite grün) |
| davon bestanden | 52 |
| davon durchgefallen | 0 |
| teilweise | 1 (AK-47: Zählweg belegt, Umami nicht) |
| **nicht prüfbar** | 2 (AK-26, AK-48) |
| Edge Cases | 14 von 14; EC-05, EC-09, EC-11, EC-13 und EC-14 erneut ausgeführt, die übrigen aus der Nachprüfung davor übernommen |
| Neue Befunde | 1: BF-234 (*niedrig*, vorbestehend) |
| Tests neu geschrieben | 7 in einer Datei |
| Tests grün | 7 von 7 |
| Volle Suite | **2439 Tests, 0 Fehlschläge**, 17 416 Zusicherungen, 32 übersprungen (ohne die 7 neuen: 2432, wie im Abschlussbericht) |
| Regression: berührte Features | 2 (15 selbst, 02 Darstellung); Hauptweg bestanden 2 |

## Befunde des Auftrags im Einzelnen

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-232 (hoch) | ✅ behoben | Browser, Szenario „namen“, 15 Breiten × 5 Sprachen × 18 Seiten: **0 Überlauf im Kopfband** und keine Überdeckung von Kachel und Text. Kacheln abweichend: 0 (Sponsorenseite 240 × 96 in 1125 Messungen). Gegenprobe (`QA4-gegenprobe-bf232.ausgabe.txt`), je 640 bis 1024 px: Stand vor dem Bau „Steuerberatungsgesellschaft Muller“ +68/+48/+8/+25/+9, „Wirtschaftsprüfungsgesellschaft …“ +127 bis +30, „Versicherungsgesellschaft …“ +35/+15, „Kommunikationsberatung …“ +20; Arbeitsstand überall 0 bei 240 px Kachel; `main` 0, aber Kachel 97 bis 211 px. Im `h1` brechen ab 600 px nur das 73- und das 80-Zeichen-Wort, darunter nur Wörter, die breiter sind als die Spalte. Bilder `QA4-BF-232-kopfband-640px.png`, `…-wpg-768px.png`, `…-wpg-900px.png`, `QA4-kopfband-kurzer-name-1024px.png` |
| BF-233 (mittel) | ✅ behoben | Reproduktion `QA15_REPRO=1 … Qa15Nachpruefung3Test` scharf, 4 von 4 grün. Zehn weitere Schreibweisen gemeldet (`QA4-betrag.ausgabe.txt`, `QA4-betrag-normalisiert.ausgabe.txt`). Sieben davon hätte das Muster vor dem Bau nach derselben Normalisierung nicht gemeldet: „50 TEuro“, „20 kEuro“, „50TEUR“, „(5 TEUR)“, „Eurocents“, „Euro‹weiches Trennzeichen›cent“, „ＴＥＵＲ“ (volle Breite). Drei waren schon vorher gedeckt und bleiben es: „5 T-EUR“, „Euro-Cent“, „5 Mio. EUR“. Erlaubt bleiben „auteur“, „secteur“, „moteur“, „lecteur“, „meurtre“, „Keurig“, „Steuer“, „teuer“, „Meurer“, „Europa“, „heure“, „leur“, „Eure“, „Euroschlüssel“, „Neuer Kurs“. Sechs der neuen Fälle als Prüflauf (`Qa15Nachpruefung4Test`); gegen das alte Muster nach derselben Normalisierung wäre jeder ungemeldet geblieben (`QA4-gegenprobe-qa4test.ausgabe.txt`) |
| H-19 | ✅ erledigt | `SponsorKachelInvarianteTest` (fünf Seiten) grün, `testBf192…` und `testBf231…` entfernt. Die drei Docblocks und ein vierter nennen den behobenen Stand. Gegenprobe der Invariante im Browser: siehe „Code-Review“ unten |

## Akzeptanzkriterien (zweiter Fehlerauftrag)

Erneut ausgeführt wurde, was die beiden geänderten Dateien darstellen oder prüfen, dazu jede Logokachel als
Regression. Die übrigen Kriterien berührt der Auftrag nicht. Ihr Ergebnis steht im Abschnitt davor, ihre Prüfläufe
sind in der vollen Suite grün.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-02, AK-11, AK-31 (Kachel in Footer, Übersicht, Logoreihe) | ✅ | Browser, 2250 Messungen: Footer 16 200 Kacheln, Übersicht 975 und Logoreihe 900, alle 144 × 56 px; 0 abweichend. Bilder `QA4-AK-02-footer-320px.png`, `QA4-AK-31-logoreihe-414px.png`, `QA4-BF-231-uebersicht-320px.png` und `…-768px.png` |
| AK-14 | ✅ | Server, Sponsorenseite in fünf Sprachen: kein Betrag, keine Laufzeitart im Hauptbereich |
| AK-16 bis AK-21 | ✅ | Server, fünf Sprachen: `h1` mit dem Namen, Zeiträume, Zitat `blockquote lang="fr"` in Anführungszeichen der Seitensprache (lb/de „…“, fr « … », en “…”, pt «…»), gezeichnet „— Voll & Söhne S.à r.l.“. Website und Profile mit `rel="sponsored noopener"`, ohne `target`, Ziele exakt und in der Reihenfolge Website, Instagram, Facebook, LinkedIn. Logo im Kopfband mit leerem `alt` und `loading="lazy"`. „Nackt“: kein Zitat, kein Link, keine leere Linkzeile |
| AK-22, AK-23, AK-43 | ✅ | Server, fünf Sprachen: künftiger Slug, `unbekannt`, `VOLL`, `voll_`, `voll-`, `..%2F..%2Fetc%2Fpasswd`, `%3Cscript%3E` → 404; entfernter Slug → 301 auf `/xx/sponsoren` |
| AK-27, AK-28 | ✅ | `SponsorRules` ist geändert: `SponsorRulesTest` und `SponsorRegistryTest` in der vollen Suite grün |
| AK-40 | ✅ | Sponsorenseite: canonical `https://endlech.lu/xx/sponsoren/voll`, sechs Sprachverweise |
| AK-42, AK-55 | ✅ | 2250 Messungen, 0 Aufrufe an fremde Hosts |
| AK-49, AK-50, AK-52 bis AK-54 | ✅ | Server, fünf Sprachen: Beschreibung in der Seitensprache als drei `<p>`. Ohne Beschreibung kein Abschnitt; eine Fassung nur aus Leerraum blendet ihn in dieser Sprache aus. Profile mit `aria-label` samt Name. „Nur Profil“: genau ein LinkedIn-Link. Ehemalig: Beschreibung ja, Links nein |
| AK-51 | ✅ | siehe BF-233 |
| übrige 31 | wie im Abschnitt davor | Code nicht berührt. AK-26 und AK-48 ⚠️ nicht prüfbar, AK-47 ⚠️ teilweise |

## Edge Cases (zweiter Fehlerauftrag)

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-05 | ✅ | „Ëmil & Fils S.à r.l.“ und „Lëtzebuerger Bäckereien …“ ohne Überlauf und ohne Bruch, 15 Breiten × 5 Sprachen |
| EC-09 | ✅ | 170 Serverprüfungen ohne JavaScript |
| EC-11 | ✅ | ehemalig mit Profil: 0 Links nach außen |
| EC-13 | ✅ | `<script>alert(1)</script>` und `<b>` bleiben Text; kein `script`, `b` oder `br` im Hauptbereich |
| EC-14 | ✅ | „Nur Profil“: genau ein Link „LinkedIn“ |
| übrige | wie im Abschnitt davor | vom Auftrag nicht berührt |

## Regression (zweiter Fehlerauftrag)

Volle Suite: `php -d memory_limit=-1 bin/phpunit` → **2439 Tests, 0 Fehlschläge**, 17 416 Zusicherungen, 32
übersprungen (`qa/15/QA4-volle-suite.ausgabe.txt`). Ohne die 7 neuen QA-Tests sind es 2432 und 32, wie im
Abschlussbericht. Teillauf `QA15_REPRO=1` über `tests/Unit/Sponsor` und `tests/Functional/Sponsor`: 298 Tests, grün
(`QA4-sponsor-repro.ausgabe.txt`).

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 15 | Kopfband und Betragsregel | ✅ | siehe oben; Übersicht, Footer, Logoreihe, Seiten ehemaliger Sponsoren in 15 Breiten × 5 Sprachen ohne Überlauf (BF-192, BF-231 gehalten). **BF-234 ist vorbestehend:** Die Linkzeile ist seit `dbeab4f` (2026-10-28) unverändert, der Diff des zweiten Baus berührt sie nicht |
| 02 | Darstellung, Kachelgrößen | ✅ | Kopf und Footer in 2250 Messungen ohne Überlauf; die Kopfzeile der Produktion zum Vergleich 0 px |

**Code-Review.** Den Diff hat zusätzlich der `code-reviewer`-Agent gelesen. Seine Funde wurden geprüft, bevor sie hier
stehen:
- **Bestätigt, gemessen:** „Website-Knopf läuft über“. Der Agent hat das hergeleitet, im Browser ist es bestätigt →
  BF-234. Seine Grenze „ab rund 27 Zeichen“ ist zu niedrig: „Steuerberatungsgesellschaft“ (27) passt bei 320 px noch.
- **Verworfen, gemessen:** „`SponsorKachelInvarianteTest` kann den Kern von BF-232 nicht fangen, weil er `sm:w-min`,
  `grow` und `wrap-break-word` nicht prüft“. Im DOM einzeln entfernt (`QA4-invariante-gegenprobe.ausgabe.txt`):
  - Ohne `wrap-break-word` ändert sich nichts. Der `body` vererbt `overflow-wrap: break-word`.
  - Ohne `sm:w-min` läuft nichts über; ein Name rückt höchstens früher unter die Kachel.
  - Nur ohne `min-w-0` kommt der Überlauf zurück (+488 bis +744 px), und das prüft die Invariante.

  Dass sie die Linkzeile nicht sieht, ist richtig und steht bei BF-234.
- **Verworfen:** „`Qa15Nachpruefung3Test::offen()` ist toter Code“. Der Docblock behält die Methode ausdrücklich für
  künftige Reproduktionen, wie in `Qa15SponsorTest`. Ein Werkzeug, das ungenutzte private Methoden meldet, gibt es im
  Projekt nicht.
- **Kein Befund:** „`Eurobetrag`/`Europreis` werden nicht gemeldet“. Das ist der Preis dafür, dass „Europa“ erlaubt
  bleibt, siehe die Hinweise.

**Abschlussbericht gegengeprüft:**
- **Stimmt:**
  - „2432 Tests, 17 391 Zusicherungen, 32 übersprungen“ (`QA4`-Lauf vor der neuen Testdatei, identisch)
  - „Kachel bleibt 240 px“
  - „Ab 640 px bricht nur noch ein Wort über etwa 40 Zeichen“: gemessen ab 600 px nur das 73- und das 80-Zeichen-Wort
  - die vier Docblocks
  - „Nicht gebaut: H-16, H-17, H-18“
- **Fehlt:** Die Messreihe deckt nur das Kopfband ab, nicht den Rest der Seite. Dort steht BF-234.

## Sicherheitsprüfung (zweiter Fehlerauftrag)

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Fremde Kennungen (IDOR) | bestanden | keine kontogebundenen Daten; sieben Tarnadressen je Sprache → 404 |
| Zugriffsregeln | bestanden | künftiger Sponsor 404, entfernter 301 ohne Nennung, fünf Sprachen |
| Rate Limits | nicht berührt | der Auftrag legt keinen Weg an, der Mail auslöst, ein Geheimnis prüft oder den Bestand lädt; Sitemap-Deckel im Abschnitt davor belegt |
| Personendaten in Protokollen | bestanden | `server.log` und `var/log/test.log` nach allen Läufen: keine Mailadresse, kein Beschreibungstext, kein Sponsorname. Der QA-Kernel hat kein Protokoll geschrieben |
| Personendaten an externe Dienste | bestanden | 0 fremde Aufrufe in 2250 Messungen |
| Geheimnisse und Betrag im Diff | bestanden | `git diff` über `src`, `templates`, `config`, `translations`: kein Preis, kein Schlüssel, keine Umami- oder Push-Adresse; `.env.local` nicht gelesen |
| Eingaben als Auszeichnung | bestanden | siehe EC-13; Ausgabe durch Twig maskiert, kein `\|raw` |
| Betragsregel umgehen | bestanden mit Hinweis | die Kurzformen aus BF-233 und zehn weitere sind gedeckt; Restlücken ohne Angreiferweg → Hinweise H-20, H-21 |

## Fehler (zweiter Fehlerauftrag)

### BUG-14 · Der Website-Knopf der Sponsorenseite läuft bei langen Wörtern im Namen seitlich über — niedrig (BF-234)

**Betrifft:** WCAG 1.4.10 (Umfließen bei 320 px) auf einer Seite des Features; Feature 02 gilt laut Spec für neue
Seiten. Vorbestehend seit der Überarbeitung vom 2026-10-28 (`dbeab4f`), keine Regression.

**Reproduktion:**
1. Einen Sponsor mit Website und dem Namen „Wirtschaftsprüfungsgesellschaft Hoffmann & Partner S.à r.l.“ eintragen;
   im Test über `TestSponsors::use()`.
2. `/de/sponsoren/<slug>` in Chrome bei 320 px Fensterbreite öffnen.
3. `document.documentElement.scrollWidth` mit `clientWidth` vergleichen.

**Erwartet:** kein waagerechtes Scrollen; das Kopfband derselben Seite bricht denselben Namen auch richtig.

**Tatsächlich:** `scrollWidth` 343 bei 320. Das äußerste Element ist das `li` mit „Website von
Wirtschaftsprüfungsgesellsch…“ (rechte Kante 343). Messreihe `QA4-messung-namen.ausgabe.txt`, alle fünf Sprachen
gleich:

| Name (längstes Wort) | Überlauf |
|---|---|
| „Steuerberatungsgesellschaft Muller“ (27 Zeichen) | keiner, der Knopf passt bei 320 px noch |
| „Wirtschaftsprüfungsgesellschaft …“ (31) | +23 px bei 320 |
| „Grundstücksverwaltungs- und Projektentwicklungsgesellschaft …“ (31) | +21 px bei 320 |
| 73-Zeichen-Wort | +351 bei 320, +31 bei 640, +11 bei 660 |
| 80-Zeichen-Wort | +422 bei 320, +102 bei 640, +42 bei 700 |

Die Grenze liegt bei etwa 29 Zeichen in einem Wort. Bilder `QA4-BF-234-website-link-320px.png` und
`QA4-BF-234-website-link-80-zeichen-640px.png`.

**Ursache:**
- `<ul class="flex flex-wrap gap-3">`: Jedes `<li>` ist ein Flex-Element mit `min-width: auto`.
- Darin `<a class="inline-flex … px-6 border-2">`, dessen Text ein anonymes Flex-Element ist. Keiner der drei kann
  schmaler werden als das längste Wort.
- `overflow-wrap: break-word` am `body` senkt diese Mindestbreite nicht (wie bei BF-219).
- Die Profilknöpfe tragen nur den Plattformnamen und sind unkritisch.

**Ort:** `templates/sponsor/show.html.twig:96-97` (`li` und `a` des Website-Links); dieselbe Bauart `:107-108`
(Profile).

**Warum niedrig:**
- vorbestehend, wie BF-231
- nur bei einem Wort ab etwa 29 Zeichen im Namen
- auf der Produktion derzeit ohne Wirkung, weil `SponsorRegistry::entries()` leer ist
- ehemalige Sponsoren haben keinen Website-Knopf

Dagegen spricht: „Wirtschaftsprüfungsgesellschaft“ ist ein gewöhnlicher Firmenname, und die Seite ist die Gegenleistung
an den Sponsor.

**Warum kein Prüflauf es sah:** `SponsorKachelInvarianteTest` prüft nur Nachbarn einer Kachel. Die Messreihe des Baus
deckte nur das Kopfband ab.

**Vorschlag** (im DOM nachgestellt, ohne Dateiänderung, `QA4-BF-234-vorschlag.*`): `li` und `a` je
`min-w-0 max-w-full`, den Text des Knopfs in ein eigenes `<span class="min-w-0">`. Er bricht dann über das geerbte
`break-word`. Ergebnis bei sechs Namen und 320 bis 1280 px:
- 0 Überlauf
- wo vorher nichts überlief, unverändert (gleiche Höhe)
- sonst wird der Knopf eine Zeile höher (z. B. 92 → 116 px)

Der Prüflauf gehört in den Browser (`scrollWidth` bei 320 px mit einem 31-Zeichen-Wort). Die Invariante ließe sich auf
„jedes Flex-Element mit Namen trägt `min-w-0`“ erweitern.

**Behoben 2026-12-11** (`/sdd-build 15`, dritter Bau; Vorschlag der QA, Freigabe des Betreibers): `li` und `a` der
Linkzeile tragen `min-w-0 max-w-full`, der Knopftext steht in einem eigenen `span.min-w-0`; die Profilknöpfe sind gleich
gebaut. Prüflauf `SponsorNamenUmbruchTest`: Jede Textstelle mit einem Sponsornamen auf Sponsorenseite (fünf Sprachen),
Seite eines ehemaligen, Übersicht, Footer und Unternehmensseite wird bis zum `body` hochgelaufen — kein Text direkt in
einer Flex-Zeile, jedes Flex-Element (und jedes Element eines Grids ohne feste Spalten) mit `min-w-0`, jedes
`inline-flex`/`inline-block` mit `max-w-full`. Rot gegen den Stand davor (fünf Sprachen, je drei Verstöße), Gegenprobe
je Klasse rot. Browser (ganze Seite, sechs Namen × 14 Breiten 320–1280 × fünf Sprachen): Stand davor +23 (Wirtschafts…)
und +21 (Grundstücks…) bei 320, 50 von 70 Messungen bei den 73-/80-Zeichen-Wörtern; nachher 0 Überlauf in 420
Messungen, Kachel überall 240 × 96, der Knopf wird bei langen Namen ein bis zwei Zeilen höher.

## Hinweise (zweiter Fehlerauftrag, kein Befund)

- **H-20 · Zusammengeschriebene Mengenwörter passieren die Betragsregel:** „5 MioEUR“, „5 TsdEUR“. „Mio.“ und „Tsd.“ mit
  Punkt oder Leerzeichen werden gemeldet. Die Eingaben kommen vom Betreiber, es gibt keinen Angreiferweg.
- **H-21 · Zusammensetzungen mit „Euro“ vorn passieren:** „Eurobeitrag von 500“, „Europreis 500“, „Eurobetrag 500“,
  „Eurobeträge“ (`QA4-betrag-normalisiert.ausgabe.txt`). Das ist der
  Preis dafür, dass „Europa“ erlaubt bleibt. „Cent“, „centimes“ und „cêntimos“ allein passieren nach der Entscheidung
  zu BF-233.
- **H-22 · „Teuro“** (umgangssprachlich für den Euro) wird gemeldet: ein Fehlalarm, kein Leck. Er fällt beim Prüflauf
  vor dem Commit auf.
- **H-16, H-17, H-18** bleiben unverändert offen. Sie waren nicht im Auftrag.
- **Footer bei 320 px:** Die zwölf Kacheln stehen einspaltig. Das ist richtig gemessen, aber der Footer wird lang.
- **Übersicht:** Mit `w-min` sind die Karten unterschiedlich hoch. Bei 320 px stehen auch kurze Namen mehrzeilig neben
  der Kachel. Der Bau hat das als Preis dokumentiert.

## Neue Tests (zweiter Fehlerauftrag)

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Unit/Sponsor/Qa15Nachpruefung4Test.php` | 7 | BF-233: sechs Kurzformen, die weder `SponsorRulesTest` noch `Qa15Nachpruefung3Test` aufzählen (TEuro, kEuro, „(5 TEUR)“, Eurocents, Eurocent mit weichem Trennzeichen, TEUR in voller Breite), jede mit Sponsor, Sprache und „Eurobetrag“ gemeldet. Dazu ein Fall mit erlaubten Wörtern, in denen t, k oder m vor „eur“ steht (Steuer, teure, Feuerwehr, lecteur, meurtre, Keurig, chauffeur …), in fünf Sprachen |

Gegenprobe: Jeder der sechs Fälle bliebe mit dem Muster vor dem zweiten Bau ungemeldet
(`QA4-gegenprobe-qa4test.ausgabe.txt`). Für BF-234 gibt es keinen PHPUnit-Test, die Wirkung lässt sich nur im Browser
messen (`QA4-messung.mjs.txt`).

## Nächster Schritt (zweiter Fehlerauftrag)

1. **`/sdd-deploy 15`.** Status `approved`. Vor dem Ausrollen den Arbeitsstand committen und auf `main` bringen (er
   liegt uncommittet auf `fix/15-sponsoren-befunde`).
2. Optional vorher **`/sdd-klaeren 15`** zu BF-234 und den Hinweisen H-20 bis H-22, dann `/sdd-build 15` mit dem
   Vorschlag oben. BF-234 hält die Auslieferung nicht auf.
3. Unverändert: AK-26 und AK-48 nach der Auslieferung nachholen.

# Nachprüfung · dritter Fehlerauftrag vom 2026-12-11 (BF-234)

Stand: 2026-12-11 · Geprüft gegen `spec.md` und den Abschlussbericht „dritter Fehlerauftrag (BF-234)“ in `tasks.md` ·
in eigener Session, ohne Bauverlauf · Stand des Baus: uncommittet auf `fix/15-sponsoren-befunde`, HEAD `d2897a6`
(= `main`). Die Abschnitte oben bleiben stehen. BUG-14 trägt den Vermerk „Behoben 2026-12-11“ des Baus; die Gegenprobe
dazu steht hier. Geändert hat der dritte Bau `templates/sponsor/show.html.twig` (Linkzeile) und `CLAUDE.md` (eine
⚠-Zeile im Abschnitt Sponsoren), neu ist `tests/Functional/Sponsor/SponsorNamenUmbruchTest.php`.

**Wie geprüft wurde.** Eigener Aufbau außerhalb des Repositorys unter `/tmp/qa15c/`. Am Repository wurde nichts
verändert außer einer neuen Testdatei, den Nachweisen unter `qa/15/QA5-*`, diesem Bericht, `features/befunde.md` und
`features/index.md` (Zeilen 11 und 15). `tailwind:build` und `typescript:build` schrieben nur nach `var/`.
- **Server:** `php -S` mit Router (`QA5-router.php.txt`, abgeleitet aus der Vorlage des Auftrags) und einem von
  `App\Kernel` abgeleiteten Testkernel (`QA5-QaKernel.php.txt`; Cache und Protokolle unter `/tmp/qa15c`). Jeder Stand
  lief als eigener Server; die Vorlagen eines Vergleichsstands kamen über einen vorgeschalteten Twig-Pfad, keine Datei
  im Repository wurde dafür geändert (`QA5-varianten.diff.txt`):
  - 8171 Arbeitsstand
  - 8172 „vorher“: die Linkzeile wie vor dem dritten Bau
  - 8173 „main“: die Sponsor-Vorlagen von `main`
  - 8174 bis 8179 „g1“ bis „g6“: je eine Klasse der Reparatur entfernt (g1 `min-w-0` am Knopftext, g2 `max-w-full` am
    Link, g3 `min-w-0` am `li`, g4 eigenes `span`, g5 `max-w-full` am `li`) und g6 der Vorschlag zu BF-235

  Uhr 2027-06-15, Sponsoren aus `InMemorySponsorSource` (erfundene Namen):
  - 13 aktive, jeder mit Website, Zitat, Beschreibung in fünf Sprachen und drei Profilen: „Acme S.à r.l.“,
    „Steuerberatungsgesellschaft Muller“ (Wort mit 27 Zeichen), „Wirtschaftsprüfungsgesellschaft Hoffmann & Partner
    S.à r.l.“ (31), „Grundstücksverwaltungs- und Projektentwicklungsgesellschaft Lux“ (31), „Lëtzebuerger
    Rollstuhlbasketballveräinegung a.s.b.l.“, „Ëmil & Fils S.à r.l.“, „Café « L’Ëmil » & <Söhne> "Test"“, je ein
    Wort mit 40, 60 und 80 Zeichen, 80 × „W“ und zwei lange Namen aus kurzen Wörtern (75 und 76 Zeichen)
  - „nur Profil“ (ohne Website), „nackt“ (ohne Website, Zitat, Beschreibung), zwei ehemalige (eine mit dem Wort
    „Grundstücksverwaltungsgesellschaft“, 34 Zeichen, eine mit 80 Zeichen), ein entfernter Slug
  - jede Beschreibung mit einem Wort aus 45 Zeichen und einem Zeilenumbruch
- **Browser:** Chromium über Playwright, **15 Breiten** (320, 360, 375, 390, 414, 480, 540, 600, 640, 700, 768, 800,
  900, 1024, 1280) × **fünf Sprachen**. Arbeitsstand: 17 Sponsorenseiten, Übersicht, Unternehmensseite, `/legal`,
  `/presse`, `/open` und Startseite, zusammen **1725 Messungen**. Vergleichsstände nur die Sponsorenseiten (vorher,
  main und g6 je 1275, g1 bis g5 je 1125). Gemessen je Aufruf:
  - `scrollWidth` gegen `clientWidth` und das äußerste Element
  - je Knopf der Linkzeile: Kante gegen Liste und Bildschirm, Text gegen den Rahmen, Abstand jeder Textzeile zum
    Kreisbogen der Ecke, Höhe und Zeilenzahl, Pfeil gegen Text
  - jeder Wortbruch im Knopftext, mit der natürlichen Breite des Worts gegen die verfügbare Zeile
  - Maße jeder Logokachel
  - Aufrufe an fremde Hosts

  Skripte `QA5-messung.cjs.txt`, `QA5-auswerten.cjs.txt`; Ergebnis aller Stände
  `QA5-messung-auswertung.ausgabe.txt`; Bilder `QA5-*.png` (`QA5-bilder*.cjs.txt`).
- **Zugänglichkeit:** zugänglicher Name aller Links (Playwright `ariaSnapshot`) vor und nach dem Bau,
  Tab-Reihenfolge, Fokusrahmen, Textabstände nach WCAG 1.4.12 bei 320 px, axe-core auf dem Hauptbereich
  (`QA5-a11y.*`, `QA5-name.*`).
- **Ohne JavaScript:** 390 Serverprüfungen in fünf Sprachen (`QA5-server-pruefung.*`), dazu EC-13
  (`QA5-ec13.ausgabe.txt`).
- **Gegenproben**, alle ohne Dateiänderung: `SponsorNamenUmbruchTest` gegen vorher, main und g1 bis g6
  (`QA5-gegenprobe-umbruchtest.ausgabe.txt`); die eigenen Tests gegen vorher, main und g6 bis g9
  (`QA5-gegenprobe-qa5test.ausgabe.txt`).
- **Nachher:** alle eigenen Server gestoppt; die fremden auf 8114 und 8115 nicht berührt. Testdatenbank nur gelesen;
  Registry, Vorlagen und Produktionscode unverändert. Der Testkernel hat kein Protokoll geschrieben.

## Fazit (dritter Fehlerauftrag)

**Production-ready: ja**, mit einem neuen *niedrigen* Befund und den bekannten Vorbehalten: AK-26 und AK-48 sind
nicht prüfbar, AK-47 ist bis zum Zählweg belegt.

- **BF-234 ist behoben.** In 1725 Messungen läuft keine Seite über, auf keiner Breite und in keiner Sprache, auch nicht
  mit Wörtern aus 80 Zeichen. Von 4125 gemessenen Knöpfen ragt keiner über Liste oder Bildschirm. Die Gegenprobe bringt
  die alten Werte genau zurück: +23 px („Wirtschaftsprüfungs…“) und +21 px („Grundstücks…“) bei 320, das 80-Zeichen-Wort
  +446 bei 320 bis +66 bei 700. Gebrochen wird nur, wo ein Wort breiter ist als die Zeile (230 Brüche, kein unnötiger).
- **Nichts anderes hat sich verschoben.** Kacheln im Maß, kein fremder Aufruf, zugänglicher Name aller Links auf 20 von
  20 Seiten gleich, axe ohne Verstoß, Fokus und Tab-Reihenfolge unverändert. Die volle Suite ist grün.

**Ein neuer Befund:**

- **BF-235 (niedrig, Folge der Reparatur, keine Regression gegenüber `main`).** Der Website-Knopf darf jetzt mehrzeilig
  werden, behält aber `rounded-full`. Sein Eckradius ist die halbe Höhe; ab fünf Zeilen schneidet der Rahmen durch die
  erste und letzte Textzeile. Gemessen in 45 Fällen:
  - „Grundstücksverwaltungs- und Projektentwicklungsgesellschaft Lux“ bei 320 px, alle fünf Sprachen (1,7 px)
  - das 80-Zeichen-Wort bei 320 px (1,7 px)
  - 80 × „W“ bis 480 px (bis 16,4 px)

  Mit vier Zeilen bleibt der Text im Knopf („Wirtschaftsprüfungs…“, beide Namen aus kurzen Wörtern). Vor dem Bau lief
  der Knopf an denselben Stellen über die Seite hinaus. Vorschlag: fester Radius `rounded-3xl`; nachgestellt ohne
  Kollision und ohne Überlauf, einzeilige Knöpfe pixelgleich.

| | Anzahl |
|---|---|
| Befunde des Auftrags | 1 (BF-234) |
| davon nachweislich behoben | 1 |
| Akzeptanzkriterien | 55 von 55: 14 erneut ausgeführt (AK-04 und AK-16 in dem Teil, den der Bau berührt), 41 aus den Nachprüfungen davor übernommen (Code nicht berührt, ihre Prüfläufe sind in der vollen Suite grün) |
| davon bestanden | 52 |
| davon durchgefallen | 0 |
| teilweise | 1 (AK-47: Zählweg belegt, Umami nicht) |
| **nicht prüfbar** | 2 (AK-26, AK-48) |
| Edge Cases | 14 von 14; EC-05, EC-09, EC-13 und EC-14 erneut ausgeführt, die übrigen übernommen |
| Neue Befunde | 1: BF-235 (*niedrig*) |
| Tests neu geschrieben | 12 in einer Datei, davon 5 Reproduktionen BF-235 (übersprungen, scharf rot) |
| Tests grün | 7 von 7 (dazu 5 übersprungen) |
| Volle Suite | **2460 Tests, 0 Fehlschläge**, 17 496 Zusicherungen, 37 übersprungen (ohne die 12 neuen: 2448 und 32, wie im Abschlussbericht) |
| Regression: berührte Features | 2 (15 selbst, 02 Darstellung); Hauptweg bestanden 2 |

## Befunde des Auftrags im Einzelnen

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-234 (niedrig) | ✅ behoben | Browser, Arbeitsstand, 1725 Messungen: **0 Überlauf**. Linkzeile: 975 Website- und 3150 Profilknöpfe, über die Liste 0, über den Bildschirm 0, Text über den Rahmen 0, Pfeil über dem Text 0. Gegenprobe „vorher“ (1275 Messungen): 200 mit Überlauf, wp +23 und grund +21 bei 320, rollstuhl +12, w40 +108 bis +14, w60 +244 bis +24, w80 +446 bei 320 bis +66 bei 700 — die Werte des Abschlussberichts. „main“ zusätzlich mit dem Kopfband aus BF-232 (520 von 1275). Knopfhöhe (de) bei 320/640/1280 px: Acme 48/48/48, „Steuerberatungs…“ 92/48/48, „Wirtschaftsprüfungs…“ 116/68/48, „Grundstücks…“ 140/68/48, 80-Zeichen-Wort 140/92/92. Bilder `QA5-BF-234-linkzeile-wp-320px.png` und `…-vorher.png`, `…-80-zeichen-640px.png` und `…-vorher.png`, `…-80xW-320px.png`, `…-rollstuhl-pt-1280px.png`, `…-grund-fr-320px-fokus.png`. Server, fünf Sprachen: Knopftext „Website von <Name>“ im Wortlaut, Aufbau `span.min-w-0` plus `span[aria-hidden]` mit dem Pfeil (`QA5-server-pruefung.ausgabe.txt`) |

## Akzeptanzkriterien (dritter Fehlerauftrag)

Erneut ausgeführt wurde, was die Linkzeile darstellt, dazu jede Stelle, an der ein Sponsorname steht, und jede
Logokachel als Regression. Die übrigen Kriterien berührt der Auftrag nicht.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-02 (gleich große Fläche) | ✅ | 1725 Messungen: Footer 20 700 Kacheln und Übersicht/Unternehmensseite 2025, alle 144 × 56 px; Sponsorenseiten 1275 Kacheln 240 × 96 px; 0 abweichend. Reihenfolge nicht berührt |
| AK-04 (Teil: Name statt „Logo“) | ✅ | `Qa15Nachpruefung5Test::testNameStehtDortNurImAltEinerFestenKachel`: Footer und Unternehmensseite führen den Namen als `alt` einer Kachel mit `shrink-0` und `w-36`. Fokus und Tippfläche nicht berührt, wie im Abschnitt davor |
| AK-16 (Teil: Link „Website von <Name>“) | ✅ | Server, fünf Sprachen, drei Sponsoren: Text im Wortlaut der Übersetzung, Pfeil `aria-hidden` |
| AK-17 | ✅ | Server, fünf Sprachen: Ziel exakt `https://<slug>.example`, `rel` mit `sponsored` und `noopener`, kein `target` |
| AK-20 | ✅ | „nackt“: kein Link, keine leere Liste, fünf Sprachen |
| AK-21, AK-54 | ✅ | ehemalig: kein Link, Etikett „Ehemaliger Sponsor“, Beschreibung bleibt; fünf Sprachen. Zwei ehemalige mit 34- und 80-Zeichen-Wort ohne Überlauf in 15 Breiten |
| AK-22, AK-23, AK-43 | ✅ | künftiger Slug, `unbekannt`, `WP`, `wp-`, `%3Cscript%3E` → 404 ohne Sponsornamen; entfernter Slug → 301 auf `/xx/sponsoren`; fünf Sprachen |
| AK-40 | ✅ | canonical `https://endlech.lu/xx/sponsoren/<slug>` und mindestens fünf Sprachverweise |
| AK-42, AK-55 | ✅ | 1725 Messungen, 0 Aufrufe an fremde Hosts; im Markup keine fremde Ressource außer canonical und Sprachverweisen |
| AK-52 | ✅ | Server, fünf Sprachen: je Profil ein Link mit dem Plattformnamen als Text, `aria-label` „<Plattform> von <Name>“ (en „<Name> on <Plattform>“), Ziel wie vereinbart, `rel` mit `sponsored noopener`, Reihenfolge Website, Instagram, Facebook, LinkedIn. Zugänglicher Name vor und nach dem Bau gleich (`QA5-name.ausgabe.txt`) |
| übrige 41 | wie in den Abschnitten davor | Code nicht berührt. AK-26 und AK-48 ⚠️ nicht prüfbar, AK-47 ⚠️ teilweise |

## Edge Cases (dritter Fehlerauftrag)

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-05 | ✅ | „Ëmil & Fils S.à r.l.“, „Café « L’Ëmil » & <Söhne> "Test"“ und „Lëtzebuerger Rollstuhl…“ ohne Überlauf in 15 Breiten × 5 Sprachen; `<Söhne>` steht maskiert (`&lt;Söhne&gt;`, roh nie) |
| EC-09 | ✅ | 390 Serverprüfungen ohne JavaScript |
| EC-13 | ✅ | Zeilenumbruch in der Beschreibung → eigenes `<p>`, kein `<br>` und kein `<script>` im Hauptbereich, fünf Sprachen (`QA5-ec13.ausgabe.txt`); das 45-Zeichen-Wort der Beschreibung ohne Überlauf |
| EC-14 | ✅ | „nur Profil“: genau Instagram, Facebook, LinkedIn, fünf Sprachen; Bild `QA5-EC-14-nur-profil-320px.png` |
| übrige | wie in den Abschnitten davor | vom Auftrag nicht berührt |

## Regression (dritter Fehlerauftrag)

Volle Suite: `php -d memory_limit=-1 bin/phpunit` → **2460 Tests, 0 Fehlschläge**, 17 496 Zusicherungen, 37
übersprungen (`qa/15/QA5-volle-suite.ausgabe.txt`). Ohne die 12 neuen QA-Tests sind es 2448 und 32, wie im
Abschlussbericht; die fünf zusätzlich übersprungenen sind die Reproduktionen von BF-235.

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 15 | Linkzeile der Sponsorenseite | ✅ | siehe oben; Übersicht, Footer, Unternehmensseite und Seiten ehemaliger Sponsoren in 15 Breiten × 5 Sprachen ohne Überlauf, Kacheln im Maß (BF-192, BF-231, BF-232 gehalten) |
| 02 | Darstellung, Fokus, Textabstände | ✅ | Fokusrahmen 2 px durchgehend auf jedem Knopf, Tab-Reihenfolge Website → Instagram → Facebook → LinkedIn, axe auf dem Hauptbereich ohne Verstoß (drei Sponsoren × fünf Sprachen bei 320 px, mit gesetzten Textabständen); Textabstände nach WCAG 1.4.12 bei 320 px: Die Linkzeile läuft nicht mehr über (vorher +85 und +82 px), siehe H-26 |

Die Abhängigkeiten B15, B16, B22, 05, 10 und 11 berührt der Diff nicht. `/presse`, `/open`, `/legal` und die
Startseite liefen in der Messreihe ohne Überlauf; ihre Prüfläufe sind in der vollen Suite grün.

**Code-Review.** Den Diff hat zusätzlich der `code-reviewer`-Agent gelesen. Seine Funde wurden geprüft, bevor sie hier
stehen:
- **Bestätigt → H-24:** „Die Fälle Footer und Unternehmensseite in `SponsorNamenUmbruchTest` prüfen nichts.“ Dort steht
  der Name nur im `alt`, die Mindestzahl ist 0, die Schleife läuft nie. Jetzt festgehalten in
  `Qa15Nachpruefung5Test::testNameStehtDortNurImAltEinerFestenKachel`, Gegenprobe rot (Name als Text neben der Kachel:
  g7; Kachel ohne `shrink-0`: g8).
- **Bestätigt und eingegrenzt → BF-235:** „Mehrzeiliger Knopf mit `rounded-full` überlappt den Rahmen.“ Der Agent nannte
  zwei bis vier Zeilen. Gemessen schneidet der Rahmen erst ab fünf Zeilen; bei vier Zeilen bleibt der Text innen.
- **Teils unerheblich, teils → H-25:** Docblock-Ungenauigkeiten. „Kam viermal zurück (… BF-234)“ ist richtig gezählt,
  BF-234 war das vierte Auftreten. „31-Zeichen-Wort“ übergeht den ehemaligen Sponsor mit 34 Zeichen; das steht bei H-25.
- **Verworfen:** „`flex sm:flex-col` gilt als Spalte und wird übersprungen.“ Der Code wertet nur ein `flex-col` ohne
  Präfix als Spalte und `flex sm:flex-col` als Zeile; nachgelesen in `istFlexZeile()`.

**Abschlussbericht gegengeprüft:**
- **Stimmt:**
  - „rot gesehen, dann grün: 5 (je drei Verstöße)“: gegen „vorher“ fünf Fehlschläge mit je drei Verstößen
  - die vier Gegenproben: g1 bis g4 je rot
  - die Browserzahlen „vorher“ (+23, +21, +446 … +66) und „nachher 0“; Kachel überall 240 × 96
  - die Knopfhöhen (de, 320 px) und „wo vorher nichts überlief, gleich hoch“
  - 2448 Tests, 32 übersprungen
- **Stimmt nicht ganz:**
  - „je Seite eine Mindestzahl gefundener Stellen, damit der Lauf nicht leer grün wird“ und „sofort grün … dort war der
    Name schon richtig eingebettet“: Für Footer und Unternehmensseite ist die Mindestzahl 0, dort steht der Name gar
    nicht als Text (H-24).
  - Die Gegenproben belegen, dass der Prüflauf die Klassen sieht, nicht, dass jede Klasse nötig ist. Ohne `min-w-0` am
    `li` (g3) und ohne `max-w-full` am `li` (g5) läuft nichts über (H-25).
- **Fehlt:** Der mehrzeilige Knopf wurde nur auf Überlauf gemessen, nicht auf seine Form. Dort steht BF-235.

## Sicherheitsprüfung (dritter Fehlerauftrag)

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Fremde Kennungen (IDOR) | bestanden | keine kontogebundenen Daten; fünf Tarnadressen je Sprache → 404 ohne Sponsornamen |
| Zugriffsregeln | bestanden | künftiger Sponsor 404, entfernter 301 ohne Nennung, fünf Sprachen |
| Rate Limits | nicht berührt | der Auftrag legt keinen Weg an, der Mail auslöst, ein Geheimnis prüft oder den Bestand lädt |
| Personendaten in Protokollen | bestanden | `var/log/test.log` nach der vollen Suite: kein Sponsorname, kein Beschreibungstext. Der Testkernel hat kein Protokoll geschrieben |
| Personendaten an externe Dienste | bestanden | 0 fremde Aufrufe in 1725 Messungen |
| Geheimnisse und Betrag im Diff | bestanden | `git diff` über `src`, `templates`, `config`, `translations`: kein Preis, kein Schlüssel, keine Umami- oder Push-Adresse; `.env.local` nicht gelesen |
| Eingaben als Auszeichnung | bestanden | siehe EC-05 und EC-13; Ausgabe durch Twig maskiert, kein `\|raw` |
| Zugänglicher Name umgangen | bestanden | kein `aria-label` am Website-Link, sichtbarer Text gleich Linkname (WCAG 2.5.3); Profile mit Namen im `aria-label`, sichtbarer Plattformname darin enthalten |

## Fehler (dritter Fehlerauftrag)

### BUG-15 · Der mehrzeilige Website-Knopf der Sponsorenseite schneidet mit `rounded-full` durch die Schrift — niedrig (BF-235)

**Betrifft:** Lesbarkeit und Darstellung auf einer Seite des Features (Feature 02, WCAG 1.4.10 als Folge des
Umbruchs). Entstanden mit der Reparatur von BF-234: Vorher lief der Knopf an denselben Stellen über die Seite hinaus,
jetzt bricht er um und behält die Pillenform. Auf `main` gibt es den Fall nicht, dort läuft die Seite über.

**Reproduktion:**
1. Einen Sponsor mit Website und dem Namen „Grundstücksverwaltungs- und Projektentwicklungsgesellschaft Lux“ eintragen;
   im Test über `TestSponsors::use()`.
2. `/fr/sponsoren/<slug>` in Chrome bei 320 px Fensterbreite öffnen.
3. Den Knopf „Site web de … ↗“ ansehen.

**Erwartet:** Der Text steht vollständig innerhalb des Rahmens.

**Tatsächlich:** Der Knopf ist 140 px hoch (fünf Zeilen), der Eckradius damit 70 px. Der Rahmen schneidet das „S“ von
„Site web de“ und das Ende von „…chaft Lux“ (Bild `QA5-BF-235-grund-fr-320px.png`). Messreihe
`QA5-messung-auswertung.ausgabe.txt`, Abschnitt „arbeit“, Punkt 2:

| Name | Zeilen bei 320 px | Text in der Ecke |
|---|---|---|
| „Wirtschaftsprüfungsgesellschaft Hoffmann & Partner S.à r.l.“ | 4 | keiner |
| „Association Luxembourgeoise des Amis …“, „Lëtzebuerger Associatioun …“ | 4 | keiner |
| „Grundstücksverwaltungs- und Projektentwicklungsgesellschaft Lux“ | 5 | 1,7 px, alle fünf Sprachen |
| Wort mit 80 Zeichen | 5 | 1,7 px, alle fünf Sprachen |
| 80 × „W“ | 8 bei 320, 5 bei 480 | 16,4 px bei 320, 11,5 bei 360, 6,6 bei 375 bis 414, 1,7 bei 480 |

Zusammen 45 Fälle. Die Profilknöpfe tragen nur den Plattformnamen und sind nicht betroffen.

**Ursache:** `rounded-full` setzt den Radius auf die halbe Höhe. Bei einem einzeiligen Knopf (48 px) sind das 24 px,
gleich dem seitlichen Innenabstand `px-6`. Bei fünf Zeilen sind es 70 px, die erste und letzte Zeile reichen dann in
die Rundung.

**Ort:** `templates/sponsor/show.html.twig:102` (Website-Link), dieselbe Klasse `:114` (Profile).

**Warum niedrig:**
- nur bei Namen mit einem sehr langen Wort, die bei 320 bis 480 px auf fünf und mehr Zeilen brechen
- bei realistischen Namen 1,7 px, der Text bleibt lesbar
- auf der Produktion derzeit ohne Wirkung, weil `SponsorRegistry::entries()` leer ist
- vorher lief die Seite an derselben Stelle über; das war schlechter

**Warum kein Prüflauf es sah:** `SponsorNamenUmbruchTest` liest Klassen, keine gerenderten Maße. Die Messreihe des Baus
prüfte `scrollWidth`, nicht die Form des Knopfs.

**Vorschlag** (nachgestellt als Variante g6, ohne Dateiänderung): an beiden Knöpfen `rounded-full` durch `rounded-3xl`
(1,5 rem = 24 px) ersetzen.
- Einzeilige Knöpfe sind 48 px hoch, der Radius bleibt 24 px: Die Bilder bei 320 und 1280 px sind byte-gleich
  (`QA5-BF-235-acme-320px.png` gegen `QA5-BF-235-vorschlag-acme-320px.png`).
- In 1275 Messungen 0 Kollisionen und 0 Überlauf; `SponsorNamenUmbruchTest` bleibt grün.
- Bilder `QA5-BF-235-vorschlag-grund-fr-320px.png` und `QA5-BF-235-vorschlag-80xW-320px.png`.

Die Reproduktion `Qa15Nachpruefung5Test::testBf235…` prüft nur die Klasse; die Wirkung belegt der Browser.

**Behoben 2026-12-11** (`/sdd-build 15`, vierter Bau; Vorschlag der QA, Freigabe des Betreibers): `rounded-3xl` (24 px)
statt `rounded-full` an Website- und Profilknöpfen. Reproduktion `Qa15Nachpruefung5Test::testBf235…` scharf geschaltet
(`self::offen('BF-235')` entfernt, Docblock auf den behobenen Stand): rot gegen den Stand davor in fünf Sprachen, jetzt
grün. Browser (sieben Namen einschließlich 80 × „W“, 14 Breiten 320–1280 × fünf Sprachen, 1470 Knöpfe, gemessen an
den Ecken der Zeilenboxen): mit `rounded-full` 40 Knöpfe mit Kollision, tiefste 19,4 px; nachher keine, kein Überlauf.
Einzeiliger Knopf (Acme, 1280 px) bildgleich.

## Hinweise (dritter Fehlerauftrag, kein Befund)

- **H-23 · Ein Wort, das gerade nicht mehr in den Knopf passt, bricht vor den letzten Buchstaben:**
  „Steuerberatungsgesellscha|ft“ bei 320 px (Bild `QA5-H-23-steuer-320px.png`). Das ist unvermeidbar, weil das Wort
  breiter ist als die Zeile. Vor dem Bau ragte es 9 px in den Innenabstand (`…-vorher.png`). Mit `hyphens-auto` und dem
  `lang` der Seite trennte der Browser an einer Silbe; das ist Geschmack, keine Anforderung.
- **H-24 · Zwei der neun Fälle von `SponsorNamenUmbruchTest` prüfen nichts:** Footer und Unternehmensseite. Dort steht
  der Name nur im `alt` einer festen Kachel, die Mindestzahl ist 0. Der Abschlussbericht nennt sie „als Wächter
  belegt“, der Docblock spricht von einer Mindestzahl je Seite. Festgehalten ist der heutige Zustand jetzt in
  `Qa15Nachpruefung5Test::testNameStehtDortNurImAltEinerFestenKachel`. Er wird rot, sobald dort ein Name als Text
  erscheint (dann braucht der Umbruchtest eine Mindestzahl über 0) oder die Kachel ihre feste Breite verliert.
- **H-25 · Der Prüflauf ist strenger als die Wirkung, und sein Docblock nennt nur 31 Zeichen.** Gemessen ohne je eine
  Klasse (`QA5-messung-auswertung.ausgabe.txt`, g1 bis g5):
  - Ohne `min-w-0` am `li` (g3) und ohne `max-w-full` am `li` (g5) läuft nichts über; `max-w-full` am Link reicht.
  - Ohne `min-w-0` am Knopftext (g1) oder ohne eigenes `span` (g4) läuft die Seite erst ab einem Wort aus etwa 40
    Zeichen über; die Namen mit 31 Zeichen passen.
  - Nur ohne `max-w-full` am Link (g2) kommt der volle alte Überlauf zurück.

  Der Prüflauf sieht `whitespace-nowrap`, `truncate` und `wrap-normal` nicht; jede dieser Klassen brächte einen
  Überlauf zurück, ohne dass er rot wird. „31-Zeichen-Wort“ im Docblock und in `CLAUDE.md` übergeht den ehemaligen
  Sponsor mit 34 Zeichen.
- **H-26 · Textabstände nach WCAG 1.4.12 bei 320 px:** Der Link „Kont opmaachen“ (lb, +14 px) bzw. „Create account“
  (en, +4 px) im Seitenkopf reicht über den Bildschirm. Das gehört zur App-Hülle, steht so auch auf `main`, und der Text
  wird nicht abgeschnitten. Nach 02/AK-16 ist das kein Befund. Die Linkzeile selbst läuft mit den Textabständen nicht
  mehr über (vorher +85 und +82 px).
- **H-16 bis H-18 und H-20 bis H-22** bleiben unverändert offen. Sie waren nicht im Auftrag.

## Neue Tests (dritter Fehlerauftrag)

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Functional/Sponsor/Qa15Nachpruefung5Test.php` | 12 | BF-234, fünf Sprachen: sichtbarer Text und zugänglicher Name des Website-Links unverändert, kein `aria-label`, Pfeil `aria-hidden` (WCAG 2.5.3). BF-235, fünf Sprachen: Reproduktion, übersprungen außer mit `QA15_REPRO=1`, dann rot. H-24, Footer und Unternehmensseite: kein Name als Text, Logo mit dem Namen als `alt` in einer Kachel mit `shrink-0` und `w-36` |

Gegenproben (`QA5-gegenprobe-qa5test.ausgabe.txt`):
- `aria-label` am Website-Link (g9): die fünf BF-234-Fälle rot
- Name als Text neben der Kachel (g7) und Kachel ohne `shrink-0` (g8): beide H-24-Fälle rot
- Vorschlag `rounded-3xl` (g6): die fünf Reproduktionen grün; vorher und main rot

Die erste Fassung des H-24-Tests war selbst leer: `//body//text()` trifft in einem `Dom\HTMLDocument` nichts, weil die
Elemente im HTML-Namensraum stehen. Die Gegenprobe g7 blieb deshalb grün. Berichtigt über `local-name()`, danach rot
wie erwartet.

## Nächster Schritt (dritter Fehlerauftrag)

1. **`/sdd-deploy 15`.** Status `approved`. Vor dem Ausrollen den Arbeitsstand committen und auf `main` bringen (er
   liegt uncommittet auf `fix/15-sponsoren-befunde`).
2. Optional vorher **`/sdd-klaeren 15`** zu BF-235 und den Hinweisen H-23 bis H-25, dann `/sdd-build 15` mit dem
   Vorschlag oben (eine Klasse an zwei Stellen). BF-235 hält die Auslieferung nicht auf.
3. Unverändert: AK-26 und AK-48 nach der Auslieferung nachholen.

# Nachprüfung · vierter Fehlerauftrag vom 2026-12-11 (BF-235)

Stand: 2026-12-11 · Geprüft gegen `spec.md` und den Abschlussbericht „vierter Fehlerauftrag (BF-235)“ in `tasks.md` ·
in eigener Session, ohne Bauverlauf · Stand des Baus: uncommittet auf `fix/15-sponsoren-befunde`, HEAD `d2897a6`
(= `main`). Die Abschnitte oben bleiben stehen; BUG-15 trägt den Vermerk „Behoben 2026-12-11“ des Baus, die Gegenprobe
dazu steht hier. Geändert hat der vierte Bau `templates/sponsor/show.html.twig` (zwei Klassen, ein Kommentar) und
`tests/Functional/Sponsor/Qa15Nachpruefung5Test.php` (Reproduktion scharf, Docblock).

**Wie geprüft wurde.** Eigener Aufbau außerhalb des Repositorys unter `/tmp/qa15d/`. Am Repository wurde nichts
verändert außer einer neuen Testdatei, den Nachweisen unter `qa/15/QA6-*`, diesem Bericht, `features/befunde.md` und
`features/index.md` (Zeilen 11 und 15).
- **Server:** `php -S` mit Router (`QA6-router.php.txt`, aus einer Kopie der Vorlage des Auftrags) und einem von
  `App\Kernel` abgeleiteten Testkernel (`QA6-QaKernel.php.txt`; Cache und Protokolle unter `/tmp/qa15d`). Vergleichsstände
  über einen vorgeschalteten Twig-Pfad, keine Datei im Repository geändert (`QA6-varianten.diff.txt`):
  - 8181 Arbeitsstand
  - 8182 „vorher“: beide Knöpfe `rounded-full` (Stand nach dem dritten Bau)
  - nur für PHPUnit: „profilfull“ (nur die Profilknöpfe `rounded-full`) und „eckig“ (ohne Radius-Klasse)

  Uhr 2027-06-15, Sponsoren aus `InMemorySponsorSource` (erfundene Namen):
  - 13 aktive, jeder mit Website, Zitat, Beschreibung in fünf Sprachen und drei Profilen: „Acme S.à r.l.“,
    „Steuerberatungsgesellschaft Muller“, „Wirtschaftsprüfungsgesellschaft Hoffmann & Partner S.à r.l.“,
    „Grundstücksverwaltungs- und Projektentwicklungsgesellschaft Lux“, „Lëtzebuerger Rollstuhlbasketballveräinegung
    a.s.b.l.“, „Café « L’Ëmil » & <Söhne> "Test"“, je ein Wort mit 40, 60 und 80 Zeichen, 80 × „W“
  - neu in dieser Prüfung: „WW WW …“ (27 × „WW“, 80 Zeichen aus kurzen Wörtern), „ÉÈÊËÀÂÄÎÏÔÖÛÜŸÇ Ångström
    Gépjárműgyártó Qypjgy Ltd“ (Großbuchstaben mit Akzenten, Unterlängen) und „Association Luxembourgeoise des Amis de
    la Rue et des Personnes Handicapées“ (ein gewöhnlicher langer Vereinsname)
  - „nur Profil“ (ohne Website), „nackt“ (ohne Website, Zitat, Beschreibung), zwei ehemalige (Wort mit 34 und mit 80
    Zeichen), ein künftiger, ein entfernter Slug
- **Browser:** Chromium 1255 über Playwright, **15 Breiten** (320 bis 1280) × **fünf Sprachen** × **23 Seiten**
  (17 Sponsorenseiten, Übersicht, Unternehmensseite, Startseite, `/presse`, `/open`, `/legal`) = **1725 Messungen**;
  „vorher“ die 14 Sponsorenseiten mit Linkzeile (1050). Dazu Textabstände nach WCAG 1.4.12 bei 320, 375, 768 und
  1280 px (460 und 280 Messungen). Gemessen je Knopf der Linkzeile: jede Textzeile (`Range.getClientRects`) gegen die
  innere Rundung, mit dem Radius, den der Browser nach der CSS-Eckenregel tatsächlich nutzt, abzüglich Rahmen — einmal
  am Glyphenrechteck, einmal an der Zeilenbox (mit Zeilenabstand, die strengere Messung des Baus); dazu Text über
  Rahmen, Liste, Bildschirm, Zeilen und Höhe. **Zusätzlich auf jeder Seite jedes Element mit Eckradius**, dessen Text
  die innere Rundung schneidet — nicht nur die Linkzeile. Ferner Seitenüberlauf, Kachelmaße, Aufrufe an fremde Hosts.
  Skripte `QA6-messung.cjs.txt`, `QA6-auswerten.cjs.txt`; Ergebnis `QA6-messung-auswertung.ausgabe.txt`.
- **Bilder:** 16 PNG der Linkzeile, je Arbeitsstand und vorher, dazu Fokus und Hover (`QA6-bilder.cjs.txt`,
  `QA6-bilder.ausgabe.txt`); einzeilige Knöpfe per SHA-256 verglichen.
- **Zugänglichkeit:** axe-core 4.13.0 auf dem Hauptbereich (WCAG 2.x A/AA), fünf Sponsoren × fünf Sprachen × 320 und
  1280 px = 50 Läufe; Tab-Reihenfolge der Linkzeile in fünf Sprachen (`QA6-a11y.*`).
- **Ohne JavaScript:** 655 Serverprüfungen in fünf Sprachen; HTML-Vergleich Arbeitsstand gegen vorher auf 85 Seiten
  (`QA6-server-pruefung.*`, `QA6-html-vergleich.py.txt`).
- **Gegenproben**, ohne Dateiänderung: `Qa15Nachpruefung5Test` und der neue `Qa15Nachpruefung6Test` gegen vorher,
  profilfull und eckig (`QA6-gegenprobe.ausgabe.txt`).
- **Nachher:** beide eigenen Server gestoppt; die fremden auf 8114 und 8115 nicht berührt. Testdatenbank nur gelesen;
  Registry, Vorlagen und Produktionscode unverändert.

## Fazit (vierter Fehlerauftrag)

**Production-ready: ja**, mit einem neuen *niedrigen* Befund an der Dokumentation und den bekannten Vorbehalten: AK-26
und AK-48 sind nicht prüfbar, AK-47 ist bis zum Zählweg belegt.

- **BF-235 ist behoben.** In 4125 Knöpfen der Linkzeile (1725 Messungen) schneidet keine Textzeile die Rundung, weder
  am Glyphenrechteck noch an der Zeilenbox, auch nicht mit Textabständen nach WCAG 1.4.12 (1100 Knöpfe, bis neun
  Zeilen). Der Radius bleibt bei jeder Höhe 24 px. Die Gegenprobe bringt den Fehler zurück: 65 Knöpfe mit Schrift in
  der Ecke, tiefste 19,4 px. Auf keiner anderen Seite schneidet irgendein gerundetes Element seinen Text.
- **Nichts anderes hat sich verschoben.** Das HTML ist bis auf die Klasse gleich (85 von 85 Seiten), einzeilige Knöpfe
  sind pixelgleich (10 von 10), Kacheln im Maß, kein fremder Aufruf, axe ohne Verstoß, Fokus und Tab-Reihenfolge
  unverändert. Die volle Suite ist grün.

**Ein neuer Befund:**

- **BF-236 (niedrig, Dokumentation).** Die Regel aus BF-235 steht nur im Twig-Kommentar und in `tasks.md`. Das
  Design-System nennt für Aktionen weiter `rounded-full` und kennt `rounded-3xl` nicht; die ⚠-Zeile zu Sponsornamen in
  `CLAUDE.md` nennt `min-w-0` und `max-w-full`, nicht die Form. Wer den nächsten umbrechenden Knopf baut, liest dort und
  baut BF-235 nach.

| | Anzahl |
|---|---|
| Befunde des Auftrags | 1 (BF-235) |
| davon nachweislich behoben | 1 |
| Akzeptanzkriterien | 55 von 55: 15 erneut ausgeführt (AK-04 und AK-16 in dem Teil, den der Bau berührt), 40 aus den Nachprüfungen davor übernommen (Code nicht berührt, ihre Prüfläufe sind in der vollen Suite grün) |
| davon bestanden | 52 |
| davon durchgefallen | 0 |
| teilweise | 1 (AK-47: Zählweg belegt, Umami nicht) |
| **nicht prüfbar** | 2 (AK-26, AK-48) |
| Edge Cases | 14 von 14; EC-05, EC-09, EC-13 und EC-14 erneut ausgeführt, die übrigen übernommen |
| Neue Befunde | 1: BF-236 (*niedrig*) |
| Tests neu geschrieben | 10 in einer Datei |
| Tests grün | 10 von 10 |
| Volle Suite | **2470 Tests, 0 Fehlschläge**, 17 601 Zusicherungen, 32 übersprungen (ohne die 10 neuen: 2460, 17 511 und 32, wie im Abschlussbericht) |
| Regression: berührte Features | 2 (15 selbst, 02 Darstellung); Hauptweg bestanden 2 |

## Befunde des Auftrags im Einzelnen

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-235 (niedrig) | ✅ behoben | Browser, Arbeitsstand, 1725 Messungen: 975 Website- und 3150 Profilknöpfe, **Kollision Glyphenzeile 0, Kollision Zeilenbox 0**, Text über Rahmen, Liste oder Bildschirm 0; einzeilig 48 px hoch mit 24 px Radius, mehrzeilig (611 Fälle, bis acht Zeilen) Radius 24 px. Mit Textabständen: 1100 Knöpfe, bis neun Zeilen, 0 Kollisionen. Gegenprobe „vorher“ (1050 Messungen): genutzte Radien 34 bis 106 px, **65 Knöpfe mit Schrift in der Ecke** (Grundstücks… und 80-Zeichen-Wort 4,8 px bei 320; 80 × „W“ 19,4 px bei 320 bis 4,8 px bei 540; „WW WW …“ 9,6 px bei 320 bis 4,8 px bei 390), an der Zeilenbox 170 (tiefste 21 px). Website-Knopf (de) bei 320/640/1280 px unverändert hoch: Grundstücks… 140/68/48, 80 × „W“ 212/116/116. Einzeilige Knöpfe (Acme, fünf Sprachen, 320 und 1280 px) gegen vorher byte-gleich, 10 von 10. HTML gleich bis auf die Klasse, 85 von 85 Seiten. Bilder `QA6-linkzeile-{grund-fr-320px,wwww-de-320px,wkurz-de-320px,asso-pt-320px,w80-en-640px}-{arbeit,vorher}.png`, `QA6-linkzeile-acme-de-{320,1280}px-{arbeit,vorher}.png`. Server, fünf Sprachen: Website- und Profilknöpfe tragen `rounded-3xl` und kein `rounded-full` (`QA6-server-pruefung.ausgabe.txt`; gegen vorher scheitern genau diese 80 Prüfungen). Reproduktion `Qa15Nachpruefung5Test::testBf235…`: grün, gegen vorher rot in fünf Sprachen |

## Akzeptanzkriterien (vierter Fehlerauftrag)

Erneut ausgeführt wurde, was die Linkzeile darstellt, dazu jede Logokachel und jede Stelle, an der ein Sponsorname
steht, als Regression. Die übrigen Kriterien berührt der Auftrag nicht.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-02 (gleich große Fläche) | ✅ | 1725 Messungen: Footer, Übersicht und Unternehmensseite 22 725 Kacheln, alle 144 × 56 px; Sponsorenseiten 1275 Kacheln, alle 240 × 96 px; 0 abweichend |
| AK-04 (Teil: Name statt „Logo“) | ✅ | `Qa15Nachpruefung5Test::testNameStehtDortNurImAltEinerFestenKachel` grün (`QA6-gegenprobe.ausgabe.txt`, arbeit) |
| AK-16 (Teil: Link „Website von <Name>“) | ✅ | Server, fünf Sprachen: sichtbarer Text im Wortlaut der Übersetzung, Pfeil `aria-hidden`, kein `aria-label` |
| AK-17 | ✅ | Server, fünf Sprachen: Ziel exakt `https://<slug>.example`, `rel` mit `sponsored` und `noopener`, kein `target` |
| AK-20 | ✅ | „nackt“: kein bezahlter Link, kein Zitat, keine Linkzeile; fünf Sprachen |
| AK-21, AK-54 | ✅ | ehemalig: kein Website- und kein Profillink, Etikett „Ehemaliger Sponsor“ in der Seitensprache, Beschreibung bleibt; fünf Sprachen |
| AK-22, AK-23, AK-43 | ✅ | künftiger Slug und Tarnadressen → 404 ohne Sponsornamen; entfernter Slug → 301 auf `/xx/sponsoren`; fünf Sprachen |
| AK-40 | ✅ | canonical `https://endlech.lu/xx/sponsoren/<slug>` und mindestens fünf Sprachverweise |
| AK-42, AK-55 | ✅ | 1725 Messungen, 0 Aufrufe an fremde Hosts |
| AK-50 | ✅ | „nackt“ ohne Abschnitt „Über …“, fünf Sprachen |
| AK-52 | ✅ | Server, fünf Sprachen: je Profil der Plattformname als Text, `aria-label` „<Plattform> von <Name>“ in der Seitensprache, Ziel wie vereinbart, `rel` mit `sponsored noopener`; Tab-Folge Website → Instagram → Facebook → LinkedIn → „Sponsor werden“ in fünf Sprachen (`QA6-a11y.ausgabe.txt`) |
| übrige 40 | wie in den Abschnitten davor | Code nicht berührt. AK-26 und AK-48 ⚠️ nicht prüfbar, AK-47 ⚠️ teilweise |

## Edge Cases (vierter Fehlerauftrag)

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-05 | ✅ | „Café « L’Ëmil » & <Söhne> "Test"“ und der Name aus Akzent-Großbuchstaben ohne Überlauf und ohne Kollision in 15 Breiten × 5 Sprachen; `<Söhne>` steht maskiert (`&lt;Söhne&gt;`, roh nie) |
| EC-09 | ✅ | 655 Serverprüfungen ohne JavaScript |
| EC-13 | ✅ | Zeilenumbruch in der Beschreibung → eigenes `<p>`, kein `<br>` und kein `<script>` im Hauptbereich, fünf Sprachen |
| EC-14 | ✅ | „nur Profil“: genau Instagram, Facebook, LinkedIn, alle mit `rounded-3xl`; fünf Sprachen |
| übrige | wie in den Abschnitten davor | vom Auftrag nicht berührt |

## Regression (vierter Fehlerauftrag)

Volle Suite zweimal (`php -d memory_limit=-1 bin/phpunit`):
- ohne die neuen Tests **2460 Tests, 0 Fehlschläge**, 17 511 Zusicherungen, 32 übersprungen, keiner aus Feature 15
  (`qa/15/QA6-volle-suite.ausgabe.txt`)
- mit `Qa15Nachpruefung6Test` **2470 Tests, 0 Fehlschläge**, 17 601 Zusicherungen, 32 übersprungen
  (`qa/15/QA6-volle-suite-2.ausgabe.txt`)

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 15 | Linkzeile der Sponsorenseite | ✅ | siehe oben; Übersicht, Footer, Unternehmensseite und Seiten ehemaliger Sponsoren in 15 Breiten × 5 Sprachen ohne Überlauf, Kacheln im Maß (BF-192, BF-231, BF-232, BF-234 gehalten) |
| 02 | Darstellung, Fokus, Textabstände | ✅ | Fokusrahmen 2 px `cyan-700` mit 2 px Abstand folgt dem Radius 24 px, Hover füllt den Website-Knopf mit `gray-900` bei weißer Schrift (Bilder `QA6-linkzeile-grund-fr-320px-{fokus,hover}.png`); axe ohne Verstoß in 50 Läufen; Textabstände nach WCAG 1.4.12: Linkzeile ohne Überlauf und ohne Kollision, siehe H-28 |

Die Abhängigkeiten B15, B16, B22, 05, 10 und 11 berührt der Diff nicht. `/presse`, `/open`, `/legal` und die
Startseite liefen in der Messreihe ohne Überlauf, kein gerundetes Element dort schneidet seinen Text.

**Code-Review.** Den Diff hat zusätzlich der `code-reviewer`-Agent gelesen. Seine Funde wurden geprüft, bevor sie hier
stehen:
- **Bestätigt → H-27:** „Der Test deckt die Profilknöpfe nicht ab.“ `Qa15Nachpruefung5Test` wählt die Links über den
  Text „Projektentwicklungsgesellschaft“; ein Profilknopf zeigt nur den Plattformnamen. Gegenprobe: mit `rounded-full`
  an den Profilknöpfen (profilfull) bleibt er grün.
- **Bestätigt → H-27:** „Die Behauptung ist nur halb geprüft.“ Der Test sichert nur das Fehlen von `rounded-full` zu.
  Gegenprobe: ganz ohne Radius-Klasse (eckig) bleibt er grün.
- **Bestätigt → BF-236:** „Das Design-System widerspricht dem Template.“ `docs/design-system.md:252` nennt
  `rounded-full` für „Aktion, CTA, Abzeichen, Chip“, `rounded-3xl` kommt dort und in `CLAUDE.md` nicht vor; im ganzen
  Verzeichnis `templates/` steht es nur in `sponsor/show.html.twig`.
- **Verworfen:** „`qa-report.md:36` sagt noch, der Knopf behält `rounded-full`.“ Die Abschnitte eines Berichts halten
  den Stand ihrer Prüfung fest und werden nicht umgeschrieben; BUG-15 trägt den Vermerk „Behoben“, die Gegenprobe steht
  in diesem Abschnitt.

**Abschlussbericht gegengeprüft:**
- **Stimmt:**
  - 2460 Tests, 17 511 Zusicherungen, 32 übersprungen, keiner aus Feature 15; 176 Funktionstests unter
    `tests/Functional/Sponsor`
  - Reproduktion „rot gesehen, dann grün: 5“: gegen vorher fünf Fehlschläge, jetzt grün
  - tiefste Kollision vorher 19,4 px (hier am Glyphenrechteck, 80 × „W“ bei 320 px; an der Zeilenbox 21 px), nachher 0
  - einzeiliger Knopf vorher und nachher byte-gleich (hier zehn Bilder statt einem)
  - „Systemweite Änderungen: keine“: der HTML-Vergleich zeigt nur die Klasse
  - „Profilknöpfe ohne eigenen Test“ ist offen benannt
- **Stimmt, aber mit Folge:** Ohne eigenen Test der Profilknöpfe kehrt `rounded-full` dort zurück, ohne dass ein
  Prüflauf rot wird (H-27).
- **Fehlt:**
  - Die Regel ist dort nicht nachgetragen, wo der nächste Bauer liest (BF-236).
  - Nicht nur Namen mit einem sehr langen Wort waren betroffen. Auch ein Name aus kurzen Wörtern und, mit
    Textabständen, ein gewöhnlicher Vereinsname schnitten vorher in die Rundung (H-29). Behoben ist das mit.

## Sicherheitsprüfung (vierter Fehlerauftrag)

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Fremde Kennungen (IDOR) | bestanden | keine kontogebundenen Daten; Tarnadressen je Sprache → 404 ohne Sponsornamen |
| Zugriffsregeln | bestanden | künftiger Sponsor 404, entfernter 301 ohne Nennung, fünf Sprachen |
| Rate Limits | nicht berührt | der Auftrag legt keinen Weg an, der Mail auslöst, ein Geheimnis prüft oder den Bestand lädt |
| Personendaten in Protokollen | bestanden | `var/log/test.log` nach beiden Suiteläufen: kein Sponsorname, kein Beschreibungstext (0 Treffer); der Testkernel schrieb kein Anwendungsprotokoll |
| Personendaten an externe Dienste | bestanden | 0 fremde Aufrufe in 1725 Messungen |
| Geheimnisse und Betrag im Diff | bestanden | der Diff des vierten Baus ist eine Klasse an zwei Stellen, ein Kommentar und ein Testdocblock; kein Preis, kein Schlüssel; `.env.local` nicht gelesen |
| Eingaben als Auszeichnung | bestanden | siehe EC-05 und EC-13; Ausgabe durch Twig maskiert, kein `\|raw` |
| Zugänglicher Name | bestanden | HTML bis auf die Klasse gleich, also Namen unverändert; kein `aria-label` am Website-Link (WCAG 2.5.3) |

## Fehler (vierter Fehlerauftrag)

### BUG-16 · Die Radius-Regel aus BF-235 steht nicht dort, wo gebaut wird — niedrig (BF-236)

**Betrifft:** Dokumentation (Design-System, `CLAUDE.md`), Folge des vierten Baus. Kein Laufzeitverhalten.

**Reproduktion:**
1. `docs/design-system.md:248–255` lesen, Tabelle „Radien — die Konvention nach Bauteil“.
2. Dagegen `templates/sponsor/show.html.twig:104` und `:116` lesen.
3. `CLAUDE.md:816–820` lesen, die ⚠-Zeile zu Sponsornamen.

**Erwartet:** Wer einen Knopf mit Nutzertext baut, der umbrechen darf, findet im Design-System oder in `CLAUDE.md`
den Radius, der dafür gilt. `CLAUDE.md` verlangt: „Bei Änderungen … an Komponenten-Mustern die passende Datei
mitziehen“.

**Tatsächlich:** Die Tabelle nennt `rounded-full` für „Aktion, CTA, Abzeichen, Chip“ und kennt `rounded-3xl` nicht.
Die ⚠-Zeile in `CLAUDE.md` nennt `min-w-0` und `max-w-full`, nicht die Form. Die Regel steht nur im Twig-Kommentar
(`show.html.twig:98–99`), in `tasks.md` und im Nachtrag in `befunde.md`. `rounded-3xl` kommt in `templates/` nur in
dieser Datei vor.

**Warum das zählt:** Das Muster hinter BF-235 kam fünfmal zurück, jedes Mal an der nächsten Stelle, die die
Lehre nicht kannte (BF-219, BF-231, BF-232, BF-234, BF-235). Ein Bauer, der der Tabelle folgt, setzt an den nächsten
Knopf mit Nutzertext wieder `rounded-full`.

**Ort:** `docs/design-system.md:252`; `CLAUDE.md:816–820`.

**Warum niedrig:** Es betrifft keinen Besucher heute. Die Sponsorenseite ist richtig gebaut, und `Qa15Nachpruefung6Test`
hält beide Knopfarten fest.

**Vorschlag:**
- In der Radius-Tabelle eine Zeile „`rounded-3xl` | Knopf mit Nutzertext, der umbrechen darf (BF-235)“, dazu ein Satz:
  `rounded-full` nur, wo der Text fest ist oder nicht umbricht.
- Die ⚠-Zeile in `CLAUDE.md` um die Form ergänzen: „… und ein Knopf, der dadurch mehrzeilig wird, trägt `rounded-3xl`
  statt `rounded-full` (BF-235)“.

**Behoben 2026-12-11** (`/sdd-build 15`, fünfter Bau; Vorschlag der QA, Freigabe des Betreibers): Die Radius-Tabelle in
`docs/design-system.md` begrenzt `rounded-full` auf Aktionen mit festem, einzeiligem Text und führt eine Zeile
`rounded-3xl` für Aktionen mit Nutzertext, die umbrechen dürfen (BF-235). Die ⚠-Zeile zu Sponsornamen in `CLAUDE.md`
endet mit dem Halbsatz „Ein Knopf, der so umbricht, trägt `rounded-3xl` statt `rounded-full`“ samt Verweis auf die
Tabelle. Kein Code geändert, kein Prüflauf (die Regel selbst prüft seit BF-235 `Qa15Nachpruefung5Test` und
`Qa15Nachpruefung6Test`).

## Hinweise (vierter Fehlerauftrag, kein Befund)

- **H-27 · Der Prüflauf zu BF-235 sieht die Profilknöpfe nicht und prüft nur ein Fehlen.** `Qa15Nachpruefung5Test::
  testBf235…` wählt den Website-Knopf über den Sponsornamen im Text und sichert nur „kein `rounded-full`“ zu. Mit
  `rounded-full` an den Profilknöpfen oder ganz ohne Radius bleibt er grün (`QA6-gegenprobe.ausgabe.txt`, profilfull
  und eckig). Geschlossen durch `Qa15Nachpruefung6Test`: jeder bezahlte Link der Linkzeile, mit und ohne Website, trägt
  `rounded-3xl` und kein `rounded-full`; rot gegen vorher, profilfull und eckig in je zehn Fällen.
- **H-28 · Textabstände nach WCAG 1.4.12 lassen den Seitenkopf auch bei 768 px überlaufen.** Zu H-26 (320 px: lb +14,
  en +4) kommen bei 768 px lb +19 („Umellen“, „Kont opmaachen“) und fr +33 („Connexion“, „S'inscrire“). Äußerstes
  Element ist die rechte Gruppe im `header`, auf jeder der 23 Seiten gleich, auch ohne Sponsorinhalt, und im Stand
  vorher genauso (`QA6-kopf-textabstand.ausgabe.txt`, `QA6-probe-kopf.cjs.txt`). App-Hülle, nicht Feature 15; der Text
  wird nicht abgeschnitten.
- **H-29 · Die Einstufung von BF-235 nahm zu wenig an.** BUG-15 nannte „nur bei Namen mit einem sehr langen Wort“. Im
  Stand vorher schnitt auch „WW WW …“ (nur kurze Wörter) bei 320 bis 390 px in die Rundung (bis 9,6 px), mit
  Textabständen auch „Association Luxembourgeoise des Amis …“ (9,6 px bei 320) und der Akzent-Name (4,8 px). Bilder
  `QA6-linkzeile-wkurz-de-320px-vorher.png`, `QA6-linkzeile-asso-pt-320px-vorher.png`. Für einen langen Vereinsnamen
  wäre das sichtbar gewesen. Der Bau hat es mit behoben; es ändert nichts am Ergebnis, nur an der Lehre: eine Form an
  mehr als dem längsten Wort messen.
- **H-23** (Wortbruch vor den letzten Buchstaben) bleibt, wie er war. **H-16 bis H-18, H-20 bis H-22, H-24 bis H-26**
  bleiben unverändert offen; sie waren nicht im Auftrag.

## Neue Tests (vierter Fehlerauftrag)

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Functional/Sponsor/Qa15Nachpruefung6Test.php` | 10 | BF-235, fünf Sprachen × zwei Sponsoren (mit Website und drei Profilen: vier Links; nur Profile: drei Links): jeder bezahlte Link der Linkzeile trägt `rounded-3xl` und kein `rounded-full`, die Zahl der Links ist festgelegt (kein leerer grüner Lauf) |

Gegenproben (`QA6-gegenprobe.ausgabe.txt`): gegen vorher, profilfull und eckig je zehn Fehlschläge; im Arbeitsstand
grün (10 Tests, 90 Zusicherungen).

## Nächster Schritt (vierter Fehlerauftrag)

1. **`/sdd-deploy 15`.** Status `approved`. Vor dem Ausrollen den Arbeitsstand committen und auf `main` bringen (er
   liegt uncommittet auf `fix/15-sponsoren-befunde`).
2. Optional vorher **`/sdd-klaeren 15`** zu BF-236, dann `/sdd-build 15` mit dem Vorschlag oben (eine Tabellenzeile,
   ein Halbsatz). BF-236 hält die Auslieferung nicht auf.
3. Unverändert: AK-26 und AK-48 nach der Auslieferung nachholen.

# Nachprüfung · fünfter Fehlerauftrag vom 2026-12-11 (BF-236)

Stand: 2026-12-11 · Geprüft gegen `spec.md` und den Abschlussbericht „fünfter Fehlerauftrag (BF-236)“ in `tasks.md` ·
in eigener Session, ohne Bauverlauf · Stand des Baus: uncommittet auf `fix/15-sponsoren-befunde`, HEAD `d2897a6`
(= `main`). Die Abschnitte oben bleiben stehen; BUG-16 trägt den Vermerk „Behoben 2026-12-11“ des Baus, die Gegenprobe
dazu steht hier. Geändert hat der fünfte Bau nur `docs/design-system.md` (Radius-Tabelle, eine Zeile eingegrenzt, eine
neu) und `CLAUDE.md` (Halbsatz in der ⚠-Zeile zu Sponsornamen). Seit der vierten Nachprüfung ist keine Datei unter
`src/`, `templates/`, `translations/`, `config/` oder `tests/` verändert worden (Änderungszeiten); der Diff gegen HEAD
ist in diesen Verzeichnissen derselbe wie dort.

**Wie geprüft wurde.** Eigener Aufbau außerhalb des Repositorys unter `/tmp/qa15e/`. Am Repository wurde nichts
verändert außer einer neuen Testdatei, den Nachweisen unter `qa/15/QA7-*`, diesem Bericht, `features/befunde.md` und
`features/index.md` (Zeilen 11 und 15).
- **Server:** `php -S 127.0.0.1:8191` mit Router (`QA7-router.php.txt`, aus einer Kopie der Vorlage des Auftrags) und
  einem von `App\Kernel` abgeleiteten Testkernel (`QA7-QaKernel.php.txt`; Cache unter `/tmp/qa15e`, kein
  Anwendungsprotokoll entstanden). Uhr 2027-06-15, Sponsoren aus `InMemorySponsorSource`, erfundene Namen: 13 aktive
  (einer mit Website, 300-Zeichen-Zitat, Beschreibung mit `<script>`, `<b>`, Anführungszeichen und Leerzeile in fünf
  Sprachen und drei Profilen; „École Ëmil & Fils S.à r.l.“ mit Zitat; „nur Profil“; „nackt“; einer mit Pause und
  Wiederkehr; zwölf passen in den Footer), zwei ehemalige (einer mit Website, Zitat, Beschreibung und Profilen), ein
  künftiger, ein am Vortag beendeter und zugleich entfernter Slug. Weitere Sätze über Cookie: leer, nur ehemalig, Ende
  am 31. März, und neu „unsichtbar“ (H-30). Uhr je Anfrage einstellbar, auch als UTC-Zeitpunkt.
- **Serverprüfungen ohne JavaScript:** 454 Prüfungen in fünf Sprachen über 44 Kriterien und drei Randfälle
  (`QA7-server-pruefung.*`), darunter Tageswechsel nach Luxemburger Kalendertag mit UTC-Uhr, Entfernung gewinnt,
  Sitemap, Byte-Gleichheit der Startseite bis auf den Footer, Logo-Dateitypen.
- **Browser:** Chromium 1255 über Playwright (`QA7-browser.*`): Footer in 4 Breiten × 5 Sprachen, Tastatur und Fokus,
  verzögertes Laden bei 390 × 844 px, Aufrufe an fremde Hosts auf sechs Seiten, das Zählskript scharf unter dem Namen
  `endlech.lu` (Auflösung per `--host-resolver-rules` auf den eigenen Server, fremde Ziele im Browser abgefangen, nichts
  hat die Maschine verlassen), ohne JavaScript, axe-core auf `main` und `footer` (50 Läufe). Dazu die Radius-Regel aus
  BF-236 am Bestand: 8 Seiten × 4 Breiten × 5 Sprachen, jedes gerundete Element mit Text, Zeilen, Höhe, genutzter Radius
  und Schrift gegen die innere Rundung (`QA7-radius.*`, Kollisionslogik aus `QA6-messung.cjs.txt`).
  ⚠ Die erste Fassung der Radius-Messung in `QA7-browser.cjs.txt` zählte Zeilen nach unterschiedlichen
  Rechteck-Oberkanten und hielt so „Instagram“ für zweizeilig; ihre Zeile `FEHL BF-236` in `QA7-browser.ausgabe.txt`
  ist ein Messfehler des Skripts, kein Befund. `QA7-radius.cjs.txt` zählt Textbänder ohne senkrechte Überlappung und
  ersetzt sie.
- **Angriff:** 16 Schreibweisen fremder Hosts gegen die Profilregel (`QA7-url-probe.*`), Leerprüfung der Regeln mit
  unsichtbaren Zeichen (`QA7-H-30-*`).
- **Nachher:** eigener Server auf 8191 gestoppt; die fremden auf 8114 und 8115 nicht berührt. Testdatenbank nur
  gelesen; Registry, Vorlagen und Produktionscode unverändert.

## Fazit (fünfter Fehlerauftrag)

**Production-ready: ja.** Kein neuer Befund. Die bekannten Vorbehalte bleiben: AK-26 und AK-48 sind nicht prüfbar,
AK-47 ist bis zum Zählaufruf belegt.

- **BF-236 ist behoben.** Die Radius-Tabelle in `docs/design-system.md` begrenzt `rounded-full` auf festen Text und
  führt `rounded-3xl` für Aktionen mit Nutzertext; die ⚠-Zeile in `CLAUDE.md` nennt die Form und verweist auf die
  Tabelle. Was die neue Zeile über die Form behauptet, stimmt im Browser: 133 einzeilige Knöpfe der Linkzeile sind 48 px
  hoch mit 24 px Radius, also eine Pille; die sieben zweizeiligen 68 px hoch mit 24 px. „Ab fünf Zeilen“ deckt sich mit
  der Messung der vierten Nachprüfung (Schrift in der Ecke erst ab fünf Zeilen). In 3020 gerundeten Elementen mit Text
  auf acht Seiten schneidet keins seine Schrift.
- **Sonst hat sich nichts bewegt.** Alle 454 Serverprüfungen bestanden, ebenso 182 von 183 Browserprüfungen — die eine
  rote Zeile ist der Messfehler oben, nachgemessen in `QA7-radius`. axe ohne Verstoß, die volle Suite grün.

**Zwei Hinweise ohne Befund:**
- **H-30:** Ein Zitat, eine Beschreibung oder ein Name nur aus unsichtbaren Zeichen besteht die Prüfregeln; das Zitat
  steht dann als leerer Kasten auf der Seite. Erweitert H-13 und H-16 um Zitat und Name, gleiche Einordnung
  (konstruierte Eingabe des Betreibers).
- **H-31:** Die neue Tabellenzeile sagt „einzeilig“. Zehn Elemente mit festem Text und `rounded-full` brechen bei 320
  oder 375 px auf zwei Zeilen um (13 Messungen), ohne die Schrift zu schneiden.

**Behoben 2026-12-11** (`/sdd-build 15`, sechster Bau): Der Betreiber hat **H-30 zum Befund BF-237** erklärt und zur
Behebung freigegeben, dazu H-31.
- **BF-237:** Neue Methode `Sponsor::isBlank()` (`/^[\s\p{Z}\p{Cf}]*$/u`). Dieselbe Regel bildet die Absätze der Seite
  (`descriptionParagraphs()`) und prüft in `SponsorRules` Name, Zitat und jede Kurzbeschreibung auf „leer“. Die zehn
  Reproduktionen in `Qa15Nachpruefung7Test` sind scharf geschaltet, rot gegen den Stand davor und jetzt grün. Für den
  Namen kamen fünf Fälle in `SponsorRulesTest` hinzu, ebenfalls erst rot.
- **Gegentest:** Typografische Leerzeichen innerhalb eines Textes bleiben erlaubt (geschütztes Leerzeichen im Namen,
  schmales vor „!“ im französischen Zitat). Ohne die Anker `^…$` der Regel wird er rot.
- **H-31:** In der Radius-Tabelle steht jetzt „mit festem Text“ statt „mit festem, einzeiligem Text“.

| | Anzahl |
|---|---|
| Befunde des Auftrags | 1 (BF-236) |
| davon nachweislich behoben | 1 |
| Akzeptanzkriterien | 55 von 55: 53 erneut ausgeführt (46 an Server oder Browser, 7 über benannte Prüfläufe der vollen Suite), AK-26 und AK-48 wie bisher nicht prüfbar |
| davon bestanden | 52 |
| davon durchgefallen | 0 |
| teilweise | 1 (AK-47: Zählaufruf belegt, Umami nicht) |
| **nicht prüfbar** | 2 (AK-26, AK-48) |
| Edge Cases | 14 von 14; EC-04, EC-08, EC-09, EC-13 und EC-14 erneut ausgeführt, die übrigen übernommen |
| Neue Befunde | 0 |
| Tests neu geschrieben | 11 in einer Datei (davon 10 Reproduktionen zu H-30, übersprungen) |
| Tests grün | 1 von 1 ausgeführt, 10 übersprungen |
| Volle Suite | **2481 Tests, 0 Fehlschläge**, 17 609 Zusicherungen, 42 übersprungen (ohne die neue Datei: 2470, 17 601 und 32, wie im Abschlussbericht) |
| Regression: berührte Features | keins mit Code; 15 und das Design-System (02) gemessen, Hauptweg bestanden |

## Befunde des Auftrags im Einzelnen (fünfter Fehlerauftrag)

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-236 (niedrig) | ✅ behoben | `docs/design-system.md:252` „`rounded-full` \| Aktion, CTA, Abzeichen, Chip — mit festem, einzeiligem Text“, `:253` „`rounded-3xl` \| Aktion mit Nutzertext, die umbrechen darf … einzeilig bei 48 px Höhe dieselbe Pille, mehrzeilig bleibt die Ecke 24 px — `rounded-full` schnitt dort ab fünf Zeilen durch die Schrift (BF-235)“; `CLAUDE.md:820–822` „Ein Knopf, der so umbricht, trägt `rounded-3xl` statt `rounded-full` (BF-235 …; Radius-Tabelle in `docs/design-system.md`)“. Die Aussagen gegen den Browser gehalten (`QA7-radius.ausgabe.txt`): Linkzeile 140 Knöpfe auf 40 Seitenaufrufen, alle `rounded-3xl`; einzeilig 133, alle 48 px hoch mit 24 px genutztem Radius; mehrzeilig 7 (Website-Knopf bei 320 und 375 px), 68 px hoch, Radius 24 px; Schrift in der Rundung 0 von 3020 Elementen. „Ab fünf Zeilen“: in `QA6-messung-auswertung.ausgabe.txt` beginnen die Glyphen-Kollisionen des Stands mit `rounded-full` bei 5 Zeilen (an der Zeilenbox bei 4). Die Tabelle rendert ohne verschluckte spitze Klammern (Annahme im Abschlussbericht). Am Code ändert der Auftrag nichts; die Regel selbst halten `Qa15Nachpruefung5Test` und `Qa15Nachpruefung6Test` fest, beide grün in der vollen Suite |

## Akzeptanzkriterien (fünfter Fehlerauftrag)

Der Auftrag berührt keinen Code. Erneut ausgeführt wurde trotzdem jedes Kriterium, das sich ohne Umami und ohne
Ausrollen prüfen lässt — gegen denselben Code, aber mit eigenen Daten.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01, AK-05, AK-07 | ✅ | Server, fünf Sprachen: Footerbereich mit Überschrift auf Startseite, Liste, Detailseite, Impressum und `/open`; „Alle Sponsoren“ auf die Übersicht, „Sponsor werden →“ auf die Unternehmensseite; leer → nur „Sponsor werden →“, kein Bild. Browser: Startseite ohne seitlichen Überlauf bei 320, 390, 768 und 1280 px, fünf Sprachen |
| AK-02 | ✅ | Browser, 4 Breiten × 5 Sprachen: 12 Kacheln je Footer, alle 144 × 56 px. Bilder `QA7-AK-01-AK-02-footer-de-1280px.png`, `QA7-AK-02-AK-29-footer-pt-320px.png` |
| AK-03, AK-06, AK-25 | ✅ | Server: zwölf Logos in der Reihenfolge des laufenden Beginns, „dreizehn“ fehlt, „Pause & Retour“ (Wiederkehr 2026-09-01) an Stelle 10, jedes Logo auf `/xx/sponsoren/<slug>` ohne `target` |
| AK-04 | ✅ | Browser, fünf Sprachen, 375 px: alle 12 Logos per Tab in Footer-Reihenfolge, Fokusrahmen ≥ 2 px, nicht transparent (Bild `QA7-AK-04-footer-fokus-fr-375px.png`); Linkname im Barrierebaum ist der Sponsorname, auch „École Ëmil & Fils S.à r.l.“; Tippfläche ≥ 44 × 44 px unter 768 px; axe-core 4.13.0 (WCAG 2.x A/AA) auf `main` und `footer`, fünf Seiten × fünf Sprachen × 320 und 1280 px, 50 Läufe, 0 Verstöße |
| AK-08 | ✅ | Server: mit 13 + 2 Sponsoren und ohne Sponsor bis auf den Footer byte-gleich — Startseite, Restaurantliste in fünf Sortierungen und Filtern, zwei Detailseiten, `/open.json`, `/open/dataset.csv` und `.json` (11 Abrufe) |
| AK-09 | ✅ | Server, fünf Sprachen: Detailseite außerhalb des Footers ohne Sponsorname und -logo |
| AK-10 | ✅ | Browser, 390 × 844 px, fünf Sprachen: Startseite und Restaurantliste ohne Scrollen 0 Logodateien; nach dem Scrollen drei Dateien mit 308, 445 und 638 Bytes, die 12 Logos zusammen 5 564 Bytes. Auf der kurzen Seite „nackt“ ohne Scrollen ein Abruf (das Logo im Seitenkopf; vorab laden wäre seit der Neufassung erlaubt) |
| AK-11 bis AK-13, AK-15 | ✅ | Server, fünf Sprachen: Übersicht mit Paket, Gegenleistung, vier Ausschlüssen, Ausschlussregel, Verwendung, „Sponsor werden“; leer: Satz „… keng Sponsoren“ ohne leere Liste; ehemalige nach jüngstem Ende. Bild `QA7-AK-12-AK-15-uebersicht-pt-320px.png` |
| AK-14 | ✅ | Server, 40 Prüfungen in fünf Sprachen: kein Eurobetrag, keine Laufzeitart im Footer und im Sponsorbereich von Startseite, Übersicht (aktiver und ehemaliger Teil), drei Sponsorenseiten, Unternehmensseite und Faktenblatt |
| AK-16 bis AK-19 | ✅ | Server, fünf Sprachen: Name als `h1`, Logo; Website-Ziel exakt mit Abfrage, `rel` „sponsored noopener“; Zitat `lang=fr` auf einer `lb`-Seite, in `figure`/`blockquote`, gezeichnet mit dem Firmennamen, 300 Zeichen ganz. Anführungszeichen der Seitensprache (de „ “, fr « ») in `QA7-H-30-seite.ausgabe.txt`. Bild `QA7-AK-16-AK-52-alpha-de-320px.png` |
| AK-20 | ✅ | Server: „nackt“ ohne Zitatkasten und ohne Link, fünf Sprachen. Randfall mit unsichtbaren Zeichen siehe H-30 |
| AK-21, AK-54 | ✅ | Server: ehemalig ohne Website- und Profillinks, Beschreibung bleibt |
| AK-22, AK-23, AK-43 | ✅ | Server, fünf Sprachen: künftiger Slug und Tarnadressen 404 ohne Namen und Stacktrace; entfernter Slug 301 auf `/xx/sponsoren`, Ziel nennt ihn nicht |
| AK-24 | ✅ | Server, Uhr gestellt: Lux 31.03. 23:59 im Footer; UTC 21:59 (= Lux 23:59) im Footer; UTC 22:00 (= Lux 01.04. 00:00) unter „Bisher unterstützt von“; Lux 01.04. 00:30 ebenso |
| AK-26 | ⚠️ nicht prüfbar | braucht Ausrollen mit echter Vereinbarung; unverändert nach der Auslieferung nachholen |
| AK-27 | ✅ | `SponsorRulesTest`, `SponsorRegistryTest`, `Qa15SponsorTest` in der vollen Suite grün. Randfall Name aus unsichtbaren Zeichen siehe H-30 |
| AK-28 | ✅ | Server: drei Logos 200, `image/png` bzw. `image/webp`, kein Skript, keine SVG |
| AK-29 | ✅ | Browser, 4 Breiten × 5 Sprachen: jede Kachel `rgb(255, 255, 255)` im dunklen Footer |
| AK-30 bis AK-37 | ✅ | Server, fünf Sprachen: `/open` verweist auf die Übersicht; Logoreihe der Unternehmensseite = Footer-Auswahl (12, gleiche Folge); Faktenblatt „13 aktive Sponsoren“ mit Link; Paket und Gegenleistung, keins der alten Formate, „Ohne Geld“ unverändert, Ausschlussregel; genau zwei Radios (monatlich, jährlich), keins vorgewählt oder Pflicht. Bild `QA7-AK-31-AK-33-unternehmen-en-1280px.png` |
| AK-38, AK-39 | ✅ | `WaitlistLegacyTest::testAk38…`, `::testAk39…`, `OrganisationControllerTest` (422 bei untergeschobenem Format) grün in der vollen Suite |
| AK-40, AK-41 | ✅ | Server: canonical und Sprachverweise; Sitemap 80 Sponsoradressen = (Übersicht + 13 aktive + 2 ehemalige) × 5, ohne „morgen“ und den entfernten Slug |
| AK-42, AK-55 | ✅ | Browser, sechs Seiten × fünf Sprachen: 0 Aufrufe an fremde Hosts (je 45 Abrufe auf den Sponsorenseiten) |
| AK-44, AK-45 | ✅ | `SponsorRegistryTest::testAk14Ak44…`, `SponsorIntegrityTest::testAk45…` grün in der vollen Suite; Server: Zitat mit dem Firmennamen gezeichnet (AK-19) |
| AK-46 | ✅ | Browser, Zählskript scharf, de und fr: Klick auf „Website von …“ lädt das Ziel, 0 Zählaufrufe beim Klick |
| AK-47 | ⚠️ teilweise | Browser: genau ein Zählaufruf je Seitenaufruf, Rumpf `{"hostname":"endlech.lu","url":"…/de/sponsoren/alpha","title":"Alpha Assurances S.A. · Sponsoren · Endlech.lu",…}` ohne IP, User-Agent oder Adresse einer Person (`QA7-browser.ausgabe.txt`). Ob Umami die Seite als eigene Zeile führt, ist ohne Umami nicht prüfbar |
| AK-48 | ⚠️ nicht prüfbar | Plattformeinstellung in Umami |
| AK-49, AK-50, AK-52 | ✅ | Server, fünf Sprachen: Beschreibung in der Seitensprache, je Absatz ein `<p>`; „nackt“ ohne Abschnitt; Profillinks mit Plattformname, `aria-label`, Ziel, `rel`. Browser: Klick auf Instagram, Facebook und LinkedIn ohne Zählaufruf (AK-55) |
| AK-51 | ✅ | `SponsorRulesTest`, `Qa15NachpruefungTest`, `Qa15Nachpruefung3Test` grün; Probe: ein gewöhnliches Leerzeichen meldet „Kurzbeschreibung in `de` ist leer“ (`QA7-H-30-regeln.ausgabe.txt`). Randfall unsichtbare Zeichen siehe H-30 |
| AK-53 | ✅ | `SponsorRulesTest` grün; Probe mit 16 Schreibweisen: jede, deren Host nicht zur Plattform gehört, wird gemeldet (`QA7-url-probe.ausgabe.txt`) |

## Edge Cases (fünfter Fehlerauftrag)

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-04 | ✅ | Browser, 4 Breiten × 5 Sprachen: `object-fit: contain`, gezeichnetes Seitenverhältnis wie die Datei (2,57 / 1,00 / 8,00), kein Bild ragt aus der Kachel |
| EC-08 | ✅ | Server: am Vortag beendet und zugleich entfernt → nirgends genannt, auch nicht unter „Bisher“ |
| EC-09 | ✅ | Browser ohne JavaScript, fünf Sprachen: 12 Logos geladen, Klick auf das erste führt auf `/xx/sponsoren/alpha`. Bild `QA7-EC-09-sponsorenseite-ohne-js-lb-1280px.png` |
| EC-13 | ✅ | Server, fünf Sprachen: `<script>` und `<b>` der Beschreibung maskiert, kein `<br>` |
| EC-14 | ✅ | Server: „nur Profil“ mit genau drei Profilen, ohne Website-Link |
| übrige | wie in den Abschnitten davor | Code nicht berührt, ihre Prüfläufe in der vollen Suite grün |

## Regression (fünfter Fehlerauftrag)

Volle Suite zweimal (`php -d memory_limit=-1 bin/phpunit`):
- vor der neuen Datei **2470 Tests, 0 Fehlschläge**, 17 601 Zusicherungen, 32 übersprungen (`qa/15/QA7-volle-suite.ausgabe.txt`)
- mit `Qa15Nachpruefung7Test` **2481 Tests, 0 Fehlschläge**, 17 609 Zusicherungen, 42 übersprungen — die zehn neuen
  übersprungenen sind die Reproduktionen zu H-30 (`qa/15/QA7-volle-suite-2.ausgabe.txt`)

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 15 | Abnahme des Stands | ✅ | 454 Serverprüfungen, 182 Browserprüfungen und die Radius-Messung, siehe oben |
| 02 | Radius-Tabelle des Design-Systems geändert | ✅ | 160 Seitenaufrufe (Startseite, Übersicht, drei Sponsorenseiten, Unternehmensseite, `/presse`, `/open`), 3020 gerundete Elemente mit Text: keins schneidet seine Schrift; Linkzeile wie dokumentiert |

Die Abhängigkeiten B15, B16, B22, 05, 10 und 11 berührt der Auftrag nicht; ihre Prüfläufe sind in der vollen Suite grün.

**Code-Review.** Den Diff gegen HEAD in `src/`, `templates/`, `translations/` und `config/` hat zusätzlich der
`code-reviewer`-Agent gelesen (ohne Shell, also die Dateien, nicht den Diff selbst). Er fand nichts, worauf er wetten
würde. Seine beiden kleineren Punkte wurden geprüft:
- **Bestätigt, als Hinweis → H-30:** „Eine Beschreibung nur aus geschütztem Leerzeichen besteht die Längenprüfung, die
  Seite blendet den Abschnitt still aus.“ Nachgestellt mit fünf unsichtbaren Zeichen; dazu Zitat und Name mit demselben
  Muster (`QA7-H-30-regeln.ausgabe.txt`, `QA7-H-30-seite.ausgabe.txt`). Die Prüfung mit `trim()` steht so auf `main`;
  für die Beschreibung ist sie seit H-13 und H-16 als Hinweis geführt.
- **Verworfen:** „Das englische `profile_label` lautet „%name% on %platform%“, die anderen vier stellen die Plattform
  voran.“ Nicht im Diff; der sichtbare Plattformname steht im zugänglichen Namen (WCAG 2.5.3), und die erste Nachprüfung
  hat die englische Wortstellung zu AK-52 schon festgehalten.

**Abschlussbericht gegengeprüft:**
- **Stimmt:**
  - nur `docs/design-system.md` und `CLAUDE.md` geändert, kein Code (Änderungszeiten, Diff wie in der vierten Nachprüfung)
  - 2470 Tests, 17 601 Zusicherungen, 32 übersprungen
  - die `rounded-full`-Zeile ist eingegrenzt, nicht nur ergänzt; die Tabelle zeigt keine verschluckten spitzen Klammern
  - „Kein Prüflauf für die Dokumentation“: vertretbar, die Regel am Code halten zwei Prüfläufe fest
- **Stimmt, aber mit Folge:** Die Eingrenzung „einzeilig“ ist strenger als der Bestand (H-31).
- **Fehlt:** nichts.

## Sicherheitsprüfung (fünfter Fehlerauftrag)

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Fremde Kennungen (IDOR) | bestanden | keine kontogebundenen Daten; Tarnadressen je Sprache 404 ohne Sponsornamen |
| Zugriffsregeln | bestanden | künftiger Sponsor 404, entfernter 301 ohne Nennung, fünf Sprachen |
| Rate Limits | nicht berührt | der Auftrag legt keinen Weg an, der Mail auslöst, ein Geheimnis prüft oder den Bestand lädt |
| Personendaten in Protokollen | bestanden | `var/log/test.log` nach beiden Suiteläufen: kein Sponsorname, kein Beschreibungstext (0 Treffer); der Testkernel schrieb kein Anwendungsprotokoll; das Zugriffsprotokoll des eigenen Servers (50 446 Zeilen) ohne 5xx |
| Personendaten an externe Dienste | bestanden | 0 fremde Aufrufe; Zählrumpf ohne IP, User-Agent oder Adresse einer Person; an Umami ging nichts (in der Testumgebung kein Ziel) |
| Geheimnisse und Betrag im Diff | bestanden | Diff des fünften Baus: zwei Dokumentationsdateien, kein Preis, kein Schlüssel; `.env.local` nicht gelesen |
| Eingaben als Auszeichnung | bestanden | `<script>` und `<b>` in der Beschreibung maskiert, kein `<br>`, fünf Sprachen; kein `\|raw` |
| Profiladressen | bestanden | 16 Schreibweisen: fremder Host, Punkt am Ende, Backslash, Prozent-Kodierung, Punycode, Zeilenumbruch → gemeldet; durch kommen nur Adressen, deren Host die Plattform ist (Großschreibung, Port, Fragment, Zugangsdaten, `../` im Pfad) |

## Fehler (fünfter Fehlerauftrag)

Keine neuen Fehler.

## Hinweise (fünfter Fehlerauftrag, kein Befund)

- **H-30 · Unsichtbare Zeichen bestehen die Leerprüfung, auch bei Zitat und Name.** `SponsorRules` prüft Name
  (`SponsorRules.php:76`), Zitat (`:96`) und Kurzbeschreibung (`:251`) mit `trim()`, das nur ASCII-Leerraum entfernt.
  Text nur aus U+00A0, U+202F, U+200B oder U+3000 meldet keine Regel; ein gewöhnliches Leerzeichen schon
  (`QA7-H-30-regeln.ausgabe.txt`). Auf der Seite (`QA7-H-30-seite.ausgabe.txt`, Bild `QA7-H-30-unsichtbar-de-375px.png`):
  - Die Beschreibung fehlt in dieser einen Sprache still, in den anderen vier steht „Über …“. Das hält H-16 fest.
  - Das Zitat steht unter „In eigenen Worten“ als leerer Kasten „ “. AK-20 sagt „kein leerer Zitatkasten“, die Regel
    selbst meldet „Zitat ist leer — dann ganz weglassen (AK-20)“.
  - Ein Name nur aus U+00A0 kommt ebenso durch.

  Gleiche Einordnung wie H-13 und H-16: Es braucht eine solche Eingabe des Betreibers in `SponsorRegistry`. Vorschlag
  für einen späteren Auftrag: eine gemeinsame Leerprüfung mit derselben Zeichenklasse wie `descriptionParagraphs()`
  (`/^[\s\p{Z}\p{Cf}]*$/u`) für Name, Zitat und jede Beschreibung. `Qa15Nachpruefung7Test` enthält die Reproduktion (zehn
  Fälle, übersprungen; mit `QA15_REPRO=1` zehnmal rot, `QA7-H-30-reproduktion.ausgabe.txt`).
- **H-31 · Die neue Tabellenzeile sagt „einzeilig“, der Bestand bricht um.** Zehn Elemente mit `rounded-full` und festem
  Text liegen bei 320 oder 375 px auf zwei Zeilen, 13 Messungen (`QA7-radius.ausgabe.txt`):
  - der Knopf „Enquire about working together“ der englischen Unternehmensseite: 288 × 72 px, Radius 36
  - die Download-Knöpfe auf `/fr/open` und `/pt/open`: 72 bis 74 px
  - der Presse-Paket-Knopf mit Dateigröße in zweiter Zeile: in jeder Sprache, 48 px
  - das Etikett „Para imprensa e meios de comunicação“ auf `/pt/presse`

  Keins schneidet die Schrift (0 Kollisionen). Der Text darf also umbrechen, die Grenze liegt laut Messung bei fünf
  Zeilen. Wer die Tabelle wörtlich nimmt, baut diese Knöpfe ohne Not um oder hält sie für Verstöße. Ein Wortlaut wie
  „mit festem Text“ (ohne „einzeilig“) beschriebe den Bestand.
- **H-16 bis H-18, H-20 bis H-26 und H-28** bleiben unverändert offen; sie waren nicht im Auftrag. H-27 und H-29 sind
  erledigt (siehe vierte Nachprüfung).

## Neue Tests (fünfter Fehlerauftrag)

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Unit/Sponsor/Qa15Nachpruefung7Test.php` | 11 | Kontrolle: ein gewöhnliches Leerzeichen in einer Sprache meldet die Regel mit Sponsor und Sprache, die Seite zeigt dort keinen Absatz (läuft immer, grün). H-30: fünf unsichtbare Schreibweisen je für Beschreibung und Zitat, Vorbedingung „die Seite zeigt nichts“ vor dem Überspringen geprüft (übersprungen; scharf mit `QA15_REPRO=1`, dann 10 Fehlschläge) |

## Nächster Schritt (fünfter Fehlerauftrag)

1. **`/sdd-deploy 15`.** Status `approved`. Vor dem Ausrollen den Arbeitsstand committen und auf `main` bringen (er
   liegt uncommittet auf `fix/15-sponsoren-befunde`).
2. Optional **`/sdd-klaeren 15`** zu H-30 und H-31. Keiner der beiden hält die Auslieferung auf.
3. Unverändert: AK-26 und AK-48 nach der Auslieferung nachholen.

---

# Nachprüfung · sechster Fehlerauftrag vom 2026-12-11 (BF-237, H-31)

Stand: 2026-12-11 · Geprüft gegen `spec.md` und den Abschlussbericht „sechster Fehlerauftrag (BF-237, H-31)“ in
`tasks.md` · in eigener Session, ohne Bauverlauf · Stand des Baus: uncommittet auf `fix/15-sponsoren-befunde`, HEAD
`d2897a6` (= `main`). Die Abschnitte oben bleiben stehen. Geändert hat der sechste Bau `src/Sponsor/Sponsor.php` (neue
Methode `isBlank()`, `descriptionParagraphs()` nutzt sie), `src/Sponsor/SponsorRules.php` (drei Leerprüfungen),
`docs/design-system.md` (eine Tabellenzelle) und zwei Testdateien (`SponsorRulesTest`, `Qa15Nachpruefung7Test`). Andere
Dateien unter `src/`, `templates/`, `translations/` und `config/` hat er nicht berührt.

**Wie geprüft wurde.** Eigener Aufbau außerhalb des Repositorys unter `/tmp/qa15f/`. Am Repository wurde nichts
verändert außer zwei neuen Testdateien, den Nachweisen unter `qa/15/QA8-*`, diesem Bericht, `features/befunde.md` und
`features/index.md`.
- **Server:** `php -S 127.0.0.1:8201` mit Router (`QA8-router.php.txt`, aus einer Kopie der Vorlage des Auftrags; das
  Original blieb unverändert) und einem von `App\Kernel` abgeleiteten Testkernel (`QA8-QaKernel.php.txt`, Cache unter
  `/tmp/qa15f`). Uhr 2027-06-15, Sponsoren aus `InMemorySponsorSource`, erfundene Namen. Datensätze wie in der fünften
  Nachprüfung (13 aktive, 2 ehemalige, ein künftiger, ein beendeter und zugleich entfernter Slug; leer; nur ehemalig;
  Ende am 31. März), dazu neu: „rest“ (je ein Sponsor mit Name, Zitat und Beschreibung aus einem Zeichen ohne sichtbare
  Glyphe außerhalb der Klasse aus BF-237), „null“ (Zitat „0“), „steuer“ (Steuerzeichen und ungültiges UTF-8).
- **Serverprüfungen ohne JavaScript:** 454 Prüfungen in fünf Sprachen über 44 Kriterien und drei Randfälle
  (`QA8-server-pruefung.*`).
- **Browser:** Chromium 1255 über Playwright (`QA8-browser.*`, `QA8-radius.*`, `QA8-BF-238-seite.*`,
  `QA8-BF-238-BF-239-browser.*`): dieselbe Batterie wie zuvor, dazu Tinte (gezeichnete Pixel) von `h1` und Zitat über
  Canvas und die Linknamen im Barrierebaum (CDP `Accessibility.getFullAXTree`). axe-core auf `main` und `footer`
  (50 Läufe). Das Zählskript lief scharf unter dem Namen `endlech.lu` gegen den eigenen Server; nichts hat die Maschine
  verlassen.
- **Gegenproben am Code:** eigener Worktree `/tmp/qa15f/wt` (HEAD `d2897a6` + Arbeitsstand, `src/` und `tests/` per
  `diff -rq` identisch) mit eigenem `vendor/composer`, damit `App\` aus dem Worktree lädt (per Reflection belegt).
  Fünf Varianten von `Sponsor::isBlank()` bzw. `SponsorRules` gegen die Sponsor-Unit-Tests (160) und `SponsorShowTest`
  (22) (`QA8-BF-237-gegenproben.ausgabe.txt`). Prüfregeln direkt gegen eine Zeichenmatrix (`QA8-BF-238-zeichen.*`,
  `QA8-BF-239-utf8.*`), `SponsorRegistryTest` gegen eine vorübergehend ersetzte Registry im Worktree
  (`QA8-AK-27-registry-probe.ausgabe.txt`).
- **Nachher:** eigener Server auf 8201 gestoppt, Worktree entfernt. Testdatenbank nur gelesen; Registry, Vorlagen und
  Produktionscode im Repository unverändert.

## Fazit (sechster Fehlerauftrag)

**Production-ready: ja.** BF-237 ist im freigegebenen Umfang behoben, H-31 erledigt. Zwei neue Befunde, beide
*niedrig* und beide nur über einen Eintrag des Betreibers in `SponsorRegistry` erreichbar:

- **BF-238 (BUG-17):** Seite und Prüflauf sind sich über „leer“ weiterhin nicht einig. Zeichen ohne sichtbare Glyphe
  außerhalb der Klasse `\s`/`\p{Z}`/`\p{Cf}` (Grapheme-Joiner, Variantenwähler, Hangul-Füller, leeres Braille-Muster,
  Steuerzeichen) bestehen alle drei Regeln. Die Seite zeigt dann eine unsichtbare Überschrift, einen leeren Zitatkasten
  und einen leeren Absatz; ein Zitat „0“ verschwindet still, weil die Vorlage es für falsch hält.
- **BF-239 (BUG-18):** Name und Zitat werden nicht auf gültiges UTF-8 geprüft, die Beschreibung schon. Ein
  Latin-1-Name steht mit Ersatzzeichen „�“ in Überschrift, Zitat und Knopf.

Die bekannten Vorbehalte bleiben: AK-26 und AK-48 sind nicht prüfbar, AK-47 nur bis zum Zählaufruf.

| | Anzahl |
|---|---|
| Befunde des Auftrags | 1 (BF-237) und H-31 |
| davon nachweislich behoben | 1; H-31 erledigt |
| Akzeptanzkriterien | 55 von 55: 52 erneut ausgeführt (45 an Server oder Browser, 7 über benannte Prüfläufe der vollen Suite) |
| davon bestanden | 52 (AK-20, AK-27 und AK-51 mit Randfall BF-238) |
| davon durchgefallen | 0 |
| **nicht prüfbar** | 3 (AK-26; AK-47 Umami-Teil, der Zählaufruf ist belegt; AK-48) |
| Edge Cases | 14 von 14; EC-04, EC-05, EC-08, EC-09, EC-13 und EC-14 erneut ausgeführt, die übrigen über die volle Suite |
| Neue Befunde | 2 (BF-238, BF-239, beide niedrig) |
| Tests neu geschrieben | 52 in zwei Dateien (40 Reproduktionen, übersprungen) |
| Tests grün | 12 von 12 ausgeführten; scharf geschaltet (`QA15_REPRO=1`) 40 von 40 Reproduktionen rot |
| Volle Suite | **2539 Tests, 0 Fehlschläge**, 17 689 Zusicherungen, 72 übersprungen (ohne die neuen Dateien: 2487, 17 625 und 32, wie im Abschlussbericht) |
| Regression: berührte Features | keins mit Code durch den sechsten Bau; der Arbeitsstand insgesamt berührt B05, B15, 11 und 02, Hauptwege bestanden |

## Befunde des Auftrags im Einzelnen (sechster Fehlerauftrag)

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-237 (niedrig) | ✅ behoben im freigegebenen Umfang | **Regel:** `Sponsor::isBlank()` = `/^[\s\p{Z}\p{Cf}]*$/u` (`src/Sponsor/Sponsor.php:63–66`); `descriptionParagraphs()` filtert damit (`:78`); `SponsorRules` meldet damit Name (`:78`), Zitat (`:98`) und jede Beschreibung (`:253`). **Zeichenmatrix** (`QA8-BF-238-zeichen.ausgabe.txt`): U+0020, U+00A0, U+202F, U+200B, U+3000, U+00AD, U+2060, U+FEFF, U+180E, U+E0020 werden für Name, Zitat und Beschreibung gemeldet, die Seite bildet 0 Absätze. **Prüflauf vor dem Eintrag (AK-27):** Registry mit Zitat U+00A0 → `SponsorRegistryTest` rot mit „Sponsor `probe-a`: Zitat ist leer — dann ganz weglassen (AK-20).“ (`QA8-AK-27-registry-probe.ausgabe.txt`, Probe A). **Gegenproben** über 182 Tests (160 Unit + 22 `SponsorShowTest`): `trim()` wie vorher 15 + 1 = 16 rot; ohne `\p{Cf}` 4 rot; `SponsorRules` wieder mit `trim()` 15 rot; ohne Anker 35 + 8 = 43 rot; ohne `\p{Z}` grün. Das deckt sich Zahl für Zahl mit dem Abschlussbericht. **Grenze:** Zeichen ohne Glyphe außerhalb der Klasse kommen weiter durch, siehe BF-238 |
| H-31 | ✅ erledigt | `docs/design-system.md:252` „`rounded-full` \| Aktion, CTA, Abzeichen, Chip — mit festem Text“. Gegen den Browser (`QA8-radius.ausgabe.txt`): 780 Elemente `rounded-full` mit Text, 13 davon mehrzeilig (Presse-Paket-Knopf, Download-Knöpfe auf `/open`, „Enquire about working together“, ein Etikett auf `/pt/presse`), 0 Kollisionen; die Zeile beschreibt den Bestand |

## Akzeptanzkriterien (sechster Fehlerauftrag)

Der Auftrag berührt nur die Leerprüfung. Erneut ausgeführt wurde trotzdem jedes Kriterium, das sich ohne Umami und ohne
Ausrollen prüfen lässt.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01, AK-05, AK-07 | ✅ | Server, fünf Sprachen: Footerbereich mit Überschrift auf Startseite, Liste, Detailseite, Impressum und `/open`; „Alle Sponsoren“, „Sponsor werden →“; leer → nur „Sponsor werden →“. Browser: kein seitlicher Überlauf bei 320, 390, 768 und 1280 px |
| AK-02 | ✅ | Browser, 4 Breiten × 5 Sprachen: 12 Kacheln je Footer, 144 × 56 px. Bilder `QA8-AK-01-AK-02-footer-de-1280px.png`, `QA8-AK-02-AK-29-footer-pt-320px.png` |
| AK-03, AK-06, AK-25 | ✅ | Server: zwölf Logos nach laufendem Beginn, der dreizehnte fehlt, Wiederkehr an Stelle 10, jedes Logo auf `/xx/sponsoren/<slug>` ohne `target` |
| AK-04 | ✅ | Browser, fünf Sprachen, 375 px: 12 Logos per Tab in Footer-Reihenfolge, Fokusrahmen ≥ 2 px (Bild `QA8-AK-04-footer-fokus-fr-375px.png`); Linkname = Sponsorname, auch „École Ëmil & Fils S.à r.l.“; Tippfläche ≥ 44 × 44 px; axe-core 50 Läufe, 0 Verstöße. Randfall: ein Name aus U+3164 ergibt den Linknamen „ㅤㅤㅤ“ (BF-238) |
| AK-08 | ✅ | Server: mit 13 + 2 Sponsoren und ohne Sponsor bis auf den Footer byte-gleich, 11 Abrufe (Startseite, Liste in fünf Varianten, zwei Detailseiten, `/open.json`, Datensatz CSV und JSON) |
| AK-09 | ✅ | Server, fünf Sprachen: Detailseite außerhalb des Footers ohne Sponsorname und -logo |
| AK-10 | ✅ | Browser, 390 × 844 px, fünf Sprachen: Startseite und Liste ohne Scrollen 0 Logodateien; danach 3 Dateien (308/445/638 B), 12 Logos zusammen 5 564 B |
| AK-11 bis AK-13, AK-15 | ✅ | Server, fünf Sprachen: Paket, Gegenleistung, vier Ausschlüsse, Ausschlussregel, Verwendung, „Sponsor werden“; leer: Satz ohne leere Liste; ehemalige nach jüngstem Ende. Bild `QA8-AK-12-AK-15-uebersicht-pt-320px.png` |
| AK-14 | ✅ | Server, 40 Prüfungen: kein Eurobetrag, keine Laufzeitart in Footer, Übersicht, drei Sponsorenseiten, Unternehmensseite, Faktenblatt |
| AK-16 bis AK-19 | ✅ | Server, fünf Sprachen: Name als `h1`, Logo, Zeiträume; Website-Ziel exakt, `rel` „sponsored noopener“; Zitat `lang=fr` auf einer `lb`-Seite, in `figure`/`blockquote`, gezeichnet mit dem Firmennamen, 300 Zeichen ganz. Bild `QA8-AK-16-AK-52-alpha-de-320px.png`. Randfall Zitat „0“ fehlt auf der Seite, siehe BF-238 |
| AK-20 | ✅ | Server: „nackt“ ohne Zitatkasten und ohne Link, fünf Sprachen; ein Zitat aus U+00A0 kommt nicht mehr durch den Prüflauf (BF-237). Randfall Zitat aus U+034F, U+FE0F, U+3164, U+2800 … steht als leerer Kasten, siehe BF-238 |
| AK-21, AK-54 | ✅ | Server: ehemalig ohne Website- und Profillinks, Beschreibung bleibt |
| AK-22, AK-23, AK-43 | ✅ | Server, fünf Sprachen: künftiger Slug und Tarnadressen 404 ohne Namen und Stacktrace; entfernter Slug 301 auf `/xx/sponsoren`, Ziel nennt ihn nicht |
| AK-24 | ✅ | Server, Uhr gestellt: Lux 31.03. 23:59 im Footer; UTC 21:59 im Footer; UTC 22:00 (= Lux 01.04.) unter „Bisher unterstützt von“ |
| AK-26 | ⚠️ nicht prüfbar | braucht Ausrollen mit echter Vereinbarung |
| AK-27 | ✅ | `SponsorRulesTest` (darunter die fünf neuen Namensfälle zu BF-237), `SponsorRegistryTest`, `Qa15SponsorTest` grün; Registry-Probe A rot wie verlangt. Randfall: Name aus U+3164 besteht (Probe B grün), siehe BF-238; Name als ungültiges UTF-8 besteht, siehe BF-239 |
| AK-28 | ✅ | Server: drei Logos 200, `image/png` bzw. `image/webp`, kein Skript, keine SVG |
| AK-29 | ✅ | Browser, 4 Breiten × 5 Sprachen: jede Kachel `rgb(255, 255, 255)` |
| AK-30 bis AK-37 | ✅ | Server, fünf Sprachen: Verweis von `/open`; Logoreihe der Unternehmensseite = Footer-Auswahl; Faktenblatt „13 aktive Sponsoren“; Paket, Ausschlussregel, „Ohne Geld“ unverändert; genau zwei Radios ohne Vorwahl. Bild `QA8-AK-31-AK-33-unternehmen-en-1280px.png` |
| AK-38, AK-39 | ✅ | `WaitlistLegacyTest`, `OrganisationControllerTest` (422 bei untergeschobenem Format) grün in der vollen Suite |
| AK-40, AK-41 | ✅ | Server: canonical und Sprachverweise; Sitemap 80 Sponsoradressen = (1 + 13 + 2) × 5, ohne „morgen“ und den entfernten Slug |
| AK-42, AK-55 | ✅ | Browser, sechs Seiten × fünf Sprachen: 0 Aufrufe an fremde Hosts (45 bzw. 48 Abrufe je Seite) |
| AK-44, AK-45 | ✅ | `SponsorRegistryTest::testAk14Ak44…`, `SponsorIntegrityTest::testAk45…` grün in der vollen Suite |
| AK-46 | ✅ | Browser, Zählskript scharf, de und fr: Klick auf „Website von …“ lädt das Ziel, 0 Zählaufrufe beim Klick |
| AK-47 | ⚠️ nicht prüfbar (Umami-Teil) | Browser: genau ein Zählaufruf je Seitenaufruf mit Pfad `/de/sponsoren/alpha`, hostname `endlech.lu`, ohne IP, User-Agent oder Adresse im Rumpf (`QA8-browser.ausgabe.txt`). Ob Umami die Seite als eigene Zeile führt, braucht Umami |
| AK-48 | ⚠️ nicht prüfbar | Plattformeinstellung in Umami |
| AK-49, AK-50, AK-52 | ✅ | Server, fünf Sprachen: Beschreibung in der Seitensprache, je Absatz ein `<p>`; ohne Beschreibung kein Abschnitt; Profillinks mit Plattformname, `aria-label`, Ziel, `rel`. Browser: Klick auf Instagram, Facebook und LinkedIn ohne Zählaufruf |
| AK-51 | ✅ | `SponsorRulesTest`, `Qa15NachpruefungTest`, `Qa15Nachpruefung3Test`, `Qa15Nachpruefung4Test` grün; die zehn Reproduktionen aus `Qa15Nachpruefung7Test` laufen jetzt mit und sind grün; Zeichenmatrix: jede Beschreibung aus der Klasse aus BF-237 gemeldet. Randfall U+2800, U+3164 … besteht, siehe BF-238 |
| AK-53 | ✅ | `SponsorRulesTest` grün; 16 Schreibweisen: jede, deren Host nicht zur Plattform gehört, gemeldet (`QA8-url-probe.ausgabe.txt`) |

## Edge Cases (sechster Fehlerauftrag)

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-04 | ✅ | Browser, 4 Breiten × 5 Sprachen: `object-fit: contain`, Seitenverhältnis wie die Datei, kein Bild ragt aus der Kachel |
| EC-05 | ✅ | Server, fünf Sprachen: „École Ëmil &amp; Fils S.à r.l.“ in `h1` und Unterschrift korrekt maskiert, Slugs nur `[a-z0-9-]` (`QA8-EC-05.ausgabe.txt`). Name in Latin-1 statt UTF-8 → BF-239 |
| EC-08 | ✅ | Server: beendet und zugleich entfernt → nirgends genannt |
| EC-09 | ✅ | Browser ohne JavaScript, fünf Sprachen: 12 Logos, Klick führt auf `/xx/sponsoren/alpha`. Bild `QA8-EC-09-sponsorenseite-ohne-js-lb-1280px.png` |
| EC-13 | ✅ | Server, fünf Sprachen: `<script>` und `<b>` maskiert, drei `<p>`, kein `<br>`; `SponsorShowTest::testEc13…` grün (rot mit `trim()`-Variante, Gegenprobe G1) |
| EC-14 | ✅ | Server: „nur Profil“ mit drei Profilen, ohne Website-Link |
| übrige | ✅ | Code nicht berührt, ihre Prüfläufe in der vollen Suite grün |

## Regression (sechster Fehlerauftrag)

Volle Suite zweimal (`php -d memory_limit=-1 bin/phpunit`):
- vor den neuen Dateien **2487 Tests, 0 Fehlschläge**, 17 625 Zusicherungen, 32 übersprungen (`qa/15/QA8-volle-suite.ausgabe.txt`)
- mit `Qa15Nachpruefung8Test` und `Qa15Nachpruefung8SeitenTest` **2539 Tests, 0 Fehlschläge**, 17 689 Zusicherungen,
  72 übersprungen — die 40 neuen übersprungenen sind die Reproduktionen zu BF-238 und BF-239
  (`qa/15/QA8-volle-suite-2.ausgabe.txt`)

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 15 | Abnahme des Stands | ✅ | 454 Serverprüfungen, 182 Browserprüfungen, Radius-Messung (siehe oben) |
| 02 | Design-System: Radius-Tabelle (H-31) | ✅ | 160 Seitenaufrufe, 3020 gerundete Elemente mit Text, keins schneidet seine Schrift |
| B05 | Arbeitsstand: `Restaurant::$cuisines` mit `OrderBy` (BF-229, früherer Auftrag) | ✅ | `Bf229KuechenReihenfolgeTest`, `RestaurantControllerTest` (`QA8-regression-testdox.ausgabe.txt`) |
| B15 | Arbeitsstand: interne Meldung der Unternehmensanfrage (BF-195) | ✅ | `OrganisationControllerTest` mit Absenden, Bestätigung, Turbo-Stream |
| 11 | Arbeitsstand: `services.yaml` umsortiert (BF-194), `UmamiForwarderTest` | ✅ | `UmamiForwarderTest`, `CollectControllerTest`, `TrackerTagTest` und die Ereignis-Prüfläufe |

Testdox dieser Bereiche einschließlich Seo und Presse: 163 Tests, 1712 Zusicherungen, grün. Die übrigen Abhängigkeiten
(B16, B22, 05, 10) berührt der Arbeitsstand nicht; ihre Prüfläufe sind in der vollen Suite grün.

**Code-Review.** Den Diff des sechsten Baus und die betroffenen Vorlagen hat zusätzlich der `code-reviewer`-Agent
gelesen. Seine Funde wurden einzeln nachgestellt:
- **Bestätigt → BF-238 (b):** „`{% if sponsor.quote %}` blendet ein Zitat „0“ aus, die Regeln melden nichts.“ Am
  Server: HTTP 200, 0 `blockquote`, keine Überschrift „In eigenen Worten“; `SponsorRules::violations()` leer
  (`QA8-BF-238-zitat-null.ausgabe.txt`). Reproduktion `Qa15Nachpruefung8SeitenTest::testBf238ZitatNullStehtAufDerSeite`.
- **Bestätigt → BF-238 (a):** „Die Klasse kennt Grapheme-Joiner, Variantenwähler und Steuerzeichen nicht, obwohl
  `INVISIBLE_PATTERN` in derselben Datei U+034F und U+FE00–FE0F als unsichtbar führt.“ Zeichenmatrix, Browser und
  Registry-Probe B.
- **Bestätigt → BF-239:** „Name und Zitat ohne `mb_check_encoding`.“ Am Server und im Browser.
- **Verworfen:** „`testBf237UnsichtbareZeichenImTextBleibenErlaubt` bliebe bei zu großzügiger Regex grün.“ Gegenprobe G4
  (ohne Anker) macht ihn rot (`QA8-BF-237-gegenproben.ausgabe.txt`).
- **Bestätigt, belanglos:** Der Helfer `offen()` in `Qa15Nachpruefung7Test` ist nach dem Scharfschalten ungenutzt.

**Abschlussbericht gegengeprüft:**
- **Stimmt:**
  - geänderte Dateien wie genannt; kein Code außerhalb von Feature 15
  - 2487 Tests, 17 625 Zusicherungen, 32 übersprungen
  - Gegenproben 43 / 4 / 16 / grün über 182 Tests, Zahl für Zahl nachgestellt
  - „`\p{Z}` ist neben `\s` überflüssig“: unter `/u` grün ohne `\p{Z}` (G5)
  - Längenprüfungen zählen weiter nach `trim()`
- **Stimmt, aber mit Folge:**
  - „Die Regel liegt am Wertobjekt … So können Seite und Prüflauf nicht auseinanderlaufen.“ Für Absätze und Prüflauf
    gilt das. Die Vorlage entscheidet beim Zitat aber über Twigs Wahrheitswert, nicht über `isBlank()`. Daher fehlt
    „0“ auf der Seite, obwohl der Prüflauf es als Text gelten lässt (BF-238 b).
  - „Grapheme-Joiner und Variantenwähler gelten nicht als leer … die QA hat ihn nicht genannt.“ Die Entscheidung ist
    benannt. Dieselbe Datei führt beide Zeichen in `INVISIBLE_PATTERN` als unsichtbar. Dazu kommen Hangul-Füller,
    leeres Braille-Muster und Steuerzeichen, die weder die Klasse noch das Muster kennt (BF-238 a).
- **Fehlt:** Name und Zitat werden nicht auf UTF-8 geprüft (BF-239). Das bestand schon vor dem Auftrag und war nicht
  Teil davon.

## Sicherheitsprüfung (sechster Fehlerauftrag)

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Fremde Kennungen (IDOR) | bestanden | keine kontogebundenen Daten; Tarnadressen je Sprache 404 ohne Sponsornamen (35 Prüfungen) |
| Zugriffsregeln | bestanden | künftiger Sponsor 404, entfernter 301 ohne Nennung, fünf Sprachen |
| Rate Limits | nicht berührt | der Auftrag legt keinen Weg an, der Mail auslöst, ein Geheimnis prüft oder den Bestand lädt |
| Personendaten in Protokollen | bestanden | Kernel-Protokoll des eigenen Servers leer bis zur Positivkontrolle (`?page=abc` → 400 erzeugte den erwarteten Eintrag); `var/log/test.log` nach beiden Suiteläufen ohne Sponsorname oder Beschreibungstext (0 Treffer) |
| Personendaten an externe Dienste | bestanden | 0 fremde Aufrufe; Zählrumpf ohne IP, User-Agent oder Adresse; an Umami ging nichts |
| Geheimnisse und Betrag im Diff | bestanden | Diff des sechsten Baus ohne Preis und Schlüssel (einzige Fundstelle „500 euros“ im Docblock-Beispiel eines Tests der Betragsregel); `.env*` nicht gelesen |
| Eingaben als Auszeichnung | bestanden | `<script>` und `<b>` maskiert, kein `\|raw`; ungültiges UTF-8 wird von Twig zu U+FFFD, kein Fehler (BF-239 betrifft die Darstellung, nicht die Sicherheit) |
| Profiladressen | bestanden | 16 Schreibweisen wie in der fünften Nachprüfung: 11 gemeldet, durch kommen nur Adressen, deren Host die Plattform ist |

## Fehler (sechster Fehlerauftrag)

### BUG-17 · Seite und Prüflauf sind sich über „leer“ weiterhin nicht einig — niedrig (BF-238)

**Fundstelle:** `src/Sponsor/Sponsor.php:63–66` (`isBlank()`), `src/Sponsor/SponsorRules.php:45` (`INVISIBLE_PATTERN`),
`:78` (Name), `:98` (Zitat), `:253` (Beschreibung), `templates/sponsor/show.html.twig:71` (`{% if sponsor.quote %}`).

**(a) Zeichen ohne sichtbare Glyphe außerhalb der Klasse.** `isBlank()` kennt `\s`, `\p{Z}` und `\p{Cf}`. Elf weitere
Zeichen ergeben auf der Seite nichts Sichtbares und bestehen alle drei Regeln (`QA8-BF-238-zeichen.ausgabe.txt`):
- U+034F Grapheme-Joiner und U+FE0F Variantenwähler 16: beide in `INVISIBLE_PATTERN` derselben Datei als unsichtbar
  geführt
- U+E0100 Variantenwähler 17
- U+3164, U+FFA0, U+115F, U+1160 Hangul-Füller
- U+17B4 Khmer-Vokal, U+180B mongolischer Variantenwähler
- U+2800 leeres Braille-Muster
- Steuerzeichen (NUL, BEL, ESC, DEL, C1)

Im Browser bei 375 px (`QA8-BF-238-seite.ausgabe.txt`):
- Name aus U+3164 ×3: `h1` mit 0 px Tinte (Bild `QA8-BF-238-hangul-de-375px.png`); der Footer-Link und die Karte der
  Übersicht haben im Barrierebaum den Namen „ㅤㅤㅤ“ (`QA8-BF-238-uebersicht-de-375px.png`).
- Zitat aus einem dieser Zeichen: Kasten 343 × 109 px unter „In eigenen Worten“, Tinte des Zitats 0 px (Kontrolle
  „Wir sind dabei.“: 884 px). Bild `QA8-BF-238-cgj-de-375px.png`.
- Beschreibung: Abschnitt „Über …“ mit einem leeren Absatz.
- Name aus BEL: `h1` 38 px hoch ohne Tinte; aus NUL: `h1` mit 0 px Höhe (`QA8-BF-238-BF-239-browser.ausgabe.txt`, Bild
  `QA8-BF-238-steuerzeichen-de-375px.png`).
- Prüflauf vor dem Eintrag: Registry mit Name U+3164 ×2, Zitat U+034F, Beschreibung `de` U+2800 → `SponsorRegistryTest`
  **grün** (`QA8-AK-27-registry-probe.ausgabe.txt`, Probe B).

**(b) Zitat „0“.** Die Regeln melden nichts, `isBlank("0")` ist falsch. Die Vorlage prüft mit Twigs Wahrheitswert, und
„0“ ist dort falsch: Die Seite zeigt weder Zitat noch Überschrift (`QA8-BF-238-zitat-null.ausgabe.txt`). Der Docblock
von `isBlank()` verspricht „Was die Seite als leer behandelt, meldet der Prüflauf als leer“; beim Zitat entscheidet die
Seite nach einer anderen Regel.

**Reproduktion:** `QA15_REPRO=1 php -d memory_limit=-1 bin/phpunit tests/Unit/Sponsor/Qa15Nachpruefung8Test.php
tests/Functional/Sponsor/Qa15Nachpruefung8SeitenTest.php` → 33 Fehlschläge zu (a), 5 zu (b)
(`QA8-reproduktion-scharf.ausgabe.txt`).

**Einordnung:** niedrig. Wie BF-237 nur über einen Eintrag des Betreibers erreichbar; VB-01 verlangt einen
freigegebenen Wortlaut. Keine Gefahr für Daten, aber eine Zusage im Code (Docblock), die er nicht hält.

**Vorschlag:**
1. `isBlank()` auf alle Zeichen ohne Glyphe erweitern, mindestens `[\s\p{Z}\p{Cf}\p{Cc}\p{DI}\x{2800}]`
   (`\p{DI}` = Default_Ignorable_Code_Point deckt Grapheme-Joiner, Variantenwähler und Hangul-Füller ab). Lokal
   PCRE2 10.49; `\p{DI}` gibt es ab PCRE2 10.40 — die Version im Produktions-Image vorher prüfen. Sonst die Bereiche
   ausschreiben.
2. Dieselbe Menge für `INVISIBLE_PATTERN` verwenden, damit eine Datei nicht zwei Antworten auf „unsichtbar“ gibt.
3. In der Vorlage ein Prädikat am Wertobjekt (`Sponsor::hasQuote()` = `null !== quote && !isBlank(quote)`) statt
   `{% if sponsor.quote %}`.
4. Die Reproduktionen in `Qa15Nachpruefung8Test` und `Qa15Nachpruefung8SeitenTest` scharf schalten (`self::offen(…)`
   entfernen).

**Behoben 2026-12-11** (`/sdd-build 15`, siebter Bau; Vorschlag der QA, Freigabe des Betreibers, Bereiche ausgeschrieben):
- `Sponsor::GLYPHLESS` führt die Zeichen ohne Glyphe als Inhalt einer Zeichenklasse: `\p{Cc}`, `\p{Cf}`, die übrigen
  Default_Ignorable_Code_Points ausgeschrieben (U+034F, U+115F, U+1160, U+17B4, U+17B5, U+180B–U+180F, U+2065, U+3164,
  U+FE00–U+FE0F, U+FFA0, U+FFF0–U+FFF8, U+E0000–U+E0FFF) und U+2800. Kein `\p{DI}`, obwohl das Produktions-Image PCRE2
  10.44 führt (lokal 10.49) — die Regel hängt so nicht an der Bibliothek. Ein Abgleich mit ICU (Unicode 18) hält die
  Liste fest (`SponsorRulesTest::testBf238JedesStandardmaessigIgnorierbareZeichenGiltAlsLeer`).
- `isBlank()` = `^[\s\p{Z}` + `GLYPHLESS` + `]*$`. `INVISIBLE_PATTERN` nimmt dieselbe Menge, aber ohne Leerraum
  (`(?!\s)`): Ein Zeilenumbruch trennt Wörter, sonst würde aus „Beitrag⏎EUR“ das erlaubte „BeitragEUR“.
- `Sponsor::hasQuote()`; die Vorlage fragt `{% if sponsor.hasQuote() %}`. Ein Zitat „0“ steht da, eines ohne sichtbares
  Zeichen nicht — auch ohne Prüflauf (H-32).
- Die 38 Reproduktionen zu (a) und (b) sind scharf geschaltet, rot gegen den Stand davor und jetzt grün. Die Vorbedingung
  im Beschreibungsfall ist auf den behobenen Stand gedreht: Die Seite bildet aus solchem Text keinen Absatz mehr.

### BUG-18 · Name und Zitat werden nicht auf gültiges UTF-8 geprüft — niedrig (BF-239)

**Fundstelle:** `src/Sponsor/SponsorRules.php:78` (Name) und `:98` (Zitat); die Beschreibung hat die Prüfung (`:248`).

**Reproduktion:** Ein Name `"\xC9cole Latin S.A."` (Latin-1, etwa aus einer kopierten Vorlage) und ein Zitat
`"D\xE9j\xE0 l\xE0."`: `SponsorRules::violations()` meldet nichts (`QA8-BF-239-utf8.ausgabe.txt`). Die Seite antwortet mit
200. Twig ersetzt die Bytes durch U+FFFD: „�cole Latin S.A.“ in `h1`, Unterschrift des Zitats, Website-Knopf und „Was …
dafür nicht bekommt“; das Zitat lautet „D�j� l�.“ (`QA8-BF-238-BF-239-browser.ausgabe.txt`, Bild
`QA8-BF-239-latin1-de-375px.png`). `isBlank()` antwortet bei ungültigem UTF-8 mit „nicht leer“ (`preg_match` mit `/u`
liefert `false`). Ein Name aus nur `"\xA0"` (Latin-1-NBSP) kommt deshalb als „�“ durch. Scharf:
`Qa15Nachpruefung8Test::testBf239…` → 2 Fehlschläge.

**Einordnung:** niedrig, bestand schon vor dem Auftrag. Nur über einen Eintrag des Betreibers erreichbar.

**Vorschlag:** In `SponsorRules` Name und Zitat vor allen anderen Prüfungen mit `mb_check_encoding($text, 'UTF-8')`
prüfen, mit eigener Meldung („Name ist kein gültiges UTF-8.“), wie bei der Beschreibung.

**Behoben 2026-12-11** (`/sdd-build 15`, siebter Bau; Vorschlag der QA, Freigabe des Betreibers): `SponsorRules` prüft
Name und Zitat zuerst mit `mb_check_encoding()` und meldet „Name ist kein gültiges UTF-8.“ bzw. „Zitat ist kein gültiges
UTF-8.“ — dann keine weitere Meldung zum selben Feld. Die zwei Reproduktionen sind scharf geschaltet, erst rot, jetzt grün.

## Hinweise (sechster Fehlerauftrag, kein Befund)

- **H-32 · Die Leerregel hat auf der Seite keine eigene Sperre.** Der Abschlussbericht hält bewusst fest: Die Vorlage
  bleibt `{% if sponsor.quote %}`, und `SponsorRegistryTest` ist das einzige Tor. PHPUnit ist kein Deploy-Gate, die CI
  läuft nur von Hand. Wer einen Eintrag ohne `php bin/phpunit tests/Unit/Sponsor` ausrollt, hat mit einem Zitat aus
  U+00A0 wieder den leeren Zitatkasten. Belegt mit dem Datensatz „rest“: 343 × 109 px, 0 px Tinte
  (`QA8-BF-238-seite.ausgabe.txt`, Abschnitt U+00A0). **Verhaltenslücke auf einer Seite des Features: ja, bedingt** —
  auf der Sponsorenseite, nur wenn der dokumentierte Prüfschritt (`CLAUDE.md`, „Sponsor eintragen“) übersprungen wird.
  Mit `Sponsor::hasQuote()` aus dem Vorschlag zu BF-238 wäre sie geschlossen.
  **Behoben 2026-12-11** (`/sdd-build 15`, siebter Bau, mit BF-238 freigegeben): Die Vorlage fragt `sponsor.hasQuote()`.
  `SponsorShowTest::testH32ZitatOhneSichtbaresZeichenErgibtKeinenKasten` legt fünf Zitate ohne sichtbares Zeichen ohne
  Prüflauf vor (U+00A0, U+200B, U+3164, U+034F, U+2800): kein Kasten, keine Überschrift „In eigenen Worten“.
- **H-16 ist erledigt:** Die dort genannten Zeichen (geschütztes Leerzeichen, Nullbreite, Geviert-Leerzeichen) meldet
  der Prüflauf jetzt.
- **Ältere offene Hinweise**, unverändert, nicht im Auftrag:

  | Hinweis | Inhalt | Verhaltenslücke auf einer Seite des Features? |
  |---|---|---|
  | H-17 | Betrag im Zitat ungeprüft | ja, mittelbar: ein Betrag im Zitat erschiene ungeprüft auf der Sponsorenseite (Prüflücke, VB-01 als Absicherung) |
  | H-18, H-20, H-21 | Doppelgänger-Zeichen, „MioEUR“, „Europreis“ passieren die Betragsregel | ja, mittelbar: ein solcher Betrag in der Beschreibung erschiene auf der Sponsorenseite |
  | H-22 | „Teuro“ wird gemeldet | nein (Fehlalarm im Prüflauf) |
  | H-23 | Wortbruch vor den letzten Buchstaben bei 320 px | ja, kosmetisch (Sponsorenseite, unvermeidbar bei Wörtern breiter als die Zeile) |
  | H-24, H-25 | Prüfläufe schwächer bzw. strenger als die Wirkung | nein (Testschwäche) |
  | H-26, H-28 | Seitenkopf mit WCAG-1.4.12-Abständen | nein (App-Hülle, nicht Feature 15) |

- **Kleinigkeit:** `Qa15Nachpruefung7Test::offen()` ist ungenutzt. Keine Verhaltenslücke.
- **Stil der neuen Testdateien nicht mit PHP-CS-Fixer geprüft:** `vendor/bin/php-cs-fixer` ist lokal nicht installiert.

## Neue Tests (sechster Fehlerauftrag)

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Unit/Sponsor/Qa15Nachpruefung8Test.php` | 42 | Kontrollen (laufen immer, grün): sechs Schreibweisen aus der freigegebenen Klasse werden für Name, Zitat und Beschreibung gemeldet; ein sichtbares Zeichen zwischen unsichtbaren gilt als Text. BF-238: elf Zeichen ohne Glyphe je für Name, Zitat und Beschreibung (Vorbedingung: die Seite bildet daraus einen Absatz). BF-239: ungültiges UTF-8 in Name und Zitat. 35 Reproduktionen übersprungen; scharf mit `QA15_REPRO=1` |
| `tests/Functional/Sponsor/Qa15Nachpruefung8SeitenTest.php` | 10 | Kontrolle Zitat „1“ in fünf Sprachen auf der Seite (läuft immer, grün). BF-238 (b): Zitat „0“ in fünf Sprachen, Vorbedingung „Regeln still“, nach der Anfrage übersprungen; scharf 5 Fehlschläge |

## Nächster Schritt (sechster Fehlerauftrag)

1. **`/sdd-deploy 15`.** Status `approved` (höchster offener Grad *niedrig*). Vor dem Ausrollen den Arbeitsstand
   committen und auf `main` bringen; er liegt uncommittet auf `fix/15-sponsoren-befunde`.
2. Optional **`/sdd-klaeren 15`** zu BF-238, BF-239 und H-32, danach `/sdd-build 15`. Keiner davon hält die
   Auslieferung auf. Für BF-238 zuerst die PCRE-Version im Produktions-Image feststellen.
3. Unverändert: AK-26 und AK-48 nach der Auslieferung nachholen.

# Nachprüfung · siebter Fehlerauftrag vom 2026-12-11 (BF-238, BF-239, H-32)

Stand: 2026-12-11 · Geprüft gegen `spec.md` und den Abschlussbericht „siebter Fehlerauftrag (BF-238, BF-239, H-32)“ in
`tasks.md` · in eigener Session, ohne Bauverlauf · Stand des Baus: uncommittet auf `fix/15-sponsoren-befunde`, HEAD
`d2897a6` (= `main`). Die Abschnitte oben bleiben stehen. Geändert hat der siebte Bau `src/Sponsor/Sponsor.php`
(Konstante `GLYPHLESS`, `isBlank()`, neu `hasQuote()`), `src/Sponsor/SponsorRules.php` (`INVISIBLE_PATTERN`, UTF-8-Prüfung
für Name und Zitat), `templates/sponsor/show.html.twig` (Bedingung des Zitatkastens) und Tests (`SponsorRulesTest`,
`SponsorShowTest`, die beiden QA8-Dateien scharf geschaltet). Der Diff der beiden PHP-Dateien gegen den freigegebenen
Stand 6 liegt unter `qa/15/QA9-bau7-src.diff.txt`.

**Wie geprüft wurde.** Eigener Aufbau außerhalb des Repositorys unter `/tmp/qa15g/`. Am Repository wurde nichts
verändert außer einer neuen Testdatei, den Nachweisen unter `qa/15/QA9-*`, diesem Bericht, `features/befunde.md` und
`features/index.md`.
- **Server:** `php -S 127.0.0.1:8211` mit Router (`QA9-router.php.txt`, aus einer Kopie der Vorlage des Auftrags; das
  Original blieb unverändert) und einem von `App\Kernel` abgeleiteten Testkernel (`QA9-QaKernel.php.txt`, Cache und
  Protokoll unter `/tmp/qa15g`). Uhr 2027-06-15, Sponsoren aus `InMemorySponsorSource`, erfundene Namen. Datensätze wie in
  der sechsten Nachprüfung, dazu neu „glyph“ (Zitate aus U+00A0, U+200B, U+3164, U+034F, U+2800, U+180E, BEL, U+E0100;
  Zitat „0“; ein Name aus U+3164; ein Latin-1-Name) und „betrag“ (Beschreibungen mit Eurobetrag hinter Zeichen ohne
  Glyphe).
- **Serverprüfungen ohne JavaScript:** dieselbe Batterie wie zuvor, 454 Prüfungen in fünf Sprachen
  (`QA9-server-pruefung.*`), dazu 71 Prüfungen zu BF-238, BF-239 und H-32 (`QA9-BF-238-BF-239-server.*`).
- **Browser:** Chromium 1255 über Playwright (`QA9-browser.*`, `QA9-radius.*`, `QA9-BF-238-seite.*`,
  `QA9-BF-238-BF-239-browser.*`, `QA9-BF-240-betrag-browser.*`, `QA9-BF-240-glyphless-breite.*`, `QA9-H-34-tinte-cf.*`):
  Batterie wie zuvor, Tinte (gezeichnete Pixel) über Canvas, Vorschub einzelner Zeichen in der Seitenschrift Inter,
  Linknamen im Barrierebaum, axe-core auf `main` und `footer` (50 Läufe). Das Zählskript lief scharf unter dem Namen
  `endlech.lu` gegen den eigenen Server; nichts hat die Maschine verlassen.
- **Gegenproben am Code:** eigener Worktree `/tmp/qa15g/wt` (HEAD `d2897a6` + Arbeitsstand, `src/Sponsor` per `diff -q`
  identisch). Darin `SponsorRegistryTest` gegen eine vorübergehend ersetzte Registry, Proben A–F
  (`QA9-AK-27-registry-probe.*`), und die neuen Reproduktionen gegen Stand 6 und Stand 7 (`QA9-BF-240-gegenprobe-stand6.ausgabe.txt`).
  Betragsregel beider Stände über alle Codepunkte verglichen (`QA9-BF-240-flip.*`, `QA9-BF-240-betrag-probe.*`).
- **Nachher:** eigener Server auf 8211 gestoppt, Worktree entfernt. Testdatenbank nur gelesen; Registry, Vorlagen und
  Produktionscode im Repository unverändert.

## Fazit (siebter Fehlerauftrag)

**Production-ready: ja.** BF-238 und BF-239 sind behoben, H-32 ist erledigt. Seite und Prüflauf sind sich über „leer“
jetzt einig, auch beim Zitat „0“. Ein neuer Befund, *niedrig*, nur über einen Eintrag des Betreibers in
`SponsorRegistry` erreichbar:

- **BF-240 (BUG-19):** Die Reparatur hat die Betragsregel (AK-51) gegenüber dem freigegebenen Stand 6 an zwei Stellen
  geschwächt. (a) U+180E trennt „EUR“ wieder: PCRE zählt ihn zu `\s`, der Vorgriff `(?!\s)` lässt ihn stehen. (b) Zeichen
  ohne Glyphe, die keine Buchstaben sind, verkleben jetzt Wort und „Euro“: „ab fünfzig⠀Euro“ besteht, auf der Seite steht
  eine sichtbare Lücke. Die Annahme des Abschlussberichts „strenger als nötig, nicht lockerer“ trifft nur für die
  Trennrichtung zu.

Die bekannten Vorbehalte bleiben: AK-26 und AK-48 sind nicht prüfbar, AK-47 nur bis zum Zählaufruf.

| | Anzahl |
|---|---|
| Befunde des Auftrags | 2 (BF-238, BF-239) und H-32 |
| davon nachweislich behoben | 2; H-32 erledigt |
| Akzeptanzkriterien | 55 von 55: 52 erneut ausgeführt (45 an Server oder Browser, 7 über benannte Prüfläufe der vollen Suite) |
| davon bestanden | 52 (AK-51 mit Randfall BF-240) |
| davon durchgefallen | 0 |
| **nicht prüfbar** | 3 (AK-26; AK-47 Umami-Teil, der Zählaufruf ist belegt; AK-48) |
| Edge Cases | 14 von 14; EC-03, EC-04, EC-08, EC-09, EC-13 und EC-14 erneut ausgeführt, die übrigen über die volle Suite |
| Neue Befunde | 1 (BF-240, niedrig) |
| Tests neu geschrieben | 16 in einer Datei (8 Reproduktionen, übersprungen) |
| Tests grün | 8 von 8 ausgeführten; scharf geschaltet (`QA15_REPRO=1`) 8 von 8 Reproduktionen rot; gegen Stand 6 alle 16 grün |
| Volle Suite | **2567 Tests, 0 Fehlschläge**, 17 798 Zusicherungen, 40 übersprungen (ohne die neue Datei: 2551, 17 788 und 32, wie im Abschlussbericht) |
| Regression: berührte Features | keins mit Code durch den siebten Bau; der Arbeitsstand insgesamt berührt B05, B15, 11 und 02, Hauptwege bestanden |

## Befunde des Auftrags im Einzelnen (siebter Fehlerauftrag)

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-238 (a) (niedrig) | ✅ behoben | **Regel:** `Sponsor::GLYPHLESS` (`src/Sponsor/Sponsor.php:37`), `isBlank()` (`:80–83`); `SponsorRules` meldet damit Name (`:83`), Zitat (`:105`) und Beschreibung (`:260`). **Prüflauf:** Zitat aus U+00A0, U+200B, U+3164 ×2, U+034F, U+2800, U+180E, BEL, U+E0100 → „Zitat ist leer“; Name aus U+3164 ×3, BEL ×2, NUL → „Name fehlt“ (`QA9-BF-238-BF-239-server.ausgabe.txt`). **Prüflauf vor dem Eintrag (AK-27):** Registry mit Name U+3164 ×2, Zitat U+034F, Beschreibung `de` U+2800 (die Probe, die in der sechsten Nachprüfung grün blieb) → `SponsorRegistryTest` rot mit „Name fehlt“, „Zitat ist leer“, „Kurzbeschreibung in `de` ist leer“ (`QA9-AK-27-registry-probe.ausgabe.txt`, Probe D). **Seite, 375 px:** für U+3164, U+2800, U+034F, U+FE0F, U+FFA0, U+17B4, U+00A0 kein Zitatkasten und kein Abschnitt „Über …“ (`QA9-BF-238-seite.ausgabe.txt`, Bilder `QA9-BF-238-cgj-de-375px.png`, `QA9-BF-238-hangul-de-375px.png`). Die 33 scharf geschalteten Reproduktionen aus `Qa15Nachpruefung8Test` grün |
| BF-238 (b) (niedrig) | ✅ behoben | `{% if sponsor.hasQuote() %}` (`templates/sponsor/show.html.twig:72`). Server, fünf Sprachen: Zitat „0“ steht mit Überschrift „In eigenen Worten“ und `blockquote` da (`„0“`, `« 0 »`, `“0”`, `«0»`); Prüflauf ohne Meldung (Probe F grün). `Qa15Nachpruefung8SeitenTest` 5 Fälle grün |
| BF-239 (niedrig) | ✅ behoben | `mb_check_encoding()` vor allen anderen Prüfungen (`SponsorRules.php:81`, `:103`). Latin-1-Name, ein Name aus nur `"\xA0"` und ein Latin-1-Zitat → „Name ist kein gültiges UTF-8.“ bzw. „Zitat ist kein gültiges UTF-8.“, sonst keine Meldung zum Feld (`QA9-BF-238-BF-239-server.ausgabe.txt`); Registry-Probe E rot. Die Seite zeigt einen solchen Namen weiterhin mit „�“, wenn der Prüflauf übersprungen wird (H-33) |
| H-32 | ✅ erledigt | Ohne Prüflauf, fünf Sprachen: acht Zitate ohne sichtbares Zeichen (U+00A0, U+200B, U+3164, U+034F, U+2800, U+180E, BEL, U+E0100) ergeben HTTP 200, 0 `blockquote`, 0 `figure`, keine Überschrift (40 Prüfungen). `SponsorShowTest::testH32…` grün |

## Akzeptanzkriterien (siebter Fehlerauftrag)

Der Auftrag berührt die Leerprüfung, die Betragsregel und den Zitatkasten. Erneut ausgeführt wurde trotzdem jedes
Kriterium, das sich ohne Umami und ohne Ausrollen prüfen lässt.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01, AK-05, AK-07 | ✅ | Server, fünf Sprachen: Footerbereich mit Überschrift auf fünf Seitenarten; „Alle Sponsoren“, „Sponsor werden →“; leer → nur „Sponsor werden →“. Browser: kein seitlicher Überlauf bei 320, 390, 768 und 1280 px |
| AK-02 | ✅ | Browser, 4 Breiten × 5 Sprachen: 12 Kacheln je Footer, alle 144 × 56 px; Gleichstand alphabetisch („École Ëmil…“ vor „Ecole Zeta“). Bilder `QA9-AK-01-AK-02-footer-de-1280px.png`, `QA9-AK-02-AK-29-footer-pt-320px.png` |
| AK-03, AK-06, AK-25 | ✅ | Server: zwölf Logos nach laufendem Beginn, der dreizehnte fehlt, Wiederkehr an Stelle 10, jedes Logo auf `/xx/sponsoren/<slug>` ohne `target` |
| AK-04 | ✅ | Browser, fünf Sprachen, 375 px: 12 Logos per Tab, Fokusrahmen ≥ 2 px (Bild `QA9-AK-04-footer-fokus-fr-375px.png`); Linkname = Sponsorname; Tippfläche ≥ 44 × 44 px; axe-core 50 Läufe, 0 Verstöße. Randfall: ein Name aus U+3164 ergibt ohne Prüflauf weiter den Linknamen „ㅤㅤㅤ“ (H-33; der Prüflauf meldet ihn jetzt) |
| AK-08 | ✅ | Server: mit 13 + 2 Sponsoren und ohne Sponsor bis auf den Footer byte-gleich, 11 Abrufe |
| AK-09 | ✅ | Server, fünf Sprachen: Detailseite außerhalb des Footers ohne Sponsorname und -logo |
| AK-10 | ✅ | Browser, 390 × 844 px, fünf Sprachen: Startseite und Liste ohne Scrollen 0 Logodateien; danach 3 Dateien (445/638/308 B), 12 Logos zusammen 5 564 B |
| AK-11 bis AK-13, AK-15 | ✅ | Server, fünf Sprachen: Paket, Gegenleistung, Ausschlüsse, Verwendung, „Sponsor werden“; leer: Satz ohne leere Liste; ehemalige nach jüngstem Ende. Bild `QA9-AK-12-AK-15-uebersicht-pt-320px.png` |
| AK-14 | ✅ | Server, 40 Prüfungen: kein Eurobetrag, keine Laufzeitart in Footer, Übersicht, drei Sponsorenseiten, Unternehmensseite, Faktenblatt |
| AK-16 bis AK-19 | ✅ | Server, fünf Sprachen: Name als `h1`, Logo, Zeiträume; Website-Ziel exakt, `rel` „sponsored noopener“; Zitat `lang=fr` auf einer `lb`-Seite, 300 Zeichen ganz; Zitat „0“ steht da (BF-238 b behoben). Bild `QA9-AK-16-AK-52-alpha-de-320px.png` |
| AK-20 | ✅ | Server: „nackt“ ohne Zitatkasten; acht Zitate ohne sichtbares Zeichen ohne Kasten und ohne Überschrift, fünf Sprachen, auch ohne Prüflauf (H-32) |
| AK-21, AK-54 | ✅ | Server: ehemalig ohne Website- und Profillinks, Beschreibung bleibt |
| AK-22, AK-23, AK-43 | ✅ | Server, fünf Sprachen: künftiger Slug und Tarnadressen 404 ohne Namen und Stacktrace (35 Prüfungen); entfernter Slug 301 auf `/xx/sponsoren`, Ziel nennt ihn nicht |
| AK-24 | ✅ | Server, Uhr gestellt: Lux 31.03. 23:59 im Footer; ab Lux 01.04. unter „Bisher unterstützt von“ |
| AK-26 | ⚠️ nicht prüfbar | braucht Ausrollen mit echter Vereinbarung |
| AK-27 | ✅ | `SponsorRulesTest`, `SponsorRegistryTest`, `Qa15SponsorTest`, `Qa15Nachpruefung8Test` grün; Registry-Proben C, D, E rot wie verlangt, F grün (Zitat „0“ gilt). Randfall: Proben A und B (Eurobetrag hinter U+2800 bzw. mit U+180E) grün, siehe BF-240 |
| AK-28 | ✅ | Server: drei Logos 200, `image/png` bzw. `image/webp`, kein Skript, keine SVG |
| AK-29 | ✅ | Browser, 4 Breiten × 5 Sprachen: jede Kachel auf weißer Fläche im dunklen Footer |
| AK-30 bis AK-37 | ✅ | Server, fünf Sprachen: Verweis von `/open`; Logoreihe der Unternehmensseite = Footer-Auswahl; Faktenblatt mit Zahl der aktiven Sponsoren; Paket, Ausschlussregel, „Ohne Geld“ unverändert; zwei Radios ohne Vorwahl. Bild `QA9-AK-31-AK-33-unternehmen-en-1280px.png` |
| AK-38, AK-39 | ✅ | `WaitlistLegacyTest`, `OrganisationControllerTest` grün in der vollen Suite |
| AK-40, AK-41 | ✅ | Server: canonical und Sprachverweise; Sitemap 80 Sponsoradressen = (1 + 13 + 2) × 5, ohne „morgen“ und den entfernten Slug |
| AK-42, AK-55 | ✅ | Browser, sechs Seiten × fünf Sprachen: 0 Aufrufe an fremde Hosts (45 bzw. 48 Abrufe je Seite) |
| AK-44, AK-45 | ✅ | `SponsorRegistryTest::testAk14Ak44…`, `SponsorIntegrityTest::testAk45…` grün in der vollen Suite |
| AK-46 | ✅ | Browser, Zählskript scharf, de und fr: Klick auf „Website von …“ lädt das Ziel, 0 Zählaufrufe beim Klick |
| AK-47 | ⚠️ nicht prüfbar (Umami-Teil) | Browser: genau ein Zählaufruf je Seitenaufruf, Pfad `/de/sponsoren/alpha`, hostname `endlech.lu`, ohne IP, User-Agent oder Adresse im Rumpf. Ob Umami die Seite als eigene Zeile führt, braucht Umami |
| AK-48 | ⚠️ nicht prüfbar | Plattformeinstellung in Umami |
| AK-49, AK-50, AK-52 | ✅ | Server, fünf Sprachen: Beschreibung in der Seitensprache, je Absatz ein `<p>`; ohne Beschreibung kein Abschnitt; Profillinks mit Plattformname, `aria-label`, Ziel, `rel`. Browser: Klick auf Instagram, Facebook und LinkedIn ohne Zählaufruf |
| AK-51 | ✅ mit Randfall | Prüfläufe der Betragsregel grün; Kontrollen in `Qa15Nachpruefung9Test` (Leerzeichen, Zeilenumbruch, Tabulator, weiches Trennzeichen, Nullbreite, „Europa“) verhalten sich wie in Stand 6. **Randfall BF-240:** Eurobetrag mit U+180E im Wort oder hinter einem nicht-buchstabigen Zeichen ohne Glyphe besteht |
| AK-53 | ✅ | `SponsorRulesTest` grün |

## Edge Cases (siebter Fehlerauftrag)

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-03 | ✅ | Browser, fünf Sprachen: Gleichstand am selben Beginn alphabetisch |
| EC-04 | ✅ | Browser, 4 Breiten × 5 Sprachen: `object-fit: contain`, Seitenverhältnis wie die Datei, kein Bild ragt aus der Kachel |
| EC-08 | ✅ | Server: beendet und zugleich entfernt → nirgends genannt |
| EC-09 | ✅ | Browser ohne JavaScript, fünf Sprachen: 12 Logos, Klick führt auf `/xx/sponsoren/alpha`. Bild `QA9-EC-09-sponsorenseite-ohne-js-lb-1280px.png` |
| EC-13 | ✅ | Server, fünf Sprachen: Auszeichnung maskiert, Absätze getrennt, kein `<br>` |
| EC-14 | ✅ | Server: „nur Profil“ mit drei Profilen, ohne Website-Link |
| übrige | ✅ | Code nicht berührt, ihre Prüfläufe in der vollen Suite grün |

## Regression (siebter Fehlerauftrag)

Volle Suite zweimal (`php -d memory_limit=-1 bin/phpunit`):
- vor der neuen Datei **2551 Tests, 0 Fehlschläge**, 17 788 Zusicherungen, 32 übersprungen (`qa/15/QA9-volle-suite.ausgabe.txt`)
- mit `Qa15Nachpruefung9Test` **2567 Tests, 0 Fehlschläge**, 17 798 Zusicherungen, 40 übersprungen — die 8 neuen
  übersprungenen sind die Reproduktionen zu BF-240 (`qa/15/QA9-volle-suite-2.ausgabe.txt`)
- `tests/Unit/Sponsor` und `tests/Functional/Sponsor`: 426 Tests, davon 8 übersprungen (die 410 des Abschlussberichts + 16
  neue; `QA9-sponsor-tests.ausgabe.txt`)

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 15 | Abnahme des Stands | ✅ | 454 + 71 Serverprüfungen, 182 Browserprüfungen, Radius-Messung |
| 02 | Design-System: Radius-Tabelle (H-31, früherer Auftrag) | ✅ | 160 Seitenaufrufe, 3020 gerundete Elemente mit Text, keins schneidet seine Schrift; Linkzeile 140 Knöpfe `rounded-3xl`, 133 einzeilig mit 48 px Höhe und 24 px Radius (`QA9-radius.ausgabe.txt`) |
| B05 | Arbeitsstand: `Restaurant::$cuisines` mit `OrderBy` (BF-229) | ✅ | `Bf229KuechenReihenfolgeTest`, `RestaurantControllerTest` |
| B15 | Arbeitsstand: interne Meldung der Unternehmensanfrage (BF-195) | ✅ | `OrganisationControllerTest` |
| 11 | Arbeitsstand: `services.yaml` (BF-194), `UmamiForwarderTest` | ✅ | `UmamiForwarderTest`, `CollectControllerTest`, `TrackerTagTest` |

Testdox dieser Bereiche: 84 Tests, 454 Zusicherungen; Seo und Presse: 120 Tests, 2805 Zusicherungen; alle grün
(`QA9-regression-testdox.ausgabe.txt`). Die übrigen Abhängigkeiten (B16, B22, 05, 10) berührt der Arbeitsstand nicht;
ihre Prüfläufe sind in der vollen Suite grün.

**Code-Review.** Den Diff des siebten Baus, die Vorlagen der Sponsorenseiten und die neuen Tests hat zusätzlich der
`code-reviewer`-Agent gelesen, ohne die Schlussfolgerung der QA zu kennen. Seine Funde, einzeln nachgestellt:
- **Bestätigt → BF-240 (a):** „`(?!\s)` schützt U+180E, weil PCRE ihn unter `/u` zu `\h` zählt; Stand 6 entfernte ihn
  über `\p{Cf}`. ‚Ab 50 Eu᠎ro.‘ besteht.“ Nachgestellt: „Ab fünfzig Eu᠎ro.“ in Stand 6 in 5 von 5 Sprachen gemeldet, in
  Stand 7 in 0 von 5 (`QA9-BF-240-betrag-probe.ausgabe.txt`); Registry-Probe B grün. Die Klebe-Richtung (b) hat der Agent
  nicht genannt; sie stammt aus dem Vergleich über alle Codepunkte.
- **Bestätigt, kein Befund:** „Längen werden mit `mb_strlen(trim(…))` gezählt; unsichtbare Zeichen zählen mit.“ Ein
  sichtbares 300-Zeichen-Zitat plus U+200B meldet „Zitat 301 Zeichen, erlaubt 300“ (`QA9-reviewer-laenge.ausgabe.txt`).
  Älter als dieser Bau (steht so auf `main`), gezählt werden Codepunkte, und die Abweichung ist strenger, nicht lockerer.
- **Bestätigt:** Keine andere Stelle der Sponsorenseiten entscheidet über „leer“ nach einer anderen Regel; die Tests zu
  H-32 und Zitat „0“ würden mit `{% if sponsor.quote %}` rot (Gegenprobe G des Abschlussberichts; nicht nachgestellt).

**Abschlussbericht gegengeprüft:**
- **Stimmt:**
  - geänderte Dateien wie genannt; kein Code außerhalb von Feature 15
  - 2551 Tests, 17 788 Zusicherungen, 32 übersprungen; 410 Sponsor-Tests ohne Überspringen
  - die 40 Reproduktionen der QA laufen scharf und sind grün; die umgedrehte Vorbedingung prüft „kein Absatz“ und ist
    richtig umgedreht (die Seite bildet aus solchem Text tatsächlich keinen Absatz mehr, `QA9-BF-238-seite.ausgabe.txt`)
  - „Leerraum gehört nicht in `INVISIBLE_PATTERN`“: Zeilenumbruch und Tabulator trennen „Euro“ weiter (Kontrolle grün)
  - „Der Name hat auf der Seite keine eigene Sperre“: so gemessen, siehe H-33
- **Stimmt nicht:** „Hangul-Füller und U+2800 trennen ‚Euro‘ für die Regel nicht mehr … Das ist strenger als nötig, nicht
  lockerer.“ Für die Trennrichtung („Eu⠀ro“) stimmt es. Steht das Zeichen **zwischen** Wort und „Euro“, verklebt das
  Entfernen beide, und `(?<!\p{L})` greift nicht: „ab fünfzig⠀Euro“ besteht. Das betrifft 4075 Codepunkte, die Stand 6
  in dieser Lage meldete; dazu U+180E in der Trennrichtung (BF-240).
- **Nicht nachgestellt:** die Gegenproben A–J. Ersetzt durch die eigene Gegenprobe Stand 6 gegen Stand 7 für die
  Betragsregel.

## Sicherheitsprüfung (siebter Fehlerauftrag)

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Fremde Kennungen (IDOR) | bestanden | keine kontogebundenen Daten; Tarnadressen je Sprache 404 ohne Sponsornamen (35 Prüfungen) |
| Zugriffsregeln | bestanden | künftiger Sponsor 404, entfernter 301 ohne Nennung, fünf Sprachen |
| Rate Limits | nicht berührt | der Auftrag legt keinen Weg an, der Mail auslöst, ein Geheimnis prüft oder den Bestand lädt |
| Personendaten in Protokollen | bestanden | Kernel-Protokoll des eigenen Servers leer bis zur Positivkontrolle (`?page=abc` → 400 schrieb 9 Zeilen); darin und in `var/log/test.log` nach beiden Läufen der vollen Suite 0 Treffer für Sponsornamen und Beschreibungstexte |
| Personendaten an externe Dienste | bestanden | 0 fremde Aufrufe; Zählrumpf ohne IP, User-Agent oder Adresse; an Umami ging nichts |
| Geheimnisse und Betrag im Diff | bestanden | Diff gegen `main` (`src`, `templates`, `config`, `translations`) ohne Preis und Schlüssel; einzige Fundstelle „500 euros“ im Docblock der Betragsregel; `.env*` nicht gelesen |
| Eingaben als Auszeichnung | bestanden | `<script>` und `<b>` maskiert, kein `\|raw`; ungültiges UTF-8 meldet jetzt der Prüflauf, die Seite ersetzt es ohne Fehler durch U+FFFD |

## Fehler (siebter Fehlerauftrag)

### BUG-19 · Die Betragsregel lässt nach BF-238 Beträge durch, die Stand 6 meldete — niedrig (BF-240)

**Fundstelle:** `src/Sponsor/SponsorRules.php:47` (`INVISIBLE_PATTERN = '/(?!\s)['.Sponsor::GLYPHLESS.']/u'`), angewandt in
`amountComparable()` (`:274–279`) vor `AMOUNT_PATTERN` (`:38`, `(?<!\p{L})…(?!\p{L})`); Menge `Sponsor::GLYPHLESS`
(`src/Sponsor/Sponsor.php:37`).

**(a) Trennen — U+180E.** PCRE zählt den mongolischen Vokaltrenner unter `/u` zu `\s` (`\h`); Unicode führt ihn als
Formatzeichen, nicht als White_Space. Der Vorgriff `(?!\s)` lässt ihn deshalb stehen. Stand 6 entfernte ihn über
`\p{Cf}`. „Unser Paket kostet 500 E᠎UR im Jahr.“ und „Ab fünfzig Eu᠎ro.“: Stand 6 meldet in 5 von 5 Sprachen, Stand 7 in
0 von 5. Im Browser ist U+180E 0 px breit, man liest „500 EUR“ (`QA9-BF-240-betrag-browser.ausgabe.txt`, Bild
`QA9-BF-240-betrag-mvs-de-375px.png`).

**(b) Verkleben — Zeichen ohne Glyphe, die keine Buchstaben sind.** Stand 7 entfernt jetzt auch Steuerzeichen, U+2800,
U+17B4/U+17B5, U+180B–U+180D, U+180F, U+2065, U+FFF0–U+FFF8 und den Tag-Bereich. Stand 6 ließ sie stehen; vor „Euro“
galten sie als Nicht-Buchstabe, die Regel griff. Jetzt wird aus „fünfzig⠀Euro“ „fünfzigEuro“, und `(?<!\p{L})` greift
nicht. Vergleich über alle Codepunkte für „ab fünfzig<X>Euro.“: 4075 Zeichen, die Stand 6 meldete, besteht jetzt; neu
gemeldet nur U+180E (`QA9-BF-240-flip.ausgabe.txt`). Auf der Seite steht dort eine sichtbare Lücke: U+2800 10,94 px,
C0-Steuerzeichen 5,33 px, C1 bis 16 px, das Leerzeichen 4,5 px (`QA9-BF-240-glyphless-breite.ausgabe.txt`, Bilder
`QA9-BF-240-betrag-braille-de-375px.png`, `QA9-BF-240-zeichen-ohne-glyphe-de-375px.png`). Die Hangul-Füller U+3164, U+FFA0,
U+115F, U+1160 kleben schon in Stand 6 (Kategorie Lo, also Buchstabe), sichtbar ebenfalls als Lücke.

**Prüflauf vor dem Eintrag (AK-27):** Registry mit Beschreibung „Mitgliedschaft ab fünfzig⠀Euro im Monat.“ (Probe A) bzw.
„Unser Paket kostet 500 E᠎UR im Jahr.“ (Probe B) in allen fünf Sprachen → `SponsorRegistryTest` **grün**; Kontrolle mit
Leerzeichen (Probe C) rot (`QA9-AK-27-registry-probe.ausgabe.txt`).

**Reproduktion:** `QA15_REPRO=1 php -d memory_limit=-1 bin/phpunit tests/Unit/Sponsor/Qa15Nachpruefung9Test.php` → 8
Fehlschläge, 2 zu (a), 6 zu (b) (`QA9-reproduktion-scharf.ausgabe.txt`). Gegen Stand 6 im Worktree alle 16 grün
(`QA9-BF-240-gegenprobe-stand6.ausgabe.txt`).

**Einordnung:** niedrig. Nur über einen Eintrag des Betreibers erreichbar, und VB-01 verlangt einen vom Sponsor
freigegebenen Wortlaut. Es ist aber eine Regression gegenüber dem freigegebenen Stand 6 (nicht gegenüber `main`, dort gibt
es die Regel nicht), und sie widerspricht der Annahme im Abschlussbericht. Ursache ist eine Zeichenmenge, die zwei Fragen
beantworten soll: „Zeichnet das Zeichen nichts?“ (Leerprüfung) und „Trennt es Wörter?“ (Betragsregel). Für U+2800, die
Hangul-Füller und die Steuerzeichen lauten die Antworten verschieden. Der Vorschlag der sechsten Nachprüfung („dieselbe
Menge für `INVISIBLE_PATTERN`“) hat das nicht bedacht.

**Vorschlag:**
1. Die Betragsregel auf zwei Fassungen des Textes prüfen und melden, wenn eine trifft: einmal mit **entfernten**
   Zeichen ohne Glyphe (fängt „Eu⠀ro“), einmal mit diesen Zeichen **durch ein Leerzeichen ersetzt** (fängt „fünfzig⠀Euro“).
   Das weiche Trennzeichen und die Nullbreiten in der zweiten Fassung nicht ersetzen, sonst meldet „Au­teur“ ein „TEUR“.
2. Die Ausnahme für Leerraum ausdrücklich schreiben, nicht über `\s`: `(?![\t\n\x{0B}\f\r\x{85}])` (U+180E gehört dann
   wieder zur entfernten Menge).
3. Die Reproduktionen in `Qa15Nachpruefung9Test` scharf schalten (`self::offen(…)` entfernen) und einen Fall „Hangul-Füller
   zwischen Wort und Euro“ ergänzen, der schon in Stand 6 durchkam.

**Behoben 2026-12-11** (`/sdd-build 15`, achter Bau; Vorschlag der QA, Freigabe des Betreibers):
- `SponsorRules::namesAmount()` prüft zwei Fassungen und meldet, wenn eine trifft:
  - **entfernt:** Zeichen ohne Glyphe fallen weg, der Leerraum `[\t\n\x{0B}\f\r\x{85}]` bleibt stehen; die Ausnahme
    ist ausdrücklich aufgezählt, nicht über `\s`.
  - **als Lücke:** Zeichen ohne Glyphe werden zum Leerzeichen. Die Zeichen ohne Breite (`\p{Cf}`, U+034F, U+FE00–U+FE0F)
    fallen weg; das ist genau die Menge, die Stand 6 allein entfernte. Das geht über den Vorschlag hinaus, der nur
    weiches Trennzeichen und Nullbreiten nannte: Mit nur diesen sechs meldete „Sek‎teur“ (Richtungsmarke) ein „TEUR“.
- Die 8 Reproduktionen sind scharf, dazu zwei Fälle mit Hangul-Füllern (U+3164, U+FFA0). Alle 10 waren vor der
  Reparatur rot und sind jetzt grün. Ein Wächter `SponsorRulesTest::testBf240UnsichtbaresImWortErzeugtKeinenBetrag` hält
  „Ak­teur“ und Ähnliches frei.
- **Vergleich mit Stand 6** über alle 4291 Zeichen ohne Glyphe oder Leerraum, je in „Eu·ro“, „E·UR“, „fünfzig·Euro“,
  „Beitrag·EUR“ und „Ak·teur“:
  - Kein Fall, den Stand 6 meldete, kommt mehr durch.
  - Neu gemeldet werden getrennte Beträge mit 4079 Zeichen; das ist gewollt seit BF-238.
  - Neu gemeldet werden auch Beträge, die mit den vier Hangul-Füllern verklebt sind; das ist gewollt, siehe oben.
- Gegenprobe K (Leerraum über `\s`) und P (Leerraum mitentfernt) bleiben grün: Die Lücken-Fassung fängt beide Fälle ab.
  Die ausdrückliche Aufzählung ist deshalb eine Klarstellung, kein tragendes Teil.

## Hinweise (siebter Fehlerauftrag, kein Befund)

- **H-33 · Ein Name ohne sichtbares Zeichen hat auf der Seite keine eigene Sperre.** Der Abschlussbericht hält das als
  Annahme fest: Für den Namen bleibt `SponsorRegistryTest` das Tor (AK-27). Ohne Prüflauf eingetragen, steht ein Name aus
  U+3164 ×3 als `h1` mit 0 px Tinte da, und Footer-Link und Karte der Übersicht heißen im Barrierebaum „ㅤㅤㅤ“
  (`QA9-BF-238-seite.ausgabe.txt`, Bild `QA9-BF-238-uebersicht-de-375px.png`); ein Name aus BEL ergibt eine 38 px hohe
  Überschrift ohne Tinte, aus NUL eine mit 0 px Höhe (`QA9-BF-238-BF-239-browser.ausgabe.txt`, Bild
  `QA9-BF-238-steuerzeichen-de-375px.png`). Ebenso ein Latin-1-Name: „�cole Latin S.A.“ (Bild
  `QA9-BF-239-latin1-de-375px.png`). Der Prüflauf meldet alle diese Fälle jetzt. **Verhaltenslücke auf einer Seite des
  Features: ja, bedingt** — auf Sponsorenseite, Übersicht und im Footer, nur wenn der dokumentierte Prüfschritt
  (`CLAUDE.md`, „Sponsor eintragen“) übersprungen wird. PHPUnit ist kein Deploy-Gate.
- **H-34 · `isBlank()` hält sichtbare Formatzeichen für leer.** `\p{Cf}` enthält die vorangestellten Zahlzeichen
  U+0600–U+0605, U+06DD und U+110BD. Sie zeichnen in der Seitenschrift Tinte (U+0600 115 px, U+06DD 442 px, U+110BD
  240 px bei 32 px; Kontrolle „A“ 242 px; `QA9-H-34-tinte-cf.ausgabe.txt`). Ein Name nur aus ihnen hieße „fehlt“, und
  die Betragsregel entfernt sie. Seit Stand 6 so, wirkt strenger, nicht lockerer. **Verhaltenslücke: nein.**
- **Messskript:** Die Zeile „FEHL BF-236 Tabelle einzeilig …: 0 einzeilige Knöpfe“ in `QA9-browser.ausgabe.txt` ist ein
  Fehler des Skripts (leere Höhen, wie schon in der achten Prüfung). Die richtige Messung steht in `QA9-radius.ausgabe.txt`:
  133 einzeilige Knöpfe, alle 48 px hoch mit 24 px Radius.
- **Ältere offene Hinweise**, unverändert, nicht im Auftrag (H-17, H-18, H-20, H-21 und H-23 akzeptiert, unverändert):

  | Hinweis | Inhalt | Verhaltenslücke auf einer Seite des Features? |
  |---|---|---|
  | H-22 | „Teuro“ wird gemeldet | nein (Fehlalarm im Prüflauf) |
  | H-24, H-25 | Prüfläufe schwächer bzw. strenger als die Wirkung | nein (Testschwäche) |
  | H-26, H-28 | Seitenkopf mit WCAG-1.4.12-Abständen | nein (App-Hülle, nicht Feature 15) |

- **Stil der neuen Testdatei nicht mit PHP-CS-Fixer geprüft:** `vendor/bin/php-cs-fixer` ist lokal nicht installiert.

## Neue Tests (siebter Fehlerauftrag)

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Unit/Sponsor/Qa15Nachpruefung9Test.php` | 16 | Kontrollen (laufen immer, grün): Betrag mit Leerzeichen, Zeilenumbruch, Tabulator, weichem Trennzeichen und Nullbreite gemeldet, „Europa“ nicht. BF-240 (a): U+180E in „EUR“ und „Euro“ (Vorbedingung: U+180E gehört in PCRE zu `\s`). BF-240 (b): U+2800, BEL, U+0081, U+17B4, U+E0100 zwischen Wort und „Euro“. 8 Reproduktionen übersprungen; scharf mit `QA15_REPRO=1` |

## Nächster Schritt (siebter Fehlerauftrag)

1. **`/sdd-deploy 15`.** Status `approved` (höchster offener Grad *niedrig*). Vor dem Ausrollen den Arbeitsstand
   committen und auf `main` bringen; er liegt uncommittet auf `fix/15-sponsoren-befunde`.
2. Optional **`/sdd-klaeren 15`** zu BF-240, danach `/sdd-build 15`. Hält die Auslieferung nicht auf.
3. Unverändert: AK-26 und AK-48 nach der Auslieferung nachholen.

---

# Nachprüfung · achter Fehlerauftrag vom 2026-12-11 (BF-240)

Stand: 2026-12-12 · Geprüft gegen `spec.md` und den Abschlussbericht „achter Fehlerauftrag (BF-240)“ in `tasks.md` · in
eigener Session, ohne Bauverlauf · Stand des Baus: uncommittet auf `fix/15-sponsoren-befunde`, HEAD `d2897a6` (= `main`).
Die Abschnitte oben bleiben stehen. Geändert hat der achte Bau nur `src/Sponsor/SponsorRules.php` (`INVISIBLE_PATTERN`,
neu `ZERO_WIDTH_PATTERN`, `namesAmount()` statt `amountComparable()`) und Tests (`SponsorRulesTest` +1,
`Qa15Nachpruefung9Test` scharf +2). Diff gegen Stand 7: `qa/15/QA10-bau8-src.diff.txt`.

**Wie geprüft wurde.** Eigener Aufbau außerhalb des Repositorys unter `/tmp/qa15h/`. Am Repository wurde nichts verändert
außer einer neuen Testdatei, den Nachweisen unter `qa/15/QA10-*`, diesem Bericht, `features/befunde.md` und
`features/index.md`.
- **Server:** `php -S 127.0.0.1:8221` mit Router (`QA10-router.php.txt`, aus einer Kopie der Vorlage des Auftrags; das
  Original blieb unverändert) und abgeleitetem Testkernel (`QA10-QaKernel.php.txt`, Cache und Protokoll unter
  `/tmp/qa15h`). Uhr 2027-06-15, Sponsoren aus `InMemorySponsorSource`, erfundene Namen. Datensätze wie in der siebten
  Nachprüfung, dazu ein Szenario mit 21 Beschreibungsproben (Betrag hinter bzw. in Zeichen ohne Glyphe, Kontrollen).
- **Serverprüfungen ohne JavaScript:** dieselbe Batterie, 454 Prüfungen in fünf Sprachen (`QA10-server-pruefung.*`).
- **Browser:** Chromium 1255 über Playwright: Batterie wie zuvor (`QA10-browser.*`), Radius-Messung (`QA10-radius.*`),
  die 21 Proben auf der Sponsorenseite bei 375 px (`QA10-BF-241-seite.*`, Bilder `QA10-BF-241-<Probe>-de-375px.png`),
  Vorschub und Tinte jedes Zeichens aus `Sponsor::GLYPHLESS` in der Seitenschrift Inter (`QA10-BF-241-breite.*`,
  Auswertung `QA10-BF-241-auswertung.*`). Das Zählskript lief scharf unter dem Namen `endlech.lu` gegen den eigenen
  Server; nichts hat die Maschine verlassen.
- **Vergleich der Stände:** Betragsregel von Stand 6, 7 und 8 als Kopien nebeneinander, über alle 1 112 064 Codepunkte
  (ohne Surrogate) in neun Lagen (`QA10-BF-240-vergleich-staende.*`); Kopie Stand 8 = `src/` (0 Abweichungen).
  Einzelproben `QA10-betrag-probe.*`.
- **Gegenproben am Code:** eigener Worktree `/tmp/qa15h/wt` (HEAD `d2897a6` + Arbeitsstand). Darin `SponsorRegistryTest`
  gegen eine vorübergehend ersetzte Registry, Proben A–G (`QA10-AK-27-registry-probe.*`), und sechs Varianten von
  `namesAmount()` gegen `tests/Unit/Sponsor` (`QA10-gegenproben.*`, `QA10-gegenprobe-S2.*`). Die Funktionstests liefen
  dort nicht (keine gebauten Assets im Worktree); sie liefen in der vollen Suite im Repository.
- **Nachher:** Server auf 8221 gestoppt, Worktree entfernt. Testdatenbank nur gelesen; Registry, Vorlagen und
  Produktionscode im Repository unverändert (Prüfsummen von `SponsorRules.php`, `Sponsor.php`, `show.html.twig` vor und
  nach der Prüfung gleich).

## Fazit (achter Fehlerauftrag)

**Production-ready: ja.** BF-240 ist behoben: Kein Betrag, den Stand 6 meldete, kommt mehr durch, und beide Richtungen
aus BUG-19 melden wieder, auch im Prüflauf vor dem Eintrag (AK-27). Ein neuer Befund, *niedrig*, nicht durch den achten
Bau entstanden (Stand 6, 7 und 8 verhalten sich gleich), nur über einen Eintrag des Betreibers erreichbar:

- **BF-241 (BUG-20):** Die Fassung „als Lücke“ ordnet Zeichen nach ihrer Unicode-Kategorie ein, nicht nach dem, was die
  Seite zeichnet. 23 Formatzeichen zeichnen eine Lücke (U+FFF9–U+FFFB, U+0890, U+0891, U+08E2, U+110CD,
  U+13430–U+1343F) und verkleben für die Regel trotzdem Wort und „Euro“; 25 Zeichen zeichnen nichts (U+17B4, U+180B,
  U+E0100, Rücktaste …) und trennen für die Regel trotzdem „Eu ro“. Die Seite zeigt in beiden Fällen „Ab fünfzig Euro im
  Monat.“, `SponsorRegistryTest` bleibt grün. Berichtigt die Einschätzung von H-34 für die Lage zwischen Wort und Betrag.

Die bekannten Vorbehalte bleiben: AK-26 und AK-48 sind nicht prüfbar, AK-47 nur bis zum Zählaufruf.

| | Anzahl |
|---|---|
| Befunde des Auftrags | 1 (BF-240) |
| davon nachweislich behoben | 1 |
| Akzeptanzkriterien | 55 von 55: 52 erneut ausgeführt (45 an Server oder Browser, 7 über benannte Prüfläufe der vollen Suite) |
| davon bestanden | 52 (AK-51 mit Randfall BF-241) |
| davon durchgefallen | 0 |
| **nicht prüfbar** | 3 (AK-26; AK-47 Umami-Teil, der Zählaufruf ist belegt; AK-48) |
| Edge Cases | 14 von 14; EC-03, EC-04, EC-08, EC-09, EC-13 und EC-14 erneut ausgeführt, die übrigen über die volle Suite |
| Neue Befunde | 1 (BF-241, niedrig, vorbestehend: Stand 6, 7 und 8 gleich) |
| Tests neu geschrieben | 19 in einer Datei (4 Kontrollen, 15 Reproduktionen, übersprungen) |
| Tests grün | 4 von 4 ausgeführten; scharf geschaltet (`QA15_REPRO=1`) 15 von 15 Reproduktionen rot |
| Volle Suite | **2589 Tests, 0 Fehlschläge**, 17 823 Zusicherungen, 47 übersprungen (ohne die neue Datei: 2570, 17 809 und 32, wie im Abschlussbericht) |
| Regression: berührte Features | keins mit Code durch den achten Bau; der Arbeitsstand insgesamt berührt B05, B15, 11 und 02, Hauptwege bestanden |

## Befunde des Auftrags im Einzelnen (achter Fehlerauftrag)

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-240 (a) (niedrig) | ✅ behoben | U+180E fällt in beiden Fassungen weg (Leerraum ausdrücklich `[\t\n\x{0B}\f\r\x{85}]`, `SponsorRules.php:48`; `\p{Cf}` in `ZERO_WIDTH_PATTERN`, `:56`). „Unser Paket kostet 500 E᠎UR im Jahr.“ und „Ab fünfzig Eu᠎ro.“ gemeldet; im Browser ist U+180E 0 px breit, die Seite zeigt „500 EUR“ (`QA10-BF-241-seite.ausgabe.txt`, Probe `mvs`). **Prüflauf vor dem Eintrag (AK-27):** Registry-Probe C → `SponsorRegistryTest` rot, fünf Meldungen. Reproduktionen aus `Qa15Nachpruefung9Test` grün in der vollen Suite |
| BF-240 (b) (niedrig) | ✅ behoben | Fassung „als Lücke“ (`:294`): „Mitgliedschaft ab fünfzig⠀Euro im Monat.“ gemeldet; Registry-Probe B rot. **Vergleich über alle Codepunkte:** in keiner der neun Lagen ein Zeichen, das Stand 6 meldete und Stand 8 nicht (`QA10-BF-240-vergleich-staende.ausgabe.txt`; vorkommende Muster nur `---`, `--8`, `-7-`, `-78`, `6-8`, `678`). Gegenüber Stand 7 meldet Stand 8 nur U+180E zwischen Wort und Betrag nicht mehr — dort zeichnet U+180E nichts, die Seite zeigt „fünfzigEuro“ verklebt wie ohne Zeichen |
| Gegenproben | ✅ tragend | Varianten von `namesAmount()` im Worktree gegen `tests/Unit/Sponsor` (228 Tests): **Q** nur „entfernt“ → 8 rot (die verklebten Fälle aus `Qa15Nachpruefung9Test`); **R** nur „als Lücke“ → 5 rot (`testBf238ZeichenOhneGlypheTrennenKeinenBetrag`); **T** `ZERO_WIDTH_PATTERN` ohne `\p{Cf}` → 2 rot (Wächter `testBf240…`, `testBf196…Laufzeitwoerter…`); **U** ohne NFKC → 3 rot; **S** Leerraum-Ausnahme gestrichen → 0 rot, mit der neuen Datei 4 rot (Gegenprobe S2). Rückbau grün, Worktree-Datei = Arbeitsstand (`QA10-gegenproben.ausgabe.txt`, `QA10-gegenprobe-S2.ausgabe.txt`) |

## Akzeptanzkriterien (achter Fehlerauftrag)

Der Auftrag berührt nur die Betragsregel. Erneut ausgeführt wurde trotzdem jedes Kriterium, das sich ohne Umami und ohne
Ausrollen prüfen lässt.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01, AK-05, AK-07 | ✅ | Server, fünf Sprachen: Footerbereich mit Überschrift auf fünf Seitenarten; „Alle Sponsoren“, „Sponsor werden →“; leer → nur „Sponsor werden →“. Browser: kein seitlicher Überlauf bei 320, 390, 768 und 1280 px |
| AK-02 | ✅ | Browser, 4 Breiten × 5 Sprachen: 12 Kacheln je Footer, alle 144 × 56 px; Gleichstand alphabetisch. Bilder `QA10-AK-01-AK-02-footer-de-1280px.png`, `QA10-AK-02-AK-29-footer-pt-320px.png` |
| AK-03, AK-06, AK-25 | ✅ | Server: zwölf Logos nach laufendem Beginn, der dreizehnte fehlt, Wiederkehr an Stelle 10, jedes Logo auf `/xx/sponsoren/<slug>` ohne `target` |
| AK-04 | ✅ | Browser, fünf Sprachen, 375 px: 12 Logos per Tab in Footer-Reihenfolge, Fokusrahmen ≥ 2 px (Bild `QA10-AK-04-footer-fokus-fr-375px.png`); Linkname = Sponsorname; Tippfläche ≥ 44 × 44 px; axe-core 50 Läufe, 0 Verstöße |
| AK-08 | ✅ | Server: mit 13 + 2 Sponsoren und ohne Sponsor bis auf den Footer byte-gleich, 11 Abrufe |
| AK-09 | ✅ | Server, fünf Sprachen: Detailseite außerhalb des Footers ohne Sponsorname und -logo |
| AK-10 | ✅ | Browser, 390 × 844 px, fünf Sprachen: ohne Scrollen 0 Logodateien; danach 3 Dateien (445/638/308 B), 12 Logos zusammen 5 564 B |
| AK-11 bis AK-13, AK-15 | ✅ | Server, fünf Sprachen: Paket, Gegenleistung, Ausschlüsse, Verwendung, „Sponsor werden“; leer: Satz ohne leere Liste; ehemalige nach jüngstem Ende. Bild `QA10-AK-12-AK-15-uebersicht-pt-320px.png` |
| AK-14 | ✅ | Server, 40 Prüfungen: kein Eurobetrag, keine Laufzeitart in Footer, Übersicht, drei Sponsorenseiten, Unternehmensseite, Faktenblatt |
| AK-16 bis AK-19 | ✅ | Server, fünf Sprachen: Name als `h1`, Logo, Zeiträume; Website-Ziel exakt, `rel` „sponsored noopener“; Zitat `lang=fr` auf einer `lb`-Seite, 300 Zeichen ganz; Zitat „0“ steht da. Bild `QA10-AK-16-AK-52-alpha-de-320px.png` |
| AK-20 | ✅ | Server: „nackt“ ohne Zitatkasten; Zitate ohne sichtbares Zeichen ohne Kasten und Überschrift |
| AK-21, AK-54 | ✅ | Server: ehemalig ohne Website- und Profillinks, Beschreibung bleibt |
| AK-22, AK-23, AK-43 | ✅ | Server, fünf Sprachen: künftiger Slug und Tarnadressen 404 ohne Namen und Stacktrace (35 Prüfungen); entfernter Slug 301 auf `/xx/sponsoren`, Ziel nennt ihn nicht |
| AK-24 | ✅ | Server, Uhr gestellt: Lux 31.03. 23:59 im Footer; ab Lux 01.04. 00:00 (UTC 22:00) unter „Bisher unterstützt von“ |
| AK-26 | ⚠️ nicht prüfbar | braucht Ausrollen mit echter Vereinbarung |
| AK-27 | ✅ | `SponsorRulesTest`, `SponsorRegistryTest`, `Qa15SponsorTest`, `Qa15Nachpruefung9Test` grün; Registry-Proben A (Kontrolle), B (U+2800 vor „Euro“) und C (U+180E in „EUR“) rot wie verlangt. Randfall: Proben D–G grün, siehe BF-241 |
| AK-28 | ✅ | Server: drei Logos 200, `image/png` bzw. `image/webp`, kein Skript, keine SVG |
| AK-29 | ✅ | Browser, 4 Breiten × 5 Sprachen: jede Kachel auf weißer Fläche im dunklen Footer |
| AK-30 bis AK-37 | ✅ | Server, fünf Sprachen: Verweis von `/open`; Logoreihe der Unternehmensseite = Footer-Auswahl; Faktenblatt mit Zahl der aktiven Sponsoren; Paket, Ausschlussregel, „Ohne Geld“ unverändert; zwei Radios ohne Vorwahl. Bild `QA10-AK-31-AK-33-unternehmen-en-1280px.png` |
| AK-38, AK-39 | ✅ | `WaitlistLegacyTest`, `OrganisationControllerTest` grün in der vollen Suite |
| AK-40, AK-41 | ✅ | Server: canonical und Sprachverweise; Sitemap 80 Sponsoradressen = (1 + 13 + 2) × 5, ohne „morgen“ und den entfernten Slug |
| AK-42, AK-55 | ✅ | Browser, sechs Seiten × fünf Sprachen: 0 Aufrufe an fremde Hosts (45 bzw. 48 Abrufe je Seite) |
| AK-44, AK-45 | ✅ | `SponsorRegistryTest::testAk14Ak44…`, `SponsorIntegrityTest::testAk45…` grün in der vollen Suite |
| AK-46 | ✅ | Browser, Zählskript scharf, de und fr: Klick auf „Website von …“ lädt das Ziel, 0 Zählaufrufe beim Klick |
| AK-47 | ⚠️ nicht prüfbar (Umami-Teil) | Browser: genau ein Zählaufruf je Seitenaufruf, Pfad `/de/sponsoren/alpha`, hostname `endlech.lu`, ohne IP, User-Agent oder Adresse im Rumpf. Ob Umami die Seite als eigene Zeile führt, braucht Umami |
| AK-48 | ⚠️ nicht prüfbar | Plattformeinstellung in Umami |
| AK-49, AK-50, AK-52 | ✅ | Server, fünf Sprachen: Beschreibung in der Seitensprache, je Absatz ein `<p>`; ohne Beschreibung kein Abschnitt; Profillinks mit Plattformname, `aria-label`, Ziel, `rel`. Browser: Klick auf Instagram, Facebook und LinkedIn ohne Zählaufruf |
| AK-51 | ✅ mit Randfall | Prüfläufe der Betragsregel grün; BF-240 behoben (siehe oben); Leerraum im Wort („Eu⏎ro“, „Eu⇥ro“) trennt weiter, neue Kontrollen grün. **Randfall BF-241:** Formatzeichen, die eine Lücke zeichnen, bzw. Zeichen ohne Breite außerhalb von `ZERO_WIDTH_PATTERN` lassen einen Betrag durch, den die Seite lesbar zeigt |
| AK-53 | ✅ | `SponsorRulesTest` grün |

## Edge Cases (achter Fehlerauftrag)

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-03 | ✅ | Browser, fünf Sprachen: Gleichstand am selben Beginn alphabetisch |
| EC-04 | ✅ | Browser, 4 Breiten × 5 Sprachen: `object-fit: contain`, Seitenverhältnis wie die Datei, kein Bild ragt aus der Kachel |
| EC-08 | ✅ | Server: beendet und zugleich entfernt → nirgends genannt |
| EC-09 | ✅ | Browser ohne JavaScript, fünf Sprachen: 12 Logos, Klick führt auf `/xx/sponsoren/alpha`. Bild `QA10-EC-09-sponsorenseite-ohne-js-lb-1280px.png` |
| EC-13 | ✅ | Server, fünf Sprachen: Auszeichnung maskiert, Absätze getrennt, kein `<br>` |
| EC-14 | ✅ | Server: „nur Profil“ mit drei Profilen, ohne Website-Link |
| übrige | ✅ | Code nicht berührt, ihre Prüfläufe in der vollen Suite grün |

## Regression (achter Fehlerauftrag)

Volle Suite zweimal (`php -d memory_limit=-1 bin/phpunit`):
- vor der neuen Datei **2570 Tests, 0 Fehlschläge**, 17 809 Zusicherungen, 32 übersprungen (`qa/15/QA10-volle-suite.ausgabe.txt`)
- mit `Qa15Nachpruefung10Test` **2589 Tests, 0 Fehlschläge**, 17 823 Zusicherungen, 47 übersprungen — die 15 neuen
  übersprungenen sind die Reproduktionen zu BF-241 (`qa/15/QA10-volle-suite-2.ausgabe.txt`)

| Feature | Warum berührt | Hauptweg | Nachweis |
|---|---|---|---|
| 15 | Abnahme des Stands | ✅ | 454 Serverprüfungen, 182 Browserprüfungen, Radius-Messung, 21 Beschreibungsproben auf der Seite |
| 02 | Design-System: Radius-Tabelle (H-31, früherer Auftrag) | ✅ | 160 Seitenaufrufe, 3020 gerundete Elemente mit Text, keins schneidet seine Schrift; Linkzeile 140 Knöpfe `rounded-3xl`, 133 einzeilig mit 48 px Höhe und 24 px Radius (`QA10-radius.ausgabe.txt`) |
| B05 | Arbeitsstand: `Restaurant::$cuisines` mit `OrderBy` (BF-229) | ✅ | `Bf229KuechenReihenfolgeTest`, `RestaurantControllerTest` in der vollen Suite; AK-08 auf Liste und Detailseite byte-gleich |
| B15 | Arbeitsstand: interne Meldung der Unternehmensanfrage (BF-195) | ✅ | `OrganisationControllerTest` in der vollen Suite |
| 11 | Arbeitsstand: `services.yaml` (BF-194), `UmamiForwarderTest` | ✅ | `UmamiForwarderTest`, `CollectControllerTest`, `TrackerTagTest` in der vollen Suite; Zählaufruf im Browser (AK-47) |

Die übrigen Abhängigkeiten (B16, B22, 05, 10) berührt der Arbeitsstand nicht; ihre Prüfläufe sind in der vollen Suite
grün.

**Code-Review.** Den Diff des achten Baus und die Tests der Betragsregel hat zusätzlich der `code-reviewer`-Agent
gelesen, ohne die Schlussfolgerung der QA zu kennen. Er konnte selbst nichts ausführen; seine Funde, einzeln nachgestellt
(`QA10-betrag-probe.ausgabe.txt`):
- **Fund 1, bestätigt, kein eigener Befund:** „Zeichen ohne Breite außerhalb von `ZERO_WIDTH_PATTERN` (U+E0100–U+E01EF,
  U+180B–U+180D, U+180F, U+17B4/U+17B5, U+2065, U+FFF0–U+FFF8) werden zur Lücke; ‚Ak󠄀teur‘ meldet ein TEUR.“
  Nachgestellt: „Ak<X>teur“ und „Sek<X>teur“ mit U+E0100, U+180B, U+17B4 in Stand 6 und 8 gemeldet, in Stand 7 nicht.
  Ein Fehlalarm, also strenger, und älter als der Bau. Dieselbe Fehleinordnung lässt in der Gegenrichtung einen Betrag
  durch — das hat der Agent nicht gesehen, die Breitenmessung schon: BF-241, Typ 2.
- **Fund 2, bestätigt, Kategorie H-18** (*entschieden 2026-12-12: unter das akzeptierte H-18 gefasst*)**:** „‚500ʼEUR‘ mit U+02BC (Lm) besteht, `(?<!\p{L})` hält den Apostroph für einen
  Buchstaben.“ Nachgestellt mit U+02BC, U+02BB, U+00AA, U+30FC: in allen drei Ständen bestanden, mit ASCII-Apostroph
  gemeldet. Auf der Seite steht ein sichtbares Zeichen (U+02BC 4,17 px, Bild `QA10-BF-241-lm02bc-de-375px.png`), also ein
  Doppelgänger des Apostrophs wie „ЕUR“ mit kyrillischem Е — akzeptiert als H-18, unverändert.
- **Fund 3, bestätigt:** „Die Leerraum-Ausnahme ist nicht tragend, der Docblock behauptet es.“ Für die Erkennung stimmt
  das: „le⏎EUR“ meldet mit und ohne Ausnahme. Die Ausnahme verhindert aber einen Fehlalarm: „Eu⏎ro“ besteht mit ihr und
  meldet ohne sie. Kein Prüflauf hielt das fest (Gegenprobe S 0 rot); die neuen Kontrollen tun es (S2 4 rot). Die
  Begründung im Docblock (`SponsorRules.php:41–43`, „le⏎EUR“) ist überholt → Hinweis unten.
- **Vom Agenten geprüft, ohne Fund, von der QA bestätigt:** U+180E fällt in beiden Fassungen weg; VT, NEL und FF bleiben
  Leerraum und sind auf der Seite Lücken (U+000B 5,34 px, U+0085 16,02 px, U+000C 5,34 px; „500 E\vUR“ besteht und
  zeigt „E UR“, Bilder `QA10-BF-241-vt-de-375px.png`, `…-nel-…`, `…-ff-…`); NFKC nach beiden Ersetzungen; „Stand 6 ⊆
  Vereinigung“ (Vergleich über alle Codepunkte).

**Abschlussbericht gegengeprüft:**
- **Stimmt:**
  - geänderte Datei wie genannt, kein Code außerhalb von Feature 15; Diff nur an Konstanten und `namesAmount()`
  - 2570 Tests, 17 809 Zusicherungen, 32 übersprungen
  - „Kein Fall, den Stand 6 meldete, kommt mehr durch“: über alle Codepunkte und neun Lagen nachgestellt, nicht nur über
    die 4291 Zeichen ohne Glyphe
  - Gegenproben L, M und N entsprechen Q, R und T hier (8, 5 und 2 rot); ein Hangul-Füller mitten im Wort meldet neu
    („Ak<U+3164>teur“, Muster `--8` im Vergleich)
- **Stimmt nur halb:** „Die Leerraum-Ausnahme trägt keine Prüfung.“ Sie trägt keine Erkennung, aber sie hält „Eu⏎ro“ und
  „Eu⇥ro“ frei. Ohne sie meldete die Regel dort einen Betrag, den die Seite nicht zeigt.
- **Nicht nachgestellt:** Gegenprobe O und die Gegenproben über die Sponsor-Funktionstests (429 Tests); ersetzt durch die
  Varianten Q–U über die Unit-Tests und die volle Suite im Repository.

## Sicherheitsprüfung (achter Fehlerauftrag)

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Fremde Kennungen (IDOR) | bestanden | keine kontogebundenen Daten; Tarnadressen je Sprache 404 ohne Sponsornamen (35 Prüfungen) |
| Zugriffsregeln | bestanden | künftiger Sponsor 404, entfernter 301 ohne Nennung, fünf Sprachen |
| Rate Limits | nicht berührt | der Auftrag legt keinen Weg an, der Mail auslöst, ein Geheimnis prüft oder den Bestand lädt |
| Personendaten in Protokollen | bestanden | Kernel-Protokoll des eigenen Servers leer bis zur Positivkontrolle (`?page=abc` → 400 schrieb 9 Zeilen, 0 Treffer für Sponsornamen und Beschreibungstexte); `var/log/test.log` nach beiden Läufen der vollen Suite 0 Treffer |
| Personendaten an externe Dienste | bestanden | 0 fremde Aufrufe; Zählrumpf ohne IP, User-Agent oder Adresse; an Umami ging nichts |
| Geheimnisse und Betrag im Diff | bestanden | Diff gegen `main` (`src`, `templates`, `config`, `translations`) ohne Preis und Schlüssel; einzige Fundstelle „500 euros“ im Docblock der Betragsregel; `.env*` nicht gelesen |
| Eingaben als Auszeichnung | bestanden | `<script>` und `<b>` maskiert, kein `\|raw` |

## Fehler (achter Fehlerauftrag)

### BUG-20 · Die Betragsregel ordnet Zeichen nach der Kategorie ein, nicht nach der Darstellung — niedrig (BF-241)

> **Entschieden 2026-12-12 (Betreiber): als bekannte Grenze akzeptiert**, wie H-18 — nur über einen Eintrag des
> Betreibers erreichbar, die Darstellung hängt von Schrift und Browser ab. Nichts gebaut; die Reproduktionen in
> `Qa15Nachpruefung10Test` bleiben übersprungen (`bekannteGrenze()`). Begründung in `features/befunde.md`, „Akzeptiert“.

**Fundstelle:** `src/Sponsor/SponsorRules.php:56` (`ZERO_WIDTH_PATTERN = '/[\p{Cf}\x{034F}\x{FE00}-\x{FE0F}]/u'`),
angewandt in `namesAmount()` (`:291–304`, Fassung „als Lücke“ in `:294`); Menge `Sponsor::GLYPHLESS`
(`src/Sponsor/Sponsor.php:37`).

**Ursache.** Die Fassung „als Lücke“ soll nachbilden, was der Besucher liest: Ein Zeichen, das eine Lücke zeichnet, trennt
Wörter; ein Zeichen ohne Breite verbindet sie. Eingeteilt wird aber nach Unicode-Kategorie: `\p{Cf}` (und U+034F,
VS1–16) gilt als „ohne Breite“, alles andere aus `GLYPHLESS` als „Lücke“. Gemessen in Chromium mit der Seitenschrift Inter
(179 Zeichen aus `GLYPHLESS` ohne Leerraum, Leerzeichen 4,50 px; `QA10-BF-241-auswertung.ausgabe.txt`):

- **Typ 1 — Formatzeichen mit Lücke (23):** U+0890, U+0891, U+08E2, U+FFF9–U+FFFB, U+110CD, U+13430–U+1343F zeichnen
  9,6–10,5 px Vorschub ohne Tinte, fallen aber in **beiden** Fassungen weg. „Mitgliedschaft ab fünfzig<U+FFF9>Euro im
  Monat.“ wird zu „fünfzigEuro“, `(?<!\p{L})` greift nicht. Die Seite zeigt „Ab fünfzig Euro im Monat.“ (Abstand
  Wort → „E“ 9,63 px; Bilder `QA10-BF-241-cffff9-de-375px.png`, `…-cf0890-…`, `…-cf13430-…`; Kontrolle mit Leerzeichen
  4,48 px, `…-kontrolle-…`).
- **Typ 2 — Zeichen ohne Breite außerhalb `ZERO_WIDTH_PATTERN` (25):** U+0002, U+0008, U+001D, U+17B4, U+17B5,
  U+180B–U+180D, U+180F, U+2065, U+FFF0–U+FFF8, U+E0080, U+E0100, U+E0150, U+E01EF, U+E01F0, U+E0FFF zeichnen nichts
  (0 px, keine Tinte), werden in der Fassung „als Lücke“ aber zum Leerzeichen. Mit einer Lücke vor dem Betrag trifft
  keine Fassung: „ab fünfzig⠀Eu<U+180B>ro“ ist „entfernt“ „fünfzigEuro“ und „als Lücke“ „fünfzig Eu ro“. Die Seite zeigt
  „Ab fünfzig Euro im Monat.“ (Bilder `QA10-BF-241-braillefvs-de-375px.png`, `…-braillekhmer-…`, `…-braillevs-…`,
  `…-braillebs-…`; die Spalte „Vorschub“ nennt bei Variantenwählern die Breite des Clusters mit dem vorigen Buchstaben).

Alle 48 Fälle bestehen in Stand 6, 7 und 8 gleichermaßen — keine Regression, sondern eine Lücke, die das neue Modell
„zwei Fassungen“ sichtbar macht, aber nicht schließt. Die Spiegelseite derselben Einordnung ist der vorbestehende
Fehlalarm „Ak<X>teur“ bzw. „Euro<X>pa“ für die 25 Zeichen aus Typ 2 (Code-Review Fund 1).

**Prüflauf vor dem Eintrag (AK-27):** Registry mit Beschreibung „Mitgliedschaft ab fünfzig<U+FFF9>Euro im Monat.“
(Probe D), „…<U+13430>…“ (E), „…fünfzig<U+2800>Eu<U+180B>ro…“ (F), „…fünfzig<U+2800>Eu<U+E0100>ro…“ (G) in allen fünf
Sprachen → `SponsorRegistryTest` **grün**; Kontrolle mit Leerzeichen (A) rot (`QA10-AK-27-registry-probe.ausgabe.txt`).

**Reproduktion:** `QA15_REPRO=1 php -d memory_limit=-1 bin/phpunit tests/Unit/Sponsor/Qa15Nachpruefung10Test.php` → 15
Fehlschläge, 10 zu Typ 1, 5 zu Typ 2 (`QA10-reproduktion-scharf.ausgabe.txt`).

**Einordnung:** niedrig. Nur über einen Eintrag des Betreibers erreichbar; VB-01 verlangt einen vom Sponsor freigegebenen
Wortlaut, und keines dieser Zeichen kommt in einem gewöhnlichen Text vor. Es berichtigt aber H-34 der siebten
Nachprüfung: Formatzeichen sind dort nicht nur „strenger“ — zwischen Wort und Betrag lassen die mit Lücke einen Betrag
durch.

**Vorschlag:**
1. Die beiden Mengen nach der Darstellung festlegen, nicht nach der Kategorie: Formatzeichen mit Vorschub (U+0890,
   U+0891, U+08E2, U+FFF9–U+FFFB, U+110CD, U+13430–U+1343F) aus `ZERO_WIDTH_PATTERN` herausnehmen, sodass sie zur Lücke
   werden; die 25 Zeichen ohne Breite aus Typ 2 hineinnehmen (U+180B–U+180D, U+180F, U+17B4, U+17B5, U+2065,
   U+FFF0–U+FFF8, U+E0100–U+E01EF; für C0-Zeichen und den Tag-Bereich die Messung je Zeichen nachsehen, sie ist dort
   nicht einheitlich). Die Liste in `QA10-BF-241-auswertung.ausgabe.txt` ist die Vorlage; ein Prüflauf sollte die Menge
   ausschreiben und begründen, damit sie nicht wieder aus einer Kategorie abgeleitet wird.
2. Die Reproduktionen in `Qa15Nachpruefung10Test` scharf schalten (`self::offen(…)` entfernen) und den Vergleich über
   alle Codepunkte gegen Stand 8 wiederholen (Muster aus `QA10-BF-240-vergleich-staende.php.txt`): Es darf kein Fall
   wegfallen, den Stand 8 meldet.
3. Oder als bekannte Grenze annehmen (`/sdd-klaeren 15`), wie H-18: Die Zeichen sind exotisch, und der Prüflauf schützt
   vor Versehen, nicht vor einem Betreiber, der den Prüflauf umgehen will.

## Hinweise (achter Fehlerauftrag, kein Befund)

- **H-35 · Begründung der Leerraum-Ausnahme überholt.** *Berichtigt 2026-12-12 (Freigabe des Betreibers, nur Kommentar):*
  Der Docblock nennt jetzt „Eu⏎ro“ und verweist auf die Kontrolle in `Qa15Nachpruefung10Test`. Der Docblock von `INVISIBLE_PATTERN` (`SponsorRules.php:41–43`)
  begründet die Ausnahme mit „le⏎EUR“; das meldet seit der Fassung „als Lücke“ auch ohne Ausnahme. Was sie tatsächlich
  leistet: „Eu⏎ro“ und „Eu⇥ro“ bleiben ohne Meldung (Seite: zwei Wörter bzw. Absätze). Seit dieser Prüfung von
  `Qa15Nachpruefung10Test::testKontrolleLeerraumImWortErgibtKeinenBetrag` gehalten. **Verhaltenslücke auf einer Seite des
  Features: nein** (Kommentar im Prüfcode).
- **H-36 · Zwei Fälle in `Qa15Nachpruefung9Test::verklebt()` beschreiben keine sichtbare Lücke.** *Berichtigt 2026-12-12 (Freigabe des Betreibers,
  nur Docblock):* Der Klassen-Docblock nimmt U+17B4 und U+E0100 ausdrücklich aus und nennt das strengere Verhalten. Der Klassen-Docblock
  zählt Khmer-Vokal und Variantenwähler zu den Zeichen, die zwischen Wort und Betrag eine Lücke zeigen. U+17B4 und
  U+E0100 zeichnen 0 px: Die Seite zeigt „fünfzigEuro“ verklebt. Die Fälle prüfen damit ein strengeres Verhalten als
  die Darstellung, nicht das behauptete. Der Wortlaut stammt aus der siebten Nachprüfung. **Verhaltenslücke: nein.**
- **H-34 berichtigt:** siehe BF-241 Typ 1. Für Formatzeichen mit Tinte (U+0600–U+0605, U+06DD, U+110BD, U+1BCA0) bleibt
  es dabei: strenger, nicht lockerer. **Verhaltenslücke: nein** für diesen Teil.
- **Messskript:** Die Zeile „FEHL BF-236 Tabelle einzeilig …: 0 einzeilige Knöpfe“ in `QA10-browser.ausgabe.txt` ist
  wie in der achten und neunten Prüfung ein Fehler des Skripts. Die richtige Messung steht in `QA10-radius.ausgabe.txt`:
  133 einzeilige Knöpfe, alle 48 px hoch mit 24 px Radius. **Verhaltenslücke: nein.**
- **Ältere offene Hinweise**, unverändert, nicht im Auftrag (H-17, H-18, H-20, H-21, H-23 und H-33 akzeptiert, unverändert):

  | Hinweis | Inhalt | Verhaltenslücke auf einer Seite des Features? |
  |---|---|---|
  | H-22 | „Teuro“ wird gemeldet | nein (Fehlalarm im Prüflauf) |
  | H-24, H-25 | Prüfläufe schwächer bzw. strenger als die Wirkung | nein (Testschwäche) |
  | H-26, H-28 | Seitenkopf mit WCAG-1.4.12-Abständen | nein (App-Hülle, nicht Feature 15) |

- **Stil der neuen Testdatei nicht mit PHP-CS-Fixer geprüft:** `vendor/bin/php-cs-fixer` ist lokal nicht installiert.

## Neue Tests (achter Fehlerauftrag)

| Datei | Fälle | Deckt ab |
|---|---|---|
| `tests/Unit/Sponsor/Qa15Nachpruefung10Test.php` | 19 | Kontrollen (laufen immer, grün): Zeilenumbruch, Windows-Zeilenumbruch und Tabulator in „Eu·ro“ bzw. „E·UR“ ergeben keinen Betrag (Leerraum-Ausnahme; ohne sie 4 rot, Gegenprobe S2). BF-241 Typ 1: U+FFF9, U+FFFA, U+FFFB, U+0890, U+0891, U+08E2, U+110CD, U+13430, U+1343F zwischen Wort und „Euro“, U+FFF9 vor „EUR“ (Vorbedingung: Formatzeichen). BF-241 Typ 2: U+2800 bzw. U+3164 vor „Euro“ und U+180B, U+17B4, U+E0100, U+0008 in „Eu·ro“. 15 Reproduktionen übersprungen; scharf mit `QA15_REPRO=1` |

## Nächster Schritt (achter Fehlerauftrag)

1. **`/sdd-deploy 15`.** Status `approved` (höchster offener Grad *niedrig*). Vor dem Ausrollen den Arbeitsstand
   committen und auf `main` bringen; er liegt uncommittet auf `fix/15-sponsoren-befunde`.
2. Optional **`/sdd-klaeren 15`** zu BF-241 (beheben nach Vorschlag 1–2 oder annehmen wie H-18). Hält die Auslieferung
   nicht auf.
3. Unverändert: AK-26 und AK-48 nach der Auslieferung nachholen.
