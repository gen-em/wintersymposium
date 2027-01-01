# Hinweise für Claude

Diese Datei sagt Claude, wie an der Webseite des Wintersymposiums gearbeitet wird. Jeder Punkt beginnt mit einem Stichwort und gilt immer, außer es steht etwas anderes dabei.

**Begriffe**

- **Admin:** der Auftraggeber und Betreiber der Webseite. Er entscheidet und mergt.
- **Branding-Repo:** das private Repo mit Erscheinungsbild, geschützten Dateien und internen Unterlagen. Ist es nicht eingebunden, mit `add_repo` anhängen. Geht das nicht, dem Admin sagen.
- **`lauf.php`:** alle automatischen Tests, `tools/tests/lauf.php`.
- **Durchlauf:** der Test im Browser, `tools/browser/durchlauf.js`.

## 1. Wo steht was?

| Thema | Ort |
|---|---|
| Aufbau, Einrichtung, Auslieferung, Tests | [`docs/betrieb.md`](docs/betrieb.md) |
| Regeln (R-) und Code-Konventionen (K-) | [`docs/betrieb.md`](docs/betrieb.md), Abschnitt 21 |
| Entscheidungen (E-), Arbeitspakete (AP-), offene Punkte (O-) | Branding-Repo, `9 Technik/Anmelde-App/konzept.md` |
| Prüfungen (T-) | Branding-Repo, `9 Technik/Anmelde-App/pruefprotokoll.md` |
| Code-Reviews | Branding-Repo, `9 Technik/Anmelde-App/review-*.md` |

- **Vor größeren Änderungen** im Konzept nachlesen.
- **Interne Unterlagen** (Konzept, Prüfprotokoll, Code-Reviews) nie in dieses Repo zurücklegen.
- **Interne Nummern** (E-, O-, AP-, T-) stehen hier nur in Code-Kommentaren und Tests, nie in Oberfläche, CHANGELOG, README oder `docs/`.

## 2. Zusammenarbeit mit dem Admin

- **Sprache:** Deutsch, klar und direkt. Probleme und Missverständnisse ansprechen.
- **Unklarheiten:** nachfragen, nichts annehmen.
- **Vor jedem Arbeitspaket:** Umfang zusammenfassen und bestätigen lassen, offene Punkte dazu vorher klären.
- **Anleitungen:** in nummerierten Schritten. Hängt das Weitere vom Ergebnis eines Schritts ab, dort anhalten und die Rückmeldung abwarten.
- **Werkzeug des Admins:** GitHub Desktop, kein git auf der Kommandozeile.
- **Pull Requests nennen:** jeden erstellten oder geänderten PR mit vollständigem Link (`https://github.com/gen-em/wintersymposium/pull/<nr>`), auch nach jedem weiteren Push.

## 3. Ablauf einer Änderung

1. **Umsetzen** auf einem Arbeits-Branch, nach den Abschnitten 4 bis 6.
2. **Prüfen** nach Abschnitt 7.
3. **Version und Doku:** `VERSION` hochstufen, `CHANGELOG.md` und betroffene Doku anpassen. Neue Funktionen eintragen (auch in der README unter „Funktionen“), entfernte löschen.
4. **Interne Unterlagen:** neue Entscheidungen ins Konzept und Prüfergebnisse ins Prüfprotokoll eintragen. Das ist ein eigener PR im Branding-Repo, gern gesammelt.
5. **PR öffnen** und bis zum Merge beobachten (`subscribe_pr_activity`). Der Admin mergt. Keine ZIP-Dateien.
6. **Bei Konflikten mit `main`:** `main` in den Branch mergen, Version und CHANGELOG einordnen, pushen. Kein Rebase, kein Force-Push.

**Nach jedem Arbeitspaket** zusätzlich:

- im Konzept `status`, `ergebnis` und `probleme` (Problem und Lösung) eintragen,
- im Prüfprotokoll festhalten, was geprüft ist und was noch wie zu prüfen ist.

