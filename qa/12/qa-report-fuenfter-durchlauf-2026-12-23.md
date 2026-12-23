# 12 · Onboarding für neue Nutzer — Testbericht

Stand: 2026-12-23 · **Vierte Nachprüfung** (fünfter Durchlauf) nach dem vierten Fehlerauftrag (BF-185, BF-169, BF-183,
BF-187, BF-230) und dem Bau von AK-69 (OF-07) · Geprüft gegen `spec.md` (AK-01 bis AK-69, EC-01 bis EC-10) · in eigener
Session, ohne Bauverlauf · Vorstufe `building`, die Abschlussberichte vom 2026-12-22 als Suchliste gelesen · Branch
`fix/12-onboarding-befunde` (HEAD `24c146e`), der Bau liegt uncommittet im Arbeitsstand. Archiv unter `qa/12/`:
`qa-report-erster-…`, `-zweiter-…`, `-dritter-…` und `-vierter-durchlauf-2026-10-23.md` (mit den Behebungsvermerken).

**Prüfumgebung.** Kopie des Arbeitsstands (Quellen per Prüfsumme gleich), eigener Container MySQL 8.0 mit frischen
Fixtures, PHP 8.5.14. Server aus der Kopie: `:8099` Entwicklung, `:8098` mit den Upload-Grenzen des Produktionsbildes
(8M/10M), `:8097` mit `TRUSTED_PROXIES` und Webhook-Geheimnis (Attrappe), `:8096` mit vier Arbeitsprozessen, `:8095` und
`:8093` Produktionsmodus (`:8093` vier Prozesse), `:8094` mit Zählskript-Attrappe unter der echten Adresse `/zaehler.js`.
Browser: Chrome über Playwright, ohne Oberfläche. Brevo ist ein Nachbau; Wettläufe mit zwei echten Prozessen (Lauf auf der
Konsole, zweite Anfrage über den Webserver). Zum Vergleich ein Worktree auf HEAD. Die Container `endlech-database-1` und
`endlech-mailer-1` waren schon vorher beendet und blieben unberührt. Nichts ging an die Produktion oder an Brevo.
Nachweise: `qa/12/nachpruefung4/`.

## Fazit

**Production-ready: nein — wegen eines vorbestehenden Befunds mit Grad *hoch* (BF-244), nicht wegen des Baus.**

Der Bau trägt: Alle fünf freigegebenen Befunde sind behoben, AK-69 ist erfüllt, EC-09 besteht erstmals, und **keiner der
neuen Befunde ist durch ihn entstanden** (alle sechs bestehen auch auf HEAD). **56 von 69 Kriterien bestanden, keines
durchgefallen, 13 nicht prüfbar; 10 von 10 Randfällen bestanden.** Volle Suite: 2615 Tests, 0 Fehlschläge.

**Blockierend: BF-244 (*hoch*, 04 / B04).** Wer sich mit einer fremden Adresse registriert und sie nie bestätigt, kann auf
die eigene Adresse wechseln und nimmt dabei den Marketing-Kontakt des echten Inhabers mit: Name, Organisation und
Herkunft stehen danach unter der Adresse des Fremden, der Kontakt des Inhabers ist weg. Der Code dafür ist seit
`v2026.10.23` unverändert, also **auch auf der Produktion**. Diesen Branch zurückzuhalten, schützt davor nicht; die Reparatur eilt
unabhängig von ihm. Die Regel der Kette lässt bei einem Befund *hoch* trotzdem keine Freigabe zu (wie bei BF-175).

Nicht blockierend: **BF-242** (*mittel*, Widerspruch während eines Laufs legt den Kontakt trotzdem an) und vier *niedrige*
(BF-243, BF-245, BF-246, BF-247).

**Nächster Aufruf:** `/sdd-build 12` mit BF-244 (blockierend); BF-242 sitzt im selben Code und sollte mit. Danach `/sdd-qa 12`.

| | Anzahl |
|---|---|
| Akzeptanzkriterien | 69, davon 56 bestanden, 0 durchgefallen, **13 nicht prüfbar** |
| Edge Cases | 10 von 10 bestanden |
| Freigegebene Befunde | 5 von 5 behoben (BF-169, BF-183, BF-185, BF-187, BF-230) |
| Neue Befunde | 6, alle vorbestehend: 1 *hoch*, 1 *mittel*, 4 *niedrig* |
| Tests neu geschrieben | 5 Reproduktionen (`Qa12Nachpruefung5Test`), übersprungen bis zur Behebung, scharf 5 von 5 rot |
| Volle Suite | **2615 Tests, 17 993 Assertions, 0 Fehlschläge, 50 übersprungen** |
| Vollständige Zustandssuche | `INVARIANTE_VOLL=1`: **15 Tests, 127 Assertions, grün** (9:32 Min.) |

