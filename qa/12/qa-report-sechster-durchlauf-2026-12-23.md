# 12 · Onboarding für neue Nutzer — Testbericht

Stand: 2026-12-23 · **Fünfte Nachprüfung** (sechster Durchlauf) nach dem fünften und sechsten Auftrag: BF-244, BF-242, BF-247 und
die Entscheidungen OF-08 und OF-09 · Geprüft gegen `spec.md` (AK-01 bis AK-69, EC-01 bis EC-10), dazu `08/AK-50`, `08/AK-51` und
`04/AK-14` in neuer Fassung · in eigener Session, ohne Bauverlauf · Vorstufe `building`, die Abschlussberichte als Suchliste gelesen ·
Branch `fix/12-onboarding-befunde` (HEAD `24c146e`), der Bau liegt uncommittet im Arbeitsstand. Archiv unter `qa/12/`:
`qa-report-erster-…` bis `-vierter-durchlauf-2026-10-23.md` und `-fuenfter-durchlauf-2026-12-23.md`.

**Prüfumgebung.** Kopie des Arbeitsstands (Quellen, Templates, Tests am Ende Datei für Datei gleich), eigener Container MySQL 8.0 mit
frischen Fixtures, PHP 8.5.14. Server aus der Kopie: `:8099` Entwicklung, `:8098` mit den Upload-Grenzen des Produktionsbildes
(8M/10M), `:8097` mit `TRUSTED_PROXIES` und Webhook-Geheimnis (Attrappe), `:8096` mit vier Arbeitsprozessen, `:8095` und
`:8093` Produktionsmodus (`:8093` vier Prozesse), `:8094` mit Zählskript-Attrappe unter der echten Adresse `/zaehler.js`.
Browser: Chromium über Playwright, ohne Oberfläche. Brevo ist ein Nachbau; Wettläufe mit zwei echten Prozessen. Nichts ging an die
Produktion, an Brevo oder an Umami, die Entwicklungsdatenbank blieb unberührt. Nachweise: `qa/12/nachpruefung5/`.

## Fazit

**Production-ready: ja.** Kein Befund *kritisch* oder *hoch* ist offen.

**56 von 69 Kriterien bestanden, keines durchgefallen, 13 nicht prüfbar; 10 von 10 Randfällen bestanden.** BF-244 (*hoch*), BF-242
(*mittel*) und BF-247 (*niedrig*) sind behoben, OF-08 und OF-09 wirken wie entschieden. **Kein neuer Befund.** Weiter offen und vom
Betreiber zurückgestellt: BF-243, BF-245, BF-246 (alle *niedrig*); sie blockieren nicht.

⚠ **BF-244 liegt weiter auf der Produktion**, bis dieser Branch ausgeliefert ist. Der Code dort ist seit `v2026.10.23` unverändert.

**Nächster Aufruf:** `/sdd-deploy 12`.

| | Anzahl |
|---|---|
| Akzeptanzkriterien | 69, davon 56 bestanden, 0 durchgefallen, **13 nicht prüfbar** |
| Edge Cases | 10 von 10 bestanden |
| Behobene Befunde | 3 von 3 bestätigt (BF-242, BF-244, BF-247), dazu OF-08 und OF-09 |
| Neue Befunde | 0 |
| Zurückgestellte Befunde | 3, alle *niedrig*; Beschreibung und Grad stimmen noch |
| Tests neu geschrieben | 0 — die Reproduktionen und Bau-Tests decken die Fälle; Messskripte `a22`, `b03`, `b04` neu |
| Volle Suite | **2629 Tests, 18 057 Assertions, 48 übersprungen, im Endstand 0 Fehlschläge** |
| Vollständige Zustandssuche | `INVARIANTE_VOLL=1`: **15 Tests, 127 Assertions, grün** (28:38 Min., weil die übrigen Messungen daneben liefen; `invariante-voll`) |

**Nicht prüfbar (13):** AK-19 verlangt eine Person mit Stoppuhr, AK-67 einen Screenreader. AK-33, AK-35 und AK-36 hängen zur Hälfte
an Brevo; ihre Anwendungsseite ist belegt. AK-40, 41 und 43 bis 48 liegen ganz in Brevo oder im Postfach, und der Auftrag schließt
den echten Dienst aus.

