# 12 · Onboarding für neue Nutzer — Testbericht

Stand: 2026-12-25 · **Siebte Nachprüfung** (achter Durchlauf) nach dem achten Auftrag: BF-251, BF-252, BF-253 und das im Bau gefundene
BF-254 · Geprüft gegen `spec.md` (AK-01 bis AK-69, EC-01 bis EC-10), dazu die berührten Kriterien aus Feature 04 · unabhängig vom Bau,
Abschlussbericht als Suchliste gelesen · Vorstufe `building` · Branch `fix/12-restbefunde` (HEAD `cb47268`), der Bau liegt uncommittet im
Arbeitsstand. Archiv unter `qa/12/`, zuletzt `qa-report-siebter-durchlauf-2026-12-24.md`.

**Prüfumgebung.** Arbeitsstand und HEAD nebeneinander, Entwicklungs- und Produktionsmodus, gegen eine eigene Datenbank (MySQL 8.0). Server
mit sechs Arbeitsprozessen, damit gleichzeitige Anfragen wirklich gleichzeitig laufen; Browser Chromium über Playwright. Brevo und das
Zählskript sind Nachbauten; nichts ging an die Produktion, an Brevo oder in ein Postfach. Nachweise: `qa/12/nachpruefung7/`; die Skripte
`a01` bis `a22` und `b01` bis `b05` liegen in `nachpruefung5/` und `nachpruefung6/`.

## Fazit

**Production-ready: ja.** Kein Befund *kritisch*, *hoch* oder *mittel* ist offen. **Aber nicht befundfrei:** Zwei Befunde sind neu, beide
*niedrig*: BF-255 (vorbestehend, durch den Bau häufiger) und BF-256 (ein Prüflauf dieses Baus wackelt). Das Ziel des Betreibers, keine offenen Befunde bei Feature 12, ist damit noch nicht erreicht.

**56 von 69 Kriterien bestanden, keines durchgefallen, 13 nicht prüfbar; 10 von 10 Randfällen bestanden.** Alle vier beauftragten Befunde
sind behoben. Durch den Bau verschlechtert hat sich eine Stelle: BF-255 tritt neben einem Widerruf häufiger ein als auf HEAD (32,5 statt 20,4 %).

**Nächster Aufruf:** `/sdd-klaeren 12` — drei Entscheidungen stehen an, BF-255 und BF-256 (beheben oder als Grenze annehmen) und OF-10 (Wortlaut).
Ausliefern (`/sdd-deploy 12`) geht auch vorher: Der Bau schließt vier Lücken der heutigen Produktion, zwei davon *mittel*.

| | Anzahl |
|---|---|
| Akzeptanzkriterien | 69, davon 56 bestanden, 0 durchgefallen, **13 nicht prüfbar** (wie bisher) |
| Edge Cases | 10 von 10 bestanden |
| Beauftragte Befunde | 4 von 4 behoben |
| Neue Befunde | 2, beide *niedrig* und reproduziert: BF-255 (vorbestehend, durch den Bau häufiger), BF-256 (neu, nur Prüflauf) |
| Tests neu geschrieben | `Qa12Nachpruefung7Test`: 1 grün, 1 Reproduktion (ohne `QA12_REPRO=1` übersprungen) |
| Volle Suite | **2929 Tests, 23 817 Assertions, 46 übersprungen, 0 Fehlschläge** (`volle-suite`; braucht mehr als 128 MB, siehe H-36). Ein zweiter Lauf in acht Bahnen neben der Zustandssuche war **rot**: 2 Fehlschläge, beide BF-256 |
| Vollständige Zustandssuche | `INVARIANTE_VOLL=1`: **72 Tests, 5344 Assertions, grün** (`invariante-voll`) |

**Nicht prüfbar (13):** AK-19 verlangt eine Person mit Stoppuhr, AK-67 einen Screenreader. AK-33, AK-35 und AK-36 hängen zur Hälfte
an Brevo; ihre Anwendungsseite ist belegt. AK-40, 41 und 43 bis 48 liegen ganz in Brevo oder im Postfach.

