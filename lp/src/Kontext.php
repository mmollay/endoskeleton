<?php
/** Hilfen für die Vorlagen unter lp/bausteine/: Maskieren, Fließtext mit Links, Abschnitt öffnen, Bilder, Knöpfe, JSON-LD, Anrede. */

declare(strict_types=1);

namespace Endo\Lp;

final class Kontext
{
    /** Schwellen der Titelgröße in Zeichen: Stufe = Anzahl der Schwellen, die der Titel überschreitet (0 = Normalgröße). Einzige Liste — hero.php schreibt sie ins HTML, lp.js liest sie dort. */
    public const TITEL_STUFEN = [36, 52, 68];

    /**
     * Wie breit ein Bild auf der Seite höchstens steht (sizes zu srcset, 3.70.0) — je Verwendung, nicht je Bild. Der Inhalt ist höchstens
     * 75 rem breit (base.css --max-width) mit 1,5 rem Rand; „halb“ ist die Bildspalte neben dem Text (ab 60 rem zwei Spalten).
     */
    public const GROESSEN = [
        'voll' => '100vw',
        'spalte' => '(min-width: 75rem) 72rem, 100vw',
        'halb' => '(min-width: 75rem) 36rem, (min-width: 60rem) 48vw, 100vw',
        'neben-text' => '(min-width: 75rem) 40rem, (min-width: 60rem) 54vw, 100vw',   // Video neben dem Text (lp-video--mit-text, Spalten 1fr 1.3fr)
        'klein' => '12rem',
        'karte' => '(min-width: 48rem) 22rem, 100vw',   // Bild in einer Karte (Team, Referenzen, 3.71.0)
        'galerie' => '(min-width: 75rem) 18rem, (min-width: 64rem) 24vw, (min-width: 48rem) 32vw, (min-width: 30rem) 48vw, 100vw',   // Bild im Raster der Galerie (3.91.0)
    ];

    /** @var array<string, string> Zielpfad im Seitenordner (es/bilder/…) => Quelldatei */
    public array $kopien = [];

    /** @var array<string, string> Zielpfad im Seitenordner (es/groessen/…) => erzeugte Bytes (kleinere Fassungen der Bilder, 3.70.0) */
    public array $erzeugt = [];

    /**
     * $felder (3.74.0): Bau für „Direkt im Bild bearbeiten“ — feld() markiert dann jedes Textstück mit seinem Pfad im Bauplan.
     * $bausteine (3.76.0): alle Bausteine des Bauplans, damit ein Baustein auf andere zeigen kann (sprungziel(), hat()).
     */
    public function __construct(public readonly Profil $profil, public readonly array $meta, private readonly string $seite, public readonly bool $felder = false,
        private readonly array $bausteine = [])
    {
    }

    /**
     * Abgeschaltet: eine Anmeldung (3.85.0, Seite ohne Anmeldeformular) oder ein Termin (3.86.0, Seite ohne Termin) mit `"sichtbar": false`. Der
     * Baustein bleibt im Bauplan (das Panel adressiert Felder über ihre Stelle), der Bauer überspringt ihn, hat() findet ihn nicht, und kein Knopf führt
     * mehr zu ihm (tot()). Seine Felder sind nicht Pflicht (Schema).
     */
    public const ABSCHALTBAR = ['anmeldung', 'termin'];

    public static function abgeschaltet(array $b): bool
    {
        return in_array($b['typ'] ?? '', self::ABSCHALTBAR, true) && ($b['sichtbar'] ?? true) === false;
    }

    /** Führt $ziel zu einem abgeschalteten Baustein (3.85.0)? Gemeint ist sein Anker oder die Überschrift (id „titel“) — ein Knopf dorthin ginge ins Leere. */
    public function tot(string $ziel): bool
    {
        foreach ($this->bausteine as $i => $b) {
            if (self::abgeschaltet($b) && in_array($ziel, ['#' . ($b['anker'] ?? ''), '#' . $this->id($i + 1, 'titel')], true)) {
                return true;
            }
        }
        return false;
    }

