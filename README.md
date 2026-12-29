# Wintersymposium – Anmeldung und Organisation für Fortbildungen

Webanwendung für **Fortbildungsveranstaltungen mit Programm, Workshops und begrenzten Plätzen**: eine öffentliche Seite mit Programm, die Anmeldung mit Workshop-Wahl und Warteliste und ein Team-Bereich, in dem die Organisation alles verwaltet – vom Programm über Mailings bis zur Teilnahmebescheinigung.

Entstanden für ein jährliches Notfallmedizin-Symposium (rund 250 Teilnehmende, abends, mit parallelen Workshops). Sie passt aber auch zu Vortragsabenden, Journal Clubs oder Workshop-Abenden, mit oder ohne Workshops, Essenswahl und Fortbildungspunkte. Mehrere Veranstaltungen und Veranstaltungsreihen laufen in einer Installation.

**Stand:** Version 1.0, im Einsatz. Version in [`VERSION`](VERSION), Änderungen in [`CHANGELOG.md`](CHANGELOG.md).

![Startseite mit Eckdaten und Anmeldung](docs/bilder/startseite.png)

## Funktionen

### Für Teilnehmende

- **Startseite** mit Eckdaten (Datum, Ort, freie Plätze), pflegbaren Texten und dem **Programm** in Kapiteln mit farbigen Bändern, Workshops als Zeitraster: Vorträge, Fallbesprechungen, Vortragsblöcke (mehrere Vorträge unter einer Überschrift), Workshops mit mehreren Terminen, offene Stationen und Pausen; Details zu jedem Punkt und den Dozierenden im Popup, dazu eine Infoplakette am Namen (Foto, Funktion, Kurzbio, weitere Programmpunkte). Auf dem Handy als Liste.
- **Anmeldung** mit Workshop-Wahl: je Workshop ein fester Termin, Überschneidungen werden gesperrt, volle Termine lassen sich auf die Warteliste setzen. Essenswahl und Einheitliche Fortbildungsnummer (EFN) auf Wunsch.
- **Bestätigung per Mail**; bis dahin bleiben die Plätze reserviert. Ist das Symposium voll, geht es auf die Warteliste.
- **Nachrücken**: Wird ein Platz frei, bekommt die nächste Person auf der Warteliste ein Angebot mit Frist per Mail – annehmen oder ablehnen mit einem Klick. Wer wartet, geht vor neuen Anmeldungen.
- **Meine Anmeldung**: Workshops, Essen und Daten ändern oder absagen, ohne Konto über einen Einmal-Link per Mail oder mit einem **freiwilligen Konto** (Passwort oder Passkey).
- **Teilnahmebescheinigung** als PDF nach der Veranstaltung, mit Workshops und Fortbildungspunkten – auch ohne Konto und nach dem Abschluss per Link abrufbar.
- **Newsletter** mit Double-Opt-In, je Veranstaltungsreihe und übergreifend.

| Programm | Anmeldung mit Workshop-Wahl |
|---|---|
| ![Programm als Zeitraster mit Workshop-Terminen](docs/bilder/programm.png) | ![Anmeldeformular mit Workshop-Terminen und freien Plätzen](docs/bilder/anmeldung.png) |

| Meine Anmeldung | Startseite am Handy | Teilnahmebescheinigung |
|---|---|---|
| ![Meine Anmeldung mit bestätigten Workshops](docs/bilder/meine-anmeldung.png) | ![Startseite in der Handy-Ansicht](docs/bilder/startseite-handy.png) | ![Teilnahmebescheinigung als PDF](docs/bilder/zertifikat.png) |

### Für das Team

