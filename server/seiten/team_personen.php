<?php
declare(strict_types=1);

/*
 * Personen (AP-5, Mockup „Personen“, E-49; gruppiert seit AP-24, E-86):
 * oben „Zu erledigen“ als Kacheln (filtern, Erinnerung an Unbestätigte),
 * darunter suchen und gruppieren (Status, Workshop-Termin, Berufsgruppe,
 * Institution) in aufklappbaren Gruppen; eine Person öffnet sich in der
 * Schublade rechts und wird dort bearbeitet – auch nach den Stichtagen. Anmeldung
 * ändern, Platz geben (Überbuchen und Tausch mit Bestätigung), Angebot
 * schicken, von der Warteliste nehmen, unbestätigte Anmeldungen von Hand
 * bestätigen oder erneut anschreiben (AP-30), stornieren, Person anlegen,
 * Einmal-Link senden; bei Konten Passwort-Link, sperren, löschen, Rolle
 * (nur Betreiber, mit Code, E-41). Mail an die Person außer „ohne Mail“.
 */

$konto = team_tor();
team_schreibschutz('/team/personen', ['link']); // abgeschlossene Veranstaltung: nur lesen (E-58), Link zur Bescheinigung geht
$ich = (int)$konto['id'];
$betreiber = $konto['rolle'] === 'betreiber';
$filter = isset(TEAM_FILTER[$_GET['f'] ?? '']) ? (string)$_GET['f'] : 'alle';
$gruppe = isset(TEAM_GRUPPIEREN[$_GET['g'] ?? '']) ? (string)$_GET['g'] : 'status';
$q = trim((string)($_GET['q'] ?? ''));
$aId = (int)($_GET['a'] ?? $_POST['a'] ?? 0);
$kId = (int)($_GET['k'] ?? $_POST['k'] ?? 0);
$fehler = [];
$eingabe = [];
$frage = null;
$modus = ($_GET['neu'] ?? '') === '1' ? 'neu' : ''; // 'neu' = Formular „Person anlegen“
// Liste mit Gruppierung, Filter und Suche; $mehr ergänzt oder (mit null) entfernt Angaben
$listeUrl = fn(array $mehr = []): string => '/team/personen?' . http_build_query(array_filter($mehr + ['g' => $gruppe !== 'status' ? $gruppe : null, 'f' => $filter !== 'alle' ? $filter : null, 'q' => $q !== '' ? $q : null], fn($w) => $w !== null && $w !== '' && $w !== 0));
$ziel = fn(): string => $listeUrl(['a' => $aId ?: null, 'k' => $kId ?: null]);

