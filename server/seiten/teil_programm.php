<?php
declare(strict_types=1);

/*
 * Programm-Anzeige (AP-3 Schritt 3, E-39, E-40), gegliedert in Kapitel mit
 * farbigem Band (E-106): Vorträge, je Workshop-Block eines, offene Stationen.
 * Darin Listen nach Uhrzeit; Workshop-Blöcke als Zeitraster auf dem Desktop
 * (assets/programm.js setzt die Positionen) und als Liste auf dem Handy;
 * Vortragsblöcke (E-94) als Fläche mit den Vorträgen untereinander; Popups
 * (<dialog>) für Vorträge, Fallbesprechungen, Workshops und Stationen. Namen
 * der Dozierenden tragen eine Infoplakette (E-110, programm_person_html()).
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
$zahlen = va_abgeschlossen() ? [] : anm_termin_zahlen(); // alle Termine in einer Abfrage (AP-30, C-4)
$zahl = fn(array $t, string $was): int => (int)$t['id'] > 0 ? $zahlen[(int)$t['id']][$was] ?? 0 : 0; // neue Termine im Arbeitsstand haben noch keine Nummer
$frei = fn(array $t): int => max(0, $t['plaetze'] - $zahl($t, 'belegt') - $zahl($t, 'warte_bereit')); // Wartende gehen vor (E-98 (1))
$chipFrei = function (array $t) use ($frei, $zahl): string {
    if (va_abgeschlossen()) {
        return ''; // Rückblick (E-58): keine Plätze mehr
    }
    $f = $frei($t);
    if ($f > 0) {
        return chip('ok', $f . ' frei');
    }
    $w = $zahl($t, 'warte');
    return chip('wl', 'voll, ' . ($w > 0 ? $w . ' warten' : 'Warteliste'));
};
// Blöcke und Pausen zeigen hier kein Kürzel, auch wenn eins eingetragen ist
$format = fn(array $p): string => in_array($p['typ'], ['block', 'vblock', 'pause'], true) ? '' : programm_kuerzel_html($p);
$hatPopup = fn(array $p) => in_array($p['typ'], ['vortrag', 'fall', 'workshop'], true) || ($p['typ'] === 'station' && $p['beschreibung'] !== '');
$ausloeser = fn(array $p, string $inhalt, string $klasse = 'pp-link') => $hatPopup($p)
    ? '<button type="button" class="' . $klasse . '" aria-haspopup="dialog" data-dialog="pp-' . $p['id'] . '">' . $inhalt . '</button>'
    : $inhalt;
$namen = fn(array $p) => implode(', ', array_column($p['dozenten'], 'name'));
// Namen untereinander, jeder mit Infoplakette (E-110)
$auftritte = dozent_auftritte($punkte);
$personen = fn(array $dozenten, array $p): string => implode('', array_map(fn($d) => programm_person_html($d, $auftritte[(int)$d['id']] ?? [], (int)$p['id']), $dozenten));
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
// Notiz vom Team klein in der Liste (E-102); lange Notizen kürzt das CSS auf eine Zeile, ganz stehen sie im Popup
$notiz = fn(array $p): string => $p['notiz'] !== '' ? '<span class="notiz">' . e($p['notiz']) . '</span>' : '';
// Schild am eigenen Termin: Dein Platz, Platzangebot, Warteliste
$schild = function (array $t) use ($meine): string {
    $pl = $meine[(int)$t['id']] ?? null;
    if ($pl === null) {
        return '';
    }
    return match ($pl['status']) {
        'fest' => '<span class="schild">Dein Platz</span>',
        'angebot' => '<span class="schild" title="annehmen bis ' . e(datum_zeit_text($pl['angebot_bis'])) . '">Platzangebot</span>',
        default => '<span class="schild">Warteliste ' . anm_position($pl)[0] . '</span>',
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
// Titel mit Pfeil; das letzte Wort hält ihn fest, damit er nicht allein in einer Zeile steht
$mitPfeil = function (string $titel): string {
    $pfeil = ' <span class="sr">Infos</span>' . icon('keyboard_arrow_right', 24);
    preg_match('/^(.*\s)?(\S+)$/us', trim($titel), $m);
    return $m === [] || mb_strlen($m[2]) > 20 ? e($titel) . $pfeil : e($m[1]) . '<span class="mit-pfeil">' . e($m[2]) . $pfeil . '</span>';
};

// Eine Zeile (Vortrag, Fall, Pause, Station); im Vortragsblock (E-94) mit h5 unter dessen Titel. Was das Band schon sagt, entfällt
$punktZeile = function (array $p, array $kap, string $h = 'h4') use ($mitPfeil, $format, $hatPopup, $ausloeser, $personen): string {
    $unten = [$p['typ'] === 'fall' ? PROGRAMM_TYPEN['fall']['name'] : '', $p['typ'] === 'pause' || $p['ort'] !== $kap['ort'] ? $p['ort'] : ''];
    return '    <li class="pp' . ($p['typ'] === 'pause' ? ' pause' : '') . '">
        <div class="zeit">' . e($p['beginn']) . '<small>bis ' . e($p['ende']) . '</small></div>
        <div>
            <div class="titelzeile"><' . $h . '>' . ($hatPopup($p) ? $ausloeser($p, $format($p) . ' ' . $mitPfeil($p['titel'])) : $format($p) . ' ' . e($p['titel'])) . '</' . $h . '></div>'
        . ($p['untertitel'] !== '' ? '<p>' . e($p['untertitel']) . '</p>' : '') . '
        </div>
        <div class="pp-wer">' . $personen($p['dozenten'], $p) . e(implode(' · ', array_filter($unten))) . '</div>
    </li>';
};

if ($gliederung === []): ?>
<p class="hinweis-leer">Das Programm erscheint hier, sobald es veröffentlicht ist.</p>
<?php return; endif; ?>
<div class="kapitel-liste">
<?php foreach (programm_kapitel($gliederung) as $kap):
    $block = $kap['eintraege'][0]['punkt']['typ'] === 'block' ? $kap['eintraege'][0] : null;
    if (isset($anzeige['nur'])) {
        $kap['ort'] = ''; // ohne Band steht der Ort in der Zeile
    } ?>
<div class="kapitel <?= e($kap['art']) ?><?= $block !== null ? ' wsblock' : '' ?>">
    <?php if ($kap['art'] !== 'pause' && ($block !== null || !isset($anzeige['nur']))): ?>
    <div class="kapitel-kopf">
        <h3><?= e($kap['titel']) ?></h3><?php if ($kap['zeile'] !== ''): ?><p><?= e($kap['zeile']) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($block !== null): $g = $block; $p = $g['punkt']; ?>
        <div class="ws-inhalt">
            <?php if ($g['kinder'] === []): ?><p class="meta klein"><?= $p['beginn'] !== '' ? e($p['beginn'] . ' bis ' . $p['ende']) . ' · ' : '' ?>Termine folgen.</p><?php else: ?>
            <ul class="ws-mobil">
            <?php foreach ($g['kinder'] as $k):
                $kp = $k['punkt'];
                if ($k['art'] === 'punkt' && $kp['typ'] !== 'station'): ?>
                <li class="im-block"><span class="mono"><?= e($kp['beginn']) ?><br><small>bis <?= e($kp['ende']) ?></small></span><div><?= $ausloeser($kp, $format($kp) . ' ' . e($kp['titel']), 'ws-link') ?><?= $personen($kp['dozenten'], $kp) ?><?= $kp['ort'] !== '' ? '<small>' . e($kp['ort']) . '</small>' : '' ?></div></li>
                <?php elseif ($k['art'] === 'punkt'): ?>
                <li class="offen"><span class="mono"><?= e($kp['beginn']) ?><br><small>bis <?= e($kp['ende']) ?></small></span><span><?= $ausloeser($kp, e($kp['titel']), 'ws-link') ?><?= $kp['ort'] !== '' ? '<br><small>' . e($kp['ort']) . '</small>' : '' ?></span><?php if ($kap['art'] !== 'station'): ?><span class="ws-stand">offen, ohne Anmeldung</span><?php endif; ?></li>
                <?php else: $t = $k['termin']; $f = $frei($t); $sch = $schild($t); ?>
                <li><button type="button" class="ws-zeile<?= $f > 0 || va_abgeschlossen() ? '' : ' voll' ?><?= $sch !== '' ? ' meins' : '' ?>" aria-haspopup="dialog" data-dialog="pp-<?= $kp['id'] ?>"><span class="mono"><?= e($t['beginn']) ?><br><small><?= $dauer($t['beginn'], $t['ende']) ?> min</small></span><span><?= $format($kp) ?> <?= e($kp['titel']) ?><?= $notiz($kp) ?></span><span class="ws-stand"><?= $sch !== '' ? $sch : (va_abgeschlossen() ? '' : ($f > 0 ? $f . ' frei' : 'voll, Warteliste')) ?></span></button></li>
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
                    <div class="gz"><span></span><div class="gs skala"></div></div>
                    <?php foreach ($zeilen as $z): $zp = $z['punkt'];
                        $du = $duZeile(array_map(fn($k) => $k['termin'], array_filter($z['balken'], fn($k) => $k['art'] !== 'punkt'))); ?>
                    <div class="gz">
                        <?= $ausloeser($zp, '<span class="gl-titel">' . ($zp['typ'] === 'station' ? '' : $format($zp) . ' ') . e($zp['titel']) . '</span>' . $notiz($zp) . $du, 'gl') ?>
                        <div class="gs">
                        <?php foreach ($z['balken'] as $k):
                            if ($k['art'] === 'punkt' && $zp['typ'] !== 'station'): ?>
                            <button type="button" class="gb vt" aria-haspopup="dialog" data-dialog="pp-<?= $zp['id'] ?>" data-von="<?= minuten($zp['beginn']) ?>" data-bis="<?= minuten($zp['ende']) ?>" title="<?= e(trim($zp['kuerzel'] . ' ' . $zp['beginn'] . '–' . $zp['ende'])) ?>"><b><?= e($zp['beginn']) ?></b> <?= e($namen($zp) !== '' ? $namen($zp) : PROGRAMM_TYPEN[$zp['typ']]['name']) ?></button>
                            <?php elseif ($k['art'] === 'punkt'): ?>
                            <span class="gb offen" data-von="<?= minuten($zp['beginn']) ?>" data-bis="<?= minuten($zp['ende']) ?>"><b><?= e($zp['beginn']) ?></b> <span class="gb-stand"><?= e(implode(' · ', array_filter(['bis ' . $zp['ende'], $kap['art'] === 'station' ? '' : 'offen, ohne Anmeldung', $zp['ort']]))) ?></span></span>
                            <?php else: $t = $k['termin']; $f = $frei($t); ?>
                            <?php $sch = $schild($t); ?>
                            <button type="button" class="gb termin<?= $f > 0 || va_abgeschlossen() ? '' : ' voll' ?><?= $sch !== '' ? ' meins' : '' ?>" aria-haspopup="dialog" data-dialog="pp-<?= $zp['id'] ?>" data-von="<?= minuten($t['beginn']) ?>" data-bis="<?= minuten($t['ende']) ?>" title="<?= e($zp['kuerzel'] . ' ' . $t['beginn'] . '–' . $t['ende']) ?>"><b><?= e($t['beginn']) ?></b> <?= $sch !== '' ? $sch : (va_abgeschlossen() ? '' : '<span class="gb-stand">' . ($f > 0 ? $f . ' frei' : 'voll, Warteliste') . '</span>') ?></button>
                            <?php endif;
                        endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
    <ol class="programm">
    <?php foreach ($kap['eintraege'] as $g):
        $p = $g['punkt'];
        if ($p['typ'] === 'vblock'): ?>
    <li class="pp vortragsblock">
        <h4><?= e($p['titel']) ?></h4><?php if ($p['untertitel'] !== ''): ?><p><?= e($p['untertitel']) ?></p><?php endif; ?>
        <?php if ($g['kinder'] === []): ?><p class="meta klein">Vorträge folgen.</p><?php else: ?>
        <ol class="vb-liste">
        <?php foreach ($g['kinder'] as $k): ?>
<?= $punktZeile($k['punkt'], $kap, 'h5') ?>

        <?php endforeach; ?>
        </ol>
        <?php endif; ?>
    </li>
        <?php elseif ($g['art'] === 'termin'): $t = $g['termin']; ?>
    <li class="pp">
        <div class="zeit"><?= e($t['beginn']) ?><small>bis <?= e($t['ende']) ?></small></div>
        <div>
            <div class="titelzeile"><h4><?= $ausloeser($p, $format($p) . ' ' . $mitPfeil($p['titel'])) ?></h4></div>
            <?php if ($p['untertitel'] !== ''): ?><p><?= e($p['untertitel']) ?></p><?php endif; ?>
            <?= $notiz($p) ?>
            <p><?= $chipFrei($t) ?> <?= $schild($t) ?></p>
        </div>
        <div class="pp-wer"><?= $personen($t['dozenten'] ?? $p['dozenten'], $p) . e($p['ort']) ?></div>
    </li>
        <?php elseif ($p['typ'] !== 'workshop'): ?>
<?= $punktZeile($p, $kap) ?>

        <?php endif;
    endforeach; ?>
    </ol>
    <?php endif; ?>
</div>
<?php endforeach; ?>
</div>

<?php if ($meine !== []): ?>
<p class="meta klein du-hinweis">Hervorgehoben sind deine Termine: Dein Platz, Platzangebot oder Warteliste. Nur für dich sichtbar. <a href="/deine-anmeldung">Meine Anmeldung</a></p>
<?php endif; ?>
<?php foreach (programm_sortieren($punkte) as $p): if (!$hatPopup($p)) continue;
    // Vorschau (AP-25): nur das Popup des bearbeiteten Punkts, aufgeklappt im Fluss der Seite
    $statisch = isset($anzeige['popup_offen']);
    if ($statisch && $p['id'] !== (int)$anzeige['popup_offen']) continue; ?>
<?php if ($statisch): ?><p class="kicker vorschau-popup-titel">Popup nach Klick</p><?php endif; ?>
<dialog class="popup<?= $statisch ? ' popup-statisch' : '' ?>"<?= $statisch ? ' open' : '' ?> id="pp-<?= $p['id'] ?>" aria-labelledby="pp-<?= $p['id'] ?>-titel">
    <div class="popup-innen">
        <div class="popup-kopf">
            <div>
                <p class="kicker"><?= e(PROGRAMM_TYPEN[$p['typ']]['name']) ?> <?= $p['typ'] === 'station' ? '' : e($p['kuerzel']) ?><?= $p['ort'] !== '' ? ' · ' . e($p['ort']) : '' ?></p>
                <h2 class="titel" id="pp-<?= $p['id'] ?>-titel"><?= e($p['titel']) ?></h2>
            </div>
            <?= knopf('Schließen', 'zweit', ['typ' => 'button', 'attr' => ['data-schliessen' => true]]) ?>
        </div>
        <?php if ($p['typ'] !== 'workshop' && $p['beginn'] !== ''): ?><p class="mono"><?= e($p['beginn'] . '–' . $p['ende']) ?> · <?= $dauer($p['beginn'], $p['ende']) ?> min</p><?php endif; ?>
        <div class="popup-text<?= $p['notiz'] !== '' ? ' mit-zettel' : '' ?>">
            <div>
                <?php if ($p['untertitel'] !== ''): ?><p class="unter-fett"><?= e($p['untertitel']) ?></p><?php endif; ?>
                <?= editor_html($p['beschreibung']) ?>
                <?php if ($p['typ'] === 'workshop' && $p['bring'] !== ''): ?><p><strong>Bring:</strong> <?= e($p['bring']) ?></p><?php endif; ?>
            </div>
            <?php if ($p['notiz'] !== ''): ?><div class="zettel"><p class="zettel-kopf">Notiz vom Team</p><p><?= e($p['notiz']) ?></p></div><?php endif; ?>
        </div>
        <?php if ($p['typ'] === 'workshop'): ?>
            <p class="unterkopf">Termine</p>
            <div class="pt-liste">
            <?php foreach ($p['termine'] as $t): ?>
                <div class="pt-zeile"><span class="mono"><?= e($t['beginn'] . '–' . $t['ende']) ?> </span> <div class="klein"><?= $dauer($t['beginn'], $t['ende']) ?> min · <?= (int)$t['plaetze'] ?> Plätze<?= isset($t['dozenten']) ? ' · mit ' . $personen($t['dozenten'], $p) : '' ?></div> <?= $chipFrei($t) ?></div>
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
        <?php if ($p['typ'] === 'workshop' && anm_zeitraum() === 'offen'): ?><div class="aktionen"><?= knopf_link('/anmelden#workshops', 'Zur Anmeldung', 'haupt') ?></div><?php endif; ?>
    </div>
</dialog>
<?php endforeach;
