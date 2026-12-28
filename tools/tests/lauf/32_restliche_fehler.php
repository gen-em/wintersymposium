<?php
declare(strict_types=1);

/* Testbereich: restliche Fehler aus dem Review vom 2026-12-25 (AP-30 Unterpunkt 30g, erster Teil). */

/** Zweite Verbindung zur Testdatenbank (db(true) würde die der Anwendung ersetzen). */
function test_restliche_verbindung(): PDO
{
    return new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', konfig('db.host'), (int)konfig('db.port'), konfig('db.name')),
        (string)konfig('db.user'), (string)konfig('db.pass'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

/** Zeilen je Tabelle, ohne die, die sich beim Wiederherstellen von selbst ändern. */
function test_restliche_zahlen(): array
{
    $z = [];
    foreach (db_zeilen("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name") as $t) {
        if (!in_array($t['t'], array_merge(SICHERUNG_OHNE_INHALT, ['audit']), true)) {
            $z[$t['t']] = db_zahl('SELECT COUNT(*) FROM `' . $t['t'] . '`');
        }
    }
    return $z;
}

/** Stand nach einem harten Abbruch mitten im Wiederherstellen: Vermerk da, die ersten Tabellen fehlen. */
function test_restliche_abbruch(string $name, string $vorher): void
{
    wiederherstellung_vormerken($name, $vorher, null);
    db()->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['anmeldung', 'einstellung', 'host', 'konto', 'schema_migration'] as $t) {
        db()->exec("DROP TABLE `$t`");
    }
    db()->exec('SET FOREIGN_KEY_CHECKS = 1');
}

function test_restliche_fehler(): void
{
    abschnitt('Meldungen, wenn eine Aktion scheitert (AP-30, K-a)');
    $f = test_frisch();
    ['lea' => $lea, 'lea_konto' => $leaKonto, 'paula' => $paula] = $f['bd']['anmeldungen'];
    $gesendet = (int)db_wert("SELECT id FROM rundmail WHERE status = 'gesendet' LIMIT 1");
    $entwurf = (int)db_wert("SELECT id FROM rundmail WHERE status = 'entwurf' LIMIT 1");
    $text = fn(?string $t): bool => $t !== null && mb_strlen($t) > 15;
    pruefe($text(rm_loeschen($gesendet, 0)) && rm_laden($gesendet) !== null && $text(rm_planen($gesendet, gmdate('Y-m-d H:i:s', time() + 7200), 0)), 'gesendetes Mailing: Löschen und Planen melden, warum es nicht geht');
    pruefe(rm_planen($entwurf, gmdate('Y-m-d H:i:s', time() + 7200), 0) === null && rm_abbrechen($entwurf, 0) !== null && rm_loeschen($entwurf, 0) === null && rm_laden($entwurf) === null, 'Entwurf: beides geht');
    pruefe($text(host_aendern('gibt-es-nicht.test', 'aus', null)) && $text(host_aendern('127.0.0.1', 'aus', null)) && host_aendern('localhost', 'aus', null) === null, 'Hostname: unbekannt und Haupt-Host mit Grund abgelehnt');
    pruefe($text(nl_person_loeschen(999999, 0)) && $text(team_platz_entfernen(999999, false)) && $text(zertifikat_sperren($paula, null)), 'Newsletter-Person, Platz und Bescheinigung: schon weg');
    pruefe($text(anm_angebot_ablehnen($lea, 999999)), 'Platzangebot ablehnen, das nicht mehr gilt');
    db_ausfuehren('UPDATE konto SET email_bestaetigt_am = NULL WHERE id = ?', [$leaKonto]);
    db_ausfuehren('DELETE FROM mail_ausgang');
    pruefe(str_contains((string)team_passwort_link($leaKonto), 'noch nicht bestätigt') && db_zahl('SELECT COUNT(*) FROM mail_ausgang') === 0, 'Passwort-Link an unbestätigtes Konto: keine Mail, Grund genannt');
    db_ausfuehren('UPDATE konto SET email_bestaetigt_am = ? WHERE id = ?', [db_jetzt(), $leaKonto]);
    pruefe(team_passwort_link($leaKonto) === null && test_mail_an('lea@example.org') !== null && $text(team_rolle_vergeben($f['admin'], 'betreiber')), 'bestätigtes Konto: Link geht raus; Rolle nur für Teilnehmende');
    $vb = beispieldaten_vortragsblock()[0];
    pruefe($text(programm_zuordnen(test_workshop('WS 01'), $vb, null)) && $text(programm_punkt_loeschen(test_workshop('WS 01'), null)) && $text(programm_punkt_loeschen(999999, null)) && programm_punkt_loeschen($vb, null) === null, 'Programm: Zuordnen und Löschen ebenso');

    abschnitt('Einstellungen: nur die Meldung, die stimmt (AP-30)');
    $werte = fn(array $neu): array => $neu + array_combine(array_keys(VA_KATALOG), array_map(va_formularwert(...), array_keys(VA_KATALOG)));
    pruefe(array_keys(va_pruefen($werte(['veranstaltung_beginn' => '99:99']))['fehler']) === ['veranstaltung_beginn'], 'ungültiger Beginn: keine zweite Meldung am Ende');
    pruefe(array_keys(va_pruefen($werte(['veranstaltung_beginn' => '22:00', 'veranstaltung_ende' => '18:00']))['fehler']) === ['veranstaltung_ende'], 'Ende vor Beginn: weiter gemeldet');
    pruefe(array_keys(va_pruefen($werte(['anmeldung_start' => 'Unsinn', 'anmeldung_ende' => gmdate('Y-m-d\TH:i', time() + 86400)]))['fehler']) === ['anmeldung_start'], 'ungültiger Anmeldebeginn: keine zweite Meldung am Anmeldeschluss');

    abschnitt('Konto löschen nach dem Storno-Stichtag (AP-30)');
    va_speichern(['stichtag_storno' => gmdate('Y-m-d', time() - 2 * 86400)], $f['betreiber']);
    pruefe(!anm_frist_offen('stichtag_storno') && $text(tk_loeschen($leaKonto, true)) && konto_laden($leaKonto) !== null && anm_laden($lea) !== null, 'die Person selbst: nach dem Stichtag nicht mehr');
    pruefe(tk_loeschen($leaKonto, true, true) === null && konto_laden($leaKonto) === null && anm_laden($lea) === null, 'das Team kann Konto und Anmeldung weiter löschen');

    abschnitt('Workshop-Limit mit offenem Angebot (AP-30)');
    $f = test_frisch();
    ['paula' => $paula] = $f['bd']['anmeldungen'];
    va_speichern(['workshop_limit' => '1'], $f['betreiber']);
    $angebot = db_zeile("SELECT * FROM platz WHERE anmeldung_id = ? AND status = 'angebot'", [$paula]);
    if ($angebot === null) {
        db_ausfuehren("UPDATE platz SET status = 'angebot', angebot_bis = ? WHERE anmeldung_id = ? AND status = 'warte'", [gmdate('Y-m-d H:i:s', time() + 86400), $paula]);
        $angebot = db_zeile("SELECT * FROM platz WHERE anmeldung_id = ? AND status = 'angebot'", [$paula]);
    }
    db_ausfuehren("DELETE FROM platz WHERE anmeldung_id = ? AND status = 'fest' AND termin_id <> 0", [$paula]);
    $wahl = ['fest' => [test_workshop('WS 01') => test_termin('WS 01', '20:30')], 'warte' => []];
    $r = anm_workshops_setzen($paula, $wahl);
    pruefe($angebot !== null && count($r) === 1 && str_contains($r[0], 'offenes Angebot') && db_zahl("SELECT COUNT(*) FROM platz WHERE anmeldung_id = ? AND status = 'fest' AND termin_id <> 0", [$paula]) === 0, 'offenes Angebot zählt mit, die Meldung sagt es');
    pruefe(anm_workshops_setzen($paula, ['fest' => [], 'warte' => []]) === [], 'ohne weitere Wahl keine Meldung');
    pruefe(anm_angebot_ablehnen($paula, (int)$angebot['id']) === null && anm_workshops_setzen($paula, $wahl) === [], 'nach dem Ablehnen geht die Wahl');

    abschnitt('Neue Konto-Adresse gilt für alle Anmeldungen des Kontos (AP-30, F-4)');
    $f = test_frisch();
    ['lea' => $lea, 'lea_konto' => $leaKonto] = $f['bd']['anmeldungen'];
    $adressen = fn(): array => array_values(array_unique(array_column(db_zeilen('SELECT email FROM anmeldung WHERE konto_id = ?', [$leaKonto]), 'email')));
    $zahl = db_zahl('SELECT COUNT(*) FROM anmeldung WHERE konto_id = ?', [$leaKonto]);
    $alteVersion = db_zahl('SELECT SUM(sitzung_version) FROM anmeldung WHERE konto_id = ?', [$leaKonto]);
    $token = fn(string $url): string => substr((string)strrchr($url, '='), 1);
    $r = tk_link_einloesen($token(tk_link($leaKonto, 'email', 'lea.neu@example.org')['url']));
    pruefe($zahl === 3 && $r['ton'] === 'ok' && $adressen() === ['lea.neu@example.org'] && str_contains($r['meldung'], 'Anmeldungen'), 'über „Mein Konto“: alle drei Veranstaltungen');
    pruefe(db_zahl('SELECT SUM(sitzung_version) FROM anmeldung WHERE konto_id = ?', [$leaKonto]) === $alteVersion + 3, 'Sitzungen der bisherigen Adresse enden überall');
    $r = anm_link_einloesen(anm_link_erzeugen($lea, 'email', time() + 3600, 'lea.drei@example.org'));
    pruefe($r['ton'] === 'ok' && $adressen() === ['lea.drei@example.org'] && konto_laden($leaKonto)['email'] === 'lea.drei@example.org', 'über einen älteren Link aus der Anmeldung ebenso');
    ctx_setzen('team_konto_zeile', konto_laden($f['betreiber']));
    $a = array_map('strval', array_intersect_key(anm_laden($lea), array_flip(['vorname', 'nachname', 'berufsgruppe', 'beruf_sonstige', 'institution', 'efn', 'essen'])));
    pruefe(team_anm_daten($lea, ['email' => 'lea.vier@example.org'] + $a, false) === [] && $adressen() === ['lea.vier@example.org'], 'durch das Team ebenso');
    // Kai war beim Fortbildungsabend mit eigener Adresse: Lea kann sie dort nicht auch bekommen
    $r = tk_link_einloesen($token(tk_link($leaKonto, 'email', 'kai.abend@example.org')['url']));
    pruefe($r['ton'] === 'fehler' && $adressen() === ['lea.vier@example.org'], 'Adresse gehört in einer früheren Veranstaltung schon jemand anderem: alles bleibt');
    pruefe(isset(team_anm_daten($lea, ['email' => 'kai.abend@example.org'] + $a, false)['email']) && anm_link_einloesen(anm_link_erzeugen($lea, 'email', time() + 3600, 'kai.abend@example.org'))['ton'] === 'fehler' && $adressen() === ['lea.vier@example.org'], 'auf den beiden anderen Wegen ebenso, ohne Fehlerseite');
    ctx_weg('team_konto_zeile');

    abschnitt('Statistik: Warteliste je Termin mit Filter (AP-30)');
    $f = test_frisch(['warteliste' => true]);
    $warte = fn(string $bg): int => array_sum(array_column(stat_daten($bg)['termine'], 'warte'));
    $alle = $warte('');
    pruefe($alle >= 1 && $warte('NotfallsanitäterIn') === stat_daten('NotfallsanitäterIn')['wl_eintraege'] && $warte('ÄrztIn') === 0 && array_sum(array_map($warte, va_liste('berufsgruppen'))) === $alle, 'zählt nur die gewählte Berufsgruppe, zusammen alle');

    abschnitt('Dozierende löschen: nur mit Recht an allen Veranstaltungen der Person (AP-30)');
    $f = test_frisch();
    [$erika, $ben] = $f['bd']['programm']['dozenten'];
    beispieldaten_dozent_abend((int)$f['bd']['abend']['id'], $erika);
    va_rechte_setzen($f['admin'], false, [va_id()], null);
    ctx_setzen('team_konto_zeile', konto_laden($f['admin']));
    pruefe(!team_darf_dozent($erika) && team_darf_dozent($ben) && dozent_loeschen($erika, $f['admin']) === TEAM_DOZENT_FREMD_TEXT && dozent_da($erika), 'Person steht auch bei einer anderen Veranstaltung: nicht löschbar');
    pruefe(dozent_loeschen($ben, $f['admin']) === null && !dozent_da($ben) && dozent_loeschen($ben, $f['admin']) !== null, 'nur in den eigenen: löschbar, beim zweiten Mal ehrliche Meldung');
    va_rechte_setzen($f['admin'], false, [va_id(), (int)$f['bd']['abend']['id']], null);
    pruefe(team_darf_dozent($erika), 'mit Recht an beiden Veranstaltungen: löschbar');
    va_rechte_setzen($f['admin'], false, [va_id()], null);
    ctx_setzen('team_konto_zeile', konto_laden($f['betreiber']));
    pruefe(dozent_loeschen($erika, $f['betreiber']) === null && !dozent_da($erika), 'BetreiberIn: immer');
    ctx_weg('team_konto_zeile');

    abschnitt('Sperren je Datenbank (AP-30)');
    pruefe(db_sperrname('platz', 'staging') !== db_sperrname('platz', 'produktiv') && strlen(db_sperrname('wiederherstellung', str_repeat('x', 64))) <= 64, 'zwei Datenbanken auf einem Server haben eigene Sperren');
    $zweite = test_restliche_verbindung();
    $zweite->query('SELECT GET_LOCK(' . $zweite->quote(db_sperrname('jobs', 'andere')) . ', 0)');
    pruefe(db_sperre('jobs', 0), 'die Sperre der anderen Datenbank hält hier nichts auf');
    pruefe((int)$zweite->query('SELECT GET_LOCK(' . $zweite->quote(db_sperrname('jobs')) . ', 0)')->fetchColumn() === 0, 'die eigene gilt weiter für alle Verbindungen');
    db_sperre_frei('jobs');

    abschnitt('Sicherung mit einem gemeinsamen Stand (AP-30)');
    $n = db_zahl('SELECT COUNT(*) FROM audit');
    $innen = db_lesestand(function () use ($zweite, $n): bool {
        $vorher = db_zahl('SELECT COUNT(*) FROM audit');
        $zweite->exec("INSERT INTO audit (zeit, art, text) VALUES (UTC_TIMESTAMP(), 'test', 'während der Sicherung')");
        return $vorher === $n && db_zahl('SELECT COUNT(*) FROM audit') === $n;
    });
    pruefe($innen && db_zahl('SELECT COUNT(*) FROM audit') === $n + 1 && !db()->inTransaction(), 'was währenddessen dazukommt, steht nicht in der Sicherung');
    $zweite = null;

    abschnitt('Wiederherstellen nach einem Abbruch (AP-30)');
    $f = test_frisch();
    $soll = test_restliche_zahlen();
    $s = sicherung_anlegen('Test');
    db_ausfuehren("UPDATE programmpunkt SET titel = 'Geändert'");
    $davor = sicherung_anlegen('Test davor');
    $titel = fn(): int => db_zahl("SELECT COUNT(*) FROM programmpunkt WHERE titel = 'Geändert'");
    test_restliche_abbruch($s, $davor);
    pruefe(wiederherstellung_offen() && !db_tabelle_da('konto'), 'Abbruch mittendrin: Tabellen fehlen, der Vermerk steht');
    pruefe(wiederherstellung_fortsetzen() && !wiederherstellung_offen() && test_restliche_zahlen() === $soll && $titel() === 0, 'der nächste Aufruf macht es fertig');
    pruefe(db_zahl("SELECT COUNT(*) FROM audit WHERE text LIKE 'Wiederhergestellt: %nach einem Abbruch%'") === 1, 'steht im Protokoll');
    pruefe(wiederherstellung_fortsetzen() && test_restliche_zahlen() === $soll, 'ohne Vermerk passiert nichts');
    $dritte = test_restliche_verbindung();
    $dritte->query('SELECT GET_LOCK(' . $dritte->quote(db_sperrname('migration')) . ', 0)');
    wiederherstellung_vormerken($s, $davor, null);
    pruefe(!wiederherstellung_fortsetzen() && wiederherstellung_offen(), 'läuft das Wiederherstellen noch, wartet der Aufruf nicht und greift nicht ein');
    $dritte = null;
    wiederherstellung_vermerk_weg();
    // Scheitert die gewünschte Sicherung immer wieder, kommt der Stand davor zurück
    test_restliche_abbruch($s, $davor);
    for ($i = 1; $i < WIEDERHERSTELLUNG_VERSUCHE; $i++) {
        wiederherstellung_versuch_zaehlen();
    }
    pruefe(wiederherstellung_fortsetzen() && $titel() > 0, 'nach ' . WIEDERHERSTELLUNG_VERSUCHE . ' Abbrüchen: der Stand davor');
    test_restliche_abbruch($s, $davor);
    for ($i = 1; $i < 2 * WIEDERHERSTELLUNG_VERSUCHE; $i++) {
        wiederherstellung_versuch_zaehlen();
    }
    pruefe(!wiederherstellung_fortsetzen() && !db_tabelle_da('konto'), 'danach kein endloses Wiederholen');
    // Weg ohne Login: Vermerk von Hand abgelegt (betrieb.md)
    file_put_contents(wiederherstellung_datei(), '{"name": ');
    pruefe(!wiederherstellung_fortsetzen() && file_get_contents(wiederherstellung_datei()) === '{"name": ', 'unvollständiger Vermerk: bleibt liegen, nichts passiert');
    file_put_contents(wiederherstellung_datei(), '{"name": "' . $davor . '"}');
    pruefe(wiederherstellung_fortsetzen() && $titel() > 0 && !wiederherstellung_offen(), 'Vermerk von Hand mit dem Namen der Sicherung: eingespielt');

    // Fehler statt Abbruch: Zeilen, die nicht zur Tabelle passen (pruefen findet das nicht)
    $roh = (string)gzdecode((string)file_get_contents((string)sicherung_pfad($s)));
    $falsch = 'sicherung-20260101-000000-cccccc.jsonl.gz';
    file_put_contents(sicherung_ordner() . '/' . $falsch, gzencode(preg_replace('/("art":"zeilen","name":"konto","daten":\[\[)/', '$1"zuviel",', $roh, 1)));
    $ist = test_restliche_zahlen();
    $r = wiederherstellung_starten($falsch, null);
    pruefe(sicherung_pruefen($falsch) === null && str_contains((string)$r, 'Stand davor') && test_restliche_zahlen() === $ist && $titel() > 0 && !wiederherstellung_offen(), 'fehlerhafte Sicherung: Meldung, und der Stand davor ist wieder da');
    foreach ([$falsch, $s, $davor] as $x) {
        sicherung_loeschen($x, null);
    }
}
