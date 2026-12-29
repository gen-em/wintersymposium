<?php
declare(strict_types=1);

/*
 * Test-Beispieldatensatz: feste, erfundene Daten für Prüfungen (Browser-
 * Durchlauf, später auch weitere Tests). Wächst mit jedem Arbeitspaket –
 * neue Bereiche (z. B. Anmeldungen ab AP-4) hier als eigene Funktion ergänzen
 * und in beispieldaten_laden() aufrufen. Nur erfundene Namen und
 * example.org-Adressen, keine echten Personen.
 *
 * Voraussetzung: server/bootstrap.php ist geladen, die Datenbank installiert.
 */

/** Passwort des Beispielkontos von Lea (erfunden, nur Testdaten). */
const BEISPIEL_PASSWORT = 'beispiel-lea-2026';
/** Passwort von Ada, Admin nur für den Fortbildungsabend (erfunden, nur Testdaten, AP-12). */
const BEISPIEL_PASSWORT_ADMIN = 'beispiel-ada-admin-2026';

/** Lädt den ganzen Datensatz. Gibt die angelegten IDs je Bereich zurück. */
function beispieldaten_laden(): array
{
    beispieldaten_einstellungen();
    beispieldaten_startseite();
    $r = ['programm' => beispieldaten_programm(), 'anmeldungen' => beispieldaten_anmeldungen()];
    $r['mailings'] = beispieldaten_mailings();
    $r['newsletter'] = beispieldaten_newsletter();
    $r['teilnahme'] = beispieldaten_teilnahme($r['anmeldungen']);
    $r['vorjahr'] = beispieldaten_vorjahr($r['anmeldungen']);
    $r['abend'] = beispieldaten_abend($r['anmeldungen']);
    $r['admin'] = beispieldaten_admin((int)$r['abend']['id']);
    $r['review2'] = beispieldaten_review2();
    return $r;
}

/**
 * Einstellungen relativ zu heute, damit Anmeldung und Nachrücken in jedem
 * Testlauf offen sind: Veranstaltung in 60 Tagen, Anmeldung seit gestern.
 */
function beispieldaten_einstellungen(): void
{
    $eingabe = [
        'veranstaltung_datum' => gmdate('Y-m-d', time() + 60 * 86400),
        'veranstaltung_beginn' => '18:00', 'veranstaltung_ende' => '22:00', 'veranstaltung_ort' => 'Hörsaal Testklinik',
        'veranstaltung_strasse' => 'Beispielweg 1', 'veranstaltung_plz' => '12345', 'veranstaltung_stadt' => 'Musterstadt',
        'veranstaltung_name' => 'Allgäuer Winter-Notfallsymposium', 'veranstaltung_auflage' => '3. Auflage',
        'veranstaltung_kapazitaet' => '240', 'cme_anzeige' => 'Punkte beantragt',
        'cme_punkte' => '4', 'cme_kategorie' => 'A', 'cme_kammer' => 'Beispiel-Landesärztekammer', 'cme_veranstaltungsnummer' => '2760000000000000',
        'zertifikat_leitung' => 'Dr. Erika Erfunden', 'zertifikat_leitung_rolle' => 'Wissenschaftliche Leitung',
        'anmeldung_start' => zeit_lokal(gmdate('Y-m-d H:i:s', time() - 86400), 'Y-m-d H:i'),
        'anmeldung_bestaetigung_h' => '48', 'workshop_limit' => '0', 'workshop_pflicht' => 'freiwillig',
        'nachrueck_frist_h' => '48', 'nachrueck_grenze_tage' => '14',
        'berufsgruppen' => VA_KATALOG['berufsgruppen']['start'],
    ];
    $w = va_pruefen($eingabe);
    if ($w['fehler'] !== []) {
        throw new RuntimeException('Beispieldaten Einstellungen: ' . json_encode($w['fehler'], JSON_UNESCAPED_UNICODE));
    }
    // Nur die gesetzten Werte; die übrigen bleiben beim Startwert (sonst stünden sie leer in der Datenbank)
    va_speichern(array_intersect_key($w['werte'], $eingabe), null);
}

/**
 * Startseite der aktuellen Veranstaltung (AP-18, E-70): Titel mit Betonung und
 * einer Trennstelle in „Notfall­symposium“ (Größe XL statt L), zwei Kacheln,
 * die dritte leer (erscheint nicht), eigene Überschrift des Programms.
 */
function beispieldaten_startseite(): void
{
    $w = [
        'start_titel' => "Allgäuer <em>Winter-Notfall\u{AD}symposium</em>",
        'start_unter' => 'Ein Abend für Rettungsdienst, Notaufnahme und Krankenhaus.',
        'start_sticker' => 'Kostenlos',
        'start_infos_titel' => 'Für alle, die da sind',
        'start_kachel_1_titel' => 'Für wen', 'start_kachel_1_text' => '<p>Pflegende, NotSan, MFA, ÄrztInnen – alle Bereiche.</p>',
        'start_kachel_2_titel' => 'Wie', 'start_kachel_2_text' => '<p>Erst Input, dann Hände dran.</p>',
        'start_kachel_3_titel' => '', 'start_kachel_3_text' => '',
        'start_programm_titel' => 'Der Abend im Überblick',
    ];
    [, $fehler] = start_texte_speichern($w, null);
    if ($fehler !== []) {
        throw new RuntimeException('Beispieldaten Startseite: ' . json_encode($fehler, JSON_UNESCAPED_UNICODE));
    }
}

/**
 * Programm (AP-3 Schritt 3): zwei Dozierende, Vortrag, Fallbesprechung,
 * Workshop-Block mit zwei Workshops (mehrere Termine) und einer Station,
 * Pausen. Wird veröffentlicht, damit Startseite und Popups Inhalt haben.
 */
function beispieldaten_programm(): array
{
    $d1 = dozent_speichern(null, ['name' => 'Dr. Erika Muster', 'funktion' => 'Oberärztin, Zentrale Notaufnahme', 'kurzbio' => 'Seit 12 Jahren in der Notaufnahme.'], null);
    $d2 = dozent_speichern(null, ['name' => 'Ben Beispiel', 'funktion' => 'Notfallsanitäter, Praxisanleiter', 'kurzbio' => ''], null);
    $punkt = function (array $e): int {
        $r = programm_punkt_pruefen($e);
        if ($r['fehler'] !== []) {
            throw new RuntimeException('Beispieldaten Programm: ' . json_encode($r['fehler'], JSON_UNESCAPED_UNICODE));
        }
        return programm_punkt_speichern(null, $r, null);
    };
    $ids = [];
    $ids[] = $punkt(['typ' => 'pause', 'titel' => 'Ankommen, Snacks, Getränke', 'ort' => 'Foyer', 'beginn' => '18:00', 'ende' => '18:15']);
    $ids[] = $punkt(['typ' => 'vortrag', 'kuerzel' => 'VT 01', 'titel' => 'Sepsis. Uhr läuft.', 'untertitel' => 'Die erste Stunde', 'beschreibung' => "Was in den ersten 60 Minuten zählt.\n\nMit Zahlen aus der eigenen Notaufnahme.", 'ort' => 'Hörsaal', 'beginn' => '18:15', 'ende' => '18:45', 'dozenten' => [$d1, $d2]]);
    $ids[] = $punkt(['typ' => 'fall', 'kuerzel' => 'FB 01', 'titel' => 'Fall #1', 'untertitel' => 'Was hättest du gemacht?', 'beschreibung' => 'Ein Fall zum Mitentscheiden.', 'ort' => 'Hörsaal', 'beginn' => '18:45', 'ende' => '19:15']);
    $ids[] = $punkt(['typ' => 'block', 'titel' => 'Workshops und offene Stationen', 'beginn' => '19:30', 'ende' => '21:30']);
    $ids[] = $punkt(['typ' => 'workshop', 'kuerzel' => 'WS 01', 'titel' => 'Atemweg. Plan B.', 'beschreibung' => 'Videolaryngoskop, Larynxtubus, Koniotomie.', 'ort' => 'Skills-Lab 1', 'bring' => 'Stethoskop', 'notiz' => 'Brille mitbringen.', 'dozenten' => [$d2],
        't_beginn' => ['19:30', '20:30'], 't_ende' => ['20:15', '21:15'], 't_plaetze' => ['12', '12'],
        // zweiter Termin mit anderer Leitung (Rückmeldung 2026-10-30: Dozierende je Termin)
        't_key' => ['a', 'b'], 't_doz' => ['b' => [$d1]]]);
    $ids[] = $punkt(['typ' => 'workshop', 'kuerzel' => 'WS 02', 'titel' => 'Kleine PatientInnen', 'beschreibung' => 'Kindernotfälle ohne Panik.', 'ort' => 'Seminarraum 2',
        't_beginn' => ['19:30', '20:00', '20:30'], 't_ende' => ['20:00', '20:30', '21:00'], 't_plaetze' => ['10', '10', '2']]);
    // Fallbesprechung im Workshop-Block, ausdrücklich zugeordnet (Rückmeldung 2026-10-30)
    $ids[] = $punkt(['typ' => 'fall', 'kuerzel' => 'FB 02', 'titel' => 'Fall im Block', 'beschreibung' => 'Kurzer Fall parallel zu den Workshops.', 'ort' => 'Seminarraum 3', 'beginn' => '20:00', 'ende' => '20:30', 'block_id' => (string)$ids[3], 'dozenten' => [$d1]]);
    $ids[] = $punkt(['typ' => 'station', 'titel' => 'Reanimation im Kreis', 'beschreibung' => 'Komm vorbei und drück mit.', 'ort' => 'Foyer', 'beginn' => '19:30', 'ende' => '21:30']);
    $ids[] = $punkt(['typ' => 'pause', 'titel' => 'Abschluss', 'ort' => 'Foyer', 'beginn' => '21:30', 'ende' => '22:00']);
    $fehler = programm_veroeffentlichen(null);
    if ($fehler !== []) {
        throw new RuntimeException('Beispieldaten Programm nicht veröffentlicht: ' . implode('; ', $fehler));
    }
    return ['dozenten' => [$d1, $d2], 'punkte' => $ids];
}

