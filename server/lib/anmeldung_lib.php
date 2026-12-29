<?php
declare(strict_types=1);

/*
 * Anmeldung, Plätze, Wartelisten und Nachrücken (AP-4; E-19, E-20, E-21,
 * E-22, E-31, E-38, E-42, E-46).
 *
 * Datenmodell (Migration 6):
 *   anmeldung      – eine je E-Mail-Adresse; unbestätigt bis zum Klick auf den
 *                    Link in der Mail, dann bestätigt. Storno und verfallene
 *                    Bestätigung löschen die Zeile (R-02).
 *   platz          – termin_id 0 = Platz beim Symposium, sonst ein
 *                    Workshop-Termin aus dem veröffentlichten Programm.
 *                    Status fest (Platz), warte (Warteliste, Reihenfolge nach
 *                    seit, id) oder angebot (Nachrück-Angebot mit Frist).
 *   link (art anmeldung, link_lib) – Einmal-Links (bestätigen, Zugang, neue Adresse, übernehmen), nur Hash.
 *
 * Plätze zählen: fest + angebot. Auch unbestätigte Anmeldungen halten ihre
 * Plätze bis zum Ende der Bestätigungsfrist (Admin 2026-10-29).
 *
 * Jede Änderung an Plätzen läuft in anm_sperre(): eine MySQL-Sperre für alle
 * Platzvergaben, darin eine Transaktion. So wird kein Platz doppelt vergeben
 * (R-04), auch wenn viele gleichzeitig auf den letzten Platz drücken.
 */

/** Anmeldungsnummer zum Anzeigen: „0012“ (V-49). */
function anm_nummer(int $id): string
{
    return sprintf('%04d', $id);
}

/**
 * Profilfelder einer Anmeldung setzen (V-3): vorname, nachname, berufsgruppe,
 * beruf_sonstige, institution, efn (leer = NULL). Adresse: anm_adresse_setzen().
 */
function anm_profil_setzen(int $id, array $w): void
{
    db_ausfuehren('UPDATE anmeldung SET vorname = ?, nachname = ?, berufsgruppe = ?, beruf_sonstige = ?, institution = ?, efn = ?, geaendert_am = ? WHERE id = ?',
        [$w['vorname'], $w['nachname'], $w['berufsgruppe'], $w['beruf_sonstige'], $w['institution'], ($w['efn'] ?? '') !== '' ? $w['efn'] : null, db_jetzt(), $id]);
}

/** Neue Adresse einer Anmeldung: Sitzungen und offene Links der bisherigen Adresse enden (E-98 (3)). */
function anm_adresse_setzen(int $id, string $neu): void
{
    db_ausfuehren('UPDATE anmeldung SET email = ?, sitzung_version = sitzung_version + 1, geaendert_am = ? WHERE id = ?', [$neu, db_jetzt(), $id]);
    link_loeschen('anmeldung', $id);
}

/** Anmeldung eines Platzes (0 = gibt es nicht). */
function anm_id_von_platz(int $platzId): int
{
    return db_zahl('SELECT anmeldung_id FROM platz WHERE id = ?', [$platzId]);
}

/** Wahl aus den eigenen Plätzen vorbelegen (Workshops ändern): ['fest' => [wid => tid], 'warte' => [tid]]. */
function anm_wahl_aus_plaetzen(array $plaetze): array
{
    $wahl = ['fest' => [], 'warte' => []];
    foreach ($plaetze as $p) {
        if ((int)$p['termin_id'] === 0) {
            continue;
        }
        if ($p['status'] === 'fest') {
            $wahl['fest'][(int)$p['workshop_id']] = (int)$p['termin_id'];
        } elseif ($p['status'] === 'warte') {
            $wahl['warte'][] = (int)$p['termin_id'];
        }
    }
    return $wahl;
}

/**
 * Workshop-Wahl als HTML (V-27; Vorlage seiten/teil_workshopwahl.php):
 * $wahl vorbelegt, $bisher eigene Plätze ohne Termin 0, $team = Team-Bereich.
 */
function anm_workshopwahl_html(array $wahl, array $bisher, bool $team = false): string
{
    ob_start();
    require dirname(__DIR__) . '/seiten/teil_workshopwahl.php';
    return (string)ob_get_clean();
}

/** Einmal-Links gelten 48 Stunden und einmal (Admin 2026-10-29). */
const ANM_LINK_GUELTIG_S = 48 * 3600;
/** Sperre nach zu vielen Adressänderungen (Review S-2). */
const ANM_ADRESSE_RATE_TEXT = 'Zu viele Adressänderungen. Bitte warte eine Stunde.';
/** Adresse eines Kontos: nur unter „Mein Konto“ mit Passwort (E-101 (1)). */
const ANM_KONTO_ADRESSE_TEXT = 'Die Adresse deines Kontos änderst du unter „Mein Konto“ mit deinem Passwort.';
/** Hinweis, wenn die Adresse eines Team-Kontos über eine Anmeldung geändert werden soll (E-63 (2)). */
const ANM_TEAM_ADRESSE_TEXT = 'Die Adresse eines Team-Kontos lässt sich hier nicht ändern. Bitte wende dich an eine BetreiberIn.';

const ANM_ESSEN = [
    'egal' => 'Keine speziellen Wünsche',
    'vegetarisch' => 'Vegetarisch',
    'kein' => 'Kein Essen',
];

/* ---- Programm (veröffentlichter Stand) ----------------------------------- */

/**
 * Workshops aus dem veröffentlichten Programm mit ihren Terminen, nach dem
 * ersten Termin sortiert: [['id','kuerzel','titel','ort','termine' => [...]]].
 */
function anm_workshops(bool $neu = false): array
{
    $cache = ctx('anm_workshops') ?? [];
    $va = va_id();
    if (isset($cache[$va]) && !$neu) {
        return $cache[$va];
    }
    $liste = [];
    foreach (programm_veroeffentlicht()['punkte'] ?? [] as $p) {
        if ($p['typ'] !== 'workshop' || $p['termine'] === []) {
            continue;
        }
        $termine = $p['termine'];
        usort($termine, fn($a, $b) => [$a['beginn'], $a['id']] <=> [$b['beginn'], $b['id']]);
        $liste[] = ['id' => (int)$p['id'], 'kuerzel' => $p['kuerzel'], 'titel' => $p['titel'], 'ort' => $p['ort'], 'termine' => $termine];
    }
    usort($liste, fn($a, $b) => [$a['termine'][0]['beginn'], $a['kuerzel'], $a['id']] <=> [$b['termine'][0]['beginn'], $b['kuerzel'], $b['id']]);
    $cache[$va] = $liste;
    ctx_setzen('anm_workshops', $cache);
    return $liste;
}

/** Termin mit Workshop-Angaben oder null: ['id','beginn','ende','plaetze','workshop' => [...]]. */
function anm_termin(int $terminId): ?array
{
    foreach (anm_workshops() as $w) {
        foreach ($w['termine'] as $t) {
            if ((int)$t['id'] === $terminId) {
                return $t + ['workshop' => $w];
            }
        }
    }
    return null;
}

/** „WS 01 Atemweg. Plan B. · 19:30–20:15" bzw. „das Wintersymposium" */
function anm_termin_text(int $terminId): string
{
    if ($terminId === 0) {
        return 'Platz beim ' . va_kurz();
    }
    $t = anm_termin($terminId);
    if ($t === null) {
        return 'Workshop-Termin (nicht mehr im Programm)';
    }
    return programm_name($t['workshop']) . ' · ' . $t['beginn'] . '–' . $t['ende'];
}

/* ---- Plätze zählen ------------------------------------------------------- */

/** Vergebene Plätze (fest und offene Angebote). Termin 0 = Symposium. */
function anm_belegt(int $terminId): int
{
    return db_zahl("SELECT COUNT(*) FROM platz WHERE veranstaltung_id = ? AND termin_id = ? AND status IN ('fest','angebot')", [va_id(), $terminId]);
}

function anm_wartend(int $terminId): int
{
    return db_zahl("SELECT COUNT(*) FROM platz WHERE veranstaltung_id = ? AND termin_id = ? AND status = 'warte'", [va_id(), $terminId]);
}

/**
 * Zahlen aller Termine in einer Abfrage, nur zum Anzeigen (AP-30, C-4):
 * [Termin-ID => ['belegt', 'warte', 'warte_bestaetigt', 'warte_bereit', 'angebote']];
 * warte_bereit: kommt für einen freien Platz infrage (ANM_WARTE_SQL). Termine ohne Plätze fehlen. $bg zählt nur eine Berufsgruppe. Prüfungen unter der Sperre
 * lesen frisch mit anm_belegt().
 */
function anm_termin_zahlen(string $bg = ''): array
{
    $zahlen = [];
    foreach (db_zeilen(
        "SELECT p.termin_id, SUM(p.status IN ('fest','angebot')) AS belegt, SUM(p.status = 'warte') AS warte,
                SUM(p.status = 'warte' AND a.status = 'bestaetigt') AS warte_bestaetigt,
                SUM(p.status = 'warte' AND a.status = 'bestaetigt' AND (p.termin_id = 0 OR s.id IS NOT NULL)) AS warte_bereit, SUM(p.status = 'angebot') AS angebote
         FROM platz p LEFT JOIN anmeldung a ON a.id = p.anmeldung_id
         LEFT JOIN platz s ON s.anmeldung_id = p.anmeldung_id AND s.termin_id = 0 AND s.status = 'fest' WHERE p.veranstaltung_id = ?" . ($bg !== '' ? ' AND a.berufsgruppe = ?' : '') . ' GROUP BY p.termin_id',
        $bg !== '' ? [va_id(), $bg] : [va_id()]
    ) as $z) {
        $zahlen[(int)$z['termin_id']] = ['belegt' => (int)$z['belegt'], 'warte' => (int)$z['warte'], 'warte_bestaetigt' => (int)$z['warte_bestaetigt'],
            'warte_bereit' => (int)$z['warte_bereit'], 'angebote' => (int)$z['angebote']];
    }
    return $zahlen;
}

