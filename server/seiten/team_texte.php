<?php
declare(strict_types=1);

/*
 * Texte (AP-5, E-49; pflegbare Texte aus AP-2): /team/texte – Impressum und
 * Datenschutz, gemeinsam für alle Veranstaltungen (System, nur Betreiber).
 * Die Texte der Startseite stehen je Veranstaltung unter Verwaltung →
 * Startseite (team_startseite.php, START_TEXTE). Derselbe Editor wie bei
 * den Mailings (E-54), gespeichert als bereinigtes HTML (inhalt_lib.php).
 * Darunter der Standard der austauschbaren Bilder (AP-33, E-108, bildplatz_lib).
 */

$konto = team_tor(['betreiber']);
// Schlüssel => Titel (ganzer Text mit Editor)
const TEXTE_KATALOG = [
    'impressum' => 'Impressum',
    'datenschutz' => 'Datenschutzerklärung',
];
$fehler = [];
if (ist_post() && aktion() === 'abbrechen') {
    umleiten('/team/texte#bilder');
}
if (ist_post() && in_array(aktion(), ['bild', 'bild_weg'], true)) {
    $platz = post_text('platz');
    try {
        fertig('ok', bildplatz_speichern($platz, true, $_FILES['bild'] ?? [], post_text('alt'), aktion() === 'bild_weg', (int)$konto['id']), '/team/texte#bilder');
    } catch (RuntimeException $ex) {
        fertig('fehler', $ex->getMessage(), '/team/texte#bilder');
    }
}
if (ist_post()) {
    $geaendert = [];
    foreach (TEXTE_KATALOG as $k => $titel) {
        if (!isset($_POST[$k])) {
            continue;
        }
        $roh = post_text($k);
        if (mb_strlen($roh) > EDITOR_MAX) {
            $fehler[] = $titel . ': zu lang.';
            continue;
        }
        $neu = html_bereinigen($roh, 'block', true);
        if ($neu !== inhalt($k)) {
            inhalt_setzen($k, $neu, (int)$konto['id']);
            $geaendert[] = $k;
        }
    }
    if ($fehler === []) {
        if ($geaendert !== []) {
            inhalt_protokollieren('Geändert', $geaendert, (int)$konto['id'], false);
        }
        fertig('ok', $geaendert === [] ? 'Nichts geändert.' : 'Gespeichert. Die Seiten zeigen den neuen Text sofort.', '/team/texte');
    }
}
team_seite_kopf($konto, 'Texte und Bilder', '/team/texte');
?>
<?= fehler_html($fehler) ?>
<p class="meta">Derselbe Editor wie bei den Mailings: Knöpfe für fett, kursiv, Zwischenüberschrift, Listen, Link, Bild, Knopf und HTML-Quelltext; sie zeigen an, was an der Schreibmarke gilt, und schalten es an und aus. Ohne JavaScript bleibt ein einfaches Textfeld.</p>
<p class="meta klein">Impressum und Datenschutz gelten für alle Veranstaltungen. Die Texte der Startseite stehen je Veranstaltung unter Verwaltung → <a href="/team/startseite">Startseite</a>.</p>
<form class="form breit-form" method="post" action="/team/texte">
    <?= csrf_feld() ?>
    <?php foreach (TEXTE_KATALOG as $k => $titel): ?>
    <div class="feld"><label for="t-<?= e($k) ?>"><?= e($titel) ?></label>
        <textarea id="t-<?= e($k) ?>" name="<?= e($k) ?>" rows="10"<?= editor_attribute() ?>><?= e(inhalt($k)) ?></textarea>
        <?php if ($k === 'datenschutz'): ?><p class="hilfe">Muss Anmeldung, Konten, Mails und Löschfristen beschreiben (betrieb.md, Abschnitt Anmeldung).</p><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <div class="aktionen"><?= knopf('Speichern') ?><?= knopf_link('/datenschutz', 'Datenschutz ansehen', 'zweit', ['attr' => ['target' => '_blank', 'rel' => 'noopener']]) ?></div>
</form>
<h2 class="zwischen" id="bilder">Bilder</h2>
<p class="meta">Diese Bilder gelten für alle Veranstaltungen, die kein eigenes haben. Eigene Bilder stehen je Veranstaltung unter Verwaltung → <a href="/team/einstellungen#bild-titel">Einstellungen</a>. Konto-, Team- und Newsletter-Mails zeigen immer das Bild von hier.</p>
<div class="einst-raster einst-gleich">
    <?php foreach (array_keys(BILDPLAETZE) as $platz): ?>
    <?= bildplatz_kachel_html($platz, true, '/team/texte') ?>
    <?php endforeach; ?>
</div>
<?php
team_seite_fuss();