Im Konzept stehen keine geplanten Versionsnummern. Die Version legt erst die Umsetzung fest.

## 4. Was nie in dieses Repo darf

Das Repo ist öffentlich. Die Verbote gelten für Code, Doku, Tests, Commit-Nachrichten, PR-Texte, Release-Texte, Issues und Kommentare, auch vorübergehend auf einem Branch.

- **Zugangsdaten und Interna (R-10):** keine Passwörter, Postfach-Logins, Kontonamen, IP-Adressen, Serverpfade oder Angaben zum Hosting. Erlaubt sind die Domain und die öffentlichen Absenderadressen (anmeldung@, newsletter@). Was von der Umgebung abhängt, steht nur in `config.php` (nie im Repo) und in den GitHub-Secrets.
- **Name, Farben und Farbbalken der Marke:** im Code die Konstanten aus `server/lib/gestaltung_lib.php` verwenden, in Texten `[Marke]`, `[Klinik]`, `[Veranstaltung]`. Die echten Werte stehen im Branding-Repo in `6 Webseite/marke.json`.
- **Geschützte Dateien** (Fotos, Logos, Favicon, App-Symbole): Sie liegen im Branding-Repo unter `6 Webseite`, hier nur ein Platzhalter mit gleichem Namen und gleichen Maßen. Für eine neue Datei den Platzhalter anlegen und in `tools/auslieferung/geschuetzte_dateien.txt` eintragen.
- **Verweise auf fremde Projekte:** nur als Text („Kaneo-Issue 123“), nie als `owner/repo#nummer` oder Link.

Wie Name, Farben und Dateien bei der Auslieferung eingesetzt werden, steht in `docs/betrieb.md`, Abschnitt 3.

**Lizenz:** Nur der Code steht unter der AGPL, Name und Erscheinungsbild sind ausgenommen (README). Code aus `gen-em/einsatzdoku-luftrettung` (NAdoku) darf übernommen werden: gleicher Urheber, gleiche Lizenz.

## 5. Code

- **Webroot:** `server/public/`.
- **Konventionen:** K-a bis K-h in `docs/betrieb.md`, Abschnitt 21. `tools/tests/konventionen.php` prüft sie in `lauf.php`. Ausnahmen nur mit Begründung.
- **Einstellungen statt fester Werte (R-11):** Alles, was die Veranstaltung betrifft (Fristen, Limits, Kapazitäten), ist in der Oberfläche einstellbar.
- **Zustand je Anfrage:** in PHP über `ctx()` aus `kontext_lib` (K-e), nie über `$GLOBALS`.
- **JavaScript, Helfer:** `server/public/assets/basis.js` lädt auf jeder Seite zuerst und stellt `window.ws` bereit: `csrf`, `post`, `get`, `melden`, `dialog`, `oeffnen`, `geaendert`, `verwerfen`, Uhrzeiten und Base64url. Seitenskripte nutzen diese Helfer und bauen keine eigenen für Anfragen oder Dialoge.
- **JavaScript, Stil:** IIFE mit `"use strict"`, `var`, doppelte Anführungszeichen, 4 Leerzeichen, `NodeList.forEach`.

## 6. Gestaltung

**Erscheinungsbild**

- **Quelle:** Farben, Schriften (Cairo, Lora) und Ton kommen aus dem Branding-Repo.
- **Farben nach Aufgabe:** Hauptfarbe für Schrift und Aktionen, Zweitfarbe für Titelflächen, ruhige Farbe für ruhige Flächen, Warnfarbe nur für Fehler und Löschen.
- **Formen:** keine Schatten, keine Rundungen. Einzige Ausnahme sind Aufkleber und Notizzettel (schräg, mit Schatten).
- **Veranstaltungen** tragen ihren Namen als Text, kein Logo.
- **Symbole** nie selbst zeichnen. Es gibt Material Symbols Sharp: in PHP über `icon('name', größe)` aus `server/lib/vendor/material-symbols/`, im CSS aus `assets/icons/`.

