<?php
declare(strict_types=1);

/*
 * Sicherung wiederherstellen (E-47), auch nach einem Abbruch (AP-30).
 *
 * Beim Wiederherstellen fallen alle Tabellen weg und kommen aus der Datei neu.
 * Bricht der Server dabei ab, gäbe es keine Konten mehr und damit keinen Login.
 * Deshalb steht vorher ein Vermerk in var/wiederherstellung.json:
 *   {"name": gewünschte Sicherung, "vorher": Stand davor, "konto": wer, "versuche": Zahl}
 * Solange er da ist, macht der nächste Aufruf (Seite oder Cron) weiter; alle
 * anderen sehen so lange „Wartung“. Nach WIEDERHERSTELLUNG_VERSUCHE Abbrüchen
 * kommt der Stand davor zurück, nach doppelt so vielen ist Schluss.
 * Ohne Login geht es auch von Hand: den Vermerk per FTP ablegen (betrieb.md).
 */

const WIEDERHERSTELLUNG_VERSUCHE = 3;
const WIEDERHERSTELLUNG_VERMERK_FEHLT = 'Es ist nichts geändert: Im Ordner var lässt sich nichts speichern, vermutlich ist der Speicherplatz auf dem Server voll.';

function wiederherstellung_datei(): string
{
    return laufzeit_pfad() . '/wiederherstellung.json';
}

function wiederherstellung_offen(): bool
{
    return is_file(wiederherstellung_datei());
}

/** Vermerk schreiben, bevor die erste Tabelle wegfällt. false: nicht gespeichert, dann nichts löschen. */
function wiederherstellung_vormerken(string $name, string $vorher, ?int $durch, int $versuche = 1): bool
{
    $t = json_encode(['name' => $name, 'vorher' => $vorher, 'konto' => $durch, 'versuche' => $versuche]);
    $tmp = wiederherstellung_datei() . '.teil';
    return @file_put_contents($tmp, $t) === strlen($t) && @rename($tmp, wiederherstellung_datei());
}

function wiederherstellung_vermerk_weg(): void
{
    @unlink(wiederherstellung_datei());
}

/** Vermerk lesen, fehlende Angaben ergänzt (von Hand abgelegt reicht der Name). */
function wiederherstellung_vermerk(): array
{
    $v = json_decode((string)@file_get_contents(wiederherstellung_datei()), true);
    $v = is_array($v) ? $v : [];
    $name = (string)($v['name'] ?? '');
    return ['name' => $name, 'vorher' => (string)($v['vorher'] ?? $name), 'konto' => isset($v['konto']) ? (int)$v['konto'] : null, 'versuche' => (int)($v['versuche'] ?? 0)];
}

/** Einen weiteren Versuch vermerken. Gibt den Vermerk von davor zurück. */
function wiederherstellung_versuch_zaehlen(): array
{
    $v = wiederherstellung_vermerk();
    wiederherstellung_vormerken($v['name'], $v['vorher'], $v['konto'], $v['versuche'] + 1);
    return $v;
}

/** Sperren für den Umbau der Tabellen (Jobs, Platzvergabe, Migration): alle oder keine. */
function wiederherstellung_sperren(int $warten): bool
{
    $da = [];
    foreach (['jobs', 'platz', 'migration'] as $sperre) {
        if (!db_sperre($sperre, $warten)) {
            array_map(db_sperre_frei(...), $da);
            return false;
        }
        $da[] = $sperre;
    }
    return true;
}

function wiederherstellung_sperren_frei(): void
{
    array_map(db_sperre_frei(...), ['migration', 'platz', 'jobs']);
}

/** Alle Tabellen löschen, nur unter wiederherstellung_sperren(). Fremdschlüssel bleiben danach ausgeschaltet, bis der Aufrufer fertig ist. */
function wiederherstellung_tabellen_loeschen(): void
{
    db()->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (db_zeilen('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE()') as $t) {
        db()->exec('DROP TABLE `' . str_replace('`', '', (string)$t['t']) . '`');
    }
}

