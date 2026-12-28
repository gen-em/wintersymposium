<?php
declare(strict_types=1);

/*
 * Rechte der Team-Konten je Veranstaltung (AP-12, E-60).
 *
 * Betreiber sehen und bearbeiten alles. Admins sind für alle Veranstaltungen
 * (auch künftige) oder nur für ausgewählte freigeschaltet und sehen nur diese:
 * Seiten, Personen, Exporte, Mailings und Protokoll. Neue Veranstaltungen
 * legen nur Betreiber an.
 */

/** IDs der Veranstaltungen, die dieses Team-Konto sehen darf; null = alle. */
function va_erlaubte_ids(array $konto): ?array
{
    if (($konto['rolle'] ?? '') === 'betreiber') {
        return null;
    }
    $k = db_zeile('SELECT alle_veranstaltungen FROM konto WHERE id = ?', [(int)$konto['id']]);
    if ($k === null || (int)$k['alle_veranstaltungen'] === 1) {
        return null;
    }
    $ids = db_ids('SELECT veranstaltung_id FROM konto_veranstaltung WHERE konto_id = ?', [(int)$konto['id']]);
    // Eine freigeschaltete Reihe umfasst alle ihre Veranstaltungen, auch künftige (E-71 (3))
    $ids = array_merge($ids, db_ids('SELECT v.id FROM veranstaltung v JOIN konto_reihe kr ON kr.reihe_id = v.reihe_id WHERE kr.konto_id = ?', [(int)$konto['id']]));
    return array_values(array_unique($ids));
}

/** Einzeln freigeschaltete Veranstaltungen (ohne die über Reihen) für das Formular unter Team-Konten. */
function va_rechte_direkt(int $kontoId): array
{
    return db_ids('SELECT veranstaltung_id FROM konto_veranstaltung WHERE konto_id = ?', [$kontoId]);
}

/** Reihen, für die ein Team-Konto freigeschaltet ist; null = alle (BetreiberIn oder „alle Veranstaltungen“). */
function va_erlaubte_reihen(array $konto): ?array
{
    if (($konto['rolle'] ?? '') === 'betreiber') {
        return null;
    }
    $k = db_zeile('SELECT alle_veranstaltungen FROM konto WHERE id = ?', [(int)$konto['id']]);
    if ($k === null || (int)$k['alle_veranstaltungen'] === 1) {
        return null;
    }
    return db_ids('SELECT reihe_id FROM konto_reihe WHERE konto_id = ?', [(int)$konto['id']]);
}

/** Darf dieses Team-Konto die Veranstaltung sehen und bearbeiten? */
function va_darf(array $konto, int $vaId): bool
{
    $ids = va_erlaubte_ids($konto);
    return $ids === null || in_array($vaId, $ids, true);
}

/** Veranstaltungen, die dieses Team-Konto sieht (neueste zuerst). */
function va_alle_fuer(array $konto): array
{
    $ids = va_erlaubte_ids($konto);
    return $ids === null ? va_alle() : array_values(array_filter(va_alle(), fn($v) => in_array($v['id'], $ids, true)));
}

/** SQL-Bedingung „Veranstaltung erlaubt“ für eine Spalte (mit Parametern). */
function va_sql_erlaubt(array $konto, string $spalte): array
{
    $ids = va_erlaubte_ids($konto);
    if ($ids === null) {
        return ['1 = 1', []];
    }
    if ($ids === []) {
        return ['1 = 0', []];
    }
    return [$spalte . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids];
}

