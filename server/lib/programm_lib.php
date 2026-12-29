<?php
declare(strict_types=1);

/*
 * Programm (AP-3 Schritt 3, E-39). Zwei Stände:
 *   - Arbeitsstand: Tabellen programmpunkt, workshop_termin, punkt_dozent, dozent.
 *     Das Team speichert hier, ohne dass sich die Startseite ändert.
 *   - Veröffentlichter Stand: eine JSON-Kopie in programm_stand; nur diese
 *     zeigt die Startseite. „Veröffentlichen“ kopiert den Arbeitsstand dorthin,
 *     „Verwerfen“ stellt den Arbeitsstand aus der Kopie wieder her.
 * Status je Punkt: veröffentlicht (gleich), geändert (gespeichert, nicht
 * veröffentlicht), neu (noch nie veröffentlicht); dazu gelöschte Punkte.
 *
 * Typen: Vortrag (VT), Fallbesprechung (FB), Workshop (WS, mit Terminen und
 * Plätzen), Offene Station (ohne Anmeldung), Workshop-Block (Zeitfenster, sammelt
 * Termine und Stationen in seiner Zeit), Vortragsblock (Überschrift über Vorträge
 * und Fallbesprechungen nacheinander, Zeit ergibt sich aus ihnen, E-94), Pause/Info.
 */

const PROGRAMM_TYPEN = [
    'vortrag' => ['kurz' => 'VT', 'name' => 'Vortrag', 'zeit' => true],
    'fall' => ['kurz' => 'FB', 'name' => 'Fallbesprechung', 'zeit' => true],
    'workshop' => ['kurz' => 'WS', 'name' => 'Workshop', 'zeit' => false],
    'station' => ['kurz' => '', 'name' => 'Offene Station', 'zeit' => true],
    'block' => ['kurz' => '', 'name' => 'Workshop-Block (Zeitfenster)', 'zeit' => true],
    'vblock' => ['kurz' => '', 'name' => 'Vortragsblock (Überschrift)', 'zeit' => false],
    'pause' => ['kurz' => '', 'name' => 'Pause / Info', 'zeit' => true],
];
/** Typen, denen andere Punkte zugeordnet werden, mit den Typen, die hineinpassen (Vortragsblock: E-94). */
const PROGRAMM_BLOECKE = [
    'block' => ['vortrag', 'fall', 'workshop', 'station'],
    'vblock' => ['vortrag', 'fall'],
];
/** Höchstzahl Termine je Workshop und Plätze je Termin (technische Grenzen gegen Tippfehler). */
const PROGRAMM_MAX_TERMINE = 12;
const PROGRAMM_MAX_PLAETZE = 500;

/* ---- Lesen --------------------------------------------------------------- */

/** Ob es die Dozentin bzw. den Dozenten gibt. */
function dozent_da(int $id): bool
{
    return db_gibt_es('SELECT COUNT(*) FROM dozent WHERE id = ?', [$id]);
}