/** Plätze insgesamt; null = unbegrenzt (Gesamtkapazität 0). */
function anm_kapazitaet(int $terminId): ?int
{
    if ($terminId === 0) {
        $k = va_zahl('veranstaltung_kapazitaet');
        return $k > 0 ? $k : null;
    }
    $t = anm_termin($terminId);
    return $t === null ? 0 : (int)$t['plaetze'];
}

function anm_frei(int $terminId): int
{
    $k = anm_kapazitaet($terminId);
    return $k === null ? PHP_INT_MAX : max(0, $k - anm_belegt($terminId));
}

/**
 * Bedingung für Warte-Einträge, die für einen Platz infrage kommen (Tabellen
 * platz p, anmeldung a): bestätigt, bei Workshops mit Platz beim Symposium.
 */
const ANM_WARTE_SQL = "p.veranstaltung_id = ? AND p.termin_id = ? AND p.status = 'warte' AND a.status = 'bestaetigt'
    AND (p.termin_id = 0 OR EXISTS (SELECT 1 FROM platz s WHERE s.anmeldung_id = p.anmeldung_id AND s.termin_id = 0 AND s.status = 'fest'))";

/**
 * Plätze, die sich jemand selbst nehmen kann (E-98 (1)): Wer auf der Warteliste
 * steht, geht vor – auch nach der Nachrück-Grenze, wenn das Team vergibt. Für
 * Neue zählen alle Wartenden, mit $eigen (eigener Warte-Eintrag) nur die davor.
 * $frei: freie Plätze, wenn schon bekannt (sonst anm_frei()).
 */
function anm_frei_selbst(int $terminId, ?array $eigen = null, ?int $frei = null): int
{
    $frei ??= anm_frei($terminId);
    if ($frei <= 0 || $frei === PHP_INT_MAX) {
        return $frei;
    }
    $davor = $eigen !== null ? ' AND (p.seit < ? OR (p.seit = ? AND p.id < ?))' : '';
    return max(0, $frei - db_zahl('SELECT COUNT(*) FROM platz p JOIN anmeldung a ON a.id = p.anmeldung_id WHERE ' . ANM_WARTE_SQL . $davor,
        [va_id(), $terminId, ...($eigen !== null ? [$eigen['seit'], $eigen['seit'], $eigen['id']] : [])]));
}

/** Platz auf der Warteliste: [position, gesamt]. */
function anm_position(array $platz): array
{
    $vor = db_zahl(
        "SELECT COUNT(*) FROM platz WHERE veranstaltung_id = ? AND termin_id = ? AND status = 'warte' AND (seit < ? OR (seit = ? AND id < ?))",
        [$platz['veranstaltung_id'], $platz['termin_id'], $platz['seit'], $platz['seit'], $platz['id']]
    );
    return [$vor + 1, anm_wartend((int)$platz['termin_id'])];
}

/* ---- Zeiträume und Stichtage (E-31) -------------------------------------- */

/** Beginn der Veranstaltung in UTC. */
function anm_beginn_utc(): string
{
    return (string)lokal_nach_utc(va('veranstaltung_datum') . ' ' . (va('veranstaltung_beginn') ?: '00:00'));
}

/** Beginn eines Workshop-Termins als Unix-Zeit; 0 = Beginn der Veranstaltung. null, wenn es den Termin nicht gibt. */
function anm_termin_beginn_ts(int $terminId): ?int
{
    if ($terminId === 0) {
        return db_ts(anm_beginn_utc());
    }
    $t = anm_termin($terminId);
    return $t === null ? null : db_ts((string)lokal_nach_utc(va('veranstaltung_datum') . ' ' . $t['beginn']));
}

/** Anmeldeschluss in UTC (leer in den Einstellungen: Beginn der Veranstaltung). */
function anm_schluss_utc(): string
{
    return va('anmeldung_ende') !== '' ? va('anmeldung_ende') : anm_beginn_utc();
}

/** 'vorher', 'offen', 'vorbei' oder 'geschlossen' (keine Veranstaltung, Review B-10). */
function anm_zeitraum(?int $jetzt = null): string
{
    $jetzt ??= time();
    // Keine Veranstaltung (Review B-10): geschlossen
    if (va_keine()) {
        return 'geschlossen';
    }
    // Nur die aktuelle Veranstaltung nimmt Anmeldungen an (E-58)
    $status = va_zeile()['status'] ?? 'aktuell';
    if ($status !== 'aktuell') {
        return $status === 'abgeschlossen' ? 'vorbei' : 'vorher';
    }
    if ($jetzt < db_ts(va('anmeldung_start'))) {
        return 'vorher';
    }
    return $jetzt < db_ts(anm_schluss_utc()) ? 'offen' : 'vorbei';
}

/** Letzter Tag (JJJJ-MM-TT), an dem Teilnehmende das noch selbst ändern können. */
function anm_stichtag(string $schluessel): string
{
    $tag = va($schluessel);
    return $tag !== '' ? $tag : va('veranstaltung_datum');
}

function anm_heute(?int $jetzt = null): string
{
    return (new DateTimeImmutable('@' . ($jetzt ?? time())))->setTimezone(new DateTimeZone(ANZEIGE_ZEITZONE))->format('Y-m-d');
}

/** Ist die Änderung für Teilnehmende noch offen? stichtag_workshop, stichtag_essen, stichtag_storno */
function anm_frist_offen(string $schluessel, ?int $jetzt = null): bool
{
    return anm_heute($jetzt) <= anm_stichtag($schluessel);
}

/** Bis zu diesem Zeitpunkt (UTC) dürfen Nachrück-Angebote laufen (E-19). */
function anm_grenze_ts(): int
{
    $tag = (new DateTimeImmutable(va('veranstaltung_datum'), new DateTimeZone(ANZEIGE_ZEITZONE)))->modify('-' . va_zahl('nachrueck_grenze_tage') . ' days');
    return $tag->getTimestamp();
}

/* ---- Eingaben prüfen ----------------------------------------------------- */

/** Persönliche Angaben prüfen (ohne Workshop-Wahl). */
function anm_daten_pruefen(array $e): array
{
    $f = [];
    $s = fn(string $k) => is_string($e[$k] ?? null) ? text_zeile($e[$k]) : '';
    $w = [
        'vorname' => $s('vorname'), 'nachname' => $s('nachname'), 'email' => mb_strtolower($s('email')),
        'berufsgruppe' => $s('berufsgruppe'), 'beruf_sonstige' => $s('beruf_sonstige'), 'institution' => $s('institution'),
        'efn' => preg_replace('/[\s-]/', '', $s('efn')) ?? '', 'essen' => $s('essen'),
    ];
    foreach (['vorname' => 'Vorname', 'nachname' => 'Nachname'] as $k => $t) {
        if ($w[$k] === '') {
            $f[$k] = "Bitte gib deinen {$t}n an.";
        } elseif (mb_strlen($w[$k]) > 80) {
            $f[$k] = "$t: höchstens 80 Zeichen.";
        } elseif (name_mit_link($w[$k])) {
            $f[$k] = NAME_LINK_TEXT;
        }
    }
    if (mail_adresse($w['email']) === null) {
        $f['email'] = 'Diese E-Mail-Adresse sieht nicht wie eine Adresse aus.';
    }
    $gruppen = va_liste('berufsgruppen');
    if (!in_array($w['berufsgruppe'], $gruppen, true)) {
        $f['berufsgruppe'] = 'Bitte wähle eine Berufsgruppe.';
    }
    if (mb_strtolower($w['berufsgruppe']) !== 'sonstige') {
        $w['beruf_sonstige'] = '';
    } elseif (mb_strlen($w['beruf_sonstige']) > 80) {
        $f['beruf_sonstige'] = 'Höchstens 80 Zeichen.';
    }
    if ($w['institution'] === '') {
        $f['institution'] = 'Bitte gib deine Klinik oder Institution an.';
    } elseif (mb_strlen($w['institution']) > 160) {
        $f['institution'] = 'Höchstens 160 Zeichen.';
    }
    // Bausteine der Veranstaltung (E-58): ohne Essen kein Essen, ohne Fortbildungspunkte keine EFN
    if (!va_an('mit_essen')) {
        $w['essen'] = 'kein';
    }
    // EFN nur bei der ersten Berufsgruppe (ÄrztIn), freiwillig (E-22)
    if ($w['berufsgruppe'] !== ($gruppen[0] ?? null) || !va_an('mit_cme')) {
        $w['efn'] = '';
    } elseif ($w['efn'] !== '' && !efn_gueltig($w['efn'])) {
        $f['efn'] = 'Diese EFN stimmt nicht: 15 Ziffern, die letzte ist eine Prüfziffer. Lass das Feld leer, wenn du sie gerade nicht zur Hand hast.';
    }
    if (!isset(ANM_ESSEN[$w['essen']])) {
        $f['essen'] = 'Bitte wähle eine Möglichkeit zum Essen.';
    }
    return ['werte' => $w, 'fehler' => $f];
}

