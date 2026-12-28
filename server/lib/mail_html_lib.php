<?php
declare(strict_types=1);

/*
 * HTML-Fassung der Mails im Erscheinungsbild Allgäu Akut (E-102, E-108). Ein
 * Rahmen für alle Mails: oben Name und Farbbalken, darunter das Kopfbild, dann
 * Überschrift, Inhalt mit kompaktem Knopf und blauer Fuß. Tabellen und
 * Inline-Stile, weil Mailprogramme (Outlook, Gmail) kaum CSS verstehen; die
 * Klassen m-… passen nur Ränder und Größen auf dem Handy an, ohne sie bleibt
 * die Mail lesbar. Farben und Schrift stehen in gestaltung_lib (MAIL_…), der
 * Knopf und die Links in mail_stil().
 *
 * Das Kopfbild steht im HTML als „cid:kopfbild-<schlüssel>“; erst der Versand
 * (mail_nachricht) hängt die Datei an, die Vorschau setzt ihre Adresse ein.
 *
 * Die automatischen Mails behalten ihren Text (mail_vorlage); die HTML-Fassung
 * entsteht daraus nach festen Regeln (mail_html_aus_text): ein Link allein in
 * einem Absatz wird ein Knopf (seine Adresse steht klein vor dem Gruß), Frist
 * und Datum ein Block, die Übersicht der Plätze eine Tabelle mit
 * Status-Schildern, der Gruß ohne die letzten zwei Zeilen (stehen im Fuß).
 * Mailings und Newsletter nutzen denselben Rahmen (rundmail_lib).
 */

/** Überschrift und Knopf je Vorlage (Kopf der Mail und Beschriftung des Knopfs). */
const MAIL_VORLAGE_KOPF = [
    'bestaetigen' => ['Bitte bestätigen', 'Anmeldung bestätigen'],
    'bestaetigt' => ['Du bist dabei', null],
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
    'konto_passwort' => ['Neues Passwort', 'Passwort festlegen'],
    'team_rolle' => ['Willkommen im Team', 'Passwort festlegen'],
    'team_einladung' => ['Einladung ins Team', 'Passwort festlegen'],
    'team_adresse' => ['Adresse geändert', null],
    'team_betreiber_neu' => ['Neues BetreiberIn-Konto', null],
    'newsletter_bestaetigen' => ['Newsletter bestätigen', 'Newsletter bestätigen'],
    'newsletter_umzug' => ['Newsletter an diese Adresse?', 'Newsletter bestätigen'],
    'newsletter_schon' => ['Dein Newsletter', 'Newsletter verwalten'],
    'zweitfaktor_code' => ['Dein Code', null],
    'team_passwort' => ['Neues Passwort', 'Passwort festlegen'],
    'uebernehmen' => ['Wieder dabei?', 'Anmeldung öffnen'],
    'zertifikat' => ['Teilnahmebescheinigung', 'Zur Teilnahmebescheinigung'],
    'test' => ['Testmail', null],
];

/** Vorlagen, die zusätzlich einen Knopf zu „Meine Anmeldung“ bekommen (Text nennt die Adresse nur im Satz). */
const MAIL_KNOPF_ANMELDUNG = ['bestaetigt', 'warteliste', 'neue_uhrzeit', 'geaendert', 'platz_erhalten', 'angebot_abgelaufen'];

/** Mitgeliefertes Kopfbild (1200 × 500, im Verhältnis 12 : 5) und seine Beschreibung. */
const MAIL_KOPFBILD = '/assets/bilder/mail-kopf.jpg';
const MAIL_KOPFBILD_ALT = 'Rettungshubschrauber vor verschneiten Bergen, daneben ein Sendemast';

/**
 * Kopfbild der Mails: ['schluessel', 'alt']. Der Schlüssel steht im HTML der
 * Mail; mail_kopfbild_datei() und mail_kopfbild_adresse() machen daraus Datei
 * und Adresse. Einzige Stelle, die bestimmt, welches Bild eine Mail zeigt.
 */
