<?php
declare(strict_types=1);

/*
 * Teilnahmebescheinigung (AP-10, E-57; AP-17 Unterpunkt 10, V-6): Zertifikat
 * freischalten, sperren, als PDF (tFPDF, Code 128 als Barcode), Unterschrift
 * für das Zertifikat, Unterschriftenliste. Anwesenheit selbst: teilnahme_lib.
 */

/** Gültigkeit des Links in der Mail „Zertifikat verfügbar“ (Tage). */
const ZERTIFIKAT_LINK_TAGE = 30;

const UNTERSCHRIFT_MAX_BYTES = 4 * 1024 * 1024;

const UNTERSCHRIFT_BREITE = 1200;

/** Balkenbreiten je Zeichenwert 0–105 und Stopp (106), je sechs bzw. sieben Module abwechselnd Balken/Lücke. */
const CODE128_MUSTER = [
    '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
    '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
    '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
    '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
    '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
    '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
    '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
    '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
    '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
    '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
    '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
];

/** Ab dem Veranstaltungstag (Ortszeit) darf freigeschaltet werden. */
function zertifikat_frei_ab_heute(?int $jetzt = null): bool
{
    return anm_heute($jetzt) >= va('veranstaltung_datum');
}

/** Herunterladen möglich: anwesend und freigeschaltet. */
function zertifikat_verfuegbar(array $anm): bool
{
    return $anm['zertifikat_am'] !== null && tn_anwesend((int)$anm['id']) && va_von((int)$anm['veranstaltung_id'], 'mit_zertifikat') !== 'nein';
}

/** Letzte Anmeldung dieser Adresse bei einer anderen Veranstaltung, deren Bescheinigung sich herunterladen lässt, oder null (AP-30). */
function zertifikat_frueher_per_email(string $email): ?array
{
    foreach (db_zeilen("SELECT * FROM anmeldung WHERE email = ? AND veranstaltung_id <> ? AND status = 'bestaetigt' AND zertifikat_am IS NOT NULL ORDER BY zertifikat_am DESC, id DESC", [mb_strtolower(trim($email)), va_id()]) as $a) {
        if (zertifikat_verfuegbar($a)) {
            return $a;
        }
    }
    return null;
}

/** Gibt es Bescheinigungen anderer Veranstaltungen (dann bietet „Meine Anmeldung“ den Link per Mail auch vor dem Anmeldestart an)? */
function zertifikat_frueher_gibt_es(): bool
{
    return db_gibt_es('SELECT COUNT(*) FROM anmeldung WHERE veranstaltung_id <> ? AND zertifikat_am IS NOT NULL', [va_id()]);
}

/** PDF einer Anmeldung, im Kontext ihrer Veranstaltung (auch für vergangene, E-58). */
function zertifikat_pdf_fuer(array $anm): string
{
    return va_mit((int)$anm['veranstaltung_id'], fn() => zertifikat_pdf(zertifikat_daten($anm)));
}

/**
 * Freischalten: eine Anmeldung oder (null) alle Anwesenden ohne Freischaltung.
 * Schickt je Person die Mail „Zertifikat verfügbar“ mit einem Link (außer $mail = false).
 * Gibt die Zahl der freigeschalteten Personen zurück.
 */
function zertifikat_freischalten(?int $anmId, ?int $durch, bool $mail = true, ?int $jetzt = null): int
{
    $jetzt ??= time();
    $ids = [];
    foreach (tn_liste() as $e) {
        if ($e['anwesend'] && $e['anm']['zertifikat_am'] === null && ($anmId === null || (int)$e['anm']['id'] === $anmId)) {
            $ids[] = (int)$e['anm']['id'];
        }
    }
    $n = count(array_filter($ids, fn(int $id): bool => zertifikat_freischalten_eine($id, $mail, $jetzt)));
    if ($n > 0) {
        audit_schreiben('teilnahme', $anmId === null ? 'Zertifikate freigeschaltet: ' . $n . ' Personen' . ($mail ? '' : ' (ohne Mail)')
            : audit_text('anmeldung', $anmId, 'Zertifikat freigeschaltet' . ($mail ? '' : ' (ohne Mail)')), $durch, $anmId === null ? [] : ['anmeldung' => $anmId]);
    }
    return $n;
}

/** Eine Anmeldung freischalten. false, wenn sie es inzwischen schon ist (zwei Personen drücken gleichzeitig): keine zweite Mail. */
function zertifikat_freischalten_eine(int $anmId, bool $mail, int $jetzt): bool
{
    if (db_ausfuehren('UPDATE anmeldung SET zertifikat_am = ? WHERE id = ? AND zertifikat_am IS NULL', [db_zeit($jetzt), $anmId])->rowCount() !== 1) {
        return false;
    }
    if ($mail) {
        zertifikat_mail($anmId, $jetzt);
    }
    return true;
}

