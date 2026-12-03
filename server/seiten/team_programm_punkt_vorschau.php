<?php
declare(strict_types=1);

/*
 * Vorschau eines Programmpunkts beim Bearbeiten (AP-25, E-89): zeichnet mit
 * dem Code der Startseite die Zeile bzw. den Workshop-Block mit dem Punkt und
 * darunter sein Popup, mit den Werten aus dem Formular und ohne zu speichern.
 * Nur per POST mit CSRF und für das Team; nur in Seiten derselben Herkunft
 * einbettbar (Schublade unter Team → Programm), Links ohne Wirkung.
 */

team_tor();
if (!ist_post()) {
    umleiten('/team/programm');
}
$id = post_zahl('id') ?: null;
if ($id !== null && !programm_punkt_im_kontext($id)) {
    seite_meldung(404, 'Nicht gefunden', 'Diesen Programmpunkt gibt es nicht mehr.');
}
$v = programm_vorschau_punkte($_POST, $id);
seite_kopf('Vorschau Programmpunkt', ['vorschau' => [], 'nav' => false, 'skripte' => ['programm.js']]);
?>
<div class="innen vorschau-punkt">
    <?= programm_html($v['punkte'], ['nur' => $v['id'], 'popup_offen' => $v['id']]) ?>
</div>
<?php
seite_fuss();
