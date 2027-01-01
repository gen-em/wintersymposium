<?php
declare(strict_types=1);

/*
 * Anmeldung zum Symposium (AP-4, Mockup „Anmelden“; E-10, E-14, E-20, E-21,
 * E-22, E-38, E-46).
 *
 * Sichtbar gemeldet werden nur Eingabefehler (Vertipper). Greift eine Bremse
 * des Spamschutzes oder ist die Adresse schon angemeldet, kommt dieselbe
 * Antwort wie bei Erfolg (R-03); im zweiten Fall bekommt die Adresse statt
 * einer zweiten Anmeldung den Link zur bestehenden (E-46). Wer mit Konto
 * eingeloggt ist, bekommt keine Mail zum Bestätigen und deshalb eine offene
 * Antwort: schon angemeldet oder nicht geklappt (E-101).
 */

anm_sitzung();
$beginn = microtime(true);
$zeitraum = anm_zeitraum();
$tn = anm_aktuell();
$tk = tk_aktuell(); // mit Konto eingeloggt (AP-4b): Angaben vorausgefüllt, keine Bestätigungsmail
$fehler = [];
$wsFehler = [];
$eingabe = [];
if ($tk !== null && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    $eingabe = tk_namen($tk) + ['berufsgruppe' => $tk['berufsgruppe'], 'beruf_sonstige' => $tk['beruf_sonstige'], 'institution' => $tk['institution'], 'efn' => (string)$tk['efn']];
} elseif (($vorlage = anm_vorlage()) !== null && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    // Wiederkehrende ohne Konto (E-58): Daten der früheren Anmeldung über den Link aus der Mail
    $eingabe = $vorlage;
}
$wahl = ['fest' => [], 'warte' => []];
$danke = false;
$bremse = false;
$voll = anm_frei_selbst(0) <= 0; // auch, wenn ein freier Platz schon Wartenden zusteht (E-98 (1))

$abgelaufen = $zeitraum === 'offen' && post_abgelaufen();
$stau = null;
if ($abgelaufen) {
    $eingabe = $_POST;
    $wahl = anm_wahl_lesen($_POST);
} elseif ($zeitraum === 'offen' && ist_post()) {
    if ($tk !== null && tk_anmeldung((int)$tk['id']) !== null) {
        // Doppelt abgeschickt: Die Meldung der ersten Absendung bleibt stehen
        $erste = flash_holen();
        fertig($erste['ton'] ?? 'hinweis', $erste['text'] ?? 'Du bist schon angemeldet.', '/deine-anmeldung');
    }
    $eingabe = $_POST;
    $r = anm_daten_pruefen($tk !== null ? ['email' => $tk['email']] + $_POST : $_POST);
    $fehler = $r['fehler'];
    $wahl = anm_wahl_lesen($_POST);
    if (!post_haken('einwilligung')) {
        $fehler['einwilligung'] = 'Ohne dein Einverständnis zur Verarbeitung können wir dich nicht anmelden.';
    }
    if (!$voll) {
        $wsFehler = anm_wahl_pruefen($wahl);
    }
    if ($fehler === [] && $wsFehler === [] && ($stau = spam_stau('anmeldung', 'anmelden')) === null) {
        // Ab hier keine Auskunft mehr: jede Absendung zählt, Bremsen antworten wie Erfolg.
        $ip = rate_merkmal_ip();
        $mensch = spam_durch('anmeldung', spam_grund($_POST), rate_erlaubt('anmelden', $ip), $r['werte']['email']);
        rate_misserfolg('anmelden', $ip);
        if ($mensch) {
            // Newsletter der Dachmarke: bestellt, wer Klinik oder Präklinik anhakt (E-102); ohne Vorauswahl
            $r['werte']['nl_interessen'] = nl_interessen((array)($_POST['nl_interesse'] ?? []));
            $erg = anm_anlegen($r['werte'], $wahl, post_haken('newsletter'), null, post_haken('konto'), $tk);
            if ($erg['art'] !== 'fehler') {
                unset($_SESSION[SITZUNG_SCHLUESSEL_ANM_VORLAGE]); // Vorlage „Daten übernehmen“ ist verbraucht (Review B-13)
            }
            if ($erg['art'] === 'fehler') {
                $wsFehler = $erg['fehler'];
            } elseif ($erg['art'] === 'neu' && !empty($erg['bestaetigt'])) {
                anm_merken(anm_laden($erg['id']), false); // eingeloggt bleibt eingeloggt, die Sitzung braucht keine neue Kennung
                fertig(empty($erg['warteliste']) ? 'ok' : 'hinweis', empty($erg['warteliste']) ? 'Du bist angemeldet. Die Übersicht kommt auch per Mail.' : ANM_WARTELISTE_TEXT, '/deine-anmeldung');
            } else {
                if ($erg['art'] === 'vorhanden') {
                    // Gleiche Grenze je Adresse wie bei „Link per Mail“ (keine Mailflut an Fremde)
                    $ziel = rate_merkmal_kennung('link:' . $r['werte']['email']);
                    if (rate_erlaubt('link_ziel', $ziel)) {
                        anm_zugang_senden($erg['id'], 'schon_angemeldet');
                    }
                    rate_misserfolg('link_ziel', $ziel);
                }
                $danke = true;
            }
        } elseif ($tk !== null) {
            $bremse = true;
        } else {
            $danke = true;
        }
        if ($danke) {
            rate_gleiche_dauer($beginn, 0.6);
        }
    }
}

