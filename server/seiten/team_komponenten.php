<?php
declare(strict_types=1);

/*
 * /team/komponenten (AP-17 Unterpunkt 6, E-64 (1); nicht in der Navigation; nur BetreiberInnen,
 * in jeder Umgebung): das Komponentenblatt. Zeigt jeden Helfer aus
 * formular_lib/html_lib und jede Komponente aus site.css einmal mit ihren
 * Varianten und Tönen, darunter den Aufruf als Text. Es ist die Vorlage für
 * neue Seiten und der
 * Regressionstest für das CSS im Browser-Durchlauf.
 *
 * Alle Formulare hier sind Beispiele: Ein Absenden ändert nichts.
 */

$konto = team_tor(['betreiber']);
if (ist_post()) {
    fertig('hinweis', 'Beispiel – es wurde nichts geändert.', '/team/komponenten');
}

$ziel = '/team/komponenten';
$muster = fn(string $html, string $code): string => '<div class="kb-muster">' . $html . '</div><pre class="kb-code">' . e($code) . '</pre>';
$abschnitt = fn(string $id, string $titel, string $text = ''): string => '<h2 class="zwischen" id="' . e($id) . '">' . e($titel) . '</h2>'
    . ($text !== '' ? '<p class="meta klein">' . e($text) . '</p>' : '');
$kuerzel = fn(string $typ, string $text): string => programm_kuerzel_html(['typ' => $typ, 'kuerzel' => $text]);

team_seite_kopf($konto, 'Komponenten', '/team/komponenten', ['skripte' => ['rechte.js', 'programm.js']]);
?>
<p class="text">Jede Komponente einmal mit ihren Varianten, darunter der Aufruf. Neue Seiten bauen sich hieraus; neue CSS-Klassen kommen nur mit einem Eintrag hier dazu (E-64). Alle Knöpfe auf dieser Seite sind Beispiele und ändern nichts.</p>
<nav aria-label="Abschnitte" class="filter">
    <?php foreach (['typografie' => 'Typografie', 'knoepfe' => 'Knöpfe', 'felder' => 'Felder', 'kaesten' => 'Kästen', 'chips' => 'Chips', 'meldungen' => 'Meldungen', 'kacheln' => 'Kacheln', 'filter' => 'Filter', 'tabellen' => 'Tabellen', 'gruppen' => 'Gruppen und Schublade', 'programm' => 'Programm-Liste', 'vortragsblock' => 'Vortragsblock', 'dialoge' => 'Dialoge', 'menues' => 'Menüs', 'navigation' => 'Team-Navigation', 'startseite' => 'Startseite', 'oeffentlich' => 'Öffentliche Seiten'] as $id => $t): ?>
    <?= knopf_link('#' . $id, $t, 'zweit klein') ?>
    <?php endforeach; ?>
</nav>

<?= $abschnitt('typografie', 'Typografie') ?>
<?= $muster('<p class="kicker">Kicker</p><h1 class="titel">Titel</h1><h2 class="zwischen">Zwischentitel</h2><p class="unterkopf">Unterkopf <span class="meta">– mit Zusatz</span></p><p class="text">Fließtext mit <span class="meta">Meta</span>, <span class="mono">Mono 12:30</span> und <span class="klein">klein</span>.</p><p><span class="etikett">Etikett</span></p>',
    '<p class="kicker">…</p><h1 class="titel">…</h1><h2 class="zwischen">…</h2><p class="unterkopf">…</p>' . "\n" . '<span class="meta">, "mono", "klein", "etikett"' . "\n" . 'seiten_kopfzeile($titel, $kicker, $text)  // Kopf öffentlicher Seiten') ?>

<?= $abschnitt('knoepfe', 'Knöpfe', 'Normal 44 px, klein 36 px. Ohne Art: gefüllt; zweit: Rahmen; gefahr: Rahmen in der Warnfarbe für Löschen und Stornieren; haupt: der eine wichtigste Knopf; Klasse gross: über die volle Breite am Ende eines öffentlichen Formulars.') ?>
<?= $muster('<div class="aktionen">' . knopf('Speichern', '', ['typ' => 'button']) . knopf('Abbrechen', 'zweit', ['typ' => 'button']) . knopf('Löschen …', 'gefahr', ['typ' => 'button']) . knopf_link('#knoepfe', 'Anmelden', 'haupt') . knopf('Gesperrt', '', ['gesperrt' => true]) . '</div>'
    . '<div class="aktionen abstand">' . knopf('Klein', 'klein', ['typ' => 'button']) . knopf('Zweit klein', 'zweit klein', ['typ' => 'button']) . knopf('Gefahr klein', 'gefahr klein', ['typ' => 'button']) . '<a class="klein-link" href="#knoepfe">Klein-Link</a><button class="link-knopf" type="button">Link-Knopf</button></div>'
    . '<div class="aktionen abstand">' . aktion_knopf($ziel, 'beispiel', ['id' => 1], 'Aktion (aktion_knopf)') . '</div>'
    . '<div class="abstand">' . knopf('Anmelden', 'haupt', ['klasse' => 'gross', 'html' => 'Anmelden<span class="zusatz">kostenlos</span>', 'typ' => 'button']) . '</div>',
    "knopf('Speichern')   knopf('Löschen …', 'gefahr')   knopf_link('/ziel', 'Abbrechen', 'zweit')   // Art: '', zweit, gefahr, haupt, dazu klein; 'klasse' => 'gross' mit <span class=\"zusatz\">\nknopf('Gesperrt', '', ['gesperrt' => true])   // \$opt: html, typ, klasse, attr, tag 'summary'\naktion_knopf(\$ziel, 'aktion', ['id' => 1], 'Text', 'zweit klein')   // auch klein-link, link-knopf") ?>

