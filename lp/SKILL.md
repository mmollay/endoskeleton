---
name: endoskeleton-landingpage
description: Landingpages aus festen Bausteinen bauen, ändern und prüfen (Endoskeleton lp/). Verwenden, wenn eine Landingpage angelegt, ihr Bauplan seite.json befüllt oder geändert, ein Kundenprofil übernommen oder eine Seite vor der Freigabe geprüft werden soll.
---

# Landingpage-Baukasten (Endoskeleton `lp/`)

Eine Landingpage ist ein Ordner mit dem Bauplan `seite.json`, der Versionsmarke `ENDOSKELETON` und der Kopie des
Kundenprofils `profil/`. `lp/bauen.php` baut daraus ohne Netz, KI und Uhr immer dieselben Dateien: `index.html`,
`impressum.html`, `datenschutz.html`, `robots.txt` und `es/` (CSS, JS, Logo, Bilder). Aussehen, Farben, Schriften,
Firma, Rechtstexte und Einwilligung kommen **nur** aus dem Profil — im Bauplan stehen Abschnitte und Texte.

## Ablauf

`php` steht für PHP ab 8.2 mit mbstring: auf server7 `php` (8.3), auf server6 **`php8.2`** (dort ist `php` 8.5 ohne
mbstring).

```bash
php lp/neu.php <sammelordner> <slug> zoom-vortrag          # Ordner, Bauplan aus der Vorlage, Marke, git init
php lp/profil-uebernehmen.php <seite> <sammelordner>/_profil  # Profil in die Seite kopieren (nur so ändert es sich)
# seite.json füllen: jede Lücke {{…}} ersetzen
php lp/bauen.php <seite>                                   # Exit 0 gebaut, 1 Befunde, 2 technischer Fehler
php lp/pruefen.php <seite>                                 # vor jeder Freigabe; --heute JJJJ-MM-TTTHH:MM für Tests
# --felder (bauen.php und pruefen.php, ab 3.74.0): nur für die Vorschau „Direkt im Bild bearbeiten“ — jedes Textstück trägt
# data-lp-feld="bausteine.<Stelle>.<pfad>"; die ausgelieferte Seite baut immer ohne --felder
php lp/sammelordner.php <sammelordner>                     # .htaccess des Sammelordners (404-Sperren, kein Cache)
```

Befunde kommen als JSON-Lines `{art, pfad, technik, kunde}`: `sperrend` verhindert Bau bzw. Freigabe, `hinweis` ist
zum Gegenlesen. `kunde` nennt den Abschnitt mit Nummer und Namen und ist für den Kunden geschrieben.

Checkliste (Barrierefreiheit, Formulare): `php lp/checkliste.php <seite>` liest nur die gebaute Seite und `seite.json` und
ändert die Befunde von `lp/pruefen.php` nie. JSON-Lines `{art, bereich, pfad, technik, kunde}`, `bereich` ist `barrierefreiheit`
oder `formular`; `mangel` (Exit 1) ist ein sicherer Verstoß, `hinweis` (Exit 0) zum Gegenlesen. Darum: jedes Bild beschreiben
(kein Dateiname, nicht nur „Foto“, höchstens 150 Zeichen; Schmuck nur mit `"dekorativ": true`), Knopftexte nennen das Ziel
(nicht „hier“ oder „Mehr“). Im Formular gilt jedes Feld ohne „(freiwillig)“ in der Beschriftung als Pflicht. Den Kontrast prüft der Bau.

Im Profil optional: `--lp-logo-hoehe` (Höhe des Logos im Kopf, Vorgabe `3rem`).

Bestehende Seiten baut immer der Stand ihrer Marke:
`/home/pawbot/projects/endoskeleton-versionen/<Marke aus ENDOSKELETON>/lp/bauen.php`.

## Regeln für den Bauplan

- Nur Bausteine aus dem Katalog unten, nur ihre Felder. Unbekanntes wird abgelehnt.
- Der Kopfbereich (`hero`) steht genau einmal und zuerst; er trägt die einzige H1.
- Texte sind reiner Text: Leerzeile = neuer Absatz, `**fett**` ist die einzige Auszeichnung, echte Umlaute. Adressen im Text (`www.…`,
  `https://…`, E-Mail-Adressen) werden zum Link, wenn der Host in `link_hosts` steht — dafür kein Markdown-Link und kein HTML.
- Links nur in Knöpfen (`knopf.ziel`) und Quellen (`url`): `#anker` auf der Seite oder `https://` auf einen Host aus
  `link_hosts` des Profils.
- Bilder: `bestand/<datei>` aus `profil/bilder/` (Alt-Text aus `bilder.json`) oder `img/<datei>` im Seitenordner
  (dann `alt` Pflicht, leer nur mit `"dekorativ": true`). WebP, höchstens 400 KB. Bestandsbilder brauchen in
  `bilder.json` `"freigegeben": true`; im Seitenordner liegen nur Bilder, die der Bauplan verwendet.
- Eigenes Video (seit 3.62.0): `video_datei` im Kopfbereich (`bild-rechts`) oder `anbieter` `datei` mit `datei` im Baustein `video`.
  Der Pfad ist immer `vid/eigen-<16 Hexzeichen>.mp4` (nur MP4, höchstens 200 MB, die Datei liegt im Seitenordner und wird vom
  Betreiber angelegt — nie einen Pfad erfinden). Das Bild des Abschnitts ist das Startbild; das Video lädt und startet nie von selbst,
  es gibt keinen Drittanbieter. `video_datei` und `video_kennung` (YouTube) schließen sich aus; im Seitenordner liegen nur Videos,
  auf die der Bauplan verweist.
- Sprungmarken (`anker`): `inhalt` und alles mit `lp-` sind vergeben. Der Abschluss-Knopf führt nur auf eine
  Sprungmarke der Seite.
- Teilen des Seitenlinks (WhatsApp, Telegram, Facebook, LinkedIn, Slack, X): Mit `meta.adresse` (die absolute Adresse
  `https://<host>/` der Live-Seite, vom Betreiber gesetzt, Host aus `link_hosts` oder eine Unteradresse davon) gibt der Bau
  `og:url`, `og:image` (+ Typ, Maße, Alt-Text) und `twitter:card` aus. Das Bild ist `meta.vorschaubild`, sonst das Bild des
  Kopfbereichs; der Bau macht daraus `es/vorschau.jpg` (JPEG, 1200 × 630, aus der Mitte zugeschnitten, höchstens 300 KB —
  WebP liefern nicht alle Server mit Content-Type und nicht alle Netzwerke lesen es). Ohne Bild oder Adresse gibt es keine
  Bildkarte, nie eine kaputte. Eine Seite, die nicht in Suchmaschinen erscheinen soll, bekommt mit Karte eine robots.txt,
  die nur den Link-Vorschau-Crawlern erlaubt, sie zu lesen (sonst zeigen Facebook, LinkedIn, X und Slack nichts).
  Ohne `meta.adresse` bleibt `meta.vorschaubild` ohne Wirkung (die Prüfung weist darauf hin).
