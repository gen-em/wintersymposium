<?php
declare(strict_types=1);

/*
 * Team-Bereich (AP-5, E-49): Personen und Plätze verwalten, Aufgaben,
 * Zahlen. Das Team darf mehr als Teilnehmende (E-31): auch nach den
 * Stichtagen, ohne Workshop-Limit, volle Termine überbuchen (nur mit
 * Bestätigung), Plätze von Hand vergeben – auch nach der Grenze für
 * automatisches Nachrücken. Jede Änderung steht im Audit-Protokoll; die
 * Person bekommt eine Mail, außer das Team kreuzt „ohne Mail“ an
 * (Admin 2026-10-29).
 */

/**
 * Filter der Personenliste mit Beschriftung (Mockup „Personen“); seit AP-24
 * (E-86) über die Kacheln „Zu erledigen“ und Links, nicht mehr als Knopfreihe.
 */
const TEAM_FILTER = [
    'alle' => 'Alle',
    'angemeldet' => 'Angemeldet',
    'warteliste' => 'Warteliste Symposium',
    'unbestaetigt' => 'Mail nicht bestätigt',
    'konto' => 'Mit Konto',
    'team' => 'Team',
    'ws_warte' => 'Workshop-Warteliste',
    'mailfehler' => 'Mail nicht zugestellt',
];

/** Personen gruppieren nach … (AP-24, E-86). */
const TEAM_GRUPPIEREN = [
    'status' => 'Status',
    'termin' => 'Workshop-Termin',
    'beruf' => 'Berufsgruppe',
    'institution' => 'Institution',
];

/** Status der Personenliste: Beschriftung und Chip-Ton, in der Reihenfolge der Gruppen. */
const TEAM_STATUS = [
    'angemeldet' => ['Angemeldet', 'ok'],
    'warteliste' => ['Warteliste', 'wl'],
    'unbestaetigt' => ['Mail nicht bestätigt', 'offen'],
    'konto' => ['Konto ohne Anmeldung', 'offen'],
    'team' => ['Team', 'offen'],
];

/** So viele Personen zeigt eine Gruppe, bevor „Alle … zeigen“ kommt. */
const TEAM_GRUPPE_ANFANG = 15;

/**
 * Alle Personen: Anmeldungen (mit Konto, falls verknüpft) und Konten ohne
 * Anmeldung. Je Eintrag: art ('anm'|'konto'), id, name, email, status,
 * konto (Zeile oder null), plaetze, essen, erstellt.
 */
function team_personen(?array $sicht = null): array
{
    $konten = [];
    foreach (db_zeilen('SELECT * FROM konto') as $k) {
        $konten[(int)$k['id']] = $k;
    }
    // Admins mit ausgewählten Veranstaltungen (AP-12, E-60): Konten Teilnehmender
    // nur, wenn die Person in einer dieser Veranstaltungen angemeldet ist
    $erlaubt = $sicht !== null ? va_erlaubte_ids($sicht) : null;
    if ($erlaubt !== null) {
        [$wo, $par] = va_sql_erlaubt($sicht, 'veranstaltung_id');
        $mit = array_flip(array_map('intval', array_column(db_zeilen('SELECT DISTINCT konto_id FROM anmeldung WHERE konto_id IS NOT NULL AND ' . $wo, $par), 'konto_id')));
        $konten = array_filter($konten, fn($k) => $k['rolle'] !== 'teilnehmend' || isset($mit[(int)$k['id']]), ARRAY_FILTER_USE_BOTH);
    }
    $liste = [];
    $mitAnmeldung = [];
    $mailFehler = mail_fehler_adressen();
    foreach (anm_liste() as $a) {
        $k = $a['konto_id'] !== null ? ($konten[(int)$a['konto_id']] ?? null) : null;
        if ($k !== null) {
            $mitAnmeldung[(int)$k['id']] = true;
        }
        $sym = '';
        foreach ($a['plaetze'] as $p) {
            if ((int)$p['termin_id'] === 0) {
                $sym = $p['status'];
            }
        }
        $status = $a['status'] === 'unbestaetigt' ? 'unbestaetigt' : ($sym === 'fest' ? 'angemeldet' : 'warteliste');
        $liste[] = ['art' => 'anm', 'id' => (int)$a['id'], 'name' => $a['anonymisiert_am'] !== null ? '(Daten geleert)' : person_name($a), 'email' => $a['email'],
            'status' => $status, 'sym' => $sym, 'konto' => $k, 'anmeldung' => $a, 'essen' => $a['essen'], 'erstellt' => $a['erstellt_am'],
            'berufsgruppe' => (string)$a['berufsgruppe'], 'institution' => trim((string)$a['institution']), 'ws' => team_person_termine($a['plaetze']),
            'mailfehler' => isset($mailFehler[mb_strtolower($a['email'])])];
    }
    foreach ($konten as $id => $k) {
        if (isset($mitAnmeldung[$id])) {
            continue;
        }
        $liste[] = ['art' => 'konto', 'id' => $id, 'name' => $k['name'], 'email' => $k['email'],
            'status' => $k['rolle'] === 'teilnehmend' ? ($k['email_bestaetigt_am'] === null ? 'unbestaetigt' : 'konto') : 'team',
            'sym' => '', 'konto' => $k, 'anmeldung' => null, 'essen' => null, 'erstellt' => $k['erstellt_am'],
            'berufsgruppe' => (string)$k['berufsgruppe'], 'institution' => trim((string)$k['institution']), 'ws' => [],
            'mailfehler' => isset($mailFehler[mb_strtolower($k['email'])])];
    }
    usort($liste, fn($x, $y) => strcoll(mb_strtolower($x['name']), mb_strtolower($y['name'])));
    return $liste;
}

