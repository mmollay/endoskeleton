# Changelog — SSI Endoskeleton

Format: [Keep a Changelog](https://keepachangelog.com/de/1.0.0/)

---

## [3.91.0] — 2026-12-14

Neuer Baustein **„Bildergalerie“** (`galerie`): 3 bis 12 Bilder im Raster (schmal eine Spalte, ab 30 rem zwei, ab 48 rem drei, ab 64 rem vier), je
Bild ein Knopf zur Großansicht und auf Wunsch eine Unterschrift. Die Großansicht ist ein `<dialog>` (lp.js, `showModal`): Enter oder Leertaste öffnet,
Escape schließt, Pfeiltasten blättern, ein Klick neben das Bild schließt, danach liegt der Fokus wieder auf dem Knopf des zuletzt gezeigten Bildes.
Ohne JavaScript bleibt das Raster mit allen Bildern und Unterschriften. `modules/gallery.js` wird nicht genutzt (gehört zu den SSI-Webseiten, fügt
Inline-Styles ein, ohne `aria-modal` und ohne Fokus-Rückgabe; lp-Seiten laden nur `es/lp.js`). `base.css`, `shared.js`, Presets, `pages/` und `api/`
sind unverändert; bestehende Seiten ändern sich nicht.

### Added
- `lp/bausteine.json`: Baustein `galerie` — Felder `titel` (Zeile bis 80, frei; fehlt: keine Überschrift, der Abschnitt heißt per `aria-label`
  „Bildergalerie“), `bilder` (Liste 3–12, Pflicht; je Eintrag `bild` als Bild-Objekt `{datei, alt}`, Pflicht, mit `alt_pflicht`, und `unterschrift`
  als Zeile bis 120, frei); Regel `hoechstens: 3`.
- Schema: Bild-Feld mit `"alt_pflicht": true` sperrt `"dekorativ": true` (eine Galerie zeigt Inhalt); fehlender oder leerer Alt-Text sperrt wie bisher.
- `Kontext::oeffnen()` nimmt einen Namen für Abschnitte ohne Überschrift (`aria-label` statt `aria-labelledby`); `Kontext::GROESSEN['galerie']`.
- `lp/bausteine/galerie.php`, Großansicht in `lp/lp.js`, Raster und Großansicht in `lp/lp.css` (ohne Inline-Style).
- Neue `lp-`-Klassen: `lp-galerie`, `lp-galerie--raster`, `lp-galerie-liste`, `lp-galerie-eintrag`, `lp-galerie-knopf`, `lp-galerie-bild`,
  `lp-galerie-unterschrift`, `lp-galerie-dialog`, `lp-galerie-schliessen`, `lp-galerie-gross`, `lp-galerie-beschriftung`, `lp-galerie-text`,
  `lp-galerie-zaehler`, `lp-galerie-blaettern`.
- Musterbuch: `galerie--raster`; Test `tests/galerie.test.php`.

---

## [3.90.0] — 2026-12-14

Neuer Baustein **„Text mit Bild“** (`bildtext`): Überschrift, Text und auf Wunsch ein Knopf neben einem Bild — Variante `bild-rechts` (Vorgabe)
oder `bild-links`, auf dem Handy steht das Bild über dem Text. Beliebig oft auf einer Seite (höchstens 6). Ohne Skript.
`base.css`, `shared.js`, Presets, `pages/` und `api/` sind unverändert; bestehende Seiten ändern sich nicht.

### Added
- `lp/bausteine.json`: Baustein `bildtext` — Felder `titel` (Zeile bis 80, Pflicht), `text` (Absatz bis 400, Pflicht), `bild` (Bild-Objekt `{datei, alt}` wie bei `person`, Pflicht; ohne Alt-Text sperrt der Prüfer wie bei jedem Bild), `knopf` (Knopf-Objekt `{text, ziel}`, frei); Regel `hoechstens: 6`.
- `lp/bausteine/bildtext.php`: H2 wie bei den übrigen Abschnitten (Abschnitt mit `aria-labelledby`), im HTML Textspalte vor dem Bild (Lesereihenfolge), Bild mit Maßen und `srcset` (Größe „halb“).
- Neue `lp-`-Klassen: `lp-bildtext`, `lp-bildtext--bild-rechts`, `lp-bildtext--bild-links`, `lp-bildtext-inhalt`, `lp-bildtext-text`, `lp-bildtext-bild`.
- Musterbuch: `bildtext--bild-rechts`, `bildtext--bild-links`; Test `tests/bildtext.test.php`.

---

## [3.89.0] — 2026-12-14

Landingpage mit **Heatmap**: Wohin Besucher klicken und wie weit sie scrollen — dasselbe Verfahren wie bei den SSI-Webseiten. `lp.js` schickt beim ersten
Verlassen der Seite EINMAL die Nachricht „heatmap“ (Vertrag v2) an dieselbe Zähl-Adresse; das Panel zeigt sie im Reiter „Ergebnisse“ → „Heatmap“.
Keine Cookies, kein Web-Speicher, keine Kennung des Besuchers; Do Not Track, Global Privacy Control und `data-lp-statistik="aus"` gelten auch hier.
`base.css`, `shared.js`, Presets, `pages/` und `api/` sind unverändert; neue `lp-`-Klassen gibt es nicht; am HTML der Seiten ändert sich nur der Versionsstempel von `lp.js`.

### Added
- `lp/lp.js`: Heatmap im Statistik-Block — höchstens 30 Klicks `[x % der Breite, y ‰ der Seitenhöhe, Index]`, höchstens 12 Namen (`data-heatmap`, `id` oder Text eines Links/Knopfs, 40 Zeichen; Eingabefelder nie), Tiefe in 5-%-Schritten; über 2000 Byte ohne Namen. Die Seitenhöhe wird beim Verlassen einmal gelesen (geteilt mit „verlassen“).
- Test `tests/heatmap.test.php`; Browsertest: genau eine Nachricht, auch nach mehrfachem Verlassen; Felder des Vertrags; kein Feldinhalt, kein Feldname; Abschalter senden auch keine Heatmap; Seite ohne Formular.

### Changed
- Bestehende Seiten senden die Heatmap erst nach Anheben der Marke auf 3.89.0 und neuem Veröffentlichen.

---

## [3.88.0] — 2026-12-14

Landingpage **zählt auch ohne Anmeldeformular**: Bis 3.87.0 las `lp.js` Liste und Zähl-Adresse der anonymen Statistik nur aus dem Formular — eine Seite
ohne Formular (`anmeldung.sichtbar` = false) zählte nichts. Jetzt stehen beide am `<body>` der Seite, und `lp.js` nimmt sie von dort, wenn kein Formular da ist.
Keine Cookies, kein Web-Speicher; Do Not Track, Global Privacy Control und `data-lp-statistik="aus"` gelten unverändert.
`base.css`, `shared.js`, Presets, `pages/` und `api/` sind unverändert; neue `lp-`-Klassen gibt es nicht.

### Added
- `Bauer::zaehlen()`: Liste aus dem ersten Baustein „anmeldung“ mit Liste (auch abgeschaltet), Zähl-Adresse aus dem Formularziel des Profils (`…/anmelden` → `…/treffer`); fehlt eines, bleibt es bei „zählt nichts“.
- Test `tests/zaehlen.test.php`; Browsertest: Seite ohne Formular sendet `aufruf` und `verlassen`, nie `formular`/`absenden`; die Abschalter wirken; Rechtsseiten senden nichts.

### Changed
- `lp/rahmen.php`: `<body>` der Seite trägt `data-lp-liste` und `data-lp-zaehlen` (nicht auf Impressum und Datenschutz). Jede gebaute Seite mit bekannter Liste und Formularziel ändert sich um diese zwei Angaben.
- `lp/lp.js`: Statistik nimmt die Werte des Formulars, ohne Formular die am `<body>`; ein Formular ohne Zähl-Ziel zählt wie bisher nichts.
- Bestehende Seiten zählen erst nach Anheben der Marke auf 3.88.0 und neuem Veröffentlichen.

---

## [3.87.0] — 2026-12-14

Landingpage mit **Google Analytics 4**: Das neue Seitenfeld `meta.ga4_id` (nur die Mess-ID `G-` und 4–12 Großbuchstaben/Ziffern, kein Tag Manager)
zeigt dasselbe Einwilligungsbanner wie das Meta-Pixel — mit beidem EIN Banner und eine Wahl. Erst nach „Zustimmen“ lädt `lp.js` gtag.js; Ablehnen
oder Widerruf schalten GA4 ab und löschen seine Cookies. Ohne `ga4_id` baut jede Seite Byte für Byte wie bisher.
`base.css`, `shared.js`, Presets, `pages/` und `api/` sind unverändert; neue `lp-`-Klassen gibt es nicht.

### Added
- `lp/bausteine.json`: Seitenfeld `meta.ga4_id` (seit 3.87.0).
- `Profil::GA4_STANDARD`, `BEIDE_STANDARD`, `BEIDE_OHNE_FORMULAR` (Bannertexte), `GA4_DATENSCHUTZ` und `Profil::datenschutzMitGa4` (Absatz „Google Analytics“ in der Datenschutzerklärung, wenn das Profil ihn nicht selbst hat).
- `Pruefer::einwilligung`: Ein eigener Bannertext (`einwilligung_pixel`) muss Google nennen, sobald `ga4_id` gesetzt ist.
- Musterbuch `anmeldung--karte--ga4`; Test `tests/ga4.test.php`; Browsertest: vor Zustimmung keine Anfrage, danach gtag.js mit der Mess-ID, nach Widerruf wieder keine.

### Changed
- `lp/rahmen.php`: Banner auch nur mit Mess-ID; Titel „Cookies für Anzeigen und Statistik“ bzw. „Cookies für Statistik“; `data-lp-ga4`.
- `lp/lp.js`: Die Wahl gilt je Pixel UND Mess-ID — eine alte Zustimmung nur für das Pixel gilt nicht für GA4. Nach einer Anmeldung `generate_lead`.
- `Profil::pixelText`: Parameter `$meta`, `$google`.

---

## [3.86.0] — 2026-12-13

Landingpage **ohne Termin** (eine Dauer-Seite, z. B. Imagewerbung): Der Baustein „termin“ bekommt den Schalter `sichtbar` (janein, Vorgabe an) wie die
Anmeldung in 3.85.0. Dazu die Anrede je Seite (`meta.anrede`), ein Cookie-Banner ohne „anmelden“ auf Seiten ohne Formular und ein Abschluss, der ohne Text und
ohne lebenden Knopf nichts baut. Fehlen die Felder, baut jede Seite mit Formular Byte für Byte wie bisher.
`base.css`, `shared.js`, Presets, `pages/` und `api/` sind unverändert; neue `lp-`-Klassen gibt es nicht.

### Added
- `lp/bausteine.json`: Feld `termin.sichtbar` und Seitenfeld `meta.anrede` (`du` | `Sie`), beide seit 3.86.0; Bausteine „termin“ und „abschluss“ geändert 3.86.0.
- `Kontext::ABSCHALTBAR` (anmeldung, termin) und `Kontext::anrede()` (meta.anrede, sonst die des Profils).
- `Profil::PIXEL_OHNE_FORMULAR`: Bannertext ohne „und dich anmeldest“ / „und sich anmelden“.
- Musterbuch `termin--karte--ohne`; Prüfliste: Punkt „Seite ohne Termin“.

### Changed
- `Kontext::abgeschaltet()`: auch ein Termin mit `sichtbar: false`. Er baut nichts (kein JSON-LD-Event), `hat(['termin'])` findet ihn nicht (keine Uhr im
  Kopfbereich), und jeder Knopf zu ihm fällt weg.
- `Schema`: Bei einem abgeschalteten Baustein sind seine Felder nicht Pflicht (auch `termine` darf leer sein); was dasteht, wird weiter geprüft.
- `Pruefer`: Ein abgeschalteter Termin sperrt nicht, wenn alle Termine vorbei sind, und sein Preis zählt nicht gegen „kostenlos“.
- `Kontext::du()` und das Cookie-Banner (`Profil::pixelText($daten, $anrede, $formular)`) folgen `meta.anrede`; ein eigener Bannertext des Profils hat weiter Vorrang.
- Baustein „abschluss“: ohne Text und mit einem Knopf ins Leere baut er nichts statt eines leeren Bandes mit Überschrift (bisher 3.85.0: Überschrift allein).

### Tests
- `tests/ohnetermin.test.php` (OT01–OT08): Katalog, Schema, Byte-Gleichheit mit Termin, Bau ohne Termin, Prüfer, Anrede und Banner, Abschluss, Musterbuch/Prüfliste/Skill/CHANGELOG.
- `tests/ohneanmeldung.test.php` OA04: der Abschluss ohne Text baut ohne Formular nichts mehr (mit Text bleibt er, OT07).

---

## [3.85.0] — 2026-12-12

Landingpage **ohne Anmeldeformular**: Der Baustein „anmeldung“ bekommt den Schalter `sichtbar` (janein, Vorgabe an). Mit `"sichtbar": false` ist die Seite
eine Standard-Landingpage ohne Formular. Fehlt das Feld oder steht es auf `true`, baut jede Seite Byte für Byte wie bisher.
`base.css`, `shared.js`, Presets, `pages/` und `api/` sind unverändert; neue `lp-`-Klassen gibt es nicht.

### Added
- `lp/bausteine.json`: Feld `anmeldung.sichtbar` (seit 3.85.0), Baustein „anmeldung“ geändert 3.85.0.
- `Kontext::abgeschaltet()` (eine Anmeldung mit `sichtbar: false`) und `Kontext::tot()` (führt ein Ziel zu ihrem Anker oder ihrer Überschrift?).
- Musterbuch `anmeldung--karte--ohne`; Prüfliste: Punkt „Seite ohne Anmeldeformular“.

### Changed
- `Bauer`: ein abgeschalteter Baustein baut nichts (auch kein mitlaufender Knopf); er bleibt im Bauplan, weil das Panel Felder über ihre Stelle adressiert.
- `Kontext::hat()`/`sprungziel()` finden ihn nicht: Schnellwahl 1 („Jetzt zum nächsten Live-Zoom anmelden“) und der zweite Anmeldeknopf unter der Aufzeichnung fallen weg;
  Erfolgsberichte (`bericht_ziel`) und Aufzeichnung bleiben.
- `Kontext::knopf()` gibt nichts aus, wenn das Ziel tot ist (Kopfbereich, Abschluss, Termin, Preise); `Kontext::videoDatei()` lässt dann den Knopf nach dem Video-Ende weg
  (Kopfbereich mit `video_ende_knopf`, Baustein „video“ mit `ende_knopf`).
- `Pruefer::formular()`: ohne sichtbare Anmeldung kein Formularziel, keine Einwilligung, kein Honigtopf, kein Anker „anmeldung“ verlangt.

### Tests
- `tests/ohneanmeldung.test.php` (OA01–OA08): Katalog, Schema (nur true/false), Byte-Gleichheit mit Formular, kein Link auf `#anmeldung` und kein Formular ohne,
  Schnellwahl, Knopf nach dem Video, Prüfer ohne Formularziel, Musterbuch/Prüfliste/Skill/CHANGELOG.

---

## [3.84.0] — 2026-12-07

Jahreszeiten (`jahreszeiten.js`, `jahreszeiten.css`) **ohne Schalter „Bewegung“**: Die Bewegung ist ruhig und passt zur Seite, einen Aus-Schalter gibt es nicht mehr.
Seiten ohne die Einbindungszeile, Landingpages, `base.css`, `shared.js`, `statistik.js`, `frage.js` und alle Presets sind unverändert.

### Removed — Schalter „Bewegung“
- Der Knopf `jz-schalter` mit `jz-zustand` (und `aria-pressed`) entfällt samt seinen Regeln und Variablen `--jz-schalter-links`, `--jz-schalter-unten`, `--jz-schalter-ebene`,
  `--jz-schalter-grund`, `--jz-schalter-text`, `--jz-schalter-linie`; im Druck verschwindet nur noch `jz-ebene`.
- Kein Web-Speicher mehr: eine früher gespeicherte Wahl `es.jahreszeit` (`an` | `aus`) wird nicht mehr gelesen — sonst sähe ein Besucher, der einmal „aus“ gewählt hat, nie wieder
  Bewegung, ohne sie zurückholen zu können. Die Datenschutzerklärung einer Webseite braucht dazu keinen Absatz mehr.
- „Daten sparen“ (`navigator.connection.saveData`) steuert nicht mehr.

### Changed
- Es steuern nur noch `prefers-reduced-motion: reduce` (still; ändert der Besucher die Einstellung, folgt die Ebene) und `data-jahreszeit` am `<body>` bzw. `?jahreszeit=` in der Adresse.

### Tests
- `tests/jahreszeiten.test.php`: kein Schalter in Skript und Stil, kein Web-Speicher, kein „Daten sparen“, Druckregel nur für die Ebene; CHANGELOG und CLAUDE.md beschreiben das.
- `ci/browser-jahreszeiten.js`: in keiner Jahreszeit und bei keinem Wert ein Schalter; eine alte Wahl „aus“ im Web-Speicher blendet die Ebene nicht aus und nichts wird geschrieben;
  „weniger Bewegung“ bleibt still, auch mit einer alten Wahl „an“; Wechsel der Systemeinstellung zur Laufzeit blendet aus und wieder ein.

---

## [3.83.0] — 2026-12-05

Ein neuer, kleiner Baustein für Webseiten (nicht für Landingpages): **Jahreszeiten**. Eine feste, durchsichtige Ebene zeigt je nach Datum leise bewegte Teilchen —
Schneeflocken im Winter, fallende Blätter im Herbst, Blütenblätter im Frühling, Staub und Glühwürmchen im Sommer. Er ist **Vorgabe AUS**: ohne die Einbindungszeile ändert sich
nichts; bestehende Seiten und Landingpages bauen Byte für Byte wie mit 3.82.0. `base.css`, `shared.js`, `statistik.js`, `frage.js` und alle Presets sind unverändert.

### Added — Jahreszeiten (`jahreszeiten.js`, `jahreszeiten.css`)
- Einbau: `<script src="jahreszeiten.js" defer></script>` unmittelbar vor `</body>`. `jahreszeiten.css` liegt daneben und wird vom Skript selbst geladen; die Ebene kommt erst, wenn der Stil
  da ist — es gibt keinen Layout-Sprung. Kein Netzwerk, kein Cookie, keine Messung, kein Ton, keine Bibliothek, keine Bilddatei.
- Jahreszeit nach dem Monat in Wien (meteorologisch): Frühling 1.3.–31.5., Sommer 1.6.–31.8., Herbst 1.9.–30.11., Winter 1.12.–28./29.2. Die Regel ist eine reine Funktion
  (`window.EndoJahreszeit.fuer(datum)`) und mit allen Grenztagen geprüft.
- Steuerung am `<body>`: `data-jahreszeit="auto"` (Vorgabe) | `fruehling` | `sommer` | `herbst` | `winter` | `aus` (`aus` schaltet alles ab, auch den Schalter). Zum Ansehen:
  `?jahreszeit=winter` in der Adresse (geht vor dem Attribut, wird nicht gespeichert; Unsinn gilt als `auto`).
- Frühling: Blütenblätter und Pollen; Sommer: Staubkörner und wenige Glühwürmchen (sehr sparsam); Herbst: drehende, schwingende Blätter in Braun, Orange, Ocker; Winter: weiche, gefüllte Flocken in drei
  Tiefen (fern klein, blass und langsam, nah größer, weicher und schneller; sanftes Schwanken; jede Tiefe einmal aus radialen Verläufen gemalt und dann gestempelt) mit einem Glühen, das auf hellem Grund
  blaugrau und auf dunklem weiß ist, und liegender Schnee: ein hügeliger Streifen am unteren Rand (8 % der Höhe, nur sechs Farbverläufe mit zarter blauer Schattierung, keine Bilddatei), halbdurchsichtig,
  ohne Klicks und unter dem Schalter, dem Cookie-Hinweis und der Frage der Seite.
- Leise und sparsam: höchstens 90 Teilchen am Rechner, 40 am Handy (Seite ≤ 700 px); fester Zufall, dieselbe Seite sieht immer gleich aus; `requestAnimationFrame` mit höchstens 30 Bildern
  pro Sekunde; Ruhe im verdeckten Tab; sanftes Ein- und Ausblenden; fängt keinen Klick und kein Scrollen (`pointer-events: none`, `aria-hidden="true"`).
- Schalter „Bewegung“ (echter Knopf mit `aria-pressed`, Tastatur, sichtbarer Fokus, mindestens 44 px) unten links; die Wahl steht nur nach einem Klick im Web-Speicher
  (`es.jahreszeit` = `an` | `aus`), ohne Speicher gilt sie bis zum Neuladen. Bei `prefers-reduced-motion: reduce` und „Daten sparen“ bleibt es still, bis der Besucher es einschaltet;
  die gemerkte Wahl des Besuchers geht immer vor. Die Datenschutzerklärung der Webseite nennt den Web-Speicher.
- Klassen: `jz-ebene` (die feste Ebene; `jz-an` = sichtbar), `jz-leinwand`, `jz-schalter`, `jz-zustand`; Attribut `data-jz` an der Ebene (die Jahreszeit); am `:root` das Merkmal `--jz-geladen`.
- Variablen zum Abstimmen (am besten auf `:root`; hell und dunkel über `data-theme="dark"`, helle Teilchen bekommen auf hellem Grund eine feine Kontur): `--jz-ebene` (z-index, 40),
  `--jz-deckkraft`, `--jz-dichte` (0 bis 2), `--jz-tempo` (0,2 bis 3), `--jz-ein`, `--jz-schnee-hoehe` (8vh, am Handy 4vh, `0px` = kein liegender Schnee), `--jz-schnee-deckkraft` (höchstens 0,5; der Streifen läuft nach oben weich aus, damit Inhalt darunter lesbar bleibt), `--jz-schnee`, `--jz-schnee-schatten`, Farben `--jz-fruehling-1`, `--jz-fruehling-2`, `--jz-fruehling-3`,
  `--jz-sommer-1`, `--jz-sommer-2`, `--jz-herbst-1`, `--jz-herbst-2`, `--jz-herbst-3`, `--jz-winter-1`, Konturen `--jz-fruehling-rand`, `--jz-sommer-rand`, `--jz-herbst-rand`,
  `--jz-winter-rand`, Schalter `--jz-schalter-links`, `--jz-schalter-unten`, `--jz-schalter-ebene`, `--jz-schalter-grund`, `--jz-schalter-text`, `--jz-schalter-linie`. Nur intern (nicht abstimmen): `--jz-hang`, `--jz-hang-filter`, `--jz-f1`, `--jz-f2`, `--jz-f3`, `--jz-rand`, `--jz-rand-breite`.

### Tests
`tests/jahreszeiten.test.php` (+ `tests/jahreszeiten-lauf.mjs`, Datumsregel mit allen Grenztagen und Schaltjahr), Browser: `ci/browser-jahreszeiten.js` (vier Jahreszeiten, weniger Bewegung, Schalter,
Abschalter, hell/dunkel, Takt, Obergrenzen, verdeckter Tab, kein Netzwerk, kein Cookie; mit `ES_JZ_FOTOS` auch Fotos).

---

## [3.82.0] — 2026-12-01

Zwei neue, kleine Skripte für Webseiten (nicht für Landingpages): eine Frage an Besucher und „Wo steigen Besucher aus“. Beide sind **Vorgabe AUS** — ohne die
Einbindungszeile ändert sich nichts; bestehende Seiten und Landingpages bauen Byte für Byte wie mit 3.81.0. `statistik.js`, `shared.js` und `base.css` sind unverändert.

### Added — Eine Frage an Besucher (`frage.js`, `frage.css`)
- Einbau: `<script src="frage.js" data-quelle="web:beispiel.at" defer></script>` vor `</body>`. Das Skript holt die eine aktive Frage der Webseite beim Panel
  (`GET panel.ssi.at/lp/frage`, zwei bis drei Antworten) und zeigt sie als kleine Karte unten rechts, am Handy als flaches Band am unteren Rand.
- Dezent: frühestens nach 12 Sekunden oder 40 % Rollweg, nie solange ein Formularfeld den Fokus hat, nie im versteckten Tab, nie über einem offenen Hinweis der
  Seite (`data-nicht-bei="<Selektor>"`, z. B. Cookie-Hinweis). Kein Fenster, das die Seite sperrt: benannter Bereich (`role="region"`), echte Knöpfe (mindestens 44 px),
  kein Fokusraub, Schließen per Kreuz oder Escape, Folgesatz mit `aria-live`, ohne Bewegung bei „weniger Bewegung“.
- Nach dem Klick: der Satz und der Knopf, die im Panel zu dieser Antwort stehen. Das Ziel ist nur ein Anker (`#kalender`) oder ein Pfad der eigenen Webseite
  (`/gutschein.html`); alles andere bekommt keinen Link. Texte werden nie als HTML gesetzt.
- Nach Antwort oder Schließen kommt dieselbe Frage nicht wieder (Web-Speicher: `frage-<Nummer>` = 1, sonst nichts). Kein Cookie, keine Kennung.
  Gezählt wird beim Panel nur „gezeigt“, „zu“ und die Nummer der Antwort (`POST /lp/frage/antwort` als Formularfelder).
- Abschalter: Do Not Track, Global Privacy Control, `data-frage="aus"` am `<body>`; nur auf der Domain selbst (oder `www.`), nie in Vorschau oder Kopie.
- `frage.css` wird von `frage.js` selbst geladen (liegt daneben). Klassen `bf`, `bf-frage`, `bf-knoepfe`, `bf-knopf`, `bf-folge`, `bf-satz`, `bf-weiter`, `bf-zu`,
  am `<html>` `bf-offen`. Farben der Marke über `--bf-grund`, `--bf-text`, `--bf-linie`, `--bf-knopf`, `--bf-knopf-text`, `--bf-radius`.

### Added — Wo steigen Besucher aus (`abschnitte.js`)
- Einbau: `<script src="abschnitte.js" data-quelle="web:beispiel.at" defer></script>`. Merkt sich je Seitenaufruf, welche Abschnitte (`<section>`, nicht ineinander,
  dazu Kopf und Fuß der Seite; höchstens 16) in der Mitte des Fensters waren und welcher der letzte war, und meldet das beim ersten Verlassen einmal
  (`POST /lp/abschnitte` als Formularfelder, jedes höchstens 400 Zeichen). Name = `id`, sonst erste Überschrift, sonst `abschnitt-<Platz>`.
- Ohne Cookie, ohne Web-Speicher, ohne Mausspur, ohne Aufzeichnung. Abschalter wie beim Besucherzähler (`data-statistik="aus"`).

### Tests
- `tests/frage.test.php` mit `tests/frage-lauf.mjs` (Attrappe der Seite in Node), `ci/browser-frage.js` (Chromium: Lage, Fokus, Tastatur, Meldungen, Fotos auf Wunsch).

---

## [3.81.0] — 2026-11-27

Start und Ende des eigenen Videos (Kopfbereich mit `video_datei`, Baustein `video` mit `anbieter: datei`). Der neue Startzustand gilt für **jede** Seite mit
eigenem Video, sobald sie mit diesem Stand gebaut wird; alles andere ist **Vorgabe AUS**. YouTube-Videos und Seiten ohne eigenes Video bauen Byte für Byte wie mit 3.80.0.

### Changed — Startzustand jedes eigenen Videos
- Neue Klasse `lp-video-play`: Im Rahmen steht ein `<button>` mit ihr (im HTML `hidden`, `aria-label` „Video abspielen: <Titel>“). `lp.js` zeigt ihn und nimmt bis zum Start die
  Bedienleiste des Browsers weg — vorher lag sie grau unter dem Startbild und wirkte wie „lädt noch“. Der Knopf füllt den Rahmen (jede Stelle des Bilds
  startet), sein Zeichen ist ein großer Kreis in der Markenfarbe mit hellem Ring; mit der Tastatur erreichbar, Fokusring am Rahmen und am Kreis.
  Beim Abspielen kommt die Bedienleiste zurück. Ohne JavaScript bleibt alles wie bisher: Bedienleiste von Anfang an, kein Knopf (`controls` steht weiter im HTML).
- Das Startbild ist, solange der Knopf zu sehen ist, per CSS ganz leicht weich (`blur(0.125rem)`): Ein Gesicht bleibt klar erkennbar. Eigens
  weichgezeichnete Bilddateien sind damit unnötig.

### Changed — Endzustand („Knopf nach dem Video“, seit 3.75.0)
- Nach dem Ende steht wieder das Startbild, genauso leicht weich wie am Anfang (vorher: das letzte Bild, stark verschwommen und abgedunkelt). Die
  Überlagerung legt nur noch einen leichten Schleier darüber; „Nochmal ansehen“ hat einen eigenen hellen Grund und bleibt so auf jedem Bild lesbar.

### Added — Kopfbereich (`hero`)
- Feld `video_ende_eigen` (Knopf `{text, ziel}`, nur mit `video_ende_knopf: true`): eigener Text und eigenes Ziel für den Knopf nach dem Video. Es gelten
  die Regeln jedes Knopfs — Text höchstens 40 Zeichen, Ziel eine Sprungmarke der Seite oder https auf `link_hosts`. Ohne das Feld wie bisher Text und Ziel
  des Knopfs im Kopfbereich.

### Added — Video (`video`)
- Feld `ende_knopf` (Knopf `{text, ziel}`, nur bei `anbieter: datei`): derselbe Endzustand wie im Kopfbereich (`lp-video-ende` mit
  `lp-video-ende-knopf` und `lp-video-nochmal`, jetzt auch Klassen dieses Bausteins). Ohne das Feld bleibt das Video nach dem Ende stehen wie bisher.

### Tests
- `tests/videostart.test.php` (VS01–VS08), `ci/browser.js`: Start (Knopf, keine Bedienleiste, leicht weich, Tastatur), Ende im Kopfbereich und im Abschnitt.
  Musterbuch: neue Seite `video--breit--datei-ende`; `hero--bild-rechts--video-ende` zeigt den eigenen Knopf.

## [3.80.0] — 2026-11-27

Vier Dinge für Vortragsseiten, alle **Vorgabe AUS**: Eine Seite ohne die neuen Felder wird gebaut wie mit 3.79.0 (einzige Abweichung: eine Leerzeile im Kopfbereich). Abnahme (Fable): tel:-Link nur nach der Regel des Prüfers (5–20 Ziffern), „+43 (0) …“ wählt ohne die (0), E-Mail ohne „%“, Countdown zählt auf den frühesten Termin, Bewertung nur mit echtem Text.

### Added — Kopfbereich (`hero`)
- Feld `countdown` (ja/nein): Unter dem Text steht `p.lp-countdown` mit dem Beginn des nächsten Termins (`span.lp-countdown-datum`, je Termin des ersten
  Bausteins `termin` ein `<time>`; ohne JavaScript ist der erste zu lesen) und einer Uhr (`span.lp-countdown-uhr`), die `lp.js` mit je einem Kästchen
  (`span.lp-countdown-teil`, Ziffern in `span.lp-countdown-zahl`) für Tage, Stunden, Minuten und Sekunden füllt. Die Uhr trägt `aria-hidden` — vorgelesen wird das
  Datum, nie das Zählen (kein `aria-live`, kein `role="timer"`). Bei „weniger Bewegung“ ohne Sekunden, Takt 30 s. Ist ein Termin vorbei, rückt der nächste nach;
  ohne offenen Termin verschwindet die Zeile. Das Datum kommt aus dem Baustein `termin` — es gibt keine zweite Stelle, an der es stehen könnte.
- Felder `bewertung_text` (Zeile, höchstens 80) und `bewertung_ziel` (https auf `link_hosts`, braucht den Text): `p.lp-bewertung` unter dem Knopf, ein Stern als
  Schmuck (`aria-hidden`), mit Ziel ein Link (`rel="noopener"`), ohne Ziel reiner Text.

### Added — Anmeldung (`anmeldung`)
- Feld `mitlaufknopf` (Zeile, höchstens 40): `a.lp-mitlaufknopf` am Ende des Abschnitts, im HTML `hidden`. `lp.js` zeigt ihn am unteren Rand (Handy: über die
  Breite, über der Gestenleiste; ab 48 rem unten rechts) nur, solange der Kopfbereich aus dem Bild ist und der Abschnitt Anmeldung noch darunter liegt. Ohne
  JavaScript oder ohne `IntersectionObserver` gibt es ihn nicht. Klick zählt in der Statistik als `anmelden`. Im Druck entfällt er (wie die Uhr).

### Added — neuer Baustein Kontakt (`kontakt`, Variante `standard`)
- Überschrift, optional Kennzeichnung (`p.lp-kontakt-kennzeichnung`) und Text (`div.lp-kontakt-text`), darunter `ul.lp-kontakt-wege` mit je einem
  `li.lp-kontakt-weg` für Telefon (`tel:`, nur Ziffern und führendes +) und E-Mail (`mailto:`). Ein Link entsteht nur aus dem, was nach Nummer bzw. Adresse
  aussieht; alles andere bleibt maskierter Text. Ohne Telefon und ohne E-Mail wird der Abschnitt nicht gebaut. Höchstens einmal je Seite.
  Neue Klassen: `lp-kontakt`, `lp-kontakt--standard`, `lp-kontakt-kennzeichnung`, `lp-kontakt-text`, `lp-kontakt-wege`, `lp-kontakt-weg`.

### Neue Klassen und Prüfer
- Kopfbereich: `lp-countdown`, `lp-countdown-datum`, `lp-countdown-uhr`, `lp-countdown-teil`, `lp-countdown-zahl`, `lp-bewertung`. Anmeldung: `lp-mitlaufknopf`.
- Der Prüfer lässt `tel:`-Links zu, wenn sie nur aus einer Nummer bestehen (`tel:+431234…`, 5 bis 20 Ziffern); jede andere Adresse mit Schema bleibt gesperrt.

### Feldmarkierung
- Mit `--felder` tragen `bewertung_text`, `mitlaufknopf` und Kennzeichnung, Text, Telefon und E-Mail des Kontakts `data-lp-feld` (Bearbeiten im Bild).

### Tests
- `tests/mitlauf.test.php` neu (MK01–MK07); Musterseiten `hero--schlicht--countdown` und `kontakt--standard`.

---

## [3.79.0] — 2026-11-26

Dankesätze für Listen mit „Anmeldung ohne Bestätigungsmail“ (Single-Opt-In; Martin, 26.11.2026: Die Seite verlangte nach der Anmeldung eine Bestätigung, die nie kam).
Es gibt jetzt drei Wege, jeder mit dem richtigen Satz: mit Bestätigungsmail (der bisherige Dank), ohne Bestätigung mit anschließender E-Mail (z. B. der Zoom-Mail) und
ohne Bestätigung und ohne E-Mail. **Vorgabe AUS für bestehende Seiten:** Eine Seite aus einer älteren Marke und jede Liste mit Bestätigungsmail zeigen weiter den
bisherigen Dank; eine neu gebaute Seite zeigt die neuen Sätze nur, wenn das Panel `?anmeldung=ok&grund=sofortmail` oder `&grund=sofort` zurückschickt. Der Grund hängt
allein an den Einstellungen von Liste und Seite, nie an der Person (eine bekannte oder abgemeldete Adresse sieht dasselbe), und wird bei jeder Anmeldung neu gelesen —
wer die Mail nach dem Bau ein- oder ausschaltet, braucht keinen Neubau.

### Added — Anmeldung (`anmeldung`)
- Zwei neue Absätze neben `p.lp-anmeldung-danke`: `p.lp-anmeldung-sofortmail` („Danke! Du bist angemeldet. Eine E-Mail mit den Details ist unterwegs.“) und
  `p.lp-anmeldung-sofort` („Danke! Du bist angemeldet.“; bei Anrede Sie „Danke! Sie sind angemeldet. …“). Beide ohne Satz über die Person (kein „früher abgemeldet“,
  kein „schon angemeldet“). Neue Klassen `lp-anmeldung-sofort` und `lp-anmeldung-sofortmail`; sie teilen sich alle Regeln mit dem Dank (gleiche Optik, Haken, Lesbarkeit).
- Neue Felder `danke_sofortmail` und `danke_sofort` (Zeile, höchstens 200 Zeichen, Vorgabe je Anrede) ersetzen den jeweiligen Satz.
- `lp.js`: bei `?anmeldung=ok&grund=sofortmail` wird `.lp-anmeldung-sofortmail`, bei `&grund=sofort` `.lp-anmeldung-sofort` statt `.lp-anmeldung-danke` gezeigt und
  fokussiert. Jeder andere Wert (auch Großschrift oder „constructor“), `fehler`/`voll`/`bereits` mit einem Grund und eine Seite ohne den passenden Absatz bleiben unverändert.
- Vorlage `zoom-vortrag`: `danke_sofortmail` = „Danke! Du bist angemeldet. Die Zugangsdaten bekommst du rechtzeitig per E-Mail.“

### Tests
- `tests/sofort.test.php` neu (SO01–SO08); Browsertest „Anmeldung ohne Bestätigungsmail“ in `ci/browser.js` (neunzehn Rückmeldungsfälle, Optik und Wortlaut beider Sätze, 320 px, ohne JavaScript).

---

## [3.78.0] — 2026-11-25

Newsletter-Baustein für eigenständige Websites (Bahn NL, Zweig `newsletter/feld`; Martins Auftrag vom 25.11.2026: ein Newsletter-Feld für survivaltraining.at,
dunkel-retreat.at und gastauferden.at, verknüpft mit dem Newsletter-Versand des Panels). **Vorgabe unverändert:** Ohne die neuen Schlüssel baut der Baustein
wie in 3.77.0 (Sie, Stil der Vorlage mit `base.css`, `newsletter.css`).

### Added — `modules/newsletter.js`, Schlüssel in `SITE_CONFIG.newsletter`
- `pages/_newsletter.html`: Anleitung „NEUE SEITE ANBINDEN“ in drei Schritten (Liste im Panel mit Gruppe, Absender und allen Herkünften inkl. eigener Sprach-Domain; `SITE_CONFIG.newsletter` samt Positivliste/CSP; Datenschutz und Probe-Anmeldung) — Bahn NE, 26.11.2026.
- `anrede: "du"` — Titel, Einleitung, Dank-/Fehlermeldung, Feldfehler und der feste Zusatzsatz in Du-Form („Falls du schon angemeldet warst, bekommst du keine neue E-Mail.“).
- `sprache: "en"` — alle Texte englisch, auch der feste Zusatzsatz. Die Bestätigungsmail des Panels bleibt deutsch; eine englische Seite bekommt im Panel eine eigene Liste, die auf die englische Seite zurückleitet.
- `stil: "eigen"` — für Seiten ohne `base.css`: der Baustein lädt `newsletter-eigen.css` (Stempel `?v=` der Skript-Adresse wird übernommen) und setzt nur Klassen `newsletter-…` (`newsletter-innen`, `-kopf`, `-tag`, `-ueberschrift`, `-einleitung`, `-zeile`, `-feld`, `-haken`, `-fehlertext`, `-hp`, `-knopf`), damit weder `base.css` noch das Stylesheet der Seite hineinredet.
- `fuss` — Selektor des Fußes, vor den der Abschnitt gesetzt wird (Vorgabe `#site-footer, .site-footer`).

### Changed — `modules/newsletter.js`, Rückleitung des Panels (`?anmeldung=ok|fehler`)
- Die Meldung bekommt den Fokus mit `preventScroll`; ins Bild geholt wird der ganze Abschnitt (`scrollIntoView({ behavior: 'instant' })`, sofort statt sanft), so dass Überschrift und Meldung stehen und ein `scroll-margin-top` der Seite den festen Kopf berücksichtigt.
  Vorher sprang der Fokus die Meldung an die Oberkante, die Überschrift verschwand hinter einem festen Kopf.
- Das erste Fehlerfeld nach leerem Absenden bekommt den Fokus ebenfalls ohne eigenen Sprung und rückt mit `scrollIntoView({ block: 'center' })` in die Bildmitte: `focus()` allein scrollt nicht,
  wenn das Feld schon halb im Bild steht, und es blieb unter einem festen Kopf (WCAG 2.2, 2.4.11 Fokus nicht verdeckt).

### Added — `modules/newsletter-eigen.css` (neu)
- Gestaltet nur über Tokens der Seite: `--nl-grund`, `-karte`, `-text`, `-text-leise`, `-linie`, `-feld`, `-feld-text`, `-feld-rand`, `-akzent`, `-akzent-text`, `-fokus`, `-tag`, `-fehler`, `-erfolg`, `-schrift-titel`, `-titel-gewicht`, `-radius`, `-radius-feld`, `-rand`, `-breite`. Ohne Tokens gelten die Systemfarben des Browsers (hell wie dunkel), keine festen Farbwerte im Modul.
- Knöpfe und Felder mindestens 44 px hoch, sichtbarer Fokusring, Fehler mit Text (nicht nur Farbe), kein waagerechtes Scrollen bei 390 px.

### Tests
- `tests/newsletter.test.php`: 127 Prüfungen (neu: Du- und englische Fassung, Stil „eigen“ mit Klassenliste und Stylesheet-Stempel, Dokumentation der Schlüssel `stil`, `anrede`, `fuss`, `sprache`).
- `ci/browser-newsletter.js` mit der Fixture `tests/fixtures/newsletter-seite-eigen.html/.css` (Seite ohne `base.css`, eigener Fuß `.fuss`): Du und Englisch, hell/dunkel, 1280 und 390 px, Kontrast mindestens 4,5 : 1, Fokusring, Kurzsumme des Einwilligungstexts, genau ein POST, keine fremde Anfrage. Gegenproben (Suffix, Doku, Fuß, Knopf-Klasse, Fokusring, Fehlerrand, Fehlertext) alle BESTANDEN.

## [3.77.0] — 2026-11-25

Drei Knöpfe oben, zweite Fassung nach Alberts Zahlen (95 % Handy, 89 % unter 30 s, 83 % scrollen höchstens ein Viertel) und Martins Entscheidungen vom
25.11.2026 (kein Meta-Pixel, kein Cookie-Banner; Hinweis statt Pflicht-Häkchen bei Single-Opt-In). **Vorgabe AUS:** Ohne die neuen Felder baut jede Seite
wie 3.76.0 — bis auf das leere versteckte Feld `fbclid` in jedem Formular.

### Changed — Kopfbereich (`hero`, Feld `schnellwahl`)
- Knopf 1 „Jetzt zum nächsten Live-Zoom anmelden“ → Anker der Anmeldung (ersetzt den Knopf des Kopfbereichs).
- Knopf 2 „Echte Erfolgsberichte ansehen“: neues Feld `bericht_ziel` (url: https auf `link_hosts`, im selben Fenster, kein `target`), dazu
  `bericht_kampagnen` (Liste {kampagne, ziel}, höchstens 20, nur mit `bericht_ziel`). Die Zuordnung steht als `data-lp-ziele` am Knopf; `lp.js` nimmt bei
  passender `utm_campaign` (klein geschrieben) deren Adresse, nur https. Ohne `bericht_ziel` wie 3.76.0: Sprung zu Erfahrungen, sonst Video.
- Knopf 3 „Zoom-Aufzeichnung sofort ansehen“: neue Felder `aufzeichnung_kennung` (YouTube, 11 Zeichen) und `aufzeichnung_bild` (nur zusammen). Unter dem
  Text steht `div.lp-aufzeichnung` mit dem Zwei-Klick-Video (`Kontext::videoStart`: lokales Startbild, Hinweis, youtube-nocookie erst nach dem Tipp) und
  einem zweiten Anmeldeknopf (ohne `data-lp-knopf`).
- **Removed:** Knopf B „Zoom ohne E-Mail“ samt Abruf von `/lp/zoom` und den Klassen `lp-schnellwahl-zoom`, `lp-schnellwahl-wartet`.
- Statistik: `data-lp-knopf` ist jetzt anmelden|bericht|aufzeichnung (Art `klick`, einmal je Knopf und Seitenaufruf).
- Neue Klassen: `lp-aufzeichnung`, `lp-aufzeichnung-titel`. Ab 40 rem bleibt der Stapel so breit wie der längste Knopf; am Handy volle Breite.
- `Schema`: `an_braucht` gilt jetzt auch für Felder, die kein ja/nein sind (steht das Feld, müssen die genannten auch stehen).

### Added — Anmeldung (`anmeldung`)
- `einwilligung_hinweis: true` (seit 3.77.0): statt des Pflicht-Häkchens `p.lp-einwilligung-hinweis` mit `Profil::hinweisText()` (je Anrede) und Link zur
  Datenschutzerklärung; das Formular schickt `einwilligung=hinweis` und als `einwilligung_kurz` die Kurzsumme dieses Satzes. Das Newsletter-Häkchen bleibt
  freiwillig; Honigtopf und alle Felder bleiben. Das Panel nimmt `hinweis` nur bei Listen mit Single-Opt-In an.
- Verstecktes Feld `fbclid` (leer im HTML); `lp.js` trägt die Klick-Kennung einer Meta-Anzeige aus der Adresse ein (nur `[A-Za-z0-9_-]`, höchstens 500).
  Neue Klasse `lp-einwilligung-hinweis`.

### Tests
- `tests/schnellwahl.test.php` neu (SW01–SW10); Browsertest „Drei Knöpfe oben“ in `ci/browser.js` (auch 390×600 ohne Scrollen, Kampagne, Zwei-Klick).

## [3.76.0] — 2026-11-25

Drei Knöpfe oben im Kopfbereich (Wunsch für eine Kunden-Landingpage, Martin, 25.11.2026: „ohne Tracking“). Am Handy sofort beim Öffnen sichtbar, untereinander,
gut antippbar. **Vorgabe AUS:** Ohne das neue Feld baut jede Seite Byte für Byte wie bisher (Musterbuch unverändert, Test `bestand`); nur das neue
Musterbuch-Beispiel `hero--schlicht--schnellwahl` kommt dazu. Gezählt wird nur mit der vorhandenen cookiefreien Statistik — kein Tag Manager, kein Pixel.

### Added — Feld `schnellwahl` im Kopfbereich
- `schnellwahl: true` (ja/nein, Standard aus) stellt unter die Überschrift ein `nav.lp-schnellwahl` mit bis zu drei Knöpfen; jeder erscheint nur, wenn sein
  Ziel auf der Seite ist, ohne Ziel gibt es keinen leeren Stapel:
  - **A** „Für den nächsten Zoom-Vortrag anmelden“ → Anker der Anmeldung (ersetzt den Knopf des Kopfbereichs; der Sprung setzt wie bisher den Cursor ins erste Feld).
  - **B** „Jetzt ohne E-Mail beim Zoom-Vortrag dabei sein“ (nur mit Online-Termin und Anmeldung): ein verborgener Platz ohne Link. `lp.js` zeigt bis 15 Minuten vor
    Beginn des nächsten Termins „Nächster Vortrag: … — der Link erscheint hier 15 Minuten vorher.“ und fragt im Fenster das Panel
    (Formularziel …/lp/anmelden → …/lp/zoom?liste=…, ohne Cookies). Nur eine https-Antwort `{offen: true, link}` wird zum Knopf; sonst neuer Versuch nach
    einer Minute. Nach dem Ende kommt der nächste Termin an die Reihe; ohne Termin oder ohne JavaScript bleibt B verborgen. Der Link steht nie im HTML.
  - **C** „Echten Erfolgsbericht ansehen (ohne E-Mail)“ → Baustein Erfahrungen, sonst Video (dessen Anker, sonst seine Überschrift).
- Statistik: Jeder Knopf trägt `data-lp-knopf` (anmelden|zoom|bericht); ein Klick sendet einmal je Knopf und Seitenaufruf die Art `klick` mit `knopf`
  (Vertrag v2, Feld `knopf` nur bei dieser Art). Das Panel braucht dafür die Art `klick` und den Endpunkt `/lp/zoom`.
- Barrierefrei: echte Links, Mindesthöhe 2,75 rem (44 px), lange Texte brechen um, der Wartetext von B ist `aria-live`.
- Neue Klassen: `lp-schnellwahl` (der Stapel), `lp-schnellwahl-knopf` (jeder Knopf), `lp-schnellwahl-zoom` (Platz von B), `lp-schnellwahl-wartet` (Wartetext von B).
- `Kontext` kennt alle Bausteine des Bauplans (`hat()`, `sprungziel()`); `Bauer` reicht sie durch. Katalog: Kopfbereich geändert 3.76.0.

### Tests
- `tests/schnellwahl.test.php` (SW01–SW08), Browsertest „Drei Knöpfe oben“ in `ci/browser.js` (Uhr vor, im und nach dem Fenster, Zoom-Attrappe, Klick-Meldung).

## [3.75.0] — 2026-11-23

Knopf nach dem Video (Martin, 23.11.2026: „Bitte optional einstellbar machen, dass nach dem Video der Button erscheint, also das Bild verschwommen ist und
ein Button kommt: ‚Jetzt anmelden‘, damit der User eine Art Call-to-Action-Effekt hat, auf den er direkt draufklicken kann, nachdem er das Video gesehen
hat.“). **Vorgabe AUS:** Ohne das neue Feld baut jede Seite Byte für Byte wie bisher (Musterbuch unverändert, Test `bestand`); nur das neue Musterbuch-Beispiel
`hero--bild-rechts--video-ende` kommt dazu. Nur das **eigene** Video meldet sein Ende sauber (`ended`); beim YouTube-Video (zwei Klicks, iframe von
youtube-nocookie) gäbe es das nur über die IFrame-API des Anbieters — die lädt Skripte von Google und bleibt deshalb draußen.

### Added — Feld `video_ende_knopf` im Kopfbereich (bild-rechts mit `video_datei`)
- `video_ende_knopf: true` (ja/nein, Standard aus): Nach dem Ende des Videos steht das letzte Bild verschwommen und abgedunkelt, darüber der **Knopf des
  Kopfbereichs** (derselbe Text, dasselbe Ziel — der Kunde ändert ihn an einer Stelle) und klein „Nochmal ansehen“.
- Der Klick auf den Knopf springt zum Anmeldeformular und setzt den Cursor ins erste Feld (der vorhandene Handler „Sprung zum Formular“ erledigt das).
- Barrierefrei: Knopf und „Nochmal ansehen“ sind echte, fokussierbare Bedienelemente mit sichtbarem Fokus. Hatte die Tastatur den Fokus im Video, geht er auf den
  Knopf. Solange die Überlagerung steht, ist das Video gesperrt (`inert`). Im Vollbild geht es zuerst zurück ins Fenster. Bei „weniger Bewegung“ gibt es keinen Übergang.
- Ohne JavaScript bleibt die Überlagerung verborgen (`hidden`): Das Video bleibt, wie es war. Nichts startet von selbst; „Nochmal ansehen“ spielt nur auf Klick.
- Neue Klassen: `lp-video-ende` (Überlagerung; steht sie nicht mehr auf `hidden`, verwischt `:has()` das Video — JS setzt keine Klasse), `lp-video-ende-knopf` (der
  große Knopf), `lp-video-nochmal` („Nochmal ansehen“). Das Datenattribut `data-lp-videoende` am Rahmen schaltet das Verhalten in `lp.js` ein.

### Changed — Schema-Regel `an_braucht`
- Neue Feldregel `an_braucht: [feld, …]` im Katalog: Ein Schalter mit `true` braucht die genannten Felder (hier `video_datei` und `knopf`), sonst sperrend mit
  Kundentext; `false` ist immer gültig (das Panel darf es nach einem Wechsel der Darstellung schreiben). Die Feldtabelle in `lp/SKILL.md` nennt die Regel.
- `Kontext::videoDatei` bekommt als vierten Parameter den Knopf (`null` = wie bisher). Katalog: Kopfbereich geändert 3.75.0.

### Tests
- `tests/videoende.test.php` (VE01–VE08), Browsertest „Knopf nach dem Video“ in `ci/browser.js`; `herovideodatei.test.php` VD01 erwartet `geaendert` 3.75.0, VD10 erlaubt
  in `lp.js` genau ein `.play(` — im Klick auf „Nochmal ansehen“ (vorher keines).

---

## [3.74.0] — 2026-11-22

Feld-Markierung für „Direkt im Bild bearbeiten“ (Auftrag der Panel-Instanz, Martin: „Ja, sauber umbauen“): Das Panel fand Texte im Bild bisher
nur über ihren Wortlaut — zwei Knöpfe mit gleichem Text („Schütze Deine Lieblinge — jetzt anmelden“ oben und im Formular) ließen sich nicht
auseinanderhalten. **Im Bau mit `--felder` trägt jedes Textstück aus einem Feld des Bauplans seinen Pfad.** Ohne `--felder` baut jede Seite
Byte für Byte wie bisher (Musterbuch unverändert); ausgeliefert wird immer ohne.

### Added — Schalter `--felder` für `lp/bauen.php` und `lp/pruefen.php`
- Attribut `data-lp-feld="bausteine.<Stelle>.<pfad>"` an jedem Element, dessen Text aus genau einem Feld kommt: Dachzeile, Titel, Absätze
  (jeder Absatz eines Textes trägt denselben Pfad), Knöpfe (`knopf.text` am Link, `knopf_text` am Formular-Knopf), Ort, Text ohne Termin,
  Dank nach dem Absenden, Frage über dem freien Textfeld (nur mit eigenem Wert), Punktelisten je Eintrag (`punkte.2`), Fragen und Antworten,
  Personen, Schritte, Zeiten, Angebote, Paare, Zahlen. Nichts aus `meta` und nichts aus dem Profil.
- Die Markierung ist nur ein Wegweiser: Wer schreiben darf und welcher Pfad gilt, entscheidet allein das Panel.
- `pruefen.php --felder` vergleicht mit dem markierten Bau; ohne `--felder` sperrt die Prüfung einen markierten Ordner („nicht auf dem Stand
  ihres Bauplans“) — ein markierter Bau geht so nie versehentlich hinaus.
- `Kontext::feld()`, `Text::absaetze(..., feld:)`, `Bauer::bauen(..., felder:)`, `Pruefer::pruefen(..., felder:)`, `Cli::schalter()`.
- Test `feldmarkierung` (FM01–FM05).

---

## [3.73.0] — 2026-11-22

Meta-Pixel mit Einwilligung (Auftrag der Panel-Instanz, von Martin entschieden): **eine Landingpage kann das Meta-Pixel nutzen — geladen wird es
erst, wenn der Besucher im Banner zustimmt.** Seiten ohne Pixel-ID bauen Byte für Byte wie bisher (bis auf `es/lp.css` und `es/lp.js`, die wachsen);
ohne Zustimmung geht weiter keine Anfrage an einen fremden Server.

### Changed — eigene Videodatei bis 200 MB (vorher 40 MB)
- `Videodatei::MAX_BYTES` = 200 MiB. Das Panel rechnet eigene Videos bis 10 Minuten in 720p mit etwa 1,8 Mbit/s um (145–175 MB); auf 40 MB
  gedrückt wären es rund 0,5 Mbit/s — für Vorträge zu unscharf. Den Start verzögert die Größe nicht (`preload="none"`, faststart).

### Added — Seitenfeld `meta.meta_pixel_id` (Kennung, nur Ziffern, 10–20 Stellen)
- Setzt der Betreiber (das Panel), nie der Kunde. Eine andere Form (Buchstaben, zu kurz, zu lang, Zahl statt Text) ist ein sperrender Befund.
- Mit ID steht auf jeder Seite (auch Impressum und Datenschutz) gleich nach dem Sprunglink ein Banner `lp-banner` („Cookies für Anzeigen“, Region mit
  Namen), unten über der Seite: Text, Link auf die Datenschutzerklärung und die Knöpfe „Zustimmen“ und „Ablehnen“ — gleiche Klasse, gleiche Größe,
  nichts vorausgewählt. In der Fußzeile steht der Knopf „Cookie-Einstellungen“ (`lp-fuss-banner`, `aria-controls`, `aria-expanded`), der das Banner
  wieder öffnet (Widerruf). Beide sind ohne JavaScript versteckt — dann lädt ohnehin nichts.
- `lp.js`: Ohne gespeicherte Wahl öffnet sich das Banner, ohne den Fokus an sich zu ziehen (Tastatur: zweiter Halt nach dem Sprunglink); solange es
  offen ist, hält `scroll-padding` den Fokus darüber. Erst „Zustimmen“ lädt `https://connect.facebook.net/en_US/fbevents.js` (init, PageView;
  auf der Rückkehrseite einer Anmeldung `?anmeldung=ok` zusätzlich Lead). „Ablehnen“ nach einer Zustimmung entzieht sie (`consent revoke`) und
  löscht `_fbp`/`_fbc`. Die Wahl liegt erst nach einem Klick im Web-Speicher (`lp-meta-pixel-<ID>`), jeder Zugriff in try — ohne Speicher gilt
  sie nur bis zum Verlassen der Seite. Die anonyme Statistik (3.56.0) bleibt unverändert ohne Web-Speicher.
- Profil: optionaler Text `einwilligung_pixel` (20–600 Zeichen); ohne ihn ein fester Text in der Anrede des Profils, der Meta Platforms Ireland,
  Zweck, Cookies, Übermittlung (auch in die USA) und den Widerruf nennt (`Profil::PIXEL_STANDARD`, `Profil::pixelText()`).
- Prüfung (`lp/pruefen.php`): Seite mit Pixel-ID, deren Datenschutzerklärung weder „Meta-Pixel“ / „Meta Pixel“ noch „Facebook-Pixel“ / „Facebook Pixel“ noch „Meta Platforms“
  nennt → sperrender Befund an `profil.rechtliches.datenschutz` („Meta“ oder „Facebook“ allein, etwa „Folge uns auf Meta“, genügt nicht).
- Neue Klassen: `lp-banner`, `lp-banner-innen`, `lp-banner-titel`, `lp-banner-text`, `lp-banner-knoepfe`, `lp-banner-knopf`, `lp-fuss-banner`.
  Im Druck entfallen Banner und Knopf.

### Changed
- Testprofile (hell und dunkel): die Datenschutzerklärung hat einen Absatz „Messung von Anzeigen“ (Meta-Pixel) — das ändert `datenschutz.html` jeder
  Musterbuch-Seite. Musterbuch: `anmeldung--karte--pixel`. Prüfliste: Punkt Datenschutz nennt das Pixel.

### Tests
- `tests/pixel.test.php` (PX01–PX07): Katalog, ohne Pixel keine Spur, Banner und Widerruf auf allen drei Seiten (du/Sie), Text aus dem Profil
  (maskiert, Länge), falsche IDs, Prüfer mit und ohne Satz zu Meta, Checkliste ohne Mangel. `ci/browser.js` Meta-Pixel: ohne Zustimmung, nach
  „Ablehnen“ (auch nach dem Neuladen), ohne Web-Speicher, ohne JavaScript und ohne ID keine Anfrage; nach „Zustimmen“ nur `connect.facebook.net`
  mit PageView, nach der Anmeldung mit Lead; Widerruf über die Fußzeile mit Fokus zurück; 1440 und 390 px.

---

## [3.72.0] — 2026-11-22

Erweiterung des Landingpage-Baukastens für Vortrags- und Beratungsseiten (Auftrag der Panel-Instanz, von Martin entschieden): **ein neuer Baustein
„Hinweis-Kasten“, ein freiwilliges freies Feld im Formular, Mail-Links in „Was danach passiert“ und längere Grenzen**. Bestehende Seiten bauen
gleich (nur `es/lp.css` wächst); Double-Opt-In, Bestätigung und Einwilligung sind unverändert.

### Added — Baustein `hinweis` „Hinweis-Kasten“ (Variante `standard`, höchstens 2 je Seite)
- Felder: `kennzeichnung` (zeile, 40 — kleine Zeile über der Überschrift, z. B. „Wichtiger Hinweis“), `titel` (zeile, 80, Pflicht), `text` (absatz, 600 — ohne Text entsteht kein Abschnitt), `vor_anmeldung` (janein, Vorgabe nein).
- **Stelle:** mit `vor_anmeldung` steht der Kasten auf der Seite direkt vor dem Abschnitt Anmeldung, sonst an seinem Platz im Bauplan (das Panel hängt ihn ans Ende). Ohne Anmeldung bleibt er an seinem Platz. Die Nummer des Abschnitts (Kennungen wie `lp-a4-titel`, Pfade in Befunden) bleibt seine Stelle im Bauplan (`Bauer::folge`).
- Darstellung: ruhig abgesetzt, kein Alarmrot — Kartenfläche, feiner Rahmen, Kante in der Hauptfarbe; Überschrift H2 wie jeder Abschnitt, Kennzeichnung klein und fett in `--primary-dark`. Bricht im Druck nicht durch.
- Neue Klassen: `lp-hinweis`, `lp-hinweis--standard`, `lp-hinweis-kasten`, `lp-hinweis-kennzeichnung`, `lp-hinweis-text`.

### Added — freies Feld im Baustein `anmeldung`
- `freifeld` (janein, Vorgabe nein) schaltet ein mehrzeiliges, freiwilliges Feld zu; `freifeld_frage` (zeile, 100) ist seine Beschriftung, leer = „Worum geht es dir?“ bzw. „Worum geht es Ihnen?“.
- Das Feld heißt fest `name="anliegen"`, `id="lp-f-anliegen"`, `maxlength="1000"`, ohne `required`, Beschriftung mit „(freiwillig)“, `aria-describedby` auf den Hinweis „Höchstens 1000 Zeichen.“; es steht nach den übrigen Feldern und vor der Einwilligung. Ohne `freifeld` ist das Formular Byte für Byte wie bisher.
- Neue Klassen: `lp-freifeld`, `lp-freifeld-hinweis`. Das Ziel des Formulars (Panel) muss `anliegen` kennen; ein Ziel, das es nicht kennt, übergeht es.

### Changed
- **`anmeldung.danach`: bis 500 Zeichen** (vorher 300). **Jede E-Mail-Adresse darin wird ein `mailto:`-Link**, unabhängig von `link_hosts` — aber nur nach strengem Muster (`Text::MAIL_STRENG`: Buchstaben, Ziffern, `._+-` vor dem @, Domain mit Endung aus Buchstaben; kein `%`, kein `?`, keine Anführungszeichen, kein `localhost`). Alles andere bleibt maskierter Text; freie Links und HTML gibt es weiter nicht. `Text::inline`/`absaetze` und `Kontext::absaetze` haben dafür einen neuen, optionalen letzten Parameter `$mails`.
- **`themen.punkte`: Einträge bis 200 Zeichen** (vorher 120).

### Tests
- `tests/hinweis.test.php` (HW01–HW07): Katalog, Markup, Stelle und Reihenfolge, Mail-Links samt bösartiger Adressen, freies Feld (du/Sie, Barrierefreiheit, Byte-Gleichheit ohne Feld), Grenzen, Checkliste ohne Mangel. Musterbuch: `hinweis--standard`, `anmeldung--karte--freifeld`.

---

## [3.71.0] — 2026-11-05

Etappe 2 des Auftrags „mehr wiederverwendbare Bausteine“ (Auftrag der Panel-Instanz vom 05.11.2026, von Martin freigegeben): **sieben neue
Bausteine mit Listen aus Einträgen**. Bestehende Bausteine, Felder und Regeln sind unverändert; bestehende Seiten bauen gleich (nur `es/lp.css` wächst um die neuen Abschnitte).

### Added — die Listenfelder (für den Feldtyp des Panels in `views/landingpages/_feld.php`)
Alle Listen sind Pflicht und haben Objekte als Einträge; Text ist reiner Text (`**fett**`, Adressen aus `link_hosts` werden Links), Bilder wie überall `{datei, alt, dekorativ}`.

| Baustein (`typ`) | Varianten | Listenfeld | Einträge | Felder je Eintrag (Typ, Höchstlänge, Pflicht) | Weitere Felder des Bausteins |
|---|---|---|---|---|---|
| `preise` „Preise und Leistungen“ | `karten`, `liste` | `angebote` | 1–6 | `name` (zeile, 60, Pflicht), `betrag` (zeile, 30, Pflicht — freier Text: „ab 49 €“, „auf Anfrage“), `hinweis` (zeile, 60), `text` (absatz, 300), `punkte` (Liste aus zeile 120, 0–8; leer = keine Liste), `hervorgehoben` (janein, Vorgabe nein), `knopf` (knopf) | `titel` (zeile, 60, Pflicht), `text` (absatz, 400); höchstens 2 je Seite |
| `ablauf` „Ablauf“ | `schritte`, `zeitleiste` | `schritte` | 2–10 | `titel` (zeile, 80, Pflicht), `zeit` (zeile, 40 — „am Vortag“, „Woche 1“), `text` (absatz, 400) | `titel` (Pflicht), `text` (absatz, 400); höchstens 2 |
| `zahlen` „Zahlenband“ | `band`, `schlicht` | `eintraege` | 2–6 | `wert` (zeile, 12, Pflicht — „1.500“, „98 %“), `beschriftung` (zeile, 60, Pflicht) | `titel` (Pflicht); höchstens 2 |
| `team` „Team“ | `karten`, `liste` | `personen` | 1–12 | `name` (zeile, 60, Pflicht), `rolle` (zeile, 80), `text` (absatz, 300), `bild` (bild) | `titel` (Pflicht), `text` (absatz, 400); höchstens 2 |
| `zeiten` „Öffnungszeiten“ | `tabelle`, `karte` | `zeilen` | 1–10 | `tage` (zeile, 40, Pflicht), `zeit` (zeile, 60, Pflicht — „9:00 bis 18:00 Uhr“, „geschlossen“) | `titel` (Pflicht), `hinweis` (absatz, 300); höchstens 1 |
| `referenzen` „Referenzen“ | `raster`, `leiste` | `eintraege` | 2–12 | `titel` (zeile, 80, Pflicht), `text` (absatz, 300), `name` (zeile, 80 — Auftraggeber), `bild` (bild) | `titel` (Pflicht), `text` (absatz, 400); höchstens 2 |
| `vergleich` „Vorher und Nachher“ | `nebeneinander` | `paare` | 1–4 | `vorher` (bild, Pflicht), `nachher` (bild, Pflicht), `beschriftung` (zeile, 120) | `titel` (Pflicht), `text` (absatz, 400); höchstens 2 |

- **Für das Panel bewusst so gebaut:** keine Bedingungen `pflicht_wenn`/`nur_wenn` (das Panel versteht sie nicht), keine Felder `preis` oder `termine` (das Panel behandelt sie besonders — der Betrag heißt darum `betrag`), Knöpfe nur als `knopf` (Anker oder https auf `link_hosts`). Jeder Text steht genau einmal sichtbar in einem eigenen Element (Bearbeiten-Modus findet ihn); feste Wörter wie „Vorher“/„Nachher“ sind keine Felder.
- **Darstellung:** Listen sind `<ul role="list">` (Zahlen, Team, Referenzen, Preise, Vorher/Nachher), `<ol role="list">` (Ablauf, Nummer per CSS-Zähler; `role="list"`, weil Safari/VoiceOver Listen ohne Aufzählungszeichen sonst nicht als Liste ansagt) und `<dl>` (Öffnungszeiten); Einträge mit Überschrift tragen H3 unter der H2 des Abschnitts. „Hervorgehoben“ ist ein dicker Rahmen mit Schatten, nicht nur eine Farbe. Referenzen als Leiste: waagrechte Leiste mit CSS-Scroll-Snap, ohne Skript, als beschrifteter Bereich (`role="region"`, `aria-label`, `tabindex="0"`) mit der Tastatur erreichbar und mit den Pfeiltasten scrollbar; im Druck ein Raster. Vorher und Nachher: nebeneinander, auf dem Handy untereinander, jedes Bild sichtbar beschriftet. Alle Abschnitte in Hell und Dunkel, im Druck (Nummer der Schritte ohne Fläche, Karten brechen nicht durch) und mit „weniger Bewegung“.
- **Bilder in Karten:** neue Größe `karte` in `Kontext::GROESSEN` (`(min-width: 48rem) 22rem, 100vw`) für Referenzen; Team-Bilder sind höchstens 12 rem breit und nutzen `klein`. Große Bilder bekommen wie seit 3.70.0 kleinere Fassungen.
- **Noch nicht in 3.71.0** (kann ohne Bruch dazukommen): Hochzählen im Zahlenband (eigenes Feld), Schieberegler bei Vorher/Nachher (eigene Variante), feste Anmeldeleiste (`leiste`, Etappe 3), Branchenvorlagen (Etappe 4).

### Added — Checkliste: Barrierefreiheit und Formulare als eigene Befunde
- **Neuer, eigener Prüfweg `php lp/checkliste.php <seite>`** (Klasse `lp/src/Checkliste.php`, Punkte als `lp/src/Pruefpunkt.php`) für die Checkliste im Panel. Er liest nur die gebaute Seite (`index.html`, `impressum.html`, `datenschutz.html`, `es/lp.css`) und `seite.json`, baut nicht und schreibt nichts. **Die Befunde von `lp/pruefen.php` bleiben unverändert** (das Panel hebt Entwürfe weiter nur ohne neuen Prüfer-Befund an). Ausgabe als JSON-Lines `{art, bereich, pfad, technik, kunde}` mit `bereich` `barrierefreiheit` oder `formular`; Exit 0 = keine Mängel, 1 = Mängel, 2 = technischer Fehler.
  - **`art` ist ein drittes Wort: `mangel`** (statt `sperrend` — die Checkliste entscheidet nicht über die Freigabe, das bleibt bei `lp/pruefen.php`) **oder `hinweis`. Das Panel muss `mangel` kennen.**
  - `mangel` (sicher festzustellender Verstoß gegen WCAG 2.1 A/AA oder eine Datenschutzpflicht): Bild ohne `alt` oder mit leerem `alt`, obwohl es kein Schmuck ist; Dateiname („foto1.webp“, „IMG_1234“) oder nur „Bild“/„Foto“ als Beschreibung; Logo ohne Beschreibung oder nur „Logo“; Link oder Knopf ohne Namen; `<html lang>` fehlt; nicht genau eine H1; `tabindex` über 0; eine `:focus`-Regel nimmt den Fokusrahmen weg (`outline: none`/`0`) ohne Ersatz. Im Formular (`form.lp-formular`): Ziel ohne https, kein Link auf `datenschutz.html` im Formular oder seinem Abschnitt, Einwilligung fehlt oder ist kein Häkchen, ein Häkchen ist vorangehakt, ein Feld ohne Beschriftung, ein Pflichtfeld ohne `required` (Pflicht ist jedes Feld ohne „(freiwillig)“ in der Beschriftung) oder ein freiwilliges mit `required`, Honigtopf (Spam-Schutz) fehlt oder ist für Tastatur bzw. Bildschirmleser erreichbar.
  - `hinweis` (zum Gegenlesen): nichtssagender Link- oder Knopftext („hier“, „Mehr“, „weiter“), übersprungene Überschriftenebene, Bildbeschreibung über 150 Zeichen.
  - Den Kontrast prüft weiter der Bau (`Kontrast.php`), nicht die Checkliste. Einige Punkte gibt es absichtlich auch im Prüfer (H1, Einwilligung, Honigtopf, Formularziel) — zeigt das Panel beide Listen, stehen sie zweimal da.
  - Der Pfad nennt das Feld im Bauplan (`bausteine.0.bild.alt`, `bausteine.0.knopf.text`), im Profil (`profil.logo.alt`, `profil.formularziel`) oder die Datei; derselbe Punkt auf mehreren Seiten (Logo) kommt einmal.
  - Alle 40 Seiten des Musterbuchs (auch die neuen Listen-Bausteine) ergeben keinen Punkt.
- **Prüfliste:** neuer Punkt „Barrierefreiheit und Formular“ (jetzt 17 Punkte in 14 Bereichen), geprüft von `tests/checkliste.test.php`.
- **Tests:** `tests/checkliste.test.php` (CL01–CL18): je Regel eine saubere und eine gezielt verschlechterte Seite, das Musterbuch ohne Mangel, der Prüfer vor und nach der Checkliste gleich, die Kommandozeile. `Cli::lauf()` hat dafür einen neuen, optionalen letzten Parameter `$sperrt` (wann Exit 1 gilt; Vorgabe wie bisher `Befund::sperrt`).

### Added — Vorlage „sicherer Admin-Weg“ (Schritt 2 des Auftrags)
- **`vorlagen/admin/`** (Anlass: Bei einer Kundenseite stand ein geheimer Schlüssel im öffentlichen JavaScript, mit dem der Admin-Bereich angesprochen wurde). Eine kopierbare Vorlage für Kundenseiten mit Verwaltungsbereich — **kein Schlüssel im Browser und nicht im Code**:
  - `api/_admin.php` (Bibliothek `AdminWeg`, eine Datei, kein Framework): Anmeldung per POST mit `password_verify` (Argon2id/bcrypt), danach gilt nur die **Server-Sitzung** (`$_SESSION['admin']`, Cookie `__Host-admin` mit `HttpOnly`, `Secure`, `SameSite=Strict`, neue Sitzungs-ID bei An- und Abmeldung, Ablauf nach Untätigkeit). Jede schreibende Anfrage braucht POST (sonst 405), die **eigene Herkunft** — `Origin`, ersatzweise `Referer`, dazu `Sec-Fetch-Site` — und das CSRF-Token der Sitzung (sonst 403), dazu eine Anmeldung (sonst 401). Die Bremse gegen Durchprobieren zählt je Adresse in einem gleitenden Fenster (danach 429 mit `Retry-After`); die IP wird nur als HMAC gespeichert. Jede Antwort trägt `Cache-Control: no-store`, `nosniff`, `Referrer-Policy: same-origin` und eine Content-Security-Policy ohne Inline-Skript und -Stil.
  - Die Konfiguration (Passwort-Hash, erlaubte Herkünfte, Datenordner, Sitzungsdauer, Bremse) steht **nur außerhalb des DocumentRoot**; ihren Pfad nennt `ADMIN_KONFIG`. Fehlt sie oder ist sie ungültig, antwortet jede Admin-Datei mit 404 — aus, nie offen. Muster: `konfig.beispiel.php` (nur Platzhalter, mit dem Befehl für den Hash).
  - Beispiele: `admin/index.php` (Anmeldeseite, danach „Text speichern“), `api/aktion.php` (Endpunkt, JSON), `admin/admin.js` (fetch mit `credentials: 'same-origin'` und `X-CSRF-Token` aus `<meta>`).
  - Gesperrt wird immer per `RedirectMatch 404`, nie mit `Require all denied` (fail2ban sperrt bei „denied“ die aufrufende Adresse): Hilfsdateien `api/_*.php` über `RedirectMatch 404 "/api/_"`; `vorlagen/` antwortet auf skeleton.ssi.at ganz mit 404.
  - README mit Einbau, Verboten und Checkliste. Tests: `tests/admin.test.php` (187 Prüfungen) — Logik ohne Webserver, dazu ein Durchlauf über `php -S` (404 ohne Konfiguration, Cookie-Flags, Anmeldung, Aktion, Abmeldung); sechs absichtlich eingebaute Fehler (Herkunft, CSRF, Bremse, neue Sitzungs-ID, HttpOnly, 404) lassen die Tests jeweils scheitern.
  - **Nach der unabhängigen Sicherheitsprüfung nachgebessert** (vier Blickwinkel, jeder ernste Fund von einem Skeptiker gegengeprüft):
    - **Sitzung an die Installation gebunden (hoch):** Vorher galt jede Sitzung mit `$_SESSION['admin'] === true` — auf einem Server mit mehreren Kundenseiten und gemeinsamem Sitzungsspeicher hätte der Admin einer Seite seine Sitzungs-ID bei einer anderen vorlegen können. Jetzt liegen die Sitzungen im eigenen Ordner der Installation (`<ordner>/sitzungen`, außerhalb des DocumentRoot; `use_strict_mode` verwirft fremde IDs), und das Kennzeichen ist `AdminWeg::kennung()` — ein HMAC aus Datenordner und Passwort-Hash. Ein neues Passwort meldet damit auch alle laufenden Sitzungen ab.
    - **Bremse je IPv6-Netz (mittel):** IPv6 zählt je /64 (ein Anschluss hat meist ein ganzes /64 — vorher waren daraus unbegrenzt viele Versuche möglich), IPv4 in IPv6 wie IPv4 (`AdminWeg::bremsSchluessel()`).
    - **Leeres Passwort:** wird beim Anmelden immer abgelehnt — auch wenn beim Erzeugen des Hashes nur Enter gedrückt wurde, kommt niemand hinein (keine Prüfung in `konfigLaden()`: die liefe bei jeder Anfrage und kostete bis zu einer Viertelsekunde). Der Befehl zum Erzeugen des Hashes in `konfig.beispiel.php` fragt jetzt sichtbar nach, behält Leerzeichen am Rand und bricht bei leerer Eingabe ab; die Kurzform mit dem Passwort im Befehl ist gestrichen (PHP verfälschte `$` und `\` darin). bcrypt-Hashes mit `$2a$`/`$2b$` (andere Werkzeuge) werden angenommen.
    - Tests dazu: Sitzung einer anderen Installation, neues Passwort, leeres Passwort, `$2b$`, eigener Sitzungsordner, /64-Bremse, Höchstablauf (`tests/admin.test.php`, jetzt 207 Prüfungen).
    - **Höchstablauf der Sitzung (niedrig):** neben dem Ablauf nach Untätigkeit gilt jetzt `sitzung_hoechstens_minuten` (Vorgabe 720 = 12 Stunden) seit der Anmeldung — auch bei laufender Arbeit ist dann eine neue Anmeldung nötig (Kennzeichen `admin_seit` in der Sitzung).
    - Nicht geändert (geprüft und als Grenze bewertet): Ein Skript auf derselben Herkunft wie der Admin umgeht jeden CSRF-Schutz — darum gehört der Admin auf eine eigene (Sub-)Domain, wenn die öffentliche Seite fremde Skripte lädt (README).
  - Offen: echtes Apache ungeprüft (nach dem Ausrollen `curl -I https://skeleton.ssi.at/vorlagen/admin/admin/index.php` → 404 erwartet); die Musterdateien des Fixes für survivaltraining.at waren in dieser Sitzung nicht erreichbar, ein Abgleich steht aus.

### Changed
- **Prüfer: Bilder in Listen.** Bildrechte (`freigegeben`, eingebrannter Text) und die Alt-Texte aus dem Bildbestand (Sperrliste, Grenzwörter, Umlaute) gelten jetzt für jedes Feld vom Katalog-Typ `bild` — oben im Baustein **und in Einträgen von Listen** (Pfad z. B. `bausteine.2.personen.1.bild`). Bis 3.70.0 waren es nur die Felder `bild` und `vorschau` oben im Baustein; die bestehenden Bausteine haben genau diese, ihre Befunde sind gleich (alle 27 alten Musterbuch-Seiten: Befunde 3.70.0 = 3.71.0, hell und dunkel).

### Tests
- Neu `tests/listen.test.php` (LB01–LB07): Katalog der Listenfelder (Grenzen, Felder je Eintrag, keine Sonderfelder, kein `*_wenn`), Markup je Baustein samt „jeder Text genau einmal“, Grenzen und unbekannte Felder sperren mit „Eintrag N“, Bildrechte und Alt-Texte in Listen (Pfad mit Eintrag), Leiste der Referenzen (Bereich, Tastatur, ohne Skript), Vorher/Nachher beschriftet, Maskierung in allen Listenfeldern.
- `tests/katalog.test.php`: die Liste der Typen um die sieben neuen erweitert.
- `tests/maskierung.test.php`: Felder, die kürzer sein müssen als der Angriffstext (`zahlen.eintraege[].wert` 12, `preise.angebote[].betrag` 30), bekommen einen kurzen, ebenso gefährlichen Angriffstext (`<i>"x</i>&`), der ebenfalls nie roh ankommen darf — vorher hätte der Test solche Felder nicht befüllen können.
- Musterbuch: 13 neue Seiten (je Variante eine), 40 statt 27; alle bauen hell und dunkel ohne Befund.

### Neue `lp-`-Klassen (alle seit 3.71.0)
`lp-preise`, `lp-preise--karten`, `lp-preise--liste`, `lp-preise-text`, `lp-preise-liste`, `lp-angebot`, `lp-angebot--hervorgehoben`, `lp-angebot-name`, `lp-angebot-betrag`, `lp-angebot-hinweis`, `lp-angebot-text`, `lp-angebot-punkte`,
`lp-ablauf`, `lp-ablauf--schritte`, `lp-ablauf--zeitleiste`, `lp-ablauf-text`, `lp-ablauf-liste`, `lp-schritt`, `lp-schritt-zeit`, `lp-schritt-titel`, `lp-schritt-text`,
`lp-zahlen`, `lp-zahlen--band`, `lp-zahlen--schlicht`, `lp-zahlen-liste`, `lp-zahl`, `lp-zahl-wert`, `lp-zahl-beschriftung`,
`lp-team`, `lp-team--karten`, `lp-team--liste`, `lp-team-text`, `lp-team-liste`, `lp-mitglied`, `lp-mitglied-bild`, `lp-mitglied-name`, `lp-mitglied-rolle`, `lp-mitglied-text`,
`lp-zeiten`, `lp-zeiten--tabelle`, `lp-zeiten--karte`, `lp-zeiten-liste`, `lp-zeiten-tage`, `lp-zeiten-zeit`, `lp-zeiten-hinweis`,
`lp-referenzen`, `lp-referenzen--raster`, `lp-referenzen--leiste`, `lp-referenzen-text`, `lp-referenzen-rahmen`, `lp-referenzen-liste`, `lp-referenz`, `lp-referenz-bild`, `lp-referenz-titel`, `lp-referenz-text`, `lp-referenz-name`,
`lp-vergleich`, `lp-vergleich--nebeneinander`, `lp-vergleich-text`, `lp-vergleich-liste`, `lp-paar`, `lp-paar-bilder`, `lp-paar-bild`, `lp-paar-marke`, `lp-paar-beschriftung`.

### Neue Dateien
`lp/bausteine/{preise,ablauf,zahlen,team,zeiten,referenzen,vergleich}.php`, `lp/musterbuch/<typ>--<variante>.json` (13), `musterbuch/<typ>--<variante>/` (13), `tests/listen.test.php`, `vorlagen/.htaccess`, `vorlagen/admin/` (README, `.htaccess`, `konfig.beispiel.php`, `api/_admin.php`, `api/aktion.php`, `admin/index.php`, `admin/admin.js`), `tests/admin.test.php`, `lp/checkliste.php`, `lp/src/Checkliste.php`, `lp/src/Pruefpunkt.php`, `tests/checkliste.test.php`.

### Rückweg
Den Zweig nicht zusammenführen oder die Zusammenführung zurücknehmen. Seiten mit Marke 3.70.0 bauen weiter mit ihrem Stand; eine Seite mit einem der neuen Bausteine braucht 3.71.0 (ältere Stände lehnen den unbekannten Typ beim Bau ab).

---

## [3.70.0] — 2026-11-04

Etappe 1 des Auftrags „mehr wiederverwendbare Bausteine und bessere Ausgabe“ (Vorschlag der Panel-Instanz, freigegeben von Martin am 04.11.2026):
der **Qualitätsboden**, an dem sich ab jetzt jeder Baustein messen lässt. Neue Bausteine kommen in den Etappen 2 und 3.

### Added
- **Hell und dunkel:** neues neutrales Testprofil `lp/musterbuch/_testprofil-dunkel/`. Es hat dieselben Angaben, Bilder und Tokens wie `_testprofil`, aber dunkle Farben, und besteht die Kontrastmatrix (`rahmen.farbpaare`); der Fokus `#2b6ee0` trägt weiße Schrift mit 4,76 : 1 und hebt sich von jeder dunklen Fläche mit mindestens 3,1 : 1 ab. Es gibt **keinen Dunkelmodus nach Systemeinstellung** (Entscheidung Martin, 04.11.): Hell oder dunkel ist eine Sache des Kundenprofils. Das Profilformat bleibt unverändert.
- **Druckansicht** (`lp/lp.css`, neuer Abschnitt DRUCK). Der Browser druckt keine Hintergründe. Bisher stand deshalb die Schrift der Knöpfe weiß auf weißem Papier, und bei einem dunklen Profil war jeder Text hell auf weiß. Jetzt gilt im Druck:
  - Die Flächen des Profils werden durchsichtig, die Schriftfarben erben das Schwarz, das `base.css` im Druck setzt (`currentColor`). In `lp.css` steht weiterhin keine feste Farbe.
  - Knöpfe haben keine Fläche, sondern einen Rahmen.
  - Formularfelder, Abspielknopf und die Bedienelemente der Bewegung (Leiste, Kamera) entfallen. Meldungen des Formulars (Danke, Plätze) bleiben als Text.
  - Das Bild hinter dem Kopfbereich steht unter dem Text statt dahinter, Karten brechen nicht mitten durch.
  - Die Adresse hinter einem Link (`base.css`) steht nur noch bei `https:`-Links, nicht hinter Logo, Rechtsseiten und `mailto:`.
  - Die Leinwand der Bewegung behält ihren Grund (`print-color-adjust: exact`). `bewegung.js` malt die Figur hell auf diesen Grund; ohne ihn wäre sie auf Papier verschwunden. Grund und Farbe kommen dafür aus `--lp-figur-grund` und `--lp-figur-farbe`, gesetzt an `:root` aus `--heading` und `--bg` des Profils (am Bildschirm unverändert).
  - `lp/lp.js` klappt alle Fragen vor dem Druck auf (`beforeprint`) und danach wieder zu, die vorher zu waren (`afterprint`).
- **Bilder sparsam laden:** Große Bilder bekommen beim Bau kleinere Fassungen mit `srcset`/`sizes`.
  - Neue Klasse `lp/src/Bildgroessen.php`. Sie erzeugt mit GD 480er- und 960er-Fassungen nach `es/groessen/bestand-<name>-<breite>w.webp` bzw. `es/groessen/img-<name>-<breite>w.webp`. Der eigene Ordner sorgt dafür, dass kein Bild des Bestands überschrieben wird und `img/` und `bestand/` sich nie in die Quere kommen.
  - Eine Fassung entsteht nur, wenn alle Bedingungen erfüllt sind:
    - Das Original hat mindestens 50 KB. Darunter spart sie kaum etwas, und flache Grafiken werden neu gerechnet oft sogar größer.
    - Das Original hat höchstens 16 Millionen Bildpunkte, wie die Vorschaukarte. Im Panel hat der Bau 15 s und 256 MB.
    - Die Fassung ist mindestens ein Fünftel schmaler als das Original, also ist das Original mindestens 600 px breit.
    - Die Fassung hat weniger Bytes als das Original.
  - Das Bild wird einmal entpackt und mit `imagecopyresampled` verkleinert. Durchsichtiges bleibt durchsichtig, ohne Farbsaum an der Kante.
  - Das Original bleibt `src` und die größte Fassung, `width`/`height` bleiben die des Originals (kein Verschieben beim Laden).
  - Kann GD kein WebP (oder das Bild nicht lesen, etwa ein animiertes WebP), baut die Seite wie bisher ohne `srcset`.
  - `sizes` richtet sich nach der Verwendung (`Kontext::GROESSEN`):
    - `voll`: Bild hinter dem Kopfbereich
    - `spalte`: Video breit
    - `halb`: Bild oder Video neben dem Text im Kopfbereich
    - `neben-text`: Video mit Text, Spalten 1fr 1.3fr
    - `klein`: Person, 12 rem
  - `Kontext::bild()` und `Kontext::videoStart()` haben dafür einen neuen letzten Parameter `$groesse` (Vorgabe `spalte`), `Kontext::$erzeugt` sammelt die Bytes, `Bauer` legt sie ab.
  - Gemessen: das ganze Musterbuch baut in rund 1 s.
- **Prüfer:** Jede Fassung im `srcset` gilt wie ein Bild (WebP, höchstens 400 KB); das Original, das dort auch steht, wird nicht doppelt gemeldet. Der Byte-Vergleich mit dem Neubau (`nachbau`) deckt die Fassungen mit ab.
- **Neues neutrales Testbild** `beispiel-landschaft.webp` (erzeugte Grafik, 1600×900, 88 KB) in beiden Testprofilen und eine weitere Musterbuch-Seite `hero--bild-hinten--foto`, damit `srcset` auch im Musterbuch und im Browsertest vorkommt. Die bisherigen Testbilder haben 4 und 7 KB und bekommen keine Fassung.
- **Prüfliste im Musterbuch:** `musterbuch/pruefliste.html`, gebaut von `ci/musterbuch-bauen.php` aus `lp/pruefliste.json`, verlinkt von der Übersicht. Sie hat 16 Punkte in 13 Bereichen; jeder automatische Punkt nennt die Prüfung, die ihn abdeckt, zwei Punkte sind Stichproben von Hand (Bildschirmleser, Bearbeiten-Modus des Panels).

### Changed
- **Eigenes Video:** Der Fokusrahmen am `<video>` gilt jetzt bei `:focus-within` statt `:focus-visible`. Nach dem ersten Tab-Halt liegt der Fokus in der Bedienleiste des Browsers (Schatten-DOM), dort trifft nur `:focus-within`; der Rahmen fehlte also bisher, sobald man mit Tab in die Bedienleiste kam (neuer Browsertest „Tastatur“).
  - Sichtbar anders: Der Rahmen erscheint jetzt auch nach einem Mausklick ins Video. In den Schatten-DOM des Browsers kommt keine Regel hinein, um das zu unterscheiden.
  - Die Prüfung VD10 in `tests/herovideodatei.test.php` ist entsprechend angepasst, die Anforderung (sichtbarer Fokus mit dem Fokus-Token) ist dieselbe.
- **Bewegung:** Die Leinwand nutzt `--lp-figur-grund`/`--lp-figur-farbe` statt `--heading`/`--bg` direkt. Am Bildschirm ist das derselbe Wert; im Druck bleibt er stehen (siehe Druckansicht).
- **Musterbuch:** `index.html` verlinkt die Prüfliste. Neue Seite `hero--bild-hinten--foto` mit `srcset`/`sizes` und `es/groessen/` (27 Seiten statt 26).
- `lp/skill-kopf.md` (also `lp/SKILL.md`): Absatz „Qualitätsboden“ in „Einen Baustein hinzufügen“.
- **Für bestehende Seiten:** Die Ausgabe ändert sich (Druckregeln, `srcset`, Fokus am Video), die **Befunde nicht** (Art und Feld gleich). Die Marken-Automatik des Panels kann Entwürfe deshalb weiter anheben.

### Tests
- **Neu `tests/qualitaet.test.php`** (QB01 bis QB07). Gegen den Stand 3.69.0 sind QB01 bis QB06 rot.
  - QB01, QB02: Druckregeln und Aufklappen für den Druck.
  - QB03, QB04: `srcset` für große, schmale, flache und riesige Bilder; `img/` neben `bestand/`.
  - QB05: Ein Neubau in einem eigenen Prozess ergibt dieselben Bytes; der Prüfer erkennt eine Fassung, die kein WebP ist.
  - QB06: Die Prüfliste nennt nur Prüfungen, die es in ihrer Datei gibt.
  - QB07: Durchsichtige Kante ohne Farbsaum. Gegen den ersten Entwurf mit `imagescale` war QB07 rot.
- `tests/musterbuch.test.php`:
  - Das dunkle Testprofil ist wirklich dunkel, hat dieselben Angaben wie das helle und besteht die Matrix.
  - **Jede Fixture baut auch mit dem dunklen Profil ohne Befund** und besteht den Prüfer.
  - Die kleineren Bildfassungen werden mit dem Musterbuch nach Format und Maßen verglichen, nicht nach Bytes, weil diese an der libwebp des Rechners hängen.
  - Den Prüfer lässt der Test deshalb auf dem frischen Bau laufen. Der Prüfer selbst bleibt streng: Auf dem Rechner, der baut (im Panel immer), vergleicht er weiter Byte für Byte.
- **`ci/browser.js`:**
  - Das dunkle Musterbuch wird zu Beginn mit `ci/musterbuch-bauen.php --profil lp/musterbuch/_testprofil-dunkel` in einen Temp-Ordner gebaut und liegt unter `http://lp.test/dunkel/`. Das PHP dafür kommt aus `ES_PHP`, Vorgabe `php`, auf server6 `php8.2`.
  - Die Breiten sind jetzt **320, 360, 390, 768, 1280, 1440** (768 und 1440 neu), jede Seite hell und dunkel, dazu die Prüfliste. Die Bildschirmfotos entstehen bei 390 und 1440, hell und dunkel, dazu Druckbilder.
  - Neu für jede Seite:
    - **Tastatur:** Tab-Rundgang, jeder Halt mit sichtbarem Fokus, im Bild und nicht verdeckt.
    - **Weniger Bewegung:** keine laufende Animation, kein Übergang, kein weiches Scrollen.
    - **Tastatur**, zusätzlich: Der Rundgang muss das Seitenende erreichen.
    - **Druck** bei 718 px (bedruckbare Breite von A4): kein Überlauf, nichts Festes oder Klebendes, Fragen offen, die Leinwand der Bewegung mit gedrucktem Grund, jeder Text lesbar auf weißem Papier (mit Deckkraft und `opacity` über Weiß verrechnet; durchsichtig gilt als unsichtbar), danach wie vorher.
  - Gemessen wird erst, wenn die Übergänge beim Umschalten auf Druck beendet sind (`base.css` gibt auch bei „weniger Bewegung“ 0,01 ms), und den Tastatur-Rundgang erst nach dem Laden (`networkidle`).
  - Der Temp-Ordner des dunklen Musterbuchs wird auch nach einem Fehler gelöscht (`process.on('exit')`).
- **Bekannt rot, nicht von dieser Änderung**, in diesem Container auch auf dem unveränderten Stand 3.69.0:
  - `Verlassen: Navigation weg von der Seite sendet genau ein verlassen` wackelt; siehe 3.67.0.
  - `Dachzeile 60 Zeichen @1440: 1 Zeilen statt 2–2` kommt von den Schriften im Container.

### Neue `lp-`-Klassen
Keine.

### Neue Dateien
`lp/src/Bildgroessen.php`, `lp/pruefliste.json`, `lp/musterbuch/_testprofil-dunkel/` (Profil, Logo, Bilder, Rechtstexte — neutral), `lp/musterbuch/_testprofil*/bilder/beispiel-landschaft.webp`, `lp/musterbuch/hero--bild-hinten--foto.json`, `tests/qualitaet.test.php`, `musterbuch/pruefliste.html`, `musterbuch/hero--bild-hinten--foto/`.

### Rückweg
Den Zweig nicht zusammenführen oder die Zusammenführung zurücknehmen. Seiten mit Marke 3.69.0 bauen weiter mit ihrem Stand; eine Seite, die auf 3.70.0 gehoben wurde, baut mit 3.69.0 wieder ohne `srcset` und ohne Druckregeln (keine Felder geändert).

---

## [3.69.0] — 2026-11-03

### Added
- **Bewegung: Quelle „Datei“** — `lp/bewegung-live.js` exportiert `ausVideo(video, o)`: wertet ein Video der Seite Bild für Bild aus (30 Bilder je Sekunde ab `start`, höchstens 300 Bilder), mit Fortschritt und Abbruch, eine Person, gleiches Format „bewegung v1“; Anlass: Panel rc1420 „Bewegung aus Video“ (Bahn VB). Kamera-Ablauf unverändert; `quelle` der Kamera-Datei bleibt `eigene-aufnahme`.

### Tests
- `tests/bewegung.test.php` BW18 (node mit Erkenner-Attrappe und nachgebautem Video: Bildzahl, 10-Sekunden-Grenze, leer, zu kurz (auch genau ein Bild), nur ein erkanntes Bild, Abbruch, steigende Zeitstempel über zwei Läufe, PHP-Prüfer nimmt die Datei an, Gesicht leer).
- `ci/browser-bewegung.js`: neuer Block „Datei“ mit einem ffmpeg-Testbild (3 s, kein Mensch) über eine Objekt-URL; mit Attrappe 75 Bilder und gültige Datei, mit echtem Modell 75 Bilder und keine Datei. Hinweis: auf main brechen die Läufe mit echtem Modell bereits bei der Kamera-Aufnahme (Zeile 535) ab, und 8 Prüfungen „Farbe figur … Außenkante“ sind auf main schon rot — beides nicht aus diesem Zweig.

---

## [3.68.1] — 2026-11-03

### Added
- **Landingpages: Webadressen im Fließtext werden automatisch Links** — Anlass: Martin, 03.11.2026, sah in der Vorschau einer Seite, dass `www.…` im Text nur Text blieb. Erkannt werden `www.<host>[/pfad]` (der Link geht auf `https://www.<host>…`, der sichtbare Text bleibt, wie er geschrieben ist), `https://<host>[/pfad]` und E-Mail-Adressen (Link `mailto:`). **Nur wenn der Host in `link_hosts` des Profils steht** — die Entscheidung trifft allein `Text::https()` (nur https, kein Benutzer, kein Port, Host genau aus der Liste, keine Sonderzeichen); bei E-Mail zählt die Domain der Adresse (mit oder ohne `www.`) und `FILTER_VALIDATE_EMAIL`. Alles andere bleibt Text: fremde Hosts, `www.<erlaubt>.boese.com`, `https://<erlaubt>@boese.com`, Ports, `http://`, `javascript:`, nackte Domains ohne `www.` und ohne `https://`. Satzzeichen und Klammern am Rand (`. , ; : ! ? ) ] } > “ ” " ' « » …`) gehören nicht zum Link. `**www.…**` ergibt `<strong><a …>…</a></strong>`; eine Adresse mit Sternchen darin bleibt Text, damit sich Fettdruck und Link nie verschränken.
  - **Wo:** `Text::inline($s, $hosts = [])` und `Text::absaetze($s, $klasse = '', $hosts = [])` — Vorgabe leer = Verhalten wie bisher (so bleibt der Linktext in Rechtstexten, der `Text::inline` ohne Liste nutzt, frei von Links im Link). `Kontext::absaetze()` und `Kontext::inline()` geben `Profil::hosts()` weiter: **eine Stelle**, keine Vorlage geändert. Das betrifft alle Absätze der Bausteine (Kopfbereich, Text, Person, Anmeldung samt „danach“, Erfahrungen, Häufige Fragen, Bewegung, Video, Abschluss, Themen) und die Listenpunkte von „Themen“. Überschriften, Dachzeilen, Knöpfe, Fragen, Beschriftungen, Meta-Angaben, JSON-LD und Rechtstexte (dort weiter nur `[Text](https://…)`) bekommen keine Auto-Links.
  - **Sicherheit:** alles wird mit `Text::e()` maskiert, der `href` ebenso; am Link steht nur `href` (kein `target`, kein `rel`, kein Skript). Das Wort wird an Leerraum getrennt und einzeln geprüft (keine Rückverfolgung, linear); ein Wort über 300 Byte bleibt Text. Gemessen: 320 KB mit 20 000 Adressen in 63 ms, 200 KB Satzzeichen in 2,5 ms, 600 Wörter an der Längengrenze in 84 ms.
  - **Mailadressen:** `FILTER_VALIDATE_EMAIL` allein lässt `a?cc=x@…`, `a&bcc=x@…` und `o'brien@…` durch (`mailto:a?cc=x@…` setzte Kopfzeilen); darum zusätzlich nur Buchstaben, Ziffern und `. _ % + -` vor dem @.
  - **Stil:** `lp/lp.css` — Links in Listenpunkten (`.lp-block li a`) sind wie die in Absätzen unterstrichen (Farbe allein genügt als Merkmal nicht). Die Linkfarbe `--primary` auf Seite, Band, Karte und Akzentfläche prüft die Kontrast-Matrix schon (4,5:1).
  - **Doku:** `lp/skill-kopf.md` und `Skill::werkstatt()` sagen den Agenten: „Adressen im Text werden zum Link, wenn der Host in `link_hosts` steht“ (kein Markdown-Link, kein HTML). `lp/SKILL.md` und `lp/werkstatt.md` neu gebaut.
  - Keine neue `lp-`-Klasse. Keine Änderung an `base.css`, `shared.js`, Presets, `pages/`, `api/`.

### Tests
- `tests/text.test.php`: neu vier Gruppen (Adressen, feindliche Fälle einzeln, Fettdruck-Schachtelung mit DOM-Prüfung, Absätze, Rechenzeit); `tests/textlinks.test.php` neu (gebaute Seite: Links im Text, kein Link in Überschrift/Knopf/Frage/Meta/JSON-LD, fremde Hosts bleiben Text, Rechtstexte unverändert). Gegen den Stand 3.68.0 sind die neuen Prüfungen rot.

---

## [3.68.0] — 2026-11-03

### Added
- **Bewegung: Requisit „Stab“ (Stockkampf, Schlag mit Stab)** — Anlass: Martin, 01.11.2026, fragte nach einem Stockkampf. Die Pose liefert MediaPipe mit nur drei Punkten je Hand und erkennt nie einen Stock; der Stab steht deshalb **nicht in den Daten**, der Player **errechnet** ihn aus der Handstellung.
  - **Katalog:** Baustein `bewegung` (Variante `wiedergabe`) hat drei neue Felder: `requisit` (`stab`; leer = keines), `hand` (`rechts` Vorgabe | `links` | `beide`) und `laenge` (`kurz` | `mittel` Vorgabe | `lang`). `hand` und `laenge` sind nur mit `requisit` = `stab` zulässig (sonst sperrend). Das Kit schreibt `data-lp-requisit="stab"`, `data-lp-hand` und `data-lp-laenge` an das `<figure>`; ohne Requisit steht kein neues Attribut in der Seite.
  - **Rechnung (`lp/bewegung.js`):** der Stab liegt auf der Verlängerung Ellbogen → Handgelenk → Handmitte (Handmitte = Mittelpunkt der drei Handpunkte, ein einziger sichtbarer Handpunkt genügt). Die Länge ist fest und hängt an der Körpergröße: `lang` ≈ eine Körpergröße (3,1 Rumpflängen), `mittel` = 0,7 davon, `kurz` = 0,4; die Hand hält den Stab 15 % hinter seinem Ende. Bei `beide` liegt ein Stab auf der Linie von Griff zu Griff, in der Mitte zwischen den Händen, mindestens ein Drittel länger als der Abstand der Hände (er ragt auf beiden Seiten heraus). Ein Stab, der nach unten über den Boden der Fläche hinausragte, endet auf dem Boden. **Fehlt Ellbogen, Handgelenk oder jeder Handpunkt (Sichtbarkeit unter 0,5), gibt es in diesem Bild keinen Stab** — er wird nie irgendwohin geraten; bei `beide` verlangt es beide Hände.
  - **Glättung:** die Richtung des Stabes wird über fünf Bilder geglättet (Binomialgewichte 1-4-6-4-1, gegenläufige Richtungen zählen als dieselbe, fehlende Bilder werden übersprungen); der Griff sitzt an der Hand des gezeigten Bildes. Gemessen an verrauschten Handpunkten (Test, drei Zufallsfolgen, % der Bildhöhe): Ruck der Stabspitze sauber 2,60 · ungeglättet 7,8–9,2 · geglättet 3,1–4,0; Zittern je Bild sauber 6,4 · ungeglättet 8,5–8,7 · geglättet 6,6–7,4. Bei `beide` wirkt die Glättung wenig, weil die Richtung dort aus dem Abstand der Hände kommt.
  - **Zeichnung in allen sechs Stilen:** ein Stab als dicke Linie mit runden Enden, zuletzt gezeichnet (über der Figur), mit der Farbe des Stils (aus `color`; bei `figur` die Kleidfarbe, mit der Randlinie der Figur). Kontrast gegen den Grund in sieben Farbpaaren geprüft (mindestens 3 : 1, sonst wie bei den Stilen angehoben). Bei `punkte` ist der Stab gepunktet. Bei `figur` werden die Fäuste über dem Stab noch einmal gezeichnet, sie umschließen ihn.
  - **Player-Schnittstelle:** `zeichne` und `spielen` kennen die Optionen `requisit`, `hand`, `laenge`; neu `LpBewegung.stab(d, i, w, h, o)` (nur die Geometrie, für Tests und Vorschauen), `LpBewegung.REQUISITE`, `STAB_HAENDE`, `STAB_LAENGEN`. Die Kamera-Vorführung (`lp/bewegung-live.js`) zeichnet **keinen** Stab (die Glättung braucht mehrere Bilder); die Aufnahme-Vorschau schon.

### Changed
- **Stil `figur`: Gesichter überarbeitet** (Zeichnung und Zahlen, keine Gesichtserkennung): Augen mit dunkler Pupille und Oberlid, Brauen, bei `muede` halb gesenkte Lider und Augenringe, bei `entschlossen` Lider und Brauen steil nach innen unten, bei `ueberrascht` weit offene Augen mit kleiner Pupille, hoch gezogene Brauen und ein Mund, der nur ein Ring ist. Vorher wirkte `ueberrascht` wie ein Totenkopf (hohle weiße Ovale und gefüllter Mund) und `neutral` und `muede` waren kaum zu unterscheiden (Test: Lid 0,00 gegen 0,55, Augenringe nur bei `muede`).
- **Stil `figur`: Hand vor dem Kinn** — Ursache war die Zeichnung, nicht die Pose: die dunkle Faust hatte dieselbe Farbe wie der Kopf und keine Kante, und sie wurde ohne Tiefe vor dem Kopf eingeordnet. Jetzt werden die Fäuste nach dem Kopf gezeichnet und tragen einen hellen Ring, **aber nur dort, wo sie den Kopf berühren**; frei im Raum bleibt die Außenkante der Figur dunkel (Kontrast zum Grund). Die Pose selbst bleibt: bei einer Deckung vor dem Kinn verdeckt die Hand weiterhin Mund und Teile des Auges.
- **Größe des Players und Größenwächter (BW10):** 49 739 Byte, gzip 17 575 Byte (vorher 40 268 / 14 189). Die Grenze steigt von 41 KB / 14,5 KB auf 50 000 Byte / 18 000 Byte. Begründung: der Stab mit Glättung (fünf Bilder, Griff, Boden), die neuen Gesichter und die Fäuste vor dem Kopf; Stile und Formate ohne Requisit zeichnen unverändert.
- **Browser-Prüfung `ci/browser-bewegung.js`:** die Bedingung, die das Musterbuch-HTML umschreibt, kennt jetzt auch `requisit`, `hand` und `ausdruck` (vorher wurde `ausdruck` beim Umschreiben vergessen, die vier Ausdrücke gaben dort dasselbe Bild).

### Tests
- `tests/bewegung-zeichnen.js` 192 Prüfungen (vorher 127), alle grün; gegen den Player von 3.67.0 sind die neuen Prüfungen rot. Neu: Block 11 Requisit Stab (Lage, Länge, Hände, fehlende Hand, alle sechs Stile, Kontrast, Glättung gemessen), Block 12 Hand vor dem Kinn (synthetische Daten mit der Faust am Kinn), Block 13 Gesichter. **Die 19 Prüfsummen der älteren Stile (Strich, Punkte, Silhouette, Piktogramm, Körper) sind byte-gleich geblieben.**
- `tests/bewegung.test.php`: neu BW17 (Katalog, Bauer, Attribute des Requisits); BW10 mit den neuen Grenzen.
- `php tests/run.php`: 5180 Prüfungen, alle grün (vorher 4996). Browsertest `ci/browser.js`: 899 Prüfungen bestanden (vorher 887). `ci/browser-bewegung.js` (eigenständig, nicht Teil von `ci/browser.js`) hat einen neuen Stab-Block.
- **Bekannt rot, nicht von dieser Änderung:** in `ci/browser-bewegung.js` melden acht Prüfungen „Farbe figur … Außenkante“ (Kontrast der Beinkante gegen den Bodenstreifen, 1,1 bis 2,7 : 1); sie sind mit dem Stand von 3.67.0 (Klon `main`) ebenso rot.

### Neue `lp-`-Klassen
Keine. (Der Stab nutzt `lp-bewegung-figur`; Gestaltung unverändert in `lp/lp.css`.)

### Neue Dateien
`lp/musterbuch/bewegung--wiedergabe--stab.json` und das gebaute `musterbuch/bewegung--wiedergabe--stab/`. Erzeugte Dateien (`lp/SKILL.md`, `lp/werkstatt.md`, Musterbuch) neu gebaut; `docs/bewegung-format.md` beschreibt Requisit, Gesichter und Fäuste.

### Rückweg
Den Zweig `lp/bewegung-requisit` nicht zusammenführen oder die Zusammenführung zurücknehmen. Seiten ohne `requisit` ändern sich nicht (gleiche Attribute, ältere Stile byte-gleich); `stil` = `figur` zeichnet die neuen Gesichter und Fäuste, ein Seitenstand von 3.67.0 sähe nur diese Zeichnung anders.

---

## [3.67.0] — 2026-11-01

### Added
- **Bewegung: vierter Zeichenstil `figur` mit Ausdruck** — Anlass: Martin, 01.11.2026: „so in der Art hätte ich mir das mit der Motion Capture vorgestellt“. Der Stil zeichnet nur die Figur auf die vorhandene Leinwand (keine Bühne, kein Verlauf, kein Regen: den Grund liefert die Seite): großer dunkler Kopf, Gesicht nur aus zwei Lidern und einem Mundstrich, Kleidung in Flächen in der Markenfarbe (`color` der Leinwand), runde Gelenke, Hände als runde Formen, Schuhe, helle versetzte Randlinie wie ein Aufkleber, Schatten unter den Füßen. Die Gesichtspunkte steuern Kopfdrehung und Neigung; die Tiefenreihenfolge folgt `z`.
  - **Katalog:** Feld `stil` des Bausteins `bewegung` hat jetzt sechs Werte (`figur` am Ende); neues Feld `ausdruck` (`neutral` Vorgabe | `muede` | `ueberrascht` | `entschlossen`), nur bei `stil` = `figur` zulässig (sonst sperrend). Das Kit schreibt es als `data-lp-ausdruck` an die Figur (nur bei `figur`).
  - **Player `lp/bewegung.js`:** neue Optionen `ausdruck`, `zeit`, `ruhe` für `zeichne`, vierter Parameter `opt` für `spielen`; neu `LpBewegung.AUSDRUECKE` und `LpBewegung.blinzeln(ms)`. Ein unbekannter Ausdruck zeichnet `neutral`. Die Figur blinzelt gelegentlich (vier Schläge in 15,4 s, je 0,16 s; eine reine Zeitfunktion); bei „weniger Bewegung“ (`prefers-reduced-motion`) nie, auch nicht nach „Abspielen“.
  - **Kontrast** (gemessen und erzwungen): der Kopf ist fast schwarz und trägt auf hellem Grund allein (mindestens 3 : 1); auf dunklem Grund trägt die helle Randlinie um die ganze Figur (die Randfarbe wird auf mindestens 4,5 : 1 gezogen, verlangt sind 3 : 1); Kleid 4,5 : 1, Schuhe 4,5 : 1, Hose 3,2 : 1 gegen den Grund.
  - **Die Kamera-Vorführung liefert keinen Ausdruck:** `lp/bewegung-live.js` ist unverändert; die Körper-Aufnahme enthält keine Mimik (Gesichtspunkte sind gesperrt). Der Ausdruck kommt von der Seite.
  - **Die älteren Stile zeichnen Befehl für Befehl wie in 3.66.0:** Silhouette, Piktogramm, Körper, Strich, Punkte (Prüfsummen der Zeichenbefehle im Test, `tests/bewegung-zeichnen.js`).
  - **Größe des Players und Größenwächter (BW10):** 40 268 Byte, gzip 14 189 Byte (vorher 26 530 / 9 988). Der Stil bringt eine eigene Figur-Zeichnung (Kopf, Gesicht, Körperteile mit Tiefenreihenfolge, Randlinie) mit; deshalb steigt die Grenze von 28 KB auf 41 KB roh und von 10 KB auf 14,5 KB gzip (jeweils etwa 2 % Luft). Der Player wird von der Seite einmal geladen und liegt weiter unter 15 KB gezippt.
  - **Neue `lp-`-Klassen:** keine (die Figur nutzt `lp-bewegung-figur`; Gestaltung unverändert in `lp/lp.css`).
  - **Neue Dateien:** `lp/musterbuch/bewegung--wiedergabe--figur.json` und das gebaute `musterbuch/bewegung--wiedergabe--figur/`. Erzeugte Dateien (`lp/SKILL.md`, `lp/werkstatt.md`, Musterbuch) neu gebaut; `docs/bewegung-format.md` beschreibt Stil und Ausdruck.
  - **Tests:** `tests/bewegung-zeichnen.js` (127 Prüfungen: `figur` erkannt, vier Ausdrücke = vier verschiedene Zeichenfolgen, unbekannter Ausdruck = neutral, Lidschlag, `ruhe`, `spielen()`, Kontrast hell und dunkel, keine Bühne, Reinheit, Bestandsschutz byte-gleich), `BW14`/`BW16` in `tests/bewegung.test.php`, Browserprüfung in `ci/browser-bewegung.js` (887 Browserprüfungen bestanden; im Ausgangsstand 874 bestanden und eine Prüfung „Verlassen“ rot, die im neuen Lauf grün war und mit dem Stil nichts zu tun hat). Acht Gegenproben (Kontrastwächter, Ausdruck, unbekannter Ausdruck, `ruhe`, Rückfall auf die Vorgabe, Lidschlag-Uhr, Feldbedingung, Attribut) bestanden. Bestehende Prüfungen nicht abgeschwächt; nur die Listen der Werte wurden um `figur` ergänzt und die Größengrenzen angehoben.

### Rückweg
Den Zweig `lp/bewegung-figur` nicht zusammenführen oder die Zusammenführung zurücknehmen. Seiten ohne `stil` = `figur` ändern sich nicht (die älteren Stile zeichnen byte-gleich); eine Seite mit `figur` fiele im alten Player auf die Vorgabe `silhouette` zurück, der alte Prüfer des Kits lehnte sie beim Bauen ab.

---

## [3.66.0] — 2026-10-31

### Added
- **Bewegung: Baustein `bewegung`, Player, Format `.bewegung`, drei Figur-Stile (Silhouette Vorgabe, Piktogramm, Körper)** — Martin, 31.10.2026: die Bewegung (Motion Capture) kommt ins Kit. Eine Seite kann eine aufgezeichnete Körperbewegung als Figur abspielen, und Besucher können sich nach dem Klick selbst in der Kamera aufnehmen; alles läuft im Browser, ohne Fremdanfrage, ohne Kamerabild in einer Datei.
  - **Baustein `bewegung`** (Varianten `wiedergabe`, `live`; Katalog `lp/bausteine.json`, Bauer `lp/bausteine/bewegung.php`), Vorlage `lp/vorlagen/motion-capture.json`, Musterbuch `/musterbuch/bewegung--wiedergabe/`, `bewegung--wiedergabe--piktogramm`, `bewegung--wiedergabe--koerper` und `bewegung--live`. Das Feld `stil` ist eine Auswahl: `silhouette` (Vorgabe), `piktogramm`, `koerper`, dazu die älteren `strich` und `punkte`.
  - **Format `.bewegung`** („bewegung v1“, `docs/bewegung-format.md`; Prüfer `lp/src/Bewegung.php` und `lp/bewegung.js`): JSON in `bew/<name>.bewegung`, 33 Körperpunkte je Bild, höchstens 10 s und 300 000 Byte.
  - **Player `lp/bewegung.js`** (26 530 Byte, gzip 9 989 Byte, ohne Abhängigkeit; Grenze der Prüfung BW10: 28 KB / gzip 10 KB) und **Kamera-Vorführung `lp/bewegung-live.js`** (10 986 Byte, gzip 4 576 Byte; erst nach dem Klick geladen). Erkennung mit MediaPipe Pose Landmarker; die Modelldateien liegen **nicht** im Git, sondern werden mit `scripts/modell-holen.sh` geholt und gegen `scripts/modell-summen.txt` geprüft (`scripts/version-ablegen.sh` legt die Prüfsummenliste mit ab).
  - **Neue Klassen** (alle seit 3.66.0, Stil in `lp/lp.css`, Abschnitt BEWEGUNG, nur Tokens): `lp-bewegung` (Abschnitt), `lp-bewegung--wiedergabe` und `lp-bewegung--live` (Varianten), `lp-bewegung-text`, `lp-bewegung-figur`, `lp-bewegung-beschriftung`, `lp-bewegung-leiste`, `lp-bewegung-wahl`, `lp-bewegung-kamera`, `lp-bewegung-hinweis`, `lp-bewegung-meldung`.
  - **Ereignis `lp-bewegung:aufnahme`** und Attribut `data-lp-modell` für Seiten, die die Aufnahme selbst weiterverwenden.
  - **Tests:** neu `tests/bewegung.test.php` (BW01 bis BW15), `tests/bewegung-zeichnen.js`, `tests/bewegung-paritaet.js` und der Browsertest `ci/browser-bewegung.js`; angepasst `katalog`, `texte`, `musterbuch`, `maskierung`, `versionsordner`.

### Changed
- **Zusammenführung zweier Linien:** Die Bewegung (zuvor 3.64.0, 3.64.1 und 3.64.2) hing parallel an 3.62.0; die Hauptlinie ging inzwischen über 3.63.0 und 3.65.0 (Zähler-Vertrag v2) weiter. **Die Vorstufen 3.64.0 bis 3.64.2 waren nie in der Hauptlinie**; ihre Einträge stehen unten unverändert als Entstehungsgeschichte, ihre Zahlen gelten nicht mehr: der Baustein und alle neuen Klassen stehen im Katalog „seit 3.66.0“. Beide Linien sind vollständig erhalten (`statistik.js` und `lp/lp.js` des Zählers, `lp/bewegung*.js` und `lp/lp.css` der Bewegung).
- Die erzeugten Dateien (`lp/SKILL.md`, `lp/werkstatt.md`, Musterbuch) wurden nach dem Zusammenführen neu gebaut, nicht von Hand gemischt.

### Rückweg
Den Zweig nicht zusammenführen oder die Zusammenführung zurücknehmen. Bestehende Seiten bauen weiter mit dem Stand, mit dem sie gebaut wurden (kein Baustein `bewegung` in alten Plänen).

---

## [3.65.0] — 2026-10-30

### Added
- **Zähler-Vertrag v2, Teil 1: mehrfaches Verlassen und „da“** in `statistik.js` (Webseiten) und `lp/lp.js` (Landingpages) — Anlass: Martin, 30.10.2026, Statistik-Plan (Konzept SQ, Abschnitt 5, Punkte 1, 3 und 4; Abschnitt 6). Beide Zähler senden jetzt `v: 2`.
  - **`verlassen` bei jedem Verstecken des Tabs und jedem `pagehide`**, nicht mehr nur das erste Mal. `dauer` ist das Delta: ganze Sekunden sichtbarer Zeit seit dem letzten Senden (mindestens 1, alle Meldungen eines Seitenaufrufs zusammen höchstens 3600; ist die Stunde voll, kommt `dauer` 0 und nur die Tiefe wird weiter gemeldet), `tiefe` ist wie bisher der weiteste untere Fensterrand (Maximum über alle Meldungen). Nach einem `verlassen` steht die Uhr bis zur Rückkehr: Verstecken und `pagehide` hintereinander (jeder Seitenwechsel) senden genau eine Meldung. Bei `visible` läuft die Uhr neu, ohne neuen `aufruf`.
  - **Neue Art `da`**: Wird der Tab nach über 60 Sekunden Abwesenheit wieder sichtbar (auch aus dem Zurück-Zwischenspeicher), geht ein kleines `da` hinaus — derselbe Rahmen wie `aufruf` (`v`, `liste`, `art`, `pfad`, `ref`, `utm`, `breite`), aber ohne `dauer` und `tiefe`. Genau 60 Sekunden zählen nicht; ohne gezählten `aufruf` (nie sichtbar, Rückkehrseite einer Anmeldung) nie ein `da`. Abwesenheit wird wie die Sichtzeit mit `performance.now()` gemessen (keine Wanduhr); schläft das Gerät dazwischen, kann ein `da` ausbleiben.
  - `aufruf`, `formular` und `absenden` (Landingpages) bleiben je Seitenaufruf einmal. Seitenpfad (`pfad`) unverändert. **Keine Klicks** — die kommen mit Etappe 3.
  - Alle Schutzregeln unverändert: nur auf der eigenen Domain senden, Do Not Track, Global Privacy Control und `data-statistik="aus"` schalten ab, jeder Fehler wird verschluckt, kein Cookie, kein Web-Speicher, höchstens 2048 Byte je Nachricht (größter Fall mit Pfad, Verweiser und UTM am Anschlag: gemessen unter 2048 für alle vier Nachrichten).
- **Größe:** `statistik.js` 3958 → 4556 Byte (59 Zeilen), `lp/lp.js` 14446 → 15322 Byte. Keine neue `lp-`Klasse, kein neues Feld, kein neuer Baustein.
- Tests: `statistik` (27 Prüfungen mehr, mit `angebot` und `zusammenspiel` 3886 → 3913: Delta-Rechnung (auch gegen die Gesamtzeit abgegrenzt), Summe höchstens 3600, Tiefe als Maximum, Verstecken+pagehide einmal, `da` an der Grenze 60/61 s, `da` nur einmal, kein `da` ohne `aufruf` oder bei Do Not Track; Größe unter 4600 Byte), `angebot` und `zusammenspiel` (Quelltext von `lp.js`: `v: 2`, Art `da`, 60 s, Summe), Browsertests `ci/browser-statistik.js` (Abschnitt 8: Zählerprobe mit abgefangenem `sendBeacon` und vorgespulter Uhr) und `ci/browser.js` (Landingpage: zweites `verlassen` nach der Rückkehr, `da` bei 30 s und 61 s, ein zweites `da` nach der zweiten Abwesenheit, keines auf der Rückkehrseite).

### Changed
- `statistik.js`: Kopfkommentar auf den Vertrag v2 (Teil 1) gebracht; die Karte `gesendet` entfällt (der `aufruf` hängt an einem Merker). `lp/lp.js`: gleiche Änderung im Statistik-Block; sonst nichts. Musterbuch und `lp/SKILL.md`/`lp/werkstatt.md` neu gebaut.
- **Abwärtskompatibilität — wichtig:** Das Panel, das heute live läuft (`App\Services\Statistik\Treffer::lesen`), kennt nur `v: 1` und lehnt **jede** Nachricht mit `v: 2` ab (`aufruf` eingeschlossen; die Antwort bleibt 204, es wird nichts gezählt), und `art: 'da'` ist dort auch mit `v: 1` unbekannt. **Dieses Kit darf deshalb erst auf Webseiten und Landingpages, wenn das Panel (Bahn E1) `v: 2` und `da` annimmt** — sonst zählen diese Seiten nichts mehr. Webseiten, die `statistik.js` aus 3.63.0 eingebunden haben, bleiben bei `v: 1` und zählen weiter, bis die Datei ersetzt wird; Landingpages behalten ihre Marke, bis sie neu gebaut und veröffentlicht werden.
- **Version:** 3.64.0 (Bewegung) liegt auf einem Schwesterzweig (`lp/bewegung`, Tag `v3.64.0`) und enthält 3.63.0 nicht; dieser Zweig baut auf 3.63.0 auf und nimmt darum die nächste freie Nummer 3.65.0. Beim Zusammenführen beider Zweige stehen `VERSION`, `package.json`, `konfigurator.html`, `lp/bausteine.json`, der CHANGELOG-Kopf und das Musterbuch im Streit (3.65.0 gewinnt, Musterbuch neu bauen).
- **Rückweg:** Zweig `zaehler-v2-teil1` nicht mergen oder den Commit zurücknehmen (`git revert <Commit>`); 3.63.0 (`statistik.js` und `lp/lp.js` mit `v: 1`) bleibt unverändert, solange nichts ausgeliefert wurde.

---

## [3.64.2] — 2026-10-31

### Added
- **Bewegung: die Figur gibt es jetzt in drei Darstellungen, wählbar** (Anlass: Martin, nach der Vergleichsseite „noch mal C, aber wählbar“; Bahn BS). `silhouette` (Vorgabe: kräftige Figur mit Kontur, auch klein gut lesbar), `piktogramm` (ruhig, wie ein Notausgang-Schild) und `koerper` (Figur mit Tiefe, braucht etwas mehr Rechenzeit). `strich` und `punkte` bleiben gültig und zeichnen Befehl für Befehl wie vorher (Prüfsummen im Test). Ein unbekannter Wert fällt auf `silhouette` zurück, nie ein Fehler im Browser.
- **Katalog: das Feld `stil` des Bausteins `bewegung` ist eine Auswahl** (`silhouette`, `piktogramm`, `koerper`, `strich`, `punkte`; Vorgabe `silhouette`, vorher `strich`); das Kit schreibt es als `data-lp-stil`, der Prüfer lehnt jeden anderen Wert ab. `lp/SKILL.md`, `lp/werkstatt.md` und das Musterbuch sagen, wann man welche Darstellung nimmt; neu im Musterbuch: `bewegung--wiedergabe--piktogramm`, `bewegung--wiedergabe--koerper`.
- **Farben ohne neue Einstellung:** der Player liest die Figurfarbe (`color` der Leinwand) und den Hintergrund (`background-color` der Leinwand oder des nächsten Elternelements) und mischt daraus Kontur, Verlauf, Schatten und Lücke; die tragende Farbe hat gegen den Grund mindestens 3 : 1. Keine neue CSS-Variable, kein neues Token, keine neue `lp-`-Klasse (kein Eingriff in `lp/lp.css`). Neu: `LpBewegung.farben(stil, farbe, grund)`, `LpBewegung.STILE`, `LpBewegung.VORGABE`; `zeichne` kennt die Option `grund` (ohne Angabe gilt `schatten`). Aufruf und Rückgabe von `zeichne` sind sonst unverändert (ein Short-Renderer kann sie weiter so rufen).
- **Doku:** `docs/bewegung-format.md`, Abschnitt „Darstellungen der Figur“.

### Changed
- **Player `lp/bewegung.js` wächst** von 11,2 KB (gzip 4,5 KB) auf 26,6 KB (gzip 9,9 KB): drei Zeichenstile samt Farbrechnung; Grenzen in BW10 auf 28 KB / gzip 10 KB angehoben.
- **Test `texte`:** die Wertelisten der Auswahlfelder (`werte`) zählen nicht mehr als Text; sie sind technische Namen wie `vor_ort` und jetzt `koerper` (der Wert steht in `data-lp-stil`, nie auf der Seite sichtbar; die Prüfliste für ASCII-Umlaute bleibt unverändert).
- **Tests:** BW01/BW05/BW06 angepasst (neue Werte, neue Vorgabe), neu BW14 (Katalogfeld, Bau, Skill, Werkstatt, Musterbuch) und BW15 (ruft `tests/bewegung-zeichnen.js`: aufzeichnender Kontext, drei Stile, Bestandsschutz, Rückfall, Farbregeln); `ci/browser-bewegung.js` prüft im Browser alle fünf Darstellungen (Pixel, Unterschied, Rückfall, Spiegeln, Pause, Tempo, Standbild, hell/dunkel, 1280/390 Punkte, zwei Markenfarben, keine Fremdanfrage).

## [3.64.1] — 2026-10-30

### Added
- **Kamera-Vorführung („bewegung“, Variante `live`): die fertige Aufnahme geht als Ereignis an die Seite** (Anlass: ein Verwaltungsbereich soll die Aufnahme ohne Umweg über den Download-Ordner ablegen; Bahn S0). Am Ende einer Aufnahme (nach „Stopp“ oder nach der Höchstdauer von 300 Bildern), wenn sie den Formatprüfer besteht, sendet `lp/bewegung-live.js` am `<figure class="lp-bewegung-figur">` ein `CustomEvent` **`lp-bewegung:aufnahme`** (`bubbles: true`, `detail: { text }`). `text` ist genau die Datei, die „Als Datei speichern“ schreibt. Bei „keine Person erkannt“, bei einem Fehler und beim Abbruch kommt kein Ereignis. **Ohne Fänger ändert sich nichts**: der Knopf „Als Datei speichern“ bleibt, das Kit sendet weiterhin nichts selbst.
- **Optionales Attribut `data-lp-modell="<Ordner>"` am `<figure>`:** Ordner der Modelldateien (MediaPipe-Modell und WASM), wenn er nicht `../modell/` neben dem Skript ist. Erlaubt sind nur gewöhnliche Pfade derselben Herkunft aus `A–Z a–z 0–9 . _ ~ / -`, relativ zur Seite oder absolut; alles andere (`javascript:`, `data:`, `https:`, `//host/…`, `\`, `?`, `#`, `%`-Codes, Leerraum) wird still verworfen, und es gilt der Standard. Ohne das Attribut bleibt alles wie in 3.64.0. Der Baukasten schreibt es nicht selbst (kein Katalogfeld); es ist für eigene Seiten gedacht.
- **Neue Funktion `modellordner(wert, seite, standard)`** (Export von `lp/bewegung-live.js`, rein, ohne Browserzugriff) für die Pfadregeln; das Modell wird je Ordner einmal geladen (vorher: einmal je Seitenaufruf).
- **Doku:** `docs/bewegung-format.md`, Abschnitt „Aufnahme an die eigene Seite übergeben“ mit einem Fänger in sechs Zeilen. Keine neue `lp-`-Klasse, keine neue Abhängigkeit.

### Changed
- **Baustein „bewegung“ ist als „geändert 3.64.1“ vermerkt** (nur das Live-Skript; Katalogfelder, Aufbau und CSS sind unverändert). `lp/SKILL.md`, `lp/werkstatt.md` und das Musterbuch sind neu gebaut (Versionsmarke, `es/bewegung-live.js`).
- **Tests:** neu `BW13` in `tests/bewegung.test.php` (Quelltext, Pfadregeln von `modellordner()` mit 27 Werten über node, Doku); `ci/browser-bewegung.js` prüft im Browser: Ereignis nach „Stopp“ (genau einmal, am `<figure>`, steigt auf, Text besteht JS- und PHP-Prüfer und ist gleich dem Download), nach der Höchstdauer, nicht bei ungültiger Aufnahme, ein werfender Fänger stört nicht, `data-lp-modell` (relativ, absolut, ohne Schrägstrich am Ende) bestimmt die Pfade für Skript, WASM und Modell, neun unsichere Werte werden verworfen, ohne Attribut gilt `../modell/`.

## [3.64.0] — 2026-10-30

### Added
- **Bewegung (Motion Capture), Stufe 1: eine Seite kann eine aufgezeichnete Körperbewegung als Strichfigur abspielen — und Besucher können sich selbst in der Kamera aufnehmen** (Anlass: Martin, Bahn MC). Alles läuft im Browser, ohne Fremdanfrage, ohne Kamerabild in einer Datei. Vier Teile:
- **Datenformat „bewegung v1“** (`docs/bewegung-format.md`, Prüfer `lp/src/Bewegung.php` und `lp/bewegung.js`): JSON in `bew/<name>.bewegung` (Endung nicht `.json`, weil der Sammelordner `*.json` als 404 sperrt). 33 Körperpunkte je Bild (x, y, Sichtbarkeit), 10–60 Bilder/s, 2–600 Bilder, höchstens 10 s und 300 000 Byte, höchstens 3 Nachkommastellen. Pflichtfeld `quelle` (`eigene-aufnahme`, `einwilligung`, `synthetisch`). Gesichtspunkte (Augen, Mund) sind immer `0,0,0`; Kamerabilder, Namen und Personendaten gibt es nicht. PHP und JS haben dieselben Regeln und dieselben Fehlerkennungen (Test vergleicht beide über eine gemeinsame Fall-Liste). Datenschutz-Textvorschlag steht in der Dokumentation (kein Rechtsrat).
- **Player `lp/bewegung.js`** (11,2 KB, gzip 4,5 KB, ohne Abhängigkeit): `LpBewegung.zeichne(…)` ist eine reine Zeichenfunktion ohne Uhr (Strichfigur oder Punkte, Farben aus dem CSS der Leinwand, Spiegeln, durchsichtiger oder dunkler Grund), `LpBewegung.spielen(…)` fügt Schleife, Pause und Tempo hinzu. Bei `prefers-reduced-motion` ein Standbild mit „Abspielen“, Tastatur (Leertaste, Pfeile, Home), `alt` als Bildunterschrift. Fehler werden verschluckt und enden in einem Hinweis.
- **Kamera-Vorführung `lp/bewegung-live.js`** (9,6 KB, gzip 4,0 KB): wird erst nach dem Klick auf „Kamera starten“ geladen (der Player importiert es dann); erst danach fragt der Browser nach der Kamera. Erkennung mit MediaPipe Pose Landmarker (`@mediapipe/tasks-vision` 0.10.35, Modell `pose_landmarker_lite`, beides Apache-2.0), **Modell und WASM liegen im Seitenordner unter `modell/`, kein CDN**. Das Kamerabild bleibt auf dem Gerät und wird nur auf die Leinwand gezeichnet (das `<video>` hängt nie im Dokument); kein Cookie, kein `localStorage`/`sessionStorage`. „Aufnehmen“ legt höchstens 300 Bilder an, „Als Datei speichern“ ist ein Download auf das Gerät des Besuchers. Ohne Kamera, Erlaubnis, WebGL oder WASM: Hinweis und die Beispielbewegung läuft weiter. Die Kamera geht beim Stopp, beim Tab-Wechsel und beim Verlassen der Seite aus. `scripts/modell-holen.sh` lädt Paket und Modell mit fester Version und Prüfsumme (sha512 des Pakets, SHA-256 je Datei aus `scripts/modell-summen.txt`) in einen Ordner **außerhalb** des Kits; die ~17,5 MB gehören nicht ins Git.
- **Baustein `bewegung`** (Varianten `wiedergabe`, `live`; Katalog `lp/bausteine.json`, Bauer `lp/bausteine/bewegung.php`): Felder `titel`, `text`, `bewegung` (Pflicht, Pfad `bew/….bewegung`), `alt` (Pflicht, wird auch als Bildunterschrift gezeigt), `stil` (`strich`|`punkte`), `knopf_text` (nur `live`). Vorlage `lp/vorlagen/motion-capture.json`, Musterbuch `/musterbuch/bewegung--wiedergabe/` und `/bewegung--live/`, Beispieldatei `lp/musterbuch/bew/beispiel-winken.bewegung` (synthetisch, erzeugt von `ci/bewegung-beispiel-bauen.php`). `lp/SKILL.md` und `lp/werkstatt.md` neu erzeugt.
- **Neue Klassen** (alle seit 3.64.0, Stil in `lp/lp.css`, Abschnitt BEWEGUNG, nur Tokens, keine festen Farben): `lp-bewegung` (Abschnitt), `lp-bewegung--wiedergabe` und `lp-bewegung--live` (Varianten), `lp-bewegung-text` (Titel und Text), `lp-bewegung-figur` (Rahmen der Leinwand mit Bildverhältnis aus der Datei), `lp-bewegung-beschriftung` (der `alt`-Text unter der Leinwand), `lp-bewegung-leiste` (Pause, Spiegeln, Tempo), `lp-bewegung-wahl` (Auswahlfelder „Tempo“ und „Darstellung“: Skelett über dem Kamerabild oder auf dunklem Grund), `lp-bewegung-kamera` (Block mit Kamera-Knopf, erst nach geladener Beispieldatei sichtbar), `lp-bewegung-hinweis` (Datenschutz-Hinweis: das Kamerabild bleibt auf dem Gerät und wird weder gespeichert noch übertragen) und `lp-bewegung-meldung` (Status: lädt, Aufnahme, fertig, keine Kamera, leer, Fehler; `aria-live`).

### Changed
- **Prüfer:** Im Seitenordner sind `bew/` (nur genutzte `.bewegung`-Dateien, jede wird mit dem Formatprüfer gelesen) und `modell/` (nur die acht Dateien aus `scripts/modell-summen.txt`, jede mit richtiger Prüfsumme; sonst sperrend) erlaubt; bei der Variante `live` ohne `modell/` ein Hinweis, dass die Dateien noch fehlen. Das Skript `es/bewegung.js` ist erlaubt (Muster `es/(lp|bewegung).js?v=…`).
- **Tests:** neue Dateien `tests/bewegung.test.php` (BW01–BW12) und `tests/bewegung-paritaet.js`; `tests/hilfe.php` kann Bewegungsdateien in den Testordner legen (`H::bewegungen`); `ci/browser-bewegung.js` prüft im Browser mit Prüfkamera: ohne Kamera und ohne Erlaubnis Hinweis plus Player, kein Cookie, kein Web-Speicher, keine Fremdanfrage, Einwilligungsklick vor dem Kamerazugriff. Die Maskierungsprüfung überspringt Felder, die nur bei einer anderen Variante gelten.
- **`scripts/version-ablegen.sh` legt ab 3.64.0 auch die Prüfsummenliste `scripts/modell-summen.txt` mit ab** (Anlass: Bahn BL, Auslieferung der Modelldateien auf Landingpages). Ohne sie fehlt dem abgelegten Stand die Grundlage für `Bewegung::modell`, und der Prüfer meldete jede Datei in `modell/` als fremd. Tags vor 3.64.0 haben die Datei nicht und werden wie bisher abgelegt (Test `versionsordner`).

- **Nachbesserung nach unabhängiger Prüfung (13 Befunde, Bahn KN):**
  - **Prüfer:** In `bew/` gilt eine Datei nur als benutzt, wenn ihr Name `Bewegung::MUSTER` erfüllt und ein Feld `bewegung` sie nennt (vorher genügte irgendein Textfeld: `bew/.htaccess`, `bew/x.php`, ein Pfad in `alt` und ein Unterordner waren „benutzt“). `Bewegung::modell()` sperrt einen Link statt eines Ordners und fängt einen nicht lesbaren Ordner ab (Befund statt Ausnahme). Bei `live` meldet der Prüfer ein unvollständiges `modell/` als Hinweis („es fehlen: …“, nicht sperrend).
  - **Neuer Einstieg `Bewegung::pruefenText(string $text)`** (Länge vor dem Dekodieren, Tiefe 8, dann `pruefen`); `fehler()` liest die Datei mit Obergrenze (`MAX_BYTES + 1`) und nutzt ihn. Das Panel kann ihn für Upload und Bibliothek direkt aufrufen.
  - **Katalog: zwei neue allgemeine Regelschlüssel** `nicht_leer` (im Feld: nur Leerzeichen zählen als leer) und `hoechstens_variante` (an der Bausteinregel `regeln`: `{"live": 1}` = Variante `live` höchstens 1-mal je Seite). Gebrauch: `knopf_text` ist nicht leer, die Kamera-Vorführung gibt es höchstens einmal je Seite; `lp/SKILL.md` und `lp/werkstatt.md` nennen beides (und raten zum Wort „Kamera“ im Knopftext). Keine neue `lp-`-Klasse.
  - **Kamera-Vorführung:** Wechselt der Besucher den Tab, während noch geladen wird, die Erlaubnis aussteht oder das Kamerabild startet, schaltet sich nichts mehr ein und geöffnete Spuren werden beendet; ein Klick während des Ladens bricht ab (Knopf „Kamera ausschalten“ schon ab dem Laden). Fehler in der Erkennung oder beim Beenden der Aufnahme: Kamera aus, Hinweis `keinkamera`, keine Fehlerschleife.
  - **Player:** Dateien über 300 000 Zeichen werden nicht mehr mit `JSON.parse` gelesen; die Tastatur auf der Leinwand ruht, solange die Kamera läuft.
  - **`scripts/modell-holen.sh`:** lädt in einen temporären Ordner, prüft mit `sha256sum --strict -c`, verschiebt erst dann ins Ziel (bei Fehler bleibt das Ziel unberührt), holt nur über https (`--proto`, `--proto-redir`) mit `--max-filesize`, und prüft das Ziel (auch über Links) vor dem Anlegen.
  - **Doku `docs/bewegung-format.md`:** „Der PHP-Prüfer ist maßgeblich“ mit den bekannten Unterschieden des JS-Prüfers (BOM, Unicode-Buchstaben im Namen, andere Kennung bei Tiefe/UTF-8/Surrogat/NUL) und der Nachkommastellen-Toleranz von `1e-6` (bis zu neun Stellen).
  - **Tests:** BW04 um die Fälle erweitert, die in beiden Prüfern anders oder gleich ausgehen; neu BW11 (`modell()` mit richtiger Summe, Link, kein Ordner; `fehlt()`; `pruefenText()`, `fps` 10/60, `verhaeltnis` 0,25/4, 2 und 600 Bilder) und BW12 (`modell-holen.sh` offline mit curl-Attrappe: falsche Summe lässt das Ziel unberührt); `ci/browser-bewegung.js` prüft zusätzlich Tab-Wechsel in allen drei Startphasen, Abbrechen beim Laden, Erkennung wirft, Aufnahme mit NaN, Tastatur bei laufender Kamera und eine zu große Datei.

### Rückweg
Den Zweig `lp/bewegung` nicht zusammenführen (oder verwerfen). Bestehende Seiten bauen weiter mit der Marke ihres Standes (`ENDOSKELETON`), sie kennen `bewegung` nicht; es wurde nichts an `base.css`, `shared.js`, Presets, `pages/` oder `api/` geändert. Modell und WASM liegen außerhalb des Kits (`scripts/modell-holen.sh`) und können gelöscht werden.

---

## [3.63.0] — 2026-10-30

### Added
- **`statistik.js`: Besucherzähler für Webseiten** (Anlass: Martin, 29./30.10.2026, Statistik-Plan Weg A — Webseiten wie survivaltraining.at zählen bisher nichts, das Panel kennt seit rc1340 aber den Schalter „Besucher zählen“ je Webseite). Eine Datei im Wurzelordner neben `shared.js` (55 Zeilen, ohne Abhängigkeiten), eingebunden mit einer Zeile unmittelbar vor `</body>`: `<script src="statistik.js" data-quelle="web:beispiel.at" defer></script>`. Sie schickt per `navigator.sendBeacon` (`text/plain`, höchstens 2048 Byte) an `https://panel.ssi.at/lp/treffer` den Vertrag v1 der Landingpages (`lp/lp.js`) ohne Formular: `v`, `liste` (`web:<domain>`), `art` (`aufruf` | `verlassen`), `pfad`, `ref` (nur Host, die eigene Domain bleibt leer), `utm`, `breite` — bei `verlassen` dazu `dauer` (ganze Sekunden sichtbar, 0–3600) und `tiefe` (0|25|50|75|100).
- **Regeln im Zähler:** Er sendet nur, wenn der Host der Seite genau die Domain der Quelle oder `www.<Domain>` ist — Vorschau (`develop.`/`vorschau.`), lokale Kopien und Sicherungsordner zählen nie. Der Aufruf zählt erst, wenn die Seite sichtbar ist (ein vorab geladener Tab nicht); `aufruf` und `verlassen` je höchstens einmal je Seitenaufruf. `navigator.doNotTrack`, `navigator.globalPrivacyControl` und `<body data-statistik="aus">` schalten ihn ab. Kein Cookie, kein `localStorage`/`sessionStorage`/IndexedDB, keine Kennung; jeder Fehler wird verschluckt, die Seite bleibt ohne das Skript voll nutzbar.
- Tests: `statistik` (109 Prüfungen: Quelltext und eine Seiten-Attrappe in Node, `tests/statistik-lauf.mjs`; die Quellen-, Host-, Abschalter-, Grenzen- und Fehlerfälle; dieselben Grenzen wie `lp/lp.js`), Browsertest `ci/browser-statistik.js` (49 Prüfungen in Chromium: Scheinadresse `beispiel.test`, die Anfrage an das Panel wird abgefangen — nie geht etwas hinaus). Ohne Node läuft der Test `statistik` nur über den Quelltext und sagt es auf STDERR.
- `CLAUDE.md`: Architektur-Zeile und ein Absatz „Besucherzähler für Webseiten“ (Einbindungszeile, Hostprüfung, Abschalter, Hinweis auf die Content-Security-Policy `connect-src https://panel.ssi.at`).

### Changed
- Sonst nichts: `shared.js`, `lp/`, `.htaccess`, Presets und Seiten bleiben unverändert (Test `bestand` grün). Die `.htaccess` dieses Repos erlaubt `https://panel.ssi.at` nicht in `connect-src`; wer den Zähler auf einer Seite mit dieser Richtlinie einsetzt, muss sie ergänzen. Das Skript steht neben `lp/lp.js` in etwa 35 Zeilen doppelt (Vertrag v1 und Grenzen); ein gemeinsamer Baustein wäre ein eigener Anlass.
- **Rückweg:** Zweig `web/statistik-zaehler` nicht mergen oder den Commit zurücknehmen (`git revert <Commit>`); Webseiten, die `statistik.js` schon einbinden, behalten ihre Kopie und zählen weiter, bis die Zeile vor `</body>` entfernt wird (dann bleibt die Seite ohne Zähler, nichts anderes ändert sich).

---

## [3.62.0] — 2026-10-29

### Added
- **Eine Landingpage kann ein eigenes Video zeigen — als Datei, nicht von YouTube** (Anlass: Martin, 29.10.2026, Video-Datei-Plan Etappe 1). Zwei Stellen: der Baustein `video` mit dem neuen Wert `datei` im Feld `anbieter` und dem neuen Feld `datei`, und der Kopfbereich `hero` (Variante `bild-rechts`) mit dem neuen freiwilligen Feld `video_datei` („Eigenes Video (Datei)“). Im Bauplan steht nur ein Pfad; die Datei selbst liegt im Seitenordner unter `vid/`. Das Kit nimmt nur ein MP4 mit festem Namen: `vid/eigen-<16 Hexzeichen>.mp4` (Muster `^vid/eigen-[0-9a-f]{16}\.mp4\z`, `\z` statt `$`), eine gewöhnliche Datei (weder die Datei noch `vid/` ein Link), `ftyp` an Stelle 4–8 der Datei (mindestens 12 Byte), höchstens 40 MiB (41 943 040 Byte). Das Video startet nie von selbst: `<video controls preload="none" playsinline poster="…">`, ohne `autoplay`, `muted` und `loop`; erst der Klick auf die Bedienleiste lädt die Datei — vorher keine Anfrage. Das Startbild (`poster`) ist beim Baustein das Feld `vorschau`, beim Kopfbereich das Bild; die Textalternative ist `aria-label` (beim Baustein der Titel). Unter dem Video steht ein Ersatzlink „als Datei öffnen“ (du/Sie), falls der Browser das Video nicht abspielt.
- **Neue Klasse `lp-video-datei`** (seit 3.62.0): das `<video>`-Element füllt den 16:9-Rahmen (`.lp-video-rahmen`, derselbe wie beim YouTube-Weg), `object-fit: contain` — das Video wird nie abgeschnitten (ein 3:2-Startbild zeigt dadurch Balken); eigener Fokusring (`:focus-visible`, nur Token `--focus`). Sonst nur Klassen, die es schon gibt (`lp-video-rahmen`, `lp-video-link`, `lp-hero-medien`). `lp.js` bleibt unverändert.
- **Katalog: drei allgemeine Regeln und ein Feldtyp.** `pflicht_wenn` (Feld ist Pflicht, wenn ein anderes Feld einen Wert hat), `nur_wenn` (Feld gibt es nur bei diesem Wert) und `nicht_mit` (Feld schließt ein anderes aus); ein Feld ohne Angabe gilt mit seinem `standard`. Neuer Feldtyp `videodatei` (prüft den Pfad und die Datei über `Videodatei::fehler()`). `anbieter` heißt jetzt `youtube` oder `datei` (Standard `youtube`, nicht mehr Pflicht), `kennung` ist nur noch Pflicht, wenn `anbieter` `youtube` ist. Der Kopfbereich schließt `video_kennung` und `video_datei` gegenseitig aus. Die Werte `datei` und das Feld `video_datei` gibt es erst ab Marke 3.62.0. `lp/SKILL.md` zeigt die Bedingungen in der Feldtabelle („wenn …“, „nur wenn …“, „nicht zusammen mit …“, „Standard …“).
- **`lp/src/Videodatei.php` (neu):** eine einzige Prüfung (Muster, Link, vorhanden, Größe, MP4-Kopf) für den Prüfer und — beim Bauen noch einmal — für den Kontext, damit keine Datei am Prüfer vorbeiläuft. Fehler tragen einen Kundentext („Das Video ist zu groß (41,0 MB, erlaubt sind 40 MB).“, „Die Datei ist kein MP4-Video.“ …).
- **Prüfer:** Im Seitenordner ist der Ordner `vid/` erlaubt; eine Videodatei, die der Bauplan nicht nennt, ist sperrend („Im Videoordner der Seite liegt eine Datei, die die Seite nicht verwendet — bitte entfernen.“), wie bei `img/`. Ein Link auf einen gültigen `vid/`-Pfad im Text ist erlaubt. Neue sperrende Regeln für die gebaute Seite: ein `<video>` mit `autoplay`, `loop` oder `muted`, ein `<video>` ohne Bedienleiste, ein Startbild von fremder Quelle oder nicht als WebP oder über 400 KB.
- **Musterbuch:** Probedatei `lp/musterbuch/vid/eigen-0a1b2c3d4e5f6071.mp4` (128×72, 2 s, 3720 Byte) und zwei Zusatz-Fixtures `hero--bild-rechts--video-datei` und `video--breit--datei` (Name `<Baustein>--<Variante>--<Zusatz>`); `ci/musterbuch-bauen.php` kopiert die Probedateien aus dem Bauplan in jede Musterseite. Die YouTube-Fixtures bleiben unverändert.
- Tests: `herovideodatei` (VD01–VD10: Katalog, Muster, Magic Bytes, Größe, Link, Feldregeln, HTML ohne Autoplay, Prüferregeln, du/Sie, CSS nur Tokens, Skill-Text), `katalog` kennt den Feldtyp, `musterbuch` kennt Zusatz-Fixtures, `ci/browser.js` (Video-Datei bei 1440 und 390 px: Startbild, Bedienleiste, kein waagrechtes Scrollen, kein Autoplay, keine Anfrage vor dem Start).

### Changed
- `Kontext::bild()` ist in `bildDaten()` (privat) und die Ausgabe geteilt, damit Kopfbereich und Video dasselbe Startbild nutzen; das HTML des Bausteins `video` mit `anbieter` `youtube` bleibt Byte für Byte gleich.
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`), bis sie neu gebaut werden. Seiten ohne Videodatei bauen unverändert.
- **Offen (nicht Teil dieser Version):** Hochladen, Umrechnen, Auslieferung und der Livegang der Videodatei (Etappen 2–4) — das Kit prüft und baut nur. Der Rechtstext der Seite wird hier nicht geändert; ein Satz dafür steht im Bericht.

## [3.61.0] — 2026-10-29

### Added
- **Der Kopfbereich kann ein YouTube-Video zeigen** (Anlass: Martin, 29.10.2026, „ich möchte alternativ zum Bild in der Landingpage auch ein Video wählen können“ — „Ja, YouTube“). Neues freiwilliges Feld `video_kennung` („YouTube-Video (Kennung)“, die 11 Zeichen aus der Adresse, Muster `^[A-Za-z0-9_-]{11}\z`) im Baustein `hero`, nur bei der Variante `bild-rechts` und nur zusammen mit dem Bild. Das Bild bleibt als **Startbild mit Play-Knopf** stehen; erst der Klick lädt das Video von `youtube-nocookie.com` — derselbe Zwei-Klick-Weg wie beim Baustein `video`: vorher kein iframe und keine Anfrage an YouTube, ohne JavaScript bleibt der Link „auf YouTube ansehen“ mit dem Hinweis darüber.
- **Startbild im 16:9-Rahmen:** Das Video sitzt in dem Rahmen des Bausteins `video` (`.lp-video-rahmen`, 16:9, nie abgeschnitten, auch bei 390 px); das Startbild füllt ihn aus der Mitte (ein 3:2-Bild verliert oben und unten etwas). Neue Klasse `lp-hero-medien` (seit 3.61.0): ordnet Rahmen und Hinweis untereinander und lässt die Rasterspalte schrumpfen (`min-width: 0`). Sonst nur Klassen, Tokens und der Handler, die es schon gibt (`lp-video-start`, `lp-video-bild`, `lp-video-link`, `lp.js`) — keine zweite Kopie.
- **Prüfer:** `Schema` kennt für Felder die Einschränkung `nur_bei` (Varianten): `video_kennung` bei `bild-hinten` oder `schlicht` ist sperrend („… gibt es nur bei der Darstellung „bild-rechts““), ebenso ein falsches Format (auch eine ganze Adresse oder ein Zeilenumbruch am Ende — `\z` statt `$`) und ein Video ohne Bild (das Bild ist bei `bild-rechts` Pflicht). Die Kennung gilt für die Sperrliste nicht als Text. Katalog-Felder tragen außerdem ein `seit`; `lp/SKILL.md` zeigt `nur bei …` und `seit …` in der Feldtabelle.
- Tests: `herovideo` (97 Prüfungen: Katalog, Format, Variantenregel (auch im Baustein allein, am Prüfer vorbei), HTML mit und ohne Video, du/Sie, Sperrliste, CSS nur Tokens, kein Inline-Style, ein einziger Handler), `ci/browser.js` (Kopfbereich-Video bei 1440 und 390 px: vor dem Klick keine Anfrage, 16:9, Play-Zeichen, per Tastatur, nach dem Klick nur `youtube-nocookie`, ohne JavaScript bleibt der Link). Das Musterbuch `hero--bild-rechts` zeigt das Video.

### Changed
- `Kontext::videoStart()` (neu) schreibt Rahmen, Startbild-Knopf und Ersatzlink für den Baustein `video` und den Kopfbereich gemeinsam; der Baustein `video` bleibt Byte für Byte gleich (Musterbuch unverändert bis auf den Stempel von `lp.css`).
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`), bis sie neu gebaut werden. Das Feld gibt es erst ab Marke 3.61.0; Seiten ohne `video_kennung` bauen unverändert.
- **Offen (nicht geändert):** Die `.htaccess` des Hauptordners erlaubt als `frame-src` nur `www.google.com` und `maps.google.com`, nicht `www.youtube-nocookie.com` (gilt für den Baustein `video` genauso). Die `.htaccess` des Sammelordners (`lp/src/Sammelordner.php`) setzt keine Content-Security-Policy; ob die ausgelieferten Seiten eine aus anderer Quelle bekommen, ist hier nicht geprüft.
- Der Baustein `video` prüft seine Kennung weiter mit `$` (ein angehängter Zeilenumbruch fiele durch); das neue Feld nutzt `\z`.

## [3.60.0] — 2026-10-29

### Added
- **Newsletter-Anmeldung als fester Baustein für Webseiten** (Anlass: Martin, 29.10.2026, „… soll das entsprechend als fester Bestandteil über Sprache eingebunden werden können“). `modules/newsletter.js` ist ein echter Anmelde-Baustein statt des Platzhalters: Eine Seite trägt `modules: ["newsletter"]` und `newsletter: { liste: "…" }` in `SITE_CONFIG` ein, der Baustein setzt den Abschnitt (Sprungmarke `#anmeldung`) selbst direkt über den Fuß. Optional: `titel`, `einleitung`, `tag`, `einwilligung`, `knopf`, `danke`, `fehler`, `datenschutz`.
- **Gleicher Weg wie die Landingpage:** normaler Formular-POST an `https://panel.ssi.at/lp/anmelden` (Vorname Pflicht, Nachname freiwillig, E-Mail, Einwilligungs-Häkchen nie vorangehakt, Honigtopf, verstecktes `liste` und `einwilligung_kurz` = erste 12 Hex-Zeichen von SHA-256 des Einwilligungstexts). Kein `fetch`, keine eigene API-Adresse, keine Nummern von Gruppe oder Absender — die stehen im Panel bei der Liste.
- **Rückkehr vom Panel:** `?anmeldung=ok|fehler` zeigt eine Meldung (Live-Region, Fokus darauf); `ok` blendet die Felder aus, `fehler` lässt sie stehen; Parameter und Sprungmarke verschwinden aus der Adresse. Beide Meldungen tragen „Falls Sie schon angemeldet waren, bekommen Sie keine neue E-Mail.“ — der Vertrag nach außen kennt nur ok und fehler.
- **Barrierefrei:** Labels zu jedem Feld, Fehlertexte am Feld (`aria-invalid`, `aria-describedby`), Fokus auf das erste Fehlerfeld, sichtbarer Fokusring, Kontrast mindestens 4,5:1 hell und dunkel, ab 390 px einspaltig.
- **`modules/newsletter.css`** (neu, vom Baustein selbst geladen): nur Tokens, keine Inline-Stile. Neue Klassen, alle mit Präfix `newsletter-`: `newsletter`, `newsletter-karte`, `newsletter-felder`, `newsletter-einwilligung`, `newsletter-meldung` (`--ok`, `--fehler`), `newsletter-nachsatz`. Es gibt keine neue `lp-`-Klasse.
- **`pages/_newsletter.html`** (neu): Referenz für die Webseiten-Werkstatt (Einbau, Schlüssel, Panel-Hinweis, Datenschutz-Abschnitt, Content-Security-Policy: `form-action` muss `https://panel.ssi.at` erlauben).
- Tests: `newsletter` (Quelltext-Verträge, 58 Prüfungen), `ci/browser-newsletter.js` (Verhalten im Browser auf `tests/fixtures/newsletter-seite.html`, 81 Prüfungen, kein echter Aufruf des Panels), `neutral` erlaubt die eigene Adresse `panel.ssi.at`.
- Grenzen: Der Baustein braucht JavaScript und https (WebCrypto für die Kurzsumme; sonst bleibt er aus, statt ein totes Formular zu zeigen). Das Panel nimmt Namen nur mit Buchstaben, Leerzeichen, Bindestrich und Punkt an — ein Apostroph führt zu „fehler“. Ändert sich der Einwilligungstext, muss die Liste im Panel neu eingetragen werden. Kein Eingriff in `base.css`, `shared.js`, Presets, `api/`.

## [3.59.0] — 2026-10-28

### Added
- **Der Titel des Kopfbereichs passt seine Schriftgröße der Textmenge an** (Anlass: Martin, 28.10.2026, „Wenn der User in den Titel mehr reinschreibt, dann soll die Textgröße automatisch etwas kleiner werden, damit der Text sich ausgeht. Dynamische Textgrößenveränderung je nach Textmenge“). Vier Stufen nach Zeichenzahl (Zeichen, nicht Bytes; Leerraum am Rand zählt nicht): bis 36 Zeichen Stufe 0 (Normalgröße, genau wie bisher), 37–52 Stufe 1, 53–68 Stufe 2, ab 69 Stufe 3. Die Regeln stehen in `lp/lp.css` (`.lp-hero-titel[data-lp-groesse="1"]` bis `"3"`): `max(var(--fs-xl), calc(var(--fs-hero) * 0.86 | 0.73 | 0.62))`, dazu eine Zeilenhöhe von 1,12 | 1,15 | 1,2 — nur Tokens, deshalb gilt es in jeder Schriftvorgabe und auf dem Handy mit (die Untergrenze `--fs-xl` ist dort 25 px). Gemessen (Testprofil, Kopfbereich bild-rechts, Titel mit 78 Zeichen aus echten Wörtern): 3 statt 4 Zeilen bei 1440 px, 3 statt 5 bei 390 px.
- **Ohne Skript sofort richtig:** `lp/bausteine/hero.php` schreibt die Stufe beim Bau ins HTML (`data-lp-groesse` am `<h1>`, berechnet von `Kontext::schriftStufe()` mit `mb_strlen`) — die Seite stimmt auch ohne JavaScript und ohne Flackern. Dazu `data-lp-stufen="36 52 68"`: `Kontext::TITEL_STUFEN` ist die einzige Liste der Schwellen.
- **Live beim Tippen im Bild:** `lp/lp.js` zieht dieselbe Regel nach, wenn sich der Text eines Titels ändert (`MutationObserver` auf `[data-lp-stufen]`; sieht Tippen, Einfügen und das Zurücksetzen mit Escape gleichermaßen). Es liest die Schwellen aus `data-lp-stufen`, hat also keine zweite Liste. Das Panel braucht dafür keine Änderung: Das Skript im Rahmen macht den `<h1>` selbst bearbeitbar, und `lp.js` läuft in der Vorschau ohnehin mit.
- Keine neue `lp-`-Klasse (die Stufen hängen an Attributen), kein Eingriff in `base.css`, Presets, `pages/`, `api/`. Tests: `titelgroesse` (Stufen bei 20/45/80/140 Zeichen, Umlaute und Emoji als ein Zeichen, HTML ohne Inline-Style, CSS nur mit Tokens, keine zweite Schwellenliste in `lp.js`) und `ci/browser.js` (gemessene Schriftgröße nimmt ab, bleibt über `--fs-xl`, kein waagrechter Überlauf bei 1440/1024/390 px, hell und dunkel; Größe ändert sich beim Tippen ohne Neuladen).
- **Nach dem Sprung zum Formular steht der Cursor im ersten Feld** (Anlass: Martin, 28.10.2026, „Wenn ich oben auf den Button klicke, dann springe ich herunter zum Formular. Dann sollte der Cursor gleich im ersten Eingabefeld springen, also Focus standardmäßig. Damit erspart sich der User einen Klick.“). `lp/lp.js`: Ein Klick auf einen Knopf oder Link mit Anker (`a[href^="#"]`), dessen Ziel das Formular ist (`#anmeldung`), setzt den Fokus auf das erste sichtbare, bedienbare Eingabefeld — erst wenn der Sprung steht (das sanfte Scrollen wird abgewartet, bei „weniger Bewegung“ gleich) und ohne selbst zu scrollen (`focus({ preventScroll: true })`). Nur nach diesem Klick: nicht beim Laden, nicht bei `#anmeldung` in der Adresse, nicht nach einer Rückmeldung (`?anmeldung=…`; dort fokussiert weiter die Meldung). Enter auf dem Knopf wirkt wie ein Klick; Klick mit Strg, Cmd, Umschalt oder Alt, Mittelklick, ein im Bearbeiten-Modus des Panels abgefangener Klick (`defaultPrevented`) und ein Link zu einem Ziel ohne Formular tun nichts; wer währenddessen schon selbst ein Feld gewählt hat, behält es. Der Honigtopf (`.form-hp`) sowie gesperrte und ausgeblendete Felder (Fieldset gesperrt, Felder nach der Rückmeldung weg) sind nie das erste Feld; ohne bedienbares Feld passiert nichts. Beschriftung (`<label for>`) und der Fokusring (`:focus-visible`, `base.css`) waren schon da.
- **Die Statistik zählt diesen Fokus nicht:** `formular` (Beginn des Ausfüllens) meldet jetzt der erste Fokus durch den Besucher selbst, das erste Tippen oder das erste Anklicken im Formular (`focusin`, `input`, `click`; auch ins schon aktive Feld) — der Fokus nach dem Sprung ist über die Marke `selbstFokus` ausgenommen, der Klick auf den Knopf zählt nicht, und wer nur springt und wieder geht, ergibt `aufruf` ohne `formular`. Neu gegenüber 3.58.0 ist, dass Tippen und Anklicken des ohnehin schon aktiven Feldes zählen (vorher nur ein neuer Fokus). Vertrag mit dem Panel unverändert: gleiche Ereignisse, je Besuch einmal.
- **Grenzen:** Auf dem Handy öffnet der Fokus die Bildschirmtastatur (gewollt, das spart den Tipp); ob sie das Feld verdeckt, lässt sich nur auf einem echten Gerät sehen. Safari auf iOS setzt den Fokus nach dem Warten unter Umständen ohne Tastatur, weil er nicht mehr direkt aus dem Tipp kommt. Tests: `formularfokus` (Regeln im Skript, kein `autofocus` in den Bausteinen) und `ci/browser.js` (drei Kopfbereiche bei 1440 und 390 px: Cursor im ersten Feld, Feld im Bild, Fokusring, Fokus erst nach dem Sprung; „weniger Bewegung“; Enter; kein Fokus beim Laden, mit `#anmeldung`, nach `?anmeldung=fehler|ok`; Honigtopf und Attrappen vor dem ersten Feld; abgefangener Klick; Link ohne Formularziel; Statistik: Tippen, Anklicken und Tab ergeben je genau ein `formular`, der Sprung keins).

### Changed
- **Die Dachzeile darf zwei Zeilen füllen** (Anlass: Martin, 28.10.2026, „… auch zweizeilig möglich sein. Wenn der User mehr schreibt, kann es auch zu einem Zeilenumbruch kommen“ und „Grenzung etwas anheben, dass eine zweite Zeile volllaufen kann“; „Achte Zeile“ ist als Dachzeile gedeutet). Die Grenze steigt von 60 auf **100 Zeichen** (`lp/bausteine.json`, Feld `dachzeile`). Messung bei 1440 px in der Textspalte des Kopfbereichs mit Bild (587 px): Eine Zeile fasst Ø 54,5 Großbuchstaben-Zeichen, zwei Zeilen Ø 108,8 (vier Beispieltexte, 104–112); im schmalsten Kopfbereich (Bild dahinter, 560 px) Ø 103,5. 100 ist die glatte Zahl, mit der auch dort zwei Zeilen reichen; mit 110 liefen zwei der vier Beispiele in eine dritte. Auf dem Handy (390 px) fasst eine Zeile nur etwa 29–34 Zeichen: 100 Zeichen brauchen dort drei bis vier Zeilen.
- `.lp-hero-dachzeile`: `text-wrap: balance` (kein einzelnes Wort allein in der zweiten Zeile) und `line-height: 1.4` (vorher geerbt) — auch eine einzeilige Dachzeile ist dadurch ein paar Pixel niedriger. Schriftgröße, Buchstabenabstand und Abstand zum Titel bleiben.
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`), bis sie neu gebaut werden; erst dann wirken Stufen und die neue Dachzeilen-Grenze. Das Panel liest die Grenze aus dem Katalog der Marke einer Seite (`config/landingpage-vorlagen.php` nennt keine eigene): Es zieht mit, sobald eine Seite auf diese Marke gehoben ist.

### Fixed
- **Der Link „Zum Inhalt springen“ setzt den Cursor nicht mehr ins Formular** (Prüfer-Fund vor dem Festschreiben, WCAG 2.4.1 „Bereiche umgehen“): Der Sprung-Fokus fragte erst `ziel.closest(…)` und dann `ziel.querySelector('form.lp-formular')` auf JEDES Ziel — und `<main id="inhalt">`, wohin der Link des Seitenrahmens zeigt, enthält das Formular. Wer per Tastatur oder Screenreader den Seitenkopf überspringen wollte, landete im Vornamen-Feld (und der Screenreader las das Feld statt des Inhalts). Jetzt zählt nur der Anmeldeabschnitt selbst als Ziel (`ziel.matches('.lp-anmeldung')`; der Abschnitt trägt `id="anmeldung"`), nicht mehr jeder Vorfahre des Formulars und kein Aufstieg aus dem Formular heraus. Die Knöpfe zur Anmeldung (Kopf, Abschluss) wirken unverändert. Tests: Browser (Enter und `.click()` auf den Skip-Link, Link auf den Kopfabschnitt, Anker auf ein Feld im Formular, der Knopf wirkt danach weiter), `formularfokus` FF01 (Regel im Quelltext).
- **Randleerraum im Titel in PHP und JS gleich:** `Kontext::schriftStufe()` zog nur ASCII-Leerraum ab, `String.trim()` in `lp.js` zieht auch geschütztes Leerzeichen, ideographisches Leerzeichen, Geviert und Byte-Order-Mark ab — wer einen solchen Rand am Titel hatte, sah die Stufe beim ersten Tippen im Bild springen. Jetzt zieht PHP genau diese Zeichen ab (Unicode-Klasse Zs, Tabulator bis Zeilenumbruch, U+2028/2029, U+FEFF); NEL (U+0085) und das Nullbreiten-Leerzeichen (U+200B) bleiben stehen, wie bei `trim()`. Ungültiges UTF-8 zählt wie bisher mit dem Originaltext. Test: `titelgroesse` TG02.
- **Konfigurator: die `?v=`-Stempel an `css/konfigurator.css` und `js/scanner-client.js`, `js/content-injector.js`, `js/konfigurator.js` standen noch auf 3.58.0** (nur `ENDO_VERSION` war angehoben; ein Browser mit Zwischenspeicher hätte die alten Dateien behalten). Jetzt 3.59.0. Test: `versionen` prüft alle Stempel an `css/` und `js/` gegen VERSION (der alte Test kannte nur die Marke 3.49.3).

## [3.58.0] — 2026-10-28

### Changed
- **Zusammenführung der Marken 3.54.5 und 3.55.0–3.57.0** (kein neues Verhalten, keine neue `lp-`-Klasse; Anlass: beide Zweige gingen von 3.54.4 aus und änderten dieselben Dateien, `lp-fabrik` konnte nur eine Seite übernehmen). Diese Marke enthält: aus 3.54.5 den Zustand „geschlossen“ der Anmeldung (`?anmeldung=fehler&grund=geschlossen` zeigt „Die Anmeldung ist im Moment geschlossen …“ statt des Fehlertexts, ohne Felder und ohne Plätze-Zahl; Klasse `lp-anmeldung-geschlossen`; der längere Fehlertext); aus 3.55.0 die zwei Häkchen (freiwilliges Newsletter-Häkchen nur mit `"newsletter": true` im Bauplan; Klassen `lp-einwilligung--freiwillig`, `lp-freiwillig`); aus 3.56.0 und 3.57.0 den anonymen Statistik-Beacon in `lp/lp.js` (`aufruf`, `formular`, `absenden`, `verlassen`). Das Zusammenspiel: Auf der Rückkehrseite mit „geschlossen“ bleibt es bei „geschlossen“ (auch mit dem zweiten Häkchen im Bauplan, dessen Feld in den ausgeblendeten Feldern steht), und der Beacon sendet dort nichts, weil die Rückkehrseite schon gezählt ist; auf der Seite mit Formular sendet er `aufruf` und beim Verlassen `verlassen`, aber kein `absenden`, wenn nichts abgesendet wurde. In `ci/browser.js` blieb der Hilfsparameter `umschreiben` (3.56.0); der gleichwertige `umbau` aus 3.54.5 entfällt. Neuer Test `zusammenspiel` (Quelltext von `lp.js` und `anmeldung.php`) und neue Browserfälle für „geschlossen“ mit zweitem Häkchen und Beacon. Das Musterbuch und `lp/SKILL.md`/`lp/werkstatt.md` sind neu gebaut, nicht von Hand gemischt.
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`), bis sie neu gebaut werden; Seiten der Marken 3.54.5 bis 3.57.0 sind einzeln unverändert gültig.

## [3.57.0] — 2026-10-27

### Added
- **Statistik: Verweildauer und Scrolltiefe beim Verlassen** (`lp/lp.js`, im vorhandenen Beacon-Block von 3.56.0; Anlass: Martin, 27.10.2026, „A + B als Schalter je Seite“, Nachtrag 1 zum Statistik-Vertrag; Gegenstück im Panel: Annahme von `art: "verlassen"`). Beim ersten `pagehide` oder Verstecken des Tabs (`visibilitychange` → `hidden`) geht **einmal je Seitenaufruf** eine Meldung `art: "verlassen"` mit `dauer` (ganze Sekunden SICHTBARER Zeit, 0–3600) und `tiefe` (weitester unterer Fensterrand in Prozent der Seitenhöhe, auf 0 | 25 | 50 | 75 | 100 gerundet) an dieselbe Adresse hinaus: `sendBeacon`, `text/plain`, derselbe Rahmen (`v: 1`, `liste`, `pfad`, `ref`, `utm`, `breite`). `v` bleibt 1 (additiv).
- **Sichtbare Zeit, keine Wanduhr:** Die Uhr (`performance.now()`) beginnt, wenn die Seite zum ersten Mal sichtbar ist — derselbe Moment wie `aufruf`. Was ein Tab im Hintergrund oder beim Vorab-Laden verstreicht, zählt nicht. Eine Seite, die nie sichtbar war, und die Rückkehrseite einer Anmeldung (`?anmeldung=…`, kein `aufruf`) senden auch kein `verlassen`. Rückkehr aus dem Zurück-Zwischenspeicher (`pageshow persisted`) zählt wie bei `aufruf` nicht als neuer Seitenaufruf.
- **Grenzen, die man wissen muss:** Gesendet wird beim ERSTEN Verstecken. Wer den Tab nur kurz wechselt, beendet damit die Messung dieses Aufrufs (die Zeit danach fehlt) — das ist der Preis dafür, dass die Meldung auf dem Handy überhaupt ankommt (dort ist das Verstecken oft das letzte Ereignis). Eine Seite, die ganz ins Fenster passt, gilt als bis unten gesehen (`tiefe` 100).
- **Bremst nichts:** Der Scroll-Hörer ist passiv, Scroll-Ereignisse kommen höchstens einmal je Bildwechsel, und im Hörer wird nur die Position gelesen (keine Abfrage der Seitenhöhe); die Seitenhöhe wird einmal beim Verlassen gelesen. Alle Regeln aus 3.56.0 gelten unverändert: kein Cookie, kein Web-Speicher, „Do Not Track“/„Global Privacy Control“ und `data-lp-statistik="aus"` senden nichts, Seiten ohne Anmeldeformular senden nichts, alle Fehler werden verschluckt, nichts verzögert Absenden oder Verlassen.
- Keine neue `lp-`-Klasse, keine neue Einstellung, kein Eingriff in `base.css`, Presets, `pages/`, `api/`. Tests: `angebot` (Quelltext: Art, Ereignisse, passiver Hörer, Obergrenze, keine Wanduhr) und `ci/browser.js` (Form und Rahmen, genau eine Meldung bei `pagehide` + Verstecken + echter Navigation, Sichtzeit statt Wanduhr mit gefälschter Uhr und Tab-Wechsel, Obergrenze 3600, Scrolltiefe 0 → 100 mit Zurückscrollen, passiver Hörer ohne Höhenabfrage beim Scrollen, DNT/GPC/`aus` und Rückkehrseite ohne Meldung, kein Cookie/Web-Speicher mit Spion). Musterbuch und Skill neu erzeugt.
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`) und messen Dauer und Tiefe erst nach einem Neubau mit diesem Stand. Der Datenschutz-Satz aus 3.56.0 („anonym, ohne Cookies, ohne Speicherung Ihrer IP-Adresse“) bleibt wahr: Dauer und Scrolltiefe sind keine Kennung und werden nirgends auf dem Endgerät gespeichert.

## [3.56.0] — 2026-10-27

### Added
- **Statistik der Landingpages: der Beacon in `lp/lp.js`** (Anlass: Martin, 27.10.2026, Statistik für die Landingpages ohne Cookies; Gegenstück im Panel: Annahme `POST /lp/treffer` und Tab „Statistik“). Ein kleiner abgegrenzter Block am Ende von `lp.js` meldet mit `navigator.sendBeacon` (Inhaltstyp `text/plain`, also eine einfache Anfrage ohne Preflight) drei Ereignisse: `aufruf` (einmal je Seitenaufruf, sobald die Seite sichtbar ist — bei Vorab-Laden erst dann), `formular` (einmal beim ersten Fokus in einem Feld des Anmeldeformulars; das Lockfeld zählt nicht) und `absenden` (einmal, nachdem die Prüfung der Seite das Absenden durchgelassen hat; das Senden selbst wird weder verzögert noch verändert).
- **Anonym by design:** kein Cookie, kein `localStorage`/`sessionStorage`/IndexedDB (die Einmal-Sperren sind Variablen der Seite), keine Kennung des Besuchers. Gesendet werden nur Kennung der Anmeldeliste (wie das Formular sie mitschickt), Pfad, Host des Verweisers (nie Pfad oder Anfrage; der eigene Host zählt als „direkt“), `utm_source`/`utm_medium`/`utm_campaign` (auf 60 Zeichen gekürzt, nur `A–Z a–z 0–9 Leerzeichen _ . -`) und die Fensterbreite — zusammen weit unter 1 KB, jedes Feld unter 400 Zeichen.
- **Adresse und Verzicht ohne neue Einstellung:** Die Adresse folgt dem Formularziel der Seite (`…/lp/anmelden` → `…/lp/treffer`, gleicher Host). Seiten ohne Anmeldeformular oder ohne Formularziel senden nichts. „Do Not Track“, „Global Privacy Control“ und `data-lp-statistik="aus"` am `<body>` schalten die Messung ab. Jeder Fehler wird verschluckt: ein werfender `sendBeacon` stört das Absenden nicht. Die Rückkehrseite einer Anmeldung (`?anmeldung=…`) sendet keinen zweiten `aufruf`.
- Keine neue `lp-`-Klasse, keine neue Einstellung im Profil, kein Eingriff in `base.css`, Presets, `pages/`, `api/`. Tests: `angebot` (lp.js: Beacon, Verzicht, kein Speicherzugriff) und `ci/browser.js` (Doppelgänger für `/lp/treffer`: Reihenfolge und Einmal-Sperren, Felder und Größe, UTM, Verweiser nur als Host, Vorab-Laden, DNT/GPC/Abmeldung, Seite ohne Formular, werfender `sendBeacon`, Spione für Cookies und Web-Speicher). `lp/SKILL.md` neu erzeugt, Musterbuch neu gebaut.
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`) und messen erst nach einem Neubau mit diesem Stand. Die Datenschutzerklärung steht im Profil des Kunden (`rechtliches/datenschutz.txt`), nicht im Baukasten: Der Satz „Wir zählen Aufrufe dieser Seite anonym — ohne Cookies und ohne Speicherung Ihrer IP-Adresse.“ gehört dort hinein (Vorschlag; den Wortlaut vorher mit der Gegenstelle abgleichen — auch ein Webserver-Protokoll führt Adressen).