if (ist_post()) {
    zweitfaktor_mailcode_aktion($konto, $ziel());
    $mail = !post_haken('ohne_mail');
    switch (aktion()) {
        case 'speichern':
            if (team_anm($aId) === null) {
                umleiten('/team/personen');
            }
            $r = team_anm_speichern($aId, $_POST, isset($_POST['ws_gesendet']) ? anm_wahl_lesen($_POST) : null, post_haken('ueberbuchen'), $mail, $ich);
            if (!isset($r['fehler'])) {
                fertig(isset($r['ok']) ? 'ok' : 'fehler', $r['ok'] ?? TEAM_ANM_VERALTET_TEXT, $ziel());
            }
            $fehler = $r['fehler'];
            $eingabe = $_POST;
            break;
        case 'erinnern':
            $n = team_erinnern($ich);
            fertig($n > 0 ? 'ok' : 'hinweis', $n > 0 ? ($n === 1 ? 'Eine Erinnerung ist' : $n . ' Erinnerungen sind') . ' unterwegs; die Frist zum Bestätigen läuft ab jetzt neu.' : 'Es gibt keine unbestätigte Anmeldung.', $listeUrl());
        case 'bestaetigung':
            fertig_oder_fehler(anm_bestaetigung_erneut($aId, $ich), 'Die Bestätigungsmail ist noch einmal unterwegs; die Frist zum Bestätigen läuft ab jetzt neu.', $ziel());
        case 'bestaetigen':
            fertig_oder_fehler(team_bestaetigen($aId, $mail, $ich), 'Anmeldung bestätigt' . ($mail ? ', die Person bekommt eine Mail mit der Übersicht.' : ' (ohne Mail).'), $ziel());
        case 'link':
            if (team_anm($aId) !== null) {
                team_link_senden($aId, $ich);
                fertig('ok', 'Einmal-Link ist unterwegs.', $ziel());
            }
            umleiten($ziel());
        case 'platz':
            $r = team_platz_geben($aId, isset($_POST['t']) ? post_zahl('t') : -1, post_haken('bestaetigt'), $mail);
            if (isset($r['ok'])) {
                [$ton, $text] = team_platz_text($r, $mail);
                fertig($ton, $text, $ziel());
            }
            if (isset($r['fehler'])) {
                $fehler[] = $r['fehler'];
            } else {
                $frage = ['t' => post_zahl('t'), 'texte' => $r['frage'], 'mail' => $mail];
            }
            break;
        case 'angebot':
            fertig_oder_fehler(team_angebot(post_zahl('platz')), 'Angebot ist unterwegs (mit Annahmefrist).', $ziel());
        case 'entfernen':
            fertig(team_platz_entfernen(post_zahl('platz'), $mail) ? 'ok' : 'fehler', 'Eintrag entfernt' . ($mail ? '.' : ' (ohne Mail).'), $ziel());
        case 'storno':
            anm_stornieren($aId, null, $mail);
            fertig('ok', 'Anmeldung storniert. Freie Plätze gehen an die Warteliste.', $listeUrl());
        case 'anlegen':
            $r = team_anlegen($_POST, post_haken('ueberbuchen'), $mail);
            if (isset($r['id'])) {
                fertig('ok', 'Person angelegt' . ($r['warteliste'] ? ' – kein Platz frei oder andere warten schon, sie steht auf der Warteliste.' : '.') . ' Workshops wählst du jetzt hier.', '/team/personen?a=' . $r['id']);
            }
            $fehler = $r['fehler'];
            $eingabe = $_POST;
            $modus = 'neu';
            break;
        case 'passwort_link':
            fertig(team_passwort_link($kId) ? 'ok' : 'fehler', 'Passwort-Link ist unterwegs.', $ziel());
        case 'sperren':
            $k = konto_laden($kId);
            if ($k !== null && !team_darf_konto($kId)) {
                fertig('fehler', TEAM_KONTO_FREMD_TEXT, $ziel());
            }
            if ($k !== null && $k['rolle'] === 'teilnehmend') {
                konto_aktiv_setzen($kId, (int)$k['aktiv'] !== 1, $ich);
                fertig('ok', (int)$k['aktiv'] === 1 ? 'Konto gesperrt.' : 'Konto entsperrt.', $ziel());
            }
            umleiten($ziel());
        case 'konto_loeschen':
            $k = konto_laden($kId);
            if ($k !== null && !team_darf_konto($kId)) {
                fertig('fehler', TEAM_KONTO_FREMD_TEXT, $ziel());
            }
            if ($k !== null && $k['rolle'] === 'teilnehmend') {
                fertig_oder_fehler(tk_loeschen($kId, post_text('anmeldung') === 'stornieren'), 'Konto gelöscht.', $listeUrl());
            }
            umleiten('/team/personen');
        case 'rolle':
            if (!$betreiber) {
                seite_meldung(403, 'Kein Zugriff', 'Rollen vergibt nur eine BetreiberIn.');
            }
            if (($f = zweitfaktor_aus_formular($ich)) !== null) {
                $fehler[] = $f . ' Die Rolle wurde nicht geändert.';
            } else {
                $rolle = post_text('rolle');
                fertig(team_rolle_vergeben($kId, $rolle) ? 'ok' : 'fehler', 'Rolle vergeben: ' . (ROLLEN[$rolle] ?? '') . '. Die Person bekommt eine Mail und richtet beim nächsten Login den zweiten Faktor ein.', $ziel());
            }
            break;
    }
}