/** Passt eine Person zum Filter? */
function team_filter_passt(array $p, string $filter): bool
{
    return match ($filter) {
        'angemeldet' => $p['status'] === 'angemeldet',
        'warteliste' => $p['status'] === 'warteliste',
        'unbestaetigt' => $p['status'] === 'unbestaetigt',
        'konto' => $p['konto'] !== null && $p['konto']['rolle'] === 'teilnehmend',
        'team' => $p['konto'] !== null && $p['konto']['rolle'] !== 'teilnehmend',
        'ws_warte' => array_filter($p['ws'], fn($w) => $w['status'] === 'warte') !== [],
        'mailfehler' => $p['mailfehler'],
        default => true,
    };
}

/** Suche in Name, Adresse und Institution (ohne Groß-/Kleinschreibung). */
function team_suche_passt(array $p, string $q): bool
{
    $q = mb_strtolower(trim($q));
    if ($q === '') {
        return true;
    }
    $heu = mb_strtolower($p['name'] . ' ' . $p['email'] . ' ' . ($p['anmeldung']['institution'] ?? $p['konto']['institution'] ?? ''));
    return str_contains($heu, $q);
}

/**
 * Workshop-Plätze einer Anmeldung für die Personenliste (AP-24): je Termin
 * termin_id, status (fest|angebot|warte) und kurz („WS 01“, bei Workshops mit
 * mehreren Terminen mit Beginn: „WS 01 19:30“), nach Beginn sortiert.
 */
function team_person_termine(array $plaetze): array
{
    $r = [];
    foreach ($plaetze as $p) {
        $tid = (int)$p['termin_id'];
        if ($tid === 0) {
            continue;
        }
        $t = anm_termin($tid);
        $kurz = $t === null ? '?' : trim(($t['workshop']['kuerzel'] ?? '') . (count($t['workshop']['termine'] ?? []) > 1 ? ' ' . $t['beginn'] : ''));
        $r[] = ['termin_id' => $tid, 'status' => (string)$p['status'], 'kurz' => $kurz !== '' ? $kurz : ($t['workshop']['titel'] ?? '?'), 'beginn' => (string)($t['beginn'] ?? '')];
    }
    usort($r, fn($x, $y) => [$x['beginn'], $x['kurz']] <=> [$y['beginn'], $y['kurz']]);
    return $r;
}

/**
 * Personen in Gruppen (AP-24, E-86): nach Status, Workshop-Termin,
 * Berufsgruppe oder Institution. Liste von ['schluessel', 'titel', 'personen',
 * 'termin' (nur nach Termin: Zeile aus team_termine())]. Leere Gruppen fallen
 * weg, außer Termine (dort zählt auch „noch niemand“). Nach Termin steht eine
 * Person in jeder Gruppe, in der sie einen Platz oder Wartelistenplatz hat.
 */
