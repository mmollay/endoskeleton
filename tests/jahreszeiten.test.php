<?php
/**
 * Jahreszeiten für Webseiten (jahreszeiten.js + jahreszeiten.css), seit 3.83.0: Dateien und Einbindungszeile, die Datumsregel mit allen Grenztagen (meteorologisch, nach
 * Wiener Zeit; Schaltjahr), keine Bibliothek, kein Netzwerk, kein Cookie, kein eval, kein Stil im Skript, die Obergrenzen der Teilchen, die Abschalter (Attribut, Adresse,
 * „weniger Bewegung“, Wahl des Besuchers), der Schalter mit Tastatur und aria-pressed, hell UND dunkel, und dass der CHANGELOG jede neue Klasse und Variable nennt.
 * Die Datumsregel läuft in tests/jahreszeiten-lauf.mjs (Node; ohne Node wird nur der Quelltext geprüft), den echten Browser prüft ci/browser-jahreszeiten.js.
 */

declare(strict_types=1);

return (static function (): array {
    $root = dirname(__DIR__);
    $lesen = static fn (string $datei): string => (string) @file_get_contents("$root/$datei");
    $js = $lesen('jahreszeiten.js');
    $css = $lesen('jahreszeiten.css');
    $changelog = $lesen('CHANGELOG.md');
    $code = (string) preg_replace(['~/\*.*?\*/~s', '~(?<!:)//[^\n]*~'], '', $js);   // ohne Kommentare: Wörter wie „Cookie“ stehen im Kopfkommentar
    $abschnitt = static function () use ($changelog): string {   // nur der oberste Versionsabschnitt, der die Jahreszeiten einführt
        $teile = preg_split('/^## \[/m', $changelog);
        foreach ($teile as $teil) {
            if (str_contains($teil, 'jahreszeiten.js')) {
                return $teil;
            }
        }

        return '';
    };

    $lauf = null;
    $holen = static function () use (&$lauf, $root): ?array {
        if ($lauf === null) {
            $node = trim((string) @shell_exec('command -v node 2>/dev/null'));
            $ausgabe = $node === '' ? '' : (string) shell_exec(escapeshellarg($node) . ' ' . escapeshellarg("$root/tests/jahreszeiten-lauf.mjs") . ' 2>&1');
            if ($node === '') {
                fwrite(STDERR, "jahreszeiten.test.php: node fehlt — die Datumsregel wird nicht ausgeführt, nur der Quelltext geprüft.\n");
            }
            $lauf = json_decode($ausgabe, true);
            $lauf = is_array($lauf) ? $lauf : ($node === '' ? [] : ['fehler' => $ausgabe]);
        }
        if ($lauf !== [] && !isset($lauf['faelle'])) {
            T::ok(false, 'tests/jahreszeiten-lauf.mjs lieferte kein Ergebnis: ' . substr((string) ($lauf['fehler'] ?? ''), 0, 300));

            return null;
        }

        return $lauf === [] ? null : $lauf;
    };

    return [
        'jahreszeiten.js und jahreszeiten.css liegen neben frage.js, sind klein und nennen ihre Einbindungszeile' => static function () use ($root, $js, $css): void {
            T::ok(is_file("$root/frage.js"), 'frage.js (Nachbar) fehlt');
            T::ok(strlen($js) > 5000 && strlen($js) < 16000, 'jahreszeiten.js fehlt oder ist mit ' . strlen($js) . ' Byte zu groß (höchstens 16000)');
            T::ok(strlen($css) > 2500 && strlen($css) < 9000, 'jahreszeiten.css fehlt oder ist mit ' . strlen($css) . ' Byte zu groß (höchstens 9000)');
            T::contains($js, '<script src="jahreszeiten.js" defer></script>', 'Einbindungszeile im Kopfkommentar von jahreszeiten.js');
            T::contains($js, 'data-jahreszeit="auto"', 'Steuerung am body im Kopfkommentar');
            T::contains($js, '?jahreszeit=winter', 'Ansehen per Adresse im Kopfkommentar');
        },
        'eigene Funktion mit use strict, keine Bibliothek, kein Netzwerk, kein Cookie, kein eval, kein Stil im Skript, einziger Name nach außen ist EndoJahreszeit' => static function () use ($code, $holen): void {
            T::ok(str_starts_with(trim($code), '(function () {') && str_ends_with(trim($code), '})();'), 'der Code steht nicht in einer sofort ausgeführten Funktion');
            T::contains($code, "'use strict';", 'use strict');
            T::ok(!preg_match('~https?:|//[a-z]~i', $code), 'eine Adresse im Code (kein fremdes Skript, kein Netzwerk)');
            T::ok(!preg_match('/\b(fetch|XMLHttpRequest|sendBeacon|WebSocket|EventSource|importScripts|import\s*\(|require\s*\()/', $code), 'Netzwerk oder Nachladen im Code');
            T::ok(!preg_match('/cookie|sessionStorage|indexedDB|innerHTML|insertAdjacentHTML|document\.write|\beval\b|new Function|setTimeout\(\s*[\'"]/i', $code), 'Cookie, Sitzungsspeicher, HTML aus Text oder eval im Code');
            T::ok(!preg_match('/\.style\b|cssText|setProperty/', $code), 'Stil im Skript (gehört in jahreszeiten.css)');
            T::ok(!str_contains($code, 'Math.random'), 'Math.random: der Zufall ist fest (zufall(saat)), dieselbe Seite sieht immer gleich aus');
            T::contains($code, 'window.EndoJahreszeit = { fuer: jahreszeitFuer }', 'die Datumsregel ist als window.EndoJahreszeit.fuer prüfbar');
            T::eq(preg_match_all('/window\.[A-Za-z]+ = /', $code), 1, 'außer EndoJahreszeit setzt das Skript nichts am Fenster');
            if (($l = $holen()) !== null) {
                T::eq($l['neueGlobale'], [], 'neue globale Variablen');
            }
        },
        'Datumsregel (meteorologisch, Wien): Grenztage 28.2./29.2./1.3., 31.5./1.6., 31.8./1.9., 30.11./1.12. und Mitternacht nach Wiener Zeit' => static function () use ($holen): void {
            if (($l = $holen()) === null) {
                return;
            }
            T::ok($l['vorhanden'], 'window.EndoJahreszeit.fuer fehlt');
            T::ok(count($l['faelle']) >= 29, 'zu wenige Grenzfälle in tests/jahreszeiten-lauf.mjs');
            foreach ($l['faelle'] as $fall) {
                T::eq($fall['ist'], $fall['erwartet'], 'Jahreszeit am ' . $fall['zeit']);
            }
        },
        'vier Jahreszeiten, die Steuerung am body und in der Adresse (auto | fruehling | sommer | herbst | winter | aus), die Wahl im Web-Speicher unter es.jahreszeit' => static function () use ($code): void {
            T::contains($code, "['winter', 'winter', 'fruehling', 'fruehling', 'fruehling', 'sommer', 'sommer', 'sommer', 'herbst', 'herbst', 'herbst', 'winter']", 'Zuordnung der zwölf Monate');
            T::contains($code, "['auto', 'fruehling', 'sommer', 'herbst', 'winter', 'aus']", 'erlaubte Werte');
            T::contains($code, "get('jahreszeit') || body.dataset.jahreszeit || 'auto'", 'Adresse vor Attribut vor Vorgabe auto');
            T::contains($code, "'es.jahreszeit'", 'Schlüssel im Web-Speicher');
            T::contains($code, "timeZone: 'Europe/Vienna'", 'Wiener Zeit');
            T::contains($code, "if (wert === 'aus') { return; }", 'data-jahreszeit="aus" schaltet alles ab, auch den Schalter');
            T::eq(substr_count($code, 'merken('), 1, 'gespeichert wird nur im Klick auf den Schalter (ein einziger Aufruf)');
        },
        'leise: höchstens 90 Teilchen am Rechner, 40 am Handy, höchstens 30 Bilder pro Sekunde, requestAnimationFrame, Ruhe im verdeckten Tab' => static function () use ($code): void {
            T::contains($code, 'MAX = { rechner: 90, handy: 40 }', 'Obergrenzen');
            T::contains($code, 'Math.min(max, Math.round(max * ANTEIL[zeit] * dichte))', 'die Dichte der Seite kann die Obergrenze nie überschreiten');
            T::contains($code, 'if (t - letzte < 30) { return; }', 'höchstens 30 Bilder pro Sekunde');
            T::contains($code, 'requestAnimationFrame(schritt)', 'requestAnimationFrame');
            T::contains($code, 'cancelAnimationFrame', 'Anhalten');
            T::contains($code, "visibilitychange", 'Ruhe im verdeckten Tab');
            T::contains($code, 'Math.min(window.devicePixelRatio || 1, 1.5)', 'Auflösung der Leinwand ist gedeckelt');
            T::ok(!preg_match('/setInterval/', $code), 'setInterval statt requestAnimationFrame');
        },
        'Abschalter: „weniger Bewegung“ und „Daten sparen“ sind still, die Wahl des Besuchers geht vor, ohne Speicher gilt sie bis zum Neuladen' => static function () use ($code): void {
            T::contains($code, "matchMedia('(prefers-reduced-motion: reduce)')", 'prefers-reduced-motion');
            T::contains($code, 'navigator.connection.saveData === true', 'Daten sparen');
            T::contains($code, "return w !== '' ? w === 'an' : !(reduziert.matches ||", 'die gemerkte Wahl geht vor, sonst gilt still bei weniger Bewegung');
            T::contains($code, "reduziert.addEventListener('change', abgleichen)", 'ändert der Besucher die Systemeinstellung, folgt die Ebene');
            T::ok(preg_match('/try \{ var w = localStorage\.getItem\(SCHLUESSEL\);.*catch \(e\) \{\s*\}/s', $code) === 1 && preg_match('/try \{ localStorage\.setItem\(SCHLUESSEL, w\); \} catch \(e\) \{\s*\}/', $code) === 1, 'Lesen und Schreiben des Web-Speichers sind abgesichert (ohne Speicher kein Fehler)');
            T::contains($code, 'gemerkt = w;', 'ohne Web-Speicher gilt die Wahl bis zum Neuladen');
        },
        'Ebene und Schalter: aria-hidden, unsichtbar für Klicks, echter Knopf mit aria-pressed, deutscher Text, sichtbarer Fokus, mindestens 44 px' => static function () use ($code, $css): void {
            T::contains($code, "ebene.setAttribute('aria-hidden', 'true')", 'die Ebene ist für Vorlesehilfen unsichtbar');
            T::contains($code, "schalter.type = 'button'", 'echter Knopf (Tastatur: Tab, Leertaste, Enter)');
            T::contains($code, "schalter.setAttribute('aria-pressed', String(an))", 'aria-pressed folgt dem Zustand');
            T::contains($code, "schalter.append('Bewegung ')", 'deutscher Text, der Name des Knopfs bleibt „Bewegung“');
            T::contains($code, "zustand.setAttribute('aria-hidden', 'true')", 'der Zustandstext doppelt aria-pressed nicht');
            T::ok(preg_match('/\.jz-ebene\s*\{[^}]*pointer-events: none/s', $css) === 1 && preg_match('/\.jz-leinwand\s*\{[^}]*pointer-events: none/s', $css) === 1, 'die Ebene und die Leinwand fangen keine Klicks');
            T::ok(preg_match('/\.jz-ebene\s*\{[^}]*position: fixed/s', $css) === 1, 'die Ebene liegt fest (kein Layout-Sprung)');
            T::contains($css, '.jz-schalter:focus-visible { outline: 2px solid currentColor', 'sichtbarer Fokus');
            T::contains($css, 'min-height: 2.75rem', 'Knopf mindestens 44 px hoch');
            T::contains($css, 'left: var(--jz-schalter-links, 1rem); bottom: var(--jz-schalter-unten, 1rem)', 'Schalter unten links, per Variable verschiebbar');
            T::contains($css, 'z-index: var(--jz-schalter-ebene, 800)', 'der Schalter liegt unter der Frage (900) und dem Cookie-Hinweis der Seite');
            T::contains($css, '@media print { .jz-ebene, .jz-schalter { display: none; } }', 'beim Drucken weg');
            T::contains($css, '@media (prefers-reduced-motion: reduce) { .jz-ebene { transition: none; } }', 'ohne Übergang bei weniger Bewegung');
        },
        'hell und dunkel (data-theme): jede Jahreszeit hat Farben für beide, helle Teilchen haben auf hellem Grund eine Kontur, alles über --jz-Variablen' => static function () use ($css): void {
            foreach (['fruehling', 'sommer', 'herbst', 'winter'] as $z) {
                T::contains($css, '.jz-ebene[data-jz="' . $z . '"] {', "$z: Farben für hellen Grund");
                T::contains($css, '[data-theme="dark"] .jz-ebene[data-jz="' . $z . '"] {', "$z: Farben für dunklen Grund");
                T::contains($css, "var(--jz-$z-rand,", "$z: Kontur über --jz-$z-rand abstimmbar");
            }
            T::ok(preg_match('/data-jz="winter"\]\s*\{[^}]*--jz-winter-rand, rgba\(62, 92, 135/', $css) === 1, 'Winter hell: Flocken mit blaugrauem Glühen (weiß auf hellem Grund wäre unsichtbar)');
            T::ok(preg_match('/data-theme="dark"\] \.jz-ebene\[data-jz="winter"\]\s*\{[^}]*--jz-winter-rand, rgba\(255, 255, 255/', $css) === 1, 'Winter dunkel: weißes Glühen');
            foreach (['--jz-ebene', '--jz-deckkraft', '--jz-dichte', '--jz-tempo', '--jz-schnee', '--jz-schnee-hoehe', '--jz-schnee-deckkraft', '--jz-winter-1', '--jz-fruehling-1', '--jz-sommer-1', '--jz-herbst-1'] as $v) {
                T::contains($css, $v, "Variable $v");
            }
            T::contains($css, '--jz-geladen: 1', 'Merkmal „Stil ist geladen“ (das Skript baut die Ebene erst dann)');
            T::ok(!preg_match('/!important/', $css), '!important in jahreszeiten.css');
            T::ok(!preg_match('/\b(img|a|p|body|html|h[1-6])\s*\{/', $css), 'der Stil trifft nur eigene jz-Klassen, nie ein Element der Seite');
        },
        'der Winter hat weiche, gefüllte Flocken (gestempelt, kein Ring) und liegenden Schnee als reine Zeichnung (Hügel aus Verläufen, keine Bilddatei)' => static function () use ($css, $code): void {
            T::contains($code, 'ctx.drawImage(k.bild, x - k.r, y - k.r, 2 * k.r, 2 * k.r)', 'Flocken werden als weiche Bilder aus Verläufen gestempelt');
            T::contains($code, 'createRadialGradient', 'weicher Kern und Glühen aus radialen Verläufen');
            T::eq(preg_match_all('/radial-gradient\(ellipse/', $css), 6, 'sechs Hügel aus Verläufen');
            T::contains($css, 'height: var(--jz-schnee-hoehe, 8vh)', 'Höhe des liegenden Schnees einstellbar (0 = aus), Vorgabe 8 % der Höhe');
            T::ok(preg_match('/--jz-schnee-deckkraft, (0?\.\d+)\)/', $css, $dk) === 1 && (float) $dk[1] <= 0.5, 'liegender Schnee: Deckkraft höchstens 0,5, damit Inhalt lesbar bleibt');
            T::ok(preg_match('/max-width: 700px\)\s*\{[^}]*::after\s*\{[^}]*--jz-schnee-hoehe, (\d+)vh/', $css, $mh) === 1 && (int) $mh[1] <= 5, 'liegender Schnee am Handy: Höhe höchstens 5vh');
            T::ok(preg_match('/data-jz="winter"\]::after\s*\{[^}]*mask-image: linear-gradient\(to top/s', $css) === 1, 'der liegende Schnee läuft nach oben weich aus (Maske)');
            T::ok(preg_match('/data-jz="winter"\]::after\s*\{[^}]*pointer-events: none/s', $css) === 1, 'der liegende Schnee fängt keine Klicks');
            T::ok(!preg_match('/url\(|data:|\.(png|jpe?g|webp|gif|svg)\b/i', $css . $code), 'Bilddatei in CSS oder Skript');
        },
        'Skript baut die Ebene erst, wenn jahreszeiten.css da ist, und lädt sie von neben dem Skript (mit demselben ?v=)' => static function () use ($code): void {
            T::contains($code, "replace(/jahreszeiten\\.js(\\?[^#]*)?$/, 'jahreszeiten.css\$1')", 'jahreszeiten.css kommt von dort, wo jahreszeiten.js liegt');
            T::contains($code, "stil.addEventListener('load', function () { try { bauen(); }", 'erst nach dem Laden des Stils');
            T::contains($code, "getPropertyValue('--jz-geladen')", 'ist der Stil schon eingebunden, wird er nicht doppelt geladen');
        },
        'Dokumentation: CHANGELOG nennt Dateien, Klassen und Variablen; CLAUDE.md nennt die Einbindungszeile und die Tests' => static function () use ($abschnitt, $lesen, $css, $js): void {
            $a = $abschnitt();
            T::ok($a !== '', 'kein Abschnitt im CHANGELOG nennt jahreszeiten.js');
            T::contains($a, 'jahreszeiten.css', 'CHANGELOG: jahreszeiten.css');
            T::contains($a, '<script src="jahreszeiten.js" defer></script>', 'CHANGELOG: Einbindungszeile');
            // jede Klasse, die das Skript erzeugt oder die CSS stylt, steht im CHANGELOG
            preg_match_all('/\.(jz-[a-z-]+)/', $css, $m);
            preg_match_all("/className = '(jz-[a-z-]+)'/", $js, $n);
            foreach (array_unique(array_merge($m[1], $n[1])) as $klasse) {
                T::contains($a, $klasse, "CHANGELOG nennt die Klasse $klasse");
            }
            // jede Variable zum Abstimmen (die die Seite setzen kann) steht im CHANGELOG
            preg_match_all('/var\((--jz-[a-z0-9-]+)/', $css, $v);
            foreach (array_unique($v[1]) as $var) {
                T::contains($a, $var, "CHANGELOG nennt die Variable $var");
            }
            foreach (['data-jahreszeit', '?jahreszeit=', 'es.jahreszeit', 'jz-an'] as $wort) {
                T::contains($a, $wort, "CHANGELOG nennt $wort");
            }
            $claude = $lesen('CLAUDE.md');
            T::contains($claude, '<script src="jahreszeiten.js" defer></script>', 'CLAUDE.md: Einbindungszeile');
            T::contains($claude, 'tests/jahreszeiten.test.php', 'CLAUDE.md: Test');
            T::contains($claude, 'ci/browser-jahreszeiten.js', 'CLAUDE.md: Browsertest');
        },
        'Kopf der Kommentare: nichts Kundenspezifisches im öffentlichen Repo' => static function () use ($js, $css, $abschnitt): void {
            foreach (['jahreszeiten.js' => $js, 'jahreszeiten.css' => $css, 'CHANGELOG' => $abschnitt()] as $name => $text) {
                T::ok(!preg_match('/survival|dunkel-?retreat|gast auf erden|vespera|ssi\.at|panel\.ssi|mollay/i', $text), "$name nennt einen Kunden oder eine Adresse");
            }
        },
    ];
})();
