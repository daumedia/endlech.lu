# Product Requirements Document

Artefaktpfad: `docs/`

**Endlech.lu** — die offene Plattform für barrierefreie Gastronomie in Luxemburg.

| | |
|---|---|
| **Stand** | 21. August 2026 |
| **Version** | v2026.08.09 (Beta) |
| **Lizenz** | MIT · offener Datensatz unter CC BY 4.0 |
| **Sprachen** | Luxemburgisch (Vorgabe), Deutsch, Französisch, Englisch, Portugiesisch (pt-PT, seit 2026-09-15) |

Verwandte Dokumente: [Datenmodell](data-model.md) · [Design-System](design-system.md)
 · [App-Shell](app-shell.md) · [Feature-Inventar](../features/index.md)

Für die SDD-Kette: Der Artefaktpfad ist `docs/`. Das Datenmodell heißt hier aus
gewachsenen Gründen `data-model.md`, nicht `datenmodell.md`.

---

## Zur Lesart

Dieses Dokument trennt zwei Arten von Aussagen:

- **Ohne Kennzeichnung:** belegt aus Code, Templates, Übersetzungen, README oder
  CHANGELOG. Zitate sind wörtlich und stammen aus dem, was heute öffentlich auf
  der Seite steht.
- **▸ Vorschlag** / **▸ Hypothese:** meine Ableitung. Nicht beschlossen, nicht
  veröffentlicht, als Diskussionsgrundlage gedacht.

Diese Trennung ist nicht dekorativ. Auf `/partner` und `/organisationen` laufen
Wartelisten für Angebote, deren Preise ausdrücklich noch nicht feststehen — ein
PRD, das erfundene Zahlen wie beschlossene aussehen ließe, würde genau die
Glaubwürdigkeit beschädigen, die das Produkt zu seinem Kernversprechen gemacht
hat.

---

## Inhalt

