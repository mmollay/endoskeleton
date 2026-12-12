<?php
/**
 * Zeit bis zum Termin im Kopfbereich, Bewertungs-Zeile, mitlaufender Anmeldeknopf, Baustein Kontakt (3.80.0).
 *
 *   MK01  Katalog: hero.countdown, hero.bewertung_text + bewertung_ziel, anmeldung.mitlaufknopf, Baustein kontakt — alles mit seit 3.80.0 und seinen Klassen
 *   MK02  Countdown: Datum als <time> je Termin (ohne JavaScript lesbar), die laufende Uhr verborgen und aria-hidden; ohne Feld oder ohne Termin nichts
 *   MK03  Mitlaufender Knopf: Link zur Anmeldung im Abschnitt der Anmeldung, im HTML verborgen (lp.js zeigt ihn); ohne Feld nichts; 41 Zeichen sperren
 *   MK04  Bewertung: mit Ziel ein Link (nur https auf link_hosts, sonst gesperrt), ohne Ziel reiner Text; Ziel ohne Text sperrt
 *   MK05  Kontakt: Telefon als tel:-Link (nur Ziffern und +), E-Mail als mailto:; was nicht nach Nummer oder Adresse aussieht, bleibt Text ohne Link
 *   MK06  Feldmarkierung (--felder): Knopftext, Bewertung und jedes Kontaktfeld tragen data-lp-feld; ohne --felder keine Markierung
 *   MK07  lp.js und lp.css kennen Countdown und Mitlaufknopf; weniger Bewegung = Uhr ohne Sekunden
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Katalog;

$k = Katalog::laden();
$bau = static function (array $seite, bool $felder = false, ?callable $profil = null): array {
    $p = null;
    if ($profil) { $p = H::profilKopie(); $profil($p); }
    $o = H::ordner($seite, null, $p);
    $e = Bauer::bauen($o, true, null, $felder);
    $html = (string) @file_get_contents("$o/index.html");
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    return [$e->befunde, new DOMXPath($d), $html, $o];
};
$termin = $k->baustein('termin')['beispiel'];
$termin['termine'] = [['beginn' => '2031-03-04T19:00', 'dauer_min' => 60], ['beginn' => '2031-04-01T19:00']];
$kontakt = static fn (array $mehr = []): array => $mehr + ['typ' => 'kontakt', 'variante' => 'standard', 'kennzeichnung' => 'Kontakt', 'titel' => 'Du erreichst uns persönlich.',
    'text' => 'Wir antworten an Werktagen.', 'telefon' => '+43 1 234 56 78', 'email' => 'post@example.org'];
/** Seite hero + $mitte + anmeldung; $hero und $anmeldung ergänzen die beiden festen Bausteine. */
$seite = static function (array $mitte = [], array $hero = [], array $anmeldung = []): array {
    $s = H::seite($mitte);
    $s['bausteine'][0] = $hero + $s['bausteine'][0];
    $n = count($s['bausteine']) - 1;
    $s['bausteine'][$n] = $anmeldung + $s['bausteine'][$n];
    return $s;
};

