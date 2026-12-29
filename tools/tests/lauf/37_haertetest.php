<?php
declare(strict_types=1);

/* Testbereich: Funde aus dem Härtetest vor dem Anmeldestart (E-109). Mit Anfragen: http_bereich_haertetest(). */

function test_haertetest(): void
{
    test_frisch();

    abschnitt('Wartezeit bis zum Absenden (E-109 (4))');
    pruefe(str_contains(spam_felder(), 'data-warten="' . SPAM_MINDESTDAUER_S . '"'), 'frisches Formular: volle Mindestdauer');
    $_POST['zeit'] = spam_stempel(time() - 60);
    pruefe(str_contains(spam_felder(), 'data-warten="0"'), 'nach einem Eingabefehler: sofort');
    $_POST = [];

    abschnitt('Grenzen je Herkunft (E-109 (1))');
    pruefe(rate_grenze('anmelden')['max'] >= 100 && rate_grenze('link_ip')['max'] >= 50 && rate_grenze('adresse_ip')['max'] === 10 && rate_grenze('link_ziel')['max'] === 3, 'je Netz weit, je Adresse und beim Ändern der Adresse eng');
    pruefe(spam_stau('anmeldung', 'anmelden') === null && !db_gibt_es('SELECT COUNT(*) FROM rate_limit'), 'spam_stau() zählt selbst nicht');

    abschnitt('Liste für das Symposium (E-109 (5))');
    $l = export_termine('termin', '', 0);
    $fest = team_termin_personen(0)['fest'];
    pruefe($l !== null && $l['name'] === 'symposium' && count($l['zeilen']) === count($fest) && $fest !== [], 'alle mit Platz beim Symposium');
    $namen = array_column(array_filter($fest, fn($p) => $p['anm_status'] === 'unbestaetigt'), 'nachname');
    $offen = array_column(array_filter($l['zeilen'], fn($z) => str_contains($z[1], 'Mail nicht bestätigt')), 2);
    pruefe($namen === $offen, 'wer die Mail nicht bestätigt hat, ist gekennzeichnet');
    $alle = export_termine('termine', '', 0);
    pruefe($alle !== null && !in_array(anm_termin_text(0), array_column($alle['zeilen'], 0), true), 'die Listen je Workshop bleiben ohne das Symposium');

    abschnitt('Anmeldung mit leerem Konto-Profil (E-109 (7))');
    $kid = beispieldaten_nur_konto();
    db_ausfuehren('UPDATE konto SET email_bestaetigt_am = ? WHERE id = ?', [db_jetzt(), $kid]);
    $daten = anm_daten_pruefen(['vorname' => 'Nils', 'nachname' => 'Nurkonto', 'email' => 'nils.nurkonto@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'Klinik Nord', 'essen' => 'egal', 'efn' => '']);
    pruefe($daten['fehler'] === [], 'Angaben gültig');
    anm_anlegen($daten['werte'], anm_wahl_lesen([]), false, null, false, konto_laden($kid));
    $konto = konto_laden($kid);
    pruefe($konto['berufsgruppe'] === 'Pflege/MFA' && $konto['institution'] === 'Klinik Nord', 'Berufsgruppe und Institution stehen danach im Konto');

    abschnitt('Texte (E-109 (6))');
    $x = anm_daten_pruefen(['vorname' => '', 'nachname' => ''])['fehler'];
    pruefe($x['vorname'] === 'Bitte gib deinen Vornamen an.' && $x['nachname'] === 'Bitte gib deinen Nachnamen an.', 'Vornamen und Nachnamen');
}