/** Rechte eines Admins setzen: alle (auch künftige) oder die Auswahl aus Reihen und Veranstaltungen (kombinierbar, E-71 (3)). */
function va_rechte_setzen(int $kontoId, bool $alle, array $ids, ?int $durch, array $reihen = []): void
{
    $gueltig = array_column(va_alle(), 'id');
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn($i) => in_array($i, $gueltig, true))));
    $rGueltig = array_column(va_reihen(), 'id');
    $reihen = array_values(array_unique(array_filter(array_map('intval', $reihen), fn($i) => in_array($i, $rGueltig, true))));
    db_transaktion(function () use ($kontoId, $alle, $ids, $reihen): void {
        db_ausfuehren('UPDATE konto SET alle_veranstaltungen = ? WHERE id = ?', [$alle ? 1 : 0, $kontoId]);
        db_ausfuehren('DELETE FROM konto_veranstaltung WHERE konto_id = ?', [$kontoId]);
        foreach ($alle ? [] : $ids as $id) {
            db_ausfuehren('INSERT INTO konto_veranstaltung (konto_id, veranstaltung_id) VALUES (?, ?)', [$kontoId, $id]);
        }
        db_ausfuehren('DELETE FROM konto_reihe WHERE konto_id = ?', [$kontoId]);
        foreach ($alle ? [] : $reihen as $rid) {
            db_ausfuehren('INSERT INTO konto_reihe (konto_id, reihe_id) VALUES (?, ?)', [$kontoId, $rid]);
        }
    });
    $namen = $alle ? 'alle, auch künftige' : (implode(', ', array_merge(array_map(fn($i) => 'Reihe ' . (va_reihe($i)['name'] ?? $i), $reihen), array_map(fn($i) => va_zeile($i)['kuerzel'] ?? (string)$i, $ids))) ?: 'keine');
    audit_schreiben('konto', audit_text('konto', $kontoId, 'Veranstaltungen: ' . $namen), $durch, ['konto' => $kontoId]);
}

/**
 * Auswahl für das Feld „Darf diese Veranstaltungen bearbeiten“ (Anlegen und Bearbeiten unter
 * Team-Konten): alle Reihen, auch ohne laufende Veranstaltung (eine Reihe schließt künftige und
 * ihren Newsletter ein), darunter ihre Veranstaltungen; dazu die Veranstaltungen ohne Reihe.
 * Abgeschlossene Veranstaltungen fehlen (Admin 2026-12-02).
 * Liefert ['reihen' => [['id', 'name', 'va' => [...]], …], 'ohne' => [...]].
 */
function va_rechte_auswahl(): array
{
    $offen = array_values(array_filter(va_alle(), fn($v) => $v['status'] !== 'abgeschlossen'));
    $reihen = [];
    foreach (va_reihen() as $r) {
        $reihen[] = ['id' => $r['id'], 'name' => $r['name'], 'va' => array_values(array_filter($offen, fn($v) => (int)($v['reihe_id'] ?? 0) === $r['id']))];
    }
    $mitReihe = array_column($reihen, 'id');
    return ['reihen' => $reihen, 'ohne' => array_values(array_filter($offen, fn($v) => !in_array((int)($v['reihe_id'] ?? 0), $mitReihe, true)))];
}

/**
 * Eingabe des Felds „Darf diese Veranstaltungen bearbeiten“ prüfen (K-a). Pflicht ist die Wahl
 * „Alle“ oder mindestens eine Reihe oder Veranstaltung (nichts vorgewählt, Admin 2026-12-02).
 * Veranstaltungen einer gewählten Reihe fallen als Einzelrecht weg (die Reihe schließt sie ein).
 * Mit $kontoId bleiben Einzelrechte an abgeschlossenen Veranstaltungen erhalten: Sie stehen nicht
 * in der Liste und gingen sonst beim Speichern verloren.
 * Liefert ['werte' => ['alle' => bool, 'va' => int[], 'reihen' => int[]], 'fehler' => ['umfang' => text]].
 */
