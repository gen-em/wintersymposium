<?php
declare(strict_types=1);

/*
 * Wartungsseite während einer Auslieferung (AP-30, E-104): Beim Abgleich per
 * FTPS liegen rund 20 Sekunden lang alte und neue Dateien nebeneinander. Der
 * Workflow „Auslieferung“ legt vorher auslieferung.lock neben die config.php
 * und löscht sie danach; so lange zeigen alle Seiten, auch der Team-Bereich,
 * „Wartung“, und der Cron macht nichts. Bricht die Auslieferung ab, gilt die
 * Datei nach AUSLIEFERUNG_HOECHSTENS_S nicht mehr.
 *
 * index.php und cli/jobs.php laden diese Datei vor allen anderen. Sie darf
 * deshalb nichts aus einer anderen Datei brauchen.
 */

const AUSLIEFERUNG_HOECHSTENS_S = 300;

/** Sperrdatei neben der config.php (WS_CONFIG nur für Tests, wie in konfig_datei()). */
function auslieferung_datei(): string
{
    $test = in_array(PHP_SAPI, ['cli', 'cli-server'], true) ? (string)getenv('WS_CONFIG') : '';
    return ($test !== '' ? dirname($test) : dirname(__DIR__)) . '/auslieferung.lock';
}

function auslieferung_laeuft(): bool
{
    $seit = @filemtime(auslieferung_datei());
    return $seit !== false && abs(time() - $seit) <= AUSLIEFERUNG_HOECHSTENS_S;
}

/** Hinweisseite ohne Datenbank und ohne andere Bibliotheken; auch für wartung_seite_schlicht(). */
function auslieferung_seite_html(string $css, string $text): string
{
    return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Wartung</title>'
        . '<link rel="stylesheet" href="' . htmlspecialchars($css, ENT_QUOTES, 'UTF-8') . '"></head><body><main><div class="innen seitenkopf"><h1 class="titel">Wartung</h1></div>'
        . '<div class="innen"><p class="text">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p></div></main></body></html>';
}

/** Vor allem anderen in jedem Seitenaufruf. */
function auslieferung_tor(): void
{
    if (!auslieferung_laeuft()) {
        return;
    }
    http_response_code(503);
    header('Retry-After: 30');
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; font-src 'self'; img-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    echo auslieferung_seite_html('/assets/site.css', 'Die Webseite bekommt gerade eine neue Version. Bitte lade diese Seite in einer Minute neu.');
    exit;
}
