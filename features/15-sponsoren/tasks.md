# 15 · Sponsoren — Aufgabenplan

Status: `tasked` · Stand: 2026-10-28

Ebenen laufen in Reihenfolge. `[P]` heißt: innerhalb dieser Ebene unabhängig von den
anderen `[P]`-Aufgaben, darf parallel an einen Subagenten gehen.

Nach jeder Ebene läuft der Verifikationsbefehl. **Rot heißt anhalten.**
Aufgaben mit Logik beginnen mit einem Test, der rot ist, bevor der Code ihn grün macht.

**Verifikation nach jeder Ebene** (Stack-Profil `symfony-doctrine`, an das Projekt angepasst —
AssetMapper statt Encore, siehe `CLAUDE.md`):

```bash
vendor/bin/php-cs-fixer fix --dry-run --diff     # Stil, Exit ≠ 0 = etwas zu tun
php bin/console lint:container
php bin/console lint:twig templates/
php bin/console doctrine:schema:validate --skip-sync
php bin/phpunit tests/Unit                       # Zahl der Tests ablesen — null ist rot
```

Nach Ebene 3 und vor der Übergabe zusätzlich `make test` (baut die Assets, volle Suite gegen die
Testdatenbank).

## Ebene 1 · Fundament — Daten und Konfiguration

