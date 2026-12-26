<?php
declare(strict_types=1);

/*
 * Schein-Mailserver für die Tests des Versands (AP-30): nimmt Mails auf
 * 127.0.0.1 über TLS an und stellt nichts zu. Aufruf:
 *   php smtp_schein.php <zertifikat.pem> <protokoll> <art>
 * Schreibt den gewählten Port auf die Standardausgabe und je angenommener Mail
 * eine Zeile (Empfänger) ins Protokoll. $art nach der Übertragung: „sofort“,
 * „langsam“ (Antwort nach 6 s, also nach dem Zeitbudget der Verbindung), „stumm“
 * (keine Antwort), „weg“ (Verbindung zu, ohne Antwort). Dazu Absagen vorher:
 * „login“ (Anmeldung am Postfach abgelehnt) und „empfaenger“ (Antwort je nach
 * Adresse: unbekannt@, grenze@, spaeter@, sonst angenommen). Beendet sich nach 60 s.
 */
[, $pem, $protokoll, $art] = $argv;
$ctx = stream_context_create(['ssl' => ['local_cert' => $pem, 'verify_peer' => false]]);
$s = stream_socket_server('ssl://127.0.0.1:0', $nr, $text, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $ctx);
if ($s === false) {
    fwrite(STDERR, $text . "\n");
    exit(1);
}
echo substr(strrchr((string)stream_socket_get_name($s, false), ':') ?: ':0', 1) . "\n";
$ende = time() + 60;
while (time() < $ende) {
    $c = @stream_socket_accept($s, 5);
    if ($c === false) {
        continue;
    }
    stream_set_timeout($c, 30);
    $sag = fn(string $t) => @fwrite($c, $t . "\r\n");
    $sag('220 Test');
    $an = '';
    while (($z = fgets($c)) !== false) {
        $befehl = strtoupper(substr($z, 0, 4));
        if ($befehl === 'EHLO') {
            $sag("250-Test\r\n250 AUTH LOGIN");
        } elseif ($befehl === 'AUTH' && $art === 'login') {
            $sag('535 5.7.8 Anmeldung abgelehnt');
        } elseif ($befehl === 'RCPT' && $art === 'empfaenger' && preg_match('/<(unbekannt|grenze|spaeter)@/', $z, $m) === 1) {
            $sag(['unbekannt' => '550 5.1.1 Adresse unbekannt', 'grenze' => '452 4.5.3 Grenze erreicht', 'spaeter' => '450 4.2.0 Bitte später noch einmal'][$m[1]]);
        } elseif ($befehl === 'RCPT') {
            $an = trim($z);
            $sag('250 ok');
        } elseif ($befehl === 'DATA') {
            $sag('354 los');
            while (($d = fgets($c)) !== false && $d !== ".\r\n") {
                // Inhalt wird nicht gebraucht
            }
            file_put_contents($protokoll, $an . "\n", FILE_APPEND);
            if ($art === 'weg') {
                break;
            }
            if ($art === 'langsam') {
                sleep(6);
            }
            if ($art !== 'stumm') {
                $sag('250 angenommen');
            }
        } elseif ($befehl === 'QUIT') {
            $sag('221 Tschüss');
            break;
        } else {
            $sag('250 ok');
        }
    }
    fclose($c);
}
