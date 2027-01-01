<?php
declare(strict_types=1);

/*
 * Grep-Tests für die Code-Konventionen (betrieb.md Abschnitt 21, AP-17).
 * Wird von lauf.php eingebunden (Teil ohne Datenbank).
 *
 * Geprüft werden nur Texte: Zeichenketten und HTML in PHP, Zeichenketten in
 * JavaScript – keine Kommentare. Ausnahmen stehen in den Listen unten, je mit
 * Begründung; Ziel ist, dass sie leer sind.
 */

/** Texte einer PHP-Datei: [[zeile, text], …] ohne Kommentare. */
function konv_php_texte(string $datei): array
{
    $texte = [];
    foreach (token_get_all((string)file_get_contents($datei)) as $t) {
        if (!is_array($t)) {
            continue;
        }
        if ($t[0] === T_CONSTANT_ENCAPSED_STRING) {
            $texte[] = [$t[2], substr($t[1], 1, -1)];
        } elseif ($t[0] === T_INLINE_HTML || $t[0] === T_ENCAPSED_AND_WHITESPACE) {
            $texte[] = [$t[2], $t[1]];
        }
    }
    return $texte;
}

/** Zeichenketten einer JS-Datei: [[zeile, text], …]; Kommentare werden vorher entfernt. */
function konv_js_texte(string $datei): array
{
    $quelle = (string)file_get_contents($datei);
    $texte = [];
    // Kommentare und Zeichenketten in einem Durchgang, damit // in Zeichenketten nicht stört
    preg_match_all('~/\*.*?\*/|//[^\n]*|\'(?:[^\'\\\\\n]|\\\\.)*\'|"(?:[^"\\\\\n]|\\\\.)*"|`(?:[^`\\\\]|\\\\.)*`~s', $quelle, $m, PREG_OFFSET_CAPTURE);
    foreach ($m[0] as [$x, $pos]) {
        if ($x[0] === '/') {
            continue;
        }
        $texte[] = [substr_count($quelle, "\n", 0, $pos) + 1, substr($x, 1, -1)];
    }
    return $texte;
}

/** Alle Text-Dateien der Oberfläche: [relativer Pfad => [[zeile, text], …]]. */
function konv_alle_texte(string $wurzel): array
{
    $alle = [];
    foreach (['server/seiten', 'server/lib', 'server/pdf'] as $ordner) {
        if (!is_dir("$wurzel/$ordner")) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$wurzel/$ordner", FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $p = str_replace('\\', '/', $f->getPathname());
            if (str_ends_with($p, '.php') && !str_contains($p, '/vendor/')) {
                $alle[substr($p, strlen($wurzel) + 1)] = konv_php_texte($p);
            }
        }
    }
    foreach (glob("$wurzel/server/public/assets/*.js") ?: [] as $p) {
        $alle[substr($p, strlen($wurzel) + 1)] = konv_js_texte($p);
    }
    ksort($alle);
    return $alle;
}

/**
 * Sucht ein Muster in allen Texten. Gibt Fundstellen „datei:zeile: auszug“ zurück,
 * ohne die Ausnahmen (Schlüssel „datei|auszug“).
 */