/** Freischaltung zurücknehmen (z. B. versehentlich); nur in der Veranstaltung des Kontexts. */
function zertifikat_sperren(int $anmId, ?int $durch): ?string
{
    $n = db_ausfuehren('UPDATE anmeldung SET zertifikat_am = NULL WHERE id = ? AND veranstaltung_id = ? AND zertifikat_am IS NOT NULL', [$anmId, va_id()])->rowCount();
    if ($n === 1) {
        audit_schreiben('teilnahme', audit_text('anmeldung', $anmId, 'Zertifikat gesperrt'), $durch, ['anmeldung' => $anmId]);
    }
    return $n === 1 ? null : 'Nichts geändert: Das Zertifikat ist nicht freigeschaltet.';
}

/** Mail „Zertifikat verfügbar“ mit Link zu „Meine Anmeldung“ (gilt ZERTIFIKAT_LINK_TAGE Tage, einmal). */
function zertifikat_mail(int $anmId, ?int $jetzt = null): void
{
    $a = anm_laden($anmId);
    if ($a === null) {
        return;
    }
    $bis = ($jetzt ?? time()) + ZERTIFIKAT_LINK_TAGE * 86400;
    // Sammelmail: hält Login-Codes und Einmal-Links nicht auf und zählt zum Tageslimit (E-99)
    anm_link_senden($a, 'zugang', 'zertifikat', $bis, ['name' => tn_name()], MAIL_PRIO_SAMMEL);
}

/** Nummer der Bescheinigung: „WS27-0142“ (Jahr der Veranstaltung, Nummer der Anmeldung). */
function zertifikat_nr(int $anmId): string
{
    return 'WS' . substr(va('veranstaltung_datum'), 2, 2) . '-' . anm_nummer($anmId);
}

/** Vorträge und Fallbesprechungen im Plenum (nicht einem Workshop-Block zugeordnet; im Vortragsblock schon, E-94): ['zeit' => …, 'titel' => [...]] oder null. */
function zertifikat_plenum(): ?array
{
    $alle = programm_veroeffentlicht()['punkte'] ?? [];
    $parallel = array_column(array_filter($alle, fn($p) => $p['typ'] === 'block'), 'id');
    $punkte = array_filter($alle, fn($p) => in_array($p['typ'], ['vortrag', 'fall'], true) && !in_array($p['block_id'] ?? 0, $parallel, true));
    $punkte = programm_sortieren(array_values($punkte));
    if ($punkte === []) {
        return null;
    }
    $beginn = array_filter(array_column($punkte, 'beginn'));
    $ende = array_filter(array_column($punkte, 'ende'));
    $fall = in_array('fall', array_column($punkte, 'typ'), true);
    return [
        'zeit' => $beginn !== [] && $ende !== [] ? min($beginn) . '–' . max($ende) : '',
        'art' => $fall && in_array('vortrag', array_column($punkte, 'typ'), true) ? 'Vorträge und Fallbesprechungen' : ($fall ? 'Fallbesprechungen' : 'Vorträge'),
        'titel' => array_map(fn($p) => $p['titel'], $punkte),
    ];
}

/** Daten für das PDF einer Anmeldung (besuchte Workshops: fest und nicht „nicht erschienen“). */
function zertifikat_daten(array $anm): array
{
    $ws = [];
    foreach (anm_plaetze((int)$anm['id']) as $p) {
        if ((int)$p['termin_id'] === 0 || $p['status'] !== 'fest' || (int)$p['nicht_erschienen'] === 1) {
            continue;
        }
        $t = anm_termin((int)$p['termin_id']);
        if ($t !== null) {
            $ws[] = ['zeit' => $t['beginn'] . '–' . $t['ende'], 'kuerzel' => $t['workshop']['kuerzel'], 'titel' => $t['workshop']['titel'], 'beginn' => $t['beginn']];
        }
    }
    usort($ws, fn($x, $y) => $x['beginn'] <=> $y['beginn']);
    return [
        'name' => person_name($anm),
        'efn' => $anm['berufsgruppe'] === (va_liste('berufsgruppen')[0] ?? '') ? ($anm['efn'] ?? '') : '',
        'nr' => zertifikat_nr((int)$anm['id']),
        'plenum' => zertifikat_plenum(),
        'workshops' => $ws,
    ];
}