function mail_kopfbild(): array
{
    return ['schluessel' => 'standard', 'alt' => MAIL_KOPFBILD_ALT];
}

/** Datei zu einem Schlüssel; unbekannte Schlüssel nehmen das mitgelieferte Bild. */
function mail_kopfbild_datei(string $schluessel): string
{
    return dirname(__DIR__) . '/public' . MAIL_KOPFBILD;
}

/** Adresse zu einem Schlüssel, für die Vorschau im Browser. */
function mail_kopfbild_adresse(string $schluessel): string
{
    return MAIL_KOPFBILD . '?v=' . (int)@filemtime(mail_kopfbild_datei($schluessel));
}

/** „cid:kopfbild-<schlüssel>“ im HTML ersetzen; $durch bekommt den Schlüssel. */
function mail_kopfbild_ersetzen(string $html, callable $durch): string
{
    return preg_replace_callback('/(<img src=")cid:kopfbild-([a-z0-9-]+)(")/', fn(array $m): string => $m[1] . $durch($m[2]) . $m[3], $html) ?? $html;
}

/**
 * Stil (style="…") der Bausteine, die an mehreren Stellen vorkommen, auch in
 * Mailings (rundmail_lib): schrift, knopf (Schrift des Links), knopf-flaeche,
 * link, fuss-link.
 */
function mail_stil(string $was): string
{
    return match ($was) {
        'schrift' => 'font-family:' . MAIL_SCHRIFT . ';',
        'knopf' => 'display:inline-block;padding:14px 28px;' . mail_stil('schrift') . 'font-size:18px;line-height:24px;text-align:center;font-weight:bold;color:' . farbe_mail('auf-knopf') . ';text-decoration:none;',
        'knopf-flaeche' => 'background:' . farbe_mail('knopf') . ';',
        'link' => 'color:' . farbe_mail('link') . ';text-decoration:underline;',
        'fuss-link' => 'color:' . farbe_mail('auf-fuss') . ';text-decoration:underline;',
    };
}

/** Kompakter Knopf (Link als Schaltfläche), auf dem Handy über die ganze Breite. Outlook kennt kein padding am Link: mso-padding-alt. */
function mail_html_knopf(string $text, string $url): string
{
    return '<table role="presentation" class="m-knopf" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 20px;"><tr><td align="center" style="' . mail_stil('knopf-flaeche') . 'mso-padding-alt:14px 28px;">'
        . '<a href="' . e($url) . '" class="m-knopf-link" style="' . mail_stil('knopf') . '">' . e($text) . '</a>'
        . '</td></tr></table>';
}

/** Adresse des Knopfs für Mailprogramme, in denen er nicht geht; steht klein vor dem Gruß. */
function mail_html_ersatzlink(string $url): string
{
    return '<p style="margin:0 0 20px;font-size:13px;line-height:20px;word-break:break-all;color:' . farbe_mail('meta') . ';">Knopf geht nicht? Kopiere diesen Link in den Browser:<br><a href="' . e($url) . '" style="' . mail_stil('link') . '">' . e($url) . '</a></p>';
}

/** Hervorgehobener Block: das Wichtigste (Frist, Datum) groß, darunter Einzelheiten. $unten ist fertiges HTML. */
function mail_html_fakten(string $oben, string $unten = ''): string
{
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;"><tr><td style="background:' . farbe_mail('fakten') . ';padding:16px 20px;' . mail_stil('schrift') . 'color:' . farbe_mail('auf-fakten') . ';">'
        . '<div style="font-size:20px;line-height:26px;font-weight:bold;">' . e($oben) . '</div>'
        . ($unten !== '' ? '<div style="font-size:15px;line-height:22px;padding-top:4px;">' . $unten . '</div>' : '') . '</td></tr></table>';
}