## Nachprüfung der freigegebenen Befunde

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-185 · gescheiterter Lauf überschreibt Abbestellen | ✅ **behoben** | Zwei echte Prozesse: Brevo antwortet 504, währenddessen im Profil abbestellt → Zeile bleibt `blacklist_pending`, der nächste Lauf sperrt den Kontakt (`a17-…`). Test auf HEAD rot, jetzt grün |
| BF-169 · Wechsel auf Wartelisten-Adresse | ✅ **behoben** | Server: alte Zeile `removal_pending`, neue trägt das Konto (`a20-ak69`, Fall 4). Test auf HEAD rot, jetzt grün |
| BF-183 · „begonnen" fehlt aus dem Profil | ✅ **behoben** | Browser: genau ein Ereignis, auch bei 2 und 3 s verspätetem Skript; keins, wenn die Seite vorher verlassen, das Skript blockiert oder erst nach 7 s da ist (`b01`, `b02`) |
| BF-187 · widersprüchliche Kommentare | ✅ **behoben** | Beide Docblocks gegen den Code gelesen; die dritte Stelle ist mit ihrer Methode entfallen |
| BF-230 · blinder Prüflauf gegen BF-175 | ✅ **behoben** | Reparatur von BF-175 in einer Kopie zurückgebaut: dreimal hintereinander rot (`bf230-gegenprobe`); mit Reparatur dreimal hintereinander grün |
| AK-69 / OF-07 | ✅ **bestanden** | siehe AK-69 |
| H-15 · Webhook in derselben Sekunde | ✅ **erledigt** | viermal gesperrt, Auftrag `blacklist_pending` (`a21`) |

**Sind die mitgelieferten Tests echte Nachweise?** Gegen den Produktivcode von HEAD fallen von 28 Prüfläufen des Baus 19 durch
(`bau-tests-gegen-head`), dazu die beiden scharf geschalteten Reproduktionen zu BF-169 und BF-185.

**Frühere Befunde:** alle Reproduktionen der vier Durchläufe scharf zusammen mit den neuen Bau-Tests: 42 Tests, 162
Assertions, 0 Fehlschläge, 1 übersprungen (BF-156, bildet einen alten Browser nach; im echten Browser bestanden). Dazu am Server
bzw. im Browser erneut gemessen und weiter behoben: BF-155, BF-156, BF-158, BF-159, BF-163, BF-164, BF-170 bis BF-178,
BF-180, BF-182, BF-184.

## Akzeptanzkriterien im Einzelnen

Ausgaben unter `qa/12/nachpruefung4/<Name>.ausgabe.txt`. ✅ bestanden, ⚠️ nicht prüfbar.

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
| AK-15 | ✅ | Durchklicken ändert weder Konto noch Kontakte |
| AK-16 | ✅ | „Zurück" führt ab Bildschirm 2 auf den vorigen |
| AK-17 | ✅ | „Einführung beenden" auf jedem Bildschirm → Suche |
| AK-18 | ✅ | 375 und 320 px, vier Bildschirme, fünf Sprachen: Kopfzeile und untere Leiste da, nichts verdeckt, kein Überlauf |
| AK-19 | ⚠️ | Verlangt eine Person, die Endlech.lu nicht kennt, mit Stoppuhr |

### Bildschirm 1 bis 3 — `a02`, `a03-begriffe`, `a04-upload`, `a04b-curl`, `a04c-profilmeldung`

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-20 | ✅ | Begrüßung mit Name, Knöpfe zu Vorschlagen und App-Warteliste |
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
| AK-36 | ⚠️ | Anwendungsseite belegt: Einwilligung weg, Sperrauftrag gestellt und von einem Lauf übertragen, auch nach 504. Brevos Versandstopp nicht prüfbar. Umfeld: BF-242 |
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
| AK-46 | ⚠️ | Postfach nicht prüfbar. **Mit Lücke:** Abbestellen vor dem Lauf hält, Abbestellen *während* des Laufs nicht (BF-242) |
| AK-47 | ⚠️ | Inhalt liegt in Brevo |
| AK-48 | ⚠️ | Inhalt liegt in Brevo; die Attributliste der Anwendung ist unverändert (AK-56) |

