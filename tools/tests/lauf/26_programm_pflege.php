<?php
declare(strict_types=1);

/* Testbereich: Programm-Pflege und Dozierende über die volle Breite, Vorschau beim Bearbeiten (AP-25, E-89). */

function test_programm_pflege(): void
{
    abschnitt('Programm-Pflege: Vorschau-Daten (AP-25, E-89)');
    $f = test_frisch();
    [$d1, $d2] = $f['bd']['programm']['dozenten'];
    $ids = $f['bd']['programm']['punkte'];
    $ws1 = $ids[4];
    $vorher = db_wert('SELECT titel FROM programmpunkt WHERE id = ?', [$ws1]);
    $form = ['typ' => 'workshop', 'kuerzel' => 'WS 01', 'titel' => 'Atemweg in der Vorschau', 'ort' => 'Skills-Lab 9', 'dozenten' => [$d2],
        't_id' => [test_termin('WS 01', '19:30'), 0], 't_key' => ['a', 'b'], 't_beginn' => ['19:30', '21:00'], 't_ende' => ['20:15', '21:30'], 't_plaetze' => ['12', '6'], 't_doz' => ['b' => [$d1]]];
    $v = programm_vorschau_punkte($form, $ws1);
    $p = array_values(array_filter($v['punkte'], fn($x) => $x['id'] === $ws1));
    pruefe($v['id'] === $ws1 && count($p) === 1 && $p[0]['titel'] === 'Atemweg in der Vorschau' && $p[0]['ort'] === 'Skills-Lab 9', 'Punkt im Arbeitsstand durch die Formularwerte ersetzt (einmal)');
    pruefe(array_column($p[0]['dozenten'], 'name') === ['Ben Beispiel'], 'Dozierende mit Namen');
    pruefe(count($p[0]['termine']) === 2 && $p[0]['termine'][0]['id'] === test_termin('WS 01', '19:30') && $p[0]['termine'][1]['id'] < 0
        && array_column($p[0]['termine'][1]['dozenten'], 'name') === ['Dr. Erika Muster'], 'Termine: vorhandener mit ID, neuer mit negativer ID, Dozierende je Termin');
    pruefe(count($v['punkte']) === count(programm_arbeitsstand()) && db_wert('SELECT titel FROM programmpunkt WHERE id = ?', [$ws1]) === $vorher, 'nichts gespeichert');
    $n = programm_vorschau_punkte(['typ' => 'vortrag', 'kuerzel' => 'VT 09', 'titel' => 'Neu', 'beginn' => '18:00', 'ende' => '18:10'], null);
    pruefe($n['id'] === -1 && count($n['punkte']) === count(programm_arbeitsstand()) + 1, 'neuer Punkt mit ID -1 dazu');
    $kaputt = programm_vorschau_punkte(['typ' => 'vortrag', 'titel' => '', 'beginn' => '19:00', 'ende' => '18:00'], null);
    pruefe(count($kaputt['punkte']) === count(programm_arbeitsstand()) + 1, 'Fehler im Formular stören die Vorschau nicht');

    abschnitt('Programm-Pflege: Anzeige nur eines Punkts mit offenem Popup (AP-25)');
    $html = programm_html($v['punkte'], ['nur' => $ws1, 'popup_offen' => $ws1]);
    pruefe(str_contains($html, 'Workshops und offene Stationen') && !str_contains($html, 'data-dialog="pp-' . $ids[1] . '"') && !str_contains($html, 'Abschluss'), 'nur der Workshop-Block mit dem Punkt');
    pruefe(substr_count($html, '<dialog class="popup') === 1 && str_contains($html, 'class="popup popup-statisch" open id="pp-' . $ws1 . '"') && str_contains($html, 'Atemweg in der Vorschau'), 'nur sein Popup, aufgeklappt');
    $vt = programm_html(programm_arbeitsstand(), ['nur' => $ids[1], 'popup_offen' => $ids[1]]);
    pruefe(str_contains($vt, 'Sepsis. Uhr läuft.') && !str_contains($vt, 'Workshops und offene Stationen') && str_contains($vt, 'popup-statisch'), 'Vortrag: nur seine Zeile und sein Popup');
    $alle = programm_html(programm_arbeitsstand());
    pruefe(!str_contains($alle, 'popup-statisch') && substr_count($alle, '<dialog class="popup"') >= 4 && str_contains($alle, 'Abschluss'), 'Startseite unverändert: alle Punkte, Popups als Dialog');
    pruefe(str_contains(programm_dozent_html(['name' => 'Dr. Erika Muster', 'funktion' => 'Oberärztin', 'kurzbio' => '<p>Bio</p>', 'foto' => null]), '<div class="doz"><span class="foto" aria-hidden="true">D</span>'), 'Person wie im Popup (programm_dozent_html)');

    abschnitt('Dozierende: Auftritte (AP-25)');
    $a = dozent_auftritte();
    $kurz = fn(int $d) => array_column($a[$d] ?? [], 'kuerzel');
    pruefe($kurz($d1) === ['VT 01', 'WS 01', 'FB 02'] && $kurz($d2) === ['VT 01', 'WS 01'], 'Programmpunkte je Person nach Beginn, auch über Dozierende eines Termins');
    pruefe(($a[$d1][1]['beginn'] ?? '') === '19:30', 'Beginn eines Workshops = erster Termin');
    pruefe($a[$d1][1]['zeiten'] === ['20:30'] && $a[$d2][1]['zeiten'] === ['19:30'] && $a[$d1][0]['zeiten'] === ['18:15'], 'Zeiten: bei Workshops nur die selbst geleiteten Termine');

    abschnitt('Infoplakette bei Dozierenden (E-110)');
    $person = ['name' => 'Eva <Test>', 'funktion' => 'Ärztin', 'kurzbio' => '<p>Kurz & knapp</p>', 'foto' => null];
    $h = programm_person_html($person, $a[$d1], $ids[1]);
    pruefe(str_contains($h, 'data-plakette>Eva &lt;Test&gt;</button>') && str_contains($h, 'Ärztin') && str_contains($h, 'plakette-bio') && !str_contains($h, '<Test>'), 'Name, Funktion und Kurzbio, sicher ausgegeben');
    pruefe(str_contains($h, 'Auch im Programm') && str_contains($h, '20:30') && str_contains($h, 'FB 02') && !str_contains($h, 'VT 01'), 'weitere Programmpunkte ohne den eigenen');
    pruefe(strpos($h, 'FB 02') < strpos($h, 'WS 01'), 'nach eigenen Zeiten sortiert (20:00 vor 20:30)');
    $nurFunktion = programm_person_html(['kurzbio' => '<p> </p>'] + $person, [], 1);
    pruefe(str_contains($nurFunktion, 'data-plakette') && !str_contains($nurFunktion, 'plakette-bio') && !str_contains($nurFunktion, 'Auch im Programm'), 'was fehlt, entfällt');
    pruefe(programm_person_html(['name' => 'Organisationsteam', 'funktion' => '', 'kurzbio' => '', 'foto' => null], $a[$d1], 1) === '<div class="wer">Organisationsteam</div>', 'ohne Angaben nur der Name');
    pruefe(str_contains(programm_person_html(['foto' => 'dozent-1-abc.jpg'] + $person, [], 1), 'src="/bild/dozent-1-abc.jpg"'), 'Foto in der Plakette');
    $zeile = substr($alle, 0, (int)strpos($alle, '<dialog class="popup'));
    pruefe(substr_count($zeile, 'data-plakette') >= 3 && substr_count(substr($alle, strlen($zeile)), 'data-plakette') === 1, 'Plaketten in den Zeilen, im Popup nur beim Termin mit anderer Leitung');
    pruefe(dozent_foto($d1) === null && dozent_foto(999999) === null, 'ohne Foto: null');

    abschnitt('Entwurf-Band: Grund „Angaben zu Dozierenden“ (E-111)');
    $f = test_frisch();
    [$d1, $d2] = $f['bd']['programm']['dozenten'];
    $ids = $f['bd']['programm']['punkte'];
    $entwurf = function (): array {
        $a = programm_arbeitsstand();
        return programm_entwurf($a, programm_veroeffentlicht(), programm_status($a));
    };
    pruefe($entwurf() === ['punkte' => [], 'personen' => [], 'zurueck' => []] && programm_entwurf_html(programm_arbeitsstand(), programm_veroeffentlicht(), programm_status()) === '', 'alles veröffentlicht: kein Band');
    $alt = db_zeile('SELECT name, funktion, kurzbio FROM dozent WHERE id = ?', [$d1]);
    dozent_speichern($d1, ['funktion' => 'Chefärztin'] + $alt, null);
    $e = $entwurf();
    $kz = $e['personen'][0]['punkte'] ?? [];
    sort($kz);
    pruefe($e['punkte'] === [] && array_column($e['personen'], 'id') === [$d1] && $kz === ['FB 02', 'VT 01', 'WS 01'], 'neue Funktion: kein Punkt selbst geändert, Person mit ihren Punkten (auch über einen Termin)');
    db_ausfuehren('UPDATE programmpunkt SET titel = ? WHERE id = ?', ['Neuer Titel', $ids[1]]);
    $e = $entwurf();
    pruefe(count($e['punkte']) === 1 && str_contains($e['punkte'][0], 'Neuer Titel') && count($e['personen']) === 1, 'Punkt und Person getrennt genannt');
    dozent_speichern($d1, $alt, null);
    $e = $entwurf();
    pruefe(count($e['punkte']) === 1 && $e['personen'] === [] && $e['zurueck'] === [], 'nur der Punkt geändert: keine Warnung zu Personen');
    db_ausfuehren('DELETE FROM punkt_dozent WHERE dozent_id = ?', [$d2]);
    $alt2 = db_zeile('SELECT name, funktion, kurzbio FROM dozent WHERE id = ?', [$d2]);
    dozent_speichern($d2, ['kurzbio' => '<p>Neue Bio</p>'] + $alt2, null);
    pruefe($entwurf()['zurueck'] === ['Ben Beispiel'], 'Person aus dem Programm genommen: Verwerfen nennt sie trotzdem');
    programm_verwerfen(null);
    pruefe($entwurf() === ['punkte' => [], 'personen' => [], 'zurueck' => []] && db_wert('SELECT kurzbio FROM dozent WHERE id = ?', [$d2]) === $alt2['kurzbio'], 'nach dem Verwerfen nichts offen');
}
