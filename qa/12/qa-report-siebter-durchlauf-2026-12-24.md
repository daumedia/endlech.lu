# 12 · Onboarding für neue Nutzer — Testbericht

Stand: 2026-12-24 · **Sechste Nachprüfung** (siebter Durchlauf) nach dem siebten Auftrag: BF-243, BF-245, BF-246, BF-248, BF-249,
BF-250 · Geprüft gegen `spec.md` (AK-01 bis AK-69, EC-01 bis EC-10), dazu aus Feature 04 AK-09, 11 bis 15, 22, 25, 45 und der
Statuswechsel der drei Wartelisten · unabhängig vom Bau, Abschlussbericht als Suchliste gelesen · Vorstufe `building` · Branch
`fix/12-restbefunde` (HEAD `cb47268`), der Bau liegt uncommittet im Arbeitsstand. Archiv unter `qa/12/`, zuletzt
`qa-report-sechster-durchlauf-2026-12-23.md`.

**Prüfumgebung.** Zwei Server nebeneinander: Arbeitsstand und Stand von HEAD, beide gegen eine eigene Testdatenbank (MySQL 8.0). Wettläufe
mit echten gleichzeitigen Anfragen, Browser Chromium über Playwright. Brevo ist ein Nachbau; nichts ging an die Produktion, an Brevo
oder in ein Postfach. Nachweise: `qa/12/nachpruefung6/`.

## Fazit

**Production-ready: ja.** Kein Befund *kritisch* oder *hoch* ist offen. **Aber nicht befundfrei:** Drei vorbestehende Befunde sind neu,
einer *mittel* (BF-251), zwei *niedrig* (BF-252, BF-253). Das Ziel des Betreibers, keine offenen Befunde, ist damit noch nicht erreicht.

**56 von 69 Kriterien bestanden, keines durchgefallen, 13 nicht prüfbar; 10 von 10 Randfällen bestanden.** Alle sechs beauftragten Befunde
sind behoben. **Eine Regression durch den Bau habe ich nicht gefunden**: Alle drei neuen Befunde bestehen auch auf HEAD.

**Nächster Aufruf:** `/sdd-build 12` für BF-251, BF-252 und BF-253, danach Nachprüfung. Wer vorher ausliefern will, kann das: Der Bau
schließt sechs Lücken der heutigen Produktion; ob BF-251 dabei etwas häufiger auftritt, ist offen (siehe BUG-38).

| | Anzahl |
|---|---|
| Akzeptanzkriterien | 69, davon 56 bestanden, 0 durchgefallen, **13 nicht prüfbar** (wie bisher) |
| Edge Cases | 10 von 10 bestanden (übernommen) |
| Beauftragte Befunde | 6 von 6 bestätigt; der Rest der Lücke neben BF-250 ist BF-251 |
| Neue Befunde | 3, alle vorbestehend und reproduziert: 1 *mittel*, 2 *niedrig* |
| Tests neu geschrieben | 7 in `Qa12Nachpruefung6Test`: 4 grün, 3 Reproduktionen (ohne `QA12_REPRO=1` übersprungen) |
| Volle Suite | **2791 Tests, 19 591 Assertions, 48 übersprungen, 0 Fehlschläge** (`volle-suite`) |
| Vollständige Zustandssuche | `INVARIANTE_VOLL=1`: **51 Tests, 4310 Assertions, grün** (`invariante-voll`) |

**Nicht prüfbar (13):** AK-19 verlangt eine Person mit Stoppuhr, AK-67 einen Screenreader. AK-33, AK-35 und AK-36 hängen zur Hälfte
an Brevo; ihre Anwendungsseite ist belegt. AK-40, 41 und 43 bis 48 liegen ganz in Brevo oder im Postfach.

## Nachprüfung der beauftragten Befunde

„Auf HEAD rot" heißt: Die mitgelieferten Tests des Baus fallen gegen den alten Produktivcode durch (`bau-tests-gegen-head`).

