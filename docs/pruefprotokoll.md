---
dokument: pruefprotokoll
projekt: wintersymposium
repo: gen-em/wintersymposium
stand: 2027-01-01
---

# Prüfprotokoll: Webseite Wintersymposium

Zu jedem Arbeitspaket aus `docs/konzept.md` Abschnitt 6 steht hier, was geprüft wurde und was noch wie zu prüfen ist. Prüfungen tragen eine T-Nummer (T-100 ff.; jede Nummer nur einmal – AP-3 hat T-120 bis T-129 und T-210 bis T-222, weil T-130 bis T-144 für AP-4 vergeben sind), Ergebnisse werden mit Datum, Prüfer (`admin`, `claude-dev`) und entscheidender Ausgabe (ohne Secrets, ohne Hosting-Interna – R-10) eingetragen.

## Übersicht

Ein Abschnitt je Arbeitspaket in der Reihenfolge des Konzepts (Rückmeldungen und kleinere Änderungen ohne eigenes AP stehen dort, wo sie zeitlich hingehören). In jedem Abschnitt: geplante Prüfungen (maschinenlesbar), Ergebnisse, Noch zu prüfen.

| AP | Titel | Status | Geprüft | Offen |
|---|---|---|---|---|
| AP-1 | Grundgerüst und Auslieferung | auf Staging und Produktion abgenommen | Staging: T-100, T-101, T-105, T-106 (Staging und Produktion, T-347), T-107, T-108 (ohne Login), T-110; lokal: T-102, T-104 | T-103 Ablauf, T-108 Login-Teil (mit AP-5); T-102/T-109 im Browser (mit AP-4); T-104 über HTTP (optional) |
| AP-2 | Design-Mockups und öffentliche Seiten | auf Staging abgenommen | T-111 bis T-114, T-116; T-115 teilweise | T-115 Pflege mit AP-5 |
| AP-3 | Team-Login, Programm und Veranstaltungs-Einstellungen | Schritt 1 bis 3 umgesetzt, Staging für Schritt 2 und 3 offen | lokal T-120, T-121, T-127 bis T-129, T-150, T-151, T-153, T-154, T-210 bis T-222 | Staging Schritt 2 und 3 (siehe unten); T-122 bis T-126 Wirkung mit AP-4 |
| AP-4 | Anmeldung, Einmal-Links, Warteliste und Nachrücken | umgesetzt, Staging offen | lokal T-130 bis T-144; Mailversand auf Staging (Admin 2026-10-29) | Staging (siehe unten) |
| AP-4b | Konten für Teilnehmende | umgesetzt, Staging offen | lokal T-145 bis T-149 | Staging (siehe unten); Newsletter-Teil mit AP-7 |
| AP-5 | Team-Bereich | umgesetzt, Staging offen | lokal T-150, T-151, T-153, T-155 bis T-159; T-154 im Code | Staging (siehe unten); T-152 Passkey mit O-14 |
| AP-6 | Mailversand und Rundmails | umgesetzt, Staging offen | lokal T-161 bis T-164, T-166 bis T-169 | Staging (siehe unten); T-160 und T-165 (Zustellbarkeit) durch den Admin |
| Rückmeldungen 30.10. | Navigation, Programm, Texte, Zwei-Faktor, Protokoll, Einstellungen, Dialog (E-51) | umgesetzt, Staging offen | lokal T-225 bis T-232 | Staging (siehe unten) |
| Rückmeldungen 30.10. (2) | Programm: Löschen, Ziehen mit dem Finger, Termine, Dozierende je Termin, Blöcke (E-53) | umgesetzt, Staging offen | lokal T-233 bis T-237 | Staging (siehe unten) |
| Editor, Konto, Navigation, Löschfrist | ein Editor, ein Konto, Personen-Menü, Team-Navigation A, Löschfrist (E-54) | umgesetzt, Staging offen | lokal T-238 bis T-242 | Staging (siehe unten) |
| Passkeys | Einloggen ohne Passwort, Passkey als zweiter Faktor (E-55) | umgesetzt, Staging offen | lokal T-243 bis T-246 | Staging mit echten Geräten (siehe unten) |
| Export xlsx und PDF | Excel und PDF im Branding neben CSV (E-56, O-35) | umgesetzt, Staging offen | lokal T-247 bis T-250 | Staging: Dateien in Excel, LibreOffice, am Handy öffnen und drucken (siehe unten) |
| AP-7 | Newsletter | umgesetzt, Staging offen | lokal T-170 bis T-174 | Staging (siehe unten); Datenschutzerklärung ergänzen |
| AP-8 | Kaneo-Instanz | entfallen (E-15) | – | – |
| AP-9 | Abschluss und Datenschutz (E-59) | umgesetzt, Staging offen | lokal T-200 bis T-202, T-204, T-223, T-224, T-260 bis T-263 | Staging (siehe unten); T-203 Checkliste vor dem Anmeldestart |
| AP-10 | Teilnahme und Zertifikate (E-57) | umgesetzt, Staging offen | lokal T-190 bis T-195, T-251 bis T-253 | Staging: Zertifikat drucken, Barcode scannen, Ablauf am Veranstaltungstag (siehe unten) |
| AP-11 | Mehrere Veranstaltungen (E-58) | umgesetzt, Staging offen | lokal T-254 bis T-259 | Staging: Migration der echten Daten, neue Veranstaltung anlegen, abschließen (siehe unten) |
| AP-12 | Team-Navigation und Rechte je Veranstaltung (E-60) | umgesetzt, Staging offen | lokal T-264 bis T-272 | Staging (siehe unten) |
| AP-13 | Team-Konten und Meldungen (E-61) | umgesetzt, Staging offen | lokal T-273, T-274 | Staging (siehe unten) |
| AP-14 | Review-Behebung 1: Sicherheit und schwere Bugs (E-63) | umgesetzt, Staging offen | lokal T-275 bis T-281 | Staging (siehe unten) |
| AP-15 | Status-Seite unter Betrieb (E-65) | auf Staging abgenommen | lokal und Staging T-282 bis T-287 | – |
| AP-16 | Review-Behebung 2: restliche Bugs und kleine Sicherheitspunkte (E-63) | umgesetzt, Staging offen | lokal T-288 bis T-296 | Staging (siehe unten); T-296 Proxy-Prüfung durch den Admin |
| AP-17 | Vereinheitlichung (E-69) | umgesetzt (Teil 1 in 0.27.0, Teil 2 in 0.28.0), Staging offen | lokal T-297 bis T-308 | Staging Teil 1 und Teil 2 (siehe unten) |
| AP-18 | Startseite mit Vorschau, Einstellungen als Übersicht (E-70) | umgesetzt, Staging offen | lokal T-309 bis T-316 | Staging (siehe unten) |
| AP-19 | Veranstaltungsreihen und Newsletter (E-71) | umgesetzt, Staging offen | lokal T-317 bis T-325 | Staging (siehe unten) |
| E-72 | Rückmeldungen nach AP-18/AP-19 | umgesetzt, Staging offen | lokal T-326 bis T-330 | Staging (siehe unten) |
| E-73 | Browser-Durchlauf: Abbruch und Teilwiederholung | umgesetzt | T-331 | – |
| E-74 | Auswahlfelder ohne Raten, Staging zurücksetzen, Staging durchklicken | umgesetzt, Staging durchgeklickt | lokal T-332, T-333, T-340; Staging T-339 | Status-Seite im eigenen Browser, Frage an den Hoster (siehe unten) |
| E-75 | Passkey direkt abfragen (Adressfeld, Merker) | umgesetzt, Staging offen | lokal T-334 bis T-338 | Staging: iPhone/Safari, LibreWolf, Android/Chrome (siehe unten) |
| AP-20 | Release 1.0 (E-76): Suchmaschinen-Schalter, Login-Sperre mit bekannten IPs (O-47), Adresse eines Team-Kontos ändern (O-48) | umgesetzt, Produktion online (1.0.0) | lokal T-343 bis T-346 | T-347 bestanden; offen: Login-Sperre-Stichprobe, Prüfungen auf echten Geräten, Checkliste Anmeldestart (siehe unten) |
| E-77 | README, Bilder, Lizenz, SECURITY.md | umgesetzt | T-348, T-349 | Private Meldung auf GitHub einschalten (Admin); README auf GitHub ansehen |
| AP-21 | Linkvorschau, Suchmaschinen, Icon je Veranstaltung, Logo kompakt | umgesetzt, PR offen | lokal T-350, T-351; Browser Stufe 3 T-352 | T-352 Lighthouse; T-353 Staging/Produktion und echte Messenger (Admin) |
| AP-22 | Team-Konten löschen, Name im Protokoll (E-82); Nachtrag Passwort vergessen (E-83) | 1.2.0 auf Staging geprüft; Nachtrag PR offen | lokal T-354, T-355, T-358; Browser T-356; Staging T-357 | T-358 auf Staging (Claude nach dem Merge) |
| E-84 | Veranstaltungen beim Anlegen eines Team-Kontos (ohne AP) | 1.2.2 auf Staging geprüft | lokal T-359, T-360; Browser T-361 (Stufe 3); Staging T-362 | – |
| AP-23 | Team-Navigation übersichtlicher (E-85) | 1.3.0 auf Staging geprüft | lokal T-363; Browser Stufe 3 T-364; Staging T-365 | T-366 echtes Handy (Admin, freiwillig) |
| AP-24 | Personen gruppiert für viele Anmeldungen (E-86); Menüs schließen bei Klick daneben | 1.4.0 auf Staging geprüft | lokal T-367; Browser Stufe 3 T-368; Staging T-369 | T-370 echte Mail an eine falsche Adresse (Admin, freiwillig) |
| E-87 | Offene Stationen in Lila (ohne AP) | 1.4.1 auf Staging geprüft | lokal T-371; Staging T-372 | – |
| Release 1.4.2, E-88 | Produktion 1.4.2; Versionsangabe an CSS und JavaScript | E-88 mit 1.5.0 auf Produktion | T-373 (Produktion 1.4.2), lokal T-374, Produktion T-375 | – |
| AP-25 | Programm-Pflege und Dozierende über die volle Breite, Vorschau beim Bearbeiten (E-89) | 1.5.0 auf Staging und Produktion geprüft | lokal T-376; Browser T-377; Staging T-378; Produktion T-379 | – |
| E-90 | Helle Schrift auf Dunkelblau gedämpft (ohne AP) | 1.5.2 auf Staging und Produktion geprüft | lokal T-380; Staging und Produktion T-381 | – |
| E-91 | Strukturierte Daten für Google vervollständigt (ohne AP) | 1.6.0 auf Staging und Produktion geprüft | lokal T-382; Browser Stufe 2 T-383; Staging und Produktion T-384 | Search Console „Fehlerbehebung überprüfen“ (Admin) |
| E-92 | Adresse des Orts getrennt vom angezeigten Ort (ohne AP) | 1.7.0 auf Staging und Produktion geprüft | lokal T-385; Browser Stufe 2 T-386; Staging und Produktion T-387 | – |
| E-93 | Programm auf der Startseite im Kasten (ohne AP) | umgesetzt (1.7.2), lokal geprüft; ersetzt durch E-106 | lokal T-388; Browser Stufe 2 T-389 | Staging und Produktion T-390 (Claude nach Merge bzw. Release) |
| E-94 | Vortragsblock im Programm (ohne AP) | umgesetzt (1.8.0), auf Staging und Produktion geprüft | lokal T-391; Browser Stufe 3 T-392; Staging und Produktion T-393 | – (voller WebKit-Lauf mit T-399 nachgeholt) |
| AP-26 | Altes Design archivieren (E-95) | umgesetzt | T-394 bis T-396 | – |
| AP-27 | Umbau auf zentrale Bausteine (E-95), alle vier Teile | umgesetzt, alle vier Teile lokal und auf Staging geprüft | Teil 1: T-397 bis T-400; Teil 2: T-401 bis T-405; Teil 3: T-406 bis T-409; Teil 4: lokal T-410, Bildvergleich und Browser Stufe 3 T-411, Staging T-412 | – |
| AP-28, AP-29 | Neues Erscheinungsbild (E-96, E-102) | 1.10.2 auf Staging und Produktion geprüft | T-441 bis T-447 | – |
| AP-30 | Review-Behebung 3 (E-97 bis E-101, E-103 bis E-105) | fertig, alle Teile auf Staging und Produktion geprüft | 30a: T-413 bis T-416; 30b: T-418 bis T-422; 30c: T-423 bis T-427; 30d: T-428 bis T-433; 30e: T-435 bis T-440; 30g Teil 1: T-448 bis T-453; 30g Teil 2: T-454 bis T-459; 30f Teil 1: T-460 bis T-463, Teil 2: T-464 bis T-467, Teil 3a: T-468, T-469, Teil 3b: T-499 bis T-501 | Admin: Rest zu T-427 |
| AP-31 | Team-Bereich übersichtlicher (E-107) | umgesetzt (1.13.0, 1.14.0, 1.17.0, 1.17.3), auf Staging geprüft | T-480 bis T-489, T-508, T-509 | – |
| AP-32 | Programm der Startseite in Kapiteln (E-106) | umgesetzt (1.12.0, 1.13.1, 1.13.3), auf Staging und Produktion geprüft | T-470 bis T-478 | – |
| AP-33 | Mails mit Kopfbild, Bilder austauschbar (E-108) | 33a (1.15.0) auf Staging und Produktion geprüft; 33b (1.16.0) auf Staging geprüft, öffentliche Seiten auf Produktion | T-490 bis T-498 | – |
| AP-34 | Härtetest vor dem Anmeldestart (E-109) | umgesetzt (1.17.2), auf Staging und Produktion geprüft | T-502 bis T-507 | – |
| AP-35 | Infoplakette bei Dozierenden (E-110) | abgeschlossen (1.18.0) | T-510 bis T-514 | – |
| AP-36 | Kliniklogo auf der Startseite (E-112) | umgesetzt (1.19.0), auf Staging und Produktion geprüft | T-518 bis T-521 | T-521 |
| AP-37 | Geschützte Dateien aus dem Branding-Repo (E-113) | abgeschlossen (1.19.0), auf Staging und Produktion geprüft | T-522 bis T-526 | – |
| AP-38 | Name, Farben und Farbbalken aus dem Branding-Repo (E-114) | abgeschlossen (1.20.0), auf Staging und Produktion geprüft | T-527 bis T-532 | – |

## Wie geprüft wird

Automatisch: `php tools/tests/lauf.php` (lokal und im Workflow „Prüfung“ bei jedem PR gegen MySQL 8.4). Die lokalen Ergebnisse unten stammen aus einer Arbeitsumgebung mit PHP 8.3 und MySQL 8.0 über den eingebauten PHP-Server (HTTP, kein HTTPS); sie ersetzen die Prüfung auf Staging nicht.

## AP-1 Grundgerüst und Auslieferung

### Geplante Prüfungen

```yaml
- {id: T-100, ap: AP-1, was: "Installer legt DB und ersten Betreiber an, sperrt sich danach (install.lock)", wie: "Installation auf Staging über /install (docs/betrieb.md Abschnitt 2); zweiter Aufruf von /install muss 404 liefern; var/install.lock liegt im Zielordner", status: "bestanden (Staging 2026-10-29)"}
- {id: T-101, ap: AP-1, was: "HTTPS und Sicherheits-Header", wie: "curl -sI https://<domain>/ – CSP, HSTS, X-Content-Type-Options, Referrer-Policy, X-Frame-Options vorhanden", status: "bestanden (Staging 2026-10-29)"}
- {id: T-102, ap: AP-1, was: "CSRF-Schutz", wie: "POST ohne/mit falschem Token wird abgelehnt", status: "lokal bestanden; auf Staging mit AP-4 (Formulare) erneut"}
- {id: T-103, ap: AP-1, was: "Sitzungen in eigener Ablage, Ablauf 30 min", wie: "eigener Sitzungsordner im Webspace; Ablauf nach Wartezeit prüfen", status: "teilweise: Ablage var/sitzungen auf Staging vorhanden; Ablauf nach 30 min offen (mit AP-5-Login prüfen)"}
- {id: T-104, ap: AP-1, was: "Ratenschutz", wie: "11-mal /health mit falschem Token → danach auch mit richtigem Token 404 für 10 min; nach Ablauf wieder 200", status: "lokal bestanden; über HTTP auf Staging offen (optional)"}
- {id: T-105, ap: AP-1, was: "Cron-Job läuft", wie: "Cron des Hosters ruft Job-Endpunkt auf; Zeitstempel letzter Lauf in der DB aktualisiert sich", status: "bestanden (Staging 2026-10-29, Cron per URL)"}
- {id: T-106, ap: AP-1, was: "Auslieferung per GitHub Actions (E-32)", wie: "Push auf main → Ordner staging aktualisiert, produktiv unverändert; Freigabeweg → Ordner produktiv; config.php, install.lock und Laufzeitordner bleiben in beiden Zielen unverändert (Prüfsumme vorher/nachher)", status: "Staging bestanden (2026-10-29); Produktion per Tag v1.0.0 bestanden (2026-11-02, T-347)"}
- {id: T-107, ap: AP-1, was: "Health-Endpunkt", wie: "GET /health mit Kopfzeile X-Health-Token oder ?token= liefert 200 und JSON (status ok, Schema ist = soll); ohne Token 404", status: "bestanden (Staging 2026-10-29)"}
- {id: T-108, ap: AP-1, was: "Wartungsmodus", wie: "var/wartung.lock per FTP anlegen → Startseite 503 mit Hinweisseite, /health meldet wartung: true, Team-Login weiter möglich (ab AP-5); Datei löschen → wieder 200", status: "bestanden ohne Login-Teil (Staging 2026-10-29); Login-Teil nach AP-5"}
- {id: T-109, ap: AP-1, was: "Botschutz des Hosters", wie: "Formular-POST per curl und per Browser; bei 403 beim Hoster klären (K-03)", status: "teilweise: curl-POST erreicht die App (kein Hoster-403); Browser-Formular mit AP-4"}
- {id: T-110, ap: AP-1, was: "Mehrere Hostnamen (E-27)", wie: "Aufruf über nicht erlaubten Host → Ablehnung; erlaubter Host → richtige Basis-URL in Links und Mails", status: "bestanden (Staging 2026-10-29; fremder Host vom Hoster mit 404 abgewiesen)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-100 | 2026-10-29 | claude-dev | lokal bestanden | `lauf.php` → „Installation abgeschlossen“, „Installer danach gesperrt (404)“, „zweite Installation per POST unmöglich“; falscher Schlüssel legt kein Konto an | – |
| T-101 | 2026-10-29 | claude-dev | lokal bestanden (Teil) | CSP mit Nonce (je Anfrage neu), nosniff, Referrer-Policy, X-Frame-Options, kein X-Powered-By | HSTS und HTTPS-Umleitung nur über HTTPS prüfbar → Staging |
| T-102 | 2026-10-29 | claude-dev | lokal bestanden | POST /install ohne Token → 403, mit falschem Token → 403 | – |
| T-103 | 2026-10-29 | claude-dev | lokal bestanden (Teil) | Ablage unter var/sitzungen; Aufräumen löscht nur Dateien älter als 40 min | Ablauf nach 30 min Leerlauf auf Staging prüfen |
| T-104 | 2026-10-29 | claude-dev | lokal bestanden (Bibliothek) | 9 Fehlversuche erlaubt, 10. sperrt, nach Sperrdauer frei; Merkmal ist Hash, keine IP | über HTTP auf Staging prüfen |
| T-105 | 2026-10-29 | claude-dev | lokal bestanden | /jobs?token=… → status ok, Auslöser url; cli/jobs.php → Exitcode 0, Auslöser cli; Mindestabstand je Job eingehalten, Zeitstempel bei jedem Aufruf | Cron beim Hoster offen |
| T-107 | 2026-10-29 | claude-dev | lokal bestanden | ohne/falsches Token 404; mit Token 200, JSON, Schema ist = soll | – |
| T-108 | 2026-10-29 | claude-dev | lokal bestanden (ohne Login) | wartung.lock → 503 mit Retry-After; /health meldet wartung: true; /team nicht 503; Jobs pausieren | Team-Login erst ab AP-5 |
| T-106 | 2026-10-29 | claude-dev | nicht bestanden (erster Lauf) | Lauf „Auslieferung“ nach Merge von 0.1.0: Prüfung grün (MySQL 8.4, 88 ok), Abgleich abgebrochen mit curl 9 vor jeder Übertragung | Zielpfad falsch (FTP-Login landet schon eine Ebene tiefer); in 0.1.1 relativ zum FTP-Login korrigiert, erneut prüfen |
| T-110 | 2026-10-29 | claude-dev | lokal bestanden | fremder Host → 421; weiterer Host aus dem Installer → 200; Groß-/Kleinschreibung und Port egal | Basis-URL in Mails erst mit AP-6 prüfbar |
| T-106 | 2026-10-29 | admin | Staging bestanden | Lauf „Auslieferung“ nach Merge von 0.1.1 grün; im Ordner staging liegen public/, lib/, seiten/, cli/, bootstrap.php, config.example.php, VERSION, Zustandsdatei | – |
| T-100 | 2026-10-29 | admin | bestanden | Installation über /install abgeschlossen; var/install.lock vorhanden; /install danach „Nicht gefunden“ (404, auch per curl bestätigt) | – |
| T-101 | 2026-10-29 | claude-dev | bestanden | `curl -sI https://test.winter-notfallsymposium.de/` → CSP mit Nonce, Strict-Transport-Security max-age=31536000, nosniff, Referrer-Policy, X-Frame-Options DENY, COOP/CORP, Permissions-Policy, kein X-Powered-By; http → https im Browser (admin) | Hoster setzt eigenes Cookie `_lcp` → in der Datenschutzerklärung (AP-2) erwähnen |
| T-107 | 2026-10-29 | admin, claude-dev | bestanden | ohne Token 404 (curl); mit Token JSON status ok, version 0.1.1, umgebung staging, schema ist 1 = soll 1 | – |
| T-105 | 2026-10-29 | admin | bestanden | Cron des Hosters per URL alle 5 min; /health zeigt jobs.letzter_lauf aktuell, letzter_ausloeser url, mit_fehler leer | – |
| T-108 | 2026-10-29 | admin | bestanden (ohne Login) | var/wartung.lock angelegt → Startseite „Wartung“; gelöscht → wieder Startseite | Login-Teil nach AP-5 |
| T-110 | 2026-10-29 | claude-dev | bestanden | `curl -H 'Host: fremd.example' https://test.winter-notfallsymposium.de/` → 404 vom Hoster (Anfrage erreicht die App nicht); erlaubter Host 200 | – |
| T-109 | 2026-10-29 | claude-dev | teilweise | `curl -X POST https://test.winter-notfallsymposium.de/` → 200 von der App, kein 403 vom Hoster | Formular-POST im Browser mit AP-4 |
| – | 2026-10-29 | claude-dev | bestanden | interne Dateien: /config.php und /.htaccess → 403, /lib/db_lib.php und /index.php direkt → 404, /assets/basis.css → 200 | – |

### Noch zu prüfen


1. T-106 Produktion: nach Merge Tag `v` + Inhalt von `VERSION` setzen (docs/betrieb.md Abschnitt 3) → Lauf nach `produktiv` grün; danach Einrichtung wie auf Staging (Datenbank, config.php mit eigenen Werten, Installer, Cron). Einmal mit falschem Tag prüfen, dass der Lauf vor der Übertragung abbricht (Tag danach löschen).
2. T-103: Ablauf der Sitzung nach 30 min Leerlauf – mit dem Team-Login aus AP-5 prüfen.
3. T-108: Team-Login während der Wartung – mit AP-5.
4. T-102 und T-109: Formular-POST im Browser – mit dem Anmeldeformular aus AP-4.
5. T-104 über HTTP (optional): elfmal `/health?token=falsch`, dann mit richtigem Token → 404; nach 10 min wieder 200.

## AP-2 Design-Mockups und öffentliche Seiten

### Geplante Prüfungen

```yaml
- {id: T-111, ap: AP-2, was: "Mockups vom Admin freigegeben", wie: "Freigabe im Chat/PR mit Datum festhalten", status: "bestanden (Freigabe 2026-10-29)"}
- {id: T-112, ap: AP-2, was: "Startseite auf Handy und Desktop", wie: "Browser-Prüfung 360 px, 768 px, 1280 px; kein horizontales Scrollen", status: "bestanden (lokal 390 und 1280 px; Staging vom Admin geprüft)"}
- {id: T-113, ap: AP-2, was: "Kontraste WCAG AA", wie: "Prüfwerkzeug (z. B. axe) auf Startseite und Anmeldeformular; Lila und Signalrot auf Nachtblau und Weiß", status: "bestanden (Kontraste berechnet, alle Paare AA); Prüfwerkzeug auf Staging optional"}
- {id: T-114, ap: AP-2, was: "Keine externen Ressourcen", wie: "Netzwerkanalyse im Browser: nur eigene Domain", status: "bestanden (automatischer Test lokal und im Prüf-Workflow; Netzwerkreiter auf Staging optional)"}
- {id: T-115, ap: AP-2, was: "Impressum, Datenschutz, Quelltext-Link erreichbar und pflegbar", wie: "Links in Fußzeile; Änderung durch Betreiber sichtbar", status: "teilweise: erreichbar und verlinkt; Pflege durch Betreiber mit AP-5"}
- {id: T-116, ap: AP-2, was: "Schriften und Logo korrekt ausgeliefert", wie: "Anton, Antonio, Tajawal, IBM Plex Mono laden lokal (woff2); Logo scharf auf Retina", status: "bestanden (lokal; Staging vom Admin geprüft)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-111 | 2026-10-29 | admin | bestanden | Mockups (Variante A) nach Kommentarrunde freigegeben: „Mockups sind freigegeben“; abgelegt in docs/mockups/ | Varianten B/C verworfen (E-36) |
| T-112 | 2026-10-29 | claude-dev | lokal bestanden | Startseite im Browser (Playwright) bei 390 px und 1280 px: kein horizontales Scrollen (scrollWidth = Breite), Menü auf dem Handy aufklappbar | 360 und 768 px auf Staging nachprüfen |
| T-113 | 2026-10-29 | claude-dev | bestanden | WCAG-Kontraste berechnet: Weiß/Nachtblau 16,8; Lila/Nachtblau 6,5; Lila/Fläche 5,6; Meta/Fläche 6,5; Nachtblau auf Lila 6,5; Nachtblau auf Grün 8,2; Rot/Nachtblau 5,5 – alle ≥ 4,5 | – |
| T-114 | 2026-10-29 | claude-dev | lokal bestanden | `lauf.php`: keine src/href auf fremde Hosts außer Quelltext-Link nach GitHub, CSS ohne externe Adressen | im Browser-Netzwerkreiter auf Staging bestätigen |
| T-115 | 2026-10-29 | claude-dev | teilweise | /impressum und /datenschutz 200, in der Fußzeile verlinkt; leer → Hinweis; gepflegter Text (Überschrift, mailto-Link) wird angezeigt | Bearbeiten durch Betreiber erst mit AP-5 |
| T-116 | 2026-10-29 | claude-dev | lokal bestanden | Anton, Antonio, Tajawal, IBM Plex Mono als WOFF2 von /assets/fonts (200), Logo als SVG (scharf in jeder Auflösung) | – |
| T-112, T-116 | 2026-10-29 | admin | bestanden | Staging nach Auslieferung von 0.2.0: Seite wird korrekt angezeigt | – |

### Noch zu prüfen


1. T-115: Impressum und Datenschutz durch den Betreiber bearbeiten, sobald AP-5 umgesetzt ist.

## AP-3 Team-Login, Programm und Veranstaltungs-Einstellungen

### Geplante Prüfungen

```yaml
- {id: T-120, ap: AP-3, was: "Zeitfenster mit freien, überlappenden Zeiten anlegbar", wie: "Zwei überlappende Zeitfenster anlegen, Darstellung prüfen", status: "lokal bestanden (Workshop-Termine und Station parallel im Block, Zeitraster und Liste in 3 Engines × 4 Breiten)"}
- {id: T-121, ap: AP-3, was: "Programm erscheint sofort auf der Startseite", wie: "Workshop-Termin ändern, Startseite neu laden", status: "lokal bestanden: Einstellungen sofort; Programm nach „Jetzt veröffentlichen“ (E-39: Speichern ≠ Veröffentlichen, vorher unverändert)"}
- {id: T-122, ap: AP-3, was: "Plätze nicht unter vergebene Plätze senkbar", wie: "Termin mit 3 Anmeldungen auf 2 Plätze setzen → Warnung, Überhang bleibt", status: "Prüfung vorhanden (Meldung am Feld, Löschen gesperrt), lokal nur mit 0 belegten Plätzen; Wirkung mit AP-4"}
- {id: T-123, ap: AP-3, was: "Anmeldezeitraum", wie: "Vor Start und nach Ende: Formular geschlossen mit Hinweis", status: "Einstellung vorhanden und geprüft (lokal); Wirkung auf das Formular mit AP-4"}
- {id: T-124, ap: AP-3, was: "Workshop-Limit und Pflicht einstellbar", wie: "Limit 1 setzen → zweiter Workshop abgelehnt; Pflicht an → Anmeldung ohne Workshop abgelehnt; beides aus → frei", status: "Einstellung vorhanden und geprüft (lokal); Wirkung mit AP-4"}
- {id: T-125, ap: AP-3, was: "Nachrück-Einstellungen wirken", wie: "Annahmefrist auf 1 h setzen → Angebot läuft nach 1 h ab; Grenze auf heute setzen → keine automatischen Angebote", status: "Einstellung vorhanden und geprüft (lokal); Wirkung mit AP-4"}
- {id: T-126, ap: AP-3, was: "Stichtage einstellbar (E-31)", wie: "Stichtage für Workshop, Essen, Storno getrennt setzen; Anzeige auf Startseite und in der Anmeldung stimmt", status: "Einstellung vorhanden und geprüft (lokal); Wirkung und Anzeige in der Anmeldung mit AP-4"}
- {id: T-127, ap: AP-3, was: "Alte Team-Konten übernommen", wie: "Migration 4 auf einem Stand mit team_konto: gleiche id, Rolle, ohne zweiten Faktor; team_konto entfernt", status: "lokal bestanden"}
- {id: T-128, ap: AP-3, was: "Einrichtungslink", wie: "Betreiber legt Konto an → Link einmal angezeigt; Passwort setzen; Link danach ungültig; nach 72 h abgelaufen; nur Hash gespeichert", status: "lokal bestanden"}
- {id: T-129, ap: AP-3, was: "Rollenwechsel nur mit eigenem Code (E-41)", wie: "falscher Code → abgelehnt; richtiger → Rolle geändert, Sitzung des Kontos beendet", status: "lokal bestanden"}
- {id: T-216, ap: AP-3, was: "Sperren und Sitzungen", wie: "gesperrtes Konto kommt nicht rein; eigenes Konto nicht sperrbar; letzter Betreiber bleibt", status: "lokal bestanden"}
- {id: T-217, ap: AP-3, was: "Ratenschutz Login", wie: "5 Fehlversuche für eine Adresse → gesperrt; unbekannte Adresse gleiche Meldung", status: "lokal bestanden"}
- {id: T-218, ap: AP-3, was: "Notweg Kommandozeile", wie: "cli/konto.php zweitfaktor/link", status: "lokal bestanden (nur wo eine Kommandozeile verfügbar ist)"}
- {id: T-220, ap: AP-3, was: "Notzugang im Browser (O-34)", wie: "falscher Schlüssel oder unbekannte Adresse → gleiche Meldung, nichts geändert; richtiger Schlüssel → zweiter Faktor zurückgesetzt, Link angezeigt, alte Sitzung beendet, Audit-Eintrag; nach 3 Fehlversuchen gesperrt", status: "lokal bestanden"}
- {id: T-221, ap: AP-3, was: "Bitwarden füllt den Code ein (auch in Firefox)", wie: "Code-Felder heißen totp; Browser-Durchlauf prüft Stichwort in id/Name auf jeder Seite; beim Admin: Firefox mit Bitwarden → Menü „Fill verification code“ am Code-Feld", status: "lokal bestanden (Durchlauf 855 ok; Gegenprobe mit altem Namen → 12 Fehler); beim Admin offen"}
- {id: T-222, ap: AP-3, was: "Veranstaltungs-Einstellungen speichern und prüfen", wie: "Startwerte gültig; ungültige Eingaben (Datum, Uhrzeit, Zahlenbereich, Auswahl, doppelte Liste, Ende vor Beginn, Stichtag oder Anmeldestart nach der Veranstaltung, Anmeldeschluss vor Start) abgelehnt und am Feld markiert, Eingabe bleibt stehen; Ortszeit ↔ UTC; Speichern ändert die Startseite sofort, Audit-Eintrag; ohne Login nicht speicherbar; im Browser alle drei Engines × 4 Breiten", status: "lokal bestanden"}
- {id: T-210, ap: AP-3, was: "Programmpunkt anlegen und prüfen", wie: "je Typ speichern; Pflichtfelder, Beginn ohne Ende, Ende vor Beginn, Termin mit 0 Plätzen abgelehnt und markiert; Felder, die der Typ nicht hat, geleert; Typwechsel blendet Felder aus; Kürzel-Vorschlag", status: "lokal bestanden"}
- {id: T-211, ap: AP-3, was: "Speichern ≠ Veröffentlichen", wie: "Speichern → Banner und Markierung, Startseite unverändert; Vorschau zeigt Arbeitsstand; Veröffentlichen → Startseite; Verwerfen stellt den Stand wieder her (auch Gelöschtes); Punkt ohne Uhrzeit blockiert Veröffentlichen", status: "lokal bestanden"}
- {id: T-212, ap: AP-3, was: "Ziehen und Termine", wie: "neuer Punkt ohne Uhrzeit oben hell-lila, auf „Fall #1“ ziehen → 19:15–19:45; Block verschieben nimmt Termine und Station mit; + Termin und Duplizieren (Anschluss, gleiche Dauer)", status: "lokal bestanden (Chromium und Firefox echtes Ziehen, WebKit mit ausgelösten Ereignissen)"}
- {id: T-213, ap: AP-3, was: "Dozierende und Fotos", wie: "anlegen, Punkten zuordnen, Foto hochladen → quadratisch 480 px, ohne Metadaten, unter /bild/ mit Cache; falscher Name → 404; Foto entfernen; verwaiste Fotos im Job aufraeumen", status: "lokal bestanden"}
- {id: T-214, ap: AP-3, was: "Programm auf der Startseite", wie: "Popups (Vortrag mit Dozierenden, Workshop mit Terminen, Bring, Zettel) öffnen, ✕ und Escape schließen; Zeitraster ab 760 px, Liste darunter; Inhalte escaped; keine fremden Adressen", status: "lokal bestanden (Bildschirmfotos der Popups angesehen)"}
- {id: T-215, ap: AP-3, was: "Test-Beispieldatensatz", wie: "server/testdaten/beispieldaten.php lädt fehlerfrei und veröffentlicht vollständig (lauf.php); Browser-Durchlauf nutzt ihn", status: "lokal bestanden"}
- {id: T-219, ap: AP-3, was: "Alle Seiten im Browser-Durchlauf (R-12)", wie: "tools/browser/durchlauf.js: Chromium, Firefox, WebKit × 390/768/1024/1440 px; öffentliche Seiten, Login mit Einrichtung, Codes, Team-Reiter, Konto anlegen mit Auswahlfeld, Einrichtungslink, Ausloggen, Login mit Wiederherstellungscode; Auswahlfelder, Aufklapp-Elemente, Popups; kein Überstand, keine Konsolenfehler", status: "lokal bestanden (750 ok, 0 Fehler)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-127 bis T-129, T-216 bis T-220 | 2026-10-29 | claude-dev | lokal bestanden | `lauf.php` 194 ok, 0 Fehler; Browser-Durchlauf (R-12) 750 ok, 0 Fehler in Chromium 153, Firefox 155, WebKit 26.6 × 4 Breiten; Gegenproben: absichtlich zu breites Element → 27 Fehler, Konten-Tabelle ohne Kartenansicht → Fehler auf Handy und Tablet in allen Engines | Staging-Prüfung nach dem Merge; echtes iPhone als Stichprobe |
| T-212, T-201 | 2026-10-29 | claude-dev | lokal bestanden | Nachbesserung: Ziehen fügt zwischen zwei Punkte ein, nachfolgende rücken nach (Block mit Inhalt, Lücke stoppt; Bibliothekstest und Browser-Durchlauf „2 Punkte rücken“); Testmail unter Daten; Versionsanzeige; `lauf.php` 406 ok, 0 Fehler; Browser-Durchlauf 3009 ok, 0 Fehler | Staging: Ziehen mit der Maus, Testmail |
| T-120, T-121, T-210 bis T-215 | 2026-10-29 | claude-dev | lokal bestanden | `lauf.php` 271 ok, 0 Fehler; Browser-Durchlauf 1563 ok, 0 Fehler in Chromium, Firefox, WebKit × 4 Breiten (Programm-Pflege, Dozierende, Vorschau, Startseite mit Popups, Zeitraster und Liste); Bildschirmfotos angesehen, dabei Termintabelle, Kästchen und Skala korrigiert; Datums- und Zeitfelder in Chromium und Firefox nach Korrektur der Browser-Umgebung im deutschen Format (19:30, 20.01.2027) | Staging nach dem Merge |
| T-121, T-222 | 2026-10-29 | claude-dev | lokal bestanden | `lauf.php` 221 ok, 0 Fehler; Browser-Durchlauf 978 ok, 0 Fehler (Einstellungen: Fehler markiert, Speichern, Auswahl, neuer Ort auf der Startseite, in Chromium, Firefox, WebKit) | Staging nach dem Merge |

### Noch zu prüfen

#### Schritt 1 (nach Merge auf Staging)

1. `https://test.winter-notfallsymposium.de/einloggen` (oder Fußzeile → „Team“) mit dem Betreiber-Konto aus der Installation: Passwort eingeben → Seite zum Einrichten des zweiten Faktors mit QR-Code.
2. QR-Code mit der Authenticator-App scannen, Code eingeben → zehn Wiederherstellungscodes erscheinen. Im Passwortmanager speichern.
3. Team-Bereich öffnet sich; oben rechts stehen Name, Rolle und „Ausloggen“.
4. Ausloggen, wieder einloggen: Nach dem Passwort wird nur noch der Code gefragt. Den Code von eben gleich noch einmal eingeben → abgelehnt; den nächsten Code → drin.
5. „Team-Konten“ → zweites Konto (z. B. zweiter Betreiber) anlegen → Link kopieren, in einem privaten Fenster öffnen, Passwort setzen, zweiten Faktor einrichten.
6. Mit dem zweiten Konto „Team-Konten“ öffnen: als Admin → „Kein Zugriff“; als Betreiber → sichtbar.
7. Einmal mit einem Wiederherstellungscode einloggen → Hinweis „Übrig: 9“.
8. Notzugang (nur zum Ausprobieren, setzt den eigenen zweiten Faktor zurück): `https://test.winter-notfallsymposium.de/notzugang` → Installationsschlüssel aus der config.php und eigene Adresse → Link erscheint → Passwort neu setzen, zweiten Faktor neu einrichten. Danach den Installationsschlüssel in der config.php tauschen.

#### 0.3.1

1. T-221: In Firefox mit Bitwarden einloggen: Nach dem Passwort erscheint am Feld „Code“ das Bitwarden-Menü, und der Code lässt sich einfügen (Eintrag mit TOTP-Schlüssel in Bitwarden vorausgesetzt).

#### Schritt 2 (nach Merge auf Staging)

1. Team-Bereich → „Einstellungen“: Seite ansehen (es gibt kein Mockup dafür) und sagen, ob Aufbau und Texte passen.
2. Eine Kleinigkeit ändern (z. B. Kapazität), speichern → Startseite zeigt den neuen Wert.
3. Datums- und Zeitfelder in deinem Browser: Format TT.MM.JJJJ und 24-Stunden-Uhrzeit (in der Sandbox seit 0.5.0 in Chromium, Firefox und WebKit mit deutschem Format geprüft; WebKit unter Linux zusätzlich mit Sekunden, siehe betrieb.md 6).

#### Nachbesserung 0.8.1 (nach Merge auf Staging)

1. Fußzeile: steht „Version 0.8.1 · Staging“?
2. Team-Bereich → „Daten“ → Kasten „Mailversand“: Was steht bei „Eingerichtet“ und „Letzter Fehler“? Dann „Testmail an mich“ – die Meldung oben nennt entweder „angenommen“ oder den Fehler des Mailservers.
3. Programm: einen Punkt zwischen zwei andere ziehen → grüne Linie, danach rücken die folgenden Punkte nach.

#### Schritt 3 (nach Merge auf Staging)

1. Team-Bereich → „Programm“: Seite ansehen; leerer Plan mit Hinweis.
2. „Dozierende verwalten“ → eine Person mit Foto anlegen (nur mit Einverständnis, sonst ohne Foto).
3. „+ Programmpunkt“ → einen Vortrag mit Uhrzeit und der Person, einen Workshop-Block (z. B. 19:30–21:30) und einen Workshop mit zwei Terminen in dieser Zeit anlegen („Duplizieren“ ausprobieren). Startseite: noch unverändert, roter Banner im Team-Bereich.
4. Einen Punkt ohne Uhrzeit anlegen und am Griff ⋮⋮ an seine Stelle ziehen (Desktop, Maus) → Uhrzeit wird vorgeschlagen.
5. „Vorschau“ ansehen, dann „Jetzt veröffentlichen“ → Startseite zeigt das Programm. Popups antippen (Handy) und anklicken (Desktop), Zeitraster auf dem Desktop.
6. Auf einem echten iPhone oder iPad (Safari): Popup öffnen und schließen; das Ziehen ist dort nicht vorgesehen (Uhrzeit über die Felder).
7. Zum Schluss die Testeinträge löschen und veröffentlichen, oder stehen lassen, bis das echte Programm kommt.

## AP-4 Anmeldung, Einmal-Links, Warteliste und Nachrücken

### Geplante Prüfungen

```yaml
- {id: T-130, ap: AP-4, was: "Anmeldung mit Double-Opt-In", wie: "Anmelden, Bestätigungsmail, Link klicken → Status bestätigt; unbestätigte Anmeldung verfällt nach Frist und gibt den Platz frei", status: "lokal bestanden (HTTP: Mail mit Link, Klick bestätigt; Job löscht unbestätigte nach der Frist, Plätze gehen ans Nachrücken)"}
- {id: T-131, ap: AP-4, was: "Spamschutz", wie: "Honeypot gefüllt, Formular unter 4 s, ohne Proof-of-Work → stille Ablehnung mit gleicher Antwort", status: "lokal bestanden (Honigtopf, Formular unter 4 s, ohne gelöste Rechenaufgabe: gleiche Antwort, nichts angelegt)"}
- {id: T-132, ap: AP-4, was: "Wegwerfadresse abgelehnt", wie: "Anmeldung mit Domain aus wegwerfdomains.txt", status: "lokal bestanden (mailinator.com: gleiche Antwort, nichts angelegt)"}
- {id: T-133, ap: AP-4, was: "Pflichtfelder, Berufsgruppen und EFN", wie: "Ohne Berufsgruppe/Institution → Fehler; Sonstige zeigt Freitext; EFN-Feld nur bei Ärztin/Arzt sichtbar; leer erlaubt; falsche Prüfziffer → Fehler; gültige EFN → angenommen", status: "lokal bestanden (Felder am Feld markiert; EFN- und Sonstige-Feld im Browser je Berufsgruppe; EFN-Prüfziffer nach Luhn)"}
- {id: T-134, ap: AP-4, was: "Einmal-Link anfordern", wie: "Bekannte und unbekannte Adresse → gleiche Antwort, gleiche Dauer (±); Mail nur bei bekannter", status: "lokal bestanden (gleiche Antwort, Dauer innerhalb 0,3 s; Mail nur an bekannte Adresse)"}
- {id: T-135, ap: AP-4, was: "Einmal-Link: Ablauf und Einmalverwendung", wie: "Link zweimal öffnen; Link nach Ablauf öffnen", status: "lokal bestanden (zweiter Klick und abgelaufener Link: „Link abgelaufen“; bloßes Öffnen verbraucht nicht)"}
- {id: T-136, ap: AP-4, was: "Eigene Anmeldung ändern und stornieren", wie: "Workshop und Essen ändern, EFN nachtragen, dann stornieren; Mails kommen an", status: "lokal bestanden (Essen, Workshop-Termin, neue Adresse mit Bestätigung, Storno; Mails im Datei-Modus)"}
- {id: T-137, ap: AP-4, was: "Letzter Platz bei gleichzeitigen Anmeldungen", wie: "Skript mit 20 parallelen Anmeldungen auf 1 freien Platz → genau 1 Platz, 19 Warteliste", status: "lokal bestanden (20 Prozesse gleichzeitig: genau 1 Platz, 19 Warteliste)"}
- {id: T-138, ap: AP-4, was: "Nachrück-Angebot nach Storno", wie: "Storno eines Platzes → erste Person der Warteliste erhält Angebot per Mail; Annahme über Link → Platz; Platz ist währenddessen für andere gesperrt", status: "lokal bestanden (Angebot an die erste bestätigte Person, Platz bleibt reserviert, Annehmen mit Tausch-Bestätigung)"}
- {id: T-139, ap: AP-4, was: "Angebot läuft ab oder wird abgelehnt", wie: "Frist verstreichen lassen bzw. ablehnen → Angebot geht an die nächste Person; abgelaufene Person steht am Ende der Warteliste und hat eine Mail; Mails kommen an", status: "lokal bestanden (Ablauf per Job: Person ans Listenende, Mail; Ablehnen gibt den Platz frei)"}
- {id: T-140, ap: AP-4, was: "Grenze für automatisches Nachrücken", wie: "Symposium-Datum testweise auf in 10 Tagen setzen → Storno erzeugt kein Angebot, Team sieht offenen Platz zur manuellen Vergabe", status: "lokal bestanden (keine automatischen Angebote nach der Grenze); manuelle Vergabe durch das Team mit AP-5"}
- {id: T-141, ap: AP-4, was: "Überschneidende Termine gesperrt", wie: "Zwei Termine im selben Zeitfenster wählen → Ablehnung mit Hinweis", status: "lokal bestanden (Server lehnt ab; im Browser sofort gesperrt mit Grund)"}
- {id: T-142, ap: AP-4, was: "Token nur als Hash in der DB", wie: "Datenbank: Spalte enthält sha256, nicht den Link-Wert", status: "lokal bestanden"}
- {id: T-143, ap: AP-4, was: "Stichtage sperren Teilnehmende", wie: "Stichtag Workshop auf gestern setzen → Workshop-Änderung per Einmal-Link gesperrt mit Hinweis, Essen noch änderbar; Storno-Stichtag → Storno gesperrt", status: "lokal bestanden für Workshops (Knopf gesperrt mit Hinweis, Änderung abgelehnt); Essen und Storno gleich gebaut, auf Staging nachprüfen"}
- {id: T-144, ap: AP-4, was: "Stichtage sperren das Team nicht", wie: "Nach Stichtag ändert das Team Workshop und Essen einer Anmeldung; Audit-Eintrag", status: "lokal bestanden (Team ändert Essen nach dem Stichtag, Mail „vom Team“; Workshops ohne Limit und mit Überbuchen)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-144, T-155 bis T-159 | 2026-10-29 | claude-dev | lokal bestanden | `lauf.php` 455 ok, 0 Fehler (Team-Bibliothek: anlegen, überbuchen, Tausch, Angebot, Entfernen mit Nachrücken, Daten, Liste, Aufgaben, CSV, Statistik, Rolle, Hosts, Absender; HTTP: alle Seiten, Person anlegen/ändern ohne und mit Mail, nach dem Stichtag, Einmal-Link, Export, Texte, Protokoll, Storno); Browser-Durchlauf 3765 ok, 0 Fehler mit allen neuen Reitern, ausgewählter Person, Termin, Person anlegen | Staging |
| – | 2026-10-29 | admin | bestanden | Mailversand auf Staging: Mails kommen an | – |
| T-130 bis T-143 | 2026-10-29 | claude-dev | lokal bestanden | `lauf.php` 342 ok, 0 Fehler (Regeln, Bestätigung, Links, Tausch, Nachrücken, Fristen, Paralleltest, HTTP-Ablauf); Browser-Durchlauf 2376 ok, 0 Fehler in Chromium, Firefox, WebKit × 4 Breiten (Formular mit Sicherheitsprüfung, Mail, Bestätigen, Deine Anmeldung, Workshops und Daten ändern, Angebot mit Tausch-Bestätigung, Ausloggen, Team-Liste); Bildschirmfotos angesehen | Staging mit echtem Mailversand |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Mailversand einrichten: in der `config.php` auf Staging den Abschnitt `mail` aus `config.example.php` übernehmen und Host, Benutzer und Passwort des Postfachs `anmeldung@` eintragen (Werte nur dort). Team-Bereich → Übersicht: Die rote Meldung „Mailversand nicht eingerichtet“ ist weg.
2. Team-Bereich → Einstellungen: „Anmeldung ab“ auf heute setzen (für den Test), „Bestätigungsfrist“ ansehen. Startseite: grüner Knopf „Jetzt anmelden“, in der Navigation „Anmelden“.
3. Mit einer eigenen Adresse anmelden (ÄrztIn mit EFN, ein Workshop). Die Mail kommt an (auch Spam-Ordner prüfen) und der Link bestätigt die Anmeldung. Danach „Deine Anmeldung“: Essen ändern, Workshop wechseln – je eine Mail.
4. Abmelden (Ausloggen), dann „Deine Anmeldung“ → „Link schicken“ mit deiner Adresse → Link kommt; mit einer unbekannten Adresse kommt nichts.
5. Auf dem iPhone (Safari) dasselbe Formular einmal absenden (Sicherheitsprüfung rechnet im Browser).
6. Zum Schluss stornieren und „Anmeldung ab“ wieder auf den echten Start (25.11.2026 00:00) stellen.

## AP-4b Konten für Teilnehmende

### Geplante Prüfungen

```yaml
- {id: T-145, ap: AP-4b, was: "Konto beim Anmelden und nachträglich", wie: "Anmeldung mit „Konto anlegen“ → Bestätigung → Login zeigt Anmeldung; Anmeldung ohne Konto → Einmal-Link → Konto anlegen → Anmeldung im Profil", status: "lokal bestanden (Häkchen → nach dem Link Konto + Passwort festlegen; „Konto anlegen“ aus „Deine Anmeldung“; Anmeldung verknüpft)"}
- {id: T-146, ap: AP-4b, was: "Konto ohne Symposium-Anmeldung", wie: "Konto nur mit Newsletter anlegen; später Anmeldung aus dem Profil heraus", status: "lokal bestanden (/konto/neu mit Spamschutz, Bestätigung, Passwort; Anmelden mit Konto ohne zweite Bestätigung); Newsletter mit AP-7"}
- {id: T-147, ap: AP-4b, was: "E-Mail-Änderung mit Bestätigung", wie: "Neue Adresse eintragen → alte bleibt gültig bis Bestätigung; nach Bestätigung gehen Mails an die neue; Newsletter zieht mit", status: "lokal bestanden (Konto und Anmeldung ziehen mit); Newsletter mit AP-7"}
- {id: T-148, ap: AP-4b, was: "Login, Passwort vergessen, Ratenschutz, kein 2FA-Zwang", wie: "Falsches Passwort n-mal → Sperre; Reset-Link einmalig; Login ohne zweiten Faktor möglich", status: "lokal bestanden (Login unter /einloggen und im Kasten, Ratenschutz wie Team, Passwort-vergessen-Link einmalig, kein zweiter Faktor; Team im Kasten → zweiter Faktor)"}
- {id: T-149, ap: AP-4b, was: "Profil übernimmt Berufsgruppe/Institution, Konto löschen", wie: "Werte aus der Anmeldung im Profil, Änderung wirkt auf die Anmeldung; Konto löschen → Login weg, Anmeldung nach Regel E-24/O-21", status: "lokal bestanden (Profil aus der Anmeldung, Änderung wirkt auf beide; Löschen mit Wahl: Anmeldung behalten oder stornieren, Admin 2026-10-29)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-145 bis T-149 | 2026-10-29 | claude-dev | lokal bestanden | `lauf.php` 398 ok, 0 Fehler (Konten ohne und mit Anmeldung, Bestätigung, Login, Verknüpfung, neue Adresse, Löschen mit Wahl, Aufräumen; HTTP: alle Wege inkl. Team im Kasten); Browser-Durchlauf 3009 ok, 0 Fehler (Konto anlegen, Passwort vergessen, Login im Kasten, Mein Konto, Profil) in 3 Engines × 4 Breiten | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Testdaten laden (Team-Bereich → Daten). Auf „Deine Anmeldung“ im Kasten „Einloggen“ mit `lea@example.org` und dem Test-Passwort aus `server/testdaten/beispieldaten.php` einloggen → Leas Anmeldung, in der Navigation „Mein Konto“.
2. Ausloggen. Mit einer eigenen Adresse anmelden und „Konto anlegen“ ankreuzen → Link in der Mail → Passwort festlegen (mindestens 10 Zeichen) → Ausloggen → unter `/einloggen` mit Adresse und Passwort einloggen.
3. „Passwort vergessen?“ ausprobieren: Mail kommt, Link setzt ein neues Passwort.
4. Als Team unter „Deine Anmeldung“ im Kasten einloggen → es geht weiter zum Code aus der App.
5. „Mein Konto“ → „Konto löschen“: einmal mit „Anmeldung behalten“ (Anmeldung bleibt in der Team-Liste, Spalte Konto „nein“).

## AP-5 Team-Bereich

### Geplante Prüfungen

```yaml
- {id: T-150, ap: AP-5, was: "Login ohne zweiten Faktor verweigert", wie: "Konto ohne TOTP/Passkey → nach Passwort Zwang zur Einrichtung, kein Zugriff", status: "lokal bestanden (mit AP-3 vorgezogen)"}
- {id: T-151, ap: AP-5, was: "TOTP", wie: "Einrichten per QR, Code gültig, Wiederholung desselben Codes abgelehnt", status: "lokal bestanden (mit AP-3 vorgezogen)"}
- {id: T-152, ap: AP-5, was: "Passkey", wie: "Registrieren und anmelden auf Handy und Desktop", status: offen}
- {id: T-153, ap: AP-5, was: "Wiederherstellungscodes", wie: "Login mit Code; Code danach ungültig", status: "lokal bestanden (mit AP-3 vorgezogen)"}
- {id: T-154, ap: AP-5, was: "Rollen", wie: "Admin ruft Konten-, Betreiber-Einstellungs- und Rechtstext-Seiten auf → verweigert", status: "im Code: Betrieb und Team-Konten nur Betreiber, Rechtstexte unter „Texte“ nur Betreiber, Rollen nur Betreiber; mit einem Admin-Konto auf Staging durchklicken"}
- {id: T-155, ap: AP-5, was: "Statistik-Seite stimmt", wie: "Alle Kennzahlen (Workshops, Warteliste, offene Angebote, Essen, Berufsgruppen, Institutionen, EFN-Quote, Newsletter, Konten) gegen SQL-Abfragen prüfen; Diagramme und Export je Ansicht", status: "lokal bestanden (Kennzahlen gegen SQL, Filter Berufsgruppe; Balken und Verlauf als SVG, Tabellenansicht)"}
- {id: T-156, ap: AP-5, was: "Export", wie: "CSV öffnet in Excel korrekt (UTF-8 mit BOM, Umlaute); CME-Liste enthält nur Name und EFN", status: "lokal bestanden (Semikolon, UTF-8 mit BOM, Formeln entschärft; CME-Liste nur ÄrztInnen mit Name, Berufsgruppe, EFN – Kammerformat mit AP-10); in Excel beim Admin offen"}
- {id: T-157, ap: AP-5, was: "Audit-Protokoll", wie: "Änderung durch Team erzeugt Eintrag mit Zeit, Konto, Art", status: "lokal bestanden (Team-Änderungen mit Konto, Exporte, Texte; Seite „Protokoll“ mit Filter und Suche)"}
- {id: T-158, ap: AP-5, was: "Betreiber-Einstellungen: Hostnamen und Absender", wie: "Zweiten Hostnamen und Absender anlegen → Mails tragen den gewählten Absender; Host wird akzeptiert (T-110)", status: "lokal bestanden (Host hinzufügen, abschalten, Haupt-Host; Absender aus der Einstellung vor config.php); Absender auf Staging mit Testmail prüfen"}
- {id: T-159, ap: AP-5, was: "Konten der Teilnehmenden im Team-Bereich", wie: "Konto suchen, mit Anmeldung verknüpfen, Reset auslösen, sperren → Login verweigert", status: "lokal bestanden (Personen: Filter „Mit Konto“, Passwort-Link, sperren, löschen mit Wahl, Rolle vergeben mit Code und Einrichtungslink)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-150, T-151, T-153 | 2026-10-29 | claude-dev | lokal bestanden | RFC-6238-Prüfwerte; Einrichtung per QR; derselbe Code kein zweites Mal; Wiederherstellungscode genau einmal | Passkey (T-152) mit AP-5 |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Testdaten laden (Betrieb → Testdaten). Übersicht: Kennzahlen, „Zu erledigen“, Workshop-Termine, Essen.
2. Personen: nach „paula“ suchen, auswählen → Angebot sichtbar; „Platz geben“ → Nachfrage zum Tausch → bestätigen. Eine Person mit „+ Person anlegen“ anlegen (deine Adresse) → Mail kommt.
3. Workshops: den vollen Termin WS 02 20:30 öffnen → Teilnehmende und Warteliste; „Platz geben“ fragt nach dem Überbuchen.
4. Statistik: Zahlen plausibel, Filter Berufsgruppe; jede CSV einmal in Excel öffnen (Umlaute, Spalten).
5. Texte: Sticker auf der Startseite ändern; Impressum und Datenschutz eintragen (nur als Betreiber sichtbar).
6. Mit einem Admin-Konto (nicht Betreiber): „Betrieb“ und „Team-Konten“ fehlen, unter „Texte“ fehlen Impressum und Datenschutz (T-154).
7. Betrieb: Absender ansehen, „Testmail an mich“.

## AP-6 Mailversand und Rundmails

### Geplante Prüfungen

```yaml
- {id: T-160, ap: AP-6, was: "SMTP-Versand über den Hoster", wie: "Testmail an eigene Adresse; Verbindung innerhalb 5 s", status: "offen: Testmail und Mailing auf Staging (Mailversand an sich geht, Admin 2026-10-29)"}
- {id: T-161, ap: AP-6, was: "Prioritäten", wie: "Rundmail an 100 Adressen einreihen, danach Anmeldung → Bestätigung geht vor der Rundmail raus", status: "lokal bestanden (Rundmail über dem Limit wartet, zwei Bestätigungen gehen sofort raus)"}
- {id: T-162, ap: AP-6, was: "Tageslimit", wie: "Limit testweise auf 5 setzen, 8 Mails einreihen → 5 heute, 3 morgen", status: "lokal bestanden (Limit 5: Mailing über anmeldung@ 4 heute, Rest morgen; newsletter@ Limit 3 eigenes Kontingent)"}
- {id: T-163, ap: AP-6, was: "Wiederholung bei Fehler", wie: "SMTP-Passwort kurz falsch → Mail bleibt in der Warteschlange, Versand nach Korrektur", status: "lokal bestanden seit AP-4 (Wiederholungen 5/30/120/360 min); auf Staging nicht nötig"}
- {id: T-164, ap: AP-6, was: "Inhalt nach Versand geleert", wie: "DB-Zeile nach Versand ohne Empfänger und Text", status: "lokal bestanden (Zeilen ohne Empfänger und Text; Mailings stehen nur als Verweis in der Warteschlange)"}
- {id: T-165, ap: AP-6, was: "Zustellbarkeit", wie: "Testmails an Gmail, GMX, Web.de, Outlook; SPF/DKIM/DMARC pass in den Kopfzeilen; Spamscore (mail-tester.com)", status: "teils: DKIM und DMARC „pass“ in einer Mail von Staging (2026-12-26), SPF-Eintrag seit 2026-12-26 gesetzt und im DNS geprüft; Mail von Produktion mit SPF, DKIM und DMARC „pass“; offen beim Admin: mail-tester.com, Gmail, GMX/Web.de, Outlook"}
- {id: T-166, ap: AP-6, was: "Rundmail-Filter und Testversand", wie: "Filter je Workshop-Termin und Berufsgruppe zählt richtig; Testversand nur an sich selbst", status: "lokal bestanden (Auswahl Termin, Berufsgruppe, ohne Essen zählt richtig; Testmail nur an die eigene Adresse)"}
- {id: T-167, ap: AP-6, was: "Editor, Bilder, Vorschau", wie: "Bild hochladen (verkleinert, eingebettet per Content-ID), Knopf und Platzhalter einfügen, HTML bereinigt (keine Skripte, fremden Bilder, javascript:), Vorschau ohne Skripte", status: "lokal bestanden (Bibliothek, HTTP, Browser in drei Engines)"}
- {id: T-168, ap: AP-6, was: "Planen, Abbrechen, Archiv", wie: "geplant → Job startet zum Zeitpunkt; Planung aufheben; Rest abbrechen; Empfängerliste im Archiv, nach 14 Monaten gelöscht; kopieren", status: "lokal bestanden"}
- {id: T-169, ap: AP-6, was: "Team-Mails", wie: "Einladung beim Anlegen per Mail (oder Link anzeigen); Passwort vergessen für Team-Konten mit Link über /einrichten", status: "lokal bestanden"}
- {id: T-253, ap: AP-6, was: "Tageslimit als Zahl (Fehler aus AP-6)", wie: "4 Mails am Tag verschickt, Grenze 360 → Rundmail geht trotzdem raus (vorher als Text verglichen: blieb liegen)", status: "lokal bestanden (Regressionstest)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-161 bis T-164, T-166 bis T-169 | 2026-10-30 | claude-dev | lokal bestanden | `lauf.php` 515 ok, 0 Fehler (Mailings: bereinigen, Auswahl, Limits je Postfach, Vorrang der Bestätigungen, Inhalt beim Versand, Storno dazwischen, Planen, Job, Abbrechen, Archiv-Löschfrist, Bilder; HTTP: Seiten, Hochladen, Vorschau-Richtlinie, Empfängerzahl, Testmail, Senden, Archiv; Team-Einladung und Passwort vergessen); Browser-Durchlauf 4227 ok, 0 Fehler (Mailings-Reiter, Entwurf, Archiv in allen Breiten; Editor: Platzhalter, Knopf, Bild hochladen, HTML-Ansicht, Empfängerzahl, Speichern, Vorschau) | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Optional: in der `config.php` auf dem Server im Abschnitt `mail` den Eintrag `newsletter` mit Benutzer und Passwort von newsletter@ ergänzen (Vorlage `config.example.php`). Ohne ihn gehen Mailings über anmeldung@.
2. Betrieb: Kasten „Mailversand“ zeigt beide Postfächer; Absender ansehen.
3. Testdaten laden. Mailings: „Anfahrt und Parken“ (gesendet) öffnen → Empfängerliste, Vorschau. Den Entwurf „WS 01 Atemweg: Raumänderung“ öffnen, Text ändern, Bild hochladen, „Testmail an mich“ → Mail in Gmail/GMX/Outlook ansehen (Bild, Knopf, Umlaute), Spam-Ordner prüfen.
4. Den Entwurf an „Alle Angemeldeten“ senden (Staging leitet alle Mails an die Umleitungsadresse um) → Mails kommen an, mit persönlichem Link.
5. Ein Mailing für in 5 Minuten planen → nach dem Cron-Lauf „Wird gesendet“ / „Gesendet“.
6. Team-Konten: ein Konto mit deiner zweiten Adresse anlegen → Einladung kommt. Beim Einloggen „Passwort vergessen?“ mit einer Team-Adresse → Link kommt (T-169).
7. T-165: Testmail an eine Adresse bei mail-tester.com (nur über Newsletter → „Einladen“, siehe T-434) → Ergebnis notieren.

## Rückmeldungen 2026-10-30 (E-51)

### Geplante Prüfungen

```yaml
- {id: T-225, ap: R-30.10., was: "Navigation und Einstieg", wie: "Gast: grüner Knopf „Anmelden“; erkannt (Link, Konto, Team): „Meine Anmeldung“; vor dem Anmeldestart Hinweis statt „Link per Mail“; Team eingeloggt auf öffentlichen Seiten nicht ausgeloggt; kein Team-Link in der Fußzeile", status: "lokal bestanden"}
- {id: T-226, ap: R-30.10., was: "Programm: Block-Zuordnung und Ziehen", wie: "Workshop/Station per Feld oder Ziehen auf die Blockmitte zuordnen, Hinweis bei Uhrzeit außerhalb, lösen, verwerfen; weiße Einfügemarke, „ans Ende“; ein Label „nicht veröffentlicht“", status: "lokal bestanden (Bibliothek, HTTP, Browser mit simuliertem Ziehen); Ziehen mit der Maus auf Staging prüfen"}
- {id: T-227, ap: R-30.10., was: "Texte: CommonMark-Teilmenge, Werkzeugleiste, Bilder", wie: "Überschriften, Listen, fett/kursiv mit * und _, Backslash, Trennlinie, nur eigene Bilder; Werkzeugleiste schreibt Markdown; Bild hochladen erscheint auf der Startseite", status: "lokal bestanden"}
- {id: T-228, ap: R-30.10., was: "Zweiter Faktor per E-Mail-Code", wie: "erstes Einloggen: Wahl App/E-Mail; Code per Mail einrichten; später kommt der Code automatisch; einmal gültig, 10 min, nur Hash; Wiederherstellungscode geht; Abschalten nur mit App; Mein Konto zeigt den Abschnitt", status: "lokal bestanden; Zustellung auf Staging prüfen"}
- {id: T-229, ap: R-30.10., was: "Protokoll: Rechte, Ausblenden, Filter", wie: "Admin sieht keine Sicherungs-/Konto-Einträge anderer und keine ausgeblendeten; Betreiber blendet aus und ein (selbst protokolliert); Filter-Knöpfe mit Anzahl", status: "lokal bestanden"}
- {id: T-230, ap: R-30.10., was: "Einstellungen gesperrt", wie: "Felder zuerst gesperrt, „Entsperren“ zeigt sie, nach dem Speichern wieder gesperrt", status: "lokal bestanden"}
- {id: T-231, ap: R-30.10., was: "Einheitlicher Bestätigungsdialog (Entwurf C)", wie: "jede Nachfrage als Dialog: grün/rot/lila, mittig auf dem Desktop, auf dem Handy von unten, Escape und Abbrechen schließen, Absenden wie vorher; ohne JavaScript Aufklappen", status: "lokal bestanden (Browser: Verwerfen, Senden, Testdaten laden; alle Auslöser öffnen und schließen)"}
- {id: T-232, ap: R-30.10., was: "Kleinigkeiten", wie: "Kicker über Titel mit Umlaut ohne Überlappung; Rolle neben Name mittig; Statistik ohne Kachel „EFN angegeben“; Programmpunkt löschen neben Speichern", status: "lokal bestanden (Bildschirmfotos angesehen)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-225 bis T-232 | 2026-10-30 | claude-dev | lokal bestanden | `lauf.php` 562 ok, 0 Fehler (CommonMark-Teilmenge, Block-Zuordnung, E-Mail-Code, Protokoll-Sichtbarkeit; HTTP: Navigation mit Team-Login, Einstieg vor dem Start, Sperre, Text-Bild, Login mit Mail-Code, Mein Konto, Protokoll als Admin/Betreiber, Programm-Löschknopf); Browser-Durchlauf 4089 ok, 0 Fehler (Dialog mittig und von unten, Station auf Block ziehen, Werkzeugleiste Texte, Einstellungen entsperren) | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Als Gast die Startseite öffnen: grüner Knopf „Anmelden“, kein „Team“ unten. Als Team eingeloggt auf „Meine Anmeldung“ klicken: Name und „Team-Bereich“ bleiben oben.
2. Einstellungen: Seite ist gesperrt; „Entsperren“, etwas ändern, speichern → wieder gesperrt. Anmeldestart testweise in die Zukunft setzen → „Anmelden“ zeigt „Anmeldung noch nicht möglich“; danach zurückstellen.
3. Programm: einen Workshop auf die Mitte eines Workshop-Blocks ziehen (grün umrandet) → zugeordnet; einen Punkt ganz ans Ende ziehen; „Verwerfen“ zeigt den roten Dialog.
4. Texte: mit der Werkzeugleiste fett setzen, ein Bild in „Merke“ einfügen, speichern, Startseite ansehen; danach wieder entfernen.
5. Mein Konto: „Einstellungen ändern“ → „Jedes Mal einen Code per E-Mail schicken“ (Passwort). Ausloggen, einloggen → Code kommt per Mail, damit einloggen.
6. Protokoll: Filter-Knöpfe; einen Eintrag ausblenden; mit einem Admin-Konto prüfen, dass er fehlt.
7. Die Dialoge auf dem Handy ansehen (z. B. Mailing „An … senden“): von unten, Knöpfe untereinander.

## Rückmeldungen 2026-10-30 (2) (E-53)

### Geplante Prüfungen

```yaml
- {id: T-233, ap: R-30.10.-2, was: "Programmpunkt löschen", wie: "Dialog mittig (Desktop) bzw. von unten (Handy); „Ja, löschen“ löscht", status: "lokal bestanden (Browser in allen drei Engines)"}
- {id: T-234, ap: R-30.10.-2, was: "Ziehen mit Maus und Finger", wie: "Linie mittig zwischen zwei Einträgen, unter einem Block unter dem ganzen Block; Ziehen mit dem Finger auf Handy/Tablet; kein Feld „ans Ende“", status: "lokal bestanden (Maus in allen Engines; Finger mit Zeiger-Ereignissen vom Typ touch); auf echtem Handy auf Staging prüfen"}
- {id: T-235, ap: R-30.10.-2, was: "Termine entfernen", wie: "neue Zeile: „Entfernen“ nimmt sie sofort weg; gespeicherte: „entfernen“ anhaken und speichern (nicht bei vergebenen Plätzen)", status: "lokal bestanden"}
- {id: T-236, ap: R-30.10.-2, was: "Dozierende je Termin", wie: "nichts gewählt = wie Workshop; abweichend gewählt wird gespeichert, veröffentlicht, beim Verwerfen wiederhergestellt; Startseite „mit …“", status: "lokal bestanden"}
- {id: T-237, ap: R-30.10.-2, was: "Vorträge und Fallbesprechungen in Blöcken", wie: "Zuordnen per Feld oder Ziehen; Zeitraster und Handy-Liste zeigen sie; im Block keine Verschiebung der Hauptspur; Block nimmt sie beim Verschieben mit", status: "lokal bestanden"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-233 bis T-237 | 2026-10-30 | claude-dev | lokal bestanden | `lauf.php` 609 ok, 0 Fehler (Fallbesprechung im Block, Vortrag ohne Zuordnung bleibt draußen, Punkt im Block schiebt die Hauptspur nicht, Block nimmt Zugeordnete mit, Verwerfen; Dozierende je Termin: laden, prüfen über Zeilen-Schlüssel, speichern, veröffentlichen, verwerfen); Browser-Durchlauf 4542 ok, 0 Fehler (Löschen-Dialog mittig und wirksam, Einfügelinie, Ziehen mit der Maus in allen Engines, Finger-Ziehen auf dem Handy, Termin-Zeile entfernen, abweichende Dozierende im Editor und im Popup, Fallbesprechung im Zeitraster und in der Handy-Liste) | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Programm: einen Punkt öffnen → „Programmpunkt löschen“ → Dialog in der Mitte, „Ja, löschen“ löscht (danach „Verwerfen“).
2. Auf dem Handy oder Tablet einen Punkt am Griff ⋮⋮ mit dem Finger ziehen: Linie erscheint, Loslassen setzt die Zeit.
3. „Paupanza“ (FB 01) auf die Mitte von „Maus Atemweg“ ziehen → steht im Block; Startseite-Vorschau zeigt ihn im Zeitraster.
4. Workshop öffnen: „+ Termin“, dann bei der neuen Zeile „Entfernen“; bei einem Termin unter „Dozierende“ eine andere Person wählen, speichern → Vorschau zeigt „mit …“ beim Termin.

## Editor, ein Konto, Navigation, Löschfrist (E-54)

### Geplante Prüfungen

```yaml
- {id: T-238, ap: E-54, was: "Ein Editor überall", wie: "Texte, Programm-Beschreibung, Kurzbio, Listen-Beschreibung und Mailings mit demselben Editor; fett/kursiv schalten an und aus; nummerierte Liste; gespeichert wird bereinigtes HTML (Skripte, fremde Bilder, http-Links entfernt)", status: "lokal bestanden"}
- {id: T-239, ap: E-54, was: "Ein Konto für alles", wie: "Team-Login gilt auch für Meine Anmeldung und Mein Konto; Team-Mitglied meldet sich mit eigenem Konto an (gleich bestätigt); Ausloggen beendet alles; Rolle angehoben → nächster Login richtet zweiten Faktor ein", status: "lokal bestanden"}
- {id: T-240, ap: E-54, was: "Personen-Menü", wie: "ausgeloggt „Einloggen“; eingeloggt Name, Meine Anmeldung, Mein Konto, Team-Bereich (nur Team), Ausloggen; auf dem Handy im Menü; eingeloggt kein Login-Feld auf Meine Anmeldung", status: "lokal bestanden"}
- {id: T-241, ap: E-54, was: "Team-Navigation Variante A", wie: "sechs Bereiche, Unterseiten angehängt; Team-Konten und Betrieb nur für Betreiber; alte Adresse /team/profil führt zu /konto", status: "lokal bestanden (Bildschirmfotos angesehen)"}
- {id: T-242, ap: E-54, was: "Löschfrist für Konten", wie: "14 Monate ohne Login: Erinnerung 30 Tage vorher (einmal), Löschung frühestens 30 Tage nach der Erinnerung, Login setzt zurück, Team-Konten ausgenommen, Anmeldung bleibt", status: "lokal bestanden (mit vorgestellter Uhr)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-238 bis T-242 | 2026-10-30 | claude-dev | lokal bestanden | `lauf.php` 629 ok, 0 Fehler (Bereiniger: fett/kursiv, Skripte, Attribute, Links, Listen, Klartext, Inline, Bilder, Abschnitte; Löschfrist mit vorgestellter Uhr; HTTP: Team-Navigation, Personen-Menü, Mein Konto für Team, eingeloggt ohne Login-Feld, Team-Mitglied meldet sich an, Ausloggen beendet alles, Rolle angehoben → zweiter Faktor, Programm-Beschreibung bereinigt); Browser-Durchlauf 5268 ok, 0 Fehler (Editor: Fett an und aus, nummerierte Liste, Titel mit Editor; Mailing-Editor; alle Bereiche und Unterseiten in allen Breiten; Personen-Menü; Mein Konto und Zwei-Faktor für Team) | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Einloggen: oben rechts dein Kürzel mit Menü (Meine Anmeldung, Mein Konto, Team-Bereich, Ausloggen).
2. Team-Bereich: sechs Bereiche, Unterseiten hängen darunter; jede Seite einmal anklicken.
3. Mein Konto: Kasten „Team-Konto“ → „Zwei-Faktor einstellen“ öffnet die Einstellungen.
4. Meine Anmeldung: kein Login-Feld mehr; „Jetzt anmelden“ (sobald die Anmeldung offen ist) meldet dich mit deinem Konto an.
5. Texte: im Untertitel ein Wort markieren, „B“ → fett, noch einmal „B“ → wieder normal; im Infokasten „1. Liste“ ausprobieren; speichern und Startseite ansehen.
6. Programm und Dozierende: Beschreibung bzw. Kurzbio mit dem Editor schreiben, Vorschau ansehen.
7. Ausloggen über das Menü → überall ausgeloggt.
8. Datenschutzerklärung: Löschfrist für Konten (14 Monate ohne Login, Erinnerung 30 Tage vorher) und Newsletter ergänzen.

## Passkeys (E-55)

### Geplante Prüfungen

```yaml
- {id: T-243, ap: E-55, was: "Passkey anlegen", wie: "Mein Konto: Name, Passwort, „Passkey hinzufügen“ → Gerät fragt Fingerabdruck/PIN → Passkey in der Liste; ohne UV, mit fremdem Ursprung, fremder rpId, zusätzlichem COSE-Feld oder Punkt außerhalb der Kurve abgelehnt", status: "lokal bestanden (Software-Authenticator; Chromium mit simuliertem Gerät)"}
- {id: T-244, ap: E-55, was: "Einloggen mit Passkey", wie: "Login-Seite „Mit Passkey einloggen“ → ohne Passwort eingeloggt; Team direkt im Team-Bereich (ersetzt Passwort und zweiten Faktor); zurückgelaufener Zähler, veränderte Signatur, fremder Ursprung abgelehnt", status: "lokal bestanden; mit echtem Handy/Laptop auf Staging prüfen"}
- {id: T-245, ap: E-55, was: "Passkey als einziger zweiter Faktor (Team)", wie: "erster Team-Login: Passkey als erste Wahl → Wiederherstellungscodes; letzter zweiter Faktor nicht entfernbar; Zurücksetzen durch Betreiber entfernt die Passkeys", status: "lokal bestanden"}
- {id: T-246, ap: E-55, was: "Passkeys verwalten", wie: "umbenennen, entfernen (Dialog), Anzeige „zuletzt benutzt“; Konto gelöscht → Passkeys weg", status: "lokal bestanden"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-243 bis T-246 | 2026-10-30 | claude-dev | lokal bestanden | `lauf.php` 668 ok, 0 Fehler (Bibliothek mit Software-Authenticator: ES256 und RS256 anlegen und einloggen, Herausforderung einmalig und je Konto, ohne UV, fremder Ursprung, fremde rpId, veränderte Signatur, Zähler zurück, COSE mit privatem Teil, Punkt außerhalb der Kurve abgelehnt, keine IP-Adresse; Team: Passkey als zweiter Faktor, letzter nicht entfernbar, Zurücksetzen entfernt Passkeys; HTTP: Login-Seite, Mein Konto, Anlegen nur mit Passwort, ohne CSRF abgelehnt, Anlegen und Einloggen über den Endpunkt, erster Team-Login mit Passkey und Codes, Team-Login nur mit Passkey); Browser-Durchlauf 5289 ok, 0 Fehler (Chromium: simuliertes Gerät mit Fingerabdruck – anlegen, ausloggen, mit Passkey einloggen; Firefox und WebKit: Knopf sichtbar; Seiten in allen Breiten) | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging, mit echten Geräten

Lokal geprüft mit einem Software-Authenticator und Chromium mit simuliertem Gerät. Nicht geprüft: echte Geräte (iPhone/Safari, Android, Windows Hello, Passwortmanager) – das geht nur auf Staging.

1. Einloggen mit Passwort → Mein Konto → Passkeys: Name „Handy“, Passwort, „Passkey hinzufügen“ → das Handy fragt nach Fingerabdruck/Gesicht → Passkey steht in der Liste.
2. Ausloggen → Einloggen → „Mit Passkey einloggen“ → Fingerabdruck → du bist ohne Passwort und ohne Code im Team-Bereich.
3. Dasselbe am Laptop (Windows Hello, Touch ID oder Passwortmanager wie Bitwarden).
4. Einen Passkey umbenennen und entfernen; den letzten zweiten Faktor zu entfernen muss abgelehnt werden, solange keine App und kein E-Mail-Code an sind.
5. Ein neues Team-Konto anlegen und beim ersten Login „Passkey“ wählen → danach erscheinen die Wiederherstellungscodes.

## Export xlsx und PDF (E-56, O-35)

### Geplante Prüfungen

```yaml
- {id: T-247, ap: E-56, was: "Excel-Datei", wie: "jeder der sieben Exporte als xlsx: Kopfzeile Lila, fixiert, mit Filter; Datum als Datumszelle, Zahlen als Zahl; Text mit = bleibt Text (keine Formel); öffnet in Excel und LibreOffice", status: "lokal bestanden (LibreOffice und openpyxl); Excel auf Staging"}
- {id: T-248, ap: E-56, was: "PDF im Branding", wie: "Teilnehmende (quer, ohne E-Mail), je Termin, Wartelisten, Essen, CME, Statistik: Logo, Anton/Antonio/Tajawal/Plex Mono, Umlaute, Stand und Filter, Seitenzahlen, Vertraulich-Hinweis; lange Listen über mehrere Seiten mit Kopfzeile", status: "lokal bestanden (Seiten angesehen)"}
- {id: T-249, ap: E-56, was: "Liste je Termin für Dozierende", wie: "je Termin eine Seite mit Ort, Leitung, Belegung; ohne E-Mail, ohne Unterschriftenspalte; auch leere Termine; einzeln unter Workshops", status: "lokal bestanden"}
- {id: T-250, ap: E-56, was: "Knöpfe und Protokoll", wie: "Statistik: je Liste CSV, Excel, PDF (Newsletter ohne PDF); Workshops-Termin und Newsletter-Liste; Download mit richtigem Dateinamen und Typ; Export mit Format im Protokoll; ohne zip-Erweiterung kein Excel-Knopf", status: "lokal bestanden"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-247 bis T-250 | 2026-10-30 | claude-dev | lokal bestanden | `lauf.php` 686 ok, 0 Fehler (xlsx: Zip mit Mappe, Blatt, Stilen; Kopf fixiert mit Filter; Text nie Formel, Steuerzeichen entfernt, Zahl und Datum als Zahl; Blattname ohne verbotene Zeichen; PDF: Teilnehmende ohne E-Mail mit Seitenzahl, je Termin eine Seite mit Belegung ohne E-Mail, leere Liste mit Hinweis, 120 Zeilen über mehrere Seiten ohne Verlust, Filter im Kopf; Newsletter ohne PDF; HTTP: Formate, Typen, Dateinamen, Protokoll); Browser-Durchlauf 5316 ok, 0 Fehler (Knöpfe in Statistik, Download von PDF und xlsx in Chromium, Firefox und WebKit; Seiten in allen Breiten); PDFs als Bild angesehen, xlsx in LibreOffice und openpyxl geöffnet | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Team → Statistik → Export: je Liste **Excel** herunterladen und in Excel öffnen. Erwartet: Kopfzeile lila, beim Scrollen fest, Filterpfeile; Datumsspalte als Datum sortierbar; Umlaute richtig.
2. Je Liste **PDF** öffnen (am Rechner und am Handy) und eine Seite drucken. Erwartet: Logo, Schriften wie auf der Website, Stand und Seitenzahlen, keine abgeschnittenen Spalten; Teilnehmende quer.
3. Team → Workshops → einen Termin wählen → **PDF**. Erwartet: eine Seite mit Ort, Leitung, Belegung und den Namen, ohne E-Mail – so, wie die Dozierenden sie bekommen sollen.
4. Team → Protokoll: die Exporte stehen mit Format („als PDF“, „als Excel“) drin.
5. Rückmeldung, falls Breiten, Reihenfolge oder Inhalt der Listen anders gewünscht sind.

## AP-7 Newsletter

### Geplante Prüfungen

```yaml
- {id: T-170, ap: AP-7, was: "Newsletter Double-Opt-In", wie: "Ohne Bestätigung kein Eintrag in der Liste; mit Bestätigung Einwilligung mit Zeit und Fassung gespeichert", status: "lokal bestanden (unbestätigt kein Versand; Bestätigung mit Zeitpunkt und Fassung, Wortlaut gespeichert; Link gilt einmal)"}
- {id: T-171, ap: AP-7, was: "Abmeldung", wie: "Abmeldelink und List-Unsubscribe → sofort ausgetragen, ohne Login", status: "lokal bestanden (Abmeldelink und List-Unsubscribe mit One-Click per POST ohne Login, Person sofort gelöscht); in Gmail/Outlook auf Staging prüfen"}
- {id: T-172, ap: AP-7, was: "Mehrere Listen mit eigenem Absender", wie: "Eintrag in eine Liste, Versand an die andere → keine Mail; Absender je Liste stimmt", status: "lokal bestanden (Abgemeldete bekommen nichts; Absendername der Liste im From)"}
- {id: T-173, ap: AP-7, was: "Verzahnung mit Symposium-Anmeldung", wie: "Häkchen gesetzt → nach Bestätigung in Liste; nicht gesetzt → nicht in Liste", status: "lokal bestanden (Häkchen: nach Bestätigung der Anmeldung eigene Bestätigungsmail, vorher nichts)"}
- {id: T-174, ap: AP-7, was: "Versand über Tage", wie: "Liste größer als Tageslimit → Rest am Folgetag, Protokoll zeigt Fortschritt", status: "lokal bestanden (Mailing an Listen über die Warteschlange mit Tageslimit wie in AP-6)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-170 bis T-174 | 2026-10-30 | claude-dev | lokal bestanden | `lauf.php` 599 ok, 0 Fehler (Bibliothek: Listen, Anfrage, Bestätigen, Versand an zwei Listen mit List-Unsubscribe, Abmelden, Verwalten, Aufräumen, Häkchen bei der Anmeldung, CSV; HTTP: /newsletter mit Spamschutz, Bestätigen nur per Knopf, Verwalten, One-Click-Abmelden, Team-Reiter, Einladen, Löschen, Export, Empfängerart im Editor); Browser-Durchlauf 4371 ok, 0 Fehler (Newsletter-Seiten in allen Breiten, Reiter Newsletter, Empfängerart im Editor) | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Startseite unten „Newsletter bestellen“ → beide Listen wählen, eigene Adresse, Einwilligung → Bestätigungsmail kommt; Link öffnen, „Bestätigen“.
2. Team → Newsletter: du stehst bestätigt in beiden Listen; Zahlen stimmen; CSV öffnen.
3. Mailings → Neues Mailing → Empfänger „Newsletter-Listen“, beide Listen → Testmail an mich und senden: Mail kommt einmal, Absendername der Liste, unten „Abmelden oder Listen ändern“.
4. In Gmail oder Outlook den Knopf „Abbestellen“ neben dem Absender nutzen → im Team-Bereich bist du weg.
5. Anmeldung mit Häkchen „Newsletter“ → nach der Bestätigung der Anmeldung kommt eine eigene Newsletter-Bestätigung.
6. Datenschutzerklärung (Texte) um den Newsletter ergänzen.

## AP-8 Kaneo-Instanz

Entfallen (E-15); T-180 bis T-184 gestrichen.

## AP-9 Abschluss und Datenschutz (E-59)

### Geplante Prüfungen

```yaml
- {id: T-200, ap: AP-9, was: "Automatische Anonymisierung", wie: "Anmeldung ohne Konto, Veranstaltung länger als 14 Monate her → vom Job geleert (Name, Adresse, Institution, EFN, Links, Mailing-Empfänger); Berufsgruppe und Plätze bleiben; mit Konto bleibt sie; vor 13 Monaten noch nicht (E-24, E-59)", status: "lokal bestanden"}
- {id: T-201, ap: AP-9, was: "Backup und Wiederherstellung", wie: "Team-Bereich → Daten: Sicherung anlegen, Daten ändern, wiederherstellen → alter Stand zurück, Stand davor gesichert; unvollständige oder neuere Sicherung abgelehnt; Herunterladen nur mit Code (E-47)", status: "lokal bestanden; auf Staging offen"}
- {id: T-223, ap: AP-9, was: "Testdaten laden (E-47)", wie: "nur Staging/Entwicklung; ersetzt Programm, Anmeldungen, Einstellungen durch den Beispieldatensatz, Team-Konten bleiben, vorher Sicherung", status: "lokal bestanden; auf Staging offen"}
- {id: T-224, ap: AP-9, was: "Mail-Umleitung auf Staging (E-47)", wie: "mail.umleiten_an gesetzt → Mail an diese Adresse, Empfänger im Betreff", status: "lokal bestanden; auf Staging offen"}
- {id: T-202, ap: AP-9, was: "Gesamttest", wie: "Ablauf Anmeldung → Konto anlegen → Änderung → Stichtag → Storno → Nachrück-Angebot → Annahme → Rundmail → Anwesenheit → Zertifikat mit zwei Testpersonen (eine mit, eine ohne Konto)", status: "lokal bestanden (Bibliothek: lauf.php Abschnitt T-202); im Browser auf Staging offen"}
- {id: T-203, ap: AP-9, was: "Checkliste Anmeldestart", wie: "Konzept Abschnitt 9 vollständig abgehakt", status: offen}
- {id: T-204, ap: AP-9, was: "Repo frei von Interna (R-10)", wie: "Suche im Repo nach Kontonamen, IPs, Pfaden, Postfachnamen vor dem Umschalten auf öffentlich", status: "bestanden 2026-10-31: keine IPs, Zugangsdaten oder Postfach-Logins (auch nicht in der Git-Geschichte); Name des Hosters und Bezüge auf die frühere Organisation (Konto, Kaneo-Adresse, privates Repo) entfernt (Admin 2026-10-31); Ordnerpfade in betrieb.md bleiben (Admin: „nicht schlimm“); in der Git-Geschichte stehen die alten Texte weiter"}
- {id: T-260, ap: AP-9, was: "Sicherung 8× täglich mit Staffelung", wie: "Job alle 3 Stunden; behalten alle der letzten 3 Tage, bis 7 Tage eine je Tag, bis 14 Tage eine je 3 Tage, bis 28 Tage eine je Woche; von Hand nach 90 Tagen; zweiter Lauf löscht nichts; automatische ohne Protokolleintrag", status: "lokal bestanden; auf Staging: Cron läuft, Liste unter Daten wächst"}
- {id: T-261, ap: AP-9, was: "CME-Nachweise", wie: "beim Leeren nur anwesende, bestätigte ÄrztInnen einer Veranstaltung mit Fortbildungspunkten abgelegt (Name, EFN, Datum, VNR, Punkte, Kammer); nach 10 Jahren gelöscht; Kasten und Export nur für Betreiber, Admin bekommt 404", status: "lokal bestanden"}
- {id: T-262, ap: AP-9, was: "Protokoll kürzen", wie: "Einträge älter als 14 Monate gelöscht, Logins älter als 90 Tage", status: "lokal bestanden"}
- {id: T-263, ap: AP-9, was: "Textvorschlag Datenschutzerklärung", wie: "docs/datenschutz-vorschlag.md gegen die Fristen im Code geprüft; Platzhalter füllen, Text unter Texte → Datenschutz einfügen", status: "Vorschlag liegt vor; Prüfung und Einfügen durch den Admin"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-200 bis T-202, T-260 bis T-263 | 2026-10-31 | claude-dev | lokal bestanden | `lauf.php` 792 ok, 0 Fehler (Sicherungsplan mit Zeitpunkten über 60 Tage, von Hand nach 90 Tagen, stabiler zweiter Lauf, Job legt an und räumt auf; Anmeldung ohne Konto nach 14 Monaten geleert, mit Konto und nach 13 Monaten nicht; CME-Nachweis nur für die anwesende Ärztin, nach 10 Jahren gelöscht; Protokoll und Logins gekürzt; Gesamtablauf mit zwei Personen: Anmeldung ohne und mit Konto, Warteliste, Änderung mit Angebot und Annahme, Stichtag, Storno, Rundmail, Anwesenheit, Zertifikat auch im Konto-Rückblick; HTTP: Kasten CME-Nachweise, Export nur für Betreiber); Browser-Durchlauf 6042 ok, 0 Fehler (Seite Daten mit Sicherungsplan und CME-Kasten) | Staging |
| T-201, T-223, T-224 | 2026-10-29 | claude-dev | lokal bestanden | `lauf.php` 362 ok, 0 Fehler (Sicherung und Wiederherstellung, kaputte und neuere Sicherung, Mail-Umleitung, HTTP: Herunterladen mit Code, Testdaten laden und zurück); Browser-Durchlauf 2550 ok, 0 Fehler mit Seite „Daten“ in 3 Engines × 4 Breiten | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Nach dem Ausrollen einige Stunden warten, dann Team → Verwaltung → Daten: In „Vorhandene Sicherungen“ stehen Einträge mit Anlass „automatisch“ etwa alle 3 Stunden. Erwartet: keine Einträge „Sicherung angelegt“ im Protokoll für diese.
2. Unter Daten steht der Kasten „CME-Nachweise“ (0 Nachweise). Mit einem Admin-Konto (nicht Betreiber) ist die Seite Daten nicht erreichbar.
3. `docs/datenschutz-vorschlag.md` lesen, Platzhalter in eckigen Klammern füllen (Verantwortlicher, Hoster, Kammer, Aufsichtsbehörde), prüfen lassen und unter Kommunikation → Texte → Datenschutz einfügen.
4. T-202 im Browser (optional, Testdaten): zwei Testpersonen nach dem Ablauf in T-202 durchspielen – eine mit, eine ohne Konto.
5. T-203: Checkliste Anmeldestart (Konzept Abschnitt 9) vor dem 25.11. abhaken.

#### Sicherung und Testdaten (nach Merge auf Staging)

1. In der `config.php` auf Staging unter `mail` den Eintrag `'umleiten_an' => '<deine Adresse>'` ergänzen (nur Staging).
2. Team-Bereich → „Daten“ → „Sicherung anlegen“: Die Sicherung erscheint in der Liste.
3. „Testdaten laden“ → Startseite zeigt das Beispielprogramm, „Anmeldungen“ zeigt Lea, Paula und Tom. Eine Test-Anmeldung über `/anmelden` schicken: Die Mail kommt an deine Adresse, im Betreff steht der eigentliche Empfänger.
4. Die Sicherung „vor dem Laden der Testdaten“ mit deinem Code wiederherstellen → alter Stand ist zurück.
5. Eine Sicherung mit Code herunterladen; die Datei verschlüsselt ablegen oder löschen (personenbezogene Daten).

## AP-10 Teilnahme und Zertifikate (E-57)

### Geplante Prüfungen

```yaml
- {id: T-190, ap: AP-10, was: "Anwesenheit erfassen", wie: "Team → Teilnahme auf dem Handy: suchen, filtern, „nicht erschienen“ beim Symposium und je Workshop, „doch da“; Standard anwesend (E-42); Audit-Eintrag", status: "lokal bestanden (Browser auf dem Handy, HTTP, Protokoll)"}
- {id: T-191, ap: AP-10, was: "Kein Zertifikat ohne Anwesenheit", wie: "Nicht erschienen → nicht freischaltbar, kein Download; nachträglich „nicht erschienen“ → Download gesperrt; doch da → wieder möglich", status: "lokal bestanden"}
- {id: T-192, ap: AP-10, was: "PDF-Inhalt und Darstellung", wie: "Entwurf C: Name mit Umlauten, EFN (ohne Berufsgruppe), Vorträge, besuchte Workshops, Punkte, Kammer, VNR, Unterschrift (PNG), Nummer; öffnet in Acrobat, Browser, Handy; zu Hause druckbar", status: "lokal bestanden (pdftotext, Seite als Bild angesehen); Acrobat, Handy und Druck auf Staging"}
- {id: T-193, ap: AP-10, was: "Freischaltung und Mail", wie: "Freischalten (einzeln oder alle, erst ab dem Veranstaltungstag) → Mail „Deine Teilnahmebescheinigung ist da“ mit Link; vor Freischaltung kein Download; zurücknehmen", status: "lokal bestanden"}
- {id: T-194, ap: AP-10, was: "CME-Export", wie: "Export enthält nur anwesende ÄrztInnen mit Name und EFN", status: "lokal bestanden"}
- {id: T-195, ap: AP-10, was: "Zertifikat nicht fälschbar über fremden Link", wie: "Download nur mit eigener Sitzung (Einmal-Link oder Konto) und nur das eigene; ohne Sitzung Weiterleitung; Team-Vorschau nur für das Team, unbekannte ID → 404", status: "lokal bestanden"}
- {id: T-251, ap: AP-10, was: "Unterschriftenliste", wie: "PDF alle (mit Berufsgruppe) und nur ÄrztInnen (EFN als Code 128 *EFN*, ohne EFN Feld fürs Etikett), Sortierung Nachname/Vorname/Berufsgruppe; Barcode mit Scanner lesbar", status: "lokal bestanden (Barcode mit zxing gelesen); mit dem Scanner vor Ort offen"}
- {id: T-252, ap: AP-10, was: "Unterschrift als Bild", wie: "PNG/JPG hochladen, Vorschau, entfernen; anderes Format abgelehnt; in der Sicherung enthalten", status: "lokal bestanden"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-192 | 2026-10-31 | claude-dev | lokal bestanden | Fußzeile der Teilnahmebescheinigung: Beispiel-PDF als Bild angesehen – „Teilnahme vom Team erfasst · Nr.“ links, Adresse rechtsbündig in derselben Zeile, beides grün; langer Kammer-Hinweis eine Zeile darüber; `lauf.php` 793 ok, 0 Fehler (mit Beispieldatensatz aus drei Veranstaltungen); Browser-Durchlauf 6168 ok, 0 Fehler (Rückblick /fortbildungsabend-notfallmedizin in allen Breiten, Lea mit drei Zertifikaten) | Staging: Vorschau unter Teilnahme ansehen; Testdaten laden → drei Veranstaltungen |
| T-190 bis T-195, T-251 bis T-253 | 2026-10-30 | claude-dev | lokal bestanden | `lauf.php` 734 ok, 0 Fehler (Anwesenheit Standard, „nicht erschienen“ je Symposium und Workshop, Protokoll; freischalten erst ab dem Veranstaltungstag, alle mit je einer Mail, einzeln ohne Mail, nicht doppelt, zurücknehmen; nicht erschienen → kein Zertifikat, auch nachträglich; CME-Liste nur Anwesende; Code 128 Muster und Prüfzeichen; Zertifikat-PDF mit Name, Workshop, Punkten, Kammer, Leitung, ohne Berufsgruppe; Unterschriftenlisten; Unterschrift als Bild und in der Sicherung; Tageslimit als Zahl; HTTP: Seite, Navigation, Eintragen mit CSRF, Filter, Listen, Vorschau, nur Team, Upload und Ablehnung, Freischalten mit Mail, Download mit Sitzung, ohne Sitzung und nachträglich gesperrt); Browser-Durchlauf 5505 ok, 0 Fehler (Teilnahme in allen Breiten, auf dem Handy eintragen, Listen und Vorschau als PDF, Lea lädt ihr Zertifikat herunter); Zertifikat und Listen als Bild angesehen; Barcode mit zxing gelesen | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Team → Verwaltung → Einstellungen: unter „Veranstaltung“ Name und Auflage, unter „Fortbildungspunkte“ Punkte, Kategorie, Kammer und VNR, unter „Teilnahmebescheinigung“ den Namen unter der Unterschrift eintragen.
2. Team → Anmeldungen → Teilnahme: Unterschrift als PNG hochladen, dann „Vorschau mit Beispiel“ öffnen. Erwartet: Entwurf C, Unterschrift über der Linie, deine Angaben; am Rechner und am Handy öffnen und einmal zu Hause ausdrucken.
3. Unterschriftenliste „Nur ÄrztInnen“ herunterladen, ausdrucken und den Barcode mit dem Scanner der Kammer bzw. einem Handy-Scanner lesen. Erwartet: `*EFN*`.
4. Auf Staging das Veranstaltungsdatum kurz auf heute oder gestern setzen (Testdaten), eine Person als „nicht erschienen“ markieren, dann „Alle freischalten“. Erwartet: Mails an alle Anwesenden (Umleitung auf Staging), keine an die markierte Person; über den Link in der Mail das PDF unter „Meine Anmeldung“ herunterladen. Danach das Datum zurücksetzen.
5. Rundmails: ein Mailing an mehr als 4 Personen schicken. Erwartet: Es geht vollständig raus (Fehler im Tageslimit behoben, T-253).

## AP-11 Mehrere Veranstaltungen (E-58)

### Geplante Prüfungen

```yaml
- {id: T-254, ap: AP-11, was: "Migration der bestehenden Daten", wie: "Nach Migration 15 ist alles Bisherige Veranstaltung 1 (aktuell): Einstellungen, Startseiten-Texte, Programm, Anmeldungen, Plätze, Mailings, Unterschrift; nichts ändert sich für Teilnehmende", status: "lokal bestanden (Migration aus altem Stand)"}
- {id: T-255, ap: AP-11, was: "Veranstaltungen anlegen und wechseln", wie: "Team → Veranstaltungen: neue als Kopie (Einstellungen, Texte, Programm) oder leer; Kürzel geprüft; Auswahl im Kopf; alle Seiten zeigen die gewählte", status: "lokal bestanden"}
- {id: T-256, ap: AP-11, was: "Daten getrennt", wie: "Anmeldungen, Plätze (auch Symposium = Termin 0), Wartelisten, Einstellungen, Texte, Mailing-Empfänger, Statistik und Exporte je Veranstaltung; gleiche Adresse in zwei Veranstaltungen", status: "lokal bestanden"}
- {id: T-257, ap: AP-11, was: "Abschließen und aktuelle Veranstaltung", wie: "nur eine aktuell; abschließen sperrt Speichern, Anmeldung und Änderungen; Rückblick unter /<kürzel> ohne Anmeldung; Exporte und Zertifikate bleiben; Entwurf nicht öffentlich", status: "lokal bestanden"}
- {id: T-258, ap: AP-11, was: "Rückblick im Konto", wie: "Mein Konto → Deine Veranstaltungen mit Stand und Zertifikat (auch Vorjahr)", status: "lokal bestanden (Browser)"}
- {id: T-259, ap: AP-11, was: "Wiederkehrende und Bausteine", wie: "ohne Konto: „Link per Mail“ schickt „Daten übernehmen“, Formular vorausgefüllt; Veranstaltung ohne Essen bzw. ohne Fortbildungspunkte fragt nicht danach", status: "lokal bestanden"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-254 bis T-259 | 2026-10-31 | claude-dev | lokal bestanden | `lauf.php` 771 ok, 0 Fehler (Migration aus altem Stand mit Einstellung und Text; anlegen als Kopie, Kürzel-Prüfung, Programm kopiert und unveröffentlicht, Anmeldungen, Plätze, Einstellungen, Texte und Mailing-Empfänger getrennt, gleiche Adresse je Veranstaltung, Entwurf ohne Anmeldung, nur eine aktuelle, abschließen, neue aktuelle, Kürzel ändern, Entwurf löschen, Daten übernehmen per Link, Bausteine ohne Essen und Punkte, Konto mit zwei Veranstaltungen, Zertifikat einer abgeschlossenen; HTTP: Seite Veranstaltungen, anlegen, Kürzel „team“ abgelehnt, Auswahl im Kopf, Personen nur der gewählten, Entwurf nicht öffentlich, abschließen, Speichern abgewiesen, Rückblick ohne Anmeldung, Exporte, neue aktuelle auf der Startseite); Browser-Durchlauf 6042 ok, 0 Fehler (Rückblick /wintersymposium2026 in allen Breiten, Seite Veranstaltungen, Mein Konto mit Vorjahr und Zertifikat-Download) | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Nach dem Ausrollen: Startseite, Anmeldung und Team-Bereich sehen aus wie vorher; unter Verwaltung → Veranstaltungen steht „[Veranstaltung]“ (`wintersymposium2027`, aktuell). Das Kürzel bei Bedarf unter Einstellungen ändern.
2. `https://<domain>/wintersymposium2027` öffnet die Startseite der Veranstaltung.
3. Verwaltung → Veranstaltungen → „Neue Veranstaltung“ als Kopie anlegen (z. B. ein Journal-Club-Abend), oben in der Leiste wechseln, unter Einstellungen „Bausteine“ (ohne Essen, ohne Punkte) setzen, Programm anpassen. Erwartet: Die aktuelle Veranstaltung bleibt unverändert; der Entwurf ist unter seinem Kürzel nicht öffentlich.
4. Den Entwurf wieder löschen (oder für später behalten).
5. Optional mit Testdaten auf Staging: Testdaten laden → `/wintersymposium2026` zeigt den Rückblick; als Lea (Beispielkonto) unter „Mein Konto“ beide Veranstaltungen mit Zertifikaten.

## Kleinere Änderungen 0.21 bis 0.25 (E-62, E-66 bis E-68)

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| – | 2026-10-31 | claude-dev | lokal bestanden | 0.25.0 Startseite aus der Veranstaltung (E-68): Unit-Test Titelregel (ein Wort lila, sonst erstes Wort weiß); HTTP-Tests (Titel und Zeile aus der Veranstaltung, drei Kacheln aus den Einstellungen ersetzen die Infokästen, Bild im CME-Hinweis, Sticker, alte Seite leitet weiter, Admin sieht die Felder) – `lauf.php` 895 ok, 0 Fehler (nach Merge mit main). Stufe 2 (Startseite, Archiv, Einstellungen, Texte) 349 ok, Fotos gesehen (Einstellungen mit drei Kacheln, Titel mit Trennstrich). Stufe 3 (Navigation, CSS-Grundlage `.titel`): voller Lauf 8016 ok, 0 Fehler (3 Engines × 4 Breiten) | Admin: auf Staging Verwaltung → Einstellungen → Abschnitt Startseite; Kacheln prüfen (aus den alten Infokästen übernommen), speichern; Startseite: Zeile „[Marke] · Kurzname“, Titel aus dem Namen der Veranstaltung |
| – | 2026-10-31 | claude-dev | lokal bestanden | 0.23.1 Namen in Mails (E-67) und Übersicht ohne leere Zeitspalte: Unit-Tests (Team-Mail nennt die Reihe in Betreff, Kicker und Gruß, Anmeldungs-Mail die Veranstaltung; Name der Reihe als Einstellung; Absender der Bestätigungsmail ist die Veranstaltung) – `lauf.php` 858 ok, 0 Fehler. Personen-Menü mit Team-Bereich (HTTP-Test, Browser-Prüfung grün oben); Tabelle Variante B (Test auf Kennung und Streifen, Mail als Bild geprüft): 859 ok. Stufe 3 (Personen-Menü = Kopfleiste): voller Lauf 7851 ok, 9 Fehler – auf Team-Seiten war der Eintrag „Team-Bereich“ die aktuelle Seite, und deren lila Regel überschrieb das Grün (Reihenfolge im CSS); behoben, Nachtest Stufe 2 in allen drei Engines (Tablet, breiter Desktop, `WS_SEITEN=team-wechsler,person-menue`) 590 ok, 0 Fehler, Fotos gesehen | Admin: auf Staging „Passwort vergessen“ im Team-Bereich → Absender und Betreff „[Marke]“; Anmeldung ändern → Absender ist die Veranstaltung, Übersicht ohne leere Spalte; Betrieb → Absender → Feld „Name der Reihe“ |
| – | 2026-10-31 | claude-dev | lokal bestanden | 0.23.0 Mails im Erscheinungsbild und eigene Plätze im Programm (E-66): Unit-Tests (HTML aus dem Text mit Tabelle, Schildern, Knopf statt doppeltem Satz, Logo als Content-ID, Code groß, Textfassung unverändert) – `lauf.php` 830 ok, 0 Fehler. Mails als Bild geprüft (Bestätigung 680 px, Platzangebot 390 px). Stufe 2 (Startseite, Programm, Meine Anmeldung, Mailings) 434 ok, 0 Fehler; neue Prüfung „eigene Termine markiert“ in allen Breiten, Fotos gesehen. Stufe 3 (gemeinsame Teile: CSS, Mails): voller Lauf nach dem Merge mit main (0.23.0) 7860 ok, 0 Fehler (3 Engines × 4 Breiten) | Admin: auf Staging eine Anmeldung bestätigen und die Mail in Outlook, Gmail und am Handy ansehen (Logo, Tabelle, Knopf); eingeloggt die Startseite öffnen → eigene Termine markiert |
| – | 2026-10-31 | claude-dev | lokal bestanden | 0.21.5 Editor überall gleich: Unit-Tests (zentrale Leiste, Mail-Leiste mit Platzhaltern, einzeilig; Bild und Knopf in Programm-Beschreibung und Kurzbio; Aufräumen lässt Bild aus Kurzbio stehen) – `lauf.php` 826 ok, 0 Fehler. Stufe 2 (`WS_SEITEN=team-dozierende,team-mailing,team-newsletter,team-programm,team-startseite,team-texte,start,programm`, nur Team-Seiten mit Editor und Programm geändert, keine gemeinsamen Teile) 470 ok, 0 Fehler; Fotos gesehen (Programm-Editor mit voller Leiste) | Admin: Programmpunkt bearbeiten → Leiste mit Bild, Knopf, HTML; Bild einfügen, veröffentlichen, im Popup ansehen |
| – | 2026-10-31 | claude-dev | lokal bestanden | 0.21.4 Team-Bereich auf „Meine Anmeldung“: neuer HTTP-Test (Team-Konto mit eigener Anmeldung sieht den Team-Bereich); `lauf.php` 820 ok, 0 Fehler; Stufe 2 (`WS_SEITEN=deine-anmeldung,start-eingeloggt`, Kopfleiste auf einzelnen Seiten) 280 ok, 0 Fehler | Admin: auf Staging „Meine Anmeldung“ öffnen → grüner „Team-Bereich“ in der Leiste |
| – | 2026-10-31 | claude-dev | lokal bestanden | 0.21.3 Startseite erkennt Login ohne Ausgabepuffer: Fehler auf Staging nachgestellt (Testserver mit `output_buffering=0` → Startseite ausgeloggt); `lauf.php` ohne Fix 816 ok, 1 Fehler („Startseite erkennt das eingeloggte Team-Konto“), mit Fix 817 ok, 0 Fehler. Impressum/Datenschutz-Werkzeugleiste und Knopf-Bereinigung: 819 ok, 0 Fehler. Stufe 3 (Kopfleiste, Login/Sitzung): voller Browser-Durchlauf mit Stand 0.21.3 (Testserver ohne Ausgabepuffer) 6993 ok, 0 Fehler (3 Engines × 4 Breiten), Fotos gesehen (Texte mit Knopf und HTML, Startseite) | Admin: auf Staging eingeloggt aufs Logo klicken → Name oben rechts |
| – | 2026-10-31 | claude-dev | lokal bestanden | Stufung R-12 (E-62): Stufe 2 erprobt mit `WS_STUFE=2 WS_SEITEN=team-konten,team-statistik` – 211 ok, 0 Fehler in 50 s (Chromium, Handy und breiter Desktop, Fotos nur der gewählten Seiten); Stufe 1 `lauf.php` 817 ok, 0 Fehler. Stufe 3 nicht nötig (nur Prüfwerkzeug und Doku geändert) | – |
| – | 2026-10-31 | claude-dev | lokal bestanden | Knopf-Standard A: Bildschirmfotos (Team-Konten, Mein Konto, Dialoge) angesehen; `lauf.php` 817 ok, 0 Fehler; Browser-Durchlauf 6984 ok, 0 Fehler (3 Engines × 4 Breiten); aktiver Unterpunkt als lila Fläche, EFN-Zeile in der Kachel „Angemeldet“ entfernt | Staging: Knöpfe ansehen |

## AP-12 Team-Navigation und Rechte je Veranstaltung (E-60)

### Geplante Prüfungen

```yaml
- {id: T-264, ap: AP-12, was: "Admin nur für ausgewählte Veranstaltungen", wie: "Team-Konten → Veranstaltungen: „Nur ausgewählte“; Wechsler zeigt nur diese; ?va= einer fremden → 403; Anmeldung einer fremden per Nummer → 404; ohne Freischaltung Hinweis statt Team-Bereich; „Alle, auch künftige“ gibt alles frei", status: "lokal bestanden"}
- {id: T-265, ap: AP-12, was: "Betrieb nur für BetreiberInnen", wie: "Admin: Veranstaltungen, Team-Konten, Newsletter, Texte, Betrieb → 403; kein Reiter Betrieb, keine „Neue Veranstaltung“; Mailings ohne Newsletter-Listen; Newsletter-Export 404; Startseiten-Texte ja", status: "lokal bestanden"}
- {id: T-266, ap: AP-12, was: "Protokoll je Veranstaltung", wie: "Admin sieht nur Einträge seiner Veranstaltungen, keine ohne Veranstaltung (Konten, Logins); BetreiberIn mit Filter gewählt/alle/ohne; Spalte Veranstaltung", status: "lokal bestanden"}
- {id: T-267, ap: AP-12, was: "Veranstaltung löschen", wie: "falsches Kürzel abgewiesen; aktuelle nicht löschbar; mit Kürzel gelöscht samt Anmeldungen, vorher Sicherung „vor dem Löschen von …“", status: "lokal bestanden"}
- {id: T-268, ap: AP-12, was: "Wechsler und Reiter", wie: "Wechsler klappt auf, Eintrag wechselt; Reiter Übersicht, Anmeldungen, Programm, Mailings, Statistik, Verwaltung (Einstellungen, Startseite, Protokoll), Betrieb", status: "lokal bestanden (Browser)"}
- {id: T-269, ap: AP-12, was: "Personen-Menü und Team-Bereich grün", wie: "Kopf zum Lesen, Punkte mit Phosphor-Icons, ohne Team-Bereich, Hover-Ring; Team-Bereich grün in der Leiste", status: "lokal bestanden (Browser)"}
- {id: T-270, ap: AP-12, was: "Mein Konto nach Entwurf 7", wie: "Profil mit Rolle und Veranstaltungen, Deine Veranstaltungen, Newsletter; Einloggen und Sicherheit in einer Kachel; Teilnehmende mit Adresse ändern und Konto löschen", status: "lokal bestanden"}
- {id: T-271, ap: AP-12, was: "Stehende Kopfleiste", wie: "Desktop: Leiste bleibt oben beim Scrollen; Handy: beim Scrollen nach unten weg, „Menü“-Knopf öffnet das Menü", status: "lokal bestanden (Browser); auf echten Geräten offen"}
- {id: T-272, ap: AP-12, was: "Startseite erkennt Login (Fehler bis 0.19.1)", wie: "eingeloggt / öffnen → Personen-Menü statt „Einloggen“", status: "lokal bestanden; auf Staging offen"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-264 bis T-272 | 2026-10-31 | claude-dev | lokal bestanden | `lauf.php` 817 ok, 0 Fehler (Bibliothek: Ada nur für den Abend, Personen ohne fremde Konten, Liste „zuständig für“, Löschen nur mit Kürzel und Sicherung, Protokoll-Sichtbarkeit; HTTP: Startseite erkennt Login, Team-Konten → Veranstaltungen, Wechsler nur erlaubte, ?va= fremd 403, fremde Anmeldung 404, Betrieb-Seiten 403, Newsletter-Listen und -Export nur BetreiberInnen, Protokoll nur eigene Veranstaltung, Filter „ohne Veranstaltung“, Mein Konto mit Rolle, ohne Freischaltung Hinweis, Löschen mit falschem Kürzel und der aktuellen abgewiesen); Browser-Durchlauf 7006 ok, 0 Fehler (Chromium 2326, Firefox und WebKit 4680; Reiter, Wechsler, Personen-Menü, Team-Bereich grün, stehende Kopfleiste und Handy-„Menü“, Mein Konto, Adas Sicht); Bildschirmfotos angesehen | Staging; echte Geräte für die Kopfleiste |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Eingeloggt die Startseite öffnen (auch über das Logo). Erwartet: oben dein Personen-Menü, „Team-Bereich“ grün (T-272).
2. Auf dem Handy eine lange Seite nach unten scrollen. Erwartet: die Leiste verschwindet, rechts oben ein „Menü“-Knopf; nach oben scrollen bringt sie zurück. Am Rechner bleibt sie stehen.
3. Team-Bereich: Wechsler rechts neben dem Titel aufklappen und eine andere Veranstaltung wählen; Reiter „Betrieb“ ansehen.
4. Betrieb → Team-Konten: ein Test-Admin-Konto anlegen, unter „Veranstaltungen“ nur eine auswählen, mit dem Konto einloggen. Erwartet: nur diese Veranstaltung, kein Reiter Betrieb, im Protokoll nur ihre Einträge. Danach das Konto wieder sperren oder löschen.
5. Mein Konto ansehen (Team-Konto und, wenn möglich, ein Teilnehmenden-Konto).
6. Optional mit Testdaten: Betrieb → Veranstaltungen → eine abgeschlossene löschen (Kürzel eintippen). Erwartet: weg, unter Betrieb eine Sicherung „vor dem Löschen von …“.

## AP-13 Team-Konten und Meldungen (E-61)

### Geplante Prüfungen

```yaml
- {id: T-273, ap: AP-13, was: "Team-Konten: Menü je Zeile", wie: "je Zeile nur „Bearbeiten“; Menü mit Veranstaltungen, Rolle, Passwort-Link, zweiten Schritt zurücksetzen, Sperren; Veranstaltungen im Dialog, Menü schließt; Handy und Desktop", status: "lokal bestanden (Browser)"}
- {id: T-274, ap: AP-13, was: "Meldungen auffällig", wie: "Fehler rot, Hinweis lila, Erfolg grün, volle Fläche mit Icon; Fehlermeldung außerhalb des Bildschirms wird angescrollt", status: "lokal bestanden (Bildschirmfotos)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-273, T-274 | 2026-10-31 | claude-dev | lokal bestanden | `lauf.php` 817 ok, 0 Fehler; Browser-Durchlauf 6936 ok, 0 Fehler (Chromium 2308, Firefox und WebKit 4628; Team-Konten: ein Knopf je Zeile, Menü, Veranstaltungen im Dialog, Menü schließt – Handy und Desktop; Meldungen auf allen Seiten); Bildschirmfotos angesehen | Staging |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Betrieb → Team-Konten: bei einem Konto „Bearbeiten“ öffnen, „Veranstaltungen …“ wählen. Erwartet: Dialog, Menü zu.
2. Eine Fehlermeldung auslösen (z. B. in einer abgeschlossenen Veranstaltung speichern). Erwartet: rote Fläche mit Icon, gut sichtbar.

## AP-14 Review-Behebung 1: Sicherheit und schwere Bugs (E-63)

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-275 | 2026-10-31 | claude-dev | lokal bestanden | AP-14 (1) S-1: `lauf.php` (a) Team ändert Adresse bei Betreiber-Konto → Fehler, Konto und Anmeldung gleich; übrige Felder änderbar; (b) Meine Anmeldung → Fehler, kein Link, keine Mail; alter E-Mail-Link schreibt nicht ins Team-Konto; (c) Teilnehmenden-Konto zieht mit, Hinweis-Mail an die alte Adresse ohne neue Adresse, Protokoll ohne Adressen; `http_tests`: Feld schreibgeschützt (Team und Meine Anmeldung), POST mit fremder Adresse → Fehler. Ohne Behebung 9 Fehler (rot), mit Behebung grün | Hinweistext nach Rückfrage geändert (O-48) |
| T-276 | 2026-10-31 | claude-dev | lokal bestanden | AP-14 (2) B-1: Newsletter mit 3 Empfängern, Team-Rolle admin, `mail_senden_faellige(5)` → 3 gesendet, keine gelöscht; fremde Veranstaltung und Newsletter für Admin nicht sichtbar, `rm_laden` liefert die Zeile; Betreiber sieht Newsletter; fehlendes Mailing → Fehler mit Wiederholung. Ohne Behebung 4 Fehler | – |
| T-277 | 2026-10-31 | claude-dev | lokal bestanden | AP-14 (3) B-2/B-3: echtes Formular (`teil_workshopwahl.php`) gerendert und gesendet: (a) Team speichert nur den Namen → Warte-Eintrag mit altem „seit“ bleibt; (b) Termin frei, Teilnehmende speichert ohne Änderung → bleibt, Hinweis „fest wählen oder auf der Warteliste bleiben“; neue Warteliste auf freiem Termin weiter verboten; (c) abgewählt → weg. Ohne Behebung 4 Fehler | – |
| T-278 | 2026-10-31 | claude-dev | lokal bestanden | AP-14 (4) S-2: 11 Adressänderungen auf 11 Adressen → die 11. gesperrt; nur ein offener E-Mail-Link; gesperrt: übrige Daten gespeichert; 4 auf dieselbe Adresse → die 4. gesperrt; Konto ebenso; Mail beginnt mit „Hallo,“. Ohne Behebung 6 Fehler | Test im Plan korrigiert (11 statt 4) |
| T-279 | 2026-10-31 | claude-dev | lokal bestanden | AP-14 (5) B-5: `http_tests` Konto-Login und Team-Login: Storno → 303 auf /deine-anmeldung, /konto bzw. /team weiter erreichbar, „Eingeloggt als …“ mit Name im Personen-Menü. Ohne Behebung 2 Fehler | – |
| T-280 | 2026-10-31 | claude-dev | lokal bestanden | AP-14 (6) B-13: Vorlage nach 29 min da, nach 31 min weg; Eintrag ohne Zeitstempel ungültig; `http_tests`: Link „Daten übernehmen“ füllt das Formular, nach dem Absenden leer. Ohne Behebung 3 Fehler | – |
| T-281 | 2026-10-31 | claude-dev | lokal bestanden | AP-14 (7) Abschluss: `lauf.php` 889 ok, 0 Fehler; Browser-Durchlauf Stufe 3 (Arbeitspaket fertig, gemeinsames CSS): 8133 ok, 0 Fehler (Chromium 2691, Firefox 2713, WebKit 2729; je 4 Breiten), nach dem Merge mit main 0.23.2 erneut 8133 ok, 0 Fehler, `lauf.php` dann 892 ok; neu: Warte-Kästchen im Team-Modus (alle Breiten), Wanda auf freiem Termin (alle Breiten, Speichern behält den Eintrag), Storno mit Konto; Bildschirmfotos angesehen | erster Lauf: Wanda bekam vor ihrem Schritt ein Platzangebot (Nachrücken vor der Grenze) → Durchlauf setzt sie vorher zurück auf die Warteliste |

### Noch zu prüfen

#### Nach Merge auf Staging

1. Team-Bereich → Personen → eine eigene Anmeldung eines Team-Mitglieds öffnen (oder sich selbst anmelden). Erwartet: E-Mail-Feld grau und schreibgeschützt mit „Die Adresse eines Team-Kontos lässt sich hier nicht ändern …“.
2. Eine Test-Anmeldung mit Teilnehmenden-Konto unter Personen auf eine andere Adresse ändern. Erwartet: an die alte Adresse kommt „Deine Adresse … wurde geändert“; Protokoll (nur BetreiberIn sichtbar, Art Konten) „Konto N: Adresse vom Team geändert“.
3. Eine Person mit Warte-Eintrag unter Personen öffnen, nur das Essen ändern, speichern. Erwartet: Warteliste mit derselben Position (Workshops → Termin) wie vorher.
4. Mit Konto einloggen, eigene Test-Anmeldung stornieren. Erwartet: Meldung „storniert“, weiter eingeloggt, „Jetzt anmelden“.
5. Läuft ein Newsletter über mehrere Tage: während des Versands als Admin eine Aktion mit Mail auslösen (z. B. Einmal-Link senden). Erwartet: Der Newsletter-Fortschritt geht weiter, keine Empfänger verschwinden.

## AP-15 Status-Seite unter Betrieb (E-65)

### Geplante Prüfungen

```yaml
- {id: T-282, ap: AP-15, was: "Ampeln aus betrieb_status()", wie: "lauf.php mit künstlichem jetzt: Cron vor 5 min ok, 20 min warnung, 2 h fehler, nie fehler; Job mit letzter_fehler fehler; Sicherung 1 h ok, 7 h warnung, 25 h fehler; Schema ist < soll fehler, Wartung warnung; Mail fehlgeschlagen fehler, älteste offen 30 min warnung; Umgebung ok; health liefert dieselben Ampeln, ohne Token und Pfad, status fehler bei roter Zeile mit HTTP 200", status: "lokal und auf Staging bestanden (2026-10-31)"}
- {id: T-283, ap: AP-15, was: "Seite /team/status", wie: "http_tests: Admin 403, Betreiber 200 mit sieben Zeilen, erste Seite unter Betrieb, Reiter Betrieb führt dorthin; Browser: 3 Engines × 4 Breiten, Cron-Zeile aufklappen", status: "lokal und auf Staging bestanden (2026-10-31)"}
- {id: T-284, ap: AP-15, was: "Cron-Anleitung und Token", wie: "GET: Befehl mit /cli/jobs.php, URL mit Platzhalter, kein Token im HTML; POST „URL mit Token anzeigen“: Token im HTML, Protokolleintrag; Browser: „Befehl kopieren“ meldet „Kopiert“ (Chromium mit Zwischenablage-Recht), sonst Kopiert oder Markiert", status: "lokal bestanden; Staging bestanden (2026-10-31, Shell-Cronjob beim Hoster eingerichtet)"}
- {id: T-285, ap: AP-15, was: "Fehlerprotokoll", wie: "lauf.php: 40 Zeilen → Stand 40, Größe stimmt, letzte 30, lange Zeile gekürzt; Leeren → 0 Byte, Einstellung, Protokolleintrag; http_tests: Zeilen maskiert (<b> als Text); Browser: Leeren im Dialog, Erfolgsmeldung", status: "lokal und auf Staging bestanden (2026-10-31)"}
- {id: T-286, ap: AP-15, was: "Betrieb entlastet, Übersicht warnt", wie: "lauf.php: Cron rot → team_aufgaben() mit Aufgabe Betrieb für Betreiber, nicht für Admin; http_tests: Betrieb verweist für Mail-Zahlen auf Status", status: "lokal und auf Staging bestanden (2026-10-31)"}
- {id: T-287, ap: AP-15, was: "Abschluss und Browser-Durchlauf Stufe 3", wie: "lauf.php und durchlauf.js ohne Fehler, Bildschirmfotos der Status-Seite angesehen", status: "lokal und auf Staging bestanden (2026-10-31)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-282 bis T-287 | 2026-10-31 | admin | bestanden | Staging: Reiter Betrieb öffnet Status; Shell-Cronjob mit kopiertem Befehl beim Hoster eingerichtet, alter URL-Cronjob entfernt; nach dem ersten Lauf alle Zeilen grün; „URL mit Token anzeigen“ mit Protokolleintrag; Fehlerprotokoll angesehen und geleert; /health mit zeilen und denselben Ampeln | – |
| T-282 bis T-287 | 2026-10-31 | claude-dev | lokal bestanden | 0.22.0 AP-15 Status-Seite: `lauf.php` 852 ok, 0 Fehler (neu: Ampeln mit künstlichem jetzt, Fehlerprotokoll, Aufgaben je Rolle, Status-Seite, Token nach Klick, health mit Zeilen); Browser-Durchlauf Stufe 3 (Arbeitspaket fertig, gemeinsame Teile Navigation und CSS): 7617 ok, 0 Fehler (Chromium 2519, Firefox 2541, WebKit 2557; je 4 Breiten; Kopieren meldet in allen drei Engines „Kopiert“); Bildschirmfotos der Status-Seite (Handy und Desktop, aufgeklappte Cron-Zeile, nach dem Leeren) angesehen | Felder Zeitplan/Befehl klebten aneinander → mit .form behoben; auf dem Handy ist das Befehlsfeld schmal (Inhalt scrollt im Feld, Kopieren-Knopf nimmt den ganzen Wert) |

## AP-16 Review-Behebung 2 (E-63)

### Geplante Prüfungen

```yaml
- {id: T-288, ap: AP-16, was: "B-4: Sitzungseintrag an die Veranstaltung gebunden", wie: "lauf.php: Konto mit Anmeldung nur in der abgeschlossenen Veranstaltung → im Kontext der aktuellen null; abgeleiteter Eintrag mit va der alten im Kontext der aktuellen verworfen; Eintrag aus Einmal-Link bleibt (E-58); mit gesetztem Kontext keine Ableitung; öffentlich verknüpfte Anmeldung mit va; http_tests: Team-Mitglied öffnet Personen der alten Veranstaltung, danach /deine-anmeldung → aktuelle; Archivseite ändert nichts", status: "lokal bestanden"}
- {id: T-289, ap: AP-16, was: "B-6: ausgeblendete Newsletter-Listen bleiben", wie: "lauf.php: Abo auf sichtbarer A und ausgeblendeter B; nur A gespeichert → B bleibt; nichts angekreuzt → A weg, B bleibt", status: "lokal bestanden"}
- {id: T-290, ap: AP-16, was: "B-7, S-4, V-4: Bestätigen mit jedem zweiten Faktor", wie: "lauf.php: Konto nur mit Mail-Code bestätigt mit Code aus der Mail, gilt einmal, nur fürs eigene Konto, nicht nach 5 Minuten; Wiederherstellungscode; 5 falsche Codes sperren; Konto nur mit Passkey bestätigt über pk_bestaetigen, fremder Passkey abgelehnt; 5 falsche Passwörter sperren passwort_bestaetigen; http_tests: Sicherung herunterladen mit „Code per E-Mail schicken“ (JSON) und Code aus der Mail; BetreiberIn nur mit Passkey: /passkey bestaetigen, danach Herunterladen ohne Code, nur einmal; Sperren ohne Faktor abgelehnt, mit Mail-Code (ohne eingeschalteten Code per E-Mail) gesperrt; Browser: Dialog mit Code-Feld und Knöpfen, Mail-Code in allen Engines, Passkey in Chromium (simuliertes Gerät)", status: "lokal bestanden"}
- {id: T-291, ap: AP-16, was: "S-3: nur eigene oder bestätigte Anmeldungen", wie: "lauf.php: anm_eigene_team() mit unbestätigter Anmeldung der Team-Adresse null, bestätigt übernommen, verknüpft immer; http_tests: Team-Mitglied sieht die fremde unbestätigte nicht unter /deine-anmeldung, nach Bestätigung schon; Browser: Ada (Beispieldaten) sieht „Noch nicht angemeldet“", status: "lokal bestanden"}
- {id: T-292, ap: AP-16, was: "B-8, B-12, B-14, S-11: kleine Korrekturen", wie: "lauf.php: Foto an einem Termin im veröffentlichten Stand einer abgeschlossenen Veranstaltung bleibt nach foto_aufraeumen(), ungenutztes geht; Abbrechen mit 3 offenen von 5 → Empfängerliste und Zahl 2; rm_speichern auf gelöschtes Mailing null ohne Warnung; tk_profil_fehler legt Fehler ohne Feld unter „_“; Protokolltext Anwesenheit ohne Nachnamen", status: "lokal bestanden"}
- {id: T-293, ap: AP-16, was: "B-10: kein Rückfall auf Veranstaltung 1", wie: "lauf.php: aktuelle abgeschlossen → va_id() weder 1 noch die alte, anm_zeitraum() „geschlossen“, anm_anlegen() Fehler, keine Zeile; letzte verbliebene Veranstaltung nicht löschbar (in einer zurückgerollten Transaktion); bestehender Test „Abschließen“ angepasst (öffentlich geschlossen, im Kontext vorbei); http_tests und Browser: Startseite 200 mit „Derzeit keine Veranstaltung“, ohne Eckdaten und Anmeldeknopf, /anmelden und /deine-anmeldung mit Hinweis", status: "lokal bestanden"}
- {id: T-294, ap: AP-16, was: "S-5, S-9: Mailing-Bilder und Mail-Codes", wie: "http_tests: Admin ruft Bild eines Newsletter-Mailings → 404, Bild im Mailing der eigenen Veranstaltung 200, nach Wechsel auf eine andere Veranstaltung 404, BetreiberIn sieht das Newsletter-Bild; lauf.php: zweiter Code in derselben Minute nicht verschickt, 11 Codes in einer Stunde → der 11. nicht; http_tests: zweiter Code im Dialog in derselben Minute abgelehnt", status: "lokal bestanden"}
- {id: T-295, ap: AP-16, was: "S-6, S-12: Proxy und Sitzungs-ID", wie: "lauf.php: betrieb_proxy_verdacht() für 10/8, 172.16/12, 192.168/16, 127/8 (nicht in der Entwicklung), öffentliche Adresse, X-Forwarded-For, mit https_ueber_proxy; Status Zeile Umgebung gelb mit Text; http_tests: erfundene Sitzungs-ID im Keks → neue ID, keine Datei (besteht auch ohne Änderung, kein Umbau nötig)", status: "lokal bestanden"}
- {id: T-296, ap: AP-16, was: "Abschluss, Browser-Durchlauf Stufe 3, Proxy auf Staging", wie: "lauf.php und durchlauf.js ohne Fehler, Bildschirmfotos angesehen; Staging: Status → Umgebung ohne Proxy-Warnung (Admin)", status: "lokal bestanden; Staging offen (Admin)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-288 bis T-295 | 2026-11-01 | claude-dev | lokal bestanden | 0.26.0 AP-16 (1) bis (8): je Fund ein Test in `lauf.php` bzw. `http_tests.php` (siehe „Geplante Prüfungen“ oben). Gegen den Code vor AP-16 (0.24.0, neue Tests) 896 ok, 37 Fehler – jeder Fund mindestens einmal rot; S-12 schon vorher grün (kein Umbau). Mit Behebung alle grün | angepasst: „Abschließen“ (öffentlich „geschlossen“ statt Rückfall auf Nr. 1), „Konto gesperrt“ (jetzt mit Mail-Code), „Herunterladen ohne Code“ (neuer Text), zwei Mail-Code-Logins in einer Minute (Grenze geleert), Testdaten 4 statt 3 Anmeldungen |
| T-296 | 2026-11-01 | claude-dev | lokal bestanden | AP-16 (9) Abschluss: `lauf.php` 947 ok, 0 Fehler; Browser-Durchlauf Stufe 3 (Arbeitspaket fertig, Login und gemeinsames JavaScript): 8468 ok, 0 Fehler (Chromium 2804, Firefox 2824, WebKit 2840; je 4 Breiten). Neu: Bestätigung mit Mail-Code im Dialog (alle Engines), mit Passkey (Chromium, simuliertes Gerät), Ada sieht die untergeschobene Anmeldung nicht, Startseite und /anmelden ohne Veranstaltung in allen Breiten. Bildschirmfotos angesehen (Dialog mit Meldung, Startseite Handy und Tablet) | Erster Lauf brach in Firefox ab: nach dem Download blieb der Dialog offen (lädt nicht neu) und verdeckte das Personen-Menü – Testschritt schließt ihn jetzt. Staging: Proxy-Prüfung durch den Admin offen. Nach dem Merge mit main 0.25.0 (E-68), eigene Version 0.26.0: `lauf.php` 950 ok, 0 Fehler; Workflow „Prüfung“ grün; Browser-Durchlauf Stufe 3 erneut 8351 ok, 0 Fehler (Chromium 2765, Firefox 2785, WebKit 2801 – weniger Prüfungen wegen der neuen Startseite aus E-68) |

### Noch zu prüfen

#### Nach Merge auf Staging

1. **Proxy (T-296):** Betrieb → Status, Zeile Umgebung. Erwartet: grün, keine Warnung „Anfragen kommen über einen Proxy …“. Steht sie da: Rückmeldung an Claude, dann klären wir mit dem Hoster, ob `https_ueber_proxy` und eine Auswertung von X-Forwarded-For nötig sind.
2. **Bestätigen mit Mail-Code:** Betrieb → Daten → bei einer Sicherung „Herunterladen“ → „Code per E-Mail schicken“. Erwartet: Meldung „Code ist unterwegs …“ im Dialog, Mail mit Code; Code eingeben → Datei lädt. Ein zweiter Klick innerhalb einer Minute: „Ein Code ist gerade erst unterwegs …“.
3. **Bestätigen mit Passkey** (wenn du einen Passkey am Konto hast): wie 2., aber „Mit Passkey bestätigen“ → Fingerabdruck/PIN → Datei lädt ohne Code. Am Handy und am Rechner je einmal.
4. **Team-Konten:** bei einem Test-Konto „Sperren“ öffnen. Erwartet: Code-Feld mit den beiden Knöpfen; ohne Code wird nicht gesperrt.
5. **Meine Anmeldung nach dem Archiv:** im Team-Bereich eine abgeschlossene Veranstaltung wählen, dann „Meine Anmeldung“ öffnen. Erwartet: die aktuelle Veranstaltung (oder „Noch nicht angemeldet“), nicht die alte.
6. **Testdaten laden** (Staging): danach als Ada (`ada.abend@example.org`) einloggen und „Meine Anmeldung“ öffnen. Erwartet: „Noch nicht angemeldet“, nicht die untergeschobene Anmeldung „Ada Untergeschoben“.

## AP-17 Vereinheitlichung (E-69)

### Geplante Prüfungen

```yaml
- {id: T-297, ap: AP-17, was: "Unterpunkt 1: Code-Konventionen", wie: "Konzept 5a; lauf.php: Grep-Tests in tools/tests/konventionen.php (Typografie „…“, „ – “, „“ in PHP- und JS-Texten; Wortliste ohne Ausnahmen)", status: "lokal bestanden"}
- {id: T-298, ap: AP-17, was: "Unterpunkt 2: kleine Helfer", wie: "lauf.php: 15 Unit-Tests (dauer_text 0/1/59 s, eine Minute, 90 Minuten, 72 Stunden, 4 Tage, negativ; bytes_text 0 B, 1 B, 4 MB, 1,5 MB; person_name mit Leerzeichen und fehlenden Teilen; db_zeit/db_ts/db_tag; rate_text; anm_nummer); Grep-Test gmdate außerhalb db_lib ≤ 5 (4)", status: "lokal bestanden"}
- {id: T-299, ap: AP-17, was: "Unterpunkt 3: formular_lib", wie: "tools/tests/formular_helfer.php (aus lauf.php, eigener Prozess): 23 Tests auf Markup, Escaping (Name mit <, Wert mit \"), aria-describedby auf Hilfe und Fehler, required, Auswahl, Haken, Radio-Reihe, Passwort ohne Wert, aktion_knopf mit CSRF, bestaetigung_html (rot, grün, im umgebenden Formular), kachel, chip, filter_chips, filter_leiste, leer_hinweis, seiten_kopfzeile, meldung_html, post_*", status: "lokal bestanden"}
- {id: T-300, ap: AP-17, was: "Unterpunkt 4: alle Seiten auf die Helfer", wie: "lauf.php und http_tests.php unverändert grün (Regressionstest); Grep-Tests: keine db_* in Seiten, keine Feld-Closures, keine Einknopf-Formulare von Hand; Bildvergleich je Seite gegen den Ausgangsstand (Chromium Handy und Desktop breit); Browser-Durchlauf Stufe 3 nach Unterpunkt 4", status: "lokal bestanden"}
- {id: T-301, ap: AP-17, was: "Unterpunkt 5: CSS ein System", wie: "lauf.php: Grep-Test jede Klasse in site.css im Markup und umgekehrt (Ausnahmen mit Grund); Regelmenge vor/nach dem Umsortieren gleich (705), Paare gleicher Spezifität mit getauschter Reihenfolge maschinell gesucht; Bildvergleich Chromium in vier Breiten; Messung der Schriftlage in Knöpfen in drei Engines", status: "lokal bestanden"}
- {id: T-302, ap: AP-17, was: "Unterpunkt 6: Komponentenblatt", wie: "http_tests: Admin → 403, BetreiberIn → 200 mit allen 11 Abschnitten und Aufrufen, Beispiel-POST ändert nichts; Browser-Durchlauf fotografiert /team/komponenten in allen Engines und Breiten (Dialoge, Menü, Aufklapper)", status: "lokal bestanden"}
- {id: T-303, ap: AP-17, was: "Unterpunkt 7: JS-Basis", wie: "Browser-Durchlauf: Dialoge, Kopfleiste (Handy weg/Knopf, sonst stehend), Passkey, Zwei-Faktor, Mailings-Empfängerzahl, Programm-Popups, Editor; Konsolenfehler 0; http_tests: basis.js auf jeder Seite, dialog.js weg; Umformung mit Syntaxbaum vorher/nachher geprüft", status: "lokal bestanden"}
- {id: T-304, ap: AP-17, was: "Unterpunkt 8: Link-Lib", wie: "lauf.php: alle Link-Tests grün; alter Hex-Token aus Migration 20 gefunden und verbraucht; Zweck-Trennung (Team-Link nicht über /konto/link); Aufräumen genau der abgelaufenen; alte Tabellen weg", status: "lokal bestanden"}
- {id: T-305, ap: AP-17, was: "Unterpunkt 9: Protokoll mit Objektbezug", wie: "lauf.php: Eintrag über objekt_id gefunden; Migration 21 ordnet Alt-Text „Anmeldung 12 storniert“ zu; Filter ?o=; Grep-Test kein audit_schreiben in Seiten", status: "lokal bestanden"}
- {id: T-306, ap: AP-17, was: "Unterpunkt 10: Lib-Aufteilung und Anfrage-Zustand", wie: "lauf.php: Präfix-Tabelle maschinell (beide Richtungen); ctx setzen/lesen/leeren; drei Upload-Wege mit demselben Bild (zu groß, kein Upload); html_bereinigen je Profil", status: "lokal bestanden"}
- {id: T-307, ap: AP-17, was: "Unterpunkt 11: Tests auf dem Beispieldatensatz, Werkzeuge, Doku-Struktur", wie: "lauf.php: jeder Bereich allein lauffähig (WS_TESTS), Zahl der Prüfungen vorher/nachher, Laufzeit; Grep-Test eigenes Anlegen nur mit Grund; totp_code.php und seiten.php in http_tests und Browser-Durchlauf", status: "lokal bestanden"}
- {id: T-308, ap: AP-17, was: "Unterpunkt 12: Abschluss", wie: "lauf.php ohne Fehler; Browser-Durchlauf Stufe 3 (3 Engines × 4 Breiten), Fotos angesehen und gegen Teil 1 verglichen; Zahlen aus dem Review nachgemessen", status: "lokal bestanden"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-308 | 2026-11-01 | claude-dev | nicht bestanden (Auslieferung), behoben in 0.28.1 | Lauf „Auslieferung“ nach dem Merge von 0.28.0: Schritt „pdftotext für die PDF-Prüfungen“ mit 404 auf ältere Paketstände abgebrochen, Prüfung und Abgleich nicht gelaufen | Paketindex des Runners veraltet; der neue Workflow-Schritt war lokal nicht prüfbar. 0.28.1: `apt-get update` davor; nach dem Merge Lauf „Auslieferung“ ansehen (Ziel: Staging, Übertragung) |
| T-303 bis T-308 | 2026-11-01 | claude-dev | lokal bestanden | 0.28.0 AP-17 Teil 2 (Unterpunkte 7 bis 12): `lauf.php` 1047 ok, 0 Fehler in 2:38 min (vorher 1038 ok); davon DB-Bereiche 595 ok in 50 s (19 Bereiche, je ein frischer Stand ≈ 2 s), HTTP-Teil 451 ok in 101 s (vorher 449 in 45 s); Browser-Durchlauf Stufe 3 (E-69 (9), einmal am Ende von AP-17): 8570 ok, 0 Fehler in Chromium, Firefox und WebKit × 4 Breiten, Abdeckung aller Seiten ok, keine Konsolenfehler; Bildvergleich Chromium (4 Breiten) gegen den Stand von Teil 1: alle Abweichungen ≤ 2,3 % und erklärt (Uhrzeiten, zufällige QR-Codes, Protokolltexte nach dem neuen Muster, Kopfleiste im Moment der Aufnahme noch in der Animation), Stichproben WebKit und Firefox (Dialoge, Popups) angesehen | Klassen-Test aus Teil 1 hatte einen Escape-Fehler (30 statt 329 Klassen geprüft), behoben, keine Funde; beim Umstellen der Tests viele schwache Prüfungen geschärft, keine App-Fehler gefunden; PDF-Prüfungen liefen ohne pdftotext still nicht, jetzt Fehler und im Workflow installiert |
| T-297 bis T-302 | 2026-11-01 | claude-dev | lokal bestanden | 0.27.0 AP-17 Teil 1 (Unterpunkte 1 bis 6): `lauf.php` 1003 ok, 0 Fehler (vorher 950; neu: Konventionen, kleine Helfer, Formular-Helfer, Komponentenblatt). Browser: Stufe 3 nach Unterpunkt 4 (Seiten umgestellt) 8351 ok, 0 Fehler (3 Engines × 4 Breiten); nach dem CSS-Umbau und dem Komponentenblatt Chromium in vier Breiten 2837 ok, 0 Fehler. Bildvergleich gegen den Ausgangsstand 0.26.2 je Seite angesehen: außer den gewollten Änderungen (CHANGELOG 0.27.0) nur Uhrzeiten, Scrollposition und Fokus | Ausgangslauf 0.26.2 brach am Ende in WebKit/breiter Desktop ab (Sandbox); beim CSS-Umsortieren drei Reihenfolge-Fehler gefunden und behoben (Gefahrenzone, Popup-Abstände, Sticker); Schriftmetrik von Tajawal korrigiert (Text in Knöpfen mittig, in drei Engines gemessen). Kein voller Lauf vor dem Zwischen-PR (E-69 (9)): der kommt am Ende von AP-17 |

### Noch zu prüfen

#### Teil 2 (nach Merge auf Staging)

Ziel: Alles funktioniert wie vorher; neu sieht nur das Protokoll aus („Anmeldung 12: storniert“).

1. **Auslieferung:** GitHub → Actions → Lauf „Auslieferung“ nach dem Merge. Erwartet: „Ziel: Staging“ und die Übertragung läuft durch (Repository-Variablen `FTP_ZIEL_*`, Admin 2026-11-01 angelegt).
2. **Migrationen 20 und 21:** Team-Bereich → Betrieb → Status. Erwartet: Datenbank „Schema = Soll“, alles grün.
3. **Einmal-Links:** „Passwort vergessen?“ für ein Testkonto und eine Test-Anmeldung über /anmelden. Erwartet: Die Links aus beiden Mails funktionieren einmal und dann nicht mehr. Ein Link aus einer Mail von vor dem Update (falls noch einer gültig ist) funktioniert weiter.
4. **Protokoll:** Verwaltung → Protokoll. Erwartet: neue Einträge im Muster „Anmeldung 12: storniert“, alte Einträge unverändert; unter Personen bei einer Person „Letzte Änderung“ anklicken → das Protokoll zeigt nur deren Einträge.
5. **Dialoge und Kopfleiste (basis.js):** eine Bestätigung öffnen und abbrechen (z. B. Person → Stornieren …); am Handy nach unten scrollen (Leiste weg, „Menü“-Knopf da) und nach oben (Leiste zurück); ein Programm-Popup öffnen und schließen.
6. **Bilder und Dateien (bild_lib):** ein Dozierenden-Foto, ein Bild im Text-Editor und eine Unterschrift unter Teilnahme hochladen; ein Zertifikat-PDF und einen Export (Excel) herunterladen. Erwartet: alles kommt an und öffnet sich.
7. **Passkey:** Mit einem Passkey einloggen (falls eingerichtet). Erwartet: wie vorher.

#### Teil 1 (nach Merge auf Staging)

Ziel: Alles sieht aus und funktioniert wie vorher, bis auf die Punkte im CHANGELOG 0.27.0 unter „Geändert (sichtbar, gewollt)“.

1. **Komponentenblatt:** Team-Bereich → Betrieb → Komponenten. Erwartet: alle Abschnitte (Typografie bis Menüs) mit Beispielen; die Dialog-Knöpfe öffnen den bekannten Dialog; „Speichern“ oder ein Beispiel-Knopf meldet nur „Beispiel – es wurde nichts geändert.“
2. **Knöpfe auf deinem Gerät (Mac/iPhone):** Startseite, ein Workshop-Popup („Zur Anmeldung“, „Schon angemeldet?“) und Einloggen. Erwartet: Text in Knöpfen und Chips sitzt mittig, nicht mehr zu hoch.
3. **Drei Seiten, auf denen viel umgebaut wurde:** Personen (eine Person öffnen, Daten ändern, Rolle ändern …, Stornieren …), Meine Anmeldung → Daten ändern, Einstellungen (Schloss-Symbol). Erwartet: gleiche Felder und Abläufe wie vorher.
4. **Tablet hochkant (ca. 768 px) und schmaler Laptop (ca. 1000 px):** Team-Übersicht und Personen. Erwartet: Bei 900 bis 999 px sind die zweispaltigen Raster einspaltig, und Tabellen zeigen Karten. Das ist gewollt (E-69 (6)); sag Bescheid, wenn dir eine Breite unangenehm auffällt.

## AP-18 Startseite mit Vorschau, Einstellungen als Übersicht (E-70)

### Geplante Prüfungen

```yaml
- {id: T-309, ap: AP-18, was: "Unterpunkt 1: Felder der Startseite je Veranstaltung", wie: "lauf.php (19_startseite): Zeile leer = Dachmarke · Kurzname; leere Kachel, leere Felder und Abschnitt „Worum es geht“ ohne Kachel fehlen; Programm ohne Überschrift, Eckdaten und Newsletter-Hinweis fest; Formularwerte bereinigt wie beim Speichern; zu langer Text speichert nichts; Migration 22 (Zeile/Titel leer, feste Texte als Werte); neue Veranstaltung ohne Vorlage mit Startwerten. http_tests: Startseite zeigt eigene Programm-Überschrift (T-313)", status: "lokal bestanden"}
- {id: T-310, ap: AP-18, was: "Unterpunkt 2: Titel mit Lila und Trennstelle", wie: "lauf.php: Profil titel entfernt fett, Link, Skript, Überschrift; i → em ohne Verschachtelung; span.trennstelle und &shy; → U+00AD, nie am Wortrand oder doppelt; Regel ohne Markierung (erstes Wort weiß, ein Wort ganz lila), leer = Name. Browser (3 Engines): „Lila“ und „Trennstelle“ setzen und entfernen", status: "lokal bestanden"}
- {id: T-311, ap: AP-18, was: "Unterpunkt 3: Größenstufen des Titels", wie: "lauf.php: XL/L/M/S nach dem längsten Teil, Trennstelle hält XL, über 21 Zeichen titel-notfall, Klasse am h1. Browser: Startseite und Vorschau in 390/768/1024/1440 px ohne seitliches Scrollen; Trennung an der Trennstelle (Info), überlanges Wort → Warnung; Messung in Chromium, Firefox, WebKit nachgeprüft", status: "lokal bestanden"}
- {id: T-312, ap: AP-18, was: "Unterpunkt 4: ohne aktuelle Veranstaltung", wie: "lauf.php und http_tests (ap18): Titel = Dachmarke (auch geänderte), keine Zeile, kein Programm-Abschnitt, kein „Programm“ in der Navigation; Browser: Seite start-ohne-va", status: "lokal bestanden"}
- {id: T-313, ap: AP-18, was: "Unterpunkt 5: Seite „Startseite“", wie: "http_tests (ap18): Unterreiter, Abschnitte und Titel-Editor; Speichern wirkt auf die Startseite; Fehler markiert ohne Speichern; Einstellungen ohne Startseiten-Felder mit Kachel und Mini-Vorschau; abgeschlossene Veranstaltung nur lesen, Speichern abgewiesen. Browser: Reiter, alle Breiten", status: "lokal bestanden"}
- {id: T-314, ap: AP-18, was: "Unterpunkt 6: Vorschau", wie: "http_tests: zeigt Formularwerte, speichert nichts; SAMEORIGIN, frame-ancestors 'self', no-store (andere Seiten weiter DENY/'none'); Hinweise am body; Navigation wie für Gäste; ohne CSRF 403; GET → zurück; ohne Login und als Teilnehmende keine Vorschau (303 zum Einloggen). Browser: Desktop vorausgewählt, Gerätewahl Handy = 390 px, Vorschau folgt dem Tippen, Hinweise, Verwerfen; Handy: Vorschau darunter, Handy vorausgewählt", status: "lokal bestanden"}
- {id: T-315, ap: AP-18, was: "Unterpunkt 7: Einstellungen als Übersicht", wie: "lauf.php: Kachel prüft nur ihre Gruppe, speichert nur sie, Prüfung über Gruppen hinweg, Zusammenfassungen. http_tests: alle Kacheln zu, Speichern einer Kachel ändert nur deren Werte (Protokoll), Fehler öffnet nur diese Kachel mit Eingabe, abgeschlossen ohne Bearbeiten. Browser: eine Kachel zur Zeit, Fehler, Speichern, Auswahl übernommen", status: "lokal bestanden"}
- {id: T-316, ap: AP-18, was: "Unterpunkt 8: Abschluss", wie: "Beispieldatensatz (Trennstelle, leere Kachel 3); lauf.php ohne Fehler; Browser-Durchlauf Stufe 3; Fotos angesehen", status: "lokal bestanden"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-309 bis T-316 | 2026-11-01 | claude-dev | lokal bestanden | 0.29.0 AP-18: `lauf.php` 1095 ok, 0 Fehler in 2:58 min (vorher 1047; neu: Bereich `startseite` mit T-309 bis T-312, T-315, T-316 und HTTP-Bereich `ap18`); Browser-Durchlauf Stufe 3 (Ende des AP, gemeinsame Teile: Navigation, Kopfzeilen, Editor, CSS): 9110 ok, 0 Fehler in Chromium, Firefox und WebKit × 4 Breiten (vorher 8570), 15 min; Fotos der Startseite, der Seite „Startseite“ (Desktop mit Vorschau, Handy mit Vorschau darunter, Warnung), der Einstellungen (zu, offen, Fehler) und des Komponentenblatts in allen Engines angesehen | Im Browser gefunden und behoben: „Lila“ ließ sich nicht entfernen (Lila ist im Editor nicht kursiv), Trennstelle bekam in Chromium Stil und Umbruch, die Messung der Trennung meldete in Chromium fälschlich eine Warnung; im Volllauf: Kopie einer Veranstaltung zeigte den alten Titel; erster Stufe-3-Lauf: WebKit-Überstand der Titel-Beispiele im Komponentenblatt (overflow-wrap: anywhere) und ein einmaliger Abbruch beim Login mit Wiederherstellungscode in WebKit, während parallel lauf.php lief – im zweiten Lauf ohne Befund (Konzept AP-18 probleme) |

### Noch zu prüfen

Nach dem Merge auf Staging. Ziel: Startseite und Einstellungen sehen aus wie im Mockup; die Startseite sieht nach dem Update aus wie vorher.

1. **Migration 22:** Team-Bereich → Betrieb → Status. Erwartet: Datenbank „Schema = Soll“, alles grün.
2. **Startseite unverändert:** die öffentliche Startseite öffnen. Erwartet: wie vor dem Update (Zeile „[Marke] · …“, Titel aus dem Namen, Kacheln, „Programm / Der Abend im Überblick“).
3. **Seite „Startseite“:** Verwaltung → Startseite. Im Titel ein Wort markieren → „Lila“; in ein langes Wort klicken → „Trennstelle“. Erwartet: Die Vorschau rechts zeigt es nach kurzer Zeit; „Handy“ wählen → schmale Ansicht mit Trennung an deiner Stelle und dem Hinweis „gewollt“. Dann „Verwerfen“ (oder speichern, wenn es dir gefällt).
4. **Am Handy:** dieselbe Seite. Erwartet: Vorschau unter dem Formular, „Handy“ vorausgewählt, aufklappbar.
5. **Einstellungen:** Verwaltung → Einstellungen. Erwartet: Kacheln mit dem Stand; „Bearbeiten“ öffnet eine Kachel, Speichern ändert nur sie. Kachel „Startseite“ führt zur neuen Seite.
6. **Ohne aktuelle Veranstaltung** (nur wenn es passt, z. B. auf Staging mit einer Test-Veranstaltung): Erwartet: Titel „[Marke]“ ohne Zeile darüber, kein „Programm“ oben. Dass die Zeile über dem Titel dann fehlt, hat der Admin am 2026-11-01 bestätigt.

## AP-19 Veranstaltungsreihen und Newsletter (E-71)

### Geplante Prüfungen

```yaml
- {id: T-317, ap: AP-19, was: "Unterpunkt 1: Begriff Dachmarke", wie: "lauf.php (20_reihen): reihe_name() und Mail-Kicker unverändert; http_tests (ap19): Betrieb zeigt „Dachmarke“, nicht „Name der Reihe“", status: "lokal bestanden"}
- {id: T-318, ap: AP-19, was: "Unterpunkt 2: Reihe als eigenes Objekt", wie: "lauf.php: Beispieldaten-Reihen; Migration 23 nachgestellt (zwei Wintersymposien und ein Abend je Kurzname); Kopie behält die Reihe, „einzeln“ ohne; neue Veranstaltung einer Reihe mit deren Kurznamen; Name Pflicht und eindeutig; Löschen mit Veranstaltungen abgelehnt, ohne: Liste und Abonnierende mit, Sicherung (O-51); Reihe setzen, Zusammenfassung. http_tests: Reihe über Betrieb → Veranstaltungen anlegen, Veranstaltung mit Reihe anlegen, Kachel „Reihe & Zielgruppe“ (BetreiberIn ändert Reihe und Zielgruppe)", status: "lokal bestanden"}
- {id: T-319, ap: AP-19, was: "Unterpunkt 3: Newsletter je Reihe", wie: "lauf.php: Liste „Wintersymposium“ gehört der Reihe; neue Reihe → neue öffentliche Liste; Umbenennen zieht Name und Beschreibung mit; Name einer Reihen-Liste bleibt bei der Reihe; genau eine Dachmarke", status: "lokal bestanden"}
- {id: T-320, ap: AP-19, was: "Unterpunkt 4: Admin-Rechte je Reihe", wie: "lauf.php: Admin mit Reihe sieht deren Veranstaltungen, auch neue, fremde nicht; kombinierbar mit Veranstaltungen; nur Listen der eigenen Reihen (O-52). http_tests: Team-Konten mit Reihen; Rita: eigene 200, fremde 403, neue der Reihe 200; Reihe nur lesen, Zielgruppe änderbar; Mailing-Editor nur mit ihrer Liste, [Marke] abgewiesen; Bild eines fremden Reihen-Newsletters 404", status: "lokal bestanden"}
- {id: T-321, ap: AP-19, was: "Unterpunkt 5: [Marke] mit Interessen", wie: "lauf.php: ohne Interesse abgelehnt; Speicherform; Interessen ändern; Export mit Spalte Interessen; Einwilligungstext und Fassung. http_tests: /newsletter zeigt alle Reihen-Newsletter und die Interessen, [Marke] ohne Interesse → Fehler, nichts angefragt", status: "lokal bestanden"}
- {id: T-322, ap: AP-19, was: "Unterpunkt 6: Zielgruppe und Versand", wie: "lauf.php: Empfänger Klinik/Präklinik/alle, „beides“ bekommt Klinik, andere Listen unabhängig; Bezug auf eine Veranstaltung nimmt deren Zielgruppe (Text im Mailing); ohne [Marke] keine Zielgruppe; Vorauswahl je Berufsgruppe (Regel und Einstellung, ungültige abgelehnt). Browser: Zielgruppe erscheint erst mit [Marke], Zahl je Zielgruppe", status: "lokal bestanden"}
- {id: T-323, ap: AP-19, was: "Unterpunkt 7: Anmeldung mit zwei Häkchen", wie: "lauf.php (10_newsletter): nach der Bestätigung eine Mail für Reihe und [Marke] mit Interesse. http_tests: Formular mit beiden Häkchen und Vorauswahl; Anmeldung NotSan ohne gewähltes Interesse → Präklinik; nach Bestätigung eine Mail für beide; Bestätigen → beide Abos, Interesse Präklinik; Meine Anmeldung zeigt den Wunsch. Browser: Interessen folgen der Berufsgruppe (4 Breiten, 3 Engines)", status: "lokal bestanden"}
- {id: T-324, ap: AP-19, was: "Unterpunkt 8: Beispieldaten und Browser", wie: "lauf.php: Rita Reihe (Admin für die Reihe Fortbildungsabend); Browser-Durchlauf mit neuen Prüfungen und allen Seiten (Veranstaltungen mit Reihen, Team-Konten, Newsletter, Einstellungen)", status: "lokal bestanden"}
- {id: T-325, ap: AP-19, was: "Unterpunkt 9: Abschluss", wie: "lauf.php ohne Fehler; Browser-Durchlauf Stufe 3; Fotos angesehen", status: "lokal bestanden"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-317 bis T-325 | 2026-11-01 | claude-dev | lokal bestanden | 0.30.0 AP-19: `lauf.php` 1152 ok, 0 Fehler in 3:05 min (vorher 1095; neu: Bereich `reihen` mit T-317 bis T-322, T-324 und HTTP-Bereich `ap19`); Browser-Durchlauf Stufe 3 (Ende des AP; gemeinsame Teile: Anmeldung, Formulare, CSS): 9341 ok, 0 Fehler in Chromium, Firefox und WebKit × 4 Breiten (vorher 9110), 15 min; nach einer Textänderung an der Anmeldung Stufe 2 (`WS_SEITEN=anmelden`) 249 ok, 0 Fehler; Fotos von Anmeldung, Newsletter, Veranstaltungen mit Reihen, Einstellungen und Team-Konten angesehen | In der Umsetzung gefunden und behoben: Reihe fehlte in der Transaktion von va_anlegen (HTTP-Test über das Fehlerprotokoll), Spalte rundmail.auswahl zu kurz; S-5-Erwartung an O-52 angepasst; im ersten Stufe-3-Lauf brach Firefox einmal in der Startseiten-Vorschau ab (Zeitproblem, allein 3091 ok) – die Prüfung wartet jetzt, bis das iframe den Titel zeigt; Interessen waren nicht eingerückt (CSS-Spezifität) und der Einwilligungstext nannte intern „Dachmarke“ – beides behoben (Konzept AP-19 probleme) |

### Noch zu prüfen

Nach dem Merge auf Staging. Ziel: Reihen und Newsletter so, wie in E-71 beschrieben; Bestehendes läuft weiter.

1. **Migration 23:** Betrieb → Status. Erwartet: Datenbank „Schema = Soll“, alles grün.
2. **Zuordnung prüfen (O-53):** Betrieb → Veranstaltungen. Erwartet: Spalte „Reihe“ bei jeder Veranstaltung, unten der Abschnitt „Reihen“ (je Kurzname eine). Falsch zugeordnet? In den Einstellungen der Veranstaltung, Kachel „Reihe & Zielgruppe“, umstellen; Name und Kurzname einer Reihe unter „Bearbeiten“ anpassen.
3. **Newsletter:** Team → Newsletter. Erwartet: „Wintersymposium“ mit „gehört zur Reihe Wintersymposium“, „[Marke]“ als Dachmarke. Die öffentliche Seite „Newsletter“ zeigt alle Reihen und bei [Marke] „Klinik / Präklinik“.
4. **Anmeldung:** /anmelden öffnen (ohne abzusenden). Erwartet: zwei Häkchen; bei Berufsgruppe NotfallsanitäterIn ist „Präklinik“ vorausgewählt, bei Pflege/MFA „Klinik“, sonst beides.
5. **Rechte je Reihe:** Team-Konten → bei einem Admin „Veranstaltungen …“. Erwartet: Reihen und Veranstaltungen zum Ankreuzen.
6. **Mailing an [Marke]:** Mailings → Neu → Newsletter-Listen → [Marke]. Erwartet: Feld „Zielgruppe“, Empfängerzahl ändert sich mit der Auswahl (nicht senden).
7. Vom Admin bestätigt (2026-11-01, E-71 (12), (13)): Die Reihe einer Veranstaltung ändern nur BetreiberInnen; „[Marke]“ ohne gewähltes Interesse übernimmt die Vorauswahl der Berufsgruppe.

## Rückmeldungen nach AP-18/AP-19 (E-72)

### Geplante Prüfungen

```yaml
- {id: T-326, ap: E-72, was: "Überschrift Merke als Feld", wie: "lauf.php (20_reihen): Startwert aus Migration 24, änderbar, leer ohne Überschrift; http_tests: Feld auf der Seite „Startseite“", status: "ok"}
- {id: T-327, ap: E-72, was: "Abbrechen schließt die Kachel", wie: "http_tests: Abbrechen leitet ohne Speichern um, Speichern zuerst im Markup; Browser: Kachel zu, Eingabe verworfen; Reihe „einzeln“ und zurück (Rückmeldung Staging)", status: "ok"}
- {id: T-328, ap: E-72, was: "Seite Startseite: schwebendes Speichern, Zoom, Groß ansehen, Hinweise", wie: "Browser: Knopfleiste am unteren Rand beim Scrollen; Zoom 100 % scrollt seitlich; Groß ansehen füllt das Fenster, Esc schließt; keine Größenangabe mehr, Kachel 3 leer bleibt", status: "ok"}
- {id: T-329, ap: E-72, was: "Dozierende: Suche", wie: "http_tests: Suche nach Funktion und Name, kein Treffer", status: "ok"}
- {id: T-331, ap: E-73, was: "Abbruch je Engine und Teilwiederholung", wie: "Stufe 2 (Seite archiv) mit WS_TEST_ABBRUCH=firefox: Firefox abgebrochen, Chromium läuft weiter; WS_WIEDERHOLEN zweimal: zuerst beide Engines neu (beide waren abgebrochen), dann nur Firefox, Chromium samt Fotos übernommen, gemeinsamer Bericht grün", status: "ok"}
- {id: T-330, ap: E-72, was: "[Marke] zuerst, newsletter@ vorausgewählt, Testkonten, Komponentenblatt", wie: "lauf.php: Reihenfolge der Listen, Hervorhebung, Testkonten aus der config (Passwort, zweiter Faktor, Rollen, ungültige abgelehnt, erneut zurückgesetzt); http_tests: Mailings mit [Marke] zuerst und Postfach-Hinweis, Komponentenblatt nicht in der Navigation", status: "ok"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-326 bis T-330 | 2026-11-01 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1165 ok, 0 Fehler; Browser **Stufe 3** (Arbeitspaket-Abschluss der Rückmeldungen, gemeinsame Teile: CSS, JavaScript, Navigation) `node tools/browser/durchlauf.js` → 9356 ok, 0 Fehler (3 Engines × 4 Breiten, 15 Min.); Fotos angesehen (Startseite groß, Handy mit schwebender Leiste) | Firefox brach zweimal bei „Vorschau folgt dem Tippen“ ab: zwei Formular-Sendungen kurz nacheinander in den iframe, Firefox verwarf eine → startseite.js schickt die zweite erst nach dem Laden der ersten (Sicherung 8 s). Reihe-Fehler von Staging (LibreWolf) lokal nicht nachstellbar; Diagnose eingebaut |
| T-331 | 2026-11-01 | claude-dev | bestanden | Stufe 2 (Seite archiv, Chromium und Firefox) mit `WS_TEST_ABBRUCH=firefox`: Abbruch erfasst mit Seite und Zeile, nächste Engine lief weiter; `WS_WIEDERHOLEN` zweimal, am Ende nur Firefox neu, Chromium samt Fotos übernommen → 498 ok, 0 Fehler, `ergebnis.json` mit Code-Stand | Beim ersten Versuch brach Chromium an einem eigenen Ersetzungsfehler ab (`ALLE_satz`) – der Abbruch wurde wie vorgesehen erfasst und Firefox lief trotzdem; behoben. Der volle Lauf oben lief noch mit dem Durchlauf vor E-73 (nur das Prüfwerkzeug geändert, App-Code gleich) |

### Noch zu prüfen

Nach dem Merge auf Staging.

1. **Reihe (E-72 (11)):** Ursache 2026-11-01 auf Staging gefunden (Claude, Chromium, 0.30.2): gesendet wurde `reihe_id=Wintersymposium`, Meldung „Nichts geändert. Reihe: einzeln.“, keine Zeile im Fehlerprotokoll. Behoben in E-74; Prüfung auf Staging dort.
2. **Testkonten:** In der `config.php` von Staging `testkonten` eintragen (Vorlage in `config.example.php`), dann Betrieb → Betrieb → „Testkonten anlegen“. Erwartet: „3 Testkonten gesetzt.“ Zugangsdaten bei Bedarf an Claude im Chat geben, nicht ins Repo.
3. **Startseite bearbeiten:** scrollen (Speichern bleibt unten sichtbar), speichern (Seite bleibt an der Stelle), Zoom 100 % und „Groß ansehen“ ausprobieren, Überschrift „Merke“ ändern.
4. **Einstellungen:** eine Kachel öffnen, etwas ändern, „Abbrechen“ → Kachel zu, nichts geändert.
5. **Mailings → Neu → Newsletter-Listen:** „[Marke]“ oben und hervorgehoben, Absender newsletter@ (oder Hinweis).
6. **Dozierende:** Suche nach einem Teil von Name oder Funktion.


## Auswahlfelder ohne Raten, Staging zurücksetzen (E-74)

### Geplante Prüfungen

```yaml
- {id: T-332, ap: E-74, was: "Auswahlfelder: Schlüssel bleiben Werte, Textlisten über liste", wie: "formular_helfer: optionen [0 => …, 1 => …, 2 => …] behalten 0, 1, 2 als Werte, liste hängt sich an; konventionen.php: keine Listen in optionen, kein array_is_list in formular_lib; http_tests (ap19): Reihen in Nummern-Reihenfolge wie auf Staging → Optionen tragen die Nummer; Name statt Nummer → „Unbekannte Reihe.“, nichts gespeichert; Gegenprobe mit dem alten feld(): drei Prüfungen rot", status: "ok"}
- {id: T-339, ap: E-74, was: "Staging durchgeklickt (E-74 (3))", wie: "Playwright gegen Staging 0.30.3 mit den Testkonten: alle Seiten je Rolle (Gast, Teilnehmende, Admin, BetreiberIn) in Chromium und Firefox, 390 und 1440 px, Popups und Aufklapper; Abläufe Teilnehmende, Gast, Admin, BetreiberIn; Fehlerprotokoll gelesen; danach zurückgesetzt", status: "ok"}
- {id: T-340, ap: E-74, was: "Unverändert speichern meldet „Nichts geändert“; Testkonten mit Codes", wie: "http_tests (ap18): jede Kachel so abgeschickt, wie der Browser sie zeigt (DOM), auch mit leer gespeicherter Auswahl → kein Protokolleintrag; Gegenprobe mit altem Stand: veranstaltung, bausteine, reihe, listen gemeldet wie auf Staging; lauf.php (20_reihen): Team-Testkonten haben Codes, Teilnehmende nicht", status: "ok"}
- {id: T-341, ap: E-74, was: "Status → Umgebung: Merkmale zur Proxy-Warnung", wie: "lauf.php (17_review2): intern/X-Forwarded-For/letzter Eintrag für drei Fälle, Zeile Umgebung enthält die Merkmale; Browser Stufe 2 (team-status)", status: "ok"}
- {id: T-342, ap: E-74, was: "Proxy-Prüfung ohne Fehlalarm", wie: "lauf.php (17_review2): Absender = letzter Eintrag in X-Forwarded-For → keine Warnung, interne Absenderadresse und abweichender Eintrag warnen weiter; Staging: Zeile Umgebung ohne Warnung", status: "offen"}
- {id: T-333, ap: E-74, was: "Staging zurücksetzen", wie: "lauf.php (12_sicherung): vorher Sicherung; nur das Team-Konto außerhalb der Testdaten bleibt (mit Codes, Rechten für die erste Veranstaltung und die Reihe Wintersymposium); Anmeldungen, Programm, Dozierende, Mailings, Newsletter leer; eine Veranstaltung in der Reihe Wintersymposium; Impressum, Betriebs-Einstellungen, Hostnamen bleiben; Kontonummern nicht neu vergeben; Protokoll-Eintrag. http_tests (daten): ohne Code abgelehnt, mit Code zurückgesetzt, eigenes Testkonto abgemeldet. Browser: Dialog mit Code-Feld (rot)", status: "ok"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-341 | 2026-11-01 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1196 ok, 0 Fehler; Browser **Stufe 2** `WS_STUFE=2 WS_SEITEN=team-status` → 322 ok, 0 Fehler (Chromium, Handy und breiter Desktop), Fotos angesehen. Lief noch, als 0.30.5 gemergt wurde; hier nachgetragen. Staging (Admin): intern nein, X-Forwarded-For 1 Eintrag, Absender = letzter Eintrag ja | – |
| T-342 | 2026-11-01 | claude-dev | lokal bestanden | `php tools/tests/lauf.php` → 1197 ok, 0 Fehler. Browser: **Stufe 1** – keine Änderung an Markup, CSS oder JavaScript (nur die Bedingung der Warnung) | Staging: Zeile Umgebung nach der Auslieferung prüfen |
| T-339 | 2026-11-01 | claude-dev | bestanden mit Befunden | Staging 0.30.3: Reihe → Wintersymposium gespeichert (POST `reihe_id=3`, „Reihe: Wintersymposium.“), auch in Firefox in beide Richtungen; Seiten je Rolle in Chromium und Firefox ohne PHP-/JS-Fehler (nur erwartete 403 für Admin auf BetreiberIn-Seiten); Abläufe siehe Konzept E-74 (3); Staging danach zurückgesetzt | Befunde (a) bis (g) im Konzept E-74 (3). Die Prüfung lief über einen Proxy der Sandbox; Mail-Links (Bestätigung, Einmal-Link) und WebKit wurden auf Staging nicht geprüft |
| T-340 | 2026-11-01 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1195 ok, 0 Fehler; Gegenprobe ohne die Änderung in veranstaltung_lib → genau die vier Kacheln von Staging rot. Browser: **Stufe 1** – keine Änderung an Markup, CSS oder JavaScript | – |
| T-332, T-333 | 2026-11-01 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1183 ok, 0 Fehler; Gegenprobe mit altem `feld()` (WS_HTTP=ap19) → 3 Fehler wie erwartet; Browser **Stufe 3** (gemeinsame Teile: `feld()` in allen Formularen) `node tools/browser/durchlauf.js` → 9374 ok, 0 Fehler (3 Engines × 4 Breiten); danach nur das Foto des neuen Dialogs nachgebessert (400 ms Warten wie beim Dialog „Testdaten laden“) und gezielt nachgeprüft: `WS_STUFE=2 WS_ENGINES=webkit WS_SEITEN=team-daten` → 238 ok, 0 Fehler; Fotos angesehen (Dialog „Staging zurücksetzen“ rot, mit Code-Feld, Handy) | Ursache vorher live auf Staging nachgestellt (Chromium, Testkonto BetreiberIn): POST `gruppe=reihe&reihe_id=Wintersymposium&zielgruppe=beide`, Meldung „Nichts geändert. Reihe: einzeln.“ – nicht browserabhängig, sondern abhängig von der Reihenfolge der Reihen-Nummern |

### Noch zu prüfen

1. **Status-Seite (E-74 (3) d, T-342):** nach der Auslieferung von 0.30.6 Betrieb → Status: „Umgebung“ steht auf „In Ordnung“ (Merkmale in den Details unverändert: intern nein, letzter Eintrag ja). Die zwei alten Einträge im Fehlerprotokoll mit „Leeren“ entfernen.
2. **Fehlerseiten (E-74 (3) e):** beim Hoster nachfragen, wofür das Skript mit dem Cookie `_lcp3` auf 403/404-Seiten ist.
3. **Testkonten:** vor dem nächsten Durchklicken Betrieb → Betrieb → „Testkonten anlegen“ (nach dem Zurücksetzen gibt es sie nicht mehr).
4. **Mail-Links** (Bestätigung, Einmal-Link, Passwort-Link) und WebKit auf Staging sind noch nicht durchgeklickt.

Erledigt (2026-11-01, T-339):

1. **Reihe:** Einstellungen → Reihe & Zielgruppe → „Wintersymposium“ → Speichern. Erwartet: „Gespeichert (…). Reihe: Wintersymposium.“
2. **Durchklicken (E-74 (3)):** alle Funktionen mit BetreiberIn, Admin und Teilnehmender; Bericht an den Admin.
3. **Staging zurücksetzen:** danach Betrieb → Betrieb → „Staging zurücksetzen“ mit Code. Erwartet: Testkonten und Beispieldaten weg, Reihe Wintersymposium mit leerer Veranstaltung, eigene Konten des Admins bleiben.


## Passkey direkt abfragen (E-75)

### Geplante Prüfungen

```yaml
- {id: T-334, ap: E-75, was: "Mehrere offene Herausforderungen je Sitzung", wie: "lauf.php (02_konten): zwei Herausforderungen kurz nacheinander gelten beide, jede nur einmal; höchstens 3 offen, die älteste fällt heraus, die neueste gilt; abgelaufene abgelehnt. http_tests (passkey): zwei login_optionen hintereinander, die erste gilt noch", status: "ok"}
- {id: T-335, ap: E-75, was: "Adressfeld bietet Passkeys an", wie: "http_tests (passkey): #email trägt autocomplete=\"username webauthn\", Bereich mit data-passkey-direkt; Browser (Chromium, Firefox, WebKit): Attribut gesetzt, ohne Merker keine Abfrage von selbst, keine Konsolenfehler; Chromium: Passkey im Adressfeld (Conditional UI) loggt ein und setzt den Merker", status: "ok"}
- {id: T-336, ap: E-75, was: "Merker und automatische Abfrage", wie: "Browser (Chromium mit simuliertem Gerät): Knopf bricht die Adressfeld-Abfrage ab und loggt ein, Merker gesetzt; Ausloggen lässt ihn stehen; mit Merker normale Abfrage von selbst, Login ohne Klick; danach ohne Merker nur die Adressfeld-Abfrage", status: "ok"}
- {id: T-337, ap: E-75, was: "Abbrechen und Blockade durch den Browser", wie: "Browser (Chromium, Abfrage nachgestellt): Ablehnung sofort (wie Safari ohne Tipp) → Knopf hervorgehoben oben, Merker bleibt, Adressfeld-Abfrage läuft (Foto chromium-handy-passkey-oben.png); Ablehnung nach 1,5 s (Abbrechen) → Merker gelöscht", status: "ok"}
- {id: T-338, ap: E-75, was: "Letzten Passkey entfernen löscht den Merker", wie: "http_tests (passkey): nach dem Entfernen des letzten Passkeys trägt „Mein Konto“ einmal data-passkey-merker-weg, sonst nicht; Browser (Chromium): Merker danach gelöscht", status: "ok"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-334 bis T-338 | 2026-11-01 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1193 ok, 0 Fehler; Browser **Stufe 3** (Login und JavaScript sind gemeinsame Teile) `node tools/browser/durchlauf.js` → 9376 ok, 0 Fehler (3 Engines × 4 Breiten); vorher gezielt Stufe 2 mit allen drei Engines (`passkey,einloggen,konto`) → 904 ok, 0 Fehler; Fotos angesehen (Login in allen Engines, Knopf hervorgehoben oben auf dem Handy, Passkey-Liste) | Chromiums simuliertes Gerät beantwortet eine Adressfeld-Abfrage sofort; der Durchlauf hält sie deshalb offen und stellt Blockade und Abbruch nach (`ws-test-pk` in `durchlauf.js`). WebKit unter Linux hat auf localhost kein `navigator.credentials`; dort bleibt der Passkey-Bereich verborgen wie bisher. Firefox (headless) lässt eine normale Abfrage ohne Gerät offen, deshalb läuft die automatische Abfrage nur in Chromium. |

### Noch zu prüfen

Auf Staging mit echten Geräten (Admin oder Claude mit Testkonto; ein Passkey gilt nur unter der Staging-Domain).

1. **iPhone, Safari:** Passkey unter „Mein Konto“ anlegen, ausloggen, `/einloggen` öffnen. Erwartet: Entweder geht die Passkey-Abfrage von selbst auf, oder der Knopf „Mit Passkey einloggen“ steht hervorgehoben oben. Ins Feld „E-Mail-Adresse“ tippen: Über der Tastatur erscheint der Passkey zur Auswahl; ein Tipp plus Face ID loggt ein.
2. **iPhone, Abbrechen:** Geht die Abfrage von selbst auf, „Abbrechen“ tippen, Seite neu laden. Erwartet: Es öffnet sich nichts mehr von selbst, der Knopf steht unten. Danach mit Passkey einloggen, ausloggen, neu laden: Abfrage bzw. Knopf oben wieder da.
3. **LibreWolf (Desktop):** wie 1 und 2; Passkey aus dem Passwortmanager bzw. vom Handy (QR-Code). Erwartet: keine Fehlermeldung auf der Seite, Konsole ohne Fehler.
4. **Android, Chrome:** wie 1; die Passkeys erscheinen in der Vorschlagsleiste des Adressfelds.
5. **Letzten Passkey entfernen:** unter „Mein Konto“ → „Passkeys“ den einzigen Passkey entfernen, ausloggen, `/einloggen` öffnen. Erwartet: nichts öffnet sich von selbst.
6. **Länger als 5 Minuten:** `/einloggen` offen lassen (über 5 Minuten), dann ins Adressfeld tippen und den Passkey wählen. Erwartet: Login klappt (die stille Abfrage holt vor Ablauf eine frische Herausforderung).

## Release 1.0 (AP-20, E-76)

### Geplante Prüfungen

```yaml
- {id: T-343, ap: AP-20, was: "Login-Sperre mit bekannten IPs (O-47, Variante C)", wie: "lauf.php (21_release): IP nach dem Login bekannt, gespeichert nur HMAC; 5 Fehlversuche von fremder IP sperren die Adresse für fremde IPs, nicht für die bekannte; dort eigener Zähler (5); nach 30 Tagen vergessen, Job räumt auf; Sicherung ohne Inhalt"}
- {id: T-344, ap: AP-20, was: "Suchmaschinen-Schalter", wie: "lauf.php: aus nach der Installation, außerhalb der Produktion nicht einschaltbar und wirkungslos, auf Produktion ein/aus mit Protokoll; http_tests (release): Startseite trägt noindex, Kasten unter Betrieb ohne Schalter, Einschalten abgewiesen; Browser: Kasten auf team-daten. Auf Produktion: Admin (siehe unten)"}
- {id: T-345, ap: AP-20, was: "Adresse eines Team-Kontos ändern (O-48)", wie: "lauf.php: Prüfungen (ungültig, belegt, gleich, Teilnehmenden-Konto), Änderung mit verknüpfter Anmeldung, Links verfallen, Mail an die alte Adresse, Protokoll ohne Adressen, Login mit neuer Adresse; http_tests: Menüpunkt und Dialog, ohne Code nichts geändert, mit Wiederherstellungscode geändert, eigenes Konto abgewiesen; Browser: Dialog in allen Engines (Handy, Desktop)"}
- {id: T-346, ap: AP-20, was: "Repo-Prüfung R-10 vor dem Release", wie: "git grep nach Hoster-Namen, privaten IP-Adressen, Serverpfaden und Zugangsdaten im ganzen Repo und im Diff"}
- {id: T-347, ap: AP-20, was: "Produktion per Tag v1.0.0 (ergänzt T-106)", wie: "Tag auf main → Lauf „Auslieferung“ grün, Ordner Produktion gefüllt, Staging unverändert; config.php, Installer, Cron, Status „Alles in Ordnung“, Quelltext der Startseite enthält noindex", status: "bestanden (Admin 2026-11-02)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-343 bis T-345 | 2026-11-01 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1236 ok, 0 Fehler (vorher 1197; neu: Bereich `release` und HTTP-Bereich `release`); Browser **Stufe 3** (Release auf Produktion, Login ist ein gemeinsamer Teil) `node tools/browser/durchlauf.js`: Chromium 3123 ok, Firefox 3123 ok, WebKit 1 Fehler; Teilwiederholung nur WebKit (`WS_WIEDERHOLEN`, E-73, ohne Code-Änderung) → 3107 ok; zusammen **9353 ok, 0 Fehler** (3 Engines × 4 Breiten); Fotos angesehen (Dialog „Adresse ändern“ auf dem Handy, Kasten „Suchmaschinen“ unter Betrieb) | WebKit meldete im ersten Lauf einmal auf der unveränderten Seite Einstellungen „gespeichert, Zusammenfassung zeigt den Ort“ (leerer Text direkt nach dem Speichern); in der Wiederholung grün, also ein Zeitproblem des Durchlaufs. Links eines Kontos liegen seit Migration 20 in `link` (Test zeigte es sofort); der O-48-Test nimmt den Beispieldatensatz Olaf Orga statt eigenem Anlegen (V-50) |
| T-347 | 2026-11-02 | Admin | bestanden | Release `v1.0.0` auf `main` → Lauf „Auslieferung“ grün; `config.php` (produktion, ohne Umleitung und Testkonten, neue Zufallswerte), Installer sauber, BetreiberIn-Konto mit zweitem Faktor; Fußzeile ohne Version, Team-Übersicht 1.0.0; Betrieb: Suchmaschinen gesperrt; Shell-Cronjob alle 5 Minuten, Status alles grün; Testmail angekommen | – |
| T-346 | 2026-11-01 | claude-dev | bestanden | `git grep` nach Hoster-Namen, IP-Adressen außerhalb der Tests (nur die privaten Bereiche in der Proxy-Prüfung als Code), Serverpfaden und Passwörtern; im Diff nur Beispiel-IPs aus den Dokumentationsbereichen (198.51.100.0/24, 203.0.113.0/24) | Der Name des Hosters, den der Admin im Chat genannt hat, steht nirgends im Repo |

### Noch zu prüfen

**Produktion (T-347):** Schritte 1 bis 5 bestanden (Admin 2026-11-02, siehe Ergebnisse); offen sind nur noch 5 (mail-tester, Checkliste) und 6.

1. Tag `v1.0.0` auf `main` setzen; unter GitHub → Actions ist der Lauf „Auslieferung“ grün; Staging bleibt auf seinem Stand.
2. `config.php` mit `umgebung` = `produktion`, ohne `mail.umleiten_an`, ohne `testkonten`, mit neuen Zufallswerten; Installer; BetreiberIn-Konto mit zweitem Faktor.
3. Cron einrichten; Betrieb → Status zeigt nach dem ersten Lauf „Alles in Ordnung“.
4. Quelltext der Startseite (Rechtsklick → Seitenquelltext) enthält `noindex`; unter Betrieb → Betrieb steht „Suchmaschinen gesperrt“ mit dem Knopf „Suchmaschinen erlauben …“ (erst zum Anmeldestart drücken).
5. „Testmail an mich“ kommt an; Zustellbarkeit mit mail-tester.com (Checkliste Konzept Abschnitt 9).
6. Login-Sperre stichprobenartig: aus einem anderen Netz (z. B. Handy ohne WLAN) fünfmal ein falsches Passwort für das eigene Konto, danach am eigenen Rechner (bekannte IP) normal einloggen → geht.

**Auf echten Geräten (Admin; kann der Browser-Durchlauf nicht):**

1. iPhone/Safari, Android/Chrome, LibreWolf: Passkey anlegen und einloggen (Liste bei E-75 oben, T-152).
2. Barcode-Scanner vor Ort liest die EFN auf der Unterschriftenliste (T-251).
3. Zertifikat und Unterschriftenliste ausdrucken (T-251, AP-10).
4. Exporte (CSV, xlsx) in Excel und LibreOffice öffnen, PDF am Handy (T-156, Export xlsx und PDF).
5. Bitwarden füllt den Code in Firefox ein (T-221).
6. Stehende Kopfleiste und Menü auf Handy und Tablet (T-271).

## README, Bilder und Lizenz (E-77)

### Geplante Prüfungen

```yaml
- {id: T-348, ap: E-77, was: "Bilder ohne Marke", wie: "node tools/browser/readme_bilder.js: vor jedem Foto Prüfung von Seite, iframe und Eingabefeldern auf „[Marke]“ (Abbruch sonst), PDF-Text der Bescheinigung ebenso; jedes Bild angesehen"}
- {id: T-349, ap: E-77, was: "README stimmt", wie: "Funktionen, Voraussetzungen (PHP-Erweiterungen aus dem Code), Fristen und Lizenzen gegen Code, betrieb.md und die Lizenzdateien geprüft; Links und Bildpfade relativ zum Repo"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-348 | 2026-11-02 | claude-dev | bestanden | `node tools/browser/readme_bilder.js` → 10 Bilder, zusammen 520 KB; alle angesehen: Logo als neutraler Schriftzug, keine Markennamen, Mail-Vorschau ohne Logo, Bescheinigung ohne Bildmarke | Erster Lauf: Mail-Vorschau zeigte das Logo als Bild, Übersicht „Cron noch nie gelaufen“, Statistik nur ein Punkt – im Skript behoben (Konzept E-77 Probleme) |
| T-349 | 2026-11-02 | claude-dev | bestanden | PHP-Erweiterungen aus dem Code (PDO, OpenSSL, mbstring, GD, zlib), Fristen aus E-24/E-59, Lizenzen aus den Lizenzdateien (OFL, MIT für Phosphor und qrcode-generator, LGPL-2.1 für tFPDF); `php tools/tests/lauf.php` → 1236 ok, 0 Fehler | – |

### Noch zu prüfen

1. **Admin:** auf GitHub Settings → Security („Code security“) → **Private vulnerability reporting** → Enable; danach steht im Reiter Security „Report a vulnerability“.
2. **Admin:** README auf der Startseite des Repos ansehen (Bilder, Tabellen, Links).

## AP-21 Linkvorschau, Suchmaschinen und Icon je Veranstaltung (E-78 bis E-80)

### Geplante Prüfungen

```yaml
- {id: T-350, ap: AP-21, was: "Linkvorschau und Suchmaschinen-Angaben", wie: "lauf.php Bereich vorschau und HTTP-Bereich vorschau: Titel, Beschreibung, canonical, og:*, JSON-LD Event (auch mit </script> im Ort), allgemeine Vorschau ohne Link-Schlüssel, robots.txt und sitemap.xml mit Schalter aus und an (Produktion simuliert), Entwurf nicht in der Sitemap"}
- {id: T-351, ap: AP-21, was: "Icon je Veranstaltung", wie: "lauf.php: PNG nötig (SVG, JPG abgelehnt), quadratisch, ab 512 px; drei Dateien 512/180/1200×630 mit Nachtblau; Kopie teilt das Icon, Entfernen löscht erst, wenn niemand es nutzt; Aufräumen; Sicherung und Wiederherstellen mit Icon. HTTP: Upload über die Kachel, Kopf mit Icon statt Logo, Favicon, og:image, /bild/ ohne Anmeldung, Entfernen"}
- {id: T-352, ap: AP-21, was: "Browser und Lighthouse", wie: "Stufe 3 (gemeinsamer Seitenkopf): node tools/browser/durchlauf.js; Fotos von Kopf und Einstellungen ansehen; README-Bilder neu; Lighthouse (SEO, Leistung, Barrierefreiheit) auf der Startseite"}
- {id: T-353, ap: AP-21, was: "Staging und Produktion", wie: "Admin nach dem Merge: Link der Startseite (mit ?v=1) in WhatsApp und Signal einfügen – Titel, Datum/Ort, Bild; auf Staging ein Icon hochladen und wieder entfernen; nach dem Schalter (Anmeldestart) /robots.txt und /sitemap.xml ansehen, Search Console"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-350 | 2026-11-02 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1290 ok, 0 Fehler (vorher 1236); Bereich vorschau 147 ok, HTTP vorschau ok | 5 Tests liefen nach dem ersten Einbau rot (Seiten vor der Installation, Logo-Name, eigene absolute Adressen als „extern“) – behoben, siehe Konzept AP-21 probleme |
| T-351 | 2026-11-02 | claude-dev | bestanden | in `lauf.php` enthalten (Icon-Abschnitt und HTTP „Icon je Veranstaltung“) | SVG bewusst abgelehnt (E-79) |
| T-352 | 2026-11-02 | claude-dev | teilweise (siehe auch Zeile darunter) | Stufe 3: `node tools/browser/durchlauf.js` → 9385 ok, 0 Fehler (Chromium 3123, Firefox 3123, WebKit 3139); Fotos angesehen: Kopf mit Logo kompakt (Desktop, Handy), Kachel „Icon“ (Handy); `node tools/browser/readme_bilder.js` → Bilder neu (nur Version/Datum geändert, Marke weiter neutral) | Lighthouse nicht gelaufen: das Nachladen per `npx lighthouse` war in der Sitzung nicht erlaubt |
| T-352 | 2026-11-02 | claude-dev | bestanden (Ersatz für Lighthouse) | Eigener Browser-Check (Playwright, Chromium) gegen Staging 1.1.0, Handy 390 px und Desktop 1440 px, `/` und `/anmelden`: Status 200, `lang="de"`, Titel 51 bzw. 26 Zeichen, Beschreibung 117 Zeichen, viewport, canonical, ein `h1`, alle Bilder mit `alt`, keine Links ohne Text, JSON-LD `EducationEvent` gültig, keine Konsolenfehler; Startseite 246 KB, LCP 0,9 s (Desktop) bzw. 1,9 s (Handy), Antwort des Servers 0,4–1,1 s | Kleine Klickflächen (unter 24 px hoch): Links im Fuß (Newsletter, Impressum, Datenschutz, Quelltext) und die Auswahlknöpfe der Anmeldung – Hinweis, kein Fehler; Lighthouse selbst bleibt offen |
| T-353 | 2026-11-02 | claude-dev | teilweise | Staging 1.1.0 wie ein Messenger abgerufen (`curl -A "WhatsApp/2.24"`): `og:title` „[Veranstaltung] 2027 – [Marke]“, Beschreibung mit Datum, Zeit, Ort, CME, `og:image` `/assets/logo/vorschau.png?v=1` (200, image/png, 11 KB), canonical; `/robots.txt` „Disallow: /“, `/sitemap.xml` 404 (Schalter aus) | Icon-Upload auf Staging nicht geprüft: Zugangsdaten der Testkonten fehlen in der Cloud-Umgebung (`SYMPOSIUM_*`) |
| T-353 | 2026-11-02 | claude-dev | bestanden | Staging 1.1.0 mit dem Testkonto der BetreiberIn (Zugangsdaten aus `SYMPOSIUM_BETREIBERIN_*`, zweiter Faktor per TOTP), Skript über HTTP: Kachel „Icon“ da; 600 × 400 abgelehnt („quadratisch“); PNG 640 px gespeichert; Startseite mit `logo-icon` statt Logo, Favicon `-512.png`, App-Symbol `-180.png`, `og:image` `-vorschau.png`; Vorschaubild ohne Anmeldung 1200 × 630, Rand Nachtblau; „Icon entfernen“ → wieder Logo kompakt und `/favicon.svg` | Staging danach wie vorher (kein Icon) |

### Noch zu prüfen

1. **Lighthouse** (T-352): in einer Sitzung, in der `npx lighthouse` erlaubt ist (Claude); der Ersatz-Check oben deckt die SEO-Punkte und Ladezeiten ab.
2. **Admin, nur in den Apps** (freiwillig): Startseite mit `?v=1` in WhatsApp und Signal einfügen – was die Apps abrufen, ist oben geprüft.
3. ~~**Zum Anmeldestart** (Checkliste): Schalter einschalten (Admin); danach prüft Claude `/robots.txt` und `/sitemap.xml` auf Produktion; Search Console meldet der Admin an.~~ Erledigt 2026-12-03: Produktion `/robots.txt` erlaubt (Team-Bereich, Konto, Links, Login gesperrt), `/sitemap.xml` 200 mit Startseite, Anmeldung, Newsletter, Impressum, Datenschutz (Claude); Staging weiter `Disallow: /` und `noindex` (Claude); Search Console Domain-Property per DNS-TXT bestätigt, Sitemap eingereicht, Status „Erfolgreich“ (Admin). 2026-12-04: Bing Webmaster Tools per CNAME bestätigt, Sitemap eingereicht (Admin); Produktion liefert die Startseite auch mit den Kennungen der Crawler von Bing, OpenAI, Anthropic und Perplexity aus (200), `robots.txt` sperrt sie nicht (Claude).

## AP-22 Team-Konten löschen, Name im Protokoll (E-82)

### Geplante Prüfungen

```yaml
- {id: T-354, ap: AP-22, was: "Name im Protokoll", wie: "lauf.php Bereich team_konten: Name wird beim Schreiben gespeichert, ohne Konto keiner, Migration 26 trägt Altdaten nach, Anzeige mit „(gelöscht)“ für Team-Konten und Teilnehmende"}
- {id: T-355, ap: AP-22, was: "Team-Konto und Einladung löschen", wie: "lauf.php Bereich team_konten: eigenes Konto und letzte aktive BetreiberIn geschützt, Teilnehmenden-Konten nicht hier, Einladung mit Link weg, Anmeldung behalten bzw. storniert (Plätze weg), Passkeys/Links/Rechte gehen mit, keine Mail; HTTP-Bereich release: Menüpunkte und Dialoge, eingerichtetes Konto nur mit eigenem Code, Einladung mit Bestätigung, Protokoll zeigt „Olaf Orga (gelöscht)“"}
- {id: T-356, ap: AP-22, was: "Browser", wie: "Stufe 3 (neue Version mit zweiter Stelle): node tools/browser/durchlauf.js; Lösch-Dialoge auf Handy und breitem Desktop (mit Code, ohne Code mit Wahl für die Anmeldung), Einladung wirklich löschen; Fotos ansehen"}
- {id: T-357, ap: AP-22, was: "Staging", wie: "Claude nach dem Merge mit dem Testkonto der BetreiberIn: Einladung anlegen (Keine Mail) und löschen; Protokoll zeigt Löschen und Namen"}
- {id: T-358, ap: AP-22, was: "Passwort vergessen bei noch nicht fertigen Konten (E-83)", wie: "lauf.php Bereich passwort_vergessen: offene Einladung bekommt Einladung neu (alter Link verfällt), gesperrte nichts, unbestätigtes Konto bekommt Bestätigungslink neu und bleibt beim Aufräumen bis zu dessen Ablauf, fertige Konten unverändert; HTTP mailings: Meldung und Mail; Browser Stufe 2 für die Seite; Staging: über die Seite mit einer offenen Einladung, Mail kommt umgeleitet beim Admin an – Claude prüft Seite und Meldung, Zustellung sieht der Admin nur, wenn er mag"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-354 | 2026-11-29 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1327 ok, 0 Fehler (vorher 1290); Bereich team_konten 145 ok | erster Lauf: „Rechte gehen mit“ rot (konto_veranstaltung ohne Fremdschlüssel) – behoben mit Migration 26; ein Lauf zeigte „Version in der Fußzeile“ rot, weil VERSION während des Laufs geändert wurde – Wiederholung grün |
| T-355 | 2026-11-29 | claude-dev | bestanden | in `lauf.php` enthalten (Bereich team_konten, HTTP release „Team-Konto und Einladung löschen“) | – |
| T-356 | 2026-11-29 | claude-dev | bestanden | Stufe 3: `node tools/browser/durchlauf.js` → 9400 ok, 0 Fehler (Chromium 3136, Firefox 3128, WebKit 3136); Fotos angesehen: Dialog „Konto löschen?“ mit Code (Desktop, WebKit), „Einladung löschen?“ mit Wahl für die Anmeldung (Handy, Chromium) | – |
| T-357 | 2026-11-29 | claude-dev | bestanden | Staging 1.2.0 mit dem Testkonto der BetreiberIn (Zugangsdaten aus `SYMPOSIUM_BETREIBERIN_*`), Skript über HTTP: eingeloggt mit zweitem Faktor; Einladung „Keine Mail“ angelegt, Menüpunkt „Einladung löschen …“, Dialog ohne Code; gelöscht (303), Meldung da, Zeile weg; Protokoll „Konto N: Einladung (nie eingerichtet) gelöscht“, Wer = Name der Test-BetreiberIn | – |
| T-358 | 2026-11-29 | claude-dev | bestanden (lokal) | `php tools/tests/lauf.php` → 1342 ok, 0 Fehler (vorher 1327; ein Lauf zeigte „Version in der Fußzeile“ rot, weil VERSION während des Laufs geändert wurde – Bereich daten wiederholt grün); Bereich passwort_vergessen 130 ok; Browser Stufe 2 `WS_STUFE=2 WS_SEITEN=konto-passwort-vergessen` → 250 ok, 0 Fehler, Fotos angesehen (Handy, Desktop) | Aufräumen löschte unbestätigte Konten trotz neuem Link – behoben (Konzept AP-22 probleme) |

### Noch zu prüfen

1. **Staging** (T-358): Claude nach dem Merge – offene Einladung anlegen (Keine Mail), „Passwort vergessen“ mit ihrer Adresse, Meldung prüfen, Einladung danach löschen. Die Mail selbst geht per Umleitung an den Admin; nachsehen ist freiwillig.

## Veranstaltungen beim Anlegen eines Team-Kontos (E-84)

### Geplante Prüfungen

```yaml
- {id: T-359, ap: E-84, was: "Auswahl und Prüfung", wie: "lauf.php Bereich team_konten: Auswahl ohne abgeschlossene Veranstaltungen, Reihe ohne laufende bleibt, „Ohne Reihe“; Prüfung lehnt fehlende und leere Wahl ab, „Alle“ ohne Einzelrechte, Veranstaltungen einer gewählten Reihe fallen als Einzelrecht weg; Rechte an abgeschlossenen bleiben beim Bearbeiten und werden genannt; Feld ohne Vorwahl, Reihe hakt ihre Veranstaltungen an"}
- {id: T-360, ap: E-84, was: "HTTP", wie: "lauf.php HTTP: Admin ohne Wahl nicht angelegt (Eingaben bleiben), mit Reihe angelegt und freigeschaltet; Dialog: leere Auswahl abgelehnt, Recht am abgeschlossenen Abend bleibt; Reihen wählbar"}
- {id: T-361, ap: E-84, was: "Browser", wie: "Stufe 3 (neue JS-Datei, Formular-CSS): node tools/browser/durchlauf.js; Anlegen: Feld ohne Vorwahl und zugeklappt, Absenden ohne Wahl gesperrt mit Hinweis, BetreiberIn blendet aus, Reihe anhaken und aufklappen, angelegt mit Reihe; Dialog mit Reihen und Aufklapp-Knopf; Fotos ansehen"}
- {id: T-362, ap: E-84, was: "Staging", wie: "Claude nach dem Merge mit dem Testkonto der BetreiberIn: Admin-Einladung (Keine Mail) mit einer Reihe anlegen, Spalte Veranstaltungen prüfen, Dialog öffnen, Einladung löschen"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-359 | 2026-12-02 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1356 ok, 0 Fehler (vorher 1342); Bereich team_konten 157 ok | V-29 meldete `.haken.einrueck` als unbenutzt – Regel entfernt |
| T-360 | 2026-12-02 | claude-dev | bestanden | `WS_TESTS=http php tools/tests/lauf.php` → 672 ok, 0 Fehler | „Team-Konten: Reihen wählbar“ prüfte das alte Markup – angepasst; Rechte-Test erwartet jetzt das erhaltene Recht am abgeschlossenen Abend |
| T-361 | 2026-12-02 | claude-dev | bestanden | Stufe 3: `node tools/browser/durchlauf.js` → 9421 ok, 0 Fehler (Chromium 3143, Firefox 3135, WebKit 3143); Fotos angesehen: Anlegen mit Reihe (Handy), Dialog mit Hinweis auf das erhaltene Recht (Handy WebKit, Desktop Firefox). Stufe 2 vorab `WS_STUFE=2 WS_SEITEN=team-konten,team-komponenten` → 315 ok, 0 Fehler, Fotos angesehen (Anlegen mit Reihe auf dem Handy, Dialog auf breitem Desktop) | erster Stufe-2-Lauf brach ab: der Klick auf „Konto anlegen“ traf den ersten (versteckten) Knopf im Formular – Selektor auf `button[type=submit]` |
| T-362 | 2026-12-02 | claude-dev | bestanden | Staging 1.2.2 mit dem Testkonto der BetreiberIn (Zugangsdaten aus `SYMPOSIUM_BETREIBERIN_*`), Chromium 390 px: eingeloggt mit zweitem Faktor; Feld beim Anlegen ohne Vorwahl und zugeklappt; Absenden ohne Wahl gesperrt mit Hinweis; BetreiberIn blendet aus; Reihe angehakt → „ganze Reihe“, Veranstaltungen gesperrt angehakt; Admin-Einladung (Keine Mail) mit der Reihe angelegt, Spalte zeigt die Reihe; Dialog zeigt sie angehakt (Foto angesehen); Einladung wieder gelöscht; keine Konsolenfehler | – |

### Noch zu prüfen

1. **Admin (optional):** Auf dem eigenen Handy ein Konto anlegen und die Reihen auf- und zuklappen.

## AP-23 Team-Navigation übersichtlicher (E-85)

### Geplante Prüfungen

```yaml
- {id: T-363, ap: AP-23, was: "Navigation und Umbenennung", wie: "lauf.php: HTTP-Bereich konto_alles (Reiter „System“ mit Zahnrad, Unterzeile mit „Gilt für <Veranstaltung>“ bzw. „Gilt für alle Veranstaltungen“, Handy-Menü mit aktueller Stelle, zwei Gruppen, aktiver Seite und genau einem offenen Zweig, Admin ohne Gruppe „Alle Veranstaltungen“, Seite „Technik“, Protokoll-Art „System“, Icons), Bereich status (Aufgabe „System“), Beispieldaten (Rechte-Liste), Grep-Test Klassen in CSS und Markup"}
- {id: T-364, ap: AP-23, was: "Browser", wie: "Stufe 3 (gemeinsames Teil Navigation, zweite Stelle der Version): node tools/browser/durchlauf.js; je Breite der passende Klickweg zu allen 16 Team-Seiten, Menü-Knopf nur auf dem Handy, zwei Gruppen, nur ein Zweig offen, Hover am Reiter, Hinweis unter System; Fotos ansehen (Reiter, Unterzeile, offenes Handy-Menü, Komponentenblatt)"}
- {id: T-365, ap: AP-23, was: "Staging", wie: "Claude nach dem Merge mit den Testkonten: als BetreiberIn Reiter „System“, Unterseite „Technik“, Hinweis „Gilt für …“; als Admin kein „System“; in Handy-Breite Menü-Knopf und Gruppen; Übersicht und Protokoll zeigen „System“"}
- {id: T-366, ap: AP-23, was: "Echtes Handy", wie: "Admin, freiwillig: Team-Bereich am Handy öffnen, Menü antippen, einen Zweig auf- und zuklappen, eine Seite wählen"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-363 | 2026-12-02 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1347 ok, 0 Fehler (vorher 1342); mit Version 1.3.0 wiederholt, gleiches Ergebnis; nach dem Merge von `main` mit PR 62 (Feld für Veranstaltungen unter Team-Konten): 1361 ok, 0 Fehler. PR 63 danach brachte nur Doku | erster Lauf nach dem Umbau: 7 Prüfungen rot (5 nannten noch „Betrieb“ oder das alte Markup, 2 zählten jedes „ open>“ der Seite und damit den offenen Zweig des Handy-Menüs) – angepasst; danach 2 neue Prüfungen rot, weil Gruppenüberschrift und „Gilt für …“ leer blieben (Name der Veranstaltung fehlte) – in `team_reiter()` behoben |
| T-364 | 2026-12-02 | claude-dev | bestanden | Stufe 3: `node tools/browser/durchlauf.js` → Chromium 3218 ok, Firefox 3210 ok, WebKit abgebrochen; nach der Korrektur `WS_WIEDERHOLEN=<alter Ordner>` nur für WebKit (E-73) → **9630 ok, 0 Fehler** (Chromium 3218, Firefox 3210, WebKit 3202). Seit dem ersten Lauf geändert: die Aufklapp-Prüfung in `durchlauf.js`, eine Zeile in `startseite.js`, VERSION und Doku; die Seite „Startseite“ deshalb zusätzlich in Chromium und Firefox: `WS_STUFE=2 WS_ENGINES=chromium,firefox WS_SEITEN=team-startseite` → 512 ok, 0 Fehler. Nach dem Merge von `main` (PR 62, 63) gezielt über alle Team-Seiten: `WS_STUFE=2 WS_ENGINES=chromium,firefox,webkit WS_SEITEN=team` → 3808 ok, 0 Fehler (Chromium 1276, Firefox 1264, WebKit 1268; Handy und breiter Desktop); der volle Lauf wurde nach dem Merge nicht wiederholt. Fotos angesehen: Reiter und Unterzeile (Chromium 1440 px, WebKit 1024 px, Firefox und Chromium 768 px), offenes Handy-Menü (Chromium, Firefox, WebKit), Komponentenblatt, README-Bild der Übersicht | WebKit-Abbruch: Die allgemeine Aufklapp-Prüfung klickte einen Zweig im geschlossenen Handy-Menü an (WebKit meldet ihn als sichtbar) – Prüfung überspringt jetzt Aufklapper in geschlossenen Aufklappern. Danach 5 Fehler in WebKit auf dem Handy bei Verwaltung → Startseite (Vorschau 26 px breiter als ihr Rahmen): vorhandener Fehler, mit einem eigenen Skript auch am Stand vor dem Umbau in gut der Hälfte von 48 Aufrufen nachgewiesen; WebKit führt `startseite.js` manchmal vor dem Laden des Stylesheets aus. Behoben (nach dem Laden noch einmal einpassen), danach 60 von 60 Aufrufen in Ordnung. Stufe 2 vorab (`WS_STUFE=2 WS_BREITEN=handy,tablet,desktop-breit WS_SEITEN=team`): erster Lauf abgebrochen, weil der neue Klickweg im Handy-Menü einen Link mit dem Bereichsnamen suchte – im Testskript behoben, danach 1755 ok, 0 Fehler |
| T-365 | 2026-12-02 | claude-dev | bestanden | Staging 1.3.0 mit den Testkonten (Zugangsdaten aus `SYMPOSIUM_BETREIBERIN_*` und `SYMPOSIUM_ADMIN_*`), Chromium, nur lesend: 18 Prüfungen ok, 0 Fehler. BetreiberIn 1440 px: Reiter mit „System“ am Ende, kein „Betrieb“; aktiver Reiter gefüllt; Verwaltung mit „Gilt für <Veranstaltung>“; System mit Status zuerst, „Technik“ zuletzt und „Gilt für alle Veranstaltungen“; Seite „Technik“ unter `/team/daten`; Protokoll zeigt die Art „System“. 768 px: alle Reiter in einer Zeile. 390 px: Menü-Knopf nennt die Stelle, zwei Gruppen, nur ein Zweig offen, Weg zu „Technik“, kein seitliches Scrollen; Vorschau der Startseite so breit wie ihr Rahmen (348/348). Admin: kein Reiter „System“, Handy-Menü ohne Gruppe „Alle Veranstaltungen“. Keine Konsolenfehler. Hover gesondert gemessen (nach dem Übergang): Fläche 14 % Weiß, Oberkante Lila 200, Unterzeile ebenso. Fotos angesehen: Hover am Reiter, offenes Handy-Menü als BetreiberIn und als Admin | Die Hover-Prüfung des ersten Skripts war zu Unrecht grün (zwei Schreibweisen von durchsichtig, mitten im Übergang gelesen) – gesondert nachgemessen und dieselbe Prüfung im Browser-Durchlauf gehärtet: `WS_STUFE=2 WS_ENGINES=chromium,firefox,webkit WS_BREITEN=desktop-breit WS_SEITEN=team-komponenten` → Hover in allen drei Engines ok; Chromium 220 ok, WebKit 204 ok, Firefox im ersten Lauf 203 ok und 1 Fehler an anderer Stelle („Herunterladen mit dem Code aus der Mail“: Mail nicht rechtzeitig gefunden), in der Wiederholung 204 ok, 0 Fehler |

### Noch zu prüfen

1. **Admin, freiwillig** (T-366): das Handy-Menü einmal am echten Handy antippen (Menü auf, Zweig auf und zu, Seite wählen). Im Browser-Durchlauf ist es in Chromium, Firefox und WebKit bei 390 px geprüft, aber nicht mit dem Finger.

## AP-24 Personen gruppiert für viele Anmeldungen (E-86)

### Geplante Prüfungen

```yaml
- {id: T-367, ap: AP-24, was: "Gruppen, Filter, Erinnerung, Mailfehler", wie: "lauf.php: Bereich personen (Gruppen nach Status, Termin, Berufsgruppe, Institution; Workshops kurz; Filter ws_warte und mailfehler, Markierung fällt nach zugestellter Mail weg; Erinnerung: Mail nur an Unbestätigte, alter Link ungültig, Frist neu, Protokoll mit Team-Konto, neuer Link bestätigt; 240 Anmeldungen: jede Person einmal je Gruppierung, Laufzeit unter 3 s); HTTP-Bereich team (Schublade, Rückweg zur offenen Gruppe, Gruppen zu, Gruppieren, Suche klappt auf, Erinnerung per POST mit Mail, Filter „Mit Konto“)"}
- {id: T-368, ap: AP-24, was: "Browser", wie: "Stufe 3 (Ende eines Arbeitspakets, basis.js geändert): node tools/browser/durchlauf.js; je Breite Schublade (rechts, Handy ganze Breite) und Spalten nach Termin; Desktop: Escape schließt die Schublade und kehrt zur offenen Gruppe zurück, Gruppen anfangs zu, Gruppieren ohne Knopf, Kachel filtert; dazu Sichtprüfung mit 240 Beispielpersonen in 1440, 768 und 390 px"}
- {id: T-369, ap: AP-24, was: "Staging", wie: "Claude nach dem Merge mit den Testkonten (nur lesend bzw. ohne Mails an echte Adressen): Kacheln, Gruppieren nach allen vier Merkmalen, Schublade öffnen und schließen in Handy- und Desktop-Breite, Escape; „Erinnerung senden“ nur, wenn ausschließlich Testadressen unbestätigt sind"}
- {id: T-370, ap: AP-24, was: "Mail nicht zugestellt (echt)", wie: "Admin, freiwillig: eine Testanmeldung mit einer nicht existierenden Adresse anlegen; sobald der Mailserver ablehnt, steht die Person unter „Mail nicht zugestellt“"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-367 | 2026-12-02 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1396 ok, 0 Fehler (vorher 1361); Bereich `personen` allein 146 ok; nach den Befunden aus dem Browser-Lauf wiederholt: 1396 ok, 0 Fehler | erster Lauf des neuen Bereichs: 2 Prüfungen rot (Zählung der Anmeldungen und Adressen nahm den Beispieldatensatz nicht mit), `beispieldaten_viele()` scheiterte an Pflichtfeldern (Institution, „Sonstige“) – angepasst |
| T-368 | 2026-12-02 | claude-dev | bestanden | Stufe 3: `node tools/browser/durchlauf.js` → Chromium 3368 ok, WebKit 3368 ok, Firefox 3359 ok und 1 Fehler (Startseiten-Vorschau unter Verwaltung folgte dem Tippen nicht: Zeitproblem, Seite unverändert); Teilwiederholung nur Firefox mit `WS_WIEDERHOLEN=<alter Ordner>` (E-73), ohne Änderung am Code → **10088 ok, 0 Fehler** (Chromium 3368, Firefox 3352, WebKit 3368). Vorher gezielt Stufe 2 (`WS_SEITEN=team-person,team-komponenten,team-personen,person-menue,team,kopf-scroll`, Chromium): 1347 ok. Fotos angesehen (Personen nach Termin in drei Breiten, Schublade Desktop und Handy, Komponentenblatt) | erster voller Lauf abgebrochen: Auswahl-Prüfung stellte „Gruppieren“ um und verließ die Seite mit der Schublade; Komponentenblatt auf dem Handy 147 px zu breit (Etiketten ohne Umbruch). Behoben, siehe Konzept AP-24 Probleme. Die Menü-Behebung (24d) ist im vollen Lauf enthalten |
| T-369 | 2026-12-02 | claude-dev | bestanden | Staging 1.4.0 mit dem Testkonto Admin (Zugangsdaten aus `SYMPOSIUM_ADMIN_*`), Chromium, nur lesend (keine Erinnerung gesendet): 17 Prüfungen ok, 0 Fehler. Gruppen anfangs zu; „Gruppieren“ nach Termin, Berufsgruppe, Institution, Status schickt sofort ab; Spalten Desktop und Handy wie vereinbart; Schublade rechts (600 px) bzw. Handy ganze Breite; Escape schließt und führt zur offenen Gruppe zurück; Personen-Menü schließt bei Klick daneben und mit Escape; kein seitliches Scrollen, keine Konsolenfehler | Staging hat nur wenige Personen und nichts zu erledigen: die Kacheln erscheinen dort nicht (richtig so); sie sind lokal und im Browser-Durchlauf geprüft |

### Noch zu prüfen

1. **Admin, freiwillig** (T-370): eine Anmeldung mit einer Adresse, die es nicht gibt, um die Markierung „Mail nicht zugestellt“ mit einer echten Ablehnung des Mailservers zu sehen. Lokal ist sie nur mit einem gesetzten Fehlerstatus geprüft.

## E-87 Offene Stationen in Lila (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-371, ap: E-87, was: "Darstellung", wie: "lauf.php (Konventionen: neues Token, Klassen); Browser Stufe 2 (Oberfläche einzelner Seiten, nur CSS): WS_STUFE=2 WS_SEITEN=start,programm,team-programm,team-komponenten; Fotos ansehen: Zeitraster Desktop, Liste Handy, Etikett"}
- {id: T-372, ap: E-87, was: "Staging", wie: "Claude nach dem Merge: Startseite mit Programm in Desktop- und Handy-Breite ansehen (ohne Anmeldung)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-371 | 2026-12-02 | claude-dev | bestanden | Stufe 2: `WS_STUFE=2 WS_SEITEN=start,programm,team-programm,team-komponenten node tools/browser/durchlauf.js` → 497 ok, 0 Fehler (Chromium, Handy und breiter Desktop). Fotos angesehen: Station „Reanimation im Kreis“ im Zeitraster lila gestreift mit lila Rahmen, Etikett „OFFEN“ lila gefüllt; Handy-Liste mit Streifen und lila Kante; Text gut lesbar. `php tools/tests/lauf.php` → 1396 ok, 0 Fehler | – |
| T-372 | 2026-12-02 | claude-dev | bestanden | Staging 1.4.1 ohne Anmeldung, Chromium 1440 und 390 px: Station „Reanimation im Kreis“ im Zeitraster lila gestreift mit lila Rahmen (Rahmenfarbe rgb(180, 140, 255)), in der Handy-Liste ebenso; Etikett „OFFEN“ lila gefüllt; kein seitliches Scrollen, keine Konsolenfehler; Foto angesehen | – |

### Noch zu prüfen

Nichts.

## Release 1.4.2 und E-88 Versionsangabe an CSS und JavaScript

### Geplante Prüfungen

```yaml
- {id: T-373, ap: Release, was: "Release 1.4.2 vorbereiten und Produktion prüfen", wie: "vorher Stufe 3 und lauf.php auf main, Migrationen seit v1.2.1, R-10 im Diff v1.2.1..main; nach dem Tag (Admin) Lauf „Auslieferung“ grün, Produktion ohne Anmeldung: Seiten, Antwortzeiten, Linkvorschau, robots.txt/sitemap.xml, /team, /health ohne Token, offene Stationen in Desktop- und Handy-Breite"}
- {id: T-374, ap: E-88, was: "Versionsangabe", wie: "lauf.php HTTP-Bereich (site.css, basis.js, Logo und Spamschutz-Worker mit ?v=<Version>, keine Datei unter /assets/ ohne, CSS mit Versionsangabe wird ausgeliefert); Browser Stufe 3 (Seitenkopf jeder Seite, vor einem Release auf Produktion)"}
- {id: T-375, ap: E-88, was: "Produktion 1.4.3", wie: "Claude nach dem Tag v1.4.3 (Admin): Startseite bindet site.css?v=1.4.3 ein, Datei wird ausgeliefert, Seite wie bisher (Desktop und Handy, keine Konsolenfehler)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-373 | 2026-12-02 | claude-dev | bestanden mit Befund | Vorher auf main (1.4.2): Stufe 3 **10096 ok, 0 Fehler** (Chromium 3368, Firefox 3360, WebKit 3368), `lauf.php` 1396 ok; keine Migrationen seit v1.2.1, `config.php` unverändert; R-10 im Diff sauber (nur Platzhalter). Release v1.4.2 durch den Admin, Lauf „Auslieferung“ grün (Prüfung und Abgleich). Produktion ohne Anmeldung: Startseite, Anmeldung, Impressum, Datenschutz 200 in 0,6–1,0 s; `/team` 303 zum Login; `/health` ohne Token 404; Linkvorschau (og:title, og:description, og:url); offene Stationen lila gestreift, Etikett lila (1440 und 390 px, keine Konsolenfehler, kein seitliches Scrollen) | **Befund:** `site.css` mit 30 Tagen, `basis.js` mit 7 Tagen Speicherdauer und ohne Versionsangabe eingebunden – wer Produktion vorher geöffnet hatte, sah die alte Gestaltung → E-88. Hinweis: Produktion ist für Suchmaschinen noch gesperrt (noindex, robots.txt „Disallow: /“, sitemap.xml 404); der Schalter steht unter System → Technik (Checkliste Anmeldestart), dem Admin gemeldet |
| T-374 | 2026-12-02 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1399 ok, 0 Fehler (vorher 1396; 3 neue HTTP-Prüfungen). Stufe 3: Chromium 3368 ok, WebKit 3368 ok, Firefox 3359 ok und 1 Fehler („Vorschau folgt dem Tippen“); nach der Korrektur der Prüfung Teilwiederholung nur Firefox (E-73) → **10088 ok, 0 Fehler** (Chromium 3368, Firefox 3352, WebKit 3368) | Firefox-Fehler zum zweiten Mal in vier Läufen; nachgestellt mit eigenem Skript (Firefox, Verwaltung → Startseite, Tippen unter Last mit 250 gleichzeitigen Anfragen): 3 von 3 nach 12 s ohne neuen Titel, mit 90 s Frist 3 von 3 nach 14 s richtig – die Vorschau hängt nicht, der eingebaute Server arbeitet nacheinander. Prüfung wartet jetzt bis 30 s auf den getippten Titel; startseite.js unverändert |
| T-375 | 2026-12-03 | claude-dev | bestanden | Mit dem Release 1.5.0 auf Produktion (E-88 und AP-25 zusammen, Admin 2026-12-03): siehe T-379 | – |

### Noch zu prüfen

Nichts (T-375 mit dem Release 1.5.0 erledigt, siehe T-379).

## AP-25 Programm-Pflege und Dozierende über die volle Breite, Vorschau beim Bearbeiten (E-89)

### Geplante Prüfungen

```yaml
- {id: T-376, ap: AP-25, was: "Vorschau-Daten, Anzeige, Auftritte, Seiten", wie: "lauf.php Bereich programm_pflege (Formularwerte ersetzen den Punkt, neue Termine negativ, nichts gespeichert, Fehler stören nicht; nur Block bzw. Zeile mit offenem Popup; Startseite unverändert; Auftritte je Person nach Beginn, auch über Termine); HTTP (Kopfzeile, Schublade mit Vorschau, Zeile mit Ort und Belegung, Vorschau-Seite einbettbar und ohne Speichern, nur POST mit CSRF und Login, nach dem Ziehen ?markiert=; Dozierende: Tabelle, Filter „Unvollständig“, Sortieren, Schublade, Vorschau)"}
- {id: T-377, ap: AP-25, was: "Browser", wie: "Stufe 3 (Ende eines Arbeitspakets, neues Skript): Spalten der Liste je Breite, Schublade mit Vorschau (Block und Popup), Vorschau folgt dem Tippen (Programm und Dozierende), Speichern lässt die Schublade offen, Ziehen und Zuordnen wie bisher; Fotos ansehen"}
- {id: T-378, ap: AP-25, was: "Staging", wie: "Claude nach dem Merge mit den Testkonten: Programm in Desktop-, Tablet- und Handy-Breite, Schublade und Vorschau (ohne Speichern), Dozierende mit Filter und Sortieren"}
- {id: T-379, ap: AP-25, was: "Produktion (Release mit 1.4.3)", wie: "Claude nach dem Release: Startseite bindet CSS und Skripte mit ?v=<Version> ein, Seiten ohne Anmeldung wie bisher, Linkvorschau, Konsolenfehler"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-376 | 2026-12-03 | claude-dev | bestanden | `php tools/tests/lauf.php` → 1422 ok, 0 Fehler (vorher 1399; Bereich `programm_pflege` 14, HTTP 9 neu) | – |
| T-377 | 2026-12-03 | claude-dev | bestanden | Stufe 2 vorab (`WS_SEITEN=team-programm,team-dozierende,team-komponenten,start`, Chromium) → 553 ok, 0 Fehler; Stufe 3: `node tools/browser/durchlauf.js` → **10168 ok, 0 Fehler** (Chromium 3392, Firefox 3384, WebKit 3392). Fotos angesehen (Programm in drei Breiten, Schublade mit Vorschau, Dozierende Tabelle und Schublade) | erster Stufe-2-Lauf brach ab (Weiterleitung nach dem Ziehen öffnete die Schublade über der Liste) – behoben, siehe Konzept AP-25 |
| T-378 | 2026-12-03 | claude-dev | bestanden | Staging 1.5.0 mit dem Testkonto Admin (Zugangsdaten aus `SYMPOSIUM_ADMIN_*`), Chromium in 1440, 768 und 390 px, nichts gespeichert: 25 Prüfungen ok. Programm-Spalten je Breite, kein seitliches Scrollen, Schublade mit Vorschau (Zeitraster und Popup), Vorschau folgt dem Tippen, Escape schließt ohne Speichern; Dozierende-Tabelle, Filter „Unvollständig“, Sortieren nach Programmpunkten, Vorschau folgt dem Tippen; Assets mit `?v=1.5.0`; keine Konsolenfehler | Erster Durchgang meldete auf dem Desktop „Vorschau folgt dem Tippen“ rot: Das Prüfskript wartete auf den Titel in der Handy-Liste, die dort ausgeblendet ist. Am Popup nachgeprüft grün, Foto zeigt den getippten Titel in Zeitraster und Popup |
| T-379 | 2026-12-03 | claude-dev | bestanden | Release `v1.5.0` durch den Admin, Lauf „Auslieferung v1.5.0“ grün. Produktion ohne Anmeldung: Startseite, Anmeldung, Impressum, Datenschutz, Newsletter 200 in 0,7–1,0 s; `/team` 303, `/health` ohne Token 404; Linkvorschau (og:title); CSS, Skripte und Logo mit `?v=1.5.0` eingebunden und ausgeliefert (200, neue Regeln in `site.css` vorhanden, Speicherdauer weiter 30 Tage – durch die Versionsangabe ohne Wirkung); offene Stationen lila (1440 und 390 px, keine Konsolenfehler, kein seitliches Scrollen) | Damit ist auch T-375 (E-88 auf Produktion) erledigt; Produktion weiter für Suchmaschinen gesperrt (Schalter beim Admin, Checkliste Anmeldestart) |

### Noch zu prüfen

Nichts.

## E-90 Helle Schrift auf Dunkelblau gedämpft (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-380, ap: E-90, was: "Farben", wie: "lauf.php (Tokens, Klassen); Browser Stufe 3 (CSS-Grundlagen: Textfarbe jeder Seite); Fotos ansehen: Startseite, Programm, Team-Seiten, Dialoge, Editor-Fläche (dunkle Schrift auf Weiß unverändert)"}
- {id: T-381, ap: E-90, was: "Staging und Produktion", wie: "Claude nach dem Merge bzw. Release ohne Anmeldung: berechnete Farben von Fließtext und Titel, Kontrast; Admin: Eindruck am eigenen Bildschirm"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-380 | 2026-12-03 | claude-dev | bestanden | `php tools/tests/lauf.php` (ohne Datenbank) → 117 ok. Stufe 3: Chromium 3392 ok, WebKit 3392 ok, Firefox 1 Fehler („Vorschau folgt dem Tippen“, Startseite); nach Korrektur der Prüfungen Teilwiederholung nur Firefox (E-73), zuletzt **10160 ok, 0 Fehler** (Chromium 3392, Firefox 3376, WebKit 3392). Fotos angesehen (Startseite: Fließtext gedämpft, Titel und Zeiten heller, Lila und Rot unverändert) | **Ursache des wiederkehrenden Firefox-Fehlers gefunden:** Mit einer Diagnose im Durchlauf (iframe-Inhalt und Foto bei Abweichung) zeigte sich, dass die Vorschau den getippten Titel richtig anzeigte; Firefox tauscht beim Neuladen das Dokument im iframe aus, und ein Lesen in diesem Moment brach ab. Nur nach Chromium im selben Lauf (2 von 2 Läufen „Chromium, dann Firefox“ nachgestellt: 1 Fehler). Die Prüfungen lesen jetzt wiederholt bis 30 s (Helfer `imRahmen()` für die Vorschauen von Programm und Dozierenden, wo derselbe Fehler in der ersten Teilwiederholung auftrat); danach 2 von 2 Läufen „Chromium, dann Firefox“ grün. Seite und startseite.js unverändert; die frühere Erklärung „langsamer Testserver“ (T-374) war nicht die Ursache |
| T-381 | 2026-12-03 | claude-dev | bestanden | Staging nach Merge (Version 1.5.2) und Produktion nach Release `v1.5.2` (Lauf „Auslieferung v1.5.2“ grün), je ohne Anmeldung bei 1440 und 390 px: `site.css?v=1.5.2` ausgeliefert; berechnete Farben Fließtext rgb(228, 234, 241) = (Farbwert), Titel, Programmtitel und Uhrzeiten rgb(238, 242, 247) = (Farbwert); keine Konsolenfehler, kein seitliches Scrollen; Fotos angesehen. Produktion: Startseite, Anmeldung, robots.txt, sitemap.xml 200 in 0,4–1,0 s. Eindruck am eigenen Bildschirm: Admin hat nach Ansicht auf Staging das Release angelegt | Pausen-Zeilen („Ankommen …“, „Abschluss“) bleiben wie bisher grau (`.pp.pause h3`, gewollt) |

### Noch zu prüfen

Nichts.

## E-91 Strukturierte Daten für Google vervollständigt (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-382, ap: E-91, was: "Daten und Einstellung", wie: "lauf.php: Bereich vorschau (Preis leer/0/12,50, Eingaben 0,00 12,5 15 und Ablehnungen, Vortragende je Name einmal, ohne Ort keine location und Hinweis), HTTP Technik-Seite mit und ohne Ort"}
- {id: T-383, ap: E-91, was: "Oberfläche", wie: "Browser Stufe 2 (WS_STUFE=2 WS_SEITEN=team-daten,team-einstellungen): Hinweis im Kasten Suchmaschinen, Feld Teilnahmebeitrag; Fotos ansehen"}
- {id: T-384, ap: E-91, was: "Staging und Produktion", wie: "Claude nach Merge bzw. Release ohne Anmeldung: JSON-LD der Startseite lesen (location, offers.price/priceCurrency, performer); auf Staging mit Testkonto Technik-Seite und Feld; Admin: Ort und Beitrag auf Produktion eintragen, Search Console „Fehlerbehebung überprüfen“"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-382 | 2026-12-04 | claude-dev | bestanden | `php tools/tests/lauf.php` mit Testdatenbank → **1444 ok, 0 Fehler** (Bereiche vorschau und veranstaltung: 209 ok) | Der erste volle Lauf hatte 3 Fehler (Versionsangabe 1.5.4 erwartet, 1.6.0 geliefert), weil `VERSION` während des Laufs hochgestuft wurde; Wiederholung ohne Änderung grün |
| T-383 | 2026-12-04 | claude-dev | bestanden | Stufe 2: `WS_STUFE=2 WS_SEITEN=team-daten,team-einstellungen node tools/browser/durchlauf.js` → **466 ok, 0 Fehler** (Chromium, Handy und breiter Desktop). Fotos angesehen: Einstellungen mit Zeile „Beitrag –“ in den Grunddaten, Technik mit Kasten „Suchmaschinen“ (mit Ort kein Hinweis) | Der Hinweis ohne Ort und das offene Feld „Teilnahmebeitrag“ erscheinen im Durchlauf nicht (Beispieldaten haben einen Ort, die Kachel ist zu); Markup per HTTP-Test geprüft, Ansicht auf Staging (T-384) |
| T-384 | 2026-12-04 | claude-dev | teilweise (Staging bestanden) | Staging 1.6.0 nach Merge. Ohne Anmeldung: JSON-LD der Startseite mit `location` („Hörsaal Testklinik“) und `performer` (Dr. Erika Muster, Ben Beispiel), ohne Preis. Mit dem Testkonto der BetreiberIn (Zugangsdaten aus `SYMPOSIUM_BETREIBERIN_*`, zweiter Faktor per TOTP), Playwright: Feld „Teilnahmebeitrag (Euro)“ in den Grunddaten, 0 gespeichert → `price` "0", `priceCurrency` EUR, Übersicht „kostenlos“; Ort kurz geleert → roter Hinweis im Kasten „Suchmaschinen“ mit Name und Kürzel, Link `/team/einstellungen?va=1#veranstaltung` öffnet die Einstellungen, keine `location`; Ort und Beitrag danach wie vorher (Hinweis weg); 1440 und 390 px, kein seitliches Scrollen, keine Konsolenfehler; Fotos angesehen | Produktion: noch kein Ort eingetragen (JSON-LD ohne `location`, Stand 2026-12-04) – Admin; Produktion nach dem Release offen |
| T-384 | 2026-12-10 | claude-dev | bestanden (Produktion) | Release `v1.6.0` durch den Admin, Lauf „Auslieferung v1.6.0“ grün; Ort und Teilnahmebeitrag 0 vom Admin eingetragen. Produktion ohne Anmeldung: `site.css?v=1.6.0`; JSON-LD der Startseite mit `location` (Ort mit Adresse), `offers.price` "0" und `priceCurrency` EUR, `performer` aus dem Programm; Startseite, Anmeldung, robots.txt, sitemap.xml 200 | `performer` enthält auch den Eintrag „Organisationsteam“ (bei Dozierenden der Begrüßung gepflegt) als Person – für Google unkritisch; Admin 2026-12-10: bleibt so (E-92 (5)). Search Console „Fehlerbehebung überprüfen“ beim Admin |

### Noch zu prüfen

1. **Admin:** in der Search Console unter „Events“ auf „Fehlerbehebung überprüfen“; Google bestätigt nach einigen Tagen per Mail.

## E-92 Adresse des Orts getrennt vom angezeigten Ort (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-385, ap: E-92, was: "Felder, Google-Daten, Link, Mails", wie: "lauf.php: Bereich vorschau (PostalAddress mit DE, ohne Adresse Ort-Text, ohne Ort-Text Adresse als Name, Route-Link und Eckdaten, PLZ fünf Ziffern, nur zusammen, Zeile in der Anmeldungsübersicht); HTTP Technik-Hinweis nur ohne Ort und Adresse"}
- {id: T-386, ap: E-92, was: "Oberfläche", wie: "Browser Stufe 2 (WS_STUFE=2 WS_SEITEN=start,team-einstellungen): Eckdaten mit „Route planen“, Felder in den Grunddaten; Fotos ansehen"}
- {id: T-387, ap: E-92, was: "Staging und Produktion", wie: "Claude nach Merge bzw. Release: JSON-LD (PostalAddress), Startseite mit Link (1440 und 390 px), auf Staging mit Testkonto Felder speichern und eine Testmail-Übersicht ansehen, soweit ohne Postfach möglich; Admin: Adresse auf Produktion eintragen, Ort kürzen"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-385 | 2026-12-10 | claude-dev | bestanden | `php tools/tests/lauf.php` mit Testdatenbank → **1457 ok, 0 Fehler** | Drei bestehende Prüfungen angepasst: Zusammenfassung „Wo“ nennt jetzt Ort und Adresse; „Programm ohne externe Ressourcen“ zählt nur noch geladene Dateien (`src`, `<link href>`), nicht Links in `<a>` – sonst schlug der neue Kartenlink an; der E-91-Hinweis „ohne Ort“ setzt jetzt auch eine leere Adresse voraus |
| T-386 | 2026-12-10 | claude-dev | bestanden | Stufe 2: `WS_STUFE=2 WS_SEITEN=start,team-einstellungen node tools/browser/durchlauf.js` → **526 ok, 0 Fehler** (Chromium, Handy und breiter Desktop; neue Prüfung „Route planen“: sichtbar, neuer Tab, Google-Maps-Adresse). Fotos angesehen: Eckdaten mit kleinem Link unter dem Ort (Handy und Desktop), Grunddaten „Wo“ mit Ort · Adresse | Die geöffneten Adressfelder erscheinen im Durchlauf nicht im Foto; Ansicht auf Staging (T-387). README-Bilder nicht neu (kleiner Link, keine deutliche Änderung) |
| T-387 | 2026-12-10 | claude-dev | teilweise (Staging bestanden) | Staging 1.7.0 nach Merge, Testkonto der BetreiberIn (Zugangsdaten aus `SYMPOSIUM_BETREIBERIN_*`, zweiter Faktor per TOTP), Playwright: nur Straße → PLZ und Stadt als fehlend gemeldet, nichts gespeichert; PLZ-Feld mit Ziffern-Tastatur; Straße, PLZ, Stadt gespeichert → JSON-LD `location.name` „Hörsaal Testklinik“ mit `PostalAddress` (Land DE); Startseite 1440 und 390 px: „Route planen“ unter dem Ort, Google-Maps-Suche, neuer Tab, kein seitliches Scrollen; danach Adresse wieder leer (JSON-LD wieder mit Ort-Text, kein Link); keine Konsolenfehler; Fotos angesehen | Adresszeile in den Mails nicht auf Staging gesehen (kein Postfach; durch `lauf.php` abgedeckt). Hilfetext am Ort sagte „in den Feldern darunter“, die Felder stehen auf breitem Bildschirm daneben → Text angepasst (1.7.1). Produktion nach dem Release offen |
| T-387 | 2026-12-10 | claude-dev | bestanden (Produktion) | Release `v1.7.0` durch den Admin, Lauf „Auslieferung v1.7.0“ grün, `site.css?v=1.7.0`. Admin hat Adresse eingetragen und den Ort gekürzt. Produktion ohne Anmeldung, 1440 und 390 px: JSON-LD `location.name` „Vortragssaal, 5. OG, Ärztehaus am Klinikum Kempten“ mit `PostalAddress` (Robert-Weixler-Str. 48a, 87439 Kempten, DE); Eckdaten: Ort in zwei Zeilen (Handy) mit „Route planen“ (Google-Maps-Suche, neuer Tab); kein seitliches Scrollen, keine Konsolenfehler; Startseite, Anmeldung, robots.txt, sitemap.xml 200 in 0,4–0,7 s; Foto angesehen | – |

### Noch zu prüfen

Nichts.

## E-93 Programm auf der Startseite im Kasten (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-388, ap: E-93, was: "Markup", wie: "lauf.php: Bereich startseite (Programm im .kasten.akzent-kasten, auch ohne Zeile und Überschrift)"}
- {id: T-389, ap: E-93, was: "Oberfläche", wie: "Browser Stufe 2 (WS_STUFE=2 WS_SEITEN=start,team-programm): Startseite und Programm-Vorschau mit Kasten, Workshop-Raster im Kasten; Fotos ansehen"}
- {id: T-390, ap: E-93, was: "Staging und Produktion", wie: "Claude nach Merge bzw. Release: Startseite ohne Anmeldung (1440 und 390 px), kein seitliches Scrollen, keine Konsolenfehler"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-388 | 2026-12-17 | claude-dev | bestanden | `php tools/tests/lauf.php` mit Testdatenbank → **1457 ok, 0 Fehler** | Eine bestehende Prüfung im Bereich startseite angepasst: Programm ohne Überschrift steht jetzt in `<div class="kasten akzent-kasten">` |
| T-389 | 2026-12-17 | claude-dev | bestanden | Stufe 2: `WS_STUFE=2 WS_SEITEN=start,team-programm node tools/browser/durchlauf.js` → **443 ok, 0 Fehler** (Chromium, Handy und breiter Desktop). Fotos angesehen: Startseite und Programm-Vorschau mit Kasten und lila Kante, Workshop-Raster (Desktop) und Workshop-Zeilen (Handy) auf dunklem Grund, eigene Plätze mit weißem Rahmen | Erster Lauf: Workshop-Zeilen auf dem Handy hatten dieselbe Fläche wie der Kasten, und Kasten- plus Seitenrand machten die Zeilen eng → Raster und Zeilen im Kasten auf `--bg`, Kastenrand unter 760 px 16/12 px; zweiter Lauf wie oben. Stufe 2 genügt: nur Regeln für das Programm im Kasten, keine gemeinsamen Teile. README-Bilder neu erzeugt und angesehen: kein gezeigter Ausschnitt enthält den Kasten, daher nicht übernommen |

### Noch zu prüfen

1. **T-390 (Claude):** nach Merge Staging, nach Release Produktion – Startseite ohne Anmeldung ansehen.

## E-94 Vortragsblock im Programm (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-391, ap: E-94, was: "Logik und Markup", wie: "lauf.php: Bereich vortragsblock (Zeit, Zuordnen, Ziehen, Umstellen, Verwerfen, Vorschau, Bescheinigung) und alle übrigen Bereiche"}
- {id: T-392, ap: E-94, was: "Oberfläche", wie: "Browser Stufe 3 (JavaScript-Datei geändert): Startseite in allen Breiten, Anlegen, Ziehen auf den leeren Block, Station abgewiesen; Fotos ansehen"}
- {id: T-393, ap: E-94, was: "Staging und Produktion", wie: "Claude nach Merge: Staging mit Testkonto (Block anlegen, Vorträge zuordnen, veröffentlichen, zurücksetzen); nach Release Produktion ohne Anmeldung (1440 und 390 px)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-391 | 2026-12-22 | claude-dev | bestanden | `php tools/tests/lauf.php` mit Testdatenbank → **1476 ok, 0 Fehler** | Die Bescheinigung ließ bisher jeden Vortrag mit Block-Zuordnung aus; Vorträge im Vortragsblock zählen jetzt zum Plenum |
| T-392 | 2026-12-22 | claude-dev | teilweise | Stufe 3, je Engine ein eigener Lauf, gleichzeitig: Chromium **3428 ok, 0 Fehler**; Firefox **3411 ok, 1 Fehler**; WebKit **3356 ok, dann abgebrochen**. Die Prüfungen zum Vortragsblock sind in allen drei Engines grün. Fotos angesehen (Chromium): Startseite Handy, Tablet, breiter Desktop und Tagesplan wie Entwurf A | Firefox: „team-startseite: Vorschau folgt dem Tippen“ (Text stand in der Vorschau, vermutlich zu spät unter Last). WebKit: interner Fehler des Browsers bei „tablet start-ohne-va“, die Seiten danach sind ungeprüft. Beide nicht im geänderten Bereich; Ursache noch nicht belegt, Wiederholung läuft |
| T-392 | 2026-12-22 | claude-dev | bestanden, kein voller WebKit-Lauf ganz ohne Fehler | Wiederholung: Firefox **3412 ok, 0 Fehler**; WebKit **3411 ok, 1 Fehler** (bis zum Ende durchgelaufen, kein Absturz mehr); danach WebKit gezielt (`WS_SEITEN=team-einstellungen,start`) **524 ok, 0 Fehler**, mit berichtigtem Skript (`team-einstellungen`, 1.8.1) **428 ok, 0 Fehler**; Chromium gezielt `team-komponenten` **332 ok, 0 Fehler** | WebKit: „team-einstellungen: Fehler markiert, Kachel offen“ – der Durchlauf wartete nach dem Absenden nicht sicher auf die neue Seite; wahrscheinliche Ursache, im Skript behoben; voller WebKit-Lauf damit steht aus. Erster gezielter Chromium-Lauf neben zwei anderen Läufen: 2 Fehler bei der Passkey-Abfrage im Adressfeld (E-75), ohne Nebenlast nicht wieder aufgetreten, Ursache nicht belegt |
| T-393 | 2026-12-22 | claude-dev | bestanden | Staging 1.8.0, Testkonto der BetreiberIn: Vortragsblock angelegt, VT 01 zugeordnet → Zeit des Blocks 18:15–18:45, Vorschau mit Kasten bei 1440 und 390 px, kein seitliches Scrollen, keine Konsolenfehler; danach verworfen, nichts veröffentlicht. Produktion ohne Anmeldung: `site.css?v=1.8.0`, Startseite, Anmeldung, robots.txt, sitemap.xml 200 in 0,5–0,7 s, kein seitliches Scrollen, keine Konsolenfehler Nach dem Umstellen durch den Admin: „Präklinische Notfallnarkose“ 18:45–19:35 mit 3 Vorträgen untereinander, Fotos bei 1440 und 390 px angesehen | – |

### Noch zu prüfen

1. T-392: voller WebKit-Lauf mit dem berichtigten Skript → erledigt mit T-399 (2026-12-23).

## AP-26 bis AP-29 Neues Designsystem (E-95)

### Geplante Prüfungen

```yaml
- {id: T-394, ap: E-95, was: "Konzept", wie: "YAML-Blöcke lesbar, IDs eindeutig, keine Interna (R-10); lauf.php ohne Datenbank"}
- {id: T-395, ap: AP-26, was: "Git-Tag design-alt-plakat", wie: "Claude, sobald der Admin ihn gesetzt hat: zeigt auf Commit 7242099, keine Auslieferung ausgelöst"}
- {id: T-396, ap: AP-26, was: "Archiv", wie: "komponenten.html als Datei in allen drei Engines (Schriften, Bilder, Fehler, kein Netzabruf); Vergleich mit dem Foto aus der App; Originale gleich dem Tag; alle Fotos ansehen; keine echten Daten"}
- {id: T-397, ap: AP-27, was: "Teil 1: zentrale Farben, Name und Logo", wie: "lauf.php mit Testdatenbank; Gegenprobe der beiden neuen Konventionstests mit absichtlich falschen Werten"}
- {id: T-398, ap: AP-27, was: "Teil 1: keine sichtbare Änderung", wie: "bildvergleich.js gegen den Stand davor (Seiten, Mails, PDF, Excel); Gegenprobe mit zwei absichtlich geänderten Farben"}
- {id: T-399, ap: AP-27, was: "Teil 1: Browser", wie: "Stufe 3, weil Kopfleiste und Seitenrahmen betroffen sind; je Engine ein Lauf mit eigener Datenbank"}
- {id: T-400, ap: AP-27, was: "Teil 1 auf Staging", wie: "Claude nach dem Merge: Startseite, Linkvorschau, Team-Bereich, Vorschau eines Mailings, Bescheinigung"}
- {id: T-401, ap: AP-27, was: "Teil 2: Bausteine Knopf und Kasten", wie: "lauf.php mit Testdatenbank, neue Prüfungen der Bausteine in formular_helfer.php"}
- {id: T-402, ap: AP-27, was: "Teil 2: keine sichtbare Änderung", wie: "bildvergleich.js gegen main, mit Einmal-Links, Nachrück-Angebot und zweitem Login-Schritt; Fotos ansehen"}
- {id: T-403, ap: AP-27, was: "Teil 2: Browser", wie: "Stufe 3, weil Knöpfe, Formulare und Login betroffen sind; je Engine ein Lauf"}
- {id: T-404, ap: AP-27, was: "Teil 2 auf Staging", wie: "Claude nach dem Merge: öffentliche Seiten, Anmeldung, Konto und Login mit den Testkonten"}
- {id: T-405, ap: AP-27, was: "Kopfzeile in der Mailing-Vorschau (O-59)", wie: "HTTP-Test und Browser Stufe 2 (nur die Mailing-Seiten betroffen); Foto ansehen; Bildvergleich: nur Mailing-Vorschau und Komponentenblatt weichen ab"}
- {id: T-406, ap: AP-27, was: "Teil 3: Bausteine im Team-Bereich, Tabelle und Filter-Knopf", wie: "lauf.php mit Testdatenbank, neue Prüfungen in formular_helfer.php; kein Knopf in einem Aufklapp-Kopf"}
- {id: T-407, ap: AP-27, was: "Teil 3: keine sichtbare Änderung, gleiche Bedienelemente", wie: "bildvergleich.js gegen main, neu mit Vergleich der Bedienelemente; Gegenprobe mit dem gefundenen Fehler"}
- {id: T-408, ap: AP-27, was: "Teil 3: Browser", wie: "Stufe 3, weil alle Team-Seiten betroffen sind; je Engine ein Lauf; Fotos ansehen"}
- {id: T-409, ap: AP-27, was: "Teil 3 auf Staging", wie: "Claude nach dem Merge: alle Team-Seiten als BetreiberIn, Einstellungs-Kachel aufklappen, Schublade bei Personen und Programm"}
- {id: T-410, ap: AP-27, was: "Teil 4: Test für direkt geschriebene Bausteine", wie: "lauf.php mit Testdatenbank; Gegenprobe mit falschen und richtigen Beispielen im Test selbst"}
- {id: T-411, ap: AP-27, was: "Teil 4: keine sichtbare Änderung, Browser", wie: "bildvergleich.js gegen main; Stufe 3, weil das Arbeitspaket endet; Fotos ansehen"}
- {id: T-412, ap: AP-27, was: "Teil 4 auf Staging", wie: "Claude nach dem Merge: Umfang wie T-409, dazu Chips im Programm und Kacheln der Newsletter-Seite"}
- {id: T-441, ap: AP-29, was: "Neues Erscheinungsbild: Funktionen unverändert", wie: "lauf.php mit Testdatenbank und Installer, in Teilen; Erwartungen an das Aussehen angepasst; neue Tests für Vorschaubild, Datumskasten, Newsletter-Auswahl"}
- {id: T-442, ap: AP-29, was: "Bescheinigung im neuen Aussehen mit den Regeln aus 30e", wie: "Lage jedes Worts aus dem PDF gegen Rand, Stempel und Unterschrift, fünf Fälle; PDFs ansehen"}
- {id: T-443, ap: AP-29, was: "Browser", wie: "Stufe 3, weil gemeinsame Teile, CSS und Skripte neu sind; Fotos ansehen"}
- {id: T-444, ap: AP-29, was: "Neues Erscheinungsbild auf Staging", wie: "Claude nach dem Merge mit den Testkonten; Admin: Mail im eigenen Postfach, Bescheinigung ausgedruckt, Handy, Passkey in Safari"}
- {id: T-445, ap: AP-29, was: "Neues Erscheinungsbild auf Produktion", wie: "Claude nach dem Release ohne Anmeldung; Admin: Vorschaubild in WhatsApp oder Signal"}
- {id: T-446, ap: AP-29, was: "Höchstbreite auf großen Bildschirmen, Umlaute im Vorschaubild", wie: "lauf.php (vorschau: Zeichennummern, gleiche Buchstaben); Browser Stufe 3 mit Messung der Startseite auf 2000 px"}
- {id: T-447, ap: AP-29, was: "Programm mit langen Texten, & in Beschreibungen", wie: "lauf.php (vereinheitlichung, vortragsblock); Browser Stufe 3 mit beispieldaten_lange_texte() in allen Breiten; nach dem Release Startseite auf Produktion mit den echten Texten"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-394 | 2026-12-23 | claude-dev | bestanden | Alle YAML-Blöcke lesbar, keine doppelten IDs; `php tools/tests/lauf.php` ohne Datenbank → **117 ok, 0 Fehler** | Datenbank- und HTTP-Tests laufen im Prüf-Workflow des PR; Browser-Durchlauf entfällt (nur Doku) |
| T-395 | 2026-12-23 | claude-dev | bestanden | `git ls-remote --tags origin` → `design-alt-plakat` zeigt auf `7242099`; kein Lauf der Auslieferung durch den Tag; neuestes Release weiterhin v1.8.0 | Vom Admin gesetzt, Push aus der Cloud-Umgebung war abgelehnt |
| T-396 | 2026-12-23 | claude-dev | bestanden | Chromium, Firefox, WebKit: je 6 Schriftschnitte geladen, alle Bilder da, 0 Fehler; kein Netzabruf (Chromium); Foto ohne Server gleich dem aus der App (Bildvergleich: 0 abweichende Pixel); `server/` unverändert seit dem Tag, 37 Originale bytegleich; `lauf.php` mit Testdatenbank **1476 Prüfungen, am Ende 0 Fehler** | Kein Browser-Durchlauf: `server/` unverändert. Erst öffnete das Komponentenblatt in der Mitte, behoben. Im ersten `lauf.php` 2 Fehler bei der Versionsangabe, weil `VERSION` während des Laufs hochgezählt wurde; HTTP-Teil wiederholt: 698 ok, 0 Fehler |
| T-397 | 2026-12-23 | claude-dev | bestanden | `lauf.php` mit Testdatenbank → **1478 ok, 0 Fehler**; beide neuen Tests melden eine abweichende Farbe in `site.css` und eine feste Farbe in einer Lib | – |
| T-398 | 2026-12-23 | claude-dev | bestanden | `bildvergleich.js` gegen `6ebeaf7` → **249 verglichen, 0 Abweichungen**; Gegenprobe mit zwei geänderten Farben → 214 Abweichungen | Kopfzeile „Von/An“ in der Mailing-Vorschau fehlt schon vorher (O-59) |
| T-399 | 2026-12-23 | claude-dev | bestanden | Stufe 3: Chromium 159 **3428 ok**, Firefox 155 **3412 ok**, WebKit 26.6 **3412 ok**, je 0 Fehler, 4 Breiten | Drei getrennte Läufe parallel auf demselben Stand; damit ist auch der volle WebKit-Lauf aus T-392 nachgeholt. Fotos stichprobenweise angesehen: Auf WebKit-Gesamtfotos der Startseite steht die mitlaufende Kopfleiste an der gescrollten Stelle; im Fenster ist sie oben, alt und neu 0 abweichende Pixel |
| T-400 | 2026-12-23 | claude-dev | bestanden | 1.8.4 auf Staging: vier öffentliche Seiten mit Logo, Linkvorschau, neun Team-Seiten als BetreiberIn, Vorschau eines Mailings, Beispiel-Bescheinigung → **21 ok, 0 Fehler** | – |
| T-401 | 2026-12-23 | claude-dev | bestanden | `lauf.php` mit Testdatenbank → **1484 ok, 0 Fehler** | – |
| T-402 | 2026-12-23 | claude-dev | bestanden | `bildvergleich.js` gegen `b48c964` → 281 verglichen, 4 Abweichungen, alle auf dem Komponentenblatt (dort stehen die neuen Aufrufe, gewollt); Fotos der Zwischenzustände angesehen | – |
| T-403 | 2026-12-23 | claude-dev | bestanden | Stufe 3: Chromium **3428 ok**, WebKit **3412 ok**, je 0 Fehler; Firefox im dritten Lauf **3413 ok, 0 Fehler**; nach der Korrektur in `mailings.js` Chromium und WebKit gezielt für die Mailings: **363** und **547 ok, 0 Fehler** | Firefox, 1. Lauf 1 Fehler (Startseiten-Vorschau, Prüfskript), 2. Lauf 1 Fehler (Empfängerliste im Mailing, Fehler der App); beide behoben, siehe AP-27 `probleme` |
| T-405 | 2026-12-23 | claude-dev | bestanden | `lauf.php` in zwei Teilen auf zwei Datenbanken (alle Bereiche **903 ok**, HTTP und Installer **707 ok**, je 0 Fehler); Browser Stufe 2 `team-mailing` **364 ok, 0 Fehler**; Bildvergleich: 16 Abweichungen, alle auf Mailing-Seiten (Zeile mit Von, An und Betreff, gewollt) und Komponentenblatt; Foto vorher/nachher angesehen | Kein neuer voller Durchlauf: nur die Vorschau im iframe ist betroffen |
| T-404 | 2026-12-23 | claude-dev | bestanden | 1.8.5 auf Staging: öffentliche Seiten, Anmeldung, Login und Konto mit dem Teilnehmenden-Testkonto, neun Team-Seiten, Mailing-Vorschau mit Von, An und Betreff, Bescheinigung → **31 ok, 0 Fehler** | Erster Lauf 1 Fehler im Prüfskript (falsche Klasse gesucht), Seite in Ordnung |
| T-406 | 2026-12-23 | claude-dev | bestanden | `lauf.php` in zwei Teilen auf zwei Datenbanken: alle Bereiche und Installer **906 ok**, HTTP **711 ok**, je 0 Fehler | – |
| T-407 | 2026-12-23 | claude-dev | bestanden | `bildvergleich.js` gegen `f7adfdf` → 281 verglichen, 6 Abweichungen, alle auf dem Komponentenblatt (neue Aufrufe, gewollt); Gegenprobe schlägt an | – |
| T-408 | 2026-12-23 | claude-dev | bestanden | Stufe 3: Chromium **3430 ok**, Firefox **3414 ok**, WebKit **3414 ok**, je 0 Fehler; Fotos angesehen | Erster Lauf brach in allen drei Engines bei den Einstellungen ab: Schild „Bearbeiten“ war ein Knopf geworden; behoben, siehe AP-27 `probleme`, danach voller Lauf neu |
| T-409 | 2026-12-23 | claude-dev | bestanden | 1.8.6 auf Staging: wie T-404, dazu alle Team-Seiten, Schubladen bei Personen und Programm, Einstellungs-Kachel öffnet beim Klick auf „Bearbeiten“ → **43 ok, 0 Fehler** | – |
| T-410 | 2026-12-23 | claude-dev | bestanden | `lauf.php` in zwei Teilen auf zwei Datenbanken: alle Bereiche und Installer **910 ok**, HTTP **715 ok**, je 0 Fehler | – |
| T-411 | 2026-12-23 | claude-dev | bestanden | Bildvergleich gegen `886ac9f` → 281 verglichen, 4 Abweichungen, alle auf dem Komponentenblatt (Text der Aufrufe, gewollt); Stufe 3: Chromium **3430 ok**, Firefox **3414 ok**, WebKit **3414 ok**, je 0 Fehler; Fotos angesehen | – |
| T-412 | 2026-12-25 | claude-dev | bestanden | 1.8.8 auf Staging als BetreiberIn (Testkonto): alle 18 Team-Seiten, Schubladen bei Personen und Programm, Einstellungs-Kachel, Chips im Programm, Kacheln der Newsletter-Seite, je auf breitem Desktop und Handy → **47 ok, 0 Fehler** | Nur angesehen, nichts geändert |
| T-441 | 2026-12-26 | claude-dev | bestanden | AP-29: `lauf.php` in fünf Teilen auf fünf Datenbanken. Acht Prüfungen des Job-Laufs waren nebeneinander rot (serverweite Sperre, siehe 30e), einzeln gefahren grün (`grundlagen` **166 ok**, `installer` **210 ok**); alles andere 0 Fehler. Neue Tests: Datumskasten, Wochentag, Auswahl der Newsletter, gezeichnetes Vorschaubild, Bescheinigung mit acht Workshops und langem Namen | Erwartungen an das alte Aussehen (Logo, Schriften, Schilder, Vorauswahl) auf das neue umgestellt, keine Prüfung entfernt außer der für die entfallene Vorauswahl je Berufsgruppe |
| T-442 | 2026-12-26 | claude-dev | bestanden | Bescheinigung nach dem Zusammenführen mit 30e: dieselben fünf Fälle vermessen und angesehen (üblicher Name, langer Name mit vier Workshops, zehn Vorträge, drei Zeilen, ein Wort mit 80 Buchstaben) | – |
| T-443 | 2026-12-26 | claude-dev | bestanden | Stufe 3: Chromium **3521 ok**, Firefox **3505 ok**, WebKit **3505 ok**, je 0 Fehler, 4 Breiten (Teilwiederholung nach E-73: Firefox und WebKit nachgefahren, danach nur am Prüfskript geändert, nicht an der App); Fotos auf Handy, Tablet und schmalem Desktop angesehen, auf dem breiten Desktop 15 Ansichten (Startseite, Popup, Anmelden, Anmeldung, Konto mit Fehlermeldung, Einloggen, neun im Team-Bereich mit Schubladen und Dialog) | Gemeinsame Teile und CSS neu, daher Stufe 3. Beim Ansehen gefunden und behoben: Kopfzeile des Teams brach auf dem Tablet um, dunkle leere Kachel, fehlende Abstände in „Mein Konto“, schmale Titelspalte im Tagesplan |
| T-444 | 2026-12-26 | claude-dev | 2 Funde | 1.10.0 auf Staging: öffentliche Seiten, Konto und alle Team-Seiten auf Handy und breitem Desktop, dazu vier Seiten in Firefox und WebKit → **90 ok**, 1 rot; Mail-Vorschau und Bescheinigung angesehen | Rot waren Konsolenmeldungen: 403 beim gewollten Versuch, Status als Admin zu öffnen; Stilmeldungen in WebKit kommen vom Bildschirmfoto, nicht von der Seite. Funde: Linkvorschau ohne „ä“ (Claude); Startseite auf großem Bildschirm unruhig (Admin). Beide in 1.10.1 behoben, siehe T-446 |
| T-446 | 2026-12-26 | claude-dev | bestanden | 1.10.1: `lauf.php` in fünf Teilen: **329**, **329**, **263**, **647** und HTTP mit Installer **801 ok**, je 0 Fehler; Stufe 3 (Farbbalken steht auf jeder Seite) mit neuer Messung der Startseite auf 2000 px: Chromium **3522 ok**, Firefox **3506 ok**, WebKit **3506 ok**, je 0 Fehler; Fotos auf 2000 px angesehen | – |
| T-444 | 2026-12-26 | claude-dev | bestanden | 1.10.1 auf Staging: **92 ok**, 0 Fehler; Vorschaubild zeigt das „ä“, Startseite auf 2000 px bündig | Reste beim Admin, siehe unten |
| T-445 | 2026-12-26 | claude-dev | 1 Fehler, 3 Mängel | 1.10.1 auf Produktion, ohne Anmeldung: öffentliche Seiten in drei Browsern, Startseite auf 2000 px, Linkvorschau wie ein Messenger, `robots.txt`, `sitemap.xml` → **43 ok**, 0 Fehler, Startseite in 0,8 s | Beim Ansehen der Fotos mit den echten Texten: „&amp;amp;“ in einer Beschreibung, Notizen abgeschnitten, offene Stationen auf dem Handy gedrängt, Pfeil allein in einer Zeile → 1.10.2 (T-447) |
| T-447 | 2026-12-26 | claude-dev | bestanden | 1.10.2: `lauf.php` in fünf Teilen: **329**, **329**, **263**, **650** und HTTP mit Installer **801 ok**, je 0 Fehler; Stufe 3 (JavaScript und site.css geändert) mit langen Texten in allen Breiten: Firefox **3510 ok**, WebKit **3510 ok**, Chromium nach Teilwiederholung (E-73) **3526 ok**, je 0 Fehler; Fotos angesehen | Zwei Prüfungen angepasst: der Vergleich der Titel überspringt das Element um das letzte Wort; die Passkey-Prüfung in Chromium zählte eine Abfrage der vorigen Seite mit und wartet sie jetzt ab (die Seite fragt genau einmal, auf Staging gemessen) |
| T-447 | 2026-12-27 | claude-dev | bestanden | 1.10.2 auf Staging: **92 ok**, 0 Fehler; auf Produktion ohne Anmeldung: **43 ok**, 0 Fehler, Startseite in 0,6 s. Das Programm mit den echten Texten in drei Browsern und vier Breiten gemessen und angesehen: kein Pfeil allein, keine Notiz gekürzt, offene Stationen ohne Gedränge, kein seitliches Scrollen | Eine Beschreibung mit „&amp;amp;“ steht noch, siehe unten |
| T-447 | 2026-12-28 | Admin, claude-dev | bestanden | Rest: Admin hat auf Produktion die Beschreibung mit „&amp;amp;“ korrigiert und das Ende auf 22:30 Uhr gesetzt (das Programm ging schon bis 22:30, die Grunddaten nur bis 22:00); Claude hat nachgesehen: „&“ richtig, 22:30 auf Startseite, Anmeldung, in der Linkvorschau und in den Daten für Suchmaschinen | – |
| T-444, T-445 | 2026-12-28 | Admin | bestanden | Reste: Mail im eigenen Postfach, ausgedruckte Bescheinigung, Startseite auf dem Handy, Passkey in Safari, Vorschaubild im Messenger: „passt alles“ | – |

### Noch zu prüfen

Zu AP-26 bis AP-29 ist nichts offen.

## AP-30 Review-Behebung 3 (E-97)

### Geplante Prüfungen

```yaml
- {id: T-413, ap: AP-30, was: "30a: neue Prüfungen schlagen ohne die Behebung an", wie: "Grep-Test, HTTP-Test und Browser-Durchlauf gegen den alten Stand von newsletter.php"}
- {id: T-414, ap: AP-30, was: "30a: Newsletter-Bestellung, sonst nichts verändert", wie: "lauf.php mit Testdatenbank und Installer; bildvergleich.js gegen main: nur /newsletter darf abweichen"}
- {id: T-415, ap: AP-30, was: "30a: Browser", wie: "Stufe 3, weil das Formularteil auch Anmeldung und Konto betrifft und ein Release folgt; je Engine ein Lauf mit eigener Datenbank; Newsletter bestellen und bestätigen, Konto anlegen; Fotos ansehen"}
- {id: T-416, ap: AP-30, was: "30a auf Staging", wie: "Claude nach dem Merge: Newsletter im Browser bestellen, Rechenaufgabe wird gelöst; Eingang der Mail im umgeleiteten Postfach durch den Admin"}
- {id: T-417, ap: AP-30, was: "30a auf Produktion", wie: "Claude nach dem Release ohne Bestellung: Formular trägt die Angaben, der Browser löst die Aufgabe; Admin bestellt einmal selbst und bestätigt"}
- {id: T-418, ap: AP-30, was: "30b: neue Prüfungen schlagen ohne die Behebung an", wie: "Bereich anmeldung_konten und HTTP-Bereich ap30 gegen den alten Stand"}
- {id: T-419, ap: AP-30, was: "30b: Warteliste, Unbestätigte, Adressen und Konten, Rechte, Login-Sperre; Migration 28; sonst nichts verändert", wie: "lauf.php mit Testdatenbank und Installer; bildvergleich.js gegen main: nur die neuen Texte dürfen abweichen"}
- {id: T-420, ap: AP-30, was: "30b: Browser", wie: "Stufe 3, weil Login, Sitzung und Formulare betroffen sind und ein Release folgt; unbestätigte Anmeldung erneut anschreiben, berichtigen und von Hand bestätigen, jeweils bis zur Mail; Fotos ansehen"}
- {id: T-421, ap: AP-30, was: "30b auf Staging", wie: "Claude nach dem Merge: Migration 28 gelaufen (Status), Seiten ohne Anmeldung; mit den Testkonten unbestätigte Anmeldung berichtigen und von Hand bestätigen, Rechte der Admins"}
- {id: T-422, ap: AP-30, was: "30b auf Produktion", wie: "Claude nach dem Release ohne Anmeldung: Seiten, freie Plätze; Admin sieht unter System → Status nach dem Datenbank-Stand"}
- {id: T-423, ap: AP-30, was: "30c: neue Prüfungen schlagen ohne die Behebung an", wie: "Bereich veranstaltungstag und HTTP-Bereich ap30tag gegen den alten Stand"}
- {id: T-424, ap: AP-30, was: "30c: Versand (Vorrang, Tageslimit, langsamer Server), Bescheinigung nach dem Abschluss, Warteliste, Namen in Listen und PDF, Essen, Speichern durch das Team, Termine mit Buchungen, neue Uhrzeiten, Sicherung; sonst nichts verändert", wie: "lauf.php mit Testdatenbank und Installer; Schein-Mailserver; Kindprozess mit begrenzter Dateigröße für den vollen Speicher; Mails und PDF-Listen ansehen; bildvergleich.js gegen main: nur gewollte Abweichungen"}
- {id: T-425, ap: AP-30, was: "30c: Browser", wie: "Stufe 3, weil basis.js geändert ist und ein Release folgt; gebuchten Workshop verlegen bis zur Mail, Platz entfernen, eine Person in zwei Fenstern speichern, Doppelklick auf „Senden“; Fotos ansehen"}
- {id: T-426, ap: AP-30, was: "30c auf Staging", wie: "Claude nach dem Merge mit den Testkonten: Dialog bei neuer Uhrzeit (ohne zu veröffentlichen), Personen, PDF-Listen, Sicherung anlegen, Status; Seiten ohne Anmeldung"}
- {id: T-427, ap: AP-30, was: "30c auf Produktion", wie: "Claude nach dem Release ohne Anmeldung: Seiten, Formulare, Linkvorschau; Admin gibt am Veranstaltungstag die Bescheinigungen frei und sieht, dass Codes weiter sofort kommen"}
- {id: T-435, ap: AP-30, was: "30e: Neue Tests finden die Fehler", wie: "Neue Bereiche mailausgang, kontoregeln und http ap30regeln gegen den alten Stand (rot) und den neuen (grün); fehlende Funktionen im alten Stand durch leere ersetzt, je Abschnitt abgefangen"}
- {id: T-436, ap: AP-30, was: "30e: Mailserver-Störungen, erneut senden, Jobs, Kontoregeln, Namen, Zählung, Fotos, Platzangebote; sonst nichts verändert", wie: "lauf.php mit Testdatenbank und Installer; Schein-Mailserver mit abgelehntem Login, unbekannter Adresse und Grenze; zehn Prozesse gleichzeitig; Bildvergleich gegen den alten Stand"}
- {id: T-437, ap: AP-30, was: "30e: Bescheinigung mit langem Namen und vollem Programm", wie: "Test liest die Lage jedes Worts aus dem PDF (Rand, Stempel, Unterschrift); acht Fälle ansehen"}
- {id: T-438, ap: AP-30, was: "30e: Browser", wie: "Stufe 3, weil Formulare und Kontoseiten geändert sind und ein Release folgt: Adresse mit falschem Passwort, Team-Konto mit falschem und richtigem Code, „Erneut senden“ mit Nachfrage bis zur Mail; Fotos ansehen"}
- {id: T-439, ap: AP-30, was: "30e auf Staging", wie: "Claude nach dem Merge mit den Testkonten: Schema 29, Status mit Zeile „Formulare“, Adresse mit falschem Passwort, Name mit Link, Team-Konto ohne Code, Hochkant-Foto als Bild einer Dozierenden, Bescheinigung; Seiten ohne Anmeldung"}
- {id: T-440, ap: AP-30, was: "30e auf Produktion", wie: "Claude nach dem Release ohne Anmeldung: Seiten, Formulare, Linkvorschau; Admin sieht unter System → Status Schema 29 und die Zeile „Formulare“"}
- {id: T-448, ap: AP-30, was: "30g Teil 1: neue Prüfungen schlagen ohne die Behebung an", wie: "Bereich restliche_fehler, HTTP-Bereich ap30rest und Grep-Test gegen den alten Stand"}
- {id: T-449, ap: AP-30, was: "30g Teil 1: Meldungen, Konten, Workshop-Limit, Dozierende, Statistik, Sicherung, Sperren; sonst nichts verändert", wie: "lauf.php mit Testdatenbank und Installer"}
- {id: T-450, ap: AP-30, was: "30g Teil 1: Wiederherstellen bricht wirklich ab", wie: "Datenbank mit 60.000 Protokollzeilen, Prozess mitten im Einspielen mit kill -9 beendet, danach die Startseite aufrufen"}
- {id: T-451, ap: AP-30, was: "30g Teil 1: Browser", wie: "Stufe 3, weil ein Release folgt; neue Hinweise und die Wartungsseite auf Fotos ansehen"}
- {id: T-452, ap: AP-30, was: "30g Teil 1 auf Staging", wie: "Claude nach dem Merge mit den Testkonten: Meldungen, Dozierende als Admin mit und ohne Recht, Statistik mit Filter, Sicherung anlegen und wiederherstellen; Fehlerprotokoll; Seiten ohne Anmeldung"}
- {id: T-453, ap: AP-30, was: "30g Teil 1 auf Produktion", wie: "Claude nach dem Release ohne Anmeldung: Seiten, Formulare, Linkvorschau; Fotos vorher und nachher vergleichen"}
- {id: T-454, ap: AP-30, was: "30g Teil 2: neue Prüfungen schlagen ohne die Behebung an", wie: "Bereich archiv_umzug gegen den alten Stand (1.10.5)"}
- {id: T-455, ap: AP-30, was: "30g Teil 2: Mailing-Archiv, Migration 30, Wiederherstellen, Datenschutz-Job, Newsletter-Umzug, Wartungsseite; sonst nichts verändert", wie: "lauf.php mit Testdatenbank und Installer"}
- {id: T-456, ap: AP-30, was: "30g Teil 2: Wartungsseite im Workflow ein- und ausschalten", wie: "Die Schritte aus auslieferung.yml gegen einen lokalen FTPS-Server, auch mit falschem Passwort, fehlendem Ordner und fehlender Datei"}
- {id: T-457, ap: AP-30, was: "30g Teil 2: Oberfläche", wie: "Browser Stufe 3 (Release folgt), danach Stufe 2 für zuletzt geänderte Hinweistexte; Fotos der geänderten Seiten und der neuen Mail ansehen"}
- {id: T-458, ap: AP-30, was: "30g Teil 2 auf Staging", wie: "Claude nach dem Merge mit den Testkonten: Schema 30, Zahlen bestehender Mailings, neue Adresse mit Newsletter, Sicherung und Wiederherstellen, Fehlerprotokoll; Wartungsseite bei der nächsten Auslieferung danach beobachten"}
- {id: T-459, ap: AP-30, was: "30g Teil 2 auf Produktion", wie: "Claude nach dem Release ohne Anmeldung: Seiten, Formulare, Linkvorschau; Fotos vorher und nachher vergleichen. Schema 30 sieht nur der Admin (System → Status)"}
- {id: T-460, ap: AP-30, was: "30f Teil 1: weniger Abfragen, gleiche Ausgabe", wie: "lauf.php mit neuem Bereich abfragen (je Schreibweg gilt der neue Wert sofort, gesammelte Zahlen wie einzeln gezählt) und Grep-Test; alter und neuer Stand an derselben Datenbank mit 250 Anmeldungen: Ausgabe vergleichen, Abfragen zählen; Bildvergleich gegen main"}
- {id: T-461, ap: AP-30, was: "30f Teil 1 im Browser", wie: "Stufe 3, weil Sitzung und Einstellungen jede Seite betreffen"}
- {id: T-462, ap: AP-30, was: "30f Teil 1 auf Staging", wie: "Claude nach dem Merge mit den Testkonten: Seiten, Einstellung speichern und gleich sehen, Exporte, Statistik, Fehlerprotokoll"}
- {id: T-463, ap: AP-30, was: "30f Teil 1 auf Produktion", wie: "Claude nach dem Release ohne Anmeldung: Seiten, Fotos vorher und nachher, Ladezeiten"}
- {id: T-464, ap: AP-30, was: "30f Teil 2: gleiche Abläufe nach dem Zusammenlegen", wie: "lauf.php mit neuem Bereich verschlankt (Helfer, Bremse je Kennung und IP, Nachrück-Angebot automatisch und durch das Team gleich) und Grep-Test zum Akteur; alter und neuer Stand an derselben Datenbank: Seiten, Exporte, Mails, PDF vergleichen; Bildvergleich gegen den Stand davor"}
- {id: T-465, ap: AP-30, was: "30f Teil 2 im Browser", wie: "Stufe 3, weil Login und Sitzung betroffen sind"}
- {id: T-466, ap: AP-30, was: "30f Teil 2 auf Staging", wie: "Claude nach dem Merge mit den Testkonten: Login je Rolle, Link anfordern, Platz vergeben und entfernen, Exporte, Sicherung wiederherstellen, Fehlerprotokoll"}
- {id: T-467, ap: AP-30, was: "30f Teil 2 auf Produktion", wie: "Claude nach dem Release ohne Anmeldung: Seiten und Formulare, Fotos vorher und nachher"}
- {id: T-468, ap: AP-30, was: "30f Teil 3a: gleiche Ausgabe, weniger Abfragen", wie: "lauf.php (freie Plätze der Programmanzeige wie anm_frei_selbst(), Programm nach dem Veröffentlichen und unter der Platzsperre frisch, Protokoll-Vorsatz); alter und neuer Stand an derselben Datenbank; Bildvergleich; Browser Stufe 2, vor dem PR Stufe 3"}
- {id: T-469, ap: AP-30, was: "30f Teil 3a auf Staging und Produktion", wie: "Claude nach Merge bzw. Release: Startseite mit und ohne Anmeldung, Programm veröffentlichen, Protokoll"}
- {id: T-499, ap: AP-30, was: "30f Teil 3b: gemeinsame Vorschau und Passkey-Antwort, geteilter Seitenkopf", wie: "lauf.php; Bildvergleich gegen den Stand davor; Browser Stufe 3, weil basis.js, Kopfleiste und Login betroffen sind"}
- {id: T-500, ap: AP-30, was: "30f Teil 3b auf Staging", wie: "Claude nach dem Merge mit den Testkonten: Login je Rolle, Vorschau von Startseite und Programmpunkt, Kopfleiste, Fehlerprotokoll"}
- {id: T-501, ap: AP-30, was: "30f Teil 3b auf Produktion", wie: "Claude nach dem Release ohne Anmeldung: Seiten, Fotos vorher und nachher; Admin: einmal mit Passkey einloggen"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-413 | 2026-12-25 | claude-dev | bestanden | Alter Stand: Grep-Test **6 Fundstellen**, HTTP-Test **rot** nur für `/newsletter`, Browser-Durchlauf **rot** bei „Bestätigungsmail mit Link kommt an“; `/anmelden` und `/konto/neu` grün. Mit der Behebung alle drei grün | – |
| T-414 | 2026-12-25 | claude-dev | bestanden | `lauf.php` in vier Teilen auf vier Datenbanken: **512**, **532**, **435** und **355 ok**, Installer **195 ok**, je 0 Fehler; Bildvergleich gegen `9a79b89` → 281 verglichen, 2 Abweichungen, beide die neuen Angaben am Newsletter-Formular (gewollt); Mails, PDF und Excel gleich | Die Teile zählen die Prüfungen ohne Datenbank je einmal mit |
| T-415 | 2026-12-25 | claude-dev | bestanden | Stufe 3: Chromium **3448 ok**, Firefox **3432 ok**, WebKit **3432 ok**, je 0 Fehler, 4 Breiten; Fotos der Newsletter- und Konto-Seiten angesehen | Drei Läufe parallel. Im gezielten Lauf davor 1 Fehler durch die neue Testperson (Empfängerzahl einer Mailing-Prüfung), behoben, siehe AP-30 `probleme` |
| T-416 | 2026-12-25 | claude-dev | bestanden | Staging mit dem Stand von 30a, Handy-Breite: Chromium, Firefox und WebKit lösen die Rechenaufgabe, 0 Konsolenfehler; Bestellung in Chromium abgeschickt, Seite meldet „Schau in dein Postfach“ | Eingang der Mail im umgeleiteten Postfach sieht nur der Admin |
| T-418 | 2026-12-25 | claude-dev | bestanden | Alter Stand: HTTP-Bereich **20 Prüfungen rot**, Bereich `anmeldung_konten` **8 rot** bis zur ersten neuen Funktion; mit der Behebung alle grün | – |
| T-419 | 2026-12-25 | claude-dev | bestanden | `lauf.php` in vier Teilen auf vier Datenbanken: **565**, **532**, **435** und **381 ok**, Installer **195 ok**, je 0 Fehler; Bildvergleich gegen `54aa526`: Mails, PDF und Excel gleich, 281 Bilder verglichen, 14 Abweichungen: neuer Text bei „Person anlegen“ und in den Einstellungen (gewollt), Seite „Status“ (der alte Code sieht im Vergleich schon Schema 28), 3 Pixel Bildrauschen bei den Dozierenden | Ein bestehender Test an den echten Klickweg angepasst, siehe AP-30 `probleme` |
| T-420 | 2026-12-25 | claude-dev | bestanden | Stufe 3: Chromium **3492 ok**, Firefox **3476 ok**, WebKit **3476 ok**, je 0 Fehler, 4 Breiten; Fotos der Schublade (Handy, Tablet, Desktop) und des Dialogs „Von Hand bestätigen?“ angesehen | WebKit im dritten Anlauf (Teilwiederholung, E-73; Anwendungscode unverändert): zuerst 1 Fehler im Prüfskript, dann ein Abbruch beim Ziehen in der Programm-Liste unter Last, siehe AP-30 `probleme` |
| T-421 | 2026-12-25 | claude-dev | bestanden | 1.8.9 auf Staging: Datenbank Schema 28 aktuell; Anmeldung über `/anmelden` abgeschickt, als BetreiberIn Adresse berichtigt (Meldung „neuer Bestätigungslink“), von Hand bestätigt und wieder entfernt; Login von Admin und TeilnehmerIn mit großgeschriebener Adresse, ihre Seiten; Liste statt Nummer in der Adresse → 404; keine Konsolenfehler → **23 ok** | Ampel „Fehlerprotokoll“ gelb: 2 Einträge vom 01.11.2026, nicht von diesem Stand. Rechte von Admins mit ausgewählten Veranstaltungen nur lokal geprüft (T-419): Auf Staging müssten dafür die Rechte des Testkontos geändert werden |
| T-417 | 2026-12-25 | claude-dev | bestanden | Produktion vor dem Release: Rechenaufgabe auf `/newsletter` in allen drei Browsern ungelöst; mit 1.8.9 in Chromium, Firefox und WebKit gelöst | Nichts bestellt; eine echte Bestellung macht der Admin |
| T-422 | 2026-12-25 | claude-dev | bestanden | 1.8.9 auf Produktion, Handy-Breite: acht öffentliche Seiten in drei Browsern, freie Plätze, `robots.txt`, `sitemap.xml`, Linkvorschau → **27 ok, 0 Fehler** | Datenbank-Stand ist ohne Anmeldung nicht zu sehen |
| T-423 | 2026-12-25 | claude-dev | bestanden | Alter Stand: alle zwölf Abschnitte des Bereichs `veranstaltungstag` **rot** (25 Prüfungen), HTTP-Bereich `ap30tag` **18 rot**; mit der Behebung alle grün | Fehlt im alten Stand eine Funktion, zählt der Rest des Abschnitts als eine rote Prüfung |
| T-424 | 2026-12-25 | claude-dev | bestanden | `lauf.php` in acht Teilen auf acht Datenbanken: **324**, **349**, **402**, **349**, **267**, **295**, **248** und **296 ok**, Installer **195 ok**, je 0 Fehler; Schein-Mailserver: Antwort nach 6 s → gesendet, keine Antwort → kein neuer Versuch, 15 MB vollständig übertragen; Mails „Neue Uhrzeit“ und „Warteliste“ und die PDF-Listen angesehen (Doğan, Kovačević, Şule richtig). Bildvergleich gegen `30faaed`: 283 verglichen, 41 Abweichungen, alle gewollt: neue Texte (Meine Anmeldung, Mein Konto ohne Login, Übersicht, Statistik, Mailings, Komponentenblatt), Feld für den Stand bei Personen, zwei neue Mails, Reihenfolge in der Liste eines Termins; die übrigen PDFs sind trotz neuer Schrift pixelgleich | Die Teile zählen die Prüfungen ohne Datenbank je einmal mit |
| T-425 | 2026-12-25 | claude-dev | bestanden | Stufe 3: Chromium **3547 ok**, Firefox **3531 ok**, WebKit **3531 ok**, je 0 Fehler, 4 Breiten; Fotos der Dialoge „Neue Uhrzeiten veröffentlichen?“ und „Platz entfernen?“ und der Meldung in der Schublade angesehen (Handy, Tablet, Desktop) | Beim Ansehen gefunden und vor diesem Lauf behoben: Umbruch im Dialog, Meldung hinter der Schublade. Ein Lauf davor: WebKit neben den anderen Engines mit internem Browserfehler abgebrochen; hier allein gelaufen |
| T-426 | 2026-12-25 | claude-dev | bestanden | 1.8.10 auf Staging: Anmeldung ohne Einwilligung abgeschickt und gleich danach richtig (kommt an); als BetreiberIn von Hand bestätigt; Person in zwei Fenstern gespeichert → Hinweis oben in der Schublade (Handy), nichts überschrieben; Workshop gebucht, Uhrzeit geändert → Dialog mit neuer und alter Uhrzeit, Mail vorausgewählt, dann verworfen; PDF mit „Doğan-Kovačević“; Sicherung angelegt; Prüf-Anmeldung wieder entfernt; sechs Seiten ohne Anmeldung; keine Konsolenfehler → **21 ok** | Ampel „Fehlerprotokoll“ weiter gelb: dieselben 2 Einträge vom 01.11.2026 wie bei T-421. Nur Chromium. Nicht auf Staging geprüft: Versand der Mails und Link zur Bescheinigung nach dem Abschluss, dafür müsste dort veröffentlicht bzw. abgeschlossen werden (lokal: T-423 bis T-425) |
| T-427 | 2026-12-26 | claude-dev | bestanden | 1.8.10 auf Produktion, Handy-Breite: acht öffentliche Seiten in drei Browsern ohne Konsolenfehler, Rechenaufgabe auf der Newsletter-Seite gelöst (nichts abgesendet), freie Plätze, `robots.txt`, `sitemap.xml` → **27 ok, 0 Fehler**; Linkvorschau mit Text und Bild; `basis.js` ist die neue Fassung; Startseite antwortet in 0,4 bis 0,8 s | Hinter dem Login nicht geprüft; Bescheinigungen am Veranstaltungstag siehe „Noch zu prüfen“ |
| T-428 | 2026-12-26 | claude-dev | bestanden | 30d ohne sichtbare Änderung: `site.css` Regel für Regel aufgelöst und mit dem alten Stand verglichen (2957 Angaben, auch Hover und Fokus): 79 anders geschrieben, alle mit gleichem Aussehen (48-mal Rundung 0 statt keiner Angabe, 3-mal ein anderer Wert für ganz runde Ecken, 28-mal derselbe Wert über einen örtlichen Token). Bildvergleich gegen den alten Stand mit den neuen Texten: 283 verglichen, alle Seiten außer dem Komponentenblatt pixelgleich, PDFs, Excel und automatische Mails bytegleich; zwei Mailings mit anders geschriebenem Knopf-Stil als Bild gleich | Gegen `main` ohne diesen Kniff weichen nur die Seiten mit den sechs neuen Texten ab, dazu umbenannte Klassen im Quelltext |
| T-429 | 2026-12-26 | claude-dev | bestanden | Komponentenblatt und die neuen Texte angesehen: Programm-Hinweis, Personen, Tagesplan, Startseite mit Knopf „Betonen“, Einstellungen | – |
| T-430 | 2026-12-26 | claude-dev | bestanden | Neue Grep-Tests für die Gestaltung: ein Muster mit einem Verstoß je Regel wird zwölfmal erkannt, `site.css` ist ohne Fund; `lauf.php` in acht Teilen auf acht Datenbanken: **340**, **365**, **418**, **365**, **283**, **311**, **264** und **312 ok**, Installer **211 ok**, je 0 Fehler; nach den letzten Texten im Komponentenblatt am Stück **1677 ok**, 0 Fehler in 2,5 Minuten (vorher 3,5) | Teil ohne Datenbank läuft in jedem der Teile mit |
| T-431 | 2026-12-26 | claude-dev | bestanden | Stufe 3 mit eigener Datenbank je Engine: Chromium **3547 ok**, Firefox **3531 ok**, WebKit **3531 ok**, je 0 Fehler, 4 Breiten, zusammen 12 Minuten | Gemeinsame Teile (CSS, `basis.js`, Knöpfe, Dialoge) geändert, daher Stufe 3; WebKit allein nach den beiden anderen |
| T-432 | 2026-12-26 | claude-dev | bestanden | 1.8.11 auf Staging: 17 Seiten vor und nach der Auslieferung auf Handy und Desktop fotografiert, 34 Bilder verglichen: Unterschiede nur bei Versionsnummer, Uhrzeiten und den neuen Texten (auf dem Handy eine Zeile länger, darunter um einen Bildpunkt anders gerundet). Knopf „Betonen“ schaltet um, vier Hinweistexte da, keine alten Klassennamen, sechs Dialoge (`gefahr` und `bestaetigen`) geöffnet und mit Escape geschlossen, Komponentenblatt lädt, keine Konsolenfehler | Nichts gespeichert oder gesendet. Dialog der Art `info` und der Hinweis am eigenen Termin nur lokal geprüft; Mails nur lokal (T-428), das Postfach sieht nur der Admin |
| T-433 | 2026-12-26 | claude-dev | bestanden | 1.8.11 auf Produktion: acht öffentliche Seiten in drei Browsern auf Handy-Breite ohne Konsolenfehler, Rechenaufgabe im Newsletter gelöst, Linkvorschau, `robots.txt` und `sitemap.xml` in Ordnung; 16 Fotos (Chromium, Handy und Desktop) direkt vor und nach der Auslieferung **pixelgleich** | Ohne Anmeldung, nichts abgesendet |
| T-416 | 2026-12-26 | Admin | bestanden | Rest: Bestätigungsmail der Newsletter-Bestellung auf Staging liegt im umgeleiteten Postfach, vier Sekunden nach dem Absenden; Claude hat die Datei gelesen: Textfassung, HTML, Logo und Link vollständig, DKIM und DMARC „pass“ | Für SPF fand der Empfänger keinen Eintrag, siehe T-165 |
| T-417 | 2026-12-26 | Admin | bestanden | Rest: Anmeldung zum Newsletter auf Produktion geht; eine zweite Bestellung meldet „schon eingetragen“, der Link der ersten war also bestätigt | – |
| T-422 | 2026-12-26 | Admin | bestanden | Rest: System → Status auf Produktion mit 1.8.11: Datenbank „In Ordnung“, Schema 28 aktuell; Cron, Jobs, Mailversand, Sicherung, Fehlerprotokoll und Umgebung ebenfalls „In Ordnung“ | – |
| T-165 | 2026-12-26 | claude-dev | teils bestanden | Der Admin hat den SPF-Eintrag gesetzt: alle drei Nameserver des Hosters und zwei öffentliche Resolver liefern genau einen Eintrag, er erlaubt die Mailserver des Hosters und damit auch den, der die Mail vom 25.12. verschickt hat; DKIM-Schlüssel, DMARC (`p=quarantine`) und MX unverändert | Abfrage über einen Server des Admins, die Umgebung von Claude beantwortet TXT-Abfragen nicht verlässlich. `team` und `files` verschicken laut Admin über Postfächer beim Hoster, also abgedeckt |
| T-165 | 2026-12-26 | Admin, claude-dev | bestanden | Mail von Produktion (1.8.11, „Dein Newsletter bei [Marke]“) nach dem SPF-Eintrag, Kopfzeilen von Claude gelesen: SPF, DKIM und DMARC „pass“, als erwünscht eingestuft, nach einer Sekunde zugestellt; Textfassung, HTML, Knopf und Logo vollständig | Mail-tester.com und Postfächer bei Gmail, GMX/Web.de, Outlook noch offen |
| T-434 | 2026-12-26 | claude-dev | bestanden | Admin: An die Adresse von mail-tester.com kommt nichts an. Ursache: Die Domain steht auf der Sperrliste für Wegwerfadressen; Anmeldung, Konto und Newsletter-Formular verschicken dorthin nichts und melden trotzdem Erfolg (gewollt, sie geben keine Auskunft). Weg über Team → Newsletter → „Einladen“ lokal ausprobiert: Bestätigungsmail wird eingereiht, ohne Klick kein Newsletter, nach 7 Tagen von selbst gelöscht → **5 ok, 0 Fehler**; `lauf.php` in acht Teilen: **340**, **365**, **418**, **365**, **283**, **311**, **264** und **312 ok**, Installer **211 ok**, je 0 Fehler | Nur Doku geändert, daher kein Browser-Lauf |
| T-435 | 2026-12-26 | claude-dev | bestanden | Alter Stand (Branch `main`): Bereich `mailausgang` **22 Prüfungen rot**, `kontoregeln` **28 rot**, HTTP-Bereich `ap30regeln` **14 rot**; mit der Behebung alle grün | Der Code war vor den Tests fertig, deshalb dieser Gegenlauf. Er zeigte, dass die Prüfung zu gleichzeitigen Anfragen den Fehler nicht fand; verschärft, danach im alten Stand rot. Fehlende Funktionen zählen im alten Stand mit |
| T-436 | 2026-12-26 | claude-dev | bestanden | `lauf.php` in acht Teilen auf acht Datenbanken: **383**, **365**, **418**, **394**, **297**, **313**, **264** und **313 ok**, Installer **211 ok**, je 0 Fehler; Schein-Mailserver: zwei Tage nicht erreichbar → alle Mails warten und gehen danach raus, Login abgelehnt, unbekannte Adresse, Grenze des Hosters; zehn Prozesse zählen gleichzeitig 250 Fehlversuche ohne Abbruch. Bildvergleich gegen `3e2ba56`: 285 verglichen, 27 Abweichungen, alle gewollt bis auf 3 Pixel Bildrauschen bei den Dozierenden: „Mein Konto“, „Meine Anmeldung“ (Daten), Team-Konten, Status, zwei neue Mails; die Bescheinigung mit üblichem Namen ist pixelgleich | Bestehende Tests angepasst: Team-Konto mit Code, acht statt sieben Zeilen im Status, Mailing-Bilder nach Rechten statt nach gewählter Veranstaltung |
| T-437 | 2026-12-26 | claude-dev | bestanden | Fünf Fälle vermessen (jedes Wort gegen Rand, Stempel und Unterschrift), im alten Stand vier davon falsch; acht Fälle angesehen: üblicher Name, zwei und drei Zeilen, Sonderzeichen, Kyrillisch, vier Workshops, zehn Vorträge, ohne Programm; je eine Seite | Dabei gefunden und behoben: Stempel berührte die letzte Zeile, Umlaute die Zeile „Teilgenommen hat“ |
| T-438 | 2026-12-26 | claude-dev | bestanden | Stufe 3: Chromium **3557 ok**, Firefox **3541 ok**, WebKit **3541 ok**, je 0 Fehler, 4 Breiten; Fotos angesehen: Adresse mit falschem Passwort, feste Adresse in der Anmeldung, Team-Konto mit Code, Dialog „Mails erneut senden?“, Status | Ein Lauf davor fand den leeren Aufklapper in der Zeile „Formulare“; behoben, dann von vorn |
| T-439 | 2026-12-26 | claude-dev | bestanden | 1.9.0 auf Staging: Schema 29 aktuell; Name mit Link bei Anmeldung und Newsletter abgelehnt; neue Adresse mit falschem Passwort abgelehnt; Team-Konto ohne Code nicht angelegt; Newsletter-Formular mit ausgefülltem unsichtbaren Feld verworfen und unter „Formulare“ gezählt; Hochkant-Foto mit Kameradaten liegt richtig, Prüfperson wieder gelöscht; Bescheinigung (Beispiel) eine Seite; acht Seiten ohne Anmeldung, keine Konsolenfehler → **25 ok, 0 Fehler** | Nur lokal geprüft (T-438): feste Adresse unter „Meine Anmeldung“, weil das Testkonto nicht angemeldet ist, und „Erneut senden“, weil keine Mail fehlgeschlagen ist. Ampel „Fehlerprotokoll“ gelb: ein neuer Eintrag von 10:57:49 UTC, mitten in der Übertragung von 1.8.11 (10:57:39 bis 10:58:00); eine Anfrage traf auf halb übertragene Dateien |
| T-440 | 2026-12-26 | claude-dev | bestanden | 1.9.0 auf Produktion, ohne Anmeldung: acht öffentliche Seiten in drei Browsern auf Handy-Breite ohne Konsolenfehler, Rechenaufgabe im Newsletter gelöst → **27 ok, 0 Fehler**; Linkvorschau mit Text und Bild, `robots.txt` und `sitemap.xml` in Ordnung; 16 Fotos (Chromium, Handy und Desktop) direkt vor und nach der Auslieferung **pixelgleich**; Startseite antwortet in 0,6 bis 0,9 s | Nichts abgesendet. Auf der Startseite steht kein Foto von Dozierenden, es muss also keines neu hochgeladen werden. Status hinter dem Login sieht der Admin an |
| T-440 | 2026-12-26 | Admin | bestanden | Rest: System → Status auf Produktion mit 1.9.0: „Schema 29 aktuell“, alle Zeilen „In Ordnung“ | – |
| T-448 | 2026-12-28 | claude-dev | bestanden | Alter Stand (1.10.3): sechs Fehler in den Funktionen nachgestellt (zweite Meldung in den Einstellungen, Adresse nur an einer von drei Anmeldungen, Workshop-Limit, Konto nach dem Stichtag, Filter der Warteliste, alle Konten weg nach gescheitertem Wiederherstellen); alle zehn HTTP-Prüfungen rot, auch Fehler 500 beim Speichern eines gerade verschickten Mailings; Grep-Test meldet genau die acht Stellen. Mit der Behebung alles grün | Prüfungen der neuen Funktionen (Sperren, Fortsetzen nach einem Abbruch) gab es im alten Stand nicht |
| T-449 | 2026-12-28 | claude-dev | bestanden | `lauf.php` in neun Teilen: **3034 ok, 0 Fehler** (Funktionen 390 + 404 + 420 + 402, HTTP 299 + 327 + 266 + 315, Installer 211) | Rückgaben von zwölf Funktionen in acht bestehenden Testdateien angepasst (Text statt `bool`), keine Erwartung geändert |
| T-450 | 2026-12-28 | claude-dev | bestanden | Wiederherstellen nach 0,5 s mit `kill -9` beendet: 2 von 35 Tabellen da, kein Konto. Der erste Seitenaufruf spielte die Sicherung fertig ein (1,6 s, Antwort 200): 35 Tabellen, 3 Konten, 8 Anmeldungen, 60.056 Protokollzeilen, Vermerk weg | Auf dem Server des Hosters nicht nachgestellt; dort prüft T-452 das normale Wiederherstellen |
| T-451 | 2026-12-28 | claude-dev | bestanden | **Stufe 3 (3 Engines × 4 Breiten): 10546 ok, 0 Fehler** (Chromium 3526, Firefox 3510, WebKit 3510). Neu im Durchlauf: Admin ohne Recht an der Veranstaltung sieht bei fremden Dozierenden den Hinweis statt „Person löschen“; dazu gezielt **Stufe 2: 345 ok, 0 Fehler**. Auf Fotos angesehen: dieser Hinweis (Desktop), Häkchen „entfernen“ nach einem Eingabefehler, Meldung zum Limit mit offenem Angebot, Wartungsseite, „Mein Konto“, Statistik, Technik | Während Stufe 3 kamen noch der Schutz eines leeren Vermerks beim Wiederherstellen und Doku dazu, beides ohne Einfluss auf die gezeigten Seiten; der Schutz ist in T-449 geprüft. Der neue Hinweis lief nur in Chromium (Handy und breiter Desktop), die Wartungsseite wurde nur auf dem Handy angesehen |
| T-452 | 2026-12-28 | claude-dev | bestanden | 1.10.4 auf Staging, 33 Prüfungen ohne Fehler. BetreiberIn: Entwurf in zwei Fenstern, im zweiten nach dem Löschen kein Erfolgstext mehr; ein nicht mehr vorhandener Platz nennt den Grund; Prüfperson bei den Dozierenden angelegt und gelöscht; Warteliste je Berufsgruppe ergibt zusammen die Zahl ohne Filter. Sicherung angelegt und wiederhergestellt (1,4 s), Zahlen der Statistik danach gleich, alle drei Testkonten können sich weiter einloggen. Acht Seiten ohne Anmeldung in WebKit, keine Konsolenfehler; Fehlerprotokoll seit der Auslieferung leer | Das Admin-Testkonto darf alle Veranstaltungen bearbeiten: Den Hinweis bei fremden Dozierenden prüfen nur T-449 und T-451. Zwei Sicherungen von der Prüfung liegen noch auf Staging, sie werden nach 90 Tagen gelöscht |
| T-453 | 2026-12-28 | claude-dev | bestanden | 1.10.4 auf Produktion, ohne Anmeldung: acht öffentliche Seiten in drei Browsern auf Handy-Breite ohne Konsolenfehler, Rechenaufgabe im Newsletter gelöst → **27 ok, 0 Fehler**; 16 Fotos (Chromium, Handy und Desktop) vor und nach der Auslieferung **pixelgleich**; Linkvorschau mit Text und Bild, `robots.txt` und `sitemap.xml` in Ordnung; Startseite antwortet in 0,6 bis 0,7 s | Nichts abgesendet. Der Team-Bereich ist auf Produktion nicht geprüft, dort hat Claude kein Konto; derselbe Stand lief auf Staging (T-452) |
| T-454 | 2026-12-28 | claude-dev | bestanden | Alter Stand (1.10.5): 27 der neuen Prüfungen rot, darunter „Duplicate entry“ beim Leeren der zweiten Person, „vollständig gesendet“ trotz gescheiterter Mail, geplantes Mailing nach dem Wiederherstellen erneut verschickt, Newsletter weiter an die alte Adresse, laufender Job als abgebrochen gemeldet. Mit der Behebung alles grün | Fehlende Funktionen im alten Stand durch das alte Verhalten ersetzt; die Prüfung der Migration entfällt dort |
| T-455 | 2026-12-28 | claude-dev | bestanden | `lauf.php` in neun Teilen: **3096 ok, 0 Fehler** (Funktionen 390 + 404 + 462 + 402, HTTP 299 + 327 + 286 + 315, Installer 211) | Neuer Bereich `archiv_umzug`, neuer HTTP-Bereich `ap30umzug`; im Bereich `mailausgang` nur das Testzertifikat in einen Helfer ausgelagert |
| T-456 | 2026-12-28 | claude-dev | bestanden | Lokaler FTPS-Server mit erzwungener Verschlüsselung: Datei liegt nach dem Einschalten im Zielordner und ist nach dem Ausschalten weg. Falsches Passwort (curl 67), fehlender Ordner (curl 9), fehlende Datei beim Löschen (curl 21): jeweils nur eine Warnung, der Lauf geht weiter | Der FTPS-Server des Hosters ist erst bei der Auslieferung dran (T-458) |
| T-457 | 2026-12-28 | claude-dev | bestanden | **Stufe 3 (3 Engines × 4 Breiten): 10612 ok, 0 Fehler** (Chromium 3548, Firefox 3532, WebKit 3532). Neu im Durchlauf: Wartungsseite auf Startseite und Team-Bereich, in Schrift und Farben der Website. **Stufe 2 (Personen, Konten, Mein Konto): 599 ok, 0 Fehler**. Auf Fotos angesehen: Mailing mit gescheiterten und unbekannten Mails, Hinweis unter „Mein Konto“, Bestätigen und Danke, Mail „Newsletter an diese Adresse?“, Wartungsseite | Während Stufe 3 kamen drei ergänzte Hinweistexte an Adressfeldern und Doku dazu, deshalb Stufe 2 danach |
| T-458 | 2026-12-28 | claude-dev | bestanden | 1.11.0 auf Staging: Schema 30 aktuell, Version richtig, alle drei Testkonten können sich einloggen, acht Seiten ohne Anmeldung in WebKit, keine Konsolenfehler, Fehlerprotokoll ohne neue Einträge. Neue Adresse durch das Team (Lea aus den Beispieldaten): Newsletter bleibt bei der alten, Hinweis unter „Mein Konto“, nach dem Zurücksetzen weg. Mailing an eine Person: „1 gesendet“. Sicherung zweimal wiederhergestellt (1,3 und 0,9 s), Statistik gleich, Probe-Mailing weg. Mailing aus der Zeit vor dem Update: „Zahlen nicht mehr vorhanden“. **Auslieferung alle 2 s beobachtet:** einmal Fehler 500, solange die alte `index.php` noch lag, danach „Wartung“ (503), nach 10 s die neue Version | Den Klick auf den Bestätigungslink prüfen nur die lokalen Tests, Claude hat auf Staging kein Postfach. Bis zum nächsten Cron-Lauf heißt es „1 gesendet“ statt „vollständig gesendet“, wie bisher |
| T-459 | 2026-12-28 | claude-dev | bestanden | 1.11.0 auf Produktion, ohne Anmeldung: Auslieferung alle 2 s beobachtet, 8 s „Wartung“ (503), kein Fehler 500; die Wartungsseite schaltete sich danach von selbst aus. Acht öffentliche Seiten in drei Browsern auf Handy-Breite ohne Konsolenfehler, Rechenaufgabe im Newsletter gelöst → **27 ok, 0 Fehler**; 16 Fotos (Chromium, Handy und Desktop) vor und nach der Auslieferung **pixelgleich**; Linkvorschau mit Text und Bild, `robots.txt` und `sitemap.xml` in Ordnung; `auslieferung.lock` von außen nicht erreichbar; Startseite antwortet in 0,7 bis 0,8 s | Nichts abgesendet. Den Team-Bereich sieht auf Produktion nur der Admin; derselbe Stand lief auf Staging (T-458) |
| T-459 | 2026-12-28 | Admin | bestanden | Rest: System → Status auf Produktion mit 1.11.0: „Schema 30 aktuell“ | – |
| T-460 | 2026-12-28 | claude-dev | bestanden | Testreihe in drei Teilen nebeneinander: 676, 702 und 835 ok, je 0 Fehler (Grundlagen laufen in jedem Teil mit). Neuer Bereich `abfragen` und Grep-Test; Gegenproben (Vermerk nach dem Schreiben nicht verworfen) werden rot. 78 Seiten und Exporte mit 250 Anmeldungen, alter und neuer Stand an derselben Datenbank: gleiche Ausgabe, **Abfragen 6548 → 2109**. 50 Mails, PDF- und Excel-Dateien gleich. Bildvergleich gegen `main`: 286 Bilder, davon 3 abweichend, allein wiederholt 32 Bilder ohne Abweichung | Die 3 Abweichungen entstanden, weil andere Läufe gleichzeitig den Rechner belegten. `/team/status` zeigt den Ordner der Installation und unterschied sich nur darin |
| T-461 | 2026-12-28 | claude-dev | bestanden | **Stufe 3 (3 Engines × 4 Breiten): 10612 ok, 0 Fehler** (Chromium 3548, Firefox 3532, WebKit 3532). Auf Fotos angesehen: Personen, Person öffnen, Startseite, Statistik | – |
| T-460, T-461 | 2026-12-28 | claude-dev | bestanden | Noch einmal nach dem Hereinholen von 1.12.0 (Programm in Kapiteln): `lauf.php` **1920 ok, 0 Fehler**; Bildvergleich gegen `main` **286 Bilder und 50 Dateien, 0 Abweichungen**; Stufe 2 (Startseite, Programm im Team-Bereich, Anmeldung, Meine Anmeldung) **680 ok, 0 Fehler** | Stufe 3 nicht wiederholt: beim Zusammenführen gab es nur in der Doku Konflikte |
| T-462 | 2026-12-28 | claude-dev | bestanden | 1.12.1 auf Staging: alle drei Testkonten können sich einloggen, 45 Aufrufe im Team-Bereich (BetreiberIn und Admin) und vier Seiten als Teilnehmende ohne Fehler und ohne Konsolenfehler, 20 Exporte antworten mit Inhalt. Kapazität von 240 auf 241 und zurück gestellt: Formular, Workshops und Startseite zeigen den neuen Wert sofort. Schema 30 aktuell, Fehlerprotokoll ohne neue Einträge. Acht Seiten ohne Anmeldung in WebKit auf Handy-Breite ohne Konsolenfehler | – |
| T-463 | 2026-12-28 | claude-dev | bestanden | 1.12.1 auf Produktion, ohne Anmeldung: acht öffentliche Seiten in WebKit auf Handy-Breite ohne Konsolenfehler, alle Verweise mit Version 1.12.1, Linkvorschau mit Text und Bild, `robots.txt` und `sitemap.xml` erreichbar; Startseite antwortet in 0,6 bis 0,8 s | Kein Fotovergleich, weil vor dem Release keine Fotos gemacht wurden; der Bildvergleich gegen den Stand davor lief lokal (T-460) |
| T-464 | 2026-12-28 | claude-dev | bestanden | `lauf.php` **1929 ok, 0 Fehler**, mit neuem Bereich `verschlankt` und Grep-Test zum Akteur; Gegenprobe mit falschem Namen rot. 78 Seiten und Exporte alt gegen neu: 6 anders, alle erklärt (Leerraum, Adressen ohne „?“ am Ende, Ordner der Installation auf `/team/status`), Abfragen 2315 → 2046. 50 Mails, PDF- und Excel-Dateien gleich. Bildvergleich gegen Teil 1: 286 Bilder, 8 Abweichungen nur bei Links und Formularen ohne „?“, dazu einmal 8 Pixel im Popup der Dozierenden, allein wiederholt keine (siehe nächste Zeilen) | Die beiden Summen der Abfragen stammen aus einem Lauf vor dem Hereinholen von 1.12.0 |
| T-465 | 2026-12-28 | claude-dev | bestanden | **Stufe 3 (3 Engines × 4 Breiten): 10645 ok, 0 Fehler** (Chromium 3559, Firefox 3543, WebKit 3543), auf dem Stand mit 1.12.0. Auf Fotos angesehen: Workshops, Person öffnen, Nachrück-Angebot, Mein Konto, Anmeldung bestätigen, Statistik | – |
| T-464, T-465 | 2026-12-28 | claude-dev | bestanden | Noch einmal nach dem Hereinholen von 1.13.0 (Team-Bereich): **Stufe 3 10528 ok, 0 Fehler** (Chromium 3520, Firefox 3504, WebKit 3504). Danach 1.13.1 (Band „Vorträge“ ohne Zeit) hereingeholt: `lauf.php` **1931 ok, 0 Fehler**, Stufe 2 (Startseite, Programm im Team-Bereich, Komponentenblatt) **581 ok, 0 Fehler**, Bildvergleich gegen `main` 286 Bilder, 9 Abweichungen: dieselben 8 ohne „?“ und einmal 8 Pixel im Popup der Dozierenden | Die 8 Pixel treten unregelmäßig auf: allein wiederholt einmal keine, einmal zwei Abweichungen. `main` gegen sich selbst zeigt sie auch, in zwei von sechs Läufen; am Umbau liegt es also nicht. Ursache nicht untersucht |
| T-466 | 2026-12-28 | claude-dev | bestanden | 1.13.2 auf Staging: alle drei Testkonten können sich einloggen, 45 Aufrufe im Team-Bereich, vier Seiten als Teilnehmende und 20 Exporte ohne Fehler. Sicherung angelegt, Paula aus den Beispieldaten den Workshop-Platz unter „Workshops“ genommen, Sicherung wiederhergestellt: Platz wieder da. Unter „Personen“ Platz genommen und neu vergeben. Link für eine unbekannte Adresse angefordert: neutrale Antwort. Schema 30 aktuell, keine neuen Einträge im Fehlerprotokoll, keine Konsolenfehler | Alles ohne Mail ausgelöst; den Versand der Links prüfen nur die lokalen Tests, Claude hat auf Staging kein Postfach |
| T-466 | 2026-12-28 | Admin | bestanden | „Passwort vergessen“ auf Staging: Die Mail kommt an | Ob der Link darin funktioniert, ist nicht gemeldet |
| T-467 | 2026-12-28 | claude-dev | bestanden | 1.13.2 auf Produktion, ohne Anmeldung: acht öffentliche Seiten in WebKit auf Handy-Breite ohne Konsolenfehler; 16 Fotos (Chromium, Handy und Desktop) vor und nach dem Release **pixelgleich**; Bild der Linkvorschau, `robots.txt` und `sitemap.xml` erreichbar; Startseite antwortet in 0,6 bis 0,8 s | Nichts abgesendet. Den Team-Bereich sieht auf Produktion nur der Admin |
| T-468 | 2026-12-28 | claude-dev | bestanden | `lauf.php` **1935 ok, 0 Fehler**. 78 Seiten und Exporte alt gegen neu (Stand 1.13.2): 1 anders, der Installationsordner auf `/team/status`; Startseite 39 → 19 Abfragen, eingeloggt 44 → 23. 50 Mails, PDF- und Excel-Dateien bis auf das Erstellungsdatum gleich. Bildvergleich 286 Bilder, 0 Abweichungen. Stufe 2 (Startseite, Programm, Dozierende, Protokoll, Anmeldung, Meine Anmeldung) **776 ok, 0 Fehler** | 75 von 78 Aufrufen mit Vorsatz maschinell umgestellt, nur wo Objekt und Nummer mit dem Bezug übereinstimmten; drei von Hand |
| T-468 | 2026-12-28 | claude-dev | bestanden | Noch einmal nach dem Hereinholen von 1.16.0: `lauf.php` **1976 ok, 0 Fehler**, Bildvergleich gegen `main` 286 Bilder und 50 Dateien (Mails, PDF, Excel) ohne Abweichung, **Stufe 3 10960 ok, 0 Fehler** (Chromium 3664, Firefox 3648, WebKit 3648) | Voller Lauf, weil Login-Dateien betroffen sind (nur Protokollzeilen) und ein Release auf Produktion folgt |
| T-469 | 2026-12-29 | claude-dev | bestanden (Staging) | 1.16.1 auf Staging: 56 Prüfungen ohne Fehler (Logins mit allen drei Testkonten, alle Team-Seiten, 20 Exporte). Untertitel eines Vortrags geändert: Startseite erst nach „Jetzt veröffentlichen“ neu, ausgeloggt und eingeloggt; danach zurückgesetzt und wieder veröffentlicht. Protokoll zeigt „Programmpunkt 2: …“ wie bisher, keine neuen Einträge im Fehlerprotokoll, keine Konsolenfehler | – |
| T-469 | 2026-12-29 | claude-dev | bestanden (Produktion) | 1.16.1 auf Produktion, ohne Anmeldung: acht öffentliche Seiten in WebKit auf Handy-Breite ohne Konsolenfehler; 16 Fotos vor und nach dem Release **pixelgleich**; Bild der Linkvorschau, `robots.txt` und `sitemap.xml` erreichbar; Startseite antwortet in 0,6 bis 0,7 s | Den Team-Bereich sieht auf Produktion nur der Admin |
| T-499 | 2026-12-29 | claude-dev | bestanden | Auf dem Stand von 1.17.0: `lauf.php` **1982 ok, 0 Fehler**; Bildvergleich gegen den Stand davor 286 Bilder und 50 Dateien ohne Abweichung; **Stufe 3 11137 ok, 0 Fehler** (Chromium 3723, Firefox 3707, WebKit 3707), darunter Passkey anlegen, einloggen und bestätigen mit simuliertem Gerät. Vorschau von Programmpunkt und Startseite auf Fotos angesehen | WebKit war im ersten Lauf sofort abgestürzt, auch mit `main`: alter Shader-Cache der Sandbox. Danach als Teilwiederholung gelaufen, der Code war derselbe |
| T-500 | 2026-12-29 | claude-dev | bestanden | 1.17.1 auf Staging: 56 Prüfungen ohne Fehler (Logins mit allen drei Testkonten, alle Team-Seiten, 20 Exporte). Vorschau der Startseite folgt dem Tippen und speichert nichts, Vorschau des Programmpunkts, Personen-Menü und Handy-Menü als BetreiberIn (1440 und 390 px) und Admin (390 px); Programmpunkt geändert, veröffentlicht und zurückgesetzt. Keine neuen Einträge im Fehlerprotokoll, keine Konsolenfehler | Passkeys auf Staging nicht benutzt, nur der Knopf ist zu sehen |
| T-501 | 2026-12-29 | claude-dev | bestanden | 1.17.1 auf Produktion, ohne Anmeldung: acht öffentliche Seiten in WebKit auf Handy-Breite ohne Konsolenfehler; 16 Fotos vor und nach dem Release **pixelgleich**; Passkey-Knopf sichtbar; Bild der Linkvorschau, `robots.txt` und `sitemap.xml` erreichbar; Startseite antwortet in 0,6 bis 0,7 s | Einloggen mit einem echten Passkey: vom Admin am 2026-12-29 geprüft, geht |

### Noch zu prüfen

1. T-165, Rest (freiwillig): Admin lädt auf Produktion unter Team → Newsletter → „Einladen“ die Adresse von mail-tester.com ein und liest dort die Note ab; der Eintrag verschwindet nach 7 Tagen von selbst. Eine Testanmeldung geht mit dieser Adresse nicht (T-434).
2. T-427, Rest: Admin gibt am Veranstaltungstag die Bescheinigungen frei und sieht nach, ob Codes und Links weiter sofort kommen.

## AP-32 Programm der Startseite in Kapiteln (E-106)

### Geplante Prüfungen

```yaml
- {id: T-470, ap: AP-32, was: "Logik und Markup", wie: "lauf.php: Kapitel mit allen Sonderfällen (Pausen, gemischte und leere Blöcke, Vorträge nach den Workshops, ohne Block, Ort), Reihenfolge, Vorschau ohne Band, Startzeit in den Feldern; alle übrigen Bereiche"}
- {id: T-471, ap: AP-32, was: "Darstellung gegen den Entwurf", wie: "Bilder bei 390, 768, 1024 und 1440 px; zwei Vortragsblöcke hintereinander; Komponentenblatt"}
- {id: T-472, ap: AP-32, was: "Oberfläche", wie: "Browser Stufe 3, weil ein Arbeitspaket endet und ein Release folgt: Bänder, Startzeiten, Vortragsblock, eigene Termine, Popups, Vorschau; Fotos ansehen"}
- {id: T-473, ap: AP-32, was: "Staging", wie: "Claude nach dem Merge: Startseite ohne Anmeldung und mit Testkonto (1440 und 390 px), Vorschau im Team-Bereich, kein seitliches Scrollen, keine Konsolenfehler"}
- {id: T-474, ap: AP-32, was: "Produktion", wie: "Claude nach dem Release ohne Anmeldung: Startseite mit dem echten Programm (1440, 768 und 390 px), Linkvorschau"}
- {id: T-475, ap: AP-32, was: "32f: Band „Vorträge“ ohne Zeit", wie: "lauf.php; Browser Stufe 2 (WS_SEITEN=start,team-programm,team-komponenten), weil nur eine Seite betroffen ist; Fotos ansehen"}
- {id: T-476, ap: AP-32, was: "32f auf Staging und Produktion", wie: "Claude nach Merge bzw. Release: Startseite ohne Anmeldung (1440 und 390 px)"}
- {id: T-477, ap: AP-32, was: "32g: alle Bänder ohne Zeit, Stationen mit Beginn, Ende und Ort", wie: "lauf.php; Browser Stufe 2 (WS_SEITEN=start,team-programm,team-komponenten), weil nur eine Seite betroffen ist; Fotos ansehen, auch mit einem Block nur aus Stationen"}
- {id: T-478, ap: AP-32, was: "32g auf Staging und Produktion", wie: "Claude nach Merge bzw. Release: Startseite ohne Anmeldung (1440, 768 und 390 px), Balken von „Freies Üben“"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-470 | 2026-12-28 | claude-dev | bestanden | `php tools/tests/lauf.php` mit Testdatenbank → **1899 ok, 0 Fehler** | – |
| T-471 | 2026-12-28 | claude-dev | bestanden | Chromium, 390, 768, 1024 und 1440 px: kein seitliches Scrollen, keine Konsolenfehler, wie Entwurf A; zweiter Vortragsblock für das Bild im Browser eingesetzt | Bei 768 px endet „voll, Warteliste“ in 30-Minuten-Feldern mit „…“ (siehe AP-32 `probleme`) |
| T-472 | 2026-12-28 | claude-dev | bestanden | Stufe 3: Chromium **3555 ok**, Firefox **3539 ok**, WebKit **3539 ok**, je 0 Fehler, 4 Breiten. Danach Stufe 2 (start, team-programm, team-komponenten) **563 ok, 0 Fehler** und `lauf.php` **1899 ok, 0 Fehler** für die letzte Änderung (Uhrzeiten über dem Zeitraster in der Vorschau). Fotos angesehen: Startseite mit langen Texten (Handy, 1024 px), eigene Plätze (Tablet), Vorschau eines Workshops, Komponentenblatt | In der Vorschau fehlten die Uhrzeiten über dem Zeitraster, schon vor dieser Änderung; auf den Fotos aufgefallen, behoben, Prüfung ergänzt |
| T-473 | 2026-12-28 | claude-dev | bestanden | Staging 1.12.0, Chromium: Startseite ohne Anmeldung (390, 768, 1440 px) und mit dem Testkonto Teilnehmende (1440 px), kein seitliches Scrollen, keine Konsolenfehler; Vorschau eines Workshops als Admin mit Uhrzeiten über dem Zeitraster | Das Testkonto hat keinen Platz gebucht; hervorgehobene eigene Plätze sind nur lokal geprüft (T-472) |
| T-474 | 2026-12-28 | claude-dev | bestanden | Produktion 1.12.0 und erneut 1.12.1, Chromium, Firefox und WebKit bei 390, 768 und 1440 px: drei Bänder, kein seitliches Scrollen, keine Konsolenfehler, Popup öffnet (390 px); Linkvorschau, robots.txt, sitemap.xml und Anmeldung 200 in 0,5 bis 0,8 s; Fotos angesehen | – |
| T-475 | 2026-12-28 | claude-dev | bestanden | `lauf.php` **1922 ok, 0 Fehler**; Browser Stufe 2 (start, team-programm, team-komponenten) **581 ok, 0 Fehler**; Fotos angesehen (Handy, Desktop) | – |
| T-476 | 2026-12-28 | claude-dev | bestanden | Staging und Produktion 1.13.1, Chromium, Firefox und WebKit bei 390, 768 und 1440 px: Band „Vorträge“ ohne Zeit, kein seitliches Scrollen, keine Konsolenfehler, Popup öffnet (390 px). Produktion: Startseite, Anmeldung, robots.txt, sitemap.xml 200 in 0,4 bis 0,8 s | – |
| T-477 | 2026-12-28 | claude-dev | bestanden | `lauf.php` **1931 ok, 0 Fehler**; Browser Stufe 2 (start, team-programm, team-komponenten; nur eine Seite betroffen) **581 ok, 0 Fehler**; Fotos angesehen (768 und 1440 px): kein Band mit Zeit, Stationsbalken „19:30 bis 21:30 · Foyer“. Den Block nur aus Stationen für das Foto im Browser nachgestellt, mit echten Daten folgt T-478 | – |
| T-478 | 2026-12-28 | claude-dev | bestanden | Staging 1.13.3 und Produktion 1.15.0 (1.13.3 hatte kein eigenes Release), Chromium, Firefox und WebKit bei 390, 768 und 1440 px: kein Band mit Zeit, kein seitliches Scrollen, keine Konsolenfehler, Popup öffnet (390 px). Produktion: alle vier Balken von „Freies Üben & Trainieren“ beginnen mit „20:20 bis 22:30“ und nennen den Ort; Anmeldung, robots.txt, sitemap.xml 200 in 0,5 bis 0,7 s | – |

### Noch zu prüfen

1. Echtes Handy: Startseite einmal ansehen (Admin, freiwillig).

## AP-31 Team-Bereich übersichtlicher (E-107)

### Geplante Prüfungen

```yaml
- {id: T-480, ap: AP-31, was: "31a bis 31c: Seiten und Formulare", wie: "lauf.php mit Testdatenbank; neu: Knopfzeile am Formular des Programmpunkts, Icon-Kachel mit Popup, Fehler an einer anderen Kachel öffnet nur die bearbeitete und nennt die andere"}
- {id: T-481, ap: AP-31, was: "31a bis 31c: Browser", wie: "Stufe 3 (gemeinsame Teile: basis.js, Knöpfe, Formulare). Neu im Durchlauf, je Breite: Popup im Fenster, Kacheln unverändert, Speichern mit und ohne Änderung, Rückfrage bei Escape, Schließen, Abbrechen und Klick daneben, Verwerfen, Fokus; Knopfzeile fest beim Scrollen, neuer Termin und Editor als Änderung"}
- {id: T-482, ap: AP-31, was: "Fotos", wie: "Einstellungen, Popup und Programmpunkt auf vier Breiten ansehen"}
- {id: T-483, ap: AP-31, was: "Staging", wie: "Mit dem Testkonto: Einstellung ändern, verwerfen, speichern; Programmpunkt ändern und schließen; Konsolenfehler"}
- {id: T-484, ap: AP-31, was: "Echtes Handy", wie: "Admin: Popup und Programmpunkt mit eingeblendeter Tastatur; Speichern bleibt erreichbar"}
- {id: T-485, ap: AP-31, was: "31d Seitenleiste: Seiten", wie: "lauf.php mit Testdatenbank; angepasst: Kästen, Rechte (Admin ohne „Alle Veranstaltungen“), Menü-Knopf mit Stelle"}
- {id: T-486, ap: AP-31, was: "31d Seitenleiste: Browser", wie: "Stufe 3 (Navigation auf allen Team-Seiten). Neu im Durchlauf: Leiste ab 1280 px, zwei Kästen, aktive Seite, jede Seite über die Leiste bzw. das Menü; bei 1280 und 1920 px neben dem Inhalt und nichts ragt hinaus. Alle Team-Seiten auf 1440 px ansehen"}
- {id: T-487, ap: AP-31, was: "31d auf Staging", wie: "Mit den Testkonten (BetreiberIn, Admin): Leiste, Auswahl, Seiten auf Desktop und Handybreite, Konsolenfehler"}
- {id: T-488, ap: AP-31, was: "31e Maske für den Programmpunkt", wie: "lauf.php (Wahl der Art, Weitere Angaben zu und bei Fehler offen, kein „entfernen“ bei vergebenen Plätzen); Browser Stufe 3: sieben Arten, Umschalter zur Vorschau in voller Höhe, Termin hinzufügen, duplizieren, entfernen, rückgängig, speichern, Zusammenfassung; auf 1440, 768 und 390 px ansehen"}
- {id: T-489, ap: AP-31, was: "31e auf Staging", wie: "Mit dem Admin-Testkonto: Workshop öffnen, Termin hinzufügen und entfernen ohne zu speichern, Vorschau, Neu mit Wahl der Art; Desktop und Handybreite, Konsolenfehler"}
- {id: T-508, ap: AP-31, was: "Wahl der Art in Gruppen (E-107 (6))", wie: "lauf.php: Blöcke oben, zugehörige Arten darunter, alle Arten wählbar; Browser Stufe 2, WS_SEITEN=team-programm,team-komponenten; bei 1440 und 390 px ansehen"}
- {id: T-509, ap: AP-31, was: "Wahl der Art auf Staging", wie: "Mit dem Admin-Testkonto: Auswahl ansehen, jede Art öffnet die passende Maske; Desktop und Handybreite, Konsolenfehler"}
- {id: T-515, ap: AP-31, was: "Angaben zu Dozierenden (E-111): Grund, Band, Verwerfen", wie: "lauf.php, Bereiche programm_pflege und HTTP programm: Person und Punkt getrennt genannt, Warnung beim Verwerfen, Rückweg zu „Dozierende“, Startseite nach dem Veröffentlichen"}
- {id: T-516, ap: AP-31, was: "E-111 im Browser", wie: "Stufe 2, WS_SEITEN=team-dozierende,team-programm (nur diese zwei Seiten betroffen); Band und Rückfrage auf Handy und Desktop ansehen"}
- {id: T-517, ap: AP-31, was: "E-111 auf Staging", wie: "Mit dem Admin-Testkonto: Funktion einer Person ändern, Band auf beiden Seiten, Rückfrage lesen, Angabe von Hand zurücksetzen; Konsolenfehler"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-480 | 2026-12-28 | claude-dev | bestanden | `lauf.php`: **1889 ok, 0 Fehler** (vorher 1888); mit der Programmanzeige (AP-32) zusammen **1900 ok, 0 Fehler**; nach dem Hereinholen von 30f Teil 1 **1921 ok, 0 Fehler** | Installer nicht dabei, davon ist nichts geändert |
| T-481 | 2026-12-28 | claude-dev | bestanden | **Stufe 3 (3 Engines × 4 Breiten), zusammen mit AP-32: 10528 ok, 0 Fehler** (Chromium 3520, Firefox 3504, WebKit 3504). Nach dem Hereinholen von 30f Teil 1 (nur Abfragen, nichts an der Oberfläche) **Stufe 2** für Einstellungen und Programm: 503 ok, 0 Fehler | Davor ohne AP-32: 10495 ok, 0 Fehler. Erster Lauf 10489 ok, 6 rot: Die Prüfung las die Farbe von „Speichern“, während der Farbwechsel noch lief. Prüfung wartet jetzt; danach alle drei Engines neu gefahren |
| T-482 | 2026-12-28 | claude-dev | bestanden | Kacheln, Popup, Fehler im Popup, Knopfzeile mit und ohne Änderung in drei Browsern angesehen | Dabei geändert: bei 1024 px zwei statt drei Spalten, weil Titel und Werte in den schmalen Kacheln mitten im Wort umbrachen |
| T-483 | 2026-12-28 | claude-staging | bestanden | Chromium mit dem Admin-Testkonto, 1440 und 390 px: **20 ok, 0 Fehler** – Popup, Kacheln unverändert, „Speichern“ hervorgehoben, Rückfrage, Verwerfen, Speichern und zurück, feste Knopfzeile, keine Konsolenfehler | – |
| T-485 | 2026-12-28 | claude-dev | bestanden | `lauf.php` **1922 ok, 0 Fehler** | – |
| T-486 | 2026-12-28 | claude-dev | bestanden | **Stufe 3** (Navigation und Stylesheet betreffen alle Team-Seiten): **10864 ok, 0 Fehler** (3 Engines × 4 Breiten). Alle Team-Seiten auf 1440 px angesehen, dazu 1279, 1280 und 390 px; README-Bilder des Team-Bereichs neu | Im ersten Lauf nahm WebKit im Titelfeld der Seite „Startseite“ keine Eingaben an, weil der Klick genau auf die Trennstelle traf; behoben und Lauf vollständig wiederholt |
| T-485, T-486 | 2026-12-28 | claude-dev | bestanden | Nach dem Hereinholen von 1.13.2: `lauf.php` **1931 ok, 0 Fehler**; Stufe 2 über alle Team-Seiten **1383 ok, 0 Fehler** | – |
| T-485, T-486 | 2026-12-28 | claude-dev | bestanden | Nach dem Hereinholen von 1.13.3: `lauf.php` **1931 ok, 0 Fehler**; Stufe 2 (Startseite, Komponentenblatt, Übersicht) **496 ok, 0 Fehler** | – |
| T-487 | 2026-12-28 | Staging | bestanden | 1.14.0 mit den Testkonten BetreiberIn und Admin, Chromium 1440, 1279 und 390 px: jede Team-Seite über Leiste bzw. Menü erreicht und markiert, zwei Kästen (Admin: einer), Auswahl, nichts ragt hinaus, keine Konsolenfehler: **12 ok, 0 rot** | – |
| T-488 | 2026-12-28 | claude-dev | bestanden | **Stufe 3** (Stylesheet, Schublade und `vorschau.js` sind gemeinsame Teile): **11041 ok, 0 Fehler** (3 Engines × 4 Breiten). Danach 1.13.3 hereingeholt: `lauf.php` **1937 ok, 0 Fehler**; Stufe 2 (Startseite, Programm, Dozierende, Komponentenblatt) **672 ok, 0 Fehler** | Vorschau unten abgeschnitten, weil Schriften nach dem Messen kamen; behoben |
| T-488 | 2026-12-29 | claude-dev | bestanden | Nach dem Hereinholen von 1.16.1: `lauf.php` **1982 ok, 0 Fehler**; Stufe 3 erneut (Ende des Arbeitspakets): **11137 ok, 0 Fehler** (3 Engines × 4 Breiten) | Erster Anlauf brach in Firefox und WebKit ab, weil das Komponentenblatt auf dem Handy höher als 32767 px ist; `durchlauf.js` fotografiert so hohe Seiten jetzt in Teilen. Danach Teilwiederholung (E-73) der beiden Engines, Chromium übernommen |
| T-489 | 2026-12-29 | claude-staging | bestanden | 1.17.0 mit dem Admin-Testkonto, Chromium 1440 und 390 px: Workshop öffnen, „Weitere Angaben“ zugeklappt mit Zusammenfassung, Termin hinzufügen und entfernen ohne Speichern, Vorschau in voller Höhe, Neu mit sieben Arten; eine Pause angelegt und wieder gelöscht, Plan wie vorher; keine Konsolenfehler: **15 ok, 0 rot** | Erster Anlauf des Prüfskripts öffnete eine Pause statt eines Workshops; Skript korrigiert, kein Fehler der App |
| T-484 | 2026-12-29 | Admin | bestanden | Rückmeldung „Passt“ auf die Frage, ob „Speichern“ im Programmpunkt auf dem eigenen Handy über der eingeblendeten Tastatur sichtbar bleibt | – |
| T-508 | 2026-12-29 | claude-dev | bestanden | `lauf.php` **2017 ok, 0 Fehler**; Stufe 2 (nur diese Auswahl und das Komponentenblatt betroffen) **525 ok, 0 Fehler** (Chromium, Handy und breiter Desktop); Fotos angesehen | – |
| T-509 | 2026-12-29 | claude-staging | bestanden | 1.17.3 mit dem Admin-Testkonto, Chromium 1440 und 390 px: Gruppen in der richtigen Reihenfolge, jede der sieben Arten öffnet ihre Maske, keine Konsolenfehler: **6 ok, 0 rot** | Ein erster Lauf traf noch die alte Fassung, weil die Auslieferung nicht fertig war; danach wiederholt |
| T-515 | 2026-12-29 | claude-dev | bestanden | `lauf.php` **2028 ok, 0 Fehler** (vorher 2017), in vier Teilen gleichzeitig gelaufen | Neue Ausnahme in V-50: Der Test ändert Angaben zu Dozierenden, das ist sein Gegenstand |
| T-516 | 2026-12-29 | claude-dev | bestanden | Stufe 2 (nur diese zwei Seiten betroffen): **549 ok, 0 Fehler** (Chromium, Handy und breiter Desktop); Fotos von Band und Rückfrage angesehen | – |
| T-517 | 2026-12-29 | claude-staging | bestanden | 1.17.4 mit dem Admin-Testkonto, Chromium 1440 und 390 px: Funktion einer Person geändert, Band mit ihrem Namen auf „Dozierende“ und „Programm“, Rückfrage beim Verwerfen nennt sie, Funktion von Hand zurückgesetzt, danach kein Band; keine Konsolenfehler: **16 ok, 0 rot** | Auf Staging nicht veröffentlicht und nicht verworfen, das ist lokal geprüft (T-515, T-516) |

### Noch zu prüfen

Zu AP-31 ist nichts offen.

## E-120 Essenswahl ist Pflicht (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-548, ap: "–", was: "Formular und Server", wie: "lauf.php ganz, neu: Pflicht an der Auswahl, nichts vorausgewählt, ohne Essenswahl nichts angelegt und nur ein Hinweis"}
- {id: T-549, ap: "–", was: "Darstellung", wie: "Browser Stufe 2 (anmelden, team-komponenten), weil nur die Auswahl betroffen ist, wegen :has() und Formularen in allen drei Engines; neu: ohne Essenswahl absenden, danach nachholen"}
- {id: T-550, ap: "–", was: "Staging", wie: "Claude nach dem Merge: /anmelden ohne Essenswahl absenden, 390 und 1440 px"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-548 | 2027-01-01 | claude-dev | bestanden | `lauf.php` ganz, in vier Teilen gleichzeitig: **2072 ok, 0 Fehler** | – |
| T-549 | 2027-01-01 | claude-dev | bestanden | Stufe 2 in drei Engines (390 und 1440 px): **1585 ok, 0 Fehler** (Chromium 539, Firefox 523, WebKit 523); Fotos angesehen | – |
| T-549 | 2027-01-01 | claude-dev | bestanden | Zusätzlich Stufe 3 vor dem Release auf Produktion, gemeinsamer Stand mit E-117 bis E-119: **13807 ok, 0 Fehler** (Chromium 4613, Firefox 4597, WebKit 4597; drei Engines, vier Breiten) | – |

### Noch zu prüfen

- T-550 auf Staging, nach dem Merge (Claude).

## E-119 Anmeldeverlauf mit wenigen Anmeldungen (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-545, ap: "–", was: "Berechnung", wie: "lauf.php ganz, neu: eine Anmeldung, erster Tag, Lücken über die Zeitumstellung, keine Anmeldung, Zeitraum bis heute"}
- {id: T-546, ap: "–", was: "Darstellung", wie: "Browser Stufe 2 (team-statistik), weil nur diese Seite betroffen ist; Diagramm mit einer, zwei und zehn Anmeldungen einzeln ansehen"}
- {id: T-547, ap: "–", was: "Staging", wie: "Claude nach dem Merge: Statistik mit dem Testkonto (dort nur ein Tag mit Anmeldungen) bei 1440 und 390 px"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-545 | 2027-01-01 | claude-dev | bestanden | `lauf.php` ganz, in vier Teilen gleichzeitig: **2069 ok, 0 Fehler** | – |
| T-546 | 2027-01-01 | claude-dev | bestanden | Stufe 2 (Chromium, 390 und 1440 px): **422 ok, 0 Fehler**; Foto der Statistik und Diagramme mit 1, 2 und 10 Anmeldungen angesehen | – |
| T-547 | 2027-01-01 | claude-staging | bestanden | 1.20.7 mit dem BetreiberIn-Testkonto, Chromium 1440 und 390 px: Linie vom 01.11.2026 bis heute mit Stufe am 02.11.2026, „heute: 2 gesamt“; kein Querscrollen, keine Konsolenfehler; Fotos angesehen | Auf Staging nur ein Tag mit Anmeldungen |

### Noch zu prüfen

Zu E-119 ist nichts offen.

## E-118 Balken der Personengruppen einheitlich (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-542, ap: "–", was: "Text und übrige Seiten", wie: "lauf.php ganz, neu: Zahl nennt das Ganze, Summe der Gruppen stimmt, Legende je nach Gruppierung"}
- {id: T-543, ap: "–", was: "Darstellung", wie: "Browser Stufe 2 (team-personen, team-komponenten, team-statistik, team-programm), weil nur der Balken betroffen ist, wegen des Rasters in allen drei Engines; neu: Balken und Zahl in allen Gruppen an derselben Stelle, vier Gruppierungen bei 1440, 1024, 768 und 390 px"}
- {id: T-544, ap: "–", was: "Staging", wie: "Claude nach dem Merge: Personen mit dem Admin-Testkonto, nach Status und Workshop-Termin, bei 1440 und 390 px"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-542 | 2027-01-01 | claude-dev | bestanden | `lauf.php` ganz: **2063 ok, 0 Fehler** | – |
| T-543 | 2027-01-01 | claude-dev | bestanden | Stufe 2 in drei Engines (390 und 1440 px): **2203 ok, 0 Fehler** (Chromium 745, Firefox 729, WebKit 729); Fotos in Chromium angesehen | – |
| T-544 | 2027-01-01 | claude-staging | bestanden | 1.20.6 mit dem Admin-Testkonto, Chromium 1440 und 390 px: Balken und Zahl in allen Gruppen an derselben Stelle, nach Status (3 Gruppen) und Workshop-Termin (6), „2 von 12 Personen“ und „1 / 12 fest“, Legende passend; keine Überbreite, keine Konsolenfehler | – |

### Noch zu prüfen

Nichts offen.

## E-117 Felder nebeneinander auf einer Höhe (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-539, ap: "–", was: "Markup und übrige Seiten", wie: "lauf.php ganz; Bildvergleich gegen main: anders sind nur Einstellungen (Popup „Bausteine“) und das Komponentenblatt (neues Beispiel)"}
- {id: T-540, ap: "–", was: "Darstellung", wie: "Browser Stufe 3, weil alle Formulare betroffen sind, mit neuer Prüfung auf jeder Seite und in jedem Popup: Felder nebeneinander auf einer Höhe, Beschriftung direkt darüber; Fotos ansehen"}
- {id: T-541, ap: "–", was: "Staging", wie: "Claude nach dem Merge: Popup „Bausteine“ mit dem Admin-Testkonto bei 1440, 768 und 390 px"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-539 | 2027-01-01 | claude-dev | bestanden | `lauf.php` ganz, in vier Teilen gleichzeitig: **2061 ok, 0 Fehler**. Bildvergleich: 286 verglichen, 7 Abweichungen, alle erwartet (Popup „Bausteine“, Komponentenblatt); 50 Mails, PDFs und Listen gleich | – |
| T-540 | 2027-01-01 | claude-dev | bestanden | Stufe 3: **13726 ok, 0 Fehler** (Chromium 4586, Firefox 4570, WebKit 4570; 390, 768, 1024 und 1440 px). Popup „Bausteine“ bei 1440, 768 und 390 px und das neue Beispiel im Komponentenblatt angesehen | Gegenprobe: Ohne die neue Regel meldet die Prüfung das Popup „Bausteine“ |
| T-541 | 2027-01-01 | claude-staging | bestanden | 1.20.7 (enthält 1.20.5) mit dem Admin-Testkonto, Chromium: alle 13 Popups der Einstellungen bei 1440, 1024, 768 und 390 px, dazu Programm-Pflege, Mailings, Startseite-Pflege, Konto anlegen, Newsletter und Anmeldung bei 1440 und 768 px: Felder nebeneinander auf einer Höhe, keine Konsolenfehler | Nichts gespeichert |

### Noch zu prüfen

Nichts offen.

## E-116 Einstieg „Wie willst du rein?“ einheitlich (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-535, ap: "–", was: "Aufbau der drei Wege", wie: "lauf.php: Zeile, Titel, Satz, Angaben, Knopf und Fußzeile bei allen drei Wegen; freie Plätze stimmen für Neue"}
- {id: T-536, ap: "–", was: "Darstellung", wie: "Browser Stufe 2 (deine-anmeldung, anmelden), weil nur eine Seite betroffen ist, neu: Titel, Angaben und Knöpfe auf gleicher Höhe; wegen Subgrid dazu Messung in Firefox und WebKit; Fotos mit Login-Fehler und vor dem Anmeldestart"}
- {id: T-537, ap: "–", was: "Staging", wie: "Claude nach dem Merge: /deine-anmeldung ohne Anmeldung bei 1440, 1024, 768 und 390 px, Einloggen mit falschem Passwort"}
- {id: T-538, ap: "–", was: "Produktion", wie: "Vorher voller Browserlauf (Stufe 3, vor einem Release Pflicht); nach dem Release ohne Anmeldung dieselbe Seite bei vier Breiten"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-535 | 2027-01-01 | claude-dev | bestanden | `lauf.php` ganz: 2060 ok, 1 Fehler (Test suchte den alten Wortlaut „Noch 0 von“); Test angepasst, HTTP-Bereiche `ap30` und `rueckmeldung` wiederholt: 0 Fehler | – |
| T-536 | 2027-01-01 | claude-dev | bestanden | Stufe 2: **558 ok, 0 Fehler** (Chromium, 390 und 1440 px); gleiche Höhen auch in Firefox und WebKit bei 1440 und 1024 px (drei Wege) und 768 px (zwei), keine Überbreite; Fotos angesehen, auch mit den echten Farben | – |
| T-537 | 2027-01-01 | claude-staging | bestanden | 1.20.3, Chromium: Titel, Angaben und Knöpfe auf gleicher Höhe bei 1440 und 1024 px (drei Wege) und 768 px (zwei), untereinander bei 390 px, auch mit Login-Fehler; keine Überbreite, keine Konsolenfehler | – |
| T-538 | 2027-01-01 | claude-dev, claude-prod | bestanden | Stufe 3: 11520 ok, 1 Fehler (Chromium 3851, Firefox 3835, WebKit 3834 ok). Produktion 1.20.3 ohne Anmeldung: wie T-537, `site.css` gleich wie auf Staging | Rot war in WebKit „Verwerfen über den Banner“ (Programm-Pflege, hier nicht geändert); gezielt wiederholt (WebKit, 1440 px, `team-programm`): 330 ok, 0 Fehler. Vermutlich liest der Test nach dem Klick noch die alte Seite |

### Noch zu prüfen

Nichts offen.

## E-115 README kurz und knackig (ohne AP)

### Geplante Prüfungen

```yaml
- {id: T-533, ap: "–", was: "Inhalt und Darstellung", wie: "Alle Links und Bilder zeigen auf vorhandene Dateien und Überschriften; die zehn Bilder ansehen (neutral, erfundene Daten, aktueller Stand); README rendern und ansehen"}
- {id: T-534, ap: "–", was: "Tests ohne Datenbank und Suche nach Resten der Marke", wie: "lauf.php ohne Datenbank; marke.php gegen das Branding-Repo"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-533 | 2026-12-31 | claude-dev | bestanden | Alle 21 Verweise auf Dateien und Überschriften gültig; zehn Bilder angesehen: neutral, erfundene Daten. README lokal gerendert (Chromium, 960 px) und auf- und zugeklappt angesehen. Von 1471 auf 665 Wörter | Bilder nicht neu aufgenommen: Stand 2026-12-30, seitdem keine Seite geändert. Lokal gerendert, weil der Zugang zu GitHubs Markdown-Dienst gesperrt ist |
| T-534 | 2026-12-31 | claude-dev | bestanden | `lauf.php` ohne Datenbank: **175 ok, 0 Fehler**; `marke.php`: keine echten Namen und Farben im Repo | Datenbank- und Browserlauf entfallen: Unter `server/` ist nichts geändert |

### Noch zu prüfen

Nichts offen.

## AP-38 Name, Farben und Farbbalken aus dem Branding-Repo (E-114)

### Geplante Prüfungen

```yaml
- {id: T-527, ap: AP-38, was: "Umbau ohne sichtbare Änderung", wie: "Vor dem Neutralisieren, noch mit den echten Werten: bildvergleich.js gegen 1.19.0 (Seiten, Mails, PDF, Excel)"}
- {id: T-528, ap: AP-38, was: "Einsetzen der Werte", wie: "lauf.php ohne Datenbank mit einer erfundenen Marke: Werte kommen an, sonst ändert sich nichts; fehlende, ungültige und unbekannte Werte, schwacher Kontrast und Reste werden gemeldet, ohne den Wert zu nennen. Dazu die echten Werte in eine Kopie eingesetzt und mit dem Stand aus T-527 verglichen"}
- {id: T-529, ap: AP-38, was: "Tests und Browser", wie: "lauf.php und Stufe 3 mit neutralen Werten und in einer Kopie mit den echten; Bilder der README ansehen"}
- {id: T-530, ap: AP-38, was: "PR-Prüfung", wie: "Auftrag „branding“: Secret BRANDING_REPO gilt, keine Reste, Kontraste mit echten Farben, Werte eingesetzt"}
- {id: T-531, ap: AP-38, was: "Staging", wie: "Claude nach dem Merge: site.css und Seiten wie auf Produktion mit 1.19.0; Farbbalken auf Seiten, in Mail-Vorschau, Bescheinigung und Teilnehmendenliste; Name in Titel, Mail und Linkvorschau; kein neutraler Wert"}
- {id: T-532, ap: AP-38, was: "Produktion", wie: "Claude nach dem Release ohne Anmeldung: wie T-531 für die öffentlichen Seiten"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-527 | 2026-12-30 | claude-dev | bestanden | `bildvergleich.js`: **286 verglichen**, alle 50 Mails, PDFs und Excel-Listen gleich; anders sind nur `team-daten` und das Komponentenblatt, beide wegen geänderter Beispieltexte | – |
| T-528 | 2026-12-30 | claude-dev | bestanden | `lauf.php` ohne Datenbank **175 ok, 0 Fehler** (vorher 163); echte Werte in einer Kopie: bis auf Kommentare und eine Zahlenschreibweise gleich wie der Stand aus T-527 | – |
| T-529 | 2026-12-30 | claude-dev | bestanden | Neutral: `lauf.php` **2060 ok, 0 Fehler** (vorher 2048), in vier Teilen; Stufe 3 (gemeinsame Teile und Ende eines Arbeitspakets): **11509 ok, 0 Fehler** (3 Engines × 4 Breiten). Mit echten Werten: `lauf.php` rot nur an den zwei Prüfungen, die Platzhalter verlangen; Stufe 3 **11509 ok, 0 Fehler** | Drei Tests hingen am bisherigen Namen (Umlaut, Länge) und haben jetzt eigene Beispiele. Bilder der README und Bildschirmfotos angesehen |
| T-530 | 2026-12-31 | claude-dev | bestanden | Auftrag „branding“ am PR grün, nachdem das Secret angelegt und `marke.json` im Hauptzweig war; vorher rot mit „Secret BRANDING_REPO fehlt“ | – |
| T-531 | 2026-12-31 | claude-staging | bestanden | 1.20.0, Playwright mit BetreiberIn-Testkonto: öffentliche Seiten **42 ok** (Chromium) und **42 ok** (WebKit), Team-Bereich **41 ok**, je 0 rot; Bildvergleich mit den Aufnahmen von 1.19.0: anders nur Versionsnummer, Uhrzeiten und Ladestand der Vorschau; Mail-Vorschau, Bescheinigung und Teilnehmendenliste (PDF, Excel) angesehen, kein neutraler Wert | Fehlerprotokoll ohne neue Einträge |
| T-532 | 2026-12-31 | claude-prod | bestanden | 1.20.0 ohne Anmeldung: Lauf grün; sechs Seiten bei 390 und 1440 px **12 ok, 0 rot** und Punkt für Punkt gleich wie unmittelbar vor der Auslieferung; alle zehn Dateien gleich wie im Branding-Repo, `site.css` gleich wie auf Staging; Name in Titel und Linkvorschau richtig | – |

### Noch zu prüfen

Zu AP-38 ist nichts offen.

## AP-37 Geschützte Dateien aus dem Branding-Repo (E-113)

### Geplante Prüfungen

```yaml
- {id: T-522, ap: AP-37, was: "Einsetzen der Dateien", wie: "lauf.php ohne Datenbank: Liste vollständig, fehlende Datei, falsche Maße, falsches Format, Platzhalter statt echter Datei; bei jedem Fehler wird nichts kopiert"}
- {id: T-523, ap: AP-37, was: "Zugang zum Branding-Repo", wie: "GitHub-Prüfung des PRs, Auftrag „branding“: Token gültig, alle Dateien eingesetzt"}
- {id: T-524, ap: AP-37, was: "Auslieferung auf Staging", wie: "Claude nach dem Merge: Lauf grün; jede Datei der Liste auf Staging per Prüfsumme gleich wie im Branding-Repo; Kliniklogo, Titelbild und Favicon auf Handy und Desktop ansehen"}
- {id: T-525, ap: AP-37, was: "Browser", wie: "Stufe 3, weil ein Arbeitspaket endet und ein Release folgt; Bilder der README ansehen"}
- {id: T-526, ap: AP-37, was: "Produktion", wie: "Claude nach dem Release ohne Anmeldung: Prüfsummen der zehn Dateien, Startseite auf Handy und Desktop, Linkvorschau"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-522 | 2026-12-30 | claude-dev | bestanden | `lauf.php` ganz: **2048 ok, 0 Fehler**; zusätzlich die echten Dateien aus dem Branding-Repo eingesetzt | Alle zehn waren gleich wie bisher in der App bzw. im Branch mit dem Kliniklogo |
| T-523 | 2026-12-30 | claude-dev | bestanden | Auftrag „branding“ am PR grün: „10 geschützte Dateien eingesetzt.“ | Logs ohne Inhalte des privaten Repos |
| T-525 | 2026-12-30 | claude-dev | bestanden | Stufe 3, zugleich für 1.19.0 vor dem Release: **11509 ok, 0 Fehler** (Chromium 3847, Firefox 3831, WebKit 3831); neue Bilder der README angesehen | Mit Platzhaltern; mit den echten Bildern auf Staging (T-524) |

| T-524 | 2026-12-30 | claude-staging | bestanden | 1.19.0: Lauf grün, alle zehn Dateien gleich wie im Branding-Repo; Playwright mit BetreiberIn-Testkonto: öffentliche Seiten **42 ok** (Chromium) und **42 ok** (WebKit), Team-Bereich **41 ok**, je 0 rot; Mail-Vorschau, Bescheinigung und Linkvorschau angesehen. Rückweg erprobt: 1.18.0 über „Re-run all jobs“, danach wieder 1.19.0, alles erneut geprüft | Im Fehlerprotokoll kein Eintrag seit 1.18.0. Lokal mit den echten Dateien Stufe 3: **11509 ok, 0 Fehler** (WebKit wiederholt, E-73: Es war neben anderen Browsern abgestürzt) |
| T-526 | 2026-12-30 | claude-prod | bestanden | 1.19.0 ohne Anmeldung: Lauf grün, alle zehn Dateien gleich; sechs Seiten bei 390 und 1440 px ohne Fehler und ohne Querscrollen; Logo geladen; Startseite angesehen | – |

### Noch zu prüfen

Zu AP-37 ist nichts offen.

## AP-36 Kliniklogo im Farbbalken (E-112)

### Geplante Prüfungen

```yaml
- {id: T-518, ap: AP-36, was: "Logo im Kopf", wie: "lauf.php, HTTP installer: einmal im Kopf, mit Alternativtext, Datei ausgeliefert und einfarbig weiß"}
- {id: T-519, ap: AP-36, was: "Browser", wie: "Stufe 3 (Kopfleiste und Grundlagen im CSS); neu auf der Startseite: Logo geladen, unverzerrt, Schutzzone, Balken scrollt weg; Fotos <engine>-<breite>-kopf-kliniklogo.png ansehen"}
- {id: T-520, ap: AP-36, was: "Staging nach dem Merge", wie: "Claude: Startseite, Anmeldung und Team-Bereich auf Handy und Desktop, Konsolenfehler"}
- {id: T-521, ap: AP-36, was: "Lesbarkeit auf dem eigenen Handy", wie: "Admin: Startseite öffnen; ist das Logo oben rechts erkennbar?"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-518 | 2026-12-29 | claude-dev | bestanden | `lauf.php` ganz: **2030 ok, 0 Fehler** (vorher 2028) | – |
| T-519 | 2026-12-29 | claude-dev | bestanden | Stufe 3: **11371 ok, 0 Fehler** (3 Engines × 4 Breiten); Fotos des Kopfs auf allen vier Breiten angesehen | – |
| T-518, T-519 | 2026-12-29 | claude-dev | bestanden | Nach dem Hereinholen von 1.18.0: `lauf.php` **2038 ok, 0 Fehler**; Stufe 2 (Startseite, Komponentenblatt) **547 ok, 0 Fehler** (Chromium, Handy und breiter Desktop) | Voller Lauf nicht wiederholt: beide Teile waren einzeln in Stufe 3 grün, gemeinsam ist nur die Startseite |

### Noch zu prüfen

1. T-521: Admin, auf dem eigenen Handy. (T-520 ist mit T-524 geprüft.)

## AP-33 Mails mit Kopfbild (E-108)

### Geplante Prüfungen

```yaml
- {id: T-490, ap: AP-33, was: "33a: Aufbau der Mails", wie: "lauf.php mit Testdatenbank; neu: Kopfbild genau einmal eingebettet und Content-ID passend zum HTML, Vorschau über die Adresse, Kopfbild neben eigenem Bild im Mailing, Frist und Datum als Block, Ersatzadresse vor dem Gruß, lange Überschrift kleiner"}
- {id: T-491, ap: AP-33, was: "33a: alle Vorlagen ansehen", wie: "Alle Vorlagen mit echten Texten und zwei Mailings bei 320, 390 und 680 px: seitliches Scrollen messen, Fotos ansehen"}
- {id: T-492, ap: AP-33, was: "33a: Vorschau im Team-Bereich", wie: "Browser Stufe 2, WS_SEITEN=team-mailing (nur diese Seite betroffen)"}
- {id: T-493, ap: AP-33, was: "33a: Staging", wie: "Vorschau eines Mailings mit dem Testkonto; Mail „Neues Passwort“ anfordern"}
- {id: T-494, ap: AP-33, was: "33a: echte Mailprogramme", wie: "Admin: dieselbe Mail in Outlook, Gmail und Mail-App am Handy öffnen; Bild, Knopf, Ränder"}
- {id: T-495, ap: AP-33, was: "33b: Regeln der austauschbaren Bilder", wie: "lauf.php, Bereich bilder: Zuschnitt und Größen, Reihenfolge Veranstaltung, Standard, mitgeliefert, Mail-Bild aus dem Titelbild, Linkvorschau, Kopie, Entfernen, Sicherung und Wiederherstellen, Aufräumen mit wartender Mail"}
- {id: T-496, ap: AP-33, was: "33b: Hochladen über die Seiten", wie: "lauf.php, HTTP-Bereich vorschau: Standard und Veranstaltung hochladen und entfernen, zu kleines Bild, Auslieferung ohne Anmeldung, abgeschlossene Veranstaltung nur ansehen"}
- {id: T-497, ap: AP-33, was: "33b: Kacheln und Popup im Browser", wie: "Browser-Durchlauf: Titelbild im Popup hochladen, Kachel und Startseite zeigen es, entfernen; dazu Startseite, Einstellungen, Texte und Bilder, Komponentenblatt"}
- {id: T-498, ap: AP-33, was: "33b: Staging", wie: "Testkonten: Bild als Standard und je Veranstaltung hochladen und wieder entfernen; Upload-Grenze des Servers im Formular ablesen"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-490 | 2026-12-28 | claude-dev | bestanden | `lauf.php` ganz: zwei rote Prüfungen, beide erwarteten das alte Aussehen (Zeile „Newsletter, [Marke]“, Bildbreite 272 px). Angepasst, danach die Bereiche `mailings`, `reihen` und HTTP `mailings` ohne Fehler | Die Bestätigung in der Textfassung hat einen Satz mehr („Wir freuen uns auf dich!“) |
| T-491 | 2026-12-28 | claude-dev | bestanden | Alle 30 Vorlagen und 2 Mailings bei 320, 390 und 680 px ohne seitliches Scrollen | Davor zu breit: „Teilnahmebescheinigung“ bei 320 px und das Mailing mit eigenem Bild; behoben |
| T-492 | 2026-12-28 | claude-dev | bestanden | Stufe 2, `WS_SEITEN=team-mailing`: 428 ok, 0 Fehler (Chromium, Handy und breiter Desktop). Mit 1.14.0 zusammen Stufe 3: 10.864 ok, 0 Fehler (3 Engines × 4 Breiten) | Voller Lauf, weil ein Release auf Produktion folgt |
| T-493 | 2026-12-28 | claude-staging | bestanden | 1.15.0: Vorschau von zwei Mailings mit Kopfbild bei 390 und 680 px, kein seitliches Scrollen, keine Konsolenfehler; Mail „Neues Passwort“ ausgelöst, Warteschlange leer, nichts fehlgeschlagen | Wie die Mail im Postfach aussieht: T-494 |
| T-494 | 2026-12-29 | Admin | bestanden | Rückmeldung „Sieht gut aus. Erledigt.“ zur echten Mail (Bild, Knopf, Ränder) | Welche Mailprogramme, ist nicht gemeldet |
| T-495 | 2026-12-28 | claude-dev | bestanden | `lauf.php` ganz, Bereiche und HTTP: drei rote Prüfungen erwarteten die alte Zahl der Kacheln und den alten Menünamen; angepasst, danach ohne Fehler | |
| T-496 | 2026-12-28 | claude-dev | bestanden | HTTP-Bereich `vorschau` ohne Fehler | |
| T-497 | 2026-12-28 | claude-dev | bestanden | Stufe 2 mit `team-einstellungen,team-texte,start,team-komponenten`: 608 ok, 0 Fehler; danach Stufe 3 (Menü und CSS geändert): 10.960 ok, 0 Fehler (3 Engines × 4 Breiten); Fotos angesehen | |
| T-498 | 2026-12-28 | claude-staging | bestanden | 1.16.0: alle drei Bilder als Standard und je Veranstaltung hochgeladen und wieder entfernt; Startseite und Vorschau eines Mailings zeigen jeweils das geltende Bild samt Beschreibung; zu kleines Bild wird mit Begründung abgelehnt; Formular nennt höchstens 12 MB; keine Konsolenfehler; danach gelten wieder die mitgelieferten Bilder | |

### Noch zu prüfen

Zu AP-33 ist nichts offen.

## AP-34 Härtetest vor dem Anmeldestart (E-109)

### Geplante Prüfungen

```yaml
- {id: T-502, ap: AP-34, was: "Alle Abläufe auf Staging", wie: "Claude mit den Testkonten als TeilnehmerIn, Admin und BetreiberIn: Anmeldung, Konto, Newsletter, Programm, Workshops, Mailing, Programmtag mit Listen und PDFs, Bescheinigungen, Abschluss; dabei falsche und manipulierte Eingaben"}
- {id: T-503, ap: AP-34, was: "Viele Anfragen gleichzeitig", wie: "lokal, nicht gegen den Hoster: 40 Anmeldungen zugleich auf einen Workshop und auf die letzten Plätze, dieselbe Adresse zehnmal, doppeltes Bestätigen, Listen und PDFs mit 240 Personen"}
- {id: T-504, ap: AP-34, was: "Behobene Fehler", wie: "lauf.php mit Testdatenbank; neu: lauf/37_haertetest.php und HTTP-Bereich haertetest; dazu 66 Anmeldungen hintereinander aus einem Netz"}
- {id: T-505, ap: AP-34, was: "Browser", wie: "Stufe 3 (gemeinsame Teile: Formulare, Sitzung, basis.js, pow.js); neu: abgelaufene Sitzung beim Anmelden, sofortiges Absenden, Tippen hält die Sitzung offen"}
- {id: T-506, ap: AP-34, was: "Staging nach dem Merge", wie: "Claude: Anmeldeformular mit abgelaufener Sitzung, Liste „Symposium“ in drei Formaten, Newsletter sofort abschicken, Fehlerprotokoll"}
- {id: T-507, ap: AP-34, was: "Produktion nach dem Release", wie: "Claude ohne Anmeldung: öffentliche Seiten, abgelaufenes Formular (legt nichts an)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-502 | 2026-12-29 | claude-dev | bestanden bis auf die behobenen Funde | 1.17.1 auf Staging: Abläufe vollständig, manipulierte Eingaben abgewiesen, fremde Bescheinigungen 404, keine Konsolenfehler, nichts Neues im Fehlerprotokoll. Danach die Sicherung von vorher wiederhergestellt | Funde in E-109. Offen: Schriften ohne griechische, chinesische und arabische Zeichen auf der Bescheinigung |
| T-503 | 2026-12-29 | claude-dev | bestanden | Kein Platz doppelt vergeben (100 von 100, Rest Warteliste), je Adresse eine Anmeldung, jede Liste und jedes PDF unter 0,1 s | |
| T-504 | 2026-12-29 | claude-dev | bestanden | `lauf.php` ganz: 2014 ok, 0 Fehler. 66 Anmeldungen aus einem Netz: 66 angelegt (vorher 60, sechs still verloren) | Eine alte Prüfung angepasst: ohne CSRF-Token zeigt `/anmelden` jetzt das Formular (200) statt 403, angelegt wird weiter nichts |
| T-505 | 2026-12-29 | claude-dev | bestanden | Stufe 3: Chromium 3733, Firefox 3717, WebKit 3717 Prüfungen, 0 Fehler; Fotos der neuen Zustände angesehen | |
| T-506 | 2026-12-29 | claude-dev | bestanden | 1.17.2 auf Staging: abgelaufenes Anmeldeformular zeigt die Eingaben wieder, Newsletter sofort abgeschickt kommt an, Liste „Symposium“ als CSV, Excel und PDF für BetreiberIn und Admin, alle Team-Seiten erreichbar, nichts Neues im Fehlerprotokoll | |
| T-507 | 2026-12-29 | claude-dev | bestanden | 1.17.2 auf Produktion, ohne Anmeldung: neun öffentliche Seiten in Chromium, Firefox und WebKit auf Handy-Breite ohne Konsolenfehler und ohne Überbreite; abgelaufenes Formular zeigt die Eingaben wieder (nichts angelegt); Bild der Linkvorschau, `robots.txt` und `sitemap.xml` erreichbar | |

### Noch zu prüfen

Nichts offen.

## AP-35 Infoplakette bei Dozierenden (E-110)

### Geplante Prüfungen

```yaml
- {id: T-510, ap: AP-35, was: "Logik und Markup", wie: "lauf.php: Inhalt der Plakette, sichere Ausgabe, was fehlt entfällt, eigene Zeiten bei Workshops, Reihenfolge, im Popup nur bei Terminen mit anderer Leitung"}
- {id: T-511, ap: AP-35, was: "Oberfläche", wie: "Browser Stufe 3, weil ein Arbeitspaket endet und ein Release folgt; neu: Überfahren, Weg der Maus in die Plakette, Platz am unteren Rand, Tipp auf dem Handy, Escape im Workshop-Popup"}
- {id: T-512, ap: AP-35, was: "Darstellung gegen den Entwurf", wie: "Fotos der Plakette bei allen vier Breiten und im Popup ansehen, dazu das Komponentenblatt"}
- {id: T-513, ap: AP-35, was: "Staging", wie: "Claude nach dem Merge: Startseite bei 1440 und 390 px, Vorschau im Team-Bereich, eine Person mit Foto und langer Kurzbio, keine Konsolenfehler"}
- {id: T-514, ap: AP-35, was: "Produktion", wie: "Claude nach dem Release ohne Anmeldung: Startseite mit dem echten Programm (1440 und 390 px)"}
```

### Ergebnisse

| T-Nr. | Datum | Prüfer | Ergebnis | Befehl / entscheidende Ausgabe | Auffälligkeiten |
|---|---|---|---|---|---|
| T-510 | 2026-12-29 | claude-dev | bestanden | `lauf.php` ganz, mit 1.17.4 zusammen: **2036 ok, 0 Fehler** | Zwei ältere Prüfungen der Vorschau angepasst: Titel anderer Punkte stehen jetzt auch in der Plakette |
| T-511 | 2026-12-29 | claude-dev | bestanden | Stufe 3, mit 1.17.4 zusammen: **11485 ok, 0 Fehler** (Chromium 3839, Firefox 3823, WebKit 3823) | Gilt auch als Stufe 3 für 1.17.4, dort lief nur Stufe 2 |
| T-512 | 2026-12-29 | claude-dev | bestanden | Fotos der Plakette angesehen (390, 768, 1024, 1440 px, im Popup), wie der Entwurf; dazu einzeln mit Foto, langem Namen und 1000 Zeichen Kurzbio: bleibt im Fenster, der Rest scrollt | Funde vor dem PR behoben, siehe AP-35 `probleme` |
| T-513 | 2026-12-29 | claude-staging | bestanden | 1.18.0, Chromium 1440 und 390 px: Plakette beim Überfahren bzw. per Tipp, im Fenster, Escape schließt, keine Überbreite; mit dem Admin-Testkonto Vorschau und „Dozierende“; keine Konsolenfehler: **13 ok, 0 rot** | Foto und lange Kurzbio nicht auf Staging angelegt, das ist lokal geprüft (T-512) |
| T-514 | 2026-12-30 | claude-produktion | bestanden | 1.18.0, ohne Anmeldung, Chromium 1440 und 390 px, echtes Programm: Plakette beim Überfahren bzw. per Tipp, im Fenster, Escape schließt, keine Überbreite, keine Konsolenfehler: **11 ok, 0 rot** | Foto und Kurzbio sind im echten Programm nicht hinterlegt, das ist lokal geprüft (T-512) |

### Noch zu prüfen

Nichts offen.