    /** Der erste Baustein eines dieser Typen (Reihenfolge der Typen zählt, nicht die der Seite), der $bedingung erfüllt, mit seiner Nummer — sonst null. Abgeschaltete zählen nicht. */
    public function hat(array $typen, ?callable $bedingung = null): ?array
    {
        foreach ($typen as $typ) {
            foreach ($this->bausteine as $i => $b) {
                if (($b['typ'] ?? '') === $typ && !self::abgeschaltet($b) && ($bedingung === null || $bedingung($b))) {
                    return ['nr' => $i + 1, 'b' => $b];
                }
            }
        }
        return null;
    }

    /** Sprungziel zu einem Baustein (3.76.0): sein Anker, sonst seine Überschrift (jedes h2 trägt id() „titel“) — null, wenn die Seite keinen hat. */
    public function sprungziel(array $typen, ?callable $bedingung = null): ?string
    {
        $t = $this->hat($typen, $bedingung);
        return $t === null ? null : '#' . (isset($t['b']['anker']) ? (string) $t['b']['anker'] : $this->id($t['nr'], 'titel'));
    }

    /**
     * Die Markierung eines Textstücks mit seinem Feld (3.74.0): ` data-lp-feld="bausteine.<Stelle im Bauplan>.<pfad>"` — nur im Bau mit --felder, den das Panel
     * für seine Vorschau nutzt; sonst leer, die Seite bleibt Byte für Byte gleich. $nr ist die Nummer des Abschnitts (Stelle + 1), $pfad der Weg im Baustein
     * (Punktelisten je Eintrag: „punkte.2“). Die Markierung ist nur ein Wegweiser, nie eine Erlaubnis: Was bearbeitet werden darf, entscheidet das Panel.
     */
    public function feld(int $nr, string $pfad): string
    {
        return $this->felder ? ' data-lp-feld="' . $this->e('bausteine.' . ($nr - 1) . '.' . $pfad) . '"' : '';
    }

    public function e(string $s): string
    {
        return Text::e($s);
    }

    /** Fließtext in einer Zeile (Listenpunkt): **fett**, Adressen auf die link_hosts des Profils werden Links. Nicht für Überschriften, Knöpfe und Beschriftungen — dafür e(). */
    public function inline(string $s): string
    {
        return Text::inline($s, $this->profil->hosts());
    }

    /**
     * Fließtext in Absätzen: wie inline(), dazu Leerzeile = neuer Absatz. Die einzige Stelle, an der die Hostliste in die Bausteine kommt.
     * $mails (3.72.0): jede Mailadresse nach strengem Muster wird ein mailto:-Link, auch auf fremde Domains (Text::inline) — nur für „danach“.
     */
    public function absaetze(?string $s, string $klasse = '', bool $mails = false, string $feld = ''): string
    {
        return Text::absaetze((string) $s, $klasse, $this->profil->hosts(), $mails, $feld);
    }

    /** Text je nach Anrede des Profils. */
    public function du(string $du, string $sie): string
    {
        return $this->anrede() === 'Sie' ? $sie : $du;
    }

    /** Die Anrede der Seite (3.86.0): `meta.anrede`, sonst die des Profils — „du“ oder „Sie“. */
    public function anrede(): string
    {
        return ($this->meta['anrede'] ?? $this->profil->daten['anrede'] ?? 'du') === 'Sie' ? 'Sie' : 'du';
    }

    public function id(int $nr, string $name): string
    {
        return "lp-a$nr-$name";
    }

    /** <section> eines Bausteins mit Klassen, optionalem Anker und Bezug auf seine Überschrift — ohne Überschrift (3.91.0) mit $name als aria-label. */
    public function oeffnen(array $b, int $nr, ?string $name = null): string
    {
        $typ = $b['typ'];
        $anker = isset($b['anker']) ? ' id="' . $this->e($b['anker']) . '"' : '';
        $bezug = $name === null ? 'aria-labelledby="' . $this->id($nr, 'titel') . '"' : 'aria-label="' . $this->e($name) . '"';
        return sprintf('<section class="lp-block lp-%s lp-%s--%s"%s %s>', $typ, $typ, $this->e($b['variante']), $anker, $bezug);
    }

