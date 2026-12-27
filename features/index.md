# Features

Stand: 2026-11-15 (Release `v2026.11.14`) · Stack-Profil: `symfony-doctrine` · Artefaktpfad: `docs/`

Stand der Rückerfassung: **alle 26 Bestandsfeatures rekonstruiert** (2026-08-23) **und
geprüft** (Ergebnisse in `features/befunde.md`).
Stand der Auslieferung: **24 Bestandsfeatures auf `deployed`, zwei auf `approved`**, jedes
mit dem Grund in seiner Zeile: B10 (auf der Produktion zeigt keine Detailseite den
Nahverkehrsblock) und B24 (keine QA-Runde für Portugiesisch). Neue Features: 01–11 und 17
auf `deployed` (09 ist in 11 aufgegangen); 12 auf `approved` (achte Nachprüfung am
2026-12-25, kein Befund offen; live ist der Stand vom 2026-12-23), 16 auf `approved` (Fehlerauftrag vom 2026-12-26 geprüft, noch nicht ausgeliefert; live ist die Fassung davor), 15 auf `approved` (Nachprüfung des achten Fehlerauftrags am 2026-12-12: BF-240 behoben; BF-241 und H-33 als bekannte Grenzen akzeptiert, kein Befund offen); 13, 14 und 18 auf `roadmap`, noch ohne Spec.
Offen am 2026-11-07: 26 Befunde, keiner *hoch* oder *kritisch* (`features/befunde.md`,
Abschnitt „Offen“). Einen Auditbericht (`/sdd-erfassen abschluss`) gibt es noch nicht.

⚠ Bis 2026-11-07 stand hier der Stand vom 2026-09-12 (17 `deployed`, sechs `approved`) —
der Kopf wurde bei den Releases dazwischen nicht nachgezogen. Maßgeblich ist die Spalte *Status*
der Tabelle unten.



**2026-09-12 · `v2026.09.12.2` ausgerollt und nachgeprüft — die Befundliste ist leer.**
Alle sieben Befunde der beiden letzten Prüfläufe sind behoben und live.

| Nachprüfung | Ergebnis |
|---|---|
| Fußzeile | `v2026.09.12.2` |
| `/health`, vier Sprachen | 200 |
| `CACHE_VERSION` | `endlech-v3` (war `v2`) |
| **Ausgeliefertes `sw.js` im Verhalten** | Avatar **nicht** gecacht, Restaurantfoto und Porträt schon, unbekannter Upload-Pfad **nicht**; `/api/v1`, `/de/api/cuisines`, `/lb/api/cuisines` alle unangetastet; `ok:false` nicht gecacht |
| `offline.html` | `<html lang="lb">` (war `de`) |
| Sprachumschalter | `min-h-[44px] md:min-h-0` im ausgelieferten HTML |
| Stylesheet-Hash | live `app.5f795f1a.css` = lokal geprüfter Stand |
| Keine Regression | sechs Sicherheits-Kopfzeilen, 404 für fremde ID, keine Fixtures, Inter-Schrift 200, Wortmarke ohne `<text>` |

⚠ **Der Worker wurde im Verhalten geprüft, nicht per Suchbegriff.** Ein `grep` über das
ausgelieferte `sw.js` traf zuerst die **Kommentare** mit — dort steht `/uploads/avatars/`
ausdrücklich, weil der Kommentar erklärt, warum dieser Pfad nicht mehr gecacht wird. Das
ist die Falle aus BF-125. Belastbar wurde es, indem `qa/B25/sw-verhalten.mjs` einen Pfad
annimmt: `node qa/B25/sw-verhalten.mjs /tmp/sw-live.js` fährt die Handler des
**ausgelieferten** Artefakts gegen nachgebaute Ereignisse.

⚠ **Zwei Punkte waren von aussen nicht prüfbar** und stehen deshalb hier: das Polster auf
einer **Verwaltungsseite** (BF-143) braucht eine Anmeldung, die hier nicht vorliegt —
abgedeckt ist es durch `PwaTest::testBf143PolsterNurWoDieLeisteLiegt`. Und die
**Kopfzeilenbreiten** (BF-80/BF-144) lassen sich gegen die Live-Seite nicht messen, weil
eine lokal gespiegelte Seite die Schriften wegen CORS nicht laden darf und dann mit der
Fallback-Schrift rechnet. Tragfähig ist stattdessen der Hashvergleich: Das live
ausgelieferte Stylesheet ist byte-identisch mit dem lokal gemessenen Stand.

**2026-09-12 · Die letzten zwei Bestandsfeatures geprüft: B25 und B26.** Damit sind
**alle 26** durch die QA gegangen — die Erfassung vom 2026-08-23 ist abgeschlossen.

| | B25 · PWA und mobile Navigation | B26 · Cookie-Banner |
|---|---|---|
| Kriterien | 16 von 20 bestanden, 3 durchgefallen, **1 nicht prüfbar** | **11 von 11 bestanden** |
| Randfälle | 4 von 4 | 4 von 4 (EC-04 teilweise) |
| Befunde | 6 — **BF-140 am selben Tag geklärt, auf *niedrig* berichtigt und behoben**, BF-141 bis BF-145 (*niedrig*) | 1 — BF-146 (*niedrig*), an der Spec |
| Neue Tests | `PwaTest` (8) plus `qa/B25/sw-verhalten.mjs` | `CookieBannerTest` (4) |
| Deployment | nötig für BF-140 | **nicht nötig** — der Code ist unverändert |

⚠ **Was bei B25 nicht prüfbar war und warum das im Bericht steht:** Die Registrierung des
Service Workers schliesst im headless Chrome dieser Umgebung nicht ab — der Promise von
`register()` bleibt ohne `then` und ohne `catch`. „Im Code geprüft" ist nach der QA-Regel
kein Nachweis, also steht AK-03 als **nicht prüfbar** da. Das Verhalten der Handler ist
dafür ausgeführt belegt: `qa/B25/sw-verhalten.mjs` lädt `public/sw.js` und ruft sie mit
nachgebauten Ereignissen auf, elf Messungen samt drei Angriffen.

⚠ **Drei eigene Messfehler sind in den Berichten dokumentiert**, weil sie sich wiederholen
werden: ein Kontrastwert von 262 (gegen eine transparente Fläche gerechnet), Werte von
1,00 (Tailwind v4 liefert `oklch()`, das ein eigener Parser nicht versteht — tragfähig
wurde es erst über ein `<canvas>`), und ein Cache-Vergiftungstest, der „bei 404 gecacht"
meldete, weil der nachgebaute `fetch` immer `ok: true` lieferte.

⚠ **Ein Fund des `code-reviewer` ist widerlegt und steht mit Begründung im B25-Bericht:**
Twigs Auto-Escaping zerstöre `aria-current="page"`. Dreifach geprüft — gerendertes HTML,
Browserabfrage, eigener Test — und der Grund gefunden: Twig lässt konstante Ausdrücke
unangetastet.

⚠ **Vierte Ausprägung derselben Drift.** BF-142 (B25) und BF-146 (B26) sind wieder
überholte Spezifikationen, diesmal bei Features, die **nie** durch die QA gegangen waren.
B25 nennt fehlende Wege zum Abmelden und zur Sprachwahl „den zentralen Befund" — beide
sind vorhanden, gemessen 387 × 44 px und 55 × 28 px. B26 widerspricht sich selbst: FB-05
behauptet eine fehlende Fokusführung, die OF-02 drei Zeilen weiter als umgesetzt
vermerkt. Das Muster steht in `features/befunde.md`.

**2026-09-12 · `v2026.09.12.1` ausgerollt und auf Produktion nachgeprüft.** Die
Sammelreparatur mit **23 Befunden** ist live, und mit ihr die drei aus `v2026.09.12`,
das getaggt aber nie ausgerollt worden war — die Fußzeile stand acht Tage auf
`v2026.09.11.1`.

| Nachprüfung | Ergebnis |
|---|---|
| Fußzeile | `v2026.09.12.1` |
| `/health`, vier Sprachen | 200 |
| Markenschrift | `Inter-Bold.c9c3363e.woff2` → 200, 17 172 Bytes, `font/woff2` |
| Sicherheits-Kopfzeilen | sechs vorhanden, `x-powered-by` weg |
| **BF-119** | Partner, Organisationen, Registrierung je **422 statt 500** |
| **BF-138** | Reset mit RFC-widriger Adresse **302 in 0,217 s** statt 500 — der Laufzeit-Angleich greift |
| **BF-109** | Überschriftenkette auf sieben Seiten lückenlos |
| **BF-80** | Kopfzeile trägt `space-x-2 lg:space-x-3 xl:space-x-6`, „Über uns" in der Fußzeile |
| **BF-99** | beide Wort-Bildmarken ohne `<text>`, vier Pfade, `CACHE_VERSION` auf `endlech-v2` |
| Anmeldedeckel | ab dem sechsten Fehlversuch „Zu viele fehlgeschlagene Anmeldeversuche" |
| Fremde ID, Fehlerseite, Fixtures | 404, kein Stacktrace, keine Testdaten |
| Betriebsmittel | alle 200, kein 404 |