$alle = team_personen($konto);
$zahlen = [];
foreach (TEAM_FILTER as $f => $_) {
    $zahlen[$f] = count(array_filter($alle, fn($p) => team_filter_passt($p, $f)));
}
$zeigen = array_values(array_filter($alle, fn($p) => team_filter_passt($p, $filter) && team_suche_passt($p, $q)));
$auswahl = null;
foreach ($alle as $p) {
    if (($aId > 0 && $p['art'] === 'anm' && $p['id'] === $aId) || ($kId > 0 && $p['art'] === 'konto' && $p['id'] === $kId)) {
        $auswahl = $p;
    }
}
if ($auswahl !== null && $auswahl['konto'] !== null) {
    $kId = (int)$auswahl['konto']['id'];
}
$gruppen = team_gruppen($zeigen, $gruppe);
$offen = (string)($_GET['o'] ?? '');   // diese Gruppe aufgeklappt (Rückweg aus der Schublade)
$ganz = (string)($_GET['ganz'] ?? ''); // diese Gruppe mit allen Personen
$allesOffen = $q !== '' || $filter !== 'alle';
$istAuswahl = fn(array $p): bool => $auswahl !== null && $auswahl['art'] === $p['art'] && $auswahl['id'] === $p['id'];
// Gruppe der gewählten Person: offen, ganz gezeigt, Ziel von „Schließen“
$auswahlGruppe = '';
foreach ($gruppen as $g) {
    if ($auswahlGruppe === '' && array_filter($g['personen'], $istAuswahl) !== []) {
        $auswahlGruppe = $g['schluessel'];
    }
}
$zu = $listeUrl(['o' => $auswahlGruppe]) . ($auswahl !== null ? '#p-' . $auswahl['art'] . '-' . $auswahl['id'] : '');
$unbestaetigtAnm = count(array_filter($alle, fn($p) => $p['art'] === 'anm' && $p['status'] === 'unbestaetigt'));
$kacheln = [
    'unbestaetigt' => 'Link noch nicht geklickt; die Anmeldung verfällt nach ' . va_zahl('anmeldung_bestaetigung_h') . ' Stunden.',
    'warteliste' => 'Bestätigt, wartet auf einen Platz beim Symposium.',
    'ws_warte' => 'Mit mindestens einem Workshop auf der Warteliste.',
    'mailfehler' => 'Die letzte Mail an die Adresse kam nicht an – Adresse prüfen.',
];
$platzTitel = ['fest' => 'fester Platz', 'angebot' => 'Angebot offen', 'warte' => 'Warteliste'];
$platzZusatz = ['fest' => '', 'angebot' => ' (A)', 'warte' => ' (W)'];

$schublade = $modus === 'neu' || $auswahl !== null;
$fehlerOben = in_array(aktion(), ['platz', 'rolle'], true) ? fehler_html($fehler) : '';

team_seite_kopf($konto, 'Personen', '/team/personen', ['skripte' => ['anmelden.js', 'zweitfaktor.js'], 'schublade' => $schublade]);
?>
<?= $schublade ? '' : $fehlerOben ?>
<?php if (array_filter(array_intersect_key($zahlen, $kacheln)) !== []): ?>
<div class="kacheln kompakt">
    <?php foreach ($kacheln as $f => $meta): if ($zahlen[$f] === 0) continue; ?>
    <?= kachel(TEAM_FILTER[$f], $zahlen[$f], $meta, $filter === $f ? [$listeUrl(['f' => null]), 'Alle zeigen'] : [$listeUrl(['f' => $f]), 'Zeigen'],
        $f === 'unbestaetigt' && $unbestaetigtAnm > 0 ? bestaetigung_html('Erinnerung senden …', ($unbestaetigtAnm === 1 ? 'Eine Person mit unbestätigter Anmeldung bekommt' : $unbestaetigtAnm . ' Personen mit unbestätigter Anmeldung bekommen') . ' die Bestätigungs-Mail noch einmal, mit neuem Link. Die Frist zum Bestätigen (' . va_zahl('anmeldung_bestaetigung_h') . ' Stunden) läuft ab jetzt neu; der bisherige Link gilt nicht mehr.',
            'Ja, senden', ['aktion' => 'erinnern'], ['ziel' => $listeUrl(), 'art' => 'gruen', 'titel' => 'Erinnerung senden?', 'knopfklasse' => 'zweit klein']) : '') ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?= filter_leiste(['ziel' => '/team/personen', 'suche' => true, 'versteckt' => ['f' => $filter !== 'alle' ? $filter : null], 'knopf' => 'Zeigen',
    'felder' => feld('q', 'Suchen', ['typ' => 'search', 'id' => 'suche', 'sr' => true, 'ohne_rahmen' => true, 'wert' => $q, 'attr' => ['placeholder' => 'Name, Adresse, Institution']])
        . feld('g', 'Gruppieren nach', ['typ' => 'auswahl', 'id' => 'gruppe', 'sr' => true, 'ohne_rahmen' => true, 'optionen' => array_map(fn($t) => 'Gruppieren: ' . $t, TEAM_GRUPPIEREN), 'wert' => $gruppe, 'attr' => ['data-auto-senden' => '1']]),
    'nach_html' => knopf_link('/team/personen?neu=1', '+ Person anlegen', 'klein')]) ?>