**Seiten bauen**

- **Vorlage:** `server/public/assets/site.css` ist die einzige Quelle. Zum Ansehen dient das **Komponentenblatt** unter `/team/komponenten` (nur für BetreiberInnen, nicht in der Navigation). Es zeigt jede Komponente mit Varianten und Aufruf.
- **Helfer:** Neue Seiten bestehen aus vorhandenen Klassen und den Helfern in `server/lib/formular_lib.php`:
  - Felder und Formulare: `feld`, `profil_felder_html`, `ist_post`, `post_*`, `fertig`
  - Knöpfe: `knopf`, `knopf_link`, `knopfzeile`, `aktion_knopf`, `bestaetigung_html`
  - Flächen: `kasten_auf`/`kasten_zu`, `kasten_titel`, `tabelle_auf`/`tabelle_zu`, `kachel`, `seiten_kopfzeile`
  - Anzeigen und Filter: `chip`, `balken_html`, `filter_leiste`, `filter_chips`, `leer_hinweis`
- **Nicht von Hand:** Knopf, Kasten, Tabelle, Chip und Kachel schreiben Seiten nur über die Helfer, nie mit `style="…"`. `konventionen.php` prüft das und auch, ob die Klassen in CSS und Markup zusammenpassen.
- **Neue Klasse:** nur mit Eintrag im Komponentenblatt.

**CSS**

- **Ort:** `site.css` ist nach Komponenten gegliedert (Inhaltsverzeichnis oben). Neue Regeln kommen an die passende Stelle, nie ans Ende.
- **Farben und Maße:** nur über die Tokens in `:root`. In Regeln nur die Tokens nach Aufgabe (`--haupt`, `--fehler`, `--workshop` …), nie die Palette (`--primaer`).
- **Namen:** Klassen, Arten und Texte der Oberfläche heißen nach der Aufgabe, nicht nach der Farbe.
- **Umbruchpunkte:** 760 und 1000 px, für die Seitenleiste 1280 px.

**Mails, PDF und Excel:** Farben und Name der Marke kommen nur aus `server/lib/gestaltung_lib.php`, in Mails nach Aufgabe über `farbe_mail()` und `mail_stil()`.

**Archiv:** Mockups und das frühere Design „Plakat“ liegen im Branding-Repo.

## 7. Prüfen

### Wer prüft was?

Claude prüft alles selbst, was es selbst prüfen kann, und fragt den Admin nicht danach. Der Admin soll möglichst wenig testen müssen.

| Wo | Was Claude prüft |
|---|---|
| lokal | `lauf.php` und Durchlauf |
| Staging | mit den festen Testkonten (`docs/betrieb.md`, Abschnitt 17) |
| Produktion | alles ohne Anmeldung: Seiten, Linkvorschau wie ein Messenger, `robots.txt`, `sitemap.xml`, Ladezeiten |

- **Dem Admin bleibt** nur, was Claude nicht kann: echte Geräte und Apps (WhatsApp, Signal, Passkeys, Drucker, Scanner), Postfächer und Einstellungen beim Hoster und bei GitHub. Anleitungen an ihn enthalten nur diese Reste.
- **Nicht geprüft:** Was Claude nicht prüfen konnte, steht mit Grund im Prüfprotokoll.
- **Zugang zu Staging** (`https://test.winter-notfallsymposium.de`): Die Zugangsdaten stehen in Umgebungsvariablen der Cloud-Umgebung, je Rolle mit den Endungen `_MAIL`, `_PW` und `_TOTP` (Base32-Geheimnis für den zweiten Faktor):
  - `SYMPOSIUM_BETREIBERIN_*`
  - `SYMPOSIUM_ADMIN_*`
  - `SYMPOSIUM_USER_*` (Teilnehmende)
