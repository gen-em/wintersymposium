<?php
declare(strict_types=1);

/*
 * Veranstaltungs-Einstellungen (AP-3 Schritt 2, R-11): alles, was die
 * Veranstaltung betrifft, ist hier eine Einstellung und im Team-Bereich
 * unter „Einstellungen“ änderbar. Gespeichert in der Tabelle einstellung.
 *
 * Ein Katalog beschreibt jede Einstellung (Typ, Startwert, Grenzen, Text);
 * Formular, Prüfung, Anzeige und Tests lesen von hier. Startwerte gelten,
 * bis jemand speichert. Zeitpunkte werden in Ortszeit eingegeben und in UTC
 * gespeichert; Stichtage gelten „bis einschließlich“ dieses Tages (Ortszeit).
 *
 * Die Einstellungen zur Anmeldung (Zeitraum, Limits, Nachrücken, Stichtage)
 * werden mit AP-4 wirksam; bis dahin werden sie nur gespeichert.
 */

/** Arten von Veranstaltungen (E-58): beeinflussen nur Texte, das Grundmuster ist für alle gleich. */
/** Vorauswahl bei „Allgäu Akut“ je Berufsgruppe (O-50), gespeichert als JSON {Berufsgruppe: klinik|praeklinik|beides}. */

/** Zielgruppe je Veranstaltung (E-71 (5)). */
const VA_ZIELGRUPPEN = ['beide' => 'Klinik und Präklinik', 'klinik' => 'Klinik', 'praeklinik' => 'Präklinik'];

const VA_ARTEN = ['symposium' => 'Symposium', 'vortrag' => 'Vortragsabend', 'journalclub' => 'Journal Club', 'workshop' => 'Workshop-Abend', 'fall' => 'Fallbesprechung', 'sonstige' => 'Sonstige'];

/**
 * Gruppen der Einstellungen, je eine Kachel in der Übersicht (E-70 (8),
 * Variante B); Reihenfolge wie dort. [Titel, Hilfe].
 */
const VA_GRUPPEN = [
    'veranstaltung' => ['Grunddaten', 'Erscheint in den Eckdaten auf der Startseite.'],
    'bausteine' => ['Bausteine', 'Was diese Veranstaltung braucht. Workshops gibt es, sobald das Programm welche enthält (E-58).'],
    'reihe' => ['Reihe & Zielgruppe', 'Die Reihe bestimmt den Newsletter, den die Anmeldung anbietet (E-71); ändern können sie BetreiberInnen. Die Zielgruppe bestimmt, wer ein Mailing an „' . MARKE_NAME . '“ zu dieser Veranstaltung bekommt.'],
    'anmeldung' => ['Anmeldung', 'Zeitraum und Regeln des Anmeldeformulars.'],
    'nachruecken' => ['Warteliste', 'Ein frei gewordener Platz wird der ersten Person der Warteliste angeboten (E-19).'],
    'stichtage' => ['Stichtage', 'Bis einschließlich dieses Tages können Teilnehmende selbst ändern; danach nur noch das Team (E-31). Leer: bis zur Veranstaltung.'],
    'cme' => ['Fortbildungspunkte', 'Die Anzeige erscheint auf der Startseite; Punkte, Kategorie, Kammer und Nummer stehen auf der Teilnahmebescheinigung (AP-10).'],
    'zertifikat' => ['Bescheinigung', 'Steht auf der Teilnahmebescheinigung (AP-10, E-57). Die Unterschrift als Bild lädst du unter „Teilnahme“ hoch.'],
    'listen' => ['Berufsgruppen', 'Je Zeile ein Eintrag; die Reihenfolge gilt im Formular.'],
];

/**
 * typ: datum (Y-m-d), zeit (H:i), zeitpunkt (Ortszeit-Eingabe, UTC gespeichert),
 *      zahl (min/max), betrag (Euro, bis zwei Nachkommastellen, max; gespeichert „12.5“ → „12.50“),
 *      text (max), auswahl (optionen), liste (Zeilen)
 */
