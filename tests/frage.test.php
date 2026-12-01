<?php
/**
 * Eine Frage an Besucher (frage.js + frage.css) und „Wo steigen Besucher aus“ (abschnitte.js), beide seit 3.82.0: der Vertrag mit dem Panel
 * (GET /lp/frage, POST /lp/frage/antwort, POST /lp/abschnitte — immer als Formularfelder, jedes höchstens 400 Zeichen), wann die Frage erscheint und wann nie,
 * dass sie nach Antwort oder Schließen nicht wiederkommt, dass nur auf die eigene Webseite weitergeführt wird, die Abschalter, kein Cookie, jeder Fehler verschluckt.
 * Das Verhalten läuft in tests/frage-lauf.mjs (Node, eine Attrappe der Seite; ohne Node wird nur der Quelltext geprüft), den echten Browser prüft ci/browser-frage.js.
 */

declare(strict_types=1);

return (static function (): array {
    $root = dirname(__DIR__);
    $lesen = static fn (string $datei): string => (string) @file_get_contents("$root/$datei");
    $frage = $lesen('frage.js');
    $abschnitte = $lesen('abschnitte.js');
    $css = $lesen('frage.css');
    // Quelltext ohne Kommentare: Wörter wie „Cookie“ stehen im Kopfkommentar, im Code dürfen sie nicht vorkommen.
    $code = static fn (string $js): string => (string) preg_replace(['~/\*.*?\*/~s', '~(?<!:)//[^\n]*~'], '', $js);

    $lauf = null;
    $holen = static function () use (&$lauf, $root): ?array {
        if ($lauf === null) {
            $node = trim((string) @shell_exec('command -v node 2>/dev/null'));
            $ausgabe = $node === '' ? '' : (string) shell_exec(escapeshellarg($node) . ' ' . escapeshellarg("$root/tests/frage-lauf.mjs") . ' 2>&1');
            $lauf = json_decode($ausgabe, true);
            if ($node === '') {
                fwrite(STDERR, "frage.test.php: node fehlt — das Verhalten von frage.js und abschnitte.js wird nicht ausgeführt, nur der Quelltext geprüft.\n");
            }
            $lauf = is_array($lauf) ? $lauf : ($node === '' ? [] : ['fehler' => $ausgabe]);
        }
        if ($lauf !== [] && !isset($lauf['frage']['normal'])) {
            T::ok(false, 'tests/frage-lauf.mjs lieferte kein Ergebnis: ' . substr((string) ($lauf['fehler'] ?? ''), 0, 300));

            return null;
        }

        return $lauf === [] ? null : $lauf;
    };
    $ereignisse = static fn (array $l): string => implode(',', array_map(static fn (array $g): string => (string) ($g['felder']['e'] ?? ''), $l['gesendet']));
    /** Alle Knoten der Karte mit dieser Klasse (flach). */
    $finde = static function (?array $knoten, string $klasse) use (&$finde): array {
        if ($knoten === null) {
            return [];
        }
        $treffer = $knoten['klasse'] === $klasse ? [$knoten] : [];
        foreach ($knoten['kinder'] as $kind) {
            $treffer = array_merge($treffer, $finde($kind, $klasse));
        }

        return $treffer;
    };
    /** Jeder Fall eines Laufs (auch in Gruppen wie „aus“ oder „ziele“) als flache Liste Name ⇒ Ergebnis. */
    $alle = static function (array $gruppe) use (&$alle): array {
        $liste = [];
        foreach ($gruppe as $name => $l) {
            if (array_key_exists('gesendet', $l)) {
                $liste[(string) $name] = $l;
            } else {
                foreach ($alle($l) as $n => $x) {
                    $liste["$name/$n"] = $x;
                }
            }
        }

        return $liste;
    };

    return [
        'frage.js, frage.css und abschnitte.js liegen neben statistik.js, sind klein und nennen ihre Einbindungszeile' => static function () use ($root, $frage, $abschnitte, $css): void {
            T::ok(is_file("$root/statistik.js"), 'statistik.js (Nachbar) fehlt');
            T::ok(strlen($frage) > 2500 && strlen($frage) < 7500, 'frage.js fehlt oder ist mit ' . strlen($frage) . ' Byte zu groß (höchstens 7500)');
            T::ok(strlen($abschnitte) > 1500 && strlen($abschnitte) < 4600, 'abschnitte.js fehlt oder ist mit ' . strlen($abschnitte) . ' Byte zu groß (höchstens 4600)');
            T::ok(strlen($css) > 1000 && strlen($css) < 4600, 'frage.css fehlt oder ist mit ' . strlen($css) . ' Byte zu groß (höchstens 4600)');
            T::contains($frage, '<script src="frage.js" data-quelle="web:beispiel.at" defer></script>', 'Einbindungszeile im Kopfkommentar von frage.js');
            T::contains($abschnitte, '<script src="abschnitte.js" data-quelle="web:beispiel.at" defer></script>', 'Einbindungszeile im Kopfkommentar von abschnitte.js');
        },
        'beide Skripte: eigene Funktion mit use strict, keine globale Variable, einziger Host ist das Panel, kein Cookie' => static function () use ($frage, $abschnitte, $code, $holen, $alle): void {
            foreach (['frage.js' => $frage, 'abschnitte.js' => $abschnitte] as $datei => $js) {
                $c = $code($js);
                T::ok(str_starts_with(trim($c), '(function () {') && str_ends_with(trim($c), '})();'), "$datei: der Code steht nicht in einer sofort ausgeführten Funktion");
                T::contains($c, "'use strict';", "$datei: use strict");
                preg_match_all('~https?://([^/\s"\']+)~i', $c, $m);
                T::eq(array_values(array_unique($m[1])), ['panel.ssi.at'], "$datei: der einzige Host im Code ist das Panel");
                T::ok(!preg_match('/cookie|sessionStorage|indexedDB|innerHTML|insertAdjacentHTML|document\.write|\beval\b/i', $c), "$datei: Cookie, Sitzungsspeicher oder HTML aus Text im Code");
                T::ok(!preg_match('/\.style\b|cssText/', $c), "$datei: Stil im Skript (gehört in frage.css)");
            }
            T::ok(!str_contains($code($abschnitte), 'localStorage'), 'abschnitte.js nutzt den Web-Speicher');
            if (($l = $holen()) !== null) {
                foreach ($alle($l) as $name => $fall) {
                    T::eq($fall['fehler'], null, "$name: kein Fehler dringt in die Seite");
                    T::eq($fall['neueGlobale'], [], "$name: neue globale Variablen");
                    T::eq($fall['zugriffe'], [], "$name: Zugriff auf Cookie oder Sitzungsspeicher");
                }
            }
        },
        'Frage: geholt wird einmal beim Panel, ohne Anmeldedaten; erst dann lädt frage.css von neben dem Skript' => static function () use ($holen): void {
            if (($l = $holen()) === null) { return; }
            $n = $l['frage']['normal'];
            T::eq($n['abrufe'], [['adresse' => 'https://panel.ssi.at/lp/frage?quelle=web%3Abeispiel.test', 'opt' => ['credentials' => 'omit']]], 'ein Abruf mit der Quelle, ohne Cookies');
            T::eq($n['kopf'][0]['attribute'] ?? null, ['rel' => 'stylesheet', 'href' => 'https://beispiel.test/js/frage.css?v=3'], 'frage.css kommt von dort, wo frage.js liegt (mit demselben ?v=)');
            T::eq(count($l['frage']['leer']['kopf']) + count($l['frage']['schonErledigt']['kopf']), 0, 'ohne Frage (oder schon erledigt) wird auch kein Stil geladen');
        },
        'Frage: erscheint erst nach 12 Sekunden oder 40 % Rollweg, als Bereich mit echten Knöpfen und ohne den Fokus zu nehmen' => static function () use ($holen, $ereignisse, $finde): void {
            if (($l = $holen()) === null) { return; }
            $f = $l['frage'];
            T::eq($f['vorDerZeit']['karte'], null, 'nach 11,999 Sekunden noch keine Karte');
            T::eq($ereignisse($f['vorDerZeit']), '', 'und nichts gemeldet');
            T::eq($f['kurzeSeite']['karte'], null, 'eine Seite ohne Rollweg löst nicht über das Rollen aus');
            foreach (['normal', 'mitWww', 'gerollt'] as $name) {
                $k = $f[$name]['karte'];
                T::eq($ereignisse($f[$name]), 'gezeigt', "$name: genau ein „gezeigt“");
                T::eq([$k['tag'] ?? null, $k['attribute'] ?? null], ['aside', ['role' => 'region', 'aria-label' => 'Eine kurze Frage']], "$name: die Karte ist ein benannter Bereich, kein Dialog");
                T::eq(array_column($finde($k, 'bf-knopf'), 'text'), ['Ja', 'Nein', 'Weiß nicht'], "$name: je Antwort ein Knopf");
                T::eq(array_unique(array_column(array_column($finde($k, 'bf-knopf'), 'attribute'), 'type')), ['button'], "$name: Knöpfe sind type=button");
                T::eq($finde($k, 'bf-zu')[0]['attribute'] ?? null, ['aria-label' => 'Frage schließen', 'type' => 'button'], "$name: Schließen-Knopf mit Namen");
                T::eq($finde($k, 'bf-folge')[0]['attribute'] ?? null, ['aria-live' => 'polite'], "$name: der Folgesatz wird höflich angesagt");
                T::eq($f[$name]['fokus'], '', "$name: der Fokus bleibt, wo er war");
                T::eq($f[$name]['offen'], true, "$name: die Seite weiß, dass die Karte offen ist (Platz am Handy)");
            }
            T::eq($f['normal']['gesendet'][0], ['adresse' => 'https://panel.ssi.at/lp/frage/antwort', 'art' => 'URLSearchParams', 'text' => 'frage=7&e=gezeigt', 'felder' => ['frage' => '7', 'e' => 'gezeigt']],
                'Meldung als Formularfelder (kommt ohne Vorabfrage und ohne Lockerung durch die Firewall)');
        },
        'Frage: nie im Formularfeld, nie im versteckten Tab, nie über einem offenen Hinweis der Seite (data-nicht-bei) — sie wartet und kommt danach' => static function () use ($holen, $ereignisse): void {
            if (($l = $holen()) === null) { return; }
            $f = $l['frage'];
            T::eq([$f['imFeld']['karte'], $ereignisse($f['imFeld'])], [null, ''], 'solange ein Eingabefeld den Fokus hat: keine Karte, auch nicht beim Rollen');
            T::eq($ereignisse($f['feldVerlassen']), 'gezeigt', 'nach dem Verlassen des Felds kommt sie');
            T::eq([$f['versteckt']['karte'], $ereignisse($f['versteckt'])], [null, ''], 'im versteckten Tab: keine Karte');
            T::eq($ereignisse($f['wiederSichtbar']), 'gezeigt', 'wieder sichtbar: genau einmal gezeigt, auch bei mehrfachem Wechsel');
            T::eq([$f['gesperrt']['karte'], $ereignisse($f['gesperrt'])], [null, ''], 'data-nicht-bei: solange das Genannte (Cookie-Hinweis) da ist, keine Karte — auch nicht nach Zeit und Rollen');
            T::eq($ereignisse($f['entsperrt']), 'gezeigt', 'ist es nach einem Klick weg, kommt die Karte');
            T::eq($ereignisse($f['sperreFrei']), 'gezeigt', 'data-nicht-bei ohne Treffer hält nichts auf');
            T::eq([$f['sperreKaputt']['karte'], $f['sperreKaputt']['fehler']], [null, null], 'ein ungültiger Selektor: keine Karte, kein Fehler in der Seite');
        },
        'Frage: die Antwort wird einmal gemeldet, danach stehen Satz und Knopf dieser Antwort; ohne Knopf schließt die Karte von selbst' => static function () use ($holen, $ereignisse, $finde): void {
            if (($l = $holen()) === null) { return; }
            $f = $l['frage'];
            $a = $f['antwort1'];
            T::eq($ereignisse($a), 'gezeigt,a1', 'gezeigt, dann a1');
            T::eq($finde($a['karte'], 'bf-knopf'), [], 'die Antwortknöpfe sind weg (kein zweiter Klick möglich)');
            T::eq($finde($a['karte'], 'bf-frage')[0]['hidden'] ?? null, true, 'die Frage ist ausgeblendet');
            T::eq($finde($a['karte'], 'bf-satz')[0]['text'] ?? null, 'Schön, dass du wieder da bist.', 'der Satz der Antwort');
            $weiter = $finde($a['karte'], 'bf-weiter')[0] ?? null;
            T::eq([$weiter['tag'] ?? null, $weiter['text'] ?? null, $weiter['attribute'] ?? null], ['a', 'Zu den Terminen', ['href' => '#termine']], 'der Knopf, der weiterführt, ist ein Link');
            T::eq($a['fokus'], 'bf-weiter', 'der Fokus geht auf den Link (der geklickte Knopf ist verschwunden)');
            T::eq([$ereignisse($f['antwort2Weiter']), $f['antwort2Weiter']['karte'], $f['antwort2Weiter']['offen']], ['gezeigt,a2', null, false], 'Klick auf den Link: Karte weg, kein „zu“');
            T::eq($finde($f['antwort3']['karte'], 'bf-satz')[0]['text'] ?? null, 'Danke für deine Antwort.', 'ohne eigenen Satz: ein Dank');
            T::eq([$finde($f['antwort3']['karte'], 'bf-weiter'), $f['antwort3']['fokus']], [[], 'bf-zu'], 'ohne Knopf: kein Link, Fokus auf Schließen');
            T::eq([$ereignisse($f['antwort3Spaeter']), $f['antwort3Spaeter']['karte']], ['gezeigt,a3', null], 'und nach 9 Sekunden ist die Karte von selbst weg');
        },
        'Frage: Schließen und Escape melden „zu“ (nach einer Antwort nicht mehr); danach kommt dieselbe Frage nicht wieder' => static function () use ($holen, $ereignisse, $code, $frage): void {
            T::contains($code($frage), "localStorage.setItem('frage-' + id, '1')", 'der Merker heißt frage-<Nummer> und trägt nur eine 1');
            if (($l = $holen()) === null) { return; }
            $f = $l['frage'];
            foreach (['zu', 'escape'] as $name) {
                T::eq([$ereignisse($f[$name]), $f[$name]['karte'], $f[$name]['offen'], $f[$name]['speicher']], ['gezeigt,zu', null, false, ['frage-7' => '1']], "$name: gemeldet, Karte weg, gemerkt");
            }
            T::eq($ereignisse($f['zuNachAntwort']), 'gezeigt,a1', 'Schließen nach der Antwort zählt nicht als „zu“');
            T::eq($f['antwort1']['speicher'], ['frage-7' => '1'], 'nach der Antwort gemerkt');
            T::eq([$f['schonErledigt']['karte'], $ereignisse($f['schonErledigt'])], [null, ''], 'eine erledigte Frage erscheint nicht und meldet nichts');
            T::eq($ereignisse($f['andereErledigt']), 'gezeigt', 'eine neue Frage (andere Nummer) erscheint wieder');
            T::eq([$ereignisse($f['speicherWirft']), $f['speicherWirft']['fehler']], ['gezeigt,a1', null], 'gesperrter Web-Speicher: die Frage geht trotzdem, ohne Fehler');
        },
        'Frage: weitergeführt wird nur auf die eigene Webseite (#anker oder /pfad), Texte werden gekürzt und nie als HTML gesetzt' => static function () use ($holen, $finde): void {
            if (($l = $holen()) === null) { return; }
            T::eq(count($l['frage']['ziele']), 11, 'Anzahl Ziel-Fälle');
            foreach ($l['frage']['ziele'] as $ziel => $fall) {
                $gut = in_array($ziel, ['#termine', '/ablauf.html', '/a/b.html#c'], true);
                T::eq(count($finde($fall['karte'], 'bf-weiter')), $gut ? 1 : 0, 'Ziel „' . $ziel . '“ ' . ($gut ? 'bekommt einen Link' : 'bekommt keinen Link'));
                T::eq($finde($fall['karte'], 'bf-satz')[0]['text'] ?? null, 'Gut.', 'Ziel „' . $ziel . '“: der Satz steht in jedem Fall');
            }
            $k = $l['frage']['lang']['karte'];
            T::eq([strlen($finde($k, 'bf-frage')[0]['text']), strlen($finde($k, 'bf-satz')[0]['text']), strlen($finde($k, 'bf-weiter')[0]['text'])], [140, 200, 40], 'Frage 140, Satz 200, Knopf 40 Zeichen');
        },
        'Frage: nichts bei Do Not Track, Global Privacy Control, data-frage="aus", fremdem Host, falscher Quelle; kaputte Antworten des Panels zeigen nichts' => static function () use ($holen, $ereignisse): void {
            if (($l = $holen()) === null) { return; }
            $f = $l['frage'];
            T::eq([count($f['aus']), count($f['fremd'])], [7, 5], 'Anzahl der Abschalt- und Fremd-Fälle');
            foreach ($f['aus'] + $f['fremd'] as $name => $fall) {
                T::eq([count($fall['abrufe']), $fall['karte'], count($fall['gesendet'])], [0, null, 0], "„{$name}“: kein Abruf beim Panel, keine Karte, keine Meldung");
            }
            T::eq([count($f['kaputt']), count($f['abruf'])], [7, 3], 'Anzahl der Stör-Fälle');
            foreach ($f['kaputt'] + $f['abruf'] + ['leer' => $f['leer']] as $name => $fall) {
                T::eq([$fall['karte'], $ereignisse($fall), $fall['fehler']], [null, '', null], "„{$name}“: keine Karte, keine Meldung, kein Fehler");
            }
            T::eq([$f['beaconWirft']['karte'] !== null, $f['beaconWirft']['fehler']], [true, null], 'ein Fehler beim Melden stört die Karte nicht');
        },
        'frage.css: feste Karte unten, Farben über --bf-Variablen, Fokusring, Handy-Band, weniger Bewegung, jede Klasse aus frage.js hat eine Regel' => static function () use ($css, $frage, $code): void {
            foreach (['position: fixed', 'bottom:', '--bf-grund', '--bf-text', '--bf-knopf', '--bf-knopf-text', '--bf-linie', ':focus-visible', '@media (max-width: 640px)', 'prefers-reduced-motion: reduce', 'min-height: 2.75rem',
                '.bf-frage[hidden]', '.bf-offen body', '@media print'] as $teil) {
                T::contains($css, $teil, "frage.css: $teil");
            }
            T::ok(!preg_match('/!important|@import|url\(|https?:/', (string) preg_replace('~/\*.*?\*/~s', '', $css)), 'frage.css: !important, @import oder fremde Adresse');
            preg_match_all("/'(bf(?:-[a-z]+)?)'/", $code($frage), $m);
            T::eq(count(array_unique($m[1])), 9, 'Klassen in frage.js: ' . implode(', ', array_unique($m[1])));
            foreach (array_unique($m[1]) as $klasse) {
                T::ok(preg_match('/\.' . preg_quote($klasse, '/') . '(?![a-z-])/', $css) === 1, "frage.css kennt .$klasse nicht");
            }
        },
        'Abschnitte: gemeldet wird einmal beim ersten Verlassen — gesehene Abschnitte, ihre Plätze, der letzte; als Formularfelder' => static function () use ($holen): void {
            if (($l = $holen()) === null) { return; }
            $a = $l['abschnitte'];
            T::eq($a['normal']['gesendet'], [['adresse' => 'https://panel.ssi.at/lp/abschnitte', 'art' => 'URLSearchParams',
                'text' => 'liste=web%3Abeispiel.test&pfad=%2Fangebot.html&gesehen=titel%2Cueber-die-groesse&plaetze=1%2C2&letzter=ueber-die-groesse',
                'felder' => ['liste' => 'web:beispiel.test', 'pfad' => '/angebot.html', 'gesehen' => 'titel,ueber-die-groesse', 'plaetze' => '1,2', 'letzter' => 'ueber-die-groesse']]],
                'pagehide, Verstecken und nochmals pagehide senden genau eine Meldung');
            T::eq([$a['normal']['beobachtet'], $a['normal']['rand']], [3, '-40% 0px -40% 0px'], '„gesehen“ = im mittleren Fünftel des Fensters');
            T::eq($a['zurueck']['gesendet'][0]['felder']['letzter'] ?? null, 'titel', 'wer zurückrollt, steigt dort aus, wo er zuletzt war');
            T::eq($a['zurueck']['gesendet'][0]['felder']['plaetze'] ?? null, '1,2,3', 'gesehen bleibt gesehen');
            T::eq([count($a['nichtsGesehen']['gesendet']), count($a['ohneAbschnitte']['gesendet'])], [0, 0], 'ohne gesehenen Abschnitt keine Meldung');
            T::eq([count($a['beaconWirft']['gesendet']), $a['beaconWirft']['fehler']], [0, null], 'ein Fehler beim Melden wird verschluckt');
        },
        'Abschnitte: Namen aus id, Überschrift oder Platz — klein, a–z 0–9 Bindestrich, höchstens 18 Zeichen, eindeutig; höchstens 16; jedes Feld höchstens 400 Zeichen' => static function () use ($holen): void {
            if (($l = $holen()) === null) { return; }
            $a = $l['abschnitte'];
            T::eq($a['namen']['gesendet'][0]['felder']['gesehen'] ?? null, 'ueber-uns-2,preise-termine-fue,abschnitt-3,abschnitt-4,abschnitt-5,groesse',
                'id mit Umlaut und Leerzeichen, lange Überschrift, ohne beides, nur Striche, doppelter Name, (verschachtelter Abschnitt zählt nicht), Überschrift mit ß');
            T::eq($a['namen']['beobachtet'], 6, 'der Abschnitt in einem anderen Abschnitt wird nicht beobachtet');
            $viele = $a['viele']['gesendet'][0]['felder'] ?? [];
            T::eq([$a['viele']['beobachtet'], count(explode(',', (string) ($viele['gesehen'] ?? ''))), $viele['plaetze'] ?? null], [16, 16, implode(',', range(1, 16))], 'höchstens 16 Abschnitte');
            foreach ($viele as $feld => $wert) {
                T::ok(strlen($wert) <= 400, "Feld $feld ist mit " . strlen($wert) . ' Zeichen zu lang (Firewall: höchstens 400)');
            }
            foreach (explode(',', (string) ($viele['gesehen'] ?? '')) as $name) {
                T::ok(preg_match('/^[a-z0-9][a-z0-9-]{0,17}\z/', $name) === 1, "Name „{$name}“ passt nicht zum Muster des Panels");
            }
            T::eq(strlen((string) ($viele['pfad'] ?? '')), 120, 'der Pfad ist auf 120 Zeichen gekürzt');
        },
        'Abschnitte: nichts bei Do Not Track, Global Privacy Control, data-statistik="aus", fremdem Host, falscher Quelle oder ohne IntersectionObserver' => static function () use ($holen): void {
            if (($l = $holen()) === null) { return; }
            T::eq(count($l['abschnitte']['aus']), 5, 'Anzahl der Abschalt-Fälle');
            foreach ($l['abschnitte']['aus'] + ['fremd' => $l['abschnitte']['fremd']] as $name => $fall) {
                T::eq([$fall['beobachtet'], count($fall['gesendet'])], [0, 0], "„{$name}“: nichts beobachtet, nichts gemeldet");
            }
        },
    ];
})();
