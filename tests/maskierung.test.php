<?php
/**
 * Jedes Textfeld jedes Bausteins (aus dem Katalog abgeleitet, auch optionale Felder, in jeder Variante) wird mit
 * Angriffstext gefüllt: Er darf nie roh im gebauten HTML oder JSON-LD ankommen.
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;
use Endo\Lp\Katalog;

const ANGRIFF = '<script>alert(1)</script>"onmouseover=x';
/** Für Felder, die kürzer sein müssen als ANGRIFF (3.71.0: Zahl im Zahlenband, Betrag im Preis): ein kurzer, ebenso gefährlicher Text. */
const ANGRIFF_KURZ = '<i>"x</i>&';

$k = Katalog::laden();

/** Füllt jedes zeile-/absatz-Feld (auch fehlende, optionale) und jeden Knopftext mit ANGRIFF, Listen eintragsweise; Felder, die nur eine andere Variante kennt (nur_bei) oder die ein anderes Feld voraussetzen, das im Beispiel nicht so steht (nur_wenn, 3.81.0: Knopf nach dem Video — dessen Maskierung prüft tests/videostart.test.php), bleiben leer. */
$vergiften = static function (array $b, array $felder) use (&$vergiften): array {
    foreach ($felder as $name => $def) {
        if (isset($def['nur_bei'], $b['variante']) && !in_array($b['variante'], $def['nur_bei'], true)) {
            continue;
        }
        if ($def['typ'] === 'knopf' && array_filter($def['nur_wenn'] ?? [], static fn ($soll, $f) => ($b[$f] ?? $felder[$f]['standard'] ?? null) !== $soll, ARRAY_FILTER_USE_BOTH) !== []) {
            continue;
        }
        if (in_array($def['typ'], ['zeile', 'absatz'], true)) {
            $b[$name] = isset($def['max']) && $def['max'] < mb_strlen(ANGRIFF) ? ANGRIFF_KURZ : ANGRIFF;
        } elseif ($def['typ'] === 'knopf') {
            $b[$name] = ['text' => ANGRIFF, 'ziel' => '#anmeldung'];
        } elseif ($def['typ'] === 'liste' && isset($b[$name])) {
            foreach ($b[$name] as $i => $x) {
                $b[$name][$i] = is_string($def['eintrag']['typ'] ?? null) ? ANGRIFF : $vergiften($x, $def['eintrag']);
            }
        }
    }
    return $b;
};

$tests = [];
foreach ($k->bausteine as $typ => $e) {
    foreach ($e['varianten'] as $variante) {
        $tests["$typ--$variante: kein Angriffstext roh im HTML"] = static function () use ($typ, $variante, $e, $vergiften): void {
            $gift = $vergiften(['variante' => $variante] + $e['beispiel'], $e['felder']);
            // Ein Bild, das erst die Variante verlangt (person--bild-links), bringt das Beispiel nicht mit: aus dem Bestand.
            foreach ($e['felder'] as $name => $def) {
                if ($def['typ'] === 'bild' && !isset($gift[$name]) && in_array($variante, $def['pflicht_bei'] ?? [], true)) {
                    $gift[$name] = ['datei' => 'bestand/beispiel-vortrag.webp'];
                }
            }
            $s = H::seite(in_array($typ, ['hero', 'anmeldung'], true) ? [] : [$gift], ['titel' => ANGRIFF, 'beschreibung' => ANGRIFF]);
            if ($typ === 'hero') { $s['bausteine'][0] = $gift; }
            if ($typ === 'anmeldung') { $s['bausteine'][1] = $gift; }
            $o = H::ordner($s);
            H::bewegungen($o, $s);
            $erg = Bauer::bauen($o);
            T::eq(H::texte($erg->befunde), '', 'Bau ohne Befunde');
            $h = (string) @file_get_contents("$o/index.html");
            T::ok($h !== '', 'Seite gebaut');
            T::ok(substr_count($h, ANGRIFF) === 0, 'Angriffstext nie roh');
            T::ok(substr_count($h, ANGRIFF_KURZ) === 0, 'kurzer Angriffstext nie roh');
            T::notContains($h, '<script>alert', 'kein eingeschleustes Skript');
            T::notContains($h, '"onmouseover', 'kein eingeschleustes Attribut');
            T::eq(substr_count($h, '<script'), substr_count($h, '</script>'), 'jedes Skript sauber geschlossen');
            // Jedes befüllte Textfeld, das die Variante zeigt, kommt maskiert an (mindestens Titel + Meta).
            T::ok(substr_count($h, '&lt;script&gt;alert(1)&lt;/script&gt;') >= 2, 'Text kommt maskiert an');
        };
    }
}
return $tests;