/** Veranstaltungen, in deren Programm (Arbeitsstand) die Person steht, auch nur bei einem Termin. */
function dozent_veranstaltungen(int $id): array
{
    return array_map('intval', array_column(db_zeilen(
        'SELECT p.veranstaltung_id AS va FROM punkt_dozent d JOIN programmpunkt p ON p.id = d.punkt_id WHERE d.dozent_id = ?
         UNION SELECT p.veranstaltung_id FROM termin_dozent d JOIN workshop_termin t ON t.id = d.termin_id JOIN programmpunkt p ON p.id = t.punkt_id WHERE d.dozent_id = ?', [$id, $id]), 'va'));
}

/** Programmpunkt eines Workshop-Termins (0 = gibt es nicht). */
function programm_punkt_von_termin(int $terminId): int
{
    return db_zahl('SELECT punkt_id FROM workshop_termin WHERE id = ?', [$terminId]);
}

/** Kürzel und Titel: „WS 01 Atemweg. Plan B.“ */
function programm_name(array $p): string
{
    return trim($p['kuerzel'] . ' ' . $p['titel']);
}

/** Typ eines Programmpunkts oder null. */
function programm_typ(int $punktId): ?string
{
    $t = db_wert('SELECT typ FROM programmpunkt WHERE id = ?', [$punktId]);
    return $t === null ? null : (string)$t;
}

/** Arbeitsstand: Liste der Punkte mit Terminen und Dozierenden (Speicherform für Vergleich und Kopie). */
function programm_arbeitsstand(): array
{
    $punkte = [];
    foreach (db_zeilen('SELECT * FROM programmpunkt WHERE veranstaltung_id = ? ORDER BY id', [va_id()]) as $z) {
        $punkte[(int)$z['id']] = [
            'id' => (int)$z['id'], 'typ' => $z['typ'], 'kuerzel' => $z['kuerzel'], 'titel' => $z['titel'],
            'untertitel' => $z['untertitel'], 'beschreibung' => $z['beschreibung'], 'ort' => $z['ort'],
            'beginn' => hm($z['beginn']), 'ende' => hm($z['ende']), 'bring' => $z['bring'], 'notiz' => $z['notiz'],
            'termine' => [], 'dozenten' => [],
        ];
        // Nur wenn gesetzt: ältere veröffentlichte Stände bleiben so unverändert (gleicher Hash)
        if ($z['block_id'] !== null) {
            $punkte[(int)$z['id']]['block_id'] = (int)$z['block_id'];
        }
    }
    foreach (db_zeilen('SELECT t.* FROM workshop_termin t JOIN programmpunkt p ON p.id = t.punkt_id WHERE p.veranstaltung_id = ? ORDER BY t.beginn, t.id', [va_id()]) as $t) {
        if (isset($punkte[(int)$t['punkt_id']])) {
            $punkte[(int)$t['punkt_id']]['termine'][] = ['id' => (int)$t['id'], 'beginn' => hm($t['beginn']), 'ende' => hm($t['ende']), 'plaetze' => (int)$t['plaetze']];
        }
    }
    // Abweichende Dozierende je Termin (Rückmeldung 2026-10-30); Schlüssel nur wenn gesetzt (gleicher Hash wie vorher)
    $jeTermin = [];
    foreach (db_zeilen('SELECT td.termin_id, d.id, d.name, d.funktion, d.kurzbio, d.foto FROM termin_dozent td JOIN dozent d ON d.id = td.dozent_id ORDER BY td.pos, d.name') as $d) {
        $jeTermin[(int)$d['termin_id']][] = ['id' => (int)$d['id'], 'name' => $d['name'], 'funktion' => $d['funktion'], 'kurzbio' => $d['kurzbio'], 'foto' => $d['foto']];
    }
    if ($jeTermin !== []) {
        foreach ($punkte as &$p) {
            foreach ($p['termine'] as &$t) {
                if (isset($jeTermin[$t['id']])) {
                    $t['dozenten'] = $jeTermin[$t['id']];
                }
            }
            unset($t);
        }
        unset($p);
    }
    foreach (db_zeilen('SELECT pd.punkt_id, d.id, d.name, d.funktion, d.kurzbio, d.foto FROM punkt_dozent pd JOIN dozent d ON d.id = pd.dozent_id ORDER BY pd.pos, d.name') as $d) {
        if (isset($punkte[(int)$d['punkt_id']])) {
            $punkte[(int)$d['punkt_id']]['dozenten'][] = ['id' => (int)$d['id'], 'name' => $d['name'], 'funktion' => $d['funktion'], 'kurzbio' => $d['kurzbio'], 'foto' => $d['foto']];
        }
    }
    return programm_vblock_zeiten(array_values($punkte));
}

/** Beginn und Ende jedes Vortragsblocks aus seinen Vorträgen (E-94): erster Beginn bis letztes Ende, leer ohne Vortrag mit Uhrzeit. */
function programm_vblock_zeiten(array $punkte): array
{
    $zeiten = [];
    foreach ($punkte as $p) {
        if (isset($p['block_id']) && $p['beginn'] !== '' && in_array($p['typ'], PROGRAMM_BLOECKE['vblock'], true)) {
            $z = $zeiten[$p['block_id']] ?? [$p['beginn'], $p['ende']];
            $zeiten[$p['block_id']] = [min($z[0], $p['beginn']), max($z[1], $p['ende'])];
        }
    }
    foreach ($punkte as &$p) {
        if ($p['typ'] === 'vblock') {
            [$p['beginn'], $p['ende']] = $zeiten[$p['id']] ?? ['', ''];
        }
    }
    unset($p);
    return $punkte;
}

/**
 * Veröffentlichter Stand: ['punkte' => [...], 'am' => UTC] oder null. Je Anfrage
 * gemerkt (AP-30, C-4); va_stand_weg() vergisst ihn mit den Einstellungen.
 */
function programm_veroeffentlicht(): ?array
{
    $alle = ctx('programm_stand') ?? [];
    $va = va_id();
    if (!array_key_exists($va, $alle)) {
        $z = db_zeile('SELECT daten, veroeffentlicht_am FROM programm_stand WHERE id = ?', [$va]);
        $d = $z !== null ? json_decode($z['daten'], true) : null;
        $alle[$va] = is_array($d) ? ['punkte' => $d, 'am' => $z['veroeffentlicht_am']] : null;
        ctx_setzen('programm_stand', $alle);
    }
    return $alle[$va];
}

function programm_punkt_hash(array $p): string
{
    return hash('sha256', json_encode($p, JSON_UNESCAPED_UNICODE));
}

/**
 * Vergleich Arbeitsstand ↔ veröffentlicht.
 * ['status' => [id => 'veroeffentlicht'|'geaendert'|'neu'], 'geloescht' => [punkt…], 'offen' => bool]
 */
function programm_status(?array $arbeit = null, ?array $pub = null): array
{
    $arbeit ??= programm_arbeitsstand();
    $pub ??= programm_veroeffentlicht();
    $alt = [];
    foreach ($pub['punkte'] ?? [] as $p) {
        $alt[$p['id']] = $p;
    }
    $status = [];
    foreach ($arbeit as $p) {
        $status[$p['id']] = !isset($alt[$p['id']]) ? 'neu' : (programm_punkt_hash($alt[$p['id']]) === programm_punkt_hash($p) ? 'veroeffentlicht' : 'geaendert');
        unset($alt[$p['id']]);
    }
    $geloescht = array_values($alt);
    $offen = $geloescht !== [] || in_array('neu', $status, true) || in_array('geaendert', $status, true);
    return ['status' => $status, 'geloescht' => $geloescht, 'offen' => $offen];
}

/**
 * Was noch nicht veröffentlicht ist, mit Grund (E-111):
 * 'punkte'   Namen der Punkte, die selbst neu, geändert oder gelöscht sind (auch andere Dozierende),
 * 'personen' [['id', 'name', 'punkte' => [Kürzel…]]] Dozierende mit neuen Angaben (Name, Funktion, Kurzbio, Foto),
 * 'zurueck'  Namen aller, deren Angaben „Verwerfen“ zurücksetzt – auch wenn sie im Arbeitsstand nirgends mehr stehen.
 */
function programm_entwurf(array $arbeit, ?array $pub, array $st): array
{
    $alt = [];
    foreach ($pub['punkte'] ?? [] as $p) {
        $alt[$p['id']] = $p;
    }
    $angaben = fn(array $d): array => [$d['name'], $d['funktion'], (string)$d['kurzbio'], (string)$d['foto']];
    $personen = fn(array $p): array => array_column(array_merge($p['dozenten'], ...array_map(fn($t) => $t['dozenten'] ?? [], $p['termine'])), null, 'id');
    // Punkt ohne die Angaben zu Personen: nur, wer dabei ist
    $ohne = function (array $p): array {
        $p['dozenten'] = array_column($p['dozenten'], 'id');
        foreach ($p['termine'] as &$t) {
            if (isset($t['dozenten'])) {
                $t['dozenten'] = array_column($t['dozenten'], 'id');
            }
        }
        unset($t);
        return $p;
    };
    $vorher = [];
    foreach ($alt as $p) {
        $vorher += $personen($p);
    }
    $r = ['punkte' => [], 'personen' => [], 'zurueck' => []];
    foreach ($arbeit as $p) {
        if ($st['status'][$p['id']] !== 'veroeffentlicht' && (!isset($alt[$p['id']]) || programm_punkt_hash($ohne($alt[$p['id']])) !== programm_punkt_hash($ohne($p)))) {
            $r['punkte'][] = programm_name($p);
        }
        foreach ($personen($p) as $id => $d) {
            if (isset($vorher[$id]) && $angaben($vorher[$id]) !== $angaben($d)) {
                $r['personen'][$id] ??= ['id' => (int)$id, 'name' => $d['name'], 'punkte' => []];
                $r['personen'][$id]['punkte'][] = $p['kuerzel'] !== '' ? $p['kuerzel'] : $p['titel'];
            }
        }
    }
    foreach ($st['geloescht'] as $p) {
        $r['punkte'][] = programm_name($p) . ' (gelöscht)';
    }
    $r['personen'] = array_values($r['personen']);
    foreach ($vorher === [] ? [] : db_zeilen('SELECT id, name, funktion, kurzbio, foto FROM dozent ORDER BY name') as $d) {
        if (isset($vorher[(int)$d['id']]) && $angaben($vorher[(int)$d['id']]) !== $angaben($d)) {
            $r['zurueck'][] = $d['name'];
        }
    }
    return $r;
}

/**
 * Band „Gespeichert, aber nicht veröffentlicht“ mit Grund und Knöpfen, auf „Programm“ und
 * „Dozierende“ (E-111); '' ohne offene Änderungen. $von = 'dozierende': danach dorthin zurück.
 */
function programm_entwurf_html(array $arbeit, ?array $pub, array $st, string $von = ''): string
{
    if (!$st['offen']) {
        return '';
    }
    $e = programm_entwurf($arbeit, $pub, $st);
    $n = count($e['punkte']);
    $text = $n > 0 ? ' ' . $n . ($n === 1 ? ' Programmpunkt ist' : ' Programmpunkte sind') . ' geändert: ' . implode(', ', $e['punkte']) . '.' : '';
    if ($e['personen'] !== []) {
        $text .= ' Angaben zu Dozierenden sind geändert: ' . implode(', ', array_map(fn($d) => $d['name'] . ' (' . implode(', ', $d['punkte']) . ')', $e['personen'])) . '.';
    }
    $mit = $von !== '' ? ['von' => $von] : [];
    $zeiten = programm_neue_zeiten($arbeit);
    $h = '<div class="entwurf-banner" role="status"><span><strong>Gespeichert, aber nicht veröffentlicht.</strong>' . e($text) . ' Die Startseite zeigt noch den alten Stand.</span><span class="eb-knoepfe">'
        . knopf_link('/team/programm/vorschau', 'Vorschau', 'zweit');
    if ($pub !== null) {
        $h .= bestaetigung_html('Verwerfen', 'Alle Änderungen am Programm seit dem letzten Veröffentlichen gehen verloren.', 'Ja, verwerfen', ['aktion' => 'verwerfen'] + $mit,
            ['ziel' => '/team/programm', 'titel' => 'Änderungen verwerfen?', 'knopfklasse' => 'zweit',
             'inhalt_html' => $e['zurueck'] === [] ? '' : '<p><strong>Auch neue Angaben zu Dozierenden gehen verloren</strong> (Name, Funktion, Kurzbio, Foto): ' . e(implode(', ', $e['zurueck'])) . '.</p>']);
    }
    if ($zeiten['personen'] === []) {
        return $h . aktion_knopf('/team/programm', 'veroeffentlichen', $mit, 'Jetzt veröffentlichen', 'haupt') . '</span></div>';
    }
    // Neue Uhrzeiten gebuchter Workshops: vorher zeigen, wen das betrifft (E-99)
    $doppelt = array_filter($zeiten['personen'], fn($p) => $p['ueberschneidung'] !== []);
    $nBetroffen = count($zeiten['personen']);
    return $h . bestaetigung_html('Jetzt veröffentlichen', '', 'Ja, veröffentlichen', ['aktion' => 'veroeffentlichen', 'zeiten' => $zeiten['kennung']] + $mit,
        ['ziel' => '/team/programm', 'art' => 'bestaetigen', 'titel' => 'Neue Uhrzeiten veröffentlichen?', 'knopfklasse' => 'haupt',
         'inhalt_html' => '<p>' . ($nBetroffen === 1 ? 'Eine angemeldete Person ist' : $nBetroffen . ' Angemeldete sind') . ' betroffen:</p><ul class="tausch">'
            . implode('', array_map(fn($t) => '<li>' . e($t['name'] . ': ' . $t['neu'] . ' statt ' . $t['alt'] . ' (' . ($t['personen'] === 1 ? '1 Person' : $t['personen'] . ' Personen') . ')') . '</li>', $zeiten['termine'])) . '</ul>'
            . ($doppelt === [] ? '<p>Bei niemandem überschneiden sich dadurch Workshops.</p>' : '<p><strong>Bei ' . (count($doppelt) === 1 ? 'einer Person' : count($doppelt) . ' Personen') . ' überschneiden sich dadurch Workshops:</strong></p><ul class="tausch">'
                . implode('', array_map(fn($p) => '<li><span><a href="/team/personen?a=' . $p['id'] . '">' . e($p['name']) . '</a>: ' . e(implode('; ', $p['ueberschneidung'])) . '</span></li>', $doppelt)) . '</ul>')
            . feld('mail', 'Mail mit der neuen Uhrzeit an die Betroffenen', ['typ' => 'haken', 'wert' => true])]) . '</span></div>';
}

/** Beginn eines Punkts für die Sortierung (Workshop: frühester Termin); '' = ohne Uhrzeit. */
function programm_beginn(array $p): string
{
    if ($p['typ'] === 'workshop') {
        $b = array_column($p['termine'], 'beginn');
        sort($b);
        return $b[0] ?? '';
    }
    return $p['beginn'];
}

function programm_sortieren(array $punkte): array
{
    usort($punkte, function (array $a, array $b): int {
        $x = programm_beginn($a);
        $y = programm_beginn($b);
        if ($x === '' || $y === '') {
            return [$x !== '', $a['id']] <=> [$y !== '', $b['id']];
        }
        // Blöcke vor ihren Inhalten, sonst nach Beginn, dann nach id
        return [$x, isset(PROGRAMM_BLOECKE[$a['typ']]) ? 0 : 1, $a['id']] <=> [$y, isset(PROGRAMM_BLOECKE[$b['typ']]) ? 0 : 1, $b['id']];
    });
    return $punkte;
}

/**
 * Gliederung für Plan und Startseite: Liste von Einträgen
 *   ['art' => 'punkt', 'punkt' => p]               Vortrag, Fall, Pause, Station/Workshop außerhalb von Blöcken
 *   ['art' => 'block', 'punkt' => p, 'kinder' => [['art' => 'termin'|'punkt', 'punkt' => p, 'termin' => t|null]]]
 *   (art 'punkt' im Block: Station, Vortrag oder Fallbesprechung; Vortragsblock: ebenfalls art 'block', punkt.typ 'vblock')
 * Ein Workshop-Termin oder eine Station gehört zum ersten Block, in dessen Zeit er ganz liegt.
 */
function programm_gliederung(array $punkte): array
{
    $punkte = programm_sortieren($punkte);
    $bloecke = array_values(array_filter($punkte, fn($p) => $p['typ'] === 'block' && $p['beginn'] !== '' && $p['ende'] !== ''));
    $blockTyp = array_column(array_filter($punkte, fn($p) => isset(PROGRAMM_BLOECKE[$p['typ']])), 'typ', 'id');
    // Ausdrücklich zugeordnet (Rückmeldung 2026-10-30) geht vor der Uhrzeit
    $zugeordnet = fn(array $p): ?int => isset($p['block_id'], $blockTyp[$p['block_id']]) && in_array($p['typ'], PROGRAMM_BLOECKE[$blockTyp[$p['block_id']]], true) ? (int)$p['block_id'] : null;
    $imBlock = function (string $von, string $bis) use ($bloecke): ?int {
        foreach ($bloecke as $b) {
            if ($von >= $b['beginn'] && $bis <= $b['ende']) {
                return $b['id'];
            }
        }
        return null;
    };
    $kinder = [];
    $aussen = [];
    foreach ($punkte as $p) {
        if ($p['typ'] === 'workshop') {
            $zb = $zugeordnet($p);
            if ($zb !== null && $p['termine'] === []) {
                $kinder[$zb][] = ['art' => 'punkt', 'punkt' => $p, 'termin' => null];
                continue;
            }
            foreach ($p['termine'] as $t) {
                $b = $zb ?? $imBlock($t['beginn'], $t['ende']);
                if ($b !== null) {
                    $kinder[$b][] = ['art' => 'termin', 'punkt' => $p, 'termin' => $t];
                } else {
                    $aussen[] = ['art' => 'termin', 'punkt' => $p, 'termin' => $t];
                }
            }
            if ($p['termine'] === []) {
                $aussen[] = ['art' => 'punkt', 'punkt' => $p];
            }
        } elseif ($p['typ'] === 'station' && (($b = $zugeordnet($p)) !== null || ($p['beginn'] !== '' && ($b = $imBlock($p['beginn'], $p['ende'])) !== null))) {
            $kinder[$b][] = ['art' => 'punkt', 'punkt' => $p, 'termin' => null];
        } elseif (in_array($p['typ'], ['vortrag', 'fall'], true) && ($b = $zugeordnet($p)) !== null) {
            // Vorträge und Fallbesprechungen nur ausdrücklich zugeordnet, nicht über die Uhrzeit
            $kinder[$b][] = ['art' => 'punkt', 'punkt' => $p, 'termin' => null];
        }
    }
    $liste = [];
    foreach ($punkte as $p) {
        if (isset(PROGRAMM_BLOECKE[$p['typ']])) {
            $k = $kinder[$p['id']] ?? [];
            usort($k, fn($a, $b) => [($a['termin']['beginn'] ?? $a['punkt']['beginn']), $a['art'] === 'punkt' ? 1 : 0] <=> [($b['termin']['beginn'] ?? $b['punkt']['beginn']), $b['art'] === 'punkt' ? 1 : 0]);
            $liste[] = ['art' => 'block', 'punkt' => $p, 'kinder' => $k, 'beginn' => $p['beginn']];
        } elseif ($p['typ'] === 'station') {
            if ($zugeordnet($p) === null && ($p['beginn'] === '' || $imBlock($p['beginn'], $p['ende']) === null)) {
                $liste[] = ['art' => 'punkt', 'punkt' => $p, 'beginn' => $p['beginn']];
            }
        } elseif (in_array($p['typ'], ['vortrag', 'fall'], true) && $zugeordnet($p) !== null) {
            continue;
        } elseif ($p['typ'] !== 'workshop') {
            $liste[] = ['art' => 'punkt', 'punkt' => $p, 'beginn' => $p['beginn']];
        }
    }
    foreach ($aussen as $a) {
        $liste[] = $a + ['beginn' => $a['termin']['beginn'] ?? ''];
    }
    // Beginn, dann das frühere Ende, dann der Titel (E-106); ohne Uhrzeit oben
    $rang = fn(array $g): array => [$g['beginn'] !== '', $g['beginn'], $g['termin']['ende'] ?? $g['punkt']['ende'], mb_strtolower($g['punkt']['titel'])];
    usort($liste, fn($a, $b) => $rang($a) <=> $rang($b));
    return $liste;
}

/** Kapitel eines Eintrags der Gliederung: 'vortrag', 'workshop', 'station' oder 'pause' (ohne Band). */
function programm_kapitel_art(array $g): string
{
    $typ = $g['punkt']['typ'];
    if ($typ === 'block') {
        $typen = array_unique(array_map(fn($k) => $k['punkt']['typ'], $g['kinder']));
        if ($typen === [] || in_array('workshop', $typen, true)) {
            return 'workshop';
        }
        return in_array('station', $typen, true) ? 'station' : 'vortrag';
    }
    return ['vblock' => 'vortrag', 'fall' => 'vortrag'][$typ] ?? $typ;
}

/**
 * Kapitel der Programm-Anzeige (E-106) aus programm_gliederung(): Vorträge, die
 * aufeinander folgen, bilden eines (Pausen dazwischen gehören dazu), jeder
 * Workshop-Block ist eines, Workshops und Stationen ohne Block je eines. Pausen
 * davor und danach stehen ohne Band.
 * Gibt [['art', 'titel', 'zeile', 'ort' => gemeinsamer Ort oder '', 'eintraege' => [g…]], …].
 */
function programm_kapitel(array $gliederung): array
{
    // Workshops ohne Termin stehen nicht im Programm
    $gliederung = array_values(array_filter($gliederung, fn($g) => $g['art'] !== 'punkt' || $g['punkt']['typ'] !== 'workshop'));
    $gruppen = [];
    foreach ($gliederung as $i => $g) {
        $art = programm_kapitel_art($g);
        $letzte = count($gruppen) - 1;
        if ($art === 'pause' && ($gruppen[$letzte]['art'] ?? '') === 'vortrag') {
            // Nur zwischen zwei Vorträgen gehört die Pause ins Kapitel
            $danach = array_filter(array_slice($gliederung, $i + 1), fn($x) => $x['punkt']['typ'] !== 'pause');
            $naechster = reset($danach);
            if ($naechster !== false && $naechster['punkt']['typ'] !== 'block' && programm_kapitel_art($naechster) === 'vortrag') {
                $art = 'vortrag';
            }
        }
        $eigen = $g['punkt']['typ'] === 'block';
        if (!$eigen && $letzte >= 0 && $gruppen[$letzte]['art'] === $art && !$gruppen[$letzte]['eigen']) {
            $gruppen[$letzte]['eintraege'][] = $g;
        } else {
            $gruppen[] = ['art' => $art, 'eigen' => $eigen, 'eintraege' => [$g]];
        }
    }
    return array_map(function (array $k): array {
        // Vorträge einzeln, auch die in einem Vortragsblock
        $punkte = [];
        foreach ($k['eintraege'] as $g) {
            $punkte = array_merge($punkte, $g['punkt']['typ'] === 'vblock' ? array_column($g['kinder'], 'punkt') : [$g['punkt']]);
        }
        $ohnePause = array_values(array_filter($punkte, fn($p) => $p['typ'] !== 'pause'));
        $orte = array_unique(array_column($ohnePause, 'ort'));
        $ort = $k['art'] === 'vortrag' && !$k['eigen'] && count($ohnePause) > 1 && count($orte) === 1 ? (string)reset($orte) : '';
        return [
            'art' => $k['art'],
            'titel' => $k['eigen'] ? $k['eintraege'][0]['punkt']['titel'] : ['vortrag' => 'Vorträge', 'workshop' => 'Workshops', 'station' => 'Offene Stationen'][$k['art']] ?? '',
            'zeile' => match ($k['art']) {
                'vortrag' => $ort !== '' ? 'Ort: ' . $ort : '',
                'workshop' => va_abgeschlossen() ? ($k['eigen'] ? 'Workshops' : '') : ($k['eigen'] ? 'Workshops mit Anmeldung' : 'Mit Anmeldung'),
                'station' => $k['eigen'] ? 'Offene Stationen, ohne Anmeldung' : 'Ohne Anmeldung',
                default => '',
            },
            'ort' => $ort,
            'eintraege' => $k['eintraege'],
        ];
    }, $gruppen);
}

/** Vergebene Plätze eines Termins (feste Plätze und offene Nachrück-Angebote, AP-4). */
function termin_belegt(int $terminId): int
{
    return $terminId > 0 ? anm_belegt($terminId) : 0;
}

/** Vorschlag für das nächste freie Kürzel eines Typs (z. B. „VT 03“). */
function kuerzel_vorschlag(string $typ): string
{
    $kurz = PROGRAMM_TYPEN[$typ]['kurz'] ?? '';
    if ($kurz === '') {
        return '';
    }
    $hoechste = 0;
    foreach (db_zeilen('SELECT kuerzel FROM programmpunkt WHERE typ = ? AND veranstaltung_id = ?', [$typ, va_id()]) as $z) {
        if (preg_match('/(\d+)\s*$/', $z['kuerzel'], $m) === 1) {
            $hoechste = max($hoechste, (int)$m[1]);
        }
    }
    return sprintf('%s %02d', $kurz, $hoechste + 1);
}

/* ---- Prüfen und Speichern ------------------------------------------------ */

/**
 * Formulareingaben eines Punkts prüfen.
 * Gibt ['werte' => [...], 'termine' => [[id|null, beginn, ende, plaetze]], 'dozenten' => [ids], 'fehler' => [feld => text]] zurück.
 */
function programm_punkt_pruefen(array $e, ?int $id = null): array
{
    $f = [];
    $typ = (string)($e['typ'] ?? '');
    if (!isset(PROGRAMM_TYPEN[$typ])) {
        $f['typ'] = 'Bitte einen Typ wählen.';
        $typ = 'pause';
    }
    $text = fn(string $k, int $max) => mb_substr(trim(preg_replace('/[ \t]+/u', ' ', str_replace("\r", '', (string)($e[$k] ?? ''))) ?? ''), 0, $max + 1);
    $w = [
        'typ' => $typ,
        'kuerzel' => $text('kuerzel', 12),
        'titel' => $text('titel', 160),
        'untertitel' => $text('untertitel', 200),
        'beschreibung' => html_bereinigen((string)($e['beschreibung'] ?? ''), 'block', true),
        'ort' => $text('ort', 120),
        'bring' => $text('bring', 160),
        'notiz' => $text('notiz', 300),
        'beginn' => trim((string)($e['beginn'] ?? '')),
        'ende' => trim((string)($e['ende'] ?? '')),
        'block_id' => (int)($e['block_id'] ?? 0) ?: null,
    ];
    // Zuordnung nur für Inhalte (PROGRAMM_BLOECKE), nur zu einem vorhandenen Block
    $blockTyp = in_array($typ, PROGRAMM_IM_BLOCK, true) && $w['block_id'] !== null ? programm_block_typ($w['block_id']) : null;
    if ($blockTyp === null) {
        $w['block_id'] = null;
    } elseif (!in_array($typ, PROGRAMM_BLOECKE[$blockTyp], true)) {
        $f['block_id'] = 'In einen Vortragsblock passen nur Vorträge und Fallbesprechungen.';
    }
    foreach (['kuerzel' => 12, 'titel' => 160, 'untertitel' => 200, 'beschreibung' => 4000, 'ort' => 120, 'bring' => 160, 'notiz' => 300] as $k => $max) {
        // Beschreibung: Länge des sichtbaren Texts (gespeichert als HTML aus dem Editor, E-54)
        if (mb_strlen($k === 'beschreibung' ? editor_text($w[$k]) : $w[$k]) > $max) {
            $f[$k] = "Höchstens $max Zeichen.";
        }
    }
    if ($w['titel'] === '') {
        $f['titel'] = 'Bitte einen Titel angeben.';
    }
    // Felder, die der Typ nicht hat, leeren
    if (!in_array($typ, ['vortrag', 'fall', 'workshop'], true)) {
        $w['kuerzel'] = '';
        $w['untertitel'] = $typ === 'vblock' ? $w['untertitel'] : '';
    }
    if ($typ !== 'workshop') {
        $w['bring'] = '';
        $w['notiz'] = '';
    }
    if (isset(PROGRAMM_BLOECKE[$typ])) {
        $w['beschreibung'] = '';
        $w['ort'] = '';
    }
    // Zeiten (Workshop: nur Termine; Vortragsblock: aus seinen Vorträgen)
    if (in_array($typ, ['workshop', 'vblock'], true)) {
        $w['beginn'] = '';
        $w['ende'] = '';
    } else {
        foreach (['beginn', 'ende'] as $k) {
            if ($w[$k] !== '' && !programm_zeit_ok($w[$k])) {
                $f[$k] = 'Bitte eine Uhrzeit wie 18:30 angeben.';
            }
        }
        if (!isset($f['beginn']) && !isset($f['ende'])) {
            if (($w['beginn'] === '') !== ($w['ende'] === '')) {
                $f[$w['beginn'] === '' ? 'beginn' : 'ende'] = 'Beginn und Ende gehören zusammen (oder beide leer lassen und den Punkt im Plan an seine Stelle ziehen).';
            } elseif ($w['beginn'] !== '' && $w['ende'] <= $w['beginn']) {
                $f['ende'] = 'Das Ende muss nach dem Beginn liegen.';
            }
        }
    }
    $gibt = db_ids('SELECT id FROM dozent');
    [$termine, $fehler] = $typ === 'workshop' ? programm_termine_pruefen($e, $gibt) : [[], ''];
    if ($fehler !== '') {
        $f['termine'] = $fehler;
    }
    // Speichern löscht Termine, die im Formular fehlen (leere Zeile, anderer Typ, alte Seite): nicht mit vergebenen Plätzen (AP-30)
    foreach (programm_belegte_termine($id, array_column($termine, 'id')) as $t) {
        $f[$typ === 'workshop' ? 'termine' : 'typ'] ??= 'Der Termin ' . $t['beginn'] . '–' . $t['ende'] . ' hat ' . $t['belegt'] . ' vergebene ' . ($t['belegt'] === 1 ? 'Platz' : 'Plätze')
            . ' und lässt sich nicht entfernen – zuerst die Personen umbuchen.';
    }
    $dozenten = in_array($typ, ['vortrag', 'fall', 'workshop', 'station'], true) ? programm_dozenten_wahl($e['dozenten'] ?? [], $gibt) : [];
    return ['werte' => $w, 'termine' => $termine, 'dozenten' => $dozenten, 'fehler' => $f];
}

/** Uhrzeit HH:MM? */
function programm_zeit_ok(string $zeit): bool
{
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $zeit) === 1;
}

/** Gewählte Dozierende: nur vorhandene ($gibt), jede einmal, in der Reihenfolge der Auswahl. */
function programm_dozenten_wahl(mixed $wahl, array $gibt): array
{
    $liste = [];
    foreach ((array)$wahl as $d) {
        if (in_array((int)$d, $gibt, true) && !in_array((int)$d, $liste, true)) {
            $liste[] = (int)$d;
        }
    }
    return $liste;
}

/** Termine eines Workshops aus dem Formular: [Termine, Fehlertext oder '']; bei mehreren Fehlern der letzte. */
function programm_termine_pruefen(array $e, array $gibt): array
{
    $termine = [];
    $fehler = '';
    foreach ((array)($e['t_beginn'] ?? []) as $i => $von) {
        $von = trim((string)$von);
        $bis = trim((string)(($e['t_ende'] ?? [])[$i] ?? ''));
        $pl = trim((string)(($e['t_plaetze'] ?? [])[$i] ?? ''));
        $tid = (int)(($e['t_id'] ?? [])[$i] ?? 0);
        if (!empty(($e['t_weg'] ?? [])[$i]) || ($von === '' && $bis === '' && $pl === '')) {
            continue;
        }
        // Dozierende je Termin: Zeilen-Schlüssel statt Position (Zeilen lassen sich entfernen)
        $schluessel = (string)(($e['t_key'] ?? [])[$i] ?? '');
        $n = count($termine) + 1;
        if (!programm_zeit_ok($von) || !programm_zeit_ok($bis)) {
            $fehler = "Termin $n: bitte Beginn und Ende wie 20:00 angeben.";
        } elseif ($bis <= $von) {
            $fehler = "Termin $n: das Ende muss nach dem Beginn liegen.";
        } elseif (preg_match('/^\d{1,4}$/', $pl) !== 1 || (int)$pl < 1 || (int)$pl > PROGRAMM_MAX_PLAETZE) {
            $fehler = "Termin $n: Plätze als Zahl von 1 bis " . PROGRAMM_MAX_PLAETZE . '.';
        } elseif ($tid > 0 && (int)$pl < ($belegt = termin_belegt($tid))) {
            $fehler = "Termin $n: " . (int)$pl . ' Plätze, aber schon ' . $belegt . ' vergeben. Plätze können nicht unter die vergebenen gesenkt werden – zuerst Personen umbuchen.';
        }
        $termine[] = ['id' => $tid > 0 ? $tid : null, 'beginn' => $von, 'ende' => $bis, 'plaetze' => (int)$pl,
            'dozenten' => programm_dozenten_wahl(($e['t_doz'] ?? [])[$schluessel] ?? [], $gibt)];
    }
    return [$termine, count($termine) > PROGRAMM_MAX_TERMINE ? 'Höchstens ' . PROGRAMM_MAX_TERMINE . ' Termine je Workshop.' : $fehler];
}

/** Termine eines Punkts mit vergebenen Plätzen (fest oder angeboten), ohne die IDs in $ohne: mit 'beginn', 'ende' (HH:MM), 'plaetze', 'belegt'. */
function programm_belegte_termine(?int $id, array $ohne = []): array
{
    $liste = [];
    foreach ($id === null ? [] : db_zeilen('SELECT id, beginn, ende, plaetze FROM workshop_termin WHERE punkt_id = ? ORDER BY beginn, id', [$id]) as $t) {
        $belegt = termin_belegt((int)$t['id']);
        if ($belegt > 0 && !in_array((int)$t['id'], $ohne, true)) {
            $liste[] = ['id' => (int)$t['id'], 'beginn' => hm($t['beginn']), 'ende' => hm($t['ende']), 'plaetze' => (int)$t['plaetze'], 'belegt' => $belegt];
        }
    }
    return $liste;
}

/** Was sich einem Block zuordnen lässt; was in welchen passt, steht in PROGRAMM_BLOECKE. */
const PROGRAMM_IM_BLOCK = PROGRAMM_BLOECKE['block'];

/** Punkte nacheinander im Ablauf; offene Stationen und Workshop-Termine laufen parallel im Block. */
const PROGRAMM_HAUPTSPUR = ['vortrag', 'fall', 'pause', 'block', 'vblock'];

/**
 * Nach dem Einfügen (Ziehen zwischen zwei Punkte, Admin 2026-10-29): Punkte
 * der Hauptspur, die jetzt mit dem eingefügten überlappen, rücken nach hinten,
 * jeweils direkt an das Ende des vorigen, bis eine Lücke reicht. Dauer bleibt;
 * ein Block nimmt seine Termine und Stationen mit. Vorträge in einem
 * Vortragsblock gehören zur Hauptspur und rücken einzeln (E-94); $ohneBlock:
 * die eines verschobenen Vortragsblocks nicht. Gibt die Zahl zurück.
 */
function programm_nachruecken_kette(int $id, string $beginn, string $ende, ?int $durch, int $ohneBlock = 0): int
{
    $n = 0;
    $cursor = minuten($ende);
    $folgende = db_zeilen(
        "SELECT id, beginn, ende FROM programmpunkt WHERE veranstaltung_id = " . va_id() . " AND id <> ? AND beginn IS NOT NULL AND beginn >= ? AND (block_id IS NULL OR (block_id <> ? AND block_id IN (SELECT id FROM programmpunkt WHERE typ = 'vblock'))) AND typ IN ('" . implode("','", PROGRAMM_HAUPTSPUR) . "') ORDER BY beginn, id",
        [$id, $beginn . ':00', $ohneBlock]
    );
    foreach ($folgende as $f) {
        $b = minuten(hm($f['beginn']));
        if ($b >= $cursor) {
            break; // Lücke: ab hier passt der Ablauf wieder
        }
        $neu = programm_verschieben('punkt', (int)$f['id'], hm_aus_minuten($cursor), $durch);
        if ($neu === null) {
            break;
        }
        $cursor = minuten(substr($neu, -5));
        $n++;
    }
    return $n;
}

/** Hinweise ohne Sperre: Raum zur selben Zeit doppelt belegt. */
function programm_hinweise(array $punkte): array
{
    $belegung = [];
    foreach ($punkte as $p) {
        if ($p['ort'] === '' || isset(PROGRAMM_BLOECKE[$p['typ']]) || $p['typ'] === 'pause') {
            continue;
        }
        $zeiten = $p['typ'] === 'workshop' ? $p['termine'] : ($p['beginn'] !== '' ? [['beginn' => $p['beginn'], 'ende' => $p['ende']]] : []);
        foreach ($zeiten as $z) {
            $belegung[mb_strtolower($p['ort'])][] = ['p' => $p, 'von' => $z['beginn'], 'bis' => $z['ende']];
        }
    }
    $h = [];
    foreach ($belegung as $liste) {
        for ($i = 0; $i < count($liste); $i++) {
            for ($j = $i + 1; $j < count($liste); $j++) {
                $a = $liste[$i];
                $b = $liste[$j];
                if ($a['von'] < $b['bis'] && $b['von'] < $a['bis'] && $a['p']['id'] !== $b['p']['id']) {
                    $h[] = $a['p']['ort'] . ' ist ' . max($a['von'], $b['von']) . '–' . min($a['bis'], $b['bis']) . ' doppelt belegt: '
                        . programm_name($a['p']) . ' und ' . programm_name($b['p']) . '.';
                }
            }
        }
    }
    // Zugeordnet, aber zeitlich außerhalb des Blocks
    $bloecke = [];
    foreach ($punkte as $p) {
        if ($p['typ'] === 'block' && $p['beginn'] !== '') {
            $bloecke[$p['id']] = $p;
        }
    }
    foreach ($punkte as $p) {
        $b = isset($p['block_id']) ? ($bloecke[$p['block_id']] ?? null) : null;
        if ($b === null) {
            continue;
        }
        $zeiten = $p['typ'] === 'workshop' ? $p['termine'] : ($p['beginn'] !== '' ? [['beginn' => $p['beginn'], 'ende' => $p['ende']]] : []);
        foreach ($zeiten as $z) {
            if ($z['beginn'] < $b['beginn'] || $z['ende'] > $b['ende']) {
                $h[] = programm_name($p) . ' gehört zu „' . $b['titel'] . '“ (' . $b['beginn'] . '–' . $b['ende'] . '), liegt aber ' . $z['beginn'] . '–' . $z['ende'] . '.';
            }
        }
    }
    // Vortragsblock (E-94): etwas anderes aus dem Hauptprogramm liegt in seiner Zeit
    foreach ($punkte as $b) {
        if ($b['typ'] !== 'vblock' || $b['beginn'] === '') {
            continue;
        }
        foreach ($punkte as $p) {
            if (in_array($p['typ'], ['vortrag', 'fall', 'pause'], true) && !isset($p['block_id']) && $p['beginn'] !== '' && $p['beginn'] < $b['ende'] && $p['ende'] > $b['beginn']) {
                $h[] = programm_name($p) . ' (' . $p['beginn'] . '–' . $p['ende'] . ') liegt in der Zeit von „' . $b['titel'] . '“ (' . $b['beginn'] . '–' . $b['ende'] . '), gehört aber nicht dazu.';
            }
        }
    }
    return array_values(array_unique($h));
}

/** Geprüften Punkt speichern (neu: $id = null). Gibt die id zurück. */
function programm_punkt_speichern(?int $id, array $r, ?int $durch): int
{
    $w = $r['werte'];
    $jetzt = db_jetzt();
    return db_transaktion(function () use ($id, $w, $r, $jetzt, $durch): int {
        $felder = [$w['typ'], $w['block_id'], $w['kuerzel'], $w['titel'], $w['untertitel'], $w['beschreibung'], $w['ort'],
            $w['beginn'] === '' ? null : $w['beginn'], $w['ende'] === '' ? null : $w['ende'], $w['bring'], $w['notiz']];
        if ($id === null) {
            db_ausfuehren(
                'INSERT INTO programmpunkt (veranstaltung_id, typ, block_id, kuerzel, titel, untertitel, beschreibung, ort, beginn, ende, bring, notiz, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array_merge([va_id()], $felder, [$jetzt, $jetzt])
            );
            $id = (int)db()->lastInsertId();
        } else {
            db_ausfuehren(
                'UPDATE programmpunkt SET typ = ?, block_id = ?, kuerzel = ?, titel = ?, untertitel = ?, beschreibung = ?, ort = ?, beginn = ?, ende = ?, bring = ?, notiz = ?, geaendert_am = ? WHERE id = ? AND veranstaltung_id = ?',
                array_merge($felder, [$jetzt, $id, va_id()])
            );
        }
        // Aus einem Workshop-Block wird ein Vortragsblock (E-94): Vorträge und Fälle bleiben, Workshops und Stationen lösen sich
        if ($w['typ'] === 'vblock') {
            db_ausfuehren("UPDATE programmpunkt SET block_id = NULL, geaendert_am = ? WHERE block_id = ? AND typ NOT IN ('" . implode("','", PROGRAMM_BLOECKE['vblock']) . "')", [$jetzt, $id]);
        }
        // Termine: vorhandene aktualisieren, neue anlegen, fehlende entfernen
        $behalten = [];
        foreach ($r['termine'] as $t) {
            if ($t['id'] !== null && db_wert('SELECT COUNT(*) FROM workshop_termin WHERE id = ? AND punkt_id = ?', [$t['id'], $id]) == 1) {
                db_ausfuehren('UPDATE workshop_termin SET beginn = ?, ende = ?, plaetze = ? WHERE id = ?', [$t['beginn'], $t['ende'], $t['plaetze'], $t['id']]);
                $tid = $t['id'];
            } else {
                db_ausfuehren('INSERT INTO workshop_termin (punkt_id, beginn, ende, plaetze) VALUES (?, ?, ?, ?)', [$id, $t['beginn'], $t['ende'], $t['plaetze']]);
                $tid = (int)db()->lastInsertId();
            }
            $behalten[] = $tid;
            db_ausfuehren('DELETE FROM termin_dozent WHERE termin_id = ?', [$tid]);
            foreach ($t['dozenten'] ?? [] as $pos => $d) {
                db_ausfuehren('INSERT INTO termin_dozent (termin_id, dozent_id, pos) VALUES (?, ?, ?)', [$tid, $d, $pos]);
            }
        }
        $platz = $behalten === [] ? '0' : implode(',', array_map('intval', $behalten));
        db_ausfuehren("DELETE FROM workshop_termin WHERE punkt_id = ? AND id NOT IN ($platz)", [$id]);
        db_ausfuehren('DELETE FROM punkt_dozent WHERE punkt_id = ?', [$id]);
        foreach ($r['dozenten'] as $pos => $d) {
            db_ausfuehren('INSERT INTO punkt_dozent (punkt_id, dozent_id, pos) VALUES (?, ?, ?)', [$id, $d, $pos]);
        }
        audit_schreiben('programm', 'gespeichert (' . $w['typ'] . ')', $durch, ['programmpunkt' => $id]);
        return $id;
    });
}

function programm_punkt_loeschen(int $id, ?int $durch): ?string
{
    if (!programm_punkt_im_kontext($id)) {
        return 'Diesen Programmpunkt gibt es nicht mehr.';
    }
    foreach (db_zeilen('SELECT id FROM workshop_termin WHERE punkt_id = ?', [$id]) as $t) {
        if (termin_belegt((int)$t['id']) > 0) {
            return 'Nicht gelöscht: Der Punkt hat Termine mit Anmeldungen.';
        }
    }
    db_ausfuehren('UPDATE programmpunkt SET block_id = NULL WHERE block_id = ?', [$id]);
    db_ausfuehren('DELETE FROM programmpunkt WHERE id = ?', [$id]);
    audit_schreiben('programm', 'gelöscht', $durch, ['programmpunkt' => $id]);
    return null;
}

/**
 * Verschieben im Plan (Ziehen): neuer Beginn, die Dauer bleibt. Art 'punkt' oder 'termin'.
 * Ein Block nimmt alle Termine und Stationen in seiner Zeit mit. Punkte ohne Uhrzeit
 * bekommen 30 Minuten. Ein Vortragsblock verschiebt alle seine Vorträge (E-94). Gibt den neuen Zeitraum als Text zurück oder null;
 * $nachgerueckt bekommt die Zahl der Punkte, die dahinter nach hinten rückten.
 */
function programm_verschieben(string $art, int $id, string $beginn, ?int $durch, bool $nachruecken = false, ?int &$nachgerueckt = null): ?string
{
    if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $beginn) !== 1) {
        return null;
    }
    $nachgerueckt = 0;
    return db_transaktion(function () use ($art, $id, $beginn, $durch, $nachruecken, &$nachgerueckt): ?string {
        if ($art === 'termin') {
            $t = db_zeile('SELECT t.* FROM workshop_termin t JOIN programmpunkt p ON p.id = t.punkt_id WHERE t.id = ? AND p.veranstaltung_id = ?', [$id, va_id()]);
            if ($t === null) {
                return null;
            }
            $dauer = minuten(hm($t['ende'])) - minuten(hm($t['beginn']));
            $ende = hm_aus_minuten(minuten($beginn) + $dauer);
            db_ausfuehren('UPDATE workshop_termin SET beginn = ?, ende = ? WHERE id = ?', [$beginn, $ende, $id]);
            db_ausfuehren('UPDATE programmpunkt SET geaendert_am = ? WHERE id = ?', [db_jetzt(), (int)$t['punkt_id']]);
            audit_schreiben('programm', 'verschoben auf ' . $beginn, $durch, ['termin' => $id]);
            return "{$beginn}–{$ende}";
        }
        $p = db_zeile('SELECT * FROM programmpunkt WHERE id = ? AND veranstaltung_id = ?', [$id, va_id()]);
        if ($p === null || $p['typ'] === 'workshop') {
            return null;
        }
        if ($p['typ'] === 'vblock') {
            return programm_vblock_verschieben($id, $beginn, $durch, $nachruecken, $nachgerueckt);
        }
        $alt = hm($p['beginn']);
        $dauer = $alt !== '' ? minuten(hm($p['ende'])) - minuten($alt) : 30;
        $ende = hm_aus_minuten(minuten($beginn) + $dauer);
        if ($p['typ'] === 'block' && $alt !== '') {
            // Inhalte mitnehmen
            $versatz = minuten($beginn) - minuten($alt);
            $altEnde = hm($p['ende']);
            // im Zeitfenster (ohne andere Zuordnung) oder ausdrücklich zugeordnet
            foreach (db_zeilen('SELECT t.*, p.block_id FROM workshop_termin t JOIN programmpunkt p ON p.id = t.punkt_id WHERE p.veranstaltung_id = ?', [va_id()]) as $t) {
                $zu = $t['block_id'] !== null ? (int)$t['block_id'] === $id : (hm($t['beginn']) >= $alt && hm($t['ende']) <= $altEnde);
                if ($zu) {
                    db_ausfuehren('UPDATE workshop_termin SET beginn = ?, ende = ? WHERE id = ?', [hm_aus_minuten(minuten(hm($t['beginn'])) + $versatz), hm_aus_minuten(minuten(hm($t['ende'])) + $versatz), $t['id']]);
                    db_ausfuehren('UPDATE programmpunkt SET geaendert_am = ? WHERE id = ?', [db_jetzt(), (int)$t['punkt_id']]);
                }
            }
            foreach (db_zeilen("SELECT * FROM programmpunkt WHERE veranstaltung_id = ? AND typ IN ('vortrag', 'fall', 'station') AND beginn IS NOT NULL", [va_id()]) as $s) {
                $zu = $s['block_id'] !== null ? (int)$s['block_id'] === $id : ($s['typ'] === 'station' && hm($s['beginn']) >= $alt && hm($s['ende']) <= $altEnde);
                if ($zu) {
                    db_ausfuehren('UPDATE programmpunkt SET beginn = ?, ende = ?, geaendert_am = ? WHERE id = ?', [hm_aus_minuten(minuten(hm($s['beginn'])) + $versatz), hm_aus_minuten(minuten(hm($s['ende'])) + $versatz), db_jetzt(), $s['id']]);
                }
            }
        }
        db_ausfuehren('UPDATE programmpunkt SET beginn = ?, ende = ?, geaendert_am = ? WHERE id = ?', [$beginn, $ende, db_jetzt(), $id]);
        audit_schreiben('programm', 'verschoben auf ' . $beginn, $durch, ['programmpunkt' => $id]);
        // Im Workshop-Block läuft ein Punkt parallel: dann rückt die Hauptspur nicht nach
        if ($nachruecken && ($p['block_id'] === null || programm_block_typ((int)$p['block_id']) === 'vblock') && in_array($p['typ'], PROGRAMM_HAUPTSPUR, true)) {
            $nachgerueckt = programm_nachruecken_kette($id, $beginn, $ende, $durch);
        }
        return "{$beginn}–{$ende}";
    });
}

