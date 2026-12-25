<?php
declare(strict_types=1);

/*
 * HTML-Hilfen und Seitenrahmen im Erscheinungsbild Allgäu Akut
 * (Variante A „Plakat“, freigegebene Mockups in docs/mockups/).
 * Keine externen Ressourcen: Schriften, Logo und CSS kommen von der
 * eigenen Domain (E-06).
 */

const QUELLTEXT_URL = 'https://github.com/gen-em/wintersymposium';

function e(mixed $wert): string
{
    return htmlspecialchars((string)$wert, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Adresse einer Datei unter /assets/ mit der Version als Anhang (`?v=1.4.3`).
 * Der Hoster lässt CSS bis 30 Tage und JavaScript bis 7 Tage im Browser
 * zwischenspeichern; mit der Version lädt jeder Browser nach einem Release
 * die neue Fassung (Release 1.4.2, E-88). $pfad relativ zu /assets/.
 */
function seite_asset(string $pfad): string
{
    return '/assets/' . $pfad . '?v=' . rawurlencode(app_version());
}

/**
 * Seitenkopf mit Logo und Navigation.
 * $opt: 'akzent' => 'lila'|'rot', 'aktiv' => Pfad des aktiven Menüpunkts,
 *       'nav' => false für Seiten ohne Navigation (Installer, Fehler),
 *       'konto' => angemeldetes Konto (zeigt Name und „Ausloggen“, E-40/E-42),
 *       'skripte' => Liste eigener Skripte unter /assets/,
 *       'meldung' => true: Flash-Meldung aus der Umleitung unter dem Kopf ausgeben,
 *       'suchmaschinen' => true: öffentliche Seite, die Suchmaschinen aufnehmen dürfen, sobald der
 *                     Schalter unter System → Technik an ist (nur Produktion); sonst immer noindex,
 *       'vorschau' => Hinweise (Liste): Vorschau der Startseite im iframe (E-70 (6)) –
 *                     einbettbar, Navigation wie für Besucherinnen und Besucher, Links ohne Wirkung,
 *       'teilen' => 'veranstaltung' (Startseite, Anmeldung) oder 'oeffentlich' (Newsletter, Rechtstexte):
 *                     Linkvorschau und Suchmaschinen-Angaben der Seite (AP-21, E-78); ohne: allgemeine
 *                     Vorschau ohne Inhalte; 'start' => true: Startseite (Titel, strukturierte Daten);
 *                     'beschreibung' => eigener Text der Vorschau (nur mit 'teilen').
 */
function seite_kopf(string $titel, array $opt = []): void
{
    $vorschau = isset($opt['vorschau']);
    kopfzeilen_seite($vorschau);
    $akzent = ($opt['akzent'] ?? 'lila') === 'rot' ? 'rot' : 'lila';
    $nav = $opt['nav'] ?? true;
    $aktiv = (string)($opt['aktiv'] ?? '');
    if ($nav) {
        // Ein Konto für alles (E-54): Team-Login, Konto und Einmal-Link in einer Sitzung.
        // Vor der ersten Ausgabe: Ohne Ausgabepuffer (wie beim Hoster) lässt sich die
        // Sitzung danach nicht mehr öffnen, die Startseite sah dann ausgeloggt aus
        // (Rückmeldung 2026-10-31).
        $konto = $opt['konto'] ?? null;
        // Auch mit übergebener Anmeldung (Meine Anmeldung): Team-Bereich in der Leiste (Rückmeldung 2026-10-31)
        $wer = $vorschau ? ['team' => null, 'anmeldung' => null, 'konto' => null] : ich();
        $team = is_array($konto) ? $konto : $wer['team'];
        $tn = $opt['teilnehmer'] ?? $wer['anmeldung'];
        $tk = $wer['konto'];
        $ich = $tk ?? $team; // eingeloggtes Konto
        $erkannt = is_array($tn) || is_array($ich);
    }
    // Linkvorschau und Suchmaschinen (AP-21, E-78): öffentliche Seiten mit Angaben der Veranstaltung,
    // alle übrigen allgemein (ohne Namen, Inhalte oder die angefragte Adresse); nicht in der Vorschau-Ansicht
    // Vor der Installation (Meldungsseiten, Installer) ohne Datenbank: keine Angaben
    $teilen = $vorschau ? 'allgemein' : (string)($opt['teilen'] ?? 'allgemein');
    $angaben = !installiert() ? null : vorschau_angaben($teilen, ['titel' => $titel, 'start' => $opt['start'] ?? false] + (isset($opt['beschreibung']) ? ['beschreibung' => $opt['beschreibung']] : []));
    // Icon der Veranstaltung (E-79): ersetzt Logo, Favicon und App-Symbol auf ihren Seiten
    $icon = vorschau_va_da() ? va_icon_datei('icon') : null;
    $touch = vorschau_va_da() ? va_icon_datei('touch') : null;
    echo '<!doctype html><html lang="de"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        // Suchmaschinen nur für öffentliche Seiten ('suchmaschinen' => true), nur auf Produktion
        // und nur mit dem Schalter unter System → Technik (Release 1.0, Checkliste Anmeldestart)
        . (($opt['suchmaschinen'] ?? false) && betrieb_suchmaschinen_erlaubt() ? '' : '<meta name="robots" content="noindex">')
        . '<title>' . ($angaben !== null && $teilen !== 'allgemein' ? e($angaben['titel']) : e($titel) . ' – ' . e(seiten_name())) . '</title>'
        . ($angaben !== null ? vorschau_kopf_html($angaben) : '')
        . (!empty($opt['start']) && $teilen === 'veranstaltung' ? vorschau_event_json() : '')
        . '<link rel="stylesheet" href="' . e(seite_asset('site.css')) . '">'
        // .ico zuerst mit fester Größe, SVG danach: so nehmen Chrome, Edge und Firefox die SVG,
        // die sich hellen und dunklen Oberflächen anpasst; Safari bleibt bei der .ico (Kachel).
        // Mit Icon der Veranstaltung nur dessen PNG (E-79).
        . ($icon !== null
            ? '<link rel="icon" href="/bild/' . e($icon) . '" type="image/png" sizes="512x512">'
            : '<link rel="icon" href="/favicon.ico" sizes="32x32"><link rel="icon" href="/favicon.svg" type="image/svg+xml">')
        . '<link rel="apple-touch-icon" href="' . ($touch !== null ? '/bild/' . e($touch) : '/apple-touch-icon.png') . '">'
        . '<meta name="theme-color" content="' . farbe('nachtblau') . '">'
        // CSRF für Skripte (ws.post in basis.js), nur mit Sitzung
        . (session_status() === PHP_SESSION_ACTIVE ? '<meta name="csrf" content="' . e(csrf_token()) . '">' : '')
        // basis.js zuerst (AP-17, V-42): window.ws, Bestätigungsdialoge, Kopfleiste
        . implode('', array_map(fn($js) => '<script src="' . e(seite_asset($js)) . '" defer></script>', array_values(array_unique(array_merge(['basis.js'], $opt['skripte'] ?? [])))))
        . '</head><body class="akzent-' . $akzent . ($vorschau ? ' vorschau-seite" data-hinweise="' . e(json_encode($opt['vorschau'], JSON_UNESCAPED_UNICODE)) : '') . '">'
        . '<a class="sprung" href="#inhalt">Zum Inhalt</a>'
        . '<header class="kopf"><div class="innen">'
        . '<a href="/" aria-label="Zur Startseite">'
        // Logo kompakt ohne Unterzeile (E-80); mit Icon der Veranstaltung nur dieses (E-79, Variante a)
        . ($icon !== null
            ? '<img class="logo logo-icon" src="/bild/' . e($icon) . '" alt="' . e(va_kurz()) . '" width="46" height="46">'
            : '<img class="logo logo-lila" src="' . e(seite_asset(MARKE_LOGO_SEITE['lila'])) . '" alt="' . MARKE_WORTMARKE . '" width="170" height="46">'
            . '<img class="logo logo-rot" src="' . e(seite_asset(MARKE_LOGO_SEITE['rot'])) . '" alt="' . MARKE_WORTMARKE . '" width="170" height="46">')
        . '</a>';
    if ($nav) {
        $a = fn(string $href, string $text, string $pfad, string $klasse = '') => '<li><a' . ($klasse !== '' ? ' class="' . $klasse . '"' : '') . ' href="' . e($href) . '"'
            . ($aktiv === $pfad ? ' aria-current="page"' : '') . '>' . e($text) . '</a></li>';
        // Ohne aktuelle Veranstaltung gibt es kein Programm (E-70 (7))
        $liste = va_tabellen_da() && va_aktuell_id() === null ? '' : $a('/#programm', 'Programm', '/');
        // Rückmeldung 2026-10-30: erkannt „Meine Anmeldung“, sonst der grüne Knopf „Anmelden“ zur Einstiegsseite (E-42)
        $liste .= $erkannt ? $a('/deine-anmeldung', 'Meine Anmeldung', '/deine-anmeldung') : $a('/deine-anmeldung', 'Anmelden', in_array($aktiv, ['/anmelden', '/deine-anmeldung'], true) ? $aktiv : '-', 'nav-anmelden');
        if (is_array($team)) {
            // Team-Bereich grün abgesetzt: kein Teil der öffentlichen Seite (Rückmeldung 2026-10-31)
            $liste .= $a('/team', 'Team-Bereich', '/team', 'nav-team');
        }
        // Personen-Menü (Mockup Variante A): ausgeloggt „Einloggen“, sonst Name mit Menü
        if (!$erkannt) {
            $person = '<a class="person-knopf" href="/einloggen"' . ($aktiv === '/einloggen' ? ' aria-current="page"' : '') . '>'
                . icon('user-circle', 20) . 'Einloggen</a>';
            $flach = $a('/einloggen', 'Einloggen', '/einloggen');
        } else {
            $name = is_array($ich) ? (string)$ich['name'] : person_name($tn);
            $teile = preg_split('/\s+/u', trim($name)) ?: [''];
            $kuerzel = mb_strtoupper(mb_substr($teile[0], 0, 1) . (count($teile) > 1 ? mb_substr((string)end($teile), 0, 1) : ''));
            $unter = is_array($ich) ? (konto_ist_team($ich) ? (ROLLEN[$ich['rolle']] ?? '') . ' · ' : '') . $ich['email'] : 'über den Link aus der Mail';
            // Personen-Menü (AP-12, E-60, Entwurf A): Kopf zum Lesen, darunter Punkte mit Icons; der Team-Bereich steht in der Leiste
            $eintraege = [['/deine-anmeldung', 'Meine Anmeldung', 'Workshops, Essen, absagen', 'ticket']];
            if (is_array($team)) {
                // Team-Bereich auch im Personen-Menü, grün wie in der Leiste (Rückmeldung 2026-10-31)
                array_unshift($eintraege, ['/team', 'Team-Bereich', 'Anmeldungen, Programm, Mailings', 'shield-check', ' team']);
            }
            if (is_array($ich)) {
                $eintraege[] = ['/konto', 'Mein Konto', konto_ist_team($ich) ? 'Profil, Passwort, Zwei-Faktor, Newsletter' : 'Profil, Passwort, Newsletter', 'user-circle'];
            }
            $ab = '<form method="post" action="/ausloggen">' . csrf_feld() . '<button type="submit" class="person-ab">' . icon('sign-out', 22) . '<span>Ausloggen</span></button></form>';
            $rolle = is_array($ich) && konto_ist_team($ich) ? '<span class="person-rolle">' . e(ROLLEN[$ich['rolle']] ?? '') . '</span>' : '';
            $adresse = is_array($ich) ? (string)$ich['email'] : 'über den Link aus der Mail';
            $person = '<details class="person-menue"><summary aria-label="Konto-Menü: ' . e($name) . '"><span class="person-kuerzel" aria-hidden="true">' . e($kuerzel) . '</span><span>' . e($teile[0]) . '</span>' . icon('caret-down', 14, 'icon person-pfeil') . '</summary>'
                . '<div class="menue-karte person-liste"><div class="person-kopf"><span class="person-kuerzel gross" aria-hidden="true">' . e($kuerzel) . '</span><span class="person-wer"><strong>' . e($name) . '</strong><span>' . e($adresse) . '</span>' . $rolle . '</span></div>'
                . implode('', array_map(fn($x) => '<a class="person-punkt' . ($x[4] ?? '') . '" href="' . $x[0] . '"' . ($aktiv === $x[0] ? ' aria-current="page"' : '') . '>' . icon($x[3], 22) . '<span class="person-text"><span class="person-titel">' . e($x[1]) . '</span><small>' . e($x[2]) . '</small></span>' . icon('caret-right', 16, 'icon person-weiter') . '</a>', $eintraege))
                . $ab . '</div></details>';
            $flach = '<li class="person-flach"><p class="person-flach-kopf"><strong>' . e($name) . '</strong><span>' . e($unter) . '</span></p></li>'
                . (is_array($ich) ? $a('/konto', 'Mein Konto', '/konto') : '') . '<li>' . $ab . '</li>';
        }
        // Zwei Darstellungen: aufklappbar (Handy) und daneben (Desktop), ohne JavaScript.
        echo '<nav aria-label="Hauptnavigation"><ul class="nav-liste nav-gross">' . $liste . '<li class="person">' . $person . '</li></ul>'
            . '<details class="menue"><summary>Menü</summary><ul class="nav-liste">' . $liste . $flach . '</ul></details></nav>';
    }
    echo '</div></header><main id="inhalt">';
    if (!empty($opt['meldung'])) {
        // Flash-Meldung aus der Umleitung gleich unter dem Kopf (V-18)
        echo '<div class="innen">' . meldung_html(flash_holen()) . '</div>';
    }
}

/** Seitenfuß ausgeben und die Seite beenden (statt „seite_fuss(); return;“, V-26). */
function seite_ende(): never
{
    seite_fuss();
    exit;
}

function seite_fuss(): void
{
    echo '</main><footer class="fuss"><div class="innen">'
        . '<span>' . MARKE_ZEILE . '</span>'
        // Version außerhalb der Produktion sichtbar (Admin 2026-10-29), damit klar ist, welcher Stand läuft
        . (umgebung() !== 'produktion' ? '<span class="version mono">Version ' . e(app_version()) . ' · ' . e(ucfirst(umgebung())) . '</span>' : '')
        . '<nav aria-label="Rechtliches"><ul>'
        . '<li><a href="/newsletter">Newsletter</a></li>'
        . '<li><a href="/impressum">Impressum</a></li>'
        . '<li><a href="/datenschutz">Datenschutz</a></li>'
        . '<li><a href="' . e(QUELLTEXT_URL) . '" rel="noopener">Quelltext (AGPL)</a></li>'
        . '</ul></nav></div></footer></body></html>';
}

/**
 * Icon aus dem Phosphor-Set (lib/vendor/phosphor, MIT) als Inline-SVG; Farbe
 * über currentColor, nur Schmuck (aria-hidden). Unbekannte Namen: leer.
 */
function icon(string $name, int $groesse = 20, string $klasse = 'icon'): string
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $datei = __DIR__ . '/vendor/phosphor/' . $name . '.svg';
        $svg = preg_match('/^[a-z0-9-]+$/', $name) === 1 && is_file($datei) ? (string)file_get_contents($datei) : '';
        $cache[$name] = preg_match('#<svg[^>]*>(.*)</svg>#s', $svg, $m) === 1 ? $m[1] : '';
    }
    if ($cache[$name] === '') {
        return '';
    }
    return '<svg class="' . e($klasse) . '" width="' . $groesse . '" height="' . $groesse . '" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true" focusable="false">' . $cache[$name] . '</svg>';
}

