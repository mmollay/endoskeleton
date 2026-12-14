<?php
/**
 * Ein Kundenprofil: profil.json (Firma, Anrede, Logo, Einwilligung, Formularziel, erlaubte Hosts, Sperrliste),
 * profil.css (nur :root mit den Pflicht-Tokens und lokale @font-face), Logo, Rechtstexte, Bildbestand.
 */

declare(strict_types=1);

namespace Endo\Lp;

final class Profil
{
    /** Farb-Tokens, die base.css in den genutzten Klassen und lp.css lesen — alle als Hex. */
    public const FARBEN = ['--primary', '--primary-dark', '--primary-light', '--text-on-primary', '--bg', '--bg-alt',
        '--card-bg', '--border', '--heading', '--text', '--text-muted', '--focus', '--error', '--success', '--lp-akzent'];
    public const SCHRIFTEN = ['--font-body', '--font-heading'];

    private const SCHLUESSEL = ['format', 'name', 'version', 'sprache', 'anrede', 'vorschlag', 'firma', 'logo', 'einwilligung',
        'einwilligung_newsletter', 'einwilligung_pixel', 'formularziel', 'link_hosts', 'sperrliste', 'grenzwoerter'];

    /**
     * Der Wortlaut des freiwilligen Newsletter-Häkchens (3.55.0), wenn das Profil keinen eigenen (`einwilligung_newsletter`) hat; `%s` ist der Name der
     * Marke. Die Pflicht-Einwilligung (`einwilligung`) deckt seit 3.55.0 nur Zugangslink und Erinnerung — das Panel prüft beide Texte über ihre Kurzsumme.
     */
    public const NEWSLETTER_STANDARD = 'Ja, ich möchte zusätzlich Neuigkeiten von %s per E-Mail bekommen. Jederzeit abbestellbar.';
    /**
     * Der Text des Einwilligungsbanners für das Meta-Pixel (3.73.0), wenn das Profil keinen eigenen (`einwilligung_pixel`) hat — je Anrede.
     * Er nennt Meta, den Zweck, die Übermittlung und den Weg zum Widerruf; der Link auf die Datenschutzerklärung steht im Banner dahinter.
     */
    public const PIXEL_STANDARD = [
        'du' => 'Mit deiner Zustimmung setzen wir das Meta-Pixel von Meta Platforms Ireland Ltd. (Facebook, Instagram) ein: Es misst, ob du über eine Anzeige zu uns kommst und dich anmeldest. Dabei werden Cookies gespeichert und Daten wie deine IP-Adresse an Meta übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Deine Wahl kannst du jederzeit unten unter „Cookie-Einstellungen“ ändern.',
        'Sie' => 'Mit Ihrer Zustimmung setzen wir das Meta-Pixel von Meta Platforms Ireland Ltd. (Facebook, Instagram) ein: Es misst, ob Sie über eine Anzeige zu uns kommen und sich anmelden. Dabei werden Cookies gespeichert und Daten wie Ihre IP-Adresse an Meta übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Ihre Wahl können Sie jederzeit unten unter „Cookie-Einstellungen“ ändern.',
    ];
    /** Bannertext nur für Google Analytics 4 (3.87.0, `meta.ga4_id`): misst die Nutzung der Seite, mit oder ohne Formular gleich. */
    public const GA4_STANDARD = [
        'du' => 'Mit deiner Zustimmung setzen wir Google Analytics von Google Ireland Ltd. ein: Es misst, wie du diese Seite nutzt. Dabei werden Cookies gespeichert und Daten wie deine IP-Adresse an Google übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Deine Wahl kannst du jederzeit unten unter „Cookie-Einstellungen“ ändern.',
        'Sie' => 'Mit Ihrer Zustimmung setzen wir Google Analytics von Google Ireland Ltd. ein: Es misst, wie Sie diese Seite nutzen. Dabei werden Cookies gespeichert und Daten wie Ihre IP-Adresse an Google übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Ihre Wahl können Sie jederzeit unten unter „Cookie-Einstellungen“ ändern.',
    ];
    /** Ein Banner für Meta-Pixel und Google Analytics zusammen (3.87.0): eine Wahl gilt für beides. */
    public const BEIDE_STANDARD = [
        'du' => 'Mit deiner Zustimmung setzen wir das Meta-Pixel von Meta Platforms Ireland Ltd. (Facebook, Instagram) und Google Analytics von Google Ireland Ltd. ein: Beide messen, ob du über eine Anzeige zu uns kommst und dich anmeldest und wie du diese Seite nutzt. Dabei werden Cookies gespeichert und Daten wie deine IP-Adresse an Meta und Google übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Deine Wahl kannst du jederzeit unten unter „Cookie-Einstellungen“ ändern.',
        'Sie' => 'Mit Ihrer Zustimmung setzen wir das Meta-Pixel von Meta Platforms Ireland Ltd. (Facebook, Instagram) und Google Analytics von Google Ireland Ltd. ein: Beide messen, ob Sie über eine Anzeige zu uns kommen und sich anmelden und wie Sie diese Seite nutzen. Dabei werden Cookies gespeichert und Daten wie Ihre IP-Adresse an Meta und Google übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Ihre Wahl können Sie jederzeit unten unter „Cookie-Einstellungen“ ändern.',
    ];
    public const BEIDE_OHNE_FORMULAR = [
        'du' => 'Mit deiner Zustimmung setzen wir das Meta-Pixel von Meta Platforms Ireland Ltd. (Facebook, Instagram) und Google Analytics von Google Ireland Ltd. ein: Beide messen, ob du über eine Anzeige zu uns kommst und wie du diese Seite nutzt. Dabei werden Cookies gespeichert und Daten wie deine IP-Adresse an Meta und Google übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Deine Wahl kannst du jederzeit unten unter „Cookie-Einstellungen“ ändern.',
        'Sie' => 'Mit Ihrer Zustimmung setzen wir das Meta-Pixel von Meta Platforms Ireland Ltd. (Facebook, Instagram) und Google Analytics von Google Ireland Ltd. ein: Beide messen, ob Sie über eine Anzeige zu uns kommen und wie Sie diese Seite nutzen. Dabei werden Cookies gespeichert und Daten wie Ihre IP-Adresse an Meta und Google übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Ihre Wahl können Sie jederzeit unten unter „Cookie-Einstellungen“ ändern.',
    ];
    /** Absatz der Datenschutzerklärung zu Google Analytics (3.87.0): nur mit `meta.ga4_id` und nur, wenn das Profil Google Analytics nicht selbst nennt. */
    public const GA4_DATENSCHUTZ = [
        'du' => "## Google Analytics\n\nNur wenn du im Banner zustimmst, lädt diese Seite Google Analytics 4 von Google Ireland Ltd., Gordon House, Barrow Street, Dublin 4, Irland. Es misst, wie die Seite genutzt wird (aufgerufene Seiten, Verweildauer, Gerät, ungefährer Ort), setzt dafür Cookies und übermittelt Daten wie deine IP-Adresse an Google, auch in die USA. Rechtsgrundlage ist deine Einwilligung (Art. 6 Abs. 1 lit. a DSGVO). Deine Wahl kannst du jederzeit über „Cookie-Einstellungen“ unten auf der Seite ändern; danach lädt die Seite Google Analytics nicht mehr.",
        'Sie' => "## Google Analytics\n\nNur wenn Sie im Banner zustimmen, lädt diese Seite Google Analytics 4 von Google Ireland Ltd., Gordon House, Barrow Street, Dublin 4, Irland. Es misst, wie die Seite genutzt wird (aufgerufene Seiten, Verweildauer, Gerät, ungefährer Ort), setzt dafür Cookies und übermittelt Daten wie Ihre IP-Adresse an Google, auch in die USA. Rechtsgrundlage ist Ihre Einwilligung (Art. 6 Abs. 1 lit. a DSGVO). Ihre Wahl können Sie jederzeit über „Cookie-Einstellungen“ unten auf der Seite ändern; danach lädt die Seite Google Analytics nicht mehr.",
    ];
    /** Derselbe Text für eine Seite ohne Anmeldeformular (3.86.0): Das Pixel misst dort nur, ob jemand über eine Anzeige kommt. */
    public const PIXEL_OHNE_FORMULAR = [
        'du' => 'Mit deiner Zustimmung setzen wir das Meta-Pixel von Meta Platforms Ireland Ltd. (Facebook, Instagram) ein: Es misst, ob du über eine Anzeige zu uns kommst. Dabei werden Cookies gespeichert und Daten wie deine IP-Adresse an Meta übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Deine Wahl kannst du jederzeit unten unter „Cookie-Einstellungen“ ändern.',
        'Sie' => 'Mit Ihrer Zustimmung setzen wir das Meta-Pixel von Meta Platforms Ireland Ltd. (Facebook, Instagram) ein: Es misst, ob Sie über eine Anzeige zu uns kommen. Dabei werden Cookies gespeichert und Daten wie Ihre IP-Adresse an Meta übermittelt, auch in die USA. Ohne Zustimmung lädt nichts davon. Ihre Wahl können Sie jederzeit unten unter „Cookie-Einstellungen“ ändern.',
    ];
    /**
     * Der Hinweis statt des Pflicht-Häkchens (3.77.0, Martin 25.11.2026): Bei Single-Opt-In, wenn die Angaben nur für den Vortrag dienen (Zugangslink,
     * Erinnerungen, Dank), steht im Formular dieser Satz mit dem Link zur Datenschutzerklärung. Seine Kurzsumme geht als einwilligung_kurz mit — so hält
     * das Panel fest, welcher Wortlaut galt. Je Anrede; kein eigener Text im Profil (der Zweck ist fest).
     */
    public const HINWEIS_STANDARD = [
        'du' => 'Wir nutzen deine Angaben nur für diesen Vortrag: für den Zugangslink, die Erinnerungen und ein Dankeschön danach.',
        'Sie' => 'Wir nutzen Ihre Angaben nur für diesen Vortrag: für den Zugangslink, die Erinnerungen und ein Dankeschön danach.',
    ];
    private const FIRMA = ['name', 'strasse', 'plz_ort', 'land', 'email', 'telefon', 'uid', 'firmenbuch'];
    private const RECHTSTEXTE = ['impressum' => 'Das Impressum', 'datenschutz' => 'Die Datenschutzerklärung'];
    private const WO = 'Kundenprofil';