const VA_KATALOG = [
    'veranstaltung_kurz' => ['gruppe' => 'veranstaltung', 'typ' => 'text', 'titel' => 'Kurzname', 'start' => 'Wintersymposium', 'max' => 40, 'hilfe' => 'In Mails, Kopfzeilen und Seitentiteln, z. B. „Wintersymposium“ oder „Journal Club“. Leer: „Wintersymposium“.'],
    'veranstaltung_art' => ['gruppe' => 'veranstaltung', 'typ' => 'auswahl', 'titel' => 'Art', 'start' => 'symposium', 'optionen' => VA_ARTEN],
    'veranstaltung_name' => ['gruppe' => 'veranstaltung', 'typ' => 'text', 'titel' => 'Name', 'start' => 'Allgäuer Winter-Notfallsymposium', 'max' => 80, 'hilfe' => 'Steht auf der Teilnahmebescheinigung. Leer: „Wintersymposium“.'],
    'veranstaltung_auflage' => ['gruppe' => 'veranstaltung', 'typ' => 'text', 'titel' => 'Auflage', 'start' => '3. Auflage', 'max' => 30, 'hilfe' => 'z. B. „3. Auflage“; steht mit dem Jahr auf der Teilnahmebescheinigung. Leer: nur das Jahr.'],
    'veranstaltung_datum' => ['gruppe' => 'veranstaltung', 'typ' => 'datum', 'titel' => 'Datum', 'start' => '2027-01-20', 'pflicht' => true],
    'veranstaltung_beginn' => ['gruppe' => 'veranstaltung', 'typ' => 'zeit', 'titel' => 'Beginn', 'start' => '18:00'],
    'veranstaltung_ende' => ['gruppe' => 'veranstaltung', 'typ' => 'zeit', 'titel' => 'Ende', 'start' => '22:00'],
    'veranstaltung_ort' => ['gruppe' => 'veranstaltung', 'typ' => 'text', 'titel' => 'Ort', 'start' => '', 'max' => 200, 'hilfe' => 'Kurz, z. B. „Hörsaal 1, Klinikum Musterstadt“; die Adresse gehört in die Felder Straße, PLZ und Stadt. Ohne Ort und Adresse zeigt Google die Veranstaltung nicht als Veranstaltung an (E-91).'],
    'veranstaltung_strasse' => ['gruppe' => 'veranstaltung', 'typ' => 'text', 'titel' => 'Straße und Hausnummer', 'start' => '', 'max' => 120, 'hilfe' => 'Adresse des Orts für Google, „Route planen“ auf der Startseite und die Mails (E-92). Straße, PLZ und Stadt zusammen ausfüllen oder alle leer lassen.'],
    'veranstaltung_plz' => ['gruppe' => 'veranstaltung', 'typ' => 'text', 'titel' => 'PLZ', 'start' => '', 'max' => 5, 'attr' => ['inputmode' => 'numeric']],
    'veranstaltung_stadt' => ['gruppe' => 'veranstaltung', 'typ' => 'text', 'titel' => 'Stadt', 'start' => '', 'max' => 80],
    'veranstaltung_beitrag' => ['gruppe' => 'veranstaltung', 'typ' => 'betrag', 'titel' => 'Teilnahmebeitrag (Euro)', 'start' => '', 'max' => 9999, 'hilfe' => 'Für Suchmaschinen (Preis der Veranstaltung, E-91). 0 = kostenlos, leer = keine Angabe. Der Aufkleber „Kostenlos“ auf der Startseite ist ein eigener Text.'],
    'veranstaltung_kapazitaet' => ['gruppe' => 'veranstaltung', 'typ' => 'zahl', 'titel' => 'Gesamtkapazität (Personen)', 'start' => '240', 'min' => 0, 'max' => 10000, 'hilfe' => '0 = unbegrenzt. Bestimmt „Freie Plätze“ auf der Startseite.'],
    'cme_anzeige' => ['gruppe' => 'cme', 'typ' => 'text', 'titel' => 'Anzeige in den Eckdaten', 'start' => 'Punkte beantragt', 'max' => 60, 'hilfe' => 'z. B. „Punkte beantragt“ oder „4 CME-Punkte“. Leer: CME erscheint nicht in den Eckdaten.'],
    'cme_punkte' => ['gruppe' => 'cme', 'typ' => 'zahl', 'titel' => 'Punkte', 'start' => '', 'min' => 0, 'max' => 50, 'leer_erlaubt' => true],
    'cme_kategorie' => ['gruppe' => 'cme', 'typ' => 'text', 'titel' => 'Kategorie', 'start' => '', 'max' => 10, 'hilfe' => 'z. B. „A“ – wie von der Kammer anerkannt.'],
    'cme_kammer' => ['gruppe' => 'cme', 'typ' => 'text', 'titel' => 'Ärztekammer', 'start' => '', 'max' => 120],
    'cme_veranstaltungsnummer' => ['gruppe' => 'cme', 'typ' => 'text', 'titel' => 'Veranstaltungsnummer (VNR)', 'start' => '', 'max' => 40],
    'mit_essen' => ['gruppe' => 'bausteine', 'typ' => 'auswahl', 'titel' => 'Essenswahl bei der Anmeldung', 'start' => 'ja', 'optionen' => ['ja' => 'ja', 'nein' => 'nein']],
    'mit_cme' => ['gruppe' => 'bausteine', 'typ' => 'auswahl', 'titel' => 'Fortbildungspunkte (EFN abfragen, CME-Liste)', 'start' => 'ja', 'optionen' => ['ja' => 'ja', 'nein' => 'nein']],
    'mit_zertifikat' => ['gruppe' => 'bausteine', 'typ' => 'auswahl', 'titel' => 'Teilnahmebescheinigung', 'start' => 'ja', 'optionen' => ['ja' => 'ja', 'nein' => 'nein']],
    'zertifikat_leitung' => ['gruppe' => 'zertifikat', 'typ' => 'text', 'titel' => 'Name unter der Unterschrift', 'start' => '', 'max' => 120, 'hilfe' => 'z. B. „Dr. Vorname Nachname“. Leer: nur die Rolle.'],
    'zertifikat_leitung_rolle' => ['gruppe' => 'zertifikat', 'typ' => 'text', 'titel' => 'Rolle unter der Unterschrift', 'start' => 'Wissenschaftliche Leitung', 'max' => 80],
    'anmeldung_start' => ['gruppe' => 'anmeldung', 'typ' => 'zeitpunkt', 'titel' => 'Anmeldung ab', 'start' => '2026-11-24 23:00:00', 'pflicht' => true],
    'anmeldung_ende' => ['gruppe' => 'anmeldung', 'typ' => 'zeitpunkt', 'titel' => 'Anmeldeschluss', 'start' => '', 'hilfe' => 'Leer: bis zum Beginn der Veranstaltung.'],
    'anmeldung_bestaetigung_h' => ['gruppe' => 'anmeldung', 'typ' => 'zahl', 'titel' => 'Bestätigungsfrist (Stunden)', 'start' => '48', 'min' => 1, 'max' => 168, 'hilfe' => 'So lange hält eine neue Anmeldung ihre Plätze, bis die Person den Link in der Mail anklickt. Danach verfällt sie und die Plätze gehen an die Warteliste.'],
    'workshop_limit' => ['gruppe' => 'anmeldung', 'typ' => 'zahl', 'titel' => 'Workshops je Person (höchstens)', 'start' => '0', 'min' => 0, 'max' => 20, 'hilfe' => '0 = kein Limit (E-20).'],
    'workshop_pflicht' => ['gruppe' => 'anmeldung', 'typ' => 'auswahl', 'titel' => 'Workshop-Wahl', 'start' => 'freiwillig', 'optionen' => ['freiwillig' => 'freiwillig', 'pflicht' => 'Pflicht (mindestens ein Workshop)']],
    'nachrueck_frist_h' => ['gruppe' => 'nachruecken', 'typ' => 'zahl', 'titel' => 'Annahmefrist für ein Angebot (Stunden)', 'start' => '48', 'min' => 1, 'max' => 336],
    'nachrueck_grenze_tage' => ['gruppe' => 'nachruecken', 'typ' => 'zahl', 'titel' => 'Automatisch nachrücken bis … Tage vor der Veranstaltung', 'start' => '14', 'min' => 0, 'max' => 90, 'hilfe' => 'Danach vergibt nur noch das Team freie Plätze. Solange jemand wartet, kommen neue Anmeldungen auf die Warteliste.'],
    'stichtag_workshop' => ['gruppe' => 'stichtage', 'typ' => 'datum', 'titel' => 'Workshops ändern bis', 'start' => ''],
    'stichtag_essen' => ['gruppe' => 'stichtage', 'typ' => 'datum', 'titel' => 'Essen ändern bis', 'start' => ''],
    'stichtag_storno' => ['gruppe' => 'stichtage', 'typ' => 'datum', 'titel' => 'Selbst stornieren bis', 'start' => ''],
    'zielgruppe' => ['gruppe' => 'reihe', 'typ' => 'auswahl', 'titel' => 'Zielgruppe', 'start' => 'beide', 'optionen' => VA_ZIELGRUPPEN, 'hilfe' => 'Ein Mailing an „' . MARKE_NAME . '“ mit Bezug auf diese Veranstaltung geht nur an Abonnierende mit passendem Interesse; „Klinik und Präklinik“ = an alle.'],
    'berufsgruppen' => ['gruppe' => 'listen', 'typ' => 'liste', 'titel' => 'Berufsgruppen', 'start' => "ÄrztIn\nNotfallsanitäterIn\nRettungssanitäterIn\nPflege/MFA\nStudentIn\nSonstige", 'max_zeilen' => 30, 'hilfe' => 'Die erste Zeile fragt die EFN ab (ÄrztInnen, E-22); „Sonstige“ erlaubt einen Freitext (E-21).'],
];

