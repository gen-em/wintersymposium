<?php
declare(strict_types=1);

/*
 * System → Status (AP-15, E-65; nur BetreiberInnen): Ampel-Zeilen aus
 * betrieb_status(), dieselbe Quelle wie /health. Dazu die Cron-Anleitung
 * (Shell-Cronjob als Standard, E-64 (2); URL mit Token erst nach Klick und
 * protokolliert), „Erneut senden“ für fehlgeschlagene Mails (E-101) und das
 * Fehlerprotokoll (ansehen auf Abruf, leeren).
 * Der Serverpfad im Kommando erscheint nur hier (R-10).
 */

$konto = team_tor(['betreiber']);
$ich = (int)$konto['id'];
$mitToken = false;
$logZeilen = null;

if (ist_post()) {
    switch (aktion()) {
        case 'token_zeigen':
            betrieb_token_angezeigt($ich);
            $mitToken = true;
            break;
        case 'log_zeigen':
            $logZeilen = betrieb_fehlerlog_ende();
            break;
        case 'mail_erneut':
            $n = mail_erneut_senden($ich);
            fertig($n > 0 ? 'ok' : 'hinweis', $n === 0 ? 'Keine Mail zum erneuten Senden da.' : ($n === 1 ? 'Eine Mail wird' : $n . ' Mails werden') . ' erneut gesendet.', '/team/status#zeile-mail');
        case 'log_leeren':
            $ok = betrieb_fehlerlog_leeren($ich);
            fertig($ok ? 'ok' : 'fehler', $ok ? 'Fehlerprotokoll geleert.' : 'Das Fehlerprotokoll ließ sich nicht leeren (Schreibrechte).', '/team/status');
    }
}

$zeilen = betrieb_status();
$offen = array_values(array_filter($zeilen, fn($z) => $z['ampel'] !== 'ok'));
$gruen = array_values(array_filter($zeilen, fn($z) => $z['ampel'] === 'ok'));
usort($offen, fn($a, $b) => ($a['ampel'] === 'fehler' ? 0 : 1) <=> ($b['ampel'] === 'fehler' ? 0 : 1));
$anl = betrieb_cron_anleitung($mitToken);

/** Zusätze in den Details einer Zeile (Cron-Anleitung, Fehlerprotokoll). */
$zusatz = function (array $z) use ($anl, $mitToken, $logZeilen): string {
    $h = '';
    if ($z['id'] === 'cron') {
        $h .= '<p class="unterkopf abstand-oben-klein">Einrichten: Shell-Cronjob beim Hoster</p>'
            . '<p class="meta klein">Im Kundenmenü des Hosters einen Cronjob anlegen, Art „Befehl“ bzw. „Shell“, Zeitplan alle 5 Minuten. Verlangt der Hoster eine bestimmte PHP-Version, statt <span class="mono">php</span> deren Pfad eintragen.</p>'
            . '<div class="form">' . feld('cron-zeitplan', 'Zeitplan', ['wert' => $anl['zeitplan'], 'attr' => ['class' => 'mono', 'readonly' => true]])
            . feld('cron-kommando', 'Befehl', ['wert' => $anl['kommando'], 'attr' => ['class' => 'mono', 'readonly' => true]]) . '</div>'
            . '<p class="aktionen">' . knopf('Befehl kopieren', 'klein', ['typ' => 'button', 'attr' => ['data-kopieren' => 'cron-kommando']]) . '<span class="meta klein" role="status" data-kopiert="cron-kommando"></span></p>'
            . '<p class="unterkopf abstand-oben-klein">Ausweichweg: Aufruf einer URL</p>'
            . '<p class="meta klein">Nur, wenn der Hoster keine Befehle erlaubt. Der Token steht dann in der URL und landet in Zugriffslogs; das Anzeigen wird protokolliert.</p>'
            . feld('cron-url', 'URL', ['wert' => $anl['url'], 'attr' => ['class' => 'mono', 'readonly' => true]]);
        if ($mitToken) {
            $h .= '<p class="aktionen">' . knopf('URL kopieren', 'zweit klein', ['typ' => 'button', 'attr' => ['data-kopieren' => 'cron-url']]) . '<span class="meta klein" role="status" data-kopiert="cron-url"></span></p>';
        } else {
            $h .= aktion_knopf('/team/status#zeile-cron', 'token_zeigen', [], 'URL mit Token anzeigen', 'zweit klein', ['form_klasse' => 'aktionen']);
        }
    }
    if ($z['id'] === 'mail' && ($n = mail_erneut_zahl()) > 0) {
        $h .= '<div class="aktionen abstand-oben-klein">' . bestaetigung_html('Erneut senden', ($n === 1 ? 'Eine fehlgeschlagene Mail geht' : $n . ' fehlgeschlagene Mails gehen')
            . ' noch einmal raus. Links und Codes darin können inzwischen abgelaufen sein. Mails, die vielleicht schon angekommen sind, bleiben liegen.', 'Ja, senden', ['aktion' => 'mail_erneut'],
            ['ziel' => '/team/status', 'art' => 'bestaetigen', 'titel' => 'Mails erneut senden?', 'knopfklasse' => 'klein']) . '</div>';
    }
    if ($z['id'] === 'fehlerlog') {
        if ($logZeilen !== null) {
            $h .= '<p class="unterkopf abstand-oben-klein">Letzte ' . BETRIEB_LOG_ZEILEN . ' Zeilen</p>'
                . ($logZeilen === [] ? leer_hinweis('Das Fehlerprotokoll ist leer.') : '<pre class="status-log">' . e(implode("\n", $logZeilen)) . '</pre>');
        }
        $h .= '<div class="aktionen abstand-oben-klein">';
        if ($logZeilen === null) {
            $h .= aktion_knopf('/team/status#zeile-fehlerlog', 'log_zeigen', [], 'Letzte ' . BETRIEB_LOG_ZEILEN . ' Zeilen anzeigen');
        }
        $h .= bestaetigung_html('Leeren', 'Alle Einträge im Fehlerprotokoll werden gelöscht. Vorher ansehen, falls etwas zu klären ist.', 'Ja, leeren', ['aktion' => 'log_leeren'],
            ['ziel' => '/team/status', 'titel' => 'Fehlerprotokoll leeren?', 'knopfklasse' => 'gefahr klein']) . '</div>';
    }
    return $h;
};

