<?php
/**
 * Start und Ende des eigenen Videos (3.81.0): Jedes eigene Video (Kopfbereich `video_datei`, Baustein „video“ mit `anbieter: datei`) trägt im Rahmen einen
 * Abspielknopf (`button.lp-video-play`, im HTML `hidden`). lp.js zeigt ihn, nimmt bis zum Start die Bedienleiste des Browsers weg und zeichnet das Startbild
 * per CSS ganz leicht weich. Ohne JavaScript bleibt alles wie bis 3.80.0 (Bedienleiste, scharfes Startbild). Der Endzustand zeigt wieder das leicht weiche
 * Startbild; sein Knopf kann im Kopfbereich eigenen Text und eigenes Ziel haben (`video_ende_eigen`), der Baustein „video“ bekommt denselben Endzustand
 * mit `ende_knopf`. Das Verhalten im Browser prüft ci/browser.js — php8.2 tests/run.php videostart
 *
 *   VS01 Katalog: video_ende_eigen (Kopfbereich) und ende_knopf (Video), Klasse lp-video-play
 *   VS02 Schema: eigener Knopf nur mit dem Schalter, Ziel nur #sprungmarke der Seite oder https auf erlaubte Hosts; ende_knopf nur beim eigenen Video
 *   VS03 Bau: jedes eigene Video hat den Abspielknopf (hidden, Beschriftung), das <video> behält controls; YouTube bleibt unberührt
 *   VS04 Bau Kopfbereich: eigener Text und eigenes Ziel im Endzustand, ohne das Feld der Knopf des Kopfbereichs
 *   VS05 Bau Baustein „video“: mit ende_knopf derselbe Endzustand, ohne das Feld keiner
 *   VS06 CSS: Start und Ende gleich und nur leicht weich, nichts abgedunkelt; Knopf mit Fokusring; Druck ohne Knopf
 *   VS07 lp.js: Bedienleiste erst beim Abspielen, Ende lädt das Startbild neu, ein einziges play()
 *   VS08 Musterbuch, Skill und CHANGELOG
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Katalog;
use Endo\Lp\Profil;
use Endo\Lp\Schema;

const VS_DATEI = 'vid/eigen-0123456789abcdef.mp4';
const VS_KOPF = "\0\0\0\x18ftypmp42\0\0\0\0mp42isom";

$k = Katalog::laden();
$schema = static fn (array $s, string $ordner): string => H::texte(Schema::pruefen($s, $k, Profil::laden(H::testprofil()), $ordner));
/** Seite mit Änderungen am Kopfbereich (null löscht ein Feld) und Abschnitten in der Mitte. */
$seite = static function (array $hero = [], array $mitte = []): array {
    $s = H::seite($mitte);
    $s['bausteine'][0] = array_filter($hero + $s['bausteine'][0], static fn ($w) => $w !== null);
    return $s;
};
$mitDatei = static function (array $plan): string {
    $o = H::ordner($plan);
    @mkdir("$o/vid", 0700, true);
    file_put_contents("$o/" . VS_DATEI, VS_KOPF . str_repeat('x', 100));
    return $o;
};
$kopfVideo = static fn (array $mehr = []): array => $mehr + ['video_datei' => VS_DATEI];
/** Baustein „video“ mit eigener Datei. */
$abschnitt = static fn (array $mehr = []): array => $mehr + ['typ' => 'video', 'variante' => 'breit', 'titel' => 'Kurz erklärt', 'anbieter' => 'datei',
    'datei' => VS_DATEI, 'vorschau' => ['datei' => 'bestand/beispiel-video.webp']];