/**
 * Bereiche des Team-Bereichs (Admin 2026-10-30, Mockup Variante A; neu
 * geordnet mit AP-12, E-60): darunter die Unterseiten des aktiven Bereichs.
 * Dritter Wert true = nur für Betreiber; ein Bereich ohne sichtbare Seite
 * entfällt. „System“ (bis E-85 „Betrieb“) bündelt alles, was für alle
 * Veranstaltungen gilt; die übrigen Bereiche gelten für die gewählte.
 */
const TEAM_BEREICHE = [
    'Übersicht' => [['/team', 'Übersicht']],
    'Anmeldungen' => [['/team/personen', 'Personen'], ['/team/workshops', 'Workshops'], ['/team/teilnahme', 'Teilnahme']],
    'Programm' => [['/team/programm', 'Programm'], ['/team/dozierende', 'Dozierende']],
    'Mailings' => [['/team/mailings', 'Mailings']],
    'Statistik' => [['/team/statistik', 'Statistik']],
    'Verwaltung' => [['/team/einstellungen', 'Einstellungen'], ['/team/startseite', 'Startseite'], ['/team/protokoll', 'Protokoll']],
    'System' => [['/team/status', 'Status', true], ['/team/veranstaltungen', 'Veranstaltungen', true], ['/team/konten', 'Team-Konten', true], ['/team/newsletter', 'Newsletter', true], ['/team/texte', 'Texte', true], ['/team/daten', 'Technik', true]],
];
/** Der Bereich, der für alle Veranstaltungen gilt (E-85): rechts abgesetzt, im Handy-Menü eine eigene Gruppe. */
const TEAM_BEREICH_ALLE = 'System';

