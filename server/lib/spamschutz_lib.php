<?php
declare(strict_types=1);

/*
 * Spamschutz für öffentliche Formulare (R-03; Muster aus NAdoku registrieren.php):
 *   - Honigtopf: ein für Menschen unsichtbares Feld „website“, das leer bleiben muss
 *   - Zeitstempel: signiert; das Formular muss mindestens 4 s offen gewesen sein
 *     und darf höchstens 3 h alt sein
 *   - Rechenaufgabe (Proof-of-Work): der Browser sucht eine Zahl, mit der
 *     SHA-256 über Aufgabe und Zahl mit SPAM_POW_BITS Nullbits beginnt
 *     (assets/pow.js, assets/pow-worker.js); jede Aufgabe gilt einmal
 *   - Wegwerfadressen: Liste daten/wegwerfdomains.txt (Quelle: disposable-email-domains)
 * Greift eine Bremse, bekommt die Person dieselbe Antwort wie bei Erfolg, nur
 * ohne Mail (keine Auskunft für Automaten). Gezählt wird je Tag, Formular und
 * Grund, ohne Angaben zur Person; die Zahlen stehen unter System → Status.
 */

const SPAM_MINDESTDAUER_S = 4;
const SPAM_FORMULAR_GILT_S = 3 * 3600;
/** 16 Bit: im Median unter einer Sekunde, auf alten Handys wenige Sekunden (Messung NAdoku). */
const SPAM_POW_BITS = 16;
const SPAM_POW_OFFEN = 5;
/** Formulare und Gründe der Zählung (spam_zaehlen), Beschriftung für System → Status. */
const SPAM_FORMULARE = ['anmeldung' => 'Anmeldung', 'konto' => 'Konto anlegen', 'newsletter' => 'Newsletter', 'link' => 'Link per Mail', 'passwort' => 'Passwort vergessen'];
const SPAM_GRUENDE = ['aufgabe' => 'Sicherheitsprüfung', 'honigtopf' => 'unsichtbares Feld ausgefüllt', 'zeit' => 'zu schnell oder zu alt', 'rate' => 'zu viele Absendungen', 'wegwerf' => 'Wegwerfadresse'];
/** So lange bleiben die Zahlen. */
const SPAM_ZAEHLUNG_TAGE = 90;
const SPAM_WEGWERF_DATEI = __DIR__ . '/../daten/wegwerfdomains.txt';

function spam_schluessel(): string
{
    return hash_hmac('sha256', 'spamschutz', (string)konfig('geheimnis', ''));
}

/** Signierter Zeitstempel fürs Formular: „<zeit>.<hmac>“. */
function spam_stempel(?int $jetzt = null): string
{
    $t = (string)($jetzt ?? time());
    return $t . '.' . hash_hmac('sha256', $t, spam_schluessel());
}

function spam_stempel_ok(string $roh, ?int $jetzt = null): bool
{
    $teile = explode('.', $roh, 2);
    if (count($teile) !== 2 || !ctype_digit($teile[0]) || !hash_equals(hash_hmac('sha256', $teile[0], spam_schluessel()), $teile[1])) {
        return false;
    }
    $alter = ($jetzt ?? time()) - (int)$teile[0];
    return $alter >= SPAM_MINDESTDAUER_S && $alter <= SPAM_FORMULAR_GILT_S;
}

/** Neue Rechenaufgabe; die Sitzung merkt sich höchstens SPAM_POW_OFFEN offene. */
function spam_pow_aufgabe(): string
{
    $jetzt = time();
    $liste = [];
    foreach ((array)($_SESSION[SITZUNG_SCHLUESSEL_POW] ?? []) as $a => $bis) {
        if (is_string($a) && is_int($bis) && $bis >= $jetzt) {
            $liste[$a] = $bis;
        }
    }
    $neu = bin2hex(random_bytes(32));
    $liste[$neu] = $jetzt + SPAM_FORMULAR_GILT_S;
    $_SESSION[SITZUNG_SCHLUESSEL_POW] = array_slice($liste, -SPAM_POW_OFFEN, null, true);
    return $neu;
}

