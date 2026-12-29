<?php
declare(strict_types=1);

/*
 * Linkvorschau und Suchmaschinen (AP-21, E-78): Meta-Angaben im Seitenkopf
 * (Beschreibung, canonical, Open Graph, Twitter-Karte, strukturierte Daten
 * schema.org „Event“), robots.txt und sitemap.xml. Alles entsteht automatisch
 * aus den Einstellungen der Veranstaltung, ohne Felder zum Überschreiben.
 *
 * Öffentliche Seiten (seite_kopf mit 'suchmaschinen' => true) zeigen die
 * Angaben der Veranstaltung; persönliche und interne Seiten (Meine Anmeldung,
 * Einmal-Links, Konto, Login, Team-Bereich) nur eine allgemeine Vorschau ohne
 * Namen, Inhalte oder die angefragte Adresse (die einen Link-Schlüssel tragen kann).
 */

/** Maße des Standard-Vorschaubilds (MARKE_BILD_VORSCHAU). */
const VORSCHAU_BREITE = 1200;
const VORSCHAU_HOEHE = 630;
/** Öffentliche Pfade für robots.txt und sitemap.xml (E-76 (3)); Startseiten der Veranstaltungen kommen dazu. */
const VORSCHAU_OEFFENTLICH = ['/', '/anmelden', '/newsletter', '/impressum', '/datenschutz'];
/** Nie aufnehmen: Team-Bereich, Konto, Einmal-Links, Login und Technik. */
const VORSCHAU_GESPERRT = ['/team', '/konto', '/link', '/deine-anmeldung', '/einloggen', '/einrichten', '/notzugang', '/install', '/jobs', '/health', '/passkey'];

/**
 * Angaben für die Vorschau einer Seite. $art: 'veranstaltung' (Startseite,
 * Anmeldung), 'oeffentlich' (Newsletter, Impressum, Datenschutz) oder
 * 'allgemein' (alle übrigen). $opt: 'titel' (Seitentitel), 'beschreibung'
 * (statt der automatischen, nur öffentliche Seiten), 'start' (Startseite).
 */
function vorschau_angaben(string $art, array $opt = []): array
{
    $marke = vorschau_marke();
    $va = $art === 'veranstaltung' && vorschau_va_da();
    $titel = (string)($opt['titel'] ?? $marke);
    if ($va && !empty($opt['start'])) {
        $titel = vorschau_va_titel() . ' – ' . $marke;
    } elseif ($art !== 'allgemein' && $titel !== $marke) {
        $titel .= ' – ' . ($va ? va_kurz() : $marke);
    } elseif ($art === 'allgemein') {
        // Keine Seiteninhalte nach außen: nur die Marke
        $titel = $marke;
    }
    $beschreibung = $art === 'allgemein' ? $marke . ' – ' . MARKE_UNTERZEILE
        : (string)($opt['beschreibung'] ?? ($va ? vorschau_va_beschreibung() : $marke . ' – ' . MARKE_UNTERZEILE . '. Fortbildungen für Ärztinnen, Ärzte und Rettungsdienst.'));
    return [
        'titel' => $titel,
        'beschreibung' => $beschreibung,
        // Allgemein: nie die angefragte Adresse (Link-Schlüssel), nur die Startseite
        'url' => $art === 'allgemein' ? url('/') : vorschau_kanonisch(),
        'kanonisch' => $art !== 'allgemein',
        'bild' => vorschau_bild_url($va || $art === 'veranstaltung'),
        'marke' => $marke,
    ];
}

/** Name der Dachmarke (Einstellung reihe_name, sonst „Allgäu Akut“). */
function vorschau_marke(): string
{
    try {
        return installiert() ? reihe_name() : MARKE_NAME;
    } catch (Throwable) {
        return MARKE_NAME;
    }
}

/** Gibt es eine Veranstaltung im Kontext (installiert, Tabellen da, nicht „keine“)? */
function vorschau_va_da(): bool
{
    try {
        return installiert() && va_tabellen_da() && !va_keine();
    } catch (Throwable) {
        return false;
    }
}

