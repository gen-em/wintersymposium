<?php
declare(strict_types=1);

/*
 * Zentrale Werte des Erscheinungsbilds für PHP (AP-27, E-95 (3), O-58):
 * Name und Logo der Marke, Farben für Mails, PDF, Excel und den Seitenkopf.
 * Führende Quelle ist das Branding-Repo (E-96).
 *
 * Die Website nimmt ihre Farben aus den Tokens in site.css (:root). Farben,
 * die es dort auch gibt, stehen in FARBEN unter demselben Namen; der Test in
 * tools/tests/konventionen.php meldet jede Abweichung und jede Farbe oder
 * Marke, die außerhalb dieser Datei fest im Code steht.
 */

/** Name der Marke; steht immer als Text, Veranstaltungen tragen kein Logo (Markenregeln, AP-29). */
const MARKE_NAME = 'Allgäu Akut';
const MARKE_UNTERZEILE = 'Fortbildung Notfallmedizin';
const MARKE_ZEILE = MARKE_NAME . ' – ' . MARKE_UNTERZEILE;

/** Logo im dunklen Teil des Farbbalkens auf jeder Seite (E-112): Name als Alternativtext, einfarbig weiße Datei unter /assets/. */
const KLINIK_NAME = 'Klinikverbund Allgäu';
const KLINIK_LOGO = 'bilder/kliniklogo-weiss.svg';

/** Bild der Linkvorschau (1200 × 630); ?v= bei jeder Änderung hochzählen. */
const MARKE_BILD_VORSCHAU = '/assets/bilder/vorschau.jpg?v=2';

/** Farben, die auch die Website nutzt: Name und Wert wie der Token in site.css (dort mit --). */
const FARBEN = [
    'weiss' => '#FFFFFF',
    'schwarz' => '#000000',
    'blau' => '#003D72',            // Text, Aktion, Linie
    'blau-tief' => '#001D36',       // Schrift auf Orange
    'blau-leise' => '#33648E',      // Nebentext
    'blau-linie' => '#B3C5D5',      // leise Linien
    'orange' => '#EC6607',          // Titelfläche; nie als Text auf Weiß
    'orange-30' => '#F9D1B5',       // Datum, gewählt
    'orange-60' => '#F4A36A',       // Notizen, Aufkleber
    'orange-text' => '#BD5206',     // Orange als Schrift
    'orange-tief' => '#8E3D04',
    'sand' => '#E5DCD5',            // ruhige Flächen
    'sand-50' => '#F2EEEA',         // gesperrt
    'rot' => '#A8201A',             // Fehler, Löschen
];

/** Farben nur für Mails und PDF, die die Website nicht kennt (zurzeit keine). */
const FARBEN_PAPIER = [];

/**
 * Farben der Mails nach Aufgabe (E-97, D-6): Mail-Code nennt nur diese Namen,
 * über farbe_mail(). Ein neues Design ändert die Zuordnung hier, nicht die
 * Vorlagen. „auf-…“ ist die Schrift auf der Fläche davor.
 */
const MAIL_FARBEN = [
    'grund' => 'sand-50', 'flaeche' => 'weiss', 'text' => 'blau', 'text-ruhig' => 'blau', 'meta' => 'blau-leise',
    'link' => 'blau', 'knopf' => 'blau', 'auf-knopf' => 'weiss',
    'kopf' => 'weiss', 'auf-kopf' => 'blau',
    'balken-1' => 'orange-30', 'balken-2' => 'orange-60', 'balken-3' => 'orange', 'balken-4' => 'orange-tief',
    'fuss' => 'blau', 'auf-fuss' => 'weiss',
    'fakten' => 'orange-30', 'auf-fakten' => 'blau',
    'rahmen' => 'blau', 'linie' => 'blau-linie', 'art' => 'orange-text',
    'ok' => 'blau', 'auf-ok' => 'weiss', 'angebot' => 'orange-30', 'auf-angebot' => 'blau', 'warteliste' => 'sand', 'auf-warteliste' => 'blau',
    'vorschau-text' => 'blau-leise',
];
/** Schrift der Mails: Mailprogramme laden keine eigenen Schriften; wer Cairo hat, sieht Cairo. */
const MAIL_SCHRIFT = 'Cairo,Arial,Helvetica,sans-serif';
const MAIL_SCHRIFT_CODE = "'Courier New',monospace";

/** Farbe als „#RRGGBB“. Unbekannter Name: Fehler, damit ein Tippfehler auffällt. */
function farbe(string $name): string
{
    return FARBEN[$name] ?? FARBEN_PAPIER[$name] ?? throw new InvalidArgumentException('Farbe unbekannt: ' . $name);
}

/** Farbe einer Mail nach Aufgabe (MAIL_FARBEN) als „#RRGGBB“. */
function farbe_mail(string $aufgabe): string
{
    return farbe(MAIL_FARBEN[$aufgabe] ?? throw new InvalidArgumentException('Mail-Farbe unbekannt: ' . $aufgabe));
}

/** Farbe als [rot, grün, blau] für PDF. */
function farbe_rgb(string $name): array
{
    return array_map(hexdec(...), str_split(substr(farbe($name), 1), 2));
}
