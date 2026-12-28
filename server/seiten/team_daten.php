<?php
declare(strict_types=1);

/*
 * Daten: Sicherungen, Testdaten und Suchmaschinen-Schalter (nur Betreiber; E-47). Zahlen zum
 * Mailversand stehen seit AP-15 auf der Status-Seite (E-65).
 * Herunterladen und Wiederherstellen verlangen den eigenen zweiten Faktor
 * (Code aus App oder Mail, Wiederherstellungscode oder Passkey; wie der
 * Rollenwechsel, E-41, Review B-7). Testdaten laden und Staging
 * zurücksetzen (mit Code) gibt es nur auf Staging und in der Entwicklung,
 * nie auf Produktion.
 */

$konto = team_tor(['betreiber']);
$ich = (int)$konto['id'];
$fehler = [];

if (ist_post()) {
    zweitfaktor_mailcode_aktion($konto, '/team/daten');
    $name = post_text('name');
    try {
        switch (aktion()) {
            case 'host_neu':
                try {
                    host_anlegen(post_text('host'), false, $ich);
                } catch (InvalidArgumentException) {
                    fertig('fehler', 'Das ist kein gültiger Hostname (z. B. www.winter-notfallsymposium.de).', '/team/daten');
                }
                fertig('ok', 'Hostname hinzugefügt. Die Domain muss beim Hoster auf diesen Ordner zeigen.', '/team/daten');
            case 'host_haupt':
            case 'host_aus':
                fertig_oder_fehler(host_aendern(post_text('host'), aktion() === 'host_haupt' ? 'haupt' : 'aus', $ich), 'Gespeichert.', '/team/daten');
            case 'absender':
                $f = mail_absender_setzen(post_text('postfach'), post_text('mail_absender'), post_text('mail_absender_name'), post_text('reihe_name'), $ich);
                if ($f !== null) {
                    fertig('fehler', $f, '/team/daten');
                }
                fertig('ok', 'Absender gespeichert. Prüf ihn mit „Testmail an mich“.', '/team/daten');
            case 'suchmaschinen':
                // Release 1.0 (Admin 2026-11-01): Schalter, am Anfang aus; nur auf Produktion wirksam
                $an = post_text('wert') === '1';
                $f = betrieb_suchmaschinen_setzen($an, $ich);
                fertig($f === null ? 'ok' : 'fehler', $f ?? ($an ? 'Suchmaschinen dürfen die öffentlichen Seiten jetzt aufnehmen.' : 'Suchmaschinen sind wieder gesperrt.'), '/team/daten');
            case 'testmail':
                $grund = mail_testen((string)$konto['email'], $ich);
                fertig($grund === null ? 'ok' : 'fehler', $grund === null
                    ? 'Testmail an ' . $konto['email'] . ' ist beim Mailserver angenommen. Kommt sie nicht an, liegt es beim Empfang (Spam-Ordner, Absender-Einträge der Domain).'
                    : 'Testmail ging nicht raus: ' . $grund, '/team/daten');
            case 'anlegen':
                $n = sicherung_anlegen('von Hand', $ich);
                fertig('ok', 'Sicherung angelegt: ' . $n, '/team/daten');
            case 'herunterladen':
                $p = sicherung_pfad($name);
                if ($p === null) {
                    $fehler[] = 'Diese Sicherung gibt es nicht.';
                } elseif (($f = zweitfaktor_aus_formular($ich)) !== null) {
                    $fehler[] = $f;
                } else {
                    sicherung_herunterladen_protokollieren($name, $ich);
                    bild_senden($p, str_ends_with($name, '.gz') ? 'application/gzip' : 'application/x-ndjson', 'no-store', $name);
                }
                break;
            case 'wiederherstellen':
                if (($f = zweitfaktor_aus_formular($ich)) !== null) {
                    $fehler[] = $f;
                } elseif (($f = wiederherstellung_starten($name, $ich)) !== null) {
                    $fehler[] = 'Nicht wiederhergestellt: ' . $f;
                } else {
                    fertig('ok', 'Wiederhergestellt: ' . $name . '. Der Stand davor ist als eigene Sicherung abgelegt.', '/team/daten');
                }
                break;
            case 'loeschen':
                $ok = sicherung_loeschen($name, $ich);
                fertig($ok ? 'ok' : 'fehler', $ok ? 'Sicherung gelöscht.' : 'Löschen ging nicht.', '/team/daten');
            case 'testdaten':
                if (!testdaten_moeglich()) {
                    $fehler[] = 'Testdaten gibt es nur auf Staging.';
                } else {
                    $s = testdaten_laden($ich);
                    fertig('ok', 'Testdaten geladen. Der Stand davor ist gesichert als ' . $s . '.', '/team/daten');
                }
                break;
            case 'zuruecksetzen':
                // Staging auf den Ausgangsstand (Admin 2026-11-01): ohne Beispieldaten und Testkonten
                if (!testdaten_moeglich()) {
                    $fehler[] = 'Zurücksetzen gibt es nur auf Staging.';
                } elseif (($f = zweitfaktor_aus_formular($ich)) !== null) {
                    $fehler[] = $f;
                } else {
                    $s = testdaten_zuruecksetzen($ich, post_haken('testkonten'));
                    if (konto_laden($ich) === null) {
                        // Das eigene Konto gehörte zu den Testdaten: abmelden
                        sitzung_beenden();
                        umleiten('/einloggen');
                    }
                    fertig('ok', 'Staging ist zurückgesetzt. Der Stand davor ist gesichert als ' . $s . '.', '/team/daten');
                }
                break;
            case 'testkonten':
                // Feste Testkonten aus der config.php (nur Staging, Rückmeldung nach AP-19)
                $tk = testdaten_konten($ich);
                fertig($tk['fehler'] === [] ? 'ok' : 'fehler', $tk['konten'] . ' Testkonten gesetzt.' . ($tk['fehler'] !== [] ? ' Fehler: ' . implode('; ', $tk['fehler']) : ''), '/team/daten');
        }
    } catch (SicherungFehler $ex) {
        $fehler[] = $ex->getMessage();
    }
}

