<?php
declare(strict_types=1);

/*
 * Dozierende verwalten (AP-3 Schritt 3, E-39): Name, Funktion, Kurzbio, Foto
 * (optional). Mehreren Programmpunkten zuordenbar. Änderungen erscheinen wie
 * alles im Programm erst nach „Jetzt veröffentlichen“ auf der Startseite.
 * Seit AP-25 (E-89, Variante B): Tabelle mit Programmpunkten, Foto und Kurzbio,
 * Filter „Unvollständig“, sortierbar nach Name oder Programmpunkten; Bearbeiten
 * in der Schublade, darunter die Vorschau (/team/dozierende/vorschau).
 * Oben dasselbe Band wie unter „Programm“, solange etwas nicht veröffentlicht ist (E-111).
 */

$konto = team_tor();
$ich = (int)$konto['id'];
$fehler = [];
$eingabe = null;

if (ist_post()) {
    $aktion = aktion();
    $id = post_zahl('id') ?: null;
    if ($id !== null && !dozent_da($id)) {
        seite_meldung(404, 'Nicht gefunden', 'Diese Person gibt es nicht mehr.');
    }
    if ($aktion === 'speichern') {
        $r = dozent_pruefen($_POST);
        $fehler = $r['fehler'];
        $upload = $_FILES['foto'] ?? null;
        if ($fehler === []) {
            $id = dozent_speichern($id, $r['werte'], $ich);
            if (is_array($upload) && (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    foto_speichern($id, $upload);
                } catch (RuntimeException $ex) {
                    fertig('fehler', 'Gespeichert, aber ohne Foto: ' . $ex->getMessage(), '/team/dozierende?id=' . $id);
                }
            } elseif (post_haken('foto_weg')) {
                foto_entfernen($id);
            }
            $arbeit = programm_arbeitsstand();
            $offen = array_column(programm_entwurf($arbeit, programm_veroeffentlicht(), programm_status($arbeit))['personen'], 'id');
            fertig('ok', in_array($id, $offen, true) ? 'Gespeichert, noch nicht veröffentlicht. „Jetzt veröffentlichen“ steht oben auf der Seite „Dozierende“.' : 'Gespeichert.', '/team/dozierende?id=' . $id);
        }
        $eingabe = $_POST;
    } elseif ($aktion === 'loeschen' && $id !== null) {
        fertig_oder_fehler(dozent_loeschen($id, $ich), 'Gelöscht. Die Zuordnung zu Programmpunkten ist entfernt (noch nicht veröffentlicht).', '/team/dozierende');
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$filter = ($_GET['f'] ?? '') === 'offen' ? 'offen' : '';
$sort = ($_GET['s'] ?? '') === 'punkte' ? 'punkte' : 'name';
$alle = dozent_liste();
$auftritte = dozent_auftritte();
$unvollstaendig = fn(array $d): bool => empty($d['foto']) || trim(editor_text((string)$d['kurzbio'])) === '';
$liste = array_values(array_filter($q === '' ? $alle : dozent_liste($q), fn($d) => $filter === '' || $unvollstaendig($d)));
if ($sort === 'punkte') {
    usort($liste, fn($a, $b) => count($auftritte[(int)$b['id']] ?? []) <=> count($auftritte[(int)$a['id']] ?? []) ?: name_vergleich([$a['name']], [$b['name']]));
}
$nOffen = count(array_filter($alle, $unvollstaendig));
$bearbeiten = null;
if (isset($_GET['id'])) {
    foreach ($alle as $d) {
        if ((int)$d['id'] === (int)$_GET['id']) {
            $bearbeiten = $d;
        }
    }
}
$neu = isset($_GET['neu']) || ($eingabe !== null && empty($eingabe['id']));
$w = fn(string $k) => wert($eingabe ?? [], $bearbeiten ?? [], $k);
$listeUrl = fn(array $mehr = []): string => pfad_mit('/team/dozierende', $mehr + ['q' => $q, 'f' => $filter, 's' => $sort !== 'name' ? $sort : null]);
$zu = $listeUrl() . ($bearbeiten !== null ? '#doz-' . (int)$bearbeiten['id'] : '');
$fotoHtml = fn(array $d): string => !empty($d['foto']) ? '<img class="foto" src="/bild/' . e($d['foto']) . '" alt="" width="40" height="40">' : '<span class="foto" aria-hidden="true">' . e(mb_substr($d['name'], 0, 1)) . '</span>';

team_seite_kopf($konto, 'Dozierende', '/team/dozierende', ['skripte' => ['vorschau.js'], 'schublade' => $bearbeiten !== null || $neu]);
if (!va_abgeschlossen()) {
    $arbeit = programm_arbeitsstand();
    $pub = programm_veroeffentlicht();
    echo programm_entwurf_html($arbeit, $pub, programm_status($arbeit, $pub), 'dozierende');
}
?>
<div class="filterzeile"><?= knopf_link($listeUrl(['neu' => 1]), '+ Person') ?>
    <?php if ($nOffen > 0 || $filter !== ''): ?><?= filter_knopf($listeUrl(['f' => $filter === 'offen' ? null : 'offen']), 'Unvollständig', $nOffen, $filter === 'offen') ?><?php endif; ?></div>
<?php // Suche in Name und Funktion (Rückmeldung nach AP-19) ?>
<?= filter_leiste(['ziel' => '/team/dozierende', 'suche' => true, 'versteckt' => ['f' => $filter, 's' => $sort !== 'name' ? $sort : null], 'felder' => feld('q', 'Suchen', ['typ' => 'search', 'id' => 'doz-q', 'wert' => $q, 'sr' => true, 'ohne_rahmen' => true, 'attr' => ['placeholder' => 'Name oder Funktion']]),
    'nach_html' => $q !== '' ? '<a class="klein-link" href="' . e($listeUrl(['q' => null])) . '">alle zeigen</a>' : '']) ?>
<?php if ($liste === []): ?>
    <?= $q !== '' ? leer_hinweis('Treffer für „' . $q . '“') : ($filter !== '' ? leer_hinweis('Alle Personen haben Foto und Kurzbio.') : leer_hinweis('Noch niemand eingetragen.')) ?>
<?php else: ?>
<?= tabelle_auf([
    ['html' => '<a' . attr_html(['href' => $listeUrl(['s' => null]), 'aria-current' => $sort === 'name' ? 'true' : null]) . '>Person' . ($sort === 'name' ? ' ↓' : '') . '</a>'],
    ['html' => '<a' . attr_html(['href' => $listeUrl(['s' => 'punkte']), 'aria-current' => $sort === 'punkte' ? 'true' : null]) . '>Programmpunkte' . ($sort === 'punkte' ? ' ↓' : '') . '</a>'],
    'Foto' => 'pz-tablet', 'Kurzbio' => 'pz-tablet',
], '', ['klasse' => 'doz-tabelle']) ?>
    <?php foreach ($liste as $d): $did = (int)$d['id']; $gewaehlt = (int)($bearbeiten['id'] ?? 0) === $did; ?>
        <tr id="doz-<?= $did ?>"<?= $gewaehlt ? ' class="gewaehlt"' : '' ?>>
            <td><a class="doz" href="<?= e($listeUrl(['id' => $did]) . '#doz-' . $did) ?>"<?= $gewaehlt ? ' aria-current="true"' : '' ?>><?= $fotoHtml($d) ?><span><strong><?= e($d['name']) ?></strong><br><span class="meta klein"><?= e($d['funktion'] !== '' ? $d['funktion'] : '–') ?></span></span></a></td>
            <td><?php if (($auftritte[$did] ?? []) === []): ?><span class="meta klein">noch kein Programmpunkt</span><?php else: ?><span class="doz-punkte"><?php foreach ($auftritte[$did] as $ap): ?><a href="/team/programm?id=<?= (int)$ap['id'] ?>#pg-<?= (int)$ap['id'] ?>" title="<?= e($ap['titel']) ?>"><?= programm_kuerzel_html($ap) ?: e($ap['titel']) ?> <span class="mono klein"><?= e($ap['beginn'] !== '' ? $ap['beginn'] : '--:--') ?></span></a><?php endforeach; ?></span><?php endif; ?></td>
            <td class="pz-tablet"><?= !empty($d['foto']) ? chip('ok', 'Foto') : chip('offen', 'fehlt') ?></td>
            <td class="pz-tablet"><?= trim(editor_text((string)$d['kurzbio'])) !== '' ? chip('ok', 'Kurzbio') : chip('offen', 'fehlt') ?></td>
        </tr>
    <?php endforeach; ?>
<?= tabelle_zu() ?>
<?php endif; ?>
<?php if ($bearbeiten !== null || $neu): ?>
<a class="schublade-grund" href="<?= e($zu) ?>" tabindex="-1" aria-hidden="true"></a>
<?= kasten_auf('', ['tag' => 'aside', 'klasse' => 'pg-form schublade', 'attr' => ['aria-labelledby' => 'schublade-titel', 'data-zu' => $zu]]) ?>
        <div class="schublade-kopf"><p class="kicker"><?= $bearbeiten !== null ? 'Person' : 'Neu' ?></p><?= knopf_link($zu, 'Schließen', 'zweit klein') ?></div>
        <?= meldung_html(flash_holen()) ?>
        <h2 class="zwischen" id="schublade-titel"><?= $bearbeiten !== null ? e($bearbeiten['name']) . ' bearbeiten' : 'Neue Person' ?></h2>
        <?= $fehler !== [] ? meldung_html(NICHT_GESPEICHERT_TEXT, 'fehler') : '' ?>
        <form method="post" action="/team/dozierende" class="pg-formular" enctype="multipart/form-data" data-vorschau="/team/dozierende/vorschau" data-vorschau-ziel="doz-vorschau" novalidate>
            <?= csrf_feld() . versteckt_html(['aktion' => 'speichern', 'id' => $bearbeiten !== null ? (int)$bearbeiten['id'] : null]) ?>
            <?= feld('name', 'Name', ['id' => 'd-name', 'wert' => $w('name'), 'fehler' => $fehler['name'] ?? null, 'pflicht' => true, 'attr' => ['maxlength' => 120]]) ?>
            <?= feld('funktion', 'Funktion', ['id' => 'd-funktion', 'wert' => $w('funktion'), 'fehler' => $fehler['funktion'] ?? null, 'hilfe' => 'z. B. „Oberärztin, Zentrale Notaufnahme“', 'attr' => ['maxlength' => 160]]) ?>
            <?= feld('kurzbio', 'Kurzbio', ['typ' => 'textarea', 'id' => 'd-kurzbio', 'wert' => $w('kurzbio'), 'fehler' => $fehler['kurzbio'] ?? null,
                'attr' => ['rows' => 4] + editor_attr()]) ?>
            <?php if (foto_moeglich()): ?>
            <div class="feld"><label for="d-foto">Foto (optional)</label>
                <?php if (!empty($bearbeiten['foto'])): ?><img class="foto gross" src="/bild/<?= e($bearbeiten['foto']) ?>" alt="Aktuelles Foto" width="120" height="120">
                <label class="mini-haken"><input type="checkbox" name="foto_weg" value="1"> Foto entfernen</label><?php endif; ?>
                <input id="d-foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                <p class="hilfe">JPG, PNG oder WebP. Wird quadratisch zugeschnitten und verkleinert; Metadaten (z. B. Ort) werden entfernt. Nur mit Einverständnis der Person.</p>
            </div>
            <?php endif; ?>
            <div class="aktionen"><?= knopf('Speichern') ?><?= knopf_link($zu, 'Abbrechen', 'zweit') ?></div>
        </form>
        <?php if ($bearbeiten !== null && !team_darf_dozent((int)$bearbeiten['id'])): ?>
        <p class="meta klein"><?= e(TEAM_DOZENT_FREMD_TEXT) ?></p>
        <?php elseif ($bearbeiten !== null): ?>
        <?= bestaetigung_html('Person löschen', $bearbeiten['name'] . ' wird gelöscht und aus ' . (int)$bearbeiten['punkte'] . ' Programmpunkten entfernt.', 'Ja, löschen',
            ['aktion' => 'loeschen', 'id' => (int)$bearbeiten['id']], ['ziel' => '/team/dozierende', 'klasse' => 'gefahrzone', 'knopfklasse' => 'gefahr']) ?>
        <?php endif; ?>
        <?php // Vorschau mit dem Code der Startseite (AP-25, E-89); erscheint mit JavaScript (vorschau.js) ?>
        <div class="sb-vorschau" data-vorschau-box hidden>
            <p class="kicker">Vorschau · so erscheint es im Popup</p>
            <p class="meta klein">Folgt dem Tippen, noch vor dem Speichern. Ein neues Foto erscheint nach dem Speichern.</p>
            <iframe name="doz-vorschau" class="sb-vorschau-frame" title="Vorschau der Person" src="about:blank" tabindex="-1"></iframe>
        </div>
<?= kasten_zu('aside') ?>
<?php endif; ?>
<?php
team_seite_fuss();
