<?php
declare(strict_types=1);

/*
 * Team-Konten (nur Betreiber, E-11): anlegen, Einrichtungs-/Passwortlink
 * (per Mail oder angezeigt, AP-6),
 * zweiten Faktor zurücksetzen, sperren, löschen (E-82), Rolle und Adresse ändern (O-48). Rolle
 * und Adresse ändern, zweiten Faktor zurücksetzen, Sperren und Löschen verlangen den
 * eigenen zweiten Faktor (E-41,
 * Review B-7: Code aus App oder Mail, Wiederherstellungscode oder Passkey); eine nie
 * eingerichtete Einladung löscht schon die Bestätigung. Das eigene Konto lässt sich
 * hier nicht sperren, löschen oder herabstufen, und es bleibt immer mindestens ein
 * aktiver Betreiber. Admins sind für alle Veranstaltungen (auch künftige) oder
 * nur für ausgewählte freigeschaltet (AP-12, E-60); bei Admins wählt man das schon beim
 * Anlegen, im selben Feld wie im Dialog (feld_va_rechte, E-84).
 */

$konto = team_tor(['betreiber']);
$ich = (int)$konto['id'];
$fehler = [];
$werte = ['name' => '', 'email' => '', 'rolle' => 'admin'];
$neuRechte = null;
$neuRechteFehler = null;

