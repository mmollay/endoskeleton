<?php
/**
 * Dankesätze bei der Anmeldung ohne Bestätigungsmail (3.79.0, Martin 26.11.2026).
 *
 * Anlass: Eine Liste mit „Anmeldung ohne Bestätigungsmail“ (Single-Opt-In) nimmt die Person sofort auf — die Seite sagte trotzdem „Bitte bestätige deine Anmeldung mit
 * dem Link in unserer E-Mail“, und die Mail kam nie. Das Panel hängt bei so einer Liste einen Grund an den Rücksprung: ?anmeldung=ok&grund=sofortmail (danach geht eine
 * E-Mail hinaus, z. B. die Zoom-Mail) oder ?anmeldung=ok&grund=sofort (es geht keine Mail hinaus). Die Seite zeigt dann den passenden Dankesatz; der Grund hängt nur an den
 * Einstellungen von Liste und Seite, nie an der Person. Ohne Grund (Liste mit Bestätigungsmail, ältere Weiterleitungsstelle) bleibt alles wie bisher.
 *
 *   SO01  Katalog: Felder danke_sofort und danke_sofortmail (Zeile, höchstens 200, kein Pflichtfeld), Klassen lp-anmeldung-sofort und lp-anmeldung-sofortmail — alles seit 3.79.0
 *   SO02  Baustein: zwei versteckte Absätze neben dem Dank (role=status, fokussierbar); ohne Feld der feste Satz (du/Sie), mit Feld der eigene Text — ohne Hinweis auf die Person
 *   SO03  Der Dank für die Bestätigungsmail bleibt, wie er war (ein Absatz lp-anmeldung-danke, Wortlaut unverändert) — ältere Seiten und Listen mit Mail ändern sich nicht
 *   SO04  Datenschutz: beide Sätze sagen für ALLE dasselbe und verraten nichts über eine Adresse; keiner nennt die Bestätigung als Pflicht; „keine Mail“ verspricht keine Mail
 *   SO05  Grenze: je Feld 200 Zeichen gehen, 201 sperren; Text wird maskiert
 *   SO06  lp.js zeigt den Absatz nur bei ?anmeldung=ok mit grund=sofort oder sofortmail (nie bei fehler, voll, bereits), nur mit dem passenden Absatz, fremde Werte wirken nicht
 *   SO07  CSS: beide Absätze sehen aus wie der Dank (gleiche Regeln), und „display: grid“ gilt nur mit :not([hidden])
 *   SO08  Vorlage zoom-vortrag trägt den Satz mit den Zugangsdaten für den Fall „E-Mail unterwegs“
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Katalog;

$k = Katalog::laden();
/** Baut die Seite und gibt [Befunde, XPath, HTML] zurück; $profil ist der Ordner eines Profils (H::profilKopie). */
$bau = static function (array $seite, ?string $profil = null): array {
    $o = H::ordner($seite, null, $profil);
    $e = Bauer::bauen($o);
    $html = (string) @file_get_contents("$o/index.html");
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    return [$e->befunde, new DOMXPath($d), $html];
};
/** Ein Profil mit geänderten Angaben (profil.json). */
$profilMit = static function (callable $aendern): string {
    $p = H::profilKopie();
    $j = json_decode((string) file_get_contents("$p/profil.json"), true);
    file_put_contents("$p/profil.json", json_encode($aendern($j), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $p;
};
$absatz = static fn (DOMXPath $x, string $klasse) => $x->query("//form[contains(@class,\"lp-formular\")]/p[contains(concat(' ', @class, ' '), ' $klasse ')]");
$text = static fn (DOMXPath $x, string $klasse): string => trim((string) preg_replace('/\s+/u', ' ', (string) $absatz($x, $klasse)->item(0)?->textContent));
$anmeldung = static fn (array $mehr = []): array => $mehr + $k->baustein('anmeldung')['beispiel'];
$mit = static function (array $mehr) use ($anmeldung): array {
    $s = H::seite([]);
    $s['bausteine'][1] = $anmeldung($mehr);
    return $s;
};
$quelle = static fn (string $pfad): string => (string) file_get_contents(H::wurzel() . '/' . $pfad);
$meldungen = ['lp-anmeldung-sofort', 'lp-anmeldung-sofortmail'];

return [
    'SO01 Katalog: danke_sofort, danke_sofortmail und ihre Klassen seit 3.79.0' => static function () use ($k): void {
        $b = $k->baustein('anmeldung');
        foreach (['danke_sofort' => '~grund=sofort(?!mail)~', 'danke_sofortmail' => '~grund=sofortmail~'] as $feld => $muster) {
            $f = $b['felder'][$feld] ?? null;
            T::ok($f !== null, "Feld $feld im Baustein anmeldung");
            T::eq([$f['typ'] ?? null, $f['max'] ?? null, $f['seit'] ?? null], ['zeile', 200, '3.79.0'], "$feld: Zeile, höchstens 200, seit 3.79.0");
            T::ok(!($f['pflicht'] ?? false), "$feld ist kein Pflichtfeld (bestehende Seiten bauen ohne Änderung)");
            T::ok(preg_match($muster, (string) ($f['fehlt'] ?? '')) === 1, "$feld/fehlt: sagt, was ohne das Feld steht, und nennt den Grund");
        }
        T::eq($b['klassen']['lp-anmeldung-sofort'] ?? null, '3.79.0', 'Klasse lp-anmeldung-sofort seit 3.79.0');
        T::eq($b['klassen']['lp-anmeldung-sofortmail'] ?? null, '3.79.0', 'Klasse lp-anmeldung-sofortmail seit 3.79.0');
        T::eq($b['geaendert'], '3.80.0', 'Baustein anmeldung: geaendert 3.80.0 (mitlaufender Knopf)');
    },
    'SO02 Baustein: zwei versteckte Absätze mit festem Satz (du/Sie) oder eigenem Text' => static function () use ($bau, $mit, $absatz, $text, $profilMit): void {
        [$b, $x] = $bau(H::seite());
        foreach (['lp-anmeldung-sofort', 'lp-anmeldung-sofortmail'] as $klasse) {
            T::eq($absatz($x, $klasse)->length, 1, "genau ein Absatz $klasse im Formular");
            $p = $absatz($x, $klasse)->item(0);
            T::ok($p !== null && $p->hasAttribute('hidden'), "$klasse: ohne Rückmeldung versteckt");
            T::eq([$p?->getAttribute('role'), $p?->getAttribute('tabindex')], ['status', '-1'], "$klasse: role=status, fokussierbar für lp.js, kein Tab-Halt");
            T::eq($x->query("//p[contains(concat(' ', @class, ' '), ' $klasse ')]/span[contains(@class,\"lp-anmeldung-danke-text\")]")->length, 1, "$klasse: der Text trägt die Klasse des Danks (gleiche Gestalt)");
            T::eq($x->query("//p[contains(concat(' ', @class, ' '), ' $klasse ')]/span[contains(@class,\"lp-anmeldung-danke-nachsatz\")]")->length, 0, "$klasse: kein Nachsatz — nichts über die Person");
        }
        T::eq($x->query('//form[contains(@class,"lp-formular")]/p[contains(concat(" ", @class, " "), " lp-anmeldung-danke ")]/following-sibling::*[1][contains(@class,"lp-anmeldung-sofortmail")]/following-sibling::*[1][contains(@class,"lp-anmeldung-sofort")]')->length, 1, 'beide Absätze stehen gleich hinter dem Dank');
        T::eq($text($x, 'lp-anmeldung-sofort'), 'Danke! Du bist angemeldet.', 'keine Mail: fester Satz (du)');
        T::eq($text($x, 'lp-anmeldung-sofortmail'), 'Danke! Du bist angemeldet. Eine E-Mail mit den Details ist unterwegs.', 'Mail unterwegs: fester Satz (du)');
        [, $x] = $bau(H::seite(), $profilMit(static fn (array $j): array => ['anrede' => 'Sie'] + $j));
        T::eq($text($x, 'lp-anmeldung-sofort'), 'Danke! Sie sind angemeldet.', 'keine Mail: fester Satz (Sie)');
        T::eq($text($x, 'lp-anmeldung-sofortmail'), 'Danke! Sie sind angemeldet. Eine E-Mail mit den Details ist unterwegs.', 'Mail unterwegs: fester Satz (Sie)');
        [$b, $x] = $bau($mit([
            'danke_sofort' => 'Danke! Du bist dabei.',
            'danke_sofortmail' => 'Danke! Du bist angemeldet. Die Zugangsdaten bekommst du rechtzeitig per E-Mail.',
        ]));
        T::eq(H::sperrend($b), [], 'eigene Texte: kein sperrender Befund');
        T::eq($text($x, 'lp-anmeldung-sofort'), 'Danke! Du bist dabei.', 'keine Mail: eigener Text, sonst nichts');
        T::eq($text($x, 'lp-anmeldung-sofortmail'), 'Danke! Du bist angemeldet. Die Zugangsdaten bekommst du rechtzeitig per E-Mail.', 'Mail unterwegs: eigener Text, sonst nichts');
        T::eq($x->query('//form//*[contains(@class,"lp-anmeldung-sofortmail")]//span[contains(@class,"lp-ohne-umbruch")]')->length, 1, '„E-Mail“ bleibt zusammen (eigener Text)');
    },
    'SO03 der Dank für die Bestätigungsmail bleibt unverändert' => static function () use ($bau, $mit, $absatz, $text): void {
        [, $x] = $bau($mit(['danke_sofort' => 'Danke! Du bist angemeldet.', 'danke_sofortmail' => 'Danke! Du bist angemeldet. Mail kommt.']));
        T::eq($absatz($x, 'lp-anmeldung-danke')->length, 1, 'weiter genau ein Absatz lp-anmeldung-danke');
        T::eq($text($x, 'lp-anmeldung-danke'), 'Danke! Bitte bestätige deine Anmeldung in der E-Mail. Falls du schon angemeldet warst, bekommst du keine neue E-Mail.', 'Wortlaut wie bisher, die Felder ändern ihn nicht');
        T::ok($absatz($x, 'lp-anmeldung-danke')->item(0)->hasAttribute('hidden'), 'weiter versteckt bereit');
    },
    'SO04 Datenschutz: derselbe Satz für alle, keine Pflicht zur Bestätigung, ehrlich zur Mail' => static function () use ($bau, $text, $meldungen): void {
        [, $x, $h] = $bau(H::seite());
        foreach ($meldungen as $klasse) {
            $satz = $text($x, $klasse);
            T::notContains($satz, 'schon angemeldet', "$klasse: sagt nicht, ob jemand schon auf der Liste steht");
            T::notContains($satz, 'abgemeldet', "$klasse: sagt nichts über frühere Abmeldungen");
            T::notContains($satz, 'bestätige deine Anmeldung', "$klasse: verlangt keine Bestätigung als Bedingung");
        }
        T::notContains($text($x, 'lp-anmeldung-sofort'), 'E-Mail', 'keine Mail: der Satz verspricht keine E-Mail');
        T::contains($text($x, 'lp-anmeldung-sofortmail'), 'E-Mail', 'Mail unterwegs: der Satz nennt die E-Mail');
        T::notContains($h, 'bereits angemeldet', 'keine eigene Meldung „bereits angemeldet“');
    },
    'SO05 Grenze 200/201 und Maskierung' => static function () use ($bau, $mit): void {
        foreach (['danke_sofort', 'danke_sofortmail'] as $feld) {
            T::eq(H::sperrend($bau($mit([$feld => str_repeat('d', 200)]))[0]), [], "$feld: 200 Zeichen gehen");
            T::ok(H::sperrend($bau($mit([$feld => str_repeat('d', 201)]))[0]) !== [], "$feld: 201 Zeichen sperren");
            [, , $h] = $bau($mit([$feld => 'Danke <b>fett</b> & "so"']));
            T::contains($h, 'Danke &lt;b&gt;fett&lt;/b&gt; &amp; &quot;so&quot;', "$feld: Text maskiert");
            T::notContains($h, '<b>fett</b>', "$feld: kein Markup aus dem Feld");
        }
    },
    'SO06 lp.js: nur ok mit grund=sofort/sofortmail, sonst der alte Weg' => static function () use ($quelle): void {
        $js = $quelle('lp/lp.js');
        T::contains($js, "var sofortAbsaetze = { sofort: '.lp-anmeldung-sofort', sofortmail: '.lp-anmeldung-sofortmail' }", 'zwei Gründe, zwei Absätze');
        T::contains($js, "zustand === 'ok' && Object.prototype.hasOwnProperty.call(sofortAbsaetze, sofortGrund)", 'der Grund wirkt nur zu anmeldung=ok, fremde Werte (auch „constructor“) nicht');
        T::contains($js, "document.querySelector(sofortAbsaetze[sofortGrund]) !== null", 'ohne den Absatz (Seite aus älterer Marke) bleibt es beim alten Dank');
        T::contains($js, "geschlossen ? '.lp-anmeldung-geschlossen' : sofort || meldungen[zustand]", 'die Meldung wird gewählt');
        T::contains($js, "adresse.searchParams.delete('grund')", 'grund verschwindet wie anmeldung aus der Adresse');
    },
    'SO07 CSS: gleiche Regeln wie der Dank, display nur mit :not([hidden])' => static function () use ($quelle): void {
        $css = $quelle('lp/lp.css');
        foreach (['sofort', 'sofortmail'] as $n) {
            foreach (["\n.lp-formular .lp-anmeldung-$n,\n", "\n.lp-formular .lp-anmeldung-$n:not([hidden]),\n", "\n.lp-formular .lp-anmeldung-$n::before,\n"] as $s) {
                T::contains($css, $s, 'Regel: ' . trim($s));
            }
        }
        preg_match_all('~\n(\.lp-formular \.lp-anmeldung-sofort[^{]*)\{([^}]*)\}~', $css, $m, PREG_SET_ORDER);
        foreach ($m as [, $selektor, $rumpf]) {
            T::ok(!str_contains($rumpf, 'display') || str_contains($selektor, ':not([hidden])') || str_contains($selektor, '::before'), "display nur mit :not([hidden]): $selektor");
        }
    },
    'SO08 Vorlage zoom-vortrag: Satz mit den Zugangsdaten für „E-Mail unterwegs“' => static function () use ($quelle): void {
        $v = json_decode($quelle('lp/vorlagen/zoom-vortrag.json'), true);
        $a = array_values(array_filter($v['bausteine'], static fn (array $b): bool => ($b['typ'] ?? '') === 'anmeldung'))[0] ?? [];
        T::eq($a['danke_sofortmail'] ?? null, 'Danke! Du bist angemeldet. Die Zugangsdaten bekommst du rechtzeitig per E-Mail.', 'danke_sofortmail der Vorlage');
        T::ok(!isset($a['danke_sofort']), 'danke_sofort bleibt in der Vorlage leer (es kommt ja eine Mail: der feste Satz „keine Mail“ gilt, falls sie ausgeschaltet wird)');
        T::contains((string) ($a['danke'] ?? ''), 'bestätige deine Anmeldung', 'der Dank für die Bestätigungsmail bleibt in der Vorlage');
    },
];
