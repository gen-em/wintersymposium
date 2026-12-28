<?php
declare(strict_types=1);

/*
 * Einziger Einstieg für alle Seiten (die .htaccess leitet alles, was keine
 * Datei ist, hierher). Läuft gerade eine Auslieferung, kommt vor allem anderen
 * die Wartungsseite. Reihenfolge der Prüfungen danach:
 *   1. Konfiguration vorhanden? Installiert? Sonst nur /install.
 *   2. Host erlaubt (E-27), HTTPS erzwingen.
 *   3. Ausstehende Migrationen nachziehen.
 *   4. Wartungsmodus.
 *   5. Seite ausführen.
 */

if (PHP_SAPI === 'cli-server') {
    // Eingebauter PHP-Server (nur Tests/Entwicklung): vorhandene Dateien direkt ausliefern.
    $datei = __DIR__ . parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($datei !== __FILE__ && is_file($datei) && !str_ends_with($datei, '.php')) {
        return false;
    }
}

// Vor allen anderen Dateien: Während einer Auslieferung passen sie nicht zusammen (AP-30)
require_once dirname(__DIR__) . '/lib/auslieferung_lib.php';
auslieferung_tor();

require dirname(__DIR__) . '/bootstrap.php';

require dirname(__DIR__) . '/routen.php';

$pfad = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$pfad = $pfad === '/' ? '/' : rtrim($pfad, '/');
$seite = ROUTEN[$pfad] ?? (str_starts_with($pfad, '/bild/') ? 'bild' : null);

// 1. Noch nicht eingerichtet: nur der Installer antwortet.
if (konfig_maengel() !== [] || !installiert()) {
    if ($seite !== 'install') {
        kopf_gemeinsam();
        seite_meldung(503, 'Noch nicht eingerichtet', 'Diese Webseite wird gerade eingerichtet.');
    }
    $host = host_angefragt() ?? 'localhost';
    https_tor($host);
    ctx_setzen('host', $host);
    require dirname(__DIR__) . '/seiten/install.php';
    exit;
}

// Abgebrochenes Wiederherstellen einer Sicherung zuerst fertig machen: sonst fehlen Tabellen (AP-30)
wiederherstellung_tor();

// 2. Host und HTTPS
$host = host_tor();
https_tor($host);

// 3. Migrationen nach einer Auslieferung
migration_bei_bedarf();

// 4. Wartung
wartung_tor($pfad);

// 5. Veranstaltung über ihr Kürzel (E-58): /wintersymposium2027 zeigt deren Startseite;
//    abgeschlossene nur zum Ansehen, Entwürfe sind nicht öffentlich.
if ($seite === null && preg_match('#^/([a-z0-9][a-z0-9-]{1,39})$#', $pfad, $m) === 1
    && ($v = va_per_kuerzel($m[1])) !== null && $v['status'] !== 'entwurf') {
    va_kontext((int)$v['id']);
    $seite = 'start';
}

// 6. Seite
if ($seite === null || $seite === 'install') {
    nicht_gefunden();
}
require dirname(__DIR__) . '/seiten/' . $seite . '.php';
