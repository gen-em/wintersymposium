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

/** Name der Marke: Wortmarke (Fuß, Alternativtexte) und Schreibweise im Fließtext. */
const MARKE_WORTMARKE = 'ALLGÄU AKUT';
const MARKE_NAME = 'Allgäu Akut';
const MARKE_UNTERZEILE = 'Fortbildung Notfallmedizin';
const MARKE_ZEILE = MARKE_WORTMARKE . ' – ' . MARKE_UNTERZEILE;

/** Logos der Website, relativ zu /assets/: je Akzent eins, die Seite zeigt das passende (body.akzent-…). */
const MARKE_LOGO_SEITE = [
    'lila' => 'logo/ALLGAEU-AKUT_Logo_kompakt_negativ-lila.svg',
    'rot' => 'logo/ALLGAEU-AKUT_Logo_kompakt_negativ-rot.svg',
];
/** Logo der Mails (PNG, doppelte Auflösung), relativ zu public/. */
const MARKE_LOGO_MAIL = 'assets/logo/mail-logo.png';
/** Bild der Linkvorschau (1200 × 630); ?v= bei jeder Änderung hochzählen. */
const MARKE_BILD_VORSCHAU = '/assets/logo/vorschau.png?v=1';
/** Logos für PDF, relativ zu server/pdf/. */
const MARKE_LOGO_PDF = 'ALLGAEU-AKUT_Logo_quer_farbig-lila.png';
const MARKE_ZEICHEN_PDF = 'ALLGAEU-AKUT_Bildzeichen_lila.png';

/** Farben, die auch die Website nutzt: Name und Wert wie der Token in site.css (dort mit --). */
const FARBEN = [
    'nachtblau' => '#001E3A',
    'weiss' => '#FFFFFF',
    'schwarz' => '#000000',
    'lila' => '#B48CFF',
    'lila-600' => '#6F52A8',
    'rot' => '#FF5A5F',
    'gruen' => '#B5BD00',
    'papier' => '#F6F8FA',
];

/** Farben nur für Mails und PDF (heller Grund); die Website kennt sie nicht. */
const FARBEN_PAPIER = [
    'blau-200' => '#CCD8E3',        // Linien im PDF
    'blau-500' => '#33638D',        // Nebentext im PDF
    'lila-500' => '#8E6CCE',        // Haken auf der Bescheinigung
    'gruen-600' => '#6B7000',       // Fußnoten auf der Bescheinigung
    'klebeband' => '#BFC626',       // Klebeband auf der Bescheinigung
    'mail-grund' => '#E9ECF1',
    'mail-lila' => '#6B3FD1',       // Lila als Text und Link
    'mail-rot' => '#D2343A',        // Rot als Text
    'mail-text' => '#33475B',
    'mail-meta' => '#5B6B7C',
    'mail-rahmen' => '#D5DBE3',
    'mail-linie' => '#E3E7ED',
    'mail-fuss' => '#B9C6D3',       // Text im dunklen Fuß
];

/**
 * Farben der Mails nach Aufgabe (E-97, D-6): Mail-Code nennt nur diese Namen,
 * über farbe_mail(). Ein neues Design ändert die Zuordnung hier, nicht die
 * Vorlagen. „auf-…“ ist die Schrift auf der Fläche davor.
 */
const MAIL_FARBEN = [
    'grund' => 'mail-grund', 'flaeche' => 'weiss', 'text' => 'nachtblau', 'text-ruhig' => 'mail-text', 'meta' => 'mail-meta',
    'link' => 'mail-lila', 'knopf' => 'lila', 'auf-knopf' => 'nachtblau',
    'kopf' => 'nachtblau', 'auf-kopf' => 'weiss', 'kicker' => 'lila', 'kopf-streifen' => 'gruen',
    'fuss' => 'nachtblau', 'auf-fuss' => 'mail-fuss', 'fuss-marke' => 'lila',
    'rahmen' => 'mail-rahmen', 'linie' => 'mail-linie',
    'abend' => 'mail-lila', 'abend-streifen' => 'lila', 'workshop' => 'mail-rot', 'workshop-streifen' => 'rot',
    'ok' => 'gruen', 'auf-ok' => 'nachtblau', 'angebot' => 'lila', 'auf-angebot' => 'nachtblau', 'warteliste' => 'mail-lila',
    'vorschau-text' => 'blau-500',
];
/** Schrift und Rundungen der Mails; Mailprogramme laden keine eigenen Schriften. */
const MAIL_SCHRIFT = 'Arial,Helvetica,sans-serif';
const MAIL_SCHRIFT_CODE = "'Courier New',monospace";
const MAIL_RADIUS = ['knopf' => '999px', 'rahmen' => '8px', 'kasten' => '6px', 'schild' => '3px'];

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