    /** Stufe der Titelgröße nach Zeichenzahl (nicht Bytes), Leerraum am Rand abgezogen — wie String.trim in lp.js (auch NBSP, U+3000, BOM). */
    public static function schriftStufe(string $text): int
    {
        $rand = '[\p{Zs}\t-\r\x{2028}\x{2029}\x{FEFF}]+'; // genau der Leerraum, den JS trim() abzieht (nicht auch U+0085 und U+200B)
        $n = mb_strlen(preg_replace("/^$rand|$rand$/u", '', $text) ?? $text);
        return count(array_filter(self::TITEL_STUFEN, static fn (int $grenze): bool => $n > $grenze));
    }

    /** Attribute für einen Titel, dessen Größe der Textmenge folgt: die Stufe jetzt, die Schwellen für lp.js. */
    public function groesse(string $text): string
    {
        return sprintf(' data-lp-groesse="%d" data-lp-stufen="%s"', self::schriftStufe($text), implode(' ', self::TITEL_STUFEN));
    }

    public function titel(int $nr, string $text): string
    {
        return '<h2 class="lp-titel" id="' . $this->id($nr, 'titel') . '"' . $this->feld($nr, 'titel') . '>' . $this->e($text) . '</h2>';
    }

    /**
     * <img> mit Maßen aus der Datei. bestand/<name> wird nach es/bilder/ kopiert, img/<name> bleibt, wo es ist.
     * $stumm: das Bild steht in einem beschrifteten Bedienelement und bekommt kein eigenes alt.
     * $groesse (3.70.0): Schlüssel aus GROESSEN — wie breit das Bild hier höchstens steht; ist das Bild breit genug, kommen kleinere
     * Fassungen (Bildgroessen) mit srcset und sizes dazu, das Original bleibt die größte.
     */
    public function bild(array $bild, string $klasse, bool $wichtig = false, bool $stumm = false, string $groesse = 'spalte'): string
    {
        [$src, $alt, $mass, $quelle] = $this->bildDaten($bild);
        if ($stumm || ($bild['dekorativ'] ?? false) === true) {
            $alt = '';
        }
        $laden = $wichtig ? ' fetchpriority="high" decoding="async"' : ' loading="lazy" decoding="async"';
        return sprintf('<img class="%s" src="%s"%s alt="%s" width="%d" height="%d"%s>', $klasse, $this->e($src), $this->srcset($src, $quelle, $mass, $groesse),
            $this->e($alt), $mass[0], $mass[1], $laden);
    }

    /** srcset und sizes eines WebP-Bildes (3.70.0); leer, wenn es keine kleinere Fassung gibt. */
    private function srcset(string $src, string $quelle, array $mass, string $groesse): string
    {
        $sizes = self::GROESSEN[$groesse] ?? throw new \LogicException("unbekannte Bildgröße $groesse");
        $satz = [];
        foreach (Bildgroessen::fassungen($quelle, $mass) as $breite => $daten) {
            $ziel = Bildgroessen::pfad($src, $breite);
            $this->erzeugt[$ziel] = $daten;
            $satz[] = "$ziel {$breite}w";
        }
        if ($satz === []) {
            return '';
        }
        $satz[] = "$src {$mass[0]}w";
        return sprintf(' srcset="%s" sizes="%s"', $this->e(implode(', ', $satz)), $this->e($sizes));
    }