    /**
     * @param array<string, string>        $tokens
     * @param array<string, array>         $bilder  datei => Eintrag aus bilder/bilder.json
     */
    private function __construct(
        public readonly string $ordner,
        public readonly array $daten,
        public readonly string $css,
        public readonly array $tokens,
        public readonly array $bilder,
    ) {
    }

    public static function laden(string $ordner): self
    {
        foreach (['profil.json', 'profil.css'] as $f) {
            if (!is_file("$ordner/$f")) {
                throw new \RuntimeException("Profil unvollständig: $f fehlt in $ordner");
            }
        }
        $daten = json_decode((string) file_get_contents("$ordner/profil.json"), true);
        if (!is_array($daten) || array_is_list($daten)) {
            throw new \RuntimeException("profil.json in $ordner ist kein gültiges JSON-Objekt");
        }
        $css = (string) file_get_contents("$ordner/profil.css");
        $tokens = [];
        preg_match_all('/:root\s*\{([^{}]*)\}/', self::ohneKommentare($css), $bloecke);
        foreach ($bloecke[1] as $block) {
            preg_match_all('/(--[a-z0-9-]+)\s*:\s*([^;]+);/i', $block, $m, PREG_SET_ORDER);
            foreach ($m as [, $name, $wert]) {
                $tokens[$name] = trim($wert);
            }
        }
        $bilder = [];
        if (is_file("$ordner/bilder/bilder.json")) {
            $liste = json_decode((string) file_get_contents("$ordner/bilder/bilder.json"), true);
            foreach (is_array($liste) ? $liste : [] as $b) {
                if (is_array($b) && is_string($b['datei'] ?? null)) {
                    $bilder[$b['datei']] = $b;
                }
            }
        }
        return new self($ordner, $daten, $css, $tokens, $bilder);
    }