## [3.55.0] — 2026-10-20

### Added
- **Anmeldung: zwei Häkchen statt eines** (`lp/bausteine/anmeldung.php`, `lp/src/Profil.php`, `lp/src/Pruefer.php`, `lp/bausteine.json`, `lp/lp.css`; Anlass: Martin, 19./20.10.2026: „zwei Häkchen: eines für den Newsletter und das andere ohne Newsletter“ — bisher war der Newsletter Bedingung für die Anmeldung, Kopplungsverbot Art. 7 Abs. 4 DSGVO). Das Pflicht-Häkchen `einwilligung` (Text `einwilligung` des Profils, wie bisher `required`, nie vorangehakt) deckt nur noch Zugangslink und Erinnerung. Neu darunter das **freiwillige** Häkchen `newsletter` (Wert `ja`, nie `required`, nie vorangehakt, im Label das Wort „(freiwillig)“ — nicht nur eine Farbe) mit eigenem Wortlaut: `einwilligung_newsletter` des Profils (neues, freiwilliges Profilfeld, 20–600 Zeichen), sonst der Standard `Profil::NEWSLETTER_STANDARD` „Ja, ich möchte zusätzlich Neuigkeiten von <Name der Marke> per E-Mail bekommen. Jederzeit abbestellbar.“ (`Profil::newsletterText`). Die Kurzsumme dieses Wortlauts (erste 12 Hex-Zeichen von sha256) geht als verstecktes Feld `newsletter_kurz` mit — das Panel legt für den Newsletter einen eigenen Nachweis mit eigenem Wortlaut an.
- **Nur mit Ziel:** Das zweite Häkchen steht nur, wenn der Bauplan in der Anmeldung `"newsletter": true` trägt (neues Feld `newsletter`, `janein`, fehlt = kein Häkchen). Das setzt das Panel beim Bau, wenn für die Seite eine allgemeine Newsletter-Gruppe gewählt ist — kein Häkchen ohne Ziel. Ohne das Feld ist das Formular Byte für Byte wie in 3.54.4 (gleiche Felder `einwilligung`, `einwilligung_kurz`); ältere Weiterleitungsstellen verstehen es weiter.
- **Prüfer:** Ein Newsletter-Häkchen mit `required` oder `checked` oder ohne `newsletter_kurz` sperrt (`Newsletter-Häkchen als Pflicht`, `… vorangehakt`, `newsletter_kurz fehlt`). Die Pflicht-Einwilligung wird weiter wie bisher geprüft.
- Neue Klassen: `lp-einwilligung--freiwillig` (Hülle des freiwilligen Häkchens), `lp-freiwillig` (das Wort „(freiwillig)“, gedämpft, ohne Umbruch). Vertrag an die Weiterleitungsstelle: zusätzlich zu den bisherigen Feldern `newsletter=ja` (nur wenn angehakt) und `newsletter_kurz` (immer, wenn das Häkchen da ist).
- Musterbuch `anmeldung--karte` zeigt beide Häkchen (Testprofil mit `einwilligung_newsletter`), `anmeldung--breit` weiter nur eines; `lp/SKILL.md` und `lp/werkstatt.md` neu erzeugt. Tests: `bausteine` (Markup, Reihenfolge, Kurzsummen, Standardwortlaut, Sie-Form, `false`), `pruefen` (vier Sperren), `profil` (Feldregeln, `newsletterText`), `schema` (`newsletter` nur ja/nein); Browsertest `ci/browser.js`: beide Häkchen bei 360/390/1280 px sichtbar und bedienbar, Absenden nur mit Häkchen 1 (Newsletter allein genügt nicht), Newsletter nie `aria-invalid`, per Tab und Leertaste erreichbar, Kontrast hell und dunkel, ohne `newsletter` nur ein Häkchen.
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`) und damit das alte Formular mit einem Häkchen, bis sie neu gebaut werden. Der Wortlaut der Pflicht-Einwilligung steht im Profil des Kunden (`einwilligung`) — dort muss „und Neuigkeiten“ heraus, damit das Pflicht-Häkchen wirklich nur Zugangslink und Erinnerung deckt.

## [3.54.5] — 2026-10-27

### Changed
- **Anmeldung: nach dem Anmeldeschluss steht „geschlossen“ statt „prüfe deine Angaben“** (`lp/bausteine/anmeldung.php`, `lp/lp.js`, `lp/lp.css`; Anlass: Martin, 27.10.2026 — eine Seite meldete nach Ablauf der Anmeldefrist „Das hat leider nicht geklappt. Bitte prüfe deine Angaben …“, obwohl die Angaben stimmten). Die Weiterleitungsstelle hängt bei abgelaufener Frist `&grund=geschlossen` an den Rücksprung (`?anmeldung=fehler&grund=geschlossen#anmeldung`; `anmeldung=fehler` bleibt, damit ältere Seiten weiter den Fehlertext zeigen). Neu ist ein versteckter Absatz neben „ausgebucht“: „Die Anmeldung ist im Moment geschlossen. Das liegt nicht an deinen Angaben. Bitte melde dich direkt bei uns.“ (Sie-Form über die Anrede des Profils). `lp.js` zeigt ihn und fokussiert ihn, blendet die Felder aus (wie bei „voll“), blendet keine Plätze-Zahl ein und entfernt `anmeldung` und `grund` aus der Adresse. Nur der eine Wert `geschlossen` wirkt; jeder andere `grund`-Wert, und `?anmeldung=geschlossen` allein, ändert nichts. Fehlt der Absatz (Seite aus einer älteren Marke), bleibt es beim bisherigen Fehlertext.
- Neue Klasse: `lp-anmeldung-geschlossen` (gleiche Optik wie `lp-anmeldung-voll`: dieselbe CSS-Regel, kein neuer Stil, Farben aus `--primary`/`--heading` wie bisher — Paar schon in der Kontrast-Matrix).
- Der Fehlertext „Das hat leider nicht geklappt …“ bekommt den Zusatz „Klappt es wieder nicht, melde dich bitte direkt bei uns.“ (Sie: „… melden Sie sich bitte direkt bei uns.“) — für alle anderen Fehler, bei denen es der Besucher noch einmal versuchen soll.
- Dazu im Panel: Rücksprung mit `grund=geschlossen` ab rc1276 (Zweig `lp/geschlossen`). Das Musterbuch ist neu gebaut; Tests `bausteine`/`angebot` prüfen Wortlaut und Markup, `ci/browser.js` das Verhalten (geschlossen, anderer `grund`-Wert, Seite ohne den Absatz).
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`) und damit den alten Fehlertext, bis sie neu gebaut werden.

## [3.54.4] — 2026-10-19

### Changed
- **Anmeldung: die Danke-Meldung ist besser formatiert** (`lp/lp.css`, `lp/bausteine/anmeldung.php`; Anlass: Martin, 19.10.2026, Bildschirmfoto der Meldung nach der Anmeldung: „auch hier bitte, besser formatieren“). Vorher standen Dank und Zusatzsatz („Falls du schon angemeldet warst …“) als ein fetter Block im umrandeten Kasten, und „E-Mail“ brach am Bindestrich um („E-“ am Zeilenende). Jetzt: ein runder Haken in der Hauptfarbe (CSS-Zeichen, für Vorleseprogramme stumm), daneben der Dank in größerer Schrift und der Zusatzsatz klein und normal darunter, der Kasten in der Akzentfarbe (`--lp-akzent`) mit Rand in der Hauptfarbe. „E-Mail“ bleibt zusammen. Die Meldung bleibt ein `<p>` mit `role="status"` (Fokus und Ablauf in `lp.js` unverändert); Text und Reihenfolge sind gleich.
- Neue Klassen: `lp-anmeldung-danke-text`, `lp-anmeldung-danke-nachsatz` (die zwei Sätze der Meldung) und `lp-ohne-umbruch` (hält „E-Mail“ zusammen).
- Kontrast: `--heading`/`--text` auf `--lp-akzent` und `--text-on-primary` auf `--primary` stehen schon in der Farbpaar-Matrix des Katalogs — kein neues Paar.
- Das Musterbuch ist neu gebaut; Test `danke` prüft Markup und Regeln (auch: `display: grid` nur mit `:not([hidden])` — der Browsertest hatte gezeigt, dass die Meldung sonst schon beim Laden sichtbar war). Der Browsertest `ci/browser.js` misst den Kontrast jetzt an den zwei Spannen (391 Prüfungen grün).
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`) und damit die alte Meldung, bis sie neu gebaut werden.