/** Workshop-Wahl aus dem Formular: ws[<workshop>] = <termin> (fester Platz), wl[] = <termin> (Warteliste). */
function anm_wahl_lesen(array $e): array
{
    $fest = [];
    foreach ((array)($e['ws'] ?? []) as $wid => $tid) {
        if (is_scalar($tid) && (int)$tid > 0) {
            $fest[(int)$wid] = (int)$tid;
        }
    }
    $warte = [];
    foreach ((array)($e['wl'] ?? []) as $tid) {
        if (is_scalar($tid) && (int)$tid > 0) {
            $warte[(int)$tid] = (int)$tid;
        }
    }
    return ['fest' => $fest, 'warte' => array_values($warte)];
}

function anm_ueberschneiden(array $a, array $b): bool
{
    return $a['beginn'] < $b['ende'] && $b['beginn'] < $a['ende'];
}

/**
 * Wahl prüfen (E-20, E-38): je Workshop ein fester Termin, feste Termine ohne
 * Überschneidung, neue feste Plätze nur mit freiem Platz, der nicht schon
 * Wartenden zusteht (E-98 (1)), Warteliste nur für Termine ohne solchen Platz,
 * Limit (Workshops mit Platz oder Warteliste) und Pflicht.
 * $bisher: Plätze, die die Person schon hat (bei Änderungen).
 */
function anm_wahl_pruefen(array $wahl, array $bisher = [], bool $team = false, bool $ueberbuchen = false): array
{
    // $team: Änderung durch das Team (AP-5) – ohne Limit und Pflicht, volle Termine nur mit $ueberbuchen
    $f = [];
    $eigenFest = [];
    $eigenWarte = [];
    $angebote = []; // Workshops mit offenem Angebot: es bleibt beim Ändern stehen und zählt mit
    foreach ($bisher as $p) {
        if ($p['status'] === 'angebot') {
            $t = anm_termin((int)$p['termin_id']);
            if ($t !== null) {
                $angebote[(int)$t['workshop']['id']] = true;
            }
        } elseif ($p['status'] === 'fest') {
            $eigenFest[(int)$p['termin_id']] = true;
        } elseif ($p['status'] === 'warte') {
            $eigenWarte[(int)$p['termin_id']] = $p;
        }
    }
    $feste = [];
    foreach ($wahl['fest'] as $wid => $tid) {
        $t = anm_termin($tid);
        if ($t === null || (int)$t['workshop']['id'] !== (int)$wid) {
            $f[] = 'Ein gewählter Termin ist nicht mehr im Programm. Bitte wähle neu.';
            continue;
        }
        if (empty($eigenFest[$tid]) && ($team ? anm_frei($tid) : anm_frei_selbst($tid, $eigenWarte[$tid] ?? null)) <= 0) {
            if (!$team && anm_frei($tid) > 0) {
                $f[] = 'Bei ' . anm_termin_text($tid) . ' warten schon andere, sie gehen vor. Du kannst dich dafür auf die Warteliste setzen.';
            } elseif (!$team) {
                $f[] = anm_termin_text($tid) . ' ist inzwischen voll. Du kannst dich dafür auf die Warteliste setzen.';
            } elseif (!$ueberbuchen) {
                $f[] = anm_termin_text($tid) . ' ist voll (' . anm_belegt($tid) . ' / ' . anm_kapazitaet($tid) . '). Zum Überbuchen „Überbuchen bestätigen“ ankreuzen.';
            }
        }
        $feste[] = $t;
    }
    for ($i = 0; $i < count($feste); $i++) {
        for ($j = $i + 1; $j < count($feste); $j++) {
            if (anm_ueberschneiden($feste[$i], $feste[$j])) {
                $f[] = anm_termin_text((int)$feste[$i]['id']) . ' und ' . anm_termin_text((int)$feste[$j]['id']) . ' überschneiden sich. Wähle einen davon.';
            }
        }
    }
    $workshops = array_fill_keys(array_keys($wahl['fest']), true) + $angebote;
    foreach ($wahl['warte'] as $tid) {
        $t = anm_termin($tid);
        if ($t === null) {
            $f[] = 'Ein Termin auf deiner Warteliste ist nicht mehr im Programm.';
            continue;
        }
        if (($wahl['fest'][(int)$t['workshop']['id']] ?? 0) === $tid) {
            continue; // fester Platz und Warteliste für denselben Termin: der feste zählt
        }
        if (!$team && empty($eigenWarte[$tid]) && anm_frei_selbst($tid) > 0) {
            $f[] = anm_termin_text($tid) . ' hat noch freie Plätze – wähle ihn als festen Termin statt der Warteliste.';
        }
        $workshops[(int)$t['workshop']['id']] = true;
    }
    $limit = va_zahl('workshop_limit');
    if ($team) {
        return array_values(array_unique($f));
    }
    if ($limit > 0 && count($workshops) > $limit) {
        $f[] = "Du kannst höchstens $limit " . ($limit === 1 ? 'Workshop' : 'Workshops') . ' wählen (feste Plätze und Wartelisten zusammen).' . ($angebote !== [] ? ' Dein offenes Angebot zählt mit: Lehne es ab, wenn du es nicht brauchst.' : '');
    }
    if (va('workshop_pflicht') === 'pflicht' && $workshops === [] && anm_workshops() !== []) {
        $f[] = 'Bitte wähle mindestens einen Workshop (oder setz dich auf eine Warteliste).';
    }
    return array_values(array_unique($f));
}

/* ---- Sperre -------------------------------------------------------------- */

/**
 * Alle Platzvergaben nacheinander (R-04): eine MySQL-Sperre, darin eine
 * Transaktion. Die Sperre wird vor der Transaktion geholt, damit die
 * Transaktion den Stand nach der vorigen Vergabe sieht. Hält diese Anfrage die
 * Sperre schon, läuft $fn in derselben Transaktion mit (AP-30).
 */
function anm_sperre(callable $fn): mixed
{
    if (ctx('platzsperre') === true) {
        return $fn(db());
    }
    if (db()->inTransaction()) {
        throw new LogicException('anm_sperre() nicht innerhalb einer Transaktion aufrufen.');
    }
    if (!db_sperre('platz', 20)) {
        throw new RuntimeException('Platzsperre nicht erhalten.');
    }
    ctx_setzen('platzsperre', true);
    va_stand_weg(); // Kapazität und Fristen unter der Sperre frisch lesen
    try {
        return db_transaktion($fn);
    } finally {
        ctx_weg('platzsperre');
        db_sperre_frei('platz');
    }
}

/* ---- Lesen --------------------------------------------------------------- */

function anm_laden(int $id): ?array
{
    return db_zeile('SELECT * FROM anmeldung WHERE id = ?', [$id]);
}

function anm_per_email(string $email): ?array
{
    return db_zeile('SELECT * FROM anmeldung WHERE veranstaltung_id = ? AND email = ?', [va_id(), mb_strtolower(trim($email))]);
}

/** Plätze einer Anmeldung (Symposium zuerst, dann nach Uhrzeit). */
function anm_plaetze(int $anmId): array
{
    return anm_plaetze_sortieren(db_zeilen('SELECT * FROM platz WHERE anmeldung_id = ?', [$anmId]));
}

/**
 * Plätze aller Anmeldungen der Veranstaltung (Exporte, AP-30, C-5):
 * [Anmeldung-ID => Plätze wie anm_plaetze()]. Einträge auf der Warteliste
 * bringen 'position' mit, wie anm_position().
 */
function anm_plaetze_alle(): array
{
    $je = [];
    $vor = [];
    foreach (db_zeilen('SELECT * FROM platz WHERE veranstaltung_id = ? ORDER BY seit, id', [va_id()]) as $p) {
        if ($p['status'] === 'warte') {
            $vor[$p['termin_id']] = ($vor[$p['termin_id']] ?? 0) + 1;
            $p['position'] = [$vor[$p['termin_id']], 0];
        }
        $je[(int)$p['anmeldung_id']][] = $p;
    }
    foreach ($je as &$liste) {
        foreach ($liste as &$p) {
            if (isset($p['position'])) {
                $p['position'][1] = $vor[$p['termin_id']];
            }
        }
        unset($p);
        $liste = anm_plaetze_sortieren($liste);
    }
    unset($liste);
    return $je;
}

function anm_plaetze_sortieren(array $liste): array
{
    usort($liste, function ($a, $b) {
        $ta = (int)$a['termin_id'] === 0 ? '' : (anm_termin((int)$a['termin_id'])['beginn'] ?? '99');
        $tb = (int)$b['termin_id'] === 0 ? '' : (anm_termin((int)$b['termin_id'])['beginn'] ?? '99');
        return [$ta, $a['id']] <=> [$tb, $b['id']];
    });
    return $liste;
}

/** Status beim Symposium: 'fest', 'warte', 'angebot' oder null. */
function anm_symposium_status(int $anmId): ?string
{
    $s = db_wert('SELECT status FROM platz WHERE anmeldung_id = ? AND termin_id = 0', [$anmId]);
    return $s === null ? null : (string)$s;
}

/**
 * Ein Platz als Text: „WS 01 … · 19:30–20:15: Platz bestätigt". Ein fester Platz
 * einer unbestätigten Anmeldung ($bestaetigt = false) ist nur reserviert (E-98 (4)).
 */
