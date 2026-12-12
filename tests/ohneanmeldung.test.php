<?php
/**
 * Seite ohne Anmeldeformular (3.85.0, Martin 12.12.2026: „Das muss natürlich variabel sein, damit man auch Standard-Landingpages bauen kann.“):
 * Der Baustein „anmeldung“ hat den Schalter `sichtbar` (janein, Vorgabe an). Mit `"sichtbar": false` baut der Abschnitt nichts, und kein Knopf
 * führt mehr zu ihm — Kopfbereich, Abschluss, Knopf nach dem Video, Schnellwahl 1 und der zweite Anmeldeknopf unter der Aufzeichnung fallen weg,
 * statt ins Leere (#anmeldung) zu zeigen. Der Prüfer verlangt dann kein Formularziel und keine Einwilligung. Der Baustein bleibt im Bauplan (das Panel
 * adressiert Felder über ihre Stelle). Fehlt das Feld oder steht es auf true, baut jede Seite Byte für Byte wie bisher.
 *
 *   OA01 Katalog: Feld sichtbar (janein, seit 3.85.0, freiwillig), Baustein geändert 3.85.0, Beispiel ohne Feld
 *   OA02 Schema: true und false gültig, sonst sperrend
 *   OA03 Bau mit Formular (Feld fehlt oder true): Byte für Byte dieselbe Seite
 *   OA04 Bau ohne Formular: kein Abschnitt, kein Formular, kein Link auf #anmeldung; Knöpfe zu anderen Zielen bleiben
 *   OA05 Schnellwahl ohne Formular: Erfolgsberichte und Aufzeichnung bleiben, Anmeldeknöpfe fallen weg
 *   OA06 Knopf nach dem Video fällt ohne Formular weg (Kopfbereich und Baustein „video“)
 *   OA07 Prüfer: ohne Formular kein Formularziel nötig, keine Befunde zur Anmeldung; mit Formular unverändert
 *   OA08 Musterbuch, Prüfliste, Skill und CHANGELOG kennen den Schalter
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Katalog;
use Endo\Lp\Profil;
use Endo\Lp\Pruefer;
use Endo\Lp\Schema;

const OA_VIDEO = 'vid/eigen-0123456789abcdef.mp4';
const OA_KOPF = "\0\0\0\x18ftypmp42\0\0\0\0mp42isom";

$k = Katalog::laden();
$schema = static fn (array $s, string $ordner): string => H::texte(Schema::pruefen($s, $k, Profil::laden(H::testprofil()), $ordner));
/** Kopfbereich, Termin, Anmeldung (mit $sichtbar, null = ohne Feld) und Abschluss — wie die Vorlage „zoom-vortrag“. */
$plan = static function (?bool $sichtbar, array $hero = []) use ($k): array {
    $s = H::seite([$k->baustein('termin')['beispiel'] + ['anker' => 'termin']]);
    $s['bausteine'][0] = array_filter($hero + $s['bausteine'][0], static fn ($w) => $w !== null);
    if ($sichtbar !== null) {
        $s['bausteine'][2]['sichtbar'] = $sichtbar;
    }
    $s['bausteine'][] = $k->baustein('abschluss')['beispiel'];
    return $s;
};
$mitVideo = static function (array $plan): string {
    $o = H::ordner($plan);
    @mkdir("$o/vid", 0700, true);
    file_put_contents("$o/" . OA_VIDEO, OA_KOPF . str_repeat('x', 100));
    return $o;
};
$bau = static function (string $ordner): array {
    T::eq(H::texte(Bauer::bauen($ordner)->befunde), '', 'Bau ohne Befunde');
    $html = (string) @file_get_contents("$ordner/index.html");
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="UTF-8">' . ($html ?: '<p></p>'), LIBXML_NONET);
    libxml_clear_errors();
    return [$html, new DOMXPath($d)];
};
/** Kein Link, kein Abschnitt, kein Formular der Anmeldung. */
$ohneAnmeldung = static function (string $html, DOMXPath $x, string $was): void {
    T::eq($x->query('//a[@href="#anmeldung"]')->length, 0, "$was: kein Link auf #anmeldung");
    T::eq($x->query('//*[@id="anmeldung"] | //section[contains(@class,"lp-anmeldung")] | //form')->length, 0, "$was: kein Abschnitt, kein Formular");
    T::eq($x->query('//*[@data-lp-knopf="anmelden"]')->length, 0, "$was: kein Knopf, der „anmelden“ an die Statistik meldet");
    foreach (['lp-mitlaufknopf', 'name="einwilligung"', 'name="liste"', 'lp-anmeldung-danke'] as $s) {
        T::notContains($html, $s, "$was: nichts von $s");
    }
};