<?= $abschnitt('felder', 'Felder', 'Ein Markup für alle Felder: Label, Element, Hilfe, Fehler; aria-describedby zeigt auf Hilfe und Fehler.') ?>
<?= $muster('<form class="form" method="post" action="' . e($ziel) . '" novalidate>' . csrf_feld()
    . '<div class="paar">' . feld('kb_text', 'Textfeld', ['wert' => 'Wert', 'hilfe' => 'Hilfetext unter dem Feld.', 'zusatz' => '(freiwillig)'])
    . feld('kb_fehler', 'Mit Fehler', ['wert' => 'falsch', 'fehler' => 'So geht das nicht.', 'pflicht' => true]) . '</div>'
    . '<div class="paar">' . feld('kb_auswahl', 'Auswahl', ['typ' => 'auswahl', 'optionen' => ['a' => 'Erste', 'b' => 'Zweite'], 'leer' => 'Bitte wählen'])
    . feld('kb_datum', 'Datum und Zeit', ['typ' => 'datetime-local', 'wert' => '2027-01-30T19:30']) . '</div>'
    . '<div class="paar">' . feld('kb_kurz', 'Kurze Beschriftung', ['wert' => 'Wert'])
    . feld('kb_umbruch', 'Lange Beschriftung, die in zwei Spalten in die nächste Zeile umbricht', ['typ' => 'auswahl', 'optionen' => ['a' => 'Erste', 'b' => 'Zweite'], 'hilfe' => 'Die Felder bleiben auf einer Höhe.']) . '</div>'
    . feld('kb_lang', 'Textfeld lang', ['typ' => 'textarea', 'wert' => 'Mehrere Zeilen …'])
    . feld('kb_wahl', 'Auswahl als Reihe', ['typ' => 'radio-reihe', 'optionen' => ['ja' => 'Ja', 'nein' => 'Nein', 'egal' => 'Egal'], 'wert' => 'ja'])
    . feld('kb_wahl_pflicht', 'Auswahl ohne Vorauswahl', ['typ' => 'radio-reihe', 'optionen' => ['ja' => 'Ja', 'nein' => 'Nein'], 'pflicht' => true, 'zusatz' => '(Pflicht)', 'fehler' => 'Bitte wähle eine Möglichkeit.'])
    . '<div class="feld haken-liste">' . feld('kb_haken', 'Haken mit Text', ['typ' => 'haken', 'wert' => true])
    . '<fieldset class="feld nl-interessen"><legend>Newsletter der Dachmarke</legend><p>Ohne eigenen Haken: Wer ein Interesse wählt, bestellt ihn.</p><div class="wahl-reihe"><label class="haken"><input type="checkbox" checked><span>Klinik</span></label><label class="haken"><input type="checkbox"><span>Präklinik</span></label></div></fieldset></div>'
    . '<h2 class="schritt"><span>2</span> Nummerierter Abschnitt (.schritt)</h2>'
    . '<div class="aktionen">' . knopf('Speichern') . knopf_link($ziel, 'Abbrechen', 'zweit') . '</div></form>',
    "<div class=\"paar\">feld(…)feld(…)</div>   // ab 760 px nebeneinander, Felder auf einer Höhe, auch wenn eine Beschriftung umbricht; von Hand: <div class=\"feld\"><label>…</label><div class=\"feld-innen\">…</div></div>\n"
    . "feld('name', 'Label', ['wert' => …, 'hilfe' => …, 'fehler' => …, 'pflicht' => true, 'zusatz' => '(freiwillig)', 'attr' => […]])\n"
    . "feld(…, ['typ' => 'auswahl', 'optionen' => […], 'leer' => 'Bitte wählen'])   // auch textarea, haken, radio, radio-reihe, zahl, passwort, email, date …\n"
    . "wert(\$eingabe, \$datensatz, 'name')   // Eingabe nach Fehler, sonst gespeicherter Wert\n"
    . "profil_felder_html(\$werte, \$fehler, ['email' => 'frei|fest|ohne', 'pflicht' => …, 'cme' => …, 'hinweise' => …])\n"
    . "nl_listen_html(\$gewaehlt, \$interessen, \$abos)   // Newsletter-Listen mit Interessen bei der Dachmarke: <fieldset class=\"feld nl-interessen\">") ?>

<?= $muster('<form class="formular" method="post" action="' . e($ziel) . '">' . csrf_feld()
    . feld_va_rechte('kb-rechte', ['alle' => false, 'reihen' => array_slice(array_column(va_reihen(), 'id'), 0, 1), 'va' => []]) . knopf('Speichern') . '</form>',
    "feld_va_rechte('rechte-neu', \$werte, \$fehler, ['rolle_feld' => 'rolle'])   // Team-Konten: Reihen mit Haken und Aufklapp-Knopf, darunter ihre Veranstaltungen (rechte.js)\n"
    . "va_rechte_pruefen(\$_POST, \$kontoId)   // ['werte' => ['alle', 'va', 'reihen'], 'fehler' => ['umfang' => …]]") ?>

<?= $abschnitt('kaesten', 'Kästen') ?>
<?= $muster('<div class="team-raster">' . kasten_auf() . kasten_titel('Kasten', ['stufe' => 3]) . '<p>Standardfläche für Inhalte.</p>' . kasten_zu()
    . kasten_auf('akzent') . kasten_titel('Akzent-Kasten', ['stufe' => 3]) . '<p>Mit Linie in der Zweitfarbe oben.</p>' . kasten_zu()
    . kasten_auf('gefahr') . kasten_titel('Gefahr-Kasten', ['stufe' => 3]) . '<p>Umrandung für folgenreiche Aktionen.</p>' . kasten_zu()
    . '<div class="merke"><p class="kicker">Merke</p><p>Hervorgehobener Hinweis im Text.</p></div>'
    . '<div class="angebot"><p class="kicker">Angebot</p><p>Eigene helle Fläche.</p></div>'
    . '<div class="ersetzt"><p class="kicker">Ersetzt</p><p>Was wegfällt.</p></div>'
    . '<div class="als-naechstes"><p class="naechstes-zeile"><span>Als Nächstes</span>' . knopf_link('#kaesten', 'Weiter', 'zweit klein') . '</p></div>'
    . '<div class="gefahrenzone"><p class="unterkopf">Gefahrenzone</p><p>Bereich für Löschen und Zurücksetzen.</p></div>'
    . '<div class="status-band"><span class="sticker">Angemeldet</span><span class="mono">Status-Band</span></div>'
    . '<div class="zettel"><p class="zettel-kopf">Notiz vom Team</p><p>Schräg, mit Schatten; groß im Popup.</p></div></div>',
    'kasten_auf(\'\' | \'akzent\' | \'gefahr\', [\'tag\' => \'section\', \'klasse\' => …, \'attr\' => […]]) … kasten_zu(\'section\')' . "\nkasten_titel('Überschrift', ['stufe' => 3, 'id' => 'h-…'])   // Überschrift im Kasten; Standard h2\n" . '<div class="merke">, <div class="angebot">, <div class="ersetzt">,' . "\n" . '<div class="als-naechstes">, <div class="gefahrenzone">, <div class="status-band">, <div class="zettel">') ?>

<?= $abschnitt('chips', 'Chips und Etiketten', 'chip() mit Ton; Status über VA_STATUS_CHIP, PLATZ_STATUS_CHIP, RM_STATUS_CHIP, ANM_STATUS_CHIP, BETRIEB_AMPEL_CHIP.') ?>
<?= $muster('<p class="aktionen">' . chip('ok', 'ok') . chip('offen', 'offen') . chip('wl', 'wl') . chip('gesperrt', 'gesperrt') . chip('warnung', 'warnung') . chip('rolle', 'Rolle') . chip('rolle-leise', 'Rolle leise') . '</p>'
    . '<p class="aktionen">' . $kuerzel('vortrag', 'VT 01') . $kuerzel('fall', 'FB 01') . $kuerzel('workshop', 'WS 01') . $kuerzel('station', '') . '<span class="schild">Dein Platz</span></p>'
    . '<p class="aktionen"><span class="sticker">Sticker</span></p>',
    "chip('ok|offen|wl|gesperrt|warnung|rolle|rolle-leise', 'Text', 'Titel beim Zeigen')\nchip(VA_STATUS_CHIP[\$status], VA_STATUS[\$status])\nprogramm_kuerzel_html(\$punkt)   // .format.workshop | .fall | .vortrag | .station (OFFEN)\n<span class=\"schild\">, <span class=\"sticker\">") ?>

