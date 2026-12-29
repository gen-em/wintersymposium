<?php
declare(strict_types=1);

/*
 * Ratenschutz, nur der Kern aus NAdoku ratelimit_lib.php (ohne Sperrleiter
 * und Mail-Alarm, E-18).
 *
 * Ein "Topf" ist ein Zweck (z. B. 'health'), ein "Merkmal" ein Hash der
 * Herkunft (IP) oder einer Kennung (E-Mail). Gespeichert wird nur der
 * HMAC mit dem Geheimnis aus config.php, nie die IP selbst (R-02).
 *
 * Ablauf: Vor der Prüfung rate_erlaubt(); bei Fehlschlag rate_misserfolg();
 * bei Erfolg rate_erfolg(). Nach max Fehlversuchen im Fenster ist das
 * Merkmal für die Sperrdauer gesperrt.
 *
 * Die Grenzen sind technische Sicherheitswerte, keine Veranstaltungs-
 * einstellungen (R-11 betrifft sie nicht).
 */

const RATE_TOEPFE = [
    // topf          => [max Fehlversuche, Fenster s, Sperre s]
    'installation' => [5, 900, 900],
    'health'       => [10, 600, 600],
    'jobs'         => [10, 600, 600],
    // Team-Login: je Herkunft großzügig, je Konto streng
    'login_ip'     => [30, 900, 900],
    'login'        => [5, 900, 900],
    // Login von einer bekannten IP des Kontos (O-47): eigener Zähler je Konto und IP
    'login_bekannt' => [5, 900, 900],
    'zweitfaktor'  => [5, 900, 900],
    // Mail-Codes je Konto (Review S-9): jeder Versand zählt
    'mailcode_minute' => [1, 60, 60],
    'mailcode'     => [10, 3600, 3600],
    'einrichten'   => [10, 900, 900],
    'notzugang'    => [3, 3600, 3600],
    // Anmeldung und Link per Mail (AP-4): jede Absendung zählt. Je Herkunft weit gefasst:
    // Hinter einer Adresse steht oft eine ganze Klinik (E-109)
    'anmelden'     => [150, 3600, 3600],
    'link_ip'      => [60, 3600, 3600],
    'adresse_ip'   => [10, 3600, 3600], // neue Adresse eintragen: Mail an eine beliebige Adresse, daher eng
    'link_ziel'    => [3, 3600, 3600],
    // Mails, die eine Anmeldung selbst auslöst (Bestätigung noch einmal, Workshops, Essen; E-101 (4)): jeder Versand zählt
    'anm_mail'     => [20, 3600, 3600],
];

function rate_grenze(string $topf): array
{
    if (!isset(RATE_TOEPFE[$topf])) {
        throw new InvalidArgumentException('Unbekannter Ratenschutz-Topf: ' . $topf);
    }
    [$max, $fenster, $sperre] = RATE_TOEPFE[$topf];
    return ['max' => $max, 'fenster' => $fenster, 'sperre' => $sperre];
}

/** „Bitte warte 15 Minuten und versuche es dann noch einmal.“ – Wartezeit aus der Sperre des Topfs. */
function rate_warten_text(string $topf): string
{
    return 'Bitte warte ' . dauer_text(rate_grenze($topf)['sperre']) . ' und versuche es dann noch einmal.';
}

/** Sperr-Meldung für die Oberfläche (V-48): „Zu viele Versuche. Bitte warte …“; $was z. B. „falsche Codes“. */
function rate_text(string $topf, string $was = 'Versuche'): string
{
    return 'Zu viele ' . $was . '. ' . rate_warten_text($topf);
}

/** IP der Anfrage (REMOTE_ADDR; Proxy-Kopfzeilen werden bewusst nicht gelesen). */
function rate_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
}

/**
 * Herkunft für den Ratenschutz: IPv4 die Adresse; IPv6 das /64-Netz, denn ein
 * Anschluss hat dort beliebig viele Adressen (E-98 (5)).
 */
function rate_herkunft(): string
{
    $ip = rate_ip();
    $roh = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? (string)inet_pton($ip) : '';
    if ($roh === '') {
        return $ip;
    }
    if (str_starts_with($roh, str_repeat("\0", 10) . "\xff\xff")) {
        return (string)inet_ntop(substr($roh, 12)); // IPv4 in IPv6-Schreibweise
    }
    return inet_ntop(substr($roh, 0, 8) . str_repeat("\0", 8)) . '/64';
}

function rate_merkmal(string $wert): string
{
    return hash_hmac('sha256', $wert, (string)konfig('geheimnis', ''));
}

function rate_merkmal_ip(): string
{
    return rate_merkmal('ip:' . rate_herkunft());
}

function rate_merkmal_kennung(string $kennung): string
{
    return rate_merkmal('kennung:' . mb_strtolower(trim($kennung)));
}

/** Ist das Merkmal gerade nicht gesperrt? */
function rate_erlaubt(string $topf, string $merkmal, ?int $jetzt = null): bool
{
    rate_grenze($topf);
    $jetzt ??= time();
    $bis = db_wert('SELECT gesperrt_bis FROM rate_limit WHERE topf = ? AND merkmal = ?', [$topf, $merkmal]);
    return $bis === null || db_ts($bis) <= $jetzt;
}

/**
 * Fehlversuch zählen; sperrt bei Erreichen der Grenze. Gibt true zurück, wenn
 * jetzt gesperrt. Eine einzige Anweisung: Lesen und danach Schreiben ließe
 * gleichzeitige Anfragen aufeinander warten, bis MySQL eine davon abbricht.
 */