function team_gruppen(array $personen, string $nach): array
{
    $gruppen = [];
    $neu = fn(string $k, string $t, ?array $termin = null): array => ['schluessel' => $k, 'titel' => $t, 'personen' => [], 'termin' => $termin];
    switch ($nach) {
        case 'termin':
            foreach (team_termine() as $t) {
                if ($t['id'] !== 0) {
                    $gruppen['t' . $t['id']] = $neu('t' . $t['id'], $t['text'], $t);
                }
            }
            $gruppen['ohne'] = $neu('ohne', 'Ohne Workshop');
            foreach ($personen as $p) {
                $ids = array_column($p['ws'], 'termin_id');
                foreach ($ids as $tid) {
                    if (isset($gruppen['t' . $tid])) {
                        $gruppen['t' . $tid]['personen'][] = $p;
                    }
                }
                if ($ids === []) {
                    $gruppen['ohne']['personen'][] = $p;
                }
            }
            if ($gruppen['ohne']['personen'] === []) {
                unset($gruppen['ohne']);
            }
            return array_values($gruppen);
        case 'beruf':
        case 'institution':
            $feld = $nach === 'beruf' ? 'berufsgruppe' : 'institution';
            // Berufsgruppen in der Reihenfolge der Einstellung, danach weitere; Institutionen nach Größe
            foreach ($nach === 'beruf' ? va_liste('berufsgruppen') : [] as $b) {
                $gruppen[team_gruppen_schluessel($b)] = $neu(team_gruppen_schluessel($b), $b);
            }
            foreach ($personen as $p) {
                $wert = trim($p[$feld]);
                $k = $wert === '' ? 'ohne' : team_gruppen_schluessel($wert);
                $gruppen[$k] ??= $neu($k, $wert === '' ? 'Ohne Angabe' : $wert);
                $gruppen[$k]['personen'][] = $p;
            }
            $gruppen = array_filter($gruppen, fn($g) => $g['personen'] !== []);
            if ($nach === 'institution') {
                uasort($gruppen, fn($x, $y) => [$x['schluessel'] === 'ohne', -count($x['personen']), mb_strtolower($x['titel'])] <=> [$y['schluessel'] === 'ohne', -count($y['personen']), mb_strtolower($y['titel'])]);
            } elseif (isset($gruppen['ohne'])) {
                $ohne = $gruppen['ohne'];
                unset($gruppen['ohne']);
                $gruppen['ohne'] = $ohne;
            }
            return array_values($gruppen);
        default:
            foreach (TEAM_STATUS as $k => [$t]) {
                $gruppen[$k] = $neu($k, $t);
            }
            foreach ($personen as $p) {
                $gruppen[$p['status']]['personen'][] = $p;
            }
            return array_values(array_filter($gruppen, fn($g) => $g['personen'] !== []));
    }
}

/** Kurzer, fester Schlüssel einer Gruppe aus freiem Text (Adresse und Anker; Groß-/Kleinschreibung egal). */
function team_gruppen_schluessel(string $text): string
{
    return 'g' . substr(hash('sha256', mb_strtolower(trim($text))), 0, 10);
}

/**
 * Erinnerung an alle unbestätigten Anmeldungen der Veranstaltung (AP-24,
 * E-86 (5)): je Anmeldung neuer Bestätigungslink mit neuer Frist. Gibt die
 * Zahl der verschickten Mails zurück.
 */
function team_erinnern(?int $durch = null, ?int $jetzt = null): int
{
    $n = 0;
    foreach (anm_liste() as $a) {
        if ($a['status'] === 'unbestaetigt' && anm_bestaetigung_erneut((int)$a['id'], $durch, $jetzt) === null) {
            $n++;
        }
    }
    return $n;
}

/* ---- Anmeldung bearbeiten ------------------------------------------------ */

/**
 * Daten einer Anmeldung durch das Team ändern; eine neue Adresse gilt sofort
 * (das Team trägt sie ein). Ein verknüpftes Teilnehmenden-Konto zieht mit, die
 * alte Adresse bekommt eine Hinweis-Mail. Die Adresse eines Team-Kontos ändert
 * nur eine BetreiberIn unter Team-Konten (E-63 (2), Review S-1). Fehlerliste.
 */