/**
 * Vortragsblock (E-94) mit zwei Vorträgen 22:30–23:00, veröffentlicht. Nicht in
 * beispieldaten_laden(): Viele Tests zählen die Punkte des Grundprogramms.
 * Gibt die IDs zurück: [Block, VT 02, VT 03].
 */
function beispieldaten_vortragsblock(): array
{
    $ids = [];
    foreach ([
        ['typ' => 'vblock', 'titel' => 'Narkose im Einsatz', 'untertitel' => 'Drei Fragen, zwei Vorträge'],
        ['typ' => 'vortrag', 'kuerzel' => 'VT 02', 'titel' => 'Checkliste statt Kopfkino', 'untertitel' => 'Die Basics', 'ort' => 'Hörsaal', 'beginn' => '22:30', 'ende' => '22:50'],
        ['typ' => 'vortrag', 'kuerzel' => 'VT 03', 'titel' => 'Wer macht was?', 'ort' => 'Hörsaal', 'beginn' => '22:50', 'ende' => '23:00'],
    ] as $e) {
        $r = programm_punkt_pruefen($e + ['block_id' => (string)($ids[0] ?? '')]);
        if ($r['fehler'] !== []) {
            throw new RuntimeException('Beispieldaten Vortragsblock: ' . json_encode($r['fehler'], JSON_UNESCAPED_UNICODE));
        }
        $ids[] = programm_punkt_speichern(null, $r, null);
    }
    $fehler = programm_veroeffentlichen(null);
    if ($fehler !== []) {
        throw new RuntimeException('Beispieldaten Vortragsblock nicht veröffentlicht: ' . implode('; ', $fehler));
    }
    return $ids;
}

/**
 * Lange Titel und eine lange Notiz im veröffentlichten Programm (Handy: Pfeil am
 * letzten Wort, Notiz und offene Station mit Umbruch). Nicht in beispieldaten_laden().
 */
function beispieldaten_lange_texte(): void
{
    foreach ([
        'vortrag' => ['titel' => 'Kälte, Nässe, Höhe: Warum wir am Berg anders denken wollen'],
        'workshop' => ['notiz' => 'Gleicher Ablauf in allen Runden, bitte nur einmal wählen'],
        'station' => ['titel' => 'Rettungsdecken-Werkstatt gegen Auskühlung', 'ort' => 'Balkon neben Seminarraum 3'],
    ] as $typ => $werte) {
        foreach ($werte as $feld => $wert) {
            db_ausfuehren("UPDATE programmpunkt SET $feld = ? WHERE typ = ? AND veranstaltung_id = ?", [$wert, $typ, va_id()]);
        }
    }
    $fehler = programm_veroeffentlichen(null);
    if ($fehler !== []) {
        throw new RuntimeException('Beispieldaten lange Texte nicht veröffentlicht: ' . implode('; ', $fehler));
    }
}

/**
 * Anmeldungen (AP-4): drei bestätigte mit Workshops, eine unbestätigte. Der
 * Termin WS 02 20:30 (2 Plätze) wird voll, Paula steht auf seiner Warteliste;
 * nach Max' Storno hat sie ein offenes Angebot, das sich mit ihrem festen
 * Termin WS 01 20:30 überschneidet (Tausch, E-42).
 * Gibt die IDs zurück: ['lea' => …, 'paula' => …, 'tom' => …].
 */