- Termine als `JJJJ-MM-TTTHH:MM` (Wiener Zeit). Gebaut werden alle; vergangene blendet `lp.js` aus. Sind alle vorbei,
  sperrt die Prüfung.
- Ohne `formularziel` im Profil ist das Anmeldeformular sichtbar gesperrt und die Freigabe gesperrt.
- Das Formularziel antwortet immer mit 303 zurück auf die Seite: `?anmeldung=ok|fehler#anmeldung`. `lp.js` zeigt
  dann den Dankestext (`danke`, ein ganzer Satz) mit dem festen Zusatzsatz „Falls du schon angemeldet warst, bekommst
  du keine neue E-Mail.“ oder „Fehler“ (Texte fest, du/Sie aus dem Profil) und fokussiert ihn — das bringt ihn ins
  Bild, die Sprungmarke nimmt `lp.js` aus der Adresse. Ohne JavaScript gibt es auf der Seite keine Rückmeldung: Der
  Browser springt nur zum Formular, ein `<noscript>`-Hinweis verweist auf die E-Mail.
- Datenschutz: Die Seite verrät nie, ob eine Adresse schon auf der Liste steht — keine Meldung „bereits angemeldet“.
  Ein `?anmeldung=bereits` (älterer Stand der Weiterleitungsstelle) zeigt `lp.js` genau wie `ok`.
- Die Anmeldung trägt immer `"anker": "anmeldung"` (Ziel des Rücksprungs); sonst sperrt die Prüfung.
- Zwei Häkchen (3.55.0): Die Pflicht-Einwilligung (`einwilligung` des Profils) deckt nur Zugangslink und Erinnerung.
  Trägt die Anmeldung `"newsletter": true`, steht darunter ein zweites, freiwilliges Häkchen `newsletter` (nie Pflicht, nie
  vorangehakt, „(freiwillig)“ im Label) mit dem Text `einwilligung_newsletter` des Profils, sonst „Ja, ich möchte zusätzlich
  Neuigkeiten von <Name> per E-Mail bekommen. Jederzeit abbestellbar.“; seine Kurzsumme geht als `newsletter_kurz` mit.
  `newsletter` setzt der Betreiber (das Panel, wenn eine Newsletter-Gruppe gewählt ist) — nie selbst setzen oder entfernen.
- Meta-Pixel (3.73.0): Mit `meta.meta_pixel_id` (nur Ziffern, 10–20 Stellen; setzt der Betreiber, nie der Kunde) zeigt jede Seite ein
  Banner „Cookies für Anzeigen“ unten mit „Zustimmen“ und „Ablehnen“ (gleich gewichtet, nichts vorausgewählt) und in der Fußzeile den
  Knopf „Cookie-Einstellungen“ (Widerruf). Erst nach „Zustimmen“ lädt `lp.js` `connect.facebook.net` (PageView, nach erfolgreicher Anmeldung
  Lead); ohne Zustimmung oder ohne ID geht keine Anfrage an Meta. Die Wahl liegt nur nach einem Klick im Web-Speicher (je Pixel-ID). Text:
  `einwilligung_pixel` des Profils (20–600 Zeichen), sonst ein fester Text, der Meta nennt. Die Datenschutzerklärung des Profils muss
  „Meta“ nennen, sonst sperrt die Prüfung.
- Google Analytics 4 (3.87.0): Mit `meta.ga4_id` (nur die Mess-ID `G-` und 4–12 Großbuchstaben/Ziffern; setzt der Betreiber; nie ein Tag
  Manager) zeigt die Seite dasselbe Banner — mit Pixel EINES für beides („Cookies für Anzeigen und Statistik“), ohne Pixel „Cookies für Statistik“.
  Erst nach „Zustimmen“ lädt `lp.js` `www.googletagmanager.com/gtag/js` mit der Mess-ID (nach erfolgreicher Anmeldung `generate_lead`); „Ablehnen“
  oder der Widerruf schalten GA4 ab und löschen seine Cookies. Die Wahl liegt je Pixel UND Mess-ID im Web-Speicher (eine alte Zustimmung nur für
  das Pixel gilt nicht für GA4). Die Datenschutzerklärung bekommt den Absatz „Google Analytics“, wenn das Profil ihn nicht selbst hat; ein
  eigener Bannertext (`einwilligung_pixel`) muss dann Google nennen, sonst sperrt die Prüfung.
- Statistik (3.56.0): `lp.js` zählt anonym Aufruf, Formularbeginn und Absenden beim Panel (Formularziel `…/lp/anmelden` →
  `…/lp/treffer`) — seit 3.88.0 auch auf einer Seite ohne Anmeldeformular: Der Rahmen gibt Liste und Zähl-Adresse am `<body>` der Seite aus
  (`data-lp-liste`, `data-lp-zaehlen`; Liste aus dem Baustein „anmeldung“, auch abgeschaltet), dort zählt `lp.js` Aufruf und Verlassen — ohne Cookies, ohne Web-Speicher, ohne Kennung des Besuchers; gesendet werden nur Verweiser-Host, UTM
  und Fensterbreite; beim Verlassen der Seite (3.57.0) einmal auch die sichtbare Zeit (ganze Sekunden, höchstens 3600) und
  die Scrolltiefe (0 | 25 | 50 | 75 | 100 %). Es gibt dafür keine Einstellung. Abmeldung einer Seite: `data-lp-statistik="aus"` am `<body>` (Do Not
  Track und Global Privacy Control beachtet `lp.js` immer). Die Datenschutzerklärung der Seite (`rechtliches/datenschutz.txt`
  im Profil) sollte es nennen, z. B.: „Wir zählen Aufrufe dieser Seite anonym — ohne Cookies und ohne Speicherung Ihrer
  IP-Adresse.“ Den Wortlaut vorher mit der Gegenstelle abgleichen (auch ein Webserver-Protokoll führt Adressen).