function va_rechte_pruefen(array $eingabe, ?int $kontoId = null): array
{
    $umfang = (string)($eingabe['umfang'] ?? '');
    $reihen = array_values(array_unique(array_map('intval', (array)($eingabe['reihe'] ?? []))));
    $ids = array_values(array_unique(array_map('intval', (array)($eingabe['va'] ?? []))));
    $alle = $umfang === 'alle';
    if ($alle) {
        return ['werte' => ['alle' => true, 'va' => [], 'reihen' => []], 'fehler' => []];
    }
    $gueltigR = array_column(va_reihen(), 'id');
    $reihen = array_values(array_filter($reihen, fn($i) => in_array($i, $gueltigR, true)));
    $vaReihe = [];
    foreach (va_alle() as $v) {
        $vaReihe[$v['id']] = ['reihe' => (int)($v['reihe_id'] ?? 0), 'status' => $v['status']];
    }
    $ids = array_values(array_filter($ids, fn($i) => isset($vaReihe[$i]) && !in_array($vaReihe[$i]['reihe'], $reihen, true)));
    if ($umfang !== 'auswahl' || ($ids === [] && $reihen === [])) {
        return ['werte' => ['alle' => false, 'va' => $ids, 'reihen' => $reihen], 'fehler' => ['umfang' => 'Bitte „Alle“ oder mindestens eine Reihe oder Veranstaltung wählen.']];
    }
    foreach ($kontoId !== null ? va_rechte_direkt($kontoId) : [] as $i) {
        if (($vaReihe[$i]['status'] ?? '') === 'abgeschlossen' && !in_array($vaReihe[$i]['reihe'], $reihen, true) && !in_array($i, $ids, true)) {
            $ids[] = $i;
        }
    }
    return ['werte' => ['alle' => false, 'va' => $ids, 'reihen' => $reihen], 'fehler' => []];
}

/** Einzelrechte eines Kontos an abgeschlossenen Veranstaltungen (nicht in der Auswahl, bleiben beim Speichern erhalten). */
function va_rechte_abgeschlossen(int $kontoId): array
{
    $direkt = va_rechte_direkt($kontoId);
    return array_values(array_filter(va_alle(), fn($v) => $v['status'] === 'abgeschlossen' && in_array($v['id'], $direkt, true)));
}

/** Kurzbeschreibung der Rechte für Listen („alle“, „Kürzel, Kürzel“, „keine“). */
function va_rechte_text(array $konto): string
{
    if ($konto['rolle'] === 'betreiber') {
        return 'alle (BetreiberIn)';
    }
    $ids = va_erlaubte_ids($konto);
    if ($ids === null) {
        return 'alle, auch künftige';
    }
    $reihen = va_erlaubte_reihen($konto) ?? [];
    $namen = array_map(fn($r) => 'Reihe ' . $r['name'], array_filter(va_reihen(), fn($r) => in_array($r['id'], $reihen, true)));
    foreach (va_alle() as $v) {
        if (in_array($v['id'], $ids, true) && !in_array((int)($v['reihe_id'] ?? 0), $reihen, true)) {
            $namen[] = $v['kurz'] . ' (' . $v['kuerzel'] . ')';
        }
    }
    return $namen === [] ? 'keine' : implode(', ', $namen);
}

/** Für „Mein Konto“: wofür ein Team-Konto zuständig ist, als Liste (AP-12, E-60). */
function va_rechte_liste(array $konto): array
{
    if ($konto['rolle'] === 'betreiber') {
        return ['alle Veranstaltungen', 'System (Veranstaltungen, Team-Konten, Newsletter, Texte)'];
    }
    $ids = va_erlaubte_ids($konto);
    if ($ids === null) {
        return ['alle Veranstaltungen, auch künftige'];
    }
    $reihen = va_erlaubte_reihen($konto) ?? [];
    $namen = array_values(array_map(fn($r) => 'Reihe ' . $r['name'] . ' (alle Veranstaltungen, auch künftige; ihr Newsletter)', array_filter(va_reihen(), fn($r) => in_array($r['id'], $reihen, true))));
    foreach (va_alle() as $v) {
        if (in_array($v['id'], $ids, true) && !in_array((int)($v['reihe_id'] ?? 0), $reihen, true)) {
            $namen[] = $v['name'] . ($v['datum'] !== '' ? ' (' . tag_text($v['datum']) . ')' : '');
        }
    }
    return $namen === [] ? ['noch keine – eine BetreiberIn schaltet dich frei'] : $namen;
}
