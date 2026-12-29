<?php
declare(strict_types=1);

/*
 * Mailversand (AP-4, Grundlage aus AP-6 vorgezogen; E-13, R-02, R-08).
 *
 * Jede Mail geht zuerst in die Warteschlange (Tabelle mail_ausgang) und wird
 * dann versendet: direkt nach der Antwort an den Browser (mail_nach_antwort)
 * und spätestens beim nächsten Job-Lauf. So bleibt die Antwortzeit gleich,
 * egal ob eine Mail entsteht (R-03), und ein langsamer Mailserver hält keine
 * Seite auf. Nach dem Versand werden Empfänger, Betreff und Text geleert
 * (R-02); stehen bleibt nur, dass und wann versendet wurde (Tageszähler).
 *
 * Zwei Postfächer (E-13, E-50): 'system' (anmeldung@, Bestätigungen, Links)
 * und 'newsletter' (newsletter@, Rundmails), jedes mit eigenem Tageslimit.
 * Rundmails (AP-6) stehen nur als Verweis in der Warteschlange und werden
 * erst beim Versand aus Mailing und Anmeldung zusammengesetzt (rundmail_lib).
 *
 * Konfiguration in config.php unter 'mail' (siehe config.example.php):
 *   modus 'smtp'  – Versand über SMTP (implizites TLS oder STARTTLS)
 *   modus 'datei' – nur für Tests: jede Mail als Datei in var/mails/
 * Ohne Eintrag gilt in der Entwicklung 'datei', sonst 'smtp'; fehlt dann der
 * Host, bleiben Mails in der Warteschlange und der Team-Bereich warnt.
 *
 * SMTP-Client nach NAdoku smtp.php: ein Zeitbudget für den ganzen Versand
 * (nicht je Zeile), Empfänger ohne Zeilenumbrüche, keine Adressen im Protokoll.
 */

/**
 * Priorität: System-Mails (Bestätigung, Links, Codes, Angebote) zuerst, dann
 * Sammelmails des Systems (viele auf einmal: Bescheinigungen, neue Uhrzeiten,
 * E-99), zuletzt Rundmails (AP-6). Nur System-Mails gehen über das Tageslimit.
 */
const MAIL_PRIO_SYSTEM = 1;
const MAIL_PRIO_SAMMEL = 3;
const MAIL_PRIO_RUNDMAIL = 5;
/** Zeitbudget je SMTP-Versand in Sekunden, bis die Mail übertragen ist (Hoster: 5 s, R-08). */
const MAIL_SMTP_FRIST_S = 5;
/** So lange wartet der Versand danach auf die Annahme; manche Server prüfen die Mail zuerst (Spam, Viren). */
const MAIL_SMTP_ANNAHME_S = 60;
/** Dasselbe für Testmails: Da wartet jemand vor der Seite. */
const MAIL_SMTP_ANNAHME_TEST_S = 20;
/** Übertragen, aber keine Antwort: Die Mail kann angekommen sein, ein neuer Versuch schickte sie womöglich doppelt. */
const MAIL_ANNAHME_OFFEN = 'Der Mailserver hat die Annahme nicht bestätigt; die Mail kann angekommen sein. Kein neuer Versuch.';
/** Anteil des Tageslimits, den Rundmails über das System-Postfach frei lassen (für Bestätigungen und Links). */
const MAIL_SYSTEM_RESERVE = 0.2;
const MAIL_POSTFAECHER = ['system' => 'System (anmeldung@)', 'newsletter' => 'Newsletter (newsletter@)'];
/** Wiederholungen nach einem Fehlschlag (Minuten bis zum nächsten Versuch). */
const MAIL_WIEDERHOLUNG_MIN = [5, 30, 120, 360];
/**
 * Art eines Fehlschlags (mail_fehler_art(), E-101). Ohne Art zählt er als
 * Versuch dieser Mail; nach allen Versuchen ist sie „fehlgeschlagen“.
 *   server   Mailserver nicht erreichbar, Login oder Absender abgelehnt: betrifft alle Mails des Postfachs
 *   spaeter  gerade überlastet oder Grenze des Hosters erreicht
 *   adresse  Empfängeradresse gibt es nicht: kein neuer Versuch
 * „server“ und „spaeter“ zählen nicht als Versuch – die Mail wartet, bis es wieder geht.
 */
const MAIL_ART_SERVER = 'server';
const MAIL_ART_SPAETER = 'spaeter';
const MAIL_ART_ADRESSE = 'adresse';
/** Pause bis zum nächsten Versuch nach „server“ und „spaeter“ (Minuten). */
const MAIL_PAUSE_MIN = [MAIL_ART_SERVER => 5, MAIL_ART_SPAETER => 30];
/** So lange wartet eine Mail ohne verbrauchten Versuch; danach zählt jeder Fehlschlag, damit nichts ewig liegt. */
const MAIL_WARTEN_TAGE = 7;
/** Versendete und fehlgeschlagene Einträge werden nach so vielen Tagen gelöscht. */
const MAIL_AUFBEWAHREN_TAGE = 30;

function mail_konfig(string $postfach = 'system'): array
{
    $c = konfig('mail', []);
    $c = is_array($c) ? $c : [];
    $nl = is_array($c['newsletter'] ?? null) ? $c['newsletter'] : null;
    unset($c['newsletter']);
    $c += [
        'modus' => entwicklung() ? 'datei' : 'smtp',
        'host' => '',
        'port' => 465,
        'verschluesselung' => 'ssl',
        'benutzer' => '',
        'passwort' => '',
        'absender' => '',
        'absender_name' => 'Wintersymposium Notfallmedizin',
        'antwort_an' => '',
        'tageslimit' => 450,
        'umleiten_an' => '',
    ];
    $c['postfach'] = 'system';
    if ($postfach === 'newsletter') {
        // Zweites Postfach: eigene Anmeldung, Absender und Tageslimit; Server wie beim System-Postfach
        $c['postfach'] = 'newsletter';
        $c['eingetragen'] = $nl !== null;
        $c = array_merge($c, array_intersect_key($nl ?? [], array_flip(['host', 'port', 'verschluesselung', 'benutzer', 'passwort', 'absender', 'absender_name', 'tageslimit'])));
        if ($nl === null || !isset($nl['absender'])) {
            $c['absender'] = '';
        }
    }
    return $c;
}

/** Ist das Postfach nutzbar? newsletter@ braucht einen eigenen Eintrag in config.php (außer im Datei-Modus). */
function mail_postfach_da(string $postfach): bool
{
    if ($postfach === 'system') {
        return mail_eingerichtet();
    }
    $c = mail_konfig('newsletter');
    return $c['modus'] === 'datei' || (!empty($c['eingetragen']) && trim((string)$c['host']) !== '');
}

/** Tageslimit eines Postfachs und die Grenze, bis zu der Rundmails darüber gehen. */
function mail_limit(string $postfach): array
{
    $limit = max(0, (int)mail_konfig($postfach)['tageslimit']);
    return ['limit' => $limit, 'rundmail' => $postfach === 'system' ? (int)floor($limit * (1 - MAIL_SYSTEM_RESERVE)) : $limit];
}

/** Absender: aus der Konfiguration, sonst anmeldung@ der Haupt-Domain (E-13). */
function mail_absender(array $c): string
{
    $nl = ($c['postfach'] ?? 'system') === 'newsletter';
    // Einstellung im Team-Bereich (System → Technik, E-27/AP-5) vor config.php
    $a = trim((string)(einstellung($nl ? 'mail_absender_newsletter' : 'mail_absender') ?? ''));
    if ($a !== '') {
        return $a;
    }
    $a = trim((string)$c['absender']);
    return $a !== '' ? $a : ($nl ? 'newsletter@' : 'anmeldung@') . (host_haupt() ?? 'localhost');
}