- **Fehlen die Zugangsdaten,** sagt Claude das und nennt die Namen der Variablen. Zugangsdaten nie aus dem Chat nehmen.

### Vor jedem PR

1. **Tests:** `php tools/tests/lauf.php` mit Testdatenbank (Umgebungsvariablen `WS_TEST_DB_*`).
2. **Durchlauf** in der passenden Stufe, siehe unten.
3. **Marke:** `php tools/auslieferung/marke.php "<Branding-Repo>/6 Webseite"` findet keine echten Werte.
4. **Nur bei Umbau ohne sichtbare Änderung:** `node tools/browser/bildvergleich.js origin/main` endet ohne Abweichung.
5. **Nur wenn sich eine Seite aus der README deutlich ändert:** `node tools/browser/readme_bilder.js` neu laufen lassen und die Bilder ansehen. Gezeigt werden Startseite, Programm, Anmeldung, Meine Anmeldung, Team-Übersicht, Programm-Pflege, Statistik, Mailings und Bescheinigung.

### Stufen (R-12)

| Stufe | Wann | Was |
|---|---|---|
| 1 | jede Änderung | `lauf.php` |
| 2 | Oberfläche einzelner Seiten | Durchlauf mit `WS_STUFE=2 WS_SEITEN=<seiten>`: Chromium, Handy und breiter Desktop, etwa 1 Minute |
| 3 | siehe Liste | voller Durchlauf: Chromium, Firefox und WebKit (Safari-Engine), je auf Handy (390 px), Tablet (768 px), schmalem (1024 px) und breitem Desktop (1440 px) |

Stufe 3 ist nötig:

- am Ende eines Arbeitspakets (die zweite Stelle der Version steigt),
- bei gemeinsamen Teilen: Kopfleiste, Navigation, Knöpfe, Meldungen, Formulare, Grundlagen im CSS, JavaScript-Dateien, Login und Sitzung,
- vor einem Release auf Produktion,
- spätestens nach 5 PRs ohne vollen Lauf.

### Durchlauf

- **Einrichten,** einmal je Sandbox: `bash tools/browser/einrichten.sh`.
- **Starten:** `node tools/browser/durchlauf.js`, mit Testdatenbank wie bei `lauf.php`. Mit `WS_TEST_DB_NAMES=<drei Datenbanken>` läuft jede Engine in einem eigenen Prozess, das ist deutlich schneller.
- **Geprüft werden** Darstellung, Klickwege, Auswahlfelder, Aufklapp-Elemente, Popups und Konsolenfehler. Neue Seiten und Abläufe dort ergänzen.
- **Ergebnis:** Bildschirmfotos ansehen, nicht nur die Zahl. Zahl, Stufe und Grund für die Stufe stehen im PR und im Prüfprotokoll.
- **Teilwiederholung:** Ein Abbruch stoppt nur die eine Engine. `WS_WIEDERHOLEN=<alter Ordner>` fährt nur die roten oder abgebrochenen Engines neu und übernimmt die grünen. Das zählt als Stufe 3, wenn seitdem nur der Fehler behoben wurde, und wird im PR und im Prüfprotokoll so genannt. Sonst ist ein voller Lauf nötig.

### Tests schreiben

- **Neue Funktionen** bekommen Tests in `lauf.php`.
- **Aufbau:** ein Bereich je Datei in `tools/tests/lauf/`. Jeder beginnt mit `test_frisch()` aus `tools/tests/basis.php` (frische Datenbank mit Beispieldatensatz). Einzeln starten mit `WS_TESTS=<bereich>`.
- **Testdaten:** Neue Daten kommen als eigene Funktion in `server/testdaten/beispieldaten.php`, damit der Beispieldatensatz mitwächst. Im Test selbst wird nur angelegt, wo das Anlegen geprüft wird.
- **Nur Erfundenes:** erfundene Namen und Adressen mit `example.org`.
