<?php
declare(strict_types=1);

/*
 * HTML-Fassung der Mails im Erscheinungsbild Allgäu Akut (E-102). Ein Rahmen
 * für alle Mails: weiße Fläche mit Farbbalken oben rechts, Veranstaltung und
 * Überschrift, Inhalt, ein Knopf über die ganze Breite, blauer Fuß; ohne Logo
 * und Bilder. Tabellen und Inline-Stile, weil Mailprogramme (Outlook, Gmail)
 * kaum CSS verstehen. Farben und Schrift stehen in gestaltung_lib (MAIL_…),
 * der Knopf und die Links in mail_stil().
 *
 * Die automatischen Mails behalten ihren Text (mail_vorlage); die HTML-Fassung
 * entsteht daraus nach festen Regeln (mail_html_aus_text): ein Link allein in
 * einem Absatz wird ein Knopf, die Übersicht der Plätze eine Tabelle mit
 * Status-Schildern, der Gruß ohne die letzten zwei Zeilen (stehen im Fuß).
 * Mailings und Newsletter nutzen denselben Rahmen (rundmail_lib).
 */

/** Überschrift und Knopf je Vorlage (Kopf der Mail und Beschriftung des Knopfs). */
const MAIL_VORLAGE_KOPF = [
    'bestaetigen' => ['Bitte bestätigen', 'Anmeldung bestätigen'],
    'bestaetigt' => ['Anmeldung bestätigt', null],
    'zugang' => ['Dein Link zur Anmeldung', 'Anmeldung ansehen'],
    'schon_angemeldet' => ['Schon angemeldet', 'Anmeldung ansehen'],
    'konto_loeschen_bald' => ['Dein Konto wird bald gelöscht', 'Einloggen und Konto behalten'],
    'warteliste' => ['Du stehst auf der Warteliste', null],
    'neue_uhrzeit' => ['Neue Uhrzeit', null],
    'geaendert' => ['Anmeldung geändert', null],
    'storniert' => ['Anmeldung storniert', null],
    'angebot' => ['Platzangebot', 'Platz annehmen oder ablehnen'],
    'angebot_abgelaufen' => ['Platzangebot abgelaufen', null],
    'platz_erhalten' => ['Platz bestätigt', null],
    'email_bestaetigen' => ['Neue Adresse bestätigen', 'Neue Adresse bestätigen'],
    'adresse_vom_team' => ['Adresse geändert', null],
    'konto_adresse' => ['Adresse geändert', null],
    'konto_bestaetigen' => ['Konto bestätigen', 'Konto bestätigen'],
    'konto_vorhanden' => ['Du hast schon ein Konto', null],
    'konto_passwort' => ['Neues Passwort', 'Neues Passwort festlegen'],
    'team_rolle' => ['Willkommen im Team', 'Passwort festlegen'],
    'team_einladung' => ['Einladung ins Team', 'Passwort festlegen'],
    'team_adresse' => ['Adresse geändert', null],
    'team_betreiber_neu' => ['Neues BetreiberIn-Konto', null],
    'newsletter_bestaetigen' => ['Newsletter bestätigen', 'Newsletter bestätigen'],
    'newsletter_umzug' => ['Newsletter an diese Adresse?', 'Newsletter bestätigen'],
    'newsletter_schon' => ['Dein Newsletter', 'Newsletter verwalten'],
    'zweitfaktor_code' => ['Dein Code', null],
    'team_passwort' => ['Neues Passwort', 'Neues Passwort festlegen'],
    'uebernehmen' => ['Wieder dabei?', 'Anmeldung öffnen'],
    'zertifikat' => ['Teilnahmebescheinigung', 'Zur Teilnahmebescheinigung'],
    'test' => ['Testmail', null],
];

/** Vorlagen, die zusätzlich einen Knopf zu „Meine Anmeldung“ bekommen (Text nennt die Adresse nur im Satz). */
const MAIL_KNOPF_ANMELDUNG = ['bestaetigt', 'warteliste', 'neue_uhrzeit', 'geaendert', 'platz_erhalten', 'angebot_abgelaufen'];

/**
 * Stil (style="…") der Bausteine, die an mehreren Stellen vorkommen, auch in
 * Mailings (rundmail_lib): schrift, knopf (Schrift des Links), knopf-flaeche,
 * link, fuss-link.
 */