/** Anzeigename des Absenders: Einstellung vor config.php. */
function mail_absender_name(array $c): string
{
    $nl = ($c['postfach'] ?? 'system') === 'newsletter';
    // System-Postfach: Dachmarke (E-67, E-71); Newsletter: eigene Einstellung, sonst die Dachmarke
    $n = $nl ? trim((string)(einstellung('mail_absender_name_newsletter') ?? '')) : '';
    return $n !== '' ? $n : reihe_name();
}

/** Ist der Versand eingerichtet? (Datei-Modus zählt als eingerichtet.) */
function mail_eingerichtet(): bool
{
    $c = mail_konfig();
    if ($c['modus'] === 'datei') {
        return true;
    }
    return trim((string)$c['host']) !== '';
}

/** Adresse für den Versand prüfen und normieren (klein, ohne Leerraum) oder null. */
function mail_adresse(string $roh): ?string
{
    $e = mb_strtolower(trim($roh));
    if ($e === '' || strlen($e) > 190 || strcspn($e, "\r\n") !== strlen($e) || filter_var($e, FILTER_VALIDATE_EMAIL) === false) {
        return null;
    }
    return $e;
}

/** Mail in die Warteschlange stellen. Gibt die ID zurück. */
function mail_einreihen(string $an, string $betreff, string $text, int $prio = MAIL_PRIO_SYSTEM, ?string $html = null, ?string $absenderName = null): int
{
    $adresse = mail_adresse($an);
    if ($adresse === null) {
        throw new InvalidArgumentException('Unbrauchbare Empfängeradresse.');
    }
    $jetzt = db_jetzt();
    $id = db_einfuegen('mail_ausgang', [
        'an' => $adresse, 'betreff' => $betreff, 'text' => $text, 'html' => $html, 'absender_name' => $absenderName, 'prio' => $prio,
        'status' => 'offen', 'versuche' => 0, 'naechster_versuch' => $jetzt, 'erstellt_am' => $jetzt,
    ]);
    mail_nach_antwort_vormerken();
    return $id;
}

/** Im Web nach der Antwort senden (auch nach einer Umleitung mit exit); Jobs und Tests senden selbst. */
function mail_nach_antwort_vormerken(): void
{
    ctx_setzen('mail_neu', true);
    if (PHP_SAPI !== 'cli' && empty(ctx('mail_shutdown'))) {
        ctx_setzen('mail_shutdown', true);
        register_shutdown_function('mail_nach_antwort');
    }
}

/** Mail aus einer Vorlage einreihen. */
function mail_vorlage_einreihen(string $an, string $vorlage, array $daten, int $prio = MAIL_PRIO_SYSTEM): int
{
    [$betreff, $text] = mail_vorlage($vorlage, $daten);
    // HTML-Fassung im Erscheinungsbild (O-40); der Text bleibt für Programme ohne HTML
    // Absender (E-67): Veranstaltung bei Mails zu einer Anmeldung, sonst die Reihe
    $absender = in_array($vorlage, MAIL_VORLAGEN_ALLGEMEIN, true) ? reihe_name() : va_absender_name();
    return mail_einreihen($an, $betreff, $text, $prio, mail_html_aus_text($vorlage, $betreff, $text), $absender);
}

/** Heute (Ortszeit) versendete Mails – für das Tageslimit (je Postfach oder alle). */
function mail_heute_gesendet(?int $jetzt = null, ?string $postfach = null): int
{
    $jetzt ??= time();
    $tag = (new DateTimeImmutable('@' . $jetzt))->setTimezone(new DateTimeZone(ANZEIGE_ZEITZONE))->format('Y-m-d');
    $ab = lokal_nach_utc($tag . ' 00:00:00');
    if ($postfach === null) {
        return db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE status = 'gesendet' AND gesendet_am >= ?", [$ab]);
    }
    return db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE status = 'gesendet' AND gesendet_am >= ? AND postfach = ?", [$ab, $postfach]);
}

/**
 * Fällige Mails senden: System-Mails immer, Sammelmails und Rundmails nur bis
 * zum Tageslimit ihres Postfachs – über anmeldung@ nur bis 80 %, damit
 * Bestätigungen Platz haben (der Rest wartet auf den nächsten Tag, E-50). Höchstens $max Mails und
 * etwa $budget Sekunden. Gibt Zahlen zurück: gesendet, fehler, wartet.
 */
