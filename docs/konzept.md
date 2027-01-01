---
dokument: konzept
projekt: wintersymposium
repo: gen-em/wintersymposium
stand: 2026-10-29
phase: umsetzung   # AP-1 und AP-2 abgenommen; AP-3 bis AP-7 umgesetzt, Abnahme auf Staging offen; Editor, ein Konto, Navigation, Löschfrist (E-54) und Passkeys (E-55), Export xlsx/PDF (E-56) AP-10 Teilnahme und Zertifikate (E-57) , AP-11 Mehrere Veranstaltungen (E-58), AP-9 Abschluss und Datenschutz (E-59) und AP-12 Team-Navigation und Rechte (E-60) umgesetzt, Abnahme auf Staging offen; vor dem Anmeldestart Checkliste Abschnitt 9
status: bestaetigt   # Zusammenfassung, Reihenfolge und Entscheidungen E-01 bis E-42 vom Admin bestätigt (2026-10-29), E-43 bis E-45 aus der Umsetzung von AP-3, E-46 aus AP-4, E-47 (Sicherung, Testdaten), E-48 aus AP-4b, E-49 aus AP-5, E-50 aus AP-6, E-51 aus den Rückmeldungen vom 30.10., E-52 aus AP-7; offene Punkte in Abschnitt 7
version: null   # Konzept ohne Version; die Repo-Version legt die Umsetzung fest (Datei VERSION)
verantwortlich: Philipp Chadid
termine:
  symposium: 2027-01-20
  anmeldung_offen_ab: 2026-11-25
---

# Konzept: Webseite Wintersymposium ([Marke])

## 0. Arbeitsweise für die umsetzende Instanz

- Arbeitspakete (AP) in der Reihenfolge ihrer IDs abarbeiten, soweit `abhaengig_von` nichts anderes zulässt. AP-1 bis AP-6 müssen bis zum 2026-11-25 fertig sein, AP-10 bis zum Symposium (E-17). AP-8 ist entfallen (E-15).
- Vor Beginn eines AP: Umfang kurz zusammenfassen und vom Admin bestätigen lassen. Offene Punkte (Abschnitt 7), die das AP betreffen, vorher klären.
- Nach Abschluss jedes AP:
  - im AP-Block dieses Dokuments `status`, `ergebnis` und `probleme` (Problem und Lösung) eintragen,
  - `docs/pruefprotokoll.md` aktualisieren: was geprüft ist, was noch wie geprüft werden muss,
  - Version (`VERSION`) hochstufen, `CHANGELOG.md` und betroffene Doku aktualisieren (neue und entfernte Funktionen) und auf Konsistenz prüfen,
  - Commit auf einen Arbeits-Branch und PR; der Admin mergt (E-26). Keine ZIP-Ausgabe.
- Keine eigenen Annahmen bei Unklarheiten: nachfragen. Neue Entscheidungen als E-xx in Abschnitt 4 und im Änderungsprotokoll (Abschnitt 11) festhalten.
- Keine Versionsnummer im Konzept festlegen.
- Das Repo wird öffentlich (E-25): keine Zugangsdaten, Kontonamen, IP-Adressen, Serverpfade oder Hosting-Interna in Code, Doku, Commits oder PR-Texten (R-10).

## 1. Ziel und Rahmen

- Webseite für das **Wintersymposium** der Reihe **[Marke] – Fortbildung Notfallmedizin** am **20.01.2027**, als **Abendveranstaltung 18:00–22:00** (erst Vorträge, dann Workshops, offene Stationen, Snacks und Getränke).
- Teilnahme **kostenlos**, keine Bezahlfunktion.
- Bestandteile:
  1. **Startseite** mit Infos und Programm (aus der Programm-Konfiguration erzeugt)
  2. **Anmeldung** mit Workshop-Wahl, Essenswahl und Warteliste; Verwaltung der eigenen Anmeldung über Einmal-Links per Mail oder über ein **optionales Konto** (E-30); Änderungen bis zu einstellbaren Stichtagen (E-31)
  3. **Team-Bereich**: Überblick, **Statistik-Seite** mit allen Auswertungen, Verwaltung der Anmeldungen und des Programms, Export
  4. **Mailings**: Rundmails an Teilnehmende
  5. **Newsletter** mit mehreren Listen, auch unabhängig von einer Symposium-Anmeldung
  6. **Teilnahme und Zertifikate**: Anwesenheit erfassen, CME-Teilnahmebescheinigung als PDF zum Herunterladen (E-22)
  7. **Teamkommunikation** über ein bestehendes Kaneo (E-15); kein Bestandteil dieses Repos
- Design nach dem Erscheinungsbild **[Marke]** (Repo `chodid/zina-branding`), Seitendesign über Mockups (E-23).
- Nicht Teil dieses Konzepts: Bezahlung, Tickets/QR-Codes, zentraler Login (E-12), eine eigene Kaneo-Instanz (E-15), Umstellung bestehender Dienste.

## 2. Ausgangslage

```yaml
hosting_app:
  anbieter: Webspace-Hoster (Name nicht im Repo, R-10)
  art: Webspace mit PHP und MySQL
  cron: vorhanden (Auskunft Admin 2026-10-29)
  bekannt_aus_nadoku_staging:   # docs/Technik.md 6.3a im Repo gen-em/einsatzdoku-luftrettung
    php: "8.3 (FPM, fastcgi_finish_request nutzbar)"
    datenbank: "MySQL 8.4 (nicht MariaDB)"
    max_execution_time: 300
    memory_limit: 512M
    default_socket_timeout: "5 s – betrifft SMTP-Verbindungen"
    sitzungen: "session.save_path geteilt, gc_maxlifetime 1440 s → eigene Ablage und eigenes Aufräumen nötig"
    opcache: "nur Dateicache, opcache_get_status gesperrt, opcache_invalidate wirkt"
    botschutz: "blockierte automatisierte Formular-POSTs (HTTP 403); für Testläufe beim Hoster abschalten lassen"
    ftps: "Deploy-Konto auf sein Verzeichnis beschränkt; Deploy-Action brauchte vorab angelegte Zustandsdatei (ECONNRESET)"
  mail:
    smtp: Hoster, Port 465 (SSL)
    limit: "500 Empfänger je 24 h je SMTP-Postfach (Auskunft des Hosters)"
kaneo:
  bestehend: vorhandenes Kaneo des Admins; wird für das Symposium-Team mitgenutzt (E-15)
domain: winter-notfallsymposium.de (angelegt, Admin 2026-10-29; E-05)
mail_adressen:
  system: anmeldung@winter-notfallsymposium.de (Postfach)
  newsletter: newsletter@winter-notfallsymposium.de (Postfach)
  admin: admin@winter-notfallsymposium.de (Weiterleitung an den Admin)
branding:
  quelle: Branding-Repo, früher zina-branding (4 Regeln/Erscheinungsbild.md, 9 Technik/Gestaltungswerte, 9 Technik/farben-und-schriften.json)
  farben: {stand: "früheres Design, Werte im Branding-Repo"}
  schriften: {titel: Anton, zwischenueberschrift: Antonio, text: Tajawal, zahlen: IBM Plex Mono}
  logo: "vorhanden: Bildzeichen und Logo (gestapelt, Lila/Rot/Nachtblau/Weiß, SVG und PNG) auf main des Branding-Repos unter `1 Logo/` (O-20 erledigt)"
  regel: "ein Akzent je Medium: Lila für Vortrag/Journal Club, Signalrot für Workshop/Fallbesprechung"
vorlage_code:
  repo: gen-em/einsatzdoku-luftrettung (NAdoku, PHP/MySQL, AGPL-3.0)
  urheber: Philipp Chadid (alleiniger Urheber, Auskunft Admin 2026-10-29)
```

## 3. Architektur

```yaml
app:
  sprache: PHP 8.3, ohne Framework, ohne Composer zur Laufzeit (wie NAdoku)
  datenbank: MySQL 8.4 über PDO (Prepared Statements, keine emulierten Prepares), Zeiten in UTC
  oberflaeche: serverseitig gerendertes HTML, wenig JavaScript, mobil zuerst, eigenes CSS mit Design-Tokens aus zina-branding
  mandanten: "eine Installation, mehrere Hostnamen und Absenderadressen konfigurierbar (E-27); vorerst eine Domain"
  bereiche:
    oeffentlich: [Startseite/Programm, Anmeldung, Newsletter-Anmeldung, Impressum, Datenschutz]
    teilnehmende: "Einmal-Link oder Konto-Login (E-30) → eigene Anmeldung ansehen, ändern, stornieren; Nachrück-Angebot annehmen; Zertifikat herunterladen; Newsletter verwalten; mit Konto zusätzlich Profil (E-Mail, Passwort, Berufsgruppe, Institution, EFN); Änderungen nur bis zu den Stichtagen (E-31)"
    team: "Login (Passwort + TOTP oder Passkey) → Übersicht, Statistik-Seite, Anmeldungen, Konten der Teilnehmenden, Programm, Veranstaltungs-Einstellungen, Mailings, Newsletter, Teilnahme"
    betreiber: "zusätzlich Team-Konten, Domains/Absender, SMTP, Rechtstexte, Backups"
  einstellungen:
    veranstaltung: "Anmeldezeitraum, Gesamtkapazität, Workshop-Limit je Person, Workshop-Wahl Pflicht/freiwillig, Nachrück-Annahmefrist, Grenze für automatisches Nachrücken (E-19, E-20); Stichtage für Workshop-Änderung, Essens-Änderung und Storno (E-31); Veranstaltungsinfos inkl. CME-Angaben (E-22)"
    betreiber: "Hostnamen, Absenderadressen je Zweck/Liste, SMTP-Postfächer, Tageslimit je Postfach (E-13, E-27)"
  hintergrund: "Cron ruft einen Job-Endpunkt (CLI oder Token-URL) auf; Mail-Warteschlange, Nachrück-Angebote und -Fristen, Aufräumen, Ablauf von Links, Löschfristen"
  auslieferung: "GitHub Actions → FTPS auf den Webspace (E-32, E-35): Push auf main → Staging, Tag → Produktion, getrennte Ordner; Webroot ist der Unterordner public/ (E-34); config.php und Laufzeitordner var/ bleiben unangetastet"
kaneo:
  nutzung: bestehendes Kaneo, eigener Arbeitsbereich/eigenes Projekt für das Symposium-Team; der Admin lädt ein (E-15)
  login: Kaneo-Login (E-Mail-Code), getrennt von der Webseite (E-12)
mail:
  postfaecher: [System-Postfach (Bestätigungen, Links, Nachrücken, Zertifikate), Newsletter-Postfach (Rundmails, Newsletter)]
  versand: Warteschlange mit Prioritäten und Tageslimit je Postfach
```

## 4. Entscheidungen

| ID | Thema | Entscheidung | Begründung / Quelle |
|---|---|---|---|
| E-01 | Eigenbau oder fertige Lösung | **Eigenbau**; pretix u. ä. verworfen | Kern ist die Warteliste je Workshop-Termin mit Nachrücken; pretix führt Workshops als Zusatzprodukte, für die es nach bisherigem Kenntnisstand keine Warteliste gibt (nicht abschließend geprüft); großer Unterbau mit vielen unnötigen Funktionen. Admin 2026-10-29 |
| E-02 | Technik | PHP 8.3 / MySQL 8.4 ohne Framework, Bausteine aus NAdoku (E-18) | läuft auf einem Webspace ohne eigenen Server; erprobte Bausteine vorhanden |
| E-03 | Hosting App | Webspace mit PHP, MySQL und Cron beim bestehenden Hoster | Admin 2026-10-29 |
| E-04 | Repo und Lizenz | `gen-em/wintersymposium`, **AGPL-3.0**; Code aus NAdoku darf übernommen werden | Admin 2026-10-29 (alleiniger Urheber von NAdoku) |
| E-05 | Domain | **`winter-notfallsymposium.de`**, angelegt beim Hoster; Staging unter `test.winter-notfallsymposium.de` (E-28) | Admin 2026-10-29 (O-01 entschieden) |
| E-06 | Design-Grundlage | Erscheinungsbild [Marke] (Farben, Schriften, Logo); Schriften selbst ausgeliefert, kein CDN | zina-branding |
| E-07 | Teilnehmende | **kein Konto nötig**: Verwaltung über Einmal-Links per Mail; Token nur als Hash gespeichert, mit Ablauf. Ein Konto ist optional (E-30) | Admin 2026-10-29; Muster aus NAdoku (Reset-Token, Token gegen Sitzung tauschen). Präzisiert 2026-10-29: ursprünglich „kein Konto, kein Login“, durch E-30 ergänzt |
| E-08 | Programm | frei konfigurierbar: Zeitfenster mit beliebigen, auch unterschiedlichen/überlappenden Zeiten; Workshops; Termine je Workshop; Plätze je Termin; Gesamtkapazität | Admin 2026-10-29 (Planungsstand: ca. 3 Workshops, 5 Zeitfenster) |
| E-09 | Warteliste | Warteliste **je Workshop-Termin** (und für die Gesamtkapazität, falls gesetzt) mit Nachrücken nach E-19 | Admin 2026-10-29 |
| E-10 | Essen | Snacks am Abend; Auswahl **keine speziellen Wünsche / vegetarisch / kein Essen**; keine Allergien, kein Freitext. Essens-Stichtag (E-31) und Essensliste bleiben für die Planung | Admin 2026-10-29 (Auswahl angepasst nach Umstellung auf Abendveranstaltung); keine Gesundheitsdaten (Datensparsamkeit) |
| E-11 | Rollen | **Teilnehmende** (ohne Konto per Einmal-Link oder mit optionalem Konto nach E-30, ohne zweiten Faktor), **Admin** (Programm, Einstellungen der Veranstaltung, Anmeldungen, Mailings, Newsletter, Teilnahme), **Betreiber** (zusätzlich Team-Konten, Domains/Absender, SMTP, Rechtstexte, Backups); Admin und Betreiber nur mit **Passwort + TOTP oder Passkey** | Admin 2026-10-29 |
| E-12 | Login-Architektur | **getrennte Logins** für Webseite und Kaneo; kein zentraler Anmeldedienst (Keycloak/Pocket ID geprüft und verworfen) | Admin 2026-10-29. Kaneo könnte OIDC (`CUSTOM_OAUTH_*`), ein eigener Anmeldedienst wäre aber zusätzliche Last und Abhängigkeit |
| E-13 | Mailversand | SMTP über den Hoster; Warteschlange mit **einstellbarem Tageslimit** (Vorschlag 450 je Postfach); **System-Mails vor Rundmails/Newsletter**; zwei Postfächer: `anmeldung@` (System) und `newsletter@` (Newsletter, Rundmails), dazu `admin@` als Weiterleitung an den Admin (Reply-To, Impressum); Wechsel zu einem EU-Versanddienst nur per Konfiguration | Admin 2026-10-29: kein externes Tool, Versand über mehrere Tage verteilen; Postfächer angelegt (O-02 erledigt) |
| E-14 | Newsletter | **mehrere Listen** (mindestens „Wintersymposium“ und „[Marke]“); Anmeldung auch ohne Symposium-Anmeldung; Double-Opt-In; Abmeldelink und `List-Unsubscribe`; Häkchen bei der Symposium-Anmeldung freiwillig und nicht vorausgewählt | Admin 2026-10-29; UWG § 7, DSGVO |
| E-15 | Kaneo | **bestehendes Kaneo** wird mitgenutzt: eigener Arbeitsbereich bzw. eigenes Projekt für das Symposium-Team, Einladung durch den Admin; **keine eigene Instanz**, kein eigenes Branding | Admin 2026-10-29 (ersetzt die zuvor gewünschte eigene Instanz, Entscheidung am selben Tag geändert) |
| E-16 | Verantwortlicher | Philipp Chadid (Impressum, Datenschutzerklärung) | Admin 2026-10-29 |
| E-17 | Zeitplan | AP-1 bis AP-6 bis **2026-11-25** (Anmeldestart); AP-7 (Newsletter) danach; AP-10 (Teilnahme, Zertifikate) bis zum **20.01.2027**; AP-9 zuletzt | Admin 2026-10-29 |
| E-18 | Übernahme aus NAdoku | siehe Tabelle unten | Analyse 2026-10-29 |
| E-19 | Nachrücken | Freier Platz wird der ersten Person der Warteliste **angeboten**, Annahme über Einmal-Link innerhalb einer **Annahmefrist von 48 h**; bei Ablauf oder Ablehnung geht das Angebot an die nächste Person. Automatische Angebote **bis 14 Tage vor dem Symposium** (letztes Angebot spätestens 16 Tage vorher, damit die Frist vor der Grenze endet); danach nur noch manuell durch das Team. Frist und Grenze in den Veranstaltungs-Einstellungen einstellbar. Wer die Frist verstreichen lässt, kommt **ans Ende der Warteliste** dieses Termins und wird per Mail informiert | Admin 2026-10-29 (O-17 entschieden) |
| E-20 | Workshop-Regeln | **Überschneidende Termine gesperrt**; **kein Limit** an Workshops je Person als Standard, Limit in den Veranstaltungs-Einstellungen einstellbar; Workshop-Wahl freiwillig (einstellbar); Gesamtkapazität optional (0 = unbegrenzt) | Admin 2026-10-29 |
| E-21 | Anmeldefelder | Vorname, Nachname, E-Mail, **Berufsgruppe** (Auswahl, Pflicht: ÄrztIn, NotfallsanitäterIn, RettungssanitäterIn, Pflege/MFA, StudentIn, Sonstige mit optionalem Freitext; Schreibweise nach E-37), **Klinik/Institution** (Pflicht), EFN nur bei Ärztin/Arzt (E-22). Bei Konto (E-30) werden Berufsgruppe und Institution ins Profil übernommen und sind dort änderbar | Admin 2026-10-29 (O-15 entschieden) |
| E-22 | Fortbildungspunkte (CME) | Symposium wird zertifiziert; **EFN-Feld freiwillig**, nur bei Berufsgruppe Ärztin/Arzt abgefragt und angezeigt (15-stellig, Prüfziffer geprüft); Punkte, Kammer, Veranstaltungsnummer werden in den **Veranstaltungsinfos** (Einstellungen) gepflegt; das Team **erfasst die Teilnahme** (Anwesenheit: Standard anwesend, nur Ausnahmen eintragen, E-42); danach ist ein **Teilnahmezertifikat als PDF** mit eigenem Namen über Einmal-Link oder Konto herunterladbar. **Den Zertifikat-Entwurf liefert der Admin** (fertiges Layout); die App bringt nur Name, Datum und ggf. EFN darauf (O-19) | Admin 2026-10-29. Meldeweg an die Kammer: O-16 |
| E-23 | Seitendesign | **Mockups vor der Umsetzung**, Freigabe durch den Admin (AP-2); **Lila als Hauptakzent**, bewusst frech; einzelne Seiten in **Signalrot** (nach der Markenregel passend für Workshop-Inhalte); Logo vorhanden | Admin 2026-10-29 |
| E-24 | Löschfristen | **Konten:** Teilnehmende nach **14 Monaten ohne Login** gelöscht, Erinnerung 30 Tage vorher, Login setzt die Frist neu; Team-Konten bleiben bestehen – keine automatische Löschung, eine BetreiberIn kann sie löschen (E-82) – (geändert 2026-10-30, E-54; vorher: keine automatische Löschung). Löschung jederzeit durch die Person selbst oder das Team. CME-Nachweise (Name, EFN, Anwesenheit): solange das Konto besteht, sonst **10 Jahre**, getrennt aufbewahrt. Anmeldungen **ohne Konto**: **14 Monate nach dem Symposium anonymisieren** (Name, E-Mail, Institution, EFN entfernen; Zahlen für die Statistik bleiben) – so können Wiederkehrende beim nächsten Symposium ihre Daten per Einmal-Link an die bekannte Adresse übernehmen, wer nicht wiederkommt, ist danach weg | Admin 2026-10-29 (O-18, O-21 entschieden) |
| E-25 | Repo-Sichtbarkeit | **öffentlich**, mit Trennung: keine Zugangsdaten, Kontonamen, IP-Adressen, Serverpfade oder Hosting-Interna im Repo (R-10); Betriebsangaben bleiben beim Admin (privat); Quelltext-Link in der Fußzeile der Webseite | Admin 2026-10-29 („wenn trennbar, gerne public“). Konzept entsprechend bereinigt |
| E-26 | Ausgabe der Arbeit | Commit auf Arbeits-Branch und **PR**, der Admin mergt; keine ZIP-Dateien | Admin 2026-10-29 |
| E-27 | Domains und Absender | **vorerst eine Domain**; in der Betreiberoberfläche **mehrere Hostnamen und Absenderadressen** konfigurierbar, Absender je Zweck (System, Newsletter) und je Newsletter-Liste wählbar | Admin 2026-10-29 |
| E-28 | Staging | Testumgebung unter `test.<domain>` mit eigener Datenbank und eigenem Webspace-Ordner | Admin 2026-10-29 |
| E-29 | Kaneo-Subdomain | entfallen (E-15: bestehendes Kaneo, keine eigene Subdomain) | Admin 2026-10-29 |
| E-30 | Optionales Konto für Teilnehmende | Registrierung **möglich, nicht nötig**: Konto mit E-Mail und Passwort (kein zweiter Faktor, der bleibt Admin/Betreiber), Passwort-Zurücksetzen per Mail. Profil: E-Mail (neue Adresse erst nach Bestätigung gültig), Passwort, Berufsgruppe, Institution, EFN, Anmeldung, Workshops, Essen, Newsletter. Konto kann **beim Anmelden, nachträglich über den Einmal-Link oder ohne Symposium-Anmeldung** (z. B. nur Newsletter) angelegt werden. Ohne Konto bleibt alles über Einmal-Links erreichbar | Admin 2026-10-29 |
| E-32 | Auslieferung (FTP) | GitHub-Secrets `FTP_SERVER`, `FTP_USER`, `FTP_PASSWORD` sind im Repo angelegt (Werte nur dort). Zielordner auf dem Webspace: je Umgebung ein eigener Ordner (`<Zielordner Staging>` für `test.winter-notfallsymposium.de`, `<Zielordner Produktion>` für `winter-notfallsymposium.de`; Namen nur beim Hoster und als Repository-Variablen FTP_ZIEL_STAGING/FTP_ZIEL_PRODUKTION, R-10). Push auf `main` → Staging automatisch; Produktion über ein Tag (E-35). Ein FTP-Zugang für beide Ziele; die Zielpfade (Repository-Variablen) gelten vom FTP-Login aus. Laufzeitordner und `config.php` je Ziel auf der Ausnahmeliste | Admin 2026-10-29 (Secrets und Ordner angelegt; FTP-Sicht nachgetragen nach der ersten Auslieferung) |
| E-33 | Plan B Konten | Reicht die Zeit für AP-4b nicht bis zum 25.11., startet die Anmeldung ohne Konten (nur Einmal-Links); Konten folgen direkt danach und werden nachträglich über den Einmal-Link angelegt | Admin 2026-10-29 (bestätigt) |
| E-31 | Stichtage für Teilnehmende | In den Veranstaltungs-Einstellungen getrennte Stichtage, ab denen Teilnehmende (mit Konto und per Einmal-Link) nichts mehr ändern können: **Anmeldeschluss**, **Workshop-Änderungen**, **Essens-Änderungen**, **Storno**. Das Team kann danach weiterhin alles ändern; die Oberfläche zeigt den Stichtag an | Admin 2026-10-29 |
| E-34 | Webroot | Die Domains zeigen auf den Unterordner **`public/`** des jeweiligen Zielordners (`<Zielordner>/public`). Bibliotheken, `config.php` und der Laufzeitordner `var/` liegen außerhalb des Webroots; zusätzlich sperrt eine `.htaccess` den Zielordner, falls die Zuordnung doch auf ihn zeigt | Admin 2026-10-29 |
| E-35 | Freigabe Produktion | Produktion wird über ein **Tag `vX.Y.Z`** ausgeliefert (Admin ist Tags gewohnt). Der Lauf bricht ab, wenn das Tag nicht zur Datei `VERSION` passt oder nicht auf `main` liegt. Environment „produktiv“ in GitHub; ein Pflicht-Prüfer dort ist optional | Admin 2026-10-29 (ersetzt den Vorschlag „manueller Lauf“ aus E-32) |
| E-36 | Gestaltung | **Variante A „Plakat“** aus den Mockups: dunkler Modus, Lila als Hauptakzent, Workshop-Inhalte in Signalrot, Sticker/Zettel/Klebeband nach Erscheinungsbild; Varianten B und C verworfen. Mockups lagen in `docs/mockups/` (seit E-113 im Branding-Repo) und waren Vorlage für alle Seiten (öffentlich, Teilnehmende, Team), abgelöst durch E-64 und E-102 | Admin 2026-10-29 (Mockups freigegeben) |
| E-37 | Sprache | **Du-Ansprache überall** (Seiten, Formulare, Mails); Rechtstexte neutral. Gendern mit **Binnen-I** („ÄrztInnen“, „NotfallsanitäterIn“) nach Erscheinungsbild | Admin 2026-10-29 |
| E-38 | Workshop-Termine und Warteliste | Workshops haben **eigene Termine mit freier Dauer** (keine festen Runden; z. B. 90, 45, 60 min). Je Workshop **ein fester Termin**; für **weitere Termine desselben Workshops** darf man auf die Warteliste. Feste Termine dürfen sich nicht überschneiden (E-20). Nimmt jemand ein Nachrück-Angebot an und hat schon einen anderen Termin desselben Workshops, zeigt die App den **Tausch** (alter Termin wird storniert, neuer gebucht) und führt ihn erst nach **aktiver Bestätigung** aus; der frei gewordene Platz geht sofort ans Nachrücken. Ohne anderen Termin entfällt der Tausch-Hinweis. Anzeige für Teilnehmende: Status je Termin (Platz bestätigt / Warteliste mit „Platz X von Y“). Überschneidung des Angebots mit einem anderen festen Workshop: O-23 | Admin 2026-10-29 (Mockup-Kommentare) |
| E-39 | Programm-Modell und Pflege | Typen: **Vortrag (VT)**, **Fallbesprechung (FB)**, **Workshop (WS**, mit Terminen, Plätzen je Termin, Leitung optional, Notiz vom Team optional, „Bring“ optional), **Offene Station** (parallel, ohne Anmeldung), **Workshop-Block** (nur Zeitfenster; sammelt automatisch alle Termine und offenen Stationen, die in seiner Zeit liegen), **Pause/Info**. **Dozierende** als eigene Liste (Name, Funktion, Kurzbio, Foto optional), mehreren Punkten zuordenbar. Pflege im Team-Reiter „Programm“: Tagesplan nach Uhrzeit mit Zieh-Griffen; neue Punkte erscheinen oben hell-lila und werden an ihre Stelle gezogen (Uhrzeit wird vorgeschlagen). **Speichern ≠ Veröffentlichen**: Status je Punkt „veröffentlicht“, „gespeichert, nicht veröffentlicht“ (im Plan markiert), „neu“; roter Banner, solange Unveröffentlichtes besteht; Prüfungen beim Speichern (Plätze nicht unter vergebene, Raum doppelt belegt) | Admin 2026-10-29 (Mockup-Kommentare) |
| E-40 | Öffentliche Seiten und Einstieg | Eckdaten-Band mit Datum, Zeit, Ort, CME und **freien Plätzen „X / Y“** (Gesamtkapazität aus den Einstellungen). Programm mit **Popups** für Workshops (Termin, Plätze, Beschreibung, Anmelden) und Vorträge (Dozierende); Workshop-Blöcke als Zeitraster auf dem Desktop, als Liste auf dem Handy. **Einstiegsseite** „Deine Anmeldung“: neu anmelden / Einmal-Link per Mail / Login mit Konto (Team nutzt denselben Login + zweiten Faktor). Nach dem Erkennen zeigt die Navigation Name (und Rolle) und „Ausloggen“ statt „Einloggen“ (E-42). Auf „Deine Anmeldung“: Fristen direkt an den jeweiligen Knöpfen, eigener Kasten „Deine Daten“ zum Bearbeiten | Admin 2026-10-29 (Mockup-Kommentare) |
| E-41 | Team-Bereich | Reiter: Übersicht, Statistik, Personen, Workshops, Programm, Mailings, Newsletter, Teilnahme, Einstellungen, Betrieb (nur Betreiber). **Personen**: Suche/Filter, Anmeldung bearbeiten (auch nach Stichtagen), Einmal-Link/Passwort-Link senden, sperren, **Rollenwechsel nur nach Bestätigung mit dem eigenen zweiten Faktor**, Gefahrenzone (Storno, Konto löschen). **Workshops**: je Termin Teilnehmende und Warteliste bearbeiten (entfernen, auf Warteliste, verschieben, Platz vergeben); Personen nur aus vorhandenen Anmeldungen wählbar; **Überbuchen nur mit aktiver Bestätigung** (auch über „Personen“). **Statistik**: Kennzahlen, Verlauf, Termine, Berufsgruppen, Institutionen, Essen, Newsletter; Exporte zentral in einer Export-Kachel. **Mailings**: Editor mit Bildern (**selbst gehostet, in die Mail eingebettet**), eingeschränktes HTML (Liste erlaubter Elemente), Vorschau, Testmail, Planen; Archiv gesendeter Mails (Text, Auswahl und Empfängerliste, E-42). **Teilnahme**: PDF-Listen – Unterschriftenliste (EFN-Spalte mit Barcode bzw. Feld für Etikett nur bei der Liste „Nur ÄrztInnen“), Teilnehmenden- und Wartelisten je Termin, Sortierung wählbar | Admin 2026-10-29 (Mockup-Kommentare) |
| E-42 | Klärungen aus der Mockup-Runde | **Nachrücken bei Überschneidung** (O-23): Auf die Warteliste eines Termins darf man auch, wenn er sich mit einem eigenen festen Termin überschneidet; beim Annehmen des Angebots zeigt die App, welcher Termin dafür storniert wird, und führt das erst nach aktiver Bestätigung aus (wie im Mockup); der frei gewordene Platz geht sofort ans Nachrücken. **Statusfarben** (O-24): Grün = Platz bestätigt, Rot = Warteliste – bewusste Ausnahme von der Markenregel „keine Ampelfarben“, immer mit Text. **Anmelde-Knopf** (O-25, O-26): „Jetzt anmelden“ und der Knopf „Anmelden“ in der Navigation sind grün (Ausnahme von „Grün nur als Erkennungszeichen“); „Anmelden“ heißt nur die Anmeldung zum Symposium, das Einloggen ins Konto heißt durchgehend „Einloggen“ (Navigation nach dem Erkennen: „Abmelden“ → „Ausloggen“). **Daten nach dem Symposium** (O-27): Name und EFN bleiben änderbar. **Konten** (O-28): eine gemeinsame Konten-Tabelle mit Rollen (Teilnehmende, Admin, Betreiber) statt getrennter Team-Konten; Umbau mit AP-4b/AP-5. **Mailings und Newsletter** (O-29): ein gemeinsamer Editor unter „Mailings“ mit Wahl der Empfänger (Angemeldete, Warteliste, Workshop-Termin, Newsletter-Liste); Reiter „Newsletter“ verwaltet nur Listen und Abonnierende (Double-Opt-In). **EFN-Barcode** (O-30): Code 128, Inhalt `*EFN*` (Sternchen davor und dahinter, wie in der bewährten Tabellen-Vorlage des Admins), Klartext darunter; die App erzeugt den Barcode selbst, ohne externen Dienst (E-06). **Anwesenheit** (O-31): Standard „anwesend“ für alle mit festem Platz; das Team trägt nur Ausnahmen „nicht erschienen“ ein; Nachweis bleibt die Unterschriftenliste. **Empfängerliste** (O-32): Zu jeder gesendeten Rundmail wird die Liste der einzelnen EmpfängerInnen gespeichert (Nachweis bei Rückfragen); Löschfrist wie die übrigen Anmeldedaten nach E-24 (O-33) | Admin 2026-10-29 |
| E-43 | Team-Login (AP-3 Schritt 1) | **Ablauf:** Passwort, dann Code aus der Authenticator-App (TOTP, 30 s, 6 Stellen) oder ein Wiederherstellungscode; beim ersten Login Pflicht-Einrichtung mit QR-Code und Schlüssel zum Abtippen, danach zehn Wiederherstellungscodes (nur einmal angezeigt, nur als Hash gespeichert). Kein Code gilt zweimal. Passkeys seit E-55 (ersetzen Passwort und Code). **Schlüssel für das TOTP-Geheimnis:** per HKDF aus dem vorhandenen `geheimnis` in config.php abgeleitet, kein zusätzlicher Eintrag; wer das Geheimnis tauscht, muss den zweiten Faktor aller Team-Konten neu einrichten (Wiederherstellungscodes gelten weiter). **Neue Team-Mitglieder:** Ein Betreiber legt das Konto an und bekommt einen Einrichtungslink angezeigt (72 h gültig, einmal benutzbar), den er selbst weitergibt, solange es keinen Mailversand gibt (AP-6). Derselbe Weg dient als Passwort-Reset. **Team-Konten (nur Betreiber):** Link erzeugen, zweiten Faktor zurücksetzen, sperren, Rolle ändern (mit eigenem Code, E-41); das eigene Konto nicht, und es bleibt immer ein aktiver Betreiber. Passwortwechsel, Sperre, Rollenwechsel und Zurücksetzen beenden alle Sitzungen des Kontos. **Notzugang** (O-34): `/notzugang` im Browser mit dem Installationsschlüssel aus config.php und der Adresse eines Betreiber-Kontos setzt dessen zweiten Faktor zurück und zeigt einen Passwort-Link (3 Versuche je Stunde, Audit, nicht verlinkt); zusätzlich `php cli/konto.php` für Server mit Kommandozeile. Ein Betreiber reicht (Admin 2026-10-29). **Adressen:** `/einloggen`, `/team`, `/team/profil` („Mein Konto“), `/team/konten`; Link „Team“ in der Fußzeile | Umsetzung 2026-10-29 (AP-3 Schritt 1) |
| E-44 | Veranstaltungs-Einstellungen (AP-3 Schritt 2) | Reiter „Einstellungen“ für Admin und Betreiber, gruppiert: **Veranstaltung** (Datum, Beginn, Ende, Ort, Gesamtkapazität; 0 = unbegrenzt), **CME** (Anzeige in den Eckdaten, Punkte, Kammer, Veranstaltungsnummer), **Anmeldung** (Anmeldung ab, Anmeldeschluss = Ende des Anmeldezeitraums, leer = bis Beginn; Workshops je Person, 0 = kein Limit; Workshop-Wahl freiwillig/Pflicht), **Nachrücken** (Annahmefrist in Stunden, Grenze in Tagen vor der Veranstaltung), **Stichtage** (Workshops, Essen, Storno; jeweils bis einschließlich des Tages, leer = bis zur Veranstaltung), **Berufsgruppen** (je Zeile; die erste fragt die EFN ab). Startwerte: 20.01.2027, 18:00–22:00, Ort leer (steht noch nicht fest, Admin 2026-10-29), Kapazität 240, „Punkte beantragt“, Anmeldung ab 25.11.2026 00:00, 48 h, 14 Tage, Berufsgruppen nach E-21. Eingabe in Ortszeit, gespeichert in UTC; Prüfung auf Zusammenhänge (Ende nach Beginn, Stichtage und Anmeldestart nicht nach der Veranstaltung). Änderungen erscheinen sofort auf der Startseite und stehen im Audit-Protokoll. Die Werte zur Anmeldung wirken mit AP-4 | Umsetzung 2026-10-29 (AP-3 Schritt 2) |
| E-45 | Programm-Pflege und -Anzeige (AP-3 Schritt 3) | Umsetzung von E-39/E-40. **Datenmodell:** Arbeitsstand in Tabellen (programmpunkt, workshop_termin, dozent, punkt_dozent), veröffentlichter Stand als Schnappschuss (programm_stand); Status je Punkt durch Vergleich mit dem Schnappschuss („veröffentlicht“, „gespeichert · nicht veröffentlicht“, „neu“, gelöscht). **Verwerfen** stellt den Schnappschuss mit denselben IDs wieder her. **Uhrzeit** optional beim Speichern (neue Punkte stehen oben und werden gezogen), Pflicht zum Veröffentlichen. **Ziehen** (geändert, Admin 2026-10-29): Einfügen zwischen zwei Punkte mit grüner Linie; Beginn = Ende des Punkts darüber (direkt unter einem Block: dessen Beginn); Dauer bleibt (ohne Dauer 30 min); nachfolgende Punkte der Hauptspur (Vortrag, Fall, Pause, Block) rücken nach hinten, bis eine Lücke reicht; ein Block nimmt die Termine und Stationen in seiner Zeit mit; ohne Skript über die Felder. **Block** sammelt Termine und Stationen, die ganz in seiner Zeit liegen. **Hinweise** statt Sperre bei doppelt belegtem Raum. **Dozierenden-Fotos** optional, mit Einverständnis; auf 480 px quadratisch verkleinert, ohne Metadaten, unter zufälligem Namen in var/bilder, ausgeliefert über /bild/. **Startseite:** Popups als `<dialog>`; Zeitraster ab 760 px, darunter Liste; ohne Skript immer die Liste. Das Beispielprogramm aus AP-2 ist entfernt; ohne veröffentlichtes Programm erscheint ein Hinweis. Belegte Plätze zählen ab AP-4 (bis dahin 0) | Umsetzung 2026-10-29 (AP-3 Schritt 3) |
| E-46 | Anmeldung, Warteliste und Nachrücken (AP-4) | Antworten des Admins 2026-10-29: **(1) Mailversand** – die Grundlage aus AP-6 (SMTP-Client, Warteschlange mit Priorität und Tageslimit, Wiederholungen, Vorlagen der Anmelde-Mails) kommt mit AP-4; Zugangsdaten vorerst in `config.php` (Abschnitt `mail`), Betreiber-Oberfläche mit AP-5; Rundmails, Editor und Archiv bleiben AP-6. Mails gehen nach der Antwort an den Browser raus (gleiche Antwortzeit, R-03) und spätestens beim nächsten Job-Lauf; nach dem Versand werden Empfänger, Betreff und Text geleert (R-02). **(2) Bestätigung** – eine neue Anmeldung hält ihre Plätze, bis die Person den Link in der Mail anklickt; Frist als Einstellung „Bestätigungsfrist“ (Start 48 h – Link 48 h gültig und Platz so lange reserviert, Admin 2026-10-29), danach verfällt sie und die Plätze gehen ans Nachrücken. Unbestätigte stehen auf Wartelisten, bekommen aber erst nach der Bestätigung Angebote. **(3) Einmal-Links** gelten 48 h und einmal; erst der Klick auf „Weiter“ verbraucht sie (Mail-Scanner öffnen Links vorab); danach eine Sitzung mit 30 min Leerlauf. **(4) Team** – in AP-4 nur eine Liste zum Lesen (Reiter „Anmeldungen“); Verwaltung mit AP-5. **(5) Warteliste des Symposiums** – wer dort steht, bucht noch keine Workshops; nach dem Annehmen wählt die Person aus den freien Plätzen. **(6) Gleiche Adresse** – keine zweite Anmeldung, gleiche Antwort; an die Adresse geht der Link zur bestehenden. **Aus der Umsetzung:** eine Anmeldung je Adresse; Plätze beziehen sich auf den veröffentlichten Stand des Programms (keine Bindung an die Tabellenzeilen, weil „Verwerfen“ sie neu anlegt); Veröffentlichen lehnt ab, wenn ein Termin mit vergebenen Plätzen fehlt oder zu klein wird, und räumt Wartelisten entfallener Termine auf; alle Platzvergaben unter einer Sperre in einer Transaktion (R-04); Warteliste nur für volle Termine; das Workshop-Limit zählt feste Plätze und Wartelisten; Storno und verfallene Bestätigung löschen die Anmeldung (R-02); wer ein Angebot für das Symposium ablehnt, ist abgemeldet; EFN mit Prüfziffer nach Luhn, angezeigt in Fünfergruppen; Newsletter-Häkchen speichert nur den Wunsch (Bestätigung mit AP-7); Spamschutz wie NAdoku (Honigtopf, Zeitstempel ≥ 4 s, Rechenaufgabe 16 Bit, Ratenschutz, Wegwerfadressen) – das Absenden braucht JavaScript; Navigation mit grünem „Anmelden“, „Deine Anmeldung“ und nach dem Link Name und „Ausloggen“. **Nicht umgesetzt:** die Zeitleiste „Dein Tag“ unter der Workshop-Wahl aus dem Mockup (die Sperre bei Überschneidung zeigt den Grund direkt am Termin); „Konto anlegen“ kommt mit AP-4b | Admin 2026-10-29; Umsetzung 2026-10-29 (AP-4) |
| E-47 | Sicherung, Wiederherstellung und Testdaten | Team-Bereich → **Daten** (nur Betreiber). **Sicherung:** alle Tabellen (Aufbau und Inhalt, ohne Ratenschutz und Mail-Warteschlange) und die Fotos der Dozierenden als gzip-Datei in var/sicherungen/, nicht über das Web erreichbar; Liste mit Datum, Anlass, Größe. **Herunterladen und Wiederherstellen** nur mit dem eigenen Code aus der App (wie E-41). **Wiederherstellen** ersetzt alles, auch die Team-Konten, durch den Stand der Sicherung; vorher automatische Sicherung des jetzigen Stands; unvollständige Dateien und Sicherungen aus einem neueren Stand werden abgelehnt, ältere mit den Migrationen nachgezogen. Auch auf Produktion nutzbar (Teil von AP-9, T-201). **Testdaten laden** nur auf Staging und in der Entwicklung, nie auf Produktion: ersetzt Programm, Dozierende, Anmeldungen und Veranstaltungs-Einstellungen durch den Beispieldatensatz (server/testdaten/, wird mit ausgeliefert); Team-Konten bleiben; vorher automatische Sicherung. **Mail-Umleitung:** `mail.umleiten_an` in config.php schickt alle Mails an eine Adresse, der eigentliche Empfänger steht im Betreff (für Staging). **Mail-Stand und Testmail** (Admin 2026-10-29, nach „es kommt keine Mail an“): Kasten „Mailversand“ unter Daten mit Einrichtung, Absender, Warteschlange, letztem Fehler und „Testmail an mich“ (sofort, zeigt die Antwort des Mailservers). **Version** außerhalb der Produktion in der Fußzeile | Admin 2026-10-29 (Fragen 1–4: Sicherung auch auf Produktion, Mail-Umleitung, Wiederherstellen ersetzt alles, eigener PR) |
| E-48 | Konten für Teilnehmende (AP-4b) | Antworten des Admins 2026-10-29: **(1) Ein Login für alle** unter `/einloggen` und im Kasten „Einloggen“ auf „Deine Anmeldung“; Team-Konten danach mit zweitem Faktor, Teilnehmende direkt in ihr Konto. **(2)** Beim Anmelden nur das Häkchen „Konto anlegen“; das Passwort folgt nach dem Bestätigungslink. **(3) Passwörter Teilnehmender mindestens 10 Zeichen** (Team bleibt bei 12; Annahme der Umsetzung, auf Wunsch angleichbar). **(4) Konto löschen** mit Wahl: Anmeldung behalten (weiter per Link erreichbar) oder stornieren (nur bis zum Storno-Stichtag); mit Passwort bestätigt. **(5)** Bestätigtes Konto und bestätigte Anmeldung mit gleicher Adresse werden automatisch verknüpft. **(6)** Team-Seite nur Spalte „Konto ja/nein“; Verwaltung mit AP-5. **(7)** Sitzung endet nach 30 min ohne Aktivität. **Aus der Umsetzung:** eine Konten-Tabelle mit Rolle „teilnehmend“ (E-42); Profil (Berufsgruppe, Institution, EFN) am Konto, mit Anmeldung gilt die Anmeldung und das Konto zieht mit; Konto ohne Anmeldung über `/konto/neu` (Spamschutz wie die Anmeldung, Bestätigung per Mail, unbestätigte nach 48 h gelöscht); eingeloggt anmelden: Angaben vorausgefüllt, keine zweite Bestätigung; neue Adresse gilt nach Bestätigung für Konto und Anmeldung; „Passwort vergessen“ per Mail nur für Teilnehmende (Team weiter über den Betreiber); Links 48 h, erst per Klick verbraucht; Testdaten: Lea mit Konto und erfundenem Test-Passwort | Admin 2026-10-29 |
| E-49 | Team-Bereich (AP-5) | Antworten des Admins 2026-10-29: **(1)** alles in einem PR; **(2)** Änderungen durch das Team schicken der Person eine Mail („das Team hat deine Anmeldung geändert/aktualisiert“), Häkchen „ohne Mail“ für stille Korrekturen; **(3)** Platz von Hand: „Platz geben“ (sofort fest, mit Mail) und „Angebot schicken“ (wie beim Nachrücken, mit Frist), beides auch nach der Grenze; **(4)** Admin und Betreiber: Personen, Workshops, Statistik, Export, Startseiten-Texte, Protokoll lesen; nur Betreiber: Rechtstexte, Hostnamen und Absender, Rollen, Team-Konten, Sicherung; **(5)** CSV mit Semikolon und UTF-8-BOM; **(6)** CME-Liste einfach (Name, Berufsgruppe, EFN), Format für die Kammer mit AP-10. **Aus der Umsetzung:** Reiter Übersicht, Personen, Workshops, Programm, Statistik, Einstellungen, Texte, Protokoll, Mein Konto (+ Team-Konten, Betrieb für Betreiber; „Daten“ heißt jetzt „Betrieb“, „Anmeldungen“ leitet auf „Personen“); das Team ändert auch nach den Stichtagen, ohne Workshop-Limit; volle Termine und ein volles Symposium nur mit „Überbuchen bestätigen“; Tausch (gleicher Workshop, Überschneidung) nach Nachfrage; eine vom Team geänderte Adresse gilt sofort; Person anlegen gilt sofort als bestätigt (ohne Bestätigungsmail); Platz entfernen lässt nachrücken; „Zu erledigen“: freie Plätze mit Warteliste (nach der Grenze manuell), Mail-Fehler, Angebote, die in 24 h ablaufen, unveröffentlichtes Programm; Statistik mit SVG-Balken in einer Farbe, Zahlen als Text, Tabellenansicht für den Verlauf; Exporte stehen im Protokoll; Rolle vergeben holt Teilnehmende ins Team (Mail, ohne Passwort mit Einrichtungslink); Absender in der Oberfläche vor config.php. Nicht in AP-5: Passkeys (O-14), Team-Mails Einladung und „Passwort vergessen“ (AP-6, Admin 2026-10-29) | Admin 2026-10-29 |
| E-50 | Mailings und Team-Mails (AP-6) | Antworten des Admins 2026-10-30: **(1)** newsletter@ als zweites Postfach in config.php (Abschnitt `mail` → `newsletter`), eigenes Tageslimit; **(2)** Mailings an Teilnehmende ohne Abmeldelink (organisatorisch, Teil der Anmeldung), nur Impressum und Datenschutz; Abmeldelink mit den Newsletter-Listen (AP-7); **(3)** Empfängerliste im Archiv so lange wie die Anmeldungen: 14 Monate nach dem Symposium (E-24); **(4)** Planen mit Datum und Uhrzeit, aufhebbar, solange nichts versandt ist; **(5)** eine Auswahl plus optional Berufsgruppe; **(6)** Texte der System-Mails bleiben fest im Code. **Aus der Umsetzung:** Reiter „Mailings“ nach „Programm“; Auswahl: alle Angemeldeten, Warteliste Symposium, Warteliste (alle), ohne Essen, Teilnehmende oder Warteliste je Workshop-Termin – nur bestätigte Anmeldungen; Platzhalter {vorname}, {nachname}, {workshops}, {link} (persönlicher Einmal-Link, beim Versand erzeugt, 48 h); Editor mit Werkzeugleiste (fett, kursiv, Überschrift, Liste, Link, Knopf, Bild, Platzhalter, HTML), ohne JavaScript ein HTML-Feld; der Server lässt nur einfache Elemente zu; Bilder JPG/PNG, auf höchstens 1200 px verkleinert, neu geschrieben, als Datei in var/bilder (mit gesichert), in der Mail per Content-ID eingebettet; Vorschau im iframe ohne Skripte mit den Daten der ersten Person, Handy/Desktop; Testmail an die eigene Adresse sofort; die Warteschlange enthält bei Mailings nur Verweise, der Inhalt entsteht beim Versand (aktueller Name, Storno dazwischen → keine Mail); Mailings über anmeldung@ nur bis 80 % des Tageslimits (Rest für Bestätigungen), über newsletter@ bis 100 %; Rest am nächsten Tag; Versand abbrechbar; „Als neue Mail kopieren“; Senden, Planen, Abbrechen im Protokoll. **Team-Mails:** Einladung beim Anlegen per Mail (wahlweise Link nur anzeigen); „Passwort vergessen“ gilt auch für Team-Konten (Link über /einrichten, zweiter Faktor bleibt). Absender je Postfach unter „Betrieb“ | Admin 2026-10-30 |
| E-51 | Rückmeldungen zu Staging (2026-10-30) | Antworten des Admins zur ToDo-Liste: **Navigation:** ohne Erkennung grüner Knopf „Anmelden“ zur Einstiegsseite (neu anmelden, Link per Mail, Einloggen), erkannt „Meine Anmeldung“; vor dem Anmeldestart statt der ersten beiden Kacheln „Anmeldung noch nicht möglich – öffnet am …“; Link „Team“ in der Fußzeile entfällt, Login-Text kürzer; Team-Login wird auf öffentlichen Seiten erkannt (Fehler: „Deine Anmeldung“ wirkte wie ausgeloggt). **Programm:** Workshops und Stationen ausdrücklich einem Block zuordnen (Feld oder Ziehen auf die Blockmitte, Hinweis bei Uhrzeit außerhalb); Einfügemarke weiß, ausgewählt lila, Block grün (ohne dicken Balken); unter den letzten Block ziehen („ans Ende“, unteres Viertel eines Blocks = danach); ein Label „nicht veröffentlicht“ ohne Legende; Hinweisbalken hellrot, abgerundet; „Programmpunkt löschen“ neben Speichern. **Texte:** Auszeichnung als CommonMark-Teilmenge (Standard statt Eigenbau, Zeilenumbruch bleibt wie in GitHub-Kommentaren, Links nur https/mailto, kein HTML), Werkzeugleiste wie bei den Mailings, Bilder hochladen (öffentlich unter /bild/text-…), Hilfe als Kasten. **Zwei-Faktor-Authentifizierung:** Code per E-Mail für alle frei wählbar (beim ersten Login oder unter „Mein Konto“, mit Passwort bestätigt; 10 min, einmal, nur als Hash), App und Wiederherstellungscodes gelten weiter; Abschnitt unter „Mein Konto“ neu; Passkeys als eigenes Paket danach (O-14). **Protokoll:** Admins sehen Anmeldungen, Nachrücken, Programm, Einstellungen, Texte, Exporte, Mailings und Eigenes; Betreiber alles und können ausblenden (markiert, wieder einblendbar, selbst protokolliert), Löschen geht nicht; Filter als Knöpfe; Team-Logins als Art „Login“. **Einstellungen:** ganze Seite gesperrt bis „Entsperren“. **Bestätigungsdialog:** einheitlich nach Mockup-Entwurf C (Rahmen grün/rot/lila, Handy von unten), aus jeder Nachfrage gebaut, ohne JavaScript bleibt das Aufklappen. **Statistik:** Kachel „EFN angegeben“ entfällt (Angabe in „Angemeldet“), Verlauf bleibt. **Titel:** Abstand zwischen Kicker und Titel mit Umlaut. **Nach AP-7:** Export als xlsx und PDF im Branding-Stil **Geändert durch E-54:** statt der CommonMark-Teilmenge der Editor der Mailings (bereinigtes HTML). | Admin 2026-10-30 |
| E-52 | Newsletter (AP-7) | Antworten des Admins 2026-10-30 („alles ja“): **(1)** Listen „Wintersymposium“ und „[Marke]“, das Team legt weitere an, benennt um, blendet aus; **(2)** öffentliche Seite /newsletter (Link in der Fußzeile, Hinweis auf der Startseite) mit E-Mail, Vorname (freiwillig), Listen, Spamschutz wie bei der Anmeldung; **(3)** Häkchen bei der Symposium-Anmeldung: nach deren Bestätigung eine eigene Newsletter-Bestätigungsmail; **(4)** Listen ändern über „Abmelden oder Listen ändern“ in jeder Newsletter-Mail, mit Konto auch unter „Mein Konto“; **(5)** Versand im Mailings-Editor mit Empfängerart „Newsletter-Listen“, auch mehrere zugleich, jede Person einmal, Abmeldelink und List-Unsubscribe (One-Click, RFC 8058) automatisch, ohne Vorname „Hallo,“; **(6)** Absender newsletter@ mit Anzeigenamen je Liste; **(7)** unbestätigte Einträge nach 7 Tagen gelöscht, Abgemeldete sofort gelöscht (je Liste bleibt eine Zahl), Nachweis: Zeitpunkt und Fassung des Einwilligungstexts (Wortlaut gespeichert), keine IP; **(8)** Team: suchen, löschen, einladen nur per Bestätigungsmail; **(9)** Empfängerliste im Archiv 14 Monate ab Versand. **Aus der Umsetzung:** Bestätigen erst mit Klick auf „Bestätigen“ (Mail-Scanner); über den Verwalten-Link (beweist die Adresse) und im Konto gelten neu gewählte Listen gleich als bestätigt; Links nur als Hash (Bestätigen 7 Tage, Verwalten 400 Tage); die bei der Anmeldung angebotene Liste ist eine Einstellung der Liste; Statistik und CSV je Liste; Protokoll-Art „Newsletter“ für Admins sichtbar. **Datenschutzerklärung:** muss den Newsletter beschreiben (Betreiber, Texte) | Admin 2026-10-30 |
| E-53 | Rückmeldungen 30.10. (2) | ToDo-Liste des Admins nach AP-7. **Umgesetzt:** **(1)** „Programmpunkt löschen“: Dialog mittig, „Ja, löschen“ wirkt (Fehler im Dialog-Skript: ein Feld `name="id"` überdeckte die Formular-Kennung; betraf jeden Dialog mit so einem Feld). **(2)** Ziehen im Plan auch mit dem Finger (Handy, Tablet) über Zeiger-Ereignisse; die weiße Linie sitzt mittig zwischen zwei Einträgen, unter einem Block unter dem ganzen Block; das Feld „ans Ende“ entfällt (Admin: mit der Linie überflüssig). **(3)** Neue Termin-Zeilen lassen sich entfernen; gespeicherte wie bisher mit „entfernen“ beim Speichern. **(4)** **Dozierende je Termin**, wenn ein Termin abweicht (z. B. Pause einer Dozentin): nichts gewählt = wie beim Workshop; die Startseite zeigt „mit …“ beim Termin. **(5)** **Vorträge, Fallbesprechungen und Stationen in Workshop-Blöcken** (Admin: „kann es in Blöcken ja auch geben“): zuordnen per Feld oder Ziehen; Vorträge und Fälle nur ausdrücklich, nicht über die Uhrzeit (Annahme der Umsetzung, damit bestehende Programme nicht umsortiert werden); im Block schieben sie die Hauptspur nicht; ein verschobener Block nimmt sie mit. **Geklärt, folgt als eigenes Paket:** Editor (Admin: Variante b, „Nur ein Editor überall“, der Mailings-Editor 1:1, O-38); **ein Konto für alles** mit Personen-Menü oben rechts (O-37, O-39); Team-Reiter neu aufteilen, Mockup mit drei Varianten (O-37); Konten nach 14 Monaten ohne Login löschen, Erinnerung 30 Tage vorher (O-36). „Workshop in den Block ziehen“ ging bereits – im Beispiel des Admins war „Paupanza“ eine Fallbesprechung, das ist jetzt mit (5) möglich | Admin 2026-10-30 |
| E-54 | Ein Editor, ein Konto, Navigation, Löschfrist | Antworten des Admins 2026-10-30 (O-36 bis O-39, Mockup „Team-Navigation und Personen-Menü“): **(1) Ein Editor überall** – der Mailings-Editor 1:1 für Texte, Programm-Beschreibungen, Kurzbios und Listen-Beschreibungen; Knöpfe schalten an und aus und zeigen den Zustand; neu „nummerierte Liste“ (auch in Mailings); gespeichert als bereinigtes HTML, die CommonMark-Teilmenge aus E-51 entfällt; vorhandene Start-Texte werden einmal umgewandelt (Admin: „es gibt noch keine Texte – einfach überschreiben“). **(2) Ein Konto für alles** – eine Sitzung für Team, Konto und Einmal-Link; Team-Konten fragen den zweiten Faktor direkt beim Login ab; wird ein Konto zum Team-Konto, wird der zweite Faktor beim nächsten Login eingerichtet; Team-Mitglieder melden sich mit dem eigenen Konto zum Symposium an; „Mein Konto“ eine Seite für alle (Team zusätzlich Zwei-Faktor). **(3) Personen-Menü** oben rechts (ausgeloggt „Einloggen“; eingeloggt Meine Anmeldung, Mein Konto, Team-Bereich, Ausloggen); eingeloggt kein Login-Feld auf „Meine Anmeldung“. **(4) Team-Navigation Variante A** – sechs Bereiche (Übersicht, Anmeldungen, Programm, Kommunikation, Statistik, Verwaltung), Unterseiten angehängt darunter (Kommentar des Admins im Mockup: „klarer der oberen Leiste zugehörig“). **(5) Löschfrist** – Konten Teilnehmender nach 14 Monaten ohne Login löschen, Erinnerung 30 Tage vorher, Login setzt die Frist neu, Team-Konten ausgenommen; die Anmeldung bleibt ohne Konto (wie E-48 „Anmeldung behalten“, Admin bestätigt); Erinnerung über den Systemabsender (Admin bestätigt). Ändert E-24 (dort blieben Konten bestehen). Umsetzung in einem PR (Admin: „Fasse alle 3 PRs in einen zusammen“) | Admin 2026-10-30 |
| E-55 | Passkeys (O-14) | Antworten des Admins 2026-10-30 („Empfehlungen ok“): **(1)** Ein Passkey **ersetzt Passwort und zweiten Faktor** (Gerät als Besitz plus Fingerabdruck, Gesicht oder Geräte-PIN; die Nutzerprüfung UV wird bei Anlage und Anmeldung verlangt). **(2)** Für **alle Konten**; Teilnehmende freiwillig. **(3)** Ein Team-Konto darf **nur einen Passkey** als zweiten Faktor haben; der letzte zweite Faktor lässt sich nicht entfernen; die Wiederherstellungscodes bleiben der Notweg. **(4)** Beim ersten Team-Login steht „Passkey“ als erste Wahl neben E-Mail-Code und App. **Aus der Umsetzung:** NAdoku `passkey_lib.php` übernommen (strenger CBOR-Leser, Prüfung von clientDataJSON, authData, Zähler, Grenzen für Schlüssel), Signatur über die PHP-Erweiterung **OpenSSL** statt phpseclib (keine neue Abhängigkeit); ES256 und RS256; Attestation „none“ (keine Herstellerdaten); gespeichert werden nur öffentlicher Schlüssel (PEM), Zähler, Name, Zeitpunkte; Nutzerkennung beim Gerät ist ein HMAC, nicht die Kontonummer; rp.id = Domain der Anfrage (nur eingetragene Hosts, HTTPS; ein Passkey gilt nur unter dem Namen, unter dem er angelegt wurde); höchstens 10 je Konto; Anlegen in „Mein Konto“ mit dem Passwort bestätigt; Zurücksetzen des zweiten Faktors durch einen Betreiber entfernt auch die Passkeys; ein zurückgelaufener Zähler (kopierter Passkey) wird abgelehnt und protokolliert | Admin 2026-10-30 |
| E-56 | Export als xlsx und PDF (O-35) | Antworten des Admins 2026-10-30: **(1)** PDF mit einer bestehenden Bibliothek: **tFPDF** (Variante B; LGPL-2.1, unverändert in `server/lib/vendor/tfpdf/` mit Lizenz und Herkunft, keine Composer-Abhängigkeit; Unicode-Schriften für Umlaute und Branding). **(2)** Die Liste je Termin bekommt **keine Unterschriftenspalte**; sie ist Info und Kontrollliste für die Dozierenden. **(3)** CME-Liste bleibt einfach bis AP-10. **(4)** xlsx selbst geschrieben (ZipArchive); fehlt die PHP-Erweiterung zip, ist der Excel-Knopf ausgeblendet. **Umfang:** xlsx für alle sieben Exporte (Kopfzeile Lila, fixiert, mit Filter, Spaltenbreiten, Datum als echte Datumszelle, Texte nie als Formel); PDF (A4) für Teilnehmende (quer, ohne E-Mail und Bestätigungszeit), Listen je Termin, Wartelisten, Essen, CME und Statistik, nicht für Newsletter; je Termin bzw. Essen eine eigene Seite mit Ort, Leitung und Belegung (Liste je Termin ohne E-Mail). Branding: Logo, Kicker in Antonio, Titel in Anton, Text in Tajawal, Zahlen in IBM Plex Mono, Nachtblau und Lila 600; Kopf mit Stand und Filter, Fuß „Vertraulich – nur für die Organisation“ und Seitenzahlen. CSV bleibt. Knöpfe CSV · Excel · PDF unter Statistik, beim einzelnen Termin unter Workshops und je Newsletter-Liste (dort ohne PDF). Schriftmaße speichert tFPDF im Laufzeitordner (`pdf/unifont/`). **Status:** umgesetzt 2026-10-30, Staging offen (Prüfprotokoll T-247 bis T-250). **Probleme und Lösungen:** (a) tFPDF schreibt den Zwischenspeicher der Schriftmaße neben die Schriften – das wäre im ausgelieferten Code; Lösung: `FPDF_FONTPATH` zeigt auf den Laufzeitordner, die Schriften liest tFPDF über `_SYSTEM_TTFONTS` aus `server/pdf/`. (b) In der Beratung zuerst als FPDF-Lizenz bezeichnet; tFPDF steht unter LGPL-2.1 – mit AGPL vereinbar, Lizenztext liegt bei. (c) Excel zeigt ein Datum ohne Uhrzeit nur dann sauber, wenn die Zelle eine ganze Zahl ist; Datum und Datum mit Uhrzeit bekommen je ein eigenes Zahlenformat. (d) LibreOffice und openpyxl vermissten den Standard-Zellstil; `cellStyles` ergänzt | Admin 2026-10-30 |
| E-57 | Teilnahme und Zertifikate (AP-10, O-19) | Antworten des Admins 2026-10-30: **Zertifikat nach Entwurf C** („Off-Label“, Mockups im Canvas „Zertifikat-Entwürfe“): heller Papiergrund (druckbar zu Hause), oben links nur die Bildmarke (ohne Wortmarke [Marke], Admin 2026-10-30) und daneben groß über die ganze Breite der Name der Veranstaltung („[Veranstaltung]“, kein [Marke] im Text), darunter rechts der Badge „3. Auflage · 2027“, Kicker „Teilnahmebescheinigung · Datum“, Titel „Nicht nur dabei gewesen.“, Zeit und Ort in eigener Zeile, Zettel mit Klebeband (über dem Zettel) mit Name, EFN und abgehakten Programmpunkten, Stempel „Teilnahme bestätigt“, Punkte mit Fußnote, Unterschrift rechts; unterste Zeile links „Teilnahme vom Team erfasst · Nr.“, rechts die Webadresse, beides grün (Admin 2026-10-31; vorher Adresse zentriert in eigener Zeile), ein langer Kammer-Hinweis steht darüber. **(1)** Angaben (Name, Auflage, Punkte, Kategorie, Kammer, VNR, Name und Rolle unter der Unterschrift) sind Einstellungen (R-11). **(2)** Die Unterschrift kommt als **PNG** aufs Zertifikat (Upload unter Team → Teilnahme). **(3)** CME-Export bleibt Excel/PDF/CSV mit den **Anwesenden**; eine EIV-Datei erst, wenn das Format der Kammer bekannt ist (O-16). **(4)** Zertifikat für **alle Anwesenden** aller Berufsgruppen; EFN nur, wenn angegeben; **keine Berufsgruppe** auf dem Zertifikat. **(5)** Jeder fest gebuchte Workshop gilt als besucht; das Team kann einzelne Workshops (wie das Symposium, E-42) als „nicht erschienen“ austragen. **(6)** Alles in einem PR. **Aus der Umsetzung:** Reiter **Anmeldungen → Teilnahme**: Kacheln, Liste mit Suche und Filter, „nicht erschienen“/„doch da“ je Symposium und Workshop (Handy-tauglich, alles im Protokoll, Art „Teilnahme“), Unterschriftenliste als PDF (alle mit Berufsgruppe oder nur ÄrztInnen mit EFN als Barcode Code 128 `*EFN*` bzw. Feld fürs Etikett; sortiert nach Nachname, Vorname oder Berufsgruppe), CME-Liste, Vorschau mit Beispiel und je Person, Freischalten einzeln oder alle (erst ab dem Veranstaltungstag, wahlweise ohne Mail), zurücknehmen. Freischalten schickt die Mail „Deine Teilnahmebescheinigung ist da“ mit einem Link zu „Meine Anmeldung“ (30 Tage, einmal); dort und mit Konto lädt die Person das PDF herunter. Ohne Anwesenheit kein Download – auch wenn nach der Freischaltung „nicht erschienen“ eingetragen wird. Vorträge und Fallbesprechungen im Plenum (nicht einem Workshop-Block zugeordnet) stehen gesammelt auf dem Zertifikat; Nummer „WS27-0042“ aus Jahr und Anmeldungsnummer. Die Unterschrift liegt im Laufzeitordner (`zertifikat/unterschrift.png`) und ist Teil der Sicherung. Migration 14: `platz.nicht_erschienen`, `anmeldung.zertifikat_am`. **Status:** umgesetzt 2026-10-30, Staging offen (T-190 bis T-195, T-251 bis T-253). **Probleme und Lösungen:** (a) Nach gedrehten Elementen (Badge, Zettel, Stempel) erschien Text in der Hintergrundfarbe: Das PDF stellt nach einer Drehung Farben und Schrift zurück, tFPDF wusste davon nichts; jetzt werden sie danach neu gesetzt. (b) Beim Testen fiel ein **Fehler im Mailversand** auf (seit AP-6): Das Tageslimit für Rundmails wurde in der Datenbank als Text verglichen („4“ < „360“ ist als Text falsch) – Rundmails blieben liegen, sobald am Tag 4–9 (bzw. 40–99) Mails verschickt waren; jetzt vergleicht PHP die Zahlen, mit Test. (c) Ein neues Pflichtfeld „Name der Veranstaltung“ hätte ältere Formulare und Testdaten gebrochen; leer gilt „Wintersymposium“. (d) Barcode mit einem unabhängigen Leser geprüft (zxing: Code 128, `*802760012345673*`) | Admin 2026-10-30 |
| E-58 | Mehrere Veranstaltungen (AP-11) | Antworten des Admins 2026-10-31: Es kommen weitere Veranstaltungen dazu – auch die Abende der Reihe; **ein Grundmuster** für alle (Anmeldung, Programm, Warteliste, Teilnahme, Zertifikat), manchmal **ohne Essen**, manchmal **ohne Workshops**. **(1)** Immer nur **eine aktuelle** Veranstaltung: Startseite, `/anmelden`, „Meine Anmeldung“. **(2)** Jede Veranstaltung hat ein **Kürzel** (in den Einstellungen änderbar, z. B. `wintersymposium2027`) und ist unter `/<kürzel>` erreichbar; **abgeschlossene** sind dort nur noch zum Ansehen (Eckdaten, Programm), werden mit dem Abschluss festgeschrieben, bleiben aber in derselben Struktur gespeichert. **(3)** Gemeinsam: Konten, Team, Newsletter, Impressum, Datenschutz, Dozierende, Absender, Hostnamen; je Veranstaltung: Einstellungen, Programm, Startseiten-Texte, Anmeldungen, Wartelisten, Teilnahme, Zertifikat-Angaben und Unterschrift, Exporte, Statistik, Mailings an Angemeldete. **(4)** „Mein Konto“ zeigt die besuchten Veranstaltungen mit Zertifikat, solange das Konto besteht. **(5)** Wiederkehrende: mit Konto vorausgefüllt; ohne Konto per Einmal-Link an die bekannte Adresse („Daten übernehmen“), solange die Daten nicht geleert sind. **(6)** Team-Bereich: Auswahl der Veranstaltung im Kopf, Seite „Veranstaltungen“ (anlegen leer oder als Kopie mit Einstellungen, Texten und Programm; zur aktuellen machen; abschließen; Entwurf löschen). **(7)** Zwei PRs: dieser Umbau, danach AP-9. **Aus der Umsetzung:** Tabelle `veranstaltung` (Kürzel, Status Entwurf → aktuell → abgeschlossen), `va_einstellung` (Einstellungen je Veranstaltung), Spalte `veranstaltung_id` an `inhalt` (0 = gemeinsam), `programmpunkt`, `anmeldung`, `platz`, `rundmail`; `programm_stand` je Veranstaltung (id = Veranstaltung); Migration 15 macht alles Bisherige zur Veranstaltung 1 „wintersymposium2027“ (aktuell). Jede Anfrage arbeitet im **Kontext** einer Veranstaltung (öffentlich die aktuelle bzw. die zum Kürzel, im Team die gewählte, Jobs je nicht abgeschlossener). Neue Einstellungen: **Kurzname** (Mails, Kopfzeilen, Seitentitel), **Art** (Symposium, Vortragsabend, Journal Club, Workshop-Abend, Fallbesprechung, Sonstige), **Bausteine** Essenswahl, Fortbildungspunkte (EFN, CME-Liste) und Teilnahmebescheinigung (je ja/nein); Workshops gibt es, sobald das Programm welche enthält. Zur aktuellen machen geht nur, wenn keine andere aktuell ist; Abschließen sperrt alle Änderungen (Speichern wird abgewiesen), Lesen, Exporte und Zertifikate bleiben; „Zu erledigen“ erinnert nach dem Veranstaltungstag ans Abschließen. Ein Einmal-Link oder die Zertifikat-Mail einer vergangenen Veranstaltung zeigt deren Anmeldung nur zum Ansehen. **Status:** umgesetzt 2026-10-31, Staging offen (T-254 bis T-259). **Probleme und Lösungen:** (a) Der Platz „Symposium“ hat in allen Veranstaltungen die Termin-Nummer 0; ohne Filter hätten sich Belegung und Wartelisten vermischt – `platz` bekam die Veranstaltung als eigene Spalte. (b) „Verwerfen“ im Programm löschte alle Programmpunkte – jetzt nur die der Veranstaltung; ebenso Veröffentlichen, Nachrücken und das Aufräumen von Wartelisten. (c) Viele Stellen lesen Einstellungen über `einstellung()`; statt sie alle umzuschreiben, leitet `einstellung()` die Schlüssel der Veranstaltung an `va_einstellung` im Kontext weiter (Tests und Code bleiben gleich). (d) Feste Texte „Wintersymposium“ in Mails und Kopfzeilen kommen jetzt aus dem Kurznamen. (e) Die Unterschrift liegt je Veranstaltung (`zertifikat/<id>/`); die bisherige wird beim ersten Zugriff verschoben. (f) WebKit (Safari) zählte den Text einer langen gewählten Option eines Auswahlfelds zur Seitenbreite – auf dem Handy ließ sich die Seite seitlich schieben; `contain: paint` für alle Auswahlfelder, der Browser-Durchlauf nennt bei seitlichem Scrollen jetzt die überstehenden Elemente (`WS_ENGINES` für einzelne Engines) | Admin 2026-10-31 |
| E-59 | Abschluss und Datenschutz (AP-9, Antworten) | Antworten des Admins 2026-10-31: **(1)** Anmeldungen ohne Konto 14 Monate nach der Veranstaltung leeren (E-24), Statistik-Zahlen bleiben. **(2)** CME-Nachweise nur der anwesenden ÄrztInnen (Name, EFN, Datum, VNR, Punkte) getrennt aufbewahren, 10 Jahre ab der Veranstaltung, nur für Betreiber, mit Export. **(3)** Protokoll 14 Monate, Login-Einträge 90 Tage. **(4)** Automatische Sicherung **8× täglich** (alle 3 Stunden); behalten: alle der letzten 3 Tage, bis 7 Tage eine je Tag, bis 14 Tage eine je 3 Tage, bis 28 Tage eine je Woche, danach keine. **(5)** Textvorschlag für die Datenschutzerklärung (Prüfung durch den Admin, keine Rechtsberatung). **(6)** Gesamttest und Repo-Prüfung (T-202 bis T-204). **(7)** Sicherungen von Hand nach **90 Tagen** löschen (Admin: „Ja“). **(8)** Zusätzliche Sicherungen des Hosters spielen keine Rolle – wir verlassen uns nicht darauf (Admin: „verlassen wir uns nicht darauf“). **Aus der Umsetzung:** Job `datenschutz` stündlich (Leeren, CME-Nachweise ablegen und nach 10 Jahren löschen, Protokoll kürzen), Job `sicherung` alle 3 Stunden (anlegen, dann nach Plan aufräumen; automatische ohne Protokolleintrag, sonst stünden 8 Einträge am Tag im Protokoll); Migration 16 (`cme_nachweis`, `anmeldung.anonymisiert_am`). Geleert werden Name, Adresse (ersetzt durch eine ungültige Platzhalter-Adresse, damit die Eindeutigkeit je Veranstaltung hält), Institution, Freitext, EFN, Einmal-Links und Namen in Mailing-Empfängerlisten; Berufsgruppe, Essen, Plätze und Anwesenheit bleiben für die Statistik. CME-Nachweise nur bei Veranstaltungen mit dem Baustein Fortbildungspunkte, nur bestätigte, anwesende Personen der ersten Berufsgruppe (ÄrztInnen); Kasten und Export unter Betrieb nur für Betreiber. Die Fristen sind feste Regeln des Löschkonzepts, keine Einstellungen (R-11 gilt für Veranstaltungswerte). Textvorschlag Datenschutzerklärung: `docs/datenschutz-vorschlag.md`. **Status:** umgesetzt 2026-10-31, Staging offen (T-200 bis T-202, T-260 bis T-263); T-204 bestanden: Name des Hosters und Bezüge auf die frühere Organisation aus dem Repo entfernt, Ordnerpfade bleiben (Admin 2026-10-31) | Admin 2026-10-31 |
| E-85 | Team-Navigation: Gestaltung, Handy-Menü, „System“ und „Technik“ | Admin 2026-12-02 nach drei bedienbaren Entwürfen (A Karteireiter, B zwei Blöcke mit Aufklappmenüs, C Seitenleiste): **(1) Variante A ab 760 px:** Leiste in Markenblau mit lila Abschlusslinie, der aktive Reiter lila gefüllt, Hover im Hauptmenü (aufgehellte Fläche, helle Oberkante), ab 1000 px ein Pfeil an Bereichen mit Unterseiten. **(2) Unterzeile** als dunkel-lila Streifen direkt am aktiven Reiter, aktive Unterseite als helle Fläche, rechts der Hinweis „Gilt für <Veranstaltung>“ bzw. „Gilt für alle Veranstaltungen“; das Etikett „Bereich ›“ davor entfällt. **(3) Handy-Menü aus Variante B unter 760 px:** ein Menü-Knopf mit der aktuellen Stelle („Verwaltung › Einstellungen“), aufgeklappt alle Seiten in zwei Gruppen (Name der Veranstaltung, „Alle Veranstaltungen“), Bereiche mit Unterseiten als Zweige, immer nur einer offen; ohne JavaScript (details). **(4) Namen:** Bereich „Betrieb“ heißt **„System“** und steht rechts abgesetzt mit Zahnrad; seine Unterseite „Betrieb“ (`/team/daten`) heißt **„Technik“**; „Verwaltung“ bleibt. Alle Verweise in der Oberfläche ziehen mit, auch das Etikett der Aufgaben auf der Übersicht („System: Cron …“) und die Art im Protokoll (Anzeige „System“, gespeichert bleibt `betrieb`). Adressen, Dateinamen (`betrieb_lib`, `docs/betrieb.md`) und gespeicherte Werte bleiben. Ältere Einträge in diesem Konzept nennen den Bereich weiter „Betrieb“ | Admin 2026-12-02: Menü schlecht erkennbar, kein Hover, Untermenü nicht als solches lesbar, Abgrenzung Verwaltung/Betrieb nicht intuitiv; Auswahl „A mit Handy-Menü aus B, ‚System‘, Verwaltung bleibt, ‚Technik‘“, Aufgaben-Etikett und Protokoll-Art „beide auf ‚System‘ umstellen“. Variante C verworfen (Umbau aller Team-Seiten, rund 240 px weniger Breite für Tabellen) |
| E-86 | Personen gruppiert (Variante C), Schublade, Erinnerung, Mailfehler | Admin 2026-12-02 nach drei klickbaren Entwürfen für rund 240 Anmeldungen (A kompakte Tabelle, B Liste mit Detail wie ein Mail-Programm, C gruppiert): **(1) Variante C:** oben „Zu erledigen“ als Kacheln (Mail nicht bestätigt, Warteliste Symposium, Workshop-Warteliste, Mail nicht zugestellt; nur Kacheln mit Zahl über 0); ein Klick filtert die Liste. Darunter Suche und **„Gruppieren nach“ Status, Workshop-Termin, Berufsgruppe oder Institution** in aufklappbaren Gruppen mit Zahl und Balken (eine Farbe, E-49), je Gruppe die ersten 15 Personen, der Rest auf Klick. **(2) Spalten** (Kommentar des Admins im Entwurf): Name, Adresse, Institution, Berufsgruppe, Essen, Workshops und – sobald nicht nach Status gruppiert – eine eigene Spalte Status; unter 1000 px ohne Adresse und Essen, unter 760 px nur Name, Workshops, Status. Workshops als Chips je Termin (grün fest, rot „(W)“ Warteliste, „(A)“ Angebot offen). **(3) Schublade rechts** statt Spalte: die gewählte Person legt sich über die Liste, die Liste behält ihre volle Breite; auf dem Handy ganze Breite; „Schließen“ und Escape führen zur offenen Gruppe der Person zurück. **(4) Gruppen nach Workshop je Termin** (Plätze und Warteliste gelten je Termin). **(5) Beim Öffnen sind alle Gruppen zu**; eine Suche oder ein Filter klappt die Gruppen mit Treffern auf. **(6) Sammelaktion nur „Erinnerung senden“** an alle unbestätigten Anmeldungen: neuer Bestätigungslink, die Frist läuft ab jetzt neu (Einstellung „Bestätigung binnen … Stunden“), der alte Link gilt nicht mehr; Protokoll je Anmeldung. **(7) Mail nicht zugestellt:** Personen, deren letzte Mail an die Adresse fehlschlug, sind markiert und als eigene Kachel filterbar; eine spätere zugestellte Mail nimmt die Markierung weg. Die Filter-Knopfreihe entfällt (die Filter bleiben über Kacheln und Adressen, z. B. `?f=konto`); Gelb aus dem Entwurf wird nicht übernommen (Warteliste bleibt rot) | Admin 2026-12-02: „Die Übersicht wird bei vielen NutzerInnen sehr unübersichtlich … wir erwarten 240 Anmeldungen“; Auswahl „Variante C, bitte direkt umsetzen“; Antworten zu Schublade, Termin, „Alle zu“, „Nur Erinnerung senden“, „Neuer Link, Frist neu“, „Betroffene Personen zeigen“ |
| E-87 | Offene Stationen im Programm in Lila (ohne AP) | Admin 2026-12-02 nach Mockup mit drei Varianten (A Station gefüllt und Vortrag im Block als Rahmen, B beide gefüllt, C Station gestreift): **Variante C** – offene Stationen im Zeitraster lila gestreift mit lila Rahmen (vorher blau gestreift, grauer Rahmen), in der Handy-Liste dieselben Streifen mit lila Kante; **Etikett „OFFEN“ lila gefüllt** wie „WS“ in Rot, überall (Programm und Programm-Pflege). Vorträge im Block bleiben lila gefüllt; die Streifen unterscheiden die Stationen davon. Token `--lila-streifen` | Admin 2026-12-02: „Kannst du das freie Üben Lila machen, analog zu den roten Workshop-Balken?“; nach dem Hinweis, dass Vorträge im Block schon lila gefüllt sind: „Mach Mockups“, Auswahl „Variante C, Etikett lila“ |
| E-88 | Versionsangabe an CSS und JavaScript (ohne AP) | Bei der Prüfung von Produktion nach dem Release 1.4.2 gefunden: Der Hoster liefert `site.css` mit `Cache-Control: max-age=2592000` (30 Tage) und JavaScript mit 7 Tagen aus, die Seiten banden die Dateien ohne Versionsangabe ein. Wer Produktion vorher geöffnet hatte, sah nach einem Release bis zu 30 Tage die alte Gestaltung (z. B. Personen-Liste ohne Gestaltung, Schublade unter der Liste). **Lösung:** `seite_asset($pfad)` in `html_lib` hängt die Version an (`?v=<VERSION>`): CSS, alle Skripte, Spamschutz-Worker, Logo. Schriften und übrige Bilder bleiben ohne (selten geändert; bei Ersatz neuer Dateiname). Bis zum Release 1.4.3 hilft ein Neuladen mit Strg+F5 bzw. Cmd+Shift+R. **Nebenbefund im Browser-Lauf:** Firefox meldete zweimal in vier Läufen „Vorschau folgt dem Tippen“ als Fehler (Verwaltung → Startseite, schon bei AP-19 einmal aufgetreten). Nachgestellt mit eigenem Skript: Unter Last zeigt die Vorschau den getippten Titel nach rund 14 s – die Seite hängt nicht; der eingebaute PHP-Server arbeitet Anfragen nacheinander, und die Prüfung las nach dem ersten von mehreren Ladevorgängen mit fester Frist von 8 s. Behebung im Durchlauf: auf den getippten Titel warten (bis 30 s); startseite.js bleibt unverändert | Admin 2026-12-02: „Beheben das bitte dauerhaft“ |
| E-89 | Programm-Pflege und Dozierende über die volle Breite, Vorschau beim Bearbeiten | Admin 2026-12-03 nach je drei klickbaren Entwürfen („Die Programmliste … links super schmal – viel verschwendeter Platz“; „Bei der Gelegenheit bitte auch die Dozierenden anders aufbauen“): **(1) Programm Variante A** – Tagesplan als Liste über die volle Breite mit Zeit, Titel, Ort, Dozierenden, Plätzen (Belegung je Termin) und Status; Workshop-Blöcke als grüne Zeile, Einträge eingerückt; Ziehen bleibt; Bearbeiten und Neu in der Schublade rechts (wie Personen, E-86). **(2) Dozierende Variante B** – Tabelle mit Person, Programmpunkten, Foto und Kurzbio; Bearbeiten in der Schublade. **(3) Vorschau beim Bearbeiten** unter dem Formular (Kommentare im Entwurf: „Hier kann eine Vorschau noch angezeigt werden wie es am Ende aussieht“, „… bei B Tabelle – Dozierende … darunter die Vorschau. Aber beim Programm ist es auch sehr gut“): **echte Seite im Rahmen** mit dem Code der Startseite (Admin: „Echte Seite im Rahmen“), folgt dem Tippen. **(4) Filter „Unvollständig“** (ohne Foto oder Kurzbio). **(5) Sortieren per Klick** nach Name oder Zahl der Programmpunkte. **(6) Release:** 1.4.3 (E-88) geht zusammen mit diesem AP auf Produktion | Admin 2026-12-03: „Programm A, Dozierende B“; Antworten zu Vorschau, Filter, Sortieren, Release |
| E-90 | Helle Schrift auf Dunkelblau gedämpft (ohne AP) | Admin 2026-12-03: „Weiß auf dem dunklen Blau ist irgendwie heftig und man sieht es etwas verschwommen“ (Windows-Desktop, 100 %). Kein Unschärfe-Effekt im CSS; Ursache Überstrahlen bei reinem Weiß auf (Farbwert) (Kontrast etwa 16:1). Nach Mockup mit vier Varianten (A heute, B Text gedämpft, C gedämpft und Tajawal 500, D alles gedämpft) zuerst B, dann **Variante D**: Fließtext `--text` (Farbwert), Titel, Zeiten und alles mit `--fg` (Farbwert); `--weiss` ((Farbwert)) bleibt für Flächen und Markierungen. Kontrast weiterhin etwa 14:1. Gilt für alle Seiten | Admin 2026-12-03: „Variante D“ |
| E-91 | Strukturierte Daten für Google vervollständigt (ohne AP) | Mail der Google Search Console 2026-12-04: „Events structured data issues“ – kritisch „Missing field location“, dazu Empfehlungen `price`, `priceCurrency` (in `offers`) und `performer`. Ursache für den kritischen Punkt: Auf Produktion war in den Einstellungen kein Ort eingetragen; ohne Ort lässt die Seite `location` weg. Admin 2026-12-04: **(1)** Ort eintragen genügt (der Admin trägt ihn ein); unter System → Technik im Kasten „Suchmaschinen“ ein Hinweis je öffentlicher Veranstaltung (nicht Entwurf) ohne Ort, mit Link zu deren Einstellungen – in allen Umgebungen, damit er auf Staging prüfbar ist; Hilfetext am Feld „Ort“ empfiehlt die Adresse. **(2)** Neue Einstellung **Teilnahmebeitrag (Euro)** in den Grunddaten (Typ `betrag`, bis zwei Nachkommastellen, Komma oder Punkt; leer = keine Angabe, 0 = kostenlos); daraus `price` und `priceCurrency` EUR im Angebot; auf der Seite nur in der Übersicht der Einstellungen („kostenlos“, „12,50 €“), der Aufkleber „Kostenlos“ bleibt ein eigener Text (R-11). **(3)** `performer`: Namen der Dozierenden im veröffentlichten Programm (Punkte und Termine), je Name einmal, in Programmfolge; ohne Dozierende entfällt die Angabe | Admin 2026-12-04: „Ort eintragen genügt“, „Neue Einstellung Teilnahmebeitrag“, „Ja, Namen aus dem Programm“; Umfang „Passt so, bitte umsetzen“ |
| E-96 | Neues Design für die ganze Marke, Start zum Symposium | Admin 2026-12-23: „das neue Design ist auch für [Marke]“ und „das Symposium [soll] im neuen Design starten“. **(1) Führende Quelle ist das Branding-Repo** (privat, die Adresse steht als Secret; früher `zina-branding`, ältere Einträge nennen noch diesen Namen): Farben, Schriften, Logo, Formen, Bildsprache, Ton. Dieses Repo legt Bausteine, Seiten, Mails und Zertifikat fest und übernimmt die Werte von dort (ergänzt E-95 (3)). **(2) Alles darf sich ändern**, auch Farben, Schriften und der dunkle Modus; Name und Logo bleiben vorerst (E-95 (4)). **(3) Termin:** Zum Symposium am 2027-01-20 sind App und Vorlagen im neuen Design. **(4) Zwei Sitzungen parallel:** eine nur im Branding-Repo (altes Design dort archivieren, Grundlagen entwerfen), eine nur in diesem Repo (AP-26, AP-27). Übergabe sind die freigegebenen Werte und Regeln im Branding-Repo; erst dann beginnt AP-29. **(5)** Entwürfe zur Marke liegen nur im privaten Branding-Repo | Admin 2026-12-23 |
| E-97 | Review vom 2026-12-25: alles beheben (AP-30) | Admin 2026-12-25: „Wir arbeiten alles ab“. **(1) Reihenfolge** wie vorgeschlagen: Newsletter-Formular; Anmeldung und Konten; Veranstaltungstag und Bescheinigungen; Vorbereitung auf das neue Design; nach dem Symposium restliche Fehler und Code verschlanken. **(2) Je Teil ein PR**; jeder Fehler bekommt zuerst einen Test, der ohne die Behebung fehlschlägt. **(3) Fehler vor Design:** Wird es bis 2027-01-20 eng, kommt der Team-Bereich im neuen Design danach (K-11). **(4)** Der Bericht liegt beim Admin; Einzelheiten stehen hier erst, wenn ein Teil umgesetzt ist (R-10). Seit 2026-12-26 liegt er auf Wunsch des Admins im Repo ([`review-2026-12-25.md`](review-2026-12-25.md), [Einzelheiten](review-2026-12-25-details.md)): Alle Sicherheitslücken sind behoben und auf Produktion; Anleitungen zum Nachstellen stehen nicht darin. |
| E-98 | Anmeldung und Konten: Regeln (AP-30, 30b) | Admin 2026-12-25 „wie vorgeschlagen“. **(1) Warteliste geht vor:** Einen freien Platz, der Wartenden zusteht, bekommt keine neue Anmeldung, weder beim Symposium noch bei Workshops, auch nicht nach der Nachrück-Grenze; Neue kommen dann auf die Warteliste, das Team vergibt von Hand. Es zählen bestätigte Wartende, bei Workshops mit festem Platz beim Symposium. Das Team darf bei „Person anlegen“ mit Haken trotzdem einen Platz geben. **(2) Teilnehmenden-Konten** sperren, löschen oder ihre Adresse ändern dürfen Admins mit ausgewählten Veranstaltungen nur, wenn sie alle Veranstaltungen des Kontos bearbeiten dürfen, sonst nur BetreiberInnen. **(3) Neue Adresse:** Mit der Bestätigung enden Sitzungen und offene Links der bisherigen; ein vorhandenes Konto öffnet sich nur über Login oder Link an seine Adresse. **(4) Unbestätigte Anmeldungen:** Berichtigt das Team eine, geht ein neuer Bestätigungslink raus; das Team kann auch von Hand bestätigen, dann ohne Konto und Newsletter. **(5) Login-Sperre** je Konto, unabhängig von der Schreibweise der Adresse; bei IPv6 zählt der Anschluss (/64). |
| E-99 | Veranstaltungstag und Bescheinigungen: Regeln (AP-30, 30c) | Admin 2026-12-25 „Alles wie vorgeschlagen“. **(1) Neue Uhrzeit eines gebuchten Workshops:** Vor dem Veröffentlichen zeigt die App je Termin alte und neue Zeit, die Zahl der Personen mit Platz und bei wem sich dadurch Workshops überschneiden. Eine Mail an die Betroffenen (bestätigte Anmeldungen) ist vorausgewählt und abwählbar. Plätze ändert die App nicht. **(2) Mails zu Bescheinigungen** und zu neuen Uhrzeiten kommen nach Codes, Links und Bestätigungen und fallen unter das Tageslimit wie Mailings; ein Teil kommt gegebenenfalls erst am nächsten Tag, Herunterladen geht sofort. |
| E-102 | Neues Erscheinungsbild der App (AP-28, AP-29) | Freigabe des Admins 2026-12-26 („Entwürfe freigeben“; Bescheinigung: „Passt, Code umsetzen“). Werte aus dem Branding-Repo: Blau für Schrift und Aktionen, Orange für Titelflächen, Sand für ruhige Flächen; Schriften Cairo und Lora. **(1) Rot** nur für Fehler, Löschen, Stornieren und Störungen. **(2) Status** immer mit Text: blau gefüllt = fest, weiß mit Rahmen = offen, Sand = Warteliste. **(3) Kein Logo** bei Veranstaltungen: Name als Text im Kopf, in Mails und PDFs; ein eigenes Icon (E-79) steht davor (löst E-80 ab, ändert E-66 (1) und E-79). **(4) Aufkleber und Notizzettel** schräg mit Schatten, als Ausnahme von „keine Schatten“: „Kostenlos“ auf dem Bild der Startseite, Notizen im Programm (in der Liste eine Zeile, ganz im Popup), Bescheinigung; „Meine Anmeldung“ ohne Notiz. **(5) Symbole** aus einem freien Satz, nichts selbst gezeichnet: Material Symbols Sharp (Apache 2.0, selbst gehostet), auch in der Werkzeugleiste des Editors. **(6) Startseite:** „Schon angemeldet? Anmeldung ändern“ entfällt, das Symbol rechts oben genügt. **(7) Newsletter [Marke]** ohne eigenes Häkchen: Wer Klinik oder Präklinik anhakt, bestellt ihn; bei der Anmeldung ist nichts vorausgewählt. Die Vorauswahl je Berufsgruppe (O-50) und ihre Einstellung entfallen, bestehende Abos bleiben (ändert E-71 (6)). **(8) Bescheinigung** mit Zettel, Klebeband, Stempel und Programm, Titel „Nicht nur dabei gewesen.“ **(9) Team-Bereich:** weißer Grund, kleinere Titel, Orange nur als Linie unter dem gewählten Punkt. **(10) Lizenz:** Nur der Code steht unter der AGPL; Name, Bilder (`assets/bilder/`) und Erscheinungsbild gehören dem Krankenhaus und sind ausgenommen. Das Bild der Notaufnahme trägt keinen KI-Hinweis (Admin). **(11) Große Bildschirme** (Admin 2026-12-26, Variante A): Farbbalken, Titelfläche, Bild und Kacheln höchstens 1440 px breit, mittig, daneben weiß; der Farbbalken schließt mit der Titelfläche ab. Löst E-23 (Lila, Signalrot) ab |
| E-100 | Gestaltung nach Aufgabe statt nach Farbe (AP-30, 30d) | Admin 2026-12-26 „A ja / B kommt die nächsten 2 tage“. **(1) Zwei Ebenen:** oben in `site.css` die Palette der Marke, darunter Aufgaben (`--haupt`, `--fehler`, `--workshop`, `--angebot` …); Regeln nennen nur Aufgaben. Rundungen, Strichstärken, Schatten, Ebenen und Dauern ebenso zentral. Das neue Design ändert zuerst nur diese Werte. **(2) Namen** von Klassen, Knopf- und Dialogarten nach der Aufgabe (`haupt`, `gefahr`, `bestaetigen`, `info`). **(3) Texte der Oberfläche** nennen keine Farben (Frage A); sechs Hinweise neu, der Editor-Knopf „Lila“ heißt „Betonen“. **(4) Mails:** Farben nach Aufgabe in `MAIL_FARBEN`, Stile in `mail_stil()`. **(5) Tests** halten das fest, dazu Kontrast mindestens 4,5; Reste mit Höchstzahl, die nur sinken darf. **(6) Zeitpunkt (Frage B):** Das neue Design kommt laut Admin bis 2026-12-28. |
| E-101 | Konten, Namen und Mails: Regeln (AP-30, 30e) | Admin 2026-12-26 „Paket 5a umsetzen“ (Umfang und Regeln wie vorgeschlagen). **(1) Neue Adresse im Konto:** Teilnehmende mit Konto ändern ihre Adresse nur unter „Mein Konto“ und mit dem Passwort; die bisherige Adresse bekommt einen Hinweis. **(2) Team-Konto anlegen** nur mit dem eigenen zweiten Faktor; kommt eine BetreiberIn dazu (neu oder durch Rollenwechsel), bekommen alle anderen BetreiberInnen eine Mail. **(3) Namen** mit Links oder „@“ werden abgelehnt; die Anrede in den Mails bleibt. **(4) Mails je Anmeldung:** höchstens 20 je Stunde, die die Person selbst auslöst; Änderungen werden weiter gespeichert, das Team ist nicht begrenzt. **(5) Aufteilung:** Paket 5 geteilt, 30e jetzt vor der Designumstellung, der Rest (30g) nach dem Symposium. Festgelegt bei der Umsetzung: Bei einer Störung des Mailservers warten Mails, ohne Versuche zu verbrauchen; Status sofort gelb, nach 60 Minuten rot. Verworfene Formulare zählt die App nur je Tag, Formular und Grund, 90 Tage lang. |
| E-104 | Mailing-Archiv, Auslieferung und Newsletter-Umzug: Regeln (AP-30, 30g Teil 2) | Admin 2026-12-28 „Wir bauen jetzt um, es geht jetzt auf Produktion. Rest wie empfohlen“; damit kommt Teil 2 vor statt nach dem Symposium. **(1) Mailing-Archiv:** Gesendete und gescheiterte Mails zählt der Versand am Mailing mit, weil die Warteschlange nach 30 Tagen geleert wird. Ältere Mailings zeigen „Zahlen nicht mehr vorhanden“ statt einer Vermutung. In der Empfängerliste steht nur, wer die Mail bekommen hat oder noch bekommt; gesendet wird an die Adresse, die beim Versand gilt. **(2) Nach dem Wiederherstellen** ist die Warteschlange leer: Mailings im Versand gelten als abgebrochen, geplante mit vergangenem Zeitpunkt werden Entwurf, damit nichts doppelt rausgeht. **(3) Auslieferung:** Für die Dauer des Abgleichs zeigen alle Seiten „Wartung“, auch Team-Bereich und Health-Endpunkt; der Cron setzt aus. Bricht sie ab, endet das nach fünf Minuten. Scheitert das Ein- oder Ausschalten, warnt der Workflow nur. **(4) Newsletter bei neuer Konto-Adresse** (O-60): Hat die Person die neue Adresse selbst bestätigt, zieht der Eintrag sofort um. Hat das Team sie eingetragen, bekommt sie eine Bestätigungsmail, und bis zum Klick geht der Newsletter an die alte; eine weitere Änderung ersetzt die offene Nachfrage. Steht die neue Adresse schon im Newsletter, werden beide zusammengeführt: Jede Liste, die an einer von beiden bestätigt war, bleibt bestätigt. **(5) Alte und neue Adresse:** Abmeldelinks aus Mails an die frühere Adresse gelten weiter, nennen die neue aber nicht; die Nachfrage an der neuen Adresse nennt die alte nicht. |
| E-105 | Code verschlanken vor dem Symposium (AP-30, 30f) | Admin 2026-12-28, Wahl auf der Karte „Alles jetzt, soweit Dateien frei sind“: 30f kommt vor statt nach dem Symposium. **(1) Aufteilung:** Teil 1 Abfragen und toter Code; Teil 2 doppelte Abläufe (Mails, Login, Plätze, Sicherung), Protokoll, Tabellenprüfungen, große Funktionen; Teil 3 alles in den Dateien der visuellen Änderungen, nach deren Merge. **(2) Akteur (K-b):** wie im Review empfohlen immer ausdrücklich als `$durch` übergeben; der Standardwert `akteur()`, den es im Code nie gab, entfällt. **(3) Frisch bleiben** Platzzahlen, Kapazität und Fristen unter der Platzsperre, Rechte der Team-Konten und Passkeys: Sie werden nicht für die Anfrage gemerkt. |
| E-103 | Restliche Fehler: Regeln (AP-30, 30g) | Admin 2026-12-28 „Teil 1 wie vorgeschlagen“. **(1) Zwei Teile:** Fehler ohne Datenbank-Migration vor dem Symposium; Archiv der Mailings, Datenschutz-Job und Wartungsseite bei einer Auslieferung danach. **(2) Neue Adresse eines Kontos** (über „Mein Konto“, einen Link oder durch das Team) gilt für alle seine Anmeldungen, auch früherer Veranstaltungen; anonymisierte hängen an keinem Konto mehr. Gehört die Adresse in einer dieser Veranstaltungen schon jemand anderem, bleibt alles, wie es war. **(3) Dozierende** gelten für alle Veranstaltungen: ändern dürfen alle im Team, löschen nur, wer alle Veranstaltungen bearbeiten darf, in deren Programm die Person steht. **(4) CSV:** Die EFN bleibt dort eine Zahl ohne Schutz vor Excel (Review Teil B Nr. 7); für Excel gibt es den xlsx-Export. **(5) Newsletter** (Admin 2026-12-28 „Newsletter zieht mit“, O-60): Bei einer neuen Konto-Adresse zieht auch der Eintrag im Newsletter mit; umgesetzt mit Teil 2. |
| E-108 | Aussehen der Mails mit Kopfbild (AP-33) | Admin 2026-12-28 „irgendwie sieht die Mail noch nicht richtig gut aus. Kannst du die nochmal neu designen?“. Drei Entwürfe (A Briefbogen, B Titelfläche, C mit Bild), gewählt **C**, Umfang freigegeben. **(1) Rahmen** für alle automatischen Mails, Mailings und Newsletter: Dachmarke als Text mit Farbbalken, Kopfbild, Überschrift, Inhalt, kurzer blauer Fuß. **(2) Kopfbild** eingebettet, nie nachgeladen (ändert E-102 (3) für Mails: kein Logo, aber ein Bild). **(3) Knopf** kompakt, auf dem Handy volle Breite; Ersatzadresse klein vor dem Gruß. **(4) Block** auf Orange 30 % für Frist oder Datum und Ort. **(5) Textfassung** bleibt inhaltlich gleich. **(6) Bilder austauschbar** (Admin 2026-12-28): Titelbild und unteres Bild der Startseite sowie Kopfbild der Mails, je als Standard und je Veranstaltung; es gilt das Bild der Veranstaltung, sonst der Standard, sonst das mitgelieferte. Ohne eigenes Mail-Bild gilt ein Ausschnitt des Titelbilds. Konto-, Team- und Newsletter-Mails nehmen den Standard; das gezeichnete Vorschaubild übernimmt das Titelbild. Beschreibung für Screenreader je Bild | Admin 2026-12-28 |
| E-110 | Infoplakette bei Dozierenden (AP-35) | Admin 2026-12-29: „Ein Hover über den Dozierenden soll eine Plakette mit Infos zu diesem zeigen.“ Entwurf zum Ausprobieren, dann „Ja, so umsetzen“. **(1) Inhalt:** Foto (sonst Anfangsbuchstabe), Name, Funktion, Kurzbio, „Auch im Programm“ mit den weiteren Punkten der Person; was fehlt, entfällt. Keine neuen Eingaben. **(2) Ab 760 px** steht sie am Namen: beim Überfahren, per Klick, mit der Tastatur; Escape schließt. **(3) Darunter** gibt es kein Überfahren: Ein Tipp auf den Namen öffnet sie am unteren Rand. **(4) Popups** der Programmpunkte bleiben; dort steht die Person schon ausführlich, die Plakette gibt es nur bei Terminen mit anderer Leitung. **(5) Nur der Name** ohne Plakette, wenn weder Funktion, Kurzbio noch Foto hinterlegt sind. Bei der Umsetzung festgelegt: Im Zeitraster bleibt der Name Teil des Balkens, der das Popup öffnet; mehrere Namen stehen untereinander | Admin 2026-12-29; letzter Satz aus der Umsetzung |
| E-107 | Team-Bereich übersichtlicher: Seitenleiste, Popups, feste Knopfzeile (AP-31) | Vier Rückmeldungen des Admins 2026-12-28, Entwürfe zum Durchklicken als Artifact. **(1) Menü:** Seitenleiste (Variante C, auf einer Karte gewählt); kehrt E-85 um, wo sie verworfen war, und ändert E-54 (4). Zeitpunkt: Karte „Sobald fertig“ (Admin 2026-12-28), also auch vor dem Symposium; ebenso (5). **(2) Einstellungen** (Admin: „sollten die einzelnen Kacheln auch als Kacheln erkennbar sein. Beim Bearbeiten bitte als Popup öffnen, damit sich nicht alles verschiebt“): Kacheln mit Rahmen und Kopfzeile auf Sand, Bearbeiten im Popup; ändert E-70 (8). **(3) Programmpunkt** (Admin: die Zeile soll beim Scrollen stehen bleiben, „Speichern“ sich bei Änderungen farblich verändern): feste Knopfzeile; „Speichern“ mit Änderungen orange gefüllt, dazu der Text „Noch nicht gespeichert“ (Farbe aus dem Entwurf, vom Admin noch nicht eigens bestätigt). Bewusste Ausnahme von E-102 (9), wo Orange im Team-Bereich nur Linie ist; Rot bleibt Fehlern und Löschen vorbehalten. **(4) Rückfrage** „Änderungen verwerfen?“ beim Schließen mit Änderungen. **(5)** Einfachere Maske für den Programmpunkt (Admin: „da ist viel Erklärtext und es ist recht unübersichtlich. Das hätte ich gerne einfacher, intuitiver und übersichtlicher.“): zuerst die Art wählen, Felder in Gruppen, seltene Angaben zugeklappt, Vorschau über einen Umschalter im Kopf, keine Erklärtexte unter den Feldern. **(6)** Wahl der Art nach Zusammengehörigkeit (Admin 2026-12-29: „Kannst du das irgendwie sinnvoller sortieren / nach Typ - Übergeordnet & untergeordnet?“ und „Offene Station unter Workshops, sonst passt es“): Block auf Fläche, darunter eingerückt die Arten, die üblicherweise hineinkommen, mit „Im Block oder einzeln“; Pause / Info für sich. Dass Vorträge auch in einen Workshop-Block passen, zeigt die Auswahl nicht. |
| E-106 | Programm der Startseite in Kapiteln (AP-32) | Admin 2026-12-28 mit Bildschirmfoto: „da gibt es wenig visuelle Anker, es ist viel einfach Weiß und Text“. Drei Entwürfe (A Kapitelbänder, B und C verworfen), Admin: „Variante A nehmen wir so“. Ersetzt E-93 und ändert die Darstellung aus E-94. **(1) Kapitel** entstehen aus der Gliederung, ohne neue Eingaben: aufeinanderfolgende Vorträge, Fallbesprechungen und Vortragsblöcke (Blau), je Workshop-Block eines (Orange; nur mit Stationen Sand; nur mit Vorträgen Blau), Workshops und Stationen ohne Block je eines. **(2) Pausen** gehören nur zwischen zwei Vorträgen zum Kapitel, sonst stehen sie ohne Band. **(3) Zeile im Band:** gemeinsamer Ort der Vorträge („Ort: …“) bzw. „Workshops mit Anmeldung“, „Offene Stationen, ohne Anmeldung“; der Ort entfällt dann in der Zeile. **(4) Vortragsblock** als Fläche ohne eigene Zeit („das verwirrt nur“); Kürzel darin orange wie überall, deshalb Titel mit 19 px (Kontrast); Linie oben und Abstand unten trennen zwei Blöcke. **(5) Workshop-Felder** nennen die Startzeit. **(6) Reihenfolge:** Beginn, Ende, Titel, auch im Tagesplan. **(7) Vorschau eines Punkts** ohne Band, außer beim Workshop-Block. **(8) Überschriften:** Band h3, Zeilen und Titel des Vortragsblocks h4, Vorträge darin h5. **(9) Alle Bänder ohne Zeit** (Admin 2026-12-28 nach dem Release, erst zu „Vorträge“, dann zu den übrigen: „die Zeiten sollen auch nicht mehr bleiben. Aber bei Freies Üben muss zumindest irgendwie die Startzeit erkannt werden können“). Vorträge und Workshop-Felder nennen ihre Zeit selbst, der Balken einer Station jetzt auch: Beginn fett, dann Ende und Ort | Admin 2026-12-28; (2), (3) im Wortlaut, (7) und (8) aus der Umsetzung |
| E-95 | Neues Designsystem, altes Design als Archiv (AP-26 bis AP-29) | Admin 2026-12-23: „Wir müssen fürs Wintersymposium ein neues Designsystem entwerfen“; das alte soll abrufbar bleiben, das neue ins selbe Repo. **(1) Altes Design „Plakat“ (Variante A, E-36): nur Archiv** unter `docs/designsystem/alt-plakat/` (seit E-113 im Branding-Repo), nicht umschaltbar in der App (zwei Designs müssten bei jeder Änderung doppelt gepflegt und geprüft werden). **(2) Git-Tag `design-alt-plakat`** auf den letzten Stand vor dem neuen Designsystem (Commit `7242099`); löst keine Auslieferung aus (nur Tags mit `v`). **(3) Zentral definiert:** drei Ebenen – Werte (Farben, Schriftgrößen, Abstände, Rundungen) an einer Stelle für Website, Mails und PDF; Bausteine je genau einmal mit festen Varianten; Seiten setzen nur Bausteine zusammen, ein Test stellt das sicher. Grenze: Besondere Teile wie das Programmraster werden nicht in Standardbausteine gezwungen; ein anderer Seitenaufbau bleibt Arbeit an der Seite. **(4) Marke [Marke] bleibt vorerst.** Name und Logo können sich später ändern, deshalb liegen auch sie zentral. **(5) Reihenfolge:** Archiv → Bausteine ohne sichtbare Änderung → neues Design → Umstellung. Bis zur Umstellung bleibt E-64 (1) gültig: `site.css` ist die verbindliche Vorlage | Admin 2026-12-23 |
| E-94 | Vortragsblock im Programm (ohne AP) | Admin 2026-12-22: „eine Art ‚Vortragsblock‘ … ähnlich dem Workshop-Block aber einer dann vertikalen Darstellung der unterkategorisierten Vorträge. Also quasi eine Art ‚Überschrift‘ für ein paar Vorträge.“ Anlass: Auf Produktion diente ein Workshop-Block als Notbehelf; sein Ende lag vor dem Ende der Vorträge, im Zeitraster blieben zwei Zeilen leer. Entwürfe im Canvas „Vortragsblock im Programm“ (A Kasten wie beim Workshop-Block, B Überschrift mit Klammer, C farbiges Band); Admin: **Variante A**, Umfang wie vorgeschlagen: **(1)** eigener Typ mit Titel und optionalem Untertitel, nur für Vorträge und Fallbesprechungen; **(2)** Zeit automatisch aus erstem und letztem Vortrag; **(3)** Zuordnen wie bisher (Ziehen oder Auswahl beim Vortrag); **(4)** Untertitel, Dozierende und „Infos“ je Vortrag direkt sichtbar; **(5)** vorhandener Block umstellbar, Zuordnungen bleiben. Aus der Umsetzung: Vorträge im Vortragsblock gehören zur Hauptspur (rücken beim Ziehen nach) und auf der Bescheinigung zum Plenum | Admin 2026-12-22 |
| E-93 | Programm auf der Startseite im Kasten (ohne AP) | Admin 2026-12-17 mit Bildschirmfoto der Startseite: „Sollen wir das Programm vielleicht doch einrahmen? Das steht einfach nur so auf dem Hintergrund und ist nicht wirklich hervorgehoben.“ Mockup mit drei Varianten (A Kasten um das ganze Programm mit Akzent oben, B Karte je Programmpunkt, C Band über die volle Breite mit Zeitleiste). **Variante A:** Zeile, Überschrift und Liste im vorhandenen `.kasten.akzent-kasten` (keine neue Klasse, Akzentfarbe der Seite); im Kasten die Trennlinien zwischen den Punkten in `--linie-hell`, der letzte Punkt ohne Abstand unten; Workshop-Raster und -Zeilen im Kasten auf `--bg` (sonst gleiche Fläche wie der Kasten), unter 760 px Kastenrand 16/12 px. Gilt für Startseite und Programm-Vorschau im Team-Bereich; der Kasten erscheint auch, wenn Zeile und Überschrift leer sind | Admin 2026-12-17: „Variante A umsetzen“ |
| E-92 | Adresse des Orts getrennt vom angezeigten Ort (ohne AP) | Admin 2026-12-10 nach E-91: Der lange Ort mit Adresse („Vortragssaal, Ärztehaus am Klinikum Kempten, Robert-Weixler-Str. 48 a, 87439 Kempten“) bricht in den Eckdaten der Startseite in sechs Zeilen um; Ort für Google und angezeigter Ort sollen getrennt sein, **je Veranstaltung**. **(1)** Drei neue Felder in den Grunddaten: Straße und Hausnummer, PLZ (fünf Ziffern), Stadt – nur zusammen oder alle leer. „Ort“ bleibt der kurze Text für Startseite, Linkvorschau, Mails und Bescheinigung. **(2)** Google: `location.name` = Ort, `address` als `PostalAddress` mit Land fest `DE` (Ausnahme von R-11 mit Begründung: Google empfiehlt das Land, ein eigenes Feld wäre übertrieben); ohne Adresse wie bisher der Ort-Text; ohne Ort-Text, aber mit Adresse dient die Adresse als Name (dann kein Hinweis „ohne Ort“). **(3)** Startseite: unter dem Ort in den Eckdaten der Link „Route planen“ (Google-Maps-Suche mit der Adresse, neuer Tab, keine eingebettete Karte), nur mit vollständiger Adresse. **(4)** Mails: die Anmeldungsübersicht (Bitte um Bestätigung, Bestätigt, Geändert, Platz erhalten, Angebot abgelaufen) nennt unter „Datum“ die Zeile „Adresse: …“. **(5)** „Organisationsteam“ bleibt bei den Vortragenden (kein Filter, Admin hat es sich anders überlegt) | Admin 2026-12-10: „Drei Felder“, „Kartenlink und Mail“, „Nicht herausfiltern“, „die Adresse muss ja eigentlich auf Veranstaltungsebene festgelegt werden“; Land DE und Adresse in allen Mails mit Übersicht: „Passt so, bitte umsetzen“ |
| E-84 | Veranstaltungen beim Anlegen eines Team-Kontos | Wunsch des Admins 2026-12-02, Mockups mit drei Varianten (Baum, Karten, Aufklappbar) als Artifact: **(1)** Beim Anlegen eines Admin-Kontos werden die Veranstaltungen gleich mit gewählt; dasselbe Feld steht im Dialog „Veranstaltungen …“. **Variante C (Aufklappbar)**: je Reihe eine Zeile mit Haken für die ganze Reihe (ohne Aufklappen, Kommentar des Admins) und Knopf mit Stand zum Aufklappen ihrer Veranstaltungen, am Ende „Ohne Reihe“. **(2)** Haken an der Reihe hakt ihre Veranstaltungen gesperrt mit an (1a). **(3)** Bei Rolle BetreiberIn entfällt das Feld (sehen immer alle). **(4)** Nichts vorgewählt; ohne „Alle“ oder eine Reihe/Veranstaltung wird nicht gespeichert (3b; gilt auch im Dialog). **(5)** Abgeschlossene Veranstaltungen fehlen in der Auswahl; Rechte daran bleiben beim Speichern erhalten und werden im Dialog genannt. **(6)** Reihen ohne laufende Veranstaltung bleiben wählbar (künftige und Newsletter). **(7)** Direkte Änderung ohne eigenes AP, ein PR. **Umsetzung:** `feld_va_rechte()` (formular_lib), `va_rechte_auswahl()`, `va_rechte_pruefen()`, `va_rechte_abgeschlossen()` (veranstaltung_lib), `assets/rechte.js`, CSS-Klassen `va-rechte-*` im Komponentenblatt. Ersetzt die flache Liste aus E-71 (3) in der Darstellung; das Rechtemodell bleibt. | Admin 2026-12-02 |
| E-83 | Passwort vergessen bei noch nicht fertigen Konten | „Passwort vergessen“ schickt auch dann eine Mail, wenn das Konto noch nicht fertig ist: **(1)** offene Team-Einladung (kein Passwort) → Einladung mit frischem Einrichtungslink, der alte verfällt; **(2)** unbestätigtes Teilnehmenden-Konto → Bestätigungslink neu, danach Passwort festlegen. Gesperrte Konten bekommen weiter nichts. Die Meldung bleibt für jede Adresse gleich (R-03), nennt aber alle Fälle. Ein neu geschickter Bestätigungslink hält das unbestätigte Konto bis zu seinem Ablauf (Aufräumen prüft gültige Links) | Admin 2026-11-29: „Was passiert, wenn jemand ein neues Passwort anfordert, der dem Einladungslink noch nicht gefolgt ist? Da kommt glaube ich keine Mail und kein Hinweis“; Vorschlag 1 und 2: „ja, setz das um“ |
| E-82 | Team-Konten löschen, Name im Protokoll | **(1)** BetreiberInnen löschen unter Team-Konten → „Bearbeiten“ ein Team-Konto oder eine nie eingerichtete Einladung; nicht das eigene, und es bleibt immer eine aktive BetreiberIn. **(2)** Kein Sperren vorher nötig. **(3)** Eingerichtete Konten (mit Passwort) bestätigt man mit dem eigenen zweiten Faktor, offene Einladungen nur mit dem Dialog „Ja, löschen“. **(4)** Das Protokoll **speichert den Namen** der handelnden Person in jedem Eintrag (Spalte `wer`, Altdaten per Migration nachgetragen); nach dem Löschen zeigt es den Namen mit „(gelöscht)“ – **für alle Konten gleich**, auch Teilnehmende (das Protokoll ist nur fürs Team sichtbar und wird nach 14 Monaten gelöscht, E-59). Im Text bleiben nur Nummern (R-02). **(5)** Hat das Konto eine Anmeldung zur aktuellen Veranstaltung, **wählt man beim Löschen**: behalten (ohne Konto) oder mit stornieren (das Team auch nach dem Stichtag). **(6)** Keine Mail an die Person (auch keine Storno-Mail). **(7)** Keine Frist zum automatischen Löschen offener Einladungen. Zweiter Faktor, Passkeys, Links und Rechte gehen mit dem Konto (Fremdschlüssel; für `konto_veranstaltung` neu) | Admin 2026-11-29: „Kann man Teamkonten löschen? … die Funktion brauchen wir noch. Auch noch nicht aktivierte Konten“; Antworten 1 ja, 2 nein, 3 nur Bestätigung, 4 a, 5 wählen beim Löschen, 6 keine Mail, 7 keine Frist; Name im Protokoll „für alle gleich“ |
| E-81 | Selbst prüfen | Claude prüft alles, was es selbst prüfen kann: lokal, auf Staging mit den festen Testkonten (Zugangsdaten aus Umgebungsvariablen `SYMPOSIUM_*` der Cloud-Umgebung, nie im Chat) und auf Produktion ohne Anmeldung. Der Admin prüft nur, was Claude nicht kann (echte Geräte und Apps, Postfächer, Hoster, GitHub). Regel in `CLAUDE.md` | Admin 2026-11-02: „Du hast doch Zugang über Testkonten, prüf bitte selbst und schreib das als Regel in CLAUDE.md, dass du alles, was du prüfen kannst, selbst prüfst“ |
| E-80 | Kopf-Logo ohne Unterzeile | Links oben steht künftig das Logo **kompakt** (Bildzeichen und „[Marke]“, ohne „Fortbildung Notfallmedizin“) in Lila bzw. Signalrot negativ, aus `chodid/zina-branding` (`1 Logo/Bildschirm und Office/[Marke]_Logo_kompakt_negativ-*.svg`). Fußzeile, Mails und PDFs bleiben unverändert | Admin 2026-11-02: „ändere das Bild links oben generell in die Version ohne den Text Fortbildung Notfallmedizin, weil man diesen kaum lesen kann“; Branding-README: kompakt „überall, wo die Unterzeile zu klein würde“ |
| E-79 | Icon je Veranstaltung | Unter den Einstellungen der Veranstaltung lässt sich ein **Icon** hochladen (quadratisch, mindestens 512 × 512 px). Es **ersetzt das Logo links oben** auf den Seiten dieser Veranstaltung (Variante a), ist deren **Favicon** und App-Symbol und steht mittig auf Nachtblau im **Vorschaubild** geteilter Links. Ohne Icon bleibt alles wie bisher (Logo, [Marke]-Favicon, Standard-Vorschaubild). **Nur PNG** (auch mit Transparenz), nicht SVG: Die App liefert hochgeladene Dateien nie im Original aus, sondern schreibt sie neu (bild_lib, V-12); eine SVG kann Skripte enthalten und lässt sich ohne Zusatz-Software nicht sicher umwandeln | Admin 2026-11-02 (21-F3 bis 21-F5): Upload (c) „dann als generelles Icon links oben … eigenes Icon je Veranstaltung“, Stelle (a) Logo ersetzen, auch als Favicon „ja“, Format „passt“ (vorgeschlagen PNG oder SVG; SVG bei der Umsetzung aus Sicherheitsgründen gestrichen, dem Admin gemeldet) |
| E-78 | Linkvorschau und Suchmaschinen | **Linkvorschau** (Open Graph, Twitter-Karte) und **Suchmaschinen-Angaben** (Titel, Beschreibung, `canonical`, strukturierte Daten schema.org „Event“, `sitemap.xml`, `robots.txt`) entstehen **automatisch** aus den Einstellungen der Veranstaltung (Name, Auflage, Datum, Zeit, Ort, Art, CME) – **keine** Felder zum Überschreiben. Öffentliche Seiten (Startseite der Veranstaltung, Anmeldung, Newsletter, Impressum, Datenschutz) bekommen die volle Vorschau; persönliche und interne Seiten (Meine Anmeldung, Einmal-Links, Konto, Login, Team-Bereich) nur eine allgemeine ohne Namen oder Inhalte. Standard-Vorschaubild 1200 × 630: lila Bildzeichen auf Nachtblau (Motiv mittig für WhatsApps quadratischen Zuschnitt, wie Kaneo `gen-em/server-infrastruktur` E-148). `sitemap.xml` und Freigabe in `robots.txt` folgen dem Suchmaschinen-Schalter (E-76 (3)); die Vorschau wirkt unabhängig davon | Admin 2026-11-02 (21-F1, 21-F2): „A&B“ (Vorschau und Suchmaschinen); „automatisch als Standard, nichts zum Überschreiben (warum sollten wir das tun?)“ |
| E-77 | README, Bilder und Lizenz | Admin 2026-11-02: Die README soll zeigen, wofür die Software genutzt werden kann, welche Funktionen sie hat, mit Beispielbildern in neutralen Texten (kein [Marke]), und die Lizenz in klarer Sprache erklären. **(a) Logo auf den Bildern: Variante A** – ein Aufnahme-Skript (`tools/browser/readme_bilder.js`) lädt den Beispieldatensatz in neutraler Fassung (`beispieldaten_neutral()`) und ersetzt Logo und fest eingebaute Markennamen nur im Bild; am Code der App ändert sich nichts. Logo und Name als Einstellung (B) bzw. ein neutrales Farbschema (C) sind nicht Teil davon. **(b) Lizenz:** Code AGPL-3.0, © Philipp Chadid; Logo und Name „[Marke]“ sind ausgenommen und bei eigener Nutzung zu ersetzen; fremde Bestandteile mit Lizenz aufgeführt. **(c)** README nur auf Deutsch; Sicherheitslücken privat über GitHub („Report a vulnerability“, vom Admin einzuschalten), dazu `SECURITY.md`; Bilder: Startseite (Desktop und Handy), Programm, Anmeldung mit Workshop-Wahl, Meine Anmeldung, Team-Übersicht, Programm-Pflege, Statistik, Mailing-Editor, Teilnahmebescheinigung. **Zusätzlich in der README (Vorschlag, bestätigt):** Voraussetzungen, Installation in Kürze, Datenschutz und Sicherheit, Grenzen, Doku-Links. **Status:** umgesetzt 2026-11-02 (T-348, T-349). **Probleme:** (1) Spalten mit Zeichensatz ascii (Tokens) ließen sich nicht mit Text-Parametern vergleichen → nur utf8mb4-Spalten neutralisieren. (2) Die Mail-Vorschau im iframe zeigte das Logo als Bild → das Skript ersetzt auch Bilder im iframe und prüft dessen Inhalt mit. (3) Die Übersicht zeigte „Cron noch nie gelaufen“, die Statistik nur einen Punkt → das Skript lässt die Jobs einmal laufen und verteilt die Bestätigungen der Beispiel-Anmeldungen auf die Wochen davor (nur in der Testdatenbank). (4) Die Bescheinigung trägt die Bildmarke als Bild im PDF → im Bild mit der Papierfarbe überdeckt; der PDF-Text wird auf „[Marke]“ geprüft. | Admin 2026-11-02 |
| E-76 | Release 1.0 und Produktion | Admin 2026-11-01: **(1)** Version 1.0 jetzt, Produktion geht damit online (Variante A): erreichbar, aber ohne Suchmaschinen; die Anmeldung öffnet am 25.11. über die Einstellung „Anmeldestart“. So läuft der Weg per Tag (E-35) vor dem Starttag einmal durch. **(2) Hoster:** Domain, HTTPS, Datenbank, Ordner und Repository-Variable sind eingerichtet; `config.php` (Umgebung `produktion`, ohne Mail-Umleitung und Testkonten) und Cron folgen nach der ersten Auslieferung (betrieb.md Abschnitt 2). **(3) Suchmaschinen-Schalter** unter Betrieb → Betrieb, nur BetreiberInnen, am Anfang aus; nur auf Produktion wirksam, Staging und Entwicklung immer „noindex“. Freigegeben werden nur Startseite (mit den Seiten unter dem Kürzel), Anmeldung, Newsletter, Impressum und Datenschutz; Team-Bereich, Login, Konto und Links behalten „noindex“. Ersetzt den Punkt „noindex aufheben“ aus AP-2 und der Checkliste. **(4)** O-47 und O-48 vor 1.0 mit erledigen (Antworten siehe dort). **(5) Mail-DNS:** laut Admin in Ordnung (beim Hoster schon für einen anderen Server geprüft); weil DKIM und DMARC je Domain gelten, bleibt ein Lauf mit mail-tester.com auf der Checkliste (Testanmeldung mit der Adresse von mail-tester, danach löschen; berichtigt 2026-12-26: Anmeldung, Konto und Newsletter-Formular schicken an diese Domain nichts, weil sie als Wegwerfadresse gilt, der Weg ist „Einladen“ im Team-Bereich unter Newsletter); kein eigener Knopf „Testmail an Adresse“ (Admin 2026-11-01). **(6) Datenschutzerklärung** ist fertig (Admin). **(7)** E-74 (e) (Skript des Hosters an Fehlerseiten) liegt beim Hoster: bekannte Einschränkung K-09. Tests mit echten Geräten (iPhone, Barcode-Scanner, Ausdruck) macht der Admin, Liste im Prüfprotokoll. **Status:** umgesetzt 2026-11-01 (AP-20), seit 2026-11-02 auf Produktion (T-347). | Admin 2026-11-01 |
| E-75 | Passkey direkt abfragen (Adressfeld und Merker) | Admin 2026-11-01 (Variante A+B bestätigt): **(1) A – Passkey im Adressfeld (WebAuthn Conditional UI):** Auf `/einloggen` bietet der Browser beim Tippen ins Feld „E-Mail-Adresse“ die Passkeys der Seite an (`autocomplete="username webauthn"`); ein Tipp plus Gerätebestätigung loggt ein, für Team-Konten und Teilnehmende. Die Abfrage läuft still im Hintergrund (`mediation: "conditional"`). Der Knopf „Mit Passkey einloggen“ bleibt als Ausweichweg; er bricht die stille Abfrage vorher ab (`AbortController`) und holt frische Optionen. **(2) B – Das Gerät merkt sich den Passkey:** Nach einem erfolgreichen Passkey-Login setzt der Browser einen Merker in `localStorage` (`ws-passkey`, nur „zuletzt mit Passkey“, ohne Name oder Adresse; jeder Zugriff in try/catch). Mit Merker geht beim Öffnen von `/einloggen` die Passkey-Abfrage von selbst auf (normale Abfrage, nicht Conditional). Lehnt der Browser das ohne Nutzergeste ab (Safari, iPhone), steht der Knopf hervorgehoben ganz oben; die Abfrage im Adressfeld läuft weiter. **(3) Abbrechen** der automatischen Abfrage löscht den Merker; erst der nächste erfolgreiche Passkey-Login setzt ihn wieder (Admin 2026-11-01). **(4) Ausloggen** löscht den Merker nicht; wer unter „Mein Konto“ → „Passkeys“ den **letzten eigenen Passkey entfernt**, löscht den Merker auf diesem Gerät (Admin 2026-11-01). **(5)** Die Bestätigung mit Passkey als zweiter Faktor nach dem Passwort („Mit Passkey bestätigen“ auf `/einloggen`) bleibt unverändert. **(6) Herausforderungen (Admin 2026-11-01, Vorschlag bestätigt):** Die Sitzung hält je Zweck bis zu 3 offene Herausforderungen, jede gilt einmal und 5 Minuten; die älteste fällt heraus. So machen sich Adressfeld, Knopf und ein zweiter Tab nicht gegenseitig ungültig. Die stille Abfrage beginnt 20 Sekunden vor Ablauf mit frischer Herausforderung neu. **(7) Abbrechen oder blockiert (Admin 2026-11-01, Vorschlag bestätigt):** Beides meldet der Browser als `NotAllowedError`. Kommt die Ablehnung schneller als 1 Sekunde, gilt sie als Blockade durch den Browser (Merker bleibt, Knopf oben); sonst als Abbruch durch die Person (Merker weg). Eine Schätzung über die Zeit, eine sichere Unterscheidung bietet der Browser nicht. **Status:** umgesetzt 2026-11-01, Prüfung auf Staging offen (iPhone/Safari, LibreWolf). **Ergebnis:** `passkey_lib.php` (mehrere Herausforderungen je Zweck, gesucht über die Herausforderung aus `clientDataJSON`), `passkey.js` (Adressfeld, Merker, automatische Abfrage, Knopf oben), `einloggen.php` (`autocomplete`, `data-passkey-direkt` nur, wenn der Server unter der Adresse Passkeys kann), `konto.php` (einmalige Markierung `data-passkey-merker-weg` nach dem Entfernen des letzten Passkeys); Tests T-334 bis T-338. **Probleme:** (a) Chromiums simuliertes Gerät im Browser-Durchlauf beantwortet eine Abfrage im Adressfeld sofort, ein echter Browser wartet auf die Wahl. Lösung: Der Durchlauf schreibt die Abfragen mit und hält die Adressfeld-Abfrage bei Bedarf offen; Blockade und Abbruch werden dort nachgestellt. (b) Unter einer IP-Adresse (Testserver 127.0.0.1) holte die stille Abfrage Optionen, der Server antwortete 400, Chromium meldete das als Konsolenfehler. Lösung: still nur, wenn der Server unter der Adresse Passkeys kann. (c) Lehnt der Server den Passkey bei der automatischen Abfrage ab (z. B. auf dem Server gelöscht, auf dem Gerät noch da), wird der Merker ebenfalls gelöscht, sonst ginge die Abfrage bei jedem Öffnen erneut auf. (d) Das Bestätigen mit Passkey als zweiter Faktor (5) setzt bei Erfolg auch den Merker; Ansicht und Ablauf dort sind unverändert. | Admin 2026-11-01 |
| E-74 | Auswahlfelder ohne Raten, Staging zurücksetzen, Staging durchklicken | Admin 2026-11-01 (nach der Ursache von E-72 (11)): **(1) Gründliche Behebung statt Umgehung:** `feld()` vermutet nicht mehr, ob `optionen` eine Textliste ist; `optionen` ist immer `[wert => text]` (auch bei 0, 1, 2 …), Textlisten (Wert = Text, z. B. Berufsgruppen) kommen als eigene Option `liste`. Grep-Test in `konventionen.php` gegen Listen in `optionen` und gegen das Raten. Der Server weist eine Reihe ab, die keine Nummer ist („Unbekannte Reihe.“), statt still „einzeln“ zu speichern. **(2) Staging zurücksetzen** (Betrieb → Betrieb, nur Staging und Entwicklung, mit Code wie beim Wiederherstellen, vorher Sicherung): Stand wie nach der Installation ohne Beispieldaten und ohne Testkonten. **Es bleiben** die Team-Konten außerhalb der Testdaten (Adresse nicht bei example.org, nicht unter `testkonten`) samt zweitem Faktor, Codes und Passkeys, die Betriebs-Einstellungen, die Hostnamen sowie Impressum und Datenschutz; **die Reihe Wintersymposium bleibt** (mit einer leeren Veranstaltung, wie die Migrationen sie anlegen). Alles andere wird geleert (Veranstaltungen, Programm, Anmeldungen, Teilnehmenden-Konten, Newsletter, Mailings, Protokoll). Wahlweise legt es danach die Testkonten aus der `config.php` neu an. **(3)** Claude klickt Staging nach dem Merge mit den Testkonten durch (alle Funktionen, auch Löschen, Sperren, Wiederherstellen, Mailings; Mails gehen an die Umleitung), berichtet die Fehler und setzt Staging danach zurück; Korrekturen erst nach Bestätigung. **Ergebnis (3), 2026-11-01:** Staging (0.30.3) mit Chromium und Firefox, Handy und Desktop, als Gast, Teilnehmende, Admin und BetreiberIn durchgeklickt; die Reihe wechselt in beiden Browsern. Alle Seiten ohne PHP- und JavaScript-Fehler; Abläufe Anmelden, Workshops, Essen, Storno, Passkey, Newsletter, Dozierende, Programm, Personen, Mailing, Exporte, Sicherung (anlegen, herunterladen, wiederherstellen), Team-Konten, Veranstaltung und Reihe anlegen und löschen, Zurücksetzen funktionieren. **Befunde und Entscheidungen (Admin 2026-11-01):** **(a)** Erstes Speichern einer Kachel meldete „geändert“ (leer gespeicherte Auswahlen aus „Testdaten laden“) → behoben. **(b)** Diagnosezeile zur Reihe im Fehlerprotokoll → entfernt. **(c)** Testkonten ohne Wiederherstellungscodes (roter Hinweis) → Codes beim Anlegen. **(d)** Status-Seite warnt „Proxy, Ratenschutz zählt alle zusammen“ → offen: die Prüfung bewertet nur die Anfrage, mit der man die Seite öffnet; Claudes Anfragen laufen über einen Proxy der Sandbox, der Befund kann daher von Claude stammen – der Admin prüft die Status-Seite im eigenen Browser. Ergebnis: Warnung auch dort (Admin 2026-11-01). Nächster Schritt (bestätigt, in 0.30.5): Details der Zeile Umgebung zeigen ohne Adressen, ob die Absenderadresse intern ist, ob X-Forwarded-For da ist und ob die Absenderadresse dessen letzter Eintrag ist. Danach je nach Befund: Fehlalarm → Prüfung anpassen; Proxy vor dem Webserver → Ratenschutz nimmt die Adresse aus der Kopfzeile, nur wenn die Anfrage vom Proxy kommt. **Ergebnis (Admin 2026-11-01, Staging 0.30.5):** intern nein, X-Forwarded-For vorhanden (1 Eintrag), Absender = letzter Eintrag ja → Fehlalarm, der Ratenschutz sieht die echten Adressen. Prüfung angepasst (0.30.6): Warnung nur bei interner Absenderadresse oder wenn sie nicht dem letzten Eintrag entspricht. Offen bleibt nur, ob der Hoster eine von außen mitgeschickte Kopfzeile verwirft (der eine Eintrag spricht dafür). **(e)** Der Hoster hängt an Fehlerseiten (403/404) ein Skript an (Cookie `_lcp3`), die CSP blockiert es → Admin fragt beim Hoster nach. **(f)** „ohne Mail an die Person“ gilt je Aktion (Anlegen, Bearbeiten, Storno haben je einen Haken) → erklärt, so gewollt (Admin 2026-11-01). **(g)** Einmal „Mail 60: Verbindung abgebrochen (erwartet 334)“ bei mehreren Mails kurz hintereinander; die Mails kamen an. **Status:** (1), (2) und (3) umgesetzt 2026-11-01; (d) geklärt und behoben (0.30.6); (e) offen beim Admin (als K-09 festgehalten, E-76 (7)) | Admin 2026-11-01 |
| E-73 | Browser-Durchlauf: Abbruch und Teilwiederholung | Admin 2026-11-01 (Vorschlag bestätigt; Anlass: Firefox-Abbruch beim vollen Lauf für E-72, danach musste alles neu laufen; Vorbild Prüfstand von NAdoku: je Engine ein eigener Lauf, Bericht mit Code-Stand): **(1)** Ein Abbruch stoppt nur die betroffene Engine; er zählt als Fehler mit Seite und Zeile, die übrigen Engines laufen weiter. **(2)** `ergebnis.json` im Ausgabeordner: je Engine grün, rot oder abgebrochen, Zahlen, Engine-Version, Code-Stand. **(3)** `WS_WIEDERHOLEN=<ordner>` fährt nur die roten oder abgebrochenen Engines neu und führt die Ergebnisse zusammen; geänderte Dateien seit dem alten Stand stehen im Bericht. **(4)** Feiner als je Engine nicht: die Abläufe einer Engine bauen aufeinander auf. **(5)** Regel: Eine Teilwiederholung zählt als Stufe 3 (R-12, E-62), wenn seitdem nur der Fehler behoben wurde; im PR und Prüfprotokoll so benannt. Sonst voller Lauf. **Status:** umgesetzt 2026-11-01 | Admin 2026-11-01 |
| E-72 | Rückmeldungen nach AP-18/AP-19 (Staging) | Admin 2026-11-01: **(1)** Seite „Startseite“: „Speichern“ schwebt, damit man zwischenspeichern kann, ohne herunterzuscrollen. **(2)** Vorschau vergrößern: Zoom-Auswahl (Einpassen, 50/75/100 %) **und** „Groß ansehen“. **(3)** Der Hinweis zur Größenstufe des Titels entfällt („egal, in welcher Größe“); die Warnung bei Trennung ohne Trennstelle und der Hinweis „Kachel leer“ bleiben. **(4)** Die Überschrift „Merke · Fortbildungspunkte“ ist bearbeitbar (leer: Kasten ohne Überschrift). **(5)** „Abbrechen“ schließt die Kachel der Einstellungen. **(6)** Mailing an Newsletter-Listen: newsletter@ vorausgewählt, wenn eingerichtet, sonst Hinweis. **(7)** „[Marke]“ hervorgehoben und oben in allen Listen („der große Newsletter“); im Mailing-Editor sieht jedes Konto nur die Listen, für die es freigeschaltet ist (bestätigt O-52). **(8)** Dozierenden-Liste mit Suche (Name, Funktion). **(9)** Komponentenblatt raus aus der Navigation, bleibt unter `/team/komponenten` (Variante a; E-64 (1) gilt weiter). **(10)** Feste Testkonten (BetreiberIn, Admin, Teilnehmende) nicht im öffentlichen Repo, sondern über die `config.php` von Staging (R-10); damit kann Claude Staging im Browser prüfen. **(11)** Reihe sprang auf Staging beim Speichern auf „einzeln“ zurück (LibreWolf, 0.30.1, kein Protokoll, kein Fehler); lokal in Chromium und Firefox nicht nachstellbar – Diagnose eingebaut (Meldung nennt die Reihe, Grund im Fehlerprotokoll), erneute Prüfung auf Staging. **Ursache gefunden 2026-11-01 (live auf Staging nachgestellt, Chromium):** nicht der Browser – die Optionen trugen den Namen statt der Nummer der Reihe (`value="Wintersymposium"`), weil `feld()` die Schlüssel 0, 1, 2, 3 (einzeln + drei Reihen, deren Nummern zufällig alphabetisch lagen) für eine Textliste hielt; der Server las „Wintersymposium“ als 0 = einzeln. Lokal lagen die Nummern anders (0, 2, 1). Behoben mit E-74. **Status:** umgesetzt 2026-11-01, Ursache in E-74 behoben, Staging offen | Admin 2026-11-01 |
| E-71 | Veranstaltungsreihen und Newsletter (AP-19) | Antworten des Admins 2026-11-01: **(1) Begriffe:** **Dachmarke** = [Marke] (heute Einstellung „Name der Reihe“, E-67), **Veranstaltungsreihe** = z. B. Wintersymposium über alle Jahre, **Veranstaltung** = eine Ausgabe (Wintersymposium 2027). **(2) Reihe als eigenes Objekt** (Variante A von drei: A eigenes Objekt, B gleicher Kurzname, C Liste von Hand): Jede Veranstaltung gehört zu einer Reihe oder ist einzeln; „Als Kopie anlegen“ übernimmt die Reihe. **(3) Admin-Rechte auch je Reihe** (erweitert E-60): eine freigeschaltete Reihe umfasst auch ihre künftigen Veranstaltungen. **(4) Newsletter:** je Reihe ein Newsletter mit Infos nur zu dieser Reihe – die Liste entsteht automatisch beim Anlegen der Reihe; dazu der allgemeine Newsletter **[Marke]** mit Auswahl **Klinik / Präklinik / beides**. **(5) Zielgruppe je Veranstaltung** (Klinik, Präklinik, beide); ein [Marke]-Mailing zu einer Veranstaltung geht automatisch nur an die passenden Interessen. **(6) Anmeldung:** zwei getrennte Häkchen – Newsletter der Reihe und [Marke] mit Klinik/Präklinik –, die Interessen vorausgewählt nach Berufsgruppe. **(7)** Das Formular „Newsletter bestellen“ zeigt **alle** Reihen-Newsletter. **(8) Bestand:** Es gibt noch keine Abonnements; nichts zu übernehmen. Entschieden (Admin 2026-11-01, wie vorgeschlagen): O-50 bis O-54. **Vor der Umsetzung geklärt (Admin 2026-11-01, wie vorgeschlagen):** **(9)** Die bestehende Liste „[Marke]“ wird fest der Newsletter der Dachmarke (mit Interessen); vorhandene Abos bekommen „beides“. **(10)** Listen ohne Reihe (z. B. intern) bleiben als „weitere Listen“ anleg- und versendbar, nur von BetreiberInnen. **(11)** Die Beschreibung der Reihe ist zugleich die öffentliche Beschreibung ihrer Liste (ein Feld). **Nach der Umsetzung bestätigt (Admin 2026-11-01):** **(12)** Die Reihe einer Veranstaltung ändern nur BetreiberInnen; Admins ändern die Zielgruppe. **(13)** „[Marke]“ bei der Anmeldung ohne gewähltes Interesse: Es gilt die Vorauswahl der Berufsgruppe, keine Fehlermeldung. **Status:** mit AP-19 umgesetzt 2026-11-01, Staging offen | Admin 2026-11-01 |
| E-70 | Startseite mit Vorschau, Einstellungen als Übersicht (AP-18) | Antworten des Admins 2026-11-01 (Mockup als Canvas, Admin 2026-11-01: liegt beim Admin und wird der Umsetzungs-Instanz als Link gegeben): **(1)** Die Startseite bekommt wieder eine **eigene Seite „Startseite“ unter Verwaltung** mit Vorschau; die Einstellungen verlinken dorthin (ändert E-68 (2)). **(2) Felder je Veranstaltung:** Zeile über dem Titel (leer: Dachmarke · Kurzname), **Titel** (leer: Name der Veranstaltung; ändert E-68 (1)), Untertitel, Sticker, Zeile und Überschrift von „Worum es geht“, drei Kacheln, Zeile und Überschrift des Programm-Abschnitts (bisher fest „Programm“ / „Der Abend im Überblick“), Merke · Fortbildungspunkte. **Leer = nicht angezeigt**, kein Ein/Aus, keine wählbare Reihenfolge. **Eckdaten** (aus den Einstellungen) und **Newsletter-Hinweis** bleiben fest. **(3) Lila nur im Titel**, über einen Knopf „Lila“ im Editor (markiertes Wort); ohne Markierung gilt die Regel aus E-68 (erstes Wort weiß, Rest lila). **(4) Größe vor Trennung:** Die Titelgröße richtet sich in Stufen nach dem längsten unteilbaren Teil, nie unter eine Mindestgröße; ein Knopf **„Trennstelle“** macht ein Wort an dieser Stelle teilbar (getrennt wird dort mit Strich, nur wo die Zeile zu schmal ist); passt ein Wort ohne Trennstelle selbst in der Mindestgröße nicht, trennt der Browser und die Vorschau warnt (ersetzt E-68 (3)). **(5)** Keine Titel-Varianten. **(6) Vorschau:** die echte Startseite mit den noch nicht gespeicherten Werten; Gerätewahl **Desktop · Handy · Tablet**, Desktop vorausgewählt; auf breitem Bildschirm rechts neben dem Formular, schmaler darunter aufklappbar; Hinweise über der Vorschau (z. B. Trennung im Titel, leere Kachel); gespeichert wird erst mit „Speichern“. **(7) Ohne aktuelle Veranstaltung** zeigt der Kopf die Dachmarke statt eines Standardnamens, und „Programm“ in der Navigation ist ausgeblendet. **(8) Einstellungen als Übersicht (Variante B):** je Gruppe eine Kachel mit Zusammenfassung des Stands, „Bearbeiten“ klappt die Gruppe auf, gespeichert wird je Kachel; eine Kachel „Startseite“ mit Mini-Vorschau und Link. Verworfen: A (Sprungleiste), C (Reiter). Entschieden: O-49 (Handy in der schmalen Ansicht). **Status:** mit AP-18 umgesetzt 2026-11-01, Staging offen | Admin 2026-11-01 |
| E-69 | Vereinheitlichung vor neuen Seiten (AP-17) | Admin 2026-11-01: **(1)** Die Vereinheitlichung aus dem Review (AP-R3 bis AP-R9) wird **ein Paket AP-17**, in Unterpunkten durchgearbeitet; Aufteilung in mehrere PRs nur, wenn es wirklich nötig wird. **(2)** AP-17 kommt **vor** dem Umbau der Einstellungen, der neuen Seite „Startseite“ mit Vorschau und dem Newsletter-Umbau (Veranstaltungs-Newsletter, „[Marke]“ mit Klinik/Präklinik), die in einer anderen Instanz als Konzept und Mockup entstehen; diese drei bauen dann auf den Helfern und dem Komponentenblatt auf. Konzept- und Mockup-Arbeit läuft parallel weiter, nur Code nicht. **(3)** Während AP-17 schreibt nur eine Instanz Code; sonst entstehen Konflikte auf `main` (am 2026-10-31 dreimal mit Umnummerierung). **(4)** Grundsatz von AP-17: reiner Umbau, Seiten und Abläufe bleiben für Teilnehmende und Team gleich. **Vor der Umsetzung geklärt (Admin 2026-11-01):** **(5)** Zwischen-PR nach Unterpunkt 6 (Helfer, Seiten, CSS, Komponentenblatt), Rest im zweiten PR. **(6)** Umbruchpunkte im CSS werden auf drei vereinheitlicht; kleine Verschiebungen bei Zwischenbreiten sind erlaubt und werden im PR mit Bildschirmfotos belegt (Ausnahme vom Grundsatz (4)). **(7)** Die alten Link-Tabellen `konto_link`, `anmeldung_link`, `newsletter_link` werden in derselben Migration gelöscht, die ihre Daten in `link` übernimmt. **(8)** Version: je PR steigt die zweite Stelle einmal, kein Hochzählen je Unterpunkt. **(9)** (Admin 2026-11-01, während der Umsetzung) Der volle Browser-Lauf (Stufe 3) kommt nur einmal, am Ende von AP-17; der Zwischen-PR geht ohne ihn raus, geprüft mit `lauf.php` und Chromium-Läufen in vier Breiten. **Status:** AP-17 in Umsetzung | Admin 2026-11-01 |
| E-68 | Startseite aus der Veranstaltung | Admin 2026-10-31: **(1)** Zeile über dem Titel und Titel der Startseite kommen aus der Veranstaltung statt aus eigenen Textfeldern: Zeile = Name der Reihe · Kurzname, Titel = Name der Veranstaltung; ein Wort ganz lila, sonst das erste Wort weiß und der Rest lila. **(2)** Alles einer Veranstaltung auf einer Seite: die Texte der Startseite (Untertitel, Sticker, Überschrift der Kacheln, **immer drei Kacheln** mit Titel und Text, Hinweis Fortbildungspunkte) stehen bei Verwaltung → Einstellungen; die Seite „Startseite“ entfällt (Weiterleitung). Das frühere Feld „Infokästen“ wird beim ersten Speichern in die drei Kacheln übernommen. **(3)** Lange Wörter im Titel werden mit Trennstrich umbrochen statt über den Rand zu laufen. **Teilweise ersetzt durch E-70** (Titel als Feld, eigene Seite „Startseite“, Größe vor Trennung; mit AP-18 umgesetzt 2026-11-01). Weiter gilt: Regel für den Titel ohne Markierung (erstes Wort weiß, Rest lila), drei Kacheln. | Admin 2026-10-31 |
| E-67 | Namen in Mails: Veranstaltung oder Reihe | Admin 2026-10-31: **(1)** Mails, die zu einer Anmeldung gehören (Anmeldung, Bestätigung, Link, Warteliste, Platzangebot, Änderung, Storno, Übernahme, Teilnahmebescheinigung), tragen den **Namen der Veranstaltung**: Absender (voller Name, sonst Kurzname), Kicker und Gruß. **(2)** Mails, die für alle Veranstaltungen gelten (Team, Konto, Passwort, Zweitfaktor-Code, Newsletter, Testmail), tragen den **Namen der Reihe** „[Marke]“: Absender, Betreff, Kicker und Gruß. **(3)** Der Name der Reihe ist eine Einstellung unter Betrieb → Absender (R-11); das bisherige Feld „Absendername“ des System-Postfachs entfällt. Mailings an Angemeldete tragen die Veranstaltung, Newsletter den Absendernamen der Liste, sonst die Reihe. Welche Vorlage wohin gehört, steht in `MAIL_VORLAGEN_ALLGEMEIN` (`mail_lib.php`). | Admin 2026-10-31 |
| E-66 | Mails im Erscheinungsbild, eigene Plätze im Programm | Admin 2026-10-31 nach Mockups (O-40, O-41): **(1) Mails Variante A „Plakat“** für alle automatischen Mails, Mailings und Newsletter: dunkler Kopf mit eingebettetem Logo (PNG, kein Nachladen, keine fremden Server), Kicker und Überschrift, grüner Streifen, Übersicht der Plätze als Tabelle mit Schildern (grün bestätigt, lila Platzangebot, gestrichelt Warteliste mit Position), lila Knopf mit Ersatzadresse darunter, dunkler Fuß mit Impressum und Datenschutz. Die Textfassung wird weiter mitgeschickt; im HTML ersetzt der Knopf den Satz mit der Adresse (nicht doppelt). **(2) Programm Variante B:** Wer erkannt ist (eingeloggt oder per Link), sieht am eigenen Termin einen weißen Rahmen und ein Schild (grün „Dein Platz“, lila „Platzangebot“, gestrichelt „Warteliste N“), die Workshop-Zeile ist lila markiert mit „Du: …“; darunter ein Hinweis, nur für die Person sichtbar. **(3) Begriff „Platzangebot“** statt „Platz frei für dich“ überall (Mail, Meine Anmeldung, Team-Bereich). | Admin 2026-10-31 |
| E-65 | Status-Seite unter Betrieb (AP-15) | Wunsch und Antworten des Admins 2026-10-31: **(1)** **Eigene Seite** Betrieb → Status (nur BetreiberInnen, erste Seite im Reiter) mit Ampel-Zeilen für Cron, Jobs, Mailversand, Datenbank, Sicherung, Fehlerprotokoll und Umgebung; `/health` liefert dieselben Daten als JSON aus einer gemeinsamen Funktion. **(2)** **Cron-Anleitung auf der Seite** mit Kommando zum Kopieren (Shell-Cronjob, E-64) und als Ausweichweg der URL mit Token; **der Token wird erst nach Klick angezeigt** und das Anzeigen protokolliert. **(3)** Fehlerprotokoll (`php-fehler.log`) auf der Seite einsehbar und leerbar, weil es auf dem Webspace sonst keinen Zugang dazu gibt. **(4)** Rote Zeilen erscheinen als Aufgabe auf der Team-Übersicht. **Vor der Umsetzung geklärt (Admin 2026-10-31, „alles wie vorgeschlagen“):** **(5)** Die Proxy-Warnung (Review S-6) bleibt in AP-16 Unterpunkt 8 und kommt dann in die Zeile Umgebung. **(6)** Sicherung rot ab 24 h ohne automatische Sicherung oder wenn keine automatische da ist. **(7)** Mail rot, wenn nicht eingerichtet oder Mails endgültig fehlgeschlagen; gelb, wenn die älteste offene Mail 15 min wartet oder ein Postfach 90 % des Tageslimits erreicht hat. **(8)** Version: wer zuerst gemergt wird, behält die nächste zweite Stelle; das andere Paket rückt beim Mergen von main nach. **Status:** AP-15 umgesetzt (0.22.0), auf Staging abgenommen 2026-10-31 | Admin 2026-10-31 |
| E-64 | Review-Folgen: Design-Wahrheit, Cron, technische Grenzen | Antworten des Admins 2026-10-31 zu O-44 bis O-46: **(1)** **site.css ist die alleinige Design-Wahrheit.** Aus den echten Klassen entsteht ein Komponentenblatt (jeder Knopf, Kasten, Chip, jede Meldung einmal), das Mockup `docs/mockups/` wird Archiv und ist nicht mehr Vorlage (ändert E-36 und CLAUDE.md, Umsetzung im Review-AP CSS). **(2)** **Cron als Shell-Cronjob:** der Hoster kann Befehle starten; Standard ist `php <Zielordner>/cli/jobs.php` ohne Token in einer URL. Der URL-Aufruf `/jobs?token=` bleibt als Ausweichweg (betrieb.md angepasst). **(3)** **Technische Grenzen bleiben Konstanten:** Link-Gültigkeiten, Ratenschutz, Höchstwerte im Programm-Editor (12 Termine je Workshop, 500 Plätze je Termin) sind Tippfehler-Bremsen, keine Veranstaltungseinstellungen; R-11 ergänzt. | Admin 2026-10-31 |
| E-63 | Code-Review und Behebung (AP-14 ff.) | Code-Review vom 2026-10-31 mit drei Zielstellungen (Bugs, Sicherheit, Vereinheitlichung) in `docs/review-2026-10-31.md`; Antworten des Admins 2026-10-31: **(1)** Die Behebung läuft in Review-Arbeitspaketen; das erste (AP-R1 im Review) ist **AP-14**, weitere folgen als AP-15 ff. nach Bestätigung des Umfangs. **(2)** **Die Login-Adresse eines Team-Kontos ist nicht über eine Anmeldung änderbar** – weder durch das Team unter „Personen“ noch durch die Person selbst unter „Meine Anmeldung → Daten“; sie ändert nur eine BetreiberIn unter Betrieb → Team-Konten (O-42). Adressen verknüpfter Teilnehmenden-Konten darf das Team weiter ändern, die alte Adresse bekommt eine Hinweis-Mail. **(3)** **Ein Storno auf „Meine Anmeldung“ beendet die Sitzung nicht mehr**; Konto- und Team-Login bleiben (O-43; ändert E-46/E-48, wo „ausgeloggt“ steht). **(4)** **Ein PR erst, wenn das ganze Paket da ist.** Offen: O-44 bis O-46. **Status:** AP-14 umgesetzt (Hinweistext zu (2) angepasst, Funktion offen als O-48), AP-16 umgesetzt 2026-11-01 | Admin 2026-10-31 |
| E-62 | Browser-Prüfung gestuft | Admin 2026-10-31: der volle Browser-Lauf (30–40 Min.) bei jeder kleinen Änderung ist zu viel. **(1)** Stufung nach dem, was sich ändert, nicht nach festem Takt: Stufe 1 `lauf.php` immer; Stufe 2 gezielt (betroffene Seiten, Chromium, Handy und breiter Desktop, `WS_STUFE=2 WS_SEITEN=…`, ca. 1 Min.); Stufe 3 voll bei Arbeitspaket-Ende, gemeinsamen Teilen, vor Produktion und spätestens nach 5 PRs ohne vollen Lauf. **(2)** Kein nächtlicher Lauf in GitHub Actions. **(3)** Eigener PR | Admin 2026-10-31 |
| E-61 | Team-Konten und Meldungen (AP-13) | Rückmeldung des Admins 2026-10-31 (Entwürfe 8–10): **(1)** Team-Konten nach **Entwurf B**: je Zeile ein Knopf „Bearbeiten“ mit Menü, jede Aktion im Dialog (Sperren und Zurücksetzen mit Nachfrage). **(2)** Meldungen nach **Entwurf B**: volle Farbe (Fehler rot, Hinweis lila, Erfolg grün), dunkle Schrift, Icon aus Phosphor; Fehlermeldung außerhalb des Bildschirms wird angescrollt. **(3)** Ein PR. **Status:** umgesetzt 2026-10-31, Staging offen (T-273, T-274) | Admin 2026-10-31 |
| E-60 | Team-Navigation und Rechte je Veranstaltung (AP-12) | Antworten und Freigaben des Admins 2026-10-31 (Entwürfe 1–7 im Canvas „Team-Kopf und Personen-Menü“): **(1)** Statt der Leiste ein **Wechsler** rechts neben dem Seitentitel; aufgeklappt die Veranstaltungen mit Status, für BetreiberInnen „Neue Veranstaltung“ und „Alle verwalten“. **(2)** **Neue Veranstaltungen legen nur BetreiberInnen an**; bearbeiten dürfen dafür freigeschaltete Team-Mitglieder. **(3)** **Team-Konten auf Veranstaltungen begrenzbar:** je Admin „Alle, auch künftige“ oder „Nur ausgewählte“; BetreiberInnen sehen alles. Admins sehen auch bei Personen und Konten nur Anmeldungen ihrer Veranstaltungen. **(4)** **Protokoll** nach Veranstaltung filterbar; Admins sehen nur, was ihre Veranstaltungen betrifft und ihre Rolle erlaubt; Einträge ohne Veranstaltung (Konten, Newsletter, Logins) nur BetreiberInnen. **(5)** Neuer Reiter **Betrieb** (nur BetreiberInnen, alles Veranstaltungsübergreifende): Veranstaltungen, Team-Konten, Newsletter, Texte (Impressum, Datenschutz), Betrieb; „Kommunikation“ entfällt, oben steht **Mailings**; **Mailings an Newsletter-Listen nur BetreiberInnen**; die **Startseiten-Texte** bleiben bei der Veranstaltung (Verwaltung → Startseite). **(6)** **Veranstaltungen löschen** (nur BetreiberInnen, auch abgeschlossene, nicht die aktuelle): Dialog und eingetipptes Kürzel, **vorher automatische Sicherung**; CME-Nachweise bleiben. **(7)** **Personen-Menü** nach Entwurf A: ohne Team-Bereich (steht in der Leiste), Knopf mit Fläche, Ring beim Hover und Pfeil, Kopf zum Lesen abgesetzt, Punkte mit Icons aus einem fertigen Set – **Phosphor** (nach Vergleich mit Lucide und Tabler). **(8)** **Knopf-Standard** zuerst Variante B (getönte Fläche), **geändert auf Variante A** (Ring 2 px innen, Hover leicht gefüllt; Admin 2026-10-31, nach AP-13), nur ganze Pixel, Haupt/Zweit/Anmelden/Gefahr, 44 bzw. 36 px. **(9)** **Mein Konto** nach Entwurf 7: Profil zuerst (bei Team-Konten Rolle mit den Veranstaltungen untereinander), Deine Veranstaltungen (Anmeldung und Rückblick zusammen), Newsletter; „Einloggen und Sicherheit“ in einer Kachel mit verständlichen Bezeichnungen („Zweiter Schritt beim Einloggen“, „Notfall-Codes“, „Einloggen ohne Passwort“) und kräftigem Hinweis für Team-Konten. **(10)** **Kopfleiste bleibt stehen**; auf dem Handy beim Scrollen nach unten nur ein kleiner „Menü“-Knopf. **(11)** **Team-Bereich grün** in der Leiste. **(12)** Die Rolle heißt überall **BetreiberIn**. **(13)** Es gibt noch keine Admins; keine Übergangsregel nötig. **Status:** umgesetzt 2026-10-31, Staging offen (T-264 bis T-272) | Admin 2026-10-31 |
| E-109 | Härtetest vor dem Anmeldestart (AP-34) | Admin 2026-12-29: auf Staging alle Abläufe durchspielen und gezielt Fehler provozieren, „damit wir das fixen können bevor die Anmeldung morgen freigeschaltet wird“. Die Grenze von 450 Mails am Tag bleibt („450 passt“, Admin 2026-12-29). Festgelegt bei der Umsetzung, vom Admin noch nicht eigens bestätigt: **(1) Netz mit vielen Personen:** Grenzen je Herkunft 150 Anmeldungen und 60 Links je Stunde (vorher 60 und 10); ist sie erreicht, sagt die Seite es offen, denn das verrät nichts über eine Adresse. Je Adresse bleibt es bei 3, still (E-46). Neue Adresse einer Anmeldung: eigener Topf, weiter 10. **(2) Abgelaufene Sitzung:** Öffentliche Formulare zeigen die Eingaben noch einmal, gespeichert wird erst beim zweiten Absenden. **(3) Schreiben hält die Sitzung offen**, höchstens eine Anfrage in 5 Minuten; die 30 Minuten ohne Aktivität bleiben. **(4) Mindestdauer** von 4 s wartet die Seite selbst ab. **(5) Liste „Symposium“** unter Workshops als CSV, Excel und PDF; unbestätigte Personen gekennzeichnet. **(6) Texte.** **(7) Leeres Konto-Profil** übernimmt die Angaben der Anmeldung. **(8) Nach dem Veranstaltungstag** kein Hinweis zum Absagen mehr. | Admin 2026-12-29 |
| E-111 | Nicht veröffentlichte Angaben zu Dozierenden (AP-31) | Admin 2026-12-29: „Änderungen an Texten/Positionen von Dozierenden führen dazu, dass der Programmpunkt als geändert aber nicht veröffentlicht dasteht. Macht das Sinn?“ Entscheidung am selben Tag: „1. aber dann auch Anzeige bei den Dozierenden oben“. **(1)** Angaben zu Dozierenden gehen weiter erst mit „Jetzt veröffentlichen“ online (E-39, E-45 bleiben), und zwar zusammen mit allen anderen Änderungen am Programm. Verworfen: sofort beim Speichern online, weil dann jeder Tippfehler gleich öffentlich ist. **(2)** Das Band nennt den Grund getrennt: geänderte Programmpunkte und Personen mit neuen Angaben samt ihren Punkten. **(3)** Dasselbe Band mit denselben Knöpfen steht oben auf „Dozierende“, nicht bei abgeschlossenen Veranstaltungen. **(4)** „Verwerfen“ nennt vorher, wessen Angaben zurückgesetzt werden. |
| E-112 | Kliniklogo im Farbbalken (AP-36) | Admin 2026-12-29: Mockup mit dem Kliniklogo „rechts oben in dem dunklen Teil der Balken“, dazu weitere dezente Ideen. Fünf Varianten auf einem privaten Canvas (A1 Balken wie bisher, A2 Balken höher, B weißes Feld am Titelbild, C Zeile unter der Titelfläche, D im Fuß), gewählt **A2** („A2 umsetzen bitte“). **(1)** Logo der [Klinik], einfarbig weiß, mittig im letzten Abschnitt; unverzerrt, rundum mindestens ein Viertel der Logohöhe frei. **(2)** Balken 64 px hoch mit 42 px Logo, unter 760 px Breite 40 px mit 26 px; in der alten Höhe wäre der Schriftzug nicht lesbar gewesen. **(3)** Auf jeder Seite mit Kopf, damit der Kopf beim Wechseln nicht springt (festgelegt bei der Umsetzung). **(4)** Ohne Link; für Screenreader mit Namen. E-102 (3) bleibt: Die Veranstaltung selbst trägt kein Logo. Mails, PDFs und die Bilder der README zeigen das Kliniklogo nicht. |
| E-113 | Geschützte Dateien aus dem privaten Branding-Repo (AP-37) | Admin 2026-12-29: „Gibt es eine Möglichkeit alle proprietären Elemente entweder aus dem Repo herauszuhalten oder zumindest in einem eigenen Ordner im Repo abzulegen?“ Gewählt: **Privates Branding-Repo**; Konzept freigegeben mit „Freigeben, alles umsetzen“ (2026-12-30). **(1)** Fotos, Kliniklogo, Favicon und App-Symbole liegen dort im Ordner `6 Webseite`; die Auslieferung setzt sie ein, bevor sie auf dem Server etwas ändert, und bricht sonst ab. **(2)** Im öffentlichen Repo stehen unter denselben Namen und Maßen neutrale Platzhalter. **(3)** Altes Design und Mockups ziehen ins Branding-Repo um (ändert E-95 (1): Archiv nicht mehr in diesem Repo). **(4)** (abgelöst durch E-114) Name „[Marke]“ und Farben bleiben hier; sie sind auf der Webseite ohnehin sichtbar, und die Tests sollen mit den echten Farben laufen. **(5)** Die Git-Historie bleibt; bereits Veröffentlichtes ist dort weiter abrufbar. **(6)** Zugang über ein Token mit Leserecht nur auf dieses Repo, ohne Ablaufdatum. Verworfen: eigener Ordner im öffentlichen Repo, weil die Dateien dort öffentlich blieben |
| E-114 | Name, Farben und Farbbalken aus dem privaten Branding-Repo (AP-38) | Admin 2026-12-30: „Warum hast du die farben nicht auch rausgenommen? Sind proprietär“, auf die Frage nach dem Namen der Marke „Ja“, zum Balken „Auch der Farbverlauf die Kästen oben ist proprietär“; Konzept freigegeben mit „Freigeben“. Ändert E-113 (4). **(1)** Die echten Werte stehen in `6 Webseite/marke.json` im Branding-Repo; die Auslieferung setzt sie ein, bevor sie auf dem Server etwas ändert, und bricht sonst ab. **(2)** Hier stehen neutrale Werte: „Musterakademie“, „Musterklinik“, „Mustertaler Winter-Notfallsymposium“, Grau und Petrol, einfarbiger Balken. **(3)** Farben heißen nach ihrer Rolle (`primaer`, `sekundaer`, `neutral`, `warnung`), nicht nach dem Farbton. **(4)** Den Kontrast mit den echten Farben rechnet die Prüfung jedes PRs und jede Auslieferung nach. **(5)** Jeder PR wird nach echten Werten abgesucht; in Texten steht `[Marke]`, `[Klinik]` oder `[Veranstaltung]`, auch in früheren Zitaten. **(6)** Bleibt: Aufbau der Seiten mit Titelfläche, Aufklebern und Notizzetteln, die freien Schriften, Domain und Absenderadressen, die Urheberangabe. **(7)** Die Git-Historie bleibt; ein neues Repo ohne alte Stände oder ein privates Repo wurden angeboten und nicht gewählt | Admin 2026-12-30 |
| E-115 | README kurz und knackig | Admin 2026-12-31: „Kurz & Knackiger Überblick über die Funktionen mit ein paar Screenshots des Tools.“ Ändert den Umfang aus E-77: je Funktion eine Zeile, fünf Bilder sichtbar (Startseite, Programm, Anmeldung, Programm-Pflege, Mailings), die übrigen fünf und die fremden Bestandteile zum Aufklappen; Datenschutz, Installation, Grenzen und Lizenz gekürzt. Einzelheiten stehen in `docs/betrieb.md`. Bilder und Aufnahme-Skript bleiben unverändert. **Status:** umgesetzt 2026-12-31 (T-533, T-534). | Admin 2026-12-31 |
| E-116 | Einstieg „Wie willst du rein?“ einheitlich | Admin 2027-01-01: „Die drei Blöcke sehen irgendwie alle unterschiedlich aus. Könnte man das irgendwie ähnlicher / einheitlicher machen?“ Festgelegt bei der Umsetzung: **(1)** Jeder Weg hat denselben Aufbau: kleine Zeile (für wen), Titel, ein Satz, Angaben, Knopf, Fußzeile. **(2)** Nebeneinander stehen alle Teile auf gleicher Höhe, auch bei Fehlermeldungen (Subgrid, ab 760 px). **(3)** Freie Plätze und Anmeldeschluss als Liste, wo bei den anderen Wegen die Felder stehen. Vor dem Anmeldestart und nach Anmeldeschluss bleibt es beim Hinweis ohne Knopf. **Status:** umgesetzt 2027-01-01, auf Staging und Produktion geprüft (T-535 bis T-538). | Admin 2027-01-01 |
| E-117 | Felder nebeneinander auf einer Höhe | Admin 2027-01-01 zum Popup „Bausteine“: „Das sieht nicht schön aus, bitte so machen, dass es immer gut aussieht - auch mit Zeilenumbrüchen“. Festgelegt bei der Umsetzung: **(1)** Felder nebeneinander (`.paar`, `.felder`, ab 760 px) beginnen immer auf gleicher Höhe, auch wenn eine Beschriftung umbricht (Subgrid). **(2)** Die kürzere Beschriftung steht unten, direkt über ihrem Feld. **(3)** Hilfe und Fehler stehen direkt unter dem Feld; dafür fasst `feld()` Element, Hilfe und Fehler in `.feld-innen` zusammen. **(4)** Der Browser-Durchlauf prüft das auf jeder Seite und in jedem Popup. **Status:** umgesetzt 2027-01-01, auf Staging geprüft (T-541). | Admin 2027-01-01 |
| E-118 | Balken der Personengruppen einheitlich | Admin 2027-01-01 zu den Gruppen unter „Personen“: „Was zeigen die Balken an? Und das ist auch uneinheitlich von Länge / Darstellung her. Bitte anpassen“. Festgelegt bei der Umsetzung: **(1)** Balken und Zahl stehen in festen Spalten, in allen Gruppen an derselben Stelle; auf dem Handy immer in der Zeile unter dem Titel. **(2)** Die Zahl nennt das Ganze („6 von 7 Personen“), nach Workshop-Termin wie bisher die Plätze („9 / 12 fest“). **(3)** Die Legende sagt, was der Balken zeigt: Anteil an allen Personen der Liste oder belegte Plätze des Termins. **(4)** Balken ohne gerundete Ecken, überall. Ergänzt E-86. **Status:** umgesetzt 2027-01-01, auf Staging geprüft (T-542 bis T-544). | Admin 2027-01-01 |
| E-119 | Anmeldeverlauf mit wenigen Anmeldungen | Admin 2027-01-01 zum Diagramm „Anmeldungen seit Start“ in der Statistik: „Hier ist ein einsamer Punkt in der Mitte?“ Ursache: Gezeichnet wurden nur Tage mit bestätigten Anmeldungen, in gleichem Abstand; ein einziger Tag ergab einen Punkt ohne Linie. Festgelegt bei der Umsetzung: **(1)** Die Achse läuft über Kalendertage vom Anmeldestart bis heute, nach Anmeldeschluss bis dahin; frühere oder spätere Anmeldungen erweitern sie. **(2)** Treppe statt Punkten: Die Linie steigt an Tagen mit neuen Anmeldungen und bleibt sonst waagrecht. **(3)** Die Achse beginnt spätestens am Tag vor der ersten Anmeldung, damit die erste Stufe sichtbar ist. **(4)** Darunter stehen der erste Tag und „heute: … gesamt“. Ergänzt E-49. **Status:** umgesetzt 2027-01-01, auf Staging geprüft (T-547). | Admin 2027-01-01 |
| E-120 | Essenswahl ist Pflicht | Admin 2027-01-01: „Auswahl einer Option beim Essen ist Pflicht“. Der Server verlangt die Auswahl schon seit AP-4, das Formular zeigte es nicht. Festgelegt bei der Umsetzung: **(1)** Beschriftung mit „(Pflicht)“, technisch als Pflichtauswahl gekennzeichnet. **(2)** Nichts ist vorausgewählt; „Kein Essen“ (E-10) ist eine gültige Wahl. **(3)** Fehlt die Auswahl, steht der Hinweis an der Gruppe und ihre Möglichkeiten sind rot umrandet; in `feld()` gelöst, gilt damit für alle Auswahlen dieser Art. **(4)** Veranstaltungen ohne Essen fragen weiter nicht danach. Umgesetzt 2027-01-01, Staging offen (T-550). | Admin 2027-01-01 |

### E-18: Bausteine aus NAdoku (`gen-em/einsatzdoku-luftrettung`, Ordner `server/`)

Stand der Ziel-Dateien nach AP-17 (`ziel`): Dateinamen ohne Ordner liegen in `server/lib/`, Pfade mit Ordner relativ zu `server/`.

```yaml
direkt_uebernehmen:
  - {baustein: "email_lib.php + wegwerfdomains.txt (8 883 Domains, CC0)", ziel: "mail_lib.php (mail_adresse), spamschutz_lib.php (spam_wegwerf), daten/wegwerfdomains.txt", zweck: "Adresse normalisieren/prüfen, Wegwerfadressen ablehnen"}
  - {baustein: "konfig_lib.php", ziel: "konfig_lib.php", zweck: "Konfiguration lesen"}
  - {baustein: "transaktion_lib.php", ziel: "transaktion_lib.php", zweck: "verschachtelungsfeste DB-Transaktionen (wichtig fürs Nachrücken)"}
  - {baustein: "format_lib.php", ziel: "format_lib.php", zweck: "deutsche Datums-/Zahlenformate"}
  - {baustein: "session_lib.php: csrf_token/csrf_field/csrf_ok, flash_setzen/holen", ziel: "sitzung_lib.php (csrf_*, flash_*)", zweck: "CSRF-Schutz, Post/Redirect/Get"}
uebernehmen_mit_anpassung:
  - {baustein: "sitzung_lib.php", ziel: "sitzung_lib.php", anpassung: "auf zwei Sitzungsarten kürzen (Team, Einmal-Link); eigene Ablage im Webspace, eigenes Aufräumen"}
  - {baustein: "registrieren.php: Honeypot, HMAC-Zeitstempel (4 s–2 h), Proof-of-Work (assets/pow.js, pow-worker.js)", ziel: "spamschutz_lib.php, public/assets/pow.js, public/assets/pow-worker.js", anpassung: "für Anmelde- und Newsletter-Formular; eine Antwort für alle Fälle"}
  - {baustein: "ratelimit_lib.php", ziel: "ratelimit_lib.php", anpassung: "nur Kern (rate_erlaubt, rate_misserfolg, rate_gleiche_dauer, Tabelle), ohne Sperrleiter und Mail-Alarm"}
  - {baustein: "Token-Muster (konto_lib.php reset_token_ausstellen)", ziel: "link_lib.php (eine Tabelle link für alle Einmal-Links, AP-17)", anpassung: "für Einmal-Links, Nachrück-Angebote und Newsletter-Bestätigung; sha256 in der DB, Ablauf, Einmalverwendung"}
  - {baustein: "totp_lib.php (RFC 6238, Wiederholungsschutz, Wiederherstellungscodes)", ziel: "totp_lib.php, zweitfaktor_lib.php", anpassung: "Kern ohne Demo/Gerät-merken; Geheimnis versiegelt (sk_versiegeln)"}
  - {baustein: "passkey_lib.php", ziel: "passkey_lib.php", anpassung: "übernommen, Signatur über OpenSSL statt phpseclib (E-55)"}
  - {baustein: "serverkrypto_lib.php: sk_versiegeln/sk_oeffnen (AES-256-GCM)", ziel: "krypto_lib.php", anpassung: "nur für TOTP-Geheimnisse und SMTP-Passwörter"}
  - {baustein: "smtp.php", ziel: "mail_lib.php (smtp_*)", anpassung: "Message-ID, Reply-To, List-Unsubscribe, optional HTML, mehrere Mails je Verbindung"}
  - {baustein: "jobs_lib.php (Rahmen jobs_lauf/jobs_einen_lauf)", ziel: "jobs_lib.php", anpassung: "nur Rahmen; Auslöser Cron (CLI/Token-URL) und huckepack"}
  - {baustein: "kopfzeilen_lib.php", ziel: "kopfzeilen_lib.php", anpassung: "CSP mit Nonce, Sicherheits-Header; ohne Geocoder/Karten"}
  - {baustein: "rechtstexte_lib.php, rechtstext_seite.php", ziel: "inhalt_lib.php, seiten/rechtstext.php", anpassung: "nur Impressum und Datenschutz; Editor vereinfacht"}
  - {baustein: "einwilligung_lib.php", ziel: "Spalte fassung an Anmeldung und Newsletter-Abo (anmeldung_lib.php, newsletter_lib.php)", anpassung: "Einwilligung je Anmeldung/Newsletter statt je Konto"}
  - {baustein: "validate_lib.php (pruef_text/zahl/flag/kalendertag)", ziel: "die *_pruefen-Funktionen der Fach-Libs, format_lib.php (efn_*)", anpassung: "nur generische Prüfungen; EFN-Prüfung neu"}
  - {baustein: "config.example.php, .github/workflows/auslieferung.yml", ziel: "config.example.php, .github/workflows/auslieferung.yml", anpassung: "stark gekürzt: FTPS-Sync mit Ausnahmeliste, Staging und Produktion"}
nur_als_muster:
  - "mail_lib.php (Katalog, Warteschlange, Wiederholungen, Inhalt nach Versand leeren) – neu schreiben mit Prioritäten und Tageszähler"
  - "migration_lib.php, install.php – kleiner Migrationskatalog und Installer"
  - "protokoll_lib.php – einfache Tabelle audit(zeit, wer, art, text)"
  - "wartung_lib.php, api/health.php"
  - "ui.php – Token-Struktur, Bedienhöhe 44 px; Design neu in [Marke]"
nicht_uebernehmen:
  - "Ende-zu-Ende-Verschlüsselung (Team muss lesen können)"
  - "Komplett-Backup, Sicherungsziele, statistik_lib, Login/Konto-Logik von NAdoku (an die Verschlüsselung gebunden)"
```

## 5. Verbindliche Regeln

| ID | Regel |
|---|---|
| R-01 | Keine Secrets im Repo, im Chat oder in Ausgaben. `config.php` liegt nur auf dem Webspace; Zugangsdaten für die Auslieferung als GitHub-Secrets. |
| R-02 | Datensparsamkeit: nur nötige Felder; Tokens nur als Hash; Mail-Inhalte und Empfänger in der Warteschlange nach dem Versand leeren (Ausnahme: Empfängerliste je Rundmail im Archiv, E-42); Löschfristen nach E-24. |
| R-03 | Sicherheit: Prepared Statements, CSRF-Schutz für alle POSTs, CSP mit Nonce, Ratenschutz, Spamschutz an jedem öffentlichen Formular, gleiche Antwort auf Anmelde-/Link-Anfragen unabhängig davon, ob die Adresse bekannt ist. |
| R-04 | Platzvergabe, Nachrück-Angebote und Annahme nur in Transaktionen mit Zeilensperre; kein Platz darf doppelt vergeben werden. |
| R-05 | Jede Änderung: Version hochstufen, `CHANGELOG.md`, Doku, Prüfprotokoll und Konzept aktualisieren; per PR. |
| R-06 | Mobil zuerst, barrierearm (Kontraste nach WCAG AA, Bedienelemente mind. 44 px, Formulare mit Labels). |
| R-07 | Zeiten in der DB in UTC, Anzeige in Europe/Berlin. |
| R-08 | Besonderheiten des Hosters beachten (Abschnitt 2): eigene Sitzungsablage, SMTP-Zeitlimit 5 s, MySQL 8.4. |
| R-09 | Alle Texte der Oberfläche und Mails auf Deutsch; Ton nach zina-branding (`4 Regeln/Erscheinungsbild.md`). |
| R-10 | Öffentliches Repo (E-25): keine Kontonamen, IP-Adressen, Serverpfade, Postfach-Logins oder Hosting-Interna in Code, Doku, Commits, PR-Texten und Issues; Domain und öffentliche Absenderadressen dürfen genannt werden. Betriebsangaben bleiben beim Admin (privat). Alles Umgebungsspezifische liegt in `config.php`. |
| R-11 | Alles, was die Veranstaltung betrifft (Fristen, Limits, Kapazitäten, Zeiträume), ist eine Einstellung in der Oberfläche, kein fester Wert im Code. Technische Grenzen sind davon ausgenommen (Sicherheitsfristen wie Sitzungs- und Link-Ablauf, Ratenschutz, Plausibilitätsgrenzen gegen Tippfehler wie Höchstwerte im Programm-Editor); sie bleiben Konstanten im Code (E-64 (3)). |
| R-12 | Browser-Prüfung vor jedem PR (Admin 2026-10-29; gestuft seit 2026-10-31, E-62): jede Funktion wird in der Sandbox in **Chromium, Firefox und WebKit** (Safari-Engine) auf **Handy (390 px), Tablet (768 px), schmalem Desktop (1024 px) und breitem Desktop (1440 px)** geprüft – Darstellung (kein seitliches Scrollen, nichts ragt aus dem Fenster), Klickwege, **Auswahlfelder** (jede Option), **Aufklapp-Elemente** und **Popups**, keine Konsolenfehler. Werkzeug: `tools/browser/durchlauf.js`; neue Seiten und Abläufe werden dort ergänzt, das Ergebnis (Zahl) steht im PR und im Prüfprotokoll. Ziel: Fehler vor der Auslieferung finden, damit der Admin möglichst wenig selbst testen muss. Grenze: WebKit ist nicht Safari; ein echtes iPhone bleibt eine Stichprobe des Admins. **Gestuft (Admin 2026-10-31, E-62):** Stufe 1 bei jeder Änderung `lauf.php`; Stufe 2 bei Oberflächen-Änderungen an einzelnen Seiten ein gezielter Lauf `WS_STUFE=2 WS_SEITEN=<seiten>` (Chromium, Handy und breiter Desktop, ca. 1 Min.); Stufe 3, der volle Lauf (3 Engines × 4 Breiten), bei Ende eines Arbeitspakets (zweite Stelle der Version steigt), bei gemeinsamen Teilen (Kopfleiste, Navigation, Knöpfe, Meldungen, Formulare, Grundlagen im CSS, JavaScript-Dateien, Login/Sitzung), vor einem Release auf Produktion und spätestens nach 5 PRs ohne vollen Lauf. Welche Stufe lief und warum, steht im PR und im Prüfprotokoll. |

## 5a. Code-Konventionen (AP-17, verbindlich für neuen und geänderten Code)

Grundlage: Review 2026-10-31 Abschnitt 3 (V-2, V-5, V-6, V-7, V-10, V-14, V-46, V-47). Grep-Tests in `tools/tests/konventionen.php` (läuft in `lauf.php`) prüfen, was sich maschinell prüfen lässt; Ausnahmen stehen dort mit Begründung.

| Nr. | Thema | Regel |
|---|---|---|
| K-a | Rückgaben | **Prüffunktionen** (Eingaben prüfen, nichts schreiben) liefern `['werte' => array, 'fehler' => [feld => text]]`; ein Fehler ohne Feldbezug steht unter dem Schlüssel `'_'`. **Aktionsfunktionen** (schreiben) liefern `?string`: `null` = ok, Text = Fehlermeldung für die Oberfläche. **Rückfragen** (Aktion braucht eine Bestätigung) liefern `['ok' => true]` \| `['frage' => [...]]` \| `['fehler' => text]`. Nie `bool` für Fehler; Funktionen mit `bool`-Rückgabe beantworten eine Ja/Nein-Frage (`*_da`, `*_ok`, `*_passt`, `ist_*`). |
| K-b | Akteur | Wer eine Änderung auslöst, heißt überall `?int $durch` (Konto-ID oder `null` für System/Teilnehmende), steht nach den fachlichen Parametern und vor `?int $jetzt = null`. Es gibt keinen Standardwert, der Akteur wird immer ausdrücklich übergeben. Aktionen in `team_lib`, die hinter `team_tor()` laufen, lesen das Team-Konto über `anm_team_konto()`. In Seiten heißt die eigene Konto-ID `$ich`. |
| K-c | Zeit | Jetzt nur über `db_jetzt()` (UTC-Text) bzw. `time()` an genau einer Stelle je Funktion; Umwandlung nur über `db_zeit(int): string` und `db_ts(string): int`; `?int $jetzt = null` ist immer der letzte Parameter (für Tests). Ortszeit (Europe/Berlin) nur in `format_lib`. |
| K-d | Seiten und Datenbank | Seiten (`server/seiten/`) rufen keine `db_*`-Funktionen, sondern Lib-Funktionen; Protokolleinträge (`audit_schreiben`) entstehen nur in Libs. |
| K-e | Zustand | Sitzungsschlüssel stehen als Konstanten `SITZUNG_SCHLUESSEL_*` in `sitzung_lib`; Zustand je Anfrage über `kontext_lib` (`ctx()`), nicht über `$GLOBALS`; Ergebnisse als Rückgabe, nicht als globaler Ausgabeparameter. Statische Caches haben eine Leer-Funktion für Tests. |
| K-f | Wortliste | Knöpfe und Meldungen: **Speichern** (Formular sichern; mit Objekt nur, wenn mehrere Formulare auf einer Seite stehen: „Passwort speichern“), **Abbrechen** (Dialog/Formular ohne Änderung verlassen), **Entfernen** (Eintrag aus einer Liste oder Zuordnung nehmen, der Datensatz bleibt), **Löschen** (Datensatz ist weg), **„Ja, löschen“** als Ja im Lösch-Dialog (andere Dialoge: „Ja, <Verb>“ wie „Ja, stornieren“), **Schließen** (Hinweis ohne Entscheidung), **Verstanden** (Hinweis bestätigen). Menüpunkte und Knöpfe, die erst einen Dialog öffnen, enden auf „…“. Nicht verwenden: „Endgültig löschen“, „Ja, Konto löschen“, „Von der Liste nehmen“. |
| K-g | Typografie | Auslassung „…“ (nie `...`), Gedankenstrich „ – “ (nie ` - ` zwischen Wörtern), deutsche Anführungszeichen „…“, Uhrzeiten mit „Uhr“ über `datum_zeit_text(…, uhr: true)` bzw. `zeit_lokal(…) . ' Uhr'`. Gilt für Texte in PHP (Zeichenketten und HTML) und JavaScript, nicht für Code-Kommentare. |
| K-h | Präfixe | Jede Funktion beginnt mit einem Präfix ihrer Lib (Tabelle unten); ein Präfix gehört zu genau einer Lib. Kurze allgemeine Helfer (`e`, `icon`, `feld`, `chip`, `hm` …) stehen nur in `html_lib`, `formular_lib` und `format_lib`. |

**Präfix-Tabelle** (Stand nach AP-17 Unterpunkt 10; maschinell geprüft in `tools/tests/konventionen.php`, Konstante `KONV_PRAEFIXE`; Präfixe in mehreren Libs nur mit Grund in `KONV_PRAEFIX_GETEILT`: `db`, `passwort`, `team`, `seiten`, `mail`, `text`, `va`)

| Lib | Präfixe (erstes Wort des Namens) | Inhalt |
|---|---|---|
| `anmeldung_lib` | `anm` | Anmeldungen, Plätze, Warteliste, Sitzung der Teilnehmenden |
| `audit_lib` | `audit` | Protokoll mit Objektbezug |
| `auslieferung_lib` | `auslieferung` | Wartungsseite, solange eine Auslieferung läuft; lädt vor allen anderen |
| `betrieb_lib` | `betrieb` | Betrieb → Status |
| `bild_lib` | `bild`, `datei`, `foto`, `text` | Bilder hochladen, verkleinern, ausliefern; Fotos der Dozierenden, Bilder der Texte; Dateien senden |
| `bildplatz_lib` | `bildplatz` | Austauschbare Bilder der Startseite und Mails, je Veranstaltung und als Standard |
| `datenschutz_lib` | `ds` | Löschfristen |
| `db_lib` | `db`, `einstellung` | Datenbank, Einstellungen |
| `export_lib` | `csv`, `export`, `xlsx` | Exporte (CSV, xlsx, PDF) |
| `format_lib` | `bytes`, `datum`, `dauer`, `efn`, `hm`, `iso`, `jetzt`, `lokal`, `minuten`, `name`, `person`, `pfad`, `tag`, `text`, `zahl`, `zeit` | Formatieren, Ortszeit, Dauern, Größen, Namen, EFN |
| `formular_lib` | `aktion`, `attr`, `balken`, `bestaetigung`, `chip`, `feld`, `fertig`, `filter`, `ist`, `kachel`, `kasten`, `knopf`, `knopfzeile`, `leer`, `post`, `profil`, `seiten`, `tabelle`, `versteckt`, `wert` | Formulare und Seitenbausteine, Seitenablauf |
| `gestaltung_lib` | `farbe` | Name, Logos und Farben der Marke (AP-27), Farben der Mails nach Aufgabe |
| `host_lib` | `basis`, `host`, `url` | Hostnamen |
| `html_lib` | `e`, `fehler`, `icon`, `json`, `meldung`, `nicht`, `seite`, `seiten`, `team`, `umleiten` | Seitengerüst, Meldungen, Icons |
| `inhalt_lib` | `editor`, `html`, `inhalt`, `start` | Pflegbare Texte, Editor, HTML-Bereiniger (html_bereinigen) |
| `install_lib` | `install`, `installiert` | Installer |
| `jobs_lib` | `job`, `jobs` | Hintergrundjobs |
| `konfig_lib` | `app`, `entwicklung`, `konfig`, `laufzeit`, `umgebung` | Konfiguration |
| `kontext_lib` | `ctx` | Zustand je Anfrage (ctx) |
| `konto_lib` | `konto`, `passwort` | Konten |
| `kopfzeilen_lib` | `https`, `kopf`, `kopfzeilen` | HTTP-Kopfzeilen |
| `krypto_lib` | `krypto`, `oeffnen`, `versiegeln` | Verschlüsselung |
| `link_lib` | `link` | Einmal-Links |
| `login_lib` | `anmeldung`, `ich`, `passwort`, `team` | Team-Login, halbe Anmeldung, ich() |
| `mail_html_lib` | `mail` | HTML-Fassung der Mails |
| `mail_lib` | `antwort`, `mail`, `reihe`, `smtp` | Mails, Warteschlange, SMTP |
| `migration_lib` | `migration` | Datenbank-Schema |
| `newsletter_lib` | `nl` | Newsletter |
| `passkey_lib` | `pk` | Passkeys |
| `programm_lib` | `dozent`, `kuerzel`, `programm`, `termin` | Programm, Dozierende |
| `ratelimit_lib` | `rate` | Ratenschutz |
| `rundmail_lib` | `rm` | Mailings |
| `sicherung_lib` | `sicherung`, `testdaten` | Sicherungen, Testdaten |
| `sitzung_lib` | `csrf`, `flash`, `sitzung` | Sitzung, CSRF, Flash, Sitzungsschlüssel |
| `spamschutz_lib` | `spam` | Spamschutz |
| `statistik_lib` | `stat` | Statistik |
| `team_lib` | `team` | Team-Aktionen an Anmeldungen und Konten |
| `teilnahme_lib` | `tn` | Anwesenheit |
| `tnkonto_lib` | `tk` | Teilnehmenden-Konten |
| `totp_lib` | `totp` | TOTP (RFC 6238), Wiederherstellungscodes |
| `transaktion_lib` | `db` | Transaktionen |
| `veranstaltung_lib` | `va` | Veranstaltungen und ihre Einstellungen |
| `veranstaltung_icon_lib` | `va` | Symbol der Veranstaltung |
| `veranstaltung_rechte_lib` | `va` | Rechte der Team-Konten je Veranstaltung |
| `veranstaltung_reihen_lib` | `va` | Veranstaltungsreihen |
| `vorschau_lib` | `robots`, `sitemap`, `vorschau` | Linkvorschau, Suchmaschinen-Angaben, robots.txt, sitemap.xml (AP-21) |
| `wartung_lib` | `wartung` | Wartungsmodus |
| `wiederherstellung_lib` | `wiederherstellung` | Sicherung einspielen, auch nach einem Abbruch |
| `zertifikat_lib` | `code128`, `unterschrift`, `unterschriftenliste`, `zertifikat` | Teilnahmebescheinigung, Unterschrift, Unterschriftenliste |
| `zweitfaktor_lib` | `mailcode`, `zweitfaktor` | Zweiter Faktor: Mail-Code, Bestätigung heikler Aktionen |


## 6. Arbeitspakete

```yaml
- id: AP-1
  titel: Grundgerüst und Auslieferung
  ziel: "Leere, sichere App läuft auf dem Webspace unter winter-notfallsymposium.de (Staging und Produktion)"
  abhaengig_von: []
  umfang:
    - Repo-Struktur (server/, docs/, tools/), README, VERSION, CHANGELOG, docs/pruefprotokoll.md
    - config.example.php, Konfigurations- und DB-Schicht, Transaktionen, Migrationskatalog, Installer
    - Sitzungen, CSRF, Sicherheits-Header/CSP, Ratenschutz-Kern, Audit-Tabelle, Wartungsmodus, Health-Endpunkt
    - Job-Rahmen mit Cron-Auslöser
    - Grundlage für mehrere Hostnamen (E-27): erlaubte Hosts in der DB, Basis-URL je Anfrage
    - "Auslieferung per GitHub Actions (FTPS) nach E-32: Secrets FTP_SERVER/FTP_USER/FTP_PASSWORD, Ziele Staging und Produktion, Ausnahmeliste (config.php, install.lock, Laufzeitordner); Freigabe Produktion per Tag (E-35)"
  nadoku_bausteine: [konfig_lib, transaktion_lib, format_lib, session_lib (CSRF/Flash), sitzung_lib, kopfzeilen_lib, ratelimit_lib (Kern), jobs_lib (Rahmen), migration_lib/install (Muster)]
  abnahmekriterien:
    - Installer legt Datenbank und ersten Betreiber an und sperrt sich danach
    - HTTPS mit gültigem Zertifikat; Sicherheits-Header gesetzt (CSP, HSTS, nosniff, Referrer-Policy)
    - Cron-Job läuft nachweislich
    - Auslieferung aus GitHub überschreibt config.php nicht; Staging und Produktion getrennt
  status: abgenommen   # Staging 2026-10-29; Produktion per Tag v1.0.0 am 2026-11-02 (AP-20, E-76, T-347); Restprüfungen mit AP-4/AP-5 (Prüfprotokoll)
  ergebnis:
    - "Struktur: server/ (Webroot server/public/ mit einzigem Einstieg index.php, lib/, seiten/, cli/), tools/tests/, docs/betrieb.md (Einrichtung, Auslieferung, Wartung, Tests)"
    - "config.php (Vorlage config.example.php): DB-Zugang, geheimnis, installations_schluessel, jobs_token, health_token – alle geheimen Werte nur dort (R-01); WS_CONFIG nur für Tests auf der Kommandozeile"
    - "DB-Schicht (PDO, keine emulierten Prepares, Sitzungszeitzone UTC, strenger sql_mode), db_transaktion verschachtelungsfest, Migrationskatalog mit MySQL-Sperre; Migrationen laufen beim Installieren und automatisch bei der ersten Anfrage bzw. dem nächsten Cron-Lauf nach einer Auslieferung"
    - "Tabellen: einstellung, host, team_konto (ohne zweiten Faktor; kommt mit AP-5), audit, rate_limit, job, schema_migration"
    - "Installer /install: verlangt den Installationsschlüssel aus config.php, legt Tabellen, Haupt-Host (= aufgerufener Host), weitere Hosts und den ersten Betreiber an, schreibt var/install.lock; danach 404. Gibt es schon ein Team-Konto, wird nur die Sperre wiederhergestellt"
    - "Sitzungen in var/sitzungen, PHP-eigenes Aufräumen aus, 30 min Leerlauf-Ablauf, Aufräumen durch den Job; CSRF für alle POSTs"
    - "Kopfzeilen: CSP mit Nonce (nur eigene Quellen), HSTS ein Jahr ohne includeSubDomains (nur über HTTPS), nosniff, Referrer-Policy, X-Frame-Options, COOP/CORP, Permissions-Policy; HTTPS-Zwang in .htaccess und PHP (POST über HTTP abgelehnt)"
    - "Hosts (E-27): erlaubt sind nur Einträge der Tabelle host; fremder Host → 421; Basis-URL je Anfrage, auf der Kommandozeile der Haupt-Host"
    - "Ratenschutz-Kern: Fehlversuche je Topf (installation, health, jobs) und HMAC-Hash der IP, Sperre nach Grenze, rate_gleiche_dauer; Grenzen sind technische Sicherheitswerte im Code (keine Veranstaltungseinstellung, R-11 nicht betroffen)"
    - "Wartung: var/wartung.lock → 503 mit Retry-After für öffentliche Seiten; /team, /health, /install ausgenommen; Jobs pausieren"
    - "Health /health mit Token (Kopfzeile oder Parameter), sonst 404; JSON mit Version, Umgebung, Schema-Stand, Wartung, letztem Job-Lauf"
    - "Jobs: Katalog mit Mindestabstand je Job, MySQL-Sperre gegen parallele Läufe, Zeitstempel jobs_letzter_lauf bei jedem Aufruf; Auslöser cli/jobs.php oder /jobs?token=…; erster Job aufraeumen (Sitzungsdateien, Ratenschutz)"
    - "Auslieferung (E-32, E-35): Workflow Auslieferung – Prüfung, dann FTPS-Abgleich von server/; main → staging, Tag vX.Y.Z → produktiv (Tag = VERSION und auf main, sonst Abbruch vor jeder Übertragung); Ausnahmeliste config.php und var/; Zustandsdatei wird vorab angelegt, falls sie fehlt"
    - "Workflow Prüfung (bei jedem PR und vor jeder Auslieferung): php -l aller Dateien und tools/tests/lauf.php gegen MySQL 8.4"
    - "Staging (2026-10-29): ausgeliefert, installiert, Cron per URL alle 5 min läuft, Health ok, Kopfzeilen, gesperrter Installer, Wartungsmodus und Schutz interner Dateien geprüft (Prüfprotokoll T-100 bis T-110)"
  probleme:
    - {problem: "Bei NAdoku brach die FTP-Deploy-Action gegen diesen Hoster mit ECONNRESET ab, solange die Zustandsdatei auf dem Server fehlte (die Action deutet den Abbruch als Erstauslieferung und arbeitet mit toter Verbindung weiter)", loesung: "Vor dem Abgleich prüft ein curl-Schritt per SIZE auf dem Steuerkanal, ob die Datei da ist, und legt nur dann eine leere an; eine vorhandene wird nie überschrieben"}
    - {problem: "Ein Team-Login gibt es erst mit AP-5; T-108 verlangt „Team-Login weiter möglich“", loesung: "Der Wartungsmodus nimmt /team bereits aus (getestet); der Login-Teil von T-108 wird nach AP-5 geprüft"}
    - {problem: "Eine Regel „Punktdateien sperren“ hätte auch /.well-known/ gesperrt, über das Zertifikate ausgestellt werden können", loesung: ".well-known ist in der .htaccess ausgenommen"}
    - {problem: "In der Arbeitsumgebung gibt es MySQL nur als 8.0, auf dem Webspace läuft 8.4", loesung: "Lokal gegen 8.0 getestet; der Prüf-Workflow testet gegen MySQL 8.4"}
    - {problem: "Erste Auslieferung nach dem Merge brach ab (curl 9, Verzeichniswechsel verweigert): der Workflow verlangte den Pfad vom Wurzelordner des Webspace aus, der FTP-Zugang landet aber schon eine Ebene tiefer. Zusätzlich lief das Prüfskript mit bash -e und stieg ohne verständliche Meldung aus", loesung: "Zielpfade relativ zum FTP-Login gesetzt (Auskunft Admin); Skript wertet curl-Codes selbst aus und meldet Zielordner nicht erreichbar, Anmeldung abgelehnt oder anderen Code – ohne Server-Meldungen und Ordnerlisten, weil die Logs öffentlich sind (R-10)"}
    - {problem: "Bei der Vorab-Prüfung wurde die Reihenfolge im Änderungsprotokoll (Abschnitt 11) für einen Widerspruch gehalten", loesung: "War keiner: unter der Erstfassung steht der neueste Eintrag zuerst; Hinweis über der Tabelle ergänzt"}

- id: AP-2
  titel: Design-Mockups und öffentliche Seiten
  ziel: "Freigegebenes Seitendesign; Startseite mit Infos und Programm, Impressum, Datenschutz im [Marke]-Design"
  abhaengig_von: [AP-1]
  umfang:
    - "Schritt 1 – Mockups (E-23): Startseite, Programm, Anmeldeformular, Einmal-Link-Seite, Team-Übersicht als statische HTML-Mockups (Handy und Desktop); Lila als Hauptakzent, Beispielseite in Signalrot; HALT: Freigabe durch den Admin vor Schritt 2"
    - "Schritt 2 – Design-Tokens (Farben, Schriften, Abstände) aus zina-branding/9 Technik; Schriften selbst ausgeliefert; Logo eingebunden"
    - Seitenrahmen mit Logo, Navigation, Fußzeile mit Impressum, Datenschutz und Quelltext-Link (E-25)
    - Startseite mit frei pflegbaren Infotexten (Ort, Anfahrt, Ablauf, CME-Hinweis) und Programm aus der Programm-Konfiguration (AP-3)
    - Rechtstexte Impressum und Datenschutz (pflegbar durch Betreiber); der Hoster setzt ein eigenes Cookie `_lcp` (gesehen auf Staging) – in der Datenschutzerklärung berücksichtigen
    - "Suchmaschinen: bis zum Anmeldestart tragen alle Seiten noindex (seit AP-1); für Produktion zum Start aufheben, Staging behält noindex (seit 1.0 als Schalter unter Betrieb, E-76 (3))"
  nadoku_bausteine: [rechtstexte_lib, rechtstext_seite]
  abnahmekriterien:
    - Mockups vom Admin freigegeben
    - Darstellung auf Handy und Desktop geprüft; Kontraste WCAG AA
    - keine externen Ressourcen zur Laufzeit
  status: abgeschlossen   # Schritt 1 freigegeben 2026-10-29 (Variante A, E-36); Schritt 2 im Code, auf Staging vom Admin abgenommen (2026-10-29); Pflege der Texte im Betreiber-Bereich folgt mit AP-5, Programmteil mit AP-3
  ergebnis:
    - "Mockups: drei Varianten erstellt, nach rund 60 Kommentaren des Admins zu Variante A ausgearbeitet und freigegeben; Seiten: Start, Workshop, Anmeldung, Einstieg/Login, Deine Anmeldung, Team (Übersicht, Personen, Statistik, Workshops, Programm, Mailings, Teilnahme); abgelegt in docs/mockups/ (mit Schriften und Logos)"
    - "Design im Code: server/public/assets/site.css mit Tokens aus zina-branding (Nachtblau, Lila, Signalrot, Grün, Blau-Stufen), Schriften Anton, Antonio, Tajawal, IBM Plex Mono als WOFF2 selbst ausgeliefert (OFL-Lizenzen beigelegt), Logo quer negativ lila/rot als SVG, Favicon und App-Symbol"
    - "Seitenrahmen (html_lib): Logo, Navigation (Desktop als Liste, Handy als aufklappbares Menü ohne JavaScript), Sprunglink zum Inhalt, Fußzeile mit Impressum, Datenschutz und Quelltext-Link; body.akzent-rot für Workshop-Seiten"
    - "Pflegbare Texte (Tabelle inhalt, Migration 2, inhalt_lib): kleine Auszeichnung (Absätze, ##-Überschriften, Listen, **fett**, *Akzent*, Links nur https/mailto), HTML wird immer maskiert; Startwerte aus den Mockups; Bearbeitung im Betreiber-Bereich mit AP-5"
    - "Startseite: Kicker, Titel, Untertitel, Sticker, Eckdaten-Band (erscheint, sobald die Veranstaltungs-Einstellungen aus AP-3 gesetzt sind), Infokästen, Programmabschnitt mit Hinweis bis AP-3, CME-Hinweis"
    - "Impressum und Datenschutz unter /impressum und /datenschutz; solange leer, Hinweis „wird gerade erstellt“; die Texte liefert der Admin (vor dem Anmeldestart, Checkliste Abschnitt 9)"
    - "Installer und Meldungsseiten im neuen Rahmen; noindex bleibt bis zum Anmeldestart"
  probleme:
    - {problem: "Desktop-Navigation unsichtbar: Inhalt eines geschlossenen <details> wird vom Browser nicht gerendert, auch nicht per CSS", loesung: "Liste zweimal ausgeben – als Liste daneben (Desktop) und im aufklappbaren Menü (Handy)"}
    - {problem: "Lila und rotes Logo erschienen gleichzeitig (Spezifität der CSS-Regeln)", loesung: "Logo-Regeln an .kopf gebunden; Screenshot-Prüfung Desktop und Handy"}
    - {problem: "Überschrift direkt über einer Textzeile (ohne Leerzeile) wurde im Textparser nicht erkannt", loesung: "Überschriften am Blockanfang werden abgetrennt; Test ergänzt"}
    - {problem: "Mehrere Mockup-Wünsche berühren spätere Arbeitspakete und Regeln (Ampelfarben, Grün als Fläche, Anwesenheit, Empfängerlisten)", loesung: "Als offene Punkte O-23 bis O-32 festgehalten; Klärung vor dem jeweiligen AP"}

- id: AP-3
  titel: Team-Login, Programm und Veranstaltungs-Einstellungen
  ziel: "Admins legen Zeitfenster, Workshops, Termine und Plätze frei an und setzen die Regeln der Veranstaltung"
  abhaengig_von: [AP-1]
  umfang:
    - Datenmodell Veranstaltung, Zeitfenster (Beginn/Ende frei, auch überlappend), Workshop, Workshop-Termin (Zeitfenster, Raum, Plätze), Programmpunkte ohne Anmeldung (Vorträge, Pausen)
    - "Veranstaltungs-Einstellungen (R-11): Anmeldezeitraum (Start 2026-11-25, Ende einstellbar), Gesamtkapazität (0 = unbegrenzt), Workshop-Limit je Person (0 = keins), Workshop-Wahl Pflicht/freiwillig, Nachrück-Annahmefrist (48 h), Grenze für automatisches Nachrücken (14 Tage vor dem Symposium), Stichtage für Workshop-Änderung, Essens-Änderung und Storno (E-31), Berufsgruppen-Liste (E-21), Veranstaltungsinfos mit CME-Angaben (E-22)"
    - Regel: überschneidende Termine gesperrt (E-20)
    - "Team-Login aus AP-5 vorgezogen (Admin 2026-10-29), damit das Team Programm und Einstellungen selbst pflegen kann: gemeinsame Konten-Tabelle mit Rollen (O-28, E-42) statt team_konto; Login mit Passwort und Pflicht-Zweitfaktor (E-11); Rollen Admin/Betreiber; Team-Bereich mit Reitern Programm und Einstellungen"
    - "Platzhalter entfernen: Eckdaten der Startseite kommen seit Schritt 2 aus den Einstellungen (erledigt); freie Plätze aus der Platzzählung (AP-4); Beispielprogramm durch das echte Programm ersetzt (Schritt 3, erledigt)"
    - "Ergänzt durch die Mockups: Programm-Modell, Typen, Dozierende, Workshop-Blöcke, Entwurf/Veröffentlichen, Team-Reiter „Programm“ (E-39); freie Plätze X/Y auf der Startseite (E-40)"
  abnahmekriterien:
    - Änderungen erscheinen sofort auf der Startseite
    - Plätze können nicht unter die Zahl bereits vergebener Plätze gesenkt werden (Warnung; Überhang bleibt bestehen)
    - jede Einstellung wirkt nachweislich (Prüfprotokoll)
    - "Schritt 1: ohne zweiten Faktor kein Zugriff auf den Team-Bereich; Admin sieht keine Team-Konten"
  schritte:
    - {nr: 1, titel: "Konten und Team-Login", status: "umgesetzt, auf Staging vom Admin genutzt (zweiter Faktor funktioniert)"}
    - {nr: 2, titel: "Veranstaltungs-Einstellungen", status: "umgesetzt, Staging offen"}
    - {nr: 3, titel: "Programm", status: "umgesetzt, Staging offen"}
  status: "umgesetzt (Schritt 1 bis 3), Abnahme auf Staging offen"
  ergebnis: "Schritt 1: Tabelle konto mit Rollen ersetzt team_konto (Migration 4, Konten mit gleicher id übernommen); Login mit Passwort und Pflicht-TOTP inkl. Einrichtung per QR-Code, Wiederherstellungscodes, Wiederholungsschutz; Einrichtungs-/Passwortlinks; Team-Bereich mit Übersicht, Mein Konto, Team-Konten (Betreiber); Rollenwechsel mit eigenem Code; Ratenschutz für Login und Codes; Notzugang mit Installationsschlüssel und Notweg auf der Kommandozeile; Login-Seiten von der Wartung ausgenommen. Details E-43. Schritt 2: Reiter „Einstellungen“ mit allen Veranstaltungs-Einstellungen nach Katalog (lib/veranstaltung_lib.php), Prüfung mit Fehleranzeige am Feld, Eckdaten der Startseite aus den Einstellungen (Platzhalter entfernt), Hinweis „Anmeldung ab …“. Details E-44. Schritt 3: Reiter „Programm“ mit Tagesplan, Zieh-Griffen, Formular je Typ, Terminen (+ Termin, Duplizieren), Dozierenden mit Foto, Vorschau, Verwerfen und Veröffentlichen; Startseite mit Popups, Zeitraster (Desktop) und Liste (Handy); Beispielprogramm entfernt; Test-Beispieldatensatz in tools/testdaten. Details E-45. Überschneidende Termine (E-20) und belegte Plätze wirken mit der Anmeldung (AP-4)"
  probleme:
    - {problem: "Kein Mailversand vor AP-6, neue Team-Mitglieder brauchen trotzdem einen Weg ins Konto", loesung: "Einrichtungslink wird dem Betreiber einmal angezeigt; er gibt ihn selbst weiter (E-43)"}
    - {problem: "NAdoku versiegelt mit eigenem Serverschlüssel in config.php; ein weiterer Eintrag hätte die Einrichtung auf Staging und Produktion erschwert", loesung: "Schlüssel per HKDF aus dem vorhandenen geheimnis abgeleitet (E-43)"}
    - {problem: "Bliebe der einzige Betreiber ohne Handy und Codes, käme niemand mehr in den Team-Bereich", loesung: "Notzugang im Browser mit dem Installationsschlüssel (O-34, E-43), dazu cli/konto.php für Server mit Kommandozeile"}
    - {problem: "Aktionen-Spalte der Konten-Tabelle sprang aus der Tabelle (Zelle als Flexbox)", loesung: "Flexbox in ein inneres Element verlegt; im Browser bei 390 und 1280 px geprüft"}
    - {problem: "Konten-Tabelle auf Tablet und Handy rechts abgeschnitten (Knöpfe halb verdeckt); der erste Browser-Durchlauf nahm scrollbare Tabellen von der Prüfung aus und sah es nicht, gefunden beim Ansehen der Bildschirmfotos", loesung: "Tabellen mit Klasse .karten unter 960 px als Karten; der Durchlauf prüft Tabellen jetzt mit (verdecktes Seitwärts-Scrollen ist ein Fehler); Gegenprobe ohne Karten meldet den Fehler in allen Engines"}
    - {problem: "Bitwarden erkannte das Code-Feld in Firefox nicht (Admin auf Staging); Firefox gibt autocomplete=one-time-code nicht als Eigenschaft weiter, Bitwarden sucht dann Stichwörter", loesung: "Feldname totp statt code (wie im Familien-Server); Browser-Durchlauf prüft das auf jeder Seite"}
    - {problem: "Mit dem Reiter „Einstellungen“ passten die Team-Reiter auf dem Handy nicht mehr in eine Zeile, „Team-Konten“ lag rechts außerhalb (Browser-Durchlauf, 36 Fehler)", loesung: "Reiter brechen in eine zweite Zeile um"}
    - {problem: "Für die Einstellungsseite gibt es kein Mockup", loesung: "aus vorhandenen Bausteinen gebaut (Kasten, Formularfelder, Team-Reiter); Freigabe beim Ansehen auf Staging"}
    - {problem: "Meldung nach dem Ziehen nannte nur das Ende („19:45“ statt „19:15–19:45“): in PHP gehört ein direkt folgendes „–“ (UTF-8) zum Variablennamen, \"$beginn–$ende\" las eine unbekannte Variable", loesung: "{$beginn}–{$ende}; HTTP-Test prüft den Meldungstext; Suche im ganzen Code nach Variablen mit direkt folgendem Nicht-ASCII-Zeichen (keine weiteren)"}
    - {problem: "Zeitraster ragte auf Tabletbreite rechts hinaus (Mindestbreite 640 px in einer gut 560 px breiten Spalte) und die letzte Skalen-Beschriftung stand halb über dem Rand", loesung: "Mindestbreite entfernt, Namensspalte schrumpft mit; Randbeschriftungen bündig"}
    - {problem: "Termintabelle im Formular rechts abgeschnitten (Duplizieren, entfernen, auf dem Handy die Plätze); ich hatte sie als scroll-erlaubt markiert und damit selbst von der Prüfung ausgenommen, gefunden beim Ansehen der Bildschirmfotos", loesung: "Termine als umbrechende Zeilen mit Beschriftung je Feld; die Prüfung auf Abgeschnittenes gilt jetzt für jeden Rahmen mit overflow (fand danach sofort die Skalen-Beschriftung)"}
    - {problem: "Kästchen (Dozierende, entfernen) bekamen Polsterung und Breite der Textfelder, weil die allgemeine Regel .feld input später im CSS steht", loesung: "eigene Regel für Kästchen in Formularfeldern"}
    - {problem: "Testbrowser zeigten Zeitfelder als 07:30 PM (Admin: wir brauchen das deutsche Format); Chromium und Firefox richten die Felder nach der Umgebung des Browserprozesses, nicht nach der Spracheinstellung", loesung: "Durchlauf startet die Browser mit LANG=de_DE.UTF-8 (Firefox mit Übernahme der Systemeinstellung); an einer Testseite in allen Engines verglichen, Bildschirmfotos zeigen 19:30 und 20.01.2027"}
    - {problem: "Playwright kann in WebKit unter Linux kein natives Ziehen auslösen", loesung: "dort löst der Durchlauf dieselben Drag-Ereignisse im Browser aus; Chromium und Firefox ziehen echt"}
    - {problem: "Test zum Wiederholungsschutz der Einmalcodes schlug zufällig fehl, wenn eine 30-s-Grenze zwischen zwei Aufrufen lag", loesung: "Code einmal erzeugen und wiederverwenden"}

- id: AP-4
  titel: Anmeldung, Einmal-Links, Warteliste und Nachrücken
  ziel: "Anmeldung ohne Konto, Verwaltung per Einmal-Link, Warteliste je Workshop-Termin mit Nachrück-Angeboten, Stichtage"
  abhaengig_von: [AP-3]
  umfang:
    - "Anmeldeformular: Felder nach E-21 (EFN nur bei Ärztin/Arzt, freiwillig, mit Prüfziffer, E-22), Essenswahl (E-10), Workshop-Wahl mit Regeln aus den Einstellungen, freiwilliges Newsletter-Häkchen (E-14), Einwilligung Datenschutz; Option „Konto anlegen“ (AP-4b)"
    - Spamschutz (Honeypot, Zeitstempel, Proof-of-Work, Ratenschutz, Wegwerfadressen)
    - Bestätigung per Mail (Double-Opt-In), danach gilt die Anmeldung; unbestätigte Anmeldungen verfallen nach einstellbarer Frist
    - Einmal-Link-Anforderung über Mailadresse (gleiche Antwort für alle Fälle); Link öffnet die eigene Anmeldung: Workshops und Essen ändern, stornieren, EFN nachtragen
    - "Stichtage (E-31): nach dem jeweiligen Stichtag sind Workshop-Änderung, Essens-Änderung bzw. Storno für Teilnehmende gesperrt, mit Hinweis auf den Stichtag; Nachrück-Angebote enden mit der Grenze aus E-19"
    - "Ergänzt durch die Mockups: Termine mit freier Dauer, ein fester Termin je Workshop, Warteliste für weitere Termine, Tausch mit Bestätigung (E-38); Einstiegsseite und Popups (E-40)"
    - "Mailversand-Grundlage aus AP-6 vorgezogen (E-46): SMTP, Warteschlange, Vorlagen der Anmelde-Mails"
    - "Warteliste je Workshop-Termin und für die Gesamtkapazität; Nachrück-Angebot nach E-19 (Angebot per Mail mit Einmal-Link, Annahmefrist, bei Ablauf Weitergabe und Person ans Ende der Liste mit Mail, Grenze für automatische Angebote, danach manuelle Vergabe durch das Team); alles in Transaktionen (R-04)"
  nadoku_bausteine: [registrieren.php (Bremsen), pow.js, email_lib, wegwerfdomains.txt, Token-Muster, einwilligung_lib]
  abnahmekriterien:
    - Paralleltest: gleichzeitige Anmeldungen auf den letzten Platz vergeben ihn genau einmal
    - Storno löst Angebot an die nächste Person aus; Ablauf der Frist gibt das Angebot weiter und setzt die Person ans Ende; nach der Grenze keine automatischen Angebote mehr
    - abgelaufene oder benutzte Links funktionieren nicht mehr
    - EFN mit falscher Prüfziffer wird abgelehnt; EFN-Feld erscheint nur bei Ärztin/Arzt
    - nach einem Stichtag ist die jeweilige Änderung für Teilnehmende gesperrt, für das Team nicht
  status: "umgesetzt, Abnahme auf Staging offen"
  ergebnis: "Anmeldeformular /anmelden (Felder nach E-21, EFN mit Prüfziffer, Essen, Workshop-Wahl mit fester Platz je Workshop und Wartelisten, Sperre bei Überschneidung, Newsletter-Wunsch, Einwilligung) mit Spamschutz; Bestätigung per Mail mit Frist (Einstellung); Einmal-Links (48 h, einmal, erst per Klick verbraucht); „Deine Anmeldung“ mit Einstieg (Link per Mail), Übersicht, Workshops/Essen/Daten ändern (neue Adresse erst nach Bestätigung), Storno, Nachrück-Angebote mit Tausch-Bestätigung; Stichtage am Knopf; Wartelisten je Termin und für das Symposium; Nachrücken mit Annahmefrist, Weitergabe ans Listenende und Grenze; Job „anmeldung“ (Fristen, Angebote, Nachrücken) und „mail“ (Warteschlange); Mailversand per SMTP mit Warteschlange (Grundlage aus AP-6); freie Plätze X / Y auf der Startseite und im Programm; Team-Reiter „Anmeldungen“ zum Lesen; Test-Beispieldatensatz um Anmeldungen erweitert. Details E-46"
  probleme:
    - {problem: "AP-4 braucht Mails (Bestätigung, Links, Angebote), der Versand stand erst in AP-6", loesung: "Grundlage vorgezogen (Admin 2026-10-29, E-46); Zugangsdaten vorerst in config.php"}
    - {problem: "„Verwerfen“ im Programm löscht alle Programmpunkte und legt sie neu an; ein Fremdschlüssel von Buchungen auf Termine hätte das blockiert oder Buchungen mitgelöscht", loesung: "Plätze beziehen sich auf den veröffentlichten Stand (ohne Fremdschlüssel); Veröffentlichen prüft unter der Platzsperre, dass belegte Termine bleiben"}
    - {problem: "Mail-Scanner öffnen Links vorab und hätten Einmal-Links entwertet", loesung: "Link-Seite verbraucht erst beim Klick auf „Weiter“ (POST)"}
    - {problem: "Gleichzeitige Anmeldungen auf den letzten Platz", loesung: "eine MySQL-Sperre für alle Platzvergaben, darin die Transaktion; Paralleltest mit 20 Prozessen: genau 1 Platz, 19 Warteliste (T-137)"}
    - {problem: "Ohne eingetragenen Absender ging „From: <>“ hinaus", loesung: "Rückfall anmeldung@ der Haupt-Domain (E-13)"}
    - {problem: "Browser-Durchlauf: Honigtopf außerhalb des Bildes galt als abgeschnitten; langer Wartelisten-Chip ragte auf dem Handy aus der Übersicht", loesung: "Honigtopf ganz ausgeblendet (display: none); Chips in der Übersicht umbrechen"}

- id: AP-4b
  titel: Konten für Teilnehmende
  ziel: "Optionales Konto mit Profil (E-30); Einmal-Links bleiben der Weg ohne Konto"
  abhaengig_von: [AP-4]
  termin: "Ziel 2026-11-25; Plan B nach E-33: unmittelbar nach dem Anmeldestart"
  umfang:
    - Registrierung mit E-Mail und Passwort (password_hash), Bestätigung per Mail; Spamschutz wie beim Anmeldeformular
    - Konto anlegen beim Anmelden, nachträglich über den Einmal-Link oder ohne Symposium-Anmeldung
    - Login, Passwort vergessen (Token-Muster), Logout; Ratenschutz; kein zweiter Faktor
    - "Profil: E-Mail ändern (neue Adresse erst nach Bestätigung gültig, Anmeldung und Newsletter ziehen mit), Passwort ändern, Berufsgruppe, Institution, EFN; Anmeldung, Workshops, Essen und Newsletter-Listen verwalten (gleiche Regeln und Stichtage wie per Einmal-Link); Konto löschen"
    - Team-Bereich: Konten sehen, mit Anmeldung verknüpfen, Passwort-Reset auslösen, sperren, löschen
  nadoku_bausteine: [Token-Muster, ratelimit_lib, Login-Muster (klassisch, ohne E2E)]
  abnahmekriterien:
    - Anmeldung ohne Konto funktioniert unverändert
    - Konto nachträglich über Einmal-Link angelegt → Anmeldung ist im Profil sichtbar
    - E-Mail-Änderung ohne Bestätigung bleibt wirkungslos
    - Stichtage gelten im Profil genauso wie per Einmal-Link
  status: "umgesetzt, Abnahme auf Staging offen"
  ergebnis: "Konten für Teilnehmende: anlegen beim Anmelden (Häkchen), aus „Deine Anmeldung“ oder ohne Anmeldung (/konto/neu); Bestätigung per Mail; Passwort mindestens 10 Zeichen; gemeinsamer Login (/einloggen und Kasten auf „Deine Anmeldung“, Team weiter zum zweiten Faktor); „Mein Konto“ mit Profil, neuer Adresse, Passwort ändern, Konto löschen mit Wahl; „Passwort vergessen“; automatische Verknüpfung mit der Anmeldung; eingeloggt anmelden ohne zweite Bestätigung; Team-Liste mit Spalte Konto; Migration 7. Details E-48"
  probleme:
    - {problem: "Der Login für alle soll unter /einloggen und im Kasten auf „Deine Anmeldung“ gehen, Team und Teilnehmende haben aber getrennte Sitzungen (Cookies) und CSRF-Token", loesung: "Login-Prüfung als gemeinsame Funktion; nach dem Passwort wechselt die Seite in die passende Sitzung (sitzung_wechseln), das CSRF-Token der aufrufenden Seite ist da schon geprüft"}
    - {problem: "Bestehender Test zählte alle Konten; mit Leas Teilnehmenden-Konto stimmte die Zahl nicht mehr", loesung: "Test zählt nur Team-Konten"}
    - {problem: "Testadresse alt@example.org war in den Tests schon für ein Team-Konto vergeben, das Aufräumen unbestätigter Konten schien zu versagen", loesung: "eigene Testadresse; Aufräumen löscht nachweislich nur unbestätigte Teilnehmenden-Konten"}

- id: AP-5
  titel: Team-Bereich
  ziel: "Team meldet sich sicher an, sieht Überblick und Statistik und verwaltet Anmeldungen"
  abhaengig_von: [AP-4, O-14]
  umfang:
    - "Team-Login und Rollen: mit AP-3 Schritt 1 vorgezogen (E-43); Passkeys (O-14) und Team-Mails (Einladung, Passwort vergessen) später mit AP-6 (Admin 2026-10-29)"
    - Übersicht (Startseite des Team-Bereichs): Kennzahlen, offene Aufgaben (manuelle Vergabe nach der Nachrück-Grenze, Mail-Fehler)
    - "Statistik-Seite (Admin 2026-10-29): alles einsehbar – Anmeldungen gesamt und Verlauf, je Workshop-Termin (belegt/frei/Warteliste/offene Angebote), Essenszahlen, Berufsgruppen, Institutionen, EFN-Quote, Newsletter-Listen, Konten, Anwesenheit (nach AP-10); Diagramme, Filter nach Status, Export jeder Ansicht"
    - Anmeldungen suchen, ansehen, ändern, stornieren, manuell anlegen, Plätze von der Warteliste manuell vergeben – auch nach den Stichtagen (E-31)
    - Export (CSV): Teilnehmerliste, Listen je Workshop-Termin, Essensliste, CME-Liste (Name, EFN)
    - Betreiber-Einstellungen: Team-Konten, Hostnamen und Absenderadressen (E-27), SMTP-Postfächer, Rechtstexte
    - Audit-Protokoll aller Änderungen durch das Team
    - "Ergänzt durch die Mockups: Reiter-Gliederung, Personen, Workshops (Überbuchen mit Bestätigung), Statistik mit Export-Kachel, Rollenwechsel mit zweitem Faktor (E-41); Bearbeitung der pflegbaren Texte und Rechtstexte (Tabelle inhalt, AP-2)"
  nadoku_bausteine: [totp_lib (Kern), passkey_lib (O-14), serverkrypto_lib (sk_versiegeln), Rollen- und Listenmuster aus admin_users.php]
  abnahmekriterien:
    - ohne zweiten Faktor kein Zugriff auf den Team-Bereich
    - Admin kann keine Team-Konten, Betreiber-Einstellungen oder Rechtstexte ändern
    - Zahlen auf der Statistik-Seite stimmen mit der Datenbank überein
    - Team kann nach einem Stichtag ändern, Teilnehmende nicht
  status: "umgesetzt, Abnahme auf Staging offen"
  ergebnis: "Übersicht mit Kennzahlen und „Zu erledigen“; Personen (Suche, Filter, Bearbeiten auch nach Stichtagen, Überbuchen und Tausch mit Bestätigung, Person anlegen, Einmal-Link, Konto-Aktionen, Rolle); Workshops (Termine, Teilnehmende, Warteliste, Platz geben, Angebot, Entfernen); Statistik mit Filter und SVG-Balken; CSV-Exporte; Texte (Startseite, Rechtstexte für Betreiber); Protokoll; Betrieb mit Hostnamen und Absender. Details E-49"
  probleme:
    - {problem: "Tabellen seit AP-4 nutzten data-titel statt data-label; in der Kartenansicht auf schmalen Bildschirmen fehlten deshalb die Spaltenbeschriftungen", loesung: "auf data-label umgestellt (gefunden beim Ansehen der Bildschirmfotos)"}
    - {problem: "Tabellen in der schmalen Listenspalte von Personen und Workshops waren auf dem Desktop zu breit", loesung: "dort immer Kartenansicht; ausgewählte Person bzw. Termin steht auf schmalen Bildschirmen über der Liste"}
    - {problem: "Die Prüfung auf Abgeschnittenes meldete nur für Screenreader sichtbare Beschriftungen (.sr) und Eingabefelder mit langem Text", loesung: "beide aus dieser Prüfung genommen – sie sind absichtlich so"}
    - {problem: "Diagramme brauchen Breiten, die Sicherheitsrichtlinie verbietet Inline-Stile", loesung: "Balken als SVG mit width-Attribut"}

- id: AP-6
  titel: Mailversand und Rundmails
  ziel: "Zuverlässiger Versand mit Prioritäten und Tageslimit; Rundmails an Teilnehmende"
  abhaengig_von: [AP-1, O-02]
  umfang:
    - "SMTP-Client, Warteschlange mit Priorität und Tageslimit, Wiederholungen und die Vorlagen der Anmelde-Mails sind mit AP-4 vorgezogen (E-46); Absender je Postfach in der Oberfläche, Zugangsdaten bleiben in config.php (Admin 2026-10-29/30, E-50)"
    - "Team-Mails aus AP-5 übernommen: Einladung und „Passwort vergessen“ für Team-Konten"
    - Warteschlange mit Priorität (System vor Rundmail/Newsletter), Tageszähler je Postfach, Wiederholungen, Inhalt nach Versand leeren
    - Mail-Vorlagen: Bestätigung, Einmal-Link, Änderung, Storno, Nachrück-Angebot, Angebot abgelaufen, Platz erhalten, Wartelistenplatz, Zertifikat verfügbar
    - Rundmail an Teilnehmende mit Filter (alle, je Workshop-Termin, Warteliste, Berufsgruppe); Vorschau und Testversand an sich selbst
    - Anzeige im Team-Bereich: Warteschlange, Tageskontingent, Fehler
    - "Ergänzt durch die Mockups: Mail-Editor mit selbst gehosteten, eingebetteten Bildern, eingeschränktes HTML, Archiv gesendeter Mails (E-41); Abgrenzung Mailings/Newsletter O-29"
  nadoku_bausteine: [smtp.php, mail_lib (Muster), jobs_lib]
  abnahmekriterien:
    - Rundmail über dem Tageslimit wird auf Folgetage verteilt, Bestätigungsmails gehen trotzdem sofort raus
    - Mails kommen bei gängigen Anbietern an (Gmail, GMX/Web.de, Outlook) und landen nicht im Spam
  status: "umgesetzt, Abnahme auf Staging offen"
  ergebnis: "Reiter „Mailings“: Editor mit Bildern und Platzhaltern, Empfängerauswahl, Vorschau, Testmail, Planen, Senden, Archiv mit Empfängerliste; zweites Postfach newsletter@ mit eigenem Tageslimit; Rundmails verteilen sich auf mehrere Tage, Bestätigungen gehen vor; Einladung und „Passwort vergessen“ für Team-Konten per Mail; Absender je Postfach unter „Betrieb“. Details E-50. Zustellbarkeit (T-165) prüft der Admin auf Staging"
  probleme:
    - {problem: "Sicherungen sind JSON-Zeilen; Bilder als Binärdaten in der Datenbank wären darin beschädigt worden", loesung: "Bilder als Dateien neben den Fotos der Dozierenden, in der Sicherung wie diese base64-kodiert; Prüfung der Sicherung kennt die neuen Dateinamen"}
    - {problem: "Ein Einmal-Link für {link} wäre bei Mailings über mehrere Tage schon abgelaufen", loesung: "Mail erst beim Versand zusammensetzen; die Warteschlange enthält nur Verweis auf Mailing und Anmeldung"}
    - {problem: "WebKit auf dem Handy: lange Einträge in Auswahlfeldern machten die Seite breiter als den Bildschirm", loesung: "Formularfelder mit begrenzter Spalte (minmax), Termine als Gruppen mit kurzen Einträgen, Absender-Adressen als Hinweis unter dem Feld"}
    - {problem: "Die Vorschau braucht Stile im HTML, die Sicherheitsrichtlinie der Seiten verbietet sie", loesung: "eigene Seite für die Vorschau mit eigener Richtlinie (Stile ja, Skripte nein), im iframe mit sandbox"}

- id: AP-7
  titel: Newsletter
  ziel: "Mehrere Newsletter-Listen mit Double-Opt-In, unabhängig von der Symposium-Anmeldung"
  abhaengig_von: [AP-6]
  umfang:
    - Listen anlegen (mind. „Wintersymposium“, „[Marke]“) mit Absender je Liste (E-27); öffentliches Anmeldeformular mit Listenauswahl und Spamschutz
    - Double-Opt-In, Abmeldelink je Mail und List-Unsubscribe, Verwaltung der eigenen Listen per Einmal-Link
    - Verzahnung: Häkchen bei der Symposium-Anmeldung trägt nach Bestätigung in die Liste ein
    - Versand an eine oder mehrere Listen über die Warteschlange (E-13); Nachweis der Einwilligung (Zeitpunkt, Fassung)
  abnahmekriterien:
    - ohne Bestätigung kein Newsletter-Versand
    - Abmeldung wirkt sofort und ohne Login
  status: "umgesetzt, Abnahme auf Staging offen"
  ergebnis: "Listen mit Double-Opt-In und Nachweis der Einwilligung; Seite /newsletter, Bestätigen, Verwalten, Abmelden mit einem Klick (auch List-Unsubscribe One-Click); Häkchen bei der Anmeldung mit eigener Bestätigungsmail; Mein Konto; Reiter „Newsletter“ (Listen, Abonnierende, Einladen); Versand über Mailings an eine oder mehrere Listen; Statistik und CSV. Details E-52"
  probleme:
    - {problem: "Die Empfänger-Felder im Mailings-Editor hießen data-art – derselbe Name, den der einheitliche Dialog für seine Farbe nutzt", loesung: "umbenannt in data-empfaenger, damit sich die Skripte nicht in die Quere kommen"}
    - {problem: "Ein Abmelde-Link braucht kein Login, darf aber nicht von Dritten erraten werden", loesung: "zufällige Tokens (48 Hex-Zeichen), nur als Hash gespeichert, je Mail neu; One-Click per POST ohne Sitzung"}

- id: AP-8
  titel: Kaneo-Instanz
  status: entfallen   # E-15: bestehendes Kaneo wird mitgenutzt; Einladung des Teams durch den Admin

- id: AP-10
  titel: Teilnahme und Zertifikate
  ziel: "Team erfasst die Anwesenheit; Teilnehmende laden danach ihr CME-Teilnahmezertifikat als PDF herunter"
  abhaengig_von: [AP-5, AP-6, O-16, O-19]
  termin: Anwesenheitserfassung einsatzbereit zum 2027-01-20
  umfang:
    - Anwesenheit je Anmeldung erfassen (Liste mit Suche, auch auf dem Handy bedienbar; Massenaktion „alle anwesend“ mit Ausnahmen)
    - "Zertifikat: Entwurf vom Admin (E-22); die App setzt Name, Datum, ggf. EFN darauf; Erzeugung in PHP ohne Composer (O-19)"
    - Freischaltung durch das Team (einzeln oder alle); Mail „Zertifikat verfügbar“ mit Einmal-Link; Download über die Einmal-Link-Seite
    - CME-Export für die Meldung an die Ärztekammer (Name, EFN, Anwesenheit)
    - "Ergänzt durch die Mockups: PDF-Listen (Unterschriftenliste mit EFN-Barcode, Workshop- und Wartelisten, Sortierung) (E-41); Art der Anwesenheitserfassung O-31, Barcode-Format O-30"
  abnahmekriterien:
    - ohne erfasste Anwesenheit kein Zertifikat
    - PDF öffnet in gängigen Viewern, Name und Umlaute korrekt
  status: "umgesetzt 2026-10-30, Abnahme auf Staging offen (E-57)"
  ergebnis: "Reiter Teilnahme (Anwesenheit je Symposium und Workshop, nur Ausnahmen), Unterschriftenliste mit EFN-Barcode, CME-Liste nur Anwesende, Zertifikat nach Entwurf C mit Unterschrift (PNG), Freischaltung einzeln oder alle mit Mail, Download unter „Meine Anmeldung“; Migration 14; Prüfungen T-190 bis T-195, T-251 bis T-253"
  probleme:
    - {problem: "Text nach gedrehten Elementen im PDF in falscher Farbe (unsichtbar)", loesung: "Nach jeder Drehung Farben, Linienstärke und Schrift neu ausgeben (export_lib)"}
    - {problem: "Rundmails blieben liegen, sobald am Tag 4–9 Mails verschickt waren: Tageslimit wurde in SQL als Text verglichen (Fehler seit AP-6)", loesung: "Vergleich in PHP, Regressionstest in lauf.php"}
    - {problem: "Neues Pflichtfeld „Name“ hätte gespeicherte Einstellungen und Testdaten ungültig gemacht", loesung: "Feld optional, leer gilt „Wintersymposium“"}
    - {problem: "Ein Entwurf als PDF-Vorlage (O-19) lag nicht vor", loesung: "Zertifikat nach dem gewählten Entwurf C direkt mit tFPDF gezeichnet; keine Vorlage, kein FPDI nötig"}

- id: AP-11
  titel: Mehrere Veranstaltungen
  ziel: "Weitere Veranstaltungen (Symposien und Abende) mit demselben Grundmuster; immer eine aktuelle, vergangene als Rückblick; Profil zeigt besuchte Veranstaltungen"
  abhaengig_von: [AP-4, AP-4b, AP-5, AP-10]
  umfang:
    - "Veranstaltung als Rahmen mit Kürzel und Status; Einstellungen, Texte, Programm, Anmeldungen, Plätze, Mailings, Teilnahme je Veranstaltung (E-58)"
    - "Team: Auswahl im Kopf, Seite Veranstaltungen (anlegen, kopieren, aktuell machen, abschließen), Schreibschutz für abgeschlossene"
    - "Öffentlich: /<kürzel>, Rückblick für abgeschlossene; Mein Konto mit besuchten Veranstaltungen und Zertifikaten; Daten übernehmen für Wiederkehrende"
    - "Bausteine je Veranstaltung: Essen, Fortbildungspunkte, Teilnahmebescheinigung"
  status: "umgesetzt 2026-10-31, Abnahme auf Staging offen (E-58)"
  ergebnis: "Migration 15 (bestehende Daten = Veranstaltung 1 „wintersymposium2027“); Kontext je Anfrage; Seite Veranstaltungen; Archiv unter dem Kürzel; Rückblick im Konto; Daten übernehmen per Link; Prüfungen T-254 bis T-259"
  probleme:
    - {problem: "Termin 0 (Platz beim Symposium) gibt es in jeder Veranstaltung – Belegung und Wartelisten hätten sich vermischt", loesung: "platz.veranstaltung_id und Filter in allen Abfragen"}
    - {problem: "Verwerfen, Veröffentlichen und Nachrücken wirkten auf das ganze Programm", loesung: "auf die Veranstaltung des Kontexts beschränkt; Eingriffe in fremde Programmpunkte abgewiesen"}
    - {problem: "Einstellungen werden an sehr vielen Stellen gelesen", loesung: "einstellung() leitet Veranstaltungs-Schlüssel an va_einstellung weiter"}
    - {problem: "Feste Texte „Wintersymposium“ in Mails und Kopfzeilen", loesung: "Kurzname je Veranstaltung"}

- id: AP-18
  titel: "Startseite mit Vorschau, Einstellungen als Übersicht"
  ziel: "Jede Veranstaltung gestaltet ihre Startseite selbst, mit Vorschau für Desktop, Handy und Tablet, ohne dass das Layout kaputtgehen kann; die Einstellungen zeigen den Stand auf einen Blick"
  quelle: "E-70, E-68, Mockup (Canvas, siehe E-70): Blätter „B – Übersicht mit Kacheln“, „Startseite bearbeiten – Desktop“ und „– Handy“"
  abhaengig_von: [AP-17]
  hinweis: "Baut auf den Helfern und dem Komponentenblatt aus AP-17 auf (E-69 (2)); neue Klassen nur mit Eintrag im Komponentenblatt (E-64)."
  reihenfolge: "Unterpunkte 1 bis 8 nacheinander; ein PR"
  umfang:
    - nr: 1
      titel: "Felder der Startseite je Veranstaltung"
      loesung:
        - "Texte je Veranstaltung (wie die bisherigen start_*): Zeile über dem Titel, Titel, Untertitel, Sticker, Zeile und Überschrift „Worum es geht“, drei Kacheln (Titel, Text), Zeile und Überschrift des Programm-Abschnitts, Merke · Fortbildungspunkte"
        - "Startwerte beim Update: Zeile und Titel leer (= automatisch wie heute), Programm-Abschnitt mit den bisher festen Texten „Programm“ / „Der Abend im Überblick“, übrige wie gespeichert"
        - "start.php: leere Felder und leere Abschnitte erscheinen nicht; Eckdaten und Newsletter-Hinweis unverändert fest"
      test: "lauf.php: leeres Feld → Abschnitt fehlt im HTML; Startwerte nach Migration; http_tests: Startseite zeigt eigene Programm-Überschrift"
    - nr: 2
      titel: "Titel: Lila und Trennstelle"
      loesung:
        - "Editor im Titel-Modus mit genau zwei Knöpfen: „Lila“ (Auszeichnung, gespeichert als em) und „Trennstelle“ (weiches Trennzeichen, im Editor sichtbar markiert); die Bereinigung lässt im Titel nur diese beiden zu"
        - "Ohne Lila-Markierung: erstes Wort weiß, Rest lila (E-68); leer: Name der Veranstaltung"
      test: "lauf.php: Bereinigung entfernt alles außer em und Trennstelle; Regel ohne Markierung; Browser: Knöpfe setzen und entfernen"
    - nr: 3
      titel: "Titel: automatische Größe"
      loesung:
        - "Server bestimmt den längsten unteilbaren Teil (Wörter; an Trennstellen geteilt) und ordnet den Titel einer Größenstufe zu (Klasse am Titel); je Stufe Größen für Handy bis Desktop in site.css, nie unter einer Mindestgröße. Zahl und Werte der Stufen legt die Umsetzung fest und dokumentiert sie im Komponentenblatt"
        - "Getrennt wird nur an Trennstellen (hyphens: manual); passt ein Teil selbst in der Mindestgröße nicht, darf der Browser trennen (Notfall) und die Vorschau warnt"
      test: "lauf.php: Stufe je Länge (kurz, mittel, lang, mit Trennstelle); Browser Stufe 2: Startseite mit langem Titel in 390/768/1440 px ohne seitliches Scrollen, Trennung nur an der Trennstelle"
    - nr: 4
      titel: "Ohne aktuelle Veranstaltung"
      loesung:
        - "Kopf der Startseite: Zeile und Titel aus der Dachmarke (heute Einstellung reihe_name) statt aus Standardwerten einer nicht vorhandenen Veranstaltung; „Programm“ in der Navigation ausgeblendet"
      test: "http_tests und Browser: aktuelle Veranstaltung abgeschlossen → Titel = Dachmarke, kein Link „Programm“"
    - nr: 5
      titel: "Seite „Startseite“ unter Verwaltung"
      loesung:
        - "Eigene Seite (Unterreiter Verwaltung → Startseite, Rechte wie Einstellungen, Schreibschutz bei abgeschlossener Veranstaltung); Aufbau nach Mockup: Abschnitte Kopf, Worum es geht, Programm, Merke · Fortbildungspunkte; Hinweis „fest: Eckdaten, Newsletter-Hinweis“; Verwerfen / Speichern"
        - "Die Startseiten-Felder verschwinden aus den Einstellungen; die Weiterleitung von E-68 (2) entfällt"
      test: "http_tests: Admin speichert, Startseite zeigt die Werte; abgeschlossene Veranstaltung nur lesen; Browser Stufe 2"
    - nr: 6
      titel: "Vorschau"
      loesung:
        - "Vorschau-Endpunkt (POST mit CSRF, Team-Rechte): zeichnet die echte Startseite mit den Formularwerten, ohne zu speichern, ohne Navigation zum Wegklicken (Links tot), nicht zwischengespeichert; Anzeige in einem iframe derselben Herkunft (Kopfzeilen dafür nur auf diesem Endpunkt lockern)"
        - "Gerätewahl Desktop · Handy · Tablet (Desktop vorausgewählt; in der schmalen Ansicht Handy, O-49): iframe in 1440 / 390 / 768 px, passend verkleinert; Aktualisierung kurz nach dem Tippen"
        - "Ab breitem Bildschirm Vorschau rechts, mitlaufend; schmaler unter dem Formular, aufklappbar"
        - "Hinweise über der Vorschau: Titel getrennt (an Trennstelle: Info; ohne: Warnung), leere Kachel erscheint nicht, Größenstufe des Titels"
        - "Ohne JavaScript: Formular funktioniert, Vorschau fehlt mit Hinweis"
      test: "http_tests: Vorschau ohne CSRF 403, als Teilnehmende 403, speichert nichts; Browser Stufe 3: Gerätewahl, Aktualisierung, Hinweise"
    - nr: 7
      titel: "Einstellungen als Übersicht (Variante B)"
      loesung:
        - "Je Gruppe (Grunddaten, Bausteine, Anmeldung, Warteliste, Stichtage, Fortbildungspunkte, Bescheinigung, Berufsgruppen) eine Kachel mit Zusammenfassung des Stands; „Bearbeiten“ klappt die Gruppe auf (eine zur Zeit), Speichern und Abbrechen je Kachel; Fehler öffnen ihre Kachel"
        - "Kachel „Startseite“ mit Mini-Vorschau des Kopfs und Knopf „Startseite bearbeiten“"
        - "Handy: Kacheln einspaltig; ohne JavaScript: details-Elemente, je Kachel ein Formular"
      test: "http_tests: Speichern einer Kachel ändert nur deren Werte; Fehler zeigt die Kachel offen; Browser Stufe 3"
    - nr: 8
      titel: "Abschluss"
      loesung:
        - "Version (zweite Stelle), CHANGELOG, betrieb.md (Startseite, Einstellungen), Komponentenblatt (Titel-Stufen, Kacheln, Vorschau), Prüfprotokoll, Konzept AP-18 status/ergebnis/probleme; E-68 als teilweise ersetzt markieren"
        - "Beispieldatensatz: Startseite mit Trennstelle im Titel, eine leere Kachel; Browser-Durchlauf Stufe 3 mit den neuen Seiten"
      test: "lauf.php und durchlauf.js ohne Fehler; Zahlen in PR und Prüfprotokoll"
  status: "umgesetzt 2026-11-01 (ein PR); Staging offen"
  fortschritt:
    - {nr: 1, stand: "erledigt", notiz: "START_TEXTE mit Art und Abschnitt (neu: start_infos_kicker, start_programm_kicker, start_programm_titel; start_kicker und start_titel wieder Felder); start_werte() (gespeichert oder aus dem Formular, bereinigt), start_html() zeichnet die Startseite (start.php und Vorschau), leere Felder und Abschnitte fehlen; Migration 22 (Zeile/Titel leer, feste Texte als Werte, leere Überschrift der Kacheln = „Worum es geht“ wie bisher); neue Veranstaltung ohne Vorlage: START_STANDARD; T-309"}
    - {nr: 2, stand: "erledigt", notiz: "html_bereinigen(…, 'titel'): nur em und weiches Trennzeichen (span.trennstelle aus dem Editor und &shy; ohne Skript werden U+00AD; nie am Wortrand, nie doppelt); editor.js Modus data-editor=\"titel\" mit den Knöpfen „Lila“ und „Trennstelle“ (grüner Strich, zweiter Druck entfernt), Strg+I = Lila, kein Fett; start_titel_html() mit der Regel aus E-68; editor_attr() als Liste für feld(); T-310"}
    - {nr: 3, stand: "erledigt", notiz: "start_titel_teile()/start_titel_stufe(): längster unteilbarer Teil (Leerzeichen, nach Bindestrich, an Trennstellen; Trennstelle zählt als Strich); Stufen XL ≤ 12, L ≤ 16, M ≤ 21, S darüber (START_TITEL_STUFEN, gemessen: Anton ≈ 0,47 em je Versalzeichen, gerechnet mit 0,52 em); Mindestgröße 2rem; über 21 Zeichen titel-notfall (hyphens: auto), sonst hyphens: manual; Größen in site.css Abschnitt 14 und im Komponentenblatt; T-311"}
    - {nr: 4, stand: "erledigt", notiz: "Ohne aktuelle Veranstaltung: Titel = Dachmarke (reihe_name), keine Zeile darüber, kein Programm-Abschnitt; „Programm“ in der Navigation nur mit aktueller Veranstaltung; T-312"}
    - {nr: 5, stand: "erledigt", notiz: "team_startseite.php wieder eigene Seite (Verwaltung → Startseite, team_tor, team_schreibschutz; abgeschlossen: Felder gesperrt, ohne Editor und Knöpfe); Abschnitte Kopf, Worum es geht, Programm, Merke, Hinweis auf feste Teile, Verwerfen/Speichern; Startseiten-Felder aus den Einstellungen entfernt; Startseiten-Modus aus team_texte.php entfernt; T-313"}
    - {nr: 6, stand: "erledigt", notiz: "team_startseite_vorschau.php (POST mit CSRF, team_tor, speichert nichts; GET → zurück); seite_kopf(…, ['vorschau' => Hinweise]): einbettbar nur in derselben Herkunft (frame-ancestors 'self', X-Frame-Options SAMEORIGIN), Navigation wie für Gäste, Links ohne Wirkung (.vorschau-seite), Hinweise als data-hinweise am body; startseite.js: Formular per target ins iframe, 500 ms nach dem Tippen, Gerätewahl 1440/390/768 px skaliert, Scrollstand bleibt, Desktop bzw. in der schmalen Ansicht Handy vorausgewählt (O-49), Trennung im iframe gemessen (Info an Trennstelle, Warnung mitten im Wort), leere Kacheln; breit rechts mitlaufend, schmal aufklappbar darunter; ohne JavaScript Hinweis; T-314"}
    - {nr: 7, stand: "erledigt", notiz: "team_einstellungen.php als Übersicht: VA_GRUPPEN umbenannt und in der Reihenfolge des Mockups; je Gruppe section.einst-kachel mit details.einst-auf (name: eine zur Zeit) und eigenem Formular (Feld gruppe), Zusammenfassung va_zusammenfassung(), Bausteine als Chips; va_gruppe_pruefen() prüft die Gruppe mit allen übrigen gespeicherten Werten und speichert nur die Gruppe; Fehler öffnen ihre Kachel (auch über Gruppen hinweg); Kachel „Startseite“ mit Mini-Vorschau; „Entsperren“ entfällt (Admin 2026-11-01); abgeschlossen nur Zusammenfassungen; T-315"}
    - {nr: 8, stand: "erledigt", notiz: "Beispieldatensatz beispieldaten_startseite() (Trennstelle im Titel, dritte Kachel leer); Komponentenblatt Abschnitt „Startseite“ (Titel-Stufen, Titel-Editor, Gerätewahl, Hinweise, Kacheln); betrieb.md Abschnitte 7, 9, 10, 14; CHANGELOG; Prüfprotokoll T-309 bis T-316; Browser-Durchlauf um Seite „Startseite“ und Kachel-Abläufe erweitert, Stufe 3; T-316"}
  ergebnis: "Die Startseite hat je Veranstaltung eigene Felder (leer = nicht angezeigt) und eine eigene Seite unter Verwaltung mit Vorschau in drei Gerätebreiten. Der Titel bekommt Lila und Trennstellen über zwei Knöpfe und eine Größenstufe nach dem längsten unteilbaren Teil, sodass er auf dem Handy nicht über den Rand läuft und nur an gewollten Stellen getrennt wird. Ohne aktuelle Veranstaltung zeigt die Startseite die Dachmarke. Die Einstellungen sind eine Übersicht mit Kacheln, gespeichert wird je Kachel. Prüfungen T-309 bis T-316 lokal bestanden (lauf.php und Browser-Durchlauf Stufe 3, Zahlen im Prüfprotokoll)."
  probleme:
    - {problem: "„Leer = nicht angezeigt“ hätte bestehende Startseiten verändert: die Überschrift der Kacheln fiel bisher leer auf „Worum es geht“ zurück, Zeile und Überschrift des Programms waren fest", loesung: "Migration 22 schreibt die bisherigen Texte als Werte (leere Überschrift der Kacheln = „Worum es geht“); neue Veranstaltungen ohne Vorlage bekommen sie als Startwerte (START_STANDARD)"}
    - {problem: "Ohne aktuelle Veranstaltung sagt E-70 (7) „Zeile und Titel aus der Dachmarke“; beides gleich wäre doppelt", loesung: "Titel = Dachmarke (ein Wort ganz lila, sonst Regel aus E-68), keine Zeile darüber – vom Admin bestätigt 2026-11-01"}
    - {problem: "Kopie einer Veranstaltung übernahm den eigenen Titel der Startseite; bei neuem Namen zeigte die Startseite den alten Titel (HTTP-Test „Neue aktuelle Veranstaltung“ schlug an)", loesung: "va_anlegen() leert beim Kopieren den Titel, wenn der Name anders ist als bei der Vorlage; dann gilt der Name (vom Admin bestätigt 2026-11-01)"}
    - {problem: "Lila erscheint im Editor nicht kursiv; queryCommandState('italic') erkannte die Markierung deshalb nicht, „Lila“ ließ sich nicht wieder entfernen", loesung: "eigene Logik in editor.js: berührte em/i auflösen, sonst italic setzen; Knopfzustand aus dem DOM"}
    - {problem: "insertHTML für die Trennstelle hängte in Chromium Stil-Attribute und einen Zeilenumbruch an", loesung: "Trennstelle direkt über die Auswahl (Range.insertNode), Schreibmarke dahinter; in Chromium, Firefox und WebKit geprüft"}
    - {problem: "Messung der Trennung im iframe: Chromium meldet den Trennstrich am ersten Zeichen nach der Trennstelle, die Vorschau warnte fälschlich", loesung: "beim Umbruch zwei Zeichen davor mit auf eine Trennstelle prüfen; in drei Engines mit Trennstelle, ohne und mit überlangem Wort nachgemessen"}
    - {problem: "Stufe S liegt auf dem Handy immer über der Mindestgröße (390 px fassen bei 2rem rund 21 Zeichen)", loesung: "S verkleinert nur Tablet und Desktop; auf dem Handy trennt dann der Browser (titel-notfall), die Vorschau warnt"}
    - {problem: "Test-Plan T-314: „als Teilnehmende 403“", loesung: "wie alle Team-Seiten leitet team_tor Teilnehmende zum Einloggen um (303); geprüft wird, dass keine Vorschau entsteht"}
    - {problem: "WebKit (Linux) trennt kein Deutsch; im Komponentenblatt (Flex-Container) sprengte ein überlanges Wort trotz overflow-wrap: break-word die Seitenbreite (Stufe 3, alle Breiten)", loesung: "Titel mit overflow-wrap: anywhere – zählt auch für die Mindestbreite; getrennt wird weiter zuerst an Trennstellen (in drei Engines nachgemessen)"}
    - {problem: "Bedienungsprüfung im Browser-Durchlauf zählte schon offene Aufklapper als Fehler (Vorschau auf dem Handy, Kachel nach einem Fehler)", loesung: "Prüfskript schließt offene details zuerst und öffnet sie danach wieder"}

- id: AP-19
  titel: "Veranstaltungsreihen und Newsletter (Reihen, [Marke] mit Klinik/Präklinik)"
  ziel: "Veranstaltungen gehören zu Reihen; jede Reihe hat ihren Newsletter, [Marke] fragt nach Klinik/Präklinik; Admin-Rechte auch je Reihe"
  quelle: "E-71, E-52 (Newsletter), E-58 (mehrere Veranstaltungen), E-60 (Rechte), E-67 (Namen in Mails)"
  abhaengig_von: [AP-17, AP-18]
  hinweis: "Nach AP-18, weil die Einstellungen (Variante B) dann eine Kachel „Reihe & Zielgruppe“ bekommen. O-50 bis O-54 entschieden (Admin 2026-11-01)."
  reihenfolge: "Unterpunkte 1 bis 9 nacheinander; ein PR"
  umfang:
    - nr: 1
      titel: "Begriffe: Dachmarke"
      loesung:
        - "Einstellung „Name der Reihe“ heißt in Oberfläche und Doku „Dachmarke“ (Wert [Marke]); Mails (E-67) und Startseite nutzen sie unverändert"
      test: "http_tests: Einstellungen zeigen „Dachmarke“; Mail-Kicker unverändert"
    - nr: 2
      titel: "Reihe als eigenes Objekt"
      loesung:
        - "Neue Tabelle für Reihen (Name, Kurzname, Beschreibung, zugehörige Newsletter-Liste); Veranstaltung mit Reihe oder „einzeln“"
        - "Betrieb → Veranstaltungen: Reihen anlegen, umbenennen, löschen (nur ohne Veranstaltungen; Liste samt Abonnierenden mitgelöscht, vorher Sicherung; O-51); neue Veranstaltung wählt ihre Reihe; „Als Kopie anlegen“ übernimmt sie; Kurzname der Veranstaltung vorbelegt mit dem der Reihe"
        - "Migration: je Kurzname eine Reihe, Veranstaltungen zugeordnet (O-53); Admin prüft nach dem Update"
        - "Kachel „Reihe & Zielgruppe“ in den Einstellungen (Variante B)"
      test: "lauf.php: Migration mit zwei Wintersymposien und einem Abend; Kopie behält die Reihe; Löschen nach O-51"
    - nr: 3
      titel: "Newsletter je Reihe, automatisch"
      loesung:
        - "Anlegen einer Reihe legt ihre Newsletter-Liste an (öffentlich wählbar, Name der Reihe); Umbenennen zieht mit; die Liste „Wintersymposium“ wird der Reihe Wintersymposium zugeordnet"
        - "Team → Newsletter zeigt die Reihen-Listen mit Vermerk „gehört zur Reihe …“"
      test: "lauf.php: neue Reihe → neue Liste; Umbenennen; Zuordnung der bestehenden Liste"
    - nr: 4
      titel: "Admin-Rechte je Reihe"
      loesung:
        - "Team-Konten → Veranstaltungen: Alle / ausgewählte Reihen / ausgewählte Veranstaltungen (kombinierbar); eine freigeschaltete Reihe gilt für alle ihre Veranstaltungen, auch künftige"
        - "Wechsler, Listen, Protokoll, Mailings und Exporte wie heute über va_darf; Admins mit Recht auf eine Reihe verschicken deren Newsletter, [Marke] nur BetreiberInnen (O-52)"
      test: "lauf.php und http_tests: Admin mit Reihe sieht neue Veranstaltung der Reihe ohne neue Freigabe, fremde Reihe 403"
    - nr: 5
      titel: "[Marke] mit Interessen Klinik/Präklinik"
      loesung:
        - "Abo auf [Marke] mit Interessen Klinik und/oder Präklinik (mindestens eins); Formular „Newsletter bestellen“, Verwalten-Seite und „Mein Konto“ zeigen alle Reihen-Listen und [Marke] mit den Interessen"
        - "Einwilligungstext und Fassung ergänzt (Interessen), Export mit Interessen; docs/datenschutz-vorschlag.md angepasst"
      test: "lauf.php: Abo ohne Interesse abgelehnt; Ändern der Interessen; Export; http_tests: Formular zeigt alle Reihen"
    - nr: 6
      titel: "Zielgruppe je Veranstaltung und Versand"
      loesung:
        - "Einstellung Zielgruppe (Klinik, Präklinik, beide) je Veranstaltung (R-11)"
        - "Mailing an [Marke]: mit Bezug auf eine Veranstaltung nur an passende Interessen (beide = alle), sonst Zielgruppe von Hand; Empfängerzahl in der Vorschau"
      test: "lauf.php: Empfänger je Zielgruppe (Klinik → Klinik und beides; beide → alle)"
    - nr: 7
      titel: "Anmeldung: zwei Häkchen"
      loesung:
        - "Häkchen 1: Newsletter der Reihe („Infos zum nächsten [Kurzname der Reihe]“, nur bei Veranstaltungen mit Reihe); Häkchen 2: [Marke] mit Klinik/Präklinik, vorausgewählt nach Berufsgruppe (O-50: NotSan, RettSan → Präklinik; Pflege/MFA → Klinik; ÄrztIn, StudentIn, Sonstige → beides; als Einstellung je Berufsgruppe, R-11)"
        - "Nach der Bestätigung der Anmeldung Double-Opt-in wie E-52 mit einer gemeinsamen Bestätigungsmail für beide Listen (O-54); ersetzt die Listen-Option „bei der Anmeldung anbieten“"
      test: "http_tests: Anmeldung mit beiden Häkchen → Bestätigungsmail(s), nach Bestätigung beide Abos mit Interessen; Vorauswahl je Berufsgruppe (Browser)"
    - nr: 8
      titel: "Beispieldaten und Browser"
      loesung:
        - "Beispieldatensatz: Reihen Wintersymposium (2026, 2027) und Fortbildungsabend, Abonnierende mit Interessen, Admin mit Recht auf eine Reihe"
        - "Browser-Durchlauf: Newsletter-Formular, Anmeldung mit Häkchen und Vorauswahl, Reihen unter Betrieb, Team-Konten mit Reihen"
      test: "durchlauf.js Stufe 3"
    - nr: 9
      titel: "Abschluss"
      loesung:
        - "Version (zweite Stelle), CHANGELOG, betrieb.md (Reihen, Newsletter, Rechte), Datenschutz-Vorschlag, Prüfprotokoll, Konzept AP-19 status/ergebnis/probleme"
      test: "lauf.php und durchlauf.js ohne Fehler; Zahlen in PR und Prüfprotokoll"
  status: "umgesetzt 2026-11-01 (ein PR); Staging offen"
  fortschritt:
    - {nr: 1, stand: "erledigt", notiz: "Betrieb → Absender: Feld „Dachmarke“ (Einstellung reihe_name unverändert), Kommentare in mail_lib; Seite „Newsletter“ mit der Dachmarke in der Kopfzeile; T-317"}
    - {nr: 2, stand: "erledigt", notiz: "Tabelle reihe (Name, Kurzname, Beschreibung, liste_id), veranstaltung.reihe_id; va_reihen/va_reihe/va_reihe_von/va_reihe_pruefen/va_reihe_speichern/va_reihe_loeschen/va_reihe_setzen; Betrieb → Veranstaltungen mit Abschnitt „Reihen“ und Auswahl der Reihe beim Anlegen (wie die Vorlage, einzeln, Reihe; Kurzname vorbelegt); Migration 23 je Kurzname (O-53); Kachel „Reihe & Zielgruppe“; T-318"}
    - {nr: 3, stand: "erledigt", notiz: "newsletter_liste.art (reihe, dachmarke, weitere); Reihe anlegen legt die Liste an, Umbenennen zieht Name und Beschreibung mit; Liste „Wintersymposium“ per Name zugeordnet; Team → Newsletter: Vermerk „gehört zur Reihe …“, Name/Beschreibung einer Reihen-Liste nur bei der Reihe; T-319"}
    - {nr: 4, stand: "erledigt", notiz: "Tabelle konto_reihe; va_erlaubte_ids() schließt die Veranstaltungen freigeschalteter Reihen ein (auch künftige), va_erlaubte_reihen(); Team-Konten: Reihen und Veranstaltungen kombinierbar; rm_nl_erlaubt_ids(): Admins nur die Listen ihrer Reihen, Dachmarke und weitere nur BetreiberInnen (O-52), auch für Sichtbarkeit und Bilder der Mailings; T-320"}
    - {nr: 5, stand: "erledigt", notiz: "newsletter_abo.klinik/praeklinik; nl_listen_html() für Bestellen, Verwalten und Mein Konto (alle öffentlichen Listen, bei der Dachmarke die Interessen); nl_wahl_fehler (mindestens ein Interesse); Einwilligungstext und Export mit Interessen; Datenschutz-Vorschlag; T-321"}
    - {nr: 6, stand: "erledigt", notiz: "Einstellung zielgruppe (beide, klinik, praeklinik); Auswahl „nl:…;ziel:klinik|praeklinik|va:<id>“, nl_empfaenger() filtert nur die Dachmarke; Mailing-Editor zeigt die Zielgruppe nur mit [Marke], Empfängerzahl live; rundmail.auswahl auf 120 Zeichen; T-322"}
    - {nr: 7, stand: "erledigt", notiz: "Anmeldung: Häkchen newsletter (Reihe) und nl_dachmarke mit Interessen; Vorauswahl je Berufsgruppe als Einstellung (Typ zuordnung, Regel nach O-50) und per anmelden.js; ohne gewähltes Interesse die Vorauswahl; nl_aus_anmeldung() fragt beide Listen mit einer Mail an (O-54); Meine Anmeldung zeigt den Wunsch; bei_anmeldung entfernt; T-323"}
    - {nr: 8, stand: "erledigt", notiz: "Beispieldaten: Reihen Wintersymposium (2026, 2027) und Fortbildungsabend (beispieldaten_reihe_abend), Nina Klinik, Otto Präklinik, beispieldaten_admin_reihe() (Rita); Browser-Durchlauf: Vorauswahl der Interessen in vier Breiten, Zielgruppe im Mailing-Editor, Reihen und Team-Konten über die Seitenprüfung; T-324"}
    - {nr: 9, stand: "erledigt", notiz: "Version, CHANGELOG, betrieb.md (9, 10, 14, 15), Datenschutz-Vorschlag, Komponentenblatt (nl-interessen, nl_listen_html), Prüfprotokoll T-317 bis T-325, Konzept; Browser-Durchlauf Stufe 3; T-325"}
  ergebnis: "Veranstaltungen gehören zu Reihen mit eigenem Newsletter; [Marke] fragt Klinik/Präklinik ab, Mailings dorthin gehen nach Zielgruppe; Admins lassen sich je Reihe freischalten und verschicken deren Newsletter; die Anmeldung bietet zwei Newsletter mit Vorauswahl nach Berufsgruppe und einer Bestätigungsmail an. Prüfungen T-317 bis T-325 lokal bestanden (Zahlen im Prüfprotokoll)."
  probleme:
    - {problem: "Die Spalte rundmail.auswahl (40 Zeichen) reichte nicht für Listen mit Zielgruppe", loesung: "Migration 23 verlängert auf 120 Zeichen"}
    - {problem: "Der Kontext-Schlüssel team_konto war schon mit der Konto-Nummer belegt", loesung: "eigener Schlüssel team_konto_zeile für die Rechte beim Newsletter-Versand"}
    - {problem: "va_anlegen() bekam die Reihe nicht in die Transaktion (fehlte im use der Closure); in lauf.php nur eine Warnung, im HTTP-Test brach die Weiterleitung", loesung: "Variable übergeben; der HTTP-Test „Testdaten laden“ fand es über das Fehlerprotokoll"}
    - {problem: "S-5-Prüfung erwartete, dass Admins kein Bild eines Newsletter-Mailings sehen; seit O-52 darf ein Admin für alle Veranstaltungen den Reihen-Newsletter", loesung: "Erwartung angepasst; ein Admin ohne Recht auf die Reihe (Rita) bekommt weiter 404 (Bereich ap19)"}
    - {problem: "Wer darf die Reihe einer Veranstaltung ändern? Das Konzept sagt es nicht; ein Admin könnte sich damit Rechte entziehen oder Newsletter verschieben", loesung: "nur BetreiberInnen (Reihen werden unter Betrieb verwaltet); Admins sehen die Reihe und ändern die Zielgruppe – vom Admin bestätigt 2026-11-01"}
    - {problem: "Häkchen „[Marke]“ ohne gewähltes Interesse (z. B. ohne JavaScript)", loesung: "es gilt die Vorauswahl der Berufsgruppe statt eines Fehlers – die Anmeldung soll nicht am Newsletter scheitern (vom Admin bestätigt 2026-11-01)"}
    - {problem: "Bisherige Anmeldungen mit Newsletter-Häkchen meinten die Liste „[Marke]“", loesung: "Migration 23 überträgt sie auf das Dachmarken-Häkchen mit beiden Interessen"}
    - {problem: "Interessen eines schon bestätigten Abos ändert eine neue Anfrage (Formular, Anmeldung) nicht", loesung: "bewusst: wie bisher kommt dann nur der Link zum Verwalten; geändert wird dort oder unter „Mein Konto“"}
    - {problem: "Seiten dürfen kein db_* aufrufen (K-d); die Auswahl der einzeln freigeschalteten Veranstaltungen brauchte eine Abfrage", loesung: "va_rechte_direkt() in veranstaltung_lib"}
    - {problem: "Einwilligungstext nannte öffentlich den internen Begriff „Dachmarke“; die Interessen standen nicht eingerückt (fieldset.feld überdeckte den Abstand)", loesung: "Text „beim Newsletter von [Marke]“ (neue Fassung); Regel fieldset.feld.nl-interessen"}
    - {problem: "Erster Stufe-3-Lauf: Firefox brach einmal in der Startseiten-Vorschau ab (AP-18-Ablauf)", loesung: "allein wiederholt ohne Befund (Zeitproblem); die Prüfung wartet jetzt, bis das iframe den Titel zeigt; zweiter voller Lauf ohne Fehler"}

- id: AP-31
  titel: "Team-Bereich übersichtlicher: Menü, Einstellungen, Programmpunkt"
  quelle: "Admin 2026-12-28, vier Rückmeldungen mit Bildschirmfotos"
  ziel: "Seiten im Team-Bereich schneller finden; Bearbeiten, ohne dass sich etwas verschiebt oder eine Änderung verloren geht"
  abhaengig_von: [AP-29]
  entscheidungen: [E-107, E-111]
  unterpunkte:
    - {nr: 31a, titel: "Änderungen erkennen: Speichern orange, Text, Rückfrage beim Schließen", stand: "umgesetzt 2026-12-28"}
    - {nr: 31b, titel: "Programmpunkt: feste Knopfzeile", stand: "umgesetzt 2026-12-28"}
    - {nr: 31c, titel: "Einstellungen: Kacheln mit Rahmen und Kopfzeile, Bearbeiten im Popup", stand: "umgesetzt 2026-12-28"}
    - {nr: 31d, titel: "Seitenleiste statt Reiter und Unterzeile", stand: "umgesetzt 2026-12-28"}
    - {nr: 31e, titel: "Neue Maske für den Programmpunkt: Art zuerst, seltene Angaben zugeklappt, weniger Erklärtext, Vorschau im Kopf", stand: "umgesetzt 2026-12-28"}
  abnahmekriterien:
    - "Kein Teil der Seite verschiebt sich beim Bearbeiten einer Einstellung"
    - "Speichern ist beim Programmpunkt und im Popup immer sichtbar, auf Handy und Desktop"
    - "Eine Änderung geht beim Schließen nicht ohne Rückfrage verloren"
    - "Ohne JavaScript lässt sich alles weiter bearbeiten"
  status: "umgesetzt (31a bis 31e)"
  ergebnis:
    - "31a: basis.js vergleicht die Felder mit dem Stand beim Laden, auch Editor, Termine, Häkchen und Dateien; ws.geaendert(form), ws.verwerfen(dann). Nach einem Fehler gelten die Eingaben von Anfang an als ungespeichert"
    - "31b: knopfzeile() in formular_lib für Schublade und Popup; in der Schublade scrollt nur .rollt. Auf dem Handy steht Löschen am Ende des Formulars, data-ausloeser nimmt dafür mehrere Knöpfe"
    - "31c: basis.js macht aus details.einst-auf ein Popup (dialog); ohne JavaScript klappt die Kachel wie bisher auf. Das Hochladen des Icons ist ebenfalls im Popup"
    - "31c, Fehler an einer anderen Kachel (z. B. Stichtag nach dem neuen Datum): Nur die bearbeitete öffnet sich und nennt die andere Kachel mit Feld; vorher klappten mehrere auf"
    - "31d: team_navigation() in html_lib mit zwei Kästen; Kopf des ersten ist der Wechsler. Team-Bereich bis 1440 px breit (--breite an body.team-seite). Leiste ab 1280 px Fensterbreite, darunter Wechsler und Menü-Knopf über dem Titel. Bereich „System“ heißt wie sein Kasten „Alle Veranstaltungen“; Kommentare in anderen Dateien nennen noch „System → …“"
    - "31e: Neu beginnt mit der Wahl der Art (?neu, sieben Arten mit je einer Zeile). Gruppen Inhalt, Termine oder Zeit, Ort und Leitung; „Weitere Angaben“ (Art, Kürzel, Block, Mitbringen, Notiz) zugeklappt mit Zusammenfassung, offen bei einem Fehler darin. Umschalter „Bearbeiten / Vorschau“ im festen Kopf (vorschau.js)"
    - "31e: „Termin hinzufügen“ setzt im Anschluss an den spätesten Termin fort; „Entfernen“ streicht durch, „Rückgängig“ nimmt zurück; kein „Entfernen“ bei vergebenen Plätzen. Feldnamen, Prüfung und Datenbank unverändert"
    - "Nachtrag 2026-12-29: Wahl der Art in Gruppen, E-107 (6)"
    - "Nachtrag 2026-12-29, E-111: programm_entwurf() trennt geänderte Punkte von geänderten Angaben zu Personen, programm_entwurf_html() ist das Band für „Programm“ und „Dozierende“ (Feld von=dozierende führt dorthin zurück)"
  probleme:
    - {problem: "E-111: „Verwerfen“ setzte neue Kurzbios und Fotos zurück, ohne es zu sagen, auch bei Personen, die im Arbeitsstand nirgends mehr stehen", loesung: "Die Rückfrage vergleicht alle Personen des veröffentlichten Programms mit den gespeicherten Angaben und nennt sie"}
    - {problem: "31e: Browser-Lauf brach in Firefox und WebKit ab, weil das Komponentenblatt auf dem Handy höher als 32767 px wurde", loesung: "durchlauf.js fotografiert so hohe Seiten in Teilen"}
    - {problem: "31e: Beim ersten Öffnen war die Vorschau unten abgeschnitten, weil Schriften erst nach dem Messen kamen (betraf auch Dozierende)", loesung: "Die Höhe folgt dem Inhalt (ResizeObserver)"}
    - {problem: "31d: Neben der Leiste passten die Umbruchpunkte der Seiten nicht mehr (Fenster breit, Inhalt schmal)", loesung: "Die Leiste kommt erst ab 1280 px: Dann hat der Inhalt daneben so viel Platz wie ohne sie bei 1000 px, eigene Umbruchpunkte für den Inhalt sind nicht nötig"}
    - {problem: "Safari nahm auf der Seite „Startseite“ nach einem Klick genau auf die Trennstelle im Titel keine Eingaben an (Fehler schon vorher, gefunden im vollen Browser-Lauf, weil der Klick in die Mitte des Felds jetzt dort landet)", loesung: "Klicks gehen am Strich vorbei (pointer-events)"}
    - {problem: "31d: Der Name der Veranstaltung brach in der schmalen Leiste mitten im Wort um", loesung: "Der Status steht neben „Veranstaltung“, der Name darunter über die ganze Breite"}
    - {problem: "Chrome lässt das zweite Escape an einem Dialog nicht mehr über das Ereignis cancel aufhalten; die Rückfrage wäre umgangen", loesung: "Escape wird über die Taste abgefangen, cancel bleibt für die Zurück-Geste"}
    - {problem: "Der Editor formt den Text im Textfeld erst beim Tippen um; der Vergleich mit dem Textfeld hielte das für eine Änderung", loesung: "Verglichen wird der Inhalt des Schreibfelds"}
    - {problem: "Firefox setzt beim Neuladen alte Eingaben ein, sie gälten dann als gespeichert", loesung: "autocomplete=off an den Formularen mit Knopfzeile"}
    - {problem: "Ein Knopf mit hidden blieb ohne JavaScript sichtbar, weil .knopf die Anzeige festlegt (Programmpunkt löschen, ohne Wirkung)", loesung: "Regel .knopf[hidden]"}

- id: AP-30
  titel: "Review-Behebung 3 (Review vom 2026-12-25)"
  quelle: "docs/review-2026-12-25.md, docs/review-2026-12-25-details.md"
  ziel: "Alle Funde des Reviews behoben oder mit Grund entschieden; Code und Gestaltung an den genannten Stellen vereinheitlicht"
  abhaengig_von: [AP-27]
  entscheidungen: [E-97, E-98, E-99, E-100, E-101, E-103, E-104, E-105]
  vorgehen: "Je Teil vorher Umfang und offene Fragen klären, dann ein PR; je Fund erst Test (rot), dann Behebung (grün)"
  unterpunkte:
    - {nr: 30a, titel: "Newsletter-Formular", frist: sofort, stand: "erledigt 2026-12-25, auf Produktion"}
    - {nr: 30b, titel: "Anmeldung und Konten", frist: 2027-01-04, stand: "erledigt 2026-12-25, auf Produktion"}
    - {nr: 30c, titel: "Veranstaltungstag und Bescheinigungen", frist: 2027-01-15, stand: "erledigt 2026-12-26, auf Produktion"}
    - {nr: 30d, titel: "Vorbereitung auf das neue Design ohne sichtbare Änderung: Farben nach Aufgabe, Tokens für Formen, Mail-Stile zentral, fehlende Bausteine, schnellere Tests", frist: "vor AP-29", stand: "auf Produktion 2026-12-26 (T-428 bis T-433)"}
    - {nr: 30e, titel: "Mailversand bei Störungen, Regeln für Konten und Namen, Bescheinigung mit langen Namen, Fotos, Platzangebote; verworfene Formular-Absendungen zählen und unter Status zeigen (Paket 5a)", frist: "vor AP-29", stand: "auf Produktion 2026-12-26 (T-435 bis T-440)"}
    - {nr: "30g, Teil 1", titel: "Restliche Fehler ohne Migration (Paket 5b): Meldungen, Konten, Workshop-Limit, Team-Bereich, Sicherung und Wiederherstellen, Sperren je Datenbank", frist: "etwa 2027-01-05", stand: "umgesetzt 2026-12-28 (E-103), auf Staging und Produktion geprüft (T-452, T-453)"}
    - {nr: "30g, Teil 2", titel: "Archiv der Mailings (M-15, mit Migration), Datenschutz-Job 2028 (M-10), Wartungsseite während einer Auslieferung, Newsletter zieht bei einer neuen Konto-Adresse mit (O-60)", frist: "vorgezogen (Admin 2026-12-28)", stand: "umgesetzt 2026-12-28 (E-104), auf Staging und Produktion geprüft (T-458, T-459)"}
    - {nr: "30f, Teil 1", titel: "Code verschlanken (Paket 6): weniger Datenbankabfragen, toter Code (C-3, C-4 ohne Programmanzeige, C-5, C-8, C-12, C-18)", frist: "vorgezogen (Admin 2026-12-28, E-105)", stand: "umgesetzt 2026-12-28, auf Staging und Produktion geprüft"}
    - {nr: "30f, Teil 2", titel: "Doppelte Abläufe, Protokoll, Tabellenprüfungen, große Funktionen (C-6, C-10, C-11, C-13 bis C-17, C-19, C-21 bis C-24)", frist: "nach Teil 1", stand: "umgesetzt 2026-12-28, auf Staging und Produktion geprüft", umfang: "review-2026-12-25.md Abschnitt 7, Entscheidung 4 in Abschnitt 8"}
    - {nr: "30f, Teil 3a", titel: "Abfragen der Programmanzeige (Rest von C-4), C-7, programm_punkt_pruefen (C-21), programm_name (C-14), K-b in programm_lib", frist: "nach AP-32", stand: "umgesetzt 2026-12-28, auf Staging und Produktion geprüft"}
    - {nr: "30f, Teil 3b", titel: "Dateien des Team-Bereichs: C-20, seite_kopf (C-21), Newsletter-Bestellung im Browserlauf (C-25), va_tabellen_da in html_lib, programm_name in team_programm", frist: "nach 31d und 31e (AP-31)", stand: "umgesetzt 2026-12-29, auf Staging und Produktion geprüft"}
  abnahmekriterien:
    - "Jeder Fund des Reviews ist einem Teil zugeordnet und dort erledigt oder mit Grund entschieden"
    - "lauf.php und Browser Stufe 3 ohne Fehler; je Teil auf Staging geprüft"
  status: "fertig, auf Staging und Produktion geprüft; offen beim Admin: T-427 (Bescheinigungen am Veranstaltungstag)"
  ergebnis:
    - "30a: Bestellungen über /newsletter kommen an. Attribute und Absende-Zeile der Rechenaufgabe kommen für Anmeldung, Konto und Newsletter aus spam_form_attr() und spam_absenden() (spamschutz_lib); Grep-Test verlangt alle vier Teile; Browser-Durchlauf bestellt und bestätigt den Newsletter und legt ein Konto an, jeweils bis zur Mail"
    - "30b, Warteliste (E-98 (1)): anm_frei_selbst() rechnet freie Plätze ohne die, die Wartenden zustehen; daraus leben Anmeldung, Workshop-Wahl, „Person anlegen“, Startseite, Programm und „Meine Anmeldung“. anm_frei() bleibt für das Team und das Nachrücken"
    - "30b, Unbestätigte (E-98 (4)): Knöpfe „Bestätigungsmail erneut“ und „Von Hand bestätigen“ in der Schublade; team_anm_melden() schickt je nach Stand Übersicht oder Bestätigungslink; anm_bestaetigen() für Link und Team gemeinsam"
    - "30b, Adressen und Konten (E-98 (2), (3)): anm_adresse_setzen() und konto_adresse_setzen() beenden Sitzungen und Links; tk_zu_anmeldung() findet ein fertiges Konto, tk_anlegen_aus_anmeldung() gibt nie ein vorhandenes heraus; team_darf_konto() für Adresse, Sperren und Löschen; Nummern aus Adresse und Formular werden beide geprüft"
    - "30b, Login-Sperre (E-98 (5)): Zähler hängt am gefundenen Konto; Migration 28 vergleicht E-Mail-Adressen genau"
    - "30c, Mailversand (E-99 (2)): drei Vorrangstufen MAIL_PRIO_SYSTEM, _SAMMEL, _RUNDMAIL; smtp_senden() wartet nach der Übertragung bis 60 s auf die Antwort und meldet sonst MAIL_ANNAHME_OFFEN, dann kein neuer Versuch; ein Mailing-Formular trägt eine Kennung, die 120 s gegen doppeltes Absenden schützt; basis.js schickt dasselbe Formular 8 s lang nur einmal ab"
    - "30c, Bescheinigung nach dem Abschluss: anm_link_anfordern() und zertifikat_frueher_per_email() finden die letzte freigeschaltete Bescheinigung zur Adresse; anm_bestaetigt_senden() schickt je nach Stand Bestätigung oder Warteliste"
    - "30c, neue Uhrzeiten (E-99 (1)): programm_neue_zeiten() vergleicht Arbeitsstand und Veröffentlichtes; programm_veroeffentlichen() verlangt die Kennung der gezeigten Liste; Termine mit vergebenen Plätzen bleiben (programm_belegte_termine())"
    - "30c, Personen: team_anm_speichern() speichert Daten und Workshops in einer Transaktion und nur, wenn der Stand noch der gezeigte ist"
    - "30c, Listen: name_vergleich() sortiert wie die Datenbank, name_grund() ersetzt Akzente, erweiterte PDF-Schrift; team_essen_zahlen() ist die eine Zählung für Übersicht, Statistik und Essensliste"
    - "30c, Sicherung: Die fertige Datei wird vor dem Umbenennen gelesen und mit Tabellen und Zeilen verglichen; SicherungFehler bricht Löschen und Wiederherstellen ab"
    - "30d, site.css: Palette nur in :root, darunter Aufgaben-Tokens; Rundungen, Strichstärken, Schatten, Ebenen und Dauern zentral. Nachweis: jede Regel vor und nach der Umstellung aufgelöst und verglichen (2957 Angaben, auch Hover und Fokus; 79 anders geschrieben, gleiches Aussehen), Bildvergleich pixelgleich bis auf die neuen Texte und das Komponentenblatt"
    - "30d, Bausteine: kasten_titel(), balken_html(), programm_kuerzel_html(); Arten haupt, gefahr, bestaetigen, info; Mails über MAIL_FARBEN, farbe_mail() und mail_stil()"
    - "30d, Tests: zwölf Regeln für site.css samt Kontrast, drei Höchstzahlen (137 feste Schriftgrößen, 206 Klassen ohne Eintrag im Komponentenblatt, 27 Knöpfe und Auswahlfelder von Hand); test_frisch() spielt den gemerkten Stand zurück; Browser-Durchlauf mit eigener Datenbank je Engine"
    - "30e, Mailversand (E-101): mail_fehler_art() ordnet jeden Fehlschlag nach Schritt und Antwort des Servers ein (Server, später, Adresse, sonst Versuch); mail_senden_faellige() wählt je Postfach und lässt gestörte ruhen; mail_erneut_senden() hinter „Erneut senden“ unter Status; Spalte spaeter_ok (Migration 29) nimmt „nicht zugestellt“ weg, sobald eine spätere Mail ankommt"
    - "30e, Jobs: Beginn wird vor dem Job vermerkt; ein hart abgebrochener steht mit Grund im Status und läuft im nächsten Durchgang als letzter; Mailversand vor Aufräumen, Datenschutz und Sicherung"
    - "30e, Konten (E-101 (1), (2)): Adresse nur unter „Mein Konto“ mit Passwort, tk_adresse_hinweis() an die bisherige; konto_betreiber_melden() beim Anlegen und beim Rollenwechsel; Team-Konto anlegen mit zweitfaktor_aus_formular()"
    - "30e, Namen und Mails (E-101 (3), (4)): name_mit_link() für alle Namensfelder; anm_mail_zaehlen() über den Ratenschutz; rate_misserfolg() zählt in einer Anweisung"
    - "30e, Spamschutz: spam_durch() entscheidet und zählt für Anmeldung, Konto, Newsletter und Links in der Tabelle formular_verworfen; Status-Zeile „Formulare“"
    - "30e, Bescheinigung: zertifikat_name_zeilen() mit ein bis drei Zeilen; die Höhe des Zettels wird an einer Kopie des PDF gemessen, das Programm schrumpft bis 60 %, der Stempel rückt bei hohem Zettel in die Mitte; zertifikat_freischalten_eine() verhindert doppelte Mails"
    - "30e, Fotos und Mailings: bild_aufrichten() dreht nach den Kameradaten; rm_bilder_erlaubt() lässt beim Speichern nur Bilder, die das Konto sehen darf, jetzt je Veranstaltung mit Rechten statt nur in der gewählten"
    - "30g Teil 1, Meldungen (K-a): zwölf Aktionsfunktionen geben den Fehlertext zurück, Seiten zeigen ihn über fertig_oder_fehler(); Grep-Test gegen festen Text hinter „? 'ok' : 'fehler'“"
    - "30g Teil 1, Konten (E-103 (2)): konto_adresse_setzen() setzt Konto und alle Anmeldungen, konto_adresse_belegt() prüft vorher alle Veranstaltungen des Kontos; tk_loeschen() ohne Stichtag für das Team"
    - "30g Teil 1, Workshops: anm_wahl_pruefen() zählt offene Angebote bei Limit und Pflicht mit"
    - "30g Teil 1, Team-Bereich: Häkchen „entfernen“, gewählte Veranstaltung und Filter der Warteliste; team_darf_dozent() (E-103 (3))"
    - "30g Teil 1, Sicherung: db_lesestand() liest alle Tabellen auf einem Stand. wiederherstellung_lib neu: Vermerk var/wiederherstellung.json vor dem Einspielen, der nächste Aufruf (Seite oder Cron) macht nach einem Abbruch weiter, drei Versuche mit der gewünschten Sicherung, drei mit dem Stand davor; ein Fehler beim Einspielen holt gleich den Stand davor zurück. „Staging zurücksetzen“ nutzt denselben Vermerk. Weg ohne Login in betrieb.md Abschnitt 17"
    - "30g Teil 1, Sperren: db_sperre() und db_sperre_frei() mit dem Namen der Datenbank"
    - "30g Teil 2, Mailing-Archiv (E-104 (1), (2)): Spalten gesendet_zahl und fehler_zahl (Migration 30), gezählt in derselben Anweisung wie der Status der Mail; rm_empfaenger_entfernen() und rm_empfaenger_umstellen() halten Empfängerliste und Warteschlange gleich; rm_versand_html() für die Anzeige; rm_nach_wiederherstellen() läuft am Ende jedes Wiederherstellens unter den Sperren"
    - "30g Teil 2, Datenschutz-Job: Platzhalter geleert-<Nummer> in der Empfängerliste, Fehler je Person abgefangen; der Job wendet alle Fristen an und meldet gescheiterte Personen danach mit Nummer"
    - "30g Teil 2, Auslieferung (E-104 (3)): auslieferung_lib neu, lädt in index.php und cli/jobs.php vor allem anderen und braucht keine andere Datei; der Workflow legt server/auslieferung.lock vor dem Abgleich an und löscht sie danach"
    - "30g Teil 2, Newsletter (E-104 (4), (5)): nl_adresse_mitnehmen() in konto_adresse_setzen() und konto_adresse_aendern(), nl_umziehen() und nl_zusammenfuehren(); Link-Zweck umzug, Mail newsletter_umzug, Hinweis unter „Mein Konto“"
    - "30f Teil 1, Abfragen: va_stand() merkt Zeile und Einstellungen je Anfrage, va_stand_weg() vergisst sie nach jedem Schreiben, unter der Platzsperre, je Job und nach einem Rollback; inhalt() lädt alle Texte einer Veranstaltung auf einmal; anm_termin_zahlen(), anm_plaetze_alle() und tn_anwesende() für Anzeige und Exporte. 78 Seiten und Exporte alt gegen neu: gleiche Ausgabe, zusammen 2109 statt 6548 Abfragen"
    - "30f Teil 1, Reste: audit_liste, sitzung_wechseln, kopf_nonce_attr und START_ABSCHNITTE entfernt (zertifikat_umbruch fiel schon mit AP-29 weg); sitzung_starten() ohne Art"
    - "30f Teil 2, doppelte Abläufe: anm_link_senden(), anm_bestaetigung_senden(), anm_angebot_senden(), tk_link_senden() für Link und Mail; rate_link_erlaubt() als Bremse; tk_login_weiter() nach dem Login; link_abgelaufen_seite(); team_platz_aktion() und team_platz_frage_html() für Personen und Workshops; wiederherstellung_tabellen_loeschen()"
    - "30f Teil 2, Aufbau: va_reihen_da, va_rechte_da, pk_tabelle_da und db_spalte_da entfernt; Helfer db_spalte(), db_ids(), db_einfuegen(), text_zeile(), pfad_mit(); export_erzeugen, zertifikat_pdf und va_pruefen geteilt; veranstaltung_lib in vier Dateien; Akteur überall $durch mit Grep-Test"
    - "30f Teil 3a: teil_programm.php rechnet mit anm_termin_zahlen() (neu: warte_bereit); programm_veroeffentlicht() je Anfrage gemerkt, va_stand_weg() vergisst es mit; audit_schreiben() setzt den Vorsatz aus dem Bezug selbst, audit_text() entfällt; programm_termine_pruefen() und programm_dozenten_wahl() aus programm_punkt_pruefen()"
    - "30f Teil 3b: basis.js mit ws.vorschau(), ws.pkAntwort() und ws.pkAbgebrochen(), genutzt von vorschau.js, startseite.js, passkey.js und zweitfaktor.js; seite_kopf() geteilt in seite_angaben_html(), seite_navigation_html() und seite_person_html(); va_tabellen_da() entfällt; programm_name() auch in team_programm und deine_anmeldung"
  probleme:
    - {problem: "Bestellungen über /newsletter wurden seit AP-7 still verworfen, auf Produktion seit 1.0.0: Dem Formular fehlten die Angaben für die Rechenaufgabe. Unbemerkt, weil der HTTP-Test die Aufgabe selbst löste und der Browser-Durchlauf die Seite nur ansah", loesung: "Angaben aus einer Stelle, Grep-Test und echte Bestellung in drei Browsern; alle drei Prüfungen waren ohne die Behebung rot. Regel für neue Formulare: im Browser-Durchlauf immer bis zur Mail absenden"}
    - {problem: "Die neue Testperson abonnierte zuerst „[Marke]“ und verschob damit die Empfängerzahl einer Mailing-Prüfung", loesung: "Sie bestellt nur den Newsletter der Reihe"}
    - {problem: "30b: Ein bestehender HTTP-Test löste den Link zur neuen Adresse im Hintergrund ein und nutzte danach die alte Sitzung weiter; die endet jetzt", loesung: "Der Test öffnet den Link im Browser der Person wie im echten Ablauf; dieser Browser bleibt angemeldet"}
    - {problem: "30b: Nach dem genauen Vergleich der Adressen fand die Newsletter-Suche Großgeschriebenes nicht mehr", loesung: "Suchbegriff und Adressen im Newsletter werden kleingeschrieben verglichen"}
    - {problem: "30b: WebKit im Browser-Durchlauf einmal rot (Einstellungen speichern) und bei der Wiederholung abgebrochen (Ziehen in der Programm-Liste), beides an unveränderten Stellen", loesung: "Beim Speichern wartete das Prüfskript auf die alte statt auf die neue Seite, berichtigt; der Abbruch kam unter Last durch parallele Läufe, allein wiederholt ohne Befund. WebKit nicht neben anderen Prüfungen laufen lassen"}
    - {problem: "30c: Das Zeitlimit des Hosters für Verbindungen (5 s) galt auch für die Antwort nach der Übertragung einer Mail; der Mailserver hatte sie da oft schon angenommen", loesung: "eigenes Zeitlimit nur für diese Antwort; bleibt sie aus, gilt die Mail als nicht bestätigt und wird nicht wiederholt (Status zeigt sie als fehlgeschlagen)"}
    - {problem: "30c: Der Zeitstempel gegen Automaten begann nach jedem Eingabefehler neu; schnelles erneutes Absenden sah wie ein Automat aus", loesung: "Der Stempel läuft weiter; beim ersten Absenden gilt die Mindestdauer unverändert. Eine Zählung der verworfenen Absendungen, damit so etwas auffällt, kommt mit 30e"}
    - {problem: "30c: Die Schrift Tajawal hat keine Buchstaben wie ğ, ş, ć, č", loesung: "aus den Grundbuchstaben und Akzenten der Schrift zusammengesetzt (110 Buchstaben); eine zweite Schrift hätte Namen gemischt dargestellt"}
    - {problem: "30c: Meldungen standen hinter der offenen Schublade, auf dem Handy unsichtbar; „Nicht gespeichert“ wäre dort niemandem aufgefallen (gefunden beim Ansehen der Fotos)", loesung: "team_seite_kopf(…, ['schublade' => true]) überlässt die Meldung der Seite, sie steht oben in der Schublade; der Browser-Durchlauf prüft in allen Breiten, dass sie nicht verdeckt ist"}
    - {problem: "30c: Bestehende Tests speicherten Personen ohne den Stand aus dem Formular und galten nun als veraltet", loesung: "Tests senden den Stand mit wie der Browser"}
    - {problem: "30d: Manche Bedienelemente haben im CSS keine Rundung, Safari auf dem iPhone rundet sie womöglich von selbst (kleine Knöpfe .mini, .popup-zu, Werkzeugleiste, Gerätewahl; Zeitfelder der Termine)", loesung: "nicht angefasst, weil ein fester Wert sie dort sichtbar ändern könnte; AP-29 setzt die Rundung mit dem neuen Design"}
    - {problem: "30d: WebKit bricht neben anderen Browsern mit internen Fehlern ab", loesung: "Chromium und Firefox laufen gleichzeitig, WebKit danach allein; dadurch etwa 12 statt der erhofften 8 Minuten"}
    - {problem: "30d: Der Knopf in Mailings erbte Schrift und Größe, der Knopf der automatischen Mails nannte sie selbst", loesung: "ein Stil für beide (mail_stil('knopf')); die Mailings im Beispieldatensatz sind als Bild gleich"}
    - {problem: "30e: Der Code entstand diesmal vor den Tests; ein Test zu gleichzeitigen Anfragen war auch auf dem alten Stand grün, fand den Fehler also nicht", loesung: "Alle neuen Tests liefen zusätzlich gegen den alten Stand. Der Test lässt jetzt zehn Prozesse im selben Augenblick dieselbe neue Zeile anlegen und ist dort rot"}
    - {problem: "30e: Beim Vermessen der Bescheinigung berührte der Stempel bei vollem Programm die letzte Zeile, und die Punkte von Ä, Ö, Ü stießen an „Teilgenommen hat“", loesung: "Stempel in der Mitte 3 mm tiefer, mehr Luft über Namen mit Umlauten; der Test prüft jetzt jedes Wort gegen die Fläche des Stempels"}
    - {problem: "30e: Der Absendername wurde bei Umlauten anders kodiert als bisher (gefunden vom bestehenden HTTP-Test)", loesung: "Kodierung wie bisher; nur wenn dabei ein Sonderzeichen offen stehen bliebe, wird der ganze Name kodiert"}
    - {problem: "30e: In der neuen Status-Zeile „Formulare“ klappte „Details“ ins Leere auf, solange nichts gezählt ist (gefunden vom Browser-Durchlauf)", loesung: "Der Aufklapper erscheint nur, wenn etwas darin steht"}
    - {problem: "Während einer Auslieferung (rund 20 Sekunden) liegen alte und neue Dateien nebeneinander; auf Staging brach dabei eine Anfrage mit einer Fehlerseite ab (gefunden im Fehlerprotokoll bei T-439)", loesung: "Wartungsseite für die Dauer der Übertragung (30g Teil 2, E-104 (3))"}
    - {problem: "30e: Sperren in MySQL gelten für den ganzen Datenbankserver, nicht je Datenbank; acht Testläufe nebeneinander warteten bei der Installation aufeinander, einer brach ab", loesung: "den Teil allein wiederholt, ohne Befund. Namen der Sperren je Datenbank kommen mit 30g (erledigt in Teil 1)"}
    - {problem: "30g: Der Review hielt den Abbruch beim Wiederherstellen für einen seltenen Fall. Nachgestellt reichte schon eine Sicherung mit einer unpassenden Zeile: alle Tabellen waren gelöscht, kein Konto mehr da", loesung: "Der Stand davor wird bei einem Fehler sofort wieder eingespielt, bei einem harten Abbruch macht der nächste Aufruf weiter; mit kill -9 mitten im Einspielen geprüft"}
    - {problem: "30g: Ein Fehler 500 beim Speichern eines Mailings, das gerade jemand anderes verschickt, liegt in einem Fenster von Millisekunden und ließ sich nicht durch schnelles Klicken nachstellen", loesung: "Der Test hält die Zeile mit einer zweiten Verbindung fest, bis die Seite beim Speichern wartet, und gibt sie dann als geplant frei"}
    - {problem: "30g Teil 2: Seit Teil 1 heißen die Sperren je Datenbank, die Status-Seite fragte aber noch nach dem alten Namen. Ein gerade laufender Job stand deshalb kurz als „abgebrochen“ da (auf Produktion seit Teil 1)", loesung: "db_sperre_belegt() bildet den Namen an derselben Stelle wie db_sperre(); Test dazu, im alten Stand rot"}
    - {problem: "30g Teil 2: Geplante Mailings standen in der Sicherung noch als geplant und wären nach dem Wiederherstellen ein zweites Mal verschickt worden (beim Umsetzen von M-15 aufgefallen, nicht im Review)", loesung: "Ist der Zeitpunkt vorbei, werden sie Entwurf; das Protokoll nennt den Grund"}
    - {problem: "30g Teil 2: Sieben neue Prüfungen zum Newsletter waren rot, weil auch Einträge auf ausgeblendeten Listen (Einladungen durch das Team) mit umziehen", loesung: "Gewollt, die Listen gehören zur Person. Die Prüfungen vergleichen jetzt alle Listen mit Namen"}
    - {problem: "30f Teil 1: Mit gemerkten Einstellungen kann eine vergessene Stelle nach dem Speichern den alten Wert zeigen", loesung: "Grep-Test: wer in veranstaltung oder va_einstellung schreibt, muss danach va_stand_weg() aufrufen; dazu je Schreibweg eine Prüfung. Gegenprobe: ohne das Vergessen werden sechs Prüfungen rot"}
    - {problem: "30f Teil 1: Der Bildvergleich lief neben der Testreihe und meldete drei Abweichungen (8 und 16 Pixel, ein Zeitstempel über eine Sekundengrenze)", loesung: "Die betroffenen Seiten allein wiederholt: 32 verglichen, keine Abweichung. Bildvergleich nicht neben anderen Läufen starten"}
    - {problem: "30f Teil 2: C-7 (Protokoll-Vorsatz) ändert die Schnittstelle, die auch programm_lib nutzt; dort liefen die visuellen Änderungen", loesung: "C-7 nach Teil 3 verschoben, ebenso K-b in programm_lib; mit Teil 3a erledigt, der Grep-Test prüft jetzt alle Dateien"}
    - {problem: "30f Teil 2: Der erste Grep-Test zu K-b hätte einen umbenannten Akteur nicht bemerkt", loesung: "Gegenprobe gemacht, Muster geschärft; mit absichtlich falschem Namen jetzt rot"}
    - {problem: "30f Teil 3b: Die Newsletter-Bestellung im Browserlauf (C-25) stand noch als offen, war aber seit 30a im Durchlauf", loesung: "Status berichtigt, nichts zu bauen"}
    - {problem: "30f Teil 3b: WebKit stürzte im Browserlauf sofort ab, auch auf main", loesung: "Alter Shader-Cache der Sandbox, für eine andere CPU gebaut; Ordner entfernt, WebKit wiederholt und grün"}

- id: AP-33
  titel: "Mails mit Kopfbild, Bilder austauschbar"
  quelle: "Admin 2026-12-28"
  ziel: "Mails sehen nach [Marke] aus und sagen das Wichtigste zuerst; Bilder lassen sich ohne Eingriff in den Code tauschen"
  abhaengig_von: [AP-29]
  entscheidungen: [E-108]
  frist: 2027-01-20   # vor dem Symposium
  unterpunkte:
    - {nr: 33a, titel: "Neuer Rahmen für alle Mails mit eingebettetem Kopfbild", stand: "umgesetzt 2026-12-28"}
    - {nr: 33b, titel: "Drei Bildplätze (Titelbild, unteres Bild der Startseite, Kopfbild der Mails), je Standard und je Veranstaltung: Hochladen, Beschreibung, Entfernen; Linkvorschau folgt dem Titelbild", stand: "umgesetzt 2026-12-28"}
  abnahmekriterien:
    - "Jede Mail-Vorlage ohne seitliches Scrollen bei 320, 390 und 680 px"
    - "Kopfbild eingebettet, kein Zugriff auf fremde Server"
    - "Ein Bild lässt sich als Standard und je Veranstaltung tauschen und wieder entfernen"
  status: "erledigt 2026-12-29, auf Produktion"
  ergebnis:
    - "33a: mail_rahmen() neu, dazu mail_html_fakten(), mail_html_termin(), mail_html_ersatzlink() und mail_kopfbild*() in mail_html_lib; Einbetten in mail_nachricht(); Prüfungen T-490 bis T-492"
    - "33b: neue bildplatz_lib (BILDPLAETZE, bildplatz_bild() bestimmt das geltende Bild); je Platz eine Kachel unter Einstellungen (Veranstaltung) und unter „Texte und Bilder“ (Standard, Menüpunkt umbenannt); kasten_einstellung_html() für Kacheln beider Seiten; Prüfungen T-495 bis T-497"
  probleme:
    - {problem: "Die Mail liegt fertig in der Warteschlange, die Domain der Content-ID kennt erst der Versand", loesung: "Im HTML steht ein Schlüssel, mail_nachricht() ersetzt ihn und hängt die Datei an"}
    - {problem: "„Teilnahmebescheinigung“ passt als große Überschrift und auf dem Knopf nicht auf schmale Handys (320 px)", loesung: "Kleinere Stufe bei langen Wörtern, weniger Innenabstand am Knopf"}
    - {problem: "Bilder in Mailings hatten eine feste Breite und machten die Mail auf dem Handy breiter als den Bildschirm (schon vorher so)", loesung: "Breite 100 %, höchstens die gewählte"}
    - {problem: "Hat die Veranstaltung nur ein Titelbild, der Standard aber ein eigenes Mail-Bild: Welches gilt in ihren Mails?", loesung: "Der Ausschnitt ihres Titelbilds, damit eine Veranstaltung in Web und Mail gleich aussieht"}
    - {problem: "Drei große Bilder in einem Formular überschreiten leicht die Upload-Grenze des Servers", loesung: "Je Bild eine Kachel mit eigenem Formular; darüber hinaus nennt die Meldung die Grenze (vorher „Sitzung abgelaufen“)"}
    - {problem: "Mails in der Warteschlange verweisen auf ein inzwischen ersetztes Kopfbild", loesung: "Der Job aufraeumen löscht die Datei erst, wenn keine wartende Mail sie mehr nutzt"}

- id: AP-38
  titel: "Name, Farben und Farbbalken aus dem Branding-Repo"
  quelle: "Admin 2026-12-30"
  ziel: "Der aktuelle Stand des öffentlichen Repos enthält weder Namen noch Farben noch Farbbalken der Marke; Webseite, Mails und PDFs sehen aus wie vorher"
  abhaengig_von: [AP-37]
  entscheidungen: [E-114]
  unterpunkte:
    - {nr: 38a, titel: "marke.json im Branding-Repo", stand: "umgesetzt 2026-12-30"}
    - {nr: 38b, titel: "Name, Farben und Farbbalken an einer Stelle, Farben nach Rolle benannt", stand: "umgesetzt 2026-12-30"}
    - {nr: 38c, titel: "Neutrale Werte; Einsetzen, Kontrast und Suche nach Resten in Auslieferung und PR-Prüfung", stand: "umgesetzt 2026-12-30"}
    - {nr: 38d, titel: "Tests, Testdaten, Doku, Lizenztext, README-Bilder", stand: "umgesetzt 2026-12-30"}
  status: "abgeschlossen 2026-12-31, auf Staging und Produktion geprüft"
  ergebnis:
    - "38b: gestaltung_lib mit VERANSTALTUNG_NAME, BALKEN und BALKEN_BREITE; Seiten, Mails und PDF bauen den Balken daraus, site.css aus zwei markierten Blöcken; Migrationen nehmen MARKE_NAME"
    - "38c: tools/auslieferung/marke.php liest marke.json, prüft und ersetzt in drei Dateien jede Stelle genau einmal; Adresse des Branding-Repos als Secret BRANDING_REPO; Tests in tools/tests/branding.php mit einer erfundenen Marke"
    - "38d: beispieldaten_neutral() und der Namenstausch in readme_bilder.js entfallen, weil das Repo selbst neutral ist"
  probleme:
    - {problem: "Eine Suche nach verbotenen Wörtern müsste sie selbst nennen", loesung: "Die Wörter stehen in marke.json; gesucht wird nur im Auftrag „branding“, die Meldung nennt Datei und Zeile"}
    - {problem: "Im Mail-Test stand der Name nur in kodierter Form (Betreffkopf), die einfache Suche fand ihn nicht", loesung: "Kodierte Schreibweisen als Suchworte aufgenommen, der Test nutzt mail_anzeigename()"}
    - {problem: "Titelstufe und Kopfzeilen hängen von der Länge der Namen ab, mit neutralen Namen prüft der Browserlauf andere Umbrüche", loesung: "Vor dem PR ein zweiter Lauf in einer Kopie mit den echten Werten (betrieb.md)"}

- id: AP-37
  titel: "Geschützte Dateien aus dem Branding-Repo"
  quelle: "Admin 2026-12-29"
  ziel: "Neue Fassungen von Fotos, Logos und App-Symbolen stehen nicht mehr im öffentlichen Repo; die Webseite sieht aus wie vorher"
  abhaengig_von: [AP-36]
  entscheidungen: [E-113]
  unterpunkte:
    - {nr: 37a, titel: "Ordner „6 Webseite“ im Branding-Repo", stand: "umgesetzt und gemergt 2026-12-30"}
    - {nr: 37b, titel: "Auslieferung holt die Dateien", stand: "umgesetzt 2026-12-30"}
    - {nr: 37c, titel: "Platzhalter einsetzen, Prüfung gegen versehentliches Zurücklegen, Lizenztexte", stand: "umgesetzt 2026-12-30"}
    - {nr: 37d, titel: "Altes Design und Mockups ins Branding-Repo, README-Bilder neu, Verweise anpassen", stand: "umgesetzt 2026-12-30"}
  status: "abgeschlossen 2026-12-30, auf Staging und Produktion geprüft"
  ergebnis:
    - "Alles in einem PR statt schrittweise (Admin 2026-12-30: über Nacht fertig bauen, morgens mergen und veröffentlichen); den Zugang prüft dafür schon der PR"
    - "37c, 37d: zehn neutrale Platzhalter mit gleichen Namen und Maßen; Archiv im Branding-Repo unter 8 Quellen/Anmelde-App früheres Design"
    - "37b: tools/auslieferung/branding.php mit der Liste geschuetzte_dateien.txt (Maße, Prüfsumme des Platzhalters); gemeinsamer Schritt .github/actions/branding, in der Auslieferung vor dem ersten Zugriff auf den Server und zur Probe in jedem PR; Test in tools/tests/branding.php"
  probleme:
    - {problem: "Das Kliniklogo lag im Branch von PR 119 schon öffentlich", loesung: "PR 119 ungemergt geschlossen, Inhalt mit Platzhalter neu auf main aufgesetzt; ganz entfernen lässt sich die alte Fassung auf GitHub nur über den Support"}
    - {problem: "Mit falschem Token meldet GitHub nur, dass es das Repo nicht findet", loesung: "Der Lauf fängt das ab und nennt das Token als wahrscheinliche Ursache"}

- id: AP-36
  titel: "Kliniklogo im Farbbalken"
  quelle: "Admin 2026-12-29"
  ziel: "Die [Klinik] ist auf der Website dezent sichtbar"
  abhaengig_von: [AP-29]
  entscheidungen: [E-112]
  status: "umgesetzt 2026-12-29, mit AP-37 in einem PR, damit die Logodatei nicht in die öffentliche Historie von main kommt (Admin 2026-12-30); auf Staging und Produktion geprüft"
  ergebnis:
    - "Name und Datei des Logos in gestaltung_lib (KLINIK_NAME, KLINIK_LOGO), Ausgabe in seite_kopf(); Höhen als Tokens --h-balken und --h-kliniklogo, die stehende Kopfleiste und das Handy-Menü rechnen damit"
    - "readme_bilder.js entfernt das Logo aus den neutralen Bildern; LIZENZ.txt nennt die [Klinik] als Inhaberin; im Repo liegt nur ein Platzhalter (AP-37)"
  probleme:
    - {problem: "In der bisherigen Balkenhöhe blieben mit Schutzzone höchstens 24 px (Handy 14 px) für das Logo, der Schriftzug war nicht lesbar", loesung: "Balken höher (Variante A2)"}

- id: AP-35
  titel: "Infoplakette bei Dozierenden"
  quelle: "Admin 2026-12-29"
  ziel: "Im Programm der Startseite sieht man direkt am Namen, wer die Person ist"
  abhaengig_von: [AP-32]
  entscheidungen: [E-110]
  unterpunkte:
    - {nr: 35a, titel: "Entwurf für Computer und Handy", stand: "freigegeben 2026-12-29"}
    - {nr: 35b, titel: "Umsetzung mit Tests, Komponentenblatt und Doku", stand: "umgesetzt 2026-12-29"}
    - {nr: 35c, titel: "Staging und Produktion", stand: "erledigt: Staging 2026-12-29 (T-513), Produktion 2026-12-30 (T-514)"}
  status: "abgeschlossen 2026-12-30"
  ergebnis:
    - "programm_person_html() und programm_foto_html() in programm_lib; dozent_auftritte() auch für den veröffentlichten Stand und mit den selbst geleiteten Zeiten; teil_programm.php; programm.js (ein <dialog>: am Namen offen ohne Fokuswechsel, auf dem Handy modal); site.css Abschnitt 13; Prüfungen T-510 bis T-514"
  probleme:
    - {problem: "Im Popup hätte dessen Scrollbereich die Plakette abgeschnitten", loesung: "Lage am Fenster (position: fixed) aus programm.js, folgt beim Scrollen und Ändern der Fenstergröße; unten ohne Platz klappt sie nach oben"}
    - {problem: "Die Plakette verdeckte den zweiten Namen eines Punkts", loesung: "Sie steht unter allen Namen des Punkts"}
    - {problem: "„Auch im Programm“ sortierte Workshops nach ihrem ersten Termin, auch wenn die Person nur einen späteren leitet", loesung: "Sortiert und angezeigt werden die selbst geleiteten Termine"}
    - {problem: "Auf Produktion haben die Dozierenden noch kein Foto und keine Kurzbio (Stand 2026-12-29)", loesung: "offen, Pflege durch das Team; bis dahin zeigt die Plakette Funktion und weitere Punkte"}

- id: AP-34
  titel: "Härtetest vor dem Anmeldestart"
  quelle: "Admin 2026-12-29"
  ziel: "Alle Abläufe von der Anmeldung bis zur Bescheinigung halten auch ungewöhnlicher Nutzung stand"
  abhaengig_von: [AP-30, AP-31, AP-33]
  entscheidungen: [E-109]
  frist: 2026-12-30   # Anmeldestart
  status: "fertig, auf Staging und Produktion geprüft (2026-12-29)"
  ergebnis:
    - "Durchlauf auf Staging als TeilnehmerIn, Admin und BetreiberIn samt Programmtag, Bescheinigungen und Abschluss; danach Staging wiederhergestellt (T-502)"
    - "Lokal 40 gleichzeitige Anmeldungen, doppelte Klicks und Adressen, Listen und PDFs mit 240 Personen (T-503)"
    - "Funde behoben: spam_stau(), post_abgelaufen(), Seite /wach, Wartezeit in pow.js, Export für das Symposium; Tests in lauf/37_haertetest.php und http_bereich_haertetest() (T-504, T-505)"
  probleme:
    - {problem: "Ab der 61. Anmeldung je Stunde aus einem Netz ging jede still verloren", loesung: "Grenze höher, bei Sperre ehrliche Meldung; weitere Versuche verlängern sie nicht"}
    - {problem: "Nach 30 Minuten Pause war das ausgefüllte Formular weg, „neu laden“ half nicht", loesung: "Eingaben kommen wieder; sonst Link zur frischen Seite"}
    - {problem: "Höhere Grenze für Links hätte auch Mails an beliebige neue Adressen erleichtert", loesung: "Eigener Topf für die Adressänderung, weiter 10 je Stunde"}
    - {problem: "Griechische, chinesische und arabische Zeichen sowie Emoji erscheinen auf der Bescheinigung als Kästchen", loesung: "offen: Cairo und Lora enthalten sie nicht; bei Bedarf Namen in lateinischer Schrift eintragen"}

- id: AP-32
  titel: "Programm auf der Startseite visuell gliedern"
  quelle: "Admin 2026-12-28"
  ziel: "Man erkennt auf einen Blick, aus welchen Teilen der Abend besteht, wann sie beginnen und wofür man sich anmelden muss"
  abhaengig_von: [AP-29]
  entscheidungen: [E-106]
  frist: 2027-01-20   # vor dem Symposium
  unterpunkte:
    - {nr: 32a, titel: "Kapitel und Reihenfolge in programm_lib", stand: "umgesetzt 2026-12-28"}
    - {nr: 32b, titel: "Bänder, Zeilen und Vortragsblock", stand: "umgesetzt 2026-12-28"}
    - {nr: 32c, titel: "Workshop-Felder mit Startzeit, Stationen mit Ort", stand: "umgesetzt 2026-12-28"}
    - {nr: 32d, titel: "Vorschauen, Komponentenblatt, Tests, Doku, README-Bild", stand: "umgesetzt 2026-12-28"}
    - {nr: 32e, titel: "Voller Browser-Lauf, Staging, Produktion", stand: "erledigt 2026-12-28 (T-472 bis T-474)"}
    - {nr: 32f, titel: "Band „Vorträge“ ohne Zeit (E-106 (9))", stand: "erledigt 2026-12-28 (T-475, T-476)"}
    - {nr: 32g, titel: "Alle Bänder ohne Zeit, Stationen mit Beginn, Ende und Ort im Balken (E-106 (9))", stand: "erledigt 2026-12-28 (T-477, T-478)"}
  status: "erledigt 2026-12-28, auf Produktion"
  ergebnis:
    - "programm_kapitel() und programm_kapitel_art() in programm_lib; Reihenfolge in programm_gliederung(); Markup in teil_programm.php; site.css Abschnitt 14 mit Tokens --kapitel-*; Abschnitt im Komponentenblatt; Prüfungen T-470 bis T-474"
  probleme:
    - {problem: "Der Entwurf schrieb „Alle im Konferenzraum“; „im“ passt nicht zu jedem Ort (Aula, Foyer 2)", loesung: "Im Band steht „Ort: …“"}
    - {problem: "Kürzel in Orange auf hellem Sand haben nur 4,2:1 Kontrast", loesung: "Titel im Vortragsblock 19 px fett statt 18 px, damit gilt die Grenze für große Schrift"}
    - {problem: "In der Vorschau beim Bearbeiten fehlten über dem Zeitraster die Uhrzeiten: Die Zeile trug wie die Kopfleiste die Klasse „kopf“, und die blendet die Vorschau aus (schon vorher so)", loesung: "Zeile ohne diese Klasse; Prüfung im Browser-Durchlauf ergänzt"}
    - {problem: "Ein Workshop ohne Termin hätte ein leeres Band „Workshops“ bekommen", loesung: "programm_kapitel() lässt ihn weg; Test ergänzt"}
    - {problem: "In schmalen Feldern (30 Minuten bei 768 px) passt „voll, Warteliste“ nicht ganz", loesung: "Startzeit und Stand stehen untereinander, der Stand endet mit „…“; die Fläche zeigt weiter „voll“, der ganze Text steht im Popup"}

- id: AP-29
  titel: Umstellung auf das neue Design
  ziel: "Website, Mails und PDF erscheinen im neuen Design; das alte ist nur noch Archiv"
  abhaengig_von: [AP-27, AP-28]
  entscheidungen: [E-95, E-96, E-102]
  frist: 2027-01-20   # Symposium im neuen Design; davor Prüfung auf Staging und Puffer
  unterpunkte:
    - {nr: 29a, titel: "Zentrale Werte und Bausteine auf das neue Design umstellen, Komponentenblatt mitziehen; dabei Reihen für Schriftgrößen und Abstände, Rundung der kleinen Knöpfe und Zeitfelder (30d), Höchstzahlen in KONV_HOECHSTENS senken"}
    - {nr: 29b, titel: "Öffentliche Seiten, Anmeldung und Konto"}
    - {nr: 29c, titel: "Team-Bereich"}
    - {nr: 29d, titel: "Mails samt Vorschau, Zertifikat-PDF, Bild für die Linkvorschau, Favicon und App-Symbol, soweit das neue Design sie ändert"}
    - {nr: 29e, titel: "Abschluss: nicht mehr verwendete Klassen, Schriften und Logos entfernen; README-Bilder neu; CLAUDE.md, betrieb.md und E-64 (1) an die neue Vorlage anpassen"}
  abnahmekriterien:
    - "Keine Reste des alten Designs in der App; Klassen-Test grün"
    - "Browser Stufe 3 ohne Fehler; Kontraste und Bedienhöhe (R-06) eingehalten"
    - "Probe-Mail und Probe-Zertifikat vom Admin angesehen"
  status: "erledigt 2026-12-28: auf Staging und Produktion geprüft, vom Admin an echten Geräten abgenommen (T-444, T-445, T-447)"
  ergebnis:
    - "29a: site.css neu geschrieben, alle Werte in :root (Palette aus dem Branding-Repo, darunter Aufgaben); eckige Formen, Linien statt Kästen; Klassen und Bausteine behalten ihre Namen, daher blieben die Seiten in der Struktur gleich; Komponentenblatt mit neuem Abschnitt für die öffentlichen Bausteine"
    - "29b: Startseite (Gipfelbild, Datumskasten, Aufkleber, Programm als Liste mit Zeitraster), Anmeldung in nummerierten Schritten, Meine Anmeldung, Konto, Login, Newsletter; va_datum_kasten_html() und va_datum_liste_html() für den Datumskasten auf drei Seiten"
    - "29c: Team-Bereich mit gemeinsamer Navigation, Chips statt eigener Status-Klassen, Griff und Werkzeugleiste mit Symbolen über icon()"
    - "29d: Mails ohne Logo und ohne Anhang, PDF und Excel mit Cairo, Bescheinigung nach dem Entwurf, Favicon und App-Symbole aus dem Branding-Repo; Bild der Linkvorschau zeichnet die App je Veranstaltung (vorschau_karte_zeichnen())"
    - "29e: alte Schriften, Logos, Symbole und tools/schriften/ entfernt; README samt Bildern, CLAUDE.md, betrieb.md und Lizenz angepasst"
    - "Newsletter: nl_wahl_lesen() leitet „[Marke]“ allein aus den Interessen ab; va_interesse(), nl_interessen_fuer(), nl_wahl_fehler() und die Einstellung berufsgruppen_interesse entfallen (keine Migration; ein gespeicherter Wert bleibt ungenutzt liegen)"
  abweichungen_vom_entwurf:
    - "Einzelheiten im Programm öffnen weiter als Popup, nicht als Aufklapper"
    - "Team-Listen und Hinweise vollständig wie bisher; die Entwürfe zeigten nur Ausschnitte"
  probleme:
    - {problem: "Schilder in Listen verrutschten auf anderen Seiten, weil die Regel für jede Liste galt", loesung: "gilt nur noch für .liste-def.termine"}
    - {problem: "Tagesplan auf dem Handy zu schmal für den Status neben dem Titel", loesung: "Status steht dort unter dem Titel"}
    - {problem: "og:image:type nannte immer PNG, das Vorschaubild ist jetzt ein JPG", loesung: "Typ folgt der Datei, Test dazu"}
    - {problem: "Test des Hintergrund-Jobs rot, wenn mehrere Testprozesse gleichzeitig laufen", loesung: "die Sperre ws_jobs gilt für den ganzen Datenbankserver; der betroffene Bereich läuft danach einzeln (grün)"}
    - {problem: "Während der Umsetzung kam 30e auf main dazu: gleiche Nummer E-101, gleiche Version, andere Regeln für die Bescheinigung", loesung: "Entscheidung heißt E-102; die Regeln aus 30e (langer Name in zwei oder drei Zeilen, Stempel nie auf Text oder Unterschrift) gelten im neuen Aussehen, bei vollem Programm sitzt der Stempel in der Mitte; Test aus 30e auf die neue Schrift angepasst"}
    - {problem: "Der Knopf „Mit Passkey einloggen“ stand auch in Browsern ohne Passkeys (CSS hob hidden auf) und tat dort nichts; die Prüfung in WebKit verlangte genau das", loesung: "Knopf bleibt dort weg; der Durchlauf vergleicht mit dem, was der Browser kann. Dem WebKit von Playwright fehlt navigator.credentials, Safari prüft daher der Admin am Gerät"}
    - {problem: "Browser-Durchlauf blieb in Firefox endlos stehen, als er eine Vorschau (iframe) genau beim Austausch abfragte; die Abfrage hat in Playwright kein Zeitlimit", loesung: "Jede Abfrage in imRahmen() endet nach 3 Sekunden und wird bis zur Grenze von 30 Sekunden wiederholt; erscheint der Text nicht, ist die Prüfung weiter rot"}
    - {problem: "Auf Bildschirmen über 1440 px klebten Farbbalken, Bild und Kacheln am Rand, der Text stand in der Mitte (Rückmeldung des Admins auf Staging); geprüft war nur bis 1440 px", loesung: "Höchstbreite --breite-seite (Variante A von zwei gezeichneten); der Durchlauf misst die Startseite zusätzlich auf 2000 px"}
    - {problem: "Im gezeichneten Vorschaubild fehlte auf Staging das ä, lokal nicht; vermutlich GD mit japanischer Zeichentabelle beim Hoster", loesung: "Text geht als Zeichennummer (&#228;) an GD; auf Staging und Produktion bestätigt"}
    - {problem: "Auf Produktion fielen mit den echten, längeren Texten auf: abgeschnittene Notizen, gedrängte offene Stationen auf dem Handy, Pfeil allein in einer Zeile; die Testdaten waren zu kurz", loesung: "Umbruch statt Abschneiden, Hinweis unter dem Titel, Pfeil am letzten Wort; Beispieldaten mit langen Texten (beispieldaten_lange_texte()), der Durchlauf misst sie in allen Breiten"}
    - {problem: "Beschreibung zeigte &amp; statt &: der Editor schickt eine einzelne Zeile ohne Absatz, aber mit umgewandelten Zeichen; beim Bereinigen wurden sie ein zweites Mal umgewandelt", loesung: "Klartext-Zweig in editor_bereinigen() und im Editor wandelt nur um, was noch nicht umgewandelt ist; schon falsch gespeicherte Texte (auf Produktion einer) korrigiert der Admin im Editor"}
    - {problem: "Kopfzeile auf dem Tablet brach für das Team mitten im Namen um; leere dunkle Kachel in der Übersicht (gefunden beim Ansehen der Fotos)", loesung: "Navigation ohne Umbruch mit kleineren Abständen, Kachelfläche in Sand; der Durchlauf misst jetzt die Höhe der Kopfzeile"}
    - {problem: "Cairo kennt einige Buchstaben nicht (z. B. ḫ, ị)", loesung: "wie bisher steht der Grundbuchstabe da (name_grund())"}

- id: AP-28
  titel: Neues Design entwerfen
  ziel: "Vom Admin freigegebenes Designsystem als Vorlage für die Umstellung; die App bleibt dabei unverändert"
  abhaengig_von: []   # läuft parallel zu AP-26 und AP-27 in eigener Sitzung (E-96)
  entscheidungen: [E-95, E-96, E-102]
  offene_punkte: [O-56, O-57]
  unterpunkte:
    - {nr: 28a, titel: "Ziele klären: was am alten Design stört, was bleiben soll, Vorbilder (O-56)"}
    - {nr: 28b, titel: "Zwei bis drei Richtungen, jede an Startseite (Handy und Desktop), Aushang, Social-Media-Bild und Folie; Auswahl durch den Admin"}
    - {nr: 28c, titel: "Werte festlegen: Farben samt Kontrasten, eine kurze Reihe fester Schriftgrößen und Abstände, Rundungen, Linien, Schatten"}
    - {nr: 28d, titel: "Bausteine mit Varianten und Zuständen (Fokus, Fehler, gesperrt, leer), Name und Zweck je Variante"}
    - {nr: 28e, titel: "Typische Seiten als Entwurf (O-57), dazu eine Mail und das Zertifikat; Freigabe durch den Admin"}
  ablage: "28a bis 28c im Branding-Repo (führende Quelle, E-96); 28d und 28e als privates Canvas; verbindlich ist seit AP-29 der Code (site.css, Komponentenblatt), docs/designsystem/neu/ entfällt"
  nicht_teil_davon: "Umstellung der Marken-Vorlagen (PowerPoint, Word, Aushänge, Social Media, Leitfaden): eigenes Konzept im Branding-Repo"
  abnahmekriterien:
    - "Jeder Baustein der App hat eine Entsprechung oder ist ausdrücklich gestrichen"
    - "Freigabe des Admins steht als Entscheidung in Abschnitt 4"
  status: "erledigt 2026-12-26"
  ergebnis: "28a bis 28c im Branding-Repo festgelegt; 28d und 28e als Entwürfe auf einem privaten Canvas (öffentliche Seiten, Team-Bereich, Mail, Bescheinigung), nach Kommentaren des Admins überarbeitet und freigegeben (E-102)"

- id: AP-27
  titel: Seiten auf zentrale Bausteine umstellen, ohne sichtbare Änderung
  ziel: "Das Aussehen steckt in zentralen Werten und Bausteinen statt in den Seiten; danach lässt sich ein neues Design an wenigen Stellen umsetzen"
  abhaengig_von: [AP-26]
  entscheidungen: [E-95]
  offene_punkte: []   # O-58, O-59 entschieden
  vorgehen: "Direkt nach dem Archiv (O-55), während die Anmeldung läuft: kleine Schritte, je PR ein abgeschlossener Teil mit Bildvergleich; main bleibt jederzeit auslieferbar"
  ausgangslage:   # gezählt 2026-12-23, Stand 1.8.1
    - "Zentral: Farben und Schriftarten der Website (keine festen Farbwerte außerhalb der Tokens); feld, chip, kachel mit rund 240 Aufrufen in den Seiten"
    - "Nicht zentral: rund 140 Knöpfe und 80 Kästen direkt in den Seiten; 39 verschiedene Angaben für Schriftgrößen; knapp 1.000 einzelne Pixelwerte in site.css (nicht alle davon sind ein Problem)"
    - "Mails, Mail-Vorschau und Zertifikat-PDF mit eigenen, fest eingetragenen Farben"
  unterpunkte:
    - {nr: 27a, titel: "Bildvergleich: Aufnahme aller Seiten vor dem Umbau und Vergleich danach (tools/browser/)", stand: "erledigt 2026-12-23"}
    - {nr: 27b, titel: "Farben von Mails, Mail-Vorschau und PDF aus der zentralen Stelle, gleiche Werte wie bisher (O-58)", stand: "erledigt 2026-12-23"}
    - {nr: 27c, titel: "Name und Logo der Marke an einer Stelle; gespeicherte Einstellungen wie die Dachmarke bleiben, alte Migrationen bleiben unverändert", stand: "erledigt 2026-12-23"}
    - {nr: 27d, titel: "Bausteine für Knopf, Kasten, Tabelle und weitere direkt geschriebene Teile; Eintrag im Komponentenblatt", stand: "erledigt 2026-12-23 (Tabellen mit 27f)"}
    - {nr: 27e, titel: "Öffentliche Seiten, Anmeldung und Konto umstellen", stand: "erledigt 2026-12-23"}
    - {nr: 27f, titel: "Team-Bereich umstellen, je Seitengruppe ein Schritt", stand: "erledigt 2026-12-23"}
    - {nr: 27g, titel: "Test in konventionen.php: Knöpfe, Kästen usw. nur über Bausteine; Ausnahmen mit Begründung", stand: "erledigt 2026-12-23"}
  nicht_teil_davon: "Neue Reihe fester Schriftgrößen und Abstände: verändert das Aussehen, gehört zu AP-28"
  abnahmekriterien:
    - "Bildvergleich ohne ungeklärte Abweichung; Mails und PDF unverändert"
    - "lauf.php und Browser Stufe 3 ohne Fehler"
  aufteilung: "Vier PRs (Admin 2026-12-23): (1) Grundlage 27a bis 27c, (2) 27d und 27e, (3) 27f, (4) 27g"
  status: "umgesetzt, Abnahme auf Staging offen"
  ergebnis:
    - "27a: tools/browser/bildvergleich.js <git-stand> stellt den alten Stand in einem eigenen Worktree neben den aktuellen, beide mit derselben Testdatenbank und Sitzung; alle Seiten für Gäste, Teilnehmende und BetreiberInnen auf Handy und Desktop, zugeklappt und mit offenen Aufklapp-Elementen und Popups; dazu alle Mails, PDFs und Excel-Listen (vergleich_dateien.php). Dauer unter einer Minute"
    - "27b, 27c: server/lib/gestaltung_lib.php mit FARBEN (auch in site.css, gleiche Namen), FARBEN_PAPIER (nur Mails und PDF), farbe(), farbe_rgb() und MARKE_*; zwei Tests in konventionen.php (Abgleich mit site.css; keine festen Farben und keine Marke in Seiten und Libs)"
    - "27d, 27e: knopf(), knopf_link(), kasten_auf(), kasten_zu() in formular_lib; alle Knöpfe und Kästen der Seiten ohne team_* und der gemeinsamen Teile (Startseite, Newsletter-Auswahl, zweiter Faktor) kommen daraus. Die Art steht als Wort ('zweit klein', 'gefahr'), nicht als CSS-Klasse. Bildvergleich um eingelöste Links, Nachrück-Angebot und zweiten Login-Schritt erweitert"
    - "27f, Tabellen aus 27d: tabelle_auf(), tabelle_zu() (Arten '', 'karten', 'immer'; Spalten als Text oder Text => Klasse) und filter_knopf() in formular_lib; alle Team-Seiten und das Komponentenblatt umgestellt, die alte Schreibweise der Knopf-Art entfällt. Direkt geschrieben bleibt nur das Termin-Raster im Programm (table.pg-termine), eine Eingabeform mit eigenem Aufbau; Ausnahme für 27g"
    - "27g: konv_bausteine() in konventionen.php meldet direkt geschriebene Knöpfe, Kästen, Tabellen, Chips, Kacheln und style-Angaben in Seiten und Libs; vier Ausnahmen mit Grund. Nicht erfasst: Feldrahmen (class feld) um zusammengesetzte Felder und Markup, das editor.js im Browser baut"
  probleme:
    - {problem: "Die Vorschau eines Mailings soll über der Mail „Von“, „An“ und Betreff zeigen. Seit der Farbänderung des Mail-Hintergrunds (2026-11-01) findet sie die Einfügestelle nicht, die Zeile fehlt", loesung: "Vom Admin entschieden (O-59): Zeile ist wieder da; mail_vorschau_html hängt an den Tags statt an der Farbe, ein Test prüft die Zeile"}
    - {problem: "Erster Bildvergleich mit Scheinabweichungen: Erstellungszeit in Excel, Einmal-Meldung in geteilter Sitzung, Ordnerpfad im Cron-Befehl", loesung: "Im Werkzeug ausgeglichen; Gegenprobe mit zwei absichtlich geänderten Farben schlägt an"}
    - {problem: "Firefox-Lauf zu Teil 2: „Liste ansehen“ im Mailing leer. Nach schnellem Umstellen der Auswahl überschrieb eine verspätete Antwort die neuere (Fehler der App, älter als AP-27)", loesung: "mailings.js wertet nur die Antwort auf die neueste Auswahl aus; eigene Prüfung im Browser-Durchlauf, ohne die Korrektur rot"}
    - {problem: "Firefox: „Vorschau folgt dem Tippen“ gelegentlich rot (schon in T-392), Titel laut Diagnose aber richtig", loesung: "Das Prüfskript liest direkt aus dem Dokument im iframe"}
    - {problem: "Teil 3: Das Schild „Bearbeiten“ im Kopf einer Einstellungs-Kachel wurde beim Umstellen zu einem echten Knopf, die Kachel klappte beim Klick darauf nicht mehr auf. Der Bildvergleich sieht das nicht, der Browser-Durchlauf brach in allen drei Engines ab", loesung: "knopf() mit tag span; Test: kein Knopf in einem Aufklapp-Kopf. Gleich aussehen reicht als Prüfung nicht, Stufe 3 gehört zu jedem Teil"}
    - {problem: "Schriftdateien in server/pdf/ und im Branding-Repo sind nicht bytegleich (Anton, IBM Plex Mono, Tajawal)", loesung: "Gleiche Versionen und gleiche Zeichenbreiten, nur anders exportiert (die App hat bei Anton und IBM Plex Mono einige Zeichen mehr); kein Handlungsbedarf vor AP-29"}

- id: AP-26
  titel: Altes Design archivieren
  ziel: "Das Design „Plakat“ bleibt dauerhaft ansehbar und lässt sich zurückholen"
  abhaengig_von: []
  entscheidungen: [E-95]
  unterpunkte:
    - {nr: 26a, titel: "Git-Tag design-alt-plakat auf Commit 7242099", stand: "erledigt 2026-12-23 (vom Admin gesetzt, T-395)"}
    - {nr: 26b, titel: "docs/designsystem/alt-plakat/: site.css, Schriften mit Lizenzen, Logos, Symbole, Vorlagen für Mail und PDF als Kopie"}
    - {nr: 26c, titel: "Komponentenblatt als HTML-Seite, die ohne Server im Browser aufgeht"}
    - {nr: 26d, titel: "Bildschirmfotos der wichtigsten Seiten (Handy und Desktop), eine Mail und das Zertifikat, nur mit Beispieldaten"}
    - {nr: 26e, titel: "README im Archiv: was wo liegt, einzelne Teile übernehmen, ganzen Stand zurückholen, Grenzen; docs/designsystem/README.md mit alt und neu; docs/mockups/ bleibt, wo es ist"}
  hinweis: "Zurückkehren heißt nicht nur site.css tauschen: Klassen stehen im PHP-Markup, ein Test verlangt den Abgleich. Funktionen, die nach der Umstellung dazukommen, sind dann an das alte Design anzupassen"
  abnahmekriterien:
    - "Komponentenblatt im Archiv öffnet ohne Server mit Schriften und Logos"
    - "Keine echten Personendaten, keine Interna (R-10)"
  status: umgesetzt
  ergebnis:
    - "docs/designsystem/alt-plakat/ (rund 4 MB): komponenten.html als eine Datei mit eingebetteten Schriften, Bildern und Skripten; 24 Fotos (11 Seiten je auf Handy und Desktop, Mail, Bescheinigung); Mail und Bescheinigung als Beispiel; 37 Originaldateien; Anleitung. Übersicht über alt und neu in docs/designsystem/README.md"
    - "tools/browser/design_archiv.js erzeugt das Archiv aus dem Beispieldatensatz und prüft, dass das Komponentenblatt ohne Server steht; überschreibt nichts; auch für spätere Designs"
  probleme:
    - {problem: "Der Push des Tags aus der Cloud-Umgebung wurde abgelehnt (403), Claude darf dort nur den Arbeits-Branch pushen", loesung: "Der Admin hat den Tag selbst gesetzt (2026-12-23)"}
    - {problem: "Symbole der Meldungen sind CSS-Masken; Browser laden sie aus einer lokalen Datei nicht nach", loesung: "Alles in komponenten.html eingebettet statt daneben gelegt"}
    - {problem: "Das Komponentenblatt öffnete in der Mitte: basis.js springt beim Laden zur ersten Fehlermeldung, dort ein Beispiel", loesung: "Im Archiv beginnt die Seite oben; in der App unverändert"}

- id: AP-25
  titel: Programm-Pflege und Dozierende übersichtlich, Vorschau beim Bearbeiten
  ziel: "Programm und Dozierende nutzen die volle Breite und zeigen auf einen Blick, was wann wo mit wem stattfindet und was fehlt; beim Bearbeiten ist sichtbar, wie es auf der Startseite aussieht"
  abhaengig_von: [AP-3, AP-24]
  entscheidungen: [E-89]
  antworten_admin:   # 2026-12-03
    - {nr: 25-F1, frage: "Welche Varianten (Programm A Tabelle, B Zeitstrahl, C breite Karten; Dozierende A Karten, B Tabelle, C Liste mit Vorschau)?", antwort: "Programm A, Dozierende B"}
    - {nr: 25-F2, frage: "Vorschau als echte Seite im Rahmen oder im Browser nachgebaut?", antwort: "Echte Seite im Rahmen"}
    - {nr: 25-F3, frage: "Filter „Unvollständig“ bei den Dozierenden?", antwort: "ja"}
    - {nr: 25-F4, frage: "Spalten der Dozierenden sortierbar?", antwort: "ja, per Klick"}
    - {nr: 25-F5, frage: "Release 1.4.3 jetzt oder mit AP-25?", antwort: "mit AP-25 zusammen"}
  unterpunkte:
    - nr: 25a
      titel: "Programm über die volle Breite, Schublade"
      loesung:
        - "team_programm.php: Kopfzeile .pg-kopf, Zeilen mit Spalten (Zeit, .pg-titel mit .pg-unter, Ort, Dozierende, .pg-plaetze mit Balken, Status), Block-Titel über die Spalten (.pg-weit), .griff-platz für Zeilen ohne Griff; Liste und Zieh-Skript bleiben in derselben Struktur (programm-team.js unverändert)"
        - "Formular in aside.schublade.breit; Schließen/Escape zur Zeile (#pg-<id>); nach Ziehen und Zuordnen ?markiert=<id> statt ?id= (sonst läge die Schublade über der verschobenen Zeile)"
    - nr: 25b
      titel: "Dozierende als Tabelle"
      loesung:
        - "team_dozierende.php: table.doz-tabelle (Person mit Foto, Programmpunkte .doz-punkte, Foto, Kurzbio), Filter ?f=offen, Sortieren ?s=punkte, Schublade"
        - "programm_lib: dozent_auftritte() (auch über Dozierende eines Termins), dozent_foto()"
    - nr: 25c
      titel: "Vorschau beim Bearbeiten"
      loesung:
        - "programm_vorschau_punkte($post, $id): Arbeitsstand mit den Formularwerten (neu: ID -1, neue Termine negativ); programm_html($punkte, ['nur' => id, 'popup_offen' => id]) zeigt nur Zeile bzw. Block und das Popup aufgeklappt (.popup-statisch); programm_dozent_html() für die Person im Popup (Startseite und Vorschau)"
        - "Seiten /team/programm/punkt-vorschau und /team/dozierende/vorschau (POST mit CSRF, Team, einbettbar wie die Startseiten-Vorschau, ohne Kopf und Fuß); assets/vorschau.js: Formular mit data-vorschau schickt beim Tippen (400 ms) ins iframe, Dateifelder nicht, iframe wächst mit"
    - nr: 25d
      titel: "Komponentenblatt, Tests, Doku"
      loesung:
        - "Komponentenblatt Abschnitt „Programm-Liste, Dozierende und Vorschau“; lauf/26_programm_pflege.php; http_tests; durchlauf.js (Spalten je Breite, Vorschau in der Schublade, Vorschau beim Tippen, Speichern lässt die Schublade offen); README-Bild der Programm-Pflege; betrieb.md, CHANGELOG, Prüfprotokoll T-376 bis T-379"
  status: "abgeschlossen: 1.5.0 auf Staging (T-378) und Produktion (T-379) geprüft"
  ergebnis: "25a bis 25d in einem Branch. lauf.php 1422 ok (vorher 1399). Browser Stufe 2 über Programm, Dozierende, Komponentenblatt, Startseite: 553 ok; Stufe 3: 10168 ok, 0 Fehler (Chromium 3392, Firefox 3384, WebKit 3392)"
  probleme:
    - {problem: "Die Vorschau soll exakt wie die Startseite aussehen und dem Tippen folgen", loesung: "echte Seite im iframe (25-F2) aus programm_html() mit den Formularwerten; nur die betroffene Zeile bzw. der Block und das Popup aufgeklappt"}
    - {problem: "Gezielter Browser-Lauf brach ab: Nach dem Ziehen leitete die Seite auf ?id= weiter, die Schublade lag über der Liste und verdeckte den Banner", loesung: "nach Ziehen und Zuordnen ?markiert=<id>#pg-<id>: Liste mit markiertem Punkt; HTTP-Prüfung der Weiterleitung"}
    - {problem: "In der breiten Schublade zeigte die Vorschau sonst die Handy-Fassung der Startseite (kein Zeitraster)", loesung: ".schublade.breit (bis 920 px) für Programmpunkte; die Vorschau hat damit über 760 px und zeigt das Zeitraster wie auf dem Desktop"}
    - {problem: "README-Bild mit offener Schublade verdeckte die neue Liste", loesung: "Bild zeigt den Tagesplan als Element (.pg-plan)"}

- id: AP-24
  titel: Personen gruppiert für viele Anmeldungen
  ziel: "Die Personen-Seite bleibt bei rund 240 Anmeldungen übersichtlich: erst was zu tun ist, dann gruppiert aufklappbar, die Person in einer Schublade"
  abhaengig_von: [AP-5, AP-17, AP-23]
  entscheidungen: [E-86]
  antworten_admin:   # 2026-12-02
    - {nr: 24-F1, frage: "Welche der drei Varianten (A Tabelle, B Liste mit Detail, C gruppiert)?", antwort: "C, bitte direkt umsetzen"}
    - {nr: 24-F2, frage: "Spalten in Variante C?", antwort: "Berufsgruppe und Essen dazu; die bisherige Spalte „Status“ heißt Workshops; eigene Status-Spalte, wenn nach anderem gruppiert wird (Kommentar im Entwurf)"}
    - {nr: 24-F3, frage: "Person als Schublade rechts oder Spalte wie bisher?", antwort: "Schublade rechts"}
    - {nr: 24-F4, frage: "Gruppen nach Workshop oder je Termin?", antwort: "je Termin"}
    - {nr: 24-F5, frage: "Welche Gruppen beim Öffnen auf?", antwort: "alle zu"}
    - {nr: 24-F6, frage: "Sammelaktionen?", antwort: "nur „Erinnerung senden“"}
    - {nr: 24-F7, frage: "Frist bei der Erinnerung?", antwort: "neuer Link, Frist neu"}
    - {nr: 24-F8, frage: "Kachel „Mails nicht zugestellt“: wohin?", antwort: "betroffene Personen zeigen"}
  unterpunkte:
    - nr: 24a
      titel: "Daten: Gruppen, Filter, Mailfehler, Erinnerung"
      loesung:
        - "team_lib: TEAM_GRUPPIEREN, TEAM_STATUS (Beschriftung und Chip, Reihenfolge der Gruppen), TEAM_GRUPPE_ANFANG = 15; TEAM_FILTER um ws_warte und mailfehler; team_personen() liefert dazu berufsgruppe, institution, ws (team_person_termine(): Kürzel, bei mehreren Terminen mit Beginn) und mailfehler; team_gruppen($personen, $nach); team_gruppen_schluessel(); team_erinnern()"
        - "anmeldung_lib: anm_bestaetigung_erneut() – neuer Link, bestaetigen_bis ab jetzt, alter Link gelöscht, Mail „bestaetigen“, Protokoll"
        - "mail_lib: mail_fehler_adressen() – Adressen, deren letzte gesendete oder fehlgeschlagene Mail ein Fehler war"
    - nr: 24b
      titel: "Seite und Gestaltung"
      loesung:
        - "team_personen.php: Kacheln „Zu erledigen“ (kachel() mit neuem Parameter $zusatzHtml für „Erinnerung senden …“), Filterzeile mit Suche und „Gruppieren“ (select data-auto-senden), Legende, Gruppen als details.pz-gruppe mit Tabelle .pz-tabelle, Schublade aside.schublade mit Hintergrund-Link; Adressen ?g=, ?f=, ?q=, ?o= (offene Gruppe), ?ganz= (alle Personen einer Gruppe), ?a=/?k=/?neu=1 (Schublade)"
        - "site.css: Schublade in Abschnitt 13, Gruppen in Abschnitt 16, .kacheln.kompakt in Abschnitt 8; basis.js: select[data-auto-senden], Schublade (Fokus auf den Titel, Escape schließt, nicht in Feldern und nicht bei offenem Dialog)"
        - "Komponentenblatt: Abschnitt „Gruppen und Schublade“, kompakte Kacheln"
    - nr: 24c
      titel: "Beispieldaten, Tests, Doku"
      loesung:
        - "beispieldaten_viele($anzahl = 240): erfundene Personen (example.org), jede zehnte unbestätigt, Warteliste beim vollen Symposium, jede dritte mit Workshops, zwei Mailfehler; nicht Teil von beispieldaten_laden()"
        - "lauf/25_personen.php (Gruppen, Filter, Mailfehler, Erinnerung, 240 Anmeldungen); http_tests (Schublade, Gruppen, Gruppieren, Suche, Erinnerung, Filter „Mit Konto“); durchlauf.js (Schublade je Breite, Spalten je Breite nach Termin, Escape, Gruppieren, Kachel-Filter; Aufklapp- und Popup-Prüfung überspringt die Liste unter einer offenen Schublade)"
        - "README, betrieb.md, CHANGELOG, Prüfprotokoll T-367 bis T-370"
    - nr: 24d
      titel: "Nachtrag: Menüs schließen bei Klick daneben (Rückmeldung 2026-12-02)"
      loesung:
        - "basis.js: Personen-Menü, Wechsler der Veranstaltung, Kopfmenü und Team-Menü auf dem Handy schließen bei Klick daneben und mit Escape (vorher nur die Zeilen-Menüs); durchlauf.js prüft Klick daneben und Escape"
  status: "abgeschlossen: 1.4.0 auf Staging geprüft (T-369 bestanden)"
  ergebnis: "24a bis 24d in einem Branch. lauf.php 1396 ok, 0 Fehler (vorher 1361). Sichtprüfung mit 240 Beispielpersonen in Chromium (1440, 768, 390 px): keine Konsolenfehler, kein seitliches Scrollen. Browser Stufe 3: 10088 ok, 0 Fehler (Chromium 3368, Firefox 3352 in der Teilwiederholung, WebKit 3368)"
  probleme:
    - {problem: "Unbestätigte Anmeldungen verfallen nach der Bestätigungsfrist; eine Erinnerung kurz vor Ablauf hätte wenig gebracht", loesung: "beim Admin nachgefragt: neuer Link, Frist läuft ab der Erinnerung neu (24-F7)"}
    - {problem: "Mailfehler stehen im Mail-Ausgang je Adresse, nicht je Person; eine später zugestellte Mail sollte die Markierung aufheben", loesung: "mail_fehler_adressen() wertet je Adresse nur die letzte gesendete oder fehlgeschlagene Mail aus (Groß-/Kleinschreibung egal); nach der Aufbewahrungsfrist des Mail-Ausgangs fällt die Markierung weg"}
    - {problem: "Die Schublade liegt über der Liste; die allgemeine Aufklapp- und Popup-Prüfung des Durchlaufs hätte verdeckte Gruppen angeklickt", loesung: "durchlauf.js überspringt Aufklapper und Popup-Auslöser außerhalb der offenen Schublade"}
    - {problem: "Escape in einem Formularfeld der Schublade hätte die Eingaben verworfen", loesung: "Escape schließt nur außerhalb von Feldern und ohne offenen Dialog"}
    - {problem: "Sichtprüfung mit 240 Personen: Adressen brachen mitten im Wort um, Spaltenköpfe ebenso; auf dem Handy schoben vier große Kacheln die Liste weit nach unten", loesung: "Adresse und Institution einzeilig mit „…“ (title mit dem vollen Text), Spaltenköpfe ohne Umbruch; .kacheln.kompakt: zwei nebeneinander ohne Erklärtext auf dem Handy"}
    - {problem: "Gruppieren nach Workshop: Eine Person steht in mehreren Gruppen, die Zeilen-Anker wären doppelt", loesung: "Anker (id) nur beim ersten Vorkommen; „Schließen“ führt zur ersten Gruppe der Person"}
    - {problem: "beispieldaten_viele(): Institution ist Pflicht, „Sonstige“ verlangt eine Angabe (erster Testlauf rot)", loesung: "Liste ohne leere Institution, bei „Sonstige“ ein erfundener Beruf"}
    - {problem: "Erster Stufe-3-Lauf: Chromium brach auf der Personen-Seite mit Schublade ab. Die Auswahl-Prüfung des Durchlaufs stellt jedes Auswahlfeld um; „Gruppieren“ schickt dabei sofort ab und verließ die Seite", loesung: "durchlauf.js überspringt Auswahlfelder mit data-auto-senden (eigens im Ablauf geprüft) und unter der Schublade. Escape der Schublade wartet zusätzlich ab, ob gerade ein Dialog geschlossen wurde (Ereignis cancel/close), damit Escape in einem Dialog nicht auch die Schublade schließt"}
    - {problem: "Komponentenblatt auf dem Handy 147 px zu breit: Die Etiketten „Mail nicht zugestellt“ und „Mail nicht bestätigt“ brechen nicht um; mit beiden in einer Zeile wäre auch die echte Liste auf dem Handy zu breit geworden. Danach brachen „Vegetarisch“ und „NotfallsanitäterIn“ mitten im Wort um", loesung: "Etiketten in der Liste dürfen umbrechen, Zellen nur zwischen Wörtern (overflow-wrap: break-word); .pz-gruppen mit min-width: 0"}
    - {problem: "Rückmeldung des Admins während der Umsetzung: Das Personen-Menü oben rechts schließt nur mit einem zweiten Klick auf den Namen, nicht mit einem Klick daneben", loesung: "basis.js schließt Personen-Menü, Wechsler und Handy-Menüs wie die Zeilen-Menüs bei Klick daneben und mit Escape (ausgenommen der Menü-Knopf auf dem Handy, der das Kopfmenü von außen öffnet); Prüfung im Durchlauf je Breite ab 760 px"}

- id: AP-23
  titel: Team-Navigation übersichtlicher
  ziel: "Das Menü des Team-Bereichs ist gut erkennbar, reagiert auf die Maus, zeigt Unterseiten als Teil ihres Bereichs und macht sichtbar, was für die gewählte und was für alle Veranstaltungen gilt"
  abhaengig_von: [AP-12, AP-17]
  entscheidungen: [E-85]
  antworten_admin:   # 2026-12-02
    - {nr: 23-F1, frage: "Welche Variante: A Karteireiter, B zwei Blöcke mit Aufklappmenüs, C Seitenleiste?", antwort: "A mit Handy-Menü aus B"}
    - {nr: 23-F2, frage: "Name für „Betrieb“?", antwort: "System"}
    - {nr: 23-F3, frage: "Name für „Verwaltung“: bleibt er, oder „Einstellungen“ mit Unterseite „Allgemein“?", antwort: "Verwaltung bleibt"}
    - {nr: 23-F4, frage: "Unterseite „Betrieb“: Umbenennung in „Technik“ oder aufteilen?", antwort: "Technik"}
    - {nr: 23-F5, frage: "Etikett „Betrieb“ der Aufgaben auf der Übersicht und Art „Betrieb“ im Protokoll: bleiben oder „System“?", antwort: "beide auf „System“ umstellen"}
  unterpunkte:
    - nr: 23a
      titel: "Reiter, Unterzeile, Handy-Menü"
      loesung:
        - "team_reiter() in html_lib: Reiter mit Klasse an/alle, Pfeil (caret-down) an Bereichen mit Unterseiten, Zahnrad an „System“; Unterzeile mit Winkel-Icon und <span class=\"team-gilt\">; davor <details class=\"team-menue\"> mit der aktuellen Stelle und der Liste (Gruppen team-gruppe, Zweige details.team-zweig mit gemeinsamem name, damit nur einer offen ist)"
        - "TEAM_BEREICH_ALLE = 'System' nennt den Bereich, der für alle Veranstaltungen gilt"
        - "site.css Abschnitt 12: Team-Navigation neu (mobil zuerst: Menü-Knopf; ab 760 px Reiter und Unterzeile; ab 1000 px Pfeile und mehr Abstand); neue Tokens --linie-hell und --weiss-schein; .team-unter-kopf entfällt"
        - "Phosphor-Icons gear, list, arrow-elbow-down-right aus demselben Paket ergänzt (HERKUNFT.md)"
    - nr: 23b
      titel: "Umbenennung „System“ und „Technik“"
      loesung:
        - "TEAM_BEREICHE: Bereich „System“, Unterseite „Technik“; Seitentitel von /team/daten"
        - "Verweise in Meldungen und Hilfetexten (Veranstaltungen, Newsletter, Mailings, Einstellungen, Status, Rechte-Liste), Etikett und Text der Aufgabe auf der Übersicht, AUDIT_ARTEN['betrieb'] => 'System'; Kommentare im Code mitgezogen"
    - nr: 23c
      titel: "Komponentenblatt, Tests, Doku"
      loesung:
        - "Komponentenblatt: Abschnitt „Team-Navigation“ mit drei Zuständen (Bereich mit Unterseiten, System, Bereich ohne Unterseiten)"
        - "http_tests: vorhandene Prüfungen auf die neuen Namen und das Markup umgestellt, neu: Hinweis „Gilt für …“, Handy-Menü (Stelle, Gruppen, aktive Seite, nur ein Zweig offen, Admin ohne zweite Gruppe), Seite „Technik“, Protokoll-Art, Icons"
        - "durchlauf.js: Klickwege je Breite (Handy über das Menü, sonst Reiter und Unterzeile), Menü-Knopf nur auf dem Handy, Gruppen, ein Zweig offen, Hover, Hinweis unter System; Foto des offenen Handy-Menüs"
        - "README-Bilder der Team-Seiten neu; betrieb.md, README, CHANGELOG, Prüfprotokoll T-363 bis T-366"
  status: "abgeschlossen: 1.3.0 auf Staging geprüft (T-365 bestanden)"
  ergebnis: "23a bis 23c in einem Branch. team_reiter() neu, site.css Abschnitt 12, drei Icons, Umbenennung in Oberfläche und Doku, Komponentenblatt. lauf.php 1347 ok (vorher 1342); Browser Stufe 3 9630 ok, 0 Fehler (Chromium 3218, Firefox 3210, WebKit 3202 in der Teilwiederholung nach E-73). Dabei einen vorhandenen Fehler der Startseiten-Vorschau in WebKit gefunden und behoben (siehe Probleme). Nach dem Merge von main (PR 62, 63): lauf.php 1361 ok, gezielter Browser-Lauf über die Team-Seiten in drei Engines 3808 ok. Staging 1.3.0: 18 Prüfungen mit den Testkonten bestanden"
  probleme:
    - {problem: "Die Gruppenüberschrift und „Gilt für …“ blieben leer: va_zeile() liefert die Tabellenzeile, der Anzeigename entsteht erst in va_alle() (neue Prüfungen rot)", loesung: "team_reiter() ermittelt den Namen wie der Wechsler: Name, sonst Kurzname, sonst Kürzel"}
    - {problem: "Zwei vorhandene Prüfungen der Einstellungs-Kacheln zählten jedes „ open>“ der Seite; der offene Zweig des Handy-Menüs zählte mit", loesung: "Prüfungen auf details.einst-auf eingegrenzt"}
    - {problem: "Mit Pfeilen und Zahnrad passten die sieben Reiter bei 768 px nicht mehr in eine Zeile", loesung: "Pfeile und größerer Abstand erst ab 1000 px"}
    - {problem: "Im Icon-Satz fehlten Zahnrad, Menü-Striche und Winkel", loesung: "drei Icons aus demselben Phosphor-Paket (2.1.1, regular) ergänzt"}
    - {problem: "Browser-Durchlauf: Auf dem Handy gibt es keine Reiter mehr; der erste Klickweg suchte im Menü einen Link mit dem Namen des Bereichs, den es bei Bereichen mit Unterseiten nicht gibt (Abbruch)", loesung: "Klickweg im Menü über die Zieladresse, Zweig vorher aufklappen"}
    - {problem: "Stufe 3: WebKit brach auf dem Handy ab. Die allgemeine Aufklapp-Prüfung wollte einen Zweig im schon wieder geschlossenen Handy-Menü anklicken; WebKit meldet Inhalte eines zugeklappten Aufklappers weiter als sichtbar", loesung: "Die Prüfung überspringt Aufklapper in einem geschlossenen Aufklapper; die Zweige prüft der Durchlauf mit ihrem Menü"}
    - {problem: "Danach in WebKit auf dem Handy 5 Fehler auf Verwaltung → Startseite: Die Vorschau war 26 px breiter als ihr Rahmen. Ursache nach Messung (Skript mit 60 Aufrufen, auch am Stand vor dem Umbau in gut der Hälfte der Aufrufe): WebKit führt startseite.js manchmal aus, bevor das Stylesheet geladen ist; die Seite hat dann noch den Standardrand des Browsers und die Vorschau merkt sich die zu große Breite. Vorhandener Fehler, durch die neue Navigation im Durchlauf nur sichtbar geworden", loesung: "startseite.js passt die Vorschau nach dem vollständigen Laden noch einmal ein (eine Zeile); danach 60 von 60 Aufrufen in Ordnung, Seite zusätzlich in Chromium und Firefox geprüft"}
    - {problem: "Die Prüfung „Hover hebt den Bereich hervor“ im Durchlauf verglich die Hintergrundfarbe als Text und las mitten im Übergang: Chromium liefert dort „oklab(0 0 0 / 0)“, das als Unterschied zu „rgba(0, 0, 0, 0)“ durchging (bei der Staging-Prüfung aufgefallen)", loesung: "Prüfung wartet den Übergang ab und vergleicht die Deckkraft; Hover auf Staging gesondert gemessen (Fläche 14 % Weiß, Oberkante Lila 200)"}
    - {problem: "Im Protokoll steht „System“ jetzt als Art und weiterhin in der Spalte Wer („System / Teilnehmende“ für Einträge ohne Konto)", loesung: "so gelassen (verschiedene Spalten); dem Admin im PR genannt"}
    - {problem: "„Gilt für <Veranstaltung>“ steht auch unter Verwaltung → Protokoll, obwohl der Filter dort „Alle Einträge“ zeigen kann", loesung: "so gelassen: Der Hinweis beschreibt den Bereich, die Voreinstellung des Protokolls ist die gewählte Veranstaltung"}

- id: AP-22
  titel: Team-Konten löschen, Name im Protokoll
  ziel: "BetreiberInnen können Team-Konten und nie eingerichtete Einladungen löschen; das Protokoll bleibt danach lesbar"
  abhaengig_von: [AP-5, AP-13, AP-20]
  entscheidungen: [E-82, E-24]
  antworten_admin:   # 2026-11-29
    - {nr: 22-F1, frage: "Nur BetreiberInnen, mit eigenem zweitem Faktor, nicht das eigene Konto, eine aktive BetreiberIn bleibt?", antwort: "ja"}
    - {nr: 22-F2, frage: "Muss ein aktives Konto vorher gesperrt sein?", antwort: "nein"}
    - {nr: 22-F3, frage: "Nie eingerichtete Einladungen: auch mit zweitem Faktor oder nur Bestätigung?", antwort: "nur Bestätigung"}
    - {nr: 22-F4, frage: "Protokoll nach dem Löschen: (a) Name festhalten mit „gelöscht“, (b) „Gelöschtes Konto“ ohne Namen?", antwort: "a; dass der Name bisher nur beim Anzeigen aus dem Konto kam, soll sich ändern"}
    - {nr: 22-F5, frage: "Anmeldung des Team-Kontos: bleibt ohne Konto, oder beim Löschen wählen?", antwort: "wählen beim Löschen"}
    - {nr: 22-F6, frage: "Mail an die gelöschte Person?", antwort: "keine Mail"}
    - {nr: 22-F7, frage: "Offene Einladungen nach einer Frist automatisch löschen?", antwort: "nein, keine Frist"}
    - {nr: 22-F8, frage: "Name im Protokoll auch für Teilnehmenden-Konten?", antwort: "ja, für alle gleich"}
  unterpunkte:
    - nr: 22a
      titel: "Name im Protokoll"
      loesung:
        - "Migration 26: Spalte audit.wer (VARCHAR 120), Altdaten aus konto.name nachgetragen"
        - "audit_schreiben() speichert den Namen des Kontos $durch; audit_suchen() und audit_letzter() liefern COALESCE(wer, Kontoname) und konto_weg (AUDIT_WER_SQL); audit_wer_text() für die Anzeige mit „(gelöscht)“; Protokoll und Personen („Letzte Änderung durch …“) nutzen sie"
    - nr: 22b
      titel: "Team-Konto löschen"
      loesung:
        - "konto_team_loeschen(int $id, bool $anmeldungAuch, ?int $durch): ?string in konto_lib: nur Team-Konten, nicht das eigene, letzte aktive BetreiberIn bleibt; Anmeldung der aktuellen Veranstaltung wahlweise ohne Mail storniert; Protokoll „Konto N: Team-Konto gelöscht“ bzw. „Einladung (nie eingerichtet) gelöscht“ mit „(Anmeldung bleibt/storniert)“"
        - "Migration 26: Fremdschlüssel konto_veranstaltung → konto mit ON DELETE CASCADE (verwaiste Zeilen vorher entfernt)"
        - "team_konten.php: Menüpunkt „Konto löschen …“ bzw. „Einladung löschen …“ (rot), Dialog mit eigenem Code nur bei eingerichteten Konten, Wahl für die Anmeldung nur, wenn es eine gibt"
    - nr: 22c
      titel: "Tests, Doku, Prüfung"
      loesung:
        - "lauf.php: neuer Bereich team_konten (Regeln, Einladung, Anmeldung behalten/stornieren, Name bleibt, Migration der Altdaten), HTTP-Bereich release (Dialoge, Code nötig, Bestätigung genügt, Protokoll-Anzeige); Beispieldaten beispieldaten_einladung_offen(); Browser-Durchlauf mit Lösch-Dialogen und echtem Löschen einer Einladung"
        - "betrieb.md, README, CHANGELOG, Prüfprotokoll T-354 bis T-356"
    - nr: 22d
      titel: "Nachtrag: Passwort vergessen bei noch nicht fertigen Konten (E-83)"
      loesung:
        - "tk_passwort_vergessen(): offene Team-Einladung → konto_link_erzeugen('einrichten') und Mail team_einladung; unbestätigtes Teilnehmenden-Konto → tk_link('bestaetigen') und Mail konto_bestaetigen"
        - "tk_aufraeumen(): unbestätigte Konten mit noch gültigem Bestätigungslink bleiben"
        - "Meldung auf /konto/passwort-vergessen nennt alle Fälle, für jede Adresse gleich (R-03)"
        - "Tests lauf/24_passwort_vergessen.php und HTTP-Bereich mailings; Prüfprotokoll T-358"
  status: "abgeschlossen: 1.2.0 auf Staging geprüft (T-357 bestanden); Nachtrag 22d (1.2.1) umgesetzt, PR offen"
  ergebnis: "22a bis 22c in einem Branch. Migration 26 (audit.wer, Fremdschlüssel konto_veranstaltung); konto_team_loeschen(); Menüpunkt und Dialog unter Team-Konten; Protokoll und Personen zeigen gespeicherte Namen mit „(gelöscht)“. lauf.php 1327 ok (vorher 1290), Browser Stufe 3 9400 ok (Chromium 3136, Firefox 3128, WebKit 3136)"
  probleme:
    - {problem: "konto_veranstaltung (Rechte je Veranstaltung) hatte keinen Fremdschlüssel aufs Konto: beim Löschen wären die Rechte stehen geblieben (Test „Rechte gehen mit“ rot)", loesung: "Migration 26 entfernt verwaiste Zeilen und legt den Fremdschlüssel mit ON DELETE CASCADE an"}
    - {problem: "Das Protokoll holte den Namen erst beim Anzeigen aus dem Konto – nach dem Löschen stünde nur noch „Konto N“", loesung: "Name beim Schreiben speichern (E-82 (4)), Migration trägt ihn für alte Einträge nach"}
    - {problem: "anm_stornieren() schickt bei bestätigten Anmeldungen eine Storno-Mail; der Admin wollte keine Mail an die gelöschte Person", loesung: "konto_team_loeschen() storniert mit $mail = false"}
    - {problem: "22d: Ein unbestätigtes Teilnehmenden-Konto wurde 48 h nach dem Anlegen gelöscht, auch wenn es inzwischen einen neuen Bestätigungslink hatte (betraf schon erneutes Registrieren)", loesung: "tk_aufraeumen() löscht nur, wenn kein Bestätigungslink mehr gilt (Test)"}
    - {problem: "Mailings zeigen ihre Autorin weiter über den Kontonamen; nach dem Löschen entfällt dort die Angabe „von …“", loesung: "bewusst so gelassen (nur eine Anzeige in der Liste, kein Nachweis); das Protokoll hat den Namen"}

- id: AP-21
  titel: Linkvorschau, Suchmaschinen und Icon je Veranstaltung
  ziel: "Geteilte Links zeigen in Messengern Titel, Beschreibung und Bild der Veranstaltung; Suchmaschinen finden sie mit aussagekräftigen Angaben (ab dem Schalter); jede Veranstaltung kann ein eigenes Icon haben; Kopf-Logo ohne Unterzeile"
  abhaengig_von: [AP-11, AP-18, AP-20]
  entscheidungen: [E-78, E-79, E-80]
  antworten_admin:   # 2026-11-02
    - {nr: 21-F1, frage: "Umfang: Linkvorschau (A) und Suchmaschinen (B) oder erst A?", antwort: "A und B"}
    - {nr: 21-F2, frage: "Texte automatisch aus den Einstellungen oder eigene Felder zum Überschreiben?", antwort: "automatisch, nichts zum Überschreiben"}
    - {nr: 21-F3, frage: "Vorschaubild: (a) festes Bild, (b) je Veranstaltung erzeugt, (c) hochladbar?", antwort: "a als Standard, c hochladbar – dann als generelles Icon links oben für die Veranstaltung, nicht nur für die Linkvorschau"}
    - {nr: 21-F4, frage: "Icon links oben: (a) ersetzt das Logo, (b) neben dem Logo, (c) ersetzt nur das Bildzeichen?", antwort: "a"}
    - {nr: 21-F5, frage: "Icon auch als Favicon? Format quadratisch PNG oder SVG, mindestens 512 px?", antwort: "ja; Format passt"}
    - {nr: 21-F6, frage: "(vom Admin eingebracht)", antwort: "Logo links oben generell ohne „Fortbildung Notfallmedizin“ (kaum lesbar) → E-80"}
  unterpunkte:
    - nr: 21a
      titel: "Kopf-Logo kompakt und Linkvorschau"
      loesung:
        - "Logo kompakt negativ-lila/-rot aus zina-branding in assets/logo/, seite_kopf() nutzt sie (E-80)"
        - "Neue vorschau_lib (Präfixe vorschau, sitemap, robots): vorschau_angaben() baut Titel, Beschreibung, Adresse und Bild aus den Veranstaltungs-Einstellungen; seite_kopf() gibt og:*, twitter:*, description und canonical aus. Öffentliche Seiten (Option 'suchmaschinen' => true) mit Veranstaltungsangaben, alle übrigen allgemein („[Marke] – Fortbildung Notfallmedizin“) ohne Inhalte"
        - "Standard-Vorschaubild assets/vorschau.png (1200 × 630, lila Bildzeichen auf Nachtblau)"
    - nr: 21b
      titel: "Icon je Veranstaltung"
      loesung:
        - "Einstellung veranstaltung_icon (Dateiname) im Bereich Veranstaltung der Einstellungen; Upload PNG ≥ 512 × 512, quadratisch, höchstens 8 MB; Entfernen möglich"
        - "Beim Hochladen schreibt bild_lib drei Dateien neu (ohne Metadaten): Icon 512 px (Kopf, Favicon), 180 px (apple-touch-icon), Vorschaubild 1200 × 630 (Icon mittig auf Nachtblau); ausgeliefert unter /bild/ mit neuem Namen je Upload"
        - "seite_kopf(): Icon statt Logo links oben, Favicon und apple-touch-icon der Veranstaltung; og:image das Vorschaubild der Veranstaltung"
    - nr: 21c
      titel: "Suchmaschinen"
      loesung:
        - "Seitentitel der öffentlichen Seiten: Startseite „<Name> <Jahr> – [Marke]“, sonst „<Seite> – <Kurzname>“"
        - "Strukturierte Daten JSON-LD schema.org Event auf der Startseite der Veranstaltung: name, startDate/endDate mit Zeitzone, location (Ort als Text), organizer ([Marke]), eventStatus, eventAttendanceMode offline, url, image, offers mit Anmeldelink (nur bei offener Anmeldung)"
        - "/robots.txt: bei erlaubtem Schalter Allow für die öffentlichen Pfade, Disallow für Team-Bereich, Konto, Links, und Verweis auf /sitemap.xml; sonst Disallow: /"
        - "/sitemap.xml (nur bei erlaubtem Schalter, sonst 404): Startseite, Startseiten der öffentlichen Veranstaltungen (Kürzel), Anmeldung, Newsletter, Impressum, Datenschutz"
        - "Prüfung mit Lighthouse (SEO, Leistung) auf der Startseite"
    - nr: 21d
      titel: "Tests, Doku, Prüfung"
      loesung:
        - "lauf.php: Meta-Angaben je Seitenart, keine Inhalte auf persönlichen Seiten, Icon-Upload (Formate, Größe, Ablehnung), robots/sitemap mit und ohne Schalter; Browser Stufe 3 (gemeinsamer Seitenkopf)"
        - "README (Funktionen), betrieb.md, Komponentenblatt falls neue Klasse, Prüfprotokoll, CHANGELOG"
  status: "abgeschlossen (1.1.0 auf Staging): Abruf wie ein Messenger, Ersatz-Check für Lighthouse und Icon mit Testkonto auf Staging bestanden (T-352, T-353); offen nur Lighthouse selbst"
  ergebnis: "21a bis 21d in einem Branch (gemeinsamer Seitenkopf, ein Stufe-3-Lauf). vorschau_lib mit vorschau_angaben/vorschau_kopf_html/vorschau_event_json, robots_text, sitemap_xml; seite_kopf() mit Optionen 'teilen' ('veranstaltung' für Start und Anmeldung, 'oeffentlich' für Newsletter und Rechtstexte), 'start', 'beschreibung'; Icon: va_icon_schreiben/-setzen/-entfernen/-datei in veranstaltung_lib, Kachel „Icon“ in den Einstellungen, Auslieferung über /bild/, Sicherung und Aufräumen; Logo kompakt negativ-lila/-rot aus zina-branding (Commit c29e238); Standard-Vorschaubild assets/logo/vorschau.png (11 KB). lauf.php 1289 ok (vorher 1236); Browser Stufe 3 9385 ok, 0 Fehler; README-Bilder neu; Prüfprotokoll T-350 bis T-353"
  probleme:
    - {problem: "Absprache war „PNG oder SVG“; eine hochgeladene SVG kann Skripte enthalten, und die App liefert Uploads nie im Original aus (sie schreibt sie mit GD neu, V-12) – GD kann SVG nicht umwandeln", loesung: "nur PNG (Transparenz bleibt); SVG wird mit Hinweis abgelehnt (E-79), dem Admin gemeldet"}
    - {problem: "Die neuen absoluten Adressen (canonical, og:image) galten im HTTP-Test „keine externen Ressourcen“ als fremd", loesung: "Test erlaubt Adressen des eigenen Hosts"}
    - {problem: "Seiten vor der Installation (Meldung „noch nicht eingerichtet“) riefen die Vorschau-Angaben ohne Datenbank auf (503-Test rot)", loesung: "seite_kopf() baut die Angaben nur nach der Installation"}
    - {problem: "Ein Einmal-Link (/link?t=…) hätte als og:url den Schlüssel nach außen gegeben", loesung: "allgemeine Vorschau nutzt immer die Startseite als Adresse und kein canonical (Test)"}
    - {problem: "Icons fehlten in der Sicherung (feste Liste der Dateimuster)", loesung: "va-*.png in Sicherung, Prüfung, Wiederherstellen und Zurücksetzen von Staging; Test mit Sicherung und Wiederherstellen"}

- id: AP-20
  titel: Release 1.0
  ziel: "Version 1.0 auf Produktion: Weg per Tag einmal durch, Suchmaschinen erst zum Anmeldestart, offene Punkte O-47 und O-48 erledigt"
  abhaengig_von: [AP-1, AP-9, AP-19]
  entscheidungen: [E-76, O-47, O-48]
  unterpunkte:
    - {nr: 1, titel: "Suchmaschinen-Schalter", loesung: "Einstellung suchmaschinen; betrieb_suchmaschinen_erlaubt() nur auf Produktion; seite_kopf(['suchmaschinen' => true]) auf Start, Anmeldung, Newsletter, Impressum, Datenschutz; Kasten unter Betrieb → Betrieb mit Bestätigung; Protokoll", test: "T-344"}
    - {nr: 2, titel: "Login-Sperre mit bekannten IPs (O-47 C)", loesung: "Tabelle login_bekannt (Migration 25, HMAC aus Konto und IP); tk_einloggen merkt die IP; tk_login_pruefen nimmt bei bekannter IP den Topf login_bekannt je Konto und IP statt login je Adresse; Aufräumen nach 30 Tagen; Sicherung ohne Inhalt", test: "T-343"}
    - {nr: 3, titel: "Adresse eines Team-Kontos ändern (O-48)", loesung: "konto_adresse_aendern(); Team-Konten → Bearbeiten → „Adresse ändern …“ mit eigenem Code; verknüpfte Anmeldungen ziehen mit, Konto-Links verfallen, Mail team_adresse an die alte Adresse, Protokoll ohne Adressen", test: "T-345"}
    - {nr: 4, titel: "Version 1.0.0, Doku, Prüfung", loesung: "CHANGELOG, betrieb.md (Produktion, Tag über Releases, Schalter, Login-Sperre, Adresse ändern), Konzept, Prüfprotokoll mit Geräteliste; R-10-Prüfung; lauf.php und voller Browser-Lauf (Stufe 3, vor Produktion)"}
  status: "abgeschlossen: 1.0.0 seit 2026-11-02 auf Produktion (T-347); Suchmaschinen bis zum Anmeldestart gesperrt"
  ergebnis: "Siehe Unterpunkte; lauf.php 1236 ok, Browser Stufe 3 9353 ok (WebKit per Teilwiederholung); Prüfungen T-343 bis T-347 bestanden"
  probleme:
    - {problem: "Die Links eines Kontos liegen seit Migration 20 in der Tabelle link, nicht mehr in konto_link", loesung: "konto_adresse_aendern() nutzt link_loeschen('konto', …); der Test hatte das sofort gezeigt"}
    - {problem: "Der Test zu O-48 legte zuerst selbst eine Anmeldung für ein Team-Konto an (Grep-Test V-50)", loesung: "vorhandener Beispieldatensatz beispieldaten_team_anmeldung() (Olaf Orga) statt eigenem Anlegen"}
    - {problem: "Eine einzelne BetreiberIn kann die eigene Adresse nicht ändern (das eigene Konto ist unter Team-Konten gesperrt, E-63 (2))", loesung: "bewusst so gelassen und als K-10 festgehalten; bei Bedarf zweite BetreiberIn"}
    - {problem: "Die Prüfung der Sperre lief vorher ohne Konto-Abfrage; mit bekannter IP braucht sie das Konto vor dem Ratenschutz", loesung: "Konto wird zuerst geladen, die Antwortzeit gleicht rate_gleiche_dauer() auch bei gesperrter Adresse an (R-03)"}

- id: AP-17
  titel: "Vereinheitlichung (Review AP-R3 bis AP-R9 in einem Paket)"
  ziel: "Wildwuchs aus dem Code-Review beseitigen: feste Konventionen, gemeinsame Helfer für Formulare und Seiten, ein CSS-System mit Komponentenblatt, eine JS-Basis, eine Link-Bibliothek, Protokoll mit Objektbezug, passende Lib-Aufteilung, Tests auf dem Beispieldatensatz – ohne sichtbare Änderung für Teilnehmende und Team (gleiche Seiten, gleiche Abläufe)"
  quelle: "docs/review-2026-10-31.md Abschnitt 3 (V-1 bis V-53, ohne V-4 aus AP-16); Entscheidungen E-64 (1), E-69"
  abhaengig_von: [AP-16]
  reihenfolge: "(Stufe-3-Läufe nach Unterpunkt 4 und 5 ersetzt durch einen am Ende, E-69 (9)) Unterpunkte 1 bis 12 nacheinander durcharbeiten (Admin 2026-11-01: ein Paket, Aufteilung in PRs nur, wenn es wirklich nötig wird – z. B. wenn main parallel Code ändert oder ein Zwischenstand länger ungemergt bliebe; dann Zwischen-PR nach Unterpunkt 6). Nach jedem Unterpunkt lauf.php; Browser-Durchlauf Stufe 3 nach Unterpunkt 4, 5 und 12. Während AP-17 schreibt keine andere Instanz Code (E-69 (3))."
  grundsatz: "Jeder Unterpunkt ist ein reiner Umbau: vorher und nachher dieselbe Ausgabe (HTML, Mails, PDFs) und dieselben Tests grün. Wo ein Umbau das Verhalten ändern würde, bleibt das Verhalten und die Abweichung kommt als Problem in diesen Block."
  umfang:
    - nr: 1
      fund: "V-5, V-7, V-2, V-14, V-10, V-46, V-47, V-6 (Tabelle)"
      titel: "Konventionen festschreiben (Konzept, kein Code)"
      loesung:
        - "Neuer Abschnitt 5a „Code-Konventionen“ im Konzept: (a) Rückgaben – Prüffunktionen liefern ['werte' => …, 'fehler' => [feld => text]] (Fehler ohne Feldbezug unter '_'), Aktionsfunktionen ?string (null = ok, Text = Fehler), Rückfragen ['ok'] | ['frage' => [...]] | ['fehler' => text], nie bool für Fehler; (b) Akteur-Parameter heißt überall ?int $durch, steht nach den fachlichen Parametern und vor ?int $jetzt = null, Standard akteur() (bisher anm_team_konto); (c) Zeit nur über db_jetzt(), db_zeit(int), db_ts(string), ?int $jetzt = null als letzter Parameter, Ortszeit nur in format_lib; (d) Seiten rufen keine db_*-Funktionen, sondern Lib-Funktionen; (e) Sitzungsschlüssel als Konstanten (SITZUNG_SCHLUESSEL_*), Anfrage-Zustand über kontext_lib (Unterpunkt 10) statt $GLOBALS; (f) Wortliste der Knöpfe und Meldungen: Speichern, Abbrechen, Entfernen (aus einer Liste), Löschen (Datensatz weg), „Ja, löschen“ als Dialog-Ja, Schließen, Verstanden; „…“ nach Menüpunkten, die einen Dialog öffnen; (g) Typografie: Ellipse „…“, Gedankenstrich „ – “, Anführungszeichen „“, Uhrzeit mit „Uhr“ über datum_zeit_text(…, uhr: true); (h) Präfix-Tabelle der Libs (Zielzustand nach Unterpunkt 10)"
        - "CLAUDE.md verweist auf den Abschnitt; Grep-Tests in lauf.php für (f) und (g) (verbotene Schreibweisen in server/seiten und server/lib)"
      test: "lauf.php: Grep-Tests laufen (zunächst mit Ausnahmeliste, die Unterpunkt 4 leert)"
    - nr: 2
      fund: "V-2, V-11, V-9, V-48, V-49, V-3, V-45"
      titel: "Kleine Helfer in bestehenden Libs"
      loesung:
        - "db_lib: db_zeit(int $ts): string, db_ts(string $utc): int, db_zahl(string $sql, array $param): int, db_gibt_es(string $sql, array $param): bool; alle gmdate('Y-m-d H:i:s', …), strtotime(… ' UTC') und (int)db_wert('SELECT COUNT(*)…') in den Libs darauf umstellen"
        - "format_lib: dauer_text(int $s) („15 Minuten“, „72 Stunden“, „14 Monate“), bytes_text(int $b), person_name(array $p), hm()/minuten() aus programm_lib hierher; Literalzahlen in Texten durch Konstanten mit dauer_text ersetzen (V-9)"
        - "ratelimit_lib: rate_text(string $was): string für die vier Fassungen der Sperr-Meldung; anmeldung_lib: anm_nummer(int $id): string"
        - "konto_lib: konto_profil_setzen(int $id, array $w, ?int $durch), buchung_lib: anm_profil_setzen(int $id, array $w, ?int $durch); die vier Spaltenlisten (tnkonto_lib, team_lib) rufen diese"
      test: "lauf.php: je Helfer Unit-Test (Grenzfälle: 1 Minute, 0 Byte, Name mit mehreren Leerzeichen); Zahl der gmdate-Aufrufe in Libs ≤ 5 (Grep-Test)"
    - nr: 3
      fund: "V-15 bis V-25, V-18, V-23"
      titel: "formular_lib: Helfer für Formulare und Seiten"
      loesung:
        - "Neue lib formular_lib.php (von bootstrap geladen): feld(string $name, string $label, array $opt = []) mit typ (text, email, zahl, passwort, auswahl, textarea, haken, radio-reihe), wert, fehler, hilfe, pflicht, attr; ein Markup mit aria-describedby für Hilfe und Fehler; wert(array $eingabe, array $datensatz, string $k); profil_felder_html(array $werte, array $fehler, array $opt) mit email frei|fest|ohne, pflicht, cme (ersetzt die fünf Kopien)"
        - "aktion_knopf(string $ziel, string $aktion, array $felder, string $text, string $klasse = 'knopf zweit klein-knopf'); bestaetigung_html(string $knopf, string $frage, string $jaText, array $felder = [], array $opt = []) als einzige Form der Bestätigungs-Details (dialog.js bleibt der Mechanismus); kachel(string $label, string|int $zahl, string $meta = '', ?string $link = null); chip(string $ton, string $text) mit Maps VA_STATUS_CHIP, PLATZ_STATUS_CHIP, RM_STATUS_CHIP, ANM_STATUS_CHIP; filter_leiste(array $opt) und filter_chips(array $optionen, string $aktiv, callable $href); leer_hinweis(string $was, bool $gefiltert = false); seiten_kopfzeile(string $titel, string $kicker = '', string $text = '')"
        - "Seiten-Ablauf: ist_post(): bool (Methode und CSRF), aktion(): string, post_text(string $k, int $max = 0), post_zahl(string $k), post_haken(string $k), fertig(string $ton, string $text, string $ziel): never; meldung_html(string|array $m, string $ton = 'hinweis'); seite_kopf-Option 'meldung' => true holt den Flash selbst"
      test: "lauf.php: je Helfer Test auf Markup, Escaping (Name mit <, Wert mit \"), aria-Verdrahtung, Pflicht-Markierung; ein Vergleichstest „profil_felder_html entspricht dem bisherigen Formular aus anmelden.php“ (Felder, Namen, Reihenfolge)"
    - nr: 4
      fund: "V-15 bis V-27"
      titel: "Alle Seiten auf die Helfer umstellen"
      loesung:
        - "Reihenfolge: team_personen, deine_anmeldung, konto, anmelden, konto_neu, team_einstellungen, team_programm, team_dozierende, team_mailings, team_konten, team_teilnahme, team_veranstaltungen, team_daten, team_newsletter, team_statistik, team_protokoll, team_texte, newsletter*, einloggen, konto_zweitfaktor, team.php, Rest; je Seite: Feld-Closures weg, Aktionsformulare über aktion_knopf, Bestätigungen über bestaetigung_html, Kacheln/Chips/Filter/Leer-Hinweise/Seitenköpfe über die Helfer, POST-Dispatcher über ist_post/aktion/post_*/fertig, Flash über seite_kopf"
        - "teil_workshopwahl.php → workshopwahl_html(array $wahl, array $bisher, bool $team) und anm_wahl_aus_plaetzen(array $plaetze); teil_programm.php → programm_html(array $punkte, …); $_GET als Zustand → $modus-Variable; seite_fuss(); return → seite_ende(): never"
        - "DB-Zugriffe aus Seiten in Lib-Funktionen (V-14): team_personen letzte Änderung (über Unterpunkt 9), team_veranstaltungen Zählung (eine Abfrage statt N+1), team_mailings UPDATE, team_programm, team_dozierende, team_teilnahme; Grep-Test „kein db_ in server/seiten“"
        - "Ausnahmeliste aus Unterpunkt 1 leeren; Inline-SVG durch icon() (V-41)"
      test: "lauf.php und http_tests.php unverändert grün (sie sind der Regressionstest); Browser-Durchlauf Stufe 3 mit Bildschirmfoto-Vergleich je Seite (vorher/nachher sichtbar gleich); Grep-Tests: keine $fehlerFeld/$ungueltig-Closures, kein db_ in Seiten, keine <form … aktion … außerhalb der Helfer"
    - nr: 5
      fund: "V-29 bis V-39"
      titel: "CSS-Grundreinigung: ein System"
      loesung:
        - "Tote, verwaiste und doppelt definierte Regeln entfernen bzw. zusammenführen (13 / 8 / 9 aus dem Review); .klein-knopf → .knopf.klein (dialog.js anpassen); .gefahr-kasten/.gefahrzone-kasten → eine Klasse"
        - "Tokens in :root: --etikett-font, --rot-schein, --lila-schein, --gruen-schein, --schatten, --backdrop, --papier, --h-feld, --h-knopf, --h-knopf-klein, --radius-pille, --radius-karte; rgba- und Hex-Literale außerhalb :root ersetzen; Etikett-Typografie als .etikett / .etikett-mono"
        - "Ein Formularsystem: .feld als einzige Basis (die .formular-Regeln gehen darin auf), Filterzeilen und Tabellenfelder als Modifikatoren; ein .kasten mit Modifikatoren statt ~20 Varianten; .chip als einzige Badge-Klasse mit Tönen; .meldung und .banner mit Tönen statt 10 Meldungsvarianten; eine .menue-karte für die drei Dropdowns; details.schlicht > summary einmal; Tabellen-Kartenmodus als Modifikator .karten-immer; drei Umbruchpunkte (760, 1000, 1440 bzw. die drei, die sich aus den Seiten ergeben)"
        - "Datei nach Komponenten gliedern (Grundlagen, Layout, Typografie, Knöpfe, Felder, Kästen, Chips, Meldungen, Tabellen, Navigation, Dialog, Seitenbesonderheiten) mit Inhaltsverzeichnis oben; Regel in CLAUDE.md: neue Regeln an die passende Stelle, nie ans Ende"
      test: "lauf.php: Grep-Test „jede Klasse in site.css kommt in PHP/JS vor und umgekehrt“ (mit kurzer, begründeter Ausnahmeliste für dynamisch gebildete Klassen); Browser-Durchlauf Stufe 3 mit Bildschirmfoto-Vergleich; Zählung Selektoren und Zeilen im Prüfprotokoll (vorher/nachher)"
    - nr: 6
      fund: "E-64 (1), V-40"
      titel: "Komponentenblatt"
      loesung:
        - "Neue Team-Seite Betrieb → Komponenten (/team/komponenten, nur BetreiberInnen, in jeder Umgebung): zeigt jeden Helfer aus Unterpunkt 3 und jede Komponente aus Unterpunkt 5 einmal mit allen Varianten und Tönen (Knöpfe, Felder mit Fehler und Hilfe, Kästen, Chips, Meldungen, Kacheln, Filterleiste, Tabelle mit Kartenmodus, Dialog, Menü-Karte), je mit dem Aufruf als Text darunter"
        - "docs/mockups/ bekommt eine README „Archiv (E-64)“, die Mockup-Dateien bleiben; CLAUDE.md nennt /team/komponenten als Vorlage"
        - "Der Browser-Durchlauf fotografiert die Seite in allen Engines und Breiten (sie wird der Regressionstest für das CSS)"
      test: "http_tests: Admin → 403, Betreiber → 200 mit allen Abschnitten; Browser-Durchlauf Stufe 3 (neue gemeinsame Teile)"
    - nr: 7
      fund: "V-42 bis V-45"
      titel: "JS-Basis"
      loesung:
        - "assets/basis.js (aus dialog.js und kopf.js, auf jeder Seite zuerst geladen) mit window.ws: ws.post(url, felder) und ws.get(url) (CSRF aus <meta name=\"csrf\">, einheitliche {ok, fehler}-Antwort), ws.melden(el, text), ws.dialog({titel, inhalt, art, knoepfe}), ws.minuten()/ws.hm(); passkey.js, editor.js, mailings.js, zweitfaktor.js, programm.js, programm-team.js darauf umstellen; programm.js-Popup und editor.js-rm-dialog nutzen ws.dialog; readyState-Boilerplate entfällt (defer)"
        - "Ein Codestil (doppelte Anführungszeichen, 4 Leerzeichen, forEach ohne Array.prototype.call) in CLAUDE.md; alle Dateien angleichen"
      test: "Browser-Durchlauf: Passkey-Fluss, Editor-Bild-Upload, Mailings-Empfängerzahl, Programm-Popup, Zwei-Faktor-Dialog, Dialoge – alle über die Basis; Konsolenfehler 0"
    - nr: 8
      fund: V-1
      titel: "Link-Lib: ein System für Einmal-Links"
      loesung:
        - "Neue lib link_lib.php: link_token(): string (ein Format: 32 Byte Base64url), link_erzeugen(string $art, int $zielId, string $zweck, int $gueltigS, array $daten = [], ?int $jetzt = null): string, link_finden(string $art, string $token, ?string $zweck = null, ?int $jetzt = null): ?array, link_verbrauchen(int $id): bool, link_url(string $art, string $token): string, link_aufraeumen(?int $jetzt = null): int; eine Tabelle link (art, ziel_id, zweck, token_hash, daten JSON, gueltig_bis, erstellt_am) per Migration, Altdaten aus konto_link, anmeldung_link, newsletter_link übernommen (Hashes bleiben gültig, alte Tabellen danach weg)"
        - "konto_link_*, tk_link, anm_link_*, nl_link_* werden dünne Aufrufe; die Regeln je Art (Alt-Links löschen: alle / je Zweck / keine; Gültigkeit) stehen in einer Tabelle LINK_ARTEN in link_lib; Gültigkeiten als Konstanten in Sekunden (R-11 Ausnahme, E-64 (3))"
        - "Bestehende Link-URLs in verschickten Mails bleiben gültig (gleiche Pfade /einrichten, /konto/link, /link, /newsletter/…; Token-Formate beider Generationen werden beim Finden akzeptiert, bis die alten abgelaufen sind)"
      test: "lauf.php: alle bestehenden Link-Tests grün; neu: alter Hex-Token aus Migration wird gefunden und verbraucht; Zweck-Trennung (Team-Link nicht über /konto/link); Aufräumen löscht nur abgelaufene; Rate und Einmalverbrauch unverändert"
    - nr: 9
      fund: "V-8, S-11"
      titel: "Protokoll mit Objektbezug"
      loesung:
        - "Migration: Spalten objekt_art (anmeldung, konto, platz, rundmail, veranstaltung, programmpunkt, dozent, liste, host, sicherung, …) und objekt_id in audit; audit_schreiben(string $art, string $text, ?int $durch = null, array $bezug = []) mit $bezug = ['anmeldung' => 12] (mehrere Bezüge → mehrere Zeilen sind nicht nötig: ein Hauptbezug, weitere im Text); audit_text(string $objekt, int $id, string $was) für die einheitliche Formulierung „Anmeldung 12: storniert“"
        - "Alle 92 Aufrufe durchgehen: Bezug setzen, Texte nach dem Muster, keine Namen oder Adressen im Text (R-02); Aufrufe aus Seiten in die Libs ziehen"
        - "team_personen „letzte Änderung“ und team_protokoll-Filter über objekt_art/objekt_id statt LIKE; Altdaten: Migration füllt die Spalten per Regex aus dem Text, soweit erkennbar"
      test: "lauf.php: Eintrag mit Bezug wird über objekt_id gefunden; Migration ordnet Alt-Text „Anmeldung 12 storniert“ zu; Grep-Test: audit_schreiben nur in server/lib"
    - nr: 10
      fund: "V-6, V-10, V-12, V-13"
      titel: "Lib-Aufteilung und Anfrage-Zustand"
      loesung:
        - "Umbenennen (git mv, eine Verschiebung je Commit): anmeldung_lib → login_lib (Team-Login, halbe Anmeldung, team_tor), buchung_lib → anmeldung_lib (anm_*); Sitzungsteile (anm_sitzung, anm_einloggen, anm_aktuell, anm_ausloggen, anm_aus_keks, tk_aktuell …) → sitzung_lib bzw. login_lib mit einer Funktion ich(): array{team: ?array, konto: ?array, anmeldung: ?array} mit Cache je Anfrage (ersetzt die fünf „Wer bin ich“-Funktionen in seite_kopf)"
        - "Umziehen: efn_* → format_lib; csv_text, export_erzeugen, export_termin_info → export_lib; zweitfaktor_da, mailcode_*, zweitfaktor_bestaetigen → zweitfaktor_lib (totp_lib nur TOTP); bild_*, text_bild_*, foto_* → neue bild_lib mit bild_upload_lesen($upload, $maxBytes, $was), bild_verkleinern($daten, $kante, $quadrat), bild_senden($pfad): never, datei_senden($inhalt, $typ, ?$name, bool $anhang): never (V-12, die drei Pipelines und vier Header-Blöcke darauf); zertifikat_*, unterschrift_*, code128_* → zertifikat_lib; team_link_weitergeben und codes_seite aus Seiten in Libs"
        - "Ein HTML-Bereiniger (V-13): html_bereinigen(string $html, string $profil) mit Profilen inline, block, mail in inhalt_lib; rm_html_bereinigen ruft das Profil mail"
        - "kontext_lib: ctx(string $k, mixed $wert = null): mixed und ctx_leeren(); alle $GLOBALS['ws_*'] und $GLOBALS['programm_nachgerueckt'] darüber (Rückgabe statt Global, wo ein Ausgabeparameter missbraucht wird); statische Caches bleiben, bekommen aber eine Leer-Funktion für Tests"
        - "Präfix-Tabelle aus Unterpunkt 1 ist danach erfüllt; bootstrap.php lädt die neuen Namen; betrieb.md Abschnitt Aufbau aktualisiert"
      test: "lauf.php und http_tests.php grün nach jeder Verschiebung; Grep-Test „jede Funktion anm_* liegt in anmeldung_lib, tk_* in tnkonto_lib, …“ (Präfix-Tabelle maschinell geprüft); drei Upload-Pfade mit demselben Testbild (JPG, PNG, zu groß, kein Bild)"
    - nr: 11
      fund: "V-50 bis V-53"
      titel: "Tests auf dem Beispieldatensatz, Prüfwerkzeuge entdoppeln, Doku-Struktur"
      loesung:
        - "lauf.php je Lib in Funktionen (test_anmeldung(), test_konten(), …) mit gemeinsamem Aufbau: Datenbank leeren, beispieldaten_laden(), dann die Prüfungen; eigene Fixtures nur noch für Sonderfälle mit Begründung im Test; beispieldaten.php ergänzen, wo Tests heute selbst anlegen (27 Stellen); http_tests.php dieselbe Basis"
        - "TOTP/Base32 einmal: tools/tests/totp_code.php (CLI, nutzt totp_lib), http_tests.php und durchlauf.js rufen es; tools/tests/seiten.php liefert die Seitenliste aus ROUTEN für http_tests und durchlauf.js; durchlauf.js: einloggenAls(page, rolle) statt drei handgeschriebener Logins"
        - "Doku: pruefprotokoll.md mit einer Tabelle je AP in AP-Reihenfolge und einem Abschnitt „Noch zu prüfen“ je AP (Ebenen bereinigt); betrieb.md neu nummeriert (keine 9a/16a); CHANGELOG nur die Abschnitte Neu, Geändert, Behoben, Entfernt, Doku; E-18 nennt die Zielnamen der Bausteine"
      test: "lauf.php und http_tests.php grün mit derselben Anzahl Prüfungen wie vorher (±Neue); Laufzeit im Prüfprotokoll; Grep-Test: kein anm_anlegen/konto_anlegen/team_anlegen außerhalb von beispieldaten.php und begründeten Stellen"
    - nr: 12
      titel: "Abschluss"
      loesung:
        - "Version (zweite Stelle), CHANGELOG (Geändert: Vereinheitlichung mit den V-Nummern; Entfernt: alte Tabellen konto_link/anmeldung_link/newsletter_link, Klassen, Dateien), betrieb.md (Aufbau, Gestaltung mit Komponentenblatt, Tests), CLAUDE.md (Konventionen, Komponentenblatt, JS-Stil), Prüfprotokoll T-297 bis T-308, Konzept AP-17 status/ergebnis/probleme; Review-Dokument: je V-Punkt „erledigt in AP-17“ oder begründet offen"
        - "Browser-Durchlauf Stufe 3 (alle gemeinsamen Teile betroffen); Bildschirmfotos aller Seiten angesehen"
      test: "php tools/tests/lauf.php und node tools/browser/durchlauf.js ohne Fehler; Zahlen in PR und Prüfprotokoll; Zählungen aus dem Review (Tabelle „Zahlen“) nachgemessen und gegenübergestellt"
  nicht_enthalten:
    - "V-4 (Zweitfaktor-Helfer): in AP-16 erledigt"
    - "V-40 Mockup-Anbindung: entfällt durch E-64 (1), Mockups sind Archiv (Unterpunkt 6)"
    - "O-47 (Aussperren je Adresse): eigene Entscheidung, nicht Teil der Vereinheitlichung"
  status: "umgesetzt 2026-11-01 (Teil 1 mit Unterpunkt 1 bis 6 gemergt, Teil 2 mit Unterpunkt 7 bis 12 im zweiten PR); Staging offen"
  fortschritt:
    - {nr: 1, stand: "erledigt", notiz: "Abschnitt 5a (K-a bis K-h, Präfix-Tabelle); tools/tests/konventionen.php in lauf.php (Typografie K-g ohne Funde; Wortliste K-f mit 5 Ausnahmen für Unterpunkt 4); CLAUDE.md verweist"}
    - {nr: 2, stand: "erledigt", notiz: "db_zeit/db_ts/db_tag/db_zahl/db_gibt_es (Libs umgestellt, gmdate außerhalb db_lib 4×, Grep-Test ≤ 5); format_lib: datum_zeit_text(uhr:), dauer_text, bytes_text (ersetzt betrieb_groesse_text), person_name (18 Stellen), hm/minuten/hm_aus_minuten aus programm_lib; rate_text/rate_warten_text (8 Stellen); anm_nummer; konto_profil_setzen/anm_profil_setzen (vier Spaltenlisten); feste Zahlen in Texten über Konstanten; 15 Unit-Tests"}
    - {nr: 3, stand: "erledigt", notiz: "server/lib/formular_lib.php: feld (alle Typen, aria-describedby auf Hilfe und Fehler), wert, profil_felder_html, attr_html, versteckt_html, aktion_knopf, bestaetigung_html (auch im umgebenden Formular), kachel, chip mit VA/PLATZ/RM/ANM_STATUS_CHIP und BETRIEB_AMPEL_CHIP, filter_chips, filter_leiste, leer_hinweis, seiten_kopfzeile, ist_post, aktion, post_text/post_zahl/post_haken, fertig, fertig_oder_fehler; html_lib: meldung_html für Text/Flash/Liste, NICHT_GESPEICHERT_TEXT, seite_kopf-Option meldung, seite_ende; 23 Tests in tools/tests/formular_helfer.php (eigener Prozess wegen Sitzung)"}
    - {nr: 4, stand: "erledigt", notiz: "Alle Seiten auf die Helfer umgestellt (vier parallele Teilaufträge mit eigener Testdatenbank, je Bildvergleich gegen den Ausgangsstand); DB-Zugriffe aus Seiten in Libs (team_bestaetigt_seit, team_essen_zahlen, dozent_da, programm_punkt_von_termin, programm_typ, rm_bild_anhaengen, rm_empfaenger_archiv, audit_letzte_anmeldung, audit_suchen, anm_id_von_platz, va_bestaetigte_zahlen (eine Abfrage statt N+1), tk_eigene_anmeldung, konto_irgendeins_da, install_sperre_wiederherstellen, jetzt_text, jetzt_iso, va_anmeldung_vor_start); teil_workshopwahl/teil_programm als anm_workshopwahl_html/anm_wahl_aus_plaetzen/programm_html; Inline-SVG über icon() (key, lock, lock-open); Grep-Tests: kein db_ in Seiten, keine Feld-Closures, keine Einknopf-Formulare von Hand; Ausnahmeliste der Wortliste leer"}
    - {nr: 5, stand: "erledigt", notiz: "site.css nach 17 Abschnitten gegliedert (Inhaltsverzeichnis); Tokens (Scheine über color-mix, Backdrop, Papier, Lila-/Rot-Stufen, --h-knopf/--h-knopf-klein/--h-feld, Radien), keine rgba/Hex außerhalb :root; 15 tote Regeln entfernt, 9 doppelte zusammengeführt; Umbruchpunkte 760/1000 (E-69 (6)); Etikett-Gruppe (.etikett, .etikett-mono); .menue-karte; details-Reset in einer Regel (details.schlicht); .karten-immer; .knopf.klein statt .klein-knopf; .gefahr-kasten; .seitenkopf; .chip.rolle/.chip.rolle-leise; Meldungstöne an einer Stelle; Grep-Test CSS-Klassen ↔ Markup (Ausnahmen: drei dynamische, vier JS/Test-Haken); Zählung: 878 Zeilen, 705 Regeln, 357 Klassen (vorher 877/768/366)"}
    - {nr: 6, stand: "erledigt", notiz: "Betrieb → Komponenten (/team/komponenten, nur BetreiberInnen): 11 Abschnitte mit Beispiel und Aufruf; Beispielformulare ändern nichts; Browser-Durchlauf fotografiert die Seite; http_tests: Admin 403, Betreiber alle Abschnitte, POST ohne Wirkung; docs/mockups/README.md (Archiv); CLAUDE.md nennt das Komponentenblatt als Vorlage"}
    - {nr: 7, stand: "erledigt", notiz: "assets/basis.js (aus dialog.js und kopf.js, zuerst geladen) mit window.ws: csrf (aus <meta name=\"csrf\">, nur mit Sitzung), post/get mit einheitlicher Antwort {ok, fehler, …}, melden, dialog (einheitlicher Dialog), oeffnen (Programm-Popups), minuten/hm, b64u/bytes; passkey.js, zweitfaktor.js, mailings.js, editor.js, programm.js, programm-team.js darauf; readyState-Boilerplate weg; ein Codestil (doppelte Anführungszeichen, 4 Leerzeichen, NodeList.forEach) in allen Dateien, Umformung mit acorn-Syntaxbaum vorher/nachher geprüft"}
    - {nr: 8, stand: "erledigt", notiz: "server/lib/link_lib.php (link_token, link_erzeugen, link_finden, link_sperren, link_verbrauchen, link_loeschen, link_url, link_aufraeumen, LINK_ARTEN); Migration 20: Tabelle link, Altdaten aus konto_link, anmeldung_link, newsletter_link mit ihren Hashes übernommen, alte Tabellen gelöscht (E-69 (7)); konto_link_*, tk_link, anm_link_*, nl_link_* sind dünne Aufrufe; Gültigkeiten in Sekunden (ANM_LINK_GUELTIG_S, NL_BESTAETIGEN_S, NL_VERWALTEN_S); Pfade unverändert; 12 neue Tests"}
    - {nr: 9, stand: "erledigt", notiz: "Migration 21: audit.objekt_art, audit.objekt_id mit Index; Altdaten per Regex zugeordnet (Hauptbezug je Art, eigene Konto-Einträge über konto_id); audit_schreiben($art, $text, $durch, $bezug, vaId:), audit_text() für „Anmeldung 12: storniert“, AUDIT_OBJEKTE; alle Aufrufe mit Bezug und nach dem Muster, Passkey-Bezeichnungen nicht mehr im Text (R-02); Aufrufe aus neun Seiten in Libs (pk_login_protokollieren, host_anlegen mit $durch, mail_absender_setzen, mail_testen mit $durch, sicherung_herunterladen_protokollieren, team_link_senden, export_protokollieren, konto_notzugang, inhalt_protokollieren); Personen „Letzte Änderung“ über audit_letzter(), Protokoll-Filter ?o=anmeldung-12; Grep-Test: kein audit_schreiben in Seiten; 8 neue Tests"}
    - {nr: 10, stand: "erledigt", notiz: "anmeldung_lib → login_lib, buchung_lib → anmeldung_lib (je ein Commit, git mv); neue Libs zweitfaktor_lib (aus totp_lib), zertifikat_lib (aus teilnahme_lib), bild_lib (Fotos, Bilder, bild_upload_lesen, bild_verkleinern, bild_schreiben, bild_senden, datei_senden; drei Upload-Wege und sechs Auslieferungen darauf), kontext_lib (ctx, ctx_setzen, ctx_da, ctx_weg, ctx_leeren; alle $GLOBALS['ws_*'] und programm_nachgerueckt als Rückgabeparameter); efn_* → format_lib, csv_text/export_erzeugen/export_termin_info → export_lib, va_absender_name → veranstaltung_lib, team_link_weitergeben/zweitfaktor_codes_seite aus Seiten in Libs, anm_adresse_aendern_erlaubt; ich() mit Cache je Anfrage in seite_kopf; DB-abhängige Caches im Kontext; Sitzungsschlüssel als SITZUNG_SCHLUESSEL_*; html_bereinigen() mit Profilen inline, block, mail; Präfix-Tabelle maschinell geprüft (beide Richtungen); 12 neue Tests"}
    - {nr: 11, stand: "erledigt", notiz: "DB-Tests in 19 Bereichen tools/tests/lauf/NN_name.php (je test_name()), jeder beginnt mit test_frisch() aus tools/tests/basis.php (leere DB, Migrationen, Installation mit BetreiberIn und Admin, beispieldaten_laden(); ca. 2 s); Migrationstest vom alten Stand bleibt eigener Bereich; Auswahl WS_TESTS; HTTP-Teil: Installer auf leerer DB, dann 17 Bereiche mit http_frisch() (WS_HTTP); neue Fabriken im Beispieldatensatz (warteliste_voll, nur_konto, angemeldete, fristen, team_anmeldung, konto_abend, entwurf, cme_nachweis, ada_abend, newsletter_mailing, sicherung, betreiberin_passkey), beispieldaten_laden() unverändert; Prüfungen durchgesehen: Testaufbau-Prüfungen und Platzhalter entfernt, viele geschärft (genaue Werte, ||-Schlupflöcher, Zähler relativ); Grep-Test KONV_TEST_ANLEGEN_ERLAUBT (eigenes Anlegen nur mit Grund, http_tests.php ohne); test_pdf_text, test_link_aus_mail, test_termin, test_workshop, test_mail_an; TOTP über tools/tests/totp_code.php, Seitenliste aus server/routen.php (tools/tests/seiten.php), einloggenAls und Abdeckung im Browser-Durchlauf; Doku: Prüfprotokoll je AP, betrieb.md 1 bis 20, CHANGELOG mit fünf Abschnitten, E-18 mit Ziel-Dateien"}
    - {nr: 12, stand: "erledigt", notiz: "Version zweite Stelle, CHANGELOG, betrieb.md (Aufbau, Tests), CLAUDE.md (JS-Stil, ctx, Tests), Prüfprotokoll T-303 bis T-308, Review-Dokument mit Zahlen nachher; Klassen-Test korrigiert und um veraltete Ausnahmen ergänzt; lauf.php 1047 ok; Browser-Durchlauf Stufe 3 8570 ok in 3 Engines × 4 Breiten, Fotos angesehen; Serverordner aus der Doku und FTP-Ziele als Repository-Variablen (R-10, Admin 2026-11-01)"}
  ergebnis: "Alle zwölf Unterpunkte umgesetzt, in zwei PRs (E-69 (5)). Konventionen stehen in Abschnitt 5a und werden per Grep-Test geprüft (Typografie, Wortliste, Präfixe, keine db_* und kein audit_schreiben in Seiten, CSS-Klassen in beide Richtungen, eigenes Anlegen in Tests). Seiten bauen sich aus formular_lib; site.css ist ein System mit Tokens und zwei Umbruchpunkten, das Komponentenblatt ist die Vorlage; eine JS-Basis, eine Link-Tabelle, Protokoll mit Objektbezug, Libs nach Präfix, Anfrage-Zustand über ctx(). Tests laufen je Bereich auf frischem Stand mit dem Beispieldatensatz. Gegenüber dem Review: Libs 36 → 42 Dateien (Aufteilung), Seiten 5 298 → 5 094 Zeilen, Link-Systeme 4 → 1, gmdate in Libs 49 → 8, audit_schreiben in Seiten 11 → 0, $GLOBALS-Schlüssel 11 → 0, <form in Seiten 102 → 52, Bestätigungs-details von Hand 28 → 2 (30 über bestaetigung_html), rgba/Hex außerhalb :root 38 → 0, Umbruchpunkte 7 → 2, fetch-Aufrufe 3 → 2 (beide in basis.js), pruefe-Aufrufe im Code lauf/http 421/388 → 562/442 (1 047 ausgeführte Prüfungen). Kein Verhalten geändert außer den gewollten Punkten im CHANGELOG 0.27.0 und den Protokolltexten"
  probleme:
    - {problem: "Die erste Auslieferung nach dem Merge von Teil 2 brach im Prüf-Workflow ab: apt-get install poppler-utils bekam 404, weil der Paketindex des Runner-Images veraltet war; der neue Schritt ließ sich lokal nicht prüfen und der PR wurde gemergt, bevor seine Prüfung durchlief", loesung: "apt-get update vor der Installation (eigene Nachbesserung); nichts übertragen, Staging blieb auf dem Stand von Teil 1. Lehre: Workflow-Änderungen erst nach grüner Prüfung im PR als erledigt melden"}
    - {problem: "Die Tests bauten aufeinander auf (jeder Abschnitt nutzte den Zustand der vorigen) und legten Daten selbst an", loesung: "erst mechanisch in Bereichsdateien zerlegt, dann je Bereich auf test_frisch() umgestellt (vier parallele Teilaufträge für die DB-Bereiche, einer für den HTTP-Teil, je eigene Testdatenbank); fehlende Daten als Fabrik-Funktionen im Beispieldatensatz, beispieldaten_laden() unverändert, damit der Browser-Durchlauf gleich bleibt"}
    - {problem: "Beim Durchsehen fielen Prüfungen auf, die nichts bewiesen: Testaufbau statt Verhalten, ||-Bedingungen, die immer wahr waren, >= 1 auf Daten, die schon da waren, eine „ohne Pfad“-Prüfung, die nie anschlagen konnte (json_encode maskiert /), ein Zufallszweig, Platzhalter hinter function_exists, Kürzel-Abfragen, die nur über die ID-Reihenfolge stimmten", loesung: "geschärft oder entfernt (Beispiele im CHANGELOG 0.28.0 unter Behoben); kein App-Fehler gefunden"}
    - {problem: "Der Klassen-Test aus Unterpunkt 5 erkannte class=\"…\" nicht: ein Escape-Fehler im Muster machte aus dem optionalen Backslash ein wörtliches Fragezeichen; geprüft wurden nur 30 statt 329 Klassen", loesung: "Muster korrigiert, alle Klassen haben eine Regel; zusätzlich prüft ein Test, dass die Ausnahmelisten keine veralteten Einträge haben"}
    - {problem: "PDF-Prüfungen (Exporte, Zertifikat, Unterschriftenliste) liefen nur, wenn pdftotext installiert war, sonst still nicht", loesung: "test_pdf_text() meldet ein fehlendes pdftotext als Fehler; der Prüf-Workflow installiert poppler-utils"}
    - {problem: "Ein frischer Stand je Bereich verlängert den Lauf (HTTP-Teil 45 s → 101 s, gesamt etwa 2,5 Minuten)", loesung: "hingenommen: Unabhängige Bereiche sind wichtiger; einzelne Bereiche laufen mit WS_TESTS/WS_HTTP. Möglich später: test_frisch() ohne neue Installation (nur Daten leeren)"}
    - {problem: "betrieb.md, Konzept, CHANGELOG und Prüfprotokoll nannten die Serverordner, der Auslieferungs-Workflow die FTP-Pfade (R-10)", loesung: "Admin 2026-11-01: in der Doku Platzhalter <Zielordner Staging>/<Zielordner Produktion>; im Workflow Repository-Variablen FTP_ZIEL_STAGING und FTP_ZIEL_PRODUKTION (vom Admin angelegt); die git-Historie enthält die alten Angaben weiter"}
    - {problem: "Auf einem Handy-Foto des Browser-Durchlaufs stehen Kopfleiste und „Menü“-Knopf zugleich", loesung: "Aufnahme während der Animation nach einem Scroll; die ausdrückliche Prüfung „Leiste weg, Menü-Knopf da“ ist in allen Engines grün"}
    - {problem: "Konzept nannte für konto_profil_setzen/anm_profil_setzen einen Parameter ?int $durch; das Protokoll schreibt aber der Aufrufer", loesung: "ohne $durch (ein ungenutzter Parameter wäre irreführend); Adresse nur ausdrücklich über $email, weil Anmeldungs-Datensätze immer 'email' tragen – sonst hätte das Verknüpfen eines Kontos dessen Adresse überschrieben"}
    - {problem: "Sperr-Meldungen in vier Fassungen (V-48)", loesung: "rate_text() aus der Sperrdauer des Topfs; drei Stellen hatten nur „Bitte warte 15 Minuten.“, jetzt überall „… und versuche es dann noch einmal.“ (kleine Textänderung)"}
    - {problem: "Grep-Test „gmdate in Libs ≤ 5“ zählte die Helfer selbst mit", loesung: "gezählt wird außerhalb von db_lib; übrig sind Dateinamen und Zeitstempel in Dateien"}
    - {problem: "csrf_feld() braucht eine Sitzung, die in lauf.php nach der ersten Ausgabe nicht mehr startet", loesung: "Helfer-Tests in tools/tests/formular_helfer.php, lauf.php ruft sie als eigenen Prozess"}
    - {problem: "kachel() mit ?string $link reicht nicht (ein Link braucht einen Text)", loesung: "Link als [href, text]; zusätzlich fertig_oder_fehler() für das Muster flash_setzen($f === null ? 'ok' : 'fehler', …)"}
    - {problem: "Unterpunkt 4 ist zu groß für einen Durchgang", loesung: "vier parallele Teilaufträge mit getrennten Seiten, eigener Testdatenbank und Bildvergleich gegen den Ausgangsstand; Libs änderte nur der Koordinator"}
    - {problem: "feld() setzte readonly vor value; die HTTP-Tests erwarten value=\"…\" readonly; zwei Teilaufträge bauten Notbehelfe", loesung: "feld() setzt value vor den übrigen Attributen, Notbehelfe entfernt; data-fuer am Rahmen über neue Option rahmen_attr"}
    - {problem: ".form-kopf und .seitenkopf waren im CSS nicht ganz gleich (.form-kopf .text hatte 10 px Abstand)", loesung: ".seitenkopf .text ergänzt (vorher nutzte keine seitenkopf-Seite .text im Kopf)"}
    - {problem: "RM_STATUS_CHIP hatte den Schlüssel 'sendet', der Status heißt 'versand'", loesung: "korrigiert"}
    - {problem: "Einige Stellen passen in keinen Helfer: Auswahl mit optgroup oder gesperrten Optionen, Textfelder mit Editor (editor_attribute liefert Text), Dialog mit Formularklasse „formular“, Menüknöpfe mit role/disabled, Formular mit zwei Knöpfen, Fehlerzeilen ohne Feld, Honigtopf, One-Click-Abmeldung ohne Sitzung (RFC 8058), JSON-Endpunkte (csrf_ok mit JSON-403)", loesung: "bleiben von Hand; Helfer kommen bei Bedarf mit den nächsten Seiten (Einstellungen, Startseite, Newsletter)"}
    - {problem: "Umsortieren der site.css nach Komponenten ändert die Reihenfolge von Regeln gleicher Spezifität", loesung: "Regelmenge vorher/nachher maschinell verglichen (705 gleich), Paare mit getauschter Reihenfolge und gleichen Eigenschaften gesucht; drei echte Fälle korrigiert (Gefahrenzone nach .detail .unterkopf, :where(.popup-innen) > * für die Abstände im Programm-Popup, Sticker im Status-Band nach .sticker.hinweis); Bildvergleich Chromium in vier Breiten"}
    - {problem: "Rollen-Etikett als Chip und der neue Menüpunkt „Komponenten“ ändern Höhen (Mein Konto 8 px, Betriebsseiten auf Handy/Tablet 42 px durch den Umbruch der Unterzeile)", loesung: "gewollt (V-35, Unterpunkt 6), im CHANGELOG unter „Geändert (sichtbar)“"}
    - {problem: "Der Browser-Durchlauf auf dem Ausgangsstand brach am Ende in WebKit/breiter Desktop mit „WebKit encountered an internal error“ ab", loesung: "Sandbox-Schwäche; der Lauf nach Unterpunkt 4 lief in allen Engines und Breiten durch (8351 ok, 0 Fehler)"}
    - {problem: "Programm-Popups und das Link-Feld im Editor sollten laut Plan ws.dialog nutzen; beide haben aber ein eigenes Aussehen bzw. einen eigenen Ablauf (Popup mit Inhalt der Seite, Eingabefeld im Editor)", loesung: "nicht in den Bestätigungsdialog umgebaut (Grundsatz (4)); die Popups nutzen ws.oeffnen (gemeinsame Öffnen-/Schließen-Logik), das Link-Feld bleibt im Editor"}
    - {problem: "Ein CSS-Commit nahm versehentlich die vorgemerkte Löschung von dialog.js und kopf.js mit; der erste volle Browser-Lauf vor dem Zwischen-PR lief deshalb ohne diese Skripte", loesung: "Commit vor dem Push korrigiert, Lauf verworfen; die Löschung steht als eigener Commit in Teil 2"}
    - {problem: "Eine Tabelle link mit ziel_id verliert die Fremdschlüssel (Links blieben nach dem Löschen eines Kontos, einer Anmeldung oder Person stehen)", loesung: "je Art eine eigene Spalte mit Fremdschlüssel und ON DELETE CASCADE (konto_id, anmeldung_id, person_id) statt ziel_id; link_finden liefert ziel_id trotzdem"}
    - {problem: "Teilnehmenden- und Team-Links teilen sich die Art konto und den Zweck passwort", loesung: "Trennung wie bisher über die Rolle des Kontos (/einrichten nur Team, /konto/link nur teilnehmend); Test: Team-Token über /konto/link abgewiesen und nicht verbraucht"}
    - {problem: "audit_schreiben hatte schon einen vierten Parameter (Veranstaltung)", loesung: "neue Signatur ($art, $text, $durch, $bezug, $vaId); die sieben Aufrufe mit Veranstaltung nutzen das benannte Argument vaId:"}
    - {problem: "Protokolltexte ändern sich durch das einheitliche Muster; ältere Einträge behalten ihren alten Text", loesung: "gewollt (V-8); Altdaten bekommen den Bezug per Migration, der Filter arbeitet über den Bezug, nicht über den Text"}
    - {problem: "Die zwei HTML-Bereiniger (Editor, Mailings) unterscheiden sich in Einzelheiten (leere Absätze mit <br>, leere Listen, erlaubte Bilder), und der Mailing-Durchlauf erzeugt zugleich Text- und HTML-Mail", loesung: "html_bereinigen($html, $profil) ist der eine Einstieg (inline, block, mail); dahinter bleiben beide Durchläufe, damit gespeichertes HTML gleich bleibt. Ein gemeinsamer Durchlauf wäre eine sichtbare Änderung an Mailings – offen, falls gewünscht"}
    - {problem: "Die drei Bild-Pipelines verkleinern verschieden (längste Kante, quadratisch, nur Breite mit Transparenz)", loesung: "bild_verkleinern() mit Optionen (quadrat, nur_breite, transparent, typen); Rundung der Höhe wie vorher je Fall, Test mit demselben Bild für alle drei"}
    - {problem: "Ein Cache, der nach Ein- oder Ausloggen in derselben Anfrage veraltet wäre (ich(), anmeldung_konto())", loesung: "im Kontext gespeichert; tk_einloggen/tk_ausloggen, anmeldung_voll/anmeldung_beenden, anm_einloggen/anm_ausloggen vergessen ihn"}

- id: AP-16
  titel: "Review-Behebung 2: restliche Bugs und kleine Sicherheitspunkte (Review AP-R2)"
  ziel: "Alle übrigen bestätigten Funde des Reviews beheben, die kein eigenes Paket brauchen; jeder Fund zuerst mit Test belegt (rot), dann behoben (grün)"
  quelle: "docs/review-2026-10-31.md (B-4, B-6, B-7, B-8, B-10, B-12, B-14, S-3, S-4, S-5, S-6, S-9, S-11, S-12; dazu V-4 als Helfer); Entscheidungen E-63"
  abhaengig_von: [AP-14]
  nicht_enthalten:
    - "S-7 (Aussperren eines Kontos durch 5 falsche Passwörter): Zielkonflikt, Entscheidung O-47"
    - "S-8 (Cron-Token in der URL): durch E-64 (2) und AP-15 erledigt"
    - "S-10 (Open Redirect in der .htaccess vor der Host-Prüfung): bleibt; wirkt nur bei Klartext-HTTP mit gefälschtem Host, HSTS ist gesetzt; ein fester Hostname in der .htaccess ginge wegen mehrerer Hosts (E-27) nicht"
  reihenfolge: "Unterpunkte 1 bis 9 nacheinander; ein PR"
  umfang:
    - nr: 1
      fund: B-4
      titel: "Sitzungseintrag der Anmeldung an die Veranstaltung binden"
      loesung:
        - "$_SESSION['anm'] bekommt 'va' (Veranstaltungs-ID); anm_aktuell() verwirft den Eintrag, wenn 'va' nicht zu va_id() passt, und leitet dann neu ab; die automatische Ableitung aus Konto oder Team-Adresse läuft nur, wenn va_id() === va_aktuell_id() (öffentliche Seiten der aktuellen Veranstaltung), nie auf Team-Seiten oder Archivseiten /<kürzel>"
        - "anm_einloggen() (Einmal-Link) setzt 'va' aus der Anmeldung; Archivseiten zeigen eine fremde Anmeldung nur über tk_veranstaltungen (Konto), nicht über die Sitzung"
      test: "lauf.php: Konto mit Anmeldung in VA 1 (abgeschlossen) und ohne in VA 2 (aktuell): im Kontext VA 2 liefert anm_aktuell() null; Eintrag mit va=1 im Kontext 2 wird verworfen; http_tests: Team-Mitglied wechselt im Team-Bereich auf die alte VA, öffnet /deine-anmeldung → zeigt die aktuelle VA"
    - nr: 2
      fund: B-6
      titel: "Newsletter speichern lässt ausgeblendete Listen unberührt"
      loesung:
        - "nl_listen_setzen(): $weg nur aus den sichtbaren Listen (nl_listen(true)) bilden; Abos ausgeblendeter Listen bleiben"
        - "konto.php Aktion newsletter: ein leeres $ids meldet nur von sichtbaren Listen ab (nl_listen_setzen mit []), nicht nl_abmelden() für alle; newsletter_verwalten.php dieselbe Funktion"
      test: "lauf.php: Person mit Abo auf sichtbarer Liste A und ausgeblendeter Liste B speichert nur A → B bleibt; speichert nichts → A weg, B bleibt"
    - nr: 3
      fund: "B-7, S-4, V-4"
      titel: "Bestätigung des zweiten Faktors als ein Helfer, für alle Faktoren und mit Ratenschutz"
      loesung:
        - "totp_lib: zweitfaktor_bestaetigen(int $kontoId, string $code): ?string prüft TOTP, Mail-Code (wenn gerade einer gilt) und Wiederherstellungscode, mit Ratenschutz Topf zweitfaktor je Konto und den bisherigen Fehltexten aus einer Stelle (rate_text); bei Erfolg $_SESSION['zf_bestaetigt'] = ['konto' => id, 'bis' => jetzt + 300]"
        - "zweitfaktor_bestaetigt(int $kontoId): bool liest das Sitzungsfeld (einmal gültig, wird beim Lesen gelöscht); die Seiten team_daten (Sicherung, Wiederherstellen), team_personen (Rolle vergeben), team_konten (Rolle, Zurücksetzen, Sperren) und konto_zweitfaktor nutzen nur noch diese beiden Funktionen"
        - "Auf diesen Seiten gibt es neben dem Code-Feld „Code per E-Mail schicken“ (POST, mailcode_senden, höchstens einer je Minute je Konto) und, wenn Passkeys vorhanden, „Mit Passkey bestätigen“: neue Aktion bestaetigen in passkey.php (Challenge an das Konto gebunden), die bei Erfolg dasselbe Sitzungsfeld setzt und die Seite neu lädt; die Texte sagen „Code aus der App, aus der Mail oder ein Wiederherstellungscode“"
        - "konto.php Passwort ändern und Konto löschen: Passwortprüfung mit Ratenschutz Topf login je Konto (wie konto_zweitfaktor) über einen Helfer passwort_bestaetigen(array $k, string $pw): ?string in anmeldung_lib"
        - "Doku betrieb.md: „Code aus der App“ durch „zweiter Faktor“ ersetzen"
      test: "lauf.php: Konto nur mit Mail-Code: zweitfaktor_bestaetigen mit gültigem Mail-Code → null, Feld gesetzt; 5 falsche Codes → gesperrt; Konto nur mit Passkey: Aktion bestaetigen setzt das Feld; Passwort ändern mit 5 falschen alten Passwörtern → gesperrt; http_tests: Sicherung anlegen mit Mail-Code"
    - nr: 4
      fund: "S-3 (B-11 ist schon in 0.21.4 behoben)"
      titel: "Team-Mitglieder bekommen nur eigene, bestätigte Anmeldungen"
      loesung:
        - "anm_aktuell(): für Team-Konten nur die verknüpfte Anmeldung (konto_id) oder eine bestätigte mit gleicher Adresse übernehmen; unbestätigte Anmeldungen mit der Team-Adresse werden nicht übernommen und auf „Meine Anmeldung“ nicht als eigene gezeigt"
      test: "lauf.php: unbestätigte Anmeldung mit Team-Adresse → anm_aktuell() null für das Team-Konto; bestätigte → übernommen"
    - nr: 5
      fund: "B-8, B-12, B-14, S-11"
      titel: "Kleine Korrekturen in Programm, Mailings, Konto, Protokoll"
      loesung:
        - "B-8 foto_aufraeumen(): als genutzt gelten dozent.foto und die Fotos aller veröffentlichten Stände (programm_stand aller Veranstaltungen, inkl. termine[].dozenten)"
        - "B-12 rm_abbrechen(): die Empfänger der gelöschten mail_ausgang-Einträge aus rundmail_empfaenger entfernen, empfaenger_zahl danach aus der Tabelle zählen"
        - "B-14 tk_profil_setzen() gibt Fehler ohne Feldbezug unter dem Schlüssel '_' zurück; konto.php zeigt solche Fehler als Meldung; rm_speichern() prüft rm_laden() auf null (Fehlertext statt Warnung)"
        - "S-11 tn_setzen(): Protokolltext ohne Namen („Anmeldung N: anwesend gesetzt“), wie die übrigen Einträge (R-02)"
      test: "lauf.php: Foto in abgeschlossener VA bleibt nach foto_aufraeumen(); Abbrechen eines Mailings mit 3 offenen von 5 → Empfängerliste 2; tk_profil_setzen auf gelöschte Anmeldung → Fehler sichtbar; Protokolltext ohne Namen"
    - nr: 6
      fund: B-10
      titel: "Kein Rückfall auf Veranstaltung 1"
      loesung:
        - "va_id() ohne Kontext und ohne aktuelle Veranstaltung wirft keine Zahl mehr, sondern die öffentlichen Seiten zeigen „Derzeit keine Veranstaltung“ (Startseite: Eckdaten und Anmeldung ausgeblendet; /anmelden und /deine-anmeldung mit Hinweis); anm_zeitraum() liefert dann 'geschlossen'"
        - "va_loeschen(): die letzte verbliebene Veranstaltung lässt sich nicht löschen (Fehlertext)"
      test: "lauf.php: alle Veranstaltungen abgeschlossen → Startseite 200 mit Hinweis, anm_anlegen() liefert Fehler; Löschen der letzten → Fehler"
    - nr: 7
      fund: "S-5, S-9"
      titel: "Mailing-Bilder nur für Berechtigte; Mail-Codes je Konto begrenzen"
      loesung:
        - "S-5 team_mailings_bild.php: Bild nur ausliefern, wenn es zu einem Mailing gehört, das rm_sichtbar() (aus AP-14 Unterpunkt 2) erlaubt, oder erstellt_von das eigene Konto ist; sonst 404"
        - "S-9 mailcode_senden(): höchstens ein Versand je Minute und 10 je Stunde je Konto, gezählt in der Tabelle rate_limit (Topf mailcode, Merkmal konto:id); einloggen.php und AP-16 Unterpunkt 3 nutzen nur diese Funktion, die Minuten-Sperre aus der Sitzung entfällt"
      test: "http_tests: Admin mit eingeschränkter VA ruft Bild eines Newsletter-Mailings → 404; lauf.php: 11 Mail-Codes in einer Stunde → der 11. wird nicht verschickt"
    - nr: 8
      fund: "S-6, S-12"
      titel: "Prüfungen für Proxy und Sitzungs-ID"
      loesung:
        - "S-6 betrieb_status() (AP-15) Zeile Umgebung: Warnung, wenn REMOTE_ADDR im privaten Bereich liegt (10/8, 172.16/12, 192.168/16, 127/8) oder X-Forwarded-For gesetzt ist, während https_ueber_proxy aus ist – Text: „Anfragen kommen über einen Proxy; der Ratenschutz zählt dann alle Besucher zusammen. Beim Hoster klären.“ Falls AP-15 noch nicht umgesetzt ist, steht die Prüfung in health.php"
        - "S-12 Test: Keks mit erfundener, gültig geformter Sitzungs-ID → nach sitzung_starten() hat die Sitzung eine andere ID (use_strict_mode wirkt); kein Codeumbau nötig, wenn der Test besteht; sonst session_id() nicht mehr von Hand setzen"
      test: "lauf.php: beide Prüfungen wie beschrieben; Staging: Status-Seite zeigt in Zeile Umgebung keine Proxy-Warnung (T-296 durch den Admin)"
    - nr: 9
      titel: "Abschluss"
      loesung:
        - "Version, CHANGELOG (Behoben mit den Nummern aus dem Review), betrieb.md (zweiter Faktor bei Bestätigungen, keine Veranstaltung), Prüfprotokoll T-288 bis T-296, Konzept AP-16 status/ergebnis/probleme; Review-Dokument Abschnitt 5: behoben am …"
        - "Beispieldatensatz: eine unbestätigte Anmeldung mit Team-Adresse und ein Konto mit Abo auf einer ausgeblendeten Liste ergänzen"
        - "Browser-Durchlauf R-12: Bestätigung mit Mail-Code und Passkey, Startseite ohne Veranstaltung"
      test: "php tools/tests/lauf.php und node tools/browser/durchlauf.js ohne Fehler; Zahlen in PR und Prüfprotokoll"
  status: "umgesetzt 2026-11-01, Abnahme auf Staging offen (T-296 Proxy durch den Admin)"
  ergebnis: "Alle Funde behoben, je Fund ein Test in lauf.php oder http_tests.php (T-288 bis T-295); gegen den Code vor AP-16 schlugen 37 Prüfungen fehl, jeder Fund mindestens einmal; S-12 bestand schon vorher (use_strict_mode wirkt, kein Umbau). Neue Helfer: anm_merken, anm_eigene_team, anm_ableiten_erlaubt (buchung_lib); zweitfaktor_bestaetigen, zweitfaktor_bestaetigt, zweitfaktor_merken, zweitfaktor_aus_formular, zweitfaktor_mailcode_aktion, zweitfaktor_feld_html (totp_lib); passwort_bestaetigen (anmeldung_lib); pk_bestaetigen_optionen, pk_bestaetigen (passkey_lib, Aktion bestaetigen in /passkey); rm_bild_sichtbar (rundmail_lib); tk_profil_fehler (tnkonto_lib); va_keine und VA_KEINE (veranstaltung_lib); betrieb_proxy_verdacht (betrieb_lib); Ratenschutz-Töpfe mailcode und mailcode_minute; assets/zweitfaktor.js. Der Mail-Code gilt beim Bestätigen, wann immer gerade einer gilt – auch für Konten ohne eingeschalteten Code per E-Mail (so im Konzept: „wenn gerade einer gilt“). Beispieldatensatz: beispieldaten_review2(). lauf.php 947 ok, 0 Fehler; Browser-Durchlauf Stufe 3 8468 ok, 0 Fehler (T-296)."
  probleme:
    - {problem: "B-4: „Eintrag mit anderer Veranstaltung verwerfen“ hätte den Einmal-Link aus der Zertifikat-Mail gebrochen – er öffnet absichtlich die Anmeldung einer vergangenen Veranstaltung auf „Meine Anmeldung“ (E-58)", loesung: "Der Sitzungseintrag merkt sich zusätzlich, ob er aus einem Einmal-Link stammt ('link'); verworfen werden nur abgeleitete Einträge (Konto, Team-Adresse) mit fremder Veranstaltung. Abgeleitet wird nur ohne gesetzten Kontext (öffentliche Seiten der aktuellen Veranstaltung) – Team- und Archivseiten setzen immer einen Kontext"}
    - {problem: "Konzept nannte konto_zweitfaktor unter den Seiten mit zweitfaktor_bestaetigen; dort bestätigt man aber mit dem Passwort (der zweite Faktor wird gerade geändert)", loesung: "konto_zweitfaktor nutzt passwort_bestaetigen wie Passwort ändern und Konto löschen; ebenso Passkey anlegen in /passkey"}
    - {problem: "„Code per E-Mail schicken“ als zweiter Absende-Knopf im Formular: die Eingabetaste im Code-Feld hätte ihn statt „Bestätigen“ ausgelöst, und dialog.js schiebt Absende-Knöpfe in die Knopfzeile des Dialogs", loesung: "Knopf ist type=button und schickt per fetch (JSON) an die Seite selbst (zweitfaktor_mailcode_aktion); ohne JavaScript verborgen, wie der Passkey-Knopf"}
    - {problem: "Konzept: nach Passkey-Bestätigung „die Seite neu laden“ – dann wären Eingaben im Dialog (z. B. gewählte Rolle) weg und das Code-Feld bliebe Pflicht", loesung: "Nach erfolgreicher Bestätigung schickt zweitfaktor.js das Formular ohne Code ab; die Bestätigung liegt 5 Minuten für eine Aktion in der Sitzung"}
    - {problem: "Team-Konten: Zurücksetzen und Sperren hatten bisher gar keine Bestätigung; das Konzept zählt sie zu den bestätigten Aktionen", loesung: "umgesetzt wie im Konzept: Zurücksetzen, Sperren und Entsperren verlangen den eigenen zweiten Faktor; bestehender http-Test „Konto gesperrt“ bestätigt jetzt mit einem Mail-Code"}
    - {problem: "S-6: lokaler Server, lauf.php und Browser-Durchlauf laufen über 127.0.0.1 – die Zeile Umgebung wäre dort immer gelb", loesung: "127/8 (und ::1) zählt in der Umgebung „entwicklung“ nicht; auf Staging und Produktion schon"}
    - {problem: "B-10: va_id() muss int bleiben (über 300 Aufrufe)", loesung: "ohne aktuelle Veranstaltung VA_KEINE = 0 (keine Zeile hat id 0), va_keine() für die Seiten; vor Migration 15 weiter 1. va_anlegen ohne Vorlage nahm die Startseiten-Texte von Nr. 1, jetzt von der aktuellen oder der niedrigsten vorhandenen. Bestehender Test „Abschließen“ erwartete „vorbei“ über den Rückfall auf Nr. 1 – angepasst (öffentlich „geschlossen“, im Kontext der alten „vorbei“)"}
    - {problem: "B-14: tk_profil_setzen bekommt „Die Anmeldung gibt es nicht mehr.“ nur bei einem Wettlauf (Anmeldung zwischen Lesen und Speichern gelöscht) – im Test nicht nachstellbar", loesung: "Umwandlung als tk_profil_fehler() herausgelöst und direkt geprüft; konto.php zeigt Fehler unter „_“ als Meldung"}
    - {problem: "S-9: Auch der automatische Code beim Einloggen zählt; ein zweiter Login innerhalb einer Minute bekäme keinen neuen Code, die Seite sagte trotzdem „Wir haben dir einen Code geschickt“", loesung: "Hinweis mit dem Grund oben auf der Seite; ein Code der letzten 10 Minuten gilt weiter. Bestehender http-Test (zwei Logins in einer Minute) leert die Grenze vor dem zweiten Login („später“)"}
    - {problem: "Die neue untergeschobene Anmeldung im Beispieldatensatz zählt in Veranstaltung 1", loesung: "http-Test „Testdaten geladen“ erwartet 4 statt 3 Anmeldungen"}
    - {problem: "Hinweis (kein Fehler): Ada sieht trotz untergeschobener Anmeldung „Jetzt anmelden“; Absenden findet die vorhandene Anmeldung und schickt den Link an Adas Adresse (E-46)", loesung: "so belassen – wer das Postfach hat, darf die Anmeldung übernehmen"}

- id: AP-15
  titel: "Status-Seite unter Betrieb"
  ziel: "BetreiberInnen sehen auf einer Seite, ob der Betrieb läuft (Cron, Jobs, Mail, Datenbank, Sicherung, Fehlerprotokoll, Umgebung) und wie der Cron einzurichten ist; dieselben Daten liefert /health als JSON"
  quelle: "Wunsch des Admins 2026-10-31; Review S-8 (Cron-Token), V-14 (DB-Abfragen in Seiten); Entscheidungen E-65"
  abhaengig_von: [AP-13]
  reihenfolge: "Unterpunkte 1 bis 6 nacheinander; ein PR; unabhängig von AP-14"
  umfang:
    - nr: 1
      titel: "Datenquelle betrieb_status() (neue lib betrieb_lib.php)"
      loesung:
        - "Eine Funktion betrieb_status(?int $jetzt = null): array liefert alle Zeilen als Liste von ['id', 'titel', 'ampel' => ok|warnung|fehler, 'text', 'details' => array, 'link' => ?string]; Grenzwerte als Konstanten der Lib (technische Werte, R-11 Ausnahme): Cron gelb ab 15 min, rot ab 60 min ohne Lauf; Sicherung gelb ab 6 h; Fehlerprotokoll gelb, sobald es Einträge seit dem letzten Leeren gibt"
        - "Zeilen: cron (letzter Lauf, Auslöser cli/url, Alter), jobs (je Job letzter Lauf, Dauer, letzter_fehler), mail (eingerichtet, offen, fehler, heute gesendet je Postfach gegen Limit – aus mail_stand()), datenbank (migration_ist/soll, Wartungsmodus), sicherung (Alter der letzten automatischen und der letzten von Hand), fehlerlog (Größe, Zeilen seit dem letzten Leeren, letzte 30 Zeilen nur auf Abruf), umgebung (Version, Umgebung, PHP-Version, Schreibrechte der Laufzeitordner sitzungen, sicherungen, fotos, zertifikat, logs)"
        - "health.php nutzt betrieb_status() und gibt die Zeilen als JSON (ohne Logzeilen und ohne Token) aus; eigene Abfragen dort entfallen; status = fehler, sobald eine Zeile rot ist (HTTP 200 bleibt, damit Monitoring den Text liest)"
      test: "lauf.php: Zeilen mit künstlichem jetzt: Cron vor 20 min → warnung, vor 2 h → fehler; Job mit letzter_fehler → fehler; Sicherung 7 h alt → warnung; Schema ist < soll → fehler; health liefert dieselben Ampeln"
    - nr: 2
      titel: "Seite /team/status (Betrieb → Status, nur BetreiberInnen, erste Seite im Reiter)"
      loesung:
        - "team_status.php mit team_tor(['betreiber']); Ampel-Liste als .liste-def-Zeilen mit Chip (ok grün, warnung lila, fehler rot) und Text; Details je Zeile aufklappbar (details/summary); Eintrag in ROUTEN und TEAM_BEREICHE vor „Veranstaltungen“"
        - "Rote und gelbe Zeilen erscheinen oben zusammengefasst („2 Punkte brauchen Aufmerksamkeit“), grüne darunter; alles grün: eine Zeile „Alles in Ordnung, Stand …“"
        - "Knopf „Jetzt prüfen“ lädt die Seite neu (kein Zwischenspeicher, Cache-Control no-store ist Standard)"
      test: "http_tests: Admin → 403; Betreiber → 200 mit allen sieben Zeilen; Browser-Durchlauf: Seite in 3 Engines × 4 Breiten, Aufklappen einer Zeile"
    - nr: 3
      titel: "Cron-Anleitung mit Kopieren (E-65 (2))"
      loesung:
        - "In der Cron-Zeile aufklappbar: Shell-Cronjob (Standard): Zeitplan */5 * * * * und Kommando php <Zielordner>/cli/jobs.php, Zielordner aus laufzeit_pfad-Basis (dirname des Installationsordners) vorbelegt; Knopf „Kopieren“ (assets/status.js, navigator.clipboard mit Rückmeldung „Kopiert“, ohne Clipboard-API: Feld markieren)"
        - "Ausweichweg URL-Cronjob: URL https://<Haupt-Host>/jobs?token=… zunächst mit Platzhalter; Knopf „URL mit Token anzeigen“ (POST mit CSRF) blendet die vollständige URL ein und schreibt einen Protokolleintrag „Cron-URL mit Token angezeigt“ (Art betrieb); Hinweis, dass der Token in Zugriffslogs landet"
        - "Der Serverpfad erscheint nur auf der Seite, nie in Doku, Protokoll oder Tests (R-10)"
      test: "http_tests: GET zeigt Kommando und URL mit Platzhalter, kein Token im HTML; POST anzeigen → Token im HTML, Audit-Eintrag vorhanden; Browser-Durchlauf: Kopieren-Knopf meldet „Kopiert“ (Clipboard in Playwright erlaubt)"
    - nr: 4
      titel: "Fehlerprotokoll einsehen und leeren"
      loesung:
        - "Zeile fehlerlog: Größe und Zahl der Zeilen seit dem letzten Leeren (Zeitstempel in Einstellung betrieb_fehlerlog_geleert); Knopf „Letzte 30 Zeilen anzeigen“ (POST, nur Betreiber) zeigt sie in einem <pre> mit e(); Knopf „Leeren“ (Dialog) kürzt die Datei auf 0 Byte und schreibt den Zeitstempel und einen Protokolleintrag"
        - "Zeilen über 500 Zeichen werden gekürzt; Pfade in den Logzeilen bleiben (nur Betreiber sehen sie)"
      test: "lauf.php: Logdatei mit 40 Zeilen → letzte 30 geliefert, Größe stimmt; Leeren → 0 Byte, Einstellung gesetzt, Audit-Eintrag"
    - nr: 5
      titel: "Seite Betrieb entlasten, Übersicht warnt"
      loesung:
        - "team_daten.php: Block „Mailversand“ auf Testmail und Umleitung verkleinern, Zahlen (offen, Fehler, Tagesstand) mit Verweis „siehe Status“; Hostnamen, Absender, Sicherung, Testdaten, CME bleiben"
        - "team_aufgaben(): je roter Status-Zeile eine Aufgabe „Betrieb: …“ mit Link /team/status (nur für BetreiberInnen sichtbar; Admins sehen weiter nur die Mail-Aufgabe wie bisher)"
      test: "lauf.php: Cron 2 h alt → team_aufgaben() enthält Aufgabe Betrieb für Betreiber, nicht für Admin"
    - nr: 6
      titel: "Abschluss"
      loesung:
        - "Version, CHANGELOG (Neu: Status-Seite; Geändert: Betrieb, health), betrieb.md (Abschnitt Cron verweist auf die Seite; Abschnitt Health beschreibt die Zeilen), Prüfprotokoll T-282 bis T-287, Konzept AP-15 status/ergebnis/probleme; Beispieldatensatz unverändert"
        - "Browser-Durchlauf R-12 mit der neuen Seite"
      test: "php tools/tests/lauf.php und node tools/browser/durchlauf.js ohne Fehler; Zahlen in PR und Prüfprotokoll"
  status: "abgenommen_staging 2026-10-31 (umgesetzt in 0.22.0, Unterpunkte 1 bis 6); Shell-Cronjob beim Hoster eingerichtet, alle Ampeln grün"
  ergebnis:
    - "Unterpunkt 1: server/lib/betrieb_lib.php mit betrieb_status(?int $jetzt) – sieben Zeilen (cron, jobs, mail, datenbank, sicherung, fehlerlog, umgebung) mit ampel, text, details (Beschriftung, Wert, intern) und link; Grenzwerte als Konstanten BETRIEB_*; jede Zeile einzeln abgesichert (Ausnahme → Zeile rot „Konnte nicht geprüft werden“). health.php nutzt betrieb_status() und betrieb_status_json() (ohne interne Details: letzter Mailserver-Fehler; kein Token, kein Pfad); status fehler bei roter Zeile, zusätzlich ampel (schlechteste Ampel); Felder datenbank und jobs entfallen"
    - "Unterpunkt 2: server/seiten/team_status.php (team_tor(['betreiber'])), Route /team/status, erste Seite unter Betrieb (der Reiter Betrieb führt dorthin); Kasten „N Punkte brauchen Aufmerksamkeit“ (rot vor gelb), Kasten „In Ordnung“, sonst Meldung „Alles in Ordnung, Stand …“; Details je Zeile in details.tabelle-details; „Jetzt prüfen“ als Link"
    - "Unterpunkt 3: Cron-Zeile „Details und Einrichtung“: Zeitplan und Befehl (php <Installationsordner>/cli/jobs.php aus dem Ort der App) in schreibgeschützten Feldern, Knopf „Befehl kopieren“ (assets/status.js; ohne Zwischenablage Feld markieren); URL mit Platzhalter, „URL mit Token anzeigen“ (POST mit CSRF) zeigt sie und schreibt „Cron-URL mit Token angezeigt“ (neue Protokoll-Art betrieb, nur BetreiberInnen sichtbar)"
    - "Unterpunkt 4: betrieb_fehlerlog_stand/_ende/_leeren; Zeilen zählen blockweise, Ende aus den letzten 512 KB, je Zeile höchstens 500 Zeichen; Leeren kürzt auf 0 Byte, setzt Einstellung betrieb_fehlerlog_geleert, Protokolleintrag „Fehlerprotokoll geleert“; Leeren mit dem Bestätigungsdialog"
    - "Unterpunkt 5: team_daten.php Kasten Mailversand nur noch Hinweis auf Status, Umleitung und Testmail; team_aufgaben($jetzt, $rolle) hängt für BetreiberInnen je rote Zeile eine Aufgabe „Betrieb: …“ mit Link /team/status vorne an (Chip rot); BetreiberInnen sehen die Mail-Aufgaben dafür nicht mehr doppelt, Admins wie bisher"
    - "Unterpunkt 6: Version 0.22.0, CHANGELOG, betrieb.md (Schritt 6/7 der Ersteinrichtung, Abschnitt 5 Health, 13 Team-Bereich, neu 16b Status, 17 Fehlerprotokoll), Prüfprotokoll T-282 bis T-287; lauf.php und Browser-Durchlauf (Stufe 3) siehe Prüfprotokoll"
  probleme:
    - "Konzept nannte den Laufzeitordner „fotos“; im Code heißt er bilder (Fotos der Dozierenden, Bilder der Texte). Geprüft wird bilder, angezeigt als „Fotos“."
    - "site.css hatte keinen lila Chip für „Achtung“ und keinen Stil für Logzeilen: zwei neue Klassen .chip.warnung (Hintergrund --lila) und .status-log (pre mit Rahmen, Umbruch, max. 360 px hoch). Für das Komponentenblatt (Review-AP CSS, E-64 (1)) vormerken."
    - "/health meldete bisher immer status ok. Mit den Ampeln steht status nach einer Neuinstallation auf fehler, bis Cron und erste automatische Sicherung gelaufen sind; betrieb.md Schritt 7 und Abschnitt 5 entsprechend angepasst. Ein Monitoring, das auf jobs.letzter_lauf schaut, muss auf zeilen.cron umgestellt werden."
    - "BetreiberInnen hätten „Mailversand nicht eingerichtet“ doppelt gesehen (Mail-Aufgabe und Status-Zeile): Für sie entfallen die Mail-Aufgaben, die Status-Zeile ersetzt sie."
    - "Seite und Tests: Zeitplan- und Befehlsfeld klebten auf den Bildschirmfotos aneinander → in .form gefasst (vorhandene Klasse, Abstand 20 px). Bestehende Tests erwarteten den Reiter Betrieb auf /team/veranstaltungen und status ok im Health-Test → auf /team/status bzw. die neuen Ampeln angepasst."
    - "Sandbox: tools/browser/einrichten.sh startet MySQL nur, installiert es aber nicht; in dieser Sandbox fehlte es. Das Skript installiert mysql-server jetzt, wenn es fehlt."

- id: AP-14
  titel: "Review-Behebung 1: Sicherheit und schwere Bugs (Review AP-R1)"
  ziel: "Die im Code-Review vom 2026-10-31 bestätigten schweren Funde beheben; jeder Fund zuerst mit einem Test belegt (rot), dann behoben (grün)"
  quelle: "docs/review-2026-10-31.md (Funde S-1, S-2, B-1, B-2, B-3, B-5, B-13); Entscheidungen E-63"
  abhaengig_von: [AP-13]
  reihenfolge: "Unterpunkte 1 bis 7 nacheinander, nach jedem Unterpunkt lauf.php; ein PR für das ganze Paket (Admin 2026-10-31: PR erst, wenn alles da ist)"
  umfang:
    - nr: 1
      fund: "S-1 (und B-9)"
      titel: "Login-Adresse eines Team-Kontos nicht über eine Anmeldung änderbar (E-63 (2))"
      loesung:
        - "team_anm_daten (team_lib): ist die Anmeldung mit einem Konto der Rolle admin oder betreiber verknüpft, wird eine abweichende Adresse abgelehnt (Fehler am Feld: „Die Adresse eines Team-Kontos ändert eine BetreiberIn unter Betrieb → Team-Konten.“); alle übrigen Felder bleiben änderbar. Das Konto zieht nur mit, wenn rolle = teilnehmend"
        - "team_personen: E-Mail-Feld bei verknüpftem Team-Konto schreibgeschützt mit demselben Hinweis statt „Vom Team geändert gilt die neue Adresse sofort“"
        - "anm_daten_setzen (buchung_lib, Pfad „Meine Anmeldung → Daten“): bei verknüpftem Team-Konto abweichende Adresse ablehnen (kein Link, keine Mail) mit Hinweis auf die BetreiberIn; anm_link_einloesen Zweck email schreibt bei verknüpftem Team-Konto nie ins Konto (zweite Sperre)"
        - "Adresse eines verknüpften Teilnehmenden-Kontos durch das Team bleibt möglich (Umfang AP-5), neu: Hinweis-Mail an die alte Adresse („Das Team hat die Adresse deiner Anmeldung und deines Kontos geändert“) und Protokolleintrag „Konto N: Adresse vom Team geändert“ (ohne Adressen, R-02)"
      test: "lauf.php: (a) Admin ändert Adresse einer Anmeldung mit verknüpftem Betreiber-Konto → Fehler, Konto und Anmeldung unverändert; (b) Team-Mitglied ändert eigene Adresse über Meine Anmeldung → Fehler, kein Link in anmeldung_link; (c) Teilnehmenden-Konto → Adresse in Anmeldung und Konto geändert, Mail an die alte Adresse in mail_ausgang; http_tests: POST speichern mit fremder Adresse auf Team-Anmeldung → Fehlermeldung, Konto-Adresse gleich"
    - nr: 2
      fund: B-1
      titel: "Newsletter-Mails überleben den Versand nach einer Admin-Aktion"
      loesung:
        - "Rechteprüfung aus rm_laden entfernen; rm_laden lädt jedes Mailing. Die Rollen- und Veranstaltungsprüfung wandert in eine Funktion rm_sichtbar(array $rm): bool, die team_mailings, team_mailings_vorschau, team_mailings_empfaenger und team_mailings_bild vor jeder Anzeige oder Änderung aufrufen (404 bzw. 403 wie bisher)"
        - "rm_mail_fuer und rm_mail_fuer_nl nutzen rm_laden ohne Rechte; mail_senden_faellige löscht einen Eintrag nur noch, wenn die Anmeldung storniert oder die Person abgemeldet ist – nicht, wenn das Mailing nicht geladen werden kann (dann Fehler mit Wiederholung, wie bei Zustellfehlern)"
      test: "lauf.php: Newsletter-Mailing mit 3 Empfängern einreihen, Team-Rolle admin setzen (ws_team_rolle), mail_senden_faellige(5) → alle 3 gesendet, keine gelöscht; Mailing einer fremden Veranstaltung als Admin laden → rm_sichtbar false, rm_laden liefert die Zeile"
    - nr: 3
      fund: "B-2 und B-3"
      titel: "Wartelisten-Einträge überleben „Speichern“ (Team und Teilnehmende)"
      loesung:
        - "teil_workshopwahl: bestehende Warte-Einträge immer anzeigen und als vorangekreuzte Kästchen wl[] mitsenden – auch im Team-Modus und auch, wenn der Termin inzwischen freie Plätze hat (Text: „Du stehst auf der Warteliste · N frei – fest wählen oder auf der Warteliste bleiben“)"
        - "anm_workshops_setzen: ein bestehender Warte-Eintrag wird nur gelöscht, wenn er im gesendeten Formular abgewählt wurde (wl[] fehlt) oder der Termin fest gewählt wurde; die Warte-Position (seit) bleibt beim Behalten unverändert"
        - "anm_wahl_pruefen: Warteliste für einen Termin mit freien Plätzen bleibt für Neuwahl verboten, ein bestehender Eintrag darf aber behalten werden"
      test: "lauf.php: Anmeldung mit Warte-Eintrag; (a) Team speichert nur Name → Warte-Eintrag mit altem seit bleibt; (b) Termin bekommt freie Plätze, Teilnehmende speichert Workshops ohne Änderung → Eintrag bleibt; (c) Kästchen abgewählt → Eintrag weg; Browser-Durchlauf: Kästchen im Team-Modus sichtbar"
    - nr: 4
      fund: S-2
      titel: "Ratenschutz für Adressänderungen (Mail an fremde Adressen)"
      loesung:
        - "anm_daten_setzen und tk_email_aendern: vor dem Versand rate_erlaubt('link_ip', IP) und rate_erlaubt('link_ziel', Zieladresse) wie bei „Link per Mail“; jeder Versand zählt als Misserfolg in beiden Töpfen; bei Sperre Fehlertext „Zu viele Adressänderungen. Bitte warte eine Stunde.“, Daten ohne Adresse werden trotzdem gespeichert"
        - "Vor dem Anlegen eines neuen email-Links alle älteren email-Links derselben Anmeldung bzw. desselben Kontos löschen"
        - "Vorlage email_bestaetigen: Anrede ohne Vornamen („Hallo,“), weil der Empfänger die Person nicht kennt"
      test: "lauf.php: 11 Adressänderungen auf 11 Zieladressen von einer IP → die 11. gesperrt (link_ip 10/h; im Plan stand „4 auf 4“, korrigiert mit dem Admin 2026-10-31); 4 Änderungen auf dieselbe Zieladresse → ab der 4. gesperrt (link_ziel 3/h); nur ein offener email-Link je Anmeldung"
    - nr: 5
      fund: B-5
      titel: "Storno lässt die Person eingeloggt (E-63 (3))"
      loesung:
        - "deine_anmeldung Aktion storno: statt anm_ausloggen() nur unset($_SESSION['anm']); Konto- und Team-Login bleiben; danach Umleitung auf /deine-anmeldung, die ohne Anmeldung den Einstieg („Jetzt anmelden“ bzw. „Link schicken“) zeigt – mit Konto den Hinweis „Du bist eingeloggt als … – neu anmelden?“"
        - "Doku: betrieb.md und konzept E-46 anpassen, wo „nach dem Storno ausgeloggt“ steht"
      test: "http_tests: Konto-Login, Anmeldung stornieren → Antwort 303 auf /deine-anmeldung, Sitzung hat tk weiter, Seite zeigt den Namen im Personen-Menü; Team-Login dasselbe, /team weiter erreichbar"
    - nr: 6
      fund: B-13
      titel: "Vorlage „Daten übernehmen“ nach Gebrauch löschen"
      loesung:
        - "anmelden.php: nach erfolgreichem POST und beim Ausloggen unset($_SESSION['anm_vorlage']); zusätzlich Ablauf 30 Minuten nach dem Setzen (Zeitstempel im Sitzungseintrag)"
      test: "lauf.php: Vorlage setzen, Anmeldung absenden → anm_vorlage() null; Vorlage mit altem Zeitstempel → null"
    - nr: 7
      titel: "Abschluss des Pakets"
      loesung:
        - "Version hochstufen, CHANGELOG (Behoben mit den Nummern aus dem Review), betrieb.md (Adresse von Team-Konten, Storno), Prüfprotokoll (T-275 bis T-281, ein Eintrag je Unterpunkt), Konzept (AP-14 status/ergebnis/probleme; Review-Dokument Abschnitt 5 Prüfstand ergänzen: behoben am …)"
        - "Browser-Durchlauf R-12 mit den neuen Kästchen im Team-Modus und dem Storno-Ablauf; Beispieldatensatz um eine Anmeldung mit Warte-Eintrag erweitern (beispieldaten.php)"
      test: "php tools/tests/lauf.php und node tools/browser/durchlauf.js ohne Fehler; Zahlen in PR und Prüfprotokoll"
  status: "umgesetzt 2026-10-31, Staging offen"
  ergebnis: "Alle sieben Unterpunkte umgesetzt, je Fund zuerst ein Test (rot, nachgewiesen durch Lauf ohne die Behebung), dann die Behebung (grün); Prüfungen T-275 bis T-281. (1) team_anm_daten, anm_daten_setzen und das Einlösen eines E-Mail-Links lehnen eine neue Adresse bei verknüpftem Team-Konto ab; E-Mail-Feld unter Personen und Meine Anmeldung → Daten schreibgeschützt mit Hinweis (neue Regel .feld input[readonly] in site.css); Teilnehmenden-Konto zieht mit, alte Adresse bekommt die neue Mail-Vorlage adresse_vom_team, Protokoll „Konto N: Adresse vom Team geändert“. (2) rm_laden ohne Rechte, neue Funktion rm_sichtbar() in team_mailings und team_mailings_vorschau; im Versand ist ein fehlendes Mailing ein Fehler mit Wiederholung. (3) teil_workshopwahl zeigt bestehende Warte-Einträge immer als vorangekreuztes Kästchen (anm_workshops_setzen und anm_wahl_pruefen erfüllten die Regeln schon und blieben unverändert). (4) Funktion adresse_aendern_erlaubt() (link_ip, link_ziel) in anm_daten_setzen und tk_email_aendern, ältere E-Mail-Links werden gelöscht, Vorlage email_bestaetigen mit „Hallo,“. (5) Storno nimmt nur die Anmeldung aus der Sitzung. (6) Vorlage mit Zeitstempel, 30 Minuten (ANM_VORLAGE_MIN), nach dem Absenden gelöscht; Ausloggen leerte die Sitzung schon vorher ganz. (7) Beispieldatensatz: Funktion beispieldaten_warteliste() (Wanda auf der Warteliste eines freien Termins); Browser-Durchlauf um Warte-Kästchen (Team und Teilnehmende) und Storno mit Konto erweitert."
  probleme:
    - {problem: "Der Hinweis „Die Adresse eines Team-Kontos ändert eine BetreiberIn unter Betrieb → Team-Konten“ verwies auf eine Funktion, die es nicht gibt (Team-Konten können die Adresse eines bestehenden Kontos nicht ändern)", loesung: "Admin 2026-10-31: Text lautet „Die Adresse eines Team-Kontos lässt sich hier nicht ändern. Bitte wende dich an eine BetreiberIn.“; die Funktion ist als O-48 offen"}
    - {problem: "Test zu Unterpunkt 4 im Plan rechnerisch unmöglich („4 Änderungen … ab der 11. gesperrt“)", loesung: "mit dem Admin korrigiert: 11 Änderungen auf 11 Adressen, die 11. gesperrt"}
    - {problem: "Wanda (Warteliste eines freien Termins) in beispieldaten_laden() änderte die AP-4-Prüfungen: Vor der Nachrück-Grenze bietet jedes Nachrücken auf dem Termin ihr den Platz an", loesung: "beispieldaten_warteliste() wird nicht in beispieldaten_laden() aufgerufen, sondern im Browser-Durchlauf (vorbereiten.php) und in lauf.php (AP-14); der Durchlauf setzt sie vor ihren Prüfschritten wieder auf die Warteliste (Stand nach der Grenze)"}
    - {problem: "Konzept nannte team_mailings_empfaenger und team_mailings_bild für rm_sichtbar", loesung: "team_mailings_empfaenger lädt kein Mailing (prüft die Auswahl schon mit rm_auswahl_gueltig); team_mailings_bild ist AP-16 Unterpunkt S-5 und nutzt rm_sichtbar dort"}
    - {problem: "E-63 (3) nennt E-46/E-48, „wo ausgeloggt steht“", loesung: "beide Einträge enthalten keinen solchen Satz; geändert wurde betrieb.md (Meine Anmeldung)"}

- id: AP-13
  titel: Team-Konten aufräumen, Meldungen auffälliger
  ziel: "Aktionen je Team-Konto übersichtlich, Fehlermeldungen nicht zu übersehen"
  abhaengig_von: [AP-12]
  umfang:
    - "Team-Konten: Menü „Bearbeiten“ je Zeile, Aktionen als Dialog (Entwurf 9)"
    - "Meldungen kräftig gefüllt mit Icon (Entwurf 10 B), Fehler werden angescrollt"
  status: "umgesetzt 2026-10-31, Abnahme auf Staging offen"
  ergebnis: "team_konten.php mit Zeilen-Menü und Dialogen (dialog.js data-ausloeser), Meldungs-CSS mit Icons über mask-image (assets/icons), kopf.js scrollt zur Fehlermeldung; Prüfungen T-273, T-274"
  probleme:
    - {problem: "Ein offenes Menü in einer Tabelle mit eigenem Scrollbereich wäre abgeschnitten worden", loesung: "Tabellenrahmen wird sichtbar, solange ein Zeilen-Menü offen ist"}
    - {problem: "Meldungen werden an vielen Stellen direkt als HTML geschrieben", loesung: "Icon per CSS (mask-image), keine Änderung an den Seiten nötig"}

- id: AP-12
  titel: Team-Navigation und Rechte je Veranstaltung
  ziel: "Team-Bereich klar gegliedert, Admins nur für ihre Veranstaltungen, einheitliche Knöpfe und Kopfleiste"
  abhaengig_von: [AP-11, AP-9]
  umfang:
    - "Wechsler statt Leiste, Reiter Mailings und Betrieb (nur BetreiberInnen), Startseiten-Texte unter Verwaltung"
    - "Rechte je Veranstaltung: Admins für alle oder ausgewählte; Filter in Personen, Konten, Protokoll, Mailings, Exporten; fremde Nummern abgewiesen"
    - "Veranstaltung löschen mit Kürzel und Sicherung vorher"
    - "Personen-Menü (Entwurf A, Phosphor-Icons), Knopf-Standard B, Mein Konto (Entwurf 7), stehende Kopfleiste, Team-Bereich grün, Rolle BetreiberIn"
  status: "umgesetzt 2026-10-31, Abnahme auf Staging offen"
  ergebnis: "Migration 17 (konto.alle_veranstaltungen, konto_veranstaltung, audit.veranstaltung_id); Rechte-Funktionen in veranstaltung_lib.php; Wechsler, Reiter, Personen-Menü, Mein Konto, kopf.js; Beispieldaten mit Ada (Admin nur Fortbildungsabend); Prüfungen T-264 bis T-272"
  probleme:
    - {problem: "Startseite erkannte auf Staging eingeloggte Team-Konten nicht (Personen-Menü fehlte); lokal nicht nachstellbar", loesung: "Die Startseite las die Sitzung nur (read_and_close, eigene Einstellungen); jetzt öffnet sie sie wie alle anderen Seiten (derselbe Keks); Test dafür ergänzt"}
    - {problem: "Knöpfe und Kästen wirkten unrund", loesung: "Ränder von 1,5 px (halbe Pixel je nach Zoom ungleich gezeichnet) durch ganze Pixel ersetzt; Knöpfe ohne Rand als getönte Fläche"}
    - {problem: "Admins hätten fremde Anmeldungen über ihre Nummer öffnen können (seit AP-11 auch zwischen Veranstaltungen)", loesung: "Team-Tor prüft Anmeldung, Platz und Konto der Anfrage gegen die gewählte Veranstaltung und die Rechte (404)"}
    - {problem: "Protokoll kannte keine Veranstaltung", loesung: "Spalte veranstaltung_id, Einträge der Veranstaltungs-Arten bekommen den Kontext; alte Einträge der ersten Veranstaltung zugeordnet; Mailings an Newsletter-Listen ohne Veranstaltung"}
    - {problem: "Klasse va-liste gab es schon (Rückblick im Konto)", loesung: "Wechsler-Liste heißt va-menue"}

- id: AP-9
  titel: Abschluss und Datenschutz
  ziel: "Löschkonzept umgesetzt, Gesamtprüfung bestanden"
  abhaengig_von: [AP-1, AP-2, AP-3, AP-4, AP-4b, AP-5, AP-6, AP-7, AP-10]
  umfang:
    - automatische Anonymisierung nach E-24 (Anmeldungen ohne Konto nach 14 Monaten, Mail-Warteschlange, Protokolle); Konten und CME-Nachweise nach E-24
    - Gesamttest aller Abläufe; Prüfprotokoll vollständig
    - Betriebsdoku (Backup, Wiederherstellung, Wartungsmodus) ohne Hosting-Interna (R-10)
    - "Sicherung und Wiederherstellung im Team-Bereich vorgezogen (E-47); hier noch: regelmäßige automatische Sicherung und Aufbewahrungsfrist klären"
    - "Antworten des Admins in E-59 (Fristen, Sicherung 8× täglich mit Staffelung, CME-Nachweise, Textvorschlag Datenschutz)"
  status: "umgesetzt 2026-10-31, Abnahme auf Staging offen; T-203 (Checkliste Anmeldestart) vor dem 25.11."
  ergebnis: "Jobs datenschutz (stündlich) und sicherung (alle 3 Stunden, Staffelung); Migration 16; CME-Nachweise unter Betrieb; Gesamtablauf mit zwei Personen als Test; Textvorschlag docs/datenschutz-vorschlag.md; Repo-Prüfung T-204; Prüfungen T-200 bis T-202, T-260 bis T-263"
  probleme:
    - {problem: "Anmeldungen sind je Veranstaltung über die Adresse eindeutig – mehrere geleerte mit leerer Adresse hätten sich gestoßen", loesung: "Platzhalter-Adresse geleert-<id>@anonym.invalid (nie zustellbar, .invalid ist reserviert)"}
    - {problem: "Acht automatische Sicherungen am Tag hätten das Protokoll gefüllt", loesung: "automatische Sicherungen und ihr Aufräumen ohne Protokolleintrag; von Hand und vor dem Wiederherstellen weiter mit"}
    - {problem: "Test des Sicherungsplans erwartete feste Anzahlen je Stufe; je nach Uhrzeit fällt eine Sicherung an einer Kalendertag-Grenze in den Topf davor oder danach", loesung: "Test prüft Bereiche je Stufe und, dass ein zweiter Lauf nichts mehr löscht"}
    - {problem: "Repo-Prüfung T-204: Name des Hosters, zwei Ordnerpfade (betrieb.md) und ein Kontoname (Konzept) stehen im öffentlichen Repo", loesung: "dem Admin vorgelegt; auf seine Antwort Hoster-Name durch „Hoster“ ersetzt und alle Bezüge auf die frühere Organisation entfernt (Konto, Kaneo-Adresse, privates Repo); Ordnerpfade bleiben; Repo-Pfade auf GitHub (eigenes Repo, NAdoku als Herkunft des Codes) bleiben"}
```

## 7. Offene Punkte

```yaml
- {id: O-01, thema: Domain, status: "entschieden → E-05 (winter-notfallsymposium.de angelegt)"}
- {id: O-02, thema: Postfächer, status: "erledigt → E-13 (anmeldung@, newsletter@ als Postfächer, admin@ als Weiterleitung)"}
- {id: O-03, thema: Nachrücken, status: "entschieden → E-19"}
- {id: O-04, thema: Workshop-Regeln, status: "entschieden → E-20"}
- {id: O-05, thema: Anmeldefelder, status: "entschieden → E-21"}
- {id: O-06, thema: Fortbildungspunkte, status: "entschieden → E-22; Details O-16"}
- {id: O-07, thema: Akzentfarbe und Logo, status: "entschieden → E-23; Logo-Dateien O-20"}
- {id: O-08, thema: Löschfristen, status: "entschieden → E-24 (Frist ohne Konto über O-21 entschieden)"}
- {id: O-09, thema: Kaneo, status: "entfallen → E-15 (bestehendes Kaneo)"}
- {id: O-10, thema: Repo-Sichtbarkeit, status: "entschieden → E-25; Admin schaltet nach dem Merge des Konzepts auf öffentlich (2026-10-29)"}
- {id: O-11, thema: Ausgabe der Arbeit, status: "entschieden → E-26"}
- {id: O-12, thema: Newsletter-Absender, status: "entschieden → E-27"}
- {id: O-13, thema: Staging, status: "entschieden → E-28"}
- {id: O-14, thema: Passkey, frage: "passkey_lib aus NAdoku anpassen oder kleine WebAuthn-Bibliothek (AGPL-kompatibel) nutzen?", zustaendig: Umsetzung, benoetigt_fuer: AP-5, status: "entschieden → E-55 (NAdoku-Bibliothek mit OpenSSL; Passkey ersetzt Passwort und zweiten Faktor)"}
- {id: O-15, thema: Berufsgruppen, status: "entschieden → E-21"}
- {id: O-16, thema: CME-Meldeweg, frage: "Meldung an die Kammer elektronisch (EIV) oder per Liste? Entscheidet, welchen Export AP-10 liefert", hinweis: "Zertifikat-Layout liefert der Admin (E-22)", zustaendig: Admin, benoetigt_fuer: AP-10, status: "teilweise (Admin 2026-10-30, E-57): CME-Liste der Anwesenden als Excel/PDF/CSV; EIV-Datei offen, bis das Format der Kammer bekannt ist"}
- {id: O-17, thema: Abgelaufenes Nachrück-Angebot, status: "entschieden → E-19 (ans Ende der Liste, mit Mail)"}
- {id: O-18, thema: Aufbewahrung CME-Nachweise, status: "entschieden → E-24 (solange das Konto besteht, sonst 10 Jahre)"}
- {id: O-19, thema: PDF-Erzeugung, frage: "Der Admin liefert den Zertifikat-Entwurf; die App setzt Name, Datum, ggf. EFN darauf. Technik je nach Entwurfsformat: PDF-Vorlage → Import und Überlagerung (z. B. FPDF + FPDI, beide MIT-/LGPL-kompatibel, ohne Composer in vendor/; tFPDF liegt seit E-56 im Repo); SVG-/PNG-Vorlage → eigener minimaler PDF-Writer. Entwurf als PDF mit eingebetteten Schriften und freiem Feld für den Namen erbeten", zustaendig: "Umsetzung (Entwurf: Admin)", benoetigt_fuer: AP-10, status: "entschieden → E-57 (Entwurf C, direkt mit tFPDF gezeichnet; keine PDF-Vorlage)"}
- {id: O-20, thema: Logo-Dateien, status: "erledigt (Admin 2026-10-29): Logo liegt auf main des Branding-Repos unter 1 Logo/"}
- {id: O-21, thema: Löschfrist ohne Konto, status: "entschieden → E-24 (14 Monate, Anonymisierung)"}
- {id: O-22, thema: Einrichtung beim Hoster, frage: "Subdomain test.winter-notfallsymposium.de → Ordner staging/public, Hauptdomain → Ordner produktiv/public (Zuordnung in der Verwaltung des Hosters, E-34); je eine MySQL-Datenbank mit eigenem Benutzer für Staging und Produktion; Cron-Aufruf des Job-Endpunkts; Datenbank-Zugangsdaten kommen nur in die config.php auf dem Webspace", zustaendig: Admin, benoetigt_fuer: AP-1, status: "erledigt (Staging 2026-10-29, Produktion 2026-11-02 mit Release 1.0, T-347)"}
- {id: O-23, thema: "Nachrück-Angebot überschneidet sich mit anderem festen Workshop", frage: "(a) Beim Annehmen den überschneidenden Termin mit Bestätigung automatisch stornieren (so im Mockup) oder (b) das Angebot gar nicht an diese Person geben, sondern direkt an die nächste? Dazu: Darf man auf die Warteliste eines Termins, der sich mit einem eigenen festen Termin überschneidet?", zustaendig: Admin, benoetigt_fuer: AP-4, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-24, thema: "Statusfarben Grün/Rot", frage: "Grün für „Platz bestätigt“, Rot für „Warteliste“ widerspricht der Markenregel „keine Ampelfarben“. Beibehalten oder markentreu (bestätigt grün, Warteliste gestrichelt ohne Rot)?", zustaendig: Admin, benoetigt_fuer: AP-4, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-25, thema: "Grüner Haupt-Button", frage: "„Jetzt anmelden“ als grüne Fläche (Marke: Grün nur Erkennungszeichen) beibehalten oder lila Button?", zustaendig: Admin, benoetigt_fuer: AP-4, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-26, thema: "Button-Beschriftung", frage: "„Anmelden“ ist doppeldeutig (Symposium vs. Login). Umbenennen in „Teilnehmen“ oder „Platz sichern“?", zustaendig: Admin, benoetigt_fuer: AP-4, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-27, thema: "Daten nach dem Symposium", frage: "Sollen Name und EFN nach dem Symposium noch änderbar sein (Teilnahmebescheinigung) oder ab einem Stichtag gesperrt?", zustaendig: Admin, benoetigt_fuer: AP-4b/AP-10, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-28, thema: "Eine Konten-Tabelle mit Rollen", frage: "Mit „zum Admin machen“ (E-41) wird ein Teilnehmenden-Konto zum Team-Konto. Künftig eine gemeinsame Konten-Tabelle mit Rollen (Teilnehmende, Admin, Betreiber) statt getrennter Team-Konten (AP-1: team_konto)?", zustaendig: Admin, benoetigt_fuer: AP-4b/AP-5, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-29, thema: "Mailings und Newsletter", frage: "Mailings = organisatorische Rundmails an Angemeldete; Newsletter = Listen mit Double-Opt-In. Ein gemeinsamer Editor unter „Mailings“ mit Wahl der Empfängerart, Reiter „Newsletter“ nur für Listen und Abonnierende?", zustaendig: Admin, benoetigt_fuer: AP-6/AP-7, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-30, thema: "EFN-Barcode", frage: "Welches Barcode-Format nutzen die EFN-Etiketten bzw. der Scanner der Kammer? (Foto eines Etiketts genügt)", zustaendig: Admin, benoetigt_fuer: AP-10, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-31, thema: "Anwesenheit", frage: "Admin: Anwesenheit eigentlich nicht erfassen („wer angemeldet ist, war da“). Vorschlag: Standard anwesend, das Team trägt nur Ausnahmen „nicht erschienen“ ein, Nachweis bleibt die Unterschriftenliste. Annehmen (E-22 anpassen) oder ganz ohne Ausnahmen?", zustaendig: Admin, benoetigt_fuer: AP-10, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-32, thema: "Empfängerliste von Rundmails", frage: "Gesendete Mails werden ohne Empfängerliste archiviert (R-02). Wird die Liste für Rückfragen gebraucht? Dann R-02 anpassen und Löschfrist festlegen", zustaendig: Admin, benoetigt_fuer: AP-6, status: "entschieden (Admin 2026-10-29, E-42)"}
- {id: O-33, thema: "Löschfrist der Empfängerlisten", frage: "Vorschlag: Empfängerliste einer Rundmail zusammen mit den Anmeldedaten nach E-24 behandeln (bei Anmeldungen ohne Konto nach 14 Monaten entfernen, sonst mit dem Konto); Anzahl und Auswahl bleiben im Archiv. Einverstanden oder andere Frist?", zustaendig: Admin, benoetigt_fuer: AP-6, status: "entschieden (Admin 2026-10-29): wie vorgeschlagen"}
- {id: O-34, thema: "Notweg ohne Betreiber", frage: "Gibt es im Tarif des Hosters SSH oder eine andere Möglichkeit, `php cli/konto.php` auf dem Webspace auszuführen? Wenn nicht: zweiten Betreiber Pflicht machen, oder einen Notweg über den Installationsschlüssel aus config.php im Browser bauen?", zustaendig: Admin, benoetigt_fuer: "AP-3 (vor dem Produktivstart)", status: "entschieden (Admin 2026-10-29): Notzugang im Browser mit dem Installationsschlüssel; ein Betreiber reicht, kein Zwang zu zwei"}
- {id: O-35, thema: "Export als xlsx und PDF", frage: "Exporte zusätzlich als Excel-Datei (xlsx) und PDF im Branding-Stil?", zustaendig: Admin, benoetigt_fuer: "nach AP-7", status: "entschieden → E-56 (tFPDF, xlsx selbst geschrieben; umgesetzt 2026-10-30, Ergebnis und Probleme in E-56 und im Prüfprotokoll T-247 bis T-250)"}
- {id: O-36, thema: "Löschfrist für Konten", frage: "Admin 2026-10-30: Konten nach 14 Monaten löschen, Erinnerung 30 Tage vorher, Login verhindert die Löschung. Offen: zählen die 14 Monate ab dem letzten Login, und gilt das auch für Team-Konten? (Ändert E-24: dort bleiben Konten bisher bestehen)", zustaendig: Admin, benoetigt_fuer: "Paket Konten", status: "entschieden → E-54 (14 Monate ab letztem Login, Team-Konten ausgenommen)"}
- {id: O-37, thema: "Team-Navigation und Personen-Menü", frage: "Mockup mit Varianten A (sechs Bereiche mit Unterreitern), B (Seitenleiste), C (Hauptreiter und „Mehr“) und Personen-Menü oben rechts (ausgeloggt, Teilnehmende, Team): welche Variante?", zustaendig: Admin, benoetigt_fuer: "Paket Konten/Navigation", status: "entschieden → E-54 (Variante A)"}
- {id: O-38, thema: "Ein Editor überall", frage: "Admin: Mailings-Editor 1:1 überall. Vorschlag: Texte, Programm-Beschreibungen, Kurzbios und Listen-Beschreibungen speichern dann bereinigtes HTML statt der CommonMark-Teilmenge (E-51); bestehende Texte werden einmal umgewandelt. Einverstanden?", zustaendig: Admin, benoetigt_fuer: "Paket Editor", status: "entschieden → E-54 (einverstanden, Texte überschreiben)"}
- {id: O-40, thema: "Mails im Branding", frage: "Admin 2026-10-31: Die Mails (z. B. Anmeldebestätigung) sind noch reiner Text und sollen im Erscheinungsbild [Marke] kommen (Logo, Farben, Schriften, HTML mit Textfassung). Umfang und Gestaltung vor der Umsetzung klären", zustaendig: Admin, benoetigt_fuer: "eigenes Paket", status: "entschieden → E-66 (Variante A, umgesetzt)"}
- {id: O-41, thema: "Eigene Workshops im Programm markieren", frage: "Admin 2026-10-31: Im Programm auf der Startseite zeigen, in welchen Workshops man angemeldet ist bzw. auf der Warteliste steht. 2–3 Ideen als Mockup vorlegen", zustaendig: Admin, benoetigt_fuer: "eigenes Paket", status: "entschieden → E-66 (Variante B, umgesetzt)"}
- {id: O-39, thema: "Ein Konto für alles", frage: "Admin: ein Konto für Team und Teilnahme. Vorschlag: Team-Konten fragen den zweiten Faktor direkt beim Login ab (nicht erst beim Betreten des Team-Bereichs). Einverstanden?", zustaendig: Admin, benoetigt_fuer: "Paket Konten", status: "entschieden → E-54 (ja; Rolle angehoben: zweiter Faktor beim nächsten Login)"}
- {id: O-42, thema: "Login-Adresse von Team-Konten über eine Anmeldung", frage: "Review S-1: Darf die Adresse eines Team-Kontos über eine verknüpfte Anmeldung geändert werden (Team unter „Personen“, Person unter „Meine Anmeldung“)?", zustaendig: Admin, benoetigt_fuer: AP-14, status: "entschieden → E-63 (2): nein, nur BetreiberInnen unter Team-Konten (Admin 2026-10-31)"}
- {id: O-43, thema: "Storno und Sitzung", frage: "Review B-5: Soll ein Storno auf „Meine Anmeldung“ weiter die ganze Sitzung beenden oder die Person eingeloggt lassen?", zustaendig: Admin, benoetigt_fuer: AP-14, status: "entschieden → E-63 (3): eingeloggt bleiben (Admin 2026-10-31)"}
- {id: O-44, thema: "Mockup oder site.css als Design-Wahrheit", frage: "Review V-40: docs/mockups/index.html hat ein eigenes Stylesheet mit ~120 Klassen, die es in site.css nicht gibt, und abweichende Knopf-Stile. Mockup an site.css anbinden oder site.css zur alleinigen Vorlage machen und ein Komponentenblatt aus den echten Klassen erzeugen?", zustaendig: Admin, benoetigt_fuer: "Review-AP CSS (AP-R6)", status: "entschieden → E-64 (1): site.css ist die Wahrheit, Komponentenblatt aus den echten Klassen; Mockup wird Archiv (Admin 2026-10-31)"}
- {id: O-45, thema: "Cron-Token als Kopfzeile", frage: "Review S-8: /jobs?token= landet in Zugriffslogs. Kann der Cron des Hosters eine Kopfzeile oder einen POST schicken? Sonst bleibt es bei der URL.", zustaendig: Admin, benoetigt_fuer: "Review-AP Rest-Bugs (AP-R2)", status: "entschieden → E-64 (2): der Hoster bietet Shell-Cronjobs; Standard ist `php <Zielordner>/cli/jobs.php`, der URL-Aufruf bleibt Ausweichweg (Admin 2026-10-31)"}
- {id: O-46, thema: "Konstanten als Einstellungen (R-11)", frage: "Review V-9: Gehören Einmal-Link-Gültigkeit (48 h), Zertifikat-Link (30 Tage), Programm-Grenzen (500 Plätze, 12 Termine) in die Veranstaltungs-Einstellungen, oder bleiben sie technische Werte?", zustaendig: Admin, benoetigt_fuer: "Review-AP Konventionen (AP-R3)", status: "entschieden → E-64 (3): bleiben technische Werte; R-11 ergänzt (Admin 2026-10-31)"}
- {id: O-47, thema: "Aussperren eines Kontos vom Passwort-Login", frage: "Review S-7: 5 falsche Passwörter je Adresse sperren den Passwort-Login dieses Kontos 15 Minuten – jeder kann so ein bekanntes Betreiber-Konto gezielt aussperren (Passkey geht weiter). Lassen (einfach, bremst Angreifer sicher) oder Sperre nur je Adresse und IP zusammen (weniger Aussperrung, Angreifer mit vielen Adressen kommen weiter)?", zustaendig: Admin, benoetigt_fuer: "nach AP-16", status: "entschieden (Admin 2026-11-01): Variante C – Sperre je Adresse bleibt, gilt aber nicht für eine IP, von der aus sich das Konto in den letzten 30 Tagen erfolgreich eingeloggt hat (dort eigener Zähler je Konto und IP, 5 in 15 Minuten); IP nur als HMAC, 30 Tage nach dem letzten Login gelöscht; umgesetzt in AP-20"}
- {id: O-48, thema: "Adresse eines Team-Kontos ändern", frage: "Unter Betrieb → Team-Konten lässt sich die Adresse eines bestehenden Team-Kontos nicht ändern (bei AP-14 aufgefallen). Soll es dort „Adresse ändern …“ geben (nur BetreiberIn, Code aus der App, Hinweis-Mail an die alte Adresse, Protokoll)? Bis dahin: neues Team-Konto mit der neuen Adresse anlegen und das alte sperren.", zustaendig: Admin, benoetigt_fuer: "späteres AP", status: "entschieden (Admin 2026-11-01): wie vorgeschlagen; verknüpfte Anmeldungen ziehen mit, offene Konto-Links verfallen; umgesetzt in AP-20"}
- {id: O-49, thema: "Vorschau der Startseite in der schmalen Ansicht", frage: "In der Desktop-Ansicht des Startseiten-Editors ist „Desktop“ vorausgewählt (E-70 (6)). Gilt das auch, wenn man den Editor am Handy öffnet (Vorschau unter dem Formular), oder ist dort „Handy“ vorausgewählt (Vorschlag: Handy)?", zustaendig: Admin, benoetigt_fuer: AP-18, status: "entschieden: Handy vorausgewählt in der schmalen Ansicht (Admin 2026-11-01, wie vorgeschlagen)"}
- {id: O-50, thema: "Vorauswahl Klinik/Präklinik nach Berufsgruppe", frage: "Vorschlag: NotfallsanitäterIn und RettungssanitäterIn → Präklinik; Pflege/MFA → Klinik; ÄrztIn, StudentIn, Sonstige → beides. Als Einstellung je Berufsgruppe änderbar (R-11)?", zustaendig: Admin, benoetigt_fuer: AP-19, status: "entschieden: wie vorgeschlagen, je Berufsgruppe einstellbar (Admin 2026-11-01); aufgehoben durch E-102 (7): keine Vorauswahl mehr"}
- {id: O-51, thema: "Reihe löschen", frage: "Vorschlag: Eine Reihe lässt sich nur löschen, wenn keine Veranstaltung mehr dazugehört; ihre Newsletter-Liste wird dann mit den Abonnierenden gelöscht (vorher Sicherung, wie beim Löschen einer Veranstaltung). Oder soll die Liste ausgeblendet erhalten bleiben?", zustaendig: Admin, benoetigt_fuer: AP-19, status: "entschieden: nur ohne Veranstaltungen löschbar; Liste samt Abonnierenden wird mitgelöscht, vorher Sicherung (Admin 2026-11-01, wie vorgeschlagen)"}
- {id: O-52, thema: "Wer verschickt Reihen-Newsletter", frage: "Newsletter-Mailings verschicken heute nur BetreiberInnen (E-60). Dürfen Admins mit Recht auf eine Reihe deren Newsletter verschicken (Vorschlag: ja, nur an diese Reihen-Liste; [Marke] bleibt bei BetreiberInnen)?", zustaendig: Admin, benoetigt_fuer: AP-19, status: "entschieden: ja, Admins mit Recht auf eine Reihe verschicken deren Newsletter; [Marke] bleibt bei BetreiberInnen (Admin 2026-11-01, wie vorgeschlagen)"}
- {id: O-53, thema: "Zuordnung bestehender Veranstaltungen zu Reihen", frage: "Vorschlag: Die Migration legt je Kurzname eine Reihe an (Wintersymposium, Fortbildungsabend …) und ordnet die Veranstaltungen zu; danach prüfst du unter Betrieb → Veranstaltungen. Passt das, oder sollen alle zunächst „einzeln“ sein?", zustaendig: Admin, benoetigt_fuer: AP-19, status: "entschieden: Migration legt je Kurzname eine Reihe an, Admin prüft danach (Admin 2026-11-01, wie vorgeschlagen)"}
- {id: O-54, thema: "Bestätigungsmail bei zwei Newsletter-Häkchen", frage: "Kreuzt jemand bei der Anmeldung beide Newsletter an: eine gemeinsame Bestätigungsmail für beide (Vorschlag) oder je Liste eine?", zustaendig: Admin, benoetigt_fuer: AP-19, status: "entschieden: eine gemeinsame Bestätigungsmail für beide (Admin 2026-11-01, wie vorgeschlagen)"}
- {id: O-55, thema: "Umbau vor oder nach dem Symposium", frage: "Das Symposium ist am 2027-01-20, die Anmeldung läuft. AP-27 und AP-29 ändern fast alle Seiten. Vorschlag: AP-26 und AP-28 sofort (keine Änderung an der App); AP-27 erst nach dem Symposium und den Bescheinigungen, damit eilige Korrekturen auf Produktion nicht mit dem Umbau vermischt werden. Dann läuft AP-28 vor AP-27, abweichend von E-95 (5)", zustaendig: Admin, benoetigt_fuer: AP-27, status: "entschieden (Admin 2026-12-23): direkt nach dem Archiv, Reihenfolge nach E-95 (5) bleibt. Folge für AP-27: jeder PR ist für sich fertig und geprüft, damit main jederzeit auslieferbar bleibt"}
- {id: O-56, thema: "Ziele des neuen Designs", frage: "Was stört am alten Design, was soll bleiben, gibt es Vorbilder? Bleibt es beim dunklen Modus? Bleiben Lila als Hauptakzent und Signalrot für Workshops (E-23)?", zustaendig: Admin, benoetigt_fuer: AP-28, status: "teilweise entschieden → E-96 (2): alles darf sich ändern (Admin 2026-12-23); im Branding-Repo festgelegt → E-102"}
- {id: O-57, thema: "Seiten für die Entwürfe", frage: "Vorschlag: Startseite mit Programm, Anmeldung, Meine Anmeldung, Team-Übersicht, Personen, Programm-Pflege. Passt die Auswahl?", zustaendig: Admin, benoetigt_fuer: AP-28, status: "entschieden → E-102: alle Seiten auf dem Canvas entworfen (Admin 2026-12-26: „Entwürfe freigeben“)"}
- {id: O-58, thema: "Ort der zentralen Werte", frage: "CSS, Mails und PDF können nicht dieselbe Datei lesen. Vorschlag: eine Datei mit den Werten in PHP, aus der Mails und PDF lesen; site.css behält seine Tokens, ein Test in konventionen.php meldet jede Abweichung. Kein zusätzlicher Bauschritt bei der Auslieferung", zustaendig: Admin, benoetigt_fuer: AP-27, status: "entschieden (Admin 2026-12-23): wie vorgeschlagen → server/lib/gestaltung_lib.php"}
- {id: O-59, thema: "Kopfzeile in der Vorschau eines Mailings", frage: "Die Zeile mit Von, An und Betreff über der Vorschau fehlt seit 2026-11-01 durch einen Fehler. Wieder einblenden (Vorschlag) oder ganz entfernen?", zustaendig: Admin, benoetigt_fuer: AP-27, status: "entschieden (Admin 2026-12-23): wieder einblenden; umgesetzt mit Teil 2 von AP-27"}
- {id: O-60, thema: "Newsletter nach einer neuen Konto-Adresse", frage: "Laut AP-4b ziehen bei einer neuen Adresse Anmeldung und Newsletter mit. Der Newsletter tut es nicht: Er geht weiter an die alte Adresse, und unter „Mein Konto“ ist keine Liste mehr angekreuzt (bei 30g aufgefallen). Vorschlag: Eintrag auf die neue, bestätigte Adresse umschreiben, mit 30g Teil 2", zustaendig: Admin, benoetigt_fuer: "AP-30 (30g, Teil 2)", status: "erledigt (30g Teil 2, E-104 (4)): Der Newsletter zieht mit; Einträge an alter und neuer Adresse werden zusammengeführt; trägt das Team die Adresse ein, erst nach einem Klick dort"}
```

## 8. Bekannte Risiken und Einschränkungen

| ID | Risiko | Umgang |
|---|---|---|
| K-01 | Zeitplan: knapp 4 Wochen bis zum Anmeldestart | Newsletter und Zertifikate nach dem Start; Konten (AP-4b) mit Rückfall nach dem Start; Umfang von AP-1 bis AP-6 nicht ausweiten; Mockup-Freigabe (AP-2) zügig |
| K-02 | Mail-Limit 500 Empfänger/24 h je Postfach | Tageslimit, Prioritäten, zwei Postfächer; Wechsel zu EU-Versanddienst vorbereitet |
| K-03 | Der Botschutz des Hosters kann automatisierte Tests und ggf. Formular-POSTs blockieren | beim Hoster für die Domain klären; echte Anmeldungen vor dem Start mit verschiedenen Browsern testen |
| K-04 | Zustellbarkeit (SPF/DKIM/DMARC der neuen Domain) | DNS-Einträge mit der Domain einrichten und prüfen (AP-6) |
| K-06 | Ein Team-Mitglied verliert den zweiten Faktor | Wiederherstellungscodes; Betreiber kann den Faktor zurücksetzen; Notzugang mit dem Installationsschlüssel (O-34) |
| K-07 | Nachrück-Kette mit 48-h-Fristen ist langsam: bei n Absagen dauert die Vergabe bis zu n × 48 h | Team kann jederzeit manuell vergeben; Frist einstellbar; Angebot wird bei Ablehnung sofort weitergegeben |
| K-08 | Öffentliches Repo: versehentlich eingecheckte Interna | R-10; Prüfung vor jedem PR; Secrets nur in config.php und GitHub-Secrets |
| K-09 | Der Hoster hängt an seine eigenen Fehlerseiten (403/404) ein Skript an; die Content-Security-Policy blockiert es (Konsolenfehler, sonst ohne Wirkung) (E-74 (e)) | Admin fragt beim Hoster nach; kein Eingriff in der App |
| K-11 | Neues Design zum 2027-01-20 (E-96) bei laufender Anmeldung: rund vier Wochen über die Feiertage | Design parallel zum Umbau; kleine, einzeln auslieferbare PRs; zuerst die öffentlichen Seiten, Mails und das Zertifikat, der Team-Bereich notfalls danach |
| K-10 | Eine einzelne BetreiberIn kann die Adresse des eigenen Kontos nicht ändern (O-48 nur für andere Konten, E-63 (2)) | Bei Bedarf zweite BetreiberIn anlegen, die die Adresse ändert; Notweg: neues Konto anlegen, altes sperren |

## 9. Checkliste Anmeldestart (2026-11-25)

- [x] winter-notfallsymposium.de mit HTTPS, Mail-DNS (SPF, DKIM, DMARC) geprüft – erledigt 2026-12-26: SPF-Eintrag ergänzt, alle drei Einträge im DNS geprüft (T-165)
- [ ] Impressum und Datenschutz online
- [ ] Programm vollständig eingetragen, Veranstaltungs-Einstellungen gesetzt
- [ ] Testanmeldungen inkl. Warteliste, Nachrück-Angebot, Storno, Einmal-Links und Stichtagen bestanden (Konten, falls AP-4b fertig)
- [ ] Team-Konten mit zweitem Faktor eingerichtet
- [ ] Backup der Datenbank eingerichtet und Wiederherstellung einmal geprüft
- [ ] Testdaten gelöscht
- [ ] Zustellbarkeit auf Produktion: SPF, DKIM und DMARC „pass“ in einer Mail von Produktion – erledigt 2026-12-26 (T-165); offen nur die Note von mail-tester.com über Team → Newsletter → „Einladen“ (E-76 (5), T-434)
- [x] Suchmaschinen unter Betrieb → Betrieb erlaubt (Schalter, E-76 (3)); danach `/robots.txt` und `/sitemap.xml` ansehen und die Seite in der Google Search Console anmelden (E-78) – erledigt 2026-12-03: Schalter an, robots.txt und Sitemap geprüft (Claude), Search Console als Domain-Property per DNS-TXT bestätigt, Sitemap eingereicht, Status „Erfolgreich“ (Admin); ebenso Bing Webmaster Tools (Bestätigung per CNAME, Sitemap eingereicht; Bing speist auch die Websuche von ChatGPT und Copilot)
- [ ] Linkvorschau der Startseite in WhatsApp und Signal ansehen (E-78)

## 10. Spätere Ausbaustufen

- Check-in vor Ort per QR-Code (Anwesenheit schneller erfassen als über die Liste aus AP-10)
- Wiederverwendung für weitere [Marke]-Veranstaltungen (mehrere Veranstaltungen in einer Installation; die Mehr-Domain-Grundlage aus E-27 ist dafür vorbereitet)
- Zentraler Login (Keycloak) – bewusst nicht jetzt (E-12)

## 11. Änderungsprotokoll des Konzepts

Unter der Erstfassung steht der neueste Eintrag zuerst.

| Datum | Änderung |
|---|---|
| 2027-01-01 | E-120 neu: Essenswahl bei der Anmeldung sichtbar als Pflicht, umgesetzt. |
| 2027-01-01 | E-119 neu: Anmeldeverlauf als Treppe vom Anmeldestart bis heute, umgesetzt. |
| 2027-01-01 | E-118 neu: Balken der Personengruppen an derselben Stelle, Zahl nennt das Ganze, umgesetzt. |
| 2027-01-01 | E-117 neu: Felder nebeneinander immer auf einer Höhe, auch mit umbrechender Beschriftung, umgesetzt. |
| 2027-01-01 | E-116 neu: drei Wege im Einstieg „Wie willst du rein?“ einheitlich, umgesetzt. |
| 2026-12-31 | E-115 neu: README kurz und knackig, umgesetzt; ändert den Umfang aus E-77. |
| 2026-12-30 | E-114 und AP-38 neu (Name, Farben und Farbbalken aus dem Branding-Repo), umgesetzt; ändert E-113 (4). |
| 2026-12-30 | E-113 und AP-37 neu (geschützte Dateien aus dem Branding-Repo), umgesetzt. |
| 2026-12-29 | E-112 und AP-36 neu (Kliniklogo im Farbbalken), umgesetzt. |
| 2026-12-29 | E-110 und AP-35 neu (Infoplakette bei Dozierenden), umgesetzt. |
| 2026-12-29 | E-111 neu: nicht veröffentlichte Angaben zu Dozierenden werden benannt, Band auch auf „Dozierende“. |
| 2026-12-29 | E-107 (6) neu: Wahl der Art beim Anlegen eines Programmpunkts nach Block und zugehörigen Arten. |
| 2026-12-29 | E-109 und AP-34 neu (Härtetest vor dem Anmeldestart), umgesetzt. |
| 2026-12-29 | 30f Teil 3b umgesetzt, auf Staging und Produktion geprüft; der Code-Review (AP-30) ist damit abgearbeitet. |
| 2026-12-29 | 31e umgesetzt (Maske für den Programmpunkt); E-107 (5) ausgeführt, AP-31 fertig. |
| 2026-12-28 | 30f Teil 3 geteilt, 3a umgesetzt; 3b wartet auf den Umbau des Team-Bereichs (AP-31). |
| 2026-12-28 | 33b umgesetzt (austauschbare Bilder); Präfix `bildplatz` in der Tabelle zu K-h. |
| 2026-12-28 | E-108 und AP-33 neu (Mails mit Kopfbild, Bilder austauschbar); 33a umgesetzt. |
| 2026-12-28 | 31d umgesetzt (Seitenleiste); Zeitpunkt von 31d und 31e entschieden: sobald fertig. |
| 2026-12-28 | 30f Teil 2 umgesetzt; E-105 um den Akteur ergänzt, K-b angepasst (kein Standardwert); Präfix-Tabelle um drei Dateien für Veranstaltungen ergänzt; C-7 nach Teil 3. |
| 2026-12-28 | E-106 (9) neu: Bänder ohne Zeit, Stationen mit Beginn, Ende und Ort im Balken; AP-32 auf Produktion. |
| 2026-12-28 | E-107 und AP-31 neu (Team-Bereich übersichtlicher); 31a bis 31c umgesetzt. Präfix `knopfzeile` in der Tabelle zu K-h. |
| 2026-12-28 | E-105 neu (Code verschlanken vor dem Symposium); 30f in drei Teile, Teil 1 umgesetzt. |
| 2026-12-28 | E-106 und AP-32 neu (Programm der Startseite in Kapiteln); ersetzt E-93, ändert die Darstellung aus E-94. |
| 2026-12-28 | E-104 neu (Mailing-Archiv, Auslieferung, Newsletter-Umzug); 30g Teil 2 vorgezogen und umgesetzt; O-60 erledigt; Präfix-Tabelle um auslieferung_lib ergänzt. |
| 2026-12-28 | AP-29 erledigt (vom Admin abgenommen). |
| 2026-12-28 | E-103 neu (Regeln zu 30g); 30g geteilt, Teil 1 umgesetzt; Präfix-Tabelle um wiederherstellung_lib ergänzt; O-60 neu und entschieden (Newsletter zieht bei einer neuen Konto-Adresse mit). |
| 2026-12-26 | E-102 (11) neu: Höchstbreite auf großen Bildschirmen. |
| 2026-12-26 | E-102 neu (Erscheinungsbild der App); AP-28 erledigt, AP-29 umgesetzt; O-50, O-56 und O-57 angepasst. |
| 2026-12-26 | Bericht zum Review vom 2026-12-25 mit Stand je Fund im Repo (E-97 (4)); AP-30: Quelle und Umfang von 30f und 30g verweisen darauf. |
| 2026-12-26 | E-101 neu (Regeln für Konten, Namen und Mails); 30e in 30e (jetzt) und 30g (nach dem Symposium) geteilt; 30e umgesetzt. |
| 2026-12-26 | 30d auf Produktion geprüft; Mail-DNS vollständig (SPF ergänzt); Weg für mail-tester.com in E-76 (5) und der Checkliste berichtigt. |
| 2026-12-26 | E-100 neu (Gestaltung nach Aufgabe statt nach Farbe); 30d umgesetzt; 30c auf Produktion geprüft; 29a ergänzt. |
| 2026-12-25 | E-99 neu (neue Uhrzeit gebuchter Workshops, Vorrang der Mails); 30c umgesetzt; 30a und 30b auf Produktion geprüft. |
| 2026-12-25 | E-98 neu (Warteliste geht vor, Rechte an Konten, neue Adresse, Unbestätigte, Login-Sperre); 30b umgesetzt, 30a auf Staging geprüft. |
| 2026-12-25 | E-97 und AP-30 neu (Review vom 2026-12-25, alle Funde werden behoben); 30a umgesetzt. |
| 2026-12-23 | AP-27 Teil 2: 27e umgesetzt, 27d für Knopf und Kasten. |
| 2026-12-23 | O-59 entschieden (Zeile in der Mailing-Vorschau wieder da); AP-27 Teil 3: 27f und Tabellen aus 27d umgesetzt. |
| 2026-12-23 | AP-27 Teil 4: 27g umgesetzt, AP-27 damit abgeschlossen. |
| 2026-12-23 | AP-27 begonnen: 27a bis 27c umgesetzt, O-58 entschieden, O-59 neu. |
| 2026-12-23 | AP-26 umgesetzt (Archiv in docs/designsystem/alt-plakat/). |
| 2026-12-23 | E-96 (neues Design für die ganze Marke, Branding-Repo führend, Start zum Symposium) und K-11 neu; AP-28, AP-29, O-56 angepasst; Name des Branding-Repos berichtigt. |
| 2026-12-23 | E-95 (neues Designsystem, altes Design als Archiv), AP-26 bis AP-29 und O-55 bis O-58 neu. |
| 2026-12-22 | E-94 (Vortragsblock im Programm, Variante A; ohne AP). |
| 2026-12-17 | E-93 (Programm auf der Startseite im Akzent-Kasten, Variante A; ohne AP). |
| 2026-12-10 | E-92 mit 1.7.0 auf Staging und Produktion geprüft (T-387); Hilfetext am Ort angepasst. |
| 2026-12-10 | E-92 (Adresse des Orts getrennt vom angezeigten Ort, „Route planen“, Adresse in Mails; ohne AP). |
| 2026-12-10 | E-91 mit 1.6.0 auf Staging und Produktion geprüft (T-384). |
| 2026-12-04 | E-91 (strukturierte Daten für Google: Hinweis bei fehlendem Ort, Teilnahmebeitrag, Vortragende; ohne AP). |
| 2026-12-04 | Checkliste Anmeldestart: Bing Webmaster Tools ergänzt und erledigt. |
| 2026-12-03 | Checkliste Anmeldestart: Suchmaschinen und Search Console erledigt. |
| 2026-12-03 | E-90 mit Release 1.5.2 auf Staging und Produktion geprüft (T-381). |
| 2026-12-03 | E-90 (helle Schrift auf Dunkelblau gedämpft, Variante D, ohne AP). |
| 2026-12-03 | E-89 (Programm-Pflege und Dozierende über die volle Breite, Vorschau beim Bearbeiten), AP-25. |
| 2026-12-02 | E-88 (Versionsangabe an CSS und JavaScript, nach der Prüfung des Releases 1.4.2 auf Produktion). |
| 2026-12-02 | E-87 (offene Stationen im Programm in Lila, Variante C, ohne AP). |
| 2026-12-02 | E-86 (Personen gruppiert, Schublade, Erinnerung, Mailfehler; Variante C nach drei Entwürfen), AP-24. |
| 2026-12-02 | E-85 (Team-Navigation: Gestaltung, Handy-Menü, „System“ und „Technik“), AP-23. |
| 2026-12-02 | E-84 (Veranstaltungen beim Anlegen eines Team-Kontos, Variante C nach Mockup, direkte Änderung ohne AP). |
| 2026-11-02 | E-81 (Selbst prüfen, Regel in CLAUDE.md); AP-21 Status nach der Prüfung auf Staging. |
| 2026-11-29 | E-82 (Team-Konten löschen, Name im Protokoll), AP-22; E-24 ergänzt. E-83 (Passwort vergessen bei noch nicht fertigen Konten), AP-22 Nachtrag 22d; T-357 auf Staging bestanden. |
| 2026-11-02 | AP-21 (Linkvorschau, Suchmaschinen, Icon je Veranstaltung) mit E-78 bis E-80 und Antworten des Admins 21-F1 bis 21-F6; Checkliste Anmeldestart um robots/sitemap und Linkvorschau ergänzt. |
| 2026-10-29 | Erstfassung nach Abstimmung mit dem Admin: E-01 bis E-18, R-01 bis R-09, AP-1 bis AP-9, O-01 bis O-14. Grundlagen: Analyse NAdoku (Login, Registrierung, Spamschutz, Rollen, Mail, Verschlüsselung, Betrieb), Kaneo-Doku (OIDC vorhanden, kein Theme), zina-branding, bestehendes Server-Konzept (Ressourcen, Kaneo-Stack). |
| 2026-10-29 | AP-2 umgesetzt: Mockups (Variante A) freigegeben und in docs/mockups/ abgelegt; E-36 bis E-41 (Gestaltung, Sprache, Workshop-Termine und Warteliste, Programm-Modell, öffentliche Seiten und Einstieg, Team-Bereich) aus den Mockup-Kommentaren; E-21 auf Binnen-I; Hinweise in AP-3 bis AP-10; offene Punkte O-23 bis O-32. |
| 2026-10-29 | AP-2 auf Staging abgenommen; offene Punkte O-23 bis O-32 entschieden und in E-42 zusammengefasst; E-22 (Anwesenheit), E-40 (Einloggen/Ausloggen), E-41 und R-02 (Empfängerliste im Mail-Archiv) angepasst; O-33 (Löschfrist der Empfängerlisten) neu; Eckdaten-Platzhalter auf der Startseite bis AP-3 (Hinweis in AP-3); Überschrift der Infokästen „Für alle, die da sind, wenn andere frei haben“. |
| 2026-10-29 | Team-Login aus AP-5 in AP-3 vorgezogen; O-33 entschieden; Symposium als Abendveranstaltung 18:00–22:00 (Abschnitt 1); Infotexte der Startseite überarbeitet. |
| 2026-10-29 | E-10: Essenswahl „keine speziellen Wünsche / vegetarisch / kein Essen“ (Snacks statt Mittagessen); E-42: Anmelde-Knopf in der Navigation grün. |
| 2026-10-29 | Beispielprogramm auf der Startseite bis AP-3 (Wunsch des Admins); Hinweis zum Entfernen in AP-3. |
| 2026-10-29 | AP-3 Schritt 1 umgesetzt: E-43 (Team-Login) neu; AP-3 mit Schritten und Ergebnis; O-14 zurückgestellt (erst TOTP); O-34 (Notweg) neu. |
| 2026-10-29 | O-34 entschieden: Notzugang im Browser mit dem Installationsschlüssel, ein Betreiber reicht (E-43 ergänzt). |
| 2026-10-29 | R-12 (Browser-Prüfung in drei Engines und vier Breiten vor jedem PR) neu. |
| 2026-10-29 | AP-3 Schritt 1: Code-Felder für Bitwarden in Firefox umbenannt (Problem und Lösung eingetragen). |
| 2026-10-29 | AP-3 Schritt 2 umgesetzt: E-44 (Veranstaltungs-Einstellungen) neu, Status und Ergebnis AP-3. |
| 2026-10-30 | Passkeys umgesetzt: E-55 neu; O-14 entschieden; E-43 und NAdoku-Baustein passkey_lib angepasst. |
| 2026-10-30 | Export als xlsx und PDF umgesetzt: E-56 neu (Antworten zu O-35, Umfang, Ergebnis, Probleme); O-35 entschieden; Hinweis in O-19. |
| 2026-10-30 | AP-10 umgesetzt: E-57 neu (Zertifikat-Entwurf C und Antworten des Admins, Umsetzung, Probleme); AP-10 Status, Ergebnis, Probleme; O-19 entschieden, O-16 teilweise. |
| 2026-10-31 | AP-11 Mehrere Veranstaltungen neu und umgesetzt (E-58); Antworten zu AP-9 festgehalten (E-59). |
| 2026-10-31 | E-68 neu: Startseite aus der Veranstaltung (Zeile und Titel automatisch, Texte und drei Kacheln bei den Einstellungen, Seite „Startseite“ entfällt). |
| 2026-10-31 | Personen-Menü: Team-Bereich für Team-Konten wieder oben, grün mit Symbol (Admin; ändert E-60, wo er nur in der Leiste stand). |
| 2026-10-31 | E-67 neu: Namen in Mails (Veranstaltung oder Reihe „[Marke]“), Name der Reihe als Einstellung; Übersicht in der Mail nach Variante B (farbiger Streifen und Kennung je Zeile: Abend lila, Workshop rot, Essen grau; Schilder mittig). |
| 2026-10-31 | E-66 neu: Mails im Erscheinungsbild (Variante A), eigene Plätze im Programm (Variante B), Begriff „Platzangebot“; O-40 und O-41 entschieden und umgesetzt. |
| 2026-10-31 | Editor überall mit derselben Leiste (zentral festgelegt), Bilder und Knöpfe auch im Programm und in Kurzbios; obere Navigationsleiste bleibt wie sie ist (Admin). |
| 2026-10-31 | „Meine Anmeldung“ zeigt dem Team-Konto den Team-Bereich in der Leiste. |
| 2026-10-31 | Startseite erkennt Login auch ohne Ausgabepuffer (Sitzung vor der ersten Ausgabe öffnen, Testserver ohne Puffer); O-40 (Mails im Branding) und O-41 (eigene Workshops im Programm markieren) auf Halde; Impressum und Datenschutz mit derselben Werkzeugleiste wie die Mailings (Knopf, HTML), Platzhalter unter dem Mail-Editor erklärt. |
| 2026-11-02 | E-77 neu: README mit Funktionen, Bildern (neutral, Variante A) und Lizenz in klarer Sprache; SECURITY.md. |
| 2026-11-02 | Release 1.0 auf Produktion (T-347): AP-1 abgenommen, AP-20 abgeschlossen, O-22 erledigt. |
| 2026-11-01 | Release 1.0: E-76 und AP-20 neu; O-47 (Variante C) und O-48 entschieden und umgesetzt; Checkliste Anmeldestart mit Schalter und mail-tester; K-09 und K-10 neu; AP-1 und AP-2 auf den Schalter verwiesen. |
| 2026-11-01 | E-74 (3) d: Proxy-Warnung als Fehlalarm geklärt, Prüfung angepasst. |
| 2026-11-01 | E-74 (3): Ergebnis des Durchklickens von Staging, Befunde (a) bis (g); (a) bis (c) behoben. |
| 2026-11-01 | E-74 neu: Ursache des Reihe-Fehlers (E-72 (11)) gefunden und gründlich behoben (Auswahlfelder ohne Raten), „Staging zurücksetzen“, Durchklicken von Staging. |
| 2026-11-01 | E-75 neu: Passkey direkt abfragen – im Adressfeld (Conditional UI) und von selbst, wenn das Gerät zuletzt einen Passkey nahm; mehrere offene Herausforderungen je Sitzung. |
| 2026-11-01 | E-73 neu: Browser-Durchlauf mit Abbruch je Engine und Teilwiederholung (`WS_WIEDERHOLEN`); Regel für Stufe 3 ergänzt. |
| 2026-11-01 | E-72 neu: Rückmeldungen nach AP-18/AP-19 (Staging) mit Lösungen; Komponentenblatt aus der Navigation, Testkonten über config.php. |
| 2026-11-01 | E-71 (12) und (13): zwei Punkte aus der Umsetzung von AP-19 vom Admin bestätigt. |
| 2026-11-01 | AP-19 umgesetzt (Veranstaltungsreihen und Newsletter): status, fortschritt, ergebnis, probleme; E-71 (9) bis (11) vor der Umsetzung geklärt; AP-18: zwei Punkte vom Admin bestätigt. |
| 2026-11-01 | AP-18 umgesetzt (Startseite mit Vorschau, Einstellungen als Übersicht): status, fortschritt, ergebnis, probleme; E-70 und E-68 mit Stand. |
| 2026-11-01 | AP-17 Nachbesserung: Prüf-Workflow holt vor poppler-utils den Paketindex (Auslieferung nach Teil 2 war abgebrochen), Problem eingetragen. |
| 2026-11-01 | AP-17 abgeschlossen (Teil 2: Unterpunkte 7 bis 12): status, ergebnis, probleme; Fortschritt 11 und 12; E-18 mit Ziel-Dateien; Serverordner in E-32, E-34 und AP-1 durch Platzhalter ersetzt, FTP-Ziele als Repository-Variablen (R-10, Admin 2026-11-01). |
| 2026-11-01 | E-70 (Startseite mit Vorschau, Einstellungen als Übersicht, Variante B nach Mockup) und E-71 (Veranstaltungsreihen, Newsletter je Reihe, [Marke] mit Klinik/Präklinik, Admin-Rechte je Reihe) neu; AP-18 und AP-19 geplant (nach AP-17); O-49 bis O-54 neu und am selben Tag wie vorgeschlagen entschieden. E-68 (1) bis (3) werden mit AP-18 teilweise ersetzt. |
| 2026-11-01 | AP-17 Vereinheitlichung (Review AP-R3 bis AP-R9 in einem Paket, zwölf Unterpunkte) geplant; E-69 (ein Paket, vor Einstellungen/Startseite/Newsletter, eine Code-Instanz zur Zeit). |
| 2026-11-01 | AP-16 umgesetzt (Review B-4, B-6, B-7, B-8, B-10, B-12, B-14, S-3 bis S-6, S-9, S-11, S-12, V-4): status, ergebnis, probleme eingetragen; Abweichungen vom Plan dort begründet (Einmal-Link bleibt bei B-4, konto_zweitfaktor mit Passwort, Mail-Code-Knopf nur mit JavaScript, Formular nach Passkey direkt abgeschickt, 127/8 in der Entwicklung). |
| 2026-10-31 | AP-14 umgesetzt (Review S-1, S-2, B-1, B-2, B-3, B-5, B-13): status, ergebnis, probleme eingetragen; Test zu Unterpunkt 4 korrigiert; Hinweistext zur Adresse von Team-Konten angepasst (Admin), O-48 neu. |
| 2026-10-31 | AP-15 auf Staging abgenommen (Admin): Shell-Cronjob eingerichtet, alle Zeilen grün, Token-Anzeige, Fehlerprotokoll und /health geprüft; in E-65 die beim Mergen von main verlorenen Punkte (5) bis (8) wiederhergestellt. |
| 2026-10-31 | AP-15 umgesetzt: Status-Seite, Cron-Anleitung, Fehlerprotokoll, health aus derselben Quelle; vor der Umsetzung geklärte Punkte in E-65 (5) bis (8); status, ergebnis, probleme eingetragen. |
| 2026-10-31 | AP-16 (Review AP-R2: B-4, B-6, B-7, B-8, B-10 bis B-12, B-14, S-3 bis S-6, S-9, S-11, S-12, Helfer V-4) geplant mit neun Unterpunkten; O-47 (Aussperren je Adresse) neu; S-8 und S-10 begründet nicht enthalten. |
| 2026-10-31 | AP-15 Status-Seite unter Betrieb geplant (E-65): Ampel-Zeilen, Cron-Anleitung mit Kopieren und Token nach Klick, Fehlerprotokoll, health aus derselben Quelle. |
| 2026-10-31 | E-64 neu (site.css als Design-Wahrheit mit Komponentenblatt, Shell-Cronjob als Standard, technische Grenzen bleiben Konstanten); O-44 bis O-46 entschieden; R-11 um technische Grenzen ergänzt. |
| 2026-10-31 | Code-Review (docs/review-2026-10-31.md): E-63 neu (Review-APs, Adresse von Team-Konten nur über Team-Konten, Storno ohne Ausloggen, ein PR je Paket); AP-14 (Review AP-R1: S-1, B-1, B-2/B-3, S-2, B-5, B-13) geplant mit sieben Unterpunkten; O-42, O-43 entschieden, O-44 bis O-46 neu. |
| 2026-10-31 | E-62 neu, R-12 gestuft (Browser-Prüfung Stufe 1/2/3). |
| 2026-10-31 | E-60 (8): Knopf-Standard auf Variante A (Ring 2 px) geändert; aktiver Unterpunkt der Team-Navigation als lila Fläche; EFN-Zeile aus der Kachel „Angemeldet“ entfernt (Admin 2026-10-31). |
| 2026-10-31 | AP-13 neu und umgesetzt (E-61): Team-Konten mit Menü je Zeile, Meldungen kräftig gefüllt. |
| 2026-10-31 | AP-12 Team-Navigation und Rechte je Veranstaltung neu und umgesetzt (E-60): Wechsler, Reiter Betrieb, Rechte je Veranstaltung, Löschen mit Sicherung, Personen-Menü, Knopf-Standard, Mein Konto, Kopfleiste, BetreiberIn. |
| 2026-10-31 | E-57: Fußzeile der Teilnahmebescheinigung in einer Zeile, Adresse rechtsbündig in Grün; Beispieldatensatz mit drei Veranstaltungen (2× Wintersymposium, 1× Fortbildungsabend, Admin 2026-10-31). |
| 2026-10-31 | AP-9 umgesetzt: E-59 ergänzt (Sicherungen von Hand 90 Tage, Hoster-Sicherung ohne Belang, Umsetzung, Status); AP-9 Status, Ergebnis, Probleme; Repo-Prüfung T-204: Hoster-Name und Bezüge auf die frühere Organisation entfernt (E-03, E-05, E-13, E-15, E-25, R-08, R-10, O-22, O-34, K-03). |
| 2026-10-30 | Editor, Konto, Navigation, Löschfrist umgesetzt: E-54 neu; O-36 bis O-39 entschieden; E-24 (Löschfrist für Konten) und E-51 (Editor statt CommonMark) geändert. |
| 2026-10-30 | Rückmeldungen 30.10. (2) umgesetzt: E-53 (Programm: Dialog, Ziehen mit dem Finger, Termine entfernen, Dozierende je Termin, Vorträge/Fälle in Blöcken) neu; O-36 bis O-39 (Löschfrist, Navigation, Editor, ein Konto) neu. |
| 2026-10-30 | AP-7 umgesetzt: E-52 (Newsletter; Antworten des Admins 1–9) neu; AP-7 Status, Ergebnis, Probleme. |
| 2026-10-30 | Rückmeldungen des Admins (ToDo-Liste) umgesetzt: E-51 neu (Navigation, Programm-Zuordnung, CommonMark, E-Mail-Code, Protokoll-Rechte, Sperre, Bestätigungsdialog C); O-14 ergänzt; Export xlsx/PDF nach AP-7. |
| 2026-10-30 | AP-6 umgesetzt: E-50 (Mailings und Team-Mails; Antworten des Admins zu zweitem Postfach, Abmeldelink, Archiv, Planen, Auswahl, System-Texten) neu; AP-6 Status, Ergebnis, Probleme. |
| 2026-10-29 | AP-5 umgesetzt: E-49 (Team-Bereich; Antworten des Admins zu Mail bei Team-Änderungen, Platz von Hand, Rechten, CSV, CME-Liste) neu; AP-5 Status, Ergebnis, Probleme; Mailversand auf Staging bestätigt (Admin). |
| 2026-10-29 | Rückmeldungen des Admins: Ziehen im Programm fügt zwischen zwei Punkte ein und lässt nachfolgende Punkte nachrücken (E-45 ergänzt); Versionsanzeige außerhalb der Produktion; Testmail und Mail-Stand unter „Daten“ (E-47 ergänzt); Abstände der Zwischentitel; Farben bleiben wie im Branding (Admin). |
| 2026-10-29 | AP-4b umgesetzt: E-48 (Konten für Teilnehmende; Antworten des Admins zu Login, Passwort, Löschen) neu; AP-4b Status, Ergebnis, Probleme. |
| 2026-10-29 | E-47 (Sicherung, Wiederherstellung, Testdaten auf Staging, Mail-Umleitung) neu, Hinweis in AP-9; Beispieldatensatz nach server/testdaten/ verschoben. |
| 2026-10-29 | AP-4 umgesetzt: E-46 (Anmeldung, Warteliste, Nachrücken; Antworten des Admins zu Mailversand, Bestätigung, Einmal-Link 48 h, Team-Liste, Warteliste des Symposiums, gleicher Adresse) neu; AP-4 Status, Ergebnis, Probleme; AP-6 um die vorgezogene Mail-Grundlage gekürzt. |
| 2026-10-29 | Prüfprotokoll: doppelt vergebene Nummern der AP-3-Prüfungen (T-130 bis T-136) in T-216 bis T-222 umbenannt (Admin); AP-4 behält T-130 bis T-144. |
| 2026-10-29 | AP-3 Schritt 3 umgesetzt: E-45 (Programm-Pflege und -Anzeige) neu; AP-3 Status, Ergebnis und Probleme; Beispielprogramm entfernt; Test-Beispieldatensatz (Wunsch des Admins). |
| 2026-10-29 | AP-1 auf Staging abgenommen: Status und Ergebnis ergänzt; Hinweis auf das Hoster-Cookie `_lcp` in AP-2 (Datenschutz). |
| 2026-10-29 | AP-1 Nachtrag: FTP-Pfade der Auslieferung (E-32: Pfade relativ zum FTP-Login), Problem und Lösung der ersten Auslieferung eingetragen. |
| 2026-10-29 | Umsetzung AP-1: Status, Ergebnis und Probleme eingetragen; E-34 (Webroot public/) und E-35 (Produktion per Tag) neu, E-32 angepasst, O-22 um public/ ergänzt; Widersprüche bereinigt (E-07 und E-11 an E-30 angeglichen, Logo-Stand in Abschnitt 2, O-08); noindex bis zum Start in AP-2 und Checkliste aufgenommen; YAML-Fehler in O-19 behoben (Wert mit Doppelpunkt in Anführungszeichen). |
| 2026-10-29 | E-32 (Auslieferung: Secrets, Zielordner staging/produktiv, Zuordnung der Domains), E-33 (Plan B Konten bestätigt), O-22 (Einrichtung beim Hoster) neu; O-10 Repo wird öffentlich. |
| 2026-10-29 | Domain winter-notfallsymposium.de und Postfächer eingetragen (E-05, E-13; O-01, O-02 erledigt); E-24: Anmeldungen ohne Konto nach 14 Monaten anonymisieren (O-21); Zertifikat-Entwurf kommt vom Admin (E-22, O-19); Logo auf main (O-20 erledigt); R-10 präzisiert. |
| 2026-10-29 | Konzeptanpassung Admin: E-30 (optionales Konto mit Profil), E-31 (Stichtage für Teilnehmende), AP-4b (Konten) neu, AP-5 um Statistik-Seite erweitert; Antworten eingearbeitet: E-21 Berufsgruppen (O-15), E-22 EFN freiwillig und nur Ärztin/Arzt (O-16 verengt), E-19 abgelaufenes Angebot ans Listenende (O-17), E-24 Konten bleiben, CME 10 Jahre (O-18), O-21 Löschfrist ohne Konto neu; O-20 Logo-Branch benannt. |
| 2026-10-29 | Kaneo: E-15 geändert auf Mitnutzung des bestehenden Kaneo; AP-8 entfallen, E-29 und O-09 entfallen, K-05 gestrichen. |
| 2026-10-29 | Antworten des Admins eingearbeitet: E-19 bis E-29 (Nachrücken mit Annahmefrist, Workshop-Regeln, Anmeldefelder, CME mit Zertifikat, Mockups und Lila/Rot, Löschfristen, Repo öffentlich, PR, mehrere Domains/Absender, Staging, Kaneo-Subdomain); R-10 und R-11 neu; AP-2 mit Mockup-Halt, AP-3 um Veranstaltungs-Einstellungen, AP-4 um Nachrück-Angebote und EFN, AP-5 um Betreiber-Einstellungen erweitert; AP-10 (Teilnahme und Zertifikate) neu; O-03 bis O-08 und O-10 bis O-13 entschieden, O-15 bis O-20 neu; K-07, K-08 neu; Hosting-Interna nach R-10 entfernt. |
