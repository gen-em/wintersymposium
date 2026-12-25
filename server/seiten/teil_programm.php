<?php
declare(strict_types=1);

/*
 * Programm-Anzeige (AP-3 Schritt 3, E-39, E-40) nach den Mockups: Liste nach
 * Uhrzeit; Workshop-Blöcke als Zeitraster auf dem Desktop (assets/programm.js
 * setzt die Positionen) und als Liste auf dem Handy; Vortragsblöcke (E-94) als
 * Kasten mit den Vorträgen untereinander; Popups (<dialog>) für
 * Vorträge, Fallbesprechungen, Workshops und Stationen.
 *
 * Vorlage von programm_html() (V-27): sieht nur deren Parameter $punkte
 * (veröffentlichter Stand oder, in der Vorschau, der Arbeitsstand).
 */

$gliederung = programm_gliederung($punkte);
// Vorschau beim Bearbeiten (AP-25): nur die Zeile bzw. den Block mit dem Punkt
$anzeige ??= [];
if (isset($anzeige['nur'])) {
    $nur = (int)$anzeige['nur'];
    $gliederung = array_values(array_filter($gliederung, fn($g) => $g['punkt']['id'] === $nur
        || array_filter($g['kinder'] ?? [], fn($k) => $k['punkt']['id'] === $nur) !== []));
}
$anmeldungAb = va('anmeldung_start');
$anmeldungHinweis = va_anmeldung_vor_start() ? 'Anmelden kannst du dich ab ' . datum_text($anmeldungAb) . '.' : '';

$dauer = fn(string $von, string $bis) => minuten($bis) - minuten($von);
$frei = fn(array $t) => anm_frei_selbst((int)$t['id'], null, max(0, $t['plaetze'] - termin_belegt((int)$t['id']))); // Wartende gehen vor (E-98 (1))
$chipFrei = function (array $t) use ($frei): string {
    if (va_abgeschlossen()) {
        return ''; // Rückblick (E-58): keine Plätze mehr
    }
    $f = $frei($t);
    if ($f > 0) {
        return chip('ok', $f . ' frei');
    }
    $w = anm_wartend((int)$t['id']);
    return chip('wl', 'voll · ' . ($w > 0 ? $w . ' warten' : 'Warteliste'));
};
$format = function (array $p): string {
    $typ = PROGRAMM_TYPEN[$p['typ']];
    if ($p['typ'] === 'station') {
        return '<span class="format offen">OFFEN</span>';
    }
    if ($p['kuerzel'] === '' || $typ['kurz'] === '') {
        return '';
    }
    return '<span class="format' . ($typ['farbe'] === 'rot' ? ' rot' : '') . '">' . e($p['kuerzel']) . '</span>';
};
$hatPopup = fn(array $p) => in_array($p['typ'], ['vortrag', 'fall', 'workshop'], true) || ($p['typ'] === 'station' && $p['beschreibung'] !== '');
$ausloeser = fn(array $p, string $inhalt, string $klasse = 'pp-link') => $hatPopup($p)
    ? '<button type="button" class="' . $klasse . '" aria-haspopup="dialog" data-dialog="pp-' . $p['id'] . '">' . $inhalt . '</button>'
    : $inhalt;
$namen = fn(array $p) => implode(', ', array_column($p['dozenten'], 'name'));
// Eigene Plätze (O-41, Variante B): nur wer erkannt ist (eingeloggt oder per Link) und zu dieser Veranstaltung angemeldet ist
$meine = [];
$ich = session_status() === PHP_SESSION_ACTIVE && !va_abgeschlossen() ? anm_aktuell() : null;
if ($ich !== null && (int)($ich['veranstaltung_id'] ?? va_id()) === va_id()) {
    foreach (anm_plaetze((int)$ich['id']) as $pl) {
        if ((int)$pl['termin_id'] > 0) {
            $meine[(int)$pl['termin_id']] = $pl;
        }
    }
}
// Schild am eigenen Termin: grün Dein Platz, lila Platzangebot, gestrichelt Warteliste
$schild = function (array $t) use ($meine): string {
    $pl = $meine[(int)$t['id']] ?? null;
    if ($pl === null) {
        return '';
    }
    return match ($pl['status']) {
        'fest' => '<span class="schild sicher">Dein Platz</span>',
        'angebot' => '<span class="schild angebot" title="annehmen bis ' . e(datum_zeit_text($pl['angebot_bis'])) . '">Platzangebot</span>',
        default => '<span class="schild warte">Warteliste ' . anm_position($pl)[0] . '</span>',
    };
};
// Zeile unter dem Workshop-Titel: „Du: 19:30 Dein Platz · 20:30 Platzangebot bis …“
$duZeile = function (array $termine) use ($meine): string {
    $teile = [];
    foreach ($termine as $t) {
        $pl = $meine[(int)$t['id']] ?? null;
        if ($pl !== null) {
            $teile[] = $t['beginn'] . ' ' . match ($pl['status']) {
                'fest' => 'Dein Platz',
                'angebot' => 'Platzangebot bis ' . datum_zeit_text($pl['angebot_bis']),
                default => 'Warteliste, Platz ' . anm_position($pl)[0],
            };
        }
    }
    return $teile === [] ? '' : '<span class="du-zeile">Du: ' . e(implode(' · ', $teile)) . '</span>';
};
// Abweichende Dozierende eines Termins (Rückmeldung 2026-10-30), sonst die des Workshops
$terminNamen = fn(array $p, array $t) => isset($t['dozenten']) ? implode(', ', array_column($t['dozenten'], 'name')) : $namen($p);