/** Block mit Tag, Uhrzeit und Ort der Veranstaltung im Kontext. */
function mail_html_termin(): string
{
    $tag = va('veranstaltung_datum');
    $von = va('veranstaltung_beginn');
    $bis = va('veranstaltung_ende');
    $zeilen = array_filter([$von !== '' ? $von . ($bis !== '' ? '–' . $bis : '') . ' Uhr' : '', va('veranstaltung_ort'), va_adresse_text()], fn(string $z): bool => $z !== '');
    return mail_html_fakten(tag_lang($tag) . ', ' . datum_text($tag . ' 12:00:00'), implode('<br>', array_map(e(...), $zeilen)));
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
    $letzte = array_key_last($zeilen);
    foreach ($zeilen as $i => $z) {
        $rand = 'border-bottom:' . ($i === $letzte ? '2px solid ' . farbe_mail('rahmen') : '1px solid ' . farbe_mail('linie')) . ';';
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
    $p = 'margin:0 0 20px;';
    $inhalt = '';
    $ersatz = '';
    $knopfGesetzt = false;
    $gruss = mail_gruss();
    $mitAnmeldeKnopf = in_array($vorlage, MAIL_KNOPF_ANMELDUNG, true);
    // Datum der Veranstaltung steht im Text unter der Übersicht, hier als Block darüber
    $mitTermin = va('veranstaltung_datum') !== '' && array_filter($absaetze, fn(string $a): bool => str_starts_with($a, 'Datum: ')) !== [];
    $terminSteht = false;
    $knopfDazu = function (string $text, string $url) use (&$inhalt, &$ersatz): void {
        $inhalt .= mail_html_knopf($text, $url);
        $ersatz .= mail_html_ersatzlink($url);
    };
    foreach ($absaetze as $a) {
        $zeilen = explode("\n", $a);
        if (preg_match('#^https?://\S+$#', trim($a)) === 1 && !$knopfGesetzt && $knopf !== null) {
            $knopfDazu($knopf, trim($a));
            $knopfGesetzt = true;
        } elseif ($mitAnmeldeKnopf && str_contains($a, url('/deine-anmeldung'))) {
            // Satz „Ändern oder absagen kannst du unter …“: in HTML nur der Knopf (Admin 2026-10-31: nicht doppelt)
            $knopfDazu('Anmeldung ansehen oder ändern', url('/deine-anmeldung'));
            if ($vorlage === 'bestaetigt') {
                $inhalt .= '<p style="' . $p . 'font-size:15px;line-height:22px;">Du kannst doch nicht kommen? Sag bitte ab, dann wird dein Platz für jemand anderen frei.</p>';
            }
            $mitAnmeldeKnopf = false;
        } elseif (count(array_filter($zeilen, fn($z) => str_starts_with($z, '- '))) === count($zeilen)) {
            $inhalt .= mail_html_uebersicht(array_map(fn($z) => substr($z, 2), $zeilen));
        } elseif ($mitTermin && str_starts_with($a, 'Deine Anmeldung (Nr. ')) {
            $inhalt .= mail_html_termin() . '<p style="margin:0 0 12px;font-weight:bold;">' . e(rtrim($a, ':')) . '</p>';
            $terminSteht = true;
        } elseif ($terminSteht && str_starts_with($a, 'Datum: ')) {
            continue; // steht im Block
        } elseif (preg_match('/^(?:Er|Der Link) gilt (.+?)( und (?:nur )?einmal)?\.(?:\s+(?=\p{Lu})(.*))?$/su', $a, $m) === 1) {
            // Frist eines Links oder Codes
            $inhalt .= mail_html_fakten('Gilt ' . $m[1] . (($m[2] ?? '') !== '' ? ', nur einmal' : ''), mail_html_satz($m[3] ?? ''));
        } elseif (preg_match('/^Der Platz ist für dich reserviert (bis .+?)\.\s+(?=\p{Lu})(.*)$/su', $a, $m) === 1) {
            $inhalt .= mail_html_fakten('Für dich reserviert ' . $m[1], mail_html_satz($m[2]));
        } elseif (str_starts_with($a, '    ') && count($zeilen) === 1) {
            // Code zum Einloggen
            $inhalt .= '<p style="' . $p . 'font-family:' . MAIL_SCHRIFT_CODE . ';font-size:30px;font-weight:bold;letter-spacing:6px;color:' . farbe_mail('text') . ';">' . e(trim($a)) . '</p>';
        } elseif (str_starts_with($a, 'Bis bald') && (str_contains($gruss, $a) || str_contains(mail_gruss(true), $a))) {
            // Gruß: Name und Adresse stehen im Fuß
            if ($mitAnmeldeKnopf) {
                // Kein passender Satz im Text: Knopf vor dem Gruß
                $knopfDazu('Anmeldung ansehen oder ändern', url('/deine-anmeldung'));
                $mitAnmeldeKnopf = false;
            }
            $inhalt .= $ersatz . '<p style="margin:0;">' . mail_html_satz(implode("\n", array_slice($zeilen, 0, 2))) . '</p>';
            $ersatz = '';
        } elseif (str_contains($a, 'gnoriere diese Mail')) {
            // Hinweis für alle, die nichts angefordert haben: leiser
            $inhalt .= '<p style="' . $p . 'font-size:15px;line-height:22px;">' . mail_html_satz($a) . '</p>';
        } else {
            $inhalt .= '<p style="' . $p . '">' . mail_html_satz($a) . '</p>';
        }
    }
    if ($mitAnmeldeKnopf) {
        $knopfDazu('Anmeldung ansehen oder ändern', url('/deine-anmeldung'));
    }
    return mail_rahmen($betreff, mail_kicker($vorlage, !$mitTermin), $titel, $inhalt . $ersatz, mail_fuss_html());
}

/** Zeile über der Überschrift: Bereich oder Veranstaltung mit Datum. Die Dachmarke steht schon ganz oben. */
function mail_kicker(string $vorlage = '', bool $mitDatum = true): string
{
    // Mails für alle Veranstaltungen nennen den Bereich (E-67)
    if (str_starts_with($vorlage, 'team_') || $vorlage === 'zweitfaktor_code') {
        return 'Team-Bereich';
    }
    if (str_starts_with($vorlage, 'konto_')) {
        return 'Dein Konto';
    }
    if (str_starts_with($vorlage, 'newsletter')) {
        return 'Newsletter';
    }
    if ($vorlage === 'test') {
        return '';
    }
    $datum = $mitDatum ? va('veranstaltung_datum') : '';
    return va_kurz() . ($datum !== '' ? ', ' . tag_text($datum) : '');
}

/** Fuß aller automatischen Mails: Absender, Webseite, Impressum, Datenschutz. */
function mail_fuss_html(string $vorne = ''): string
{
    $a = mail_stil('fuss-link');
    return ($vorne !== '' ? $vorne . '<br><br>' : '')
        . '<strong>' . MARKE_NAME . '</strong> · ' . MARKE_UNTERZEILE . '<br><a href="' . e(url('/')) . '" style="' . $a . '">' . e(preg_replace('#^https?://#', '', rtrim(url('/'), '/')) ?? '') . '</a> · '
        . '<a href="' . e(url('/impressum')) . '" style="' . $a . '">Impressum</a> · <a href="' . e(url('/datenschutz')) . '" style="' . $a . '">Datenschutz</a>';
}

/** Anpassungen fürs Handy: Mail randlos, schmalere Ränder, kleinere Überschrift, Knopf in voller Breite. */
const MAIL_CSS = '@media (max-width:620px){.m-aussen{padding:0!important}.m-rand{padding-left:20px!important;padding-right:20px!important}.m-balken{width:190px!important}'
    . '.m-titel{font-size:36px!important}.m-titel-lang{font-size:23px!important}.m-knopf{width:100%!important}.m-knopf-link{display:block!important;padding:14px 12px!important}}';

/** Der Rahmen aller Mails. $inhalt und $fuss sind fertiges HTML. */
function mail_rahmen(string $betreff, string $kicker, string $titel, string $inhalt, string $fuss): string
{
    $schrift = mail_stil('schrift');
    // Farbbalken oben rechts, Anteile 9 : 12 : 24 : 55 (Markenregeln)
    $zelle = fn(int $anteil, string $farbe): string => '<td width="' . $anteil . '%" style="height:12px;line-height:12px;font-size:1px;background:' . farbe_mail($farbe) . ';">&nbsp;</td>';
    // Lange Überschriften und Wörter (Mailings, „Teilnahmebescheinigung“) kleiner, damit sie auf das Handy passen
    $lang = mb_strlen($titel) > 32 || max(array_map(mb_strlen(...), preg_split('/[\s-]+/u', $titel) ?: [''])) > 15;
    $bild = mail_kopfbild();
    return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="color-scheme" content="light"><title>' . e($betreff) . '</title><style>' . MAIL_CSS . '</style></head>'
        . '<body style="margin:0;padding:0;background:' . farbe_mail('grund') . ';">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:' . farbe_mail('grund') . ';"><tr><td align="center" class="m-aussen" style="padding:32px 12px;">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:' . farbe_mail('flaeche') . ';">'
        . '<tr><td style="background:' . farbe_mail('kopf') . ';"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td class="m-rand" style="padding:24px 0 16px 40px;' . $schrift . 'font-size:18px;line-height:24px;font-weight:bold;color:' . farbe_mail('auf-kopf') . ';">' . e(reihe_name()) . '</td>'
        . '<td align="right" valign="top" style="vertical-align:top;"><table role="presentation" class="m-balken" width="270" cellpadding="0" cellspacing="0" border="0" style="width:270px;"><tr>'
        . $zelle(9, 'balken-1') . $zelle(12, 'balken-2') . $zelle(24, 'balken-3') . $zelle(55, 'balken-4') . '</tr></table></td></tr></table></td></tr>'
        . '<tr><td style="font-size:0;line-height:0;"><img src="cid:kopfbild-' . e($bild['schluessel']) . '" alt="' . e($bild['alt']) . '" width="600" style="display:block;width:100%;height:auto;border:0;' . $schrift . 'font-size:14px;line-height:20px;color:' . farbe_mail('meta') . ';"></td></tr>'
        . '<tr><td class="m-rand" style="padding:28px 40px 0;' . $schrift . 'color:' . farbe_mail('auf-kopf') . ';">'
        . ($kicker !== '' ? '<div style="font-size:15px;line-height:22px;font-weight:bold;color:' . farbe_mail('art') . ';margin:0 0 4px;">' . e($kicker) . '</div>' : '')
        . '<div class="' . ($lang ? 'm-titel-lang' : 'm-titel') . '" style="font-size:' . ($lang ? 34 : 44) . 'px;line-height:1.15;font-weight:bold;word-wrap:break-word;overflow-wrap:break-word;">' . e($titel) . '</div></td></tr>'
        . '<tr><td class="m-rand" style="padding:20px 40px 32px;' . $schrift . 'font-size:17px;line-height:26px;color:' . farbe_mail('text') . ';">' . $inhalt . '</td></tr>'
        . '<tr><td class="m-rand" style="background:' . farbe_mail('fuss') . ';padding:20px 40px 24px;' . $schrift . 'font-size:14px;line-height:22px;color:' . farbe_mail('auf-fuss') . ';">' . $fuss . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/**
 * Vorschau im Browser: über der Mail eine Zeile mit Von, An und Betreff (O-59),
 * Links öffnen in einem neuen Fenster, das Kopfbild kommt vom Server. Hängt an den Tags head und body, nicht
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
    return mail_kopfbild_ersetzen((string)$html, fn(string $s): string => e(mail_kopfbild_adresse($s)));
}
