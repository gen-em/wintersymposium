<?php
declare(strict_types=1);

/*
 * Datenbank: eine PDO-Verbindung je Anfrage, echte Prepared Statements,
 * Sitzungszeitzone UTC (R-07).
 */

function db(bool $neu = false): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO && !$neu) {
        return $pdo;
    }
    // $neu: eigene Verbindung, z. B. in einem abgespaltenen Testprozess (Paralleltest)
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        (string)konfig('db.host', 'localhost'),
        (int)konfig('db.port', 3306),
        (string)konfig('db.name', '')
    );
    $pdo = new PDO($dsn, (string)konfig('db.user', ''), (string)konfig('db.pass', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,ONLY_FULL_GROUP_BY'");
    return $pdo;
}

/** Eine Abfrage mit Parametern ausführen. */
function db_ausfuehren(string $sql, array $param = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($param);
    return $st;
}

/** Erste Zeile oder null. */
function db_zeile(string $sql, array $param = []): ?array
{
    $z = db_ausfuehren($sql, $param)->fetch();
    return $z === false ? null : $z;
}

/** Alle Zeilen. */
function db_zeilen(string $sql, array $param = []): array
{
    return db_ausfuehren($sql, $param)->fetchAll();
}

/** Erster Wert der ersten Zeile oder null. */
function db_wert(string $sql, array $param = []): mixed
{
    $w = db_ausfuehren($sql, $param)->fetchColumn();
    return $w === false ? null : $w;
}

/**
 * Name einer Sperre in MySQL. GET_LOCK gilt für den ganzen Datenbankserver;
 * mit der Datenbank im Namen halten sich Staging und Produktion nicht auf,
 * wenn beide auf demselben Server liegen (AP-30). Höchstens 64 Zeichen.
 */
function db_sperrname(string $name, ?string $datenbank = null): string
{
    return 'ws_' . $name . '_' . substr(hash('sha256', $datenbank ?? (string)konfig('db.name', '')), 0, 16);
}

/** Sperre holen, höchstens $warten Sekunden lang ('platz', 'jobs', 'migration', 'install'). */
function db_sperre(string $name, int $warten): bool
{
    return db_zahl('SELECT GET_LOCK(?, ?)', [db_sperrname($name), $warten]) === 1;
}

function db_sperre_frei(string $name): void
{
    db_wert('SELECT RELEASE_LOCK(?)', [db_sperrname($name)]);
}

/** Hält gerade irgendeine Verbindung diese Sperre? */
function db_sperre_belegt(string $name): bool
{
    return db_wert('SELECT IS_USED_LOCK(?)', [db_sperrname($name)]) !== null;
}

/** Aktuelle Zeit in UTC im DATETIME-Format der Datenbank. */
function db_jetzt(): string
{
    return gmdate('Y-m-d H:i:s');
}

/** Unix-Zeit als UTC-Text für die Datenbank (Gegenstück zu db_ts). */
function db_zeit(int $ts): string
{
    return gmdate('Y-m-d H:i:s', $ts);
}

/** UTC-Tag „Y-m-d“ einer Unix-Zeit (für DATE-Spalten und Vergleiche mit Tagen). */
function db_tag(int $ts): string
{
    return gmdate('Y-m-d', $ts);
}

/** UTC-Text aus der Datenbank als Unix-Zeit (Gegenstück zu db_zeit); nicht lesbar ergibt 0. */
function db_ts(string $utc): int
{
    return (int)strtotime($utc . ' UTC');
}

/** Erste Spalte der ersten Zeile als Zahl (z. B. SELECT COUNT(*)); keine Zeile ergibt 0. */
function db_zahl(string $sql, array $param = []): int
{
    return (int)db_wert($sql, $param);
}

/** Zeile einfügen ([Spalte => Wert], Spaltennamen nur aus dem Code). Gibt die neue Nummer zurück. */
function db_einfuegen(string $tabelle, array $werte): int
{
    db_ausfuehren('INSERT INTO ' . $tabelle . ' (' . implode(', ', array_keys($werte)) . ') VALUES (' . implode(', ', array_fill(0, count($werte), '?')) . ')', array_values($werte));
    return (int)db()->lastInsertId();
}

/** Erste Spalte aller Zeilen als Liste. */
function db_spalte(string $sql, array $param = []): array
{
    return db_ausfuehren($sql, $param)->fetchAll(PDO::FETCH_COLUMN);
}

/** Erste Spalte aller Zeilen als Liste von Nummern. */
function db_ids(string $sql, array $param = []): array
{
    return array_map('intval', db_spalte($sql, $param));
}

/** Ob die Abfrage eine Zahl größer 0 liefert (SELECT COUNT(*) … oder SELECT 1 … LIMIT 1). */
function db_gibt_es(string $sql, array $param = []): bool
{
    return db_zahl($sql, $param) > 0;
}

/** Gibt es die Tabelle? */
function db_tabelle_da(string $tabelle): bool
{
    return db_gibt_es(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
        [$tabelle]
    );
}

/**
 * Wert aus der Tabelle einstellung (Schlüssel/Wert), null wenn nicht gesetzt.
 * Einstellungen der Veranstaltung (VA_KATALOG) liegen seit E-58 je
 * Veranstaltung in va_einstellung, gelten für die Veranstaltung des Kontexts
 * (va_id()) und werden einmal je Anfrage gelesen (va_stand()).
 */
function einstellung(string $schluessel): ?string
{
    if (einstellung_je_veranstaltung($schluessel)) {
        $w = va_stand(va_id())['werte'][$schluessel] ?? null;
    } else {
        $w = db_wert('SELECT wert FROM einstellung WHERE schluessel = ?', [$schluessel]);
    }
    return $w === null ? null : (string)$w;
}

function einstellung_setzen(string $schluessel, ?string $wert): void
{
    if (einstellung_je_veranstaltung($schluessel)) {
        db_ausfuehren(
            'INSERT INTO va_einstellung (veranstaltung_id, schluessel, wert, geaendert_am) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE wert = VALUES(wert), geaendert_am = VALUES(geaendert_am)',
            [va_id(), $schluessel, $wert, db_jetzt()]
        );
        va_stand_weg();
        return;
    }
    db_ausfuehren(
        'INSERT INTO einstellung (schluessel, wert, geaendert_am) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE wert = VALUES(wert), geaendert_am = VALUES(geaendert_am)',
        [$schluessel, $wert, db_jetzt()]
    );
}

/** Gehört die Einstellung zur Veranstaltung? */
function einstellung_je_veranstaltung(string $schluessel): bool
{
    return isset(VA_KATALOG[$schluessel]);
}
