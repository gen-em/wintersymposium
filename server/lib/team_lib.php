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
        $mit = array_flip(db_ids('SELECT DISTINCT konto_id FROM anmeldung WHERE konto_id IS NOT NULL AND ' . $wo, $par));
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
    usort($liste, fn($x, $y) => name_vergleich([$x['name']], [$y['name']]));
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

const TEAM_ANM_WEG_TEXT = 'Diese Anmeldung gibt es nicht mehr.';
const TEAM_KONTO_FREMD_TEXT = 'Das Konto dieser Person gehört auch zu Veranstaltungen, für die du nicht freigeschaltet bist. Adresse ändern, Sperren und Löschen kann hier nur eine BetreiberIn.';

/** Anmeldung der gewählten Veranstaltung oder null (auch bei einer anderen Veranstaltung). */
function team_anm(int $anmId): ?array
{
    $a = anm_laden($anmId);
    return $a !== null && (int)$a['veranstaltung_id'] === va_id() ? $a : null;
}

/**
 * Darf das eingeloggte Team-Mitglied dieses Teilnehmenden-Konto sperren, löschen
 * und seine Adresse ändern (E-98 (2))? BetreiberInnen und Admins für alle
 * Veranstaltungen ja; Admins mit Auswahl nur, wenn sie jede Veranstaltung
 * bearbeiten dürfen, zu der das Konto eine Anmeldung hat (mindestens eine).
 */
function team_darf_konto(int $kontoId): bool
{
    $va = db_spalte('SELECT DISTINCT veranstaltung_id AS id FROM anmeldung WHERE konto_id = ?', [$kontoId]);
    return team_darf_alle($va, false);
}

/** Darf die eingeloggte Person alle diese Veranstaltungen bearbeiten? $ohne: Antwort, wenn es keine gibt (BetreiberInnen und Admins für alles: immer ja). */
function team_darf_alle(array $vaIds, bool $ohne): bool
{
    $ich = ctx('team_konto_zeile');
    $erlaubt = is_array($ich) ? va_erlaubte_ids($ich) : null;
    if ($erlaubt === null) {
        return true;
    }
    return $vaIds === [] ? $ohne : array_diff(array_map('intval', $vaIds), $erlaubt) === [];
}

const TEAM_DOZENT_FREMD_TEXT = 'Diese Person steht auch im Programm von Veranstaltungen, für die du nicht freigeschaltet bist. Löschen kann sie nur eine BetreiberIn.';

/** Dozierende gelten für alle Veranstaltungen; löschen darf nur, wer alle bearbeiten darf, in deren Programm die Person steht (AP-30, E-103). */
function team_darf_dozent(int $dozentId): bool
{
    return team_darf_alle(dozent_veranstaltungen($dozentId), true);
}

/**
 * Daten einer Anmeldung durch das Team ändern; eine neue Adresse gilt sofort
 * (das Team trägt sie ein), Sitzungen und Links der bisherigen Adresse enden.
 * Ein verknüpftes Teilnehmenden-Konto zieht mit, wenn das Recht dafür da ist
 * (team_darf_konto()), die alte Adresse bekommt dann eine Hinweis-Mail. Die
 * Adresse eines Team-Kontos ändert nur eine BetreiberIn unter Team-Konten
 * (E-63 (2), Review S-1). Fehlerliste.
 */
