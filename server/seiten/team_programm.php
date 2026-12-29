<?php
declare(strict_types=1);

/*
 * Programm pflegen (AP-3 Schritt 3, E-39; seit AP-25, E-89, Variante A): der
 * Tagesplan nach Uhrzeit über die volle Breite – Zeit, Titel, Ort, Dozierende,
 * Plätze, Status – mit Zieh-Griffen; Bearbeiten und Neu in der Schublade rechts,
 * über den Umschalter im Kopf die Vorschau mit dem Code der Startseite
 * (/team/programm/punkt-vorschau). Neu: zuerst die Art wählen (AP-31, E-107).
 * Speichern ändert nur den Arbeitsstand; der rote Banner zeigt, was noch nicht
 * veröffentlicht ist. Ziehen schlägt eine Uhrzeit vor (assets/programm-team.js);
 * ohne Maus geht dasselbe über Beginn und Ende im Formular.
 */

$konto = team_tor();
team_schreibschutz('/team/programm'); // abgeschlossene Veranstaltung: nur lesen (E-58)
$ich = (int)$konto['id'];
$fehler = [];
$eingabe = null;
$pubFehler = [];

if (ist_post()) {
    $aktion = aktion();
    $id = post_zahl('id') ?: null;
    switch ($aktion) {
        case 'speichern':
            if ($id !== null && !programm_punkt_im_kontext($id)) {
                seite_meldung(404, 'Nicht gefunden', 'Diesen Programmpunkt gibt es nicht mehr.');
            }
            $r = programm_punkt_pruefen($_POST, $id);
            if ($r['fehler'] === []) {
                $id = programm_punkt_speichern($id, $r, $ich);
                fertig('ok', 'Gespeichert – noch nicht veröffentlicht. Die Startseite ändert sich erst mit „Jetzt veröffentlichen“.', '/team/programm?id=' . $id);
            }
            $fehler = $r['fehler'];
            $eingabe = $_POST;
            break;
        case 'loeschen':
            fertig_oder_fehler(programm_punkt_loeschen((int)$id, $ich), 'Gelöscht – auf der Startseite steht der Punkt, bis du veröffentlichst.', '/team/programm');
        case 'verschieben':
            $art = post_text('art') === 'termin' ? 'termin' : 'punkt';
            $pid = $art === 'termin' ? programm_punkt_von_termin(post_zahl('id')) : post_zahl('id');
            // In einen Block gezogen bzw. aus ihm heraus (Rückmeldung 2026-10-30): zuerst zuordnen,
            // damit ein Punkt im Block die Hauptspur nicht nach hinten schiebt
            if (post_text('block') !== '' && in_array(programm_typ($pid), PROGRAMM_IM_BLOCK, true)) {
                programm_zuordnen($pid, post_zahl('block') ?: null, $ich);
            }
            $neu = programm_verschieben($art, post_zahl('id'), post_text('beginn'), $ich, post_haken('nachruecken'), $nr);
            fertig($neu === null ? 'fehler' : 'hinweis', $neu === null ? 'Verschieben ging nicht.' : "Neue Uhrzeit vorgeschlagen: $neu – bitte prüfen." . ($nr > 0 ? ' ' . ($nr === 1 ? 'Ein Punkt rückt' : "$nr Punkte rücken") . ' dahinter nach hinten.' : '') . ' Gespeichert, noch nicht veröffentlicht.',
                // Nach dem Ziehen die Liste mit dem markierten Punkt, nicht die Schublade darüber (AP-25)
                '/team/programm' . ($pid > 0 ? '?markiert=' . $pid . '#pg-' . $pid : ''));
        case 'zuordnen':
            fertig_oder_fehler(programm_zuordnen(post_zahl('id'), post_zahl('block') ?: null, $ich), 'Zugeordnet – gespeichert, noch nicht veröffentlicht. Liegt ein Termin außerhalb der Blockzeit, steht unten ein Hinweis.', '/team/programm?markiert=' . post_zahl('id') . '#pg-' . post_zahl('id'));
        case 'veroeffentlichen':
            $pubFehler = programm_veroeffentlichen($ich, post_text('zeiten'), post_haken('mail'), $nMails);
            if ($pubFehler === []) {
                fertig('ok', 'Veröffentlicht. Die Startseite zeigt jetzt das neue Programm.' . ($nMails > 0 ? ' ' . ($nMails === 1 ? 'Eine Person bekommt' : $nMails . ' Personen bekommen') . ' eine Mail zur neuen Uhrzeit.' : ''), '/team/programm');
            }
            break;
        case 'verwerfen':
            programm_verwerfen($ich);
            fertig('ok', 'Verworfen. Der Arbeitsstand entspricht wieder dem veröffentlichten Programm.', '/team/programm');
        default:
            $fehler['typ'] = 'Unbekannte Aktion.';
    }
}

