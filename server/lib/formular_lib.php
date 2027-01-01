<?php
declare(strict_types=1);

/*
 * Helfer für Formulare und Seitenbausteine (AP-17 Unterpunkt 3, Review V-15
 * bis V-25). Jede Seite baut Felder, Aktionsknöpfe, Bestätigungen, Kacheln,
 * Chips, Filter und Leer-Hinweise hierüber; das Markup steht so nur an einer
 * Stelle. Die Vorlage für Aussehen und Varianten ist das Komponentenblatt
 * /team/komponenten (E-64).
 *
 * Alle Texte werden escaped, außer Optionen mit der Endung _html.
 */

/* ---- Attribute ------------------------------------------------------------ */

/**
 * Attribute als HTML: ['maxlength' => 80, 'readonly' => true, 'data-x' => 'y'].
 * true = Attribut ohne Wert, false/null = weglassen.
 */
function attr_html(array $attr): string
{
    $h = '';
    foreach ($attr as $k => $w) {
        if ($w === null || $w === false) {
            continue;
        }
        $h .= ' ' . $k . ($w === true ? '' : '="' . e($w) . '"');
    }
    return $h;
}

/* ---- Felder --------------------------------------------------------------- */

/**
 * Ein Formularfeld mit Label, Hilfe und Fehler (V-17), ein Markup überall:
 *
 *   <div class="feld"><label for="id">Label</label><div class="feld-innen"><input …><p class="hilfe" id="h-id">…</p><p class="feldfehler" id="f-id">…</p></div></div>
 *
 * Mit Fehler bekommt das Feld (bei radio die Gruppe) aria-invalid; aria-describedby zeigt auf Hilfe und Fehler.
 *
 * $opt:
 *   typ      text (Standard), email, zahl (type=number), passwort, auswahl, textarea,
 *            haken (Checkbox mit Text), radio, radio-reihe; sonst als type übernommen
 *            (date, time, datetime-local, search, url, tel …)
 *   wert     aktueller Wert (bei haken: bool)
 *   fehler   Fehlertext oder null
 *   hilfe    Hilfetext (escaped) | hilfe_html (roh)
 *   zusatz   grauer Zusatz im Label, z. B. „(freiwillig)“ | zusatz_html (roh)
 *   label_html  Label als HTML statt Text
 *   pflicht  true = required; bei radio an jedem Knopf, dazu aria-required an der Gruppe
 *   attr     weitere Attribute des Eingabeelements (maxlength, autocomplete, readonly, data-* …)
 *   id       id des Eingabeelements (Standard: name)
 *   klasse   weitere Klassen am Rahmen; rahmen_id: id am Rahmen (z. B. sonst-feld);
 *            rahmen_attr: weitere Attribute am Rahmen (z. B. data-fuer)
 *   sr       true = Label nur für Screenreader (Filterzeilen)
 *   optionen bei auswahl/radio: [wert => text]; die Schlüssel sind immer die Werte,
 *            auch bei 0, 1, 2 … (keine Vermutung, ob eine Liste gemeint ist)
 *   liste    bei auswahl/radio statt optionen: Werte, die zugleich der Text sind
 *            (z. B. Berufsgruppen); hängt sich hinter optionen an
 *   leer     bei auswahl: Text einer leeren ersten Option, z. B. „Bitte wählen“
 *   ohne_rahmen  true = nur Label und Element ohne <div class="feld"> (z. B. in Filterzeilen)
 */
