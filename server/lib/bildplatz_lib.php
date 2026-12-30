<?php
declare(strict_types=1);

/*
 * Austauschbare Bilder (AP-33, E-108 (6)): Titelbild und unteres Bild der
 * Startseite sowie Kopfbild der Mails. Jeder Platz hat zwei Ebenen: ein Bild der
 * Veranstaltung (va_einstellung) und einen Standard für alle (einstellung). Es
 * gilt das Bild der Veranstaltung, sonst der Standard, sonst das mitgelieferte.
 * Ohne eigenes Mail-Bild nehmen die Mails einen Ausschnitt des Titelbilds
 * derselben Ebene.
 *
 * Gespeichert ist je Ebene {"name": Grundname, "alt": Beschreibung} als JSON unter
 * bild_<platz> (nicht im Katalog der Formulare). Der Upload wird um die Mitte
 * zugeschnitten und neu geschrieben (bild_lib), ein neuer Upload bekommt einen
 * neuen Namen. Ersetzte Dateien löscht erst der Job 'aufraeumen': Kopien einer
 * Veranstaltung teilen sie, und wartende Mails verweisen noch darauf.
 */

/**
 * Plätze: titel (Überschrift der Kachel), wo (Hilfetext), alt (Beschreibung des
 * mitgelieferten Bilds; im Repo liegt dafür ein Platzhalter, E-113), dateien (Endung => [Breite, Höhe] und mitgelieferte Datei).
 */
const BILDPLAETZE = [
    'titel' => ['titel' => 'Titelbild', 'wo' => 'Großes Bild oben auf der Startseite und in der Vorschau geteilter Links.',
        'alt' => 'Rettungshubschrauber vor einem verschneiten Gipfel mit Sendemast',
        'dateien' => ['gross' => [1400, 879, 'gipfel-quer.jpg'], 'mail' => [1200, 500, 'mail-kopf.jpg']]],
    'unten' => ['titel' => 'Unteres Bild', 'wo' => 'Breites Bild unten auf der Startseite.',
        'alt' => 'Zwei Rettungswagen im Schnee vor einer Notaufnahme',
        'dateien' => ['gross' => [1920, 1080, 'notaufnahme.jpg'], 'klein' => [960, 540, 'notaufnahme-klein.jpg']]],
    'mail' => ['titel' => 'Kopfbild der Mails', 'wo' => 'Bild über jeder Mail, flaches Querformat.',
        'alt' => 'Rettungshubschrauber vor verschneiten Bergen, daneben ein Sendemast',
        'dateien' => ['mail' => [1200, 500, 'mail-kopf.jpg']]],
];
const BILDPLATZ_MAX_BYTES = 12 * 1024 * 1024;
/** So breit muss das Bild nach dem Zuschneiden mindestens sein. */
const BILDPLATZ_MIN_BREITE = 1000;
const BILDPLATZ_ALT_MAX = 200;
/** Kopfbilder hängen an jeder Mail, deshalb klein. */
const BILDPLATZ_MAIL_BYTES = 90 * 1024;

/** Eigenes Bild einer Ebene ($standard: für alle Veranstaltungen, sonst die im Kontext): ['name', 'alt'] oder null. */
function bildplatz_eigen(string $platz, bool $standard): ?array
{
    if (!$standard && va_keine()) {
        return null;
    }
    $roh = $standard ? einstellung('bild_' . $platz) : (va_stand(va_id())['werte']['bild_' . $platz] ?? null);
    $b = $roh === null ? null : json_decode((string)$roh, true);
    if (!is_array($b) || preg_match('/^platz-[0-9a-f]{16}$/', (string)($b['name'] ?? '')) !== 1) {
        return null;
    }
    // Fehlt die Datei (z. B. alte Sicherung), gilt die nächste Ebene statt eines Lochs in der Seite
    return is_file(foto_ordner() . '/' . $b['name'] . '-' . array_key_first(BILDPLAETZE[$platz]['dateien']) . '.jpg')
        ? ['name' => $b['name'], 'alt' => (string)($b['alt'] ?? '')] : null;
}

/**
 * Das Bild, das an einem Platz gilt: ['name' (null = mitgeliefert), 'alt',
 * 'ebene' (veranstaltung, standard, mitgeliefert), 'ausschnitt' (Mail-Bild aus dem
 * Titelbild)]. $standard: ohne die Veranstaltung (Konto-, Team- und Newsletter-Mails).
 */