/** Ein Baustein (mit_essen, mit_cme, mit_zertifikat) ist eingeschaltet; leer gilt der Startwert. */
function va_an(string $schluessel): bool
{
    $w = va($schluessel);
    return ($w !== '' ? $w : VA_KATALOG[$schluessel]['start']) === 'ja';
}

/** Kurzname der Veranstaltung für Mails und Kopfzeilen. */
function va_kurz(): string
{
    return va('veranstaltung_kurz') !== '' ? va('veranstaltung_kurz') : 'Wintersymposium';
}

/* ---- Mehrere Veranstaltungen (E-58) -------------------------------------- */

/**
 * Jede Anfrage arbeitet im Kontext genau einer Veranstaltung: öffentlich die
 * aktuelle (bzw. die zum Kürzel), im Team-Bereich die gewählte, in Jobs die
 * jeweils bearbeitete. va_id() liefert sie; va_kontext() setzt sie.
 */
const VA_STATUS = ['entwurf' => 'Entwurf', 'aktuell' => 'aktuell', 'abgeschlossen' => 'abgeschlossen'];
const VA_KEINE = 0;
/** Adressen, die kein Kürzel sein dürfen (erste Stelle eines Pfads der Anwendung). */
const VA_KUERZEL_VERBOTEN = ['team', 'konto', 'anmelden', 'link', 'deine-anmeldung', 'newsletter', 'impressum', 'datenschutz', 'einloggen', 'ausloggen',
    'einrichten', 'notzugang', 'install', 'jobs', 'health', 'passkey', 'bild', 'assets', 'favicon', 'apple-touch-icon', 'robots', 'well-known', 'veranstaltung'];

/** Sind die Tabellen angelegt? Nur noch für die Kopfleiste vor der Installation (html_lib, vorschau_lib); sonst laufen die Migrationen immer vorher (AP-30, C-6). */
function va_tabellen_da(): bool
{
    if (empty(ctx('va_tab'))) {
        ctx_setzen('va_tab', db_tabelle_da('veranstaltung') && db_tabelle_da('va_einstellung') && db_tabelle_da('inhalt')
            && db_gibt_es("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'inhalt' AND column_name = 'veranstaltung_id'"));
    }
    return ctx('va_tab');
}

/** Nach Migrationen oder geleerter Datenbank neu nachsehen. */
function va_zwischenspeicher_leeren(): void
{
    ctx_weg('va_tab', 'va_aktuell', 'va_stand', 'inhalt_cache');
}

/**
 * Zeile und Einstellungen einer Veranstaltung, einmal je Anfrage gelesen
 * (AP-30, C-3): ['zeile' => ?array, 'werte' => [Schlüssel => Wert]]. Wer in
 * veranstaltung oder va_einstellung schreibt, ruft danach va_stand_weg() auf.
 */
function va_stand(int $id): array
{
    $alle = ctx('va_stand') ?? [];
    if (!isset($alle[$id])) {
        $alle[$id] = [
            'zeile' => db_zeile('SELECT * FROM veranstaltung WHERE id = ?', [$id]),
            'werte' => array_column(db_zeilen('SELECT schluessel, wert FROM va_einstellung WHERE veranstaltung_id = ?', [$id]), 'wert', 'schluessel'),
        ];
        ctx_setzen('va_stand', $alle);
    }
    return $alle[$id];
}

/** Gemerkte Veranstaltungen vergessen (nach dem Schreiben, vor einer Platzvergabe, je Job). */
function va_stand_weg(): void
{
    ctx_weg('va_stand');
}

function va_kontext(int $id): void
{
    ctx_setzen('va_id', $id);
}

/**
 * Veranstaltung des Kontexts (ohne gesetzten Kontext: die aktuelle). Gibt es
 * keine aktuelle, ist es 0 (VA_KEINE): kein Rückfall auf Veranstaltung 1,
 * die öffentlichen Seiten zeigen „Derzeit keine Veranstaltung“ (Review B-10).
 */
function va_id(): int
{
    if (ctx_da('va_id')) {
        return (int)ctx('va_id');
    }
    return va_aktuell_id() ?? VA_KEINE;
}

/** Gibt es im Kontext keine Veranstaltung (keine aktuelle, Review B-10)? */
function va_keine(): bool
{
    return va_zeile() === null;
}

/** Die aktuelle Veranstaltung (Startseite, Anmeldung) oder null. */
function va_aktuell_id(): ?int
{
    if (!ctx_da('va_aktuell')) {
        ctx_setzen('va_aktuell', db_zahl("SELECT COALESCE(MIN(id), 0) FROM veranstaltung WHERE status = 'aktuell'")); // 0: keine
    }
    return ctx('va_aktuell') ?: null;
}

/** Zeile einer Veranstaltung (Standard: Kontext) oder null. */
function va_zeile(?int $id = null): ?array
{
    return va_stand($id ?? va_id())['zeile'];
}

function va_per_kuerzel(string $kuerzel): ?array
{
    return db_zeile('SELECT * FROM veranstaltung WHERE kuerzel = ?', [mb_strtolower($kuerzel)]);
}

/** Abgeschlossen = nur noch lesen (Daten bleiben, nichts mehr änderbar). */
function va_abgeschlossen(?int $id = null): bool
{
    return (va_zeile($id)['status'] ?? '') === 'abgeschlossen';
}

/** Ein Wert einer anderen Veranstaltung lesen, ohne den Kontext zu wechseln. */
function va_von(int $id, string $schluessel): string
{
    return va_mit($id, fn(): string => va($schluessel));
}

/** Code im Kontext einer anderen Veranstaltung ausführen (Jobs, Profil, Mailings). */
function va_mit(int $id, callable $fn): mixed
{
    $alt = ctx('va_id') ?? null;
    va_kontext($id);
    try {
        return $fn();
    } finally {
        if ($alt === null) {
            ctx_weg('va_id');
        } else {
            va_kontext((int)$alt);
        }
    }
}