/**
 * Navigation des Team-Bereichs (E-85). Ab 760 px Reiter mit der Unterzeile
 * des aktiven Bereichs und dem Hinweis, wofür er gilt; darunter ein
 * Menü-Knopf mit der aktuellen Stelle, aufgeklappt alle Seiten in zwei
 * Gruppen (details, ohne JavaScript). Beide Formen stehen im Markup, das CSS
 * zeigt je Breite eine.
 */
function team_reiter(array $konto, string $aktiv): string
{
    $betreiber = $konto['rolle'] === 'betreiber';
    // Name wie im Wechsler (va_alle): Name, sonst Kurzname, sonst Kürzel
    $v = va_zeile();
    $vaName = $v === null ? '' : (string)(va_von((int)$v['id'], 'veranstaltung_name') ?: va_von((int)$v['id'], 'veranstaltung_kurz') ?: $v['kuerzel']);
    $link = fn(array $s): string => '<a href="' . e($s[0]) . '"' . ($s[0] === $aktiv ? ' aria-current="page"' : '') . '>' . e($s[1]) . '</a>';
    $haupt = '';
    $unter = '';
    $wo = '';
    $liste = $vaName !== '' ? '<p class="team-gruppe">' . e($vaName) . '</p>' : '';
    foreach (TEAM_BEREICHE as $bereich => $seiten) {
        $seiten = array_values(array_filter($seiten, fn($x) => empty($x[2]) || $betreiber));
        if ($seiten === []) {
            continue;
        }
        $alle = $bereich === TEAM_BEREICH_ALLE;
        $mehr = count($seiten) > 1;
        $an = in_array($aktiv, array_column($seiten, 0), true);
        $kinder = implode('', array_map($link, $seiten));
        $klasse = trim(($an ? 'an' : '') . ($alle ? ' alle' : ''));
        $haupt .= '<a href="' . e($seiten[0][0]) . '"' . ($klasse !== '' ? ' class="' . $klasse . '"' : '')
            . ($an ? ' aria-current="' . ($aktiv === $seiten[0][0] && !$mehr ? 'page' : 'true') . '"' : '') . '>'
            . ($alle ? icon('gear', 16) : '') . '<span>' . e($bereich) . '</span>' . ($mehr ? icon('caret-down', 12, 'icon team-pfeil') : '') . '</a>';
        if ($an) {
            $wo = $bereich . ($mehr ? ' › ' . $seiten[(int)array_search($aktiv, array_column($seiten, 0), true)][1] : '');
        }
        if ($an && $mehr) {
            $gilt = $alle ? 'alle Veranstaltungen' : $vaName;
            $unter = '<nav class="team-unter" aria-label="Unterseiten von ' . e($bereich) . '">' . icon('arrow-elbow-down-right', 16, 'icon team-winkel') . $kinder
                . ($gilt !== '' ? '<span class="team-gilt">Gilt für ' . e($gilt) . '</span>' : '') . '</nav>';
        }
        if ($alle) {
            $liste .= '<p class="team-gruppe alle">Alle Veranstaltungen</p>' . $kinder;
        } elseif ($mehr) {
            $liste .= '<details class="team-zweig" name="team-zweig"' . ($an ? ' open' : '') . '><summary><span>' . e($bereich) . '</span>' . icon('caret-down', 14, 'icon team-pfeil') . '</summary>'
                . '<div class="team-kinder">' . $kinder . '</div></details>';
        } else {
            $liste .= $kinder;
        }
    }
    $menue = '<details class="team-menue"><summary>' . icon('list', 22) . '<span class="team-menue-wo"><span class="etikett">Menü</span><strong>' . e($wo !== '' ? $wo : 'Team-Bereich') . '</strong></span>'
        . icon('caret-down', 16, 'icon team-pfeil') . '</summary><nav class="team-menue-liste" aria-label="Team-Bereich">' . $liste . '</nav></details>';
    return '<div class="team-navi">' . $menue . '<nav class="team-nav" aria-label="Team-Bereich">' . $haupt . '</nav>' . $unter . '</div>';
}

