# Landingpage bearbeiten (Endoskeleton 3.91.0)

_Erzeugt aus `lp/bausteine.json` mit `php ci/skill-bauen.php` — nicht von Hand ändern._

- Du änderst ausschließlich `seite.json`, den Bauplan der Seite. HTML, CSS und das Profil fasst du nie an.
- Die Seite besteht aus Abschnitten (Bausteinen) in fester Form. Aussehen, Farben und Schriften kommen aus dem Profil des Kunden.
- Der Kopfbereich (`hero`) steht genau einmal und ganz oben. Anmeldung und Häufige Fragen gibt es höchstens einmal.
- Links nur in Knöpfen und Quellen, nur `https://` auf die freigegebenen Websites des Kunden oder `#anker` auf der Seite.
- Texte ohne HTML. Leerzeile = neuer Absatz, `**fett**` ist die einzige Auszeichnung. Echte Umlaute (ä, ö, ü, ß).
- Adressen im Text (`www.…`, `https://…`, E-Mail) werden zum Link, wenn der Host in `link_hosts` steht — dafür kein Markdown-Link und kein HTML.
- Keine Heil- oder Wirkversprechen; die Sperrliste des Kunden wird geprüft, der Kunde gibt die Seite frei.
- Bilder: `bestand/<datei>` aus dem Bildbestand des Kunden oder `img/<datei>` im Seitenordner (dann mit `alt`, leer nur mit `"dekorativ": true`).
- Beim Teilen des Seitenlinks (WhatsApp, Facebook, LinkedIn …) erscheint das Bild des Kopfbereichs, wenn `meta.vorschaubild` fehlt. `meta.adresse` setzt der Betreiber — nie ändern oder entfernen.
- Die Kamera-Vorführung (`bewegung`, Variante `live`) gibt es höchstens einmal; ihr Knopftext soll das Wort „Kamera“ enthalten, damit der Besucher weiß, was der Klick auslöst.
- Nach jeder Änderung bauen und prüfen; Befunde nennen den Abschnitt mit Nummer und Namen.

## Abschnitte

### Kopfbereich (`hero`)

Varianten: `bild-rechts`, `bild-hinten`, `schlicht` · genau einmal, als erster Abschnitt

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

### Termin (`termin`)

Varianten: `karte`, `band` · höchstens 2-mal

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

### Themen (`themen`)

Varianten: `haken`, `zwei-spalten`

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

### Video (`video`)

Varianten: `breit`, `mit-text`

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

### Erfahrungen (`erfahrungen`)

Varianten: `karten`, `einzeln`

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

### Häufige Fragen (`faq`)

Varianten: `standard` · höchstens 1-mal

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

### Anmeldung (`anmeldung`)

Varianten: `karte`, `breit` · höchstens 1-mal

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

### Vortragende Person (`person`)

Varianten: `schlicht`, `bild-links` · höchstens 1-mal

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

### Abschluss (`abschluss`)

Varianten: `akzent`, `schlicht`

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

### Bewegung (`bewegung`)

Varianten: `wiedergabe`, `live` · Variante `live` höchstens 1-mal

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

### Preise und Leistungen (`preise`)

Varianten: `karten`, `liste` · höchstens 2-mal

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

### Ablauf (`ablauf`)

Varianten: `schritte`, `zeitleiste` · höchstens 2-mal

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

### Zahlenband (`zahlen`)

Varianten: `band`, `schlicht` · höchstens 2-mal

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

### Team (`team`)

Varianten: `karten`, `liste` · höchstens 2-mal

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

### Öffnungszeiten (`zeiten`)

Varianten: `tabelle`, `karte` · höchstens 1-mal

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

### Referenzen (`referenzen`)

Varianten: `raster`, `leiste` · höchstens 2-mal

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

### Vorher und Nachher (`vergleich`)

Varianten: `nebeneinander` · höchstens 2-mal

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

### Hinweis-Kasten (`hinweis`)

Varianten: `standard` · höchstens 2-mal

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

### Kontakt (`kontakt`)

Varianten: `standard` · höchstens 1-mal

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

### Text mit Bild (`bildtext`)

Varianten: `bild-rechts`, `bild-links` · höchstens 6-mal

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

### Bildergalerie (`galerie`)

Varianten: `raster` · höchstens 3-mal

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
