<?php
declare(strict_types=1);

/*
 * Konten (eine Tabelle mit Rollen, E-42/O-28). In AP-3 nur Team-Konten
 * (Admin, Betreiber); Konten für Teilnehmende folgen mit AP-4b.
 *
 * Neue Team-Mitglieder legt ein Betreiber an. Weil es noch keinen
 * Mailversand gibt, bekommt der Betreiber einen Einrichtungslink angezeigt
 * und gibt ihn selbst weiter. Der Link ist ein Token, gespeichert wird nur
 * sein SHA-256 (R-02).
 */

const ROLLEN = ['teilnehmend' => 'Teilnehmend', 'admin' => 'Admin', 'betreiber' => 'BetreiberIn'];
const TEAM_ROLLEN = ['admin', 'betreiber'];
/** Gültigkeit eines Einrichtungs- oder Passwortlinks (technische Grenze, keine Veranstaltungseinstellung). */
const KONTO_LINK_GUELTIG_S = 72 * 3600;

function konto_email_normieren(string $email): string
{
    return mb_strtolower(trim($email));
}

function konto_laden(int $id): ?array
{
    return db_zeile('SELECT * FROM konto WHERE id = ?', [$id]);
}

function konto_per_email(string $email): ?array
{
    return db_zeile('SELECT * FROM konto WHERE email = ?', [konto_email_normieren($email)]);
}

function konto_ist_team(?array $k): bool
{
    return $k !== null && in_array($k['rolle'], TEAM_ROLLEN, true);
}

/** Fehlertext oder null. */
function passwort_regel_fehler(string $pw, string $pw2, int $min = PASSWORT_MIN_LAENGE): ?string
{
    if (mb_strlen($pw) < $min) {
        return 'Das Passwort muss mindestens ' . $min . ' Zeichen haben.';
    }
    if (mb_strlen($pw) > 200) {
        return 'Das Passwort ist zu lang (höchstens 200 Zeichen).';
    }
    if (!hash_equals($pw, $pw2)) {
        return 'Die beiden Passwörter stimmen nicht überein.';
    }
    return null;
}

/** Eingaben für ein neues Konto prüfen. Liste von Fehlertexten. */
function konto_eingabe_fehler(string $name, string $email, string $rolle): array
{
    $f = [];
    $name = trim($name);
    if ($name === '' || mb_strlen($name) > 120) {
        $f[] = 'Bitte einen Namen angeben (höchstens 120 Zeichen).';
    } elseif (name_mit_link($name)) {
        $f[] = NAME_LINK_TEXT;
    }
    $email = konto_email_normieren($email);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 254) {
        $f[] = 'Bitte eine gültige E-Mail-Adresse angeben.';
    } elseif (konto_per_email($email) !== null) {
        $f[] = 'Für diese E-Mail-Adresse gibt es schon ein Konto.';
    }
    if (!isset(ROLLEN[$rolle])) {
        $f[] = 'Unbekannte Rolle.';
    }
    return $f;
}

/** Konto anlegen; Passwort optional (ohne Passwort: Einrichtung über Link). Gibt die id zurück. */
function konto_anlegen(string $name, string $email, string $rolle, ?string $passwort = null, ?int $durch = null): int
{
    $jetzt = db_jetzt();
    db_ausfuehren(
        'INSERT INTO konto (email, email_bestaetigt_am, name, passwort_hash, rolle, aktiv, erstellt_am, geaendert_am) VALUES (?, ?, ?, ?, ?, 1, ?, ?)',
        // Team-Konten legt ein Betreiber an: Adresse gilt als bestätigt; Teilnehmende bestätigen per Mail (AP-4b)
        [konto_email_normieren($email), $rolle === 'teilnehmend' ? null : $jetzt, trim($name), $passwort === null ? null : password_hash($passwort, PASSWORD_DEFAULT), $rolle, $jetzt, $jetzt]
    );
    $id = (int)db()->lastInsertId();
    audit_schreiben('konto', audit_text('konto', $id, 'angelegt (Rolle ' . $rolle . ')'), $durch, ['konto' => $id]);
    if ($rolle === 'betreiber') {
        konto_betreiber_melden($id, $durch);
    }
    return $id;
}

