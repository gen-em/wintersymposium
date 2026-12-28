<?php
declare(strict_types=1);

/*
 * Veranstaltungs-Einstellungen (AP-3 Schritt 2, R-11) für Admin und
 * Betreiber, als Übersicht (AP-18, E-70 (8)): je Gruppe eine Kachel mit
 * Zusammenfassung; „Bearbeiten“ öffnet die Gruppe als Popup (AP-31,
 * basis.js), gespeichert wird je Kachel. Bei einem Fehler öffnet sich die
 * bearbeitete Kachel wieder. Ohne JavaScript sind die Kacheln
 * details-Elemente mit je einem Formular, das in der Kachel aufklappt. Die
 * Texte der Startseite stehen unter Verwaltung → Startseite (Kachel mit
 * Mini-Vorschau). Katalog und Prüfung: lib/veranstaltung_lib.php.
 */

$konto = team_tor();
team_schreibschutz('/team/einstellungen'); // abgeschlossene Veranstaltung: nur lesen (E-58)
$fehler = [];
$eingabe = null;
$offen = null;

// Icon der Veranstaltung (AP-21, E-79): eigene Kachel mit Upload
if (ist_post() && in_array(aktion(), ['icon', 'icon_weg'], true)) {
    if (aktion() === 'icon_weg') {
        va_icon_entfernen((int)$konto['id']);
        fertig('ok', 'Icon entfernt. Die Seiten zeigen wieder das Logo.', '/team/einstellungen#icon');
    }
    try {
        va_icon_speichern($_FILES['icon'] ?? [], (int)$konto['id']);
        fertig('ok', 'Icon gespeichert. Es erscheint links oben, im Browser-Tab und in der Vorschau geteilter Links.', '/team/einstellungen#icon');
    } catch (RuntimeException $ex) {
        fertig('fehler', $ex->getMessage(), '/team/einstellungen#icon');
    }
}

if (ist_post()) {
    $gruppe = isset(VA_GRUPPEN[post_text('gruppe')]) ? post_text('gruppe') : null;
    if (aktion() === 'abbrechen') {
        umleiten('/team/einstellungen' . ($gruppe !== null ? '#' . $gruppe : ''));
    }
    $r = va_gruppe_pruefen($_POST, $gruppe);
    // Kürzel der Veranstaltung (Adresse /kürzel, E-58) – in der Tabelle veranstaltung, Kachel Grunddaten
    $mitKuerzel = $gruppe === 'veranstaltung' || ($gruppe === null && isset($_POST['kuerzel']));
    $kuerzel = $mitKuerzel ? mb_strtolower(post_text('kuerzel')) : va_zeile()['kuerzel'];
    if ($mitKuerzel && ($kf = va_kuerzel_fehler($kuerzel, va_id())) !== null) {
        $r['fehler']['kuerzel'] = $kf;
    }
    // Reihe der Veranstaltung (AP-19): Kachel „Reihe & Zielgruppe“, nur BetreiberInnen
    $reihe = $gruppe === 'reihe' && $konto['rolle'] === 'betreiber' && isset($_POST['reihe_id']) ? (post_zahl('reihe_id') ?: null) : false;
    $reiheRoh = post_text('reihe_id');
    if ($reihe !== false && $reiheRoh !== '' && !ctype_digit($reiheRoh)) {
        // Kein stilles „einzeln“ bei einem Wert, der keine Nummer ist (Reihe-Fehler auf Staging: der Name kam statt der Nummer)
        $r['fehler']['reihe_id'] = 'Unbekannte Reihe.';
    }
    if ($reihe !== false && $reihe !== null && va_reihe($reihe) === null) {
        $r['fehler']['reihe_id'] = 'Unbekannte Reihe.';
    }
    if ($r['fehler'] === []) {
        $geaendert = va_speichern($r['werte'], (int)$konto['id']);
        if ($reihe !== false && (va_reihe_von(va_id())['id'] ?? null) !== $reihe) {
            va_reihe_setzen(va_id(), $reihe, (int)$konto['id']);
            $geaendert[] = 'reihe';
        }
        if ($kuerzel !== va_zeile()['kuerzel']) {
            va_kuerzel_setzen(va_id(), $kuerzel, (int)$konto['id']);
            $geaendert[] = 'kuerzel';
        }
        // Bei der Kachel „Reihe & Zielgruppe“ nennt die Meldung immer die gespeicherte Reihe
        $reiheText = $gruppe === 'reihe' ? ' Reihe: ' . (va_reihe_von(va_id())['name'] ?? 'einzeln') . '.' : '';
        fertig('ok', ($geaendert === [] ? 'Nichts geändert.' : 'Gespeichert (' . count($geaendert) . ' ' . (count($geaendert) === 1 ? 'Einstellung' : 'Einstellungen') . ' geändert). Die Startseite zeigt die neuen Werte sofort.') . $reiheText, '/team/einstellungen' . ($gruppe !== null ? '#' . $gruppe : ''));
    }
    $fehler = $r['fehler'];
    $eingabe = $r['eingabe'] + ['kuerzel' => $kuerzel];
    $offen = $gruppe;
}

