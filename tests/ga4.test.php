<?php
/**
 * Google Analytics 4 nur mit Einwilligung (3.87.0) — wie das Meta-Pixel (3.73.0), mit EINEM Banner für beides.
 *
 *   GA01  Katalog: meta.ga4_id (Kennung, `G-` und 4–12 Großbuchstaben/Ziffern, seit 3.87.0)
 *   GA02  Nur GA4: ein Banner mit data-lp-ga4 (ohne data-lp-pixel), Titel „Cookies für Statistik“, Text nennt Google Analytics und nicht Meta (du und Sie),
 *         Widerruf-Knopf; im HTML keine Adresse von Google; die Datenschutzerklärung bekommt den Absatz „Google Analytics“
 *   GA03  Pixel und GA4: genau ein Banner mit beiden Kennungen, Titel „Cookies für Anzeigen und Statistik“, Text nennt Meta und Google (mit und ohne Formular)
 *   GA04  Ohne GA4: kein Absatz zu Google, Bannertext des Pixels unverändert; nennt das Profil Google Analytics schon selbst, kommt kein zweiter Absatz
 *   GA05  Falsche Mess-ID sperrt (zu kurz, zu lang, Kleinbuchstaben, UA-, GTM-, Leerzeichen, Zeilenende, Zahl)
 *   GA06  Prüfer: eigener Bannertext des Profils (einwilligung_pixel) ohne „Google“ bei gesetzter Mess-ID sperrt; Checkliste ohne Mangel
 *   GA07  lp.js: gtag.js nur aus der Ladefunktion der Zustimmung, kein Tag Manager (gtm.js), eigene Wahl je Pixel/Mess-ID; Widerruf entzieht auch GA4
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Checkliste;
use Endo\Lp\Katalog;
use Endo\Lp\Profil;
use Endo\Lp\Pruefer;

const GA_ID = 'G-ABC123XYZ9';
const GA_PIXEL = '123456789012345';
const GA_HEUTE = '2026-09-27T12:00';

$k = Katalog::laden();
$profil = static function (?callable $j = null, ?string $ds = null): string {
    $p = H::profilKopie();
    if ($j) {
        $d = json_decode((string) file_get_contents("$p/profil.json"), true);
        $j($d);
        file_put_contents("$p/profil.json", json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    if ($ds !== null) { file_put_contents("$p/rechtliches/datenschutz.txt", $ds); }
    return $p;
};
$sie = static fn (array &$d) => $d['anrede'] = 'Sie';
/** Baut die Seite: [Befunde, XPath je Datei, HTML je Datei, Ordner]. */
$bau = static function (array $meta = [], ?string $profil = null, ?callable $aendern = null): array {
    $s = H::seite([], $meta);
    if ($aendern) { $aendern($s); }
    $o = H::ordner($s, null, $profil);
    $e = Bauer::bauen($o);
    $x = $h = [];
    foreach (['index', 'impressum', 'datenschutz'] as $n) {
        $h[$n] = (string) @file_get_contents("$o/$n.html");
        $d = new DOMDocument();
        libxml_use_internal_errors(true);
        $d->loadHTML('<?xml encoding="UTF-8">' . $h[$n]);
        libxml_clear_errors();
        $x[$n] = new DOMXPath($d);
    }
    return [$e->befunde, $x, $h, $o];
};
$bannerText = static fn (DOMXPath $x): string => (string) $x->query('//p[contains(@class,"lp-banner-text")]')->item(0)?->textContent;
$titel = static fn (DOMXPath $x): string => trim((string) $x->query('//*[@id="lp-banner-titel"]')->item(0)?->textContent);