## Nachprüfung der beauftragten Befunde

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-251 · Widerruf ohne Kontaktzeile | ✅ **behoben** | Echte gleichzeitige Anfragen, 160 Runden Widerruf gegen Statuswechsel, davon 40 ohne Zeile: kein Auftrag verloren, keine Antwort 500. 60 Widerrufe neben dem Bestandsimport: ebenso (`a23`). HEAD verliert heute 11 von 80, davon 2 ohne Zeile, und antwortet dreimal mit 500 |
| BF-252 · Profil „Abonniert" ohne Kontakt | ✅ **behoben** | Über die Oberfläche (`a28`): HEAD zeigt nach der Bestätigung „Abonniert seit", obwohl der Löschauftrag offen ist; der Arbeitsstand behält die Sperre und zeigt „Nicht abonniert" |
| BF-253 · Bestätigungsklick überschreibt Status | ✅ **behoben** | 79 wirksame gleichzeitige Paare: Status in Eintrag und Kontakt stets gleich, keiner verloren. HEAD: in 5 von 120 blieb der Kontakt auf dem alten Status (`a24`). Bau-Tests auf HEAD 34 von 37 rot |
| BF-254 · Adresswechsel nimmt fremden Kontakt mit | ✅ **behoben** | Über die Oberfläche (`a28`): Auf HEAD wandert die Zeile samt Organisationsnamen an die neue Adresse, und der Widerruf an der alten bewirkt nichts. Jetzt bleibt sie beim Eintrag, der Widerruf stellt den Löschauftrag, ein abonniertes Konto bekommt eine eigene Zeile. Neben einem Widerruf 60 von 60 richtig, HEAD 33 von 60 falsch (`a24`) |

Welche Bau-Tests auf HEAD rot sind, steht in `bau-tests-gegen-head`. Die Integrationstests zu BF-251 bis BF-254 fallen dort meist nur durch,
weil Klassen fehlen; das zählt nicht als Beleg, deshalb die Messungen oben. Alle älteren Reproduktionen sind scharf grün
(`reproduktionen-scharf`).

## Akzeptanzkriterien im Einzelnen

Alle Zeilen sind heute gegen den Arbeitsstand gemessen, soweit nichts anderes dabeisteht. ✅ bestanden, ⚠️ nicht prüfbar.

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
| AK-12 | ✅ | „Weiter" durch vier Bildschirme, am Ende die Suche (`a02`, `b05`) |
| AK-13 | ✅ | Bereits abonniert → drei Schritte. Ist die Adresse gesperrt, gilt das Konto als nicht abonniert und bekommt vier (Wortlaut: OF-10) (`a02`, `b05`) |
| AK-14 | ✅ | „Schritt N von 4" bzw. „von 3" in fünf Sprachen |
| AK-15 | ✅ | Durchklicken legt weder Einwilligung noch Kontakt an; Absenden ohne Datei ändert nichts |
| AK-16 | ✅ | „Zurück" führt ab Bildschirm 2 auf den vorigen |
| AK-17 | ✅ | „Einführung beenden" auf jedem Bildschirm → Suche |
| AK-18 | ✅ | 375 und 320 px, vier Bildschirme, fünf Sprachen: Kopfzeile und untere Leiste da, nichts verdeckt, kein Überlauf (40 Ansichten im Produktionsmodus, `b06`); ein Bild davon liegt bei (`telefon-320-newsletter-unten.png`) |
| AK-19 | ⚠️ | Verlangt eine Person, die Endlech.lu nicht kennt, mit Stoppuhr |

### Bildschirm 1 bis 3 — `a02`, `a03-begriffe`, `a04-upload`, `a04c-profilmeldung`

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
| AK-34 | ✅ | „Nicht abonniert" ↔ „Abonniert seit …", auch nach `contactDeleted` (`a06`, `b05`). Die seltene Lage aus BF-252 stimmt jetzt ebenfalls (`a28`) |
| AK-35 | ⚠️ | wie AK-33 |
| AK-36 | ⚠️ | Anwendungsseite belegt: Einwilligung weg, Sperrauftrag gestellt und von einem Lauf übertragen, auch nach 504. Brevos Versandstopp nicht prüfbar |
| AK-37 | ✅ | `unsubscribed` → Profil „Nicht abonniert"; fehlendes, leeres, falsches und um ein Zeichen gekürztes Geheimnis je 401 (`a06`, `a27`) |
| AK-38 | ✅ | Unbestätigt: Einwilligung ohne Kontakt, Hinweis im Profil; nach der Bestätigung Kontakt `pending` |
| AK-39 | ✅ | Name ändern ohne Einwilligung gelingt; Vorschlagen und Abstimmen in der Suite grün |
| AK-69 | ✅ | Abmeldung jünger als die Einwilligung → „Nicht abonniert", Sperre bleibt, ein Klick abonniert die neue Adresse; ebenso ohne eigene Kontaktzeile. Gegenprobe: jüngere Einwilligung bleibt „Abonniert" |