// Profilfelder; mit Konto ist die Adresse fest (die des Kontos)
$profilHtml = function (array $eingabe, array $fehler, ?array $tk): string {
    $opt = ['pflicht' => true, 'cme' => va_an('mit_cme')];
    if ($tk === null) {
        return profil_felder_html($eingabe, $fehler, $opt + ['email_hilfe' => 'An diese Adresse schicken wir die Bestätigung und deine Links zum Ändern.']);
    }
    return profil_felder_html(['email' => $tk['email']] + $eingabe, $fehler, $opt + ['email' => 'fest',
        'email_hilfe' => 'Die Adresse deines Kontos. Du bist eingeloggt, deshalb ist keine Bestätigung per Mail nötig.']);
};

seite_kopf('Anmelden', ['aktiv' => '/anmelden', 'skripte' => ['anmelden.js', 'pow.js'], 'suchmaschinen' => true, 'teilen' => 'veranstaltung']);
// Datumskasten rechts: Tag, Zeit, Ort und die Fristen
$fristen = $zeitraum !== 'offen' ? [] : array_values(array_filter([
    ['Anmeldeschluss', datum_text(anm_schluss_utc())],
    ['Workshops ändern bis', tag_text(anm_stichtag('stichtag_workshop'))],
    va_an('mit_essen') ? ['Essen ändern bis', tag_text(anm_stichtag('stichtag_essen'))] : null,
    ['Absagen bis', tag_text(anm_stichtag('stichtag_storno'))],
]));
$datum = $zeitraum === 'geschlossen' ? '' : va_datum_kasten_html(va_datum_liste_html($fristen));
if ($danke) {
    echo seiten_kopfzeile('Schau in dein Postfach.', 'Fast geschafft', 'Wir haben dir eine Mail mit einem Bestätigungslink geschickt. Erst mit dem Klick darauf gilt deine Anmeldung.'); ?>
<div class="innen raster mit-datum">
    <div class="danke" role="status">
        <p>Der Link gilt <?= va_zahl('anmeldung_bestaetigung_h') ?> Stunden; so lange halten wir deine Plätze frei.</p>
        <p class="meta">Keine Mail da? Schau auch im Spam-Ordner. Hast du dich mit dieser Adresse schon einmal angemeldet, bekommst du stattdessen einen Link zu deiner bestehenden Anmeldung.</p>
    </div>
    <div><?= $datum ?></div>
</div>
<?php
    seite_ende();
}
if ($zeitraum !== 'offen') {
    echo seiten_kopfzeile('Anmelden', '', $zeitraum === 'vorher'
        ? 'Die Anmeldung öffnet am ' . datum_zeit_text(va('anmeldung_start')) . ' Uhr.'
        : ($zeitraum === 'geschlossen' ? 'Derzeit gibt es keine Veranstaltung, zu der du dich anmelden kannst.' : 'Die Anmeldung ist geschlossen.'), true)
        . '<p><a href="/deine-anmeldung">Schon angemeldet? Zu deiner Anmeldung</a></p></div>';
    seite_ende();
}
echo seiten_kopfzeile('Anmelden', '', 'Dauert zwei Minuten. Danach bekommst du eine Mail mit einem Bestätigungslink. Erst damit gilt deine Anmeldung.');
$schritt = 0;
$zahl = function () use (&$schritt): string { // Nummer des Abschnitts; Workshops und Essen können fehlen
    return '<span>' . ++$schritt . '</span> ';
};
?>
<div class="innen raster mit-datum">
<div>
    <?= $tn !== null ? meldung_html('Du bist schon angemeldet.', 'hinweis', ['text_html' => 'Du bist schon angemeldet. <a href="/deine-anmeldung">Zu deiner Anmeldung</a>']) : '' ?>
    <?php if ($voll): ?><div class="merke warteliste-hinweis"><p class="kicker">Gerade voll</p><p>Alle Plätze sind vergeben. Melde dich trotzdem an: Du kommst auf die Warteliste, und wird ein Platz frei, bieten wir ihn dir per Mail an. Workshops wählst du, sobald du einen Platz hast.</p></div><?php endif; ?>
    <?= $abgelaufen ? meldung_html(post_abgelaufen_text(), 'hinweis') : '' ?>
    <?= $stau !== null ? meldung_html('Noch nicht angemeldet. ' . $stau, 'fehler') : '' ?>
    <?= $bremse ? meldung_html('Das hat nicht geklappt, du bist noch nicht angemeldet. Bitte schick das Formular noch einmal ab. Klappt es wieder nicht, schreib uns.', 'fehler') : '' ?>
    <?= $fehler !== [] || $wsFehler !== [] ? meldung_html('Noch nicht angemeldet. Bitte prüf die markierten Angaben' . ($wsFehler !== [] ? ' und deine Workshop-Wahl' : '') . '.', 'fehler') : '' ?>
    <form class="form" method="post" action="/anmelden" novalidate<?= spam_form_attr() ?>>
        <?= csrf_feld() ?>
        <h2 class="schritt"><?= $zahl() ?>Über dich</h2>
        <?= $profilHtml($eingabe, $fehler, $tk) ?>

        <?php if (!$voll && anm_workshops() !== []):
            $limit = va_zahl('workshop_limit'); $pflicht = va('workshop_pflicht') === 'pflicht'; ?>
        <fieldset class="feld" id="workshops"><legend class="schritt"><?= $zahl() ?>Workshops</legend>
            <p><?= $pflicht ? 'Mindestens einer.' : 'Freiwillig.' ?> Jeder Workshop hat eigene Termine und Längen. Je Workshop ein fester Termin; Termine, die sich mit deiner Wahl überschneiden, sind gesperrt. Volle Termine kannst du zusätzlich auf die Warteliste setzen.<?= $limit > 0 ? " Höchstens $limit " . ($limit === 1 ? 'Workshop' : 'Workshops') . ' (feste Plätze und Wartelisten zusammen).' : '' ?></p>
            <?= $wsFehler !== [] ? fehler_html($wsFehler) : '' ?>
            <?= anm_workshopwahl_html($wahl, []) ?>
        </fieldset>
        <?php endif; ?>

        <?php if (va_an('mit_essen')): ?>
        <h2 class="schritt"><?= $zahl() ?>Essen</h2>
        <?= feld('essen', 'Was möchtest du essen?', ['typ' => 'radio-reihe', 'optionen' => ANM_ESSEN, 'pflicht' => true, 'zusatz' => '(Pflicht)', 'wert' => wert($eingabe, [], 'essen'), 'fehler' => $fehler['essen'] ?? null]) ?>
        <?php endif; ?>

        <h2 class="schritt"><?= $zahl() ?>Zum Schluss</h2>
        <div class="feld haken-liste">
            <?php if ($tk === null): ?><?= feld('konto', '', ['typ' => 'haken', 'wert' => !empty($eingabe['konto']),
                'label_html' => 'Konto anlegen – dann siehst und änderst du deine Anmeldung jederzeit mit Passwort, ohne Link per Mail. Das Passwort legst du nach der Bestätigung fest. Geht auch später.']) ?><?php endif; ?>
            <?php // Newsletter der Reihe als Häkchen, der der Dachmarke über seine Interessen (E-71 (6), E-102); eine gemeinsame Bestätigungsmail (O-54)
            $nl = nl_angebot_anmeldung(); ?>
            <?php if ($nl['reihe'] !== null): ?><?= feld('newsletter', '', ['typ' => 'haken', 'wert' => !empty($eingabe['newsletter']),
                'label_html' => 'Newsletter „' . e($nl['reihe']['name']) . '“: Infos zum nächsten ' . e($nl['reihe_kurz']) . '.']) ?><?php endif; ?>
            <?php if ($nl['dachmarke'] !== null): ?><?= nl_interessen_html($nl['dachmarke'], nl_interessen((array)($eingabe['nl_interesse'] ?? []))) ?><?php endif; ?>
            <?php if ($nl['reihe'] !== null || $nl['dachmarke'] !== null): ?><p class="hilfe">Newsletter sind freiwillig, Abmeldung jederzeit. Nach der Bestätigung deiner Anmeldung schicken wir dir eine Mail, mit der du sie bestätigst.</p><?php endif; ?>
            <?= feld('einwilligung', '', ['typ' => 'haken', 'wert' => !empty($eingabe['einwilligung']), 'fehler' => $fehler['einwilligung'] ?? null,
                'label_html' => 'Ich habe die <a href="/datenschutz" target="_blank" rel="noopener">Datenschutzerklärung</a> gelesen und bin einverstanden, dass meine Angaben für die Organisation des Symposiums verarbeitet werden.']) ?>
        </div>
        <?= spam_felder() ?>
        <?= spam_absenden('Anmelden', 'haupt', 'die Anmeldung', va_beitrag_text() === 'kostenlos' ? 'kostenlos' : '') ?>
    </form>
</div>
<div><?= $datum ?></div>
</div>
<?php
seite_fuss();