function mail_stil(string $was): string
{
    return match ($was) {
        'schrift' => 'font-family:' . MAIL_SCHRIFT . ';',
        'knopf' => 'display:block;padding:20px 24px;' . mail_stil('schrift') . 'font-size:20px;line-height:1.3;font-weight:bold;color:' . farbe_mail('auf-knopf') . ';text-decoration:none;',
        'knopf-flaeche' => 'background:' . farbe_mail('knopf') . ';',
        'link' => 'color:' . farbe_mail('link') . ';text-decoration:underline;',
        'fuss-link' => 'color:' . farbe_mail('auf-fuss') . ';text-decoration:underline;',
    };
}

/** Knopf (Link als Schaltfläche) und darunter die Adresse für Mailprogramme, in denen er nicht geht. */
function mail_html_knopf(string $text, string $url, bool $ersatz = true): string
{
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 10px;"><tr><td style="' . mail_stil('knopf-flaeche') . '">'
        . '<a href="' . e($url) . '" style="' . mail_stil('knopf') . '">' . e($text) . '</a>'
        . '</td></tr></table>'
        . ($ersatz ? '<p style="margin:0 0 16px;font-size:13px;line-height:1.5;word-break:break-word;color:' . farbe_mail('meta') . ';">Knopf geht nicht? ' . e($url) . '</p>' : '');
}

/** Status-Schild für eine Zeile der Übersicht (wie im Programm). */
function mail_html_schild(string $status): string
{
    $s = mb_strtolower($status);
    $basis = 'display:inline-block;' . mail_stil('schrift') . 'font-size:14px;font-weight:bold;padding:2px 8px;white-space:nowrap;';
    if (str_contains($s, 'bestätigt')) {
        return '<span style="' . $basis . 'background:' . farbe_mail('ok') . ';color:' . farbe_mail('auf-ok') . ';">Bestätigt</span>';
    }
    if (str_starts_with($s, 'warteliste')) {
        $pos = preg_match('/platz (\d+)/u', $s, $m) === 1 ? ', Platz ' . $m[1] : '';
        return '<span style="' . $basis . 'background:' . farbe_mail('warteliste') . ';color:' . farbe_mail('auf-warteliste') . ';">Warteliste' . $pos . '</span>';
    }
    if (str_starts_with($s, 'platzangebot')) {
        return '<span style="' . $basis . 'background:' . farbe_mail('angebot') . ';color:' . farbe_mail('auf-angebot') . ';">Platzangebot</span>'
            . '<br><span style="font-size:14px;color:' . farbe_mail('meta') . ';">' . e(trim(preg_replace('/^platzangebot\s*[–-]\s*/iu', '', $status) ?? '')) . '</span>';
    }
    return '<span style="font-size:14px;color:' . farbe_mail('text-ruhig') . ';">' . e($status) . '</span>';
}

/**
 * Übersicht der Plätze („- Text: Status“ je Zeile) als Tabelle:
 * Zeilen mit Linien, über dem Titel die Art (Abend, Workshop, Essen) mit
 * Zeit; das Schild rechts senkrecht mittig.
 */
function mail_html_uebersicht(array $zeilen): string
{
    $h = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top:2px solid ' . farbe_mail('rahmen') . ';border-collapse:separate;margin:0 0 20px;">';
    foreach ($zeilen as $z) {
        $rand = 'border-bottom:1px solid ' . farbe_mail('linie') . ';';
        $text = $z;
        $status = '';
        if (preg_match('/^(.*):\s(.+)$/u', $z, $m) === 1) {
            [$text, $status] = [$m[1], $m[2]];
        }
        $zeit = '';
        if (preg_match('/^(.*?)\s·\s(\d{1,2}:\d{2}[–-]\d{1,2}:\d{2})$/u', $text, $m) === 1) {
            [$text, $zeit] = [$m[1], $m[2]];
        }
        if ($text === 'Essen') {
            // Essen: Kennung und Wunsch, kein Schild
            [$art, $titel, $schild] = ['Essen', $status, ''];
        } elseif (str_starts_with($text, 'Platz beim ')) {
            $zeit = va('veranstaltung_beginn') !== '' ? va('veranstaltung_beginn') . (va('veranstaltung_ende') !== '' ? '–' . va('veranstaltung_ende') : '') : '';
            [$art, $titel, $schild] = ['Abend', $text, $status];
        } elseif ($zeit !== '') {
            [$art, $titel, $schild] = ['Workshop', $text, $status];
        } else {
            [$art, $titel, $schild] = ['', $text, $status];
        }
        $kennung = trim($art . ($zeit !== '' ? ', ' . $zeit : ''), ' ,');
        $h .= '<tr>'
            . '<td style="' . $rand . 'padding:12px 12px 12px 0;' . mail_stil('schrift') . 'font-size:17px;line-height:1.4;font-weight:bold;color:' . farbe_mail('text') . ';vertical-align:middle;">'
            . ($kennung !== '' ? '<span style="display:block;font-size:14px;color:' . farbe_mail('art') . ';">' . e($kennung) . '</span>' : '') . e($titel) . '</td>'
            . '<td style="' . $rand . 'padding:12px 0;text-align:right;vertical-align:middle;">' . ($schild !== '' ? mail_html_schild($schild) : '') . '</td>'
            . '</tr>';
    }
    return $h . '</table>';
}