function team_anm_daten(int $anmId, array $e, bool $mail): array
{
    $a = anm_laden($anmId);
    if ($a === null) {
        return ['Diese Anmeldung gibt es nicht mehr.'];
    }
    $r = anm_daten_pruefen($e + ['essen' => $a['essen']]);
    if ($r['fehler'] !== []) {
        return $r['fehler'];
    }
    $w = $r['werte'];
    $konto = $a['konto_id'] !== null ? konto_laden((int)$a['konto_id']) : null;
    $teamKonto = konto_ist_team($konto);
    $neueAdresse = $w['email'] !== $a['email'];
    if ($neueAdresse && $teamKonto) {
        return ['email' => ANM_TEAM_ADRESSE_TEXT];
    }
    if ($neueAdresse) {
        $k = konto_per_email($w['email']);
        if (db_gibt_es('SELECT COUNT(*) FROM anmeldung WHERE veranstaltung_id = ? AND email = ? AND id <> ?', [va_id(), $w['email'], $anmId])
            || ($k !== null && (int)$k['id'] !== (int)($a['konto_id'] ?? 0))) {
            return ['email' => 'Diese Adresse gehört schon zu einer anderen Anmeldung oder einem anderen Konto.'];
        }
    }
    $kontoMit = $konto !== null && $konto['rolle'] === 'teilnehmend';
    db_transaktion(function () use ($anmId, $w, $a, $neueAdresse, $kontoMit): void {
        anm_profil_setzen($anmId, $w, $w['email'], $neueAdresse);
        if ($kontoMit) {
            konto_profil_setzen((int)$a['konto_id'], $w, $w['email']);
        }
    });
    if ($neueAdresse && $kontoMit) {
        // Login-Adresse eines Kontos geändert: Hinweis an die alte Adresse, Protokoll ohne Adressen (R-02)
        mail_vorlage_einreihen($a['email'], 'adresse_vom_team', ['vorname' => $w['vorname']]);
        audit_schreiben('konto', audit_text('konto', (int)$a['konto_id'], 'Adresse vom Team geändert'), anm_team_konto(), ['konto' => (int)$a['konto_id']]);
    }
    anm_geaendert_melden($anmId, 'deine Angaben sind aktualisiert.', $mail, true);
    return [];
}

/**
 * Person durch das Team anmelden (Mockup „+ Person anlegen“): gilt sofort als
 * bestätigt. Ist das Symposium voll, kommt sie auf die Warteliste – außer
 * das Team bestätigt das Überbuchen. Gibt ['id' => …] oder ['fehler' => [...]] zurück.
 */
function team_anlegen(array $e, bool $ueberbuchen, bool $mail): array
{
    $r = anm_daten_pruefen($e);
    if ($r['fehler'] !== []) {
        return ['fehler' => $r['fehler']];
    }
    $w = $r['werte'];
    return anm_sperre(function () use ($w, $ueberbuchen, $mail): array {
        if (anm_per_email($w['email']) !== null) {
            return ['fehler' => ['email' => 'Mit dieser Adresse gibt es schon eine Anmeldung.']];
        }
        $jetzt = db_jetzt();
        $k = konto_per_email($w['email']);
        $kontoId = $k !== null && $k['rolle'] === 'teilnehmend' && $k['email_bestaetigt_am'] !== null ? (int)$k['id'] : null;
        db_ausfuehren(
            "INSERT INTO anmeldung (veranstaltung_id, konto_id, vorname, nachname, email, berufsgruppe, beruf_sonstige, institution, efn, essen, newsletter, status, einwilligung_am, erstellt_am, bestaetigt_am, geaendert_am)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'bestaetigt', ?, ?, ?, ?)",
            [va_id(), $kontoId, $w['vorname'], $w['nachname'], $w['email'], $w['berufsgruppe'], $w['beruf_sonstige'], $w['institution'], $w['efn'] !== '' ? $w['efn'] : null, $w['essen'], $jetzt, $jetzt, $jetzt, $jetzt]
        );
        $id = (int)db()->lastInsertId();
        $fest = anm_frei(0) > 0 || $ueberbuchen;
        anm_platz_anlegen($id, 0, $fest ? 'fest' : 'warte', time());
        audit_schreiben('anmeldung', audit_text('anmeldung', $id, 'vom Team angelegt' . ($fest ? '' : ' (Warteliste)') . ($mail ? '' : ', ohne Mail')), anm_team_konto(), ['anmeldung' => $id]);
        if ($mail) {
            mail_vorlage_einreihen($w['email'], 'bestaetigt', ['vorname' => $w['vorname'], 'uebersicht' => anm_uebersicht_text($id)]);
        }
        return ['id' => $id, 'warteliste' => !$fest];
    });
}

/* ---- Plätze von Hand ----------------------------------------------------- */