## [3.54.3] — 2026-10-19

### Changed
- **Landingpages: auch am Computer kompaktere Abstände** (`lp/lp.css`; Anlass: Martin, 19.10.2026, Bildschirmfoto am Computer zur Seite „Der Weg zum gesunden Pferd“: „auch hier die Abstände entsprechend besser“). Ab 48 rem hat jeder Block 3 rem Innenabstand (`--space-2xl`, auch beim Kopfbereich mit Bild dahinter) statt 4 rem — zwischen zwei Blöcken auf gleichem Grund 6 rem statt 8 rem. Unter 48 rem bleibt es bei den 2 rem aus 3.54.2. Gemessen an der MUSTER-Seite: bei 1280 px 2.925 → 2.704 px Höhe, bei 768 px 3.333 → 3.141 px, bei 390 px unverändert gegenüber 3.54.2 (3.017 px).
- Das Musterbuch ist neu gebaut; Test `kompakt` prüft die neuen Werte (21 Prüfungen).
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`) und damit die alten Abstände, bis sie neu gebaut werden.

## [3.54.2] — 2026-10-19

### Changed
- **Landingpages: kompakter auf dem Handy** (`lp/lp.css`, neuer Abschnitt „KOMPAKTER AUF DEM HANDY“ in `@media (max-width: 47.99rem)`; Anlass: Martin, 19.10.2026, Bildschirmfoto einer MUSTER-Seite: „die Abstände sind zu groß“). Unter 48 rem hatte jeder Block 4 rem Innenabstand oben UND unten — zwischen zwei Blöcken auf gleichem Grund 8 rem Leere — und 1,5 rem Raster-Abstand. Jetzt: 2 rem je Block (`--space-xl`, auch beim Kopfbereich mit Bild dahinter), 1 rem im Raster (`--space-md`), 1,5 rem zwischen Text und Bild des Kopfbereichs, die Überschrift behält 0,5 rem Abstand nach unten. Nur Abstandsstufen: die Voreinstellungen compact/spacious skalieren mit. Ab 48 rem ändert sich nichts. Gemessen an der MUSTER-Seite „Der Weg zum gesunden Pferd“: bei 390 px 3.433 → 3.017 px Höhe, bei 360 px 3.493 → 3.077 px, bei 768 px unverändert (3.333 px).
- Das Musterbuch (`musterbuch/`) ist neu gebaut (`php ci/musterbuch-bauen.php`): `es/lp.css` und die Versionszeile im Kopf ändern sich.
- Test `kompakt` (Block unter 48 rem mit genau diesen Werten, Stufen vorhanden, außerhalb des Blocks gilt der alte Wert, Reihenfolge im Stylesheet).
- Bestehende Seiten behalten ihre Marke (Datei `ENDOSKELETON`) und damit die alten Abstände, bis sie neu gebaut werden.

## [3.54.1] — 2026-10-11

### Fixed
- **Prüfer: Lücken aus der unabhängigen Prüfung von 3.54.0 — jetzt in beiden Kopien der Faltung gleich** (das Panel hatte dieselben und bringt dieselben Änderungen in rc1092; `lp/src/TextFaltung.php` und panel `app/Support/TextFaltung.php` sind wieder Token für Token gleich — der Hinweis auf eine Abweichung im Kopf der Datei entfällt):
  - Ein Zalgo-Haufen mit Umlautmarke (`ga` + Marke ¨ + Akzent + `rantiert`) wurde nicht gefunden, wenn davor ein Nullbreitenzeichen, ein weiches Trennzeichen, ein Sternchen oder ein Verwechslungszeichen stand: Ob der Text mehrdeutig ist, wurde am Rohtext entschieden, nicht an dem Text, der verglichen wird. Jetzt auch am Text nach dem Wegräumen von Unsichtbarem, Vollbreit und Verwechslungszeichen (der Füller wird weiter im Rohtext erkannt).
  - Ein Satzende vor einem schließenden Anführungszeichen oder einer Klammer („Das hilft.“ Gegen die Angst“) und das Auslassungszeichen „…“ trennten eine Wendung nicht — Fehlalarm in Zitaten. Zeichenfolgen wie „ .. “ umgingen die Regel „Leerzeichen vor dem Satzzeichen = kein Satzende“.
  - „Kosten – frei wählbar“ (Strich mit Leerzeichen) galt in einem Text mit Preis als „kosten-frei“, weil die Faltung Leerzeichen um Satzzeichen zusammenzieht. `TextFaltung::lesartenOhnePunkte()` (bisher nur für den Satzstrang) ist öffentlich; `Pruefer::preis()` sucht darin.
- **Buchstaben mit Haken, Strich, Tilde, Schwanz …, die Unicode nicht zerlegt, sind für den Leser der Grundbuchstabe:** „Wirkstoƒƒ“, „ɠarantiert“, „ɍisikofrei“, „garanƭiert“, „hɨlft gegen“ (215 Zeichen in der neuen Tabelle `HAKEN`, bisher nur ø đ ħ ł ŧ ǥ), auch „Balken“-Formen wie ʉ („unhackbar“) und ꬳ. Erzeugt aus der Unicode-Datenbank (alle Zeichen „LATIN SMALL|CAPITAL LETTER X WITH …“, „X BAR …“, „BARRED X“ und „LONG S WITH …“ ohne Zerlegung); `tests/fixtures/sperrliste-haken.json` hält alle 222 Paare. Nicht dabei: gedrehte, offene und Kapitälchen-Formen, kyrillisch ө ү қ, ĸ, ɟ, ꬰ. Kein Zeichen ist ein deutscher Buchstabe, keines steht in einer anderen Tabelle.
- **Schmale Leerzeichen (U+2006, U+2009 Schmalspatium, U+200A Haarspatium, U+202F) ZWISCHEN ZWEI BUCHSTABEN** gelten wie der Hangul-Füller in beiden Lesarten (Lücke oder nichts), als eigene Lesart: „hei“ + Haarspatium + „lt“ trifft den kurzen Eintrag „heilt“. Neben Satzzeichen, Ziffern und Währung („z. B.“, „5 €“, „Mo – Fr“, „Kosten – frei wählbar“) bleibt es eine Lücke; die Lesart nimmt nur die schmalen Leerzeichen weg, nie Umlautmarken (NFD-„Blüten“ bleibt „Blüten“). Mehrere schmale Leerzeichen hintereinander sind ein Lauf (zwei Haarspatien sind schmaler als ein Schmalspatium), eine Marke unmittelbar davor oder dahinter stört nicht, und ein Haufen Marken mit Umlautmarke UND ein schmales Leerzeichen im selben Wort werden zusammen gelesen. Bekannte Nebenwirkung, im Test festgehalten: ein schmales Leerzeichen zwischen zwei Wörtern lässt einen KURZEN Eintrag über die Wortgrenze treffen („Ich“ + Schmalspatium + „eilte“ → „heilt“); ein gewöhnliches Leerzeichen nicht. Längere Einträge (ab 8 Zeichen) wurden schon bisher auch über einen Wortabstand gefunden.
- Tests: `faltung` FA12 (B2–B4, auch schließende Zeichen ” ’ » › " ' und „hilft .. gegen“), FA13 (Haken, schmale Leerzeichen, Strich, NFD; Fixture) und `pruefen-sperrliste` (Prüfer: Strich mit Leerzeichen und mit schmalen Leerzeichen, ƒ und ʉ im Text, Haarspatium); gegen die Fassung davor rot, danach grün. Die zweite Fassung der schmalen Leerzeichen und die Balken-Formen gehen auf die unabhängige Prüfung der ersten zurück. Neue Marke 3.54.1 (enthält 3.54.0); Seiten bekommen sie erst beim Neubau.

## [3.54.0] — 2026-10-11

### Added
- **Prüfer: Sperrliste und Grenzwörter gelten über Schreibweisen hinweg.** Bisher verglich der Prüfer nur „`**` weg, weiche Trennzeichen und Nullbreitenzeichen weg, Leerraum zusammen“ und suchte dann den Eintrag. Das ließ sich umgehen, ohne dass es ein Leser merkt: kyrillisches „а“ statt „a“ (und griechische und weitere Zeichen, die genauso aussehen), Vollbreit („ｇarantiert“), mathematische, eingekreiste und hoch- oder tiefgestellte Schriften, Umlaut in NFD (a + kombinierender Punkt), Ligaturen, Akzente und Zierzeichen (Zalgo), unsichtbare Zeichen (auch Hangul-Füller, Braille-Leerzeichen, nicht zugewiesene Zeichen), Buchstabenreihen („g a r a n t i e r t“, „g.a.r…“) und Trenner mitten in einem langen Wort („gar antiert“, „ga-rantiert“); Wendungen („hilft gegen“, „100 % sicher“) auch mit gespreizten Wörtern, Füller statt Leerzeichen und anderem Leerraum. Der Prüfer ist die letzte Schranke vor dem Livegang — und die einzige Prüfung für Texte, die über das Browser-Formular der Assistenten-Schritte kommen —, und er fand das alles nicht.
- **Zwei neue Klassen, eine eigenständige Kopie des Panels (keine Abhängigkeit zum Panel):** `Endo\Lp\TextFaltung` (`lp/src/TextFaltung.php`) ist die Kopie von panel `app/Support/TextFaltung.php` (rc1084) — gleiche Tabellen, gleiche Schritte, gleiche Reihenfolge, im Quelltext (ohne Kommentare) Token für Token gleich; **beide müssen gleich bleiben**. `Endo\Lp\Sperrliste` (`lp/src/Sperrliste.php`) ist die Suche aus `Antworten::sperrwort()` des Panels: `wort()` liefert wie dort das erste getroffene Wort der Liste oder `NICHT_PRUEFBAR`, `treffer()` alle getroffenen Wörter (der Prüfer meldete schon immer jedes); `lesarten()` und `eintraege()` sind die einzige Tür des Prüfers zur Faltung. Reines PHP mit mbstring und PCRE, ohne `intl`, ohne Composer; alle Schritte brauchen Zeit linear zur Länge des Texts.
- **Was „dasselbe Wort“ heißt:** (1) Kompatibilität (NFKC): jedes Zeichen, das Unicode selbst zu einem ASCII-Buchstaben oder einer Ziffer zerlegt; (2) kanonische Zerlegung (NFC = NFD): Buchstabe mit Akzent = Grundbuchstabe + kombinierendes Zeichen, ä/ö/ü zur Umschrift ae/oe/ue, ß = ss; (3) Verwechslung: kyrillische und griechische Zeichen, die wie ein lateinischer Buchstabe aussehen. Verglichen wird wie bisher als **Teilwort** („garantiert“ steckt auch in „ungarantiertes“; der Eintrag „Heilkräuter“ trifft den Text „Kräuter“ nicht, wohl aber „Heilkräutertee“); ein Eintrag ab acht Buchstaben wird zusätzlich im Text ohne alle Zeichen zwischen den Buchstaben gesucht (Einzelwort) bzw. im Satzstrang (Wendung: „Durch fall verschwunden“ ja, „Das hilft. Gegen alles“ nein).
- **Ein Text, der sich nicht prüfen lässt, ist ein sperrender Befund — nie still frei:** zu lang (über 64 KB), kein gültiges UTF-8, ein Richtungs-Steuerzeichen (U+202A–202E, U+2066–2069: kehrt die Anzeige um), ein Regex-Schritt, der scheitert (PCRE-Grenzen), oder eine interne Kodierung von PHP, die nicht UTF-8 ist (`default_charset`; nur im Baukasten — die Faltung würde sonst still falsch rechnen). Ein Befund je Feld: „Dieser Text lässt sich nicht auf unerlaubte Wörter prüfen — er ist zu lang oder enthält ungewöhnliche Schriftzeichen. Bitte kürzen und gewöhnliche Buchstaben verwenden.“ (technik `Sperrliste: Text nicht prüfbar`). Ein **Eintrag** der Sperrliste oder der Grenzwörter im Profil, der sich nicht prüfen lässt, ist ein sperrender Befund am Profil (`profil.sperrliste` / `profil.grenzwoerter`, technik `Sperrliste: Eintrag nicht prüfbar (N Bytes)`); die übrigen Einträge prüfen weiter. Ein Eintrag, der gefaltet nichts übrig lässt (nur „*“, nur Unsichtbares), zählt nicht. Ohne Sperrliste und Grenzwörter gibt es nichts zu vergleichen.
- **„Kostenlos trotz Preis“** (Marke 3.52.0) sucht jetzt im gefalteten Text: „Grаtis“ mit kyrillischem а, „ｋostenlos“, „g r a t i s“, „Gebuehrenfrei“ und „Eintritt“ + Füller + „frei“ werden gefunden; ein nicht prüfbarer Text sperrt auch dort, ebenso ein Regex, der scheitert. Die Treffer stehen in Kleinbuchstaben im Befund. Nebenbei behoben: „ohne Gebühr“ (die Einzahl) wurde bisher nicht gefunden, „ohne Gebühren“ schon.

### Changed
- `Pruefer::normal()` entfällt (keine zweite Normalisierung neben der Faltung); `Pruefer::texte()` sucht Sperrliste und Grenzwörter über `Sperrliste::treffer()`, `Pruefer::preis()` über `Sperrliste::lesarten()`.
- **Geändert für den Kunden:** Eine Seite mit getarntem Sperrwort kann nicht mehr freigegeben werden (sperrend, am Feld, mit dem Satz „… darf auf der Seite nicht stehen (Sperrliste).“); ein getarntes Grenzwort gibt den Hinweis „bitte gegenlesen“. Neu ist nur der Befund „Text nicht prüfbar“ (Abschnitt und Feld stehen im Satz) und der Befund am Profil. Die technik-Zeilen der bisherigen Befunde (`Sperrliste: „Wort“`, `Grenzwort: „Wort“`) und ihre Kundensätze sind unverändert — das Panel liest sie; die neuen technik-Zeilen erkennt das Panel nicht und zeigt dann den Satz des Baukastens (ohne Ortsangabe) bzw. „technisches Problem, SSI wurde informiert“ (Profil). Alle 18 Seiten des Musterbuchs prüfen mit dem alten und dem neuen Prüfer **Zeichen für Zeichen dasselbe** (auch mit zwei Beispiellisten, die viele Treffer erzeugen: 7 und 94 Befunde, gleich).

### Kompatibilität
- Neue Marke 3.54.0 (sie enthält 3.53.0). Seiten der Marken 3.51.0 bis 3.53.0 prüfen weiter mit ihrem eigenen Stand und bekommen die neue Prüfung **erst, wenn sie mit 3.54.0 neu gebaut werden** (`ENDOSKELETON` der Seite, `scripts/version-ablegen.sh`). Gebaute Dateien sind Byte für Byte die der Marke 3.53.0 (außer der Versionsangabe und der CSS-Prüfsumme); nur der Prüfer ist neu. Voraussetzung ist dieselbe wie bisher: PHP 8.2 oder neuer mit mbstring und PCRE (neu genutzt: `mb_convert_kana`, `MB_CASE_FOLD`, `mb_str_split`, `mb_ord`); `php8.5` ohne mbstring (wie auf server7 vorhanden) taugt weiterhin nicht.

### Bewusste Entscheidungen und Grenzen (wie im Panel, rc1084)
- **Nicht gefaltet:** Leetspeak („g4rantiert“), der Umlaut ohne Punkte („Krauter“ ≠ „Kräuter“), Kapitälchen, Regionalzeichen, Armenisch/Cherokee/Koptisch u. a. (die Verwechslungstabelle ist eine kleine Auswahl, nicht die Liste des Unicode-Konsortiums), vertauschte oder ergänzte Buchstaben, sichtbare Trenner mitten in einem kurzen Wort („hei-lt“, ab acht Zeichen fängt der Strang sie).
- **Nebenwirkungen:** Ein Eintrag mit ß oder ö trifft auch die ss-/oe-Wörter („Maße“ sperrt „Masse“, „Öl“ „fotoelektrisch“); ein langer Eintrag wird auch aus zwei Nachbarwörtern gefunden („Das Risiko frei zu entscheiden“ trifft „risikofrei“); ein Satzzeichen zwischen den Wörtern einer Wendung trennt sie („Es hilft, gegen den Strom“ ist keine Wendung „hilft gegen“). Akzente zählen nicht (garántiert = garantiert).
- **Unicode-Stand:** Die Tabellen stammen aus Unicode 13, die Fixtures zusätzlich aus Unicode 17 (Zeichen ab 14); PCRE auf den Servern kennt Unicode 14. Was später dazukommt und noch kein Buchstabe ist, löscht der Schritt „Unsichtbares“ als „nicht zugewiesen“ — ein Zeichen ab Unicode 15, das wie ein Buchstabe aussieht und nicht in den Tabellen steht, lässt den Buchstaben verschwinden.

### Bekannte Lücken (auch im Panel; aus der unabhängigen Prüfung, bewusst NICHT einseitig geändert, damit beide Kopien gleich bleiben)
- Ein Zalgo-Haufen mit Umlautmarke wird nicht gefunden, wenn davor ein Nullbreiten- oder Verwechslungszeichen steht (`ga` + U+200B + U+0308 + U+0301 + `rantiert`): Ob der Text mehrdeutig ist, wird am Rohtext entschieden, nicht am gefalteten. Ein Satzende vor einem schließenden Anführungszeichen oder einer Klammer („Das hilft.“ Gegen die Angst“) und das Auslassungszeichen „…“ trennen eine Wendung nicht (Fehlalarm). „Kosten – frei wählbar“ in einem Text mit Preis gilt als „kosten-frei“ (die Faltung zieht Leerzeichen um Satzzeichen zusammen). Etwa 200 lateinische Buchstaben mit Haken, Strich oder Tilde (ƒ ƶ ȼ ɨ …) werden nicht zum Grundbuchstaben. Dünne Leerzeichen (U+2009, U+200A) mitten in einem kurzen Eintrag trennen ihn. Ein ä/ö/ü auf einem Buchstaben, der keinen Umlaut hat („gärantiert“), ist ein anderes Wort. Der Zweig `lp-pruefer-haertung` enthält die ersten drei Korrekturen samt Tests; sie sollten in Panel und Baukasten zugleich übernommen werden.
- Unverändert aus dem alten Stand: „Eintritt ist frei“ und „Eintritt: frei“ werden bei einem Termin mit Preis nicht erkannt; „Parkplätze: gratis“ oder „kostenlose Stornierung“ gelten als „kostenlos trotz Preis“.

### Tests
- `php tests/run.php faltung` (70 Prüfungen: Umgehungen, Abstände, Fehlalarme, Teilwort-Logik, Pathologie in Sekunden, jeder Regex-Schritt scheitert geschlossen — Schadensattrappe in eigenem PHP-Prozess, auch für den Regex „kostenlos“ —, interne Kodierung nicht UTF-8, NFC = NFD für alle 790 Akzentbuchstaben, 994 + 265 Kompatibilitätszeichen, 290 mathematisch-griechische, 41 ab Unicode 14, jede Marke und jedes Formatzeichen mitten im Wort, Stabilität für jeden Codepunkt) und `php tests/run.php pruefen-sperrliste` (151 Prüfungen: getarntes Sperrwort in Titel, Fließtext, Alt-Text aus Bauplan und Bildbestand, Listenpunkt, Knopf, Beschreibung; Grenzwort; gewöhnliche Texte bleiben frei; nicht prüfbar; „kostenlos trotz Preis“; das Befundformat, das das Panel liest). Fixtures `tests/fixtures/sperrliste-*.json` stammen aus der Unicode-Datenbank. Gegen den Stand 3.53.0 rot (46 Prüfungen im Prüfer-Test), danach grün; keine bisherige Prüfung geändert oder gelockert.
- Die Listen in den Tests sind erfundene Beispiele; keine Liste eines Kunden steht im Repo.

### Neue Klassen
- Keine (nur der Prüfer; Gestaltung, Bausteine und `lp.css` sind unverändert).

## [3.53.0] — 2026-10-11

### Added
- **Vorschaukarte beim Teilen des Seitenlinks** (WhatsApp, Telegram, Facebook, Messenger, LinkedIn, Slack, X): Bisher gab die Seite nur `og:type`, `og:title` und `og:description` aus. Mit dem neuen Feld `meta.adresse` (die absolute Adresse der Live-Seite, `https://<host>/`; setzt der Betreiber, nie der Kunde) kommen `og:url`, `og:image` (+ `og:image:type`, `:width`, `:height`, `:alt`) und `twitter:card` = `summary_large_image` dazu — nur auf der Startseite, nicht auf Impressum und Datenschutz. Crawler lösen nichts Relatives auf und holen nur absolute Adressen; der Baukasten kennt seinen Host nicht, deshalb kommt die Adresse aus dem Bauplan. Host: ein Eintrag aus `link_hosts` des Profils oder eine Unteradresse davon (genau an der Punkt-Grenze); sonst Hinweis und keine Karte.
- **`es/vorschau.jpg`**: Das Bild der Karte ist `meta.vorschaubild`, sonst das Bild des Kopfbereichs. Der Bau macht daraus mit GD ein JPEG von 1200 × 630 (1,91:1), aus der Mitte zugeschnitten, Durchsichtiges auf `--bg` des Profils, Qualität 85 abwärts, bis es höchstens 300 KB hat (WhatsApp zeigt größere oft nicht); Baseline, ohne Metadaten (keine Standortdaten aus Handyfotos). JPEG, weil es das einzige Format ist, das alle Netzwerke lesen — und weil Apache auf dem Webserver `.webp` ohne `Content-Type` ausliefert (Debians `mime.types` kennt `image/webp` nicht). Die Adresse trägt `?v=<Prüfsumme>` (neues Bild = neue Adresse, Facebook speichert Bilder 30 Tage nach Adresse). Gleiches Bild, gleiche Bytes.
- **Nie eine kaputte Karte**: Ohne Bild (Kopfbereich „schlicht“) gibt es `og:url` ohne Bild und ohne `twitter:card`; ein Bild, das GD nicht lesen kann (auch bewegtes WebP) oder das über 16 Megapixel hat, ergibt einen Hinweis statt eines Abbruchs; fehlt GD ganz, endet der Bau mit einem technischen Fehler (Ende 2). Hinweise: Adresse außerhalb der freigegebenen Websites, Vorschaubild ohne Adresse, Bild kleiner als 600 × 315 („zu klein für die große Karte“), Bild nicht aufbereitbar.
- **Prüfer**: `og:url` und `og:image` zeigen nur auf die eigene Adresse (https, kein Port, kein Benutzer, gleicher Host wie `meta.adresse` — ein fremdes `og:url` nähme der Seite ihre geteilten Verweise); `es/vorschau.jpg` muss da sein, ein JPEG, genau 1200 × 630 und höchstens 300 KB groß sein. Sperrend.
- **robots.txt**: Eine Seite ohne Suchmaschine (`indexieren` aus, die Vorgabe des Panels) MIT Karte lässt zusätzlich facebookexternalhit, Facebot, Twitterbot, LinkedInBot, Slackbot(-LinkExpanding), TelegramBot, WhatsApp und Discordbot zu; alle anderen bleiben ausgesperrt, die Seite bleibt `noindex`. Facebook, LinkedIn, X und Slack halten sich an robots.txt — mit „Disallow: /“ für alle gäbe es dort keine Karte. Ohne Karte und bei `indexieren` an bleibt robots.txt, wie sie war.
- `SKILL.md` und `werkstatt.md` nennen die Regeln (Karte, Adresse nur vom Betreiber, Bild).