| Befund | Ergebnis | Nachweis |
|---|---|---|
| BF-243 · Statuswechsel während der Übertragung | ✅ **behoben** | 14 Fälle auf HEAD rot, jetzt grün; ursprüngliche Reproduktion grün |
| BF-245 · Wechsel auf spät gesperrte Adresse | ✅ **behoben** | 6 Fälle auf HEAD rot, jetzt grün; ursprüngliche Reproduktion grün |
| BF-246 · Bei Brevo gelöschter Kontakt, Profil „abonniert" | ✅ **behoben** | 9 Fälle auf HEAD rot, jetzt grün. Browser: Profil „Nicht abonniert", Einführung mit vier Schritten, neu abonnieren hebt die Sperre auf (`b05`). Ein abgewiesenes Profilformular fragt nicht nach der eingegebenen Adresse, und ein unbestätigtes Konto erfährt nichts über eine fremde Sperre (eigene Tests) |
| BF-248 · Statuswechsel überschreibt Abmeldung | ✅ **behoben** | 14 Fälle auf HEAD rot, jetzt grün; dazu die Messung zu BF-250 |
| BF-249 · Widerruf auf der Warteliste wirkungslos | ✅ **behoben** | Die Bau-Tests fallen auf HEAD durch (8 Fehlschläge und 2 Fehler, dazu 1 Funktionstest), jetzt grün |
| BF-250 · Statuswechsel überschreibt Löschauftrag | ✅ **behoben**, wenn eine Kontaktzeile besteht | 21 Fälle auf HEAD rot, jetzt grün. Echte gleichzeitige Anfragen, zwei Läufe zu je 120: HEAD verliert mit Zeile 10 und 13 Aufträge und antwortet dreimal mit 500, der Arbeitsstand **0 und nie 500** (`a23`). Ohne Zeile bleibt die Lücke: BF-251 |

Beim Bestandsimport neben Widerrufen verliert HEAD 5 und 3 von je 90, der Arbeitsstand 0, 1 und 0 (`a23-import`); der eine ist BF-251.
Alle älteren Reproduktionen scharf: 64 Tests, rot sind genau BF-251, BF-252, BF-253; übersprungen ist BF-156 (`reproduktionen-scharf`).

## Akzeptanzkriterien im Einzelnen

**Neu gemessen** sind die so bezeichneten Zeilen. Alle übrigen sind **übernommen** aus der fünften Nachprüfung vom 2026-12-23, weil der
Bau ihren Code nicht berührt; ihre Ausgaben liegen unter `qa/12/nachpruefung5/`. Die Suite deckt sie im Endstand grün mit ab.
✅ bestanden, ⚠️ nicht prüfbar.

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
| AK-12 | ✅ | **Neu gemessen** (`b05`): „Weiter" durch vier Bildschirme, am Ende die Suche |
| AK-13 | ✅ | **Neu gemessen** (`b05`): bereits abonniert → drei Schritte. Ist die Adresse gesperrt, gilt das Konto seit BF-246 als nicht abonniert und bekommt vier (Wortlaut: OF-10) |
| AK-14 | ✅ | **Neu gemessen** (`b05`): „Schritt N von 4" bzw. „von 3"; übrige Sprachen übernommen |
| AK-15 | ✅ | **Neu gemessen** (`b05`): Durchklicken legt weder Einwilligung noch Kontakt an |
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
| AK-32 | ✅ | **Neu gemessen** (`b05`): ohne Häkchen weiter zur Suche, keine Einwilligung, kein Kontakt |
| AK-33 | ⚠️ | Anwendungsseite belegt (Einwilligung, Auftrag `pending`, Sprache `fr`, Rumpf am HTTP-Client); ob der Kontakt binnen 15 Minuten bei Brevo steht, nicht |
| AK-34 | ✅ | **Neu gemessen** (`b05`): „Nicht abonniert" ↔ „Abonniert seit …", auch nach `contactDeleted`. Eine seltene Lage bleibt falsch: BF-252 |
| AK-35 | ⚠️ | wie AK-33 |
| AK-36 | ⚠️ | Anwendungsseite belegt: Einwilligung weg, Sperrauftrag gestellt und von einem Lauf übertragen, auch nach 504. Brevos Versandstopp nicht prüfbar |
| AK-37 | ✅ | **Neu gemessen** (`b05`, `a24`): `unsubscribed` → Profil „Nicht abonniert"; falsches Geheimnis 401 |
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

### Feature 04, soweit berührt

