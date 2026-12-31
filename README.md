# Wintersymposium

**Anmeldung und Organisation für Fortbildungen – vom Programm bis zur Teilnahmebescheinigung.**

Eine Webanwendung für Veranstaltungen mit Workshops und begrenzten Plätzen. Entstanden für ein Notfallmedizin-Symposium mit rund 250 Teilnehmenden, passt aber auch zu Vortragsabenden, Journal Clubs und Workshop-Tagen. Läuft auf einfachem Webspace, ohne fremde Dienste und ohne Tracking.

![Startseite mit Eckdaten, freien Plätzen und Anmeldung](docs/bilder/startseite.png)

## Funktionen

### Für Teilnehmende

- 📅 **Programm** mit Vorträgen, Workshops und Dozierenden, auch am Handy gut lesbar
- ✍️ **Anmeldung** mit Workshop-Wahl: Überschneidungen sind gesperrt, freie Plätze sofort sichtbar
- ⏳ **Warteliste**, die von selbst nachrückt: Wird ein Platz frei, kommt ein Angebot per Mail
- 🔑 **Ändern und absagen** per Link aus der Mail, ein Konto ist freiwillig
- 🎓 **Teilnahmebescheinigung** als PDF, mit Workshops und Fortbildungspunkten

| Programm | Anmeldung |
|---|---|
| ![Programm mit Vorträgen und Workshops als Zeitraster](docs/bilder/programm.png) | ![Anmeldeformular mit Workshop-Terminen und freien Plätzen](docs/bilder/anmeldung.png) |

### Für das Team

- 🗂️ **Programm-Pflege** per Ziehen, mit Vorschau; online geht es erst mit dem Veröffentlichen
- 👥 **Personen und Workshops**: suchen, filtern, Plätze vergeben, Anwesenheit erfassen
- ✉️ **Mailings und Newsletter** mit Editor, Vorschau und geplantem Versand
- 📊 **Statistik und Listen** als CSV, Excel und PDF, zum Beispiel für Essen, Unterschriften und Fortbildungspunkte
- ⚙️ **Alles einstellbar**: Kapazität, Fristen, Essen, Bilder – für mehrere Veranstaltungen und Reihen mit eigenen Rechten
- 🛟 **Betrieb im Blick**: Status-Seite, automatische Sicherung, Wartungsmodus, Protokoll

| Programm-Pflege | Mailings |
|---|---|
| ![Programm-Pflege mit Tagesplan und Belegung](docs/bilder/team-programm.png) | ![Mailing-Editor mit Mail-Vorschau](docs/bilder/team-mailing.png) |

<details>
<summary><b>Mehr Bilder</b>: Handy, Meine Anmeldung, Bescheinigung, Übersicht, Statistik</summary>

| Startseite am Handy | Meine Anmeldung | Teilnahmebescheinigung |
|---|---|---|
| ![Startseite in der Handy-Ansicht](docs/bilder/startseite-handy.png) | ![Meine Anmeldung mit bestätigten Workshops](docs/bilder/meine-anmeldung.png) | ![Teilnahmebescheinigung als PDF](docs/bilder/zertifikat.png) |

| Team-Übersicht | Statistik |
|---|---|
| ![Team-Übersicht mit Kennzahlen](docs/bilder/team-uebersicht.png) | ![Statistik mit Verlauf und Workshop-Belegung](docs/bilder/team-statistik.png) |

</details>

Alle Bilder zeigen erfundene Daten und ein neutrales Design.

## Datenschutz und Sicherheit

- **Alles auf dem eigenen Webspace:** keine Schriften, Skripte oder Captchas von fremden Servern
- **Daten löschen sich nach Frist**, zum Beispiel Anmeldungen ohne Konto 14 Monate nach der Veranstaltung ([alle Fristen](docs/betrieb.md#18-fristen-und-datenschutz-ap-9-e-24-e-59))
- **Team-Zugang nur mit zweitem Faktor:** Authenticator-App, Code per Mail oder Passkey

Sicherheitslücke gefunden? Bitte nicht als Issue, sondern [privat melden](SECURITY.md).

## Installation

Du brauchst Webspace mit **PHP 8.3**, **MySQL 8**, HTTPS, einem Cronjob und einem SMTP-Postfach. Kein Framework, kein Composer, kein Build-Schritt.

1. `server/` hochladen; die Domain zeigt auf `server/public/`.
2. Eine leere Datenbank anlegen.
3. `server/config.example.php` als `config.php` kopieren und ausfüllen.
4. `https://<domain>/install` öffnen und das erste Team-Konto anlegen.
5. Den Cronjob einrichten; den Befehl zeigt die Status-Seite.

Ausführlich in [`docs/betrieb.md`](docs/betrieb.md), mit Auslieferung, Sicherung und Tests.

**Gut zu wissen:** nur auf Deutsch, ohne Bezahlfunktion, ausgelegt auf einige hundert Teilnehmende. Name, Farben und Bilder sind Platzhalter; eigene setzt du in `server/lib/gestaltung_lib.php`, `server/public/assets/site.css` und `server/public/` ein.

## Mehr lesen

[Betrieb](docs/betrieb.md) · [Konzept und Entscheidungen](docs/konzept.md) · [Prüfprotokoll](docs/pruefprotokoll.md) · [Code-Review](docs/review-2026-12-25.md) · [Changelog](CHANGELOG.md) · [Hinweise für Claude](CLAUDE.md)

## Lizenz

© Philipp Chadid. Der Code steht unter der **[AGPL-3.0](LICENSE)**. In klarer Sprache:

- Du darfst ihn kostenlos nutzen, ändern und weitergeben, auch für eigene Veranstaltungen.
- Gibst du ihn weiter, dann wieder unter der AGPL-3.0, mit Quelltext und Lizenzhinweis.
- Betreibst du eine geänderte Fassung im Netz, musst du ihren Quelltext anbieten (Link in der Fußzeile).
- Es gibt keine Gewährleistung und keine Haftung. Maßgeblich ist der Lizenztext.

**Nicht unter der AGPL-3.0** stehen Name und Erscheinungsbild der Veranstaltung, für die diese Software entstanden ist: Name, Farben, Farbbalken, Fotos, Logos, Favicon und App-Symbole. Sie gehören dem veranstaltenden Krankenhaus und dürfen nicht übernommen werden, weder von der laufenden Webseite noch aus älteren Ständen der Git-Historie. Die neutralen Werte und [Platzhalter](server/public/assets/bilder/LIZENZ.txt) in diesem Repo sind frei nutzbar wie der Code.

<details>
<summary><b>Fremde Bestandteile</b> mit eigener Lizenz</summary>

Die Lizenztexte liegen jeweils daneben.

| Bestandteil | Lizenz | Ort |
|---|---|---|
| Schriften Cairo und Lora | SIL Open Font License 1.1 | `server/public/assets/fonts/`, `server/pdf/` |
| Material Symbols (Google) | Apache License 2.0 | `server/public/assets/icons/`, `server/lib/vendor/material-symbols/` |
| qrcode-generator (Kazuhiko Arase) | MIT | `server/public/assets/vendor/` |
| tFPDF (PDF-Erzeugung) | LGPL-2.1 | `server/lib/vendor/tfpdf/` |

Teile des Codes stammen aus [NAdoku](https://github.com/gen-em/einsatzdoku-luftrettung) (gleicher Urheber, ebenfalls AGPL-3.0).

</details>