$arbeit = programm_arbeitsstand();
$pub = programm_veroeffentlicht();
$st = programm_status($arbeit, $pub);
$nachId = [];
foreach ($arbeit as $p) {
    $nachId[$p['id']] = $p;
}
$gliederung = programm_gliederung($arbeit);
$hinweise = programm_hinweise($arbeit);

// Schublade: bestehender Punkt (?id), neuer Punkt (?neu=<Art>), Wahl der Art (?neu, AP-31) oder keine
$arten = [
    'vblock' => ['Vortragsblock', 'Überschrift für mehrere Vorträge'],
    'vortrag' => ['Vortrag', 'ein Thema, eine Uhrzeit'],
    'fall' => ['Fallbesprechung', 'wie ein Vortrag, als Fall markiert'],
    'block' => ['Workshop-Block', 'Zeitfenster für Workshops und Stationen'],
    'workshop' => ['Workshop', 'mit Terminen, Plätzen und Anmeldung'],
    'station' => ['Offene Station', 'ohne Anmeldung, zum Vorbeikommen'],
    'pause' => ['Pause / Info', 'Pause, Begrüßung, Hinweis'],
];
// Wahl der Art: oben der Block, darunter eingerückt, was üblicherweise hineinkommt (E-107 (6))
$artGruppen = ['vblock' => ['vortrag', 'fall'], 'block' => ['workshop', 'station'], 'pause' => []];
$bearbeiten = null;
$neuTyp = null;
$artWaehlen = false;
if ($eingabe !== null) {
    $bearbeiten = ($id ?? null) !== null ? ($nachId[$id] ?? null) : null;
    $neuTyp = $bearbeiten === null ? (string)($eingabe['typ'] ?? 'vortrag') : null;
} elseif (isset($_GET['id'])) {
    $bearbeiten = $nachId[(int)$_GET['id']] ?? null;
} elseif (isset($_GET['neu'])) {
    $neuTyp = is_string($_GET['neu']) && isset($arten[$_GET['neu']]) ? $_GET['neu'] : null;
    $artWaehlen = $neuTyp === null;
}
$zeigeForm = $bearbeiten !== null || $neuTyp !== null;
$markiert = (int)($_GET['markiert'] ?? 0); // nach Ziehen oder Zuordnen (AP-25)
$w = fn(string $k) => wert($eingabe ?? [], $bearbeiten ?? [], $k);
$typ = $w('typ') ?: ($neuTyp ?? 'vortrag');
$termineForm = [];
if ($eingabe !== null) {
    foreach ((array)($eingabe['t_beginn'] ?? []) as $i => $b) {
        $schl = (string)(($eingabe['t_key'] ?? [])[$i] ?? '');
        $termineForm[] = ['id' => (int)(($eingabe['t_id'] ?? [])[$i] ?? 0), 'beginn' => (string)$b, 'ende' => (string)(($eingabe['t_ende'] ?? [])[$i] ?? ''), 'plaetze' => (string)(($eingabe['t_plaetze'] ?? [])[$i] ?? ''), 'weg' => !empty(($eingabe['t_weg'] ?? [])[$i]),
            'doz' => array_map('intval', (array)(($eingabe['t_doz'] ?? [])[$schl] ?? []))];
    }
    $termineForm = array_values(array_filter($termineForm, fn($t) => $t['beginn'] !== '' || $t['ende'] !== '' || $t['plaetze'] !== ''));
    // Termine mit vergebenen Plätzen, die im Formular fehlten, wieder zeigen (AP-30)
    foreach (programm_belegte_termine($bearbeiten['id'] ?? null, array_column($termineForm, 'id')) as $t) {
        $termineForm[] = $t + ['doz' => array_column(array_column($bearbeiten['termine'], null, 'id')[$t['id']]['dozenten'] ?? [], 'id')];
    }
} elseif ($bearbeiten !== null) {
    $termineForm = array_map(fn($t) => $t + ['doz' => array_column($t['dozenten'] ?? [], 'id')], $bearbeiten['termine']);
}
$gewaehlteDoz = $eingabe !== null ? array_map('intval', (array)($eingabe['dozenten'] ?? [])) : array_column($bearbeiten['dozenten'] ?? [], 'id');
$dozenten = dozent_liste();
$vorschlaege = [];
foreach (PROGRAMM_TYPEN as $t => $_) {
    $vorschlaege[$t] = kuerzel_vorschlag($t);
}
// Ein Label für alles noch nicht Veröffentlichte (Rückmeldung 2026-10-30: gespeichert ist immer alles)
$statusText = ['veroeffentlicht' => ['offen', 'veröffentlicht'], 'geaendert' => ['wl', 'nicht veröffentlicht'], 'neu' => ['wl', 'nicht veröffentlicht']];
$fuer = fn(array $typen) => ' data-fuer="' . implode(' ', $typen) . '"';
$feldOpt = fn(string $k, string $id, array $opt = []): array => $opt + ['id' => $id, 'wert' => $w($k), 'fehler' => $fehler[$k] ?? null];

