<?php
declare(strict_types=1);

/* Geschützte Dateien aus dem Branding-Repo (E-113, AP-37): prüft tools/auslieferung/branding.php, ohne Datenbank. */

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
    [$quelle, $ziel] = [$tmp . '/branding', $tmp . '/public'];
    $frisch = function () use ($liste, $public, $quelle, $ziel): void {
        foreach (array_keys($liste) as $p) {
            foreach ([$quelle, $ziel] as $o) {
                is_dir(dirname("$o/$p")) || mkdir(dirname("$o/$p"), 0700, true);
            }
            file_put_contents("$quelle/$p", file_get_contents("$public/$p") . "\n");
            file_put_contents("$ziel/$p", 'alt');
        }
    };
    $unberuehrt = fn(): bool => array_filter(array_keys($liste), fn($p) => file_get_contents("$ziel/$p") !== 'alt') === [];

    $frisch();
    file_put_contents("$quelle/README.md", 'intern');
    pruefe(branding_einsetzen($quelle, $ziel) === [] && array_filter(array_keys($liste), fn($p) => sha1_file("$quelle/$p") !== sha1_file("$ziel/$p")) === []
        && !is_file("$ziel/README.md"), 'eingesetzt wird genau die Liste, die README bleibt draußen');

    $logo = 'assets/bilder/kliniklogo-weiss.svg';
    $faelle = [
        'fehlende Datei' => [fn() => unlink("$quelle/favicon.svg"), 'favicon.svg fehlt oder ist leer'],
        'falsche Maße' => [fn() => copy("$public/assets/bilder/notaufnahme.jpg", "$quelle/assets/bilder/notaufnahme-klein.jpg"), 'assets/bilder/notaufnahme-klein.jpg hat 1920 × 1080 statt 960 × 540 Pixel'],
        'falsches Format' => [fn() => file_put_contents("$quelle/icon-512.png", 'kein Bild'), 'icon-512.png ist keine PNG-Datei'],
        'Platzhalter statt der echten Datei' => [fn() => copy("$public/$logo", "$quelle/$logo"), $logo . ' ist noch der Platzhalter'],
        'Ziel fehlt' => [fn() => unlink("$ziel/favicon.ico"), 'favicon.ico gibt es unter server/public/ nicht'],
    ];
    foreach ($faelle as $was => [$tun, $meldung]) {
        $frisch();
        $tun();
        $m = branding_einsetzen($quelle, $ziel);
        is_file("$ziel/favicon.ico") || file_put_contents("$ziel/favicon.ico", 'alt');
        pruefe($m === [$meldung] && $unberuehrt(), $was . ': Meldung, nichts kopiert');
    }

    // Reihenfolge im Workflow: erst einsetzen, dann etwas auf dem Server ändern
    $yml = (string)file_get_contents($wurzel . '/.github/workflows/auslieferung.yml');
    $lage = array_map(fn($t) => strpos($yml, $t), ['uses: ./.github/actions/branding', 'name: Zustandsdatei auf dem Server', 'name: Wartungsseite einschalten']);
    pruefe(!in_array(false, $lage, true) && $lage[0] < $lage[1] && $lage[1] < $lage[2], 'Auslieferung: Dateien einsetzen, bevor sich auf dem Server etwas ändert');
}