/**
 * Platz direkt geben (auch nach der Grenze, Admin 2026-10-29). Ist der Termin
 * voll oder fallen dafür andere Plätze weg (Tausch, E-38), gibt die Funktion
 * ['frage' => [Texte]] zurück, bis das Team bestätigt. Sonst ['ok' => true]
 * oder ['fehler' => '…'].
 */
function team_platz_geben(int $anmId, int $terminId, bool $bestaetigt, bool $mail): array
{
    return anm_sperre(function () use ($anmId, $terminId, $bestaetigt, $mail): array {
        $a = anm_laden($anmId);
        if ($a === null) {
            return ['fehler' => 'Diese Anmeldung gibt es nicht mehr.'];
        }
        if ($terminId !== 0 && anm_termin($terminId) === null) {
            return ['fehler' => 'Diesen Termin gibt es im veröffentlichten Programm nicht.'];
        }
        if ($terminId !== 0 && anm_symposium_status($anmId) !== 'fest') {
            return ['fehler' => 'Zuerst einen Platz beim Symposium geben, dann Workshops.'];
        }
        $p = db_zeile('SELECT * FROM platz WHERE anmeldung_id = ? AND termin_id = ? FOR UPDATE', [$anmId, $terminId]);
        if ($p !== null && $p['status'] === 'fest') {
            return ['ok' => true];
        }
        $frage = [];
        $belegtOhne = anm_belegt($terminId) - ($p !== null && $p['status'] === 'angebot' ? 1 : 0);
        $kap = anm_kapazitaet($terminId);
        if ($kap !== null && $belegtOhne >= $kap) {
            $frage[] = anm_termin_text($terminId) . ' ist voll (' . $belegtOhne . ' / ' . $kap . ') – wird überbucht.';
        }
        $tausch = anm_tausch($anmId, ['termin_id' => $terminId]);
        foreach ($tausch as $x) {
            $frage[] = anm_termin_text((int)$x['termin_id']) . ' wird storniert (' . $x['grund'] . ').';
        }
        if ($frage !== [] && !$bestaetigt) {
            return ['frage' => $frage];
        }
        foreach ($tausch as $x) {
            db_ausfuehren('DELETE FROM platz WHERE id = ?', [$x['id']]);
        }
        if ($p !== null) {
            db_ausfuehren("UPDATE platz SET status = 'fest', angebot_bis = NULL, seit = ? WHERE id = ?", [db_jetzt(), $p['id']]);
        } else {
            anm_platz_anlegen($anmId, $terminId, 'fest', time());
        }
        foreach ($tausch as $x) {
            anm_nachruecken((int)$x['termin_id']);
        }
        audit_schreiben('nachruecken', audit_text('anmeldung', $anmId, 'Platz für Termin ' . $terminId . ' vom Team vergeben' . ($frage !== [] ? ' (bestätigt: ' . implode(' ', $frage) . ')' : '')), anm_team_konto(), ['anmeldung' => $anmId]);
        if ($mail && $a['status'] === 'bestaetigt') {
            mail_vorlage_einreihen($a['email'], 'platz_erhalten', ['vorname' => $a['vorname'], 'was' => anm_termin_text($terminId), 'uebersicht' => anm_uebersicht_text($anmId)]);
        }
        return ['ok' => true];
    });
}

/**
 * Angebot von Hand schicken (wie beim Nachrücken, mit Annahmefrist), auch
 * nach der Grenze. Nur für einen Wartelisten-Eintrag und nur bei freiem Platz.
 * Gibt eine Fehlermeldung oder null zurück.
 */
function team_angebot(int $platzId): ?string
{
    return anm_sperre(function () use ($platzId): ?string {
        $p = db_zeile("SELECT * FROM platz WHERE id = ? AND status = 'warte' FOR UPDATE", [$platzId]);
        if ($p === null) {
            return 'Dieser Eintrag steht nicht mehr auf der Warteliste.';
        }
        $tid = (int)$p['termin_id'];
        if (anm_frei($tid) <= 0) {
            return 'Kein freier Platz. Mit „Platz geben“ lässt sich überbuchen.';
        }
        $a = anm_laden((int)$p['anmeldung_id']);
        if ($a === null || $a['status'] !== 'bestaetigt') {
            return 'Die Anmeldung ist noch nicht bestätigt.';
        }
        $jetzt = time();
        $fristTs = $jetzt + va_zahl('nachrueck_frist_h') * 3600;
        db_ausfuehren("UPDATE platz SET status = 'angebot', angebot_bis = ? WHERE id = ?", [db_zeit($fristTs), $platzId]);
        $tausch = anm_tausch((int)$a['id'], $p);
        $token = anm_link_erzeugen((int)$a['id'], 'zugang', max($fristTs, $jetzt + ANM_LINK_GUELTIG_S));
        mail_vorlage_einreihen($a['email'], 'angebot', [
            'vorname' => $a['vorname'], 'was' => anm_termin_text($tid), 'frist' => datum_zeit_text(db_zeit($fristTs)), 'link' => anm_link_url($token),
            'tausch' => $tausch === [] ? '' : 'Nimmst du an, fällt dafür weg: ' . implode('; ', array_map(fn($x) => anm_termin_text((int)$x['termin_id']), $tausch)) . '.',
        ]);
        audit_schreiben('nachruecken', audit_text('anmeldung', (int)$a['id'], 'Angebot für Termin ' . $tid . ' vom Team'), anm_team_konto(), ['anmeldung' => (int)$a['id']]);
        return null;
    });
}