function beispieldaten_anmeldungen(): array
{
    $termin = function (string $kuerzel, string $beginn): int {
        foreach (anm_workshops(true) as $w) {
            foreach ($w['termine'] as $t) {
                if ($w['kuerzel'] === $kuerzel && $t['beginn'] === $beginn) {
                    return (int)$t['id'];
                }
            }
        }
        throw new RuntimeException("Beispieldaten: Termin $kuerzel $beginn fehlt");
    };
    $ws = fn(string $k) => (int)array_values(array_filter(anm_workshops(), fn($w) => $w['kuerzel'] === $k))[0]['id'];
    $person = function (array $daten, array $fest, array $warte, bool $bestaetigen) {
        $r = anm_daten_pruefen($daten + ['beruf_sonstige' => '', 'efn' => '']);
        if ($r['fehler'] !== []) {
            throw new RuntimeException('Beispieldaten Anmeldung: ' . json_encode($r['fehler'], JSON_UNESCAPED_UNICODE));
        }
        $e = anm_anlegen($r['werte'], ['fest' => $fest, 'warte' => $warte], false);
        if ($e['art'] !== 'neu') {
            throw new RuntimeException('Beispieldaten Anmeldung: ' . json_encode($e, JSON_UNESCAPED_UNICODE));
        }
        if ($bestaetigen) {
            $token = anm_link_erzeugen($e['id'], 'bestaetigen', time() + 3600);
            anm_link_einloesen($token);
        }
        return $e['id'];
    };
    $lea = $person(['vorname' => 'Lea', 'nachname' => 'Beispiel', 'email' => 'lea@example.org', 'berufsgruppe' => 'ÄrztIn', 'institution' => 'Klinikum Beispielstadt, ZNA', 'efn' => '802760012345673', 'essen' => 'vegetarisch'],
        [$ws('WS 01') => $termin('WS 01', '19:30'), $ws('WS 02') => $termin('WS 02', '20:30')], [], true);
    $max = $person(['vorname' => 'Max', 'nachname' => 'Muster', 'email' => 'max@example.org', 'berufsgruppe' => 'NotfallsanitäterIn', 'institution' => 'Rettungswache Musterdorf', 'essen' => 'egal'],
        [$ws('WS 02') => $termin('WS 02', '20:30')], [], true);
    $paula = $person(['vorname' => 'Paula', 'nachname' => 'Probe', 'email' => 'paula@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'Klinik am Probeberg', 'essen' => 'kein'],
        [$ws('WS 01') => $termin('WS 01', '20:30')], [$termin('WS 02', '20:30')], true);
    $tom = $person(['vorname' => 'Tom', 'nachname' => 'Test', 'email' => 'tom@example.org', 'berufsgruppe' => 'StudentIn', 'institution' => 'Universität Teststadt', 'essen' => 'egal'], [], [], false);
    anm_stornieren($max);
    // Lea hat ein Konto (AP-4b): Login auf Staging mit lea@example.org und diesem erfundenen Test-Passwort
    $leaKonto = tk_anlegen_aus_anmeldung($lea);
    konto_passwort_setzen((int)$leaKonto, BEISPIEL_PASSWORT);
    // Mails des Datensatzes nicht versenden (Warteschlange leeren)
    db_ausfuehren('DELETE FROM mail_ausgang');
    return ['lea' => $lea, 'paula' => $paula, 'tom' => $tom, 'lea_konto' => (int)$leaKonto];
}

/**
 * Mailings (AP-6): ein gesendetes an alle Angemeldeten (mit Empfängerliste im
 * Archiv) und ein Entwurf an WS 01 19:30 mit Lageplan-Bild und Knopf.
 * Es geht keine Mail raus (Warteschlange danach leer).
 */
function beispieldaten_mailings(): array
{
    $termin = 0;
    foreach (anm_workshops(true) as $w) {
        foreach ($w['termine'] as $t) {
            if ($w['kuerzel'] === 'WS 01' && $t['beginn'] === '19:30') {
                $termin = (int)$t['id'];
            }
        }
    }
    // Lageplan als einfaches Bild (erfunden), wie ein Upload verarbeitet
    $bild = null;
    if (foto_moeglich()) {
        $g = imagecreatetruecolor(640, 320);
        imagefill($g, 0, 0, imagecolorallocate($g, 238, 241, 245));
        imagefilledrectangle($g, 40, 40, 300, 280, imagecolorallocate($g, 0, 60, 113));
        imagefilledrectangle($g, 340, 40, 600, 160, imagecolorallocate($g, 180, 140, 255));
        imagefilledrectangle($g, 340, 190, 600, 280, imagecolorallocate($g, 181, 189, 0));
        imagestring($g, 5, 60, 60, 'Hoersaal', imagecolorallocate($g, 255, 255, 255));
        imagestring($g, 5, 360, 60, 'Nebenraum (EG)', imagecolorallocate($g, 0, 30, 58));
        ob_start();
        imagepng($g);
        $daten = (string)ob_get_clean();
        imagedestroy($g);
        $bild = rm_bild_aus_daten($daten, null);
    }
    $gesendet = rm_speichern(null, [
        'betreff' => 'Anfahrt und Parken',
        'html' => html_bereinigen('<p>Hallo {vorname},</p><p>in zwei Wochen ist es so weit. Parken kannst du im Parkhaus P2 (kostenlos mit Einfahrtsticket).</p><p>Deine Workshops:<br>{workshops}</p><p><a class="knopf" href="{link}">Deine Anmeldung ansehen</a></p><p>Dein Orga-Team</p>', 'mail'),
        'auswahl' => 'angemeldet', 'berufsgruppe' => '', 'postfach' => 'system',
    ], null);
    rm_einreihen($gesendet, null);
    db_ausfuehren('DELETE FROM mail_ausgang WHERE rundmail_id = ?', [$gesendet]);
    db_ausfuehren("UPDATE rundmail SET status = 'gesendet', gesendet_zahl = empfaenger_zahl WHERE id = ?", [$gesendet]);
    $entwurf = rm_speichern(null, [
        'betreff' => 'WS 01 Atemweg: Raumänderung',
        'html' => html_bereinigen('<p>Hallo {vorname},</p><p>dein Workshop <strong>WS 01 Atemweg. Plan B.</strong> findet nicht im Skills-Lab 1 statt, sondern im <strong>Hörsaal-Nebenraum (EG)</strong>. Der Weg ist ausgeschildert:</p>'
            . ($bild !== null ? '<p><img src="/team/mailings/bild?id=' . $bild['id'] . '" alt="Lageplan" data-breite="100"></p>' : '')
            . '<p>Alles andere bleibt. Wir freuen uns auf dich!</p><p><a class="knopf" href="{link}">Deine Anmeldung ansehen</a></p><p>Dein Orga-Team</p>', 'mail'),
        'auswahl' => $termin > 0 ? 'termin:' . $termin : 'angemeldet', 'berufsgruppe' => '', 'postfach' => 'system',
    ], null);
    return ['gesendet' => $gesendet, 'entwurf' => $entwurf, 'bild' => $bild['id'] ?? null];
}

/**
 * Newsletter (AP-7, AP-19): drei erfundene Abonnierende – Nina auf
 * Wintersymposium und „Allgäu Akut“ mit Interesse Klinik, Otto auf „Allgäu
 * Akut“ mit Präklinik (beide bestätigt), Pia wartet noch auf die Bestätigung.
 * Es geht keine Mail raus.
 */
function beispieldaten_newsletter(): array
{
    $listen = array_column(nl_listen(), 'id', 'name');
    $nina = nl_person_anlegen('nina@example.org', 'Nina');
    nl_listen_setzen($nina, [$listen['Wintersymposium'] ?? 0, $listen['Allgäu Akut'] ?? 0], 'formular', 'klinik');
    $otto = nl_person_anlegen('otto@example.org', '');
    nl_listen_setzen($otto, [$listen['Allgäu Akut'] ?? 0], 'formular', 'praeklinik');
    nl_anfragen('pia@example.org', 'Pia', [$listen['Wintersymposium'] ?? 0], 'formular');
    db_ausfuehren("DELETE FROM mail_ausgang WHERE an = 'pia@example.org'");
    return ['nina' => $nina, 'otto' => $otto];
}

/**
 * Teilnahme (AP-10): Paula ist in ihrem Workshop WS 01 nicht erschienen;
 * Leas Zertifikat ist freigeschaltet (direkt gesetzt, weil die Veranstaltung
 * im Datensatz in der Zukunft liegt); dazu eine erfundene Unterschrift (mit GD
 * gezeichneter Schwung, keine echte Unterschrift). Es geht keine Mail raus.
 */
function beispieldaten_teilnahme(array $anm): array
{
    $ws = db_wert("SELECT id FROM platz WHERE anmeldung_id = ? AND termin_id > 0 AND status = 'fest' ORDER BY id LIMIT 1", [$anm['paula']]);
    if ($ws !== null) {
        tn_setzen((int)$ws, false, null);
    }
    db_ausfuehren('UPDATE anmeldung SET zertifikat_am = ? WHERE id = ?', [db_jetzt(), $anm['lea']]);
    if (foto_moeglich()) {
        $b = imagecreatetruecolor(600, 160);
        imagesavealpha($b, true);
        imagealphablending($b, false);
        imagefill($b, 0, 0, imagecolorallocatealpha($b, 255, 255, 255, 127));
        imagealphablending($b, true);
        imagesetthickness($b, 5);
        $tinte = imagecolorallocate($b, 20, 40, 110);
        $vorher = null;
        for ($x = 20; $x <= 560; $x += 4) {
            $y = (int)(90 + 40 * sin($x / 38) * cos($x / 90) - ($x > 420 ? ($x - 420) / 4 : 0));
            if ($vorher !== null) {
                imageline($b, $vorher[0], $vorher[1], $x, $y, $tinte);
            }
            $vorher = [$x, $y];
        }
        ob_start();
        imagepng($b);
        unterschrift_schreiben((string)ob_get_clean());
        imagedestroy($b);
    }
    return ['paula_ws' => $ws !== null ? (int)$ws : null];
}

/**
 * Mehrere Veranstaltungen (E-58): eine abgeschlossene Vorjahres-Veranstaltung
 * „wintersymposium2026“ mit einem Vortrag und einem Workshop. Lea (mit Konto)
 * war dabei, ihr Zertifikat ist freigeschaltet – für den Rückblick unter
 * „Mein Konto“ und die Archiv-Seite /wintersymposium2026. Keine Mails.
 */
function beispieldaten_vorjahr(array $anm): array
{
    // Reihe Wintersymposium (AP-19): die Migration legt sie für die erste Veranstaltung an
    $r = va_anlegen('wintersymposium2026', 'Allgäuer Winter-Notfallsymposium', null, null, va_reihe_von((int)va_aktuell_id())['id'] ?? 0);
    if (!isset($r['id'])) {
        throw new RuntimeException('Beispieldaten Vorjahr: ' . ($r['fehler'] ?? ''));
    }
    $vid = (int)$r['id'];
    va_mit($vid, function () use ($anm): void {
        $tag = gmdate('Y-m-d', time() - 300 * 86400);
        foreach (['veranstaltung_datum' => $tag, 'veranstaltung_beginn' => '18:00', 'veranstaltung_ende' => '22:00', 'veranstaltung_ort' => 'Hörsaal Testklinik',
            'veranstaltung_kurz' => 'Wintersymposium', 'veranstaltung_auflage' => '2. Auflage', 'veranstaltung_kapazitaet' => '200',
            'anmeldung_start' => gmdate('Y-m-d H:i:s', time() - 360 * 86400), 'berufsgruppen' => VA_KATALOG['berufsgruppen']['start'],
            'cme_punkte' => '4', 'cme_kategorie' => 'A', 'cme_kammer' => 'Beispiel-Landesärztekammer', 'zertifikat_leitung' => 'Dr. Erika Erfunden'] as $k => $w) {
            einstellung_setzen($k, $w);
        }
        einstellung_setzen('veranstaltung_name', 'Wintersymposium 2026');
        inhalt_setzen('start_unter', 'Rückblick auf die zweite Auflage.');
        foreach ([['typ' => 'vortrag', 'kuerzel' => 'VT 01', 'titel' => 'Schock. Was jetzt?', 'ort' => 'Hörsaal', 'beginn' => '18:15', 'ende' => '19:00'],
            ['typ' => 'workshop', 'kuerzel' => 'WS 01', 'titel' => 'Thoraxdrainage', 'ort' => 'Skills-Lab 1', 't_beginn' => ['19:30'], 't_ende' => ['20:30'], 't_plaetze' => ['12']]] as $e) {
            $p = programm_punkt_pruefen($e);
            programm_punkt_speichern(null, $p, null);
        }
        programm_veroeffentlichen(null);
        $lea = anm_laden($anm['lea']);
        $w = anm_daten_pruefen(['vorname' => $lea['vorname'], 'nachname' => $lea['nachname'], 'email' => $lea['email'], 'berufsgruppe' => $lea['berufsgruppe'],
            'beruf_sonstige' => '', 'institution' => $lea['institution'], 'efn' => (string)$lea['efn'], 'essen' => 'egal'])['werte'];
        $ws = anm_workshops()[0];
        $e = anm_anlegen($w, ['fest' => [$ws['id'] => (int)$ws['termine'][0]['id']], 'warte' => []], false);
        db_ausfuehren("UPDATE anmeldung SET status = 'bestaetigt', bestaetigt_am = ?, bestaetigen_bis = NULL, konto_id = ?, zertifikat_am = ? WHERE id = ?",
            [db_jetzt(), $anm['lea_konto'], db_jetzt(), $e['id']]);
    });
    va_abschliessen($vid, null);
    db_ausfuehren('DELETE FROM mail_ausgang');
    return ['id' => $vid];
}

/**
 * Fortbildungsabend klinische Notfallmedizin (Admin 2026-10-31): vergangener,
 * abgeschlossener Vortragsabend vor 100 Tagen – ohne Essen und Workshops, mit
 * Fortbildungspunkten. Lea (mit Konto) und Kai (Arzt ohne Konto) waren da,
 * Nora ist nicht erschienen. Damit stehen drei Veranstaltungen im Datensatz:
 * Wintersymposium 2027 (aktuell), dieser Abend, Wintersymposium 2026.
 */
function beispieldaten_abend(array $anm): array
{
    // Eigene Reihe „Fortbildungsabend“ mit ihrem Newsletter (AP-19)
    $r = va_anlegen('fortbildungsabend-notfallmedizin', 'Fortbildungsabend klinische Notfallmedizin', null, null, beispieldaten_reihe_abend());
    if (!isset($r['id'])) {
        throw new RuntimeException('Beispieldaten Abend: ' . ($r['fehler'] ?? ''));
    }
    $vid = (int)$r['id'];
    $ids = va_mit($vid, function () use ($anm): array {
        $tag = gmdate('Y-m-d', time() - 100 * 86400);
        foreach (['veranstaltung_art' => 'vortrag', 'veranstaltung_datum' => $tag, 'veranstaltung_beginn' => '19:00', 'veranstaltung_ende' => '21:00',
            'veranstaltung_ort' => 'Hörsaal Testklinik', 'veranstaltung_kurz' => 'Fortbildungsabend', 'veranstaltung_kapazitaet' => '80',
            'mit_essen' => 'nein', 'mit_cme' => 'ja', 'mit_zertifikat' => 'ja',
            'anmeldung_start' => gmdate('Y-m-d H:i:s', time() - 160 * 86400), 'berufsgruppen' => VA_KATALOG['berufsgruppen']['start'],
            'cme_punkte' => '2', 'cme_kategorie' => 'A', 'cme_kammer' => 'Beispiel-Landesärztekammer', 'zertifikat_leitung' => 'Dr. Erika Erfunden'] as $k => $w) {
            einstellung_setzen($k, $w);
        }
        einstellung_setzen('veranstaltung_name', 'Fortbildungsabend klinische Notfallmedizin');
        inhalt_setzen('start_unter', 'Zwei Vorträge, ein Fall, viel Zeit für Fragen.');
        foreach ([['typ' => 'vortrag', 'kuerzel' => 'VT 01', 'titel' => 'Lungenembolie in der Notaufnahme', 'ort' => 'Hörsaal', 'beginn' => '19:00', 'ende' => '19:40'],
            ['typ' => 'vortrag', 'kuerzel' => 'VT 02', 'titel' => 'Hyperkaliämie. Erkennen und handeln.', 'ort' => 'Hörsaal', 'beginn' => '19:45', 'ende' => '20:25'],
            ['typ' => 'fall', 'kuerzel' => 'FB 01', 'titel' => 'Fall des Abends', 'ort' => 'Hörsaal', 'beginn' => '20:30', 'ende' => '21:00']] as $e) {
            $p = programm_punkt_pruefen($e);
            if ($p['fehler'] !== []) {
                throw new RuntimeException('Beispieldaten Abend: ' . json_encode($p['fehler'], JSON_UNESCAPED_UNICODE));
            }
            programm_punkt_speichern(null, $p, null);
        }
        programm_veroeffentlichen(null);
        $bg = va_liste('berufsgruppen');
        $lea = anm_laden($anm['lea']);
        $personen = [
            'lea' => [$lea['vorname'], $lea['nachname'], $lea['email'], $lea['berufsgruppe'], $lea['institution'], (string)$lea['efn'], $anm['lea_konto']],
            'kai' => ['Kai', 'Abend', 'kai.abend@example.org', $bg[0], 'Klinikum Beispielstadt', '', null],
            'nora' => ['Nora', 'Notfall', 'nora.notfall@example.org', $bg[1] ?? $bg[0], 'Rettungswache Musterdorf', '', null],
        ];
        $ids = [];
        foreach ($personen as $k => [$vor, $nach, $mail, $beruf, $inst, $efn, $konto]) {
            $w = anm_daten_pruefen(['vorname' => $vor, 'nachname' => $nach, 'email' => $mail, 'berufsgruppe' => $beruf,
                'beruf_sonstige' => '', 'institution' => $inst, 'efn' => $efn, 'essen' => 'egal'])['werte'];
            $e = anm_anlegen($w, ['fest' => [], 'warte' => []], false);
            db_ausfuehren("UPDATE anmeldung SET status = 'bestaetigt', bestaetigt_am = ?, bestaetigen_bis = NULL, konto_id = ?, zertifikat_am = ? WHERE id = ?",
                [db_jetzt(), $konto, $k === 'nora' ? null : db_jetzt(), $e['id']]);
            $ids[$k] = (int)$e['id'];
        }
        tn_setzen((int)db_wert('SELECT id FROM platz WHERE anmeldung_id = ? AND termin_id = 0', [$ids['nora']]), false, null);
        return $ids;
    });
    va_abschliessen($vid, null);
    db_ausfuehren('DELETE FROM mail_ausgang');
    return ['id' => $vid] + $ids;
}

/**
 * Dieselbe Person im Programm zweier Veranstaltungen (AP-30): $dozentId hält
 * zusätzlich einen Vortrag beim Fortbildungsabend. Nicht Teil von
 * beispieldaten_laden(). Gibt die ID des Vortrags zurück.
 */
function beispieldaten_dozent_abend(int $abendId, int $dozentId): int
{
    return va_mit($abendId, function () use ($dozentId): int {
        $r = programm_punkt_pruefen(['typ' => 'vortrag', 'kuerzel' => 'VT 03', 'titel' => 'Schmerz richtig behandeln', 'ort' => 'Hörsaal', 'beginn' => '20:25', 'ende' => '20:30', 'dozenten' => [$dozentId]]);
        if ($r['fehler'] !== []) {
            throw new RuntimeException('Beispieldaten Dozent Abend: ' . json_encode($r['fehler'], JSON_UNESCAPED_UNICODE));
        }
        return programm_punkt_speichern(null, $r, null);
    });
}

/** Reihe „Fortbildungsabend“ (AP-19): vorhanden oder neu, mit eigener Newsletter-Liste. Gibt die ID zurück. */
function beispieldaten_reihe_abend(): int
{
    foreach (va_reihen() as $r) {
        if ($r['name'] === 'Fortbildungsabend') {
            return $r['id'];
        }
    }
    return va_reihe_speichern(null, va_reihe_pruefen(['name' => 'Fortbildungsabend', 'kurz' => 'Fortbildungsabend', 'beschreibung' => 'Vortragsabende zur klinischen Notfallmedizin: Termine und Themen.'])['werte'], null);
}

/**
 * Rita Reihe (AP-19, E-71 (3)): Admin für die Reihe „Fortbildungsabend“ – sieht
 * deren Veranstaltungen, auch neue, und verschickt ihren Newsletter, aber nicht
 * „Allgäu Akut“. Nicht Teil von beispieldaten_laden(). Gibt die Konto-ID zurück.
 */
function beispieldaten_admin_reihe(): int
{
    $k = konto_per_email('rita.reihe@example.org');
    $id = $k !== null ? (int)$k['id'] : konto_anlegen('Rita Reihe', 'rita.reihe@example.org', 'admin', BEISPIEL_PASSWORT_ADMIN, null);
    va_rechte_setzen($id, false, [], null, [beispieldaten_reihe_abend()]);
    return $id;
}

/**
 * Ada Abend (AP-12, E-60): Admin nur für den Fortbildungsabend – sieht im
 * Team-Bereich nur ihn, nicht die Wintersymposien und nicht den Bereich System.
 * Team-Konten bleiben beim erneuten Laden; die Zuordnung wird neu gesetzt.
 */
function beispieldaten_admin(int $abendId): int
{
    $k = konto_per_email('ada.abend@example.org');
    $id = $k !== null ? (int)$k['id'] : konto_anlegen('Ada Abend', 'ada.abend@example.org', 'admin', BEISPIEL_PASSWORT_ADMIN, null);
    va_rechte_setzen($id, false, [$abendId], null);
    return $id;
}

/**
 * Viele Anmeldungen (AP-24, E-86): $anzahl erfundene Personen (Vor- und
 * Nachnamen aus festen Listen, Adressen bei example.org, Institutionen
 * erfunden) für die gruppierte Personen-Seite. Etwa jede zehnte bleibt
 * unbestätigt; ist das Symposium voll, kommen die übrigen auf die Warteliste
 * (wie beim Anmelden). Rund jede dritte wünscht sich ein oder zwei Workshops:
 * fester Platz, solange frei, sonst Warteliste. Zwei Adressen bekommen eine
 * nicht zugestellte Mail. Feste Reihenfolge (kein Zufall), daher in jedem Lauf
 * gleich. Nicht Teil von beispieldaten_laden(): Die übrigen Prüfungen rechnen
 * mit wenigen Personen. Gibt die Anmelde-IDs zurück.
 */
function beispieldaten_viele(int $anzahl = 240): array
{
    $vor = ['Anna', 'Ben', 'Clara', 'David', 'Elif', 'Felix', 'Greta', 'Hannes', 'Ida', 'Jonas', 'Katrin', 'Lukas', 'Mara', 'Niklas', 'Olga', 'Rosa', 'Simon', 'Tina', 'Uwe', 'Vera', 'Xaver', 'Yasmin', 'Zoe', 'Moritz'];
    $nach = ['Albrecht', 'Bauer', 'Christ', 'Dorn', 'Eder', 'Fink', 'Graf', 'Haas', 'Ihle', 'Jung', 'Keller', 'Lang', 'Maier', 'Nagel', 'Ott', 'Pohl', 'Rauch', 'Sauter', 'Thaler', 'Ulrich', 'Vogt', 'Wagner', 'Zeller', 'Brunner'];
    $inst = ['Klinikum Beispielhausen', 'Rettungswache Nord', 'Kreisklinik Musterberg', 'Rettungsdienst Südkreis', 'Universitätsklinik Testingen', 'Praxis am Markt', 'Luftrettung Station Beispiel', 'Bergwacht Talgrund'];
    $berufe = va_liste('berufsgruppen');
    $essen = array_keys(ANM_ESSEN);
    $termine = [];
    foreach (anm_workshops(true) as $w) {
        foreach ($w['termine'] as $t) {
            $termine[] = (int)$t['id'];
        }
    }
    $ids = [];
    for ($i = 0; $i < $anzahl; $i++) {
        $v = $vor[$i % count($vor)];
        $n = $nach[intdiv($i, count($vor)) % count($nach)];
        $email = mb_strtolower($v . '.' . $n) . ($i >= count($vor) * count($nach) ? $i : '') . '@example.org';
        $beruf = $berufe[($i * 7) % count($berufe)];
        $r = anm_daten_pruefen(['vorname' => $v, 'nachname' => $n, 'email' => $email, 'berufsgruppe' => $beruf,
            'beruf_sonstige' => $beruf === 'Sonstige' ? 'Notfallseelsorge' : '', 'institution' => $inst[($i * 5) % count($inst)], 'efn' => '', 'essen' => $essen[($i * 3) % count($essen)]]);
        if ($r['fehler'] !== []) {
            throw new RuntimeException('Beispieldaten viele: ' . json_encode($r['fehler'], JSON_UNESCAPED_UNICODE));
        }
        $e = anm_anlegen($r['werte'], ['fest' => [], 'warte' => []], false);
        if ($e['art'] !== 'neu') {
            continue; // Adresse schon angemeldet (erneuter Aufruf)
        }
        $ids[] = (int)$e['id'];
        if ($i % 10 !== 9) {
            anm_link_einloesen(anm_link_erzeugen($e['id'], 'bestaetigen', time() + 3600));
        }
        // Workshops nur mit Platz beim Symposium (wie beim Anmelden)
        if ($termine !== [] && $i % 3 === 0 && !$e['warteliste']) {
            foreach (array_unique([$termine[$i % count($termine)], $termine[($i * 5 + 1) % count($termine)]]) as $k => $tid) {
                if ($k === 0 || $i % 2 === 0) {
                    anm_platz_anlegen($e['id'], $tid, anm_frei($tid) > 0 ? 'fest' : 'warte', time() - $i * 60);
                }
            }
        }
    }
    db_ausfuehren('DELETE FROM mail_ausgang');
    foreach (array_slice($ids, 0, 2) as $id) {
        // erfundene Fehlermeldung des Mailservers, keine echte Zustellung
        mail_einreihen((string)anm_laden($id)['email'], 'Beispiel', 'Beispiel');
        db_ausfuehren("UPDATE mail_ausgang SET status = 'fehler', fehler = '550 Postfach unbekannt (Beispiel)' WHERE id = (SELECT id FROM (SELECT MAX(id) AS id FROM mail_ausgang) x)");
    }
    return $ids;
}

/**
 * Warteliste mit freien Plätzen (AP-14, Review B-2/B-3): Wanda steht seit drei
 * Tagen auf der Warteliste von WS 01 19:30, der Termin hat inzwischen wieder
 * freie Plätze (typisch nach der Nachrück-Grenze). Ihr Eintrag muss beim
 * Speichern – durch das Team oder sie selbst – erhalten bleiben.
 * Nicht Teil von beispieldaten_laden(): Vor der Nachrück-Grenze böte der Job
 * den freien Platz sofort an, das verschiebt die Abläufe der AP-4-Prüfungen.
 * Aufruf im Browser-Durchlauf (vorbereiten.php) und in lauf.php (AP-14).
 * Gibt ['wanda' => Anmeldung, 'termin' => Termin] zurück.
 */
function beispieldaten_warteliste(): array
{
    $termin = 0;
    foreach (anm_workshops(true) as $w) {
        foreach ($w['termine'] as $t) {
            if ($w['kuerzel'] === 'WS 01' && $t['beginn'] === '19:30') {
                $termin = (int)$t['id'];
            }
        }
    }
    if ($termin === 0 || anm_frei($termin) <= 0) {
        throw new RuntimeException('Beispieldaten Warteliste: WS 01 19:30 fehlt oder ist voll');
    }
    $r = anm_daten_pruefen(['vorname' => 'Wanda', 'nachname' => 'Warte', 'email' => 'wanda.warte@example.org', 'berufsgruppe' => 'NotfallsanitäterIn', 'institution' => 'Rettungswache Wartedorf', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal']);
    $e = anm_anlegen($r['werte'], ['fest' => [], 'warte' => []], false);
    if ($e['art'] !== 'neu') {
        throw new RuntimeException('Beispieldaten Warteliste: ' . json_encode($e, JSON_UNESCAPED_UNICODE));
    }
    anm_link_einloesen(anm_link_erzeugen($e['id'], 'bestaetigen', time() + 3600));
    // direkt eingetragen: ein freier Termin nimmt keine neuen Warte-Einträge an
    anm_platz_anlegen($e['id'], $termin, 'warte', time() - 3 * 86400);
    db_ausfuehren('DELETE FROM mail_ausgang');
    return ['wanda' => $e['id'], 'termin' => $termin];
}

/**
 * Warteliste eines vollen Termins (AP-5, Team-Prüfungen): Wilma (bestätigt)
 * steht auf der Warteliste von WS 02 20:30, hinter Paulas offenem Angebot.
 * Nicht Teil von beispieldaten_laden(). Es geht keine Mail raus.
 * Gibt ['wilma' => Anmeldung, 'termin' => Termin, 'platz' => Warte-Platz] zurück.
 */
function beispieldaten_warteliste_voll(): array
{
    $termin = 0;
    $workshop = 0;
    foreach (anm_workshops(true) as $w) {
        foreach ($w['termine'] as $t) {
            if ($w['kuerzel'] === 'WS 02' && $t['beginn'] === '20:30') {
                [$termin, $workshop] = [(int)$t['id'], (int)$w['id']];
            }
        }
    }
    if ($termin === 0 || anm_frei($termin) > 0) {
        throw new RuntimeException('Beispieldaten Warteliste voll: WS 02 20:30 fehlt oder ist nicht voll');
    }
    $r = anm_daten_pruefen(['vorname' => 'Wilma', 'nachname' => 'Wartend', 'email' => 'wilma@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'Klinik am Probeberg', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal']);
    $e = anm_anlegen($r['werte'], ['fest' => [], 'warte' => [$termin]], false);
    if ($e['art'] !== 'neu') {
        throw new RuntimeException('Beispieldaten Warteliste voll: ' . json_encode($e, JSON_UNESCAPED_UNICODE));
    }
    anm_link_einloesen(anm_link_erzeugen($e['id'], 'bestaetigen', time() + 3600));
    db_ausfuehren('DELETE FROM mail_ausgang');
    return ['wilma' => $e['id'], 'termin' => $termin, 'workshop' => $workshop,
        'platz' => (int)db_wert('SELECT id FROM platz WHERE anmeldung_id = ? AND termin_id = ?', [$e['id'], $termin])];
}

/**
 * Eine weitere Person meldet sich an (AP-30): $vor als Vorname und in der
 * Adresse, Wahl wie anm_anlegen(); mit $bestaetigen klickt sie auch den Link.
 * Nicht Teil von beispieldaten_laden(). Mails bleiben in der Warteschlange.
 * Gibt das Ergebnis von anm_anlegen() zurück.
 */
function beispieldaten_person(string $vor, array $fest = [], array $warte = [], bool $bestaetigen = true): array
{
    $r = anm_daten_pruefen(['vorname' => $vor, 'nachname' => 'Beispielperson', 'email' => strtolower($vor) . '@example.org', 'berufsgruppe' => 'Pflege/MFA',
        'institution' => 'Klinik am Probeberg', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal']);
    if ($r['fehler'] !== []) {
        throw new RuntimeException('Beispieldaten Person: ' . json_encode($r['fehler'], JSON_UNESCAPED_UNICODE));
    }
    $e = anm_anlegen($r['werte'], ['fest' => $fest, 'warte' => $warte], false);
    if ($e['art'] === 'neu' && $bestaetigen) {
        anm_link_einloesen(anm_link_erzeugen((int)$e['id'], 'bestaetigen', time() + 3600));
    }
    return $e;
}

/**
 * Namen mit Umlauten und Akzenten (AP-30, Sortieren und PDF): bestätigt, mit
 * Platz, wenn einer frei ist. Reihenfolge der Rückgabe = richtige Sortierung
 * nach Nachname. Nicht Teil von beispieldaten_laden(). Gibt [Nachname => Anmeldung] zurück.
 */
function beispieldaten_akzente(): array
{
    $ids = [];
    foreach (['Älbler' => 'Ägidius', 'Doğan' => 'İnanç', 'Kovačević' => 'Đorđe', 'Müller' => 'Zoë', 'Nguyễn' => 'Thị', 'Özdemir' => 'Şule', 'Šimek' => 'Jiří', 'Wałęsa' => 'Łucja', 'Zoller' => 'Ada'] as $nach => $vor) {
        $r = anm_daten_pruefen(['vorname' => $vor, 'nachname' => $nach, 'email' => 'akzent' . count($ids) . '@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'Klinik am Probeberg', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'vegetarisch']);
        if ($r['fehler'] !== []) {
            throw new RuntimeException('Beispieldaten Akzente: ' . json_encode($r['fehler'], JSON_UNESCAPED_UNICODE));
        }
        $e = anm_anlegen($r['werte'], ['fest' => [], 'warte' => []], false);
        anm_link_einloesen(anm_link_erzeugen((int)$e['id'], 'bestaetigen', time() + 3600));
        $ids[$nach] = (int)$e['id'];
    }
    return $ids;
}

/**
 * Bestätigtes Teilnehmenden-Konto ohne Anmeldung (AP-30): Olga Ohne, mit
 * Passwort BEISPIEL_PASSWORT und Profil. Nicht Teil von beispieldaten_laden().
 * Gibt die Konto-ID zurück.
 */
function beispieldaten_konto_fertig(): int
{
    $id = konto_anlegen('Olga Ohne', 'olga.ohne@example.org', 'teilnehmend', BEISPIEL_PASSWORT);
    db_ausfuehren('UPDATE konto SET email_bestaetigt_am = ? WHERE id = ?', [db_jetzt(), $id]);
    konto_profil_setzen($id, ['vorname' => 'Olga', 'nachname' => 'Ohne', 'berufsgruppe' => 'Pflege/MFA', 'beruf_sonstige' => '', 'institution' => 'Klinik Ohneberg', 'efn' => '']);
    return $id;
}

/**
 * Konto ohne Anmeldung (AP-4b/AP-5): Nils hat sich nur registriert und die
 * Adresse noch nicht bestätigt – für Personenliste, Filter und „Rolle
 * vergeben“. Nicht Teil von beispieldaten_laden(). Es geht keine Mail raus.
 * Gibt die Konto-ID zurück.
 */
function beispieldaten_nur_konto(): int
{
    tk_registrieren('Nils Nurkonto', 'nils.nurkonto@example.org');
    db_ausfuehren("DELETE FROM mail_ausgang WHERE an = 'nils.nurkonto@example.org'");
    return (int)konto_per_email('nils.nurkonto@example.org')['id'];
}

/**
 * Weitere Angemeldete (AP-6, Mailing-Prüfungen): acht bestätigte Personen mit
 * Platz beim Symposium, ohne Workshops – genug Empfänger für Tageslimits.
 * Mit Lea und Paula sind dann zehn angemeldet, zwei davon StudentIn (Sam,
 * Stella). Nicht Teil von beispieldaten_laden(). Es geht keine Mail raus.
 * Gibt die Anmelde-IDs zurück.
 */
function beispieldaten_angemeldete(): array
{
    $ids = [];
    foreach ([['Anton', 'Acht', 'NotfallsanitäterIn'], ['Berta', 'Brief', 'Pflege/MFA'], ['Carl', 'Christ', 'ÄrztIn'], ['Dora', 'Dorf', 'NotfallsanitäterIn'],
        ['Emil', 'Eck', 'Pflege/MFA'], ['Frida', 'Fels', 'NotfallsanitäterIn'], ['Sam', 'Studi', 'StudentIn'], ['Stella', 'Studi', 'StudentIn']] as [$vor, $nach, $beruf]) {
        $r = anm_daten_pruefen(['vorname' => $vor, 'nachname' => $nach, 'email' => strtolower($vor) . '.' . strtolower($nach) . '@example.org', 'berufsgruppe' => $beruf,
            'institution' => 'Rettungswache Musterdorf', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal']);
        if ($r['fehler'] !== []) {
            throw new RuntimeException('Beispieldaten Angemeldete: ' . json_encode($r['fehler'], JSON_UNESCAPED_UNICODE));
        }
        $e = anm_anlegen($r['werte'], ['fest' => [], 'warte' => []], false);
        anm_link_einloesen(anm_link_erzeugen($e['id'], 'bestaetigen', time() + 3600));
        $ids[] = (int)$e['id'];
    }
    db_ausfuehren('DELETE FROM mail_ausgang');
    return $ids;
}

/**
 * Löschfristen (AP-9, E-59): „Altes Symposium“ vor 15 Monaten mit drei
 * bestätigten, anwesenden Personen – Ada Altdaten (Ärztin mit EFN, ohne
 * Konto), Pia Pflege (ohne Konto) und Kai Konto (Arzt mit Teilnehmenden-
 * Konto) – sowie „Neues Symposium“ vor 13 Monaten mit Nora Neu (ohne Konto).
 * Nicht Teil von beispieldaten_laden(): der Datenschutz-Job leerte die alten
 * Anmeldungen sofort. Es geht keine Mail raus.
 * Gibt ['alt' => …, 'neu' => … (Veranstaltungen), 'ada', 'pia', 'kai', 'nora' (Anmeldungen), 'kai_konto' => …] zurück.
 */
function beispieldaten_fristen(): array
{
    $person = function (int $vid, array $d): int {
        return va_mit($vid, function () use ($d): int {
            $r = anm_daten_pruefen($d + ['beruf_sonstige' => '', 'essen' => 'egal']);
            if ($r['fehler'] !== []) {
                throw new RuntimeException('Beispieldaten Fristen: ' . json_encode($r['fehler'], JSON_UNESCAPED_UNICODE));
            }
            $e = anm_anlegen($r['werte'], ['fest' => [], 'warte' => []], false);
            db_ausfuehren("UPDATE anmeldung SET status = 'bestaetigt', bestaetigt_am = ?, bestaetigen_bis = NULL WHERE id = ?", [db_jetzt(), $e['id']]);
            return (int)$e['id'];
        });
    };
    $va = function (string $kuerzel, string $name, int $monate): int {
        $r = va_anlegen($kuerzel, $name, null, null);
        if (!isset($r['id'])) {
            throw new RuntimeException('Beispieldaten Fristen: ' . ($r['fehler'] ?? ''));
        }
        va_mit((int)$r['id'], function () use ($monate): void {
            foreach (['veranstaltung_datum' => ds_vor_monaten($monate, time()), 'berufsgruppen' => VA_KATALOG['berufsgruppen']['start'],
                'cme_punkte' => '4', 'cme_veranstaltungsnummer' => '2760001', 'cme_kammer' => 'Beispielkammer'] as $k => $w) {
                einstellung_setzen($k, $w);
            }
        });
        return (int)$r['id'];
    };
    $alt = $va('altes-symposium', 'Altes Symposium', 15);
    $neu = $va('neues-symposium', 'Neues Symposium', 13);
    $ids = ['alt' => $alt, 'neu' => $neu,
        'ada' => $person($alt, ['vorname' => 'Ada', 'nachname' => 'Altdaten', 'email' => 'ada.alt@example.org', 'berufsgruppe' => 'ÄrztIn', 'institution' => 'Klinik A', 'efn' => '802760012345673']),
        'pia' => $person($alt, ['vorname' => 'Pia', 'nachname' => 'Pflege', 'email' => 'pia.alt@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'Klinik B', 'efn' => '']),
        'kai' => $person($alt, ['vorname' => 'Kai', 'nachname' => 'Konto', 'email' => 'kai.alt@example.org', 'berufsgruppe' => 'ÄrztIn', 'institution' => 'Klinik C', 'efn' => '']),
        'nora' => $person($neu, ['vorname' => 'Nora', 'nachname' => 'Neu', 'email' => 'nora.neu@example.org', 'berufsgruppe' => 'Pflege/MFA', 'institution' => 'Klinik D', 'efn' => ''])];
    // verknüpft wird im Kontext der Veranstaltung der Anmeldung
    $ids['kai_konto'] = (int)va_mit($alt, fn() => tk_anlegen_aus_anmeldung($ids['kai']));
    db_ausfuehren('DELETE FROM mail_ausgang');
    return $ids;
}

/** Kurzes Mailing als Entwurf (AP-30), z. B. für den Versand. $auswahl wie in rm_auswahl_optionen() oder 'nl:<liste>'. Gibt die ID zurück. */
function beispieldaten_mailing(string $betreff, string $auswahl = 'angemeldet'): int
{
    return (int)rm_speichern(null, ['betreff' => $betreff, 'html' => '<p>Hallo {vorname}, danke, dass du dabei bist.</p>', 'auswahl' => $auswahl, 'berufsgruppe' => '', 'postfach' => 'system'], null);
}

/**
 * Eintrag im Newsletter (AP-30, E-104), z. B. an der Adresse eines Kontos:
 * bestätigte Listen und solche, die noch auf die Bestätigung warten. Es geht
 * keine Mail raus. Gibt die ID der Person zurück.
 */
function beispieldaten_newsletter_eintrag(string $email, string $vorname, array $bestaetigt, array $offen = [], string $interessen = 'klinik'): int
{
    $id = nl_person_anlegen($email, $vorname);
    nl_listen_setzen($id, $bestaetigt, 'formular', $interessen);
    foreach ($offen as $liste) {
        db_ausfuehren("INSERT INTO newsletter_abo (person_id, liste_id, status, quelle, angefragt_am) VALUES (?, ?, 'offen', 'formular', ?)", [$id, $liste, db_jetzt()]);
    }
    return $id;
}

/**
 * Dankesmail an die Anwesenden einer vergangenen Veranstaltung (AP-30, M-10),
 * zum Beispiel des alten Symposiums aus beispieldaten_fristen(): Die
 * Empfängerliste gibt es noch, wenn deren Anmeldungen geleert werden. Es geht
 * keine Mail raus. Gibt die ID des Mailings zurück.
 */
function beispieldaten_dankesmail(int $va): int
{
    return va_mit($va, function (): int {
        $id = beispieldaten_mailing('Danke, dass du dabei warst');
        rm_einreihen($id, null, time() - 400 * 86400);
        db_ausfuehren('DELETE FROM mail_ausgang WHERE rundmail_id = ?', [$id]);
        db_ausfuehren("UPDATE rundmail SET status = 'gesendet', gesendet_zahl = empfaenger_zahl WHERE id = ?", [$id]);
        return $id;
    });
}

/**
 * Team-Mitglied mit eigener Anmeldung (AP-14, Review S-1): Olaf Orga, Admin
 * für die aktuelle Veranstaltung, hat sich selbst angemeldet (vom Team
 * angelegt, bestätigt); die Anmeldung ist mit seinem Team-Konto verknüpft.
 * Ihre Adresse ist die Login-Adresse und darf sich über die Anmeldung nicht
 * ändern. Nicht Teil von beispieldaten_laden(). Es geht keine Mail raus.
 * Gibt ['konto' => Konto, 'anmeldung' => Anmeldung] zurück.
 */
function beispieldaten_team_anmeldung(): array
{
    $konto = konto_anlegen('Olaf Orga', 'olaf.orga@example.org', 'admin');
    va_rechte_setzen($konto, false, [va_id()], null);
    $e = team_anlegen(['vorname' => 'Olaf', 'nachname' => 'Orga', 'email' => 'olaf.orga@example.org', 'berufsgruppe' => 'NotfallsanitäterIn',
        'institution' => 'Rettungswache Musterdorf', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal'], true, false);
    if (!isset($e['id'])) {
        throw new RuntimeException('Beispieldaten Team-Anmeldung: ' . json_encode($e, JSON_UNESCAPED_UNICODE));
    }
    tk_verknuepfen($konto);
    if ((int)(anm_laden($e['id'])['konto_id'] ?? 0) !== $konto) {
        throw new RuntimeException('Beispieldaten Team-Anmeldung: nicht mit dem Konto verknüpft');
    }
    db_ausfuehren('DELETE FROM mail_ausgang');
    return ['konto' => $konto, 'anmeldung' => (int)$e['id']];
}

/**
 * Offene Einladung ins Team (E-82): Iris Offen ist als Admin eingeladen, hat
 * den Einrichtungslink aber nie benutzt (kein Passwort, kein zweiter Faktor).
 * Zum Prüfen von „Einladung löschen“. Nicht Teil von beispieldaten_laden().
 * Es geht keine Mail raus. Gibt die Konto-ID zurück.
 */
function beispieldaten_einladung_offen(): int
{
    $id = konto_anlegen('Iris Offen', 'iris.offen@example.org', 'admin');
    konto_link_erzeugen($id, 'einrichten');
    db_ausfuehren('DELETE FROM mail_ausgang');
    return $id;
}

/**
 * Konto nur mit früherer Anmeldung (AP-16, Review B-4): Kai (beim
 * Fortbildungsabend dabei) legt nachträglich ein Teilnehmenden-Konto an. In
 * der aktuellen Veranstaltung hat er keine Anmeldung. Braucht die IDs aus
 * beispieldaten_abend(). Nicht Teil von beispieldaten_laden(). Keine Mails.
 * Gibt die Konto-ID zurück.
 */
function beispieldaten_konto_abend(array $abend): int
{
    $konto = va_mit((int)$abend['id'], fn() => tk_anlegen_aus_anmeldung((int)$abend['kai']));
    if ($konto === null || (int)anm_laden((int)$abend['kai'])['konto_id'] !== $konto) {
        throw new RuntimeException('Beispieldaten Konto Abend: Kai nicht verknüpft');
    }
    db_ausfuehren('DELETE FROM mail_ausgang');
    return $konto;
}

/**
 * Leere Entwurfs-Veranstaltung (HTTP-Prüfungen Programm und Rechte, AP-12):
 * „Sommerfest Notfallmedizin“ unter /sommerfest, ohne Programm und ohne
 * Anmeldungen, noch nicht öffentlich. Nicht Teil von beispieldaten_laden().
 * Gibt die ID der Veranstaltung zurück.
 */
function beispieldaten_entwurf(): int
{
    $r = va_anlegen('sommerfest', 'Sommerfest Notfallmedizin', null, null);
    if (!isset($r['id'])) {
        throw new RuntimeException('Beispieldaten Entwurf: ' . ($r['fehler'] ?? ''));
    }
    return (int)$r['id'];
}

/**
 * CME-Nachweis (AP-9, HTTP-Prüfung Seite „Daten“): ein abgelegter Nachweis von
 * Pia Probe aus einer längst geleerten Veranstaltung (Januar 2025), wie ihn der
 * Datenschutz-Job schreibt; die Anmeldung dazu gibt es nicht mehr.
 * Nicht Teil von beispieldaten_laden(). Gibt die ID des Nachweises zurück.
 */
function beispieldaten_cme_nachweis(): int
{
    db_ausfuehren(
        "INSERT INTO cme_nachweis (veranstaltung_id, anmeldung_id, veranstaltung, datum, nachname, vorname, efn, vnr, punkte, kammer, erstellt_am)
         VALUES (?, 999999, 'Wintersymposium 2025', '2025-01-15', 'Probe', 'Pia', '802760098765437', '2760000000000000', '6', 'Beispiel-Landesärztekammer', ?)",
        [va_id(), db_jetzt()]
    );
    return (int)db()->lastInsertId();
}

/**
 * Ada beim Fortbildungsabend (AP-16, Review B-4): Ada Abend (Admin nur für den
 * Abend) war dort selbst angemeldet und bestätigt, mit ihrer Team-Adresse
 * (Institution „Abendklinik“ zur Unterscheidung). Braucht die IDs aus
 * beispieldaten_abend(). Nicht Teil von beispieldaten_laden(). Keine Mails.
 * Gibt die Anmelde-ID zurück.
 */
function beispieldaten_ada_abend(array $abend): int
{
    $id = va_mit((int)$abend['id'], function (): int {
        $r = anm_daten_pruefen(['vorname' => 'Ada', 'nachname' => 'Abend', 'email' => 'ada.abend@example.org', 'berufsgruppe' => 'Pflege/MFA',
            'institution' => 'Abendklinik', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal']);
        $e = anm_anlegen($r['werte'], ['fest' => [], 'warte' => []], false);
        if (!in_array($e['art'], ['neu', 'vorhanden'], true)) {
            throw new RuntimeException('Beispieldaten Ada Abend: ' . json_encode($e, JSON_UNESCAPED_UNICODE));
        }
        db_ausfuehren("UPDATE anmeldung SET status = 'bestaetigt', bestaetigt_am = ?, bestaetigen_bis = NULL WHERE id = ?", [db_jetzt(), $e['id']]);
        return (int)$e['id'];
    });
    db_ausfuehren('DELETE FROM mail_ausgang');
    return $id;
}

/**
 * Newsletter-Mailing mit Bild (AP-16, Review S-5): Entwurf an die Liste
 * „Wintersymposium“ (gehört zu keiner Veranstaltung) mit einem erfundenen
 * Plakat. Admins dürfen das Bild nicht abrufen, BetreiberInnen schon. Braucht
 * GD (foto_moeglich()). Nicht Teil von beispieldaten_laden(). Keine Mails.
 * Gibt ['mailing' => …, 'bild' => …] zurück, ohne GD null.
 */
function beispieldaten_newsletter_mailing(): ?array
{
    if (!foto_moeglich()) {
        return null;
    }
    $g = imagecreatetruecolor(320, 160);
    imagefill($g, 0, 0, imagecolorallocate($g, 180, 140, 255));
    imagestring($g, 5, 20, 20, 'Plakat', imagecolorallocate($g, 0, 30, 58));
    ob_start();
    imagepng($g);
    $bild = rm_bild_aus_daten((string)ob_get_clean(), null);
    imagedestroy($g);
    $liste = (int)(array_column(nl_listen(), 'id', 'name')['Wintersymposium'] ?? 0);
    $id = rm_speichern(null, [
        'betreff' => 'Neues vom Wintersymposium',
        'html' => html_bereinigen('<p>Hallo,</p><p><img src="/team/mailings/bild?id=' . $bild['id'] . '" alt="Plakat" data-breite="100"></p>', 'mail'),
        'auswahl' => 'nl:' . $liste, 'berufsgruppe' => '', 'postfach' => 'newsletter',
    ], null);
    return ['mailing' => (int)$id, 'bild' => (int)$bild['id']];
}

/**
 * Sicherung (AP-9, AP-16): eine von Hand angelegte Sicherung des Datensatzes,
 * damit „Daten“ eine Tabelle mit Aktionen zeigt und Herunterladen geprüft
 * werden kann. Nicht Teil von beispieldaten_laden(). Gibt den Dateinamen zurück.
 */
function beispieldaten_sicherung(): string
{
    return sicherung_anlegen('Beispieldaten', null);
}

/** Passwort von Petra Passkey, zweite BetreiberIn (erfunden, nur Testdaten). */
const BEISPIEL_PASSWORT_PASSKEY = 'beispiel-petra-passkey-2026';

/**
 * Zweite BetreiberIn ohne zweiten Faktor (AP-16, Review B-7): Petra Passkey
 * richtet beim ersten Login einen Passkey ein und bestätigt damit heikle
 * Aktionen. Nicht Teil von beispieldaten_laden(). Gibt die Konto-ID zurück.
 */
function beispieldaten_betreiberin_passkey(): int
{
    return konto_anlegen('Petra Passkey', 'petra.passkey@example.org', 'betreiber', BEISPIEL_PASSWORT_PASSKEY, null);
}

/**
 * Review-Behebung 2 (AP-16): (1) eine unbestätigte Anmeldung mit der Adresse
 * von Ada (Team-Konto) in der aktuellen Veranstaltung – jemand Fremdes hat sie
 * angelegt; „Meine Anmeldung“ darf sie Ada nicht als eigene zeigen (Review
 * S-3). (2) Lea (mit Konto) hat ein Abo auf der ausgeblendeten Liste
 * „Referierende (intern)“; Speichern unter „Mein Konto“ lässt es stehen
 * (Review B-6). Es geht keine Mail raus.
 * Gibt ['fremd_ada' => Anmeldung, 'liste_intern' => Liste] zurück.
 */
function beispieldaten_review2(): array
{
    $r = anm_daten_pruefen(['vorname' => 'Ada', 'nachname' => 'Untergeschoben', 'email' => 'ada.abend@example.org', 'berufsgruppe' => 'StudentIn', 'institution' => 'Unbekannt', 'beruf_sonstige' => '', 'efn' => '', 'essen' => 'egal']);
    $e = anm_anlegen($r['werte'], ['fest' => [], 'warte' => []], false);
    if (!in_array($e['art'], ['neu', 'vorhanden'], true)) {
        throw new RuntimeException('Beispieldaten Review 2: ' . json_encode($e, JSON_UNESCAPED_UNICODE));
    }
    $liste = array_column(nl_listen(), 'id', 'name')['Referierende (intern)'] ?? null;
    $liste ??= nl_liste_speichern(null, nl_liste_pruefen(['name' => 'Referierende (intern)', 'beschreibung' => 'Einladungen für Referierende – nur über das Team.', 'sichtbar' => ''])['werte'], null);
    $lea = nl_person_anlegen('lea@example.org', 'Lea');
    db_ausfuehren(
        "INSERT INTO newsletter_abo (person_id, liste_id, status, quelle, angefragt_am, bestaetigt_am, fassung) VALUES (?, ?, 'bestaetigt', 'team', ?, ?, ?)
         ON DUPLICATE KEY UPDATE status = 'bestaetigt'",
        [$lea, (int)$liste, db_jetzt(), db_jetzt(), nl_fassung()]
    );
    db_ausfuehren("DELETE FROM mail_ausgang WHERE an = 'ada.abend@example.org'");
    return ['fremd_ada' => (int)$e['id'], 'liste_intern' => (int)$liste];
}

/**
 * Neutrale Fassung für die Bilder der README (E-77): ersetzt in allen
 * Textspalten der Datenbank die Namen der Marke („Allgäu Akut“, „Allgäuer …“)
 * durch neutrale Bezeichnungen und setzt die Dachmarke auf „Fortbildung
 * Notfallmedizin“. Nur für tools/browser/readme_bilder.js; nach
 * beispieldaten_laden(). Gibt die Zahl der geänderten Zeilen zurück.
 */
const BEISPIEL_NEUTRAL = [
    'Allgäuer ' => '',
    'ALLGÄUER ' => '',
    'Allgäu Akut' => 'Fortbildung Notfallmedizin',
    'ALLGÄU AKUT' => 'FORTBILDUNG NOTFALLMEDIZIN',
    'Allgäu' => 'Musterstadt',
];

function beispieldaten_neutral(): int
{
    einstellung_setzen('reihe_name', 'Fortbildung Notfallmedizin');
    $n = 0;
    $spalten = db_zeilen("SELECT table_name AS t, column_name AS c FROM information_schema.columns
        WHERE table_schema = DATABASE() AND data_type IN ('varchar', 'text', 'mediumtext', 'longtext') AND character_set_name = 'utf8mb4'");
    foreach ($spalten as $s) {
        foreach (BEISPIEL_NEUTRAL as $alt => $neu) {
            $n += db_ausfuehren('UPDATE `' . $s['t'] . '` SET `' . $s['c'] . '` = REPLACE(`' . $s['c'] . '`, ?, ?) WHERE `' . $s['c'] . '` LIKE ?', [$alt, $neu, '%' . $alt . '%'])->rowCount();
        }
    }
    va_zwischenspeicher_leeren();
    return $n;
}

/**
 * PNG für ein Veranstaltungs-Icon (AP-21, E-79): $breite × $hoehe px, durchsichtiger
 * Grund mit rotem Kreis. Auch für fehlerhafte Fälle (nicht quadratisch, zu klein).
 */
function beispieldaten_icon_png(int $breite = 600, ?int $hoehe = null): string
{
    $hoehe ??= $breite;
    $b = imagecreatetruecolor($breite, $hoehe);
    imagealphablending($b, false);
    imagesavealpha($b, true);
    imagefill($b, 0, 0, imagecolorallocatealpha($b, 0, 0, 0, 127));
    imagealphablending($b, true);
    imagefilledellipse($b, intdiv($breite, 2), intdiv($hoehe, 2), (int)($breite * 0.8), (int)($hoehe * 0.8), imagecolorallocate($b, 0xFF, 0x5A, 0x5F));
    ob_start();
    imagepng($b);
    imagedestroy($b);
    return (string)ob_get_clean();
}

/** Icon für die Veranstaltung im Kontext setzen (wie der Upload unter Einstellungen → Icon). Gibt den Grundnamen zurück. */
function beispieldaten_icon(): string
{
    $name = va_icon_schreiben(beispieldaten_icon_png());
    va_icon_setzen($name);
    return $name;
}

/**
 * JPEG für die austauschbaren Bilder (AP-33): Himmel, Berg und Schnee aus einfachen
 * Flächen; $unruhig: mit Bildrauschen, damit die Datei groß wird.
 */
function beispieldaten_bild_jpg(int $breite = 1920, int $hoehe = 1200, bool $unruhig = false): string
{
    $b = imagecreatetruecolor($breite, $hoehe);
    imagefill($b, 0, 0, (int)imagecolorallocate($b, 0x7F, 0xB2, 0xD6));
    imagefilledpolygon($b, [0, $hoehe, intdiv($breite, 2), intdiv($hoehe, 5), $breite, $hoehe], (int)imagecolorallocate($b, 0x4A, 0x5A, 0x6B));
    imagefilledrectangle($b, 0, intdiv($hoehe * 4, 5), $breite, $hoehe, (int)imagecolorallocate($b, 0xF2, 0xF5, 0xF8));
    if ($unruhig) {
        mt_srand(1);
        for ($i = 0; $i < 200000; $i++) {
            imagesetpixel($b, mt_rand(0, $breite - 1), mt_rand(0, $hoehe - 1), mt_rand(0, 0xFFFFFF));
        }
    }
    ob_start();
    imagejpeg($b, null, 90);
    imagedestroy($b);
    return (string)ob_get_clean();
}