if (ist_post()) {
    zweitfaktor_mailcode_aktion($konto, '/team/konten');
    $aktion = aktion();
    $ziel = isset($_POST['id']) ? konto_laden(post_zahl('id')) : null;
    if ($aktion !== 'anlegen' && (!konto_ist_team($ziel))) {
        $fehler[] = 'Dieses Konto gibt es nicht.';
    } elseif ($aktion !== 'anlegen' && (int)$ziel['id'] === $ich) {
        $fehler[] = 'Dein eigenes Konto änderst du unter „Mein Konto“.';
    } else {
        switch ($aktion) {
            case 'anlegen':
                $werte = ['name' => post_text('name'), 'email' => post_text('email'), 'rolle' => post_text('rolle')];
                $fehler = in_array($werte['rolle'], TEAM_ROLLEN, true) ? konto_eingabe_fehler($werte['name'], $werte['email'], $werte['rolle']) : ['Bitte Admin oder BetreiberIn wählen.'];
                // Veranstaltungen gleich beim Anlegen wählen, nichts vorgewählt (Admin 2026-12-02); BetreiberInnen sehen immer alle
                $rechte = $werte['rolle'] === 'admin' ? va_rechte_pruefen($_POST) : null;
                if ($rechte !== null) {
                    $neuRechte = $rechte['werte'];
                    $neuRechteFehler = $rechte['fehler']['umfang'] ?? null;
                    if ($neuRechteFehler !== null) {
                        $fehler[] = $neuRechteFehler;
                    }
                }
                // E-101 (2): ein Team-Konto anlegen nur mit eigenem Code, wie Rolle und Sperren
                if ($fehler === [] && ($f = zweitfaktor_aus_formular($ich)) !== null) {
                    $fehler[] = $f . ' Kein Konto angelegt.';
                }
                if ($fehler === []) {
                    $id = konto_anlegen($werte['name'], $werte['email'], $werte['rolle'], null, $ich);
                    if ($rechte !== null) {
                        va_rechte_setzen($id, $rechte['werte']['alle'], $rechte['werte']['va'], $ich, $rechte['werte']['reihen']);
                    }
                    team_link_weitergeben(konto_laden($id), 'einrichten', !post_haken('nur_anzeigen'), $ich);
                    umleiten('/team/konten');
                }
                break;
            case 'link':
                team_link_weitergeben($ziel, $ziel['passwort_hash'] === null ? 'einrichten' : 'passwort', !post_haken('nur_anzeigen'), $ich);
                umleiten('/team/konten');
            case 'zweitfaktor':
                if (($f = zweitfaktor_aus_formular($ich)) !== null) {
                    $fehler[] = $f . ' Nichts zurückgesetzt.';
                    break;
                }
                totp_zuruecksetzen((int)$ziel['id'], 'durch BetreiberIn', $ich);
                fertig('ok', 'Zweiter Faktor von ' . $ziel['name'] . ' zurückgesetzt. Beim nächsten Einloggen richtet ' . $ziel['name'] . ' ihn neu ein.', '/team/konten');
            case 'sperren':
                if ($ziel['rolle'] === 'betreiber' && (int)$ziel['aktiv'] === 1 && konto_aktive_betreiber() < 2) {
                    $fehler[] = 'Es muss mindestens eine aktive BetreiberIn bleiben.';
                    break;
                }
                if (($f = zweitfaktor_aus_formular($ich)) !== null) {
                    $fehler[] = $f . ' Nichts geändert.';
                    break;
                }
                konto_aktiv_setzen((int)$ziel['id'], (int)$ziel['aktiv'] !== 1, $ich);
                fertig('ok', $ziel['name'] . ((int)$ziel['aktiv'] === 1 ? ' gesperrt.' : ' entsperrt.'), '/team/konten');
            case 'adresse':
                // O-48 (Admin 2026-11-01): nur BetreiberIn, mit eigenem Code, Hinweis an die alte Adresse
                if (($f = zweitfaktor_aus_formular($ich)) !== null) {
                    $fehler[] = $f . ' Die Adresse wurde nicht geändert.';
                } elseif (($f = konto_adresse_aendern((int)$ziel['id'], post_text('email'), $ich)) !== null) {
                    $fehler[] = $f;
                } else {
                    fertig('ok', 'Adresse von ' . $ziel['name'] . ' geändert. An die alte Adresse ging ein Hinweis.', '/team/konten');
                }
                break;
            case 'veranstaltungen':
                if ($ziel['rolle'] !== 'admin') {
                    $fehler[] = 'BetreiberInnen sehen immer alle Veranstaltungen.';
                    break;
                }
                $rechte = va_rechte_pruefen($_POST, (int)$ziel['id']);
                if ($rechte['fehler'] !== []) {
                    $fehler[] = $ziel['name'] . ': ' . $rechte['fehler']['umfang'] . ' Nichts geändert.';
                    break;
                }
                va_rechte_setzen((int)$ziel['id'], $rechte['werte']['alle'], $rechte['werte']['va'], $ich, $rechte['werte']['reihen']);
                fertig('ok', 'Veranstaltungen von ' . $ziel['name'] . ': ' . va_rechte_text(konto_laden((int)$ziel['id'])) . '.', '/team/konten');
            case 'rolle':
                $rolle = post_text('rolle');
                if (!in_array($rolle, TEAM_ROLLEN, true) || $rolle === $ziel['rolle']) {
                    $fehler[] = 'Bitte eine andere Rolle wählen.';
                } elseif ($ziel['rolle'] === 'betreiber' && (int)$ziel['aktiv'] === 1 && konto_aktive_betreiber() < 2) {
                    $fehler[] = 'Es muss mindestens eine aktive BetreiberIn bleiben.';
                } elseif (($f = zweitfaktor_aus_formular($ich)) !== null) {
                    $fehler[] = $f . ' Die Rolle wurde nicht geändert.';
                } else {
                    konto_rolle_setzen((int)$ziel['id'], $rolle, $ich);
                    fertig('ok', $ziel['name'] . ' ist jetzt ' . ROLLEN[$rolle] . '.', '/team/konten');
                }
                break;
            case 'loeschen':
                // E-82: eingerichtete Konten mit eigenem zweitem Faktor, nie eingerichtete Einladungen nur mit Bestätigung
                if ($ziel['passwort_hash'] !== null && ($f = zweitfaktor_aus_formular($ich)) !== null) {
                    $fehler[] = $f . ' Nichts gelöscht.';
                    break;
                }
                if (($f = konto_team_loeschen((int)$ziel['id'], post_text('anmeldung') === 'stornieren', $ich)) !== null) {
                    $fehler[] = $f;
                    break;
                }
                fertig('ok', $ziel['name'] . ' gelöscht.', '/team/konten');
            default:
                $fehler[] = 'Unbekannte Aktion.';
        }
    }
}

$link = $_SESSION[SITZUNG_SCHLUESSEL_NEUER_LINK] ?? null;
unset($_SESSION[SITZUNG_SCHLUESSEL_NEUER_LINK]);

team_seite_kopf($konto, 'Team-Konten', '/team/konten', ['skripte' => ['zweitfaktor.js', 'rechte.js']]);
echo fehler_html($fehler);
if (is_array($link)): ?>
<?= kasten_auf() ?>
    <p><strong>Link für <?= e($link['name']) ?></strong> – gib ihn persönlich oder über einen sicheren Weg weiter. Er gilt <?= e(dauer_text(KONTO_LINK_GUELTIG_S)) ?> und nur einmal und wird nur jetzt angezeigt.</p>
    <p class="mono umbruch"><?= e($link['url']) ?></p>