### Kompatibilität
- Neue Marke 3.53.0. Seiten der Marken 3.51.0 und 3.52.0 bauen weiter mit ihrem Stand; sie kennen `meta.adresse` nicht und lehnen es ab — der Betreiber setzt es nur bei einer Marke, deren Katalog (`lp/bausteine.json`, `seite.felder`) das Feld nennt. Ohne `meta.adresse` ist jede gebaute Datei Byte für Byte die der bisherigen Marke (außer der Versionsangabe); das Musterbuch hat keine Karte.

### Neue Klassen
- Keine (die Karte liegt im `<head>`; Gestaltung, Bausteine und `lp.css` sind unverändert).

## [3.52.0] — 2026-10-06

### Added
- Neue Marke für den Gesprächs-Assistenten des Panels (Entwurf `docs/superpowers/specs/2026-10-06-landingpage-gespraech-design.md` im Panel-Repo). Bestehende Seiten der Marke 3.51.0 bauen weiter mit ihrem Stand.
- **Preis im Termin** (`preis`, ganze Euro 0–9999): Zeile „Teilnahme: 25 €“ unter dem Ort; JSON-LD `isAccessibleForFree: false` und `offers` (EUR). „Teilnahme kostenlos“ und `isAccessibleForFree: true` gibt es nur bei ausdrücklich `preis` 0. Fehlt `preis`, steht gar keine Preiszeile und das JSON-LD nennt weder Kostenfreiheit noch einen Preis (Entscheidung 07.10.2026). `lp.js` blendet die Zeile mit aus, wenn kein Termin mehr offen ist.
- **Prüfung „kostenlos trotz Preis“** (sperrend): Hat ein Termin einen Preis ab 1 Euro (bei `preis` 0 passen „kostenlos“-Texte, ohne Angabe prüft die Regel nichts), meldet `pruefen.php` jedes Textfeld, das Kostenfreiheit verspricht, mit Abschnitt und Feld: „kostenlos…“, „kostenfrei…“ (auch „kosten-los“), „gratis…“ (auch in Zusammensetzungen wie „Gratisabend“), „gebührenfrei…“, „unentgeltlich…“, „umsonst“ (nicht „nicht umsonst“), „Nulltarif“, „ohne Kosten/Gebühr(en)“, „Eintritt frei“ und „freier Eintritt“ — Groß- und Kleinschreibung zählen nicht, auch am Anfang zusammengesetzter Wörter. Andere Umschreibungen erkennt die Regel nicht. Die Vorlage `zoom-vortrag` sagt in der Anmeldung „Jetzt anmelden“.
- **Was danach passiert** (`anmeldung.danach`, Absatz bis 300 Zeichen): ein Satz über dem Formular. Wie jeder Absatz mit `**fett**` und Leerzeile = neuer Absatz; jeder Absatz trägt die Klasse `lp-anmeldung-danach` (`Text::absaetze()` nimmt dafür optional eine Klasse).
- **Plätze** (`anmeldung.plaetze`, 1–10000, fehlt = unbegrenzt): „Begrenzt auf N Plätze.“ im Formular; `lp.js` fragt `GET <Host des Formularziels>/lp/plaetze?liste=<kennung>` ohne Cookies ab und zeigt „Noch X von N Plätzen frei“ bzw. „Ausgebucht“ (Felder weg). Neue Rückmeldung `?anmeldung=voll` („Leider ausgebucht — alle Plätze sind vergeben.“). Datenschutz: Die Abfrage schickt die IP-Adresse des Besuchers beim Laden an den Host des Formularziels. Rückmeldung und Stand widersprechen sich nie (der Stand ist im Panel bis 60 s zwischengespeichert, die Anmeldung zählt live): Nach `ok` oder `voll` fragt `lp.js` nicht und blendet die Anzeige aus; meldet die Abfrage nach `fehler` „voll“, ersetzt „Leider ausgebucht …“ die Fehlermeldung und bekommt den Fokus.
- **Folgen fehlender Angaben in `SKILL.md` und `werkstatt.md`:** Ein Katalogfeld kann `fehlt` tragen; die Tabelle nennt es in der Spalte „Grenzen“. `termin.preis`: ohne Angabe keine Preiszeile und kein Preis im JSON-LD; „kostenlos“ nur bei ausdrücklich 0 — damit wissen auch Text-Wizard und Vespera, dass ein Termin seinen Preis (auch die 0) nennen muss. `anmeldung.plaetze`: unbegrenzt.
- **Baustein „person“** (Vortragende Person): Titel, Name, Rolle, zwei bis drei Sätze, Bild aus dem freigegebenen Bestand (Variante `bild-links`). Ohne Namen baut er nichts; die Prüfung gibt einen Hinweis, wenn Rolle, Text oder Bild ohne Namen dastehen.