### Verwaltung, Messung, Datenschutz — `a02`, `a08`, `a08b`, `a09-produktion`, `b01-browser`

| AK | Ergebnis | Nachweis |
|---|---|---|
| AK-49 | ✅ | Kachel 10 / 21 = SQL, ohne Links und Adressen; als Nutzer 403 |
| AK-50 | ✅ | Browser: genau `einfuehrung_begonnen`, `_abgeschlossen`, `_beendet`; Upload und Häkchen zählen nichts |
| AK-51 | ✅ | Ereignisse ohne Daten außer `schritt` |
| AK-52 | ✅ | Profil ohne Zählskript, Schalter löst nichts aus |
| AK-53 | ✅ | Datenbank: nur `onboarding_due` und `onboarding_shown_at`, keine weitere Spalte |
| AK-54 | ✅ | Eingabefelder aller Bildschirme, fünf Sprachen: nur Datei und Häkchen |
| AK-55 | ✅ | Produktionsmodus: 115 Protokollzeilen, 0 Treffer für Adresse, Name, Dateiname |
| AK-56 | ✅ | `Feature12PayloadMapperTest`: Attributliste genau die aus 04 |
| AK-57 | ✅ | Untergeschobene fremde Kennung ändert nur das eigene Konto |
| AK-58 | ✅ | Fremde Herkunft bzw. falsches Token abgewiesen, mit Meldung, Konto unverändert |
| AK-59 | ✅ | 11. und 12. Wechsel abgewiesen, trotz wechselnder Absenderadresse; der Einführungsschritt ebenso |
| AK-60 | ✅ | Drei Absendungen ohne Wechsel verbrauchen nichts |
| AK-61 | ✅ | Konto, Bilddatei, Merker weg; Kontakt `removal_pending`. „Datei vorhanden JA" in `a08` ist der Zwischenspeicher von PHP, `a08b` prüft sauber |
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
| EC-09 | ✅ | Neustart zählt „begonnen" einmal, Kachel unverändert (`b01`, `a08`) — vorher durchgefallen |
| EC-10 | ✅ | Konto in anderer Sitzung gelöscht → Anmeldeseite, nichts gespeichert (`a08`) |

## Regression

**Volle Suite** (`php bin/phpunit`, in der Kopie): 2615 Tests, 17 993 Assertions, 0 Fehlschläge, 50 übersprungen
(`volle-suite`). Ein erster Lauf hatte einen Fehlschlag, weil ein nicht eingechecktes Pressebild in der Kopie fehlte; danach
grün. Typprüfung, ESLint, `lint:twig`, `lint:yaml`, `lint:container` ohne Befund. `schema:update --dump-sql` meldet nur
vorbestehende Abweichungen; der Bau enthält keine Migration, kein Template und keine Übersetzung.

| Feature | Warum berührt | Hauptweg |
|---|---|---|
| 04 | Lauf, Auftragsbuch, Webhook, Adresswechsel | ✅ (neu, vorbestehend: BF-242 bis BF-246) |
| B04 | Adresswechsel ruft `changeEmail()` | ✅ Wechsel mit Bild, Deckel, 422 bei ungültigen Eingaben (`a05`, `a05b`, `a15`, `a16`) |
| 08, B14, B15 | gemeinsames Auftragsbuch, Messauslöser | ✅ App- und Partnerliste im Browser eingetragen (BF-247); Organisationen über die Suite |
| 11 | jeder Messauslöser wartet jetzt auf das Zählskript | ✅ Klick auf Bestellweg zählt einmal |
| B01, B02, B03 | Bestätigung, Anmeldung, Passkey-Weg | ✅ Browser: Registrierung → Link → Anmeldung in derselben Sitzung; Passkey-Challenge 200 |
| 01, B11, B19, 10 | Löschung/Export, Vorschlagen, Verwaltung, Sitemap | ✅ `a08`, `a11` |

