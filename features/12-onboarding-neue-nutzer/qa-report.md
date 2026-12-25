# 12 · Onboarding für neue Nutzer — Testbericht

Stand: 2026-12-25 · **Achte Nachprüfung** (neunter Durchlauf) nach dem neunten Auftrag: BF-255 und BF-256 · Geprüft gegen `spec.md`
(AK-01 bis AK-69, EC-01 bis EC-10), dazu die berührten Kriterien aus Feature 04 · unabhängig vom Bau, Abschlussbericht als Suchliste
gelesen · Vorstufe `building` · Branch `fix/12-restbefunde` (HEAD `cb47268`), der Bau liegt uncommittet im Arbeitsstand. Archiv unter
`qa/12/`, zuletzt `qa-report-achter-durchlauf-2026-12-25.md`.

**Was heute gemessen ist und was übernommen.** Seit der siebten Nachprüfung hat der Bau in `src/` drei Dateien geändert:
`MarketingContactRegistry`, `EmailVerificationController` und `ContactTransaction` (dort nur eine Diagnosezeile entfernt). Vorlagen,
Konfiguration, Übersetzungen, Skripte und Migrationen sind gleich. Neu gemessen habe ich deshalb nur, was über den Adresswechsel und den Widerruf
läuft, dazu die volle Suite und die Zustandssuche. **Alle übrigen Kriterien sind aus der siebten Nachprüfung vom selben Tag übernommen**
(`qa/12/nachpruefung7/`), auch alle Browserprüfungen.

**Prüfumgebung.** Arbeitsstand und HEAD nebeneinander im Produktionsmodus, je acht Arbeitsprozesse, eigene Datenbank (MySQL 8.0). Nichts
ging an die Produktion, an Brevo oder in ein Postfach. Nachweise: `qa/12/nachpruefung8/`.

## Fazit

**Production-ready: ja.** BF-255 und BF-256 sind behoben, neue Befunde gibt es nicht. **Bei Feature 12 ist damit kein Befund mehr offen.**

**56 von 69 Kriterien bestanden, keines durchgefallen, 13 nicht prüfbar; 10 von 10 Randfällen bestanden** (überwiegend übernommen, siehe oben).

Offen bleibt eine Frage an den Betreiber, kein Fehler: **OF-10**, der Wortlaut von AK-13 und `04/AK-13`.

**Nächster Aufruf:** `/sdd-deploy 12`. OF-10 lässt sich davor oder danach mit `/sdd-klaeren 12` beantworten.

| | Anzahl |
|---|---|
| Akzeptanzkriterien | 69, davon 56 bestanden, 0 durchgefallen, **13 nicht prüfbar** (wie bisher) |
| Edge Cases | 10 von 10 bestanden (übernommen) |
| Beauftragte Befunde | 2 von 2 behoben |
| Neue Befunde | 0 |
| Tests neu geschrieben | keine; der Bau bringt seine Prüfläufe mit, der wichtigste ist auf HEAD rot (`bf255-gegen-head`) |
| Volle Suite | **2950 Tests, 23 981 Assertions, 45 übersprungen, 0 Fehlschläge**, neben der Zustandssuche gelaufen (`volle-suite`) |
| Vollständige Zustandssuche | `INVARIANTE_VOLL=1`: **72 Tests, 5096 Assertions, grün** (`invariante-voll`) |

**Nicht prüfbar (13):** AK-19 verlangt eine Person mit Stoppuhr, AK-67 einen Screenreader. AK-33, AK-35 und AK-36 hängen zur Hälfte
an Brevo; ihre Anwendungsseite ist belegt. AK-40, 41 und 43 bis 48 liegen ganz in Brevo oder im Postfach.

## Nachprüfung der beauftragten Befunde

### BF-255 · Widerruf neben einem Adresswechsel — ✅ behoben

Echte gleichzeitige Anfragen, je zwei Läufe mit 240 Paaren (`a24-bf255`):

| Lage | Arbeitsstand | HEAD |
|---|---|---|
| Konto ohne Abo, Widerruf an der neuen Adresse: Löschauftrag verloren | **0 von 480** | 72 von 480 |
| Konto mit Abo, dieselbe Lage: Kontakt des Kontos verloren | **0 von 480** | 15 von 480 |
| Widerruf an der alten Adresse: falsches Ergebnis | 0 von 240 | nicht gemessen |