<?= $abschnitt('meldungen', 'Meldungen') ?>
<?= $muster(meldung_html('Gespeichert.', 'ok') . meldung_html('Bitte beachten: Hinweis.') . meldung_html(NICHT_GESPEICHERT_TEXT, 'fehler') . fehler_html(['vorname' => 'Bitte den Vornamen eintragen.', 'Noch ein Fehler ohne Feld.'])
    . '<p class="feldfehler">Fehler an einem Feld</p>' . leer_hinweis('Einträge', true)
    . '<div class="entwurf-banner"><span><strong>Entwurf-Band.</strong> Gespeichert, aber nicht veröffentlicht.</span><span class="eb-knoepfe">' . knopf('Ansehen', 'zweit klein', ['typ' => 'button']) . knopf('Veröffentlichen', 'klein', ['typ' => 'button']) . '</span></div>'
    . '<p class="va-archiv"><strong>Archiv:</strong> Diese Veranstaltung ist vorbei.</p>'
    . kasten_auf('', ['klasse' => 'sicherheit']) . '<div class="pflicht-balken">Pflicht-Balken: zuerst den zweiten Faktor einrichten.</div>' . kasten_zu(),
    "meldung_html('Text', 'ok|hinweis|fehler')   // auch Liste oder Flash-Meldung; seite_kopf(…, ['meldung' => true])\nfehler_html(\$fehler)   // Liste, auch mit Feldnamen als Schlüssel\nmeldung_html(NICHT_GESPEICHERT_TEXT, 'fehler')\nleer_hinweis('Einträge', \$gefiltert)   // „Keine Einträge in dieser Auswahl.“\n<div class=\"entwurf-banner\">, <p class=\"va-archiv\">, <div class=\"pflicht-balken\">") ?>

<?= $abschnitt('kacheln', 'Kacheln') ?>
<?= $muster('<div class="kacheln">' . kachel('Anmeldungen', '42 / 120', '35 bestätigt · +3 seit gestern', ['#kacheln', 'Personen']) . kachel('Warteliste', 7, 'über 2 Termine') . kachel('Mails heute', '12 / 400') . '</div>'
    . '<div class="kacheln kompakt abstand-oben-klein">' . kachel('Mail nicht bestätigt', 12, 'Link noch nicht geklickt.', ['#kacheln', 'Zeigen'], aktion_knopf($ziel, 'beispiel', [], 'Erinnerung senden …')) . kachel('Warteliste Symposium', 3, 'Wartet auf einen Platz.', ['#kacheln', 'Zeigen']) . '</div>',
    "kachel('Label', \$zahl, 'Meta', ['/pfad', 'Linktext'], \$zusatzHtml)\n<div class=\"kacheln kompakt\">   // über einer Liste (Personen, AP-24): schmaler, Handy zwei nebeneinander ohne Meta") ?>

<?= $abschnitt('filter', 'Filter und Suche') ?>
<?= $muster(filter_leiste(['ziel' => $ziel, 'suche' => true, 'felder' => feld('kb_q', 'Suchen', ['typ' => 'search', 'sr' => true, 'ohne_rahmen' => true, 'wert' => '', 'attr' => ['placeholder' => 'Name, Adresse']]), 'nach_html' => '<a class="klein-link" href="#filter">Link daneben</a>'])
    . filter_chips(['alle' => ['Alle', 12], 'wl' => ['Warteliste', 3], 'offen' => 'Offen'], 'wl', fn($k) => $ziel . '?f=' . $k . '#filter'),
    "filter_leiste(['ziel' => \$pfad, 'suche' => true, 'versteckt' => […], 'felder' => feld(…, ['sr' => true, 'ohne_rahmen' => true]), 'knopf' => 'Suchen'])\nfilter_chips(\$optionen, \$aktiv, fn(\$k) => \$href)   // einzeln: filter_knopf(\$href, 'Unvollständig', \$zahl, \$an)") ?>

<?= $abschnitt('tabellen', 'Tabellen', 'table.t; mit .karten unter 1000 px jede Zeile als Karte, mit .karten-immer in jeder Breite (schmale Spalten).') ?>
<?= $muster(tabelle_auf(['Name', 'Status', 'Workshops'])
    . '<tr><td data-label="Name">Erika Muster</td><td data-label="Status">' . chip('ok', 'Angemeldet') . '</td><td data-label="Workshops" class="mono klein">WS 01 19:30</td></tr>'
    . '<tr class="gewaehlt"><td data-label="Name">Ben Beispiel</td><td data-label="Status">' . chip('wl', 'Warteliste') . '</td><td data-label="Workshops" class="mono klein">–</td></tr>' . tabelle_zu()
    . '<dl class="liste-def abstand-oben-klein"><div><dt>Liste</dt><dd>Begriff und Wert</dd></div><div><dt>Status</dt><dd>' . chip('offen', 'offen') . '</dd></div></dl>',
    "tabelle_auf(['Name', 'Status', 'Adresse' => 'pz-breit'])   // Spalten als Text oder Text => Klasse; ['html' => …] roh; null = weglassen\n… <td data-label=\"Status\"> … tabelle_zu()\ntabelle_auf(\$spalten, 'karten' | 'immer' | '', ['klasse' => …, 'rahmen_klasse' => …, 'ohne_rahmen' => true])\n" . '<tr class="gewaehlt">, <dl class="liste-def">') ?>

