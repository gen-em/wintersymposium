<?php
declare(strict_types=1);

/* Testbereich: zusammengelegte Abläufe und kleine Helfer (AP-30 Unterpunkt 30f, Teil 2). */

function test_verschlankt(): void
{
    abschnitt('Kleine Helfer (AP-30, C-13 und C-14)');
    ['betreiber' => $ich] = test_frisch(['warteliste' => true]);
    pruefe(text_zeile("  Dr.\n Lea \t  Beispiel ") === 'Dr. Lea Beispiel' && text_zeile("  \n ") === '', 'text_zeile(): Umbrüche und mehrfacher Leerraum');
    pruefe(pfad_mit('/team/personen', ['q' => '', 'f' => null]) === '/team/personen' && pfad_mit('/x', ['t' => 0, 'q' => 'ä b']) === '/x?t=0&q=%C3%A4+b', 'pfad_mit(): Leeres fällt weg, 0 bleibt');
    $id = db_einfuegen('dozent', ['name' => 'Dora Beispiel', 'funktion' => '', 'kurzbio' => '', 'erstellt_am' => db_jetzt(), 'geaendert_am' => db_jetzt()]);
    pruefe(db_wert('SELECT name FROM dozent WHERE id = ?', [$id]) === 'Dora Beispiel' && in_array($id, db_ids('SELECT id FROM dozent'), true)
        && db_spalte('SELECT name FROM dozent WHERE id = ?', [$id]) === ['Dora Beispiel'] && db_ids('SELECT id FROM dozent WHERE id = 0') === [], 'db_einfuegen(), db_ids() und db_spalte()');

    abschnitt('Bremse für Links per Mail (AP-30, C-11)');
    $max = rate_grenze('link_ziel')['max'];
    $erlaubt = [];
    for ($i = 0; $i <= $max; $i++) {
        $erlaubt[] = rate_link_erlaubt('link:bremse@example.org');
    }
    pruefe($erlaubt === array_merge(array_fill(0, $max, true), [false]), $max . ' Absendungen je Adresse, die nächste wird abgewiesen');
    pruefe(rate_link_erlaubt('link:andere@example.org') && rate_link_erlaubt('link:dritte@example.org', 'anmelden'), 'andere Adressen gehen weiter');
    pruefe(db_zahl("SELECT fehlversuche FROM rate_limit WHERE topf = 'link_ip'") === $max + 2 && db_zahl("SELECT fehlversuche FROM rate_limit WHERE topf = 'anmelden'") === 1, 'jede Absendung zählt je Herkunft, auch die abgewiesene');
    pruefe(!rate_link_erlaubt('link:bremse@example.org', 'anmelden'), 'die Grenze je Adresse gilt über alle Formulare');

    abschnitt('Platzangebot: automatisch und vom Team gleich (AP-30, C-16)');
    $tid = test_termin('WS 01', '19:30');
    $tom = (int)beispieldaten_person('Warte')['id'];
    db_ausfuehren('DELETE FROM platz WHERE termin_id = ?', [$tid]);
    anm_platz_anlegen($tom, $tid, 'warte', time());
    $platz = db_zahl('SELECT id FROM platz WHERE anmeldung_id = ? AND termin_id = ?', [$tom, $tid]);
    $jetzt = min(time(), anm_grenze_ts() - va_zahl('nachrueck_frist_h') * 3600 - 60);
    $mails = [];
    foreach (['auto' => fn() => anm_sperre(fn() => anm_nachruecken($tid, $jetzt)) === 1, 'team' => fn() => team_angebot($platz, $jetzt) === null] as $art => $los) {
        db_ausfuehren('DELETE FROM mail_ausgang');
        db_ausfuehren("UPDATE platz SET status = 'warte', angebot_bis = NULL WHERE id = ?", [$platz]);
        $ok = $los();
        $m = db_zeilen('SELECT an, betreff, text FROM mail_ausgang');
        $mails[$art] = $ok && count($m) === 1 ? preg_replace('/t=[\w-]+/', 't=#', implode("\n", $m[0])) : null;
        $bis[$art] = db_wert('SELECT angebot_bis FROM platz WHERE id = ?', [$platz]);
    }
    pruefe($mails['auto'] !== null && $mails['auto'] === $mails['team'] && $bis['auto'] === $bis['team'], 'gleiche Mail, gleiche Frist');
}
