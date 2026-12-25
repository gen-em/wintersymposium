<?php
declare(strict_types=1);

/* Testbereich: Migration vom alten Stand (vor AP-3) auf den aktuellen – ohne test_frisch(), der alte Stand wird nachgebaut. */

function test_migration(): void
{
    abschnitt('Migrationen');
    test_db_leeren();
    pruefe(migration_ist() === 0, 'leere Datenbank: Stand 0');

    // Stand vor AP-3 nachbauen (Schritte 1–3) mit einem Team-Konto, dann den Rest anwenden.
    migration_tabelle_anlegen();
    foreach ([1, 2, 3] as $nr) {
        foreach (migration_katalog()[$nr]['sql'] as $sql) {
            db()->exec($sql);
        }
        db_ausfuehren('INSERT INTO schema_migration (nr, beschreibung, angewendet_am) VALUES (?, ?, ?)', [$nr, 'test', db_jetzt()]);
    }
    db_ausfuehren("INSERT INTO team_konto (id, email, name, passwort_hash, rolle, aktiv, erstellt_am, geaendert_am) VALUES (7, 'Alt@example.org', 'Alt', 'h', 'betreiber', 1, ?, ?)", [db_jetzt(), db_jetzt()]);
    // Einstellung der Veranstaltung und Startseiten-Text im alten Stand (vor E-58)
    db_ausfuehren("INSERT INTO einstellung (schluessel, wert, geaendert_am) VALUES ('veranstaltung_ort', 'Alter Ort', ?)", [db_jetzt()]);
    db_ausfuehren("UPDATE inhalt SET text = 'Alter Untertitel' WHERE schluessel = 'start_unter'");
    $neu = migration_anwenden();
    pruefe(va_zeile(1)['status'] === 'aktuell' && va_id() === 1 && va('veranstaltung_ort') === 'Alter Ort' && db_wert("SELECT COUNT(*) FROM einstellung WHERE schluessel = 'veranstaltung_ort'") == 0
        && inhalt('start_unter') === 'Alter Untertitel' && inhalt('impressum') === '', 'Migration 15: alles wird Veranstaltung 1 (aktuell), Einstellungen und Startseiten-Texte umgezogen');
    pruefe($neu === array_values(array_filter(array_keys(migration_katalog()), fn($n) => $n > 3)), 'restliche Schritte angewendet');
    $alt = db_zeile('SELECT id, rolle, totp_seit FROM konto WHERE email = ?', ['alt@example.org']);
    pruefe($alt !== null && (int)$alt['id'] === 7 && $alt['rolle'] === 'betreiber' && $alt['totp_seit'] === null, 'Team-Konto mit gleicher id in konto übernommen, ohne zweiten Faktor');
    pruefe(!db_tabelle_da('team_konto'), 'team_konto entfernt');
    $genau = fn(string $t): bool => db_wert("SELECT COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'email'", [$t]) === 'utf8mb4_bin';
    pruefe($genau('konto') && $genau('anmeldung') && $genau('newsletter_person') && db_zeile('SELECT id FROM konto WHERE email = ?', ['ált@example.org']) === null, 'Migration 28: E-Mail-Adressen werden genau verglichen, Bestand bleibt');
    pruefe(migration_anwenden() === [], 'zweiter Lauf wendet nichts an');
    pruefe(migration_ist() === migration_soll(), 'Stand = Soll');
    $zeit = (string)db_wert('SELECT @@session.time_zone');
    pruefe($zeit === '+00:00', 'DB-Sitzung in UTC');
}
