<?php
/**
 * Seite ohne Termin (3.86.0, Albert Pucher 13.12.2026: „eine vollkommen neutrale Seite … ohne kommenden Termin, damit wir sie dauerhaft laufen lassen können“):
 * Der Baustein „termin“ hat den Schalter `sichtbar` (janein, Vorgabe an) wie die Anmeldung seit 3.85.0. Mit `"sichtbar": false` baut der Abschnitt nichts —
 * kein Termin, kein JSON-LD-Event, keine Uhr im Kopfbereich, kein Knopf zu ihm —, `termine`, `ort` und `wenn_leer` sind nicht Pflicht, und der Prüfer
 * sperrt die Seite nicht, wenn alle Termine vorbei sind. Dazu zwei Kleinigkeiten, ohne die eine solche Dauer-Seite nicht stimmt:
 * - `meta.anrede` (du | Sie): die Anrede der Seite, wenn sie von der des Profils abweicht — für alle festen Sätze des Baukastens, auch das Cookie-Banner.
 *   Ohne Anmeldeformular spricht das Banner nicht mehr vom Anmelden.
 * - Ein Abschluss ohne Text, dessen Knopf ins Leere führte (Ziel abgeschaltet), baut nichts statt eines leeren Bandes mit einer Überschrift.
 * Fehlen die Felder, baut jede Seite Byte für Byte wie bisher.
 *
 *   OT01 Katalog: termin.sichtbar und meta.anrede (seit 3.86.0, freiwillig), termin und abschluss geändert 3.86.0
 *   OT02 Schema: sichtbar nur true/false; ohne Termin sind termine (auch leer), ort und wenn_leer nicht Pflicht — mit Termin schon
 *   OT03 Bau mit Termin (Feld fehlt oder true): Byte für Byte dieselbe Seite
 *   OT04 Bau ohne Termin: kein Abschnitt, kein Event, keine Uhr, kein Link auf #termin; der Rest bleibt
 *   OT05 Prüfer: alle Termine vorbei sperrt nur mit Termin; „kostenlos“ neben einem verborgenen Preis ist kein Befund
 *   OT06 Anrede und Banner: meta.anrede Sie siezt Banner und feste Sätze; ohne Formular kein „anmelden“ im Banner; mit Formular und Profil-Anrede wie bisher
 *   OT07 Abschluss: ohne Text und ohne Knopf baut er nichts; mit Text bleibt er (ohne Knopf); mit lebendem Knopf wie bisher
 *   OT08 Musterbuch, Prüfliste, Skill und CHANGELOG kennen den Schalter
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Katalog;
use Endo\Lp\Profil;
use Endo\Lp\Pruefer;
use Endo\Lp\Schema;

const OT_PIXEL = '123456789012345';

$k = Katalog::laden();
$schema = static fn (array $s, string $ordner): string => H::texte(Schema::pruefen($s, $k, Profil::laden(H::testprofil()), $ordner));
/** Kopfbereich (Knopf zum Termin), Termin mit $sichtbar (null = ohne Feld), Anmeldung, Abschluss — wie die Vorlage „zoom-vortrag“. */
$plan = static function (?bool $sichtbar, array $hero = [], array $meta = []) use ($k): array {
    $s = H::seite([$k->baustein('termin')['beispiel'] + ['anker' => 'termin', 'preis' => 0]], $meta);
    $s['bausteine'][0] = array_filter($hero + ['knopf' => ['text' => 'Zum Termin', 'ziel' => '#termin']] + $s['bausteine'][0], static fn ($w) => $w !== null);
    if ($sichtbar !== null) {
        $s['bausteine'][1]['sichtbar'] = $sichtbar;
    }
    $s['bausteine'][] = $k->baustein('abschluss')['beispiel'];
    return $s;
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
$pruefe = static function (array $s, string $heute): array {
    $o = H::ordner($s);
    Bauer::bauen($o);
    return Pruefer::pruefen($o, $heute);
};

return [
    'OT01 Katalog: termin.sichtbar und meta.anrede (seit 3.86.0, freiwillig), termin und abschluss geändert 3.86.0' => static function () use ($k): void {
        $t = $k->baustein('termin');
        $f = $t['felder']['sichtbar'] ?? null;
        T::ok(is_array($f), 'Feld sichtbar im Baustein termin');
        T::eq([$f['typ'] ?? null, $f['seit'] ?? null], ['janein', '3.86.0'], 'janein, seit 3.86.0');
        T::ok(!($f['pflicht'] ?? false) && !isset($f['pflicht_wenn']) && !isset($f['nur_bei']), 'freiwillig, in jeder Darstellung');
        T::ok(str_contains((string) ($f['fehlt'] ?? ''), 'Termin'), 'fehlt: sagt, dass der Termin dann steht');
        T::ok(!isset($t['beispiel']['sichtbar']), 'das Katalog-Beispiel bleibt ohne das Feld');
        T::eq([$t['geaendert'], $k->baustein('abschluss')['geaendert']], ['3.86.0', '3.86.0'], 'termin und abschluss geändert 3.86.0');
        $a = $k->seite['felder']['anrede'] ?? [];
        T::eq([$a['typ'] ?? null, $a['werte'] ?? null, $a['seit'] ?? null, $a['pflicht'] ?? false], ['auswahl', ['du', 'Sie'], '3.86.0', false], 'meta.anrede: Auswahl du|Sie, freiwillig, seit 3.86.0');
    },
    'OT02 Schema: sichtbar nur true/false; ohne Termin nichts Pflicht, mit Termin wie bisher' => static function () use ($schema, $plan): void {
        $o = H::ordner($plan(null));
        foreach ([null, true, false] as $w) {
            T::eq($schema($plan($w), $o), '', 'gültig: ' . json_encode($w));
        }
        foreach (['ja' => 'ja', 'eins' => 1, 'leer' => ''] as $was => $w) {
            $s = $plan(null);
            $s['bausteine'][1]['sichtbar'] = $w;
            T::contains($schema($s, $o), '[sperrend] bausteine.1.sichtbar', "kein Wahrheitswert ($was): sperrend");
        }
        foreach ([false => '', true => 'sperrend'] as $an => $erwartet) {
            foreach (['termine leer' => ['termine' => []], 'ohne termine, ort, wenn_leer' => ['termine' => null, 'ort' => null, 'wenn_leer' => null]] as $was => $weg) {
                $s = $plan((bool) $an);
                $s['bausteine'][1] = array_filter($weg + $s['bausteine'][1], static fn ($w) => $w !== null);
                $text = $schema($s, $o);
                $erwartet === '' ? T::eq($text, '', "ohne Termin, $was: gültig") : T::contains($text, '[sperrend] bausteine.1', "mit Termin, $was: sperrend");
            }
        }
        $s = $plan(false);
        $s['bausteine'][1]['termine'] = [['beginn' => 'morgen']];
        T::contains($schema($s, $o), '[sperrend] bausteine.1.termine.0.beginn', 'ohne Termin: was dasteht, muss trotzdem stimmen');
        foreach (['Sie', 'du'] as $w) {
            T::eq($schema($plan(null, [], ['anrede' => $w]), $o), '', "meta.anrede $w gültig");
        }
        T::contains($schema($plan(null, [], ['anrede' => 'sie']), $o), '[sperrend] meta.anrede', 'meta.anrede „sie“ (klein) sperrend');
    },
    'OT03 Bau mit Termin (Feld fehlt oder true): Byte für Byte dieselbe Seite' => static function () use ($plan, $bau): void {
        [$ohne, $x] = $bau(H::ordner($plan(null)));
        [$an] = $bau(H::ordner($plan(true)));
        T::eq($an, $ohne, 'sichtbar: true baut dieselbe Seite wie ohne das Feld');
        T::eq($x->query('//section[contains(@class,"lp-termin")]')->length, 1, 'Testaufbau: der Termin steht');
        T::eq($x->query('//a[@href="#termin"]')->length, 1, 'Testaufbau: der Kopfbereich führt zum Termin');
        T::contains($ohne, '"@type":"Event"', 'Testaufbau: JSON-LD-Event');
    },
    'OT04 Bau ohne Termin: kein Abschnitt, kein Event, keine Uhr, kein Link auf #termin; der Rest bleibt' => static function () use ($plan, $bau): void {
        [$mit] = $bau(H::ordner($plan(null, ['countdown' => true])));
        T::contains($mit, 'lp-countdown', 'Testaufbau: mit Termin die Uhr im Kopfbereich');
        [$html, $x] = $bau(H::ordner($plan(false, ['countdown' => true])));
        T::eq($x->query('//section[contains(@class,"lp-termin")] | //*[@id="termin"]')->length, 0, 'kein Abschnitt Termin');
        T::eq($x->query('//a[@href="#termin"]')->length, 0, 'kein Knopf zum Termin');
        foreach (['"@type":"Event"', 'lp-countdown', 'lp-termin', 'Teilnahme kostenlos', '2099-10-06', 'Nächster Termin'] as $s) {
            T::notContains($html, $s, "nichts von $s");
        }
        T::eq($x->query('//h1')->length, 1, 'der Kopfbereich bleibt (eine H1)');
        T::eq($x->query('//form[contains(@class,"lp-formular")]')->length, 1, 'das Formular bleibt');
        T::eq($x->query('//section[contains(@class,"lp-abschluss")]//a[@href="#anmeldung"]')->length, 1, 'der Abschluss führt weiter zum Formular');
    },
    'OT05 Prüfer: vergangene Termine sperren nur mit Termin; verborgener Preis ist kein Befund' => static function () use ($plan, $pruefe): void {
        $vorbei = static function (?bool $sichtbar) use ($plan): array {
            $s = $plan($sichtbar);
            $s['bausteine'][1]['termine'] = [['beginn' => '2026-12-15T19:00', 'dauer_min' => 90]];
            return $s;
        };
        T::contains(H::texte(H::sperrend($pruefe($vorbei(null), '2027-01-10T12:00'))), 'alle Termine vergangen', 'mit Termin: alle vorbei ist sperrend');
        $ohne = H::texte($pruefe($vorbei(false), '2027-01-10T12:00'));
        T::notContains($ohne, 'Termin', 'ohne Termin: kein Befund zu Terminen (auch kein Hinweis „vergangen“)');
        T::eq(H::texte(H::sperrend($pruefe($vorbei(false), '2027-01-10T12:00'))), '', 'ohne Termin: nichts sperrend');
        $preis = static function (?bool $sichtbar) use ($plan): array {
            $s = $plan($sichtbar);
            $s['bausteine'][1]['preis'] = 25;
            return $s;   // der Kopfbereich des Beispiels verspricht „Kostenloser Online-Abend“
        };
        T::contains(H::texte($pruefe($preis(null), '2026-09-27T12:00')), 'kostenlos', 'mit Termin: Preis 25 € neben „kostenlos“ ist ein Befund');
        T::notContains(H::texte($pruefe($preis(false), '2026-09-27T12:00')), 'kostenlos', 'ohne Termin: der Preis steht nicht da, kein Befund');
    },
    'OT06 Anrede und Banner: meta.anrede, ohne Formular kein „anmelden“' => static function () use ($plan, $bau, $k): void {
        $banner = static fn (DOMXPath $x): string => trim((string) $x->query('//p[contains(@class,"lp-banner-text")]')->item(0)?->textContent);
        [$du, $x] = $bau(H::ordner($plan(null, [], ['meta_pixel_id' => OT_PIXEL])));
        T::eq($banner($x), Profil::PIXEL_STANDARD['du'] . ' Mehr dazu in der Datenschutzerklärung', 'mit Formular, Profil duzt: das Banner wie bisher');
        [, $xs] = $bau(H::ordner($plan(null, [], ['meta_pixel_id' => OT_PIXEL, 'anrede' => 'Sie'])));
        T::eq($banner($xs), Profil::PIXEL_STANDARD['Sie'] . ' Mehr dazu in der Datenschutzerklärung', 'meta.anrede Sie: das Banner siezt');
        [, $xd] = $bau(H::ordner($plan(null, [], ['meta_pixel_id' => OT_PIXEL, 'anrede' => 'du'])));
        T::eq($banner($xd), $banner($x), 'meta.anrede du auf einem Du-Profil: dasselbe Banner');
        $ohneFormular = static function (array $meta) use ($plan): array {
            $s = $plan(false, [], $meta);
            $s['bausteine'][2]['sichtbar'] = false;
            return $s;
        };
        [$html, $xo] = $bau(H::ordner($ohneFormular(['meta_pixel_id' => OT_PIXEL, 'anrede' => 'Sie'])));
        $text = $banner($xo);
        T::ok(str_starts_with($text, 'Mit Ihrer Zustimmung setzen wir das Meta-Pixel'), 'ohne Formular, Sie: das Banner siezt');
        T::notContains($text, 'anmeld', 'ohne Formular: kein „anmelden“ im Banner');
        T::contains($text, 'ob Sie über eine Anzeige zu uns kommen.', 'ohne Formular: es misst nur, ob jemand über eine Anzeige kommt');
        T::notContains(mb_strtolower($text), ' du ', 'ohne Formular, Sie: kein „du“');
        [, $xod] = $bau(H::ordner($ohneFormular(['meta_pixel_id' => OT_PIXEL])));
        T::contains($banner($xod), 'ob du über eine Anzeige zu uns kommst.', 'ohne Formular, Profil duzt: ohne „anmelden“, per du');
        // Ein fester Satz eines Bausteins folgt meta.anrede: der Hinweis unter dem YouTube-Video.
        $mitVideo = static function (array $meta) use ($plan): array {
            $s = $plan(null, ['video_kennung' => 'AbCdEfGhIjk'], $meta);
            return $s;
        };
        [$v] = $bau(H::ordner($mitVideo(['anrede' => 'Sie'])));
        [$vd] = $bau(H::ordner($mitVideo([])));
        T::contains($vd, 'lädst du das Video', 'Profil duzt: „lädst du das Video“');
        T::notContains($v, 'lädst du das Video', 'meta.anrede Sie: kein „du“ im Hinweis zum Video');
    },
    'OT07 Abschluss: ohne Text und ohne Knopf baut er nichts, mit Text bleibt er' => static function () use ($plan, $bau): void {
        [$mit, $x] = $bau(H::ordner($plan(null)));
        T::eq($x->query('//section[contains(@class,"lp-abschluss")]//a[@href="#anmeldung"]')->length, 1, 'mit Formular: der Abschluss mit Knopf wie bisher');
        $s = $plan(null);
        $s['bausteine'][2]['sichtbar'] = false;
        [$html, $xo] = $bau(H::ordner($s));
        T::eq($xo->query('//section[contains(@class,"lp-abschluss")]')->length, 0, 'ohne Formular, Abschluss ohne Text: kein leeres Band');
        T::notContains($html, 'Sei dabei', 'die Überschrift des Abschlusses steht nicht allein da');
        $s['bausteine'][3]['text'] = 'Fragen beantworten wir gern per E-Mail.';
        [, $xt] = $bau(H::ordner($s));
        T::eq($xt->query('//section[contains(@class,"lp-abschluss")]//h2')->length, 1, 'mit Text: der Abschluss bleibt mit Überschrift');
        T::eq($xt->query('//section[contains(@class,"lp-abschluss")]//p[contains(.,"Fragen beantworten")]')->length, 1, 'mit Text: der Text steht da');
        T::eq($xt->query('//section[contains(@class,"lp-abschluss")]//a')->length, 0, 'mit Text: kein Knopf ins Leere');
    },
    'OT08 Musterbuch, Prüfliste, Skill und CHANGELOG kennen den Schalter' => static function (): void {
        $w = H::wurzel();
        $m = json_decode((string) file_get_contents("$w/lp/musterbuch/termin--karte--ohne.json"), true);
        $t = array_values(array_filter($m['bausteine'], static fn (array $b): bool => $b['typ'] === 'termin'));
        T::eq($t[0]['sichtbar'] ?? null, false, 'Musterbuch: Seite mit abgeschaltetem Termin');
        $html = (string) @file_get_contents("$w/musterbuch/termin--karte--ohne/index.html");
        T::ok($html !== '', 'gebautes Musterbuch hat die Seite (php ci/musterbuch-bauen.php)');
        T::notContains($html, 'href="#termin"', 'die gebaute Musterseite hat keinen toten Anker');
        T::notContains($html, 'lp-termin', 'die gebaute Musterseite zeigt keinen Termin');
        T::contains((string) file_get_contents("$w/lp/pruefliste.json"), 'tests/ohnetermin.test.php', 'Prüfliste nennt den Test');
        $skill = (string) file_get_contents("$w/lp/SKILL.md");
        T::ok(str_contains($skill, 'mit false ist die Seite ohne Termin') && str_contains($skill, 'die Seite spricht in der Anrede des Profils'), 'lp/SKILL.md nennt beide Felder (php ci/skill-bauen.php)');
        T::contains((string) file_get_contents("$w/CHANGELOG.md"), '## [3.86.0]', 'CHANGELOG hat 3.86.0');
    },
];