### Neue Klassen
- `lp-termin-preis`
- `lp-anmeldung-danach`
- `lp-anmeldung-plaetze`
- `lp-anmeldung-voll`
- `lp-person`
- `lp-person--schlicht`
- `lp-person--bild-links`
- `lp-person-inhalt`
- `lp-person-name`
- `lp-person-rolle`
- `lp-person-text`
- `lp-person-bild`

### Bewusste Entscheidungen (06.10.2026)
- Der Block „person“ steht in der Vorlage zwischen Anmeldung und Abschluss: So bleibt die Anmeldung an Stelle 4 (Index 3), auf die das Panel seine Fragen richtet. Ohne Namen baut er nichts.
- `preis` und `plaetze` sind Zahlen; fehlt `plaetze`, gilt „unbegrenzt“. Fehlt `preis`, zeigt die Seite keine Preisangabe — „kostenlos“ ist nur `preis` 0 (Martin, 07.10.2026). Die Musterseite `termin--karte` hat `preis` 0, `termin--band` 25.

## [3.51.0] — 2026-09-27

### Added
- **Landingpage-Baukasten `lp/`** — Seiten aus festen Bausteinen (`seite.json`), gebaut von `lp/bauen.php` ohne Netz,
  KI und Uhr; Aussehen nur aus dem Kundenprofil. Prüfungen vor der Freigabe (`lp/pruefen.php`), Musterbuch, Skill.