⚠ **Zwei Dinge konnte diese Nachprüfung nicht leisten, und das gehört dazu:**
`trusted_hosts` (BF-134) ist von außen **nicht** direkt messbar — der Proxy weist einen
fremden `Host` schon mit 503 („no available server") ab, Symfony wird nie erreicht. Der
Beleg ist indirekt und trägt trotzdem: Der `HEALTHCHECK` des Containers ruft
`http://127.0.0.1/health`; stünde der lokale Eintrag falsch in der Liste, hätte Symfony
400 geantwortet, der Container hätte als krank gegolten und Coolify hätte zurückgerollt
(BF-116-Muster). Der Rollout ist durchgegangen, `/health` antwortet 200, und
`endlech.lu` **und** `www.endlech.lu` liefern 200 — die Muster stimmen also. Und die
**Anmeldung mit einem echten Konto** kann nur der Betreiber prüfen; Produktionspasswörter
liegen hier nicht vor.

⚠ **Ein Messfehler auf dem Weg, weil er sich wiederholen wird:** Der erste
BF-119-Durchgang lief mit einem Cookie-Jar (`curl -b/-c`) und lieferte 422 — nur kam das
422 vom **stateless CSRF-Schutz**, nicht von der Adressprüfung. Dasselbe Formular ohne
Cookie-Jar antwortet auf eine gültige Adresse mit 302. Erst dieser Vergleich macht die
422 aussagekräftig. **Bei Formularprüfungen auf Produktion gehört immer der Gegenfall
mitgemessen** — sonst belegt ein Statuscode nur, dass irgendetwas abgewiesen wurde.

**2026-09-11 · BF-119 in Arbeit** — B01, B14, B15 auf `building`. Der Rücksprung von
`approved` auf `review` ist die Buchung, die seit dem 2026-09-05 fehlte: Die QA von
Feature `08` hat an diesen drei etwas gefunden, der Rücksprung wurde aber nie vollzogen,
weil der Befund an einem anderen Feature auffiel. ⚠ **Gesetzt auf ausdrückliche Weisung**,
nicht durch einen `sdd-qa`-Lauf — der Befund ist in
`features/08-app-warteliste/qa-report.md` bereits mit Fundstelle und Reproduktion belegt,
eine zweite Prüfung wäre Zeremonie gewesen. Abgenommen wird trotzdem nur von `sdd-qa`.

**2026-09-11 · Statuspflege nach zwei Releases.** `v2026.09.11` (Betreibergesellschaft,
Warteschlangen-Wache) und `v2026.09.11.1` (Sicherheits-Kopfzeilen, BF-123) sind live und
auf Produktion nachgeprüft. Dabei fiel auf, dass 23 Bestandsfeatures auf `approved`
standen, obwohl ihr Code seit `v2026.08.29` ausgeliefert ist — Fall 1 der
Deploy-Ablaufreferenz („war live, auditiert"), bei dem nichts gebaut und nichts
hochgeladen wird, sondern nur der Status nachzieht.

⚠ **Drei davon wären beinahe mitgelaufen.** B01, B14 und B15 tragen mit **BF-119** einen
offenen Befund vom Grad *hoch*, gefunden am 2026-09-05 bei der QA von Feature `08` — also
**nach** ihrer Abnahme. Das Statusmodell sieht dafür den Rücksprung vor, nicht den
Schritt nach vorn; sie bleiben deshalb auf `approved`, bis der Befund einen eigenen
Auftrag bekommen hat. Wer nur auf den Status sieht, hält sie sonst für erledigt.

⚠ **Bei B10, B12 und B24 widerspricht der `qa-report.md` dem Index.** Er trägt noch das
„Production-ready: nein" des ersten Durchlaufs, während der Index den zweiten als
bestanden führt; die Reports wurden nach der Reparatur nicht fortgeschrieben. Das
Fortschreiben gehört zu `sdd-qa`, nicht zu `sdd-deploy` — bis dahin bleibt der Status
stehen. Am Code nachgeprüft ist der schwerste dieser Fälle: **BF-68** (Open Redirect
über `?_locale=`) ist in `_language_switcher.html.twig` behoben und ging mit
`v2026.08.29` hinaus.

**2026-08-23 · BF-04 herausgelöst:** Die fehlenden Betroffenenrechte waren B01
zugerechnet, sind aber keine Reparatur an B01, sondern fehlende Funktionen über drei
Features hinweg. Sie laufen jetzt als reguläres Feature `01` durch die volle Kette.
Damit hat B01 nur noch Befunde mit Grad *mittel* — was nach den Regeln der Kette eine
Auslieferung nicht blockiert.

**2026-08-23 · B01 abgenommen** (dritter QA-Durchlauf): 17 von 20 Kriterien, nur noch
zwei Befunde mit Grad *mittel*. Die Reparatur ist mit **`v2026.08.29`** ausgeliefert;
die Sackgasse ist seither zu. ⚠ **B01 steht trotzdem nicht auf `deployed`** — bei der
QA von Feature `08` kam am 2026-09-05 **BF-119** dazu (*hoch*): `RegistrationType`
prüft im HTML5-Default, eine Adresse wie `../../etc/passwd@example.lu` erzeugt einen
500er und hinterlässt trotzdem eine Zeile. Der Befund ist nach der Abnahme entstanden
und braucht einen eigenen Auftrag.

**2026-08-24 · B02 abgenommen** nach Reparatur: Anmeldung sperrt nach fünf Fehlversuchen,
Abmelden verlangt ein Token. 16 von 17 Kriterien, nur *mittel*/*niedrig* offen.

**2026-08-24 · B03 abgenommen** — der Passkey-Ablauf wurde im echten Browser mit einem
virtuellen WebAuthn-Authenticator (CDP) durchgespielt, inklusive Anmeldung ohne
E-Mail-Eingabe. Ein Befund *mittel* (BF-18), drei Kriterien nicht prüfbar.

**2026-08-26 · Feature `02` aufgenommen und spezifiziert.** Die Zugänglichkeit der Plattform
selbst war nie erfasst — weder „RAWeb" noch „EN 301 549" kam im Projekt vor. Zugesagt wird
WCAG 2.2 AA über den vollen Bestand einschließlich Verwaltung, App-Hülle und Mails.

**2026-08-28 · Feature `03` aufgenommen und spezifiziert.** Vergleichsseiten gegenüber
Google Maps, Wheelmap und TripAdvisor, erreichbar über einen eigenen
Bereich in der Fußzeile. Der Anlass steht seit jeher im PRD („Weder Google Maps noch die
Websites der Häuser beantworten die Fragen, auf die es ankommt“), stand aber nirgends
öffentlich. Die Spec bindet den Ton an die zugesagten Produktprinzipien: jede Aussage über
einen Wettbewerber trägt Quelle und Prüfdatum, und die Abdeckungszeile nennt die eigene,
kleinere Zahl. Der Entwurf steht seit demselben Tag: keine Entität und keine Migration —
Struktur als Aufzählungen unter `App\Comparison\`, Texte in einer eigenen
Übersetzungsdomain `comparison`, Zahlen aus derselben Quelle wie `/open`. Drei der vier
offenen Fragen sind entschieden; **OF-02 (Prüfrhythmus der Wettbewerber-Angaben) bleibt
offen** und ist ein Prozess, kein Entwurf. Der Aufgabenplan brachte zwei Kriterien ans Licht, die es sonst nie gegeben hätte:
OF-01 und OF-03 waren **entschieden, aber ohne AK** — nachgetragen als AK-31 und AK-32.

**Gebaut am selben Tag**, 25 Aufgaben in fünf Ebenen, 590 Tests grün. **Jaccede wurde beim
Bau gestrichen** (OF-05): Die Plattform ist seit dem 2. Juli 2026 nur noch ein statischer
Abzug — Suche und Anmeldung antworten mit 404, die Apps sind aus den Stores. Ein Vergleich
mit einem eingestellten Dienst wäre eine Falschaussage über einen fremden Verein. Damit
nennt AK-03 einen Slug zu viel; die drei übrigen Vergleiche sind vollständig belegt
(54 Merkmalszeilen, 18 Primärquellen mit Prüfdatum).

**2026-08-29 · QA von `03`:** 31 von 32 Kriterien bestanden, alle sieben Randfälle belegt,
der Angriffsdurchlauf ohne Fund. **Blockierend ist BF-77:** Bei 320 px scrollen die drei
Vergleichsseiten waagerecht (`scrollX=212`) — die Merkmalstabelle ist mit ihren
erklärenden Halbsätzen 525 px breit, wo die Bestandstabelle auf `/partner` mit 324 px
noch passt. Dazu zwei mittlere Befunde (BF-78: Gruppen- und Bewertungsnamen fallen durch
jeden Prüflauf; BF-79: zwei gleichnamige Landmarks). Weiter mit `/sdd-build 03`.

**2026-08-29 · Release v2026.08.29 ist live.** Der erste Deploy seit dem 9. August — er
brachte sieben Wochen Arbeit auf einmal: Feature `03`, Feature `02`, Feature `01` und alle
72 Befunde der Rückerfassung. **Zehn Migrationen** liefen mit, darunter fünf neue Tabellen
(`partner_waitlist_entry`, `organisation_waitlist_entry`, `finance_entry`,
`metric_snapshot`, `webauthn_credential`).

Auf Produktion nachgeprüft: alle fünf neuen Adressen antworten mit 200, die Fußzeile führt
den Bereich „Vergleiche", die Abdeckungszeile zeigt **3 Lokale** — die echte Zahl, identisch
mit `/open.json` —, `/de/open`, `/de/partner` und `/de/organisationen` laufen (Beleg dafür,
dass die Migrationen durch sind), unbekannte Slugs ergeben 404 ohne Stacktrace, keine
Fixture-Namen in der Restaurantliste, das Anmelde-Rate-Limit greift („Zu viele
fehlgeschlagene Anmeldeversuche"), 0 Konsolenfehler, keine waagerechte Scrollleiste bei
375 px.

**2026-08-29 · Release v2026.08.29.1 ist live.** Nachtrag desselben Tages, ausgelöst durch
zwei Sentry-Befunde am Rand des vorherigen Deploys: **ENDLECH-5** (das Auslieferungsfenster
lieferte 500er — jetzt Wartungsseite mit 503 und `Retry-After`), **ENDLECH-6** (ein
Passkey-Submit ohne Assertion endete in einer nackten Fehlerseite — betrifft `B03`) und die
Vorbereitung des Messenger-Workers in `deploy.sh`. **Keine Migration**, deshalb keine
Sicherung nötig.

Auf Produktion nachgeprüft: Die Fußzeile zeigt `v2026.08.29.1` — der Beleg, dass der neue
Container läuft und das Wartungsflag abgeräumt ist. `/de/login`, `/de/restaurants` und
`/open.json` antworten mit 200, `open.json` führt die echten 3 Lokale. ENDLECH-6 direkt
belegt: Ein POST auf `/de/login` mit leerem `_assertion` ergibt **302** statt der 400 von
vorher, ebenso mit unbrauchbarem JSON; der Scanner-Fall ohne Felder bleibt korrekt **400**
und ist seit diesem Release aus Sentry ausgenommen. `maintenance.html` wird ausgeliefert,
keine Fixture-Namen in der Restaurantliste. 614 Tests grün, Prod-Container baut fehlerfrei.

Das Rate-Limit wurde **nicht** erneut gegen Produktion gefahren — es ist beim vorherigen
Release belegt, durch Tests abgedeckt, und ein Nachweis hier hätte die eigene Adresse für
eine Stunde gesperrt.

⚠ Offen aus dem Deploy-Protokoll: `APP_API_BASE_URL` steht weiterhin nicht in der
`.env.local` (BF-29) — die API baut ihre Bild-URLs aus dem Host-Header. Der Deploy warnt
bei jedem Lauf.

⚠ **Der Messenger-Worker ist vorbereitet, aber nicht in Betrieb.** `deploy.sh` hält jetzt
`var/worker.lock`, bevor der Arbeitsbaum wechselt; solange keine Sperrdatei existiert,
überspringt es den Block. Die Umstellung von `MESSENGER_TRANSPORT_DSN=sync://` auf die
Queue braucht erst den Cron (README → *Messenger worker*) und darf **nicht** vorher
erfolgen.

⚠ **Buchführung:** 23 Bestandsfeatures stehen auf `approved`, obwohl ihre Reparaturen mit
v2026.08.29 live gingen. Nur `B03` ist hier auf `deployed` gezogen, weil sein Fix Teil
dieses Releases war und auf Produktion belegt wurde. Der Rest gehört in einem eigenen
Durchgang nachgeführt — pauschal umzuschreiben, was nicht einzeln nachgeprüft wurde, wäre
eine Behauptung statt eines Nachweises.

⚠ **Das Inventar ist an einer Stelle überholt:** Feature `01` steht auf `roadmap`, sein
Code ist aber seit diesem Release live (Commit „Feature 01: Betroffenenrechte — die
Sackgasse ist zu"). Das gehört über `/sdd-erfassen` oder eine QA nachgezogen — hier nicht
selbst geändert, weil unklar ist, ob der Umfang der Spec entspricht.

Nächster Schritt: `/sdd-erfassen B25`. Die Reparaturen von B01, B02, B04 und B23 warten auf
`/sdd-deploy`; das neue Feature `01` beginnt mit `/sdd-spec 01`, `02` ist fünfmal geprüft und
abgenommen (`approved`) — alle vier Befunde behoben, 53/60 belegt, weiter mit `/sdd-deploy 02`
(UA-01 und die letzten Testdaten-/JS-/Mail-Prüfungen sind Vorbedingung für den Konformitätsgrad).
⚠ **Reihenfolge:** erst die offenen Reparaturen ausliefern, dann `02` bauen — es fasst breit in
dieselben Templates.

**2026-08-29 · Feature `04` aufgenommen und spezifiziert.** Wartelisten- und
Konto-Adressen sollen als Kontakte nach Brevo, damit sich überhaupt eine Kampagne
verschicken lässt — der Anlass steht als Risiko 4 im PRD („Wer sich im August einträgt
und im Februar noch nichts gehört hat, ist als Interessent verloren"). Brevo ist heute
nur Versandweg für die einzelne Nachricht; danach hält es einen **Bestand** zu einem
anderen Zweck. Deshalb hängt die Spec an drei Vorbedingungen, die keine Funktion sind:
`docs/datenschutz.md` **existiert nicht** und muss mit dem AV-Vertrag angelegt werden,
der Datenschutzabschnitt auf `/legal` nennt Brevo nicht als Werbeempfänger, und die
Löschkaskade aus Feature `01` (Widerruf, Kontolöschung) muss den Brevo-Kontakt
mitnehmen — sonst überlebt eine Adresse bei einem Dritten die Löschung, der sie lokal
zum Opfer fiel. Einwilligung über eine eigene, nicht vorangehakte Checkbox; der
Bestand geht mit, aber nur **bestätigte** Wartelisten-Einträge und mit
Herkunftshinweis in der ersten Kampagne. Sechs offene Fragen, darunter die
Datenschutzstufe des Projekts, die das PRD nie festgelegt hat.

**Entwurf am selben Tag.** Tragender Gedanke: **kein Anfrage-Ablauf spricht mit Brevo.**
Die Einwilligung erzeugt eine Zeile in einem Auftragsbuch (`marketing_contact`), ein
Cron-Befehl trägt sie nach Brevo. Grund ist BF-48 — Produktion läuft mit `sync://` und
ohne Worker, eine „asynchrone" Messenger-Nachricht liefe dort **synchron im Request**
und hinge die Anmeldung an einen fremden Dienst. Die Tabelle hat bewusst **keinen
Fremdschlüssel** auf die Quellen: Der Widerruf löscht den Wartelisten-Eintrag, und ein
Auftrag, der an ihm hängt, verschwände mit ihm — der Kontakt bliebe für immer in Brevo.
48 von 48 Kriterien abgedeckt, vier davon ausdrücklich **nicht durch Code** (die
Datenschutzerklärung, der AV-Vertrag, der Text der ersten Kampagne und die Reihenfolge).

⚠ **`04` hängt an einem ungeklärten Stand von `01`.** Beim Entwurf am Code nachgeprüft:
`PasswordResetController`, `AccountDeleter`, `WaitlistConfirmationService::revoke()` und
die Limiter `password_reset`/`account_export` **existieren** — Feature `01` ist gebaut
und live. Das Inventar führt es dennoch als `roadmap`; die Zeile gehört nachgeführt.
Für `04` heißt das: Die Löschkaskade greift an drei belegten Stellen, nicht an
vermuteten.

**Aufgabenplan am selben Tag.** 39 Aufgaben in fünf Ebenen. Zwei Entscheidungen prägen
die Reihenfolge: Die **Übersetzungsschlüssel stehen in Ebene 1**, nicht im Feinschliff —
`CatalogueCompletenessTest` scannt auch `src/Form/`, ein Formularlabel ohne Katalogeintrag
färbt die Suite drei Ebenen früher rot. Und das **Anlegen der fünf Kontaktattribute im
Brevo-Konto ist eine eigene Aufgabe**, weil Brevo unbekannte Attribute stillschweigend
verwirft: Ohne diesen Schritt meldet der Sync Erfolg und überträgt nur die nackte Adresse.
46 der 48 Kriterien tragen eine Aufgabe; AK-41 (Uploads) und AK-42 (Kosten je Aufruf) sind
Negativkriterien und bleiben ausdrücklich ohne — sie werden in der QA als *Abwesenheit*
nachgewiesen.

**Gebaut am selben Tag, 37 von 39 Aufgaben.** 621 Tests grün. Zwei Aufgaben bleiben
offen, beide brauchen eine Betreiberentscheidung: **T08** (die fünf Attribute im
Brevo-Konto anlegen — ein Eingriff in ein Produktivkonto, nicht ohne Zustimmung) und
**T39** (die Freigabe-Sperre, die erst fällt, wenn der AV-Vertrag geprüft und OF-01
beantwortet ist). Drei Befunde aus dem Bau: Der Entwurf beschrieb `POST /contacts` als
Upsert-Weg — **der kennt kein `identifierType`**, eine Adressänderung hätte dort einen
zweiten Kontakt erzeugt (jetzt zweistufig: `PUT` über `ext_id`, bei 404 anlegen). Die
Annahme im Plan, es gebe keine Asset-Änderung, war falsch — **Tailwind scannt Templates**,
die neue Admin-Spalte brachte `lg:table-cell` mit und verlangte einen Neubau. Und
`lint:container` ist in diesem Projekt **vorbestehend rot** (Webauthn-Alias-Altlast) und
taugt nicht als Ebenen-Gate; `cache:warmup` trat an seine Stelle.

**QA am selben Tag: 41 von 48 bestanden, nicht abgenommen.** Drei Kriterien sind
durchgefallen, vier nicht prüfbar. Die zwei kritischen Befunde treffen genau die Zusagen,
um derentwillen dieses Feature einen so langen Datenschutzteil hat: **BF-83** — ein
gewöhnlicher Verwaltungs-Statuswechsel befördert eine nie per Double-Opt-In bestätigte
Adresse nach Brevo, weil der Block, der `confirmedAt` nachsetzt, vor dem Registry-Aufruf
steht. **BF-84** — bei zwei Quellen mit derselben Adresse löscht der Widerruf *einer* den
Kontakt der *anderen*, und Brevos `contactDeleted`-Echo der eigenen Löschung tilgt
anschließend die Einwilligung an allen Quellen; ein Nachweis nach Art. 7 Abs. 1
verschwindet, den niemand widerrufen hat. Dazu **BF-86** (hoch): Eine fehlgeschlagene
Übertragung wird nie wieder aufgegriffen — `findOpenForSync()` fragt `FAILED` nicht ab,
während der Kommentar im Enum das Gegenteil behauptet.

Die vier nicht prüfbaren Kriterien hängen alle daran, dass das Brevo-Konto nicht
eingerichtet ist (T08). Neu: 43 Tests, davon fünf zunächst absichtlich rot — die
Reproduktionen.

**Reparatur am selben Tag: BF-83 bis BF-87 behoben, 664 Tests grün.** Die beiden
kritischen Befunde hatten dieselbe Bauart: zwei für sich richtige Stellen, deren
Zusammenspiel die Zusage bricht. BF-83 — der `confirmedAt`-Backfill (ein gewolltes
Bestandsmuster) entwertete die Prüfung der Registry (ein korrekter Vertrag); jetzt wird
der Bestätigungsstand **vor** dem Backfill festgehalten. BF-84 — „eine Zeile je Adresse"
löst EC-01 beim Eintragen und kippte beim Austragen; `scheduleRemoval()` kennt nun die
auslösende Quelle und schreibt die Zeile auf eine verbleibende um, statt zu löschen. Dazu
kam das Echo der eigenen Löschung: `contactDeleted` entwertet die Einwilligung an der
Quelle nicht mehr. **Offen bleiben BF-88** (AV-Vertrag, hängt an OF-01) und **OF-09**
(echte Nebenläufigkeit — der belegte Fall ist behoben, zwei parallele Requests
kollidieren weiterhin).

**Zweiter QA-Durchlauf am selben Tag: 42/48, weiterhin nicht production-ready.** Fünf
Reparaturen halten der Gegenprobe stand; die Löschsemantik wurde über eine Zustandsmatrix
in beiden Reihenfolgen geprüft — kein Kontakt bleibt bei Brevo stehen, wenn alle Quellen
weg sind. **BF-83 war jedoch nur zur Hälfte behoben:** Die Reparatur zog die Prüfung vor
den `confirmedAt`-Backfill, damit ist der *erste* Statuswechsel sauber — der *zweite*
findet das nachgesetzte Feld vor und trägt die nie bestätigte Adresse doch ein. Derselbe
Weg steht dem Bestandsimport offen, der den Eintrag dabei selbst als „Unbestätigt"
anzeigt. Fortgeführt als **BF-89** (kritisch), unabhängig durch Messung und
`code-reviewer` bestätigt. Daraus ein neues projektweites Muster: *Wenn ein Feld zwei
Bedeutungen trägt, ist jede Reparatur an der Reihenfolge ein Aufschub.*

**BF-89 am selben Tag behoben — diesmal an der Ursache.** Die Entwurfsfrage wurde zuerst
beantwortet, und die naheliegende Antwort trug nicht: Der `confirmationToken` bleibt nach
einer Bestätigung absichtlich stehen und unterscheidet die beiden Fälle deshalb **nicht**.
Es gab kein Merkmal. Eingeführt wurde **`selfConfirmedAt`** an beiden Wartelisten
(Migration `Version20260829170000`), gesetzt ausschließlich von `confirm()`; der
Verwaltungs-Backfill setzt weiterhin nur `confirmedAt`. Registry, `aktiveQuellen()` und
die Auswahlregel des Bestandsimports fragen jetzt `hasSelfConfirmed()`, der Vorabfilter in
`applyStatus()` ist entfallen. Auch die Kehrseite ist zu: Ein Nutzer, dessen Eintrag der
Admin weitergesetzt hat, kann seinen Bestätigungslink noch einlösen. Die Datenmigration
setzt `self_confirmed_at = confirmed_at` für den Bestand — vertretbar, weil vorher
gemessen **0 Einträge** eine Werbe-Einwilligung tragen. 674 Tests grün.

**Dritter QA-Durchlauf: 43/48 — AK-05 hält erstmals auf allen drei Wegen.** Fünf
aufeinanderfolgende Statuswechsel an einem nie bestätigten Eintrag erzeugen 0 Kontakte,
der Bestandsimport listet ihn nicht, der echte Link trägt ein. Die Migrationsannahme ist
auf Produktion **strukturell** sicher, nicht nur gemessen: Beide Migrationen gehen
zusammen live, und `marketing_consent_at` entsteht erst in der früheren.

**Die Reparatur führte dabei BF-91 ein** (hoch): `WaitlistConfirmationService::confirm()`
stieg bei einem verwaltungsseitig bestätigten Eintrag früher mit „bereits bestätigt" aus.
Das musste weg — es verschluckte echte Bestätigungen —, aber damit wird
`Entity::confirm()` in einer Lage erreicht, für die es nie geschrieben war: Es setzt auch
den **Status**, und ein gewonnener Kunde fällt auf „bestätigt" zurück (gemessen:
`converted` → `confirmed`, Fenster 7 Tage). **Der Rückfall bleibt nicht lokal:** Er
wandert über `recordWaitlistEntry()` bis nach Brevo (`FUNNEL_STATUS = confirmed`), womit
eine Kampagne den gewonnenen Kunden wieder erreicht — **AK-08 fällt durch**. Dazu bekommt
das Team erneut eine „Neue Anmeldung"-Meldung. Daraus das zweite Muster dieses Features:
*Wer eine Abbruchbedingung entfernt, prüft, was dahinter liegt.* Zusätzlich **BF-92**
(niedrig): `docs/data-model.md` führt Feature 04 überhaupt nicht — weder die neue Tabelle
noch eine der vier neuen Spalten.

**2026-08-30 · BF-91 und BF-92 behoben.** `confirm()` setzt den Status **nur noch aus
`PENDING` heraus** — ein fortgeschrittener Vertriebsstand ist die jüngere Information —,
und beide Bestätigungs-Controller merken sich vor dem Aufruf, ob der Vorgang beim Team
überhaupt neu war. Der dritte Effekt (`FUNNEL_STATUS`) löst sich damit von selbst.
Gegenprobe: Eintrag auf `converted` behält seinen Stand, 0 Team-Meldungen,
`FUNNEL_STATUS=converted`, Selbstbestätigung trotzdem festgehalten; der Normalfall
unberührt. `docs/data-model.md` führt jetzt die Entity, alle vier Spalten, beide Enums
und beide Migrationen. **Dabei ein vorbestehender Rückstand sichtbar geworden:** Die
Migrations-Historie listete 26 Einträge bei 34 Dateien — sechs aus Feature `01`/`02`
fehlen. Sie wurden als Lücke vermerkt und **nicht** nachgetragen; fremde Features
gehören gegen den Code geprüft, nicht abgeschrieben. 677 Tests grün.

**2026-08-30 · Vierter QA-Durchlauf: 43/48 und der erste ohne neuen Befund** — damit
`approved`. Geprüft wurde diesmal nicht der Fall, um den es gerade ging, sondern die
**vollständige Zustandsmatrix** von `confirm()`: alle sechs Ausgangszustände, jeweils bis
in das Brevo-Attribut, und **beide** Wartelisten. Dabei fiel eine Lücke der eigenen
Prüfung auf: Die ersten drei Durchläufe hatten fast alles am Partner-Weg gemessen, obwohl
`confirm()` in beiden Entities getrennt steht. Der Organisations-Weg ist jetzt einzeln
belegt und als Test festgehalten. 681 Tests grün.

⚠ **Auslieferbar heißt hier nicht betriebsbereit.** Vier Kriterien (AK-07, AK-10, AK-24,
AK-27) bleiben unprüfbar, solange das Brevo-Konto nicht eingerichtet ist (**T08**), und
**BF-88** (AV-Vertrag, hängt an OF-01) ist offen. Der Code darf raus — ohne Schlüssel ist
die Funktion still aus —, aber die **Freigabe-Sperre T39** hält den ersten echten Lauf
auf, bis beides steht. Nächster Schritt: `/sdd-deploy 04`.

**2026-08-30 · Feature `05` aufgenommen und spezifiziert.** Ein Presse-Kit stand nirgends
im Inventar — wer heute über die Plattform schreiben will, findet keinen freigegebenen
Beschreibungstext, kein brauchbares Logo und keinen Namen eines Verantwortlichen. Die Spec
setzt eine eigene Seite `/presse` an (Verweisblock auf `/about`), mit Boilerplate in drei
Längen, Faktenblatt aus derselben Quelle wie `/open`, einem Bildpaket, Person und Zitaten,
Meldungen und dem Kontakt `support@endlech.lu`.

⚠ **Drei Vorbedingungen sind keine Funktion und blockieren die Auslieferung:** Die
**Vektormarken existieren nicht** (es gibt nur `logo.png` mit 10000 × 7664 px — ein
Rasterlogo taugt im Zeitungsdruck nichts), **`support@endlech.lu` gibt es im Projekt
nicht**, und die **Betreiberangaben müssen erst feststehen**. Letzteres zieht `/legal` mit:
Das Impressum nennt heute nur „Endlech.lu, Luxemburg" und genügt damit weder Art. 11 der
luxemburgischen E-Commerce-Regelung noch dem Presserecht.

Zwei Entscheidungen sind bewusst und nicht umkehrbar, sobald das Material verbreitet ist:
Veröffentlicht werden die **Privatanschrift** des Betreibers und die **Gesundheitsangabe**
aus der Gründervita (SMA2) — beide stehen heute schon öffentlich, werden hier aber gezielt
zur Weiterverbreitung freigegeben. Damit steht **OF-01 aus `docs/datenschutz.md` (die
Datenschutzstufe des Projekts) erneut auf der Tagesordnung**; die bisherige Annahme Stufe B
trägt eine besondere Kategorie nach Art. 9 nicht ohne Weiteres. Nächster Schritt:
`/sdd-architektur 05`.

**Entwurf am selben Tag.** Aufbau wie Feature `03`: Struktur als unveränderliche
Datenstrukturen unter `App\Press\`, Texte in einer eigenen Übersetzungsdomain `press`,
Zahlen aus derselben Quelle wie `/open`. Keine Entität, keine Migration. Zwei
Entscheidungen tragen den Entwurf: Die **Betreiberangaben stehen als Parameter** und
werden von `/presse` und `/legal` aus derselben Stelle gelesen — vier Katalogeinträge
wären vier Stellen, an denen eine Anschrift auseinanderlaufen kann, und der Katalogtest
prüft Vollständigkeit, nicht Gleichheit. Und das **Materialpaket erzeugt ein
Konsolenbefehl** aus derselben Liste, aus der die Seite ihre Vorschauen baut; ein Prüflauf
öffnet die committete Datei und vergleicht sie damit (OF-07 entschieden). 44 von 44
Kriterien abgedeckt, zwei davon ausdrücklich **nicht durch Code** (AK-29: die Presseadresse
nimmt Post an; AK-41: ein Beitrag entsteht ohne Rückfrage).

**Zwei Kriterien kamen beim Entwurf dazu** (AK-43, AK-44): Kurzbeschreibung und kanonische
Adresse. Die Twig-Blöcke dafür stehen seit Feature `03` leer bereit und wären eine Zeile —
aber ohne Kriterium füllt sie niemand, prüft sie niemand, und der nächste Umbau entfernt
sie unbemerkt. Bei einer Seite, deren Zweck über eine Suchmaschine läuft, wäre das die
teuerste Auslassung. Damit sind es **44 Kriterien**, alle abgedeckt.

⚠ **Drei Funde beim Entwerfen, die sonst erst beim Bauen aufgefallen wären:**
**(1)** `ext-zip` fehlt in der CI-Erweiterungsliste (`.github/workflows/ci.yml:38`) — der
Paket-Prüflauf würde dort mit einer Meldung über eine unbekannte Klasse rot, die wie ein
Codefehler aussieht. **(2)** Der Service Worker cacht Bilder cache-first: Eine ersetzte
Logo-Vorschau bliebe im Browser wiederkehrender Besucher alt, während das Paket (das
strukturell nie gecacht wird) bereits neu ist — AK-17 bricht dann dort, wo kein Prüflauf
hinsieht. Regel: Wer eine Datei in `public/presse/` ersetzt, erhöht `CACHE_VERSION`.
**(3)** Das vorhandene Gründerporträt ist 2048 × 1365 px und damit drucktauglich — es
braucht **keine** zweite Datei fürs Presse-Kit, die beim nächsten Bildwechsel
auseinanderfiele.

**Aufgabenplan am selben Tag.** 37 Aufgaben in fünf Ebenen, keine Migration. Drei
Entscheidungen prägen die Reihenfolge: Die **Übersetzungsdomain `press` steht in Ebene 1**
— dieselbe Lehre wie bei Feature `04`, ein Katalogeintrag, der erst beim Feinschliff
entsteht, färbt den Prüflauf drei Ebenen früher rot. Die **funktionalen Läufe stehen am
Ende von Ebene 4**, nicht in Ebene 3: Sie rendern die Seite, und ohne Vorlagen prüften sie
eine Fehlerseite (bei `03` lagen sie in Ebene 3 und standen bis Ebene 4 rot). Und
**`ext-zip` ist eine eigene Aufgabe** (T06), weil die CI die Erweiterung heute nicht
installiert — ohne sie bricht der Paket-Prüflauf auf dem Runner mit einer Meldung ab, die
wie ein Codefehler aussieht.

43 der 44 Kriterien tragen eine Aufgabe. **AK-41 trägt bewusst keine**: „Ein Beitrag
entsteht allein mit `/presse`" prüft das Zusammenspiel aller anderen Kriterien und lässt
sich nicht bauen, nur abnehmen — Handprüfung in der QA, wie AK-29, dessen Nachweis eine
Testmail ist. Nächster Schritt: `/sdd-build 05` — **aber erst, wenn VB-01 bis VB-03
stehen**: ohne Vektormarken entsteht ein leeres Paket, ohne gelesenes Postfach nennt die
Seite eine tote Adresse, ohne Betreiberangaben tragen Impressum und Faktenblatt denselben
Platzhalter.

**2026-08-30 · Befund an der App-Hülle, herausgelöst aus Feature `05`.** Der Selbsttest
des Presse-Kits fand einen Überlauf, den keine bisherige Prüfung finden konnte: **Die
Kopfzeile lässt die Seite zwischen 768 px und 1000 px waagerecht scrollen** — abgemeldet
+36 px bei 768 px, **angemeldet +81 px und bis unter 1000 px hinauf**. Ursache ist der
`md:`-Umbruchpunkt in `base.html.twig`: Ab genau 768 px erscheinen Hauptnavigation
(416 px) und Kontobereich, bevor Platz dafür ist. Betrifft **jede Seite**, nachgemessen
auf `/about`, `/vergleich`, `/open` und `/partner`.

⚠ **Richtigstellung vom selben Tag:** Der Befund war **nicht neu**. Er steht seit der QA
von Feature `02` als **BF-80** in `features/befunde.md` — der Baubericht behauptete das
Gegenteil, und das war falsch. Der Ertrag der Messung bleibt: **BF-80 kannte den
angemeldeten Fall nicht**, und dort ist der Überlauf doppelt so groß und reicht bis unter
1000 px. BF-80 ist ergänzt statt verdoppelt; die vollständige Messreihe steht als
**Bekannte Lücke 7** in `docs/app-shell.md`. Übersehen wurde er zweimal aus demselben
Grund: Die Kriterien von `02`, `03` und `05` nennen 320 px, die QA von `03` zusätzlich
375 px — unterhalb von `md:` ist die Navigation ausgeblendet. **Nicht behoben:** Der Umbruchpunkt von `md:` auf
`lg:` zu ziehen oder die Kopfzeile umbrechen zu lassen ist eine Entwurfsentscheidung an
der App-Hülle und gehörte in kein Feature nebenbei hinein. Der Befund hat heute **kein
Feature-Zuhause** — er trifft die Hülle, die B25 nur für die Bottom-Navigation abdeckt.

**2026-08-30 · QA von `05`: 31 von 44 bestanden, nicht abgenommen.** Der schwerste Befund
entstand erst, als die Prüfung den **Regelfall herstellte**, statt ihn abzuwarten:
**Sobald das Materialpaket existiert, antwortet `/presse` in allen vier Sprachen mit
HTTP 500** (BF-97, kritisch). `_material.html.twig:44` ruft `package.publicPath` — auf
`PressPackage` ist der Pfad eine Klassenkonstante, und Twig löst `object.attr` nie über
eine Konstante auf. Verborgen blieb das, weil die Umgebung kein Paket hat: Der einzige
Lauf, der den Abschnitt anfasst, verzweigt an `PressPackage::exists()` und prüfte nur den
Ersatzzweig. **Der Regelfall des Features lag in keinem einzigen Test.** Daraus ein neues
projektweites Muster: *Ein Ast, der nie ausgeführt wird, ist keine Abdeckung — er sieht
nur so aus.*

Dazu **BF-98** (mittel): Zusammengesetzte Übersetzungsschlüssel fallen durch beide
Prüfläufe — entfernt man einen aus allen vier Katalogen, bleibt die Suite grün und die
Seite zeigt den rohen Schlüssel. Und drei Befunde ohne Codeanteil (BF-93 bis BF-96), die
sämtlich an den drei Vorbedingungen hängen.

Der **Angriffsdurchlauf blieb ohne Fund**: keine fremde Ressource, keine Reflexion von
Eingaben, 405 auf allen Schreibwegen, keine Personendaten in Protokollen, kein Geheimnis
im Quelltext; axe-core meldet in allen vier Sprachfassungen null Verstöße. Zwei neue
Prüfläufe, davon einer absichtlich rot als Befund-Nachweis. **Reihenfolge für die
Reparatur: erst BF-97, dann VB-01** — sonst macht das Ablegen der Marken die Seite kaputt
statt fertig. Nächster Schritt: `/sdd-build 05`.

**2026-08-30 · BF-97 und BF-98 behoben.** Die Reparatur des kritischen Befunds ist eine
Methode: `PressPackage::publicPath()`. Gegen die Reproduktion aus dem Testbericht geprüft —
mit angelegtem Paket antworten alle vier Sprachfassungen mit **200**, der Knopf liest sich
„Presse-Paket herunterladen (ZIP · 244 kB)". **Beim Beheben fiel ein Fehler im
Befund-Nachweis selbst auf:** Sein `tearDown()` rief `parent::tearDown()` nicht, der Kernel
blieb zwischen den Testmethoden gebootet, und die Folgefehler sahen aus wie ein zweiter
Anwendungsfehler. BF-98 ist über vierzehn nachgetragene Schlüssel geschlossen; **beide
Mutationsproben wiederholt** — Entfernen aus allen vier Katalogen färbt den Lauf jetzt rot,
vorher blieb er grün. 741 Tests, kein roter Lauf mehr.

**Nicht repariert, weil ohne Codeanteil:** BF-93 (Betreiberangaben, VB-03), BF-94
(Vektormarken, VB-01), BF-96 (Fotocredit, OF-05). BF-95 wartet auf die Entscheidung zu
OF-09. ⚠ **Reihenfolge bleibt: erst BF-97 ausliefern, dann VB-01** — jetzt erfüllt.

**2026-08-30 · Zweiter QA-Durchlauf von `05`: 37 von 44, kein neuer Befund.** Beide
Reparaturen halten. Der Ertrag ist eine Methode, die aus dem Muster des ersten Durchlaufs
folgt: **den Zustand herstellen, statt auf ihn zu warten.** Vier SVG-Platzhalter abgelegt,
`app:press:package` laufen lassen — damit lief die Materialmechanik zum ersten Mal
vollständig durch: sechs Dateien im Paket, alle vier Sprachabschnitte in der
Bedingungsdatei, fünf Vorschauen ohne eine fehlgeschlagene Anfrage, ein gültiges ZIP über
HTTP, und `PressPackageTest` lief **durch statt zu überspringen** (10 statt 13
übersprungene Tests). **Sechs vormals offene Kriterien sind damit belegt**; die Artefakte
wurden restlos entfernt.

Damit gilt eine ausgesprochene Regel für solche Belege: *Ein Kriterium über die Mechanik
ist bestanden, wenn die Mechanik ausgeführt wurde und hielt; ein Kriterium über den Inhalt
des Materials bleibt offen, bis das Material existiert.* **AK-18 bleibt deshalb offen** —
ob das Paket die Wort-Bildmarke enthält, beantwortet kein grauer Platzhalter.

⚠ **Nächster Schritt ist ausnahmsweise nicht `/sdd-build`.** Von den vier offenen Befunden
hat keiner einen Softwareanteil: Es fehlen die Vektormarken (VB-01), die Betreiberangaben
(VB-03), der Fotocredit (OF-05) und das Postfach (VB-02); BF-95 wartet auf die Entscheidung
zu OF-09. Danach genügt ein kurzer dritter Durchlauf über die sieben betroffenen Kriterien.

**2026-08-30 · VB-01 erfüllt: Die vier Markendateien liegen vor.** Kein Nachbau von Hand —
`public/images/logo.png` wurde mit potrace in zwei Durchgängen nachgezeichnet (Silhouette
über den Alphakanal, Glyphe über die weißen Bildpunkte) und die Abweichung gegen das
Original **gemessen: 0,244 %**, also nur Kantenglättung. Farben aus der Quelldatei
(`#01b6ed` / `#ffffff`), Schriftzug und seine beiden Farbfassungen aus
`templates/base.html.twig`. `make press-kit` erzeugt daraus ein Paket aus sechs Dateien;
die Seite zeigt fünf Vorschauen ohne fehlgeschlagene Anfrage, axe meldet in allen vier
Sprachen null Verstöße, und die Suite meldet **10 statt 13 übersprungene Tests**.

⚠ **Zwei Funde, die erst mit echtem Material sichtbar wurden.** (1) **Die Bilddatei zeigt
ein „ND"-Monogramm** — nicht „Endlech.lu". Dieselbe Datei steckt in der Kopfzeile und über
`bin/generate-pwa-icons.sh` in **allen elf App-Icons**. Auf Nachfrage bestätigt, dass es
die Marke ist; als Beobachtung festgehalten, weil ein Presse-Kit die Marke verbreitet.
(2) **Zwei verschiedene Cyan-Töne** — Fläche `#01b6ed`, Nutzungsbedingungen und Schriftzug
`#0891b2`. Als **OF-11** in der Spec vermerkt, nicht nebenbei vereinheitlicht.

⚠ **Der Schriftzug in den beiden Wort-Bildmarken ist `<text>`, nicht in Pfade
umgewandelt.** Ohne die Schrift auf dem Zielsystem ersetzt der Betrachter sie. Vor der
Freigabe in Illustrator oder Affinity einmal outlinen — steht als Kommentar in beiden
Dateien.

**2026-08-30 · Dritter QA-Durchlauf von `05`: 42 von 44 — abgenommen.** Alle drei
Vorbedingungen sind erfüllt, fünf Kriterien wechselten von offen auf bestanden, und **kein
Prüflauf dieses Features überspringt mehr** (die zehn Übersprungenen der Suite stammen aus
anderen Features). 741 Tests grün, axe null Verstöße in vier Sprachen, Angriffsdurchlauf
ohne Fund — einschließlich der neuen Angriffsfläche: vier SVG von derselben Herkunft, ohne
`<script>`, `onload` oder `foreignObject`.

⚠ **AK-11 bleibt durchgefallen — als Entscheidung, nicht als Mangel.** Es wird keine
Anschrift veröffentlicht (OF-04), damit kann „Betreiber mit vollständiger Anschrift" nicht
bestehen. Das Impressum zitiert § 5 TMG / Art. 11 und erfüllt beides weiterhin nicht;
dieses Feature hat den Zustand sichtbar gemacht, nicht verursacht. **Ob das Kriterium
gestrichen oder zurückgenommen wird, gehört in die Spec und braucht Michaels Zustimmung.**

Offen bleiben **BF-95** (wartet auf OF-09) und neu **BF-99** (mittel): Der Schriftzug der
Wort-Bildmarken ist noch `<text>` statt Pfad — einmal outlinen, dann `make press-kit`
erneut und `CACHE_VERSION` erhöhen. **AK-26** bleibt unprüfbar, solange keine
Pressemitteilung existiert (OF-06). Nächster Schritt: `/sdd-deploy 05`.

**2026-08-30 · Release v2026.08.30 ist live.** Zwei Features auf einmal: `05` (Presse-Kit)
und `04` (Marketing-Kontakte in Brevo), dazu die Fußzeilen-Adresse. **Zwei Migrationen**
liefen mit, beide additiv (`marketing_contact`, `marketing_consent_at`, `self_confirmed_at`).
Der Betreiber hat vorher gesichert; `BREVO_API_KEY` ist auf dem Server leer, damit ist
Feature 04 still aus, bis T08 und BF-88 stehen.

Auf Produktion nachgeprüft: Fußzeile zeigt **v2026.08.30** (Beleg, dass der neue Container
läuft), `/presse` in allen vier Sprachen 200, das Paket lädt (1 097 194 Bytes, gültiges ZIP,
sechs Einträge, kein defekter), alle vier Marken als `image/svg+xml`, das Faktenblatt zeigt
**3 / 3 / 2 — identisch mit `/open.json`**, die Fußzeile nennt `support@endlech.lu`, das
Impressum trägt erstmals einen Namen, die Einwilligungs-Checkbox von Feature 04 rendert
(Beleg, dass die Migrationen durch sind), unbekannte Adressen ergeben 404 ohne Stacktrace,
keine Testdaten in der Restaurantliste.

⚠ **Ein kritischer Befund direkt nach dem Deploy: BF-100.** Der sprachfreie Kurzlink
`/presse` läuft in eine endlose Weiterleitungsschleife — das neue Verzeichnis
`public/presse/` trägt denselben Namen wie die Route, und Apaches `mod_dir` schickt
`/presse` auf `/presse/`, während Symfony zurückschickt. **Lokal unsichtbar**, weil der
Entwicklungsserver kein `mod_dir` hat. Feature `05` steht deshalb wieder auf `review`;
der Rest des Releases ist unberührt. Weiter mit `/sdd-build 05`.

**2026-08-30 · BF-100 behoben.** Zwei Teile, und der zweite ist der, den man übersieht:
Das Verzeichnis heißt jetzt `public/presse-kit/` — **und** eine einzige Route matcht
`/presse` wie `/presse/` exakt (`path: /presse{trailing_slash}`). Ohne den zweiten Teil
hätte die Reparatur die Schleife nur für neue Besucher gelöst: Der Sprung von `mod_dir`
war ein **301**, den Browser dauerhaft behalten. Zwei getrennte Routen genügen dafür
nicht — gemessen: Die zuerst definierte zieht ihre Trailing-Slash-Regel, bevor die zweite
geprüft wird, und je nach Reihenfolge bleibt ein 301 auf der einen oder anderen Form
stehen. Jetzt gehen beide **direkt mit 302** auf die Sprachfassung.

Neu: `RouteDirectoryCollisionTest` prüft **die Ursache statt des Verhaltens** — kein
Verzeichnis unter `public/` darf so heißen wie eine Route. Zweimal gegengeprüft: Legt man
`public/presse/` an, wird der Lauf rot und nennt die Route beim Namen. ⚠ Beim Schreiben
hatte der Lauf selbst ein Loch — er übersprang Pfade mit `{`, also ausgerechnet die neue
Form `/presse{trailing_slash}`. Er vergleicht jetzt den **statischen Anfang** des
Segments.

⚠ Die alte Download-Adresse `/presse/presse-kit-endlech-lu.zip` ist damit **404**. Sie
war eine halbe Stunde lang öffentlich; wer sie in der Zeit verlinkt hat, muss sie
nachziehen. **`design.md` nennt noch `public/presse/`** — als OF-12 in der Spec vermerkt,
`sdd-build` ändert den Entwurf nicht.

**2026-08-30 · Release v2026.08.30.1 ist live — BF-100 behoben.** Nachtrag desselben
Tages, **ohne Migration**. Auf Produktion nachgeprüft, und diesmal war die Nachprüfung
nicht Formsache, sondern der eigentliche Beleg — das Verhalten entsteht nur unter Apache:

- `/presse` → **302, eine einzige Weiterleitung**, endet mit 200 auf `/lb/presse`
  (vorher: 50 Weiterleitungen und Abbruch). `/presse/` ebenso. **Kein 301 mehr auf
  keiner der beiden Formen** — das war der Teil, ohne den die Reparatur nur für neue
  Besucher gewirkt hätte.
- Fußzeile zeigt **v2026.08.30.1**, Paket unter `/presse-kit/…` mit 200 und gültigem ZIP
  (6 Einträge), alte Adresse **404**, `/presse-kit/` **404** (keine Dateiliste).
- Im Browser über alle vier Sprachen: 5 Vorschauen, **0 gebrochen**, 0 fehlgeschlagene
  Anfragen, **axe 0 Verstöße**, 375 px ohne Querscrollen.

⚠ **Nebenbefund, projektweit und vorbestehend:** `/favicon.ico` und
`/apple-touch-icon.png` antworten mit **404**. Der Browser fragt sie beim ersten Besuch
von selbst an — daher ein Konsolenfehler auf jeder Seite, nicht nur hier. Kein Bezug zu
Feature 05; hier vermerkt, weil er bei der Nachprüfung sichtbar wurde.

Damit ist Feature `05` **deployed**. Offen bleiben BF-95 (wartet auf OF-09), BF-99
(Schriftzug outlinen) und OF-11 (zwei Cyan-Töne) — alle drei ohne Codeanteil.

**2026-08-30 · T08 war längst erledigt — das Inventar sagte das Gegenteil.** Beim Versuch,
die Kontaktattribute anzulegen, ergab die Abfrage des Brevo-Kontos: **Alle fünf existieren
bereits** (`CONTACT_NAME`, `ORGANISATION`, `LOCALE`, `ORIGIN`, `FUNNEL_STATUS`, sämtlich
`normal`/`text`, wie `MarketingPayloadMapper` sie erwartet). Angelegt wurden sie beim Bau
von Feature `04`; die Aufgabe war dort auch abgehakt.

⚠ **Der Fehler saß in der Kopfzeile von `04/tasks.md`**, die T08 weiter als offen führte,
während dieselbe Datei ihn zwölf Zeilen tiefer als erledigt auswies. Von dort wanderte die
Falschaussage in dieses Inventar, in vier QA-Berichte und in zwei Antworten an den
Betreiber. Richtiggestellt; die Kopfzeile trägt den Widerspruch jetzt als Warnung.

**Folge:** Die vier Kriterien von `04`, die als *nicht prüfbar* geführt sind (AK-07,
AK-10, AK-24, AK-27), waren es mit der Begründung „das Konto ist nicht eingerichtet". Die
trägt nicht mehr — sie sind prüfbar, sobald ein Schlüssel gesetzt ist. Für die
Inbetriebnahme bleibt allein **BF-88** (AV-Vertrag) offen.

**2026-08-30 · Zwei von drei Cron-Einträgen fehlen auf Produktion.** Aufgefallen beim
Versuch, Feature 04 in Betrieb zu nehmen. Der Server führt **nur** den Messenger-Worker;
das README verlangt drei.

⚠ **`app:metrics:snapshot` (monatlich) fehlt — und das ist nicht nachholbar.** Auf
Produktion gemessen: `/open.json` liefert `trend: leer`, **es wurde nie ein Snapshot
geschrieben**. `/open` zeigt deshalb keine Veränderungen, und die Historie lässt sich
nicht rückwirkend erzeugen — ein aus heutigen Daten zurückgerechneter Verlauf änderte
sich, sobald jemand einen Eintrag bearbeitet, und wäre als Beleg gegenüber einem
Ministerium wertlos. Jeder Monat ohne diesen Cron ist ein dauerhaft verlorener Messpunkt.
Genau davor warnt `docs/`: „eine ausgefallene Historie bliebe unbemerkt".

⚠ **`app:marketing:sync` (alle 5 Minuten) fehlt** — damit überträgt Feature 04 **nie**,
gleich ob Schlüssel und Listen-ID stehen. **T27 war als erledigt abgehakt**; die Aufgabe
ist jetzt richtiggestellt. Zusammen mit dem umgekehrten Fall bei T08 (erledigt, aber als
offen geführt) ist das ein Muster: **Was in `tasks.md` als erledigt steht, ist ein
Vermerk, kein Nachweis** — bei Aufgaben, die außerhalb des Quelltexts stattfinden,
gehört der Zustand gemessen und nicht abgehakt.

**2026-08-30 · Feature `06` aufgenommen und spezifiziert.** Ein Community Feedback Board
stand nirgends — weder im Inventar noch auf der Roadmap. Der Anlass ist eine Lücke, die
sich erst beim Nachzählen der Rückmeldewege zeigt: Es gibt zwei, und **beide sind
einseitig**. Das Meldeformular auf `/barrierefreiheit` (`02`) nimmt Barrieren der Website
entgegen, ohne dass der Melder je erfährt, was daraus wurde; der Wizard `/community/suggest`
(B11) meldet neue Restaurants. Wer sich etwas am *Produkt* wünscht, hat keine Adresse dafür.

**Der Zuschnitt war die eigentliche Arbeit.** Drei Lesarten lagen nebeneinander und sind
drei verschiedene Produkte: Ideen zur Plattform, Bewertungen einzelner Lokale, Korrekturen
an Einträgen. Gewählt ist die erste; die zweite bleibt der eigene, im PRD belegte
Roadmap-Punkt („Ein Kernversprechen ist nicht eingelöst"), die dritte endet in einer
Datenänderung statt in einer Meinung und hängt an B20/B21.

**Eine Entscheidung wurde im Interview zurückgenommen**, und sie ist die folgenreichste:
Zustimmen sollte zunächst ohne Konto gehen. Jede Umsetzung davon verarbeitet entweder eine
IP-Adresse oder ist über ein privates Fenster trivial zu umgehen. Mit Kontozwang ist die
Zahl belastbar **und** das Feature kommt ganz ohne IP-Verarbeitung aus — es ist damit das
erste Feature seit `04`, das den Datenschutzteil nicht ausweitet, sondern verengt.

⚠ **Der Ideentext ist der erste öffentlich veröffentlichte Freitext des Projekts.** Auf
einer Barrierefreiheitsplattform steht darin mit hoher Wahrscheinlichkeit eine
Gesundheitsangabe des Verfassers — dieselbe Erwägung, die in `04` dazu führte, die
Freitextnachricht der Wartelisten von der Brevo-Übertragung auszunehmen. Hier lässt sie
sich nicht vermeiden, der Text *ist* das Produkt. Deshalb wird sie benannt (AK-16) und
eingegrenzt (AK-53, AK-54). **OF-04 macht damit die seit `04` offene Frage nach der
Datenschutzstufe dringlich** — sie ist nicht neu, aber sie kostet hier zum ersten Mal etwas.

**Zwei Zusagen gelten gegen den Betreiber selbst:** Eine Ablehnung ist ohne öffentliche
Begründung technisch nicht auslösbar (AK-27), und abgelehnte Ideen bleiben stehen (AK-28).
Ohne diese beiden gilt Produktprinzip 2 („Lücken werden gezeigt, nicht versteckt") nur so
lange, wie es gelegen kommt.

⚠ **Das Feature ändert ausgelieferten Code.** Kontolöschung und Datenexport aus Feature
`01` müssen das Board mitnehmen (AK-65 bis AK-68) — das ist keine Ergänzung an Neuem,
sondern ein Eingriff in Live-Code und gehört im Aufgabenplan als solcher geführt.

**2026-08-30 · Alle fünf offenen Fragen von `06` entschieden**, noch am Tag der Spec. Jede
hat ein eigenes Kriterium bekommen (AK-72 bis AK-78) — eine entschiedene Frage ohne
Kriterium wird später nicht geprüft, genau der Fehler, der in `03` erst beim Aufgabenplan
auffiel. Damit steht die Spec auf **78 Kriterien**.

- **OF-01 → fünf Werktage, öffentlich zugesagt** (AK-72). Bewusst nicht die zwei Werktage
  des Pressekontakts (`05`/OF-03): Ein Board ist weniger dringend als eine Presseanfrage,
  und eine Zusage, die im Urlaub bricht, ist schlechter als eine großzügige. Die interne
  Meldung bleibt weg.
- **OF-02 → zwölf Monate Höchstdauer, Hervorhebung ab 30 Tagen** (AK-73, AK-74). Die
  Hervorhebung behebt die Ursache, die Frist erfüllt Art. 5 Abs. 1 lit. e. ⚠ **Das löst
  das Muster nur hier:** Bei den Wartelisten (B14/FB-02) und den Werbe-Kontakten
  (`04`/OF-06) fehlt der Aufräumschritt weiter.
- **OF-03 → eigener Abschnitt „Schon umgesetzt" unter der Liste** (AK-75).
- **OF-04 → Stufe B, bestätigt** (AK-78). Die seit `04` offene Frage ist damit beantwortet:
  Die Plattform **erhebt** keine Gesundheitsdaten, sie erhebt Daten über Restaurants. Eine
  Art.-9-Angabe kann nur unaufgefordert im Freitext erscheinen, und dafür sind AK-16, AK-52
  und AK-54 gebaut. ⚠ **Die Bestätigung steht noch nicht in `docs/datenschutz.md`** — dort
  läuft Stufe B weiter als Annahme. `sdd-spec` schreibt keine Datei außerhalb des
  Feature-Ordners; AK-78 fordert die Fortschreibung ein, `sdd-tasks` braucht eine Aufgabe
  dafür.
- **OF-05 → Zurückziehen ja, bis zur Freigabe** (AK-76, AK-77).

⚠ **Eine Entscheidung hat eine neue Frage erzeugt: OF-06.** AK-74 braucht einen
wiederkehrenden Lauf — und auf Produktion fehlen heute **zwei von drei** Cron-Einträgen.
Ein dritter, der ebenfalls nicht eingerichtet wird, wäre kein Zufall mehr. Der Entwurf soll
deshalb prüfen, ob der Aufräumlauf **ohne** eigenen Cron auskommt.

**2026-08-30 · Systementwurf für `06` steht** — 78 von 78 Kriterien abgedeckt, keine leere
Zeile. Zwei neue Tabellen (`board_idea`, `board_vote`), ein Enum, zwei Controller, fünf
Dienste, ein Aufräumbefehl. **Keine neue Bibliothek, kein neuer externer Dienst** — alles
benutzt Muster, die schon stehen: Moderationsschlange von B21, Limiter am Konto von B11,
Fallenfeld von B14, Formularfeld von `02`, Blätterung von B05.

⚠ **Der Entwurf hat gefunden, was die Spec übersah: Es gibt das Board schon — extern.**
Die Fußzeile führt seit Langem „Feedback & Ideen" auf `endlech.userjot.com`, sortiert nach
Stimmen. Das ist dieses Feature, bei einem Dritten betrieben. AK-02 kollidiert damit direkt;
der Entwurf **ersetzt** den Verweis, statt einen zwölften Eintrag danebenzustellen. Was mit
den dort liegenden Ideen und Stimmen geschieht, ist keine Entwurfsfrage → **OF-07, vor
`sdd-tasks` zu klären.** Der Fund spricht im Übrigen für das Feature: Der Bedarf war real
genug, dass bereits ein fremdes Werkzeug im Einsatz ist.

**Drei Entwurfsentscheidungen, die man auch anders treffen könnte:**

- **Sichtbarkeit hängt an `published_at`, nicht an einem sechsten Status.** Die fünf Status
  aus AK-31 beschreiben eine *öffentliche* Idee; „wartet auf Freigabe" ist eine andere
  Achse. Vermischt hätte ein Statuswechsel eine veröffentlichte Idee vom Netz nehmen können.
- **Zustimmungen werden gezählt, nicht mitgeführt.** Ein Zählerfeld liefe genau bei AK-66
  auseinander — die Kaskade beim Kontolöschen läuft in der Datenbank, am Anwendungscode
  vorbei. Der Ausweg wäre ein Abgleichsbefehl gewesen: ein dritter geplanter Lauf in einem
  Projekt, dem zwei von drei fehlen. Ab etwa 2000 Ideen neu bewerten.
- **Der Aufräumlauf aus AK-74 hängt nicht an einem neuen Cron** (OF-06), sondern läuft als
  Befehl *und* faul beim Öffnen der Warteschlange, höchstens einmal je Tag.

⚠ **OF-08 dazugekommen:** AK-72 sagt fünf Werktage zu, AK-73 hebt erst nach 30 Tagen hervor
— fünf Wochen, in denen die Zusage bricht, ohne dass es auffällt. Vorschlag: zehn Werktage.

⚠ **Das Feature fasst ausgelieferten Code an:** `AccountDataExporter` (AK-67),
`AccountDeleter` (EC-09 — wartende Ideen müssen vor dem Konto weg, sonst bleibt eine
herrenlose Einreichung stehen), `AdminStatsService`, das Dashboard und die Fußzeile. Dazu
`docs/datenschutz.md` als eigene Aufgabe (AK-78).

**2026-08-30 · OF-06 bis OF-08 entschieden — `06` hat keine offene Frage mehr.** Die Spec
steht auf **82 Kriterien**, der Entwurf deckt alle 82 ab.

**OF-07 wurde nachgesehen, nicht vermutet.** Ein Abruf von `endlech.userjot.com` zeigte:
**sieben Einträge, alle vom Betreiber selbst, alle mit null Stimmen** (Presskit, iOS app,
Android App, Google Login, Apple Login, Chat widget, AI filter). **Es gibt keinen fremden
Nutzerbestand** — nichts zuzuordnen, nichts zu retten. Damit war aus einer Migrationsfrage
eine einfache Entscheidung geworden:

- **Das Board startet leer.** Die sieben sind Roadmap-Notizen, keine Community-Beiträge;
  siebenmal derselbe Name hätte auf einem Board, das nach den Wünschen der Nutzer fragt,
  das Gegenteil belegt.
- **Die Titel wandern in die PRD-Roadmap** (AK-82). „Chat-Widget" und „KI-Filter" stehen im
  PRD bis heute nirgends — die Überführung schließt eine echte Lücke.
- **Der externe Dienst wird nach dem Deploy abgeschaltet** (AK-81). Dass „Presskit" dort
  noch auf *In Progress* steht, während `05` seit `v2026.08.30.1` live ist, belegt, dass er
  nicht gepflegt wird. Ein nicht mehr verlinktes Board bliebe über Suchmaschinen auffindbar
  und sammelte Beiträge, die niemand liest — genau die Sackgasse, gegen die `06` gebaut wird.

**OF-08 → zweistufig:** Hinweis ab drei Werktagen (AK-73, neu gefasst), deutliche Warnung ab
fünf (AK-79). Die erste Stufe warnt, *bevor* die Zusage aus AK-72 bricht, die zweite genau
dann. Werktag heißt Montag bis Freitag, **ohne Feiertagsrechnung** — eine Feiertagstabelle
für Luxemburg wäre eigene Mechanik ohne Gegenwert.

**OF-06 → kein neuer Cron.** Der Aufräumlauf gibt es als Befehl `app:board:cleanup` *und* er
wird faul beim Öffnen der Warteschlange angestoßen, höchstens einmal je Tag. Eine Zusage,
die von einer Servereinrichtung abhängt, die im Projekt schon dreimal ausblieb, ist keine.

⚠ **Drei Aufgaben liegen außerhalb des Quelltexts** und fallen sonst zwischen die Stühle wie
VB-03 in `05`: AK-78 (`docs/datenschutz.md`), AK-82 (`docs/prd.md`) und **AK-81 — die
Abschaltung bei userjot.** Letztere ist der einzige Schritt, den kein Prüflauf sehen kann;
sie gehört zusätzlich in die Nachverifikation nach dem Deploy.

**2026-08-30 · Aufgabenplan für `06` steht** — 36 Aufgaben in fünf Ebenen, 82 von 82
Kriterien und 12 von 12 Randfällen zugeordnet, in beide Richtungen geprüft.

**Ein Fund beim Schneiden bestimmt die Parallelisierung.** Sechs Template-Aufgaben in
Ebene 4 sehen unabhängig aus — sie berühren sechs verschiedene Dateien. Sie brauchen aber
alle Übersetzungsschlüssel, und die liegen in denselben acht Katalogdateien. Parallel
ausgeführt wäre das exakt der Fehler „zwei Komponenten, beide ergänzen dieselbe
Index-Datei". Die Kataloge bekommen deshalb eine **eigene Aufgabe davor** (T23); erst
dadurch ist die `[P]`-Zusage für T25–T30 haltbar.

**Vier parallele Gruppen**, jede mit ausgeschriebener Dateiliste: Ebene 1 → T01+T02;
Ebene 2 → T05–T09 (fünf getrennte Dienste); Ebene 3 → T16–T18 (Formular, zwei Controller);
Ebene 4 → T25–T30 (sechs Templates); Ebene 5 → T33–T35 (drei Dokumente). Alles andere
läuft seriell, meist weil es sich eine Datei teilt.

⚠ **EC-05 sitzt bewusst in Ebene 2, nicht in Ebene 5.** Dass zwei Admin-Fenster dieselbe
Idee nicht zweimal veröffentlichen, ist eine Zustandsprüfung im `BoardModerator` und kein
Feinschliff. Als Aufgabe am Ende wäre sie das erste, was bei Zeitdruck gestrichen wird —
genau so entstand BF-54 bei den Restaurantvorschlägen.

**AK-69 und AK-70 tragen bewusst keine Aufgabe:** Abnahmekriterien über das Ganze, erfüllt
durch T01–T30 bzw. durch den Verifikationsblock nach jeder Ebene. Eine Sammelaufgabe
„testen" wäre die erste, die bei Zeitdruck fällt.

⚠ **Drei Aufgaben liegen außerhalb des Quelltexts:** T33 (`docs/datenschutz.md`),
T34 (`docs/prd.md`) und **T36 — die Abschaltung bei userjot**, der einzige Schritt, den
kein Prüflauf sehen kann. ⚠ **T36 ist am 2026-09-12 erledigt und von außen nachgemessen**
— siehe unten; „kein Prüflauf kann es sehen" heißt nicht „es lässt sich nicht messen".

**2026-08-30 · Feature `06` gebaut.** 35 von 36 Aufgaben, **791 Tests grün** (3340
Zusicherungen; Ausgangslage 742). 49 neue Tests, keine neue Abhängigkeit, keine Änderung
unter `assets/`.

⚠ ~~**Eine Aufgabe ist NICHT erledigt: T36 / AK-81**~~ — **am 2026-09-12 erledigt.**
Die Abschaltung von `endlech.userjot.com` geschah beim Anbieter, außerhalb des
Repositorys; nachgeprüft wurde sie von außen: **HTTP 500** auf der Startseite und auf
allen geprüften Einreichpfaden, dreimal reproduziert. Der 500er ist der Nachweis und
nicht bloß ein Ausfall — eine frei erfundene Subdomain antwortet **identisch**, während
`userjot.com` selbst mit 200 antwortet. Damit ist **AK-81** belegt und **BF-103**
geschlossen. ⚠ Die Reihenfolge wurde eingehalten (Betreiberentscheidung 2026-08-30):
erst der Deploy des eigenen Boards (`v2026.08.31`, live mit HTTP 200), dann die
Abschaltung — es gab keinen Augenblick ohne Rückmeldeweg.

**Dreimal dieselbe Planabweichung — und sie gehört in den nächsten Aufgabenplan:**
Konfiguration und Katalogeinträge gehören in dieselbe Ebene wie das Artefakt, das sie
benutzt. T02 (Limiter) musste von Ebene 1 nach Ebene 3, weil `LimiterCoverageTest` einen
Limiter ohne Aufrufer als Fehler wertet — die Suite wäre sonst zwei Ebenen lang rot
gewesen. Die Mail-Schlüssel mussten zu T07, die Formularschlüssel vor Ebene 3.

**Zwei Fehler fand erst der Prüflauf, nicht die Überlegung:**

- **Ein roher Übersetzungsschlüssel stand auf der Seite.** `BoardIdeaStatus::transKey()`
  lieferte `board.status.declined`, die Kataloge trugen `board.status_declined`.
  ⚠ **`CatalogueCompletenessTest` sah das nicht** — der Schlüssel entsteht in PHP, nicht
  als Literal im Template. Das ist ein blinder Fleck des Prüflaufs, der über Feature `06`
  hinaus gilt. Dafür gibt es jetzt `BoardLocaleTest`, der die gerenderte Seite in allen
  vier Sprachen auf rohe Schlüssel prüft.
- **Die Ablehnungsbegründung fehlte in der Listenansicht.** AK-28 verlangt sie „im
  Board"; ohne den Fund hätte dort ein „Abgelehnt" ohne jedes Warum gestanden.

⚠ **Eine Abweichung vom Entwurf:** Der Slug ist **nicht** unique. Der vorgesehene
Unique-Index hätte bei zwei gleichnamigen Ideen einen Serverfehler erzeugt, und gleiche
Titel sind auf einem Wunschboard der Normalfall — die Adresse `/{id}-{slug}` ist durch
die Kennung eindeutig.

⚠ **Systemweit wirksam:** `AdminStatsService` hat ein fünftes Konstruktorargument (jeder
Aufrufer muss mitziehen), die Fußzeile zeigt auf **jeder** Seite aufs neue Board, und
**`docs/datenschutz.md` führt die Datenschutzstufe jetzt als bestätigt (B) statt als
Annahme** — das gilt projektweit, nicht nur für dieses Feature.

⚠ **Bekannte rote Stelle, nicht von diesem Feature:** `lint:container` schlägt mit einem
Webauthn-Alias-Fehler fehl. Mit `git stash` gegengeprüft — der Fehler besteht auch ohne
`06` (Vorbestand aus B03). `make fix-check` gibt es im Makefile nicht, `php-cs-fixer` ist
nicht installiert; die Stilprüfung des Stack-Profils konnte nicht laufen.

**2026-08-30 · QA von `06`: 77 von 82 Kriterien belegt, kein kritischer Fund.** Der
Angriffsdurchlauf lief vollständig — alle acht Prüfungen ausgeführt, nicht gelesen.
806 Tests grün (3418 Zusicherungen), 15 neue.

**Was der Angriff belegt hat:** Kein IDOR (fremdes Konto, sogar das Admin-Konto, bekommt
auf eine wartende Idee **404**, nicht 403). Die Rollenschranke hält auch gegen einen
direkt gepokten POST — `published_at` blieb `NULL`. Der Einreichdeckel greift **exakt am
Grenzwert**: fünf durch, der sechste 429, `COUNT` = 5; und er hängt am Konto, nicht an
der IP (Konto B kam von derselben IP durch). Fünf ungültige Submits verbrauchen ihn
nicht. Elf Eingabeformen — 10.000 Zeichen, SQL, Skript, Pfadwechsel, Nullbyte, 120 × „日"
— erzeugen **keinen einzigen HTTP 500**.

**Der wichtigste Nachweis ist der Mailkörper, nicht der Quelltext:** `To` enthält
ausschließlich den Verfasser, `Cc`/`Bcc` sind leer, der Titel geht mit — und die
simulierte Gesundheitsangabe, die Telefonnummer und die Fremdadresse stehen **nicht**
darin. Damit ist die zentrale Zusage aus dem Datenschutzteil am tatsächlichen Payload
belegt.

⚠ **AK-49 konnte belegt werden, obwohl der Bau es offenließ:** Alle fünf Wege — Board,
Sortierung, Filter, Einreichen, Zustimmen — laufen per curl **ohne jedes JavaScript**;
die Zustimmung landete real in der Datenbank.

**Drei Befunde, alle unterhalb der Blockierschwelle:**

- **BF-101** (*mittel*) · Die Deckel-Meldung nennt **keine Wartezeit**, obwohl AK-59 sie
  verlangt. `ActionLimiter::retryAfter()` wird im Projekt an vier anderen Stellen genau
  dafür benutzt — hier nicht.
- **BF-102** (*niedrig*) · Beim Zustimmen erscheint „Zu viele **Einreichungen**" —
  ein Schlüssel für zwei Wege.
- **BF-103** (*mittel*) · ⚠ **`endlech.userjot.com` nimmt weiterhin Einreichungen
  entgegen.** Keine Softwarefrage, aber die Betriebs-Sperre: Das externe Board ist zwar
  unverlinkt, über Suchmaschinen und Lesezeichen aber auffindbar — Beiträge landen dort,
  wo niemand sie liest.

**Zwei neue Muster in `befunde.md`**, beide über dieses Feature hinaus gültig:

1. **Ein Prüflauf, der Schlüssel nur als Literal sucht, sieht die zusammengesetzten
   nicht.** `CatalogueCompletenessTest` scannt Templates und `src/Form/`; ein in PHP
   gebauter Schlüssel (`'board.status_' . $value`) kommt in keinem Topf vor. Die Suite
   blieb grün, während der rohe Schlüsselname auf der Seite stand.
2. **Konfiguration und Katalogeinträge gehören in dieselbe Ebene wie das Artefakt, das
   sie benutzt** — dreimal in einem Bau aufgetreten.

**Nicht prüfbar (3):** AK-46 (320 px), AK-47 (Tastatur) und AK-69 (Volldurchlauf von
Hand) brauchen einen Browser; im Projekt liefe das über Brave + CDP. Ebenso drei
Randfälle zur Gleichzeitigkeit und die Druckansicht.

**2026-08-30 · BF-101 und BF-102 behoben.** 810 Tests grün (3438 Zusicherungen), vier
neue. Beide Reproduktionen aus dem Testbericht greifen nicht mehr — live gegen den
laufenden Server belegt: „Zu viele Einreichungen. Bitte versuche es in **45 Minuten**
erneut." und „Zu viele **Zustimmungen**. Bitte versuche es in **49 Minuten** erneut."

⚠ **Eine Einschränkung beim Regressionsschutz, die benannt gehört:** Der Deckel lässt
sich im Test-Kernel **nicht auslösen** — `KernelBrowser` startet den Kernel bei jedem
Request neu, und der Limiter-Zustand überlebt das dort nicht (außerhalb des Tests wirkt
das Erschöpfen nachweislich: 10000 → 0). Der neue Prüflauf deckt deshalb ab, was
tatsächlich falsch war: dass beide Schlüssel existieren, die Wartezeit tragen und
**verschieden** sind — in vier Sprachen. Das Auslösen selbst bleibt live belegt.

⚠ **BF-103 bleibt offen und wandert bewusst HINTER den Deploy** (Betreiberentscheidung
2026-08-30). Der Testbericht riet zunächst zum Gegenteil — das war falsch herum gedacht:
Solange `/community/ideen` nicht live ist, ist `endlech.userjot.com` der **einzige**
Rückmeldeweg, und ihn vorher zu schließen erzeugte ein Fenster ganz ohne Weg. Die
Reihenfolge ist **Deploy → userjot schließen**; der Schritt gehört in die
Nachverifikation von `/sdd-deploy 06`.

**2026-08-30 · Zweiter QA-Durchlauf von `06`: 79 von 82 belegt — aber zwei neue Befunde
mit Grad *hoch*.** BF-101 und BF-102 sind nachgeprüft und behoben („in **59 Minuten**
erneut" bzw. „Zu viele **Zustimmungen** … in **60 Minuten**").

**Der Ertrag dieses Durchlaufs liegt woanders:** AK-46, AK-47 und AK-69 standen im ersten
Bericht als *nicht prüfbar* — jetzt sind sie **im Browser gemessen** (Brave über CDP).
Zwei davon bestehen, eines fällt durch:

- **AK-46 bestanden.** Bei 320 px: Board, Einzelansicht, Formular und Dankeseite je
  Überhang = 0 px. Der Weg dorthin war lehrreich: Drei Messungen zeigten 9703 px Überhang
  und ein Logo von 10000 px — bis sich herausstellte, dass `php -S` mit Router-Skript CSS
  mit `Content-type: text/html` ausliefert und der Browser das Stylesheet nicht anwendet.
  **Ein Messartefakt, das wie ein schwerer Layoutfehler aussah.**
- **AK-47 durchgefallen → BF-104** (*hoch*): Die Titel-Verweise auf dem Board sind **18 px
  hoch** und der einzige Weg in die Einzelansicht. AK-47 verlangt 44 × 44, WCAG 2.2 AA
  mindestens 24 × 24. Der Fokus ist dagegen überall sichtbar (8/8, 2/2, 4/4).
- **AK-69 bestanden**, im Browser durchgespielt bis zur Freigabe.

⚠ **BF-105 (*hoch*) ist der Befund, der am ehesten teuer geworden wäre:** Der committete
`public/build` ist veralteter Stand — `line-clamp-3` fehlt, obwohl nur Feature 06 die
Klasse benutzt. `verify-assets` hätte den Deploy blockiert. **Ursache ist ein Denkfehler
im Aufgabenplan**, der ungeprüft in den Abschlussbericht wanderte: „`npm run build`
entfällt, das Feature kommt ohne Änderung unter `assets/` aus." Tailwind v4 scannt hier
aber `templates/` (`@source "../../templates"`). Die Projektregel in `CLAUDE.md` gehört
auf „Änderung unter `assets/` **oder `templates/`**" erweitert — sonst wiederholt sich
das beim nächsten Feature. Als Muster in `befunde.md` festgehalten.

**2026-08-30 · BF-104 und BF-105 behoben.** 815 Tests grün (3450 Zusicherungen), fünf
neue. Beide im Browser bzw. am gebauten Asset nachgeprüft.

- **BF-104** · Der Titel-Verweis trägt jetzt `min-h-[44px] flex items-center`. Nachgemessen
  mit Brave/CDP: **192 × 44** bei 390 px, **140 × 48** bei 320 px, **null** zu kleine Ziele
  in `main`, Überhang weiterhin 0 px, Klick und Zustimmen funktionieren.
  ⚠ **Der elegantere Stretched Link wurde versucht und verworfen.** Er war korrekt gesetzt
  (`content: ""`, `inset: 0px`, `article` auf `relative`), blieb im Stapel aber unter den
  Geschwisterelementen: `elementFromPoint` traf `p` und `svg` statt des Verweises. Eine
  Mindesthöhe am Verweis selbst hängt nicht von der Stapelreihenfolge ab — und ist im
  Markup prüfbar, statt nur im Browser messbar.
- **BF-105** · Gebaut. **Determinismus belegt:** Ein dritter Lauf erzeugte identische
  Prüfsummen für `app.*.css` und `manifest.json` — `verify-assets` bleibt grün. Zu
  committen: `app.b236d552.css` (neu), `app.f5e6e5d8.css` (entfällt), `entrypoints.json`,
  `manifest.json`.

**Der wichtigere Ertrag ist ein Prüflauf, den es vorher nicht gab:** `BuiltAssetsTest`
hält vier charakteristische Regeln gegen das gebaute CSS. Damit meldet sich der Fall
„Template geändert, Bau vergessen" **im normalen Lauf** statt erst an `verify-assets` im
Deploy. Gegengeprüft mit einer umbenannten Regel — der Prüflauf wird rot.

⚠ **Nicht geändert, obwohl es naheliegt:** Der Satz in `CLAUDE.md` („Änderung unter
`assets/` → `npm run build`") gehört auf `templates/` erweitert. Das ist eine projektweite
Regeländerung und kein Teil eines Fehlerauftrags — als Muster in `befunde.md` festgehalten,
zu entscheiden außerhalb dieses Features.

⚠ **BF-103** (userjot) bleibt wie entschieden hinter dem Deploy.

**2026-08-30 · Dritter QA-Durchlauf von `06`.** BF-104 und BF-105 sind behoben und
nachgeprüft — aber **die Reparatur von BF-104 hält den Grenzfällen nicht stand**, die
vorher nicht in den Prüfdaten waren. Der Durchlauf lief bewusst mit einem kurzen Titel,
einem sehr langen und einem aus einem einzigen Wort.

- **BF-106** (*mittel*) · Ein Titel aus **80 × „W" ohne Leerzeichen** — innerhalb der
  erlaubten 120 Zeichen — sprengt das Board: **1089 px Überhang bei 320 px**. Isoliert
  belegt: Karte im DOM entfernt → 0 px. ⚠ **Das ist BF-82 zum zweiten Mal.** Dort kam der
  Text aus einer gepflegten Anbieterliste und blieb *niedrig*; hier kommt er aus einem
  Formular, und jeder angemeldete Nutzer kann es auslösen. Beim zweiten Auftreten ist die
  Einzelreparatur die falsche Antwort — es fehlt eine Regel im Design-System, dass jedes
  Element mit Nutzertext eine Umbruchregel trägt. **Die nächsten drei Roadmap-Punkte
  (Bewertungen, Kommentare, Korrekturhinweise) zeigen alle Freitext.**
- **BF-107** (*mittel*) · Die Reparatur setzt mit `min-h-[44px]` nur die **Höhe**. Ein
  kurzer Titel ergibt **36 × 44** — die Breite bleibt unter 44. ⚠ **`BoardTargetSizeTest`
  fängt das nicht:** Er prüft, dass die Klasse im Markup steht, und das tut sie. Ein
  Prüflauf, der Klassen liest, sieht keine gerenderte Breite — als Muster festgehalten.

**Was hält:** BF-105 sauber behoben (`BuiltAssetsTest` grün, Bau deterministisch), die
Zugriffsregeln unverändert dicht (wartende Idee für Gast **404**, Verwaltung **302**),
815 Tests grün. **EC-10 erstmals belegt:** In der Druckansicht sind Kopf-, Fußzeile und
Bottom-Navigation auf `display: none`, der Inhalt bleibt — damit 10 von 12 Randfällen.

**2026-08-30 · BF-106 und BF-107 behoben.** 816 Tests grün (3457 Zusicherungen). Beide
mit denselben Grenzfällen nachgemessen, an denen sie aufgefallen waren.

- **BF-106** · `wrap-anywhere` an **acht Stellen über vier Templates** — Titel,
  Beschreibung, Team-Antwort und Anzeigename in der Karte, die Antwort auf der
  Einzelansicht sowie Titel, Beschreibung und Anzeigename in beiden Verwaltungsansichten.
  Nachgemessen: **0 px Überhang bei 320 und 390 px**, auch wenn Titel, Beschreibung *und*
  Team-Antwort aus je 80 × „W" bestehen.
- **BF-107** · **Zwei Anläufe.** `w-full` am Verweis reichte nicht — es bezieht sich auf
  die Überschrift, und die schrumpft im Flex-Container auf ihre Textbreite („Kurz" blieb
  36 × 44). `flex-1` an der Überschrift deckte prompt den nächsten Fall auf: Bei 320 px
  teilen sich Titel und Statusabzeichen eine Zeile, der Titel schrumpfte auf **37 px**.
  Erst `basis-full min-w-0 sm:basis-auto sm:flex-1` löst beides. Endstand: **null zu kleine
  Ziele bei 320 und 390 px.**

⚠ **Nur der eigene Fall ist behoben.** `BF-82` in Feature 03 bleibt offen, und die
Design-System-Regel für Nutzertext ist **nicht** gezogen — beides gehört nicht in einen
Fehlerauftrag für Feature 06, sondern ist eine eigene Entscheidung. Das Muster steht in
`befunde.md`.

**Der Prüflauf ist mitgewachsen:** `BoardTargetSizeTest` prüfte bisher nur `min-h-[44px]`
— genau daran ist BF-107 vorbeigekommen. Er prüft jetzt alle vier zusammenwirkenden
Klassen plus die Umbruchregel, und seine Grenze („ein Markup-Test sieht keine gerenderte
Breite") steht als Warnung im Klassenkommentar. Gegengeprüft: Ohne `w-full` wird er rot.

**2026-08-30 · Vierter QA-Durchlauf: kein Befund an `06` — abgenommen.** 81 von 82
Kriterien belegt, 816 Tests grün. Alle vier Reparaturen halten, auch gegen die
Grenzfälle, an denen sie zuvor gescheitert waren.

Dieser Durchlauf prüfte gezielt, was die drei vorherigen ausgelassen hatten: **Breiten
zwischen den bisherigen Messpunkten** (375, 640, 768, 1024, 1280), die **Blätterung mit
echtem Bestand** (28 Ideen → 20 + 8, „Seite 1 von 2") und die **Verwaltung auf Mobil**.
Ergebnis am Board: bei sieben Breiten **0 px Überhang und 0 zu kleine Ziele**, mit
80-Zeichen-Wörtern in Titel, Beschreibung und Team-Antwort.

**Zwei Auffälligkeiten wurden geprüft und als Vorbestand belegt statt als Befund gebucht:**

- **Bei 768 px scrollen alle Seiten um 96 px** — Startseite, `/restaurants`, `/about`
  **und** das Board, jeweils mit Ursache im `header`, nie in `main`. Das ist **BF-80**,
  seit Feature `02` offen. Ohne die Gegenprobe auf drei Bestandsseiten wäre daraus ein
  falscher Befund gegen `06` geworden.
- **34 zu kleine Ziele in der Verwaltung** stammen ausnahmslos aus der **Admin-Shell**
  (Sprachumschalter 54 × 28, Navigationseinträge 309 × 36) — null aus der Ideenkarte.
  Gegenprobe auf `/de/admin/vorschlaege`: dieselbe Lage. ⚠ **Kein Befund gebucht**, weil
  AK-47 „Board und Formular" nennt und die QA keine Anforderungen erfindet — als Hinweis
  für **B19** im Bericht vermerkt.

⚠ **Zwei Punkte für die Nachverifikation nach dem Deploy:** **BF-103** (userjot
schließen, bewusst danach) und **`public/build` mitcommitten** — vier Dateien, ohne die
`verify-assets` blockiert.

**2026-08-30 · `v2026.08.30.2` liegt auf `dev` — der Deploy ist vorbereitet, nicht
ausgeführt.** Preflight vollständig durchlaufen, Feature-Commit und Release-Commit
gesetzt, Tag `v2026.08.30.2` vergeben, alles nach `origin` gepusht. 816 Tests grün auf
`dev`. **Der Merge nach `production` bleibt beim Betreiber** (so entschieden) — er ist
der Moment, in dem sich der Live-Server ändert.

**Preflight-Ergebnis:** Feature `06` auf `approved` mit „production-ready: ja", keine
Geheimnisse im Repository, `cache:clear --env=prod` fehlerfrei, `public/build` aktuell und
deterministisch (BF-105 bleibt behoben). **Alle vier Release-Stellen gezogen** — CHANGELOG
samt Badge in Zeile 5, README-Badge, `app.version` und der Tag; im Container bestätigt:
`app_version: 2026.08.30.2`.

**Die Migration ist additiv:** `Version20260830120000` legt ausschließlich zwei neue
Tabellen an — kein `DROP`, kein `ALTER` an bestehenden Tabellen, `down()` vorhanden. Kein
Datenverlustrisiko. **Die Sicherung der Produktivdatenbank macht der Betreiber vor dem
Merge** (so entschieden), obwohl das Risiko gering ist.

⚠ **Zwei Punkte für die Nachverifikation:**

1. **BF-103 — `endlech.userjot.com` schließen**, unmittelbar **nach** dem Deploy. Vorher
   wäre es der einzige Rückmeldeweg.
2. **Der Deploy schreibt zwei neue Tabellen und lässt den Worker weiterlaufen.** Die eine
   Mail des Boards geht über die Queue; `messenger:stats` nach dem Deploy zeigt, ob sie
   durchläuft.

Nächster Schritt: **Merge `dev` → `production`** durch den Betreiber, danach die
Live-Nachprüfung.

**Zwei Namensräume:** Einträge mit Präfix `B` sind **Bestand** — gebaut, bevor die
SDD-Kette da war, und rückwirkend erfasst. Einträge **ohne** Präfix (`01`, `02`, …)
entstehen durch die Kette und hatten eine Anforderung, bevor Code existierte. An der ID
ist damit ohne Nachschlagen erkennbar, ob die `spec.md` eine Vorgabe oder eine
Rekonstruktion ist. Die ID ändert sich nie, auch wenn die
Bearbeitungsreihenfolge eine andere ist.

Ein Bestandsfeature läuft **nicht** durch `sdd-tasks` und nicht durch den regulären
Eingang von `sdd-build`. Der Weg ist: `bestand` → `/sdd-erfassen BNN` →
`rekonstruiert` → `/sdd-qa BNN`.

**2026-08-30 · Feature `07` aufgenommen und spezifiziert.** Ein Besucher kann heute nicht
erkennen, ob an der Plattform noch gearbeitet wird: Der Changelog liegt als `CHANGELOG.md`
im Repository (21 Releases, einsprachig deutsch, mit Konstruktorargumenten im Text), die
Roadmap als Tabelle in `docs/prd.md`. Bis zum 30. August gab es genau **eine** öffentlich
sichtbare Statusanzeige — das externe Board `endlech.userjot.com`, das Feature `06` gerade
abgeschaltet hat. Das eigene Board zeigt seither, was die Community will; was der Betreiber
vorhat, zeigt es nicht.

Die Spec setzt `/roadmap` und `/changelog` an: drei Status-Spalten (In Arbeit · Geplant ·
Angedacht), **keine Termine**, ein eigener Block „Bewusst nicht gebaut“ mit den acht
zurückgestellten Punkten aus `CLAUDE.md`, und ein Changelog als redaktionelle Kurzfassung
in vier Sprachen — `CHANGELOG.md` bleibt die technische Fassung und wird verlinkt. Bauart
wie `03` und `05`: keine Entität, keine Migration, eigene Übersetzungsdomain.

⚠ **Zwei Entscheidungen aus dem Interview tragen das Feature.** Community-Ideen mit Status
`Geplant` werden **live abgefragt statt kopiert** — eine zurückgezogene Idee kann sonst auf
der Roadmap stehen bleiben, bis es jemand merkt. Und der Changelog zeigt **nur, was ein
Besucher merkt**; die übrigen Releases tragen einen ausdrücklichen Vermerk „still“. Genau
dieser Vermerk macht die Vollständigkeit erst prüfbar (AK-26): Ohne ihn könnte ein Prüflauf
nicht zwischen „bewusst still“ und „vergessen“ unterscheiden, und die Absicherung des neuen
fünften Punkts der Release-Checkliste wäre wertlos.

⚠ **Kein Rate Limit — bewusst, mit Begründung.** Beide Seiten sind rein lesend; ein Deckel
wäre die erste öffentliche Leseseite der Plattform, die Besucher aussperrt. Die Konvention
aus `CLAUDE.md` (jeder Weg, der den gesamten Bestand lädt, braucht einen Deckel) wird
stattdessen an der Ursache erfüllt: Zwischenspeicher plus harte Obergrenze von zehn Ideen,
belegt durch AK-45 bis AK-47.

⚠ **Drei Vorbedingungen blockieren die Auslieferung, keine davon ist Code:** Feature `06`
ist abgenommen, aber **noch nicht nach `production` gemerged** (VB-01) — die Roadmap liest
seinen Bestand und verlinkt auf ihn. Der Betreiber hat noch nicht festgelegt, welches der
sieben PRD-Vorhaben in welcher Spalte steht (VB-02) — ohne das erfindet der Bau eine
Priorisierung und veröffentlicht sie als Zusage. Und es steht nicht fest, welche der 21
Altreleases rückwirkend einen Eintrag bekommen (VB-03).

⚠ **OF-02 ist die unangenehme Frage und gehört Michael:** Kommt **Bewertungen und
Kommentare** auf die Roadmap? Das PRD führt es als Risiko 1 — die Startseite wirbt seit
jeher mit „echten Bewertungen“, die es nicht gibt. Auf der Roadmap wäre dieses Versprechen
zum ersten Mal öffentlich als *noch nicht eingelöst* markiert; weggelassen, bleibt die Lücke
unerwähnt. Sechs offene Fragen insgesamt, 50 Kriterien. Nächster Schritt:
`/sdd-architektur 07`.

**Entwurf am selben Tag.** Bauart wie `03` und `05`: keine Entität, keine Migration,
Struktur als unveränderliche Wertobjekte unter `App\Roadmap\`, Texte in **zwei** eigenen
Domains (`roadmap`, `changelog`) mit **einem** gemeinsamen Katalogtest. Zwei Seiten, ein
Controller, zwei sprachfreie Kurzlinks. 50 von 50 Kriterien abgedeckt, zwei davon
ausdrücklich **nicht durch Code** (AK-20: kein Codebegriff im Text; AK-40: keine
Personennamen) — beide sind redaktionelle Zusagen an einen Text, den kein Prüflauf
beurteilen kann, und stehen als solche vermerkt, damit die QA sie nicht für abgesichert
hält.

**Zwei Entscheidungen tragen den Entwurf.** Der Zwischenspeicher wird von einem
**Doctrine-Entity-Listener** verworfen statt von Aufrufen in `BoardModerator` und
`BoardVoteService` — er fasst Feature `06` nicht an und deckt jeden künftigen Schreibweg
mit ab. Und der Begründungstext ist **Bestandteil des Wertobjekts**: Ein Roadmap-Eintrag
ohne `…reason`-Schlüssel existiert strukturell nicht, weil der Katalogtest ihn in vier
Sprachen verlangt. AK-05 und AK-29 sind damit erzwungen statt erbeten.

⚠ **Vier Funde beim Entwerfen, die sonst erst beim Bauen aufgefallen wären.**
**(1)** Der **Ideentitel im Board trägt keine Sprachauszeichnung** — Zeile 110 von
`_board_idea_card.html.twig` zeichnet die Beschreibung aus, Zeile 86 den Titel nicht. Die
Roadmap zeigt genau den Titel; AK-33 stellt die Auszeichnung dort **erstmals her**, statt
ein Muster zu übernehmen. Die Spec behauptete das Gegenteil und ist korrigiert; im Board
selbst bleibt die Lücke offen und gehört zu `06`. **(2)** `findPublishedPaginated()`
schließt `Umgesetzt` aus und blättert zu zwanzigst — wer sie wiederverwendete, würfe die
Hälfte weg; es braucht eine eigene Abfrage. **(3)** Die **Stimmen-Kaskade beim Kontolöschen
läuft an Doctrine vorbei** (so im Changelog von `06` beschrieben): Ein Listener auf
`BoardVote` allein sähe sie nicht, deshalb hängt er zusätzlich am gelöschten Konto, und die
Lebensdauer von einer Stunde bleibt als zweites Netz — daraus **OF-07**. **(4)** Die
**Fußzeilenspalte 2 ist voll** (elf Einträge); die zwei neuen Verweise gehen in Spalte 4,
weil eine fünfte Spalte das `lg:grid-cols-4`-Raster bräche und die App-Hülle mit BF-80
bereits eine offene Umbruchlücke hat.

⚠ **Kein Rate Limit — als Entscheidung vermerkt, nicht als Lücke.** Die Konvention aus
`CLAUDE.md` wird an der Ursache erfüllt: Die Begrenzung auf zehn Ideen steht **in der
Abfrage**, damit lädt kein Aufruf je den Bestand. Ein Limiter wäre die erste öffentliche
Leseseite der Plattform, die Besucher aussperrt.

⚠ **Kein Verzeichnis `public/roadmap` und kein `public/changelog`** — sonst wiederholt sich
BF-100 auf zwei neuen Adressen. `RouteDirectoryCollisionTest` deckt beide ohne Zutun ab,
weil er die Ursache prüft und nicht das Verhalten. Nächster Schritt: `/sdd-tasks 07`.

**Aufgabenplan am selben Tag.** 26 Aufgaben in fünf Ebenen, keine Migration. 49 der 50
Kriterien tragen eine Aufgabe, alle elf Randfälle ebenfalls. Drei Entscheidungen prägen
die Reihenfolge: Die **beiden Übersetzungsdomains stehen in Ebene 1** — dieselbe Lehre wie
bei `04` und `05`, ein Katalogeintrag, der erst im Feinschliff entsteht, färbt den Prüflauf
drei Ebenen früher rot. Die **beiden Prüfläufe stehen in Ebene 2 neben den Registries**,
nicht am Ende: Sie lesen nur und schlagen bei leeren Listen zunächst fehl — genau das ist
der Beleg, dass sie prüfen. Und **`npm run build` ist eine eigene Aufgabe** (T26), weil
Tailwind die Templates scannt; bei Feature `04` erzwang eine einzige neue Klasse einen
Neubau, den der Plan nicht vorgesehen hatte.

⚠ **AK-40 trägt bewusst keine Aufgabe.** „Der Changelog nennt keine natürliche Person"
lässt sich nicht bauen, nur abnehmen — ein Name unterscheidet sich für eine Maschine nicht
von einem Produktnamen. Der Nachweis ist eine Handprüfung in der QA. Eine Alibi-Aufgabe
dafür wäre schlimmer als keine: Sie sähe später aus wie eine Absicherung, die es nicht
gibt. Dasselbe gilt zur Hälfte für **AK-20** — T18 baut die Seite, ob der Text die Zusage
hält, liest ebenfalls die QA.

⚠ **Zwei Aufgaben stehen still, bis der Betreiber entschieden hat:** **T07** (welches
Vorhaben in welcher Spalte — VB-02, samt OF-02 zu den Bewertungen) und **T08** (welche der
21 Altreleases öffentlich werden — VB-03). Beides ist keine Programmierarbeit, und ohne die
Antworten entstünde eine erfundene Priorisierung beziehungsweise ein Changelog mit einem
einzigen Eintrag. **VB-01 blockiert den Bau dagegen nicht**, nur die Auslieferung: `06`
liegt abgenommen auf `dev`, darauf lässt sich bauen — ausgeliefert werden darf `07` erst
danach. Nächster Schritt: `/sdd-build 07`.

**2026-08-30 · Gebaut am selben Tag, alle 26 Aufgaben.** 907 Tests grün (vorher 741 mit
Feature 06), davon 63 neu. Beide Seiten stehen in vier Sprachen; im Browser gemessen:
**8 von 8 Aufrufen ohne Querscrollen bei 320 px**, „In Arbeit" im ersten Bildschirm,
0 Konsolenfehler.

**Vier Funde, die erst der Bau zutage brachte.** **(1)** Eine frisch eingeplante Idee hat
**null** Zustimmungen — mein Pluralmuster kannte nur `{1}` und `]1,Inf[`, und die Seite
antwortete mit **HTTP 500**. Genau der Regelfall. Behoben, `{0}`-Zweig in allen vier
Katalogen. **(2)** Der **Zwischenspeicher ist über HTTP nicht testbar**: Der Testclient
bootet den Kernel bei jedem Request neu, und selbst mit `disableReboot()` leert Symfonys
`services_resetter` den Array-Adapter zwischen zwei Requests. Drei Läufe, die den Listener
zu belegen schienen, belegten nichts — sie sind umgeschrieben, der echte Nachweis steht
jetzt als Integrationstest. **(3)** Der `hreflang`-Block der App-Hülle **spiegelt die
Abfragezeichenfolge** auf jeder Seite (OF-09). **(4)** Die **Fußzeile überschreibt ihre
Spalten mit `<h4>`**, wodurch die Überschriftenkette jeder Seite von h2 auf h4 springt
(OF-10) — der einzige axe-Verstoß, der nach Abzug der Debug-Toolbar übrig bleibt.

⚠ **Vier Kriterien bleiben offen, keines davon aus eigenem Verschulden.** **AK-34**
(axe null Verstöße) und **AK-38** (lückenlose Ebenen seitenweit) scheitern beide an
OF-10; im Inhaltsbereich ist die Kette lückenlos. **AK-44** scheitert an OF-09 — escaped,
also kein Sicherheitsproblem, aber eine Eingabe erscheint in der Antwort. **AK-20** und
**AK-40** sind redaktionelle Zusagen an einen Text und werden in der QA gelesen.
Nachgemessen an `/presse`, `/open`, `/about`, `/vergleich` und `/community/ideen`: OF-09
und OF-10 treffen **jede** Seite des Projekts.

⚠ **Eine bewusste Abweichung vom Entwurf:** `ReleaseVisibility` ist **dreiwertig**
(`SHOWN`/`SUMMARISED`/`SILENT`) statt des vorgesehenen `public: bool`. Der Bool trägt die
Sammelzeile aus OF-01 nicht — er müsste zwei Bedeutungen tragen, und genau daran hing
BF-89. Erst die Dreiteilung macht `ChangelogCompletenessTest` aussagekräftig: „bewusst
still" ist von „vergessen" unterscheidbar.

**Die Release-Checkliste hat jetzt fünf Punkte** — der neue ist der einzige, den ein
Prüflauf erzwingt. Beide neuen Läufe sind gegengeprüft: Ein entferntes Release färbt rot
und nennt die Version, ein aus **allen vier** Katalogen entfernter Schlüssel ebenfalls —
während `CatalogueCompletenessTest` dabei grün bleibt. Das ist der Beleg, warum es den
zweiten Lauf braucht (BF-98).

Nächster Schritt: `/sdd-qa 07`.

**2026-08-30 · QA von `07`: 48 von 52 bestanden, nicht abgenommen.** Alle elf Randfälle
geprüft (neun belegt, zwei redaktionell nicht herstellbar), Angriffsdurchlauf über alle
acht Punkte. Der Zustand wurde **hergestellt statt abgewartet** — zwölf geplante Ideen mit
gestaffelten Stimmen, eine nie freigegebene, je eine in den vier anderen Status; danach
restlos entfernt.

**Was der Prüflauf belegt, was kein Test konnte:** Eine über den ORM abgelehnte Idee
verschwindet an der **laufenden Anwendung** ohne Deploy und ohne Cache-Leeren (1 → 0
Treffer), eine depublizierte ebenso. Umgekehrt: 13 per SQL **am ORM vorbei** eingefügte
Stimmen bleiben unsichtbar, bis `cache:pool:clear cache.roadmap` läuft — damit sind
AK-46 und AK-47 erstmals unter Produktionsbedingungen belegt, nicht nur im Test.

⚠ **Blockierend ist BF-108, und er sitzt genau dort, wo niemand gemessen hat.** Bei
**768 px** ist der Titel jeder Community-Karte eine **senkrechte Buchstabenkolonne** —
12 px breit, 648 px hoch; beim längsten Titel 2352 px. Bei 320 px (64 px) und 1280 px
(176 px) ist nichts zu sehen; der Fehler lebt in der Mitte. **Es ist BF-107 zum zweiten
Mal**: dieselbe Bauart (Titel neben `shrink-0`-Abzeichen im Flex-Container), die Feature
`06` in zwei Anläufen gelöst hat — Feature `07` baute die Karte neu und begann von vorn.
Daraus zwei neue projektweite Muster: *die Klassenkette gehört ins Design-System*, und
*768 px gehört als dritte Messbreite in jedes Darstellungskriterium* (auch BF-80 wurde
zweimal genau dort übersehen).

**Drei Befunde ohne Codeanteil dieses Features:** **BF-109** (Fußzeile überschreibt mit
`<h4>` → `heading-order` auf jeder Seite, blockiert AK-34 und AK-38) und **BF-110**
(`hreflang` spiegelt die Abfragezeichenfolge, blockiert AK-44) sind **projektweite
Altlasten der App-Hülle** — nachgemessen auf `/presse`, `/open`, `/about`, `/vergleich`
und `/community/ideen`. **BF-111** gehört zu Feature `06`: Eine wartende Idee **ohne
Verfasser** ist öffentlich lesbar (`null !== null` ist `false`), heute nicht erreichbar,
aber die Prüfung ist richtig aus dem falschen Grund — und der vorhandene Test bemerkt es
nicht, weil er nur den Fall *mit* Verfasser kennt.

912 Tests grün, fünf davon neu aus der QA. Nächster Schritt: `/sdd-build 07` mit BF-108.

**2026-08-30 · BF-108 behoben.** `flex-wrap` am Container, `basis-full min-w-0
lg:basis-auto lg:flex-1` am Titel. ⚠ **Der Umbruchpunkt ist `lg:`, nicht `sm:` wie in
Feature `06`** — dort füllt die Karte die Seitenbreite, hier steht sie in einer von drei
Spalten: ab `md:` misst die Spalte 229 px, und mit `sm:` wäre genau der gemessene Fall
stehen geblieben. Das Muster zu übernehmen hätte hier nicht gereicht; es musste
verstanden werden.

Gegen die Reproduktion aus dem Testbericht gemessen: **214 / 269 / 155 / 326 px** bei
320 / 375 / 768 / 1280 px — gleichauf mit den kuratierten Einträgen daneben. Die Höhe des
120-Zeichen-Titels fällt von **2352 px auf 168 px**, die gemessene Karte von 12 × 648 auf
155 × 48 px. 320 px bleibt überlauffrei, axe unverändert.

**Der neue Prüflauf fängt das Muster, nicht den Einzelfall:** `RoadmapCardLayoutTest`
verlangt, dass **keine** Überschrift in einem Flex-Container neben einem
`shrink-0`-Element steht, ohne selbst schrumpfen zu dürfen — geprüft über **beide**
Kartenvorlagen (`/roadmap` und `/community/ideen`). Damit fällt eine dritte Karte dieser
Bauart auf, bevor sie in die QA kommt. Zwei Gegenproben: Klassenkette entfernt → zwei
Fehlschläge, `flex-wrap` entfernt → einer, wiederhergestellt → grün.

**Nicht angefasst, weil außerhalb des Auftrags:** BF-109 und BF-110 (App-Hülle, jede
Seite des Projekts) und BF-111 (Feature `06`). 915 Tests grün. Nächster Schritt:
`/sdd-qa 07` — der dritte Messpunkt 768 px gehört in die Reihe.

**2026-08-30 · Zweiter QA-Durchlauf: 49 von 52, kein neuer Befund — abgenommen.** Geprüft
wurde nicht die Reparatur allein, sondern **ihre Umgebung**, nach der Lehre, die BF-108
selbst geliefert hat: **36 Messpunkte von 320 bis 1440 px** statt vier. Ergebnis: Der
Community-Titel ist auf der **gesamten Strecke** exakt so breit wie die kuratierten
Einträge daneben (Verhältnis 1,00), bei 768 px 155 statt 12 px.

⚠ **Ein Messwert sah nach einem Befund aus und war keiner.** Ab 1024 px fiel das Minimum
über alle Titel auf 91 px — es betrifft ausschließlich den Titel „Kurz" (91 × 24 px, eine
Zeile, lesbar). Ab `lg:` greift `lg:flex-1`, und ein kurzer Titel *soll* schmal sein.
**Die selbst gewählte `lg:`-Annahme des Bauberichts trägt**, an vier Punkten um den
Umbruch herum nachgeprüft.

**Die Gegenprobe zum neuen Prüflauf wurde unabhängig geführt** — mit einem anderen
Eingriff als der Bau: Klassen aus `_board_idea_card.html.twig` (**Feature 06**) entfernt,
Roadmap unberührt → Lauf rot, nennt `/de/community/ideen`. Der Musterlauf fängt also
tatsächlich beide Kartenvorlagen. Daraus ein Hinweis ohne Befundcharakter: Er liegt in
der Testdatei von `07`, prüft aber eine **projektweite** Regel — bei nächster Gelegenheit
gehört er an eine neutrale Stelle, sonst sucht jemand den Fehler am falschen Feature.

⚠ **Das Querscrollen bei 768–832 px ist BF-80, nicht dieses Feature.** Mit ausgeblendetem
`<header>` 0 px Überhang, und auf `/presse`, `/open`, `/about` und `/community/ideen`
identisch (36 → 28 → 20 → 12 → 4 → 0). Erstmals über den vollen Bereich vermessen.

**Drei Kriterien bleiben durchgefallen — alle drei ohne Codeanteil dieses Features:**
AK-34 und AK-38 an BF-109 (Fußzeile mit `<h4>`), AK-44 an BF-110 (`hreflang` spiegelt).
Beide sind *mittel* bzw. *niedrig* und blockieren nach den Regeln der Kette nicht; ihre
Reparatur ist je eine Zeile in `base.html.twig` und verändert **jede** Seite.

915 Tests grün, Prüfdaten restlos entfernt (`SELECT COUNT(*) FROM board_idea` → 0).
Nächster Schritt: **`/sdd-deploy 07`** — ⚠ **erst nach Feature `06`** (VB-01).

**2026-08-30 · Deploy angehalten, BF-112 gefunden und behoben.** Der Preflight lief
vollständig durch; Feature `07` ist committet und nach `dev` gemergt, die
Release-Vorbereitung für **v2026.08.30.3** liegt bereit. **Nichts ging nach
`production`.**

⚠ **Der neue Prüflauf hat beim ersten scharfen Einsatz funktioniert.** Sobald
`2026.08.30.3` in `CHANGELOG.md` stand, wurde `ChangelogCompletenessTest` rot und nannte
die Version — bis Registry-Eintrag und vier Übersetzungen standen. Genau wofür der fünfte
Punkt der Release-Checkliste gebaut wurde.

⚠ **Dabei fiel BF-112 auf, und der Fund gehört dem Release, nicht der QA.** Beide
QA-Durchläufe waren grün, weil beide gegen einen **eingefrorenen** Bestand liefen:
`testChangelogZeigtNeunReleasesUndDieSammelzeile` prüfte mit `assertCount(10, …)` gegen
eine feste Zahl und wäre bei **jedem** Release rot geworden. Ein Prüflauf, der bei jedem
korrekten Vorgang anschlägt, wird nach dem dritten Mal ignoriert — dann fehlt die
Absicherung, für die er gebaut wurde.

**Behoben:** Die Zahl wird aus `ChangelogRegistry` **abgeleitet statt genannt**. Der Lauf
prüft damit mehr als vorher — nicht eine Momentaufnahme, sondern die Kopplung zwischen
Registry und Seite. Zwei Gegenproben: ein weiteres Release → grün, ein vom Template
verschluckter Eintrag → rot. 915 Tests grün.

**Daraus eine Lehre für künftige Prüfläufe:** *Ein Lauf, der eine Liste zählt, gehört
einmal mit einem zusätzlichen Eintrag ausgeführt.* Dieselbe Familie wie die Lehre aus
Feature `05` — den Zustand herstellen, statt auf ihn zu warten —, hier auf den Release
angewandt.

Nächster Schritt: `/sdd-qa 07` über die betroffenen Kriterien (AK-20, AK-21, AK-22),
danach `/sdd-deploy` erneut. ⚠ Die Release-Vorbereitung liegt **uncommittet auf `dev`**
und wartet dort.

**2026-08-30 · Dritter QA-Durchlauf: BF-112 gegengeprüft — und dabei zweimal dieselbe
Bauart daneben gefunden.** AK-20, AK-21 und AK-22 sind belegt (11 Artikel = 10 Releases
plus Sammelzeile, kein stilles Release sichtbar, im Artikeltext einzig „TripAdvisor" als
Großschreibung — ein Produktname). Die Gegenprobe lief **mit einem anderen Eingriff als
der Bau**: alle `SUMMARISED` auf `SILENT`, Sammelzeile fällt weg → grün. Die Ableitung
ist nicht auf den Regelfall geraten.

⚠ **Die Reparatur hat die Stelle behoben, nicht die Lehre angewandt.** Zwei weitere
Prüfläufe tragen denselben Fehler, beide **nachgestellt**: **BF-113** —
`assertCount(8, …)` für die zurückgestellten Punkte wird rot, sobald ein neunter
dazukommt (und OF-03/OF-04 sehen genau das als Regelbetrieb vor). **BF-114** — die
Jahres-Prüfungen nehmen an, dass es nur **ein** Jahr gibt; mit einem Release vom
15.01.2027 werden **zwei** Läufe rot. Das tritt **sicher** ein, nicht nur möglicherweise.

**Daraus ein projektweites Muster** (in `befunde.md`): *Feste Zahlen in Prüfläufen, die
vom wachsenden Bestand abhängen.* Dreimal dieselbe Bauart in einem Feature. Alle drei
sind grün, solange sich nichts ändert — und werden rot, sobald der Regelbetrieb genau
das tut, wofür das Feature gebaut wurde. **Regel: Wer eine Liste zählt, leitet die
erwartete Zahl aus der Quelle ab und führt den Lauf einmal mit einem zusätzlichen Eintrag
aus.** Es ist dasselbe Versäumnis wie bei BF-107 → BF-108: eine Stelle repariert, die
Nachbarschaft nicht mitgenommen.

⚠ **Randnotiz zur Prüfung selbst:** Eine Probe lief zunächst gegen eine **gestoppte
Datenbank** und meldete „actual size 0" — was wie ein Befund aussah und keiner war
(`Connection refused`). Nach dem Start des Containers wiederholt. Festgehalten, weil ein
Prüfbericht auch sagen muss, wo er sich selbst korrigiert hat.

**Abgenommen mit Empfehlung:** Der höchste Grad ist *mittel*, keiner der Befunde trifft
eine Funktion für Besucher — nach den Regeln blockiert das nicht. **BF-114 sollte
trotzdem vor dem Deploy fallen**, weil er garantiert eintritt und dann zwei Läufe rot
sind, ohne dass jemand einen Fehler gemacht hat. 915 Tests grün.

Nächster Schritt: **`/sdd-build 07`** mit BF-113 und BF-114 (empfohlen) **oder**
`/sdd-deploy` — beide Befunde sind erfasst. ⚠ In jedem Fall erst Feature `06`.

**2026-08-30 · BF-113 und BF-114 behoben — dieselbe Regel, drei Stellen.** Alle nach dem
Muster von BF-112: **Die erwartete Zahl wird aus der Quelle abgeleitet, nicht genannt.**
BF-113 zieht sie aus `RoadmapRegistry::shelved()`; BF-114 leitet die Zahl der
zugeklappten Jahre ab (jedes außer dem laufenden) und verlangt die Sammelzeile nur noch
in **ihrem eigenen** Jahr.

⚠ **Eine dritte Stelle kam beim Beheben dazu, die der Testbericht nicht benannt hatte:**
Der Datenlieferant von `testDasLaufendeJahrIstOffenDasFruehereZugeklappt` trug selbst
feste Jahreszahlen (`['2026', 0]`, `['2027', 1]`). Er liefert jetzt zwei Lagen, die es
immer gibt — das jüngste Jahr **mit** Einträgen und eines **ohne**.

**Beide Reproduktionen aus dem Bericht sind grün**, und beide Läufe haben ihre Prüfkraft
behalten: Ein vom Template verschluckter zurückgestellter Punkt macht den einen rot („Die
Seite zeigt nicht die 8 …"), ein fälschlich zugeklapptes laufendes Jahr den anderen („…
müssen 0 von 1 Jahren zugeklappt sein"). 915 Tests grün.

Nächster Schritt: `/sdd-qa 07`, danach `/sdd-deploy`. ⚠ Erst Feature `06`; die
Release-Vorbereitung für `v2026.08.30.3` liegt weiterhin uncommittet auf `dev`.

**2026-08-30 · Vierter QA-Durchlauf: BF-113 und BF-114 halten — und eine
Vollbetriebs-Probe fördert BF-115 zutage.** Statt 25 feste Zahlen zu lesen, wurde **der
Bestand wachsen gelassen**: zwei Releases in einem neuen Jahr, ein neunter
zurückgestellter Punkt, ein neuntes kuratiertes Vorhaben. Beide Reparaturen halten, beide
Läufe haben ihre Prüfkraft behalten.

⚠ **Der eine Fehlschlag war kein Zahlenmuster mehr, sondern ein inhaltlicher Fehler.**
**BF-115:** Ein **zugeklapptes Jahr trägt keine Überschrift**. Das laufende bekommt
`<h2 id="year-…">`, ein früheres nur ein `<summary>` — für einen Screenreader keine
Gliederung. Am ausgelieferten HTML gemessen: `h1 „Changelog"` → `<summary> „2027"` →
`h3 „Probe A"`, also ein Sprung von h1 auf h3 (WCAG 1.3.1).

**Heute unsichtbar, tritt sicher ein:** Solange die Registry ein einziges Jahr führt, gibt
es kein `<details>`. Mit dem ersten Release im Januar 2027 rutscht 2026 hinein und
verliert seine Überschrift — auf einer Seite, die dann längst live ist. ⚠ **Anders als
BF-109 gehört dieser Befund dem Feature**, nicht der Hülle: AK-38 fällt jetzt aus **zwei
unabhängigen** Gründen durch.

**Daraus das zweite Muster dieses Features:** *Ein Zustand, den der Kalender erst später
herstellt, wird heute nicht geprüft.* Drei QA-Durchläufe gegen den eingefrorenen Stand
haben BF-114 und BF-115 nicht gefunden — beide sitzen im selben Zweig, dem zugeklappten
Jahr.

**Neuer Prüflauf `RoadmapYearHeadingTest`**, der die Seite mit einem **frei wählbaren
laufenden Jahr** rendert und damit den Zustand herstellt, den der Kalender erst 2027
liefert. Zwei seiner fünf Fälle sind **absichtlich rot**, bis BF-115 fällt. Beim
Schreiben zweimal nachgeschärft: Der erste Wurf maß die ganze Seite (und schlug an BF-109
an), der zweite hielt die `h3` der Artikel für die Jahresüberschrift.

⚠ **Production-ready: nein — aber nicht wegen des Schweregrads.** BF-115 ist *mittel* und
würde nach den Regeln nicht blockieren; der absichtlich rote Prüflauf lässt jedoch den
Deploy-Preflight an seinem Punkt „Verifikationsbefehl grün" scheitern. Das ist gewollt:
Ein Befund, der garantiert eintritt, soll nicht als Fußnote mitfahren.

Nächster Schritt: **`/sdd-build 07`** mit BF-115 — eine Zeile im Template
(`<summary><h2>…</h2></summary>`), danach ist der Lauf grün.

**2026-08-30 · BF-115 behoben.** `<summary><h2 class="inline">…</h2></summary>` — HTML
erlaubt im `<summary>` Heading-Content, `inline` hält die Überschrift neben dem
Aufklapp-Dreieck (gemessen: 21 px hoch in einem 60 px hohen `<summary>`, kein Umbruch).
Mit **hergestellter Reproduktion** am ausgelieferten HTML nachgemessen: Die Kette lautet
`h1 → h2 „2027" → h3 → h2 „2026" → h3 …` — **keine Sprünge**. Gegenprobe: Überschrift
entfernt → beide Läufe rot. **920 Tests grün**, vorher zwei absichtlich rot.

⚠ **Ein Messfehler von mir, der fast zu einer Falschmeldung geführt hätte.** Der erste
Messbefehl suchte `<h[1-6]>` **und** `<summary>` in einem Ausdruck — dabei greift der
`<summary>`-Zweig zuerst und verschluckt die darin liegende `h2`. Das Ergebnis sah aus
wie ein unveränderter Sprung, während der PHPUnit-Lauf mit echtem DOM-Parser zur selben
Zeit grün war. Erst der Vergleich beider brachte es ans Licht. **Ein Regex ist kein
Parser** — festgehalten, weil derselbe Fehler jede HTML-Messung dieses Projekts treffen
kann.

**Neu offen als OF-11** (nicht behoben, wäre eine neue Anforderung): Der
Aktualitätshinweis unterscheidet **nicht zwischen Vergangenheit und Zukunft** —
`date().diff()` liefert den Betrag. Ein Eintragsdatum, das versehentlich in der Zukunft
liegt, erzeugt „Zuletzt aktualisiert am 15. Januar 2027 — seither sind 136 Tage
vergangen". Kein Kriterium deckt den Fall ab.

Nächster Schritt: `/sdd-qa 07`.

**2026-08-31 · Fünfter QA-Durchlauf: 50 von 52, kein neuer Befund — abgenommen.** Die
Vollbetriebs-Probe wurde weitergetrieben: **drei Jahre** in der Registry (2026, 2027,
2028), eines mit einem stillen Release, nur 2026 mit Sammelzeile. Beide zugeklappten
Jahre tragen ihre `h2`, die Kette ist lückenlos, 920 Tests grün.

**AK-38 ist damit bestanden** — es fiel zuvor aus **zwei** Gründen durch, der
feature-eigene (BF-115) ist behoben. Übrig bleiben AK-34 und AK-44, beide ohne
Codeanteil in diesem Feature: `heading-order` an der Fußzeile (BF-109) und die
`hreflang`-Spiegelung (BF-110), beide in `base.html.twig` und auf jeder Seite.

⚠ **Der methodische Fund dieses Durchlaufs: axe hätte BF-115 nie gefunden.** Mit
zurückgenommener Reparatur gemessen — bei **zugeklappten** Jahren meldet axe nur den
Fußzeilen-Verstoß, der Sprung von h1 auf h3 bleibt unsichtbar; erst **aufgeklappt** sieht
axe ihn. **Ein zugeklapptes `<details>` verbirgt seinen Inhalt vor der Prüfung** — das
gilt für jeden axe-Lauf des Projekts, auch die von `02`, `03` und `05`. Projektweit
nachgesehen (`/open`, `/vergleich`, `/criteria`): **kein verborgener Befund**. Die
Beobachtung bleibt gültig und gehört in künftige Prüfungen: *Ein axe-Lauf sollte
aufklappbare Abschnitte einmal geöffnet messen.*

**Fünf Durchläufe, vier davon mit je einem Fund** — BF-108 (768 px), BF-112/113/114
(feste Zahlen), BF-115 (zugeklapptes Jahr). Jeder wurde sichtbar, weil der Durchlauf
einen Zustand herstellte, den der vorherige nicht angefasst hatte. Der fünfte fand
nichts mehr.

Nächster Schritt: **`/sdd-deploy`** — die Release-Vorbereitung für `v2026.08.30.3` liegt
fertig auf `dev`. ⚠ Erst Feature `06`, dann `07` (VB-01).

**2026-08-31 · Deploy von `v2026.08.31` gescheitert und zurückgerollt — BF-116.** Der
Preflight lief vollständig durch (920 Tests, Prod-Container grün, Assets deterministisch);
dabei fiel auf, dass die gestern vorbereitete Version **falsch datiert** war
(`2026.08.30.3` bei einer Auslieferung am 31.) — korrigiert auf **v2026.08.31** über alle
fünf Stellen der Checkliste.

⚠ **Auf Produktion brach `cache:clear` ab:** *„The target-entity `App\Entity\self` cannot
be found in `App\Entity\BoardIdea#duplicateOf`."* Ursache ist `#[ORM\ManyToOne]` **ohne
`targetEntity`** bei einem Property vom Typ `?self` — Doctrine leitet das Ziel aus dem Typ
ab, und **PHP 8.4** (Produktion) löst `self` dort nicht zur Klasse auf. **Lokal läuft PHP
8.5.2**, dort greift die Auflösung; `cache:warmup --env=prod` und
`doctrine:schema:validate` waren grün.

**Die Wartungsseite blieb wie vorgesehen stehen** (ENDLECH-5), die Seite antwortete mit
503. **Rollback per Revert-Commit**, Lauf grün, Seite wieder online — `/`,
`/de/restaurants` und `/de/open` mit 200, Fußzeile zeigt **v2026.08.30.1**, die neuen
Adressen erwartungsgemäß 404.

⚠ **Die Datenbank blieb unberührt.** Der Abbruch kam im `composer install`-Post-Script,
also **vor** `doctrine:migrations:migrate` — im Protokoll null Migrations-Zeilen. Der
Rollback war deshalb gefahrlos, und die Sicherung wurde nicht gebraucht.

**Daraus das dritte Muster der Sorte „lokal ≠ Produktion":** Nach `mod_dir` (BF-100) und
MySQL 8 gegen MariaDB 10.5 ist es jetzt die **PHP-Version**. Alle drei sind vor dem Deploy
unsichtbar und von keinem Prüflauf erfasst. *Was aus der Laufzeitumgebung kommt —
Webserver, Datenbank, Sprachversion —, ist lokal nicht geprüft, sondern nur nicht
aufgefallen.*

**Feature `06` steht damit auf `review`** (kritischer Befund an ausgeliefertem Code-Stand),
**Feature `07` bleibt `approved`** und ist auslieferbar, kommt aber nicht raus, solange
`06` blockiert (VB-01). Nächster Schritt: **`/sdd-build 06`** mit BF-116 — die Reparatur
ist `targetEntity: self::class`.

**2026-08-31 · BF-116 behoben.** `#[ORM\ManyToOne(targetEntity: self::class)]` —
`self::class` wird zur Übersetzungszeit aufgelöst und ist von der Sprachversion
unabhängig. Doctrine meldet lokal jetzt wie zuvor `App\Entity\BoardIdea`;
`cache:clear --env=prod` bleibt grün. 922 Tests.

⚠ **Der Fehler ist lokal nicht reproduzierbar, und das prägt den Nachweis.** PHP 8.4
steht auf diesem Rechner nicht zur Verfügung (nur 8.3 als Symlink auf 8.5 und 8.5
selbst), und auf 8.5 löst Doctrine `?self` korrekt auf. **Jede verhaltensbasierte
Prüfung bliebe hier blind.** Der Nachweis ist deshalb ein **statischer** Prüflauf:
`MappingSelfTargetTest` verlangt, dass keine Assoziation mit dem Property-Typ `self`
ohne explizites `targetEntity` steht.

**Projektweit geprüft: genau eine Stelle war betroffen.** Fünf weitere Assoziationen
haben kein `targetEntity`, aber auch keinen `self`-Typ — dort löst Doctrine den
Klassennamen problemlos auf.

⚠ **Beim Schreiben des Prüflaufs fiel derselbe Fehler zweimal an:** Das erste Suchmuster
verlangte Klammern hinter dem Attribut und übersah `#[ORM\ManyToOne]` — **ausgerechnet
die Schreibweise, an der BF-116 hing**. Der Lauf prüft deshalb zuerst sich selbst: Er
verlangt, mindestens ein Attribut *ohne* Klammern gefunden zu haben. Zwei Gegenproben:
`targetEntity` entfernt → rot; **eine neue Entity mit demselben Muster** → rot.

**Der endgültige Beleg ist der nächste Deploy** — lokal lässt sich nur zeigen, dass die
Ursache strukturell beseitigt ist.

⚠ **Nebenbefund, vorbestehend:** `doctrine:schema:validate` meldet „schema is not in sync"
— mit **und ohne** meine Änderung identisch. Es ist das dokumentierte Diff-Rauschen
(Index-Umbenennungen an `cuisine`, `ordering_option`, `restaurant`); `board_idea` kommt
darin nicht vor, und „The mapping files are correct" steht daneben.

Nächster Schritt: `/sdd-qa 06`.

**2026-08-31 · QA von `06` nach BF-116: kein neuer Befund — abgenommen.** Der Baubericht
meldete den Fehler als **lokal nicht reproduzierbar** und stützte sich auf einen
statischen Prüflauf. Diese Prüfung hat die Reproduktion **nachgeholt** — mit einem
einzigen Befehl:

```
docker run --rm -v "$PWD":/app -w /app php:8.4-cli php <skript>
```

**Ursache belegt:** `ReflectionProperty::getType()->getName()` liefert unter **8.4.25
`self`**, unter **8.5.2 `App\Entity\BoardIdea`**. **Reparatur belegt, in beide
Richtungen:** Doctrines `AttributeDriver` löst unter 8.4 **ohne** die Angabe zu
`App\Entity\self` auf — Klasse existiert nicht, **wortgleich mit der Produktionsmeldung**
—, **mit** der Angabe zu `App\Entity\BoardIdea`. Kein Symfony-Kernel, keine Extensions,
keine Datenbank nötig.

**Daraus ein projektweites Muster, das mehr wert ist als der Befund selbst:** *Bevor ein
Befund als „lokal nicht reproduzierbar" abgelegt wird, wird die Laufzeitumgebung im
Container nachgestellt.* BF-116 galt als „nur auf Produktion prüfbar" — bis ein
`docker run` in unter einer Minute das Gegenteil zeigte. Für Apache und `mod_dir`
(BF-100) wäre es `php:8.4-apache`.

Der neue Prüflauf wurde mit einer **anderen** Gegenprobe als der Bau geprüft (eine
`OneToOne`-Assoziation mit `self`-Typ) → rot. Er fängt also nicht nur `ManyToOne` und
nicht nur den bekannten Fall. Regression grün: Dublettenzusammenführung, beide
Board-Seiten mit 200, `cache:clear --env=prod` OK, **922 Tests**.

⚠ **Offen bleibt BF-111** (*mittel*, blockiert nicht): Die wartende Idee ohne Verfasser
ist weiterhin öffentlich lesbar; die Zeile steht unverändert in
`BoardController.php:169`.

Nächster Schritt: **`/sdd-deploy`** — beide Features zusammen, `06` vor `07` (VB-01).

**2026-08-31 · Release v2026.08.31 ist live — Features `06` und `07` zusammen.** Der
dritte Anlauf nach dem gescheiterten Deploy vom selben Tag. **Eine Migration** lief mit
(`Version20260830120000`, additiv: `board_idea`, `board_vote`).

⚠ **Der Preflight hatte diesmal einen Schritt mehr — und genau den, der gefehlt hatte:**
das **Mapping gegen PHP 8.4** im Container (`docker run --rm -v "$PWD":/app -w /app
php:8.4-cli`). 15 Entities geprüft, jede Assoziation zeigt auf eine existierende Klasse.
Dieser Schritt hätte BF-116 gefangen, bevor die Seite offline ging.

Auf Produktion nachgeprüft:

- Fußzeile zeigt **v2026.08.31** — der Beleg, dass der neue Container läuft
- **Alle acht neuen Adressen mit 200**: `/{lb,de,fr,en}/roadmap` und `…/changelog`
- `/de/community/ideen` und `…/neu` mit 200 — der Beleg, dass die Migration durch ist
- Kurzlinks `/roadmap` und `/changelog`: **302, ein Sprung**, kein 301 (die Lehre aus BF-100)
- Roadmap inhaltlich wie in VB-02 festgelegt: *In Arbeit* — Öffentliche Roadmap und
  Changelog · *Geplant* — Bewertungen und Kommentare, Kartenansicht, Favoriten ·
  *Angedacht* — Native iOS-App, Chat-Fenster, KI-gestützte Suche, Android-App mit Google-
  und Apple-Anmeldung · **8 Punkte** unter „Bewusst nicht gebaut"
- **Kein Datum an keinem Eintrag** (AK-06) — auf der ausgelieferten Seite gemessen
- Changelog: 11 Einträge, der erste „Roadmap und Changelog · 2026.08.31"; **kein stilles
  Release sichtbar**
- **EC-01 erstmals im Echtbetrieb belegt**: Das Board ist auf Produktion leer, und die
  Spalte „Geplant" zeigt nur die kuratierten Vorhaben — kein leerer Community-Block
- Fußzeile führt beide Seiten, keine Prüfdaten in der Anwendung

⚠ **Der Tag `v2026.08.31` wurde verschoben** (von `a057482` auf `783ae3f`). Das Release
unter der ursprünglichen Marke wurde **nie ausgeliefert** — der Deploy scheiterte an
BF-116 —, und ein zusätzliches `v2026.08.31.1` für einen Fehler, den nie jemand gesehen
hat, hätte die Historie mit einem Phantom belastet.

**Offen, ohne den Betrieb zu beeinträchtigen:** **BF-109** und **BF-110** (Altlasten der
App-Hülle, jede Seite), **BF-111** (wartende Idee ohne Verfasser, Feature `06`),
**BF-103** (das externe Board `endlech.userjot.com` nimmt weiter Einreichungen entgegen —
laut Betreiberentscheidung **nach** dem Deploy abzuschalten, jetzt fällig) und **OF-11**
(Aktualitätshinweis bei einem Datum in der Zukunft).

**2026-08-30 · Roadmap-Pflege im Admin: erwogen, bewusst vertagt — keine Spec.** Der
Wunsch, die drei Spalten und den Block „Bewusst nicht gebaut" in der Verwaltung zu
pflegen, kehrt eine **ausdrücklich begründete Entwurfsentscheidung** von `07` um
(Decision Log 4: „Kuratierte Vorhaben stehen im Code", Alternative *Entität mit
Verwaltungsmaske* verworfen). Betroffen wären 16 Einträge und **128 Texte in vier
Sprachen**, die heute im Katalog liegen und von `RoadmapCatalogueTest` erzwungen werden.

**Entscheidung: erst `07` ausliefern, dann anhand der Erfahrung entscheiden.** Ob die
Pflege im Code wirklich stört, zeigt sich nach ein paar Releases — und beantwortet die
Frage mit Beobachtung statt mit Vermutung. Es wurde **keine Spec geschrieben und kein
Feature angelegt**; `07` bleibt unverändert `approved`.

**Der Zuschnitt steht aber schon fest, falls es gebaut wird** — und er ist der schmale:

| Frage | Entscheidung |
|---|---|
| Umfang | **Nur verschieben und Reihenfolge.** Kein Texteingabefeld im Admin |
| Texte | **bleiben im Katalog.** Keine Migration, kein Datenverlust |
| Changelog | **bleibt im Code.** AK-26 verlöre sonst seine Grundlage — ein Prüflauf kann eine Datenbank nicht gegen `CHANGELOG.md` halten |

⚠ **Das ist der entscheidende Zuschnitt, nicht eine Detailfrage.** Solange nur die
*Zuordnung* verwaltet wird und die Texte im Katalog bleiben, bleiben beide Zusagen
strukturell erhalten: die vier Sprachen je Eintrag und die Begründungspflicht (AK-05,
AK-29). Bei voller Pflege im Admin fielen beide weg — ein Eintrag ohne Begründung und
eine Roadmap, die auf drei von vier Sprachfassungen unvollständig ist, wären erstmals
möglich. **Wer das Thema später aufgreift, beginnt hier und nicht bei der Maske.**

**2026-08-30 · Alle sieben offenen Fragen von `07` entschieden — das Feature ist
baubereit.** VB-02 und VB-03 sind damit erfüllt, T07 und T08 stehen nicht mehr still.
Die Spaltenzuordnung folgt dem PRD-Abschnitt „Vorschlag: Reihenfolge" (Bewertungen ·
Karte · Favoriten unter *Geplant*, iOS · Chat-Widget · KI-Filter · Android unter
*Angedacht*), „In Arbeit" trägt das Feature selbst. Der Changelog startet mit **neun**
öffentlichen Releases plus einer Sammelzeile „Aufbau der Plattform"; alles Übrige trägt
den Vermerk *still*. Der Zwischenspeicher hält **3600 s** — der Listener deckt die
Änderungen ab, die Dauer ist nur das Netz.

**Zwei Entscheidungen haben je ein Kriterium nachgetragen** — damit sind es **52**:
**AK-51** (ein Satz neben dem Repo-Verweis, was den Leser dort erwartet, OF-05) und
**AK-52** (die Auswahlregel der Community-Ideen steht **immer** über der Gruppe, auch
bei weniger als zehn, OF-06). Beide sind in `design.md` und `tasks.md` zugeordnet; die
Abdeckung ist maschinell gegengeprüft und lückenlos.

⚠ **OF-02 ist entschieden und hat einen neuen offenen Punkt hinterlassen.**
„Bewertungen und Kommentare" steht auf der Roadmap, aber **ohne Bezug auf das
Werbeversprechen** der Startseite. Damit bleibt Risiko 1 aus dem PRD unberührt: Die
Startseite wirbt weiter mit „Bewerten" und „Echte Bewertungen von echten Besuchern",
und das Produkt kann es nicht. Festgehalten als **OF-08** in `spec.md`. Es gehört in
ein eigenes Vorhaben — entweder die Funktion bauen oder die Texte anpassen —, **nicht
in Feature `07`**; hier ist bewusst keine Feature-Zeile dafür angelegt worden, weil das
eine neue Anforderung wäre und Michaels Entscheidung braucht.

**2026-09-05 · Betriebsdurchgang nach dem ersten Deployment** (`/sdd-betrieb`).
Eingerichtet: **Überwachung der Messenger-Warteschlange** (`app:messenger:watch`, täglich
07:20 aus dem `marketing`-Zeitplan) — der Ausfall, den `CLAUDE.md` selbst als „lautlos"
beschreibt und an dem beide Mails von Feature 08 hängen. Beim Auslösen des Alarms fiel
ein Konstruktionsfehler auf: `MailerInterface` schiebt die Warnung über den Messenger,
sie hätte also in genau der Warteschlange gelegen, vor der sie warnt (gemessen: 30 → 31).
Umgestellt auf `TransportInterface`.

Datenschutzunterlagen nachgezogen: Feature 08 ins Verarbeitungsverzeichnis, `ORIGIN` und
`ORGANISATION` im Brevo-Abschnitt berichtigt, **Cloudways → Coolify** (der Eintrag stand
seit dem Hosterwechsel am 2026-09-02 falsch). Vier offene Punkte mit Frist (DS-01 bis
DS-04), drei Betriebslücken beschrieben (BE-01 Uptime, BE-02 Analyse, BE-03 Sicherungen).

**Feature `09` aufgenommen:** Produktanalyse gehört als Feature auf die Roadmap, nicht in
einen Betriebsdurchgang — ein Analyse-Skript berührt App-Hülle, `/legal` und womöglich
das Einwilligungsbanner. ⚠ Das PRD schließt Web-Analytics ausdrücklich aus; eine
Einführung widerspricht ihm, solange es nicht mitgezogen wird.

**2026-09-05 · Feature `08` ausgeliefert** — `v2026.09.05`, auf Produktion nachgeprüft.
`/app` leitet sprachfrei weiter, die Seite lädt in allen vier Sprachen ohne rohe
Schlüssel, das Formular trägt beide Plattform-Radios und den Honeypot, `/open.json`
liest die neue Tabelle (also ist die Migration durch), und die Verwaltungsroute weist
anonyme Aufrufe ab.

⚠ **Dabei hat sich eine Aussage in `CLAUDE.md` als falsch erwiesen:** Coolify beobachtet
`master` **nicht** — das Ausrollen wird von Hand angestoßen. Nach dem Push geschah zehn
Minuten lang nichts, und das sah aus wie ein fehlgeschlagener Build. Korrigiert.

⚠ **Ein Punkt der Nachprüfung steht aus:** ein echter Absendevorgang mit Mailversand.
Er legt einen echten Datensatz an und verschickt eine echte Mail — das gehört dem
Betreiber, nicht einem automatisierten Durchgang.

**2026-09-05 · Feature `08` abgenommen** (dritter QA-Durchlauf): 58 von 58 Kriterien,
**kein offener Befund**. BF-122 ist behoben und über vier Sonden gegengeprüft — darunter
der vollständige Missbrauchsweg über HTTP und zehn Erneuerungsrunden. Keine der sechs
Reparaturen ist zurückgekommen; 985 Tests grün. AK-44 bleibt *nicht prüfbar* (der
Test-Override hebt jeden Limiter auf 10000) und gehört in die Nachprüfung auf Produktion.

**2026-09-05 · Status von `08` auf `review` zurückgesetzt.** `approved` beschrieb den
Stand nicht mehr: Sobald ein Befund zur Behebung ansteht, ist das Feature nicht
abgenommen, unabhängig von seinem Grad. Die Korrektur gehört zur Entscheidung im
Deploy-Preflight und hätte dort schon erfolgen müssen — nachgeholt beim nächsten
`/sdd-build`, weil dessen Eingang sonst formal verschlossen gewesen wäre.

**2026-09-05 · Auslieferung von `08` angehalten — Preflight.** Der Betreiber hat
entschieden, **BF-122 vor dem Release zu beheben**. Formal blockiert der Befund nicht
(Grad *mittel*), die Entscheidung geht darüber hinaus. Es wurde nichts committet, kein
Release erzeugt und nichts ausgeliefert; der Stand liegt unverändert auf
`feature/08-app-warteliste`.

Zwei Preflight-Punkte waren zum Zeitpunkt des Abbruchs ohnehin offen: das
Arbeitsverzeichnis (53 Dateien nicht committet) und der Versionsstand — alle fünf
Release-Stellen zeigen noch auf `2026.09.02`. Beide gehören in den Release-Durchgang
**nach** der Reparatur, nicht davor: Der Code ändert sich noch.

Bestätigt und damit kein Hindernis mehr: Der Post-Deployment-Command für die Migrationen
steht in Coolify, und `APP_TESTFLIGHT_URL` ist dort hinterlegt. Die Freigabe, den Merge
nach `master` beim nächsten Anlauf vollständig durchzuziehen, liegt vor.

**2026-09-05 · Feature `08` abgenommen** (zweiter QA-Durchlauf): 57 von 58 Kriterien,
alle fünf Befunde des ersten Laufs behoben und gegen ihre Reproduktion geprüft. **Vier der
fünf Reparaturen sind nebenwirkungsfrei; eine hat BF-122 erzeugt** — `renewConfirmationWindow()`
setzt `createdAt` zurück, und daran hängt außer der Token-Frist auch die 30-Tage-Aufbewahrung.
Grad *mittel*, blockiert nicht, gehört aber vor dem Release entschieden.

**2026-09-05 · Feature `08` geprüft — nicht abgenommen** (erster Durchlauf). 53 von 58 Kriterien bestanden,
vier durchgefallen, eines nicht prüfbar. Drei Befunde mit Grad *hoch*, und alle drei liegen
auf demselben Weg: dem Umgang mit einer Adresse, die schon einmal eingetragen wurde.
**BF-119 betrifft nicht nur `08`** — die Gegenprobe am Partner-Formular zeigt dieselbe
Ausnahme; alle vier Formulare des Projekts prüfen E-Mail-Adressen großzügiger, als der
Mailversand sie akzeptiert.

**2026-09-04 · Feature `08` aufgenommen und spezifiziert.** Dritte Warteliste neben Partner
(B14) und Organisationen (B15), diesmal für die mobile App. Sie teilt deren Mechanik
(`WaitlistConfirmationService`, `WaitlistEntryInterface`, Abmeldeweg aus BF-37) und behebt
im selben Zug zwei Fehlbestände, die dort offen sind: der Bestätigungstoken läuft ab
(FB-03) und nie bestätigte Einträge werden nach 30 Tagen tatsächlich gelöscht (FB-02) —
AK-49 verlangt ausdrücklich den *Aufruf* des Aufräumlaufs, nicht bloß seine Existenz.

## Inventar

| ID | Feature | Prio | Status | Abhängig von | Zuletzt |
|---|---|---|---|---|---|
| 01 | Betroffenenrechte — Konto löschen, Daten exportieren, Passwort zurücksetzen | P0 | **deployed** | B01, B04, B19 | 2026-09-12 · live in `v2026.09.12.1`, auf Produktion nachgeprüft: Reset mit RFC-widriger Altadresse **302 in 0,217 s** statt 500 (BF-138), Mindestdauer greift (BF-137) |
| 02 | Barrierefreiheit der Plattform (EN 301 549 / RAWeb) | P0 | **deployed** | B01–B26 | 2026-11-14 · **BF-206 und Rest von BF-203 zur Behebung freigegeben** (Betreiber, über 17/BF-217): globale Fokusregel in `@layer base`, wird mit `/sdd-build 17` behoben — wirkt auf jede Vorlage mit eigener Fokusfarbe — 2026-09-15 · **Rückmeldeweg der Barrierefreiheitserklärung nennt `support@endlech.lu`** (vorher `info@`, existiert nicht), live in `v2026.09.15.1`. ⚠ Barriere-Meldungen gehen an `CONTACT_EMAIL` — Wert in Coolify, von außen nicht prüfbar. — 2026-08-29 · live in v2026.08.29 |
| 03 | Vergleichsseiten (vs. Google Maps, Wheelmap, TripAdvisor) | P1 | **deployed** | B05, B13, B24, B16, 02 | 2026-08-29 · live in v2026.08.29, auf Produktion nachgeprüft |
| 04 | Marketing-Kontakte in Brevo | P1 | **deployed** | B01, B14, B15, B22, 01 | 2026-11-14 · **Offene Fragen (`/sdd-klaeren`, Betreiber):** OF-04 und OF-05 als erledigt festgestellt; OF-03 ✖ Öffnungs- und Klickverfolgung in Brevo aus (Handlung des Betreibers, offen bis bestätigt); OF-06 ⏳ bis 2028-08-30 (Vorschlag); OF-07 ⏳ bis zum ersten UTM-Link auf `/organisationen`; OF-08 ✔ Herkunftssatz je `ORIGIN`; OF-09 ⏳ bis zur ersten Sentry-Meldung — **BF-169 zur Behebung freigegeben** (Betreiber): wird mit `/sdd-build 12` behoben (gleiche Logik wie BF-185) — 2026-08-30 · live in v2026.08.30, Migrationen durch, auf Produktion belegt |
| 05 | Presse-Kit | P2 | **deployed** | B13, B16, B24, 02, 03 | 2026-12-05 · **Ausgeliefert 2026-12-05 (`ac6dafa`, ohne Release, Footer bleibt `v2026.11.14`):** Abschnitt „In den Medien“ (AK-45, #173), erster Bericht Luxembourg Times; auf der Produktion nachgeprüft (`/de/presse` trägt `#medien`) — 2026-09-15 · **Violett entschieden: `#9333ea`**, live in `v2026.09.15.1` (#137) — `material.allowed_3` in fünf Sprachen, Paket neu gepackt; auf der Produktion nachgeprüft. — 2026-09-15 · **OF-11 entschieden: `#01b6ed`**, live in `v2026.09.15` (#135) — Schriftzug beider Wort-Bildmarken und `material.allowed_3` in fünf Sprachen, Paket neu gepackt, `CACHE_VERSION` v4. Neu offen: Violett `#7c3aed` (Bedingungen) gegen `#9333ea` (Logo). — 2026-08-30 · live in v2026.08.30.1, auf Produktion nachgeprüft |
| 06 | Community Feedback Board | P1 | **deployed** | B01, B02, B19, B21, B24, 01, 02 | 2026-12-27 · **BF-262 und BF-263 behoben und nachgeprüft** (fünfte QA von 16), noch nicht ausgeliefert; neu BF-264 (*niedrig*, offen) — 2026-12-27 · Entscheidungen (`/sdd-klaeren 16`, Betreiber): **BF-262 und BF-263 zur Behebung freigegeben**, AK-36 neu gefasst (eigene Mail beim Zusammenführen einer wartenden Idee), wird mit `/sdd-build 16` behoben — 2026-12-26 · Entscheidung (`/sdd-klaeren`, Betreiber): **BF-221 zur Behebung freigegeben**, wird wie BF-209 mit `/sdd-build 16` behoben — 2026-11-14 · **BF-209 zur Behebung freigegeben** (Betreiber): wird mit `/sdd-build 16` behoben, nicht in einem eigenen Auftrag an 06 — 2026-08-31 · live in v2026.08.31, auf Produktion nachgeprüft |
| 07 | Öffentliche Roadmap und Changelog | P2 | **deployed** | 06, B13, B16, B24, 02, 03, 05 | 2026-10-31 · **Roadmap-Durchsicht ausgeliefert mit `v2026.10.31`** (PR #145, Coolify `fddc8e4`, App und Worker, beide `running:healthy`; im Changelog `SILENT` wie `v2026.09.12.3`). Nachgeprüft auf der Produktion: Footer `v2026.10.31`, `/roadmap` in fünf Sprachen 200 — „In Arbeit“ leer mit Leertext, unter „Geplant“ die Features 13 und 14, keine rohen Schlüssel; `/de/changelog` ohne Eintrag für die Version, fremde ID 404 ohne Stacktrace, keine Testdaten, Anmeldedeckel greift, Stylesheets 200. Keine Migration — 2026-08-31 · live in v2026.08.31, auf Produktion nachgeprüft |
| 09 | Produktanalyse (Plausible/Umami oder PostHog) | P2 | **deployed** | 02, B26, B13 | 2026-10-31 · **In Feature 11 aufgegangen** — Umami live seit `v2026.09.14.2`, der Eintrag `usage_analytics` ist seit Feature 11 nicht mehr auf `/roadmap` (BE-02 in `docs/datenschutz.md`). Keine eigene Spec; die Zeile bleibt als Herkunft, nichts mehr zu tun — 2026-09-12 · aus `/sdd-betrieb` — Entscheidung offen, siehe `docs/datenschutz.md` BE-02. Seit `v2026.09.12.3` öffentlich als `usage_analytics` in „Angedacht“ auf `/roadmap`, mit der Zusage „nur ohne Cookies und ohne Personendaten“ — eine Spec muss sich daran halten |
| 10 | Sitemap und robots.txt (Auffindbarkeit in Suchmaschinen) | P1 | **deployed** | B05, B06, B13, B24, 03, 05, 06, 07 | 2026-09-13 · **Deployed mit `v2026.09.13`** (#125, #126), auf der Produktion nachgeprüft: Sitemap 96 Einträge und Schema gültig, canonical/Sprachverweise/noindex wie spezifiziert, BF-147 ohne Abweichung, Deckel bei Nr. 61 (`qa/10/produktion-2026-09-13.md`). **Offen beim Betreiber:** T17/T18 in der Search Console (AK-24/25), OF-05 bis OF-08. — 2026-09-13 · **QA-Nachprüfung: BF-147 behoben und nachgeprüft** (384 Abrufe ohne Abweichung, Regression 26/26, 1195 Tests), Production-ready ja. Offen: BF-148/OF-08, OF-05–07, AK-24/25 nach dem Deploy. Vor `/sdd-deploy 10` den Fix-Branch committen und nach `main` mergen. — 2026-09-13 · BF-147 behoben auf `fix/bf-147-seitenzahl` (Status auf Entscheidung des Betreibers von `approved` zurückgenommen), 1194 Tests grün; BF-148 und die Board-Frage als OF-08/OF-07 an den Betreiber. Nächster Schritt `/sdd-qa 10`. — 2026-09-13 · **QA: 23/25 bestanden, 2 nicht prüfbar (Search Console nach dem Deploy), Production-ready ja.** Befunde BF-147 (mittel, Seitenzahl-Regel auf jeder Seite) und BF-148 (niedrig, EC-05), beide nicht blockierend — empfohlen: vor dem Deploy beheben. Geprüft im Produktionsmodus, Prüfwerkzeug `qa/10/`. — 2026-09-12 · Bau abgeschlossen auf `feature/10-sitemap-robots`, nicht committet: 16 von 18 Aufgaben (T17/T18 nach dem Deploy), 1187 Tests grün, Abschlussbericht am Ende von `tasks.md`. Offen: OF-05, OF-06. Nächster Schritt `/sdd-qa 10`. Aufgabenplan: 18 Aufgaben in fünf Ebenen plus zwei Plattformaufgaben nach dem Deploy, alle 25 Kriterien zugeordnet. Systemdesign mit 25 von 25 Kriterien abgedeckt; OF-01 und OF-04 beim Entwurf entschieden (AK-13, AK-15, AK-16 nachgefasst). Offen und nicht blockierend: OF-02 sprechende Adressen, OF-03 `www` ohne Weiterleitung. Spec mit 25 Kriterien abgenommen. Anlass: Google Search Console für `endlech.lu` eingerichtet, aber `/robots.txt` liefert 404 und eine Sitemap gibt es nicht. Vorstufe zum Growth-Loop |
| 11 | Nutzung messen, ohne zu verfolgen (Umami) | P2 | **deployed** | 07, 10 | 2026-09-14 · **live in `v2026.09.14.2`, auf der Produktion nachgeprüft** — Weiterleitung an Umami 200 mit Sitzungs-Token (dritter Anlauf: Variable im Container leer, dann erster Aufruf nach Umami-Start über dem Zeitlimit), Messregel, `/legal` vier Sprachen, Changelog, Deckel 429. OF-01, OF-05, OF-06, OF-08 vom Betreiber entschieden (Decision Log #29–#32). Abnahme T44 vom Betreiber bestätigt. Offen beim Betreiber: T33, T34, T43. — 2026-09-14 · **QA-Nachprüfung 3 (Überarbeitung Umami-Domain): Production-ready ja, kein Befund** — gegen Umami 3.3.1 ohne Einstellungen hinter Traefik: LU und FR in zwei Sitzungen trotz untergeschobener Adresse, Zertifikatsprüfung weist falschen Namen und selbst signiert ab, `mcp-umami` ohne Adresse, 1336 Tests grün, Code-Review ohne Fund. Nicht prüfbar bis zu den Betriebsschritten: AK-26 am echten VPS, AK-28, AK-41, AK-35, AK-32, AK-34. Nächster Schritt T32–T34, dann `/sdd-deploy 11`. — 2026-09-14 · **Überarbeitung gebaut (T35–T41)** auf `feature/11-umami-domain`, nicht committet: Feld `ip` im Zählaufruf, Zertifikatsprüfung statt Schlüsselbindung, `APP_UMAMI_UPSTREAM_PIN` entfernt, `/legal` mit Region/Stadt und monatlich, `mcp-umami` ohne Adresse in Ausgaben. 1336 Tests grün; Selbsttest gegen Umami 3.3.1: LU und FR in zwei Sitzungen. Offen beim Betreiber T32–T34, T42–T44. Nächster Schritt `/sdd-qa 11`. — 2026-09-14 · **Aufgabenplan der Überarbeitung:** T32–T44 — Betrieb T32–T34 (Route, Konten mit 2FA, Zugangsdatei), Ebene 2 T35/T36 (Kürzung, Weiterleitung mit `ip` und Zertifikatsprüfung, PIN entfällt), Ebene 3 T37, Ebene 5 T38–T40 (Text Stadt/monatlich, Datenschutz, CLAUDE.md), extern T41 (`mcp-umami` ohne Domain), Plattform T42–T44. Alle 42 Kriterien abgedeckt; T01–T05, T29–T31 überholt. Nächster Schritt `/sdd-build 11`. — 2026-09-14 · **Entwurf überarbeitet:** Weiterleitung an die Umami-Domain mit gewöhnlicher Zertifikatsprüfung (Schlüsselbindung und `APP_UMAMI_UPSTREAM_PIN` entfallen); Besucheradresse als Feld `ip` im Zählaufruf (an Wegwerf-Instanz 3.3.1 nachgestellt: ohne `ip` alle Besucher in einer Sitzung und im falschen Land); Umami-Vorgaben für Ort (Stadt) und Sitzung (monatlich); `mcp-umami` im globalen Skill ohne Domain in Ausgaben; fünf neue Betriebsschritte. Alle 42 Kriterien abgedeckt. Nächster Schritt `/sdd-tasks 11`. — 2026-09-14 · **Spec überarbeitet: vorhandenes Umami über seine eigene Domain** statt eigenem Zähl-Eingang, Firewall, Länderdatei und Tunnel; der zweite VPS wird darüber hinaus nicht verändert. Weiterleitung über endlech.lu bleibt; Ort jetzt Land, Region und Stadt (offen in `/legal`); Growth-Loop mit Lese-Benutzer über die Domain; Betreiberkonto mit 2FA; Direktaufrufe an die Domain hingenommen. Geändert AK-04/24/26/27/31/39, entfallen AK-38, neu AK-40–42, EC-08, OF-08. ⚠ `v2026.09.14.1` (alte Fassung, Messung aus) liegt auf `master` und wird **nicht** ausgerollt. Nächster Schritt `/sdd-architektur 11`. — 2026-09-14 · **QA-Nachprüfung 2: BF-152 bestätigt behoben, Production-ready ja** — gesperrte Sperrdatei ergibt 202, kein hängender Platz, der eine Platz hält; 1330 Tests grün, kein Review-Fund. Kriterien unverändert (28 · AK-15 teilweise bis B15 ausgeliefert · 10 nicht prüfbar). Nächster Schritt `/sdd-deploy B15`, dann `/sdd-deploy 11`. — 2026-09-13 · Auf Entscheidung des Betreibers von `approved` über `review` zurückgenommen; **BF-152 behoben** (nicht committet): defekte Sperre ergibt 202 statt 500, am laufenden Server nachgeprüft, 1330 Tests grün. Nächster Schritt `/sdd-qa 11`. — 2026-09-13 · **QA-Nachprüfung: BF-149 und BF-150 bestätigt behoben, Production-ready ja** — 28 bestanden, AK-15 teilweise (Zielgruppenseiten blockiert durch BF-151 in B15), 10 nicht prüfbar (zweiter VPS). Neu BF-152 (mittel, 500 bei defekter Sperre). Bedingungen: `APP_UMAMI_*` erst nach T01–T05, Instanz-Kriterien beim Scharfschalten belegen. Empfohlen zuerst `/sdd-build B15 BF-151 beheben`. — 2026-09-13 · **BF-149 und BF-150 behoben**, nicht committet: ein Platz für die Weiterleitung (hängender Eingang hält nur noch einen Aufruf, Seite 1,8 s → 0,06 s), Trichterschritte mit führendem Stern (gegen frische Umami-3.3.1-Instanz nachgeprüft). 1324 Tests grün. Neu OF-07 (Trichtertabelle in `design.md`). Nächster Schritt `/sdd-qa 11`. — 2026-09-13 · **QA: 27 bestanden, 2 durchgefallen, 10 nicht prüfbar (zweiter VPS, T01–T05), Production-ready nein.** BF-150 (hoch): Trichter mit `*` mitten im Pfad zählen in Umami 3.3.1 null — AK-14/AK-15. BF-149 (mittel): hängender Zähl-Eingang hält gleichzeitige Anfragen bis 3,7 s, Seite wartete 2 s. Zählweg sonst angriffsfest (34/34 Browser, 32/32 Angriffe, AK-37 unter fünf Bedingungen). Geprüft gegen lokalen Umami-3.3.1-Nachbau (`qa/11/umgebung.md`). Nächster Schritt `/sdd-build 11 BF-149 und BF-150 beheben`. — 2026-09-13 · aufgenommen: Betreiber entscheidet Umami, **selbst gehostet auf dem zweiten VPS** (neben Uptime Kuma). Löst BE-02 und den Roadmap-Eintrag `usage_analytics` ein; die öffentliche Zusage „ohne Cookies und ohne Personendaten" ist die Bedingung. ⚠ Widerspricht dem PRD (schließt Web-Analytics aus) — PRD zieht mit. Liefert die Events für Loop 2 des Growth-Loops. — 2026-09-13 · **Spec geschrieben** (`features/11-nutzungsmessung/spec.md`): 39 AK, 7 EC; OF-01 bis OF-04 am selben Tag entschieden (vorsichtige Formulierung in `/legal`, VPS in Deutschland, Loop baut Tunnel selbst, Ausfall als AK-37). ⚠ Vor dem Deploy: `/sdd-betrieb` prüft die Roadmap-Zusage und die unbegrenzte Aufbewahrung. Messung über endlech.lu geleitet (Kuma-VPS bleibt verborgen), Oberfläche nur per SSH-Tunnel. — 2026-09-13 · **Entwurf** (`design.md`): Zählskript als Datei, Weiterleitung `POST /api/send` mit Prüfung nach Ereigniskatalog, TLS mit Schlüsselbindung zum zweiten VPS, Länderdatenbank, Sitzungskennung täglich, Tunnel im MCP-Server. Abdeckung 39/39, neun AK an Betriebsschritten. — 2026-09-13 · **Aufgabenplan** (`tasks.md`): 31 Aufgaben — T01–T05 Betrieb auf dem zweiten VPS (vor der QA), fünf Ebenen T06–T27, T28 im Skill `growth-loop`, T29–T31 rund um den Deploy. Abdeckung 39/39 in beide Richtungen maschinell geprüft. — 2026-09-13 · **Bau abgeschlossen** auf `feature/11-nutzungsmessung`, nicht committet: T06–T28 erledigt, 1317 Tests grün, Selbsttest im Produktionsmodus; offen T01–T05 (zweiter VPS, Betreiber) und T29–T31. Neue offene Fragen OF-05 (Dubletten zählen als Eintragung), OF-06 (Rechtsgrundlage in `/legal`). Nächster Schritt: Betriebsschritte T01–T05, dann `/sdd-qa 11` |
| 08 | Warteliste für die mobile App (iOS-Beta / Android) | P1 | **deployed** | B14, B22, B24, 02, 04 | 2026-09-05 · live in v2026.09.05, auf Produktion nachgeprüft |
| 12 | Onboarding für neue Nutzer — Einführung nach der ersten Anmeldung, Newsletter-Schalter im Profil, Willkommens-Mail aus Brevo | P1 | **deployed** | B01, B02, B04, B06, B11, B19, 01, 02, 04, 08, 11 | 2026-12-25 · **Ausgeliefert 2026-12-25** (PR #187, `5bc266f`, App und Worker aus `main`, ohne Release: Footer bleibt `v2026.11.14`; keine Migration). Nachgeprüft: Datenschutztext in fünf Sprachen, 14 öffentliche Adressen, Worker gesund, keine neue Sentry-Meldung; Anmeldung und Abbestellen live nicht durchgespielt — 2026-12-25 · **QA, achte Nachprüfung: 56/69 bestanden, 0 durchgefallen, 13 nicht prüfbar, 10/10 Randfälle — Production-ready ja.** BF-255 und BF-256 behoben, kein neuer Befund, keiner mehr offen. Neu gemessen: Adresswechsel und Widerruf (3360 gleichzeitige Paare ohne Abweichung), Suite (2950 Tests, 0 Fehlschläge) und Zustandssuche; übrige Kriterien vom selben Tag übernommen. Keine Migration, PR #187. Nächster Schritt `/sdd-deploy 12`; OF-10 und OF-11 beantwortet — 2026-12-25 · **Neunter Auftrag: BF-255 und BF-256** behoben, auf `fix/12-restbefunde`; 2950 Tests, 0 Fehlschläge, keine Migration; nächster Schritt `/sdd-qa 12` — 2026-12-25 · **QA, siebte Nachprüfung: 56/69 bestanden, 0 durchgefallen, 13 nicht prüfbar, 10/10 Randfälle — Production-ready ja.** BF-251 bis BF-254 behoben. Neu, beide *niedrig*: BF-255 (vorbestehend, durch den Bau häufiger) und BF-256 (wackelnder Prüflauf aus dem Bau). 2929 Tests, ein Lauf ohne Fehlschlag, einer mit 2 (BF-256). Nichts eingecheckt, keine Migration. Nächster Schritt `/sdd-klaeren 12` (BF-255, BF-256, OF-10), `/sdd-deploy 12` geht auch vorher — 2026-12-25 · **Achter Auftrag: BF-251 bis BF-253** und das im Bau gefundene BF-254 behoben, auf `fix/12-restbefunde`; 2927 Tests, 0 Fehlschläge, keine Migration; nächster Schritt `/sdd-qa 12`; die ausgelieferte Fassung läuft bis zum nächsten Deploy unverändert — 2026-12-24 · **QA, sechste Nachprüfung: 56/69 bestanden, 0 durchgefallen, 13 nicht prüfbar, 10/10 Randfälle — Production-ready ja.** BF-243, BF-245, BF-246, BF-248, BF-249 und BF-250 behoben. Drei neue, alle vorbestehend: BF-251 (*mittel*), BF-252 und BF-253 (*niedrig*). 2791 Tests, 0 Fehlschläge. Nichts eingecheckt, keine Migration. Nächster Schritt `/sdd-build 12` für BF-251 bis BF-253 (nicht blockierend) — 2026-12-24 · **Fehlerauftrag BF-243, BF-245, BF-246** (Betreiber), im Bau dazu BF-248, BF-249 und BF-250 gefunden und behoben, auf `fix/12-restbefunde`; nächster Schritt `/sdd-qa 12`; die ausgelieferte Fassung läuft bis zum nächsten Deploy unverändert — 2026-12-23 · **Ausgeliefert 2026-12-23** (PR #184, `e33adb8`, App und Worker aus `main`, ohne Release: Footer bleibt `v2026.11.14`; keine Migration). BF-244, BF-242 und BF-247 sind damit auf der Produktion geschlossen. Nachgeprüft von außen: Seiten in fünf Sprachen, neue Messdatei ausgeliefert, acht Seiten bei 375 px ohne Konsolenfehler, Anmeldedeckel, geschützte Wege, 404-Seite, Container gesund, kein neuer Sentry-Fehler. **Nicht nachgeprüft:** der Hauptweg mit echtem Konto (Anmeldung, Einführung, Newsletter) — 2026-12-23 · **QA, fünfte Nachprüfung: 56/69 bestanden, 0 durchgefallen, 13 nicht prüfbar, 10/10 Randfälle — Production-ready ja.** BF-242, BF-244 und BF-247 behoben, OF-08 und OF-09 bestätigt, kein neuer Befund. Zurückgestellt bleiben BF-243, BF-245, BF-246 (*niedrig*). 2629 Tests, im Endstand 0 Fehlschläge. ⚠ BF-244 liegt bis zur Auslieferung weiter auf der Produktion. Nichts eingecheckt, keine Migration. Nächster Schritt `/sdd-deploy 12` — 2026-12-23 · **Sechster Auftrag gebaut** (`/sdd-build 12`, nicht eingecheckt): OF-08, OF-09 und BF-247, im Browser mit altem und neuem Stand belegt, 2629 Tests grün. Nächster Schritt `/sdd-qa 12` in frischer Session (dazu BF-242 und BF-244) — 2026-12-23 · **Entscheidungen (`/sdd-klaeren 12`, Betreiber):** OF-08 ✔ und OF-09 ✔ — ein Konto mit nie bestätigter Adresse löscht weder App-Vormerkung noch Marketing-Kontakt dieser Adresse und bekommt die Vormerkung nicht im Export (`08/AK-50`, `08/AK-51`, `04/AK-14` neu gefasst, noch nicht gebaut). BF-247 zur Behebung freigegeben; BF-243, BF-245, BF-246 zurückgestellt bis zum nächsten Auftrag in `src/Marketing`. Keine offenen Fragen. Nächster Schritt `/sdd-build 12` (OF-08, OF-09, BF-247), danach `/sdd-qa 12` — 2026-12-23 · **Fünfter Fehlerauftrag gebaut** (`/sdd-build 12`, nicht eingecheckt): BF-244 (*hoch*) und BF-242 (*mittel*), am Server mit altem und neuem Stand belegt, 2624 Tests grün. Neu **OF-08** (Kontolöschung mit unbestätigter Adresse, gleiche Lücke, nicht gebaut). Nächster Schritt `/sdd-qa 12` — 2026-12-23 · **QA, vierte Nachprüfung: 56/69 bestanden, 0 durchgefallen, 13 nicht prüfbar, 10/10 Randfälle — Production-ready nein.** BF-169, BF-183, BF-185, BF-187, BF-230 behoben, AK-69 bestanden. Blockierend ist **BF-244** (*hoch*, 04/B04, vorbestehend, auch auf der Produktion: unbestätigtes Konto nimmt beim Adresswechsel den Marketing-Kontakt des echten Inhabers mit). Dazu BF-242 (*mittel*) und BF-243, BF-245, BF-246, BF-247 (*niedrig*), alle vorbestehend, keiner aus dem Bau. 2615 Tests grün, 50 übersprungen. Nächster Schritt `/sdd-build 12` (BF-244, sinnvoll mit BF-242), danach `/sdd-qa 12` — 2026-12-22 · **AK-69 gebaut** (`/sdd-build 12`, nicht eingecheckt), im Browser und mit vollständiger Zustandssuche geprüft. Nächster Schritt `/sdd-qa 12` in neuer Session (AK-69 und die fünf Befunde des vierten Fehlerauftrags) — 2026-12-22 · **Entscheidung (`/sdd-klaeren 12`, Betreiber):** OF-07 ✔ — wechselt ein abonniertes Konto auf eine selbst abgemeldete Adresse, wird es „nicht abonniert“ (neues **AK-69**, noch nicht gebaut). Keine offenen Fragen. Nächster Schritt `/sdd-build 12` (nur AK-69), danach `/sdd-qa 12` in neuer Session — 2026-12-22 · **Vierter Fehlerauftrag gebaut** (`/sdd-build 12`, Branch `fix/12-onboarding-befunde`, nicht eingecheckt): BF-185, BF-169, BF-183, BF-187, BF-230. Neu offen: OF-07. Nächster Schritt `/sdd-qa 12` in neuer Session. Ausgeliefert ist weiter der Stand vor diesem Bau — 2026-12-22 · **Entscheidung (`/sdd-klaeren 12`, Betreiber):** BF-230 (blinder Prüflauf gegen BF-175) zur Behebung freigegeben, zusammen mit BF-185, BF-183, BF-187 und BF-169 (freigegeben 2026-11-14, noch nicht gebaut). Keine offenen Fragen. Nächster Schritt `/sdd-build 12`, danach `/sdd-qa 12` — 2026-11-14 · **Rücksprung von `deployed` auf `review` durch den Betreiber** (Entscheidung in `/sdd-klaeren`): Die freigegebenen Befunde stammen aus der QA, ihre Nachstellungen waren am selben Tag rot — `review` öffnet den Fehlerauftrag von `/sdd-build`. Keine Abnahme, keine neue Prüfung — 2026-11-14 · **Entscheidungen (`/sdd-klaeren`, Betreiber):** BF-185 (mit Invariante und Ereignisfolgen-Prüflauf), BF-183, BF-187 zur Behebung freigegeben. Nächster Schritt `/sdd-build 12`, danach `/sdd-qa 12` — 2026-10-23 · **ausgeliefert mit `v2026.10.23`** (PR #143, Coolify `3c4c03c`, App und Worker). Sicherung der Produktions-DB vorab (Coolify, einmalig), Migration **vor** dem Code per einmaligem Pre-Deployment-Befehl, danach entfernt. Brevo-Automation „Willkommen · Konto“ eingeschaltet. Nachgeprüft auf der Produktion: Footer, Seiten, Schema, Anmeldedeckel (429), fremde ID 404, keine Testdaten, JS/Turbo ohne Konsolenfehler; **Hauptweg vom Betreiber durchgespielt** (Registrierung auf /fr/, Einführung, Newsletter, französische Willkommens-Mail) — 2026-10-23 · **Entscheidungen (`/sdd-klaeren 12`):** OF-01 ✔ Punktzahl statt Hand-Zahl → Feature 13 · OF-02 ✔ eigenes Feature 14 · OF-03 ✔ so lassen · OF-04 ✔ Tarif trägt die Automation (festgestellt) · OF-05 ✔ AK-53 neu gefasst bestätigt · OF-06 ✔ kein Deckel. T06: Automation gebaut, Testempfang bestätigt, **noch nicht eingeschaltet** — 2026-10-23 · **QA, dritte Nachprüfung: 55/68 bestanden, 0 durchgefallen, 13 nicht prüfbar; EC-09 durchgefallen — Production-ready ja, mit Vorbehalten.** Alle sieben Befunde des dritten Durchlaufs behoben und gegengeprüft (BF-175 bis BF-181; BF-175/176 am Server, BF-177/179 im Browser, BF-178 (a) mit zwei echten Prozessen, BF-180 mit vier Arbeitsprozessen); BF-154 bis BF-174 bleiben behoben, BF-169 (04) offen. Kein offener Befund *hoch*. Neu: BF-185 (*mittel*, gescheiterter Abgleich überschreibt gleichzeitiges Abbestellen), BF-182 und BF-184 (*mittel*, vorbestehend B04: HTTP 500 bei Name aus Leerzeichen bzw. RFC-widriger/zu langer Adresse), BF-183 (*niedrig*, „begonnen" fehlt beim Neustart aus dem Profil → EC-09), BF-186, BF-187 (*niedrig*). Vorbehalte: **T06 (Brevo-Automation) vor der Auslieferung** — der Newsletter-Text verspricht die Willkommens-Mail; AK-19 nicht ausgeführt; nicht prüfbar außerdem AK-33/35/36 (Brevo-Seite), AK-40/41/43–48 (T06), AK-67. 1550 Tests grün, 16 übersprungen (vier neue Reproduktionen `Qa12Nachpruefung4Test`). Nächster Schritt `/sdd-klaeren 12` (T06/OF-04, OF-03, OF-05, OF-06, H-1), dann `/sdd-deploy 12`; nicht blockierend `/sdd-build 12` (BF-183, BF-185, BF-187) und `/sdd-build B04` (BF-182, BF-184, BF-186) — 2026-10-23 · **Dritter Fehlerauftrag abgeschlossen: BF-175 bis BF-181 behoben** (BF-175/176/180 in B04-Code), alle sieben QA-Reproduktionen scharf grün; 1545 Tests grün, 12 übersprungen. BF-169 (04) offen. Nächster Schritt `/sdd-qa 12` — 2026-10-23 · **QA, zweite Nachprüfung: 55/68 bestanden, 0 durchgefallen, 13 nicht prüfbar, Production-ready nein.** Alle zehn Befunde des zweiten Durchlaufs behoben und gegengeprüft (BF-165–168, BF-170–174), ebenso BF-156 (B02, im Browser auf drei Wegen), BF-164 und BF-159 (B04); BF-172/BF-173 mit gleichzeitigen Anfragen im Produktionsmodus. Blockierend: **BF-175** (*hoch*, vorbestehend in B04, auf der Produktion — Adresswechsel ohne Bestätigung über Bild-Upload bei erreichtem Deckel; sitzt in `ProfileController::edit()`/`AvatarUploadService`, die dieser Branch ändert). Neu außerdem BF-176 (*mittel*, B04), BF-177 bis BF-181 (*niedrig*; BF-179 bis BF-181 aus dem `code-reviewer`, nachgestellt); BF-169 (04) offen. 1542 Tests grün, 19 übersprungen (sieben neue Reproduktionen `Qa12Nachpruefung3Test`). Nicht prüfbar: AK-40–48 ohne AK-42 (T06), AK-33/35/36 Brevo-Seite, AK-19, AK-67. Nächster Schritt `/sdd-build B04` (BF-175, BF-176) auf diesem Branch, dann `/sdd-build 12` (BF-177 bis BF-181), `/sdd-klaeren 12`, danach `/sdd-qa 12` — 2026-10-23 · **Zweiter Fehlerauftrag erledigt** (nicht committet): BF-165 bis BF-168, BF-170 bis BF-174 behoben, dazu die blockierenden BF-156 (B02) und BF-164 (B04) samt BF-159-Profilhälfte; 1535 Tests grün, Vermerke in `qa-report.md`. Offen: BF-169 (Feature 04), OF-06 (Upload-Deckel). Nächster Schritt `/sdd-qa 12` — 2026-10-23 · **QA-Nachprüfung: 55/68 bestanden, 0 durchgefallen, 13 nicht prüfbar, Production-ready nein.** Alle neun Befunde des ersten Durchlaufs am Feature behoben und gegengeprüft (BF-159 nur in der Einführung, Profilhälfte jetzt bei B04). Blockierend bleiben die vorbestehenden *hohen* **BF-156** (B02 — Reichweite größer: nach einem Upload in der Einführung bleibt „Abmelden" lautlos wirkungslos; schon „anmelden → Profil → abmelden" macht die nächste frisch geladene Anmeldeseite unbenutzbar) und **BF-164** (B04). Neu zehn Befunde, keiner höher als *mittel*: BF-165, BF-166, BF-168 (*mittel*, Rückweg einer Abmeldung nach Brevo), BF-167, BF-170 bis BF-174 (*niedrig*), BF-169 (*niedrig*, vorbestehend in 04). 1524 Tests grün, 17 übersprungen (sechs neue Reproduktionen in `Qa12NachpruefungTest`). Nicht prüfbar: AK-40–48 ohne AK-42 (T06), AK-33/35/36 Brevo-Seite, AK-19, AK-67. Nächster Schritt `/sdd-build B02` und `/sdd-build B04` vor `/sdd-deploy 12`; `/sdd-klaeren 12` (BF-173, T06/OF-04, OF-05, OF-03); `/sdd-build 12` mit BF-165–168, BF-170–174; danach `/sdd-qa 12`. — 2026-10-23 · **Fehlerauftrag erledigt:** BF-154, BF-155, BF-157 bis BF-163 behoben (nicht committet), 1517 Tests grün, Vermerke in `qa-report.md`. BF-159-Profilhälfte, BF-156 (B02) und BF-164 (B04) bleiben offen. Nächster Schritt `/sdd-qa 12`. — 2026-10-22 · **QA: 54/68 bestanden, 2 durchgefallen (AK-26, AK-35), 12 nicht prüfbar, Production-ready nein.** BF-154 (*hoch*, Wieder-Einwilligung hebt die Brevo-Sperre nicht auf — `upsert()` verwirft `emailBlacklisted`), BF-155 (*hoch*, unbestätigtes Konto löscht die Einwilligung des Adressinhabers), BF-157 bis BF-160 (*mittel*), BF-161 bis BF-163 (*niedrig*). Dazu vorbestehend auf der Produktion, beide *hoch* und beide auf dem Hauptweg dieses Features: **BF-156** (B02, Anmeldung nach Registrierung im selben Browser → „Ungültiges CSRF-Token“) und **BF-164** (B04, mit Profilbild lässt sich das Profil nicht speichern). 1514 Tests grün, 7 Reproduktionen übersprungen bis zur Behebung (`Qa12OnboardingTest`). Nicht prüfbar: AK-40–48 (T06 fehlt), AK-33/36 Brevo-Seite, AK-19 (Person mit Stoppuhr), AK-67 (Screenreader). Nächster Schritt `/sdd-build 12` (BF-154, -155, -157 bis -163), dazu `/sdd-build B02` und `/sdd-build B04` vor der Auslieferung. — 2026-10-22 · **Bau abgeschlossen** auf `feature/12-onboarding` (abgezweigt von `feature/asset-mapper`), nicht committet: 30 von 31 Aufgaben, offen T06 (Brevo-Automation, Betreiber). 1504 Tests grün (119 neu). Offen ohne T06: AK-40–45, 47, 48; AK-19 nur abgeschätzt; Fokusrahmen im Browser nicht messbar. Abschlussbericht am Ende von `tasks.md`. Nächster Schritt `/sdd-qa 12`. — 2026-10-22 · **Aufgabenplan** (`tasks.md`): 31 Aufgaben in fünf Ebenen, T06 beim Betreiber (Brevo-Automation, OF-04); alle 68 Kriterien zugeordnet, zwei Aufgaben ohne AK begründet (Seo-Einordnung, Doku). — 2026-10-22 · **Systemdesign** (`design.md`): Weiche nach der Anmeldung als Zuhörer auf die erfolgreiche Anmeldung, Merker „vorgesehen" + Datum am Konto (OF-05, AK-53 neu gefasst), Abbestellen sperrt in Brevo statt zu löschen (neuer Sync-Zustand `blacklist_pending`), Sprache des Brevo-Kontakts aus der Anfrage statt fest `de`; 68 von 68 Kriterien abgedeckt, zehn hängen an Plattformeinstellung oder Messung. — 2026-10-22 · **Spec freigegeben** (`features/12-onboarding-neue-nutzer/spec.md`): 68 AK, 10 EC. Einführung in vier Bildschirmen (Willkommen, Einträge lesen, Profilbild, Newsletter), endet in der Suche; keine Bedarfsabfrage, Stufe B bleibt. Löst `04/OF-02` (Schalter im Profil, Deckel 10 Wechsel je Stunde am Konto). Offen: OF-01 (Bedeutung von `rating`), OF-02 (Fund für B06: „Nicht verfügbar" vermischt nein und unbekannt), OF-03 (= `04/OF-04`), OF-04 (Brevo-Tarif). Nächster Schritt `/sdd-build 12` |
| 13 | Punktzahl statt Hand-Zahl auf der Restaurantkarte — die berechnete Punktzahl aus acht Merkmalen (`AccessibilityScore`, wie `/open`) ersetzt das von Hand gepflegte `rating` auf Karte, Detailseite und in der Sortierung | P2 | roadmap | B06, B07, 12 | 2026-10-31 · **Öffentlich auf `/roadmap` unter „Geplant“** (`computed_score`, fünf Sprachen, Roadmap-Durchsicht) — 2026-10-23 · aus `12/OF-01` (Betreiber). Heute: `rating` 0–10 redaktionell, im Admin von Hand, färbt das Abzeichen auf der Detailseite (grün ab 7), bestimmt `sort=rating`, nirgends erklärt — und nicht die Punktzahl von `/open`. Übernimmt von 12: AK-22 (d) (die Einführung erklärt die Zahl erst nach diesem Feature). Offen für die Spec: was mit dem Feld `rating` und der iOS-API geschieht. Nächster Schritt `/sdd-spec 13` |
| 14 | „Nicht vorhanden“ und „nicht erfasst“ auf der Detailseite unterscheiden — Restaurants führen die Barrierefreiheitsmerkmale dreiwertig (Ja / Nein / Weiß nicht) statt `bool`, die Freigabe eines Vorschlags übernimmt „Weiß nicht“, statt es zu „Nein“ zu machen | P2 | roadmap | B06, B21, B23, 13 | 2026-10-31 · **Öffentlich auf `/roadmap` unter „Geplant“** (`not_recorded`, fünf Sprachen, Roadmap-Durchsicht) — 2026-10-23 · aus `12/OF-02` (Betreiber). Heute: Detailseite zeigt „Nicht verfügbar“ für beides; `Restaurant` führt `bool`, `RestaurantSuggestion` schon `TriState`, die Freigabe macht aus „Weiß nicht“ ein „Nein“ (`?->isYes() ?? false`). Betroffen laut CLAUDE.md: Repository-Filter, `RestaurantTransformer` (Boolean-Vertrag der iOS-API), Templates, Fixtures. Übernimmt von 12: AK-22 (b) zieht nach diesem Feature mit. Nächster Schritt `/sdd-spec 14` |
| 15 | Sponsoren — ein Paket (monatlich oder jährlich, Preis auf Anfrage), Logos im Footer jeder Seite, Übersicht `/sponsoren` und eine Seite je Sponsor; `/organisationen/unternehmen` nennt nur noch das Paket | P2 | **deployed** | B15, B16, B22, 02, 05, 10, 11 | 2026-12-23 · **Ausgeliefert 2026-12-23** zusammen mit Feature 12 (PR #182, `e33adb8`, App und Worker aus `main`, ohne Release: Footer bleibt `v2026.11.14`; keine Migration). Nachgeprüft: `/de/sponsoren` und `/de/organisationen/unternehmen` 200, unbekannter Sponsor 404 — 2026-12-12 · **Entscheidungen des Betreibers zur zehnten Prüfung — kein Befund mehr offen:** BF-241 als bekannte Grenze akzeptiert (`befunde.md`, „Akzeptiert“; Reproduktionen bleiben übersprungen), „500ʼEUR“ (U+02BC) unter H-18 gefasst, H-35/H-36 berichtigt (nur ein Kommentar in `SponsorRules.php` und zwei Test-Docblocks, kein Verhalten — deshalb keine weitere Prüfung). Nächster Schritt `/sdd-deploy 15` — 2026-12-12 · **QA-Nachprüfung des achten Fehlerauftrags: BF-240 behoben; 52/55 Kriterien bestanden, 0 durchgefallen, 3 nicht prüfbar (AK-26, AK-48, Umami-Teil von AK-47) — Production-ready ja.** Kein Betrag, den Stand 6 meldete, besteht noch (Vergleich über alle Codepunkte in neun Lagen); der Prüflauf vor dem Eintrag meldet beide Richtungen aus BF-240. Neu **BF-241** (niedrig, vorbestehend: Die Betragsregel teilt Zeichen nach Unicode-Kategorie statt nach Darstellung — „ab fünfzig<U+FFF9>Euro“ und „ab fünfzig⠀Eu<U+180B>ro“ bestehen, die Seite zeigt „Ab fünfzig Euro“). Hinweise H-35 (Begründung der Leerraum-Ausnahme überholt) und H-36 (zwei QA9-Testfälle ohne sichtbare Lücke). 2589 Tests, 0 Fehlschläge, 47 übersprungen. Nachweise `qa/15/QA10-*`, Bericht `qa-report.md` (Abschnitt „Nachprüfung · achter Fehlerauftrag“). Nächster Schritt `/sdd-deploy 15`; optional `/sdd-klaeren 15` zu BF-241 — 2026-12-11 · **Achter Fehlerauftrag gebaut, Nachprüfung steht aus** (`/sdd-build 15`, Abschlussbericht in `tasks.md`): BF-240 vom Betreiber zur Behebung freigegeben — die Betragsregel prüft zwei Fassungen (Zeichen ohne Glyphe entfernt bzw. als Lücke), kein Fall aus Stand 6 geht verloren; 10 Reproduktionen grün, 2570 Tests grün. H-33 als bekannte Grenze akzeptiert (`befunde.md`, „Akzeptiert“). Die Abnahme davor galt dem Stand ohne diesen Bau; die ausgelieferte Fassung läuft bis zum nächsten Deploy unverändert — 2026-12-11 · **QA-Nachprüfung des siebten Fehlerauftrags: BF-238 und BF-239 behoben, H-32 erledigt; 52/55 Kriterien bestanden, 0 durchgefallen, 3 nicht prüfbar (AK-26, AK-48, Umami-Teil von AK-47) — Production-ready ja.** Neu **BF-240** (niedrig: seit dieselbe Zeichenmenge die Betragsregel speist, besteht ein Eurobetrag mit U+180E im Wort oder hinter einem nicht-buchstabigen Zeichen ohne Glyphe — „ab fünfzig⠀Euro“; Regression gegenüber dem freigegebenen Stand 6). Hinweise H-33 (ein Name ohne sichtbares Zeichen hat auf der Seite keine eigene Sperre) und H-34 (sichtbare Formatzeichen gelten als leer, strenger). 2567 Tests, 0 Fehlschläge, 40 übersprungen. Nachweise `qa/15/QA9-*`, Bericht `qa-report.md` (Abschnitt „Nachprüfung · siebter Fehlerauftrag“). Nächster Schritt `/sdd-deploy 15`; optional `/sdd-klaeren 15` → `/sdd-build 15` zu BF-240 — 2026-12-11 · **Siebter Fehlerauftrag gebaut, Nachprüfung steht aus** (`/sdd-build 15`, Abschlussbericht in `tasks.md`): BF-238, BF-239 und H-32 vom Betreiber zur Behebung freigegeben — Zeichen ohne Glyphe ausgeschrieben in `Sponsor::GLYPHLESS` (Leerregel und Betragsregel), `Sponsor::hasQuote()` in der Vorlage, UTF-8-Prüfung für Name und Zitat; 40 Reproduktionen der QA scharf, 2551 Tests grün. H-17, H-18, H-20, H-21 und H-23 als bekannte Grenzen akzeptiert (`befunde.md`, „Akzeptiert“). Die Abnahme davor galt dem Stand ohne diesen Bau; die ausgelieferte Fassung läuft bis zum nächsten Deploy unverändert — 2026-12-11 · **QA-Nachprüfung des sechsten Fehlerauftrags: BF-237 behoben, H-31 erledigt; 52/55 Kriterien bestanden, 0 durchgefallen, 3 nicht prüfbar (AK-26, AK-48, Umami-Teil von AK-47) — Production-ready ja.** Neu **BF-238** (niedrig: Zeichen ohne Glyphe außerhalb der Klasse von `isBlank()` und ein Zitat „0“ — Seite und Prüflauf weiter uneins) und **BF-239** (niedrig: Name und Zitat ohne UTF-8-Prüfung), Hinweis H-32 (die Leerregel hat auf der Seite keine eigene Sperre). 2539 Tests, 0 Fehlschläge, 72 übersprungen. Nachweise `qa/15/QA8-*`, Bericht `qa-report.md` (Abschnitt „Nachprüfung · sechster Fehlerauftrag“). Nächster Schritt `/sdd-deploy 15`; optional `/sdd-klaeren 15` → `/sdd-build 15` zu BF-238/BF-239 — 2026-12-11 · **Sechster Fehlerauftrag gebaut, Nachprüfung steht aus** (`/sdd-build 15`, Abschlussbericht in `tasks.md`): Der Betreiber hat Hinweis H-30 zum Befund BF-237 erklärt und zur Behebung freigegeben (Name, Zitat oder Beschreibung nur aus unsichtbaren Zeichen bestanden die Prüfregeln; jetzt `Sponsor::isBlank()` für Seite und Prüflauf), dazu H-31 (Wortlaut der Radius-Tabelle); 2487 Tests grün. Die Abnahme davor galt dem Stand ohne diesen Bau — 2026-12-11 · **QA-Nachprüfung des fünften Fehlerauftrags: BF-236 behoben; 52/55 Kriterien bestanden, 0 durchgefallen, AK-26/AK-48 nicht prüfbar, AK-47 teilweise — Production-ready ja, kein neuer Befund** (Radius-Tabelle und ⚠-Zeile gegen den Browser gehalten: 133 einzeilige Knöpfe 48 px mit 24 px Radius, 7 zweizeilige 68 px mit 24 px, in 3020 gerundeten Elementen keine Schrift in der Rundung; 454 Serverprüfungen und 182 Browserprüfungen über 46 Kriterien in fünf Sprachen, axe ohne Verstoß). Hinweise H-30 (unsichtbare Zeichen bestehen die Leerprüfung, Zitat dann als leerer Kasten) und H-31 („einzeilig“ strenger als der Bestand). 2481 Tests, 0 Fehlschläge. Bericht `qa-report.md`, Nachweise `qa/15/QA7-*`; nächster Schritt `/sdd-deploy 15` — 2026-12-11 · **Fünfter Fehlerauftrag gebaut, Nachprüfung steht aus** (`/sdd-build 15`, Abschlussbericht in `tasks.md`): BF-236 vom Betreiber zur Behebung freigegeben (Radius-Regel aus BF-235 in `docs/design-system.md` und `CLAUDE.md`, nur Dokumentation); 2470 Tests grün. Die Abnahme davor galt dem Stand ohne diesen Bau — 2026-12-11 · **QA-Nachprüfung des vierten Fehlerauftrags: BF-235 behoben und mit Gegenprobe belegt; 52/55 Kriterien bestanden, 0 durchgefallen, AK-26/AK-48 nicht prüfbar, AK-47 teilweise — Production-ready ja** (23 Seiten, 15 Breiten 320–1280 px × 5 Sprachen, 1725 Messungen: in 4125 Knöpfen der Linkzeile keine Schrift in der Ecke, auch mit Textabständen nach WCAG 1.4.12; Gegenprobe bringt 65 Kollisionen zurück, tiefste 19,4 px; HTML bis auf die Klasse gleich, einzeilige Knöpfe pixelgleich). Neu BF-236 *niedrig*, Dokumentation: Die Radius-Regel aus BF-235 fehlt im Design-System und in `CLAUDE.md`. Hinweise H-27 bis H-29 (H-27 geschlossen durch `Qa15Nachpruefung6Test`). 2470 Tests, 0 Fehlschläge. Bericht `qa-report.md`, Nachweise `qa/15/QA6-*`; nächster Schritt `/sdd-deploy 15` (optional vorher `/sdd-klaeren 15` → `/sdd-build 15` für BF-236) — 2026-12-11 · **Vierter Fehlerauftrag gebaut, Nachprüfung steht aus** (`/sdd-build 15`, Abschlussbericht in `tasks.md`): BF-235 vom Betreiber zur Behebung freigegeben (Eckradius der umbrechenden Knöpfe: `rounded-3xl`, Vorschlag der QA; H-23 bis H-26 nicht freigegeben), Reproduktion scharf; 2460 Tests grün. Die Abnahme davor galt dem Stand ohne diesen Bau — 2026-12-11 · **QA-Nachprüfung des dritten Fehlerauftrags: BF-234 behoben und mit Gegenprobe belegt; 52/55 Kriterien bestanden, 0 durchgefallen, AK-26/AK-48 nicht prüfbar, AK-47 teilweise — Production-ready ja** (13 aktive und 2 ehemalige Sponsoren, Namen bis 80 Zeichen, 23 Seiten, 15 Breiten 320–1280 px × 5 Sprachen: 1725 Messungen ohne Überlauf; Gegenprobe bringt die alten Werte genau zurück). Neu BF-235 *niedrig*, Folge der Reparatur: Der mehrzeilige Website-Knopf behält `rounded-full`, ab fünf Zeilen schneidet der Rahmen durch die Schrift (Vorschlag `rounded-3xl`). Hinweise H-23 bis H-26. 2460 Tests, 0 Fehlschläge. Bericht `qa-report.md`, Nachweise `qa/15/QA5-*`; nächster Schritt `/sdd-deploy 15` (optional vorher `/sdd-klaeren 15` → `/sdd-build 15` für BF-235) — 2026-12-11 · **Dritter Fehlerauftrag gebaut, Nachprüfung steht aus** (`/sdd-build 15`, Abschlussbericht in `tasks.md`): BF-234 vom Betreiber zur Behebung freigegeben (Website-Knopf der Sponsorenseite, Vorschlag der QA; H-20 bis H-22 nicht freigegeben), `SponsorNamenUmbruchTest` prüft jede Stelle mit Sponsornamen; 2448 Tests grün. Die Abnahme davor galt dem Stand ohne diesen Bau — 2026-12-11 · **QA-Nachprüfung des zweiten Fehlerauftrags: BF-232 und BF-233 behoben und mit Gegenprobe belegt, H-19 erledigt; 52/55 Kriterien bestanden, 0 durchgefallen, AK-26/AK-48 nicht prüfbar, AK-47 teilweise — Production-ready ja** (13 aktive und 2 ehemalige Sponsoren, Namen bis 80 Zeichen, 15 Breiten 320–1280 px × 5 Sprachen: Kopfband ohne Überlauf, Kacheln im Maß; Betragsregel meldet zehn weitere Schreibweisen). Neu BF-234 *niedrig*, vorbestehend: Der Website-Knopf der Sponsorenseite läuft bei einem Wort ab etwa 29 Zeichen im Namen über. 2439 Tests, 0 Fehlschläge. Bericht `qa-report.md`, Nachweise `qa/15/QA4-*`; nächster Schritt `/sdd-deploy 15` (optional vorher `/sdd-klaeren 15` → `/sdd-build 15` für BF-234) — 2026-12-11 · **Zweiter Fehlerauftrag gebaut, Nachprüfung steht aus** (`/sdd-build 15`, Abschlussbericht in `tasks.md`): BF-232 (Kopfband der Sponsorenseite, Variante C) und BF-233 (T/k/M + EUR, Eurocent), dazu H-19 (`SponsorKachelInvarianteTest` statt Klassenprüfung, Docblocks); 2432 Tests grün — 2026-12-11 · **QA-Nachprüfung des Fehlerauftrags: alle 15 Befunde behoben und mit Reproduktion belegt, AK-10 neu bestanden (BF-190 akzeptiert); 52/55 Kriterien bestanden, 0 durchgefallen, AK-26/AK-48 nicht prüfbar, AK-47 teilweise — Production-ready nein** (BF-232 *hoch*: Regression aus der Reparatur von BF-192, die Sponsorenseite läuft bei einem Wort ab etwa 22 Zeichen im Namen zwischen 640 und 900 px über; BF-233 *mittel*: „TEUR“, „kEUR“, „MEUR“, „Eurocent“ passieren die Betragsregel). 2 425 Tests, 0 Fehlschläge. Bericht `qa-report.md`, Nachweise `qa/15/QA3-*`; nächster Schritt `/sdd-build 15`, danach `/sdd-qa 15` — 2026-12-11 · **Fehlerauftrag gebaut** (`/sdd-build 15`, Abschlussbericht in `tasks.md`): BF-188, BF-189, BF-191 bis BF-198 und der Docblock aus BF-153, dazu BF-231 (neu: Überlauf der Übersicht bei 320 px), BF-225 und BF-229 (Küchen-Etiketten alphabetisch, berührt B05), alle mit Freigabe des Betreibers; OF-04 beantwortet. Branch `fix/15-sponsoren-befunde`, nicht committet. Die ausgelieferte Fassung läuft bis zum nächsten Deploy unverändert — 2026-11-14 · **Rücksprung von `deployed` auf `review` durch den Betreiber** (Entscheidung in `/sdd-klaeren`): Die freigegebenen Befunde stammen aus der QA, ihre Nachstellungen waren am selben Tag rot — `review` öffnet den Fehlerauftrag von `/sdd-build`. Keine Abnahme, keine neue Prüfung — 2026-11-14 · **Entscheidungen (`/sdd-klaeren`, Betreiber):** BF-188, BF-189, BF-191 bis BF-198 zur Behebung freigegeben (BF-196 vor dem ersten Sponsor mit Beschreibung), dazu der Testkommentar aus BF-153 (B15); BF-190 durch Neufassung von AK-10 entschieden (Decision Log #34). Nächster Schritt `/sdd-build 15`, danach `/sdd-qa 15` — 2026-10-28 · **ausgeliefert mit `v2026.10.28`** (PR #144, Coolify `b9a9a11`, App und Worker, beide `running:healthy`). Keine Migration, keine neue Variable; Produktions-Image vorab lokal gebaut und gestartet. Nachgeprüft auf der Produktion: Footer `v2026.10.28` mit Bereich „Sponsoren“ (nur „Sponsor werden →“, kein Logo), `/sponsoren` in fünf Sprachen 200 mit „derzeit keine Sponsoren“, unbekannter und ungültiger Slug 404 ohne Stacktrace, Unternehmensseite mit Paket und zwei Radios, kein altes Format, `/open` verlinkt, Faktenblatt „Derzeit keine“, Sitemap mit `/sponsoren` ×5 (150 Einträge), canonical gesetzt, kein `noindex`, keine fremde Ressource, Anmeldedeckel beim 6. Versuch, keine Testdaten. Offen und nicht blockierend: BF-188 bis BF-198 (BF-196 vor dem ersten Sponsor mit Beschreibung beheben), BF-190/AK-10 → `/sdd-klaeren 15`, AK-48 (T22) nach dem ersten Sponsor — 2026-10-28 · **QA-Nachprüfung der Überarbeitung: 6/7 neue Kriterien bestanden, AK-51 durchgefallen; EC-13 durchgefallen, EC-14 bestanden; 16 berührte bisherige Kriterien erneut bestanden — Production-ready ja, mit Vorbehalten** (zweiter Abschnitt in `qa-report.md`, Nachweise `qa/15/N-*`). Kein Befund *kritisch*/*hoch*. **BF-196** (*mittel*) — ausgeschriebener Eurobetrag („500 Euro“, „500 euros“) in der Kurzbeschreibung passiert den Prüflauf, **vor dem ersten Sponsor mit Beschreibung beheben**; BF-197, BF-198 (*niedrig*). 1816 Tests grün (42 neu aus der Nachprüfung, 9 Reproduktionen übersprungen). ⚠ Lokales Beispiel Wonschstär in `SponsorRegistry` vor dem Commit entfernen (H-8). Nächster Schritt `/sdd-klaeren 15` (BF-190), dann `/sdd-deploy 15`; nicht blockierend `/sdd-build 15` mit BF-188 bis BF-198 — 2026-10-28 · **Bau der Überarbeitung abgeschlossen** (T23–T28): Kurzbeschreibung in fünf Sprachen, Profillinks; 1774 Tests grün. Lokales Beispiel Wonschstär wieder entfernt (2026-10-28), `SponsorRegistry` leer. Nächster Schritt `/sdd-qa 15` (Nachprüfung) — 2026-10-28 · **Nachtrag Entwurf und Plan** (design.md, tasks.md T23–T28), Bau der Überarbeitung begonnen — 2026-10-28 · **Spec überarbeitet und freigegeben** (Betreiber, nach der Abnahme, vor dem Deploy): Kurzbeschreibung in fünf Sprachen und Profillinks (Instagram, Facebook, LinkedIn), AK-49 bis AK-55, EC-13/14, Decision Log #29–#33; Status von `approved` zurück auf `planned`. Der erste QA-Durchlauf gilt für AK-01 bis AK-48 und bleibt stehen. Nächster Schritt `/sdd-architektur 15` (Nachtrag) — 2026-10-28 · **QA: 44/48 bestanden, AK-10 durchgefallen, 3 nicht prüfbar (AK-26, AK-47, AK-48); Randfälle 12/12 — Production-ready ja, mit Vorbehalten** (`qa-report.md`, Nachweise `qa/15/`). Kein Befund *kritisch*/*hoch*. **BF-188** (*mittel*) — entfernter Slug mit stehengebliebenem Eintrag bleibt in Footer, Übersicht, Sitemap, Faktenblatt genannt; **BF-190** (*mittel*, Entscheidung) — AK-10: auf kurzen Seiten (Footer in Chromes Vorlaufzone) laden die zwölf Logos ohne Scrollen, auf Startseite, Liste und Sponsorenseiten nicht; BF-189, BF-191 bis BF-195 (*niedrig*). 1753 Tests grün (23 neu aus der QA, 3 Reproduktionen übersprungen). Geprüft am Entwicklungsserver gegen die Wegwerf-Datenbank `endlech_qa15` — **steht noch, Löschen beim Betreiber** (Befehl im Bericht). Nächster Schritt `/sdd-klaeren 15` (BF-190), dann `/sdd-deploy 15`; nicht blockierend `/sdd-build 15` mit BF-188 bis BF-195 — 2026-10-28 · **Bau abgeschlossen** auf `feature/15-sponsoren`, nicht committet: 21 von 22 Aufgaben (T22 Umami beim Betreiber nach dem Deploy), 1730 Tests grün (170 neu), Abschlussbericht am Ende von `tasks.md`. Offen: AK-48 (Umami), AK-26 nur bis „bereit zum Ausrollen“, AK-10 erste Hälfte eingeschränkt (Chrome lädt den Footer in seiner Vorlaufzone vorab). Paketpreis aus allen Repository-Dateien entfernt (öffentliches Repo). Nächster Schritt `/sdd-qa 15` in frischer Sitzung — 2026-10-28 · **Aufgabenplan** (`tasks.md`): 22 Aufgaben in fünf Ebenen, T22 beim Betreiber nach dem Deploy (Umami, AK-48); alle 48 Kriterien zugeordnet, zwei Aufgaben ohne AK begründet (Konfiguration, Logo-Ablage). Kataloge in genau einer Aufgabe (T11), damit Ebene 4 parallel laufen kann. Nächster Schritt `/sdd-build 15` — 2026-10-28 · **Systemdesign** (`design.md`): Sponsoren als Einträge im Quelltext hinter einer Quellen-Schnittstelle (Test: austauschbare Quelle), Zustand aktiv/ehemalig/unsichtbar je Anfrage aus Zeiträumen und eigener Uhr (Luxemburger Zeit), Logos nur PNG/WebP unter `assets/` (Prüfsumme im Namen gegen den Service-Worker-Cache), weiße Kachel im Footer, natives verzögertes Laden; Laufzeit im bestehenden JSON-Feld der Warteliste, **keine Migration**; `/sponsoren` als 21. feste Seite. 48 von 48 Kriterien abgedeckt. Nächster Schritt `/sdd-tasks 15` — 2026-10-28 · **Entscheidungen (`/sdd-klaeren 15`):** OF-01 ✔ Hinweis in der Vereinbarung reicht (AK-43 gilt für die Website, Quelltext-Verlauf bleibt; Pflege im Code bleibt) · OF-02 ✔ Monatspaket zum Monatsende kündbar, Jahrespaket verlängert sich (Vorschlag, angenommen; EC-12 neu) · OF-03 ✔ kurzer Eintrag in `docs/datenschutz.md` als Aufgabe im Bau. Keine offene Frage mehr · nächster Schritt `/sdd-architektur 15` — 2026-10-28 · **Spec freigegeben** (`features/15-sponsoren/spec.md`): 48 AK, 11 EC. Entschieden im Interview: Begriff „Sponsoren“, festes Paket (monatlich oder jährlich, Betrag nicht im Repository) ersetzt alle bisherigen Formate (auch „Mitarbeitende als Testpersonen“), Preis nur auf Anfrage (Quartalssperre bleibt wirksam), keine Beträge, keine Stufen, Pflege im Quelltext, Rechnung von Hand, Footer auf allen Seiten (höchstens zwölf Logos), ehemalige bleiben genannt (ohne Website-Link), Zitat in Originalsprache mit Firmenname, Entfernung auf Wunsch binnen 30 Tagen, Seitenaufrufe auf Anfrage, keine Klickmessung. Geht ohne Sponsor live (nur „Sponsor werden →“). Offen: **OF-01** (öffentliches Repository vs. Entfernung — vor dem ersten Eintrag, beeinflusst den Entwurf), OF-02 (Laufzeit/Kündigung), OF-03 (Eintrag in `docs/datenschutz.md`). Nächster Schritt `/sdd-architektur 15` |
| 16 | Roadmap und Ideen in einem Bereich — gemeinsamer Kopf „Roadmap & Ideen“ mit drei Reitern (Roadmap `/roadmap`, Ideen `/roadmap/ideen` statt `/community/ideen`, Changelog `/changelog`), „Idee einreichen“ auf jedem Reiter, ein Fußzeileneintrag unter „Mitmachen“, alte Board-Adressen mit 301 | P2 | **approved** | 06, 07, 10, 11, 02, B24 | 2026-12-27 · **Fünfte QA: 37/37 bestanden, 0 nicht prüfbar, Randfälle 7/7 — Production-ready ja.** BF-261, BF-262 und BF-263 behoben. Neu, vorbestehend: BF-264 (*niedrig*, 06). 2999 Tests, 0 Fehlschläge, 34 übersprungen. Noch nicht ausgeliefert. Nächster Schritt `/sdd-deploy 16` — 2026-12-27 · **Gebaut (`/sdd-build 16`)**, Branch `fix/16-restbefunde`: BF-261, BF-262, BF-263; Suite 2992 grün, 31 übersprungen. Nächster Schritt `/sdd-qa 16`; die ausgelieferte Fassung läuft bis zum nächsten Deploy unverändert — 2026-12-27 · Entscheidungen (`/sdd-klaeren 16`, Betreiber): **BF-261, BF-262 und BF-263 zur Behebung freigegeben**, 06/AK-36 neu gefasst; nächster Schritt `/sdd-build 16` — 2026-12-27 · **Vierte QA: 37/37 bestanden, 0 nicht prüfbar, Randfälle 7/7 — Production-ready ja.** BF-257 bis BF-260 behoben. Neu, vorbestehend: BF-263 (*mittel*, 06, Entscheidung), BF-262 (*niedrig*, 06), BF-261 (*niedrig*, Prüflauf von 17). 2978 Tests, 0 Fehlschläge, 32 übersprungen. Noch nicht committet und nicht ausgeliefert. Nächster Schritt `/sdd-deploy 16`; daneben `/sdd-klaeren 16` zu den drei neuen Befunden — 2026-12-26 · **Gebaut (`/sdd-build 16`)**, Branch `fix/16-restbefunde`, nicht committet: BF-257, BF-258, BF-259, BF-260; Suite 2976 grün, 31 übersprungen. Nächster Schritt `/sdd-qa 16`. Die ausgelieferte Fassung läuft bis zum nächsten Deploy unverändert — 2026-12-26 · Entscheidungen (`/sdd-klaeren 16`, Betreiber): **BF-257, BF-258, BF-259 und BF-260 zur Behebung freigegeben**, alle vorbestehend aus Feature 06; nächster Schritt `/sdd-build 16` — 2026-12-26 · **Dritte QA: 37/37 bestanden, 0 nicht prüfbar, Randfälle 6/7 (EC-03: BF-260) — Production-ready ja.** BF-207 bis BF-210 und BF-221 behoben. Neu, vorbestehend aus 06: BF-257 (*mittel*), BF-258, BF-259, BF-260 (*niedrig*). 2964 Tests, 0 Fehlschläge. Noch nicht ausgeliefert. Nächster Schritt `/sdd-deploy 16` — 2026-12-26 · **Gebaut (`/sdd-build 16`), nächster Schritt `/sdd-qa 16`**, Branch `fix/16-restbefunde`: BF-207, BF-209, BF-210, BF-221 und OF-04; 2961 Tests grün. Die ausgelieferte Fassung läuft bis zum nächsten Deploy unverändert — 2026-12-26 · Entscheidung (`/sdd-klaeren 06`, Betreiber): **BF-221** (Seitenzahl ohne Obergrenze: Ideen-Board, REST-API, Admin-Restaurantliste) kommt zum Fehlerauftrag dazu, neben BF-207, BF-209 und BF-210. **OF-04** beantwortet (luxemburgisch „Nach eng geplangt Iddi“), Textänderung im selben Auftrag. **BF-208 wirkt durch das Symfony-Update behoben** (5 von 5 Sprachen grün), kein Bau, bestätigt die QA. Nächster Schritt `/sdd-build 16`, danach `/sdd-qa 16` — 2026-11-14 · **Rücksprung von `deployed` auf `review` durch den Betreiber** (Entscheidung in `/sdd-klaeren`): Die freigegebenen Befunde stammen aus der QA, ihre Nachstellungen waren am selben Tag rot — `review` öffnet den Fehlerauftrag von `/sdd-build`. Keine Abnahme, keine neue Prüfung — 2026-11-14 · **Entscheidungen (`/sdd-klaeren`, Betreiber):** BF-207 (Ideentitel als `h1`, AK-28 bleibt), BF-208, BF-209, BF-210 zur Behebung freigegeben. Nächster Schritt `/sdd-build 16`, danach `/sdd-qa 16` — 2026-11-07 · **Ausgeliefert mit `v2026.11.07`** (PR #147, Merge `1d9bf40`, Release-Commit `08d355d`, Tag + GitHub-Release; Coolify App und Worker `finished`, beide `running:healthy`). Keine Migration, keine neue Variable; Produktions-Image vorab lokal gebaut und gegen die Dev-DB gestartet (0 Protokollzeilen ab `warning`, Assets 200). **Auf der Produktion nachgeprüft:** Footer `v2026.11.07`, drei Reiter 200 (de/fr), Reiterleiste auf allen drei Seiten bei 173 px, `aria-current` am aktiven, ein Fußzeilenverweis (`/de/roadmap`), `/de|lb/community/ideen`, `/neu` und alter Mail-Link → 301 in einem Sprung (Mail-Link mit unbekannter Nummer → 404 am Ziel), `?next=https://example.com` → bleibt intern, canonical `/de/roadmap/ideen`, Sitemap 5 × `roadmap/ideen`, 0 × `community/ideen`, fremde Nummer 404 ohne Stacktrace, keine Testdaten, sechs Sicherheits-Kopfzeilen, Browser-Konsole leer, axe nur Wortmarke (OF-02). **Nicht geprüft:** Anmeldung mit echtem Konto (keine Zugangsdaten hier) und Anmelde-Deckel (unverändert; sechs Fehlversuche hätten die Adresse des Betreibers gesperrt). Auf der Produktion gibt es derzeit keine veröffentlichte Idee. Offen bleiben BF-206 bis BF-210 (*mittel*/*niedrig*), empfohlen zuerst BF-207 (AK-28) und BF-210 — **Zweite QA: 36/37 bestanden, AK-28 durchgefallen, 0 nicht prüfbar; Randfälle 7/7 — Production-ready ja, mit Vorbehalten.** BF-199 bis BF-205 behoben und gegengeprüft (BF-203 nur im Bereichskopf, Muster in neun Vorlagen offen). Kein offener Befund *hoch*. Neu: **BF-207** (*mittel*, AK-28 — Einzelseite ohne `h1`, axe `page-has-heading-one` in allen fünf Sprachen; zweimal übersehen — eine geladene Debug-Toolbar kann das axe-Ergebnis verfälschen), BF-206 (*mittel*, vorbestehend projektweit — globaler `:focus-visible` schlägt `focus:outline-white`, Knopf auf dem Band 1,5–1,65 : 1), BF-208, BF-209, BF-210 (*niedrig*). 1947 Tests grün, 40 übersprungen (12 Reproduktionen `Qa16NachpruefungTest`). Bericht `qa-report.md` (erster Durchlauf archiviert in `qa/16/`), Nachweise `qa/16/QA2-*`. **Nächster Schritt `/sdd-deploy 16`**; empfohlen vorher, blockiert nicht: `/sdd-build 16` mit BF-207 und BF-210 — 2026-11-07 · **Fehlerauftrag gebaut, wartet auf zweite QA** (BF-199, -200, -201, -202, -203 im Kopf, -204, -205 behoben; 1924 Tests grün; Bericht in `tasks.md`) · nächster Schritt `/sdd-qa 16` (frische Sitzung) — **Entscheidungen** (`/sdd-klaeren 16`, von Claude unter dem Sitzungsziel, ohne Rückfrage): OF-02 ✔ (Logotyp zählt nicht), OF-03 ✔ (Kontaktzeile ist kein Rückmeldeweg), BF-200 Kopf umbauen statt AK-05 lockern, BF-201 OF-01 gilt auch für die vier Texte; BF-199, BF-202, BF-203 (nur Bereichskopf), BF-204, BF-205 zur Behebung freigegeben · nächster Schritt `/sdd-build 16` (Fehlerauftrag) — **QA: 35/37 bestanden, AK-05 und AK-11 durchgefallen, 0 nicht prüfbar; Randfälle 7/7 — Production-ready nein.** Blockierend **BF-199** (*hoch*, vorbestehend aus 06, auf der Produktion): Zustimmen mit falschem Token leitet auf die Einzeladresse einer wartenden fremden Idee weiter — jedes Konto, auch unbestätigt, liest die Titelteile der Moderationsschlange, ohne Deckel. Dazu BF-200 (*mittel*, Entscheidung: Reiterleiste springt je Seitenart, AK-05), BF-202 (*mittel*: fr/375 px — „En cours“ unter dem Cookie-Banner, AK-11), BF-203 (*mittel*, vorbestehend projektweit: Glas-Etikett 3,7 : 1, von axe nicht erkannt), BF-201 (*niedrig*, Entscheidung: „Board“ in Leerzustand, Bestätigung, Mail), BF-204, BF-205 (*niedrig*). AK-28 nach OF-02 als bestanden gewertet (Bestätigung offen). 1917 Tests grün, 30 übersprungen (2 Reproduktionen `Qa16RoadmapIdeenTest`). Bericht `qa-report.md`, Nachweise `qa/16/`. Nächster Schritt `/sdd-klaeren 16` (BF-200, BF-201, OF-02), dann `/sdd-build 16` mit BF-199, danach `/sdd-qa 16` — 2026-11-07 · **Gebaut, wartet auf QA** (9/9 Aufgaben, 1907 Tests grün, Abschlussbericht in `tasks.md`; AK-28 offen wegen Wortmarke der App-Hülle → OF-02) — **Aufgabenplan** (`tasks.md`, neun Aufgaben, Ebene 2 bewusst leer) — **Entwurf geschrieben** (`design.md`: Präfix umstellen, Routennamen behalten, vier 301-Routen, Bereichskopf als Include; Abdeckung 37/37) — **Spec geschrieben** (`features/16-roadmap-und-ideen/spec.md`, 37 Kriterien, 7 Randfälle; OF-01 am selben Tag entschieden → AK-37) — aus der Betreiberentscheidung vom selben Tag (Form „Ein Bereich, Reiter“). Löst 06/AK-01, AK-02, AK-80 und 07/AK-02, AK-10, AK-17 ab. Vorher mergen: `feature/feat/footer-herstellerhinweis-mwst` (dieselbe Fußzeile). Nächster Schritt `/sdd-qa 16` (frische Sitzung) |
| 17 | Favoriten und Listen — Herz auf Restaurantkarte und Detailseite, eigene benannte Listen (privat), eine private Notiz je Lokal, Seite „Gespeichert“, Filter „Nur meine Favoriten“ in der Suche | P2 | **deployed** | 01, 02, 10, 11, 12, B01, B02, B03, B04, B05, B06, B20, B24, B25 | 2026-12-27 · **BF-261 zur Behebung freigegeben** (Betreiber, nur Prüflauf), wird mit `/sdd-build 16` behoben — 2026-11-15 · **Ausgeliefert mit `v2026.11.14`** (PR #148, Merge `9099c91`, Release-Commit `4dfb1ac`, Tag + GitHub-Release; ausgerollt wurde `6acd1e6`, also samt PR #149 / H-2026-W46-01; Coolify App 14:08:18–14:08:47 UTC, Worker 14:11:20–14:11:43 UTC, beide `finished` und `running:healthy`). Sicherung der Produktions-DB vorab (Coolify, `mysql-dump-default-1794751585-ueck26z84zbffz6lk6lavkc8.dmp`, 62 767 Bytes). **Migration vor dem Code** per einmaligem Pre-Deployment-Befehl (`dbal:run-sql` mit den elf Anweisungen der Migration, dann Versionseintrag als Hex-Literal), vorher im Produktions-Image gegen `mysql:8` (8.4.13) geprobt: Schema der vier Tabellen identisch zur echten Migration, Post-Command danach „Already at the latest version“; Befehl nach dem Ausrollen geleert. Nachweis auf der Produktion über eine Sicherung danach: +4 569 Bytes, an der Probe erwartet ~4 570 (vier leere Tabellen + Versionszeile). 2 348 Tests grün, 44 übersprungen; Produktions-Image lokal gegen die Probe-DB: 0 Protokollzeilen ab `warning`, Assets 200. **Auf der Produktion nachgeprüft:** Footer `v2026.11.14`, Herzen in Suche und Detailseite (Gast), `/de/gespeichert` und `/de/gespeichert/listen/1` → Anmeldung, `?page=PHP_INT_MAX` → 404 (BF-214), Lokalnummer jenseits `INT` → 404, Turbo-Wechsel ohne Neuladen, keine Skriptfehler, keine CSP-Meldung, nichts von fremder Herkunft, Sicherheits-Kopfzeilen, keine Testdaten, Sitemap 150 URLs; **AK-70 bestanden** („Favoriten“ in keiner Sprache mehr auf `/roadmap`, `/changelog` nennt es unter 2026.11.14). **Vom Betreiber auf der Produktion bestätigt (2026-11-15):** Anmeldung mit echtem Konto, Herz setzen, `/de/gespeichert`, Liste anlegen — die neuen Tabellen sind damit im Einsatz. **Nicht geprüft:** Notiz und die Cache-Kopfzeilen privater Seiten; Anmelde-Deckel (hätte die Adresse des Betreibers gesperrt). Beim Betreiber weiter offen: AK-51, AK-48 (VoiceOver), AK-63 (Safari) — 2026-11-14 · **Dritte QA nach dem zweiten Fehlerauftrag: 67/70 bestanden, 0 durchgefallen, 3 nicht prüfbar (AK-48 VoiceOver, AK-51 Abnahme des Betreibers, AK-70 erst mit dem Release); Randfälle 16/16 — Production-ready ja** (`qa-report.md`, zweiter Durchlauf archiviert unter `qa/17/qa-report-zweiter-durchlauf-2026-11-14.md`, Nachweise `qa/17/QA3-*`). **BF-218, BF-219, BF-220 behoben**, je am laufenden Server und mit Gegenprobe (Reparatur zurück → Prüflauf rot, Fehler am Server zurück; Prüfsumme nach dem Wiederherstellen gleich). Herz-Fokus mit drei echten Titelfotos (hell, mittel, dunkel) und ohne Foto, Kopf und Karte (Suche, „Favoriten“, Liste), 1280/375 px, Chromium und WebKit: schwächster Strahl **13,05 : 1** (vorher Kopf 1,00–1,27, Karte über mittlerem Foto 1,05–1,12 : 1). BF-220: Eigenschaft aus BF-211 hält über alle Codepunkte, Nebenwirkung (ſ/s, µ/μ und 23 weitere Formvarianten) als unbedenklich bewertet. **Kein neuer Befund.** 2 345 Tests, 0 Fehlschläge, 44 übersprungen (15 neue QA-Fälle). Testdaten und Fotos entfernt. **Nächster Schritt `/sdd-deploy 17`** mit T29 im Release-Commit (AK-70) und Migration vor dem Code; vorher `/sdd-qa B04` (BF-226 liegt uncommittet auf demselben Branch). Beim Betreiber: AK-51 (dabei Hinweis H-1: Herz rutscht beim ersten Umschalten oben auf der Detailseite 60 px), AK-48 mit VoiceOver, AK-63 in echtem Safari — 2026-11-14 · **Zweiter Fehlerauftrag gebaut: BF-218, BF-219, BF-220 behoben, nicht committet** (Herz-Fokus innen 13,4 : 1 auf Verlauf und Foto, auch in der Karte; „In Listen“ bei 320 px ohne Überlauf; Schluss-Sigma als Dublette; volle Suite 2 330 grün). Nächster Schritt `/sdd-qa 17` in neuer Session (`tasks.md`, Abschlussbericht · Zweiter Fehlerauftrag) — 2026-11-14 · **Rücksprung von `approved` auf `review`** (Claude unter dem Sitzungsziel „deploy ready“, ohne Rückfrage — Michael kann umentscheiden): BF-218, BF-219, BF-220 zur Behebung freigegeben, vor dem Release zu bauen. Keine neue Prüfung — 2026-11-14 · **Zweite QA nach dem Fehlerauftrag: 66/70 bestanden, AK-49 durchgefallen, 3 nicht prüfbar (AK-48 VoiceOver, AK-51 Abnahme des Betreibers, AK-70 erst mit dem Release); Randfälle 16/16 — Production-ready ja, mit Vorbehalten** (`qa-report.md`, erster Durchlauf archiviert unter `qa/17/qa-report-erster-durchlauf-2026-11-14.md`, Nachweise `qa/17/QA2-*`). Alle neun Befunde des Fehlerauftrags behoben, jede Reparatur mit einem Prüflauf, der ohne sie rot wird (zehn Mutationen). **BF-206 projektweit ohne Rückschritt:** 4 491 Elemente auf 47 Seiten × 1280/375 px gegen die alte Kaskade — 0 Rückschritte, 68 Rahmen neu sichtbar; Glas-Etiketten 5,77–10,88 : 1. Kein Befund *kritisch*/*hoch*. Neu: **BF-218** (*mittel*, AK-49, beantwortet OF-05 — Herz im Kopf der Detailseite ohne sichtbaren Fokusrahmen, auch über dem Titelfoto), **BF-219** (*mittel* — langer Listenname sprengt „In Listen“ bei 320 px), BF-220 (*niedrig* — Schluss-Sigma, Folge von BF-211); mitgefunden, vorbestehend: BF-221 (06/16, B20, B23), BF-222 (B10), BF-223 (B03), BF-224 (B09), BF-225 (15). 2 299 Tests, 0 Fehlschläge, 46 übersprungen. Testdaten entfernt. **Nächster Schritt `/sdd-deploy 17`** mit T29 im Release-Commit (AK-70) und Migration vor dem Code; beim Betreiber AK-51 abnehmen. Empfohlen vorher, blockiert nicht: `/sdd-build 17` mit BF-218, BF-219, BF-220 — 2026-11-14 · **Fehlerauftrag gebaut, wartet auf QA** (BF-211 bis BF-217, BF-206, Rest von BF-203 behoben; 2 288 Tests grün, 39 übersprungen — die fünf Reproduktionen laufen jetzt immer; Abschlussbericht in `tasks.md`, Behebungen unter den Fehlern in `qa-report.md`). ⚠ **Systemweit:** globaler Fokus-Fallback jetzt in `@layer base` — jede `focus:outline-<farbe>` wirkt; Fokus-Umfrage 41 Seiten × 2 Breiten: 0 Rückschritte, 56 Rahmen neu sichtbar, zwei Folgestellen angepasst (Titelfoto, Sponsorenreihe). Neu offen: OF-05 (Herz auf dem Verlauf der Detailseite, Fokusrahmen 1,06–1,33 : 1, Bestand). Nächster Schritt `/sdd-qa 17` (frische Sitzung, prüft die Bänder anderer Seiten mit) — 2026-11-14 · **Offene Fragen (`/sdd-klaeren`, Betreiber):** OF-01 ⏳ bis vier Wochen nach Auslieferung (Ereignis `herz_gesetzt`), OF-02 ⏳ bis sechs Wochen nach Auslieferung (Zahl der Notizen ohne Herz und Liste), OF-03 ✖ kein Aufräumen unbestätigter Konten; Fristen als Vorschlag — 2026-11-14 · **Rücksprung von `approved` auf `review` durch den Betreiber** (Entscheidung in `/sdd-klaeren`): Die freigegebenen Befunde stammen aus der QA, ihre Nachstellungen waren am selben Tag rot — `review` öffnet den Fehlerauftrag von `/sdd-build`. Keine Abnahme, keine neue Prüfung — 2026-11-14 · **Entscheidungen (`/sdd-klaeren`, Betreiber):** BF-211, BF-212, BF-213 zur Behebung freigegeben; BF-217 **an der Ursache** über BF-206 (globale Fokusregel in `@layer base`, wirkt projektweit); die vorbestehenden BF-214 (B05), BF-215 (B25), BF-216 (B06) und der Rest von BF-203 (Glas-Etikett in neun Vorlagen) gehen mit in denselben Auftrag, weil ihre Dateien schon zum Bau gehören. Nächster Schritt `/sdd-build 17`, danach `/sdd-qa 17` (prüft wegen BF-206 auch die Bänder anderer Seiten), dann `/sdd-deploy 17` — 2026-11-14 · **QA: 67/70 bestanden, 0 durchgefallen, 3 nicht prüfbar (AK-48 VoiceOver, AK-51 Abnahme des Betreibers, AK-70 erst mit dem Release); Randfälle 15/16, EC-07 durchgefallen — Production-ready ja, mit Vorbehalten** (`qa-report.md`, Nachweise `qa/17/QA-*`). Kein Befund *kritisch*/*hoch*. Fremde Listen auf keinem Weg erreichbar (404 identisch), Deckel genau bei der 121. Änderung, Kaskaden und Export vollständig, Umami ohne Listennummer/Titel, Sentry ohne Notiztext (an der echten `RequestIntegration`), „Zurück“ nach dem Abmelden in Chromium und WebKit leer. Neu: **BF-211** (*mittel*, EC-07 — Listenname aus „İ“ → HTTP 500, `name_key` läuft über), **BF-217** (*mittel* — Fokusrahmen des Rückverweises im Kopfband unsichtbar, weitere Stelle von BF-206), BF-212, BF-213 (*niedrig* — 500er über Zahlen jenseits `PHP_INT_MAX`); mitgefunden, vorbestehend: BF-214 (B05), BF-215 (B25, jetzt auch „Gespeichert“), BF-216 (B06). 2271 Tests grün, 44 übersprungen (17 neu aus der QA, davon 4 Reproduktionen). Testdaten der QA aus der Dev-DB entfernt. **Nächster Schritt `/sdd-deploy 17`** mit T29 im Release-Commit (AK-70) und Migration vor dem Code; beim Betreiber vorher AK-51 abnehmen, Sentry auf alte Ereignisse mit Rumpf prüfen. Empfohlen vorher, blockiert nicht: `/sdd-build 17` mit BF-211, BF-212, BF-213, BF-217 — 2026-11-14 · **Gebaut, wartet auf QA** (28/29 Aufgaben, T29 erst im Release-Commit; 2254 Tests grün, 40 übersprungen wie vorher; Abschlussbericht in `tasks.md`, Browser-Nachweise `qa/17/`). Im Browser gefunden und behoben: Turbo verliert den Anker nach Weiterleitung (AK-09, AK-51) und den Fokus am Herz (AK-48). ⚠ **Systemweit:** Sentry `max_request_body_size: never` — vorher gingen Anfragerümpfe (Passwortfelder, Board-Texte) bei Fehlern mit; Betreiber prüft Sentry. Offen: Safari (AK-63), echter Screenreader. Beobachtungen außerhalb des Auftrags: Kontrast aktiver Leistenpunkt 3,61 : 1 (B25), Detailseite (B06), Küchenfilter (B05). Nächster Schritt `/sdd-qa 17` (frische Sitzung) — 2026-11-13 · **Aufgabenplan** (`tasks.md`, 29 Aufgaben in fünf Ebenen, Abdeckung 70/70 + alle 16 Randfälle; T29 erst im Release-Commit). Nächster Schritt `/sdd-build 17` — 2026-11-13 · **Entwurf freigegeben** (`design.md`: vier neue Tabellen mit DB-Kaskade, Besitz über die Abfrage, Turbo-Stream mit `morph` fürs Herz, Merkwunsch in der Sitzung + `LoginSuccessEvent`, Limiter `saved_change` 120/h am Konto, Schreibsperre je Konto; Abdeckung 70/70). **OF-04 entschieden:** angemeldet ersetzt „Gespeichert“ in der unteren Leiste „Über uns“ (AK-41/42 neu gefasst). ⚠ **Systemweit:** Sentry `max_request_body_size: never` — bisher ging der Anfragerumpf (auch Passwortfelder, Board-Texte) bei jedem Fehler mit; ob Ereignisse mit Rumpf in Sentry liegen, prüft der Betreiber. Für den Deploy: Migration vor dem Code. Nächster Schritt `/sdd-tasks 17` — 2026-11-13 · **Spec freigegeben** (`features/17-favoriten-und-listen/spec.md`, 70 Kriterien, 16 Randfälle; OF-01 bis OF-03 blockieren den Bau nicht — Einführung, Notizen ohne Herz, Aufräumen unbestätigter Konten in B01). Datenschutzstufe bleibt B (Decision Log 21). Nächster Schritt `/sdd-architektur 17` — 2026-11-13 · **aufgenommen** — Vorhaben `favourites` steht seit Feature 07 öffentlich unter „Geplant“ (PRD, Abschnitt *Belegt offen*, und Zielgruppe 1: „keine Möglichkeit, Favoriten zu speichern“); in den Index nachgetragen beim Start von `/sdd-spec 17` |
| 18 | Kontoschutz im Profil — Profilbilder werden beim Hochladen verkleinert und ohne Metadaten (EXIF, GPS) neu kodiert, vorhandene einmalig umgewandelt; Mail an die hinterlegte Adresse nach einem Passwortwechsel; ein bestätigter Adresswechsel bestätigt ein unbestätigtes Konto wie die Erstbestätigung | P2 | roadmap | B04, B01, 12, 04 | 2026-11-14 · **aufgenommen** aus `B04/OF-03`, `OF-04`, `OF-05` (`/sdd-klaeren`, Betreiber). Vorgaben aus den Antworten: Neukodieren **mit** Bestand, GD ins Laufzeit-Image (keine Composer-Abhängigkeit), 512 px als Vorschlag; Mail nur bei gelungenem Wechsel, mit Hinweis auf „Passwort vergessen“, Deckel `password_change` deckt den Weg; Adresswechsel wirkt wie `app_verify_email` (Einführung, Brevo-Abgleich), ein bestätigtes Konto bekommt die Einführung nicht erneut. Behebt FB-05 und FB-06 von B04. Prio P2 ist ein Vorschlag. Nächster Schritt `/sdd-spec 18` |
| B01 | Registrierung & E-Mail-Bestätigung | P0 | **deployed** | — | 2026-09-12 · live in `v2026.09.12.1`; BF-119 auf Produktion nachgeprüft (**422 statt 500**), dazu BF-131, BF-132, BF-135 |
| B02 | Anmeldung mit Passwort | P0 | **deployed** | B01 | 2026-10-23 · **BF-156 ausgeliefert** mit `v2026.10.23` — 2026-10-23 · Vierter Durchlauf der QA von Feature 12: **BF-156 erneut im Browser bestätigt behoben** (drei Wege, dev.log „origin and double-submit"), weiter **nicht ausgeliefert** — 2026-10-23 · **Nachprüfung in der QA von Feature 12: BF-156 behoben** — im Browser auf allen drei Wegen (Registrierung → Link → Anmeldung; Upload → Abmelden; Profil → Abmelden → frische Anmeldeseite), dev.log „origin and double-submit"; **noch nicht ausgeliefert** (`feature/12-onboarding`). Nachtrag im `qa-report.md` — 2026-10-23 · **BF-156 behoben** auf `feature/12-onboarding` (CSRF-Controller sofort geladen, Token-Felder binden ihn), im Browser auf drei Wegen nachgeprüft, **nicht ausgeliefert**; Nachtrag im `qa-report.md`. Nächster Schritt Nachprüfung (`/sdd-qa 12` bzw. `/sdd-qa B02`) — ⚠ 2026-10-23 · Nachprüfung in der QA von Feature 12: **BF-156 weiter offen, Reichweite größer** — Symfony vererbt den Double-Submit-Merker beim Abmelden in die neue Sitzung; schon „anmelden → Profil öffnen → abmelden" macht die nächste frisch geladene Anmeldeseite unbenutzbar, nach einem Upload in der Einführung bleibt „Abmelden" lautlos wirkungslos (`qa/12/nachpruefung/bf156-browser.ausgabe.txt`). Nächster Schritt `/sdd-build B02`. — 2026-10-22 · **BF-156 (*hoch*, offen)** in der QA von Feature 12 gefunden: nach einer Registrierung im selben Browser scheitert die Anmeldung mit „Ungültiges CSRF-Token“ (Double-Submit-Merker in der Sitzung, Anmeldeseite lädt den Controller nicht) — Status bis zur Reparatur unverändert, nächster Schritt `/sdd-build B02`. — 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B03 | Passkey-Anmeldung & -Verwaltung | P0 | **deployed** | B01, B02 | 2026-08-29 · ENDLECH-6 live in v2026.08.29.1, auf Produktion belegt (302 statt 400) |
| B04 | Profil, Avatar & eigene Einreichungen | P0 | **deployed** | B01, B11 | 2026-11-15 · **Ausgeliefert mit `v2026.11.14`** (gemeinsam mit Feature 17, Ablauf und Nachweise dort). BF-182, BF-184, BF-186 und BF-226 sind damit auf der Produktion geschlossen. Auf der Produktion nur von außen geprüft (`/de/profile` → Anmeldung); das Profilformular selbst nicht (keine Zugangsdaten hier) — 2026-11-14 · **QA nach dem Fehlerauftrag BF-226: 19/19 Kriterien bestanden, Randfälle 5/5 (EC-04 wieder bestanden) — Production-ready ja** (`qa-report.md`, vorige Fassung archiviert unter `qa/B04/qa-report-nachpruefung-bf182-bis-bf186-2026-11-14.md`, Nachweise `qa/B04/QA4-*`). **BF-226 behoben**: im Browser mit Turbo 23 Läufe (Chromium und WebKit, fünf Sprachen, 1280/375 px, die fünf Wege des Berichts plus zwei Meldungen in Folge und Kreuzwechsel) je 422 → 302 statt 405, ohne JavaScript ebenso; Reparatur zurückgenommen → wieder 405, Prüfläufe rot, wiederhergestellt mit gleicher Prüfsumme. Regression BF-175/176/182/184/186, Passwort samt Deckel, Avatar, Passkeys (virtueller Authenticator), Newsletter-Schalter, Kontolöschung bestanden. Neu: **BF-230** (*niedrig*, 12/B04 — Prüflauf gegen BF-175 nach jedem früheren Lauf blind; neuer Rückfallschutz `QaB04NachpruefungTest::testBf175…`, Reproduktion BF-228 berichtigt). BF-227, BF-228 unverändert offen. 2 346 Tests, 0 Fehlschläge, 44 übersprungen. Testdaten entfernt. **Nächster Schritt `/sdd-deploy B04`** (mit `/sdd-deploy 17`); nicht blockierend `/sdd-klaeren B04` (BF-227, BF-228, BF-230), dann `/sdd-build B04` — 2026-11-14 · **Fehlerauftrag gebaut: BF-226 behoben, nicht committet** (Profil- und Passwortformular tragen ihr Ziel; im Browser mit Turbo auf allen fünf Wegen 422 → 302 statt 405). Nächster Schritt `/sdd-qa B04` in neuer Session (`build-report.md`) — 2026-11-14 · **Rücksprung von `approved` auf `review`** (Claude unter dem Sitzungsziel „deploy ready“, ohne Rückfrage — Michael kann umentscheiden): BF-226 zur Behebung freigegeben, vor dem Release zu bauen. Keine neue Prüfung — 2026-11-14 · **QA nach dem Fehlerauftrag: 19/19 Kriterien bestanden, EC-04 durchgefallen — Production-ready ja** (`qa-report.md`, frühere Fassung archiviert unter `qa/B04/qa-report-bis-2026-11-14-archiv.md`, Nachweise `qa/B04/`). **BF-182, BF-184, BF-186 behoben**, je am laufenden Server und mit Gegenprobe (Reparatur zeilenweise zurückgebaut → Prüflauf rot, Server 500); abgewiesene Adressen verbrauchen keinen Deckelplatz. **Nicht ausgeliefert** — geht mit dem Branch von Feature 17 live, bis dahin auf der Produktion HTTP 500 bei leerem Namen und RFC-widriger/zu langer Adresse. Kein Befund *hoch*/*kritisch*. Neu: **BF-226** (*mittel*, EC-04, bisher OF-06 — Korrektur nach einer Meldung im Profil- oder Passwortformular → 405 mit Turbo), **BF-227** (*niedrig*, bisher OF-07 — Kontolöschung neben Upload aus zweiter Sitzung lässt das Bild öffentlich liegen, am Server 5/31), **BF-228** (*niedrig* — beim Adress-Deckel hängt die Namensänderung am Bild); mitgefunden BF-229 (*niedrig*, 15/B05). 2 320 Tests, 0 Fehlschläge, 43 übersprungen; mit fünf neuen Reproduktionen (scharf `QAB04_REPRO=1`) 2 326, 1 Fehlschlag (BF-229, flackernd), 48 übersprungen. Testdaten entfernt. **Nächster Schritt `/sdd-deploy B04`** (mit `/sdd-deploy 17`); nicht blockierend `/sdd-klaeren B04` (BF-226 bis BF-228), dann `/sdd-build B04` — 2026-11-14 · **Fehlerauftrag gebaut, wartet auf QA** (BF-182, BF-184, BF-186 behoben, nicht committet; drei QA-Reproduktionen `Qa12Nachpruefung4Test` laufen jetzt immer, grün; 21 neue Tests, 14 rot gesehen; 2 320 Tests, 0 Fehlschläge, 43 übersprungen; Abschlussbericht `build-report.md`, Vermerk im `qa-report.md`). Neu offen, nicht gebaut: **OF-06** (vorbestehend: nach jeder Meldung am Profilformular geht das zweite Absenden mit Turbo an `POST /xx/profile` → 405, auf `main` gemessen), OF-07 (Restfenster Kontolöschung neben Upload). ⚠ Geteilte Hunks mit Feature 17 in `validators.*.yaml` und `CLAUDE.md`. Nächster Schritt `/sdd-qa B04` (frische Sitzung) — 2026-11-14 · **Rücksprung von `deployed` auf `review` durch den Betreiber** (Entscheidung in `/sdd-klaeren`): Die freigegebenen Befunde stammen aus der QA, ihre Nachstellungen waren am selben Tag rot — `review` öffnet den Fehlerauftrag von `/sdd-build`. Keine Abnahme, keine neue Prüfung — 2026-11-14 · **Entscheidungen (`/sdd-klaeren`, Betreiber):** BF-182, BF-184, BF-186 zur Behebung freigegeben, eigener Auftrag. OF-03, OF-04, OF-05 mit ✔ beantwortet; die drei neuen Anforderungen gehen an Feature `18`, nicht in diesen Fehlerauftrag. Nächster Schritt `/sdd-build B04`, danach `/sdd-qa B04` — 2026-10-23 · **BF-159, BF-164, BF-173, BF-175, BF-176, BF-180 ausgeliefert** mit `v2026.10.23` — BF-175 (*hoch*) ist damit auf der Produktion geschlossen; offen bleiben BF-182, BF-184, BF-186 — 2026-10-23 · Nachprüfung in der QA von Feature 12 (vierter Durchlauf): **BF-175, BF-176, BF-180 behoben** (am Server bzw. mit vier Arbeitsprozessen; nicht ausgeliefert — **BF-175 (*hoch*) besteht auf der Produktion fort**, bis `feature/12-onboarding` ausgerollt ist). **Neu, vorbestehend: BF-182 (*mittel*)** — Name aus Leerzeichen im Profil → HTTP 500 (`empty_data` fehlt); **BF-184 (*mittel*)** — Adresswechsel auf RFC-widrige oder über 180 Zeichen lange Adresse → HTTP 500, Vormerkung bleibt; BF-186 (*niedrig*, B04/12) — Entfernen mit leerem Entity-Namen → toter Verweis. Status bleibt `deployed` mit Vermerk; nächster Schritt `/sdd-build B04` (nicht blockierend). Nachtrag im `qa-report.md` — 2026-10-23 · **BF-175, BF-176 und BF-180 behoben** auf `feature/12-onboarding` (dritter Fehlerauftrag zu 12), **nicht ausgeliefert — BF-175 (*hoch*) besteht auf der Produktion fort, bis der Branch ausgerollt ist**; Nachtrag im `qa-report.md`. Nächster Schritt Nachprüfung (`/sdd-qa 12` bzw. `/sdd-qa B04`) — ⚠ 2026-10-23 · Nachprüfung in der QA von Feature 12: BF-164, BF-159 (Profil) und BF-173 **behoben** (nicht ausgeliefert). **Neu, vorbestehend auf der Produktion: BF-175 (*hoch*)** — ein Adresswechsel wird ohne Bestätigung wirksam, wenn im selben Absenden ein Bild hochgeladen wird und der Deckel `email_change` erreicht ist (hebt BF-19 auf); dazu **BF-176** (*mittel*, Deckel zählt an der gewünschten Adresse). Status bis zur Reparatur unverändert, nächster Schritt `/sdd-build B04`. — 2026-10-23 · **BF-164, BF-159 (Profil) und BF-173 behoben** auf `feature/12-onboarding`, **nicht ausgeliefert**; Nachtrag im `qa-report.md`. Nächster Schritt Nachprüfung (`/sdd-qa 12` bzw. `/sdd-qa B04`) — ⚠ 2026-10-23 · Nachprüfung in der QA von Feature 12: **BF-164 weiter offen**; die Profilhälfte von BF-159 steht jetzt hier (in der Einführung behoben); BF-163 behoben (noch nicht ausgeliefert); dazu BF-173 (*niedrig*, gleichzeitige Uploads hinterlassen verwaiste Dateien, auch im Profil). Nächster Schritt `/sdd-build B04`. — 2026-10-22 · **BF-164 (*hoch*, offen)** in der QA von Feature 12 gefunden: mit Profilbild lässt sich das Profil im Browser nicht speichern (`<form>` im `<form>`); dazu BF-159 und BF-163 (gemeinsam mit Feature 12) — nächster Schritt `/sdd-build B04`. — 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B05 | Restaurantsuche, Filter & Sortierung | P0 | **deployed** | B07, B08 | 2026-12-05 · **Ausgeliefert 2026-12-05 (`b61768e`):** Filter „Nur geöffnete“ und `?open=1` entfernt, B07 entfällt (#178) — 2026-12-05 · **Ausgeliefert 2026-12-05 (`ac6dafa`, ohne Release, Footer bleibt `v2026.11.14`):** Karten ohne erfasste Öffnungszeiten zeigen keinen Offen-Status mehr statt „Geschlossen“ (#175) — 2026-11-14 · **BF-214 zur Behebung freigegeben** (Betreiber, in der QA von 17 mitgefunden): `?page` jenseits von `PHP_INT_MAX` → 500, wird mit `/sdd-build 17` behoben — 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B06 | Restaurant-Detailseite | P0 | **deployed** | B07, B08, B09, B10 | 2026-12-05 · **Ausgeliefert 2026-12-05 (`b61768e`):** Öffnungszeiten-Block und Offen-Status entfernt, B07 entfällt (#178) — 2026-12-05 · **Ausgeliefert 2026-12-05 (`ac6dafa`, ohne Release, Footer bleibt `v2026.11.14`):** Goosty als Bestellweg entfernt, Datenmigration `Version20261205120000` (#174; `goosty.lu` leitet auf eine Glücksspielseite); kein Offen-Status ohne Öffnungszeiten (#175). Auf der Produktion nachgeprüft: kein Goosty in API und Detailseite, Logo 404 — 2026-11-14 · **BF-216 zur Behebung freigegeben** (Betreiber, in der QA von 17 mitgefunden): kleine Schrift unter 4,5 : 1, wird mit `/sdd-build 17` behoben — 2026-09-11 · war live, auditiert; kein Befund |
| B07 | Öffnungszeiten | P1 | **deployed** | — | 2026-12-05 · **Feature entfernt (Betreiberentscheidung), Ausgeliefert 2026-12-05 (`b61768e`, #178, ohne Release, Footer bleibt `v2026.11.14`):** Entity, Anzeige, Filter `?open=1`, Admin-Feld und Tabelle (`Version20261205140000`) weg; `/api/v1` behält `isOpenNow`/`openingHours`/`nextOpeningTime` als feste Werte für die iOS-App. Auf der Produktion nachgeprüft: kein Offen-Status und keine Zeiten auf Start-, Listen- und Detailseite, API liefert `false`/`[]`/`null`, `?open=1` liefert alle 9 Einträge; Sicherung unmittelbar davor (13:42 UTC) mit den Zeiten aller 9 Häuser. Kein eigener Status „entfernt“ im Modell — die Zeile bleibt als Historie — 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B08 | Küchen-Typen | P1 | **deployed** | — | 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B09 | Restaurantfotos & Galerie | P1 | **deployed** | B20 | 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B10 | Haltestellen in der Nähe | P2 | **approved** | — | 2026-10-31 · **Bleibt `approved`: Auf der Produktion zeigt keine Detailseite den Nahverkehrsblock.** Sechs Seiten (IDs 1, 2, 3, 4, 7, 8) mit Koordinaten, drei davon in Belval — null Haltestellen. Der alte Satz zu „barrierefreien Haltestellen“ ist weg (BF-46 live). `MOBILITEIT_API_KEY` ist in Coolify angelegt, der Wert mit dem vorhandenen Token nicht lesbar. Leerer Wert → stilles `[]`; scheiternde Abfrage → `app.ERROR` „HAFAS API error“ in Sentry. Nächster Schritt: Wert in Coolify bzw. Sentry nach „HAFAS API error“ prüfen — 2026-09-11 · QA² 24/24 — ⚠ `qa-report.md` trägt noch „Production-ready: nein" aus dem 1. Durchlauf, nicht fortgeschrieben |
| B11 | Restaurant vorschlagen (Wizard) | P0 | **deployed** | B01 | 2026-09-15 · **AK-01 geändert, live in `v2026.09.15`** (#136): Gäste sehen eine zweispaltige Erklärseite statt sofort die Anmeldung; nach der Anmeldung zurück zum Vorschlag; Gast-POST 302 → Anmeldung (auf der Produktion nachgeprüft). — 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B12 | Startseite | P1 | **deployed** | B05 | 2026-12-05 · **Ausgeliefert 2026-12-05 (`b61768e`):** Offen-Status der Top-Liste ganz entfernt, B07 entfällt (#178) — 2026-12-05 · **Ausgeliefert 2026-12-05 (`ac6dafa`, ohne Release, Footer bleibt `v2026.11.14`):** Top-Liste ohne Offen-Status für Lokale ohne Öffnungszeiten (#175) — 2026-10-31 · **Auf der Produktion nachgeprüft** (`v2026.10.28`): Die Top-Liste der Startseite zeigt 6 Karten, BF-64 ist live. QA² 15/15 laut `befunde.md`; `qa-report.md` mit Nachtrag fortgeschrieben — 2026-09-11 · QA² 15/15, BF-64 repariert — ⚠ `qa-report.md` trägt noch „Production-ready: nein" aus dem 1. Durchlauf |
| B13 | Statische Inhaltsseiten | P2 | **deployed** | — | 2026-09-15 · **Kontaktadresse im Impressum `support@endlech.lu`** statt der nicht existierenden `info@endlech.lu`, live in `v2026.09.15.1` (#137), fünf Sprachen nachgeprüft (`qa/v2026.09.15.1/`). — 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B14 | Partner-Warteliste | P0 | **deployed** | — | 2026-09-12 · live in `v2026.09.12.1`; BF-119 auf Produktion nachgeprüft (**422 statt 500**), dazu BF-124 bis BF-127 |
| B15 | Organisations-Wartelisten | P0 | **deployed** | B14 | 2026-11-14 · **BF-153 zur Behebung freigegeben** (Betreiber): Berichtigung unter OF-BF151a eingetragen, Testkommentar mit `/sdd-build 15` — 2026-10-14 · **Betreiberentscheidung: kein Beirat, Vereine und Unternehmen zusammengelegt** — Typ `association` entfällt, `/organisationen/vereine` → 301 auf `…/unternehmen`, Datenmigration `Version20261014120000`; Branch `feature/vereine-unternehmen-zusammenlegen`, **nicht ausgeliefert**. 1377 Tests grün. Neu OF-Beirat in Feature 02 (Tests mit Betroffenen ohne Ort). — 2026-09-14 · **live in `v2026.09.14`, BF-151 auf der Produktion nachgeprüft** — alle 16 Seiten mit Formularziel, Absenden von den Zielgruppenseiten 422 statt 405 (mit und ohne JavaScript, ohne echten Eintrag). Offen: BF-153 (niedrig), OF-BF151a. — 2026-09-14 · **QA-Nachprüfung BF-151: behoben, Production-ready ja** — 23 von 23 im echten Browser (vier Seiten × vier Sprachen, ohne JavaScript, Typwechsel, 422, Honeypot, Deckel), Angriff unverändert abgewiesen, 1199 Tests grün. Neu BF-153 (niedrig, zwei ungenaue Texte). ⚠ Auf der Produktion noch aktiv. Nächster Schritt `/sdd-deploy B15`. — 2026-09-13 · **BF-151 (hoch, auf der Produktion aktiv):** Eintragen von den drei Zielgruppenseiten endet in einer 405-Fehlerseite, Formular ohne `action`. Gefunden in QA Feature 11, Nachtrag im QA-Bericht von B15; **Behoben auf `fix/bf-151-zielgruppen-formular`** (nicht committet): Formular trägt `action`, 1199 Tests grün, Gegenprobe rot; neu OF-BF151a. Nächster Schritt `/sdd-qa B15`. — 2026-09-12 · live in `v2026.09.12.1`; BF-119 auf Produktion nachgeprüft (**422 statt 500**), dazu BF-129 und BF-130 |
| B16 | Transparenzseite `/open` | P1 | **deployed** | B18 | 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B17 | Offener Datensatz & Kennzahl-Endpunkte | P1 | **deployed** | B18 | 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B18 | Finanzposten & Kennzahl-Snapshots | P1 | **deployed** | B19 | 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B19 | Admin-Zugang & Dashboard | P0 | **deployed** | B02 | 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B20 | Restaurantverwaltung (Admin) | P0 | **deployed** | B19 | 2026-12-05 · **Ausgeliefert 2026-12-05 (`ac6dafa`, ohne Release, Footer bleibt `v2026.11.14`):** Verwaltungsliste zeigt „—“ statt „Geschlossen“ ohne Öffnungszeiten (#175); Goosty nicht mehr wählbar (#174) — 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B21 | Vorschläge prüfen (Admin) | P0 | **deployed** | B19, B11 | 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B22 | Wartelisten-Verwaltung (Admin) | P1 | **deployed** | B19, B14, B15 | 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B23 | REST-API v1 (iOS-Backend) | P0 | **deployed** | B01, B05 | 2026-09-11 · war live, auditiert; Reparaturen in v2026.08.29 |
| B24 | Mehrsprachigkeit | P1 | **approved** | — | 2026-11-07 · **Richtigstellung:** Die Sprachwahl nach Browsersprache gibt es seit demselben Tag — `dbc74dd` (2026-09-15, `LocaleRedirectController`) leitet `/` und die sprachfreien Kurzlinks nach Sitzung → `Accept-Language` → `lb`. Der ⚠-Satz im Eintrag darunter ist damit überholt — 2026-09-15 · **Portugiesisch (pt-PT) als fünfte Sprache, live in `v2026.09.15`** (#133), auf der Produktion nachgeprüft: `/pt/…` 200 mit `lang="pt"`, Sitemap 30 Einträge je Sprache, `robots.txt` sperrt `/pt/…`. `LocaleSubscriber` und Sprachumschalter lesen `enabled_locales`. ⚠ Keine Sprachwahl nach Browsersprache — `/` leitet fest auf `/lb/`. Status bleibt `approved` (keine QA-Runde für pt). Bericht `qa/v2026.09.15/produktion-2026-09-15.md`. — 2026-09-11 · QA 16/16, BF-68 bis BF-72 behoben und in v2026.08.29 live — ⚠ `qa-report.md` trägt noch „Production-ready: nein" aus dem 1. Durchlauf |
| B25 | PWA & mobile Navigation | P1 | **deployed** | — | 2026-11-14 · **BF-215 zur Behebung freigegeben** (Betreiber, in der QA von 17 mitgefunden): aktiver Punkt der unteren Leiste 3,61 : 1, wird mit `/sdd-build 17` behoben — 2026-09-12 · QA¹ mit sechs Befunden, alle behoben und mit `v2026.09.12.2` ausgeliefert. Auf Produktion nachgeprüft: `CACHE_VERSION=endlech-v3`, und das **ausgelieferte** `sw.js` gegen den Prüflauf gefahren — Avatar nicht gecacht, Restaurantfoto und Porträt schon, API-Wege mit und ohne Sprachpräfix unangetastet |
| B26 | Cookie-Banner | P2 | **deployed** | — | 2026-09-12 · QA¹: **alle 11 Kriterien bestanden**, Kontraste 5,54–17,75 : 1. Der einzige Befund (BF-146) betraf die Spezifikation; **am Code wurde nichts geändert** — der Auditvermerk ist der Deploy, nicht ein Build |

## Was jedes Feature umfasst

| ID | Umfang | Wo es lebt |
|---|---|---|
| 01 | Konto löschen mit Passwort und Deckel, Datenexport als JSON, Passwort zurücksetzen mit Frist und angeglichener Laufzeit, Widerruf der Einwilligung über den Abmeldelink | `ProfileController` (`/profile/daten`, `/profile/loeschen`), `PasswordResetController`, `App\Account\` (`AccountDeleter`, `AccountDataExporter`), `WaitlistConfirmationService::revoke()`; ⚠ **am 2026-09-12 nachgetragen (BF-133)** — die Zeile fehlte, weil der Bau nie gebucht wurde |
| 02 | Tastatur und Fokus, Wahrnehmbarkeit, Formulare, Zielgrößen, Sprache und Struktur, Mobil und App-Hülle, Verwaltung, Barrierefreiheitserklärung, Rückmeldeweg | projektweit; neu: Erklärungsseite `/barrierefreiheit` samt Meldeformular |
| 03 | Fußzeilenbereich „Vergleiche“, Übersichtsseite, drei Vergleichsseiten mit Kurzfazit, Merkmalstabelle, Gegenposition und häufigen Fragen | neu: `/vergleich` und `/vergleich/{slug}`; berührt Fußzeile und Kopfbereich der App-Hülle |
| 04 | Einwilligungs-Checkbox in drei Formularen, Abgleich der Kontakte in beide Richtungen, Löschkaskade bei Widerruf und Kontolöschung, Bestandsübertragung mit Trockenlauf, Sync-Stand in der Wartelisten-Verwaltung | berührt Partner-, Organisations- und Registrierformular sowie `/admin/warteliste`; neu: `docs/datenschutz.md` und der Werbe-Empfänger im Datenschutzabschnitt von `/legal` |
| 05 | Presseseite mit Boilerplate in drei Längen, Faktenblatt aus den Livezahlen, Bildpaket zum Herunterladen samt Nutzungsbedingungen, Person und Zitate, Meldungen, Pressekontakt | neu: `/presse` und ein Verweisblock auf `/about`; berührt Fußzeile und `/legal` (Betreiberangaben) |
| 06 | Öffentliches Ideen-Board zur Plattform: Einreichen mit Konto, Freigabe vor Veröffentlichung, Zustimmung, fünf Status mit erzwungener Ablehnungsbegründung, Dublettenzusammenführung, eine Mail bei Veröffentlichung | neu: `/community/ideen` und die Warteschlange in der Verwaltung; berührt Fußzeile, Admin-Dashboard sowie Kontolöschung und Datenexport aus Feature `01` |
| 07 | Zwei öffentliche Seiten: Roadmap in drei Status-Spalten samt Block „Bewusst nicht gebaut“, Changelog als redaktionelle Kurzfassung je Release nach Jahren gruppiert; Community-Ideen mit Status `Geplant` werden live eingezogen | neu: `/roadmap` und `/changelog`; berührt Fußzeile, `docs/prd.md` (Roadmap-Tabelle) und die Release-Checkliste in `CLAUDE.md` |
| 08 | Öffentliches Formular mit Plattformwahl (genau eine), Double-Opt-In, TestFlight-Link in der **zweiten** Mail, Abmeldelink, Aufräumlauf nach 30 Tagen, Kennzahl auf `/open` ab 50 Vormerkungen | neu: `/{_locale}/app` samt sprachfreier Weiterleitung; berührt Fußzeile, Startseite, `/admin/warteliste` (dritte Quelle), `/open` und die Löschkaskade aus Feature `01` |
| B01 | Registrierformular, Token 24 h, Bestätigungsmail, erneutes Senden, Hinweisseite | `RegistrationController`, `EmailVerificationController`, `RegistrationType`, `templates/registration/`, `templates/email_verification/`, `email/verification.html.twig` |
| B02 | `form_login`, `remember_me`, Abmelden, Zugriffsregeln der `main`-Firewall | `SecurityController`, `config/packages/security.yaml`, `templates/security/login.html.twig` |
| B03 | WebAuthn-Anmeldung ohne E-Mail-Eingabe, Passkeys anlegen/umbenennen/entfernen | `Security/PasskeyAuthenticator`, `Security/WebauthnUserEntityRepository`, `PasskeyController`, `Entity/WebauthnCredential`, `partials/_passkey_*`, `passkey_ui_controller.ts` |
| B04 | Name, E-Mail, Avatar hoch- und abladen, Passwortwechsel, Liste eigener Einreichungen | `ProfileController`, `ProfileType`, `ChangePasswordType`, `Service/AvatarUploadService`, `templates/profile/`, `partials/_avatar.html.twig` |
| B05 | Liste mit 14 Filtern, 3 Sortierungen, Seitenblättern zu je 6 | `RestaurantController::index`, `RestaurantRepository::findPaginated`, `templates/restaurant/index.html.twig` |
| B06 | Detailseite: Merkmale, Maße, Kontakt, Sozialkonten, Bestellwege, Galerie | `RestaurantController::show`, `templates/restaurant/show.html.twig`, `Entity/OrderingOption`, `Enum/OrderingPlatform` |
| B07 | ⚠ **Entfernt 2026-12-05** (#178), Dateien gelöscht — vorher: Mehrere Zeitfenster je Tag, „jetzt geöffnet", nächste Öffnung, Filter `?open=1` | `Entity/OpeningHour`, `Service/OpeningHoursService`, `Twig/OpeningHoursExtension`, `OpeningHourType`, `opening_hours_form_controller.ts`, `partials/_opening_hours.html.twig` |
| B08 | Küchen als eigene Entität, Autocomplete mit Anlegen im Formular, Filter, Abzeichen | `Entity/Cuisine`, `CuisineRepository`, `Api/CuisineApiController`, `tom_select_controller.ts`, `partials/_cuisine_badges.html.twig` |
| B09 | Hochladen, Alt-Text, Sortieren, Löschen, Titelbild, Lightbox | `Entity/RestaurantImage`, `Service/ImageUploadService`, `AdminRestaurantController` (Bild-Routen), `image_sort_controller.ts` |
| B10 | HAFAS-Abfrage, 24 h Cache, stiller Ausfall ohne Schlüssel | `Service/PublicTransportService`, `DTO/NearbyStop`, `partials/_nearby_stops.html.twig` |
| B11 | Fünfstufiger Wizard, 12 dreiwertige Pflichtfragen, Dankeseite | `CommunityController`, `RestaurantSuggestionType`, `Entity/RestaurantSuggestion`, `Enum/TriState`, `suggestion_wizard_controller.ts`, `partials/_tristate_field.html.twig` |
| B12 | Hero, „So funktioniert's", Top-6, „Warum Endlech.lu?", Handlungsaufruf | `HomeController`, `templates/home/index.html.twig`, `partials/_hero_badges.html.twig` |
| B13 | `/about`, `/criteria`, `/legal` inkl. Datenschutzabschnitt | `AboutController`, `KriterienController`, `ImpressumController` und die zugehörigen Templates |
| B14 | Landing-Page, Warteliste, Honeypot, Rate Limit, Double-Opt-In, interne Meldung | `PartnerController`, `PartnerWaitlistType`, `Entity/PartnerWaitlistEntry`, `Waitlist/`, `templates/partner/`, `email/partner/` |
| B15 | Übersicht plus zwei Zielgruppenseiten (seit 2026-10-14; vorher drei), typabhängige Prüfung, ohne JavaScript bedienbar | `OrganisationController`, `OrganisationWaitlistType`, `Entity/OrganisationWaitlistEntry`, `organisation_type_controller.ts`, `templates/organisation/`, `email/organisation/` |
| B16 | Kennzahlen zu Plattform, Wirkung, Finanzen; Verlauf, Diagramme, Druckansicht | `OpenController`, `Open/OpenStatsService`, `Open/AccessibilityScore`, `Open/CantonResolver`, `templates/open/` |
| B17 | `/open.json`, `/open/dataset.csv`, `/open/dataset.json` unter CC BY 4.0 | `Controller/Open/OpenDataController` |
| B18 | Finanzposten pflegen, Quartalssperre, monatlicher Snapshot per Cron und von Hand | `AdminFinanceController`, `FinanceEntryType`, `Entity/FinanceEntry`, `Entity/MetricSnapshot`, `Open/MetricSnapshotService`, `Command/`, `Schedule.php` |
| B19 | Admin-Shell, Rollenschranke, Kennzahlenübersicht, Sprachumschalter des Admins | `AdminDashboardController`, `AdminLocaleController`, `Service/AdminStatsService`, `templates/admin/base.html.twig` |
| B20 | Vollständiges CRUD, Verifizieren, alle Restaurantfelder inkl. Maßen und Koordinaten | `AdminRestaurantController`, `RestaurantType`, `templates/admin/restaurant/` |
| B21 | Vorschläge prüfen, genehmigen (erzeugt das Restaurant), ablehnen | `AdminSuggestionController`, `templates/admin/suggestion/` |
| B22 | Beide Wartelisten in einer Liste, Status pflegen, Restaurant zuordnen | `AdminWaitlistController`, `templates/admin/waitlist/` |
| B23 | JWT, CORS, Rate Limit, Fehlerformat, Swagger, sechs Endpunkte | `Controller/Api/V1/`, `Api/` (Transformer, `AssetUrlBuilder`), `EventSubscriber/`, `config/packages/{lexik_jwt,nelmio_*}.yaml` |
| B24 | Vier Sprachen, `/{_locale}`-Routing, Umschalter, hreflang, acht Kataloge | `config/packages/translation.yaml`, `config/routes.yaml`, `partials/_language_switcher.html.twig`, `language_switcher_controller.ts`, `translations/` |
| B25 | Manifest, Service Worker, Offline-Rückfall, App-Icons, Bottom-Navigation | `public/manifest.webmanifest`, `public/sw.js`, `public/offline.html`, `public/icons/`, `partials/_bottom_nav.html.twig`, `assets/app.ts` |
| B26 | Banner beim ersten Besuch, Wahl 365 Tage im Cookie, Wiederöffnen aus der Fußzeile | `cookie_consent_controller.ts`, `partials/_cookie_banner.html.twig` |

## Reihenfolge der Rückerfassung

Nach **Risiko**, nicht nach Nummer. Die Rückerfassung ist die Eintrittskarte für
`sdd-qa`, und die QA ist an einem Bestandsprojekt ein Sicherheitsaudit — wer mit der
Darstellung anfängt, auditiert zuletzt, was zuerst brennen kann.

```
B01 → B02 → B03 → B04 → B23 → B19 → B14 → B15 → B22 → B17     Rang 1
    → B10 → B18                                                Rang 2
    → B11 → B09 → B20 → B21 → B08                              Rang 3
    → B05 → B06 → B07 → B12 → B16 → B13 → B24 → B25 → B26      Rang 4
```

### Rang 1 — Personendaten und Zugriffsregeln

| Feature | Warum hier |
|---|---|
| B01 · B02 · B03 | die drei Wege in ein Konto. B03 trägt zusätzlich einen zweiten Authenticator an derselben Firewall und einen Signaturzähler als Klon-Schutz |
| B04 | Änderung eigener Stammdaten plus Datei-Upload in ein öffentlich ausgeliefertes Verzeichnis |
| B23 | zweite, staatenlose Tür zu denselben Konten — eigene Firewalls, eigenes Rate Limit, eigenes Fehlerformat. Ein Fehler hier ist von außen ohne Sitzung erreichbar |
| B19 | die Rollenschranke selbst. Alles darunter verlässt sich darauf |
| B14 · B15 · B22 | E-Mail-Adressen **Dritter** mit Einwilligungszeitpunkt, Double-Opt-In-Token und einer Admin-Ansicht darüber |
| B17 | veröffentlicht aktiv einen Datensatz. Was hier versehentlich mitgeht, ist nicht zurückzuholen |

### Rang 2 — externe Dienste

| Feature | Warum hier |
|---|---|
| B10 | ruft eine fremde Schnittstelle mit Koordinaten aus der Datenbank; Ausfall und Zeitüberschreitung müssen die Seite tragen |
| B18 | zeitgesteuerter Lauf ohne Betrachter. Fällt er aus, fehlt die Historie unbemerkt — und sie lässt sich nicht rückwirkend erzeugen |

### Rang 3 — Nutzereingaben und Uploads

B11 nimmt Eingaben von angemeldeten Nutzern entgegen, B09 und B20 verarbeiten
Dateien und schreiben in den öffentlichen Bestand, B21 überführt Fremdeingaben in
veröffentlichte Datensätze, B08 erlaubt das Anlegen neuer Werte über eine
Schnittstelle.

### Rang 4 — Darstellung und Querschnitt

B05 und B06 sind der eigentliche Zweck der Anwendung und stehen trotzdem hinten: Sie
lesen nur. B24, B25 und B26 sind Querschnitt und werden in jedem der vorherigen
Features ohnehin mitgeprüft.

## Was bewusst kein Feature ist

| Bereich | Warum nicht |
|---|---|
| Fehler-Tracking (Sentry) | Betrieb, nicht Funktion — gehört zu `sdd-betrieb` |
| Deployment (`cd.yml`, `deploy.sh`) | dito |
| Testdaten (`DataFixtures/`) | Werkzeug der Entwicklung |
| Barrierefreiheitsmerkmale **der Restaurants** | kein eigener Ort im Code: sie sind Felder auf `Restaurant` und erscheinen in B05, B06, B11, B20 und B23. Die Bewertungsregel darüber (`AccessibilityScore`) gehört zu B16. **Nicht zu verwechseln mit Feature `02`** — das ist die Zugänglichkeit der Plattform selbst und sehr wohl ein Feature |
| E-Mail-Versand | Infrastruktur, verteilt über B01, B14 und B15 |