function bildplatz_bild(string $platz, bool $standard = false): array
{
    foreach ($standard ? ['standard' => true] : ['veranstaltung' => false, 'standard' => true] as $ebene => $s) {
        $b = bildplatz_eigen($platz, $s);
        if ($b !== null) {
            return $b + ['ebene' => $ebene, 'ausschnitt' => false];
        }
        if ($platz === 'mail' && ($b = bildplatz_eigen('titel', $s)) !== null) {
            return $b + ['ebene' => $ebene, 'ausschnitt' => true];
        }
    }
    return ['name' => null, 'alt' => BILDPLAETZE[$platz]['alt'], 'ebene' => 'mitgeliefert', 'ausschnitt' => false];
}

/** Pfad der Datei auf dem Server; ohne Namen oder wenn sie fehlt die mitgelieferte. */
function bildplatz_pfad(string $platz, string $art, ?string $name): string
{
    $eigen = foto_ordner() . '/' . $name . '-' . $art . '.jpg';
    return $name !== null && is_file($eigen) ? $eigen : dirname(__DIR__) . '/public/assets/bilder/' . BILDPLAETZE[$platz]['dateien'][$art][2];
}

/** Adresse der Datei für den Browser, wie bildplatz_pfad(). */
function bildplatz_adresse(string $platz, string $art, ?string $name): string
{
    $pfad = bildplatz_pfad($platz, $art, $name);
    return $name !== null && basename($pfad) === $name . '-' . $art . '.jpg' ? '/bild/' . basename($pfad) : seite_asset('bilder/' . basename($pfad));
}

/** <img> des Bilds, das am Platz gilt; $attr: weitere Attribute. Mit kleiner Fassung wählt der Browser selbst. */
function bildplatz_html(string $platz, array $attr = []): string
{
    $b = bildplatz_bild($platz);
    $mass = fn(string $art): array => getimagesize(bildplatz_pfad($platz, $art, $b['name'])) ?: BILDPLAETZE[$platz]['dateien'][$art];
    $adresse = fn(string $art): string => bildplatz_adresse($platz, $art, $b['name']);
    [$breite, $hoehe] = $mass('gross');
    $wahl = isset(BILDPLAETZE[$platz]['dateien']['klein'])
        ? ['srcset' => $adresse('klein') . ' ' . $mass('klein')[0] . 'w, ' . $adresse('gross') . ' ' . $breite . 'w', 'sizes' => '100vw'] : [];
    return '<img' . attr_html($attr + ['src' => $adresse('gross')] + $wahl + ['alt' => $b['alt'], 'width' => $breite, 'height' => $hoehe]) . '>';
}

/** Bilddaten prüfen, zuschneiden und alle Fassungen des Platzes schreiben (auch für Tests und Beispieldaten). Gibt den Grundnamen zurück. */
function bildplatz_schreiben(string $platz, string $daten): string
{
    // Fotos aus der Kamera brauchen ausgepackt viel Speicher (rund 4 Byte je Bildpunkt)
    $grenze = ini_parse_quantity((string)ini_get('memory_limit'));
    if ($grenze > 0 && $grenze < 384 * 1024 * 1024) {
        @ini_set('memory_limit', '384M');
    }
    $b = bild_verkleinern($daten, 2400, false, ['nur_breite' => true, 'typen' => [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP],
        'falsch' => 'Bitte ein Bild als JPG, PNG oder WebP mit höchstens 40 Megapixeln hochladen.']);
    $name = 'platz-' . bin2hex(random_bytes(8));
    foreach (BILDPLAETZE[$platz]['dateien'] as $art => [$zielB, $zielH]) {
        // Größter Ausschnitt im Seitenverhältnis des Ziels um die Mitte, nie vergrößert
        $faktor = min($b['breite'] / $zielB, $b['hoehe'] / $zielH);
        [$qb, $qh] = [(int)floor($zielB * $faktor), (int)floor($zielH * $faktor)];
        if ($qb < BILDPLATZ_MIN_BREITE) {
            throw new RuntimeException('Das Bild ist zu klein: Nach dem Zuschneiden auf Querformat bleiben ' . $qb . ' × ' . $qh . ' px, nötig sind mindestens ' . BILDPLATZ_MIN_BREITE . ' px Breite.');
        }
        [$nb, $nh] = $faktor < 1 ? [$qb, $qh] : [$zielB, $zielH];
        $ziel = imagecreatetruecolor($nb, $nh);
        imagefill($ziel, 0, 0, (int)imagecolorallocate($ziel, 255, 255, 255)); // hinter durchsichtigen Stellen
        imagecopyresampled($ziel, $b['bild'], 0, 0, intdiv($b['breite'] - $qb, 2), intdiv($b['hoehe'] - $qh, 2), $nb, $nh, $qb, $qh);
        $pfad = foto_ordner() . '/' . $name . '-' . $art . '.jpg';
        if ($art === 'mail') {
            bildplatz_mail_schreiben($ziel, $pfad);
        } else {
            bild_schreiben($ziel, $pfad, false);
        }
    }
    imagedestroy($b['bild']);
    return $name;
}

