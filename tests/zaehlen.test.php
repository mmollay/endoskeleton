<?php
/**
 * Zählung ohne Anmeldeformular (3.88.0, Martin 14.12.2026: „sehe noch keine Statistik“): Bis 3.87.0 las lp.js Liste und Zähl-Adresse nur aus dem
 * Formular — eine Seite ohne Formular (anmeldung.sichtbar = false, seit 3.85.0) zählte nichts. Jetzt gibt der Rahmen beides am <body> der Seite aus
 * (data-lp-liste, data-lp-zaehlen), sobald der Bau es kennt: die Liste aus dem Baustein „anmeldung“ (auch abgeschaltet), die Adresse aus dem
 * Formularziel des Profils (…/anmelden → …/treffer). lp.js nimmt die Werte des Formulars, sonst die am <body>. Das Verhalten im Browser prüft ci/browser.js.
 *
 *   ZF01 Seite ohne Formular: <body> trägt Liste und Zähl-Adresse
 *   ZF02 Seite mit Formular: dieselben Angaben, das Formular bleibt wie bisher
 *   ZF03 Zähl-Adresse aus dem Formularziel: …/lp/anmelden → …/lp/treffer; ein anderes Ziel ergibt keine
 *   ZF04 Ohne Formularziel oder ohne Liste: keine Angaben (dann zählt die Seite wie bisher nichts)
 *   ZF05 Impressum und Datenschutz tragen die Angaben nie (dort wurde nie gezählt)
 *   ZF06 lp.js liest die Angaben am <body>; Abschalter bleiben; Skill und CHANGELOG nennen es
 */

declare(strict_types=1);

require_once __DIR__ . '/hilfe.php';

use Endo\Lp\Bauer;