- Heatmap (3.89.0): Unter denselben Bedingungen und Abschaltern schickt `lp.js` beim ersten Verlassen der Seite EINMAL die Nachricht „heatmap“ an
  dieselbe Zähl-Adresse — dasselbe Format wie das Heatmap-Skript der SSI-Webseiten: Pfad, Fensterbreite, Scrolltiefe (5-%-Schritte), höchstens 30
  Klicks als Anteil von Breite und Seitenhöhe und höchstens 12 Namen geklickter Links und Knöpfe (`data-heatmap`, `id` oder ihr Text, 40 Zeichen;
  Eingabefelder nie). Keine Cookies, kein Web-Speicher, keine Kennung des Besuchers. Einen Knopf eindeutig benennen: `data-heatmap="name"`.
- Nichts Kundenspezifisches ins Endoskeleton-Repo (es ist öffentlich) — Profile liegen in `lp.<kundendomain>/_profil/`.

## Einen Baustein hinzufügen (wie GRIDKit)

Nur aus Anlass einer echten Seite: Katalogeintrag (nächste Minor-Version) → Vorlage `lp/bausteine/<typ>.php` →
CSS in `lp/lp.css` (nur Tokens) → Fixture je Variante in `lp/musterbuch/` → Test zuerst mit Gegenprobe →
`php ci/musterbuch-bauen.php` und `php ci/skill-bauen.php` → CHANGELOG nennt jede neue Klasse → VERSION zuletzt →
Tag → `scripts/version-ablegen.sh`. Namen von Bausteinen, Feldern und Varianten werden nie umbenannt oder entfernt.

Qualitätsboden (seit 3.70.0, `musterbuch/pruefliste.html` aus `lp/pruefliste.json`): Jeder Baustein besteht hell und dunkel
(`lp/musterbuch/_testprofil-dunkel`), bei 320, 360, 390, 768, 1280 und 1440 px, mit der Tastatur (Fokus sichtbar und nicht verdeckt),
mit „weniger Bewegung“ und im Druck (`ci/browser.js`, dazu `tests/qualitaet.test.php`). Bilder gehen immer über `Kontext::bild()` mit
der Breite ihrer Verwendung (`Kontext::GROESSEN`) — dann bekommen breite Bilder kleinere Fassungen (`srcset`).

## Seiteneinstellungen (`meta`)

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `beschreibung` | zeile | ja | eine Zeile, ≤ 160 Zeichen |
| `vorschaubild` | bilddatei | – | `bestand/…` oder `img/…`; fehlt: beim Teilen des Links erscheint das Bild des Kopfbereichs (ohne Kopfbild: keine Bildkarte) |
| `adresse` | kennung | – | `^https://[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+/\z`; fehlt: die Seite gibt beim Teilen keine Karte aus (og:url, og:image, twitter:card); setzt der Betreiber, nie der Kunde |
| `indexieren` | janein | – | `true` / `false` |
| `anrede` | auswahl | – | eines von `du`, `Sie`; seit 3.86.0; fehlt: die Seite spricht in der Anrede des Profils; nur eintragen, wenn diese Seite anders anredet als das Profil (z. B. Sie auf einem Du-Profil) — gilt für alle festen Sätze des Baukastens, auch das Cookie-Banner |
| `meta_pixel_id` | kennung | – | `^[0-9]{10,20}\z`; seit 3.73.0; fehlt: kein Meta-Pixel und kein Einwilligungsbanner; mit ID zeigt die Seite ein Banner (Zustimmen oder Ablehnen) und lädt das Meta-Pixel erst nach der Zustimmung; die Datenschutzerklärung im Profil muss Meta nennen; nur eintragen, wenn der Inhaber der Seite die ID nennt — nie erfinden |
| `ga4_id` | kennung | – | `^G-[A-Z0-9]{4,12}\z`; seit 3.87.0; fehlt: kein Google Analytics; mit Mess-ID (G-…, kein Tag Manager) zeigt die Seite dasselbe Banner wie für das Meta-Pixel (beides zusammen: ein Banner, eine Wahl) und lädt gtag.js erst nach der Zustimmung; die Datenschutzerklärung bekommt einen Absatz „Google Analytics“, wenn das Profil Google Analytics nicht selbst nennt; nur eintragen, wenn der Inhaber der Seite die Mess-ID nennt — nie erfinden |

## Bausteine (Katalog 3.91.0)

_Erzeugt aus `lp/bausteine.json` mit `php ci/skill-bauen.php` — nicht von Hand ändern._

Jeder Baustein kennt zusätzlich `typ` (Pflicht), `variante` (ohne Angabe die erste) und `anker` (Sprungmarke `[a-z][a-z0-9-]*`, Ziel für Knöpfe `#anker`).

### `hero` — Kopfbereich