/**
 * Workshop-Platz, Angebot oder Wartelisten-Eintrag entfernen. Ein frei
 * gewordener Platz geht ans Nachrücken (automatisch bis zur Grenze).
 * Den Platz beim Symposium nimmt nur das Stornieren weg.
 */
function team_platz_entfernen(int $platzId, bool $mail): bool
{
    return anm_sperre(function () use ($platzId, $mail): bool {
        $p = db_zeile('SELECT * FROM platz WHERE id = ? FOR UPDATE', [$platzId]);
        if ($p === null || (int)$p['termin_id'] === 0) {
            return false;
        }
        db_ausfuehren('DELETE FROM platz WHERE id = ?', [$platzId]);
        if ($p['status'] !== 'warte') {
            anm_nachruecken((int)$p['termin_id']);
        }
        $was = ($p['status'] === 'warte' ? 'von der Warteliste genommen: ' : 'Platz entfernt: ') . anm_termin_text((int)$p['termin_id']) . '.';
        anm_geaendert_melden((int)$p['anmeldung_id'], $was, $mail, true);
        return true;
    });
}

/* ---- Termine und Aufgaben ------------------------------------------------ */

/** Symposium und alle Termine mit Zahlen: [['id','text','kap','belegt','frei','warte','angebote']]. */
function team_termine(): array
{
    $liste = [];
    $ids = [0];
    foreach (anm_workshops() as $w) {
        foreach ($w['termine'] as $t) {
            $ids[] = (int)$t['id'];
        }
    }
    foreach ($ids as $tid) {
        $kap = anm_kapazitaet($tid);
        $belegt = anm_belegt($tid);
        $liste[] = [
            'id' => $tid, 'text' => $tid === 0 ? 'Symposium' : anm_termin_text($tid), 'termin' => $tid === 0 ? null : anm_termin($tid),
            'kap' => $kap, 'belegt' => $belegt, 'frei' => $kap === null ? null : $kap - $belegt, 'warte' => anm_wartend($tid),
            'angebote' => db_zahl("SELECT COUNT(*) FROM platz WHERE veranstaltung_id = ? AND termin_id = ? AND status = 'angebot'", [va_id(), $tid]),
        ];
    }
    return $liste;
}

/** Personen eines Termins: fest und Angebote, dann Warteliste in Reihenfolge. */
function team_termin_personen(int $terminId): array
{
    $z = db_zeilen(
        "SELECT p.*, a.vorname, a.nachname, a.email, a.status AS anm_status, a.berufsgruppe FROM platz p JOIN anmeldung a ON a.id = p.anmeldung_id
         WHERE p.veranstaltung_id = ? AND p.termin_id = ? ORDER BY FIELD(p.status, 'fest', 'angebot', 'warte'), CASE WHEN p.status = 'warte' THEN p.seit END, p.id, a.nachname",
        [va_id(), $terminId]
    );
    $fest = array_values(array_filter($z, fn($p) => $p['status'] !== 'warte'));
    usort($fest, fn($x, $y) => [$x['status'], mb_strtolower($x['nachname'])] <=> [$y['status'], mb_strtolower($y['nachname'])]);
    return ['fest' => $fest, 'warte' => array_values(array_filter($z, fn($p) => $p['status'] === 'warte'))];
}

/**
 * „Zu erledigen“ auf der Übersicht (Mockup). Liste von ['art','text','link','knopf'].
 * BetreiberInnen sehen dazu je rote Zeile der Status-Seite eine Aufgabe (AP-15, E-65 (4));
 * Rolle ohne Angabe aus team_tor().
 */