| AK | Ergebnis | Nachweis |
|---|---|---|
| 04/AK-09 | ✅ | Statuswechsel an Partner-, Organisations- und App-Eintrag im Browser: Eintrag und Kontakt tragen den neuen Status, Herkunft stimmt (`b05`). Der Bestätigungsklick kann einen gleichzeitigen Status überschreiben: BF-253 |
| 04/AK-11, 12, 14, 15 | ✅ | Suite und Zustandssuche; Löschung und Export mit bestätigtem und unbestätigtem Konto |
| 04/AK-13 | ✅ | Widerruf mit Kontaktzeile hält auch neben Statuswechsel und Import (`a23`). Ohne Zeile kann er verloren gehen: BF-251 |
| 04/AK-22, 25, 45 | ✅ | Suite: Fehlschläge und Wiederholung, Import wiederholbar, Webhook |

## Regression

Die ersten Läufe der Suite und der Zustandssuche lagen vor meinem neuen Test und waren ebenfalls grün (2784 und 51 Tests). Die Zahl der
Assertions der Zustandssuche schwankt je Lauf (4070 und 4310, im Bau 4506); die Ursache habe ich nicht geklärt.

| Feature | Warum berührt | Hauptweg |
|---|---|---|
| 04 | Auftragsbuch, Lauf, Import, Webhook | ✅ `a23`, `b05`, Zustandssuche (offen: BF-251) |
| 08, B14, B15, B22 | Statuswechsel in der Verwaltung | ✅ alle drei Listen im Browser. Ist der Eintrag dauerhaft belegt, kommt nach etwa 0,8 s eine Fehlermeldung statt einer Fehlerseite, der Status bleibt (`b05`) |
| B04, 01 | Profilanzeige, Adresswechsel, Löschung, Export | ✅ `b05`, Suite |

Im Browser keine JavaScript-Fehler und keine Antwort 500.

## Sicherheitsprüfung

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| Zugriffsregeln am Server | bestanden | Gast auf Warteliste, Statuswechsel, Newsletter-Schalter, Einführung → Anmeldung; Nutzer auf Statuswechsel → 403 (`a24`) |
| CSRF | bestanden | Newsletter-Absendung ohne Token ändert nichts (`a24`) |
| Zugriff auf fremde Daten | bestanden | Unbestätigtes Konto sieht eine fremde Sperre nicht (`Qa12Nachpruefung6Test`) |
| Webhook | bestanden | falsches Geheimnis 401 (`a24`) |
| Personendaten in Protokollen | bestanden | keine Testadresse in den Warnungen und Fehlern des Kanals `app` (`a24`) |
| Wettläufe | **BF-251, BF-253** offen | `a23`, Reproduktionen |
| Rate Limits, Rumpf an Brevo, Eingaben, Geheimnisse | übernommen | fünfte Nachprüfung; vom Bau nicht geändert |

## Fehler

Alle drei vorbestehend, Reproduktionen in `tests/Functional/Controller/Qa12Nachpruefung6Test.php`:
`QA12_REPRO=1 php bin/phpunit --filter Qa12Nachpruefung6Test`.

### BUG-38 · Widerruf geht verloren, wenn es noch keine Kontaktzeile gibt — mittel (BF-251, 04 / 12)

**Reproduktion:** Ein Wartelisteneintrag mit gültiger Einwilligung hat keine Zeile im Auftragsbuch. Die Person klickt auf den Abmeldelink,
während die Verwaltung den Status desselben Eintrags speichert (`a23`, `testWiderrufOhneZeileNebenStatuswechselHinterlaesstKeinenKontakt`).
**Erwartet:** Kein Kontakt oder ein Löschauftrag. **Tatsächlich:** Der Widerruf findet keine Zeile und stellt keinen Auftrag; die
Verwaltung legt sie danach als `pending` an. Der nächste Lauf trägt die Person in den Newsletter ein, obwohl sie widerrufen hat. Gemessen 11
und 6 Verluste von je rund 30 absichtlich gleichzeitigen Runden; ebenso einmal beim Bestandsimport.
**Vorbestehend, aber Häufigkeit ungeklärt:** HEAD verlor in denselben Läufen 5 und 5. Ob der Bau diesen einen Fall häufiger macht (seine Sperren
verschieben die Zeiten) oder das Streuung ist, geben je zwei Läufe nicht her.
**Wann fehlt die Zeile?** Nach einem gewöhnlichen Adresswechsel, wenn Konto und Warteliste dieselbe Adresse hatten (`changeEmail()` zieht die
Zeile um), oder bei nie importiertem Bestand. Das Fenster ist die Dauer einer Anfrage.
**Ort:** `WaitlistConfirmationService::revoke()`, `MarketingContactRegistry::scheduleRemoval()`. **Vorschlag:** Den Eintrag beim Widerruf
zuerst sperren und das Auftragsbuch danach nachschlagen, alles in einer Transaktion. Die Sperrreihenfolge muss zu `FreshContactWriter`
passen, sonst verklemmen sich beide. Das Abbestellen im Profil (`revokeForAccount()`) hat vermutlich dieselbe Lücke; nur gelesen.

