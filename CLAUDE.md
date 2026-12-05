# Endoskeleton v3.50.1

Modulares Website-Template-System für alle generierten SSI-Websites.
Repo: github.com/mmollay/endoskeleton
Demo: skeleton.ssi.at

## Regeln

1. **Nur allgemeingültige Änderungen** — was ALLE Websites betrifft gehört hierher, website-spezifisches NICHT
2. **Nach jeder Änderung**: VERSION bumpen, CHANGELOG.md updaten (die Version steht nur in `VERSION`)
3. **Committen + Pushen**: `git add -A && git commit -m 'feat/fix: vX.Y.Z — Beschreibung' && git push origin main` — **Git nie als root ausführen** (sonst gehört `.git` root und pawbot kann nicht mehr committen)
4. **Testen**: skeleton.ssi.at im Browser prüfen (oder curl)
5. **Keine Breaking Changes** an bestehenden Preset-Namen — bestehende Websites nutzen diese!

## Architektur

```
base.css                → Grundstruktur (immer geladen)
layouts/NAME.css        → modern, classic, magazine
heroes/NAME.css         → minimal, split, fullscreen, banner, veil
colors/NAME.css         → 23 Farbprofile
buttons/NAME.css        → 8 Button-Stile
fonts/NAME.css          → 8 Font-Presets
softness/NAME.css       → 5 Charakter-Stufen (sanft bis kantig)
navlayouts/NAME.css     → 4 Navigations-Layouts
spacing/NAME.css        → compact, normal, spacious
animation/NAME.css      → none, subtle, dynamic
widths/NAME.css         → compact, default, wide, full
shared.js               → Demo-Controller + Nav-Behavior
statistik.js            → Besucherzähler für Webseiten (anonym, ans Panel; eine Einbindungszeile, siehe unten)
pages/SEITE.html        → Template-Seiten (index, kontakt, impressum, datenschutz, subpage)
demo.html               → nur noch Weiterleitung auf konfigurator.html
konfigurator.html       → Live-Preview aller Kombinationen (Sidebar-Konfigurator)
config.json             → Standard-Konfiguration
```

## Pipeline-Integration

SSI-Core pipeline.sh liest aus diesem Verzeichnis:
- ENDOSKELETON_DIR="/home/pawbot/projects/endoskeleton"
- Kopiert base.css, layouts, heroes, colors, buttons, fonts, softness, shared.js in neue Websites
- pages/SEITE.html dienen als Referenz-Templates für Claude

## Besucherzähler für Webseiten (statistik.js, seit 3.63.0; Vertrag v2 Teil 1 seit 3.65.0)

Zählt die Besuche einer Webseite anonym im Panel („Meine Webseite“ → Statistik): einen Aufruf je Seite, bei jedem Verlassen (Verstecken des Tabs, Seitenwechsel) die sichtbare Zeit seit dem letzten Senden
und die Scrolltiefe, nach über 60 Sekunden Abwesenheit ein „da“. Kein Cookie, kein Web-Speicher, keine Kennung des Besuchers. Vertrag `v: 2` — das Panel muss `v: 2` und `da` annehmen (ein Panel, das nur `v: 1`
kennt, verwirft jede v2-Nachricht), bevor `statistik.js` oder eine neu gebaute Landingpage ausgeliefert wird. Einbau: `statistik.js` neben die Seiten legen und **eine Zeile unmittelbar vor `</body>` jeder Seite** setzen — die Domain klein und ohne `www.`, genau wie im Panel eingetragen:

    <script src="statistik.js" data-quelle="web:beispiel.at" defer></script>

Gesendet wird nur auf der Domain selbst (oder `www.<Domain>`); Vorschau und lokale Kopien zählen nie. `<body data-statistik="aus">`, „Nicht verfolgen“ und Global Privacy Control schalten den Zähler ab.
Das Panel zählt nur, wenn der Schalter „Besucher zählen“ der Webseite an ist. Die Content-Security-Policy der Seite muss `connect-src https://panel.ssi.at` erlauben (die `.htaccess` dieses Repos tut das nicht —
nur wer den Zähler dort einsetzt, muss sie ergänzen). Ein Google Tag oder Cookie-Banner ersetzt der Zähler nicht; die Datenschutzerklärung der Webseite nennt ihn, sobald er live ist. Tests: `tests/statistik.test.php`,
Browser: `ci/browser-statistik.js`.

## Eine Frage an Besucher und „Wo steigen Besucher aus“ (frage.js + frage.css, abschnitte.js, seit 3.82.0)

