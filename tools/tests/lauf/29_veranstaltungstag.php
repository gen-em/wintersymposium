<?php
declare(strict_types=1);

/* Testbereich: Veranstaltungstag und Bescheinigungen (AP-30 Unterpunkt 30c, E-99) – Versand, Bescheinigung nach dem Abschluss, Warteliste, Namen in Listen, Essen, Speichern durch das Team, Programm, Sicherung. */

/** Schein-Mailserver (smtp_schein.php) starten; gibt [Prozess, Port, Protokolldatei] zurück. */
function test_veranstaltungstag_smtp(string $pem, string $art): array
{
    $protokoll = tempnam(sys_get_temp_dir(), 'wssmtp');
    $p = proc_open([PHP_BINARY, dirname(__DIR__) . '/smtp_schein.php', $pem, $protokoll, $art], [1 => ['pipe', 'w']], $rohre);
    return [$p, (int)fgets($rohre[1]), $protokoll];
}

/** Zahl der Datenbankabfragen, die $fn auslöst (Zähler der Verbindung; seine eigene Abfrage zählt nicht mit). */
function test_veranstaltungstag_abfragen(callable $fn): int
{
    $stand = fn(): int => (int)(db_zeile("SHOW SESSION STATUS LIKE 'Questions'")['Value'] ?? 0);
    $leer = -$stand() + $stand(); // was das Zählen selbst kostet
    $vor = $stand();
    $fn();
    return $stand() - $vor - $leer;
}