team_seite_kopf($konto, 'Programm', '/team/programm', ['skripte' => ['programm-team.js', 'vorschau.js'], 'schublade' => $zeigeForm || $artWaehlen]);

echo meldung_html($pubFehler, 'fehler', ['text_html' => '<strong>Nicht veröffentlicht.</strong> Vorher zu klären:<ul>' . implode('', array_map(fn($pf) => '<li>' . e($pf) . '</li>', $pubFehler)) . '</ul>']);
if ($st['offen']):
    $geaendert = array_filter($arbeit, fn($p) => $st['status'][$p['id']] !== 'veroeffentlicht');
    $namen = array_map(programm_name(...), $geaendert);
    $weg = array_map(fn($p) => programm_name($p) . ' (gelöscht)', $st['geloescht']);
    $zeiten = programm_neue_zeiten($arbeit);
    $doppelt = array_filter($zeiten['personen'], fn($p) => $p['ueberschneidung'] !== []);
    $nBetroffen = count($zeiten['personen']); ?>
<div class="entwurf-banner" role="status">
    <span><strong>Gespeichert, aber nicht veröffentlicht.</strong> <?= count($namen) + count($weg) ?> <?= count($namen) + count($weg) === 1 ? 'Programmpunkt ist' : 'Programmpunkte sind' ?> geändert und noch nicht auf der Startseite: <?= e(implode(', ', array_merge($namen, $weg))) ?>.</span>
    <span class="eb-knoepfe">
        <?= knopf_link('/team/programm/vorschau', 'Vorschau', 'zweit') ?>
        <?php if ($pub !== null): ?>
        <?= bestaetigung_html('Verwerfen', 'Alle Änderungen seit dem letzten Veröffentlichen gehen verloren.', 'Ja, verwerfen', ['aktion' => 'verwerfen'],
            ['ziel' => '/team/programm', 'titel' => 'Änderungen verwerfen?', 'knopfklasse' => 'zweit']) ?>
        <?php endif; ?>
        <?php if ($zeiten['personen'] === []): ?>
        <?= aktion_knopf('/team/programm', 'veroeffentlichen', [], 'Jetzt veröffentlichen', 'haupt') ?>
        <?php else: // Neue Uhrzeiten gebuchter Workshops: vorher zeigen, wen das betrifft (E-99) ?>
        <?= bestaetigung_html('Jetzt veröffentlichen', '', 'Ja, veröffentlichen', ['aktion' => 'veroeffentlichen', 'zeiten' => $zeiten['kennung']],
            ['ziel' => '/team/programm', 'art' => 'bestaetigen', 'titel' => 'Neue Uhrzeiten veröffentlichen?', 'knopfklasse' => 'haupt',
             'inhalt_html' => '<p>' . ($nBetroffen === 1 ? 'Eine angemeldete Person ist' : $nBetroffen . ' Angemeldete sind') . ' betroffen:</p><ul class="tausch">'
                . implode('', array_map(fn($t) => '<li>' . e($t['name'] . ': ' . $t['neu'] . ' statt ' . $t['alt'] . ' (' . ($t['personen'] === 1 ? '1 Person' : $t['personen'] . ' Personen') . ')') . '</li>', $zeiten['termine'])) . '</ul>'
                . ($doppelt === [] ? '<p>Bei niemandem überschneiden sich dadurch Workshops.</p>' : '<p><strong>Bei ' . (count($doppelt) === 1 ? 'einer Person' : count($doppelt) . ' Personen') . ' überschneiden sich dadurch Workshops:</strong></p><ul class="tausch">'
                    . implode('', array_map(fn($p) => '<li><span><a href="/team/personen?a=' . $p['id'] . '">' . e($p['name']) . '</a>: ' . e(implode('; ', $p['ueberschneidung'])) . '</span></li>', $doppelt)) . '</ul>')
                . feld('mail', 'Mail mit der neuen Uhrzeit an die Betroffenen', ['typ' => 'haken', 'wert' => true])]) ?>
        <?php endif; ?>
    </span>
</div>
<?php elseif ($pub !== null): ?>
<p class="meta klein">Alles veröffentlicht (zuletzt <?= e(datum_zeit_text($pub['am'])) ?>).</p>
<?php endif; ?>