function feld(string $name, string $label, array $opt = []): string
{
    $typ = (string)($opt['typ'] ?? 'text');
    $id = (string)($opt['id'] ?? $name);
    $fehler = $opt['fehler'] ?? null;
    $fehler = $fehler === null || $fehler === '' ? null : (string)$fehler;
    $hilfe = isset($opt['hilfe_html']) ? (string)$opt['hilfe_html'] : (isset($opt['hilfe']) && $opt['hilfe'] !== '' ? e($opt['hilfe']) : '');
    $beschrieben = array_filter([$hilfe !== '' ? 'h-' . $id : null, $fehler !== null ? 'f-' . $id : null]);
    $aria = ($fehler !== null ? ['aria-invalid' => 'true'] : []) + ($beschrieben !== [] ? ['aria-describedby' => implode(' ', $beschrieben)] : []);
    $labelText = isset($opt['label_html']) ? (string)$opt['label_html'] : e($label);
    $zusatz = isset($opt['zusatz_html']) ? ' <span class="meta">' . $opt['zusatz_html'] . '</span>' : (isset($opt['zusatz']) && $opt['zusatz'] !== '' ? ' <span class="meta">' . e($opt['zusatz']) . '</span>' : '');
    $attr = (array)($opt['attr'] ?? []);
    $pflicht = !empty($opt['pflicht']);
    $unten = ($hilfe !== '' ? '<p class="hilfe" id="h-' . e($id) . '">' . $hilfe . '</p>' : '')
        . ($fehler !== null ? '<p class="feldfehler" id="f-' . e($id) . '">' . e($fehler) . '</p>' : '');
    $rahmen = static function (string $innen, string $tag = 'div', array $mehr = []) use ($opt): string {
        if (!empty($opt['ohne_rahmen'])) {
            return $innen;
        }
        $klasse = trim('feld ' . ($opt['klasse'] ?? ''));
        return '<' . $tag . ' class="' . e($klasse) . '"' . (isset($opt['rahmen_id']) ? ' id="' . e($opt['rahmen_id']) . '"' : '') . attr_html((array)($opt['rahmen_attr'] ?? []) + $mehr) . '>' . $innen . '</' . $tag . '>';
    };
    // Ausdrücklich statt geraten (Reihe-Fehler auf Staging): optionen = [wert => text], liste = Werte als Text
    $optionen = (array)($opt['optionen'] ?? []);
    foreach ((array)($opt['liste'] ?? []) as $w) {
        $optionen[(string)$w] = (string)$w;
    }

    if ($typ === 'haken') {
        $html = '<label class="haken"><input type="checkbox" name="' . e($name) . '" value="' . e($opt['wert_haken'] ?? '1') . '"'
            . (!empty($opt['wert']) ? ' checked' : '') . attr_html(['id' => isset($opt['id']) ? $id : null] + $attr + $aria) . '><span>' . $labelText . '</span></label>';
        return $html . $unten;
    }
    if ($typ === 'radio' || $typ === 'radio-reihe') {
        $wert = (string)($opt['wert'] ?? '');
        $html = '<legend>' . $labelText . $zusatz . '</legend><div class="wahl' . ($typ === 'radio-reihe' ? ' wahl-reihe' : '') . '">';
        foreach ($optionen as $w => $t) {
            $html .= '<label><input type="radio" name="' . e($name) . '" value="' . e($w) . '"' . ((string)$w === $wert ? ' checked' : '') . attr_html($attr + ['required' => $pflicht]) . '><span>' . e($t) . '</span></label>';
        }
        // Pflicht und Fehler gelten für die ganze Gruppe; aria-invalid gibt es nur an radiogroup, nicht am einzelnen Knopf
        $gruppe = $pflicht || $fehler !== null ? ['role' => 'radiogroup', 'aria-required' => $pflicht ? 'true' : null] : [];
        return $rahmen($html . '</div>' . $unten, 'fieldset', $gruppe + $aria);
    }

    $label = '<label' . (!empty($opt['sr']) ? ' class="sr"' : '') . ' for="' . e($id) . '">' . $labelText . $zusatz . '</label>';
    $basis = ['id' => $id, 'name' => $name];
    if ($typ === 'auswahl') {
        $wert = (string)($opt['wert'] ?? '');
        $h = '<select' . attr_html($basis + ['required' => $pflicht] + $attr + $aria) . '>';
        if (isset($opt['leer'])) {
            $h .= '<option value="">' . e($opt['leer']) . '</option>';
        }
        foreach ($optionen as $w => $t) {
            $h .= '<option value="' . e($w) . '"' . ((string)$w === $wert ? ' selected' : '') . '>' . e($t) . '</option>';
        }
        $element = $h . '</select>';
    } elseif ($typ === 'textarea') {
        $element = '<textarea' . attr_html($basis + ['required' => $pflicht] + $attr + $aria) . '>' . e($opt['wert'] ?? '') . '</textarea>';
    } else {
        $type = ['zahl' => 'number', 'passwort' => 'password'][$typ] ?? $typ;
        $wert = $opt['wert'] ?? null;
        // value vor den übrigen Attributen (… value="x" readonly), wie im bisherigen Markup
        $element = '<input' . attr_html($basis + ['type' => $type] + ($type === 'password' || $wert === null ? [] : ['value' => (string)$wert])
            + $attr + ['required' => $pflicht] + $aria) . '>';
    }
    // Ohne Rahmen (Filterzeilen) auch ohne den inneren Teil
    return !empty($opt['ohne_rahmen']) ? $label . $element . $unten : $rahmen($label . '<div class="feld-innen">' . $element . $unten . '</div>');
}

/**
 * Wert für ein Feld: nach einem abgeschickten Formular die Eingabe, sonst der
 * gespeicherte Datensatz (V-17). Nie escaped – das macht feld().
 */
function wert(array $eingabe, array $datensatz, string $k): string
{
    $quelle = $eingabe !== [] ? $eingabe : $datensatz;
    $w = $quelle[$k] ?? '';
    return is_scalar($w) ? (string)$w : '';
}

/**
 * Die Profilfelder einer Person (V-16, ersetzt fünf Kopien): Vor- und Nachname,
 * E-Mail, Berufsgruppe, Institution, sonstige Berufsgruppe, EFN.
 *
 * $opt:
 *   email        'frei' (Standard) | 'fest' (nur lesen) | 'ohne'
 *   email_hilfe  Hilfetext unter der Adresse
 *   pflicht      true = required an den Pflichtfeldern (öffentliche Anmeldung)
 *   cme          false = ohne EFN-Feld
 *   hinweise     false = ohne „(freiwillig)“ und EFN-Hilfe (Team trägt für andere ein)
 *   autocomplete false = ohne autocomplete (Team trägt für andere ein)
 */