function test_veranstaltungstag(): void
{
    abschnitt('Aktuelle Veranstaltung nur einmal lesen (AP-30)');
    $f = test_frisch();
    va_zwischenspeicher_leeren();
    va_aktuell_id();
    pruefe(test_veranstaltungstag_abfragen(fn() => [va_aktuell_id(), va_aktuell_id()]) === 0, 'zweites Mal ohne Datenbankabfrage');
    va_abschliessen(1, null);
    va_mit(1, function (): void {
        pruefe(va_aktuell_id() === null && test_veranstaltungstag_abfragen(fn() => va_aktuell_id()) === 0, 'nach dem Abschließen: keine aktuelle, auch das ist gemerkt');
    });
    $neu = (int)va_anlegen('wintersymposium2028', 'Wintersymposium 2028', null, null, va_reihe_von(1)['id'])['id'];
    pruefe(va_aktuell_machen($neu, null) === null && va_aktuell_id() === $neu, 'neue aktuelle Veranstaltung gilt sofort');

    abschnitt('Vorrang im Versand (AP-30, E-99)');
    $f = test_frisch(['beispiel' => false]);
    beispieldaten_einstellungen();
    $ids = [];
    foreach (['Eins', 'Zwei', 'Drei'] as $vor) {
        $ids[] = (int)beispieldaten_person($vor)['id'];
    }
    mail_senden_faellige(50, 20.0);
    foreach ($ids as $id) {
        zertifikat_mail($id);
    }
    mail_vorlage_einreihen('code@example.org', 'zugang', ['vorname' => 'Lea', 'link' => 'https://example.org/link?t=x', 'gueltig' => 'gleich']);
    mail_senden_faellige(1, 20.0);
    pruefe(db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE an = 'code@example.org'") === 0 && test_mail_an('eins@example.org')['status'] === 'offen', 'Einmal-Link überholt die Bescheinigungs-Mails, die schon warten');
    $cfgDatei = konfig_datei();
    $cfgAlt = (string)file_get_contents($cfgDatei);
    $cfg = require $cfgDatei;
    $cfg['mail'] = ['modus' => 'datei', 'tageslimit' => mail_heute_gesendet()];
    file_put_contents($cfgDatei, '<?php return ' . var_export($cfg, true) . ';');
    konfig_verwerfen();
    mail_vorlage_einreihen('code2@example.org', 'zugang', ['vorname' => 'Lea', 'link' => 'https://example.org/link?t=x', 'gueltig' => 'gleich']);
    $e = mail_senden_faellige(50, 20.0);
    pruefe($e['gesendet'] === 1 && $e['wartet'] === 3, 'Tageslimit erreicht: Bescheinigungen warten, der Einmal-Link geht raus');
    $e = mail_senden_faellige(50, 20.0, time() + 86400);
    pruefe($e['wartet'] === 0, 'am nächsten Tag gehen sie raus');
    file_put_contents($cfgDatei, $cfgAlt);
    konfig_verwerfen();

    abschnitt('Mailserver antwortet nicht rechtzeitig (AP-30)');
    $schluessel = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_x509_export(openssl_csr_sign(openssl_csr_new(['commonName' => 'localhost'], $schluessel), null, $schluessel, 2), $zert);
    openssl_pkey_export($schluessel, $privat);
    $pem = tempnam(sys_get_temp_dir(), 'wspem');
    file_put_contents($pem, $zert . $privat);
    $caVorher = getenv('SSL_CERT_FILE');
    putenv('SSL_CERT_FILE=' . $pem);
    // Alle Server gleichzeitig, damit der Test kurz bleibt
    $server = [];
    foreach (['sofort', 'langsam', 'stumm', 'weg'] as $art) {
        $server[$art] = test_veranstaltungstag_smtp($pem, $art);
    }
    $c = fn(string $art): array => ['host' => 'localhost', 'port' => $server[$art][1], 'verschluesselung' => 'ssl', 'benutzer' => '', 'passwort' => '', 'absender' => 'anmeldung@example.org'];
    $anzahl = fn(string $art): int => count(file($server[$art][2]) ?: []);
    pruefe(smtp_senden($c('sofort'), 'lea@example.org', "Subject: x\r\n\r\nHallo") === null && $anzahl('sofort') === 1, 'Server antwortet sofort: gesendet');
    $uebertragen = 0;
    pruefe(smtp_senden($c('langsam'), 'lea@example.org', "Subject: x\r\n\r\nHallo", 20, function () use (&$uebertragen): void {
        $uebertragen++;
    }) === null && $anzahl('langsam') === 1 && $uebertragen === 1, 'Server antwortet erst nach 6 Sekunden: gilt als gesendet, nicht als Fehler');
    pruefe(smtp_senden($c('stumm'), 'lea@example.org', "Subject: x\r\n\r\nHallo", 1) === MAIL_ANNAHME_OFFEN, 'Server antwortet nie: Annahme unklar');
    $f1 = smtp_senden($c('weg'), 'lea@example.org', "Subject: x\r\n\r\nHallo", 1);
    pruefe($f1 !== null && $f1 !== MAIL_ANNAHME_OFFEN, 'Verbindung nach der Übertragung zu: Fehler mit neuem Versuch');
    foreach ($server as [$p, , $protokoll]) {
        proc_terminate($p);
        proc_close($p);
        @unlink($protokoll);
    }
    putenv($caVorher === false ? 'SSL_CERT_FILE' : 'SSL_CERT_FILE=' . $caVorher);
    @unlink($pem);
    db_ausfuehren('DELETE FROM mail_ausgang');
    mail_einreihen('a@example.org', 'A', 'a');
    mail_einreihen('b@example.org', 'B', 'b');
    db_ausfuehren("UPDATE mail_ausgang SET status = 'sendet', versuche = 1, naechster_versuch = ?, fehler = IF(an = 'a@example.org', ?, NULL)", [db_zeit(time() - 700), MAIL_ANNAHME_OFFEN]);
    mail_senden_faellige(50, 20.0);
    pruefe(test_mail_an('a@example.org')['status'] === 'fehler' && test_mail_an('b@example.org') === null, 'Lauf bricht ab: übertragene Mail geht nicht noch einmal, eine andere schon');
    db_ausfuehren('DELETE FROM mail_ausgang');
    mail_einreihen('c@example.org', 'C', 'c');
    db_ausfuehren("UPDATE mail_ausgang SET status = 'sendet', versuche = 9, naechster_versuch = ?", [db_zeit(time() - 700)]);
    mail_senden_faellige(50, 20.0);
    pruefe(test_mail_an('c@example.org')['status'] === 'fehler', 'immer wieder abgebrochen: nach den üblichen Versuchen ist Schluss');

    abschnitt('Bescheinigung ohne Konto nach dem Abschluss (AP-30)');
    $f = test_frisch();
    $paula = $f['bd']['anmeldungen']['paula'];
    db_ausfuehren('UPDATE anmeldung SET zertifikat_am = ? WHERE id = ?', [db_jetzt(), $paula]);
    va_abschliessen(1, null);
    db_ausfuehren('DELETE FROM mail_ausgang');
    anm_link_anfordern('paula@example.org');
    $m = test_mail_an('paula@example.org');
    pruefe($m !== null && str_contains($m['text'], 'Teilnahmebescheinigung') && !str_contains($m['text'], 'siehst und änderst'), 'Veranstaltung abgeschlossen: Link zur Bescheinigung per Mail');
    $neu = (int)va_anlegen('wintersymposium2028', 'Wintersymposium 2028', null, null, va_reihe_von(1)['id'])['id'];
    va_aktuell_machen($neu, null);
    va_kontext($neu);
    einstellung_setzen('veranstaltung_kurz', 'Wintersymposium 2028');
    foreach (['vorher' => 3, 'offen' => -3] as $was => $tage) {
        einstellung_setzen('anmeldung_start', gmdate('Y-m-d H:i:s', time() + $tage * 86400));
        einstellung_setzen('veranstaltung_datum', gmdate('Y-m-d', time() + 200 * 86400));
        va_zwischenspeicher_leeren();
        va_kontext($neu);
        db_ausfuehren('DELETE FROM mail_ausgang');
        anm_link_anfordern('paula@example.org');
        $m = test_mail_an('paula@example.org');
        preg_match_all('~/link\?t=([A-Za-z0-9_-]{43})~', (string)($m['text'] ?? ''), $links);
        $zu = array_map(fn($t) => (int)(anm_link_finden($t)['anmeldung_id'] ?? anm_link_finden($t)['objekt_id'] ?? 0), $links[1]);
        pruefe(anm_zeitraum() === $was && str_contains((string)($m['text'] ?? ''), 'eilnahmebescheinigung') && in_array($paula, $zu, true), 'neue Veranstaltung, Anmeldung ' . ($was === 'vorher' ? 'noch nicht offen' : 'offen') . ': Link zur früheren Bescheinigung in der Mail');
        pruefe(str_contains((string)$m['text'], 'Anmeldeformular') === ($was === 'offen') || count($links[1]) === ($was === 'offen' ? 2 : 1), $was === 'offen' ? 'dazu der Link zum vorausgefüllten Formular' : 'nur dieser Link');
    }
    pruefe(va_id() === $neu, 'danach weiter im Kontext der aktuellen Veranstaltung');
    db_ausfuehren('DELETE FROM mail_ausgang');
    anm_link_anfordern('unbekannt@example.org');
    anm_link_anfordern('tom@example.org');
    pruefe(test_mail_an('unbekannt@example.org') === null, 'unbekannte Adresse: keine Mail');
    pruefe(zertifikat_frueher_per_email('tom@example.org') === null && zertifikat_frueher_per_email('PAULA@example.org ')['id'] == $paula, 'nur freigeschaltete Bescheinigungen, Schreibweise der Adresse egal');

    abschnitt('Warteliste statt „bestätigt“ (AP-30)');
    $f = test_frisch();
    einstellung_setzen('veranstaltung_kapazitaet', (string)anm_belegt(0));
    va_zwischenspeicher_leeren();
    $w = beispieldaten_person('Wartet', [], [], false);
    $r = anm_link_einloesen(anm_link_erzeugen((int)$w['id'], 'bestaetigen', time() + 3600));
    $m = test_mail_an('wartet@example.org');
    pruefe(str_starts_with($m['betreff'], 'Warteliste') && !str_contains($m['betreff'], 'ist bestätigt') && str_contains($m['text'], 'noch keinen Platz'), 'Mail nach dem Bestätigen: Warteliste schon im Betreff');
    pruefe(str_contains($r['meldung'], 'Warteliste') && str_contains((string)$m['html'], 'Du stehst auf der Warteliste'), 'Meldung auf der Seite und Überschrift der Mail ebenso');
    $w2 = beispieldaten_person('Vonhand', [], [], false);
    team_bestaetigen((int)$w2['id'], true, $f['admin']);
    pruefe(str_starts_with(test_mail_an('vonhand@example.org')['betreff'], 'Warteliste'), 'auch von Hand bestätigt');
    einstellung_setzen('veranstaltung_kapazitaet', '500');
    va_zwischenspeicher_leeren();
    $p = beispieldaten_person('Platzda', [], [], false);
    $r = anm_link_einloesen(anm_link_erzeugen((int)$p['id'], 'bestaetigen', time() + 3600));
    pruefe(str_contains(test_mail_an('platzda@example.org')['betreff'], 'ist bestätigt') && $r['meldung'] === 'Danke, deine Anmeldung ist bestätigt.', 'mit Platz unverändert');

    abschnitt('Namen mit Umlauten und Akzenten (AP-30)');
    $f = test_frisch();
    einstellung_setzen('veranstaltung_kapazitaet', '500');
    va_zwischenspeicher_leeren();
    $ak = beispieldaten_akzente();
    $nachnamen = array_keys($ak);
    $reihe = fn(array $namen): array => array_values(array_intersect($namen, $nachnamen));
    $db = array_column(db_zeilen('SELECT nachname FROM anmeldung WHERE veranstaltung_id = ? ORDER BY nachname, vorname', [va_id()]), 'nachname');
    pruefe($reihe($db) === $nachnamen, 'so sortiert die Datenbank');
    $gemischt = array_map(fn($n) => ['anm' => anm_laden($ak[$n])], array_reverse($nachnamen));
    pruefe(array_map(fn($e) => $e['anm']['nachname'], tn_sortieren($gemischt, 'name')) === $nachnamen, 'Teilnahme-Liste: Älbler vor Doğan, Özdemir vor Šimek');
    $essen = export_erzeugen('essen');
    pruefe($reihe(array_map(fn($z) => current(array_intersect(array_merge(...array_map(fn($w) => explode(' ', str_replace(',', '', (string)$w)), $z)), $nachnamen)) ?: '', $essen['zeilen'])) === $nachnamen, 'Essensliste ebenso');
    pruefe(name_vergleich(['1e3', 'b'], ['1000', 'a']) !== 0 && name_vergleich(['Meyer', 'Anna'], ['meyer', 'Berta']) < 0, 'Zahlen zählen als Text, Großschreibung egal');
    pruefe(name_grund('Đorđe Kovačević, Łucja Müßig, Nguyễn') === 'Dorde Kovacevic, Lucja Mussig, Nguyen', 'name_grund');
    $pdf = test_pdf_text(export_pdf(export_erzeugen('teilnehmende')));
    foreach (['Doğan', 'İnanç', 'Kovačević', 'Đorđe', 'Šimek', 'Jiří', 'Wałęsa', 'Łucja', 'Özdemir', 'Şule'] as $n) {
        if (!str_contains($pdf, $n)) {
            pruefe(false, 'PDF-Liste enthält ' . $n);
        }
    }
    pruefe(str_contains($pdf, 'Doğan') && str_contains($pdf, 'Kovačević') && str_contains($pdf, 'Şule'), 'Teilnehmendenliste als PDF: Doğan, Kovačević, Şule richtig geschrieben');
    pruefe(str_contains($pdf, 'Nguyễn') && str_contains($pdf, 'Thi') && !str_contains($pdf, 'Thị'), 'fehlt ein Zeichen der Schrift, steht der Grundbuchstabe da statt eines Kästchens');

    abschnitt('Essen zu bestellen (AP-30)');
    $f = test_frisch();
    $vor = team_essen_zahlen();
    $statVor = stat_daten('Pflege/MFA')['essen'];
    einstellung_setzen('veranstaltung_kapazitaet', (string)anm_belegt(0));
    va_zwischenspeicher_leeren();
    beispieldaten_person('Wartessen');
    pruefe(team_essen_zahlen() === $vor && stat_daten('Pflege/MFA')['essen'] === $statVor, 'Person auf der Warteliste zählt nicht mit (Übersicht und Statistik)');
    pruefe(array_sum(team_essen_zahlen()) === count(export_erzeugen('essen')['zeilen']), 'gleiche Zahl wie in der Essensliste zum Herunterladen');
    einstellung_setzen('veranstaltung_kapazitaet', '500');
    va_zwischenspeicher_leeren();
    beispieldaten_person('Mitessen');
    pruefe(team_essen_zahlen()['egal'] === $vor['egal'] + 1 && stat_daten()['essen'] === team_essen_zahlen(), 'mit Platz zählt sie');

    abschnitt('Team speichert, während die Person ändert (AP-30)');
    $f = test_frisch();
    $lea = $f['bd']['anmeldungen']['lea'];
    $angaben = fn(int $id): array => array_map('strval', array_intersect_key(anm_laden($id), array_flip(['vorname', 'nachname', 'email', 'berufsgruppe', 'beruf_sonstige', 'institution', 'efn', 'essen'])));
    $wahl = fn(int $id): array => anm_wahl_aus_plaetzen(anm_plaetze($id));
    $offen = ['stand' => team_anm_stand($lea)] + $angaben($lea);
    $wahlOffen = $wahl($lea);
    $essenNeu = anm_laden($lea)['essen'] === 'vegetarisch' ? 'kein' : 'vegetarisch';
    anm_essen_setzen($lea, $essenNeu);
    db_ausfuehren('DELETE FROM mail_ausgang');
    $r = team_anm_speichern($lea, ['institution' => 'Andere Klinik'] + $offen, $wahlOffen, false, true, $f['admin']);
    pruefe(isset($r['veraltet']) && anm_laden($lea)['essen'] === $essenNeu && anm_laden($lea)['institution'] !== 'Andere Klinik' && db_zahl('SELECT COUNT(*) FROM mail_ausgang') === 0, 'Essen inzwischen selbst geändert: nichts gespeichert, keine Mail');
    $offen = ['stand' => team_anm_stand($lea)] + $angaben($lea);
    $platz = db_zahl("SELECT termin_id FROM platz WHERE anmeldung_id = ? AND termin_id <> 0 AND status = 'fest' ORDER BY termin_id LIMIT 1", [$lea]);
    db_ausfuehren('DELETE FROM platz WHERE anmeldung_id = ? AND termin_id = ?', [$lea, $platz]);
    pruefe(isset(team_anm_speichern($lea, $offen, $wahlOffen, false, true, $f['admin'])['veraltet']) && db_zahl('SELECT COUNT(*) FROM platz WHERE anmeldung_id = ? AND termin_id = ?', [$lea, $platz]) === 0, 'Workshop inzwischen abgegeben: kommt nicht zurück');
    $offen = ['stand' => team_anm_stand($lea)] + $angaben($lea);
    $inst = anm_laden($lea)['institution'];
    $r = team_anm_speichern($lea, ['institution' => 'Halbe Klinik', 'essen' => 'egal'] + $offen, ['fest' => [test_workshop('WS 01') => 999999], 'warte' => []], false, true, $f['admin']);
    pruefe(isset($r['fehler']) && anm_laden($lea)['institution'] === $inst && anm_laden($lea)['essen'] === $essenNeu, 'Workshop geht nicht: auch Institution und Essen bleiben, wie sie waren');
    pruefe(team_anm_stand($lea) === $offen['stand'] && db_zahl('SELECT COUNT(*) FROM mail_ausgang') === 0, 'Stand unverändert, keine Mail');
    $r = team_anm_speichern($lea, ['institution' => 'Neue Klinik', 'essen' => 'egal'] + $offen, $wahl($lea), false, true, $f['admin']);
    pruefe(isset($r['ok']) && anm_laden($lea)['institution'] === 'Neue Klinik' && anm_laden($lea)['essen'] === 'egal' && db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE an = 'lea@example.org'") === 1, 'aktueller Stand: alles gespeichert, eine Mail');

    abschnitt('Formular nach einem Eingabefehler gleich wieder absenden (AP-30)');
    $t = 1_800_000_000;
    $erst = spam_stempel($t);
    pruefe(!spam_stempel_ok($erst, $t + 1) && spam_stempel_ok($erst, $t + SPAM_MINDESTDAUER_S), 'erstes Absenden: Mindestdauer wie bisher');
    $zweit = spam_stempel_weiter($erst, $t + 40);
    pruefe(spam_stempel_ok($zweit, $t + 41), 'nach einem Eingabefehler darf man sofort wieder absenden');
    pruefe(!spam_stempel_ok(spam_stempel_weiter($erst, $t + 1), $t + 1) && spam_stempel_ok(spam_stempel_weiter($erst, $t + 1), $t + SPAM_MINDESTDAUER_S), 'zu schnell abgeschickt: Die Zeit zählt ab dem ersten Aufruf');
    pruefe(spam_stempel_weiter('1.falsch', $t) === $erst && spam_stempel_weiter('', $t) === $erst && spam_stempel_weiter($erst, $t + SPAM_FORMULAR_GILT_S + 1) === spam_stempel($t + SPAM_FORMULAR_GILT_S + 1), 'gefälschter, leerer oder abgelaufener Stempel: beginnt neu');

    abschnitt('Termine mit vergebenen Plätzen bleiben (AP-30)');
    $f = test_frisch();
    [$ws1, $tid] = [test_workshop('WS 01'), test_termin('WS 01', '19:30')];
    $punkt = array_column(programm_arbeitsstand(), null, 'id')[$ws1];
    $form = fn(array $termine, string $typ = 'workshop'): array => ['typ' => $typ, 'titel' => $punkt['titel'], 'kuerzel' => $punkt['kuerzel'], 'beginn' => '', 'ende' => '',
        't_id' => array_column($termine, 'id'), 't_beginn' => array_column($termine, 'beginn'), 't_ende' => array_column($termine, 'ende'), 't_plaetze' => array_column($termine, 'plaetze')];
    pruefe(termin_belegt($tid) > 0 && programm_punkt_pruefen($form($punkt['termine']), $ws1)['fehler'] === [], 'Workshop mit Buchungen unverändert speichern geht');
    $ohne = array_values(array_filter($punkt['termine'], fn($x) => (int)$x['id'] !== $tid));
    $leer = array_map(fn($x) => (int)$x['id'] === $tid ? ['id' => $tid, 'beginn' => '', 'ende' => '', 'plaetze' => ''] : $x, $punkt['termine']);
    pruefe(str_contains(programm_punkt_pruefen($form($ohne), $ws1)['fehler']['termine'] ?? '', '19:30'), 'Termin fehlt im Formular: abgelehnt, Meldung nennt den Termin');
    pruefe(isset(programm_punkt_pruefen($form($leer), $ws1)['fehler']['termine']), 'Zeile geleert: abgelehnt');
    pruefe(str_contains(programm_punkt_pruefen(['beginn' => '19:30', 'ende' => '20:00'] + $form($punkt['termine'], 'vortrag'), $ws1)['fehler']['typ'] ?? '', 'umbuchen'), 'aus dem Workshop einen Vortrag machen: abgelehnt');
    db_ausfuehren('DELETE FROM platz WHERE termin_id = ?', [$tid]);
    pruefe(!isset(programm_punkt_pruefen($form($ohne), $ws1)['fehler']['termine']), 'ohne Buchungen lässt sich der Termin entfernen');

    abschnitt('Neue Uhrzeit eines gebuchten Workshops (AP-30, E-99)');
    $f = test_frisch();
    pruefe(programm_neue_zeiten(programm_arbeitsstand())['kennung'] === '', 'nichts verlegt: nichts zu melden');
    [$t1, $t2] = [test_termin('WS 01', '19:30'), test_termin('WS 02', '20:30')];
    einstellung_setzen('workshop_limit', '5');
    va_zwischenspeicher_leeren();
    db_ausfuehren('DELETE FROM platz WHERE termin_id IN (?, ?)', [$t1, $t2]);
    $beide = (int)beispieldaten_person('Beide', [test_workshop('WS 01') => $t1, test_workshop('WS 02') => $t2])['id'];
    $einer = (int)beispieldaten_person('Einer', [test_workshop('WS 01') => $t1])['id'];
    $unb = (int)beispieldaten_person('Unbest', [test_workshop('WS 01') => $t1], [], false)['id'];
    db_ausfuehren('DELETE FROM mail_ausgang');
    $termin2 = anm_termin($t2);
    db_ausfuehren('UPDATE workshop_termin SET beginn = ?, ende = ? WHERE id = ?', [$termin2['beginn'], $termin2['ende'], $t1]);
    $z = programm_neue_zeiten(programm_arbeitsstand());
    pruefe(array_keys($z['termine']) === [$t1] && $z['termine'][$t1]['personen'] === 3 && str_starts_with($z['termine'][$t1]['alt'], '19:30') && str_starts_with($z['termine'][$t1]['neu'], $termin2['beginn']), 'verlegter Termin mit alter und neuer Zeit und Zahl der Personen');
    pruefe(count($z['personen'][$beide]['ueberschneidung']) === 1 && str_contains($z['personen'][$beide]['ueberschneidung'][0], 'WS 02') && $z['personen'][$einer]['ueberschneidung'] === [], 'Überschneidung nur bei der Person mit beiden Workshops');
    pruefe(programm_veroeffentlichen(null, '', true) !== [] && str_starts_with(anm_termin($t1)['beginn'], '19:30'), 'ohne die Liste gesehen zu haben: nicht veröffentlicht');
    pruefe(programm_veroeffentlichen(null, $z['kennung'], true, $nMails) === [] && $nMails === 2 && anm_termin($t1)['beginn'] === $termin2['beginn'], 'bestätigt: veröffentlicht, zwei Mails (Unbestätigte keine)');
    $m = test_mail_an('beide@example.org');
    pruefe(str_starts_with($m['betreff'], 'Neue Uhrzeit: WS 01') && str_contains($m['text'], 'statt 19:30') && str_contains($m['text'], 'überschneidet sich') && (int)$m['prio'] === MAIL_PRIO_SAMMEL, 'Mail nennt neue und alte Uhrzeit und die Überschneidung');
    pruefe(preg_match('/^- WS 01 .* · ' . $termin2['beginn'] . '–' . $termin2['ende'] . ':/mu', $m['text']) === 1, 'Übersicht in der Mail zeigt schon die neue Uhrzeit');
    pruefe(!str_contains(test_mail_an('einer@example.org')['text'], 'überschneidet') && test_mail_an('unbest@example.org') === null, 'ohne Überschneidung kein Warnhinweis');
    pruefe(programm_neue_zeiten(programm_arbeitsstand())['termine'] === [], 'danach nichts mehr offen');
    db_ausfuehren('UPDATE workshop_termin SET beginn = ?, ende = ? WHERE id = ?', ['19:30', '20:15', $t1]);
    db_ausfuehren('DELETE FROM mail_ausgang');
    pruefe(programm_veroeffentlichen(null, programm_neue_zeiten(programm_arbeitsstand())['kennung'], false, $nMails) === [] && $nMails === 0 && db_zahl('SELECT COUNT(*) FROM mail_ausgang') === 0, 'Haken weg: veröffentlicht ohne Mail');

    abschnitt('Sicherung nur, wenn sie vollständig ist (AP-30)');
    $f = test_frisch();
    $dateien = fn(): array => array_map('basename', glob(sicherung_ordner() . '/*') ?: []);
    $gut = sicherung_anlegen('Test');
    $vorher = $dateien();
    file_put_contents(foto_ordner() . '/dozent-notiz.jpg', 'keine Datei der App');
    $mitFremd = sicherung_anlegen('Test');
    pruefe(sicherung_pruefen($mitFremd) === null, 'fremde Datei im Bilderordner stört die Sicherung nicht');
    @unlink(foto_ordner() . '/dozent-notiz.jpg');
    sicherung_loeschen($mitFremd, null, false);
    // Voller Speicher: Dateien in einem Kindprozess auf wenige KB begrenzen
    $skript = '$t = null; require ' . var_export(dirname(__DIR__, 3) . '/server/bootstrap.php', true) . '; try { sicherung_anlegen("Test voll"); echo "angelegt"; } catch (SicherungFehler $ex) { echo "Fehler: " . $ex->getMessage(); }';
    $aus = (string)shell_exec('bash -c ' . escapeshellarg('trap "" XFSZ; ulimit -f 4; exec ' . escapeshellarg(PHP_BINARY) . ' -d display_errors=0 -r ' . escapeshellarg($skript)) . ' 2>/dev/null');
    pruefe(str_starts_with($aus, 'Fehler: ') && str_contains($aus, 'Speicherplatz'), 'Speicher voll: Fehler statt Erfolg');
    pruefe($dateien() === $vorher && sicherung_pruefen($gut) === null, 'keine halbe Datei übrig, die alte Sicherung ist noch da');
}