$liste = sicherung_liste();
$ms = mail_stand();
$codeFeld = fn(string $id) => zweitfaktor_feld_html($konto, $id);
team_seite_kopf($konto, 'Technik', '/team/daten', ['skripte' => ['zweitfaktor.js']]);
?>
<?= fehler_html($fehler) ?>
<div class="team-raster">
    <?= kasten_auf() ?>
        <h2 class="zwischen">Sicherung</h2>
        <p>Eine Sicherung enthält alle Daten: Einstellungen, Programm, Fotos, Anmeldungen und Team-Konten. Sie liegt auf dem Server außerhalb des Webs. Herunterladen und Wiederherstellen verlangen deinen Code.</p>
        <p class="meta klein"><strong>Automatisch</strong> alle <?= e(dauer_text(DS_SICHERUNG_ABSTAND_S)) ?> (über den Cron). Es bleiben alle der letzten 3 Tage, bis 7 Tage eine je Tag, bis 14 Tage eine je 3 Tage, bis 28 Tage eine je Woche. Von Hand angelegte werden nach <?= DS_SICHERUNG_HAND_TAGE ?> Tagen gelöscht (E-59). Für länger: herunterladen und verschlüsselt aufbewahren.</p>
        <?= aktion_knopf('/team/daten', 'anlegen', [], 'Sicherung anlegen', '') ?>
    <?= kasten_zu() ?>
    <?php if (testdaten_moeglich()): ?>
    <?= kasten_auf('gefahr') ?>
        <h2 class="zwischen">Testdaten <?= chip('offen', umgebung()) ?></h2>
        <p>Ersetzt Programm, Dozierende, Anmeldungen und Veranstaltungs-Einstellungen durch den Beispieldatensatz: Veranstaltung in 60 Tagen, Anmeldung offen, Workshops mit vollem Termin, Warteliste und offenem Angebot. Team-Konten bleiben. Vorher wird automatisch gesichert.</p>
        <p class="meta klein">Die Testpersonen haben Adressen bei example.org. Damit keine Mails dorthin gehen, in der config.php unter mail den Eintrag umleiten_an setzen.</p>
        <?php if (konfig('testkonten', []) !== []): ?>
        <p class="meta klein">Feste Testkonten aus der config.php (testkonten): Testdaten laden setzt sie mit; einzeln hier.</p>
        <?= aktion_knopf('/team/daten', 'testkonten', [], 'Testkonten anlegen') ?>
        <?php endif; ?>
        <?= bestaetigung_html('Testdaten laden', 'Programm, Anmeldungen und Einstellungen werden ersetzt. Zurück geht es über die Sicherung, die dabei entsteht.', 'Ja, Testdaten laden', ['aktion' => 'testdaten'], ['ziel' => '/team/daten', 'knopfklasse' => 'gefahr']) ?>
        <p class="meta klein abstand-oben-klein">Zurücksetzen: Staging wie nach der Installation, ohne Beispieldaten und Testkonten. Es bleiben die übrigen Team-Konten, die Einstellungen unter Technik, die Hostnamen sowie Impressum und Datenschutz. Vorher wird automatisch gesichert.</p>
        <?= bestaetigung_html('Staging zurücksetzen', 'Veranstaltungen, Programm, Anmeldungen, Teilnehmenden-Konten, Newsletter, Mailings und Protokoll werden gelöscht; es bleibt eine leere Veranstaltung in der Reihe Wintersymposium. Zurück geht es über die Sicherung, die dabei entsteht.', 'Ja, zurücksetzen', ['aktion' => 'zuruecksetzen'],
            ['ziel' => '/team/daten', 'titel' => 'Staging zurücksetzen?', 'knopfklasse' => 'gefahr', 'inhalt_html' => (konfig('testkonten', []) !== [] ? feld('testkonten', 'Testkonten aus der config.php danach neu anlegen', ['typ' => 'haken', 'id' => 'zr-testkonten']) : '') . $codeFeld('totp-zr')]) ?>
    <?= kasten_zu() ?>
    <?php endif; ?>