/** Beispiel für die Vorschau im Team-Bereich (erfundene Person). */
function zertifikat_beispiel(): array
{
    $ws = [];
    foreach (array_slice(anm_workshops(), 0, 2) as $w) {
        $t = $w['termine'][0] ?? null;
        if ($t !== null) {
            $ws[] = ['zeit' => $t['beginn'] . '–' . $t['ende'], 'kuerzel' => $w['kuerzel'], 'titel' => $w['titel'], 'beginn' => $t['beginn']];
        }
    }
    return ['name' => 'Dr. Lea Beispiel', 'efn' => '802761234567890', 'nr' => zertifikat_nr(42), 'plenum' => zertifikat_plenum(), 'workshops' => $ws];
}

/** Unterschrift der Veranstaltung des Kontexts (je Veranstaltung, E-58). */
function unterschrift_pfad(): string
{
    $pfad = laufzeit_pfad('zertifikat/' . va_id()) . '/unterschrift.png';
    // Ablage bis 0.17 (eine Veranstaltung): einmal an die neue Stelle der ersten Veranstaltung schieben
    $alt = laufzeit_pfad('zertifikat') . '/unterschrift.png';
    if (va_id() === 1 && is_file($alt) && !is_file($pfad)) {
        @rename($alt, $pfad);
    }
    return $pfad;
}

function unterschrift_da(): bool
{
    return is_file(unterschrift_pfad());
}

/**
 * Bild der Unterschrift speichern: PNG oder JPG, höchstens UNTERSCHRIFT_BREITE
 * breit, als PNG neu geschrieben (Transparenz bleibt, Metadaten fallen weg).
 */
function unterschrift_speichern(array $upload, ?int $durch): void
{
    unterschrift_schreiben(bild_upload_lesen($upload, UNTERSCHRIFT_MAX_BYTES));
    audit_schreiben('teilnahme', 'Unterschrift für das Zertifikat hochgeladen', $durch);
}

/** Bilddaten prüfen und als PNG ablegen (auch für Tests und Beispieldaten). */
function unterschrift_schreiben(string $daten): void
{
    $b = bild_verkleinern($daten, UNTERSCHRIFT_BREITE, false, ['nur_breite' => true, 'transparent' => true,
        'falsch' => 'Bitte die Unterschrift als PNG (am besten mit durchsichtigem Hintergrund) oder JPG hochladen.']);
    bild_schreiben($b['bild'], unterschrift_pfad(), true, 9);
}

function unterschrift_entfernen(?int $durch): void
{
    if (unterschrift_da()) {
        @unlink(unterschrift_pfad());
        audit_schreiben('teilnahme', 'Unterschrift für das Zertifikat entfernt', $durch);
    }
}

/** Text verkleinern, bis er in die Breite passt (Schrift wird gesetzt); gibt die Größe in Punkt zurück. */
function zertifikat_passend($pdf, string $schrift, string $text, float $breite, float $groesse, float $mindestens): float
{
    $pdf->SetFont($schrift, '', $groesse);
    while ($pdf->GetStringWidth($text) > $breite && $groesse > $mindestens) {
        $groesse -= 0.5;
        $pdf->SetFont($schrift, '', $groesse);
    }
    return $groesse;
}

/** Bis hier darf der Zettel reichen (mm): Der Stempel auf seiner Ecke bleibt dann über der Unterschrift. */
const ZERTIFIKAT_ZETTEL_ENDE = 226.0;
/** Volles Programm: Der Stempel sitzt in der Mitte zwischen Punkten und Unterschrift, der Zettel darf tiefer reichen. */
const ZERTIFIKAT_ZETTEL_ENDE_VOLL = 234.0;

/**
 * Name für den Zettel: eine Zeile, solange er groß genug bleibt, sonst zwei
 * oder drei. Gibt [Schriftgröße, Zeilen] zurück; die Schrift ist danach gesetzt.
 */
function zertifikat_name_zeilen($pdf, string $name, float $breite): array
{
    $teile = preg_split('/(?<=[\s-])/u', $name) ?: [$name];
    foreach ([1 => [34, 24], 2 => [26, 18], 3 => [20, 9]] as $max => [$von, $bis]) {
        for ($groesse = $von; $groesse >= $bis; $groesse--) {
            $pdf->SetFont('cairo-900', '', $groesse);
            $zeilen = [''];
            foreach ($teile as $t) {
                $z = array_key_last($zeilen);
                if ($zeilen[$z] !== '' && $pdf->GetStringWidth(rtrim($zeilen[$z] . $t)) > $breite) {
                    $zeilen[++$z] = '';
                }
                $zeilen[$z] .= $t;
            }
            $zeilen = array_map(rtrim(...), $zeilen);
            if (count($zeilen) <= $max && max(array_map($pdf->GetStringWidth(...), $zeilen)) <= $breite) {
                break 2;
            }
        }
    }
    return [$groesse, $zeilen];
}