<?= $abschnitt('gruppen', 'Gruppen und Schublade (AP-24)', 'Lange Listen (Personen) in aufklappbaren Gruppen mit Balken (eine Farbe) und Zahl in festen Spalten, in allen Gruppen an derselben Stelle; der Text nennt das Ganze („12 von 60 Personen“, „9 / 12 fest“), .termine gibt ihm mehr Platz; .pz-breit blendet eine Spalte unter 1000 px aus, .pz-tablet unter 760 px. Die gewählte Zeile öffnet die Schublade rechts über der Liste (nicht hier gezeigt, sie legt sich über die ganze Seite: /team/personen?a=…).') ?>
<?= $muster('<div class="pz-gruppen termine"><details class="pz-gruppe" open><summary><span class="pz-titel">WS 01 Atemweg · 19:30–20:15</span>'
    . balken_html(75, 100, ['klasse' => 'pz-balken']) . '<span class="pz-zahl">9 / 12 fest · 2 Warteliste</span></summary>'
    . tabelle_auf(['Name', 'Adresse' => 'pz-breit', 'Berufsgruppe' => 'pz-tablet', 'Workshops', 'Status'], '', ['klasse' => 'pz-tabelle'])
    . '<tr><td><a href="#gruppen">Erika Muster</a></td><td class="pz-breit pz-kurz meta">erika@example.org</td><td class="pz-tablet">ÄrztIn</td><td><span class="pz-ws">' . chip('ok', 'WS 01 19:30') . chip('wl', 'WS 02 (W)') . '</span></td><td>' . chip('ok', 'Angemeldet') . '</td></tr>'
    . '<tr class="gewaehlt"><td><a href="#gruppen">Ben Beispiel</a> ' . chip('wl', 'Mail nicht zugestellt') . '</td><td class="pz-breit pz-kurz meta">ben.mit.einer.langen.adresse@example.org</td><td class="pz-tablet">Pflege/MFA</td><td>–</td><td>' . chip('offen', 'Mail nicht bestätigt') . '</td></tr>' . tabelle_zu()
    . '<p class="pz-mehr">' . knopf_link('#gruppen', 'Alle 37 zeigen', 'zweit klein') . '</p></details>'
    . '<details class="pz-gruppe"><summary><span class="pz-titel">Zugeklappt</span>' . balken_html(20, 100, ['klasse' => 'pz-balken']) . '<span class="pz-zahl">12 von 60 Personen</span></summary><p class="pz-mehr meta klein">Noch niemand.</p></details></div>',
    "team_gruppen(\$personen, 'status|termin|beruf|institution')   // [['schluessel', 'titel', 'personen', 'termin']]\n"
    . "<div class=\"pz-gruppen [termine]\"><details class=\"pz-gruppe\" id=\"gruppe-…\" [open]><summary><span class=\"pz-titel\">…</span>balken_html(…, ['klasse' => 'pz-balken'])<span class=\"pz-zahl\">…</span></summary>\n"
    . "tabelle_auf(['Name', 'Adresse' => 'pz-breit', 'Berufsgruppe' => 'pz-tablet'], '', ['klasse' => 'personen pz-tabelle']) … <td class=\"pz-kurz\" title=\"…\"> (… statt Umbruch) … <span class=\"pz-ws\">chip(…)</span> … <p class=\"pz-mehr\">\n"
    . "Schublade: <a class=\"schublade-grund\" href=\"\$zu\"></a>kasten_auf('', ['tag' => 'aside', 'klasse' => 'detail schublade', 'attr' => ['aria-labelledby' => 'schublade-titel', 'data-zu' => \$zu]])<div class=\"schublade-kopf\">… Schließen</div>meldung_html(flash_holen())<h2 id=\"schublade-titel\">   // dazu team_seite_kopf(…, ['schublade' => true])\n"
    . "<div class=\"kacheln kompakt\"> kachel('Label', \$zahl, 'Meta', [\$href, 'Zeigen'], \$zusatzHtml)   // Zu erledigen mit Knopf, auf dem Handy ohne Meta; <select data-auto-senden> schickt sein Formular gleich ab") ?>

<?= $abschnitt('programm', 'Programm-Liste, Dozierende und Vorschau (AP-25)', 'Tagesplan über die volle Breite: Spalten Zeit, Titel, Ort, Dozierende, Plätze, Status; rechts feste Breiten, damit eingerückte Zeilen im Block dieselben Kanten haben. Ort und Dozierende unter 1000 px weg (.pz-breit), Plätze unter 760 px (.pz-tablet). Bearbeiten in der Schublade (.schublade.breit ab 760 px für Programmpunkte), darunter die Vorschau als echte Seite im iframe (vorschau.js); beim Programmpunkt über den Umschalter im Kopf (AP-31).') ?>
<?= $muster('<div class="pg-kopf" aria-hidden="true"><span>Zeit</span><span>Titel</span><span class="pz-breit">Ort</span><span class="pz-breit">Dozierende</span><span class="pz-tablet">Plätze</span><span>Status</span><span></span></div>'
    . '<ol class="pg-liste"><li><div class="pg-zeile block"><a class="pg-link" href="#programm"><span class="mono">19:30–21:30</span><span class="pg-titel pg-weit"><strong>Workshop-Block</strong> <span class="meta klein">Workshop-Block · 2 Einträge</span></span><span>' . chip('offen', 'veröffentlicht') . '</span></a><span class="griff" aria-hidden="true">' . icon('drag_indicator', 24) . '</span></div>'
    . '<ol class="pg-kinder"><li><div class="pg-zeile aktiv"><a class="pg-link" href="#programm"><span class="mono">19:30–20:15</span><span class="pg-titel">' . $kuerzel('workshop', 'WS 01') . ' Atemweg<span class="meta klein pg-unter">Untertitel</span></span><span class="pz-breit klein">Skills-Lab 1</span><span class="pz-breit klein">Ben Beispiel</span>'
    . '<span class="pz-tablet pg-plaetze">' . balken_html(75, 100, ['klasse' => 'pg-balken']) . '<span class="mono klein">9/12</span></span><span>' . chip('wl', 'nicht veröffentlicht') . '</span></a><span class="griff" aria-hidden="true">' . icon('drag_indicator', 24) . '</span></div></li>'
    . '<li><div class="pg-zeile"><a class="pg-link" href="#programm"><span class="mono">19:30–21:30</span><span class="pg-titel">' . $kuerzel('station', '') . ' Station</span><span class="pz-breit klein">Foyer</span><span class="pz-breit klein"></span><span class="pz-tablet pg-plaetze"><span class="meta">–</span></span><span>' . chip('offen', 'veröffentlicht') . '</span></a><span class="griff-platz" aria-hidden="true"></span></div></li></ol></li></ol>'
    . tabelle_auf([['html' => '<a href="#programm" aria-current="true">Person ↓</a>'], ['html' => '<a href="#programm">Programmpunkte</a>'], 'Foto' => 'pz-tablet', 'Kurzbio' => 'pz-tablet'], '', ['klasse' => 'doz-tabelle', 'rahmen_klasse' => 'abstand-oben-klein'])
    . '<tr class="gewaehlt"><td><a class="doz" href="#programm"><span class="foto" aria-hidden="true">E</span><span><strong>Erika Muster</strong><br><span class="meta klein">Oberärztin</span></span></a></td><td><span class="doz-punkte"><a href="#programm">' . $kuerzel('vortrag', 'VT 01') . ' <span class="mono klein">18:15</span></a><a href="#programm">' . $kuerzel('workshop', 'WS 01') . ' <span class="mono klein">19:30</span></a></span></td><td class="pz-tablet">' . chip('ok', 'Foto') . '</td><td class="pz-tablet">' . chip('offen', 'fehlt') . '</td></tr>' . tabelle_zu(),
    "<div class=\"pg-kopf\">…</div><ol class=\"pg-liste\"><li><div class=\"pg-zeile [block|vblock|aktiv|pause|geaendert|neu|pg-neu-punkt]\"><a class=\"pg-link\"><span class=\"mono\">Zeit</span><span class=\"pg-titel [pg-weit]\">… <span class=\"pg-unter\"></span></span>\n"
    . "  <span class=\"pz-breit\">Ort</span><span class=\"pz-breit\">Dozierende</span><span class=\"pz-tablet pg-plaetze\">balken_html(…, ['klasse' => 'pg-balken'])</span><span>Status</span></a><span class=\"griff|griff-platz\"></span></div><ol class=\"pg-kinder\">…\n"
    . "tabelle_auf(\$spalten, '', ['klasse' => 'doz-tabelle']) … <a class=\"doz\"><span class=\"foto\"> … <span class=\"doz-punkte\">\n"
    . "Vorschau: <form data-vorschau=\"/team/…/vorschau\" data-vorschau-ziel=\"name\"> + <div class=\"sb-vorschau\" data-vorschau-box hidden><iframe name=\"name\" class=\"sb-vorschau-frame\"></iframe></div> (vorschau.js)\n"
    . "Vorschau-Seite: seite_kopf(…, ['vorschau' => [], 'nav' => false]) + <div class=\"innen vorschau-punkt\">programm_html(\$punkte, ['nur' => \$id, 'popup_offen' => \$id])  // Popup als .popup-statisch") ?>