Varianten: `bild-rechts`, `bild-hinten`, `schlicht` · seit 3.51.0, geändert 3.81.0 · genau einmal, als erster Abschnitt

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `dachzeile` | zeile | – | eine Zeile, ≤ 100 Zeichen |
| `titel` | zeile | ja | eine Zeile, ≤ 80 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `bild` | bild | bei bild-rechts, bild-hinten | `{"datei": "bestand/…" | "img/…", "alt": …, "dekorativ": true}` |
| `video_kennung` | kennung | – | `^[A-Za-z0-9_-]{11}\z`; nur bei bild-rechts; seit 3.61.0; fehlt: das Bild bleibt ein gewöhnliches Bild; mit Kennung wird es zum Startbild mit Play-Knopf, erst der Klick lädt das Video von YouTube (youtube-nocookie) |
| `video_datei` | videodatei | – | `vid/eigen-<16 Hexzeichen>.mp4`: ein MP4 im Seitenordner, ≤ 200 MB; nur bei bild-rechts; nicht zusammen mit `video_kennung`; seit 3.62.0; fehlt: das Bild bleibt ein gewöhnliches Bild; mit Datei wird es zum Startbild eines eigenen Videos (kein Drittanbieter, nichts lädt oder startet von selbst); seit 3.81.0 liegt bis zum Start ein großer Abspielknopf über dem ganz leicht weichen Startbild, die Bedienleiste kommt erst beim Abspielen (ohne JavaScript von Anfang an) |
| `video_ende_knopf` | janein | – | `true` / `false`; true braucht `video_datei`, `knopf`; seit 3.75.0; fehlt: das eigene Video bleibt nach dem Ende stehen wie bisher; mit true zeigt es nach dem Ende wieder das leicht weiche Startbild (bis 3.80.0: das letzte Bild, stark verschwommen) und darüber den Knopf des Kopfbereichs (derselbe Text, dasselbe Ziel; anders mit video_ende_eigen) mit „Nochmal ansehen“ |
| `video_ende_eigen` | knopf | – | `{"text": ≤ 40 Zeichen, "ziel": "#anker" | "https://…"}`; nur wenn `video_ende_knopf` = `1`; seit 3.81.0; fehlt: der Knopf nach dem Video hat Text und Ziel des Kopfbereich-Knopfs; mit dem Feld eigenen Text und eigenes Ziel (Sprungmarke der Seite oder https auf link_hosts) |
| `knopf` | knopf | – | `{"text": ≤ 40 Zeichen, "ziel": "#anker" | "https://…"}` |
| `schnellwahl` | janein | – | `true` / `false`; seit 3.76.0; fehlt: der Kopfbereich zeigt nur seinen Knopf; mit true stehen direkt unter der Überschrift untereinander in voller Breite „Jetzt zum nächsten Live-Zoom anmelden“ (zur Anmeldung, ersetzt den Knopf), „Echte Erfolgsberichte ansehen“ (bericht_ziel im selben Fenster, sonst zu Erfahrungen oder Video) und „Zoom-Aufzeichnung sofort ansehen“ (nur mit aufzeichnung_kennung und aufzeichnung_bild) — jeder nur, wenn sein Ziel da ist (seit 3.77.0; der Zoom-Knopf ohne E-Mail aus 3.76.0 ist entfallen) |
| `bericht_ziel` | url | – | `https://` auf erlaubte Hosts des Profils; nur wenn `schnellwahl` = `1`; seit 3.77.0; fehlt: Knopf 2 springt zu den Erfahrungen, sonst zum Video der Seite, sonst gibt es ihn nicht; mit Adresse (https auf link_hosts) öffnet er sie im selben Fenster |
| `bericht_kampagnen` | liste | – | 1–20 Einträge; nur wenn `schnellwahl` = `1`; true braucht `bericht_ziel`; seit 3.77.0; fehlt: Knopf 2 öffnet immer bericht_ziel; mit Einträgen öffnet er bei passender utm_campaign der Einstiegsadresse (klein geschrieben) die Adresse des Eintrags |
| `bericht_kampagnen[].kampagne` | kennung | ja | `^[a-z0-9][a-z0-9_-]{0,39}\z` |
| `bericht_kampagnen[].ziel` | url | ja | `https://` auf erlaubte Hosts des Profils |
| `aufzeichnung_kennung` | kennung | – | `^[A-Za-z0-9_-]{11}\z`; nur wenn `schnellwahl` = `1`; true braucht `aufzeichnung_bild`; seit 3.77.0; fehlt: kein Knopf 3; mit Kennung und Startbild steht unter dem Text die Aufzeichnung (erst der Tipp lädt sie von youtube-nocookie, vorher keine Verbindung zu Google) mit einem zweiten Anmeldeknopf darunter |
| `aufzeichnung_bild` | bild | – | `{"datei": "bestand/…" | "img/…", "alt": …, "dekorativ": true}`; nur wenn `schnellwahl` = `1`; true braucht `aufzeichnung_kennung`; seit 3.77.0; fehlt: gehört zu aufzeichnung_kennung — liegt im Seitenordner, nie ein Vorschaubild von YouTube |
| `countdown` | janein | – | `true` / `false`; seit 3.80.0; fehlt: kein Countdown; mit true steht unter dem Text des Kopfbereichs der Beginn des nächsten Termins aus dem ersten Baustein termin der Seite (ohne JavaScript nur das Datum, mit JavaScript darunter die Zeit bis dahin in Tagen, Stunden, Minuten und Sekunden — sie wird nicht vorgelesen; bei „weniger Bewegung“ ohne Sekunden). Ist der Termin vorbei, rückt der nächste nach, ohne Termin verschwindet die Zeile. Ohne Baustein termin geschieht nichts |
| `bewertung_text` | zeile | – | eine Zeile, ≤ 80 Zeichen; seit 3.80.0; fehlt: keine Bewertungs-Zeile; mit Text steht unter dem Knopf des Kopfbereichs eine Zeile mit einem Stern als Schmuck, z. B. „5,0 von 5 aus 34 Bewertungen“ — nur belegbare Angaben |
| `bewertung_ziel` | url | – | `https://` auf erlaubte Hosts des Profils; true braucht `bewertung_text`; seit 3.80.0; fehlt: die Bewertungs-Zeile ist reiner Text; mit Adresse (https auf link_hosts) ist sie ein Link dorthin |

```json
{
    "typ": "hero",
    "variante": "bild-rechts",
    "dachzeile": "Kostenloser Online-Abend",
    "titel": "Gesund durch den Winter",
    "text": "Was du selbst für dein Immunsystem tun kannst – verständlich erklärt.",
    "bild": {
        "datei": "bestand/beispiel-vortrag.webp"
    },
    "knopf": {
        "text": "Kostenlos anmelden",
        "ziel": "#anmeldung"
    }
}
```

### `termin` — Termin

Varianten: `karte`, `band` · seit 3.51.0, geändert 3.86.0 · höchstens 2-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `art` | auswahl | – | eines von `online`, `vor_ort` |
| `termine` | liste | ja | 1–6 Einträge |
| `termine[].beginn` | zeitpunkt | ja | `JJJJ-MM-TTTHH:MM`, Wiener Zeit |
| `termine[].dauer_min` | zahl | – | 15–600 |
| `ort` | zeile | ja | eine Zeile, ≤ 120 Zeichen |
| `wenn_leer` | zeile | ja | eine Zeile, ≤ 120 Zeichen |
| `sichtbar` | janein | – | `true` / `false`; seit 3.86.0; fehlt: der Termin steht auf der Seite (wie bisher); mit false ist die Seite ohne Termin (eine Dauer-Seite, z. B. für Imagewerbung): der Abschnitt baut nichts, kein Termin in den Suchmaschinen-Daten, keine Uhr im Kopfbereich, und jeder Knopf zu ihm fällt weg. termine, ort und wenn_leer sind dann nicht Pflicht, und der Prüfer sperrt nicht, wenn alle Termine vorbei sind |
| `preis` | zahl | – | 0–9999; fehlt: Die Seite zeigt keine Preiszeile und meldet Suchmaschinen weder „kostenlos“ noch einen Preis; „Teilnahme kostenlos“ und `isAccessibleForFree` gibt es nur bei ausdrücklich `preis` 0 |
| `knopf` | knopf | – | `{"text": ≤ 40 Zeichen, "ziel": "#anker" | "https://…"}` |