/** Linker Rand und Breite des Satzspiegels der Bescheinigung (mm). */
const ZERTIFIKAT_LINKS = 17.0;
const ZERTIFIKAT_BREITE = 176.0;

/**
 * Teilnahmebescheinigung als PDF (Bytes). $d aus zertifikat_daten() oder
 * zertifikat_beispiel(). Langes Programm: Zeilen und Schrift des Zettels werden
 * schrittweise kleiner, bis er über der Fußzone endet.
 */
function zertifikat_pdf(array $d): string
{
    $pdf = export_pdf_neu(false, 'Teilnahmebescheinigung ' . $d['name'], '');
    $pdf->seitenzahl = false;
    $pdf->SetAutoPageBreak(false);
    $pdf->SetMargins(ZERTIFIKAT_LINKS, 14, 17);
    $pdf->AddPage();
    $f = array_map(farbe_rgb(...), PDF_FARBEN);
    $pdf->farbbalken(127.0, 10.6);
    zertifikat_pdf_kopf($pdf, $f);
    [$unten, $voll] = zertifikat_pdf_zettel($pdf, $f, $d);
    zertifikat_pdf_stempel($pdf, $f, $unten, $voll);
    zertifikat_pdf_fuss($pdf, $f);
    zertifikat_pdf_fusszeile($pdf, $f, $d['nr']);
    return $pdf->Output('S');
}

/** Aufkleber, Name der Veranstaltung, Titel und Einleitung. */
function zertifikat_pdf_kopf(tFPDF $pdf, array $f): void
{
    [$links, $breite] = [ZERTIFIKAT_LINKS, ZERTIFIKAT_BREITE];
    $tag = va('veranstaltung_datum');
    // Aufkleber „3. Auflage, 2027“ rechts, links daneben der Name der Veranstaltung
    $badge = implode(', ', array_filter([va('veranstaltung_auflage'), substr($tag, 0, 4)]));
    $pdf->SetFont('cairo-900', '', 15);
    $bw = $pdf->GetStringWidth($badge) + 6.6;
    [$bx, $by, $bh] = [$links + $breite - $bw, 20.0, 9.0];
    $pdf->drehen(-3, $bx + $bw / 2, $by + $bh / 2);
    $pdf->SetFillColor(...$f['kante']);
    $pdf->Rect($bx + 1.4, $by + 1.4, $bw, $bh, 'F');
    $pdf->SetFillColor(...$f['aufkleber']);
    $pdf->Rect($bx, $by, $bw, $bh, 'F');
    $pdf->SetTextColor(...$f['auf-aufkleber']);
    $pdf->SetXY($bx, $by);
    $pdf->Cell($bw, $bh, $badge, 0, 0, 'C');
    $pdf->drehen_ende();
    $pdf->SetTextColor(...$f['text']);
    zertifikat_passend($pdf, 'cairo-900', tn_name(), $bx - $links - 8, 19.5, 11);
    $pdf->SetXY($links, $by);
    $pdf->Cell($bx - $links - 8, $bh, tn_name(), 0, 0, 'L');

    // Zeile, Titel, Einleitung
    $pdf->SetXY($links, 40.5);
    $pdf->SetFont('cairo', 'B', 13.5);
    $pdf->SetTextColor(...$f['akzent']);
    $pdf->Cell(0, 6, 'Teilnahmebescheinigung, ' . tag_text($tag), 0, 1);
    $pdf->SetFont('cairo-900', '', 66);
    $pdf->SetTextColor(...$f['text']);
    $pdf->SetXY($links - 0.8, 49.0);
    $pdf->Cell(0, 23.2, 'Nicht nur', 0, 1);
    $pdf->SetX($links - 0.8);
    $pdf->SetTextColor(...$f['akzent']);
    $pdf->Cell(0, 23.2, 'dabei gewesen.', 0, 1);
    $pdf->SetTextColor(...$f['text']);
    $satz = 'Zugehört, mitgemacht, geübt: beim ' . tn_name() . '.';
    zertifikat_passend($pdf, 'lora', $satz, $breite, 15, 10);
    $pdf->SetXY($links, 100.5);
    $pdf->Cell(0, 7, $satz, 0, 1);
    $wo = implode(', ', array_filter([va('veranstaltung_beginn') !== '' ? va('veranstaltung_beginn') . (va('veranstaltung_ende') !== '' ? '–' . va('veranstaltung_ende') : '') . ' Uhr' : '', va('veranstaltung_ort')]));
    zertifikat_passend($pdf, 'cairo', $wo, $breite, 12.5, 9);
    $pdf->SetX($links);
    $pdf->Cell(0, 6.5, $wo, 0, 1);
}