/** Vortragsblock verschieben (E-94): alle Vorträge um denselben Versatz; ohne Vortrag mit Uhrzeit null. */
function programm_vblock_verschieben(int $id, string $beginn, ?int $durch, bool $nachruecken, ?int &$nachgerueckt): ?string
{
    $kinder = db_zeilen('SELECT id, beginn, ende FROM programmpunkt WHERE block_id = ? AND veranstaltung_id = ? AND beginn IS NOT NULL ORDER BY beginn, id', [$id, va_id()]);
    if ($kinder === []) {
        return null;
    }
    $versatz = minuten($beginn) - minuten(hm($kinder[0]['beginn']));
    $ende = $beginn;
    foreach ($kinder as $k) {
        $bis = hm_aus_minuten(minuten(hm($k['ende'])) + $versatz);
        db_ausfuehren('UPDATE programmpunkt SET beginn = ?, ende = ?, geaendert_am = ? WHERE id = ?', [hm_aus_minuten(minuten(hm($k['beginn'])) + $versatz), $bis, db_jetzt(), $k['id']]);
        $ende = max($ende, $bis);
    }
    audit_schreiben('programm', 'verschoben auf ' . $beginn, $durch, ['programmpunkt' => $id]);
    if ($nachruecken) {
        $nachgerueckt = programm_nachruecken_kette($id, $beginn, $ende, $durch, $id);
    }
    return "{$beginn}–{$ende}";
}