// Eine Zeile (Vortrag, Fall, Pause, Station); im Vortragsblock (E-94) mit h4 unter dessen Titel
$punktZeile = function (array $p, string $h = 'h3') use ($format, $hatPopup, $ausloeser, $namen): string {
    $meta = array_filter([$namen($p), $p['typ'] === 'station' ? 'ohne Anmeldung' : '', $p['ort']]);
    return '    <li class="pp' . ($p['typ'] === 'pause' ? ' pause' : '') . '">
        <div class="zeit">' . e($p['beginn']) . '<small>' . e($p['ende']) . '</small></div>
        <div>
            <div class="titelzeile">' . $format($p) . '<' . $h . '>' . ($hatPopup($p) ? $ausloeser($p, e($p['titel']) . ' <span class="pp-mehr">Infos</span>') : e($p['titel'])) . '</' . $h . '></div>'
        . ($p['untertitel'] !== '' ? '<p>' . e($p['untertitel']) . '</p>' : '')
        . ($meta !== [] ? '<p class="meta klein">' . e(implode(' · ', $meta)) . '</p>' : '') . '
        </div>
    </li>';
};

if ($gliederung === []): ?>
<?= kasten_auf() ?><p class="hinweis-leer">Das Programm erscheint hier, sobald es veröffentlicht ist.</p><?= kasten_zu() ?>
<?php return; endif; ?>
<ol class="programm">
<?php foreach ($gliederung as $g):
    $p = $g['punkt'];
    if ($p['typ'] === 'vblock'): ?>
    <li class="pp wsblock">
        <div class="zeit"><?= e($p['beginn']) ?><small><?= e($p['ende']) ?></small></div>
        <div>
            <div class="titelzeile"><h3><?= e($p['titel']) ?></h3></div>
            <?php if ($p['untertitel'] !== ''): ?><p><?= e($p['untertitel']) ?></p><?php endif; ?>
            <?php if ($g['kinder'] === []): ?><p class="meta klein">Vorträge folgen.</p><?php else: ?>
            <ol class="vb-liste">
            <?php foreach ($g['kinder'] as $k): ?>