Um nicht nur den gemeldeten Fall zu prüfen, habe ich den Adresswechsel in 420 zufälligen Ausgangslagen gegen zehn andere Vorgänge
laufen lassen: Widerruf und Webhook an beiden Adressen, `contactDeleted`, Bestätigungsklick, Abbestellen, Abonnieren, Kontolöschung und
einen zweiten Wechsel auf die frei werdende Adresse. Maßstab: Das Ergebnis muss dem einer Reihenfolge nacheinander gleichen.

| Messung | Arbeitsstand | HEAD |
|---|---|---|
| Paare mit unmöglichem Ergebnis (`w01-paare`) | **0 von 3360** | 29 von 480 |
| Widerrufene Adresse weiter eintragbar | **0 von 3360** | 20 von 480 |
| Sechs Vorgänge zugleich, 0 Lecks und 0 Verluste verlangt (`w03-gedraenge`) | **0 / 0 in 480 Runden** | 7 / 8 in 240 Runden, fünfmal HTTP 500 |

**Erzeugt die neue Sperre selbst Probleme?** Danach habe ich gezielt gesucht:

- **Unnötige 503 oder Endlosversuche:** keine. In 3360 Paaren und 1680 einzelnen Vorgängen kein 503, das längste Paar dauerte 0,79 s. Bei
  sechs Vorgängen zugleich kam in 480 Runden ein 503 (Abonnieren), der zweite Klick gelang.
- **Einzelbetrieb** (`w02`, 17 Lagen): 5 bis 40 ms, auch mit 80 Einträgen, also kein zusätzlicher Anlauf. Darunter Großschreibung,
  Umlaut und Pluszeichen, sehr lange Adresse, doppelter Link, Konto ohne Kontaktzeile.
- **Verlorene Einwilligungen:** keine durch den Bau. Die acht Verluste in `w01-paare` treten auch nacheinander und auf HEAD auf (H-39).
- **Unbestätigte Konten:** Fremder Kontakt und fremder Eintrag bleiben unberührt, beim Verlassen wie beim Betreten der Adresse (BF-244, BF-155).
- **Neue Adresse inzwischen vergeben:** Belegt ein anderes Konto sie im selben Augenblick, kommt 503 und beim zweiten Klick „vergeben“. HEAD antwortet mit 500.

### BF-256 · Wackelnder Prüflauf — ✅ behoben

130 von 130 Läufen grün (650 Tests), auf zwei Datenbanken zugleich, unter CPU-Last und während ein fremder Prozess `innodb_trx` alle 10 ms
abfragte, also unter der Bedingung, an der die alte Fassung scheitert. Gegenprobe mit der alten Fassung: drei Läufe, 4, 4 und 2 Fehlschläge (`bf256`).

## Akzeptanzkriterien im Einzelnen

Übernommen aus der siebten Nachprüfung, soweit nicht **„Heute neu“** dabeisteht; die Belege `a…`, `b…`, `ak…` und `ec…` liegen in
`qa/12/nachpruefung7/`. ✅ bestanden, ⚠️ nicht prüfbar.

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
| AK-36 | ⚠️ | Anwendungsseite belegt: Einwilligung weg, Sperrauftrag gestellt und von einem Lauf übertragen, auch nach 504. Brevos Versandstopp nicht prüfbar. **Heute neu:** Abbestellen neben einem Adresswechsel (`w01-paare`) |
| AK-37 | ✅ | **Heute neu:** `unsubscribed` und `contactDeleted` neben einem Adresswechsel, auch in Großschreibung und für unbekannte Adressen (`w01-paare`, `w02`). Übernommen: `unsubscribed` → Profil „Nicht abonniert"; fehlendes, leeres, falsches und um ein Zeichen gekürztes Geheimnis je 401 (`a06`, `a27`) |
| AK-38 | ✅ | Unbestätigt: Einwilligung ohne Kontakt, Hinweis im Profil; nach der Bestätigung Kontakt `pending` |
| AK-39 | ✅ | Name ändern ohne Einwilligung gelingt; Vorschlagen und Abstimmen in der Suite grün |
| AK-69 | ✅ | **Heute neu:** Wechsel auf gesperrte Adressen in den Zufallslagen und in der Zustandssuche. Übernommen: Abmeldung jünger als die Einwilligung → „Nicht abonniert", Sperre bleibt, ein Klick abonniert die neue Adresse; ebenso ohne eigene Kontaktzeile. Gegenprobe: jüngere Einwilligung bleibt „Abonniert" |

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
| AK-61 | ✅ | **Heute neu:** Löschung neben einem Adresswechsel, Kontakt und Konto stimmen danach (`w01-paare`). Übernommen: Bestätigtes Konto: Konto, Bilddatei, Merker weg; Kontakt `removal_pending`. Unbestätigtes Konto: siehe OF-08. „Datei vorhanden JA" in `a08` ist der Zwischenspeicher von PHP, `a08b` prüft sauber |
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
| 04/AK-11, 12, 14, 15 | ✅ | **Heute neu:** Suite und Zustandssuche, Widerruf auf allen drei Wartelisten (`w02`). Übernommen: Löschung und Export mit bestätigtem und unbestätigtem Konto |
| 04/AK-13 | ✅ | Widerruf hält neben Statuswechsel und Import, mit und ohne Kontaktzeile (`a23`), auch nach einem Adresswechsel (`a28`). **Heute neu:** Auch neben einem Adresswechsel, an alter und neuer Adresse (BF-255 behoben). Wortlaut: OF-10 |
| 04/AK-22, 25, 45 | ✅ | **Heute neu**, Suite: Fehlschläge und Wiederholung, Import wiederholbar, Webhook |