### Willkommens-Mail (Einstellung in Brevo)

Die Automation läuft seit dem 2026-10-23. Belege des Betreibers liegen in `qa/12/t06/` und
`features/12-onboarding-neue-nutzer/willkommens-mail/README.md`. Ich habe sie gelesen, aber **nicht selbst ausgeführt**:
Gegen den echten Dienst prüfe ich nicht, das schriebe an Produktion und in ein Postfach.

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
| AK-49 | ✅ | Kachel 10 / 21 = SQL, ohne Links und Adressen; als Nutzer 403 |
| AK-50 | ✅ | Browser: genau `einfuehrung_begonnen`, `_abgeschlossen`, `_beendet`; Upload und Häkchen zählen nichts |
| AK-51 | ✅ | Ereignisse ohne Daten außer `schritt` |
| AK-52 | ✅ | Profil ohne Zählskript, Schalter löst nichts aus |
| AK-53 | ✅ | Datenbank: nur `onboarding_due` und `onboarding_shown_at`, keine weitere Spalte (`ak53-spalten`) |
| AK-54 | ✅ | Eingabefelder aller Bildschirme, fünf Sprachen: nur Datei und Häkchen |
| AK-55 | ✅ | Produktionsmodus: 4310 Protokollzeilen, 0 Treffer für Adresse, Name, Dateiname, Schlüssel (`ak55-protokolle`) |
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
| AK-68 | ✅ | Kein Bedienelement unter 44 × 44 px bei 375 und 320 px, fünf Sprachen (`b06`; `b01` misst nur Deutsch, der vorige Bericht nannte dafür fälschlich fünf) |

## Edge Cases

| EC | Ergebnis | Nachweis |
|---|---|---|
| EC-01 | ✅ | Auf Gerät A gesehen → auf B nicht mehr (`a01`) |
| EC-02 | ✅ | Verbindung nach 40 000 von 979 652 Byte gekappt: Bild und Dateizahl unverändert, Bildschirm 200 (`ec02-abbruch`) |
| EC-03 | ✅ | Abos ohne erreichbares Brevo: Erfolgsmeldung, Zeile `pending`; 504 → Auftrag bleibt und wird nachgeholt (`a06`, `a17`) |
| EC-04 | ✅ | Fremdes Konto bleibt angemeldet; das bestätigte bekommt die Einführung (`a01`) |
| EC-05 | ✅ | Abgelaufener Link → `/de/verify`, Merker 0 |
| EC-06 | ✅ | Nur mit „angemeldet bleiben": Zielseite statt Einführung, Anzeige offen |
| EC-07 | ✅ | Passwort zurückgesetzt, erste Anmeldung → Einführung |
| EC-08 | ✅ | Zwei Tabs: Einwilligung unverändert, eine Kontaktzeile (`a06`) |
| EC-09 | ✅ | Neustart zählt „begonnen" einmal, auch bei 3 s verspätetem Skript; Kachel unverändert (`b01`, `b02`, `a08`) |
| EC-10 | ✅ | Konto in anderer Sitzung gelöscht → Anmeldeseite, nichts gespeichert (`a08`) |

### Feature 04, soweit berührt

| AK | Ergebnis | Nachweis |
|---|---|---|
| 04/AK-09 | ✅ | Statuswechsel an Partner-, Organisations- und App-Eintrag im Browser: Eintrag und Kontakt tragen den neuen Status (`b05`). Der Bestätigungsklick überschreibt keinen gleichzeitigen Status mehr (`a24`, BF-253) |
| 04/AK-11, 12, 14, 15 | ✅ | Suite und Zustandssuche; Löschung und Export mit bestätigtem und unbestätigtem Konto |
| 04/AK-13 | ✅ | Widerruf hält neben Statuswechsel und Import, mit und ohne Kontaktzeile (`a23`), auch nach einem Adresswechsel (`a28`). Ausnahme mit sehr kleinem Fenster: BF-255. Wortlaut: OF-10 |
| 04/AK-22, 25, 45 | ✅ | Suite: Fehlschläge und Wiederholung, Import wiederholbar, Webhook |

## Regression

