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
    pruefe(preg_match('#Narkose im Einsatz.*Drei Fragen.*<ol class="vb-liste">.*22:30.*<h5>.*Checkliste statt Kopfkino.*Die Basics.*22:50.*Wer macht was#s', $ohneSpan) === 1 && !str_contains($html, 'gantt'), 'Startseite: Titel, Untertitel, Vorträge untereinander, kein Zeitraster');
    pruefe(str_contains($html, 'id="pp-' . $v2 . '"') && !str_contains($html, 'id="pp-' . $vb . '"'), 'Popup je Vortrag, keines für den Block');

    abschnitt('Programm in Kapiteln (E-106)');
    $p = fn(string $typ, string $titel, string $von = '', string $bis = '', string $ort = '') => ['art' => 'punkt', 'punkt' => ['typ' => $typ, 'titel' => $titel, 'beginn' => $von, 'ende' => $bis, 'ort' => $ort], 'beginn' => $von];
    $b = fn(string $typ, string $titel, string $von, string $bis, array $kinder) => ['kinder' => $kinder] + $p($typ, $titel, $von, $bis);
    $t = fn(string $titel, string $von, string $bis) => ['art' => 'termin', 'termin' => ['beginn' => $von, 'ende' => $bis]] + $p('workshop', $titel);
    $kurz = fn(array $g) => implode(' | ', array_map(fn($k) => $k['art'] . ':' . $k['titel'] . ' ' . $k['beginn'] . '-' . $k['ende'] . ' (' . count($k['eintraege']) . ')', programm_kapitel($g)));
    $v1 = $p('vortrag', 'A', '18:00', '18:30', 'Saal');
    $v2p = $p('fall', 'B', '19:00', '19:30', 'Saal');
    $pause = $p('pause', 'Pause', '18:30', '19:00', 'Foyer');
    pruefe($kurz([$v1, $pause, $v2p]) === 'vortrag:Vorträge 18:00-19:30 (3)', 'Vorträge und Fälle in einem Kapitel, Pause dazwischen gehört dazu');
    pruefe($kurz([$p('pause', 'Ankommen', '17:30', '18:00'), $v1, $pause]) === 'pause: 17:30-18:00 (1) | vortrag:Vorträge 18:00-18:30 (1) | pause: 18:30-19:00 (1)', 'Pause davor und danach ohne Band');
    $ws = $b('block', 'Block', '20:00', '21:00', [$t('W', '20:00', '20:20')]);
    pruefe($kurz([$v1, $ws, $ws, $v2p]) === 'vortrag:Vorträge 18:00-18:30 (1) | workshop:Block 20:00-21:00 (1) | workshop:Block 20:00-21:00 (1) | vortrag:Vorträge 19:00-19:30 (1)', 'jeder Workshop-Block ein Kapitel, Vorträge danach ein neues');
    $st = $p('station', 'S', '20:00', '21:00', 'Foyer');
    pruefe(array_column(programm_kapitel([$b('block', 'X', '20:00', '21:00', [$st]), $b('block', 'Y', '20:00', '21:00', [$st, $t('W', '20:00', '20:20')]), $b('block', 'Z', '20:00', '21:00', [$v1]), $b('block', 'L', '20:00', '21:00', [])]), 'art') === ['station', 'workshop', 'vortrag', 'workshop'], 'Art des Blocks nach seinem Inhalt');
    pruefe($kurz([$t('W1', '20:00', '20:20'), $t('W2', '20:10', '20:50'), $st]) === 'workshop:Workshops 20:00-20:50 (2) | station:Offene Stationen 20:00-21:00 (1)', 'Workshops und Stationen ohne Block je ein Kapitel');
    pruefe(programm_kapitel([$p('workshop', 'ohne Termin')]) === [], 'Workshop ohne Termin: kein leeres Kapitel');
    $kap = programm_kapitel([$v1, $pause, $v2p])[0];
    pruefe($kap['ort'] === 'Saal' && $kap['zeile'] === 'Ort: Saal' && programm_kapitel([$v1, ['punkt' => ['ort' => 'Aula'] + $v2p['punkt']] + $v2p])[0]['ort'] === '', 'gemeinsamer Ort im Band (Pausen zählen nicht), verschiedene Orte an der Zeile');
    $html = programm_html(programm_veroeffentlicht()['punkte']);
    pruefe(preg_match_all('#<h3>([^<]*)</h3>#', $html, $m) && $m[1] === ['Vorträge', 'Workshops und offene Stationen', 'Vorträge'], 'Startseite: Bänder in der Reihenfolge des Abends');
    pruefe(preg_match_all('#<div class="kapitel-kopf">\s*<div class="zeit">([^<]*)#', $html, $m) === 1 && $m[1] === ['19:30'], 'Band „Vorträge“ ohne Zeit, Band der Workshops mit Zeit');
    pruefe(str_contains($html, '<b>19:30</b> <span class="gb-stand">10 frei</span>') && str_contains($html, '<p>Workshops mit Anmeldung</p>'), 'Felder im Zeitraster nennen Startzeit und freie Plätze');
    pruefe(!str_contains(programm_html(programm_veroeffentlicht()['punkte'], ['nur' => $vt1]), 'kapitel-kopf') && str_contains(programm_html(programm_veroeffentlicht()['punkte'], ['nur' => $vt1]), 'Hörsaal') && str_contains(programm_html(programm_veroeffentlicht()['punkte'], ['nur' => $wsBlock]), 'kapitel-kopf'), 'Vorschau eines Vortrags ohne Band und mit Ort, eines Workshop-Blocks mit Band');
    $gleich = fn(int $id, string $typ, string $titel, string $ende) => ['id' => $id, 'typ' => $typ, 'titel' => $titel, 'beginn' => '20:00', 'ende' => $ende, 'block_id' => null, 'termine' => []];
    pruefe(array_column(array_column(programm_gliederung([$gleich(1, 'vortrag', 'zwei', '21:00'), $gleich(2, 'block', 'Eins', '21:00'), $gleich(3, 'vortrag', 'Zuletzt', '20:30')]), 'punkt'), 'id') === [3, 2, 1], 'Reihenfolge: Beginn, Ende, Titel');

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