### BUG-39 · Profil zeigt „Abonniert", es gibt aber weder Kontakt noch Auftrag — niedrig (BF-252, 12/AK-34)

**Reproduktion** (`testBestaetigungNebenOffenemLoeschauftragHinterlaesstKeinLeeresAbo`, Zustand konstruiert): Ein unbestätigtes Konto hat das
Häkchen gesetzt. Seine Adresse ist gesperrt (`contactDeleted`) und trägt nach einem Widerruf auf der Warteliste einen offenen Löschauftrag. Das
Konto wird vor dem nächsten Lauf bestätigt.
**Erwartet:** Ein Kontakt, oder das Profil zeigt „Nicht abonniert". **Tatsächlich:** `record()` lehnt wegen der Sperre ab, der Lauf löscht
die Zeile samt Sperre, und das Profil zeigt dauerhaft „Abonniert seit …". **Ort:** Bestätigung → `recordUser()` / `record()`.

### BUG-40 · Bestätigungsklick überschreibt einen gleichzeitigen Status der Verwaltung — niedrig (BF-253, 04/AK-09, 08, B14, B15)

**Reproduktion** (`testBestaetigungsklickUeberschreibtKeinenGleichzeitigenStatus`): Die Verwaltung setzt einen Eintrag auf „kontaktiert",
während die Person ihre Adresse bestätigt. **Erwartet:** „kontaktiert" bleibt. **Tatsächlich:** Eintrag und Kontakt stehen auf „bestätigt".
**Ort:** `WaitlistConfirmationService::confirm()`. **Vorschlag:** Den Status nur ändern, wenn er in der Datenbank noch `pending` ist.

## Hinweise (keine Befunde)

- **H-27** · OF-10 ist offen: Der Wortlaut von AK-13 und `04/AK-13` passt nicht mehr ganz zum gebauten Verhalten. Bei der Entscheidung
  mitbedenken: Der Sperraufruf überträgt nur `emailBlacklisted`; Name und Organisation des Widerrufenen bleiben im gesperrten Kontakt bei Brevo.
- **H-28** · Nach `contactDeleted` nennt der Datenexport weiter `marketingConsent: true` als Nachweis, das Profil zeigt „Nicht abonniert".
- **H-29** · Beim ersten Lauf nach dem Ausrollen werden gesperrte Zeilen mit `pending` oder `failed` abgeholt und an Brevo gesperrt. Das ist gewollt.
- **H-30 (nur gelesen)** · Auf eine belegte Zeile im Auftragsbuch wartet der Statuswechsel bis zur Sperrfrist von MySQL; nur beim Eintrag selbst
  bricht er nach kurzer Zeit ab.
- **H-31 (nur gelesen, vorbestehend)** · `jose@…` und `josé@…` gelten im Auftragsbuch als dieselbe Adresse (Sortierregel der Datenbank).
- **H-32** · Ob Brevo einem dort gelöschten und neu abonnierten Kontakt die Willkommens-Mail ein zweites Mal schickt, ist ungeprüft.
- **H-21 und H-26 erledigt**, mit einer Grenze: Den Statuswechsel neben einem Widerruf prüft die Zustandssuche nur als feste Folgen, und den Fall
  ohne Kontaktzeile (BF-251) gar nicht.
- **Unverändert gültig** aus den vorigen Berichten: H-1 bis H-3, H-5 bis H-14, H-16, H-18 bis H-20, H-22, H-24, H-25 (H-4, H-15 und H-17 wurden dort nicht mehr geführt).

## Codequalität

Den Diff habe ich selbst gelesen, ohne `code-reviewer`: Der Auftrag schloss weitere Subagenten aus. Kein Fund über die drei Befunde hinaus.

## Nächster Schritt

`/sdd-build 12` für BF-251 (*mittel*), BF-252 und BF-253 (*niedrig*), danach Nachprüfung. Keine Migration. Alles ist uncommittet.