/** Mail an alle anderen aktiven BetreiberInnen: Dieses Konto hat jetzt die Rolle „BetreiberIn“ (E-101 (2)). */
function konto_betreiber_melden(int $id, ?int $durch): void
{
    $neu = konto_laden($id);
    foreach (db_zeilen("SELECT name, email FROM konto WHERE rolle = 'betreiber' AND aktiv = 1 AND id <> ? ORDER BY id", [$id]) as $k) {
        mail_vorlage_einreihen($k['email'], 'team_betreiber_neu', ['vorname' => tk_namen($k)['vorname'], 'name' => $neu['name'], 'durch' => $durch !== null ? (string)(konto_laden($durch)['name'] ?? '') : '']);
    }
}

/** Passwort setzen; beendet andere Sitzungen des Kontos. */
function konto_passwort_setzen(int $id, string $passwort): void
{
    db_ausfuehren(
        'UPDATE konto SET passwort_hash = ?, sitzung_version = sitzung_version + 1, geaendert_am = ? WHERE id = ?',
        [password_hash($passwort, PASSWORD_DEFAULT), db_jetzt(), $id]
    );
    audit_schreiben('konto', audit_text('konto', $id, 'Passwort gesetzt'), $id, ['konto' => $id]);
}

function konto_aktiv_setzen(int $id, bool $aktiv, ?int $durch): void
{
    db_ausfuehren(
        'UPDATE konto SET aktiv = ?, sitzung_version = sitzung_version + 1, geaendert_am = ? WHERE id = ?',
        [$aktiv ? 1 : 0, db_jetzt(), $id]
    );
    audit_schreiben('konto', audit_text('konto', $id, $aktiv ? 'entsperrt' : 'gesperrt'), $durch, ['konto' => $id]);
}

function konto_rolle_setzen(int $id, string $rolle, ?int $durch): void
{
    if (!isset(ROLLEN[$rolle])) {
        throw new InvalidArgumentException('Unbekannte Rolle.');
    }
    db_ausfuehren(
        'UPDATE konto SET rolle = ?, sitzung_version = sitzung_version + 1, geaendert_am = ? WHERE id = ?',
        [$rolle, db_jetzt(), $id]
    );
    audit_schreiben('konto', audit_text('konto', $id, 'Rolle auf ' . $rolle . ' gesetzt'), $durch, ['konto' => $id]);
    if ($rolle === 'betreiber') {
        konto_betreiber_melden($id, $durch);
    }
}

/**
 * Adresse eines Team-Kontos ändern (O-48, Admin 2026-11-01): nur BetreiberInnen
 * unter Team-Konten (E-63 (2)). Die neue Adresse gilt sofort für Login und
 * verknüpfte Anmeldungen aller Veranstaltungen, der Newsletter zieht nach einem
 * Klick an der neuen Adresse um (E-104); offene Einrichtungs-, Passwort- und
 * Adress-Links des Kontos verfallen; die alte Adresse bekommt eine Hinweis-Mail;
 * das Protokoll nennt keine Adressen (R-02).
 * Gibt null oder einen Fehlertext zurück (K-a).
 */
function konto_adresse_aendern(int $id, string $neu, ?int $durch): ?string
{
    $k = konto_laden($id);
    if (!konto_ist_team($k)) {
        return 'Dieses Konto gibt es nicht.';
    }
    $neu = konto_email_normieren($neu);
    if (filter_var($neu, FILTER_VALIDATE_EMAIL) === false || strlen($neu) > 254) {
        return 'Bitte eine gültige E-Mail-Adresse angeben.';
    }
    if ($neu === $k['email']) {
        return 'Das ist schon die Adresse dieses Kontos.';
    }
    if (konto_per_email($neu) !== null) {
        return 'Für diese E-Mail-Adresse gibt es schon ein Konto.';
    }
    if (db_gibt_es('SELECT COUNT(*) FROM anmeldung WHERE email = ? AND (konto_id IS NULL OR konto_id <> ?)', [$neu, $id])) {
        return 'Diese Adresse gehört schon zu einer Anmeldung. Bitte zuerst dort ändern oder eine andere Adresse wählen.';
    }
    $alt = (string)$k['email'];
    db_transaktion(function () use ($id, $neu, $alt): void {
        $jetzt = db_jetzt();
        db_ausfuehren('UPDATE konto SET email = ?, geaendert_am = ? WHERE id = ?', [$neu, $jetzt, $id]);
        db_ausfuehren('UPDATE anmeldung SET email = ?, geaendert_am = ? WHERE konto_id = ?', [$neu, $jetzt, $id]);
        nl_adresse_mitnehmen($alt, $neu, false);
    });
    link_loeschen('konto', $id);
    mail_vorlage_einreihen($alt, 'team_adresse', ['vorname' => (string)$k['name']]);
    audit_schreiben('konto', audit_text('konto', $id, 'Adresse durch BetreiberIn geändert'), $durch, ['konto' => $id]);
    return null;
}

