<?php
declare(strict_types=1);

/* Testbereich: Personen gruppiert, Zu erledigen, Erinnerung, viele Anmeldungen (AP-24, E-86). */

function test_personen(): void
{
    abschnitt('Personen: Gruppen (AP-24, E-86)');
    $f = test_frisch(['warteliste' => true]);
    $bd = $f['bd'];
    $alle = team_personen();
    $name = fn(array $gruppe): array => array_column($gruppe['personen'], 'name');
    $nach = fn(string $g): array => array_column(team_gruppen($alle, $g), null, 'titel');

    $st = team_gruppen($alle, 'status');
    pruefe(array_sum(array_map(fn($g) => count($g['personen']), $st)) === count($alle), 'nach Status: jede Person genau einmal');
    pruefe(array_column($st, 'schluessel') === array_values(array_intersect(array_keys(TEAM_STATUS), array_column($st, 'schluessel'))), 'nach Status: Reihenfolge wie TEAM_STATUS, leere Gruppen fehlen');
    pruefe(in_array('Tom Test', $name($nach('status')['Mail nicht bestätigt']), true) && in_array('Lea Beispiel', $name($nach('status')['Angemeldet']), true), 'nach Status: Tom unbestätigt, Lea angemeldet');

    $t = team_gruppen($alle, 'termin');
    $ws1 = array_values(array_filter($t, fn($g) => $g['schluessel'] === 't' . test_termin('WS 01', '19:30')))[0] ?? null;
    pruefe($ws1 !== null && $ws1['termin'] !== null && in_array('Lea Beispiel', $name($ws1), true) && in_array('Wanda Warte', $name($ws1), true), 'nach Termin: WS 01 19:30 mit Lea (fest) und Wanda (Warteliste)');
    $ohne = array_values(array_filter($t, fn($g) => $g['schluessel'] === 'ohne'))[0] ?? null;
    pruefe($ohne !== null && in_array('Tom Test', $name($ohne), true) && !in_array('Lea Beispiel', $name($ohne), true), 'nach Termin: Tom unter „Ohne Workshop“');
    pruefe(count(array_filter($t, fn($g) => $g['termin'] !== null)) === count(team_termine()) - 1, 'nach Termin: jeder Termin eine Gruppe, auch ohne Personen');
    $lea = array_values(array_filter($alle, fn($p) => $p['name'] === 'Lea Beispiel'))[0];
    pruefe(array_column($lea['ws'], 'kurz') === ['WS 01 19:30', 'WS 02 20:30'] && array_column($lea['ws'], 'status') === ['fest', 'fest'], 'Workshops kurz mit Beginn (mehrere Termine je Workshop), nach Beginn sortiert');

    $b = team_gruppen($alle, 'beruf');
    $reihe = array_values(array_intersect(va_liste('berufsgruppen'), array_column($b, 'titel')));
    pruefe(array_slice(array_column($b, 'titel'), 0, count($reihe)) === $reihe && in_array('Lea Beispiel', $name($nach('beruf')['ÄrztIn']), true), 'nach Berufsgruppe: Reihenfolge der Einstellung, Lea bei ÄrztIn');
    $i = $nach('institution');
    pruefe(isset($i['Klinikum Beispielstadt, ZNA']) && team_gruppen_schluessel('Klinik X') === team_gruppen_schluessel(' klinik x '), 'nach Institution: Gruppen, Schlüssel ohne Groß-/Kleinschreibung');

    abschnitt('Personen: Filter aus „Zu erledigen“ (AP-24)');
    $wanda = array_values(array_filter($alle, fn($p) => $p['name'] === 'Wanda Warte'))[0];
    pruefe(team_filter_passt($wanda, 'ws_warte') && !team_filter_passt($lea, 'ws_warte'), 'Workshop-Warteliste: Wanda ja, Lea nein');
    pruefe(!$lea['mailfehler'] && !team_filter_passt($lea, 'mailfehler'), 'ohne Mailfehler nicht markiert');
    mail_einreihen('lea@example.org', 'Test', 'Test');
    db_ausfuehren("UPDATE mail_ausgang SET status = 'fehler', fehler = '550 Test' WHERE an = 'lea@example.org'");
    $lea = array_values(array_filter(team_personen(), fn($p) => $p['name'] === 'Lea Beispiel'))[0];
    pruefe($lea['mailfehler'] && team_filter_passt($lea, 'mailfehler'), 'letzte Mail nicht zugestellt: markiert');
    mail_einreihen('Lea@Example.org', 'Test 2', 'Test 2');
    db_ausfuehren("UPDATE mail_ausgang SET status = 'gesendet', gesendet_am = ? WHERE betreff = 'Test 2'", [db_jetzt()]);
    $lea = array_values(array_filter(team_personen(), fn($p) => $p['name'] === 'Lea Beispiel'))[0];
    pruefe(!$lea['mailfehler'], 'danach zugestellt: nicht mehr markiert');
    db_ausfuehren('DELETE FROM mail_ausgang');

    abschnitt('Personen: Erinnerung an Unbestätigte (AP-24, E-86 (5))');
    $tom = (int)$bd['anmeldungen']['tom'];
    $alt = anm_link_erzeugen($tom, 'bestaetigen', time() + 3600);
    $jetzt = time() + 86400;
    $offen = count(array_filter(anm_liste(), fn($a) => $a['status'] === 'unbestaetigt'));
    pruefe($offen >= 1 && team_erinnern($f['admin'], $jetzt) === $offen, 'je unbestätigte Anmeldung eine Erinnerung (' . $offen . ')');
    pruefe(test_mail_an('tom@example.org') !== null && test_mail_an('lea@example.org') === null, 'Mail an Tom, keine an Bestätigte');
    pruefe(anm_link_finden($alt) === null, 'bisheriger Link gilt nicht mehr');
    pruefe(db_ts((string)anm_laden($tom)['bestaetigen_bis']) === $jetzt + va_zahl('anmeldung_bestaetigung_h') * 3600, 'Frist läuft ab der Erinnerung neu');
    pruefe(str_contains((string)(audit_letzter('anmeldung', $tom)['text'] ?? ''), 'erneut geschickt') && (int)audit_letzter('anmeldung', $tom)['konto_id'] === $f['admin'], 'Protokoll mit Team-Konto');
    $neu = test_link_aus_mail('tom@example.org');
    pruefe($neu !== '' && anm_link_einloesen($neu) !== null && anm_laden($tom)['status'] === 'bestaetigt', 'neuer Link bestätigt die Anmeldung');
    pruefe(anm_bestaetigung_erneut($tom, $f['admin']) !== null && team_erinnern($f['admin']) === $offen - 1, 'Bestätigte: keine Erinnerung');

    abschnitt('Personen: 240 Anmeldungen (AP-24)');
    test_frisch();
    $vorher = count(anm_liste());
    $ids = beispieldaten_viele(240);
    $t0 = microtime(true);
    $alle = team_personen();
    $gruppen = ['status' => team_gruppen($alle, 'status'), 'termin' => team_gruppen($alle, 'termin'), 'beruf' => team_gruppen($alle, 'beruf'), 'institution' => team_gruppen($alle, 'institution')];
    $dauer = microtime(true) - $t0;
    pruefe(count($ids) === 240 && count(array_filter($alle, fn($p) => $p['art'] === 'anm')) === $vorher + 240, '240 neue Anmeldungen zum Beispieldatensatz');
    pruefe($dauer < 3.0, 'Liste und vier Gruppierungen in ' . test_dauer($t0) . ' (unter 3 s)');
    foreach (['status', 'beruf', 'institution'] as $g) {
        pruefe(array_sum(array_map(fn($x) => count($x['personen']), $gruppen[$g])) === count($alle), "nach $g: jede Person genau einmal");
    }
    $plaetze = array_sum(array_map(fn($p) => count($p['ws']), $alle));
    $ohne = count(array_filter($alle, fn($p) => $p['ws'] === []));
    pruefe(array_sum(array_map(fn($x) => count($x['personen']), $gruppen['termin'])) === $plaetze + $ohne, 'nach Termin: je Platz eine Zeile, dazu „Ohne Workshop“');
    $z = array_count_values(array_column($alle, 'status'));
    pruefe(($z['unbestaetigt'] ?? 0) >= 24 && ($z['warteliste'] ?? 0) > 0 && ($z['angemeldet'] ?? 0) <= 240, 'unbestätigte, Warteliste beim vollen Symposium (240 Plätze)');
    pruefe(count(array_filter($alle, fn($p) => $p['mailfehler'])) === 2 && count(array_filter($alle, fn($p) => team_filter_passt($p, 'ws_warte'))) > 0, 'zwei Mailfehler, Workshop-Wartelisten');
    $neu = array_map(fn($id) => (string)anm_laden($id)['email'], $ids);
    pruefe(count(array_unique($neu)) === 240 && array_filter($neu, fn($e) => !str_ends_with($e, '@example.org')) === [], 'Adressen eindeutig, nur example.org');
}