    /**
     * Adresse im Seitenordner, Alt-Text, Maße und Quelldatei eines Bildes des Bauplans; bestand/<name> wird dabei zum Kopieren nach es/bilder/ vorgemerkt.
     *
     * @return array{0: string, 1: string, 2: array, 3: string} [src, alt, getimagesize, Quelldatei]
     */
    private function bildDaten(array $bild): array
    {
        $datei = (string) $bild['datei'];
        $name = substr($datei, strpos($datei, '/') + 1);
        if (str_starts_with($datei, 'bestand/')) {
            $quelle = "$this->seite/profil/bilder/$name";
            $src = "es/bilder/$name";
            $this->kopien[$src] = $quelle;
            $alt = $bild['alt'] ?? (string) ($this->profil->bild($name)['alt'] ?? '');
        } else {
            $quelle = "$this->seite/img/$name";
            $src = "img/$name";
            $alt = (string) ($bild['alt'] ?? '');
        }
        $mass = @getimagesize($quelle) ?: throw new BauFehler("Bildmaße nicht lesbar: $datei");
        return [$src, $alt, $mass, $quelle];
    }

    /** $feld: die Markierung seines Textes (feld()), leer ohne --felder. Leer, wenn das Ziel ein abgeschalteter Baustein ist (3.85.0, tot()). */
    public function knopf(array $knopf, string $feld = ''): string
    {
        return $this->tot((string) $knopf['ziel']) ? '' : '<a class="btn btn-primary lp-knopf" href="' . $this->e((string) $knopf['ziel']) . '"' . $feld . '>' . $this->e((string) $knopf['text']) . '</a>';
    }

    /**
     * Video mit zwei Klicks: Rahmen (16:9) mit dem Startbild in einem Knopf, dazu der Ersatzlink — der Baustein „video“ und der Kopfbereich
     * mit Video (3.61.0) schreiben ihn hier. Bis zum Klick gibt es keine Anfrage an YouTube; lp.js setzt das iframe erst danach ein.
     */
    public function videoStart(string $kennung, string $titel, array $bild, bool $wichtig = false, string $groesse = 'spalte'): string
    {
        $beschriftung = 'Video abspielen: ' . $titel . ' (lädt Inhalte von YouTube)';
        return '<div class="lp-video-rahmen">' . "\n"
            . sprintf('<button type="button" class="lp-video-start" data-lp-kennung="%s" data-lp-titel="%s" aria-label="%s">', $this->e($kennung), $this->e($titel), $this->e($beschriftung)) . "\n"
            . $this->bild($bild, 'lp-video-bild', $wichtig, true, $groesse) . "\n"
            . "</button>\n</div>\n"
            . '<p class="lp-video-link">' . $this->du('Mit dem Klick auf das Bild lädst du das Video von YouTube. Du kannst es auch', 'Mit dem Klick auf das Bild laden Sie das Video von YouTube. Sie können es auch')
            . ' <a href="https://www.youtube.com/watch?v=' . $this->e($kennung) . '">auf YouTube ansehen</a>.</p>';
    }

