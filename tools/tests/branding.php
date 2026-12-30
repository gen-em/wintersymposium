<?php
declare(strict_types=1);

/* Geschützte Dateien, Name, Farben und Farbbalken aus dem Branding-Repo (E-113, E-114): prüft tools/auslieferung/branding.php und marke.php, ohne Datenbank. */

require dirname(__DIR__) . '/auslieferung/branding.php';

function branding_pruefen(string $wurzel, string $tmp): void
{
    $public = $wurzel . '/server/public';
    $liste = branding_liste();
    $falsch = array_filter($liste, fn($d, $p) => branding_mangel("$public/$p", $d['masse']) !== null, ARRAY_FILTER_USE_BOTH);
    pruefe($falsch === [], 'jede Datei der Liste liegt mit richtigen Maßen im Repo ' . implode(', ', array_keys($falsch)));
    $echt = array_keys(array_filter($liste, fn($d, $p) => $d['platzhalter'] !== null && sha1_file("$public/$p") !== $d['platzhalter'], ARRAY_FILTER_USE_BOTH));
    pruefe($echt === [], 'wo ein Platzhalter vorgesehen ist, liegt nichts anderes; echte Dateien gehören ins Branding-Repo ' . implode(', ', $echt));
    $ordner = array_map(fn($d) => substr($d, strlen($public) + 1), array_filter(glob($public . '/assets/bilder/*'), fn($d) => basename($d) !== 'LIZENZ.txt'));
    pruefe(array_diff($ordner, array_keys($liste)) === [], 'jedes Bild in assets/bilder/ steht auf der Liste');

    // Quelle und Ziel nachstellen: Die Quelle hat eigene Dateien (ein Byte mehr als hier), im Ziel steht überall „alt“
    [$quelle, $ziel, $server] = [$tmp . '/branding', $tmp . '/server/public', $tmp . '/server'];
    $marke = branding_testmarke();
    $texte = [MARKE_PHP, MARKE_CSS, MARKE_PFEIL];
    $frisch = function () use ($liste, $public, $quelle, $ziel, $server, $marke, $texte): void {
        foreach (array_keys($liste) as $p) {
            foreach ([$quelle, $ziel] as $o) {
                is_dir(dirname("$o/$p")) || mkdir(dirname("$o/$p"), 0700, true);
            }
            file_put_contents("$quelle/$p", file_get_contents("$public/$p") . "\n");
            file_put_contents("$ziel/$p", 'alt');
        }
        foreach ($texte as $t) {
            is_dir(dirname("$server/$t")) || mkdir(dirname("$server/$t"), 0700, true);
            copy(dirname($public) . "/$t", "$server/$t");
        }
        file_put_contents("$quelle/marke.json", json_encode($marke));
    };
    $unberuehrt = fn(): bool => array_filter(array_keys($liste), fn($p) => file_get_contents("$ziel/$p") !== 'alt') === []
        && array_filter($texte, fn($t) => sha1_file("$server/$t") !== sha1_file(dirname($public) . "/$t")) === [];

    $frisch();
    file_put_contents("$quelle/README.md", 'intern');
    pruefe(branding_einsetzen($quelle, $ziel) === [] && array_filter(array_keys($liste), fn($p) => sha1_file("$quelle/$p") !== sha1_file("$ziel/$p")) === []
        && !is_file("$ziel/README.md"), 'eingesetzt wird genau die Liste, die README bleibt draußen');

    // Werte der Marke: in PHP, CSS und Symbol angekommen, sonst nichts verändert
    [$p, $c, $s] = array_map(fn($t) => (string)file_get_contents("$server/$t"), $texte);
    $werte = json_decode((string)shell_exec('php -r ' . escapeshellarg('require $argv[1]; echo json_encode([MARKE_NAME, KLINIK_NAME, VERANSTALTUNG_NAME, FARBEN, BALKEN, BALKEN_BREITE]);') . ' ' . escapeshellarg("$server/" . MARKE_PHP)), true);
    pruefe($werte === [$marke['name'], $marke['klinik'], $marke['veranstaltung'], array_replace(FARBEN, $marke['farben']), $marke['balken']['abschnitte'], array_diff_key($marke['balken']['breite'], ['seite' => 1, 'seite-gross' => 1])],
        'Marke: Namen, Farben und Farbbalken stehen in gestaltung_lib');
    pruefe(array_filter($marke['farben'], fn($w, $n) => !str_contains($c, "    --$n: $w;"), ARRAY_FILTER_USE_BOTH) === [] && str_contains($s, 'fill="' . $marke['farben']['primaer'] . '"')
        && str_contains($c, "    --balken-breite: 200px;\n    --balken-breite-gross: 300px;\n    --balken-1: var(--neutral);\n    --balken-2: var(--warnung);\n    /* Balken (Ende) */")
        && str_contains($c, ".farbbalken span:nth-child(1) { flex-grow: 40; background: var(--balken-1); }\n.farbbalken span:nth-child(2) { flex-grow: 60; background: var(--balken-2); }\n/* Abschnitte (Ende) */"),
        'Marke: Farben und Form des Balkens stehen in site.css, Farbe im Pfeil des Auswahlfelds');
    pruefe(count(array_diff(explode("\n", $p), explode("\n", (string)file_get_contents(dirname($public) . '/' . MARKE_PHP)))) === 3 + count($marke['farben']) + 2, 'Marke: sonst ändert sich in gestaltung_lib keine Zeile');

    $logo = 'assets/bilder/kliniklogo-weiss.svg';
    $mit = fn(array $neu) => fn() => file_put_contents("$quelle/marke.json", json_encode(array_replace_recursive($marke, $neu)));
    $faelle = [
        'fehlende Datei' => [fn() => unlink("$quelle/favicon.svg"), 'favicon.svg fehlt oder ist leer'],
        'falsche Maße' => [fn() => copy("$public/assets/bilder/notaufnahme.jpg", "$quelle/assets/bilder/notaufnahme-klein.jpg"), 'assets/bilder/notaufnahme-klein.jpg hat 1920 × 1080 statt 960 × 540 Pixel'],
        'falsches Format' => [fn() => file_put_contents("$quelle/icon-512.png", 'kein Bild'), 'icon-512.png ist keine PNG-Datei'],
        'Platzhalter statt der echten Datei' => [fn() => copy("$public/$logo", "$quelle/$logo"), $logo . ' ist noch der Platzhalter'],
        'marke.json fehlt' => [fn() => unlink("$quelle/marke.json"), 'marke.json fehlt oder ist kein gültiges JSON'],
        'Name mit Anführungszeichen' => [$mit(['name' => "A'; x"]), 'marke.json: „name“ fehlt oder enthält unerlaubte Zeichen'],
        'Farbe ungültig' => [$mit(['farben' => ['neutral' => 'grau']]), 'marke.json: Farbe „neutral“ ist kein Wert wie #12AB34 (Großbuchstaben)'],
        'Farbe unbekannt' => [$mit(['farben' => ['extra' => '#123456']]), 'Farbe „extra“ gibt es nur auf einer Seite (marke.json oder gestaltung_lib)'],
        'Balken nicht 100 Prozent' => [$mit(['balken' => ['abschnitte' => ['neutral' => 41]]]), 'marke.json: Abschnitte des Balkens brauchen Farben aus „farben“ und ganze Anteile, zusammen 100'],
        'Name schon im Repo' => [$mit(['name' => MARKE_NAME]), 'Name „name“: Im Repo steht schon der echte Wert'],
        'Stelle im Code fehlt' => [fn() => file_put_contents("$server/" . MARKE_PFEIL, '<svg/>'), 'Farbe des Pfeils im Auswahlfeld: Stelle 0-mal statt einmal gefunden'],
        'Ziel fehlt' => [fn() => unlink("$ziel/favicon.ico"), 'favicon.ico gibt es unter server/public/ nicht'],
    ];
    foreach ($faelle as $was => [$tun, $meldung]) {
        $frisch();
        $tun();
        $m = branding_einsetzen($quelle, $ziel);
        is_file("$ziel/favicon.ico") || file_put_contents("$ziel/favicon.ico", 'alt');
        $was === 'Stelle im Code fehlt' && copy(dirname($public) . '/' . MARKE_PFEIL, "$server/" . MARKE_PFEIL);
        pruefe($m === [$meldung] && $unberuehrt(), $was . ': Meldung, nichts kopiert');
    }

    $frisch();
    $mit(['farben' => ['primaer-leise' => '#DDDDDD']])();
    $m = branding_einsetzen($quelle, $ziel);
    pruefe($m !== [] && array_filter($m, fn($x) => !str_starts_with($x, 'Kontrast Schrift auf Fläche mindestens 4,5: --')) === [] && $unberuehrt() && !str_contains(implode($m), 'DDDDDD'), 'zu schwacher Kontrast: Meldung ohne Farbwert, nichts kopiert');

    // Suche nach echten Werten im Repo: Name in jeder Schreibweise, Farbe als Hex und RGB, Dateiname; Meldung ohne den Wert
    $repo = $tmp . '/repo';
    mkdir($repo);
    file_put_contents("$repo/sauber.md", "Nichts\n");
    file_put_contents("$repo/a.md", "Zeile\nbei der PRÜF-MARKE gelesen\n");
    file_put_contents("$repo/b.css", "a { color: #1a1a2e; }\nb { color: rgb(26, 26, 46); }\n");
    file_put_contents("$repo/suchwort-datei.txt", "x\n");
    shell_exec('git -C ' . escapeshellarg($repo) . ' init -q 2>&1 && git -C ' . escapeshellarg($repo) . ' add . 2>&1');
    pruefe(marke_reste($marke, $repo) === ['a.md:2 (Name)', 'b.css:1 (Farbe)', 'b.css:2 (Farbe)', 'ein Dateiname'], 'Suche nach Resten: Name, Farbwerte und Dateiname gefunden, Meldung nennt nur Datei und Zeile');

    // Reihenfolge im Workflow: erst einsetzen, dann etwas auf dem Server ändern
    $yml = (string)file_get_contents($wurzel . '/.github/workflows/auslieferung.yml');
    $lage = array_map(fn($t) => strpos($yml, $t), ['uses: ./.github/actions/branding', 'name: Zustandsdatei auf dem Server', 'name: Wartungsseite einschalten']);
    pruefe(!in_array(false, $lage, true) && $lage[0] < $lage[1] && $lage[1] < $lage[2], 'Auslieferung: Dateien einsetzen, bevor sich auf dem Server etwas ändert');
}

/** Erfundene Marke für die Tests, mit genug Kontrast. */
function branding_testmarke(): array
{
    return [
        'name' => 'Prüf Marke', 'klinik' => 'Prüfklinik', 'veranstaltung' => 'Kleines Prüfsymposium',
        'farben' => ['primaer' => '#1A1A2E', 'primaer-tief' => '#0B0B14', 'primaer-leise' => '#4A4A66', 'primaer-linie' => '#C0C0CC', 'sekundaer' => '#E0B040', 'sekundaer-30' => '#F5E6C0',
            'sekundaer-60' => '#EBCB80', 'sekundaer-text' => '#7A5A00', 'sekundaer-tief' => '#5A4200', 'neutral' => '#E8E8EA', 'neutral-50' => '#F4F4F5', 'warnung' => '#9A1010'],
        'balken' => ['abschnitte' => ['neutral' => 40, 'warnung' => 60], 'breite' => ['seite' => '200px', 'seite-gross' => '300px', 'mail' => 200, 'mail-handy' => 150, 'liste' => 50.5, 'bescheinigung' => 60]],
        'suchworte' => ['Suchwort'],
    ];
}