<?= kasten_zu() ?>
<?php endif; ?>
<?= tabelle_auf(['Name', 'Rolle', 'Veranstaltungen', 'Status', 'Letzte Anmeldung', 'Aktionen']) ?>
    <?php foreach (konto_team_liste() as $k):
        $eigen = (int)$k['id'] === $ich;
        $status = (int)$k['aktiv'] !== 1 ? 'gesperrt' : ($k['hat_passwort'] ? (zweitfaktor_da($k) ? 'aktiv' : 'zweiter Faktor fehlt') : 'Einrichtung offen'); ?>
        <tr>
            <td data-label="Name"><strong><?= e($k['name']) ?></strong><?= $eigen ? ' <span class="meta">(du)</span>' : '' ?><br><span class="meta klein"><?= e($k['email']) ?></span></td>
            <td data-label="Rolle"><?= e(ROLLEN[$k['rolle']]) ?></td>
            <td data-label="Veranstaltungen" class="klein"><?= e(va_rechte_text($k)) ?></td>
            <td data-label="Status"><?= chip((int)$k['aktiv'] !== 1 ? 'gesperrt' : ($status === 'aktiv' ? 'ok' : 'offen'), $status) ?></td>
            <td data-label="Letzte Anmeldung" class="mono klein"><?= e($k['letzte_anmeldung'] ? datum_zeit_text($k['letzte_anmeldung']) : '–') ?></td>
            <td<?= $eigen ? '' : ' data-label="Aktionen"' ?>><div class="aktionen-zelle">
            <?php if (!$eigen): $kid = (int)$k['id']; $erlaubt = va_erlaubte_ids($k); ?>
                <?php /* Ein Knopf je Zeile (AP-13, Entwurf 9): Menü, jede Aktion als Dialog */ ?>
                <details class="zeilen-menue"><?= knopf('Bearbeiten ', 'zweit klein', ['html' => 'Bearbeiten ' . icon('keyboard_arrow_down', 14), 'tag' => 'summary']) ?>
                    <div class="menue-karte zeilen-liste" role="menu">
                        <?php if ($k['rolle'] === 'admin'): ?><button type="button" hidden class="menue-punkt" role="menuitem" id="m-va-<?= $kid ?>">Veranstaltungen …</button><?php endif; ?>
                        <button type="button" hidden class="menue-punkt" role="menuitem" id="m-rolle-<?= $kid ?>">Rolle ändern …</button>
                        <button type="button" hidden class="menue-punkt" role="menuitem" id="m-adresse-<?= $kid ?>">Adresse ändern …</button>
                        <hr>
                        <form method="post" action="/team/konten"><?= csrf_feld() ?><input type="hidden" name="id" value="<?= $kid ?>"><input type="hidden" name="aktion" value="link"><button class="menue-punkt" role="menuitem" type="submit"><?= $k['hat_passwort'] ? 'Passwort-Link mailen' : 'Einladung neu mailen' ?></button></form>
                        <?php if (zweitfaktor_da($k)): ?><button type="button" hidden class="menue-punkt" role="menuitem" id="m-zf-<?= $kid ?>">Zweiten Schritt zurücksetzen …</button><?php endif; ?>
                        <hr>
                        <button type="button" hidden class="menue-punkt<?= (int)$k['aktiv'] === 1 ? ' gefahr' : '' ?>" role="menuitem" id="m-sperren-<?= $kid ?>"><?= (int)$k['aktiv'] === 1 ? 'Konto sperren …' : 'Konto entsperren …' ?></button>
                        <button type="button" hidden class="menue-punkt gefahr" role="menuitem" id="m-loeschen-<?= $kid ?>"><?= $k['hat_passwort'] ? 'Konto löschen …' : 'Einladung löschen …' ?></button>
                    </div>
                </details>
                <?php if ($k['rolle'] === 'admin'): ?>
                <details class="bestaetigen" data-art="info" data-ausloeser="m-va-<?= $kid ?>" data-titel="<?= e($k['name']) ?> · Veranstaltungen"><summary class="klein-link">Veranstaltungen</summary>
                    <form method="post" action="/team/konten" class="formular">
                        <?= csrf_feld() ?><input type="hidden" name="id" value="<?= $kid ?>"><input type="hidden" name="aktion" value="veranstaltungen">
                        <?= feld_va_rechte('rechte-' . $kid, $erlaubt === null ? ['alle' => true] : ['alle' => false, 'reihen' => va_erlaubte_reihen($k) ?? [], 'va' => va_rechte_direkt($kid)], null, ['behalten' => va_rechte_abgeschlossen($kid)]) ?>
                        <p class="hilfe">Sieht dann im Wechsler, in allen Listen und im Protokoll nur diese Veranstaltungen. Mit einer Reihe verschickt die Person auch deren Newsletter; „<?= MARKE_NAME ?>“ bleibt bei den BetreiberInnen.</p>
                        <?= knopf('Speichern') ?>
                    </form>
                </details>
                <?php endif; ?>
                <details class="bestaetigen" data-art="info" data-ausloeser="m-rolle-<?= $kid ?>" data-titel="<?= e($k['name']) ?> · Rolle ändern"><summary class="klein-link">Rolle ändern</summary>
                    <form method="post" action="/team/konten" class="formular">
                        <?= csrf_feld() ?><input type="hidden" name="id" value="<?= $kid ?>"><input type="hidden" name="aktion" value="rolle">
                        <label for="rolle-<?= $kid ?>">Neue Rolle</label>
                        <select id="rolle-<?= $kid ?>" name="rolle"><?php foreach (TEAM_ROLLEN as $r): if ($r !== $k['rolle']): ?><option value="<?= e($r) ?>"><?= e(ROLLEN[$r]) ?></option><?php endif; endforeach; ?></select>
                        <?= zweitfaktor_feld_html($konto, 'totp-' . $kid) ?>
                        <?= knopf('Rolle ändern') ?>
                    </form>
                </details>
                <details class="bestaetigen" data-art="info" data-ausloeser="m-adresse-<?= $kid ?>" data-titel="<?= e($k['name']) ?> · Adresse ändern"><summary class="klein-link">Adresse ändern</summary>
                    <form method="post" action="/team/konten" class="formular">
                        <?= csrf_feld() ?><input type="hidden" name="id" value="<?= $kid ?>"><input type="hidden" name="aktion" value="adresse">
                        <?= feld('email', 'Neue E-Mail-Adresse', ['typ' => 'email', 'id' => 'adresse-' . $kid, 'pflicht' => true, 'attr' => ['maxlength' => 254, 'autocomplete' => 'off'], 'ohne_rahmen' => true,
                            'hilfe' => 'Gilt sofort für Login und Anmeldungen. Die alte Adresse ' . $k['email'] . ' bekommt einen Hinweis; offene Einladungs- und Passwort-Links verfallen. Ein Newsletter zieht erst nach einem Klick in der Mail an die neue Adresse um.']) ?>
                        <?= zweitfaktor_feld_html($konto, 'totp-ad-' . $kid) ?>
                        <?= knopf('Adresse ändern') ?>
                    </form>
                </details>
                <?php if (zweitfaktor_da($k)): ?>
                <?= bestaetigung_html('Zweiten Schritt zurücksetzen', $k['name'] . ' richtet App, Code per E-Mail oder Passkey beim nächsten Einloggen neu ein. Passkeys werden entfernt.', 'Ja, zurücksetzen', ['id' => $kid, 'aktion' => 'zweitfaktor'],
                    ['ziel' => '/team/konten', 'ausloeser' => 'm-zf-' . $kid, 'titel' => 'Zweiten Schritt zurücksetzen?', 'knopfklasse' => 'klein-link', 'inhalt_html' => zweitfaktor_feld_html($konto, 'totp-zf-' . $kid)]) ?>
                <?php endif; ?>
                <?php $aktiv = (int)$k['aktiv'] === 1; ?>
                <?= bestaetigung_html($aktiv ? 'Sperren' : 'Entsperren', $aktiv ? $k['name'] . ' kann sich danach nicht mehr einloggen; eine laufende Sitzung endet.' : $k['name'] . ' kann sich wieder einloggen.', $aktiv ? 'Ja, sperren' : 'Ja, entsperren', ['id' => $kid, 'aktion' => 'sperren'],
                    ['ziel' => '/team/konten', 'art' => $aktiv ? 'gefahr' : 'bestaetigen', 'ausloeser' => 'm-sperren-' . $kid, 'titel' => $aktiv ? 'Konto sperren?' : 'Konto entsperren?', 'knopfklasse' => 'klein-link', 'inhalt_html' => zweitfaktor_feld_html($konto, 'totp-sp-' . $kid)]) ?>
                <?php // Löschen (E-82): Wahl nur mit Anmeldung zur aktuellen Veranstaltung; Auswahl von Hand wie unter Personen
                $mitAnm = tk_anmeldung($kid) !== null;
                $wahl = $mitAnm ? '<fieldset class="feld"><legend>Und die Anmeldung zur aktuellen Veranstaltung?</legend><div class="wahl">'
                    . '<label><input type="radio" name="anmeldung" value="behalten" checked><span>Anmeldung behalten – sie bleibt ohne Konto bestehen</span></label>'
                    . '<label><input type="radio" name="anmeldung" value="stornieren"><span>Anmeldung auch stornieren – die Plätze gehen an die Warteliste</span></label>'
                    . '</div></fieldset>' : ''; ?>
                <?= bestaetigung_html('Löschen', $k['hat_passwort'] ? 'Das Konto von ' . $k['name'] . ' wird endgültig gelöscht, mit zweitem Faktor und Passkeys. Das Protokoll behält den Namen. Es geht keine Mail an die Person.' : 'Die Einladung an ' . $k['name'] . ' wird gelöscht; der Einladungslink gilt dann nicht mehr. Es geht keine Mail an die Person.', 'Ja, löschen', ['id' => $kid, 'aktion' => 'loeschen'],
                    ['ziel' => '/team/konten', 'ausloeser' => 'm-loeschen-' . $kid, 'titel' => $k['hat_passwort'] ? 'Konto löschen?' : 'Einladung löschen?', 'knopfklasse' => 'klein-link',
                        'inhalt_html' => $wahl . ($k['hat_passwort'] ? zweitfaktor_feld_html($konto, 'totp-lo-' . $kid) : '')]) ?>
            <?php endif; ?>
            </div></td>
        </tr>
    <?php endforeach; ?>