</div>

<?= kasten_auf('', ['klasse' => 'abstand-oben']) ?>
    <h2 class="zwischen">Mailversand</h2>
    <p>Eingerichtet, Warteschlange, Tagesstand je Postfach und letzter Fehler stehen unter <a href="/team/status#zeile-mail">Status</a>.</p>
    <?php if ($ms['umleiten'] !== ''): ?><p>Umleitung: alle Mails gehen an <span class="mono"><?= e($ms['umleiten']) ?></span>.</p><?php endif; ?>
    <?= aktion_knopf('/team/daten', 'testmail', [], 'Testmail an mich', 'zweit', ['form_klasse' => 'abstand-oben-klein']) ?>
    <p class="meta klein">Versendet sofort an <?= e($konto['email']) ?> und zeigt den Fehler des Mailservers, falls er die Mail ablehnt. Das Passwort wird nie angezeigt.</p>
<?= kasten_zu() ?>

<?php $sm = betrieb_suchmaschinen_schalter(); $prod = umgebung() === 'produktion'; ?>
<?= kasten_auf('', ['klasse' => 'abstand-oben', 'attr' => ['id' => 'suchmaschinen']]) ?>
    <h2 class="zwischen">Suchmaschinen <?= $prod && $sm ? chip('ok', 'erlaubt') : chip('offen', 'gesperrt') ?></h2>
    <?php if ($prod): ?>
    <p>Startseite, Anmeldung, Newsletter, Impressum und Datenschutz <?= $sm ? 'dürfen in Suchmaschinen erscheinen.' : 'tragen „noindex“ und erscheinen nicht in Suchmaschinen.' ?> Team-Bereich, Login, Konto und Links sind immer gesperrt.</p>
    <p class="meta klein">Zum Anmeldestart einschalten (Checkliste). Bis eine Suchmaschine die Seite aufnimmt, vergehen meist einige Tage.</p>
    <?= $sm
        ? bestaetigung_html('Suchmaschinen sperren …', 'Die öffentlichen Seiten tragen wieder „noindex“. Schon aufgenommene Seiten verschwinden erst nach und nach aus den Ergebnissen.', 'Ja, sperren', ['aktion' => 'suchmaschinen', 'wert' => '0'], ['ziel' => '/team/daten', 'art' => 'info', 'titel' => 'Suchmaschinen sperren?', 'knopfklasse' => 'zweit'])
        : bestaetigung_html('Suchmaschinen erlauben …', 'Startseite, Anmeldung, Newsletter, Impressum und Datenschutz dürfen dann in Suchmaschinen erscheinen.', 'Ja, erlauben', ['aktion' => 'suchmaschinen', 'wert' => '1'], ['ziel' => '/team/daten', 'art' => 'bestaetigen', 'titel' => 'Suchmaschinen erlauben?', 'knopfklasse' => 'zweit']) ?>
    <?php else: ?>
    <p>Auf <?= umgebung() === 'staging' ? 'Staging' : 'der Entwicklung' ?> tragen alle Seiten „noindex“. Den Schalter gibt es nur auf Produktion.</p>
    <?php endif; ?>
    <?php foreach (vorschau_ohne_ort() as $ohneId => $ohneOrt): ?>
    <p class="meldung fehler">Ohne Ort zeigt Google „<?= e($ohneOrt) ?>“ nicht als Veranstaltung an. Ort eintragen unter <a href="/team/einstellungen?va=<?= $ohneId ?>#veranstaltung">Einstellungen → Veranstaltung</a>.</p>
    <?php endforeach; ?>
