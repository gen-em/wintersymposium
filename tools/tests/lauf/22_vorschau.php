<?php
declare(strict_types=1);

/* Testbereich: Linkvorschau, Suchmaschinen und Icon je Veranstaltung (AP-21, E-78 bis E-80). */

function test_vorschau(): void
{
    abschnitt('Linkvorschau: Angaben aus den Einstellungen (E-78, T-350)');
    $f = test_frisch();
    ctx_setzen('host', '127.0.0.1');
    $_SERVER['REQUEST_URI'] = '/';
    $v = vorschau_angaben('veranstaltung', ['titel' => 'Start', 'start' => true]);
    $jahr = substr(va('veranstaltung_datum'), 0, 4);
    pruefe(str_starts_with($v['titel'], va('veranstaltung_name')) && str_contains($v['titel'], $jahr) && str_ends_with($v['titel'], ' – Allgäu Akut'), 'Startseite: Titel „<Name> <Jahr> – Allgäu Akut“');
    pruefe(str_contains($v['beschreibung'], tag_text(va('veranstaltung_datum'))) && str_contains($v['beschreibung'], 'Fortbildung Notfallmedizin'), 'Beschreibung mit Datum und Unterzeile');
    pruefe($v['url'] === url('/') && $v['kanonisch'], 'Startseite: kanonische Adresse /');
    // Ohne Icon ein gezeichnetes Bild je Veranstaltung (E-102): neuer Titel, neuer Name, altes Bild weg
    $karte = basename($v['bild']);
    $mass = getimagesize(foto_ordner() . '/' . $karte);
    pruefe(preg_match('/^karte-' . va_id() . '-[0-9a-f]{16}\.jpg$/', $karte) === 1 && $v['bild'] === url('/bild/' . $karte) && $mass[0] === VORSCHAU_BREITE && $mass[1] === VORSCHAU_HOEHE && filesize(foto_ordner() . '/' . $karte) < 300_000, 'ohne Icon: gezeichnetes Vorschaubild 1200 × 630, unter 300 KB');
    pruefe(str_contains(vorschau_kopf_html($v), 'content="image/jpeg"'), 'og:image:type passt zum Bild');
    $titelAlt = inhalt('start_titel');
    inhalt_setzen('start_titel', 'Ganz anderer Titel');
    $neu = vorschau_karte_datei();
    pruefe($neu !== null && $neu !== $karte && !is_file(foto_ordner() . '/' . $karte) && is_file(foto_ordner() . '/' . $neu), 'neuer Titel: neues Bild, das alte fällt weg');
    inhalt_setzen('start_titel', $titelAlt);
    // Umlaute gehen als reines ASCII an GD (manche Server wandeln UTF-8 sonst falsch um) und sehen gleich aus
    pruefe(vorschau_zeichen('Allgäuer – Größe & &#65;') === 'Allg&#228;uer &#8211; Gr&#246;&#223;e &#38; &#38;#65;', 'Vorschaubild: Umlaute und & als Zeichennummer');
    $bilder = array_map(function (bool $direkt): string {
        $b = imagecreatetruecolor(400, 90);
        $s = dirname(__DIR__, 3) . '/server/pdf/Cairo-Black.ttf';
        $direkt ? imagettftext($b, 40, 0, 10, 60, 0xFFFFFF, $s, 'Allgäuer ß') : vorschau_text($b, 40, 10, 60, 0xFFFFFF, $s, 'Allgäuer ß');
        ob_start();
        imagepng($b);
        return (string)ob_get_clean();
    }, [true, false]);
    pruefe($bilder[0] === $bilder[1], 'Vorschaubild: gleiche Buchstaben wie ohne Umschreibung');
    va_speichern(['veranstaltung_ort' => 'Kempten, Hörsaal 1', 'veranstaltung_auflage' => '4. Auflage'], $f['betreiber']);
    va_zwischenspeicher_leeren();
    $v = vorschau_angaben('veranstaltung', ['titel' => 'Start', 'start' => true]);
    pruefe(str_contains($v['beschreibung'], 'Kempten, Hörsaal 1') && str_starts_with($v['beschreibung'], '4. Auflage'), 'Ort und Auflage aus den Einstellungen, sofort');
    $_SERVER['REQUEST_URI'] = '/anmelden?x=1';
    $v = vorschau_angaben('veranstaltung', ['titel' => 'Anmelden']);
    pruefe($v['titel'] === 'Anmelden – ' . va_kurz() && $v['url'] === url('/anmelden'), 'Anmeldung: Titel mit Kurzname, Adresse ohne Abfrage');
    $kuerzel = va_zeile()['kuerzel'];
    $_SERVER['REQUEST_URI'] = '/' . $kuerzel;
    pruefe(vorschau_kanonisch() === url('/'), 'aktuelle Veranstaltung über ihr Kürzel: kanonisch /');

    abschnitt('Linkvorschau: persönliche Seiten ohne Inhalte (E-78)');
    $_SERVER['REQUEST_URI'] = '/link?t=geheimes-token-123';
    $v = vorschau_angaben('allgemein', ['titel' => 'Meine Anmeldung']);
    $alles = implode(' ', array_map('strval', $v));
    pruefe($v['titel'] === 'Allgäu Akut' && !str_contains($alles, 'geheimes-token') && !str_contains($alles, 'Meine Anmeldung') && $v['url'] === url('/') && !$v['kanonisch'],
        'allgemein: nur die Marke, Startseite als Adresse, kein Link-Schlüssel, kein canonical');
    $html = vorschau_kopf_html($v);
    pruefe(str_contains($html, 'property="og:title" content="Allgäu Akut"') && !str_contains($html, 'rel="canonical"'), 'Kopf-HTML: og:title Marke, ohne canonical');
    $v = vorschau_angaben('oeffentlich', ['titel' => 'Impressum <b>', 'beschreibung' => 'A & "B"']);
    $html = vorschau_kopf_html($v);
    pruefe(str_contains($html, 'content="A &amp; &quot;B&quot;"') && str_contains($html, 'Impressum &lt;b&gt;') && !str_contains($html, '<b>'), 'Werte maskiert');

    abschnitt('Strukturierte Daten (schema.org Event, 21c)');
    $_SERVER['REQUEST_URI'] = '/';
    $json = vorschau_event_json();
    preg_match('#<script type="application/ld\+json">(.*)</script>#s', $json, $m);
    $d = json_decode($m[1] ?? '', true);
    pruefe(is_array($d) && $d['@type'] === 'EducationEvent' && $d['name'] === vorschau_va_titel() && $d['location']['name'] === 'Kempten, Hörsaal 1', 'Event mit Name und Ort');
    pruefe(isset($d['startDate']) && preg_match('/^' . va('veranstaltung_datum') . 'T18:00:00\+0[12]:00$/', $d['startDate']) === 1 && isset($d['endDate']), 'Beginn mit Zeitzone, Ende vorhanden');
    pruefe(($d['offers']['url'] ?? '') === url('/anmelden') && ($d['offers']['availability'] ?? '') === 'https://schema.org/InStock', 'Anmeldung offen: Angebot mit Anmeldelink');
    pruefe(!isset($d['offers']['price']) && !isset($d['offers']['priceCurrency']), 'ohne Teilnahmebeitrag: kein Preis');
    $doz = vorschau_vortragende();
    pruefe($doz !== [] && count($doz) === count(array_unique($doz)) && array_column($d['performer'] ?? [], 'name') === $doz && ($d['performer'][0]['@type'] ?? '') === 'Person',
        'Vortragende: Dozierende des veröffentlichten Programms, je Name einmal (E-91)');
    pruefe(in_array('Dr. Erika Muster', $doz, true) && in_array('Ben Beispiel', $doz, true), 'Vortragende mit Namen aus dem Beispielprogramm');

    abschnitt('Teilnahmebeitrag (E-91)');
    $gut = [];
    foreach (VA_KATALOG as $k => $_) {
        $gut[$k] = va_formularwert($k);
    }
    $pr = fn(string $roh) => va_pruefen(['veranstaltung_beitrag' => $roh] + $gut);
    foreach ([['0', '0'], ['0,00', '0'], ['12,5', '12.50'], ['12.50', '12.50'], ['15', '15'], ['', '']] as [$roh, $soll]) {
        $r = $pr($roh);
        pruefe(!isset($r['fehler']['veranstaltung_beitrag']) && $r['werte']['veranstaltung_beitrag'] === $soll, "Beitrag „{$roh}“ → „{$soll}“");
    }
    foreach (['abc', '-5', '1,234', '10000', '12 €'] as $roh) {
        pruefe(isset($pr($roh)['fehler']['veranstaltung_beitrag']), "Beitrag „{$roh}“ abgelehnt");
    }
    va_speichern(['veranstaltung_beitrag' => '0'], $f['betreiber']);
    va_zwischenspeicher_leeren();
    preg_match('#<script type="application/ld\+json">(.*)</script>#s', vorschau_event_json(), $m);
    $d = json_decode($m[1] ?? '', true);
    pruefe(($d['offers']['price'] ?? null) === '0' && ($d['offers']['priceCurrency'] ?? '') === 'EUR' && va_beitrag_text() === 'kostenlos', 'Beitrag 0: Preis 0 EUR, Übersicht „kostenlos“');
    va_speichern(['veranstaltung_beitrag' => '12.50'], $f['betreiber']);
    va_zwischenspeicher_leeren();
    preg_match('#<script type="application/ld\+json">(.*)</script>#s', vorschau_event_json(), $m);
    $d = json_decode($m[1] ?? '', true);
    pruefe(($d['offers']['price'] ?? null) === '12.50' && va_beitrag_text() === '12,50 €' && va_formularwert('veranstaltung_beitrag') === '12,50', 'Beitrag 12,50: Preis „12.50“, Anzeige und Formular mit Komma');

    abschnitt('Adresse des Orts (E-92)');
    pruefe(va_adresse_text() === 'Beispielweg 1, 12345 Musterstadt', 'Beispieldaten: Adresse aus Straße, PLZ, Stadt');
    preg_match('#<script type="application/ld\+json">(.*)</script>#s', vorschau_event_json(), $m);
    $d = json_decode($m[1] ?? '', true);
    pruefe(($d['location']['name'] ?? '') === 'Kempten, Hörsaal 1' && ($d['location']['address'] ?? null) === ['@type' => 'PostalAddress', 'streetAddress' => 'Beispielweg 1', 'postalCode' => '12345', 'addressLocality' => 'Musterstadt', 'addressCountry' => 'DE'],
        'Google: Name aus „Ort“, Adresse gegliedert mit Land DE');
    pruefe(va_route_url() === 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Beispielweg 1, 12345 Musterstadt'), 'Route planen: Google-Maps-Suche mit der Adresse');
    pruefe(in_array(['Ort', 'Kempten, Hörsaal 1', va_route_url()], va_eckdaten(), true), 'Eckdaten: Ort mit Link');
    $start = start_html(start_werte());
    pruefe(str_contains($start, e(va_route_url()) . '" target="_blank" rel="noopener">Route planen</a>'), 'Startseite: „Route planen“ unter dem Ort, neuer Tab');
    $anmId = (int)db_wert('SELECT id FROM anmeldung WHERE veranstaltung_id = ? ORDER BY id LIMIT 1', [va_id()]);
    pruefe($anmId > 0 && str_contains(anm_uebersicht_text($anmId), "\nAdresse: Beispielweg 1, 12345 Musterstadt"), 'Mails: Anmeldungsübersicht mit Zeile „Adresse“');
    foreach ([['12a45', 'veranstaltung_plz'], ['1234', 'veranstaltung_plz']] as [$plz, $feld]) {
        pruefe(isset(va_pruefen(['veranstaltung_plz' => $plz] + $gut)['fehler'][$feld]), "PLZ „{$plz}“ abgelehnt");
    }
    $teil = va_pruefen(['veranstaltung_strasse' => 'Beispielweg 1', 'veranstaltung_plz' => '', 'veranstaltung_stadt' => ''] + $gut)['fehler'];
    pruefe(isset($teil['veranstaltung_plz'], $teil['veranstaltung_stadt']) && !isset($teil['veranstaltung_strasse']), 'nur Straße: PLZ und Stadt als fehlend markiert');
    $leer = va_pruefen(['veranstaltung_strasse' => '', 'veranstaltung_plz' => '', 'veranstaltung_stadt' => ''] + $gut)['fehler'];
    pruefe(!isset($leer['veranstaltung_strasse']) && !isset($leer['veranstaltung_plz']) && !isset($leer['veranstaltung_stadt']), 'alle leer: erlaubt');
    va_speichern(['veranstaltung_strasse' => '', 'veranstaltung_plz' => '', 'veranstaltung_stadt' => ''], $f['betreiber']);
    va_zwischenspeicher_leeren();
    preg_match('#<script type="application/ld\+json">(.*)</script>#s', vorschau_event_json(), $m);
    $d = json_decode($m[1] ?? '', true);
    pruefe(($d['location']['address'] ?? null) === 'Kempten, Hörsaal 1' && va_route_url() === '' && in_array(['Ort', 'Kempten, Hörsaal 1'], va_eckdaten(), true) && !str_contains(start_html(start_werte()), 'Route planen'),
        'ohne Adresse: Ort-Text als Adresse, kein Link');
    pruefe(!str_contains(anm_uebersicht_text($anmId), 'Adresse:'), 'ohne Adresse: keine Zeile in den Mails');
    va_speichern(['veranstaltung_strasse' => 'Beispielweg 1', 'veranstaltung_plz' => '12345', 'veranstaltung_stadt' => 'Musterstadt'], $f['betreiber']);
    va_zwischenspeicher_leeren();

    abschnitt('Veranstaltungen ohne Ort (E-91)');
    pruefe(!isset(vorschau_ohne_ort()[va_id()]), 'mit Ort: kein Hinweis');
    va_speichern(['veranstaltung_ort' => ''], $f['betreiber']);
    va_zwischenspeicher_leeren();
    pruefe(!isset(vorschau_ohne_ort()[va_id()]) && (json_decode(preg_replace('#^<script[^>]*>|</script>$#', '', vorschau_event_json()), true)['location']['name'] ?? '') === 'Beispielweg 1, 12345 Musterstadt',
        'ohne Ort-Text, mit Adresse: Adresse als Name, kein Hinweis (E-92)');
    va_speichern(['veranstaltung_strasse' => '', 'veranstaltung_plz' => '', 'veranstaltung_stadt' => ''], $f['betreiber']);
    va_zwischenspeicher_leeren();
    $ohne = vorschau_ohne_ort();
    pruefe(isset($ohne[va_id()]) && str_contains($ohne[va_id()], '(/' . va_zeile()['kuerzel'] . ')'), 'ohne Ort: Hinweis mit Name und Kürzel');
    preg_match('#<script type="application/ld\+json">(.*)</script>#s', vorschau_event_json(), $m);
    pruefe(!isset(json_decode($m[1] ?? '', true)['location']), 'ohne Ort: keine location in den Daten');
    va_speichern(['veranstaltung_ort' => '</script><script>alert(1)</script>'], $f['betreiber']);
    va_zwischenspeicher_leeren();
    pruefe(!str_contains(vorschau_event_json(), '</script><script>'), 'Ort mit </script> kann den Block nicht verlassen');

    abschnitt('robots.txt und sitemap.xml mit dem Schalter (21c, E-76 (3))');
    pruefe(robots_text() === "User-agent: *\nDisallow: /\n", 'Schalter aus: alles gesperrt');
    pruefe(sitemap_xml() === null, 'Schalter aus: keine Sitemap');
    $cfgDatei = konfig_datei();
    $cfgAlt = (string)file_get_contents($cfgDatei);
    try {
        $cfg = require $cfgDatei;
        $cfg['umgebung'] = 'produktion';
        file_put_contents($cfgDatei, '<?php return ' . var_export($cfg, true) . ";\n");
        konfig_verwerfen();
        betrieb_suchmaschinen_setzen(true, $f['betreiber']);
        $r = robots_text();
        pruefe(str_contains($r, "Disallow: /team\n") && str_contains($r, "Disallow: /link\n") && str_contains($r, 'Sitemap: ' . url('/sitemap.xml')) && !str_contains($r, "Disallow: /\n"), 'Schalter an: Team und Links gesperrt, Verweis auf die Sitemap');
        $entwurf = beispieldaten_entwurf();
        $xml = (string)sitemap_xml();
        pruefe(str_contains($xml, '<loc>' . url('/anmelden') . '</loc>') && str_contains($xml, '<loc>' . url('/') . '</loc>') && !str_contains($xml, 'sommerfest'), 'Sitemap: öffentliche Seiten, kein Entwurf');
        db_ausfuehren("UPDATE veranstaltung SET status = 'abgeschlossen' WHERE id = ?", [$entwurf]);
        pruefe(str_contains((string)sitemap_xml(), url('/sommerfest')), 'abgeschlossene Veranstaltung mit ihrer Startseite');
        betrieb_suchmaschinen_setzen(false, $f['betreiber']);
    } finally {
        file_put_contents($cfgDatei, $cfgAlt);
        konfig_verwerfen();
    }

    abschnitt('Icon je Veranstaltung (E-79, T-351)');
    test_frisch();
    ctx_setzen('host', '127.0.0.1');
    $fehler = function (string $daten): string {
        try {
            va_icon_schreiben($daten);
            return '';
        } catch (RuntimeException $ex) {
            return $ex->getMessage();
        }
    };
    pruefe(str_contains($fehler(beispieldaten_icon_png(600, 400)), 'quadratisch'), 'nicht quadratisch: abgelehnt');
    pruefe(str_contains($fehler(beispieldaten_icon_png(300)), 'mindestens 512'), 'kleiner als 512 px: abgelehnt');
    pruefe(str_contains($fehler('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), 'PNG'), 'SVG: abgelehnt (nur PNG)');
    $jpg = imagecreatetruecolor(600, 600);
    ob_start();
    imagejpeg($jpg);
    pruefe(str_contains($fehler((string)ob_get_clean()), 'PNG'), 'JPG: abgelehnt');
    pruefe(va_icon_datei('icon') === null, 'ohne Icon: keine Datei');
    $name = beispieldaten_icon();
    $ordner = foto_ordner();
    $groesse = fn(string $art) => getimagesize($ordner . '/' . va_icon_datei($art));
    pruefe($groesse('icon')[0] === 512 && $groesse('touch')[0] === 180 && $groesse('vorschau')[0] === 1200 && $groesse('vorschau')[1] === 630, 'drei Dateien: 512, 180, 1200 × 630');
    pruefe(vorschau_bild_url(true) === url('/bild/' . $name . '-vorschau.png') && vorschau_bild_url(false) === url(MARKE_BILD_VORSCHAU), 'Vorschaubild der Veranstaltung nur bei Seiten der Veranstaltung');
    $farbe = imagecolorat(imagecreatefrompng($ordner . '/' . va_icon_datei('vorschau')), 5, 5);
    pruefe((($farbe >> 16) & 0xFF) === farbe_rgb(VA_ICON_GRUND)[0] && (($farbe >> 8) & 0xFF) === farbe_rgb(VA_ICON_GRUND)[1] && ($farbe & 0xFF) === farbe_rgb(VA_ICON_GRUND)[2], 'Vorschaubild mit Icon: Rand in hellem Orange');
    // Sicherung nimmt die Icons mit (sonst fehlten sie nach dem Wiederherstellen)
    $sich = sicherung_anlegen('Test Icon');
    foreach (VA_ICON_ARTEN as $endung) {
        @unlink($ordner . '/' . $name . $endung . '.png');
    }
    pruefe(sicherung_pruefen($sich) === null && sicherung_wiederherstellen($sich, null) === null && is_file($ordner . '/' . $name . '-vorschau.png'), 'Sicherung und Wiederherstellen mit Icon');
    va_zwischenspeicher_leeren();
    // Kopie der Veranstaltung teilt das Icon; Entfernen bei einer löscht die Dateien erst, wenn keine es mehr nutzt
    $kopie = va_anlegen('kopie2027', 'Kopie', va_id(), null);
    pruefe(va_icon_name($kopie['id']) === $name, 'Kopie der Veranstaltung übernimmt das Icon');
    va_icon_entfernen(null);
    pruefe(va_icon_datei('icon') === null && is_file($ordner . '/' . $name . '-512.png'), 'entfernt: Veranstaltung ohne Icon, Dateien bleiben für die Kopie');
    db_ausfuehren("DELETE FROM va_einstellung WHERE schluessel = 'icon'");
    touch($ordner . '/' . $name . '-512.png', time() - 7200);
    touch($ordner . '/' . $name . '-180.png', time() - 7200);
    touch($ordner . '/' . $name . '-vorschau.png', time() - 7200);
    foto_aufraeumen();
    pruefe(!is_file($ordner . '/' . $name . '-512.png'), 'Aufräumen löscht Icons, die keine Veranstaltung mehr nutzt');
    unset($_SERVER['REQUEST_URI']);
}