function rate_misserfolg(string $topf, string $merkmal, ?int $jetzt = null): bool
{
    $g = rate_grenze($topf);
    $jetzt ??= time();
    $ab = db_zeit($jetzt - $g['fenster']);
    $bis = db_zeit($jetzt + $g['sperre']);
    // MySQL setzt die Spalten der Reihe nach: gesperrt_bis sieht den neuen Zähler, das Fenster kommt zuletzt
    db_ausfuehren(
        'INSERT INTO rate_limit (topf, merkmal, fenster_start, fehlversuche, gesperrt_bis) VALUES (?, ?, ?, 1, ?)
         ON DUPLICATE KEY UPDATE
            fehlversuche = IF(fenster_start < ?, 1, fehlversuche + 1),
            gesperrt_bis = IF(fehlversuche >= ' . (int)$g['max'] . ', ?, IF(fenster_start < ?, NULL, gesperrt_bis)),
            fenster_start = IF(fenster_start < ?, VALUES(fenster_start), fenster_start)',
        [$topf, $merkmal, db_zeit($jetzt), $g['max'] <= 1 ? $bis : null, $ab, $bis, $ab, $ab]
    );
    return !rate_erlaubt($topf, $merkmal, $jetzt);
}

/**
 * Bremse für Formulare, die eine Mail an eine eingegebene Adresse schicken: je
 * Herkunft ($topfIp) und je Ziel ($kennung wie 'link:<adresse>'). Jede
 * Absendung zählt, auch eine abgewiesene. false, wenn eine Grenze erreicht war.
 */
function rate_link_erlaubt(string $kennung, string $topfIp = 'link_ip'): bool
{
    $ip = rate_merkmal_ip();
    $ziel = rate_merkmal_kennung($kennung);
    $ok = rate_erlaubt($topfIp, $ip) && rate_erlaubt('link_ziel', $ziel);
    rate_misserfolg($topfIp, $ip);
    rate_misserfolg('link_ziel', $ziel);
    return $ok;
}

/** Erfolg: Zähler für dieses Merkmal zurücksetzen. */
function rate_erfolg(string $topf, string $merkmal): void
{
    db_ausfuehren('DELETE FROM rate_limit WHERE topf = ? AND merkmal = ?', [$topf, $merkmal]);
}

/**
 * Antwortzeit angleichen: wartet, bis seit $beginn (microtime(true)) mindestens
 * $mindestSekunden vergangen sind. Verhindert, dass die Dauer verrät, ob eine
 * Adresse bekannt ist (R-03).
 */
function rate_gleiche_dauer(float $beginn, float $mindestSekunden = 0.35): void
{
    $rest = $mindestSekunden - (microtime(true) - $beginn);
    if ($rest > 0) {
        usleep((int)round($rest * 1_000_000));
    }
}

/* ---- Bekannte IPs je Konto (O-47) ---------------------------------------- */

/**
 * Wie lange eine IP nach dem letzten erfolgreichen Login als bekannt gilt.
 * Technischer Sicherheitswert (R-11 betrifft ihn nicht).
 */
const RATE_BEKANNT_TAGE = 30;

/** HMAC aus Konto und IP; die IP selbst wird nie gespeichert (R-02). */
function rate_merkmal_bekannt(int $kontoId): string
{
    return rate_merkmal('bekannt:' . $kontoId . ':' . rate_herkunft());
}

/** Nach einem erfolgreichen Login: diese IP gilt für das Konto 30 Tage als bekannt. */
function rate_bekannt_merken(int $kontoId, ?int $jetzt = null): void
{
    $jetzt ??= time();
    db_ausfuehren(
        'INSERT INTO login_bekannt (konto_id, merkmal, zuletzt) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE zuletzt = VALUES(zuletzt)',
        [$kontoId, rate_merkmal_bekannt($kontoId), db_zeit($jetzt)]
    );
}

/** Hat sich das Konto von dieser IP in den letzten 30 Tagen erfolgreich eingeloggt? */
function rate_bekannt(int $kontoId, ?int $jetzt = null): bool
{
    $jetzt ??= time();
    return db_gibt_es(
        'SELECT COUNT(*) FROM login_bekannt WHERE konto_id = ? AND merkmal = ? AND zuletzt >= ?',
        [$kontoId, rate_merkmal_bekannt($kontoId), db_zeit($jetzt - RATE_BEKANNT_TAGE * 86400)]
    );
}

/** Abgelaufene Einträge entfernen (Job 'aufraeumen'). */
function rate_aufraeumen(?int $jetzt = null): int
{
    $jetzt ??= time();
    $laengstesFenster = max(array_map(fn(array $t) => max($t[1], $t[2]), RATE_TOEPFE));
    $grenze = db_zeit($jetzt - $laengstesFenster);
    $jetztDb = db_zeit($jetzt);
    $n = db_ausfuehren(
        'DELETE FROM rate_limit WHERE fenster_start < ? AND (gesperrt_bis IS NULL OR gesperrt_bis < ?)',
        [$grenze, $jetztDb]
    )->rowCount();
    // Bekannte IPs nach 30 Tagen ohne Login vergessen (O-47)
    return $n + db_ausfuehren('DELETE FROM login_bekannt WHERE zuletzt < ?', [db_zeit($jetzt - RATE_BEKANNT_TAGE * 86400)])->rowCount();
}