```json
{
    "typ": "termin",
    "variante": "karte",
    "titel": "Nächster Termin",
    "art": "online",
    "termine": [
        {
            "beginn": "2099-10-06T19:00",
            "dauer_min": 60
        }
    ],
    "ort": "Online über Zoom – den Link bekommst du per E-Mail",
    "wenn_leer": "Der nächste Termin steht bald fest."
}
```

### `themen` — Themen

Varianten: `haken`, `zwei-spalten` · seit 3.51.0, geändert 3.72.0

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `text` | absatz | – | ≤ 300 Zeichen, Leerzeile = Absatz, `**fett**` |
| `punkte` | liste | ja | 2–12 Einträge (eine Zeile, ≤ 200 Zeichen) |

```json
{
    "typ": "themen",
    "variante": "haken",
    "titel": "Darum geht es",
    "punkte": [
        "Wie das Immunsystem arbeitet",
        "Was Schlaf damit zu tun hat",
        "Drei einfache Gewohnheiten"
    ]
}
```

### `video` — Video

Varianten: `breit`, `mit-text` · seit 3.51.0, geändert 3.81.0

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 80 Zeichen |
| `text` | absatz | bei mit-text | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `anbieter` | auswahl | – | eines von `youtube`, `datei`; Standard `youtube`; fehlt: youtube; „datei“ (eigenes Video aus dem Seitenordner, kein Drittanbieter) gibt es seit 3.62.0 |
| `kennung` | kennung | wenn `anbieter` = `youtube` | `^[A-Za-z0-9_-]{11}$`; nur wenn `anbieter` = `youtube` |
| `datei` | videodatei | wenn `anbieter` = `datei` | `vid/eigen-<16 Hexzeichen>.mp4`: ein MP4 im Seitenordner, ≤ 200 MB; nur wenn `anbieter` = `datei`; seit 3.62.0 |
| `ende_knopf` | knopf | – | `{"text": ≤ 40 Zeichen, "ziel": "#anker" | "https://…"}`; nur wenn `anbieter` = `datei`; seit 3.81.0; fehlt: das eigene Video bleibt nach dem Ende stehen wie bisher; mit dem Feld zeigt es nach dem Ende wieder das leicht weiche Startbild und darüber diesen Knopf (Sprungmarke der Seite oder https auf link_hosts) mit „Nochmal ansehen“ — wie video_ende_knopf im Kopfbereich |
| `vorschau` | bild | ja | `{"datei": "bestand/…" | "img/…", "alt": …, "dekorativ": true}` |

```json
{
    "typ": "video",
    "variante": "breit",
    "titel": "Kurz erklärt: Worum geht es?",
    "anbieter": "youtube",
    "kennung": "AbCdEfGhIjk",
    "vorschau": {
        "datei": "bestand/beispiel-video.webp"
    }
}
```

### `erfahrungen` — Erfahrungen

Varianten: `karten`, `einzeln` · seit 3.51.0, geändert 3.51.0

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `eintraege` | liste | ja | 1–6 Einträge |
| `eintraege[].text` | absatz | ja | ≤ 300 Zeichen, Leerzeile = Absatz, `**fett**` |
| `eintraege[].name` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `eintraege[].ort` | zeile | – | eine Zeile, ≤ 60 Zeichen |
| `eintraege[].quelle` | url | ja | `https://` auf erlaubte Hosts des Profils |

```json
{
    "typ": "erfahrungen",
    "variante": "karten",
    "titel": "Das sagen Teilnehmer",
    "eintraege": [
        {
            "text": "Sehr verständlich erklärt, ich habe viel mitgenommen.",
            "name": "Anna B.",
            "ort": "Graz",
            "quelle": "https://www.example.com/erfahrungen/1"
        }
    ]
}
```

### `faq` — Häufige Fragen

Varianten: `standard` · seit 3.51.0, geändert 3.51.0 · höchstens 1-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `fragen` | liste | ja | 1–15 Einträge |
| `fragen[].frage` | zeile | ja | eine Zeile, ≤ 150 Zeichen |
| `fragen[].antwort` | absatz | ja | ≤ 800 Zeichen, Leerzeile = Absatz, `**fett**` |

```json
{
    "typ": "faq",
    "titel": "Häufige Fragen",
    "fragen": [
        {
            "frage": "Kostet die Teilnahme etwas?",
            "antwort": "Nein, die Teilnahme ist kostenlos."
        }
    ]
}
```

### `anmeldung` — Anmeldung

Varianten: `karte`, `breit` · seit 3.51.0, geändert 3.85.0 · höchstens 1-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `danach` | absatz | – | ≤ 500 Zeichen, Leerzeile = Absatz, `**fett**`; fehlt: kein Absatz über dem Formular; jede E-Mail-Adresse darin wird ein mailto:-Link, auch auf fremde Domains (seit 3.72.0, vorher bis 300 Zeichen und nur Adressen auf link_hosts) |
| `felder` | auswahl | ja | Liste aus `vorname`, `nachname`, `email`, `telefon`, muss `email` enthalten |
| `knopf_text` | zeile | ja | eine Zeile, ≤ 40 Zeichen |
| `liste` | kennung | ja | `^[a-z0-9][a-z0-9-]{1,59}$` |
| `danke` | zeile | ja | eine Zeile, ≤ 200 Zeichen |
| `danke_sofort` | zeile | – | eine Zeile, ≤ 200 Zeichen; seit 3.79.0; fehlt: „Danke! Du bist angemeldet.“ (bei Anrede Sie: „Danke! Sie sind angemeldet.“); der Satz erscheint nur, wenn das Panel ?anmeldung=ok&grund=sofort zurückschickt (Liste ohne Bestätigungsmail, nach der Anmeldung geht keine Mail hinaus); sonst steht der Dankestext |
| `danke_sofortmail` | zeile | – | eine Zeile, ≤ 200 Zeichen; seit 3.79.0; fehlt: „Danke! Du bist angemeldet. Eine E-Mail mit den Details ist unterwegs.“ (bei Anrede Sie: „Danke! Sie sind angemeldet. Eine E-Mail mit den Details ist unterwegs.“); der Satz erscheint nur, wenn das Panel ?anmeldung=ok&grund=sofortmail zurückschickt (Liste ohne Bestätigungsmail, nach der Anmeldung geht eine Mail hinaus, z. B. die Zoom-Mail); sonst steht der Dankestext |
| `plaetze` | zahl | – | 1–10000; fehlt: unbegrenzt |
| `newsletter` | janein | – | `true` / `false`; fehlt: kein Newsletter-Häkchen |
| `einwilligung_hinweis` | janein | – | `true` / `false`; seit 3.77.0; fehlt: das Pflicht-Häkchen der Einwilligung wie bisher; mit true steht stattdessen ein Satz mit Link zur Datenschutzerklärung und das Formular schickt einwilligung=hinweis — das Panel nimmt das nur bei Listen mit Single-Opt-In an |
| `freifeld` | janein | – | `true` / `false`; seit 3.72.0; fehlt: kein freies Feld; die Antwort steht nur in der Anmeldeliste des Betreibers, nie in Mails an andere |
| `freifeld_frage` | zeile | – | eine Zeile, ≤ 100 Zeichen; seit 3.72.0; fehlt: „Worum geht es dir?“ (bei Anrede Sie: „Worum geht es Ihnen?“); gilt nur mit freifeld |
| `mitlaufknopf` | zeile | – | eine Zeile, ≤ 40 Zeichen; seit 3.80.0; fehlt: kein mitlaufender Knopf; mit Text bleibt beim Rollen ein Knopf zur Anmeldung am unteren Rand stehen (am Handy über die Breite, sonst unten rechts). Er erscheint erst, wenn der Kopfbereich aus dem Bild ist, und verschwindet, sobald der Abschnitt Anmeldung erreicht ist. Ohne JavaScript gibt es ihn nicht |
| `sichtbar` | janein | – | `true` / `false`; seit 3.85.0; fehlt: das Formular steht auf der Seite (wie bisher); mit false ist die Seite ohne Anmeldeformular: der Abschnitt baut nichts, und jeder Knopf zu ihm (Kopfbereich, Schnellwahl, Abschluss, Termin, Knopf nach dem Video) fällt weg, statt ins Leere zu führen. Die übrigen Felder bleiben im Bauplan, der Prüfer verlangt dann kein Formularziel |