/** Eine Ampel-Zeile; Details aufklappbar (nur, wenn es welche gibt), offen nach einer Aktion in dieser Zeile. */
$zeile = function (array $z) use ($zusatz, $mitToken, $logZeilen): string {
    $offen = ($z['id'] === 'cron' && $mitToken) || ($z['id'] === 'fehlerlog' && $logZeilen !== null);
    $det = '';
    foreach ($z['details'] as $d) {
        $det .= '<div><dt>' . e((string)$d[0]) . '</dt><dd>' . e((string)$d[1]) . '</dd></div>';
    }
    $innen = ($det !== '' ? '<dl class="liste-def">' . $det . '</dl>' : '') . $zusatz($z);
    return '<div id="zeile-' . e($z['id']) . '"><dt>' . e($z['titel']) . '</dt><dd>' . chip(BETRIEB_AMPEL_CHIP[$z['ampel']], BETRIEB_AMPEL[$z['ampel']]) . ' ' . e($z['text'])
        . ($z['link'] !== null ? ' <a href="' . e($z['link']) . '">Technik</a>' : '')
        . ($innen !== '' ? '<details class="tabelle-details"' . ($offen ? ' open' : '') . '><summary>' . ($z['id'] === 'cron' ? 'Details und Einrichtung' : 'Details') . '</summary>' . $innen . '</details>' : '')
        . '</dd></div>';
};

team_seite_kopf($konto, 'Status', '/team/status', ['skripte' => ['status.js']]);
?>
<p class="aktionen"><span class="meta klein mono">Stand <?= e(jetzt_text()) ?></span> <?= knopf_link('/team/status', 'Jetzt prüfen', 'zweit klein') ?></p>

<?php if ($offen === []): ?>
<?= meldung_html('Alles in Ordnung, Stand ' . jetzt_text() . '.', 'ok') ?>
<?php else: ?>
<?= kasten_auf() ?>
    <h2 class="zwischen"><?= count($offen) ?> <?= count($offen) === 1 ? 'Punkt braucht' : 'Punkte brauchen' ?> Aufmerksamkeit</h2>
    <dl class="liste-def"><?= implode('', array_map($zeile, $offen)) ?></dl>
<?= kasten_zu() ?>
<?php endif; ?>

<?php if ($gruen !== []): ?>
<?= kasten_auf('', ['klasse' => 'abstand-oben']) ?>
    <h2 class="zwischen">In Ordnung</h2>
    <dl class="liste-def"><?= implode('', array_map($zeile, $gruen)) ?></dl>
<?= kasten_zu() ?>
<?php endif; ?>
<p class="meta klein">Dieselben Ampeln liefert <span class="mono">/health</span> als JSON für ein Monitoring (mit health_token aus der config.php, siehe Betriebsanleitung).</p>
<?php
team_seite_fuss();
