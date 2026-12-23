<?php
declare(strict_types=1);

/*
 * Vorschau eines Mailings im iframe der Seite „Mailings“: genau das HTML der
 * Mail, Bilder über /team/mailings/bild. Eigene Sicherheitsrichtlinie: Stile
 * im HTML erlaubt (wie in Mailprogrammen), keine Skripte, nur in der eigenen
 * Seite einbettbar.
 */

$konto = team_tor();
$rm = rm_laden((int)($_GET['id'] ?? 0));
if ($rm === null || !rm_sichtbar($rm)) {
    nicht_gefunden();
}
$m = rm_vorschau($rm, $konto);
kopf_gemeinsam();
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'; base-uri 'none'; form-action 'none'");
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
echo mail_vorschau_html($m['html'], mail_absender_name(mail_konfig($rm['postfach'])), $m['an'], $m['betreff']);
