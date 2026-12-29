<?php
declare(strict_types=1);

/* Testbereich: weniger Datenbankabfragen (AP-30 Unterpunkt 30f, C-3 bis C-5): Gemerktes ist nach jedem Schreiben frisch, gesammelte Zahlen gleichen den einzelnen. */

/** Wie viele Abfragen $fn stellt (Zähler dieser Verbindung). */
function test_abfragen_zahl(callable $fn): int
{
    $stand = fn(): int => (int)db()->query("SHOW SESSION STATUS LIKE 'Com_stmt_execute'")->fetch()['Value'];
    $vorher = $stand();
    $fn();
    return $stand() - $vorher - 1; // ohne die Frage nach dem Zähler
}

/** Schreiben an va_stand_weg() vorbei, wie es eine andere Anfrage täte. */
function test_abfragen_kapazitaet(string $wert): void
{
    db_ausfuehren("INSERT INTO va_einstellung (veranstaltung_id, schluessel, wert, geaendert_am) VALUES (?, 'veranstaltung_kapazitaet', ?, ?) ON DUPLICATE KEY UPDATE wert = VALUES(wert)", [va_id(), $wert, db_jetzt()]);
}

function test_abfragen(): void
{
    abschnitt('Veranstaltung und Einstellungen einmal je Anfrage (AP-30, C-3)');
    ['betreiber' => $ich, 'bd' => $bd] = test_frisch(['warteliste' => true]);
    $va = va_id();
    va_zwischenspeicher_leeren();
    va('veranstaltung_name');
    pruefe(test_abfragen_zahl(function (): void {
        foreach (array_keys(VA_KATALOG) as $k) {
            va($k);
        }
        va_zeile();
        va_icon_name();
        va_abgeschlossen();
    }) === 0, 'alle Einstellungen, Zeile und Icon ohne weitere Abfrage');

    va_kurz();
    einstellung_setzen('veranstaltung_kurz', 'Kurz neu');
    pruefe(va_kurz() === 'Kurz neu', 'einstellung_setzen(): neuer Wert gilt sofort');
    va_kuerzel_setzen($va, 'neues-kuerzel', $ich);
    pruefe(va_zeile()['kuerzel'] === 'neues-kuerzel', 'va_kuerzel_setzen()');
    $neu = va_anlegen('zweite-va', 'Zweite', $va, $ich)['id'];
    pruefe(va_von($neu, 'veranstaltung_name') === 'Zweite' && va_zeile($neu)['status'] === 'entwurf', 'va_anlegen(): die neue ist gleich da');
    va_icon_setzen('va-0123456789abcdef');
    pruefe(va_icon_name() === 'va-0123456789abcdef', 'va_icon_setzen()');
    va_icon_entfernen($ich);
    pruefe(va_icon_name() === null, 'va_icon_entfernen()');
    $alt = va_zeile($neu)['reihe_id'];
    va_reihe_setzen($neu, null, $ich);
    pruefe($alt !== null && va_zeile($neu)['reihe_id'] === null, 'va_reihe_setzen()');
    va_abschliessen($va, $ich);
    pruefe(va_abgeschlossen($va), 'va_abschliessen()');
    va_aktuell_machen($neu, $ich);
    pruefe(va_zeile($neu)['status'] === 'aktuell' && va_aktuell_id() === $neu, 'va_aktuell_machen()');
    pruefe(va_loeschen($va, $ich, 'neues-kuerzel') === null && va_zeile($va) === null, 'va_loeschen()');

    test_frisch(['warteliste' => true]);
    $vorher = va_kurz();
    try {
        db_transaktion(function (): void {
            einstellung_setzen('veranstaltung_kurz', 'verworfen');
            va_kurz();
            throw new RuntimeException('zurück');
        });
    } catch (RuntimeException) {
    }
    pruefe(va_kurz() === $vorher, 'nach einer zurückgerollten Transaktion gilt wieder der alte Wert');

    va_zahl('veranstaltung_kapazitaet');
    test_abfragen_kapazitaet('7');
    pruefe(anm_sperre(fn(): ?int => anm_kapazitaet(0)) === 7, 'unter der Platzsperre zählt die Kapazität, die inzwischen jemand anderes gesetzt hat');

    inhalt('start_unter');
    pruefe(test_abfragen_zahl(fn() => array_map(inhalt(...), array_keys(START_TEXTE))) === 0, 'Texte der Startseite: eine Abfrage für alle');
    inhalt_setzen('start_unter', 'Neuer Untertitel');
    pruefe(inhalt('start_unter') === 'Neuer Untertitel', 'inhalt_setzen(): neuer Text gilt sofort');

    abschnitt('Gesammelte Zahlen gleichen den einzelnen (AP-30, C-4, C-5)');
    ['bd' => $bd] = test_frisch(['warteliste' => true]);
    beispieldaten_akzente();
    $gleich = true;
    $warten = 0;
    foreach (team_termine() as $t) {
        $gleich = $gleich && $t['belegt'] === anm_belegt($t['id']) && $t['warte'] === anm_wartend($t['id'])
            && $t['angebote'] === db_zahl("SELECT COUNT(*) FROM platz WHERE veranstaltung_id = ? AND termin_id = ? AND status = 'angebot'", [va_id(), $t['id']]);
        $warten += $t['warte'];
    }
    pruefe($gleich && $warten > 0, 'team_termine(): belegt, Warteliste und Angebote wie einzeln gezählt');
    $zahlen = anm_termin_zahlen();
    $gleich = true;
    $vorgehend = 0;
    foreach (anm_workshops() as $w) {
        foreach ($w['termine'] as $t) {
            $z = $zahlen[(int)$t['id']] ?? ['belegt' => 0, 'warte_bereit' => 0];
            $gleich = $gleich && max(0, (int)$t['plaetze'] - $z['belegt'] - $z['warte_bereit']) === anm_frei_selbst((int)$t['id']);
            $vorgehend += $z['warte_bereit'];
        }
    }
    pruefe($gleich && $vorgehend > 0, 'Programmanzeige: freie Plätze wie anm_frei_selbst(), Wartende gehen vor');

    abschnitt('Veröffentlichtes Programm einmal je Anfrage (AP-30, C-4)');
    va_stand_weg();
    programm_veroeffentlicht();
    pruefe(test_abfragen_zahl(fn() => programm_veroeffentlicht()) === 0, 'zweites Lesen ohne Abfrage');
    $anzahl = count(programm_veroeffentlicht()['punkte']);
    db_ausfuehren("UPDATE programmpunkt SET titel = 'Neuer Titel' WHERE typ = 'vortrag' AND veranstaltung_id = ?", [va_id()]);
    pruefe(programm_veroeffentlichen($ich) === [] && in_array('Neuer Titel', array_column(programm_veroeffentlicht()['punkte'], 'titel'), true) && count(programm_veroeffentlicht()['punkte']) === $anzahl, 'nach dem Veröffentlichen gilt sofort der neue Stand');
    db_ausfuehren("UPDATE programm_stand SET daten = '[]' WHERE id = ?", [va_id()]); // wie eine andere Anfrage
    pruefe(anm_sperre(fn() => programm_veroeffentlicht()['punkte']) === [], 'unter der Platzsperre frisch gelesen');
    programm_veroeffentlichen($ich);

    $alle = anm_plaetze_alle();
    $gleich = true;
    foreach (db_zeilen('SELECT id FROM anmeldung WHERE veranstaltung_id = ?', [va_id()]) as $a) {
        $einzeln = array_map(anm_platz_zeile(...), anm_plaetze((int)$a['id']));
        $gleich = $gleich && array_map(anm_platz_zeile(...), $alle[(int)$a['id']] ?? []) === $einzeln;
    }
    pruefe($gleich, 'anm_plaetze_alle(): Reihenfolge und Platz auf der Warteliste wie anm_plaetze()');
    db_ausfuehren('UPDATE platz SET nicht_erschienen = 1 WHERE anmeldung_id = ? AND termin_id = 0', [$bd['anmeldungen']['lea']]);
    $da = tn_anwesende();
    $einzeln = array_filter(array_map('intval', array_column(db_zeilen('SELECT id FROM anmeldung WHERE veranstaltung_id = ?', [va_id()]), 'id')), tn_anwesend(...));
    pruefe($da !== [] && !isset($da[$bd['anmeldungen']['lea']]) && array_diff($einzeln, $da) === [] && count($da) === count($einzeln), 'tn_anwesende() wie tn_anwesend() je Person');

    $bg = 'Pflege/MFA';
    $d = stat_daten($bg);
    $einzeln = fn(string $wo): int => db_zahl("SELECT COUNT(*) FROM anmeldung a LEFT JOIN platz s ON s.anmeldung_id = a.id AND s.termin_id = 0 WHERE a.veranstaltung_id = ? AND a.berufsgruppe = ? AND $wo", [va_id(), $bg]);
    pruefe($d['bestaetigt'] === $einzeln("a.status = 'bestaetigt'") && $d['angemeldet'] === $einzeln("a.status = 'bestaetigt' AND s.status = 'fest'") && $d['warteliste'] === $einzeln("a.status = 'bestaetigt' AND s.status <> 'fest'") && $d['bestaetigt'] > 0, 'Statistik mit Filter: Kennzahlen wie einzeln gezählt');
    pruefe(stat_daten()['berufsgruppen'] === $d['berufsgruppen'] && $d['berufsgruppen'][$bg] === $d['bestaetigt'] && array_sum($d['berufsgruppen']) > $d['bestaetigt'], 'Berufsgruppen zählen immer über alle');

    $zaehlen = fn(): array => array_map(function (string $art) use ($bg): int {
        va_stand_weg(); // wie eine neue Anfrage
        return test_abfragen_zahl(fn() => export_erzeugen($art, $bg));
    }, ['teilnehmende', 'essen', 'cme', 'termine', 'wartelisten']);
    $wenig = $zaehlen();
    foreach (['Uwe', 'Ute', 'Udo'] as $vor) {
        beispieldaten_person($vor);
    }
    pruefe($zaehlen() === $wenig, 'Exporte: gleich viele Abfragen mit drei Anmeldungen mehr (' . implode(', ', $wenig) . ')');
}