/** Alle Veranstaltungen, neueste zuerst (Datum aus den Einstellungen), mit 'name', 'datum', 'kurz'. */
function va_alle(): array
{
    $liste = [];
    foreach (db_zeilen('SELECT * FROM veranstaltung ORDER BY id') as $v) {
        $v['id'] = (int)$v['id'];
        $v['datum'] = va_von($v['id'], 'veranstaltung_datum');
        $v['name'] = va_von($v['id'], 'veranstaltung_name') ?: va_von($v['id'], 'veranstaltung_kurz') ?: $v['kuerzel'];
        $v['kurz'] = va_mit($v['id'], 'va_kurz');
        $liste[] = $v;
    }
    usort($liste, fn($a, $b) => [$b['datum'], $b['id']] <=> [$a['datum'], $a['id']]);
    return $liste;
}

/** Kürzel prüfen: Fehlertext oder null. */
function va_kuerzel_fehler(string $kuerzel, ?int $ausser = null): ?string
{
    if (preg_match('/^[a-z0-9][a-z0-9-]{1,39}$/', $kuerzel) !== 1) {
        return 'Kürzel: 2 bis 40 Zeichen, nur Kleinbuchstaben ohne Umlaute, Ziffern und Bindestrich (z. B. wintersymposium2027).';
    }
    if (in_array($kuerzel, VA_KUERZEL_VERBOTEN, true)) {
        return 'Dieses Kürzel ist schon eine Adresse der Seite. Bitte ein anderes wählen.';
    }
    if (db_gibt_es('SELECT COUNT(*) FROM veranstaltung WHERE kuerzel = ? AND id <> ?', [$kuerzel, $ausser ?? 0])) {
        return 'Dieses Kürzel hat schon eine andere Veranstaltung.';
    }
    return null;
}

function va_kuerzel_setzen(int $id, string $kuerzel, ?int $durch): ?string
{
    $kuerzel = mb_strtolower(trim($kuerzel));
    $f = va_kuerzel_fehler($kuerzel, $id);
    if ($f !== null) {
        return $f;
    }
    $alt = (string)db_wert('SELECT kuerzel FROM veranstaltung WHERE id = ?', [$id]);
    if ($alt !== $kuerzel) {
        db_ausfuehren('UPDATE veranstaltung SET kuerzel = ? WHERE id = ?', [$kuerzel, $id]);
        va_stand_weg();
        audit_schreiben('einstellungen', audit_text('veranstaltung', $id, 'Kürzel ' . $alt . ' → ' . $kuerzel), $durch, ['veranstaltung' => $id]);
    }
    return null;
}

/**
 * Neue Veranstaltung (Entwurf). $vorlage: Einstellungen und Programm einer
 * bestehenden kopieren (Programm als Arbeitsstand, noch nicht veröffentlicht).
 * $reihe (E-71 (2)): null = wie die Vorlage (ohne Vorlage einzeln), 0 = einzeln,
 * sonst die Reihe; eine gewählte Reihe belegt den Kurznamen mit ihrem vor.
 */
