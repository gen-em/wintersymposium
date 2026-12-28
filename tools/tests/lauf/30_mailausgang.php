<?php
declare(strict_types=1);

/* Testbereich: Mail-Ausgang und Jobs (AP-30 Unterpunkt 30e, E-101) – Störung beim Mailserver, erneut senden, Adressen, die wieder gehen, Absendername, abgebrochene Jobs. */

/** Selbst ausgestelltes Zertifikat für den Schein-Mailserver; gibt den Pfad zurück (danach löschen). */
function test_mailausgang_zertifikat(): string
{
    $schluessel = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_x509_export(openssl_csr_sign(openssl_csr_new(['commonName' => 'localhost'], $schluessel), null, $schluessel, 2), $zert);
    openssl_pkey_export($schluessel, $privat);
    $pem = tempnam(sys_get_temp_dir(), 'wspem');
    file_put_contents($pem, $zert . $privat);
    return $pem;
}

/** Schein-Mailserver starten und als System-Postfach eintragen; $fn läuft mit [Protokolldatei]. */
function test_mailausgang_mit_server(string $pem, string $art, callable $fn, array $mail = []): void
{
    $protokoll = tempnam(sys_get_temp_dir(), 'wssmtp');
    $p = proc_open([PHP_BINARY, dirname(__DIR__) . '/smtp_schein.php', $pem, $protokoll, $art], [1 => ['pipe', 'w']], $rohre);
    $port = (int)fgets($rohre[1]);
    $caVorher = getenv('SSL_CERT_FILE');
    putenv('SSL_CERT_FILE=' . $pem);
    try {
        test_mailausgang_mit_port($port, fn() => $fn($protokoll), $mail);
    } finally {
        putenv($caVorher === false ? 'SSL_CERT_FILE' : 'SSL_CERT_FILE=' . $caVorher);
        proc_terminate($p);
        proc_close($p);
        @unlink($protokoll);
    }
}

/** $fn mit SMTP-Versand an localhost:$port ausführen (nichts lauscht dort: Server nicht erreichbar). */
function test_mailausgang_mit_port(int $port, callable $fn, array $mail = []): void
{
    $datei = konfig_datei();
    $alt = (string)file_get_contents($datei);
    $cfg = require $datei;
    $cfg['mail'] = $mail + ['modus' => 'smtp', 'host' => 'localhost', 'port' => $port, 'verschluesselung' => 'ssl', 'benutzer' => '', 'passwort' => '', 'absender' => 'anmeldung@example.org', 'tageslimit' => 450];
    file_put_contents($datei, '<?php return ' . var_export($cfg, true) . ';');
    konfig_verwerfen();
    try {
        $fn();
    } finally {
        file_put_contents($datei, $alt);
        konfig_verwerfen();
    }
}

/** Ampel-Zeile der Status-Seite. */
function test_mailausgang_zeile(string $id, int $jetzt): array
{
    return array_column(betrieb_status($jetzt), null, 'id')[$id];
}