/** „Allgäuer Winter-Notfallsymposium 2027“ – Name mit Jahr, falls das Jahr nicht schon im Namen steht. */
function vorschau_va_titel(): string
{
    $name = va('veranstaltung_name') !== '' ? va('veranstaltung_name') : va_kurz();
    $jahr = substr(va('veranstaltung_datum'), 0, 4);
    return $jahr !== '' && !str_contains($name, $jahr) ? $name . ' ' . $jahr : $name;
}

/** „3. Auflage · Mi 20.01.2027, 18:00–22:00 Uhr · Kempten · Fortbildung Notfallmedizin · CME: Punkte beantragt“ */
function vorschau_va_beschreibung(): string
{
    $teile = [];
    if (va('veranstaltung_auflage') !== '') {
        $teile[] = va('veranstaltung_auflage');
    }
    if (va('veranstaltung_datum') !== '') {
        $zeit = va('veranstaltung_beginn') !== '' ? ', ' . va('veranstaltung_beginn') . (va('veranstaltung_ende') !== '' ? '–' . va('veranstaltung_ende') : '') . ' Uhr' : '';
        $teile[] = tag_text(va('veranstaltung_datum')) . $zeit;
    }
    if (va('veranstaltung_ort') !== '') {
        $teile[] = va('veranstaltung_ort');
    }
    $teile[] = MARKE_UNTERZEILE;
    if (va_an('mit_cme') && va('cme_anzeige') !== '') {
        $teile[] = 'CME: ' . va('cme_anzeige');
    }
    return implode(' · ', $teile);
}

/**
 * Kanonische Adresse der angefragten Seite: Pfad ohne Abfrage; die Startseite
 * der aktuellen Veranstaltung ist „/“, auch wenn sie über ihr Kürzel kam.
 */
function vorschau_kanonisch(): string
{
    $pfad = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $pfad = $pfad === '' || $pfad === '/' ? '/' : rtrim($pfad, '/');
    if (preg_match('#^/[a-z0-9][a-z0-9-]{1,39}$#', $pfad) === 1 && vorschau_va_da() && va_id() === va_aktuell_id()
        && (va_zeile()['kuerzel'] ?? '') === substr($pfad, 1)) {
        $pfad = '/';
    }
    // Nur unbedenkliche Zeichen (die Pfade der App); sonst die Startseite
    return url(preg_match('#^/[A-Za-z0-9/_.-]*$#', $pfad) === 1 ? $pfad : '/');
}

/**
 * Text für die Bildbibliothek GD: alles außer ASCII als „&#228;“. GD löst das selbst auf; manche Server
 * wandeln UTF-8 vorher um (GD mit japanischer Zeichentabelle), dann stand statt „ä“ ein leeres Kästchen.
 */