function va_anlegen(string $kuerzel, string $name, ?int $vorlage, ?int $durch, ?int $reihe = null): array
{
    $kuerzel = mb_strtolower(trim($kuerzel));
    if (($f = va_kuerzel_fehler($kuerzel)) !== null) {
        return ['fehler' => $f];
    }
    $id = db_transaktion(function () use ($kuerzel, $name, $vorlage, $reihe): int {
        db_ausfuehren("INSERT INTO veranstaltung (kuerzel, status, erstellt_am) VALUES (?, 'entwurf', ?)", [$kuerzel, db_jetzt()]);
        $id = (int)db()->lastInsertId();
        if ($vorlage !== null) {
            db_ausfuehren('INSERT INTO va_einstellung (veranstaltung_id, schluessel, wert, geaendert_am) SELECT ?, schluessel, wert, ? FROM va_einstellung WHERE veranstaltung_id = ?', [$id, db_jetzt(), $vorlage]);
            db_ausfuehren('INSERT INTO inhalt (veranstaltung_id, schluessel, text, geaendert_am, geaendert_von) SELECT ?, schluessel, text, ?, NULL FROM inhalt WHERE veranstaltung_id = ?', [$id, db_jetzt(), $vorlage]);
            // Eigener Titel der Startseite nur bei gleichem Namen; sonst zeigt sie den neuen Namen (E-70 (2))
            if (trim($name) !== va_von($vorlage, 'veranstaltung_name')) {
                db_ausfuehren("UPDATE inhalt SET text = '' WHERE veranstaltung_id = ? AND schluessel = 'start_titel'", [$id]);
            }
            programm_kopieren($vorlage, $id);
        } else {
            // Schlüssel der Texte von der aktuellen Veranstaltung (leer)
            db_ausfuehren("INSERT INTO inhalt (veranstaltung_id, schluessel, text, geaendert_am, geaendert_von) SELECT ?, schluessel, '', ?, NULL FROM inhalt WHERE veranstaltung_id = ?", [$id, db_jetzt(), va_aktuell_id() ?? db_zahl('SELECT MIN(id) FROM veranstaltung WHERE id <> ?', [$id])]);
            // Zeilen und Überschriften der Abschnitte wie bisher fest (E-70 (2): leer hieße „nicht angezeigt“)
            foreach (START_STANDARD as $k => $text) {
                db_ausfuehren('INSERT INTO inhalt (veranstaltung_id, schluessel, text, geaendert_am) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE text = VALUES(text)', [$id, $k, $text, db_jetzt()]);
            }
        }
        db_ausfuehren("INSERT INTO va_einstellung (veranstaltung_id, schluessel, wert, geaendert_am) VALUES (?, 'veranstaltung_name', ?, ?)
            ON DUPLICATE KEY UPDATE wert = VALUES(wert)", [$id, $name, db_jetzt()]);
        $rid = $reihe === null ? ($vorlage !== null ? db_wert('SELECT reihe_id FROM veranstaltung WHERE id = ?', [$vorlage]) : null) : ($reihe > 0 ? $reihe : null);
        $r = $rid === null ? null : va_reihe((int)$rid);
        db_ausfuehren('UPDATE veranstaltung SET reihe_id = ? WHERE id = ?', [$r['id'] ?? null, $id]);
        if ($r !== null && $reihe !== null && $reihe > 0) {
            db_ausfuehren("INSERT INTO va_einstellung (veranstaltung_id, schluessel, wert, geaendert_am) VALUES (?, 'veranstaltung_kurz', ?, ?)
                ON DUPLICATE KEY UPDATE wert = VALUES(wert)", [$id, $r['kurz'], db_jetzt()]);
        }
        return $id;
    });
    va_stand_weg();
    audit_schreiben('einstellungen', audit_text('veranstaltung', $id, 'angelegt: ' . $kuerzel . ($vorlage !== null ? ' (Kopie von ' . $vorlage . ')' : '')), $durch, ['veranstaltung' => $id]);
    return ['id' => $id];
}

/** Zur aktuellen machen: nur, wenn keine andere aktuell ist (die vorige zuerst abschließen). */
function va_aktuell_machen(int $id, ?int $durch): ?string
{
    $v = va_zeile($id);
    if ($v === null || $v['status'] !== 'entwurf') {
        return 'Nur ein Entwurf kann die aktuelle Veranstaltung werden.';
    }
    $akt = va_aktuell_id();
    if ($akt !== null && $akt !== $id) {
        return 'Es gibt schon eine aktuelle Veranstaltung. Schließ sie zuerst ab.';
    }
    db_ausfuehren("UPDATE veranstaltung SET status = 'aktuell' WHERE id = ?", [$id]);
    ctx_weg('va_aktuell', 'va_stand');
    audit_schreiben('einstellungen', audit_text('veranstaltung', $id, $v['kuerzel'] . ' ist jetzt die aktuelle'), $durch, ['veranstaltung' => $id]);
    return null;
}

/** Abschließen: danach nur noch lesen; offene Wartelisten und Angebote bleiben als Stand stehen. */
function va_abschliessen(int $id, ?int $durch): ?string
{
    $v = va_zeile($id);
    if ($v === null || $v['status'] === 'abgeschlossen') {
        return 'Diese Veranstaltung ist schon abgeschlossen.';
    }
    db_ausfuehren("UPDATE veranstaltung SET status = 'abgeschlossen', abgeschlossen_am = ? WHERE id = ?", [db_jetzt(), $id]);
    ctx_weg('va_aktuell', 'va_stand');
    audit_schreiben('einstellungen', audit_text('veranstaltung', $id, $v['kuerzel'] . ' abgeschlossen'), $durch, ['veranstaltung' => $id]);
    return null;
}

/** Entwurf ohne Anmeldungen löschen (z. B. versehentlich angelegt). */
function va_loeschen(int $id, ?int $durch, string $bestaetigung = ''): ?string
{
    // Löschen (AP-12, E-60): nur Betreiber (prüft die Seite), jede Veranstaltung
    // außer der aktuellen; zur Bestätigung das Kürzel eintippen; vorher eine
    // Sicherung. CME-Nachweise bleiben (E-59), das Protokoll auch.
    $v = va_zeile($id);
    if ($v === null) {
        return 'Diese Veranstaltung gibt es nicht.';
    }
    if ($v['status'] === 'aktuell') {
        return 'Die aktuelle Veranstaltung lässt sich nicht löschen. Mach zuerst eine andere zur aktuellen oder schließ sie ab.';
    }
    if (db_zahl('SELECT COUNT(*) FROM veranstaltung') <= 1) {
        return 'Die letzte Veranstaltung lässt sich nicht löschen. Leg zuerst eine neue an.'; // Review B-10
    }
    if (trim($bestaetigung) !== $v['kuerzel']) {
        return 'Zur Bestätigung bitte das Kürzel genau eintippen: ' . $v['kuerzel'];
    }
    try {
        $sicherung = sicherung_anlegen('vor dem Löschen von ' . $v['kuerzel'], $durch);
    } catch (SicherungFehler $ex) {
        return 'Nicht gelöscht. ' . $ex->getMessage();
    }
    $anm = db_ids('SELECT id FROM anmeldung WHERE veranstaltung_id = ?', [$id]);
    $rm = db_ids('SELECT id FROM rundmail WHERE veranstaltung_id = ?', [$id]);
    db_transaktion(function () use ($id, $anm, $rm): void {
        $liste = fn(array $ids) => implode(',', $ids ?: [0]);
        // offene Mails dieser Veranstaltung nicht mehr verschicken
        db_ausfuehren("DELETE FROM mail_ausgang WHERE status IN ('offen', 'sendet') AND (anmeldung_id IN (" . $liste($anm) . ') OR rundmail_id IN (' . $liste($rm) . '))');
        db_ausfuehren('DELETE FROM anmeldung WHERE veranstaltung_id = ?', [$id]); // Plätze und Links per Fremdschlüssel
        db_ausfuehren('DELETE FROM platz WHERE veranstaltung_id = ?', [$id]);
        db_ausfuehren('DELETE FROM rundmail WHERE veranstaltung_id = ?', [$id]); // Empfängerlisten per Fremdschlüssel
        db_ausfuehren('DELETE FROM programmpunkt WHERE veranstaltung_id = ?', [$id]); // Termine und Dozierenden-Zuordnung per Fremdschlüssel
        db_ausfuehren('DELETE FROM programm_stand WHERE id = ?', [$id]);
        db_ausfuehren('DELETE FROM inhalt WHERE veranstaltung_id = ?', [$id]);
        db_ausfuehren('DELETE FROM konto_veranstaltung WHERE veranstaltung_id = ?', [$id]);
        db_ausfuehren('DELETE FROM veranstaltung WHERE id = ?', [$id]); // Einstellungen per Fremdschlüssel
    });
    va_stand_weg();
    $unterschrift = laufzeit_pfad('zertifikat/' . $id) . '/unterschrift.png';
    if (is_file($unterschrift)) {
        @unlink($unterschrift);
    }
    if ((ctx('va_id') ?? null) === $id) {
        ctx_weg('va_id');
    }
    audit_schreiben('einstellungen', audit_text('veranstaltung', $id, $v['kuerzel'] . ', ' . VA_STATUS[$v['status']] . ', gelöscht: ' . count($anm) . ' Anmeldungen; vorher gesichert: ' . $sicherung), $durch, ['veranstaltung' => $id], 0);
    return null;
}

/** Gespeicherter Wert oder Startwert (Speicherform: UTC bei Zeitpunkten). */
function va(string $schluessel): string
{
    if (!isset(VA_KATALOG[$schluessel])) {
        throw new InvalidArgumentException('Unbekannte Einstellung: ' . $schluessel);
    }
    $w = einstellung($schluessel) ?? VA_KATALOG[$schluessel]['start'];
    // Eine Auswahl ist nie leer: ein leerer Wert (ältere Testdaten) gilt als Startwert, wie im Formular angezeigt
    return $w === '' && VA_KATALOG[$schluessel]['typ'] === 'auswahl' ? (string)VA_KATALOG[$schluessel]['start'] : $w;
}

function va_zahl(string $schluessel): int
{
    return (int)va($schluessel);
}

/** Liste als Array (ohne leere Zeilen). */
function va_liste(string $schluessel): array
{
    return array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', va($schluessel)))), fn($z) => $z !== ''));
}

/** Wert für das Formularfeld (Zeitpunkte in Ortszeit als Y-m-d\TH:i). */
function va_formularwert(string $schluessel, ?string $gespeichert = null): string
{
    $w = $gespeichert ?? va($schluessel);
    if (VA_KATALOG[$schluessel]['typ'] === 'zeitpunkt' && $w !== '') {
        return zeit_lokal($w, 'Y-m-d\TH:i');
    }
    if (VA_KATALOG[$schluessel]['typ'] === 'betrag') {
        return str_replace('.', ',', $w);
    }
    return $w;
}

/** Betrag in Speicherform: ganze Euro ohne Nachkommastellen („12“), sonst mit zwei („12.50“). */
function va_betrag_speicherform(string $b): string
{
    $cent = (int)round((float)$b * 100);
    return $cent % 100 === 0 ? (string)intdiv($cent, 100) : sprintf('%d.%02d', intdiv($cent, 100), $cent % 100);
}

/** Adresse des Orts (E-92): ['strasse', 'plz', 'stadt'] oder null, solange sie nicht vollständig ist. */
function va_adresse(): ?array
{
    $a = ['strasse' => va('veranstaltung_strasse'), 'plz' => va('veranstaltung_plz'), 'stadt' => va('veranstaltung_stadt')];
    return in_array('', $a, true) ? null : $a;
}

/** „Robert-Weixler-Str. 48 a, 87439 Kempten“ oder ''. */
function va_adresse_text(): string
{
    $a = va_adresse();
    return $a === null ? '' : $a['strasse'] . ', ' . $a['plz'] . ' ' . $a['stadt'];
}

/** Link „Route planen“: die Adresse in Google Maps (auf dem Handy die Karten-App), '' ohne Adresse (E-92). */
function va_route_url(): string
{
    $t = va_adresse_text();
    return $t === '' ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($t);
}

/** Teilnahmebeitrag zum Anzeigen: „kostenlos“, „12,50 €“ oder „–“ (keine Angabe). */
function va_beitrag_text(): string
{
    $b = va('veranstaltung_beitrag');
    return match (true) {
        $b === '' => '–',
        (float)$b == 0.0 => 'kostenlos',
        default => str_replace('.', ',', $b) . ' €',
    };
}

/**
 * Formulareingaben prüfen und in Speicherform bringen.
 * Gibt ['werte' => [schluessel => wert], 'fehler' => [schluessel => text]] zurück.
 */
function va_pruefen(array $eingabe): array
{
    $werte = [];
    $fehler = [];
    foreach (VA_KATALOG as $k => $d) {
        [$werte[$k], $f] = va_wert_pruefen($d, str_replace("\r", '', trim((string)($eingabe[$k] ?? ''))));
        if ($f !== null) {
            $fehler[$k] = $f;
        }
    }
    return ['werte' => $werte, 'fehler' => va_zusammenhang_pruefen($werte, $fehler)];
}

/** Einen Wert nach seinem Eintrag im Katalog prüfen: [Wert in Speicherform, Fehlertext oder null]. */
function va_wert_pruefen(array $d, string $roh): array
{
    $titel = $d['titel'];
    if ($roh === '') {
        return [$d['typ'] === 'auswahl' ? (string)$d['start'] : '', !empty($d['pflicht']) ? "„{$titel}“ darf nicht leer sein." : null];
    }
    $fehler = null;
    switch ($d['typ']) {
        case 'datum':
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $roh);
            if ($dt === false || $dt->format('Y-m-d') !== $roh) {
                $fehler = "„{$titel}“: bitte ein gültiges Datum angeben.";
            }
            break;
        case 'zeit':
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $roh) !== 1) {
                $fehler = "„{$titel}“: bitte eine Uhrzeit wie 18:00 angeben.";
            }
            break;
        case 'zeitpunkt':
            $roh = str_replace('T', ' ', $roh);
            $utc = preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $roh) === 1 ? lokal_nach_utc($roh) : null;
            if ($utc === null) {
                $fehler = "„{$titel}“: bitte Datum und Uhrzeit angeben.";
            } else {
                $roh = $utc;
            }
            break;
        case 'zahl':
            if (preg_match('/^\d{1,6}$/', $roh) !== 1 || (int)$roh < $d['min'] || (int)$roh > $d['max']) {
                $fehler = "„{$titel}“: bitte eine ganze Zahl von {$d['min']} bis {$d['max']} angeben.";
            } else {
                $roh = (string)(int)$roh;
            }
            break;
        case 'betrag':
            $b = str_replace(',', '.', $roh);
            if (preg_match('/^\d{1,6}(\.\d{1,2})?$/', $b) !== 1 || (float)$b > $d['max']) {
                $fehler = "„{$titel}“: bitte einen Betrag wie 0 oder 12,50 angeben (höchstens {$d['max']}).";
            } else {
                $roh = va_betrag_speicherform($b);
            }
            break;
        case 'text':
            $roh = preg_replace('/\s+/u', ' ', $roh) ?? '';
            if (mb_strlen($roh) > $d['max']) {
                $fehler = "„{$titel}“: höchstens {$d['max']} Zeichen.";
            }
            break;
        case 'auswahl':
            if (!isset($d['optionen'][$roh])) {
                $fehler = "„{$titel}“: bitte eine der Möglichkeiten wählen.";
            }
            break;
        case 'liste':
            $zeilen = array_values(array_filter(array_map(fn($z) => text_zeile($z), explode("\n", $roh)), fn($z) => $z !== ''));
            if (count($zeilen) > $d['max_zeilen'] || array_filter($zeilen, fn($z) => mb_strlen($z) > 60) !== []) {
                $fehler = "„{$titel}“: höchstens {$d['max_zeilen']} Zeilen mit je bis zu 60 Zeichen.";
            } elseif (count(array_unique(array_map('mb_strtolower', $zeilen))) !== count($zeilen)) {
                $fehler = "„{$titel}“: ein Eintrag steht doppelt.";
            } elseif ($zeilen === []) {
                $fehler = "„{$titel}“ braucht mindestens einen Eintrag.";
            }
            $roh = implode("\n", $zeilen);
            break;
    }
    return [$roh, $fehler];
}