```json
{
    "typ": "anmeldung",
    "variante": "karte",
    "anker": "anmeldung",
    "titel": "Jetzt kostenlos anmelden",
    "felder": [
        "vorname",
        "email"
    ],
    "knopf_text": "Ich bin dabei",
    "liste": "beispiel-abend",
    "danke": "Danke! Bitte bestätige deine Anmeldung in der E-Mail."
}
```

### `person` — Vortragende Person

Varianten: `schlicht`, `bild-links` · seit 3.52.0, geändert 3.52.0 · höchstens 1-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `name` | zeile | – | eine Zeile, ≤ 80 Zeichen |
| `rolle` | zeile | – | eine Zeile, ≤ 100 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `bild` | bild | bei bild-links | `{"datei": "bestand/…" | "img/…", "alt": …, "dekorativ": true}` |

```json
{
    "typ": "person",
    "variante": "schlicht",
    "titel": "Wer spricht?",
    "name": "Anna Beispiel",
    "rolle": "Ernährungsberaterin",
    "text": "Anna Beispiel berät zu Ernährung im Alltag. Sie erklärt verständlich und ohne Fachchinesisch."
}
```

### `abschluss` — Abschluss

Varianten: `akzent`, `schlicht` · seit 3.51.0, geändert 3.86.0

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 80 Zeichen |
| `text` | absatz | – | ≤ 300 Zeichen, Leerzeile = Absatz, `**fett**` |
| `knopf` | knopf | ja | `{"text": ≤ 40 Zeichen, "ziel": "#anker"}` (nur Sprungmarken der Seite) |

```json
{
    "typ": "abschluss",
    "variante": "akzent",
    "titel": "Sei dabei",
    "knopf": {
        "text": "Platz sichern",
        "ziel": "#anmeldung"
    }
}
```

### `bewegung` — Bewegung

Varianten: `wiedergabe`, `live` · seit 3.66.0, geändert 3.68.0 · Variante `live` höchstens 1-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 80 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `bewegung` | bewegungsdatei | ja | `bew/<name>.bewegung`: eine Bewegungsdatei (Format „bewegung v1“) im Seitenordner, ≤ 300 KB |
| `alt` | zeile | ja | eine Zeile, ≤ 200 Zeichen |
| `stil` | auswahl | – | eines von `silhouette`, `piktogramm`, `koerper`, `strich`, `punkte`, `figur`; Standard `silhouette`; fehlt: silhouette (Vorgabe: kräftige Figur mit Kontur, auch klein gut lesbar); piktogramm ist ruhig, wie ein Notausgang-Schild; der dritte Wert ist die Figur mit Tiefe („Körper mit Volumen“) und braucht etwas mehr Rechenzeit; strich (Strichfigur) und punkte (nur die Körperpunkte) sind die älteren, schlichten Darstellungen; figur (seit 3.67.0) ist eine gezeichnete Figur mit dunklem Kopf, Gesicht aus Augen mit Pupille, Brauen und Mund, Kleidung in der Markenfarbe und heller Randlinie — dazu passt das Feld ausdruck |
| `ausdruck` | auswahl | – | eines von `neutral`, `muede`, `ueberrascht`, `entschlossen`; nur wenn `stil` = `figur`; Standard `neutral`; seit 3.67.0; fehlt: neutral (offener, ruhiger Blick, die Figur blinzelt gelegentlich); müde hat halb geschlossene Lider, Augenringe und hängende Brauen; überrascht weit aufgerissene Augen, hohe Brauen und einen kleinen runden Mund; entschlossen schmale Augen und steil nach innen gezogene Brauen. Der Ausdruck kommt von der Seite, nicht von der Kamera; bei „weniger Bewegung“ blinzelt die Figur nie |
| `requisit` | auswahl | – | eines von `stab`; seit 3.68.0; fehlt: kein Requisit. stab zeichnet einen Stab in der Hand der Figur, in jeder Darstellung und in deren Farbe. Die Aufnahme kennt keinen Stab: der Player errechnet ihn aus Handgelenk, Handpunkten und Unterarm, mit fester Länge und geglättet; fehlt in einem Bild die Hand (nicht sicher erkannt), fehlt dort auch der Stab. Passend dazu die Felder hand und laenge |
| `hand` | auswahl | – | eines von `rechts`, `links`, `beide`; nur wenn `requisit` = `stab`; Standard `rechts`; seit 3.68.0; fehlt: rechts (die rechte Hand der aufgenommenen Person); links ebenso; beide: ein Stab in beiden Händen, mittig zwischen den Händen, er ragt auf beiden Seiten heraus (nur wenn beide Hände erkannt sind) |
| `laenge` | auswahl | – | eines von `kurz`, `mittel`, `lang`; nur wenn `requisit` = `stab`; Standard `mittel`; seit 3.68.0; fehlt: mittel (0,7 Körpergrößen; kurz 0,4 wie ein Schlagstock, lang 1 wie ein Kampfstab so groß wie die Person). Die Länge richtet sich nach dem Rumpf der Figur und bleibt in der ganzen Aufnahme gleich; ein Stab, der nach unten über den Boden hinausragte, endet auf dem Boden |
| `knopf_text` | zeile | – | eine Zeile, ≤ 40 Zeichen, nicht leer; nur bei live; fehlt: Kamera starten |