<div class="filterzeile">
    <?= knopf_link('/team/programm?neu', '+ Programmpunkt') ?>
    <?= knopf_link('/team/dozierende', 'Dozierende verwalten', 'zweit') ?>
</div>

<?= kasten_auf('', ['klasse' => 'pg-plan']) ?>
        <?= kasten_titel('Tagesplan, ' . tag_text(va('veranstaltung_datum'))) ?>
        <p class="meta klein">Sortiert nach Uhrzeit. Zeile anklicken zum Bearbeiten. Am Griff rechts zwischen zwei Punkte ziehen – eine Linie zeigt, wo: Der Punkt beginnt, wo der darüber endet, nachfolgende Punkte rücken bis zur nächsten Lücke nach hinten. Auf die Mitte eines Blocks ziehen ordnet ihn dem Block zu (dann gestrichelt umrandet). Punkte ohne Uhrzeit stehen hervorgehoben ganz oben.</p>
        <?= $gliederung === [] ? leer_hinweis('Noch keine Programmpunkte. Lege mit „+ Programmpunkt“ den ersten an.') : '' ?>
        <?php if ($gliederung !== []): ?>
        <div class="pg-kopf" aria-hidden="true"><span>Zeit</span><span>Titel</span><span class="pz-breit">Ort</span><span class="pz-breit">Dozierende</span><span class="pz-tablet">Plätze</span><span class="pz-tablet">Status</span><span></span></div>
        <?php endif; ?>
        <ol class="pg-liste" id="pg-liste">
        <?php
        $schonAnker = [];
        // Eine Zeile: Zeit, Titel (mit Kürzel und Untertitel), Ort, Dozierende, Plätze (Termine: belegt/Plätze), Status
        $zeile = function (array $p, string $art, int $zid, string $von, string $bis, string $inhalt, ?array $termin = null) use ($st, $bearbeiten, $markiert, &$schonAnker): string {
            $s = $st['status'][$p['id']] ?? 'veroeffentlicht';
            $klasse = 'pg-zeile' . ($p['typ'] === 'pause' ? ' pause' : '') . (isset(PROGRAMM_BLOECKE[$p['typ']]) ? ' ' . $p['typ'] : '')
                . ($von === '' ? ' pg-neu-punkt' : '') . ($s === 'geaendert' ? ' geaendert' : '') . ($s === 'neu' && $von !== '' ? ' neu' : '')
                . (($bearbeiten['id'] ?? 0) === $p['id'] || $markiert === $p['id'] ? ' aktiv' : '');
            $anker = isset($schonAnker[$p['id']]) ? '' : ' id="pg-' . (int)$p['id'] . '"';
            $schonAnker[$p['id']] = true;
            $doz = $termin !== null && isset($termin['dozenten']) ? $termin['dozenten'] : $p['dozenten'];
            if ($termin !== null) {
                $belegt = termin_belegt((int)$termin['id']);
                $plaetze = balken_html($belegt, (int)$termin['plaetze'], ['klasse' => 'pg-balken']) . '<span class="mono klein">' . $belegt . '/' . (int)$termin['plaetze'] . '</span>';
            } else {
                $plaetze = $p['typ'] === 'workshop' ? '<span class="meta klein">noch ohne Termin</span>' : '<span class="meta">–</span>';
            }
            $status = $s !== 'veroeffentlicht' ? chip('wl', 'nicht veröffentlicht') : chip('offen', 'veröffentlicht');
            $zellen = isset(PROGRAMM_BLOECKE[$p['typ']])
                ? '<span class="pg-titel pg-weit">' . $inhalt . '</span><span>' . $status . '</span>'
                : '<span class="pg-titel">' . $inhalt . '</span><span class="pz-breit klein">' . e($p['ort']) . '</span><span class="pz-breit klein">' . e(implode(', ', array_column($doz, 'name'))) . '</span>'
                    . '<span class="pz-tablet pg-plaetze">' . $plaetze . '</span><span>' . $status . '</span>';
            return '<div class="' . $klasse . '"' . $anker . ' data-art="' . $art . '" data-id="' . $zid . '" data-punkt="' . (int)$p['id'] . '" data-typ="' . e($p['typ']) . '" data-beginn="' . e($von) . '" data-ende="' . e($bis) . '">'
                . '<a class="pg-link" href="/team/programm?id=' . $p['id'] . '#pg-' . (int)$p['id'] . '"><span class="mono">' . ($von !== '' ? e($von . '–' . $bis) : '--:--') . '</span>' . $zellen . '</a>'
                . ((($p['typ'] !== 'workshop' || $art === 'termin' || $p['termine'] === []) && ($p['typ'] !== 'vblock' || $von !== '')) ? '<span class="griff" title="Ziehen zum Verschieben" aria-hidden="true">' . icon('drag_indicator', 24) . '</span>' : '<span class="griff-platz" aria-hidden="true"></span>')
                . '</div>';
        };
        $chip = function (array $p): string {
            $k = programm_kuerzel_html($p);
            return $k !== '' ? $k . ' ' : '';
        };
        $unter = fn(array $p): string => $p['untertitel'] !== '' ? '<span class="meta klein pg-unter">' . e($p['untertitel']) . '</span>' : '';
        foreach ($gliederung as $g):
            $p = $g['punkt'];
            if ($g['art'] === 'block'):
                $vb = $p['typ'] === 'vblock';
                $zahl = count($g['kinder']);
                $was = !$vb ? 'Workshop-Block · ' . $zahl . ' Einträge' : 'Vortragsblock · ' . ($zahl === 0 ? 'Vorträge hierher ziehen' : $zahl . ($zahl === 1 ? ' Vortrag' : ' Vorträge')); ?>
            <li><?= $zeile($p, 'punkt', $p['id'], $p['beginn'], $p['ende'], '<strong>' . e($p['titel']) . '</strong> <span class="meta klein">' . $was . '</span>' . $unter($p)) ?>
                <ol class="pg-kinder<?= $vb ? ' vblock' : '' ?>">
                <?php foreach ($g['kinder'] as $k):
                    $kp = $k['punkt'];
                    if ($k['art'] === 'termin'): ?>
                    <li><?= $zeile($kp, 'termin', $k['termin']['id'], $k['termin']['beginn'], $k['termin']['ende'], $chip($kp) . e($kp['titel']) . $unter($kp), $k['termin']) ?></li>
                    <?php else: ?>
                    <li><?= $zeile($kp, 'punkt', $kp['id'], $kp['beginn'], $kp['ende'], $chip($kp) . e($kp['titel']) . $unter($kp)) ?></li>
                    <?php endif;
                endforeach; ?>
                </ol>
            </li>
            <?php elseif ($g['art'] === 'termin'): ?>
            <li><?= $zeile($p, 'termin', $g['termin']['id'], $g['termin']['beginn'], $g['termin']['ende'], $chip($p) . e($p['titel']) . $unter($p), $g['termin']) ?></li>
            <?php else: ?>
            <li><?= $zeile($p, 'punkt', $p['id'], $p['beginn'], $p['ende'], $chip($p) . e($p['titel']) . $unter($p)) ?></li>
            <?php endif;
        endforeach; ?>
        </ol>
        <form method="post" action="/team/programm" id="verschieben-form" hidden>
            <?= csrf_feld() . versteckt_html(['aktion' => 'verschieben', 'art' => '', 'id' => '', 'beginn' => '', 'nachruecken' => '1', 'block' => '']) ?>
        </form>
        <form method="post" action="/team/programm" id="zuordnen-form" hidden>
            <?= csrf_feld() . versteckt_html(['aktion' => 'zuordnen', 'id' => '', 'block' => '']) ?>
        </form>
        <?php foreach ($hinweise as $h): ?><p class="pruef"><?= chip('offen', 'Hinweis') ?> <?= e($h) ?></p><?php endforeach; ?>
