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