function mail_senden_faellige(int $max = 20, float $budget = 20.0, ?int $jetzt = null): array
{
    $jetzt ??= time();
    $ende = microtime(true) + $budget;
    $erg = ['gesendet' => 0, 'fehler' => 0, 'wartet' => 0];
    if (!mail_eingerichtet()) {
        $erg['wartet'] = db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE status = 'offen'");
        return $erg;
    }
    $jetztDb = db_zeit($jetzt);
    $gestoert = []; // Postfächer, deren Server in diesem Lauf nichts annimmt
    // Hängengebliebene Versuche (Abbruch mitten im Versand) nach 10 min freigeben: höchstens so oft wie
    // nach einem Fehler und nie, wenn die Mail schon übertragen war
    foreach (db_zeilen("SELECT id, versuche, COALESCE(fehler, 'Versand abgebrochen') AS fehler FROM mail_ausgang WHERE status = 'sendet' AND naechster_versuch < ?", [db_zeit($jetzt - 600)]) as $h) {
        if ((int)$h['versuche'] > count(MAIL_WIEDERHOLUNG_MIN) || $h['fehler'] === MAIL_ANNAHME_OFFEN) {
            mail_gescheitert((int)$h['id'], (int)$h['versuche'], $h['fehler']);
        } else {
            db_ausfuehren("UPDATE mail_ausgang SET status = 'offen', fehler = ? WHERE id = ? AND status = 'sendet'", [$h['fehler'], $h['id']]);
        }
    }
    for ($i = 0; $i < $max && microtime(true) < $ende; $i++) {
        // Je Postfach: alles, ab dem Tageslimit nur System-Mails, bei einer Störung nichts
        $wo = [];
        foreach (array_diff(array_keys(MAIL_POSTFAECHER), $gestoert) as $p) {
            $wo[] = "(postfach = '$p'" . (mail_heute_gesendet($jetzt, $p) < mail_limit($p)['rundmail'] ? '' : ' AND prio = ' . MAIL_PRIO_SYSTEM) . ')';
        }
        $z = $wo === [] ? null : db_zeile(
            "SELECT id, an, betreff, text, html, absender_name, prio, postfach, rundmail_id, anmeldung_id, nl_person_id, versuche, erstellt_am FROM mail_ausgang
             WHERE status = 'offen' AND naechster_versuch <= ? AND (" . implode(' OR ', $wo) . ') ORDER BY prio, id LIMIT 1',
            [$jetztDb]
        );
        if ($z === null) {
            break;
        }
        // Eintrag für diesen Lauf beanspruchen (zwei gleichzeitige Läufe senden nicht doppelt); die Zeit
        // jetzt, nicht die vom Beginn: ein langsamer Lauf kann länger als die 10 Minuten oben dauern
        $n = db_ausfuehren("UPDATE mail_ausgang SET status = 'sendet', versuche = versuche + 1, naechster_versuch = ?, fehler = NULL WHERE id = ? AND status = 'offen'", [db_zeit(max($jetzt, time())), $z['id']])->rowCount();
        if ($n !== 1) {
            continue;
        }
        $opt = ['postfach' => $z['postfach']] + ($z['html'] !== null ? ['html' => $z['html']] : []) + ($z['absender_name'] !== null ? ['absender_name' => $z['absender_name']] : []);
        $an = $z['an'];
        $betreff = $z['betreff'];
        $text = $z['text'];
        $fehler = null;
        if ($z['rundmail_id'] !== null) {
            // Rundmail erst jetzt zusammensetzen, an die Adresse von jetzt (M-15). Gelöscht wird
            // der Eintrag nur, wenn die Anmeldung storniert oder die Person abgemeldet ist; fehlt
            // das Mailing selbst, ist das ein Fehler mit Wiederholung (Review B-1)
            if (rm_laden((int)$z['rundmail_id']) === null) {
                $fehler = 'Mailing ' . (int)$z['rundmail_id'] . ' nicht gefunden';
            } else {
                $m = $z['nl_person_id'] !== null ? rm_mail_fuer_nl((int)$z['rundmail_id'], (int)$z['nl_person_id']) : rm_mail_fuer((int)$z['rundmail_id'], (int)$z['anmeldung_id']);
                if ($m === null) {
                    rm_empfaenger_entfernen((int)$z['rundmail_id'], (int)$z['id'], $an);
                    continue;
                }
                if ($m['an'] !== $an) {
                    rm_empfaenger_umstellen((int)$z['rundmail_id'], (int)$z['id'], $an, $m['an']);
                }
                [$an, $betreff, $text] = [$m['an'], $m['betreff'], $m['text']];
                $opt = ['postfach' => $z['postfach'], 'html' => $m['html'], 'bilder' => $m['bilder'], 'rundmail' => true, 'kopf' => $m['kopf'] ?? [], 'absender_name' => $m['absender_name'] ?? null];
            }
        }
        // Übertragen, Antwort steht aus: vermerken, falls der Server diesen Lauf beim Warten abbricht
        $opt['uebertragen'] = fn() => db_ausfuehren('UPDATE mail_ausgang SET fehler = ? WHERE id = ?', [MAIL_ANNAHME_OFFEN, $z['id']]);
        $art = null;
        $fehler ??= mail_zustellen($an, $betreff, $text, $opt, $art);
        if ($fehler === null) {
            // R-02: Inhalt und Empfänger nach dem Versand leeren; die Zahl bleibt am Mailing (M-15)
            db_ausfuehren("UPDATE mail_ausgang m LEFT JOIN rundmail r ON r.id = m.rundmail_id
                SET m.status = 'gesendet', m.gesendet_am = ?, m.an = '', m.betreff = '', m.text = '', m.html = NULL, m.absender_name = NULL, m.fehler = NULL, r.gesendet_zahl = r.gesendet_zahl + 1
                WHERE m.id = ?", [db_zeit(max($jetzt, time())), $z['id']]);
            // Die Adresse geht wieder: ältere Fehlschläge markieren sie nicht mehr (mail_fehler_adressen)
            db_ausfuehren("UPDATE mail_ausgang SET spaeter_ok = 1 WHERE status = 'fehler' AND an = ?", [$an]);
            mail_stoerung_merken($z['postfach'], null);
            $erg['gesendet']++;
            continue;
        }
        $erg['fehler']++;
        if (isset(MAIL_PAUSE_MIN[$art]) && db_ts($z['erstellt_am']) > $jetzt - MAIL_WARTEN_TAGE * 86400) {
            // Liegt nicht an dieser Mail: zählt nicht als Versuch, sie bleibt in der Warteschlange (E-101)
            db_ausfuehren("UPDATE mail_ausgang SET status = 'offen', versuche = ?, naechster_versuch = ?, fehler = ? WHERE id = ?", [$z['versuche'], db_zeit($jetzt + 60 * MAIL_PAUSE_MIN[$art]), $fehler, $z['id']]);
            if ($art === MAIL_ART_SERVER) {
                $gestoert[] = $z['postfach'];
                if (!mail_stoerung_merken($z['postfach'], $jetztDb)) {
                    continue; // steht seit dem Beginn der Störung im Fehlerprotokoll
                }
            }
        } else {
            $versuche = (int)$z['versuche'] + 1;
            if ($versuche > count(MAIL_WIEDERHOLUNG_MIN) || $fehler === MAIL_ANNAHME_OFFEN || $art === MAIL_ART_ADRESSE) {
                mail_gescheitert((int)$z['id'], $versuche, $fehler);
            } else {
                $naechster = db_zeit($jetzt + 60 * MAIL_WIEDERHOLUNG_MIN[$versuche - 1]);
                db_ausfuehren("UPDATE mail_ausgang SET status = 'offen', versuche = ?, naechster_versuch = ?, fehler = ? WHERE id = ?", [$versuche, $naechster, $fehler, $z['id']]);
            }
        }
        error_log('Mail ' . $z['id'] . ': ' . $fehler);
    }
    $erg['wartet'] = db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE status = 'offen'");
    return $erg;
}

/** Mail beim Senden endgültig gescheitert: Status und Zahl am Mailing (M-15) in einem Schritt. */
function mail_gescheitert(int $id, int $versuche, string $fehler): void
{
    db_ausfuehren("UPDATE mail_ausgang m LEFT JOIN rundmail r ON r.id = m.rundmail_id SET m.status = 'fehler', m.versuche = ?, m.fehler = ?, r.fehler_zahl = r.fehler_zahl + 1
        WHERE m.id = ? AND m.status = 'sendet'", [$versuche, $fehler, $id]);
}

/** Beginn einer Störung je Postfach merken ($seit) oder mit null aufheben. true, wenn sich etwas geändert hat. */
function mail_stoerung_merken(string $postfach, ?string $seit): bool
{
    if ((mail_stoerung($postfach) === null) === ($seit === null)) {
        return false;
    }
    einstellung_setzen('mail_stoerung_' . $postfach, $seit);
    return true;
}

/** Seit wann nimmt der Mailserver für dieses Postfach nichts an (UTC)? null = keine Störung. */
function mail_stoerung(string $postfach): ?string
{
    $s = (string)(einstellung('mail_stoerung_' . $postfach) ?? '');
    return $s === '' ? null : $s;
}

/** Bedingung: fehlgeschlagene Mails, die sich ohne Gefahr einer doppelten Mail noch einmal senden lassen. */
const MAIL_ERNEUT_SQL = "status = 'fehler' AND fehler <> ? AND (rundmail_id IS NULL OR rundmail_id IN (SELECT id FROM rundmail WHERE status <> 'abgebrochen'))";

/** So viele fehlgeschlagene Mails nimmt mail_erneut_senden() wieder auf. */
function mail_erneut_zahl(): int
{
    return db_zahl('SELECT COUNT(*) FROM mail_ausgang WHERE ' . MAIL_ERNEUT_SQL, [MAIL_ANNAHME_OFFEN]);
}

/**
 * Fehlgeschlagene Mails wieder in die Warteschlange stellen (System → Status,
 * E-101), protokolliert. Nicht dabei: Mails, die vielleicht schon angekommen
 * sind, und solche abgebrochener Mailings. Gibt die Zahl zurück.
 */
function mail_erneut_senden(?int $durch): int
{
    $n = db_transaktion(function (): int {
        // Was wieder wartet, zählt am Mailing nicht mehr als gescheitert (M-15)
        db_ausfuehren('UPDATE rundmail r JOIN (SELECT rundmail_id, COUNT(*) AS n FROM mail_ausgang WHERE rundmail_id IS NOT NULL AND ' . MAIL_ERNEUT_SQL . ' GROUP BY rundmail_id) m ON m.rundmail_id = r.id
            SET r.fehler_zahl = r.fehler_zahl-LEAST(r.fehler_zahl, m.n)', [MAIL_ANNAHME_OFFEN]);
        return db_ausfuehren('UPDATE mail_ausgang SET versuche = 0, naechster_versuch = ?, fehler = NULL, spaeter_ok = 0, status = \'offen\' WHERE ' . MAIL_ERNEUT_SQL, [db_jetzt(), MAIL_ANNAHME_OFFEN])->rowCount();
    });
    if ($n > 0) {
        audit_schreiben('mail', $n . ($n === 1 ? ' fehlgeschlagene Mail' : ' fehlgeschlagene Mails') . ' erneut in den Versand gestellt', $durch);
        mail_nach_antwort_vormerken();
    }
    return $n;
}

/**
 * Nach der Antwort an den Browser senden, was diese Anfrage eingereiht hat.
 * Der Browser wartet nicht darauf (gleiche Antwortzeit, R-03).
 */
function mail_nach_antwort(): void
{
    if (empty(ctx('mail_neu'))) {
        return;
    }
    ctx_setzen('mail_neu', false);
    antwort_abschliessen();
    try {
        mail_senden_faellige(5, 12.0);
    } catch (Throwable $ex) {
        error_log('Mailversand nach der Antwort: ' . $ex->getMessage());
    }
}

/** Antwort an den Browser abschließen, das Skript läuft weiter (Muster NAdoku smtp.php). */
function antwort_abschliessen(): void
{
    ignore_user_abort(true);
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    foreach (['fastcgi_finish_request', 'litespeed_finish_request'] as $fn) {
        if (function_exists($fn)) {
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }
            @flush();
            $fn();
            return;
        }
    }
    if (headers_sent()) {
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        @flush();
        return;
    }
    $inhalt = '';
    while (ob_get_level() > 0) {
        $stueck = ob_get_clean();
        if ($stueck !== false) {
            $inhalt = $stueck . $inhalt;
        }
    }
    header('Connection: close');
    header('Content-Length: ' . strlen($inhalt));
    echo $inhalt;
    @flush();
}

/**
 * Eine Mail zustellen. Gibt null bei Erfolg zurück, sonst einen Grund (ohne Empfänger).
 * $opt: postfach ('system'|'newsletter'), html (Text), bilder ([cid => [typ, pfad]]), rundmail (bool),
 * annahme_s (Sekunden, höchstens so lange auf die Annahme warten), uebertragen (callable, wenn der Server
 * die ganze Mail hat und nur noch seine Antwort fehlt). $art bekommt die Art des Fehlschlags (MAIL_ART_…).
 */
function mail_zustellen(string $an, string $betreff, string $text, array $opt = [], ?string &$art = null): ?string
{
    $postfach = (string)($opt['postfach'] ?? 'system');
    if (!mail_postfach_da($postfach)) {
        $art = MAIL_ART_SERVER;
        return 'Postfach ' . $postfach . ' ist nicht eingerichtet';
    }
    $c = mail_konfig($postfach);
    // Staging: alles an eine Adresse umleiten, der eigentliche Empfänger steht im Betreff (E-47)
    $um = mail_adresse((string)($c['umleiten_an'] ?? ''));
    if ($um !== null) {
        $betreff = '[an ' . $an . '] ' . $betreff;
        $an = $um;
    }
    $nachricht = mail_nachricht($c, $an, $betreff, $text, $opt);
    if ($c['modus'] === 'datei') {
        // Name sortierbar nach Zeit (Mikrosekunden), damit Tests die neueste Mail finden
        $datei = laufzeit_pfad('mails') . '/' . sprintf('%.6f', microtime(true)) . '-' . bin2hex(random_bytes(3)) . '.eml';
        return @file_put_contents($datei, $nachricht) === false ? 'Datei nicht schreibbar' : null;
    }
    return smtp_senden($c, $an, $nachricht, (int)($opt['annahme_s'] ?? MAIL_SMTP_ANNAHME_S), $opt['uebertragen'] ?? null, $art);
}

/**
 * Anzeigename für die Kopfzeile From. Sonderzeichen wie Komma, Doppelpunkt
 * oder @ stehen in Anführungszeichen, sonst liest der Server mehrere Adressen.
 * Mit Umlauten kodiert; bliebe dabei vorn ein Sonderzeichen offen stehen, alles.
 */
function mail_anzeigename(string $name): string
{
    $name = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $name) ?? '');
    $einfach = fn(string $t): bool => preg_match("~^[A-Za-z0-9 !#$%&'*+/=?^_`{|}\~-]*$~", $t) === 1;
    if (preg_match('/[^\x20-\x7E]/', $name) === 1) {
        $q = mb_encode_mimeheader($name, 'UTF-8', 'Q');
        return $einfach((string)strstr($q, '=?', true)) ? $q : implode("\r\n ", array_map(fn(string $t): string => '=?UTF-8?B?' . base64_encode($t) . '?=', mb_str_split($name, 10)));
    }
    return $einfach($name) ? $name : '"' . addcslashes($name, '"\\') . '"';
}

/** Text mit CRLF, quoted-printable. */
function mail_qp(string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    return quoted_printable_encode(str_replace("\n", "\r\n", $text));
}

/**
 * Vollständige Nachricht. Ohne HTML: text/plain. Mit HTML (Rundmails):
 * multipart/alternative (Text und HTML), mit Bildern zusätzlich
 * multipart/related, die Bilder eingebettet über Content-ID (E-41).
 */
function mail_nachricht(array $c, string $an, string $betreff, string $text, array $opt = []): string
{
    $absender = mail_absender($c);
    $domain = substr(strrchr($absender, '@') ?: '@localhost', 1);
    $kopf = [
        'From: ' . mail_anzeigename((string)($opt['absender_name'] ?? null ?: mail_absender_name($c))) . ' <' . $absender . '>',
        'To: <' . $an . '>',
        'Subject: ' . mb_encode_mimeheader(trim(preg_replace('/[\r\n]+/', ' ', $betreff) ?? ''), 'UTF-8', 'Q'),
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
    ];
    if (empty($opt['rundmail'])) {
        $kopf[] = 'Auto-Submitted: auto-generated';
    }
    if (trim((string)$c['antwort_an']) !== '') {
        $kopf[] = 'Reply-To: <' . trim((string)$c['antwort_an']) . '>';
    }
    // Zusätzliche Kopfzeilen (Newsletter: List-Unsubscribe), ohne Zeilenumbrüche
    foreach ($opt['kopf'] ?? [] as $k) {
        $kopf[] = str_replace(["\r", "\n"], '', (string)$k);
    }
    $html = $opt['html'] ?? null;
    if ($html === null) {
        $kopf[] = 'Content-Type: text/plain; charset=UTF-8';
        $kopf[] = 'Content-Transfer-Encoding: quoted-printable';
        return implode("\r\n", $kopf) . "\r\n\r\n" . mail_qp($text) . "\r\n";
    }
    $bilder = $opt['bilder'] ?? [];
    // Kopfbild (E-108): Der Schlüssel im HTML wird zum eingebetteten Bild
    $html = mail_kopfbild_ersetzen((string)$html, function (string $schluessel) use (&$bilder, $domain): string {
        $bilder['kopfbild'] = ['jpeg', mail_kopfbild_datei($schluessel)];
        return 'cid:kopfbild@' . $domain;
    });
    $ga = 'alt-' . bin2hex(random_bytes(8));
    $alt = '--' . $ga . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n" . mail_qp($text) . "\r\n"
        . '--' . $ga . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n" . mail_qp((string)$html) . "\r\n"
        . '--' . $ga . "--\r\n";
    if ($bilder === []) {
        $kopf[] = 'Content-Type: multipart/alternative; boundary="' . $ga . '"';
        return implode("\r\n", $kopf) . "\r\n\r\n" . $alt;
    }
    $gr = 'rel-' . bin2hex(random_bytes(8));
    $kopf[] = 'Content-Type: multipart/related; type="multipart/alternative"; boundary="' . $gr . '"';
    $teile = '--' . $gr . "\r\nContent-Type: multipart/alternative; boundary=\"" . $ga . "\"\r\n\r\n" . $alt;
    foreach ($bilder as $cid => [$typ, $pfad]) {
        $name = $cid . ($typ === 'png' ? '.png' : '.jpg');
        $teile .= '--' . $gr . "\r\nContent-Type: image/" . $typ . '; name="' . $name . "\"\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <" . $cid . '@' . $domain . ">\r\n"
            . 'Content-Disposition: inline; filename="' . $name . "\"\r\n\r\n" . chunk_split(base64_encode((string)@file_get_contents($pfad)), 76, "\r\n");
    }
    return implode("\r\n", $kopf) . "\r\n\r\n" . $teile . '--' . $gr . "--\r\n";
}

/**
 * Art eines Fehlschlags (MAIL_ART_…) nach dem Schritt des SMTP-Gesprächs und
 * der Antwort des Servers ('' = keine); null = zählt als Versuch dieser Mail.
 * Schritte: anfang (bis zum Absender), empfaenger, inhalt, annahme (Mail ist
 * übertragen). Am Anfang und ohne Antwort liegt es am Server. Danach entscheidet
 * der Code: 5.1.x heißt, die Adresse gibt es nicht; 421, 452 und 4.3/4.5/4.7
 * heißen überlastet oder Grenze erreicht. Alles Unklare zählt als Versuch,
 * damit keine Mail ewig wartet.
 */
function mail_fehler_art(string $schritt, string $antwort): ?string
{
    if ($schritt === 'anfang' || ($antwort === '' && $schritt !== 'annahme')) {
        return MAIL_ART_SERVER;
    }
    $code = substr($antwort, 0, 3);
    $genauer = preg_match('/^\d{3}[ -]([245]\.\d{1,3})\.\d{1,3}\b/', $antwort, $m) === 1 ? $m[1] : '';
    if ($schritt === 'empfaenger' && $genauer === '5.1') {
        return MAIL_ART_ADRESSE;
    }
    $ueberlastet = $genauer !== '' ? in_array($genauer, ['4.3', '4.5', '4.7'], true) : in_array($code, ['421', '452'], true);
    return $ueberlastet && $code[0] === '4' ? MAIL_ART_SPAETER : null;
}

/** SMTP-Gespräch. Gibt null bei Erfolg zurück, sonst den Grund (MAIL_ANNAHME_OFFEN: übertragen, Antwort fehlt); $art siehe mail_fehler_art(). */
function smtp_senden(array $c, string $an, string $nachricht, int $annahmeS = MAIL_SMTP_ANNAHME_S, ?callable $uebertragen = null, ?string &$art = null): ?string
{
    if (strcspn($an, "\r\n") !== strlen($an) || filter_var($an, FILTER_VALIDATE_EMAIL) === false) {
        $art = MAIL_ART_ADRESSE;
        return 'Empfängeradresse unbrauchbar';
    }
    $host = trim((string)$c['host']);
    $port = (int)$c['port'];
    $starttls = ($c['verschluesselung'] ?? 'ssl') === 'starttls';
    $frist = microtime(true) + MAIL_SMTP_FRIST_S;
    $rest = function () use (&$frist): float {
        return $frist - microtime(true);
    };
    $ziel = ($starttls ? 'tcp://' : 'ssl://') . $host . ':' . $port;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $fp = @stream_socket_client($ziel, $errno, $errstr, max(0.5, $rest()), STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        $art = MAIL_ART_SERVER;
        return 'Verbindung nicht möglich: ' . $errstr;
    }
    $grund = null;
    $schritt = 'anfang';
    $antwort = '';
    $erwarte = function (string $code) use ($fp, $rest, &$grund, &$antwort): bool {
        $antwort = '';
        do {
            $r = $rest();
            if ($r <= 0) {
                $grund = 'Zeitbudget erschöpft (erwartet ' . $code . ')';
                return false;
            }
            stream_set_timeout($fp, (int)$r, (int)(fmod($r, 1.0) * 1_000_000));
            $zeile = fgets($fp, 1024);
            if ($zeile === false) {
                $grund = !empty(stream_get_meta_data($fp)['timed_out']) ? 'Zeitbudget erschöpft (erwartet ' . $code . ')' : 'Verbindung abgebrochen (erwartet ' . $code . ')';
                return false;
            }
        } while (isset($zeile[3]) && $zeile[3] === '-');
        if (strncmp($zeile, $code, 3) === 0) {
            return true;
        }
        $antwort = trim($zeile);
        $grund = 'Server antwortete ' . substr($antwort, 0, 3) . ', erwartet ' . $code;
        return false;
    };
    $sende = fn(string $befehl) => fwrite($fp, $befehl . "\r\n");
    $ehlo = host_haupt() ?? 'localhost';
    $ok = $erwarte('220');
    if ($ok) {
        $sende('EHLO ' . $ehlo);
        $ok = $erwarte('250');
    }
    if ($ok && $starttls) {
        $sende('STARTTLS');
        $ok = $erwarte('220') && @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT) === true;
        if ($ok) {
            $sende('EHLO ' . $ehlo);
            $ok = $erwarte('250');
        } elseif ($grund === null) {
            $grund = 'STARTTLS fehlgeschlagen';
        }
    }
    if ($ok && (string)$c['benutzer'] !== '') {
        $sende('AUTH LOGIN');
        $ok = $erwarte('334');
        if ($ok) {
            $sende(base64_encode((string)$c['benutzer']));
            $ok = $erwarte('334');
        }
        if ($ok) {
            $sende(base64_encode((string)$c['passwort']));
            $ok = $erwarte('235');
        }
    }
    foreach (['MAIL FROM:<' . mail_absender($c) . '>' => '250', 'RCPT TO:<' . $an . '>' => '250', 'DATA' => '354'] as $befehl => $code) {
        if ($ok) {
            $schritt = str_starts_with($befehl, 'MAIL') ? 'anfang' : (str_starts_with($befehl, 'RCPT') ? 'empfaenger' : 'inhalt');
            $sende($befehl);
            $ok = $erwarte($code);
        }
    }
    if ($ok) {
        $schritt = 'annahme';
        // Punkt am Zeilenanfang verdoppeln (Dot-Stuffing)
        $daten = preg_replace('/^\./m', '..', $nachricht) . "\r\n.\r\n";
        if (fwrite($fp, $daten) !== strlen($daten)) {
            [$ok, $grund] = [false, 'Verbindung beim Übertragen abgebrochen'];
        } else {
            // Ab hier hat der Server die ganze Mail. Bestätigt er sie nicht rechtzeitig, darf sie
            // nicht noch einmal gehen, sonst kommt sie mehrfach an (AP-30)
            if ($uebertragen !== null) {
                $uebertragen();
            }
            $frist = microtime(true) + $annahmeS;
            $ok = $erwarte('250');
            if (!$ok && str_starts_with((string)$grund, 'Zeitbudget')) {
                $grund = MAIL_ANNAHME_OFFEN;
            }
        }
    }
    @fwrite($fp, "QUIT\r\n");
    fclose($fp);
    $art = $ok ? null : mail_fehler_art($schritt, $antwort);
    return $ok ? null : ($grund ?? 'unbekannter Fehler');
}

