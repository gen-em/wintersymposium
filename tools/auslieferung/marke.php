<?php
declare(strict_types=1);

/*
 * Name, Farben und Form des Farbbalkens aus dem privaten Branding-Repo (E-114, AP-38).
 *
 * Hier im Repo stehen neutrale Werte. branding.php setzt beim Ausliefern die echten
 * aus „6 Webseite/marke.json“ ein, und zwar in drei Dateien unter server/:
 * lib/gestaltung_lib.php, public/assets/site.css und public/assets/icons/auswahl.svg.
 *
 *   php tools/auslieferung/marke.php <Ordner „6 Webseite“>
 *
 * sucht im ganzen Repo nach den echten Werten (Prüfung jedes PRs). Die Ausgaben
 * stehen in öffentlichen Logs: Sie nennen nie einen Wert, nur seine Bezeichnung
 * oder Datei und Zeile.
 */

require_once dirname(__DIR__) . '/tests/konventionen.php';

const MARKE_PHP = 'lib/gestaltung_lib.php';
const MARKE_CSS = 'public/assets/site.css';
const MARKE_PFEIL = 'public/assets/icons/auswahl.svg';
/** Bezeichnung in marke.json => Konstante in gestaltung_lib. */
const MARKE_NAMEN = ['name' => 'MARKE_NAME', 'klinik' => 'KLINIK_NAME', 'veranstaltung' => 'VERANSTALTUNG_NAME'];
const MARKE_BREITEN = ['mail', 'mail-handy', 'liste', 'bescheinigung'];

/** Liest marke.json: [Werte, Mängel]. Namen dürfen nur Buchstaben, Ziffern, Leerzeichen und . - & enthalten, weil sie in PHP und SQL landen. */
function marke_lesen(string $datei): array
{
    $w = is_file($datei) ? json_decode((string)file_get_contents($datei), true) : null;
    if (!is_array($w)) {
        return [[], ['marke.json fehlt oder ist kein gültiges JSON']];
    }
    $m = [];
    foreach (array_keys(MARKE_NAMEN) as $n) {
        if (!is_string($w[$n] ?? null) || preg_match('/^[\p{L}\d][\p{L}\d .&-]{1,59}$/u', $w[$n]) !== 1) {
            $m[] = "marke.json: „{$n}“ fehlt oder enthält unerlaubte Zeichen";
        }
    }
    $farben = is_array($w['farben'] ?? null) ? $w['farben'] : [];
    foreach ($farben as $n => $wert) {
        if (!is_string($wert) || preg_match('/^#[0-9A-F]{6}$/', $wert) !== 1) {
            $m[] = "marke.json: Farbe „{$n}“ ist kein Wert wie #12AB34 (Großbuchstaben)";
        }
    }
    $b = is_array($w['balken'] ?? null) ? $w['balken'] : [];
    $teile = is_array($b['abschnitte'] ?? null) ? $b['abschnitte'] : [];
    if ($teile === [] || array_filter($teile, fn($t) => !is_int($t) || $t < 1) !== [] || array_sum($teile) !== 100 || array_diff_key($teile, $farben) !== []) {
        $m[] = 'marke.json: Abschnitte des Balkens brauchen Farben aus „farben“ und ganze Anteile, zusammen 100';
    }
    foreach (['seite', 'seite-gross'] as $n) {
        if (preg_match('/^\d{2,4}px$/', (string)($b['breite'][$n] ?? '')) !== 1) {
            $m[] = "marke.json: Breite „{$n}“ des Balkens fehlt oder ist keine Angabe in px";
        }
    }
    foreach (MARKE_BREITEN as $n) {
        if (!is_int($b['breite'][$n] ?? null) && !is_float($b['breite'][$n] ?? null)) {
            $m[] = "marke.json: Breite „{$n}“ des Balkens fehlt oder ist keine Zahl";
        }
    }
    if (!is_array($w['suchworte'] ?? null) || array_filter($w['suchworte'], fn($s) => !is_string($s) || mb_strlen($s) < 4) !== []) {
        $m[] = 'marke.json: „suchworte“ fehlt oder enthält ein Wort unter vier Zeichen';
    }
    return [$w, $m];
}