```json
{
    "typ": "bewegung",
    "variante": "wiedergabe",
    "titel": "So sieht eine aufgezeichnete Bewegung aus",
    "bewegung": "bew/beispiel-winken.bewegung",
    "alt": "Eine Figur winkt dreimal mit dem rechten Arm und senkt ihn wieder."
}
```

### `preise` — Preise und Leistungen

Varianten: `karten`, `liste` · seit 3.71.0, geändert 3.71.0 · höchstens 2-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `angebote` | liste | ja | 1–6 Einträge |
| `angebote[].name` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `angebote[].betrag` | zeile | ja | eine Zeile, ≤ 30 Zeichen |
| `angebote[].hinweis` | zeile | – | eine Zeile, ≤ 60 Zeichen |
| `angebote[].text` | absatz | – | ≤ 300 Zeichen, Leerzeile = Absatz, `**fett**` |
| `angebote[].punkte` | liste | – | 0–8 Einträge (eine Zeile, ≤ 120 Zeichen) |
| `angebote[].hervorgehoben` | janein | – | `true` / `false`; Standard `` |
| `angebote[].knopf` | knopf | – | `{"text": ≤ 40 Zeichen, "ziel": "#anker" | "https://…"}` |

```json
{
    "typ": "preise",
    "titel": "Preise",
    "angebote": [
        {
            "name": "Einzelstunde",
            "betrag": "60 €",
            "hinweis": "je Termin",
            "punkte": [
                "60 Minuten",
                "Unterlagen zum Mitnehmen"
            ]
        },
        {
            "name": "Fünferblock",
            "betrag": "270 €",
            "hinweis": "statt 300 €",
            "punkte": [
                "fünf Termine",
                "freie Terminwahl"
            ],
            "hervorgehoben": true,
            "knopf": {
                "text": "Platz sichern",
                "ziel": "#anmeldung"
            }
        }
    ]
}
```

### `ablauf` — Ablauf

Varianten: `schritte`, `zeitleiste` · seit 3.71.0, geändert 3.71.0 · höchstens 2-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `schritte` | liste | ja | 2–10 Einträge |
| `schritte[].titel` | zeile | ja | eine Zeile, ≤ 80 Zeichen |
| `schritte[].zeit` | zeile | – | eine Zeile, ≤ 40 Zeichen |
| `schritte[].text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |

```json
{
    "typ": "ablauf",
    "titel": "So läuft es ab",
    "schritte": [
        {
            "titel": "Anmelden",
            "text": "Du meldest dich mit Namen und E-Mail-Adresse an."
        },
        {
            "titel": "Zugang bekommen",
            "zeit": "am Vortag",
            "text": "Du bekommst den Zugangslink per E-Mail."
        },
        {
            "titel": "Dabei sein",
            "zeit": "19:00 Uhr",
            "text": "Du klickst auf den Link und bist dabei."
        }
    ]
}
```

### `zahlen` — Zahlenband

Varianten: `band`, `schlicht` · seit 3.71.0, geändert 3.71.0 · höchstens 2-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `eintraege` | liste | ja | 2–6 Einträge |
| `eintraege[].wert` | zeile | ja | eine Zeile, ≤ 12 Zeichen |
| `eintraege[].beschriftung` | zeile | ja | eine Zeile, ≤ 60 Zeichen |

```json
{
    "typ": "zahlen",
    "titel": "In Zahlen",
    "eintraege": [
        {
            "wert": "12",
            "beschriftung": "Jahre Erfahrung"
        },
        {
            "wert": "1.500",
            "beschriftung": "Teilnehmende"
        },
        {
            "wert": "4,8",
            "beschriftung": "von 5 Punkten im Schnitt"
        }
    ]
}
```

### `team` — Team

Varianten: `karten`, `liste` · seit 3.71.0, geändert 3.71.0 · höchstens 2-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `personen` | liste | ja | 1–12 Einträge |
| `personen[].name` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `personen[].rolle` | zeile | – | eine Zeile, ≤ 80 Zeichen |
| `personen[].text` | absatz | – | ≤ 300 Zeichen, Leerzeile = Absatz, `**fett**` |
| `personen[].bild` | bild | – | `{"datei": "bestand/…" | "img/…", "alt": …, "dekorativ": true}` |

```json
{
    "typ": "team",
    "titel": "Wer dich begleitet",
    "personen": [
        {
            "name": "Anna Beispiel",
            "rolle": "Kursleitung",
            "text": "Anna leitet die Kurse seit vielen Jahren."
        },
        {
            "name": "Ben Muster",
            "rolle": "Organisation"
        }
    ]
}
```

### `zeiten` — Öffnungszeiten

Varianten: `tabelle`, `karte` · seit 3.71.0, geändert 3.71.0 · höchstens 1-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `zeilen` | liste | ja | 1–10 Einträge |
| `zeilen[].tage` | zeile | ja | eine Zeile, ≤ 40 Zeichen |
| `zeilen[].zeit` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `hinweis` | absatz | – | ≤ 300 Zeichen, Leerzeile = Absatz, `**fett**` |

```json
{
    "typ": "zeiten",
    "titel": "Öffnungszeiten",
    "zeilen": [
        {
            "tage": "Montag bis Freitag",
            "zeit": "9:00 bis 18:00 Uhr"
        },
        {
            "tage": "Samstag",
            "zeit": "9:00 bis 12:00 Uhr"
        },
        {
            "tage": "Sonntag und Feiertage",
            "zeit": "geschlossen"
        }
    ],
    "hinweis": "In den Ferien gelten eigene Zeiten."
}
```

### `referenzen` — Referenzen

Varianten: `raster`, `leiste` · seit 3.71.0, geändert 3.71.0 · höchstens 2-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `eintraege` | liste | ja | 2–12 Einträge |
| `eintraege[].titel` | zeile | ja | eine Zeile, ≤ 80 Zeichen |
| `eintraege[].text` | absatz | – | ≤ 300 Zeichen, Leerzeile = Absatz, `**fett**` |
| `eintraege[].name` | zeile | – | eine Zeile, ≤ 80 Zeichen |
| `eintraege[].bild` | bild | – | `{"datei": "bestand/…" | "img/…", "alt": …, "dekorativ": true}` |

```json
{
    "typ": "referenzen",
    "titel": "Referenzen",
    "eintraege": [
        {
            "titel": "Gartenumbau",
            "text": "Neue Wege und Beete in sechs Wochen.",
            "name": "Familie Beispiel"
        },
        {
            "titel": "Terrasse",
            "text": "Holzterrasse mit Beleuchtung.",
            "name": "Muster GmbH"
        }
    ]
}
```

### `vergleich` — Vorher und Nachher

Varianten: `nebeneinander` · seit 3.71.0, geändert 3.71.0 · höchstens 2-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 60 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `paare` | liste | ja | 1–4 Einträge |
| `paare[].vorher` | bild | ja | `{"datei": "bestand/…" | "img/…", "alt": …, "dekorativ": true}` |
| `paare[].nachher` | bild | ja | `{"datei": "bestand/…" | "img/…", "alt": …, "dekorativ": true}` |
| `paare[].beschriftung` | zeile | – | eine Zeile, ≤ 120 Zeichen |

```json
{
    "typ": "vergleich",
    "titel": "Vorher und nachher",
    "paare": [
        {
            "vorher": {
                "datei": "bestand/beispiel-video.webp"
            },
            "nachher": {
                "datei": "bestand/beispiel-landschaft.webp"
            },
            "beschriftung": "Ein Beispiel"
        }
    ]
}
```

### `hinweis` — Hinweis-Kasten

Varianten: `standard` · seit 3.72.0, geändert 3.72.0 · höchstens 2-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `kennzeichnung` | zeile | – | eine Zeile, ≤ 40 Zeichen; fehlt: keine Kennzeichnung |
| `titel` | zeile | ja | eine Zeile, ≤ 80 Zeichen |
| `text` | absatz | – | ≤ 600 Zeichen, Leerzeile = Absatz, `**fett**`; fehlt: ohne Text wird der Kasten nicht gebaut — so kann er in einer Vorlage stehen, ohne dass eine Seite ohne Angaben ihn zeigt |
| `vor_anmeldung` | janein | – | `true` / `false`; Standard ``; fehlt: der Kasten steht dort, wo er im Bauplan steht; mit true direkt vor dem Abschnitt Anmeldung (gibt es keinen, an seinem Platz) — die Nummer des Abschnitts bleibt seine Stelle im Bauplan |

```json
{
    "typ": "hinweis",
    "variante": "standard",
    "kennzeichnung": "Wichtiger Hinweis",
    "titel": "Keine Heilversprechen",
    "text": "Der Vortrag gibt allgemeine Informationen und ersetzt keine ärztliche Beratung. Bei Beschwerden wende dich bitte an deine Ärztin oder deinen Arzt."
}
```

### `kontakt` — Kontakt

Varianten: `standard` · seit 3.80.0, geändert 3.80.0 · höchstens 1-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `kennzeichnung` | zeile | – | eine Zeile, ≤ 40 Zeichen; fehlt: keine Kennzeichnung |
| `titel` | zeile | ja | eine Zeile, ≤ 80 Zeichen |
| `text` | absatz | – | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**`; fehlt: kein Text unter der Überschrift |
| `telefon` | zeile | – | eine Zeile, ≤ 40 Zeichen; fehlt: kein Telefon; mit Nummer (Ziffern, +, Leerzeichen, Klammern, Schrägstrich, Bindestrich) ein Link zum Anrufen, alles andere bleibt Text ohne Link |
| `email` | zeile | – | eine Zeile, ≤ 120 Zeichen; fehlt: keine E-Mail; mit Adresse ein Link zum Schreiben, alles andere bleibt Text ohne Link. Ohne Telefon und ohne E-Mail wird der Abschnitt nicht gebaut |