<?= $punktZeile($k['punkt'], 'h4') ?>

            <?php endforeach; ?>
            </ol>
            <?php endif; ?>
        </div>
    </li>
    <?php elseif ($g['art'] === 'block'): ?>
    <li class="pp wsblock">
        <div class="zeit"><?= e($p['beginn']) ?><small><?= e($p['ende']) ?></small></div>
        <div>
            <div class="titelzeile"><h3><?= e($p['titel']) ?></h3></div>
            <?php if ($g['kinder'] === []): ?><p class="meta klein">Termine folgen.</p><?php else: ?>
            <ul class="ws-mobil">
            <?php foreach ($g['kinder'] as $k):
                $kp = $k['punkt'];
                if ($k['art'] === 'punkt' && $kp['typ'] !== 'station'): ?>
                <li class="im-block <?= $kp['typ'] === 'fall' ? 'fb' : 'vt' ?>"><span class="mono"><?= e($kp['beginn'] . '–' . $kp['ende']) ?></span><span><?= $format($kp) ?> <?= $ausloeser($kp, e($kp['titel']), 'ws-link') ?><?php if ($namen($kp) !== '' || $kp['ort'] !== ''): ?><br><span class="meta klein"><?= e(implode(' · ', array_filter([$namen($kp), $kp['ort']]))) ?></span><?php endif; ?></span></li>
                <?php elseif ($k['art'] === 'punkt'): ?>
                <li class="offen"><span class="mono"><?= e($kp['beginn'] . '–' . $kp['ende']) ?></span><span><?= $format($kp) ?> <?= $ausloeser($kp, e($kp['titel']), 'ws-link') ?><br><span class="meta klein">ohne Anmeldung<?= $kp['ort'] !== '' ? ' · ' . e($kp['ort']) : '' ?></span></span></li>
                <?php else: $t = $k['termin']; ?>
                <li><button type="button" class="ws-zeile<?= isset($meine[(int)$t['id']]) ? ' meins' : '' ?>" aria-haspopup="dialog" data-dialog="pp-<?= $kp['id'] ?>"><span class="mono"><?= e($t['beginn'] . '–' . $t['ende']) ?><br><small><?= $dauer($t['beginn'], $t['ende']) ?> min</small></span><span><?= $format($kp) ?> <?= e($kp['titel']) ?><br><?= $chipFrei($t) ?> <?= $schild($t) ?></span><span class="pfeil" aria-hidden="true">›</span></button></li>
                <?php endif;
            endforeach; ?>
            </ul>
            <?php
            // Zeitraster: eine Zeile je Workshop bzw. Station
            $zeilen = [];
            foreach ($g['kinder'] as $k) {
                $zeilen[$k['punkt']['id']]['punkt'] = $k['punkt'];
                $zeilen[$k['punkt']['id']]['balken'][] = $k;
            }
            ?>
            <div class="gantt-wrap" data-von="<?= minuten($p['beginn']) ?>" data-bis="<?= minuten($p['ende']) ?>" hidden>
                <div class="gantt">
                    <div class="gz kopf"><span></span><div class="gs skala"></div></div>
                    <?php foreach ($zeilen as $z): $zp = $z['punkt'];
                        $du = $duZeile(array_map(fn($k) => $k['termin'], array_filter($z['balken'], fn($k) => $k['art'] !== 'punkt'))); ?>
                    <div class="gz<?= $du !== '' ? ' meins' : '' ?>">
                        <?= $ausloeser($zp, '<span class="gl-titel">' . $format($zp) . ' ' . e($zp['titel']) . '</span>' . $du, 'gl') ?>
                        <div class="gs">
                        <?php foreach ($z['balken'] as $k):
                            if ($k['art'] === 'punkt' && $zp['typ'] !== 'station'): ?>
                            <button type="button" class="gb <?= $zp['typ'] === 'fall' ? 'fb' : 'vt' ?>" aria-haspopup="dialog" data-dialog="pp-<?= $zp['id'] ?>" data-von="<?= minuten($zp['beginn']) ?>" data-bis="<?= minuten($zp['ende']) ?>" title="<?= e(trim($zp['kuerzel'] . ' ' . $zp['beginn'] . '–' . $zp['ende'])) ?>"><b><?= e($zp['beginn']) ?></b> <?= e($namen($zp) !== '' ? $namen($zp) : PROGRAMM_TYPEN[$zp['typ']]['name']) ?></button>
                            <?php elseif ($k['art'] === 'punkt'): ?>
                            <span class="gb offen" data-von="<?= minuten($zp['beginn']) ?>" data-bis="<?= minuten($zp['ende']) ?>"><b><?= e($zp['beginn'] . '–' . $zp['ende']) ?></b> ohne Anmeldung<?= $zp['ort'] !== '' ? ' · ' . e($zp['ort']) : '' ?></span>
                            <?php else: $t = $k['termin']; $f = $frei($t); ?>
                            <?php $sch = $schild($t); ?>
                            <button type="button" class="gb <?= $f > 0 ? 'frei' : 'voll' ?><?= $sch !== '' ? ' meins' : '' ?>" aria-haspopup="dialog" data-dialog="pp-<?= $zp['id'] ?>" data-von="<?= minuten($t['beginn']) ?>" data-bis="<?= minuten($t['ende']) ?>" title="<?= e($zp['kuerzel'] . ' ' . $t['beginn'] . '–' . $t['ende']) ?>"><b><?= e($t['beginn']) ?></b> <?= $sch !== '' ? '' : (va_abgeschlossen() ? '' : ($f > 0 ? $f . ' frei' : 'voll')) ?><?= $sch ?></button>
                            <?php endif;
                        endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </li>
    <?php elseif ($g['art'] === 'termin'): $t = $g['termin']; ?>
    <li class="pp">
        <div class="zeit"><?= e($t['beginn']) ?><small><?= e($t['ende']) ?></small></div>
        <div>
            <div class="titelzeile"><?= $format($p) ?><h3><?= $ausloeser($p, e($p['titel']) . ' <span class="pp-mehr">Infos</span>') ?></h3></div>
            <?php if ($p['untertitel'] !== ''): ?><p><?= e($p['untertitel']) ?></p><?php endif; ?>
            <p class="meta klein"><?= e(implode(' · ', array_filter([$terminNamen($p, $t), $p['ort']]))) ?> <?= $chipFrei($t) ?> <?= $schild($t) ?></p>
        </div>
    </li>
    <?php elseif ($p['typ'] !== 'workshop'): ?>