1. [Vision und Mission](#vision-und-mission)
2. [Das Problem](#das-problem)
3. [Zielgruppen](#zielgruppen)
4. [Produktprinzipien](#produktprinzipien)
5. [Funktionsumfang heute](#funktionsumfang-heute)
6. [Erfolgskennzahlen](#erfolgskennzahlen)
7. [Geschäftsmodell](#geschäftsmodell)
8. [Roadmap](#roadmap)
9. [Risiken und offene Fragen](#risiken-und-offene-fragen)
10. [Nicht im Umfang](#nicht-im-umfang)

---

## Vision und Mission

> **„Barrierefreiheit soll kein Zufall sein.** Mit Endlech.lu wollen wir Menschen
> mit eingeschränkter Mobilität helfen, Restaurants in Luxemburg zu finden, die
> wirklich zugänglich sind — geprüft von der Community, für die Community."
>
> — `about.mission_text`

Der Name trägt das Versprechen: *endlech* ist Luxemburgisch für „endlich".

**Das Produkt kommt nicht aus einer Marktlücke, sondern aus einem Alltag.**

> „Ich bin Michael, 30 Jahre alt und seit Geburt mit SMA2 (Spinale
> Muskelatrophie Typ 2) beeinträchtigt. Als leidenschaftlicher Programmierer und
> Fotograf weiß ich aus eigener Erfahrung, wie wichtig echte Barrierefreiheit im
> Alltag ist — und genau das treibt mich bei Endlech.lu an."
>
> — `about.founder_bio`

**Entstehung**

| Zeitraum | Schritt |
|---|---|
| 2018 | erste Planung |
| 2020 | aktive Entwicklung |
| 2022 | unfreiwillige Pause |
| Ende 2025 | Neustart |
| März 2026 | erste Live-Version mit echten Daten |
| August 2026 | Transparenzseite, Wartelisten, Passkey-Anmeldung |

**Fernziel.** Aus der Fußzeile: *„Die Plattform für barrierefreie Gastronomie in
Luxemburg. Gemeinsam für mehr Inklusion."* Der Anspruch ist Vollständigkeit für
ein kleines Land — nicht Wachstum über dessen Grenzen hinaus.

---

## Das Problem

Die schärfste Formulierung steht auf der Partnerseite und richtet sich an
Restaurantbetreiber:

> **„Ihr Gast steht vor der Tür — und dreht wieder um."**
>
> „Eine Stufe am Eingang, eine Tür, die zu schmal ist, ein WC im Untergeschoss:
> Für viele Menschen in Luxemburg endet der Restaurantbesuch, bevor er beginnt."

Drei Ebenen:

**Für Gäste** ist Barrierefreiheit heute nicht planbar. Weder Google Maps noch
die Websites der Häuser beantworten die Fragen, auf die es ankommt: Wie breit ist
die Tür? Ist das WC im Erdgeschoss? Passt ein Rollstuhl zwischen die Tische? Wer
darauf angewiesen ist, ruft vorher an — bei jedem einzelnen Lokal.

**Für Betriebe** ist der Aufwand unklar und der Nutzen unsichtbar. Wer umbaut,
kann es niemandem zeigen; wer nicht umbaut, merkt nicht, wen er verliert.

**Für Gemeinden** fehlt die Datengrundlage. Es gibt keine Erhebung, wie
barrierefrei die Gastronomie eines Ortes ist — und damit keinen Ausgangswert, an
dem sich Fortschritt messen ließe.

### Der zeitliche Hebel

Die Partnerseite nennt den rechtlichen Rahmen:

> „Das luxemburgische Gesetz vom 7. Januar 2022 über die Zugänglichkeit von
> Orten, die dem Publikum offenstehen, gilt auch für bestehende Restaurants. Für
> sie läuft die Frist zur Anpassung bis zum **1. Januar 2032**."

Dazu die Förderung: **50 % der Kosten, gedeckelt auf 24 000 € HTVA.**

Damit hat jedes Restaurant in Luxemburg in den kommenden Jahren einen konkreten
Anlass, sich mit dem Thema zu befassen — und einen Grund, es öffentlich zu
zeigen.

---

## Zielgruppen

### 1. Gäste mit eingeschränkter Mobilität

**Bedarf:** vor dem Losfahren wissen, ob es geht.

**Heutiger Weg:** `/restaurants` mit vierzehn kombinierbaren Filtern (Rollstuhl,
WC, Assistenzhund, Beleuchtung, Wickeltisch, Behindertenparkplatz, Stadt,
Küche, Sprachen, vegan/vegetarisch/halal, nur verifizierte) → Detailseite mit
Kontakt, Fotos, Türbreite, Tischabstand und Haltestellen in der Nähe.
Öffnungszeiten führt Endlech.lu seit 2026-12-05 bewusst nicht mehr — sie
veralteten schneller, als jemand sie nachtrug; aktuell sind sie bei Google Maps.

**Offener Punkt:** Kein Konto nötig, aber auch keine Möglichkeit, ~~Favoriten zu
speichern oder~~ eine eigene Erfahrung zu hinterlassen.

**Favoriten sind mit Feature `17` gebaut** (Stand 2026-11-14, **noch nicht
ausgeliefert**): Wer ein Konto hat, merkt ein Lokal mit einem Tipp aufs Herz, sammelt
Lokale in eigenen, privaten Listen, hält je Lokal eine private Notiz fest und findet alles
auf der Seite „Gespeichert“; in der Suche filtert „Nur meine Favoriten“. Damit bringt ein
Konto einen Nutzen über das Einreichen hinaus. **Offen bleiben Bewertungen und eigene
Erfahrungen** — die Notiz ist privat und keine Bewertung.

### 2. Restaurantbetreiber

**Bedarf:** wissen, was fehlt; zeigen können, was da ist.

**Heutiger Weg:** Der Eintrag entsteht ohne Zutun des Hauses — durch das Team
oder über einen Community-Vorschlag. Wer mehr will, trägt sich auf `/partner` in
die Warteliste ein (Double-Opt-In, kein Konto, keine Zahlung).

**Angekündigte Leistungen:** Beratungsbericht, Inclusion-Box, Sichtbarkeit.

### 3. Gemeinden

**Bedarf:** eine Bestandsaufnahme der eigenen Gastronomie.

> „Wir erfassen die Gastronomie in Ihrer Gemeinde vor Ort – Lokal für Lokal, nach
> denselben Kriterien wie überall auf Endlech.lu. Am Ende wissen Sie, wo Ihre
> Gemeinde steht, und Ihre Einwohner sehen es auch."

**Ergebnisse:** öffentliche Karte, schriftlicher Bericht, Präsentation im
Gemeinderat. **Dauer:** 8–16 Wochen. **Versprechen:** *„Sie bezahlen die
Erhebung, nicht das Ergebnis."*

**Heutiger Weg:** `/organisationen/gemeinden` mit eigener Landing-Page und
Warteliste.

### 4. Unternehmen und Vereine

**Bedarf:** gesellschaftliches Engagement mit sichtbarem Bezug — mit Geld, mit dem
eigenen Team oder indem man die Ergebnisse weiterträgt.

> „Sie können Barrierefreiheit in Luxemburg mitfinanzieren oder ohne Geld mit uns
> zusammenarbeiten. In beiden Fällen bekommen Sie nichts, was andere nicht
> bekommen: Wer mitfinanziert, wird als Unterstützer genannt – keine bessere
> Bewertung, keine bevorzugte Platzierung, kein Einfluss auf Inhalte."

**Sponsoring als ein Paket** (seit Feature 15, 2026-10-28): monatlich oder jährlich,
**Preis nur auf Anfrage**, gleich für alle. Gegenleistung: das Logo im Footer jeder Seite und eine
eigene Sponsorenseite unter `/sponsoren` — keine Stufen, kein Betrag auf der Seite. *(Bis dahin
vier Formate mit Geld oder Team: Inclusion-Boxen finanzieren, Mitarbeitende als Testpersonen,
eine Gemeinde-Erhebung mitfinanzieren, Übersetzungen und Workshops. Alle entfallen, auch das
Team-Format.)* Der Preis steht bewusst nicht öffentlich: Preis × Zahl der Logos ergäbe die
Einnahmen und höbe die Quartalssperre (Prinzip 5) auf.

**Formate ohne Geld:** Zugang zu aggregierten Daten, gemeinsame Kommunikation,
Weiterempfehlung an die eigenen Mitglieder. *„Dafür zahlen Sie nichts, und Sie
erhalten kein Honorar."*

**Ausschluss für Sponsoren, öffentlich benannt:** Gastronomieketten und Betriebe,
die selbst auf Endlech.lu bewertet werden — sonst wären Bewertungen käuflich.
*(Bis 2026-10-14 zusätzlich Umbaufirmen sowie Hersteller und Lieferanten von Produkten,
die in Beratungsberichten genannt werden könnten. Beide dürfen seither sponsern,
Betreiberentscheidung.)*

**Heutiger Weg:** `/organisationen/unternehmen`, gemeinsame Seite und ein
Formulartyp für beide.

> **Entscheidung 2026-10-14: kein Beirat.** Bis dahin waren Vereine eine eigene
> Zielgruppe mit eigener Seite, und die Seite versprach einen Beirat, der über
> Kriterien, Gewichtung im Score und Methodenänderungen mitentscheidet (zwei
> Sitzungen im Jahr, Mitglieder öffentlich benannt). Gestrichen, weil zu viele
> Beteiligte die Entscheidungen verlangsamen. Die Kriterien legt Endlech.lu
> seither allein fest. Vereine laufen mit Unternehmen zusammen;
> `/organisationen/vereine` leitet dauerhaft weiter.

---

## Produktprinzipien

Diese fünf Sätze stehen so oder sinngemäß öffentlich auf der Seite. Sie sind
damit keine internen Leitlinien, sondern eingegangene Verpflichtungen.

### 1. Bewertungen sind nicht käuflich

> „Wir sind eine Plattform für Barrierefreiheit. Wären unsere Bewertungen
> käuflich, wären sie wertlos — für Ihre Gäste und für Sie."

Konkret: *„Eintrag, Barrierefreiheits-Daten und Score sind und bleiben kostenlos
und öffentlich — für jedes Restaurant in Luxemburg, ob Partner oder nicht."* Und:
*„Die Mitgliedschaft hat keinerlei Einfluss auf Ihre Bewertung, Ihre Platzierung
in Suchergebnissen oder Ihre Sichtbarkeit in Filtern."*

**Technische Entsprechung:** Es gibt kein Feld, über das sich Sichtbarkeit
erkaufen ließe. `PartnerWaitlistEntry` hat keinerlei Wirkung auf
`RestaurantRepository::findPaginated()`.

### 2. Lücken werden gezeigt, nicht versteckt

> „Alle zwölf Kantone stehen in der Liste, auch die ohne einen einzigen Eintrag.
> Die weißen Flecken sind die ehrlichere Hälfte der Aussage."

**Technische Entsprechung:** `CantonResolver` **rät nicht**. Ein Ort, der nicht
sicher zugeordnet werden kann, erscheint als „unzugeordnet", nicht als
Vermutung.

### 3. Nicht gemessen heißt nicht erfüllt

`App\Open\AccessibilityScore` vergibt 0–10 Punkte aus acht gleichgewichteten
Merkmalen. Was nicht erfasst ist, zählt als nicht erfüllt. Der Wert misst also
**dokumentierte** Barrierefreiheit — nicht die tatsächliche.

### 4. Derselbe Maßstab gilt für uns

> „Wir verlangen von Restaurants, offenzulegen, wie barrierefrei sie sind.
> Denselben Maßstab legen wir an uns selbst an: Wie viele Lokale sind erfasst,
> wie viele haben wir persönlich geprüft, was kostet der Betrieb und woher kommt
> das Geld."

### 5. Zahlen erst, wenn sie belastbar sind

> „Wir zeigen Einnahmen erst, wenn ein vollständiges Quartal vorliegt."

**Technische Entsprechung:** Die Sperre ist strukturell. Die Beträge stehen
während der Sperrfrist gar nicht erst im Ergebnis-Array — lägen sie darin und
wären nur im Template verborgen, wären sie über `/open.json` abrufbar.

---

## Funktionsumfang heute

Alle Web-Routen liegen unter `/{_locale}` (`lb`|`de`|`fr`|`en`). Die REST-API und
die Daten-Endpunkte sind bewusst sprachfrei.

### Restaurantsuche — öffentlich, kein Konto nötig

| Route | Funktion |
|---|---|
| `/` | Startseite: Hero, „So funktioniert's", die sechs bestbewerteten Häuser |
| `/restaurants` | Liste mit vierzehn Filtern, drei Sortierungen, Seitenblättern (6 pro Seite) |
| `/restaurants/{id}` | Detailseite: Barrierefreiheit, Maße, Kontakt, Fotogalerie, Bestellwege, Haltestellen in der Nähe |
| `/criteria` | Kriterienkatalog — wonach bewertet wird |
| `/about` | Über Endlech: Mission, Person, Zeitleiste |
| `/legal` | Impressum und Datenschutz |

Die Haltestellen kommen über `PublicTransportService` aus der HAFAS-Schnittstelle
(24 Stunden gecacht); ohne API-Schlüssel bleibt der Block still leer.

### Community

| Route | Zugriff | Funktion |
|---|---|---|
| `/community/suggest` | `ROLE_USER` | fünfstufiger Wizard, zwölf Pflichtfragen mit „Ja / Nein / Weiß nicht" |
| `/community/thanks` | öffentlich | Bestätigung |

### Konto und Anmeldung

| Route | Funktion |
|---|---|
| `/register`, `/verify/{token}` | Registrierung mit E-Mail-Bestätigung (Token 24 Stunden gültig) |
| `/login` | Passwort **oder Passkey** — der Passkey-Knopf verlangt keine E-Mail-Eingabe |
| `/profile` | Name, E-Mail, Avatar, Passwort, Passkeys, eigene Einreichungen |

**Passkeys** (WebAuthn) stehen gleichrangig neben dem Passwort. Die Begründung
aus dem CHANGELOG: *„Endlech.lu richtet sich an Menschen mit Behinderungen – und
verlangte bislang genau eine Sache, die für viele davon die größte Hürde ist: ein
Passwort abzutippen."* Ein Konto lässt sich per Passkey **nicht** anlegen, nur
absichern.

### Vertrieb

| Route | Funktion |
|---|---|
| `/partner` | Landing-Page + Warteliste für Restaurants |
| `/organisationen` | Übersicht der beiden Organisationstypen + Warteliste |
| `/organisationen/gemeinden`, `…/unternehmen` | eigene Seite je Zielgruppe, Formulartyp vorgewählt; `…/vereine` leitet seit 2026-10-14 mit 301 auf `…/unternehmen` |

Beide Wartelisten teilen sich `WaitlistConfirmationService`: Token → Speichern →
Bestätigungsmail. Scheitert der Versand, ist die Anmeldung trotzdem gesichert.
Schutz gegen Missbrauch: Honeypot-Feld ohne Validierungsfehler (ein Fehler
verriete dem Bot die Falle) und ein Rate-Limit von 5 Versuchen je IP und Stunde.

Die Organisationsformulare funktionieren **ohne JavaScript**: Ohne Skript sind
alle drei Feldgruppen sichtbar und beschriftet.

### Transparenz

| Route | Funktion |
|---|---|
| `/open` | Kennzahlen zu Plattform, Wirkung und Finanzen, mit Verlauf und Druckansicht |
| `/open.json` | dieselben Kennzahlen maschinenlesbar |
| `/open/dataset.csv`, `/open/dataset.json` | vollständiger Datensatz unter CC BY 4.0 |

Der Datensatz enthält **keine** E-Mail-Adressen und Telefonnummern.

### Verwaltung — `ROLE_ADMIN`

| Bereich | Umfang |
|---|---|
| `/admin` | Kennzahlen-Übersicht |
| `/admin/restaurants` | vollständiges CRUD, Verifizieren, Fotos hochladen und sortieren |
| `/admin/vorschlaege` | Vorschläge prüfen, genehmigen (erzeugt das Restaurant) oder ablehnen |
| `/admin/warteliste` | beide Wartelisten kombiniert, Status pflegen, Restaurant zuordnen |
| `/admin/finanzen` | Finanzposten pflegen, Snapshot von Hand auslösen |

### Schnittstellen und App

**REST-API `/api/v1`** — sprachfrei, JWT, als Backend einer nativen iOS-App
gebaut: Anmeldung und Registrierung, Restaurantliste mit denselben Filtern,
Detail, Bilder, eigenes Profil, eigene Einreichungen. Dokumentiert unter
`/api/docs` (Swagger UI).

**PWA** — über Safaris „Zum Home-Bildschirm" installierbar: Vollbild, App-Icon,
Service Worker mit Offline-Fallback, mobile Bottom-Navigation.

---

## Erfolgskennzahlen

### Was heute tatsächlich gemessen wird

Alle Werte stammen aus `App\Open\OpenStatsService` und stehen live auf `/open`
sowie unter `/open.json`. Monatlich friert `app:metrics:snapshot` sie in einem
`MetricSnapshot` ein.

**Plattform** — Abdeckung und Prüftiefe

| Feld | Bedeutung |
|---|---|
| `restaurants` | erfasste Häuser |
| `verified`, `verifiedShare` | davon vom Team vor Ort geprüft, absolut und als Anteil |
| `communesCovered` / `totalCommunes` / `communeCoverage` | Gemeinden mit mindestens einem Eintrag, von 100 |
| `cantonsCovered` / `totalCantons` | Kantone, von 12 |
| `unassigned` | Einträge, deren Ort sich nicht zuordnen ließ |
| `averageScore`, `maxScore`, `scoreDistribution` | Punktzahl 0–10 und ihre Verteilung |
| `byCanton`, `byCommune` | dieselben Werte je Gebietseinheit |

**Wirkung** — was in den erfassten Häusern tatsächlich vorhanden ist

`stepFreeEntrances`, `accessibleRestrooms`, `assistanceDogsWelcome`,
`brightLighting`, `changingTables`, `disabledParking`, `wideDoors`,
`wheelchairTableSpacing`, dazu `documentedDoorWidths` und
`documentedTableSpacing` (wie viele überhaupt ausgemessen wurden) sowie
`inclusionBoxesDelivered`.

> Die Trennung zwischen `wideDoors` und `documentedDoorWidths` ist der
> Kernindikator für die Datenqualität: Sie zeigt, wie viel der Aussage auf
> Messung beruht und wie viel auf Abwesenheit von Messung.

**Finanzen** — Ausgaben je Kategorie mit Anteil, Gesamtausgaben,
Gesamteinnahmen (nach Quartalssperre), Saldo, Stand der letzten Pflege.

**Verlauf** — `MetricSnapshot` hält je Monat 13 Zahlen plus einen vollständigen
JSON-Abzug fest. Ohne Snapshot zeigt `/open` **keine** Veränderungen — eine
Veränderung gegen einen unbekannten Ausgangswert wäre erfunden.

**Fehler** — Sentry, nur in `prod`, EU-Region, `send_default_pii: false`.
**Nutzung** — seit Feature 11 cookielos mit **Umami, selbst betrieben** auf einem zweiten
Server: Seitenaufrufe ohne Suchparameter, Herkunft nur als Domain, Land, Suchtrichter (Liste →
Filter → Detailseite → Kontaktweg), Wartelisten-Trichter und einige Engagement-Ereignisse. Kein
Cookie, keine gespeicherte IP-Adresse, kein Kontobezug; die Sitzungskennung wechselt täglich.
Die Bedingung dafür stand vorher öffentlich auf `/roadmap`: *„Infrage kommt nur ein Weg ohne
Cookies und ohne Personendaten — sonst bleibt es ungebaut."* Einzelheiten in
`features/11-nutzungsmessung/`. Die Zahlen sieht nur der Betreiber; sie dienen dem Growth-Loop
(`growth/`), nicht als öffentliche Kennzahl.

### ▸ Vorschlag: Zielkorridore

Belastbare Ziele fehlen — es gibt Kennzahlen, aber keine Schwellen, an denen
sich Erfolg oder Stillstand ablesen ließe. Vier Vorschläge, jeweils mit
Begründung:

| Kennzahl | Vorschlag | Warum diese Größe |
|---|---|---|
| **Gemeindeabdeckung** | 25 der 100 Gemeinden binnen zwölf Monaten | Ein Viertel des Landes ist die Schwelle, ab der eine Karte nicht mehr nach Einzelfällen aussieht — und das Argument gegenüber der 26. Gemeinde trägt. |
| **Verifikationsquote** | mindestens 30 % vom Team vor Ort geprüft | Darunter wird „community-geprüft" zur Behauptung. Die Quote ist wichtiger als die absolute Zahl der Einträge. |
| **Messquote** | 60 % der Einträge mit dokumentierter Türbreite | `AccessibilityScore` bestraft fehlende Messungen. Ohne steigende Messquote sinkt der Durchschnittswert, je mehr Häuser dazukommen — ein Wachstum, das wie Verschlechterung aussieht. |
| **Vertriebstrichter** | Bestätigungsquote der Wartelisten ≥ 60 % | Wer den Double-Opt-In nicht abschließt, war nie interessiert. Unter 60 % stimmt etwas an Ansprache oder Zustellung nicht. |

Bewusst **nicht** vorgeschlagen: Besucherzahlen und Verweildauer. Für eine
Plattform, deren Nutzen darin besteht, dass jemand *nicht* umsonst hinfährt, wäre
Verweildauer das falsche Signal.

---

## Geschäftsmodell

### Belegt

Drei Erlöspfade, alle noch **ohne öffentlichen Preis und ohne Zahlungsabwicklung im Code**:

| Pfad | Zielgruppe | Art | Stand |
|---|---|---|---|
| **Partnerprogramm** | Restaurants | wiederkehrend | Warteliste; *„Preise und Paketumfang stehen noch nicht fest. Wer auf der Warteliste steht, erfährt sie als Erstes"* |
| **Erhebungen** | Gemeinden | Projektauftrag | Warteliste; Umfang beschrieben (Karte, Bericht, Gemeinderat), Dauer 8–16 Wochen |
| **Sponsoring** | Unternehmen und Vereine | wiederkehrend (monatlich oder jährlich) | **ein Paket, Preis auf Anfrage** (Feature 15; ⚠ der Betrag steht bewusst in keiner Datei des öffentlichen Repositorys); Nennung im Footer und auf `/sponsoren`, Rechnung von Hand; Ausschluss öffentlich |

**Die Zusammenarbeit ohne Geld ist ausdrücklich kein Vertriebskanal.** *„Dafür
zahlen Sie nichts, und Sie erhalten kein Honorar."* Sie läuft über denselben
Formulartyp wie das Sponsoring (seit 2026-10-14, vorher eigener Vereinstyp).

**Kostenseite**, laufend erfasst in `FinanceEntry` und veröffentlicht: Hosting,
E-Mail-Versand, Apple-Developer-Programm, Domain, Material für Inclusion-Boxen.
Die Kategorie `APPLE_DEVELOPER` belegt, dass die iOS-App bereits Geld kostet,
bevor sie existiert.

**Was strukturell ausgeschlossen ist:** bezahlte Platzierung, bezahlte Bewertung,
Werbung. Nicht durch eine Richtlinie, sondern dadurch, dass es kein Feld gibt,
das so etwas ausdrücken könnte.

### ▸ Hypothese: der Trichter hinter `WaitlistStatus`

Die sechs Status lesen sich als Vertriebsstufen. Was je Stufe zu beobachten
wäre:

| Stufe | Frage | Kennzahl |
|---|---|---|
| `pending` → `confirmed` | Kommt die Mail an, ist das Interesse echt? | Bestätigungsquote |
| `confirmed` → `contacted` | Melden wir uns schnell genug? | Tage bis zur ersten Antwort |
| `contacted` → `qualified` | Passt die Anfrage zum Angebot? | Qualifizierungsquote |
| `qualified` → `converted` | Trägt der Preis? | Abschlussquote, Dauer |
| → `declined` | Warum nicht? | Ablehnungsgründe (heute nicht erfasst) |

**Fehlendes Feld:** Es gibt keinen strukturierten Ablehnungsgrund — nur
`message` als Freitext. Wer wissen will, ob am Preis, am Zeitpunkt oder am
Zuschnitt gescheitert wird, müsste das ergänzen.

### ▸ Hypothese: die Reihenfolge der Erlöspfade

Der Gemeindepfad sollte zuerst tragfähig werden, obwohl das Partnerprogramm
zuerst gebaut wurde. Begründung: Eine Gemeinde-Erhebung bringt in einem Auftrag
zwanzig bis vierzig neue Einträge und damit genau das, was der Plattform heute
fehlt — Abdeckung. Das Partnerprogramm skaliert dagegen mit der Zahl der Häuser,
die den Eintrag schon kennen. Der zweite Pfad wird umso leichter, je weiter der
erste getragen hat.

---

## Roadmap

> **Seit Feature `07` steht diese Roadmap öffentlich** unter `/roadmap`, seit Feature `16`
> als Reiter des Bereichs „Roadmap & Ideen“ neben den Ideen (`/roadmap/ideen`, vorher
> `/community/ideen`) und dem Changelog — in drei
> Spalten, ohne Termine, jeder Eintrag mit Begründung. Die Zuordnung der Vorhaben zu
> den Spalten folgt dem Abschnitt *Vorschlag: Reihenfolge* weiter unten; die Texte
> liegen in der Übersetzungsdomain `roadmap`, die Struktur in
> `App\Roadmap\RoadmapRegistry`. **Wer hier ein Vorhaben ergänzt oder streicht,
> zieht die Registry mit** — sonst laufen die interne und die öffentliche Fassung
> auseinander. Der Abschnitt *Bewusst zurückgestellt* erscheint dort als Block
> „Bewusst nicht gebaut".

### Belegt offen

| Vorhaben | Beleg |
|---|---|
| **Kartenansicht** | `CHANGELOG.md`: „**Map:** Kartenansicht der Locations. *(geplant)*" — die Koordinaten liegen bereits an jedem Restaurant |
| ~~**Favoriten**~~ — **umgesetzt in Feature `17`** (gebaut, Stand 2026-11-14, noch nicht ausgeliefert) | README, unerledigt: „User Profiles: Save favorites". ⚠ Steht bis zum Release weiter öffentlich unter „Geplant“ (`RoadmapRegistry`, Eintrag `favourites`); die Roadmap-Durchsicht beim Release nimmt ihn heraus (17/AK-70, Aufgabe T29). Erst dann diese Zeile löschen |
| **Bewertungen und Kommentare** | README, unerledigt: „Reviews: Comment system for accessibility feedback" |
| **Native iOS-App** | `/api/v1` ist ausdrücklich als deren Backend gebaut; Kostenposten `APPLE_DEVELOPER` läuft bereits |
| **Chat-Widget** | Stand bis 2026-08-30 nur auf dem externen Board `endlech.userjot.com` (Status „Planned") und in keinem Projektartefakt. Mit Feature `06` hierher überführt; das externe Board wird abgeschaltet |
| **KI-Filter** | Ebenda, Status „Planned". Was genau gefiltert werden soll, ist nicht festgehalten — der Punkt ist ein Merkposten, keine Anforderung |
| **Android-App · Google-Login · Apple-Login** | Ebenda, Status „Pending". Vollständigkeitshalber notiert; keiner der drei ist bisher begründet oder priorisiert |
| **Berechnete Punktzahl auf der Restaurantkarte** | Feature `13`, aus `12/OF-01`: `rating` wird von Hand gepflegt und nirgends erklärt, `/open` rechnet längst `AccessibilityScore` — zwei Zahlen für dieselbe Frage |
| **„Nicht vorhanden“ und „nicht erfasst“ unterscheiden** | Feature `14`, aus `12/OF-02`: die Detailseite zeigt für beides „Nicht verfügbar“ und sagt das in ihrem Hilfetext selbst; die Freigabe macht aus „Weiß nicht“ ein „Nein“ |

> **Herkunft der letzten vier Zeilen:** Bis August 2026 lief unter
> `endlech.userjot.com` ein extern gehostetes Ideen-Board, verlinkt aus der
> Fußzeile. Es enthielt sieben Einträge, alle vom Betreiber selbst, alle mit
> null Stimmen — kein Community-Bestand. Beim Bau von Feature `06` wurden die
> dort noch nicht anderweitig erfassten Vorhaben hierher übernommen und das
> externe Board abgeschaltet. „Presskit" und „iOS app" standen bereits.

### Bewusst zurückgestellt

Aus `CLAUDE.md`, jeweils mit Begründung dokumentiert: Conditional UI (Passkey-
Autofill), Passkey-Registrierung neuer Konten, Passkeys in der REST-API,
Attestation-Prüfung, Apple-Splash-Screens, Pull-to-Refresh, Push-Notifications,
vollständiger Mobile-Audit aller Seiten.

### ▸ Vorschlag: Reihenfolge

**Zuerst — Bewertungen.** Nicht wegen des Funktionsumfangs, sondern weil hier
eine Lücke zwischen Versprechen und Produkt klafft (siehe
[Risiken](#risiken-und-offene-fragen)). Die Startseite wirbt mit „Bewerten" und
„echten Bewertungen von echten Besuchern"; beides gibt es nicht. Von allen
offenen Punkten ist das der einzige, der ein bestehendes Versprechen einlöst
statt ein neues zu geben.

**Danach — Karte.** Der sichtbarste Zugewinn für Gäste, technisch vorbereitet
(Koordinaten vorhanden), und zugleich das Ergebnis, das eine Gemeinde-Erhebung
vorzeigbar macht.

**Danach — Favoriten.** Klein, in sich abgeschlossen, gibt dem Konto einen
Nutzen über das Einreichen hinaus. — **Gebaut als Feature `17`** (Stand 2026-11-14,
noch nicht ausgeliefert), vor Bewertungen und Karte: mehr als hier vorgeschlagen — zum
Herz kamen eigene Listen, eine private Notiz je Lokal und der Filter „Nur meine
Favoriten“.

**Zuletzt — iOS-App.** Die PWA deckt den mobilen Fall bereits ab. Eine native App
kostet laufend Geld und Pflegeaufwand; sie lohnt sich, wenn es genug Inhalt gibt,
den man unterwegs braucht — nicht vorher.

---

## Risiken und offene Fragen

### 1. Ein Kernversprechen ist nicht eingelöst

Die Startseite wirbt mit „Bewerten" und *„Echte Bewertungen von echten Besuchern.
Keine Werbung, keine bezahlten Einträge."* Die Über-Seite spricht von der
Plattform, die *„mit jeder Bewertung"* wächst.

**Tatsächlich gibt es keine Nutzer-Bewertungen.** `Restaurant::$rating` ist ein
einzelnes Zahlenfeld, das im Admin-Formular gepflegt wird; eine Review-Entity
existiert nicht. Auch die Kriterienseite formuliert vorsichtiger: *„Die
Bewertungen auf Endlech.lu basieren auf Erfahrungen unserer Community."*

Zwei Wege: die Funktion bauen, oder die Texte an das anpassen, was das Produkt
tut. Nichts zu tun ist der schlechteste von beiden — gerade bei einer Plattform,
deren wichtigstes Kapital Glaubwürdigkeit ist.

### 2. Der Score bestraft Wachstum

`AccessibilityScore` zählt nicht Gemessenes als nicht erfüllt. Jedes neue,
unvollständig erfasste Haus senkt damit den Durchschnitt — auch dann, wenn es
tatsächlich gut zugänglich ist. Je erfolgreicher die Erfassung, desto
schlechter sieht die Kennzahl aus.

Die Regel selbst ist richtig (siehe
[Produktprinzipien](#produktprinzipien)). Was fehlt, ist die zweite Zahl daneben:
die Messquote. Sie steht bereits im Datensatz (`documentedDoorWidths`,
`documentedTableSpacing`), aber nicht als eigene Kennzahl im Hero.

### 3. Alleinbetrieb

Entwicklung, Redaktion, Vor-Ort-Prüfung, Vertrieb und Buchhaltung liegen bei
einer Person. Der Deploy erfolgt per Merge nach `production`, ohne Testgate.
Fällt diese Person aus, steht alles — und die Wartelisten laufen weiter.

### 4. Die Wartelisten versprechen etwas, das es noch nicht gibt

Beide Seiten sammeln Kontakte für Angebote ohne Preis. Das ist offen kommuniziert
und rechtlich sauber (Double-Opt-In, Einwilligungszeitpunkt gespeichert). Das
Risiko liegt in der Zeit: Wer sich im August einträgt und im Februar noch nichts
gehört hat, ist als Interessent verloren.

**Offene Frage:** Wie lange darf eine Anmeldung unbeantwortet bleiben, bevor eine
Zwischennachricht fällig wird?

### 5. Zwei Datenbanken

Lokal und in der CI läuft MySQL 8.0, auf Production `mysql:8` (8.4-Reihe,
schwebender Tag). Bis 2026-10-22 stand hier MariaDB 10.5 — der Stand bei
Cloudways; seit dem Umzug auf Coolify ist der Unterschied auf eine Unterversion
geschrumpft. Geblieben ist das andere Risiko: Migrationen laufen nur, wenn der
Post-Deployment-Command in Coolify gesetzt ist. Fehlt er, meldet ein Deploy grün,
und jede betroffene Seite wirft danach 500.

### 6. Abhängigkeit von fremden Schnittstellen

Die Haltestellen kommen aus der HAFAS-Schnittstelle, der E-Mail-Versand über
Brevo. Beide sind mit sanftem Ausfall abgesichert (leerer Schlüssel = Funktion
still aus), aber beide sind nicht ersetzbar ohne Aufwand.

### 7. Die README ist an mehreren Stellen überholt

Sie führt „Multilingual", „Crowdsourcing" und „Authentication" als offene Punkte,
obwohl alle drei live sind. Wer das Projekt zum ersten Mal ansieht, unterschätzt
es dadurch.

---

## Nicht im Umfang

Bewusste Grenzen — nicht vergessen, sondern entschieden:

| Nicht enthalten | Begründung |
|---|---|
| **Zahlungsabwicklung** | Kein Preis steht fest; ohne Preis kein Bezahlvorgang |
| **Tischreservierung** | Andere machen das besser; es hätte keinen Bezug zur Barrierefreiheit |
| **Lieferung und Bestellung** | Nur Verlinkung über `OrderingOption` — Endlech.lu ist kein Marktplatz |
| **Selbstauskunft der Betriebe** | Betreiber können ihre eigenen Werte nicht setzen. Das wäre der kürzeste Weg, das Prinzip „Bewertungen sind nicht käuflich" praktisch auszuhebeln |
| **Bewertungen außerhalb der Gastronomie** | Geschäfte, Ämter, Arztpraxen wären dieselbe Mechanik — aber eine andere Erhebung, andere Kriterien und ein anderes Versprechen |
| **Ausdehnung über Luxemburg hinaus** | *„100 % Luxemburg. Speziell für die Luxemburger Gastronomie. Lokal, relevant, aktuell."* Die Gemeindeliste, die Kantonszuordnung und der Rechtsrahmen sind auf das Land zugeschnitten |
| **Dark Mode** | Nie begonnen; keine halbfertige Umsetzung im Bestand |
| **Besucherverfolgung** | Keine Cookies, kein Wiedererkennen über Tage, kein Kontobezug, keine Werbe- oder Fremd-Analysedienste. Die cookielose Nutzungsmessung (Feature 11) ist davon ausgenommen, weil sie unter genau dieser Bedingung gebaut wurde |
| **Besucherzahlen als Zielkennzahl** | Gemessen wird seit Feature 11, aber nicht als Ziel und nicht öffentlich: Für eine Plattform, deren Nutzen darin besteht, dass jemand *nicht* umsonst hinfährt, wären Besucherzahl und Verweildauer das falsche Signal (siehe „Zielkorridore") |