/** Werte, die zueinander passen müssen (Reihenfolge von Zeiten, Adresse, Stichtage). Gibt $fehler ergänzt zurück. */
function va_zusammenhang_pruefen(array $werte, array $fehler): array
{
    if (!isset($fehler['veranstaltung_beginn']) && !isset($fehler['veranstaltung_ende']) && $werte['veranstaltung_beginn'] !== '' && $werte['veranstaltung_ende'] !== ''
        && $werte['veranstaltung_ende'] <= $werte['veranstaltung_beginn']) {
        $fehler['veranstaltung_ende'] = '„Ende“ muss nach „Beginn“ liegen.';
    }
    // Adresse (E-92): fünfstellige PLZ; Straße, PLZ und Stadt nur zusammen
    if (!isset($fehler['veranstaltung_plz']) && $werte['veranstaltung_plz'] !== '' && preg_match('/^\d{5}$/', $werte['veranstaltung_plz']) !== 1) {
        $fehler['veranstaltung_plz'] = '„PLZ“: bitte fünf Ziffern angeben.';
    }
    $adr = array_filter(['veranstaltung_strasse', 'veranstaltung_plz', 'veranstaltung_stadt'], fn($k) => $werte[$k] === '');
    if (count($adr) > 0 && count($adr) < 3) {
        foreach ($adr as $k) {
            $fehler[$k] ??= '„' . VA_KATALOG[$k]['titel'] . '“ fehlt: Straße, PLZ und Stadt zusammen ausfüllen oder alle leer lassen.';
        }
    }
    if (!isset($fehler['anmeldung_start']) && !isset($fehler['anmeldung_ende']) && $werte['anmeldung_ende'] !== '' && $werte['anmeldung_ende'] <= $werte['anmeldung_start']) {
        $fehler['anmeldung_ende'] = '„Anmeldeschluss“ muss nach „Anmeldung ab“ liegen.';
    }
    if (!isset($fehler['veranstaltung_datum']) && $werte['veranstaltung_datum'] !== '') {
        $tag = $werte['veranstaltung_datum'];
        if (!isset($fehler['anmeldung_start']) && $werte['anmeldung_start'] !== '' && zeit_lokal($werte['anmeldung_start'], 'Y-m-d') > $tag) {
            $fehler['anmeldung_start'] = '„Anmeldung ab“ liegt nach der Veranstaltung.';
        }
        foreach (['stichtag_workshop', 'stichtag_essen', 'stichtag_storno'] as $k) {
            if (!isset($fehler[$k]) && $werte[$k] !== '' && $werte[$k] > $tag) {
                $fehler[$k] = '„' . VA_KATALOG[$k]['titel'] . '“ liegt nach der Veranstaltung.';
            }
        }
    }
    return $fehler;
}