function anm_platz_zeile(array $p, bool $bestaetigt = true): array
{
    $text = anm_termin_text((int)$p['termin_id']);
    switch ($p['status']) {
        case 'fest':
            $st = $bestaetigt ? 'Platz bestätigt' : 'reserviert, noch nicht bestätigt';
            break;
        case 'angebot':
            $st = 'Platzangebot – annehmen bis ' . datum_zeit_text($p['angebot_bis']);
            break;
        default:
            [$pos, $von] = $p['position'] ?? anm_position($p);
            $st = "Warteliste · Platz $pos von $von";
    }
    return ['text' => $text, 'status' => $st];
}

/** Übersicht als Text für Mails. */
function anm_uebersicht_text(int $anmId): string
{
    $a = anm_laden($anmId);
    if ($a === null) {
        return '';
    }
    $z = ['Deine Anmeldung (Nr. ' . anm_nummer((int)$a['id']) . '):', ''];
    foreach (anm_plaetze($anmId) as $p) {
        $r = anm_platz_zeile($p, $a['status'] === 'bestaetigt');
        $z[] = '- ' . $r['text'] . ': ' . $r['status'];
    }
    $z[] = '- Essen: ' . (ANM_ESSEN[$a['essen']] ?? $a['essen']);
    $z[] = '';
    $z[] = 'Datum: ' . tag_text(va('veranstaltung_datum')) . ', ' . va('veranstaltung_beginn') . '–' . va('veranstaltung_ende') . (va('veranstaltung_ort') !== '' ? ', ' . va('veranstaltung_ort') : '');
    if (va_adresse_text() !== '') {
        $z[] = 'Adresse: ' . va_adresse_text();
    }
    return implode("\n", $z);
}

/* ---- Einmal-Links -------------------------------------------------------- */

function anm_link_erzeugen(int $anmId, string $zweck, int $bisTs, ?string $neueEmail = null): string
{
    $jetzt = time();
    return link_erzeugen('anmeldung', $anmId, $zweck, $bisTs - $jetzt, $neueEmail !== null ? ['neue_email' => $neueEmail] : [], $jetzt);
}

/**
 * Einmal-Link anlegen und in einer Mail schicken. Die Vorlage bekommt Vorname,
 * Link und Gültigkeit, $daten ergänzt den Rest.
 */
function anm_link_senden(array $a, string $zweck, string $vorlage, int $bisTs, array $daten = [], int $prio = MAIL_PRIO_SYSTEM): void
{
    mail_vorlage_einreihen($a['email'], $vorlage, [
        'vorname' => $a['vorname'], 'link' => anm_link_url(anm_link_erzeugen((int)$a['id'], $zweck, $bisTs)), 'gueltig' => datum_zeit_text(db_zeit($bisTs)),
    ] + $daten, $prio);
}

/** Mail mit Bestätigungslink und Übersicht; der Link gilt bis zur Frist der Anmeldung (Standard: die gespeicherte). */
function anm_bestaetigung_senden(array $a, ?int $bisTs = null): void
{
    $bisTs ??= db_ts($a['bestaetigen_bis']);
    anm_link_senden($a, 'bestaetigen', 'bestaetigen', $bisTs, ['uebersicht' => anm_uebersicht_text((int)$a['id'])]);
}

function anm_link_url(string $token): string
{
    return link_url('anmeldung', $token);
}

/** Gültigen Link finden (ohne ihn zu verbrauchen) oder null. */
function anm_link_finden(string $token, ?int $jetzt = null): ?array
{
    return link_finden('anmeldung', $token, null, $jetzt);
}

/** Frühere bestätigte Anmeldung dieser Adresse bei einer anderen Veranstaltung (Daten noch vorhanden) oder null. */
function anm_frueher_per_email(string $email): ?array
{
    return db_zeile(
        "SELECT * FROM anmeldung WHERE email = ? AND veranstaltung_id <> ? AND status = 'bestaetigt' ORDER BY id DESC LIMIT 1",
        [mb_strtolower(trim($email)), va_id()]
    );
}

/** Link „Daten übernehmen“ an Wiederkehrende ohne Konto (E-58): öffnet die Anmeldung mit den früheren Angaben. */
function anm_uebernehmen_senden(int $alteAnmId, ?int $jetzt = null, ?array $zert = null): void
{
    $a = anm_laden($alteAnmId);
    if ($a === null) {
        return;
    }
    $bis = ($jetzt ?? time()) + ANM_LINK_GUELTIG_S;
    anm_link_senden($a, 'uebernehmen', 'uebernehmen', $bis, ['bescheinigung' => anm_bescheinigung_link($zert, $bis)]);
}

/** Wie lange die Vorlage „Daten übernehmen“ in der Sitzung gilt (Minuten, Review B-13). */
const ANM_VORLAGE_MIN = 30;

/**
 * Vorlage fürs Anmeldeformular aus einer früheren Anmeldung (nach dem Link
 * „Daten übernehmen“) oder null. Der Sitzungseintrag gilt 30 Minuten; danach
 * und nach dem Absenden (anmelden.php) ist er weg.
 */
function anm_vorlage(?int $jetzt = null): ?array
{
    $s = $_SESSION[SITZUNG_SCHLUESSEL_ANM_VORLAGE] ?? null;
    if (!is_array($s) || !isset($s['id'], $s['zeit']) || (int)$s['zeit'] < ($jetzt ?? time()) - ANM_VORLAGE_MIN * 60) {
        unset($_SESSION[SITZUNG_SCHLUESSEL_ANM_VORLAGE]);
        return null;
    }
    $a = anm_laden((int)$s['id']);
    if ($a === null) {
        return null;
    }
    return ['vorname' => $a['vorname'], 'nachname' => $a['nachname'], 'email' => $a['email'], 'berufsgruppe' => $a['berufsgruppe'],
        'beruf_sonstige' => $a['beruf_sonstige'], 'institution' => $a['institution'], 'efn' => (string)$a['efn'], 'essen' => $a['essen']];
}

/**
 * Bestätigungs-Mail einer unbestätigten Anmeldung erneut schicken (Erinnerung
 * durch das Team, AP-24, E-86 (5)): neuer Link, die Frist läuft ab jetzt neu
 * (Einstellung anmeldung_bestaetigung_h), der bisherige Link gilt nicht mehr.
 */
function anm_bestaetigung_erneut(int $anmId, ?int $durch = null, ?int $jetzt = null): ?string
{
    $jetzt ??= time();
    $a = anm_laden($anmId);
    if ($a === null || $a['status'] !== 'unbestaetigt') {
        return 'Diese Anmeldung ist schon bestätigt oder gibt es nicht mehr.';
    }
    $bis = $jetzt + va_zahl('anmeldung_bestaetigung_h') * 3600;
    db_ausfuehren('UPDATE anmeldung SET bestaetigen_bis = ?, geaendert_am = ? WHERE id = ?', [db_zeit($bis), db_zeit($jetzt), $anmId]);
    link_loeschen('anmeldung', $anmId, 'bestaetigen');
    anm_bestaetigung_senden($a, $bis);
    audit_schreiben('anmeldung', 'Bestätigungs-Mail vom Team erneut geschickt', $durch, ['anmeldung' => $anmId]);
    return null;
}

/**
 * Anmeldung bestätigen – über den Link oder von Hand durch das Team ($durch):
 * Status, Links zum Bestätigen weg, Angebote für die eigenen Wartelisten, Mail
 * mit Übersicht. Muss in anm_sperre() laufen.
 */
function anm_bestaetigen(int $anmId, int $jetzt, ?int $durch = null, bool $mail = true): void
{
    db_ausfuehren("UPDATE anmeldung SET status = 'bestaetigt', bestaetigt_am = ?, bestaetigen_bis = NULL, geaendert_am = ? WHERE id = ?", [db_zeit($jetzt), db_jetzt(), $anmId]);
    link_loeschen('anmeldung', $anmId, 'bestaetigen');
    audit_schreiben('anmeldung', $durch === null ? 'bestätigt' : 'vom Team von Hand bestätigt' . ($mail ? '' : ' (ohne Mail)'), $durch, ['anmeldung' => $anmId]);
    // Wer jetzt bestätigt ist, kann Angebote für seine Wartelisten bekommen
    foreach (db_zeilen("SELECT termin_id FROM platz WHERE anmeldung_id = ? AND status = 'warte'", [$anmId]) as $p) {
        anm_nachruecken((int)$p['termin_id'], $jetzt);
    }
    if ($mail) {
        anm_bestaetigt_senden(anm_laden($anmId));
    }
}

/** Mail an frisch Bestätigte: „bestätigt“ mit Platz beim Symposium, sonst „Warteliste“ (AP-30). */
function anm_bestaetigt_senden(array $a): void
{
    $id = (int)$a['id'];
    mail_vorlage_einreihen($a['email'], anm_symposium_status($id) === 'fest' ? 'bestaetigt' : 'warteliste', ['vorname' => $a['vorname'], 'uebersicht' => anm_uebersicht_text($id)]);
}

/** Meldung auf der Seite nach dem Bestätigen, passend zu anm_bestaetigt_senden(). */
function anm_bestaetigt_text(int $anmId): string
{
    return anm_symposium_status($anmId) === 'fest' ? 'Danke, deine Anmeldung ist bestätigt.' : ANM_WARTELISTE_TEXT;
}

/** Für alle, die ohne Platz beim Symposium angemeldet sind (AP-30). */
const ANM_WARTELISTE_TEXT = 'Deine Anmeldung ist bestätigt, aber alle Plätze sind vergeben: Du stehst auf der Warteliste. Wird ein Platz frei, bekommst du ein Angebot per Mail.';

/**
 * Zugangslink per Mail (Einstieg „Link per Mail“ und bei doppelter Anmeldung),
 * im Kontext der Veranstaltung der Anmeldung. $frueher: Anmeldung einer anderen
 * Veranstaltung mit Bescheinigung, deren Link mit in die Mail kommt (AP-30).
 */