<p class="legende meta klein"><?php if ($filter !== 'alle'): ?><strong>Nur: <?= e(TEAM_FILTER[$filter]) ?></strong> (<?= count($zeigen) ?>) · <a href="<?= e($listeUrl(['f' => null])) ?>">alle zeigen</a> · <?php endif; ?><strong>Angemeldet</strong> = Mail bestätigt, Platz beim Symposium · <strong>Mail nicht bestätigt</strong> = Link noch nicht geklickt, Platz nur vorgemerkt · <strong>Warteliste</strong> = bestätigt, wartet auf einen Platz beim Symposium · Workshops: grün fest, rot <strong>(W)</strong> Warteliste, <strong>(A)</strong> Angebot offen</p>

<?php if ($zeigen === []): ?>
    <?= leer_hinweis('Personen', $q !== '' || $filter !== 'alle') ?>
<?php else: ?>
<div class="pz-gruppen">
<?php $schonAnker = [];
foreach ($gruppen as $g):
    $k = $g['schluessel'];
    $n = count($g['personen']);
    $mitAuswahl = $k === $auswahlGruppe;
    $alleZeigen = $ganz === $k || $mitAuswahl || $allesOffen;
    $liste = $alleZeigen ? $g['personen'] : array_slice($g['personen'], 0, TEAM_GRUPPE_ANFANG);
    $t = $g['termin'];
    $anteil = $t !== null ? ($t['kap'] ? $t['belegt'] / $t['kap'] : 0) : $n / max(1, count($zeigen)); ?>
    <details class="pz-gruppe" id="gruppe-<?= e($k) ?>"<?= $allesOffen || $mitAuswahl || $offen === $k || $ganz === $k ? ' open' : '' ?>>
        <summary>
            <span class="pz-titel"><?= e($g['titel']) ?></span>
            <svg class="balken-svg pz-balken" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true"><rect x="0" y="1" width="100" height="8" rx="1" class="balken-grund"/><rect x="0" y="1" width="<?= min(100, round(100 * $anteil, 2)) ?>" height="8" rx="1" class="balken-wert"/></svg>
            <span class="pz-zahl"><?php if ($t !== null): ?><?= $t['belegt'] ?> / <?= $t['kap'] ?? '–' ?> fest<?= $t['warte'] > 0 ? ' · ' . $t['warte'] . ' Warteliste' : '' ?><?= $t['angebote'] > 0 ? ' · ' . $t['angebote'] . ' Angebot' . ($t['angebote'] === 1 ? '' : 'e') : '' ?><?php if ($allesOffen): ?> · <?= $n ?> in dieser Auswahl<?php endif; ?><?php else: ?><?= $n ?> <?= $n === 1 ? 'Person' : 'Personen' ?><?php endif; ?></span>
        </summary>
        <?php if ($n === 0): ?>
        <p class="pz-mehr meta klein">Noch niemand.</p>
        <?php else: ?>
        <?= tabelle_auf(['Name', 'Adresse' => 'pz-breit', 'Institution' => 'pz-tablet', 'Berufsgruppe' => 'pz-tablet', 'Essen' => 'pz-breit', 'Workshops', $gruppe !== 'status' ? 'Status' : null], '', ['klasse' => 'personen pz-tabelle']) ?>

            <?php foreach ($liste as $p):
                $anker = 'p-' . $p['art'] . '-' . $p['id'];
                $href = $listeUrl([$p['art'] === 'anm' ? 'a' : 'k' => $p['id']]) . '#' . $anker;
                $gewaehlt = $istAuswahl($p);
                [$st, $farbe] = TEAM_STATUS[$p['status']];
                // Rolle und Sperre: in der Status-Spalte, ohne sie (gruppiert nach Status) beim Namen
                $zusatz = ($p['konto'] !== null && $p['konto']['rolle'] !== 'teilnehmend' ? ' ' . chip('rolle', ROLLEN[$p['konto']['rolle']]) : '')
                    . ($p['konto'] !== null && (int)$p['konto']['aktiv'] !== 1 ? ' ' . chip('gesperrt', 'Konto gesperrt') : ''); ?>
                <tr<?= isset($schonAnker[$anker]) ? '' : ' id="' . e($anker) . '"' ?><?= $gewaehlt ? ' class="gewaehlt"' : '' ?>>
                    <td><a href="<?= e($href) ?>"<?= $gewaehlt ? ' aria-current="true"' : '' ?>><?= e($p['name']) ?></a><?= $p['mailfehler'] ? ' ' . chip('wl', 'Mail nicht zugestellt') : '' ?><?= $gruppe === 'status' ? $zusatz : '' ?></td>
                    <td class="pz-breit pz-kurz meta" title="<?= e($p['email']) ?>"><?= e($p['email']) ?></td>
                    <td class="pz-tablet pz-kurz" title="<?= e($p['institution']) ?>"><?= e($p['institution']) ?></td>
                    <td class="pz-tablet"><?= e($p['berufsgruppe']) ?></td>
                    <td class="pz-breit"><?= $p['essen'] !== null ? e(ANM_ESSEN[$p['essen']] ?? '') : '–' ?></td>
                    <td><?php if ($p['ws'] === []): ?>–<?php else: ?><span class="pz-ws"><?php foreach ($p['ws'] as $w): ?><?= chip(PLATZ_STATUS_CHIP[$w['status']] ?? 'offen', $w['kurz'] . ($platzZusatz[$w['status']] ?? ''), $platzTitel[$w['status']] ?? '') ?><?php endforeach; ?></span><?php endif; ?></td>
                    <?php if ($gruppe !== 'status'): ?><td><?= chip($farbe, $st) . $zusatz ?></td><?php endif; ?>
                </tr>
            <?php $schonAnker[$anker] = true; endforeach; ?>
        <?= tabelle_zu() ?>
        <?php if (count($liste) < $n): ?>
        <p class="pz-mehr"><?= knopf_link($listeUrl(['ganz' => $k]) . '#gruppe-' . $k, 'Alle ' . $n . ' zeigen', 'zweit klein') ?></p>
        <?php endif; ?>
        <?php endif; ?>
    </details>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($schublade): ?>