function team_aufgaben(?int $jetzt = null, ?string $rolle = null): array
{
    $jetzt ??= time();
    $rolle ??= (string)(ctx('team_rolle') ?? '');
    $auf = [];
    $grenzeVorbei = $jetzt + va_zahl('nachrueck_frist_h') * 3600 > anm_grenze_ts();
    foreach (team_termine() as $t) {
        $wartendBestaetigt = db_zahl("SELECT COUNT(*) FROM platz p JOIN anmeldung a ON a.id = p.anmeldung_id WHERE p.veranstaltung_id = ? AND p.termin_id = ? AND p.status = 'warte' AND a.status = 'bestaetigt'", [va_id(), $t['id']]);
        if ($t['frei'] !== null && $t['frei'] > 0 && $wartendBestaetigt > 0) {
            $auf[] = ['art' => 'Manuell', 'text' => $t['text'] . ': ' . $t['frei'] . ($t['frei'] === 1 ? ' Platz' : ' Plätze') . ' frei, ' . $wartendBestaetigt . ' auf der Warteliste'
                . ($grenzeVorbei ? ' – automatische Angebote sind vorbei.' : ' – das Nachrücken läuft beim nächsten Job.'), 'link' => '/team/workshops?t=' . $t['id'], 'knopf' => 'Vergeben'];
        }
    }
    // Mail-Aufgaben für Admins; BetreiberInnen sehen sie als Status-Zeile (unten)
    $ms = $rolle === 'betreiber' ? ['eingerichtet' => true, 'fehler' => 0] : mail_stand();
    if (!$ms['eingerichtet']) {
        $auf[] = ['art' => 'Mail', 'text' => 'Der Mailversand ist nicht eingerichtet; ' . $ms['offen'] . ' Mails warten.', 'link' => '/team/daten', 'knopf' => 'Ansehen'];
    } elseif ($ms['fehler'] > 0) {
        $auf[] = ['art' => 'Mail', 'text' => $ms['fehler'] . ($ms['fehler'] === 1 ? ' Mail ließ' : ' Mails ließen') . ' sich nicht zustellen.', 'link' => '/team/daten', 'knopf' => 'Ansehen'];
    }
    foreach (db_zeilen("SELECT p.*, a.vorname, a.nachname FROM platz p JOIN anmeldung a ON a.id = p.anmeldung_id WHERE p.veranstaltung_id = ? AND p.status = 'angebot' AND p.angebot_bis < ? ORDER BY p.angebot_bis", [va_id(), db_zeit($jetzt + 86400)]) as $o) {
        $auf[] = ['art' => 'Frist', 'text' => 'Angebot an ' . person_name($o) . ' (' . anm_termin_text((int)$o['termin_id']) . ') läuft am ' . datum_zeit_text($o['angebot_bis']) . ' ab.', 'link' => '/team/personen?a=' . $o['anmeldung_id'], 'knopf' => 'Ansehen'];
    }
    // Nach der Veranstaltung: abschließen, sobald die Zertifikate freigeschaltet sind (E-58)
    if ((va_zeile()['status'] ?? '') === 'aktuell' && va('veranstaltung_datum') !== '' && va('veranstaltung_datum') < anm_heute($jetzt)) {
        $offen = tn_zahlen()['offen'];
        $auf[] = ['art' => 'Abschluss', 'text' => $offen > 0 && va_an('mit_zertifikat')
            ? 'Die Veranstaltung ist vorbei; ' . $offen . ' Zertifikate sind noch nicht freigeschaltet. Danach die Veranstaltung abschließen.'
            : 'Die Veranstaltung ist vorbei. Schließ sie ab, damit nichts mehr geändert wird, und mach die nächste zur aktuellen.',
            'link' => $offen > 0 && va_an('mit_zertifikat') ? '/team/teilnahme' : '/team/veranstaltungen', 'knopf' => $offen > 0 && va_an('mit_zertifikat') ? 'Teilnahme' : 'Abschließen'];
    }
    if (programm_status()['offen'] ?? false) {
        $auf[] = ['art' => 'Programm', 'text' => 'Es gibt gespeicherte, noch nicht veröffentlichte Änderungen am Programm.', 'link' => '/team/programm', 'knopf' => 'Ansehen'];
    }
    if ($rolle === 'betreiber') {
        $auf = array_merge(betrieb_aufgaben($jetzt), $auf);
    }
    return $auf;
}