/**
 * Kopf einer Team-Seite: Rahmen, Titel, Reiter, Meldung aus der Umleitung.
 * $opt['schublade'] = true: Die Meldung gehört in die offene Schublade (dahinter
 * sieht man sie nicht); die Seite gibt sie dort mit meldung_html(flash_holen()) aus.
 */
function team_seite_kopf(array $konto, string $titel, string $aktiv, array $opt = []): void
{
    // Ein Editor für alle Textfelder (E-54): auf jeder Team-Seite geladen, wirkt nur auf textarea[data-editor]
    $opt['skripte'] = array_values(array_unique(array_merge(['editor.js'], $opt['skripte'] ?? [])));
    seite_kopf($titel, $opt + ['konto' => $konto, 'aktiv' => '/team']);
    echo '<div class="innen team-kopf"><div><p class="kicker">Team-Bereich</p><h1 class="titel">' . e($titel) . '</h1></div>' . team_veranstaltung_wechsler($konto, $aktiv) . '</div>'
        . '<div class="innen">' . team_reiter($konto, $aktiv) . team_veranstaltung_hinweis() . (empty($opt['schublade']) ? meldung_html(flash_holen()) : '');
}

/**
 * Wechsler rechts neben dem Seitentitel (AP-12, E-60, ersetzt die Leiste aus
 * E-58): gewählte Veranstaltung mit Status, aufgeklappt die erlaubten mit
 * Häkchen; Betreiber dazu „Neue Veranstaltung“ und „Alle verwalten“. Ohne
 * JavaScript (details/summary), die Einträge sind Links mit ?va=.
 */
