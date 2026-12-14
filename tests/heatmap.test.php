<?php
/**
 * Heatmap (3.89.0, Martin 14.12.2026: „Können wir auch eine Heatmap einbauen? … so wie wir es schon haben“): lp.js schickt beim ersten Verlassen der
 * Seite EINMAL eine Nachricht „heatmap“ an dieselbe Zähl-Adresse — dasselbe Format wie das Heatmap-Skript der SSI-Webseiten (Vertrag v2):
 * pfad, breite, tiefe (auf 5 % gerundet), k = höchstens 30 Klicks [x % der Breite, y ‰ der Seitenhöhe, Index in e oder -1], e = höchstens 12
 * Elementnamen (data-heatmap, id oder Text eines Links/Knopfs; nie Eingabefelder). Dieselben Abschalter wie die Statistik (Do Not Track,
 * Global Privacy Control, data-lp-statistik="aus"), keine Cookies, kein Web-Speicher. Das Verhalten im Browser prüft ci/browser.js.
 *
 *   HM01 lp.js kennt die Nachricht und ihre Grenzen (30 Klicks, 12 Namen, 40 Zeichen, 2000 Byte, Tiefe in 5-%-Schritten)
 *   HM02 Eingabefelder bekommen nie einen Namen (kein Inhalt, keine Feldnamen); nur die Klick-Position zählt
 *   HM03 Die Heatmap steht im Statistik-Block: dieselben Abschalter, dieselbe Adresse, kein Cookie, kein Web-Speicher
 *   HM04 Die Seitenhöhe wird beim Verlassen nur einmal gelesen (geteilt mit „verlassen“)
 *   HM05 Skill, Prüfliste und CHANGELOG nennen es
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

$js = static fn (): string => (string) file_get_contents(H::wurzel() . '/lp/lp.js');
/** Der Statistik-Block von lp.js (ab „// Statistik (3.56.0)“ bis zum Ende). */
$block = static function () use ($js): string {
    $s = $js();
    $i = strpos($s, '// Statistik (3.56.0)');
    return $i === false ? '' : substr($s, $i);
};

return [
    'HM01 lp.js kennt die Nachricht und ihre Grenzen' => static function () use ($block): void {
        $b = $block();
        foreach (["art: 'heatmap'", 'klicks.length >= 30', 'namen.length < 12', '.slice(0, 40)', '> 2000', '* 20) * 5', 'Math.min(99,', 'Math.min(999,', 'k: klicks', 'e: namen'] as $s) {
            T::contains($b, $s, "lp.js: $s");
        }
    },
    'HM02 Eingabefelder bekommen nie einen Namen' => static function () use ($block): void {
        $b = $block();
        T::contains($b, "tag === 'input' || tag === 'select' || tag === 'textarea'", 'lp.js: Eingabefelder ohne Namen');
    },
    'HM03 im Statistik-Block, dieselben Abschalter, kein Speicher' => static function () use ($block, $js): void {
        $b = $block();
        T::contains($b, "art: 'heatmap'", 'Heatmap im Statistik-Block');
        foreach (["navigator.doNotTrack !== '1'", 'navigator.globalPrivacyControl !== true', "lpStatistik !== 'aus'"] as $s) {
            T::contains($b, $s, "Abschalter: $s");
        }
        T::eq(preg_match('/document\.cookie|localStorage|sessionStorage/', $b), 0, 'kein Cookie, kein Web-Speicher im Statistik-Block');
        T::eq(substr_count($js(), "art: 'heatmap'"), 1, 'genau eine Stelle sendet die Heatmap');
    },
    'HM04 Seitenhöhe beim Verlassen nur einmal gelesen' => static function () use ($block): void {
        $b = $block();
        $gehen = (string) preg_match('/var gehen = function \(\) \{(.*?)\n      \};/s', $b, $m) ? $m[1] : '';
        T::eq($gehen !== '', true, 'gehen() gefunden');
        T::eq(substr_count($gehen, 'scrollHeight'), 1, 'gehen() liest scrollHeight genau einmal');
        T::contains($gehen, 'heatmap(', 'gehen() schickt die Heatmap mit');
    },
    'HM05 Skill, Prüfliste und CHANGELOG nennen es' => static function (): void {
        $w = H::wurzel();
        T::contains((string) file_get_contents("$w/lp/skill-kopf.md"), 'Heatmap (3.89.0)', 'skill-kopf.md nennt die Heatmap');
        T::contains((string) file_get_contents("$w/lp/SKILL.md"), 'Heatmap (3.89.0)', 'lp/SKILL.md neu gebaut (php ci/skill-bauen.php)');
        T::contains((string) file_get_contents("$w/lp/pruefliste.json"), 'tests/heatmap.test.php', 'Prüfliste nennt den Test');
        T::contains((string) file_get_contents("$w/CHANGELOG.md"), '## [3.89.0]', 'CHANGELOG hat 3.89.0');
    },
];