## Nachprüfung der behobenen Befunde und Entscheidungen

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-244 · Unbestätigtes Konto nimmt den Kontakt des echten Inhabers mit | ✅ **behoben** | Ganzer Weg über den Server: Der Kontakt des Inhabers bleibt mit Name, Organisation und Herkunft stehen, unter der Adresse des Fremden entsteht keiner (`a18`). Vier Testfälle auf HEAD rot, jetzt grün; ein bestätigtes Konto nimmt seinen Kontakt weiter mit |
| BF-242 · Abbestellen während eines Laufs | ✅ **behoben** | Zwei echte Prozesse: Für Konto B geht nur noch der Sperraufruf hinaus, bei Brevo wird es nicht angelegt (`a19`). Vier Testfälle auf HEAD rot, jetzt grün |
| BF-247 · Wartelisten-Eintragung zählt bei jeder Rückkehr | ✅ **behoben** | Browser, alle fünf Formulare der drei Listen: beim Eintragen genau ein Ereignis, bei je drei Rückkehren keines, die Meldung bleibt sichtbar; ebenso bei verspätetem Zählskript (`b03`). Drei Tests auf HEAD rot, jetzt grün |
| OF-08 · Löschen eines unbestätigten Kontos (`08/AK-50`, `04/AK-14`) | ✅ **bestanden** | Server: Vormerkung und Kontakt der Adresse unverändert, nur das Konto ist weg. Gegenprobe bestätigt: Vormerkung weg, Kontakt `removal_pending` (`a22`) |
| OF-09 · Datenexport eines unbestätigten Kontos (`08/AK-51`) | ✅ **bestanden** | Export mit und ohne fremde Vormerkung zeichengleich; Gegenprobe bestätigt: Eintrag steht darin (`a22`) |

**Sind die mitgelieferten Tests echte Nachweise?** Gegen den Produktivcode von HEAD fallen von 47 Prüfläufen des Baus **33** durch
(`bau-tests-gegen-head`); die 14 grünen sind Gegenproben oder sichern älteres Verhalten.

**Frühere Befunde:** alle Reproduktionen scharf (`QA12_REPRO=1`): 34 Tests, rot sind genau die drei zurückgestellten; übersprungen ist
BF-156 (bildet einen alten Browser nach, im echten Browser bestanden). Am Server bzw. im Browser erneut gemessen und weiter behoben: BF-155, BF-156,
BF-158, BF-159, BF-164, BF-169 bis BF-178, BF-182 bis BF-185.

## Akzeptanzkriterien im Einzelnen

Ausgaben unter `qa/12/nachpruefung5/<Name>.ausgabe.txt`. ✅ bestanden, ⚠️ nicht prüfbar.

### Wann die Einführung erscheint — `a01-wann`, `a01b-ak07`

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-01 | ✅ | Registrierung, Link als Gast, erste Anmeldung → 302 `/de/einfuehrung`, „Schritt 1 von 4"; im Browser ebenso |
| AK-02 | ✅ | Zweites Gerät und dritte Anmeldung → `/de/`; auf Schritt 2 verlassen → nächste Anmeldung `/de/` |
| AK-03 | ✅ | Gemerktes Ziel → 302 `/de/community/suggest`, Anzeige nicht vermerkt; nächste Anmeldung → Einführung |
| AK-04 | ✅ | Unbestätigt → `/de/`, Merker 0 |
| AK-05 | ✅ | Eigener Link, angemeldet → 302 `/de/einfuehrung`, Meldung „bestätigt" |
| AK-06 | ✅ | `user@` und `admin@` je zweimal → `/de/` |
| AK-07 | ✅ | Altes unbestätigtes Konto: Link neu angefordert → Merker 1, erste Anmeldung → Einführung |
| AK-08 | ✅ | API-Registrierung 201, Link → Merker 1, erste Website-Anmeldung → Einführung |
| AK-09 | ✅ | Profillink öffnet Schritt 1, Anzeigedatum unverändert (Beschriftung: H-1) |
| AK-10 | ✅ | Gast: fünf Adressen und POST → 302 `/de/login`, kein Inhalt; unbekannter Schritt 404 |
| AK-11 | ✅ | Unbestätigt: vier GET und zwei POST → 302 `/de/verify`, Konto unverändert |