Zwei weitere kleine Skripte für Webseiten, beide anonym ans Panel und unabhängig von `statistik.js`. Einbau wie dort, je eine Zeile unmittelbar vor `</body>`:

    <script src="frage.js" data-quelle="web:beispiel.at" defer></script>
    <script src="abschnitte.js" data-quelle="web:beispiel.at" defer></script>

`frage.js` holt die eine aktive Frage der Webseite beim Panel (`GET /lp/frage`, gepflegt unter „Meine Webseite → Frage an Besucher“) und zeigt sie als kleine Karte unten:
frühestens nach 12 Sekunden oder 40 % Rollweg, nie im Formularfeld, nie über einem offenen Hinweis der Seite (`data-nicht-bei="<Selektor>"`, z. B. der Cookie-Hinweis).
Nach dem Klick stehen der Satz und der Knopf dieser Antwort (Ziel nur `#anker` oder `/pfad`). `frage.css` liegt daneben und wird von `frage.js` selbst geladen; die Seite
färbt die Karte über `--bf-grund`, `--bf-text`, `--bf-linie`, `--bf-knopf`, `--bf-knopf-text`, `--bf-radius`. Im Web-Speicher steht nur `frage-<Nummer>` = 1 (damit die
Frage nicht wiederkommt) — die Datenschutzerklärung der Webseite nennt das. `abschnitte.js` meldet beim ersten Verlassen einmal, welche Abschnitte (`<section>`, Kopf, Fuß)
in der Fenstermitte waren und welcher der letzte war; ohne Web-Speicher. Abschalter wie beim Zähler (Do Not Track, Global Privacy Control, `data-frage="aus"` bzw.
`data-statistik="aus"` am `<body>`); gesendet wird nur auf der Domain selbst. Meldungen gehen als Formularfelder (jedes höchstens 400 Zeichen). Das Panel muss die drei
Adressen kennen, bevor die Dateien ausgeliefert werden. Tests: `tests/frage.test.php` (+ `tests/frage-lauf.mjs`), Browser: `ci/browser-frage.js`.

## Jahreszeiten (jahreszeiten.js + jahreszeiten.css, seit 3.83.0)

Ein kleiner Baustein für Webseiten (nicht für Landingpages), Vorgabe AUS — eine Zeile unmittelbar vor `</body>`:

    <script src="jahreszeiten.js" defer></script>

Je nach Monat in Wien (meteorologisch) liegt eine feste, durchsichtige Ebene über der Seite: Frühling Blütenblätter und Pollen, Sommer Staub und Glühwürmchen, Herbst fallende Blätter, Winter
weiche Schneeflocken und liegender Schnee am unteren Rand (`--jz-schnee-hoehe`, `0px` = aus). Gezeichnet wird auf einer Leinwand (höchstens 90 Teilchen am Rechner, 40 am Handy, höchstens 30 Bilder pro Sekunde, Ruhe im verdeckten Tab),
ohne Bibliothek, Bilddatei, Netzwerk und Cookie. `jahreszeiten.css` liegt daneben und wird vom Skript selbst geladen. Steuerung am `<body>`: `data-jahreszeit="auto"` (Vorgabe) | `fruehling` |
`sommer` | `herbst` | `winter` | `aus`; zum Ansehen `?jahreszeit=winter` in der Adresse. Ein Schalter „Bewegung“ (unten links, `--jz-schalter-links/-unten`) lässt Besucher ausschalten; die Wahl
steht nur nach dem Klick im Web-Speicher (`es.jahreszeit`) — die Datenschutzerklärung der Webseite nennt das. Bei „weniger Bewegung“ und „Daten sparen“ bleibt es still. Farben, Dichte, Tempo über
`--jz-…` (Liste im CHANGELOG und im Kopf von `jahreszeiten.css`), hell und dunkel über `data-theme="dark"`. Tests: `tests/jahreszeiten.test.php` (+ `tests/jahreszeiten-lauf.mjs`), Browser:
`ci/browser-jahreszeiten.js`.

## Preset hinzufügen (Checkliste)

1. CSS-Datei in der richtigen Kategorie erstellen (z.B. colors/magenta.css)
2. konfigurator.html: Option im Dropdown hinzufügen
3. shared.js: Falls neue Kategorie → Logik erweitern
4. config.json: Default-Werte anpassen falls nötig
5. CHANGELOG.md updaten
6. VERSION bumpen
7. Committen + Pushen