/** Alle Tabellen durch den Inhalt der Sicherung ersetzen. Nur unter wiederherstellung_sperren() und mit Vermerk aufrufen. */
function wiederherstellung_einspielen(string $name): void
{
    $pdo = db();
    if (PHP_SAPI !== 'cli') {
        ignore_user_abort(true);
        set_time_limit(300);
    }
    $h = sicherung_oeffnen((string)sicherung_pfad($name), 'r');
    try {
        wiederherstellung_tabellen_loeschen();
        $spalten = [];
        while (($d = sicherung_zeile($h)) !== null) {
            switch ($d['art'] ?? '') {
                case 'tabelle':
                    $pdo->exec((string)$d['ddl']);
                    $spalten[$d['name']] = $d['spalten'];
                    break;
                case 'zeilen':
                    $sp = $spalten[$d['name']];
                    $platz = '(' . implode(',', array_fill(0, count($sp), '?')) . ')';
                    $sql = 'INSERT INTO `' . $d['name'] . '` (`' . implode('`,`', $sp) . '`) VALUES ';
                    db_transaktion(function () use ($d, $sql, $platz): void {
                        foreach (array_chunk($d['daten'], 100) as $teil) {
                            db_ausfuehren($sql . implode(',', array_fill(0, count($teil), $platz)), array_merge(...$teil));
                        }
                    });
                    break;
                case 'datei':
                    $ziel = ($d['ordner'] ?? '') === 'zertifikat'
                        ? laufzeit_pfad('zertifikat/' . (int)dirname((string)$d['name'])) . '/unterschrift.png'
                        : foto_ordner() . '/' . basename((string)$d['name']);
                    @file_put_contents($ziel, base64_decode((string)$d['inhalt'], true) ?: '');
                    break;
            }
        }
    } finally {
        fclose($h);
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}

/**
 * Nach dem Einspielen, noch unter den Sperren (sonst startet ein Job dazwischen
 * ein Mailing): ältere Stände nachziehen, Zwischenspeicher leeren.
 */
function wiederherstellung_abschluss(string $text, ?int $durch): void
{
    va_zwischenspeicher_leeren();
    migration_bei_bedarf();
    anm_workshops(true);
    audit_schreiben('sicherung', $text, $durch);
    rm_nach_wiederherstellen(time());
}

/**
 * Sicherung wiederherstellen. Legt vorher eine Sicherung des jetzigen Stands
 * an. Gibt null bei Erfolg zurück, sonst eine Fehlermeldung; scheitert das
 * Einspielen, ist dann der Stand davor wieder da.
 */
function wiederherstellung_starten(string $name, ?int $durch): ?string
{
    $fehler = sicherung_pruefen($name);
    if ($fehler !== null) {
        return $fehler;
    }
    try {
        $vorher = sicherung_anlegen('vor dem Wiederherstellen von ' . $name, $durch);
    } catch (SicherungFehler $ex) {
        return $ex->getMessage();
    }
    if (!wiederherstellung_sperren(20)) {
        return 'Die Datenbank ist gerade beschäftigt. Bitte gleich noch einmal versuchen.';
    }
    $gescheitert = false;
    try {
        if (!wiederherstellung_vormerken($name, $vorher, $durch)) {
            return WIEDERHERSTELLUNG_VERMERK_FEHLT;
        }
        try {
            wiederherstellung_einspielen($name);
        } catch (Throwable $ex) {
            error_log('Wiederherstellen von ' . $name . ' gescheitert: ' . $ex->getMessage());
            $gescheitert = true;
            // Scheitert auch das, bleibt der Vermerk, und der nächste Aufruf versucht es wieder
            wiederherstellung_vormerken($vorher, $vorher, $durch);
            wiederherstellung_einspielen($vorher);
        }
        wiederherstellung_vermerk_weg();
        wiederherstellung_abschluss($gescheitert ? 'Wiederherstellen von ' . $name . ' gescheitert, Stand davor wieder eingespielt (' . $vorher . ')'
            : 'Wiederhergestellt: ' . $name . ' (Stand davor gesichert als ' . $vorher . ')', $durch);
    } finally {
        wiederherstellung_sperren_frei();
    }
    return $gescheitert ? 'Diese Sicherung ließ sich nicht einspielen. Der Stand davor ist wieder da, nur Mails, die noch auf den Versand gewartet haben, sind weg. Den Grund nennt das Fehlerprotokoll unter Status.' : null;
}

/**
 * Ein abgebrochenes Wiederherstellen zu Ende bringen. true: nichts (mehr)
 * offen, die Anwendung kann weiterlaufen; false: läuft gerade in einem anderen
 * Aufruf oder ist endgültig gescheitert.
 */
function wiederherstellung_fortsetzen(): bool
{
    if (!wiederherstellung_offen()) {
        return true;
    }
    try {
        if (!wiederherstellung_sperren(0)) {
            return false; // läuft noch
        }
        try {
            if (!wiederherstellung_offen()) {
                return true; // inzwischen fertig
            }
            if (wiederherstellung_vermerk()['name'] === '') {
                throw new RuntimeException('var/wiederherstellung.json ist leer oder nicht lesbar.');
            }
            $v = wiederherstellung_versuch_zaehlen();
            if ($v['versuche'] >= 2 * WIEDERHERSTELLUNG_VERSUCHE) {
                return false;
            }
            $name = $v['versuche'] < WIEDERHERSTELLUNG_VERSUCHE && sicherung_pruefen($v['name']) === null ? $v['name'] : $v['vorher'];
            if (($f = sicherung_pruefen($name)) !== null) {
                throw new RuntimeException($f);
            }
            wiederherstellung_einspielen($name);
            wiederherstellung_vermerk_weg();
            wiederherstellung_abschluss('Wiederhergestellt: ' . $name . ', fortgesetzt nach einem Abbruch' . ($name !== $v['name'] ? ' (statt ' . $v['name'] . ')' : ''), $v['konto']);
        } finally {
            wiederherstellung_sperren_frei();
        }
        return true;
    } catch (Throwable $ex) {
        error_log('Wiederherstellen fortsetzen: ' . $ex->getMessage());
        return false;
    }
}

/** Vor allem anderen in jedem Seitenaufruf: ohne Tabellen gibt es weder Hosts noch Login. */
function wiederherstellung_tor(): void
{
    if (!wiederherstellung_fortsetzen()) {
        wartung_seite_schlicht();
    }
}