function anm_zugang_senden(int $anmId, string $vorlage = 'zugang', ?int $jetzt = null, ?array $frueher = null): void
{
    $a = anm_laden($anmId);
    if ($a === null) {
        return;
    }
    $bis = ($jetzt ?? time()) + ANM_LINK_GUELTIG_S;
    va_mit((int)$a['veranstaltung_id'], fn() => anm_link_senden($a, 'zugang', $vorlage, $bis, ['vorbei' => va_abgeschlossen(), 'bescheinigung' => anm_bescheinigung_link($frueher, $bis)]));
}

/** Name der Veranstaltung und Zugangslink zu einer früheren Bescheinigung für die Mails „zugang“ und „uebernehmen“. */
function anm_bescheinigung_link(?array $frueher, int $bis): ?array
{
    return $frueher === null ? null : ['name' => va_mit((int)$frueher['veranstaltung_id'], 'va_kurz'), 'link' => anm_link_url(anm_link_erzeugen((int)$frueher['id'], 'zugang', $bis))];
}

/**
 * „Link per Mail“ unter „Meine Anmeldung“: Link zur Anmeldung der aktuellen
 * Veranstaltung, ohne sie zur letzten Bescheinigung oder – solange die Anmeldung
 * offen ist – zum Formular mit den früheren Angaben (E-58). Wer mehreres hat,
 * bekommt es in einer Mail. Unbekannte Adressen: keine Mail (R-03).
 */
function anm_link_anfordern(string $email, ?int $jetzt = null): void
{
    $a = anm_per_email($email);
    $zert = zertifikat_frueher_per_email($email);
    if ($a !== null) {
        anm_zugang_senden((int)$a['id'], 'zugang', $jetzt, $zert);
    } elseif (anm_zeitraum($jetzt) === 'offen' && ($frueher = anm_frueher_per_email($email)) !== null) {
        anm_uebernehmen_senden((int)$frueher['id'], $jetzt, $zert);
    } elseif ($zert !== null) {
        anm_zugang_senden((int)$zert['id'], 'zugang', $jetzt);
    }
}

/**
 * Link einlösen (einmal). Gibt ['anm' => id, 'zweck' => …, 'ton' => 'ok'|'fehler',
 * 'meldung' => …, 'konto_neu' => id|null] oder null (unbekannt, abgelaufen, benutzt) zurück.
 */
function anm_link_einloesen(string $token, ?int $jetzt = null): ?array
{
    // Im Kontext der Veranstaltung, zu der die Anmeldung gehört (E-58)
    $l = anm_link_finden($token, $jetzt);
    $va = $l !== null ? db_wert('SELECT veranstaltung_id FROM anmeldung WHERE id = ?', [$l['anmeldung_id']]) : null;
    if ($va !== null && (int)$va !== va_id()) {
        return va_mit((int)$va, fn() => anm_link_einloesen($token, $jetzt));
    }
    $jetzt ??= time();
    return anm_sperre(function () use ($token, $jetzt): ?array {
        $l = anm_link_finden($token, $jetzt);
        if ($l === null) {
            return null;
        }
        $l = link_sperren((int)$l['id']);
        if ($l === null) {
            return null;
        }
        link_verbrauchen((int)$l['id']);
        $anmId = (int)$l['anmeldung_id'];
        $a = anm_laden($anmId);
        if ($a === null) {
            return null;
        }
        $meldung = null;
        $ton = 'ok';
        $kontoNeu = null;
        if ($l['zweck'] === 'bestaetigen' && $a['status'] === 'unbestaetigt') {
            anm_bestaetigen($anmId, $jetzt);
            // Häkchen „Newsletter“: eigene Bestätigungsmail (AP-7, E-52)
            nl_aus_anmeldung($anmId);
            $meldung = anm_bestaetigt_text($anmId);
            // Konto: gewünscht beim Anmelden → anlegen; ein fertiges Konto wird unten verknüpft (E-48, E-54)
            if ((int)$a['konto_wunsch'] === 1) {
                $kontoNeu = tk_anlegen_aus_anmeldung($anmId);
            }
        } elseif ($l['zweck'] === 'email') {
            $meldung = anm_adresse_hindernis($a, (string)$l['neue_email']);
            if ($meldung !== null) {
                $ton = 'fehler';
            } else {
                if ($a['konto_id'] !== null) {
                    tk_adresse_hinweis(konto_laden((int)$a['konto_id']));
                    konto_adresse_setzen((int)$a['konto_id'], (string)$l['neue_email'], true); // samt dieser Anmeldung
                } else {
                    anm_adresse_setzen($anmId, (string)$l['neue_email']);
                }
                audit_schreiben('anmeldung', 'neue E-Mail-Adresse bestätigt', null, ['anmeldung' => $anmId]);
                $meldung = 'Deine neue Adresse gilt ab jetzt.';
            }
        }
        // Der Link kam an der Adresse der Anmeldung an: ein fertiges Konto mit dieser Adresse gehört derselben Person (E-48, E-98 (3))
        if ($kontoNeu === null && in_array($l['zweck'], ['bestaetigen', 'zugang'], true) && ($k = tk_zu_anmeldung(anm_laden($anmId))) !== null) {
            tk_verknuepfen((int)$k['id'], $l['zweck'] === 'bestaetigen');
        }
        return ['anm' => $anmId, 'zweck' => $l['zweck'], 'ton' => $ton, 'meldung' => $meldung, 'konto_neu' => $kontoNeu];
    });
}

/**
 * Warum die Anmeldung $a die Adresse $neu nicht bekommen kann (Text für die
 * Person, die den Link an $neu geöffnet hat) oder null.
 */
function anm_adresse_hindernis(array $a, string $neu): ?string
{
    if (anm_hat_team_konto($a)) {
        // zweite Sperre: ein Team-Konto ändert seine Adresse nie über die Anmeldung (E-63 (2))
        return ANM_TEAM_ADRESSE_TEXT . ' Deine Adresse bleibt, wie sie war.';
    }
    if (db_gibt_es('SELECT COUNT(*) FROM anmeldung WHERE veranstaltung_id = ? AND email = ? AND id <> ?', [$a['veranstaltung_id'], $neu, $a['id']])
        || ($a['konto_id'] !== null && konto_adresse_belegt((int)$a['konto_id'], $neu))) {
        return 'Diese Adresse gehört schon zu einer anderen Anmeldung. Deine Adresse bleibt, wie sie war.';
    }
    $k = konto_per_email($neu);
    // Ein noch unbestätigtes Konto hindert nur, wenn das eigene Konto dieselbe Adresse bekäme
    if ($k !== null && (int)$k['id'] !== (int)$a['konto_id'] && ($a['konto_id'] !== null || $k['email_bestaetigt_am'] !== null || konto_ist_team($k))) {
        return 'Für diese Adresse gibt es schon ein Konto. Die Adresse der Anmeldung bleibt, wie sie war. Schreib uns, wenn beides zu dir gehört.';
    }
    return null;
}

/* ---- Anmelden ------------------------------------------------------------ */

/** Geprüfte Angaben (anm_daten_pruefen) als Spalten der Tabelle anmeldung. */
function anm_spalten(array $w): array
{
    return ['vorname' => $w['vorname'], 'nachname' => $w['nachname'], 'email' => $w['email'], 'berufsgruppe' => $w['berufsgruppe'], 'beruf_sonstige' => $w['beruf_sonstige'],
        'institution' => $w['institution'], 'efn' => $w['efn'] !== '' ? $w['efn'] : null, 'essen' => $w['essen']];
}

/**
 * Neue Anmeldung anlegen. Gibt zurück:
 *   ['art' => 'neu', 'id' => …, 'warteliste' => bool]
 *   ['art' => 'vorhanden', 'id' => …]   (Adresse schon angemeldet, E-46)
 *   ['art' => 'fehler', 'fehler' => [...]] (Wahl nicht mehr möglich, z. B. Termin voll)
 */