## Sicherheitsprüfung

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Zugriff auf fremde Daten | ❌ **BF-244** | Unbestätigtes Konto übernimmt den Kontakt des Adressinhabers (`a18`). Untergeschobene Kennungen in den Formularen bleiben wirkungslos (AK-57) |
| Rate Limits | bestanden | `newsletter_toggle` am Konto (AK-59), `email_change` ab dem 4. Wechsel, auch auf neue Adressen (`a05b`) |
| Personendaten in Protokollen | bestanden | AK-55 |
| Rumpf an Brevo | bestanden | nur die vereinbarten Attribute (AK-56), Zählaufrufe ohne Personenbezug (AK-51) |
| Zugriffsregeln am Server | bestanden | Gast, Unbestätigte, Nutzer auf `/admin` (AK-10, AK-11, AK-49) |
| CSRF | bestanden | AK-58 |
| Eingaben | bestanden | Überlange, falsch geformte und schädliche Werte: nie HTTP 500 (`a12`) |
| Geheimnisse | bestanden | keine im Diff, keine im Seitenquelltext (AK-63) |
| Wettläufe | ❌ **BF-242**, **BF-243** | Gleichzeitige Abos und Uploads halten, auch im Produktionsmodus (`a10`, `a13`); der veraltete Stapel des Laufs nicht (`a19`) |

## Fehler

Reproduktionen in `tests/Functional/Controller/Qa12Nachpruefung5Test.php`, scharf mit `QA12_REPRO=1`: fünf von fünf rot, im
Arbeitsstand (`neue-befunde-scharf`) **und** auf HEAD (`neue-befunde-head`).

### BUG-35 · Unbestätigtes Konto nimmt beim Adresswechsel den Kontakt des echten Inhabers mit — hoch (BF-244, vorbestehend, 04 / B04)

