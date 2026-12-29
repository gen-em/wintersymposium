<?php
declare(strict_types=1);

/*
 * „Mein Konto“ für alle (AP-4b, E-30, E-48; ein Konto für alles, E-54):
 * Passwort festlegen oder ändern, Profil, Newsletter, neue Adresse (gilt nach
 * Bestätigung, Anmeldung zieht mit), Konto löschen – wahlweise mit oder ohne
 * Anmeldung. Team-Konten: zusätzlich der zweite Faktor (/konto/zweitfaktor),
 * Passwort mit 12 Zeichen; Adresse ändern und Löschen über einen Betreiber.
 * Workshops, Essen und Storno bleiben auf „Meine Anmeldung“.
 */

anm_sitzung();
$k = tk_aktuell();
if ($k === null) {
    flash_setzen('hinweis', 'Bitte logge dich ein.');
    umleiten('/deine-anmeldung');
}
$id = (int)$k['id'];
$team = konto_ist_team($k);
$pwMin = $team ? PASSWORT_MIN_LAENGE : PASSWORT_MIN_TN;
$fehler = [];
$eingabe = [];
$pwNoetig = $k['passwort_hash'] === null || !empty($_SESSION[SITZUNG_SCHLUESSEL_TK_PW]);
$modus = (string)($_GET['aendern'] ?? '');

if (ist_post()) {
    switch (aktion()) {
        case 'newsletter':
            // AP-7: Adresse ist durch das bestätigte Konto bewiesen – Listen gelten gleich
            [$ids, $interessen] = nl_wahl_lesen($_POST);
            $np = nl_person_per_email((string)$k['email']);
            if ($ids === [] && $np !== null) {
                nl_listen_setzen((int)$np['id'], [], 'konto'); // nur sichtbare Listen (Review B-6)
            } elseif ($ids !== []) {
                nl_listen_setzen(nl_person_anlegen((string)$k['email'], tk_namen($k)['vorname']), $ids, 'konto', $interessen);
            }
            fertig('ok', 'Newsletter gespeichert.', '/konto');
        case 'passwort_setzen':
            if (!$pwNoetig) {
                umleiten('/konto');
            }
            $f = passwort_regel_fehler(post_text('passwort'), post_text('passwort2'), $pwMin);
            if ($f === null) {
                konto_passwort_setzen($id, post_text('passwort'));
                unset($_SESSION[SITZUNG_SCHLUESSEL_TK_PW]);
                tk_einloggen(konto_laden($id));
                fertig('ok', 'Dein Passwort ist gespeichert. Ab jetzt kannst du dich mit Adresse und Passwort einloggen.', '/konto');
            }
            $fehler['passwort'] = $f;
            break;
        case 'passwort_aendern':
            if (($f = passwort_bestaetigen($k, post_text('alt'), 'Das bisherige Passwort stimmt nicht.')) !== null) {
                $fehler['alt'] = $f; // mit Ratenschutz (Review S-4)
            } elseif (($f = passwort_regel_fehler(post_text('neu'), post_text('neu2'), $pwMin)) !== null) {
                $fehler['neu'] = $f;
            } else {
                konto_passwort_setzen($id, post_text('neu'));
                // Andere Sitzungen enden (neue sitzung_version), diese bleibt – beim Team samt zweitem Faktor
                if ($team) {
                    $_SESSION[SITZUNG_SCHLUESSEL_KONTO] = ['id' => $id, 'version' => (int)konto_laden($id)['sitzung_version']];
                }
                tk_einloggen(konto_laden($id));
                fertig('ok', 'Dein Passwort ist geändert. Andere Sitzungen sind beendet.', '/konto');
            }
            break;
        case 'profil':
            $fehler = tk_profil_setzen($id, $_POST);
            if ($fehler === []) {
                fertig('ok', 'Dein Profil ist gespeichert.', '/konto');
            }
            $eingabe = $_POST;
            $modus = 'profil';
            break;
        case 'email':
            if ($team) {
                umleiten('/konto');
            }
            if (($f = passwort_bestaetigen($k, post_text('passwort'), 'Das Passwort stimmt nicht. Die Adresse wurde nicht geändert.')) !== null) {
                $fehler['email_passwort'] = $f; // E-101 (1)
                break;
            }
            $f = tk_email_aendern($id, post_text('email'));
            if ($f === null) {
                fertig('ok', 'An die neue Adresse ist ein Link unterwegs. Erst damit gilt sie; bis dahin bleibt die bisherige.', '/konto');
            }
            $fehler['email'] = $f;
            break;
        case 'pk_entfernen':
            // Passkey entfernen (E-55); Team-Konten behalten immer einen zweiten Faktor
            $f = pk_entfernen($id, post_zahl('pk'));
            if ($f === null && pk_zahl($id) === 0) {
                $_SESSION[SITZUNG_SCHLUESSEL_PK_MERKER_WEG] = true; // letzter Passkey weg: Merker auf diesem Gerät löschen (E-75)
            }
            fertig_oder_fehler($f, 'Passkey entfernt.', '/konto#passkeys');
        case 'pk_umbenennen':
            pk_umbenennen($id, post_zahl('pk'), post_text('bezeichnung'));
            fertig('ok', 'Passkey umbenannt.', '/konto#passkeys');
        case 'loeschen':
            if ($team) {
                umleiten('/konto'); // Team-Konten löscht ein Betreiber
            }
            $mitAnmeldung = post_text('anmeldung') === 'stornieren';
            if (($f = passwort_bestaetigen($k, post_text('passwort'), 'Das Passwort stimmt nicht. Das Konto wurde nicht gelöscht.')) !== null) {
                $fehler['loeschen'] = $f; // mit Ratenschutz (Review S-4)
            } elseif (($f = tk_loeschen($id, $mitAnmeldung)) !== null) {
                $fehler['loeschen'] = $f;
            } else {
                anm_ausloggen();
                fertig('ok', $mitAnmeldung ? 'Dein Konto und deine Anmeldung sind gelöscht.' : 'Dein Konto ist gelöscht. Deine Anmeldung bleibt; du erreichst sie über „Link per Mail“.', '/deine-anmeldung');
            }
            break;
    }
}