- [x] **T01** · Konfiguration in `config/services.yaml`: Uhr-Dienst `app.sponsor_clock` (Produktion:
      Systemuhr; `when@test`: verstellbare Uhr, Zeitzone `Europe/Luxembourg`), Schnittstelle
      `App\Sponsor\SponsorSource` → `SponsorRegistry`; `when@test` → eine austauschbare Quelle im
      Speicher (`tests/Support/Sponsor/InMemorySponsorSource.php`, öffentlich, Vorgabe **leer**) —
      Grundlage für T04–T10 (Entscheidungen #1, #2)
- [x] **T02** `[P]` · Ablage der Logos: `assets/images/sponsors/` für die Produktion (heute ohne
      Datei, mit kurzem Hinweis in `CLAUDE.md` statt Platzhalterdatei, damit nichts mitausgeliefert
      wird); Testlogos (PNG und WebP, darunter ein sehr breites 8 : 1 und ein fast quadratisches)
      unter `tests/Fixtures/Sponsor/logos/`, die AssetMapper **nur im Testlauf** unter demselben
      logischen Pfad `images/sponsors/` kennt (`asset_mapper.yaml`, `when@test`) — Grundlage für T06,
      T12–T15; `EC-04`
- [x] **T03** `[P]` · Enum `App\Enum\SponsorshipTerm` (`monthly`, `yearly`, `transKey()`, `values()`);
      `OrganisationWaitlistEntry`: Zugriffe „gewählte Laufzeit“ und „alte Werte“, Prüfregel im Typ
      `company` auf höchstens einen Wert aus `SponsorshipTerm`; `SponsorshipInterest` bleibt als
      Lesehilfe für Altdaten (Kommentar). Tests zuerst: Unit-Test der Zugriffe mit alten, neuen und
      gemischten Werten — `AK-37, AK-38, AK-39`

## Ebene 2 · Server — Logik und Validierung

- [x] **T04** · Wertobjekte `App\Sponsor\Sponsor` und `SponsorPeriod` (Felder aus `design.md`, kein
      Feld für Betrag, Laufzeitart oder Person), Schnittstelle `SponsorSource` (`entries()`,
      `removedSlugs()`), Produktionsquelle `SponsorRegistry` mit leerer Liste und Kommentar, wie ein
      Eintrag aussieht — `AK-14, AK-44, AK-45`
- [x] **T05** `[P]` · `SponsorDirectory`: Zustände aktiv · ehemalig · unsichtbar nach dem Kalendertag
      in `Europe/Luxembourg`, Ende einschließlich; Sortierung der aktiven nach Beginn des laufenden
      Zeitraums, Gleichstand nach gefaltetem Namen; ehemalige nach letztem Ende absteigend;
      Footer-Auswahl (erste zwölf aktive); Suche nach Slug (nur sichtbare); „entfernt?“ über
      `removedSlugs()`; „gibt es aktive oder ehemalige?“. Tests zuerst, mit verstellbarer Uhr:
      23:59/00:00 am Endtag, Nacht der Sommerzeitumstellung, Pause und Wiederkehr, 13 aktive,
      gleicher Beginn, nur künftiger Zeitraum, ein Tag Sponsoring — `AK-02, AK-06, AK-15, AK-21,
      AK-23, AK-24, AK-25, EC-01, EC-02, EC-03, EC-07, EC-08, EC-12`
- [x] **T06** `[P]` · `SponsorRules`: Pflichtangaben, Slug-Muster und Eindeutigkeit, Name ≤ 80,
      Zeiträume geordnet und ohne Überlappung (nur der letzte offen), Ende nicht vor Beginn, Zitat
      ≤ 300 Zeichen und nur mit Sprachcode, Website `https://`, Logodatei vorhanden, **Endung und
      Dateisignatur PNG/WebP**, je ≤ 25 KB, die zwölf größten zusammen ≤ 150 KB; jede Verletzung
      als Satz mit Sponsor und Angabe. Prüflauf `SponsorRegistryTest` über die **Produktionsquelle**
      plus Gegenproben mit absichtlich fehlerhaften Einträgen (auch SVG unter `.png`-Namen) —
      `AK-10, AK-19, AK-27, AK-28, EC-05`
- [x] **T07** `[P]` · `OrganisationWaitlistType`: Feld `sponsorshipTerm` (zwei Radios, nicht Pflicht,
      ohne leere dritte Antwort) ersetzt `sponsorshipInterests`; Aufbau beim Typwechsel (`PRE_SUBMIT`,
      `PRE_SET_DATA`) wie bisher. Tests zuerst: Funktionstest „monatlich gespeichert“, „leer
      gespeichert“, „altes Format untergeschoben → 422, keine Zeile, keine Mail“ in
      `OrganisationControllerTest` (bestehende Tests mit `sponsorshipInterests` umstellen) —
      `AK-37, AK-38`

## Ebene 3 · Schnittstellen

- [x] **T08** · `SponsorController` mit `app_sponsor_index` (`/sponsoren`) und `app_sponsor_show`
      (`/sponsoren/{slug}`, Requirement aus `design.md`): sichtbarer Sponsor → Seite; entfernter →
      301 auf die Übersicht; unbekannt oder noch nicht begonnen → 404. Tests zuerst
      (`tests/Functional/Controller/SponsorControllerTest.php`) — `AK-22, AK-23, AK-43`
- [x] **T09** `[P]` · Twig-Erweiterung `SponsorExtension` (Muster `ComparisonExtension`):
      Footer-Auswahl, alle aktiven, alle ehemaligen, Zahl der aktiven, „gibt es welche?“, Zeiträume
      eines Sponsors. Unit-Test — `AK-05, AK-06, AK-32`
- [x] **T10** `[P]` · Auffindbarkeit: `SeoRegistry` (feste Seite `app_sponsor_index`, abgeleitete
      Seiten für `app_sponsor_show`, beide Routen indexierbar), `SitemapGenerator` nimmt die
      sichtbaren Sponsoren aus `SponsorDirectory` auf; Zählprüfläufe nachziehen
      (`SeoRegistryTest` 20 → 21, `SitemapGeneratorTest`, `RobotsTxtTest`,
      `Qa10SitemapBestandTest`); neuer Test: aktiver und ehemaliger Sponsor in der Sitemap, künftiger
      und entfernter nicht — `AK-40, AK-41`

## Ebene 4 · Oberfläche

Jede Seite braucht vier Zustände: leer, ladend, Fehler, gefüllt. Ladend entfällt hier überall
(server-gerendert, nichts wird nachgeladen) — das steht so in `design.md` und wird in jeder Aufgabe
nicht neu entschieden.

- [x] **T11** · Katalogschlüssel in **allen fünf Sprachen** (lb, de, fr, en, pt), in einem Zug, damit
      die folgenden Aufgaben nur Templates anfassen: Block `sponsor:` (Übersicht, Seite, Footer,
      „nicht bekommt“, Verwendung, Zeiträume, leere Zustände); `organisation.company.package_*`;
      `organisation.form.sponsorship_term` + `organisation.sponsorship_term.*`;
      `admin.waitlist.legacy_sponsorship`; `open.finance.sponsors_link`; in `press.*.yaml`
      `facts.sponsors`, `facts.sponsors_none`, `facts.sponsors_link`. Entfernen:
      `organisation.company.formats_title`, `format_1…4_*`, `organisation.form.sponsorship_interests`.
      Umformulieren: `organisation.company.intro` („als Sponsor genannt“), `organisation.selector.company`
      (ohne „mit Ihrem Team“) — `AK-11, AK-13, AK-16, AK-30, AK-32, AK-33, AK-34, AK-37`
- [x] **T12** `[P]` · Teilstücke `templates/sponsor/_logo.html.twig` (weiße Kachel, feste Fläche,
      `object-contain`, `loading="lazy"`, `width`/`height`, `alt` = Name), `_logo_row.html.twig`,
      `_not_included.html.twig`, `_periods.html.twig` (Monat und Jahr in der Seitensprache) —
      `AK-02, AK-04, AK-10, AK-29, EC-04`
- [x] **T13** `[P]` · Footer: Bereich „Sponsoren“ in `partials/_footer.html.twig` mit drei Zuständen
      (nie einer · nur ehemalige · aktive, ab 13 die ältesten zwölf), Links „Alle Sponsoren“ und
      „Sponsor werden →“; Funktionstest `tests/Functional/Sponsor/FooterSponsorsTest.php` (Startseite,
      Restaurantliste, Detailseite, `/open`, Impressum, fünf Sprachen; Tastatur und Name als
      Linktext) — `AK-01, AK-03, AK-04, AK-05, AK-06, AK-07`
- [x] **T14** `[P]` · Übersicht `templates/sponsor/index.html.twig`: Paket, „bekommt“, „nicht
      bekommt“, Ausschlussregel, Verwendung mit Link auf `/open`, aktive (alle), „Bisher unterstützt
      von“, Handlungsaufruf; Zustände leer · nur ehemalige · gefüllt. Funktionstest
      `tests/Functional/Sponsor/SponsorIndexTest.php` — `AK-11, AK-12, AK-13, AK-15`
- [x] **T15** `[P]` · Sponsorenseite `templates/sponsor/show.html.twig`: Kopf, Zeiträume, Zitat mit
      `lang` und Zeichnung, Verwendung, „nicht bekommt“, Website-Link nur aktiv (`rel="sponsored
      noopener"`, kein `target`), Handlungsaufruf; Zustände aktiv · ehemalig · ohne Zitat · ohne
      Website. Funktionstest `tests/Functional/Sponsor/SponsorShowTest.php` — `AK-16, AK-17, AK-18,
      AK-19, AK-20, AK-21`
- [x] **T16** `[P]` · Unternehmensseite: Paketblock statt Formatraster in
      `organisation/_section_company.html.twig`, Logoreihe über der Formularkarte in
      `organisation/type.html.twig` (nur Typ Unternehmen, nur mit aktivem Sponsor), Feld
      „Interesse an einem Sponsoring“ in `organisation/_form.html.twig`. Funktionstest
      `tests/Functional/Sponsor/CompanyPageTest.php` (Paket, Reihe an/aus, Ausschlussregel und
      „Auch ohne Geld“ unverändert, Formular ohne JavaScript) — `AK-31, AK-33, AK-35, AK-36, AK-37`
- [x] **T17** `[P]` · Verwaltung und interne Meldung: Laufzeit als Abzeichen und alte Werte mit
      Vermerk „frühere Angabe“ in `admin/waitlist/organisation_show.html.twig`; Laufzeit übersetzt
      (Deutsch) und alte Werte mit Vermerk in `email/organisation/internal_notification.html.twig`.
      Funktionstest in `tests/Functional/Sponsor/WaitlistLegacyTest.php` (Eintrag mit altem Format
      öffnen → keine Fehlerseite, Werte lesbar) — `AK-38, AK-39`
- [x] **T18** `[P]` · Weitere Orte: Link „Wer uns finanziert →“ im Block Finanzen von
      `open/index.html.twig` (außerhalb der Sperrbedingung), Zeile „Sponsoren“ in
      `press/_facts.html.twig`. Funktionstest `tests/Functional/Sponsor/SponsorMentionsTest.php`
      (auch während der Quartalssperre; ohne Sponsor „Derzeit keine“) — `AK-30, AK-32`

## Ebene 5 · Feinschliff

- [x] **T19** · Prüfläufe über das ganze Feature in `tests/Functional/Sponsor/SponsorIntegrityTest.php`:
      Hauptinhalt von Restaurantliste (Sortierungen, Filter), Detailseite, Startseite und Datensatz
      mit und ohne Sponsoren gleich; kein Sponsor im `<main>` der Detailseite; kein Eurobetrag,
      kein „monatlich“/„jährlich“ bei einem einzelnen Sponsor (Footer, Seiten, Faktenblatt, fünf
      Sprachen); alte Formatnamen auf keiner öffentlichen Seite; keine Datei von fremder Adresse;
      kein Messauslöser am Website-Link; Sponsorenpfad passiert `CollectPayloadNormalizer` —
      `AK-08, AK-09, AK-14, AK-34, AK-42, AK-46, AK-47`
- [x] **T20** · Barrierefreiheit und Randfälle: neue Seiten in die Prüfläufe aus Feature 02 aufnehmen
      (Überschriftenkette, Landmarken, Namen), Footer mit 12 Logos bei 320 px ohne waagerechtes
      Scrollen, sehr breites Logo, Name mit „Ëmil & Fils S.à r.l.“, Seiten ohne JavaScript; im
      Browser: Logos bei 390 px auf Startseite und Restaurantliste erst beim Scrollen geladen —
      `AK-04, AK-10, EC-04, EC-05, EC-06, EC-09, EC-11`
- [x] **T21** · Was außerhalb des Codes mitzieht (Tabelle in `design.md`): `CLAUDE.md` (Abschnitt
      Feature 15 mit Anleitung „Sponsor eintragen · beenden · entfernen“ und den Fallstricken),
      `docs/prd.md`, `docs/data-model.md`, `docs/datenschutz.md` (Verarbeitung „Nennung von
      Sponsoren“, OF-03), `docs/app-shell.md`, Vermerke in `features/10-sitemap-robots/spec.md` und
      `features/B15-organisations-wartelisten/spec.md` — `AK-26, AK-43`
- [ ] **T22** · Nach dem Deploy, beim Betreiber: in Umami die Aufrufe einer Sponsorenseite für einen
      Monat über alle Sprachen ablesen (erst möglich, wenn es einen Sponsor gibt) — `AK-48`

## Abdeckung

Abgegangen an `spec.md`, Kriterium für Kriterium.

| AK | Aufgaben |
|---|---|
| AK-01 | T13 |
| AK-02 | T05, T12 |
| AK-03 | T13 |
| AK-04 | T12, T13, T20 |
| AK-05 | T09, T13 |
| AK-06 | T05, T09, T13 |
| AK-07 | T13 |
| AK-08 | T19 |
| AK-09 | T19 |
| AK-10 | T06, T12, T20 |
| AK-11 | T11, T14 |
| AK-12 | T14 |
| AK-13 | T11, T14 |
| AK-14 | T04, T19 |
| AK-15 | T05, T14 |
| AK-16 | T11, T15 |
| AK-17 | T15 |
| AK-18 | T15 |
| AK-19 | T06, T15 |
| AK-20 | T15 |
| AK-21 | T05, T15 |
| AK-22 | T08 |
| AK-23 | T05, T08 |
| AK-24 | T05 |
| AK-25 | T05 |
| AK-26 | T21 (Anleitung), Struktur aus T04, T10, T11 |
| AK-27 | T06 |
| AK-28 | T06 |
| AK-29 | T12 |
| AK-30 | T11, T18 |
| AK-31 | T16 |
| AK-32 | T09, T11, T18 |
| AK-33 | T11, T16 |
| AK-34 | T11, T19 |
| AK-35 | T16 |
| AK-36 | T16 |
| AK-37 | T03, T07, T11, T16 |
| AK-38 | T03, T07, T17 |
| AK-39 | T03, T17 |
| AK-40 | T10 |
| AK-41 | T10 |
| AK-42 | T19 |
| AK-43 | T08, T21 |
| AK-44 | T04 |
| AK-45 | T04 |
| AK-46 | T19 |
| AK-47 | T19 |
| AK-48 | T22 |

| EC | Aufgaben |
|---|---|
| EC-01, EC-02, EC-03, EC-07, EC-08, EC-12 | T05 |
| EC-04 | T02, T12, T20 |
| EC-05 | T06, T20 |
| EC-06 | T20 (Entscheidung #3 in `design.md`: Prüfsumme im Dateinamen) |
| EC-09 | T20 |
| EC-10 | strukturell durch T04 (kein Bezug zur Warteliste), Prüfung in T19 mit AK-45 |
| EC-11 | T15, T20 |

**AK ohne Aufgabe:** keine.
**Aufgabe ohne AK:** T01 (Konfiguration, Grundlage für T04–T10), T02 (Ablage der Logos, Grundlage
für T06 und T12–T15) — zulässig.

## Parallelisierung

- **Ebene 1:** T02 und T03 gleichzeitig nach T01 — T02 berührt `assets/images/sponsors/`,
  `tests/Fixtures/Sponsor/logos/`, `config/packages/asset_mapper.yaml`; T03 berührt
  `src/Enum/SponsorshipTerm.php`, `src/Entity/OrganisationWaitlistEntry.php` und eigene Unit-Tests.
  T01 läuft zuerst und allein (`config/services.yaml`, `tests/Support/`).
- **Ebene 2:** T04 läuft zuerst und allein (die Wertobjekte brauchen T05 und T06). Danach T05, T06 und
  T07 gleichzeitig — T05 `src/Sponsor/SponsorDirectory.php` + Test, T06 `src/Sponsor/SponsorRules.php`
  + `SponsorRegistryTest`, T07 `src/Form/OrganisationWaitlistType.php` +
  `OrganisationControllerTest`. Keine gemeinsame Datei.
- **Ebene 3:** T08 zuerst (die Routen braucht T10 für `SeoRegistry`), danach T09 und T10 gleichzeitig —
  T09 `src/Twig/SponsorExtension.php` + Test, T10 `src/Seo/*` + Seo-Tests.
- **Ebene 4:** T11 läuft zuerst und allein — **es ist die einzige Aufgabe, die Kataloge anfasst**,
  genau damit die übrigen parallel laufen können. Danach T12 bis T18 gleichzeitig; jede berührt nur
  ihre Templates und ihre eigene Testdatei (`tests/Functional/Sponsor/<Name>Test.php`). T13 und T16
  binden die Teilstücke aus T12 ein, ändern sie aber nicht — T12 wird deshalb **vor** T13–T16
  fertig, die übrigen (T17, T18) laufen schon daneben.
- **Ebene 5:** seriell (T19 und T20 lesen dieselben Seiten, T21 beschreibt das Ergebnis).

## Vor dem Bauen

- [ ] Feature-Branch: `git checkout -b feature/15-sponsoren` (der Stand von `main` mit Spec, Entwurf
      und Plan geht mit, uncommittet)
- [ ] Keine Schlüssel nötig (Spec, Katalogfrage 6)
- [ ] Testdatenbank steht (`make test-db-setup`), Assets gebaut (`make assets`), sonst scheitert jeder
      Funktionstest an `importmap()`
- [ ] Keine Migration — `doctrine:schema:validate` muss nach T03 weiterhin ohne Abweichung sein

## Abschlussbericht · 2026-10-28

### 1 · Umgesetzt

Sponsoren stehen als Einträge im Quelltext (`App\Sponsor\SponsorRegistry`, heute leer) hinter der Schnittstelle
`SponsorSource`. `SponsorDirectory` rechnet bei jeder Anfrage aus Zeiträumen und dem Tag in Luxemburg, wer aktiv,
ehemalig oder noch unsichtbar ist. Der Footer jeder Seite trägt den Bereich „Sponsoren“ (bis zu zwölf Logos auf
weißer Kachel, „Alle Sponsoren“, „Sponsor werden →“; ohne Sponsor nur der letzte Link). Neu sind `/sponsoren`
(Paket, was es gibt und was nicht, Ausschlussregel, Verwendung, aktive, „Bisher unterstützt von“) und
`/sponsoren/{slug}` (Zeiträume, Zitat in Originalsprache mit `lang`, `rel="sponsored noopener"`, ehemalige ohne
Website-Link; entfernt → 301, unsichtbar/unbekannt → 404). `/open` verlinkt im Block Finanzen, das Faktenblatt
nennt die Zahl der aktiven. Die Unternehmensseite nennt nur noch das Paket, die Logoreihe steht über dem
Formular, und das Formular fragt nur noch „monatlich“ oder „jährlich“ (Liste → 422). Die Verwaltung und die
interne Meldung zeigen Laufzeit und alte Formate als „frühere Angabe“. `/sponsoren` ist die 21. feste Seite der
Sitemap, die Sponsorenseiten werden abgeleitet. **21 von 22 Aufgaben erledigt** (T22 beim Betreiber nach dem
Deploy). Alle 48 Kriterien sind durch Code oder Ablauf abgedeckt; zwei hängen am Betrieb (AK-26 Ausrolldauer,
AK-48 Umami).

### 2 · Offene Akzeptanzkriterien

- **AK-48** (Aufrufe einer Sponsorenseite in Umami ablesen): nicht prüfbar, bevor es einen Sponsor und einen Deploy
  gibt. Plattformschritt T22. Belegt ist nur die Vorbedingung: Der Pfad `/de/sponsoren/acme` passiert
  `CollectPayloadNormalizer` unverändert (`SponsorIntegrityTest::testAk47…`).
- **AK-26** (in zehn Minuten live): lokal bis „bereit zum Ausrollen“ nachgestellt. Ein Probeeintrag mit zwei
  Logos war samt `tests/Unit/Sponsor` in unter drei Minuten fertig, und Footer, Übersicht und Seite zeigten ihn.
  Die Ausrolldauer in Coolify (laut `CLAUDE.md` rund drei Minuten) ist nicht gemessen.
- **AK-10, erste Hälfte** („auf dem Telefon nicht gescrollt, noch keine Logodatei geladen“): **nur eingeschränkt
  erfüllt.** Die Logos tragen `loading="lazy"`, feste Maße, und `SponsorRules` begrenzt das Gewicht (je ≤ 25 KB,
  zwölf zusammen ≤ 150 KB). Im Browser gemessen (Chrome, 375 px, `/de/sponsoren/probe-acme`, Footer bei 1716 px)
  lud Chrome die Footer-Logos trotzdem sofort: Seine Vorlaufzone für verzögertes Laden ist größer als der Abstand
  (Entscheidung #6 sagt das voraus). Startseite und Restaurantliste ließen sich lokal nicht messen (siehe
  Annahmen: Entwicklungsdatenbank fehlt). Vorschlag für die QA: an diesen beiden Seiten auf der Produktion oder mit
  Testdatenbank messen. Fällt der Footer dort in die Vorlaufzone, wird das Kriterium zur offenen Frage (schärfer
  nur mit JavaScript-Nachladen, das EC-09 bräche).

### 3 · Getroffene Annahmen

- **Der Paketpreis steht in keiner Datei.** Er stand nach Spec und Index in Decision Log #2, in der Index-Zeile und
  kurz im PRD. Ich habe ihn entfernt, weil das Repository öffentlich ist und Decision Log #7 ihn bewusst nicht
  veröffentlicht. Das ist keine Änderung an einer Anforderung, an Decision Log #2 steht ein Vermerk.
- **Testsponsoren statt echter Liste:** Alle Funktionstests laufen gegen `InMemorySponsorSource` und eine Uhr auf
  dem 2027-06-15. Die echte Liste prüft allein `SponsorRegistryTest`.
- **`symfony/clock` ist keine direkte Abhängigkeit** in `composer.json`, kommt aber über Framework und Scheduler
  mit. `SponsorDirectory` benutzt die PSR-Schnittstelle, im Test `MockClock`. Ein Eintrag in `composer.json` wäre
  sauberer, steht aber nicht im Entwurf.
- **Vorgezogen aus T11 und T16**, damit Ebene 2 grün blieb: die drei Katalogschlüssel und der Feldteil von
  `organisation/_form.html.twig` entstanden schon in T07.
- **Selbsttest ohne Entwicklungsdatenbank:** Auf dem lokalen MySQL gibt es keine Datenbank `endlech`, deshalb
  liefert die Startseite lokal 500. Ich habe keine angelegt. Sichtgeprüft wurden die Seiten ohne Datenbankzugriff
  (Übersicht, Sponsorenseite, Unternehmensseite) mit zwei vorübergehend eingetragenen Probe-Sponsoren. Eintrag und
  Logos sind wieder entfernt, `SponsorRegistry` ist leer.
- Die Testdatenbank war veraltet (Tabelle `organisation_waitlist_entry` fehlte) und wurde mit `make test-db-setup`
  migriert und neu befüllt.

### 4 · Systemweite Änderungen

- **Footer** (`partials/_footer.html.twig`): neuer Bereich auf **jeder** Seite, auch im Verwaltungsbereich.
- **Seitenverzeichnis/Sitemap:** 21 statt 20 feste Seiten (`SeoRegistry`, `derivedRoutes()` ersetzt die Sonderstellung
  von `RESTAURANT_ROUTE` in drei Prüfläufen). Zählprüfläufe angepasst: `SeoRegistryTest`, `SitemapGeneratorTest`
  (155 → 160), `SitemapControllerTest`, `RobotsTxtTest`, `Qa10SitemapBestandTest`. `SitemapGenerator` hat ein
  neues Konstruktor-Argument.
- **`config/services.yaml`:** `SponsorSource`-Alias, `app.sponsor_clock`, im Test zwei öffentliche Dienste.
  **`asset_mapper.yaml`:** im Test zusätzlicher Pfad `tests/Fixtures/Sponsor/logos/` unter `images/sponsors`.
- **Organisations-Warteliste (B15):** Formularfeld `sponsorshipInterests` → `sponsorshipTerm`; die Entity prüft im
  Typ `company` nur noch höchstens einen Wert aus `SponsorshipTerm`. Bestehende Tests in
  `OrganisationControllerTest` umgestellt.
- **Kataloge** (je fünf `messages.*`, `press.*`): neuer Block `sponsor:`; entfernt sind
  `organisation.company.formats_title`, `format_1…4_*` und `organisation.form.sponsorship_interests`. Umformuliert
  sind `organisation.company.intro` und `organisation.selector.company`. `organisation.sponsorship.*` bleibt für
  Altdaten.
- **Barrierefreiheits-Prüfläufe** (Feature 02): `/sponsoren` in `AccessibilityStructureTest`, `/sponsoren` und
  `/organisationen/unternehmen` in `HeadingOrderTest`.
- **Dokumentation:** `CLAUDE.md` (Abschnitt Feature 15, Routentabelle), `docs/prd.md`, `docs/data-model.md`,
  `docs/datenschutz.md` (neue Verarbeitung), `docs/app-shell.md`, Vermerke in `features/10-…/spec.md` und
  `features/B15-…/spec.md`.
- **Gefunden, nicht behoben (nicht im Auftrag):** `lint:container` scheitert auch auf `main` an der Webauthn-
  Aliasdefinition (`PublicKeyCredentialSourceRepositoryInterface`). `vendor/bin/php-cs-fixer` ist nicht
  installiert, obwohl `make fix` ihn ruft. Stil deshalb nur von Hand am Nachbarcode ausgerichtet.

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu geschrieben (einschließlich Datenfälle) | 170 in neuen Dateien, dazu 5 neue in `OrganisationControllerTest` |
| davon rot gesehen, dann grün | alle mit Logik (Verzeichnis 17, Regeln 24, Erweiterung 4, Entity 3, Formular 3, Controller per Gegenprobe, Sitemap 3, Footer, Übersicht, Seite, Unternehmensseite, Verwaltung, Verweise) |
| gelaufen in der letzten Verifikation | 1730, alle grün, 16 übersprungen (wie vor dem Bau) |

**Nicht vor der Umsetzung rot gesehen, stattdessen per Gegenprobe belegt:**
- `SponsorIntegrityTest` (Wächtertests AK-08, AK-14, AK-34, AK-42, AK-46): je eine Gegenprobe (Sponsor im Inhalt
  der Liste, Betrag auf der Seite, altes Format im Katalog, fremdes Bild im Footer, Messattribut am Link), alle
  rot, danach zurückgesetzt.
- `SponsorShowTest::testAk20…` und `testAk21…`: mit entfernter Bedingung rot.
- `OrganisationSponsorshipTermTest::testAk37LeerHeisstKeinSponsoring`: war mit dem Stummel grün, mit gebrochenem
  Leeren rot.
- `SponsorControllerTest`: mit umgangener Sichtbarkeit wird der Test für den künftigen Sponsor rot.
- AK-38-Ablehnungstests: waren vor dem neuen Feld grün (das Feld fehlte), danach grün, weil die Auswahlprüfung
  scheitert.
- Aus Prüfläufen von Feature 02 übernommen: `SponsorAccessibilityTest` (Überschriften, alt) und
  `testAk04KeinVerschachtelterUndKeinNamenloserLink`. Letzterer war rot gegen den Fehler, den der Selbsttest fand
  (`link|default(true)` im Logo-Teilstück), und ist nach der Reparatur grün.

## Nachtrag · Überarbeitung 2026-10-28 — Aufgaben T23 bis T28

Grundlage: Spec-Überarbeitung (AK-49 bis AK-55, EC-13, EC-14) und Nachtrag in `design.md`. Verifikation wie oben.

### Ebene 1/2 · Daten und Regeln

- [x] **T23** · Enum `App\Sponsor\SponsorPlatform` (`label()`, `hosts()`), Felder `description` und `profiles` an
      `Sponsor`; die Feldliste in `SponsorRegistryTest::testAk14Ak44…` zieht mit — `AK-49, AK-52`
- [x] **T24** · `SponsorRules`: Beschreibung (genau die Sprachen aus dem Argument, 1–500 Zeichen, kein Eurobetrag),
      Profile (`https://`, Host der Plattform); `SponsorRegistryTest` liest die Sprachen aus `translation.yaml`.
      Tests zuerst (Gegenproben in `SponsorRulesTest`) — `AK-51, AK-53`

### Ebene 4 · Oberfläche

- [x] **T25** · Katalogschlüssel in fünf Sprachen: `sponsor.show.about_title`, `sponsor.show.profile_label` —
      `AK-49, AK-52`
- [x] **T26** · `sponsor/show.html.twig`: Abschnitt „Über <Name>“, Linkzeile mit Profilen (nur aktiv, auch ohne
      Website); `TestSponsors::acme()` bekommt Beschreibung und Profile. Tests zuerst in `SponsorShowTest` —
      `AK-49, AK-50, AK-52, AK-54, EC-13, EC-14`

### Ebene 5 · Feinschliff

- [x] **T27** · `SponsorIntegrityTest`: AK-42/AK-46 mit Profillinks, kein Plattform-Host in geladenen Dateien;
      AK-14 mit Beschreibung — `AK-55`
- [x] **T28** · Doku: `CLAUDE.md` (Anleitung um Beschreibung und Profile), `docs/data-model.md`,
      `docs/datenschutz.md` (Daten: Beschreibung, Profile; Klick auf ein Profil) — `AK-26`

**AK ohne Aufgabe (Nachtrag):** keine. **Aufgabe ohne AK:** keine.
**Parallelisierung:** keine — T23 → T24 → T25 → T26 → T27 → T28, jede baut auf der vorigen auf.

## Abschlussbericht · 2026-10-28 · Nachtrag Überarbeitung (T23–T28)

### 1 · Umgesetzt

Die Sponsorenseite zeigt eine Kurzbeschreibung in der Seitensprache unter „Über <Name>“ und Links auf die Profile
bei Instagram, Facebook und LinkedIn. Die Links stehen in der Zeile neben der Website, sind als bezahlt
gekennzeichnet, tragen „<Plattform> von <Name>“ als Namen und fehlen bei ehemaligen Sponsoren. Neu sind
`SponsorPlatform` (erlaubte Hosts) und die Felder `description` und `profiles`. `SponsorRules` prüft beides und
bekommt die Sprachen aus `translation.yaml`. **6 von 6 Aufgaben erledigt**, AK-49 bis AK-55, EC-13 und EC-14
sind abgedeckt.

### 2 · Offene Akzeptanzkriterien

Keine aus der Überarbeitung. Die offenen Punkte aus dem ersten Bau und der ersten QA (AK-10/BF-190, AK-26, AK-47,
AK-48, BF-188, BF-189, BF-191 bis BF-195) sind unverändert und nicht Teil dieses Auftrags.

### 3 · Getroffene Annahmen

- **AK-54 (vorgeschlagen, vom Betreiber freigegeben):** Die Beschreibung bleibt bei ehemaligen Sponsoren stehen,
  die Profillinks fallen weg.
- **Erlaubte Hosts:** der Host selbst oder eine Unterdomain davon (`www.instagram.com`, `lu.linkedin.com`). Kurz-
  oder Weiterleitungsadressen (`fb.me`, `instagr.am`, `lnkd.in`) werden abgewiesen.
- **⚠ Lokales Beispiel in `SponsorRegistry`:** Die Fondatioun Wonschstär steht zur Ansicht mit Logo
  (`assets/images/sponsors/wonschstaer.webp`), Beschreibung und Profilen in der Registry. Der Eintrag ist markiert,
  es gibt keine Vereinbarung, die Beschreibung ist sinngemäß aus wonschstaer.lu übernommen. **Entfernt am
  2026-10-28** (Eintrag und Logo), `SponsorRegistry` ist wieder leer.

### 4 · Systemweite Änderungen

- `SponsorRules::violations()` hat ein viertes Pflichtargument (Sprachen). Nachgezogen sind die drei Aufrufer,
  darunter `Qa15SponsorTest` aus der QA.
- Kataloge: `sponsor.show.about_title`, `sponsor.show.profile_label` in fünf Sprachen.
- `TestSponsors::acme()` trägt jetzt Beschreibung und zwei Profile. Die übrigen Sponsor-Tests sind damit grün.
- Doku: `CLAUDE.md`, `docs/data-model.md`, `docs/datenschutz.md`.

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu (einschließlich Datenfälle) | 10 Regelfälle, 10 Seitentests (5 Sprachen + 5), 1 Integritätstest |
| davon rot gesehen, dann grün | 10 + 9 + 1. Der Feldlisten-Test war rot, bevor die Felder kamen |
| gelaufen in der letzten Verifikation | 1774, alle grün, 19 übersprungen (16 + 3 Reproduktionen der QA) |

Sofort grün und per Gegenprobe belegt: `testAk50OhneBeschreibungKeinAbschnitt`. Rot, wenn der Abschnitt immer
erscheint.

## Abschlussbericht · 2026-12-11 · Fehlerauftrag

Eingang: Fehlerauftrag (`/sdd-build 15`), Branch `fix/15-sponsoren-befunde`. Auftrag: BF-188, BF-189, BF-191 bis
BF-198 und Teil (2) von BF-153, alle am 2026-11-14 vom Betreiber zur Behebung freigegeben. Im Bau kamen drei
Befunde dazu, jeder mit eigener Freigabe des Betreibers am 2026-12-11: BF-231 (neu gefunden), BF-225
(nachträglich) und BF-229. BF-190 ist durch die Neufassung von AK-10 entschieden (Decision Log #34), es gab nichts
zu bauen.

### 1 · Umgesetzt

- [x] **BF-188**: Ein Slug in `removedSlugs()` gewinnt auch, wenn sein Eintrag noch steht. `SponsorDirectory::listed()`
  filtert, `active()` und `former()` lesen daraus. Betroffen waren Footer, Übersicht, Sitemap, Faktenblatt und die
  Logoreihe der Unternehmensseite.
- [x] **BF-189**: `SponsorRules::unlistedLogos()` meldet jede Datei unter `assets/images/sponsors/`, zu der kein
  Eintrag gehört (rekursiv, Punktdateien ausgenommen). `SponsorRegistryTest` ruft die Methode neben `violations()`.
- [x] **BF-191**: Das Zitat steht in Anführungszeichen der Seitensprache (`sponsor.show.quote_open/close`):
  lb/de „…“, fr « … » mit geschütztem Leerzeichen, en “…”, pt «…».
- [x] **BF-192**: Die Logokachel trägt `shrink-0`. Auf `/sponsoren` sind alle Kacheln 144 px breit, bei 320, 375,
  660 und 1280 px (vorher 101, 102, 131 und 144 px).
- [x] **BF-193**: de „Diese Sponsoren unterstützen Endlech.lu bereits“.
- [x] **BF-194**: Der Sponsorenblock in `services.yaml` steht vor dem Umami-Kommentar. Die Begründung steht wieder
  unmittelbar über `app.usage.umami_client`.
- [x] **BF-195**: Die interne Meldung führt die Altzeile nur, wenn es Altwerte gibt, mit einer Klammer:
  „Sponsoring – Frühere Angabe (vor dem Paket): …“.
- [x] **BF-196**: Die Betragsregel meldet €, EUR, Euro und euros in jeder Schreibung, mit und ohne Leerzeichen.
  „eur“ zählt nur ohne Buchstaben davor und dahinter. Vor dem Vergleich fallen alle Formatzeichen (`\p{Cf}`), der
  Grapheme-Joiner und die Variantenwähler weg, danach normalisiert NFKC („ＥＵＲ“ → „EUR“). Ungültiges UTF-8 ist ein
  eigener Verstoß. Die letzten drei Punkte stammen aus dem Code-Review im Bau.
- [x] **BF-197**: `null` als Beschreibung oder Profiladresse ist ein Verstoß mit Sponsor und Sprache bzw. Plattform,
  kein `TypeError` mehr.
- [x] **BF-198**: Die Beschreibung steht als ein `<p>` je Zeile, nicht mehr mit `nl2br`. Leerzeilen fallen weg,
  auch solche aus geschütztem Leerzeichen (`Sponsor::descriptionParagraphs()`). `design.md` ist an zwei Stellen
  berichtigt (laut Entscheidung).
- [x] **BF-153 (2)**: Der Docblock von `testBf151JedeSeiteSchicktAnDieAbsenderoute` nennt jetzt, was gemessen ist:
  `POST /organisationen` antwortet 404, das eigene Ziel einer Zielgruppenseite 405, und das Präfix bestimmt die
  Sprache.
- [x] **BF-231** (neu, vorbestehend): Die Übersicht läuft bei 320 px nicht mehr über (vorher 359 bzw. 377 px,
  bei einem 41-Zeichen-Wort 555 px).
  - Der Namensbereich ist so breit wie sein längstes Wort (`w-min grow`). Passt das Wort nicht neben die Kachel,
    rückt er darunter (`flex-wrap`).
  - Nur ein Wort, das breiter ist als die ganze Karte, bricht (`min-w-0 wrap-break-word`). `grid-cols-1` hält die
    Spalte bei minmax(0, 1fr).
- [x] **BF-225** (nachträglich freigegeben): `SponsorIntegrityTest` setzt im JSON-Zweig `generatedAt` gleich.
- [x] **BF-229**: `#[ORM\OrderBy(['name' => 'ASC'])]` an `Restaurant::$cuisines`. Die Etiketten stehen jetzt auf
  jedem Weg alphabetisch: nachgeladen, in der Liste und in den Karten.
- [x] **OF-04** (neu, im Bau aufgefallen) liegt in `spec.md` und ist vom Betreiber beantwortet: Die Betragsregel
  bleibt streng.

### 2 · Offene Akzeptanzkriterien

Aus dem Auftrag ist nichts offen. Unverändert und nicht Teil des Auftrags:
- **AK-48**: Umami, nach dem ersten Sponsor und Deploy.
- **AK-26**: Ausrolldauer in Coolify, nicht gemessen.

### 3 · Getroffene Annahmen

- **BF-231, Umsetzung vom Bau gewählt.** Freigegeben war „im selben Bau beheben“.
  - Der erste Ansatz (`min-w-0 wrap-anywhere` allein) beseitigte den Überlauf. Er brach aber schon gewöhnliche Namen
    mitten im Wort: „Kommunika|tion Weber“ und „Luxembour|geoises“ bei 320 px, „Beispielunterneh|men“ bei 1280 px.
  - Die gewählte Fassung prüft die Breiten 320, 360, 375, 414, 640, 660, 768, 1024 und 1280 px mit drei
    Namenssätzen. Kein Überlauf, kein gewöhnliches Wort bricht. Gezählt ist das je Wort über die Zeilenrechtecke im
    Browser.
  - **Preis:** In einer Rasterzeile kann ein Name neben, der andere unter dem Logo stehen. Die Karten sind dann
    unterschiedlich hoch, zu sehen in `/lb/sponsoren` bei 1280 px mit Testnamen.
- **BF-229 ändert B05 sichtbar:** Die Küchen-Etiketten auf Liste, Detailseite, API (`cuisines`) und im
  CC-BY-Datensatz stehen alphabetisch. Vorher stand derselbe Ort in der Liste „Vegan, Vegetarisch“, auf der
  Detailseite „Vegetarisch, Vegan“. Keine Migration, das Schema bleibt gleich.
- **pt-Anführungszeichen ohne Leerzeichen** («…»), wie im europäischen Portugiesisch üblich. fr mit geschütztem
  Leerzeichen.
- **OF-04 / AK-51:** Die Regel trifft gewollt auch „Euro-Zone“, „Euro 2024“ und „Euro-WC-Schlüssel“. Der Sponsor
  formuliert um.

### 4 · Systemweite Änderungen

- **B05 (Restaurants):** `Restaurant::$cuisines` mit `OrderBy`. Nachgezogen sind `docs/data-model.md` und
  `CLAUDE.md`.
- **Feature 11:** `config/services.yaml`, nur die Reihenfolge der Blöcke (BF-194). Neuer Prüflauf
  `UmamiForwarderTest::testBegruendungStehtUnmittelbarUeberDemDienst`.
- **B15:** Die interne Meldung der Organisations-Warteliste (BF-195) und der Docblock in
  `OrganisationControllerTest` (BF-153).
- **Kataloge:** fünf `messages.*` mit `sponsor.show.quote_open/close`. In de ist
  `organisation.company.sponsors_row_title` umformuliert.
- **`CLAUDE.md`:** Abschnitt Sponsoren, Anleitung „Entfernen“ (BF-188, BF-189) und die Zeile zu `cuisines`.
- **Außerhalb des Auftrags, offengelegt:**
  - `SponsorIntegrityTest`: der Ausgleich für `generatedAt` (= BF-225). Dass das ein erfasster Befund war, fiel erst
    nach der Umsetzung auf. Der Betreiber hat es nachträglich freigegeben.
- **Gefunden, nicht behoben (vorbestehend):**
  - `doctrine:schema:validate` meldet eine Abweichung. Unter anderem will Doctrine zwei Indizes von
    `restaurant_cuisine` umbenennen. Gemessen: Das ist mit und ohne die `OrderBy`-Änderung gleich.
  - `vendor/bin/php-cs-fixer` fehlt, `make fix` geht nicht. Den Stil habe ich von Hand am Nachbarcode ausgerichtet.
  - Lokal läuft PHP 8.6 mit `memory_limit=128M`. Die volle Suite bricht damit an Speicher ab, sie läuft mit
    `php -d memory_limit=-1`. Das ist eine Frage der Umgebung, nicht des Repositorys.
  - Das lokale `main` liegt vier Commits hinter `origin/main`.

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu (einschließlich Datenfälle) | 34 (2369 auf `main` → 2403): 15 neue Methoden, dazu Datenfälle. Neu sind 16 Schreibweisen in `betraege` und 5 Sprachen in `anfuehrungszeichen` |
| umgeschrieben | 2: `SponsorShowTest::testEc13…` (jetzt drei `<p>`, kein `<br>`, Leerzeilen aus NBSP und Tab) und die Zusicherungen in `CompanyPageTest` |
| QA-Reproduktionen scharf geschaltet | 12: BF-196 ×8, BF-197, BF-188 ×2, BF-189 |
| davon rot gesehen, dann grün | alle 12 Reproduktionen; außerdem BF-188 ×2 (`Bf188EntfernungGewinntTest` gegen den zurückgebauten Fix), BF-189 ×2, BF-191 fr/en/pt, BF-192, BF-193, BF-194, BF-195 (die Klammerhälfte erst mit dem alten Label), BF-196 ×15 + UTF-8, BF-198 ×2 Stufen, BF-225 (mit `sleep(1)`), BF-229 ×3, BF-231 |
| gelaufen in der letzten Verifikation | 2403 Tests, 17 294 Zusicherungen, alle grün, 32 übersprungen (keiner aus Feature 15) |

**Sofort grün, als Wächter belegt:**
- `testBf191…` mit lb und de: Deutsche Zeichen waren schon vorher richtig.
- `testBf196WoerterMitEurUndLaufzeitwoerterBleibenErlaubt`: Mit der naiven Regel `/€|eur/iu` ist der Test rot.
- `testBf196…@Abkürzung in mathematischer Fettschrift`: Ohne NFKC ist er rot, ebenso `@voller Breite`.

Der Fall in mathematischer Fettschrift ersetzt nach dem Rotlauf einen falsch gewählten Fall („kleine Form“, U+FE69 —
ein Dollarzeichen).

**Nur im Browser belegbar:**
- BF-231: `testBf231…` prüft die Klassen. Die Wirkung belegen die Messung (`scrollWidth`, Brüche je Wort) und die
  Bilder der Vorlage.
- BF-192: Die Kachelbreiten sind ebenfalls im Browser gemessen.

Verifikation: `lint:container`, `lint:twig`, `lint:yaml config translations` und `tailwind:build` ohne Befund.

## Abschlussbericht · 2026-12-11 · zweiter Fehlerauftrag (Nachprüfung)

Eingang: Fehlerauftrag aus der Nachprüfung vom 2026-12-11 (`qa-report.md`, BUG-12/BUG-13). Der Betreiber hat am
selben Tag freigegeben:
- BF-232 (*hoch*) mit Variante C der QA
- BF-233 (*mittel*) mit T/k/M + EUR und Eurocent
- Hinweis H-19: Docblocks und eine Invariante statt der Klassenprüfung

Nicht im Auftrag und nicht gebaut: H-16, H-17, H-18.

### 1 · Umgesetzt

- [x] **BF-232**: Das Kopfband der Sponsorenseite bricht ab `sm` um (`sm:flex-wrap`). Der Textblock ist so breit wie
  sein längstes Wort und wächst von dort (`sm:w-min sm:grow`). Er darf schrumpfen und bricht nur ein Wort, das
  breiter ist als die Spalte (`min-w-0 wrap-break-word`). Die Kachel bleibt 240 px, BF-192 bleibt erfüllt.
- [x] **BF-233**: `AMOUNT_PATTERN` meldet zusätzlich `[tkm]eur` und `euro-?cents?`. Vor dem Mengenzeichen und nach
  „eur“ darf kein Buchstabe stehen, deshalb bleiben „auteur“, „secteur“, „moteur“, „acteur“ und „meurt“ erlaubt.
  „Cent“ allein zählt nicht.
- [x] **H-19**:
  - `SponsorKachelInvarianteTest` prüft an jeder Kachel auf Footer, Übersicht, Sponsorenseite, Seite eines
    ehemaligen Sponsors und Unternehmensseite: Die Kachel ist fest, jeder Nachbar trägt `min-w-0`, und eine Zeile aus
    Kachel und Text kann umbrechen. Die Invariante ersetzt `SponsorIndexTest::testBf192…` und `testBf231…`.
  - Vier Docblocks in den QA-Testdateien beschreiben jetzt den behobenen Stand. Die QA nannte drei, ein vierter
    stand im Kopf von `Qa15NachpruefungTest`.
- [x] Die Reproduktion `Qa15Nachpruefung3Test::testBf233…` ist scharf geschaltet (`self::offen('BF-233')` entfernt).

### 2 · Offene Akzeptanzkriterien

Aus dem Auftrag ist nichts offen. Unverändert:
- AK-26 und AK-48 werden nach der Auslieferung nachgeholt.
- AK-47 ist nur bis zum Zählaufruf belegt.

### 3 · Getroffene Annahmen

- **Mittendrin brechen bleibt, wo es unvermeidlich ist:** bei 320 bis 414 px Wörter, die breiter sind als die Spalte
  („Steuerberatungsgesellschaft“ in `text-3xl`), genau wie auf `main`. Ab 640 px bricht nur noch ein Wort über
  etwa 40 Zeichen.
- **Die Invariante prüft die Ursache, nicht die Wirkung.** `scrollWidth` misst nur ein Browser, und im Repository
  gibt es keinen Browser-Prüflauf (kein Panther, kein Playwright). Die Wirkung belegt die Messreihe in
  `/tmp/endlech-vorlage-15/kopfband-messung.txt` (außerhalb des Repositorys) und die Vorlage.
- **`design.md` nennt die neuen Muster nicht.** Die AK-51-Zeile zählt „€, EUR, Euro, euros“ auf. Die Entscheidung zu
  BF-233 erlaubte keine Änderung am Entwurf, deshalb ist er nicht geändert. Die Regel steht im Docblock von
  `SponsorRules::AMOUNT_PATTERN`.

### 4 · Systemweite Änderungen

Keine außerhalb von Feature 15. Geändert sind `templates/sponsor/show.html.twig` und `src/Sponsor/SponsorRules.php`.
An Tests:
- neu: `SponsorKachelInvarianteTest`
- erweitert: `SponsorRulesTest`
- zwei Methoden entfernt: `SponsorIndexTest`
- Docblocks: `Qa15SponsorTest`, `Qa15NachpruefungTest`, `Qa15SponsorSeitenTest`, `Qa15Nachpruefung3Test`

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu (einschließlich Datenfälle) | 5 (Invariante je Seite) + 4 Schreibweisen in `betraege` |
| entfernt (durch die Invariante ersetzt) | 2 (`testBf192…`, `testBf231…`) |
| scharf geschaltet | 4 (Reproduktion BF-233) |
| davon rot gesehen, dann grün | Reproduktion BF-233 ×4; `betraege` „5TEUR“, „keur“, „MEUR“; Invariante auf beiden Sponsorenseiten (die drei übrigen Seiten waren schon richtig) |
| gelaufen in der letzten Verifikation | 2432 Tests, 17 391 Zusicherungen, alle grün, 32 übersprungen (keiner aus Feature 15) |

**Sofort grün, als Wächter belegt:**
- `betraege@Eurocent mit Bindestrich, Mehrzahl`: „Euro“ vor dem Bindestrich traf schon vorher.
- Invariante auf Footer, Übersicht und Unternehmensseite. Gegenproben: Ohne `min-w-0` am Namen der Übersicht ist
  sie rot, ohne `shrink-0` an der Kachel auf allen fünf Seiten.
- Erlaubte Wörter: ohne die Sperre „kein Buchstabe davor“ rot („auteur“ träfe).

Verifikation: `lint:container`, `lint:twig`, `lint:yaml` und `tailwind:build` ohne Befund.

## Abschlussbericht · 2026-12-11 · dritter Fehlerauftrag (BF-234)

Eingang: Fehlerauftrag nach der Nachprüfung des zweiten Baus (`qa-report.md`, BUG-14). Das Feature stand auf
`approved`; der Betreiber hat BF-234 (*niedrig*, vorbestehend) am selben Tag zur Behebung freigegeben, mit dem Vorschlag
der QA: Profilknöpfe gleich gebaut, Invariante auf jedes Flex-Element mit Sponsornamen, gemessen wird die ganze Seite.
Status deshalb zurück auf `building`.

Nicht im Auftrag und nicht gebaut: H-16 bis H-18 und H-20 bis H-22 (Betragsregel), ausdrücklich nicht freigegeben.

### 1 · Umgesetzt

- [x] **BF-234**: In der Linkzeile der Sponsorenseite tragen `li` und `a` `min-w-0 max-w-full`, der Knopftext steht in
  einem eigenen `span.min-w-0` (als anonymes Flex-Element ließe er sich nicht kleiner machen). Er bricht über das
  `break-word` am `body`. Die Profilknöpfe sind gleich gebaut; ihr Text ist nur der Plattformname.
- [x] **Prüflauf** `SponsorNamenUmbruchTest`: Jede Textstelle mit einem Sponsornamen wird bis zum `body` hochgelaufen.
  Kein Text direkt in einer Flex-Zeile; jedes Flex-Element einer Zeile und jedes Element eines Grids ohne feste
  Spalten trägt `min-w-0`; jedes `inline-flex`/`inline-block`/`inline-grid` trägt `max-w-full`. Seiten: Sponsorenseite in
  fünf Sprachen, Seite eines ehemaligen Sponsors, Übersicht, Footer, Unternehmensseite. Der Name enthält ein
  31-Zeichen-Wort; je Seite eine Mindestzahl gefundener Stellen, damit der Lauf nicht leer grün wird.
- [x] **CLAUDE.md**, Abschnitt Sponsoren: eine ⚠-Zeile mit der Regel. Sie kam viermal zurück, jedes Mal an der
  nächsten Stelle derselben Seite; beim Bauen wird CLAUDE.md gelesen, `befunde.md` beim Prüfen.

### 2 · Offene Akzeptanzkriterien

Aus dem Auftrag ist nichts offen. Unverändert:
- AK-26 und AK-48 werden nach der Auslieferung nachgeholt.
- AK-47 ist nur bis zum Zählaufruf belegt.

### 3 · Getroffene Annahmen

- **Ein Wort, breiter als der Knopf, bricht mitten im Wort** („Wirtschaftsprüfungsgesells|chaft“ bei 320 px). Die
  Alternative wäre ein Überlauf; das Kopfband derselben Seite verhält sich seit BF-232 genauso.
- **Der Knopf wird bei langen Namen höher** (de, 320 px: „Wirtschaftsprüfungs…“ 92 → 116, „Grundstücks…“ 116 → 140,
  80-Zeichen-Wort 68 → 140). Wo vorher nichts überlief, ist er gleich hoch (Acme 48, „Steuerberatungs…“ 92).
- **Die Invariante sieht eine Flex-Spalte mit `items-center` nicht.** Dort wäre `max-w-full` am Element nötig; auf den
  geprüften Seiten steht kein Name in einer solchen Spalte. Die Grenze steht im Docblock.
- **Die Wirkung belegt nur der Browser.** Im Repository gibt es keinen Browser-Prüflauf. Die Messreihe liegt außerhalb
  des Repositorys (`/tmp/endlech-vorlage-15/knopf-messung.txt`, `knopf-gegenprobe.txt`).

### 4 · Systemweite Änderungen

Keine außerhalb von Feature 15 im Code. Geändert: `templates/sponsor/show.html.twig` (Linkzeile), `CLAUDE.md` (eine
⚠-Zeile im Abschnitt Sponsoren). An Tests neu: `SponsorNamenUmbruchTest`.

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu (einschließlich Datenfälle) | 9 (`SponsorNamenUmbruchTest`, je Seite) |
| davon rot gesehen, dann grün | 5 (Sponsorenseite in allen fünf Sprachen, je drei Verstöße: Text anonym, `a` ohne `max-w-full`, `li` ohne `min-w-0`) |
| sofort grün, als Wächter belegt | 4 (ehemaliger Sponsor, Übersicht, Footer, Unternehmensseite — dort war der Name schon richtig eingebettet) |
| gelaufen in der letzten Verifikation | 2448 Tests, 17 452 Zusicherungen, alle grün, 32 übersprungen (dieselben wie vorher, keiner aus Feature 15) |

**Gegenproben** (je eine Klasse entfernt, Prüflauf rot): ohne `min-w-0` am Knopftext · ohne `max-w-full` am Link · ohne
`min-w-0` am `li` · ohne eigenes `span` (Text wieder anonym).

**Browser** (ganze Seite, `scrollWidth − clientWidth`, sechs Namen × 14 Breiten 320–1280 px × fünf Sprachen):

| Name | `main` | Stand vor diesem Bau | nachher |
|---|---|---|---|
| Acme S.à r.l. | 0 | 0 | 0 |
| Steuerberatungsgesellschaft Muller | 0 | 0 | 0 |
| Wirtschaftsprüfungsgesellschaft Hoffmann & Partner S.à r.l. | +23 bei 320 | +23 bei 320 | 0 |
| Grundstücksverwaltungs- und Projektentwicklungsgesellschaft Lux | +21 bei 320 | +21 bei 320 | 0 |
| 73-Zeichen-Wort | bis +721 (Kopfband und Knopf) | +392 bei 320 … +12 bei 700 | 0 |
| 80-Zeichen-Wort | bis +845 | +446 bei 320 … +66 bei 700 | 0 |

Kachel nachher überall 240 × 96.

Verifikation: `lint:twig` und `tailwind:build` ohne Befund.

## Abschlussbericht · 2026-12-11 · vierter Fehlerauftrag (BF-235)

Eingang: Fehlerauftrag nach der Nachprüfung des dritten Baus (`qa-report.md`, BUG-15). Das Feature stand auf
`approved`; der Betreiber hat BF-235 (*niedrig*, Folge der Reparatur von BF-234) am selben Tag zur Behebung
freigegeben, mit dem Vorschlag der QA. Status deshalb zurück auf `building`.

Nicht im Auftrag und nicht gebaut: H-23 bis H-26, ausdrücklich nicht freigegeben (H-25 betrifft den Wortlaut des
Docblocks von `SponsorNamenUmbruchTest` und der Zeile in `CLAUDE.md` — beide bleiben, wie sie sind).

### 1 · Umgesetzt

- [x] **BF-235**: Website- und Profilknöpfe der Sponsorenseite tragen `rounded-3xl` (24 px) statt `rounded-full`. Bei
  48 px Höhe ist das dieselbe Pille; mehrzeilig bleibt die Ecke 24 px, statt als Halbkreis durch die erste und letzte
  Zeile zu schneiden. Kommentar in `show.html.twig` ergänzt.
- [x] Reproduktion `Qa15Nachpruefung5Test::testBf235…` scharf geschaltet (`self::offen('BF-235')` entfernt), Docblock
  der Datei auf den behobenen Stand gebracht (Lehre aus H-19).

### 2 · Offene Akzeptanzkriterien

Aus dem Auftrag ist nichts offen. Unverändert:
- AK-26 und AK-48 werden nach der Auslieferung nachgeholt.
- AK-47 ist nur bis zum Zählaufruf belegt.

### 3 · Getroffene Annahmen

- **Profilknöpfe ohne eigenen Test.** Sie tragen nur den Plattformnamen und werden nicht mehrzeilig; geändert sind sie,
  damit die Linkzeile eine Form hat (Freigabe: „beide Knöpfe“). Einzeilig ist der Unterschied unsichtbar, ein Prüflauf
  hätte nichts zu sehen. Die Reproduktion der QA prüft den Website-Knopf.
- **Die Messung ist strenger als die der QA.** Gemessen wird an den Ecken der Zeilenboxen (mit Zeilenabstand), nicht an
  den Glyphen; deshalb tiefere Werte vorher (19,4 statt 16,4 px). Nachher bleibt auch so jede Zeilenbox innerhalb der
  Rundung.

### 4 · Systemweite Änderungen

Keine. Geändert: `templates/sponsor/show.html.twig` (zwei Klassen, ein Kommentar), `tests/Functional/Sponsor/
Qa15Nachpruefung5Test.php` (Reproduktion scharf, Docblock).

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu | 0 (die Reproduktion der QA ist der Prüflauf) |
| scharf geschaltet | 5 (`testBf235…`, fünf Sprachen) |
| davon rot gesehen, dann grün | 5 |
| gelaufen in der letzten Verifikation | 2460 Tests, 17 511 Zusicherungen, alle grün, 32 übersprungen (vorher 37 — die fünf Reproduktionen von BF-235 laufen jetzt mit; keiner der 32 aus Feature 15) |

**Browser** (Sponsorenseite, sieben Namen einschließlich 80 × „W“, 14 Breiten 320–1280 px × fünf Sprachen, je Seite
Website- und Profilknöpfe, zusammen 1470 Knöpfe; Kollision = Ecke einer Zeilenbox außerhalb der inneren Rundung):

| Stand | Knöpfe mit Kollision | tiefste | Seiten mit Überlauf |
|---|---|---|---|
| `rounded-full` (vor diesem Bau) | 40 (Grundstücks… und 80-Zeichen-Wort bei 320, 80 × „W“ bis 540 px) | 19,4 px | 0 |
| `rounded-3xl` (nachher) | 0 | 0 | 0 |

Einzeiliger Knopf (Acme, 1280 px): Bildschirmfoto vorher und nachher byte-gleich.

Verifikation: `tailwind:build` ohne Befund, Sponsortests 176 grün.

## Abschlussbericht · 2026-12-11 · fünfter Fehlerauftrag (BF-236)

Eingang: Fehlerauftrag nach der Nachprüfung des vierten Baus (`qa-report.md`, BUG-16). Das Feature stand auf
`approved`; der Betreiber hat BF-236 (*niedrig*, Dokumentation) am selben Tag zur Behebung freigegeben, mit dem
Vorschlag der QA. Status deshalb zurück auf `building`. Die Hinweise H-27 bis H-29 brauchten keine Entscheidung (H-27
schließt der Test der QA, H-28 betrifft die App-Hülle, H-29 ist mit BF-235 behoben).

### 1 · Umgesetzt

- [x] **BF-236**, `docs/design-system.md`, Radius-Tabelle: `rounded-full` gilt für Aktion, CTA, Abzeichen und Chip
  „mit festem, einzeiligem Text“; neue Zeile `rounded-3xl` für Aktionen mit Nutzertext, die umbrechen dürfen (Beispiel:
  „Website von …“ auf der Sponsorenseite, Begründung BF-235).
- [x] **BF-236**, `CLAUDE.md`, ⚠-Zeile zu Sponsornamen: Halbsatz „Ein Knopf, der so umbricht, trägt `rounded-3xl` statt
  `rounded-full`“ mit Verweis auf die Tabelle.

### 2 · Offene Akzeptanzkriterien

Aus dem Auftrag ist nichts offen. Unverändert:
- AK-26 und AK-48 werden nach der Auslieferung nachgeholt.
- AK-47 ist nur bis zum Zählaufruf belegt.

### 3 · Getroffene Annahmen

- **Die `rounded-full`-Zeile ist eingegrenzt, nicht nur ergänzt.** Ohne die Eingrenzung stünden zwei Zeilen für
  „Aktion“ nebeneinander, und wer die erste liest, baut BF-235 nach.
- **Kein Prüflauf für die Dokumentation.** Die Regel selbst prüfen `Qa15Nachpruefung5Test` und `Qa15Nachpruefung6Test`
  am Code; ein Test, der Wörter in einer Markdown-Datei sucht, prüfte nur sich selbst.
- **Keine spitzen Klammern in der Tabelle** („Website von …“ statt „Website von <Sponsor>“): Markdown hätte `<Sponsor>`
  als HTML-Element verschluckt.

### 4 · Systemweite Änderungen

`docs/design-system.md` (Radius-Konvention gilt projektweit) und `CLAUDE.md`. Kein Code.

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu | 0 (reine Dokumentation) |
| gelaufen in der letzten Verifikation | 2470 Tests, 17 601 Zusicherungen, alle grün, 32 übersprungen (keiner aus Feature 15; die 10 neuen Fälle der QA in `Qa15Nachpruefung6Test` laufen mit) |

## Abschlussbericht · 2026-12-11 · sechster Fehlerauftrag (BF-237, H-31)

Eingang: Die fünfte Nachprüfung setzte `approved` ohne neuen Befund und meldete zwei Hinweise. Der Betreiber hat am
selben Tag entschieden:
- **H-30 wird Befund BF-237**, zur Behebung freigegeben: eine gemeinsame Leerprüfung für Name, Zitat und jede
  Beschreibung.
- **H-31** ist ebenfalls freigegeben: der Wortlaut der Radius-Tabelle.

Status deshalb zurück auf `building`.

### 1 · Umgesetzt

- [x] **BF-237:** `Sponsor::isBlank(string)`. Leer heißt: nur `\s`, `\p{Z}` und `\p{Cf}`.
  - `descriptionParagraphs()` bildet die Absätze der Seite damit, statt mit einem eigenen Muster.
  - `SponsorRules` meldet damit „Name fehlt“, „Zitat ist leer“ und „Kurzbeschreibung in `xx` ist leer“, statt mit
    `trim()`. Die Längenprüfungen zählen weiter nach `trim()`.
- [x] Die Reproduktionen `Qa15Nachpruefung7Test` sind scharf geschaltet (zweimal `self::offen('H-30')` entfernt), der
  Docblock steht auf dem behobenen Stand.
- [x] **H-31:** `docs/design-system.md`, `rounded-full` gilt „mit festem Text“, ohne „einzeilig“.

### 2 · Offene Akzeptanzkriterien

Aus dem Auftrag ist nichts offen. Unverändert:
- AK-26 und AK-48 werden nach der Auslieferung nachgeholt.
- AK-47 ist nur bis zum Zählaufruf belegt.

### 3 · Getroffene Annahmen

- **Die Regel liegt am Wertobjekt, nicht in `SponsorRules`.** So können Seite und Prüflauf nicht auseinanderlaufen: Was
  die Seite als leer weglässt, meldet der Prüflauf als leer.
- **Die Vorlage bleibt unverändert** (`{% if sponsor.quote %}`). Ein Zitat aus unsichtbaren Zeichen kommt nicht mehr
  durch `SponsorRegistryTest`, den Prüflauf vor jedem Eintrag (AK-27). Eine zweite Sperre in Twig wäre eine zweite
  Stelle derselben Regel.
- **`\p{Z}` ist neben `\s` überflüssig.** Unter `/u` deckt `\s` die Unicode-Leerzeichen schon ab; die Gegenprobe ohne
  `\p{Z}` bleibt grün. Ich habe es stehen lassen, weil die Regel so seit BF-198 die Absätze der Seite bildet und es
  dort sichtbar dokumentiert.
- **Grapheme-Joiner (U+034F) und Variantenwähler** (Kategorie `Mn`) gelten nicht als leer, wie bisher auf der Seite.
  Ein Text nur aus diesen Zeichen ist eine konstruierte Eingabe; die QA hat ihn nicht genannt.

### 4 · Systemweite Änderungen

Keine außerhalb von Feature 15 im Code. Geändert sind:
- `src/Sponsor/Sponsor.php` (neue Methode, `descriptionParagraphs()` nutzt sie)
- `src/Sponsor/SponsorRules.php` (drei Leerprüfungen)
- `docs/design-system.md` (eine Tabellenzelle)

An Tests:
- `SponsorRulesTest`: sechs Fälle neu
- `Qa15Nachpruefung7Test`: zehn Fälle scharf geschaltet, Docblock aktualisiert

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu (einschließlich Datenfälle) | 6 (`SponsorRulesTest`: 5 × Name aus unsichtbaren Zeichen, 1 × erlaubte typografische Leerzeichen) |
| scharf geschaltet | 10 (`Qa15Nachpruefung7Test`: 5 × Beschreibung, 5 × Zitat) |
| davon rot gesehen, dann grün | 15 (alle außer dem Gegentest) |
| sofort grün, als Wächter belegt | 1 (`testBf237UnsichtbareZeichenImTextBleibenErlaubt`, rot ohne die Anker der Regel) |
| gelaufen in der letzten Verifikation | 2487 Tests, 17 625 Zusicherungen, alle grün, 32 übersprungen (vorher 42 — die zehn Reproduktionen zu BF-237 laufen jetzt mit; keiner der 32 aus Feature 15) |

**Gegenproben** an `Sponsor::isBlank()`, gelaufen über die Sponsor-Unit-Tests und `SponsorShowTest`, zusammen 182 Tests:

| Variante | Ergebnis |
|---|---|
| ohne Anker (jedes unsichtbare Zeichen gilt als leer) | 43 rot |
| ohne `\p{Cf}` | 4 rot (Nullbreite) |
| `trim()` wie vorher | 16 rot (15 Reproduktionen und EC-13 der Seite) |
| ohne `\p{Z}` | grün, siehe Annahmen |

**Nicht als Bild:** Eine Prüfregel hat keine Seite. Belegt ist sie durch die Tests oben. Die Wirkung auf der Seite (der
leere Zitatkasten) zeigt das Bild der QA, `qa/15/QA7-H-30-unsichtbar-de-375px.png`. Ein solcher Eintrag kommt jetzt nicht
mehr durch den Prüflauf.

## Abschlussbericht · 2026-12-11 · siebter Fehlerauftrag (BF-238, BF-239, H-32)

Eingang: Die sechste Nachprüfung setzte `approved` und meldete BF-238 und BF-239 (beide niedrig) sowie Hinweis H-32. Der
Betreiber hat am selben Tag entschieden:
- **BF-238 und BF-239** werden behoben, wie die QA vorschlägt. Die Zeichenbereiche werden ausgeschrieben statt `\p{DI}`
  verwendet.
- **H-32** wird mit BF-238 geschlossen, über `Sponsor::hasQuote()`. Die Seite sperrt einen leeren Zitatkasten selbst.
- **H-17, H-18, H-20, H-21 und H-23** gelten als bekannte Grenzen, ohne Bau. Sie stehen in `features/befunde.md` unter
  „Akzeptiert“.

Status deshalb zurück auf `building`.

### 1 · Umgesetzt

- [x] **BF-238 (a):** `Sponsor::GLYPHLESS` als Inhalt einer Zeichenklasse. Enthalten sind:
  - Steuerzeichen (`\p{Cc}`) und Formatzeichen (`\p{Cf}`);
  - die übrigen Default_Ignorable_Code_Points, ausgeschrieben: U+034F, U+115F, U+1160, U+17B4, U+17B5,
    U+180B–U+180F, U+2065, U+3164, U+FE00–U+FE0F, U+FFA0, U+FFF0–U+FFF8 und U+E0000–U+E0FFF;
  - das leere Braille-Muster U+2800.

  Auf dieser Menge bauen auf:
  - `isBlank()` = `^[\s\p{Z}` + `GLYPHLESS` + `]*$`. Damit gilt die Regel für die Absätze der Seite und für die
    Leerprüfung von Name, Zitat und Beschreibung.
  - `SponsorRules::INVISIBLE_PATTERN` nimmt dieselbe Menge, aber ohne Leerraum (`(?!\s)`).
- [x] **BF-238 (b) und H-32:** `Sponsor::hasQuote()` ist wahr, wenn ein Zitat vereinbart ist und `isBlank()` es nicht als
  leer erkennt. Die Vorlage fragt `{% if sponsor.hasQuote() %}` statt Twigs Wahrheitswert.
- [x] **BF-239:** `SponsorRules` prüft Name und Zitat zuerst mit `mb_check_encoding()`. Die Meldungen lauten „Name ist
  kein gültiges UTF-8.“ bzw. „Zitat ist kein gültiges UTF-8.“; zum selben Feld kommt dann keine weitere Meldung.
- [x] Die Reproduktionen der QA sind scharf geschaltet und die Docblocks auf den behobenen Stand gebracht:
  - `Qa15Nachpruefung8Test`: 35 Fälle, `offen()` entfernt, weil die Methode ungenutzt wäre.
  - `Qa15Nachpruefung8SeitenTest`: 5 Fälle, `offenFuerZitatNull()` entfernt.
- [x] `befunde.md`: Freigaben, Akzeptiert-Zeile und Bau-Vermerk. `qa-report.md`: Behoben-Vermerke unter BUG-17, BUG-18
  und H-32. `index.md`: Status.

### 2 · Offene Akzeptanzkriterien

Aus dem Auftrag ist nichts offen. Unverändert:
- AK-26 und AK-48 werden nach der Auslieferung nachgeholt.
- AK-47 ist nur bis zum Zählaufruf belegt.

### 3 · Getroffene Annahmen

- **Eine Vorbedingung der QA ist umgedreht.** `Qa15Nachpruefung8Test::testBf238BeschreibungOhneSichtbaresZeichenIstLeer`
  prüfte vor dem `offen()`-Aufruf, dass die Seite aus dem Text einen Absatz bildet. Das ist genau der Fehler, und nach der
  Reparatur scheitert diese Vorbedingung. Sie prüft jetzt das Gegenteil: kein Absatz. Damit prüft der Fall, dass Seite und
  Prüflauf sich einig sind. Weggelassen ist nichts.
- **Leerraum gehört nicht in `INVISIBLE_PATTERN`.** „Dieselbe Menge“ hieße wörtlich auch `\t`, `\n` und `\r`, denn sie
  gehören zu `\p{Cc}`. Fielen sie vor der Betragsregel weg, würde aus „Beitrag⏎EUR 500“ das erlaubte „BeitragEUR 500“, also
  ein Leck. Ich lasse deshalb mit `(?!\s)` allen Leerraum stehen. `SponsorRulesTest::testBf238LeerraumTrennt…` hält das
  fest.
- **Hangul-Füller und U+2800 trennen „Euro“ für die Regel nicht mehr.** Sie zeichnen eine Lücke, die wie ein Leerzeichen
  aussieht. „Eu⠀ro 500“ wird deshalb gemeldet, obwohl man dort „Eu ro“ liest. Das ist strenger als nötig, nicht lockerer:
  Ein Fehlalarm träfe nur eine absurde Eingabe.
- **Ausgeschrieben, obwohl `\p{DI}` ginge.** Das Produktions-Image (`dunglas/frankenphp:1-php8.4`) führt PCRE2 10.44,
  lokal läuft 10.49. Ausgeschrieben ist die Regel unabhängig von der Bibliothek, so war es entschieden. Ein Abgleich mit
  ICU (Unicode 18) meldet jede neue ignorierbare Stelle, die in der Liste fehlt.
- **Der Name hat auf der Seite keine eigene Sperre.** Eine leere Überschrift bliebe ohne Prüflauf möglich. H-32 betraf nur
  den Zitatkasten; für den Namen bleibt `SponsorRegistryTest` das Tor (AK-27).

### 4 · Systemweite Änderungen

Keine außerhalb von Feature 15 im Code. Geändert sind:
- `src/Sponsor/Sponsor.php`: Konstante `GLYPHLESS`, `isBlank()`, `hasQuote()`, zwei Docblocks
- `src/Sponsor/SponsorRules.php`: `INVISIBLE_PATTERN`, UTF-8-Prüfung für Name und Zitat
- `templates/sponsor/show.html.twig`: eine Bedingung und ein Kommentar

An Tests:
- `SponsorRulesTest`: 7 Fälle neu
- `SponsorShowTest`: 5 Fälle neu
- QA8-Dateien: 40 Fälle scharf geschaltet

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu (einschließlich Datenfälle) | 12. `SponsorShowTest`: 5 × H-32. `SponsorRulesTest`: 1 × ICU-Abgleich, 5 × Betrag mit Zeichen ohne Glyphe, 1 × Leerraum trennt |
| scharf geschaltet | 40. `Qa15Nachpruefung8Test`: 33 × BF-238, 2 × BF-239. `Qa15Nachpruefung8SeitenTest`: 5 × Zitat „0“ |
| davon rot gesehen, dann grün | 45: die 40 scharf geschalteten und die 5 Fälle zu H-32, alle vor der Reparatur rot |
| nach der Reparatur geschrieben, rot in der Gegenprobe | 7 (`SponsorRulesTest`, siehe Gegenproben A bis F) |
| gelaufen in der letzten Verifikation | 2551 Tests, 17 788 Zusicherungen, alle grün, 32 übersprungen (die QA zählte 72; die 40 Reproduktionen zu BF-238/BF-239 laufen jetzt mit; keiner der 32 aus Feature 15 — `tests/Unit/Sponsor` und `tests/Functional/Sponsor` 410 Tests ohne Überspringen) |

**Gegenproben** über die Sponsor-Unit-Tests und die Sponsor-Funktionstests, zusammen 410 Tests; Ausgangslage und Rückbau
jeweils grün (`/tmp/endlech-vorlage-15/gegenproben-7.txt`):

| Variante | rot |
|---|---|
| A · `isBlank()` wie vorher (`[\s\p{Z}\p{Cf}]`) | 37 (33 Reproduktionen, ICU-Abgleich, 3 × H-32) |
| B · `GLYPHLESS` ohne `\p{Cc}` | 7 |
| C · ohne U+2800 | 5 |
| D · ohne U+3164 | 6 |
| E · `INVISIBLE_PATTERN` wie vorher | 5 |
| F · `INVISIBLE_PATTERN` ohne `(?!\s)` | 1 |
| G · Vorlage `{% if sponsor.quote %}` | 10 (5 × Zitat „0“, 5 × H-32) |
| H · ohne UTF-8-Prüfung des Namens | 1 |
| I · ohne UTF-8-Prüfung des Zitats | 1 |
| J · `hasQuote()` ohne `isBlank()` | 5 |

`lint:container` und `lint:twig` liefen ohne Befund.

**Nicht im Bild:** Die Leerprüfung für den Namen und BF-239 betreffen nur den Prüflauf. Die Ausgabe über erfundene
Einträge steht in `/tmp/endlech-vorlage-15/prueflauf-7.txt`. Die Seite zeigt einen Namen weiterhin so, wie er
eingetragen ist.

## Abschlussbericht · 2026-12-11 · achter Fehlerauftrag (BF-240)

Eingang: Die siebte Nachprüfung setzte `approved` und meldete BF-240 (niedrig). Den Fehler hat der siebte Bau
verursacht: Seine Annahme „strenger als nötig, nicht lockerer“ stimmte nicht für Beträge, die mit einem Zeichen ohne
Glyphe verklebt sind. Der Betreiber hat am selben Tag entschieden:
- **BF-240** wird behoben, wie die QA vorschlägt: Die Betragsregel prüft zwei Fassungen.
- **H-33** (der Name hat auf der Seite keine eigene Sperre) gilt als bekannte Grenze. Er steht in `befunde.md` unter
  „Akzeptiert“.

Status deshalb zurück auf `building`.

### 1 · Umgesetzt

- [x] **BF-240:** `SponsorRules::namesAmount()` ersetzt `amountComparable()`. Die Regel prüft zwei Fassungen und meldet,
  wenn eine von beiden trifft. Beide werden vorher mit NFKC normalisiert.
  - **entfernt:** `INVISIBLE_PATTERN` = Zeichen ohne Glyphe außer `[\t\n\x{0B}\f\r\x{85}]`. Der Leerraum ist
    ausdrücklich aufgezählt, nicht über `\s`.
  - **als Lücke:** Zuerst fallen die Zeichen ohne Breite weg (`ZERO_WIDTH_PATTERN` = `\p{Cf}`, U+034F, U+FE00–U+FE0F),
    dann wird jedes übrige Zeichen ohne Glyphe zum Leerzeichen.
- [x] `Qa15Nachpruefung9Test`:
  - Die 8 Reproduktionen sind scharf geschaltet, `offen()` ist entfernt.
  - Zwei Fälle mit Hangul-Füllern sind ergänzt (U+3164, U+FFA0), wie die QA vorschlug.
  - Der Docblock steht auf dem behobenen Stand.
- [x] Artefakte:
  - `befunde.md`: Freigabe, H-33 unter „Akzeptiert“, Bau-Vermerk.
  - `qa-report.md`: Behoben-Vermerk unter BUG-19.
  - `index.md`: Status.

### 2 · Offene Akzeptanzkriterien

Aus dem Auftrag ist nichts offen. Unverändert:
- AK-26 und AK-48 werden nach der Auslieferung nachgeholt.
- AK-47 ist nur bis zum Zählaufruf belegt.

### 3 · Getroffene Annahmen

- **Die Lücken-Fassung entfernt alle Zeichen ohne Breite, nicht nur die sechs, die die QA nannte** (weiches Trennzeichen,
  Nullbreiten, Wortverbinder, BOM). Der erste Bau nahm genau diese sechs. Der Vergleich über alle Zeichen fand dann 185
  Zeichen, mit denen „Ak·teur“ neu ein „TEUR“ meldete, darunter die Richtungsmarken. Mit der Menge aus Stand 6
  (`\p{Cf}`, U+034F, U+FE00–U+FE0F) sind es noch 4, nämlich die Hangul-Füller, die als Lücke gelten. Der Wächter enthält
  deshalb auch eine Richtungsmarke und den Grapheme-Joiner.
- **Die Leerraum-Ausnahme trägt keine Prüfung.** Die Gegenproben K und P bleiben grün: Die Lücken-Fassung entfernt U+180E
  als Zeichen ohne Breite und macht einen Zeilenumbruch zum Leerzeichen. Ich habe die Aufzählung trotzdem gebaut, weil sie
  freigegeben ist und die Fassung „entfernt“ sonst über Zeilen hinweg Wörter verklebte, auch wenn das heute keinen Befund
  ändert.
- **Ein Hangul-Füller mitten im Wort meldet neu.** „Ak<U+3164>teur“ wird gemeldet, denn der Füller gilt als Lücke wie in
  Stand 6 das leere Braille-Muster. Strenger, und nur bei einer absurden Eingabe.

### 4 · Systemweite Änderungen

Keine außerhalb von Feature 15. Geändert ist nur `src/Sponsor/SponsorRules.php`: zwei Konstanten und eine Methode, die
`amountComparable()` ersetzt.

An Tests:
- `SponsorRulesTest`: 1 Fall neu
- `Qa15Nachpruefung9Test`: 8 Fälle scharf, 2 neu

### 5 · Tests

| | Anzahl |
|---|---|
| Tests neu | 3: 2 × Hangul-Füller in `Qa15Nachpruefung9Test`, 1 × Wächter `testBf240UnsichtbaresImWortErzeugtKeinenBetrag` |
| scharf geschaltet | 8 (`Qa15Nachpruefung9Test`) |
| davon rot gesehen, dann grün | 10: die 8 scharf geschalteten und die 2 Hangul-Fälle |
| sofort grün, als Wächter belegt | 1, rot in den Gegenproben N und O |
| gelaufen in der letzten Verifikation | 2570 Tests, 17 809 Zusicherungen, alle grün, 32 übersprungen (keiner aus Feature 15); `lint:container` ohne Befund |

**Gegenproben** über die Sponsor-Unit-Tests und die Sponsor-Funktionstests, zusammen 429 Tests; Ausgangslage und Rückbau
jeweils grün (`/tmp/endlech-vorlage-15/gegenproben-8.txt`):

| Variante | rot |
|---|---|
| K · Leerraum-Ausnahme über `\s` | 0, siehe Annahmen |
| L · nur die Fassung „entfernt“ | 8 (verklebte Beträge) |
| M · nur die Fassung „als Lücke“ | 5 (getrennte Beträge aus BF-238) |
| N · die Lücken-Fassung ersetzt auch Zeichen ohne Breite | 2 (Wächter, „Euro­pa­park“ aus BF-196) |
| O · ohne Breite gelten nur die sechs Zeichen aus dem Vorschlag | 1 (Wächter) |
| P · Leerraum wird in der Fassung „entfernt“ mitentfernt | 0, siehe Annahmen |

**Vergleich mit Stand 6** über alle 4291 Zeichen ohne Glyphe oder Leerraum (`/tmp/endlech-vorlage-15/flip-8.txt`):
Kein Fall, den Stand 6 meldete, kommt mehr durch.

**Nicht im Bild:** Die Änderung betrifft nur den Prüflauf, keine Seite. Der Vergleich Stand 7 / Stand 8 über erfundene
Beschreibungen steht in `/tmp/endlech-vorlage-15/prueflauf-8.txt`.