<a class="schublade-grund" href="<?= e($zu) ?>" tabindex="-1" aria-hidden="true"></a>
<?= kasten_auf('', ['tag' => 'aside', 'klasse' => 'detail schublade', 'attr' => ['aria-labelledby' => 'schublade-titel', 'data-zu' => $zu]]) ?>
<?php endif; ?>
<?php if ($modus === 'neu'): ?>
            <div class="schublade-kopf"><p class="kicker">Neu</p><?= knopf_link($zu, 'Schließen', 'zweit klein') ?></div>
            <?= meldung_html(flash_holen()) ?>
            <h2 class="zwischen klein-zwischen" id="schublade-titel">Person anlegen</h2>
            <p class="meta klein">Gilt sofort als bestätigt (keine Bestätigungsmail). Workshops wählst du danach.</p>
            <form class="form" method="post" action="/team/personen" novalidate>
                <?= csrf_feld() . versteckt_html(['aktion' => 'anlegen']) ?>
                <?= profil_felder_html($eingabe, $fehler, ['hinweise' => false, 'autocomplete' => false]) ?>
                <?= feld('essen', 'Essen', ['typ' => 'radio-reihe', 'optionen' => ANM_ESSEN, 'wert' => wert($eingabe, [], 'essen') ?: 'egal', 'fehler' => $fehler['essen'] ?? null]) ?>
                <?= feld('ueberbuchen', 'Kein Platz frei oder andere warten: trotzdem Platz geben', ['typ' => 'haken']) ?>
                <?= feld('ohne_mail', 'ohne Mail an die Person', ['typ' => 'haken']) ?>
                <div class="aktionen"><?= knopf('Anlegen') ?><?= knopf_link($zu, 'Abbrechen', 'zweit') ?></div>
            </form>