$k = konto_laden($id);
$a = tk_anmeldung($id);
$meldung = flash_holen();
$gruppen = va_liste('berufsgruppen');
$namen = $a !== null ? ['vorname' => $a['vorname'], 'nachname' => $a['nachname']] : tk_namen($k);
$profil = $a ?? $k;
$pkMerkerWeg = !empty($_SESSION[SITZUNG_SCHLUESSEL_PK_MERKER_WEG]); // einmal nach dem Entfernen des letzten Passkeys (E-75)
unset($_SESSION[SITZUNG_SCHLUESSEL_PK_MERKER_WEG]);
$benutzer = '<input type="email" name="email" value="' . e($k['email']) . '" autocomplete="username" hidden>';

seite_kopf('Mein Konto', ['aktiv' => '/konto', 'skripte' => ['anmelden.js', 'passkey.js']]);
?>
<?= seiten_kopfzeile('Hallo ' . $namen['vorname'], 'Mein Konto') ?>
<div class="innen">
<?= meldung_html($meldung) ?>
<?php if ($pwNoetig): ?>
    <?= kasten_auf('', ['klasse' => 'schmal-kasten']) ?>
        <?= kasten_titel('Passwort festlegen') ?>
        <p>Mindestens <?= $pwMin ?> Zeichen. Am besten eins aus deinem Passwortmanager.</p>
        <form class="form" method="post" action="/konto" novalidate>
            <?= csrf_feld() ?><input type="hidden" name="aktion" value="passwort_setzen">
            <?= $benutzer ?>
            <?= feld('passwort', 'Neues Passwort', ['typ' => 'passwort', 'pflicht' => true, 'fehler' => $fehler['passwort'] ?? null, 'attr' => ['autocomplete' => 'new-password', 'minlength' => $pwMin]]) ?>
            <?= feld('passwort2', 'Noch einmal', ['typ' => 'passwort', 'pflicht' => true, 'attr' => ['autocomplete' => 'new-password']]) ?>
            <div><?= knopf('Passwort speichern') ?></div>
        </form>
    <?= kasten_zu() ?>
