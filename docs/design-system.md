# Design-System

Die visuelle Sprache von Endlech.lu: Farben, Typografie, Komponenten und die
Regeln für Barrierefreiheit, an die sie gebunden sind.

**Das Wichtigste vorweg:** Es gibt keine `tailwind.config.js`. `assets/styles/app.css`
besteht aus `@import "tailwindcss"` plus Sonderblöcken und **genau einem** Token im
`@theme`-Block: `--font-sans` (die Markenschrift, seit dem 2026-09-12, BF-99). Alles
andere lebt vollständig in den Utility-Ketten der 77 Twig-Templates — dieses Dokument
ist deshalb die einzige Stelle, an der es überhaupt aufgeschrieben ist.

⚠ **Bis zum 2026-09-12 stand hier „keinen `@theme`-Block … kein einziger benannter
Design-Token".** Das galt, bis die Marke eine eigene Schrift bekam. Wer einen zweiten
Token anlegt, zieht diese Zeile mit — sonst wiederholt sich das Muster, das an einem
einzigen Tag vier Spezifikationen betraf (BF-126, BF-130, BF-132, BF-133).

Wo zwei Varianten nebeneinander existieren, ist eine als **Kanon** markiert und
die andere als **Bestand**. Bestand heißt: vorhanden, funktioniert, aber nicht
nachbauen. Die Angleichung ist ein eigenes Vorhaben — siehe
[Bekannte Abweichungen](#bekannte-abweichungen).

Verwandte Dokumente: [Datenmodell](data-model.md) · [PRD](prd.md)

---

## Inhalt

1. [Grundlagen](#grundlagen)
2. [Farbe](#farbe)
3. [Verläufe](#verläufe)
4. [Typografie](#typografie)
5. [Abstand und Layout](#abstand-und-layout)
6. [Komponenten](#komponenten)
7. [Barrierefreiheit](#barrierefreiheit)
8. [Responsive](#responsive)
9. [Diagramme](#diagramme)
10. [Druckansicht](#druckansicht)
11. [E-Mail](#e-mail)
12. [Stimulus-Controller](#stimulus-controller)
13. [Bekannte Abweichungen](#bekannte-abweichungen)

---

## Grundlagen

**Tailwind CSS v4.1** über die Standalone-CLI (`symfonycasts/tailwind-bundle`, Version fest
in `config/packages/symfonycasts_tailwind.yaml`). Keine PostCSS-Konfiguration, kein Node.

```css
/* assets/styles/app.css */
@import "tailwindcss" source(none);
@source "../../templates";
@source "../../assets";
@source "../../src";
```

Ausgeliefert wird über **Symfony AssetMapper** (seit 2026-10-22, vorher Webpack Encore):
`tailwind:build` baut `app.css` nach `var/tailwind/app.built.css`, AssetMapper liefert es
unter `/assets/styles/app-<Prüfsumme>.css` aus. TypeScript übersetzt SWC
(`sensiolabs/typescript-bundle`), Typprüfung separat per `npm run typecheck`.

> **Wer Templates ändert, muss nichts bauen und nichts committen außer dem Template.** Das
> Container-Image baut das CSS bei jedem Deploy frisch. Lokal hält der Watcher aus
> `.symfony.local.yaml` (`symfony server:start`) `var/tailwind/` aktuell — ohne ihn fehlt
> eine neue Klasse im Browser, ohne dass etwas meldet.

Die vier Sonderblöcke in `app.css`:

| Block | Zweck |
|---|---|
| `@media (max-width: 767px)` | `font-size: 16px` auf `input`/`select`/`textarea` — verhindert iOS-Auto-Zoom beim Fokussieren |
| `html:has(#warteliste)` | Smooth-Scroll nur auf der Partnerseite, und nur bei `prefers-reduced-motion: no-preference` |
| Tom-Select-Overrides | die einzige Stelle mit hartkodierten Farben — alle spiegeln Tailwind-Werte |
| `@media print` | siehe [Druckansicht](#druckansicht) |

---

## Farbe

Gezählt über alle Templates, nach Häufigkeit der Familie:

| Familie | Größenordnung | Rolle |
|---|---|---|
| **gray** | ~1000 | Text, Rahmen, Flächen — das Grundgerüst |
| **purple** | ~350 | Konto, Admin, Registrierung; Formular-Fokus im Bestand |
| **cyan** | ~250 | Marke, Navigation, Verifikation, öffentliche Aktionen |
| **green** | ~140 | Erfolg, „Ja", positive Veränderung |
| **red** | ~100 | Fehler, „Nein", destruktive Aktionen |
| **blue** | ~35 | neutrale Information, Status `confirmed` |
| **emerald** | ~27 | Ernährungsmerkmale (vegan, vegetarisch) |
| **amber** | ~23 | Warnung, Status `pending`, Ausgaben, Bewertung 4–6 |
| **teal** | einstellig | Zusammenarbeit ohne Geld (Kasten „Auch ohne Geld", Admin-Abzeichen); bis 2026-10-14 die Vereinsseite |
| orange, pink, indigo, yellow | einstellig | Einzelakzente (Küchen-Tags orange) |

### Welche Farbe ist die primäre?

Die Frage stellt sich, weil cyan und purple beide wie Primärfarben auftreten. Die
Auflösung:

- **Cyan ist die Markenfarbe.** Sie trägt die `theme_color` der PWA (`#0891b2` =
  cyan-600), das Verifikations-Abzeichen, den Navigations-Hover und alle öffentlichen
  Aktionen.
- **Die Text-Wortmarke trägt das Blau der Bildmarke**, Token `--color-brand: #01b6ed`
  (`text-brand`, `@theme` in `app.css`) — in Kopfzeile und Fußzeile. Bis 2026-09-15 stand
  sie in `text-cyan-600` bzw. `text-cyan-400` und lag sichtbar neben dem Zeichen daneben.
  ⚠ **Nur für die Wortmarke.** Auf Weiß erreicht #01b6ed 2,4:1 — für Text zu wenig; die
  Wortmarke fällt als Logo unter die Ausnahme von WCAG 1.4.3, Fließtext und Links nicht.
- **Purple ist die Aktionsfarbe des angemeldeten Bereichs.** Registrierung,
  Profil, Admin-Navigation, „Heute geöffnet"-Hervorhebung.
- Die Wortmarke zeigt beide zusammen: `Endlech` in cyan, `.lu` in purple.

Alles andere ist Zustandsfarbe und wird nie dekorativ eingesetzt.

**Es gibt keinen Dark-Mode.** Null Treffer für `dark:`. Das ist eine
Feststellung, keine Lücke — der Modus wurde nie begonnen und ist deshalb auch
nicht halb vorhanden.

---

## Verläufe

Alle Verlaufsbänder nutzen die Tailwind-v4-Syntax `bg-linear-to-*` (nicht
`bg-gradient-to-*`). Es gibt **zwei Stufen**, deren Zuordnung bisher nirgends
stand:

| Stufe | Kette | Wo |
|---|---|---|
| **Hell** — Publikumsseiten | `bg-linear-to-r from-cyan-600 to-purple-700` | Startseite, Restaurantliste, Restaurantdetail, Über Endlech |
| **Dunkel** — Geschäfts- und Datenseiten | `bg-linear-to-r from-cyan-700 to-purple-800` | Partner, Organisationen, Open Startup |

Die dunkle Stufe ist kontraststärker und trägt längere Fließtexte im Hero. Wer
eine neue Seite anlegt, wählt nach Publikum, nicht nach Geschmack.

**Sonderfälle**

| Fundstelle | Kette | Zweck |
|---|---|---|
| `templates/home/index.html.twig` (CTA unten) | `from-purple-700 to-cyan-600` | umgekehrte Richtung — setzt den Schlussakzent gegen den Hero |
| `templates/admin/base.html.twig` | `from-gray-800 to-gray-900` | Admin ist bewusst farblos |
| `templates/about/index.html.twig` | `bg-linear-to-br from-cyan-500 to-purple-600` | Icon- und Avatarkacheln |
| `templates/about/index.html.twig` | `bg-linear-to-r from-cyan-600 to-purple-600 bg-clip-text text-transparent` | einziger Text-Verlauf |

> **Ein Rest alter Syntax:** `templates/restaurant/show.html.twig` nutzt noch
> `bg-gradient-to-t from-black/70 to-transparent` für das Bild-Overlay. Die
> Druckregel greift auf `section.bg-linear-to-r` und erfasst ihn deshalb nicht —
> unkritisch, weil es ein Overlay über einem Foto ist, aber gut zu wissen.

---

## Typografie

**Inter** (Version 4.1, SIL Open Font License 1.1) über `font-sans`, selbst gehostet
und auf Latin zugeschnitten. Vier Schnitte — 400, 500, 600, 700 —, je rund 17 kB,
zusammen 80 kB. Lizenztext: `assets/fonts/Inter-OFL.txt`.

⚠ **Warum überhaupt eine eigene Schrift (BF-99).** Bis zum 2026-09-12 war es die
Systemschrift, also SF Pro auf einem Mac und Segoe UI auf Windows. Für Fließtext ist
das eine gute Entscheidung; für eine **Wortmarke** ist es keine: Der Schriftzug in den
beiden Wort-Bildmarken des Presse-Kits war als Text gesetzt, und seine Breite schwankte
gemessen zwischen 2166 und 2778 Einheiten (**28 %**), je nachdem was der Betrachter
installiert hatte. Bei einer Wortmarke ist die Schrift die Marke.

⚠ **Selbst gehostet, nicht über ein CDN.** Ein Aufruf an `fonts.gstatic.com` überträgt
die IP jedes Besuchers an einen Dritten — dasselbe Muster, aus dem Sentry in der
EU-Region läuft.

⚠ **Piktogramme und Emoji sind bewusst NICHT im Subset** (⚠, ♿, ✅). Sie bleiben bei
der Systemschrift; Inter würde sie monochrom zeichnen, wo heute das farbige
Systemzeichen steht. Enthalten sind dagegen alle typografischen Zeichen, die das
Projekt benutzt: Gedankenstriche, „Anführungszeichen“, Pfeile, ✓, € — erhoben durch
Zählung über `templates/` und `translations/`.

⚠ **`font-display: swap` mit vollständigem Fallback-Stapel.** Bis die Datei da ist,
liest sich die Seite in der Systemschrift weiter. `block` liesse den Text für bis zu
drei Sekunden unsichtbar — auf einer Barrierefreiheitsplattform die falsche Wahl.

⚠ **Die Kopfzeile hängt daran.** Inter ist breiter als SF Pro, und beim Umstellen lief
die Navigation bei 768 px in Französisch wieder über (17 px als Gast). Die Reparatur
steht in `base.html.twig`: Logo-Schriftzug erst ab `xl`, „Über uns" erst ab `lg` (dafür
in der Fussleiste ergänzt), Abstände gestaffelt `space-x-2 lg:space-x-3 xl:space-x-6`.
Gemessen: 0 px waagerechtes Scrollen in vier Sprachen bei 768, 1024, 1280 und 1440 px.

**Die Wort-Bildmarken tragen den Schriftzug als Pfade**, nicht als Text — erzeugt mit
HarfBuzz (Kerning der Schrift) und fontTools, nicht von Hand gezeichnet. Wer sie
ändert, erzeugt die Pfade neu; ein „Text in Pfade konvertieren" im Vektorprogramm
friert die Schrift des jeweiligen Rechners ein und ist damit genau der Fehler, den
BF-99 beschrieb.

### Überschriften

| Ebene | Kette | Einsatz |
|---|---|---|
| **H1 Hero** | `text-3xl md:text-5xl font-bold mb-5 leading-tight` | auf Verlaufsgrund, weiß |
| **H1 Seite** | `text-3xl font-bold text-gray-900 mb-4` | auf hellem Grund |
| **H2 Sektion** | `text-2xl md:text-3xl font-bold text-center text-gray-900 mb-3` | zentrierte Sektionstitel |
| **H2 Block** | `text-2xl font-bold text-gray-800 mb-6` | linksbündige Abschnitte |
| **H2 Panel** | `text-lg font-bold text-gray-800 mb-4` | Überschrift innerhalb einer Karte — die häufigste Überschrift im Projekt |
| **H3** | `text-lg font-bold text-gray-900 mb-2` | |
| **Overline** | `text-sm font-bold text-gray-500 uppercase tracking-wider mb-3` | Kategorienzeile über einem Block |

### Fließtext

| Rolle | Kette |
|---|---|
| Hero-Lead | `text-cyan-100 text-lg md:text-xl max-w-2xl mx-auto mb-8` |
| Body | `text-gray-800 leading-relaxed` |
| Sekundär | `text-gray-500 text-sm` |
| Kleingedrucktes | `text-xs text-gray-500` |

Die tatsächliche Verteilung ist bewusst schmal: `text-sm` und `text-xs` machen
zusammen über die Hälfte aller Größenangaben aus, `text-base` kommt kaum vor
(der Standard braucht keine Klasse). Gewichte beschränken sich praktisch auf
`font-bold`, `font-semibold` und `font-medium`.

> **`tabular-nums` in Tabellen, nicht auf der Leitzahl.** In Tabellen und an
> Diagrammachsen sollen Ziffern untereinander stehen. Die große Kennzahl im
> Hero ist dagegen ein Schriftzug — dort wirken Tabellenziffern lückenhaft.

---

## Abstand und Layout

**Sektionsrhythmus**

| Klasse | Einsatz |
|---|---|
| `py-20` | größter Hero (Startseite, Partner, Organisationen) |
| `py-16` | Standard-Sektion — der mit Abstand häufigste Wert |
| `py-12` | kompaktere Sektion, Footer |
| `py-8` | Admin-Inhalt |

**Container** — immer `container mx-auto px-4`, danach optional eine Lesebreite:

| Klasse | Einsatz |
|---|---|
| `max-w-3xl` | Standard für Text- und Formularseiten |
| `max-w-2xl` | Hero-Lead, schmale Textblöcke |
| `max-w-4xl` / `max-w-5xl` | Feature-Raster |
| `max-w-xl` / `max-w-md` | Bestätigungsseiten, Login |

**Abstände zwischen Elementen:** `gap-2` und `gap-3` innerhalb von Zeilen,
`gap-4` zwischen Karten, `gap-8` zwischen Layout-Spalten.

**Sticky-Offsets:** Sidebars stehen auf `sticky top-24`, Sprungziele tragen
`scroll-mt-24`. Beide Werte hängen an der Headerhöhe `h-20` — wer den Header
ändert, muss sie mitziehen.

**Radien — die Konvention nach Bauteil:**

| Radius | Bauteil |
|---|---|
| `rounded-full` | Aktion, CTA, Abzeichen, Chip — mit festem Text |
| `rounded-3xl` | Aktion mit Nutzertext, die umbrechen darf (z. B. der Knopf „Website von …“ auf der Sponsorenseite): einzeilig bei 48 px Höhe dieselbe Pille, mehrzeilig bleibt die Ecke 24 px — `rounded-full` schnitt dort ab fünf Zeilen durch die Schrift (BF-235) |
| `rounded-lg` | Eingabefeld, Block-Button im Formular |
| `rounded-xl` | Karte |
| `rounded-2xl` | großes Panel, Hero-Kachel |

**Schatten:** `shadow-sm` für Karten, `shadow-md` für Buttons und Hero-Bänder,
`shadow-lg` für Panels und Dropdowns. Hover hebt jeweils eine Stufe an.

---

## Komponenten

Die Ketten sind zum Kopieren gedacht. Jede ist im Bestand belegt; die Fundstelle
steht dabei.

### Karte

Der Grundstein — rund 30 Vorkommen in dieser oder einer nahen Form:

```html
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
```

| Variante | Kette |
|---|---|
| Listenkarte mit Hover | `bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition group flex flex-col` |
| Großes Panel | `bg-white rounded-2xl shadow-lg border border-gray-200 p-8` |
| Responsive Panel | `bg-white rounded-2xl shadow-sm border border-gray-200 p-6 md:p-8` |
| Sidebar | `bg-white rounded-xl shadow-sm border border-gray-200 p-6 sticky top-24` |
| Filter-Sidebar der Restaurantliste | `hidden peer-open:block lg:block mt-3 lg:mt-0 bg-white rounded-xl shadow-sm border border-gray-200 p-6 lg:sticky lg:top-24`, direkt hinter einem leeren `<details class="peer group lg:hidden">` als Schalter — unterhalb von `lg` zugeklappt, **auch mit gesetzten Filtern**, damit die Ergebnisse im ersten Bildschirm stehen (H-2026-W49-01) |
| Leerzustand | `bg-white rounded-xl border border-gray-200 p-8 text-center text-gray-500` — **ohne** Schatten |

**Verschachtelung:** `bg-white` ist die Karte, `bg-gray-50 border border-gray-100`
das Element darin (Passkey-Eintrag, Haltestelle).
`bg-gray-50` ist zugleich der Seitenhintergrund — eine Karte hebt sich also durch
Weiß ab, nicht durch Schatten allein.

### Button

**Kanon** — `templates/partner/_form.html.twig:115`, wortgleich in
`templates/organisation/_form.html.twig`:

```html
<button class="w-full md:w-auto min-h-[48px] bg-cyan-700 hover:bg-cyan-800
               text-white font-bold px-8 py-3 rounded-full shadow-md hover:shadow-lg
               motion-safe:transition
               focus:outline-2 focus:outline-offset-2 focus:outline-cyan-700
               cursor-pointer">
```

Die vier Bestandteile, die nicht verhandelbar sind: `min-h-[48px]` (Tap-Target),
`motion-safe:` (respektiert `prefers-reduced-motion`), `focus:outline-2` mit
`outline-offset-2` (sichtbarer Fokus), und eine Outline-Farbe, die die
Buttonfarbe spiegelt.

Als Link statt Button: `inline-block` statt `w-full md:w-auto`.

**Einfärbung nach Zielgruppe** — dieselbe Kette, andere Farbe:

| Zielgruppe | Farbe |
|---|---|
| Öffentlich, Gemeinden | `bg-cyan-700 hover:bg-cyan-800 … focus:outline-cyan-700` |
| Unternehmen und Vereine | `bg-purple-700 hover:bg-purple-800 … focus:outline-purple-700` |
| Destruktiv | `text-red-600 hover:text-red-800 … focus:outline-red-600` |

**Auf Verlaufsgrund** — primär und sekundär als Paar (`templates/open/index.html.twig`):

```html
<a class="inline-flex items-center gap-2 min-h-[48px] bg-white text-cyan-900 font-bold
          px-6 py-3 rounded-full shadow-lg hover:shadow-xl hover:bg-cyan-50
          motion-safe:transition focus:outline-2 focus:outline-offset-2 focus:outline-white">

<a class="inline-flex items-center gap-2 min-h-[48px] border border-white/40 text-white
          font-semibold px-6 py-3 rounded-full hover:bg-white/10
          motion-safe:transition focus:outline-2 focus:outline-offset-2 focus:outline-white">
```

**Mit Ladezustand** (Passkey-Anmeldung):
zusätzlich `disabled:opacity-60 disabled:cursor-wait` und
`motion-safe:transform motion-safe:hover:-translate-y-0.5`.

**Bestand — nicht nachbauen.** In `home/`, `security/`, `registration/`,
`profile/`, `admin/`, `community/` und `base.html.twig` steht noch die ältere
Form:

```html
<a class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-8 py-3
          rounded-full shadow-md hover:shadow-lg transition transform hover:-translate-y-0.5">
```

Ihr fehlen die Mindesthöhe, der Fokusstil und der `motion-safe`-Schutz. Sie
funktioniert, aber jede neue Aktion folgt dem Kanon.

**Admin-Kompaktbuttons** nutzen `min-h-[44px]` statt 48 — dichtere Tabellen,
Bedienung mit Maus statt Daumen.

### Formularfeld

`templates/partials/_form_field.html.twig` kapselt Label, Pflichthinweis, Widget,
Hilfetext und Fehlermeldung samt `aria-describedby` und `aria-invalid`. Es ist
ein Include, **kein registriertes Form-Theme** — ein Theme schlüge global auf
Wizard, Admin und Profil durch.

```twig
{% set input_class = 'w-full rounded-lg bg-white px-4 py-2.5 text-base text-gray-900 border motion-safe:transition'
    ~ ' focus:outline-2 focus:outline-offset-2'
    ~ (has_error
        ? ' border-red-600 focus:outline-red-700'
        : ' border-gray-500 focus:outline-cyan-700') %}
```

| Teil | Kette |
|---|---|
| Label | `block mb-1 text-sm font-semibold text-gray-900` |
| Pflicht-/Optional-Zeile | `mb-1.5 text-xs text-gray-700` |
| Fehlermeldung | `mt-1 text-sm font-semibold text-red-700` |

> **Zwei Fallen, die dort schon einmal zugeschnappt sind.**
>
> In `attr` unterdrückt nur `false` ein Attribut, **nicht `null`**.
> `'aria-invalid': null` rendert `aria-invalid=""` — und Screenreader lesen das
> als „ungültig".
>
> Der Fehlercontainer wird **immer** gerendert, auch im Gutfall leer. Sonst zeigte
> `aria-describedby` ins Leere.
>
> Das erste fehlerhafte Feld bekommt serverseitig `autofocus`. Damit funktioniert
> die Fehlerführung ohne JavaScript; Turbo tut nach einem Render dasselbe.

### Segmented Control (dreiwertige Antwort)

`templates/partials/_tristate_field.html.twig`:

```html
<div class="inline-flex rounded-lg border border-gray-300 overflow-hidden divide-x divide-gray-300 bg-white">
  <input type="radio" class="peer sr-only">
  <span class="block px-4 py-2.5 min-w-[5.5rem] text-center text-sm text-gray-600 transition
               hover:bg-gray-50
               peer-checked:bg-cyan-600 peer-checked:text-white peer-checked:font-semibold
               peer-focus-visible:ring-2 peer-focus-visible:ring-inset peer-focus-visible:ring-cyan-500">
```

> **`peer sr-only`, nicht `hidden`.** Ein `hidden`-Input ist für Tastatur und
> Screenreader nicht vorhanden. `sr-only` nimmt ihn nur optisch heraus — er
> bleibt fokussierbar, und der Fokus wird über `peer-focus-visible` am sichtbaren
> Segment dargestellt.

### Abzeichen

Zwei Formen:

| Form | Kette | Einsatz |
|---|---|---|
| **Tag** (eckig) | `text-xs bg-green-50 text-green-700 px-2 py-0.5 rounded border border-green-100` | Merkmale, Küchen (orange), Sprachen |
| **Pill** (rund) | `bg-purple-100 text-purple-700 text-xs font-semibold px-2.5 py-1 rounded-full` | Status, Linien, Kategorien |
| **Glas** (auf Verlauf) | `inline-block bg-black/20 text-white text-sm font-semibold px-4 py-1.5 rounded-full` | Hero-Auszeichnung |

⚠ **Glas ist dunkel (`bg-black/20`), nicht hell.** Weiß auf `bg-white/20` maß über den
Verläufen 2,95–4,21 : 1 (BF-203, an den Pixeln; axe meldet Verläufe nur als „incomplete“
und hält sie deshalb für bestanden). Auf `bg-black/20` sind es 5,9–10,7 : 1 (neun Vorlagen mit zwölf Etiketten, de/fr/pt,
1280/375/320 px; im Bereichskopf von 16 6,97–9,18 : 1). Dasselbe gilt für die Sprach-Abzeichen
im Kopf der Detailseite (`_hero_badges.html.twig`, `bg-black/20 backdrop-blur-sm`, 6,5–8,9 : 1) —
wo das System keine Flaggen-Emoji kennt (Windows), steht dort weißer Text.

Die Statusfarben kommen aus PHP, nicht aus dem Template:

```php
// src/Enum/WaitlistStatus.php
self::PENDING   => 'bg-amber-100 text-amber-800',
self::CONFIRMED => 'bg-blue-100 text-blue-700',
self::CONTACTED => 'bg-purple-100 text-purple-700',
self::QUALIFIED => 'bg-cyan-100 text-cyan-800',
self::CONVERTED => 'bg-green-100 text-green-700',
self::DECLINED  => 'bg-red-100 text-red-600',
```

Dieselbe Methode gibt es auf `OrganisationType` und `FinanceType`.
**`badgeClasses()` liefert ausschließlich Farbe** — Form und Größe bleiben im
Template. So lässt sich derselbe Status als Pille in der Liste und als breites
Abzeichen in der Detailansicht zeigen.

### Weitere Partials

| Partial | Parameter | Anmerkung |
|---|---|---|
| `_avatar.html.twig` | `user`, `size` (`sm`/`md`/`lg`) | Fallback sind die Initialen auf `bg-purple-100` |
| `_verified_badge.html.twig` | `restaurant`, `size` (`sm`/`lg`) | `bg-cyan-50 text-cyan-700 border border-cyan-200` |
| `_flash_messages.html.twig` | – | `border-l-4 … rounded-r-lg` + `role="alert"`; grün/rot/blau |
| `_hero_badges.html.twig` | `restaurant`, `centered` | Bewertungsampel: ≥7 grün, ≥4 amber, sonst rot |
| `_bottom_nav.html.twig` | – | `fixed bottom-0 … md:hidden`, `pb-[env(safe-area-inset-bottom)]`, Tap-Targets ≥ 44 px |
| `_cookie_banner.html.twig` | – | `role="dialog" aria-modal="false"` |
| `_form_field.html.twig` | `field`, `help`, `autofocus`, `rows` | siehe oben |
| `_tristate_field` / `_tristate_value` | `field`/`value`, `emoji`, `label` | Eingabe bzw. Anzeige |
| `_nearby_stops.html.twig` | `nearbyStops`, `restaurant` | Linien als Pillen |
| `_waitlist_success` / `_waitlist_confirmation` | siehe Datei | von beiden Wartelisten geteilt |
| `_language_switcher` / `_admin_language_switcher` | – | helle bzw. dunkle Fassung desselben Menüs |
| `_passkey_login` / `_passkey_manage` | – | Anmeldung bzw. Verwaltung |
| `_cuisine_badges.html.twig` | `restaurant` | orange Tags |
| `roadmap/_area_header.html.twig` | `active` (`roadmap`/`ideas`/`changelog`), `heading`, `intro` | Bereichskopf „Roadmap & Ideen" (Feature 16): einzeiliges Verlaufsband `py-3 md:py-4` mit Etikett auf **dunklem Glas** (`bg-black/20`, ≥ 7 : 1 — `bg-white/20` maß 3,7 : 1, BF-203) + weißem Knopf, darunter die Reiterleiste, **danach** `h1` + Einleitung auf Weiß (`kopfbreite` bündig zum Inhalt). Über der Leiste steht überall dasselbe, damit sie beim Wechseln stillsteht (BF-200). Reiter = Links mit `aria-current="page"`, alle `font-semibold`, aktiv `border-b-4 border-cyan-700` + dunkle Schrift (Form, nicht nur Farbe; nicht breiter), `min-h-[44px] min-w-[44px]`, umbrechend. Kein `h1` im Band, kein ARIA-Tab-Muster. Ohne `heading` (Einzelseite einer Idee) stellt `partials/_board_idea_card.html.twig` mit `level: 1` das `h1` |

### Stat-Kachel

`templates/open/_metric.html.twig` — die Kennzahlkachel der Transparenzseite:

```html
<div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm break-inside-avoid">
  <p class="w-11 h-11 bg-cyan-50 rounded-xl flex items-center justify-center text-2xl mb-3" aria-hidden="true">…</p>
  <p class="text-sm font-semibold text-gray-700">…</p>
  <span class="text-3xl font-bold text-gray-900">…</span>
  <span class="text-base text-gray-500">…</span>
</div>
```

`break-inside-avoid` sorgt dafür, dass die Kachel beim Drucken nicht zerrissen
wird.

---

## Barrierefreiheit

Bei einer Plattform für Barrierefreiheit ist dieser Abschnitt kein Anhang. Die
folgenden Regeln sind im Bestand durchgesetzt und gelten für neue Arbeit
verbindlich.

### Fokus ist ein `outline`, kein `ring`

```
focus:outline-2 focus:outline-offset-2 focus:outline-<farbe>-700
```

Die Outline-Farbe spiegelt die Farbe des Elements. **Nirgends steht
`outline-none`.**

Ohne eigene Farbe greift der globale Fallback in `assets/styles/app.css`
(`:focus-visible { outline: 2px solid cyan-700; outline-offset: 2px }`). ⚠ **Er steht in
`@layer base`** (BF-206): Ungeschichtet schlug er jede `focus:outline-<farbe>` aus
`@layer utilities`, unabhängig von der Spezifität — bis 2026-11-14 zeigte jede Vorlage
cyan-700, auch `focus:outline-white` auf den Verläufen (1,0–1,65 : 1). Seither wirkt die
gesetzte Farbe. **Wer eine Fokusfarbe wählt, misst sie auf ihrem Untergrund:** Weiß nur
auf Verlauf und dunklem Grund, `cyan-400` nur auf der dunklen Fußzeile.

**Ausnahme: Ein Knopf mit eigener weißer Fläche auf wechselndem Grund** (Foto, Verlauf) trägt
den Rahmen **innen**: `focus:outline-2 focus:-outline-offset-4 focus:outline-gray-900`. Außen
gibt es dort keine Farbe, die auf jedem Grund 3 : 1 hält; innen ändert sich Weiß zu gray-900
(13 : 1). Einziger Fall bisher: das Herz (Feature 17, BF-218 — Karte und Kopf der Detailseite).

> Aus dem Kopfkommentar von `_form_field.html.twig`: Ringe per `box-shadow`
> verschwinden im Windows-Kontrastmodus. Eine echte `outline` bleibt.

Die ältere Konvention `focus:ring-2 focus:ring-purple-500 focus:outline-none`
lebt im Bestand weiter, vor allem im Admin — siehe
[Bekannte Abweichungen](#bekannte-abweichungen).

### Tap-Targets

`min-h-[48px]` bei öffentlichen Primäraktionen, `min-h-[44px]` im Admin und bei
sekundären Aktionen. 44 px ist das Minimum aus WCAG 2.2; 48 px ist die Größe, die
sich mit dem Daumen zuverlässig trifft.

### Farbe trägt nie allein

Jede farbcodierte Aussage hat eine zweite Codierung:

- Veränderungen zeigen **Vorzeichen und Farbe** (`{{ delta.value > 0 ? '+' : '−' }}`)
- Dreiwertige Antworten zeigen **Emoji, Text und Farbe**
- Balken sind `aria-hidden` — die **Zahl daneben** trägt die Aussage

### Weitere Konventionen

| Regel | Umsetzung |
|---|---|
| Dekoratives ist unsichtbar für Screenreader | `aria-hidden="true"` an allen Emojis und schmückenden SVGs |
| Bewegung ist optional | `motion-safe:transition` statt `transition` (kein `motion-reduce:` im Projekt) |
| Menüs melden ihren Zustand | `aria-expanded` am Sprachumschalter; die `<details>`-Navigation meldet sich selbst und braucht deshalb **kein** handgeschriebenes `aria-expanded` |
| Dynamische Änderungen werden angesagt | `aria-live="polite"` um Turbo-Stream-Ziele und beim Typwechsel im Organisationsformular |
| Fokus wandert nach dem Absenden mit | `tabindex="-1" autofocus role="status"` auf der Erfolgsmeldung |
| Tabellen haben eine Beschriftung | `<caption class="sr-only">` |
| Radios bleiben echte Inputs | `peer sr-only`, nie `hidden` |
| Aktive Navigation ist ausgezeichnet | `aria-current="page"` in der Bottom-Nav |

### Zwei offene Punkte

- **Es gibt keinen Skip-Link.** Tastaturnutzende durchlaufen auf jeder Seite die
  vollständige Navigation, bevor sie den Inhalt erreichen.
- **`home/`, `about/` und `community/` haben keinerlei Fokusgestaltung.** Dort
  gilt der Browser-Standard, der auf farbigem Grund schlecht sichtbar ist.

---

## Responsive

Konsequent mobile-first. Drei Breakpoints im Einsatz — `xl:` und `2xl:` kommen
nicht vor.

| Präfix | Bedeutung |
|---|---|
| `sm:` | Zweispaltigkeit **innerhalb** einer Karte: `grid grid-cols-1 sm:grid-cols-2 gap-3`, Buttonreihen `flex flex-col sm:flex-row` |
| `md:` | **der Desktop-Umschaltpunkt** |
| `lg:` | Layout-Spalten: `flex flex-col lg:flex-row gap-8` mit `lg:w-1/4` (Filter) bzw. `lg:w-1/5` (Admin-Sidebar) |

Was an `md:` umschaltet:

- Header-Navigation `hidden md:flex` ↔ Bottom-Navigation `md:hidden`
- `<main>` trägt `pb-16 md:pb-0`, damit Inhalt nicht hinter der Bottom-Nav liegt
- Wortmarke `hidden md:block`
- Typografie skaliert fast ausschließlich hier: `text-2xl md:text-3xl`
- Formular-Submit `w-full md:w-auto`

---

## Diagramme

Die Regeln stammen von der Transparenzseite `/open` und gelten für jede weitere
Datenvisualisierung. Die Partials liegen in `templates/open/`: `_metric`, `_bar`,
`_histogram`, `_sparkline`.

**Eine Farbe je Serie.** Eine frühere Ampelfärbung der Punkteverteilung
(grün/cyan/bernstein je nach Punktzahl) kodierte die Balkenlänge ein zweites Mal
als Farbe. Die Position trägt die Ordnung bereits; die Farbe fügte nichts hinzu
und Bernstein lag bei 1,49:1 Kontrast.

**Cyan für Ausgaben, Purple für Einnahmen.** Die beiden Markenfarben, geprüft:
ΔE 26,4 bei normalem Sehen, 13,6 bei Deuteranopie, beide über 3:1 gegen Weiß.

> **Kein Bernstein für Ausgaben.** Bernstein ist eine Warnfarbe. Betriebskosten
> sind kein Problem, und sie sollen auch nicht wie eines aussehen.

**Balken** (`_bar`) haben eine 4 px runde Datenkante und bleiben an der
Grundlinie eckig. Die Spur ist eine hellere Stufe derselben Farbe, nicht
neutrales Grau. Balken sind `aria-hidden`.

**Histogramm** (`_histogram`) nutzt Säulen, keine gestapelten Querbalken — die
Punktzahl ist eine geordnete Skala, und nur nebeneinander liest man die Form der
Verteilung. Die Säulen reichen auf **85 %** der Höhe; die oberen 15 % sind der
Streifen für das Wertlabel.

**Verlaufslinie** (`_sparkline`) ist reines SVG ohne Bibliothek, mit
`vector-effect="non-scaling-stroke"` für gleichbleibende 2 px Strichstärke.

> **Keine `<circle>`-Punkte.** `preserveAspectRatio="none"` streckt das
> Koordinatensystem — richtig für einen Zeitverlauf, aber es macht aus Kreisen
> Ellipsen. Der aktuelle Wert steht deshalb als Zahl über der Grafik.

**Jede Grafik hat eine Tabellen-Entsprechung**, aufklappbar in einem `<details>`
oder als eigene Tabelle daneben.

---

## Druckansicht

Angelegt für den PDF-Export von `/open` vor Fördergesprächen, wirkt aber auf
allen Seiten.

In `templates/base.html.twig` tragen Header, Footer, Bottom-Navigation und
Cookie-Banner `print:hidden`; `<main>` bekommt `print:pb-0`.

Der `@media print`-Block in `app.css` erledigt vier Dinge:

| Regel | Grund |
|---|---|
| `print-color-adjust: exact` | die Balkenfarben sind Daten, keine Dekoration |
| Verlaufsbänder verlieren Fläche **samt Textfarbe der Nachfahren** | sie tragen `text-white` — sonst stünde Weiß auf Weiß |
| `<details>` wird aufgeklappt, `<summary>` ausgeblendet | die Tabellenansichten der Diagramme sollen im PDF stehen |
| `figure, table { break-inside: avoid }` | keine zerrissenen Diagramme |

---

## E-Mail

`templates/email/base.html.twig` ist eine eigene Ebene: Inline-CSS und
Tabellenlayout, weil E-Mail-Clients weder Tailwind noch moderne Selektoren
zuverlässig unterstützen. Die Farbwerte sind dieselben:

| Element | Wert | Entspricht |
|---|---|---|
| Seitenhintergrund | `#f9fafb` | gray-50, wie `<body>` der Website |
| Karte | `#ffffff`, `border-radius: 12px`, `box-shadow: 0 1px 3px rgba(0,0,0,0.1)` | `rounded-xl shadow-sm` |
| Kopfbereich | `linear-gradient(135deg, #0891b2, #9333ea)` | cyan-600 → purple-600 (seit 2026-09-15; vorher violet-600 #7c3aed) |
| Knöpfe und Links | `#9333ea` (Knopf mit weißer Schrift, 5,4:1) | purple-600, wie der Registrierungsknopf der Website |
| `.lu` in der Wortmarke | `#e9d5ff` | purple-200 |
| Kleingedrucktes | `#9ca3af`, 11 px | gray-400 |

> **Wer die Markenfarbe ändert, muss diese Datei mit anfassen** — sie zieht keine
> Tailwind-Klasse nach.

---

## Stimulus-Controller

Zwölf eigene Controller in `assets/controllers/`, automatisch registriert über
`assets/controllers.json`.

| Controller | Aufgabe |
|---|---|
| `collection_form_controller` | Symfony-`CollectionType` dynamisch erweitern und kürzen |
| `cookie_consent_controller` | Banner zeigen, Wahl 365 Tage speichern; der Footer-Link öffnet es über ein Fenster-Event erneut |
| `csrf_protection_controller` | CSRF-Token als Double-Submit-Cookie |
| `hello_controller` | ungenutztes Symfony-Beispiel |
| `image_sort_controller` | Restaurantbilder per Drag & Drop sortieren (SortableJS) |
| `language_switcher_controller` | Sprachmenü, pflegt `aria-expanded` |
| `nav_dropdown_controller` | schließt das `<details>`-Menü bei Escape und Außenklick |
| `organisation_type_controller` | typspezifische Formularblöcke umschalten, Wechsel in einer Live-Region ansagen |
| `passkey_ui_controller` | Sichtbarkeit, Ladezustand und übersetzte Fehlertexte rund um WebAuthn |
| `suggestion_wizard_controller` | fünfstufiger Vorschlags-Wizard samt Prüfung der Pflichtfragen |
| `tom_select_controller` | Küchen-Autocomplete mit Anlegen neuer Einträge |

Dazu registriert `assets/stimulus_bootstrap.ts` zwei Fremd-Controller aus
`@web-auth/webauthn-stimulus` unter eigenen Namen: `passkey-auth` und
`passkey-register`.

> **Diese beiden dürfen nicht in `controllers.json` stehen.** Das StimulusBundle
> löst jeden Eintrag dort gegen ein Composer-Paket auf und bricht den Build mit
> „Could not find package".

---

## Bekannte Abweichungen

Vier Stellen, an denen zwei Generationen nebeneinander laufen. Sie sind kein
Fehler, sondern gewachsener Bestand — die neueren Seiten sind strenger, weil die
Anforderungen dazugelernt haben. Die Tabelle existiert, damit eine spätere
Angleichung planbar ist, ohne dass jemand erneut zählen muss.

### 1. Fokusgestaltung

| | Kanon | Bestand |
|---|---|---|
| Kette | `focus:outline-2 focus:outline-offset-2 focus:outline-<farbe>-700` | `focus:ring-2 focus:ring-purple-500 focus:outline-none` |
| Vorkommen | 38 | 57 |

| Verzeichnis | Bestand | Kanon |
|---|---:|---:|
| `admin/` | 37 | 11 |
| `restaurant/` | 7 | 0 |
| `profile/` | 5 | 0 |
| `registration/` | 4 | 0 |
| `security/` | 3 | 0 |
| `partials/` | 1 | 7 |
| `organisation/` | 0 | 8 |
| `partner/` | 0 | 6 |
| `open/` | 0 | 6 |
| `home/`, `about/`, `community/` | 0 | 0 |

Die letzte Zeile ist die dringlichste: Dort gibt es **gar keine** Fokusgestaltung.

### 2. Buttons

| | Kanon | Bestand |
|---|---|---|
| Farbe | `bg-cyan-700 hover:bg-cyan-800` | `bg-purple-600 hover:bg-purple-700` |
| Mindesthöhe | `min-h-[48px]` | keine |
| Bewegung | `motion-safe:transition` | `transition transform hover:-translate-y-0.5` |
| Fokus | `focus:outline-2 …` | keiner |
| Verzeichnisse | `partner/`, `organisation/`, `open/`, `partials/` | `home/`, `security/`, `registration/`, `profile/`, `admin/`, `community/`, `base.html.twig` |

### 3. Hero-Verläufe

Zwei Stufen — `from-cyan-600 to-purple-700` und `from-cyan-700 to-purple-800`.
Die Zuordnung nach Publikum (siehe [Verläufe](#verläufe)) ist stimmig, war aber
bis zu diesem Dokument nirgends festgehalten.

### 4. Verlaufssyntax

`templates/restaurant/show.html.twig` nutzt noch das v3-Präfix
`bg-gradient-to-t`. Alle übrigen Stellen sind auf `bg-linear-to-*` umgestellt.

### Und eine Grundsatzfrage

**Der `@theme`-Block trägt nur Schrift und `--color-brand`.** Jede übrige
Farbentscheidung wird in jedem Template neu ausgeschrieben. Solange das System klein ist, funktioniert das; es bedeutet
aber, dass eine Änderung der Markenfarbe heute ein Suchen-und-Ersetzen über 77
Templates plus die E-Mail-Vorlage plus `manifest.webmanifest` wäre. Benannte
Tokens (`--color-brand`, `--color-accent`) würden das auf eine Stelle
zusammenziehen — der Umbau ist überschaubar, aber nicht kostenlos.
