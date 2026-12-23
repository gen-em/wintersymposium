<?php
declare(strict_types=1);

/*
 * Für tools/browser/bildvergleich.js: schreibt alle Mails (HTML und Text), PDFs
 * und Excel-Listen einer Codefassung in einen Ordner. Die Fassung bestimmt der
 * erste Parameter (Wurzel des Repos bzw. Worktrees), die Datenbank WS_CONFIG.
 *
 *   php tools/browser/vergleich_dateien.php <wurzel> <ordner>
 */

[$wurzel, $ordner] = [rtrim($argv[1] ?? '', '/'), rtrim($argv[2] ?? '', '/')];
if ($wurzel === '' || $ordner === '') {
    fwrite(STDERR, "Aufruf: php tools/browser/vergleich_dateien.php <wurzel> <ordner>\n");
    exit(2);
}
require $wurzel . '/server/bootstrap.php';
restore_exception_handler();
$schreiben = fn(string $name, string $inhalt) => file_put_contents("$ordner/$name", $inhalt);

// Mails: jede Vorlage im Rahmen, mit Übersicht aller Status, Link und Code
$text = "Hallo Lea,\n\ndein Text mit https://example.org/x im Satz.\n\n" . anm_uebersicht_text((int)db_wert('SELECT MIN(anmeldung_id) FROM platz'))
    . "\n\nhttps://example.org/link?t=abc\n\n123456" . mail_gruss();
foreach (array_keys(MAIL_VORLAGE_KOPF) as $v) {
    $schreiben("mail-$v.html", mail_html_aus_text($v, "Betreff $v", $text));
}
$schreiben('mail-schilder.html', mail_html_schild('bestätigt') . mail_html_schild('Warteliste (Platz 2)') . mail_html_schild('Platzangebot – bis morgen') . mail_html_schild('storniert'));
// Mailings und Newsletter aus dem Beispieldatensatz
foreach (db_zeilen('SELECT * FROM rundmail ORDER BY id') as $rm) {
    $m = rm_vorschau($rm, (array)db_zeile('SELECT * FROM konto ORDER BY id LIMIT 1'));
    $schreiben('mailing-' . $rm['id'] . '.html', $m['html']);
    $schreiben('mailing-' . $rm['id'] . '.txt', (string)($m['text'] ?? ''));
}
// PDF und Excel
$schreiben('zertifikat.pdf', zertifikat_pdf(zertifikat_beispiel()));
$schreiben('unterschriften.pdf', unterschriftenliste_pdf(false, 'name'));
foreach (['teilnehmende', 'termine', 'wartelisten', 'essen', 'cme', 'statistik', 'newsletter'] as $art) {
    $x = export_erzeugen($art) ?? throw new RuntimeException("Export $art fehlt");
    $schreiben("export-$art.xlsx", export_xlsx($x));
    if ($x['pdf'] !== null) {
        $schreiben("export-$art.pdf", export_pdf($x));
    }
}