/** Zettel mit Name und Programm. Gibt die Unterkante zurück und ob das Programm ihn ganz füllt. */
function zertifikat_pdf_zettel(tFPDF $pdf, array $f, array $d): array
{
    [$links, $breite] = [ZERTIFIKAT_LINKS, ZERTIFIKAT_BREITE];
    // Zettel mit Name und Programm (leicht gedreht, Klebeband oben)
    $zeilen = [];
    if ($d['plenum'] !== null) {
        $zeilen[] = ['zeit' => $d['plenum']['zeit'], 'fett' => $d['plenum']['art'] . ':', 'text' => implode(', ', $d['plenum']['titel'])];
    }
    foreach ($d['workshops'] as $w) {
        $zeilen[] = ['zeit' => $w['zeit'], 'fett' => ($w['kuerzel'] !== '' ? $w['kuerzel'] : 'Workshop') . ':', 'text' => $w['titel']];
    }
    $zy = 122.0;
    $rand = 8.5;
    $innen = $breite - 2 * $rand;
    $textX = $links + $rand + 41.0;
    $textBreite = $innen - 41.0;
    [$nameGroesse, $nameZeilen] = zertifikat_name_zeilen($pdf, $d['name'], $innen);
    $nameZeile = count($nameZeilen) === 1 ? 14.0 : $nameGroesse * 0.3528 * 1.2;
    $kopf = 9.5 + 5.5 + $nameZeile * count($nameZeilen) + ($d['efn'] !== '' ? 6.0 : 0) + 5.5;
    // Schrift der Liste kleiner, bis der Zettel passt; unter 9 pt rückt der Stempel in die Mitte und macht Platz
    foreach ([[false, 9.0, ZERTIFIKAT_ZETTEL_ENDE], [true, 6.5, ZERTIFIKAT_ZETTEL_ENDE_VOLL]] as [$voll, $bis, $ende]) {
        for ($schrift = 12.5; $schrift >= $bis; $schrift -= 0.5) {
            $zeile = $schrift * 0.52;
            $luft = $schrift * 0.24;
            $pdf->SetFont('cairo', '', $schrift);
            // Fett ist breiter als normal: kleiner Zuschlag, damit die Höhe sicher reicht
            $hoehen = array_map(fn($z) => $zeile * export_pdf_linien($pdf, $textBreite - 3, $z['fett'] . ' ' . $z['text']), $zeilen);
            // Reichen die letzten Zeilen bis unter den Stempel, rückt der untere Rand nach
            $lang = !$voll && array_filter(array_slice($zeilen, -2), fn($z) => $pdf->GetStringWidth($z['fett'] . ' ' . $z['text']) > $textBreite - 42.0) !== [];
            $zh = $kopf + array_sum($hoehen) + $luft * max(0, count($zeilen) - 1) + ($lang ? 24.0 : 12.0);
            if ($zy + $zh <= $ende) {
                break 2;
            }
        }
    }
    $schrift = max($schrift, 6.5);

    $pdf->drehen(-0.8, $links + $breite / 2, $zy + $zh / 2);
    $pdf->SetFillColor(...$f['zettel']);
    $pdf->Rect($links, $zy, $breite, $zh, 'F');
    $pdf->SetTextColor(...$f['text']);
    $y = $zy + 9.5;
    $pdf->SetXY($links + $rand, $y);
    $pdf->SetFont('cairo', '', 12.5);
    $pdf->Cell(0, 5.5, 'Teilgenommen hat', 0, 1);
    $y += 5.5;
    $pdf->SetFont('cairo-900', '', $nameGroesse);
    foreach ($nameZeilen as $z) {
        $pdf->SetXY($links + $rand, $y);
        $pdf->Cell(0, $nameZeile, $z, 0, 1);
        $y += $nameZeile;
    }
    if ($d['efn'] !== '') {
        $pdf->SetXY($links + $rand, $y);
        $pdf->SetFont('cairo', '', 12.5);
        $pdf->Cell(0, 6, 'EFN ' . $d['efn'], 0, 1);
        $y += 6.0;
    }
    $y += 5.5;
    foreach ($zeilen as $i => $z) {
        $pdf->SetDrawColor(...$f['text']);
        $pdf->SetLineWidth(0.55);
        $m = $y + $zeile / 2;
        $pdf->linienzug([[$links + $rand + 0.6, $m + 0.1], [$links + $rand + 2.0, $m + 1.5], [$links + $rand + 4.7, $m - 1.4]]);
        $pdf->SetFont('cairo', '', $schrift);
        $pdf->SetXY($links + $rand + 9.0, $y);
        $pdf->Cell(31, $zeile, $z['zeit'], 0, 0);
        // Umbruch innerhalb der Spalte: Ränder vorübergehend auf die Textspalte
        $pdf->SetLeftMargin($textX);
        $pdf->SetRightMargin(210 - $textX - $textBreite);
        $pdf->SetXY($textX, $y);
        $pdf->SetFont('cairo', 'B', $schrift);
        $pdf->Write($zeile, $z['fett']);
        $pdf->SetFont('cairo', '', $schrift);
        $pdf->Write($zeile, ' ' . $z['text']);
        $pdf->SetLeftMargin($links);
        $pdf->SetRightMargin(17);
        $y += $hoehen[$i] + $luft;
    }
    $pdf->drehen_ende();
    $pdf->drehen(4, $links + 29.0, $zy);
    $pdf->SetFillColor(...$f['aufkleber']);
    $pdf->Rect($links + 11.6, $zy - 4.5, 35.0, 9.0, 'F');
    $pdf->drehen_ende();
    return [$zy + $zh, $voll];
}