function profil_felder_html(array $werte, array $fehler, array $opt = []): string
{
    $email = $opt['email'] ?? 'frei';
    $pflicht = !empty($opt['pflicht']);
    $hinweise = $opt['hinweise'] ?? true;
    $auto = $opt['autocomplete'] ?? true;
    $gruppen = va_liste('berufsgruppen');
    $f = fn(string $k) => $fehler[$k] ?? null;
    $w = fn(string $k) => is_scalar($werte[$k] ?? null) ? (string)$werte[$k] : '';
    $ac = fn(string $wert) => $auto ? $wert : null;

    $h = '<div class="paar">'
        . feld('vorname', 'Vorname', ['wert' => $w('vorname'), 'fehler' => $f('vorname'), 'pflicht' => $pflicht, 'attr' => ['autocomplete' => $ac('given-name'), 'maxlength' => 80]])
        . feld('nachname', 'Nachname', ['wert' => $w('nachname'), 'fehler' => $f('nachname'), 'pflicht' => $pflicht, 'attr' => ['autocomplete' => $ac('family-name'), 'maxlength' => 80]])
        . '</div>';
    if ($email !== 'ohne') {
        $h .= feld('email', 'E-Mail', ['typ' => 'email', 'wert' => $w('email'), 'fehler' => $f('email'), 'hilfe' => (string)($opt['email_hilfe'] ?? ''),
            'pflicht' => $pflicht && $email === 'frei',
            'attr' => $email === 'fest' ? ['readonly' => true] : ['autocomplete' => $ac('email'), 'maxlength' => 190]]);
    }
    $h .= '<div class="paar">'
        . feld('berufsgruppe', 'Berufsgruppe', ['typ' => 'auswahl', 'liste' => $gruppen, 'leer' => 'Bitte wählen', 'wert' => $w('berufsgruppe'),
            'fehler' => $f('berufsgruppe'), 'pflicht' => $pflicht, 'attr' => ['data-efn-gruppe' => $gruppen[0] ?? '']])
        . feld('institution', 'Klinik / Institution', ['wert' => $w('institution'), 'fehler' => $f('institution'), 'pflicht' => $pflicht,
            'attr' => ['autocomplete' => $ac('organization'), 'maxlength' => 160]])
        . '</div>'
        . feld('beruf_sonstige', 'Sonstige – welche?', ['wert' => $w('beruf_sonstige'), 'fehler' => $f('beruf_sonstige'), 'rahmen_id' => 'sonst-feld',
            'zusatz' => $hinweise ? '(freiwillig)' : '', 'attr' => ['maxlength' => 80]]);
    if ($opt['cme'] ?? true) {
        $h .= feld('efn', 'EFN', ['wert' => $w('efn'), 'fehler' => $f('efn'), 'rahmen_id' => 'efn-feld',
            'zusatz' => $hinweise ? '(nur für ' . ($gruppen[0] ?? 'ÄrztInnen') . ', freiwillig, für die Fortbildungspunkte)' : '',
            'hilfe' => $hinweise ? 'Die einheitliche Fortbildungsnummer (15 Ziffern) steht auf deinem Fortbildungsausweis. Kannst du auch später nachtragen.' : '',
            'attr' => ['inputmode' => 'numeric', 'autocomplete' => $ac('off'), 'maxlength' => 20]]);
    }
    return $h;
}

/**
 * Feld „Darf diese Veranstaltungen bearbeiten“ (Team-Konten: Anlegen und Bearbeiten, gleicher
 * Baustein; Variante C, Admin 2026-12-02): „Alle“ oder „Nur ausgewählte“, darunter je Reihe eine
 * Zeile mit Haken für die ganze Reihe und Knopf zum Aufklappen ihrer Veranstaltungen, am Ende
 * „Ohne Reihe“. Abgeschlossene Veranstaltungen fehlen (va_rechte_auswahl). Felder: umfang,
 * reihe[], va[] (Prüfung: va_rechte_pruefen). Ohne JavaScript ist alles aufgeklappt; rechte.js
 * klappt zu, setzt den Stand je Reihe und hakt die Veranstaltungen einer gewählten Reihe gesperrt mit an.
 *
 * $werte  null = nichts gewählt (neues Konto), sonst ['alle' => bool, 'reihen' => int[], 'va' => int[]]
 * $opt    'rolle_feld' => id des Rollen-Auswahlfelds: bei BetreiberIn blendet rechte.js das Feld aus
 *         'behalten'   => Veranstaltungen (Zeilen aus va_alle), deren Recht unsichtbar erhalten bleibt (abgeschlossene)
 *         'versteckt'  => true = anfangs ausgeblendet (BetreiberIn gewählt)
 */