```json
{
    "typ": "kontakt",
    "variante": "standard",
    "kennzeichnung": "Kontakt",
    "titel": "Du erreichst uns persönlich",
    "text": "Fragen vor dem Vortrag beantworten wir gern.",
    "telefon": "+43 1 234 56 78",
    "email": "post@example.org"
}
```

### `bildtext` — Text mit Bild

Varianten: `bild-rechts`, `bild-links` · seit 3.90.0, geändert 3.90.0 · höchstens 6-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | ja | eine Zeile, ≤ 80 Zeichen |
| `text` | absatz | ja | ≤ 400 Zeichen, Leerzeile = Absatz, `**fett**` |
| `bild` | bild | ja | `{"datei": "bestand/…" | "img/…", "alt": …, "dekorativ": true}` |
| `knopf` | knopf | – | `{"text": ≤ 40 Zeichen, "ziel": "#anker" | "https://…"}`; fehlt: kein Knopf unter dem Text |

```json
{
    "typ": "bildtext",
    "variante": "bild-rechts",
    "titel": "So läuft der Abend ab",
    "text": "Nach einem kurzen Vortrag beantworten wir deine Fragen. Du brauchst nichts vorzubereiten.",
    "bild": {
        "datei": "bestand/beispiel-vortrag.webp"
    },
    "knopf": {
        "text": "Platz sichern",
        "ziel": "#anmeldung"
    }
}
```

### `galerie` — Bildergalerie

Varianten: `raster` · seit 3.91.0, geändert 3.91.0 · höchstens 3-mal

| Feld | Typ | Pflicht | Grenzen |
|---|---|---|---|
| `titel` | zeile | – | eine Zeile, ≤ 80 Zeichen; fehlt: keine Überschrift; der Abschnitt heißt für Screenreader „Bildergalerie“ |
| `bilder` | liste | ja | 3–12 Einträge |
| `bilder[].bild` | bild | ja | `{"datei": "bestand/…" | "img/…", "alt": …}` (Alt-Text Pflicht, nicht dekorativ) |
| `bilder[].unterschrift` | zeile | – | eine Zeile, ≤ 120 Zeichen |

```json
{
    "typ": "galerie",
    "variante": "raster",
    "titel": "Eindrücke vom letzten Abend",
    "bilder": [
        {
            "bild": {
                "datei": "bestand/beispiel-vortrag.webp",
                "alt": "Bühne mit Rednerpult vor vollem Saal"
            },
            "unterschrift": "Der Vortrag"
        },
        {
            "bild": {
                "datei": "bestand/beispiel-landschaft.webp",
                "alt": "Hügel unter blauem Himmel"
            }
        },
        {
            "bild": {
                "datei": "bestand/beispiel-video.webp",
                "alt": "Standbild aus dem Vortragsvideo"
            },
            "unterschrift": "Die Aufzeichnung"
        }
    ]
}
```