/** Klartext eines Absatzes mit klickbaren Adressen und Zeilenumbrüchen. */
function mail_html_satz(string $t): string
{
    $h = e($t);
    $h = preg_replace_callback('#https?://[^\s<>"]+#u', function (array $m): string {
        $url = rtrim($m[0], '.,;:)');
        $rest = substr($m[0], strlen($url));
        return '<a href="' . $url . '" style="' . mail_stil('link') . '">' . $url . '</a>' . $rest;
    }, $h) ?? $h;
    return nl2br($h, false);
}

/**
 * HTML einer automatischen Mail aus ihrem Text (Regeln oben). $vorlage wählt
 * Überschrift und Knopf; unbekannte Vorlagen nehmen den Betreff.
 */
function mail_html_aus_text(string $vorlage, string $betreff, string $text): string
{
    [$titel, $knopf] = MAIL_VORLAGE_KOPF[$vorlage] ?? [$betreff, null];
    $absaetze = preg_split("/\n[ \t]*\n/", trim(str_replace("\r", '', $text))) ?: [];
    $p = 'margin:0 0 16px;';
    $inhalt = '';
    $knopfGesetzt = false;
    $gruss = mail_gruss();
    $mitAnmeldeKnopf = in_array($vorlage, MAIL_KNOPF_ANMELDUNG, true);
    foreach ($absaetze as $a) {
        $zeilen = explode("\n", $a);
        if (preg_match('#^https?://\S+$#', trim($a)) === 1 && !$knopfGesetzt && $knopf !== null) {
            $inhalt .= mail_html_knopf($knopf, trim($a));
            $knopfGesetzt = true;
        } elseif ($mitAnmeldeKnopf && str_contains($a, url('/deine-anmeldung'))) {
            // Satz „Ändern oder absagen kannst du unter …“: in HTML nur der Knopf (Admin 2026-10-31: nicht doppelt)
            $inhalt .= mail_html_knopf('Anmeldung ansehen oder ändern', url('/deine-anmeldung'));
            $mitAnmeldeKnopf = false;
        } elseif (count(array_filter($zeilen, fn($z) => str_starts_with($z, '- '))) === count($zeilen)) {
            $inhalt .= mail_html_uebersicht(array_map(fn($z) => substr($z, 2), $zeilen));
        } elseif (str_starts_with($a, '    ') && count($zeilen) === 1) {
            // Code zum Einloggen
            $inhalt .= '<p style="' . $p . 'font-family:' . MAIL_SCHRIFT_CODE . ';font-size:30px;font-weight:bold;letter-spacing:6px;color:' . farbe_mail('text') . ';">' . e(trim($a)) . '</p>';
        } elseif (str_starts_with($a, 'Bis bald') && (str_contains($gruss, $a) || str_contains(mail_gruss(true), $a))) {
            // Gruß: Name und Adresse stehen im Fuß
            $inhalt .= '<p style="' . $p . '">' . mail_html_satz(implode("\n", array_slice($zeilen, 0, 2))) . '</p>';
        } else {
            $inhalt .= '<p style="' . $p . '">' . mail_html_satz($a) . '</p>';
        }
    }
    if ($mitAnmeldeKnopf) {
        // Kein passender Satz im Text: Knopf vor dem Gruß einfügen
        $knopfHtml = mail_html_knopf('Anmeldung ansehen oder ändern', url('/deine-anmeldung'));
        $pos = strrpos($inhalt, '<p style="' . $p . '">Bis bald');
        $inhalt = $pos === false ? $inhalt . $knopfHtml : substr($inhalt, 0, $pos) . $knopfHtml . substr($inhalt, $pos);
    }
    return mail_rahmen($betreff, mail_kicker($vorlage), $titel, $inhalt, mail_fuss_html());
}

/** Kicker über der Überschrift: Veranstaltung und Datum; Team-Mails „Team-Bereich“. */
function mail_kicker(string $vorlage = ''): string
{
    // Mails für alle Veranstaltungen nennen die Reihe (E-67)
    if (str_starts_with($vorlage, 'team_') || $vorlage === 'zweitfaktor_code') {
        return 'Team-Bereich, ' . reihe_name();
    }
    if (str_starts_with($vorlage, 'konto_')) {
        return 'Konto, ' . reihe_name();
    }
    if (str_starts_with($vorlage, 'newsletter')) {
        return 'Newsletter, ' . reihe_name();
    }
    if ($vorlage === 'test') {
        return reihe_name();
    }
    $datum = va('veranstaltung_datum');
    return va_kurz() . ($datum !== '' ? ', ' . tag_text($datum) : '');
}