function team_veranstaltung_wechsler(array $konto, string $aktiv): string
{
    if (!va_tabellen_da() || ($v = va_zeile()) === null) {
        return '';
    }
    $chip = fn(string $st) => chip(VA_STATUS_CHIP[$st] ?? 'offen', VA_STATUS[$st]);
    $liste = '';
    $gewaehltName = '';
    foreach (va_alle_fuer($konto) as $x) {
        $gewaehlt = $x['id'] === (int)$v['id'];
        if ($gewaehlt) {
            $gewaehltName = $x['name'];
        }
        $unter = implode(' · ', array_filter([VA_ARTEN[va_von($x['id'], 'veranstaltung_art')] ?? '', $x['datum'] !== '' ? tag_text($x['datum']) : '']));
        $liste .= '<a class="va-eintrag" href="' . e($aktiv) . '?va=' . $x['id'] . '"' . ($gewaehlt ? ' aria-current="true"' : '') . '>'
            . '<span class="va-haken">' . ($gewaehlt ? icon('check', 16) : '') . '</span>'
            . '<span class="va-text"><span class="va-name">' . e($x['name']) . '</span><small>' . e($unter) . '</small></span>' . $chip($x['status']) . '</a>';
    }
    $aktionen = $konto['rolle'] === 'betreiber' ? '<div class="va-aktionen"><a href="/team/veranstaltungen#neu">' . icon('plus', 18) . '<span>Neue Veranstaltung …</span></a>'
        . '<a class="va-verwalten" href="/team/veranstaltungen">' . icon('list-bullets', 18) . '<span>Alle Veranstaltungen verwalten</span></a></div>' : '';
    return '<details class="va-wechsler"><summary aria-label="Veranstaltung wechseln, gewählt: ' . e($gewaehltName) . '">'
        . '<span class="va-wahl"><span class="va-label">Veranstaltung</span><span class="va-name">' . e($gewaehltName) . '</span></span>' . $chip($v['status']) . icon('caret-down', 16, 'icon va-pfeil') . '</summary>'
        . '<div class="menue-karte va-menue"><p class="va-label">Wechseln zu</p>' . $liste . $aktionen . '</div></details>';
}

