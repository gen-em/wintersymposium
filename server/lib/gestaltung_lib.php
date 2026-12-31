<?php
declare(strict_types=1);

/*
 * Zentrale Werte des Erscheinungsbilds für PHP (AP-27, E-95 (3), O-58):
 * Name und Logo der Marke, Farben für Mails, PDF, Excel und den Seitenkopf.
 * Namen, Farben und Farbbalken hier sind neutral; die echten setzt die
 * Auslieferung aus dem privaten Branding-Repo ein (E-114,
 * tools/auslieferung/marke.php). Deshalb die Form dieser Zeilen nicht ändern.
 *
 * Die Website nimmt ihre Farben aus den Tokens in site.css (:root). Farben,
 * die es dort auch gibt, stehen in FARBEN unter demselben Namen; der Test in
 * tools/tests/konventionen.php meldet jede Abweichung und jede Farbe oder
 * Marke, die außerhalb dieser Datei fest im Code steht.
 */

/** Name der Marke; steht immer als Text, Veranstaltungen tragen kein Logo (Markenregeln, AP-29). */
const MARKE_NAME = 'Musterakademie';
const MARKE_UNTERZEILE = 'Fortbildung Notfallmedizin';
const MARKE_ZEILE = MARKE_NAME . ' – ' . MARKE_UNTERZEILE;

/** Logo im dunklen Teil des Farbbalkens auf jeder Seite (E-112): Name als Alternativtext, einfarbig weiße Datei unter /assets/. */
const KLINIK_NAME = 'Musterklinik';
const KLINIK_LOGO = 'bilder/kliniklogo-weiss.svg';

/** Voreinstellung für den Namen einer Veranstaltung; das erste Wort steht im Titel leicht, der Rest kräftig. */
const VERANSTALTUNG_NAME = 'Mustertaler Winter-Notfallsymposium';

/** Bild der Linkvorschau (1200 × 630); ?v= bei jeder Änderung hochzählen. */
const MARKE_BILD_VORSCHAU = '/assets/bilder/vorschau.jpg?v=2';

/** Farben, die auch die Website nutzt: Name und Wert wie der Token in site.css (dort mit --). */
const FARBEN = [
    'weiss' => '#FFFFFF',
    'schwarz' => '#000000',
    'primaer' => '#2B2F36',         // Text, Aktion, Linie
    'primaer-tief' => '#14171B',    // Schrift auf der Titelfläche
    'primaer-leise' => '#5A616B',   // Nebentext
    'primaer-linie' => '#C5C9CF',   // leise Linien
    'sekundaer' => '#5FA8A0',       // Titelfläche; nie als Text auf Weiß
    'sekundaer-30' => '#D3E7E4',    // Datum, gewählt
    'sekundaer-60' => '#9CCAC4',    // Notizen, Aufkleber
    'sekundaer-text' => '#2F6F68',  // als Schrift
    'sekundaer-tief' => '#1F4F4A',
    'neutral' => '#E3E4E6',         // ruhige Flächen
    'neutral-50' => '#F1F2F3',      // gesperrt
    'warnung' => '#B3261E',         // Fehler, Löschen
];

/** Farbbalken oben auf Seiten, Mails und PDF: Farbe => Anteil in Prozent, von links; das Logo steht im letzten Abschnitt. In site.css: --balken-… */
const BALKEN = ['sekundaer-tief' => 100];
/** Breite des Farbbalkens, rechts oben: Mails in px, PDF in mm (0 = ganze Seite). Für die Website in site.css. */
const BALKEN_BREITE = ['mail' => 120, 'mail-handy' => 90, 'liste' => 0, 'bescheinigung' => 0];

/** Farben nur für Mails und PDF, die die Website nicht kennt (zurzeit keine). */
const FARBEN_PAPIER = [];

/**
 * Farben der Mails nach Aufgabe (E-97, D-6): Mail-Code nennt nur diese Namen,
 * über farbe_mail(). Ein neues Design ändert die Zuordnung hier, nicht die
 * Vorlagen. „auf-…“ ist die Schrift auf der Fläche davor.
 */
const MAIL_FARBEN = [
    'grund' => 'neutral-50', 'flaeche' => 'weiss', 'text' => 'primaer', 'text-ruhig' => 'primaer', 'meta' => 'primaer-leise',
    'link' => 'primaer', 'knopf' => 'primaer', 'auf-knopf' => 'weiss',
    'kopf' => 'weiss', 'auf-kopf' => 'primaer',
    'fuss' => 'primaer', 'auf-fuss' => 'weiss',
    'fakten' => 'sekundaer-30', 'auf-fakten' => 'primaer',
    'rahmen' => 'primaer', 'linie' => 'primaer-linie', 'art' => 'sekundaer-text',
    'ok' => 'primaer', 'auf-ok' => 'weiss', 'angebot' => 'sekundaer-30', 'auf-angebot' => 'primaer', 'warteliste' => 'neutral', 'auf-warteliste' => 'primaer',
    'vorschau-text' => 'primaer-leise',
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
