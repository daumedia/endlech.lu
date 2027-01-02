# Changelog

Alle Änderungen an **Endlech.lu** werden in dieser Datei dokumentiert.

![Version](https://img.shields.io/badge/version-2026.11.14-blue)
![Status](https://img.shields.io/badge/status-beta-green)

## [Unreleased]

- **Roadmap und Ideen, Restbefunde (Feature 16):** Auf der Seite einer Idee ist ihr Titel jetzt die Hauptüberschrift
  (BF-207). Eine Dublette führt nur noch auf ein veröffentlichtes Original, und zusammengeführt wird nur noch auf
  veröffentlichte Ideen (BF-209). Eine riesige Seitenzahl ergibt auf dem Ideen-Board, in der REST-API und in der
  Restaurantverwaltung keinen Serverfehler mehr (BF-221). Luxemburgische Einzahlform auf der Roadmap berichtigt.
  Wer einer Idee zustimmt, die gerade zusammengeführt wurde, landet beim Original und kann dort zustimmen; die Stimme
  verschwindet nicht mehr an der Dublette (BF-257). Zusammenführen ohne gewähltes Ziel ergibt eine Meldung statt einer
  Fehlerseite (BF-258). Die Freigabe-Mail nennt kein wartendes Original (BF-259), und mehrfach zusammengeführte Ideen
  leiten direkt auf das letzte Original (BF-260). Wird eine noch wartende Idee zusammengeführt, bekommt ihr Verfasser eine
  Mail mit Titel und Link des Originals (BF-263). Zustimmen und Zusammenführen laufen nacheinander, auch bei gleichzeitigen
  Anfragen geht keine Stimme mehr an die Dublette (BF-262). Ein Prüflauf von Feature 17 hing an der Listennummer (BF-261).
  Keine Migration.
- **Newsletter: Abmeldungen gehen nicht mehr verloren (Feature 12, BF-243 bis BF-256):** Traf eine Abmeldung, ein
  Widerruf oder ein Statuswechsel mit einem anderen Vorgang an derselben Adresse zusammen, konnte er überschrieben
  werden. Jetzt laufen alle Wege ins Auftragsbuch unter Sperre; ist es belegt, kommt eine 503 mit `Retry-After`, und
  geändert ist nichts. Das Profil zeigt bei gesperrter Adresse „nicht abonniert“. Nach einem Adresswechsel bekommt kein
  Konto mehr Werbung, das nicht eingewilligt hat. Der Bestandsimport speichert je Eintrag. Keine Migration.
- **Datenschutzerklärung:** Der Abschnitt zu Newsletter und Kampagnen sagt jetzt, dass ein Kontakt nach einem Widerruf bei
  Brevo gesperrt oder gelöscht wird, nicht mehr nur „entfernt“, und nennt das Profil als Weg zum Abbestellen. In allen
  fünf Sprachen (Feature 12, OF-11).
- **Link-Vorschau mit Bild und Beschreibung:** Geteilte Links zu Endlech.lu zeigten auf LinkedIn, WhatsApp und Co. nur
  den Titel. Jede Seite nennt jetzt `og:`-Angaben mit einem gemeinsamen Vorschaubild (`public/images/og/endlech.png`,
  ohne Text, weil für alle Sprachen dasselbe). Die Startseite hat erstmals eine Kurzbeschreibung — der vorhandene
  Untertitel in allen fünf Sprachen. Der Twig-Block `meta_description` trägt nur noch den Text; das Element schreibt
  `base.html.twig`.
- **Sicherheitsupdate E-Mail-Prüfung und CBOR, Symfony 8.1.16 (Wartung 02.01.2027):** `composer audit` meldete drei
  Lücken, jetzt keine mehr: zwei in `egulias/email-validator` (SMTP-Befehle über eine E-Mail-Adresse, CPU-Last), eine in
  `spomky-labs/cbor-php`. Mitgezogen: Doctrine ORM 3.8 und das Sentry-Bundle 5.18. **WebAuthn bleibt mit `~5.3.20` auf
  5.3:** 5.4 bringt im Mapping von `CredentialRecord` die Spalte `rp_id` mit, und ohne Migration scheitern Profil,
  Passkeys und Kontolöschung. Ebenso bleiben `swagger-php` auf 6 und `doctrine/collections` auf 2. Das `Dockerfile`
  pinnt `ARG FRANKENPHP_VERSION=1.14.3` statt `1`. Ein Test schreibt `%2E%2E` statt `..`, weil der Testclient Pfade jetzt
  selbst auflöst. Dazu `npm audit fix` ohne `--force`, nur im Lockfile (minimatch). Keine Migration, keine Änderung an
  eigenem Code. Erst die App, dann den Worker ausrollen.
- **Sicherheitsupdate Symfony 8.1.15, Twig 3.32.1, PHP 8.4.29 (Wartung 23.12.2026):** `composer audit` meldete 93
  Lücken, jetzt keine mehr. Darunter eine kritische in der PSR-7-Bridge (CVE-2026-149647, Umgehung signierter
  Adressen). Mitgezogen: WebAuthn 5.3.19, `lcobucci/jwt` 5.7.0, `cbor-php` 3.5.0, `pki-framework` 1.6.5 und UX Turbo
  2.36.5. `config/reference.php` hat Symfony neu erzeugt. Das `Dockerfile` pinnt `ARG PHP_VERSION=8.4.29` statt 8.4.28
  (17.12.2026, u. a. CVE-2026-150690, CVE-2024-8928, CVE-2026-150185). Keine Migration, keine Änderung an eigenem Code.
  Erst die App, dann den Worker ausrollen.
- **Sicherheitsupdate PHP 8.4.28 (Wartung 06.12.2026):** Das `Dockerfile` pinnt `ARG PHP_VERSION=8.4.28` statt 8.4.27.
  8.4.28 (19.11.2026) schließt u. a. die RCEs über Sessions (CVE-2026-126714, CVE-2026-115560) und den Zeitzonen-Cache
  (CVE-2026-129496). Erst die App, dann den Worker ausrollen; beide laufen aus demselben Image. `composer audit` und
  `importmap:audit` waren schon sauber. Dazu `npm audit fix` ohne `--force`, nur im Lockfile: cross-spawn 7.1.2
  (kritisch, nur unter Windows) und minimatch 11.0.10 (niedrig); npm ist hier nur Prüfwerkzeug, ins Image geht nichts
  davon.
- **Keine Öffnungszeiten mehr:** Endlech.lu führt keine Öffnungszeiten mehr — sie veralteten schneller, als jemand
  sie nachtrug. Weg sind der Kasten auf der Detailseite, „Geöffnet“/„Geschlossen“ auf Karten, Startseite und
  Detailseite, der Filter „Nur geöffnete Lokale“, die Statusspalte und das Eingabefeld im Admin; eine Migration löscht
  die Tabelle (`Version20261205140000`). Die Vergleichsseite zu Google Maps nennt Öffnungszeiten bei uns „nicht
  erfasst“. In `/api/v1` bleiben `isOpenNow` (`false`), `openingHours` (`[]`) und `nextOpeningTime` (`null`), weil die
  iOS-App sie als Pflichtfelder liest; `?open=1` filtert nichts mehr aus. Auf `/roadmap` nennt die angedachte KI-Suche
  kein „mittags offen“ mehr als Beispiel, sondern „mit Rollstuhl, vegetarisch, in Esch“ — nur Angaben, die erfasst
  werden, in allen fünf Sprachen.
- **Goosty entfernt:** Die Domain `goosty.lu` leitet seit Anfang Dezember auf eine Glücksspielseite weiter; der
  Lieferdienst besteht nicht mehr. Goosty steht nicht mehr zur Auswahl, das Logo ist entfernt, und eine Migration löscht
  die vorhandenen Bestelllinks (live einer, bei Snooze Belval).
- **Datenschutzerklärung:** Der Abschnitt „Speicherdauer“ nennt die täglichen Datenbank-Sicherungen und sagt, dass
  gelöschte Daten dort in der Regel höchstens sieben Tage bleiben, in allen fünf Sprachen. Kontodaten verschwinden nach
  der Löschung „unmittelbar aus der Anwendung“, nicht mehr nur „unmittelbar“ (BE-03).
- **Suchmaschinen:** Die Detailseiten eines Restaurants tragen den Titel „Name: Barrierefreiheit – Endlech.lu“ und eine
  Kurzbeschreibung aus den erfassten Merkmalen und der Adresse, in allen fünf Sprachen (Growth-Hypothese H-2026-W46-01).
  ⚠ Seit 2026-11-15 live — ausgerollt zusammen mit `v2026.11.14`, ohne eigenes Release.
- **Kein „Geschlossen“ ohne Öffnungszeiten:** Ein Lokal ohne erfasste Öffnungszeiten trug auf der Detailseite, auf
  jeder Karte und auf der Startseite rund um die Uhr ein rotes „Geschlossen“. Jetzt steht dort kein Status; der Kasten
  „Öffnungszeiten“ sagt wie bisher „Keine Öffnungszeiten angegeben“. `isOpenNow` in `/api/v1` bleibt `false` (Boolean-Vertrag).
- **Restaurantliste am Telefon:** Das Filterpanel ist unterhalb von 1024 px zugeklappt, die Ergebnisse stehen im ersten
  Bildschirm. Vorher lag das rund 1000 px hohe Panel davor, und nach „Filter anwenden“ war keine Änderung zu sehen. Der
  Schalter zeigt die Zahl gesetzter Filter, „Alle Filter zurücksetzen“ steht zusätzlich über den Ergebnissen. Ohne
  JavaScript bedienbar, ab 1024 px unverändert (Growth-Hypothese H-2026-W49-01).
- **Ortsfilter kennt andere Schreibweisen:** „Luxemburg“, „Lëtzebuerg“, „Esch sur Alzette“ oder „Bettemburg“ fanden
  nichts, weil im Bestand die französische Schreibweise steht. Der Filter sucht jetzt zusätzlich danach, auf der Website
  und in `/api/v1/restaurants`; Treffer fallen keine weg. Ortsteile wie „Kirchberg“ bleiben beim wörtlichen Vergleich
  (Growth-Wiedervorlage W-2026-W49-02).
- **Presse-Seite nennt Berichte über Endlech.lu:** Neuer Abschnitt „In den Medien“ auf `/presse`, in allen fünf
  Sprachen. Erster Eintrag ist der Beitrag der Luxembourg Times vom 3. Dezember 2026. Titel im Wortlaut mit Angabe der
  Sprache (`lang`), kein Bild vom Server des Mediums (Feature 05, AK-45).
- **Sicherheitsupdate Symfony 8.1, Twig 3.31 und WebAuthn 5.3.17:** Symfony 8.0 bekommt seit Juli 2026 keine
  Korrekturen mehr; Dependabot meldete eine kritische und 13 hohe Lücken, `composer audit` 133 Advisories in 30
  Paketen. Mit dem neuesten 8.0 (8.0.15) blieben 88 offen, mit 8.1.12 keine. Mitgezogen: Twig 3.22 → 3.31.1,
  `web-auth/*` 5.3.5 → 5.3.17 (Passkeys), `spomky-labs/cbor-php` und `pki-framework`, PHPUnit 12.5.45, dazu die
  abhängigen Doctrine-, Monolog- und `brick/math`-Pakete (0.18 → 1.0, nur über die WebAuthn-Bibliotheken).
  Aufgelöst gegen PHP 8.4.27, die Version im Image.
  - **`composer.json`:** alle `8.0.*` auf `8.1.*`, `extra.symfony.require` ebenso; `bump-after-update` hat die
    Untergrenzen angehoben.
  - **Neun Tests an 8.1 angepasst, keiner abgeschwächt.** Die Debug-Fehlerseite zitiert seit 8.1 den Quelltext
    jedes Stack-Frames, auch des Tests — samt der Zeichenkette, auf die ein „verrät die 404-Seite nichts?“-Test
    prüft. Neu `AbstractWebTestCase::antwortOhneQuelltextAuszug()` entfernt nur diese Auszüge (`div.trace-code`);
    zehn Prüfungen in neun Tests nutzen sie. `SavedPagesTest` vergleicht „fremde gegen unbekannte Liste“ jetzt ohne
    Debug, also an der Seite, die Besucher bekommen: Die Debug-Seite trägt seit 8.1 Log-Zeilen mit Uhrzeit und
    zufällige Dump-Kennungen und ist nie zweimal gleich.
  - ⚠ **Keine Migration.** ⚠ **Anwendung UND Worker ausrollen**, beide laufen aus demselben Image. Danach einmal mit
    Passkey anmelden.
- **JavaScript im Browser nachgezogen:** `@web-auth/webauthn-stimulus` 5.3.5 → 5.3.17, passend zum Server-Teil
  `web-auth/webauthn-symfony-bundle` 5.3.17; `tom-select` 2.5.2 → 2.7.0 mit `@orchidjs/unicode-variants` 1.2.2. In
  `importmap.php` und — als Typquelle für `tsc` — in `package.json` dieselben Versionen, dazu ESLint 10.15 und
  typescript-eslint 8.74. Übernimmt Dependabot-PR #160, der nur die Typen gehoben hätte. `@simplewebauthn/browser`
  bleibt auf 13.3.0: webauthn-stimulus 5.3.17 verlangt `^13.2.0`.
  - `importmap:update` schreibt `importmap.php` neu und hätte die Hinweise im Kopf gelöscht (u. a. warum
    `es-module-shims` lokal liegt) und `tom-select.default.min.css` ergänzt, das hier niemand lädt. Die Versionen sind
    deshalb von Hand gehoben.

## [2026.11.14] – Favoriten und Listen

### Favoriten und Listen (Feature 17)

- **Herz auf jeder Restaurantkarte und auf der Detailseite:** Angemeldet merkt es ein Lokal oder nimmt es wieder
  heraus. Ein Gast landet über das Herz auf der Anmeldung; danach ist das Lokal gemerkt und die Seite steht wieder
  am Herz.
- **Eigene Listen** (privat, höchstens 25, Namen bis 60 Zeichen, keine zwei gleichen). Lokale kommen über die
  Detailseite in eine oder mehrere Listen; eine Liste wird nur nach Rückfrage gelöscht.
- **Eine private Notiz je Lokal** (bis 500 Zeichen) auf der Detailseite.
- **Seite „Gespeichert“** (`/gespeichert`) mit Favoriten und Listen, dazu der Filter „Nur meine Favoriten“ in der
  Suche. In der unteren Leiste ersetzt „Gespeichert“ für Angemeldete den Punkt „Über uns“.
- **Datenschutz:** Alles bleibt privat, auch die Verwaltung sieht nichts. Der Datenexport enthält Favoriten, Listen
  und Notizen, die Kontolöschung nimmt alles mit. Private Seiten werden weder vom Browser noch von Turbo
  zwischengespeichert. Sentry bekommt keinen Anfragerumpf mehr. Deckel: 120 Änderungen je Stunde am Konto.
- **Migration** `Version20261113221129` legt vier Tabellen an (`favorite`, `saved_list`, `saved_list_entry`,
  `restaurant_note`) — vor dem Code einspielen.

### Behoben

- **Fokusrahmen auf den Farbbändern sichtbar:** Die globale Fokusregel steht in `@layer base`; gesetzte Fokusfarben
  (Weiß auf den Verlaufsbändern) wirken wieder (BF-206).
- **Glas-Etikett** auf Startseite, `/open`, `/presse`, Vergleichen, Partner-, Organisations-, Sponsoren- und
  App-Seite auf dunklem Glas, Kontrast mindestens 4,5 : 1 (BF-203).
- **Kontraste:** aktiver Punkt der unteren Leiste (BF-215), kleine Schrift auf der Detailseite (BF-216).
- **Suche:** Eine riesige Seitenzahl antwortet mit 404 statt mit einem Serverfehler (BF-214).
- **Profil:** Ein Name aus Leerzeichen und eine ungültige oder zu lange neue Adresse zeigen eine Meldung statt eines
  Serverfehlers (BF-182, BF-184). Profilbild entfernen und Konto löschen räumen das Bild auch neben einem
  gleichzeitigen Upload ab (BF-186).
- **Profil:** Nach einer Fehlermeldung wird die Korrektur gespeichert, statt mit „Methode nicht erlaubt“ (405) zu
  enden — im Profil- und im Passwortformular (BF-226).
- **Herz:** Der Fokusrahmen ist auf dem Farbverlauf und über jedem Titelfoto sichtbar (BF-218); lange Listennamen
  ohne Leerzeichen brechen um (BF-219); „ΟΔΟΣ“ und „οδος“ gelten als derselbe Listenname (BF-220).

## [2026.11.07] – Roadmap und Ideen in einem Bereich

### Roadmap und Ideen in einem Bereich (Feature 16)

- **Ein Bereich „Roadmap & Ideen"** mit gemeinsamem Kopf und drei Reitern: Roadmap (`/roadmap`), Ideen
  (`/roadmap/ideen`, bisher `/community/ideen`) und Changelog (`/changelog`). Der Knopf „Idee einreichen" steht auf
  jedem Reiter; der aktive Reiter ist fett und unterstrichen und als aktuelle Seite ausgezeichnet.
- **Alte Adressen leiten dauerhaft (301) weiter**, auch die Links in bereits verschickten Mails
  (`BoardLegacyRedirectController`). Kein Abfrageparameter wird übernommen, keine Datenbankabfrage.
- **Fußzeile:** Ein Eintrag „Roadmap & Ideen" unter „Mitmachen" ersetzt „Feedback & Ideen", „Roadmap" und
  „Changelog". Der Block „Weiterlesen" auf der Roadmap entfällt; der Hinweis auf weitere geplante Ideen führt auf
  den Reiter Ideen, gefiltert auf „Geplant".
- **Texte:** Wo ein Text auf den Ort verweist, heißt er „Ideen" statt „Ideen-Board" (fünf Sprachen).
- **Barrierefreiheit:** Die Überschriftenkette des Reiters Ideen springt nicht mehr von `h1` auf `h3` — die Zahl
  der offenen Ideen ist jetzt die `h2` der Liste. Reiter sind mindestens 44 × 44 px groß.

### Herstellerhinweis im Footer

- **„Ein Produkt von Daumedia"** unter dem Leitsatz in der Markenspalte, auf jeder Seite und in allen fünf Sprachen
  (`footer.product_of`). Der Link führt auf `daumedia.lu` — Luxemburgisch für `lb`/`de`, Englisch für `fr`/`en`/`pt`
  (die Seite führt nur diese beiden Sprachen). Marke und Adresse als Parameter `app.operator_brand` und
  `app.operator_website`, nicht im Katalog.

### MwSt-Nummer im Impressum

- **LU37860701** steht jetzt unter `/legal` (`app.operator_vat`, am 2026-11-05 über VIES geprüft). Art. 5 der Loi du
  14 août 2000 verlangt sie, sobald es sie gibt; bis dahin blendete das Impressum die Zeile aus.

## [2026.10.31] – Roadmap-Durchsicht

### Roadmap-Durchsicht

- **„In Arbeit“ ist leer** — dort stand seit dem 2026-08-31 noch „Öffentliche Roadmap und Changelog“, obwohl beides
  seit `v2026.08.31` live ist. Die Spalte zeigt jetzt ihren Leertext.
- **Zwei neue Vorhaben unter „Geplant“:** berechnete Punktzahl auf jeder Restaurantkarte (Feature 13) und „Nicht
  vorhanden“ von „nicht erfasst“ unterscheiden (Feature 14), je mit Begründung in fünf Sprachen.
- README: Anmeldung, Restaurant-Vorschläge und Ideen-Board als vorhanden geführt, Roadmap-Abschnitt verweist auf
  `/roadmap`.

## [2026.10.28] – Sponsoren

### Sponsoren (Feature 15)

- **Ein Sponsoring-Paket** (monatlich oder jährlich, Preis auf Anfrage) ersetzt die vier früheren Formate
  (Inclusion-Boxen finanzieren, Mitarbeitende als Testpersonen, eine Gemeinde mitfinanzieren, Übersetzungen und
  Workshops). `/organisationen/unternehmen` beschreibt nur noch das Paket; das Formular fragt die Laufzeit
  (`sponsorshipTerm`, zwei Radios, darf leer bleiben) statt sechs Häkchen. Alte Einträge zeigen ihre Formate in der
  Verwaltung als „frühere Angabe“. **Keine Migration** — die Laufzeit steht im bestehenden JSON-Feld.
- **Footer auf jeder Seite:** Bereich „Sponsoren“ mit bis zu zwölf Logos, „Alle Sponsoren“ und „Sponsor werden →“.
  Ohne Sponsor nur der letzte Link.
- **`/sponsoren`** (Paket, was ein Sponsor bekommt und was nicht, Ausschlussregel, Verwendung des Geldes, aktive und
  ehemalige Sponsoren) und **`/sponsoren/{slug}`** (Zeiträume, Kurzbeschreibung in fünf Sprachen, Zitat in der
  Originalsprache, Website und Profile bei Instagram, Facebook, LinkedIn als bezahlte Links). Entfernte Sponsoren
  leiten mit 301 auf die Übersicht.
- Sponsoren stehen im Quelltext (`App\Sponsor\SponsorRegistry`, heute leer); Beginn und Ende greifen nach dem
  Kalendertag in Luxemburg, ohne Ausrollen. `SponsorRegistryTest` prüft jeden Eintrag (Logos nur PNG/WebP, Gewicht,
  Zeiträume, Beschreibung, Profiladressen).
- `/open` verlinkt im Block Finanzen „Wer uns finanziert →“, das Faktenblatt der Presseseite nennt die Zahl der
  aktiven Sponsoren. `/sponsoren` ist die 21. feste Seite der Sitemap, die Sponsorenseiten werden abgeleitet.
- Bekannt und offen (nicht blockierend): BF-188 bis BF-198 in `features/befunde.md`.

## [2026.10.23] – Einführung für neue Konten, Newsletter im Profil, AssetMapper

### Einführung für neue Konten (Feature 12)

- **Vier Bildschirme nach der ersten Anmeldung** eines bestätigten Kontos: Willkommen, Einträge lesen, Profilbild,
  Newsletter; danach die Restaurantsuche. Jeder Schritt ist freiwillig, „Einführung beenden" auf jedem Bildschirm,
  im Profil erneut aufrufbar. Bestandskonten bekommen sie nicht (Merker `user.onboarding_due`, gesetzt nur beim
  Bestätigen der Adresse).
- **Newsletter-Schalter im Profil** (löst `04/OF-02`): an- und abbestellen mit einem Klick, Deckel
  `newsletter_toggle` (10 Wechsel je Stunde am Konto). Abbestellen **sperrt** den Kontakt in Brevo, statt ihn zu
  löschen (neuer Sync-Zustand `blacklist_pending`); erneutes Abonnieren hebt die Sperre auf.
- **Willkommens-Mail als Brevo-Automation „Willkommen · Konto"** in fünf Sprachen, einmal je Adresse, nur für
  Konten; Vorlagen unter `features/12-onboarding-neue-nutzer/willkommens-mail/`.
- Verwaltung: Kachel mit Summen (Einführung vorgesehen / angezeigt); Nutzungsmessung: drei Ereignisse
  `einfuehrung_begonnen`, `_abgeschlossen`, `_beendet`.
- ⚠ **Migration `Version20261022203034`** (zwei `ADD COLUMN` an `user`). Muss vor dem neuen Code laufen.

### Behoben (gefunden in der QA von Feature 12)

- **Adresswechsel ohne Bestätigung über einen Bild-Upload** bei erreichtem Deckel (BF-175, *hoch*): Die Adresse wird
  jetzt vor jedem Schreiben zurückgesetzt. Der Deckel `email_change` zählt an der bestätigten Adresse (BF-176).
- **Anmeldung und Abmeldung nach einem Formular mit Double-Submit** schlugen fehl („Ungültiges CSRF-Token.") —
  der CSRF-Controller wird jetzt auf jeder Seite sofort geladen (BF-156).
- **Profil mit vorhandenem Bild ließ sich nicht speichern** (BF-164); ein Upload über `post_max_size` zeigt eine
  Meldung (BF-159); Profilbild-Upload und -Entfernen hinterlassen keine Dateien ohne Konto (BF-173, BF-180).
- Brevo-Abgleich: Sperren und Wieder-Einwilligungen gehen auch bei verlorenen Antworten, gleichzeitigen Läufen und
  Adresswechseln nicht verloren (BF-154 bis BF-181).

### AssetMapper statt Webpack Encore

- **CSS und JavaScript entstehen ohne Node.** Tailwind baut über die Standalone-CLI (`symfonycasts/tailwind-bundle`,
  v4.1.18 wie bisher), TypeScript über SWC (`sensiolabs/typescript-bundle`), ausgeliefert per Importmap unter
  `/assets/`. Der Node-Stage im Dockerfile entfällt; `package.json` trägt nur noch Typprüfung und ESLint
  (507 npm-Pakete weniger).
- **`public/build` ist nicht mehr im Repo.** Das Image baut bei jedem Deploy frisch aus den Quellen; lokal starten
  `tailwind:build --watch` und `typescript:build --watch` mit `symfony server:start` (`.symfony.local.yaml`).
- **CSP:** Die beiden Inline-Skripte des Importmaps tragen eine Nonce je Anfrage, `script-src` nennt sie. Stylesheets
  stehen als `<link>` im Kopf statt als Import im Modul (sonst bräuchte eine scharfe Richtlinie `script-src data:`).
- **Eigener Polyfill-Lader** für Browser ohne Importmap (`assets/es_module_shims_loader.js`, `es-module-shims` lokal):
  Der eingebaute schrieb die Nonce in seinen Text, und Turbo lud dadurch bei jedem Klick die ganze Seite neu.
- Service Worker `endlech-v5`: Assets unter `/assets/` statt `/build/`.
- ⚠ **Kein Eingriff in Coolify nötig** — das Dockerfile trägt den neuen Ablauf. Der Build braucht Netz (jsDelivr,
  GitHub-Releases für Tailwind-CLI und SWC), der Betrieb nicht.

### `/` und Kurzlinks in der Sprache des Besuchers

- **`/` leitet nicht mehr fest auf `/lb/`**, sondern in die Sprache des Besuchers: eine schon gewählte Sprache (Sitzung),
  sonst die Browsersprache, sonst Luxemburgisch. Wer mit portugiesischem Browser `endlech.lu` öffnet, landet auf
  `/pt/`; mit `de-LU` auf `/de/`, mit `fr-LU` auf `/fr/`.
- **Dasselbe für die Kurzlinks** `/open`, `/vergleich`, `/presse`, `/roadmap`, `/changelog`, `/app`.
- `LocaleRedirectController` statt Symfonys `RedirectController`; weiterhin 302, jetzt mit `Vary: Accept-Language, Cookie`.
- ⚠ **Folge für Luxemburg:** Die meisten Browser dort sind auf Französisch, Deutsch oder Englisch eingestellt — diese
  Besucher sehen die Seite ab jetzt in dieser Sprache statt auf Luxemburgisch. Crawler ohne Sprachangabe und
  Browser mit nicht angebotener Sprache landen weiter auf `/lb/` (= `x-default`).

### Kein Beirat mehr: Vereine und Unternehmen sind eine Zielgruppe

- **Der Beirat ist gestrichen.** Die Vereinsseite versprach ein Gremium, das über Kriterien, Gewichtung und
  Methodenänderungen mitentscheidet — zu viele Beteiligte, verlangsamt jede Entscheidung. Die Kriterien legt
  Endlech.lu allein fest.
- **`/organisationen/unternehmen` heißt jetzt „Für Unternehmen und Vereine"** und bietet beides an: mitfinanzieren
  (Inclusion-Boxen, Testpersonen, Gemeinde-Erhebung, Übersetzungen, Workshops) und Zusammenarbeit **ohne Geld**
  (aggregierte Daten, gemeinsame Kommunikation, Weiterempfehlung). Neuer Kasten „Auch ohne Geld" auf der Seite.
- **`/organisationen/vereine` leitet mit 301** auf die gemeinsame Seite; Menüpunkt „Für Vereine" entfällt, die Sitemap
  hat einen festen Eintrag weniger (20 statt 21 Seiten).
- Integritätsblock, Bestätigungsmail, Erfolgsmeldung und Verwaltung in allen fünf Sprachen ohne Beirat.
- ⚠ **Migration `Version20261014120000`** (reine Datenmigration): Vereinseinträge der Warteliste → `company`,
  „Sitz im Beirat" aus den Interessen entfernt, Marketing-Herkunft `association` → `company`. Nicht gesperrte,
  bereits übertragene Kontakte gehen zurück auf „ausstehend", damit Brevo `ORIGIN = COMPANY` bekommt. Nicht
  umkehrbar.
- ⚠ **Brevo:** Ein Segment auf `ORIGIN = ASSOCIATION` bleibt danach leer.
- **Sponsoring: Umbaufirmen sowie Hersteller und Lieferanten sind jetzt zugelassen.** Ausgeschlossen bleiben nur
  Gastronomieketten und Betriebe, die selbst auf Endlech.lu bewertet werden; der Einleitungssatz der Regel begründet
  das jetzt mit „Bewertungen nicht käuflich" statt mit dem Wert der Empfehlungen.

## [2026.10.22] – Sicherheitsupdate PHP 8.4.27

Hotfix direkt auf `master`: Das Image baut auf PHP 8.4.27 statt einer älteren 8.4. Schließt CVE-2026-109618 und
CVE-2026-109619 (Pre-Auth-Remote-Code-Execution, von PHP am 2026-10-21 als kritisch gemeldet). Sonst keine Änderung.

⚠ **Keine Migration.** ⚠ **Anwendung UND Worker ausrollen** — beide laufen aus demselben Image, beide brauchen das
neue PHP.

⚠ **Nach dem Ausrollen prüfen:** `docker exec <container> php -v` zeigt `PHP 8.4.27` auf beiden Containern, der
Footer `v2026.10.22`.

- `Dockerfile`: `ARG PHP_VERSION=8.4.27` statt `8.4`. Der wandernde Tag `1-php8.4` ließ Docker das Basis-Image aus dem
  Cache nehmen, ein Neuausrollen hätte lautlos das alte PHP behalten. Die feste Patch-Version erzwingt das
  Herunterladen und ist bei jeder PHP-Sicherheitsmeldung von Hand anzuheben.

## [2026.09.15.1] – Ein Violett, ein Postfach

Marke und Kontakt vereinheitlicht (#137): Presse-Kit und E-Mails im Violett des Logos, und überall
`support@endlech.lu` statt der nicht existierenden `info@endlech.lu`.

⚠ **Keine Migration.** ⚠ **Anwendung UND Worker ausrollen**, sofern `CONTACT_EMAIL` in Coolify nicht gesetzt ist: Die
neue Vorgabe steckt im Image, und die Rückstau-Warnung von `app:messenger:watch` läuft im Worker.

⚠ **Vor dem Ausrollen in Coolify prüfen:** `CONTACT_EMAIL` auf **Anwendung und Worker**. Steht dort `info@endlech.lu`,
auf `support@endlech.lu` setzen — die Vorgabe im Image zieht nur, wenn die Variable nicht gesetzt ist.

### Ein Postfach: support@endlech.lu

- **Impressum und Barrierefreiheitserklärung** nennen `support@endlech.lu` statt `info@endlech.lu`, das es nicht gibt.
- **Vorgabe für interne Meldungen** (`CONTACT_EMAIL` in `.env`, Fallback in `services.yaml`) auf `support@endlech.lu`.
  Daran hängen drei Mailwege: Team-Meldung bei bestätigten Wartelisten-Anmeldungen, Rückstau-Warnung von
  `app:messenger:watch` (Worker) und Barriere-Meldungen aus `/barrierefreiheit`.
- `docs/datenschutz.md` korrigiert; `KontaktadresseTest` wird rot, sobald `info@endlech.lu` in Templates, Katalogen,
  Konfiguration, `src/` oder `public/` auftaucht.

### Ein Violett: #9333ea

- **Nutzungsbedingungen im Presse-Kit** nennen als Markenfarbe Violett #9333ea (das „.lu" der Wort-Bildmarke) statt
  #7c3aed, in fünf Sprachen. Paket neu gepackt.
- **E-Mail-Vorlagen** (12 Dateien): Knöpfe, Links und der Kopfverlauf in #9333ea statt #7c3aed — dasselbe purple-600
  wie der Registrierungsknopf der Website. Weiß auf #9333ea 5,4:1.
- Keine Bilddatei geändert, deshalb kein neuer `CACHE_VERSION`.

## [2026.09.15] – Portugiesisch, Fußzeile nach Themen und „Restaurant vorschlagen" für Gäste

Vier Änderungen (#133–#136), alle für Gäste sichtbar: die Website auf Portugiesisch, eine gegliederte Fußzeile,
„Konto eröffnen" statt „Mitmachen" samt Wortmarke im Logo-Blau, und eine Vorschlagsseite, die sich erklärt, bevor
sie ein Konto verlangt.

⚠ **Keine Migration.** Nur die Anwendung muss ausgerollt werden; der Worker ist unberührt.

### „Restaurant vorschlagen" erklärt sich, bevor es ein Konto verlangt

- **Gäste landen nicht mehr sofort auf der Anmeldung.** Sie sehen, wie ein Vorschlag abläuft (fünf Schritte,
  Ja/Nein/„Weiß nicht", Prüfung vor Veröffentlichung) und warum ein kostenloses Konto nötig ist, mit Knöpfen
  „Konto eröffnen" und „Ich habe schon ein Konto".
- **Nach der Anmeldung geht es beim Vorschlag weiter** (Passwort und Passkey), nicht auf der Startseite.
- Absenden bleibt an ein bestätigtes Konto gebunden; Limiter und Moderationsweg unverändert. B11 AK-01 ersetzt.

### „Konto eröffnen" und Wortmarke im Logo-Blau

- **„Mitmachen" heißt jetzt „Konto eröffnen"** — Knopf in der Kopfzeile und auf der Startseite (beide führen zur
  Registrierung). lb „Kont opmaachen", en „Create account", pt „Criar conta", fr auf der Startseite „Créer un
  compte", in der Kopfzeile „S'inscrire" (die längere Form brach die Navigation zwischen 1024 und 1279 px auf zwei
  Zeilen). Die Fußzeilengruppe „Mitmachen" bleibt.
- **Text-Wortmarke „Endlech" im Blau der Bildmarke** (#01b6ed, Token `--color-brand`) in Kopf- und Fußzeile statt
  cyan-600/cyan-400.
- **Presse-Kit im selben Blau:** Schriftzug beider Wort-Bildmarken und die Markenfarbe in den Nutzungsbedingungen
  auf #01b6ed (vorher #0891b2 bzw. #22d3ee, OF-11 aus Feature 05). Paket neu gepackt, `CACHE_VERSION` auf v4.
- Registrierungsknopf mit `whitespace-nowrap`; gemessen in fünf Sprachen bei 390–1440 px ohne waagerechtes Scrollen.

### Fußzeile nach Themen gegliedert

- **Vier benannte Gruppen statt einer Zwölfer-Liste:** Entdecken · Mitmachen · Über Endlech · Vergleiche, dazu
  Marke mit Kontakt. Roadmap, Changelog und App-Warteliste stehen nicht mehr ohne Überschrift unter „Kontakt".
- **Rechtliches in eigener Leiste** unten: Impressum · Datenschutz (neu, Sprung auf `#datenschutz`) ·
  Barrierefreiheit · Cookie-Einstellungen.
- Wortmarke „Endlech.lu" ohne Lücke und als Link zur Startseite. Desktop-Fußzeile 359 statt 541 px hoch.
- Ausgelagert nach `templates/partials/_footer.html.twig`; `FooterStructureTest` hält die Gliederung fest.

### Portugiesisch als fünfte Sprache

- **Die ganze Website auf Portugiesisch** unter `/pt/…` — europäisches Portugiesisch (pt-PT) mit höflicher
  Anrede, für die portugiesische Gemeinschaft in Luxemburg. Sechs neue Kataloge (`messages`, `validators`,
  `press`, `comparison`, `roadmap`, `changelog`), dieselbe Schlüsselmenge wie die übrigen vier.
- **Sprachumschalter, Sitemap und hreflang** führen `pt` automatisch.
  ⚠ **Keine Sprachwahl nach Browsersprache:** `/` und die Kurzlinks (`/open`, `/vergleich` …) leiten fest auf
  `/lb/`, für jede Sprache — beim Release nachgemessen. Der zusammengeführte Stand vor diesem Release
  behauptete anderes.
- `LocaleSubscriber` und beide Sprachumschalter lesen die Sprachen jetzt aus `framework.enabled_locales`
  statt aus eigenen Listen.
- `robots.txt` sperrt `/pt/admin`, `/pt/profile`, `/pt/api/`. Presse-Paket neu gepackt
  (Nutzungsbedingungen auch auf Portugiesisch).
- Faktenblatt und Unternehmensseite nennen Portugiesisch in allen Sprachen unter den Plattformsprachen.
- Presse-Kontakt: Interviews auf Luxemburgisch, Deutsch, Französisch oder Portugiesisch, auf Englisch nur
  schriftlich (vorher „oder Englisch").

## [2026.09.14.2] – Nutzungsmessung über die eigene Umami-Domain (Feature 11, scharf)

Überarbeitung von Feature 11 und das Release, mit dem die cookielose Messung **scharfgeschaltet** wird. Ersetzt
`v2026.09.14.1`, das nie ausgerollt wurde.

⚠ **Keine Migration.** Nur die Anwendung muss ausgerollt werden; der Worker ist unberührt.

⚠ **Vor dem Ausrollen, vom Betreiber:** Proxy-Route der Umami-Domain eingeschaltet, Umami-Konten eingerichtet
(Voreinstellung ersetzt, zweiter Faktor nur für den Betreiber, Lese-Benutzer `growth-loop`), und in Coolify auf
der **Anwendung** `APP_UMAMI_WEBSITE_ID` sowie `APP_UMAMI_UPSTREAM=https://<Umami-Domain>` gesetzt.
**`APP_UMAMI_UPSTREAM_PIN` gibt es nicht mehr** — eine vorhandene Variable entfernen. Ohne Website-Kennung bleibt
die Messung aus.

- **Umami über seine eigene Domain** statt eigenem Zähl-Eingang, Firewall, Länderdatei und SSH-Tunnel. Der
  zweite VPS läuft mit Umamis Vorgaben (Version 3.3.1). Skript und Zählaufrufe gehen weiter nur an endlech.lu.
- **Besucheradresse als Feld `ip` im Zählaufruf** statt einer eigenen Kopfzeile: Hinter dem Proxy des Hosters
  sähe Umami sonst für jeden Besucher die Adresse des Anwendungsservers — ein Land und eine Sitzung für alle.
- **Gewöhnliche Zertifikatsprüfung** statt Schlüsselbindung; vom Browser gesetzte `ip`, `userAgent`,
  `timestamp`, `browser`, `os`, `device` verwirft die Kürzung.
- **`/legal` in vier Sprachen:** erfasst werden Land, Region und Stadt; die Sitzungskennung wechselt monatlich.
- **Öffentlicher Changelog-Eintrag** in vier Sprachen (AK-32).
- Offen bei `/sdd-betrieb`: OF-01 (Region und Stadt bei unbegrenzter Aufbewahrung), OF-06 (Rechtsgrundlage), OF-08
  (die öffentliche Umami-Anmeldung hat keinen Deckel — gemessen).

## [2026.09.14.1] – Nutzung messen, ohne zu verfolgen (Feature 11, ausgeschaltet)

Cookielose Nutzungsmessung mit selbst betriebenem Umami — **ausgeliefert, aber nicht scharfgeschaltet.**
Solange `APP_UMAMI_WEBSITE_ID`, `APP_UMAMI_UPSTREAM` und `APP_UMAMI_UPSTREAM_PIN` leer sind, bindet keine
Seite ein Zählskript ein, und `POST /api/send` antwortet mit 202, ohne weiterzuleiten.

⚠ **Keine Migration.** Nur die Anwendung muss ausgerollt werden; der Worker ist unberührt. Die drei neuen
Variablen bleiben in Coolify **leer**, bis T01–T05 (zweiter VPS, Umami, Zähl-Eingang, Konten, Tunnel) erledigt
sind — gesetzt werden sie vom Betreiber (T31), danach T29/T30.

⚠ **Sofort sichtbar:** der Abschnitt „Nutzungsmessung" samt Schalter auf `/legal` in vier Sprachen, und die Karte
„Nutzung messen, ohne zu verfolgen" verschwindet aus der Spalte „Angedacht" auf `/roadmap`.

- **Zählweg über endlech.lu:** `public/zaehler.js` (Umami-Tracker in fester Version) und `POST /api/send`. Der
  Browser sieht den zweiten VPS nie.
- **Die Weiterleitung ist die Grenze:** `CollectPayloadNormalizer` wiederholt jede Inhaltsregel (Pfad ohne Abfrage,
  Herkunft nur als Domain, keine Verwaltungs-, Profil- oder Token-Pfade, nur Ereignisse aus `UsageEventCatalogue`);
  `UmamiForwarder` leitet mit Schlüsselbindung weiter, mit Unterbrecher nach einem Fehlschlag, höchstens einer
  Weiterleitung zur Zeit (BF-149) und einer defekten Sperre als Ausfall statt 500 (BF-152).
- **Deckel `usage_collect`:** 300 je Stunde je Adresse.
- **Sechs Ereignisse mit eigenen Auslösern** statt `data-umami-event`: Filter angewandt, Kontaktweg genutzt (nur
  die Art), Warteliste eingetragen, Zustimmung gegeben, Presse-Kit und Datensatz geladen; Abschaltung im Browser
  über `/legal`; Do Not Track und Global Privacy Control werden beachtet.
- **`growth/config.json`:** Trichterschritte mit führendem Stern — Umami versteht `*` nur am Anfang oder Ende
  (BF-150).

## [2026.09.14] – Organisationsformular von den Zielgruppenseiten (BF-151)

Vorgezogene Reparatur an einem Bestandsfeature (B15), gefunden in der QA von Feature 11.

⚠ **Keine Migration, keine neue Umgebungsvariable.** Nur die Anwendung muss ausgerollt werden; der
Worker ist unberührt.

- **Eintragen von `/organisationen/gemeinden`, `…/unternehmen` und `…/vereine` funktioniert wieder.**
  Das Formular-Partial trug kein `action`; der Browser schickte an die Zielgruppenseite, die nur GET
  kennt, und jede Eintragung endete in einer **405-Fehlerseite** — ohne Eintrag, mit verlorenen
  Eingaben, in allen vier Sprachen. Sentry sah es nicht (405 wird ignoriert). Das Formular schickt
  jetzt ausdrücklich an `app_organisations_submit`.
- **Prüfläufe schicken das Formular von jeder Seite ab**, auf der es eingebunden ist
  (`OrganisationControllerTest`, `Qa11ZielgruppenFormularTest`); vorher holte jeder Absende-Test es von
  der Übersicht.
- Offen, nicht blockierend: Nach einem Eingabefehler auf einer Zielgruppenseite erscheint der Inhalt
  der Übersicht (OF-BF151a); zwei ungenaue Texte dazu (BF-153).

## [2026.09.13] – Sitemap und robots.txt (Feature 10)

Die Google Search Console war für `endlech.lu` eingerichtet, aber `robots.txt` antwortete mit 404,
und eine Sitemap gab es nicht. **Für Besucher ändert sich nichts Sichtbares**; die Wirkung zeigt sich
in Suchmaschinen.

⚠ **Keine Migration, keine neue Umgebungsvariable.** Nur die Anwendung muss ausgerollt werden; der
Worker ist unberührt, ein Rollout schadet ihm aber nicht.

⚠ **Nach dem Ausrollen:** In der Search Console (`sc-domain:endlech.lu`) die Sitemap
`https://endlech.lu/sitemap.xml` einreichen und den robots.txt-Bericht öffnen (T17, T18). Erst dann
sind AK-24 und AK-25 belegt.

- **`/sitemap.xml`** (sprachfrei): 21 feste Seiten und alle Restaurant-Detailseiten, jeweils in vier
  Sprachen mit Sprachverweisen und `x-default` auf Luxemburgisch. 50 Minuten gespeichert plus
  `max-age=600` — ein neues Restaurant steht binnen einer Stunde darin. Deckel 60 Abrufe je Stunde je
  Adresse. Ein Datenbankfehler wird bewusst **nicht** abgefangen: lieber eine 5xx („später nochmal")
  als eine Sitemap ohne Restaurantseiten („die gibt es nicht mehr").
- **`public/robots.txt`**: sperrt `/api/` sowie Verwaltung, Profil und Schnittstelle je Sprache, nennt
  die Sitemap. Statisch, ohne Platzhalter.
- **canonical-Verweis auf jeder angebotenen Seite**, fest auf `https://endlech.lu` — nicht aus der
  Anfrage, weil `www.endlech.lu` jede Seite mit 200 ausliefert (OF-03). Sprachverweise aus derselben
  Quelle. Sortier- und Filterparameter entfallen; die Seitenzahl bleibt nur auf Restaurantliste und
  Board-Übersicht (BF-147, in der QA gefunden und vor dem Deploy behoben).
- **`X-Robots-Tag: noindex`** auf 16 Ausschlusswegen (Anmeldung, Registrierung, Bestätigungs- und
  Abmeldelinks, Formulare und Dankeseiten). Diese Wege stehen bewusst **nicht** in der robots.txt, sonst
  läse Google das `noindex` nie.
- **`App\Seo\SeoRegistry`** ist die einzige Quelle für alle drei; `SeoRouteCoverageTest` wird rot,
  sobald eine öffentliche Route keiner Klasse zugeordnet ist.
- **`LocaleSubscriber`** fasst auch bei der Fehler-Unteranfrage einer zustandslosen Route die Sitzung
  nicht mehr an — aufgefallen am 429 der Sitemap.

QA: 23 von 25 Kriterien bestanden, AK-24/25 nach dem Deploy; Nachprüfung BF-147 mit 384 Abrufen ohne
Abweichung. Offen und nicht blockierend: BF-148 (Satz in EC-05), OF-05 bis OF-08. Einzelheiten in
`features/10-sitemap-robots/qa-report.md`.

## [2026.09.12.3] – Betrieb und Nachsorge: Worker-Puls und Sicherungsprüfung (BE-01, BE-02, BE-03)

Drei Lücken aus der Betriebsübersicht in `docs/datenschutz.md` bearbeitet. **Keine
Änderung am Produkt außer einem Roadmap-Eintrag** — der Rest sind Werkzeuge und
Unterlagen.

⚠ **Zum Ausrollen, in dieser Reihenfolge:**

1. In Kuma den Push-Monitor anlegen (360 s, Retries 2) und **pausieren**; Adresse bis
   zum Token kopieren.
2. `APP_UPTIME_PUSH_URL` auf der **Worker**-Ressource in Coolify eintragen — nicht auf der
   Anwendung. Steht sie am falschen Ort, läuft der Puls nie.
3. **Beide** Ressourcen ausrollen. Der Puls läuft im Worker; ein Rollout nur der
   Anwendung lässt ihn auf dem alten Stand.
4. Im Worker-Container `php bin/console app:worker:pulse` — erwartet: „Puls angekommen
   (HTTP 200)".
5. Monitor in Kuma fortsetzen; einmal den Worker kurz anhalten und prüfen, ob der Alarm
   ankommt.

⚠ Keine Migration. Das Schema ist unverändert. Ohne `APP_UPTIME_PUSH_URL` bleibt der
Puls lautlos aus — das Ausrollen ist also auch dann gefahrlos, wenn Schritt 2 noch fehlt.

- **BE-01 · Uptime-Prüfung von außen** läuft über **Uptime Kuma auf einem zweiten VPS**
  — nicht auf demselben Rechner, und das ist der Punkt: Ein Wächter neben dem Bewachten
  stirbt mit ihm. Zwei Prüfungen: `/health` (läuft der PHP-Prozess) und ein Push-Monitor
  für den Messenger-Consumer. Eine dritte auf `/open.json` (antwortet die Datenbank) ist
  bewusst nicht eingerichtet — ein Datenbankausfall bleibt in Kuma damit grün und fällt
  nur über Sentry auf. Konfiguration und Einrichtungs-Checkliste in `docs/datenschutz.md`.
- **Neu: `app:worker:pulse`** schließt den Ausfall, der bisher niemandem auffiel. Der
  Worker-Container war der **lautlose**: Nachrichten stapeln sich, die Anwendung meldet
  weiter „erfolgreich", und keine Bestätigungsmail geht mehr hinaus — bemerkt wurde das,
  wenn sich jemand beschwerte. `app:messenger:watch` half dort nicht, er läuft im selben
  Consumer und schweigt mit ihm. ⚠ **Die Umkehrung ist der Trick:** Der Beobachtete ruft
  alle fünf Minuten nach draußen, und **das Ausbleiben** des Rufs ist die Meldung.
  ⚠⚠ `APP_UPTIME_PUSH_URL` gehört auf die **Worker**-Ressource in Coolify, nicht auf die
  Anwendung — sonst läuft der Puls nie, und das Ergebnis ist ein Dauer-Alarm über einen
  einwandfrei arbeitenden Worker.
- **`SecretMaskingProcessor` maskiert jetzt auch pfadgetragene Geheimnisse.** Kumas
  Push-Token steht im **Pfad** (`/api/push/<token>`), nicht als Query-Parameter — die
  Parameterliste griff dort nicht, und die `=`-Abkürzung hätte eine Adresse ohne
  Query-Teil unangetastet durchgelaufen lassen. Nötig, weil `monolog.yaml` den
  `http_client`-Kanal in `prod` nicht ausschließt. Der zweite Weg aus BF-45, an einer
  neuen Stelle — und diesmal wiegt er schwerer: Wer eine Push-Adresse hat, schaltet einen
  Alarm **aus**, und ein abgeschalteter Alarm fällt niemandem auf.
- **BE-02 · Produktanalyse** steht jetzt als Vorhaben `usage_analytics` in der Spalte
  „Angedacht" auf `/roadmap`, in allen vier Sprachen. Der Begründungssatz nennt die
  Bedingung, unter der es überhaupt gebaut würde („nur ein Weg ohne Cookies und ohne
  Personendaten") — damit ist sie öffentlich zugesagt und nicht bloß intern notiert.
- **BE-03 · Sicherungen.** Neu: `bin/sicherung-pruefen.sh` und `make sicherung-pruefen`
  spielen eine Sicherung in einen eigens gestarteten MariaDB-Wegwerf-Container ein und
  urteilen über sie — sieben Prüfungen, darauf ausgelegt, die *stillen* Fehlerfälle zu
  fangen (ein Struktur-Dump ohne Daten spielt fehlerfrei ein und hinterlässt eine leere
  Datenbank). In eine bestehende Datenbank schreibt das Skript nie. Zeugnis unter
  `qa/sicherungen/`. ⚠ Offen bleibt die Frage, **ob** überhaupt gesichert wird — die
  beantwortet nur die Oberfläche des Hosters, Frist 2026-09-30.

**Dabei erstmals belegt:** Alle Migrationen laufen auf **MariaDB 10.5** durch. Das war
bisher eine Annahme, die `CLAUDE.md` an mehreren Stellen voraussetzt.

**Nachgelesen und richtiggestellt:** `docs/datenschutz.md` behauptete, ein grünes
`/open.json` belege, dass die Datenbank antwortet — richtig, aber nicht aus dem
angenommenen Grund. `platform()`, `impact()` und `finance()` liegen **eine Stunde im
Cache**; was bei jedem Aufruf an die Datenbank geht, ist `findTrend(24)`. Der
Datenbankbeweis ist die **200 selbst**, nicht der Inhalt — eine Prüfung auf
`platform.restaurants` liest einen bis zu eine Stunde alten Wert.

**Korrigiert:** `docs/datenschutz.md` nannte 22 Rate Limiter, gemessen sind es 21 — alle
21 verdrahtet. Die Zeitplan-Tabelle in `CLAUDE.md` nannte eine von vier
`marketing`-Aufgaben und war damit zwei Features hinterher.

## [2026.09.12.2] – Nachlese der letzten zwei Prüfläufe (BF-140 bis BF-146)

Alle sieben Befunde aus der QA von **B25** (PWA und mobile Navigation) und **B26**
(Cookie-Banner) sind behoben. Damit hat kein Feature dieses Projekts einen offenen
Befund mehr, und alle 26 Bestandsfeatures sind geprüft.

⚠ **`CACHE_VERSION` steht auf `endlech-v3`.** Wiederkehrende Besucher holen die
App-Shell und die gebauten Dateien einmal neu — das ist Teil der Reparatur von BF-140
und nicht zu vermeiden: Die neue Positivliste verhindert **neue** Cache-Einträge, die
bereits gespeicherten verschwinden erst, wenn `activate` den alten Cache löscht.

### Behoben

- **BF-141** · Der Service Worker lässt jetzt auch den locale-präfixierten API-Weg
  unangetastet (`/de/api/cuisines`). Die Ausnahme prüfte nur `/api/`, und der ältere
  Küchen-Endpunkt liegt unter `/{_locale}` — er landete damit im cache-first-Zweig.
- **BF-143** · Das Polster für die mobile Leiste entsteht nur noch, wo die Leiste auch
  liegt. Im Verwaltungsbereich blieben sonst 64 px leerer Streifen unter dem Inhalt.
- **BF-144** · Der Sprachumschalter ist auf dem Telefon **44 px** hoch statt 28 — er war
  das kleinste Ziel im mobilen Kopfbereich, und seit BF-72 ist er ausdrücklich dafür
  gedacht.
- **BF-145** · Die Offline-Seite trägt `lang="lb"`. Ihr Text ist luxemburgisch; mit
  `lang="de"` wandte ein Screenreader deutsche Ausspracheregeln darauf an (WCAG 3.1.1).
- **BF-142, BF-146** · Zwei Spezifikationen auf den gemessenen Stand gebracht. B25 nannte
  fehlende Wege zum Abmelden und zur Sprachwahl „den zentralen Befund" — beide sind
  vorhanden; B26 behauptete eine fehlende Fokusführung, die drei Absätze weiter als
  umgesetzt vermerkt war.
- **BF-140** · Der Service Worker cacht Bilder jetzt über eine **Positivliste**
  (`/icons/`, `/images/`, `/uploads/restaurants/`, `/uploads/team/`) statt über
  `destination === 'image'`. Vorher landete auch das **eigene Profilbild** im Cache und
  blieb dort nach dem Abmelden liegen — auf einem geteilten Gerät ein personenbezogenes
  Datum ohne Zweck. `CACHE_VERSION` steht deshalb auf `endlech-v3`: Die Liste verhindert
  neue Einträge, die bereits gecachten verschwinden erst mit dem Löschen des alten
  Caches. ⚠ Die Positivliste nimmt auch einen **künftigen** Upload-Pfad nicht
  automatisch mit — eine Ausnahme für `/uploads/avatars/` hätte das getan.

## [2026.09.12.1] – Sammelreparatur: 23 Befunde, eine Markenschrift

⚠ **Dieser Release bringt `v2026.09.12` mit.** Jener wurde getaggt und nach `master`
gemergt, aber nie ausgerollt — die Fußzeile stand bis heute auf `v2026.09.11.1`.
Auf Produktion kommen also **fünf** zuvor offene Befunde gleichzeitig an: BF-119,
BF-136, BF-137 aus dem Vorgänger, dazu alles von heute.

### Sichtbar für Besucher

- **Eigene Markenschrift: Inter 4.1** (SIL Open Font License), selbst gehostet, auf
  Latin zugeschnitten — vier Schnitte, je rund 17 kB. Bisher zeigte jedes Gerät die
  Seite in seiner Systemschrift. Kein Aufruf an ein CDN, also keine Übertragung der
  Besucher-IP an Dritte (BF-99).
- **Kein waagerechtes Scrollen mehr zwischen 768 und 1023 px.** Gemessen: 81 px
  angemeldet, in Französisch 149 px — nach der Reparatur 0 px in vier Sprachen bei
  768, 1024, 1280 und 1440 px (BF-80).
- **Der Logo-Schriftzug im Kopf erscheint erst ab 1280 px**, „Über uns" erst ab
  1024 px — dafür steht es jetzt in der Fußzeile, wo es ganz fehlte.
- **Lückenlose Überschriftenkette auf jeder Seite** (WCAG 1.3.1): Die Fußzeile sprang
  bisher von h2 auf h4, gemessen auf sieben von neun geprüften Seiten (BF-109).
- **Berichtigte Datenschutzerklärung:** Der Satz zur Drittlandsübermittlung nannte
  „Protokollierung" und versprach „nicht die Inhalte". Beides ließ sich nach der
  Neufassung von Brevos Auftragsverarbeitungsvertrag nicht mehr belegen (BF-139).
- **Wort-Bildmarken im Presse-Kit** tragen den Schriftzug als Pfad statt als Text —
  sie sehen damit bei jedem Empfänger gleich aus (BF-99).

### Sicherheit und Datenschutz

- **BF-111** · Eine unveröffentlichte Idee ohne Verfasser war für jeden lesbar.
- **BF-134** · `trusted_hosts` war leer: Mit gefälschtem `Host` entstand ein Konto,
  dessen Bestätigungslink auf den Server des Angreifers zeigte. Jetzt HTTP 400.
- **BF-138** · Der Passwort-Reset endete mit HTTP 500, wenn die gespeicherte Adresse
  RFC 2822 verletzt — und übersprang dabei den Laufzeit-Angleich aus BF-137.
- **BF-135** · Bei gestörtem Versand verriet die Registrierung über die Art der
  Meldung, ob eine Adresse vergeben ist.
- **BF-103** · Das externe Feedback-Board `endlech.userjot.com` ist abgeschaltet;
  von außen nachgemessen.

### Prüfläufe, die nichts geprüft haben

- **BF-125** · Ein Lauf durchsuchte den Quelltext und traf nur noch einen Kommentar —
  er bestätigte das Gegenteil des tatsächlichen Verhaltens.
- **BF-131** · Der Mailer-Fehlertest erzeugte gar keine Störung: Der Ersatz im
  Dienstbehälter erreicht den Locator des Controllers nicht.
- **BF-127** · Zwei von drei Angriffsadressen wies schon der HTML5-Default ab.
- **BF-124** · Die Warnung an den Nutzer ist seit dem async-Versand unerreichbar; der
  Zweig bleibt, die Zusage ist berichtigt.

### Spezifikationen gegen den Code abgeglichen

- **BF-126, BF-130, BF-132, BF-133** · Vier Rekonstruktionen führten zusammen fünf
  DSGVO-Mängel als offen, die längst behoben und ausgeliefert waren. Feature `01`
  hatte kein `design.md`; es ist nachgetragen.

### Kleinere Reparaturen

- **BF-129** · Die Organisationsseite meldete das Limit über den Partner-Schlüssel.
- **BF-82** · Ein Anbietername ohne Leerzeichen sprengte die Kartendarstellung.
- **BF-90** · Eine wirksame Sperre war in der Wartelisten-Verwaltung nicht erkennbar.
- **BF-110** · Die Fundstelle des Befundes war falsch; die Eigenschaft, auf die es
  ankommt, ist jetzt durch einen Prüflauf festgeschrieben.
- **BF-95** · Eine fehlende Vorschaudatei färbt jetzt die Prüfsuite rot, statt dem
  Leser ein Bruchbild zu zeigen.
- **BF-88** · Der AV-Vertrag war dokumentiert, nur nicht in der Befundliste gebucht.

### Prüfläufe

1097 Tests (Ausgangslage 1048), zweimal gelaufen. Neu unter anderem
`HeadingOrderTest` (Überschriftenkette auf neun Seiten), `QueryParameterReflexionTest`,
`MailVersandRoutingTest`, `Bf127AngriffsadressenTest`, `Bf138ResetRfcAdresseTest`,
`Bf135RegisterVersandfehlerTest`.

⚠ **Keine Migration.** Das Schema ist unverändert.

## [2026.09.12] – Betroffenenrechte abgesichert (BF-136, BF-137)

⚠ **Dieser Release bringt auch `v2026.09.11.2` mit.** Jener wurde getaggt, aber nie
ausgerollt — BF-119 (die strikte E-Mail-Prüfung an allen vier Eingängen) wirkt erst mit
diesem Deploy auf Produktion.

### Die Kontolöschung hat einen Deckel (BF-136)

Die Löschung prüft das Passwort — und tat das bis heute **ohne jede Bremse**. Gemessen
waren **20 Fehlversuche in Folge**, keiner abgewiesen. Dieselbe Geheimnisprüfung ist beim
Passwortwechsel seit BF-20 gedeckelt; hier fehlte sie, und die Folge ist schwerer: Das
Löschen ist unumkehrbar und kennt keine Karenzzeit.

Neuer Limiter `account_delete`: **drei** Versuche je 15 Minuten, **am Konto** gezählt
(bei Session-Hijacking wechselt die IP mühelos, das Konto nicht). Strenger als die fünf
beim Passwortwechsel, weil eine Löschung nicht zurückgenommen werden kann.

⚠ **Der Deckel sitzt hinter der CSRF-Prüfung**, nicht davor — sonst ließe ein Angreifer
das Kontingent eines fremden Kontos leerlaufen und blockierte dessen Löschung. Am Server
gegengeprüft: Nach sechs Versuchen mit ungültigem Token gehen weiterhin drei echte durch.

⚠ **Verbraucht wird VOR der Prüfung**, anders als bei Registrierung und Wartelisten
(BF-11). Dort ist ein Fehlversuch ein Tippfehler; hier **ist** er der Angriff.

### Der Passwort-Reset verrät nicht mehr, ob eine Adresse existiert (BF-137)

Die Antwort war schon immer identisch — die **Laufzeit** nicht: gemessen 31–36 ms für
eine bekannte gegen 23–24 ms für eine unbekannte Adresse, zwei Bereiche **ohne
Überlappung**. Eine einzige Messung genügte für die Frage „hat diese Person hier ein
Konto?". Beide Zweige halten jetzt eine Mindestdauer; nachgemessen 141–146 gegen
143–145 ms.

⚠ Eine Mindestdauer statt nachgebauter Arbeit: Die Kosten stecken in `flush()` und im
Mail-Dispatch, und beide lassen sich nicht folgenlos nachbauen. Der Preis ist eine
Anfrage, die mindestens 120 ms dauert — bei fünf je Stunde und IP fällt das nicht auf.

### Nebenbei belegt

**AK-07 erstmals geprüft**: Ein Konto mit Passkey gelöscht — danach ist das Konto weg
**und** der Passkey. Im ersten QA-Durchlauf war das „nicht prüfbar".

**BF-138 offen** (*mittel*): Wirft der Mailversand im bekannten Zweig des Resets eine
`RfcComplianceException`, entsteht ein 500er statt der getarnten 302 — und der Reset ist
für dieses Konto unbenutzbar. Am 2026-09-12 auf Produktion geprüft: **0 betroffene
Konten**, niemand ist heute ohne Rückweg. Der ungeschützte Zweig bleibt aber, bis er
geklammert ist.

## [2026.09.11.2] – E-Mail-Prüfung an allen Eingängen (BF-119)

### Drei Formulare prüfen jetzt streng

`PartnerWaitlistType` (B14), `OrganisationWaitlistType` (B15) und `RegistrationType`
(B01) laufen auf `Email::VALIDATION_MODE_STRICT` statt auf dem HTML5-Default. Feature 08
hatte den Befund bereits repariert; für diese drei stand er seit dem 2026-09-05 offen.

Der Default ließ Adressen durch, die `Mime\Address` nach RFC 2822 ablehnt. Weil vor dem
Versand gespeichert wird, blieb nach dem 500er eine Zeile stehen — gemessen 0 → 1.
Am laufenden Server nachgestellt: **422 statt 500**, Bestand unverändert, auf allen drei
Wegen.

⚠ **STRICT ist nicht nur strenger, sondern an einer Stelle großzügiger.** Der
HTML5-Default wies Domains mit Akzent oder Umlaut ab — `jean-luc@télécom.lu` und
`muller@bäckerei.lu` konnten sich **nicht registrieren**. Beide gehen jetzt durch. In
einem Land mit französischen und deutschen Domainnamen ist das kein Randfall.

### Die Adressprüfung wandert vor den `flush()`

In `WaitlistConfirmationService::register()` und `RegistrationController` wird die
Empfängeradresse konstruiert, **bevor** gespeichert wird. Das trennt zwei Fragen, die
dort vermischt waren: „Ist das überhaupt eine Adresse?" gehört davor, „kam die Mail an?"
dahinter.

⚠ **Die Reihenfolge Token → flush → Mail bleibt unangetastet.** Wer sie insgesamt
umdreht, repariert BF-119 und nimmt die Eigenschaft mit, für die sie gewählt wurde —
dass ein Transportfehler die Anmeldung nicht verliert.

⚠ **Diese zweite Hälfte ist über das Formular nicht prüfbar**: Seit die Constraints
strikt prüfen, erreicht eine widrige Adresse den Service nicht mehr. Der Nachweis liegt
deshalb in einem Integrationstest, der den Service direkt ruft. Beide neuen Prüfläufe
wurden durch Rückbau gegengeprüft und wurden rot.

### Nebenbefunde aus drei QA-Durchläufen

B01, B14 und B15 wurden vollständig geprüft (Berichte in `features/`). Zwölf Befunde
sind dabei entstanden, alle *mittel* oder *niedrig*, keiner blockierend — darunter eine
stille Regression seit der Async-Umstellung (BF-124/BF-131: Der Nutzer erfährt von einem
Zustellproblem nichts mehr), ein Prüflauf, der einen Kommentar liest statt Verhalten
(BF-125), und dreimal dieselbe Spec-Drift (BF-126, BF-130, BF-132). Einzelheiten in
`features/befunde.md`.

## [2026.09.11.1] – Sicherheits-Kopfzeilen

### `SecurityHeadersSubscriber` (BF-123)

Bei der Deploy-Nachprüfung zu v2026.09.11 gemessen: Die Produktion lieferte **keine
einzige** Sicherheits-Kopfzeile. Die vollständige Antwort der Startseite führte neun
Kopfzeilen, davon keine zur Sicherheit — kein HSTS, kein `nosniff`, kein
`X-Frame-Options`, keine Referrer- oder Permissions-Policy. Dazu nannte
`x-powered-by: PHP/8.4.25` die genaue Patch-Version des Interpreters.

Vorbestehend und von keinem Feature verursacht: Das FrankenPHP-Image bringt die
Kopfzeilen nicht mit, eine eigene Caddy-Konfiguration gibt es nicht, und kein Prüflauf
hat je danach gesehen.

⚠ **Gesetzt werden sie in PHP, nicht im Webserver.** Der naheliegende Ort wäre die
Caddyfile — dort erreichten sie auch `/build/`. Dagegen stehen drei Dinge: Die
Standard-Caddyfile des Image müsste ersetzt werden, und ein Fehler darin nimmt die Seite
offline (BF-116 ist genau so passiert); `CADDY_SERVER_EXTRA_DIRECTIVES` wäre eine
weitere Variable, die jemand in Coolify von Hand setzt und beim nächsten Umzug vergisst
(siehe `TRUSTED_PROXIES`); und ein Prüflauf kann eine Caddyfile nicht messen, diesen
Subscriber dagegen schon. Praktisch trägt das: Jeder Besucher lädt zuerst ein Dokument,
und HSTS gilt danach für die ganze Herkunft.

⚠ **Die CSP geht als `Content-Security-Policy-Report-Only` hinaus.** Eine scharfe
Richtlinie, die irgendwo zu eng ist, nimmt der Seite nicht die Erreichbarkeit, sondern
das JavaScript — Passkey-Knopf, Wizard und Turbo wären tot, und es sähe nach einem
Frontend-Fehler aus. Die Richtlinie bildet den gemessenen Bestand ab: keine
Inline-`<script>` in `templates/`, aber Inline-`style=` in 23 Dateien, deshalb
`'unsafe-inline'` nur für Stile. Wer sie scharf schaltet, tauscht den Kopfzeilennamen —
nach einem Blick in die Browser-Konsole über mehrere Seiten.

⚠ **Kein `preload`, kein `includeSubDomains`.** Beides ist eine Zusage über Namen, die es
noch nicht gibt, und die Preload-Liste ist praktisch nicht mehr zu verlassen. HSTS wird
nur über HTTPS und nie im Debug-Betrieb gesetzt.

Dazu `expose_php = Off` im Dockerfile. 13 neue Prüfläufe; der funktionale misst an
`/health`, also an einer echten Antwort — der Unit-Test allein bliebe grün, wenn niemand
den Subscriber registriert, und genau das war der Zustand.

## [2026.09.11] – Betreibergesellschaft und Warteschlangen-Wache

### Betreiber ist die DAUMEDIA S.A.R.L.-S

Nach der Eintragung im RCS Luxembourg (B311765, Gründung 27.07.2026, Eintragung
02.09.2026) betreibt die Gesellschaft die Plattform, nicht mehr die Privatperson.
Das Impressum ist damit nach **Art. 5 der Loi du 14 août 2000** vollständig:
Firma, ausgeschriebene Rechtsform, Sitz, Handelsregisternummer, Handelsermächtigung
samt erteilender Behörde und Vertretung.

⚠ **Datenschutzrechtlich hat der Verantwortliche gewechselt** — bis zum 2026-09-05
eine Privatperson, seither die Gesellschaft. Betroffenenrechte richten sich ab jetzt
gegen sie. Ob der Übergang eine gesonderte Information der Betroffenen erfordert,
steht als DS-05 offen; das gehört fachlichem Rat.

⚠ Der Normverweis war an zwei Stellen falsch (`§ 5 TMG / Art. 11`): Das TMG ist seit
Mai 2024 durch das DDG abgelöst, und die einschlägige luxemburgische Norm ist Art. 5,
nicht Art. 11. Der DDG-Verweis steht jetzt **nur in der deutschen Fassung** und als
Hinweis, nicht als Rechtsgrundlage — für eine luxemburgische Gesellschaft gilt das
Herkunftslandprinzip.

⚠ Die frühere Entscheidung, keine Anschrift zu veröffentlichen (VB-03/OF-04), ist
überholt: Art. 5 verlangt sie, und der Sitz steht im RCS ohnehin öffentlich. Die
MwSt-Nummer ist noch nicht vergeben; das Feld bleibt leer und blendet sich von selbst
ein, sobald es gefüllt ist.

### Überwachung der Messenger-Warteschlange (`app:messenger:watch`)

Der Ausfall des Workers war bisher lautlos: Nachrichten stapeln sich in
`messenger_messages`, während die Anwendung weiter „erfolgreich" meldet — keine
Bestätigungsmail, kein Monats-Snapshot, kein Brevo-Abgleich. Ein neuer Befehl misst
das jetzt statt es anzunehmen und meldet per Mail an `app.contact_email`. Er läuft
täglich um 07:20 im Zeitplan `marketing`; Schwelle sind 25 unbearbeitete Nachrichten
oder eine, die seit über 30 Minuten in Zustellung hängt. `--dry-run` prüft, ohne zu
versenden.

⚠ **Der Befehl versendet über `TransportInterface`, nicht über `MailerInterface`.**
Letzterer schiebt jede Mail über den Messenger — die Warnung läge damit in genau der
Warteschlange, vor der sie warnt. Gemessen: Mit `MailerInterface` stieg der Stand von
30 auf 31, und die 31. war die Warnung.

⚠ **Diese Überwachung erkennt keinen vollständigen Stillstand.** Sie läuft im selben
Consumer wie das, was sie beobachtet. Den Totalausfall sieht nur eine Prüfung von
außen; die ist als BE-01 vorbereitet und noch nicht eingerichtet.

### Datenschutzunterlagen nachgezogen

`docs/datenschutz.md` um Verarbeitungsverzeichnis und Auftragsverarbeiter erweitert.
DS-01 bis DS-04 abgearbeitet: Der Brevo-AV-Vertrag liegt geprüft im Repository, der
Hoster ist ermittelt (**Hostinger**, Serverstandort Deutschland — Coolify ist die
Software auf dem Server, nicht der Anbieter), und die anonyme Nachverfolgung in Brevo
ist entschieden. Die verbleibenden Punkte brauchen einen Kontozugang; statt einer
Aufgabenzeile liegen unter `docs/anfragen/` fertig ausformulierte Anfragen bereit.

⚠ Befund bei DS-01b: Ziffer 6.2 des Brevo-DPA macht die Vorabinformation über neue
Unterauftragsverarbeiter davon abhängig, dass man sich „via the dedicated form"
angemeldet hat — das Formular ist im Vertragstext nicht verlinkt und über die
Hilfeseiten nicht auffindbar. Ohne Nachfrage lässt sich das Widerspruchsrecht nicht
ausüben.

## [2026.09.05] – Warteliste für die mobile App

### Warteliste für die mobile App (`/app`, Feature 08)

Eine dritte Warteliste neben Partnern und Organisationen, diesmal für die App.
Wer sich einträgt, wählt **iOS oder Android** — und erfährt dabei ehrlich, wie es
um die jeweilige Plattform steht: Für iPhone und iPad läuft eine
TestFlight-Testfassung, für Android ist nichts gebaut, und es wird auch kein
Termin versprochen. Die Vormerkung ist dort der Bedarfsnachweis, an dem sich
später entscheidet, ob überhaupt angefangen wird.

Der Zugangslink kommt in einer **zweiten** Mail, erst nach dem Bestätigungsklick.
Stünde er schon in der Bestätigungsmail, hätte der Klick keinen Grund mehr — und
wer eine fremde Adresse einträgt, schickte dem Fremden den Beta-Zugang.

Erfasst werden nur Adresse und Plattform. Kein Name, kein Gerätemodell: Was nicht
erfasst ist, kann nicht versehentlich veröffentlicht werden. Nie bestätigte
Vormerkungen werden nach 30 Tagen automatisch gelöscht — und der Lauf hängt an
zwei Wegen, weil auf Produktion schon zweimal ein geplanter Cron ausblieb. Jede
Mail trägt einen Abmeldelink, der den Eintrag löscht statt ihn zu markieren.

Auf `/open` erscheint die Zahl der Vormerkungen erst ab 50 — und dann strukturell:
Darunter steht sie auch nicht im JSON, nicht bloß versteckt im Template.

**Drei Stellen im Bestand mussten mitziehen**, sonst hätte das Feature lautlos nur
halb gewirkt: die Herkunftsauflösung des Marketing-Registers, seine Quellensuche
(ohne sie hätte ein Widerruf die Adresse in Brevo stehen lassen) und die
Zeilennormalisierung der Verwaltungsliste. Dabei fiel auf, dass deren
Quellen-Filter mit Negationen arbeitete: Bei zwei Wartelisten war das äquivalent
zu einem positiven Vergleich, bei dreien hätte `?source=app` weiterhin alle
Partner- und Organisationszeilen mitgeliefert.


### Dokumentiert: Woran man ein fehlendes `TRUSTED_PROXIES` erkennt

Kein Codewechsel — die Konfiguration war korrekt, der Wert fehlte in der Umgebung.
Festgehalten wird das **Symptom**, weil es nicht auf die Ursache zeigt: Der Browser
meldet `Mixed Content … requested an insecure resource 'http://…/de/login'`, Turbo
wirft `TypeError: Failed to fetch`, und der Anmeldeknopf tut nichts. Das sieht nach
einem JavaScript-Problem aus und ist keines.

Von außen nachweisbar mit `curl -sI https://endlech.lu/ | grep -i location` — ein
`http://` im Location-Header heißt, der Wert fehlt. Nachgestellt mit demselben Bild
und nur unterschiedlicher Variable: leer → `http://…`, `private_ranges` →
`https://…`.


### `cache_items`-Migration idempotent

`Version20260902200000` trägt jetzt `CREATE TABLE IF NOT EXISTS`.

⚠ **Die Tabelle hat zwei mögliche Erzeuger** — die Migration und
`DoctrineDbalAdapter`, der sie beim ersten Schreibzugriff selbst anlegt. Läuft der
Worker vor der Migration, existiert die Tabelle danach ohne Eintrag in
`doctrine_migration_versions`, und die Migration scheitert an
`SQLSTATE[42S01] … Table 'cache_items' already exists` — **bei jedem weiteren
Deploy**, bis jemand von Hand eingreift. Beim Umzug auf ein neues Hosting ist genau
diese Reihenfolge der Normalfall, weil der Consumer sofort seinen Merkposten
schreibt. Am 2026-09-02 auf Production eingetreten.

Aufräumen in einer bereits betroffenen Umgebung:
`doctrine:migrations:version 'DoctrineMigrations\Version20260902200000' --add`.

Dabei ist aufgefallen, dass der Abschnitt „Zeitpläne statt System-Cron" beim
Umschreiben des Deployment-Kapitels aus `CLAUDE.md` verschwunden war — er lag
zwischen den beiden ersetzten Überschriften und ging beim Blockersatz mit. Ein
Verweis weiter oben in der Datei zeigte seither ins Leere, und damit fehlten die
Fallstricke zum Zwischenspeichern des Schedule-Objekts, zu den zwei getrennten
Zeitplänen und zu `provider: ~` im Testblock. Wiederhergestellt.

### `app` als letztes Stage — ein leeres Build-Target baute den Worker

⚠ **Ohne `--target` baut Docker das LETZTE Stage einer Datei.** Seit `worker` am
Ende stand, lieferte `docker build .` — und ein leer gelassenes „Docker build stage
target" in Coolify — den Messenger-Consumer statt der Anwendung. Der Container war
dabei kerngesund und meldete `healthy`; er servierte nur kein HTTP, und der Proxy
davor antwortete mit **502 Bad Gateway**.

Am 2026-09-02 auf Production eingetreten, rund eine Stunde Ausfall. Die Fehlersuche
lief lange in die falsche Richtung, weil alle Deploy-Protokolle grün waren und der
Healthcheck des Containers korrekt `healthy` meldete — er prüfte ja den Worker, und
der lief.

Die Datei endet jetzt auf `FROM runtime AS app`, einen reinen Alias. Damit liefert
der Standardfall wieder die Anwendung; der Worker wird ausdrücklich mit
`--target worker` angefordert. Wer ein neues Stage anlegt, hängt es nicht dahinter.


### `wget` im Image — Coolifys Healthcheck ignoriert den des Dockerfiles

Coolify liest die `HEALTHCHECK`-Anweisung des Bildes **nicht**, sondern setzt beim
Ausrollen einen eigenen auf `GET /health` und ruft darin `wget` auf. Im
FrankenPHP-Image liegt `curl`, aber kein `wget` — die Prüfung scheiterte deshalb
zehnmal mit „/bin/sh: 1: wget: not found", der frische Container galt als krank, und
Coolify rollte auf den alten zurück.

⚠ **Der verworfene Container arbeitete einwandfrei.** Im selben Protokoll steht
`[OK] Consuming messages from transports "async, scheduler_metrics, scheduler_marketing"`.
Ein Deploy, der ohne erkennbaren Anwendungsfehler zurückrollt, ist genau die Sorte
Fehler, die man an der falschen Stelle sucht.

⚠ **Für die Worker-Ressource reicht das nicht.** Dort gehört Coolifys Healthcheck in
der Oberfläche abgeschaltet: Der Prozess serviert kein HTTP, also schlägt jede
HTTP-Prüfung fehl, gleich welches Programm sie benutzt.

⚠ **Und dann nicht `HEALTHCHECK NONE` setzen** — die naheliegende Antwort, die den
nächsten Deploy killt. Sobald Coolifys eigene Prüfung aus ist, fällt es auf die des
Bildes zurück und fragt `docker inspect '{{json .State.Health.Status}}'` ab; ein
Container mit `NONE` hat kein `.State.Health`, und der Deploy bricht ab mit
„template parsing error: map has no entry for key \"Health\"". Der worker-Stage bringt
deshalb einen eigenen, passenden Healthcheck mit: Er liest `/proc/1/cmdline` und
prüft, ob PID 1 noch der Consumer ist — ohne Zusatzpaket, und der Prüfprozess kann
sich nicht selbst finden. Nachgestellt: „healthy" nach 10 Sekunden, Exit-Code 1 bei
einem fremden PID-1-Prozess.


### Cloudways abgelöst: Coolify ist der einzige Auslieferungsweg

`.github/workflows/cd.yml` und `.github/deploy.sh` sind entfernt. Ein Merge nach
`master` bleibt der Deploy, aber Coolify baut jetzt aus dem `Dockerfile` und tauscht
den Container, statt dass ein Runner per SSH einen Arbeitsbaum umschreibt.

⚠ **Ein Workflow, der grün meldet ohne etwas zu bewirken, ist schlimmer als keiner.**
Genau das wäre `cd.yml` geworden: Er hätte bei jedem Push auf `master` weiter gegen
einen Server deployt, der nichts mehr ausliefert.

**Was der Wechsel mitgenommen hat — und was an seine Stelle tritt:**

| entfallen | Ersatz |
|---|---|
| `verify-assets` prüfte `public/build` gegen die Quellen | Der `assets`-Stage baut sie im Image aus dem Quelltext |
| `deploy.sh` führte die Migrationen aus | **Post-Deployment-Command in Coolify** |
| Wartungsseite gegen das ENDLECH-5-Fenster | Entfällt — ein Container-Tausch hat kein solches Fenster |
| Cron für `messenger:consume` | Die Worker-Ressource (`--target worker`) |

⚠ **Die Migration ist der Punkt, an dem der Wechsel am ehesten weh tut.** Vorher lief
sie bei jedem Deploy automatisch mit; jetzt ist sie eine Zeile in einem Coolify-Feld,
die jemand gesetzt haben muss. Ein Deploy mit neuer Entity und ohne Migration meldet
grün und wirft danach bei jeder betroffenen Seite einen 500er.

Die Wartungsseite in `public/index.php` bleibt als **Handschalter**
(`touch var/maintenance`) — sie kostet ein `file_exists` je Anfrage und ist der
einzige Weg, die Seite ohne Deploy stillzulegen.

Historische Einträge in `CHANGELOG.md` und `features/` behalten die alten Namen und
Abläufe: Sie beschreiben, was damals galt. Das Datum des Wechsels steht in
`CLAUDE.md`, damit sie auflösbar bleiben.


### Worker-Stage im Dockerfile

`FROM runtime AS worker` — in Coolify eine zweite Ressource aus demselben Dockerfile
über „Docker build stage target: worker". Erbt Code, Erweiterungen und Rechte,
tauscht nur den Startbefehl gegen den Messenger-Consumer.

⚠ **`pcntl` fehlt im FrankenPHP-Image.** Ohne die Erweiterung fängt
`messenger:consume` kein SIGTERM ab. Gemessen mit `docker stop`: mit `pcntl` endet
der Worker in 0 Sekunden und protokolliert „Received signal 15 → Stopping worker";
ohne sie mit **Exit-Code 137**, also durch SIGKILL — mitten in einer Nachricht, die
danach erst nach einer Stunde `redeliver_timeout` zurückkommt. Die Erweiterung steht
deshalb im worker-Stage, nicht im base-Stage: Der Webserver braucht sie nie.

⚠ **`HEALTHCHECK NONE`**, sonst prüft der geerbte Healthcheck einen Webserver, den
dieser Container nie startet — und der Orchestrator startet ihn im Kreis neu.

⚠ **`--time-limit=3600` setzt eine Neustart-Regel voraus.** Ohne sie ist der Worker
nach einer Stunde weg und kommt nicht zurück.

⚠ **App und Worker brauchen dasselbe `APP_SECRET`.** `RunCommandMessage` wird beim
Serialisieren signiert, und der Schlüssel ist `kernel.secret`. Mit abweichendem Wert
bricht `messenger:failed:show` mit „Invalid signature" ab — ausgerechnet der Befehl,
den man aufruft, wenn schon etwas schiefging.


### Zeitpläne statt System-Cron

Beide wiederkehrenden Aufgaben laufen über Symfonys Scheduler (`src/Scheduler/`)
statt über zwei Cron-Einträge auf Cloudways: der Monatslauf der Open-Startup-Kennzahlen
(`15 3 1 * *`) und der Brevo-Kontaktabgleich (`*/5 * * * *`). Angetrieben von einem
einzigen Consumer, der zugleich den Mailversand abarbeitet:

```
php bin/console messenger:consume async scheduler_metrics scheduler_marketing \
    --time-limit=3600 --memory-limit=192M --env=prod
```

⚠ **`getSchedule()` muss das Schedule-Objekt zwischenspeichern.** Ohne `??=` entsteht
bei jedem Aufruf ein neues Sperrobjekt auf derselben Ressource, das zweite `acquire()`
scheitert am `flock` des ersten, und der Generator liefert **schweigend nichts**.
Gemessen: 220 Sekunden Consumer über einen fälligen Takt, null Nachrichten — bei
einem `debug:scheduler`, das vollkommen richtig aussah.

⚠ **Zwei Zeitpläne statt einem**, weil das Nachholen am Zeitplan hängt und nicht am
einzelnen Eintrag. Der Monatslauf holt **jeden** verpassten Termin nach; das rettet den
Fall, für den Nachholen da ist: ein Deploy oder Neustart genau um 03:15 am Ersten.
⚠ Es holt **keine vergangenen Monate zurück** — `MetricSnapshotService::capture()`
nimmt immer den Vormonat *relativ zum Laufzeitpunkt*, und ein bereits vorhandener
Monat bleibt unangetastet. Steht der Consumer über einen Monatswechsel hinaus, bleibt
die Lücke; sie ließe sich ohnehin nur mit heutigen Zahlen unter altem Datum füllen. Der
Fünf-Minuten-Takt holt **genau einen** Durchgang nach — drei Tage Ausfall wären sonst
864 Läufe hintereinander, von denen 863 ein leeres Auftragsbuch vorfänden.

⚠ **Der Merkposten liegt in der Datenbank** (Pool `cache.scheduler`, Tabelle
`cache_items`, Migration `Version20260902200000`). Ein Pool unter `var/cache` überlebt
`cache:clear` nicht, und das läuft bei jedem Deploy — ein Monatslauf, der in dieses
Fenster fiel, wäre ohne Fehlermeldung verloren.

Neu: `symfony/lock`. Sperren auf zwei Ebenen — je Zeitplan gegen doppelte Erzeugung
durch mehrere Consumer, dazu `LockableTrait` in beiden Befehlen gegen überlappende
Ausführung. Die Befehle bleiben unverändert von Hand aufrufbar; an Name, Argumenten
und Optionen ändert sich nichts.

`tests/Unit/Scheduler/CatchUpBehaviourTest.php` misst das Nachholverhalten mit einer
gestellten Uhr, statt es zu behaupten.


### Branches umbenannt: `dev` → `main`, `production` → `master`

Umbenannt über GitHubs Branch-Rename, damit offene Verweise und der Default-Branch
mitwandern. Mitgezogen wurden die beiden Stellen, die den Namen tatsächlich
auswerten — `.github/workflows/cd.yml` (`branches: [master]`) und
`.github/deploy.sh` (`DEPLOY_BRANCH`) — dazu die Beschreibungen in `README.md` und
`CLAUDE.md`.

⚠ **`master` ist hier der Produktionszweig, `main` der Entwicklungszweig** — umgekehrt
zur verbreiteten Lesart, in der `master` nur der alte Name für `main` ist. Wer die
beiden verwechselt, deployt aus Versehen oder gar nicht.

Historische Einträge in `CHANGELOG.md` und `features/index.md` behalten die alten
Namen: Sie beschreiben, was damals galt. Das Datum der Umbenennung steht in
`CLAUDE.md`, damit sie auflösbar bleiben.


## [2026.09.02] – Container-Image für Coolify

**`Dockerfile` und `.dockerignore` im Repo-Root.** Ein produktionstaugliches Image auf
Basis von `dunglas/frankenphp:1-php8.4`, in drei Stufen: Composer-Abhängigkeiten,
Encore-Assets, schlanke Laufzeit. Der bestehende Weg über `.github/deploy.sh` nach
Cloudways bleibt unangetastet — das Image ist ein zweiter Weg, kein Ersatz.

Kein FrankenPHP-Worker-Modus in dieser Fassung: Der klassische Request-pro-Prozess ist
langsamer, verzeiht aber Zustandslecks, die ein Worker gnadenlos aufdeckt.

⚠ **PHP 8.4, nicht 8.3.** `composer.json` verlangt `>=8.4`; ein 8.3-Image scheitert
schon an `composer install`.

⚠ **`zip` gehört in den Build-Stage, nicht in die Laufzeit.** Ohne die Erweiterung
bricht Composer mit „The zip extension and unzip/7z commands are both missing" ab. Die
Anwendung selbst braucht sie nie (`ext-zip` steht in `require-dev`).

⚠ **`vendor/symfony/ux-turbo` muss VOR `npm ci` im Node-Stage liegen.** `package.json`
führt `"@symfony/ux-turbo": "file:vendor/symfony/ux-turbo/assets"` — eine
Datei-Abhängigkeit in den Composer-Bestand hinein. Derselbe Fallstrick wie im
`verify-assets`-Job der GitHub-Action, hier zum zweiten Mal.

⚠ **`assets/`, `templates/` und `src/` müssen im Node-Stage vollständig vorliegen.**
`assets/styles/app.css` deklariert sie als `@source`; fehlt eines, liefert Tailwind ein
nahezu leeres Stylesheet aus — **ohne** dass der Build fehlschlägt. Gegenprobe: Das im
Image gebaute CSS ist byte-identisch mit dem committeten Stand (`app.506cce9d.css`).

⚠ **`public/build` steht in der `.dockerignore`.** Der Node-Stage baut es neu, und `COPY`
löscht nichts — läge der committete Stand mit im Kontext, blieben die alten gehashten
Dateien für immer im Image liegen.

⚠ **`--no-scripts` beim `composer install` ist Pflicht.** Die `auto-scripts` in
`composer.json` rufen `importmap:install`, aber `symfony/asset-mapper` ist in diesem
Projekt gar nicht installiert (`importmap.php` ist eine Altlast aus dem Skeleton).
`assets:install` und `cache:warmup` laufen deshalb als eigene Schritte — ersteres, weil
die Swagger-UI unter `/api/docs` aus `public/bundles/` lädt.

### Neu: `/health`

Sprachfreie Lebendigkeitsprüfung für Docker, Coolify und Load Balancer, mit eigenem
Loader-Block in `config/routes.yaml`.

⚠ **Ohne den eigenen Block hinge der Endpunkt unter `/{_locale}`** und `/health` wäre
ein 302er auf `/lb/health` — jeder Orchestrator, der Weiterleitungen nicht verfolgt,
hielte den Container für krank.

⚠ **Bewusst ohne Datenbankabfrage.** Der Endpunkt beantwortet „läuft der PHP-Prozess",
nicht „ist das Gesamtsystem gesund". Hinge er an der Datenbank, nähme ein kurzer Ausfall
dort den Container mit — und der Neustart hülfe nicht, weil die Ursache außerhalb liegt.

### Behoben: Sitzung für jeden Aufruf des Healthchecks

`LocaleSubscriber` startete für **jeden** Request eine Sitzung. Bei einem Healthcheck im
30-Sekunden-Takt sind das rund 100 000 Dateien im Jahr, die niemand je liest. Die Route
trägt jetzt `stateless: true`, und der Sprachwähler steigt bei solchen Routen aus, bevor
er die Sitzung anfasst.

### Behoben: ein Rate-Limit-Deckel für alle Besucher hinter einem Proxy

**`framework.trusted_proxies` fehlte.** Hinter einem Reverse Proxy — Coolify, Traefik,
Cloudflare — ist `Request::getClientIp()` die Adresse des Proxys, für jeden Besucher
dieselbe. Damit teilten sich sämtliche IP-basierten Limiter dieses Projekts
(Registrierung, Anmeldung, Passkey-Challenge, Adressänderung, API-Einreichung, beide
Wartelisten) **einen einzigen Deckel**: Der erste Angreifer sperrt die gesamte
Nutzerschaft aus und kommt selbst mit einem Proxy-Wechsel daran vorbei. Zusätzlich
erkennt Symfony ohne die Zeile hinter TLS-Terminierung das Schema nicht — erzeugte URLs
stünden auf `http://`.

Neue Umgebungsvariable `TRUSTED_PROXIES`, leer als Vorgabe: Ohne Wert verhält sich die
Anwendung wie bisher. Auf Cloudways bleibt sie leer, in Coolify gehört
`private_ranges` hinein.


## [2026.08.31] – Roadmap und Changelog

**Zwei öffentliche Leseseiten** unter `/roadmap` und `/changelog`. Die Roadmap zeigt in
drei Spalten (In Arbeit · Geplant · Angedacht), woran gearbeitet wird, dazu den Block
„Bewusst nicht gebaut"; der Changelog zeigt je Release einen verständlichen Text, nach
Jahren gruppiert.

Von außen war bisher nicht erkennbar, ob an der Plattform noch gearbeitet wird: Der
Changelog lag nur als Datei im Repository, die Roadmap als Tabelle im PRD. Die einzige
öffentlich sichtbare Statusanzeige war das externe Board, das Feature 06 abgeschaltet hat.

### Keine Termine, dafür Begründungen

⚠ **An keinem Roadmap-Eintrag steht ein Datum** — und das ist strukturell abgesichert:
`RoadmapItem` hat kein Datumsfeld. Was es nicht gibt, kann kein Template versehentlich
rendern. Ein gerissener Termin kostet mehr Glaubwürdigkeit, als eine Zahl einbringt.

⚠ **Der Begründungssatz gehört zum Wertobjekt.** `RoadmapCatalogueTest` verlangt ihn in
vier Sprachen; ein Vorhaben ohne Begründung erreicht die Produktion nicht.

### Wie es gebaut ist

Keine Entity, keine Migration — Struktur als unveränderliche Wertobjekte unter
`App\Roadmap\`, Texte in den eigenen Domains `roadmap` und `changelog`. Aufbau wie
Feature 03 und 05.

⚠ **`ReleaseVisibility` ist dreiwertig** (`SHOWN`/`SUMMARISED`/`SILENT`), nicht `bool`.
Der Entwurf sah ein `public: bool` vor; das trägt die Sammelzeile für die Aufbauphase
nicht. Ein Feld mit zwei Bedeutungen ist genau das Muster, das BF-89 teuer bezahlt hat.

⚠ **Die Community-Ideen werden live abgefragt, nicht kopiert.** Nur so kann eine im Board
zurückgezogene Idee nicht auf der Roadmap stehen bleiben. Höchstens zehn — **die Grenze
steht in der Abfrage**, nicht in der Darstellung. Deshalb bewusst **kein Rate Limit**:
Ein Deckel auf einer rein lesenden Seite träfe Besucher statt Angreifer.

⚠ **`RoadmapCacheListener` hängt auch an `User::postRemove`.** Beim Löschen eines Kontos
fallen die Stimmen über die Fremdschlüssel-Kaskade in der Datenbank weg; Doctrine feuert
dafür kein `BoardVote`-Ereignis.

### Was sich außerhalb des Features ändert

- **Die Release-Checkliste hat jetzt fünf Punkte.** Der neue ist der einzige, den ein
  Prüflauf erzwingt: `ChangelogCompletenessTest` verlangt für jede Version aus dieser
  Datei einen öffentlichen Eintrag **oder** einen ausdrücklichen Vermerk „still".
- `BoardIdeaRepository` bekommt zwei Abfragemethoden; Feature 06 bleibt unberührt.
- Die Fußzeile führt Roadmap und Changelog in Spalte 4 — Spalte 2 trägt bereits elf
  Einträge.
- Neuer Cache-Pool `cache.roadmap`, zwei sprachfreie Kurzlinks `/roadmap` und
  `/changelog`.

### Bekannte Lücken

Zwei Kriterien fallen an Altlasten der App-Hülle durch, die **jede** Seite betreffen: Die
Fußzeile überschreibt ihre Spalten mit `<h4>` (Überschriftenkette springt von h2 auf h4),
und der `hreflang`-Block spiegelt die Abfragezeichenfolge. Beide sind als BF-109 und
BF-110 vermerkt.


## [2026.08.30.2] – Community Feedback Board

**Ein öffentliches Ideen-Board zur Plattform** unter `/community/ideen`. Angemeldete
reichen einen Vorschlag ein, das Team gibt ihn frei, alle können ihn lesen, Angemeldete
stimmen zu, und jede Idee trägt einen Status samt öffentlicher Antwort — auch dann, wenn
die Antwort „nein" lautet.

Der Anlass ist eine Lücke, die sich erst beim Nachzählen zeigt: Es gab zwei Rückmeldewege,
und **beide waren einseitig**. Das Meldeformular auf `/barrierefreiheit` nimmt Barrieren
der Website entgegen, ohne dass der Melder je erfährt, was daraus wurde; der Wizard
`/community/suggest` meldet neue Restaurants. Wer sich etwas am *Produkt* wünschte, hatte
keine Adresse dafür.

### Der Fußzeilenverweis zeigt aufs eigene Board

⚠ „Feedback & Ideen" führte bisher auf `endlech.userjot.com` — ein extern gehostetes Board
mit sieben Einträgen, alle vom Betreiber selbst, alle mit null Stimmen. Der Verweis ist
**ersetzt, nicht ergänzt**: Zwei Adressen für dieselbe Frage teilen Nutzer und Stimmen, und
das eigene Board wäre von Anfang an halb leer. Die dort noch nicht erfassten Vorhaben —
**Chat-Widget** und **KI-Filter** — stehen jetzt in der Roadmap des PRD.

### Wie es gebaut ist

Zwei Tabellen (`board_idea`, `board_vote`), ein Enum, zwei Controller, fünf Dienste, ein
Aufräumbefehl. **Keine neue Abhängigkeit.**

⚠ **Die Sichtbarkeit hängt an `published_at`, nicht am Status.** Die fünf Status
beschreiben eine *öffentliche* Idee; „wartet auf Freigabe" ist eine andere Achse.
Vermischt könnte ein Statuswechsel eine veröffentlichte Idee vom Netz nehmen.

⚠ **Zustimmungen werden gezählt, nicht mitgeführt.** Ein Zählerfeld liefe auseinander,
sobald die Fremdschlüssel-Kaskade beim Kontolöschen Stimmen entfernt — das geschieht in der
Datenbank, am Anwendungscode vorbei.

⚠ **Eine Ablehnung ist ohne öffentliche Begründung technisch nicht auslösbar**, und
abgelehnte Ideen bleiben stehen. Ohne beides gilt Produktprinzip 2 („Lücken werden gezeigt,
nicht versteckt") nur so lange, wie es dem Betreiber gelegen kommt.

⚠ **Der Aufräumlauf hängt an keinem neuen Cron.** Nie freigegebene Einreichungen
verschwinden nach zwölf Monaten — über `app:board:cleanup` **und** täglich beim Öffnen der
Moderationsschlange. Auf Produktion fehlen von drei geplanten Läufen zwei; eine Frist, die
davon abhinge, wäre keine.

### Was sich außerhalb des Features ändert

- **Datenexport und Kontolöschung** (Feature `01`) nehmen Ideen und Zustimmungen mit.
  Veröffentlichte Ideen bleiben stehen, der Verfasserbezug wird `NULL`; wartende
  verschwinden mit dem Konto.
- **`AdminStatsService` hat ein fünftes Konstruktorargument** — jeder Aufrufer muss
  mitziehen.
- **`docs/datenschutz.md` führt die Datenschutzstufe jetzt als bestätigt (B)** statt als
  Annahme, mit der Bedingung, unter der sie kippt. Das gilt projektweit.

### Vier Prüfdurchläufe, sieben Befunde

81 von 82 Kriterien belegt, **816 Tests grün**. Behoben: BF-101 (Deckel-Meldung ohne
Wartezeit), BF-102 (falscher Vorgang in der Meldung), BF-104 (Tap-Target 18 px hoch),
BF-105 (veralteter Asset-Build — hätte `verify-assets` blockiert), BF-106 (ein Titel aus
einem langen Wort sprengte das Board um 1089 px), BF-107 (kurze Titel ergaben ein 36 px
breites Ziel).

⚠ **Zwei davon fand erst der Browser, kein Prüflauf.** Und BF-105 hätte den Deploy
blockiert: Tailwind scannt in diesem Projekt `templates/` — **ein Twig-Template ist eine
Asset-Änderung.** Die Regel in `CLAUDE.md` nennt bislang nur `assets/`.

### App-Hülle · Favicon

`/favicon.ico` fehlte — und Browser fragen die Adresse beim ersten Besuch **von sich aus**
an, auch ohne Deklaration. Auf jeder Seite stand dadurch ein 404 in der Konsole; bei der
Nachprüfung von v2026.08.30.1 aufgefallen. Die Datei liegt jetzt im Wurzelverzeichnis
(16, 32 und 48 Punkte in einer Datei, erzeugt aus `icons/icon-192.png`) und ist zusätzlich
im Kopfbereich deklariert, damit der Browser nicht raten muss.

⚠ `/apple-touch-icon.png` antwortet weiterhin mit 404 und bleibt es: iOS nimmt die im
Kopfbereich deklarierten `apple-touch-icon`-Verweise, die es seit der PWA gibt. Die Adresse
im Wurzelverzeichnis ist nur der Rückfall für Clients ohne HTML — sie zu bedienen hieße,
dieselbe Datei zweimal auszuliefern.

## [2026.08.30.1] – Presse-Kurzlink repariert

Nachtrag desselben Tages, ausgelöst durch die Nachprüfung des vorherigen Releases:
**Der sprachfreie Kurzlink `/presse` lief in eine endlose Weiterleitungsschleife.**

Ursache war eine Namensgleichheit, die es nur unter Apache gibt: Das neue Verzeichnis
`public/presse/` hieß wie die Route. `mod_dir` schickte jeden Aufruf von `/presse`
**dauerhaft (301)** auf `/presse/`, Symfonys Trailing-Slash-Regel schickte zurück. Lokal
war nichts zu sehen — der Entwicklungsserver hat kein `mod_dir` und liefert Dateien
selbst aus.

Zwei Teile:

- Das Verzeichnis heißt jetzt **`public/presse-kit/`**.
- **Eine einzige Route matcht `/presse` und `/presse/` exakt** (`{trailing_slash}`).
  Ohne diesen Teil wäre die Schleife nur für neue Besucher gelöst: Der 301er von
  `mod_dir` steht dauerhaft in den Browsern derer, die die kaputte Adresse geöffnet
  haben. Zwei getrennte Routen genügen nicht — die zuerst definierte zieht ihre
  Slash-Regel, bevor die zweite geprüft wird.

⚠ **Die alte Download-Adresse `/presse/presse-kit-endlech-lu.zip` ist damit 404.** Sie war
rund eine halbe Stunde öffentlich erreichbar.

Neu: `RouteDirectoryCollisionTest` prüft **die Ursache statt des Verhaltens** — kein
Verzeichnis unter `public/` darf so heißen wie eine Route. Das Verhalten selbst ist lokal
nicht prüfbar, und genau deshalb haben drei QA-Durchläufe und ein grüner CI-Lauf den
Fehler nicht gesehen.

## [2026.08.30] – Presse-Kit und Marketing-Kontakte

### App-Hülle · Kontaktadresse in der Fußzeile (2026-08-30)

Die Fußzeile nennt `support@endlech.lu` statt `info@endlech.lu` — damit dieselbe Adresse
wie der Pressekontakt. Unverändert bleiben zwei Stellen mit eigenem Zweck: der
Kontaktweg im Impressum und der zugesagte Rückmeldeweg der Barrierefreiheitserklärung.
Ebenfalls unverändert `CONTACT_EMAIL` — das ist der interne Empfänger der Team-Mail bei
bestätigten Wartelisten-Anmeldungen, keine angezeigte Adresse.

### Feature 05 · Presse-Kit (2026-08-30)

Unter `/presse` steht jetzt alles, was für einen Beitrag über Endlech.lu nötig ist:
freigegebene Beschreibungstexte in drei Längen, ein Faktenblatt mit den Livezahlen der
Transparenzseite, ein Materialpaket zum Herunterladen, Porträt und Kurzvita, zwei
freigegebene Zitate und ein Pressekontakt. In allen vier Sprachen, ohne Rückfrage nutzbar.

**Keine Entity, keine Migration.** Struktur als unveränderliche Wertobjekte unter
`App\Press\`, Texte in der eigenen Übersetzungsdomain `press`, Zahlen aus derselben
Quelle wie `/open` — dasselbe Muster wie die Vergleichsseiten (Feature 03).

**Die Betreiberangaben stehen als Parameter, nicht im Katalog.** Sie erscheinen auf zwei
Seiten zugleich — Faktenblatt und Impressum —, und vier Katalogeinträge wären vier
Stellen, an denen eine Angabe auseinanderläuft; `CatalogueCompletenessTest` prüft
Vollständigkeit, nicht Gleichheit. Damit trägt `/legal` erstmals einen Namen und einen
presserechtlich Verantwortlichen.

⚠ **Eine Anschrift wird bewusst nicht veröffentlicht.** Erreichbar ist der Betreiber über
den Pressekontakt; die Zeile „Anschrift" entfällt, statt eine Mailadresse unter dieser
Überschrift zu führen. Kommt später eine c/o- oder Postfachadresse, erscheint sie ohne
Codeänderung wieder.

⚠ **Die Angabe zur Behinderung steht in genau einem Katalogschlüssel** (`person.bio`).
Ein Prüflauf hält fest, dass kein anderer Schlüssel der Domain sie enthält — damit ist ihr
Widerruf eine Textstelle und keine Suche über vier Kataloge.

⚠ **Das Paket ist eine committete Datei**, erzeugt von `app:press:package` (`make
press-kit`), nicht zur Laufzeit gepackt. Ein Prüflauf öffnet die Datei und vergleicht
ihren Inhalt mit der Materialliste; wer eine Datei austauscht und den Befehl nicht neu
laufen lässt, bekommt einen roten Lauf statt eines veralteten Downloads. Dafür steht
`ext-zip` in `require-dev` **und** in der CI-Extension-Liste.

⚠ **Wer eine Datei in `public/presse/` ersetzt, erhöht `CACHE_VERSION` in `public/sw.js`.**
Der Service Worker liefert Bilder cache-first aus; sonst sähe ein wiederkehrender Besucher
die alte Vorschau neben dem neuen Paket — und kein Prüflauf sieht das, weil es im Browser
passiert.

**Die vier Markendateien sind nachgezeichnet, nicht nachgebaut:** `public/images/logo.png`
mit potrace in zwei Durchgängen (Silhouette über den Alphakanal, Glyphe über die weißen
Bildpunkte), Abweichung gegen das Original gemessen — **0,244 %**, also nur
Kantenglättung. ⚠ Der Schriftzug in den beiden Wort-Bildmarken ist `<text>` und noch nicht
in Pfade umgewandelt.

Neu: `/presse` und der sprachfreie Kurzlink, ein Verweisblock auf `/about`, ein
Fußzeilen-Eintrag, `app:press:package`, `make press-kit`, zehn Prüfläufe.


### Feature 04 · Marketing-Kontakte in Brevo (2026-08-30)

Wer sich auf einer Warteliste einträgt oder ein Konto anlegt, kann zusätzlich
einwilligen, Neuigkeiten zu erhalten. Diese Adressen stehen danach als Kontakte in
Brevo — nach Sprache und Zielgruppe getrennt, sodass sich eine Kampagne verschicken
lässt, ohne eine Liste von Hand zusammenzustellen. Anlass ist Risiko 4 im PRD: „Wer
sich im August einträgt und im Februar noch nichts gehört hat, ist als Interessent
verloren."

**Kein Anfrage-Ablauf spricht mit Brevo.** Die Einwilligung erzeugt eine Zeile im
Auftragsbuch `marketing_contact`; der Konsolenbefehl `app:marketing:sync` trägt sie
hinaus. Grund ist BF-48 — Production läuft mit `sync://` und ohne Worker, eine
„asynchrone" Messenger-Nachricht liefe dort synchron im Request und hinge jede
Anmeldung an der Erreichbarkeit eines fremden Dienstes.

⚠ **Das Auftragsbuch hat bewusst keinen Fremdschlüssel.** Ein Widerruf löscht den
Wartelisten-Eintrag; hinge der Löschauftrag an ihm, verschwände er mit seiner Quelle
und die Adresse bliebe für immer bei Brevo stehen. Der Auftrag muss die Löschung
seiner Quelle überleben.

⚠ **Die Freitextnachricht geht nicht mit.** Auf einer Barrierefreiheitsplattform kann
dort eine Gesundheitsangabe stehen und damit eine besondere Kategorie nach Art. 9
DSGVO. Was das Auftragsbuch nicht führt, kann nicht abfließen.

⚠ **`self_confirmed_at` trennt den eingelösten Double-Opt-In vom Verwaltungs-Backfill.**
`confirmed_at` wird an zwei Stellen gesetzt und kann die beiden Fälle nicht
unterscheiden — über diese Zweideutigkeit gelangte eine nie bestätigte Adresse nach
Brevo (BF-83/BF-89). Alles, was eine belegte Adresse voraussetzt, fragt jetzt
`hasSelfConfirmed()`.

⚠ **`confirm()` setzt den Status nur noch aus `PENDING` heraus** (BF-91). Ein
fortgeschrittener Vertriebsstand ist die jüngere Information; vorher warf eine späte
Bestätigung einen gewonnenen Kunden auf „bestätigt" zurück — bis hinein in das
`FUNNEL_STATUS`-Attribut bei Brevo.

**Neu:** Entity `MarketingContact`, Enums `MarketingOrigin` und `MarketingSyncState`,
Namensraum `App\Marketing\` (Registry, Sync-Dienst, Payload-Abbildung, Brevo-Client),
sprachfreier Webhook `POST /marketing/brevo/webhook` mit Bearer-Absicherung und
eigenem Limiter, die Befehle `app:marketing:sync` und `app:marketing:import`
(Trockenlauf ist der Vorgabefall), Einwilligungsfeld in drei Formularen, Sync-Spalte
in der Wartelisten-Verwaltung, `docs/datenschutz.md`.

**Migrationen:** `Version20260829120000` (Auftragsbuch + `marketing_consent_at`),
`Version20260829170000` (`self_confirmed_at`).

⚠ **Vor dem ersten echten Lauf** müssen der AV-Vertrag mit Brevo datiert (BF-88, hängt
an OF-01) und `BREVO_API_KEY`, `BREVO_LIST_ID`, `BREVO_WEBHOOK_TOKEN` auf dem Server
gesetzt sein. Ohne Schlüssel ist die Funktion still aus — die Einwilligungen sammeln
sich im Auftragsbuch und gehen beim ersten Lauf mit.

## [2026.08.29.1] – Deploy-Fenster, Passkey-Fehlerseite und Worker-Sperre

Drei Nachträge zum Release desselben Tages, alle am Rand des Deploys: Das
Auslieferungsfenster liefert keine 500er mehr, ein Passkey-Submit ohne Assertion
endet nicht mehr in einer nackten Fehlerseite, und der künftige Messenger-Worker
kann den Arbeitsbaum nicht mehr mitten im Wechsel erwischen.

### Deploy hält den Messenger-Worker an, bevor der Arbeitsbaum wechselt (2026-08-29)

Vorbereitung für die Umstellung von `MESSENGER_TRANSPORT_DSN=sync://` auf die
Doctrine-Queue. **Die Umstellung selbst ist nicht Teil dieser Änderung** — solange
die Zeile in der `.env.local` auf dem Server steht, ändert sich am Verhalten nichts.

Ein Worker, der während `git reset` läuft, trifft auf halb neue Dateien: derselbe
gemischte Zustand aus ENDLECH-5, nur im Hintergrund und ohne Wartungsseite davor.
`deploy.sh` nimmt sich deshalb vor dem Reset `var/worker.lock` per `flock` und hält
die Sperre bis zum Skriptende — ein laufender Worker wird abgewartet (bis 90 s),
jeder Cron-Start während des Deploys springt per `flock -n` ab.

Der Worker läuft künftig als Cron mit `--time-limit=55` statt unter Supervisor. Damit
löst er sich jede Minute selbst ab und startet nach einem Deploy von allein mit neuem
Code — der `pkill`-Kommentarblock in `deploy.sh` entfällt ersatzlos, und mit ihm die
Fußangel, dass auf derselben Maschine ein `messenger:consume` einer fremden
Application unter anderem Systembenutzer läuft.

Die Sperrdatei wird **lesend** geöffnet (`exec 9<`), weil `flock` unabhängig vom
Zugriffsmodus sperrt: Cloudways legt Panel-Cronjobs unter dem Master-Benutzer an,
der Deploy läuft als Application-User, und die Datei gehört damit einem von beiden.
Mit `9>` scheiterte der Deploy an genau dem. Existiert die Datei nicht, überspringt
das Skript den Block — der aktuelle Zustand bleibt unberührt.

Nicht gelöst und in `CLAUDE.md` vermerkt: Läuft der Cron als Master, schreibt er
`var/log` und `var/cache` mit fremdem Eigentümer voll, bis PHP-FPM dort auf
„Permission denied" läuft. Der Job gehört unter denselben Benutzer wie PHP-FPM.

### Ein Passkey-Submit ohne Assertion endet nicht mehr in einer Fehlerseite (2026-08-29)

Sentry `ENDLECH-6`: `BadRequestHttpException: The key "_username" must be a string,
"NULL" given.` bei einem POST auf `/de/login`.

Die Login-Seite führt zwei Formulare — das Passkey-Formular kennt weder `_username`
noch `_password`. `PasskeyAuthenticator::supports()` prüfte auf einen **gefüllten**
`_assertion`-Wert. War er leer (Ceremony ohne Ergebnis), beanspruchte der Passkey-Weg
den Submit nicht, und Symfonys `FormLoginAuthenticator` übernahm — der bei fehlendem
`_username` eine `BadRequestHttpException` wirft. Der Nutzer sah statt
„Passkey-Anmeldung fehlgeschlagen" eine nackte Fehlerseite.

`supports()` prüft jetzt mit `has()`, ob das Feld **vorhanden** ist. Damit beansprucht
der Passkey-Authenticator jeden Submit aus seinem Formular; eine unbrauchbare Assertion
scheitert regulär und landet über `onAuthenticationFailure` als Flash-Nachricht.
Gemessen: 302 statt 400, für leer, Nicht-JSON, `{}` und unvollständiges JSON. Der
Passwort-Weg ist unberührt — sein Formular sendet kein `_assertion`.

Der konkrete Auslöser in Sentry war allerdings kein Nutzer, sondern ein Scanner
(`curl 8.7.1`) mit einem POST ganz ohne Felder. Dieser Fall bleibt korrekterweise ein
400 — er ist jetzt aber kein Sentry-Issue mehr: `BadRequestHttpException` steht in
`ignore_exceptions` neben 404/405/403/429. Ungefährlich, weil das Projekt die Klasse
selbst nirgends wirft; die eigenen 400er sind `JsonResponse`-Rückgaben und erreichten
Sentry ohnehin nie.

Nebenbei berichtigt: Der Klassen-Docblock des Authenticators behauptete, die
Login-Seite trage „nur EIN Formular". Sie trägt zwei, seit es Passkeys gibt — der
Docblock von `SecurityControllerTest` sagt das seit jeher richtig.
### Der Deploy zeigt eine Wartungsseite statt 500er (2026-08-29)

Der Deploy von v2026.08.29 hat einen Besucher in einen Serverfehler laufen lassen
(Sentry `ENDLECH-5`, 10:48:14 UTC — mitten im Lauf von 10:47:41 bis 10:48:46).

**Die Ursache ist kein Code-Fehler, sondern die Reihenfolge im Deploy.** Ab
`git reset --hard` liegen die neuen PHP-Dateien neben dem kompilierten Container des
Vorgänger-Releases. Der rief `new ApiRateLimitSubscriber($anonymous, $login)` mit zwei
Argumenten auf, während die Datei auf der Platte seit BF-25 drei verlangt
(`api_register`). Weil die Klasse an `kernel.request` hängt, traf das **jede** Route,
nicht nur `/api/v1` — und beim Rendern der Fehlerseite noch einmal.

Der Beleg steht im Event selbst: `release: endlech@2026.08.09`. Die Angabe kommt aus
`%app.version%` und damit aus dem Container — der war noch der alte, während Sentry
bereits die neue Datei zeigte.

`deploy.sh` legt jetzt vor dem Reset `var/maintenance` an und entfernt die Datei im
`EXIT`-Trap nach `cache:clear`. `public/index.php` prüft sie **vor**
`vendor/autoload_runtime.php` — die Prüfung darf weder Container noch Autoloader
brauchen, weil genau die in diesem Moment unvollständig sein können. Besucher sehen
für rund 35 Sekunden eine 503 mit `Retry-After` und `public/maintenance.html`.

**Bei einem gescheiterten Deploy bleibt die Wartungsseite bewusst stehen.** Der
Arbeitsbaum ist dann neu, der Container alt oder die Migration halb durch — eine 503
ist dort besser als der 500er, den dieser Zustand sonst liefert. Das Signal zum
Eingreifen ist der rote Actions-Lauf.

Die Flag-Datei liegt unter `var/`, weil `git clean -fd` ohne `-x` läuft und
Gitignoriertes unangetastet lässt. Unter `public/` wäre sie nach dem `clean` weg.

## [2026.08.29] – Vergleichsseiten, Barrierefreiheit und die Rückerfassung

### Vergleichsseiten: Endlech.lu neben Google Maps, Wheelmap und TripAdvisor (2026-08-29)

Ein Fußzeilenbereich „Vergleiche", eine Übersichtsseite unter `/vergleich` und drei
Vergleichsseiten in allen vier Sprachen. 54 Merkmalszeilen, 18 Primärquellen — jede
mit Adresse und Prüfdatum.

Der Ton folgt den öffentlich zugesagten Produktprinzipien statt der Werbewirkung:

- **Die Abdeckungszeile nennt die eigene, kleinere Zahl.** „11 Lokale" steht dort gegen
  „250 Millionen Orte weltweit", live aus derselben Quelle wie `/open`.
- **Jede Seite räumt ein, worin der andere besser ist** — ein Prüflauf erzwingt das. Bei
  Wheelmap steht in der Gruppe „Offenheit" dreimal Ja gegen Ja; die Seite empfiehlt
  Wheelmap ausdrücklich.
- **Was sich nicht belegen ließ, steht nicht in der Tabelle.** Deshalb tragen die drei
  Seiten nicht dieselbe Zeilenmenge.

Zwei Falschbehauptungen hat die Recherche verhindert: „TripAdvisor hat keinen
Barrierefreiheitsfilter" (es gibt ihn — er erscheint nur dort in der Filtervorschau, wo
das Merkmal örtlich häufig ist) und **Jaccede als lebender Wettbewerber**. Die
französische Plattform ist seit dem 2. Juli 2026 nur noch ein statischer Abzug: Suche,
Anmeldung und das Anlegen von Orten antworten mit 404, beide Apps sind aus den Stores.
Der Vergleich wurde gestrichen. Die Lehre steht als Warnung im Quelltext — HTTP 200 und
sichtbarer Inhalt sind kein Betriebsnachweis.

Kein Datenmodell, keine Migration: Die Struktur liegt als Aufzählungen und Wertobjekte
in `src/Comparison/`, die Texte in der neuen Übersetzungsdomain `comparison`.

**Bei 320 px ersetzt eine Kartenliste die Tabelle.** Mit erklärenden Halbsätzen in
beiden Wertspalten wird die Tabelle 525 px breit, und die Seite scrollte waagerecht. Der
naheliegende erzwungene Umbruch wurde verworfen — er zerlegt Wörter mitten im Wort. Je
Breite ist genau eine Darstellung im Accessibility-Tree.

### Alle 72 Befunde der SDD-Rückerfassung sind behoben (2026-08-25)

Zehn Blöcke, nach Schweregrad statt nach Feature-Nummer. Was dabei zählt, ist
nicht die Zahl, sondern dass vier **Muster** geschlossen wurden — jedes mit einer
Vorkehrung dagegen, dass es wiederkommt.

**Sicherheit**
- **Der Sprachumschalter führte auf fremde Seiten.** `?_locale=//fremd.example/de`
  erzeugte `href="///fremd.example/…"`, und der Browser navigierte auf den fremden
  Host — ein Open Redirect von der echten Domain aus, auf jeder öffentlichen Seite.
  Andere Werte desselben Parameters kippten zehn von zehn Seiten in einen 500er,
  und `sentry.yaml` filtert keine 500er. (BF-68)
- `admin_set_locale` übernahm den Referer ungeprüft als Weiterleitungsziel — mit
  ausgerechnet dem Zugang, der ohne zweite Stufe auskommt. (BF-33)
- Eine hochgeladene `.html` wurde als `text/html` ausgeliefert und lief damit im
  Ursprung der Anwendung; dasselbe galt für eine `.svg` mit `<script>`. (BF-57)
- Der Bestätigungstoken stand im `request`-Kanal des Produktionslogs: 31 Zeilen für
  `app_email_change_confirm`. Wer das Hoster-Log lesen konnte, konnte eine
  E-Mail-Änderung fremd bestätigen. (BF-23)
- Das Registrierformular verriet, wer hier ein Konto hat. Auf einer
  Barrierefreiheitsplattform erfährt man damit nicht, dass jemand hier isst,
  sondern dass jemand nach barrierefreien Lokalen sucht. (BF-09)
- Ein Restaurantname mit führendem `=` wurde von Excel beim Öffnen des
  CC-BY-Datensatzes ausgeführt. (BF-43)

**Betroffenenrechte — Feature `01`**
- Konto löschen (Art. 17), Daten als JSON mitnehmen (Art. 20), Passwort
  zurücksetzen, Einwilligung widerrufen (Art. 7 Abs. 3). Nichts davon existierte.
- Die Sackgasse war real: Seit die E-Mail-Änderung eine Bestätigung verlangt, war
  ein vergessenes Passwort der Verlust des Kontos.
- Restaurants bleiben bei einer Kontolöschung bestehen — eine Angabe darüber, ob
  ein Lokal eine Rampe hat, gehört den Menschen, die sie brauchen.

**Drosselung — sieben ungedeckelte Wege**
- Passkey-Challenge, Adressänderung, API- und Web-Vorschläge, Verwaltungsvorgänge,
  Organisations-Warteliste, offene Datenendpunkte.
- `ActionLimiter` verbraucht Kontingent erst, wenn die Handlung stattfindet: Fünf
  Tippfehler sperrten vorher eine Stunde lang aus. **Der naheliegende Umbau war
  falsch** — `consume(0)` prüft nicht, acht gültige Anmeldungen liefen durch.

**Datenqualität**
- Ein Haus ohne jede Erhebung senkte die veröffentlichte Durchschnittspunktzahl
  (5,09 → 4,67) und hob zugleich die Gemeindeabdeckung (8 → 9). Zwei Leitzahlen auf
  derselben Seite in gegenläufige Richtungen. Solche Häuser bekommen jetzt keine
  Punktzahl, sondern erscheinen als eigene Zahl. (BF-67, BF-49)
- Zweimal genehmigen erzeugte zwei Restaurants; der Snapshot-Knopf überschrieb
  Geschichte ohne Rückfrage. (BF-54, BF-47)
- Bilddateien überlebten das Löschen ihres Restaurants — fünf Waisen aus Februar
  und Juni lagen noch im Verzeichnis, öffentlich abrufbar. (BF-53)

**Verständlichkeit**
- Ein leeres Pflichtfeld endete in einem 500er, ein zu langer Küchenname ebenfalls
  — und die naheliegende Längenprüfung reichte nicht: `AsciiSlugger` macht aus 80 ×
  „ß" 160 Zeichen. (BF-51, BF-62)
- Elf Übersetzungsschlüssel standen als roher Text auf der Seite. (BF-69)
- Die Datenschutzerklärung nannte einen von drei Empfängern — Brevo, das jede
  gespeicherte E-Mail-Adresse empfängt, fehlte. (BF-65)
- Die Kriterienseite erklärte die Punktzahl nicht, während `/open` sie
  veröffentlicht. (BF-66)
- Die Ablehnungsnotiz erreichte den Einreicher nie. (BF-55)

**Bedienbarkeit**
- Der Sprachumschalter war auf Mobil unerreichbar — auf genau dem Gerät, für das
  diese Anwendung als PWA gebaut ist. (BF-72, BF-71)
- „Angemeldet bleiben" hielt für alles außer dem Profil. (BF-15)
- Verwaltungslisten luden den gesamten Bestand. (BF-40, BF-52)

### Hinzugefügt
- `App\RateLimit\ActionLimiter` und sechs neue Limiter
- `app:uploads:prune` — findet hochgeladene Dateien ohne Datenbankzeile
- `CatalogueCompletenessTest` — prüft 923 verwendete Schlüssel gegen vier Kataloge
- `LimiterCoverageTest` — prüft die Limiter-Konvention aus `CLAUDE.md`
- Vier Migrationen: `restaurant_suggestion.locale`, die beiden Maßspalten,
  `user.password_reset_token`, `restaurant.assessed_features`

### Geändert
- `POST /api/v1/restaurants` antwortet mit `submissionId` statt `id` (BF-31)
- `/api/v1/me/submissions` zeigt auch wartende Vorschläge, mit `state` (BF-32)
- Der offene Datensatz führt 22 statt 21 Spalten und erklärt sie in `fieldNotes`

**Testsuite: 474 Tests** (vorher 365).

---


### Security
- **Die Anmeldung sperrt nach fünf Fehlversuchen.** Bis dahin nahm sie beliebig viele entgegen – nachgestellt mit zwanzig Versuchen gegen das Admin-Konto: alle angenommen, danach griff das richtige Passwort sofort. Dieselben Zugangsdaten gegen `/api/v1/auth/login` waren längst ab dem sechsten Versuch mit 429 abgewiesen worden. Geschützt war also der Weg, den eine App nimmt, nicht der, den ein Browser nimmt – und dahinter steht ein Verwaltungszugang an genau einem Konto, ohne zweite Stufe und ohne Benachrichtigung bei fremder Anmeldung. Jetzt `login_throttling` mit fünf Versuchen je Kombination aus IP und Benutzername in 15 Minuten. Ein anderes Konto von derselben Adresse bleibt unberührt; in `when@test` ist der Wert bewusst ausgehebelt, weil sich Fehlversuche sonst über die Suite summieren.
- **Das Abmelden verlangt einen POST mit CSRF-Token.** Vorher genügte ein `<img src="/de/logout">` auf einer fremden Seite, um einen angemeldeten Besucher abzumelden. Der Schaden war gering, aber es war kein Schutz. Der Abmeldelink in der Kopfzeile ist deshalb jetzt ein Formular statt eines `<a href>`.
- **Die Registrierung ist gedrosselt.** Bis dahin liessen sich beliebig viele Konten in Folge anlegen – nachgestellt: zwölf Versuche, zwölf Konten, zwölf Bestätigungsmails, keine Sperre. Jede Anlage verbraucht Kontingent der Brevo-Quota, die Rechnung des Angreifers zahlt also der Betreiber. Neuer Limiter `registration` (5 je IP und Stunde) und `verify_resend` (3), Muster wie bei der Partner-Warteliste. Bemerkenswert an dem Fund: Die **API**-Anmeldung war längst limitiert (5/Minute, ab dem sechsten Versuch 429) – ausgerechnet der Weg, den ein Browser nimmt, war es nicht.
- **Die Haltestellen-Anzeige behauptet keine Barrierefreiheit mehr, die sie nie geprüft hat.** Auf der Restaurant-Detailseite stand „Keine barrierefreien Haltestellen in der Nähe gefunden" und im Admin-Formular „automatische Suche nach barrierefreien Haltestellen" – die HAFAS-Abfrage kennt jedoch **kein einziges** Barrierefreiheitsmerkmal, sie fragt nach Haltestellen im Umkreis. Für eine Plattform, deren Zweck verlässliche Barrierefreiheitsangaben sind, ist eine erfundene Barrierefreiheitsaussage der schwerste Fehler, den ein Text machen kann: Wer im Rollstuhl sitzt und das liest, plant nicht hin. Die Texte sagen jetzt in allen vier Sprachen, was tatsächlich geprüft wurde („Keine Haltestelle im Umkreis von 1000 Metern gefunden"), und der Block nennt seine Quelle samt dem Hinweis, dass sie nichts über die Barrierefreiheit der Haltestellen sagt.
- **Der Suchradius steht auf 1000 statt 500 Metern.** Bei 500 m lieferte die Schnittstelle für 8 von 11 Restaurants null Haltestellen – an denselben Koordinaten sind es bei 2000 m sieben; die Schnittstelle funktionierte also einwandfrei, der Radius war zu klein. Nach der Umstellung zeigen 8 von 11 Restaurants Haltestellen. 1000 m entsprechen etwa zwölf Minuten Fußweg.

- **Ein hängender Nahverkehrs-Dienst blockiert die Detailseite nicht mehr.** Der Aufruf trug keine Zeitvorgabe, also griff der PHP-Standard `default_socket_timeout` – gemessen 60 Sekunden. Nachgestellt gegen einen Server, der schweigt: ohne Vorgabe nach 30 Sekunden noch immer keine Antwort, mit `'timeout' => 3` Abbruch nach exakt 3,0 Sekunden. Der `catch` fing bisher den Ausfall, nicht die Verzögerung.
- **Der API-Schlüssel des Nahverkehrs steht nicht mehr im eigenen Protokoll.** HAFAS sieht die Übergabe als Query-Parameter `accessId` vor, und Symfonys Exception-Meldung enthält die vollständige URL – der Service reichte sie unverändert ins Log weiter. In `var/log/dev.log` standen 30 Zeilen mit dem Schlüssel im Klartext (`http_client`-Kanal) und 7 weitere aus dem Anwendungscode. Der Service protokolliert jetzt Klasse und Statuscode; für den zweiten Weg, den kein Anwendungscode in der Hand hat, gibt es `SecretMaskingProcessor`. Er maskiert `accessId`, `token`, `apikey` und Verwandte in allen Kanälen und nimmt damit auch den Bestätigungstoken aus den `Matched route`-Zeilen mit.

- **Die REST-API umgeht die Moderation nicht mehr.** `POST /api/v1/restaurants` legte bisher sofort ein öffentliches Restaurant an – nachgestellt: Der Eintrag stand augenblicklich in der Restaurantliste, auf einer Detailseite, in der öffentlichen API-Liste und im Datensatz unter CC BY 4.0. Zwei Aufrufe drückten die auf `/open` veröffentlichte Verifizierungsquote von 27,3 auf 23,1 Prozent und die Durchschnittspunktzahl von 5,09 auf 4,31. Ein Datensatz, den jeder mit einem Konto beschreiben kann, ist als Beleg gegenüber Fördergebern wertlos – und man sieht ihm das nicht an; die Snapshot-Historie friert den verfälschten Stand zusätzlich dauerhaft ein. Der Endpunkt legt jetzt einen **Vorschlag** an, denselben, den auch der Web-Wizard erzeugt, und antwortet mit **202** statt 201: Die Anfrage ist angenommen, die Ressource entsteht mit der Freigabe. Der Antwortvertrag durfte sich ändern, weil es die iOS-App noch nicht gibt (`docs/prd.md`: „belegt, dass die iOS-App bereits Geld kostet, bevor sie existiert").
- **Die Küchen-Auswahl der Website lässt sich nicht mehr von außen beschreiben.** `cuisines` rief bisher `findOrCreateByName()` – jeder Tippfehler legte dauerhaft einen neuen Typ an, und der erschien im öffentlichen Filter. Nachgestellt mit „Pizzza" und „JETZT BEI UNS BESTELLEN 0900-123456", 50 Stück in einer einzigen Anfrage. Die Namen sind jetzt Freitext am Vorschlag; welcher echte Typ gemeint ist, entscheidet der Admin bei der Freigabe. Über 80 Zeichen antwortet der Server mit 422 statt mit einem 500er aus der Datenbankschicht – jeder davon erzeugte in Produktion einen Sentry-Bericht.
- **Die API-Registrierung ist gedrosselt.** Sie fiel unter das anonyme Limit von 100 Anfragen je Minute – nachgestellt: elf Hinweis-Mails an eine **fremde** Adresse in wenigen Sekunden, anonym, ohne Konto. Das ist ein Mail-Versender auf beliebige Postfächer, gedeckt von der eigenen Absenderdomäne. Bitter daran: Die Anti-Enumeration ist sauber gebaut (wortgleiche Antwort, kein Timing-Unterschied) – und sie ist der Grund, warum überhaupt eine Mail an eine fremde Adresse geht. Ohne Deckel hat der Schutz den Vektor erst geschaffen. Neuer Limiter `api_register` mit 5 je Stunde, denselben Werten wie der Web-Weg seit gestern.
- **Nicht beantwortete Merkmale gelten in der API nicht mehr als „nein".** Ein nicht übermitteltes Barrierefreiheitsmerkmal wurde auf `false` gesetzt – daraus wurde eine Aussage, die niemand getroffen hatte. Der Vorschlag kennt „ja", „nein" und „weiß nicht"; die API ordnet jetzt entsprechend zu.

- **Eine geänderte E-Mail-Adresse wird erst nach Bestätigung wirksam.** Bisher wechselte sie im selben Request – nachgestellt: Adresse auf eine fremde umgeschrieben, 302, und in der Datenbank stand die neue Adresse mit `is_verified = 1` und ohne Token. Der Bestätigungsstatus galt damit für eine Adresse, die nie bestätigt wurde. Wer eine Sitzung kaperte, schrieb das Konto in einem Schritt dauerhaft auf sich um, und der rechtmässige Inhaber hatte **keinen Rückweg** – ein Passwort-Zurücksetzen gibt es im Projekt bis heute nicht. Jetzt wandert die neue Adresse in `pending_email` mit eigenem Token und 24-Stunden-Frist; erst der Klick auf den Bestätigungslink tauscht sie. Es gehen **zwei** Mails raus, und die wichtigere ist die an die **bisherige** Adresse: Wer übernimmt, sitzt im neuen Postfach und liest die Bestätigung ohnehin mit – nur die Warnung erreicht den Inhaber. Der offene Vorgang steht sichtbar im Profil und lässt sich dort abbrechen.
- **Die Passwortänderung im Profil ist gedrosselt.** Acht Versuche mit falschem aktuellem Passwort wurden zuvor alle angenommen. Neuer Limiter `password_change`, fünf Versuche je 15 Minuten – gezählt **am Konto**, nicht an der IP: Der Angriff setzt eine gekaperte Sitzung voraus, und dort wechselt die IP mühelos, das Konto nicht.
- **Der Bestätigungstoken landet auf Production nicht mehr im Fehlerprotokoll.** In `prod` schreibt der `fingers_crossed`-Handler bei jedem Fehler seinen gesamten Puffer nach `php://stderr` – darunter die `doctrine`-DEBUG-Zeilen mit allen gebundenen Parametern, also auch Token und Passwort-Hashes. Der Kanal ist jetzt ausgeschlossen (`channels: ["!deprecation", "!doctrine"]`). Der Preis ist, dass im Fehlerfall die SQL-Historie fehlt; das wiegt leichter als ein Anmelde-Äquivalent im Hoster-Log. Der `dev`-Handler bleibt bewusst unverändert – ein Entwicklungslog ohne SQL wäre für die Fehlersuche wertlos, und es verlässt den Rechner nicht.

### Fixed
- **Die Startseite zeigt wieder sechs Restaurants statt einem.** `findTopRated(6)` lieferte genau **ein** Haus – nachgemessen: `(20)` ergab 2, `(100)` ergab 7. Die Ursache ist ein bekanntes Doctrine-Muster: Die beiden `addSelect()`-Joins holen Öffnungszeiten und Küchen mit (gegen N+1), und dadurch erzeugt jedes Restaurant so viele SQL-Zeilen, wie es Kombinationen aus beidem hat – beim bestbewerteten Haus 14. `setMaxResults()` begrenzt aber die Zeilen, nicht die Entities, und das `LIMIT 6` war innerhalb des ersten Datensatzes verbraucht. Behoben mit `new Paginator($qb->getQuery(), true)`, wie es `findPaginated()` acht Zeilen tiefer schon immer tat. Aufgefallen war es niemandem, weil ein Raster mit einer Karte wie eine Gestaltungsentscheidung aussieht – und weil der vorhandene Test `assertLessThanOrEqual(6, …)` prüfte, was auch bei einem Ergebnis erfüllt ist. Er prüft jetzt `assertCount`.
- **Die Fehlerantworten des JWT-Bundles folgen dem Format der übrigen API.** Bei falschem Passwort und bei abgelaufenem Token kam ein flaches `{"code":401,"message":…}` statt `{"error":{"code","message"}}` – ausgerechnet in den beiden häufigsten Fehlerfällen eines Mobil-Clients. Ein Client, der einheitlich `error.code` liest, bekam dort `undefined`. Ursache: Das Bundle wirft keine Exception, sondern schreibt die Antwort selbst; `ApiExceptionSubscriber` kam nie zum Zug. Neuer `ApiAuthenticationFailureSubscriber` für die vier Fälle des Bundles, Meldungen übersetzt statt englisch.
- **404-Antworten der API verraten keine internen Klassennamen mehr.** Dort stand wörtlich `"App\Entity\Restaurant" object not found by "Symfony\Bridge\Doctrine\ArgumentResolver\EntityValueResolver".` – und zwar nicht als Debug-Zugabe, sondern auch in Produktion. Das nennt ORM, Entity und Framework-Aufbau, und einem Client ist damit nicht geholfen. Jetzt „Nicht gefunden."; die Meldungen anderer Ausnahmen bleiben erhalten, weil sie meist aus eigenem Code stammen.
- **Der Asset-Build hängt nicht mehr davon ab, worüber jemand schreibt.** Tailwind v4 scannt ohne `source(none)` das gesamte Projekt und kann eine als Prosa zitierte Klassenkette nicht von einer verwendeten unterscheiden. `assets/styles/app.css` schloss bisher nur `public/` aus; damit veränderte jede Dokumentation den CSS-Hash und blockte `verify-assets` im Deploy, ohne dass eine Zeile Oberfläche angefasst wurde. Bestand seit dem Merge von `docs/` am 21. August unbemerkt. Einzelne Verzeichnisse auszuschließen greift zu kurz – auch CHANGELOG, README und CLAUDE.md nennen Klassennamen. Stattdessen jetzt eine **Positivliste**: `source(none)` plus die drei Orte, an denen Klassen wirklich entstehen – `templates/` (Twig), `assets/` (Stimulus setzt sie zur Laufzeit über `classList`) und `src/` (FormTypes tragen sie im `attr`-Array, etwa `OpeningHourType`). Das CSS schrumpft dadurch um 1.321 Bytes; geprüft wurde, dass alle sechs entfallenen Utilities in keiner echten Quelle vorkommen. Nebeneffekt mit Wert: Über die Oberfläche lässt sich ab jetzt schreiben, ohne den Build zu verändern.
- **„Bestätigungsmail erneut senden" funktioniert wieder.** Die Route `/verify/resend` war seit ihrer Einführung unerreichbar: `/verify/{token}` steht in derselben Klasse davor und fängt ohne Requirement jeden Ein-Segment-Pfad ab – auch den mit `token = "resend"`. Wer auf den Link klickte, bekam „Ungültiger Bestätigungslink." und landete auf der Startseite. Das war eine **Sackgasse**: Bei abgelaufenem Token lautet die Meldung „Bitte fordere einen neuen an", und genau dieser Weg war der kaputte – ohne Passwort-Zurücksetzen und ohne Kontolöschung blieb das Konto unrettbar. Behoben durch `requirements: ['token' => '[a-f0-9]{64}']`, was unabhängig von der Deklarationsreihenfolge wirkt. Nachweis: `php bin/console router:match /de/verify/resend`.
- **Bei ungleichen Passwörtern erscheint eine Meldung statt eines rohen Übersetzungsschlüssels.** Im Formular stand wörtlich `form.password_mismatch`. Ursache: `RepeatedType::invalid_message` wird in der Domäne **`validators`** aufgelöst, der Schlüssel lag aber nur in `messages.*.yaml`. Jetzt in allen vier `validators.*.yaml`. Betraf zwei Stellen – Registrierung **und** Passwortwechsel im Profil.
- **Die Meldung bei bereits vergebener E-Mail-Adresse folgt der Sprache.** `#[UniqueEntity]` trug deutschen Klartext direkt in der Entity, der damit auch auf der französischen, englischen und luxemburgischen Fassung erschien. Ersetzt durch `user.email_unique` – der Schlüssel lag in allen vier Dateien bereits fertig übersetzt und wurde nur nicht benutzt.
- **Bestätigungsmails behalten ihre Sprache auch bei asynchronem Versand.** Wer sich über `/fr/` registrierte, bekam einen französischen Betreff und einen luxemburgischen Inhalt: Der Betreff wird im Controller übersetzt, das Twig-Template dagegen erst beim Versand – im Messenger-Worker also ohne Request-Sprache, wo `default_locale` greift. Behoben mit `->locale($request->getLocale())`; Symfonys `BodyRenderer` wertet das aus und rendert über den `LocaleSwitcher`. Auf Production trat es nicht auf (dort läuft `sync://`), es hätte aber gekippt, sobald ein Worker eingeführt wird – wie er für die Monats-Snapshots vorgesehen ist.

### Added
- **Der Bestätigungsweg hat Tests.** `EmailVerificationControllerTest` deckt gültigen, abgelaufenen, unbekannten und bereits eingelösten Token ab sowie den Fall ohne Ablaufzeitpunkt – dieser Teil des Registrierungsablaufs war zuvor vollständig ungetestet. Dazu vier Fälle in `RegistrationControllerTest`.
- **`docs/` und `features/`: das Projekt ist für die SDD-Kette erfasst.** Neu ist `docs/app-shell.md` (Layout-Hierarchie, Navigation, Admin-Shell, Druckansicht) neben den vorhandenen Referenzen. Unter `features/` liegen 26 Bestandsfeatures mit rückwirkend geschriebener `spec.md` und `design.md`, dazu `fehlbestand-uebersicht.md` mit zehn Mustern, die mehrere Features gleichzeitig betreffen. ⚠️ Die Spezifikationen der `B`-Features sind **Rekonstruktionen** – sie beschreiben, was der Code tut, nicht was er tun sollte; Kriterien mit ⚠ markieren fragwürdiges Verhalten, das bewusst als Kriterium aufgenommen wurde.

### Changed
- **Die Info-Seite heißt jetzt „Über Endlech" statt „Über uns"** – in allen vier Sprachen (`About Endlech`, `À propos d'Endlech`, `Iwwer Endlech`), im Header-Link, im Seitentitel und in der Überschrift. „Über uns" ist ein austauschbarer Standardtitel; der Markenname sagt schon in der Navigation, worum es auf der Seite geht, und taucht damit auch im Browser-Tab und in Suchergebnissen auf. URL und Routenname (`/about`, `app_about`) bleiben unverändert – keine toten Links, kein Redirect nötig.
- **Die mobile Bottom-Navigation behält das kurze Label** und nutzt dafür den neuen Schlüssel `nav.about_short`. Sie hat bei vier Rasterspalten und `text-xs` nur rund 80 px pro Eintrag; „Über Endlech" bräche dort um und ließe die vier Einträge unterschiedlich hoch erscheinen. Der zweite Schlüssel ist deshalb Absicht und **kein Duplikat, das sich zusammenfassen lässt** – Header und Bottom-Nav haben schlicht verschiedene Platzbudgets.

### Added
- **Anmeldung mit Passkey (WebAuthn).** Endlech.lu richtet sich an Menschen mit Behinderungen – und verlangte bislang genau eine Sache, die für viele davon die grösste Hürde ist: ein Passwort abzutippen. Wer will, hinterlegt jetzt im Profil einen Passkey und meldet sich danach mit Face ID, Touch ID oder der Geräte-PIN an. Auf der Login-Seite steht dafür **ein Knopf, der keine E-Mail-Eingabe verlangt**: Der Browser zeigt die passenden Konten selbst an (`resident_key: required`, leere `allowCredentials`). Das Passwort bleibt vollwertig daneben bestehen – dieses Feature nimmt niemandem etwas weg und sperrt niemanden aus. Neue Entity `WebauthnCredential`, neues Feld `User::$webauthnHandle`, Migration `Version20260821000000`, Bundle `web-auth/webauthn-symfony-bundle` ^5.3.5.
- **Der Passkey-Login läuft als gewöhnlicher Formular-Login, nicht als JSON-Schnittstelle.** Das Bundle bietet dafür einen fertigen `webauthn:`-Schlüssel für die Firewall; der ist für Version 6.0 abgekündigt und nimmt die Assertion ausschliesslich als JSON-Body entgegen. Stattdessen ein eigener `App\Security\PasskeyAuthenticator`, der sie aus einem Formularfeld `_assertion` liest. Damit läuft der Passkey durch dieselbe Mechanik wie das Passwort – gleicher `check_path`, gleiche Weiterleitung, gleiches „Angemeldet bleiben" – statt einen zweiten, andersartigen Anmeldeweg danebenzustellen. Welcher der beiden greift, entscheidet allein das gefüllte Feld (Priorität 0 gegenüber −30 bei `form_login`). ⚠️ Zwei Authenticator in einer Firewall verlangen ein explizites `entry_point` – hier `form_login`, weil nur das den Weg zur Anmeldeseite kennt.
- **Passkey-Verwaltung im Profil, ohne JavaScript-Zwang.** Anlegen braucht zwingend ein Skript – ohne `navigator.credentials` gibt es keinen Passkey. Umbenennen und Entfernen sind dagegen gewöhnliche Formulare: Wer einen Schlüssel loswerden will, soll nicht davon abhängen, ob JavaScript geladen hat. Der Anzeigename kommt beim Anlegen vom Server aus dem User-Agent („iPhone", „Mac", „Android") und lässt sich danach ändern; bewusst Produktnamen statt Übersetzungsschlüssel, weil der Name einmal festgeschrieben wird und sonst für immer die Sprache jenes einen Moments trüge. Die Besitzprüfung steht **vor** der CSRF-Prüfung: Wer nicht Eigentümer ist, hat dort unabhängig von jedem Token nichts verloren, und die Antwort sagt das dann auch (403) statt einer Weiterleitung, die nach einem abgelaufenen Formular aussieht.
- **`User::$webauthnHandle` statt der Datenbank-ID als WebAuthn-Kennung.** Der Handle liegt dauerhaft auf dem Gerät des Nutzers und wandert bei jeder Anmeldung mit; eine fortlaufende Zahl gäbe dort die Nutzerzahl preis und verknüpfte ein fremdverwahrtes Datum fest mit der internen Identität. Er entsteht erst beim ersten Passkey (nullable, keine Datenmigration für Bestandskonten) und misst 32 Zeichen aus 16 Zufallsbytes – ⚠️ **nicht** 32 Bytes wie `generateVerificationToken()`: `PublicKeyCredentialUserEntity` lässt für die Kennung höchstens 64 Byte zu, ein Hex-Wert aus 32 Bytes läge exakt auf der Grenze.
- **Neue Konten lassen sich weiterhin nur mit E-Mail und Passwort anlegen.** `App\Security\WebauthnUserEntityRepository` implementiert bewusst **nicht** `CanRegisterUserEntity`/`CanGenerateUserEntity`; ohne diese Schnittstellen lehnt das Bundle jeden Versuch strukturell ab, über einen Passkey ein Konto zu erzeugen. Das ist verlässlicher als eine Konfigurationszeile, die man beim nächsten Umbau übersieht. Die E-Mail-Verifikation bleibt damit der einzige Weg ins System.
- **Bundle-Konfiguration bewusst schmal gehalten**, weil `phpunit.dist.xml` bei der ersten Deprecation die ganze Suite scheitern lässt. Nicht gesetzt sind deshalb `rp.name` (seit 5.3.0 abgekündigt), `rp.icon` (seit 5.1.0 ohne Wirkung), `secured_rp_ids` (seit 5.2.0) und `options_storage` je Firewall (seit 5.2.0). `allowed_origins` bleibt auf Production ebenfalls leer – nicht wegen einer Deprecation, sondern weil dann der Weg der Spezifikation greift (HTTPS plus Abgleich gegen die rp id); eine gefüllte Liste erzwingt exakten Abgleich inklusive Port und normalisiert Einträge ohne Schema still auf `https://…:443`. Für die lokale Entwicklung erlaubt ein `when@dev`-Block `http://localhost:8000` – sonst bräuchte jede lokale Anmeldung eine eigene Zertifizierungsstelle im System-Schlüsselbund.
- **Das Bundle bringt sein Doctrine-Mapping selbst mit.** `WebauthnCredential` erbt von `Webauthn\CredentialRecord`, dessen Felder über eine mapped-superclass des Bundles und fünf automatisch registrierte DBAL-Typen (`base64`, `aaguid`, `trust_path` …) abgebildet werden. Der zunächst erwogene Weg – eigene Entity mit selbst serialisierter JSON-Spalte – hätte denselben Zweck erfüllt, aber eine Serialisierung von Hand hinzugefügt, die hier niemand braucht. ⚠️ Die geerbten Spalten landen als LONGTEXT; die bei jeder Anmeldung durchsuchte Kennung ist deshalb nur mit Längenangabe indizierbar (`public_key_credential_id(100)`). ⚠️ Und weil Doctrine gebundene Parameter anhand des Feld-Mappings selbst kodiert, muss `findOneByCredentialId()` die **rohe** Kennung übergeben – eine Kodierung von Hand käme doppelt an und fände nie etwas.
- **`saveCredentialRecord()` legt an oder schreibt fort.** Das Bundle ruft die Methode bei *jeder* Anmeldung, weil der Signaturzähler mitwandert und der Klon-Schutz daran hängt. Ein reines Anlegen erzeugte Duplikate und liefe der Prüfung zuwider. Ein Datensatz, dessen Handle zu keinem Konto gehört, wird gar nicht erst gespeichert: Er wäre weder benutzbar noch im Profil zu entfernen.
- **Frontend über `@web-auth/webauthn-stimulus`** (npm, 5.3.5) statt Eigenbau – das Paket bringt base64url-Behandlung und die WebAuthn-Fehlerklassen mit. ⚠️ Es gehört **nicht** in `assets/controllers.json`: Das StimulusBundle löst jeden Eintrag dort gegen ein gleichnamiges Composer-Paket auf, das es nur auf npm gibt. Registriert wird es daher in `assets/stimulus_bootstrap.ts`. Daneben ein schlanker eigener Controller `passkey_ui_controller.ts` für das, was das Fremdpaket nicht liefern kann: übersetzte Meldungen aus dessen Events, einen Ladezustand, und einen Knopf, der überhaupt erst erscheint, wenn der Browser Passkeys beherrscht. Ein Abbruch durch den Nutzer (`ERROR_CEREMONY_ABORTED`) erzeugt bewusst **keine** Meldung – das ist eine Entscheidung, kein Fehler.
- **Der Passkey-Knopf hat ein eigenes `<form>`, und zwar aus einem harten Grund:** Der `AuthenticationController` ruft vor dem Start `form.checkValidity()`. Im Passwort-Formular sind E-Mail und Passwort `required`, ein Klick liefe dort gegen die Browser-Validierung und käme nie bis zum Authenticator. Das Passkey-Formular steht **zuerst im Markup** – die Tab-Reihenfolge muss der sichtbaren folgen, ein Umsortieren per CSS wäre für dieses Projekt das falsche Werkzeug. Der bestehende `SecurityControllerTest` greift deshalb nicht mehr `filter('form')`, sondern die vorhandene Hilfsmethode `formWithField()`.
- **Open-Startup-Seite (`/open`):** Endlech.lu verlangt von Restaurants, ihre Barrierefreiheit offenzulegen – dieselbe Offenheit gilt jetzt für das Projekt selbst. Die Seite zeigt drei Blöcke: **Plattform** (Anzahl Lokale, vom Team geprüfte Einträge, Abdeckung nach Gemeinde und Kanton, Verteilung der Barrierefreiheits-Punktzahlen von 0 bis 10), **Wirkung** (dokumentierte stufenlose Eingänge, barrierefreie WCs, Türbreiten, Tischabstände, gelieferte Inclusion Boxes) und **Finanzen** (Kosten und Einnahmen, ausschließlich nach Kategorie summiert). Plattform- und Wirkungszahlen kommen live aus der Datenbank und liegen eine Stunde in einem eigenen Cache-Pool `cache.open_stats`; die Finanzzahlen pflegt das Team im Admin. `/open` ist zusätzlich sprachfrei erreichbar – das ist die URL, die in Fördermails und Vorträgen steht und nicht an einer Sprachwahl scheitern darf.
- **Einnahmen bleiben bis zum ersten vollständigen Quartal zurückgehalten.** Eine Einnahmenzeile nahe null schreckt potenzielle Partner ab, statt Vertrauen zu schaffen; erst ein abgeschlossenes Kalenderquartal zeigt, ob eine Zahl Signal oder Zufall ist. Die Sperre ist **strukturell und nicht kosmetisch**: Die Beträge stehen gar nicht erst im Ergebnis-Array, sonst wären sie trotz ausgeblendeter Anzeige über `/open.json` abrufbar. Kosten und Wirkung werden von Anfang an veröffentlicht. Auf der Seite steht sichtbar, warum die Spalte leer ist und ab wann sie gefüllt wird.
- **Neue Entity `FinanceEntry` mit Admin-CRUD unter `/admin/finanzen`** – kein Buchhaltungs-Anschluss, ein Eintrag pro Beleg. Enums `FinanceType` (income/expense) und `FinanceCategory` (Hosting, E-Mail-Versand, Apple Developer, Domain, Material Inclusion Box, Mitgliedschaft, öffentliche Förderung, Sponsoring, Spende, je ein Sammelposten). Es gibt **kein Feld für die Richtung**: Sie hängt an der Kategorie und wird von `setCategory()` gesetzt – zwei Felder für dieselbe Aussage wären eine Gelegenheit, sie widersprüchlich zu füllen. Beträge sind immer positiv; ein negativer Wert würde die veröffentlichte Summe doppelt invertieren und wird mit 422 abgelehnt. Felder für Vertragspartner, Restaurant oder Rechnungsnummer existieren bewusst nicht – was nicht erfasst ist, kann nicht versehentlich veröffentlicht werden. Jede Änderung im Admin wirft den Kennzahlen-Cache weg, damit die öffentliche Seite nicht eine Stunde lang den alten Betrag zeigt.
- **Neue Entity `MetricSnapshot` und Befehl `app:metrics:snapshot`** für die Verlaufsanzeige. Ein aus den heutigen Daten zurückgerechneter Verlauf würde sich rückwirkend ändern, sobald jemand einen Eintrag bearbeitet – als Beleg gegenüber einem Ministerium wäre er damit wertlos. Der Snapshot friert deshalb Monatswerte ein: typisierte Spalten für die Grafiken, dazu die vollständige Momentaufnahme als JSON, damit eine spätere Kennzahl nicht rückwirkend fehlt. Ein Unique-Index auf dem Monat macht den Lauf auf Datenbankebene idempotent. `App\Schedule` deklariert den Lauf am Ersten jedes Monats um 03:15 – ⚠️ Symfony Scheduler braucht dafür einen `messenger:consume`-Worker, den Production nicht hat; dort läuft der Befehl **per Cron** (Eintrag im README). Zusätzlich lässt sich ein Snapshot im Admin von Hand auslösen, weil eine ausgefallene Historie sonst unbemerkt bliebe und sich nicht nachträglich erzeugen lässt.
- **Offener Datensatz unter CC BY 4.0:** `/open/dataset.csv` und `/open/dataset.json` liefern die vollständigen Barrierefreiheits-Daten aller Lokale inklusive Punktzahl, Gemeinde und Kanton; `/open.json` spiegelt die Kennzahlen der Seite maschinenlesbar. Alle drei sind **sprachfrei geroutet** (eigener `open_data`-Block in `config/routes.yaml`) – ein `/de/open.json` würde zitierte URLs auf vier Varianten verteilen. E-Mail-Adressen und Telefonnummern sind bewusst **nicht** enthalten: Ein Sammelabzug davon wäre eine Adressliste, kein Barrierefreiheits-Datensatz. Die Antworten sind eine Stunde öffentlich cachebar; dafür nötig war der `NO_AUTO_CACHE_CONTROL`-Marker, weil Symfonys Session-Listener sonst auf `private, must-revalidate` umstellt, sobald irgendwo im Request eine Session angefasst wurde.
- **Gemeinde- und Kantonszuordnung (`App\Open\CantonResolver`):** `Restaurant::$city` ist ein Freitextfeld – dort steht mal die Gemeinde („Strassen"), mal eine Ortschaft darin („Belval"), mal ein Stadtteil („Bonnevoie"), mal die luxemburgische Schreibweise („Lëtzebuerg"). Eine reine `GROUP BY city`-Auswertung zählte diese Fälle als verschiedene Orte und machte jede Abdeckungsquote falsch. Der Resolver kennt alle **100 Gemeinden in 12 Kantonen** (Stand nach den Fusionen vom 1. Januar 2024) samt Alias-Tabelle für Stadtteile und gebräuchliche Schreibweisen. Er rät **nicht**: Ein unbekannter Wert bleibt unzugeordnet und wird auf der Seite als solcher ausgewiesen – eine erfundene Zuordnung wäre auf einer Transparenzseite schlimmer als eine sichtbare Lücke. Gemeinde- und Alias-Index sind getrennt, damit beim Zerlegen zusammengesetzter Angaben („Rue de la Gare, Strassen") nur echte Gemeindenamen greifen.
- **Neue Restaurant-Felder `doorWidthCm` und `tableSpacingCm`** (Maße in Zentimetern, DIN-18040-Schwelle 90 cm), damit „Tür breit genug" nicht Auslegungssache bleibt. Beide sind nullable **ohne Default**: `null` heißt „nicht ausgemessen", nicht „zu schmal" – ein 0-Default hätte jedes nie erfasste Haus als Negativbefund in die veröffentlichte Zahl geschrieben. Die Detailseite zeigt entsprechend drei Zustände (erfüllt, zu eng, nicht ausgemessen). In der iOS-API stehen die Werte in einem eigenen Block `measurements` statt in `accessibility`: Dort ist jeder Wert ein Boolean, und ein `null` in diesem Vertrag wäre ein Kompatibilitätsbruch. Migration `Version20260820200000`.
- **Barrierefreiheits-Punktzahl (`App\Open\AccessibilityScore`)** – acht gleichgewichtete Merkmale, Anteil mal zehn. Eine Gewichtung („Rampe zählt dreifach") wäre fachlich vertretbar, auf einer Transparenzseite aber nicht mehr nachrechenbar. Nicht erfasste Maße zählen als nicht erfüllt: Der Wert misst *dokumentierte* Barrierefreiheit und rundet nicht heimlich zugunsten schlecht gepflegter Einträge.
- **Gestalterischer Feinschliff der Open-Startup-Seite.** Die Seite stand funktional, sprach aber nicht die Sprache der übrigen Außenseiten. Sie hat jetzt ein Hero-Band im Cyan-Purple-Verlauf mit der Zahl der erfassten Restaurants als **Leitzahl** (wer drei Sekunden hinsieht, soll sie mitnehmen – vier gleichrangige Kacheln hinterlassen nichts), abwechselnde Sektionsflächen, Emoji in farbigen Kacheln, `motion-safe:transition`, Fokus-Outlines und 48-px-Tap-Targets wie auf der Partner- und Organisationsseite. Die Kennzahlen zeigen zusätzlich die **Veränderung gegenüber dem zuletzt festgehaltenen Monat** – Bezugspunkt ist bewusst der Snapshot und nicht „vor 30 Tagen", weil nur er ein nachprüfbarer Stand ist; ohne Snapshot erscheint gar keine Veränderung, statt eine gegen einen unbekannten Ausgangswert zu erfinden.
- **Punkteverteilung als Histogramm statt elf gestapelter Querbalken.** Die Punktzahl ist eine geordnete Skala; erst nebeneinander liest man die Form der Verteilung – wo der Gipfel liegt, wo die Ausreißer sitzen – in einem Blick. Die Sektion wurde dabei rund 250 px kürzer. Beschriftet werden nur die höchsten Säulen, und bei mehreren gleich hohen alle: Eine davon herauszugreifen suggerierte, sie sei die höchste.
- **Farbkorrektur mit gemessenem Ergebnis.** Die frühere Ampel in der Verteilung (grün ≥ 8, cyan ≥ 5, bernstein darunter) kodierte die Balkenlänge ein zweites Mal als Farbe und verbrauchte damit den einzigen freien Kanal für Information, die schon dastand; bernstein lag zudem bei **1,49:1 Kontrast** und außerhalb des zulässigen Helligkeitsbands. Jetzt eine Farbe für die Serie, die Position trägt die Ordnung. In der Finanzsektion sind die **Ausgaben von Bernstein auf Cyan** gewechselt: Bernstein ist eine Warnfarbe, und „Hosting" in Warnorange liest sich wie ein Problem – dabei sind Betriebskosten genau das, was die Seite rechtfertigen soll. Einnahmen stehen in Purple; das Paar ist geprüft (ΔE 26,4 normal / 13,6 Deuteranopie, beide über 3:1 gegen Weiß).
- **Verlaufsgrafiken repariert.** `preserveAspectRatio="none"` staucht das Koordinatensystem – die Punkte rendern dadurch als Ellipsen. Sie sind entfallen; der aktuelle Wert steht stattdessen als Zahl über der Grafik, die Linie liegt jetzt bei den spezifizierten 2 px (`vector-effect="non-scaling-stroke"`). Aus den beiden Verlaufskarten sind damit Kennzahl-Kacheln mit Verlaufslinie geworden: Beschriftung, aktueller Wert, Veränderung, Linie.
- **Druckansicht.** Der erste Anwendungsfall der Seite ist ein Fördergespräch, und dafür wird sie als PDF gespeichert. Header, Footer, Bottom-Navigation und Cookie-Banner tragen jetzt `print:hidden` (im Basis-Layout, gilt also für jede Seite), Verlaufsbänder drucken ohne Farbfläche und mit dunklem Text – sonst bliebe weiße Schrift auf weißem Papier –, zugeklappte `<details>` öffnen sich, weil die Tabellenansicht auf Papier die einzige Fassung mit allen Werten ist, und Diagramme werden nicht über eine Seitengrenze zerrissen. Balkenfarben bleiben erhalten (`print-color-adjust: exact`), weil sie hier die Daten sind und nicht Dekoration.
- **Zahlen locale-korrekt.** Anteile und Punktzahlen liefen über eine fest deutsche Formatierung und standen dadurch in der englischen Fassung als „27,3 %" statt „27.3 %". Sie laufen jetzt über `format_number` (`twig/intl-extra`), passend zur bereits verwendeten `format_currency`.
- **Partner-Landing-Page & Warteliste (`/partner`):** Für das kostenpflichtige Partnerprogramm gibt es jetzt eine eigene Seite mit Wartelisten-Anmeldung per **Double-Opt-In**. Preise und Paketumfang stehen bewusst noch nicht fest – die Seite verarbeitet daher **keine Zahlung und legt keinen Account an**, sondern sammelt nur Anmeldungen; wo ein Preis stünde, steht der Hinweis, dass die Warteliste ihn zuerst erfährt. Der Integritätsblock ist ein eigener, farblich abgesetzter Abschnitt statt Kleingedrucktes: Eintrag, Barrierefreiheits-Daten, Score und Verifizierungs-Badge bleiben kostenlos, öffentlich und vollständig unabhängig von jeder Mitgliedschaft – bezahlt werden ausschließlich Beratung, Materialien und Begleitung. Neue Entity `PartnerWaitlistEntry` (Status als Backed Enum `PartnerWaitlistStatus`: pending → confirmed → contacted → converted/declined, optionale Verknüpfung mit einem bestehenden `Restaurant`, `consentAt` als DSGVO-Nachweis, `source` für spätere Attribution), Migration `Version20260820000000`. Die Anmeldung ist per Rate-Limiter auf 5 Versuche je IP und Stunde gedeckelt und durch einen Honeypot geschützt, der bei einem Treffer dieselbe Erfolgsantwort liefert wie eine echte Anmeldung – ein Validierungsfehler hätte dem Bot die Falle verraten. Admin-Bereich unter `/admin/partner-warteliste` mit Status-Filter, Datums-Sortierung, Detailansicht und Restaurant-Verknüpfung.
- **Barrierefreiheit der Partner-Seite (WCAG 2.2 AA als Abnahmekriterium):** Die Seite funktioniert **vollständig ohne JavaScript** – Turbo ist reine Verbesserung. Erster Turbo-Stream im Projekt: Bei aktivem JavaScript wird nur das Formular gegen die Erfolgsmeldung getauscht, ohne JavaScript greift der klassische Redirect samt Flash. Der Fokus springt nach einem Fehlversuch auf das erste fehlerhafte Feld – serverseitig über `autofocus` statt über ein Skript. Neues Partial `templates/partials/_form_field.html.twig` kapselt Label, Widget, Hilfetext und Fehlermeldung samt `aria-describedby`/`aria-invalid` und löst zugleich den bislang zehnfach kopierten Input-Klassenstring ab. Wichtig dabei: In Twig unterdrückt nur `false` ein Attribut – `null` hätte `aria-invalid=""` gerendert, was Screenreader als „ungültig" lesen. Das FAQ nutzt natives `<details>/<summary>` (tastaturbedienbar, ohne JavaScript, meldet seinen Zustand selbst an Screenreader) – ein handgeschriebenes `aria-expanded` steht bewusst **nicht** darin, weil es sich ohne JavaScript nicht aktualisieren ließe und nach dem ersten Klick schlicht falsch wäre. Fokus-Indikatoren sind echte `outline`-Ringe statt `box-shadow` (die im Windows-Kontrastmodus verschwinden), Kontraste nachgerechnet (Feld-Ränder ≥ 3:1, Fließtext ≥ 4,5:1), Pflichtfelder als **Text** gekennzeichnet, `prefers-reduced-motion` respektiert.
- **Organisations-Landing-Page & Warteliste (`/organisationen`):** Zweite Zielgruppe neben dem Partnerprogramm, mit drei kommerziell grundverschiedenen Typen: **Gemeinden** beauftragen eine bezahlte Erhebung ihrer Gastronomie, **Unternehmen** sponsern, **Vereine** sitzen im Beirat – dort fließt in keine Richtung Geld. Der Vereins-Zweig ist bewusst **kein Vertriebskanal**: Weder Seite noch Bestätigungsmail stellen ihn als solchen dar, weil der Beirat über die Barrierefreiheits-Kriterien und deren Gewichtung entscheidet und genau diese Unabhängigkeit sonst hinfällig wäre. Eine Seite statt drei gestapelter Landing Pages: kurzer gemeinsamer Einstieg, drei Anker-Karten, danach die drei Sektionen. Auf der Gemeinde-Sektion steht ausdrücklich, dass die **Erhebung** bezahlt wird und nicht das Ergebnis – Werte werden veröffentlicht, auch wenn sie unbequem ausfallen. Die Sponsoring-Ausschlussregel steht öffentlich auf der Seite (keine Gastronomieketten, keine Umbaufirmen, keine Lieferanten, die wir in Beratungsberichten nennen könnten). Neue Entity `OrganisationWaitlistEntry` mit Enums `OrganisationType`, `OrganisationTimeframe`, `SponsorshipInterest`, `CollaborationInterest`; Migration `Version20260820100000`.
- **Typabhängige Validierung über Validierungsgruppen:** Die typspezifischen Felder sind alle nullable, aber nicht beliebig kombinierbar. Der Formulartyp leitet die Gruppe aus `type` ab, und die jeweils fremden Felder tragen in den anderen Gruppen ein `IsNull`- bzw. `Count(max: 0)`-Constraint. Zusätzlich baut ein `PRE_SUBMIT`-Listener nur die Felder des übermittelten Typs auf – ein manipulierter Request, der einer Gemeinde Sponsoring-Interessen unterschiebt, wird dadurch mit 422 abgelehnt statt still gespeichert. Beim Rendern werden hingegen **alle** Blöcke aufgebaut: Nur so ist die Seite ohne JavaScript benutzbar, denn dann sind alle drei Feldgruppen sichtbar und beschriftet. Der Stimulus-Controller blendet im Browser lediglich aus, was nicht zum gewählten Typ gehört, und sagt den Wechsel in einer Live-Region an. Der Typ-Selektor sind echte Radios in einem `<fieldset>` – damit gibt es Pfeiltasten-Navigation ohne ARIA-Nachbau.
- **Refactor: gemeinsame Wartelisten-Mechanik.** Token-Erzeugung, Versand der Bestätigungsmail, Token-Einlösung und die interne Team-Meldung liegen jetzt in `App\Waitlist\WaitlistConfirmationService`, den sich beide Wartelisten teilen; Erfolgsmeldung und Bestätigungsseite sind geteilte Twig-Partials. Beide Entities implementieren `WaitlistEntryInterface`. Der Partner-Flow verhält sich unverändert – abgesichert durch die 20 bestehenden Tests, die vor und nach dem Umbau grün sind. Der Admin ist zu einer **kombinierten Ansicht** unter `/admin/warteliste` zusammengelegt (Filter nach Quelle, Organisationstyp und Status, Datums-Sortierung), die Status-Enums sind zu einem gemeinsamen `WaitlistStatus` mit dem zusätzlichen Wert `qualified` verschmolzen.
- **Verzeichnis `docs/` mit Datenmodell-, Design-System- und PRD-Referenz.** Das Projektwissen lag bisher ausschließlich in `CLAUDE.md` (83 KB Arbeitsanweisung für KI-Assistenten, chronologisch nach Issues gewachsen), im `CHANGELOG` und im Code selbst. Wer wissen wollte, welche Spalten `restaurant` hat, musste sie aus fünf verstreuten Abschnitten zusammensuchen; ein Produktdokument gab es gar nicht, obwohl auf `/partner` und `/organisationen` bereits Wartelisten für drei kommerzielle Zielgruppen laufen. Drei neue Dateien: **`docs/data-model.md`** (alle zwölf Entities mit Spalten, Typen, Constraints und Relationen, elf Enums, zwölf Repositories, ERD als Mermaid, Migrations-Historie), **`docs/design-system.md`** (Farbrollen, Typografie-Skala, kanonische Komponenten-Klassenketten zum Kopieren, Barrierefreiheits-Regeln, Diagramm- und Druckregeln) und **`docs/prd.md`** (Vision, Zielgruppen, Produktprinzipien, Funktionsumfang, Kennzahlen, Geschäftsmodell, Roadmap, Risiken). Alle Angaben sind gegen das laufende Schema geprüft, nicht aus dem Gedächtnis geschrieben. **Keine Änderung an Code, Templates oder Assets** – reine Dokumentation.
- **Das Design-System benennt erstmals einen Kanon, wo zwei Generationen nebeneinander laufen.** Die Erfassung förderte vier Doppelungen zutage: Fokusgestaltung (57× die alte Kette `focus:ring-2 focus:ring-purple-500 focus:outline-none` gegen 38× die neue `focus:outline-2 focus:outline-offset-2`), Buttons (purple-600 ohne Mindesthöhe gegen cyan-700 mit `min-h-[48px]` und `motion-safe:`), zwei Hero-Verlaufsstufen und ein Rest v3-Syntax `bg-gradient-to-*`. Jeweils die neuere, barrierefreiere Variante ist als Kanon markiert, die ältere als „Bestand, nicht nachbauen" – mit einer Verzeichnistabelle, damit eine spätere Angleichung planbar ist, ohne dass jemand erneut zählen muss. Dabei fielen zwei offene Punkte auf, die vorher niemand benannt hatte: Es gibt **keinen Skip-Link**, und `home/`, `about/` und `community/` haben **gar keine Fokusgestaltung**.
- **Das PRD trennt Belegtes von Abgeleitetem sichtbar.** Alles ohne Kennzeichnung stammt aus Code, Templates, Übersetzungen, README oder CHANGELOG; eigene Ableitungen stehen unter „▸ Vorschlag" bzw. „▸ Hypothese". Diese Trennung ist nicht dekorativ: Für Angebote, deren Preise laut eigener Seite ausdrücklich noch nicht feststehen, würde ein Dokument mit erfundenen Zahlen genau die Glaubwürdigkeit beschädigen, die das Produkt zu seinem Kernversprechen gemacht hat. Der Risikoteil benennt entsprechend auch die unbequemste Lücke: Startseite und Kriterienseite werben mit „Bewerten" und „echten Bewertungen von echten Besuchern" – tatsächlich ist `Restaurant::$rating` ein redaktionelles Zahlenfeld im Admin-Formular, eine Review-Entity existiert nicht.
- **Map:** Kartenansicht der Locations. *(geplant)*

---

## [2026.08.09] – Dreiwertige Vorschlags-Antworten & Fehler-Tracking

### Changed
- **Restaurant vorschlagen – „Weiß nicht" ist jetzt eine eigene Antwort:** Barrierefreiheit, Ernährungsoptionen und Zahlungsmethoden waren 12 einfache Checkboxen; ein leeres Häkchen bedeutete dadurch zweierlei zugleich – „gibt es nicht" und „weiß ich nicht". Der alte Hint sagte das offen („Unbekannte Felder einfach frei lassen"), und das Admin-Detail zeigte es als „Nein / unbekannt" an. Für eine Barrierefreiheits-Plattform ist genau dieser Unterschied wesentlich: „kein barrierefreies WC" ist eine belastbare Information, „unbekannt" ist keine. Jede der 12 Fragen ist jetzt eine **Pflichtfrage mit Ja / Nein / Weiß nicht**, dargestellt als Segmented Control (echte Radio-Inputs als `sr-only` statt `hidden`, damit Tastatur- und Screenreader-Bedienung erhalten bleibt; sichtbarer Fokusring, Tap-Targets über 44 px). Der Wizard blockiert „Weiter", solange Fragen im aktuellen Schritt offen sind, markiert sie rot und springt hin – serverseitig sichert ein `NotNull`-Constraint ab (ungültiger Submit → 422). Neuer Enum `App\Enum\TriState`; bewusst nicht `?bool`, weil sich „Weiß nicht" sonst nicht von „noch nicht beantwortet" unterscheiden ließe und die Pflichtvalidierung damit unmöglich wäre. Das Admin-Detail zeigt Ja grün, Nein rot, Weiß nicht grau. Die `Restaurant`-Entity bleibt bei `bool` – beim Freigeben wird „Weiß nicht" als „Nein" übernommen, was Repository-Filter, den `RestaurantTransformer` (Boolean-Vertrag der iOS-API) und alle Restaurant-Templates unangetastet lässt. Migration `Version20260809000000` überführt `TINYINT(1)` nach `VARCHAR(10) NULL` (kein natives `ENUM` wegen MariaDB 10.5 auf Production) und übersetzt Bestandsdaten `1 → yes`, `0 → unknown`.

### Added
- **Fehler-Tracking mit Sentry:** Fehler auf Production waren bislang unsichtbar – Monolog schrieb nur nach `php://stderr`, wo niemand aktiv hinschaut. `sentry/sentry-symfony` meldet jetzt uncaught Exceptions und Monolog-Records ab `WARNING` an ein Sentry-Projekt in der **EU-Region** (Frankfurt). Das Bundle ist in `config/bundles.php` bewusst **nur für `prod`** registriert: lokale Entwicklung und die Test-Suite kennen die Extension gar nicht und können nichts senden. Der DSN kommt aus `SENTRY_DSN` und wird ausschließlich in der `.env.local` auf dem Server gesetzt – nicht im öffentlichen Repo; ein leerer Wert deaktiviert Sentry lautlos (Muster von `MOBILITEIT_API_KEY`). Datenschutzseitig: `send_default_pii: false` (keine IP-Adressen, Cookies, Header oder Nutzerdaten), `zend.exception_ignore_args` bleibt auf dem PHP-Default `On`, damit keine Funktionsargumente wie Passwörter in Stacktraces landen. 404/405/403/429 sind über `ignore_exceptions` gefiltert, sonst hätte Bot-Traffic die Quota geflutet. Sentry-Releases hängen über `release: 'endlech@%app.version%'` am CalVer-Parameter und ziehen bei jedem Release automatisch mit. Datenschutzerklärung um einen Abschnitt „Fehleranalyse (Sentry)" in allen vier Sprachen ergänzt.

---

## [2026.08.06] – Deployment-Automatisierung, Test-Suite & Bugfixes

### Added
- **Deployment über GitHub Actions & SSH:** Der Git-Button des Hosting-Panels ist abgelöst – **ein Merge nach `production` ist jetzt der Deploy**. Ein Runner öffnet eine SSH-Sitzung und lässt den Server sich selbst aktualisieren: `git reset --hard origin/production` + `git clean -fd` (entfernt, was nicht mehr im Repo steht – der Panel-Button kopierte nur und ließ gelöschte Dateien liegen), dann `composer install --no-dev --optimize-autoloader`, Doctrine-Migrationen und `cache:clear`. Zwei neue Dateien: `.github/workflows/cd.yml` (nur die Verbindung, Sparse-Checkout einer einzigen Datei, `concurrency`-Sperre gegen parallele Deploys) und `.github/deploy.sh` (die gesamte Logik, versioniert und mit `bash -n` prüfbar; `set -euo pipefail`, damit eine gescheiterte Migration den Lauf rot macht statt grün). Vorgeschalteter Job `verify-assets` baut `public/build` neu und vergleicht per `git status --porcelain` – da der Build im Repo liegt, fiele ein vergessenes `npm run build` sonst niemandem auf. `git clean` läuft ohne `-x`, alles Gitignorierte überlebt (`.env.local`, `config/jwt/*.pem`, `public/uploads/`, `var/`). Rollback ist ein Revert-Commit auf `production`, inklusive passender Assets aus demselben Commit. Kein Null-Downtime – für dieses Projekt bewusst akzeptiert. Die Waisen-Inventur gegen den Live-Server ist vorab gelaufen: 18 Waisen, ausschließlich echte Altlasten (JS-Dateien von vor der TypeScript-Umstellung, sechs veraltete `public/build/`-Hashes, die alte `tests/`-Gliederung, ein Cloudways-Platzhalter), und alles Schützenswerte – `.env.local`, JWT-Keys, sämtliche Nutzer-Uploads – nachweislich durch `.gitignore` gedeckt.

- **Sortier-Reihenfolge-Tests & Test-Gliederung nach Art:** Reihenfolge-Tests für die Restaurant-Sortierung (`?sort=rating|name|newest`) auf allen drei Ebenen – Repository (bislang fehlender `findPaginated('rating')`-Reihenfolge-Test), funktionaler Web-Controller (tatsächlich gerenderte Reihenfolge der Restaurant-Karten) und JSON-API (`data`-Reihenfolge + `meta.sort`, inkl. Fallback ungültiger Werte auf `rating`). Die Test-Suite ist jetzt nach Test-Art in Ordner gegliedert – `tests/Unit/` (ohne DB), `tests/Integration/` (KernelTestCase + DB) und `tests/Functional/` (WebTestCase) – mit je einer gleichnamigen `phpunit.dist.xml`-Testsuite (`php bin/phpunit --testsuite Unit|Integration|Functional`); `AbstractWebTestCase` bleibt im `tests/`-Root (Namespace `App\Tests`). 154 Tests, 544 Assertions.
- **Umfassende Test-Suite & CI:** Die automatisierte Testabdeckung wurde von 29 auf **146 Tests** (474 Assertions) ausgebaut – Unit-Tests (Services, Transformer, Enums, Twig-Extension), Integrationstests gegen MySQL (alle `RestaurantRepository::findPaginated`-Filter inkl. Nachtschicht- und `JSON_CONTAINS`-Logik, Upload-Services mit Temp-Dir-Isolation) und funktionale WebTestCase-Tests für sämtliche Web-, Admin- und `/api/v1`-Controller (inkl. Auth-Guards, CSRF-Pfade, Mailer-Versand). Test-Isolation über `dama/doctrine-test-bundle` (Transaktion-Rollback pro Test → wiederholbare Läufe). Neue Befehle `make test` / `make test-db-setup` und `composer test`. GitHub-Actions-Workflow (`.github/workflows/ci.yml`) führt PHPUnit (PHP 8.4 + MySQL-8.0-Service, JWT-Keypair) sowie TypeScript-Typecheck und ESLint bei jedem Push/PR aus. Basisklasse `tests/AbstractWebTestCase.php` mit Login-/Formular-/CSRF-Helfern.

### Fixed
- **Sprachen-Filter (`?lang_…`) warf 500er:** Der dokumentierte Sprachfilter auf `/restaurants` (z. B. `?lang_de=1`) nutzt die MySQL-Funktion `JSON_CONTAINS`, die nirgends als DQL-Funktion registriert war → `QueryException`. Neu: `App\Doctrine\JsonContainsFunction`, registriert in `config/packages/doctrine.yaml`.
- **Restaurant-Detailseite warf 500er ohne Nahverkehrs-API-Key:** `app.mobiliteit_api_key` löste über `%env(default::…)%` bei leerem Key zu `null` auf, was den `string`-Typehint von `PublicTransportService` brach (jede Detailseite mit Koordinaten betroffen). Fix: `%env(string:default::MOBILITEIT_API_KEY)%` castet zu `''` → dokumentierte Graceful-Degradation (leerer Key → keine Haltestellen) funktioniert wieder.
- **Admin-Vorschlag-Detailseite warf 500er:** `templates/admin/suggestion/show.html.twig` nutzt den `|u`-Twig-Filter, das Paket `twig/string-extra` war jedoch nicht installiert. Nachinstalliert.
- **Admin – Koordinaten-Präzision:** Breiten- und Längengrad im Restaurant-Formular werden nicht mehr auf 3 Nachkommastellen gerundet angezeigt (z. B. `5.94700000` → `5,947`), sondern mit voller Präzision von 8 Nachkommastellen – passend zu den DB-Spalten `DECIMAL(10,8)`/`DECIMAL(11,8)`. Ursache war der fehlende `scale`-Wert auf den `NumberType`-Feldern (`RestaurantType`); Default des `\NumberFormatter` sind 3 Nachkommastellen. Schützt auch beim Speichern vor Präzisionsverlust.

---

## [2026.06.19] – Mobile App, REST-API & PWA

### Added
- **PWA – Installierbare iPhone-App (Issue #83):** Endlech.lu lässt sich über Safaris „Zum Home-Bildschirm" als Progressive Web App installieren und startet dann im Vollbild ohne Browser-Chrome. Vollständiges Web App Manifest (`public/manifest.webmanifest`, `display: standalone`, `orientation: portrait`, Theme-Farbe Cyan), 11 App-Icon-Größen (57–512 px, inkl. maskable) reproduzierbar aus dem Logo erzeugt (`bin/generate-pwa-icons.sh`, macOS `sips`), alle iOS-spezifischen Meta-Tags (`apple-mobile-web-app-*`, `apple-touch-icon`) und `viewport-fit=cover` für Safe-Area-Insets (Notch/Home-Indicator). Service Worker (`public/sw.js`) mit Offline-Fallback-Seite (`public/offline.html`): Navigationen network-first, gebaute Assets stale-while-revalidate, `/api/` nie gecacht. Neue mobile Bottom-Navigation (`_bottom_nav.html.twig`, nur < 768 px, Tap-Targets ≥ 44 px, Home/Restaurants/Über uns/Profil) ersetzt die auf Mobil ausgeblendete Header-Navigation. Formularfelder erhalten auf kleinen Screens 16 px Schriftgröße gegen iOS-Auto-Zoom. Keine Backend-/DB-Änderung; alle PWA-Dateien locale-frei auf Root-Ebene.
- **REST-API für die iOS-App (Issue #87):** Versionierte, locale-freie REST/JSON-API unter `/api/v1/` als Backend für eine künftige native iOS-App. JWT-Authentifizierung via `lexik/jwt-authentication-bundle`. Endpunkte: `POST /auth/login` (Token), `POST /auth/register` (legt unverifizierten Nutzer an + E-Mail-Verifikation wie im Web), `GET /restaurants` (paginiert + alle Filter aus `findPaginated`: Barrierefreiheit, Ernährung, Küche, „offen jetzt", Stadt, Sprachen), `GET /restaurants/{id}` (volle Details inkl. Öffnungszeiten, Zahlung, Kontakt, Standort, Bestelloptionen), `GET /restaurants/{id}/images`, `GET /me` + `GET /me/submissions` (auth), `POST /restaurants` (auth, setzt `submittedBy`, unverifiziert). Explizite Transformer-Services (`App\Api\RestaurantTransformer`, `UserTransformer`) statt Serializer-Groups – `password`/Token werden strukturell nie ausgegeben. Einheitliche JSON-Fehler (`{error:{code,message}}`, 401 vs. 403 je nach Auth-Status) via `ApiExceptionSubscriber`. CORS (`nelmio/cors-bundle`) und IP-basiertes Rate-Limiting (`symfony/rate-limiter`, Login strenger) nur für `/api/v1`. Auto-generierte Swagger-UI unter `/api/docs` (`nelmio/api-doc-bundle`). 13 WebTestCase-Tests. Bestehende Web-App unverändert (eigener Routing-Import ohne `_locale`-Prefix).
- **Cookie-Consent-Banner (Issue #82):** DSGVO-konformes Banner, das beim ersten Besuch unten erscheint und über die Cookie-Nutzung informiert. „Akzeptieren"/„Ablehnen" speichern die Wahl 365 Tage im Cookie `cookie_consent`; danach erscheint das Banner nicht mehr. Footer-Link „Cookie-Einstellungen" öffnet es erneut. Banner verlinkt auf den Datenschutz-Abschnitt der Rechtliches-Seite (`#datenschutz`). Vollständig barrierefrei (Tastatur, ARIA-Rollen, Kontrast), responsiv und in 4 Sprachen (lb, de, fr, en). Stimulus-Controller `cookie_consent_controller.ts`, Partial `_cookie_banner.html.twig`. Nur auf öffentlichen Seiten (Admin ausgenommen).
- **Öffnungszeiten: Mehrere Zeitslots pro Tag (Issue #81):** Restaurants mit zwei Schichten (z. B. Mittag 12:00–14:30 und Abend 18:00–22:00) werden jetzt korrekt abgebildet. Pro Wochentag sind beliebig viele `OpeningHour`-Einträge möglich; ein Tag ohne Zeitfenster gilt als geschlossen. Admin-Formular gruppiert die Slots nach Tag mit „＋ Zeitfenster hinzufügen"- und Entfernen-Buttons (Stimulus). Detailseite zeigt alle Slots eines Tages als `12:00 – 14:30 · 18:00 – 22:00`. Der „Geöffnet"-Status und die nächste Öffnungszeit berücksichtigen alle Slots (inkl. Nachtschicht-Übertrag). `?open=1`-Filter angepasst. Erster PHPUnit-Test (`OpeningHoursServiceTest`). Migration entfernt UNIQUE-Constraint und `is_closed`-Spalte.

---

## [2026.03.22] – Küchen-Typen, Öffnungszeiten & Nahverkehr

### Added
- **Cuisine Multi-Select (Issue #77):** Küchen-Typ-Auswahl mit Autocomplete und Mehrfachauswahl. Neue `Cuisine` Entity mit ManyToMany-Relation statt einfachem String-Feld. Tom Select Autocomplete im Admin-Formular zum Suchen, Auswählen und Erstellen neuer Küchen-Typen. Neue API-Endpunkte (`/api/cuisines/search`, `/api/cuisines`). Checkbox-Filter in der Restaurant-Sidebar statt Freitext. Orange Cuisine-Badges auf Restaurant-Karten, Detail- und Startseite. 20 vordefinierte Küchen-Typen in Fixtures. Migration mit automatischer Datenmigration vom alten String-Feld.
- **Vorschlags-Wizard (Issue #76):** Multi-Step Wizard mit 5 Schritten für das Restaurant-Vorschlagsformular. 17 neue Felder auf der RestaurantSuggestion-Entity: Zahlung (acceptsCash, acceptsCard, acceptsPayconiq), Ernährung (isVegan, isVegetarian, isHalal), Sprachen (spokenLanguages), Kontakt (phone, email, website) und Social Media (instagramUrl, facebookUrl, tiktokUrl). Step-Indikator-Leiste mit automatischem Sprung zum ersten Fehler-Step. Stimulus-Controller für Step-Navigation. Alle neuen Felder werden bei Genehmigung auf das Restaurant übertragen.
- **Hero-Badges (Issue #74):** Rating & Sprach-Badges im Hero-Bereich der Restaurant-Detailseite. Farbcodiertes Rating-Badge (grün ≥7, amber ≥4, rot <4) und Sprach-Flag-Badges mit Glaseffekt. Neues Partial `_hero_badges.html.twig`, eingebunden in beide Hero-Varianten (Cover-Foto + Emoji-Fallback). Übersetzungen in 4 Sprachen (de, en, fr, lb).
- **Nahverkehr (Issue #65):** Barrierefreie Bus- & Tram-Haltestellen in der Nähe auf der Restaurant-Detailseite. Neue Felder `latitude`, `longitude`, `nearbyStopsNote` auf der Restaurant-Entity. PublicTransportService nutzt HAFAS API (cdt.hafas.de) mit Cache (24h) und Graceful Degradation. Template-Partial mit Haltestellen-Karten (Name, Linien-Badges, Distanz). Admin-Formular: Fieldset "Standort & Nahverkehr" mit Lat/Lng und Nahverkehrs-Hinweis. Übersetzungen in 4 Sprachen (de, en, fr, lb). Alle 11 Fixture-Restaurants mit echten Luxemburg-Koordinaten.
- **Öffnungszeiten (Issue #64):** Strukturierte Öffnungszeiten pro Wochentag mit automatischer Berechnung des Open/Closed-Status. OpeningHour Entity, OpeningHoursService, Admin-Formular mit 7-Tage-Tabelle, Wochenplan auf Detailseite mit hervorgehobenem heutigem Tag, dynamischer Badge auf Karten und Liste. Nachtschichten und Ruhetage werden korrekt behandelt. Manueller isOpen-Boolean entfernt.
- **Behindertenparkplatz (Issue #66):** Neues Barrierefreiheits-Kriterium `hasDisabledParking`. Filter-Checkbox in Sidebar, Badge auf Restaurant-Karten, Kachel auf Detailseite, Icon in Admin-Tabelle, Checkbox im Admin-Formular. Übersetzungen in 4 Sprachen (de, en, fr, lb). 5 Fixture-Restaurants mit Parkplatz.
- **Profil: Eingereichte Restaurants (Issue #63):** Neue Sektion "Meine Einreichungen" auf der Profilseite zeigt vom Nutzer eingereichte Restaurants mit Verifizierungsstatus. Neues `submittedBy`-Feld auf der Restaurant-Entity (ManyToOne User, SET NULL). Bei Genehmigung eines Community-Vorschlags wird der Einreicher automatisch gesetzt. Übersetzungen in 4 Sprachen (de, en, fr, lb).
- **Admin Dashboard Statistiken (Issue #62):** Erweitertes Dashboard mit 7 Stat-Karten (Restaurants, Verifizierte, Offene Vorschläge, Benutzer, Restaurants diesen Monat, Benutzer diesen Monat, Fotos). Tabellen für zuletzt hinzugefügte Restaurants und zuletzt registrierte Benutzer. Neuer `AdminStatsService` für zentralisierte Statistik-Abfragen. Dashboard-Route in eigenen `AdminDashboardController` ausgelagert. Übersetzungen in 4 Sprachen (de, en, fr, lb).
- **Neue Lieferplattformen (Issue #67):** Wolt, Wedely und Goosty als Bestelloptionen. SVG-Logos für Marken-Plattformen auf der Detailseite. Emoji-Fallback für generische Optionen (Telefon, Webseite, Andere).
- **App-Version im Footer:** Versionsnummer wird jetzt im Footer neben dem Copyright angezeigt. Neuer `app.version` Parameter als Twig-Global.

---

## [2026.03.17] – Profil, Cover-Fotos & About-Seite

### Added
- **About-Seite aktualisiert (Issue #56):** Neuer Meilenstein „März 2026 — Erste Live-Version" in der Timeline. Gründer-Foto vorbereitet (Fallback auf Initialen). Übersetzungen in 4 Sprachen aktualisiert.
- **Gründer-Foto:** `public/uploads/team/michael.jpg` wird jetzt im Repository getrackt (gitignore-Ausnahme für statische Team-Assets).
- **Benutzerprofil (Issue #54):** Profilseite für eingeloggte Nutzer zum Anzeigen/Bearbeiten von Name, E-Mail und Profilbild. Passwort-Änderung mit Prüfung des aktuellen Passworts. Avatar-Upload (JPG/PNG/WebP, max. 2 MB) mit Initialen-Fallback. Avatar + Profil-Link in der Navigation. i18n in allen 4 Sprachen (lb, de, fr, en).
- **Titelbild / Cover-Foto (Issue #44):** Das erste Bild eines Restaurants dient automatisch als Cover-Foto. Drag & Drop Sortierung im Admin-Panel (SortableJS). Cover-Foto als Hero-Bild auf Detailseite und Thumbnail in Listenansicht & Homepage.
- **Wickeltisch-Filter (Issue #41):** Neues Barrierefreiheits-Kriterium `hasChangingTable`. Kachel auf Detailseite, Filter-Checkbox in Sidebar, Badge auf Restaurant-Karten.
- **Kontaktdaten & Social Media (Issue #42):** Telefon, E-Mail, Webseite mit direkten Aktions-Links. Instagram, Facebook, TikTok mit Marken-SVG-Icons. Neue Sektion auf Detailseite, neues Fieldset im Admin-Formular.
- **Bestelloptionen (Issue #43):** Plattformen (Uber Eats, Deliveroo, Just Eat, Telefon, Webseite, Andere) pro Restaurant. CTA-Buttons auf Detailseite, dynamische Collection im Admin-Formular.
- **Ernährungsoptionen (Issue #45):** Vegan, Vegetarisch, Halal pro Restaurant. Badges auf Karten, Filter in Sidebar, Sektion auf Detailseite.
- **Gesprochene Sprachen (Issue #40):** Luxemburgisch, Deutsch, Französisch, Englisch, Portugiesisch, Andere. Flaggen-Badges, Sprachfilter (AND-Verknüpfung), Admin-Checkboxen.

### Changed
- **TypeScript-Migration:** Alle JS-Assets auf TypeScript migriert. Webpack Encore `enableTypeScriptLoader()`, ESLint Flat Config, npm-Scripts `typecheck`/`lint`/`lint:fix`, `make lint` Target.
- **Cover-Foto Sortierung:** `Restaurant::$images` OrderBy auf `sortOrder ASC` geändert. `ImageUploadService::reorderAfterDelete()` für konsekutive Sortierung.

### Fixed
- **OrderingOptionType:** Choice-Closures akzeptieren jetzt String-Werte korrekt (Issue #44).

---

## [2026.03.08e] – Restaurant-Fotos

### 🚀 Features
- **Bildergalerie:** Fotos pro Restaurant auf der Detailseite (GLightbox-Lightbox).
- **Thumbnail:** Erstes Foto als Vorschau-Bild auf der Restaurantliste.
- **Admin-Upload:** Mehrere Fotos gleichzeitig hochladen (jpg, png, webp, max. 5 MB).
- **Admin-Löschung:** Einzelne Fotos per Hover-Button entfernen.
- **Alt-Texte:** Barrierefreie Bildbeschreibungen für alle Fotos.

### 🛠 Tech
- Entity `RestaurantImage` (ManyToOne zu Restaurant, CASCADE DELETE).
- `ImageUploadService` – Upload & Löschung (Symfony-nativ, kein VichUploaderBundle).
- GLightbox via npm für Lightbox-Galerie.
- Migration `Version20260308110000`.

---

## [2026.03.08d] – Filterfunktion für Lokale

### 🚀 Features
- **Barrierefreiheits-Filter:** Checkboxen für ♿ Rollstuhlgerecht, 🚻 Barrierefreies WC, 🐕 Assistenzhund, 💡 Helle Beleuchtung.
- **Status-Filter:** „Nur geöffnete Lokale" Checkbox.
- **Ort-Filter:** Freitext-Suche nach Stadt (LIKE).
- **Küchen-Filter:** Freitext-Suche nach Küchentyp (LIKE).
- **Aktive Filter:** Chip-Zeile über Ergebnissen + „Alle zurücksetzen"-Link in der Sidebar.
- **Filter-Persistenz:** Sort- und Pagination-Links behalten alle aktiven Filter bei.

### 🛠 Tech
- **Repository:** `findPaginated()` auf `array $filters` umgestellt (skalierbar, 8 Filter-Keys).
- **Controller:** 8 Query-Parameter ausgelesen und als `$filters`-Array weitergereicht.

---

## [2026.03.08c] – Verifiziertes Lokal
*Blaues Verifikations-Badge für vom Endlech.lu-Team geprüfte Restaurants.*

### 🚀 Features
- **Verifikations-Badge:** Blauer Haken (Cyan-600) für verifizierte Restaurants auf Karte und Detailseite.
- **Tooltip:** „Von Endlech.lu persönlich vor Ort geprüft" via Browser-Tooltip.
- **Filter:** Listenansicht filtert nach „Nur verifizierte Lokale" (?verified=1).
- **Admin:** Verifikations-Checkbox im Bearbeitungsformular mit Auto-Stamping von Datum + Admin-User.
- **Admin:** Quick-Toggle-Button in der Restaurants-Übersicht (verifiziert/unverifiziert).
- **Admin:** Stat-Card „Verifizierte Lokale" im Dashboard.

### 🛠 Tech & Config
- **Entity:** `isVerified`, `verifiedAt`, `verifiedBy` zur `Restaurant`-Entity hinzugefügt.
- **Migration:** `Version20260308100000` – fügt `is_verified`, `verified_at`, `verified_by_id` zur `restaurant`-Tabelle hinzu.
- **Route:** `admin_restaurant_toggle_verified` POST `/admin/restaurants/{id}/verifizieren`.
- **Partial:** `templates/partials/_verified_badge.html.twig` – wiederverwendbares Badge-Template.
- **Fixtures:** 3 Restaurants als verifiziert markiert (Pizzeria Bella Vista, Sushi Zen, Green Bowl).

---

## [2026.03.08b] – Zahlungsmethoden
*Zahlungsmethoden pro Restaurant (Bargeld, Karte, Payconiq).*

### 🚀 Features
- **Zahlungsmethoden:** Drei neue Boolean-Felder in der `Restaurant`-Entity (`acceptsCash`, `acceptsCard`, `acceptsPayconiq`).
- **Detailseite:** Neue Sektion „Zahlungsmethoden" auf `/restaurants/{id}` mit farbigen Badges pro Methode (Grün = akzeptiert, Payconiq in Markenfarbe `#FF4612`).
- **Admin-Formular:** Neue Fieldset „Zahlungsmethoden" mit drei Checkboxen im Restaurant-Bearbeitungsformular.
- **Fixtures:** Alle 11 Fixture-Restaurants mit realistischen Zahlungsmethoden-Daten versehen.

### 🛠 Tech & Config
- **Migration:** `Version20260308000000` – fügt `accepts_cash`, `accepts_card`, `accepts_payconiq` (TINYINT) zur `restaurant`-Tabelle hinzu.

---

## [2026.03.08]
*Brevo Mailer Integration für Transaktions-E-Mails.*

### 🚀 Features
- **Brevo Integration:** `symfony/brevo-mailer` als Produktions-Mail-Provider installiert und konfiguriert.
- **E-Mail-Konfiguration:** Zentraler Absender (`noreply@endlech.lu`) über `mailer.yaml` und Umgebungsvariablen konfigurierbar.
- **Base E-Mail-Template:** Wiederverwendbares Basis-Layout (`email/base.html.twig`) mit Endlech.lu Branding (Gradient-Header, Footer).
- **Fehlerbehandlung:** Try/Catch für `TransportExceptionInterface` in allen E-Mail-sendenden Controllern mit benutzerfreundlichen Flash-Nachrichten.

### 🛠 Tech & Config
- **Dependency:** `symfony/brevo-mailer` v8.0 hinzugefügt.
- **Mailer Config:** Globaler Absender via `envelope.sender` und `headers.From` in `config/packages/mailer.yaml`.
- **Umgebungsvariablen:** `MAILER_SENDER_ADDRESS` und `MAILER_SENDER_NAME` in `.env` für konfigurierbare Absenderadresse.
- **Dev-Umgebung:** `.env.dev` nutzt Mailpit (`smtp://localhost:1025`) für lokales E-Mail-Testing.
- **Templates:** Verification-E-Mail refactored, nutzt jetzt `email/base.html.twig` als Basis-Layout.
- **Controller:** `RegistrationController` und `EmailVerificationController` nutzen globale Absender-Konfiguration statt hardcoded Adressen.

---

## [2026.03.01]
*Admin-Panel für die Verwaltung von Restaurants (CRUD).*

### 🚀 Features
- **Admin-Panel:** Neuer Admin-Bereich unter `/admin` für ROLE_ADMIN Benutzer.
- **Dashboard:** Admin-Dashboard mit Restaurant-Statistiken und Schnellaktionen.
- **Restaurant CRUD:** Restaurants erstellen, bearbeiten und löschen über `/admin/restaurants`.
- **Formular:** `RestaurantType`-Formular mit allen Restaurant-Feldern (Name, Stadt, Küche, Emoji, Bewertung, Status, Barrierefreiheits-Checkboxen, dynamische Hinweise).
- **Barrierefreiheits-Hinweise:** Dynamisches Hinzufügen/Entfernen von Hinweisen im Format `ok:Text` / `warn:Text` via Stimulus-Controller.
- **Navigation:** "Admin"-Link in der Hauptnavigation für Admin-Benutzer.
- **Sicherheit:** `/admin`-Bereich via `access_control` und `#[IsGranted('ROLE_ADMIN')]` geschützt.
- **CSRF-Schutz:** Löschen von Restaurants mit CSRF-Token-Validierung und Bestätigungsdialog.

### 🛠 Tech & Config
- **Controller:** `AdminRestaurantController` mit 5 Aktionen (Dashboard, Index, New, Edit, Delete).
- **Form:** `RestaurantType` mit CollectionType für dynamische accessibilityNotes.
- **Stimulus:** `collection_form_controller.js` für dynamische Formularfelder.
- **Templates:** Admin-Layout mit Sidebar-Navigation (`admin/base.html.twig`), 5 Admin-Templates.
- **Security:** `access_control`-Regel für `/admin`-Pfad in `security.yaml`.

---

## [2026.02.28]
*Startseite als Landing Page neu gestaltet. Detailseite für einzelne Restaurants.*

### 🚀 Features
- **Startseite:** Komplette Neugestaltung als Landing Page mit Hero-Section, „So funktioniert's" (3 Schritte), Top-6 Restaurant-Vorschau, „Warum Endlech.lu?" Wertversprechen und CTA-Banner.
- **Backend:** `RestaurantRepository::findTopRated(int $limit)` für die Top-bewerteten Restaurants.
- **Backend:** `HomeController` zeigt jetzt Top-6 Restaurants statt alle und übergibt Gesamtanzahl ans Template.
- **UI:** Restaurant-Karten auf der Startseite mit Barrierefreiheits-Icons (♿ 🚻 🐕 💡).
- **UI:** Responsive 3-Spalten-Grid (1 Spalte mobil, 2 Tablet, 3 Desktop).
- **CTA:** „Restaurants entdecken" → `/restaurants`, „Mitmachen" / „Restaurant vorschlagen" → `/register`.

### Vorige Änderungen (2026.02.28)
*Detailseite für einzelne Restaurants unter `/restaurants/{id}`.*

### 🚀 Features
- **Backend:** `RestaurantController::show()` mit Route `/restaurants/{id}` (Name: `app_restaurant_show`).
- **Backend:** Automatische 404-Antwort bei nicht existierender Restaurant-ID (Symfony Entity Value Resolver).
- **UI:** Template `restaurant/show.html.twig` mit Emoji-Hero, Status-Badge, Bewertung, Barrierefreiheits-Übersicht (4 Kriterien) und Hinweisen (ok/warn).
- **UI:** Responsive Layout (single-column, max-w-3xl) mit bestehendem Design (Cyan/Purple Gradient).
- **Linking:** "Details ansehen" Links in `restaurant/index.html.twig` und `home/index.html.twig` verlinken jetzt auf die Detailseite.

---

## [2026.02.27]
*Restaurant-Listenansicht unter `/restaurants` mit Pagination und Sortierung.*

### 🚀 Features
- **Backend:** `RestaurantController` mit Route `/restaurants` (Name: `app_restaurant_index`).
- **Backend:** Paginierung via Doctrine `Paginator` (6 Ergebnisse pro Seite).
- **Backend:** Sortierung nach Bewertung (Standard), Name (A–Z) und Neueste via URL-Parameter `?sort=`.
- **UI:** Dediziertes Template `restaurant/index.html.twig` mit Restaurant-Karten, Barrierefreiheits-Icons, Pagination-Navigation und Leer-Zustand.
- **Data:** 3 neue Fixture-Restaurants (Trattoria Roma/Ettelbruck, Green Bowl/Cloche d'Or, Brasserie du Grund/Grund) – jetzt 11 Einträge insgesamt.
- **Nav:** "Restaurants finden" in der Navigation verlinkt jetzt auf `/restaurants`.

### 🛠 Tech & Config
- **Repository:** `RestaurantRepository::findPaginated(string $sort, int $page, int $limit)` hinzugefügt.
- **Data:** `UserFixtures` mit 3 Test-Usern (Admin, verifiziert, unverifiziert) und korrekt gehashten Passwörtern (Symfony PasswordHasher).

---

## [2026.02.25]
*Platform-Launch: Overlay entfernt, echte Datenbank-Anbindung für Restaurant-Karten.*

### 🚀 Features
- **Launch:** "Coming Soon" Overlay entfernt – die Plattform ist jetzt live.
- **Backend:** `Restaurant`-Entity mit Barrierefreiheits-Feldern (Rollstuhl, WC, Assistenzhund, Beleuchtung).
- **Backend:** Doctrine-Migration für die `restaurant`-Tabelle (MySQL 8.0).
- **Data:** 8 Luxemburger Restaurants als initiale Fixtures (Luxembourg-Ville, Esch-Belval, Dudelange, Kirchberg, Grevenmacher, Diekirch, Strassen, Remich).
- **UI:** Dynamische Restaurant-Karten via DB-Abfrage statt hardcoded HTML.
- **UI:** Empty-State bei leerer Restaurantliste.

### 🛠 Tech & Config
- **Dependency:** `doctrine/doctrine-fixtures-bundle` als Dev-Abhängigkeit hinzugefügt.
- **Controller:** `HomeController` injiziert `RestaurantRepository` und übergibt `$restaurants` ans Template.

---

## [2026.01.13]
*Initialer Projektstart und UI-Implementation.*

### 🚀 Features
- **UI:** "Coming Soon" Overlay mit Glassmorphism-Effekt und Animationen implementiert.
- **Layout:** Responsives Grid-Layout mit Sidebar-Filtern und Restaurant-Karten erstellt.
- **Assets:** Logo `images/logo.png` eingebunden.
- **Design:** Modernes Farbschema (Cyan/Purple) definiert.

### 🛠 Tech & Config
- **Core:** Symfony 7 Projektstruktur aufgesetzt.
- **Frontend:** Webpack Encore mit PostCSS und Tailwind CSS konfiguriert.
- **Fix:** Tailwind-Build Prozess repariert (`postcss.config.js` erstellt).
- **Templates:** Base-Layout (`base.html.twig`) mit Navigation und Footer erstellt.

### 📝 Dokumentation
- `README.md` im Mika+ Hub Style erstellt.
- `CHANGELOG.md` mit CalVer-Versionierung initiiert.

---
