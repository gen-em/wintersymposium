# Archiv: Design „Plakat“

Das Erscheinungsbild der App bis Dezember 2026 (Variante A, E-36). Dieser Ordner bleibt, wie er ist; er wird nicht weiter gepflegt.

**Kompletter Stand der App:** Git-Tag `design-alt-plakat` (Commit `7242099`, Version 1.8.1). Die Bilder nennen 1.8.2; dazwischen hat sich nur die Doku geändert.

## Was liegt wo?

| Datei oder Ordner | Inhalt |
|---|---|
| `komponenten.html` | Komponentenblatt: alle Bausteine mit Varianten und Aufruf. Herunterladen und im Browser öffnen, ein Server ist nicht nötig. Knöpfe und Links sind Beispiele ohne Wirkung |
| `bilder/` | die wichtigsten Seiten auf Handy (390 px) und Desktop (1440 px), dazu Mail und Teilnahmebescheinigung |
| `beispiele/` | Bestätigungsmail als HTML, Teilnahmebescheinigung als PDF |
| `original/` | unveränderte Kopien der Gestaltungsdateien, Ordner wie im Repo |

Alle Personen und Angaben sind erfunden (Test-Beispieldatensatz).

**Wichtige Dateien in `original/`:**

- `server/public/assets/site.css` – Farben, Schriften und Maße (Abschnitt 2) und alle Bausteine der Website
- `server/lib/mail_html_lib.php` – Aufbau und Farben der Mails
- `server/lib/zertifikat_lib.php` mit `server/pdf/` – Teilnahmebescheinigung
- `server/lib/html_lib.php`, `server/lib/formular_lib.php` – Seitenkopf, Fuß und Bausteine
- `server/public/assets/fonts/`, `logo/`, `icons/` – Schriften mit Lizenzen, Logos, Symbole

## Einzelne Teile übernehmen

1. Baustein in `komponenten.html` heraussuchen; darunter steht der Aufruf mit seinen Klassen.
2. Regeln zu diesen Klassen in `original/server/public/assets/site.css` suchen.
3. In die aktuelle `site.css` übernehmen, Farben und Maße über die dortigen Werte.

## Zum alten Design zurückkehren

1. Neuen Branch von `main` anlegen, nicht vom Tag: So bleiben neuere Funktionen und Datenbank-Änderungen erhalten.
2. Gestaltungsdateien aus dem Tag `design-alt-plakat` mit dem aktuellen Stand vergleichen und das Aussehen zurückholen.
3. Alles anpassen, was seit dem Tag dazugekommen ist. `php tools/tests/lauf.php` meldet Klassen, die in CSS oder Markup fehlen.
4. Browser-Durchlauf Stufe 3, dann PR und Prüfung auf Staging.

**Nicht einfach den alten Stand ausliefern:** Ihm fehlen spätere Funktionen und Fehlerkorrekturen, und die Datenbank kann schon weiter sein als er.

**Nur ansehen:** Auf GitHub den Tag `design-alt-plakat` wählen und als ZIP herunterladen; Einrichtung nach `docs/betrieb.md`.