    /**
     * Eigenes Video (3.62.0): <video> mit Bedienleiste im 16:9-Rahmen, das Bild ist das Startbild (poster). preload="none": nichts lädt, bis der
     * Besucher startet; nichts startet von selbst (kein autoplay, kein muted, kein loop). Kein Drittanbieter — die Datei liegt im Seitenordner.
     * Die Datei wird hier noch einmal geprüft (Videodatei): ein Bauplan am Prüfer vorbei bekommt nie ein Video, das es nicht geben darf.
     * $endeKnopf (3.75.0, der Knopf des Kopfbereichs): Mit ihm liegt nach dem Ende des Videos eine Überlagerung über dem Rahmen (bis dahin hidden,
     * lp.js zeigt sie bei „ended“): das Startbild leicht weich, darüber der Knopf und „Nochmal ansehen“. Ohne ihn bleibt der Rahmen wie bisher.
     * Seit 3.81.0 kommt $endeKnopf auch aus video_ende_eigen (Kopfbereich) oder ende_knopf (Baustein „video“), und jeder Rahmen trägt einen
     * Abspielknopf (button.lp-video-play, im HTML hidden): lp.js zeigt ihn und nimmt bis zum Start die Bedienleiste weg. controls bleibt im HTML —
     * ohne JavaScript ist die Bedienleiste des Browsers der Weg zum Video (der Prüfer verlangt sie).
     */
    public function videoDatei(string $datei, string $titel, array $poster, ?array $endeKnopf = null): string
    {
        if (($f = Videodatei::fehler($this->seite, $datei)) !== null) {
            throw new BauFehler("Videodatei $datei: $f[0]");
        }
        [$start] = $this->bildDaten($poster);
        if ($endeKnopf !== null && $this->tot((string) $endeKnopf['ziel'])) {
            $endeKnopf = null; // 3.85.0: kein Knopf nach dem Ende, der ins Leere führt
        }
        $ende = $endeKnopf === null ? '' : "\n" . '<div class="lp-video-ende" hidden>' . "\n"
            . '<a class="btn btn-primary lp-knopf lp-video-ende-knopf" href="' . $this->e((string) $endeKnopf['ziel']) . '">' . $this->e((string) $endeKnopf['text']) . "</a>\n"
            . '<button type="button" class="lp-video-nochmal">Nochmal ansehen</button>' . "\n</div>";
        return '<div class="lp-video-rahmen"' . ($endeKnopf === null ? '' : ' data-lp-videoende') . '>' . "\n"
            . sprintf('<video class="lp-video-datei" controls preload="none" playsinline poster="%s" aria-label="%s">', $this->e($start), $this->e('Video: ' . $titel)) . "\n"
            . sprintf('<source src="%s" type="video/mp4">', $this->e($datei)) . "\n"
            . "</video>\n"
            . '<button type="button" class="lp-video-play" hidden aria-label="' . $this->e('Video abspielen: ' . $titel) . '"></button>' . "$ende\n</div>\n"
            . '<p class="lp-video-link">' . $this->du('Lässt sich das Video nicht abspielen? Du kannst es auch', 'Lässt sich das Video nicht abspielen? Sie können es auch')
            . ' <a href="' . $this->e($datei) . '">als Datei öffnen</a>.</p>';
    }

    /**
     * Die Bewegungsdatei eines Bausteins (3.64.0): wird hier noch einmal geprüft (Bewegung), ein Bauplan am Prüfer vorbei bekommt nie eine Datei, die
     * es nicht geben darf. Liefert das Bildverhältnis und die Maße der Leinwand (lange Seite 640 Punkte, so wie lp/bewegung.js sie auch setzt) und
     * merkt den Player zum Kopieren vor (live: dazu das Live-Skript, das erst nach dem Klick geladen wird).
     *
     * @return array{verhaeltnis: float, breite: int, hoehe: int}
     */
    public function bewegungsDatei(string $pfad, bool $live): array
    {
        if (($f = Bewegung::fehler($this->seite, $pfad)) !== null) {
            throw new BauFehler("Bewegungsdatei $pfad: $f[0]");
        }
        $v = (float) json_decode((string) file_get_contents("$this->seite/$pfad"), false, 8, JSON_THROW_ON_ERROR)->verhaeltnis;
        $this->kopien['es/bewegung.js'] = dirname(__DIR__) . '/bewegung.js';
        if ($live) {
            $this->kopien['es/bewegung-live.js'] = dirname(__DIR__) . '/bewegung-live.js';
        }
        return ['verhaeltnis' => $v, 'breite' => (int) round($v >= 1 ? 640 : 640 * $v), 'hoehe' => (int) round($v >= 1 ? 640 / $v : 640)];
    }

    /** JSON-LD, sicher gegen </script> und & im Text. */
    public function jsonLd(array $daten): string
    {
        $json = json_encode(['@context' => 'https://schema.org'] + $daten,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        return '<script type="application/ld+json">' . $json . '</script>';
    }

    public function datum(string $zeitpunkt): string
    {
        return Text::datum($zeitpunkt, $this->profil->sprache());
    }

    public function iso(string $zeitpunkt, int $plusMinuten = 0): string
    {
        return Text::iso($zeitpunkt, $plusMinuten);
    }
}