### Ablauf — `a02-ablauf`, `b01-browser`

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-12 | ✅ | „Weiter" durch vier Bildschirme, am Ende die Suche |
| AK-13 | ✅ | Bereits abonniert: drei Schritte, der Newsletter-Schritt entfällt |
| AK-14 | ✅ | „Schritt N von 4" bzw. „von 3" in Überschrift und Titel, fünf Sprachen |
| AK-15 | ✅ | Durchklicken ändert weder Konto noch Kontakte (Kontaktzeilen 39 → 39) |
| AK-16 | ✅ | „Zurück" führt ab Bildschirm 2 auf den vorigen |
| AK-17 | ✅ | „Einführung beenden" auf jedem Bildschirm → Suche |
| AK-18 | ✅ | 375 und 320 px, vier Bildschirme, fünf Sprachen: Kopfzeile und untere Leiste da, nichts verdeckt, kein Überlauf (`b01`); Bilder im Produktionsmodus angesehen (`b04`, `telefon-…png`) |
| AK-19 | ⚠️ | Verlangt eine Person, die Endlech.lu nicht kennt, mit Stoppuhr |

### Bildschirm 1 bis 3 — `a02`, `a03-begriffe`, `a04-upload`, `a04b-curl`, `a04c-profilmeldung`

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-20 | ✅ | Begrüßung mit Name; im Browser führen beide Knöpfe ans Ziel, `/de/community/suggest` und `/de/app` (`b03`) |
| AK-21 | ✅ | Kein Wort zu Bewertungen, Kommentaren oder Favoriten in fünf Sprachen (frz. „comment" heißt „wie") |
| AK-22 | ✅ | Alle verlangten Erklärungen in fünf Sprachen |
| AK-23 | ✅ | 20 Begriffe stehen wortgleich auf Einführung und Detailseite |
| AK-24 | ✅ | Vorbehalt „was wir erfasst haben" in fünf Sprachen |
| AK-25 | ✅ | JPG, PNG, WebP und genau 2 000 000 Byte gespeichert; dasselbe Bild in Kopfzeile, Bildschirm und Profil |
| AK-26 | ✅ | Zu groß → 422, Meldung am Feld, altes Bild bleibt, „Weiter" da; im Profil dieselbe Meldung |
| AK-27 | ✅ | Text, PHP-Code und GIF → 422 mit Formatmeldung, Bild unverändert |
| AK-28 | ✅ | Hinweis zur Sichtbarkeit in fünf Sprachen |
| AK-29 | ✅ | Fünf Uploads nacheinander: eine Datei übrig, das neueste Bild gilt |

### Bildschirm 4 und Profil — `a06-newsletter`, `a07-deckel`, `a20-ak69`

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-30 | ✅ | Ein Häkchen, nicht vorausgewählt |
| AK-31 | ✅ | Text nennt Inhalt, Willkommens-Mail und beide Abmeldewege, fünf Sprachen |
| AK-32 | ✅ | Ohne Häkchen weiter zur Suche, keine Einwilligung, kein Kontakt |
| AK-33 | ⚠️ | Anwendungsseite belegt (Einwilligung, Auftrag `pending`, Sprache `fr`, Rumpf am HTTP-Client); ob der Kontakt binnen 15 Minuten bei Brevo steht, nicht |
| AK-34 | ✅ | „Nicht abonniert" ↔ „Abonniert seit 23.12.2026" mit passendem Schalter |
| AK-35 | ⚠️ | wie AK-33 |
| AK-36 | ⚠️ | Anwendungsseite belegt: Einwilligung weg, Sperrauftrag gestellt und von einem Lauf übertragen, auch nach 504. Brevos Versandstopp nicht prüfbar |
| AK-37 | ✅ | Webhook mit falschem Geheimnis 401; `unsubscribed` → Profil „Nicht abonniert" |
| AK-38 | ✅ | Unbestätigt: Einwilligung ohne Kontakt, Hinweis im Profil; nach der Bestätigung Kontakt `pending` |
| AK-39 | ✅ | Name ändern ohne Einwilligung gelingt; Vorschlagen und Abstimmen in der Suite grün |
| AK-69 | ✅ | Abmeldung jünger als die Einwilligung → „Nicht abonniert", Sperre bleibt, ein Klick abonniert die neue Adresse; ebenso ohne eigene Kontaktzeile. Gegenprobe: jüngere Einwilligung bleibt „Abonniert" |