/** Kopfbild der Mails: so gut wie möglich, aber höchstens BILDPLATZ_MAIL_BYTES groß. */
function bildplatz_mail_schreiben(GdImage $bild, string $pfad): void
{
    foreach ([85, 75, 65, 55, 45] as $guete) {
        if (!imagejpeg($bild, $pfad, $guete)) {
            throw new RuntimeException('Das Bild konnte nicht gespeichert werden.');
        }
        clearstatcache(true, $pfad);
        if (filesize($pfad) <= BILDPLATZ_MAIL_BYTES) {
            break;
        }
    }
    imagedestroy($bild);
}

/** Bild (oder null = entfernen) einer Ebene zuordnen. */
function bildplatz_setzen(string $platz, bool $standard, ?string $name, string $alt = ''): void
{
    $wert = $name === null ? null : json_encode(['name' => $name, 'alt' => $alt], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    if ($standard) {
        einstellung_setzen('bild_' . $platz, $wert);
        return;
    }
    db_ausfuehren('INSERT INTO va_einstellung (veranstaltung_id, schluessel, wert, geaendert_am) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE wert = VALUES(wert), geaendert_am = VALUES(geaendert_am)', [va_id(), 'bild_' . $platz, $wert, db_jetzt()]);
    va_stand_weg();
}

/**
 * Formular einer Kachel verarbeiten: neues Bild, nur eine neue Beschreibung oder
 * Entfernen ($weg). Gibt die Meldung zurück oder wirft RuntimeException mit Text
 * für die Oberfläche.
 */
function bildplatz_speichern(string $platz, bool $standard, array $upload, string $alt, bool $weg, ?int $durch): string
{
    if (!isset(BILDPLAETZE[$platz])) {
        throw new RuntimeException('Unbekanntes Bild.');
    }
    $titel = BILDPLAETZE[$platz]['titel'];
    $protokoll = fn(string $was) => audit_schreiben('einstellungen', $titel . ($standard ? ' (Standard) ' : ' der Veranstaltung ') . $was, $durch, vaId: $standard ? 0 : -1);
    $alt = text_zeile($alt);
    $eigen = bildplatz_eigen($platz, $standard);
    if ($weg) {
        bildplatz_setzen($platz, $standard, null);
        $protokoll('entfernt');
        return $titel . ' entfernt. ' . bildplatz_quelle($platz, $standard) . '.';
    }
    if ($alt === '' || mb_strlen($alt) > BILDPLATZ_ALT_MAX) {
        throw new RuntimeException($alt === '' ? 'Bitte beschreibe kurz, was auf dem Bild zu sehen ist.' : 'Die Beschreibung ist zu lang (höchstens ' . BILDPLATZ_ALT_MAX . ' Zeichen).');
    }
    if ((int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($eigen === null) {
            throw new RuntimeException('Bitte wähle ein Bild aus.');
        }
        if ($eigen['alt'] === $alt) {
            return 'Nichts geändert.';
        }
        bildplatz_setzen($platz, $standard, $eigen['name'], $alt);
        $protokoll('neu beschrieben');
        return 'Beschreibung gespeichert.';
    }
    bildplatz_setzen($platz, $standard, bildplatz_schreiben($platz, bild_upload_lesen($upload, BILDPLATZ_MAX_BYTES)), $alt);
    $protokoll('hochgeladen');
    return $titel . ' gespeichert.';
}

/** Woher das gezeigte Bild kommt, als kurzer Text für die Kachel; $standard: Kachel des Standards. */
function bildplatz_quelle(string $platz, bool $standard): string
{
    $b = bildplatz_bild($platz, $standard);
    if ($b['ebene'] === 'mitgeliefert') {
        return 'Es gilt das mitgelieferte Bild';
    }
    $hier = $b['ebene'] === ($standard ? 'standard' : 'veranstaltung');
    if ($b['ausschnitt']) {
        return 'Es gilt ein Ausschnitt des Titelbilds' . ($hier ? '' : ' aus dem Standard');
    }
    return $hier ? 'Eigenes Bild' : 'Es gilt der Standard für alle Veranstaltungen';
}

/** Kachel eines Platzes (Einstellungen der Veranstaltung oder Standard) mit Vorschau und Formular im Popup. */
function bildplatz_kachel_html(string $platz, bool $standard, string $ziel, bool $nurLesen = false): string
{
    $d = BILDPLAETZE[$platz];
    $b = bildplatz_bild($platz, $standard);
    $eigen = bildplatz_eigen($platz, $standard);
    $id = 'bild-' . $platz;
    $bild = '<p><img class="einst-bild' . ($platz === 'mail' ? ' flach' : '') . '" src="' . e(bildplatz_adresse($platz, (string)array_key_last($d['dateien']) === 'klein' ? 'klein' : (string)array_key_first($d['dateien']), $b['name'])) . '" alt="' . e($b['alt']) . '" loading="lazy"></p>';
    $stand = '<p class="meta klein">' . e(bildplatz_quelle($platz, $standard)) . '.</p>';
    if ($nurLesen) {
        return kasten_einstellung_html($id, $d['titel'], $bild . $stand, '');
    }
    $max = bild_max_bytes(BILDPLATZ_MAX_BYTES);
    [$breite, $hoehe] = array_values($d['dateien'])[0];
    $form = '<form method="post" action="' . e($ziel . '#' . $id) . '" class="einst-form" autocomplete="off" enctype="multipart/form-data">' . csrf_feld() . versteckt_html(['aktion' => 'bild', 'platz' => $platz])
        . '<div class="rollt stapel"><p class="meta klein">' . e($d['wo'] . ($standard ? ' Gilt für alle Veranstaltungen ohne eigenes Bild.' : '')) . '</p>' . $bild
        . ($eigen !== null ? '<p>' . knopf('Bild entfernen', 'gefahr klein', ['attr' => ['name' => 'aktion', 'value' => 'bild_weg', 'formnovalidate' => true]]) . '</p>' : '')
        . feld('bild', $eigen !== null ? 'Neues Bild' : 'Bild hochladen', ['typ' => 'file', 'id' => $id . '-datei', 'pflicht' => $eigen === null, 'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
            'hilfe' => 'JPG, PNG oder WebP, höchstens ' . bytes_text($max) . ', am besten ab ' . $breite . ' × ' . $hoehe . ' px. Die Ränder schneidet die App ab, die Mitte bleibt.'])
        . feld('alt', 'Bildbeschreibung', ['id' => $id . '-alt', 'wert' => $eigen['alt'] ?? '', 'pflicht' => true, 'attr' => ['maxlength' => BILDPLATZ_ALT_MAX],
            'hilfe' => 'Was ist zu sehen? Screenreader lesen das vor, Mailprogramme zeigen es, wenn sie Bilder ausblenden.'])
        . '</div>' . knopfzeile(knopf('Abbrechen', 'zweit', ['attr' => ['name' => 'aktion', 'value' => 'abbrechen', 'formnovalidate' => true]])) . '</form>';
    return kasten_einstellung_html($id, $d['titel'], $bild . $stand, $form);
}

/** Dateien löschen, auf die keine Ebene und keine wartende Mail mehr verweist (foto_aufraeumen, Job 'aufraeumen'). */
function bildplatz_aufraeumen(): int
{
    $schluessel = array_map(fn($p) => 'bild_' . $p, array_keys(BILDPLAETZE));
    $frage = implode(',', array_fill(0, count($schluessel), '?'));
    $text = implode("\n", array_merge(
        db_spalte("SELECT wert FROM einstellung WHERE wert IS NOT NULL AND schluessel IN ($frage)", $schluessel),
        db_spalte("SELECT wert FROM va_einstellung WHERE wert IS NOT NULL AND schluessel IN ($frage)", $schluessel),
        db_spalte("SELECT DISTINCT REGEXP_SUBSTR(html, 'platz-[0-9a-f]{16}') FROM mail_ausgang WHERE status IN ('offen', 'sendet') AND html LIKE '%cid:kopfbild-platz-%'")
    ));
    $n = 0;
    foreach (glob(foto_ordner() . '/platz-*.jpg') ?: [] as $datei) {
        if (!str_contains($text, substr(basename($datei), 0, 22)) && filemtime($datei) < time() - 3600 && @unlink($datei)) {
            $n++;
        }
    }
    return $n;
}