    /** Bild aus dem Bestand (nur wenn die Datei da ist). */
    public function bild(string $datei): ?array
    {
        return isset($this->bilder[$datei]) && is_file("$this->ordner/bilder/$datei") ? $this->bilder[$datei] : null;
    }

    public function rechtstext(string $name): string
    {
        $f = "$this->ordner/rechtliches/$name.txt";
        return is_file($f) ? (string) file_get_contents($f) : '';
    }

    /** @return list<string> */
    public function hosts(): array
    {
        return array_values(array_map('strtolower', array_filter((array) ($this->daten['link_hosts'] ?? []), 'is_string')));
    }

    public function sprache(): string
    {
        return (string) ($this->daten['sprache'] ?? 'de-AT');
    }

    /** @return list<Befund> */
    public function pruefen(): array
    {
        return array_merge($this->pruefeJson(), $this->pruefeCss(), $this->pruefeBilder(), $this->pruefeRechtstexte());
    }

    /** @return list<Befund> */
    private function pruefeJson(): array
    {
        $d = $this->daten;
        $f = [];
        $fehler = static function (string $pfad, string $technik, string $kunde) use (&$f): void {
            $f[] = Befund::sperrend("profil.$pfad", $technik, self::WO . ": $kunde");
        };
        foreach (array_diff(array_keys($d), self::SCHLUESSEL) as $s) {
            $fehler((string) $s, "unbekannter Schlüssel $s in profil.json", "Die Angabe „{$s}“ ist unbekannt.");
        }
        if (($d['format'] ?? null) !== 1) {
            $fehler('format', 'format muss 1 sein', 'Das Profilformat wird nicht unterstützt.');
        }
        if (!is_string($d['name'] ?? null) || !preg_match('/^[\p{L}0-9][\p{L}0-9 ._-]{0,59}$/u', $d['name'])) {
            $fehler('name', 'name fehlt oder enthält Sonderzeichen (nur Buchstaben, Ziffern, Leerzeichen, . _ -)', 'Der Profilname fehlt oder enthält Sonderzeichen.');
        }
        if (!is_string($d['version'] ?? null) || !preg_match('/^\d+\.\d+\.\d+$/', $d['version'])) {
            $fehler('version', 'version muss X.Y.Z sein', 'Die Profilversion fehlt oder hat die falsche Form.');
        }
        if (!in_array($d['sprache'] ?? null, ['de-AT', 'de-DE'], true)) {
            $fehler('sprache', 'sprache muss de-AT oder de-DE sein', 'Die Sprache fehlt.');
        }
        if (!in_array($d['anrede'] ?? null, ['du', 'Sie'], true)) {
            $fehler('anrede', 'anrede muss du oder Sie sein', 'Die Anrede muss „du“ oder „Sie“ sein.');
        }
        if (isset($d['vorschlag']) && !is_bool($d['vorschlag'])) {
            $fehler('vorschlag', 'vorschlag muss true/false sein', 'Die Kennzeichnung „Vorschlag“ hat die falsche Form.');
        }
        $firma = is_array($d['firma'] ?? null) ? $d['firma'] : [];
        foreach (array_diff(array_keys($firma), self::FIRMA) as $s) {
            $fehler("firma.$s", "unbekannter Schlüssel firma.$s", "Die Firmenangabe „{$s}“ ist unbekannt.");
        }
        foreach (['name' => 'Firmenname', 'strasse' => 'Straße', 'plz_ort' => 'PLZ und Ort', 'email' => 'E-Mail-Adresse'] as $s => $label) {
            if (!self::text($firma[$s] ?? null)) {
                $fehler("firma.$s", "firma.$s fehlt", "$label der Firma fehlt.");
            }
        }
        if (self::text($firma['email'] ?? null) && filter_var($firma['email'], FILTER_VALIDATE_EMAIL) === false) {
            $fehler('firma.email', 'firma.email ist keine E-Mail-Adresse', 'Die E-Mail-Adresse der Firma ist ungültig.');
        }
        $logo = is_array($d['logo'] ?? null) ? $d['logo'] : [];
        if (!is_string($logo['datei'] ?? null) || !preg_match('/^logo\.(svg|png|webp)$/', $logo['datei']) || !is_file("$this->ordner/{$logo['datei']}")) {
            $fehler('logo.datei', 'logo.datei muss logo.svg|png|webp sein und existieren', 'Das Logo fehlt.');
        } elseif (str_ends_with($logo['datei'], '.svg')) {
            // Ein SVG wird auch direkt aufgerufen (es/logo.svg) — dann liefe ein Skript darin auf der Seiten-Domain.
            $svg = (string) file_get_contents("$this->ordner/{$logo['datei']}");
            if (preg_match('/<script|<foreignObject|<!ENTITY|<\?xml-stylesheet|\son[a-z]+\s*=|(xlink:)?href\s*=\s*["\'](?!#)/i', $svg)) {
                $fehler('logo.datei', 'logo.svg enthält Skript, Ereignis-Attribut, fremden Verweis oder Entität', 'Das Logo enthält unzulässige Bestandteile.');
            }
        } elseif (!in_array(@getimagesize("$this->ordner/{$logo['datei']}")[2] ?? null, [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $fehler('logo.datei', 'logo.datei ist kein lesbares PNG/WebP', 'Das Logo ist beschädigt.');
        }
        if (!self::text($logo['alt'] ?? null)) {
            $fehler('logo.alt', 'logo.alt fehlt', 'Der Alternativtext zum Logo fehlt.');
        }
        foreach (['breite', 'hoehe'] as $s) {
            if (!is_int($logo[$s] ?? null) || $logo[$s] < 1 || $logo[$s] > 2000) {
                $fehler("logo.$s", "logo.$s muss eine Zahl von 1 bis 2000 sein", 'Die Maße des Logos fehlen.');
            }
        }
        if (!self::text($d['einwilligung'] ?? null) || mb_strlen($d['einwilligung']) < 20 || mb_strlen($d['einwilligung']) > 600) {
            $fehler('einwilligung', 'einwilligung muss 20–600 Zeichen haben', 'Der Einwilligungstext für das Formular fehlt oder ist zu lang.');
        }
        if (array_key_exists('einwilligung_newsletter', $d)
            && (!self::text($d['einwilligung_newsletter']) || mb_strlen($d['einwilligung_newsletter']) < 20 || mb_strlen($d['einwilligung_newsletter']) > 600)) {
            $fehler('einwilligung_newsletter', 'einwilligung_newsletter muss fehlen oder 20–600 Zeichen haben', 'Der Text des Newsletter-Häkchens ist leer oder zu lang.');
        }
        if (array_key_exists('einwilligung_pixel', $d)
            && (!self::text($d['einwilligung_pixel']) || mb_strlen(trim($d['einwilligung_pixel'])) < 20 || mb_strlen($d['einwilligung_pixel']) > 600)) {
            $fehler('einwilligung_pixel', 'einwilligung_pixel muss fehlen oder 20–600 Zeichen haben', 'Der Text des Einwilligungsbanners (Meta-Pixel) ist leer oder zu lang.');
        }
        $ziel = $d['formularziel'] ?? null;
        if (!is_string($ziel) || ($ziel !== '' && !Text::https($ziel, $this->hosts()))) {
            $fehler('formularziel', 'formularziel muss leer oder https auf einen Host aus link_hosts sein (ohne Benutzer, ohne Port)', 'Das Formularziel muss leer oder eine sichere Adresse (https) auf einer freigegebenen Website sein.');
        }
        if (!is_array($d['link_hosts'] ?? null) || !array_is_list($d['link_hosts'])) {
            $fehler('link_hosts', 'link_hosts muss eine Liste sein', 'Die Liste erlaubter Link-Adressen fehlt.');
        } else {
            foreach ($d['link_hosts'] as $i => $h) {
                if (!is_string($h) || !preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $h)) {
                    $fehler("link_hosts.$i", 'link_hosts: nur Hostnamen in Kleinbuchstaben, ohne https://', 'Eine erlaubte Link-Adresse hat die falsche Form.');
                }
            }
        }
        foreach (['sperrliste' => 'Sperrliste', 'grenzwoerter' => 'Liste der Grenzwörter'] as $s => $label) {
            if (!is_array($d[$s] ?? null) || !array_is_list($d[$s]) || array_filter($d[$s], static fn ($w) => !self::text($w))) {
                $fehler($s, "$s muss eine Liste von Texten sein", "Die $label hat die falsche Form.");
            }
        }
        return $f;
    }

    /** @return list<Befund> */
    private function pruefeCss(): array
    {
        $f = [];
        $fehler = static function (string $technik, string $kunde) use (&$f): void {
            $f[] = Befund::sperrend('profil.css', $technik, self::WO . ": $kunde");
        };
        // Streng, damit nichts an den Prüfungen vorbei in den Browser kommt: kein Backslash (Escapes wie u\72l),
        // keine Kommentarzeichen in Texten (sonst verstecken sie Regeln vor der Kommentar-Entfernung).
        if (str_contains($this->css, '\\')) {
            $fehler('Backslash im CSS (Escape) nicht erlaubt', 'Die Profilgestaltung enthält unzulässige Zeichen.');
            return $f;
        }
        if (preg_match('/(["\'])[^"\']*(\/\*|\*\/)[^"\']*\1/', $this->css)) {
            $fehler('Kommentarzeichen innerhalb eines Textes nicht erlaubt', 'Die Profilgestaltung enthält unzulässige Zeichen.');
            return $f;
        }
        $css = self::ohneKommentare($this->css);
        if (stripos($css, '@import') !== false) {
            $fehler('@import ist nicht erlaubt', 'Die Profilgestaltung darf keine fremden Dateien laden.');
            $css = (string) preg_replace('/@import[^;]*;?/i', '', $css);   // nur einmal melden
        }
        $rest = trim((string) preg_replace(['/:root\s*\{[^{}]*\}/', '/@font-face\s*\{[^{}]*\}/i'], '', $css));
        if ($rest !== '') {
            $fehler('nur :root und @font-face erlaubt, gefunden: ' . mb_substr($rest, 0, 60), 'Die Profilgestaltung enthält mehr als Farben und Schriften.');
        }
        // Jedes url( muss genau url(schrift/<name>.woff2) sein, wahlweise in Anführungszeichen.
        $gueltig = preg_match_all('/url\(\s*([\'"]?)(schrift\/[a-z0-9_-]+(\.[a-z0-9_-]+)*\.woff2)\1\s*\)/i', $css, $urls);
        if (substr_count(strtolower($css), 'url(') !== $gueltig) {
            $fehler('url() nicht erlaubt — nur url(schrift/<name>.woff2)', 'Schriften müssen im Profil liegen (keine fremden Adressen).');
        }
        foreach ($urls[2] as $u) {
            if (!is_file("$this->ordner/$u")) {
                $fehler("Schriftdatei $u fehlt", 'Eine Schriftdatei fehlt.');
            }
        }
        foreach (array_merge(self::FARBEN, self::SCHRIFTEN) as $t) {
            if (!isset($this->tokens[$t]) || $this->tokens[$t] === '') {
                $fehler("Pflicht-Token $t fehlt", "Die Angabe $t fehlt.");
            } elseif (in_array($t, self::FARBEN, true) && Kontrast::hex($this->tokens[$t]) === null) {
                $fehler("Token $t ist keine Hex-Farbe: {$this->tokens[$t]}", "Die Farbe $t muss als #rrggbb angegeben sein.");
            }
        }
        return $f;
    }

    /** @return list<Befund> */
    private function pruefeBilder(): array
    {
        $f = [];
        foreach ($this->bilder as $datei => $b) {
            if (!preg_match('/^[a-z0-9][a-z0-9_-]*(\.[a-z0-9_-]+)*\.webp$/', $datei) || !is_file("$this->ordner/bilder/$datei")) {
                $f[] = Befund::sperrend("profil.bilder.$datei", "Bild $datei fehlt oder ist kein WebP mit einfachem Namen", self::WO . ": Das Bild „{$datei}“ fehlt.");
            } elseif ((@getimagesize("$this->ordner/bilder/$datei")[2] ?? null) !== IMAGETYPE_WEBP) {
                $f[] = Befund::sperrend("profil.bilder.$datei", "Bild $datei ist kein lesbares WebP", self::WO . ": Das Bild „{$datei}“ ist beschädigt.");
            }
            if (!self::text($b['alt'] ?? null)) {
                $f[] = Befund::sperrend("profil.bilder.$datei.alt", "Alt-Text zu $datei fehlt", self::WO . ": Zum Bild „{$datei}“ fehlt die Beschreibung (Alternativtext).");
            }
        }
        return $f;
    }

    /** @return list<Befund> */
    private function pruefeRechtstexte(): array
    {
        $f = [];
        foreach (self::RECHTSTEXTE as $name => $label) {
            if (!is_file("$this->ordner/rechtliches/$name.txt") || trim((string) file_get_contents("$this->ordner/rechtliches/$name.txt")) === '') {
                $f[] = Befund::sperrend("profil.rechtliches.$name", "rechtliches/$name.txt fehlt oder ist leer", self::WO . ": $label fehlt.");
            }
        }
        return $f;
    }

    private static function text(mixed $w): bool
    {
        return is_string($w) && trim($w) !== '';
    }

    /**
     * Der Wortlaut des freiwilligen Newsletter-Häkchens: `einwilligung_newsletter` des Profils, sonst NEWSLETTER_STANDARD mit dem Namen der Marke.
     * Immer getrimmt — die Kurzsumme (versteckt im Formular, geprüft im Panel) hängt an genau diesen Zeichen.
     *
     * @param array<string, mixed> $daten profil.json
     */
    public static function newsletterText(array $daten): string
    {
        $eigen = $daten['einwilligung_newsletter'] ?? null;
        if (self::text($eigen)) {
            return trim($eigen);
        }
        $name = trim((string) ($daten['name'] ?? ''));
        return sprintf(self::NEWSLETTER_STANDARD, $name !== '' ? $name : 'uns');
    }

    /**
     * Der Text des Einwilligungsbanners (3.73.0): `einwilligung_pixel` des Profils, sonst PIXEL_STANDARD in der Anrede des Profils — oder in $anrede
     * (3.86.0, `meta.anrede` der Seite); ohne Anmeldeformular ($formular false, 3.86.0) PIXEL_OHNE_FORMULAR. Mit Google Analytics (3.87.0, $google)
     * GA4_STANDARD, mit beidem BEIDE_STANDARD bzw. BEIDE_OHNE_FORMULAR — ein eigener Text muss dann Google nennen (Pruefer::einwilligung).
     *
     * @param array<string, mixed> $daten profil.json
     */
    public static function pixelText(array $daten, ?string $anrede = null, bool $formular = true, bool $meta = true, bool $google = false): string
    {
        $eigen = $daten['einwilligung_pixel'] ?? null;
        $texte = match (true) {
            $meta && $google => $formular ? self::BEIDE_STANDARD : self::BEIDE_OHNE_FORMULAR,
            $google => self::GA4_STANDARD,
            default => $formular ? self::PIXEL_STANDARD : self::PIXEL_OHNE_FORMULAR,
        };
        return self::text($eigen) ? trim($eigen) : $texte[self::anredeVon($daten, $anrede)];
    }

    /**
     * Die Datenschutzerklärung mit Google Analytics (3.87.0): hängt GA4_DATENSCHUTZ an, außer das Profil nennt „Google Analytics“ schon selbst.
     *
     * @param array<string, mixed> $daten profil.json
     */
    public static function datenschutzMitGa4(string $text, array $daten, ?string $anrede = null): string
    {
        if (preg_match('/(?<![\p{L}\p{N}])Google[-\s]+Analytics(?![\p{L}\p{N}])/iu', $text) === 1) {
            return $text;
        }
        return rtrim($text) . "\n\n" . self::GA4_DATENSCHUTZ[self::anredeVon($daten, $anrede)] . "\n";
    }

    /** @param array<string, mixed> $daten */
    private static function anredeVon(array $daten, ?string $anrede): string
    {
        return ($anrede ?? $daten['anrede'] ?? 'du') === 'Sie' ? 'Sie' : 'du';
    }

    /**
     * Der Hinweis statt des Pflicht-Häkchens (3.77.0): HINWEIS_STANDARD in der Anrede des Profils.
     *
     * @param array<string, mixed> $daten profil.json
     */
    public static function hinweisText(array $daten): string
    {
        return self::HINWEIS_STANDARD[($daten['anrede'] ?? 'du') === 'Sie' ? 'Sie' : 'du'];
    }

    private static function ohneKommentare(string $css): string
    {
        return (string) preg_replace('#/\*.*?\*/#s', '', $css);
    }
}