<?= $abschnitt('programmpunkt', 'Programmpunkt: Maske und Termine (AP-31)', 'Fester Kopf der breiten Schublade (.schublade-kopf.fest) mit Art, Titel, Umschalter und Schließen. Das Formular steht in Gruppen (.pg-teil), selten Gebrauchtes zugeklappt unter .pg-mehr; dessen Zeile zeigt, was gesetzt ist. Neu beginnt mit der Wahl der Art (.pg-arten). Ein gespeicherter Termin wird mit „Entfernen“ durchgestrichen (tr.weg) und erst beim Speichern gelöscht (programm-team.js).') ?>
<?= $muster('<div class="stapel"><div class="schublade-kopf fest"><div class="pg-wer"><p class="kicker">Workshop ' . chip('offen', 'veröffentlicht') . '</p><h3 class="zwischen">WS 01 Atemweg</h3></div>'
    . '<div class="geraet-wahl" role="group" aria-label="Ansicht (Muster)"><button type="button" aria-pressed="true">Bearbeiten</button><button type="button" aria-pressed="false">Vorschau</button></div>' . knopf_link('#programmpunkt', 'Schließen', 'zweit klein') . '</div>'
    . '<div class="pg-formular pg-punkt"><div class="pg-teil"><h3 class="kasten-titel">Termine</h3><table class="pg-termine"><thead><tr><th>Beginn</th><th>Ende</th><th>Plätze</th><th>Belegt</th><th>Leitung</th><th></th></tr></thead><tbody>'
    . '<tr><td data-titel="Beginn"><input type="time" value="19:30" aria-label="Beginn"></td><td data-titel="Ende"><input type="time" value="20:15" aria-label="Ende"></td><td data-titel="Plätze"><input type="number" value="12" aria-label="Plätze"></td><td class="n" data-titel="Belegt">9</td><td class="t-leitung" data-titel="Leitung"><details class="t-doz"><summary>wie Workshop</summary><div class="t-doz-wahl">Auswahl</div></details></td><td class="t-aktion"><button type="button" class="klein-link">Duplizieren</button></td></tr>'
    . '<tr class="weg"><td data-titel="Beginn"><input type="time" value="20:15" aria-label="Beginn" readonly></td><td data-titel="Ende"><input type="time" value="21:00" aria-label="Ende" readonly></td><td data-titel="Plätze"><input type="number" value="12" aria-label="Plätze" readonly></td><td class="n" data-titel="Belegt">0</td><td class="t-leitung" data-titel="Leitung"><span class="meta klein">wie Workshop</span></td><td class="t-aktion"><button type="button" class="klein-link">Rückgängig</button></td></tr></tbody></table></div>'
    . '<div class="pg-teil"><h3 class="kasten-titel">Ort und Leitung</h3>' . feld('kb_ort', 'Ort', ['wert' => 'Skills-Lab 1']) . '</div>'
    . '<details class="pg-mehr"><summary><span><strong>Weitere Angaben</strong><span class="meta klein">Workshop · Kürzel WS 01 · Block automatisch nach Uhrzeit</span></span>' . icon('keyboard_arrow_down', 24) . '</summary><div class="paar">' . feld('kb_kuerzel', 'Kürzel', ['wert' => 'WS 01']) . feld('kb_bring', 'Mitbringen') . '</div></details></div>'
    . '<ul class="pg-arten"><li><a href="#programmpunkt"><strong>Workshop-Block</strong><span class="meta klein">Zeitfenster für Workshops und Stationen</span></a><p class="meta klein">Im Block oder einzeln</p><ul><li><a href="#programmpunkt"><strong>Workshop</strong><span class="meta klein">mit Terminen, Plätzen und Anmeldung</span></a></li></ul></li>'
    . '<li><a href="#programmpunkt"><strong>Pause / Info</strong><span class="meta klein">Pause, Begrüßung, Hinweis</span></a></li></ul></div>',
    "<div class=\"schublade-kopf fest\"><div class=\"pg-wer\">kicker, Titel</div><div class=\"geraet-wahl\" data-vorschau-wahl=\"name des iframe\" hidden><button data-ansicht=\"formular|vorschau\"></div>Schließen</div>\n"
    . "<div class=\"rollt\"><div class=\"pg-ansicht\" data-ansicht-inhalt=\"formular\">…</div><div class=\"pg-ansicht\" data-ansicht-inhalt=\"vorschau\" hidden><iframe></div></div>   // vorschau.js\n"
    . "<form class=\"pg-formular pg-punkt\"><section class=\"pg-teil\" data-fuer=\"workshop\"><h3 class=\"kasten-titel\">…</section><details class=\"pg-mehr\"><summary>…</summary>…</details></form>\n"
    . "<table class=\"pg-termine\">… <td data-titel=\"Beginn\"> … <td class=\"t-leitung\"> … <td class=\"t-aktion\">, <tr class=\"weg\">\n<ul class=\"pg-arten\"><li><a href=\"?neu=block\"><strong>Block</strong><span class=\"meta klein\">…</a><p class=\"meta klein\">…</p><ul><li><a href=\"?neu=art\">…</ul></li>") ?>

<?= $abschnitt('plakette', 'Infoplakette bei Dozierenden (E-110)', 'Name im Programm mit gepunkteter Linie. Ab 760 px erscheint die Plakette am Namen: beim Überfahren, mit der Tastatur oder per Klick; darunter öffnet ein Tipp sie modal am unteren Rand. Was nicht hinterlegt ist, entfällt; ohne Funktion, Kurzbio und Foto steht nur der Name da.') ?>
<?php $plakettePunkte = [['id' => 1, 'typ' => 'vortrag', 'kuerzel' => 'VT 01', 'titel' => 'Sepsis', 'beginn' => '18:15', 'zeiten' => ['18:15']], ['id' => 2, 'typ' => 'workshop', 'kuerzel' => 'WS 01', 'titel' => 'Atemweg', 'beginn' => '19:30', 'zeiten' => ['19:30', '20:30']]]; ?>
<?= $muster('<div class="pp-wer">' . programm_person_html(['name' => 'Dr. Erika Muster', 'funktion' => 'Oberärztin, Zentrale Notaufnahme', 'kurzbio' => '<p>Seit 12 Jahren in der Notaufnahme.</p>', 'foto' => null], $plakettePunkte, 1)
    . programm_person_html(['name' => 'Ben Beispiel', 'funktion' => 'Notfallsanitäter', 'kurzbio' => '', 'foto' => null], [], 1)
    . programm_person_html(['name' => 'Organisationsteam', 'funktion' => '', 'kurzbio' => '', 'foto' => null], [], 1) . '</div>',
    "programm_person_html(\$person, \$auftritte, \$punktId)   // \$auftritte: dozent_auftritte(\$punkte)[id], ohne den Punkt \$punktId\n"
    . "<div class=\"wer\"><button class=\"wer-name\" data-plakette>Name</button><dialog class=\"plakette\"><div class=\"plakette-innen\"> .plakette-kopf, .plakette-bio, .plakette-auch   // programm.js") ?>