function team_anm_daten(int $anmId, array $e, bool $mail): array
{
    $a = team_anm($anmId);
    if ($a === null) {
        return [TEAM_ANM_WEG_TEXT];
    }
    $r = anm_daten_pruefen($e + ['essen' => $a['essen']]);
    if ($r['fehler'] !== []) {
        return $r['fehler'];
    }
    $w = $r['werte'];
    $konto = $a['konto_id'] !== null ? konto_laden((int)$a['konto_id']) : null;
    $kontoMit = $konto !== null && $konto['rolle'] === 'teilnehmend' && team_darf_konto((int)$konto['id']);
    $neueAdresse = $w['email'] !== $a['email'];
    if ($neueAdresse && konto_ist_team($konto)) {
        return ['email' => ANM_TEAM_ADRESSE_TEXT];
    }
    if ($neueAdresse && $konto !== null && !$kontoMit) {
        return ['email' => TEAM_KONTO_FREMD_TEXT];
    }
    if ($neueAdresse) {
        $k = konto_per_email($w['email']);
        if (db_gibt_es('SELECT COUNT(*) FROM anmeldung WHERE veranstaltung_id = ? AND email = ? AND id <> ?', [va_id(), $w['email'], $anmId])
            || ($kontoMit && konto_adresse_belegt((int)$konto['id'], $w['email']))
            || ($k !== null && (int)$k['id'] !== (int)($a['konto_id'] ?? 0))) {
            return ['email' => 'Diese Adresse gehört schon zu einer anderen Anmeldung oder einem anderen Konto.'];
        }
    }
    db_transaktion(function () use ($anmId, $w, $a, $neueAdresse, $kontoMit): void {
        anm_profil_setzen($anmId, $w);
        if ($kontoMit) {
            konto_profil_setzen((int)$a['konto_id'], $w);
        }
        if ($neueAdresse) {
            $kontoMit ? konto_adresse_setzen((int)$a['konto_id'], $w['email'], false) : anm_adresse_setzen($anmId, $w['email']);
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

/** Prüfsumme dessen, was die Schublade „Personen“ an einer Anmeldung zeigt: Angaben, Essen, Plätze. */
function team_anm_stand(int $anmId): string
{
    $a = anm_laden($anmId) ?? [];
    $plaetze = array_map(fn($p) => $p['termin_id'] . $p['status'], anm_plaetze($anmId));
    sort($plaetze);
    return substr(hash('sha256', json_encode([array_map(fn($k) => (string)($a[$k] ?? ''), ['vorname', 'nachname', 'email', 'berufsgruppe', 'institution', 'efn', 'essen', 'status']), $plaetze])), 0, 16);
}

const TEAM_ANM_VERALTET_TEXT = 'Nicht gespeichert: Die Anmeldung hat sich geändert, seit du sie geöffnet hast, zum Beispiel durch die Person selbst. Hier steht der neue Stand. Bitte trag deine Änderung noch einmal ein.';

/**
 * Schublade „Personen“ speichern: Angaben, Essen und Workshops zusammen oder gar
 * nicht (AP-30). $e['stand'] ist team_anm_stand() beim Öffnen; hat sich die
 * Anmeldung seitdem geändert, wird nichts gespeichert.
 * Gibt ['ok' => Text], ['fehler' => [...]] oder ['veraltet' => true] zurück.
 */
function team_anm_speichern(int $anmId, array $e, ?array $wahl, bool $ueberbuchen, bool $mail, ?int $durch): array
{
    $erg = [];
    try {
        anm_sperre(function () use ($anmId, $e, $wahl, $ueberbuchen, $mail, $durch, &$erg): void {
            $a = team_anm($anmId);
            if ($a !== null && ($e['stand'] ?? '') !== team_anm_stand($anmId)) {
                $erg = ['veraltet' => true];
                return;
            }
            $fehler = team_anm_daten($anmId, $e, false);
            if ($fehler === [] && isset($e['essen']) && $e['essen'] !== $a['essen']) {
                anm_essen_setzen($anmId, (string)$e['essen'], true, false);
            }
            if ($fehler === [] && $wahl !== null && anm_symposium_status($anmId) === 'fest') {
                $fehler = anm_workshops_setzen($anmId, $wahl, null, true, $ueberbuchen, false);
            }
            if ($fehler !== []) {
                $erg = ['fehler' => $fehler];
                throw new RuntimeException('zurückrollen'); // auch die Angaben, die schon gespeichert waren
            }
            $erg = ['ok' => team_anm_melden($anmId, $mail, $durch)];
        });
    } catch (RuntimeException $ex) {
        if (!isset($erg['fehler'])) {
            throw $ex;
        }
    }
    return $erg;
}

/**
 * Nach dem Speichern durch das Team: Bestätigte bekommen die Übersicht,
 * Unbestätigte einen neuen Bestätigungslink (E-98 (4)) – sonst verfiele ihre
 * Anmeldung nach der Frist. Gibt den Text für die Meldung zurück.
 */
function team_anm_melden(int $anmId, bool $mail, ?int $durch): string
{
    $a = team_anm($anmId);
    if ($a === null) {
        return TEAM_ANM_WEG_TEXT;
    }
    if ($a['status'] !== 'bestaetigt') {
        if (!$mail) {
            return 'Gespeichert (ohne Mail). Die Anmeldung ist noch nicht bestätigt und verfällt am ' . datum_zeit_text($a['bestaetigen_bis']) . '.';
        }
        anm_bestaetigung_erneut($anmId, $durch);
        return 'Gespeichert. Die Anmeldung ist noch nicht bestätigt: Ein neuer Bestätigungslink ist unterwegs, die Frist läuft ab jetzt neu.';
    }
    if ($mail) {
        mail_vorlage_einreihen($a['email'], 'geaendert', ['vorname' => $a['vorname'], 'was' => 'das Team hat deine Anmeldung aktualisiert.', 'uebersicht' => anm_uebersicht_text($anmId)]);
    }
    return 'Gespeichert' . ($mail ? ', die Person bekommt eine Mail mit der Übersicht.' : ' (ohne Mail).');
}

/**
 * Anmeldung von Hand bestätigen (E-98 (4)), z. B. wenn die Bestätigungsmail
 * nicht ankommt. Häkchen für Konto und Newsletter gelten dabei nicht: Sie
 * brauchen den Klick in der Mail. Gibt null oder einen Fehlertext zurück (K-a).
 */
function team_bestaetigen(int $anmId, bool $mail, int $durch): ?string
{
    return anm_sperre(function () use ($anmId, $mail, $durch): ?string {
        $a = team_anm($anmId);
        if ($a === null || $a['status'] !== 'unbestaetigt') {
            return 'Diese Anmeldung ist schon bestätigt oder gibt es nicht mehr.';
        }
        anm_bestaetigen($anmId, time(), $durch, $mail);
        return null;
    });
}

/**
 * Person durch das Team anmelden (Mockup „+ Person anlegen“): gilt sofort als
 * bestätigt. Ist kein Platz frei oder warten schon andere (E-98 (1)), kommt sie
 * auf die Warteliste – außer das Team bestätigt das Überbuchen. Ein vorhandenes
 * Konto mit der Adresse wird nur verknüpft, wenn das Recht dafür da ist
 * (team_darf_konto()); sonst beim nächsten Login der Person. Gibt ['id' => …]
 * oder ['fehler' => [...]] zurück.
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
        $kontoId = $k !== null && $k['rolle'] === 'teilnehmend' && $k['email_bestaetigt_am'] !== null && team_darf_konto((int)$k['id']) ? (int)$k['id'] : null;
        $id = db_einfuegen('anmeldung', anm_spalten($w) + [
            'veranstaltung_id' => va_id(), 'konto_id' => $kontoId, 'newsletter' => 0, 'status' => 'bestaetigt',
            'einwilligung_am' => $jetzt, 'erstellt_am' => $jetzt, 'bestaetigt_am' => $jetzt, 'geaendert_am' => $jetzt,
        ]);
        $fest = $ueberbuchen || anm_frei_selbst(0) > 0;
        anm_platz_anlegen($id, 0, $fest ? 'fest' : 'warte', time());
        audit_schreiben('anmeldung', audit_text('anmeldung', $id, 'vom Team angelegt' . ($fest ? '' : ' (Warteliste)') . ($mail ? '' : ', ohne Mail')), anm_team_konto(), ['anmeldung' => $id]);
        if ($mail) {
            anm_bestaetigt_senden(anm_laden($id));
        }
        return ['id' => $id, 'warteliste' => !$fest];
    });
}

/* ---- Plätze von Hand ----------------------------------------------------- */

/**
 * Platz direkt geben (auch nach der Grenze, Admin 2026-10-29). Ist der Termin
 * voll oder fallen dafür andere Plätze weg (Tausch, E-38), gibt die Funktion
 * ['frage' => [Texte]] zurück, bis das Team bestätigt. Sonst ['ok' => true,
 * 'unbestaetigt' => bool] oder ['fehler' => '…'].
 */
function team_platz_geben(int $anmId, int $terminId, bool $bestaetigt, bool $mail): array
{
    return anm_sperre(function () use ($anmId, $terminId, $bestaetigt, $mail): array {
        $a = team_anm($anmId);
        if ($a === null) {
            return ['fehler' => TEAM_ANM_WEG_TEXT];
        }
        $ok = ['ok' => true, 'unbestaetigt' => $a['status'] !== 'bestaetigt'];
        if ($terminId !== 0 && anm_termin($terminId) === null) {
            return ['fehler' => 'Diesen Termin gibt es im veröffentlichten Programm nicht.'];
        }
        if ($terminId !== 0 && anm_symposium_status($anmId) !== 'fest') {
            return ['fehler' => 'Zuerst einen Platz beim Symposium geben, dann Workshops.'];
        }
        $p = db_zeile('SELECT * FROM platz WHERE anmeldung_id = ? AND termin_id = ? FOR UPDATE', [$anmId, $terminId]);
        if ($p !== null && $p['status'] === 'fest') {
            return $ok;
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
            mail_vorlage_einreihen($a['email'], 'platz_erhalten', ['vorname' => $a['vorname'], 'was' => anm_termin_text($terminId), 'team' => true, 'uebersicht' => anm_uebersicht_text($anmId)]);
        }
        return $ok;
    });
}

/** Meldung nach „Platz geben“ für Personen und Workshops: [Ton, Text]; $r aus team_platz_geben(). */
function team_platz_text(array $r, bool $mail): array
{
    if (!empty($r['unbestaetigt'])) {
        return ['hinweis', 'Platz vergeben. Die Anmeldung ist aber noch nicht bestätigt: Es geht keine Mail raus, und der Platz verfällt mit ihr. Unter „Personen“ kannst du sie von Hand bestätigen oder die Bestätigungsmail erneut schicken.'];
    }
    return ['ok', 'Platz vergeben' . ($mail ? ', die Person bekommt eine Mail.' : ' (ohne Mail).')];
}

/**
 * Plätze unter „Personen“ und „Workshops“ bearbeiten (Aktionen platz, angebot,
 * entfernen). Leitet bei Erfolg weiter; zurück kommt nur, was die Seite noch
 * zeigen muss: ['fehler' => [Text], 'frage' => null | Angaben für team_platz_frage_html()].
 */
function team_platz_aktion(string $aktion, int $anmId, int $terminId, string $ziel): array
{
    $mail = !post_haken('ohne_mail');
    switch ($aktion) {
        case 'platz':
            $r = team_platz_geben($anmId, $terminId, post_haken('bestaetigt'), $mail);
            if (isset($r['ok'])) {
                [$ton, $text] = team_platz_text($r, $mail);
                fertig($ton, $text, $ziel);
            }
            return isset($r['fehler']) ? ['fehler' => [$r['fehler']], 'frage' => null]
                : ['fehler' => [], 'frage' => ['a' => $anmId, 't' => $terminId, 'texte' => $r['frage'], 'mail' => $mail]];
        case 'angebot':
            fertig_oder_fehler(team_angebot(post_zahl('platz')), 'Angebot ist unterwegs (mit Annahmefrist).', $ziel);
        case 'entfernen':
            fertig_oder_fehler(team_platz_entfernen(post_zahl('platz'), $mail), 'Eintrag entfernt' . ($mail ? '.' : ' (ohne Mail).'), $ziel);
    }
    throw new InvalidArgumentException('Unbekannte Platz-Aktion: ' . $aktion);
}

/** Rückfrage vor „Platz geben“, wenn überbucht oder ein anderer Platz storniert wird. */
function team_platz_frage_html(array $frage, string $ziel): string
{
    return '<div class="tausch-bestaetigen" role="alert"><p class="kicker">Bitte bestätigen</p>'
        . '<ul class="tausch">' . implode('', array_map(fn($t) => '<li>' . e($t) . '</li>', $frage['texte'])) . '</ul><div class="aktionen">'
        . aktion_knopf($ziel, 'platz', ['a' => $frage['a'], 't' => $frage['t'], 'bestaetigt' => 1, 'ohne_mail' => $frage['mail'] ? null : 1], 'Ja, Platz geben', '')
        . knopf_link($ziel, 'Abbrechen', 'zweit') . '</div></div>';
}

/**
 * Angebot von Hand schicken (wie beim Nachrücken, mit Annahmefrist), auch
 * nach der Grenze. Nur für einen Wartelisten-Eintrag und nur bei freiem Platz.
 * Die Frist endet spätestens mit dem Beginn, sonst bliebe der Platz bis nach
 * der Veranstaltung blockiert. Gibt eine Fehlermeldung oder null zurück.
 */
function team_angebot(int $platzId, ?int $jetzt = null): ?string
{
    return anm_sperre(function () use ($platzId, $jetzt): ?string {
        $p = db_zeile("SELECT * FROM platz WHERE id = ? AND veranstaltung_id = ? AND status = 'warte' FOR UPDATE", [$platzId, va_id()]);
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
        $jetzt ??= time();
        $beginn = anm_termin_beginn_ts($tid);
        if ($beginn !== null && $beginn <= $jetzt) {
            return 'Für ein Angebot ist es zu spät, es hat schon begonnen. Mit „Platz geben“ geht es noch.';
        }
        $fristTs = min($jetzt + va_zahl('nachrueck_frist_h') * 3600, $beginn ?? PHP_INT_MAX);
        anm_angebot_senden($p, $a, $fristTs, $jetzt);
        audit_schreiben('nachruecken', audit_text('anmeldung', (int)$a['id'], 'Angebot für Termin ' . $tid . ' vom Team'), anm_team_konto(), ['anmeldung' => (int)$a['id']]);
        return null;
    });
}

/**
 * Workshop-Platz, Angebot oder Wartelisten-Eintrag entfernen. Ein frei
 * gewordener Platz geht ans Nachrücken (automatisch bis zur Grenze).
 * Den Platz beim Symposium nimmt nur das Stornieren weg.
 */
function team_platz_entfernen(int $platzId, bool $mail): ?string
{
    return anm_sperre(function () use ($platzId, $mail): ?string {
        $p = db_zeile('SELECT * FROM platz WHERE id = ? AND veranstaltung_id = ? FOR UPDATE', [$platzId, va_id()]);
        if ($p === null || (int)$p['termin_id'] === 0) {
            return 'Diesen Eintrag gibt es nicht mehr.';
        }
        db_ausfuehren('DELETE FROM platz WHERE id = ?', [$platzId]);
        if ($p['status'] !== 'warte') {
            anm_nachruecken((int)$p['termin_id']);
        }
        $was = ($p['status'] === 'warte' ? 'von der Warteliste genommen: ' : 'Platz entfernt: ') . anm_termin_text((int)$p['termin_id']) . '.';
        anm_geaendert_melden((int)$p['anmeldung_id'], $was, $mail, true);
        return null;
    });
}

/* ---- Termine und Aufgaben ------------------------------------------------ */

/** Symposium und alle Termine mit Zahlen: [['id','text','termin','kap','belegt','frei','warte','warte_bestaetigt','angebote']]. */
function team_termine(): array
{
    $liste = [];
    $ids = [0];
    foreach (anm_workshops() as $w) {
        foreach ($w['termine'] as $t) {
            $ids[] = (int)$t['id'];
        }
    }
    $zahlen = anm_termin_zahlen();
    foreach ($ids as $tid) {
        $kap = anm_kapazitaet($tid);
        $z = $zahlen[$tid] ?? ['belegt' => 0, 'warte' => 0, 'warte_bestaetigt' => 0, 'angebote' => 0];
        $liste[] = [
            'id' => $tid, 'text' => $tid === 0 ? 'Symposium' : anm_termin_text($tid), 'termin' => $tid === 0 ? null : anm_termin($tid),
            'kap' => $kap, 'frei' => $kap === null ? null : $kap - $z['belegt'],
        ] + $z;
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
    usort($fest, fn($x, $y) => strcmp($y['status'], $x['status']) ?: name_vergleich([$x['nachname'], $x['vorname']], [$y['nachname'], $y['vorname']]));
    return ['fest' => $fest, 'warte' => array_values(array_filter($z, fn($p) => $p['status'] === 'warte'))];
}

/**
 * „Zu erledigen“ auf der Übersicht (Mockup). Liste von ['art','text','link','knopf'].
 * BetreiberInnen sehen dazu je rote Zeile der Status-Seite eine Aufgabe (AP-15, E-65 (4));
 * Rolle ohne Angabe aus team_tor(). $termine und $mail: team_termine() und
 * mail_stand(), wenn die Seite sie schon geladen hat.
 */
function team_aufgaben(?int $jetzt = null, ?string $rolle = null, ?array $termine = null, ?array $mail = null): array
{
    $jetzt ??= time();
    $rolle ??= (string)(ctx('team_rolle') ?? '');
    $auf = [];
    $grenzeVorbei = $jetzt + va_zahl('nachrueck_frist_h') * 3600 > anm_grenze_ts();
    foreach ($termine ?? team_termine() as $t) {
        if ($t['frei'] !== null && $t['frei'] > 0 && $t['warte_bestaetigt'] > 0) {
            $auf[] = ['art' => 'Manuell', 'text' => $t['text'] . ': ' . $t['frei'] . ($t['frei'] === 1 ? ' Platz' : ' Plätze') . ' frei, ' . $t['warte_bestaetigt'] . ' auf der Warteliste'
                . ($grenzeVorbei ? ' – automatische Angebote sind vorbei.' : ' – das Nachrücken läuft beim nächsten Job.'), 'link' => '/team/workshops?t=' . $t['id'], 'knopf' => 'Vergeben'];
        }
    }
    // Mail-Aufgaben für Admins; BetreiberInnen sehen sie als Status-Zeile (unten)
    $ms = $rolle === 'betreiber' ? ['eingerichtet' => true, 'fehler' => 0] : ($mail ?? mail_stand());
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
function team_passwort_link(int $kontoId): ?string
{
    $k = konto_laden($kontoId);
    if ($k === null || $k['rolle'] !== 'teilnehmend') {
        return 'Dieses Konto gibt es nicht mehr, oder es ist inzwischen ein Team-Konto.';
    }
    if ($k['email_bestaetigt_am'] === null) {
        return 'Kein Link verschickt: Die Adresse ist noch nicht bestätigt. Über „Passwort vergessen“ beim Einloggen bekommt die Person einen neuen Bestätigungslink.';
    }
    tk_link_senden($k, 'passwort');
    audit_schreiben('konto', audit_text('konto', $kontoId, 'Passwort-Link vom Team geschickt'), anm_team_konto(), ['konto' => $kontoId]);
    return null;
}

/**
 * Teilnehmenden-Konto ins Team holen (E-41; nur Betreiber, mit Code auf der
 * Seite geprüft). Beim nächsten Login wird der zweite Faktor eingerichtet.
 */
function team_rolle_vergeben(int $kontoId, string $rolle): ?string
{
    $k = konto_laden($kontoId);
    if ($k === null || $k['rolle'] !== 'teilnehmend' || !in_array($rolle, TEAM_ROLLEN, true)) {
        return 'Nicht geändert: Hier bekommen nur Konten von Teilnehmenden eine Rolle. Team-Konten änderst du unter „Team-Konten“.';
    }
    konto_rolle_setzen($kontoId, $rolle, anm_team_konto());
    db_ausfuehren('UPDATE konto SET email_bestaetigt_am = COALESCE(email_bestaetigt_am, ?) WHERE id = ?', [db_jetzt(), $kontoId]);
    // Ohne Passwort: Einrichtungslink wie bei neuen Team-Konten (E-43)
    $link = $k['passwort_hash'] === null ? konto_link_url(konto_link_erzeugen($kontoId, 'einrichten', anm_team_konto())) : '';
    mail_vorlage_einreihen($k['email'], 'team_rolle', ['vorname' => tk_namen($k)['vorname'], 'rolle' => ROLLEN[$rolle], 'link' => $link]);
    return null;
}

/* ---- Zahlen für die Übersicht -------------------------------------------- */

/** Bestätigte Anmeldungen der Veranstaltung seit einem Zeitpunkt (Übersicht „seit gestern“). */
function team_bestaetigt_seit(int $ts): int
{
    return db_zahl("SELECT COUNT(*) FROM anmeldung WHERE veranstaltung_id = ? AND status = 'bestaetigt' AND bestaetigt_am >= ?", [va_id(), db_zeit($ts)]);
}

/**
 * Essen zu bestellen: Wünsche der bestätigten Anmeldungen mit festem Platz beim
 * Symposium, wie die Essensliste im Export; die Warteliste zählt nicht mit.
 * [essen => anzahl] für alle Wünsche, $bg nur für eine Berufsgruppe.
 */
function team_essen_zahlen(string $bg = ''): array
{
    $essen = array_fill_keys(array_keys(ANM_ESSEN), 0);
    foreach (db_zeilen(
        "SELECT a.essen, COUNT(*) AS n FROM anmeldung a JOIN platz p ON p.anmeldung_id = a.id AND p.termin_id = 0 AND p.status = 'fest'
         WHERE a.veranstaltung_id = ? AND a.status = 'bestaetigt'" . ($bg !== '' ? ' AND a.berufsgruppe = ?' : '') . ' GROUP BY a.essen',
        $bg !== '' ? [va_id(), $bg] : [va_id()]
    ) as $z) {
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
