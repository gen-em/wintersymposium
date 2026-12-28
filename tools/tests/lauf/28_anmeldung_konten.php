<?php
declare(strict_types=1);

/* Testbereich: Anmeldung und Konten (AP-30 Unterpunkt 30b, E-98) – Warteliste geht vor, Unbestätigte, Adressänderungen, Rechte an Konten, Login-Sperre. */

/** Kapazität des Symposiums so setzen, dass $frei Plätze frei sind. */
function test_anmeldung_konten_frei(int $frei): void
{
    einstellung_setzen('veranstaltung_kapazitaet', (string)(anm_belegt(0) + $frei));
    va_zwischenspeicher_leeren();
}

function test_anmeldung_konten(): void
{
    abschnitt('Warteliste geht vor: Symposium (AP-30, E-98 (1))');
    $f = test_frisch();
    $an = $f['bd']['anmeldungen'];
    // Nach der Nachrück-Grenze (14 Tage), Anmeldung noch offen
    einstellung_setzen('veranstaltung_datum', gmdate('Y-m-d', time() + 10 * 86400));
    test_anmeldung_konten_frei(0);
    pruefe(anm_zeitraum() === 'offen' && time() > anm_grenze_ts(), 'nach der Nachrück-Grenze, Anmeldung offen');
    $wartet = beispieldaten_person('Wartet');
    pruefe($wartet['warteliste'] === true, 'Symposium voll: neue Anmeldung auf der Warteliste');
    anm_stornieren($an['paula']);
    anm_job(time());
    pruefe(anm_frei(0) === 1 && anm_symposium_status((int)$wartet['id']) === 'warte', 'eine Absage: ein Platz frei, kein automatisches Angebot mehr');
    $neu = beispieldaten_person('Neuling');
    pruefe($neu['warteliste'] === true && anm_symposium_status((int)$neu['id']) === 'warte', 'neue Anmeldung überholt die wartende Person nicht');
    pruefe((team_termine()[0]['frei'] ?? 0) === 1, 'Team sieht den freien Platz weiter');
    pruefe(in_array(['Freie Plätze', '0 von ' . va_zahl('veranstaltung_kapazitaet')], va_eckdaten(), true), 'Startseite nennt keinen freien Platz, solange andere warten');
    test_anmeldung_konten_frei(3);
    $dritte = beispieldaten_person('Dritte');
    pruefe($dritte['warteliste'] === false && anm_symposium_status((int)$dritte['id']) === 'fest', 'mehr Plätze frei als Personen warten: fester Platz');
    test_anmeldung_konten_frei(0);
    $offen = beispieldaten_person('Offen', [], [], false);
    anm_stornieren((int)$wartet['id'], null, false);
    anm_stornieren((int)$neu['id'], null, false);
    test_anmeldung_konten_frei(1);
    $vierte = beispieldaten_person('Vierte');
    pruefe($offen['warteliste'] === true && $vierte['warteliste'] === false, 'eine unbestätigte Person auf der Warteliste hält niemanden auf');
    $t = team_anlegen(['vorname' => 'Teamperson', 'nachname' => 'Beispielperson', 'email' => 'teamperson@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'K', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal'], false, false);
    test_anmeldung_konten_frei(1);
    $t2 = team_anlegen(['vorname' => 'Teamzwei', 'nachname' => 'Beispielperson', 'email' => 'teamzwei@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'K', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal'], false, false);
    $t3 = team_anlegen(['vorname' => 'Teamdrei', 'nachname' => 'Beispielperson', 'email' => 'teamdrei@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'K', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal'], true, false);
    pruefe($t['warteliste'] === true && $t2['warteliste'] === true && $t3['warteliste'] === false, '„Person anlegen“: Wartende gehen vor, mit Haken trotzdem ein Platz');

    abschnitt('Warteliste geht vor: Workshops (AP-30, E-98 (1))');
    $f = test_frisch();
    $an = $f['bd']['anmeldungen'];
    einstellung_setzen('veranstaltung_datum', gmdate('Y-m-d', time() + 10 * 86400));
    va_zwischenspeicher_leeren();
    [$tid, $ws2] = [test_termin('WS 02', '20:30'), test_workshop('WS 02')];
    for ($i = 0; anm_frei($tid) > 0; $i++) {
        beispieldaten_person('Fuell' . chr(97 + $i), [$ws2 => $tid]);
    }
    $w1 = (int)beispieldaten_person('Wartaeins', [], [$tid])['id'];
    $w2 = (int)beispieldaten_person('Wartzwei', [], [$tid])['id'];
    db_ausfuehren("UPDATE platz SET seit = ? WHERE anmeldung_id = ? AND termin_id = ?", [db_zeit(time() - 600), $w1, $tid]);
    anm_stornieren($an['lea']);
    anm_job(time());
    pruefe(anm_frei($tid) === 1 && anm_wartend($tid) >= 2, 'ein Platz im Workshop frei, zwei warten');
    $r = beispieldaten_person('Schnell', [$ws2 => $tid]);
    pruefe($r['art'] === 'fehler' && str_contains(implode(' ', $r['fehler']), 'Warteliste'), 'neue Anmeldung bekommt den Termin nicht fest, Hinweis auf die Warteliste');
    $r = beispieldaten_person('Geduldig', [], [$tid]);
    pruefe($r['art'] === 'neu', 'Warteliste für den Termin möglich, obwohl ein Platz frei ist');
    $wahl = fn(int $id): string => anm_workshopwahl_html(['fest' => [], 'warte' => []], array_values(array_filter(anm_plaetze($id), fn($p) => (int)$p['termin_id'] !== 0)));
    $radio = 'name="ws[' . $ws2 . ']" value="' . $tid . '"';
    pruefe(!str_contains(anm_workshopwahl_html(['fest' => [], 'warte' => []], []), $radio) && str_contains(anm_workshopwahl_html(['fest' => [], 'warte' => []], []), 'name="wl[]" value="' . $tid . '"'), 'Formular bietet Neuen nur die Warteliste an');
    pruefe(str_contains($wahl($w1), $radio) && !str_contains($wahl($w2), $radio), 'wer als Erstes wartet, darf den freien Platz selbst wählen, die zweite Person nicht');
    $team = anm_workshopwahl_html(['fest' => [], 'warte' => []], [], true);
    pruefe(str_contains($team, $radio) && preg_match('~1 frei · \d+ warten~u', $team) === 1, 'Team sieht den freien Platz und darf ihn vergeben');
    pruefe(anm_workshops_setzen($w2, ['fest' => [$ws2 => $tid], 'warte' => []]) !== [] && anm_workshops_setzen($w2, ['fest' => [], 'warte' => [$tid]]) === [], 'Server lehnt die zweite Person ab, ihr Warte-Eintrag bleibt möglich');
    pruefe(anm_workshops_setzen($w1, ['fest' => [$ws2 => $tid], 'warte' => []]) === [] && anm_frei($tid) === 0, 'erste Person nimmt den Platz');

    abschnitt('Unbestätigte Anmeldungen im Team-Bereich (AP-30)');
    $f = test_frisch();
    $tom = (int)$f['bd']['anmeldungen']['tom'];
    $alt = anm_link_erzeugen($tom, 'bestaetigen', time() + 3600);
    $zugang = anm_link_erzeugen($tom, 'zugang', time() + 3600);
    $angaben = array_map('strval', array_intersect_key(anm_laden($tom), array_flip(['vorname', 'nachname', 'email', 'berufsgruppe', 'beruf_sonstige', 'institution', 'efn', 'essen'])));
    pruefe(str_contains(anm_uebersicht_text($tom), 'reserviert, noch nicht bestätigt') && !str_contains(anm_uebersicht_text($tom), 'Platz bestätigt'), 'Übersicht nennt den Platz „reserviert, noch nicht bestätigt“');
    pruefe(str_contains(anm_uebersicht_text($f['bd']['anmeldungen']['lea']), 'Platz bestätigt'), 'bei Bestätigten weiter „Platz bestätigt“');
    pruefe(team_anm_daten($tom, ['email' => 'tom.richtig@example.org'] + $angaben, false) === [] && anm_link_finden($alt) === null && anm_link_finden($zugang) === null, 'neue Adresse durch das Team: alle bisherigen Links der Anmeldung verfallen');
    db_ausfuehren('DELETE FROM mail_ausgang');
    $text = team_anm_melden($tom, true, $f['admin']);
    $link = test_link_aus_mail('tom.richtig@example.org');
    pruefe($link !== '' && str_contains($text, 'noch nicht bestätigt') && str_contains((string)test_mail_an('tom.richtig@example.org')['betreff'], 'Bitte bestätige'), 'nach dem Speichern geht ein neuer Bestätigungslink an die richtige Adresse');
    $r = team_platz_geben($tom, test_termin('WS 01', '19:30'), true, true);
    pruefe(isset($r['ok']) && ($r['unbestaetigt'] ?? false) === true && str_contains(team_platz_text($r, true)[1], 'keine Mail'), '„Platz geben“ an Unbestätigte: Meldung sagt, dass keine Mail rausgeht');
    db_ausfuehren('UPDATE anmeldung SET newsletter = 1, konto_wunsch = 1 WHERE id = ?', [$tom]);
    db_ausfuehren('DELETE FROM mail_ausgang');
    pruefe(team_bestaetigen($tom, true, $f['admin']) === null && anm_laden($tom)['status'] === 'bestaetigt' && anm_laden($tom)['bestaetigen_bis'] === null, 'von Hand bestätigt: Status bestätigt, keine Frist mehr');
    pruefe(str_contains((string)test_mail_an('tom.richtig@example.org')['betreff'], 'ist bestätigt') && db_zahl('SELECT COUNT(*) FROM mail_ausgang') === 1, 'Person bekommt genau eine Mail „bestätigt“');
    pruefe(anm_link_finden($link) === null && konto_per_email('tom.richtig@example.org') === null && nl_person_per_email('tom.richtig@example.org') === null, 'Bestätigungslink verfällt; Konto und Newsletter entstehen nicht, weil die Adresse nicht geprüft ist');
    pruefe(str_contains((string)audit_letzter('anmeldung', $tom)['text'], 'von Hand bestätigt') && (int)audit_letzter('anmeldung', $tom)['konto_id'] === $f['admin'], 'Protokoll mit Team-Konto');
    pruefe(team_bestaetigen($tom, true, $f['admin']) !== null, 'zweites Mal: abgelehnt');

    abschnitt('Neue Adresse über den Link aus der Mail (AP-30)');
    $f = test_frisch();
    $olga = beispieldaten_konto_fertig();
    $arne = (int)beispieldaten_person('Arne')['id'];
    $ver = (int)anm_laden($arne)['sitzung_version'];
    $r = anm_link_einloesen(anm_link_erzeugen($arne, 'email', time() + 3600, 'olga.ohne@example.org'));
    pruefe($r !== null && $r['ton'] === 'fehler' && anm_laden($arne)['email'] === 'arne@example.org' && anm_laden($arne)['konto_id'] === null, 'Adresse mit fertigem Konto: abgelehnt, Anmeldung unverändert');
    $rest = anm_link_erzeugen($arne, 'zugang', time() + 3600);
    $r = anm_link_einloesen(anm_link_erzeugen($arne, 'email', time() + 3600, 'arne.neu@example.org'));
    pruefe($r !== null && $r['ton'] === 'ok' && anm_laden($arne)['email'] === 'arne.neu@example.org' && (int)anm_laden($arne)['sitzung_version'] === $ver + 1, 'freie Adresse: gilt, bisherige Sitzungen der Anmeldung enden');
    pruefe(anm_link_finden($rest) === null, 'offene Links der Anmeldung verfallen');
    [$lea, $leaKonto] = [$f['bd']['anmeldungen']['lea'], $f['bd']['anmeldungen']['lea_konto']];
    $kver = (int)konto_laden($leaKonto)['sitzung_version'];
    anm_link_einloesen(anm_link_erzeugen($lea, 'email', time() + 3600, 'lea.neu@example.org'));
    pruefe(konto_laden($leaKonto)['email'] === 'lea.neu@example.org' && (int)konto_laden($leaKonto)['sitzung_version'] === $kver + 1, 'mit Konto: Adresse zieht mit, bisherige Sitzungen des Kontos enden');
    $pw = tk_link($leaKonto, 'passwort');
    $r = tk_link_einloesen(substr((string)strrchr(tk_link($leaKonto, 'email', 'lea.drei@example.org')['url'], '='), 1));
    pruefe($r['ton'] === 'ok' && $r['konto']['email'] === 'lea.drei@example.org' && (int)$r['konto']['sitzung_version'] === $kver + 2 && konto_link_finden(substr((string)strrchr($pw['url'], '='), 1)) === null, '„Mein Konto“: neue Adresse beendet Sitzungen und offene Links');
    pruefe(tk_link_einloesen(substr((string)strrchr(tk_link($leaKonto, 'email', 'olga.ohne@example.org')['url'], '='), 1))['ton'] === 'fehler', '„Mein Konto“: vergebene Adresse abgelehnt');

    abschnitt('Konto zur Anmeldung (AP-30)');
    $ohne = team_anlegen(['vorname' => 'Olga', 'nachname' => 'Ohne', 'email' => 'olga.ohne@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'K', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal'], true, false);
    db_ausfuehren('UPDATE anmeldung SET konto_id = NULL WHERE id = ?', [$ohne['id']]);
    pruefe(tk_anlegen_aus_anmeldung((int)$ohne['id']) === null && konto_laden($olga)['email_bestaetigt_am'] !== null, '„Konto anlegen“ gibt nie ein fertiges Konto heraus');
    pruefe((int)(tk_zu_anmeldung(anm_laden((int)$ohne['id']))['id'] ?? 0) === $olga, 'fertiges Konto zur Adresse wird erkannt');
    $_SESSION = [];
    tk_einloggen(konto_laden($olga));
    pruefe((int)anm_laden((int)$ohne['id'])['konto_id'] === $olga && konto_laden($olga)['institution'] === 'Klinik Ohneberg', 'beim Einloggen wird die Anmeldung mit gleicher Adresse verknüpft, das Profil bleibt');
    $_SESSION = [];

    abschnitt('Admins mit ausgewählten Veranstaltungen: Konten (AP-30, E-98 (2))');
    $f = test_frisch();
    $abend = $f['bd']['abend'];
    $rolle = function (int $id, bool $alle, array $va): void {
        va_rechte_setzen($id, $alle, $va, null);
        ctx_setzen('team_konto', $id);
        ctx_setzen('team_rolle', konto_laden($id)['rolle']);
        ctx_setzen('team_konto_zeile', konto_laden($id));
    };
    $olga = beispieldaten_konto_fertig();
    $kai = beispieldaten_konto_abend($abend); // Kai: Konto mit Anmeldung nur beim Fortbildungsabend
    $kaiMail = (string)konto_laden($kai)['email'];
    $p = fn(string $mail): array => ['vorname' => 'Kai', 'nachname' => 'Probe', 'email' => $mail, 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'K', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal'];
    $rolle($f['admin'], false, [va_id()]);
    pruefe(!team_darf_konto($olga) && !team_darf_konto($kai) && team_darf_konto((int)$f['bd']['anmeldungen']['lea_konto']) === false, 'Konten ohne Anmeldung oder mit Anmeldungen anderer Veranstaltungen: kein Recht');
    $k1 = team_anlegen($p($kaiMail), true, false);
    $k2 = team_anlegen($p('olga.ohne@example.org'), true, false);
    pruefe(anm_laden((int)$k1['id'])['konto_id'] === null && anm_laden((int)$k2['id'])['konto_id'] === null, '„Person anlegen“ verknüpft kein Konto, an dem das Recht fehlt');
    db_ausfuehren('UPDATE anmeldung SET konto_id = ? WHERE id = ?', [$kai, $k1['id']]); // Kai hat sich eingeloggt
    $fe = team_anm_daten((int)$k1['id'], $p('kai.andere@example.org'), false);
    pruefe(isset($fe['email']) && konto_laden($kai)['email'] === $kaiMail, 'Adresse eines solchen Kontos ändern: abgelehnt');
    $name = konto_laden($kai)['name'];
    pruefe(team_anm_daten((int)$k1['id'], ['vorname' => 'Kaja'] + $p($kaiMail), false) === [] && anm_laden((int)$k1['id'])['vorname'] === 'Kaja' && konto_laden($kai)['name'] === $name, 'übrige Angaben: nur die Anmeldung ändert sich, nicht das Konto');
    $rolle($f['admin'], false, [va_id(), (int)$abend['id']]);
    pruefe(team_darf_konto($kai) && team_anm_daten((int)$k1['id'], $p('kai.andere@example.org'), false) === [] && konto_laden($kai)['email'] === 'kai.andere@example.org', 'mit Recht an allen Veranstaltungen des Kontos: Adresse ändert sich mit');
    $rolle($f['admin'], true, []);
    pruefe(team_darf_konto($olga), 'Admin für alle Veranstaltungen: alle Teilnehmenden-Konten');
    anm_stornieren((int)$k2['id'], null, false);
    $k3 = team_anlegen($p('olga.ohne@example.org'), true, false);
    pruefe((int)anm_laden((int)$k3['id'])['konto_id'] === $olga, '„Person anlegen“ verknüpft wie bisher, wenn das Recht da ist');

    abschnitt('Nummern fremder Veranstaltungen in den Funktionen (AP-30)');
    $fremd = (int)$abend['kai'];
    $fremdPlatz = (int)db_wert('SELECT id FROM platz WHERE anmeldung_id = ? AND termin_id = 0', [$fremd]);
    db_ausfuehren('UPDATE anmeldung SET zertifikat_am = ? WHERE id = ?', [db_jetzt(), $fremd]);
    pruefe(zertifikat_sperren($fremd, null) !== null && anm_laden($fremd)['zertifikat_am'] !== null, 'Zertifikat einer anderen Veranstaltung bleibt');
    db_ausfuehren("UPDATE platz SET status = 'warte' WHERE id = ?", [$fremdPlatz]);
    pruefe(isset(team_platz_geben($fremd, 0, true, false)['fehler']) && team_angebot($fremdPlatz) !== null && team_platz_entfernen($fremdPlatz, false) !== null
        && db_wert('SELECT status FROM platz WHERE id = ?', [$fremdPlatz]) === 'warte', 'Platz geben, Angebot und Entfernen: abgelehnt');
    pruefe(team_anm_daten($fremd, $p('x@example.org'), false) !== [] && team_bestaetigen($fremd, false, $f['admin']) !== null, 'Daten ändern und Bestätigen: abgelehnt');
    ctx_weg('team_konto', 'team_rolle', 'team_konto_zeile');

    abschnitt('Login-Sperre je Konto (AP-30)');
    $f = test_frisch();
    $login = fn(string $mail, string $pw): bool => isset(tk_login_pruefen($mail, $pw)['konto']);
    pruefe($login('lea@example.org', BEISPIEL_PASSWORT) && $login(' Lea@Example.org ', BEISPIEL_PASSWORT), 'Login mit richtigem Passwort, Groß-/Kleinschreibung egal');
    db_ausfuehren('DELETE FROM login_bekannt');
    pruefe(konto_per_email('léa@example.org') === null && anm_per_email('léa@example.org') === null && nl_person_per_email('nína@example.org') === null && nl_person_per_email('Nina@Example.org') !== null, 'Adressen werden genau verglichen (Akzente zählen)');
    foreach (['lea@example.org', 'LEA@example.org', ' lea@example.org', 'Lea@Example.org', 'lea@EXAMPLE.org'] as $mail) {
        $login($mail, 'falsch-falsch');
    }
    pruefe(!$login('lea@example.org', BEISPIEL_PASSWORT) && !$login('léa@example.org', BEISPIEL_PASSWORT), 'nach fünf Fehlversuchen gesperrt, in jeder Schreibweise');
    pruefe(count(nl_personen('NINA@')) >= 1, 'Suche nach Newsletter-Adressen weiter ohne Groß-/Kleinschreibung');
    $ipAlt = $_SERVER['REMOTE_ADDR'] ?? null;
    $merkmal = function (string $ip): string {
        $_SERVER['REMOTE_ADDR'] = $ip;
        return rate_merkmal_ip();
    };
    pruefe($merkmal('2001:db8:1:2:aaaa::1') === $merkmal('2001:db8:1:2:bbbb::2') && $merkmal('2001:db8:1:2::1') !== $merkmal('2001:db8:1:3::1'), 'IPv6: ein Anschluss (/64) zählt als eine Herkunft');
    pruefe($merkmal('192.0.2.1') !== $merkmal('192.0.2.2') && $merkmal('::ffff:192.0.2.1') === $merkmal('192.0.2.1'), 'IPv4: weiter je Adresse');
    if ($ipAlt === null) {
        unset($_SERVER['REMOTE_ADDR']);
    } else {
        $_SERVER['REMOTE_ADDR'] = $ipAlt;
    }
}