| Feature | Warum berührt | Hauptweg |
|---|---|---|
| 04 | Auftragsbuch, Import, Webhook | ✅ `a17`, `a19`, `a21`, `a23`, Zustandssuche (offen: BF-255) |
| 08, B14, B15, B22 | Bestätigen, Widerrufen, Statuswechsel | ✅ alle fünf Formulare und alle drei Verwaltungslisten im Browser (`b03`, `b05`) |
| B01, B02, 01 | Bestätigungslink, Anmeldung, Passwort-Reset | ✅ `a01`, `b02` |
| B03 | Anmeldeseite | ✅ Passkey-Challenge 200 (`a11`); die Anmeldung selbst nicht geprüft |
| B04 | Adresswechsel, Bild, Kontolöschung, Export | ✅ `a05`, `a13`, `a15`, `a16`, `a20`, `a22` |
| B05, B06, B11, B23, 10, 11 | Seiten und Messung | ✅ `a11`, `b01` |

Im Browser keine JavaScript-Fehler, keine Antwort 500, keine fremden Anfragen.

## Sicherheitsprüfung

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Zugriffsregeln am Server | bestanden | Gast auf Warteliste, Statuswechsel, Newsletter, Löschen, Export, Einführung → Anmeldung ohne Inhalt; Nutzer auf Warteliste, Eintrag und Statuswechsel → 403 (`a27`) |
| Zugriff auf fremde Daten | bestanden | Untergeschobene Kennungen ändern nur das eigene Konto (`a08`); unbestätigtes Konto rührt fremden Kontakt und fremde Vormerkung nicht an (`a18`, `a22`) |
| CSRF | bestanden | Fremde Herkunft, falsches und fehlendes Token ohne Wirkung (`a08`, `a27`) |
| Webhook | bestanden | Vier falsche Geheimnisse 401; sechs kaputte Rümpfe 200 ohne Wirkung (`a27`) |
| Rate Limits | bestanden | Newsletter-Schalter ab dem 11. Wechsel, Adresswechsel ab dem 4., auch bei jeweils neuer Adresse (`a07`, `a05b`); `admin_write` griff in meinen Läufen selbst |
| Personendaten in Protokollen | bestanden | 4310 Zeilen im Produktionsmodus, kein Treffer (`ak55-protokolle`) |
| Personendaten nach außen | bestanden | Rumpf an Brevo unverändert (`Feature12PayloadMapperTest`), Messung ohne Personendaten (`b01`) |
| Geheimnisse | bestanden | Kein Schlüssel im Quelltext der Seiten (`a09`), keiner im Diff; `composer audit` ohne Meldung |
| Eingaben | bestanden | Listen statt Text, 10 000 Zeichen, SQL, Pfade und Skripte im Dateinamen, kaputte Tokens: kein 500 (`a12`, `a27`) |
| Löschen | bestanden | Konto, Bild, Vormerkung weg, Löschauftrag gestellt; unbestätigt nur das Konto (`a08b`, `a22`) |
| Wettläufe | **BF-255** offen | `a23`, `a24` |

## Fehler

### BUG-41 · Widerruf an der neuen Adresse geht neben einem Adresswechsel verloren — niedrig (BF-255, 04 / B04)

**Reproduktion:** Ein Konto hat abbestellt und wechselt auf eine Adresse, unter der ein eingewilligter Eintrag auf einer Warteliste steht.
Im selben Augenblick werden der Bestätigungslink des Wechsels und der Abmeldelink dieses Eintrags aufgerufen
(`a24`, Fall `wechsel-widerruf-neu-ohne-abo`; `QA12_REPRO=1 php bin/phpunit --filter Qa12Nachpruefung7Test`).
**Erwartet:** Der Kontakt wird gelöscht. **Tatsächlich:** In 21 von 60 absichtlich gleichzeitigen Runden steht er auf `pending`, obwohl der
Eintrag weg ist. Der nächste Lauf überträgt ihn wieder, einen Löschauftrag gibt es nicht mehr. **Umgekehrt** verliert ein abonniertes Konto
in derselben Lage gelegentlich seinen Kontakt (2 von 60).
**Vorbestehend, durch den Bau häufiger:** HEAD 11 von 60 und 3 von 60. Mit höherer Fallzahl (`a29`) gehen im Arbeitsstand 78 von 240
Löschaufträgen verloren, auf HEAD 49 von 240 (p etwa 0,003). Der umgekehrte Fall unterscheidet sich nicht belastbar (7 und 3 von 240).
**Warum niedrig:** Beide Links gehen an dasselbe Postfach; dieselbe Person müsste sie innerhalb von Millisekunden aufrufen.
Nacheinander stimmt das Ergebnis (Gegenprobe im selben Test).
**Ort:** `MarketingContactRegistry::changeEmail()` liest die Zeile der neuen Adresse ohne Sperre; `withdraw()` sperrt nur Quellen und
Zeile der alten. **Vorschlag:** `withdraw()` beim Adresswechsel beide Adressen übergeben und sie in fester Reihenfolge sperren.