## Regression

| Feature | Warum berührt | Hauptweg |
|---|---|---|
| 04 | Auftragsbuch, Widerruf, Webhook | ✅ heute: `w01`, `w02`, Zustandssuche |
| B04 | Adresswechsel, Kontolöschung | ✅ heute: `w01`, `w02`; Bild und Export übernommen |
| 08, B14, B15 | Bestätigen und Widerrufen | ✅ heute: Widerruf auf allen drei Listen (`w02`), Bestätigung am Partnereintrag (`w01`); Formulare übernommen |
| B01, B02, B03, B05, B06, B11, B22, B23, 01, 10, 11 | Code seither unverändert | ✅ heute nur über die Suite; Hauptwege übernommen |

Alle älteren Reproduktionen zu Feature 12 laufen scharf ohne Fehlschlag (`QA12_REPRO=1`: 43 Tests, 1 übersprungen, der bildet den alten
Browser aus BF-156 nach).

## Sicherheitsprüfung

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Wettläufe | bestanden | **heute:** `a24-bf255`, `w01-paare`, `w03-gedraenge`; kein HTTP 500 im Arbeitsstand |
| Fremde Daten | bestanden | **heute:** unbestätigtes Konto rührt fremden Kontakt und Eintrag nicht an (`w02`); untergeschobene Kennungen übernommen |
| Geheimnisse | bestanden | **heute:** keiner im Diff; `composer audit` ohne Meldung |
| Zugriffsregeln, CSRF, Webhook-Geheimnis, Rate Limits, Protokolle, Eingaben, Löschen | bestanden | übernommen aus `nachpruefung7/`; der Code dahinter ist unverändert |

## Fehler

Keine.

## Hinweise (keine Befunde)

- **H-39 (vorbestehend, neu notiert)** · Hat ein bestätigtes Konto eine Einwilligung, aber keine Zeile im Auftragsbuch, legt der Adresswechsel
  keine an: Das Profil zeigt „Abonniert“, einen Kontakt gibt es nicht. HEAD verhält sich gleich. Einen gewöhnlichen Weg in diese Lage habe
  ich nicht gefunden. Denkbar sind Altbestand vor dem Import, der Fall aus H-35 und Konten, deren Kontakt BF-255 auf der
  Produktion schon gelöscht hat. Ob es dort solche Konten gibt, habe ich nicht geprüft.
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
  Die Zahl der Assertions der Zustandssuche schwankt weiter je Lauf (zuletzt 5344, heute 5096), Ursache ungeklärt.

H-33 bis H-38 sind übernommen und heute nicht neu gemessen; ihre Belege liegen in `nachpruefung7/`.

## Codequalität

Vorlagen, Typprüfung und Abhängigkeiten ohne Meldung. **Der `code-reviewer` lief diesmal nicht**, weil der Auftrag weitere Subagenten
ausschloss; den Diff seit der siebten Nachprüfung habe ich selbst gelesen, ohne Fund.

## Nächster Schritt

`/sdd-deploy 12`. Keine Migration. Alles ist uncommittet. `/sdd-klaeren 12` für OF-10 geht davor oder danach.
