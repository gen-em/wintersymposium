<?php
declare(strict_types=1);

/*
 * Geschützte Bilder, Logos und App-Symbole aus dem privaten Branding-Repo
 * einsetzen (E-113, AP-37). Die Auslieferung ruft das auf, bevor sie auf dem
 * Server etwas ändert:
 *
 *   php tools/auslieferung/branding.php <Ordner „6 Webseite“> <server/public>
 *
 * Kopiert wird nur, was in geschuetzte_dateien.txt steht. Fehlt etwas oder passt
 * es nicht, wird nichts kopiert und der Aufruf endet mit 1. Die Ausgabe steht in
 * öffentlichen Logs und nennt deshalb nur Namen aus dieser Liste.
 * Dazu setzt der Aufruf Name, Farben und Farbbalken aus marke.json ein (marke.php).
 */

require_once __DIR__ . '/marke.php';

/** Die Liste: [Pfad => ['masse' => [Breite, Höhe] oder null, 'platzhalter' => SHA-1 oder null]]. */
function branding_liste(): array
{
    $liste = [];
    foreach (file(__DIR__ . '/geschuetzte_dateien.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $zeile) {
        if ($zeile[0] !== '#') {
            [$pfad, $b, $h, $sha1] = explode(' ', $zeile);
            $liste[$pfad] = ['masse' => $b === '-' ? null : [(int)$b, (int)$h], 'platzhalter' => $sha1 === '-' ? null : $sha1];
        }
    }
    return $liste;
}

/** Was an einer Datei nicht stimmt, oder null. */
function branding_mangel(string $datei, ?array $masse): ?string
{
    if (is_link($datei) || !is_file($datei) || filesize($datei) === 0) {
        return 'fehlt oder ist leer';
    }
    $anfang = (string)file_get_contents($datei, false, null, 0, 4096);
    $art = pathinfo($datei, PATHINFO_EXTENSION);
    $passt = match ($art) {
        'jpg' => str_starts_with($anfang, "\xFF\xD8\xFF"),
        'png' => str_starts_with($anfang, "\x89PNG\r\n"),
        'ico' => str_starts_with($anfang, "\0\0\x01\0"),
        'svg' => str_contains($anfang, '<svg'),
        default => false,
    };
    if (!$passt) {
        return 'ist keine ' . strtoupper($art) . '-Datei';
    }
    $ist = $masse === null ? null : array_slice(@getimagesize($datei) ?: [0, 0], 0, 2);
    return $ist === $masse ? null : 'hat ' . implode(' × ', $ist) . ' statt ' . implode(' × ', $masse) . ' Pixel';
}

/** Prüft alle Dateien und die Werte der Marke; schreibt erst, wenn alles stimmt. $ziel ist server/public. Rückgabe: Mängel, leer = eingesetzt. */
function branding_einsetzen(string $quelle, string $ziel): array
{
    $maengel = [];
    foreach (branding_liste() as $pfad => $d) {
        $mangel = branding_mangel($quelle . '/' . $pfad, $d['masse'])
            ?? (sha1_file($quelle . '/' . $pfad) === $d['platzhalter'] ? 'ist noch der Platzhalter' : null);
        if ($mangel !== null) {
            $maengel[] = $pfad . ' ' . $mangel;
        } elseif (!is_file($ziel . '/' . $pfad)) {
            $maengel[] = $pfad . ' gibt es unter server/public/ nicht';
        }
    }
    $server = dirname($ziel);
    [$marke, $m] = marke_lesen($quelle . '/marke.json');
    [$texte, $m] = $m === [] ? marke_einbauen($marke, $server) : [[], $m];
    $maengel = array_merge($maengel, $m);
    if ($maengel !== []) {
        return $maengel;
    }
    foreach ($texte as $pfad => $text) {
        if (file_put_contents($server . '/' . $pfad, $text) !== strlen($text)) {
            return [$pfad . ' ließ sich nicht schreiben'];
        }
    }
    foreach (array_keys(branding_liste()) as $pfad) {
        if (!copy($quelle . '/' . $pfad, $ziel . '/' . $pfad)) {
            return [$pfad . ' ließ sich nicht kopieren'];
        }
    }
    return [];
}

if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    if ($argc !== 3) {
        fwrite(STDERR, "Aufruf: php tools/auslieferung/branding.php <Quelle> <Ziel>\n");
        exit(2);
    }
    $maengel = branding_einsetzen($argv[1], $argv[2]);
    foreach ($maengel as $m) {
        echo '::error::Branding-Repo, Ordner „6 Webseite“: ' . $m . ".\n";
    }
    if ($maengel === []) {
        echo count(branding_liste()) . " geschützte Dateien, Name, Farben und Farbbalken eingesetzt.\n";
    }
    exit($maengel === [] ? 0 : 1);
}