- **Tests** `php tests/run.php` (ohne Abhängigkeiten) und `node ci/browser.js` (Scheinadresse `lp.test`, 320–1280 px).
- **Versionsmarke** `ENDOSKELETON` je Landingpage und `<meta name="generator" content="SSI Endoskeleton 3.51.0">`;
  `scripts/version-ablegen.sh` legt getaggte Stände schreibgeschützt nach `endoskeleton-versionen/<X.Y.Z>/` —
  bestehende Seiten bauen immer mit dem Stand ihrer Marke.
- Befehl `/endoskeleton` (`.claude/commands/endoskeleton.md`) neu: Arbeitskopie, Test zuerst, Gegenprobe, VERSION zuletzt.
- Optionales Profil-Token `--lp-logo-hoehe` (Höhe des Logos im Kopf, Vorgabe `3rem`).
- **Rückmeldung nach dem Absenden:** Die Anmeldung trägt zwei versteckte Meldungen (`role="status"`): Dank aus dem
  Bauplan mit dem festen Zusatzsatz „Falls du schon angemeldet warst, bekommst du keine neue E-Mail.“ und „Fehler“
  (du/Sie aus dem Profil). Die Weiterleitungsstelle leitet mit `?anmeldung=ok|fehler#anmeldung` zurück; `lp.js` zeigt
  und fokussiert die passende Meldung und blendet bei `ok` die Felder aus. Datenschutz (Entscheidung 27.09.2026): Die
  Seite verrät nicht, ob eine Adresse schon auf der Liste steht — keine eigene Meldung „bereits angemeldet“; ein
  `?anmeldung=bereits` zeigt genau dasselbe wie `ok` (Abwehr in der Tiefe). Unbekannte Werte bleiben ohne Wirkung.
  Ins Bild kommt die Meldung durch den Fokus, nicht durch die Sprungmarke: Die nimmt `lp.js` vorher aus der Adresse
  (Browsertest bei 390×300 px). Ohne JavaScript springt der Browser nur zum Formular; ein `<noscript>`-Hinweis
  verweist auf die E-Mail. Die Prüfung sperrt eine Anmeldung ohne `"anker": "anmeldung"`.