### Willkommens-Mail (Einstellung in Brevo)

Die Automation läuft seit dem 2026-10-23. Belege des Betreibers liegen in `qa/12/t06/` und
`features/12-onboarding-neue-nutzer/willkommens-mail/README.md`. Ich habe sie gelesen, aber **nicht selbst ausgeführt**:
Der Auftrag schließt den echten Dienst aus.

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-40 | ⚠️ | Zustellung im echten Postfach. Betreiber: französische Mail nach dem Durchlauf auf der Produktion erhalten |
| AK-41 | ⚠️ | Braucht die Mail; der Weg ab dem Webhook ist mit AK-37 belegt |
| AK-42 | ✅ | Ohne Einwilligung entsteht weder Auftrag noch Kontakt |
| AK-43 | ⚠️ | Bedingung `ORIGIN = ACCOUNT` in Brevo (laut Betreiber gesetzt) |
| AK-44 | ⚠️ | Wiedereintritt laut Betreiber aus. Anwendungsseite: gesperrt statt gelöscht |
| AK-45 | ⚠️ | Einstellung der Automation |
| AK-46 | ⚠️ | Postfach nicht prüfbar. Anwendungsseite geschlossen: Abbestellen vor dem Lauf und während des Laufs hält, der Kontakt wird bei Brevo nicht mehr angelegt (`a19`, BF-242 behoben) |
| AK-47 | ⚠️ | Inhalt liegt in Brevo |
| AK-48 | ⚠️ | Inhalt liegt in Brevo; die Attributliste der Anwendung ist unverändert (AK-56) |

### Verwaltung, Messung, Datenschutz — `a02`, `a08`, `a08b`, `a09-produktion`, `b01-browser`

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-49 | ✅ | Kachel 10 / 30 = SQL, ohne Links und Adressen; als Nutzer 403 |
| AK-50 | ✅ | Browser: genau `einfuehrung_begonnen`, `_abgeschlossen`, `_beendet`; Upload und Häkchen zählen nichts |
| AK-51 | ✅ | Ereignisse ohne Daten außer `schritt` |
| AK-52 | ✅ | Profil ohne Zählskript, Schalter löst nichts aus |
| AK-53 | ✅ | Datenbank: nur `onboarding_due` und `onboarding_shown_at`, keine weitere Spalte (`ak53-spalten`) |
| AK-54 | ✅ | Eingabefelder aller Bildschirme, fünf Sprachen: nur Datei und Häkchen |
| AK-55 | ✅ | Produktionsmodus: 615 Protokollzeilen, 0 Treffer für Adresse, Name, Dateiname, Schlüssel (`ak55-protokolle`) |
| AK-56 | ✅ | `Feature12PayloadMapperTest`: Attributliste genau die aus 04 |
| AK-57 | ✅ | Untergeschobene fremde Kennung ändert nur das eigene Konto |
| AK-58 | ✅ | Fremde Herkunft bzw. falsches Token abgewiesen, mit Meldung, Konto unverändert |
| AK-59 | ✅ | 11. und 12. Wechsel abgewiesen, trotz wechselnder Absenderadresse; der Einführungsschritt ebenso |
| AK-60 | ✅ | Drei Absendungen ohne Wechsel verbrauchen nichts |
| AK-61 | ✅ | Bestätigtes Konto: Konto, Bilddatei, Merker weg; Kontakt `removal_pending`. Unbestätigtes Konto: siehe OF-08. „Datei vorhanden JA" in `a08` ist der Zwischenspeicher von PHP, `a08b` prüft sauber |
| AK-62 | ✅ | Datenexport nennt beide Angaben und die Einwilligung, gleich der Datenbank |
| AK-63 | ✅ | Kein Schlüssel im Quelltext von fünf Seiten |