/** Alte Einträge entfernen (Job 'aufraeumen'). */
function mail_aufraeumen(?int $jetzt = null): int
{
    $jetzt ??= time();
    $grenze = db_zeit($jetzt - MAIL_AUFBEWAHREN_TAGE * 86400);
    return db_ausfuehren("DELETE FROM mail_ausgang WHERE status IN ('gesendet','fehler') AND erstellt_am < ?", [$grenze])->rowCount();
}

/**
 * Adressen, deren letzte Mail sich nicht zustellen ließ (Personen, AP-24,
 * E-86 (6)): [adresse in Kleinbuchstaben => true]. Kommt danach eine Mail an
 * dieselbe Adresse an, fällt die Adresse heraus (spaeter_ok, gesetzt beim
 * Versand); nach der Aufbewahrungsfrist des Mail-Ausgangs ebenso.
 */
function mail_fehler_adressen(): array
{
    $z = db_zeilen("SELECT DISTINCT an FROM mail_ausgang WHERE status = 'fehler' AND spaeter_ok = 0");
    return array_fill_keys(array_map(fn($r) => mb_strtolower((string)$r['an']), $z), true);
}

/** Stand für den Team-Bereich. */
function mail_stand(): array
{
    $pf = [];
    foreach (MAIL_POSTFAECHER as $p => $titel) {
        $pf[$p] = ['titel' => $titel, 'da' => mail_postfach_da($p), 'heute' => mail_heute_gesendet(null, $p), 'absender' => mail_absender(mail_konfig($p))] + mail_limit($p)
            + ['offen' => db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE status IN ('offen','sendet') AND postfach = ?", [$p]), 'stoerung' => mail_stoerung($p)];
    }
    return [
        'postfaecher' => $pf,
        'eingerichtet' => mail_eingerichtet(),
        'modus' => mail_konfig()['modus'],
        'offen' => db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE status IN ('offen','sendet')"),
        'fehler' => db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE status = 'fehler'"),
        'heute' => mail_heute_gesendet(),
        'limit' => (int)mail_konfig()['tageslimit'],
        'letzter_fehler' => db_zeile("SELECT fehler, erstellt_am, versuche FROM mail_ausgang WHERE fehler IS NOT NULL AND status IN ('offen','fehler') ORDER BY id DESC LIMIT 1"),
        'aelteste_offen' => db_wert("SELECT MIN(erstellt_am) FROM mail_ausgang WHERE status IN ('offen','sendet')"),
        'absender' => mail_absender(mail_konfig()),
        'umleiten' => (string)(mail_konfig()['umleiten_an'] ?? ''),
    ];
}

/** Testmail sofort zustellen; null = angenommen, sonst der Grund. Mit $durch protokolliert. */
function mail_testen(string $an, ?int $durch = null): ?string
{
    if (!mail_eingerichtet()) {
        $grund = 'Der Mailversand ist nicht eingerichtet: In der config.php fehlt im Abschnitt mail der Eintrag host.';
    } else {
        [$betreff, $text] = mail_vorlage('test', []);
        $grund = mail_zustellen($an, $betreff, $text, ['annahme_s' => MAIL_SMTP_ANNAHME_TEST_S]);
    }
    if ($durch !== null) {
        audit_schreiben('mail', 'Testmail ' . ($grund === null ? 'versendet' : 'fehlgeschlagen: ' . $grund), $durch);
    }
    return $grund;
}

/* ---- Vorlagen (R-09: Deutsch, Ton nach zina-branding: du, klar, kurz) ---- */

function mail_gruss(bool $allgemein = false): string
{
    return "\n\nBis bald\nDein Team " . ($allgemein ? 'von ' . reihe_name() : 'vom ' . va_kurz()) . "\n" . MARKE_ZEILE . "\n" . url('/');
}

/**
 * Dachmarke (E-67; Begriff E-71, Einstellung reihe_name): steht in Mails, die für alle Veranstaltungen gelten
 * (Team, Konto, Newsletter), als Absender, im Betreff und im Gruß. Einstellung
 * unter System → Technik → Absender.
 */
function reihe_name(): string
{
    $n = trim((string)(einstellung('reihe_name') ?? ''));
    return $n !== '' ? $n : MARKE_NAME;
}

/** Vorlagen, die für alle Veranstaltungen gelten (E-67): Absender, Betreff, Kicker und Gruß mit dem Namen der Reihe. */
const MAIL_VORLAGEN_ALLGEMEIN = ['konto_loeschen_bald', 'konto_bestaetigen', 'konto_vorhanden', 'konto_passwort', 'konto_adresse', 'team_rolle', 'team_einladung', 'team_adresse', 'team_betreiber_neu',
    'newsletter_bestaetigen', 'newsletter_umzug', 'newsletter_schon', 'zweitfaktor_code', 'team_passwort', 'test'];

/** Betreff und Text einer Vorlage; allgemeine Vorlagen grüßen im Namen der Reihe. */
function mail_vorlage(string $name, array $d): array
{
    [$betreff, $text] = mail_vorlage_roh($name, $d);
    if (in_array($name, MAIL_VORLAGEN_ALLGEMEIN, true)) {
        $text = str_replace(mail_gruss(), mail_gruss(true), $text);
    }
    return [$betreff, $text];
}

/**
 * Betreff und Text einer Vorlage. $d enthält je Vorlage: vorname, link,
 * gueltig (Text), uebersicht (Text), frist (Text), was (Text) …
 */
function mail_vorlage_roh(string $name, array $d): array
{
    $hallo = 'Hallo ' . ($d['vorname'] ?? '') . ",\n\n";
    $u = isset($d['uebersicht']) ? "\n\n" . $d['uebersicht'] : '';
    // Zweiter Link zu einer früheren Bescheinigung ('bescheinigung' => ['name', 'link'], AP-30)
    $b = isset($d['bescheinigung']) ? "\n\nDeine Teilnahmebescheinigung vom " . $d['bescheinigung']['name'] . ' bekommst du hier: ' . $d['bescheinigung']['link'] : '';
    switch ($name) {
        case 'bestaetigen':
            return ['Bitte bestätige deine Anmeldung zum ' . va_kurz(),
                $hallo . "danke für deine Anmeldung. Sie gilt erst, wenn du sie über diesen Link bestätigst:\n\n"
                . $d['link'] . "\n\nDer Link gilt bis " . $d['gueltig'] . '. Bis dahin halten wir deine Plätze frei; danach verfällt die Anmeldung und die Plätze gehen an andere.'
                . $u . "\n\nDu hast dich nicht angemeldet? Dann ignoriere diese Mail einfach." . mail_gruss()];
        case 'bestaetigt':
            return ['Deine Anmeldung zum ' . va_kurz() . ' ist bestätigt',
                $hallo . 'deine Anmeldung ist bestätigt. Wir freuen uns auf dich!' . $u
                . "\n\nÄndern oder absagen kannst du unter " . url('/deine-anmeldung') . ' – dort schicken wir dir einen Link an diese Adresse.' . mail_gruss()];
        case 'warteliste':
            // statt „bestaetigt“, solange der Platz beim Symposium fehlt (AP-30): schon der Betreff sagt es, sonst kommt jemand umsonst
            return ['Warteliste: Deine Anmeldung zum ' . va_kurz(),
                $hallo . 'deine Anmeldung ist bestätigt, aber alle Plätze sind vergeben. Du stehst auf der Warteliste und hast noch keinen Platz. '
                . 'Wird einer frei, bekommst du ein Angebot per Mail. Bitte komm nur, wenn du es angenommen hast.' . $u
                . "\n\nÄndern oder absagen kannst du unter " . url('/deine-anmeldung') . ' – dort schicken wir dir einen Link an diese Adresse.' . mail_gruss()];
        case 'zugang':
            return ['Dein Link zur Anmeldung beim ' . va_kurz(),
                $hallo . (!empty($d['vorbei']) ? 'mit diesem Link siehst du deine Anmeldung zum ' . va_kurz() . " noch einmal an. Dort liegt auch deine Teilnahmebescheinigung, sobald sie freigeschaltet ist:\n\n"
                    : "mit diesem Link siehst und änderst du deine Anmeldung:\n\n") . $d['link']
                . "\n\nEr gilt bis " . $d['gueltig'] . ' und nur einmal. Danach kannst du dir jederzeit einen neuen schicken lassen.' . $b
                . "\n\nDu hast keinen Link angefordert? Dann ignoriere diese Mail." . mail_gruss()];
        case 'schon_angemeldet':
            return ['Du bist schon beim ' . va_kurz() . ' angemeldet',
                $hallo . "mit dieser Adresse gibt es schon eine Anmeldung. Eine zweite legen wir nicht an. Mit diesem Link siehst und änderst du die bestehende:\n\n"
                . $d['link'] . "\n\nEr gilt bis " . $d['gueltig'] . ' und nur einmal.'
                . "\n\nDas warst du nicht? Dann ignoriere diese Mail." . mail_gruss()];
        case 'konto_loeschen_bald':
            // Löschfrist (E-54): 14 Monate ohne Login, Erinnerung 30 Tage vorher
            return ['Dein Konto bei ' . reihe_name() . ' wird bald gelöscht',
                $hallo . 'du hast dich seit längerer Zeit nicht in deinem Konto bei ' . reihe_name() . ' eingeloggt. Wir löschen Konten nach ' . KONTO_LOESCHEN_MONATE . ' Monaten ohne Login – deins am '
                . $d['datum'] . ".\n\nWillst du es behalten? Dann logg dich einfach bis dahin einmal ein:\n\n" . $d['link']
                . "\n\nWillst du es nicht mehr? Dann musst du nichts tun. Eine Anmeldung zum Symposium bleibt bestehen; du erreichst sie weiter über einen Link per Mail." . mail_gruss()];
        case 'geaendert':
            return ['Deine Anmeldung zum ' . va_kurz() . ' wurde geändert',
                $hallo . ($d['was'] ?? 'deine Anmeldung wurde geändert.') . $u . mail_gruss()];
        case 'storniert':
            return ['Deine Anmeldung zum ' . va_kurz() . ' ist storniert',
                $hallo . "deine Anmeldung ist storniert. Deine Plätze gehen an die Warteliste. Danke, dass du abgesagt hast.\n\nWenn du doch kommen willst, melde dich einfach neu an: " . url('/anmelden') . mail_gruss()];
        case 'neue_uhrzeit':
            // Veröffentlichtes Programm: ein gebuchter Workshop liegt jetzt anders (E-99)
            return [$d['mehrere'] ? 'Neue Uhrzeiten für deine Workshops beim ' . va_kurz() : 'Neue Uhrzeit: ' . $d['name'],
                $hallo . 'im Programm zum ' . va_kurz() . ' gibt es ' . ($d['mehrere'] ? 'neue Uhrzeiten. Das betrifft deine Workshops' : 'eine neue Uhrzeit. Das betrifft deinen Workshop') . ":\n\n" . $d['zeiten']
                . "\n\n" . ($d['ueberschneidung'] !== [] ? 'Achtung, das überschneidet sich jetzt: ' . implode('; ', $d['ueberschneidung']) . '. Bitte gib einen der Plätze ab, dann bekommt ihn jemand anderes.' : 'Du musst nichts tun, wenn dir die neue Zeit passt.')
                . $u . "\n\nÄndern oder absagen kannst du unter " . url('/deine-anmeldung') . ' – dort schicken wir dir einen Link an diese Adresse.' . mail_gruss()];
        case 'angebot':
            return ['Platzangebot: ' . $d['was'],
                $hallo . 'auf der Warteliste ist ein Platz für dich frei geworden: ' . $d['was'] . ".\n\nDer Platz ist für dich reserviert bis " . $d['frist']
                . ". Annehmen oder ablehnen kannst du hier:\n\n" . $d['link']
                . "\n\nLässt du die Frist verstreichen, geht der Platz an die nächste Person und du rückst ans Ende der Warteliste."
                . (($d['tausch'] ?? '') !== '' ? "\n\nAchtung: " . $d['tausch'] : '') . mail_gruss()];
        case 'angebot_abgelaufen':
            return ['Angebot abgelaufen: ' . $d['was'],
                $hallo . 'das Angebot für ' . $d['was'] . ' ist abgelaufen. Der Platz geht an die nächste Person; du stehst jetzt am Ende der Warteliste.' . $u . mail_gruss()];
        case 'platz_erhalten':
            return ['Du hast den Platz: ' . $d['was'],
                $hallo . (empty($d['team']) ? 'du hast den Platz angenommen: ' : 'das Team hat dir einen Platz gegeben: ') . $d['was'] . '.' . $u . mail_gruss()];
        case 'email_bestaetigen':
            // Anrede ohne Vornamen: Wer die Mail bekommt, kennt die Person vielleicht nicht (Review S-2)
            return ['Bitte bestätige deine neue Adresse',
                "Hallo,\n\n" . 'du willst deine Anmeldung zum ' . va_kurz() . " auf diese Adresse umstellen. Bestätige das über diesen Link:\n\n" . $d['link']
                . "\n\nEr gilt bis " . $d['gueltig'] . ". Bis dahin bleibt die bisherige Adresse gültig.\n\nDas warst du nicht? Dann ignoriere diese Mail." . mail_gruss()];
        case 'adresse_vom_team':
            // an die alte Adresse, wenn das Team die Adresse geändert hat (E-63 (2))
            return ['Deine Adresse beim ' . va_kurz() . ' wurde geändert',
                $hallo . 'das Team hat die Adresse deiner Anmeldung und deines Kontos geändert. Mails zum '
                . va_kurz() . " und der Login laufen ab jetzt über die neue Adresse, diese hier gilt nicht mehr.\n\nDas war nicht mit dir abgesprochen? Dann melde dich bitte beim Team." . mail_gruss()];
        case 'konto_adresse':
            // an die alte Adresse, wenn die Person die Adresse ihres Kontos selbst geändert hat (E-101 (1))
            return ['Deine Adresse bei ' . reihe_name() . ' wurde geändert',
                $hallo . 'die Adresse deines Kontos wurde gerade geändert. Einloggen und Mails laufen ab jetzt über die neue Adresse, diese hier gilt nicht mehr.'
                . "\n\nDas warst du nicht? Dann melde dich bitte gleich beim Team." . mail_gruss()];
        case 'konto_bestaetigen':
            return ['Bitte bestätige dein Konto bei ' . reihe_name(),
                $hallo . "danke für dein Konto. Bestätige deine Adresse über diesen Link, danach legst du dein Passwort fest:\n\n" . $d['link']
                . "\n\nDer Link gilt bis " . $d['gueltig'] . ".\n\nDu hast kein Konto angelegt? Dann ignoriere diese Mail; ohne Bestätigung wird es gelöscht." . mail_gruss()];
        case 'konto_vorhanden':
            return ['Du hast schon ein Konto bei ' . reihe_name(),
                $hallo . "für diese Adresse gibt es schon ein Konto. Einloggen kannst du dich unter " . url('/einloggen')
                . ". Passwort vergessen? Unter " . url('/konto/passwort-vergessen') . " schicken wir dir einen Link.\n\nDas warst du nicht? Dann ignoriere diese Mail." . mail_gruss()];
        case 'konto_passwort':
            return ['Neues Passwort für dein Konto bei ' . reihe_name(),
                $hallo . "mit diesem Link legst du ein neues Passwort fest:\n\n" . $d['link'] . "\n\nEr gilt bis " . $d['gueltig']
                . " und nur einmal.\n\nDu hast keinen Link angefordert? Dann ignoriere diese Mail; dein Passwort bleibt, wie es ist." . mail_gruss()];
        case 'team_rolle':
            return ['Du bist jetzt im Team von ' . reihe_name(),
                $hallo . 'du hast jetzt die Rolle „' . $d['rolle'] . '“ im Team-Bereich. Einloggen kannst du dich unter ' . url('/einloggen')
                . ($d['link'] === '' ? ' mit deiner Adresse und deinem Passwort.' : '. Lege vorher über diesen Link dein Passwort fest (gilt ' . dauer_text(KONTO_LINK_GUELTIG_S) . "):\n\n" . $d['link'] . "\n\n")
                . " Beim ersten Login richtest du einen zweiten Faktor ein (Authenticator-App auf dem Handy).\n\nDas warst nicht du? Dann melde dich bitte beim Team." . mail_gruss()];
        case 'team_adresse':
            // an die alte Adresse, wenn eine BetreiberIn die Adresse des Team-Kontos geändert hat (O-48)
            return ['Deine Adresse im Team von ' . reihe_name() . ' wurde geändert',
                $hallo . 'eine BetreiberIn hat die Adresse deines Team-Kontos geändert. Der Login und alle Mails laufen ab jetzt über die neue Adresse, diese hier gilt nicht mehr. '
                . "Passwort, zweiter Faktor und Passkeys bleiben, wie sie waren.\n\nDas war nicht mit dir abgesprochen? Dann melde dich bitte sofort beim Team." . mail_gruss()];
        case 'team_betreiber_neu':
            // an alle BetreiberInnen (E-101 (2)); der Name ist frei eingegeben und steht deshalb nicht in der Anrede
            return ['Neues BetreiberIn-Konto bei ' . reihe_name(),
                $hallo . $d['name'] . ' hat jetzt ein Konto mit der Rolle „' . ROLLEN['betreiber'] . '“' . ($d['durch'] !== '' ? ' (vergeben von ' . $d['durch'] . ')' : '')
                . ' und damit vollen Zugriff auf den Team-Bereich.' . "\n\nDas war nicht abgesprochen? Dann sperre das Konto unter " . url('/team/konten') . ' und schau ins Protokoll.' . mail_gruss()];
        case 'team_einladung':
            return ['Einladung in den Team-Bereich von ' . reihe_name(),
                $hallo . 'du bist jetzt im Team von ' . reihe_name() . ' (Rolle „' . $d['rolle'] . "“). Lege über diesen Link dein Passwort fest:\n\n" . $d['link']
                . "\n\nDer Link gilt " . dauer_text(KONTO_LINK_GUELTIG_S) . ' und nur einmal. Danach richtest du einen zweiten Faktor ein (Authenticator-App auf dem Handy). Einloggen kannst du dich später unter ' . url('/einloggen') . '.'
                . "\n\nDu erwartest diese Mail nicht? Dann ignoriere sie und sag dem Team Bescheid." . mail_gruss()];
        case 'newsletter_bestaetigen':
            return ['Bitte bestätige deinen Newsletter',
                'Hallo' . (($d['vorname'] ?? '') !== '' ? ' ' . $d['vorname'] : '') . ",\n\n"
                . 'du möchtest diese Newsletter bekommen: ' . $d['listen'] . ". Bestätige das über diesen Link:\n\n" . $d['link']
                . "\n\nDer Link gilt " . dauer_text(NL_BESTAETIGEN_S) . '. Ohne Bestätigung tragen wir dich nicht ein und löschen die Anfrage.'
                . "\n\nMit der Bestätigung willigst du ein: „" . $d['einwilligung'] . '“'
                . "\n\nDu hast dich nicht eingetragen? Dann ignoriere diese Mail." . mail_gruss()];
        case 'newsletter_umzug':
            // an die neue Adresse, wenn das Team die Adresse eines Kontos geändert hat (E-104)
            return ['Newsletter an diese Adresse?',
                'Hallo' . (($d['vorname'] ?? '') !== '' ? ' ' . $d['vorname'] : '') . ",\n\n"
                . 'das Team hat diese Adresse in deinem Konto eingetragen. Zu deinem Konto gehören diese Newsletter: ' . $d['listen'] . ". Sollen sie ab jetzt hierher kommen? Dann bestätige das über diesen Link:\n\n" . $d['link']
                . "\n\nDer Link gilt " . dauer_text(NL_BESTAETIGEN_S) . '. Ohne Bestätigung gehen die Newsletter weiter an deine bisherige Adresse.'
                . "\n\nMit der Bestätigung willigst du ein: „" . $d['einwilligung'] . '“'
                . "\n\nDu hast kein Konto bei uns? Dann ignoriere diese Mail." . mail_gruss()];
        case 'newsletter_schon':
            return ['Dein Newsletter bei ' . reihe_name(),
                'Hallo' . (($d['vorname'] ?? '') !== '' ? ' ' . $d['vorname'] : '') . ",\n\n"
                . "für diese Adresse sind die gewählten Newsletter schon eingetragen. Hier kannst du deine Listen ansehen und ändern oder dich abmelden:\n\n" . $d['link']
                . "\n\nDas warst du nicht? Dann ignoriere diese Mail." . mail_gruss()];
        case 'zweitfaktor_code':
            return ['Dein Code zum Einloggen: ' . $d['code'],
                $hallo . 'dein Code zum Einloggen in den Team-Bereich:' . "\n\n    " . $d['code'] . "\n\nEr gilt " . dauer_text(MAILCODE_GUELTIG_S) . ' und nur einmal.'
                . "\n\nDu loggst dich gerade nicht ein? Dann hat jemand dein Passwort. Ändere es unter " . url('/konto/passwort-vergessen') . ' und sag dem Team Bescheid.' . mail_gruss()];
        case 'team_passwort':
            return ['Neues Passwort für den Team-Bereich von ' . reihe_name(),
                $hallo . "mit diesem Link legst du ein neues Passwort fest:\n\n" . $d['link']
                . "\n\nEr gilt " . dauer_text(KONTO_LINK_GUELTIG_S) . ' und nur einmal. Dein zweiter Faktor bleibt, wie er ist – beim Einloggen brauchst du weiter den Code aus deiner App.'
                . "\n\nDu hast keinen Link angefordert? Dann ignoriere diese Mail; dein Passwort bleibt, wie es ist." . mail_gruss()];
        case 'uebernehmen':
            // Wiederkehrende ohne Konto (E-58)
            return ['Deine Anmeldung zum ' . va_kurz() . ' – mit deinen bisherigen Angaben',
                $hallo . 'schön, dass du wieder dabei sein willst! Mit diesem Link öffnest du die Anmeldung zum ' . va_kurz() . " – deine Angaben vom letzten Mal sind schon eingetragen:\n\n"
                . $d['link'] . "\n\nDer Link gilt bis " . $d['gueltig'] . ' und einmal. Angemeldet bist du erst, wenn du das Formular abschickst und bestätigst.' . $b
                . "\n\nDu hast keinen Link angefordert? Dann ignoriere diese Mail." . mail_gruss()];
        case 'zertifikat':
            // AP-10, E-57: Freischaltung durch das Team; der Link führt zu „Meine Anmeldung“
            return ['Deine Teilnahmebescheinigung ist da',
                $hallo . 'danke, dass du beim ' . $d['name'] . " dabei warst! Deine Teilnahmebescheinigung liegt für dich bereit. Mit diesem Link kommst du zu deiner Anmeldung und lädst sie als PDF herunter:\n\n"
                . $d['link'] . "\n\nDer Link gilt bis " . $d['gueltig'] . ' und einmal. Danach kannst du dir unter ' . url('/deine-anmeldung')
                . ' jederzeit einen neuen schicken lassen – oder du loggst dich mit deinem Konto ein.' . mail_gruss()];
        case 'test':
            return ['Testmail von ' . reihe_name(), "Diese Mail prüft den Versand. Sie kam an – alles gut." . mail_gruss()];
    }
    throw new InvalidArgumentException('Unbekannte Mail-Vorlage: ' . $name);
}

/**
 * Absender je Postfach speichern (System → Technik, E-27, E-50, E-67): System
 * (anmeldung@, mit der Dachmarke) oder Newsletter (newsletter@, mit eigenem
 * Namen). Gibt null oder eine Fehlermeldung zurück; protokolliert.
 */
function mail_absender_setzen(string $postfach, string $adresse, string $name, string $reihe, ?int $durch): ?string
{
    $nl = $postfach === 'newsletter' ? '_newsletter' : '';
    $adr = trim($adresse);
    $nam = text_zeile($name);
    if ($adr !== '' && mail_adresse($adr) === null) {
        return 'Die Absenderadresse ist keine gültige Adresse.';
    }
    einstellung_setzen('mail_absender' . $nl, $adr === '' ? null : mail_adresse($adr));
    if ($nl !== '') {
        einstellung_setzen('mail_absender_name' . $nl, $nam === '' ? null : mb_substr($nam, 0, 80));
    } else {
        // System-Postfach: Dachmarke (E-67); der Absender der Mails zu einer Anmeldung ist die Veranstaltung
        $reihe = text_zeile($reihe);
        einstellung_setzen('reihe_name', $reihe === '' ? null : mb_substr($reihe, 0, 60));
        einstellung_setzen('mail_absender_name', null);
    }
    audit_schreiben('mail', 'Absender ' . ($nl !== '' ? 'Newsletter' : 'System') . ' geändert: ' . ($adr ?: 'aus config.php'), $durch);
    return null;
}
