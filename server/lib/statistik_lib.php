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

    [$von, $bis] = $verlauf === [] ? ['', ''] : stat_zeitraum($verlauf);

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
        'verlauf' => $verlauf, 'verlauf_von' => $von, 'verlauf_bis' => $bis, 'termine' => $termine, 'berufsgruppen' => $gruppen, 'institutionen' => $inst, 'essen' => team_essen_zahlen($bg),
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

/**
 * Zeitraum des Verlaufs als [erster, letzter Tag] (Ortszeit, Y-m-d): vom
 * Anmeldestart bis heute, nach Anmeldeschluss bis dahin. Anmeldungen davor
 * oder danach (z. B. vom Team eingetragen) erweitern ihn. Er beginnt
 * spätestens am Tag vor der ersten Anmeldung, damit die erste Stufe von null
 * aus steigt und nicht als volle Fläche erscheint.
 */
function stat_zeitraum(array $verlauf): array
{
    $erster = $verlauf[0]['tag'];
    $letzter = $verlauf[count($verlauf) - 1]['tag'];
    $start = va('anmeldung_start') !== '' ? zeit_lokal(va('anmeldung_start'), 'Y-m-d') : $erster;
    $davor = db_tag(db_ts($erster . ' 00:00:00') - 86400);
    return [min($start, $davor), max($letzter, min(zeit_lokal(db_jetzt(), 'Y-m-d'), zeit_lokal(anm_schluss_utc(), 'Y-m-d')))];
}

/**
 * Kumulierter Verlauf als Treppe (SVG, E-119): Jeder Kalendertag ist gleich
 * breit, die Linie steigt an Tagen mit neuen Anmeldungen (Tooltip). So ist
 * auch eine einzige Anmeldung als Stufe zu erkennen.
 */
function stat_verlauf(array $verlauf, string $von, string $bis): string
{
    if ($verlauf === []) {
        return '<p class="hinweis-leer">Noch keine bestätigten Anmeldungen.</p>';
    }
    $tagNr = fn(string $tag): int => intdiv(db_ts($tag . ' 00:00:00'), 86400);
    $tage = $tagNr($bis) - $tagNr($von) + 1;
    $summe = $verlauf[count($verlauf) - 1]['summe'];
    $x = fn(int $i) => round($i * 600 / $tage, 1);
    $y = fn(int $v) => round(150 - $v * 140 / $summe, 1);
    $hoehe = $y(0);
    $punkte = ['0,' . $hoehe];
    $felder = '';
    foreach ($verlauf as $v) {
        $i = $tagNr($v['tag']) - $tagNr($von);
        $punkte[] = $x($i) . ',' . $hoehe;
        $hoehe = $y($v['summe']);
        $punkte[] = $x($i) . ',' . $hoehe;
        $felder .= '<rect class="verlauf-tag" x="' . $x($i) . '" y="0" width="' . round(600 / $tage, 1) . '" height="150"><title>' . e(tag_text($v['tag']) . ': ' . $v['summe'] . ' (+' . $v['neu'] . ')') . '</title></rect>';
    }
    $punkte[] = '600,' . $hoehe;
    $ende = ($bis === zeit_lokal(db_jetzt(), 'Y-m-d') ? 'heute' : tag_text($bis)) . ': ' . $summe . ' gesamt';
    return '<svg class="verlauf-svg" viewBox="0 0 600 160" preserveAspectRatio="none" role="img" aria-label="Bestätigte Anmeldungen kumuliert seit ' . e(tag_text($von)) . ', ' . e($ende) . '">'
        . '<polygon class="verlauf-flaeche" points="' . implode(' ', $punkte) . ' 600,150"/>'
        . '<line x1="0" y1="150" x2="600" y2="150" class="verlauf-achse"/>'
        . '<polyline class="verlauf-linie" points="' . implode(' ', $punkte) . '"/>' . $felder
        . '</svg><div class="verlauf-skala mono"><span>' . e(tag_text($von)) . '</span><span>' . e($ende) . '</span></div>';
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

