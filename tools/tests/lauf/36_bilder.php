<?php
declare(strict_types=1);

/* Testbereich: austauschbare Bilder der Startseite und der Mails (AP-33, E-108 (6)). */

function test_bilder(): void
{
    abschnitt('Austauschbare Bilder: Hochladen und Zuschneiden (T-495)');
    ['betreiber' => $ich] = test_frisch();
    ctx_setzen('host', '127.0.0.1');
    $masse = fn(string $name, string $art): array => array_slice(getimagesize(foto_ordner() . '/' . $name . '-' . $art . '.jpg') ?: [0, 0], 0, 2);
    $fehler = function (callable $tun): string {
        try {
            $tun();
            return '';
        } catch (RuntimeException $ex) {
            return $ex->getMessage();
        }
    };
    $hoch = bildplatz_schreiben('titel', beispieldaten_bild_jpg(2400, 3000));
    pruefe($masse($hoch, 'gross') === [1400, 879] && $masse($hoch, 'mail') === [1200, 500], 'Titelbild aus Hochformat: auf Querformat zugeschnitten, dazu der Ausschnitt für die Mails');
    $unten = bildplatz_schreiben('unten', beispieldaten_bild_jpg(1200, 900));
    pruefe($masse($unten, 'gross') === [1200, 675] && $masse($unten, 'klein') === [960, 540], 'kleineres Bild: nie vergrößert, kleine Fassung fürs Handy');
    pruefe(filesize(foto_ordner() . '/' . bildplatz_schreiben('mail', beispieldaten_bild_jpg(1600, 1000, true)) . '-mail.jpg') <= BILDPLATZ_MAIL_BYTES, 'Kopfbild der Mails: auch ein Bild mit viel Struktur unter 90 KB');
    pruefe(str_contains($fehler(fn() => bildplatz_schreiben('titel', beispieldaten_bild_jpg(900, 900))), 'zu klein')
        && str_contains($fehler(fn() => bildplatz_schreiben('titel', '<svg xmlns="http://www.w3.org/2000/svg"/>')), 'JPG, PNG oder WebP'), 'zu klein oder falsches Format: Meldung');
    pruefe(bild_max_bytes(1024) === 1024 && bild_max_bytes(PHP_INT_MAX) <= ini_parse_quantity((string)ini_get('upload_max_filesize')), 'Größe: höchstens, was der Server annimmt');

    abschnitt('Austauschbare Bilder: Reihenfolge der Ebenen (T-495)');
    $start = fn(): string => start_html(start_werte());
    pruefe(str_contains($start(), 'src="' . e(seite_asset('bilder/gipfel-quer.jpg')) . '" alt="Rettungshubschrauber') && str_contains($start(), 'notaufnahme-klein.jpg') && str_contains($start(), 'class="start-bild"'), 'ohne eigene Bilder: die mitgelieferten');
    pruefe(mail_kopfbild() === ['schluessel' => 'standard', 'alt' => BILDPLAETZE['mail']['alt']], 'Mails: mitgeliefertes Kopfbild');
    $karte = vorschau_karte_datei();
    bildplatz_setzen('titel', true, $hoch, 'Standard "Titel"');
    bildplatz_setzen('unten', true, $unten, 'Standard unten');
    pruefe(str_contains($start(), 'src="/bild/' . $hoch . '-gross.jpg" alt="Standard &quot;Titel&quot;" width="1400" height="879"')
        && str_contains($start(), 'srcset="/bild/' . $unten . '-klein.jpg 960w, /bild/' . $unten . '-gross.jpg 1200w"') && !str_contains($start(), 'notaufnahme'), 'Standard gilt auf der Startseite, Beschreibung escaped');
    pruefe(vorschau_karte_datei() !== $karte, 'Vorschaubild geteilter Links wird mit dem neuen Titelbild neu gezeichnet');
    pruefe(mail_kopfbild()['schluessel'] === $hoch && bildplatz_quelle('mail', false) === 'Es gilt ein Ausschnitt des Titelbilds aus dem Standard', 'Mails ohne eigenes Bild: Ausschnitt des Titelbilds');
    $vaTitel = bildplatz_schreiben('titel', beispieldaten_bild_jpg());
    $stdMail = bildplatz_schreiben('mail', beispieldaten_bild_jpg());
    bildplatz_setzen('mail', true, $stdMail, 'Standard Mail');
    pruefe(mail_kopfbild()['schluessel'] === $stdMail, 'Standard für Mails geht vor dem Ausschnitt des Standard-Titelbilds');
    bildplatz_setzen('titel', false, $vaTitel, 'Titel der Veranstaltung');
    pruefe(str_contains($start(), '/bild/' . $vaTitel . '-gross.jpg') && bildplatz_quelle('titel', false) === 'Eigenes Bild' && bildplatz_quelle('titel', true) === 'Eigenes Bild' && bildplatz_quelle('unten', false) === 'Es gilt der Standard für alle Veranstaltungen', 'Bild der Veranstaltung geht vor');
    pruefe(mail_kopfbild()['schluessel'] === $vaTitel && mail_kopfbild(true)['schluessel'] === $stdMail, 'Mails der Veranstaltung nehmen deren Titelbild, allgemeine den Standard');
    $html = function (string $vorlage, array $d): string {
        [$b, $t] = mail_vorlage($vorlage, $d);
        return mail_html_aus_text($vorlage, $b, $t);
    };
    $mailVa = $html('bestaetigt', ['vorname' => 'Lea']);
    pruefe(str_contains($mailVa, 'cid:kopfbild-' . $vaTitel . '"') && str_contains($mailVa, 'alt="Titel der Veranstaltung"')
        && str_contains($html('konto_passwort', ['vorname' => 'Lea', 'link' => 'https://example.org/link?t=x', 'gueltig' => 'morgen']), 'cid:kopfbild-' . $stdMail . '"'), 'fertige Mails: Anmeldung mit dem Bild der Veranstaltung, Konto mit dem Standard');
    pruefe(str_contains(mail_nachricht(mail_konfig(), 'lea@example.org', 'B', 'T', ['html' => $mailVa]), substr(chunk_split(base64_encode((string)file_get_contents(foto_ordner() . '/' . $vaTitel . '-mail.jpg')), 76, "\r\n"), 0, 4000)), 'Versand hängt das eigene Bild an');
    pruefe(str_contains(mail_vorschau_html($mailVa, 'V', 'A', 'B'), 'src="/bild/' . $vaTitel . '-mail.jpg"'), 'Vorschau zeigt das eigene Bild');
    $andere = beispieldaten_entwurf();
    pruefe(va_mit($andere, fn() => bildplatz_bild('titel')['name']) === $hoch, 'andere Veranstaltung: weiter der Standard');
    $kopie = va_anlegen('kopie2028', 'Kopie', va_id(), null);
    pruefe(va_mit((int)$kopie['id'], fn() => bildplatz_bild('titel')['name']) === $vaTitel, 'Kopie der Veranstaltung übernimmt das Bild');

    abschnitt('Austauschbare Bilder: Speichern, Sicherung, Aufräumen (T-495)');
    $leer = ['error' => UPLOAD_ERR_NO_FILE];
    pruefe(str_contains($fehler(fn() => bildplatz_speichern('unten', false, $leer, 'Text', false, $ich)), 'wähle ein Bild') && str_contains($fehler(fn() => bildplatz_speichern('titel', false, $leer, ' ', false, $ich)), 'beschreibe')
        && str_contains($fehler(fn() => bildplatz_speichern('titel', false, $leer, str_repeat('x', 201), false, $ich)), 'zu lang') && str_contains($fehler(fn() => bildplatz_speichern('quatsch', false, $leer, 'x', false, $ich)), 'Unbekannt'), 'ohne Bild, ohne oder mit zu langer Beschreibung, unbekannter Platz: Meldung');
    pruefe(bildplatz_speichern('titel', false, $leer, 'Neu beschrieben', false, $ich) === 'Beschreibung gespeichert.' && bildplatz_eigen('titel', false) === ['name' => $vaTitel, 'alt' => 'Neu beschrieben'], 'nur die Beschreibung ändern');
    pruefe(str_contains(bildplatz_speichern('titel', false, $leer, '', true, $ich), 'Es gilt der Standard') && bildplatz_bild('titel')['name'] === $hoch, 'Entfernen geht eine Stufe zurück: Standard');
    pruefe(db_zahl("SELECT COUNT(*) FROM audit WHERE art = 'einstellungen' AND text IN ('Titelbild der Veranstaltung neu beschrieben', 'Titelbild der Veranstaltung entfernt')") === 2, 'im Protokoll');
    $datei = fn(string $name, string $art = 'mail'): string => foto_ordner() . '/' . $name . '-' . $art . '.jpg';
    $sich = sicherung_anlegen('Test Bilder');
    unlink($datei($hoch));
    pruefe(sicherung_pruefen($sich) === null && wiederherstellung_starten($sich, null) === null && is_file($datei($hoch)), 'Sicherung und Wiederherstellen mit Bildern');
    va_zwischenspeicher_leeren();
    // Ersetztes Bild: bleibt, solange eine Kopie es nutzt oder eine Mail damit wartet
    $alt = fn() => array_map(fn($d) => touch($d, time() - 7200), glob(foto_ordner() . '/platz-*.jpg') ?: []);
    $wartet = bildplatz_schreiben('mail', beispieldaten_bild_jpg());
    db_ausfuehren('DELETE FROM mail_ausgang');
    mail_einreihen('lea@example.org', 'B', 'T', MAIL_PRIO_SYSTEM, '<img src="cid:kopfbild-' . $wartet . '">');
    $waise = bildplatz_schreiben('mail', beispieldaten_bild_jpg());
    foto_aufraeumen();
    pruefe(is_file($datei($waise)), 'Aufräumen: frisch hochgeladene Dateien bleiben');
    $alt();
    foto_aufraeumen();
    pruefe(!is_file($datei($waise)) && is_file($datei($wartet)) && is_file($datei($vaTitel, 'gross')) && is_file($datei($hoch, 'gross')), 'Aufräumen: Unbenutztes weg; Bilder der Kopie, des Standards und wartender Mails bleiben');
    db_ausfuehren("UPDATE mail_ausgang SET status = 'gesendet'");
    foto_aufraeumen();
    pruefe(!is_file($datei($wartet)), 'Aufräumen: nach dem Versand fällt das alte Kopfbild weg');
    unlink($datei($hoch, 'gross'));
    pruefe(bildplatz_bild('titel')['ebene'] === 'mitgeliefert' && mail_kopfbild_datei('platz-0123456789abcdef') === mail_kopfbild_datei('standard'), 'fehlende Datei: mitgeliefertes Bild statt einer Lücke');
}