/** Fuß aller automatischen Mails: Absender, Webseite, Impressum, Datenschutz. */
function mail_fuss_html(string $vorne = ''): string
{
    $a = mail_stil('fuss-link');
    return ($vorne !== '' ? $vorne . '<br><br>' : '')
        . '<strong style="font-size:17px;">' . MARKE_NAME . '</strong><br>' . MARKE_UNTERZEILE . '<br><a href="' . e(url('/')) . '" style="' . $a . '">' . e(preg_replace('#^https?://#', '', rtrim(url('/'), '/')) ?? '') . '</a><br>'
        . '<a href="' . e(url('/impressum')) . '" style="' . $a . '">Impressum</a> · <a href="' . e(url('/datenschutz')) . '" style="' . $a . '">Datenschutz</a>';
}

/** Der Rahmen aller Mails. $inhalt und $fuss sind fertiges HTML. */
function mail_rahmen(string $betreff, string $kicker, string $titel, string $inhalt, string $fuss): string
{
    $schrift = mail_stil('schrift');
    // Farbbalken oben rechts, Anteile 9 : 12 : 24 : 55 (Markenregeln)
    $zelle = fn(string $breite, string $farbe): string => '<td width="' . $breite . '" style="height:14px;line-height:14px;font-size:1px;' . ($farbe !== '' ? 'background:' . farbe_mail($farbe) . ';' : '') . '">&nbsp;</td>';
    return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="color-scheme" content="light"><title>' . e($betreff) . '</title></head>'
        . '<body style="margin:0;padding:0;background:' . farbe_mail('grund') . ';">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:' . farbe_mail('grund') . ';"><tr><td align="center" style="padding:24px 12px;">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:' . farbe_mail('flaeche') . ';border:1px solid ' . farbe_mail('linie') . ';">'
        . '<tr><td><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
        . $zelle('40%', '') . $zelle('5%', 'balken-1') . $zelle('7%', 'balken-2') . $zelle('15%', 'balken-3') . $zelle('33%', 'balken-4') . '</tr></table></td></tr>'
        . '<tr><td style="background:' . farbe_mail('kopf') . ';padding:18px 32px 0;' . $schrift . 'color:' . farbe_mail('auf-kopf') . ';">'
        . '<div style="font-size:17px;line-height:1.4;font-weight:bold;margin:0 0 14px;">' . e($kicker) . '</div>'
        . '<div style="font-size:34px;line-height:1.15;font-weight:bold;">' . e($titel) . '</div></td></tr>'
        . '<tr><td style="padding:24px 32px 20px;' . $schrift . 'font-size:17px;line-height:1.5;color:' . farbe_mail('text') . ';">' . $inhalt . '</td></tr>'
        . '<tr><td style="background:' . farbe_mail('fuss') . ';padding:24px 32px;' . $schrift . 'font-size:15px;line-height:1.6;color:' . farbe_mail('auf-fuss') . ';">' . $fuss . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/**
 * Vorschau im Browser: über der Mail eine Zeile mit Von, An und Betreff (O-59),
 * Links öffnen in einem neuen Fenster. Hängt an den Tags head und body, nicht
 * an ihren Farben. Fehlt eines davon, ist das ein Fehler.
 */
function mail_vorschau_html(string $html, string $von, string $an, string $betreff): string
{
    $kopf = '<div style="' . mail_stil('schrift') . 'font-size:12px;line-height:1.5;color:' . farbe_mail('vorschau-text') . ';background:' . farbe_mail('flaeche') . ';padding:8px 12px;border-bottom:1px solid ' . farbe_mail('rahmen') . ';">'
        . 'Von: ' . e($von) . ' · An: ' . e($an) . '<br><strong style="color:' . farbe_mail('text') . ';font-size:14px;">' . e($betreff !== '' ? $betreff : '(ohne Betreff)') . '</strong></div>';
    $html = preg_replace_callback('/<head>|<body\b[^>]*>/', fn($m) => $m[0] . ($m[0] === '<head>' ? '<base target="_blank">' : $kopf), $html, -1, $anzahl);
    if ($anzahl !== 2) {
        throw new RuntimeException('Mail-Vorschau: head oder body fehlt.');
    }
    return (string)$html;
}
