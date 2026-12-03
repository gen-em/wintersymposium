<?php
declare(strict_types=1);

/*
 * Vorschau einer Person beim Bearbeiten (AP-25, E-89): so steht sie im Popup
 * eines Programmpunkts auf der Startseite – mit den Werten aus dem Formular
 * und ohne zu speichern; das Foto ist das gespeicherte (ein neues erscheint
 * nach dem Speichern). Nur per POST mit CSRF und für das Team; nur in Seiten
 * derselben Herkunft einbettbar (Schublade unter Team → Dozierende).
 */

team_tor();
if (!ist_post()) {
    umleiten('/team/dozierende');
}
$id = post_zahl('id') ?: null;
$w = dozent_pruefen($_POST)['werte'];
$foto = $id !== null && dozent_da($id) && !post_haken('foto_weg') ? dozent_foto($id) : null;
seite_kopf('Vorschau Person', ['vorschau' => [], 'nav' => false]);
?>
<div class="innen vorschau-punkt">
    <div class="popup-innen">
        <p class="unterkopf">Dozierende</p>
        <?= programm_dozent_html(['name' => $w['name'] !== '' ? $w['name'] : 'Name', 'funktion' => $w['funktion'], 'kurzbio' => $w['kurzbio'], 'foto' => $foto]) ?>
    </div>
</div>
<?php
seite_fuss();
