<?php
declare(strict_types=1);

/* Testbereich: Archiv der Mailings, Datenschutz-Job, Newsletter bei neuer Konto-Adresse, laufende Jobs im Status (AP-30 Unterpunkt 30g, zweiter Teil, E-104). */

/** Mailing an alle Angemeldeten anlegen und in die Warteschlange stellen; gibt seine ID zurück. */
function test_archiv_mailing(string $betreff = 'Danke'): int
{
    $id = beispieldaten_mailing($betreff);
    db_ausfuehren('DELETE FROM mail_ausgang');
    rm_einreihen($id, null);
    return $id;
}

/** Zeile „Versand“ auf der Seite des Mailings, ohne Auszeichnung. */
function test_archiv_versand(int $id): string
{
    return trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(rm_versand_html(rm_laden($id))))));
}

/** Adressen der Empfängerliste eines Mailings, sortiert. */
function test_archiv_liste(int $id): array
{
    $l = array_column(rm_empfaenger_archiv($id), 'email');
    sort($l);
    return $l;
}

function test_archiv_umzug(): void
{
    $logAlt = ini_set('error_log', '/dev/null'); // erwartete Fehlschläge nicht ins Protokoll des Testlaufs

    abschnitt('Archiv der Mailings: Zahlen bleiben (AP-30, M-15)');
    $f = test_frisch();
    beispieldaten_angemeldete();
    ['lea' => $lea, 'paula' => $paula] = $f['bd']['anmeldungen'];
    anm_adresse_setzen($paula, 'unbekannt@example.org'); // diese Adresse lehnt der Schein-Mailserver ab
    $id = test_archiv_mailing();
    $alle = db_zahl('SELECT COUNT(*) FROM mail_ausgang');
    pruefe($alle === 10 && rm_fortschritt($id) === ['gesendet' => 0, 'wartet' => 10, 'fehler' => 0] && test_archiv_versand($id) === '0 gesendet · 10 warten (Tageslimit)', 'zu Beginn warten alle');
    // Bis zum Versand: eine Person storniert, eine ändert ihre Adresse
    $storno = db_zeile("SELECT id, email FROM anmeldung WHERE email = 'stella.studi@example.org'");
    anm_stornieren((int)$storno['id']);
    anm_adresse_setzen($lea, 'lea.neu@example.org');
    db_ausfuehren('DELETE FROM mail_ausgang WHERE rundmail_id IS NULL');
    $pem = test_mailausgang_zertifikat();
    $empfaenger = [];
    test_mailausgang_mit_server($pem, 'empfaenger', function (string $protokoll) use (&$empfaenger): void {
        mail_senden_faellige(50, 20.0);
        $empfaenger = file($protokoll) ?: [];
    });
    rm_job(time());
    pruefe(str_contains(implode('', $empfaenger), 'lea.neu@example.org') && !str_contains(implode('', $empfaenger), 'lea@example.org'), 'Adresse vor dem Versand geändert: geht an die neue');
    $liste = test_archiv_liste($id);
    pruefe(count($liste) === 9 && in_array('lea.neu@example.org', $liste, true) && !in_array('lea@example.org', $liste, true) && !in_array($storno['email'], $liste, true), 'Empfängerliste: neue Adresse, wer vorher storniert hat, steht nicht darin');
    pruefe((int)rm_laden($id)['empfaenger_zahl'] === 9 && rm_fortschritt($id) === ['gesendet' => 8, 'wartet' => 0, 'fehler' => 1] && test_archiv_versand($id) === '8 gesendet · 1 Fehler', 'Zahlen stimmen mit der Liste überein');
    mail_aufraeumen(time() + 31 * 86400);
    pruefe(db_zahl('SELECT COUNT(*) FROM mail_ausgang WHERE rundmail_id = ?', [$id]) === 0 && rm_laden($id)['status'] === 'gesendet' && test_archiv_versand($id) === '8 gesendet · 1 Fehler', 'nach 30 Tagen, ohne Warteschlange: dieselben Zahlen (Fall a)');

    abschnitt('Archiv der Mailings: erneut senden, abbrechen, alte Mailings (AP-30, M-15)');
    $id = test_archiv_mailing('Zweites');
    test_mailausgang_mit_server($pem, 'empfaenger', fn() => mail_senden_faellige(50, 20.0));
    rm_job(time());
    pruefe(rm_fortschritt($id) === ['gesendet' => 8, 'wartet' => 0, 'fehler' => 1], 'eine Mail ist gescheitert');
    anm_adresse_setzen($paula, 'paula@example.org');
    db_ausfuehren('DELETE FROM mail_ausgang WHERE rundmail_id IS NULL');
    pruefe(mail_erneut_senden(null) === 1 && rm_fortschritt($id) === ['gesendet' => 8, 'wartet' => 1, 'fehler' => 0] && test_archiv_versand($id) === '8 gesendet · 1 warten (Tageslimit)', 'erneut senden: zählt wieder als wartend');
    mail_senden_faellige(50, 20.0);
    mail_aufraeumen(time() + 31 * 86400);
    pruefe(rm_fortschritt($id) === ['gesendet' => 9, 'wartet' => 0, 'fehler' => 0] && test_archiv_versand($id) === 'vollständig gesendet' && in_array('paula@example.org', test_archiv_liste($id), true), 'danach vollständig, an die berichtigte Adresse');
    $id = test_archiv_mailing('Abgebrochen');
    mail_senden_faellige(3, 20.0);
    pruefe(rm_abbrechen($id, $f['betreiber']) !== null && (int)rm_laden($id)['empfaenger_zahl'] === 3 && test_archiv_versand($id) === '3 gesendet', 'abgebrochen: nur wer sie bekommen hat');
    // Mail hängt beim Senden und gilt danach als gescheitert
    $id = test_archiv_mailing('Hängt');
    db_ausfuehren("UPDATE mail_ausgang SET status = 'sendet', fehler = ?, naechster_versuch = ? ORDER BY id LIMIT 2", [MAIL_ANNAHME_OFFEN, db_zeit(time() - 3600)]);
    mail_senden_faellige(50, 20.0);
    pruefe(rm_fortschritt($id) === ['gesendet' => 7, 'wartet' => 0, 'fehler' => 2], 'zwei hängen geblieben: beide als Fehler gezählt');
    db_ausfuehren('UPDATE rundmail SET gesendet_zahl = NULL, fehler_zahl = NULL WHERE id = ?', [$id]);
    pruefe(test_archiv_versand($id) === 'Zahlen nicht mehr vorhanden', 'Mailing aus der Zeit davor: sagt, dass die Zahlen fehlen');

    abschnitt('Migration: Zahlen bestehender Mailings (AP-30, M-15)');
    test_frisch();
    beispieldaten_angemeldete();
    $jung = test_archiv_mailing('Jung');
    mail_senden_faellige(6, 20.0);
    db_ausfuehren("UPDATE mail_ausgang SET status = 'fehler', fehler = 'Server antwortete 550' WHERE status = 'offen' ORDER BY id LIMIT 1");
    db_ausfuehren('DELETE FROM mail_ausgang WHERE status = ? ORDER BY id DESC LIMIT 1', ['offen']); // vor dem Versand storniert
    $alt = (int)db_wert("SELECT id FROM rundmail WHERE status = 'gesendet' LIMIT 1");
    $entwurf = (int)db_wert("SELECT id FROM rundmail WHERE status = 'entwurf' LIMIT 1");
    db()->exec('ALTER TABLE rundmail DROP COLUMN gesendet_zahl, DROP COLUMN fehler_zahl');
    db_ausfuehren('DELETE FROM schema_migration WHERE nr >= 30');
    migration_anwenden();
    pruefe(rm_fortschritt($jung) === ['gesendet' => 6, 'wartet' => 2, 'fehler' => 1] && (int)rm_laden($jung)['empfaenger_zahl'] === 9, 'junges Mailing: Zahlen aus dem Mail-Ausgang, auch mitten im Versand');
    mail_senden_faellige(50, 20.0);
    pruefe(rm_fortschritt($jung) === ['gesendet' => 8, 'wartet' => 0, 'fehler' => 1] && test_archiv_versand($alt) === 'Zahlen nicht mehr vorhanden' && rm_laden($entwurf)['gesendet_zahl'] === null, 'danach zählt es weiter; ältere Mailings nennen keine erfundenen Zahlen');

    abschnitt('Mailings nach dem Wiederherstellen einer Sicherung (AP-30, M-15 c)');
    $f = test_frisch();
    beispieldaten_angemeldete();
    $id = test_archiv_mailing('Unterbrochen');
    mail_senden_faellige(4, 20.0);
    $plan = beispieldaten_mailing('Geplant');
    rm_planen($plan, db_zeit(time() - 60), $f['betreiber']);
    $spaeter = beispieldaten_mailing('Später');
    rm_planen($spaeter, db_zeit(time() + 86400), $f['betreiber']);
    $s = sicherung_anlegen('Test');
    pruefe(wiederherstellung_starten($s, $f['betreiber']) === null, 'Sicherung eingespielt');
    $e = rm_job(time());
    pruefe($e['gestartet'] === 0 && rm_laden($plan)['status'] === 'entwurf' && rm_laden($spaeter)['status'] === 'geplant', 'geplantes Mailing, dessen Zeit vorbei ist: wieder Entwurf statt ein zweites Mal verschickt; spätere bleiben geplant');
    pruefe(rm_laden($id)['status'] === 'abgebrochen' && test_archiv_versand($id) === '4 gesendet · 6 nicht bekannt (Sicherung wiederhergestellt)', 'Mailing im Versand: nicht „vollständig gesendet“');
    pruefe(db_zahl("SELECT COUNT(*) FROM audit WHERE art = 'mailing' AND text LIKE '%Sicherung%'") === 2, 'beides steht im Protokoll');
    foreach (sicherung_liste() as $x) {
        sicherung_loeschen($x['name'], null);
    }

    abschnitt('Datenschutz-Job nach einer Dankesmail (AP-30, M-10)');
    test_frisch();
    $fr = beispieldaten_fristen();
    $dank = beispieldaten_dankesmail($fr['alt']);
    $vorher = count(test_archiv_liste($dank));
    $j = job_datenschutz(time());
    pruefe($vorher === 3 && $j['geleert'] === 2 && anm_laden($fr['ada'])['nachname'] === '' && anm_laden($fr['pia'])['nachname'] === '', 'beide Personen ohne Konto geleert, obwohl sie dasselbe Mailing bekommen haben');
    pruefe(array_filter(test_archiv_liste($dank)) === [2 => 'kai.alt@example.org'] && db_zahl("SELECT COUNT(*) FROM rundmail_empfaenger WHERE rundmail_id = ? AND (name LIKE '%Altdaten%' OR name LIKE '%Pflege%')", [$dank]) === 0, 'Empfängerliste: ihre Namen und Adressen sind weg, auch kein Platzhalter zu sehen');
    // Scheitert eine Person, laufen die übrigen und die anderen Fristen trotzdem
    test_frisch();
    $fr = beispieldaten_fristen();
    beispieldaten_dankesmail($fr['alt']);
    // Ihr Platzhalter ist in der Empfängerliste schon vergeben
    db_ausfuehren('UPDATE rundmail_empfaenger SET email = ? WHERE anmeldung_id = ?', ['geleert-' . $fr['ada'], $fr['kai']]);
    db_ausfuehren('UPDATE audit SET zeit = ?, text = ? ORDER BY id LIMIT 1', [db_zeit(time() - 20 * 31 * 86400), 'sehr alt']);
    $text = '';
    try {
        job_datenschutz(time());
    } catch (Throwable $ex) {
        $text = $ex->getMessage();
    }
    pruefe(anm_laden($fr['ada'])['nachname'] === 'Altdaten' && anm_laden($fr['pia'])['nachname'] === '' && db_zahl("SELECT COUNT(*) FROM audit WHERE text = 'sehr alt'") === 0, 'scheitert eine Person, sind die anderen geleert und das alte Protokoll gelöscht');
    pruefe(str_contains($text, 'Anmeldung ' . $fr['ada']) && !str_contains($text, 'Altdaten'), 'der Job meldet es (Status), mit Nummer statt Name');

    abschnitt('Newsletter zieht bei einer neuen Konto-Adresse mit (AP-30, E-103 (5), E-104)');
    $token = fn(string $url): string => substr((string)strrchr($url, '='), 1);
    // Bestätigte Listen einer Adresse; Lea steht im Datensatz schon auf der internen Liste
    $listen = function (string $email): string {
        $p = nl_person_per_email($email);
        $n = $p === null ? [] : nl_abo_namen((int)$p['id'], 'bestaetigt');
        sort($n);
        return implode(', ', $n);
    };
    $leas = 'Referierende (intern), Wintersymposium';
    $start = function () use (&$lw, &$la, &$leaKonto, &$lea): void {
        $f = test_frisch();
        ['lea' => $lea, 'lea_konto' => $leaKonto] = $f['bd']['anmeldungen'];
        $ls = array_column(nl_listen(), 'id', 'name');
        [$lw, $la] = [(int)$ls['Wintersymposium'], (int)$ls['Allgäu Akut']];
        beispieldaten_newsletter_eintrag('lea@example.org', 'Lea', [$lw]);
        ctx_setzen('team_konto_zeile', konto_laden($f['betreiber']));
    };
    $start();
    $pid = (int)nl_person_per_email('lea@example.org')['id'];
    $alterLink = nl_link_erzeugen($pid, 'verwalten');
    tk_link_einloesen($token(tk_link($leaKonto, 'email', 'lea.neu@example.org')['url']));
    pruefe($listen('lea.neu@example.org') === $leas && nl_person_per_email('lea@example.org') === null, 'neue Adresse selbst bestätigt: Eintrag zieht sofort um');
    $l = nl_link_finden($alterLink, 'verwalten');
    pruefe($l !== null && nl_link_adresse($l) === 'deine neue Adresse' && nl_link_adresse(nl_link_finden(nl_link_erzeugen($pid, 'verwalten'), 'verwalten')) === 'lea.neu@example.org', 'Abmeldelink aus alten Mails gilt weiter, nennt die neue Adresse aber nicht');
    anm_link_einloesen(anm_link_erzeugen($lea, 'email', time() + 3600, 'lea.drei@example.org'));
    pruefe($listen('lea.drei@example.org') === $leas, 'über einen Link der Anmeldung ebenso');

    // Beide Adressen stehen im Newsletter: zusammenführen
    $start();
    beispieldaten_newsletter_eintrag('lea@example.org', 'Lea', [$lw, $la], [], 'klinik');
    beispieldaten_newsletter_eintrag('lea.neu@example.org', '', [$la], [$lw], 'praeklinik');
    $rm = beispieldaten_mailing('Neues', 'nl:' . $lw);
    rm_einreihen($rm, null);
    $alterLink = nl_link_erzeugen((int)nl_person_per_email('lea@example.org')['id'], 'verwalten');
    tk_link_einloesen($token(tk_link($leaKonto, 'email', 'lea.neu@example.org')['url']));
    $p = nl_person_per_email('lea.neu@example.org');
    pruefe($listen('lea.neu@example.org') === 'Allgäu Akut, ' . $leas && nl_person_per_email('lea@example.org') === null && $p['vorname'] === 'Lea', 'neue Adresse stand schon im Newsletter: ein Eintrag mit allen bestätigten Listen');
    pruefe(nl_interessen_von((int)$p['id']) === 'klinik,praeklinik' && nl_link_finden($alterLink, 'verwalten') !== null, 'Interessen beider Einträge; alter Abmeldelink führt zum gemeinsamen Eintrag');
    db_ausfuehren('DELETE FROM mail_ausgang WHERE rundmail_id IS NULL');
    mail_senden_faellige(50, 20.0);
    pruefe(in_array('lea.neu@example.org', test_archiv_liste($rm), true) && rm_fortschritt($rm)['wartet'] === 0 && (int)rm_laden($rm)['empfaenger_zahl'] === rm_fortschritt($rm)['gesendet'], 'ein Newsletter, der gerade in der Warteschlange steht, kommt an der neuen Adresse an');

    // Das Team ändert die Adresse: erst nach dem Klick an der neuen
    $start();
    $a = array_map('strval', array_intersect_key(anm_laden($lea), array_flip(['vorname', 'nachname', 'berufsgruppe', 'beruf_sonstige', 'institution', 'efn', 'essen'])));
    $team = function (string $email) use (&$lea, $a): array {
        db_ausfuehren('DELETE FROM mail_ausgang');
        return team_anm_daten($lea, ['email' => $email] + $a, false);
    };
    pruefe($team('lea.team@example.org') === [] && $listen('lea@example.org') === $leas && nl_person_per_email('lea.team@example.org') === null, 'durch das Team geändert: Newsletter geht vorerst weiter an die alte Adresse');
    $mail = test_mail_an('lea.team@example.org');
    $t1 = test_link_aus_mail('lea.team@example.org', 'newsletter/bestaetigen');
    pruefe($t1 !== '' && str_contains((string)$mail['text'], 'Wintersymposium') && str_contains((string)$mail['text'], NL_EINWILLIGUNG) && !str_contains((string)$mail['text'], 'lea@example.org') && str_contains((string)$mail['html'], '>Newsletter bestätigen</a>'), 'neue Adresse bekommt eine Bestätigungsmail, ohne die alte zu nennen');
    pruefe($team('lea.richtig@example.org') === [] && nl_bestaetigen($t1) === null, 'Tippfehler berichtigt: der erste Link gilt nicht mehr');
    $t2 = test_link_aus_mail('lea.richtig@example.org', 'newsletter/bestaetigen');
    pruefe($t2 !== '' && count(nl_umzuege_an('lea.richtig@example.org')) === 1 && nl_umzuege_an('lea.team@example.org') === [], 'die berichtigte Adresse bekommt den neuen');
    pruefe((nl_bestaetigen($t2)['email'] ?? '') === 'lea.richtig@example.org' && $listen('lea.richtig@example.org') === $leas && nl_person_per_email('lea@example.org') === null && nl_umzuege_an('lea.richtig@example.org') === [], 'nach dem Klick zieht der Newsletter um');
    pruefe(nl_bestaetigen($t2) === null, 'der Link gilt einmal');
    $team('lea.hin@example.org');
    pruefe($team('lea.richtig@example.org') === [] && test_link_aus_mail('lea.richtig@example.org', 'newsletter/bestaetigen') === '' && $listen('lea.richtig@example.org') === $leas && nl_umzuege_an('lea.hin@example.org') === [], 'zurück auf die Adresse, an die der Newsletter schon geht: keine Mail nötig');
    $team('lea.hin@example.org');
    tk_link_einloesen($token(tk_link($leaKonto, 'email', 'lea.selbst@example.org')['url']));
    pruefe($listen('lea.selbst@example.org') === $leas && nl_person_per_email('lea.richtig@example.org') === null, 'danach selbst geändert und bestätigt: zieht direkt dorthin');
    nl_abmelden((int)nl_person_per_email('lea.selbst@example.org')['id']);
    pruefe($team('lea.ende@example.org') === [] && test_mail_an('lea.ende@example.org') === null, 'ohne Newsletter: keine Mail');
    // Team-Konto, von BetreiberInnen geändert
    $olaf = beispieldaten_team_anmeldung()['konto'];
    beispieldaten_newsletter_eintrag('olaf.orga@example.org', 'Olaf', [$lw]);
    pruefe(konto_adresse_aendern($olaf, 'olaf.neu@example.org', null) === null && $listen('olaf.orga@example.org') === 'Wintersymposium' && nl_bestaetigen(test_link_aus_mail('olaf.neu@example.org', 'newsletter/bestaetigen')) !== null && $listen('olaf.neu@example.org') === 'Wintersymposium', 'Adresse eines Team-Kontos: ebenfalls erst nach dem Klick');
    ctx_weg('team_konto_zeile');

    abschnitt('Status: laufender Job (AP-30)');
    test_frisch(['beispiel' => false]);
    $zweite = test_restliche_verbindung();
    pruefe(!jobs_laeuft(), 'es läuft keiner');
    $zweite->query('SELECT GET_LOCK(' . $zweite->quote(db_sperrname('jobs')) . ', 0)');
    pruefe(jobs_laeuft(), 'läuft gerade einer, gilt er nicht als abgebrochen');
    $zweite = null;

    abschnitt('Wartungsseite während einer Auslieferung (AP-30)');
    $datei = auslieferung_datei();
    pruefe(!auslieferung_laeuft() && dirname($datei) === dirname(konfig_datei()), 'ohne Sperrdatei neben der config.php: normaler Betrieb');
    touch($datei);
    pruefe(auslieferung_laeuft(), 'Sperrdatei da: Wartung');
    touch($datei, time() - AUSLIEFERUNG_HOECHSTENS_S - 1);
    clearstatcache();
    pruefe(!auslieferung_laeuft(), 'Auslieferung abgebrochen: nach fünf Minuten gilt die Datei nicht mehr');
    unlink($datei);

    @unlink($pem);
    ini_set('error_log', (string)$logAlt);
}