function test_mailausgang(): void
{
    $pem = test_mailausgang_zertifikat();
    $logAlt = ini_set('error_log', '/dev/null'); // erwartete Fehlschläge nicht ins Protokoll des Testlaufs

    abschnitt('Mailserver gestört: Mails warten, statt verloren zu gehen (AP-30, E-101)');
    $f = test_frisch(['beispiel' => false]);
    mail_einreihen('eins@example.org', 'Eins', 'Text');
    mail_einreihen('zwei@example.org', 'Zwei', 'Text');
    $t = time();
    test_mailausgang_mit_port(1, function () use ($t): void {
        $e = mail_senden_faellige(50, 20.0, $t);
        $m = test_mail_an('eins@example.org');
        pruefe($e['fehler'] === 1 && $m['status'] === 'offen' && (int)$m['versuche'] === 0 && test_mail_an('zwei@example.org')['fehler'] === null, 'Server nicht erreichbar: ein Versuch, dann Pause für das Postfach; der Versuch zählt nicht');
        $z = test_mailausgang_zeile('mail', $t + 60);
        pruefe($z['ampel'] === 'warnung' && str_contains($z['text'], 'nimmt seit') && str_contains($z['text'], '2 Mails warten'), 'Status sofort gelb: seit wann, wie viele warten');
        // Zwei Tage Störung, alle zehn Minuten ein Lauf
        for ($i = 1; $i <= 288; $i++) {
            mail_senden_faellige(50, 20.0, $t + $i * 600);
        }
        pruefe(db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE status = 'offen' AND versuche = 0") === 2, 'nach zwei Tagen Störung warten beide Mails noch');
        $z = test_mailausgang_zeile('mail', $t + 2 * 86400);
        pruefe($z['ampel'] === 'fehler' && str_contains($z['text'], datum_zeit_text(db_zeit($t))), 'Status nach einer Stunde rot, mit dem Beginn der Störung');
    });
    test_mailausgang_mit_server($pem, 'login', function () use ($t): void {
        mail_senden_faellige(50, 20.0, $t + 3 * 86400);
        pruefe(db_zahl("SELECT COUNT(*) FROM mail_ausgang WHERE status = 'offen' AND versuche = 0") === 2, 'Postfach-Passwort abgelehnt: zählt ebenso nicht als Versuch');
    }, ['benutzer' => 'x', 'passwort' => 'falsch']);
    test_mailausgang_mit_server($pem, 'empfaenger', function (string $protokoll) use ($t): void {
        $jetzt = $t + 4 * 86400;
        $e = mail_senden_faellige(50, 20.0, $jetzt);
        pruefe($e['gesendet'] === 2 && count(file($protokoll) ?: []) === 2 && mail_stoerung('system') === null, 'Server antwortet wieder: beide Mails gehen raus, Störung vorbei');
        foreach (['unbekannt', 'grenze', 'spaeter', 'gut'] as $wer) {
            mail_einreihen($wer . '@example.org', 'Test', 'Text');
        }
        mail_senden_faellige(50, 20.0, $jetzt);
        $u = test_mail_an('unbekannt@example.org');
        pruefe($u['status'] === 'fehler' && (int)$u['versuche'] === 1, 'Adresse gibt es nicht: sofort fehlgeschlagen, kein neuer Versuch');
        $g = test_mail_an('grenze@example.org');
        pruefe($g['status'] === 'offen' && (int)$g['versuche'] === 0 && db_ts($g['naechster_versuch']) === $jetzt + 1800, 'Grenze des Hosters: später noch einmal, zählt nicht');
        $s = test_mail_an('spaeter@example.org');
        pruefe($s['status'] === 'offen' && (int)$s['versuche'] === 1, 'andere Absage zu dieser Adresse: zählt als Versuch wie bisher');
        pruefe(test_mail_an('gut@example.org') === null && mail_stoerung('system') === null, 'die übrigen Mails gehen im selben Lauf raus');
        db_ausfuehren('UPDATE mail_ausgang SET erstellt_am = ? WHERE an = ?', [db_zeit($jetzt - MAIL_WARTEN_TAGE * 86400), 'grenze@example.org']);
        mail_senden_faellige(50, 20.0, $jetzt + 1800);
        pruefe((int)test_mail_an('grenze@example.org')['versuche'] === 1, 'nach sieben Tagen zählt der Versuch, damit keine Mail ewig wartet');
    });
    pruefe(mail_fehler_art('empfaenger', '550 5.7.1 abgelehnt') === null && mail_fehler_art('empfaenger', '450 4.1.2 Adresse gerade nicht prüfbar') === null
        && mail_fehler_art('inhalt', '421 4.7.0 Zu viele Mails') === MAIL_ART_SPAETER && mail_fehler_art('annahme', '') === null && mail_fehler_art('empfaenger', '') === MAIL_ART_SERVER, 'Art des Fehlschlags je Schritt und Antwort');

    abschnitt('Störung nur bei einem Postfach (AP-30)');
    db_ausfuehren('DELETE FROM mail_ausgang');
    mail_einreihen('system@example.org', 'System', 'Text');
    mail_einreihen('nl@example.org', 'Newsletter', 'Text');
    db_ausfuehren("UPDATE mail_ausgang SET postfach = 'newsletter' WHERE an = 'nl@example.org'");
    test_mailausgang_mit_server($pem, 'sofort', function (): void {
        mail_senden_faellige(50, 20.0);
        pruefe(test_mail_an('system@example.org') === null && test_mail_an('nl@example.org')['status'] === 'offen' && mail_stoerung('newsletter') !== null && mail_stoerung('system') === null, 'Newsletter-Postfach gestört: System-Mails gehen weiter');
    }, ['newsletter' => ['host' => 'localhost', 'port' => 1, 'absender' => 'newsletter@example.org']]);
    @unlink($pem);

    abschnitt('Fehlgeschlagene Mails erneut senden (AP-30, E-101)');
    $f = test_frisch(['beispiel' => false]);
    foreach (['alt', 'offen', 'ab', 'laeuft'] as $wer) {
        mail_einreihen($wer . '@example.org', 'Test', 'Text');
    }
    db_ausfuehren("UPDATE mail_ausgang SET status = 'fehler', versuche = 5, fehler = IF(an = 'offen@example.org', ?, 'Server antwortete 550')", [MAIL_ANNAHME_OFFEN]);
    foreach (['ab' => 'abgebrochen', 'laeuft' => 'gesendet'] as $wer => $status) {
        $rm = rm_speichern(null, ['betreff' => $wer, 'html' => '<p>x</p>', 'auswahl' => 'angemeldet', 'berufsgruppe' => '', 'postfach' => 'system'], null);
        db_ausfuehren('UPDATE rundmail SET status = ? WHERE id = ?', [$status, $rm]);
        db_ausfuehren('UPDATE mail_ausgang SET rundmail_id = ? WHERE an = ?', [$rm, $wer . '@example.org']);
    }
    pruefe(mail_erneut_zahl() === 2 && mail_erneut_senden($f['betreiber']) === 2, 'zwei von vier: nicht die vielleicht angekommene, nicht die eines abgebrochenen Mailings');
    $m = test_mail_an('alt@example.org');
    pruefe($m['status'] === 'offen' && (int)$m['versuche'] === 0 && $m['fehler'] === null, 'wieder in der Warteschlange, mit allen Versuchen');
    pruefe(str_contains((string)db_wert("SELECT text FROM audit WHERE art = 'mail' ORDER BY id DESC LIMIT 1"), '2 fehlgeschlagene Mails') && mail_erneut_senden($f['betreiber']) === 0, 'protokolliert; ein zweites Mal ist nichts mehr da');
    mail_senden_faellige(10, 10.0);
    pruefe(test_mail_an('alt@example.org') === null && test_mail_an('laeuft@example.org') === null, 'beide gehen raus');

    abschnitt('Adresse geht wieder (AP-30)');
    db_ausfuehren('DELETE FROM mail_ausgang');
    foreach (['lea@example.org', 'tom@example.org'] as $an) {
        mail_einreihen($an, 'Test', 'Text');
    }
    db_ausfuehren("UPDATE mail_ausgang SET status = 'fehler', fehler = 'Server antwortete 550'");
    pruefe(array_keys(mail_fehler_adressen()) === ['lea@example.org', 'tom@example.org'], 'beide Adressen markiert');
    mail_einreihen('lea@example.org', 'Später', 'Text');
    mail_senden_faellige(10, 10.0);
    pruefe(array_keys(mail_fehler_adressen()) === ['tom@example.org'], 'spätere Mail kommt an: Markierung weg, die andere bleibt');

    abschnitt('Absendername mit Sonderzeichen (AP-30)');
    pruefe(mail_anzeigename('Wintersymposium 2027') === 'Wintersymposium 2027', 'einfacher Name bleibt, wie er ist');
    pruefe(mail_anzeigename('Symposium, Kempten: "Team"') === '"Symposium, Kempten: \"Team\""' && mail_anzeigename('Chef <a@example.org>') === '"Chef <a@example.org>"', 'Komma, Doppelpunkt, spitze Klammern: in Anführungszeichen');
    foreach (['Allgäuer Winter-Notfallsymposium, Kempten', 'Kempten, Notfälle: "Team" <x@example.org>'] as $n) {
        $u = mail_anzeigename($n);
        pruefe(preg_match('/^[\x20-\x7E\r\n]+$/', $u) === 1 && preg_match('/[,:<>@"]/', $u) === 0 && mb_decode_mimeheader($u) === $n, 'mit Umlaut: kodiert, kein Sonderzeichen offen, wieder lesbar');
    }
    pruefe(max(array_map(strlen(...), explode("\r\n", mail_anzeigename(str_repeat('Ärztefortbildung ', 12))))) <= 76, 'langer Name: jede Zeile höchstens 76 Zeichen');

    abschnitt('Abgebrochener Job hält den Versand nicht auf (AP-30)');
    $f = test_frisch(['beispiel' => false]);
    $namen = array_keys(jobs_katalog());
    pruefe(array_search('mail', $namen, true) < min(array_search('datenschutz', $namen, true), array_search('sicherung', $namen, true), array_search('aufraeumen', $namen, true)), 'Mailversand vor Datenschutz, Sicherung und Aufräumen');
    // Kindprozess wird mitten im Job beendet, wie es der Hoster bei Zeit oder Speicher tut
    $skript = 'require ' . var_export(dirname(__DIR__, 3) . '/server/bootstrap.php', true) . '; jobs_einen_lauf("anmeldung", ["abstand_s" => 60, "fn" => function (int $jetzt): array { posix_kill(getmypid(), 9); return []; }], time());';
    shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($skript) . ' 2>/dev/null');
    $j = db_zeile("SELECT * FROM job WHERE name = 'anmeldung'");
    pruefe($j !== null && $j['letzter_fehler'] === JOB_ABGEBROCHEN && time() - db_ts($j['letzter_lauf']) < 60, 'harter Abbruch steht beim Job, mit der Zeit des Laufs');
    pruefe(array_key_last(jobs_reihenfolge()) === 'anmeldung' && count(jobs_reihenfolge()) === count($namen), 'im nächsten Lauf kommt er zuletzt');
    pruefe(test_mailausgang_zeile('jobs', time())['ampel'] === 'fehler', 'Status zeigt ihn als Fehler');
    mail_einreihen('danach@example.org', 'Test', 'Text');
    jobs_lauf('test', time() + 120);
    pruefe(test_mail_an('danach@example.org') === null && db_wert("SELECT letzter_fehler FROM job WHERE name = 'anmeldung'") === null, 'nächster Lauf: Mails gehen raus, der Job läuft wieder');
    ini_set('error_log', (string)$logAlt);
}