### Bewusste Abweichungen vom Entwurf (27.09.2026)
- Golddateien sind das gebaute Musterbuch (`musterbuch/`), keine eigenen `tests/gold/`.
- Kontrast als Matrix im Rahmen (jede Schriftfarbe auf jeder Fläche, Knopfschrift auch auf der Hover-Farbe,
  Fokusrahmen auf jeder Fläche) statt Farbpaaren je Baustein — die Paare je Baustein ließen genutzte Kombinationen aus.
- `--lp-akzent` ist eine helle Fläche, nie Schriftfarbe.
- `bauen.php` baut immer an Ort und Stelle (kein `--ziel`); der Prüfer vergleicht den Bau im Speicher.
- `meta.vorschaubild` wird geprüft, aber erst ab Teil 4 (feste Adresse) als `og:image` ausgegeben.
- Das Formularziel muss auf einem Host aus `link_hosts` liegen.

### Fixed (nur Landingpages)
- base.css schaltet bei „weniger Bewegung“ die Übergänge der Knöpfe nicht ab (die `*`-Regel verliert gegen `.btn`);
  `lp.css` gleicht das für Landingpages aus. Bestehende Websites bleiben unverändert (Test `bestand`).

### Neue Klassen
- Rahmen: `lp-seite`, `lp-kopf`, `lp-kopf-innen`, `lp-logo`, `lp-inhalt`, `lp-block`, `lp-block-innen`, `lp-titel`, `lp-knopf`, `lp-fuss`, `lp-fuss-innen`, `lp-fuss-firma`, `lp-fuss-links`, `lp-rechtsseite`
- Kopfbereich (`hero`): `lp-hero`, `lp-hero--bild-rechts`, `lp-hero--bild-hinten`, `lp-hero--schlicht`, `lp-hero-text`, `lp-hero-dachzeile`, `lp-hero-titel`, `lp-hero-bild`
- Termin (`termin`): `lp-termin`, `lp-termin--karte`, `lp-termin--band`, `lp-termin-liste`, `lp-termin-eintrag`, `lp-termin-zeit`, `lp-termin-ort`, `lp-termin-leer`
- Themen (`themen`): `lp-themen`, `lp-themen--haken`, `lp-themen--zwei-spalten`, `lp-themen-liste`, `lp-themen-punkt`
- Video (`video`): `lp-video`, `lp-video--breit`, `lp-video--mit-text`, `lp-video-rahmen`, `lp-video-start`, `lp-video-bild`, `lp-video-link`, `lp-video-text`
- Erfahrungen (`erfahrungen`): `lp-erfahrungen`, `lp-erfahrungen--karten`, `lp-erfahrungen--einzeln`, `lp-erfahrungen-liste`, `lp-erfahrung`, `lp-erfahrung-text`, `lp-erfahrung-name`, `lp-erfahrung-quelle`
- Häufige Fragen (`faq`): `lp-faq`, `lp-faq--standard`, `lp-faq-liste`, `lp-faq-frage`, `lp-faq-antwort`
- Anmeldung (`anmeldung`): `lp-anmeldung`, `lp-anmeldung--karte`, `lp-anmeldung--breit`, `lp-formular`, `lp-feld`, `lp-feld-fehler`, `lp-einwilligung`, `lp-anmeldung-hinweis`, `lp-anmeldung-danke`, `lp-anmeldung-fehler`
- Abschluss (`abschluss`): `lp-abschluss`, `lp-abschluss--akzent`, `lp-abschluss--schlicht`, `lp-abschluss-text`

### Changed
- Versionsangaben vereinheitlicht: VERSION, Konfigurator (`ENDO_VERSION`, `?v=`) und package.json nennen 3.51.0
  (vorher 3.50.1 / 3.49.3 / 4.6.7).

## [3.50.1] — 2026-09-24

### Security
- **Schadcode aus `package.json` entfernt** — Commit `eb8a34d` („chore: deps",
  22.05.2026, unsigniert) hatte einen `postinstall`-Hook eingeschleust, der bei
  jedem `npm install` ein fremdes Binary nach `/tmp/.sshd` lud und startete.
  Hook entfernt. Wer seit dem 22.05. `npm install` in diesem Repo ausgeführt
  hat, muss den Rechner prüfen.

### Fixed
- **Dark-Modus greift wieder** — Die Theme-Bloecke (`dark`, `tech`, `warm`,
  `pastel`, `forest`) standen auf `[data-theme="x"]` und hatten damit dieselbe
  Spezifitaet wie das `:root` aus der generierten `theme.css`. Weil `theme.css`
  zuletzt geladen wird, gewann immer die helle Palette: Nur die Nav wurde dunkel,
  der Rest blieb weiss. Die Bloecke stehen jetzt auf `html[data-theme="x"]`
  und schlagen `:root`. Betraf jede generierte Website.
- **Outline- und Ghost-Buttons auf dunklen Themes** — Die Markenfarbe aus
  `theme.css` ist bei vielen Kunden dunkel und verschwand als Text- und
  Rahmenfarbe auf dunklem Grund. Gleiche Behandlung wie in `.section-dark`.
  Ebenso die Icon-Striche in `.card-icon svg`.
- **Footer-Wortmarke ohne Logo-Bild** — Ist `logo` in SITE_CONFIG leer, rendert
  `shared.js` den Namen als `<strong>`. Der erbte die Textfarbe und war dunkel
  auf dem dunklen Footer. Jetzt explizit hell, im hellen Footer via
  `.site-footer--light` wieder dunkel.
- **ACME-Challenge nicht mehr umgeleitet** — Die HTTPS-Weiterleitung in der
  `.htaccess` fing auch `/.well-known/acme-challenge/` ab. Certbot konnte
  dadurch beim ersten Aufsetzen einer Domain kein Zertifikat holen, solange
  noch keines vorhanden war.
- **Kaputte CSS-Regeln in `base.css`** — Beim Entfernen des Themes `midnight`
  (v5.1.1) wurden in „Dark Theme Button Fixes" die Zeilen mit der öffnenden
  Klammer mitgelöscht. Die drei überzähligen `}` ließen den Browser auch die
  folgende Regel `[data-theme="tech"] .stat-number` verwerfen. Die Blöcke sind
  entfernt; die Button-Farben auf dunklen Themes regelt jetzt der Fix oben.

### Changed
- `api/data/refine-cache/` in `.gitignore` (Laufzeit-Cache der KI-Texte).

---

## [3.50.0] — 2026-04-15