<?= tabelle_zu() ?>

<section class="abschnitt">
    <h2 class="zwischen">Neues Team-Konto</h2>
    <form method="post" action="/team/konten" class="formular">
        <?= csrf_feld() ?>
        <input type="hidden" name="aktion" value="anlegen">
        <?= feld('name', 'Name', ['wert' => $werte['name'], 'pflicht' => true, 'attr' => ['maxlength' => 120], 'ohne_rahmen' => true]) ?>
        <?= feld('email', 'E-Mail-Adresse', ['typ' => 'email', 'wert' => $werte['email'], 'pflicht' => true, 'attr' => ['maxlength' => 254], 'ohne_rahmen' => true]) ?>
        <?= feld('rolle', 'Rolle', ['typ' => 'auswahl', 'wert' => $werte['rolle'], 'ohne_rahmen' => true, 'optionen' => [
            'admin' => 'Admin – Programm, Einstellungen, Anmeldungen',
            'betreiber' => 'BetreiberIn – zusätzlich Team-Konten und Technik',
        ]]) ?>
        <?= feld_va_rechte('rechte-neu', $neuRechte, $neuRechteFehler, ['rolle_feld' => 'rolle', 'versteckt' => $werte['rolle'] === 'betreiber']) ?>
        <p class="meta klein" id="rechte-neu-betreiber"<?= $werte['rolle'] === 'betreiber' ? '' : ' hidden' ?>>BetreiberInnen sehen und bearbeiten immer alle Veranstaltungen.</p>
        <?= feld('nur_anzeigen', 'Keine Mail – Link nur hier anzeigen (ich gebe ihn selbst weiter)', ['typ' => 'haken']) ?>
        <?= zweitfaktor_feld_html($konto, 'totp-neu') ?>
        <?= knopf('Konto anlegen und einladen') ?>
    </form>
    <p class="meta klein">Die Einladung kommt per Mail mit einem Link zum Festlegen des Passworts (<?= e(dauer_text(KONTO_LINK_GUELTIG_S)) ?>, einmal). Beim ersten Einloggen richtet die Person den zweiten Faktor ein. Bei einer neuen BetreiberIn bekommen alle anderen BetreiberInnen eine Mail.</p>
</section>
<?php
team_seite_fuss();