/* ---- Veröffentlichen und Verwerfen --------------------------------------- */

/** Was vor dem Veröffentlichen fehlt (Liste von Texten). */
function programm_vor_veroeffentlichen(array $punkte): array
{
    $f = [];
    foreach ($punkte as $p) {
        $name = programm_name($p);
        if ($p['typ'] === 'workshop' && $p['termine'] === []) {
            $f[] = "„{$name}“ hat noch keinen Termin.";
        } elseif ($p['typ'] === 'vblock' && $p['beginn'] === '') {
            $f[] = "„{$name}“ hat noch keinen Vortrag mit Uhrzeit – im Plan Vorträge auf den Block ziehen.";
        } elseif ($p['typ'] !== 'workshop' && $p['beginn'] === '') {
            $f[] = "„{$name}“ hat noch keine Uhrzeit – im Plan an seine Stelle ziehen oder Beginn und Ende eintragen.";
        }
    }
    return $f;
}

/**
 * Neue Uhrzeiten, die Angemeldete betreffen (E-99): Termine mit vergebenen
 * Plätzen, die im Arbeitsstand anders liegen als veröffentlicht, und je Person
 * die Workshops, die sich dadurch neu überschneiden.
 * 'termine' => [id => ['name', 'alt', 'neu', 'personen' => Zahl]],
 * 'personen' => [Anmeldung => ['id', 'name', 'termine' => [ids], 'ueberschneidung' => ['WS 01 … und WS 02 …', …]]],
 * 'kennung' => Prüfsumme der Zeiten ('' = nichts betroffen).
 */