/** Stempel „Teilnahme bestätigt“ auf der Unterkante des Zettels ($unten). */
function zertifikat_pdf_stempel(tFPDF $pdf, array $f, float $unten, bool $voll): void
{
    [$links, $breite] = [ZERTIFIKAT_LINKS, ZERTIFIKAT_BREITE];
    // Stempel „Teilnahme bestätigt“ auf der unteren rechten Ecke des Zettels, bei vollem Programm auf dem unteren Rand in der Mitte
    [$sx, $sy] = $voll ? [100.0, $unten + 9.0] : [$links + $breite - 25.5, $unten - 7.0];
    $pdf->drehen(9, $sx, $sy);
    $pdf->SetDrawColor(...$f['text']);
    $pdf->SetLineWidth(0.8);
    $pdf->kreis($sx, $sy, 16.5);
    $pdf->SetLineWidth(0.4);
    $pdf->kreis($sx, $sy, 14.6);
    $pdf->SetTextColor(...$f['text']);
    $pdf->SetFont('cairo', '', 10.5);
    $pdf->SetXY($sx - 15, $sy - 8.2);
    $pdf->Cell(30, 4.8, 'Teilnahme', 0, 2, 'C');
    $pdf->SetFont('cairo-900', '', 15.5);
    $pdf->Cell(30, 6.6, 'bestätigt', 0, 2, 'C');
    $pdf->SetFont('cairo', '', 10.5);
    $pdf->Cell(30, 4.8, datum_text(va('veranstaltung_datum')), 0, 2, 'C');
    $pdf->drehen_ende();
}

/** Punkte links, Unterschrift rechts. */
function zertifikat_pdf_fuss(tFPDF $pdf, array $f): void
{
    [$links, $breite] = [ZERTIFIKAT_LINKS, ZERTIFIKAT_BREITE];
    $punkte = va('cme_punkte');
    $kammer = va('cme_kammer');
    $linieY = 252.0;
    $pdf->SetTextColor(...$f['text']);
    if ($punkte !== '') {
        $pdf->SetXY($links, $linieY - 4.5);
        $pdf->SetFont('cairo', 'B', 12.5);
        $pdf->Cell(90, 6.6, 'Fortbildungspunkte' . ($kammer !== '' ? '¹' : ''), 0, 2);
        $pdf->SetFont('cairo', '', 12.5);
        $pdf->Cell(90, 6.6, $punkte . ' ' . ((int)$punkte === 1 ? 'Punkt' : 'Punkte') . (va('cme_kategorie') !== '' ? ', Kategorie ' . va('cme_kategorie') : ''), 0, 2);
        if (va('cme_veranstaltungsnummer') !== '') {
            $pdf->Cell(90, 6.6, 'VNR ' . va('cme_veranstaltungsnummer'), 0, 2);
        }
    }
    $ux = 121.5;
    if (unterschrift_da()) {
        $info = @getimagesize(unterschrift_pfad());
        if ($info !== false && $info[0] > 0) {
            $h = 14.0;
            $w = $h * $info[0] / $info[1];
            if ($w > 62.0) {
                $w = 62.0;
                $h = $w * $info[1] / $info[0];
            }
            $pdf->Image(unterschrift_pfad(), $ux, $linieY - 0.8 - $h, $w, $h);
        }
    }
    $pdf->SetDrawColor(...$f['text']);
    $pdf->SetLineWidth(0.5);
    $pdf->Line($ux, $linieY, $links + $breite, $linieY);
    $pdf->SetXY($ux, $linieY + 2.0);
    foreach (array_filter([va('zertifikat_leitung'), va('zertifikat_leitung_rolle')], fn($x) => $x !== '') as $text) {
        zertifikat_passend($pdf, 'cairo', $text, $links + $breite - $ux, 12.5, 8);
        $pdf->Cell($links + $breite - $ux, 6.6, $text, 0, 2);
    }
}