function konv_suchen(array $alle, string $muster, array $ausnahmen = []): array
{
    $funde = [];
    foreach ($alle as $datei => $texte) {
        foreach ($texte as [$zeile, $text]) {
            if (!preg_match_all($muster, $text, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            foreach ($m[0] as [$x, $pos]) {
                $auszug = trim($x);
                if (isset($ausnahmen["$datei|$auszug"])) {
                    continue;
                }
                $funde[] = $datei . ':' . ($zeile + substr_count($text, "\n", 0, $pos)) . ': ' . $auszug;
            }
        }
    }
    return $funde;
}

/** Seiten mit spam_felder(), denen ein Teil der Rechenaufgabe fehlt. */
function konv_spamschutz(string $wurzel): array
{
    $funde = [];
    $formulare = 0;
    foreach (glob("$wurzel/server/seiten/*.php") ?: [] as $p) {
        $quelle = (string)file_get_contents($p);
        if (!str_contains($quelle, 'spam_felder()')) {
            continue;
        }
        $formulare++;
        foreach (['spam_form_attr()', 'spam_absenden(', "'pow.js'"] as $teil) {
            if (!str_contains($quelle, $teil)) {
                $funde[] = basename($p) . ': ' . $teil . ' fehlt';
            }
        }
    }
    return $formulare >= 3 ? $funde : ["nur $formulare Formulare mit spam_felder() gefunden, erwartet mindestens 3"];
}

function konv_melden(array $funde, string $was): void
{
    pruefe($funde === [], $was . ($funde === [] ? '' : ': ' . count($funde) . ' Fundstelle(n)'));
    foreach (array_slice($funde, 0, 10) as $f) {
        echo "          $f\n";
    }
}

/* ---- Ausnahmen (K-f): seit AP-17 Unterpunkt 4 leer ------------------------ */

const KONV_WORT_AUSNAHMEN = [
];

/** Klassen, die nur dynamisch entstehen oder JS/Tests als Haken dienen (V-29); je mit Grund. */
const KONV_CSS_OHNE_VORKOMMEN = [
    'dlg-bestaetigen' => 'basis.js setzt dlg-<art>',
    'dlg-gefahr' => 'basis.js setzt dlg-<art>',
    'dlg-info' => 'basis.js setzt dlg-<art>',
];
const KONV_KLASSE_OHNE_CSS = [
    'haupt' => 'Art des wichtigsten Knopfs; sieht aus wie der gefüllte Knopf (E-102)',
    'hinweis' => 'Ton einer Meldung; das Grundaussehen von .meldung (E-102)',
    'dlg-nein' => 'Haken in basis.js',
    'personen' => 'Haken im Browser-Durchlauf (table.personen)',
    'rm-form' => 'Haken in mailings.js',
    'vorlage' => 'Haken in programm-team.js',
    'vor' => 'Vergleichswert in programm-team.js (wo === \'vor\'), keine Klasse',
];

/* ---- Tests legen nur an, wo das Anlegen geprüft wird (V-50) ---------------
 * Alles andere kommt aus server/testdaten/beispieldaten.php. Je Datei die
 * erlaubten Aufrufe mit Grund; ein Eintrag ohne Fundstelle gilt als veraltet. */
const KONV_TEST_ANLEGEN_MUSTER = '/\b(anm_anlegen|konto_anlegen|team_anlegen|tk_registrieren|tk_anlegen_aus_anmeldung|va_anlegen|nl_person_anlegen|nl_liste_speichern|rm_speichern|programm_punkt_speichern|dozent_speichern)\(|INSERT INTO ([a-z_]+)/';
const KONV_TEST_ANLEGEN_ERLAUBT = [
    'lauf/00_migration.php' => ['INSERT einstellung' => 'alter Stand vor AP-3', 'INSERT schema_migration' => 'alter Stand vor AP-3', 'INSERT team_konto' => 'alter Stand vor AP-3'],
    'lauf/02_konten.php' => ['konto_anlegen' => 'Normierung der Adresse beim Anlegen'],
    'lauf/03_veranstaltung.php' => ['va_anlegen' => 'Kopieren, Entwurf, Löschen neuer Veranstaltungen', 'anm_anlegen' => 'eine Anmeldung je Veranstaltung und Adresse'],
    'lauf/05_beispieldaten.php' => ['programm_punkt_speichern' => 'Einfügen mit Nachrücken im Beispielprogramm'],
    'lauf/06_anmeldung.php' => ['anm_anlegen' => 'Regeln von anm_anlegen, Paralleltest T-137'],
    'lauf/07_tn_konten.php' => ['anm_anlegen' => 'Anmelden mit Konto und mit Häkchen „Konto anlegen“', 'tk_registrieren' => 'Registrieren, Team-Adresse, Verknüpfung (E-48)'],
    'lauf/08_team.php' => ['team_anlegen' => 'Anlegen durch das Team (bestätigt, doppelt, Warteliste, Überbuchen)'],
    'lauf/09_mailings.php' => ['rm_speichern' => 'Mailings sind Gegenstand', 'programm_punkt_speichern' => 'Block-Zuordnung der Empfänger', 'dozent_speichern' => 'Block-Zuordnung der Empfänger', 'INSERT mail_ausgang' => 'schon gesendete Mails des Tages (Tageslimit)'],
    'lauf/10_newsletter.php' => ['anm_anlegen' => 'Newsletter-Häkchen beim Anmelden', 'rm_speichern' => 'Newsletter-Mailing'],
    'lauf/12_sicherung.php' => ['konto_anlegen' => 'Team-Konto außerhalb der Testdaten (example.net), das beim Zurücksetzen bleibt – der Beispieldatensatz hat nur example.org; Nummernvergabe danach',
        'INSERT konto_code' => 'Wiederherstellungscode, der beim Zurücksetzen mit dem Konto bleibt'],
    'lauf/13_fristen.php' => ['INSERT audit' => 'zurückdatierte Einträge für die Protokoll-Frist'],
    'lauf/14_gesamtablauf.php' => ['va_anlegen' => 'Gesamtablauf T-202', 'programm_punkt_speichern' => 'Gesamtablauf T-202', 'anm_anlegen' => 'Gesamtablauf T-202', 'rm_speichern' => 'Gesamtablauf T-202'],
    'lauf/15_status.php' => ['INSERT job' => 'Fehlerzustände der Ampeln', 'INSERT mail_ausgang' => 'Fehlerzustände der Ampeln', 'INSERT schema_migration' => 'Stand nach der Prüfung wiederherstellen'],
    'lauf/16_review1.php' => ['INSERT mail_ausgang' => 'Mail ohne Mailing', 'rm_speichern' => 'Versand und Sichtbarkeit von Mailings'],
    'lauf/17_review2.php' => ['anm_anlegen' => 'anm_anlegen ohne aktuelle Veranstaltung', 'team_anlegen' => 'Anmeldung mitten im Ablauf', 'rm_speichern' => 'Abbruch eines laufenden Versands'],
    'lauf/22_vorschau.php' => ['va_anlegen' => 'Kopie einer Veranstaltung übernimmt das Icon (AP-21, E-79)'],
    'lauf/37_haertetest.php' => ['anm_anlegen' => 'Angaben der Anmeldung im leeren Konto-Profil'],
    'lauf/30_mailausgang.php' => ['rm_speichern' => 'fehlgeschlagene Mails eines abgebrochenen und eines gesendeten Mailings'],
    'lauf/31_kontoregeln.php' => ['konto_anlegen' => 'Mail an die BetreiberInnen beim Anlegen (E-101)', 'rm_speichern' => 'fremde Bilder beim Speichern'],
    'lauf/32_restliche_fehler.php' => ['INSERT audit' => 'Schreiben über eine zweite Verbindung während der Sicherung'],
    'lauf/23_team_konten.php' => ['INSERT passkey' => 'Passkey, der mit dem Team-Konto gelöscht wird (E-82); echte Passkeys entstehen nur im Browser'],
    'lauf/26_programm_pflege.php' => ['dozent_speichern' => 'geänderte Angaben zu Dozierenden sind Gegenstand (E-111)'],
    'lauf/27_vortragsblock.php' => ['programm_punkt_speichern' => 'leerer Vortragsblock und Umstellen eines Workshop-Blocks (E-94)'],
    'lauf/28_anmeldung_konten.php' => ['team_anlegen' => '„Person anlegen“: Warteliste und Verknüpfung mit vorhandenen Konten (AP-30)', 'tk_anlegen_aus_anmeldung' => '„Konto anlegen“ bei vorhandenem Konto (AP-30)'],
    'lauf/29_veranstaltungstag.php' => ['va_anlegen' => 'nächste Veranstaltung nach dem Abschluss: Link zur früheren Bescheinigung (AP-30)'],
    'http_tests.php' => ['va_anlegen' => 'neue Veranstaltung einer freigeschalteten Reihe ohne neue Freigabe (AP-19, T-320)', 'team_anlegen' => 'vom Team angelegte Anmeldung zu einem vorhandenen Konto (AP-30)'],
    'lauf/20_reihen.php' => ['va_anlegen' => 'Reihe beim Anlegen und Kopieren, neue Veranstaltung einer Reihe (AP-19)', 'nl_person_anlegen' => 'Abonnierende einer Reihe, die mit ihr gelöscht werden (O-51)',
        'nl_liste_speichern' => 'Name einer Reihen-Liste bleibt bei der Reihe (AP-19)'],
    'lauf/18_vereinheitlichung.php' => ['INSERT anmeldung_link' => 'Altdaten für Migration 20', 'INSERT konto_link' => 'Altdaten für Migration 20', 'INSERT newsletter_link' => 'Altdaten für Migration 20', 'INSERT audit' => 'Altdaten für Migration 21'],
    'lauf/36_bilder.php' => ['va_anlegen' => 'Kopie einer Veranstaltung übernimmt das Bild (AP-33)'],
    'lauf/34_abfragen.php' => ['va_anlegen' => 'eine neue Veranstaltung ist sofort zu lesen, nicht der gemerkte Stand', 'INSERT va_einstellung' => 'Wert, den eine andere Anfrage an einstellung_setzen() vorbei schreibt'],
];

/** Aufrufe, die in Tests Daten anlegen, als ['datei' => ['aufruf' => Anzahl]]. */
function konv_test_anlegen(string $wurzel): array
{
    $r = [];
    foreach (array_merge(glob("$wurzel/tools/tests/lauf/*.php") ?: [], ["$wurzel/tools/tests/http_tests.php"]) as $p) {
        preg_match_all(KONV_TEST_ANLEGEN_MUSTER, (string)@file_get_contents($p), $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $a = ($x[2] ?? '') !== '' ? 'INSERT ' . $x[2] : $x[1];
            $d = substr($p, strlen("$wurzel/tools/tests/"));
            $r[$d][$a] = ($r[$d][$a] ?? 0) + 1;
        }
    }
    return $r;
}

/** Klassen aus class="…"-Angaben in PHP und JS (nur feste Teile, dynamische Stücke entfallen). */
function konv_klassen_im_code(string $wurzel): array
{
    $dateien = array_merge(glob("$wurzel/server/seiten/*.php") ?: [], glob("$wurzel/server/lib/*.php") ?: [], glob("$wurzel/server/public/assets/*.js") ?: []);
    $k = [];
    foreach ($dateien as $p) {
        if (in_array(basename($p), ['gestaltung_lib.php', 'mail_html_lib.php'], true)) {
            continue; // Farbnamen, keine Klassen; Mails bringen ihr CSS selbst mit (MAIL_CSS)
        }
        $q = (string)file_get_contents($p);
        preg_match_all('/class(?:Name)?\s*=\s*\\\\?"([^"]*)\\\\?"|class=\'([^\']*)\'|classList\.(?:add|remove|toggle)\(([^)]*)\)|\'(?:knopf|klasse|knopfklasse|form_klasse|ja_klasse)\'\s*=>\s*\'([^\']*)\'/', $q, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            if (($x[3] ?? '') !== '') {
                // classList.add/remove/toggle: nur die Zeichenketten, keine Ausdrücke
                preg_match_all('/"([^"]*)"|\'([^\']*)\'/', $x[3], $lit);
                $teil = implode(' ', array_merge($lit[1], $lit[2]));
            } else {
                $teil = $x[1] !== '' ? $x[1] : (($x[2] ?? '') !== '' ? $x[2] : ($x[4] ?? ''));
            }
            // dynamische Stücke entfernen (PHP-Ausgaben, Verkettungen in PHP und JS)
            $teil = (string)preg_replace(['/<\?=.*?\?>/s', '/\'\s*\..*?\.\s*\'/s', '/"\s*\+.*?\+\s*"/s'], ' ', $teil);
            foreach (preg_split('/[\s,"\']+/', $teil) ?: [] as $kl) {
                if (preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/', $kl) === 1) {
                    $k[$kl] = true;
                }
            }
        }
    }
    return array_keys($k);
}

/**
 * Präfix-Tabelle (betrieb.md Abschnitt 21 K-h): erlaubtes erstes Wort jedes Funktionsnamens
 * je Lib. Neue Präfixe nur mit Eintrag hier und in betrieb.md Abschnitt 21.
 */
const KONV_PRAEFIXE = [
    'gestaltung_lib' => ['farbe'],
    'anmeldung_lib' => ['anm'],
    'audit_lib' => ['audit'],
    'auslieferung_lib' => ['auslieferung'],
    'betrieb_lib' => ['betrieb'],
    'bild_lib' => ['bild', 'datei', 'foto', 'text'],
    'bildplatz_lib' => ['bildplatz'],
    'datenschutz_lib' => ['ds'],
    'db_lib' => ['db', 'einstellung'],
    'export_lib' => ['csv', 'export', 'xlsx'],
    'format_lib' => ['bytes', 'datum', 'dauer', 'efn', 'hm', 'iso', 'jetzt', 'lokal', 'minuten', 'name', 'person', 'pfad', 'tag', 'text', 'zahl', 'zeit'],
    'formular_lib' => ['aktion', 'attr', 'balken', 'bestaetigung', 'chip', 'feld', 'fertig', 'filter', 'ist', 'kachel', 'kasten', 'knopf', 'knopfzeile', 'leer', 'post', 'profil', 'seiten', 'tabelle', 'versteckt', 'wert'],
    'host_lib' => ['basis', 'host', 'url'],
    'html_lib' => ['e', 'fehler', 'icon', 'json', 'meldung', 'nicht', 'seite', 'seiten', 'team', 'umleiten'],
    'inhalt_lib' => ['editor', 'html', 'inhalt', 'start'],
    'install_lib' => ['install', 'installiert'],
    'jobs_lib' => ['job', 'jobs'],
    'konfig_lib' => ['app', 'entwicklung', 'konfig', 'laufzeit', 'umgebung'],
    'kontext_lib' => ['ctx'],
    'konto_lib' => ['konto', 'passwort'],
    'kopfzeilen_lib' => ['https', 'kopf', 'kopfzeilen'],
    'krypto_lib' => ['krypto', 'oeffnen', 'versiegeln'],
    'link_lib' => ['link'],
    'login_lib' => ['anmeldung', 'ich', 'passwort', 'team'],
    'mail_html_lib' => ['mail'],
    'mail_lib' => ['antwort', 'mail', 'reihe', 'smtp'],
    'migration_lib' => ['migration'],
    'newsletter_lib' => ['nl'],
    'passkey_lib' => ['pk'],
    'programm_lib' => ['dozent', 'kuerzel', 'programm', 'termin'],
    'ratelimit_lib' => ['rate'],
    'rundmail_lib' => ['rm'],
    'sicherung_lib' => ['sicherung', 'testdaten'],
    'sitzung_lib' => ['csrf', 'flash', 'sitzung'],
    'spamschutz_lib' => ['spam'],
    'statistik_lib' => ['stat'],
    'team_lib' => ['team'],
    'teilnahme_lib' => ['tn'],
    'tnkonto_lib' => ['tk'],
    'totp_lib' => ['totp'],
    'transaktion_lib' => ['db'],
    'veranstaltung_lib' => ['va'],
    'veranstaltung_icon_lib' => ['va'],
    'veranstaltung_rechte_lib' => ['va'],
    'veranstaltung_reihen_lib' => ['va'],
    'vorschau_lib' => ['robots', 'sitemap', 'vorschau'],
    'wartung_lib' => ['wartung'],
    'wiederherstellung_lib' => ['wiederherstellung'],
    'zertifikat_lib' => ['code128', 'unterschrift', 'unterschriftenliste', 'zertifikat'],
    'zweitfaktor_lib' => ['mailcode', 'zweitfaktor'],
];

/** Präfixe in mehreren Libs, mit Grund. */
const KONV_PRAEFIX_GETEILT = [
    'db' => 'db_lib (Zugriff) und transaktion_lib (db_transaktion)',
    'passwort' => 'konto_lib (Regeln, Setzen) und login_lib (passwort_bestaetigen im Team-Login)',
    'team' => 'team_lib (Team-Aktionen), login_lib (team_tor, team_sitzung) und html_lib (team_seite_kopf, team_navigation)',
    'text' => 'bild_lib (Bilder der Texte) und format_lib (text_zeile)',
    'va' => 'veranstaltung_lib (Kontext, Einstellungen) und ihre Teile für Icon, Reihen und Rechte',
    'seiten' => 'html_lib (seiten_name) und formular_lib (seiten_kopfzeile)',
    'mail' => 'mail_lib (Warteschlange, Versand) und mail_html_lib (HTML-Fassung) – ein Teilsystem in zwei Dateien',
];

/** Direkt geschriebene Bausteine mit Grund: 'datei' => ['Fundstelle' => 'Grund'] (27g). */
const KONV_BAUSTEINE_ERLAUBT = [
    'inhalt_lib.php' => ['class="knopf' => 'bereinigt die Klasse aus dem Editor, erzeugt keinen Knopf der Seite'],
    'rundmail_lib.php' => ['class="knopf' => 'wie inhalt_lib, für den Text eines Mailings'],
    'mail_html_lib.php' => ['<table' => 'Mails brauchen Tabellen als Gerüst'],
    'team_programm.php' => ['<table' => 'Eingaberaster der Termine (table.pg-termine), keine Anzeige-Tabelle'],
    'team_komponenten.php' => ['<table' => 'Muster des Eingaberasters der Termine'],
];

/**
 * AP-27 (27g): Knopf, Kasten, Tabelle, Chip und Kachel nur über formular_lib,
 * keine eigenen Angaben per style="…" in Seiten. $texte: [datei => [[zeile, text]]].
 */
function konv_bausteine(array $texte): array
{
    $funde = [];
    foreach ($texte as $datei => $stuecke) {
        $name = basename($datei);
        if (!str_starts_with($datei, 'server/seiten/') && !str_starts_with($datei, 'server/lib/') || $name === 'formular_lib.php') {
            continue;
        }
        $muster = '/class=\\\\?["\'](?:[^"\'<>]*\s)?(?:knopf|kasten|tabelle-wrap|chip|kachel)(?=[\s"\'\\\\]|$)|<table\b' . (str_starts_with($datei, 'server/seiten/') ? '|\sstyle=\\\\?["\']' : '') . '/';
        foreach (konv_suchen([$datei => $stuecke], $muster) as $f) {
            if (!isset(KONV_BAUSTEINE_ERLAUBT[$name][trim(explode(': ', $f, 2)[1])])) {
                $funde[] = $f;
            }
        }
    }
    return $funde;
}

/** AP-27: Farben und Marke nur in gestaltung_lib; gemeinsame Farben wie in site.css. */
function konv_gestaltung(string $wurzel, string $css): void
{
    require_once "$wurzel/server/lib/gestaltung_lib.php";
    preg_match('/:root\s*\{(.*?)\n\}/s', $css, $m);
    preg_match_all('/--([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})\s*;/', $m[1] ?? '', $t);
    $token = array_combine($t[1], array_map('strtoupper', $t[2]));
    $ab = [];
    foreach (FARBEN as $name => $wert) {
        if (($token[$name] ?? null) !== $wert) {
            $ab[] = "$name: gestaltung_lib $wert, site.css " . ($token[$name] ?? 'fehlt');
        }
    }
    foreach (FARBEN_PAPIER as $name => $wert) {
        if (isset($token[$name]) || isset(FARBEN[$name])) {
            $ab[] = "$name gibt es auch in site.css: gehört in FARBEN";
        }
    }
    konv_melden($ab, 'AP-27: Farben in gestaltung_lib wie in site.css (' . count(FARBEN) . ' gemeinsame)');

    $fest = [];
    $namen = implode('|', array_map(fn($n) => str_replace(' ', '[ -]', preg_quote($n, '/')), [MARKE_NAME, KLINIK_NAME, VERANSTALTUNG_NAME]));
    foreach (array_merge(glob("$wurzel/server/seiten/*.php") ?: [], glob("$wurzel/server/lib/*.php") ?: []) as $p) {
        $datei = basename($p);
        if ($datei === 'gestaltung_lib.php') {
            continue;
        }
        // Ohne Kommentare; Zeilennummern bleiben erhalten
        $code = '';
        foreach (token_get_all((string)file_get_contents($p)) as $tok) {
            $code .= is_array($tok) ? (in_array($tok[0], [T_COMMENT, T_DOC_COMMENT], true) ? str_repeat("\n", substr_count($tok[1], "\n")) : $tok[1]) : $tok;
        }
        foreach (explode("\n", $code) as $i => $zeile) {
            if (preg_match('/(?<!&)#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{3})(?=[;"\'\s])|Set(?:Text|Fill|Draw)Color\(\s*\d|' . $namen . '/iu', $zeile)) {
                $fest[] = "$datei:" . ($i + 1);
            }
        }
    }
    konv_melden($fest, 'AP-27: Farben und Marke nur in gestaltung_lib');
}

/* ---- site.css: Werte nur über Tokens (E-97, D-10) ------------------------ */

/** Höchstzahlen für das, was noch umzustellen ist: nur senken, nie erhöhen (Rest: AP-29). */
const KONV_HOECHSTENS = [
    'feste Schriftgrößen in site.css statt Token' => 8,
    'Klassen aus site.css ohne Eintrag im Komponentenblatt' => 196,
    '<button> und <select> in Seiten von Hand statt knopf() und feld()' => 26,
];

/** Zählt, was KONV_HOECHSTENS begrenzt, in derselben Reihenfolge: [Name => Anzahl]. */
function konv_zaehlen(string $wurzel, string $css, array $cssKlassen): array
{
    $blatt = (string)file_get_contents("$wurzel/server/seiten/team_komponenten.php");
    // Klassen, die Helfer ausgeben (formular_lib), zeigt das Blatt über den Aufruf
    $helfer = (string)file_get_contents("$wurzel/server/lib/formular_lib.php");
    $vonHand = 0;
    foreach (glob("$wurzel/server/seiten/*.php") ?: [] as $p) {
        if (!in_array(basename($p), ['team_komponenten.php', 'install.php'], true)) {
            $vonHand += preg_match_all('/<(?:button|select)\b/', (string)file_get_contents($p));
        }
    }
    $wort = fn(string $k, string $text) => preg_match('/(?<![\w-])' . preg_quote($k, '/') . '(?![\w-])/', $text) === 1;
    return array_combine(array_keys(KONV_HOECHSTENS), [
        preg_match_all('/font(?:-size)?:[^;}]*?(?<![\w-])[\d.]+(?:rem|px|em)\b/', $css),
        count(array_filter($cssKlassen, fn($k) => !$wort($k, $blatt) && !$wort($k, $helfer))),
        $vonHand,
    ]);
}

/** Farben von :root als [Token => [r, g, b, a]] (0–255, a 0–1); var(), color-mix(in srgb) und rgba() aufgelöst. */
function konv_css_farben(array $tokens): array
{
    $loese = function (string $w) use (&$loese, $tokens): ?array {
        $w = trim($w);
        if (preg_match('/^#([0-9a-f]{6})$/i', $w, $m) === 1) {
            return [...array_map(hexdec(...), str_split($m[1], 2)), 1.0];
        }
        if ($w === 'transparent') {
            return [0, 0, 0, 0.0];
        }
        if (preg_match('/^var\(--([a-z0-9-]+)\)$/', $w, $m) === 1) {
            return isset($tokens[$m[1]]) ? $loese($tokens[$m[1]]) : null;
        }
        if (preg_match('/^rgba?\(\s*([\d.]+)\s*,\s*([\d.]+)\s*,\s*([\d.]+)\s*(?:,\s*([\d.]+)\s*)?\)$/', $w, $m) === 1) {
            return [(float)$m[1], (float)$m[2], (float)$m[3], (float)($m[4] ?? 1)];
        }
        if (preg_match('/^color-mix\(in srgb, (.+?) (\d+)%, (.+)\)$/', $w, $m) === 1 && ($a = $loese($m[1])) !== null && ($b = $loese($m[3])) !== null) {
            $p = (int)$m[2] / 100;
            $deckung = $a[3] * $p + $b[3] * (1 - $p);
            $mische = fn(int $i) => $deckung > 0 ? ($a[$i] * $a[3] * $p + $b[$i] * $b[3] * (1 - $p)) / $deckung : 0;
            return [$mische(0), $mische(1), $mische(2), $deckung];
        }
        return null;
    };
    return array_filter(array_map($loese, $tokens));
}

/** Kontrast nach WCAG; eine durchscheinende Fläche wird auf den Grund gerechnet. */
function konv_kontrast(array $schrift, array $flaeche, array $grund): float
{
    $auf = fn(array $o, array $u) => array_map(fn(int $i) => $o[$i] * $o[3] + $u[$i] * (1 - $o[3]), [0, 1, 2]);
    $hell = function (array $f): float {
        $l = array_map(fn($x) => ($x /= 255) <= 0.04045 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4, $f);
        return 0.2126 * $l[0] + 0.7152 * $l[1] + 0.0722 * $l[2];
    };
    $f = $auf($flaeche, $grund);
    [$a, $b] = [$hell($auf($schrift, [...$f, 1.0])), $hell($f)];
    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}

/** Schrift auf Fläche, wo der Name „auf-…“ die Fläche nicht schon nennt: [Schrift, Fläche]. */
const KONV_KONTRAST_PAARE = [
    ['fg', 'bg'], ['fg', 'flaeche'], ['fg', 'flaeche2'], ['fg', 'ueber'], ['text', 'bg'], ['text', 'flaeche'], ['meta', 'bg'], ['meta', 'flaeche'], ['meta', 'ueber'],
    ['akz', 'bg'], ['akz', 'flaeche'], ['betont', 'bg'], ['fehler-text', 'bg'], ['fehler-text', 'flaeche'],
];

/**
 * Prüft site.css ($css ohne Kommentare): Palette, Farben, Radien, Schatten,
 * Ebenen, Strichstärken und Dauern nur über Tokens, Umbruchpunkte nur 760 und
 * 1000 (Seitenleiste der Team-Seiten 1280, AP-31), keine ungenutzten Tokens, Kontraste. Gibt [Regel => Funde] zurück.
 */
function konv_css(string $css, string $js = '', string $php = ''): array
{
    if (preg_match('/:root\s*\{(.*?)\n\}/s', $css, $m, PREG_OFFSET_CAPTURE) !== 1) {
        return [':root in site.css' => ['fehlt']];
    }
    $wurzel = $m[1][0];
    $rest = substr($css, 0, (int)$m[0][1]) . str_repeat("\n", substr_count($m[0][0], "\n")) . substr($css, (int)$m[0][1] + strlen($m[0][0]));
    preg_match_all('/--([a-z0-9-]+):\s*([^;]+);/', $wurzel, $t);
    $tokens = array_combine($t[1], array_map(trim(...), $t[2]));
    // Palette: Tokens mit festem Farbwert (außer der halbdurchsichtigen Abdeckung), dazu ihre Namen in den Regeln
    $palette = array_keys(array_filter($tokens, fn($w) => preg_match('/^#[0-9a-f]{6}$/i', $w) === 1));
    $suche = function (string $muster) use ($rest): array {
        preg_match_all($muster, $rest, $m, PREG_OFFSET_CAPTURE);
        return array_map(fn($x) => (substr_count($rest, "\n", 0, $x[1]) + 1) . ': ' . trim(preg_replace('/\s+/', ' ', $x[0]) ?? ''), $m[0]);
    };
    $farbwort = 'white|black|red|green|blue|yellow|orange|purple|gray|grey|silver|gold';
    $funde = [
        'Farben der Palette nur in :root, Regeln nennen Aufgaben' => $suche('/var\(--(?:' . implode('|', array_map(preg_quote(...), $palette)) . ')\)/'),
        'keine festen Farben in Regeln' => $suche('/#[0-9a-f]{3,8}\b(?=[^{}]*[;}])|\b(?:rgba?|hsla?|oklch|lab)\([^)]*\)|(?<=[:\s,(])(?:' . $farbwort . ')(?=[\s;,)])(?=[^{}]*[;}])/i'),
        'Rundungen über --radius-…' => $suche('/border(?:-[a-z]+)*-radius:(?![^;}]*%)[^;}]*(?<![\w-])[1-9][\d.]*(?:px|rem|em)[^;}]*/'),
        'Schatten mit Unschärfe über --schatten-…' => $suche('/(?:box-shadow:|drop-shadow\()(?:[^;}]*,)?\s*(?:inset\s+)?-?\d+(?:px)?\s+-?\d+(?:px)?\s+[1-9]\d*px[^;}]*/'),
        'Ebenen über --ebene-…' => $suche('/z-index:\s*-?\d+/'),
        'Strichstärken über --rand…' => $suche('/(?:border|outline)[a-z-]*:\s*\d+px\s+(?:solid|dashed|dotted)/'),
        'Dauern über --dauer…' => $suche('/(?:transition|animation)[a-z-]*:[^;}]*(?<![\w-])[\d.]+m?s\b[^;}]*/'),
        'Umbruchpunkte nur 760 und 1000 px, Seitenleiste 1280 px' => array_values(array_filter($suche('/\((?:min|max)-width:\s*[^)]*\)/'), fn($f) => preg_match('/min-width:\s*(?:760|1000|1280)px|max-width:\s*(?:759|999)px/', $f) !== 1)),
        'keine ungenutzten Tokens' => array_values(array_filter(array_keys($tokens), fn($n) => !str_contains($css, "var(--$n)") && !str_contains($css, "var(--$n,"))),
        'nur vorhandene Tokens' => [],
        'keine festen Farben in JavaScript' => [],
        'Kontrast Schrift auf Fläche mindestens 4,5' => [],
    ];
    preg_match_all('/--([a-z0-9-]+):/', $rest, $lokal);
    preg_match_all('/var\(--([a-z0-9-]+)/', $css, $genutzt);
    $funde['nur vorhandene Tokens'] = array_values(array_diff(array_unique($genutzt[1]), array_keys($tokens), $lokal[1]));
    preg_match_all('/["\']#[0-9a-f]{3,8}["\']|\brgba?\(\s*\d/i', $js, $m);
    $funde['keine festen Farben in JavaScript'] = $m[0];

    $farben = konv_css_farben($tokens);
    $paare = KONV_KONTRAST_PAARE;
    foreach (array_keys($tokens) as $n) {
        if (str_starts_with($n, 'auf-')) {
            $paare[] = [$n, substr($n, 4)];
        }
    }
    foreach ($paare as [$schrift, $flaeche]) {
        if (!isset($farben[$schrift], $farben[$flaeche])) {
            $funde['Kontrast Schrift auf Fläche mindestens 4,5'][] = "--$schrift auf --$flaeche: Token fehlt";
        } elseif (($k = konv_kontrast($farben[$schrift], $farben[$flaeche], $farben['bg'])) < 4.5) {
            $funde['Kontrast Schrift auf Fläche mindestens 4,5'][] = "--$schrift auf --$flaeche: " . number_format($k, 2, ',', '');
        }
    }
    return $funde;
}

function konventionen_pruefen(string $wurzel): void
{
    $alle = konv_alle_texte($wurzel);
    pruefe(count($alle) > 80, 'Konventionen: Texte aus ' . count($alle) . ' Dateien gelesen');

    // K-g Typografie
    konv_melden(konv_suchen($alle, '/\p{L}[^\n.]{0,20}(?<!\.)\.\.\.(?!\.)/u'), 'K-g: Auslassung als „…“, nicht „...“');
    konv_melden(konv_suchen($alle, '/\p{L}{2,} - \p{L}{2,}/u'), 'K-g: Gedankenstrich „ – “, nicht „ - “');
    konv_melden(konv_suchen($alle, '/„[^“"\n]{1,80}"/u'), 'K-g: „ wird mit “ geschlossen, nicht mit "');

    // Interne Nummern (Entscheidungen, Arbeitspakete …) gehören in Kommentare, nicht in Oberfläche und Doku (CLAUDE.md).
    // migration_lib: Beschreibungen der Schritte stehen nur in der Datenbank.
    $nummer = '/\b(?:E|O|AP|T)-\d+/';
    $sichtbar = array_diff_key($alle, ['server/lib/migration_lib.php' => 1]);
    foreach (['README.md', 'CHANGELOG.md', 'docs/betrieb.md', 'docs/datenschutz-vorschlag.md'] as $doku) {
        $sichtbar[$doku] = [[1, (string)file_get_contents("$wurzel/$doku")]];
    }
    pruefe(konv_suchen(['x' => [[1, 'Gilt ab heute (E-58).']]], $nummer) !== [], 'Interne Nummern: die Suche erkennt einen Verstoß');
    konv_melden(konv_suchen($sichtbar, $nummer), 'Keine internen Nummern (E-, O-, AP-, T-) in Oberfläche und Doku');

    // K-c Zeit: gmdate nur in db_lib und an wenigen begründeten Stellen (Dateinamen, Zeitstempel in Dateien)
    $gm = 0;
    foreach (glob("$wurzel/server/lib/*.php") ?: [] as $p) {
        if (basename($p) !== 'db_lib.php') {
            $gm += preg_match_all('/\bgmdate\(/', (string)file_get_contents($p));
        }
    }
    pruefe($gm <= 5, "K-c: gmdate außerhalb von db_lib höchstens 5× ($gm)");

    // K-d und Unterpunkt 4: Seiten nutzen Lib-Funktionen und die Helfer aus formular_lib
    $dbInSeiten = [];
    $closures = [];
    $einknopf = [];
    $festerText = [];
    $auditInSeiten = [];
    foreach (glob("$wurzel/server/seiten/*.php") ?: [] as $p) {
        $quelle = (string)file_get_contents($p);
        $tok = token_get_all($quelle);
        foreach ($tok as $i => $t) {
            if (is_array($t) && $t[0] === T_STRING && str_starts_with($t[1], 'db_')) {
                $dbInSeiten[] = basename($p) . ':' . $t[2] . ': ' . $t[1];
            }
            if (is_array($t) && $t[0] === T_STRING && $t[1] === 'audit_schreiben') {
                $auditInSeiten[] = basename($p) . ':' . $t[2];
            }
            if (is_array($t) && $t[0] === T_VARIABLE && in_array($t[1], ['$fehlerFeld', '$ungueltig'], true)) {
                $closures[] = basename($p) . ':' . $t[2] . ': ' . $t[1];
            }
        }
        // fertig(tu_etwas() ? 'ok' : 'fehler', 'Gespeichert.', …) zeigte den Erfolgstext in Rot (Review F-2)
        if (preg_match_all("~\\? 'ok' : 'fehler',\\s*['\"]~", $quelle, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as [, $pos]) {
                $festerText[] = basename($p) . ':' . (substr_count($quelle, "\n", 0, $pos) + 1);
            }
        }
        if (preg_match_all('~<form[^>]*>\s*(?:<\?= csrf_feld\(\) \?>|\' \. csrf_feld\(\) \. \')\s*(?:<input type="hidden"[^>]*>\s*)+<button[^>]*>[^<]*</button>\s*</form>~', $quelle, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as [$x, $pos]) {
                $einknopf[] = basename($p) . ':' . (substr_count($quelle, "\n", 0, $pos) + 1);
            }
        }
    }
    konv_melden($dbInSeiten, 'K-d: keine db_*-Aufrufe in server/seiten');
    konv_melden($festerText, 'K-a: scheitert eine Aktion, steht der Grund in der Meldung (fertig_oder_fehler), nicht der Erfolgstext');
    konv_melden($auditInSeiten, 'K-d: Protokoll (audit_schreiben) nur in Libs, nicht in Seiten');
    konv_melden($closures, 'Unterpunkt 4: keine Feld-Closures ($fehlerFeld, $ungueltig) in Seiten');
    konv_melden($einknopf, 'Unterpunkt 4: Einknopf-Formulare über aktion_knopf(), nicht von Hand');

    // Auswahlfelder (Reihe-Fehler auf Staging): feld() rät nicht, ob optionen eine Liste ist; Textlisten über 'liste'
    $optListen = [];
    foreach (array_merge(glob("$wurzel/server/seiten/*.php") ?: [], glob("$wurzel/server/lib/*.php") ?: []) as $p) {
        $quelle = (string)file_get_contents($p);
        if (preg_match_all("~'optionen' => (?:va_liste\\(|\\[\\s*'[^'\\n]*'\\s*[,\\]])~", $quelle, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as [$x, $pos]) {
                $optListen[] = basename($p) . ':' . (substr_count($quelle, "\n", 0, $pos) + 1);
            }
        }
    }
    konv_melden($optListen, "Auswahlfelder: Textlisten als 'liste' übergeben, 'optionen' ist immer [wert => text]");
    pruefe(!str_contains((string)file_get_contents("$wurzel/server/lib/formular_lib.php"), 'array_is_list('), 'Auswahlfelder: feld() vermutet keine Liste (kein array_is_list in formular_lib)');

    // Spamschutz (AP-30): Fehlt am Formular ein Teil, rechnet der Browser nicht, und die Eingabe wird ohne Fehlermeldung verworfen
    konv_melden(konv_spamschutz($wurzel), 'Spamschutz: jedes Formular mit spam_felder() hat auch spam_form_attr(), spam_absenden() und pow.js');

    // Unterpunkt 5 (V-29): jede Klasse in site.css kommt in PHP/JS vor und umgekehrt
    $css = (string)preg_replace('~/\*.*?\*/~s', '', (string)file_get_contents("$wurzel/server/public/assets/site.css"));
    konv_gestaltung($wurzel, $css);
    $js = '';
    foreach (glob("$wurzel/server/public/assets/*.js") ?: [] as $p) {
        $js .= (string)file_get_contents($p) . "\n";
    }
    foreach (konv_css($css, $js) as $regel => $f) {
        konv_melden($f, "D-10: site.css – $regel");
    }
    // Jede Regel erkennt einen Verstoß (sonst wäre sie immer grün)
    $wurzelBlock = ":root {\n    --bg: #001E3A;\n    --x: #002040;\n    --auf-x: #001E3A;\n    --frei: 3px;\n}\n";
    $verstoss = konv_css($wurzelBlock . 'a { color: var(--x); background: #fff; border-radius: 4px; box-shadow: 0 2px 8px var(--auf-x); z-index: 3; border: 1px solid var(--weg); transition: color .3s; } @media (min-width: 800px) { a { color: red; } }', 'x = "#fff";');
    pruefe(array_filter($verstoss, fn($f) => $f === []) === [], 'D-10: jede Regel für site.css erkennt einen Verstoß');
    konv_melden(konv_bausteine($alle), 'AP-27: Knopf, Kasten, Tabelle, Chip, Kachel nur über formular_lib (' . array_sum(array_map('count', KONV_BAUSTEINE_ERLAUBT)) . ' Ausnahmen)');
    $veraltet = [];
    foreach (KONV_BAUSTEINE_ERLAUBT as $datei => $stellen) {
        $code = (string)@file_get_contents(($p = "$wurzel/server/lib/$datei") && is_file($p) ? $p : "$wurzel/server/seiten/$datei");
        foreach (array_keys($stellen) as $stelle) {
            if (!str_contains($code, $stelle)) {
                $veraltet[] = "$datei: $stelle";
            }
        }
    }
    konv_melden($veraltet, 'AP-27: Ausnahmen der Bausteine ohne veraltete Einträge');
    $falsch = ['<a class="knopf zweit" href="/">', '<div class="kasten', '<section class="x kasten">', '<span class=\\"chip ok\\">', '<table class="t">', '<p style="color:red">'];
    $richtig = ['<div class="knopf-reihe kasten-x">', '<p class="kacheln">', 'tabelle', '<span class="chipleiste">'];
    pruefe(count(konv_bausteine(['server/seiten/x.php' => array_map(fn($t) => [1, $t], $falsch)])) === count($falsch)
        && konv_bausteine(['server/seiten/x.php' => array_map(fn($t) => [1, $t], $richtig)]) === [], 'AP-27: Baustein-Test erkennt eigene Knöpfe, Kästen, Tabellen und style');
    $selektoren = (string)preg_replace(['/\{[^{}]*\}/', '/url\([^)]*\)/'], ['{}', ''], $css);
    preg_match_all('/\.([a-z][a-z0-9-]*)/', (string)preg_replace('/\d*\.\d+/', '', $selektoren), $m);
    $cssKlassen = array_unique($m[1]);
    $code = '';
    foreach (array_merge(glob("$wurzel/server/seiten/*.php") ?: [], glob("$wurzel/server/lib/*.php") ?: [], glob("$wurzel/server/public/assets/*.js") ?: []) as $p) {
        $code .= (string)file_get_contents($p) . "\n";
    }
    $ohne = array_values(array_filter($cssKlassen, fn($k) => !isset(KONV_CSS_OHNE_VORKOMMEN[$k]) && preg_match('/(?<![\w-])' . preg_quote($k, '/') . '(?![\w-])/', $code) !== 1));
    konv_melden($ohne, 'V-29: jede Klasse in site.css wird in PHP/JS verwendet (' . count($cssKlassen) . ' Klassen)');
    foreach (konv_zaehlen($wurzel, $css, $cssKlassen) as $was => $anzahl) {
        $grenze = KONV_HOECHSTENS[$was];
        pruefe($anzahl <= $grenze, "D-10: höchstens $grenze $was ($anzahl" . ($anzahl < $grenze ? ', Höchstzahl senken' : '') . ')');
    }
    $fehlt = array_values(array_filter(konv_klassen_im_code($wurzel), fn($k) => !in_array($k, $cssKlassen, true) && !isset(KONV_KLASSE_OHNE_CSS[$k])));
    konv_melden($fehlt, 'V-29: jede Klasse im Markup hat eine Regel in site.css');
    // Ausnahmelisten ohne veraltete Einträge
    $imCode = konv_klassen_im_code($wurzel);
    $alt = array_merge(
        array_keys(array_filter(KONV_CSS_OHNE_VORKOMMEN, fn($_, $k) => !in_array($k, $cssKlassen, true) || preg_match('/(?<![\w-])' . preg_quote($k, '/') . '(?![\w-])/', $code) === 1, ARRAY_FILTER_USE_BOTH)),
        array_keys(array_filter(KONV_KLASSE_OHNE_CSS, fn($_, $k) => in_array($k, $cssKlassen, true) || !in_array($k, $imCode, true), ARRAY_FILTER_USE_BOTH))
    );
    konv_melden($alt, 'V-29: Ausnahmelisten der Klassen ohne veraltete Einträge');

    // V-50: Tests legen nur an, wo das Anlegen geprüft wird
    $funde = [];
    $gefunden = konv_test_anlegen($wurzel);
    foreach ($gefunden as $d => $aufrufe) {
        foreach ($aufrufe as $a => $n) {
            if (!isset(KONV_TEST_ANLEGEN_ERLAUBT[$d][$a])) {
                $funde[] = "$d: $a ({$n}×)";
            }
        }
    }
    konv_melden($funde, 'V-50: Tests nehmen den Beispieldatensatz, eigenes Anlegen nur mit Grund');
    $alt = [];
    foreach (KONV_TEST_ANLEGEN_ERLAUBT as $d => $aufrufe) {
        foreach (array_keys($aufrufe) as $a) {
            if (!isset($gefunden[$d][$a])) {
                $alt[] = "$d: $a";
            }
        }
    }
    konv_melden($alt, 'V-50: Ausnahmeliste fürs Anlegen ohne veraltete Einträge');

    // AP-30 (C-3, C-4): Veranstaltung, Einstellungen und veröffentlichtes Programm sind je Anfrage gemerkt; wer sie schreibt, vergisst den Stand
    $ohne = [];
    foreach (glob("$wurzel/server/lib/*.php") ?: [] as $p) {
        if (basename($p) === 'migration_lib.php') {
            continue; // leert danach alles (va_zwischenspeicher_leeren)
        }
        preg_match_all('~^function (\w+)\(.*?^}~ms', (string)file_get_contents($p), $m, PREG_SET_ORDER);
        foreach ($m as [$koerper, $name]) {
            $schreibt = preg_match_all('~(?:INSERT INTO|UPDATE|DELETE FROM) (?:veranstaltung|va_einstellung|programm_stand)\b~', $koerper, $x, PREG_OFFSET_CAPTURE);
            if ($schreibt > 0 && preg_match("~va_stand_weg\(|'va_stand'|va_zwischenspeicher_leeren\(~", substr($koerper, end($x[0])[1])) !== 1) {
                $ohne[] = basename($p) . ": $name()";
            }
        }
    }
    konv_melden($ohne, 'AP-30: wer in veranstaltung, va_einstellung oder programm_stand schreibt, ruft danach va_stand_weg() auf');

    // K-b Akteur: wer eine Änderung auslöst, heißt als Parameter $durch, nicht $kontoId (das ist das Konto, um das es geht)
    $akteur = [];
    foreach (glob("$wurzel/server/lib/*.php") ?: [] as $p) {
        foreach (preg_split('/^(?=function )/m', (string)file_get_contents($p)) ?: [] as $teil) {
            if (preg_match('/^function (\w+)\([^)]*\$kontoId\b/', $teil, $m) === 1
                && preg_match('/audit_schreiben\(.*, \$kontoId(?:\)|, \[(?!\'konto\'))/', explode("\n}\n", $teil)[0]) === 1) {
                $akteur[] = basename($p) . ': ' . $m[1];
            }
        }
    }
    konv_melden($akteur, 'K-b: der Akteur heißt $durch');

    // K-h Präfixe: jede Funktion liegt in der Lib ihres Präfixes
    $falsch = [];
    foreach (glob("$wurzel/server/lib/*.php") ?: [] as $p) {
        $lib = basename($p, '.php');
        preg_match_all('/^function ([a-z0-9_]+)/m', (string)file_get_contents($p), $m);
        foreach ($m[1] as $fn) {
            if (!in_array(explode('_', $fn)[0], KONV_PRAEFIXE[$lib] ?? [], true)) {
                $falsch[] = "$lib: $fn";
            }
        }
    }
    konv_melden($falsch, 'K-h: Funktionen nach der Präfix-Tabelle in ihrer Lib');
    // … und jedes Präfix gehört zu genau einer Lib (z. B. anm_* nur anmeldung_lib, tk_* nur tnkonto_lib)
    $wo = [];
    foreach (KONV_PRAEFIXE as $lib => $px) {
        foreach ($px as $x) {
            $wo[$x][] = $lib;
        }
    }
    $doppelt = [];
    foreach ($wo as $x => $libs) {
        if (count($libs) > 1 && !isset(KONV_PRAEFIX_GETEILT[$x])) {
            $doppelt[] = $x . ': ' . implode(', ', $libs);
        }
    }
    konv_melden($doppelt, 'K-h: jedes Präfix in genau einer Lib (Ausnahmen begründet)');

    // K-f Wortliste
    $verboten = ['Endgültig löschen', 'Ja, Konto löschen', 'Von der Liste nehmen'];
    $muster = '/' . implode('|', array_map(fn($w) => preg_quote($w, '/'), $verboten)) . '/u';
    $ausnahmen = array_fill_keys(KONV_WORT_AUSNAHMEN, true);
    konv_melden(konv_suchen($alle, $muster, $ausnahmen), 'K-f: Wortliste (' . implode(', ', $verboten) . ' nicht verwenden)');
    pruefe(count(KONV_WORT_AUSNAHMEN) === 0, 'K-f: Ausnahmeliste der Wortliste (' . count(KONV_WORT_AUSNAHMEN) . ' Einträge)');
}