### Sprachen und Zugänglichkeit — `a02`, `b01-browser`, `lint-uebersetzung`

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-64 | ✅ | Alle Bildschirme in fünf Sprachen, keine fehlenden Schlüssel |
| AK-65 | ✅ | Sprachwechsel de → fr bleibt auf Schritt 2 |
| AK-66 | ✅ | Ganzer Weg nur mit Tastatur, sichtbarer Fokusrahmen an jedem Element |
| AK-67 | ⚠️ | Kein Screenreader. Mechanik belegt: Fokus auf „Schritt N von 4 …", Titel passend |
| AK-68 | ✅ | Kein Bedienelement unter 44 × 44 px bei 375 und 320 px, fünf Sprachen |

## Edge Cases

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-01 | ✅ | Auf Gerät A gesehen → auf B nicht mehr (`a01`) |
| EC-02 | ✅ | Verbindung nach 40 000 Byte gekappt: Bild und Dateizahl unverändert, Bildschirm 200 (`ec02-abbruch`) |
| EC-03 | ✅ | Abos ohne erreichbares Brevo: Erfolgsmeldung, Zeile `pending`; 504 → Auftrag bleibt und wird nachgeholt (`a06`, `a17`) |
| EC-04 | ✅ | Fremdes Konto bleibt angemeldet; das bestätigte bekommt die Einführung (`a01`) |
| EC-05 | ✅ | Abgelaufener Link → `/de/verify`, Merker 0 |
| EC-06 | ✅ | Nur mit „angemeldet bleiben": Zielseite statt Einführung, Anzeige offen |
| EC-07 | ✅ | Passwort zurückgesetzt, erste Anmeldung → Einführung |
| EC-08 | ✅ | Zwei Tabs: Einwilligung unverändert, eine Kontaktzeile (`a06`) |
| EC-09 | ✅ | Neustart zählt „begonnen" einmal, auch bei 3 s verspätetem Skript; Kachel unverändert (`b01`, `b02`, `a08`) |
| EC-10 | ✅ | Konto in anderer Sitzung gelöscht → Anmeldeseite, nichts gespeichert (`a08`) |

## Regression

**Volle Suite** (`php bin/phpunit`, in fünf Teilen gleichzeitig, je eigene Kopie und Datenbank): 2629 Tests = `--list-tests`, 18 057
Assertions, 48 übersprungen (`volle-suite`). Im ersten Lauf ein Fehlschlag: `UserRepositoryTest::testFindRecentReturnsNewestFirst`.
Fixtures und Test lagen in derselben Sekunde, und `findRecent()` sortiert nur nach `created_at`. Mit gleichem Zeitstempel
nachgestellt, einzeln dreimal grün, der Teil wiederholt mit 0 Fehlschlägen; älter als dieser Bau (H-25). Typprüfung, ESLint, `lint:twig`,
`lint:yaml`, `lint:container` ohne Befund, keine fehlenden Übersetzungen. `schema:update --dump-sql` meldet nur vorbestehende
Abweichungen; der Bau enthält keine Migration.

| Feature | Warum berührt | Hauptweg |
|---|---|---|
| 04 | Lauf, Auftragsbuch, Webhook, Adresswechsel | ✅ `a06`, `a17`, `a19` bis `a21` (offen: BF-243, BF-245, BF-246) |
| B04 | Adresswechsel ruft `changeEmail()` | ✅ Wechsel mit Bild, Deckel, 422 bei ungültigen Eingaben (`a05`, `a05b`, `a15`, `a16`) |
| 01 | Löschung und Datenexport geändert | ✅ `a08`, `a08b`, `a22` |
| 08, B14, B15 | Erfolgsmeldung, Auftragsbuch, Löschung | ✅ alle drei Listen im Browser eingetragen (`b03`), App-Vormerkung bestätigt (`a22`) |
| 11 | jeder Messauslöser wartet auf das Zählskript | ✅ Klick auf Bestellweg zählt einmal, keine JS-Fehler (`b01`) |
| B01, B02, B03 | Bestätigung, Anmeldung, Passkey-Weg | ✅ Browser: Registrierung → Link → Anmeldung in derselben Sitzung (`b02`); Passkey-Challenge 200 (`a11`) |
| B06, B11, B19, 10 | Suche, Vorschlagen, Verwaltung, Sitemap | ✅ `a08`, `a11`, `b01` |

