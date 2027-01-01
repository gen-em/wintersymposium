<?php
declare(strict_types=1);

/*
 * Deutsche Datums- und Zahlenformate (gekürzt aus NAdoku format_lib.php).
 * Die Datenbank speichert UTC, angezeigt wird Europe/Berlin (R-07).
 */

const ANZEIGE_ZEITZONE = 'Europe/Berlin';

/** UTC-Zeit (DATETIME-Text) in Ortszeit formatieren. */
function zeit_lokal(?string $utc, string $format = 'H:i'): string
{
    if ($utc === null || $utc === '') {
        return '–';
    }
    $dt = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return $dt->setTimezone(new DateTimeZone(ANZEIGE_ZEITZONE))->format($format);
}

/** „20.01.2027" */
function datum_text(?string $utc): string
{
    return zeit_lokal($utc, 'd.m.Y');
}

/** Kalendertag (JJJJ-MM-TT, ohne Uhrzeit) als „Mi 20.01.2027". */
function tag_text(string $tag): string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $tag, new DateTimeZone(ANZEIGE_ZEITZONE));
    if ($dt === false) {
        return $tag;
    }
    $wt = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'][(int)$dt->format('w')];
    return $wt . ' ' . $dt->format('d.m.Y');
}

/** Wochentag eines Kalendertags ausgeschrieben: „Mittwoch". */
function tag_lang(string $tag): string
{
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $tag, new DateTimeZone(ANZEIGE_ZEITZONE));
    return $dt === false ? '' : ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'][(int)$dt->format('w')];
}

/** „30.01.2027, 19:30“, mit $uhr „30.01.2027, 19:30 Uhr“ (betrieb.md Abschnitt 21 K-g). */
function datum_zeit_text(?string $utc, bool $uhr = false): string
{
    if ($utc === null || $utc === '') {
        return '–';
    }
    return zeit_lokal($utc, 'd.m.Y') . ', ' . zeit_lokal($utc, 'H:i') . ($uhr ? ' Uhr' : '');
}

