<?php
declare(strict_types=1);

/* Testbereich: Vortragsblock im Programm (E-94): Zeit aus den Vorträgen, Zuordnen, Ziehen, Umstellen, Anzeige, Bescheinigung. */

function test_vortragsblock(): void
{
    abschnitt('Vortragsblock: Zeit, Gliederung, Anzeige (E-94)');
    $f = test_frisch();
    [$vt1, $fb1, $wsBlock] = [$f['bd']['programm']['punkte'][1], $f['bd']['programm']['punkte'][2], $f['bd']['programm']['punkte'][3]];
    [$vb, $v2, $v3] = beispieldaten_vortragsblock();
    $punkt = fn(int $id) => array_values(array_filter(programm_arbeitsstand(), fn($p) => $p['id'] === $id))[0];
    $zeit = fn(int $id) => $punkt($id)['beginn'] . '–' . $punkt($id)['ende'];
    $glied = fn(int $id) => array_values(array_filter(programm_gliederung(programm_arbeitsstand()), fn($g) => $g['punkt']['id'] === $id));
    pruefe($zeit($vb) === '22:30–23:00', 'Zeit des Blocks aus dem ersten und letzten Vortrag');
    pruefe(array_map(fn($k) => $k['punkt']['id'], $glied($vb)[0]['kinder']) === [$v2, $v3] && $glied($v2) === [], 'Vorträge stehen im Block, nicht zusätzlich im Hauptprogramm');
    pruefe(!programm_status()['offen'], 'nach dem Veröffentlichen nichts offen');
    $html = programm_html(programm_veroeffentlicht()['punkte'], ['nur' => $vb]);
    $ohneSpan = preg_replace('#</?span[^>]*>#', '', $html);
    pruefe(str_contains($html, '<span class="mit-pfeil">Kopfkino <span class="sr">'), 'Pfeil hängt am letzten Wort des Titels');
    pruefe(preg_match('#Narkose im Einsatz.*Drei Fragen.*<ol class="vb-liste">.*22:30.*<h4>.*Checkliste statt Kopfkino.*Die Basics.*22:50.*Wer macht was#s', $ohneSpan) === 1 && !str_contains($html, 'gantt'), 'Startseite: Titel, Untertitel, Vorträge untereinander, kein Zeitraster');
    pruefe(str_contains($html, 'id="pp-' . $v2 . '"') && !str_contains($html, 'id="pp-' . $vb . '"'), 'Popup je Vortrag, keines für den Block');

    abschnitt('Vortragsblock: Prüfen und Zuordnen');
    $r = programm_punkt_pruefen(['typ' => 'vblock', 'titel' => 'B', 'untertitel' => 'U', 'kuerzel' => 'X', 'ort' => 'Y', 'beginn' => '10:00', 'ende' => '11:00']);
    pruefe($r['fehler'] === [] && $r['werte']['untertitel'] === 'U' && $r['werte']['kuerzel'] . $r['werte']['ort'] . $r['werte']['beginn'] . $r['werte']['ende'] === '', 'nur Titel und Untertitel, keine eigene Zeit');
    $r = programm_punkt_pruefen(['typ' => 'station', 'titel' => 'S', 'block_id' => (string)$vb]);
    pruefe(isset($r['fehler']['block_id']), 'Station in den Vortragsblock: Fehler am Feld');
    pruefe(programm_zuordnen(test_workshop('WS 01'), $vb, null) !== null && programm_zuordnen($wsBlock, $vb, null) !== null && programm_zuordnen($fb1, $vb, null) === null, 'nur Vorträge und Fallbesprechungen');
    pruefe($zeit($vb) === '18:45–23:00' && array_filter(programm_hinweise(programm_arbeitsstand()), fn($h) => str_contains($h, 'Abschluss') && str_contains($h, 'gehört aber nicht dazu')) !== [], 'Fremder Punkt in der Zeit des Blocks: Hinweis');
    programm_verwerfen(null);
    pruefe($zeit($vb) === '22:30–23:00' && !programm_status()['offen'] && db_wert('SELECT beginn FROM programmpunkt WHERE id = ?', [$vb]) === null, 'Verwerfen stellt Block und Zuordnung wieder her');

    abschnitt('Vortragsblock: Ziehen');
    pruefe(programm_verschieben('punkt', $v3, '22:30', null, true, $nr) === '22:30–22:40' && $nr === 1 && $zeit($v2) === '22:40–23:00' && $zeit($vb) === '22:30–23:00', 'im Block umsortieren: der andere Vortrag rückt nach');
    programm_verwerfen(null);
    pruefe(programm_verschieben('punkt', $vb, '19:15', null, true, $nr) === '19:15–19:45' && $zeit($v2) === '19:15–19:35' && $zeit($v3) === '19:35–19:45' && $zeit($wsBlock) === '19:45–21:45' && $nr === 2, 'Block verschieben: Vorträge gehen mit, Workshop-Block und Abschluss rücken nach');
    programm_verwerfen(null);
    pruefe(programm_verschieben('punkt', $vt1, '22:20', null, true, $nr) === '22:20–22:50' && $zeit($v2) === '22:50–23:10' && $zeit($vb) === '22:50–23:20' && $nr === 2, 'Vortrag davor: die Vorträge des Blocks rücken einzeln nach');
    programm_verwerfen(null);

    abschnitt('Vortragsblock: leer, löschen, umstellen, kopieren');
    $r = programm_punkt_pruefen(['typ' => 'vblock', 'titel' => 'Leer']);
    $leer = programm_punkt_speichern(null, $r, null);
    pruefe(programm_verschieben('punkt', $leer, '20:00', null) === null && str_contains(implode(' ', programm_veroeffentlichen(null)), 'keinen Vortrag mit Uhrzeit'), 'ohne Vorträge: nicht verschiebbar, nicht zu veröffentlichen');
    pruefe(str_contains(programm_html(programm_arbeitsstand()), 'Vorträge folgen.'), 'ohne Vorträge: Hinweis in der Vorschau');
    programm_punkt_loeschen($leer, null);
    programm_punkt_loeschen($vb, null);
    pruefe(count($glied($v2)) === 1, 'Block gelöscht: Vorträge bleiben im Hauptprogramm');
    programm_verwerfen(null);
    // Der bisherige Notbehelf: Workshop-Block mit Vorträgen, auf Vortragsblock umgestellt
    $wsId = test_workshop('WS 01');
    programm_zuordnen($wsId, $wsBlock, null);
    programm_punkt_speichern($wsBlock, programm_punkt_pruefen(['typ' => 'vblock', 'titel' => 'Umgestellt'], $wsBlock), null);
    pruefe($zeit($wsBlock) === '20:00–20:30' && count($glied($wsBlock)[0]['kinder']) === 1 && db_wert('SELECT block_id FROM programmpunkt WHERE id = ?', [$wsId]) === null, 'Workshop-Block umgestellt: Fallbesprechung bleibt, Workshop gelöst');
    $v = programm_vorschau_punkte(['typ' => 'vortrag', 'titel' => 'Neu', 'beginn' => '23:00', 'ende' => '23:20', 'block_id' => (string)$vb], null);
    pruefe(array_column($v['punkte'], 'ende', 'id')[$vb] === '23:20', 'Vorschau beim Bearbeiten: Zeit des Blocks folgt dem Formular');
    programm_verwerfen(null);

    abschnitt('Vortragsblock: Bescheinigung');
    $pl = zertifikat_plenum();
    pruefe(in_array('Checkliste statt Kopfkino', $pl['titel'], true) && in_array('Wer macht was?', $pl['titel'], true) && !in_array('Fall im Block', $pl['titel'], true), 'Vorträge im Vortragsblock zählen zum Plenum, im Workshop-Block nicht');
}