<?= kasten_zu() ?>

<div class="team-raster abstand-oben">
    <?= kasten_auf() ?>
        <h2 class="zwischen">Hostnamen</h2>
        <p class="meta klein">Unter diesen Namen antwortet die Webseite. Links in Mails nutzen den Haupt-Host (E-27).</p>
        <ul class="team-liste">
        <?php foreach (host_liste(true) as $hz): ?>
            <li><span class="mono"><?= e($hz['name']) ?></span> <?= (int)$hz['haupt'] === 1 ? chip('ok', 'Haupt-Host') : '' ?>
                <?php if ((int)$hz['haupt'] !== 1): ?><span class="zellen-aktionen">
                    <?= aktion_knopf('/team/daten', 'host_haupt', ['host' => $hz['name']], 'Zum Haupt-Host') ?>
                    <?= aktion_knopf('/team/daten', 'host_aus', ['host' => $hz['name']], 'Abschalten') ?>
                </span><?php endif; ?></li>
        <?php endforeach; ?>
        </ul>
        <form method="post" action="/team/daten" class="form abstand-oben-klein"><?= csrf_feld() ?><input type="hidden" name="aktion" value="host_neu">
            <?= feld('host', 'Weiterer Hostname', ['attr' => ['placeholder' => 'www.winter-notfallsymposium.de', 'autocomplete' => 'off']]) ?>
            <div><?= knopf('Hinzufügen', 'zweit') ?></div></form>
    <?= kasten_zu() ?>
    <?= kasten_auf() ?>
        <h2 class="zwischen">Absender</h2>
        <p class="meta klein">Leer: aus der config.php. Die Adresse muss zum Postfach passen, über das versendet wird – sonst lehnt der Mailserver ab.</p>
        <?php foreach (['system' => ['', 'System-Mails (Anmeldung, Links, Angebote)'], 'newsletter' => ['_newsletter', 'Mailings über newsletter@']] as $pf => [$suf, $titel]): ?>
        <form method="post" action="/team/daten" class="form abstand-oben-klein"><?= csrf_feld() ?><input type="hidden" name="aktion" value="absender"><input type="hidden" name="postfach" value="<?= e($pf) ?>">
            <p class="unterkopf"><?= e($titel) ?></p>
            <?= feld('mail_absender', 'Absenderadresse', ['typ' => 'email', 'id' => 'mail_absender' . $suf, 'wert' => (string)(einstellung('mail_absender' . $suf) ?? ''), 'attr' => ['placeholder' => mail_absender(mail_konfig($pf))]]) ?>
            <?php if ($pf === 'system'): ?>
            <?= feld('reihe_name', 'Dachmarke', ['wert' => (string)(einstellung('reihe_name') ?? ''), 'attr' => ['maxlength' => 60, 'placeholder' => MARKE_NAME],
                'hilfe' => 'Die Dachmarke über allen Reihen und Veranstaltungen (E-71). Absender, Betreff und Gruß der Mails, die für alle Veranstaltungen gelten (Team, Konto, Newsletter). Mails zu einer Anmeldung tragen den Namen der Veranstaltung (E-67).']) ?>
            <?php else: ?>
            <?= feld('mail_absender_name', 'Absendername', ['id' => 'mail_absender_name' . $suf, 'wert' => (string)(einstellung('mail_absender_name' . $suf) ?? ''), 'attr' => ['maxlength' => 80, 'placeholder' => reihe_name()]]) ?>
            <?php endif; ?>
            <div><?= knopf('Speichern', 'zweit') ?></div></form>
        <?php endforeach; ?>
    <?= kasten_zu() ?>