- **Übersicht** mit Anmeldungen, Warteliste, offenen Angeboten, Mailstand und einer Liste „Zu erledigen“.
- **Programm-Pflege**: Tagesplan über die volle Breite mit Ort, Dozierenden und Belegung, zum Ziehen; Bearbeiten in einer Schublade, seltene Angaben zugeklappt, mit Umschalter zur Vorschau, wie es auf der Startseite aussieht; Workshops mit Terminen und Plätzen; Dozierende als Tabelle mit Foto, ihren Programmpunkten und dem Hinweis, was fehlt; Änderungen erst speichern, dann veröffentlichen; ein Hinweis auf beiden Seiten nennt, welche Programmpunkte und welche Angaben zu Dozierenden noch nicht online sind. Bekommt ein gebuchter Workshop eine neue Uhrzeit, zeigt die App vorher, wen das betrifft und bei wem sich etwas überschneidet, und schickt auf Wunsch eine Mail.
- **Personen und Workshops**: oben, was zu tun ist (unbestätigte Mails mit „Erinnerung senden“ oder von Hand bestätigen, Wartelisten, nicht zugestellte Mails); suchen und nach Status, Workshop-Termin, Berufsgruppe oder Institution gruppieren – übersichtlich auch bei Hunderten Anmeldungen; die Person öffnet sich in einer Schublade: Anmeldung ändern, Plätze von Hand vergeben oder anbieten, überbuchen nur mit Bestätigung.
- **Mailings** an Angemeldete, Wartelisten oder einzelne Workshop-Termine und **Newsletter** an Listen: Editor mit Bildern, Platzhaltern und Vorschau, geplanter Versand, Tageslimit je Postfach. Alle Mails kommen im selben Aussehen mit Kopfbild.
- **Austauschbare Bilder:** Titelbild und unteres Bild der Startseite und das Kopfbild der Mails, als Standard für alle und je Veranstaltung; Zuschnitt und Verkleinern übernimmt die App.
- **Statistik** und **Exporte** als CSV, Excel und PDF: Teilnehmendenliste, Essensliste, Unterschriftenliste mit EFN-Barcode, CME-Liste.
- **Teilnahme und Zertifikate**: Anwesenheit erfassen, Bescheinigungen freischalten.
- **Einstellungen je Veranstaltung**: Kapazität, Fristen, Stichtage, Bausteine (Workshops, Essen, Fortbildungspunkte, Bescheinigung) – nichts davon steht fest im Code. Als Kacheln mit dem Stand auf einen Blick, Bearbeiten im Popup.
- **Mehrere Veranstaltungen und Reihen**, Rechte für Admins je Veranstaltung oder Reihe (gleich beim Anlegen des Kontos wählbar), Protokoll aller Änderungen. Die Navigation trennt sichtbar, was für die gewählte Veranstaltung und was für alle gilt; auf dem Handy ist sie ein Menü mit zwei Gruppen. Jede Veranstaltung kann ein **eigenes Icon** haben (links oben, im Browser-Tab, in der Linkvorschau).
- **Linkvorschau und Suchmaschinen**: Geteilte Links zeigen in Messengern Titel, Datum, Ort und Bild; Suchmaschinen bekommen Beschreibung, strukturierte Daten zur Veranstaltung (Ort mit Adresse, Teilnahmebeitrag, Vortragende aus dem Programm; Hinweis im Team-Bereich, wenn der Ort fehlt), `sitemap.xml` und `robots.txt` – alles automatisch aus den Einstellungen und erst freigegeben, wenn eine BetreiberIn es einschaltet.
- **Betrieb** (im Team-Bereich unter „Alle Veranstaltungen“): Status-Seite mit Ampeln (Cron, Mail, Datenbank, Sicherung), fehlgeschlagene Mails erneut senden, automatische Sicherung mit Wiederherstellen, Wartungsmodus, Team-Konten mit Rollen (einladen, sperren, löschen; das Protokoll behält den Namen).

| Team-Übersicht | Programm-Pflege |
|---|---|
| ![Team-Übersicht mit Kennzahlen](docs/bilder/team-uebersicht.png) | ![Programm-Pflege: Tagesplan über die volle Breite](docs/bilder/team-programm.png) |