/** Ortszeit (Text aus einem Formular, Europe/Berlin) nach UTC (DATETIME-Text). */
function lokal_nach_utc(string $lokal): ?string
{
    $lokal = trim($lokal);
    if ($lokal === '') {
        return null;
    }
    try {
        $dt = new DateTimeImmutable($lokal, new DateTimeZone(ANZEIGE_ZEITZONE));
    } catch (Exception) {
        return null;
    }
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

/** ISO-8601 in UTC, z. B. für JSON: „2026-10-29T12:00:00Z" */
function iso_utc(?string $utc): ?string
{
    if ($utc === null || $utc === '') {
        return null;
    }
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
}

/** „1.234,5" */
function zahl_text(int|float $n, int $stellen = 0): string
{
    return number_format((float)$n, $stellen, ',', '.');
}

/* ---- Dauern, Größen, Namen, Uhrzeiten (AP-17) ----------------------------- */

/**
 * Dauer in Sekunden als Text: „30 Sekunden“, „eine Minute“, „15 Minuten“,
 * „eine Stunde“, „72 Stunden“ (bis 72 Stunden in Stunden), „7 Tage“.
 * Nicht glatte Werte werden auf die nächstkleinere passende Einheit gerundet.
 */
function dauer_text(int $s): string
{
    $s = max(0, $s);
    $einheit = static fn(int $n, string $eins, string $mehr) => $n === 1 ? $eins : $n . ' ' . $mehr;
    if ($s < 60) {
        return $einheit($s, 'eine Sekunde', 'Sekunden');
    }
    if ($s < 3600 || $s % 3600 !== 0) {
        return $einheit(intdiv($s, 60), 'eine Minute', 'Minuten');
    }
    if ($s <= 72 * 3600 || $s % 86400 !== 0) {
        return $einheit(intdiv($s, 3600), 'eine Stunde', 'Stunden');
    }
    return $einheit(intdiv($s, 86400), 'einen Tag', 'Tage');
}

/** Dateigröße: „0 KB“, „12 KB“ (mindestens 1 KB), „1,5 MB“, „4 MB“. */
function bytes_text(int $b): string
{
    if ($b <= 0) {
        return '0 KB';
    }
    if ($b >= 1048576) {
        return $b % 1048576 === 0 ? zahl_text(intdiv($b, 1048576)) . ' MB' : zahl_text($b / 1048576, 1) . ' MB';
    }
    return zahl_text(max(1, (int)round($b / 1024))) . ' KB';
}

/** „Vorname Nachname“ aus einem Datensatz mit vorname/nachname; fehlende Teile fallen weg. */
function person_name(array $p): string
{
    return trim(trim((string)($p['vorname'] ?? '')) . ' ' . trim((string)($p['nachname'] ?? '')));
}

/** Meldung, wenn ein Name nach einem Link oder einer Adresse aussieht (E-101 (3)). */
const NAME_LINK_TEXT = 'Bitte nur den Namen angeben, ohne Links und ohne „@“.';

/**
 * Sieht der Name nach einem Link oder einer Mail-Adresse aus? Namen stehen in
 * Mails, und Mailprogramme machen daraus klickbare Links. Titel wie „Dr.med.“
 * oder „Prof.de Vries“ bleiben erlaubt.
 */
function name_mit_link(string $name): bool
{
    return preg_match('~[@<>]|:/|www\.|\b(t\.me|t\.co|is\.gd)/|(?<![\p{L}\d-])(?!(?:prof|priv|med|dipl|mag|doz)\.)[\p{L}\d-]{3,}\.(de|at|ch|li|eu|com|net|org|info|biz|io|co|me|ly|tk|ru|cn|xyz|top|app|dev|link|click|live|shop|store|online|site|website|page|club|vip|pro)(?![\p{L}\d])~iu', $name) === 1;
}

/* ---- Buchstaben mit Akzent und Sortieren (AP-30) -------------------------- */

/** Grundbuchstabe → lateinische Buchstaben mit Akzent, die ihm entsprechen. */
const BUCHSTABEN_GRUND = [
    'A' => 'ÀÁÂÃÄÅĀĂĄǍẠẢẤẦẨẪẬẮẰẲẴẶ', 'C' => 'ÇĆĈĊČ', 'D' => 'ĎĐÐ', 'E' => 'ÈÉÊËĒĔĖĘĚẸẺẼẾỀỂỄỆ', 'G' => 'ĜĞĠĢǦ', 'H' => 'ĤĦ', 'I' => 'ÌÍÎÏĨĪĬĮİǏỈỊ',
    'J' => 'Ĵ', 'K' => 'ĶǨ', 'L' => 'ĹĻĽĿŁ', 'N' => 'ÑŃŅŇŊ', 'O' => 'ÒÓÔÕÖØŌŎŐƠǑỌỎỐỒỔỖỘỚỜỞỠỢ', 'R' => 'ŔŖŘ', 'S' => 'ŚŜŞŠȘ', 'T' => 'ŢŤŦȚ',
    'U' => 'ÙÚÛÜŨŪŬŮŰŲƯǓỤỦỨỪỬỮỰ', 'W' => 'ŴẀẂẄ', 'Y' => 'ÝŶŸỲỴỶỸ', 'Z' => 'ŹŻŽ',
    'a' => 'àáâãäåāăąǎạảấầẩẫậắằẳẵặ', 'c' => 'çćĉċč', 'd' => 'ďđð', 'e' => 'èéêëēĕėęěẹẻẽếềểễệ', 'g' => 'ĝğġģǧ', 'h' => 'ĥħ', 'i' => 'ìíîïĩīĭįıǐỉị',
    'j' => 'ĵ', 'k' => 'ķǩĸ', 'l' => 'ĺļľŀł', 'n' => 'ñńņňŉŋ', 'o' => 'òóôõöøōŏőơǒọỏốồổỗộớờởỡợ', 'r' => 'ŕŗř', 's' => 'śŝşšșſ', 't' => 'ţťŧț',
    'u' => 'ùúûüũūŭůűųưǔụủứừửữự', 'w' => 'ŵẁẃẅ', 'y' => 'ýŷÿỳỵỷỹ', 'z' => 'źżž',
    'AE' => 'Æ', 'ae' => 'æ', 'OE' => 'Œ', 'oe' => 'œ', 'SS' => 'ẞ', 'ss' => 'ß', 'TH' => 'Þ', 'th' => 'þ', 'IJ' => 'Ĳ', 'ij' => 'ĳ',
];

/** Buchstaben mit Akzent durch den Grundbuchstaben ersetzen: „Doğan“ → „Dogan“, „Übelhör“ → „Ubelhor“ (zum Sortieren, für Dateinamen, PDF). */
function name_grund(string $t): string
{
    static $karte = null;
    if ($karte === null) {
        $karte = [];
        foreach (BUCHSTABEN_GRUND as $grund => $zeichen) {
            foreach (mb_str_split($zeichen) as $z) {
                $karte[$z] = (string)$grund;
            }
        }
    }
    return strtr($t, $karte);
}

/**
 * Vergleich zum Sortieren von Namen, für usort(): [Nachname, Vorname] Feld für Feld, ohne
 * Groß-/Kleinschreibung, Umlaute und Akzente wie der Grundbuchstabe – so
 * sortiert auch die Datenbank. Bei Gleichstand entscheidet die genaue Schreibweise.
 */
function name_vergleich(array $a, array $b): int
{
    $s = fn(array $x): string => mb_strtolower(name_grund(implode("\x01", array_map(fn($w) => trim((string)$w), $x))));
    return strcmp($s($a), $s($b)) ?: strcmp(implode("\x01", $a), implode("\x01", $b));
}

/** „19:30“ aus „19:30:00“ (Uhrzeit aus der Datenbank). */
function hm(?string $zeit): string
{
    return $zeit === null || $zeit === '' ? '' : substr($zeit, 0, 5);
}

/** Minuten seit Mitternacht aus „19:30“. */
function minuten(string $hm): int
{
    [$h, $m] = array_map('intval', explode(':', $hm));
    return $h * 60 + $m;
}

/** „19:30“ aus Minuten seit Mitternacht (begrenzt auf 00:00 bis 23:59). */
function hm_aus_minuten(int $min): string
{
    $min = max(0, min(23 * 60 + 59, $min));
    return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
}

/** „Stand“-Zeit für Seiten: jetzt in Ortszeit, „01.11.2026, 14:05“. */
function jetzt_text(): string
{
    return datum_zeit_text(db_jetzt());
}

/** Jetzt als ISO-8601 in UTC („2026-11-01T13:05:00Z“). */
function jetzt_iso(): string
{
    return (string)iso_utc(db_jetzt());
}

/** EFN: 15 Ziffern mit Prüfziffer nach Luhn (E-22). */
function efn_gueltig(string $efn): bool
{
    if (preg_match('/^\d{15}$/', $efn) !== 1) {
        return false;
    }
    $summe = 0;
    foreach (array_reverse(str_split($efn)) as $i => $z) {
        $n = (int)$z;
        if ($i % 2 === 1) {
            $n *= 2;
            if ($n > 9) {
                $n -= 9;
            }
        }
        $summe += $n;
    }
    return $summe % 10 === 0;
}

/** EFN zum Anzeigen: „80276 12 3456789 3" → in Fünfer-Gruppen. */
function efn_text(?string $efn): string
{
    return $efn === null || $efn === '' ? '' : trim(chunk_split($efn, 5, ' '));
}

/** Text auf eine Zeile bringen: Leerraum und Umbrüche zu einzelnen Leerzeichen, Rand weg. */
function text_zeile(string $text): string
{
    return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
}

/** Adresse mit Angaben: leere (null, '') fallen weg. */
function pfad_mit(string $pfad, array $angaben): string
{
    $q = http_build_query(array_filter($angaben, fn($w) => $w !== null && $w !== ''));
    return $pfad . ($q !== '' ? '?' . $q : '');
}