/* $newsletter: Häkchen „Newsletter der Reihe“; $w['nl_interessen']: Allgäu Akut mit Interessen ('' = nein, AP-19). */
function anm_anlegen(array $w, array $wahl, bool $newsletter, ?int $jetzt = null, bool $kontoWunsch = false, ?array $konto = null): array
{
    $jetzt ??= time();
    if (va_keine()) {
        return ['art' => 'fehler', 'fehler' => ['_' => 'Derzeit gibt es keine Veranstaltung, zu der du dich anmelden kannst.']]; // Review B-10
    }
    // Eingeloggt mit bestätigtem Konto und gleicher Adresse: keine zweite Bestätigung nötig (AP-4b)
    // Team-Konten gelten als bestätigt (Adresse über die Einladung bewiesen, ein Konto für alles, E-54)
    $vomKonto = $konto !== null && ($konto['email_bestaetigt_am'] !== null || konto_ist_team($konto)) && $konto['email'] === $w['email'];
    return anm_sperre(function () use ($w, $wahl, $newsletter, $jetzt, $kontoWunsch, $konto, $vomKonto): array {
        $vorhanden = anm_per_email($w['email']);
        if ($vorhanden !== null) {
            return ['art' => 'vorhanden', 'id' => (int)$vorhanden['id']];
        }
        $warteliste = anm_frei_selbst(0) <= 0; // wer schon wartet, geht vor (E-98 (1))
        if ($warteliste) {
            // Auf der Warteliste des Symposiums noch keine Workshops (Admin 2026-10-29)
            $wahl = ['fest' => [], 'warte' => []];
        } else {
            $f = anm_wahl_pruefen($wahl);
            if ($f !== []) {
                return ['art' => 'fehler', 'fehler' => $f];
            }
        }
        $jetztDb = db_zeit($jetzt);
        $bis = $jetzt + va_zahl('anmeldung_bestaetigung_h') * 3600;
        $id = db_einfuegen('anmeldung', anm_spalten($w) + [
            'veranstaltung_id' => va_id(), 'konto_id' => $vomKonto ? (int)$konto['id'] : null,
            'newsletter' => $newsletter ? 1 : 0, 'nl_interessen' => nl_interessen(explode(',', (string)($w['nl_interessen'] ?? ''))),
            'konto_wunsch' => $kontoWunsch && !$vomKonto ? 1 : 0,
            'status' => $vomKonto ? 'bestaetigt' : 'unbestaetigt', 'bestaetigen_bis' => $vomKonto ? null : db_zeit($bis),
            'einwilligung_am' => $jetztDb, 'erstellt_am' => $jetztDb, 'bestaetigt_am' => $vomKonto ? $jetztDb : null, 'geaendert_am' => $jetztDb,
        ]);
        anm_platz_anlegen($id, 0, $warteliste ? 'warte' : 'fest', $jetzt);
        foreach ($wahl['fest'] as $tid) {
            anm_platz_anlegen($id, $tid, 'fest', $jetzt);
        }
        foreach ($wahl['warte'] as $tid) {
            if (!in_array($tid, $wahl['fest'], true)) {
                anm_platz_anlegen($id, $tid, 'warte', $jetzt);
            }
        }
        if ($vomKonto) {
            if ((string)$konto['berufsgruppe'] === '') {
                konto_profil_setzen((int)$konto['id'], $w); // Angaben fürs nächste Mal, wie tk_verknuepfen()
            }
            anm_bestaetigt_senden(anm_laden($id));
            nl_aus_anmeldung($id);
        } else {
            anm_bestaetigung_senden(['id' => $id] + $w, $bis);
        }
        audit_schreiben('anmeldung', 'angelegt' . ($warteliste ? ' (Warteliste)' : ''), null, ['anmeldung' => $id]);
        return ['art' => 'neu', 'id' => $id, 'warteliste' => $warteliste, 'bestaetigt' => $vomKonto];
    });
}

function anm_platz_anlegen(int $anmId, int $terminId, string $status, int $jetzt): void
{
    $wid = $terminId === 0 ? 0 : (int)(anm_termin($terminId)['workshop']['id'] ?? 0);
    db_ausfuehren(
        'INSERT INTO platz (anmeldung_id, veranstaltung_id, termin_id, workshop_id, status, seit) VALUES (?, (SELECT veranstaltung_id FROM anmeldung WHERE id = ?), ?, ?, ?, ?)',
        [$anmId, $anmId, $terminId, $wid, $status, db_zeit($jetzt)]
    );
}

/* ---- Ändern -------------------------------------------------------------- */

/** Workshops neu setzen. Gibt eine Fehlerliste zurück (leer = gespeichert). */
function anm_workshops_setzen(int $anmId, array $wahl, ?int $jetzt = null, bool $team = false, bool $ueberbuchen = false, bool $mail = true): array
{
    $jetzt ??= time();
    return anm_sperre(function () use ($anmId, $wahl, $jetzt, $team, $ueberbuchen, $mail): array {
        if (anm_symposium_status($anmId) !== 'fest') {
            return ['Workshops kannst du wählen, sobald du einen Platz beim Symposium hast.'];
        }
        $bisher = array_values(array_filter(anm_plaetze($anmId), fn($p) => (int)$p['termin_id'] !== 0));
        $f = anm_wahl_pruefen($wahl, $bisher, $team, $ueberbuchen);
        if ($f !== []) {
            return $f;
        }
        $frei = [];
        $sollFest = array_values($wahl['fest']);
        $sollWarte = array_values(array_diff($wahl['warte'], $sollFest));
        foreach ($bisher as $p) {
            $tid = (int)$p['termin_id'];
            if ($p['status'] === 'angebot') {
                continue; // offene Angebote bleiben, bis sie angenommen, abgelehnt oder abgelaufen sind
            }
            $behalten = $p['status'] === 'fest' ? in_array($tid, $sollFest, true) : in_array($tid, $sollWarte, true);
            if (!$behalten) {
                db_ausfuehren('DELETE FROM platz WHERE id = ?', [$p['id']]);
                if ($p['status'] === 'fest') {
                    $frei[] = $tid;
                }
            }
        }
        $hat = [];
        foreach (db_zeilen('SELECT termin_id, status FROM platz WHERE anmeldung_id = ?', [$anmId]) as $p) {
            $hat[(int)$p['termin_id']] = $p['status'];
        }
        foreach ($sollFest as $tid) {
            if (($hat[$tid] ?? null) === 'warte') {
                db_ausfuehren("UPDATE platz SET status = 'fest', seit = ? WHERE anmeldung_id = ? AND termin_id = ?", [db_zeit($jetzt), $anmId, $tid]);
            } elseif (!isset($hat[$tid])) {
                anm_platz_anlegen($anmId, $tid, 'fest', $jetzt);
            }
        }
        foreach ($sollWarte as $tid) {
            if (!isset($hat[$tid])) {
                anm_platz_anlegen($anmId, $tid, 'warte', $jetzt);
            }
        }
        foreach (array_unique($frei) as $tid) {
            anm_nachruecken($tid, $jetzt);
        }
        anm_geaendert_melden($anmId, 'deine Workshops sind geändert.', $mail, $team);
        return [];
    });
}

function anm_geaendert_melden(int $anmId, string $was, bool $mail = true, bool $team = false): void
{
    $a = anm_laden($anmId);
    db_ausfuehren('UPDATE anmeldung SET geaendert_am = ? WHERE id = ?', [db_jetzt(), $anmId]);
    audit_schreiben('anmeldung', 'geändert' . ($team ? ' (Team' . ($mail ? '' : ', ohne Mail') . ')' : ''), $team ? anm_team_konto() : null, ['anmeldung' => $anmId]);
    if ($mail && $a !== null && $a['status'] === 'bestaetigt' && ($team || anm_mail_zaehlen($anmId))) {
        // „vom Team geändert“ (Admin 2026-10-29)
        $was = $team ? 'das Team hat deine Anmeldung geändert: ' . $was : $was;
        mail_vorlage_einreihen($a['email'], 'geaendert', ['vorname' => $a['vorname'], 'was' => $was, 'uebersicht' => anm_uebersicht_text($anmId)]);
    }
}

/**
 * Darf diese Anmeldung gerade noch selbst Mails auslösen (Bestätigung noch
 * einmal, Workshops, Essen; E-101 (4))? Danach wird weiter gespeichert, nur
 * ohne Mail.
 */
function anm_mail_offen(int $anmId): bool
{
    return rate_erlaubt('anm_mail', rate_merkmal('anmeldung:' . $anmId));
}

/** Eine selbst ausgelöste Mail zählen. false = Grenze erreicht, keine Mail schicken. */
function anm_mail_zaehlen(int $anmId): bool
{
    if (!anm_mail_offen($anmId)) {
        return false;
    }
    rate_misserfolg('anm_mail', rate_merkmal('anmeldung:' . $anmId));
    return true;
}

function anm_essen_setzen(int $anmId, string $essen, bool $team = false, bool $mail = true): bool
{
    if (!isset(ANM_ESSEN[$essen])) {
        return false;
    }
    db_ausfuehren('UPDATE anmeldung SET essen = ? WHERE id = ?', [$essen, $anmId]);
    anm_geaendert_melden($anmId, 'deine Essenswahl ist geändert: ' . ANM_ESSEN[$essen] . '.', $mail, $team);
    return true;
}

/**
 * Persönliche Angaben ändern. Eine neue Adresse gilt erst nach Bestätigung
 * (Link an die neue Adresse). Gibt ['fehler' => [...], 'email_link' => bool, 'email_gesperrt' => bool] zurück
 * (gesperrt: zu viele Adressänderungen, übrige Daten sind gespeichert).
 */
function anm_daten_setzen(int $anmId, array $e, ?int $jetzt = null): array
{
    $a = anm_laden($anmId);
    if ($a === null) {
        return ['fehler' => ['Die Anmeldung gibt es nicht mehr.'], 'email_link' => false, 'email_gesperrt' => false];
    }
    $r = anm_daten_pruefen($e + ['essen' => $a['essen']]);
    if ($r['fehler'] !== []) {
        return ['fehler' => $r['fehler'], 'email_link' => false, 'email_gesperrt' => false];
    }
    $w = $r['werte'];
    // Login-Adresse eines Team-Kontos nicht über die Anmeldung (E-63 (2), Review S-1)
    if ($w['email'] !== $a['email'] && anm_hat_team_konto($a)) {
        return ['fehler' => ['email' => ANM_TEAM_ADRESSE_TEXT], 'email_link' => false, 'email_gesperrt' => false];
    }
    if ($w['email'] !== $a['email'] && anm_hat_konto_passwort($a)) {
        return ['fehler' => ['email' => ANM_KONTO_ADRESSE_TEXT], 'email_link' => false, 'email_gesperrt' => false];
    }
    anm_profil_setzen($anmId, $w);
    audit_schreiben('anmeldung', 'Daten geändert', null, ['anmeldung' => $anmId]);
    $link = false;
    if ($w['email'] !== $a['email']) {
        if (!anm_adresse_aendern_erlaubt($w['email'])) {
            // Daten ohne Adresse sind gespeichert, die Adresse bleibt (Review S-2)
            return ['fehler' => [], 'email_link' => false, 'email_gesperrt' => true];
        }
        // Gleiche Antwort, ob die Adresse schon vergeben ist oder nicht; geprüft wird beim Bestätigen.
        // Nur ein offener Link je Anmeldung: ältere verfallen.
        $bis = ($jetzt ?? time()) + ANM_LINK_GUELTIG_S;
        link_loeschen('anmeldung', $anmId, 'email');
        $token = anm_link_erzeugen($anmId, 'email', $bis, $w['email']);
        mail_vorlage_einreihen($w['email'], 'email_bestaetigen', ['link' => anm_link_url($token), 'gueltig' => datum_zeit_text(db_zeit($bis))]);
        $link = true;
    }
    return ['fehler' => [], 'email_link' => $link, 'email_gesperrt' => false];
}

