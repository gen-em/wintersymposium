<?php
declare(strict_types=1);

/* Testbereich: Regeln für Konten, Namen und Mails, dazu Fotos, Bescheinigung und Platzangebot (AP-30 Unterpunkt 30e, E-101). */

/** JPEG mit Lage im EXIF-Block: Ecke oben links rot, oben rechts blau, Rest weiß. */
function test_kontoregeln_foto(int $lage, int $b = 60, int $h = 40): string
{
    $g = imagecreatetruecolor($b, $h);
    imagefill($g, 0, 0, imagecolorallocate($g, 255, 255, 255));
    imagefilledrectangle($g, 0, 0, 15, 15, imagecolorallocate($g, 255, 0, 0));
    imagefilledrectangle($g, $b - 16, 0, $b - 1, 15, imagecolorallocate($g, 0, 0, 255));
    ob_start();
    imagejpeg($g, null, 95);
    $jpg = (string)ob_get_clean();
    $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0" . chr($lage) . "\0\0\0\0\0\0";
    return substr($jpg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpg, 2);
}

/** Ecke mit dieser Farbe: „oben links“ …; $farbe rot|blau. */
function test_kontoregeln_ecke(GdImage $g, string $farbe): string
{
    [$b, $h] = [imagesx($g), imagesy($g)];
    foreach (['oben links' => [5, 5], 'oben rechts' => [$b - 6, 5], 'unten links' => [5, $h - 6], 'unten rechts' => [$b - 6, $h - 6]] as $wo => [$x, $y]) {
        $f = imagecolorsforindex($g, imagecolorat($g, $x, $y));
        if (($farbe === 'rot' ? $f['red'] : $f['blue']) > 200 && $f['green'] < 80) {
            return $wo;
        }
    }
    return '–';
}

/**
 * Wörter eines PDF mit Lage in mm: [['wort', 'x1', 'y1', 'x2', 'y2'], …]. pdftotext nennt die
 * ganze Zeilenhöhe der Schrift, bei Cairo das 1,9-Fache der Schriftgröße; gemessen wird die
 * Höhe der Buchstaben in der Mitte davon (E-102).
 */
function test_kontoregeln_woerter(string $pdf): array
{
    $f = tempnam(sys_get_temp_dir(), 'wsp');
    file_put_contents($f, $pdf);
    preg_match_all('~<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)">([^<]*)</word>~', (string)shell_exec('pdftotext -bbox ' . escapeshellarg($f) . ' - 2>/dev/null'), $m, PREG_SET_ORDER);
    @unlink($f);
    $mm = fn(string $pt): float => (float)$pt * 25.4 / 72;
    return array_map(fn($w) => ['wort' => html_entity_decode($w[5]), 'x1' => $mm($w[1]), 'y1' => $mm($w[2]) * 0.7 + $mm($w[4]) * 0.3, 'x2' => $mm($w[3]), 'y2' => $mm($w[2]) * 0.3 + $mm($w[4]) * 0.7], $m);
}

