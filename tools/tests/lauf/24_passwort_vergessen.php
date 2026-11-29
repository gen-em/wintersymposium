<?php
declare(strict_types=1);

/* Testbereich: Passwort vergessen für noch nicht fertige Konten (E-83). */

function test_passwort_vergessen(): void
{
    abschnitt('Passwort vergessen: offene Team-Einladung (E-83)');
    test_frisch();
    $iris = beispieldaten_einladung_offen();
    $altHash = db_wert("SELECT token_hash FROM link WHERE art = 'konto' AND konto_id = ?", [$iris]);
    tk_passwort_vergessen('iris.offen@example.org');
    $m = test_mail_an('iris.offen@example.org');
    pruefe($m !== null && str_contains((string)$m['betreff'], 'Einladung in den Team-Bereich') && test_link_aus_mail('iris.offen@example.org', 'einrichten') !== '', 'Einladung mit Einrichtungslink neu geschickt');
    pruefe(str_contains((string)$m['text'], 'Rolle „Admin“'), 'Einladung nennt die Rolle');
    $links = db_zeilen("SELECT zweck, token_hash FROM link WHERE art = 'konto' AND konto_id = ?", [$iris]);
    pruefe(count($links) === 1 && $links[0]['zweck'] === 'einrichten' && $links[0]['token_hash'] !== $altHash, 'alter Einrichtungslink verfällt, ein neuer gilt');
    pruefe(konto_link_finden(test_link_aus_mail('iris.offen@example.org', 'einrichten')) !== null, 'neuer Link gilt für /einrichten');
    db_ausfuehren('DELETE FROM mail_ausgang');
    konto_aktiv_setzen($iris, false, null);
    tk_passwort_vergessen('iris.offen@example.org');
    pruefe(test_mail_an('iris.offen@example.org') === null, 'gesperrte Einladung: keine Mail');

    abschnitt('Passwort vergessen: unbestätigtes Teilnehmenden-Konto (E-83)');
    $nils = beispieldaten_nur_konto();
    tk_passwort_vergessen('nils.nurkonto@example.org');
    $m = test_mail_an('nils.nurkonto@example.org');
    $token = test_link_aus_mail('nils.nurkonto@example.org', 'konto/link');
    pruefe($m !== null && str_contains((string)$m['betreff'], 'bestätige dein Konto') && $token !== '', 'Bestätigungslink neu geschickt');
    pruefe(db_zahl("SELECT COUNT(*) FROM link WHERE art = 'konto' AND konto_id = ? AND zweck = 'bestaetigen'", [$nils]) === 1, 'nur ein Bestätigungslink gilt');
    // Aufräumen: Konto älter als die Linkdauer, aber mit frischem Link bleibt bis zu dessen Ablauf
    db_ausfuehren('UPDATE konto SET erstellt_am = ? WHERE id = ?', [db_zeit(time() - 3 * 86400), $nils]);
    pruefe(tk_aufraeumen(time()) === 0 && konto_laden($nils) !== null, 'Aufräumen: Konto mit gültigem neuem Link bleibt');
    pruefe(tk_aufraeumen(time() + TK_LINK_GUELTIG_S + 60) === 1 && konto_laden($nils) === null, 'nach Ablauf auch des neuen Links gelöscht');
    $nils = beispieldaten_nur_konto();
    tk_passwort_vergessen('nils.nurkonto@example.org');
    $r = tk_link_einloesen(test_link_aus_mail('nils.nurkonto@example.org', 'konto/link'));
    pruefe($r !== null && konto_laden($nils)['email_bestaetigt_am'] !== null, 'Link bestätigt das Konto');

    abschnitt('Passwort vergessen: unverändert für fertige Konten (E-83)');
    db_ausfuehren('DELETE FROM mail_ausgang');
    tk_passwort_vergessen('lea@example.org');
    pruefe(test_link_aus_mail('lea@example.org', 'konto/link') !== '' && !str_contains((string)test_mail_an('lea@example.org')['betreff'], 'bestätige dein Konto'), 'bestätigtes Konto: Passwort-Link');
    tk_passwort_vergessen(TEST_ADMIN);
    pruefe(str_contains((string)test_mail_an(TEST_ADMIN)['text'], '/einrichten?t=') && !str_contains((string)test_mail_an(TEST_ADMIN)['betreff'], 'Einladung'), 'Team-Konto mit Passwort: Passwort-Link, keine Einladung');
    tk_passwort_vergessen('niemand@example.org');
    pruefe(test_mail_an('niemand@example.org') === null, 'unbekannte Adresse: keine Mail');
}
