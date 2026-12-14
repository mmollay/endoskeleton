<?php
/**
 * Was die Marke 3.52.0 für den Gesprächs-Assistenten bringt (Entwurf 2026-10-06, Abschnitt 4): Preis im Termin, Prüfregel
 * „kostenlos trotz Preis“, „was danach passiert“, Plätze in der Anmeldung, Baustein „person“, Vorlage zoom-vortrag.
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Katalog;
use Endo\Lp\Profil;
use Endo\Lp\Pruefer;
use Endo\Lp\Schema;
use Endo\Lp\Skill;

$k = Katalog::laden();
/** Baut eine Seite und gibt [html, xpath, ordner] zurück; der Bau selbst hat keine Befunde. */
$bau = static function (array $seite, ?string $profil = null): array {
    $o = H::ordner($seite, null, $profil);
    $e = Bauer::bauen($o);
    T::eq(H::texte($e->befunde), '', 'Bau ohne Befunde');
    $html = (string) @file_get_contents("$o/index.html");
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="UTF-8">' . ($html ?: '<p></p>'), LIBXML_NONET);
    libxml_clear_errors();
    return [$html, new DOMXPath($d), $o];
};
$events = static function (DOMXPath $x): array {
    $aus = [];
    foreach ($x->query('//script[@type="application/ld+json"]') as $s) {
        $j = json_decode($s->textContent, true);
        if (($j['@type'] ?? '') === 'Event') { $aus[] = $j; }
    }
    return $aus;
};
/** Baut und prüft (Prüfer mit fester Uhr, wie die Musterbuch-Prüfung). */
$pruefe = static function (array $seite, ?string $profil = null): array {
    $o = H::ordner($seite, null, $profil);
    T::eq(H::texte(H::sperrend(Bauer::bauen($o)->befunde)), '', 'Bau ohne sperrende Befunde');
    return Pruefer::pruefen($o, '2026-09-27T12:00');
};
$profilMit = static function (callable $aendern, ?callable $dateien = null): string {
    $p = H::profilKopie();
    $j = json_decode((string) file_get_contents("$p/profil.json"), true);
    file_put_contents("$p/profil.json", json_encode($aendern($j), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    if ($dateien) { $dateien($p); }
    return $p;
};

return [
    'termin: ohne Preis keine Preiszeile und kein JSON-LD-Preis; preis 0 = „Teilnahme kostenlos“; sonst der Betrag in Euro' => static function () use ($k, $bau, $events): void {
        $zeile = static fn (DOMXPath $x): string => trim((string) $x->query('//p[contains(@class,"lp-termin-preis")]')->item(0)?->textContent);
        $t = $k->baustein('termin')['beispiel'];
        [$html, $x] = $bau(H::seite([$t]));
        T::eq($x->query('//p[contains(@class,"lp-termin-preis")]')->length, 0, 'ohne Preis: keine Preiszeile');
        T::ok(!str_contains($html, 'Teilnahme kostenlos'), 'ohne Preis: nirgends „Teilnahme kostenlos“');
        $e = $events($x)[0] ?? [];
        T::ok($e !== [] && !array_key_exists('isAccessibleForFree', $e), 'ohne Preis: JSON-LD ohne isAccessibleForFree');
        T::ok($e !== [] && !array_key_exists('offers', $e), 'ohne Preis: JSON-LD ohne Angebot');
        $t['preis'] = 0;
        [, $x] = $bau(H::seite([$t]));
        T::eq($zeile($x), 'Teilnahme kostenlos', 'preis 0');
        $e = $events($x)[0] ?? [];
        T::eq($e['isAccessibleForFree'] ?? null, true, 'preis 0: JSON-LD frei zugänglich');
        T::ok($e !== [] && !array_key_exists('offers', $e), 'preis 0: JSON-LD ohne Angebot');
        $t['preis'] = 25;
        [, $x] = $bau(H::seite([$t]));
        T::eq($zeile($x), 'Teilnahme: 25 €', 'mit Preis');
        $e = $events($x)[0] ?? [];
        T::eq($e['isAccessibleForFree'] ?? null, false, 'JSON-LD: nicht frei');
        T::eq($e['offers'] ?? null, ['@type' => 'Offer', 'price' => 25, 'priceCurrency' => 'EUR'], 'JSON-LD: Angebot in Euro');
    },
    'SKILL.md und werkstatt.md sagen, was ein fehlender Preis bzw. fehlende Plätze auf der Seite bedeuten' => static function () use ($k): void {
        foreach (['SKILL.md' => Skill::skill($k, ''), 'werkstatt.md' => Skill::werkstatt($k)] as $name => $text) {
            T::ok(preg_match('/^\| `preis` \|.*0–9999.*fehlt: Die Seite zeigt keine Preiszeile und meldet Suchmaschinen weder „kostenlos“ noch einen Preis; „Teilnahme kostenlos“ und `isAccessibleForFree` gibt es nur bei ausdrücklich `preis` 0/mu', $text) === 1, "$name: Zeile preis nennt die Folge eines fehlenden Preises und die 0");
            T::ok(preg_match('/^\| `plaetze` \|.*fehlt: unbegrenzt/mu', $text) === 1, "$name: Zeile plaetze nennt „fehlt: unbegrenzt“");
        }
    },
    'termin.preis: nur ganze Zahlen von 0 bis 9999' => static function () use ($k): void {
        $p = Profil::laden(H::testprofil());
        foreach ([-1, 10000, '25', 2.5, '0'] as $falsch) {
            $t = $k->baustein('termin')['beispiel'];
            $t['preis'] = $falsch;
            T::ok(Schema::pruefen(H::seite([$t]), $k, $p, T::tmp()) !== [], 'preis ' . var_export($falsch, true) . ' wird abgewiesen');
        }
        $t = $k->baustein('termin')['beispiel'];
        foreach ([0, 9999] as $richtig) {
            $t['preis'] = $richtig;
            T::eq(H::texte(Schema::pruefen(H::seite([$t]), $k, $p, T::tmp())), '', "preis $richtig gilt");
        }
    },
    'lp.js blendet den Preis mit aus, wenn kein Termin mehr offen ist' => static function (): void {
        T::contains((string) file_get_contents(H::wurzel() . '/lp/lp.js'), ".lp-termin-liste, .lp-termin-ort, .lp-termin-preis, .lp-knopf", 'Auswahl der ausgeblendeten Teile');
    },
    'Prüfung: mit Preis ab 1 sperrt „kostenlos“/„gratis“ in jedem Textfeld, ohne Preis und bei preis 0 nicht' => static function () use ($k, $pruefe): void {
        $trotz = static fn (array $befunde): array => array_values(array_map(static fn ($b) => $b->pfad,
            array_filter(H::sperrend($befunde), static fn ($b) => str_contains($b->technik, 'trotz Preis'))));
        $t = $k->baustein('termin')['beispiel'];
        T::eq($trotz($pruefe(H::seite([$t]))), [], 'ohne Preis: kein Befund');
        $t['preis'] = 0;
        $null = H::seite([$t]);
        T::ok(str_contains($null['meta']['beschreibung'], 'Kostenloser') && str_contains($null['bausteine'][0]['knopf']['text'], 'Kostenlos'), 'Ausgangsseite enthält „kostenlos“-Texte');
        T::eq($trotz($pruefe($null)), [], 'preis 0: „kostenlos“-Texte passen, kein Befund');
        $t['preis'] = 25;
        $mit = $pruefe(H::seite([$t]));
        $pfade = $trotz($mit);
        T::ok(in_array('meta.beschreibung', $pfade, true), 'Beschreibung „Kostenloser Online-Abend …“ sperrt — ' . implode(', ', $pfade));
        T::ok(in_array('bausteine.0.dachzeile', $pfade, true), 'Dachzeile sperrt');
        T::ok(in_array('bausteine.0.knopf.text', $pfade, true), 'Knopf „Kostenlos anmelden“ sperrt');
        T::ok(in_array('bausteine.2.titel', $pfade, true), 'Titel der Anmeldung „Jetzt kostenlos anmelden“ sperrt');
        T::contains(implode(' ', array_map(static fn ($b) => $b->kunde, H::sperrend($mit))), 'Abschnitt 1 „Kopfbereich“', 'der Kundentext nennt den Abschnitt');
        $s = H::seite([$t]);
        $s['meta']['beschreibung'] = 'Online-Abend mit Fragerunde.';
        $s['bausteine'][0]['dachzeile'] = 'Online-Abend';
        $s['bausteine'][0]['knopf']['text'] = 'Jetzt anmelden';
        $s['bausteine'][2]['titel'] = 'Jetzt anmelden';
        T::eq($trotz($pruefe($s)), [], 'umformuliert: kein Befund');
        $s['bausteine'][0]['dachzeile'] = 'GRATIS-Abend';
        T::eq($trotz($pruefe($s)), ['bausteine.0.dachzeile'], 'Groß- und Kleinschreibung zählen nicht');
    },
    'Prüfung: mit Preis sperren auch zusammengesetzte Wörter und andere Wendungen für „kostenlos“' => static function () use ($k, $pruefe): void {
        $trotz = static fn (array $befunde): array => array_values(array_map(static fn ($b) => $b->pfad,
            array_filter(H::sperrend($befunde), static fn ($b) => str_contains($b->technik, 'trotz Preis'))));
        $t = $k->baustein('termin')['beispiel'];
        $t['preis'] = 25;
        $s = H::seite([$t]);
        $s['meta']['beschreibung'] = 'Online-Abend mit Fragerunde.';
        $s['bausteine'][0]['knopf']['text'] = 'Jetzt anmelden';
        $s['bausteine'][2]['titel'] = 'Jetzt anmelden';
        foreach (['Gratisabend', 'Gratisvortrag', 'Online-gratisVortrag', 'kostenfrei', 'Kostenfreie Teilnahme', 'kosten-los', 'Kostenloser Abend',
            'Heute umsonst dabei', 'unentgeltlich', 'Gebührenfreier Abend', 'Eintritt frei', 'Freier Eintritt', 'ohne Kosten', 'zum Nulltarif'] as $wort) {
            $s['bausteine'][0]['dachzeile'] = $wort;
            T::eq($trotz($pruefe($s)), ['bausteine.0.dachzeile'], "„{$wort}“ sperrt");
        }
        foreach (['Nicht umsonst bekannt', 'Kostenbeitrag inklusive', 'Gratulation zum Jubiläum', 'Frei sprechen lernen', 'Eintritt in die Stille', 'Online-Abend'] as $wort) {
            $s['bausteine'][0]['dachzeile'] = $wort;
            T::eq($trotz($pruefe($s)), [], "„{$wort}“ sperrt nicht");
        }
    },
    'Vorlage zoom-vortrag: Anmeldung und Beschreibung ohne „kostenlos“' => static function (): void {
        $v = json_decode((string) file_get_contents(H::wurzel() . '/lp/vorlagen/zoom-vortrag.json'), true);
        T::eq($v['bausteine'][3]['titel'] ?? null, 'Jetzt anmelden', 'Titel der Anmeldung');
        T::eq($v['meta']['beschreibung'] ?? null, '{{Ein Satz für Suchmaschinen: Thema und Datum}}', 'Platzhalter der Beschreibung');
    },
    'anmeldung: „Was danach passiert“ steht vor dem Formular, ohne Angabe kein Element' => static function () use ($bau): void {
        $s = H::seite();
        $s['bausteine'][1]['danach'] = 'Den Zoom-Link bekommst du am Tag vor dem Vortrag per E-Mail.';
        [, $x] = $bau($s);
        $p = $x->query('//section[contains(@class,"lp-anmeldung")]//p[contains(@class,"lp-anmeldung-danach")]')->item(0);
        T::eq(trim((string) $p?->textContent), 'Den Zoom-Link bekommst du am Tag vor dem Vortrag per E-Mail.', 'Satz steht da');
        T::ok($p !== null && (new DOMXPath($p->ownerDocument))->query('following-sibling::form[contains(@class,"lp-formular")]', $p)->length === 1, 'vor dem Formular');
        [, $x] = $bau(H::seite());
        T::eq($x->query('//*[contains(@class,"lp-anmeldung-danach")]')->length, 0, 'ohne Angabe kein Element');
        $s['bausteine'][1]['danach'] = str_repeat('x', 501);
        T::ok(Schema::pruefen($s, Katalog::laden(), Profil::laden(H::testprofil()), T::tmp()) !== [], 'mehr als 500 Zeichen werden abgewiesen (bis 3.71.0: 300)');
    },
    'anmeldung: „Was danach passiert“ hält die Absatz-Regeln des Katalogs (**fett**, Leerzeile, nur Leerraum)' => static function () use ($bau): void {
        $s = H::seite();
        $s['bausteine'][1]['danach'] = "**Wichtig:** Den Zoom-Link bekommst du per E-Mail.\n\nKommt keiner an, schau bitte im Spam-Ordner nach.";
        [, $x] = $bau($s);
        $ps = $x->query('//section[contains(@class,"lp-anmeldung")]//p[contains(@class,"lp-anmeldung-danach")]');
        T::eq($ps->length, 2, 'Leerzeile = zwei Absätze');
        T::eq($ps->length > 0 ? $x->query('strong', $ps->item(0))->item(0)?->textContent : null, 'Wichtig:', '**fett** wird <strong>');
        T::ok($ps->length > 0 && !str_contains((string) $ps->item(0)->textContent, '**'), 'keine Sternchen auf der Seite');
        T::ok($ps->length === 2 && $x->query('following-sibling::*[1][self::form[contains(@class,"lp-formular")]]', $ps->item(1))->length === 1, 'letzter Absatz direkt vor dem Formular');
        $s['bausteine'][1]['danach'] = " \n ";
        [, $x] = $bau($s);
        T::eq($x->query('//*[contains(@class,"lp-anmeldung-danach")]')->length, 0, 'nur Leerraum: kein Element');
    },
    'anmeldung: Plätze — fester Text, Quelle aus dem Formularziel, versteckte Meldung „ausgebucht“' => static function () use ($bau, $profilMit): void {
        $s = H::seite();
        $s['bausteine'][1]['plaetze'] = 30;
        [, $x] = $bau($s);
        $p = $x->query('//form[contains(@class,"lp-formular")]/p[contains(@class,"lp-anmeldung-plaetze")]')->item(0);
        T::eq(trim((string) $p?->textContent), 'Begrenzt auf 30 Plätze.', 'fester Text ohne Skript');
        T::eq($p?->getAttribute('data-lp-plaetze-liste'), 'beispiel-abend', 'Kennung der Liste');
        T::eq($p?->getAttribute('data-lp-plaetze-quelle'), 'https://beispiel.invalid/lp/plaetze', 'Quelle = Host des Formularziels + /lp/plaetze');
        T::eq($p?->getAttribute('aria-live'), 'polite', 'Änderungen werden angesagt');
        $voll = $x->query('//form[contains(@class,"lp-formular")]/p[contains(@class,"lp-anmeldung-voll")]')->item(0);
        T::ok($voll !== null && $voll->hasAttribute('hidden') && $voll->getAttribute('role') === 'status' && $voll->getAttribute('tabindex') === '-1', 'Meldung versteckt bereit');
        T::eq(trim((string) $voll?->textContent), 'Leider ausgebucht — alle Plätze sind vergeben.', 'Wortlaut');
        $s['bausteine'][1]['plaetze'] = 1;
        [, $x] = $bau($s);
        T::eq(trim((string) $x->query('//*[contains(@class,"lp-anmeldung-plaetze")]')->item(0)?->textContent), 'Begrenzt auf 1 Platz.', 'Einzahl');
        [, $x] = $bau(H::seite());
        T::eq($x->query('//*[contains(@class,"lp-anmeldung-plaetze")]')->length, 0, 'ohne Plätze keine Anzeige');
        T::eq($x->query('//*[contains(@class,"lp-anmeldung-voll")]')->length, 1, 'die Meldung „ausgebucht“ steht trotzdem bereit');
        $s['bausteine'][1]['plaetze'] = 30;
        [, $x] = $bau($s, $profilMit(static fn ($j) => ['formularziel' => ''] + $j));
        T::eq($x->query('//*[contains(@class,"lp-anmeldung-plaetze")]')->length, 0, 'ohne Formularziel keine Abfrage');
        foreach ([0, 10001, '30'] as $falsch) {
            $s['bausteine'][1]['plaetze'] = $falsch;
            T::ok(Schema::pruefen($s, Katalog::laden(), Profil::laden(H::testprofil()), T::tmp()) !== [], 'plaetze ' . var_export($falsch, true) . ' wird abgewiesen');
        }
    },
    'lp.js: Plätze ohne Cookies abfragen, keine feste Adresse, Rücksprung „voll“' => static function (): void {
        $js = (string) file_get_contents(H::wurzel() . '/lp/lp.js');
        T::contains($js, "credentials: 'omit'", 'Abfrage ohne Cookies');
        T::contains($js, "voll: '.lp-anmeldung-voll'", 'Rücksprung voll');
        T::contains($js, "searchParams.get('grund') === 'geschlossen'", '3.54.5: nur der eine Wert grund=geschlossen wirkt (Browsertest ci/browser.js prüft das Verhalten)');
        T::notContains($js, "geschlossen: '", '3.54.5: „geschlossen“ steht nicht in der Tabelle der Rückmeldungen — ?anmeldung=geschlossen allein wirkt nicht');
        T::notContains($js, 'panel.ssi.at', 'keine feste Adresse im Skript');
    },
    'lp.js: Statistik (3.56.0) — Beacon aus dem Formularziel, Verzicht bei DNT/GPC/Abmeldung, kein Cookie, kein Web-Speicher' => static function (): void {
        $js = (string) file_get_contents(H::wurzel() . '/lp/lp.js');
        T::contains($js, "type: 'text/plain;charset=UTF-8'", 'text/plain macht den Beacon zur einfachen Anfrage (kein CORS)');
        T::contains($js, "navigator.doNotTrack !== '1'", 'Do Not Track');
        T::contains($js, 'navigator.globalPrivacyControl !== true', 'Global Privacy Control');
        T::contains($js, "dataset.lpStatistik !== 'aus'", 'Abmeldung über data-lp-statistik');
        T::contains($js, "replace(/anmelden$/, 'treffer')", 'Adresse leitet sich aus dem Formularziel ab');
        T::contains($js, '.hostname', 'vom Verweiser bleibt nur der Host');
        T::notContains($js, 'panel.ssi.at', 'keine feste Adresse im Skript');
        // Einzige Ausnahme (3.73.0): der Block des Meta-Pixels — er läuft nur mit Banner (Pixel-ID) und schreibt erst nach einem Klick (tests/pixel.test.php).
        $a = strpos($js, '// Meta-Pixel (3.73.0)');
        $z = strpos($js, '// Formular: Pflichtfelder prüfen');
        T::ok($a !== false && $z > $a, 'Block des Meta-Pixels abgegrenzt');
        T::contains(substr($js, (int) $a, $z - $a), "var pixel = einwilligung && /^[0-9]{10,20}$/.test(", 'Block des Meta-Pixels nur mit Banner (seit 3.87.0 zusammen mit GA4)');
        $ohnePixel = substr($js, 0, (int) $a) . substr($js, (int) $z);
        foreach (['localStorage', 'sessionStorage', 'indexedDB', 'document.cookie'] as $speicher) {
            T::notContains($ohnePixel, $speicher, "kein Zugriff auf $speicher (auch das wäre ein Zugriff auf das Endgerät)");
        }
    },
    'lp.js: Verlassen (3.57.0, mehrfach seit 3.65.0) — Meldungen mit sichtbarer Zeit seit dem letzten Senden und Scrolltiefe, „da“ nach 60 s, passiver Scroll-Hörer, keine Wanduhr' => static function (): void {
        $js = (string) file_get_contents(H::wurzel() . '/lp/lp.js');
        T::contains($js, "melden('verlassen'", 'Art verlassen');
        T::contains($js, "addEventListener('pagehide'", 'beim Verlassen der Seite');
        T::contains($js, "=== 'hidden'", 'und beim Verstecken des Tabs');
        T::contains($js, "addEventListener('scroll', tiefer, { passive: true })", 'passiver Scroll-Hörer (bremst die Seite nicht)');
        T::contains($js, 'performance.now()', 'monotone Uhr der Seite statt Wanduhr');
        T::notContains(substr($js, (int) strpos($js, '// Statistik (3.56.0)')), 'Date.', 'keine Wanduhrzeit im Statistik-Block (ein Tab im Hintergrund würde mitzählen)');
        T::contains($js, 'Math.min(3600 - summe,', 'dauer: alle Meldungen zusammen höchstens 3600 Sekunden');
        T::contains($js, 'v: 2,', 'Vertrag v2');
        T::notContains($js, 'v: 1,', 'kein Vertrag v1 mehr');
        T::contains($js, "melden('da')", 'Art da');
        T::contains($js, '> 60000', 'da erst nach über 60 Sekunden Abwesenheit');
        T::contains($js, "if (gesendet[art]) { return; }", 'aufruf, formular und absenden höchstens einmal je Seitenaufruf');
    },
    'person: ohne Namen nichts; mit Namen Titel, Name, Rolle, Text; Bild nur bei bild-links' => static function () use ($k, $bau): void {
        [$h] = $bau(H::seite([['typ' => 'person', 'variante' => 'schlicht', 'titel' => 'Wer spricht?']]));
        T::notContains($h, 'lp-person', 'ohne Namen kein Abschnitt');
        $p = $k->baustein('person')['beispiel'];
        [$h, $x] = $bau(H::seite([$p]));
        $s = $x->query('//section[contains(@class,"lp-person--schlicht")]')->item(0);
        T::ok($s !== null, 'Abschnitt mit Variante schlicht');
        T::eq(trim((string) $x->query('.//h2[contains(@class,"lp-titel")]', $s)->item(0)?->textContent), 'Wer spricht?', 'Titel als h2');
        T::eq(trim((string) $x->query('.//*[contains(@class,"lp-person-name")]', $s)->item(0)?->textContent), 'Anna Beispiel', 'Name');
        T::eq(trim((string) $x->query('.//*[contains(@class,"lp-person-rolle")]', $s)->item(0)?->textContent), 'Ernährungsberaterin', 'Rolle');
        T::contains($h, 'erklärt verständlich', 'Text');
        T::eq($x->query('.//img', $s)->length, 0, 'schlicht ohne Bild');
        [, $x] = $bau(H::seite([['bild' => ['datei' => 'bestand/beispiel-vortrag.webp']] + $p]));
        T::eq($x->query('//section[contains(@class,"lp-person--schlicht")]//img')->length, 0, 'schlicht zeigt auch ein angegebenes Bild nicht');
        $p['variante'] = 'bild-links';
        $p['bild'] = ['datei' => 'bestand/beispiel-vortrag.webp'];
        [, $x] = $bau(H::seite([$p]));
        $img = $x->query('//section[contains(@class,"lp-person--bild-links")]//img[contains(@class,"lp-person-bild")]')->item(0);
        T::ok($img !== null && $img->getAttribute('alt') === 'Stilisierte Bühne mit Rednerpult und Publikum' && $img->getAttribute('loading') === 'lazy',
            'Bild mit Alt-Text aus dem Bestand, spät geladen');
    },
    'person: bild-links verlangt ein Bild; Prüfung: Bild ohne Freigabe sperrt, Angaben ohne Namen geben einen Hinweis' => static function () use ($k, $pruefe, $profilMit): void {
        $p = $k->baustein('person')['beispiel'];
        $p['variante'] = 'bild-links';
        T::ok(Schema::pruefen(H::seite([$p]), $k, Profil::laden(H::testprofil()), T::tmp()) !== [], 'bild-links ohne Bild wird abgewiesen');
        $p['bild'] = ['datei' => 'bestand/beispiel-vortrag.webp'];
        $ohneFreigabe = $profilMit(static fn ($j) => $j, static function (string $ordner): void {
            $l = json_decode((string) file_get_contents("$ordner/bilder/bilder.json"), true);
            foreach ($l as &$e) {
                if ($e['datei'] === 'beispiel-vortrag.webp') { $e['freigegeben'] = false; }
            }
            unset($e);
            file_put_contents("$ordner/bilder/bilder.json", json_encode($l, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        });
        $befunde = $pruefe(H::seite([$p]), $ohneFreigabe);
        T::ok(array_filter(H::sperrend($befunde), static fn ($b) => $b->pfad === 'bausteine.1.bild') !== [], 'Bild der Person ohne Freigabe sperrt');
        $befunde = $pruefe(H::seite([['typ' => 'person', 'variante' => 'schlicht', 'titel' => 'Wer spricht?', 'rolle' => 'Ernährungsberaterin']]));
        T::ok(array_filter($befunde, static fn ($b) => $b->art === 'hinweis' && $b->pfad === 'bausteine.1.name') !== [], 'Hinweis: Person ohne Namen — ' . H::texte($befunde));
        T::eq(H::texte(H::sperrend($befunde)), '', 'aber nichts Sperrendes');
    },
    'Vorlage zoom-vortrag: Person nach der Anmeldung, ohne Angaben unsichtbar; gefüllt ohne Sperrendes' => static function (): void {
        $roh = (string) file_get_contents(H::wurzel() . '/lp/vorlagen/zoom-vortrag.json');
        $v = json_decode($roh, true);
        T::eq(array_column($v['bausteine'], 'typ'), ['hero', 'termin', 'themen', 'anmeldung', 'person', 'abschluss'], 'Reihenfolge der Bausteine');
        T::eq($v['bausteine'][4], ['typ' => 'person', 'variante' => 'schlicht', 'titel' => 'Wer spricht?'], 'Person-Block ohne Platzhalter');
        $gefuellt = json_decode(strtr($roh, [
            '{{Titel der Seite, höchstens 60 Zeichen}}' => 'Gesund durch den Winter',
            '{{Ein Satz für Suchmaschinen: Thema und Datum}}' => 'Online-Vortrag am 6. Oktober 2099.',
            '{{Thema des Vortrags}}' => 'Gesund durch den Winter',
            '{{Worum es geht, in ein bis zwei Sätzen}}' => 'Was du selbst tun kannst.',
            '{{JJJJ-MM-TTTHH:MM}}' => '2099-10-06T19:00',
            '{{Thema 1}}' => 'Schlaf', '{{Thema 2}}' => 'Bewegung', '{{Thema 3}}' => 'Ernährung',
            '{{name-der-liste}}' => 'beispiel-abend',
        ]), true);
        T::notContains((string) json_encode($gefuellt, JSON_UNESCAPED_UNICODE), '{{', 'alle Platzhalter ersetzt');
        $o = H::ordner($gefuellt);
        T::eq(H::texte(H::sperrend(Bauer::bauen($o)->befunde)), '', 'Bau ohne Sperrendes');
        T::notContains((string) file_get_contents("$o/index.html"), 'lp-person', 'Person ohne Namen nicht gebaut');
        T::eq(H::texte(H::sperrend(Pruefer::pruefen($o, '2026-09-27T12:00'))), '', 'Prüfung ohne Sperrendes');
    },
];