/**
 * Ratenschutz für Mails an eine neue Adresse (Anmeldung und Konto, Review S-2):
 * wie „Link per Mail“ je IP und je Zieladresse; jeder Versand zählt. Gibt
 * false zurück, wenn gesperrt (dann keine Mail).
 */
function anm_adresse_aendern_erlaubt(string $ziel): bool
{
    $ip = rate_merkmal_ip();
    $zielM = rate_merkmal_kennung('link:' . $ziel);
    if (!rate_erlaubt('adresse_ip', $ip) || !rate_erlaubt('link_ziel', $zielM)) {
        return false;
    }
    rate_misserfolg('adresse_ip', $ip);
    rate_misserfolg('link_ziel', $zielM);
    return true;
}

/** Ist die Anmeldung mit einem Team-Konto (admin, betreiber …) verknüpft? */
function anm_hat_team_konto(array $a): bool
{
    return $a['konto_id'] !== null && konto_ist_team(konto_laden((int)$a['konto_id']));
}

/** Gehört zur Anmeldung ein Konto mit Passwort? Dann ändert sich die Adresse nur dort (E-101 (1)). */
function anm_hat_konto_passwort(array $a): bool
{
    return $a['konto_id'] !== null && (konto_laden((int)$a['konto_id'])['passwort_hash'] ?? null) !== null;
}

/** Anmeldung stornieren: Zeile löschen (R-02), Plätze gehen ans Nachrücken. */
function anm_stornieren(int $anmId, ?int $jetzt = null, bool $mail = true): bool
{
    $jetzt ??= time();
    return anm_sperre(function () use ($anmId, $jetzt, $mail): bool {
        $a = db_zeile('SELECT * FROM anmeldung WHERE id = ? FOR UPDATE', [$anmId]);
        if ($a === null) {
            return false;
        }
        $frei = db_ids("SELECT termin_id FROM platz WHERE anmeldung_id = ? AND status IN ('fest','angebot')", [$anmId]);
        if ($mail && $a['status'] === 'bestaetigt') {
            mail_vorlage_einreihen($a['email'], 'storniert', ['vorname' => $a['vorname']]);
        }
        db_ausfuehren('DELETE FROM anmeldung WHERE id = ?', [$anmId]);
        audit_schreiben('anmeldung', 'storniert', null, ['anmeldung' => $anmId]);
        foreach ($frei as $tid) {
            anm_nachruecken($tid, $jetzt);
        }
        return true;
    });
}

/* ---- Nachrücken (E-19, E-38, E-42) --------------------------------------- */

/** Feste Plätze, die beim Annehmen eines Angebots wegfallen (gleicher Workshop oder Überschneidung). */
function anm_tausch(int $anmId, array $angebot): array
{
    $tid = (int)$angebot['termin_id'];
    if ($tid === 0) {
        return [];
    }
    $t = anm_termin($tid);
    if ($t === null) {
        return [];
    }
    $weg = [];
    foreach (db_zeilen("SELECT * FROM platz WHERE anmeldung_id = ? AND status = 'fest' AND termin_id <> 0 AND termin_id <> ?", [$anmId, $tid]) as $p) {
        $pt = anm_termin((int)$p['termin_id']);
        if ($pt === null) {
            continue;
        }
        if ((int)$pt['workshop']['id'] === (int)$t['workshop']['id']) {
            $weg[] = $p + ['grund' => 'gleicher Workshop'];
        } elseif (anm_ueberschneiden($pt, $t)) {
            $weg[] = $p + ['grund' => 'überschneidet sich zeitlich'];
        }
    }
    return $weg;
}

/**
 * Platz von der Warteliste anbieten: Frist setzen und Mail mit Link schicken.
 * Nur unter anm_sperre(); ob ein Angebot erlaubt ist, prüft der Aufrufer.
 */
function anm_angebot_senden(array $platz, array $a, int $fristTs, int $jetzt): void
{
    db_ausfuehren("UPDATE platz SET status = 'angebot', angebot_bis = ? WHERE id = ?", [db_zeit($fristTs), $platz['id']]);
    $weg = array_map(fn($x) => anm_termin_text((int)$x['termin_id']), anm_tausch((int)$a['id'], $platz));
    anm_link_senden($a, 'zugang', 'angebot', max($fristTs, $jetzt + ANM_LINK_GUELTIG_S), [
        'was' => anm_termin_text((int)$platz['termin_id']), 'frist' => datum_zeit_text(db_zeit($fristTs)),
        'tausch' => $weg === [] ? '' : 'Nimmst du an, fällt dafür weg: ' . implode('; ', $weg) . '.',
    ]);
}

/**
 * Freie Plätze eines Termins der Reihe nach anbieten (nur bestätigten
 * Anmeldungen; bei Workshops nur Personen mit Platz beim Symposium). Nach der
 * Grenze keine automatischen Angebote (E-19). Muss in anm_sperre() laufen.
 */
function anm_nachruecken(int $terminId, ?int $jetzt = null): int
{
    $jetzt ??= time();
    $fristTs = $jetzt + va_zahl('nachrueck_frist_h') * 3600;
    if ($fristTs > anm_grenze_ts()) {
        return 0;
    }
    if ($terminId !== 0 && anm_termin($terminId) === null) {
        return 0;
    }
    $n = 0;
    while (anm_frei($terminId) > 0) {
        $p = db_zeile(
            'SELECT p.* FROM platz p JOIN anmeldung a ON a.id = p.anmeldung_id WHERE ' . ANM_WARTE_SQL . ' ORDER BY p.seit, p.id LIMIT 1 FOR UPDATE',
            [va_id(), $terminId]
        );
        if ($p === null) {
            break;
        }
        anm_angebot_senden($p, anm_laden((int)$p['anmeldung_id']), $fristTs, $jetzt);
        audit_schreiben('nachruecken', 'Angebot für Termin ' . $terminId, null, ['anmeldung' => (int)$p['anmeldung_id']]);
        $n++;
    }
    return $n;
}

/** Offene Angebote einer Anmeldung. */
function anm_angebote(int $anmId): array
{
    return db_zeilen("SELECT * FROM platz WHERE anmeldung_id = ? AND status = 'angebot' ORDER BY angebot_bis", [$anmId]);
}

/**
 * Angebot annehmen. Gibt zurück: ['ok' => true] | ['tausch' => [...]]
 * (Bestätigung nötig, E-38/E-42) | ['fehler' => '…'].
 */
function anm_angebot_annehmen(int $anmId, int $platzId, bool $tauschBestaetigt, ?int $jetzt = null): array
{
    $jetzt ??= time();
    return anm_sperre(function () use ($anmId, $platzId, $tauschBestaetigt, $jetzt): array {
        $p = db_zeile("SELECT * FROM platz WHERE id = ? AND anmeldung_id = ? AND status = 'angebot' FOR UPDATE", [$platzId, $anmId]);
        if ($p === null || db_ts($p['angebot_bis']) < $jetzt) {
            return ['fehler' => 'Dieses Angebot gilt nicht mehr.'];
        }
        $tausch = anm_tausch($anmId, $p);
        if ($tausch !== [] && !$tauschBestaetigt) {
            return ['tausch' => $tausch];
        }
        foreach ($tausch as $x) {
            db_ausfuehren('DELETE FROM platz WHERE id = ?', [$x['id']]);
        }
        db_ausfuehren("UPDATE platz SET status = 'fest', angebot_bis = NULL, seit = ? WHERE id = ?", [db_zeit($jetzt), $platzId]);
        foreach ($tausch as $x) {
            anm_nachruecken((int)$x['termin_id'], $jetzt);
        }
        $a = anm_laden($anmId);
        mail_vorlage_einreihen($a['email'], 'platz_erhalten', ['vorname' => $a['vorname'], 'was' => anm_termin_text((int)$p['termin_id']), 'uebersicht' => anm_uebersicht_text($anmId)]);
        audit_schreiben('nachruecken', 'Angebot für Termin ' . $p['termin_id'] . ' angenommen', null, ['anmeldung' => $anmId]);
        return ['ok' => true];
    });
}