$nurLesen = va_abgeschlossen();
$gruppeVon = fn(string $k): string => ['kuerzel' => 'veranstaltung', 'reihe_id' => 'reihe'][$k] ?? VA_KATALOG[$k]['gruppe'];
// Nach einem Fehler offen: die bearbeitete Kachel. Ohne Angabe der Gruppe jede Kachel mit Fehler
$istOffen = fn(string $g): bool => $offen !== null ? $g === $offen : in_array($g, array_map($gruppeVon, array_keys($fehler)), true);
// Fehler an Feldern einer anderen Kachel (z. B. Stichtag nach dem neuen Datum): in der offenen Kachel nennen
$konflikte = '';
foreach ($offen !== null ? $fehler : [] as $k => $text) {
    if ($gruppeVon($k) !== $offen) {
        $konflikte .= meldung_html('Passt nicht zur Kachel „' . VA_GRUPPEN[$gruppeVon($k)][0] . '“, Feld „' . VA_KATALOG[$k]['titel'] . '“: ' . $text, 'fehler');
    }
}

/** Zweiter Knopf der Knopfzeile: lädt ohne JavaScript den gespeicherten Stand neu, mit JavaScript schließt er das Popup. */
$abbrechen = knopf('Abbrechen', 'zweit', ['attr' => ['name' => 'aktion', 'value' => 'abbrechen', 'formnovalidate' => true]]);