/** Hinweis unter den Reitern, wenn die gewählte Veranstaltung ein Entwurf oder abgeschlossen ist (E-58). */
function team_veranstaltung_hinweis(): string
{
    if (!va_tabellen_da() || ($v = va_zeile()) === null) {
        return '';
    }
    if ($v['status'] === 'abgeschlossen') {
        return '<p class="meldung hinweis va-hinweis" role="status">Abgeschlossen am ' . e(datum_zeit_text($v['abgeschlossen_am'])) . ' – alles nur noch zum Ansehen; Exporte und Zertifikate gehen weiter.</p>';
    }
    if ($v['status'] === 'entwurf') {
        return '<p class="meldung hinweis va-hinweis" role="status">Entwurf – noch nicht öffentlich. Unter System → Veranstaltungen wird sie zur aktuellen.</p>';
    }
    return '';
}

function team_seite_fuss(): void
{
    echo '</div>';
    seite_fuss();
}

/** Standardtext über einem Formular mit Fehlern (V-18). */
const NICHT_GESPEICHERT_TEXT = 'Nicht gespeichert. Bitte prüf die markierten Angaben.';

/**
 * Meldung als HTML (V-18): ein Text mit Ton (ok, fehler, hinweis), eine Flash-
 * Meldung ['ton' => …, 'text' => …] oder eine Liste von Texten (als Aufzählung).
 * null, '' und [] → ''. $opt: klasse (weitere Klassen), text_html (Inhalt roh).
 */