/** Angebot ablehnen: von der Warteliste nehmen, der Platz geht weiter. */
function anm_angebot_ablehnen(int $anmId, int $platzId, ?int $jetzt = null): ?string
{
    $jetzt ??= time();
    return anm_sperre(function () use ($anmId, $platzId, $jetzt): ?string {
        $p = db_zeile("SELECT * FROM platz WHERE id = ? AND anmeldung_id = ? AND status = 'angebot' FOR UPDATE", [$platzId, $anmId]);
        if ($p === null) {
            return 'Dieses Angebot gilt nicht mehr.';
        }
        db_ausfuehren('DELETE FROM platz WHERE id = ?', [$platzId]);
        if ((int)$p['termin_id'] === 0) {
            // Symposium abgelehnt: dann ist die ganze Anmeldung hinfällig
            db_ausfuehren('DELETE FROM anmeldung WHERE id = ?', [$anmId]);
        }
        audit_schreiben('nachruecken', 'Angebot für Termin ' . $p['termin_id'] . ' abgelehnt', null, ['anmeldung' => $anmId]);
        anm_nachruecken((int)$p['termin_id'], $jetzt);
        return null;
    });
}

/* ---- Job ----------------------------------------------------------------- */

/**
 * Regelmäßig: unbestätigte Anmeldungen nach der Frist löschen, abgelaufene
 * Angebote weitergeben (Person ans Ende der Liste, E-19), freie Plätze
 * anbieten, alte Links löschen.
 */
function anm_job(int $jetzt): array
{
    $erg = ['verfallen' => 0, 'abgelaufen' => 0, 'angebote' => 0, 'links' => 0];
    $jetztDb = db_zeit($jetzt);
    foreach (db_zeilen("SELECT id FROM anmeldung WHERE veranstaltung_id = ? AND status = 'unbestaetigt' AND bestaetigen_bis < ?", [va_id(), $jetztDb]) as $z) {
        if (anm_stornieren((int)$z['id'], $jetzt, false)) {
            $erg['verfallen']++;
        }
    }
    foreach (db_zeilen("SELECT id FROM platz WHERE veranstaltung_id = ? AND status = 'angebot' AND angebot_bis < ?", [va_id(), $jetztDb]) as $z) {
        $erg['abgelaufen'] += anm_sperre(function () use ($z, $jetzt, $jetztDb): int {
            $p = db_zeile("SELECT * FROM platz WHERE id = ? AND status = 'angebot' AND angebot_bis < ? FOR UPDATE", [$z['id'], $jetztDb]);
            if ($p === null) {
                return 0;
            }
            db_ausfuehren("UPDATE platz SET status = 'warte', angebot_bis = NULL, seit = ? WHERE id = ?", [$jetztDb, $p['id']]);
            $a = anm_laden((int)$p['anmeldung_id']);
            mail_vorlage_einreihen($a['email'], 'angebot_abgelaufen', ['vorname' => $a['vorname'], 'was' => anm_termin_text((int)$p['termin_id']), 'uebersicht' => anm_uebersicht_text((int)$p['anmeldung_id'])]);
            audit_schreiben('nachruecken', 'Angebot für Termin ' . $p['termin_id'] . ' abgelaufen', null, ['anmeldung' => (int)$p['anmeldung_id']]);
            anm_nachruecken((int)$p['termin_id'], $jetzt);
            return 1;
        });
    }
    // Freie Plätze mit Warteliste (z. B. nach mehr Kapazität in den Einstellungen)
    $termine = array_merge([0], array_merge(...array_map(fn($w) => array_map(fn($t) => (int)$t['id'], $w['termine']), anm_workshops(true) ?: [['termine' => []]])));
    foreach ($termine as $tid) {
        if (anm_wartend($tid) > 0 && anm_frei($tid) > 0) {
            $erg['angebote'] += anm_sperre(fn() => anm_nachruecken($tid, $jetzt));
        }
    }
    $erg['links'] = link_aufraeumen($jetzt, 'anmeldung');
    return $erg;
}

/* ---- Sitzung der Teilnehmenden (Einmal-Link) ----------------------------- */

function anm_sitzung(): void
{
    team_gesehen();
    sitzung_starten();
}

/**
 * Anmeldung in der Sitzung merken, mit ihrer Veranstaltung (Review B-4).
 * $link: über einen Einmal-Link geöffnet (bewusst gewählt, bleibt auch in
 * einer anderen Veranstaltung, E-58); sonst aus Konto oder Team-Adresse abgeleitet.
 */
function anm_merken(array $a, bool $link): void
{
    $_SESSION[SITZUNG_SCHLUESSEL_ANM] = ['id' => (int)$a['id'], 'version' => (int)$a['sitzung_version'], 'va' => (int)$a['veranstaltung_id'], 'link' => $link];
}

/** Nach einem gültigen Link: diese Anmeldung in der Sitzung merken. */
function anm_einloggen(int $anmId): void
{
    ctx_weg('ich', 'anmeldung_konto'); // Wer bin ich neu bestimmen
    $a = anm_laden($anmId);
    if ($a === null) {
        return;
    }
    sitzung_erneuern();
    anm_merken($a, true);
}

/**
 * Eigene Anmeldung eines Team-Kontos in der Veranstaltung des Kontexts: die
 * verknüpfte oder eine bestätigte mit der Login-Adresse. Unbestätigte mit der
 * Team-Adresse kann jede anlegen, sie gelten nicht als eigene (Review S-3).
 */
function anm_eigene_team(array $konto): ?array
{
    $a = tk_anmeldung((int)$konto['id']);
    if ($a !== null) {
        return $a;
    }
    $a = anm_per_email((string)$konto['email']);
    return $a !== null && $a['status'] === 'bestaetigt' ? $a : null;
}

/**
 * Die Anmeldung aus Konto oder Team-Login ableiten nur auf öffentlichen Seiten
 * der aktuellen Veranstaltung: Team-Seiten und Archivseiten setzen einen
 * Kontext und würden sonst eine Anmeldung einer anderen Veranstaltung in die
 * Sitzung legen (Review B-4).
 */
function anm_ableiten_erlaubt(): bool
{
    return !ctx_da('va_id') && va_aktuell_id() !== null;
}

/** Die Anmeldung dieser Sitzung oder null (gelöscht oder Sitzung beendet). */
function anm_aktuell(): ?array
{
    // Abgeleitet in einer anderen Veranstaltung: verwerfen und neu ableiten (Review B-4).
    // Einträge aus einem Einmal-Link bleiben (Zertifikat-Mail einer vergangenen Veranstaltung, E-58).
    $s = $_SESSION[SITZUNG_SCHLUESSEL_ANM] ?? null;
    if (is_array($s) && isset($s['va']) && empty($s['link']) && (int)$s['va'] !== va_id()) {
        unset($_SESSION[SITZUNG_SCHLUESSEL_ANM]);
    }
    if (!isset($_SESSION[SITZUNG_SCHLUESSEL_ANM]) && anm_ableiten_erlaubt()) {
        // Mit Konto eingeloggt: die verknüpfte Anmeldung (AP-4b)
        $a = ($k = tk_aktuell()) !== null ? tk_anmeldung((int)$k['id']) : null;
        // Team-Mitglied mit eigener Anmeldung (verknüpft oder bestätigt mit gleicher Adresse, S-3)
        if ($a === null && ($tk = team_gesehen()) !== null) {
            $a = anm_eigene_team($tk);
        }
        if ($a !== null) {
            anm_merken($a, false);
        }
    }
    $s = $_SESSION[SITZUNG_SCHLUESSEL_ANM] ?? null;
    if (!is_array($s) || !isset($s['id'], $s['version'])) {
        return null;
    }
    $a = anm_laden((int)$s['id']);
    if ($a === null || (int)$a['sitzung_version'] !== (int)$s['version']) {
        unset($_SESSION[SITZUNG_SCHLUESSEL_ANM]);
        return null;
    }
    return $a;
}

function anm_ausloggen(): void
{
    ctx_weg('ich', 'anmeldung_konto'); // Wer bin ich neu bestimmen
    tk_ausloggen(); // eine Sitzung für alles (E-54)
}

/** Für die Navigation auf öffentlichen Seiten: Anmeldung nur lesen, wenn schon eine Sitzung besteht. */
function anm_aus_keks(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (!isset($_COOKIE[SITZUNG_NAME])) {
            return null;
        }
        anm_sitzung();
    }
    return anm_aktuell();
}

/* ---- Team ---------------------------------------------------------------- */

/** Konto-ID des Team-Mitglieds dieser Anfrage (für das Audit-Protokoll) oder null. */
function anm_team_konto(): ?int
{
    return ctx_da('team_konto') ? (int)ctx('team_konto') : null;
}

/** Alle Anmeldungen mit ihren Plätzen (Team-Liste). */
function anm_liste(): array
{
    $liste = db_zeilen('SELECT * FROM anmeldung WHERE veranstaltung_id = ? ORDER BY id', [va_id()]);
    $plaetze = [];
    foreach (db_zeilen('SELECT * FROM platz WHERE veranstaltung_id = ? ORDER BY id', [va_id()]) as $p) {
        $plaetze[(int)$p['anmeldung_id']][] = $p;
    }
    foreach ($liste as &$a) {
        $a['plaetze'] = $plaetze[(int)$a['id']] ?? [];
    }
    return $liste;
}

/** Zahlen für Team-Übersicht und Startseite. */
function anm_zahlen(): array
{
    $z = ['bestaetigt' => 0, 'unbestaetigt' => 0];
    foreach (db_zeilen('SELECT status, COUNT(*) AS n FROM anmeldung WHERE veranstaltung_id = ? GROUP BY status', [va_id()]) as $r) {
        $z[$r['status']] = (int)$r['n'];
    }
    $z['symposium_belegt'] = anm_belegt(0);
    $z['symposium_warte'] = anm_wartend(0);
    $z['kapazitaet'] = anm_kapazitaet(0);
    $z['angebote'] = db_zahl("SELECT COUNT(*) FROM platz WHERE veranstaltung_id = ? AND status = 'angebot'", [va_id()]);
    return $z;
}