<?= kasten_zu() ?>

<?php if ($artWaehlen): ?>
<a class="schublade-grund" href="/team/programm" tabindex="-1" aria-hidden="true"></a>
<?= kasten_auf('', ['tag' => 'aside', 'klasse' => 'schublade breit', 'attr' => ['aria-labelledby' => 'schublade-titel', 'data-zu' => '/team/programm']]) ?>
    <div class="schublade-kopf fest">
        <div class="pg-wer"><p class="kicker">Neuer Programmpunkt</p><h2 class="zwischen" id="schublade-titel">Was möchtest du anlegen?</h2></div>
        <?= knopf_link('/team/programm', 'Schließen', 'zweit klein') ?>
    </div>
    <div class="rollt">
        <?php $artLink = fn(string $a): string => '<a href="/team/programm?neu=' . e($a) . '"><strong>' . e($arten[$a][0]) . '</strong><span class="meta klein">' . e($arten[$a][1]) . '</span></a>'; ?>
        <ul class="pg-arten">
        <?php foreach ($artGruppen as $oben => $darunter): ?>
            <li><?= $artLink($oben) ?><?php if ($darunter !== []): ?><p class="meta klein">Im Block oder einzeln</p><ul><?php foreach ($darunter as $a): ?><li><?= $artLink($a) ?></li><?php endforeach; ?></ul><?php endif; ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