/** Fußzeile unter einer Linie: Hinweis der Kammer, Nummer; rechts die Marke. */
function zertifikat_pdf_fusszeile(tFPDF $pdf, array $f, string $nr): void
{
    [$links, $breite] = [ZERTIFIKAT_LINKS, ZERTIFIKAT_BREITE];
    $kammer = va('cme_kammer');
    $pdf->SetDrawColor(...$f['linie']);
    $pdf->SetLineWidth(0.26);
    $pdf->Line($links, 271.0, $links + $breite, 271.0);
    $pdf->SetTextColor(...$f['meta']);
    $pdf->SetFont('cairo', '', 10.5);
    $pdf->SetXY($links, 274.0);
    $marke = vorschau_marke();
    $platz = $breite - $pdf->GetStringWidth($marke) - 6.0; // Platz links neben dem Namen der Marke
    $pdf->Cell($breite, 5.4, $marke, 0, 0, 'R');
    $pdf->SetXY($links, 274.0);
    if (va('cme_punkte') !== '' && $kammer !== '') {
        zertifikat_passend($pdf, 'cairo', '¹ anerkannt durch die ' . $kammer, $platz, 10.5, 7);
        $pdf->Cell($platz, 5.4, '¹ anerkannt durch die ' . $kammer, 0, 2);
        $pdf->SetFont('cairo', '', 10.5);
    }
    $pdf->Cell($platz, 5.4, 'Teilnahme vom Team erfasst, Nr. ' . $nr, 0, 2);
}

/** Module (Balkenbreiten) für einen Text in Code 128 B, mit Prüfzeichen; null bei Zeichen außerhalb von ASCII 32–126. */
function code128_module(string $text): ?array
{
    $werte = [104];
    foreach (str_split($text) as $z) {
        $o = ord($z);
        if ($o < 32 || $o > 126) {
            return null;
        }
        $werte[] = $o - 32;
    }
    $summe = 104;
    foreach (array_slice($werte, 1) as $i => $w) {
        $summe += ($i + 1) * $w;
    }
    $werte[] = $summe % 103;
    $werte[] = 106;
    $module = [];
    foreach ($werte as $w) {
        foreach (str_split(CODE128_MUSTER[$w]) as $b) {
            $module[] = (int)$b;
        }
    }
    return $module;
}

/** Barcode zeichnen: x/y oben links, Modulbreite und Höhe in mm. Gibt die Breite zurück. */
function code128_zeichnen($pdf, string $text, float $x, float $y, float $modul, float $hoehe): float
{
    $module = code128_module($text) ?? [];
    $pdf->SetFillColor(...farbe_rgb('schwarz'));
    $pos = $x;
    foreach ($module as $i => $b) {
        if ($i % 2 === 0) {
            $pdf->Rect($pos, $y, $b * $modul, $hoehe, 'F');
        }
        $pos += $b * $modul;
    }
    return $pos - $x;
}

/**
 * Unterschriftenliste als PDF (Bytes): alle mit festem Platz oder nur ÄrztInnen
 * (mit EFN als Barcode bzw. Feld fürs Etikett).
 */