function feld_va_rechte(string $id, ?array $werte, ?string $fehler = null, array $opt = []): string
{
    $auswahl = va_rechte_auswahl();
    $alle = $werte !== null && !empty($werte['alle']);
    $reihen = $werte === null ? [] : array_map('intval', $werte['reihen'] ?? []);
    $ids = $werte === null ? [] : array_map('intval', $werte['va'] ?? []);
    $teil = $werte !== null && !$alle;
    $vaZeile = function (array $v, int $rid) use ($ids, $reihen): string {
        $ueber = $rid > 0 && in_array($rid, $reihen, true);
        return '<label class="haken"><input type="checkbox" name="va[]" value="' . $v['id'] . '" data-reihe="' . $rid . '"' . (in_array($v['id'], $ids, true) || $ueber ? ' checked' : '') . '>'
            . '<span>' . e($v['name']) . ' ' . chip(VA_STATUS_CHIP[$v['status']] ?? 'offen', VA_STATUS[$v['status']] ?? $v['status'])
            . '<br><span class="mono klein meta">' . e($v['kuerzel']) . '</span> <span class="va-rechte-ueber"' . ($ueber ? '' : ' hidden') . '>· über die Reihe</span></span></label>';
    };
    $auf = fn(string $innen) => '<button type="button" class="va-rechte-auf" aria-expanded="true" aria-controls="' . e($innen) . '" hidden><span class="va-rechte-stand"></span>' . icon('keyboard_arrow_down', 16) . '</button>';
    $h = '';
    foreach ($auswahl['reihen'] as $r) {
        $innen = $id . '-r' . $r['id'];
        $h .= '<div class="va-rechte-gruppe" data-gruppe="' . $r['id'] . '" data-anzahl="' . count($r['va']) . '"><div class="va-rechte-kopf">'
            . '<label class="va-rechte-reihe"><input type="checkbox" name="reihe[]" value="' . $r['id'] . '"' . (in_array($r['id'], $reihen, true) ? ' checked' : '') . '><span>Reihe ' . e($r['name']) . '</span></label>'
            . $auf($innen) . '</div><div class="va-rechte-innen" id="' . e($innen) . '">'
            . '<p class="meta klein">Haken an der Reihe: alle ihre Veranstaltungen, auch künftige, und ihr Newsletter.</p>'
            . ($r['va'] === [] ? '<p class="meta klein">Zurzeit keine laufende Veranstaltung.</p>' : implode('', array_map(fn($v) => $vaZeile($v, $r['id']), $r['va'])))
            . '</div></div>';
    }
    if ($auswahl['ohne'] !== []) {
        $innen = $id . '-ohne';
        $h .= '<div class="va-rechte-gruppe" data-gruppe="0" data-anzahl="' . count($auswahl['ohne']) . '"><div class="va-rechte-kopf"><span class="va-rechte-ohne">Ohne Reihe</span>' . $auf($innen) . '</div>'
            . '<div class="va-rechte-innen" id="' . e($innen) . '">' . implode('', array_map(fn($v) => $vaZeile($v, 0), $auswahl['ohne'])) . '</div></div>';
    }
    $attr = ['class' => 'feld va-rechte' . ($alle ? ' alle' : ''), 'id' => $id, 'data-rolle-feld' => $opt['rolle_feld'] ?? null, 'hidden' => !empty($opt['versteckt'])]
        + ($fehler !== null ? ['aria-describedby' => 'f-' . $id] : []);
    return '<fieldset' . attr_html($attr) . '><legend>Darf diese Veranstaltungen bearbeiten</legend>'
        . '<label class="haken"><input type="radio" name="umfang" value="alle"' . ($alle ? ' checked' : '') . '><span><strong>Alle</strong>, auch künftige</span></label>'
        . '<label class="haken"><input type="radio" name="umfang" value="auswahl"' . ($teil ? ' checked' : '') . '><span><strong>Nur ausgewählte</strong> Reihen und Veranstaltungen:</span></label>'
        . '<div class="va-rechte-liste">' . $h . '</div>'
        . (!empty($opt['behalten']) ? '<p class="hilfe">Bleibt außerdem erhalten (abgeschlossen): ' . e(implode(', ', array_column($opt['behalten'], 'name'))) . '.</p>' : '')
        . ($fehler !== null ? '<p class="feldfehler" id="f-' . e($id) . '">' . e($fehler) . '</p>' : '')
        . '</fieldset>';
}

/* ---- Knopf und Kasten (AP-27) --------------------------------------------- */

/** Arten eines Knopfs: '' = Haupt-Knopf (Akzent gefüllt), sonst Rahmen, Anmelden oder folgenreich (gefahr). */
const KNOPF_ARTEN = ['zweit', 'haupt', 'gefahr'];
/** Aktionen, die wie ein Link aussehen (für aktion_knopf und bestaetigung_html). */
const KNOPF_ALS_LINK = ['klein-link', 'link-knopf'];
/** Arten eines Kastens; '' = Standardfläche. */
const KASTEN_ARTEN = ['akzent' => 'akzent-kasten', 'gefahr' => 'gefahr-kasten'];

/**
 * Klassen eines Knopfs aus seiner Art: '', 'zweit', 'haupt', 'gefahr', dazu
 * 'klein' (z. B. 'zweit klein').
 */
function knopf_klasse(string $art, string $klasse = ''): string
{
    if (in_array($art, KNOPF_ALS_LINK, true)) {
        return trim($art . ' ' . $klasse);
    }
    $teile = array_values(array_diff(explode(' ', $art), ['']));
    if (array_diff($teile, KNOPF_ARTEN, ['klein']) !== []) {
        throw new InvalidArgumentException('Knopf-Art unbekannt: ' . $art);
    }
    return trim(implode(' ', ['knopf', ...$teile]) . ' ' . $klasse);
}

/**
 * Knopf im Formular oder für Skripte: knopf('Speichern'), knopf('Löschen', 'gefahr').
 * $opt: html (Inhalt roh statt $text), typ (submit | button), klasse (weitere
 * Klassen), attr (weitere Attribute), tag 'summary' (Auslöser in <details>)
 * oder 'span' (nur Schild in einem <summary>, das selbst klickbar ist),
 * gesperrt (true = nur Text, nicht bedienbar).
 */