<?= kasten_zu('aside') ?>
<?php endif; ?>
<?php if ($zeigeForm):
    $s = $st['status'][$bearbeiten['id'] ?? 0] ?? 'veroeffentlicht';
    $zu = '/team/programm' . ($bearbeiten !== null ? '#pg-' . (int)$bearbeiten['id'] : '');
    $mitOrt = ['vortrag', 'fall', 'workshop', 'station', 'pause'];
    $mitLeitung = ['vortrag', 'fall', 'workshop', 'station'];
    $mitKuerzel = ['vortrag', 'fall', 'workshop'];
    $rahmen = fn(array $typen): array => ['rahmen_attr' => ['data-fuer' => implode(' ', $typen)]];
    $bloeckeWahl = array_filter($arbeit, fn($b) => isset(PROGRAMM_BLOECKE[$b['typ']]));
    $kuerzelJetzt = $eingabe === null && $bearbeiten === null ? $vorschlaege[$typ] : $w('kuerzel');
    $mehrFehler = array_intersect_key($fehler, array_flip(['typ', 'kuerzel', 'block_id', 'bring', 'notiz'])) !== []; ?>
<a class="schublade-grund" href="<?= e($zu) ?>" tabindex="-1" aria-hidden="true"></a>
<?= kasten_auf('', ['tag' => 'aside', 'klasse' => 'schublade breit', 'attr' => ['aria-labelledby' => 'schublade-titel', 'data-zu' => $zu]]) ?>
    <div class="schublade-kopf fest">
        <div class="pg-wer">
            <p class="kicker"><?= $bearbeiten === null ? 'Neu · ' : '' ?><span id="pg-art"><?= e($arten[$typ][0] ?? '') ?></span><?= $bearbeiten !== null ? ' ' . chip(...$statusText[$s]) : '' ?></p>
            <h2 class="zwischen" id="schublade-titel"><?= $bearbeiten !== null ? e(programm_name($bearbeiten)) : 'Neuer Programmpunkt' ?></h2>
        </div>
        <?php // Umschalter zur Vorschau mit dem Code der Startseite (AP-25, AP-31); erscheint mit JavaScript (vorschau.js) ?>
        <div class="geraet-wahl" role="group" aria-label="Ansicht" data-vorschau-wahl="pg-vorschau" hidden>
            <button type="button" aria-pressed="true" data-ansicht="formular">Bearbeiten</button>
            <button type="button" aria-pressed="false" data-ansicht="vorschau">Vorschau</button>
        </div>
        <?= knopf_link($zu, 'Schließen', 'zweit klein') ?>
    </div>
    <div class="rollt pg-form">
        <?= meldung_html(flash_holen()) ?>
        <?= $fehler !== [] ? meldung_html(NICHT_GESPEICHERT_TEXT, 'fehler') : '' ?>
        <div class="pg-ansicht" data-ansicht-inhalt="formular">
        <form method="post" action="/team/programm" class="pg-formular pg-punkt" id="pg-formular" data-vorschau="/team/programm/punkt-vorschau" data-vorschau-ziel="pg-vorschau" autocomplete="off" data-vorschlaege="<?= e(json_encode($vorschlaege, JSON_UNESCAPED_UNICODE)) ?>" novalidate>
            <?= csrf_feld() . versteckt_html(['aktion' => 'speichern', 'id' => $bearbeiten['id'] ?? null]) ?>
            <section class="pg-teil">
                <h3 class="kasten-titel">Inhalt</h3>
                <?= feld('titel', 'Titel', $feldOpt('titel', 'pg-titel', ['pflicht' => true, 'attr' => ['maxlength' => 160]])) ?>
                <?= feld('untertitel', 'Untertitel', $rahmen(['vortrag', 'fall', 'workshop', 'vblock']) + $feldOpt('untertitel', 'pg-untertitel', ['attr' => ['maxlength' => 200]])) ?>
                <?= feld('beschreibung', 'Beschreibung', $rahmen($mitOrt) + $feldOpt('beschreibung', 'pg-beschreibung', ['typ' => 'textarea', 'attr' => ['rows' => 4] + editor_attr()])) ?>
            </section>
            <section class="pg-teil"<?= $fuer(['workshop']) ?>>
                <h3 class="kasten-titel">Termine</h3>
                <table class="pg-termine">
                    <thead><tr><th>Beginn</th><th>Ende</th><th>Plätze</th><th>Belegt</th><th>Leitung</th><th></th></tr></thead>
                    <tbody id="pg-termine">
                    <?php // Letzte Zeile leer: ohne JavaScript der Weg zu einem neuen Termin, mit JavaScript die Vorlage (programm-team.js)
                    foreach (array_merge($termineForm, [['id' => 0, 'beginn' => '', 'ende' => '', 'plaetze' => '', 'doz' => [], 'vorlage' => true]]) as $i => $t):
                        $schl = 'z' . $i;
                        $tDoz = $t['doz'] ?? [];
                        $belegt = (int)$t['id'] > 0 ? termin_belegt((int)$t['id']) : 0; ?>
                        <tr<?= !empty($t['vorlage']) ? ' class="vorlage"' : '' ?>>
                            <td data-titel="Beginn"><input type="hidden" name="t_id[]" value="<?= (int)$t['id'] ?>"><input type="hidden" name="t_key[]" value="<?= $schl ?>"><input type="time" step="60" name="t_beginn[]" value="<?= e((string)$t['beginn']) ?>" aria-label="Beginn"></td>
                            <td data-titel="Ende"><input type="time" step="60" name="t_ende[]" value="<?= e((string)$t['ende']) ?>" aria-label="Ende"></td>
                            <td data-titel="Plätze"><input type="number" min="1" max="<?= PROGRAMM_MAX_PLAETZE ?>" name="t_plaetze[]" value="<?= e((string)$t['plaetze']) ?>" aria-label="Plätze"></td>
                            <td class="n" data-titel="Belegt"><?= (int)$t['id'] > 0 ? $belegt : '–' ?></td>
                            <td class="t-leitung" data-titel="Leitung"><?php if ($dozenten === []): ?><span class="meta klein">wie Workshop</span><?php else: ?>
                                <details class="t-doz"><summary><?= $tDoz === [] ? 'wie Workshop' : e(implode(', ', array_column(array_filter($dozenten, fn($d) => in_array((int)$d['id'], $tDoz, true)), 'name'))) ?></summary>
                                    <div class="t-doz-wahl"><?php foreach ($dozenten as $d): ?><label class="tag-wahl"><input type="checkbox" name="t_doz[<?= $schl ?>][]" value="<?= (int)$d['id'] ?>"<?= in_array((int)$d['id'], $tDoz, true) ? ' checked' : '' ?>><span><?= e($d['name']) ?></span></label><?php endforeach; ?></div>
                                </details><?php endif; ?></td>
                            <td class="t-aktion"><button type="button" class="klein-link" data-duplizieren hidden>Duplizieren</button><?php
                                // Termine mit vergebenen Plätzen lassen sich nicht entfernen (AP-30), darum ohne Häkchen
                                if ((int)$t['id'] > 0 && $belegt === 0): ?><label class="mini-haken"><input type="checkbox" name="t_weg[<?= $i ?>]" value="1"<?= !empty($t['weg']) ? ' checked' : '' ?>> entfernen</label><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?= isset($fehler['termine']) ? '<p class="feldfehler" id="f-termine">' . e($fehler['termine']) . '</p>' : '' ?>
                <div class="aktionen"><?= knopf('Termin hinzufügen', 'zweit', ['typ' => 'button', 'attr' => ['id' => 'pg-termin-neu', 'hidden' => true]]) ?></div>
            </section>
            <section class="pg-teil"<?= $fuer(['vblock']) ?>>
                <h3 class="kasten-titel">Zeit</h3>
                <p><?= ($bearbeiten['typ'] ?? '') === 'vblock' && $bearbeiten['beginn'] !== '' ? '<span class="mono">' . e($bearbeiten['beginn'] . '–' . $bearbeiten['ende']) . '</span> · ' : '' ?>Ergibt sich aus den Vorträgen.</p>
            </section>
            <section class="pg-teil"<?= $fuer(['vortrag', 'fall', 'station', 'block', 'pause']) ?>>
                <h3 class="kasten-titel">Zeit</h3>
                <div class="paar">
                    <?= feld('beginn', 'Beginn', $feldOpt('beginn', 'pg-beginn', ['typ' => 'time', 'attr' => ['step' => 60]])) ?>
                    <?= feld('ende', 'Ende', $feldOpt('ende', 'pg-ende', ['typ' => 'time', 'attr' => ['step' => 60]])) ?>
                </div>
            </section>
            <section class="pg-teil"<?= $fuer($mitOrt) ?>>
                <h3 class="kasten-titel">Ort<span<?= $fuer($mitLeitung) ?>> und Leitung</span></h3>
                <?= feld('ort', 'Ort', $feldOpt('ort', 'pg-ort', ['attr' => ['maxlength' => 120]])) ?>
                <fieldset class="feld"<?= $fuer($mitLeitung) ?>><legend>Leitung</legend>
                    <?php if ($dozenten !== []): ?><div class="tags"><?php foreach ($dozenten as $d): ?><label class="tag-wahl"><input type="checkbox" name="dozenten[]" value="<?= (int)$d['id'] ?>"<?= in_array((int)$d['id'], $gewaehlteDoz, true) ? ' checked' : '' ?>><span><?= e($d['name']) ?></span></label><?php endforeach; ?></div><?php endif; ?>
                    <p class="hilfe"><a href="/team/dozierende">Dozierende verwalten</a></p>
                </fieldset>
            </section>
            <?php // Selten gebraucht: zugeklappt, die Zeile zeigt, was gesetzt ist; mit einem Fehler darin offen (AP-31) ?>
            <details class="pg-mehr"<?= $mehrFehler ? ' open' : '' ?>>
                <summary><span><strong>Weitere Angaben</strong><span class="meta klein" id="pg-mehr-text"></span></span><?= icon('keyboard_arrow_down', 24) ?></summary>
                <div class="paar">
                    <?= feld('typ', 'Art', ['typ' => 'auswahl', 'id' => 'pg-typ', 'wert' => $typ, 'fehler' => $fehler['typ'] ?? null, 'optionen' => array_column(array_map(null, array_keys($arten), array_column($arten, 0)), 1, 0)]) ?>
                    <?= feld('kuerzel', 'Kürzel', $rahmen($mitKuerzel) + $feldOpt('kuerzel', 'pg-kuerzel', ['wert' => $kuerzelJetzt, 'attr' => ['maxlength' => 12]])) ?>
                    <?= feld('block_id', 'Block', $rahmen(PROGRAMM_IM_BLOCK) + ['typ' => 'auswahl', 'id' => 'pg-block', 'wert' => (string)($eingabe['block_id'] ?? ($bearbeiten['block_id'] ?? '')), 'fehler' => $fehler['block_id'] ?? null,
                        'leer' => in_array($typ, ['vortrag', 'fall'], true) ? 'keiner (Hauptprogramm)' : 'automatisch nach Uhrzeit',
                        'optionen' => array_combine(array_map(fn($b) => (string)$b['id'], $bloeckeWahl), array_map(fn($b) => ($b['typ'] === 'vblock' ? 'Vortragsblock: ' : 'Workshop-Block: ') . $b['titel'] . ($b['beginn'] !== '' ? ' · ' . $b['beginn'] . '–' . $b['ende'] : ''), $bloeckeWahl))]) ?>
                    <?= feld('bring', 'Mitbringen', $rahmen(['workshop']) + $feldOpt('bring', 'pg-bring', ['attr' => ['maxlength' => 160]])) ?>
                </div>
                <?= feld('notiz', 'Notiz', $rahmen(['workshop']) + $feldOpt('notiz', 'pg-notiz', ['zusatz' => '(erscheint als Zettel)', 'attr' => ['maxlength' => 300]])) ?>
            </details>
        </form>
        <?php if ($bearbeiten !== null): ?>
        <?php // Handy: Löschen steht am Ende des Formulars, damit die feste Knopfzeile niedrig bleibt ?>
        <?= knopf('Programmpunkt löschen', 'gefahr', ['klasse' => 'nur-handy', 'typ' => 'button', 'attr' => ['id' => 'pg-loeschen-unten', 'hidden' => true]]) ?>
        <?= bestaetigung_html('Programmpunkt löschen', '„' . programm_name($bearbeiten) . '“ wird gelöscht. Auf der Startseite bleibt er, bis du veröffentlichst.', 'Ja, löschen',
            ['aktion' => 'loeschen', 'id' => $bearbeiten['id']], ['ziel' => '/team/programm', 'ausloeser' => 'pg-loeschen pg-loeschen-unten', 'klasse' => 'gefahrzone', 'knopfklasse' => 'gefahr']) ?>
        <?php endif; ?>
        </div>
        <div class="pg-ansicht" data-ansicht-inhalt="vorschau" hidden>
            <iframe name="pg-vorschau" class="sb-vorschau-frame" title="So erscheint der Programmpunkt auf der Startseite" src="about:blank" tabindex="-1"></iframe>
        </div>
    </div>
    <?php // Speichern und Abbrechen bleiben beim Scrollen stehen (AP-31) ?>
    <?= knopfzeile(knopf_link($zu, 'Abbrechen', 'zweit'), ['form' => 'pg-formular', 'offen' => $fehler !== [],
        'rechts_html' => $bearbeiten !== null ? knopf('Programmpunkt löschen', 'gefahr', ['klasse' => 'rechts', 'typ' => 'button', 'attr' => ['id' => 'pg-loeschen', 'hidden' => true]]) : '']) ?>
<?= kasten_zu('aside') ?>
<?php endif; ?>
<?php
team_seite_fuss();