/**
 * Eine Kachel der Übersicht prüfen (E-70 (8)): die Felder der Gruppe aus
 * $eingabe, alle übrigen wie gespeichert (so greifen die Prüfungen über
 * Gruppen hinweg, z. B. Stichtag nach dem Datum). Ohne Gruppe zählen alle
 * mitgeschickten Felder. Gibt va_pruefen() zurück, 'werte' nur mit den
 * Feldern der Gruppe, dazu 'eingabe' (alle Werte fürs Formular).
 */
function va_gruppe_pruefen(array $eingabe, ?string $gruppe): array
{
    $alle = [];
    $teil = [];
    foreach (VA_KATALOG as $k => $d) {
        $mit = $gruppe === null ? array_key_exists($k, $eingabe) : $d['gruppe'] === $gruppe;
        // Zuordnung kommt als Feld je Eintrag (name[Berufsgruppe]) und wird als JSON geprüft
        $wert = $eingabe[$k] ?? '';
        $wert = is_array($wert) ? json_encode(array_map('strval', $wert), JSON_UNESCAPED_UNICODE) : (string)$wert;
        $alle[$k] = $mit ? $wert : va_formularwert($k);
        if ($mit) {
            $teil[$k] = true;
        }
    }
    $r = va_pruefen($alle);
    $r['werte'] = array_intersect_key($r['werte'], $teil);
    $r['eingabe'] = $alle;
    return $r;
}

/** Geprüfte Werte speichern; gibt die Schlüssel der geänderten Einstellungen zurück. */
function va_speichern(array $werte, ?int $durch): array
{
    $geaendert = [];
    db_transaktion(function () use ($werte, &$geaendert): void {
        foreach (VA_KATALOG as $k => $_) {
            if (!array_key_exists($k, $werte)) {
                continue;
            }
            if (!(va($k) === $werte[$k]) || einstellung($k) === null) {
                if (!(va($k) === $werte[$k])) {
                    $geaendert[] = $k;
                }
                einstellung_setzen($k, $werte[$k]);
            }
        }
    });
    if ($geaendert !== []) {
        audit_schreiben('einstellungen', 'Geändert: ' . implode(', ', $geaendert), $durch);
    }
    return $geaendert;
}

/**
 * Zusammenfassung einer Gruppe für ihre Kachel in der Übersicht (E-70 (8)):
 * Liste von [Begriff, Text]; bei „bausteine“ Text 'an' oder 'aus'.
 */