</div>
<?php seite_ende(); endif; ?>
</div>

<?php if ($modus === 'profil'): ?>
<div class="innen abschnitt">
    <?php if ($fehler !== []): ?><?= meldung_html(isset($fehler['_']) ? 'Nicht gespeichert. ' . $fehler['_'] : NICHT_GESPEICHERT_TEXT, 'fehler') ?><?php endif; ?>
    <form class="form" method="post" action="/konto" novalidate>
        <?= csrf_feld() ?><input type="hidden" name="aktion" value="profil">
        <h2 class="zwischen">Dein Profil</h2>
        <?= profil_felder_html($eingabe !== [] ? $eingabe : $namen + $profil, $fehler, ['email' => 'ohne']) ?>
        <div class="aktionen"><?= knopf('Speichern') ?><?= knopf_link('/konto', 'Abbrechen', 'zweit') ?></div>
    </form>
</div>
<?php seite_ende(); endif; ?>

<?php
// Aufbau nach Entwurf 7 (AP-12, E-60): links Profil, Veranstaltungen, Newsletter;
// rechts „Einloggen und Sicherheit“ in einer Kachel; Konto löschen ganz unten.
$vaAktuell = va_zeile();
$frueher = array_values(array_filter(tk_veranstaltungen((int)$k['id']), fn($f) => $a === null || $f['id'] !== (int)$a['id']));
$pwOffen = isset($fehler['alt']) || isset($fehler['neu']);
$emailOffen = isset($fehler['email']) || isset($fehler['email_passwort']);
?>
<div class="innen raster abschnitt konto-raster">
    <div class="spalte">
        <h2 class="gruppen-titel">Profil und Veranstaltungen</h2>
        <?= kasten_auf('', ['tag' => 'section', 'attr' => ['aria-labelledby' => 'h-profil']]) ?>
            <?= kasten_titel('Profil', ['stufe' => 3, 'id' => 'h-profil']) ?>
            <dl class="liste-def">
                <div><dt>Name</dt><dd><?= e(person_name($namen)) ?></dd></div>
                <div><dt>E-Mail</dt><dd><?= e($k['email']) ?></dd></div>
                <div><dt>Berufsgruppe</dt><dd><?= $profil['berufsgruppe'] !== '' ? e($profil['berufsgruppe'] . ($profil['beruf_sonstige'] !== '' ? ' (' . $profil['beruf_sonstige'] . ')' : '')) : '<span class="meta">–</span>' ?></dd></div>
                <div><dt>Institution</dt><dd><?= $profil['institution'] !== '' ? e($profil['institution']) : '<span class="meta">–</span>' ?></dd></div>
                <?php if ($profil['berufsgruppe'] === ($gruppen[0] ?? '')): ?><div><dt>EFN</dt><dd class="mono"><?= $profil['efn'] !== null ? e(efn_text($profil['efn'])) : '<span class="meta">– nicht angegeben</span>' ?></dd></div><?php endif; ?>
                <?php if ($team): ?><div><dt>Rolle</dt><dd class="konto-rolle"><?= chip('rolle-leise', ROLLEN[$k['rolle']] ?? '') ?>
                    <span class="meta klein"><?= $k['rolle'] === 'admin' ? 'Admin für:' : 'Zuständig für:' ?></span>
                    <ul class="rechte-liste"><?php foreach (va_rechte_liste($k) as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ul></dd></div><?php endif; ?>
            </dl>
            <div class="aktionen abstand"><?= knopf_link('/konto?aendern=profil', 'Profil bearbeiten', 'zweit') ?></div>
            <?php if ($team): ?>
            <p class="meta klein">Die Adresse eines Team-Kontos ändert eine BetreiberIn unter Team-Konten.</p>
            <?php else: ?>
            <details class="aufklapp"<?= $emailOffen ? ' open' : '' ?>><?= knopf('E-Mail-Adresse ändern', 'zweit klein', ['tag' => 'summary']) ?>
                <form class="form" method="post" action="/konto" novalidate>
                    <?= csrf_feld() ?><input type="hidden" name="aktion" value="email">
                    <?= feld('email', 'Neue Adresse', ['typ' => 'email', 'id' => 'neue-email', 'wert' => $emailOffen ? post_text('email') : '', 'fehler' => $fehler['email'] ?? null, 'attr' => ['autocomplete' => 'email', 'maxlength' => 190],
                        'hilfe' => 'Gilt erst, wenn du den Link bestätigst, den wir dorthin schicken, dann auch für alle deine Anmeldungen und den Newsletter. Die bisherige Adresse bekommt einen Hinweis.']) ?>
                    <?= feld('passwort', 'Dein Passwort', ['typ' => 'passwort', 'id' => 'email-passwort', 'fehler' => $fehler['email_passwort'] ?? null, 'attr' => ['autocomplete' => 'current-password']]) ?>
                    <div><?= knopf('Link schicken') ?></div>
                </form>
            </details>
            <?php endif; ?>
        <?= kasten_zu('section') ?>

        <?= kasten_auf('', ['tag' => 'section', 'attr' => ['id' => 'veranstaltungen', 'aria-labelledby' => 'h-va']]) ?>
            <?= kasten_titel('Deine Veranstaltungen', ['stufe' => 3, 'id' => 'h-va']) ?>
            <?php if ($vaAktuell !== null && $vaAktuell['status'] !== 'abgeschlossen'): ?>
            <div class="als-naechstes">
                <p class="va-label"><?= va('veranstaltung_datum') !== '' && va('veranstaltung_datum') < anm_heute() ? 'Zuletzt' : 'Als Nächstes' ?></p>
                <p class="naechstes-zeile"><span><strong><?= e(va('veranstaltung_name') ?: va_kurz()) ?></strong><?= va('veranstaltung_datum') !== '' ? '<br><span class="mono meta klein">' . e(tag_text(va('veranstaltung_datum'))) . '</span>' : '' ?></span>
                    <?= $a !== null ? chip(ANM_STATUS_CHIP[$a['status']] ?? 'offen', $a['status'] === 'bestaetigt' ? 'Angemeldet' : 'Noch nicht bestätigt') : chip('offen', 'Nicht angemeldet') ?></p>
                <?php if ($a !== null): ?>
                    <p class="meta klein">Anmeldung Nr. <?= anm_nummer((int)$a['id']) ?></p>
                    <div class="aktionen"><?= knopf_link('/deine-anmeldung', 'Workshops, Essen, absagen') ?><?php if (zertifikat_verfuegbar($a)): ?><?= knopf_link('/konto/zertifikat?a=' . (int)$a['id'], 'Bescheinigung (PDF)', 'zweit') ?><?php endif; ?></div>
                <?php elseif (anm_zeitraum() === 'offen'): ?>
                    <p class="meta klein">Mit deinem Konto sind Name und Adresse schon ausgefüllt, eine Bestätigung per Mail entfällt.</p>
                    <div><?= knopf_link('/anmelden', 'Jetzt anmelden', 'haupt') ?></div>
                <?php else: ?>
                    <p class="meta klein"><?= anm_zeitraum() === 'vorher' ? 'Die Anmeldung öffnet am ' . e(datum_zeit_text(va('anmeldung_start'))) . ' Uhr – mit Konto sind deine Angaben schon ausgefüllt.' : 'Die Anmeldung ist geschlossen.' ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if ($frueher !== []): ?>
            <p class="va-label abstand-oben-klein">Vergangene</p>
            <ul class="va-liste">
            <?php foreach ($frueher as $f): ?>
                <li><span class="va-rueck-name"><strong><?= e($f['name']) ?></strong><?= $f['datum'] !== '' ? '<br><span class="mono meta klein">' . e(tag_text($f['datum'])) . '</span>' : '' ?></span>
                    <?= chip($f['teilgenommen'] ? 'ok' : 'offen', $f['stand']) ?>
                    <?php if ($f['zertifikat']): ?><a class="klein-link" href="/konto/zertifikat?a=<?= (int)$f['id'] ?>">Bescheinigung (PDF)</a><?php endif; ?>
                    <?php if ($f['status'] !== 'abgeschlossen'): ?><a class="klein-link" href="/<?= e($f['kuerzel']) ?>">Zur Veranstaltung</a><?php endif; ?>
                </li>
            <?php endforeach; ?>
            </ul>
            <p class="meta klein">Bleibt hier, solange es dein Konto gibt.</p>
            <?php elseif ($vaAktuell === null || $vaAktuell['status'] === 'abgeschlossen'): ?>
            <?= leer_hinweis('Noch keine Veranstaltung.') ?>
            <?php endif; ?>
        <?= kasten_zu('section') ?>

        <?php $np = nl_person_per_email((string)$k['email']); $abos = $np !== null ? nl_abos((int)$np['id']) : []; ?>
        <?= kasten_auf('', ['tag' => 'section', 'attr' => ['aria-labelledby' => 'h-nl']]) ?>
            <?= kasten_titel('Newsletter', ['stufe' => 3, 'id' => 'h-nl']) ?>
            <form class="form" method="post" action="/konto"><?= csrf_feld() ?><input type="hidden" name="aktion" value="newsletter">
                <fieldset class="feld nl-listen"><legend class="sr">Newsletter</legend>
                <?= nl_listen_html(array_keys(array_filter($abos, fn($st) => $st === 'bestaetigt')), $np !== null ? nl_interessen_von((int)$np['id']) : '') ?>
                </fieldset>
                <?php if (nl_umzuege_an((string)$k['email']) !== []): ?><p>Dein Newsletter geht noch an deine bisherige Adresse. Er zieht um, sobald du den Link in unserer Mail an <?= e($k['email']) ?> anklickst.</p><?php endif; ?>
                <p class="meta klein"><?= e(NL_EINWILLIGUNG) ?></p>
                <div><?= knopf('Newsletter speichern', 'zweit') ?></div>
            </form>
        <?= kasten_zu('section') ?>
    </div>

    <div class="spalte">
        <h2 class="gruppen-titel">Einloggen und Sicherheit</h2>
        <?= kasten_auf('', ['tag' => 'section', 'klasse' => 'sicherheit', 'attr' => ['aria-label' => 'Einloggen und Sicherheit']]) ?>
            <?php if ($team): ?>
            <div class="pflicht-balken" role="note"><?= icon('verified_user', 26) ?><span><strong>Pflicht für Team-Konten:</strong> der zweite Schritt beim Einloggen. Richte mindestens einen Weg ein und bewahre die Notfall-Codes gut auf.</span></div>
            <?php endif; ?>

            <div class="sicherheit-teil">
                <?= kasten_titel('Passwort', ['stufe' => 3]) ?>
                <details class="aufklapp"<?= $pwOffen ? ' open' : '' ?>><?= knopf('Passwort ändern', 'zweit klein', ['tag' => 'summary']) ?>
                    <form class="form" method="post" action="/konto" novalidate>
                        <?= csrf_feld() ?><input type="hidden" name="aktion" value="passwort_aendern">
                        <?= $benutzer ?>
                        <?= feld('alt', 'Bisheriges Passwort', ['typ' => 'passwort', 'fehler' => $fehler['alt'] ?? null, 'attr' => ['autocomplete' => 'current-password']]) ?>
                        <?= feld('neu', 'Neues Passwort', ['typ' => 'passwort', 'fehler' => $fehler['neu'] ?? null, 'hilfe' => 'mindestens ' . $pwMin . ' Zeichen', 'attr' => ['autocomplete' => 'new-password', 'minlength' => $pwMin]]) ?>
                        <?= feld('neu2', 'Neues Passwort wiederholen', ['typ' => 'passwort', 'attr' => ['autocomplete' => 'new-password']]) ?>
                        <div><?= knopf('Speichern') ?></div>
                    </form>
                </details>
            </div>

            <?php if ($team): $zf = totp_zustand($id); ?>
            <div class="sicherheit-teil">
                <?= kasten_titel('Zweiter Schritt beim Einloggen', ['stufe' => 3]) ?>
                <p class="meta klein">Nach dem Passwort fragen wir einen Code ab – aus einer App auf deinem Handy oder per E-Mail. So kommt niemand nur mit deinem Passwort hinein.</p>
                <dl class="liste-def zustand-liste">
                    <div><dt>Code aus der App</dt><dd><?= $zf['an'] ? chip('ok', 'eingerichtet') : chip('offen', 'nicht eingerichtet') ?></dd></div>
                    <div><dt>Code per E-Mail</dt><dd><?= $zf['mail'] ? chip('ok', 'an') : chip('offen', 'aus') ?></dd></div>
                    <div><dt>Notfall-Codes <span class="meta klein">(falls das Handy weg ist)</span></dt><dd class="mono"><?= $zf['codes_offen'] ?> von <?= TOTP_CODES ?></dd></div>
                </dl>
                <div><?= knopf_link('/konto/zweitfaktor', 'Einstellen', 'zweit klein') ?></div>
            </div>
            <?php endif; ?>

            <?php $pks = pk_liste($id); $pkHier = pk_ursprung(); ?>
            <div class="sicherheit-teil" id="passkeys"<?= $pkMerkerWeg ? ' data-passkey-merker-weg' : '' ?>>
                <?= kasten_titel('Einloggen ohne Passwort', ['stufe' => 3]) ?>
                <p class="meta klein">Mit einem <strong>Passkey</strong> wird dein Handy oder Computer zum Schlüssel – entsperrt mit Fingerabdruck, Gesicht oder PIN.<?= $team ? ' Zählt auch als zweiter Schritt.' : ' Freiwillig.' ?></p>
                <?php if ($pks === []): ?><?= leer_hinweis('Noch kein Passkey.') ?><?php else: ?>
                <ul class="pk-liste">
                <?php foreach ($pks as $p): $name = $p['bezeichnung'] !== '' ? $p['bezeichnung'] : 'Passkey vom ' . datum_text(substr((string)$p['erstellt_am'], 0, 10)); ?>
                    <li><div><strong><?= e($name) ?></strong><span class="meta klein">angelegt <?= e(datum_zeit_text($p['erstellt_am'])) ?> · <?= $p['zuletzt_am'] !== null ? 'zuletzt benutzt ' . e(datum_zeit_text($p['zuletzt_am'])) : 'noch nicht benutzt' ?><?= $pkHier !== null && $p['rp_id'] !== $pkHier['rp_id'] ? ' · gilt nur unter ' . e($p['rp_id']) : '' ?></span></div>
                        <div class="pk-aktionen">
                            <?= bestaetigung_html('Umbenennen', '', 'Speichern', ['aktion' => 'pk_umbenennen', 'pk' => (int)$p['id']], ['ziel' => '/konto', 'art' => 'info', 'titel' => 'Passkey umbenennen', 'knopfklasse' => 'klein-link',
                                'inhalt_html' => feld('bezeichnung', 'Neuer Name', ['id' => 'pk-name-' . (int)$p['id'], 'wert' => $p['bezeichnung'], 'ohne_rahmen' => true, 'attr' => ['maxlength' => 40]])]) ?>
                            <?= bestaetigung_html('Entfernen', '„' . $name . '“ gilt danach nicht mehr. Lösch ihn auch im Passwortmanager bzw. auf dem Gerät.', 'Ja, entfernen', ['aktion' => 'pk_entfernen', 'pk' => (int)$p['id']],
                                ['ziel' => '/konto', 'titel' => 'Passkey entfernen?', 'knopfklasse' => 'klein-link']) ?>
                        </div></li>
                <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <?php if ($pkHier !== null): ?>
                <details class="aufklapp" data-passkey-anlage hidden><?= knopf('Passkey hinzufügen', 'zweit klein', ['tag' => 'summary']) ?>
                    <form class="form" data-passkey-anlegen>
                        <input type="email" name="email" value="<?= e($k['email']) ?>" autocomplete="username webauthn" hidden>
                        <?= feld('bezeichnung', 'Name für dieses Gerät', ['id' => 'pk-bez', 'zusatz' => '(z. B. „Handy“)', 'attr' => ['maxlength' => 40, 'autocomplete' => 'off']]) ?>
                        <?= feld('pw', 'Dein Passwort zur Bestätigung', ['typ' => 'passwort', 'id' => 'pk-pw', 'pflicht' => true, 'attr' => ['autocomplete' => 'current-password']]) ?>
                        <div><?= knopf('Weiter') ?></div>
                        <p class="feldfehler" data-passkey-meldung role="alert" hidden></p>
                    </form>
                </details>
                <noscript><p class="meta klein">Passkeys brauchen JavaScript.</p></noscript>
                <?php else: ?><p class="meta klein">Unter dieser Adresse gehen keine Passkeys (nur mit HTTPS und Domain).</p><?php endif; ?>
            </div>
        <?= kasten_zu('section') ?>

        <?php if (!$team): ?>
        <?= kasten_auf('gefahr', ['tag' => 'section', 'attr' => ['aria-labelledby' => 'h-loeschen']]) ?>
            <?= kasten_titel('Konto löschen', ['stufe' => 3, 'id' => 'h-loeschen']) ?>
            <p class="meta klein">Ohne Login löschen wir dein Konto nach <?= KONTO_LOESCHEN_MONATE ?> Monaten von selbst; <?= KONTO_ERINNERN_TAGE ?> Tage vorher schicken wir dir eine Erinnerung. Einloggen genügt, damit es bleibt.</p>
            <?= isset($fehler['loeschen']) ? '<p class="feldfehler" id="f-loeschen">' . e($fehler['loeschen']) . '</p>' : '' ?>
            <?php
            $wahl = '';
            if ($a !== null) {
                // Von Hand: nur die zweite Wahl ist nach dem Stichtag gesperrt (feld() kennt kein disabled je Option)
                $storno = anm_frist_offen('stichtag_storno');
                $wahl = '<fieldset class="feld"><legend>Und deine Anmeldung?</legend><div class="wahl">'
                    . '<label><input type="radio" name="anmeldung" value="behalten" checked><span>Anmeldung behalten – du erreichst sie weiter über „Link per Mail“</span></label>'
                    . '<label><input type="radio" name="anmeldung" value="stornieren"' . ($storno ? '' : ' disabled') . '><span>Anmeldung auch stornieren – deine Plätze gehen an die Warteliste' . ($storno ? '' : ' (nicht mehr möglich, Stichtag vorbei)') . '</span></label>'
                    . '</div></fieldset>';
            }
            ?>
            <?= bestaetigung_html('Konto löschen …', 'Das Konto wird endgültig gelöscht.', 'Ja, löschen', ['aktion' => 'loeschen'], ['ziel' => '/konto', 'knopfklasse' => 'gefahr klein',
                'offen' => isset($fehler['loeschen']), 'vor_frage' => true,
                'inhalt_html' => $wahl . $benutzer . feld('passwort', 'Passwort zur Bestätigung', ['typ' => 'passwort', 'id' => 'loeschen-pw', 'attr' => ['autocomplete' => 'current-password']])]) ?>
        <?= kasten_zu('section') ?>
        <?php endif; ?>
    </div>
</div>
<?php
seite_fuss();
