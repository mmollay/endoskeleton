<?php
/**
 * Baut eine Landingpage aus ihrem Ordner: seite.json + ENDOSKELETON + profil/ → index.html, impressum.html,
 * datenschutz.html, robots.txt, es/. Ohne Netz, KI, Uhr und Zufall: zweimal bauen = dieselben Bytes.
 * Geschrieben wird nur, wenn es keine sperrenden Befunde gibt.
 */

declare(strict_types=1);

namespace Endo\Lp;

final class Bauer
{
    /** $felder (3.74.0): jedes Textstück trägt seinen Pfad im Bauplan (Kontext::feld) — nur für die Vorschau des Panels, nie für die Auslieferung. */
    public static function bauen(string $seite, bool $schreiben = true, ?string $endo = null, bool $felder = false): Ergebnis
    {
        $endo ??= dirname(__DIR__, 2);
        $version = trim((string) file_get_contents("$endo/VERSION"));
        $marke = is_file("$seite/ENDOSKELETON") ? trim((string) file_get_contents("$seite/ENDOSKELETON")) : '';
        if (!preg_match('/^\d+\.\d+\.\d+$/', $marke) || $marke !== $version) {
            throw new BauFehler("ENDOSKELETON der Seite ist „{$marke}“, dieser Stand ist $version — mit /home/pawbot/projects/endoskeleton-versionen/<Marke>/lp/bauen.php bauen");
        }
        if (!is_dir("$seite/profil")) {
            throw new BauFehler("$seite/profil fehlt — zuerst lp/profil-uebernehmen.php ausführen");
        }
        try {
            $profil = Profil::laden("$seite/profil");
        } catch (\RuntimeException $e) {
            throw new BauFehler($e->getMessage(), 0, $e);
        }
        try {
            $plan = json_decode((string) @file_get_contents("$seite/seite.json"), true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return new Ergebnis([Befund::sperrend('seite.json', 'seite.json ist kein gültiges JSON: ' . $e->getMessage(),
                'Der Bauplan der Seite ist beschädigt und kann nicht gelesen werden.')]);
        }
        $katalog = Katalog::laden("$endo/lp/bausteine.json");
        $befunde = array_merge($profil->pruefen(), Schema::pruefen($plan, $katalog, $profil, $seite));
        if (Befund::sperrt($befunde)) {
            return new Ergebnis($befunde);
        }
        $befunde = array_merge($befunde, self::kontrast($katalog, $profil));
        if (Befund::sperrt($befunde)) {
            return new Ergebnis($befunde);
        }

        $meta = $plan['meta'];
        $k = new Kontext($profil, $meta, $seite, $felder, $plan['bausteine']);
        $bloecke = [];
        foreach (self::folge($plan['bausteine']) as $i) {
            $b = $plan['bausteine'][$i];
            if (Kontext::abgeschaltet($b)) {
                continue; // 3.85.0: Seite ohne Anmeldeformular
            }
            $b['variante'] ??= $katalog->baustein($b['typ'])['varianten'][0];
            $bloecke[] = self::vorlage("$endo/lp/bausteine/{$b['typ']}.php", ['b' => $b, 'k' => $k, 'nr' => $i + 1]);
        }

        $dateien = [];
        $logo = (string) $profil->daten['logo']['datei'];
        $dateien['es/' . $logo] = (string) file_get_contents("$seite/profil/$logo");
        if (is_dir("$seite/profil/schrift")) {
            foreach (Dateien::eintraege("$seite/profil/schrift") as $s) {
                if (str_ends_with($s, '.woff2') && is_file("$seite/profil/schrift/$s") && !is_link("$seite/profil/schrift/$s")) {
                    $dateien["es/schrift/$s"] = (string) file_get_contents("$seite/profil/schrift/$s");
                }
            }
        }
        foreach ($k->kopien as $ziel => $quelle) {
            $dateien[$ziel] = (string) file_get_contents($quelle);
        }
        $dateien += $k->erzeugt;   // kleinere Fassungen der Bilder für srcset (3.70.0, Bildgroessen)
        $vorschau = Vorschau::bauen($plan, $profil, $seite, $katalog);
        $befunde = array_merge($befunde, $vorschau['befunde']);
        $dateien += $vorschau['dateien'];
        $dateien['es/lp.css'] = self::css($endo, $version, $profil);
        $dateien['es/lp.js'] = (string) file_get_contents("$endo/lp/lp.js");
        $rahmen = [
            'k' => $k, 'version' => $version, 'logo' => "es/$logo",
            'css' => 'es/lp.css?v=' . substr(hash('sha256', $dateien['es/lp.css']), 0, 10),
            'js' => 'es/lp.js?v=' . substr(hash('sha256', $dateien['es/lp.js']), 0, 10),
            'pixel' => isset($meta['meta_pixel_id']) ? (string) $meta['meta_pixel_id'] : null,   // Meta-Pixel (3.73.0): Banner auf jeder Seite, geladen erst nach Zustimmung (lp.js)
            'ga4' => isset($meta['ga4_id']) ? (string) $meta['ga4_id'] : null,   // Google Analytics 4 (3.87.0): dasselbe Banner, gtag.js erst nach Zustimmung (lp.js), kein Tag Manager
        ];
        // Zählung ohne Formular (3.88.0): Liste und Zähl-Adresse am <body> — nur auf der Seite selbst, nie auf Impressum und Datenschutz
        $zaehlen = self::zaehlen($plan['bausteine'], (string) ($profil->daten['formularziel'] ?? ''));
        $indexieren = ($meta['indexieren'] ?? false) === true;
        // Bewegung (3.64.0): der Player nur auf der Seite selbst; sein Stempel deckt das Live-Skript mit ab, das er nach dem Klick nachlädt
        $bewegung = isset($dateien['es/bewegung.js'])
            ? 'es/bewegung.js?v=' . substr(hash('sha256', $dateien['es/bewegung.js'] . ($dateien['es/bewegung-live.js'] ?? '')), 0, 10) : null;
        $dateien['index.html'] = self::vorlage("$endo/lp/rahmen.php", $rahmen + ['bewegung' => $bewegung, 'zaehlen' => $zaehlen,
            'titel' => $meta['titel'], 'beschreibung' => $meta['beschreibung'], 'noindex' => !$indexieren, 'og' => $vorschau['og'],
            'inhalt' => implode("\n", $bloecke),
        ]);
        $firma = (string) $profil->daten['firma']['name'];
        foreach (['impressum' => 'Impressum', 'datenschutz' => 'Datenschutzerklärung'] as $name => $ueberschrift) {
            $dateien["$name.html"] = self::vorlage("$endo/lp/rahmen.php", $rahmen + [
                'titel' => "$ueberschrift – $firma", 'beschreibung' => "$ueberschrift von $firma", 'noindex' => true, 'og' => null,
                'inhalt' => "<section class=\"lp-block lp-rechtsseite\" aria-labelledby=\"lp-recht-titel\">\n<div class=\"lp-block-innen container\">\n"
                    . "<h1 id=\"lp-recht-titel\">$ueberschrift</h1>\n" . Rechtstext::html($name === 'datenschutz' && $rahmen['ga4'] !== null
                        ? Profil::datenschutzMitGa4($profil->rechtstext($name), $profil->daten, $k->anrede()) : $profil->rechtstext($name), $profil->hosts())
                    . "\n<p><a href=\"index.html\">Zurück zur Seite</a></p>\n</div>\n</section>",
            ]);
        }
        $dateien['robots.txt'] = $indexieren ? "User-agent: *\nAllow: /\n" : ($vorschau['og'] !== null ? Vorschau::ROBOTS_OHNE_SUCHE : "User-agent: *\nDisallow: /\n");
        ksort($dateien, SORT_STRING);

        if ($schreiben) {
            Dateien::loeschen("$seite/es");
            foreach ($dateien as $pfad => $inhalt) {
                Dateien::schreiben("$seite/$pfad", $inhalt);
            }
        }
        return new Ergebnis($befunde, $dateien);
    }

    /**
     * Was die anonyme Statistik von lp.js braucht (3.88.0), unabhängig davon, ob die Seite ein Formular zeigt: die Liste aus dem ersten Baustein
     * „anmeldung“ mit einer Liste (auch abgeschaltet, `sichtbar` = false — seine Werte bleiben im Bauplan) und die Zähl-Adresse aus dem Formularziel
     * des Profils (Pfad endet auf /anmelden → /treffer, ohne Suche und Anker — dieselbe Ableitung wie in lp.js). Fehlt eines davon: null, die Seite
     * zählt dann wie bisher nichts.
     *
     * @param array<int,mixed> $bausteine
     * @return ?array{liste: string, ziel: string}
     */
    public static function zaehlen(array $bausteine, string $formularziel): ?array
    {
        $liste = null;
        foreach ($bausteine as $b) {
            if (is_array($b) && ($b['typ'] ?? '') === 'anmeldung' && is_string($b['liste'] ?? null) && $b['liste'] !== '') {
                $liste = $b['liste'];
                break;
            }
        }
        $t = parse_url($formularziel);
        if ($liste === null || !is_array($t) || ($t['scheme'] ?? '') !== 'https' || !isset($t['host']) || isset($t['user']) || isset($t['port'])
            || preg_match('~/anmelden\z~', (string) ($t['path'] ?? '')) !== 1) {
            return null;
        }
        return ['liste' => $liste, 'ziel' => 'https://' . $t['host'] . substr($t['path'], 0, -strlen('anmelden')) . 'treffer'];
    }

    /**
     * Kontrast als Matrix: jede Schriftfarbe auf jeder Fläche, Knopfschrift auch auf der Hover-Farbe, Fokusrahmen
     * auf jeder Fläche (lp/bausteine.json „rahmen.farbpaare“). Text 4,5:1, Fokusrahmen 3:1 — auch für kleine,
     * fette Schrift gilt 4,5:1 (Beschriftungen, Termindatum auf dem Handy, **fett** im Fließtext).
     * @return list<Befund>
     */
    public static function kontrast(Katalog $katalog, Profil $profil): array
    {
        return Kontrast::pruefe($profil->tokens, $katalog->rahmen['farbpaare'], 'profil.css', 'Kundenprofil');
    }

    private static function css(string $endo, string $version, Profil $profil): string
    {
        $p = (string) Kontrast::hex($profil->tokens['--primary']);
        $rgb = implode(', ', array_map('hexdec', str_split(substr($p, 1), 2)));
        return "/* SSI Endoskeleton $version — Landingpage: base.css + Profil + lp.css */\n"
            . file_get_contents("$endo/base.css") . "\n"
            . $profil->css . "\n"
            . ":root {\n  --primary-rgb: $rgb;\n}\n\n"
            . file_get_contents("$endo/lp/lp.css");
    }

    /**
     * Reihenfolge der Abschnitte auf der Seite (3.72.0): Ein Hinweis-Kasten mit `vor_anmeldung` steht direkt vor dem Abschnitt Anmeldung, alles
     * andere an seinem Platz im Bauplan. Ohne Anmeldung bleibt auch der Kasten an seinem Platz. Die Nummer jedes Abschnitts (Kennungen, Befunde)
     * bleibt seine Stelle im Bauplan.
     *
     * @return list<int> Stellen im Bauplan in der Folge der Seite
     */
    private static function folge(array $bausteine): array
    {
        $anmeldung = array_search('anmeldung', array_column($bausteine, 'typ'), true);
        $vor = static fn (array $b): bool => $anmeldung !== false && $b['typ'] === 'hinweis' && ($b['vor_anmeldung'] ?? false) === true;
        $folge = [];
        foreach ($bausteine as $i => $b) {
            if ($i === $anmeldung) {
                array_push($folge, ...array_keys(array_filter($bausteine, $vor)));
            }
            if (!$vor($b)) {
                $folge[] = $i;
            }
        }
        return $folge;
    }

    /** Führt eine Vorlage mit eigenen Variablen aus und gibt ihre Ausgabe zurück. */
    private static function vorlage(string $datei, array $vars): string
    {
        ob_start();
        try {
            (static function (string $__datei, array $__vars): void {
                extract($__vars);
                require $__datei;
            })($datei, $vars);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