/* ---- Konten -------------------------------------------------------------- */

/** Passwort-Link an ein Teilnehmenden-Konto schicken. */
function team_passwort_link(int $kontoId): bool
{
    $k = konto_laden($kontoId);
    if ($k === null || $k['rolle'] !== 'teilnehmend' || $k['email_bestaetigt_am'] === null) {
        return false;
    }
    $l = tk_link($kontoId, 'passwort');
    mail_vorlage_einreihen($k['email'], 'konto_passwort', ['vorname' => tk_namen($k)['vorname'], 'link' => $l['url'], 'gueltig' => $l['gueltig']]);
    audit_schreiben('konto', audit_text('konto', $kontoId, 'Passwort-Link vom Team geschickt'), anm_team_konto(), ['konto' => $kontoId]);
    return true;
}

/**
 * Teilnehmenden-Konto ins Team holen (E-41; nur Betreiber, mit Code auf der
 * Seite geprüft). Beim nächsten Login wird der zweite Faktor eingerichtet.
 */
function team_rolle_vergeben(int $kontoId, string $rolle): bool
{
    $k = konto_laden($kontoId);
    if ($k === null || $k['rolle'] !== 'teilnehmend' || !in_array($rolle, TEAM_ROLLEN, true)) {
        return false;
    }
    konto_rolle_setzen($kontoId, $rolle, anm_team_konto());
    db_ausfuehren('UPDATE konto SET email_bestaetigt_am = COALESCE(email_bestaetigt_am, ?) WHERE id = ?', [db_jetzt(), $kontoId]);
    // Ohne Passwort: Einrichtungslink wie bei neuen Team-Konten (E-43)
    $link = $k['passwort_hash'] === null ? konto_link_url(konto_link_erzeugen($kontoId, 'einrichten', anm_team_konto())) : '';
    mail_vorlage_einreihen($k['email'], 'team_rolle', ['vorname' => tk_namen($k)['vorname'], 'rolle' => ROLLEN[$rolle], 'link' => $link]);
    return true;
}

/* ---- CSV ----------------------------------------------------------------- */

/** Bestätigte Anmeldungen der Veranstaltung seit einem Zeitpunkt (Übersicht „seit gestern“). */
function team_bestaetigt_seit(int $ts): int
{
    return db_zahl("SELECT COUNT(*) FROM anmeldung WHERE veranstaltung_id = ? AND status = 'bestaetigt' AND bestaetigt_am >= ?", [va_id(), db_zeit($ts)]);
}

/** Essenswünsche der bestätigten Anmeldungen: [essen => anzahl]. */
function team_essen_zahlen(): array
{
    $essen = [];
    foreach (db_zeilen("SELECT essen, COUNT(*) AS n FROM anmeldung WHERE veranstaltung_id = ? AND status = 'bestaetigt' GROUP BY essen", [va_id()]) as $z) {
        $essen[$z['essen']] = (int)$z['n'];
    }
    return $essen;
}

/** Einmal-Link an eine Anmeldung schicken (Team, Personen) und protokollieren. */
function team_link_senden(int $anmId, int $durch): void
{
    anm_zugang_senden($anmId);
    audit_schreiben('anmeldung', audit_text('anmeldung', $anmId, 'Einmal-Link vom Team geschickt'), $durch, ['anmeldung' => $anmId]);
}

/** Link erzeugen und per Mail schicken oder (nur_anzeigen) einmal anzeigen. */
function team_link_weitergeben(array $k, string $zweck, bool $perMail, int $ich): void
{
    $url = konto_link_url(konto_link_erzeugen((int)$k['id'], $zweck, $ich));
    if ($perMail && mail_eingerichtet()) {
        mail_vorlage_einreihen($k['email'], $zweck === 'einrichten' ? 'team_einladung' : 'team_passwort', ['vorname' => tk_namen($k)['vorname'], 'link' => $url, 'rolle' => ROLLEN[$k['rolle']] ?? $k['rolle']]);
        flash_setzen('ok', ($zweck === 'einrichten' ? 'Einladung' : 'Passwort-Link') . ' an ' . $k['email'] . ' geschickt (gilt ' . dauer_text(KONTO_LINK_GUELTIG_S) . ').');
        return;
    }
    $_SESSION[SITZUNG_SCHLUESSEL_NEUER_LINK] = ['name' => $k['name'], 'url' => $url];
}