function test_kontoregeln(): void
{
    abschnitt('Adresse eines Kontos nur unter „Mein Konto“ (AP-30, E-101 (1))');
    $f = test_frisch();
    [$lea, $leaKonto, $paula] = [$f['bd']['anmeldungen']['lea'], $f['bd']['anmeldungen']['lea_konto'], $f['bd']['anmeldungen']['paula']];
    $angaben = fn(int $id, array $neu): array => $neu + array_map('strval', array_intersect_key(anm_laden($id), array_flip(['vorname', 'nachname', 'email', 'berufsgruppe', 'beruf_sonstige', 'institution', 'efn', 'essen'])));
    $r = anm_daten_setzen($lea, $angaben($lea, ['email' => 'fremd@example.org', 'institution' => 'Neue Klinik']));
    pruefe($r['fehler'] === ['email' => ANM_KONTO_ADRESSE_TEXT] && test_mail_an('fremd@example.org') === null && anm_laden($lea)['institution'] !== 'Neue Klinik', 'Anmeldung mit Konto: Adresse dort nicht änderbar, kein Link, nichts gespeichert');
    pruefe(anm_daten_setzen($lea, $angaben($lea, ['institution' => 'Neue Klinik']))['fehler'] === [] && anm_laden($lea)['institution'] === 'Neue Klinik', 'übrige Angaben weiter änderbar');
    pruefe(anm_daten_setzen($paula, $angaben($paula, ['email' => 'paula.neu@example.org']))['email_link'], 'Anmeldung ohne Konto: wie bisher über den Link an die neue Adresse');
    $token = fn(string $url): string => substr((string)strrchr($url, '='), 1);
    $r = tk_link_einloesen($token(tk_link($leaKonto, 'email', 'lea.neu@example.org')['url']));
    $m = test_mail_an('lea@example.org');
    pruefe($r['ton'] === 'ok' && $m !== null && str_contains($m['betreff'], 'wurde geändert') && str_contains($m['text'], 'Das warst du nicht?') && !str_contains($m['text'], 'lea.neu'), 'neue Adresse gilt: Hinweis an die bisherige, ohne die neue zu nennen');
    db_ausfuehren('DELETE FROM mail_ausgang');
    $r = anm_link_einloesen(anm_link_erzeugen($lea, 'email', time() + 3600, 'lea.drei@example.org'));
    pruefe($r['ton'] === 'ok' && test_mail_an('lea.neu@example.org') !== null, 'älterer Link aus der Anmeldung: ebenso mit Hinweis');

    abschnitt('Namen ohne Links (AP-30, E-101 (3))');
    $gut = ['Lea', 'Dr.med. Jörg', 'Prof.de Vries', 'Dr.de Vries', 'Müller/Schmidt', 'J.-P.', 'von und zu Musterberg', "O'Neil", 'Nguyễn', 'Prof. Dr. med. univ. Li'];
    $schlecht = ['Hol dir 500 € auf example.com', 'https://example.org', 'www.example', 'a@example.org', 'Gewinn-spiel.de', '<b>Lea</b>', 'bit.ly/xyz', 't.me/abc'];
    pruefe(array_filter($gut, name_mit_link(...)) === [], 'übliche Namen und Titel bleiben erlaubt');
    pruefe(array_filter($schlecht, fn($n) => !name_mit_link($n)) === [], 'Links, Adressen und „@“ werden erkannt');
    $r = anm_daten_pruefen($angaben($paula, ['vorname' => 'example.com', 'nachname' => 'x@y']));
    pruefe($r['fehler'] === ['vorname' => NAME_LINK_TEXT, 'nachname' => NAME_LINK_TEXT], 'Anmeldung: Meldung am Feld');
    pruefe(konto_eingabe_fehler('www.example.org', 'neu@example.org', 'admin') === [NAME_LINK_TEXT], 'Team-Konto ebenso');

    abschnitt('Mails, die eine Anmeldung selbst auslöst (AP-30, E-101 (4))');
    db_ausfuehren('DELETE FROM rate_limit');
    db_ausfuehren('DELETE FROM mail_ausgang');
    $zahl = fn(): int => db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE an = 'paula@example.org'");
    for ($i = 1; $i <= 25; $i++) {
        anm_essen_setzen($paula, $i % 2 === 0 ? 'egal' : 'vegetarisch');
    }
    pruefe($zahl() === 20 && anm_laden($paula)['essen'] === 'vegetarisch' && !anm_mail_offen($paula), '25 Änderungen: alle gespeichert, 20 Mails');
    anm_essen_setzen($paula, 'egal', true);
    pruefe($zahl() === 21, 'Änderung durch das Team: Mail wie immer');
    pruefe(anm_mail_offen($lea) && rate_erlaubt('anm_mail', rate_merkmal('anmeldung:' . $paula), time() + 3601), 'andere Anmeldungen nicht betroffen, nach einer Stunde geht es wieder');

    abschnitt('Neue BetreiberIn: Mail an die anderen (AP-30, E-101 (2))');
    $f = test_frisch(['beispiel' => false]);
    $gesperrt = konto_anlegen('Gerd Gesperrt', 'gerd@example.org', 'betreiber', TEST_PASSWORT);
    konto_aktiv_setzen($gesperrt, false, null);
    db_ausfuehren('DELETE FROM mail_ausgang');
    konto_anlegen('Ina Neu', 'ina@example.org', 'admin', null, $f['betreiber']);
    pruefe(db_zahl('SELECT COUNT(*) FROM mail_ausgang') === 0, 'neues Admin-Konto: keine Mail');
    konto_anlegen('Berta Neu', 'berta@example.org', 'betreiber', null, $f['betreiber']);
    $m = test_mail_an(TEST_BETREIBER);
    pruefe(db_zahl('SELECT COUNT(*) FROM mail_ausgang') === 1 && str_contains($m['text'], 'Berta Neu') && str_contains($m['text'], 'vergeben von Bea Betreiberin'), 'neues BetreiberIn-Konto: Mail an die aktiven BetreiberInnen, nicht an die neue und nicht an gesperrte');
    db_ausfuehren('DELETE FROM mail_ausgang');
    konto_rolle_setzen($f['admin'], 'betreiber', $f['betreiber']);
    pruefe(array_column(db_zeilen('SELECT an FROM mail_ausgang ORDER BY id'), 'an') === [TEST_BETREIBER, 'berta@example.org'], 'Rolle auf „BetreiberIn“ gesetzt: ebenso');

    abschnitt('Bilder aus Mailings, die man nicht sehen darf (AP-30)');
    $f = test_frisch();
    $nl = beispieldaten_newsletter_mailing();
    $bild = fn(int $id): string => '<p>x</p><p><img src="/team/mailings/bild?id=' . $id . '" alt="" data-breite="100"></p>';
    $w = fn(int $id): array => ['betreff' => 'x', 'html' => html_bereinigen($bild($id), 'mail'), 'auswahl' => 'angemeldet', 'berufsgruppe' => '', 'postfach' => 'system'];
    ctx_setzen('team_rolle', 'admin');
    va_rechte_setzen($f['admin'], false, [va_id()], null);
    $rm = rm_speichern(null, $w($nl['bild']), $f['admin']);
    pruefe(!str_contains((string)rm_laden($rm)['html'], '<img') && !rm_bild_sichtbar(rm_bild($nl['bild']), $f['admin']), 'Bild aus einem Newsletter: wird beim Speichern entfernt und bleibt unsichtbar');
    $g = imagecreatetruecolor(20, 20);
    ob_start();
    imagepng($g);
    $png = (string)ob_get_clean();
    $eigen = (int)rm_bild_aus_daten($png, $f['admin'])['id'];
    pruefe(str_contains((string)rm_laden(rm_speichern(null, $w($eigen), $f['admin']))['html'], 'bild?id=' . $eigen . '"'), 'eigenes Bild bleibt');
    $vorjahr = (int)$f['bd']['vorjahr']['id'];
    $fremd = (int)rm_bild_aus_daten($png, $f['betreiber'])['id'];
    va_mit($vorjahr, fn() => rm_speichern(null, $w($fremd), $f['betreiber']));
    pruefe(!rm_bild_sichtbar(rm_bild($fremd), $f['admin']), 'Bild aus einer Veranstaltung ohne Rechte: nicht sichtbar');
    va_rechte_setzen($f['admin'], false, [va_id(), $vorjahr], null);
    pruefe(str_contains((string)rm_laden(rm_speichern(null, $w($fremd), $f['admin']))['html'], '<img'), 'mit Rechten für das Vorjahr: Bild lässt sich übernehmen');
    ctx_weg('team_rolle');

    abschnitt('Ratenschutz bei gleichzeitigen Anfragen (AP-30)');
    db_ausfuehren('DELETE FROM rate_limit');
    $skript = 'require ' . var_export(dirname(__DIR__, 3) . '/server/bootstrap.php', true) . '; db(); try { for ($i = 0; $i < 25; $i++) { $ab = (float)$argv[1] + $i * 0.04; while (microtime(true) < $ab) { usleep(50); } rate_misserfolg("link_ip", "gleich" . $i); rate_misserfolg("link_ip", "gleich"); } echo "ok"; } catch (Throwable $e) { echo $e->getMessage(); }';
    $start = microtime(true) + 1.0; // alle legen dieselbe neue Zeile im selben Augenblick an
    $laeufe = [];
    for ($i = 0; $i < 10; $i++) {
        $p = proc_open([PHP_BINARY, '-r', $skript, (string)$start], [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $rohre);
        $laeufe[] = [$p, $rohre[1]];
    }
    $aus = [];
    foreach ($laeufe as [$p, $rohr]) {
        $aus[] = (string)stream_get_contents($rohr);
        proc_close($p);
    }
    pruefe(array_unique($aus) === ['ok'], 'zehn Prozesse gleichzeitig: keine Anfrage bricht ab' . (array_unique($aus) === ['ok'] ? '' : ' – ' . implode(' | ', array_unique($aus))));
    pruefe(db_zahl("SELECT fehlversuche FROM rate_limit WHERE topf = 'link_ip' AND merkmal = 'gleich'") === 250 && !rate_erlaubt('link_ip', 'gleich'), 'jeder Fehlversuch gezählt');
    $t = time();
    pruefe(rate_misserfolg('mailcode_minute', 'einmal', $t) && !rate_erlaubt('mailcode_minute', 'einmal', $t + 59) && rate_erlaubt('mailcode_minute', 'einmal', $t + 60), 'Grenze 1: sofort gesperrt, nach Ablauf frei');
    for ($i = 1; $i <= 4; $i++) {
        rate_misserfolg('login', 'fenster', $t);
    }
    pruefe(rate_erlaubt('login', 'fenster', $t) && !rate_misserfolg('login', 'fenster', $t + 901) && db_zahl("SELECT fehlversuche FROM rate_limit WHERE merkmal = 'fenster'") === 1, 'Fenster abgelaufen: Zählung beginnt neu');

    abschnitt('Still verworfene Formulare zählen (AP-30, E-101)');
    db_ausfuehren('DELETE FROM formular_verworfen');
    $ok = function (array $neu = []): array {
        $a = spam_pow_aufgabe();
        for ($n = 0; !spam_nullbits(hash('sha256', $a . $n, true), SPAM_POW_BITS); $n++) {
            // Lösung suchen wie der Browser
        }
        return $neu + ['pow_aufgabe' => $a, 'pow_loesung' => (string)$n, 'zeit' => spam_stempel(time() - 10), 'website' => ''];
    };
    pruefe(spam_grund($ok()) === null && spam_grund($ok(['website' => 'x'])) === 'honigtopf' && spam_grund($ok(['zeit' => spam_stempel(time())])) === 'zeit' && spam_grund($ok(['pow_loesung' => 'x'])) === 'aufgabe', 'Grund je Bremse');
    pruefe(spam_durch('anmeldung', null, true, 'lea@example.org') && !spam_durch('anmeldung', null, true, 'wer@mailinator.com') && !spam_durch('anmeldung', null, false) && !spam_durch('anmeldung', 'zeit', true) && !spam_durch('newsletter', null, true, 'a@mailinator.com') && !spam_durch('anmeldung', null, true, 'b@mailinator.com'), 'durch, Wegwerfadresse, Rate, Formular');
    pruefe(spam_verworfen(7) == ['anmeldung' => ['wegwerf' => 2, 'rate' => 1, 'zeit' => 1], 'newsletter' => ['wegwerf' => 1]], 'gezählt je Formular und Grund');
    $z = array_column(betrieb_status(), null, 'id')['formulare'];
    pruefe($z['ampel'] === 'ok' && str_contains($z['text'], '5 Absendungen') && str_contains($z['details'][0][1], 'Wegwerfadresse 2'), 'Status: Zahl der letzten sieben Tage, Gründe in den Details');
    pruefe(array_column(db_zeilen('SHOW COLUMNS FROM formular_verworfen'), 'Field') === ['tag', 'formular', 'grund', 'anzahl'], 'gespeichert sind nur Tag, Formular, Grund und Anzahl');
    pruefe(spam_verworfen(7, time() + 8 * 86400) === [] && spam_aufraeumen(time() + 100 * 86400) === 4, 'nach sieben Tagen nicht mehr angezeigt, nach 90 Tagen gelöscht');

    abschnitt('Platzangebot endet spätestens zum Beginn (AP-30)');
    $f = test_frisch();
    $tid = test_termin('WS 01', '19:30');
    $beginn = (int)anm_termin_beginn_ts($tid);
    pruefe(datum_zeit_text(db_zeit($beginn)) === datum_text(va('veranstaltung_datum')) . ' 19:30' || str_ends_with(datum_zeit_text(db_zeit($beginn)), '19:30'), 'Beginn des Termins in Ortszeit');
    db_ausfuehren('DELETE FROM platz WHERE termin_id = ?', [$tid]);
    $tom = (int)beispieldaten_person('Warte')['id'];
    anm_platz_anlegen($tom, $tid, 'warte', time());
    $platz = db_zahl('SELECT id FROM platz WHERE anmeldung_id = ? AND termin_id = ?', [$tom, $tid]);
    pruefe(str_contains((string)team_angebot($platz, $beginn), 'schon begonnen') && db_wert('SELECT status FROM platz WHERE id = ?', [$platz]) === 'warte', 'nach dem Beginn: kein Angebot mehr');
    pruefe(team_angebot($platz, $beginn - 7200) === null && db_ts((string)db_wert('SELECT angebot_bis FROM platz WHERE id = ?', [$platz])) === $beginn, 'zwei Stunden vorher: Frist bis zum Beginn');
    db_ausfuehren("UPDATE platz SET status = 'warte', angebot_bis = NULL WHERE id = ?", [$platz]);
    $frueh = $beginn - 30 * 86400;
    pruefe(team_angebot($platz, $frueh) === null && db_ts((string)db_wert('SELECT angebot_bis FROM platz WHERE id = ?', [$platz])) === $frueh + va_zahl('nachrueck_frist_h') * 3600, 'Wochen vorher: übliche Frist');

    abschnitt('Mail zu einem Platz vom Team (AP-30)');
    db_ausfuehren('DELETE FROM mail_ausgang');
    team_platz_geben($tom, $tid, true, true);
    pruefe(str_contains((string)test_mail_an('warte@example.org')['text'], 'das Team hat dir einen Platz gegeben: WS 01'), 'vom Team vergeben: steht so in der Mail');
    pruefe(str_contains(mail_vorlage('platz_erhalten', ['vorname' => 'Lea', 'was' => 'WS 01'])[1], 'du hast den Platz angenommen: WS 01'), 'selbst angenommen: wie bisher');

    abschnitt('Freischalten zu zweit (AP-30)');
    $f = test_frisch();
    einstellung_setzen('veranstaltung_datum', gmdate('Y-m-d', time() - 86400));
    va_zwischenspeicher_leeren();
    $paula = $f['bd']['anmeldungen']['paula'];
    db_ausfuehren('UPDATE anmeldung SET zertifikat_am = NULL');
    pruefe(zertifikat_freischalten_eine($paula, true, time()) && !zertifikat_freischalten_eine($paula, true, time()) && db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE an = 'paula@example.org'") === 1, 'dieselbe Person zweimal: eine Mail');
    pruefe(zertifikat_freischalten(null, null) === 1 && zertifikat_freischalten(null, null) === 0, 'gezählt wird nur, wer wirklich dazukam');

    abschnitt('Fotos richtig herum (AP-30)');
    $soll = [1 => ['oben links', 'oben rechts'], 2 => ['oben rechts', 'oben links'], 3 => ['unten rechts', 'unten links'], 4 => ['unten links', 'unten rechts'],
        5 => ['oben links', 'unten links'], 6 => ['oben rechts', 'unten rechts'], 7 => ['unten rechts', 'oben rechts'], 8 => ['unten links', 'oben links']];
    $falsch = [];
    foreach ($soll as $lage => $ecken) {
        $b = bild_verkleinern(test_kontoregeln_foto($lage), 1200);
        if ([test_kontoregeln_ecke($b['bild'], 'rot'), test_kontoregeln_ecke($b['bild'], 'blau')] !== $ecken || [$b['breite'], $b['hoehe']] !== ($lage >= 5 ? [40, 60] : [60, 40])) {
            $falsch[] = $lage;
        }
    }
    pruefe($falsch === [], 'alle acht Lagen aus den Kameradaten' . ($falsch === [] ? '' : ' – falsch: ' . implode(', ', $falsch)));
    $b = bild_verkleinern(test_kontoregeln_foto(6, 300, 200), 100, false, ['nur_breite' => true]);
    pruefe([$b['breite'], $b['hoehe']] === [100, 150], 'Breite begrenzen zählt nach dem Aufrichten');
    $b = bild_verkleinern(test_kontoregeln_foto(6, 300, 200), 100, true);
    pruefe([$b['breite'], $b['hoehe']] === [100, 100], 'Foto der Dozierenden bleibt quadratisch');

    abschnitt('Bescheinigung mit langem Namen und vollem Programm (AP-30)');
    foreach (['zertifikat_leitung' => 'Dr. Lea Beispiel', 'cme_punkte' => '4', 'cme_kategorie' => 'A'] as $k => $w) {
        einstellung_setzen($k, $w);
    }
    va_zwischenspeicher_leeren();
    $name = 'Prof. Dr. med. Dr. rer. nat. Annemarie Hinterberger-Schwarzenbacher';
    $vortraege = ['Polytrauma im Winter: Lawine, Hypothermie und das Rätsel der letzten Minute', 'Kinderreanimation: Was wirklich zählt', 'POCUS im Schockraum – fünf Schnitte, fünf Entscheidungen', 'Fallbesprechung: Der Mann, der nicht frieren wollte', 'Sepsis präklinisch erkennen'];
    $ws = array_map(fn(int $i): array => ['zeit' => '1' . $i . ':00–1' . $i . ':45', 'kuerzel' => 'WS 0' . $i, 'titel' => 'Kleine PatientInnen, große Sorgen: Notfälle bei Säuglingen und Kleinkindern Ende' . $i, 'beginn' => '1' . $i . ':00'], [5, 6, 7, 8]);
    $falsch = [];
    foreach ([['Dr. Lea Beispiel', array_slice($vortraege, 0, 4), array_slice($ws, 0, 1)], [$name, $vortraege, $ws], [$name, array_merge($vortraege, $vortraege), $ws], [str_repeat('Alexandra-Maria ', 5) . 'Hohenlohe-Waldenburg-Schillingsfürst zu Oettingen', $vortraege, []], [str_repeat('Donaudampfschiff', 5) . ' Test', [], []]] as $nr => [$n, $v, $w]) {
        $pdf = zertifikat_pdf(['name' => $n, 'efn' => '802760012345673', 'nr' => zertifikat_nr(1), 'plenum' => $v === [] ? null : ['zeit' => '14:00–21:30', 'art' => 'Vorträge', 'titel' => $v], 'workshops' => $w]);
        $wo = test_kontoregeln_woerter($pdf);
        // Der Stempel ist gedreht, seine Wörter zerfallen in Stücke; Mitte aus allen Stücken um „Teilna…“, Radius 16,7 mm
        $kopf = array_values(array_filter($wo, fn($x) => str_starts_with($x['wort'], 'Teilna') && $x['y1'] > 120 && $x['y1'] < 268))[0];
        $stueck = fn(array $x): bool => str_contains('Teilnahme bestätigt ' . datum_text(va('veranstaltung_datum')), $x['wort']) && hypot($x['x1'] - $kopf['x1'], $x['y1'] - $kopf['y1']) < 25;
        $st = array_filter($wo, $stueck);
        [$mx, $my] = [(min(array_column($st, 'x1')) + max(array_column($st, 'x2'))) / 2, (min(array_column($st, 'y1')) + max(array_column($st, 'y2'))) / 2];
        $rest = array_filter($wo, fn($x) => !$stueck($x));
        $drauf = array_filter($rest, fn($x) => hypot(max($x['x1'], min($mx, $x['x2'])) - $mx, max($x['y1'], min($my, $x['y2'])) - $my) < 16.7);
        $text = implode('', array_column($wo, 'wort')); // gedrehte Wörter zerfallen in Stücke
        $ganz = array_filter(preg_split('/[\s-]+/u', $n) ?: [], fn($t) => !str_contains($text, $t)) === [];
        $unterschrift = $mx + 16.7 > 121.5 && $my + 16.7 > 237.2; // Bild der Unterschrift: ab x 121,5, y 237,2 bis 251,2
        if (!$ganz || $drauf !== [] || $unterschrift || max(array_column($wo, 'x2')) > 210 - 16 || max(array_column($wo, 'y2')) > 297) {
            echo json_encode([$nr, $ganz, round($mx), round($my), $unterschrift, array_column($drauf, 'wort'), round(max(array_column($wo, 'x2')))], JSON_UNESCAPED_UNICODE), "\n";
            $falsch[] = $nr;
        }
    }
    pruefe($falsch === [], 'Name vollständig und im Rand, Programm neben oder über dem Stempel, Stempel nicht auf der Unterschrift' . ($falsch === [] ? '' : ' – falsch: Fall ' . implode(', ', $falsch)));
    $p = export_pdf_neu(false, 'x', '');
    pruefe(zertifikat_name_zeilen($p, 'Dr. Lea Beispiel', 159.0) === [34, ['Dr. Lea Beispiel']], 'üblicher Name: eine Zeile in voller Größe');
    [$gr, $zl] = zertifikat_name_zeilen($p, $name, 159.0);
    pruefe(count($zl) === 2 && $gr >= 22, 'langer Name: zwei Zeilen, gut lesbar (' . $gr . ' pt)');
}