<?php elseif ($auswahl !== null):
    $a = $auswahl['anmeldung'];
    $k = $auswahl['konto'];
    $unbestaetigt = $a !== null && $a['status'] === 'unbestaetigt';
    $darfKonto = $k !== null && $k['rolle'] === 'teilnehmend' && team_darf_konto((int)$k['id']); // sperren, löschen, Adresse ändern (E-98 (2))
    [$st, $farbe] = TEAM_STATUS[$auswahl['status']]; ?>
            <div class="schublade-kopf"><p class="kicker">Ausgewählt</p><?= knopf_link($zu, 'Schließen', 'zweit klein') ?></div>
            <?= meldung_html(flash_holen()) . $fehlerOben ?>
            <h2 class="zwischen" id="schublade-titel"><?= e($auswahl['name']) ?></h2>
            <p class="meta klein"><?= e(implode(' · ', array_filter([$a['berufsgruppe'] ?? $k['berufsgruppe'] ?? '', $a['institution'] ?? $k['institution'] ?? '', ($a['efn'] ?? $k['efn'] ?? null) !== null ? 'EFN ' . efn_text($a['efn'] ?? $k['efn']) : '']))) ?> <?= chip($farbe, $st) ?><?= $auswahl['mailfehler'] ? ' ' . chip('wl', 'Mail nicht zugestellt') : '' ?></p>
            <p class="meta klein"><?= e($auswahl['email']) ?></p>