/**
 * Team-Konto löschen (E-82, Admin 2026-11-29): nur BetreiberInnen unter
 * Team-Konten; den zweiten Faktor prüft die Seite (bei nie eingerichteten
 * Einladungen genügt die Bestätigung). Nicht das eigene Konto, und es bleibt
 * mindestens eine aktive BetreiberIn. Zweiter Faktor, Passkeys, Links und
 * Rechte gehen mit (Fremdschlüssel); Anmeldungen bleiben ohne Konto, mit
 * $anmeldungAuch wird die Anmeldung der aktuellen Veranstaltung ohne Mail
 * storniert (das Team darf auch nach dem Stichtag). Keine Mail an die Person.
 * Gibt null oder einen Fehlertext zurück (K-a).
 */
function konto_team_loeschen(int $id, bool $anmeldungAuch, ?int $durch): ?string
{
    $k = konto_laden($id);
    if (!konto_ist_team($k)) {
        return 'Dieses Konto gibt es nicht.';
    }
    if ($durch === $id) {
        return 'Dein eigenes Konto kannst du hier nicht löschen.';
    }
    if ($k['rolle'] === 'betreiber' && (int)$k['aktiv'] === 1 && konto_aktive_betreiber() < 2) {
        return 'Es muss mindestens eine aktive BetreiberIn bleiben.';
    }
    $a = tk_anmeldung($id);
    if ($anmeldungAuch && $a !== null) {
        anm_stornieren((int)$a['id'], null, false);
    }
    db_ausfuehren("DELETE FROM konto WHERE id = ? AND rolle IN ('admin','betreiber')", [$id]);
    $offen = $k['passwort_hash'] === null ? 'Einladung (nie eingerichtet)' : 'Team-Konto';
    audit_schreiben('konto', audit_text('konto', $id, $offen . ' gelöscht' . ($a !== null ? ($anmeldungAuch ? ' (Anmeldung storniert)' : ' (Anmeldung bleibt)') : '')), $durch, ['konto' => $id]);
    return null;
}

/** Zahl aktiver Betreiber (es muss immer mindestens einer bleiben). */
function konto_aktive_betreiber(): int
{
    return db_zahl("SELECT COUNT(*) FROM konto WHERE rolle = 'betreiber' AND aktiv = 1");
}

function konto_team_liste(): array
{
    return db_zeilen(
        "SELECT k.id, k.name, k.email, k.rolle, k.aktiv, k.totp_seit, k.zweitfaktor_mail, k.letzte_anmeldung, k.passwort_hash IS NOT NULL AS hat_passwort
           FROM konto k WHERE k.rolle IN ('admin','betreiber') ORDER BY k.rolle DESC, k.name"
    );
}

/* ---- Einrichtungs- und Passwortlinks ------------------------------------ */

/** Neuen Link erzeugen ('einrichten' oder 'passwort'); ältere Links des Kontos verfallen. Gibt das Token zurück. */
function konto_link_erzeugen(int $kontoId, string $zweck, ?int $durch = null, ?int $jetzt = null): string
{
    if (!in_array($zweck, ['einrichten', 'passwort'], true)) {
        throw new InvalidArgumentException('Unbekannter Link-Zweck.');
    }
    // Ein neuer Team-Link ersetzt alle älteren des Kontos
    $token = link_erzeugen('konto', $kontoId, $zweck, KONTO_LINK_GUELTIG_S, [], $jetzt, 'alle');
    audit_schreiben('konto', audit_text('konto', $kontoId, 'Link (' . $zweck . ') erzeugt'), $durch, ['konto' => $kontoId]);
    return $token;
}

