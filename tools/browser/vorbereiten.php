<?php
declare(strict_types=1);

/*
 * Vorbereitung für den Browser-Durchlauf (tools/browser/durchlauf.js):
 * leere Testdatenbank, Installation mit festen Testkonten, Konfiguration in
 * einem eigenen Ordner, dazu der Test-Beispieldatensatz
 * (server/testdaten/beispieldaten.php). Gibt JSON aus. Nur für die Testdatenbank – sie wird
 * geleert! (Umgebungsvariablen WS_TEST_DB_* wie bei lauf.php.)
 *
 *   php tools/browser/vorbereiten.php <ordner>
 */

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') === '') {
    fwrite(STDERR, "Aufruf: php tools/browser/vorbereiten.php <ordner>\n");
    exit(2);
}
$ordner = rtrim($argv[1], '/');
@mkdir($ordner . '/var', 0700, true);
if ((getenv('WS_TEST_DB_NAME') ?: '') === '') {
    fwrite(STDERR, "WS_TEST_DB_NAME fehlt (eigene Testdatenbank, wird geleert).\n");
    exit(2);
}
$konfig = [
    'umgebung' => 'entwicklung',
    'db' => [
        'host' => getenv('WS_TEST_DB_HOST') ?: '127.0.0.1',
        'port' => (int)(getenv('WS_TEST_DB_PORT') ?: 3306),
        'name' => getenv('WS_TEST_DB_NAME'),
        'user' => getenv('WS_TEST_DB_USER') ?: '',
        'pass' => getenv('WS_TEST_DB_PASS') ?: '',
    ],
    'geheimnis' => bin2hex(random_bytes(24)),
    'installations_schluessel' => bin2hex(random_bytes(24)),
    'jobs_token' => bin2hex(random_bytes(24)),
    'health_token' => bin2hex(random_bytes(24)),
    'laufzeit_ordner' => $ordner . '/var',
];
file_put_contents($ordner . '/config.php', '<?php return ' . var_export($konfig, true) . ";\n");
putenv('WS_CONFIG=' . $ordner . '/config.php');

require dirname(__DIR__, 2) . '/server/bootstrap.php';
restore_exception_handler();

db()->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (db_zeilen('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE()') as $z) {
    db()->exec('DROP TABLE `' . $z['t'] . '`');
}
db()->exec('SET FOREIGN_KEY_CHECKS = 1');
va_zwischenspeicher_leeren();

$pw = 'browser-test-passwort';
install_ausfuehren('127.0.0.1', ['name' => 'Bea Betreiberin', 'email' => 'betrieb@example.org', 'passwort' => $pw, 'weitere_hosts' => 'localhost']);
$admin = konto_anlegen('Anna Admin', 'anna@example.org', 'admin');

// Test-Beispieldatensatz (wächst mit jedem Arbeitspaket)
require dirname(__DIR__, 2) . '/server/testdaten/beispieldaten.php';
$bd = beispieldaten_laden();
$bd['warteliste'] = beispieldaten_warteliste(); // AP-14: nicht in beispieldaten_laden(), siehe dort
beispieldaten_vortragsblock(); // E-94: Vortragsblock mit zwei Vorträgen
beispieldaten_team_anmeldung(); // E-82: Olaf, eingeladen mit Anmeldung – Dialog „Einladung löschen“ mit Wahl
// Je Engine ein Zugangslink für Paula (offenes Nachrück-Angebot mit Tausch)
$paula = [];
for ($i = 0; $i < 3; $i++) {
    $paula[] = '/link?t=' . anm_link_erzeugen($bd['anmeldungen']['paula'], 'zugang', time() + 86400);
}

// AP-14: je Engine ein Zugangslink für Wanda (Warteliste mit freien Plätzen)
// und ein Konto mit Anmeldung zum Stornieren (Storno lässt eingeloggt, E-63 (3))
$wanda = [];
$storno = [];
for ($i = 0; $i < 3; $i++) {
    $wanda[] = '/link?t=' . anm_link_erzeugen($bd['warteliste']['wanda'], 'zugang', time() + 86400);
    $se = 'storno' . ($i + 1) . '@example.org';
    $sk = konto_anlegen('Sina Storno', $se, 'teilnehmend', $pw);
    db_ausfuehren('UPDATE konto SET email_bestaetigt_am = ? WHERE id = ?', [db_jetzt(), $sk]);
    $sa = team_anlegen(['vorname' => 'Sina', 'nachname' => 'Storno', 'email' => $se, 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'Station Storno', 'efn' => '', 'essen' => 'egal'], true, false)['id'];
    db_ausfuehren('UPDATE anmeldung SET konto_id = ? WHERE id = ?', [$sk, $sa]);
    $storno[] = $se;
}
// AP-30: je Engine eine unbestätigte Anmeldung, die das Team erneut anschreibt, berichtigt und von Hand bestätigt
$offen = array_map(fn(string $vor) => ['id' => (int)beispieldaten_person($vor, [], [], false)['id'], 'vorname' => $vor], ['Hanna', 'Henri', 'Helga']);
// AP-30: je Engine eine Person mit zwei Workshops, die sich nach dem Verlegen überschneiden (neue Uhrzeit, Platz entfernen)
$termin = fn(string $kuerzel, string $beginn): int => (int)db_wert('SELECT t.id FROM workshop_termin t JOIN programmpunkt p ON p.id = t.punkt_id WHERE p.kuerzel = ? AND t.beginn = ?', [$kuerzel, $beginn]);
$verlegt = array_map(fn(string $vor) => ['id' => (int)beispieldaten_person($vor, [(int)anm_termin($termin('WS 02', '20:00'))['workshop']['id'] => $termin('WS 02', '20:00'), (int)anm_termin($termin('WS 01', '20:30'))['workshop']['id'] => $termin('WS 01', '20:30')])['id'], 'vorname' => $vor], ['Petra', 'Pit', 'Pia']);
db_ausfuehren('DELETE FROM mail_ausgang');

// Eine Sicherung, damit die Seite „Daten“ eine Tabelle mit Aktionen zeigt
sicherung_anlegen('Browser-Durchlauf');

echo json_encode([
    'config' => $ordner . '/config.php',
    'passwort' => $pw,
    'betreiber' => 'betrieb@example.org',
    'admin_id' => $admin,
    'installations_schluessel' => $konfig['installations_schluessel'],
    'paula_links' => $paula,
    'wanda_links' => $wanda,
    'wanda_id' => $bd['warteliste']['wanda'],
    'wanda_termin' => $bd['warteliste']['termin'],
    'storno' => $storno,
    'offen' => $offen,
    'verlegt' => $verlegt,
    'lea' => ['email' => 'lea@example.org', 'passwort' => BEISPIEL_PASSWORT],
    'ada' => ['email' => 'ada.abend@example.org', 'passwort' => BEISPIEL_PASSWORT_ADMIN],
    'aktuell_id' => (int)va_aktuell_id(),
    'lea_id' => $bd['anmeldungen']['lea'],
    'paula_id' => $bd['anmeldungen']['paula'],
    'voll_termin' => (int)db_wert("SELECT termin_id FROM platz WHERE status = 'angebot' LIMIT 1"),
    'mailing_entwurf' => $bd['mailings']['entwurf'],
    'nl_verwalten' => '/newsletter/verwalten?t=' . nl_link_erzeugen($bd['newsletter']['nina'], 'verwalten'),
    'mailing_gesendet' => $bd['mailings']['gesendet'],
    'mails' => $ordner . '/var/mails',
], JSON_UNESCAPED_SLASHES), "\n";