| Statistik | Mailing-Editor mit Vorschau |
|---|---|
| ![Statistik mit Verlauf und Workshop-Belegung](docs/bilder/team-statistik.png) | ![Mailing-Editor mit Mail-Vorschau](docs/bilder/team-mailing.png) |

Die Bilder zeigen erfundene Beispieldaten; der Name der Marke ist darin durch einen neutralen ersetzt. Erzeugt mit `node tools/browser/readme_bilder.js`.

## Datenschutz und Sicherheit

- **Keine fremden Dienste:** kein Tracking, keine Analyse, keine Schriften oder Skripte von fremden Servern. Alles läuft auf dem eigenen Webspace.
- **Daten werden gelöscht:** Anmeldungen ohne Konto 14 Monate nach der Veranstaltung, Konten nach 14 Monaten ohne Login (mit Erinnerung), Protokolle und Mail-Inhalte nach festen Fristen. Nachweise über Fortbildungspunkte bleiben getrennt 10 Jahre erhalten.
- **Sparsam gespeichert:** IP-Adressen nie im Klartext, nur als Prüfsumme für den Schutz vor zu vielen Versuchen; Einmal-Links nur als Hash.
- **Team-Zugang** nur mit zweitem Faktor (Authenticator-App, Code per Mail oder Passkey); heikle Aktionen fragen ihn erneut ab.
- **Schutz der Formulare** ohne Captcha-Dienst: Rechenaufgabe im Browser, Honigtopf, Zeitsperre, Wegwerfadressen.
- Sicherheits-Kopfzeilen (Content-Security-Policy, HSTS), Schutz vor Cross-Site-Request-Forgery, gleiche Antworten für bekannte und unbekannte Adressen.

## Voraussetzungen

- Webspace mit **PHP 8.3** (Erweiterungen PDO MySQL, OpenSSL, mbstring, GD, zlib) und **MySQL 8**
- **HTTPS** für die Domain
- ein **Cronjob** alle 5 Minuten (Mails, Nachrücken, Sicherung, Löschfristen)
- ein Postfach mit SMTP-Zugang für den Versand

Kein Framework, kein Composer, kein Build-Schritt: Der Ordner `server/` wird so hochgeladen, wie er ist.

## Installation in Kürze

1. `server/` auf den Webspace kopieren; die Domain zeigt auf `server/public/`.
2. Eine leere MySQL-Datenbank anlegen.
3. `server/config.example.php` als `config.php` kopieren und ausfüllen (Datenbank, Zufallswerte, Mail).
4. `https://<domain>/install` öffnen und das erste Team-Konto anlegen.
5. Den Cronjob einrichten; Befehl und Zeitplan zeigt die Status-Seite im Team-Bereich.

Alles Weitere – Auslieferung per GitHub Actions, Staging und Produktion, Sicherung, Tests – steht in [`docs/betrieb.md`](docs/betrieb.md).

## Grenzen

- Oberfläche und Mails nur auf **Deutsch**.
- Ausgelegt auf Veranstaltungen mit **einigen hundert** Teilnehmenden; das Mail-Tageslimit des Hosters setzt die Grenze für Rundmails.
- **Keine Bezahlfunktion**: gedacht für kostenlose Veranstaltungen.
- Das Erscheinungsbild (Farben, Bilder, Gestaltung) gehört zur ursprünglichen Veranstaltung und ist **nicht** frei nutzbar; es steht in `server/public/assets/site.css`, `server/public/assets/bilder/` und `server/lib/gestaltung_lib.php`. Wer die Software selbst nutzt, braucht dort ein eigenes (siehe Lizenz).

## Dokumentation