function programm_neue_zeiten(array $punkte): array
{
    $neu = [];
    foreach ($punkte as $p) {
        foreach ($p['typ'] === 'workshop' ? $p['termine'] : [] as $t) {
            $neu[(int)$t['id']] = ['name' => programm_name($p), 'beginn' => $t['beginn'], 'ende' => $t['ende']];
        }
    }
    $erg = ['termine' => [], 'personen' => [], 'kennung' => ''];
    $je = [];
    foreach (db_zeilen("SELECT p.termin_id, a.id, a.vorname, a.nachname FROM platz p JOIN anmeldung a ON a.id = p.anmeldung_id
                        WHERE p.veranstaltung_id = ? AND p.termin_id <> 0 AND p.status IN ('fest', 'angebot') ORDER BY a.nachname, a.vorname, a.id", [va_id()]) as $z) {
        $alt = anm_termin((int)$z['termin_id']);
        if ($alt !== null && isset($neu[(int)$z['termin_id']])) {
            $je[(int)$z['id']]['name'] = person_name($z);
            $je[(int)$z['id']]['plaetze'][(int)$z['termin_id']] = $alt;
        }
    }
    foreach ($je as $anmId => $person) {
        $verlegt = array_keys(array_filter($person['plaetze'], fn($alt, $tid) => [$alt['beginn'], $alt['ende']] !== [$neu[$tid]['beginn'], $neu[$tid]['ende']], ARRAY_FILTER_USE_BOTH));
        if ($verlegt === []) {
            continue;
        }
        foreach ($verlegt as $tid) {
            $erg['termine'][$tid] ??= ['name' => $neu[$tid]['name'], 'alt' => $person['plaetze'][$tid]['beginn'] . '–' . $person['plaetze'][$tid]['ende'],
                'neu' => $neu[$tid]['beginn'] . '–' . $neu[$tid]['ende'], 'personen' => 0];
            $erg['termine'][$tid]['personen']++;
        }
        $doppelt = [];
        $ids = array_keys($person['plaetze']);
        foreach ($ids as $i => $x) {
            foreach (array_slice($ids, $i + 1) as $y) {
                if (anm_ueberschneiden($neu[$x], $neu[$y]) && !anm_ueberschneiden($person['plaetze'][$x], $person['plaetze'][$y])) {
                    $doppelt[] = $neu[$x]['name'] . ' (' . $neu[$x]['beginn'] . '–' . $neu[$x]['ende'] . ') und ' . $neu[$y]['name'] . ' (' . $neu[$y]['beginn'] . '–' . $neu[$y]['ende'] . ')';
                }
            }
        }
        $erg['personen'][$anmId] = ['id' => $anmId, 'name' => $person['name'], 'termine' => $verlegt, 'ueberschneidung' => $doppelt];
    }
    ksort($erg['termine']);
    if ($erg['termine'] !== []) {
        $erg['kennung'] = substr(hash('sha256', json_encode(array_map(fn($t) => [$t['name'], $t['alt'], $t['neu']], $erg['termine']))), 0, 16);
    }
    return $erg;
}

/** Mail „Neue Uhrzeit“ an die Betroffenen, eine je Person; Unbestätigte bekommen keine. Gibt die Zahl der Mails zurück. */
function programm_neue_zeiten_melden(array $zeiten): int
{
    $n = 0;
    foreach ($zeiten['personen'] as $p) {
        $a = anm_laden($p['id']);
        if ($a === null || $a['status'] !== 'bestaetigt') {
            continue;
        }
        $t = array_map(fn($tid) => $zeiten['termine'][$tid], $p['termine']);
        mail_vorlage_einreihen($a['email'], 'neue_uhrzeit', ['vorname' => $a['vorname'], 'name' => $t[0]['name'], 'mehrere' => count($t) > 1,
            'zeiten' => implode("\n", array_map(fn($x) => $x['name'] . ': jetzt ' . $x['neu'] . ' statt ' . $x['alt'], $t)),
            'ueberschneidung' => $p['ueberschneidung'], 'uebersicht' => anm_uebersicht_text($p['id'])], MAIL_PRIO_SAMMEL);
        $n++;
    }
    return $n;
}

/**
 * Arbeitsstand veröffentlichen. Gibt eine Fehlerliste zurück (leer = veröffentlicht).
 * $gesehen: Kennung der neuen Uhrzeiten, die der Mensch vor sich hatte (null =
 * nicht prüfen); passt sie nicht mehr, wird nicht veröffentlicht. $mail: die
 * Betroffenen bekommen eine Mail, $mails ist danach ihre Zahl (E-99).
 */
function programm_veroeffentlichen(?int $durch, ?string $gesehen = null, bool $mail = false, ?int &$mails = null): array
{
    // Unter der Platzsperre: zwischen Prüfung und Veröffentlichen bucht niemand (R-04)
    return anm_sperre(function () use ($durch, $gesehen, $mail, &$mails): array {
        $punkte = programm_arbeitsstand();
        $f = programm_vor_veroeffentlichen($punkte);
        // Termine mit vergebenen Plätzen müssen bleiben, mit mindestens so vielen Plätzen
        $neu = [];
        foreach ($punkte as $p) {
            foreach ($p['termine'] as $t) {
                $neu[(int)$t['id']] = (int)$t['plaetze'];
            }
        }
        foreach (db_zeilen("SELECT termin_id, COUNT(*) AS n FROM platz WHERE veranstaltung_id = ? AND termin_id <> 0 AND status IN ('fest','angebot') GROUP BY termin_id", [va_id()]) as $b) {
            $tid = (int)$b['termin_id'];
            if (!isset($neu[$tid])) {
                $f[] = 'Der Termin „' . anm_termin_text($tid) . '“ fehlt im Arbeitsstand, ' . $b['n'] . ' Plätze sind schon vergeben. Zuerst die Personen umbuchen.';
            } elseif ($neu[$tid] < (int)$b['n']) {
                $f[] = 'Der Termin „' . anm_termin_text($tid) . '“ hat ' . $neu[$tid] . ' Plätze, aber schon ' . $b['n'] . ' sind vergeben.';
            }
        }
        $zeiten = programm_neue_zeiten($punkte);
        if ($gesehen !== null && $gesehen !== $zeiten['kennung']) {
            $f[] = 'Neue Uhrzeiten betreffen Angemeldete. Sieh dir über „Jetzt veröffentlichen“ an, wen, und bestätige dann.';
        }
        if ($f !== []) {
            return $f;
        }
        db_ausfuehren(
            'INSERT INTO programm_stand (id, daten, veroeffentlicht_am, veroeffentlicht_von) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE daten = VALUES(daten), veroeffentlicht_am = VALUES(veroeffentlicht_am), veroeffentlicht_von = VALUES(veroeffentlicht_von)',
            [va_id(), json_encode($punkte, JSON_UNESCAPED_UNICODE), db_jetzt(), $durch]
        );
        va_stand_weg();
        // Wartelisten entfallener Termine aufräumen
        $platz = $neu === [] ? '0' : implode(',', array_keys($neu));
        $weg = db_ausfuehren("DELETE FROM platz WHERE veranstaltung_id = ? AND termin_id <> 0 AND termin_id NOT IN ($platz)", [va_id()])->rowCount();
        anm_workshops(true);
        $mails = $mail ? programm_neue_zeiten_melden($zeiten) : 0;
        audit_schreiben('programm', 'Programm veröffentlicht (' . count($punkte) . ' Punkte' . ($zeiten['personen'] !== [] ? ', neue Uhrzeiten für ' . count($zeiten['personen']) . ' Angemeldete, ' . $mails . ' Mails' : '') . ($weg > 0 ? ", $weg Wartelisten-Einträge entfallener Termine entfernt" : '') . ')', $durch);
        return [];
    });
}

/** Typ eines Blocks der Veranstaltung ('block', 'vblock') oder null, wenn es keiner ist. */
function programm_block_typ(int $id): ?string
{
    $t = (string)db_wert('SELECT typ FROM programmpunkt WHERE id = ? AND veranstaltung_id = ?', [$id, va_id()]);
    return isset(PROGRAMM_BLOECKE[$t]) ? $t : null;
}

const PROGRAMM_ZUORDNEN_FEHLER = 'Zuordnen ging nicht: In einen Workshop-Block passen Workshops, Stationen, Vorträge und Fallbesprechungen, in einen Vortragsblock nur Vorträge und Fallbesprechungen.';

/**
 * Workshop, Station, Vortrag oder Fallbesprechung einem Block zuordnen (null: lösen). Rückmeldung
 * 2026-10-30: im Plan auf den Block ziehen. Gibt null oder einen Fehlertext zurück (K-a).
 */
function programm_zuordnen(int $punktId, ?int $blockId, ?int $durch): ?string
{
    $p = db_zeile('SELECT id, typ, block_id FROM programmpunkt WHERE id = ? AND veranstaltung_id = ?', [$punktId, va_id()]);
    if ($p === null || !in_array($p['typ'], PROGRAMM_IM_BLOCK, true)) {
        return PROGRAMM_ZUORDNEN_FEHLER;
    }
    if ($blockId !== null && !in_array($p['typ'], PROGRAMM_BLOECKE[programm_block_typ($blockId) ?? ''] ?? [], true)) {
        return PROGRAMM_ZUORDNEN_FEHLER;
    }
    db_ausfuehren('UPDATE programmpunkt SET block_id = ?, geaendert_am = ? WHERE id = ?', [$blockId, db_jetzt(), $punktId]);
    audit_schreiben('programm', $blockId !== null ? 'dem Block ' . $blockId . ' zugeordnet' : 'aus dem Block gelöst', $durch, ['programmpunkt' => $punktId]);
    return null;
}

/** Arbeitsstand auf den veröffentlichten Stand zurücksetzen. */
function programm_verwerfen(?int $durch): void
{
    $pub = programm_veroeffentlicht();
    $punkte = $pub['punkte'] ?? [];
    db_transaktion(function () use ($punkte): void {
        db_ausfuehren('DELETE FROM programmpunkt WHERE veranstaltung_id = ?', [va_id()]);
        $jetzt = db_jetzt();
        foreach ($punkte as $p) {
            db_ausfuehren(
                'INSERT INTO programmpunkt (id, veranstaltung_id, typ, block_id, kuerzel, titel, untertitel, beschreibung, ort, beginn, ende, bring, notiz, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$p['id'], va_id(), $p['typ'], $p['block_id'] ?? null, $p['kuerzel'], $p['titel'], $p['untertitel'], $p['beschreibung'], $p['ort'], $p['typ'] === 'vblock' ? null : ($p['beginn'] ?: null), $p['typ'] === 'vblock' ? null : ($p['ende'] ?: null), $p['bring'], $p['notiz'], $jetzt, $jetzt]
            );
            foreach ($p['termine'] as $t) {
                db_ausfuehren('INSERT INTO workshop_termin (id, punkt_id, beginn, ende, plaetze) VALUES (?, ?, ?, ?, ?)', [$t['id'], $p['id'], $t['beginn'], $t['ende'], $t['plaetze']]);
                foreach ($t['dozenten'] ?? [] as $pos => $d) {
                    db_ausfuehren(
                        'INSERT INTO dozent (id, name, funktion, kurzbio, foto, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE name = VALUES(name), funktion = VALUES(funktion), kurzbio = VALUES(kurzbio), foto = VALUES(foto)',
                        [$d['id'], $d['name'], $d['funktion'], $d['kurzbio'], $d['foto'], $jetzt, $jetzt]
                    );
                    db_ausfuehren('INSERT INTO termin_dozent (termin_id, dozent_id, pos) VALUES (?, ?, ?)', [$t['id'], $d['id'], $pos]);
                }
            }
            foreach ($p['dozenten'] as $pos => $d) {
                // Dozierende zurück auf den veröffentlichten Stand (neu anlegen, falls gelöscht)
                db_ausfuehren(
                    'INSERT INTO dozent (id, name, funktion, kurzbio, foto, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE name = VALUES(name), funktion = VALUES(funktion), kurzbio = VALUES(kurzbio), foto = VALUES(foto)',
                    [$d['id'], $d['name'], $d['funktion'], $d['kurzbio'], $d['foto'], $jetzt, $jetzt]
                );
                db_ausfuehren('INSERT INTO punkt_dozent (punkt_id, dozent_id, pos) VALUES (?, ?, ?)', [$p['id'], $d['id'], $pos]);
            }
        }
    });
    audit_schreiben('programm', 'Änderungen am Programm verworfen', $durch);
}

/** Gehört der Programmpunkt zur Veranstaltung des Kontexts? (Schutz vor Eingriffen in andere Veranstaltungen) */
function programm_punkt_im_kontext(int $id): bool
{
    return db_zahl('SELECT COUNT(*) FROM programmpunkt WHERE id = ? AND veranstaltung_id = ?', [$id, va_id()]) === 1;
}

/** Arbeitsstand einer Veranstaltung in eine andere kopieren (neue IDs, Blöcke und Dozierende mit), E-58. */
function programm_kopieren(int $von, int $nach): void
{
    $karte = [];
    $jetzt = db_jetzt();
    $punkte = db_zeilen('SELECT * FROM programmpunkt WHERE veranstaltung_id = ? ORDER BY id', [$von]);
    foreach ($punkte as $p) {
        db_ausfuehren(
            'INSERT INTO programmpunkt (veranstaltung_id, typ, block_id, kuerzel, titel, untertitel, beschreibung, ort, beginn, ende, bring, notiz, erstellt_am, geaendert_am) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$nach, $p['typ'], $p['kuerzel'], $p['titel'], $p['untertitel'], $p['beschreibung'], $p['ort'], $p['beginn'], $p['ende'], $p['bring'], $p['notiz'], $jetzt, $jetzt]
        );
        $karte[(int)$p['id']] = (int)db()->lastInsertId();
    }
    foreach ($punkte as $p) {
        $neu = $karte[(int)$p['id']];
        if ($p['block_id'] !== null && isset($karte[(int)$p['block_id']])) {
            db_ausfuehren('UPDATE programmpunkt SET block_id = ? WHERE id = ?', [$karte[(int)$p['block_id']], $neu]);
        }
        db_ausfuehren('INSERT INTO punkt_dozent (punkt_id, dozent_id, pos) SELECT ?, dozent_id, pos FROM punkt_dozent WHERE punkt_id = ?', [$neu, $p['id']]);
        foreach (db_zeilen('SELECT * FROM workshop_termin WHERE punkt_id = ? ORDER BY id', [$p['id']]) as $t) {
            db_ausfuehren('INSERT INTO workshop_termin (punkt_id, beginn, ende, plaetze) VALUES (?, ?, ?, ?)', [$neu, $t['beginn'], $t['ende'], $t['plaetze']]);
            $tid = (int)db()->lastInsertId();
            db_ausfuehren('INSERT INTO termin_dozent (termin_id, dozent_id, pos) SELECT ?, dozent_id, pos FROM termin_dozent WHERE termin_id = ?', [$tid, $t['id']]);
        }
    }
}

/* ---- Dozierende ---------------------------------------------------------- */

/** Dozierende nach Name; $q sucht in Name und Funktion (Rückmeldung nach AP-19). */
function dozent_liste(string $q = ''): array
{
    $q = trim($q);
    $wo = $q === '' ? '' : ' WHERE d.name LIKE ? OR d.funktion LIKE ?';
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    return db_zeilen('SELECT d.*, (SELECT COUNT(*) FROM punkt_dozent pd WHERE pd.dozent_id = d.id) AS punkte FROM dozent d' . $wo . ' ORDER BY d.name', $q === '' ? [] : [$like, $like]);
}

/** Gespeichertes Foto einer Person (Dateiname unter /bild/) oder null. */
function dozent_foto(int $id): ?string
{
    $f = db_wert('SELECT foto FROM dozent WHERE id = ?', [$id]);
    return $f === null || $f === false || $f === '' ? null : (string)$f;
}

function dozent_pruefen(array $e): array
{
    $w = [
        'name' => trim(preg_replace('/\s+/u', ' ', (string)($e['name'] ?? '')) ?? ''),
        'funktion' => trim(preg_replace('/\s+/u', ' ', (string)($e['funktion'] ?? '')) ?? ''),
        'kurzbio' => html_bereinigen((string)($e['kurzbio'] ?? ''), 'block', true),
    ];
    $f = [];
    if ($w['name'] === '' || mb_strlen($w['name']) > 120) {
        $f['name'] = 'Bitte einen Namen angeben (höchstens 120 Zeichen).';
    }
    if (mb_strlen($w['funktion']) > 160) {
        $f['funktion'] = 'Höchstens 160 Zeichen.';
    }
    if (mb_strlen(editor_text($w['kurzbio'])) > 1000) {
        $f['kurzbio'] = 'Höchstens 1000 Zeichen.';
    }
    return ['werte' => $w, 'fehler' => $f];
}

function dozent_speichern(?int $id, array $w, ?int $durch): int
{
    $jetzt = db_jetzt();
    if ($id === null) {
        db_ausfuehren('INSERT INTO dozent (name, funktion, kurzbio, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?)', [$w['name'], $w['funktion'], $w['kurzbio'], $jetzt, $jetzt]);
        $id = (int)db()->lastInsertId();
    } else {
        db_ausfuehren('UPDATE dozent SET name = ?, funktion = ?, kurzbio = ?, geaendert_am = ? WHERE id = ?', [$w['name'], $w['funktion'], $w['kurzbio'], $jetzt, $id]);
    }
    audit_schreiben('programm', 'gespeichert', $durch, ['dozent' => $id]);
    return $id;
}

/** Person löschen, mit allen Zuordnungen in jeder Veranstaltung. Gibt null oder einen Fehlertext zurück (K-a). */
function dozent_loeschen(int $id, ?int $durch): ?string
{
    if (!dozent_da($id)) {
        return 'Diese Person gibt es nicht mehr.';
    }
    if (!team_darf_dozent($id)) {
        return TEAM_DOZENT_FREMD_TEXT;
    }
    db_ausfuehren('DELETE FROM dozent WHERE id = ?', [$id]);
    audit_schreiben('programm', 'gelöscht', $durch, ['dozent' => $id]);
    return null;
}

/* ---- Fotos der Dozierenden ----------------------------------------------- */

/**
 * Programm-Anzeige als HTML (V-27; Vorlage seiten/teil_programm.php).
 * $anzeige (Vorschau beim Bearbeiten, AP-25): 'nur' => ID eines Punkts – nur die
 * Zeile bzw. der Workshop-Block, in dem er steht; 'popup_offen' => ID – sein Popup
 * steht aufgeklappt unter dem Programm (ohne Klick, .popup-statisch).
 */
function programm_html(array $punkte, array $anzeige = []): string
{
    ob_start();
    require dirname(__DIR__) . '/seiten/teil_programm.php';
    return (string)ob_get_clean();
}

/**
 * Arbeitsstand mit den Werten aus dem Formular statt des gespeicherten Punkts
 * (Vorschau beim Bearbeiten, AP-25, E-89). Fehler im Formular stören nicht: Es
 * gilt, was sich lesen lässt. Neue Punkte und neue Termine bekommen negative IDs
 * (keine Belegung). Gibt ['punkte' => […], 'id' => ID des Punkts] zurück.
 */
function programm_vorschau_punkte(array $e, ?int $id): array
{
    $r = programm_punkt_pruefen($e, $id);
    $doz = [];
    foreach (db_zeilen('SELECT id, name, funktion, kurzbio, foto FROM dozent') as $d) {
        $doz[(int)$d['id']] = ['id' => (int)$d['id'], 'name' => $d['name'], 'funktion' => $d['funktion'], 'kurzbio' => $d['kurzbio'], 'foto' => $d['foto']];
    }
    $pid = $id ?? -1;
    $punkt = ['id' => $pid] + $r['werte'] + ['termine' => [], 'dozenten' => []];
    if ($punkt['block_id'] === null) {
        unset($punkt['block_id']);
    }
    $punkt['dozenten'] = array_values(array_filter(array_map(fn($d) => $doz[$d] ?? null, $r['dozenten'])));
    $neu = -1;
    foreach ($r['termine'] as $t) {
        $tt = ['id' => $t['id'] ?? --$neu, 'beginn' => $t['beginn'], 'ende' => $t['ende'], 'plaetze' => $t['plaetze']];
        if ($t['dozenten'] !== []) {
            $tt['dozenten'] = array_values(array_filter(array_map(fn($d) => $doz[$d] ?? null, $t['dozenten'])));
        }
        $punkt['termine'][] = $tt;
    }
    $punkte = array_values(array_filter(programm_arbeitsstand(), fn($p) => $p['id'] !== $pid));
    $punkte[] = $punkt;
    return ['punkte' => programm_vblock_zeiten($punkte), 'id' => $pid];
}

/**
 * Programmpunkte je Person (Dozierende, AP-25), ohne $punkte im Arbeitsstand:
 * [dozent_id => [['id', 'typ', 'kuerzel', 'titel', 'beginn', 'zeiten']]], nach
 * Beginn sortiert; auch über abweichende Dozierende eines Termins. 'zeiten' ist
 * der Beginn aller Termine, die diese Person selbst leitet (E-110).
 */
function dozent_auftritte(?array $punkte = null): array
{
    $r = [];
    foreach (programm_sortieren($punkte ?? programm_arbeitsstand()) as $p) {
        $ids = array_column($p['dozenten'], 'id');
        foreach ($p['termine'] as $t) {
            $ids = array_merge($ids, array_column($t['dozenten'] ?? [], 'id'));
        }
        foreach (array_unique($ids) as $d) {
            $eigene = array_filter($p['termine'], fn($t) => in_array($d, array_column($t['dozenten'] ?? $p['dozenten'], 'id'), true));
            $r[(int)$d][] = ['id' => $p['id'], 'typ' => $p['typ'], 'kuerzel' => $p['kuerzel'], 'titel' => $p['titel'], 'beginn' => programm_beginn($p),
                'zeiten' => $p['termine'] === [] ? array_filter([$p['beginn']]) : array_values(array_column($eigene, 'beginn'))];
        }
    }
    return $r;
}

/**
 * Kürzel eines Punkts als Etikett („WS 01“), offene Stationen als „OFFEN“;
 * '' ohne Kürzel. $p braucht typ und kuerzel; die Klasse ist der Typ (.format.workshop …).
 */
function programm_kuerzel_html(array $p): string
{
    if ($p['typ'] === 'station') {
        return '<span class="format station">Offen</span>';
    }
    if ($p['kuerzel'] === '') {
        return '';
    }
    return '<span class="format' . (PROGRAMM_TYPEN[$p['typ']]['kurz'] !== '' ? ' ' . $p['typ'] : '') . '">' . e($p['kuerzel']) . '</span>';
}

/** Foto einer Person, ohne Foto der erste Buchstabe des Namens. */
function programm_foto_html(array $d): string
{
    return !empty($d['foto'])
        ? '<img class="foto" src="/bild/' . e($d['foto']) . '" alt="" width="56" height="56" loading="lazy">'
        : '<span class="foto" aria-hidden="true">' . e(mb_substr($d['name'], 0, 1)) . '</span>';
}

/**
 * Name einer Person im Programm mit Infoplakette (E-110): Foto, Name, Funktion,
 * Kurzbio und ihre weiteren Programmpunkte ($auftritte aus dozent_auftritte(),
 * ohne den Punkt $punktId). Nur der Name, wenn über sie sonst nichts hinterlegt
 * ist („Organisationsteam“). Öffnen und Schließen: assets/programm.js.
 */
function programm_person_html(array $d, array $auftritte, int $punktId): string
{
    $bio = trim(editor_text((string)$d['kurzbio'])) !== '';
    if ($d['funktion'] === '' && !$bio && empty($d['foto'])) {
        return '<div class="wer">' . e($d['name']) . '</div>';
    }
    $auch = '';
    usort($auftritte, fn($a, $b) => ($a['zeiten'][0] ?? '') <=> ($b['zeiten'][0] ?? '')); // nach den eigenen Terminen, nicht nach dem Beginn des Workshops
    foreach ($auftritte as $a) {
        if ($a['id'] !== $punktId) {
            $auch .= '<li><span class="mono">' . e(implode(', ', $a['zeiten'])) . '</span> <span>' . programm_kuerzel_html($a) . ' ' . e($a['titel']) . '</span></li>';
        }
    }
    return '<div class="wer"><button type="button" class="wer-name" aria-haspopup="dialog" aria-expanded="false" data-plakette>' . e($d['name']) . '</button>'
        . '<dialog class="plakette" aria-label="' . e('Infos zu ' . $d['name']) . '"><div class="plakette-innen">'
        . '<div class="plakette-kopf">' . programm_foto_html($d) . '<div><strong>' . e($d['name']) . '</strong>'
        . ($d['funktion'] !== '' ? '<span class="meta klein">' . e($d['funktion']) . '</span>' : '') . '</div></div>'
        . ($bio ? '<div class="plakette-bio klein">' . editor_html($d['kurzbio']) . '</div>' : '')
        . ($auch !== '' ? '<div class="plakette-auch klein"><strong>Auch im Programm</strong><ul>' . $auch . '</ul></div>' : '')
        . knopf('Schließen', 'zweit', ['typ' => 'button', 'attr' => ['data-schliessen' => true]]) . '</div></dialog></div>';
}

/** Eine Person, wie sie im Popup eines Programmpunkts steht (Startseite und Vorschau, AP-25). */
function programm_dozent_html(array $d): string
{
    return '<div class="doz">' . programm_foto_html($d)
        . '<div><p><strong>' . e($d['name']) . '</strong>' . ($d['funktion'] !== '' ? '<br><span class="meta klein">' . e($d['funktion']) . '</span>' : '') . '</p>'
        . ($d['kurzbio'] !== '' ? '<div class="klein">' . editor_html($d['kurzbio']) . '</div>' : '') . '</div></div>';
}