$profilMit = static function (callable $aendern): string {
    $p = H::profilKopie();
    $j = json_decode((string) file_get_contents("$p/profil.json"), true);
    file_put_contents("$p/profil.json", json_encode($aendern($j), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $p;
};
/** Bauplan mit Kopfbereich und Anmeldung; $anmeldung überschreibt Felder der Anmeldung (null entfernt eines). */
$plan = static function (array $anmeldung = []): array {
    $s = H::seite();
    $s['bausteine'][1] = array_filter($anmeldung + $s['bausteine'][1], static fn ($w) => $w !== null);
    return $s;
};
/** Baut und gibt [<body …>-Tag der Seite, ganzer Ordner] zurück. */
$bau = static function (array $plan, ?string $profil = null): array {
    $o = H::ordner($plan, null, $profil);
    T::eq(H::texte(H::sperrend(Bauer::bauen($o)->befunde)), '', 'Bau ohne sperrende Befunde');
    preg_match('/<body[^>]*>/', (string) @file_get_contents("$o/index.html"), $m);
    return [$m[0] ?? '', $o];
};

return [
    'ZF01 Seite ohne Formular: <body> trägt Liste und Zähl-Adresse' => static function () use ($plan, $bau): void {
        [$body, $o] = $bau($plan(['sichtbar' => false]));
        $liste = $plan()['bausteine'][1]['liste'];
        T::notContains((string) file_get_contents("$o/index.html"), '<form', 'die Seite hat kein Formular');
        T::contains($body, 'data-lp-liste="' . $liste . '"', 'Liste am <body>');
        T::contains($body, 'data-lp-zaehlen="https://beispiel.invalid/treffer"', 'Zähl-Adresse am <body>');
        T::contains($body, 'class="lp-seite"', 'die Klasse bleibt');
    },
    'ZF02 Seite mit Formular: dieselben Angaben, das Formular bleibt wie bisher' => static function () use ($plan, $bau): void {
        [$body, $o] = $bau($plan());
        $html = (string) file_get_contents("$o/index.html");
        $liste = $plan()['bausteine'][1]['liste'];
        T::contains($body, 'data-lp-liste="' . $liste . '" data-lp-zaehlen="https://beispiel.invalid/treffer"', 'Angaben am <body>');
        T::contains($html, 'action="https://beispiel.invalid/anmelden"', 'Formularziel unverändert');
        T::contains($html, '<input type="hidden" name="liste" value="' . $liste . '">', 'Listenfeld unverändert');
    },
    'ZF03 Zähl-Adresse aus dem Formularziel: …/lp/anmelden → …/lp/treffer; ein anderes Ziel ergibt keine' => static function () use ($plan, $bau, $profilMit): void {
        [$body] = $bau($plan(['sichtbar' => false]), $profilMit(static fn ($j) => ['formularziel' => 'https://beispiel.invalid/lp/anmelden'] + $j));
        T::contains($body, 'data-lp-zaehlen="https://beispiel.invalid/lp/treffer"', '/lp/anmelden → /lp/treffer');
        foreach (['https://beispiel.invalid/formular', 'https://beispiel.invalid/anmelden/', 'https://beispiel.invalid/lp/anmelden.php'] as $ziel) {
            [$body] = $bau($plan(['sichtbar' => false]), $profilMit(static fn ($j) => ['formularziel' => $ziel] + $j));
            T::eq($body, '<body class="lp-seite">', "Ziel „{$ziel}“: keine Zähl-Angaben (lp.js leitet daraus auch keine ab)");
        }
        T::eq(Bauer::zaehlen([['typ' => 'anmeldung', 'liste' => 'a-b']], 'https://beispiel.invalid/lp/anmelden'), ['liste' => 'a-b', 'ziel' => 'https://beispiel.invalid/lp/treffer'], 'zaehlen(): Liste und Ziel');
    },
    'ZF04 Ohne Formularziel oder ohne Liste: keine Angaben (dann zählt die Seite wie bisher nichts)' => static function () use ($plan, $bau, $profilMit): void {
        [$body] = $bau($plan(['sichtbar' => false]), $profilMit(static fn ($j) => ['formularziel' => ''] + $j));
        T::eq($body, '<body class="lp-seite">', 'ohne Formularziel');
        [$body] = $bau($plan(['sichtbar' => false, 'liste' => null]));
        T::eq($body, '<body class="lp-seite">', 'abgeschaltete Anmeldung ohne Liste');
        T::eq(Bauer::zaehlen([['typ' => 'hero', 'liste' => 'a-b']], 'https://beispiel.invalid/anmelden'), null, 'zaehlen(): die Liste kommt nur aus dem Baustein „anmeldung“');
        T::eq(Bauer::zaehlen([['typ' => 'anmeldung', 'liste' => '']], 'https://beispiel.invalid/anmelden'), null, 'zaehlen(): leere Liste');
        T::eq(Bauer::zaehlen([['typ' => 'anmeldung', 'liste' => ['a']]], 'https://beispiel.invalid/anmelden'), null, 'zaehlen(): Liste ist kein Text');
        foreach (['http://beispiel.invalid/anmelden' => 'ohne https', 'https://beispiel.invalid:8443/anmelden' => 'mit Port', 'https://x:y@beispiel.invalid/anmelden' => 'mit Zugangsdaten', 'beispiel.invalid/anmelden' => 'ohne Schema'] as $ziel => $was) {
            T::eq(Bauer::zaehlen([['typ' => 'anmeldung', 'liste' => 'a-b']], $ziel), null, "zaehlen(): Formularziel $was zählt nicht");
        }
    },
    'ZF05 Impressum und Datenschutz tragen die Angaben nie (dort wurde nie gezählt)' => static function () use ($plan, $bau): void {
        foreach ([[], ['sichtbar' => false]] as $anmeldung) {
            [, $o] = $bau($plan($anmeldung));
            foreach (['impressum', 'datenschutz'] as $name) {
                $html = (string) file_get_contents("$o/$name.html");
                T::contains($html, '<body class="lp-seite">', "$name.html: <body> ohne Zusatz");
                T::notContains($html, 'data-lp-liste', "$name.html: keine Liste");
                T::notContains($html, 'data-lp-zaehlen', "$name.html: keine Zähl-Adresse");
            }
        }
    },
    'ZF06 lp.js liest die Angaben am <body>; Abschalter bleiben; Skill und CHANGELOG nennen es' => static function (): void {
        $w = H::wurzel();
        $js = (string) file_get_contents("$w/lp/lp.js");
        foreach (['lpListe', 'lpZaehlen', "navigator.doNotTrack !== '1'", 'navigator.globalPrivacyControl !== true', "lpStatistik !== 'aus'"] as $s) {
            T::contains($js, $s, "lp.js: $s");
        }
        $body = (string) preg_match('/<body[^>]*>/', (string) @file_get_contents("$w/musterbuch/anmeldung--karte--ohne/index.html"), $m) ? $m[0] : '';
        T::contains($body, 'data-lp-zaehlen="https://beispiel.invalid/treffer"', 'Musterbuch „ohne“ neu gebaut (php ci/musterbuch-bauen.php)');
        T::contains((string) file_get_contents("$w/lp/SKILL.md"), 'data-lp-zaehlen', 'lp/SKILL.md nennt die Angabe (php ci/skill-bauen.php)');
        T::contains((string) file_get_contents("$w/CHANGELOG.md"), '## [3.88.0]', 'CHANGELOG hat 3.88.0');
        T::contains((string) file_get_contents("$w/lp/pruefliste.json"), 'tests/zaehlen.test.php', 'Prüfliste nennt den Test');
    },
];