function meldung_html(string|array|null $m, string $ton = 'hinweis', array $opt = []): string
{
    if ($m === null || $m === '' || $m === []) {
        return '';
    }
    if (is_array($m) && isset($m['text']) && !array_is_list($m)) {
        $ton = (string)($m['ton'] ?? 'hinweis');
        $m = (string)$m['text'];
    }
    $ton = in_array($ton, ['ok', 'fehler', 'hinweis'], true) ? $ton : 'hinweis';
    $inhalt = $opt['text_html'] ?? (is_array($m)
        ? '<ul>' . implode('', array_map(fn($f) => '<li>' . e($f) . '</li>', array_values($m))) . '</ul>'
        : e($m));
    return '<div class="meldung ' . $ton . (isset($opt['klasse']) ? ' ' . e($opt['klasse']) : '') . '" role="' . ($ton === 'fehler' ? 'alert' : 'status') . '">' . $inhalt . '</div>';
}

/** Fehlerliste als HTML (auch mit Feldnamen als Schlüssel). */
function fehler_html(array $fehler): string
{
    return meldung_html(array_values($fehler), 'fehler');
}

/** Eine einfache Meldungsseite mit Statuscode. */
function seite_meldung(int $status, string $titel, string $text): never
{
    http_response_code($status);
    seite_kopf($titel, ['nav' => false]);
    echo '<div class="innen seitenkopf"><h1 class="titel">' . e($titel) . '</h1></div>'
        . '<div class="innen"><p class="text">' . e($text) . '</p></div>';
    seite_fuss();
    exit;
}

/** Schlichte 404 ohne Auskunft. */
function nicht_gefunden(): never
{
    seite_meldung(404, 'Nicht gefunden', 'Diese Seite gibt es nicht.');
}

/** JSON ausgeben und beenden. */
function json_antwort(int $status, array $daten): never
{
    http_response_code($status);
    kopfzeilen_json();
    echo json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/** Umleitung nach einem POST (Post/Redirect/Get). */
function umleiten(string $pfad): never
{
    header('Location: ' . $pfad, true, 303);
    exit;
}

/** Name im Seitentitel: Kurzname der Veranstaltung; vor der Installation „Wintersymposium“. */
function seiten_name(): string
{
    try {
        return installiert() && va_tabellen_da() ? va_kurz() : 'Wintersymposium';
    } catch (Throwable) {
        return 'Wintersymposium';
    }
}