return [
    'MK01 Katalog: Countdown, Bewertung, Mitlaufknopf, Kontakt — seit 3.80.0' => static function () use ($k): void {
        $h = $k->baustein('hero');
        $a = $k->baustein('anmeldung');
        $c = $k->baustein('kontakt');
        T::eq([$h['felder']['countdown']['typ'] ?? null, $h['felder']['countdown']['seit'] ?? null], ['janein', '3.80.0'], 'hero.countdown: ja/nein');
        T::eq([$h['felder']['bewertung_text']['typ'] ?? null, $h['felder']['bewertung_text']['max'] ?? null, $h['felder']['bewertung_text']['seit'] ?? null], ['zeile', 80, '3.80.0'], 'bewertung_text');
        T::eq([$h['felder']['bewertung_ziel']['typ'] ?? null, $h['felder']['bewertung_ziel']['an_braucht'] ?? null], ['url', ['bewertung_text']], 'bewertung_ziel: Adresse, braucht den Text');
        T::eq([$a['felder']['mitlaufknopf']['typ'] ?? null, $a['felder']['mitlaufknopf']['max'] ?? null, $a['felder']['mitlaufknopf']['seit'] ?? null], ['zeile', 40, '3.80.0'], 'mitlaufknopf');
        T::eq([$h['geaendert'], $a['geaendert']], ['3.81.0', '3.85.0'], 'hero geändert 3.81.0 (Abspielknopf), anmeldung 3.85.0 (ohne Formular)');
        T::ok($c !== null && $c['seit'] === '3.80.0', 'Baustein kontakt seit 3.80.0');
        T::eq([$c['felder']['titel']['pflicht'] ?? null, $c['felder']['telefon']['typ'] ?? null, $c['felder']['email']['typ'] ?? null, $c['felder']['text']['typ'] ?? null],
            [true, 'zeile', 'zeile', 'absatz'], 'kontakt: Titel Pflicht, Telefon und E-Mail als Zeile (im Bild bearbeitbar), Text als Absatz');
        foreach (['lp-countdown', 'lp-countdown-datum', 'lp-countdown-uhr', 'lp-countdown-teil', 'lp-countdown-zahl', 'lp-bewertung'] as $klasse) {
            T::eq($h['klassen'][$klasse] ?? null, '3.80.0', "Klasse $klasse am Kopfbereich");
        }
        T::eq($a['klassen']['lp-mitlaufknopf'] ?? null, '3.80.0', 'Klasse lp-mitlaufknopf an der Anmeldung');
        foreach (['lp-kontakt', 'lp-kontakt--standard', 'lp-kontakt-kennzeichnung', 'lp-kontakt-text', 'lp-kontakt-wege', 'lp-kontakt-weg'] as $klasse) {
            T::eq($c['klassen'][$klasse] ?? null, '3.80.0', "Klasse $klasse am Kontakt");
        }
    },
    'MK02 Countdown: Datum ohne JavaScript, Uhr verborgen und aria-hidden; ohne Feld oder Termin nichts' => static function () use ($bau, $seite, $termin): void {
        [$befunde, $x] = $bau($seite([$termin], ['countdown' => true]));
        T::eq(H::texte(H::sperrend($befunde)), '', 'baut');
        $c = '//section[contains(@class,"lp-hero")]//p[contains(@class,"lp-countdown")]';
        T::eq($x->query($c)->length, 1, 'eine Zeile lp-countdown im Kopfbereich');
        T::eq($x->query("$c/preceding::h1")->length, 1, 'nach der Überschrift');
        $zeiten = $x->query("$c/span[contains(@class,'lp-countdown-datum')]/time");
        T::eq($zeiten->length, 2, 'je Termin ein <time>');
        T::eq($zeiten->item(0)->getAttribute('datetime'), '2031-03-04T19:00:00+01:00', 'Beginn mit Zeitzone');
        T::contains($zeiten->item(0)->textContent, '4. März 2031', 'Datum als Text');
        T::eq([$zeiten->item(0)->hasAttribute('hidden'), $zeiten->item(1)->hasAttribute('hidden')], [false, true], 'ohne JavaScript steht der erste Termin da, die weiteren sind verborgen');
        $uhr = $x->query("$c/span[contains(@class,'lp-countdown-uhr')]");
        T::eq([$uhr->length, $uhr->item(0)?->getAttribute('aria-hidden'), $uhr->item(0)?->hasAttribute('hidden')], [1, 'true', true], 'Uhr: verborgen und nicht vorgelesen');
        T::eq($x->query("$c/span[contains(@class,'lp-countdown-uhr')]/span[contains(@class,'lp-countdown-teil')]/span[contains(@class,'lp-countdown-zahl')]")->length, 4, 'vier Kästchen mit Ziffernfeld');
        T::eq($x->query('//section[contains(@class,"lp-hero")]//*[@aria-live or @role="timer"]')->length, 0, 'nichts wird laufend vorgelesen');
        [, , $ohneFeld] = $bau($seite([$termin]));
        T::ok(!str_contains($ohneFeld, 'lp-countdown'), 'ohne countdown: nichts');
        [$b3, , $ohneTermin] = $bau($seite([], ['countdown' => true]));
        T::eq(H::texte(H::sperrend($b3)), '', 'ohne Termin: baut');
        T::ok(!str_contains($ohneTermin, 'lp-countdown'), 'ohne Termin: nichts');
        [$b4] = $bau($seite([$termin], ['countdown' => 'ja']));
        T::contains(H::texte(H::sperrend($b4)), 'countdown', 'countdown muss true/false sein');
    },
    'MK03 Mitlaufender Knopf: Link zur Anmeldung, im HTML verborgen; ohne Feld nichts; 41 Zeichen sperren' => static function () use ($bau, $seite): void {
        [$befunde, $x, $html] = $bau($seite([], [], ['mitlaufknopf' => 'Jetzt anmelden']));
        T::eq(H::texte(H::sperrend($befunde)), '', 'baut');
        $a = $x->query('//section[contains(@class,"lp-anmeldung")]//a[contains(@class,"lp-mitlaufknopf")]');
        T::eq($a->length, 1, 'ein Knopf im Abschnitt der Anmeldung');
        T::eq([trim($a->item(0)->textContent), $a->item(0)->hasAttribute('hidden'), $a->item(0)->getAttribute('data-lp-knopf')], ['Jetzt anmelden', true, 'anmelden'], 'Text, verborgen, Statistik');
        $ziel = ltrim($a->item(0)->getAttribute('href'), '#');
        T::ok($ziel !== '' && $x->query('//section[contains(@class,"lp-anmeldung")]//*[@id="' . $ziel . '"] | //section[contains(@class,"lp-anmeldung")][@id="' . $ziel . '"]')->length === 1, 'Ziel liegt in der Anmeldung');
        T::ok(!str_contains($html, 'style='), 'kein Inline-Style');
        [, , $ohne] = $bau($seite());
        T::ok(!str_contains($ohne, 'lp-mitlaufknopf'), 'ohne Feld: nichts');
        [, , $leer] = $bau($seite([], [], ['mitlaufknopf' => '']));
        T::ok(!str_contains($leer, 'lp-mitlaufknopf'), 'leeres Feld: nichts');
        [$b4] = $bau($seite([], [], ['mitlaufknopf' => str_repeat('a', 41)]));
        T::contains(H::texte(H::sperrend($b4)), '41 Zeichen', '41 Zeichen sperren');
    },
    'MK04 Bewertung: Link nur auf freigegebene Hosts, ohne Ziel Text; Ziel ohne Text sperrt' => static function () use ($bau, $seite): void {
        $host = static function (string $p): void {
            $d = json_decode((string) file_get_contents("$p/profil.json"), true);
            $d['link_hosts'][] = 'bewertung.example.org';
            file_put_contents("$p/profil.json", json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        };
        $mit = ['bewertung_text' => '5,0 von 5 aus 34 Bewertungen', 'bewertung_ziel' => 'https://bewertung.example.org/maps?cid=1'];
        [$befunde, $x] = $bau($seite([], $mit), false, $host);
        T::eq(H::texte(H::sperrend($befunde)), '', 'baut mit freigegebenem Host');
        $a = $x->query('//section[contains(@class,"lp-hero")]//p[contains(@class,"lp-bewertung")]/a');
        T::eq([$a->length, $a->item(0)?->getAttribute('href'), $a->item(0)?->getAttribute('rel')], [1, 'https://bewertung.example.org/maps?cid=1', 'noopener'], 'Link');
        T::eq(trim((string) $a->item(0)?->textContent), '5,0 von 5 aus 34 Bewertungen', 'Text des Links');
        T::eq($x->query('//p[contains(@class,"lp-bewertung")]/span[@aria-hidden="true"]')->length, 1, 'der Stern ist Schmuck');
        [$b2] = $bau($seite([], $mit));
        T::contains(H::texte(H::sperrend($b2)), 'freigegebenen Website', 'fremder Host sperrt');
        [$b3, $x3] = $bau($seite([], ['bewertung_text' => 'Sehr gut bewertet']));
        T::eq(H::texte(H::sperrend($b3)), '', 'ohne Ziel: baut');
        T::eq([$x3->query('//p[contains(@class,"lp-bewertung")]')->length, $x3->query('//p[contains(@class,"lp-bewertung")]//a')->length], [1, 0], 'ohne Ziel: Text ohne Link');
        [$b4] = $bau($seite([], ['bewertung_ziel' => 'https://bewertung.example.org/x']), false, $host);
        T::ok(H::sperrend($b4) !== [], 'Ziel ohne Text sperrt');
        [, , $ohne] = $bau($seite());
        T::ok(!str_contains($ohne, 'lp-bewertung'), 'ohne Felder: nichts');
    },
    'MK05 Kontakt: tel:- und mailto:-Link, Unpassendes bleibt Text' => static function () use ($bau, $seite, $kontakt): void {
        [$befunde, $x, , $o] = $bau($seite([$kontakt()]));
        T::eq(H::texte(H::sperrend($befunde)), '', 'baut');
        T::eq(H::texte(H::sperrend(Endo\Lp\Pruefer::pruefen($o, '2026-09-27T12:00'))), '', 'Prüfer lässt tel: mit reiner Nummer zu');
        file_put_contents("$o/index.html", str_replace('href="tel:+4312345678"', 'href="tel:+4312345678;ext=1"', (string) file_get_contents("$o/index.html")));
        T::contains(H::texte(H::sperrend(Endo\Lp\Pruefer::pruefen($o, '2026-09-27T12:00'))), 'nicht erlaubtes Ziel tel:+4312345678;ext=1', 'tel: mit Zusatz bleibt gesperrt');
        $s = '//section[contains(@class,"lp-kontakt") and contains(@class,"lp-kontakt--standard")]';
        T::eq($x->query($s)->length, 1, 'ein Abschnitt lp-kontakt--standard');
        T::eq(trim((string) $x->query("$s//h2")->item(0)?->textContent), 'Du erreichst uns persönlich.', 'Überschrift');
        T::eq(trim((string) $x->query("$s//p[contains(@class,'lp-kontakt-kennzeichnung')]")->item(0)?->textContent), 'Kontakt', 'Kennzeichnung');
        $wege = $x->query("$s//ul[contains(@class,'lp-kontakt-wege')]/li[contains(@class,'lp-kontakt-weg')]");
        T::eq($wege->length, 2, 'zwei Wege');
        T::eq($x->query("$s//a[@href='tel:+4312345678']")->item(0)?->textContent, '+43 1 234 56 78', 'Telefon: Link nur aus Ziffern und +, Text wie eingegeben');
        T::eq($x->query("$s//a[@href='mailto:post@example.org']")->item(0)?->textContent, 'post@example.org', 'E-Mail als mailto');
        [$b2, $x2, $html2] = $bau($seite([$kontakt(['telefon' => 'ab 9 Uhr', 'email' => 'bitte "><script>x</script> schreiben'])]));
        T::eq(H::texte(H::sperrend($b2)), '', 'Unpassendes: baut');
        T::eq($x2->query('//section[contains(@class,"lp-kontakt")]//a')->length, 0, 'kein Link aus Unpassendem');
        T::ok(!str_contains($html2, '<script>x'), 'maskiert');
        [, $x4] = $bau($seite([$kontakt(['telefon' => '+43 (0) 664 / 123-45-67', 'email' => 'a%0Abcc%3Ab@example.org'])]));
        T::eq($x4->query('//section[contains(@class,"lp-kontakt")]//a[@href="tel:+436641234567"]')->length, 1, '+43 (0) 664 …: die (0) wird nicht mitgewählt');
        T::eq($x4->query('//section[contains(@class,"lp-kontakt")]//a[starts-with(@href,"mailto:")]')->length, 0, '% in der Adresse: kein mailto-Link');
        [$b5, $x5] = $bau($seite([$kontakt(['telefon' => '1 ( ) /'])]));
        T::eq(H::texte(H::sperrend($b5)), '', 'zu kurze Nummer: baut ohne Sperre');
        T::eq($x5->query('//section[contains(@class,"lp-kontakt")]//a[starts-with(@href,"tel:")]')->length, 0, 'zu kurze Nummer: kein tel:-Link');
        $nur = $kontakt();
        unset($nur['telefon'], $nur['text'], $nur['kennzeichnung']);
        [$b3, $x3] = $bau($seite([$nur]));
        T::eq(H::texte(H::sperrend($b3)), '', 'nur E-Mail: baut');
        T::eq($x3->query('//li[contains(@class,"lp-kontakt-weg")]')->length, 1, 'nur E-Mail: ein Weg');
        $leer = $kontakt();
        unset($leer['telefon'], $leer['email']);
        [, $x4] = $bau($seite([$leer]));
        T::eq($x4->query('//section[contains(@class,"lp-kontakt")]')->length, 0, 'ohne Telefon und E-Mail: kein Abschnitt');
    },
    'MK06 Feldmarkierung: neue Texte tragen data-lp-feld nur mit --felder' => static function () use ($bau, $seite, $kontakt): void {
        $s = $seite([$kontakt()], ['bewertung_text' => 'Sehr gut bewertet'], ['mitlaufknopf' => 'Jetzt anmelden']);
        [, $x] = $bau($s, true);
        foreach (['bausteine.0.bewertung_text', 'bausteine.1.kennzeichnung', 'bausteine.1.text', 'bausteine.1.telefon', 'bausteine.1.email', 'bausteine.2.mitlaufknopf'] as $pfad) {
            T::eq($x->query('//*[@data-lp-feld="' . $pfad . '"]')->length, 1, "Markierung $pfad");
        }
        [, , $ohne] = $bau($s);
        T::ok(!str_contains($ohne, 'data-lp-feld'), 'ohne --felder keine Markierung');
    },
    'MK07 lp.js und lp.css: Countdown und Mitlaufknopf' => static function (): void {
        $js = (string) file_get_contents(H::wurzel() . '/lp/lp.js');
        $css = (string) file_get_contents(H::wurzel() . '/lp/lp.css');
        foreach (['.lp-countdown', '.lp-mitlaufknopf', 'IntersectionObserver', 'prefers-reduced-motion'] as $t) {
            T::contains($js, $t, "lp.js: $t");
        }
        T::ok(!str_contains($js, 'innerHTML'), 'lp.js setzt kein innerHTML');
        foreach (['.lp-countdown-uhr', '.lp-countdown-zahl', '.lp-mitlaufknopf', '.lp-bewertung', '.lp-kontakt-wege', 'safe-area-inset-bottom', 'justify-self: stretch'] as $t) {
            T::contains($css, $t, "lp.css: $t");
        }
    },
];