**Betrifft:** Muster von BF-155 („Eine Wirkung auf die ganze Adresse braucht eine belegte Adresse").
**Reproduktion** (`a18-fremder-kontakt`, Test `testBf244…`):
1. Eine Person trägt sich mit Werbe-Einwilligung in die Partner-Warteliste ein; ihr Kontakt ist übertragen.
2. Jemand anderes registriert ein Konto mit deren Adresse, bestätigt sie nicht und meldet sich an.
3. Im Profil auf die eigene Adresse wechseln und den Link aus dem eigenen Postfach öffnen.

**Erwartet:** Der Kontakt der Person bleibt, wie er ist.
**Tatsächlich:** Die Zeile (Name, Organisation, Herkunft „partner") steht als `pending` unter der Adresse des Fremden, unter
der Adresse der Person gibt es keine mehr. Deren Einwilligung besteht in der Warteliste weiter. Der nächste Lauf schriebe den
Kontakt bei Brevo um.
**Ort:** `MarketingContactRegistry::changeEmail()` fragt nicht, ob die alte Adresse bestätigt war.
**Vorschlag:** War sie es nicht, die alte Zeile unberührt lassen; das Konto bekommt eine eigene.

### BUG-33 · Wer während eines Laufs abbestellt, wird trotzdem bei Brevo angelegt — mittel (BF-242, vorbestehend, 12 / 04)

**Betrifft:** AK-46, AK-36.
**Reproduktion** (zwei echte Prozesse, `a19-veralteter-stapel`, Test `testBf242…`): Zwei frische Abos im selben Lauf. Während
Zeile A übertragen wird, bestellt Konto B im Profil ab.
**Erwartet:** Für B wird kein Kontakt angelegt.
**Tatsächlich:** Der Lauf arbeitet mit dem Stand vom Anfang und legt B ungesperrt in der Newsletter-Liste an. Der nächste Lauf (höchstens 5
Minuten später) sperrt ihn. Dazwischen kann die Willkommens-Mail hinausgehen, trotz Widerspruch.
**Ort:** `MarketingSyncService::run()`. **Vorschlag:** jede Zeile unmittelbar vor ihrem Aufruf neu lesen.

### BUG-34 · Statuswechsel in der Verwaltung während der Übertragung geht verloren — niedrig (BF-243, vorbestehend, 04)

**Reproduktion** (`a19`, `testBf243…`): Während des Aufrufs setzt die Verwaltung einen Eintrag auf „converted".
**Erwartet:** Der nächste Lauf überträgt den neuen Status. **Tatsächlich:** Die Zeile gilt als `synced`, Brevo behält „confirmed".
**Ort:** `MarketingSyncService::festhalten()` vergleicht Status, Name, Sprache und Herkunft nicht. **Vorschlag:** `updated_at` in die Bedingung.

### BUG-36 · Adresswechsel auf spät gesperrte Adresse: Profil „abonniert", Brevo gesperrt — niedrig (BF-245, vorbestehend, 12 / 04)

**Reproduktion** (`testBf245…`, Zustand konstruiert, am Server nicht nachgestellt): Das Konto willigt nach der Abmeldung der
neuen Adresse ein, deren Sperre wird aber erst danach an Brevo übertragen; dann wechselt das Konto dorthin.
**Erwartet:** Die Sperre wird bei Brevo aufgehoben. **Tatsächlich:** Kein Auftrag dafür; das Profil sagt „abonniert", es kommt nichts an. Seltene Lage.
**Ort:** `changeEmail()` zusammen mit der Bedingung `syncedAt < consentAt` im Mapper. **Vorschlag:** `synced_at` beim Wechsel leeren (wie BF-178).

### BUG-37 · Bei Brevo gelöschter Kontakt: Profil „abonniert", Zeile gesperrt — niedrig (BF-246, vorbestehend, 04)

**Reproduktion** (`testBf246…`): Konto bestellt ab und willigt wieder ein; danach meldet Brevo `contactDeleted`.
**Erwartet:** Profil und Auftragsbuch sagen dasselbe. **Tatsächlich:** Die Zeile ist gesperrt, die Einwilligung am Konto bleibt.
**Ort:** Webhook-Zweig `contactDeleted`. **Vorschlag:** Einwilligung mit zurücknehmen oder die Zeile neu übertragen — eine Entscheidung des Betreibers (Umfeld BF-90).

### BUG-38 · Wartelisten-Eintragung zählt bei jeder Rückkehr erneut — niedrig (BF-247, vorbestehend, 08 / 11 / B14 / B15)

**Reproduktion** (Browser, `b01`, `b02`): In App- oder Partnerliste eintragen, andere Seite öffnen, „Zurück", wiederholen.
**Erwartet:** ein `warteliste_eingetragen`. **Tatsächlich:** eines je Rückkehr. Die Messzahl liegt zu hoch.
**Ort:** `templates/partials/_waitlist_success.html.twig` ohne `data-turbo-temporary`; `CLAUDE.md` behauptet, jeder Auslöser trage es. **Vorschlag:** eigener
unsichtbarer Auslöser mit dem Attribut; am Erfolgskasten selbst nähme es die Meldung weg.

*Behoben im Bau 2026-12-23, von der QA noch nicht bestätigt:* eigener unsichtbarer Auslöser in `_waitlist_success.html.twig`.
Tests `WartelistenHooksTest` (3 vorher rot), Browser `qa/12/fehlerauftrag6/`.

## Hinweise (keine Befunde)

- **Unverändert gültig** aus dem vorigen Bericht: H-1 (Linktext weicht von AK-09 ab), H-2, H-3, H-5 bis H-10, H-12 bis H-14, H-16, H-19. H-17 ist inzwischen BF-228.
- **H-11** · Das Restfenster von Millisekunden zwischen Lesen und Schreiben besteht weiter, vom Bau selbst benannt.
- **H-18 (erweitert)** · Bei schnellem Hin und Her kann der Einwilligungszeitpunkt bis zu 5 s vor der Uhr liegen (`a21`), so auch im Datenexport.
- **H-20** · Zwei Klicks, bevor das Zählskript da ist, ergeben ein Ereignis.
- **H-21** · Die Zustandssuche deckt Kontolöschung, `contactDeleted`, Statuswechsel und „nach Widerspruch neu angelegt" nicht ab — deshalb fand sie BF-242, BF-243 und BF-246 nicht.
- **H-22** · Der Kopf der Spec nennt noch den Status `tasked`, OF-07 endet mit „Noch nicht gebaut".
- **H-23** · Der Branch trägt drei Commits (Sponsoren, Recherche), die beim Merge mitgehen.

## Codequalität

Ein `code-reviewer`-Durchlauf über den Diff: sechs Funde, alle selbst nachgeprüft. Fünf bestätigt (BF-242 bis BF-246; BF-242 stufte er als
kritisch ein, hier *mittel* wie BF-166, weil der nächste Lauf sperrt), einer als H-21. BF-247 fand der Browserlauf.

## Nächster Schritt

`/sdd-build 12` — blockierend BUG-35 (BF-244), dazu sinnvoll BUG-33 (BF-242) im selben Code. Die vier *niedrigen* dürfen warten.
Danach `/sdd-qa 12` in neuer Session.