/** Formular einer Gruppe: Felder aus dem Katalog, Speichern und Abbrechen. */
$formular = function (string $g, string $hilfe) use ($eingabe, $fehler, $konto, $istOffen, $konflikte, $abbrechen): string {
    $mitMeldung = $fehler !== [] && $istOffen($g);
    $h = '<form method="post" action="/team/einstellungen#' . e($g) . '" class="einst-form" autocomplete="off" novalidate>' . csrf_feld() . versteckt_html(['gruppe' => $g])
        . '<div class="rollt stapel">' . ($mitMeldung ? meldung_html(NICHT_GESPEICHERT_TEXT, 'fehler') . $konflikte : '')
        . '<p class="meta klein">' . e($hilfe) . '</p><div class="felder">';
    if ($g === 'veranstaltung') {
        $kf = $fehler['kuerzel'] ?? null;
        $h .= feld('kuerzel', 'Kürzel (Adresse)', ['wert' => $eingabe !== null ? (string)$eingabe['kuerzel'] : va_zeile()['kuerzel'], 'fehler' => $kf, 'pflicht' => true, 'attr' => ['maxlength' => 40],
            'hilfe_html' => $kf !== null ? null : 'Die Veranstaltung ist unter <span class="mono">' . e(parse_url(url('/'), PHP_URL_HOST)) . '/' . e(va_zeile()['kuerzel']) . '</span> erreichbar. Kleinbuchstaben ohne Umlaute, Ziffern, Bindestrich.']);
    }
    if ($g === 'reihe') {
        $aktuell = va_reihe_von(va_id());
        $h .= feld('reihe_id', 'Reihe', ['typ' => 'auswahl', 'wert' => (string)($aktuell['id'] ?? 0), 'fehler' => $fehler['reihe_id'] ?? null,
            'optionen' => ['0' => 'einzeln (keine Reihe)'] + array_column(va_reihen(), 'name', 'id'),
            'attr' => ['disabled' => $konto['rolle'] !== 'betreiber'],
            'hilfe' => $konto['rolle'] === 'betreiber' ? 'Reihen verwaltest du unter System → Veranstaltungen.' : 'Die Reihe ändern BetreiberInnen.']);
    }
    foreach (VA_KATALOG as $k => $d) {
        if ($d['gruppe'] !== $g) {
            continue;
        }
        // Mit Fehler steht der Fehler an der Stelle des Hilfetexts
        $f = $fehler[$k] ?? null;
        $opt = ['wert' => $eingabe !== null ? (string)$eingabe[$k] : va_formularwert($k), 'fehler' => $f, 'hilfe' => $f === null ? (string)($d['hilfe'] ?? '') : '', 'pflicht' => !empty($d['pflicht'])];
        $h .= feld($k, $d['titel'], $opt + match ($d['typ']) {
            'datum' => ['typ' => 'date'],
            'zeit' => ['typ' => 'time', 'attr' => ['step' => 60]],
            'zeitpunkt' => ['typ' => 'datetime-local', 'attr' => ['step' => 60]],
            'zahl' => ['typ' => 'zahl', 'attr' => ['inputmode' => 'numeric', 'min' => (int)$d['min'], 'max' => (int)$d['max']]],
            'betrag' => ['attr' => ['inputmode' => 'decimal', 'maxlength' => 9]],
            'auswahl' => ['typ' => 'auswahl', 'optionen' => $d['optionen']],
            'liste' => ['typ' => 'textarea', 'klasse' => 'breit', 'attr' => ['rows' => 7]],
            default => ['attr' => ['maxlength' => (int)$d['max']] + ($d['attr'] ?? [])],
        });
    }
    return $h . '</div></div>' . knopfzeile($abbrechen, ['offen' => $mitMeldung]) . '</form>';
};

/** Zusammenfassung einer Gruppe (Bausteine als Chips). */
$zusammenfassung = function (string $g): string {
    $z = va_zusammenfassung($g);
    if ($g === 'bausteine') {
        return '<p class="aktionen">' . implode('', array_map(fn($x) => chip($x[1] === 'an' ? 'ok' : 'gesperrt', $x[0] . ($x[1] === 'an' ? '' : ': aus')), $z)) . '</p>';
    }
    return '<dl class="liste-def">' . implode('', array_map(fn($x) => '<div><dt>' . e($x[0]) . '</dt><dd>' . e($x[1]) . '</dd></div>', $z)) . '</dl>';
};

/** Eine Kachel: Kopfzeile mit „Bearbeiten“, Inhalt; $form = Formular im Popup ('' = nur ansehen). */
$kachelHtml = fn(string $id, string $titel, string $inhalt, string $form, bool $auf = false): string => kasten_auf('', ['tag' => 'section', 'klasse' => 'einst-kachel', 'attr' => ['id' => $id]])
    . ($form === '' ? '<div class="einst-kopf">' . kasten_titel($titel) . '</div>'
        : '<details class="einst-auf"' . ($auf ? ' open' : '') . ' name="einstellungen"><summary class="einst-kopf">' . kasten_titel($titel) . knopf('Bearbeiten', 'zweit klein', ['tag' => 'span', 'klasse' => 'einst-zu', 'attr' => ['aria-hidden' => 'true']])
            . '<span class="meta klein einst-offen">wird bearbeitet</span></summary>' . $form . '</details>')
    . '<div class="einst-zus">' . $inhalt . '</div>' . kasten_zu('section');