$youtube = ['typ' => 'video', 'variante' => 'breit', 'titel' => 'Von YouTube', 'anbieter' => 'youtube', 'kennung' => 'AbCdEfGhIjk', 'vorschau' => ['datei' => 'bestand/beispiel-video.webp']];
$bau = static function (string $ordner): array {
    T::eq(H::texte(Bauer::bauen($ordner)->befunde), '', 'Bau ohne Befunde');
    $html = (string) @file_get_contents("$ordner/index.html");
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="UTF-8">' . ($html ?: '<p></p>'), LIBXML_NONET);
    libxml_clear_errors();
    return [$html, new DOMXPath($d)];
};
$css = static fn (): string => (string) file_get_contents(H::wurzel() . '/lp/lp.css');
$js = static fn (): string => (string) file_get_contents(H::wurzel() . '/lp/lp.js');
$eigen = ['text' => "Hier geht's zur Sofortinformation", 'ziel' => '#anmeldung'];

return [
    'VS01 Katalog: video_ende_eigen im Kopfbereich, ende_knopf im Baustein „video“ (beide Knopf, seit 3.81.0), Klasse lp-video-play' => static function () use ($k): void {
        $hero = $k->baustein('hero');
        $video = $k->baustein('video');
        $f = $hero['felder']['video_ende_eigen'] ?? null;
        T::ok(is_array($f), 'Feld video_ende_eigen im Kopfbereich');
        T::eq($f['typ'] ?? null, 'knopf', 'Typ knopf (Text und Ziel nach denselben Regeln wie jeder Knopf)');
        T::eq($f['seit'] ?? null, '3.81.0', 'seit 3.81.0');
        T::eq($f['nur_wenn'] ?? null, ['video_ende_knopf' => true], 'nur mit dem Schalter video_ende_knopf');
        T::ok(!($f['pflicht'] ?? false) && !($f['nur_anker'] ?? false), 'freiwillig, Ziel wie bei anderen Knöpfen (#sprungmarke oder https)');
        $g = $video['felder']['ende_knopf'] ?? null;
        T::ok(is_array($g), 'Feld ende_knopf im Baustein „video“');
        T::eq($g['typ'] ?? null, 'knopf', 'Typ knopf');
        T::eq($g['seit'] ?? null, '3.81.0', 'seit 3.81.0');
        T::eq($g['nur_wenn'] ?? null, ['anbieter' => 'datei'], 'nur beim eigenen Video');
        T::ok(!($g['pflicht'] ?? false) && !isset($g['pflicht_wenn']), 'freiwillig: ohne das Feld bleibt der Abschnitt wie bisher');
        T::eq($hero['klassen']['lp-video-play'] ?? null, '3.81.0', 'Klasse lp-video-play im Kopfbereich');
        T::eq($video['klassen']['lp-video-play'] ?? null, '3.81.0', 'Klasse lp-video-play im Baustein „video“');
        T::eq($video['geaendert'], '3.81.0', 'Baustein video geändert 3.81.0');
        T::eq($hero['geaendert'], '3.81.0', 'Kopfbereich geändert 3.81.0');
        T::ok(!isset($hero['beispiel']['video_ende_eigen']) && !isset($video['beispiel']['ende_knopf']), 'die Katalog-Beispiele bleiben ohne die Felder');
    },
    'VS02 Schema: eigener Knopf nur mit Schalter; Ziel nur Sprungmarke der Seite oder https auf erlaubte Hosts; ende_knopf nur beim eigenen Video' => static function () use ($schema, $seite, $kopfVideo, $abschnitt, $youtube, $mitDatei, $eigen): void {
        $o = $mitDatei($seite($kopfVideo()));
        T::eq($schema($seite($kopfVideo(['video_ende_knopf' => true, 'video_ende_eigen' => $eigen])), $o), '', 'Schalter an, eigener Knopf: gültig');
        T::eq($schema($seite($kopfVideo(['video_ende_knopf' => true])), $o), '', 'Schalter an ohne eigenen Knopf: gültig wie bisher');
        T::contains($schema($seite($kopfVideo(['video_ende_eigen' => $eigen])), $o), '[sperrend] bausteine.0.video_ende_eigen', 'eigener Knopf ohne Schalter: sperrend');
        T::contains($schema($seite($kopfVideo(['video_ende_knopf' => false, 'video_ende_eigen' => $eigen])), $o), '[sperrend] bausteine.0.video_ende_eigen', 'eigener Knopf bei Schalter aus: sperrend');
        foreach (['http' => 'http://example.org/', 'fremder Host' => 'https://fremd.invalid/x', 'javascript' => 'javascript:alert(1)', 'relativ' => '/intern', 'mailto' => 'mailto:a@example.org'] as $was => $ziel) {
            T::contains($schema($seite($kopfVideo(['video_ende_knopf' => true, 'video_ende_eigen' => ['text' => 'Weiter', 'ziel' => $ziel]])), $o), '[sperrend] bausteine.0.video_ende_eigen.ziel', "Ziel $was: sperrend");
        }
        T::contains($schema($seite($kopfVideo(['video_ende_knopf' => true, 'video_ende_eigen' => ['text' => 'Weiter', 'ziel' => '#gibt-es-nicht']])), $o), 'video_ende_eigen.ziel', 'Sprungmarke, die es auf der Seite nicht gibt: Befund am Ziel');
        T::contains($schema($seite($kopfVideo(['video_ende_knopf' => true, 'video_ende_eigen' => ['text' => str_repeat('x', 41), 'ziel' => '#anmeldung']])), $o), '[sperrend] bausteine.0.video_ende_eigen.text', 'Text über 40 Zeichen: sperrend');
        T::contains($schema($seite($kopfVideo(['video_ende_knopf' => true, 'video_ende_eigen' => ['ziel' => '#anmeldung']])), $o), '[sperrend] bausteine.0.video_ende_eigen.text', 'ohne Text: sperrend');
        T::contains($schema($seite($kopfVideo(['video_ende_knopf' => true, 'video_ende_eigen' => 'Weiter'])), $o), '[sperrend] bausteine.0.video_ende_eigen', 'kein Objekt: sperrend');

        T::eq($schema($seite([], [$abschnitt()]), $o), '', 'Baustein „video“ ohne ende_knopf: gültig wie bisher');
        T::eq($schema($seite([], [$abschnitt(['ende_knopf' => $eigen])]), $o), '', 'Baustein „video“ mit ende_knopf: gültig');
        T::contains($schema($seite([], [$abschnitt(['ende_knopf' => ['text' => 'Weiter', 'ziel' => 'http://example.org/']])]), $o), '[sperrend] bausteine.1.ende_knopf.ziel', 'Baustein „video“: Ziel http sperrend');
        T::contains($schema($seite([], [$youtube + ['ende_knopf' => $eigen]]), $o), '[sperrend] bausteine.1.ende_knopf', 'ende_knopf beim YouTube-Video: sperrend (nur das eigene Video meldet sein Ende)');
    },
    'VS03 Bau: jedes eigene Video hat den Abspielknopf (hidden, beschriftet), <video> behält controls; YouTube-Rahmen bleibt ohne ihn' => static function () use ($seite, $kopfVideo, $abschnitt, $youtube, $mitDatei, $bau): void {
        [$html, $x] = $bau($mitDatei($seite($kopfVideo(), [$abschnitt(), $youtube])));
        $rahmen = $x->query('//div[contains(@class,"lp-video-rahmen")][video]');
        T::eq($rahmen->length, 2, 'zwei Rahmen mit eigenem Video (Kopfbereich und Abschnitt)');
        foreach ($rahmen as $i => $r) {
            $knopf = $x->query('./button[@type="button"][@class="lp-video-play"]', $r);
            T::eq($knopf->length, 1, "Rahmen $i: ein Abspielknopf (button type=button, Klasse lp-video-play)");
            T::ok($knopf->item(0)?->hasAttribute('hidden') === true, "Rahmen $i: im HTML hidden — ohne JavaScript bleibt die Bedienleiste des Browsers der einzige Weg");
            T::ok(str_starts_with((string) $knopf->item(0)?->getAttribute('aria-label'), 'Video abspielen: '), "Rahmen $i: Beschriftung „Video abspielen: <Titel>“");
            T::eq(trim((string) $knopf->item(0)?->textContent), '', "Rahmen $i: kein sichtbarer Text im Knopf (das Zeichen kommt aus dem CSS)");
            $v = $x->query('./video', $r)->item(0);
            foreach (['controls', 'playsinline', 'poster'] as $a) { T::ok($v?->hasAttribute($a) === true, "Rahmen $i: $a bleibt am <video>"); }
            foreach (['autoplay', 'muted', 'loop', 'style'] as $a) { T::ok($v?->hasAttribute($a) === false, "Rahmen $i: kein $a"); }
            T::eq($v?->getAttribute('preload'), 'none', "Rahmen $i: preload=none bleibt");
            T::ok(!$r->hasAttribute('data-lp-videoende'), "Rahmen $i: ohne Ende-Feld keine Marke");
        }
        T::eq($x->query('(//div[contains(@class,"lp-video-rahmen")][video])[2]/button')->item(0)?->getAttribute('aria-label'), 'Video abspielen: Kurz erklärt', 'Abschnitt: Beschriftung mit dem Titel des Abschnitts');
        T::eq($x->query('//div[contains(@class,"lp-video-rahmen")][button[contains(@class,"lp-video-start")]]//*[contains(@class,"lp-video-play")]')->length, 0, 'der YouTube-Rahmen hat keinen zweiten Knopf');
        T::eq(substr_count($html, 'class="lp-video-play"'), 2, 'genau zwei Abspielknöpfe auf der Seite');
        T::notContains($html, 'lp-video-ende', 'ohne Ende-Felder keine Überlagerung');
    },
    'VS04 Bau Kopfbereich: Endzustand mit eigenem Text und Ziel; ohne das Feld der Knopf des Kopfbereichs; Markup im Text bleibt Text' => static function () use ($seite, $kopfVideo, $mitDatei, $bau, $eigen): void {
        [, $x] = $bau($mitDatei($seite($kopfVideo(['video_ende_knopf' => true, 'video_ende_eigen' => $eigen]))));
        $a = $x->query('//div[@class="lp-video-ende"]//a[contains(@class,"lp-video-ende-knopf")]');
        T::eq($a->length, 1, 'ein Knopf im Endzustand');
        T::eq(trim((string) $a->item(0)?->textContent), "Hier geht's zur Sofortinformation", 'eigener Text');
        T::eq($a->item(0)?->getAttribute('href'), '#anmeldung', 'eigenes Ziel');
        T::eq(trim((string) $x->query('//div[contains(@class,"lp-hero-text")]//a[contains(@class,"lp-knopf")]')->item(0)?->textContent), 'Kostenlos anmelden', 'der Knopf neben dem Titel behält seinen Text');
        T::eq($x->query('//div[@class="lp-video-ende"]//button[contains(@class,"lp-video-nochmal")]')->length, 1, '„Nochmal ansehen“ bleibt');
        T::eq($x->query('//div[contains(@class,"lp-video-rahmen")][@data-lp-videoende]/button[@class="lp-video-play"][@hidden]')->length, 1, 'der Abspielknopf steht im selben Rahmen');

        [, $y] = $bau($mitDatei($seite($kopfVideo(['video_ende_knopf' => true]))));
        T::eq(trim((string) $y->query('//div[@class="lp-video-ende"]//a')->item(0)?->textContent), 'Kostenlos anmelden', 'ohne video_ende_eigen: Text des Kopfbereich-Knopfs wie bisher');

        [$html, $z] = $bau($mitDatei($seite($kopfVideo(['video_ende_knopf' => true, 'video_ende_eigen' => ['text' => '<i onclick="x()">Los</i> & "ja"', 'ziel' => '#anmeldung']]))));
        T::eq(trim((string) $z->query('//div[@class="lp-video-ende"]//a')->item(0)?->textContent), '<i onclick="x()">Los</i> & "ja"', 'Markup im Text bleibt Text');
        T::eq($z->query('//div[@class="lp-video-ende"]//i | //div[@class="lp-video-ende"]//*[@onclick]')->length, 0, 'kein Element aus dem Knopftext');
        T::notContains($html, 'style=', 'kein Inline-Style');
    },
    'VS05 Bau Baustein „video“: mit ende_knopf derselbe Endzustand wie im Kopfbereich, ohne das Feld keiner' => static function () use ($seite, $abschnitt, $mitDatei, $bau, $eigen): void {
        [$html, $x] = $bau($mitDatei($seite([], [$abschnitt(['ende_knopf' => $eigen])])));
        $rahmen = $x->query('//section[contains(@class,"lp-video")]//div[contains(@class,"lp-video-rahmen")][@data-lp-videoende]');
        T::eq($rahmen->length, 1, 'der Rahmen des Abschnitts trägt die Marke');
        $ende = $x->query('./div[@class="lp-video-ende"][@hidden]', $rahmen->item(0));
        T::eq($ende->length, 1, 'eine Überlagerung, im HTML hidden');
        $a = $x->query('./a', $ende->item(0));
        T::eq(trim((string) $a->item(0)?->textContent), "Hier geht's zur Sofortinformation", 'Text des Felds');
        T::eq($a->item(0)?->getAttribute('href'), '#anmeldung', 'Ziel des Felds');
        T::eq($a->item(0)?->getAttribute('class'), 'btn btn-primary lp-knopf lp-video-ende-knopf', 'dieselben Klassen wie im Kopfbereich');
        T::eq(trim((string) $x->query('./button[@class="lp-video-nochmal"]', $ende->item(0))->item(0)?->textContent), 'Nochmal ansehen', '„Nochmal ansehen“');
        T::eq(substr_count($html, 'class="lp-video-ende"'), 1, 'genau eine Überlagerung');

        [$ohne] = $bau($mitDatei($seite([], [$abschnitt()])));
        T::notContains($ohne, 'lp-video-ende', 'ohne ende_knopf keine Überlagerung');
        T::notContains($ohne, 'data-lp-videoende', 'ohne ende_knopf keine Marke');
        $bereinigt = preg_replace(['~\n<div class="lp-video-ende" hidden>.*?</div>~s', '~ data-lp-videoende(?=>)~'], '', $html);
        T::eq($bereinigt, $ohne, 'außer Überlagerung und Marke dieselbe Seite');
    },
    'VS06 CSS: Start und Ende gleich und nur leicht weich, nichts abgedunkelt; Knopf füllt den Rahmen, Fokusring; Druck ohne Knopf und scharf' => static function () use ($css): void {
        $c = $css();
        T::ok(preg_match('/\.lp-video-rahmen:has\(\.lp-video-play:not\(\[hidden\]\)\) \.lp-video-datei,\s*\.lp-video-rahmen:has\(\.lp-video-ende:not\(\[hidden\]\)\) \.lp-video-datei\s*\{([^}]*)\}/', $c, $m) === 1, 'eine Regel für Start (Abspielknopf sichtbar) und Ende (Überlagerung sichtbar), per :has() ohne Klasse von JS');
        T::ok(preg_match('/filter:\s*blur\((0?\.\d+)rem\);/', $m[1] ?? '', $b) === 1 && (float) $b[1] > 0 && (float) $b[1] <= 0.25, 'nur ganz leicht weich: blur höchstens 0.25rem (' . ($b[1] ?? '?') . ')');
        T::notContains($m[1] ?? 'brightness', 'brightness', 'das Bild wird nicht abgedunkelt');
        T::notContains($c, 'blur(0.75rem)', 'die starke Verwischung von 3.75.0 ist weg');
        T::ok(preg_match('/\.lp-video-play\s*\{[^}]*position:\s*absolute;[^}]*inset:\s*0;[^}]*cursor:\s*pointer;/', $c) === 1, 'der Knopf füllt den Rahmen (jede Stelle des Bilds startet)');
        T::ok(preg_match('/\.lp-video-play\[hidden\]\s*\{[^}]*display:\s*none/', $c) === 1, 'hidden gewinnt');
        T::ok(preg_match('/\.lp-video-play::before\s*\{[^}]*background:\s*var\(--primary\)/', $c) === 1, 'Kreis in der Markenfarbe');
        T::ok(preg_match('/\.lp-video-play::after\s*\{[^}]*var\(--text-on-primary\)/', $c) === 1, 'Dreieck in der Schriftfarbe auf Markenfarbe');
        T::ok(preg_match('/\.lp-video-play:focus-visible\s*\{[^}]*outline:[^;}]*var\(--focus\)/', $c) === 1, 'sichtbarer Fokusring mit dem Fokus-Token');
        preg_match_all('/[^{}]*\.lp-video-play[^{]*\{[^}]*\}/', $c, $r);
        foreach ($r[0] as $regel) {
            T::ok(!preg_match('/#[0-9a-fA-F]{3,8}\b|rgba?\(|\b\d+px\b/', $regel), 'nur Tokens, keine festen Farben oder px: ' . trim(substr($regel, 0, 50)));
        }
        $druck = (string) preg_replace('/^.*?@media print\s*\{/s', '', $c, 1);
        $druck = substr($druck, 0, (int) strpos($druck, '@media (prefers-reduced-motion'));
        T::ok(preg_match('/\.lp-video-play,/', $druck) === 1, 'der Druck versteckt den Abspielknopf');
        T::ok(preg_match('/:has\(\.lp-video-play:not\(\[hidden\]\)\) \.lp-video-datei[^{]*\{[^}]*filter:\s*none/', $druck) === 1, 'im Druck ist das Startbild scharf');
    },
    'VS07 lp.js: Bedienleiste erst beim Abspielen; das Ende lädt das Startbild neu; ein einziges play(), nur nach Klick' => static function () use ($js): void {
        $s = $js();
        T::contains($s, "querySelector('.lp-video-play')", 'sucht den Abspielknopf im Rahmen');
        T::contains($s, 'video.controls = ', 'schaltet die Bedienleiste (vor dem Start und im Endzustand aus, beim Abspielen an)');
        T::contains($s, 'start.hidden = ', 'zeigt und versteckt den Abspielknopf über hidden');
        T::contains($s, 'video.load()', 'am Ende zurück zum Startbild (poster)');
        T::eq(substr_count($s, '.play()'), 1, 'genau ein play(): Abspielknopf und „Nochmal ansehen“ teilen sich den Weg');
        T::notContains($s, 'autoplay = ', 'nichts startet von selbst');
        T::notContains($s, 'classList', 'keine Klasse von JS');
    },
    'VS08 Musterbuch, Skill und CHANGELOG kennen Abspielknopf und die Felder' => static function (): void {
        $w = H::wurzel();
        $m = json_decode((string) file_get_contents("$w/lp/musterbuch/video--breit--datei-ende.json"), true);
        T::eq($m['bausteine'][1]['ende_knopf']['ziel'] ?? null, '#anmeldung', 'Musterbuch: Baustein „video“ mit Knopf nach dem Video');
        $e = json_decode((string) file_get_contents("$w/lp/musterbuch/hero--bild-rechts--video-ende.json"), true);
        T::ok(is_array($e['bausteine'][0]['video_ende_eigen'] ?? null), 'Musterbuch: Kopfbereich mit eigenem Knopf nach dem Video');
        T::ok(is_file("$w/musterbuch/video--breit--datei-ende/index.html"), 'gebautes Musterbuch hat die Seite (php ci/musterbuch-bauen.php)');
        T::contains((string) file_get_contents("$w/musterbuch/video--breit--datei/index.html"), 'class="lp-video-play" hidden', 'gebaute Musterseite trägt den Abspielknopf');
        $skill = (string) file_get_contents("$w/lp/SKILL.md");
        T::contains($skill, 'video_ende_eigen', 'lp/SKILL.md nennt video_ende_eigen');
        T::contains($skill, 'ende_knopf', 'lp/SKILL.md nennt ende_knopf');
        $cl = (string) file_get_contents("$w/CHANGELOG.md");
        T::contains($cl, '`lp-video-play`', 'CHANGELOG nennt die neue Klasse');
        T::contains($cl, '## [3.81.0]', 'CHANGELOG hat den Abschnitt 3.81.0');
    },
];