return [
    'OA01 Katalog: anmeldung.sichtbar (janein, seit 3.85.0, freiwillig), Baustein geändert 3.85.0, Beispiel ohne Feld' => static function () use ($k): void {
        $a = $k->baustein('anmeldung');
        $f = $a['felder']['sichtbar'] ?? null;
        T::ok(is_array($f), 'Feld sichtbar im Baustein anmeldung');
        T::eq($f['typ'] ?? null, 'janein', 'Typ janein');
        T::eq($f['seit'] ?? null, '3.85.0', 'seit 3.85.0');
        T::ok(!($f['pflicht'] ?? false) && !isset($f['pflicht_bei']) && !isset($f['pflicht_wenn']) && !isset($f['nur_bei']), 'freiwillig, in jeder Darstellung');
        T::ok(str_contains((string) ($f['fehlt'] ?? ''), 'Formular'), 'fehlt: sagt, dass das Formular dann steht');
        T::ok(!isset($a['beispiel']['sichtbar']), 'das Katalog-Beispiel bleibt ohne das Feld');
        T::eq($a['geaendert'], '3.85.0', 'Baustein anmeldung geändert 3.85.0');
    },
    'OA02 Schema: true und false gültig, kein Wahrheitswert sperrend' => static function () use ($schema, $plan): void {
        $o = H::ordner($plan(null));
        foreach ([null, true, false] as $w) {
            T::eq($schema($plan($w), $o), '', 'gültig: ' . json_encode($w));
        }
        foreach (['ja' => 'ja', 'eins' => 1, 'Text' => 'false', 'leer' => ''] as $was => $w) {
            $s = $plan(null);
            $s['bausteine'][2]['sichtbar'] = $w;
            T::contains($schema($s, $o), '[sperrend] bausteine.2.sichtbar', "kein Wahrheitswert ($was): sperrend");
        }
    },
    'OA03 Bau mit Formular (Feld fehlt oder true): Byte für Byte dieselbe Seite' => static function () use ($plan, $bau): void {
        [$ohne, $x] = $bau(H::ordner($plan(null)));
        [$an] = $bau(H::ordner($plan(true)));
        T::eq($an, $ohne, 'sichtbar: true baut dieselbe Seite wie ohne das Feld');
        T::eq($x->query('//form[contains(@class,"lp-formular")]')->length, 1, 'Testaufbau: das Formular steht');
        T::eq($x->query('//a[@href="#anmeldung"]')->length, 2, 'Testaufbau: Kopfbereich und Abschluss führen zum Formular');
    },
    'OA04 Bau ohne Formular: kein Abschnitt, kein Link auf #anmeldung; der Rest der Seite bleibt' => static function () use ($plan, $bau, $ohneAnmeldung): void {
        [$mit] = $bau(H::ordner($plan(null)));
        $s = $plan(false, ['knopf' => null]);
        $s['bausteine'][1]['knopf'] = ['text' => 'Zum Termin', 'ziel' => '#termin'];
        [$html, $x] = $bau(H::ordner($plan(false)));
        $ohneAnmeldung($html, $x, 'ohne Formular');
        T::eq($x->query('//h1')->length, 1, 'der Kopfbereich bleibt (eine H1)');
        T::eq($x->query('//section[contains(@class,"lp-abschluss")]//h2')->length, 1, 'der Abschluss bleibt mit Überschrift');
        T::eq($x->query('//section[contains(@class,"lp-abschluss")]//a')->length, 0, 'der Abschluss hat keinen Knopf ins Leere');
        T::eq($x->query('//section[contains(@class,"lp-termin")]')->length, 1, 'der Termin bleibt');
        T::ok(strlen($html) < strlen($mit), 'die Seite ist kürzer als mit Formular');
        // Ein Knopf zu einem anderen Abschnitt bleibt.
        [$html2, $x2] = $bau(H::ordner($s));
        T::eq($x2->query('//section[contains(@class,"lp-termin")]//a[@href="#termin"]')->length, 1, 'der Knopf zum Termin bleibt');
        $ohneAnmeldung($html2, $x2, 'ohne Formular, Knopf zum Termin');
    },
    'OA05 Schnellwahl ohne Formular: Erfolgsberichte und Aufzeichnung bleiben, Anmeldeknöpfe fallen weg' => static function () use ($plan, $bau, $ohneAnmeldung): void {
        $hero = ['schnellwahl' => true, 'bericht_ziel' => 'https://beispiel.invalid/erfahrungen', 'aufzeichnung_kennung' => 'AbCdEfGhIjk',
            'aufzeichnung_bild' => ['datei' => 'bestand/beispiel-vortrag.webp']];
        [, $xm] = $bau(H::ordner($plan(null, $hero)));
        T::eq($xm->query('//nav[contains(@class,"lp-schnellwahl")]//a')->length, 3, 'Testaufbau: mit Formular drei Knöpfe');
        T::eq($xm->query('//div[contains(@class,"lp-aufzeichnung")]//a[@href="#anmeldung"]')->length, 1, 'Testaufbau: mit Formular der zweite Anmeldeknopf');
        [$html, $x] = $bau(H::ordner($plan(false, $hero)));
        $ohneAnmeldung($html, $x, 'Schnellwahl');
        $knoepfe = $x->query('//nav[contains(@class,"lp-schnellwahl")]//a');
        T::eq($knoepfe->length, 2, 'zwei Knöpfe unter dem Titel');
        T::eq($knoepfe->item(0)?->getAttribute('href'), 'https://beispiel.invalid/erfahrungen', 'zuerst die Erfolgsberichte (eigene Adresse)');
        T::eq($knoepfe->item(1)?->getAttribute('data-lp-knopf'), 'aufzeichnung', 'dann die Aufzeichnung');
        T::notContains($html, 'Jetzt zum nächsten Live-Zoom anmelden', 'kein „Jetzt zum nächsten Live-Zoom anmelden“');
        T::eq($x->query('//div[contains(@class,"lp-aufzeichnung")]//*[contains(@class,"lp-video-rahmen")]')->length, 1, 'die Aufzeichnung bleibt');
    },
    'OA06 Knopf nach dem Video: fällt ohne Formular weg (Kopfbereich und Baustein „video“)' => static function () use ($plan, $bau, $mitVideo, $ohneAnmeldung, $k): void {
        $hero = ['video_datei' => OA_VIDEO, 'video_ende_knopf' => true];
        [, $xm] = $bau($mitVideo($plan(null, $hero)));
        T::eq($xm->query('//div[contains(@class,"lp-video-ende")]')->length, 1, 'Testaufbau: mit Formular die Überlagerung');
        [$html, $x] = $bau($mitVideo($plan(false, $hero)));
        $ohneAnmeldung($html, $x, 'Video im Kopfbereich');
        T::eq($x->query('//div[contains(@class,"lp-video-ende")] | //*[@data-lp-videoende]')->length, 0, 'keine Überlagerung, keine Marke am Rahmen');
        T::eq($x->query('//video[contains(@class,"lp-video-datei")]')->length, 1, 'das Video bleibt');
        // Baustein „video“ mit eigenem Knopf nach dem Ende.
        $s = $plan(false);
        $v = ['typ' => 'video', 'variante' => $k->baustein('video')['varianten'][0], 'titel' => 'Kurz erklärt', 'anbieter' => 'datei', 'datei' => OA_VIDEO,
            'vorschau' => ['datei' => 'bestand/beispiel-video.webp'], 'ende_knopf' => ['text' => 'Jetzt anmelden', 'ziel' => '#anmeldung']];
        array_splice($s['bausteine'], 1, 0, [$v]);
        [$html2, $x2] = $bau($mitVideo($s));
        $ohneAnmeldung($html2, $x2, 'Baustein video');
        T::eq($x2->query('//div[contains(@class,"lp-video-ende")]')->length, 0, 'Baustein video: keine Überlagerung');
    },
    'OA07 Prüfer: ohne Formular kein Formularziel nötig und keine Befunde zur Anmeldung; mit Formular unverändert' => static function () use ($plan): void {
        $profil = H::profilKopie();
        $p = json_decode((string) file_get_contents("$profil/profil.json"), true);
        $p['formularziel'] = '';
        file_put_contents("$profil/profil.json", json_encode($p, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
        $pruefe = static function (array $s) use ($profil): array {
            $o = H::ordner($s, null, $profil);
            Bauer::bauen($o);
            return Pruefer::pruefen($o, '2026-09-27T12:00');
        };
        $mit = H::texte($pruefe($plan(null)));
        T::contains($mit, '[sperrend] profil.formularziel', 'mit Formular: leeres Formularziel bleibt sperrend');
        $befunde = $pruefe($plan(false));
        $ohne = H::texte($befunde);
        foreach (['formularziel', 'Einwilligung', 'Honigtopf', '#anmeldung', 'anker'] as $s) {
            T::notContains($ohne, $s, "ohne Formular: kein Befund zu $s");
        }
        T::eq(H::texte(H::sperrend($befunde)), '', 'ohne Formular: nichts sperrend');
    },
    'OA08 Musterbuch, Prüfliste, Skill und CHANGELOG kennen den Schalter' => static function (): void {
        $w = H::wurzel();
        $m = json_decode((string) file_get_contents("$w/lp/musterbuch/anmeldung--karte--ohne.json"), true);
        $a = array_values(array_filter($m['bausteine'], static fn (array $b): bool => $b['typ'] === 'anmeldung'));
        T::eq($a[0]['sichtbar'] ?? null, false, 'Musterbuch: Seite mit abgeschaltetem Formular');
        T::ok(is_file("$w/musterbuch/anmeldung--karte--ohne/index.html"), 'gebautes Musterbuch hat die Seite (php ci/musterbuch-bauen.php)');
        T::notContains((string) @file_get_contents("$w/musterbuch/anmeldung--karte--ohne/index.html"), 'href="#anmeldung"', 'die gebaute Musterseite hat keinen toten Anker');
        T::contains((string) file_get_contents("$w/lp/pruefliste.json"), 'tests/ohneanmeldung.test.php', 'Prüfliste nennt den Test');
        T::contains((string) file_get_contents("$w/lp/SKILL.md"), 'sichtbar', 'lp/SKILL.md nennt das Feld (php ci/skill-bauen.php)');
        T::contains((string) file_get_contents("$w/CHANGELOG.md"), '## [3.85.0]', 'CHANGELOG hat 3.85.0');
    },
];