function va_zusammenfassung(string $gruppe): array
{
    $w = fn(string $k): string => va($k) !== '' ? va($k) : '–';
    $tag = fn(string $k): string => va($k) !== '' ? 'bis ' . tag_text(va($k)) : 'bis zur Veranstaltung';
    return match ($gruppe) {
        'veranstaltung' => [
            ['Name', $w('veranstaltung_name')],
            ['Kurz', va_kurz() . ' · ' . (VA_ARTEN[va('veranstaltung_art')] ?? VA_ARTEN['symposium'])],
            ['Wann', (va('veranstaltung_datum') !== '' ? tag_text(va('veranstaltung_datum')) : '–') . (va('veranstaltung_beginn') !== '' ? ' · ' . va('veranstaltung_beginn') . (va('veranstaltung_ende') !== '' ? '–' . va('veranstaltung_ende') : '') : '')],
            ['Wo', implode(' · ', array_filter([va('veranstaltung_ort'), va_adresse_text()], fn($x) => $x !== '')) ?: '–'],
            ['Beitrag', va_beitrag_text()],
            ['Plätze', va_zahl('veranstaltung_kapazitaet') > 0 ? (string)va_zahl('veranstaltung_kapazitaet') : 'ohne Grenze'],
            ['Adresse', '/' . (va_zeile()['kuerzel'] ?? '')],
        ],
        'bausteine' => [['Essen', va_an('mit_essen') ? 'an' : 'aus'], ['Fortbildungspunkte', va_an('mit_cme') ? 'an' : 'aus'], ['Bescheinigung', va_an('mit_zertifikat') ? 'an' : 'aus']],
        'anmeldung' => [
            ['Ab', va('anmeldung_start') !== '' ? datum_zeit_text(va('anmeldung_start')) : '–'],
            ['Bis', va('anmeldung_ende') !== '' ? datum_zeit_text(va('anmeldung_ende')) : 'Beginn der Veranstaltung'],
            ['Workshops', (VA_KATALOG['workshop_pflicht']['optionen'][va('workshop_pflicht')] ?? 'freiwillig') . ' · ' . (va_zahl('workshop_limit') > 0 ? 'höchstens ' . va_zahl('workshop_limit') : 'ohne Grenze')],
            ['Bestätigung', va_zahl('anmeldung_bestaetigung_h') . ' Stunden'],
        ],
        'nachruecken' => [['Annahme', va_zahl('nachrueck_frist_h') . ' Stunden für ein Angebot'], ['Automatisch', 'bis ' . va_zahl('nachrueck_grenze_tage') . ' Tage vorher']],
        'stichtage' => [['Workshops', $tag('stichtag_workshop')], ['Essen', $tag('stichtag_essen')], ['Storno', $tag('stichtag_storno')]],
        'cme' => [
            ['Anzeige', va('cme_anzeige') !== '' ? va('cme_anzeige') : '– (nicht in den Eckdaten)'],
            ['Punkte', va('cme_punkte') !== '' ? va('cme_punkte') . (va('cme_kategorie') !== '' ? ' · Kategorie ' . va('cme_kategorie') : '') : '–'],
            ['Kammer', $w('cme_kammer')],
            ['VNR', $w('cme_veranstaltungsnummer')],
        ],
        'zertifikat' => [['Unterschrift', implode(', ', array_filter([va('zertifikat_leitung'), va('zertifikat_leitung_rolle')], fn($x) => $x !== '')) ?: '–']],
        'reihe' => [['Reihe', ($r = va_reihe_von(va_id())) !== null ? $r['name'] : 'einzeln'], ['Zielgruppe', VA_ZIELGRUPPEN[va('zielgruppe')] ?? VA_ZIELGRUPPEN['beide']]],
        'listen' => [['Berufsgruppen', implode(' · ', va_liste('berufsgruppen'))]],
        default => [],
    };
}

/** Eckdaten für die Startseite: Liste von [Titel, Text] bzw. [Titel, Text, Link] (Ort mit „Route planen“, E-92). */
function va_eckdaten(): array
{
    $eck = [];
    if (va('veranstaltung_datum') !== '') {
        $eck[] = ['Datum', tag_text(va('veranstaltung_datum'))];
    }
    $von = va('veranstaltung_beginn');
    $bis = va('veranstaltung_ende');
    if ($von !== '') {
        $eck[] = ['Zeit', $von . ($bis !== '' ? '–' . $bis : '')];
    }
    $ort = va('veranstaltung_ort') !== '' ? va('veranstaltung_ort') : va_adresse_text();
    if ($ort !== '') {
        $eck[] = va_route_url() !== '' ? ['Ort', $ort, va_route_url()] : ['Ort', $ort];
    }
    if (va('cme_anzeige') !== '') {
        $eck[] = ['Fortbildungspunkte', va('cme_anzeige')];
    }
    $kap = va_zahl('veranstaltung_kapazitaet');
    if ($kap > 0 && !va_abgeschlossen()) {
        // Belegt: feste Plätze und offene Angebote, auch unbestätigte Anmeldungen (E-40, E-46); Wartende gehen vor (E-98 (1))
        $eck[] = ['Freie Plätze', anm_frei_selbst(0) . ' von ' . $kap];
    }
    if (anm_zeitraum() === 'offen') {
        $eck[] = ['Anmelden bis', datum_text(anm_schluss_utc())];
    }
    return $eck;
}

/**
 * Datumskasten (E-102): Tag groß, Wochentag und Zeit, Ort mit Route; darunter
 * $unten (fertiges HTML, z. B. Eckdaten oder Fristen). '' ohne Datum und Ort.
 */
function va_datum_kasten_html(string $unten = '', bool $route = true): string
{
    $eck = array_column(va_eckdaten(), null, 0);
    $tag = va('veranstaltung_datum');
    $h = '';
    if ($tag !== '') {
        $h .= '<p class="datum"><time datetime="' . e($tag) . '" title="' . e(tag_text($tag)) . '">' . e(substr($tag, 8, 2) . '.' . substr($tag, 5, 2) . '.') . '</time></p>';
    }
    $wann = implode(', ', array_filter([$tag !== '' ? tag_lang($tag) : '', isset($eck['Zeit']) ? $eck['Zeit'][1] . ' Uhr' : '']));
    if ($wann !== '') {
        $h .= '<p class="wann">' . e($wann) . '</p>';
    }
    if (isset($eck['Ort'])) {
        $h .= '<p>' . e($eck['Ort'][1]) . ($route && isset($eck['Ort'][2]) ? ' · <a href="' . e($eck['Ort'][2]) . '" target="_blank" rel="noopener">Route planen</a>' : '') . '</p>';
    }
    return $h . $unten === '' ? '' : '<div class="datum-kasten">' . $h . $unten . '</div>';
}

/** Zeilen unter dem Datumskasten: [[Bezeichnung, Text], …] mit Linien dazwischen (Fristen auf Anmelden und Meine Anmeldung). */
function va_datum_liste_html(array $zeilen): string
{
    return $zeilen === [] ? '' : '<dl class="datum-liste">' . implode('', array_map(fn($z) => '<div><dt>' . e($z[0]) . '</dt><dd>' . e($z[1]) . '</dd></div>', $zeilen)) . '</dl>';
}

/** Bestätigte Anmeldungen je Veranstaltung in einer Abfrage: [id => anzahl] (Review V-14, statt einer Abfrage je Zeile). */
function va_bestaetigte_zahlen(): array
{
    $n = [];
    foreach (db_zeilen("SELECT veranstaltung_id, COUNT(*) AS n FROM anmeldung WHERE status = 'bestaetigt' GROUP BY veranstaltung_id") as $z) {
        $n[(int)$z['veranstaltung_id']] = (int)$z['n'];
    }
    return $n;
}

/** Ob die Anmeldung einen Starttermin hat, der noch in der Zukunft liegt. */
function va_anmeldung_vor_start(?int $jetzt = null): bool
{
    $ab = va('anmeldung_start');
    return $ab !== '' && db_ts($ab) > ($jetzt ?? time());
}

/** Name der Veranstaltung als Absender (E-67): voller Name, sonst Kurzname. */
function va_absender_name(): string
{
    return va('veranstaltung_name') !== '' ? va('veranstaltung_name') : va_kurz();
}