function knopf(string $text, string $art = '', array $opt = []): string
{
    $gesperrt = !empty($opt['gesperrt']);
    $tag = $gesperrt ? 'span' : (string)($opt['tag'] ?? 'button');
    $attr = $gesperrt ? ['aria-disabled' => 'true'] : ($tag === 'button' ? ['type' => $opt['typ'] ?? 'submit'] : []);
    return '<' . $tag . attr_html(['class' => knopf_klasse($art, trim(($opt['klasse'] ?? '') . ($gesperrt ? ' gesperrt' : '')))] + $attr + ($opt['attr'] ?? [])) . '>'
        . ($opt['html'] ?? e($text)) . '</' . $tag . '>';
}

/** Link, der wie ein Knopf aussieht: knopf_link('/anmelden', 'Zur Anmeldung', 'haupt'). $opt: html, klasse, attr. */
function knopf_link(string $ziel, string $text, string $art = '', array $opt = []): string
{
    return '<a' . attr_html(['class' => knopf_klasse($art, (string)($opt['klasse'] ?? '')), 'href' => $ziel] + ($opt['attr'] ?? [])) . '>'
        . ($opt['html'] ?? e($text)) . '</a>';
}

/**
 * Kasten öffnen; schließen immer mit kasten_zu(). $art: '', 'akzent' oder
 * 'gefahr'. $opt: tag (Standard div), klasse (weitere Klassen), attr.
 */
function kasten_auf(string $art = '', array $opt = []): string
{
    if ($art !== '' && !isset(KASTEN_ARTEN[$art])) {
        throw new InvalidArgumentException('Kasten-Art unbekannt: ' . $art);
    }
    $klasse = implode(' ', array_filter(['kasten', KASTEN_ARTEN[$art] ?? '', (string)($opt['klasse'] ?? '')]));
    return '<' . ($opt['tag'] ?? 'div') . attr_html(['class' => $klasse] + ($opt['attr'] ?? [])) . '>';
}

/** Kasten schließen; $tag wie bei kasten_auf(). */
function kasten_zu(string $tag = 'div'): string
{
    return '</' . $tag . '>';
}

/** Überschrift im Kasten. $opt: stufe (2, Standard, oder 3), id. */
function kasten_titel(string $text, array $opt = []): string
{
    $h = 'h' . (int)($opt['stufe'] ?? 2);
    return '<' . $h . attr_html(['class' => 'zwischen kasten-titel', 'id' => $opt['id'] ?? null]) . '>' . e($text) . '</' . $h . '>';
}

/**
 * Kachel der Einstellungen (AP-18, AP-31): Kopfzeile mit „Bearbeiten“, darunter der
 * Inhalt; $form = Formular (.einst-form) im Popup, '' = nur ansehen. $auf: offen
 * ausliefern (nach einem Fehler). Gehört in ein .einst-raster.
 */
function kasten_einstellung_html(string $id, string $titel, string $inhalt, string $form, bool $auf = false): string
{
    return kasten_auf('', ['tag' => 'section', 'klasse' => 'einst-kachel', 'attr' => ['id' => $id]])
        . ($form === '' ? '<div class="einst-kopf">' . kasten_titel($titel) . '</div>'
            : '<details class="einst-auf"' . ($auf ? ' open' : '') . ' name="einstellungen"><summary class="einst-kopf">' . kasten_titel($titel) . knopf('Bearbeiten', 'zweit klein', ['tag' => 'span', 'klasse' => 'einst-zu', 'attr' => ['aria-hidden' => 'true']])
                . '<span class="meta klein einst-offen">wird bearbeitet</span></summary>' . $form . '</details>')
        . '<div class="einst-zus">' . $inhalt . '</div>' . kasten_zu('section');
}

/* ---- Tabelle (AP-27) ------------------------------------------------------- */

/** Arten einer Tabelle: '' = immer Tabelle, 'karten' = unter 1000 px je Zeile eine Karte, 'immer' = in jeder Breite Karten. */
const TABELLE_ARTEN = ['' => 't', 'karten' => 't karten', 'immer' => 't karten karten-immer'];

/**
 * Tabelle öffnen (Rahmen, Kopfzeile, tbody); schließen mit tabelle_zu().
 * $spalten: 'Text', 'Text' => 'klasse', ['html' => roh] oder null (weglassen);
 * [] = ohne Kopfzeile. Zellen bekommen data-label="Spalte" für die Karten.
 * $opt: klasse (weitere Klassen), rahmen_klasse, ohne_rahmen (true = ohne
 * Rahmen zum Scrollen; dann tabelle_zu(true)).
 */
function tabelle_auf(array $spalten, string $art = 'karten', array $opt = []): string
{
    if (!isset(TABELLE_ARTEN[$art])) {
        throw new InvalidArgumentException('Tabellen-Art unbekannt: ' . $art);
    }
    $kopf = '';
    foreach ($spalten as $text => $s) {
        if ($s !== null) {
            $kopf .= is_string($text) ? '<th class="' . e($s) . '">' . e($text) . '</th>' : '<th>' . (is_array($s) ? $s['html'] : e($s)) . '</th>';
        }
    }
    return (empty($opt['ohne_rahmen']) ? '<div class="' . e(trim('tabelle-wrap ' . ($opt['rahmen_klasse'] ?? ''))) . '">' : '')
        . '<table class="' . e(trim(TABELLE_ARTEN[$art] . ' ' . ($opt['klasse'] ?? ''))) . '">'
        . ($kopf !== '' ? '<thead><tr>' . $kopf . '</tr></thead>' : '') . '<tbody>';
}