return [
    'GA01 Katalog: meta.ga4_id seit 3.87.0' => static function () use ($k): void {
        $f = $k->seite['felder']['ga4_id'] ?? [];
        T::eq([$f['typ'] ?? null, $f['seit'] ?? null, $f['pflicht'] ?? false], ['kennung', '3.87.0', false], 'ga4_id: Kennung, freiwillig, seit 3.87.0');
        foreach (['G-ABCD' => true, 'G-ABC123XYZ9' => true, 'G-ABCDEFGHIJKL' => true, 'G-ABC' => false, 'G-ABCDEFGHIJKLM' => false, 'g-abcd1234' => false,
                  'G-abcd1234' => false, 'UA-12345-1' => false, 'GTM-ABCD12' => false, 'G-ABCD 123' => false, "G-ABCD123\n" => false, 'AW-12345678' => false] as $w => $soll) {
            T::eq((bool) preg_match('~' . ($f['muster'] ?? '(?!)') . '~', (string) $w), $soll, 'Muster bei ' . json_encode((string) $w));
        }
    },
    'GA02 Nur GA4: Banner für Statistik, Absatz in der Datenschutzerklärung' => static function () use ($bau, $profil, $sie, $bannerText, $titel): void {
        foreach (['du' => null, 'Sie' => $sie] as $anrede => $j) {
            [$befunde, $xs, $hs] = $bau(['ga4_id' => GA_ID], $profil($j));
            T::eq(H::texte(H::sperrend($befunde)), '', "$anrede: baut ohne Befund");
            foreach ($xs as $seite => $x) {
                T::notContains($hs[$seite], 'googletagmanager', "$anrede/$seite: im HTML keine Adresse von Google");
                T::notContains($hs[$seite], 'google-analytics.com', "$anrede/$seite: im HTML keine Adresse von Google Analytics");
                T::eq($x->query('//body/div[@id="lp-banner"][@hidden][@data-lp-ga4="' . GA_ID . '"][not(@data-lp-pixel)]')->length, 1, "$anrede/$seite: ein Banner mit Mess-ID, ohne Pixel");
                T::eq($titel($x), 'Cookies für Statistik', "$anrede/$seite: Titel");
                $t = $bannerText($x);
                T::ok(str_starts_with($t, $anrede === 'du' ? 'Mit deiner Zustimmung' : 'Mit Ihrer Zustimmung') && str_contains($t, 'Google Analytics')
                    && str_contains($t, 'Google Ireland') && !str_contains($t, 'Meta'), "$anrede/$seite: Text nennt Google, nicht Meta ($t)");
                T::eq($x->query('//footer//button[contains(@class,"lp-fuss-banner")][@hidden][@aria-controls="lp-banner"]')->length, 1, "$anrede/$seite: Widerruf-Knopf");
            }
            T::eq($xs['datenschutz']->query('//h2[.="Google Analytics"]')->length, 1, "$anrede: Datenschutzerklärung mit Absatz „Google Analytics“");
            $absatz = (string) $xs['datenschutz']->query('//h2[.="Google Analytics"]/following-sibling::p[1]')->item(0)?->textContent;
            T::ok(str_contains($absatz, 'Google Ireland') && str_contains($absatz, 'Einwilligung') && str_contains($absatz, $anrede === 'du' ? 'deine' : 'Ihre'),
                "$anrede: Absatz nennt Anbieter, Einwilligung und Anrede ($absatz)");
            T::eq($xs['index']->query('//h2[.="Google Analytics"]')->length, 0, "$anrede: der Absatz steht nur in der Datenschutzerklärung");
        }
    },
    'GA03 Pixel und GA4: ein Banner für beides' => static function () use ($bau, $profil, $sie, $bannerText, $titel): void {
        foreach (['du' => null, 'Sie' => $sie] as $anrede => $j) {
            [$befunde, $xs] = $bau(['meta_pixel_id' => GA_PIXEL, 'ga4_id' => GA_ID], $profil($j));
            T::eq(H::texte(H::sperrend($befunde)), '', "$anrede: baut ohne Befund");
            $x = $xs['index'];
            T::eq($x->query('//*[contains(@class,"lp-banner ") or @class="lp-banner"]')->length, 1, "$anrede: genau ein Banner");
            T::eq($x->query('//div[@id="lp-banner"][@data-lp-pixel="' . GA_PIXEL . '"][@data-lp-ga4="' . GA_ID . '"]')->length, 1, "$anrede: beide Kennungen am Banner");
            T::eq($titel($x), 'Cookies für Anzeigen und Statistik', "$anrede: Titel");
            $t = $bannerText($x);
            T::ok(str_contains($t, 'Meta-Pixel') && str_contains($t, 'Meta Platforms Ireland') && str_contains($t, 'Google Analytics') && str_contains($t, 'Google Ireland')
                && str_contains($t, $anrede === 'du' ? 'dich anmeldest' : 'sich anmelden'), "$anrede: Text nennt Meta und Google ($t)");
            T::eq($x->query('//footer//button[contains(@class,"lp-fuss-banner")]')->length, 1, "$anrede: ein Widerruf-Knopf für beides");
        }
        [, $xs] = $bau(['meta_pixel_id' => GA_PIXEL, 'ga4_id' => GA_ID], $profil(), static function (array &$s): void { $s['bausteine'][array_key_last($s['bausteine'])]['sichtbar'] = false; });
        $t = $bannerText($xs['index']);
        T::ok(str_contains($t, 'Google Analytics') && str_contains($t, 'Meta-Pixel') && !str_contains($t, 'anmeld'), "ohne Formular: kein „anmelden“ ($t)");
    },
    'GA04 Ohne GA4 nichts von Google; eigener Absatz im Profil wird nicht verdoppelt' => static function () use ($bau, $profil, $bannerText, $titel): void {
        [, $xs, $hs] = $bau(['meta_pixel_id' => GA_PIXEL]);
        foreach ($hs as $seite => $h) { T::notContains($h, 'Google', "$seite: ohne Mess-ID kein Wort von Google"); }
        T::eq($titel($xs['index']), 'Cookies für Anzeigen', 'Titel nur mit Pixel unverändert');
        T::eq($bannerText($xs['index']), Profil::PIXEL_STANDARD['du'] . ' Mehr dazu in der Datenschutzerklärung', 'Bannertext nur mit Pixel unverändert');
        $ds = (string) file_get_contents(H::testprofil() . '/rechtliches/datenschutz.txt') . "\n## Statistik\n\nMit deiner Einwilligung nutzen wir Google Analytics.\n";
        [, $xs] = $bau(['ga4_id' => GA_ID], $profil(null, $ds));
        T::eq($xs['datenschutz']->query('//h2[.="Google Analytics"]')->length, 0, 'eigener Absatz im Profil: kein zweiter');
        T::eq($xs['datenschutz']->query('//h2[.="Statistik"]')->length, 1, 'der eigene Absatz bleibt');
    },
    'GA05 Falsche Mess-ID sperrt' => static function () use ($bau): void {
        foreach (['kurz' => 'G-ABC', 'lang' => 'G-ABCDEFGHIJKLM', 'klein' => 'g-abc123xyz9', 'UA' => 'UA-12345-1', 'GTM' => 'GTM-ABCD12', 'Leerzeichen' => 'G-ABC 123',
                  'Zeilenende' => "G-ABC123XYZ9\n", 'Zahl' => 12345678, 'Skript' => 'G-ABC"><script>'] as $fall => $w) {
            [$befunde] = $bau(['ga4_id' => $w]);
            T::ok(str_contains(H::texte(H::sperrend($befunde)), 'meta.ga4_id'), "$fall: sperrender Befund an meta.ga4_id");
        }
    },
    'GA06 Prüfer: eigener Bannertext ohne Google sperrt; Checkliste ohne Mangel' => static function () use ($profil): void {
        $pruefen = static function (array $meta, string $p): string {
            $o = H::ordner(H::seite([], $meta), null, $p);
            Bauer::bauen($o);
            return H::texte(H::sperrend(Pruefer::pruefen($o, GA_HEUTE)));
        };
        $eigen = static fn (string $t) => static function (array &$d) use ($t): void { $d['einwilligung_pixel'] = $t; };
        $nurMeta = 'Wir messen mit dem Meta-Pixel, ob unsere Anzeigen wirken — nur mit deiner Zustimmung.';
        $befund = $pruefen(['meta_pixel_id' => GA_PIXEL, 'ga4_id' => GA_ID], $profil($eigen($nurMeta)));
        T::ok(str_contains($befund, 'profil.einwilligung_pixel') && str_contains($befund, 'Google'), "eigener Text ohne Google sperrt ($befund)");
        T::eq($pruefen(['meta_pixel_id' => GA_PIXEL, 'ga4_id' => GA_ID], $profil($eigen($nurMeta . ' Dazu Google Analytics für die Statistik.'))), '', 'eigener Text mit Google: kein Befund');
        T::eq($pruefen(['meta_pixel_id' => GA_PIXEL], $profil($eigen($nurMeta))), '', 'ohne Mess-ID: der eigene Text braucht Google nicht');
        T::eq($pruefen(['meta_pixel_id' => GA_PIXEL, 'ga4_id' => GA_ID], $profil()), '', 'Rückfalltext: kein Befund');
        $o = H::ordner(H::seite([], ['meta_pixel_id' => GA_PIXEL, 'ga4_id' => GA_ID]), null, $profil());
        Bauer::bauen($o);
        T::eq(H::texte(array_values(array_filter(Checkliste::pruefen($o), static fn ($b) => $b->art === 'mangel'))), '', 'Checkliste ohne Mangel');
    },
    'GA07 lp.js: gtag.js nur nach der Zustimmung, kein Tag Manager' => static function (): void {
        $js = (string) file_get_contents(H::wurzel() . '/lp/lp.js');
        T::eq(substr_count($js, 'googletagmanager.com'), 1, 'lp.js nennt googletagmanager.com genau einmal');
        T::contains($js, "'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga4)", 'gtag.js mit der Mess-ID');
        T::notContains($js, 'gtm.js', 'kein Tag Manager');
        T::notContains($js, 'google-analytics.com', 'keine weitere Google-Adresse');
        $a = strpos($js, 'var laden = function'); $u = strpos($js, 'googletagmanager.com'); $z = strpos($js, 'var entziehen = function');
        T::ok($a !== false && $z !== false && $a < $u && $u < $z, 'die Adresse steht in der Ladefunktion der Zustimmung');
        T::contains($js, "/^G-[A-Z0-9]{4,12}$/.test(", 'lp.js prüft die Mess-ID selbst');
        T::contains($js, "'lp-ga4-' + ga4", 'eigene Wahl je Mess-ID — eine alte Zustimmung nur für das Pixel gilt nicht für GA4');
        T::contains($js, "window['ga-disable-' + ga4] = true", 'Widerruf schaltet GA4 ab');
    },
];