## Sicherheitsprüfung

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Zugriff auf fremde Daten | bestanden | Unbestätigtes Konto mit fremder Adresse: Adresswechsel, Newsletter-Schalter, Export und Löschung lassen Kontakt und Vormerkung des Inhabers unverändert (`a18`, `a22`). Untergeschobene Kennungen wirkungslos (AK-57) |
| Rate Limits | bestanden | `newsletter_toggle` am Konto (AK-59), `email_change` ab dem 4. Wechsel, auch auf neue Adressen (`a05b`) |
| Personendaten in Protokollen | bestanden | AK-55 |
| Rumpf an Brevo | bestanden | nur die vereinbarten Attribute (AK-56), Zählaufrufe ohne Personenbezug (AK-51) |
| Zugriffsregeln am Server | bestanden | Gast, Unbestätigte, Nutzer auf `/admin` (AK-10, AK-11, AK-49) |
| CSRF | bestanden | AK-58 |
| Eingaben | bestanden | Überlange, falsch geformte und schädliche Werte: nie HTTP 500 (`a12`) |
| Geheimnisse | bestanden | keine im Diff und in neuen Dateien, keine im Seitenquelltext (AK-63) |
| Wettläufe | bestanden, **BF-243** offen (*niedrig*) | Abos, Uploads, Upload neben Löschen: auch im Produktionsmodus kein 500, keine verwaiste Datei (`a10`, `a10-prod`, `a13`); Abbestellen neben dem Lauf (`a17`, `a19`) |

## Fehler

**Keine neuen.** Drei bleiben offen, alle vorbestehend, am 2026-12-23 vom Betreiber zurückgestellt bis zum nächsten Auftrag, der
`src/Marketing` anfasst. Reproduktionen in `Qa12Nachpruefung5Test`, scharf 3 von 3 rot (`reproduktionen-scharf`). Beschreibung und Grad
stimmen unverändert.

### BUG-34 · Statuswechsel in der Verwaltung während der Übertragung geht verloren — niedrig (BF-243, 04)

**Reproduktion** (zwei echte Prozesse, `a19`, `testBf243…`): Während des Aufrufs setzt die Verwaltung einen Eintrag auf „converted".
**Erwartet:** Der nächste Lauf überträgt den neuen Status. **Tatsächlich:** Die Zeile gilt als `synced`, Brevo behält „confirmed".
**Ort:** `MarketingSyncService::festhalten()` vergleicht Status, Name, Sprache und Herkunft nicht. **Vorschlag:** `updated_at` in die Bedingung.

### BUG-36 · Adresswechsel auf spät gesperrte Adresse: Profil „abonniert", Brevo gesperrt — niedrig (BF-245, 12 / 04)

**Reproduktion** (`testBf245…`, Zustand konstruiert, am Server nicht nachgestellt): Das Konto willigt nach der Abmeldung der
neuen Adresse ein, deren Sperre wird aber erst danach an Brevo übertragen; dann wechselt das Konto dorthin.
**Erwartet:** Die Sperre wird bei Brevo aufgehoben. **Tatsächlich:** Kein Auftrag dafür; das Profil sagt „abonniert", es kommt nichts an. Seltene Lage.
**Ort:** `changeEmail()` zusammen mit der Bedingung `syncedAt < consentAt` im Mapper. **Vorschlag:** `synced_at` beim Wechsel leeren (wie BF-178).

### BUG-37 · Bei Brevo gelöschter Kontakt: Profil „abonniert", Zeile gesperrt — niedrig (BF-246, 04)