<?= $abschnitt('vortragsblock', 'Programm der Startseite: Kapitel und Vortragsblock (E-94, E-106)', 'Jedes Kapitel (.kapitel) hat ein Band mit Titel, ohne Zeit: .vortrag, .workshop oder .station; .pause steht ohne Band. Welche Kapitel es gibt, entscheidet programm_kapitel(). Darunter die Zeilen (.pp, Titel als h4), der Vortragsblock als Fläche ohne eigene Zeit (Vorträge als h5) oder das Zeitraster mit Startzeit in jedem Feld, auch bei Stationen. Im Tagesplan .pg-zeile.vblock (eigener Rand) mit .pg-kinder.vblock.') ?>
<?php $kapitelKopf = fn(string $titel, string $zeile): string => '<div class="kapitel-kopf"><h3>' . $titel . '</h3><p>' . $zeile . '</p></div>';
$programmZeile = fn(string $h, string $von, string $bis, string $titel, string $unter, string $wer): string => '<li class="pp"><div class="zeit">' . $von . '<small>bis ' . $bis . '</small></div><div><div class="titelzeile"><' . $h . '>' . $titel . '</' . $h . '></div><p>' . $unter . '</p></div><div class="pp-wer">' . $wer . '</div></li>'; ?>
<?= $muster('<div class="kapitel-liste">'
    . '<div class="kapitel pause"><ol class="programm">' . $programmZeile('h4', '18:00', '18:15', 'Ankommen', 'Pause ohne Band', 'Foyer') . '</ol></div>'
    . '<div class="kapitel vortrag">' . $kapitelKopf('Vorträge', 'Ort: Hörsaal') . '<ol class="programm">'
    . $programmZeile('h4', '18:15', '18:45', $kuerzel('vortrag', 'VT 01') . ' Vortrag', 'Untertitel', 'Erika Muster')
    . '<li class="pp vortragsblock"><h4>Titel des Vortragsblocks</h4><p>Untertitel</p><ol class="vb-liste">'
    . $programmZeile('h5', '18:45', '19:05', $kuerzel('vortrag', 'VT 02') . ' Erster Vortrag', 'Untertitel', 'Ben Beispiel')
    . $programmZeile('h5', '19:05', '19:15', $kuerzel('fall', 'FB 01') . ' Zweiter Vortrag', 'Untertitel', 'Fallbesprechung') . '</ol></li></ol></div>'
    . '<div class="kapitel workshop">' . $kapitelKopf('Titel des Workshop-Blocks', 'Workshops mit Anmeldung') . '<div class="ws-inhalt"><div class="gz"><span class="gl"><span class="gl-titel">' . $kuerzel('workshop', 'WS 01') . ' Workshop</span></span>'
    . '<div class="gs"><span class="gb termin"><b>19:30</b> <span class="gb-stand">4 frei</span></span></div></div><div class="gz"><span class="gl"><span class="gl-titel">' . $kuerzel('workshop', 'WS 02') . ' Workshop</span></span><div class="gs"><span class="gb termin voll"><b>20:00</b> <span class="gb-stand">voll, Warteliste</span></span></div></div></div></div>'
    . '<div class="kapitel station">' . $kapitelKopf('Titel des Stationen-Blocks', 'Offene Stationen, ohne Anmeldung') . '<div class="ws-inhalt"><div class="gz"><span class="gl"><span class="gl-titel">Station</span></span><div class="gs"><span class="gb offen"><b>19:30</b> <span class="gb-stand">bis 20:30 · Foyer</span></span></div></div></div></div></div>'
    . '<ol class="pg-liste abstand-oben-klein"><li><div class="pg-zeile vblock"><a class="pg-link" href="#vortragsblock"><span class="mono">18:45–19:15</span><span class="pg-titel pg-weit"><strong>Titel des Blocks</strong> <span class="meta klein">Vortragsblock · 1 Vortrag</span></span><span>' . chip('offen', 'veröffentlicht') . '</span></a><span class="griff" aria-hidden="true">' . icon('drag_indicator', 24) . '</span></div>'
    . '<ol class="pg-kinder vblock"><li><div class="pg-zeile"><a class="pg-link" href="#vortragsblock"><span class="mono">18:45–19:15</span><span class="pg-titel">' . $kuerzel('vortrag', 'VT 01') . ' Vortrag</span><span class="pz-breit klein">Hörsaal</span><span class="pz-breit klein"></span><span class="pz-tablet pg-plaetze"><span class="meta">–</span></span><span>' . chip('offen', 'veröffentlicht') . '</span></a><span class="griff" aria-hidden="true">' . icon('drag_indicator', 24) . '</span></div></li></ol></li></ol>',
    "programm_kapitel(programm_gliederung(\$punkte))   // Art, Titel, Zeile, gemeinsamer Ort, Einträge\n"
    . "<div class=\"kapitel-liste\"><div class=\"kapitel vortrag|workshop|station|pause [wsblock]\"><div class=\"kapitel-kopf\"><h3>…</h3><p>…</p></div>\n"
    . "  <ol class=\"programm\"><li class=\"pp\">… <h4> … <div class=\"pp-wer\"></li><li class=\"pp vortragsblock\"><h4> … <ol class=\"vb-liste\">…<h5></ol></li></ol>\n"
    . "  oder <div class=\"ws-inhalt\">Zeitraster: .gb.termin [.voll|.meins] mit <b>19:30</b> <span class=\"gb-stand\">4 frei</span></div></div></div>   // teil_programm.php\n"
    . "<div class=\"pg-zeile vblock\">…</div><ol class=\"pg-kinder vblock\">…</ol>") ?>

<?= $abschnitt('dialoge', 'Dialoge', 'bestaetigung_html(): ohne JavaScript aufklappbar, mit JavaScript der einheitliche Dialog (basis.js). Art gefahr = löschen, bestaetigen = freigeben, info = Hinweis.') ?>
<?= $muster('<div class="aktionen">'
    . bestaetigung_html('Löschen …', 'Der Eintrag wird gelöscht.', 'Ja, löschen', ['aktion' => 'beispiel'], ['ziel' => $ziel, 'titel' => 'Eintrag löschen?'])
    . bestaetigung_html('Freischalten …', 'Alle bekommen eine Mail.', 'Ja, freischalten', ['aktion' => 'beispiel'], ['ziel' => $ziel, 'art' => 'bestaetigen', 'titel' => 'Freischalten?', 'inhalt_html' => feld('kb_ohne_mail', 'ohne Mail', ['typ' => 'haken'])])
    . bestaetigung_html('Info …', 'Ein Hinweis ohne Entscheidung.', 'Verstanden', ['aktion' => 'beispiel'], ['ziel' => $ziel, 'art' => 'info', 'titel' => 'Gut zu wissen'])
    . '</div>',
    "bestaetigung_html('Knopf …', 'Frage', 'Ja, löschen', ['aktion' => …, 'id' => …], ['art' => 'gefahr|bestaetigen|info', 'titel' => …, 'inhalt_html' => …, 'ausloeser' => id, 'im_formular' => true])") ?>

