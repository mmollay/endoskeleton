<?php
/**
 * Text mit Bild (3.90.0): schlichter Abschnitt mit Überschrift, Text, Bild und optionalem Knopf, Bild rechts oder links.
 *
 *   BT01  Katalog: Baustein bildtext — titel (zeile 80, Pflicht), text (absatz 400, Pflicht), bild (bild, Pflicht), knopf (knopf, frei);
 *         Varianten bild-rechts (Vorgabe) und bild-links; höchstens 6; Klassen seit 3.90.0
 *   BT02  Bau: H2 als Überschrift des Abschnitts, Text, Bild mit Alt-Text, Knopf; Überschrift vor dem Bild (Lesereihenfolge)
 *   BT03  Ohne Knopf kein Knopf; Variante bild-links setzt die Klasse
 *   BT04  Prüfer: Pflichtfelder, eigenes Bild ohne Alt-Text sperrt, Grenzen 81/401 sperren, sieben Abschnitte sperren, sechs nicht
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Katalog;
use Endo\Lp\Profil;
use Endo\Lp\Schema;

$k = Katalog::laden();
$bt = static fn (array $mehr = []): array => $mehr + ['typ' => 'bildtext', 'variante' => 'bild-rechts', 'titel' => 'So arbeiten wir',
    'text' => "Wir nehmen uns Zeit für jede Frage.\nDanach weißt du, wie es weitergeht.", 'bild' => ['datei' => 'bestand/beispiel-vortrag.webp'],
    'knopf' => ['text' => 'Zur Anmeldung', 'ziel' => '#anmeldung']];
$bau = static function (array $seite): array {
    $o = H::ordner($seite);
    $e = Bauer::bauen($o);
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="UTF-8">' . (string) @file_get_contents("$o/index.html"));
    libxml_clear_errors();
    return [$e->befunde, new DOMXPath($d)];
};
$pruefe = static function (array $seite, ?string $ordner = null) use ($k): string {
    return H::texte(Schema::pruefen($seite, $k, Profil::laden(H::testprofil()), $ordner ?? T::tmp()));
};
$s = '//section[contains(concat(" ", @class, " "), " lp-bildtext ")]';

return [
    'BT01 Katalog: bildtext mit titel, text, bild, knopf; bild-rechts zuerst; höchstens 6; seit 3.90.0' => static function () use ($k): void {
        $e = $k->baustein('bildtext');
        T::ok($e !== null, 'Baustein bildtext');
        T::eq([$e['name'] ?? null, $e['seit'] ?? null, $e['geaendert'] ?? null], ['Text mit Bild', '3.90.0', '3.90.0'], 'Name, seit, geändert');
        T::eq($e['varianten'] ?? null, ['bild-rechts', 'bild-links'], 'Varianten, bild-rechts ist die Vorgabe');
        T::eq($e['regeln'] ?? null, ['hoechstens' => 6], 'beliebig oft (höchstens 6), nicht zuerst, nicht genau einmal');
        $f = $e['felder'] ?? [];
        T::eq(array_keys($f), ['titel', 'text', 'bild', 'knopf'], 'Felder');
        T::eq([$f['titel']['typ'] ?? null, $f['titel']['max'] ?? null, $f['titel']['pflicht'] ?? null], ['zeile', 80, true], 'titel: Zeile bis 80, Pflicht');
        T::eq([$f['text']['typ'] ?? null, $f['text']['max'] ?? null, $f['text']['pflicht'] ?? null], ['absatz', 400, true], 'text: Absatz bis 400, Pflicht');
        T::eq([$f['bild']['typ'] ?? null, $f['bild']['pflicht'] ?? null], ['bild', true], 'bild: Bild-Objekt wie bei person, Pflicht');
        T::eq([$f['knopf']['typ'] ?? null, $f['knopf']['pflicht'] ?? false], ['knopf', false], 'knopf: Knopf-Objekt, frei');
        T::ok(!str_contains((string) json_encode($f), '_wenn'), 'keine Bedingung *_wenn (das Panel versteht sie nicht)');
        foreach (['lp-bildtext', 'lp-bildtext--bild-rechts', 'lp-bildtext--bild-links', 'lp-bildtext-inhalt', 'lp-bildtext-text', 'lp-bildtext-bild'] as $klasse) {
            T::eq($e['klassen'][$klasse] ?? null, '3.90.0', "Klasse $klasse seit 3.90.0");
        }
    },
    'BT02 Bau: H2, Text, Bild mit Alt-Text, Knopf; Überschrift vor dem Bild' => static function () use ($bau, $bt, $s): void {
        [$befunde, $x] = $bau(H::seite([$bt()]));
        T::eq(H::texte(H::sperrend($befunde)), '', 'baut ohne sperrenden Befund');
        T::eq($x->query("{$s}[contains(@class,'lp-bildtext--bild-rechts')]")->length, 1, 'ein Abschnitt lp-bildtext--bild-rechts');
        $h2 = $x->query("$s//h2[contains(@class,'lp-titel')]")->item(0);
        T::eq(trim((string) $h2?->textContent), 'So arbeiten wir', 'Überschrift als H2 wie bei den übrigen Abschnitten');
        T::eq($x->query("$s/@aria-labelledby")->item(0)?->nodeValue, $h2?->getAttribute('id'), 'Abschnitt ist mit seiner Überschrift beschriftet');
        T::eq($x->query("$s//div[contains(@class,'lp-bildtext-inhalt')]/div[contains(@class,'lp-bildtext-text')]/h2")->length, 1, 'Überschrift steht in der Textspalte');
        T::eq($x->query("$s//div[contains(@class,'lp-bildtext-text')]/p/br")->length, 1, 'Text als Absatz mit Zeilenumbruch');
        $img = $x->query("$s//img[contains(@class,'lp-bildtext-bild')]")->item(0);
        T::eq($img?->getAttribute('alt'), 'Stilisierte Bühne mit Rednerpult und Publikum', 'Alt-Text aus dem Bestand');
        T::ok($img !== null && $img->getAttribute('width') !== '' && $img->getAttribute('height') !== '', 'Bild mit Maßen');
        T::eq($x->query("$s//h2/following::img[contains(@class,'lp-bildtext-bild')]")->length, 1, 'Überschrift kommt im HTML vor dem Bild');
        $a = $x->query("$s//div[contains(@class,'lp-bildtext-text')]//a[contains(@class,'lp-knopf')]")->item(0);
        T::eq([$a?->getAttribute('href'), trim((string) $a?->textContent)], ['#anmeldung', 'Zur Anmeldung'], 'Knopf mit Ziel und Text');
    },
    'BT03 ohne Knopf kein Knopf; bild-links' => static function () use ($bau, $bt, $s): void {
        $ohne = $bt(['variante' => 'bild-links']);
        unset($ohne['knopf']);
        [$befunde, $x] = $bau(H::seite([$ohne]));
        T::eq(H::texte(H::sperrend($befunde)), '', 'baut ohne Knopf');
        T::eq($x->query("{$s}[contains(@class,'lp-bildtext--bild-links')]")->length, 1, 'Klasse lp-bildtext--bild-links');
        T::eq($x->query("$s//a[contains(@class,'lp-knopf')]")->length, 0, 'kein Knopf');
    },
    'BT04 Prüfer: Pflicht, Alt-Text, Grenzen, höchstens 6' => static function () use ($bt, $pruefe): void {
        T::eq($pruefe(H::seite([$bt()])), '', 'Beispiel gültig');
        foreach (['titel', 'text', 'bild'] as $feld) {
            $b = $bt();
            unset($b[$feld]);
            T::contains($pruefe(H::seite([$b])), "bausteine.1.$feld | Pflichtfeld $feld fehlt", "$feld ist Pflicht");
        }
        $ordner = T::tmp();
        mkdir("$ordner/img");
        copy(H::testprofil() . '/bilder/beispiel-video.webp', "$ordner/img/eigenes.webp");
        T::contains($pruefe(H::seite([$bt(['bild' => ['datei' => 'img/eigenes.webp']])]), $ordner), 'bausteine.1.bild.alt', 'eigenes Bild ohne Alt-Text sperrt');
        T::contains($pruefe(H::seite([$bt(['bild' => ['datei' => 'bestand/beispiel-vortrag.webp', 'alt' => ' ']])])), 'bausteine.1.bild.alt', 'leerer Alt-Text sperrt');
        T::eq($pruefe(H::seite([$bt(['bild' => ['datei' => 'img/eigenes.webp', 'alt' => 'Ein Beispielbild']])]), $ordner), '', 'eigenes Bild mit Alt-Text gültig');
        T::contains($pruefe(H::seite([$bt(['titel' => str_repeat('a', 81)])])), 'bausteine.1.titel', 'Titel 81 sperrt');
        T::contains($pruefe(H::seite([$bt(['text' => str_repeat('a', 401)])])), 'bausteine.1.text', 'Text 401 sperrt');
        T::contains($pruefe(H::seite([$bt(['knopf' => ['text' => 'Los']])])), 'bausteine.1.knopf.ziel', 'Knopf ohne Ziel sperrt');
        T::eq($pruefe(H::seite(array_fill(0, 6, $bt()))), '', 'sechs Abschnitte gültig');
        T::contains($pruefe(H::seite(array_fill(0, 7, $bt()))), 'bildtext höchstens 6, 7 gefunden', 'sieben Abschnitte sperren');
    },
];
