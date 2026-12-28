<?php
declare(strict_types=1);

/*
 * Veranstaltungsreihen (AP-19, E-71).
 *
 * Dachmarke (Allgäu Akut, Einstellung reihe_name) → Reihe (z. B. Wintersymposium
 * über alle Jahre) → Veranstaltung (eine Ausgabe). Jede Reihe hat ihre
 * Newsletter-Liste (art 'reihe'), angelegt und benannt mit der Reihe; eine
 * Veranstaltung gehört zu einer Reihe oder ist einzeln.
 */

/** Alle Reihen (nach Name) mit Zahl der Veranstaltungen und bestätigten Abonnierenden. */
function va_reihen(): array
{
    $z = db_zeilen("SELECT r.*, (SELECT COUNT(*) FROM veranstaltung v WHERE v.reihe_id = r.id) AS veranstaltungen,
        (SELECT COUNT(*) FROM newsletter_abo a WHERE a.liste_id = r.liste_id AND a.status = 'bestaetigt') AS abonnierende
        FROM reihe r ORDER BY r.name, r.id");
    foreach ($z as &$r) {
        $r['id'] = (int)$r['id'];
        $r['liste_id'] = $r['liste_id'] === null ? null : (int)$r['liste_id'];
        $r['veranstaltungen'] = (int)$r['veranstaltungen'];
        $r['abonnierende'] = (int)$r['abonnierende'];
    }
    return $z;
}

function va_reihe(int $id): ?array
{
    foreach (va_reihen() as $r) {
        if ($r['id'] === $id) {
            return $r;
        }
    }
    return null;
}

/** Reihe einer Veranstaltung oder null (einzeln). */
function va_reihe_von(int $vaId): ?array
{
    $id = db_wert('SELECT reihe_id FROM veranstaltung WHERE id = ?', [$vaId]);
    return $id === null ? null : va_reihe((int)$id);
}

/** Reihe zu einer Newsletter-Liste oder null. */
function va_reihe_zur_liste(int $listeId): ?array
{
    foreach (va_reihen() as $r) {
        if ($r['liste_id'] === $listeId) {
            return $r;
        }
    }
    return null;
}

/** Eingaben einer Reihe prüfen: ['werte' => …, 'fehler' => […]]. */
function va_reihe_pruefen(array $e, ?int $id = null): array
{
    $t = fn(string $k, int $max) => mb_substr(text_zeile((string)($e[$k] ?? '')), 0, $max);
    $w = ['name' => $t('name', 80), 'kurz' => $t('kurz', 40), 'beschreibung' => html_bereinigen(mb_substr((string)($e['beschreibung'] ?? ''), 0, 900), 'inline')];
    $f = [];
    if ($w['name'] === '') {
        $f['name'] = 'Bitte einen Namen angeben.';
    } elseif (array_filter(va_reihen(), fn($r) => $r['id'] !== $id && mb_strtolower($r['name']) === mb_strtolower($w['name'])) !== []) {
        $f['name'] = 'Eine Reihe mit diesem Namen gibt es schon.';
    }
    if ($w['kurz'] === '') {
        $f['kurz'] = 'Bitte einen Kurznamen angeben.';
    }
    if (mb_strlen(editor_text($w['beschreibung'])) > 300) {
        $f['beschreibung'] = 'Höchstens 300 Zeichen.';
    }
    return ['werte' => $w, 'fehler' => $f];
}

/**
 * Reihe anlegen oder ändern. Neu: mit eigener Newsletter-Liste (öffentlich
 * wählbar, Name der Reihe). Umbenennen zieht Name und Beschreibung der Liste mit.
 */
function va_reihe_speichern(?int $id, array $w, ?int $durch): int
{
    db_transaktion(function () use (&$id, $w, $durch): void {
        if ($id === null) {
            $liste = nl_liste_speichern(null, ['name' => $w['name'], 'art' => 'reihe', 'beschreibung' => $w['beschreibung'], 'absender_name' => '', 'sichtbar' => 1], $durch);
            db_ausfuehren('INSERT INTO reihe (name, kurz, beschreibung, liste_id, erstellt_am) VALUES (?, ?, ?, ?, ?)', [$w['name'], $w['kurz'], $w['beschreibung'], $liste, db_jetzt()]);
            $id = (int)db()->lastInsertId();
            return;
        }
        db_ausfuehren('UPDATE reihe SET name = ?, kurz = ?, beschreibung = ? WHERE id = ?', [$w['name'], $w['kurz'], $w['beschreibung'], $id]);
        $lid = db_wert('SELECT liste_id FROM reihe WHERE id = ?', [$id]);
        if ($lid !== null) {
            db_ausfuehren('UPDATE newsletter_liste SET name = ?, beschreibung = ? WHERE id = ?', [$w['name'], $w['beschreibung'], (int)$lid]);
        }
    });
    audit_schreiben('einstellungen', audit_text('reihe', (int)$id, 'gespeichert (' . $w['name'] . ')'), $durch, ['reihe' => (int)$id], 0);
    return (int)$id;
}

/**
 * Reihe löschen (O-51): nur ohne Veranstaltungen; ihre Liste samt
 * Abonnierenden geht mit, vorher eine Sicherung. Gibt null oder den Fehler zurück.
 */
function va_reihe_loeschen(int $id, ?int $durch): ?string
{
    $r = va_reihe($id);
    if ($r === null) {
        return 'Diese Reihe gibt es nicht.';
    }
    if ($r['veranstaltungen'] > 0) {
        return 'Zur Reihe „' . $r['name'] . '“ gehören noch ' . $r['veranstaltungen'] . ' Veranstaltung(en). Erst zuordnen oder löschen.';
    }
    try {
        sicherung_anlegen('vor dem Löschen der Reihe ' . $r['name'], $durch);
    } catch (SicherungFehler $ex) {
        return 'Nicht gelöscht. ' . $ex->getMessage();
    }
    db_transaktion(function () use ($r): void {
        db_ausfuehren('DELETE FROM reihe WHERE id = ?', [$r['id']]); // Rechte per Fremdschlüssel
        if ($r['liste_id'] !== null) {
            db_ausfuehren('DELETE FROM newsletter_liste WHERE id = ?', [$r['liste_id']]); // Abos per Fremdschlüssel
            db_ausfuehren('DELETE p FROM newsletter_person p LEFT JOIN newsletter_abo a ON a.person_id = p.id WHERE a.person_id IS NULL');
        }
    });
    audit_schreiben('einstellungen', audit_text('reihe', $r['id'], 'gelöscht (' . $r['name'] . ', ' . $r['abonnierende'] . ' Abonnierende)'), $durch, ['reihe' => $r['id']], 0);
    return null;
}

/** Reihe einer Veranstaltung setzen (null = einzeln). */
function va_reihe_setzen(int $vaId, ?int $reiheId, ?int $durch): void
{
    if ($reiheId !== null && va_reihe($reiheId) === null) {
        throw new InvalidArgumentException('Unbekannte Reihe: ' . $reiheId);
    }
    $alt = db_wert('SELECT reihe_id FROM veranstaltung WHERE id = ?', [$vaId]);
    if (($alt === null ? null : (int)$alt) === $reiheId) {
        return;
    }
    db_ausfuehren('UPDATE veranstaltung SET reihe_id = ? WHERE id = ?', [$reiheId, $vaId]);
    va_stand_weg();
    audit_schreiben('einstellungen', audit_text('veranstaltung', $vaId, 'Reihe: ' . ($reiheId === null ? 'einzeln' : va_reihe($reiheId)['name'])), $durch, ['veranstaltung' => $vaId]);
}