/** Tabelle schließen; $ohneRahmen wie bei tabelle_auf(). */
function tabelle_zu(bool $ohneRahmen = false): string
{
    return '</tbody></table>' . ($ohneRahmen ? '' : '</div>');
}

/* ---- Aktionen und Bestätigungen ------------------------------------------- */

/** Versteckte Felder: ['a' => 12, 'q' => ''] (null wird weggelassen). */
function versteckt_html(array $felder): string
{
    $h = '';
    foreach ($felder as $k => $w) {
        if ($w !== null) {
            $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($w) . '">';
        }
    }
    return $h;
}

/**
 * Formular mit einem Knopf (V-20): POST an $ziel mit CSRF, aktion und den
 * versteckten Feldern. $art wie bei knopf(), dazu 'klein-link' und 'link-knopf'. $opt: text_html (Knopf-Inhalt roh), form_klasse, vor_html
 * (vor dem Knopf, z. B. ein Chip), titel (title-Attribut des Knopfs).
 */
function aktion_knopf(string $ziel, string $aktion, array $felder, string $text, string $art = 'zweit klein', array $opt = []): string
{
    return '<form method="post" action="' . e($ziel) . '"' . (isset($opt['form_klasse']) ? ' class="' . e($opt['form_klasse']) . '"' : '') . '>'
        . csrf_feld() . versteckt_html(['aktion' => $aktion] + $felder) . ($opt['vor_html'] ?? '')
        . knopf($text, $art, ['html' => $opt['text_html'] ?? null, 'attr' => ['title' => $opt['titel'] ?? null]]) . '</form>';
}

/**
 * Nachfrage vor einer Aktion (V-19): <details class="bestaetigen"> mit
 * Formular; basis.js macht daraus den einheitlichen Dialog.
 *
 *   $knopf  Text des Auslösers (Menüpunkte, die einen Dialog öffnen, enden auf „…“)
 *   $frage  Text im Dialog (escaped) – roh über $opt['frage_html']; '' = ohne
 *   $jaText Text des Ja-Knopfs, z. B. „Ja, löschen“ (betrieb.md Abschnitt 21 K-f)
 *   $felder versteckte Felder, mindestens 'aktion'
 *
 * $opt:
 *   ziel        Formularziel (Standard: aktueller Pfad)
 *   art         gefahr (Standard) | bestaetigen | info – Aufgabe des Dialogs
 *   titel       Überschrift im Dialog (Standard in basis.js: Auslöser mit „?“)
 *   ausloeser   id eines anderen Knopfs, der den Dialog öffnet
 *   knopfklasse Art des Auslösers wie bei aktion_knopf() (Standard: 'zweit klein')
 *   ja_klasse   Art des Ja-Knopfs (Standard: folgenreich → 'gefahr', sonst '')
 *   klasse      weitere Klassen am details (inline-details, gefahrzone, senden)
 *   inhalt_html weiteres HTML vor dem Ja-Knopf (Felder, Haken)
 *   vor_frage   true = inhalt_html vor der Frage statt danach
 *   offen       true = gleich offen (z. B. nach einem Fehler)
 *   im_formular true = ohne eigenes <form>, Ja-Knopf sendet name="aktion" im umgebenden Formular
 *   knopf_id    id am Auslöser
 */
function bestaetigung_html(string $knopf, string $frage, string $jaText, array $felder = [], array $opt = []): string
{
    $art = (string)($opt['art'] ?? 'gefahr');
    $frageHtml = isset($opt['frage_html']) ? (string)$opt['frage_html'] : ($frage !== '' ? e($frage) : '');
    $frageHtml = $frageHtml !== '' ? '<p>' . $frageHtml . '</p>' : '';
    $inhalt = (string)($opt['inhalt_html'] ?? '');
    $mitte = !empty($opt['vor_frage']) ? $inhalt . $frageHtml : $frageHtml . $inhalt;
    $jaKlasse = (string)($opt['ja_klasse'] ?? ($art === 'gefahr' ? 'gefahr' : ''));
    $h = '<details class="' . e(trim('bestaetigen ' . ($opt['klasse'] ?? ''))) . '"'
        . ($art !== 'gefahr' ? ' data-art="' . e($art) . '"' : '')
        . (isset($opt['ausloeser']) ? ' data-ausloeser="' . e($opt['ausloeser']) . '"' : '')
        . (isset($opt['titel']) ? ' data-titel="' . e($opt['titel']) . '"' : '')
        . (!empty($opt['offen']) ? ' open' : '') . '>'
        . knopf($knopf, $opt['knopfklasse'] ?? 'zweit klein', ['tag' => 'summary', 'html' => $opt['knopf_html'] ?? null, 'attr' => ['id' => $opt['knopf_id'] ?? null]]);
    if (!empty($opt['im_formular'])) {
        $aktion = (string)($felder['aktion'] ?? '');
        return $h . '<div class="bestaetigen-feld">' . $mitte . knopf($jaText, $jaKlasse, ['attr' => ['name' => 'aktion', 'value' => $aktion]]) . '</div></details>';
    }
    $ziel = (string)($opt['ziel'] ?? strtok((string)($_SERVER['REQUEST_URI'] ?? '/'), '?'));
    return $h . '<form method="post" action="' . e($ziel) . '">' . csrf_feld() . versteckt_html($felder)
        . $mitte . knopf($jaText, $jaKlasse) . '</form></details>';
}