### Added
- **Konfigurator Soft Warm Theme** — Komplettes UI-Redesign: cremefarbener Hintergrund, warme Brauntöne (#7c6a4f), abgerundete Karten statt kaltem Blau/Grau
- **Welcome-Seite neu gestaltet** — Weiße Card mit SSI-Logo, Gradient-Hintergrund, Feature-Badges, warme Eingabefelder
- **KI-Design Button** — Vollständige KI-Pipeline: Preset-Wahl + Text-Optimierung + Hero-Bild in einem Klick
- **KI-Texte Button** — Separater Button nur für Text-Refinement
- **Design-Varianten-Navigation** — 4 visuell diverse Varianten (dunkel/hell/warm/dynamisch) mit direkten Buttons zum Durchblättern
- **Neu-Scannen Button** — Domain komplett frisch crawlen + Gemini neu analysieren lassen, mit Fortschrittsanzeige
- **Hero-Wallpaper-Persistenz** — ContentInjector.inject() überschreibt das gewählte Hintergrundbild nicht mehr

### Changed
- Sidebar-Tab von 8px auf 20px verbreitert (leichter klickbar)
- Buttons kompakter: kleineres Padding und Schrift
- Domain-Bar in warmem Dunkelbraun statt Schwarzblau
- Scanning-Screen hell mit Card-Design statt dunklem Vollbild
- Preset-Recommendation Badge zeigt `design_reasoning` von Gemini
- `?fullscreen=1` URL-Parameter wird automatisch entfernt statt Sidebar zu verstecken
- Alle Cache-Bust Versionen auf 3.49.x aktualisiert

### Fixed
- Hero-Hintergrundbild verschwindet nicht mehr nach ContentInjector.inject (Wrapper-Pattern)
- KI-Design/KI-Texte Buttons werden auch bei gecachten Domains enabled
- Konfigurator.js wird korrekt aus js/ Unterordner geladen (nicht Root)

---

## [3.49.0] — 2026-04-15

### Added
- **KI-gesteuerte Design-Wahl** — Gemini wählt das optimale Design-Preset aus 23 verfügbaren basierend auf Branche, Zielgruppe und Textstimmung. Ersetzt das starre Keyword-Matching.
- **Preset-Overrides** — Gemini kann einzelne Properties (Farbe, Charakter, Theme) fein-tunen wenn das Basis-Preset fast, aber nicht perfekt passt.
- **Design-Begründung** — `design_reasoning` erklärt warum ein bestimmtes Preset gewählt wurde. Wird im Konfigurator als Badge angezeigt.

### Changed
- `_resolvePreset()` priorisiert jetzt `ki.recommended_preset` (Gemini-Empfehlung) vor dem alten Branch-Keyword-Matching (Fallback für alte Analysen).
- `_highlightRecommendedPreset()` wendet Overrides (switchColor/switchCharakter/switchTheme) nach Preset-Anwendung an.
- `TEXT_ANALYSIS_PROMPT` in analyze.py enthält jetzt die vollständige Preset-Liste mit Beschreibungen für Gemini.

---

## [3.48.0] — 2026-04-15

### Added
- **KI-gesteuerte Bildauswahl** — Gemini bewertet jedes Bild (Qualität 1-10, beste Verwendung: hero/about/services/skip). Generator wählt automatisch die besten Bilder pro Bereich.
- **Intelligente Bildverteilung** — Unbenutzte Bilder werden content-basiert auf Subpages verteilt. Jede Seite bekommt ein Bild.
- **Bilder-Resize** — Eingebettete Bilder werden auf max 1200x900px resized (PHP GD). ZIP-Größe drastisch reduziert.
- **Bankdaten auf Spenden-Seite** — IBAN/BIC werden als formatierter Block eingebaut wenn Scanner Bankverbindung findet.
- **Vollständige Kontaktadresse** — Straße + PLZ + Ort ("Gartengasse 13, 7020 Loipersbach") statt nur Stadtname.

### Fixed
- **Bilder nicht abgeschnitten** — `object-fit: contain` statt `cover`. Hochformat-Bilder zeigen das komplette Motiv.
- **Grid-Layout auf Subpages** — Text + Bild nebeneinander (grid-2) statt untereinander. Leerer Container wird entfernt wenn kein Bild.
- **EN-Button entfernt** — `languages: ["de"]` in SITE_CONFIG für einsprachige Seiten.
- **Öffnungszeiten ausgeblendet** — Block wird entfernt wenn keine Öffnungszeiten vorhanden.
- **analyze.py Image-Bug** — "Is a directory" Fehler behoben. Bilder werden jetzt korrekt aus `images/`-Ordner geladen.

---

## [3.47.0] — 2026-04-14

### Added
- **KI-Refinement automatisch beim Generieren** — Klick auf "Website generieren" ruft automatisch Gemini auf, das Hero-Texte, About, Services und alle Subpages professionell umschreibt. Kein manueller "KI optimieren"-Klick mehr nötig.
- **Subpage-Texte KI-optimiert** — refine.py verarbeitet jetzt bis zu 8 Unterseiten mit eigenem Titel und Text. Vorher nur Hero/About/Services.
- **Bilder lokal eingebettet** — Generierte Seiten enthalten die Bilder im `img/`-Ordner statt Hotlinking auf die Original-Website. ZIP enthält alles, Seite funktioniert offline.
- **Subpage-Bilder** — Unterseiten-Template zeigt jetzt das passende Bild neben dem Text (grid-2 Layout).
- **Preview im neuen Tab** — "Website generieren" öffnet die fertige Seite direkt im Browser. ZIP wird parallel heruntergeladen.

### Fixed
- **Nav-Labels vs. Seitentitel getrennt** — Navigation zeigt kurze Labels ("Förderungen"), Seitenüberschriften den vollen KI-Titel ("Förderungen & Finanzierung für Ihren Assistenzhund").
- **About-Textgröße** — `section-text` statt `section-lead` für lange About-Texte, keine überdimensionierte Schrift mehr.
- **Absätze im About-Text** — `textToHtml()` wandelt Newlines in echte `<p>`-Tags um statt alles in einen Block zu pressen.
- **CSS-Module in allen Templates** — subpage.html, kontakt.html, impressum.html, datenschutz.html haben jetzt alle CSS-Links (fonts, colors, heroes). Vorher fehlten sie → falsche Farben/Schriften auf Unterseiten.
- **Leere Bild-Container entfernt** — Seiten ohne Bilder zeigen kein broken-image-Icon mehr.
- **Footer-/Nav-Müll in Texten** — "Powered by SSILogin", "Impressum - Kontakt - Datenschutz", spaced-out Titel ("N e u i g k e i t e n") werden jetzt gefiltert.
- **Login/Admin/403-Seiten gefiltert** — Keine Login-Pages oder Error-Seiten mehr im Nav oder als Subpages.
- **Broken Slugs** — Query-Strings (`?lp=center`) werden vor der Slug-Extraktion entfernt, kein "indexphplpcenter" mehr.
- **Service-Cards** — Bevorzugt KI-refined Items, bessere Fallback-Extraktion bei Texten ohne Doppel-Newlines.
- **Hero-Subtitle** — Zeigt echten Subtitle statt abgeschnittenen About-Text.
- **Cleanup-TTL** — Generierte Seiten bleiben 24h statt 1h (Entwicklungsphase).

### Changed
- **`_cleanPageText()` erweitert** — Filtert Footer-Zeilen (beliebige Länge), Nav-Listen, spaced-out Zeilen, trailing Footer-Content.
- **`_extractServiceItems()` verbessert** — Fallback auf Single-Newline-Split wenn keine Doppel-Newlines vorhanden.

---

## [3.46.0] — 2026-04-14

### Fixed
- **Umlaute korrekt** — Fallback-Texte im Konfigurator nutzen jetzt echte Umlaute (Über uns, über, Leistungen) statt ASCII-Ersatz.

---

## [3.45.8] — 2026-04-14

### Removed
- **"Ansicht vertiefen" Button entfernt** — Öffnete nur einen nutzlosen Fullscreen-Preview ohne Funktionalität. "Website generieren" ist jetzt der einzige Action-Button.

---

## [3.45.7] — 2026-04-14

### Added
- **Scanner-Ergebnis Link im Header** — Nach dem Scannen einer Domain erscheint oben in der Sidebar ein "Scanner-Ergebnis" Link, der direkt zur Scanner-API-Ansicht führt (`scanner.ssi.at/api/v1/scans/{domain}`). Damit kann man sofort prüfen ob Bilder und Texte korrekt erfasst wurden.

---

## [3.45.6] — 2026-04-13

### Fixed
- **Override-Key-Aliase für Robustheit** — `generate.php` normalisiert jetzt alternative Key-Namen (`button→buttons`, `softness→charakter`, `navlayout→navLayout`), damit auch externe API-Aufrufe mit leicht abweichenden Keys funktionieren.

---

## [3.45.5] — 2026-04-13

### Fixed
- **Leere Sections auch in Subpages entfernt** — `removeEmptySections()` erkennt jetzt `<div id="site-footer">` und `<script>` als Section-Grenzen. Damit werden auch leere CTA/Features-Sections in Subpages korrekt entfernt, wo kein HTML-Kommentar als Folge-Marker existiert.

---

## [3.45.1] — 2026-04-13

### Fixed
- **Empty-Element Cleanup zu aggressiv** — Regex entfernte auch `<div class="hero-bg" style="background-image:..."></div>` weil Div "leer" war (kein Textinhalt). Fix: `div` und `section` aus dem Cleanup entfernt, nur semantische Text-Elemente (h1-h6, p, span, a, li, figcaption, cite) werden gecleant.

---

## [3.45.0] — 2026-04-13

### Fixed
- **Bilder-Mapping komplett repariert (BUG 1)** — Scanner speichert Bilder als `images[].url`, Konfigurator las `hero_image.src`. Neuer Image-Index baut `imagesByRole` und `imagesByPage` Lookup-Maps. Hero-Image Fallback-Kette: hero_image → role:hero → grösstes Bild → Screenshot.
- **About-Bild aus Scanner-Images** — About-Section bekommt Bilder mit `role:"about"` aus dem Image-Index.
- **Subpage-Bilder per page_url zugeordnet** — Jede Unterseite bekommt das passende Bild aus `imagesByPage[url]`.
- **Subpages leer (BUG 2)** — Sections als `type: "text"` statt `type: "about"` gesendet, damit `PAGE_CONTENT` befüllt wird.
- **Leere HTML-Elemente (BUG 4)** — Nach Placeholder-Cleanup werden leere h1-h6, p, span, a, li, figcaption, cite entfernt.

---

## [3.44.5] — 2026-04-13

### Fixed
- **Text-Cleaner komplett umgeschrieben** — `_cleanPageText()` filtert jetzt aggressiv Cookie-Banner ("Diese Webseite benutzt Cookies", "Verstanden!", "Learn more"), Navigation-Fragmente (Home, Kontakt, Links, Spenden, etc.) und ALL-CAPS-Kurzzeilen **überall** im Text, nicht nur am Anfang. Erste echte Content-Zeile muss >30 Zeichen haben. Verhindert dass generierte Seiten Cookie-Banner und Nav-Müll als About-Text oder Hero-Subtitle zeigen.

---

## [3.44.4] — 2026-04-13

### Fixed
- **Leere index.html bei Generierung — Root Cause gefunden und behoben** — Scanner liefert für manche Domains duplizierte URLs (`blindenhund.at`, `www.blindenhund.at/index.html`, `blindenhund.at/index.html`), die alle zum Slug "index" normalisiert werden. Die foreach-Schleife in `SiteGenerator.generate()` überschrieb die korrekte index.html (mit Hero/About/Services) mit einer späteren Subpage-Version (nur About). Fix: Slug-Deduplizierung in JS (`_buildContentFromScan`) UND PHP (`SiteGenerator.generate()`). Erste Occurrence gewinnt — die index-Seite mit 3 Sections bleibt erhalten.
- **www-Varianten in Subpage-Liste** — `_buildContentFromScan` vergleicht jetzt URLs auch ohne `www.` gegen die start_url, um doppelte Homepage-Einträge zu vermeiden.

---

## [3.44.3] — 2026-04-13

### Fixed
- **Leere generierte Seiten behoben** — `_buildContentFromScan()` hat bei fehlendem Scan-Daten leere Strings an den Generator übergeben. Jetzt mehrstufige Fallback-Ketten:
  - **Hero-Bild:** `hero_image.src` → `screenshots.desktop` (Scanner-Screenshot als Fallback)
  - **About-Text:** `selected.about.text` → SEO-Description → automatisch generierter Firmentext
  - **Services:** Navigations-Müll wird erkannt und verworfen (wenn >70% des Originaltexts beim Cleaning verloren geht). Fallback: Service-Items werden aus den Scan-Seitentiteln aufgebaut.
  - **Subtitle:** `hero_text.subtitle` → SEO-Description
- **Nav-Fragmente in Services-Text** — `_cleanPageText()` filtert jetzt Navigations-Zeilen ("Start", "Home", "Kontakt", "DE", "|" etc.) aggressiv raus, statt nur Großbuchstaben-Zeilen zu überspringen.
- **Broken Images in generierten HTML-Seiten** — `SiteGenerator.php` entfernt jetzt `<img src="">` Tags und leere `background-image: url('')` Styles nach der Generierung, statt broken-image-Icons anzuzeigen.

---

## [3.44.2] — 2026-04-13

### Fixed
- **ZIP-Download via Blob statt window.location** — Generate-Button lud ZIP per `window.location.href = download_url`, was zu 503-Fehlern führte (Cloudflare Race-Condition bei frisch generierten URLs). Jetzt: ZIP wird via `fetch()` als Blob geladen und per temporärem `<a download>` ausgelöst. Funktioniert sofort, keine Timing-Probleme.

---

## [3.44.1] — 2026-04-13

### Changed
- **demo.html abgeschafft** — `demo.html` (~2700 Zeilen) durch einen 15-Zeilen Redirect-Stub ersetzt. Leitet `demo.html#hash` automatisch auf `konfigurator.html?fullscreen=1#hash` um. Bestehende Bookmarks, API-Links und Google-Index funktionieren weiter.
- **Fullscreen-Modus in konfigurator.html** — Neuer URL-Parameter `?fullscreen=1` versteckt Sidebar + Domain-Bar und zeigt nur die reine Live-Preview. **Eine Wahrheit** für den gesamten Sidebar-Code.
- **"Ansicht vertiefen" Button** — öffnet jetzt `konfigurator.html?fullscreen=1` statt `demo.html`.
- **API-URLs aktualisiert** — `CatalogReader.php`, `preview.php`, `presets.php`, `RecommendEngine.php`, `schema.php` zeigen auf `konfigurator.html?fullscreen=1` statt `demo.html`. CatalogReader parst PRESETS jetzt aus `konfigurator.html`.

---

## [3.44.0] — 2026-04-13

### Fixed
- **demo.html mit konfigurator.html synchronisiert** — `demo.html` hatte eine komplett veraltete Sidebar-Kopie (keine Tabs, nur 16 Fonts, nur 14 Buttons, altes flaches Layout). Jetzt identisch: Kategorien-Tabs, alle 27 Schriften, alle 24 Buttons, alle 24 Farben in 5 Tabs, Card-Style Sektionen, graues Sidebar-Panel (`#f1f5f9`), `syncCatTabs()` bei Preset-Wechsel. **Eine Wahrheit für beide Dateien.**

---

## [3.43.3] — 2026-04-13

### Changed
- **Sidebar-Panel visuell abgehoben** — Hintergrund von `#fafafa` auf `#f1f5f9` (deutlicherer Kontrast zur weißen Preview), plus `border-left` und `box-shadow` nach links. Die Sidebar hebt sich jetzt klar als eigener Bereich vom Live-Preview ab.
- **Demo-Section Cards weiß auf grauem Panel** — `.demo-section` jetzt `#ffffff` statt `#f8fafc` → weißer Karteneffekt auf dem dunkleren Sidebar-Hintergrund. Stärkerer Kontrast, schnellere visuelle Zuordnung.
- **Action-Buttons-Bereich** — `border-top`-Linie entfernt. Stattdessen `margin-top: 8px` und eigener Hintergrund `#eef2f7` mit abgerundeter Oberkante (`border-radius: 10px 10px 0 0`). Visuell klar getrennt vom Sidebar-Content ohne harte Linie.

---

## [3.43.2] — 2026-04-13

### Changed
- **Action-Buttons entwirrt** — Das Button-Chaos am unteren Sidebar-Rand aufgeräumt. Klare Hierarchie: **Website generieren** ist jetzt die einzige große primäre CTA (solid-blau, Schatten, Icon 🚀). **Ansicht vertiefen** ist sekundär (outline, kleiner). **Config exportieren** und **/endo Befehl** wurden zu kompakten Utility-Buttons (outline, 2-Spalten-Row, Icons statt Emoji 🤖) im Details-Tab zusammengefasst. Die 4 konkurrierenden Vollflächen-Buttons sind damit ersetzt durch ein klares Primär-/Sekundär-/Utility-Muster.
- **Icons auf Action-Buttons** — Lucide-Icons (`download`, `terminal`, `layers`, `rocket`) statt Text-only für schnellere visuelle Erkennung.

---

## [3.43.1] — 2026-04-13

### Changed
- **Sidebar-Sektionen als Cards** — `.demo-section` hat jetzt einen dezenten Card-Look (heller Hintergrund `#f8fafc`, 1px Border, 8px Border-Radius, subtle Shadow). Statt thin-line-Separatoren sind Farbe/Schrift/Buttons und alle anderen Sektionen visuell klar abgeteilt, schneller wahrnehmbar.

---

## [3.43.0] — 2026-04-13

### Added
- **Kategorien-Tabs im Konfigurator** — Farben, Schriften und Buttons sind jetzt in Tabs pro Kategorie gegliedert (kleine Chips über dem Grid). Spart ~60% vertikalen Platz in der Sidebar und macht die Auswahl künstlerisch statt technisch.
  - **Farben (5 Tabs):** Warm · Grün · Blau · Neutral · Neon (24 Swatches)
  - **Schriften (5 Tabs):** Sans · Serif · Display · Verspielt · Mono (**alle 27 Schriften** — 11 fehlende im Picker ergänzt: contrast, editorial, elegant, humanist, modern, mono, playful, rounded, serif, survival, system)
  - **Buttons (5 Tabs):** Eckig · Rund · Soft · Outline · Special (**alle 24 Buttons** — 10 fehlende ergänzt: bold, ghost, outline, outline-thin, outline-elegant, rounded, sharp, soft, tactical, tech)
- **Auto-Tab-Switch bei Preset-Wechsel** — Beim Anwenden eines Presets oder Laden via URL-Hash wechselt der Tab automatisch in die Kategorie der aktiven Karte.
- **KI-Refinement Ergebnis-Panel** (aus v3.42.2) — Schwebendes Panel rechts oben zeigt nach dem KI-Klick die neuen Hero/About/Services/SEO-Texte + Links zu den Sektionen (`_showRefineResults` in `js/konfigurator.js`).

### Fixed
- **refine.php Python-venv-Pfad** (aus v3.42.1) — Hart verdrahtet auf `/home/pawbot/core/venv/bin/python3` (vorher relativer Pfad `$scannerDir/../core/venv/bin/python3`, was auf server7 ins Leere zeigte und KI-Refinement stillschweigend fehlschlagen ließ).

---

## [3.42.0] — 2026-04-12

### Added
- **KI optimieren Button im Konfigurator** — Neuer "KI optimieren" Button in der Struktur-Sidebar (nach dem Button-Picker). Aktiviert sich nach erfolgreichem Scan. Ruft `ScannerClient.refine()` auf und merged verfeinerte Hero/About/Services-Texte direkt in die Vorschau.
- **ScannerClient.refine()** — Neue Methode in `scanner-client.js` für POST-Requests an `/api/v1/refine` (via scan-proxy).
- **scan-proxy: refine-Pfad** — `api/scan-proxy.php` Whitelist um `refine` erweitert.

---

## [3.41.0] — 2026-04-12

### Added
- **Icon Picker im Konfigurator** — Dropdown nach dem Button-Grid in der Sidebar mit 17 Lucide-Icons (arrow-right, chevron-right, phone, mail, calendar, download, external-link, heart, star, check, search, user, home, map-pin, shield, zap, globe). Icon wird live in alle `.hero-ctas .btn` Buttons eingefügt.

---

## [3.40.0] — 2026-04-12

### Changed
- **button-test.html komplett neugeschrieben** — Umfassende Showcase-Seite mit Palette-Switcher (alle 24 Paletten), Sizes-Section, Color-Variants, Icons mit Lucide, States (normal/loading/disabled/success) und Module Preview Grid mit computed-style Capture

---

## [3.39.0] — 2026-04-12

### Added
- **Semantic Button Colors** — `.btn-success`, `.btn-danger`, `.btn-warning` Klassen in `base.css` mit Outline-/Ghost-Varianten (kombinierbar: `.btn-outline.btn-success` etc.)
- **Button Disabled State** — `.btn:disabled` / `.btn.btn-disabled` mit opacity, cursor-not-allowed, pointer-events: none
- **Button Loading Spinner** — `.btn-loading` zeigt animierten Spinner, transparent für ghost/outline Varianten
- **Button Success Flash** — `.btn-success-flash` + `window.btnSuccess(btn, ms)` Helper in `shared.js` — zeigt Checkmark-Icon, revertiert nach Ablauf automatisch
- **Focus Visible** — `.btn:focus-visible` mit outline für Keyboard-Navigation

---

## [3.38.0] — 2026-04-12

### Changed
- **Hero-Buttons respektieren Button-Module** — Safety-Net (Spezifitaet 0,5,0) aus base.css entfernt. Jedes der 24 Button-Module zeigt jetzt seinen eigenen Stil im Hero.
- **base.css Hero-Kontrast erweitert** — btn-outline und btn-secondary werden auf dunklen Hero-Hintergruenden jetzt automatisch weiss dargestellt (zusaetzlich zu btn-ghost)
- **6 Module mit Hero-Kontrast-Regeln** — bold, tactical, tech, minimal-link, cta-arrow, tech-angle haben eigene Dark-Hero-Regeln fuer Sichtbarkeit auf Bild-Hintergruenden
- **Playwright-Test** — `tests/hero-buttons-test.mjs` prueft alle 24 Module auf fullscreen + split Hero (48 Tests)

---

## [3.34.0] — 2026-04-12

### Added
- **Website-Download im Konfigurator** — der "Website generieren"-Button erzeugt jetzt tatsaechlich ein ZIP mit der kompletten Website (Home + Unterseiten + CSS/JS). Die Scan-Daten werden serverseitig in das SiteGenerator-Content-Format uebersetzt und via `/api/v1/generate` verarbeitet.
- `_buildContentFromScan()` — Adapter-Funktion die Scanner-Daten (hero_image, selected.about, selected.services, contact, colors) in das content-Format mapped das SiteGenerator.php erwartet
- `_cleanPageText()` — entfernt Navigations-Prefixe aus Scanner-Texten (die ersten Zeilen sind oft kurze Nav-Labels in Grossbuchstaben)
- `_extractServiceItems()` — splittet Fliesstext in einzelne Service-Card-Items (Titel + Text)
- `_findPrimaryColor()` — findet die erste brauchbare Farbe aus `scan.colors` (ueberspringt Weiss/Schwarz, wandelt rgb() in hex um)

### Changed
- `_onGenerate()` ist nicht mehr ein Clipboard-Copy sondern ruft `/api/v1/generate` auf und startet den ZIP-Download
- `konfigurator.html` — Cache-Buster v=3.33.0 -> v=3.34.0

---

## [3.33.0] — 2026-04-11

### Changed
- **content-injector.js** — `_injectPageContent` nutzt jetzt zuerst `scan.selected.{about,services}` (Scanner v1.6.0+), fällt nur noch zur Iteration über `pages[]` zurück wenn das Feld absent ist
- **About-Section-Bild** — Reihenfolge: `scan.selected.about.image` → `_getImagesByRole("about")` → `contentImages[1]` Index-Fallback
- `konfigurator.html` — Cache-Buster v=3.32.0 → v=3.33.0

---

## [3.32.0] — 2026-04-11

### Added
- **Services-Cards Injection** — `content-injector.js` füllt jetzt `.services-card img` / `.service-item img` / `.service-card img` / `.services-grid img` Elemente mit den Scan-Bildern die `role === "services"` tragen (Scanner v1.5.0+)
- Helper `_getImagesByRole(scanData, role)` — Role-basierter Bild-Filter mit Fallback zu leerem Array für alte Scans

### Changed
- **About-Section-Bild** bevorzugt jetzt `role === "about"` Bilder über die bisherige `contentImages[1]` Index-Logik. Zero Regression: wenn kein role-getaggtes Bild existiert, greift der alte Codepfad
- `konfigurator.html` — Cache-Buster von `v=3.31.3` auf `v=3.32.0`

---

## [3.31.3] — 2026-04-11

### Changed
- **content-injector.js** — Hero-Bild-Auswahl nutzt jetzt `scan.hero_image.src` wenn der Scanner dieses Feld geliefert hat (Scanner v1.4.0+). Fällt auf die bestehende `contentImages[0]` Heuristik zurück, wenn das Feld absent oder malformed ist. Zero Regression für alte Scans.
- **content-injector.js** — Hero-Injection-Guard nutzt jetzt `if (heroImg)` statt `if (contentImages.length > 0)`, sodass Sites die nur `scan.hero_image` liefern aber keine anderen Content-Bilder haben trotzdem ihr Hero injiziert bekommen.
- `konfigurator.html` — Cache-Buster von `v=3.31.2` auf `v=3.31.3` für konfigurator.css, scanner-client.js, content-injector.js, konfigurator.js

---

## [3.31.2] — 2026-04-10

### Fixed
- **content-injector.js** — Title-Shortening bricht nicht mehr mitten in Wort-Bindestrichen: `"Smart-Kit"` bleibt jetzt erhalten, nur Separatoren mit umgebendem Whitespace (` – `, ` | `, ` - `) werden als Split-Punkt erkannt

---

## [3.31.1] — 2026-04-10

### Fixed
- **content-injector.js** — Nav-Labels, About- und Services-Titel werden beim ersten Trennzeichen (`–`, `-`, `|`) gekürzt, damit lange Page-Titel wie `"Leistungen – SSI | Webhosting, …"` als `"Leistungen"` erscheinen. Nav-Labels werden zusätzlich hart auf 25 Zeichen begrenzt

---

## [3.31.0] — 2026-04-10

### Fixed
- **content-injector.js** — About/Services-Sections bleiben nach Inject erhalten: `_setAllText` durch `_setTextAndLock` ersetzt, sodass `applyLang()` die injizierten Scan-Texte nicht mehr überschreibt
- **content-injector.js** — Home-Dedup in Navigation: Pages mit gleichem Titel wie die Homepage (z.B. `/index.html`) werden jetzt ebenfalls aus der Nav gefiltert
- **content-injector.js** — Hero-Bild in allen Hero-Varianten: Split-Layout nutzt `<img src>`, Fullscreen/Banner/Veil nutzen `background-image` — beide Wege werden jetzt bespielt

### Changed
- **content-injector.js** — Fallback-Titel für About/Services: wenn der Scan keine dedizierte Seite findet, werden jetzt "Über uns" und "Unsere Leistungen" statt der generischen Template-Platzhalter angezeigt

---

## [3.19.7] — 2026-04-04

### Fixed
- **demo.html** — FOUC (Flash of Unstyled Content) behoben: Blocking-Script im `<head>` parsed Hash und setzt CSS-URLs per `document.write` VOR dem ersten Render. Kein weißer Flash mehr bei URL mit Hash-Parametern.

---

## [3.19.6] — 2026-04-04

### Added
- **after-fix-v2.png** — Screenshot-Dokumentation nach Logo-Fix

---

## [3.19.5] — 2026-04-04

### Fixed
- **base.css** — Logo-Overlay in Navigation behoben: `flex-shrink: 0`, `white-space: nowrap` und `gap` auf `.nav-inner` verhindern, dass Logo und Menü-Items sich überlagern

---

## [3.19.4] — 2026-04-04

### Fixed
- **demo.html / shared.js** — Release-Bump v3.19.4

---

## [3.19.3] — 2026-04-04

### Fixed
- **demo.html** — Release-Bump nach IIFE-Scope-Fix und Tab/Quick-Preset-Korrekturen

---

## [3.19.2] — 2026-04-04

### Fixed
- **demo.html** — `switchSidebarTab`, `applyPreset`, `exportConfig` als `window.*` exponiert, da sie innerhalb einer IIFE definiert waren und durch `onclick`-Attribute im HTML nicht erreichbar waren (ReferenceError)

---

## [3.19.1] — 2026-04-04

### Changed
- **VERSION** — Patch-Release nach v3.19.0 (Config-Export, 4-Tab-Sidebar)

---

## [3.19.0] — 2026-04-04

### Changed
- **demo.html** — Sidebar in 4 Tabs gegliedert: Presets / Struktur / Stil / Details
- Struktur-Tab: Layout, Hero, Max-Breite, Menü-Layout
- Stil-Tab: Farbe, Charakter, Schrift, Buttons, Dichte, Animation
- Details-Tab: Nav-Verhalten, Nav-Stil, Footer, Theme, Sprache, Config-Export
- **Config Export** — Auto-Copy in Zwischenablage mit Toast-Feedback „✓ Kopiert"

---

## [3.18.0] — 2026-04-04

### Added
- **demo.html** — 6 Quick-Presets in der Sidebar: Corporate, Kreativ, Minimal, Tech, Natur, Neon
- Jeder Preset setzt alle Parameter gleichzeitig (Layout, Hero, Farbe, Charakter, Font, Buttons,
  Nav-Stil/Verhalten/Layout, Footer, Spacing, Animation, Breite, Theme)
- UI-Controls (Selects + Buttons) werden bei Preset-Wahl synchron aktualisiert
- Aktiver Preset wird visuell hervorgehoben (goldener Rahmen)

---

## [3.17.1] — 2026-04-04

### Fixed
- **VERSION** — Datei zeigte noch 3.16.0 statt 3.17.0 (nicht beim letzten Release mitgekommen)

---

## [3.17.0] — 2026-04-04

### Changed
- **demo.html** — Sidebar wechselt von Overlay auf Push-Modus: Content und fixe Nav werden
  seitlich verschoben statt überlagert (`margin-right` auf `body`, `right` auf `.site-nav`)
- **demo.html** — Tab-Button zeigt jetzt Pfeil-Symbol `›` mit Rotation-Animation statt statischem "Demo"-Text

---

## [3.16.0] — 2026-04-04

### Fixed
- **demo.html** — alle internen IDs und Funktionen von `softness-*` auf `charakter-*` umbenannt
  (Link-ID, Select-ID, JS-Funktion, Event-Listener, URL-State-Key, Kombinations-Counter)
- **Config-Export** — Schlüssel war `softness`, jetzt korrekt `charakter` (konsistent mit config.json)
- **URL-State** — Fallback-Wert war `'balanced'` (legacy, existiert nicht mehr), jetzt `'neutral'`
- **Versionsangaben** — demo.html Title, Sidebar-Label, alle CSS-Cache-Buster auf v3.16.0
- **shared.js** — Version-Kommentar auf v3.16.0

### Removed
- **softness/balanced.css** — Legacy-Datei, ersetzt durch `neutral.css`
- **softness/raw.css** — Legacy-Datei, ersetzt durch `kantig.css`
- **softness/soft.css** — Legacy-Datei, ersetzt durch `sanft.css`

---

## [3.15.0] — 2026-04-04

### Changed
- **Charakter-System** (ehemals "Softness/Zartheit") — 5 Stufen statt 3:
  - `elegant` (NEU) — maximale Rundung, Glow-Schatten, Pill-Buttons, Luxus-Feeling
  - `sanft` (war `soft`) — primärfarb-getönte Schatten, große Rundung
  - `neutral` (war `balanced`) — moderater Standard
  - `markant` (NEU) — wenig Rundung, klare Kanten, definierte Borders
  - `kantig` (war `raw`) — null Rundung, keine Schatten, harte Kanten
- **Farbprofile** — 8 neue Presets (23 total):
  navy, wine, coral, olive, mint, slate, lavender, charcoal
- **config.json** — Feld `softness` umbenannt zu `charakter`, neue Optionen dokumentiert
- **Pipeline** — Charakter-Leitfaden im Generierungs-Prompt aktualisiert,
  Hinweis dass Generator eigene Farben in theme.css setzen kann

### Fixed
- **demo.html** — Version-Anzeige auf v3.15.0 aktualisiert (zeigte noch v3.13.8)
- **demo.html** — Charakter-Auswahl zeigt jetzt alle 5 neuen Optionen (Elegant/Sanft/Neutral/Markant/Kantig)
- **demo.html** — Farb-Select zeigt alle 23 Farbprofile inkl. der 8 neuen

### Note
- Alte Dateinamen (soft.css, balanced.css, raw.css) bleiben als Kompatibilität erhalten
- Neue Dateinamen (elegant.css, sanft.css, neutral.css, markant.css, kantig.css) sind die empfohlenen

---

## [3.14.0] — 2026-04-03

### Changed
- **Navigation** — `.nav-inner` Container eingeführt:
  - Nav-Content (Logo, Links, Hamburger) wird jetzt durch `max-width` begrenzt
  - Auf breiten Screens (>1200px) bleibt der Inhalt zentriert statt gestreckt
  - Vergleichbar mit PawBot-Navleiste
  - `--max-width` in theme.css überschreibbar für site-spezifische Breiten
- **Kontaktseite** — Layout-Reihenfolge getauscht:
  - Kontaktdaten jetzt links, Formular rechts (natürlicher Lesefluss)
- **Width-System** — `compact.css` nutzt jetzt `.nav-inner` statt `.site-nav` Padding-Hack

---

## [3.13.8] — 2026-04-03

### Changed
- **Pricing Cards** — komplett überarbeitetes Design:
  - Grüne Kreis-Checkmarks statt schlichte ✓-Zeichen
  - Keine Trennlinien zwischen Features (cleaner Spacing)
  - "EMPFOHLEN"-Badge schwebt über der Featured-Card (absolute Position)
  - Full-Width CTA-Buttons am Card-Ende
  - Dezenter Glow-Effekt um Featured-Card
  - Links-Ausrichtung statt zentriert
- **Formulare** — modernere Input-Felder:
  - Größeres Padding (0.875rem statt 0.75rem)
  - `bg-alt` Hintergrund, wechselt bei Focus auf `bg`
  - Stärkerer Focus-Ring (0.25rem statt 0.1875rem)

---

## [3.13.7] — 2026-04-03

### Added
- **4 Menü-Layout-Varianten** (`navLayout` Dimension):
  - `standard` — Logo links, Items rechts (Default, keine Overrides)
  - `centered` — Items zentriert, CTA abgetrennt rechts
  - `minimal` — Nur Logo + Hamburger, auch am Desktop
  - `club` — Akzentlinie, Uppercase-Items, dezente Trenner (Gastronomie/Events)
- CTA-Button "Jetzt anfragen" in Demo-Navigation
- `navLayout` in Config-Export aufgenommen

---

## [3.13.6] — 2026-04-03

### Added
- **4 Neon/Vibrant Farb-Presets** — ideal für Tech/Dark Theme:
  - `lime` — Neon-Grün (`#22c55e`)
  - `cyan` — Electric Cyan (`#06b6d4`)
  - `electric` — Electric Indigo-Blau (`#6366f1`)
  - `neon-pink` — Hot Pink (`#ec4899`)
- Kombinations-Counter springt auf **~99,5 Mio.** (war ~73 Mio. bei 11 Farben)

---

## [3.13.5] — 2026-04-03

### Added
- **Tech Theme** (`theme=tech`) — ultra-dunkles Blauschwarz (`#0a0a0f`), kühl-blaue Borders, inspiriert von pawbot.ssi.at. Demo-Button: "⚡ Tech"
- **Minimal-Hero Glow** — Radiales Glow-Overlay bei `theme=tech` und `theme=dark` (pawbot.ssi.at-Stil: weicher Lichtschein hinter dem Titel)
- **Kombinations-Counter** — Demo-Sidebar zeigt Gesamtzahl möglicher Designs (dynamisch aus DOM berechnet); aktuell ~97 Mio. Kombinationen

---

## [3.13.4] — 2026-04-03

### Added
- **Warm Theme** — drittes Theme neben Hell/Dunkel, inspiriert von survivaltraining.at. Warme Creme-Töne (`#f5f2eb`) statt Kalt-Weiß, Text in warmem Dunkelbraun, Borders mit Ocker-Tint. Demo-Switcher: "☕ Warm"-Button. URL-Parameter `theme=warm` funktioniert.
- `base.css` — Nav-Overrides für `[data-theme="warm"]` (analog zu Dark-Overrides)
- URL-State: `theme`-Lesung nutzt jetzt `getAttribute` statt `hasAttribute` — liest auch `warm` korrekt aus

---

## [3.13.3] — 2026-04-03

### Changed
- **Split-Hero** — `min-height` von `100vh` auf `70vh` reduziert. Wirkt kompakter und weniger erdrückend; nächste Section wird sofort sichtbar. Entspricht der üblichen Praxis für Split-Layouts

---

## [3.13.2] — 2026-04-03

### Fixed
- **Veil-Hero heller Schleier** — Softness-Presets (balanced, soft, raw) überschrieben den Veil-Overlay mit dunklem Gradient via `!important`. Fix: `.hero:not(.hero--veil) .hero-bg::after` in allen 3 Presets. Veil-Hero zeigt jetzt korrekt den weißen Schleier (survivaltraining.at-Stil)

---

## [3.13.1] — 2026-04-03

### Fixed
- **Modern-Layout + Veil/Fullscreen-Hero** — `section`-Mindesthöhe (60vh) gilt jetzt nur noch für `:not(.hero)`; Hero-Sektionen behalten ihre eigene Höhe (100vh)

---

## [3.13.0] — 2026-04-03

### Fixed
- **Magazine-Layout** — Komplett überarbeitet: keine sichtbaren Rahmen, kein 4px-Akzentbalken, keine Trennlinien bei Stats. Stattdessen subtile Schatten, leichte Rundungen, mehr Whitespace
- **Split-Hero** — Layout-Bug behoben (`.hero { display:flex }` aus base.css überschrieb `display:grid`); Bild füllt jetzt volle Zeilenhöhe; Gradient-Blend-Edge und Primärfarb-Tint auf Textseite
- **Hero-Hintergrund** — `section:nth-of-type()` in Modern, Classic und Magazine auf `:not(.hero)` beschränkt; Hero-Gradienten werden nicht mehr überschrieben
- **Classic Layout** — `.grid-3` auf `repeat(3, 1fr)` korrigiert (war `1fr 1fr`)
- **Karten-Höhen** — `align-items: start` → `align-items: stretch` in allen Grid-Klassen; Karten in einer Zeile sind jetzt immer gleich hoch

### Summary
Umfassende QA-Runde: 15 Layout×Hero-Kombinationen getestet. Alle Karten gleich hoch, alle Hero-Hintergründe korrekt, Magazine-Layout luftig und modern.

---


## [3.12.2] — 2026-04-03

### Fixed
- **Minimal-Hero** — Kreis-Dekorationen entfernt; Hintergrund jetzt mit elliptischen Radial-Gradient-Blobs (Primärfarbe 18%/10% Opacity) statt sichtbarer Kreisringe
- **Minimal-Hero** — `.hero-decoration` auf `display: none` gesetzt; Veil/Tinted-Varianten beibehalten

### Summary
Minimal-Hero ist jetzt wirklich minimalistisch — kein visueller Lärm, nur subtile Farb-Tiefe.

---


## [3.12.0] — 2026-04-03

### Added
- **Pricing-Section** — 3-Spalten Preistabelle mit `.pricing-card`, `.pricing-featured` (Highlight-Border), `.pricing-badge`, `.pricing-amount`, `.pricing-features` (Checkmark-Liste)
- **URL-State** — Demo speichert alle Einstellungen als URL-Hash (`#layout=modern&color=blue&...`); Link ist direkt teilbar und wiederherstellbar
- **pipeline.sh** — Erweiterte CSS-Klassen-Referenz: Nav-Stile (`nav-dark`, `nav-colored`, `nav-glass`), Footer-Stile (`footer-minimal`, `footer-colored`), Sektionen (`.section-veil`, `.section-alt`), Stats, Reveal
- **config.json** — Vollständig dokumentierte Optionen: `navStyle`, `footerStyle`, `spacing`, `animation` inkl. Branch-Hints; 11 Farben, 8 Fonts, neue Hero-Varianten

### Summary
Pipeline-Generator kennt jetzt alle CSS-Klassen des aktuellen Endoskeletons.
Demo-Links sind per URL teilbar — Layout, Farbe, Font, alle Switcher im Hash.

---

## [3.11.0] — 2026-04-03

### Added
- **Spacing-Presets** (`spacing/`): Compact, Normal, Spacious — steuern `--space-*` Variablen
- **Animation-Presets** (`animation/`): None, Subtle, Dynamic — steuern Scroll-Reveal-Verhalten
- **5 neue Farben** (`colors/`): Brown, Forest, Gold, Pink, Gray — insgesamt 11 Farbpaletten
- **3 neue Schriften** (`fonts/`): Elegant (Playfair+Lato), Mono (JetBrains), Rounded (Nunito) — insgesamt 8 Fonts
- **Export-Button** in Demo-Sidebar — zeigt aktuelle Einstellungen als JSON-Snippet (Klick kopiert)
- **3 neue Demo-Sektionen**: Testimonials (3 Cards), FAQ (Accordion), Gallery (Projekt-Karten)
- Demo-Sidebar: Dichte-, Animation-, Footer-Stil-Switcher

### Summary
Endoskeleton bietet nun ein Konfigurations-Spektrum von **~45.000 Kombinationen**:
3 Layouts × 5 Heroes × 11 Farben × 3 Softness × 3 Spacing × 3 Animation × 8 Fonts × 8 Buttons × 4 Nav-Behavior × 4 Nav-Style × 4 Footer-Style × 2 Themes

---

## [3.10.0] — 2026-04-03

### Added
- **Footer-Stile**: 4 Varianten via CSS-Klassen auf `.site-footer`:
  - `dark` (Standard) — dunkler Hintergrund
  - `light` (`site-footer--light` / `footer-light`) — heller Hintergrund
  - `minimal` (`footer-minimal`) — zentriert, kompakt, nur Logo + Tagline
  - `colored` (`footer-colored`) — Primärfarbe als Hintergrund
- Demo-Sidebar: Footer-Stil-Buttons (Dark/Light/Minimal/Color)

---

## [3.9.0] — 2026-04-03

### Added
- **Nav-Stil**: 4 visuelle Varianten — `light` (Standard), `dark`, `colored`, `glass`
  - CSS-Klassen: `nav-dark`, `nav-colored`, `nav-glass` auf `.site-nav`
  - Konfigurations-Key: `navStyle` in `SITE_CONFIG`
- **Shrink**-Behavior: Nav wird beim Scrollen kleiner (Höhe + Schrift)
- Demo-Sidebar: Nav-Stil-Buttons (Light/Dark/Color/Glass) + Shrink-Option

### Fixed
- **Transparent-Bug**: `.scrolled` hat nun `:not(.nav-transparent)` — wird nicht mehr weiß bei 20px Scroll
- **SITE_CONFIG undefined**: `window.SITE_CONFIG` wird im Demo-Script initialisiert bevor es verwendet wird
- Nav-Wechsel im Demo wirkt sofort (via `window._applyNavState()`) ohne auf Scroll zu warten

---

## [3.8.0] — 2026-04-03

### Changed
- **Demo: Toolbar → Sidebar** — Demo-Controls von oben nach rechts verschoben (fixed, aufklappbar)
- Echter `#site-header` ist jetzt sichtbar — Header/Nav-Verhalten live testbar
- Sidebar hat Tab-Button zum Ein-/Ausklappen

---

## [3.7.0] — 2026-04-03

### Added
- **Nav Behavior** — 3 Modi via `SITE_CONFIG.navBehavior`:
  - `sticky` (Standard) — immer sichtbar, Schatten ab 20px Scroll
  - `autohide` — versteckt sich beim Runterscrollen (`transform: translateY(-100%)`), kommt beim Raufscrollen zurück
  - `transparent` — startet transparent über Hero (Logo/Links weiß), wird solid nach 80px Scroll
- **Demo-Toolbar** — neues Nav-Dropdown zum Live-Wechseln zwischen den 3 Modi
- `config.json` — `navBehavior` als Option mit `_navBehavior_hints` eingetragen

---

## [3.6.0] — 2026-04-03

### Added
- **`.section-veil`** + **`.section-veil-bg`** — Schleier-Hintergrund für beliebige Sektionen (nicht nur Heroes); Kontaktseite nutzt das automatisch
- **`.form-row`** — 2-spaltig für Vorname/Nachname, responsive → 1-spaltig unter 48rem
- **`.form-checkbox`** — Checkbox + Label inline (Newsletter)

### Fixed
- **`.contact-info`** — `bg-alt` durch `card-bg` + `shadow-md` + `align-self:start` ersetzt; Card war auf Veil-Hintergrund unsichtbar
- **`form-row`** margin-bottom fehlte — Zeile klebte am nächsten Feld
- **`.contact-info p`** Spacing zu groß; jetzt kompakt wie Visitenkarte
- **Demo Kontakt-Section** — Inline-CSS entfernt, `section-veil` + korrekte Klassen
- **kontakt.html** — Vorname/Nachname mit `.form-row`, Kontaktdaten mit `.contact-info`
- **Versionen** — `demo.html` Titel und `base.css` Header auf aktuelle Version synchronisiert

---

## [3.5.0] — 2026-04-03

### Added
- **`.hero--split-veil`** — Split-Variante mit sanftem Bild-Fade zur Textseite statt hartem Schnitt; modernerer, luftigerer Look
- **`.hero--minimal-veil`** — Minimal-Variante mit dezenter Hintergrundbild-Unterstützung; Bild nur als Hauch sichtbar (inspiriert von survivaltraining.at)
- **Scroll-Indikator für Split** — `.hero-scroll` Element analog zu fullscreen/veil

### Fixed
- **`veil.css` Schleier-Farbe** — Hardcoded Warm-Weiß `rgba(245,242,235,...)` durch `color-mix(in srgb, var(--bg) X%, transparent)` ersetzt; respektiert jetzt helle und dunkle Themes

---

## [3.4.0] — 2026-04-03

### Added
- **5 Font-Presets** — `fonts/` Verzeichnis: modern (Inter), system (nativ), serif (Playfair Display), humanist (Nunito), editorial (Cormorant Garamond)
  - `_font_hints` in config.json für automatische Zuordnung nach Branche
- **Zartheitsgrad (Softness)** — 3 Presets: `raw` (kantig, keine Schatten), `balanced` (Standard), `soft` (primärfarb-getönte Schatten, Pill-Buttons)
  - Beeinflusst: Cards, Buttons, Hero-Overlay, Sections, Banner, Blockquote, Divider
- **Banner Hero** — kompakter 52vh Hero-Typ (inspiriert von em-gemeinschaft.ssi.at)
- **Kontaktformular-Sektion** — Grid-2 Layout mit Formular + Kontaktdaten-Card
- **Font-Dropdown** + **Softness-Dropdown** in Toolbar (Zeile 2)
- 8.640 visuelle Kombinationen: 3 Layouts × 4 Heroes × 6 Farben × 8 Buttons × 3 Softness × 5 Fonts

### Fixed
- **Ghost-Button Lesbarkeit** — auf Hero-Bildern mit Backdrop-Blur + semi-transparentem Hintergrund
- **Kontaktformular Styling** — `form-group` statt nicht-existierender `form-field` Klasse

---

## [3.3.0] — 2026-04-03

### Added
- **8 Button-Presets** — `buttons/` Verzeichnis: rounded, soft, sharp, outline, bold, ghost, tech, tactical
  - `tech.css` — abgeschrägte Ecken (clip-path chamfer), inspiriert von ssi.at
  - `tactical.css` — Parallelogramm-Form, inspiriert von survivaltraining.at
- **Demo Toolbar 2-zeilig** — Zeile 1: Layout/Hero/Farbe · Zeile 2: Buttons/Theme/Sprache
- **Button-Select** — Dropdown für 8 Preset-Stile in Toolbar
- **config.json** — Generator-Konfigurationsschema: layout, hero, color, buttons
- 288 visuelle Kombinationen: 3 Layouts × 3 Heroes × 6 Farben × 8 Button-Stile

---

## [3.2.0] — 2026-04-03

### Added
- **6 Farb-Presets** — `colors/` Verzeichnis mit green, blue, orange, teal, red, violet
- **Farb-Switcher in Demo** — live wechselbar via Toolbar-Punkte
- 54 visuelle Kombinationen: 3 Layouts × 3 Heroes × 6 Farben

### Fixed
- **Magazine Layout** — komplette Überarbeitung: flache Cards mit Akzent-Border, eckige Buttons, editoriales Spacing
- **section-dark Bug** — CTA-Section in Magazine und Classic hatte weißen Text auf hellem Hintergrund
- **Stats-Banner** — kein Rahmen mehr, nur Trennlinien + Akzent-Linie oben
- **Demo Toolbar** — CSS Cache-Buster verhindert Cloudflare-Cache-Probleme
- **Weißer Rand** — Toolbar sticky, site-header ausgeblendet, body-padding 0

---

## [3.1.0] — 2026-03-31

### Added
- **3 Layouts**: Modern, Classic, Magazine
- **3 Hero-Stile**: Fullscreen, Split, Minimal
- **Dark Mode** via `data-theme="dark"`
- **i18n** DE/EN via `data-i18n` Attribute
- **Demo-Seite** auf skeleton.ssi.at
- **shared.js** generiert Nav, Footer, Cookie-Banner dynamisch

### Fixed
- Magazine masonry Bug (falsche nth-child Selektor)
- Classic serif Schrift für section-title

---

## [3.0.0] — 2026-03-28

### Added
- Initiales Endoskeleton Template
- base.css mit CSS Custom Properties
- Layout-System (layout-* Klassen auf body)