/** Gültigen Konto-Link mit aktivem Konto finden: ['link' => …, 'konto' => …] oder null. */
function konto_link_finden(string $token, ?int $jetzt = null): ?array
{
    $l = link_finden('konto', $token, null, $jetzt);
    if ($l === null) {
        return null;
    }
    $k = konto_laden($l['ziel_id']);
    if ($k === null || (int)$k['aktiv'] !== 1) {
        return null;
    }
    return ['link' => $l, 'konto' => $k];
}

function konto_link_verbrauchen(int $linkId): bool
{
    return link_verbrauchen($linkId);
}

function konto_link_url(string $token): string
{
    return link_url('konto', $token, '', true);
}

function konto_link_aufraeumen(?int $jetzt = null): int
{
    return link_aufraeumen($jetzt, 'konto');
}

/**
 * Profilfelder eines Kontos aus einem Anmeldungs-Datensatz bzw. geprüften Werten
 * setzen (V-3): name aus vorname/nachname, berufsgruppe, beruf_sonstige,
 * institution, efn (leer = NULL). Adresse: konto_adresse_setzen(). Protokoll
 * schreibt der Aufrufer.
 */
function konto_profil_setzen(int $id, array $w): void
{
    db_ausfuehren('UPDATE konto SET name = ?, berufsgruppe = ?, beruf_sonstige = ?, institution = ?, efn = ?, geaendert_am = ? WHERE id = ?',
        [person_name($w), $w['berufsgruppe'], $w['beruf_sonstige'], $w['institution'], ($w['efn'] ?? '') !== '' ? $w['efn'] : null, db_jetzt(), $id]);
}

/**
 * Hat in einer Veranstaltung dieses Kontos (oder in der gewählten) schon eine
 * andere Anmeldung die Adresse? Je Veranstaltung gibt es sie nur einmal.
 */
function konto_adresse_belegt(int $id, string $neu): bool
{
    return db_gibt_es('SELECT COUNT(*) FROM anmeldung WHERE email = ? AND NOT (konto_id <=> ?)
        AND (veranstaltung_id = ? OR veranstaltung_id IN (SELECT veranstaltung_id FROM anmeldung WHERE konto_id = ?))', [$neu, $id, va_id(), $id]);
}

/**
 * Neue Adresse eines Teilnehmenden-Kontos und aller seiner Anmeldungen, auch
 * früherer Veranstaltungen (E-103); vorher konto_adresse_belegt() prüfen.
 * Sitzungen und offene Links der bisherigen Adresse enden (E-98 (3)). Der
 * Newsletter zieht mit; $bestaetigt: die Person hat die neue Adresse über einen
 * Link bestätigt, sonst fragt eine Mail dort nach (E-104). Gibt die Zahl der
 * Anmeldungen zurück. Team-Konten: konto_adresse_aendern().
 */
function konto_adresse_setzen(int $id, string $neu, bool $bestaetigt): int
{
    $alt = (string)konto_laden($id)['email'];
    db_ausfuehren('UPDATE konto SET email = ?, sitzung_version = sitzung_version + 1, geaendert_am = ? WHERE id = ?', [$neu, db_jetzt(), $id]);
    link_loeschen('konto', $id);
    $anm = db_zeilen('SELECT id FROM anmeldung WHERE konto_id = ?', [$id]);
    foreach ($anm as $a) {
        anm_adresse_setzen((int)$a['id'], $neu);
    }
    nl_adresse_mitnehmen($alt, $neu, $bestaetigt);
    return count($anm);
}

/** Ob es schon ein Konto gibt (Installer: dann ist die App installiert). */
function konto_irgendeins_da(): bool
{
    return db_gibt_es('SELECT COUNT(*) FROM konto');
}

/**
 * Notzugang für eine BetreiberIn (O-34): zweiten Faktor zurücksetzen, Konto
 * entsperren, Link zum (neuen) Passwort; protokolliert. Gibt die URL zurück.
 */
function konto_notzugang(array $k): string
{
    $id = (int)$k['id'];
    totp_zuruecksetzen($id, 'Notzugang mit Installationsschlüssel');
    if ((int)$k['aktiv'] !== 1) {
        konto_aktiv_setzen($id, true, null);
    }
    $link = konto_link_url(konto_link_erzeugen($id, $k['passwort_hash'] === null ? 'einrichten' : 'passwort'));
    audit_schreiben('notzugang', audit_text('konto', $id, 'Notzugang benutzt'), null, ['konto' => $id]);
    return $link;
}