<?php if ($frage !== null): ?>
            <div class="tausch-bestaetigen" role="alert">
                <p class="kicker">Bitte bestätigen</p>
                <ul class="tausch"><?php foreach ($frage['texte'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
                <div class="aktionen">
                    <?= aktion_knopf($ziel(), 'platz', ['a' => $aId, 't' => (int)$frage['t'], 'bestaetigt' => 1, 'ohne_mail' => $frage['mail'] ? null : 1], 'Ja, Platz geben', '') ?>
                    <?= knopf_link($ziel(), 'Abbrechen', 'zweit') ?>
                </div>
            </div>
<?php endif; ?>

<?php if ($a !== null):
    $plaetze = anm_plaetze((int)$a['id']);
    $sym = anm_symposium_status((int)$a['id']);
    $adresseFest = anm_hat_team_konto($a) ? ANM_TEAM_ADRESSE_TEXT : ($k !== null && !$darfKonto ? TEAM_KONTO_FREMD_TEXT : null);
    // Eine feste Adresse bleibt die gespeicherte, auch nach einem Fehler
    $werte = ($adresseFest !== null ? ['email' => $a['email']] : []) + ($eingabe !== [] ? $eingabe : $a); ?>
<?php if ($unbestaetigt): ?>
            <p class="unterkopf">Noch nicht bestätigt</p>
            <p class="meta klein">Die Person hat den Link in der Mail noch nicht geöffnet. Ohne Bestätigung verfällt die Anmeldung am <?= e(datum_zeit_text($a['bestaetigen_bis'])) ?>.</p>
            <div class="zellen-aktionen">
                <?= aktion_knopf($ziel(), 'bestaetigung', ['a' => (int)$a['id']], 'Bestätigungsmail erneut') ?>
                <?= bestaetigung_html('Von Hand bestätigen', 'Die Anmeldung von ' . $auswahl['name'] . ' gilt dann ohne Klick in der Mail. Prüf vorher, ob die Adresse stimmt: ' . $a['email'] . '. Häkchen für Konto und Newsletter werden dabei nicht übernommen.', 'Ja, bestätigen',
                    ['aktion' => 'bestaetigen', 'a' => (int)$a['id']], ['ziel' => $ziel(), 'art' => 'gruen', 'titel' => 'Von Hand bestätigen?', 'knopfklasse' => 'zweit klein', 'inhalt_html' => feld('ohne_mail', 'ohne Mail an die Person', ['typ' => 'haken'])]) ?>
            </div>
<?php endif; ?>
            <p class="unterkopf">Anmeldung bearbeiten – auch nach den Stichtagen</p>
            <?= fehler_html($fehler) ?>
            <form class="form" method="post" action="<?= e($ziel()) ?>" novalidate>
                <?= csrf_feld() . versteckt_html(['aktion' => 'speichern', 'a' => (int)$a['id'], 'stand' => $eingabe['stand'] ?? team_anm_stand((int)$a['id'])]) ?>
                <?= profil_felder_html($werte, $fehler, ['hinweise' => false, 'autocomplete' => false, 'email' => $adresseFest !== null ? 'fest' : 'frei',
                    'email_hilfe' => $adresseFest ?? 'Vom Team geändert gilt die neue Adresse sofort' . ($a['konto_id'] !== null ? '; die bisherige Adresse bekommt einen Hinweis.' : ($unbestaetigt ? '; ein neuer Bestätigungslink geht an sie, der bisherige gilt nicht mehr.' : '.'))]) ?>
                <?= feld('essen', 'Essen', ['typ' => 'radio-reihe', 'optionen' => ANM_ESSEN, 'wert' => wert($eingabe, $a, 'essen')]) ?>
                <?php if ($sym === 'fest' && anm_workshops() !== []):
                    $wahl = $eingabe !== [] ? anm_wahl_lesen($eingabe) : anm_wahl_aus_plaetzen($plaetze);
                    $bisher = array_values(array_filter($plaetze, fn($p) => (int)$p['termin_id'] !== 0)); ?>
                <fieldset class="feld" id="workshops"><legend>Workshops</legend>
                    <input type="hidden" name="ws_gesendet" value="1">
                    <?= anm_workshopwahl_html($wahl, $bisher, true) ?>
                    <?= feld('ueberbuchen', 'Überbuchen bestätigen (volle Termine trotzdem vergeben)', ['typ' => 'haken']) ?>
                </fieldset>
                <?php endif; ?>
                <?= feld('ohne_mail', 'ohne Mail an die Person', ['typ' => 'haken']) ?>
                <div class="aktionen"><?= knopf('Speichern') ?></div>
            </form>
            <?= aktion_knopf($ziel(), 'link', ['a' => (int)$a['id']], 'Einmal-Link senden', 'zweit klein', ['form_klasse' => 'abstand-oben-klein']) ?>

            <p class="unterkopf">Plätze, Wartelisten und Angebote</p>
            <dl class="liste-def">
            <?php foreach ($plaetze as $p): $r = anm_platz_zeile($p, !$unbestaetigt); $tid = (int)$p['termin_id']; ?>
                <div><dt class="mono klein"><?= e($tid === 0 ? 'Symposium' : (anm_termin($tid)['beginn'] ?? '') . '–' . (anm_termin($tid)['ende'] ?? '')) ?></dt><dd><?= e($tid === 0 ? '' : trim((anm_termin($tid)['workshop']['kuerzel'] ?? '') . ' ' . (anm_termin($tid)['workshop']['titel'] ?? ''))) ?> <?= chip($p['status'] === 'fest' && $unbestaetigt ? 'offen' : (PLATZ_STATUS_CHIP[$p['status']] ?? 'wl'), $r['status']) ?>
                    <span class="zellen-aktionen">
                    <?php if ($p['status'] !== 'fest'): ?>
                        <?= aktion_knopf($ziel(), 'platz', ['a' => (int)$a['id'], 't' => $tid], 'Platz geben', 'klein') ?>
                        <?= $p['status'] === 'warte' && anm_frei($tid) > 0 ? aktion_knopf($ziel(), 'angebot', ['a' => (int)$a['id'], 'platz' => (int)$p['id']], 'Angebot schicken') : '' ?>
                    <?php endif; ?>
                    <?php if ($tid !== 0 && $p['status'] === 'warte'): ?>
                        <?= aktion_knopf($ziel(), 'entfernen', ['a' => (int)$a['id'], 'platz' => (int)$p['id']], 'Entfernen') ?>
                    <?php elseif ($tid !== 0): ?>
                        <?= bestaetigung_html('Entfernen', 'Platz von ' . $auswahl['name'] . ' entfernen? Er geht ans Nachrücken.', 'Ja, entfernen', ['aktion' => 'entfernen', 'a' => (int)$a['id'], 'platz' => (int)$p['id']],
                            ['ziel' => $ziel(), 'titel' => 'Platz entfernen?', 'klasse' => 'inline-details', 'inhalt_html' => feld('ohne_mail', 'ohne Mail', ['typ' => 'haken'])]) ?>
                    <?php endif; ?>
                    </span></dd></div>
            <?php endforeach; ?>
            </dl>
<?php endif; ?>

<?php if ($k !== null): ?>
            <p class="unterkopf">Konto</p>
            <?php if ($k['rolle'] !== 'teilnehmend'): ?>
                <p><?= chip('rolle', ROLLEN[$k['rolle']]) ?> Team-Konto – verwalten unter <?= $betreiber ? '<a href="/team/konten">Team-Konten</a>' : '„Team-Konten“ (BetreiberIn)' ?>.</p>
            <?php else: ?>
                <p><?= (int)$k['aktiv'] === 1 ? 'Konto aktiv' : chip('gesperrt', 'Konto gesperrt') ?> · <?= $k['email_bestaetigt_am'] !== null ? 'Adresse bestätigt' : 'Adresse noch nicht bestätigt' ?> · <?= $k['passwort_hash'] !== null ? 'Passwort gesetzt' : 'noch ohne Passwort' ?></p>
                <div class="zellen-aktionen">
                    <?= aktion_knopf($ziel(), 'passwort_link', ['k' => (int)$k['id']], 'Passwort-Link senden') ?>
                    <?= $darfKonto ? aktion_knopf($ziel(), 'sperren', ['k' => (int)$k['id']], (int)$k['aktiv'] === 1 ? 'Konto sperren' : 'Konto entsperren') : '' ?>
                </div>
                <?= $darfKonto ? '' : '<p class="meta klein">' . e(TEAM_KONTO_FREMD_TEXT) . '</p>' ?>
                <?php if ($betreiber): ?>
                <?= bestaetigung_html('Rolle ändern', '', 'Rolle vergeben', ['aktion' => 'rolle', 'k' => (int)$k['id']], ['ziel' => $ziel(), 'art' => 'gruen',
                    'inhalt_html' => feld('rolle', 'Neue Rolle', ['typ' => 'auswahl', 'optionen' => ['admin' => 'Admin (Team)', 'betreiber' => 'BetreiberIn']])
                        . '<p>' . e($auswahl['name']) . ' sieht dann alle Anmeldungen mit E-Mail, Institution und EFN. Beim nächsten Login wird ein zweiter Faktor eingerichtet; die Person bekommt eine Mail. Die Änderung steht im Protokoll.</p>'
                        . zweitfaktor_feld_html($konto, 'totp-rolle')]) ?>
                <?php endif; ?>
            <?php endif; ?>
<?php endif; ?>

            <div class="gefahrenzone">
                <p class="unterkopf">Gefahrenzone</p>
                <p class="meta klein">Lässt sich nicht rückgängig machen. Freie Plätze gehen sofort an die Warteliste.</p>
                <div class="zellen-aktionen">
                <?php if ($a !== null): ?>
                    <?= bestaetigung_html('Anmeldung stornieren', 'Die Anmeldung und alle Plätze von ' . $auswahl['name'] . ' werden gelöscht.', 'Ja, stornieren', ['aktion' => 'storno', 'a' => (int)$a['id']],
                        ['ziel' => $ziel(), 'knopfklasse' => 'gefahr klein', 'inhalt_html' => feld('ohne_mail', 'ohne Mail', ['typ' => 'haken'])]) ?>
                <?php endif; ?>
                <?php if ($darfKonto): ?>
                    <?php // Auswahl ohne Rahmen und Legende (feld() radio bringt ein fieldset mit) bleibt von Hand ?>
                    <?= bestaetigung_html('Konto löschen', 'Das Konto wird gelöscht.', 'Ja, löschen', ['aktion' => 'konto_loeschen', 'k' => (int)$k['id']], ['ziel' => $ziel(), 'knopfklasse' => 'gefahr klein', 'vor_frage' => true,
                        'inhalt_html' => $a !== null ? '<div class="wahl"><label><input type="radio" name="anmeldung" value="behalten" checked><span>Anmeldung behalten</span></label><label><input type="radio" name="anmeldung" value="stornieren"><span>Anmeldung auch stornieren</span></label></div>' : '']) ?>
                <?php endif; ?>
                </div>
            </div>
            <?php $letzte = $a !== null ? audit_letzter('anmeldung', (int)$a['id']) : null;
            if ($letzte !== null): ?>
            <p class="meta klein">Letzte Änderung <?= e(datum_zeit_text($letzte['zeit'])) ?> durch <?= e(audit_wer_text($letzte) ?? 'die Person selbst oder das System') ?> (<?= e($letzte['text']) ?>) · <a href="/team/protokoll?o=anmeldung-<?= (int)$a['id'] ?>">Protokoll ansehen</a></p>
            <?php endif; ?>
<?php endif; ?>
<?php if ($modus === 'neu' || $auswahl !== null): ?>
<?= kasten_zu('aside') ?>
<?php endif; ?>
<?php
team_seite_fuss();