**Reproduktion** (`testBf246…`): Konto bestellt ab und willigt wieder ein; danach meldet Brevo `contactDeleted`.
**Erwartet:** Profil und Auftragsbuch sagen dasselbe. **Tatsächlich:** Die Zeile ist gesperrt, die Einwilligung am Konto bleibt.
**Ort:** Webhook-Zweig `contactDeleted`. **Vorschlag:** Einwilligung mit zurücknehmen oder die Zeile neu übertragen — eine Entscheidung des Betreibers (Umfeld BF-90).

## Hinweise (keine Befunde)

- **Unverändert gültig** aus den vorigen Berichten: H-1 (Linktext „Einführung ansehen" weicht von AK-09 ab), H-2, H-3, H-5 bis H-10, H-12 bis H-14, H-16, H-19, H-20.
- **H-11** · Ein Fenster von Millisekunden zwischen Lesen und Aufruf besteht weiter; der Auftrag bleibt dabei erhalten.
- **H-18** · Bei schnellem Hin und Her kann der Einwilligungszeitpunkt bis zu 6 s vor der Uhr liegen (`a21`), so auch im Datenexport.
- **H-21** · Die Zustandssuche deckt Kontolöschung, `contactDeleted` und Statuswechsel nicht ab.
- **H-22 (erweitert)** · Veraltete Texte: Der Kopf der Spec nennt den Status `tasked`; OF-07, OF-08, OF-09 sowie `08/AK-50`, `08/AK-51` und `04/AK-14` sagen „noch nicht gebaut".
- **H-23** · Der Branch trägt die Commits zu Sponsoren und Recherche, die beim Merge mitgehen.
- **H-24 (neu)** · Wer die Registrierung nie bestätigt, aber einen Adresswechsel bestätigt, gilt weiter als unbestätigt (`a22`). Seit OF-08 und OF-09
  heißt das auch: Die eigene App-Vormerkung bleibt beim Löschen stehen und fehlt im Export. Die Ursache ist entschieden (`B04/OF-05`: der
  Wechsel bestätigt das Konto) und gehört zu Feature `18`; dessen Auftrag sollte diese Folge mitprüfen.
- **H-25 (neu)** · `UserRepositoryTest::testFindRecentReturnsNewestFirst` fällt durch, wenn Fixtures und Test in dieselbe Sekunde fallen.
- **H-26 (neu, nur Test)** · Die Zustandssuche merkt nicht, wenn eine Anfrage **neben** einem Lauf abstürzt: `lauf()` fängt die Ausnahme und meldet
  „Ereignis kann hier nicht eintreten", die Suche geht weiter. Nachgestellt mit einer eingebauten Ausnahme beim Abbestellen: alle vier Suchen
  bleiben grün, nur fünf der elf festen Folgen werden rot (`reviewer-fund-invariante`). Vorschlag: die Ausnahme nach dem Lauf erneut werfen.

## Codequalität

Ein `code-reviewer`-Durchlauf über den Diff: kein Fund im Produktivcode, einer im Test (H-26), selbst nachgestellt und bestätigt. Seine
Randnotiz zum Adresswechsel steht als H-24.

## Nachtrag 2026-12-24 (Bau, nicht nachgeprüft)

BUG-34 (BF-243), BUG-36 (BF-245) und BUG-37 (BF-246) sind auf `fix/12-restbefunde` behoben, ihre Reproduktionen in
`Qa12Nachpruefung5Test` scharf und grün. Im Bau gefunden und mitbehoben: BF-248, BF-249, BF-250. H-21 und H-26 sind erledigt, mit
einer Grenze: Statuswechsel neben einem Widerruf prüft die Zustandssuche nur als feste Folgen. Einzelheiten in `tasks.md`.

## Nächster Schritt

`/sdd-deploy 12`. Es gibt keine Migration, aber uncommittete Änderungen: vor dem Ausrollen einchecken. Sollen die drei zurückgestellten
Befunde vorher weg, zuerst `/sdd-klaeren 12`, dann `/sdd-build 12`.