$kachel = fn(string $g): string => $kachelHtml($g, VA_GRUPPEN[$g][0], $zusammenfassung($g), $nurLesen ? '' : $formular($g, VA_GRUPPEN[$g][1]), $istOffen($g));

// Icon (AP-21, E-79): Bild in der Kachel, Hochladen und Entfernen im Popup
$icon = va_icon_datei('icon');
$iconBild = $icon !== null ? '<p><img class="einst-icon" src="/bild/' . e($icon) . '" alt="Icon der Veranstaltung" width="96" height="96"></p>'
    : '<p class="meta klein">Kein eigenes Icon: Im Browser-Tab steht der Gipfel von ' . MARKE_NAME . '.</p>';
$iconForm = '<form method="post" action="/team/einstellungen#icon" class="einst-form" autocomplete="off" enctype="multipart/form-data">' . csrf_feld() . versteckt_html(['aktion' => 'icon'])
    . '<div class="rollt stapel">' . $iconBild
    . ($icon !== null ? '<p>' . knopf('Icon entfernen', 'gefahr klein', ['attr' => ['name' => 'aktion', 'value' => 'icon_weg', 'formnovalidate' => true]]) . '</p>' : '')
    . feld('icon', $icon !== null ? 'Neues Icon' : 'Icon hochladen', ['typ' => 'file', 'pflicht' => true, 'attr' => ['accept' => 'image/png'],
        'hilfe' => 'PNG, quadratisch, mindestens ' . VA_ICON_MIN . ' × ' . VA_ICON_MIN . ' px (gern mit durchsichtigem Hintergrund). Steht auf den Seiten dieser Veranstaltung links oben vor dem Namen, ist ihr Symbol im Browser-Tab und auf dem Handy und steht mittig auf der Grundfarbe in der Vorschau geteilter Links.'])
    . '</div>' . knopfzeile($abbrechen, ['text' => 'Hochladen']) . '</form>';

$w = start_werte();
$startTitel = start_titel_html($w['start_titel']);

team_seite_kopf($konto, 'Einstellungen', '/team/einstellungen');
?>
<div class="einst-raster">
    <?= $kachel('veranstaltung') ?>
    <?= $kachel('bausteine') ?>
    <?= $kachelHtml('icon', 'Icon', $iconBild, $nurLesen ? '' : $iconForm) ?>
    <?= kasten_auf('', ['tag' => 'section', 'klasse' => 'einst-kachel einst-start', 'attr' => ['id' => 'startseite']]) ?>
        <div class="einst-kopf"><?= kasten_titel('Startseite') ?><?= knopf_link('/team/startseite', 'Zur Seite', 'zweit klein', ['attr' => ['aria-label' => 'Zur Seite Startseite']]) ?></div>
        <div class="einst-mini" aria-label="Kopf der Startseite">
            <?php if (($k = start_kicker_text($w['start_kicker'])) !== ''): ?><p class="kicker"><?= e($k) ?></p><?php endif; ?>
            <p class="titel"><?= $startTitel ?></p>
            <?php if ($w['start_unter'] !== ''): ?><p class="meta klein"><?= editor_html($w['start_unter'], 'inline') ?></p><?php endif; ?>
        </div>
        <p class="meta klein">Titel, Texte und Kacheln mit Vorschau für Handy, Tablet und Desktop.</p>
    <?= kasten_zu('section') ?>
    <?php foreach (array_slice(array_keys(VA_GRUPPEN), 2) as $g): ?>
    <?= $kachel($g) ?>
    <?php endforeach; ?>
</div>
<p class="meta klein">Zeiten in Ortszeit (Deutschland). Stichtage gelten bis einschließlich des genannten Tages.</p>
<?php
team_seite_fuss();