/**
 * Feste Knopfzeile einer Schublade oder eines Popups (AP-31): Speichern, Abbrechen, „Noch nicht
 * gespeichert“, rechts außen z. B. Löschen. Sie steht hinter dem Bereich, der scrollt (.rollt).
 * basis.js vergleicht die Felder des Formulars mit dem Stand beim Laden: Mit Änderungen wird
 * „Speichern“ hervorgehoben, und Schließen fragt nach.
 * Das Formular braucht autocomplete="off": Sonst setzt Firefox beim Neuladen alte Eingaben ein,
 * und die gälten dann als gespeichert.
 *   $abbrechen HTML des zweiten Knopfs (Link oder Absende-Knopf)
 *
 * $opt:
 *   text        Text des ersten Knopfs (Standard „Speichern“)
 *   form        id des Formulars, wenn die Zeile außerhalb davon steht
 *   rechts_html Knopf rechts außen; auf dem Handy ausgeblendet, damit die Zeile niedrig bleibt
 *   offen       true = Eingaben sind schon ungespeichert (nach einem Fehler)
 */
function knopfzeile(string $abbrechen, array $opt = []): string
{
    return '<div' . attr_html(['class' => 'aktionen knopfzeile', 'data-ungespeichert' => !empty($opt['offen']) ? true : null]) . '>'
        . knopf($opt['text'] ?? 'Speichern', '', ['attr' => ['form' => $opt['form'] ?? null]]) . $abbrechen
        . '<span class="klein knopfzeile-stand" role="status"></span>' . ($opt['rechts_html'] ?? '') . '</div>';
}

/* ---- Bausteine ------------------------------------------------------------ */

/** Kachel mit Zahl (V-22). $link: [href, text]; $zusatzHtml am Ende (z. B. ein Knopf, AP-24). */
function kachel(string $label, string|int $zahl, string $meta = '', ?array $link = null, string $zusatzHtml = ''): string
{
    return '<div class="kachel"><div class="lbl">' . e($label) . '</div><div class="zahl">' . e($zahl) . '</div>'
        . ($meta !== '' ? '<p class="meta klein">' . e($meta) . '</p>' : '')
        . ($link !== null ? '<p><a href="' . e($link[0]) . '">' . e($link[1]) . '</a></p>' : '') . $zusatzHtml . '</div>';
}

/**
 * Waagrechter Balken als SVG, $teil von $ganz (höchstens voll); die Zahl steht
 * als Text daneben. Breite als SVG-Attribut, weil die CSP kein style="…" erlaubt.
 * $opt: klasse, titel (Text beim Zeigen), ohne_grund (true = nur der Wert).
 */
function balken_html(float $teil, float $ganz, array $opt = []): string
{
    $rechteck = fn(float $breite, string $klasse) => '<rect x="0" y="1" width="' . $breite . '" height="8" class="' . $klasse . '"/>';
    return '<svg class="' . e(trim('balken-svg ' . ($opt['klasse'] ?? ''))) . '" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true">'
        . (isset($opt['titel']) ? '<title>' . e($opt['titel']) . '</title>' : '')
        . (empty($opt['ohne_grund']) ? $rechteck(100, 'balken-grund') : '')
        . $rechteck($ganz > 0 ? min(100, round(100 * $teil / $ganz, 2)) : 0, 'balken-wert') . '</svg>';
}

/** Ton der Chips je Status (V-23). */
const VA_STATUS_CHIP = ['aktuell' => 'ok', 'entwurf' => 'offen', 'abgeschlossen' => 'gesperrt'];
const PLATZ_STATUS_CHIP = ['fest' => 'ok', 'warte' => 'wl', 'angebot' => 'offen'];
const RM_STATUS_CHIP = ['entwurf' => 'offen', 'geplant' => 'offen', 'versand' => 'offen', 'gesendet' => 'ok', 'abgebrochen' => 'gesperrt'];
const ANM_STATUS_CHIP = ['bestaetigt' => 'ok', 'unbestaetigt' => 'offen'];
const BETRIEB_AMPEL_CHIP = ['ok' => 'ok', 'warnung' => 'warnung', 'fehler' => 'fehler'];

/** Chip (Etikett) mit Ton: ok, offen, wl, gesperrt, warnung, fehler, rolle, rolle-leise; $titel als title-Attribut. */
function chip(string $ton, string $text, string $titel = ''): string
{
    return '<span' . attr_html(['class' => 'chip ' . $ton, 'title' => $titel !== '' ? $titel : null]) . '>' . e($text) . '</span>';
}

/** Ein Filter als Knopf: gefüllt, wenn er gilt ($an), sonst Ring; $zahl dahinter in Mono. */
function filter_knopf(string $ziel, string $text, string|int|null $zahl, bool $an): string
{
    return knopf_link($ziel, $text, $an ? 'klein' : 'zweit klein', [
        'html' => e($text) . ($zahl !== null ? ' <span class="mono">' . e($zahl) . '</span>' : ''),
        'attr' => ['aria-current' => $an ? 'true' : null],
    ]);
}

/**
 * Filter als Knopfreihe (V-21): $optionen [schluessel => text] oder
 * [schluessel => [text, zahl]]; $href(schluessel) liefert den Link.
 */