<?= $punktZeile($p) ?>
    <?php endif;
endforeach; ?>
</ol>

<?php if ($meine !== []): ?>
<p class="meta klein du-hinweis">Weißer Rahmen und Schild = deine Termine: grün Dein Platz, lila Platzangebot, gestrichelt Warteliste. Nur für dich sichtbar. <a href="/deine-anmeldung">Meine Anmeldung</a></p>
<?php endif; ?>
<?php foreach (programm_sortieren($punkte) as $p): if (!$hatPopup($p)) continue;
    $rot = PROGRAMM_TYPEN[$p['typ']]['farbe'] === 'rot';
    // Vorschau (AP-25): nur das Popup des bearbeiteten Punkts, aufgeklappt im Fluss der Seite
    $statisch = isset($anzeige['popup_offen']);
    if ($statisch && $p['id'] !== (int)$anzeige['popup_offen']) continue; ?>
<?php if ($statisch): ?><p class="kicker vorschau-popup-titel">Popup nach Klick</p><?php endif; ?>
<dialog class="popup<?= $statisch ? ' popup-statisch' : '' ?>"<?= $statisch ? ' open' : '' ?> id="pp-<?= $p['id'] ?>" aria-labelledby="pp-<?= $p['id'] ?>-titel">
    <div class="popup-innen<?= $rot ? ' rot' : '' ?>">
        <button type="button" class="popup-zu" aria-label="Schließen" data-schliessen>✕</button>
        <p class="kicker"><?= $format($p) ?> &nbsp;<?= e(PROGRAMM_TYPEN[$p['typ']]['name']) ?><?= $p['ort'] !== '' ? ' · ' . e($p['ort']) : '' ?></p>
        <h2 class="titel" id="pp-<?= $p['id'] ?>-titel"><?= e($p['titel']) ?></h2>
        <?php if ($p['typ'] !== 'workshop' && $p['beginn'] !== ''): ?><p class="mono"><?= e($p['beginn'] . '–' . $p['ende']) ?> · <?= $dauer($p['beginn'], $p['ende']) ?> min</p><?php endif; ?>
        <?php if ($p['untertitel'] !== ''): ?><p class="unter-fett"><?= e($p['untertitel']) ?></p><?php endif; ?>
        <?= editor_html($p['beschreibung']) ?>
        <?php if ($p['typ'] === 'workshop'): ?>
            <?php if ($p['bring'] !== ''): ?><p><strong>Bring:</strong> <?= e($p['bring']) ?></p><?php endif; ?>
            <?php if ($p['notiz'] !== ''): ?><div class="zettel"><p class="zettel-kopf">Notiz vom Team</p><p><?= e($p['notiz']) ?></p></div><?php endif; ?>
            <p class="unterkopf">Termine</p>
            <div class="pt-liste">
            <?php foreach ($p['termine'] as $t): ?>
                <div class="pt-zeile"><span class="mono"><?= e($t['beginn'] . '–' . $t['ende']) ?> · <?= $dauer($t['beginn'], $t['ende']) ?> min</span> <?= $chipFrei($t) ?> <span class="meta klein"><?= (int)$t['plaetze'] ?> Plätze<?= isset($t['dozenten']) ? ' · mit ' . e($terminNamen($p, $t)) : '' ?></span></div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($p['dozenten'] !== []): ?>
            <div><p class="unterkopf"><?= $p['typ'] === 'workshop' ? 'Leitung' : 'Dozierende' ?></p>
            <?php foreach ($p['dozenten'] as $d): ?>
                <?= programm_dozent_html($d) ?>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (in_array($p['typ'], ['vortrag', 'fall'], true)): ?><p class="meta klein">Vorträge und Fallbesprechungen brauchen keine eigene Anmeldung – sie gehören zur Anmeldung zum Symposium.</p><?php endif; ?>
        <?php if ($p['typ'] === 'station'): ?><p class="meta klein">Offene Station: ohne Anmeldung, komm einfach vorbei.</p><?php endif; ?>
        <?php if ($p['typ'] === 'workshop' && $anmeldungHinweis !== ''): ?><p class="meta klein"><?= e($anmeldungHinweis) ?></p><?php endif; ?>
        <?php if ($p['typ'] === 'workshop' && anm_zeitraum() === 'offen'): ?><div class="aktionen"><?= knopf_link('/anmelden#workshops', 'Zur Anmeldung', 'gruen') ?><?= knopf_link('/deine-anmeldung', 'Schon angemeldet?', 'zweit') ?></div><?php endif; ?>
    </div>
</dialog>
<?php endforeach;