</div>

<?php $cme = ds_cme_liste(); ?>
<?= kasten_auf('', ['klasse' => 'abstand-oben', 'attr' => ['id' => 'cme-nachweise']]) ?>
    <h2 class="zwischen">CME-Nachweise</h2>
    <p class="meta klein">Name, EFN und Punkte der anwesenden ÄrztInnen, abgelegt, wenn die Anmeldung <?= DS_LEEREN_MONATE ?> Monate nach der Veranstaltung geleert wird; gelöscht 10 Jahre nach der Veranstaltung (E-24, E-59). Nur für BetreiberInnen.</p>
    <p><?= count($cme) ?> <?= count($cme) === 1 ? 'Nachweis' : 'Nachweise' ?><?= $cme !== [] ? ' · älteste Veranstaltung ' . e(tag_text((string)end($cme)['datum'])) : '' ?></p>
    <?php if ($cme !== []): ?><p class="aktionen"><?= export_knoepfe(['art' => 'cme_nachweise']) ?></p><?php endif; ?>
<?= kasten_zu() ?>

<h2 class="zwischen abstand-oben">Vorhandene Sicherungen</h2>
<?php if ($liste === []): ?>
<?= leer_hinweis('Noch keine Sicherung.') ?>
<?php else: ?>
<?= tabelle_auf(['Angelegt', 'Anlass', 'Größe', 'Aktionen']) ?>
    <?php foreach ($liste as $i => $s): $k = $s['kopf']; ?>
        <tr>
            <td data-label="Angelegt" class="mono"><?= $k !== null ? e(datum_zeit_text($k['erstellt'])) : '–' ?><br><span class="meta klein"><?= e($s['name']) ?></span></td>
            <td data-label="Anlass"><?= $k !== null ? ($k['anlass'] === DS_SICHERUNG_AUTOMATISCH ? chip('offen', 'automatisch') : e($k['anlass'])) . '<br><span class="meta klein">Version ' . e($k['version']) . '</span>' : chip('wl', 'nicht lesbar') ?></td>
            <td data-label="Größe" class="mono"><?= e(bytes_text((int)$s['groesse'])) ?></td>
            <td data-label="Aktionen"><div class="zellen-aktionen">
                <?= bestaetigung_html('Herunterladen', 'Die Datei enthält personenbezogene Daten. Nur verschlüsselt aufbewahren.', 'Herunterladen', ['aktion' => 'herunterladen', 'name' => $s['name']],
                    ['ziel' => '/team/daten', 'art' => 'bestaetigen', 'titel' => 'Sicherung herunterladen?', 'inhalt_html' => $codeFeld('totp-dl-' . $i)]) ?>
                <?= bestaetigung_html('Wiederherstellen', 'Alle Daten werden durch diesen Stand ersetzt, auch die Team-Konten. Der jetzige Stand wird vorher gesichert. Mails, die noch auf den Versand warten, gehen nicht mehr raus.', 'Ja, wiederherstellen', ['aktion' => 'wiederherstellen', 'name' => $s['name']],
                    ['ziel' => '/team/daten', 'titel' => 'Sicherung wiederherstellen?', 'knopfklasse' => 'gefahr klein', 'inhalt_html' => $codeFeld('totp-wh-' . $i)]) ?>
                <?= bestaetigung_html('Löschen', 'Diese Sicherung wird endgültig gelöscht.', 'Ja, löschen', ['aktion' => 'loeschen', 'name' => $s['name']], ['ziel' => '/team/daten', 'titel' => 'Sicherung löschen?']) ?>
            </div></td>
        </tr>
    <?php endforeach; ?>
<?= tabelle_zu() ?>
<?php endif; ?>
<?php
team_seite_fuss();
