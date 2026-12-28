<?php
declare(strict_types=1);

/*
 * Statistik und Export (AP-5, Mockup „Statistik“, E-49). Zahlen über
 * bestätigte Anmeldungen, wahlweise gefiltert nach Berufsgruppe.
 * CSV für Excel: Semikolon, UTF-8 mit BOM (Admin 2026-10-29).
 */

/** WHERE-Zusatz und Parameter für den Berufsgruppen-Filter. */
function stat_filter(string $bg, string $alias = 'a'): array
{
    // Immer nur die Veranstaltung des Kontexts (E-58)
    $va = " AND $alias.veranstaltung_id = " . va_id();
    return $bg === '' ? [$va, []] : [$va . " AND $alias.berufsgruppe = ?", [$bg]];
}

/** Alle Zahlen der Statistik-Seite. */
function stat_daten(string $bg = ''): array
{
    [$w, $p] = stat_filter($bg);
    // Je Anmeldung höchstens ein Platz beim Symposium (Termin 0): Der JOIN zählt niemanden doppelt
    $a = array_map(intval(...), db_zeile(
        "SELECT SUM(a.status = 'bestaetigt') AS bestaetigt, SUM(a.status = 'unbestaetigt') AS unbestaetigt,
                SUM(a.status = 'bestaetigt' AND s.status = 'fest') AS angemeldet, SUM(a.status = 'bestaetigt' AND s.status <> 'fest') AS warteliste,
                SUM(a.status = 'bestaetigt' AND a.konto_id IS NOT NULL) AS konten,
                SUM(a.status = 'bestaetigt' AND (a.newsletter = 1 OR a.nl_interessen <> '')) AS newsletter
         FROM anmeldung a LEFT JOIN platz s ON s.anmeldung_id = a.id AND s.termin_id = 0 WHERE 1 = 1" . $w, $p));
    $wl = db_zeile("SELECT COUNT(*) AS eintraege, COUNT(DISTINCT s.anmeldung_id) AS personen FROM platz s JOIN anmeldung a ON a.id = s.anmeldung_id WHERE s.status = 'warte' AND s.termin_id <> 0" . $w, $p);
    // Berufsgruppen und EFN immer über alle, auch mit Filter; eine Spalte je Gruppe der Liste
    $gruppenliste = va_liste('berufsgruppen');
    $erste = $gruppenliste[0] ?? '';
    $je = array_values(array_map(intval(...), db_zeile(
        'SELECT SUM(berufsgruppe = ?), SUM(berufsgruppe = ? AND efn IS NOT NULL)' . implode('', array_map(fn(int $i): string => ', SUM(berufsgruppe = ?) AS g' . $i, array_keys($gruppenliste)))
        . " FROM anmeldung WHERE veranstaltung_id = ? AND status = 'bestaetigt'", [$erste, $erste, ...$gruppenliste, va_id()])));
    [$aerzte, $mitEfn] = $je;
    $gruppen = array_combine($gruppenliste, array_slice($je, 2));

    // Verlauf: bestätigte Anmeldungen je Tag (Ortszeit), kumuliert
    $tage = [];
    foreach (db_zeilen("SELECT a.bestaetigt_am FROM anmeldung a WHERE a.status = 'bestaetigt' AND a.bestaetigt_am IS NOT NULL" . $w . ' ORDER BY a.bestaetigt_am', $p) as $r) {
        $tag = zeit_lokal($r['bestaetigt_am'], 'Y-m-d');
        $tage[$tag] = ($tage[$tag] ?? 0) + 1;
    }
    $verlauf = [];
    $summe = 0;
    foreach ($tage as $tag => $n) {
        $summe += $n;
        $verlauf[] = ['tag' => $tag, 'neu' => $n, 'summe' => $summe];
    }

    $termine = [];
    $gefiltert = $bg === '' ? [] : anm_termin_zahlen($bg);
    foreach (team_termine() as $t) {
        if ($t['id'] === 0) {
            continue;
        }
        // Mit Filter zählt nur die gewählte Berufsgruppe; frei ist, was für alle frei ist
        $gezaehlt = $bg === '' ? $t : ($gefiltert[$t['id']] ?? ['belegt' => 0, 'warte' => 0]);
        $termine[] = ['text' => $t['text'], 'kap' => (int)$t['kap'], 'belegt' => $gezaehlt['belegt'], 'frei' => max(0, (int)$t['kap'] - $t['belegt']), 'warte' => $gezaehlt['warte']];
    }
    $inst = [];
    foreach (db_zeilen("SELECT a.institution, COUNT(*) AS n FROM anmeldung a WHERE a.status = 'bestaetigt'" . $w . ' GROUP BY a.institution ORDER BY n DESC, a.institution LIMIT 15', $p) as $r) {
        $inst[$r['institution']] = (int)$r['n'];
    }
    return [
        'angemeldet' => $a['angemeldet'], 'unbestaetigt' => $a['unbestaetigt'], 'warteliste' => $a['warteliste'], 'kapazitaet' => anm_kapazitaet(0),
        'wl_eintraege' => (int)$wl['eintraege'], 'wl_personen' => (int)$wl['personen'], 'aerzte' => $aerzte, 'mit_efn' => $mitEfn,
        'bestaetigt' => $a['bestaetigt'], 'konten' => $a['konten'], 'newsletter' => $a['newsletter'],
        'verlauf' => $verlauf, 'termine' => $termine, 'berufsgruppen' => $gruppen, 'institutionen' => $inst, 'essen' => team_essen_zahlen($bg),
    ];
}

/** Prozent als Text („79 %“) oder „–“. */
function stat_prozent(int $teil, int $ganz): string
{
    return $ganz > 0 ? (string)round(100 * $teil / $ganz) . ' %' : '–';
}

/**
 * Waagrechte Balken als HTML mit SVG (eine Farbe, Zahl als Text daneben).
 * Ohne Inline-Stile: Breite als SVG-Attribut (CSP). $daten: [Beschriftung => Wert].
 */
function stat_balken(array $daten, string $titel): string
{
    $max = max(1, max($daten ?: [0]));
    $h = '<div class="balken-liste" role="list" aria-label="' . e($titel) . '">';
    foreach ($daten as $label => $wert) {
        $h .= '<div class="balken-zeile" role="listitem"><span class="balken-label">' . e((string)$label) . '</span>'
            . balken_html($wert, $max, ['titel' => $label . ': ' . $wert, 'ohne_grund' => true])
            . '<span class="balken-zahl mono">' . (int)$wert . '</span></div>';
    }
    return $h . '</div>';
}

/** Kumulierter Verlauf als Fläche (SVG), mit Punkten und Tooltip je Tag. */
function stat_verlauf(array $verlauf): string
{
    if ($verlauf === []) {
        return '<p class="hinweis-leer">Noch keine bestätigten Anmeldungen.</p>';
    }
    $n = count($verlauf);
    $max = max(1, $verlauf[$n - 1]['summe']);
    $x = fn(int $i) => $n === 1 ? 300.0 : round($i * 600 / ($n - 1), 1);
    $y = fn(int $v) => round(150 - $v * 140 / $max, 1);
    $punkte = [];
    foreach ($verlauf as $i => $v) {
        $punkte[] = $x($i) . ',' . $y($v['summe']);
    }
    $svg = '<svg class="verlauf-svg" viewBox="0 0 600 160" preserveAspectRatio="none" role="img" aria-label="Bestätigte Anmeldungen kumuliert, ' . $verlauf[$n - 1]['summe'] . ' am ' . e(tag_text($verlauf[$n - 1]['tag'])) . '">'
        . '<line x1="0" y1="150" x2="600" y2="150" class="verlauf-achse"/>'
        . '<polygon class="verlauf-flaeche" points="' . $x(0) . ',150 ' . implode(' ', $punkte) . ' ' . $x($n - 1) . ',150"/>'
        . '<polyline class="verlauf-linie" points="' . implode(' ', $punkte) . '"/>';
    foreach ($verlauf as $i => $v) {
        $svg .= '<circle class="verlauf-punkt" cx="' . $x($i) . '" cy="' . $y($v['summe']) . '" r="4"><title>' . e(tag_text($v['tag']) . ': ' . $v['summe'] . ' (+' . $v['neu'] . ')') . '</title></circle>';
    }
    return $svg . '</svg><div class="verlauf-skala mono"><span>' . e(tag_text($verlauf[0]['tag'])) . '</span><span>' . $max . ' gesamt</span><span>' . e(tag_text($verlauf[$n - 1]['tag'])) . '</span></div>';
}

/* ---- Export ---------------------------------------------------------------- */

const EXPORT_ARTEN = [
    'teilnehmende' => ['Teilnehmendenliste', 'Name, Berufsgruppe, Institution, Workshops, Essen'],
    'termine' => ['Listen je Workshop-Termin', 'alle Termine in einer Datei, sortiert nach Termin (einzeln unter „Workshops“)'],
    'wartelisten' => ['Wartelisten', 'je Termin in Reihenfolge'],
    'essen' => ['Essensliste', 'Namen je Essen'],
    'cme' => ['CME-Liste', 'Name und EFN der anwesenden ÄrztInnen (ohne „nicht erschienen“, AP-10)'],
    'statistik' => ['Statistik', 'alle Zahlen dieser Seite'],
    'newsletter' => ['Newsletter-Listen', 'nur bestätigte Einträge, je Liste mit Zeitpunkt und Fassung der Einwilligung (ohne Berufsgruppen-Filter)'],
];