/** Ersetzt genau eine Stelle; $neu ist der ganze neue Text. Mangel, wenn es sie nicht genau einmal gibt oder dort schon $neu steht. */
function marke_ersetzen(string &$text, string $muster, string $neu, string $was, array &$maengel): void
{
    $n = preg_match_all($muster, $text, $t);
    if ($n !== 1) {
        $maengel[] = "$was: Stelle $n-mal statt einmal gefunden";
    } elseif ($t[0][0] === $neu) {
        $maengel[] = "$was: Im Repo steht schon der echte Wert";
    } else {
        $text = (string)preg_replace_callback($muster, fn() => $neu, $text);
    }
}

/** Die drei Dateien mit den echten Werten: [[Pfad unter server/ => Inhalt], Mängel]. Schreibt nichts. */
function marke_einbauen(array $w, string $server): array
{
    $m = [];
    $php = (string)file_get_contents("$server/" . MARKE_PHP);
    $css = (string)file_get_contents("$server/" . MARKE_CSS);
    $svg = (string)file_get_contents("$server/" . MARKE_PFEIL);

    foreach (MARKE_NAMEN as $n => $konstante) {
        marke_ersetzen($php, "/^const $konstante = '[^']*';/m", "const $konstante = '{$w[$n]}';", "Name „{$n}“", $m);
    }
    // Weiß und Schwarz sind überall gleich; alle anderen Farben müssen in marke.json stehen
    preg_match('/^const FARBEN = \[(.*?)^\];/ms', $php, $block);
    preg_match_all("/^    '([a-z0-9-]+)' => '#/m", $block[1] ?? '', $t);
    $soll = array_diff($t[1], ['weiss', 'schwarz']);
    foreach (array_merge(array_diff($soll, array_keys($w['farben'])), array_diff(array_keys($w['farben']), $soll)) as $n) {
        $m[] = "Farbe „{$n}“ gibt es nur auf einer Seite (marke.json oder gestaltung_lib)";
    }
    foreach (array_intersect_key($w['farben'], array_flip($soll)) as $n => $wert) {
        marke_ersetzen($php, "/^    '$n' => '#[0-9A-F]{6}'/m", "    '$n' => '$wert'", "Farbe „{$n}“ in gestaltung_lib", $m);
        marke_ersetzen($css, "/^    --$n: #[0-9A-F]{6};/m", "    --$n: $wert;", "Farbe „{$n}“ in site.css", $m);
    }
    marke_ersetzen($svg, '/fill="#[0-9A-F]{6}"/', 'fill="' . ($w['farben']['primaer'] ?? '') . '"', 'Farbe des Pfeils im Auswahlfeld', $m);

    // Farbbalken: BALKEN und BALKEN_BREITE für Seiten, Mails und PDF, dazu Tokens und Abschnitte in site.css
    ['abschnitte' => $teile, 'breite' => $breite] = $w['balken'];
    $liste = fn(array $a) => '[' . implode(', ', array_map(fn($k, $v) => "'$k' => " . json_encode($v), array_keys($a), $a)) . ']';
    marke_ersetzen($php, '/^const BALKEN = \[[^\]]*\];/m', 'const BALKEN = ' . $liste($teile) . ';', 'Abschnitte des Balkens in gestaltung_lib', $m);
    $breiten = array_combine(MARKE_BREITEN, array_map(fn($n) => $breite[$n], MARKE_BREITEN));
    marke_ersetzen($php, '/^const BALKEN_BREITE = \[[^\]]*\];/m', 'const BALKEN_BREITE = ' . $liste($breiten) . ';', 'Breite des Balkens in gestaltung_lib', $m);
    $tokens = "    --balken-breite: {$breite['seite']};\n    --balken-breite-gross: {$breite['seite-gross']};\n";
    $regeln = '';
    foreach (array_keys($teile) as $i => $farbe) {
        $nr = $i + 1;
        $tokens .= "    --balken-$nr: var(--$farbe);\n";
        $regeln .= ".farbbalken span:nth-child($nr) { flex-grow: {$teile[$farbe]}; background: var(--balken-$nr); }\n";
    }
    marke_ersetzen($css, '~/\* Balken \(Anfang\)[^\n]*\n\K.*?(?=    /\* Balken \(Ende\) \*/)~s', $tokens, 'Form des Balkens in site.css', $m);
    marke_ersetzen($css, '~/\* Abschnitte \(Anfang\)[^\n]*\n\K.*?(?=/\* Abschnitte \(Ende\) \*/)~s', $regeln, 'Abschnitte des Balkens in site.css', $m);

    // Regeln des Designs mit den echten Werten: vor allem der Kontrast jeder Schrift auf ihrer Fläche
    if ($m === []) {
        foreach (konv_css((string)preg_replace_callback('~/\*.*?\*/~s', fn($k) => str_repeat("\n", substr_count($k[0], "\n")), $css)) as $regel => $funde) {
            foreach (str_starts_with($regel, 'Kontrast') || $regel === 'nur vorhandene Tokens' ? $funde : [] as $f) {
                $m[] = "$regel: $f";
            }
        }
    }
    return [[MARKE_PHP => $php, MARKE_CSS => $css, MARKE_PFEIL => $svg], $m];
}

