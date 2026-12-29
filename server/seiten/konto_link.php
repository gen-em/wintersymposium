<?php
declare(strict_types=1);

/*
 * Links für Teilnehmenden-Konten (AP-4b): Adresse bestätigen, neues Passwort,
 * neue Adresse. Wie bei den Einmal-Links verbraucht erst der Klick auf
 * „Weiter“ (POST) den Link, nicht das bloße Öffnen (Mail-Scanner).
 */

anm_sitzung();
$token = is_string($_REQUEST['t'] ?? null) ? $_REQUEST['t'] : '';

if (post_abgelaufen() && $token !== '') {
    umleiten(pfad_mit('/konto/link', ['t' => $token])); // Seite stand zu lange offen: noch einmal zeigen, der Link gilt weiter (E-109)
}
if (ist_post()) {
    $r = tk_link_einloesen($token);
    if ($r === null || $r['konto'] === null) {
        fertig('fehler', 'Dieser Link gilt nicht mehr: Er war schon benutzt oder ist abgelaufen.', '/deine-anmeldung');
    }
    if ($r['ton'] === 'fehler') {
        fertig('fehler', (string)$r['meldung'], tk_aktuell() !== null ? '/konto' : '/einloggen'); // neue Adresse abgelehnt: kein Zugang
    }
    tk_einloggen($r['konto']);
    if ($r['zweck'] !== 'email') {
        $_SESSION[SITZUNG_SCHLUESSEL_TK_PW] = true; // nach Bestätigung oder „Passwort vergessen“: neues Passwort festlegen
    }
    fertig('ok', (string)$r['meldung'], '/konto');
}

$f = konto_link_finden($token);
$gueltig = $f !== null && $f['konto']['rolle'] === 'teilnehmend' && in_array($f['link']['zweck'], ['bestaetigen', 'passwort', 'email'], true);
seite_kopf('Weiter', ['nav' => false]);
if (!$gueltig) {
    link_abgelaufen_seite('Konto', '/konto/passwort-vergessen', 'Neuen Link anfordern');
}
[$titel, $text, $knopf] = ['bestaetigen' => ['Adresse bestätigen', 'Ein Klick, dann legst du dein Passwort fest.', 'Bestätigen'],
    'passwort' => ['Neues Passwort', 'Weiter zum neuen Passwort. Der Link gilt nur einmal.', 'Weiter'],
    'email' => ['Neue Adresse bestätigen', 'Bestätige, dass dein Konto künftig diese Adresse nutzt.', 'Adresse bestätigen']][$f['link']['zweck']];
echo seiten_kopfzeile($titel, 'Konto', $text, true) . aktion_knopf('/konto/link', 'einloesen', ['t' => $token], $knopf, 'haupt') . '</div>';
seite_fuss();
