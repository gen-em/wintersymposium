<?php
declare(strict_types=1);

/* Testbereich: Team-Konten löschen und Name im Protokoll (E-82). */

/** Protokollzeile zu einem Eintrag, wie die Seite sie bekommt (mit „Wer“). */
function test_audit_zeile(array $konto, int $auditId): ?array
{
    foreach (audit_suchen($konto, 'alle', '', '', 1, 1000)['zeilen'] as $z) {
        if ((int)$z['id'] === $auditId) {
            return $z;
        }
    }
    return null;
}

function test_team_konten(): void
{
    abschnitt('Protokoll: Name der handelnden Person (E-82)');
    $f = test_frisch();
    $bea = konto_laden($f['betreiber']);
    pruefe(db_gibt_es("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'audit' AND column_name = 'wer'"), 'Migration 26: Spalte wer');
    audit_schreiben('konto', 'Test mit Konto', $f['admin']);
    $id = (int)db_wert('SELECT MAX(id) FROM audit');
    pruefe(db_wert('SELECT wer FROM audit WHERE id = ?', [$id]) === 'Anna Admin', 'Name wird beim Schreiben gespeichert');
    audit_schreiben('konto', 'Test ohne Konto');
    pruefe(db_wert('SELECT wer FROM audit WHERE id = (SELECT MAX(id) FROM audit)') === null, 'ohne Konto (System) kein Name');
    // Altdaten: Einträge von vor der Migration bekommen den Namen nachgetragen
    db_ausfuehren('UPDATE audit SET wer = NULL WHERE id = ?', [$id]);
    db()->exec(migration_katalog()[26]['sql'][1]);
    pruefe(db_wert('SELECT wer FROM audit WHERE id = ?', [$id]) === 'Anna Admin', 'Migration trägt Namen bestehender Einträge nach');
    $z = test_audit_zeile($bea, $id);
    pruefe($z !== null && audit_wer_text($z) === 'Anna Admin', 'Anzeige „Wer“: Name');

    abschnitt('Team-Konto löschen: Regeln (E-82)');
    pruefe(konto_team_loeschen($f['betreiber'], false, $f['betreiber']) === 'Dein eigenes Konto kannst du hier nicht löschen.', 'eigenes Konto nicht löschbar');
    pruefe(konto_team_loeschen($f['betreiber'], false, $f['admin']) === 'Es muss mindestens eine aktive BetreiberIn bleiben.' && konto_laden($f['betreiber']) !== null, 'letzte aktive BetreiberIn bleibt');
    $lea = (int)konto_per_email('lea@example.org')['id'];
    pruefe(konto_team_loeschen($lea, false, $f['betreiber']) === 'Dieses Konto gibt es nicht.' && konto_laden($lea) !== null, 'Teilnehmenden-Konten nicht hier');
    pruefe(konto_team_loeschen(999999, false, $f['betreiber']) === 'Dieses Konto gibt es nicht.', 'unbekanntes Konto');
    $zweite = beispieldaten_betreiberin_passkey();
    konto_aktiv_setzen($zweite, false, $f['betreiber']);
    pruefe(konto_team_loeschen($zweite, false, $f['betreiber']) === null && konto_laden($zweite) === null, 'gesperrte BetreiberIn löschbar (zählt nicht als aktiv)');

    abschnitt('Einladung löschen (E-82)');
    $iris = beispieldaten_einladung_offen();
    pruefe(db_zahl("SELECT COUNT(*) FROM link WHERE art = 'konto' AND konto_id = ?", [$iris]) === 1, 'Beispieldaten: offene Einladung mit Link');
    pruefe(konto_team_loeschen($iris, false, $f['betreiber']) === null && konto_laden($iris) === null, 'Einladung gelöscht');
    pruefe(db_zahl("SELECT COUNT(*) FROM link WHERE konto_id = ?", [$iris]) === 0, 'Einladungslink weg');
    $a = db_zeile("SELECT * FROM audit WHERE art = 'konto' AND objekt_id = ? ORDER BY id DESC LIMIT 1", [$iris]);
    pruefe($a !== null && $a['text'] === 'Konto ' . $iris . ': Einladung (nie eingerichtet) gelöscht' && (int)$a['konto_id'] === $f['betreiber'] && $a['wer'] === 'Bea Betreiberin', 'Protokoll: Einladung gelöscht, durch BetreiberIn');
    pruefe((int)db_wert('SELECT COUNT(*) FROM mail_ausgang') === 0, 'keine Mail');

    abschnitt('Team-Konto mit Anmeldung löschen: Anmeldung bleibt (E-82)');
    $to = beispieldaten_team_anmeldung();
    $olaf = $to['konto'];
    konto_passwort_setzen($olaf, 'olafs-langes-passwort'); // schreibt einen Eintrag mit Olaf als handelnder Person
    $eintrag = (int)db_wert('SELECT MAX(id) FROM audit WHERE konto_id = ?', [$olaf]);
    db_ausfuehren("INSERT INTO passkey (konto_id, rp_id, kennung, kennung_hash, oeffentlich, alg, erstellt_am) VALUES (?, 'localhost', 'abc', ?, 'x', -7, ?)", [$olaf, hash('sha256', 'abc'), db_jetzt()]);
    konto_link_erzeugen($olaf, 'passwort');
    db_ausfuehren('DELETE FROM mail_ausgang');
    pruefe(konto_team_loeschen($olaf, false, $f['betreiber']) === null && konto_laden($olaf) === null, 'Konto gelöscht');
    $anm = anm_laden($to['anmeldung']);
    pruefe($anm !== null && $anm['konto_id'] === null && $anm['status'] === 'bestaetigt', 'Anmeldung bleibt, ohne Konto');
    pruefe(db_zahl('SELECT COUNT(*) FROM passkey WHERE konto_id = ?', [$olaf]) === 0 && db_zahl('SELECT COUNT(*) FROM link WHERE konto_id = ?', [$olaf]) === 0
        && db_zahl('SELECT COUNT(*) FROM konto_veranstaltung WHERE konto_id = ?', [$olaf]) === 0, 'Passkeys, Links und Rechte gehen mit');
    $z = test_audit_zeile($bea, $eintrag);
    pruefe($z !== null && audit_wer_text($z) === 'Olaf Orga (gelöscht)', 'Protokoll zeigt den Namen mit „(gelöscht)“');
    pruefe(str_ends_with((string)db_wert("SELECT text FROM audit WHERE art = 'konto' AND objekt_id = ? ORDER BY id DESC LIMIT 1", [$olaf]), 'Team-Konto gelöscht (Anmeldung bleibt)'), 'Protokoll: Anmeldung bleibt');
    pruefe((int)db_wert('SELECT COUNT(*) FROM mail_ausgang') === 0, 'keine Mail');

    abschnitt('Team-Konto mit Anmeldung löschen: Anmeldung storniert (E-82)');
    test_frisch();
    $to = beispieldaten_team_anmeldung();
    konto_passwort_setzen($to['konto'], 'olafs-langes-passwort');
    $plaetze = db_zahl("SELECT COUNT(*) FROM platz WHERE anmeldung_id = ?", [$to['anmeldung']]);
    pruefe($plaetze > 0, 'Beispieldaten: Olaf hat Plätze');
    pruefe(konto_team_loeschen($to['konto'], true, $f['betreiber']) === null && konto_laden($to['konto']) === null, 'Konto gelöscht');
    pruefe(anm_laden($to['anmeldung']) === null && db_zahl("SELECT COUNT(*) FROM platz WHERE anmeldung_id = ?", [$to['anmeldung']]) === 0, 'Anmeldung und Plätze storniert');
    pruefe((int)db_wert('SELECT COUNT(*) FROM mail_ausgang') === 0, 'keine Storno-Mail');
    pruefe(str_ends_with((string)db_wert("SELECT text FROM audit WHERE art = 'konto' AND objekt_id = ? ORDER BY id DESC LIMIT 1", [$to['konto']]), 'Team-Konto gelöscht (Anmeldung storniert)'), 'Protokoll: Anmeldung storniert');

    abschnitt('Teilnehmende: Name bleibt im Protokoll (E-82)');
    $lea = konto_per_email('lea@example.org');
    konto_passwort_setzen((int)$lea['id'], 'leas-neues-passwort');
    $eintrag = (int)db_wert('SELECT MAX(id) FROM audit WHERE konto_id = ?', [(int)$lea['id']]);
    pruefe(tk_loeschen((int)$lea['id'], false) === null, 'Teilnehmenden-Konto gelöscht');
    $z = test_audit_zeile(konto_laden($f['betreiber']), $eintrag);
    pruefe($z !== null && audit_wer_text($z) === $lea['name'] . ' (gelöscht)', 'Name bleibt mit „(gelöscht)“');

    abschnitt('Veranstaltungen beim Anlegen wählen (Variante C, Admin 2026-12-02)');
    $f = test_frisch();
    $sommer = beispieldaten_entwurf();
    $aktuell = (int)va_aktuell_id();
    $winter = (int)va_reihe_von($aktuell)['id'];
    $abendReihe = beispieldaten_reihe_abend();
    $abend = (int)$f['bd']['abend']['id'];
    $vorjahr = (int)$f['bd']['vorjahr']['id'];
    $aw = va_rechte_auswahl();
    $nachId = array_column($aw['reihen'], null, 'id');
    pruefe(array_column($nachId[$winter]['va'], 'id') === [$aktuell], 'Auswahl: Reihe Wintersymposium nur mit der laufenden Veranstaltung (abgeschlossene fehlen)');
    pruefe(isset($nachId[$abendReihe]) && $nachId[$abendReihe]['va'] === [], 'Auswahl: Reihe ohne laufende Veranstaltung bleibt wählbar');
    pruefe(array_column($aw['ohne'], 'id') === [$sommer], 'Auswahl: Veranstaltung ohne Reihe unter „Ohne Reihe“');
    pruefe(isset(va_rechte_pruefen([])['fehler']['umfang']) && isset(va_rechte_pruefen(['umfang' => 'auswahl'])['fehler']['umfang']), 'Prüfung: nichts gewählt oder leere Auswahl abgelehnt');
    pruefe(va_rechte_pruefen(['umfang' => 'alle', 'va' => [$sommer]]) === ['werte' => ['alle' => true, 'va' => [], 'reihen' => []], 'fehler' => []], 'Prüfung: „Alle“ ohne Einzelrechte');
    $p = va_rechte_pruefen(['umfang' => 'auswahl', 'reihe' => [(string)$winter, '99999'], 'va' => [(string)$aktuell, (string)$sommer, '99999']]);
    pruefe($p['fehler'] === [] && $p['werte'] === ['alle' => false, 'va' => [$sommer], 'reihen' => [$winter]], 'Prüfung: Veranstaltung der gewählten Reihe fällt als Einzelrecht weg, Unbekanntes auch');
    $ada = (int)$f['bd']['admin'];
    pruefe(va_rechte_direkt($ada) === [$abend], 'Beispieldaten: Ada hat ein Einzelrecht am abgeschlossenen Fortbildungsabend');
    $h = feld_va_rechte('t', ['alle' => false, 'reihen' => [], 'va' => [$abend]], null, ['behalten' => va_rechte_abgeschlossen($ada)]);
    $behalten = va_rechte_abgeschlossen($ada);
    pruefe(array_column($behalten, 'id') === [$abend] && str_contains($h, 'Bleibt außerdem erhalten (abgeschlossen): ' . e($behalten[0]['name']) . '.'), 'Feld nennt die erhaltenen Rechte an abgeschlossenen Veranstaltungen');
    $p = va_rechte_pruefen(['umfang' => 'auswahl', 'va' => [$sommer]], $ada);
    pruefe($p['werte']['va'] === [$sommer, $abend], 'Bearbeiten: Recht an abgeschlossener Veranstaltung bleibt erhalten');
    $p = va_rechte_pruefen(['umfang' => 'auswahl', 'reihe' => [$abendReihe]], $ada);
    pruefe($p['werte'] === ['alle' => false, 'va' => [], 'reihen' => [$abendReihe]], 'Bearbeiten: mit ihrer Reihe fällt das Einzelrecht weg');
    $h = feld_va_rechte('t', null);
    pruefe(!str_contains($h, ' checked') && str_contains($h, 'Reihe Fortbildungsabend') && str_contains($h, 'Zurzeit keine laufende Veranstaltung') && str_contains($h, 'Ohne Reihe')
        && !str_contains($h, '>' . va_zeile($vorjahr)['kuerzel'] . '<') && str_contains($h, '>' . va_zeile($aktuell)['kuerzel'] . '<'), 'Feld: nichts vorgewählt, Reihen mit Veranstaltungen, abgeschlossene fehlen');
    $h = feld_va_rechte('t', ['alle' => false, 'reihen' => [$winter], 'va' => []], 'Fehler X');
    pruefe(str_contains($h, 'name="reihe[]" value="' . $winter . '" checked') && str_contains($h, 'value="' . $aktuell . '" data-reihe="' . $winter . '" checked') && str_contains($h, 'value="auswahl" checked')
        && str_contains($h, 'class="feldfehler" id="f-t">Fehler X'), 'Feld: Reihe gewählt hakt ihre Veranstaltungen an, Fehler am Feld');
}