/** Echte Werte im Repo suchen: Namen, Suchworte und Farbwerte in Text und Dateinamen. Gibt „Datei:Zeile (Bezeichnung)“ zurück. */
function marke_reste(array $w, string $wurzel): array
{
    $muster = [];
    foreach (array_merge(array_map(fn($n) => $w[$n], array_keys(MARKE_NAMEN)), $w['suchworte']) as $s) {
        $muster[] = str_replace(['\ ', ' '], '[\s_-]?', preg_quote($s, '/'));
    }
    $namen = '/' . implode('|', $muster) . '/iu';
    $werte = [];
    foreach ($w['farben'] as $f) {
        $werte[] = '#?\b' . substr($f, 1) . '\b';
        $werte[] = '\b' . implode('\s*[, ]\s*', array_map(hexdec(...), str_split(substr($f, 1), 2))) . '\b';
    }
    $farben = '/' . implode('|', $werte) . '/i';
    $funde = [];
    foreach (explode("\0", rtrim((string)shell_exec('git -C ' . escapeshellarg($wurzel) . ' ls-files -z'), "\0")) as $datei) {
        if (preg_match($namen, $datei) === 1) {
            $funde[] = 'ein Dateiname';
        }
        $text = is_file("$wurzel/$datei") ? (string)file_get_contents("$wurzel/$datei") : '';
        if (str_contains(substr($text, 0, 8000), "\0")) {
            continue; // Bilder, Schriften
        }
        foreach (explode("\n", $text) as $i => $zeile) {
            foreach (['Name' => $namen, 'Farbe' => $farben] as $art => $re) {
                if (preg_match($re, $zeile) === 1) {
                    $funde[] = "$datei:" . ($i + 1) . " ($art)";
                }
            }
        }
    }
    return $funde;
}

if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    if ($argc !== 2) {
        fwrite(STDERR, "Aufruf: php tools/auslieferung/marke.php <Quelle>\n");
        exit(2);
    }
    [$w, $maengel] = marke_lesen($argv[1] . '/marke.json');
    foreach ($maengel === [] ? marke_reste($w, dirname(__DIR__, 2)) : [] as $f) {
        $maengel[] = "Echter Wert der Marke im öffentlichen Repo: $f";
    }
    foreach ($maengel as $m) {
        echo "::error::$m.\n";
    }
    echo $maengel === [] ? "Keine echten Namen und Farben im Repo.\n" : '';
    exit($maengel === [] ? 0 : 1);
}