function filter_chips(array $optionen, string $aktiv, callable $href, string $label = 'Filter'): string
{
    $h = '<div class="filter" role="group" aria-label="' . e($label) . '">';
    foreach ($optionen as $k => $t) {
        [$text, $zahl] = is_array($t) ? [$t[0], $t[1] ?? null] : [$t, null];
        $an = (string)$k === $aktiv;
        $h .= filter_knopf($href((string)$k), $text, $zahl, $an);
    }
    return $h . '</div>';
}

/**
 * Filterzeile (V-21): GET-Formular mit Suche, Auswahlfeldern und Knopf.
 *
 * $opt:
 *   ziel       Pfad (Pflicht)
 *   suche      true = role="search"
 *   versteckt  [name => wert] (null und '' fallen weg)
 *   felder     HTML der Felder (über feld(…, ['sr' => true, 'ohne_rahmen' => true]))
 *   knopf      Text des Knopfs (Standard „Suchen“); '' = ohne
 *   nach_html  HTML nach dem Knopf (z. B. ein Link)
 */
function filter_leiste(array $opt): string
{
    $versteckt = array_filter((array)($opt['versteckt'] ?? []), fn($w) => $w !== null && $w !== '');
    $knopf = (string)($opt['knopf'] ?? 'Suchen');
    return '<form class="filterzeile" method="get" action="' . e($opt['ziel']) . '"' . (!empty($opt['suche']) ? ' role="search"' : '') . '>'
        . versteckt_html($versteckt) . ($opt['felder'] ?? '')
        . ($knopf !== '' ? knopf($knopf, 'zweit klein') : '')
        . ($opt['nach_html'] ?? '') . '</form>';
}

/**
 * Hinweis für eine leere Liste (V-25). $was ohne Punkt: „Keine $was“ (mit
 * $gefiltert „… in dieser Auswahl“); endet $was auf einen Punkt, gilt es als
 * ganzer Satz.
 */
function leer_hinweis(string $was, bool $gefiltert = false): string
{
    $text = str_ends_with($was, '.') ? $was : 'Keine ' . $was . ($gefiltert ? ' in dieser Auswahl' : '') . '.';
    return '<p class="hinweis-leer">' . e($text) . '</p>';
}

/**
 * Seitenkopf öffentlicher Seiten (V-24): Kicker, Titel, Einleitung. Mit
 * $offen = true bleibt der Rahmen offen (die Seite schließt ihn nach weiterem
 * Inhalt mit </div>).
 */
function seiten_kopfzeile(string $titel, string $kicker = '', string $text = '', bool $offen = false): string
{
    return '<div class="innen seitenkopf">' . ($kicker !== '' ? '<p class="kicker">' . e($kicker) . '</p>' : '')
        . '<h1 class="titel">' . e($titel) . '</h1>' . ($text !== '' ? '<p class="text">' . e($text) . '</p>' : '')
        . ($offen ? '' : '</div>');
}

/* ---- Seitenablauf (POST/Redirect/GET) -------------------------------------- */

/** Ob die Anfrage ein POST ist; prüft dann gleich das CSRF-Token (bricht sonst ab). */
function ist_post(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return false;
    }
    csrf_pruefen();
    return true;
}

/**
 * Formular abgeschickt, aber die Sitzung dazu ist abgelaufen (30 Minuten Pause)?
 * Öffentliche Formulare zeigen dann die Eingaben noch einmal, statt sie mit 403
 * zu verlieren (E-109). Geändert wird dabei nichts. Vor ist_post() fragen.
 */
function post_abgelaufen(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $_POST !== [] && !csrf_ok();
}

/** Meldung dazu. Ohne Keks hilft noch einmal abschicken nicht, das steht dann dabei. */
function post_abgelaufen_text(): string
{
    if (!isset($_COOKIE[SITZUNG_NAME])) {
        return 'Noch nicht abgeschickt: Dein Browser hat kein Cookie mitgeschickt. Erlaube Cookies für diese Seite und schick das Formular noch einmal ab.';
    }
    return 'Du warst länger als ' . dauer_text(SITZUNG_LEERLAUF_S) . ' weg. Deine Angaben sind noch da, aber noch nicht abgeschickt. Bitte schick das Formular noch einmal ab.';
}

/** Gewählte Aktion des abgeschickten Formulars ('' = keine). */
function aktion(): string
{
    return post_text('aktion');
}

/** Text aus dem POST ('' bei fehlend oder Liste); $max > 0 kürzt auf so viele Zeichen. */
function post_text(string $k, int $max = 0): string
{
    $w = $_POST[$k] ?? '';
    $w = is_string($w) ? $w : '';
    return $max > 0 ? mb_substr($w, 0, $max) : $w;
}

/** Ganzzahl aus dem POST (0 bei fehlend). */
function post_zahl(string $k): int
{
    $w = $_POST[$k] ?? 0;
    return is_scalar($w) ? (int)$w : 0;
}

/** Ob ein Haken im POST gesetzt ist. */
function post_haken(string $k): bool
{
    return !empty($_POST[$k]);
}

/** Meldung merken und zurück auf die Seite (Ende jeder Aktion). */
function fertig(string $ton, string $text, string $ziel): never
{
    flash_setzen($ton, $text);
    umleiten($ziel);
}

/** Ergebnis einer Aktionsfunktion (null = ok, Text = Fehler, betrieb.md Abschnitt 21 K-a) melden und zurück. */
function fertig_oder_fehler(?string $fehler, string $okText, string $ziel): never
{
    fertig($fehler === null ? 'ok' : 'fehler', $fehler ?? $okText, $ziel);
}