function vorschau_zeichen(string $text): string
{
    return mb_encode_numericentity($text, [0x26, 0x26, 0, 0xFF, 0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
}

/** Eine Zeile ins Vorschaubild schreiben. */
function vorschau_text(GdImage $bild, float $pt, int $x, int $y, int $farbe, string $schrift, string $text): void
{
    imagettftext($bild, $pt, 0, $x, $y, $farbe, $schrift, vorschau_zeichen($text));
}

/**
 * Vorschaubild zeichnen (E-102): links die Titelfläche mit Zeile, Titel und
 * Unterzeile, rechts das Titelbild, darunter Datum und Zeit (ohne Datum nur das
 * Bild). $t: 'zeile', 'titel' (weiche Trennzeichen erlaubt), 'unten', 'datum', 'wann',
 * 'bild' (Pfad des Titelbilds).
 */
function vorschau_karte_zeichnen(array $t): GdImage
{
    $schrift = fn(string $schnitt): string => dirname(__DIR__) . '/pdf/Cairo-' . $schnitt . '.ttf';
    $bild = imagecreatetruecolor(VORSCHAU_BREITE, VORSCHAU_HOEHE);
    $farbe = fn(string $name): int => (int)imagecolorallocate($bild, ...farbe_rgb($name));
    $breit = fn(string $text, string $schnitt, float $pt): int => ($k = imagettfbbox($pt, 0, $schrift($schnitt), vorschau_zeichen($text))) === false ? 0 : $k[2] - $k[0];
    imagefilledrectangle($bild, 0, 0, 719, VORSCHAU_HOEHE, $farbe('orange'));
    // Titelbild auf die Fläche rechts zuschneiden
    $hoehe = $t['datum'] !== '' ? 380 : VORSCHAU_HOEHE;
    $quelle = @imagecreatefromjpeg($t['bild']);
    if ($quelle === false) {
        throw new RuntimeException('Vorschaubild: Titelbild fehlt.');
    }
    $faktor = max(480 / imagesx($quelle), $hoehe / imagesy($quelle));
    [$qb, $qh] = [(int)(480 / $faktor), (int)($hoehe / $faktor)];
    imagecopyresampled($bild, $quelle, 720, 0, (int)((imagesx($quelle) - $qb) * ($t['datum'] !== '' ? 0.5 : 0.15)), (int)((imagesy($quelle) - $qh) * 0.3), 480, $hoehe, $qb, $qh);
    imagedestroy($quelle);
    // Titel: größte Schrift, bei der er in 600 × 370 px passt; getrennt nach Leerzeichen, Bindestrichen und Trennstellen
    preg_match_all('/[^\s\x{00AD}-]+[\s\x{00AD}-]*/u', trim($t['titel']), $m);
    for ($pt = 78.0; ; $pt -= 2) {
        $zeilen = [];
        $zeile = '';
        foreach ($m[0] as $teil) {
            $probe = str_replace("\u{AD}", '', $zeile) . $teil;
            if ($zeile !== '' && $breit(rtrim(str_replace("\u{AD}", '-', $probe)), 'Black', $pt) > 600) {
                $zeilen[] = rtrim(str_replace("\u{AD}", '-', $zeile));
                $zeile = $teil;
            } else {
                $zeile = $probe;
            }
        }
        $zeilen[] = rtrim(str_replace("\u{AD}", '', $zeile));
        $abstand = $pt * 1.36;
        if ($pt <= 24 || (count($zeilen) * $abstand <= 370 && max(array_map(fn($z) => $breit($z, 'Black', $pt), $zeilen)) <= 600)) {
            break;
        }
    }
    $tief = $farbe('blau-tief');
    vorschau_text($bild, 24, 60, 88, $tief, $schrift('Bold'), $t['zeile']);
    $y = 315 - count($zeilen) * $abstand / 2 + $abstand * 0.76;
    foreach ($zeilen as $z) {
        vorschau_text($bild, $pt, 60, (int)$y, $tief, $schrift('Black'), $z);
        $y += $abstand;
    }
    vorschau_text($bild, 21, 60, 566, $tief, $schrift('Bold'), $t['unten']);
    if ($t['datum'] !== '') {
        $blau = $farbe('blau');
        imagefilledrectangle($bild, 720, $hoehe, VORSCHAU_BREITE, VORSCHAU_HOEHE, $farbe('orange-30'));
        vorschau_text($bild, 72, 756, 522, $blau, $schrift('Black'), $t['datum']);
        vorschau_text($bild, 21, 756, 564, $blau, $schrift('Bold'), $t['wann']);
    }
    return $bild;
}

/**
 * Datei des Vorschaubilds der Veranstaltung im Kontext (unter /bild/) oder null.
 * Der Name enthält eine Prüfsumme der Texte und des Titelbilds: Ändern sie sich,
 * entsteht beim nächsten Aufruf ein neues Bild und das alte fällt weg.
 */
function vorschau_karte_datei(): ?string
{
    try {
        $w = start_werte();
        $tag = va('veranstaltung_datum');
        $t = [
            'zeile' => va('veranstaltung_auflage') !== '' ? va('veranstaltung_auflage') : vorschau_marke(),
            'titel' => html_entity_decode(strip_tags(start_titel_html($w['start_titel'])), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'unten' => MARKE_UNTERZEILE . (va_beitrag_text() === 'kostenlos' ? ', kostenlos' : ''),
            'datum' => $tag !== '' ? substr($tag, 8, 2) . '.' . substr($tag, 5, 2) . '.' : '',
            'wann' => $tag !== '' ? tag_lang($tag) . (va('veranstaltung_beginn') !== '' ? ', ' . va('veranstaltung_beginn') . ' Uhr' : '') : '',
        ];
        $foto = bildplatz_bild('titel')['name'];
        $vor = foto_ordner() . '/karte-' . va_id() . '-';
        $pfad = $vor . substr(hash('sha256', (string)json_encode([2, $t, $foto])), 0, 16) . '.jpg'; // 2: Stand der Gestaltung
        if (!is_file($pfad)) {
            $neu = $pfad . '.' . bin2hex(random_bytes(4));
            bild_schreiben(vorschau_karte_zeichnen($t + ['bild' => bildplatz_pfad('titel', 'gross', $foto)]), $neu, false);
            rename($neu, $pfad);
            foreach (glob($vor . '*.jpg') ?: [] as $alt) {
                if ($alt !== $pfad) {
                    @unlink($alt);
                }
            }
        }
        return basename($pfad);
    } catch (Throwable $ex) {
        error_log('Vorschaubild: ' . $ex->getMessage());
        return null; // dann das Standardbild
    }
}

/** Absolute Adresse des Vorschaubilds: Icon der Veranstaltung (E-79), sonst ihr gezeichnetes Bild (E-102), sonst das Standardbild. */
function vorschau_bild_url(bool $veranstaltung): string
{
    $eigen = $veranstaltung && vorschau_va_da() ? (va_icon_datei('vorschau') ?? vorschau_karte_datei()) : null;
    return url($eigen !== null ? '/bild/' . $eigen : MARKE_BILD_VORSCHAU);
}

/** Meta-Angaben für den Seitenkopf (nach <title>). */
function vorschau_kopf_html(array $v): string
{
    $m = fn(string $attr, string $name, string $wert) => '<meta ' . $attr . '="' . $name . '" content="' . e($wert) . '">';
    return $m('name', 'description', $v['beschreibung'])
        . ($v['kanonisch'] ? '<link rel="canonical" href="' . e($v['url']) . '">' : '')
        . $m('property', 'og:type', 'website')
        . $m('property', 'og:site_name', $v['marke'])
        . $m('property', 'og:locale', 'de_DE')
        . $m('property', 'og:url', $v['url'])
        . $m('property', 'og:title', $v['titel'])
        . $m('property', 'og:description', $v['beschreibung'])
        . $m('property', 'og:image', $v['bild'])
        . $m('property', 'og:image:type', str_ends_with(strtok($v['bild'], '?'), '.png') ? 'image/png' : 'image/jpeg')
        . $m('property', 'og:image:width', (string)VORSCHAU_BREITE)
        . $m('property', 'og:image:height', (string)VORSCHAU_HOEHE)
        . $m('property', 'og:image:alt', $v['marke'])
        . $m('name', 'twitter:card', 'summary_large_image')
        . $m('name', 'twitter:title', $v['titel'])
        . $m('name', 'twitter:description', $v['beschreibung'])
        . $m('name', 'twitter:image', $v['bild']);
}

/**
 * Strukturierte Daten schema.org „Event“ (JSON-LD) für die Startseite der
 * Veranstaltung (21c). Leer ohne Veranstaltung oder ohne Datum.
 */
function vorschau_event_json(): string
{
    if (!vorschau_va_da() || va('veranstaltung_datum') === '') {
        return '';
    }
    $zeit = fn(string $hm) => (new DateTimeImmutable(va('veranstaltung_datum') . ' ' . ($hm !== '' ? $hm : '00:00'), new DateTimeZone(ANZEIGE_ZEITZONE)))->format(DATE_ATOM);
    $abgeschlossen = va_abgeschlossen();
    $event = [
        '@context' => 'https://schema.org',
        '@type' => 'EducationEvent',
        'name' => vorschau_va_titel(),
        'description' => vorschau_va_beschreibung(),
        'startDate' => $zeit(va('veranstaltung_beginn')),
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'inLanguage' => 'de',
        'url' => vorschau_kanonisch(),
        'image' => [vorschau_bild_url(true)],
        'organizer' => ['@type' => 'Organization', 'name' => vorschau_marke(), 'url' => url('/')],
    ];
    if (va('veranstaltung_ende') !== '') {
        $event['endDate'] = $zeit(va('veranstaltung_ende'));
    }
    // Ort: Name aus „Ort“, Adresse gegliedert aus Straße, PLZ, Stadt (E-92; Land fest DE); ohne Adresse der Ort-Text
    $adr = va_adresse();
    $ortName = va('veranstaltung_ort') !== '' ? va('veranstaltung_ort') : va_adresse_text();
    if ($ortName !== '') {
        $event['location'] = ['@type' => 'Place', 'name' => $ortName, 'address' => $adr === null ? $ortName
            : ['@type' => 'PostalAddress', 'streetAddress' => $adr['strasse'], 'postalCode' => $adr['plz'], 'addressLocality' => $adr['stadt'], 'addressCountry' => 'DE']];
    }
    // Vortragende: Dozierende im veröffentlichten Programm, je Name einmal (E-91)
    $performer = vorschau_vortragende();
    if ($performer !== []) {
        $event['performer'] = array_map(fn($n) => ['@type' => 'Person', 'name' => $n], $performer);
    }
    // Anmeldung: Link und Zeitraum; Preis nur mit eingetragenem Teilnahmebeitrag (0 = kostenlos, E-91)
    if (!$abgeschlossen) {
        $event['offers'] = ['@type' => 'Offer', 'url' => url('/anmelden'), 'validFrom' => (new DateTimeImmutable(va('anmeldung_start') ?: 'now', new DateTimeZone('UTC')))->format(DATE_ATOM),
            'availability' => anm_zeitraum() === 'offen' ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut'];
        if (anm_zeitraum() === 'vorher') {
            $event['offers']['availability'] = 'https://schema.org/PreOrder';
        }
        if (va('veranstaltung_beitrag') !== '') {
            $event['offers']['price'] = va('veranstaltung_beitrag');
            $event['offers']['priceCurrency'] = 'EUR';
        }
    }
    $json = json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    return $json === false ? '' : '<script type="application/ld+json">' . $json . '</script>';
}

/** Namen der Dozierenden im veröffentlichten Programm der Veranstaltung im Kontext, je Name einmal, in Programmfolge (E-91). */
function vorschau_vortragende(): array
{
    $namen = [];
    foreach (programm_sortieren(programm_veroeffentlicht()['punkte'] ?? []) as $p) {
        foreach ([$p['dozenten'] ?? [], ...array_map(fn($t) => $t['dozenten'] ?? [], $p['termine'] ?? [])] as $liste) {
            foreach ($liste as $d) {
                $n = trim((string)($d['name'] ?? ''));
                if ($n !== '' && !in_array($n, $namen, true)) {
                    $namen[] = $n;
                }
            }
        }
    }
    return $namen;
}

/** Öffentliche Veranstaltungen (nicht Entwürfe) ohne Ort – Google zeigt sie nicht als Veranstaltung an (E-91). [id => „Titel (/kürzel)“] */
function vorschau_ohne_ort(): array
{
    $ohne = [];
    foreach (va_alle() as $v) {
        if ($v['status'] !== 'entwurf' && va_mit((int)$v['id'], fn() => va('veranstaltung_ort') . va_adresse_text()) === '') {
            $ohne[(int)$v['id']] = va_mit((int)$v['id'], fn() => vorschau_va_titel()) . ' (/' . $v['kuerzel'] . ')';
        }
    }
    return $ohne;
}

/** robots.txt (21c): mit erlaubtem Schalter die öffentlichen Seiten und die Sitemap, sonst alles gesperrt. */
function robots_text(): string
{
    if (!betrieb_suchmaschinen_erlaubt()) {
        return "User-agent: *\nDisallow: /\n";
    }
    return "User-agent: *\n"
        . implode('', array_map(fn($p) => 'Disallow: ' . $p . "\n", VORSCHAU_GESPERRT))
        . "Allow: /\n\nSitemap: " . url('/sitemap.xml') . "\n";
}

/** Adressen der Sitemap: öffentliche Seiten und die Startseiten der öffentlichen Veranstaltungen (nicht Entwürfe). */
function sitemap_adressen(): array
{
    $adressen = array_map(fn($p) => url($p), VORSCHAU_OEFFENTLICH);
    foreach (va_alle() as $v) {
        if ($v['status'] !== 'entwurf' && (int)$v['id'] !== va_aktuell_id()) {
            $adressen[] = url('/' . $v['kuerzel']);
        }
    }
    return $adressen;
}

/** sitemap.xml (21c); null, solange Suchmaschinen gesperrt sind. */
function sitemap_xml(): ?string
{
    if (!betrieb_suchmaschinen_erlaubt()) {
        return null;
    }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
        . implode('', array_map(fn($a) => '<url><loc>' . e($a) . "</loc></url>\n", sitemap_adressen()))
        . "</urlset>\n";
}