### BUG-42 · `VerklemmungIstBelegtTest` schlägt zufällig fehl — niedrig (BF-256, 04, nur Prüflauf)

**Neu, aus diesem Bau.** Der Produktivcode ist nicht betroffen, die Suite wird aber ohne Grund rot.
**Reproduktion:** Volle Suite in acht Bahnen neben der Zustandssuche: 2 Fehlschläge; allein 1 von 36 Läufen („Die andere Anfrage wartet
nicht."). Wartet der Gegner 40 ms, bevor er sperrt, scheitern alle vier Fälle (`a30`).
**Ursache:** `gegnerWartet()` fragt `information_schema.innodb_trx` alle 25 ms ab. InnoDB frischt diese Ansicht nur auf, wenn die letzte
Abfrage mindestens 100 ms zurückliegt; kommt die erste zu früh, bleibt der alte Stand bis zum Abbruch stehen.
**Vorschlag:** Abstand auf 150 ms erhöhen (Gegenprobe damit grün).

## Hinweise (keine Befunde)

- **H-27** · OF-10 ist offen: Der Wortlaut von AK-13 und `04/AK-13` passt nicht ganz zum gebauten Verhalten. Der Teil über Name und
  Organisation ist im Auftragsbuch erledigt, beide fallen dort weg (`a28`); im gesperrten Kontakt bei Brevo bleiben sie stehen.
- **H-33** · Ist das Auftragsbuch länger belegt als die Sperrfrist von MySQL (50 s), antworten Bestätigen und Widerrufen mit 503 und
  `Retry-After: 5`; ein zweiter Klick gelingt. Die Fehlerseite ist Symfonys englische Vorgabe, wie überall im Projekt (`a25`).
- **H-34 (vorbestehend)** · Dieselbe Lage beim Löschen des Kontos: Das Profilbild ist dann schon weg und die Mail „Konto gelöscht" schon
  verschickt, das Konto steht aber noch. HEAD antwortet dort mit 500 statt 503 (`a26`; die Mail hat der `code-reviewer` gefunden, im Code bestätigt).
- **H-35** · Ist das Auftragsbuch bei der Kontobestätigung zweimal nacheinander so lange belegt, gelingt die Bestätigung ohne Kontakt; nur
  das Protokoll meldet es (`a25`). Im Betrieb kaum zu erreichen, vom Bau so gewollt.
- **H-36 (vorbestehend)** · `php bin/phpunit` bricht lokal an PHPs 128-MB-Grenze ab, auf HEAD ebenso. Mit `-d memory_limit=1G` läuft alles durch.
- **H-37 (vorbestehend)** · Abmeldelinks wirken schon beim bloßen Abruf, auch bei `HEAD` (`a27`). Ein Mail-Scanner kann jemanden so austragen.
- **H-38** · Kontakte, die der Fehler BF-254 schon an eine falsche Adresse gezogen hat, repariert der Bau nicht. Ob es auf der Produktion
  solche gibt, habe ich nicht geprüft.
- **Unverändert gültig** aus den vorigen Berichten: H-1 bis H-3, H-5 bis H-14, H-16, H-18 bis H-20, H-22, H-24, H-25, H-28 bis H-32.
  Die Zahl der Assertions der Zustandssuche schwankt weiter je Lauf (Bau 5188, heute 5344), Ursache ungeklärt.

## Codequalität

`code-reviewer` über den ganzen Diff: kein Fund über der Meldeschwelle, ein Hinweis (H-34). Container, Vorlagen und Übersetzungen ohne
Lint-Fehler. BF-255 habe ich beim Lesen gefunden und dem Reviewer als bekannt genannt.

## Nächster Schritt

`/sdd-klaeren 12` für BF-255, BF-256 und OF-10; danach `/sdd-build 12` oder `/sdd-deploy 12`. Keine Migration. Alles ist uncommittet.