<?= $abschnitt('knopfzeile', 'Feste Knopfzeile (AP-31)', 'knopfzeile(): bleibt am unteren Rand einer Schublade oder eines Popups stehen, nur .rollt darüber scrollt. Sobald ein Feld geändert ist, wird „Speichern“ hervorgehoben und „Noch nicht gespeichert“ erscheint; Schließen fragt dann nach (basis.js). Zum Ausprobieren ins Feld tippen.') ?>
<?= $muster('<form method="post" action="' . e($ziel) . '" autocomplete="off" novalidate>' . csrf_feld() . feld('kb_kz', 'Feld', ['wert' => 'Wert'])
    . knopfzeile(knopf_link('#knopfzeile', 'Abbrechen', 'zweit'), ['rechts_html' => knopf('Löschen', 'gefahr', ['klasse' => 'rechts', 'typ' => 'button'])]) . '</form>',
    "<div class=\"rollt\">…</div>\nknopfzeile(knopf_link(\$zu, 'Abbrechen', 'zweit'), ['text' => 'Speichern', 'form' => id, 'rechts_html' => …, 'offen' => \$fehler !== []])\nHandy: .rechts ist ausgeblendet, Löschen steht als .nur-handy am Ende des Inhalts\nws.geaendert(form), ws.verwerfen(funktion)") ?>

<?= $abschnitt('menues', 'Menüs', 'Menü-Karte für aufgeklappte Menüs (Zeilen-Menü, Personen-Menü, Veranstaltungs-Wechsler).') ?>
<?= $muster('<details class="zeilen-menue">' . knopf('Bearbeiten ', 'zweit klein', ['html' => 'Bearbeiten ' . icon('keyboard_arrow_down', 14), 'tag' => 'summary']) . '<div class="menue-karte zeilen-liste" role="menu"><button class="menue-punkt" type="button" role="menuitem">Punkt</button><button class="menue-punkt" type="button" role="menuitem">Noch ein Punkt</button><hr><button class="menue-punkt gefahr" type="button" role="menuitem">Sperren …</button></div></details>'
    . ' <details class="schlicht tabelle-details"><summary>Aufklapper ohne Dreieck (details.schlicht)</summary><p class="meta klein">Inhalt</p></details>',
    '<details class="zeilen-menue">knopf(\'…\', \'zweit klein\', [\'tag\' => \'summary\'])<div class="menue-karte zeilen-liste" role="menu"><button class="menue-punkt [gefahr]">' . "\n" . '<details class="schlicht">') ?>
<?= $abschnitt('navigation', 'Team-Navigation (AP-31)', 'Seitenleiste mit zwei Kästen: Kopf des ersten ist der Wechsler der Veranstaltung in der Hauptfarbe, darunter ihre Seiten; „Alle Veranstaltungen“ (nur BetreiberInnen) hat eine Kopfzeile auf Sand. Die aktive Seite liegt auf Sand mit oranger Linie links. Unter 1280 px Fensterbreite stehen stattdessen Wechsler und Menü-Knopf über dem Inhalt. Beide Formen stehen im Markup.') ?>
<?= $muster(team_navigation($konto, '/team/startseite'),
    "team_seite_kopf(\$konto, 'Titel', '/team/pfad')   // gibt die Navigation mit aus: team_navigation(\$konto, \$aktiv)\nTEAM_BEREICHE in html_lib.php: Bereich => [[Pfad, Name, nur BetreiberInnen]]; TEAM_BEREICH_ALLE = Bereich für alle Veranstaltungen\n<body class=\"team-seite\"> … <div class=\"team-rahmen\"><div class=\"team-spalten\"><div class=\"team-navi\"> … <div class=\"team-inhalt\">\n<nav class=\"team-leiste\"><div class=\"team-block [alle]\"><p class=\"team-block-kopf\"> … <p class=\"team-gruppe\">\n<details class=\"team-menue\"> … <nav class=\"team-menue-liste\"> mit <p class=\"team-gruppe [alle]\">, <details class=\"team-zweig\"><div class=\"team-kinder\">\nWechsler: <details class=\"va-wechsler\"><span class=\"va-wahl\"><span class=\"va-oben\">") ?>
<?= $abschnitt('startseite', 'Startseite und Einstellungen (AP-18)', 'Titel der Startseite in Größenstufen nach dem längsten unteilbaren Teil (start_titel_stufe()): XL bis 12 Zeichen, L bis 16, M bis 21, S darüber; Mindestgröße 2rem. Über 21 Zeichen passt ein Teil auch so nicht auf das Handy (390 px): titel-notfall, der Browser trennt.') ?>
<?= $muster('<div class="held"><h1 class="titel titel-xl">Klein <em>Groß</em></h1></div>'
    . '<div class="held"><h1 class="titel titel-l">Mustertaler <em>Winter-Notfallsymposium</em></h1></div>'
    . '<div class="held"><h1 class="titel titel-m">Fortbildungs&shy;abend <em>Präklinische&shy;Notfallversorgung</em></h1></div>'
    . '<div class="held"><h1 class="titel titel-s titel-notfall">Donaudampfschifffahrtsgesellschaftskapitän</h1></div>',
    "start_titel_html(\$titel)   // leer: Name der Veranstaltung; ohne em: alles nach dem ersten Wort betont\nstart_titel_stufe(\$html)['klasse']   // titel-xl | titel-l | titel-m | titel-s [titel-notfall]\n<div class=\"held\"><h1 class=\"titel titel-l\">…</h1></div>") ?>
<?= $muster('<form class="form" method="post" action="' . e($ziel) . '" novalidate>' . csrf_feld()
    . feld('kb_titel', 'Titel (Editor im Titel-Modus)', ['typ' => 'textarea', 'wert' => 'Mustertaler <em>Winter-Notfall' . "\u{AD}" . 'symposium</em>', 'attr' => ['rows' => 2] + editor_attr('titel'), 'hilfe' => 'Knöpfe „Betonen“ und „Trennstelle“; die Trennstelle erscheint als farbiger Strich.']) . '</form>',
    "feld('start_titel', 'Titel', ['typ' => 'textarea', 'attr' => ['rows' => 2] + editor_attr('titel')])   // .schreibfeld-titel, .trennstelle\nhtml_bereinigen(\$roh, 'titel')   // nur em und weiches Trennzeichen") ?>