/** Ist die Aufgabe gelöst? Die Aufgabe ist danach verbraucht, gelöst oder nicht. */
function spam_pow_ok(string $aufgabe, string $loesung): bool
{
    if (preg_match('/^[0-9a-f]{64}$/', $aufgabe) !== 1) {
        return false;
    }
    $liste = (array)($_SESSION[SITZUNG_SCHLUESSEL_POW] ?? []);
    $bis = $liste[$aufgabe] ?? null;
    unset($liste[$aufgabe]);
    $_SESSION[SITZUNG_SCHLUESSEL_POW] = $liste;
    if (!is_int($bis) || $bis < time() || preg_match('/^[0-9]{1,12}$/', $loesung) !== 1) {
        return false;
    }
    return spam_nullbits(hash('sha256', $aufgabe . $loesung, true), SPAM_POW_BITS);
}

function spam_nullbits(string $hash, int $bits): bool
{
    $voll = intdiv($bits, 8);
    for ($i = 0; $i < $voll; $i++) {
        if ($hash[$i] !== "\0") {
            return false;
        }
    }
    $rest = $bits % 8;
    return $rest === 0 || (ord($hash[$voll]) >> (8 - $rest)) === 0;
}

/** Wegwerfadresse? Geprüft wird die Domain und jede übergeordnete (ohne die Endung). */
function spam_wegwerf(string $email): bool
{
    static $liste = null;
    $at = strrpos($email, '@');
    if ($at === false) {
        return false;
    }
    if ($liste === null) {
        $liste = [];
        foreach (@file(SPAM_WEGWERF_DATEI, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $z) {
            $liste[trim($z)] = true;
        }
    }
    $teil = mb_strtolower(substr($email, $at + 1));
    while ($teil !== '' && str_contains($teil, '.')) {
        if (isset($liste[$teil])) {
            return true;
        }
        $teil = substr($teil, strpos($teil, '.') + 1);
    }
    return false;
}

/**
 * Ein Formular mit Spamschutz braucht vier Teile, sonst rechnet der Browser nicht
 * und jede Eingabe gilt still als Spam (Test in konventionen.php):
 *   <form …<?= spam_form_attr() ?>>, spam_felder(), spam_absenden() und das Skript pow.js.
 */
function spam_form_attr(): string
{
    return attr_html(['data-pow' => true, 'data-pow-bits' => SPAM_POW_BITS, 'data-pow-worker' => seite_asset('pow-worker.js')]);
}

/**
 * Stempel für das Formular. Nach einem Eingabefehler zählt die Zeit seit dem
 * ersten Aufruf weiter: Wer nur ein Häkchen nachträgt und gleich wieder absendet,
 * gilt sonst als zu schnell, und die Anmeldung geht still verloren (AP-30).
 */
function spam_stempel_weiter(string $alt, ?int $jetzt = null): string
{
    $jetzt ??= time();
    $seit = (int)strtok($alt, '.'); // nicht (int)$alt: „1800.5e3…“ läse PHP als Kommazahl mit Exponent
    $echt = hash_equals(spam_stempel($seit), $alt) && $jetzt - $seit <= SPAM_FORMULAR_GILT_S;
    return spam_stempel($echt ? max($seit, $jetzt - SPAM_MINDESTDAUER_S) : $jetzt);
}

/**
 * Felder für das Formular (Honigtopf, Stempel, Aufgabe). data-warten: so viele
 * Sekunden hält pow.js das Absenden noch zurück, damit eine Person mit
 * ausgefüllten Feldern nicht als Automat gilt (E-109).
 */
function spam_felder(): string
{
    $stempel = spam_stempel_weiter(post_text('zeit'));
    return '<div class="honig" aria-hidden="true"><label for="website">Website (bitte leer lassen)</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>'
        . '<input type="hidden" name="zeit" value="' . e($stempel) . '" data-warten="' . max(0, SPAM_MINDESTDAUER_S - (time() - (int)strtok($stempel, '.'))) . '">'
        . '<input type="hidden" name="pow_aufgabe" value="' . e(spam_pow_aufgabe()) . '">'
        . '<input type="hidden" name="pow_loesung" value="">';
}

/** Großer Knopf mit Zustandszeile; $zusatz steht rechts im Knopf („kostenlos“); $was steht ohne JavaScript da: „Ohne JavaScript lässt sich … nicht absenden“. */
function spam_absenden(string $text, string $art, string $was, string $zusatz = ''): string
{
    return '<div class="absenden">' . knopf($text, $art, ['klasse' => 'gross', 'html' => '<span>' . e($text) . '</span>' . ($zusatz !== '' ? '<span class="zusatz">' . e($zusatz) . '</span>' : ''), 'attr' => ['data-pow-knopf' => true]])
        . '<p class="meta klein zustand" data-pow-zustand>Ohne JavaScript lässt sich ' . e($was) . ' nicht absenden (Sicherheitsprüfung gegen Spam).</p></div>';
}

/** Alle Bremsen im Formular: Schlüssel aus SPAM_GRUENDE oder null (sieht nach Mensch aus). */
function spam_grund(array $post): ?string
{
    $s = fn(string $k) => is_string($post[$k] ?? null) ? $post[$k] : '';
    $pow = spam_pow_ok($s('pow_aufgabe'), $s('pow_loesung')); // immer prüfen, die Aufgabe ist danach verbraucht
    return trim($s('website')) !== '' ? 'honigtopf' : (!$pow ? 'aufgabe' : (!spam_stempel_ok($s('zeit')) ? 'zeit' : null));
}

/**
 * Darf diese Absendung weiter? $grund aus spam_grund() bzw. null, dazu der
 * Ratenschutz und (mit $email) die Wegwerfliste. false wird gezählt.
 */
function spam_durch(string $formular, ?string $grund, bool $rateOk, string $email = ''): bool
{
    $grund ??= !$rateOk ? 'rate' : ($email !== '' && spam_wegwerf($email) ? 'wegwerf' : null);
    if ($grund === null) {
        return true;
    }
    db_ausfuehren('INSERT INTO formular_verworfen (tag, formular, grund, anzahl) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE anzahl = anzahl + 1', [db_tag(time()), $formular, $grund]);
    return false;
}

/**
 * Zu viele Absendungen aus diesem Netz? Dann der Text für die Seite, sonst null.
 * Offen gesagt, weil es nichts über eine Adresse verrät: Hinter einer Adresse
 * steht oft eine ganze Klinik, und still verworfen warteten alle auf eine Mail,
 * die nie kommt (E-109). Zählt nicht weiter, die Sperre endet also von selbst.
 */
function spam_stau(string $formular, string $topf = 'link_ip'): ?string
{
    if (rate_erlaubt($topf, rate_merkmal_ip())) {
        return null;
    }
    spam_durch($formular, null, false);
    return 'Aus deinem Netz kommen gerade sehr viele Anfragen, zum Beispiel aus dem WLAN einer Klinik. Nimm das Mobilfunknetz, oder versuch es in ' . dauer_text(rate_grenze($topf)['sperre']) . ' noch einmal.';
}

/** Verworfene Absendungen der letzten $tage Tage: [formular => [grund => anzahl]], häufigste zuerst. */
function spam_verworfen(int $tage, ?int $jetzt = null): array
{
    $aus = [];
    foreach (db_zeilen('SELECT formular, grund, SUM(anzahl) AS n FROM formular_verworfen WHERE tag > ? GROUP BY formular, grund ORDER BY n DESC, grund', [db_tag(($jetzt ?? time()) - $tage * 86400)]) as $z) {
        $aus[$z['formular']][$z['grund']] = (int)$z['n'];
    }
    return $aus;
}

/** Alte Zahlen entfernen (Job 'aufraeumen'). */
function spam_aufraeumen(?int $jetzt = null): int
{
    return db_ausfuehren('DELETE FROM formular_verworfen WHERE tag < ?', [db_tag(($jetzt ?? time()) - SPAM_ZAEHLUNG_TAGE * 86400)])->rowCount();
}
