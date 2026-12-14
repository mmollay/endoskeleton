<?php
/**
 * Bildergalerie (3.91.0): Raster aus 3 bis 12 Bildern mit Alt-Text und optionaler Unterschrift; Klick öffnet eine Großansicht (<dialog>, lp.js).
 *
 *   GA01  Katalog: Baustein galerie — titel (zeile 80, frei), bilder (liste 3–12, Pflicht; je Eintrag bild Pflicht mit Alt-Pflicht, unterschrift zeile 120);
 *         Variante raster; höchstens 3; Klassen seit 3.91.0
 *   GA02  Bau: H2, Liste mit einem Knopf je Bild (Name = Alt-Text), Unterschrift, Großansicht als modaler Dialog mit Beschriftung; kein style-Attribut
 *   GA03  Ohne Titel keine Überschrift, der Abschnitt heißt dann „Bildergalerie“
 *   GA04  Prüfer: 2 und 13 Bilder sperren, Bild ohne Alt-Text und dekoratives Bild sperren, Grenzen 81/121 sperren, vier Abschnitte sperren
 *   GA05  lp.js: Großansicht mit showModal, Pfeiltasten, Fokus zurück zum Knopf; lp.css: Raster responsiv, Großansicht ohne Inline-Style
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Katalog;
use Endo\Lp\Profil;
use Endo\Lp\Schema;

$k = Katalog::laden();
$bilder = static fn (int $n): array => array_map(static fn (int $i): array => ['bild' => ['datei' => 'bestand/' . ['beispiel-vortrag.webp', 'beispiel-landschaft.webp',
    'beispiel-video.webp'][$i % 3], 'alt' => "Beispielbild $i"]] + ($i === 0 ? ['unterschrift' => 'Der Saal vor dem Vortrag'] : []), range(0, $n - 1));
$ga = static fn (array $mehr = []): array => $mehr + ['typ' => 'galerie', 'variante' => 'raster', 'titel' => 'Eindrücke vom Abend', 'bilder' => $bilder(4)];
$bau = static function (array $seite): array {
    $o = H::ordner($seite);
    $e = Bauer::bauen($o);
    $html = (string) @file_get_contents("$o/index.html");
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    return [$e->befunde, new DOMXPath($d), $html];
};
$pruefe = static function (array $seite, ?string $ordner = null) use ($k): string {
    return H::texte(Schema::pruefen($seite, $k, Profil::laden(H::testprofil()), $ordner ?? T::tmp()));
};
$s = '//section[contains(concat(" ", @class, " "), " lp-galerie ")]';
$klassen = ['lp-galerie', 'lp-galerie--raster', 'lp-galerie-liste', 'lp-galerie-eintrag', 'lp-galerie-knopf', 'lp-galerie-bild', 'lp-galerie-unterschrift',
    'lp-galerie-dialog', 'lp-galerie-schliessen', 'lp-galerie-gross', 'lp-galerie-beschriftung', 'lp-galerie-text', 'lp-galerie-zaehler', 'lp-galerie-blaettern'];

return [
    'GA01 Katalog: galerie mit titel (frei) und bilder (3–12, Alt-Pflicht); Variante raster; höchstens 3; seit 3.91.0' => static function () use ($k, $klassen): void {
        $e = $k->baustein('galerie');
        T::ok($e !== null, 'Baustein galerie');
        T::eq([$e['name'] ?? null, $e['seit'] ?? null, $e['geaendert'] ?? null], ['Bildergalerie', '3.91.0', '3.91.0'], 'Name, seit, geändert');
        T::eq($e['varianten'] ?? null, ['raster'], 'Variante raster');
        T::eq($e['regeln'] ?? null, ['hoechstens' => 3], 'höchstens 3');
        $f = $e['felder'] ?? [];
        T::eq(array_keys($f), ['titel', 'bilder'], 'Felder');
        T::eq([$f['titel']['typ'] ?? null, $f['titel']['max'] ?? null, $f['titel']['pflicht'] ?? false], ['zeile', 80, false], 'titel: Zeile bis 80, frei');
        T::eq([$f['bilder']['typ'] ?? null, $f['bilder']['min'] ?? null, $f['bilder']['max'] ?? null, $f['bilder']['pflicht'] ?? null], ['liste', 3, 12, true], 'bilder: Liste 3–12, Pflicht');
        $ein = $f['bilder']['eintrag'] ?? [];
        T::eq(array_keys($ein), ['bild', 'unterschrift'], 'Eintrag: bild, unterschrift');
        T::eq([$ein['bild']['typ'] ?? null, $ein['bild']['pflicht'] ?? null, $ein['bild']['alt_pflicht'] ?? null], ['bild', true, true], 'bild: Pflicht, Alt-Text Pflicht');
        T::eq([$ein['unterschrift']['typ'] ?? null, $ein['unterschrift']['max'] ?? null, $ein['unterschrift']['pflicht'] ?? false], ['zeile', 120, false], 'unterschrift: Zeile bis 120, frei');
        T::ok(!str_contains((string) json_encode($f), '_wenn'), 'keine Bedingung *_wenn (das Panel versteht sie nicht)');
        foreach ($klassen as $klasse) {
            T::eq($e['klassen'][$klasse] ?? null, '3.91.0', "Klasse $klasse seit 3.91.0");
        }
    },
    'GA02 Bau: H2, Knöpfe mit Alt-Text, Unterschrift, Großansicht als modaler Dialog' => static function () use ($bau, $ga, $s): void {
        [$befunde, $x, $html] = $bau(H::seite([$ga()]));
        T::eq(H::texte(H::sperrend($befunde)), '', 'baut ohne sperrenden Befund');
        T::eq($x->query("{$s}[contains(@class,'lp-galerie--raster')]")->length, 1, 'ein Abschnitt lp-galerie--raster');
        $h2 = $x->query("$s//h2[contains(@class,'lp-titel')]")->item(0);
        T::eq(trim((string) $h2?->textContent), 'Eindrücke vom Abend', 'Überschrift als H2');
        T::eq($x->query("$s/@aria-labelledby")->item(0)?->nodeValue, $h2?->getAttribute('id'), 'Abschnitt ist mit seiner Überschrift beschriftet');
        T::eq($x->query("$s//ul[contains(@class,'lp-galerie-liste')]/li[contains(@class,'lp-galerie-eintrag')]")->length, 4, 'vier Einträge in einer Liste');
        $knoepfe = $x->query("$s//li//button[@type='button'][contains(@class,'lp-galerie-knopf')]");
        T::eq($knoepfe->length, 4, 'je Bild ein Knopf');
        $dialog = $x->query("$s//dialog[contains(@class,'lp-galerie-dialog')]")->item(0);
        T::ok($dialog !== null, 'Großansicht als <dialog>');
        T::eq([$dialog?->getAttribute('role'), $dialog?->getAttribute('aria-modal'), $dialog?->getAttribute('aria-label')], ['dialog', 'true', 'Großansicht'], 'role, aria-modal, aria-label');
        $beschr = $dialog?->getAttribute('aria-describedby');
        T::eq($x->query("$s//dialog//*[@id='$beschr'][contains(@class,'lp-galerie-beschriftung')]")->length, 1, 'Beschriftung der Großansicht über aria-describedby');
        $k0 = $knoepfe->item(0);
        T::eq([$k0?->getAttribute('aria-haspopup'), $k0?->getAttribute('aria-controls')], ['dialog', $dialog?->getAttribute('id')], 'Knopf öffnet die Großansicht');
        $img = $x->query('.//img', $k0)->item(0);
        T::eq([$img?->getAttribute('class'), $img?->getAttribute('alt')], ['lp-galerie-bild', 'Beispielbild 0'], 'Bild im Knopf mit Alt-Text (Name des Knopfs)');
        T::ok($img !== null && $img->getAttribute('width') !== '' && $img->getAttribute('loading') === 'lazy', 'Bild mit Maßen, lädt spät');
        T::eq(trim((string) $x->query("$s//li[1]//figcaption[contains(@class,'lp-galerie-unterschrift')]")->item(0)?->textContent), 'Der Saal vor dem Vortrag', 'Unterschrift');
        T::eq($x->query("$s//li[2]//figcaption")->length, 0, 'ohne Unterschrift keine figcaption');
        foreach (['schliessen' => 'Großansicht schließen', 'zurueck' => 'Vorheriges Bild', 'weiter' => 'Nächstes Bild'] as $rolle => $name) {
            T::eq($x->query("$s//dialog//button[@type='button'][@data-lp-g='$rolle']/@aria-label")->item(0)?->nodeValue, $name, "Knopf $rolle beschriftet");
        }
        T::ok(!preg_match('/<section[^>]*lp-galerie.*?<\/section>/s', $html, $m) || !str_contains($m[0], 'style='), 'kein style-Attribut im Abschnitt');
    },
    'GA03 ohne Titel: keine Überschrift, Abschnitt heißt „Bildergalerie“' => static function () use ($bau, $ga, $s): void {
        $ohne = $ga();
        unset($ohne['titel']);
        [$befunde, $x] = $bau(H::seite([$ohne]));
        T::eq(H::texte(H::sperrend($befunde)), '', 'baut ohne Titel');
        T::eq($x->query("$s//h2")->length, 0, 'keine Überschrift');
        T::eq([$x->query("$s/@aria-label")->item(0)?->nodeValue, $x->query("$s/@aria-labelledby")->length], ['Bildergalerie', 0], 'aria-label statt Verweis ins Leere');
    },
    'GA04 Prüfer: 3–12 Bilder, Alt-Text Pflicht, Grenzen, höchstens 3' => static function () use ($ga, $bilder, $pruefe): void {
        T::eq($pruefe(H::seite([$ga()])), '', 'Beispiel gültig');
        $ohne = $ga();
        unset($ohne['titel']);
        T::eq($pruefe(H::seite([$ohne])), '', 'ohne Titel gültig');
        $b = $ga();
        unset($b['bilder']);
        T::contains($pruefe(H::seite([$b])), 'bausteine.1.bilder | Pflichtfeld bilder fehlt', 'bilder ist Pflicht');
        T::contains($pruefe(H::seite([$ga(['bilder' => $bilder(2)])])), 'bausteine.1.bilder: 2 Einträge', 'zwei Bilder sperren');
        T::eq($pruefe(H::seite([$ga(['bilder' => $bilder(3)])])), '', 'drei Bilder gültig');
        T::eq($pruefe(H::seite([$ga(['bilder' => $bilder(12)])])), '', 'zwölf Bilder gültig');
        T::contains($pruefe(H::seite([$ga(['bilder' => $bilder(13)])])), 'bausteine.1.bilder: 13 Einträge', 'dreizehn Bilder sperren');
        $ordner = T::tmp();
        mkdir("$ordner/img");
        copy(H::testprofil() . '/bilder/beispiel-video.webp', "$ordner/img/eigenes.webp");
        $mit = static function (array $bild) use ($bilder): array { $l = $bilder(3); $l[1]['bild'] = $bild; return $l; };
        T::contains($pruefe(H::seite([$ga(['bilder' => $mit(['datei' => 'img/eigenes.webp'])])]), $ordner), 'bausteine.1.bilder.1.bild.alt', 'eigenes Bild ohne Alt-Text sperrt');
        T::contains($pruefe(H::seite([$ga(['bilder' => $mit(['datei' => 'bestand/beispiel-vortrag.webp', 'alt' => ' '])])])), 'bausteine.1.bilder.1.bild.alt', 'leerer Alt-Text sperrt');
        T::contains($pruefe(H::seite([$ga(['bilder' => $mit(['datei' => 'bestand/beispiel-vortrag.webp', 'dekorativ' => true])])])), 'bausteine.1.bilder.1.bild.dekorativ', 'dekoratives Bild sperrt (Galerie zeigt Inhalt)');
        T::eq($pruefe(H::seite([$ga(['bilder' => $mit(['datei' => 'img/eigenes.webp', 'alt' => 'Ein Beispielbild'])])]), $ordner), '', 'eigenes Bild mit Alt-Text gültig');
        $l = $bilder(3);
        unset($l[2]['bild']);
        T::contains($pruefe(H::seite([$ga(['bilder' => $l])])), 'bausteine.1.bilder.2.bild', 'Eintrag ohne Bild sperrt');
        T::contains($pruefe(H::seite([$ga(['titel' => str_repeat('a', 81)])])), 'bausteine.1.titel', 'Titel 81 sperrt');
        $l = $bilder(3);
        $l[0]['unterschrift'] = str_repeat('a', 121);
        T::contains($pruefe(H::seite([$ga(['bilder' => $l])])), 'bausteine.1.bilder.0.unterschrift', 'Unterschrift 121 sperrt');
        T::eq($pruefe(H::seite(array_fill(0, 3, $ga()))), '', 'drei Abschnitte gültig');
        T::contains($pruefe(H::seite(array_fill(0, 4, $ga()))), 'galerie höchstens 3, 4 gefunden', 'vier Abschnitte sperren');
    },
    'GA05 lp.js und lp.css: Großansicht mit Tastatur und Fokus zurück, Raster responsiv' => static function (): void {
        $js = (string) file_get_contents(H::wurzel() . '/lp/lp.js');
        foreach (["querySelectorAll('.lp-galerie')", '.showModal()', "'ArrowLeft'", "'ArrowRight'", "addEventListener('close'", '.focus()'] as $teil) {
            T::contains($js, $teil, "lp.js enthält $teil");
        }
        T::ok(!preg_match('/\.style\.|innerHTML/', (string) strstr($js, "querySelectorAll('.lp-galerie')")), 'Galerie-Teil von lp.js ohne Inline-Style und ohne innerHTML');
        $css = (string) file_get_contents(H::wurzel() . '/lp/lp.css');
        T::ok((bool) preg_match('/@media \(min-width: 30rem\)\s*\{\s*\.lp-galerie-liste\s*\{\s*grid-template-columns:\s*repeat\(2,/', $css), 'schmal eine, ab 30rem zwei Spalten');
        T::ok((bool) preg_match('/@media \(min-width: 48rem\)\s*\{\s*\.lp-galerie-liste\s*\{\s*grid-template-columns:\s*repeat\(3,/', $css), 'ab 48rem drei Spalten');
        T::ok((bool) preg_match('/@media \(min-width: 64rem\)\s*\{\s*\.lp-galerie-liste\s*\{\s*grid-template-columns:\s*repeat\(4,/', $css), 'ab 64rem vier Spalten');
        T::contains($css, '.lp-galerie-knopf:focus-visible', 'Fokus am Bildknopf sichtbar');
    },
];