function unterschriftenliste_pdf(bool $nurAerzte, string $sortierung): string
{
    $sortierung = isset(TN_SORTIERUNG[$sortierung]) ? $sortierung : 'nachname';
    $liste = tn_sortieren(array_values(array_filter(tn_liste(), fn($e) => !$nurAerzte || $e['aerztin'])), $sortierung);
    $titel = $nurAerzte ? 'Unterschriftenliste ÄrztInnen' : 'Unterschriftenliste';
    $stand = 'Stand ' . datum_zeit_text(db_jetzt());
    $pdf = export_pdf_neu(false, $titel, 'Vertraulich – nur für die Organisation · ' . $stand);
    $pdf->SetAutoPageBreak(false);
    // Spalten: Nr, Nachname, Vorname, Berufsgruppe bzw. EFN, Unterschrift (zusammen 178 mm)
    $sp = $nurAerzte
        ? [['Nr.', 10], ['Nachname', 34], ['Vorname', 28], ['EFN (Barcode) oder Etikett', 62], ['Unterschrift', 44]]
        : [['Nr.', 10], ['Nachname', 40], ['Vorname', 34], ['Berufsgruppe', 40], ['Unterschrift', 54]];
    $zeile = $nurAerzte ? 15.0 : 11.0;
    $kopf = fn() => export_pdf_kopfzeile($pdf, $sp, 16);
    $sub = 'Sortiert nach ' . TN_SORTIERUNG[$sortierung] . ' · ' . count($liste) . ' ' . (count($liste) === 1 ? 'Person' : 'Personen');
    $pdf->AddPage();
    export_pdf_seitenkopf($pdf, tn_name() . ', ' . tag_text(va('veranstaltung_datum')), $titel, $sub);
    $pdf->Ln(3);
    $kopf();
    if ($liste === []) {
        $pdf->SetFont('cairo', '', 9.5);
        $pdf->SetTextColor(...farbe_rgb(PDF_FARBEN['meta']));
        $pdf->Cell(0, 8, 'Niemand eingetragen.', 0, 1);
    }
    foreach ($liste as $n => $e) {
        if ($pdf->GetY() + $zeile > 297 - 18) {
            $pdf->AddPage();
            $pdf->SetY(16);
            $kopf();
        }
        $y = $pdf->GetY();
        $a = $e['anm'];
        $pdf->SetTextColor(...farbe_rgb(PDF_FARBEN['text']));
        $pdf->SetX(16);
        $pdf->SetFont('cairo', 'B', 10);
        $pdf->Cell($sp[0][1], $zeile, (string)($n + 1), 0, 0);
        $pdf->SetFont('cairo', 'B', 10);
        $pdf->Cell($sp[1][1], $zeile, zertifikat_kuerzen($pdf, $a['nachname'], $sp[1][1] - 2), 0, 0);
        $pdf->SetFont('cairo', '', 10);
        $pdf->Cell($sp[2][1], $zeile, zertifikat_kuerzen($pdf, $a['vorname'], $sp[2][1] - 2), 0, 0);
        if ($nurAerzte) {
            $x = $pdf->GetX();
            if (($a['efn'] ?? '') !== '') {
                code128_zeichnen($pdf, '*' . $a['efn'] . '*', $x + 1.5, $y + 1.6, 0.25, 8.4);
                $pdf->SetFont('cairo', '', 8);
                $pdf->SetXY($x + 1.5, $y + 10.1);
                $pdf->Cell($sp[3][1] - 3, 3.6, efn_text($a['efn']), 0, 0, 'L');
            } else {
                $pdf->SetDrawColor(...farbe_rgb(PDF_FARBEN['linie']));
                $pdf->SetLineWidth(0.3);
                $pdf->Rect($x + 1.5, $y + 1.5, $sp[3][1] - 4, $zeile - 3, 'D');
                $pdf->SetFont('cairo', '', 7.5);
                $pdf->SetTextColor(...farbe_rgb(PDF_FARBEN['meta']));
                $pdf->SetXY($x + 3, $y + 2.2);
                $pdf->Cell($sp[3][1] - 6, 4, 'EFN-Etikett hier aufkleben', 0, 0);
            }
            $pdf->SetXY($x + $sp[3][1], $y);
        } else {
            $pdf->SetFont('cairo', '', 9.5);
            $pdf->SetTextColor(...farbe_rgb(PDF_FARBEN['meta']));
            $pdf->Cell($sp[3][1], $zeile, zertifikat_kuerzen($pdf, $a['berufsgruppe'] === 'Sonstige' && $a['beruf_sonstige'] !== '' ? $a['beruf_sonstige'] : $a['berufsgruppe'], $sp[3][1] - 2), 0, 0);
        }
        $pdf->SetDrawColor(...farbe_rgb(PDF_FARBEN['linie']));
        $pdf->SetLineWidth(0.26);
        $pdf->Line(16, $y + $zeile, 194, $y + $zeile);
        $pdf->SetXY(16, $y + $zeile);
    }
    return $pdf->Output('S');
}

/** Text auf eine Breite kürzen (mit …). */
function zertifikat_kuerzen($pdf, string $text, float $breite): string
{
    if ($pdf->GetStringWidth($text) <= $breite) {
        return $text;
    }
    while (mb_strlen($text) > 1 && $pdf->GetStringWidth($text . '…') > $breite) {
        $text = mb_substr($text, 0, -1);
    }
    return $text . '…';
}