- [`docs/betrieb.md`](docs/betrieb.md) – Einrichtung, Auslieferung, Bedienung, Wartung, Tests
- [`docs/konzept.md`](docs/konzept.md) – Entscheidungen, Regeln, Arbeitspakete, offene Punkte
- [`docs/designsystem/`](docs/designsystem/README.md) – archiviertes und neues Designsystem
- [`docs/pruefprotokoll.md`](docs/pruefprotokoll.md) – geplante und durchgeführte Prüfungen
- [`docs/review-2026-12-25.md`](docs/review-2026-12-25.md) – letzter Code-Review mit Stand je Fund
- [`CHANGELOG.md`](CHANGELOG.md) – Änderungen je Version
- [`CLAUDE.md`](CLAUDE.md) – Hinweise für die KI-gestützte Entwicklung

Tests: `php tools/tests/lauf.php` (mit Testdatenbank) und der Browser-Durchlauf `node tools/browser/durchlauf.js` in Chromium, Firefox und WebKit.

## Sicherheitslücken melden

Bitte **nicht** als öffentliches Issue, sondern privat über GitHub: Reiter **Security** → **Report a vulnerability**. Details in [`SECURITY.md`](SECURITY.md).

## Lizenz

© Philipp Chadid

**Der Code steht unter der [GNU Affero General Public License 3.0](LICENSE) (AGPL-3.0).** In klarer Sprache heißt das:

- Du darfst die Software **kostenlos nutzen, ändern und weitergeben**, auch für deine eigenen Veranstaltungen.
- Gibst du sie weiter – geändert oder nicht –, muss das wieder unter der AGPL-3.0 geschehen, mit Quelltext und diesem Lizenzhinweis.
- **Betreibst du eine geänderte Fassung öffentlich im Netz**, musst du deren Quelltext den Nutzenden anbieten (die Fußzeile verlinkt dafür den Quelltext; zeig dort auf deine Fassung).
- Es gibt **keine Gewährleistung und keine Haftung**: Die Software wird so bereitgestellt, wie sie ist.

Maßgeblich ist allein der Lizenztext in [`LICENSE`](LICENSE).

**Ausgenommen von der AGPL-3.0** sind, sie gehören dem Krankenhaus und dürfen nicht übernommen werden:

- der **Name „Allgäu Akut“** (in Texten und Voreinstellungen),
- das **Logo des Klinikverbunds Allgäu** auf der Webseite (gehört dem Klinikverbund; hier liegt nur ein Platzhalter),
- alle **Bilder** in [`server/public/assets/bilder/`](server/public/assets/bilder/LIZENZ.txt),
- das **Erscheinungsbild**: Farbwelt, Gestaltung der Seiten, Mails und Bescheinigungen, Farbbalken, Favicon und App-Symbole (auch auf den Bildern in `docs/bilder/`), ebenso das frühere Design in `docs/designsystem/` und `docs/mockups/`.

Genutzt werden darf also der Code, nicht das Aussehen. Wer die Software selbst einsetzt, gibt ihr einen eigenen Namen, eigene Bilder und eine eigene Gestaltung (Farben und Maße stehen gesammelt in `:root` in `site.css` und in `gestaltung_lib.php`).

**Fremde Bestandteile** mit eigener Lizenz (Lizenztexte liegen jeweils daneben):

| Bestandteil | Lizenz | Ort |
|---|---|---|
| Schriften Cairo und Lora | SIL Open Font License 1.1 | `server/public/assets/fonts/`, `server/pdf/` |
| Material Symbols (Google) | Apache License 2.0 | `server/public/assets/icons/`, `server/lib/vendor/material-symbols/` |
| qrcode-generator (Kazuhiko Arase) | MIT | `server/public/assets/vendor/` |
| tFPDF (PDF-Erzeugung) | LGPL-2.1 | `server/lib/vendor/tfpdf/` |

Teile des Codes stammen aus [NAdoku](https://github.com/gen-em/einsatzdoku-luftrettung) (gleicher Urheber, ebenfalls AGPL-3.0).