<?= $muster('<div class="stapel"><div class="geraet-wahl" role="group" aria-label="Gerät"><button type="button" aria-pressed="true">Desktop</button><button type="button" aria-pressed="false">Handy</button><button type="button" aria-pressed="false">Tablet</button></div>'
    . '<div class="vorschau-hinweise"><p class="meldung hinweis">Titel: Größe L. Passt ohne Trennung.</p><p class="meldung fehler">Ein Wort passt nicht in die Zeile, der Browser trennt es selbst.</p></div></div>',
    "<div class=\"geraet-wahl\" role=\"group\"><button aria-pressed=\"true|false\">\n<div class=\"vorschau-hinweise\"> mit meldung hinweis|fehler (startseite.js)\n<div class=\"aktionen vorschau-steuer\"> mit Zoom (.geraet-wahl, data-zoom) und „Groß ansehen“\n<div class=\"vorschau-rahmen [zoom]\"><div class=\"vorschau-flaeche\"><iframe class=\"vorschau-frame\">   // Vorschau-Seite: body.vorschau-seite, Links ohne Wirkung\ndetails.st-vorschau[.vorschau-gross]   // füllt das Fenster\nSeite: form.st-raster > .st-felder (section.kasten > fieldset.st-gruppe, .st-fest, .aktionen.st-knoepfe schwebt unten), details.st-vorschau, .st-ohne-js") ?>
<?= $muster('<div class="einst-raster">' . kasten_auf('', ['tag' => 'section', 'klasse' => 'einst-kachel']) . '<details class="einst-auf" name="kb-einst"><summary class="einst-kopf">' . kasten_titel('Kachel', ['stufe' => 3]) . knopf('Bearbeiten', 'zweit klein', ['tag' => 'span', 'klasse' => 'einst-zu', 'attr' => ['aria-hidden' => 'true']]) . '<span class="meta klein einst-offen">wird bearbeitet</span></summary>'
    . '<form class="einst-form" autocomplete="off" method="post" action="' . e($ziel) . '" novalidate>' . csrf_feld() . '<div class="rollt stapel"><p class="meta klein">Ein Satz, wozu die Gruppe dient.</p><div class="felder">' . feld('kb_e1', 'Feld', ['wert' => 'Wert']) . feld('kb_e2', 'Noch ein Feld', ['wert' => '']) . '</div></div>'
    . knopfzeile(knopf('Abbrechen', 'zweit', ['attr' => ['name' => 'aktion', 'value' => 'abbrechen']])) . '</form></details>'
    . '<div class="einst-zus"><dl class="liste-def"><div><dt>Begriff</dt><dd>Zusammenfassung</dd></div><div><dt>Noch einer</dt><dd>Wert</dd></div></dl></div>' . kasten_zu('section')
    . kasten_auf('', ['tag' => 'section', 'klasse' => 'einst-kachel einst-start']) . '<div class="einst-kopf">' . kasten_titel('Startseite', ['stufe' => 3]) . knopf_link('#startseite', 'Zur Seite', 'zweit klein') . '</div><div class="einst-mini"><p class="kicker">Dachmarke · Kurzname</p><p class="titel">Mustertaler <em>Winter-Notfallsymposium</em></p><p class="meta klein">Untertitel</p></div>' . kasten_zu('section') . '</div>',
    "<div class=\"einst-raster\">kasten_auf('', ['tag' => 'section', 'klasse' => 'einst-kachel'])<details class=\"einst-auf\" name=\"einstellungen\" [open]>\n  <summary class=\"einst-kopf\">kasten_titel(…) <span class=\"einst-zu\">Bearbeiten</span><span class=\"einst-offen\">wird bearbeitet</span></summary>\n  <form class=\"einst-form\"><div class=\"rollt stapel\"><div class=\"felder\">feld(…)</div></div>knopfzeile(knopf('Abbrechen', 'zweit', … name=aktion value=abbrechen))</form></details>\n  <div class=\"einst-zus\">…</div></section>\nMit JavaScript wird das details zum Popup: dialog.popup.popup-formular (basis.js), Kopf und Knopfzeile fest, .rollt scrollt\nkasten_auf('', ['tag' => 'section', 'klasse' => 'einst-kachel einst-start']) mit <div class=\"einst-mini\">\nkasten_einstellung_html(\$id, \$titel, \$inhalt, \$form)   // eine Kachel samt Popup; ohne hohe erste Kachel: .einst-raster.einst-gleich") ?>
<?= $muster('<div class="einst-raster einst-gleich">' . bildplatz_kachel_html('titel', true, $ziel, true) . bildplatz_kachel_html('mail', true, $ziel, true) . '</div>',
    "bildplatz_kachel_html(\$platz, \$standard, \$ziel, \$nurLesen)   // Austauschbare Bilder (AP-33): img.einst-bild, Kopfbild der Mails img.einst-bild.flach") ?>
<?= $muster(kasten_auf('', ['tag' => 'section', 'klasse' => 'einst-kachel']) . '<div class="einst-kopf">' . kasten_titel('Icon', ['stufe' => 3]) . '</div><div class="einst-zus"><p><img class="einst-icon" src="/icon-512.png" alt="Beispiel-Icon" width="96" height="96"></p></div>' . kasten_zu('section')
    . '<div class="kopf"><div class="innen"><img class="logo-icon" src="/icon-512.png" alt="Beispiel-Icon" width="46" height="46"></div></div>',
    "<img class=\"einst-icon\" src=\"/bild/<va_icon_datei('icon')>\">   // Vorschau in der Kachel Icon (Einstellungen, AP-21)\n<img class=\"logo-icon\">   // Icon der Veranstaltung links oben vor dem Namen (seite_kopf, E-79)") ?>
<?= $abschnitt('oeffentlich', 'Öffentliche Seiten (E-102)', 'Datumskasten auf Startseite, Anmelden und Meine Anmeldung; Aufkleber und Notizen; Kopf und Kacheln der Startseite.') ?>
<?= $muster('<div class="team-raster">' . va_datum_kasten_html(va_datum_liste_html([['Anmeldeschluss', '13.01.2027'], ['Essen ändern bis', '15.01.2027']])) . '<div class="stapel"><p><span class="sticker">Kostenlos</span></p><p><span class="notiz">Notiz in der Programmliste, eine Zeile</span></p></div></div>',
    "va_datum_kasten_html(va_datum_liste_html([['Anmeldeschluss', '13.01.2027'], …]), \$route)   // .datum-kasten, .datum, .datum-liste\n<span class=\"sticker\">   // Aufkleber auf dem Gipfelbild, Text im Editor der Startseite\n<span class=\"notiz\">   // klein in der Programmliste; groß im Popup: .zettel") ?>
<?= $muster('<div class="start-kacheln"><div class="start-kachel"><h3>Für wen</h3><p>Erste Kachel</p></div><div class="start-kachel"><h3>Wie</h3><p>Zweite Kachel</p></div><div class="start-kachel"><h3>Danach</h3><p>Dritte Kachel</p></div></div>',
    "start_html(\$werte)\n<div class=\"held\"><div class=\"held-raster\"> .held-titel | .held-seite > .held-bild, .datum-kasten, .held-anmelden\n.start-programm, .start-zwei, .start-bild, <div class=\"start-kacheln\"><div class=\"start-kachel\">\nProgramm: .pp > .zeit, .pp-art, Titel, .pp-wer; Block .ws-inhalt, Stand .ws-stand; Popup .popup-kopf, .popup-text[.mit-zettel]") ?>
<?php
team_seite_fuss();
