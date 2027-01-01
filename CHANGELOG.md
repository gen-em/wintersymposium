# Changelog

Alle nennenswerten Änderungen. Versionen nach [Semantic Versioning](https://semver.org/lang/de/); die aktuelle Version steht in `VERSION`.

## [1.20.8] – 2027-01-01

Essenswahl bei der Anmeldung sichtbar als Pflicht (E-120). Keine Datenbank-Migration.

### Geändert

- **Anmeldung:** „Was möchtest du essen?“ ist mit „(Pflicht)“ beschriftet und für Screenreader als Pflichtauswahl gekennzeichnet; vorausgewählt ist weiter nichts. Ohne Auswahl ließ sich die Anmeldung schon bisher nicht abschicken, das war vorher nur nicht zu sehen.
- Fehlt die Auswahl nach dem Absenden, sind die Möglichkeiten rot umrandet, wie bei den übrigen Feldern. Gilt für alle Auswahlen dieser Art.

## [1.20.7] – 2027-01-01

Statistik: Anmeldeverlauf auch mit wenigen Anmeldungen verständlich (E-119). Keine Datenbank-Migration.

### Geändert

- **Anmeldungen seit Start:** Die Linie läuft vom Anmeldestart bis heute (nach Anmeldeschluss bis dahin) und steigt an den Tagen mit neuen Anmeldungen. Bisher zeigte das Diagramm nur Tage mit Anmeldungen, alle im gleichen Abstand; bei einem einzigen Tag blieb ein Punkt in der Mitte. Unter dem Diagramm stehen der erste Tag und „heute: … gesamt“; Zahlen je Tag beim Darüberfahren und in der Tabelle.

## [1.20.6] – 2027-01-01

Balken der Personengruppen einheitlich (E-118). Keine Datenbank-Migration.

### Geändert

- **Personen:** Balken und Zahl stehen in allen Gruppen an derselben Stelle, auf dem Handy immer in der Zeile unter dem Titel. Die Zahl nennt das Ganze („6 von 7 Personen“), die Legende erklärt den Balken: Anteil an allen Personen der Liste, nach Workshop-Termin belegte Plätze.
- Balken haben keine gerundeten Ecken mehr (auch Statistik und Programm-Pflege).

## [1.20.5] – 2027-01-01

Felder nebeneinander stehen immer auf einer Höhe (E-117). Keine Datenbank-Migration.

### Behoben

- **Formulare mit zwei Feldern nebeneinander:** Bricht eine Beschriftung in die nächste Zeile um, verrutscht ihr Feld nicht mehr gegen das daneben; die kürzere Beschriftung steht direkt über ihrem Feld. Gilt für alle solchen Formulare (Einstellungen, Programm-Pflege, Mailings, Startseite, Anmeldung, Konto, Newsletter).

## [1.20.4] – 2027-01-01

Nur Doku: Prüfergebnisse zu 1.20.3 auf Staging und Produktion nachgetragen (E-116). An der Webseite ändert sich nichts. Keine Datenbank-Migration.

## [1.20.3] – 2027-01-01

Einstieg „Wie willst du rein?“ einheitlich (E-116). Keine Datenbank-Migration.

### Geändert

- **„Neu anmelden“, „Link per Mail“ und „Einloggen“** sind gleich aufgebaut: kleine Zeile, Titel, ein Satz, Angaben, Knopf, Fußzeile. Nebeneinander stehen Titel, Angaben und Knöpfe auf gleicher Höhe.
- Freie Plätze und Anmeldeschluss stehen als kleine Liste über „Zur Anmeldung“; „Passwort vergessen?“ steht neben „Konto anlegen“ unter dem Knopf. Der Text zu „Link per Mail“ ist kürzer.

## [1.20.2] – 2026-12-31

Nur Doku: Prüfergebnisse zu 1.20.0 auf Staging und Produktion nachgetragen (AP-38). An der Webseite ändert sich nichts. Keine Datenbank-Migration.

## [1.20.1] – 2026-12-31

README neu geschrieben (E-115). An der Webseite ändert sich nichts. Keine Datenbank-Migration.

### Geändert

- **README:** kurzer Überblick über die Funktionen mit fünf Bildern; die übrigen fünf Bilder und die fremden Bestandteile sind zum Aufklappen. Einzelheiten stehen wie bisher in `docs/betrieb.md`.

## [1.20.0] – 2026-12-30

Name, Farben und Farbbalken der Marke kommen aus dem privaten Branding-Repo (E-114, AP-38). Webseite, Mails und PDFs sehen aus wie vorher. Keine Datenbank-Migration.

### Neu

- **Auslieferung:** setzt Name, Farben und Farbbalken aus dem Branding-Repo ein und rechnet dabei die Kontraste nach. Fehlt ein Wert oder reicht ein Kontrast nicht, bricht der Lauf ab, bevor sich auf dem Server etwas ändert. Braucht einmalig das Secret `BRANDING_REPO`.
- **Prüfung jedes PRs:** sucht das ganze Repo nach echten Namen und Farben ab.

### Geändert

- Im öffentlichen Repo stehen **neutrale Werte**: „Musterakademie“, Grau und Petrol, einfarbiger Balken. Tests, Beispieldaten, Doku, Lizenztext und Bilder der README sind angepasst; in Texten steht `[Marke]`, `[Klinik]` oder `[Veranstaltung]`.
- Farben heißen im Code nach ihrer Rolle statt nach dem Farbton.
- Beispiele für Adressen in der Oberfläche und in `config.example.php` nutzen `example.org`.

### Entfernt

- `beispieldaten_neutral()` und der Namenstausch in `readme_bilder.js`: Das Repo ist selbst neutral.

## [1.19.0] – 2026-12-30

Kliniklogo im Farbbalken (E-112, AP-36); geschützte Dateien kommen aus dem privaten Branding-Repo (E-113, AP-37). Keine Datenbank-Migration.

### Neu

- **Logo des [Klinik]**, weiß im dunklen Teil des Farbbalkens rechts oben, auf jeder Seite mit Kopf.
- **Auslieferung:** Fotos, Kliniklogo, Favicon und App-Symbole kommen beim Ausliefern aus dem Branding-Repo. Fehlt der Zugang oder passt eine Datei nicht, bricht der Lauf ab, bevor sich auf dem Server etwas ändert. Braucht einmalig das Secret `BRANDING_TOKEN`. Die Prüfung jedes PRs probiert das schon vor dem Merge.

### Geändert

- Der **Farbbalken** ist höher (Handy 40 statt 22 px, sonst 64 statt 36 px), damit das Logo lesbar ist. Beim Scrollen verschwindet er wie bisher.
- Im öffentlichen Repo liegen statt der geschützten Fotos, Logos und Symbole neutrale **Platzhalter**; auf der Webseite ändert sich dadurch nichts. Lizenztexte und Bilder der README sind angepasst.

### Entfernt

- `docs/designsystem/` und `docs/mockups/` (früheres Design mit altem Logo): jetzt im Branding-Repo.

## [1.18.0] – 2026-12-29

Infoplakette bei Dozierenden (AP-35). Keine Datenbank-Migration.

### Neu

- **Programm der Startseite:** Fährt man mit der Maus über den Namen einer Person, zeigt eine Plakette Foto, Funktion, Kurzbio und ihre weiteren Programmpunkte. Das geht auch per Klick und mit der Tastatur; auf dem Handy öffnet ein Tipp auf den Namen die Plakette am unteren Rand. Was nicht hinterlegt ist, entfällt.
- Im Popup eines Workshops hat der Name bei Terminen mit anderer Leitung ebenfalls eine Plakette.

### Geändert

- Mehrere Dozierende eines Programmpunkts stehen untereinander statt durch Komma getrennt.

## [1.17.4] – 2026-12-29

Nicht veröffentlichte Angaben zu Dozierenden werden benannt (E-111). Keine Datenbank-Migration.

### Neu

- **Dozierende:** Der Hinweis „Gespeichert, aber nicht veröffentlicht“ steht auch hier oben, mit „Vorschau“, „Verwerfen“ und „Jetzt veröffentlichen“. Danach geht es zurück zu den Dozierenden.

### Geändert

- **Hinweis auf nicht Veröffentlichtes** nennt den Grund: geänderte Programmpunkte und, getrennt davon, Personen mit neuen Angaben samt ihren Programmpunkten. Bisher standen dort nur die Programmpunkte.
- **Verwerfen** sagt vorher, von wem neue Angaben (Name, Funktion, Kurzbio, Foto) verloren gehen.

## [1.17.3] – 2026-12-29

Auswahl beim Anlegen eines Programmpunkts sortiert (AP-31). Keine Datenbank-Migration.

### Geändert

- **Neuer Programmpunkt:** Die Auswahl zeigt oben den Block und darunter eingerückt, was hineinkommt: Vortragsblock mit Vortrag und Fallbesprechung, Workshop-Block mit Workshop und Offener Station. Pause / Info steht für sich. Das Feld „Art“ hat dieselbe Reihenfolge.

## [1.17.2] – 2026-12-29

Härtetest vor dem Anmeldestart: Fehler bei Anmeldung, Formularen und Listen behoben. Keine Datenbank-Migration.

### Behoben

- **Viele Anmeldungen aus einem Netz** (z. B. dem WLAN einer Klinik): Ab der 61. in einer Stunde ging jede still verloren, die Seite sagte trotzdem „Schau in dein Postfach“. Jetzt gehen 150 je Stunde; darüber sagt die Seite ehrlich, woran es liegt, und die Eingaben bleiben stehen. Ebenso bei „Link per Mail“, Newsletter und „Passwort vergessen“ (60 statt 10 je Stunde). Die Grenze je Adresse bleibt bei 3.
- **Formular länger als 30 Minuten offen:** Anmeldung, Newsletter und „Konto anlegen“ zeigen die Eingaben noch einmal, statt sie mit „Sitzung abgelaufen“ zu verwerfen. Links aus Mails gelten in dem Fall weiter.
- **Sehr schnell abgeschickte Formulare** (unter 4 Sekunden, etwa schon ausgefüllt) gingen still verloren. Die Seite wartet jetzt selbst, bis die Zeit um ist.
- **Lange Texte im Team-Bereich:** Beim Tippen bleibt der Login bestehen. Bisher war nach 30 Minuten ohne Speichern der Text weg.
- **Workshops → Symposium:** CSV, Excel und PDF führten zu „Nicht gefunden“.
- Wer sich mit einem leeren Konto anmeldet, findet Berufsgruppe, Institution und EFN danach im Konto.
- Nach dem Veranstaltungstag steht „Doch nicht dabei?“ nicht mehr in „Meine Anmeldung“; „Mein Konto“ sagt „Zuletzt“ statt „Als Nächstes“.
- „Bitte gib deinen Vornamen an.“ statt „Vorname“, ebenso beim Nachnamen.

### Geändert

- Die Listen je Termin kennzeichnen Personen, die ihre Mail noch nicht bestätigt haben.
- Neue Adresse in „Meine Anmeldung“: eigene Grenze, weiter 10 je Stunde.

## [1.17.1] – 2026-12-29

Aufräumen im Code (Paket 6 aus dem Code-Review, letzter Teil). Am Aussehen und an den Abläufen ändert sich nichts. Keine Datenbank-Migration.

### Geändert

- **Vorschau:** Startseite, Programmpunkte und Dozierende nutzen dieselbe Vorschau statt zweier Fassungen.
- **Passkeys:** Einloggen, Anlegen und Bestätigen schicken die Antwort über dieselbe Stelle.
- Der Kopf jeder Seite ist in Angaben, Navigation und Personen-Menü geteilt.

### Entfernt

- Die letzten Prüfungen, ob es die Tabellen der Veranstaltungen schon gibt.

## [1.17.0] – 2026-12-29

Neue Maske für Programmpunkte (AP-31, dritter Teil). Keine Datenbank-Migration.

### Neu

- **Neuer Programmpunkt:** Zuerst wählst du, was du anlegen möchtest, dann erscheinen nur die passenden Felder.
- **Weitere Angaben:** Art, Kürzel, Block, Mitbringen und Notiz sind zugeklappt. Die Zeile zeigt, was gesetzt ist.
- **Vorschau im Kopf:** Ein Umschalter wechselt zwischen Bearbeiten und Vorschau, statt dass sie unter dem Formular steht.

### Geändert

- **Termine:** „Termin hinzufügen“ legt den nächsten Termin direkt im Anschluss an, mit gleicher Dauer, Plätzen und Leitung. „Entfernen“ streicht durch und lässt sich bis zum Speichern rückgängig machen. Bei Terminen mit vergebenen Plätzen gibt es kein „Entfernen“.
- „Bring“ heißt „Mitbringen“, „Typ“ heißt „Art“, „Gehört zu Block“ heißt „Block“.

### Behoben

- Die Vorschau beim Bearbeiten von Programmpunkten und Dozierenden war manchmal unten abgeschnitten.

### Entfernt

- Erklärtexte unter den Feldern der Maske und die leere Termin-Zeile am Ende.

## [1.16.1] – 2026-12-28

Die Startseite braucht noch einmal halb so viele Datenbankabfragen (Paket 6 aus dem Code-Review, dritter Teil, erste Hälfte). Am Aussehen und an den Abläufen ändert sich nichts. Keine Datenbank-Migration.

### Geändert

- **Programm auf der Startseite:** Belegung und Warteliste aller Workshop-Termine kommen in einer Abfrage, das veröffentlichte Programm wird je Aufruf einmal gelesen. Im Testaufbau mit rund 250 Anmeldungen: Startseite 19 statt 39 Abfragen, eingeloggt 23 statt 44.
- **Protokoll:** „Anmeldung 12:“ und ähnliche Vorsätze entstehen an einer Stelle; die Texte bleiben gleich.
- Die Prüfung eines Programmpunkts ist geteilt.

## [1.16.0] – 2026-12-28

Bilder der Startseite und der Mails selbst austauschen (AP-33, zweiter Teil). Keine Datenbank-Migration.

### Neu

- **Drei Bilder sind austauschbar:** Titelbild und unteres Bild der Startseite und das Kopfbild der Mails. Je Veranstaltung unter „Einstellungen“, als Standard für alle unter „Texte und Bilder“ (nur BetreiberInnen). Es gilt das Bild der Veranstaltung, sonst der Standard, sonst das mitgelieferte; „Bild entfernen“ geht eine Stufe zurück.
- **Mails** ohne eigenes Kopfbild zeigen einen Ausschnitt des Titelbilds. Mails zu Konten, Team und Newsletter nehmen den Standard.
- Die App schneidet das Bild auf Querformat zu und verkleinert es. Zu jedem Bild gehört eine Beschreibung für Screenreader.
- Die Vorschau geteilter Links zeigt das neue Titelbild.

### Geändert

- Der Menüpunkt „Texte“ heißt „Texte und Bilder“.
- Ist eine Datei zu groß für den Server, steht das jetzt in der Meldung statt „Sitzung abgelaufen“.

## [1.15.0] – 2026-12-28

Neues Aussehen aller Mails (AP-33). Keine Datenbank-Migration.

### Geändert

- **Alle Mails im neuen Aussehen:** oben „[Marke]“ und der Farbbalken, darunter das Gipfelbild, dann Überschrift, Text und ein kurzer blauer Fuß. Das gilt für die automatischen Mails, Mailings und Newsletter. Das Bild steckt in der Mail (rund 50 KB) und wird nicht aus dem Netz nachgeladen; die Vorschau im Team-Bereich zeigt es auch.
- **Das Wichtigste als eigener Block:** Wie lange ein Link, ein Code oder ein Platzangebot gilt und wann und wo die Veranstaltung ist, steht hervorgehoben auf hellem Orange.
- **Knopf** kompakt statt über die ganze Breite, auf dem Handy so breit wie der Text. Die Adresse für den Fall, dass er nicht geht, steht klein weiter unten.
- **Texte:** Die Bestätigung heißt „Du bist dabei“, freut sich auf die Person und bittet um Absage, wenn sie doch nicht kommt. Der Knopf zum neuen Passwort heißt „Passwort festlegen“.

### Behoben

- Ein eigenes Bild in einem Mailing machte die Mail in manchen Programmen auf dem Handy breiter als den Bildschirm.

## [1.14.0] – 2026-12-28

Seitenleiste im Team-Bereich (AP-31, zweiter Teil). Keine Datenbank-Migration.

### Neu

- **Seitenleiste:** Alle Seiten des Team-Bereichs stehen links untereinander. Der obere Kasten gehört zur gewählten Veranstaltung, sein blauer Kopf ist die Auswahl. Der untere Kasten „Alle Veranstaltungen“ enthält Status, Veranstaltungen, Team-Konten, Newsletter, Texte und Technik (nur BetreiberInnen).
- **Mehr Breite:** Der Team-Bereich nutzt bis zu 1440 px statt 1152 px.

### Geändert

- Übersicht, Mailings und Statistik stehen im Menü zuerst, danach Anmeldungen, Programm und Verwaltung.
- Der Bereich „System“ heißt „Alle Veranstaltungen“.
- In schmalen Fenstern (unter 1280 px) stehen Auswahl und Menü-Knopf über dem Titel; den Menü-Knopf gab es bisher nur auf dem Handy.

### Behoben

- Seite „Startseite“ in Safari: Nach einem Klick genau auf die Trennstelle im Titel ließ sich nichts mehr tippen.

### Entfernt

- Reiter mit Unterzeile, der Hinweis „Gilt für …“ und die Auswahl neben dem Seitentitel.

## [1.13.3] – 2026-12-28

Keine Datenbank-Migration.

### Geändert

- **Programm auf der Startseite:** Auch die Bänder der Workshops und offenen Stationen zeigen keine Zeit mehr. Dafür nennt jeder Balken einer Station im Zeitraster Beginn, Ende und Ort; bisher war der Beginn dort nicht zu erkennen. Ein Workshop-Block ohne Termine zeigt seine Zeit neben „Termine folgen“.

## [1.13.2] – 2026-12-28

Aufgeräumter Code (Paket 6 aus dem Code-Review, zweiter Teil): Was es an Mails, Login, Plätzen und Sicherung doppelt gab, steht nur noch einmal da. Am Aussehen und an den Abläufen ändert sich nichts. Keine Datenbank-Migration.

### Geändert

- **Mails mit Link** (Anmeldung bestätigen, Einmal-Link, Nachrück-Angebot, Passwort) entstehen je Art an einer Stelle, egal ob die Person, das Team oder das System sie auslöst.
- **Bremse für angeforderte Links:** eine gemeinsame Regel für „Deine Anmeldung“, „Passwort vergessen“, „Konto anlegen“ und den Newsletter; die Grenzen bleiben gleich.
- **Plätze vergeben und entfernen** in „Personen“ und „Workshops“ laufen über dieselbe Funktion.
- Große Funktionen (Exporte, Bescheinigung, Prüfung der Einstellungen) und die Datei für Veranstaltungen sind geteilt.
- Adressen im Team-Bereich enden ohne Filter nicht mehr auf „?“.

### Entfernt

- Prüfungen auf Tabellen und Spalten, die seit langem jede Installation hat. Jeder Seitenaufruf braucht dadurch einige Abfragen weniger.

## [1.13.1] – 2026-12-28

Keine Datenbank-Migration.

### Geändert

- **Programm auf der Startseite:** Das Band „Vorträge“ zeigt keine Zeit mehr, der Titel steht am linken Rand. Die Zeiten stehen weiter an jedem Vortrag. Workshops und offene Stationen behalten die Zeit im Band.

## [1.13.0] – 2026-12-28

Team-Bereich übersichtlicher, erster Teil (AP-31). Keine Datenbank-Migration.

### Neu

- **Einstellungen:** Die Kacheln haben einen Rahmen und eine Kopfzeile. „Bearbeiten“ öffnet ein Popup, auf dem Handy über den ganzen Bildschirm; die Seite dahinter bewegt sich nicht mehr. Auch das Icon wird dort hochgeladen und entfernt.
- **Programmpunkt bearbeiten:** Speichern, Abbrechen und Löschen bleiben beim Scrollen am unteren Rand stehen. Auf dem Handy steht Löschen am Ende des Formulars.
- **Ungespeicherte Änderungen:** Beim Programmpunkt und in den Einstellungen wird „Speichern“ orange, sobald etwas geändert ist, und daneben steht „Noch nicht gespeichert“. Beim Schließen fragt die Seite nach, bevor sie Änderungen verwirft.

### Geändert

- **Einstellungen, Fehler:** Passt eine Angabe nicht zu einer anderen Kachel, zum Beispiel ein neues Datum zu einem Stichtag, öffnet sich nur die bearbeitete Kachel und nennt die andere. Bisher klappten mehrere auf.
- Der Knopf der Kachel „Startseite“ heißt „Zur Seite“.

## [1.12.1] – 2026-12-28

Seiten und Exporte brauchen deutlich weniger Datenbankabfragen (Paket 6 aus dem Code-Review, erster Teil). Am Aussehen und an den Abläufen ändert sich nichts. Keine Datenbank-Migration.

### Geändert

- **Schnellere Seiten:** Einstellungen, Veranstaltung und Texte werden je Aufruf nur noch einmal gelesen. Im Testaufbau mit rund 250 Anmeldungen: Startseite 39 statt 242 Abfragen, Anmeldung 20 statt 116, Team-Übersicht 69 statt 144, Statistik 28 statt 89.
- **Exporte:** Die Zahl der Abfragen wächst nicht mehr mit den Anmeldungen. „Teilnehmende“ braucht 18 statt 453, „Essen“ 18 statt 238.
- Vor jeder Platzvergabe werden Kapazität und Fristen weiterhin frisch gelesen.

### Entfernt

- Drei nie benutzte Funktionen und eine Konstante, die doppelte Unterscheidung der Sitzungsarten, leere Überschriften und veraltete Kommentare im Code.

## [1.12.0] – 2026-12-28

Programm auf der Startseite visuell gegliedert. Keine Datenbank-Migration.

### Geändert

- **Programm in Kapiteln:** Farbige Bänder mit Zeit und Titel teilen den Abend: Blau für Vorträge, Orange für Workshops mit Anmeldung, Sand für offene Stationen. Die Kapitel entstehen aus dem vorhandenen Programm, einzutragen ist nichts. Pausen dazwischen gehören zum Kapitel, davor und danach stehen sie ohne Band.
- **Vortragsblock:** Fläche in hellem Sand über die volle Breite; Linie und Abstand trennen zwei Blöcke hintereinander. Die Zeit des Blocks steht nicht mehr da, nur die der Vorträge.
- **Workshop-Felder im Zeitraster** nennen jetzt die Startzeit, daneben den Stand („4 frei“, „voll, Warteliste“, „Dein Platz“).
- **Weniger Wiederholung:** Die Spalte „Vortrag“ entfällt. Haben alle Vorträge eines Kapitels denselben Ort, steht er einmal im Band.
- **Vorschau beim Bearbeiten** eines Workshops zeigt über dem Zeitraster wieder die Uhrzeiten.
- **Reihenfolge bei gleichem Beginn:** zuerst, was früher endet, dann nach Titel; ebenso im Tagesplan des Team-Bereichs.

## [1.11.1] – 2026-12-28

Nur Dokumentation: Ergebnisse der Prüfung von 1.11.0 auf Staging und Produktion im Prüfprotokoll. Kein Release nötig.

## [1.11.0] – 2026-12-28

Letzte Fehler aus dem Code-Review (Paket 5b, zweiter Teil). **Mit Datenbank-Migration** (Schema 30); sie läuft beim ersten Aufruf nach der Auslieferung von selbst.

### Neu

- **Newsletter zieht mit:** Ändert jemand die Adresse im Konto und bestätigt sie, geht auch der Newsletter dorthin. Steht die neue Adresse schon im Newsletter, werden beide Einträge zusammengeführt. Ändert das Team die Adresse, fragt eine Mail an der neuen Adresse nach; bis zum Klick bleibt der Newsletter bei der alten. „Mein Konto“ weist darauf hin.
- **Wartungsseite während einer Auslieferung:** Für die rund 20 Sekunden zeigen alle Seiten „Wartung“, auch der Team-Bereich. Bricht die Auslieferung ab, endet das nach fünf Minuten von selbst. Vollständig wirkt es ab der nächsten Auslieferung nach dieser.

### Behoben

- **Mailings, Zahlen:** Gesendete und gescheiterte Mails stehen dauerhaft am Mailing. Bisher hieß es nach 30 Tagen immer „vollständig gesendet“. Bei älteren Mailings steht „Zahlen nicht mehr vorhanden“.
- **Mailings, Empfänger:** Wer vor dem Versand storniert oder sich abmeldet, steht nicht mehr in der Empfängerliste. Ändert sich eine Adresse vor dem Versand, geht die Mail an die neue.
- **Sicherung wiederherstellen:** Ein Mailing, das beim Sichern noch im Versand war, gilt danach als abgebrochen statt als vollständig gesendet. Ein geplantes, dessen Zeitpunkt schon vorbei ist, wird wieder Entwurf und geht nicht ein zweites Mal raus. Die Rückfrage vor dem Wiederherstellen sagt, dass wartende Mails nicht mehr rausgehen.
- **Datenschutz-Job:** Er wäre 14 Monate nach der Veranstaltung abgebrochen, sobald mehrere Personen dasselbe Mailing bekommen hatten. Scheitert eine Person, werden die übrigen trotzdem geleert, und der Status nennt die Nummer.
- **Status:** Ein gerade laufender Job erscheint nicht mehr kurz als „abgebrochen“ (Fehler aus 1.10.4).

## [1.10.6] – 2026-12-28

Nur Dokumentation: neues Erscheinungsbild vom Admin abgenommen, AP-29 abgeschlossen. Kein Release nötig.

## [1.10.5] – 2026-12-28

Nur Dokumentation: Ergebnisse der Prüfung von 1.10.4 auf Staging und Produktion im Prüfprotokoll. Kein Release nötig.

## [1.10.4] – 2026-12-28

Kleinere Fehler aus dem Code-Review (Paket 5b, erster Teil). Keine Datenbank-Migration.

### Behoben

- **Falsche Meldungen:** Scheiterte im Team-Bereich eine Aktion, stand an acht Stellen trotzdem der Erfolgstext da, nur in Rot. Jetzt steht dort der Grund, zum Beispiel beim Passwort-Link an ein noch nicht bestätigtes Konto. „Geplant für …“ und „Angebot abgelehnt“ erscheinen nur noch, wenn es stimmt.
- **Mailing:** Hat gerade jemand anderes den Entwurf verschickt oder gelöscht, kommt beim Speichern eine Meldung statt einer Fehlerseite.
- **Einstellungen:** Eine ungültige Uhrzeit löst keine zweite, falsche Meldung am Feld daneben aus.
- **Konto löschen:** Das Team kann ein Konto auch nach dem Storno-Stichtag samt Anmeldung löschen.
- **Workshop-Limit:** Ein offenes Platzangebot zählt mit. Die Meldung sagt, dass man es ablehnen kann.
- **Workshop-Formular:** Häkchen „entfernen“ an Terminen bleiben nach einem Eingabefehler gesetzt.
- **Veranstaltungen:** Scheitert das Löschen, bleibt die gewählte Veranstaltung gewählt.
- **Statistik:** Die Warteliste je Termin beachtet den Filter nach Berufsgruppe.
- **Sicherung:** Alle Tabellen haben denselben Stand, auch wenn sich währenddessen jemand anmeldet.

### Geändert

- **Neue Adresse im Konto** gilt für alle Anmeldungen des Kontos, auch bei früheren Veranstaltungen.
- **Dozierende löschen** kann nur, wer alle Veranstaltungen bearbeiten darf, in deren Programm die Person steht. Ändern dürfen weiter alle.
- **Wiederherstellen einer Sicherung:** Bricht es ab, macht der nächste Seitenaufruf es fertig; bisher waren danach alle Konten weg, und niemand konnte sich mehr einloggen. Lässt sich die Sicherung nicht einspielen, kommt der Stand davor zurück.
- **Staging und Produktion** warten nicht mehr aufeinander, wenn beide auf demselben Datenbankserver liegen.

## [1.10.3] – 2026-12-27

Nur Dokumentation: Ergebnisse der Prüfung von 1.10.2 auf Staging und Produktion im Prüfprotokoll. Kein Release nötig.

## [1.10.2] – 2026-12-26

Korrekturen am Programm, die erst mit den echten Texten auf Produktion aufgefallen sind. Keine Datenbank-Migration.

### Behoben

- **Beschreibungen mit „&“:** Eine einzelne Zeile ohne Absatz zeigte „&amp;amp;“ statt „&“. Schon so gespeicherte Texte einmal im Editor korrigieren („amp;“ löschen) und das Programm veröffentlichen.
- **Programm auf dem Handy:** Notizen an Workshops brechen um, statt mit „…“ abzuschneiden; bei offenen Stationen steht „offen, ohne Anmeldung“ unter dem Titel, der dadurch genug Platz hat.
- **Pfeil hinter langen Titeln** steht nicht mehr allein in einer eigenen Zeile.

## [1.10.1] – 2026-12-26

Zwei Korrekturen am neuen Erscheinungsbild. Keine Datenbank-Migration.

### Geändert

- **Große Bildschirme:** Farbbalken, Titelfläche, Bild und Kacheln der Startseite sind höchstens 1440 px breit und stehen mittig; der Text der ersten Kachel steht in einer Linie mit den Texten darüber.

### Behoben

- **Linkvorschau:** Auf manchen Servern fehlten im gezeichneten Bild die Umlaute („Allg▯uer“).

## [1.10.0] – 2026-12-26

Neues Erscheinungsbild für Website, Team-Bereich, Mails und PDFs (AP-29, E-102). Funktionen und Daten bleiben gleich, mit den unten genannten Ausnahmen. Keine Datenbank-Migration.

### Neu

- **Startseite** mit Gipfelbild, Datumskasten, Aufkleber und einem Foto der Notaufnahme; das Programm als Liste mit Linien, Notizen des Teams als Zettel.
- **Teilnahmebescheinigung** mit Zettel, Klebeband, Stempel und dem Programm des Abends.
- **Linkvorschau je Veranstaltung:** Ohne eigenes Icon zeichnet die App ein Bild mit Titel und Datum, das sich mit ihnen ändert.
- **Symbole** aus Material Symbols (Sharp), auch in der Werkzeugleiste des Editors.
- **Komponentenblatt:** Abschnitt mit den Bausteinen der öffentlichen Seiten.

### Geändert

- **Farben und Schriften:** Blau, Orange und Sand statt Nachtblau und Lila; Cairo und Lora statt Anton, Antonio, Tajawal und IBM Plex Mono. Rot steht nur noch für Fehler und Löschen.
- **Name statt Logo:** Kopfleiste, Mails und PDFs nennen die Veranstaltung als Text; Mails haben keinen Bildanhang mehr.
- **Newsletter [Marke]:** kein eigenes Häkchen mehr. Wer Klinik oder Präklinik anhakt, bestellt ihn – unter Newsletter, Mein Konto und bei der Anmeldung. Bestehende Abos bleiben.
- **Einloggen:** Formular links, Passkey und „Noch kein Konto?“ rechts daneben (auf dem Handy darunter).
- **Lizenz:** Ausdrücklich nur der Code steht unter der AGPL; Name, Bilder und Erscheinungsbild sind ausgenommen (README, `server/public/assets/bilder/LIZENZ.txt`).

### Entfernt

- Vorauswahl der Newsletter-Interessen nach Berufsgruppe samt Einstellung.
- Link „Schon angemeldet? Anmeldung ändern“ auf der Startseite; das Symbol rechts oben führt dorthin.
- Alte Schriften, Logos und Symbole, `tools/schriften/`.

### Behoben

- Die Linkvorschau nennt das Bildformat, das sie wirklich ausliefert.
- Einloggen: Browser ohne Passkeys zeigen den Knopf „Mit Passkey einloggen“ nicht mehr; bisher stand er da und tat nichts.

## [1.9.2] – 2026-12-26

Nur Doku, keine Änderung an der Anwendung: Bericht zum Code-Review vom 25.12.2026.

### Doku

- **Review-Bericht:** `docs/review-2026-12-25.md` mit dem Stand je Fund und einer Liste der offenen Punkte und Entscheidungen, Einzelheiten in `docs/review-2026-12-25-details.md`. Alle Sicherheitslücken daraus sind behoben.
- **Prüfprotokoll:** Status auf Produktion mit 1.9.0 vom Admin bestätigt (T-440).

## [1.9.1] – 2026-12-26

Nur Doku, keine Änderung an der Anwendung: 1.9.0 auf Staging und Produktion geprüft.

### Doku

- **Prüfprotokoll:** 1.9.0 auf Staging (T-439) und Produktion (T-440) bestanden.
- **Konzept:** Während einer Auslieferung liegen rund 20 Sekunden alte und neue Dateien nebeneinander; Wartungsseite dafür als Vorschlag für 30g notiert.

## [1.9.0] – 2026-12-26

Mailversand, Kontoregeln und Bescheinigungen (AP-30, Teil 5a). Mails überstehen eine Störung des Mailservers, sehr lange Namen passen auf die Bescheinigung, Fotos vom Handy liegen richtig herum. Datenbank-Migration 29 (läuft von selbst).

### Neu

- **Fehlgeschlagene Mails erneut senden:** Unter System → Status schickt „Erneut senden“ (mit Nachfrage) alle Mails noch einmal, die sich nicht zustellen ließen. Mails, die vielleicht schon angekommen sind, und Reste abgebrochener Mailings bleiben liegen.
- **Verworfene Formulare zählen:** Status zeigt in der Zeile „Formulare“, wie viele Absendungen der Spamschutz in den letzten sieben Tagen still verworfen hat, je Formular und Grund. Gespeichert werden nur Zahlen je Tag, 90 Tage lang.
- **Mail bei neuer BetreiberIn:** Kommt ein BetreiberIn-Konto dazu, erfahren es alle anderen BetreiberInnen per Mail.

### Geändert

- **Mailserver gestört:** Solange der Server nicht erreichbar ist oder die Anmeldung am Postfach ablehnt, warten die Mails, ohne Versuche zu verbrauchen. Das andere Postfach sendet weiter. Status zeigt die Störung sofort gelb und nach einer Stunde rot, mit Beginn und Zahl der wartenden Mails. Gibt es eine Adresse nicht, entfallen die weiteren Versuche.
- **Neue Adresse im Konto:** nur noch unter „Mein Konto“ und mit dem Passwort; die bisherige Adresse bekommt einen Hinweis. Ohne Konto geht es wie bisher über „Meine Anmeldung“.
- **Team-Konto anlegen** verlangt den eigenen Code (zweiter Faktor), wie schon Rolle ändern und Sperren.
- **Namen** mit Links oder „@“ werden abgelehnt, mit Meldung am Feld.
- **Mails je Anmeldung:** Höchstens 20 in der Stunde, wenn die Person sie selbst auslöst. Änderungen werden weiter gespeichert; das Team ist nicht begrenzt.
- **Bescheinigung:** Lange Namen laufen über zwei oder drei Zeilen, ein volles Programm wird kleiner gesetzt. Der Stempel liegt nicht mehr auf Text oder Unterschrift, Umlaute stoßen nicht mehr an die Zeile darüber.
- **Platzangebote** enden spätestens zum Beginn des Termins; danach vergibt das Team mit „Platz geben“.
- **Mail zu einem Platz vom Team** sagt, dass das Team ihn gegeben hat, statt „du hast den Platz angenommen“.
- **Bilder in Mailings:** Beim Speichern bleiben nur Bilder, die man selbst sehen darf. Wer mehrere Veranstaltungen betreut, sieht die Bilder aus allen, egal welche gerade gewählt ist.
- **Reihenfolge der Jobs:** Der Mailversand läuft vor Aufräumen, Datenschutz und Sicherung.

### Behoben

- **Doppelt abgeschickte Anmeldung mit Konto:** Der Klick führt zur Anmeldung statt zu „Schau in dein Postfach“. Greift eine Bremse des Spamschutzes, steht das jetzt da.
- **„Mail nicht zugestellt“** verschwindet, sobald eine spätere Mail an die Adresse ankommt.
- **Abgebrochener Job:** Beendet der Server einen Job mitten im Lauf, hält das den Mailversand nicht mehr auf; Status nennt den Job.
- **Bescheinigungen freischalten:** Geben zwei Personen gleichzeitig frei, kommt trotzdem nur eine Mail.
- **Hochkant-Fotos** vom Handy liegen nicht mehr auf der Seite. Schon hochgeladene bitte neu hochladen.
- **Absendername** mit Komma, Doppelpunkt oder Klammern stört den Versand nicht mehr.
- **Gleichzeitige Anfragen** führen beim Zählen von Fehlversuchen nicht mehr zu einer Fehlerseite.

## [1.8.12] – 2026-12-26

Nur Doku, keine Änderung an der Anwendung: 1.8.11 auf Staging und Produktion geprüft, Mail-DNS vollständig.

### Doku

- **Prüfprotokoll:** 1.8.11 auf Staging (T-432) und Produktion (T-433) bestanden; Rückmeldungen des Admins zu T-416, T-417 und T-422; SPF-Eintrag gesetzt, Mail von Produktion mit SPF, DKIM und DMARC „pass“ (T-165).
- **Test mit mail-tester.com berichtigt:** Eine Testanmeldung mit dieser Adresse geht nicht, die Domain steht auf der Sperrliste für Wegwerfadressen. Der Weg führt über Newsletter → „Einladen“ (T-434; Checkliste und E-76 im Konzept, Hinweis in `betrieb.md`).

## [1.8.11] – 2026-12-26

Vorbereitung auf das neue Design (AP-30, Teil 4): Aussehen und Namen richten sich nach der Aufgabe, nicht nach der Farbe. Sichtbar ändern sich nur sechs Hinweistexte. Keine Datenbank-Migration.

### Neu

- **Bausteine:** `kasten_titel()` für Überschriften in Kästen, `balken_html()` für waagrechte Balken, `programm_kuerzel_html()` für die Kürzel im Programm. Alle stehen im Komponentenblatt.
- **Tests für die Gestaltung:** `konventionen.php` meldet feste Farben, Rundungen, Schatten, Ebenen, Strichstärken und Dauern außerhalb der zentralen Werte, andere Umbruchpunkte als 760 und 1000 px, ungenutzte Werte und zu wenig Kontrast (unter 4,5). Was noch nicht zentral ist, hat eine Höchstzahl.
- **Schnellere Prüfungen:** `lauf.php` baut die Testdatenbank nur einmal auf und spielt sie dann zurück. Der Browser-Durchlauf kann je Browser einen eigenen Prozess mit eigener Datenbank nutzen (`WS_TEST_DB_NAMES`); `einrichten.sh` legt die Datenbanken an.

### Geändert

- **Texte ohne Farbwort:** Hinweise zum Programm, zu den Personen, zum Ziehen im Tagesplan, zum Titel der Startseite und zum Icon nennen keine Farben mehr. Der Knopf „Lila“ im Editor des Titels heißt „Betonen“.
- **`site.css`:** Regeln nennen Aufgaben (`--haupt`, `--fehler`, `--workshop` …), die Farben der Marke stehen nur noch in `:root`. Rundungen, Linien, Schatten, Ebenen und Dauern sind ebenfalls zentral.
- **Namen nach Aufgabe:** Knopf `haupt` (vorher `gruen`), Dialog `gefahr`, `bestaetigen`, `info` (vorher `rot`, `gruen`, `lila`), Programm-Kürzel nach dem Typ (`workshop`, `fall`, `vortrag`, `station`).
- **Mails:** Farben nach Aufgabe über `farbe_mail()`, Schrift und Rundungen als Konstanten, der Stil von Knopf und Links in `mail_stil()`, auch für Mailings und Newsletter.

### Entfernt

- Die Klassen `klein-titel` und `klein-zwischen` (jetzt `kasten-titel`), ungenutzte Werte in `site.css` und das Feld `farbe` in `PROGRAMM_TYPEN`.

## [1.8.10] – 2026-12-25

Veranstaltungstag und Bescheinigungen (AP-30, Teil 3): Mails kommen in der richtigen Reihenfolge und nur einmal an, Bescheinigungen bleiben ohne Konto erreichbar, verlegte Workshops werden gemeldet. Keine Datenbank-Migration.

### Neu

- **Neue Uhrzeit eines gebuchten Workshops (E-99):** „Jetzt veröffentlichen“ zeigt vorher, welche Termine sich ändern, wie viele Personen gebucht haben und bei wem sich dadurch Workshops überschneiden. Eine Mail mit alter und neuer Uhrzeit an die Betroffenen ist vorausgewählt und lässt sich abwählen.
- **Bescheinigung ohne Konto nach dem Abschluss:** „Link per Mail“ schickt auch dann einen Link zur Teilnahmebescheinigung, wenn die Veranstaltung abgeschlossen oder schon die nächste angelegt ist. Das Team kann den Einmal-Link in der Schublade auch bei einer abgeschlossenen Veranstaltung senden.
- **PDF-Schrift mit 110 weiteren Buchstaben** (ğ, ş, ć, č, ř, ő, İ …), erzeugt mit `tools/schriften/tajawal_erweitern.py`. Fehlt ein Zeichen trotzdem, steht der Grundbuchstabe da.
- **Tests:** eigener Bereich für den Veranstaltungstag in `lauf.php` und über HTTP, mit Schein-Mailserver; der Browser-Durchlauf verlegt einen gebuchten Workshop, entfernt einen Platz, speichert eine Person in zwei Fenstern und klickt doppelt auf „Senden“.

### Behoben

- **Mails zu Bescheinigungen** hielten Login-Codes, Einmal-Links und Bestätigungen auf. Diese gehen jetzt immer vor.
- **Langsamer Mailserver:** Antwortete er erst nach der Übertragung zu spät, ging dieselbe Mail bis zu fünfmal raus. Die App wartet jetzt länger auf die Antwort und schickt eine schon übertragene Mail nicht noch einmal.
- **Doppelklick auf „Senden“** verschickte ein Mailing zweimal.
- **Warteliste:** Wer beim Bestätigen auf der Warteliste landete, bekam eine Mail mit dem Betreff „ist bestätigt“. Betreff, Überschrift und Meldung nennen jetzt die Warteliste.
- **Listen:** Namen mit Umlaut oder Akzent standen am Ende, in PDFs fehlten einzelne Buchstaben (z. B. in Doğan, Kovačević).
- **„Essen zu bestellen“** in Übersicht und Statistik zählte die Warteliste mit; die Zahl passt jetzt zur Essensliste.
- **Personen:** Speichern überschrieb Änderungen, die die Person gerade selbst gemacht hatte. Jetzt kommt ein Hinweis mit dem neuen Stand. Bei einem Fehler wird nichts gespeichert, vorher blieben Teile stehen.
- **Meldungen bei offener Schublade** (Personen, Programm, Dozierende) standen dahinter und waren auf dem Handy nicht zu sehen. Sie stehen jetzt oben in der Schublade.
- **Workshop-Termine mit Buchungen** ließen sich durch Leeren der Zeile oder Ändern der Art löschen.
- **Anmeldung:** Wer nach einem Eingabefehler innerhalb von vier Sekunden wieder absendete, wurde still verworfen.
- **Sicherung:** Bei vollem Speicher galt eine unvollständige Datei als erfolgreiche Sicherung. Jede Sicherung wird jetzt vor dem Ablegen geprüft; schlägt sie fehl, meldet die App das, und Löschen oder Wiederherstellen unterbleibt.

### Geändert

- **Bescheinigungs-Mails** und Mails zu neuen Uhrzeiten fallen unter das Tageslimit wie Mailings: Ein Teil kommt gegebenenfalls erst am nächsten Tag. Herunterladen geht sofort nach dem Freischalten.
- **Liste eines Workshop-Termins** (Team-Bereich und Export): feste Plätze stehen vor offenen Angeboten.
- **„Entfernen“** bei einem festen Platz oder Angebot fragt nach, mit „ohne Mail“ zur Wahl.
- **Startseite:** weniger Datenbankabfragen, weil die aktuelle Veranstaltung je Seitenaufruf nur einmal gelesen wird.

## [1.8.9] – 2026-12-25

Anmeldung und Konten (AP-30, Teil 2): Die Warteliste geht vor, unbestätigte Anmeldungen gehen nicht mehr verloren, klare Regeln für Adressänderungen und Konten. **Enthält eine Datenbank-Migration (Schritt 28).**

### Neu

- **Unbestätigte Anmeldungen (Personen):** Die Schublade zeigt, bis wann die Bestätigung aussteht, mit „Bestätigungsmail erneut“ und „Von Hand bestätigen“. Von Hand bestätigt gelten die Häkchen für Konto und Newsletter nicht; sie brauchen den Klick in der Mail.
- **Tests:** eigener Bereich für Anmeldung und Konten in `lauf.php` und über HTTP; der Browser-Durchlauf bestätigt eine Anmeldung von Hand und prüft die Mails.

### Behoben

- **Adresse einer unbestätigten Anmeldung berichtigt:** Die Person bekam eine Übersicht „Platz bestätigt“, aber keinen Bestätigungslink, und verlor ihren Platz nach der Frist. Jetzt geht ein neuer Link an die richtige Adresse, der bisherige gilt nicht mehr.
- **Warteliste:** Neue Anmeldungen konnten Wartende überholen, wenn ein Platz frei war, vor allem nach der Nachrück-Grenze. Wer wartet, geht jetzt vor: beim Symposium, bei Workshops und bei „Person anlegen“. Startseite, Programm und Anmeldung nennen nur Plätze, die niemandem auf der Warteliste zustehen.
- **„Platz geben“ bei unbestätigten Anmeldungen** meldete „die Person bekommt eine Mail“, obwohl keine ging. Die Übersicht nennt solche Plätze jetzt „reserviert, noch nicht bestätigt“.

### Geändert

- **Neue E-Mail-Adresse:** Mit der Bestätigung enden die bisherigen Sitzungen und offenen Links. Wer den Link öffnet, bleibt in diesem Browser angemeldet. Gibt es zur Adresse schon ein Konto, bleibt die alte Adresse.
- **„Konto anlegen“** bei „Meine Anmeldung“: Gibt es zur Adresse schon ein Konto, kommt der Link für ein neues Passwort per Mail.
- **Verknüpfen beim Einloggen:** Eine Anmeldung mit der Adresse des Kontos wird beim nächsten Login übernommen; das Profil im Konto bleibt.
- **Admins mit ausgewählten Veranstaltungen** ändern die Adresse eines Teilnehmenden-Kontos, sperren oder löschen es nur, wenn sie alle Veranstaltungen dieses Kontos bearbeiten dürfen. Sonst macht das eine BetreiberIn; die Schublade sagt es.
- **Login-Sperre** zählt je Konto; Schreibweisen der Adresse und Adressen desselben IPv6-Anschlusses zählen zusammen.
- **Migration 28:** E-Mail-Adressen von Konten, Anmeldungen und Newsletter werden genau verglichen.

## [1.8.8] – 2026-12-25

Bestellungen über die Seite „Newsletter“ kommen wieder an (AP-30, Teil 1).

### Behoben

- **Newsletter-Seite:** Dem Formular fehlten die Angaben für die Sicherheitsprüfung im Browser. Seit 1.0.0 verwarf der Spamschutz deshalb jede Bestellung über `/newsletter`, die Seite meldete trotzdem „Schau in dein Postfach“. Nicht betroffen waren die Newsletter-Häkchen bei der Anmeldung, „Mein Konto“ und Einladungen durch das Team. Die verworfenen Bestellungen wurden nicht gespeichert und lassen sich nicht nachholen.

### Neu

- **Bausteine `spam_form_attr()` und `spam_absenden()`** in `spamschutz_lib.php`: Anmeldung, Konto und Newsletter bekommen die Sicherheitsprüfung aus einer Stelle.
- **Tests:** Ein Formular mit Spamschutz, dem ein Teil fehlt, fällt in `lauf.php` auf. Der Browser-Durchlauf bestellt den Newsletter und legt ein Konto an wie eine Person und wartet auf die Mail.

## [1.8.7] – 2026-12-23

Vorbereitung auf das neue Design (AP-27, Teil 4, Abschluss): Ein Test hält die Bausteine zentral. Keine sichtbare Änderung.

### Neu

- **Test in `konventionen.php`:** meldet Knöpfe, Kästen, Tabellen, Chips, Kacheln und `style="…"`, die eine Seite direkt schreibt statt über `formular_lib.php`; Ausnahmen stehen mit Grund in der Liste.
- `chip()` nimmt einen Titel, der beim Zeigen erscheint.

### Geändert

- Die letzten direkt geschriebenen Chips und die Kacheln der Newsletter-Seite kommen aus `chip()` und `kachel()`.

## [1.8.6] – 2026-12-23

Vorbereitung auf das neue Design (AP-27, Teil 3): Knöpfe, Kästen, Filter und Tabellen des Team-Bereichs kommen aus gemeinsamen Bausteinen. Keine sichtbare Änderung, nur das Komponentenblatt zeigt die neuen Aufrufe.

### Neu

- **Bausteine `tabelle_auf()`, `tabelle_zu()` und `filter_knopf()`** in `formular_lib.php`; die Art einer Tabelle (`''`, `'karten'`, `'immer'`) steht als Wort, eine unbekannte ist ein Fehler.
- **Bildvergleich:** vergleicht auch die Bedienelemente mit ihren Attributen, nicht nur das Aussehen.

### Geändert

- Alle Team-Seiten und das Komponentenblatt nutzen die Bausteine statt eigener Klassen.

### Entfernt

- Die alte Schreibweise `'knopf zweit klein'` für `aktion_knopf()` und `bestaetigung_html()`; es gilt nur noch die Art (`'zweit klein'`).

## [1.8.5] – 2026-12-23

Vorbereitung auf das neue Design (AP-27, Teil 2): Knöpfe und Kästen der öffentlichen Seiten, der Anmeldung und des Kontos kommen aus gemeinsamen Bausteinen. Sichtbar neu ist nur die wieder vorhandene Kopfzeile in der Vorschau eines Mailings; das Komponentenblatt zeigt die neuen Aufrufe.

### Neu

- **Bausteine `knopf()`, `knopf_link()`, `kasten_auf()` und `kasten_zu()`** in `formular_lib.php`; eine unbekannte Art ist ein Fehler statt eines falsch aussehenden Knopfs.
- **Bildvergleich:** prüft zusätzlich eingelöste Einmal-Links, das Nachrück-Angebot und den zweiten Login-Schritt; `WS_BILDER=1` legt alle Fotos ab.

### Geändert

- `aktion_knopf()` und `bestaetigung_html()` nehmen die Art des Knopfs (`'zweit klein'`) statt CSS-Klassen; die alte Schreibweise gilt, bis der Team-Bereich umgestellt ist.

### Behoben

- **Vorschau eines Mailings:** Die Zeile mit Von, An und Betreff steht wieder über der Mail (O-59). Sie fehlte seit einer Farbänderung am 2026-11-01.
- **Mailings:** Wer die Empfänger-Auswahl schnell umstellte, sah manchmal Zahl und Liste einer früheren Auswahl. Der Versand war nicht betroffen, die Empfänger ermittelt der Server.
- **Browser-Durchlauf:** Die Prüfung der Startseiten-Vorschau liest den Titel direkt aus dem iframe; in Firefox schlug sie gelegentlich fehl, obwohl der Titel stimmte.

## [1.8.4] – 2026-12-23

Vorbereitung auf das neue Design (AP-27, Teil 1): Farben, Name und Logo der Marke stehen an einer Stelle. Keine sichtbare Änderung.

### Neu

- **`server/lib/gestaltung_lib.php`:** Name, Unterzeile und Logos der Marke sowie alle Farben für Mails, PDF, Excel und die Browserleiste (O-58).
- **`tools/browser/bildvergleich.js`** vergleicht alle Seiten, Mails, PDFs und Excel-Listen mit einem früheren Stand und meldet jede Abweichung.
- **Tests:** Farben in `gestaltung_lib.php` und `site.css` müssen übereinstimmen; feste Farben und der Name der Marke außerhalb von `gestaltung_lib.php` werden gemeldet.

### Geändert

- Seitenkopf, Fuß, Linkvorschau, Mails, Mailings, Exporte, Teilnahmebescheinigung und Hilfetexte nehmen Farben, Name und Logo aus dieser Datei.

## [1.8.3] – 2026-12-23

Altes Design archiviert (AP-26), keine Änderung an der Anwendung.

### Neu

- **Archiv „Plakat“** in `docs/designsystem/alt-plakat/`: Komponentenblatt zum Öffnen ohne Server, Fotos der wichtigsten Seiten auf Handy und Desktop, Beispiel-Mail und Teilnahmebescheinigung, Originaldateien und Anleitung zum Zurückholen. Übersicht in `docs/designsystem/README.md`.
- **`tools/browser/design_archiv.js`** erzeugt ein solches Archiv aus dem Beispieldatensatz.

## [1.8.2] – 2026-12-23

Nur Doku, keine Änderung an der Anwendung (E-95).

### Doku

- **Konzept:** neues Designsystem geplant (E-95) mit vier Arbeitspaketen: altes Design archivieren (AP-26), Seiten ohne sichtbare Änderung auf zentrale Bausteine umstellen (AP-27), neues Design entwerfen (AP-28), umstellen (AP-29). Offene Punkte O-55 bis O-58. Das neue Design gilt für die ganze Marke und soll zum Symposium fertig sein (E-96).
- **Branding-Repo:** neuer Name Branding-Repo in `CLAUDE.md` und Konzept.

## [1.8.1] – 2026-12-22

Nur Prüfung und Doku, keine Änderung an der Anwendung (E-94).

### Behoben

- **Browser-Durchlauf:** Nach dem Speichern ungültiger Zeiten in den Einstellungen wartet das Skript jetzt sicher auf die neue Seite; vorher konnte die Prüfung unter Last fälschlich rot werden (WebKit).

### Doku

- **Prüfprotokoll:** Ergebnisse zum Vortragsblock nachgetragen (T-392 Browser, T-393 Staging und Produktion).

## [1.8.0] – 2026-12-22

Vortragsblock im Programm (E-94).

### Neu

- **Vortragsblock:** neuer Typ im Programm, eine Überschrift (mit optionalem Untertitel) über mehrere Vorträge und Fallbesprechungen. Auf der Startseite stehen sie im Kasten untereinander, je mit Uhrzeit, Kürzel, Titel, Untertitel, Dozierenden, Ort und „Infos“ – statt im Zeitraster des Workshop-Blocks.
- **Zeit automatisch:** vom Beginn des ersten bis zum Ende des letzten Vortrags; keine eigenen Zeitfelder.
- **Pflege:** Vorträge im Plan auf den Block ziehen oder beim Vortrag „Gehört zu Block“ wählen; der Block ist im Plan lila umrandet. Beim Ziehen im Block und beim Verschieben des Blocks rücken die folgenden Punkte nach. Ein vorhandener Workshop-Block lässt sich über den Typ umstellen, zugeordnete Vorträge bleiben (Workshops und Stationen werden gelöst).
- Hinweis im Plan, wenn ein Vortrag oder eine Pause in der Zeit eines Vortragsblocks liegt, aber nicht dazugehört.

### Geändert

- Feld „Gehört zu Workshop-Block“ heißt „Gehört zu Block“ und nennt je Block die Art.
- **Bescheinigung:** Vorträge in einem Vortragsblock zählen zum Plenum (Vorträge in einem Workshop-Block wie bisher nicht).

### Technik

- Migration 27: Typ `vblock` in `programmpunkt`.

### Doku

- Konzept E-94; Prüfprotokoll T-391 bis T-393 (T-393 nach Merge); Betrieb Abschnitt 11; README; Komponentenblatt.

## [1.7.2] – 2026-12-17

Programm auf der Startseite eingerahmt (E-93).

### Geändert

- **Programm im Kasten:** Zeile, Überschrift und Programmliste der Startseite stehen im Akzent-Kasten (Fläche etwas heller, Rahmen, lila Kante oben), damit sich das Programm vom Hintergrund abhebt. Die Trennlinien zwischen den Punkten sind im Kasten heller; Workshop-Raster und Workshop-Zeilen stehen auf dem dunklen Grund, auf dem Handy ist der Kastenrand schmaler. Die Programm-Vorschau im Team-Bereich zeigt es genauso. Keine neue Klasse: vorhandenes `.kasten.akzent-kasten`.

### Doku

- Konzept E-93; Prüfprotokoll T-388 bis T-390 (T-390 nach Merge); Komponentenblatt (Akzent-Kasten rahmt das Programm).

## [1.7.1] – 2026-12-10

Prüfung von 1.7.0 auf Staging und Produktion; Hilfetext am Feld „Ort“.

### Geändert

- Hilfetext am Feld „Ort“ nennt die Adressfelder beim Namen statt „darunter“ (auf breitem Bildschirm stehen sie daneben).

### Doku

- Prüfprotokoll T-387 (Staging und Produktion bestanden). Konzept: Änderungsprotokoll.

## [1.7.0] – 2026-12-10

Adresse des Orts getrennt vom angezeigten Ort (E-92).

### Neu

- **Adresse je Veranstaltung:** Straße und Hausnummer, PLZ (fünf Ziffern) und Stadt in den Grunddaten – nur zusammen oder alle leer. „Ort“ bleibt der kurze Text für Startseite, Mails und Bescheinigung.
- **Route planen:** Unter dem Ort in den Eckdaten der Startseite ein Link, der die Adresse in Google Maps öffnet (auf dem Handy die Karten-App), nur mit vollständiger Adresse.
- **Mails:** Die Anmeldungsübersicht nennt unter „Datum“ die Adresse.

### Geändert

- Google bekommt den Ort als Namen und die Adresse gegliedert (`PostalAddress`, Land DE); ohne Adresse wie bisher den Ort-Text.
- Der Hinweis „Ohne Ort …“ unter Technik erscheint nur noch, wenn Ort und Adresse fehlen. Hilfetext am Feld „Ort“: kurz halten.
- Beispieldaten mit erfundener Adresse.

### Doku

- Konzept E-92; Prüfprotokoll T-385 bis T-387; betrieb.md, README.

## [1.6.1] – 2026-12-10

Nur Doku: Prüfung von 1.6.0 auf Staging und Produktion.

### Doku

- Prüfprotokoll T-384 (E-91 auf Staging: strukturierte Daten, Teilnahmebeitrag, Hinweis bei fehlendem Ort) auf Staging und Produktion bestanden.

## [1.6.0] – 2026-12-04

Strukturierte Daten für Google vervollständigt (E-91), nach einer Meldung der Google Search Console.

### Neu

- **Teilnahmebeitrag (Euro)** in den Einstellungen der Veranstaltung (Grunddaten): leer = keine Angabe, 0 = kostenlos, z. B. 12,50. Wird Suchmaschinen als Preis in EUR gemeldet und in der Übersicht der Einstellungen gezeigt. Neuer Einstellungs-Typ `betrag`.
- **Vortragende:** Die Startseite meldet Suchmaschinen die Namen der Dozierenden im veröffentlichten Programm (je Name einmal).
- **Hinweis bei fehlendem Ort:** System → Technik, Kasten „Suchmaschinen“, nennt jede öffentliche Veranstaltung ohne Ort (Google zeigt sie sonst nicht als Veranstaltung an) und verlinkt ihre Einstellungen.

### Geändert

- Hilfetext am Feld „Ort“: am besten mit Adresse; ohne Ort keine Anzeige als Veranstaltung bei Google.

### Doku

- Konzept E-91; Prüfprotokoll T-382 bis T-384; betrieb.md (Einstellungen, Linkvorschau und Suchmaschinen-Angaben).

## [1.5.4] – 2026-12-03

Nur Doku: Suchmaschinen, Google Search Console und Bing Webmaster Tools erledigt.

### Doku

- Konzept: Checkliste Anmeldestart, Punkt Suchmaschinen abgehakt. Prüfprotokoll AP-21 „Noch zu prüfen“ 3 erledigt. betrieb.md: Search Console als Domain-Property per DNS-TXT, Sitemap mit vollständiger Adresse; Bing Webmaster Tools (CNAME oder Import), Hinweis zu KI-Suchen.

## [1.5.3] – 2026-12-03

Nur Doku: Prüfung von 1.5.2 auf Staging und Produktion.

### Doku

- Prüfprotokoll T-381 (gedämpfte Schriftfarbe E-90 auf Staging und Produktion, Release `v1.5.2`) bestanden. Konzept: Änderungsprotokoll.

## [1.5.2] – 2026-12-03

Helle Schrift auf Dunkelblau leicht gedämpft (E-90, Variante D nach Mockup).

### Geändert

- **Schriftfarbe:** Fließtext jetzt leicht abgedunkelt, Titel, Zwischentitel, Uhrzeiten und alle ausdrücklich hellen Elemente (Knöpfe, Felder, Navigation) etwas heller, statt reinem Weiß. Reines Weiß auf dem dunklen Blau (Kontrast etwa 16:1) überstrahlte und wirkte auf dem Desktop unscharf. Der Kontrast bleibt weit über den Anforderungen (etwa 14:1). Weiße Flächen und Markierungen (Fokusrahmen, eigene Plätze, Editor-Fläche) bleiben reinweiß.
- site.css: neue Tokens `--weiss-gedaempft` und `--text-gedaempft`; `--fg` zeigt auf das gedämpfte Weiß, neues `--text` für den Fließtext.

### Doku

- Konzept E-90; Prüfprotokoll T-380 und T-381.

## [1.5.1] – 2026-12-03

Nur Doku: Prüfung von 1.5.0 auf Staging und Produktion.

### Doku

- Prüfprotokoll T-378 (Staging 1.5.0: Programm, Dozierende, Vorschau in drei Breiten) und T-379 (Release 1.5.0 auf Produktion, darin E-88; damit T-375) bestanden. Konzept AP-25: Status.

## [1.5.0] – 2026-12-03

Programm-Pflege und Dozierende übersichtlicher, mit Vorschau beim Bearbeiten (AP-25, E-89; Programm Variante A, Dozierende Variante B nach Mockups).

### Neu

- **Programm über die volle Breite:** eine Zeile je Punkt mit Zeit, Titel (Kürzel, Untertitel), Ort, Dozierenden, Plätzen (je Termin belegt/Plätze mit Balken) und Status. Workshop-Blöcke grün umrandet, ihre Einträge eingerückt darunter. Unter 1000 px ohne Ort und Dozierende, auf dem Handy auch ohne Plätze. Ziehen am Griff wie bisher.
- **Bearbeiten in der Schublade:** Klick auf eine Zeile oder „+ Programmpunkt“ öffnet das Formular rechts über der Liste; Schließen oder Escape führt zur Zeile zurück.
- **Vorschau beim Bearbeiten:** Unter dem Formular steht, wie der Punkt auf der Startseite erscheint – Zeile bzw. Workshop-Block (Zeitraster) und sein Popup, mit dem Code der Startseite. Sie folgt dem Tippen, noch vor dem Speichern.
- **Dozierende als Tabelle:** Foto, Name, Funktion, ihre Programmpunkte mit Kürzel und Uhrzeit (Link in die Programm-Pflege), Foto und Kurzbio vorhanden oder „fehlt“. Sortieren per Klick auf den Spaltenkopf (Name, Zahl der Programmpunkte), Filter „Unvollständig“. Bearbeiten in der Schublade mit Vorschau, wie die Person im Popup steht.
- Komponentenblatt: Abschnitt „Programm-Liste, Dozierende und Vorschau“. Neues Skript `vorschau.js` für Vorschauen in Formularen (`data-vorschau`).

### Geändert

- Nach dem Ziehen oder Zuordnen im Plan zeigt die Seite die Liste mit dem markierten Punkt (vorher das Formular rechts daneben).
- Dozierende: der Link „← zurück zum Programm“ entfällt (die Unterzeile der Navigation führt dorthin).

### Entfernt

- Zweispaltiges Raster der Programm-Pflege und der Dozierenden (CSS `pg-raster`, `doz-liste`) und der Hinweis „Wähle links …“.

### Doku

- Konzept E-89, AP-25; betrieb.md Abschnitt 11; README (Funktionen, Bild der Programm-Pflege); Prüfprotokoll T-376 bis T-379.
- Tests: neuer Bereich `programm_pflege` (Vorschau-Daten, Anzeige nur eines Punkts, Auftritte der Dozierenden); HTTP-Prüfungen für Schublade, Vorschau-Seiten, Filter und Sortierung; Browser-Durchlauf mit Spalten je Breite, Vorschau in der Schublade und Vorschau beim Tippen.

## [1.4.3] – 2026-12-02

Browser laden nach einem Release die neue Gestaltung (E-88).

### Behoben

- **Alte Gestaltung nach einem Release:** Der Hoster lässt `site.css` bis 30 Tage und JavaScript bis 7 Tage im Browser zwischenspeichern. Wer die Seite vorher schon geöffnet hatte, sah deshalb nach dem Release 1.4.2 auf Produktion noch die alte Fassung – etwa eine ungestaltete Personen-Liste ohne Schublade oder blaue Stationen. Seit diesem Release hängen CSS, Skripte, der Spamschutz-Worker und das Logo die Version an die Adresse (`/assets/site.css?v=1.4.3`); jeder Browser holt nach einem Release die neue Fassung. Gefunden bei der Prüfung von Produktion nach dem Release 1.4.2.

### Doku

- Konzept E-88; betrieb.md Abschnitt 3; Prüfprotokoll T-373 bis T-375 (Produktion 1.4.2 geprüft).
- Tests: HTTP-Prüfungen für die Versionsangabe an CSS, Skripten, Logo und Spamschutz-Worker.
- Browser-Durchlauf: Die Prüfung „Vorschau folgt dem Tippen“ (Verwaltung → Startseite) wartet bis 30 s auf den getippten Titel statt fest 8 s. Tippen lädt die Vorschau mehrmals; der Testserver arbeitet Anfragen nacheinander ab und brauchte unter Last bis 14 s. Die Seite selbst war in Ordnung.

## [1.4.2] – 2026-12-02

Nur Doku: Prüfung auf Staging für E-87.

### Doku

- Prüfprotokoll T-372 (Staging 1.4.1, offene Stationen in Lila) bestanden.

## [1.4.1] – 2026-12-02

Offene Stationen im Programm in Lila (E-87, Variante C nach Mockup).

### Geändert

- **Programm:** Offene Stationen (freies Üben) sind im Zeitraster lila gestreift mit lila Rahmen statt blau gestreift mit grauem Rahmen. In der Handy-Liste bekommen sie dieselben Streifen und eine lila Kante links. Das Etikett „OFFEN“ ist lila gefüllt, analog zu den roten Workshop-Etiketten; das gilt auch in der Programm-Pflege des Team-Bereichs. Vorträge im Block bleiben lila gefüllt.
- site.css: neues Token `--lila-streifen`.

### Doku

- Konzept E-87; Prüfprotokoll T-371. AP-24: T-369 auf Staging bestanden (1.4.0).

## [1.4.0] – 2026-12-02

Personen übersichtlich bei vielen Anmeldungen (AP-24, E-86; Variante C nach drei Entwürfen).

### Neu

- **„Zu erledigen“ über der Personenliste:** Kacheln für „Mail nicht bestätigt“, „Warteliste Symposium“, „Workshop-Warteliste“ und „Mail nicht zugestellt“ (nur mit Zahl über 0). „Zeigen“ filtert die Liste, „Alle zeigen“ hebt den Filter auf. Auf dem Handy stehen je zwei Kacheln nebeneinander, ohne Erklärtext.
- **„Erinnerung senden …“** (in der Kachel „Mail nicht bestätigt“, mit Bestätigung im Dialog): Alle unbestätigten Anmeldungen bekommen die Bestätigungs-Mail noch einmal. Der Link ist neu, die Frist zum Bestätigen läuft ab jetzt neu, der alte Link gilt nicht mehr. Ein Protokolleintrag je Anmeldung.
- **Mail nicht zugestellt:** Personen, deren letzte Mail an die Adresse fehlschlug, sind in der Liste und in der Schublade markiert. Eine später zugestellte Mail nimmt die Markierung weg.
- **Gruppieren nach** Status, Workshop-Termin, Berufsgruppe oder Institution. Die Gruppen sind aufklappbar und beim Öffnen zu. Sie zeigen die Zahl und einen Balken, nach Termin auch fest / Plätze, Warteliste und Angebote. Aufgeklappt stehen die ersten 15 Personen da, „Alle … zeigen“ holt den Rest. Eine Suche oder ein Filter klappt die Gruppen mit Treffern auf.
- **Spalten:** Name, Adresse, Institution, Berufsgruppe, Essen und Workshops (Chips je Termin: grün fest, rot „(W)“ Warteliste, „(A)“ Angebot offen). Dazu Status, sobald nicht nach Status gruppiert wird. Unter 1000 px fallen Adresse und Essen weg, auf dem Handy bleiben Name, Workshops und Status.
- **Schublade:** Eine gewählte Person öffnet sich rechts über der Liste, auf dem Handy über die ganze Breite. „Schließen“ oder Escape führt zur aufgeklappten Gruppe der Person zurück.
- Beispieldatensatz: `beispieldaten_viele()` legt 240 erfundene Anmeldungen an (nicht Teil von „Testdaten laden“).
- Komponentenblatt: Abschnitt „Gruppen und Schublade“ und kompakte Kacheln. `kachel()` nimmt zusätzliches HTML (z. B. einen Knopf). Ein Auswahlfeld mit `data-auto-senden` schickt sein Formular sofort ab (basis.js).

### Geändert

- **Personen:** Die Liste steht über die volle Breite statt in einer Spalte neben der gewählten Person. Die Zeile „Filter“ mit Knöpfen entfällt, die Filter laufen jetzt über die Kacheln. Per Adresse gehen sie weiter (`?f=…`, neu `ws_warte` und `mailfehler`).
- Personen: Die Spalte „Konto / Rolle“ entfällt. Die Rolle von Team-Konten und „Konto gesperrt“ stehen jetzt beim Status.

### Behoben

- **Personen-Menü oben rechts** (Rückmeldung 2026-12-02): Ein Klick daneben schloss das offene Menü nicht, nur ein zweiter Klick auf den eigenen Namen. Jetzt schließen ein Klick daneben und Escape das Menü. Dasselbe gilt für den Wechsler der Veranstaltung und die Handy-Menüs, wie bisher schon für die Zeilen-Menüs unter Team-Konten.

### Doku

- Konzept E-86, AP-24; betrieb.md (Team-Bereich → Personen, Test-Beispieldatensatz); README (Funktionen); Prüfprotokoll T-367 bis T-370.
- Tests: neuer Bereich `personen` (Gruppen, Filter, Mailfehler, Erinnerung, 240 Anmeldungen); HTTP-Prüfungen der Seite angepasst und erweitert. Browser-Durchlauf: Schublade je Breite, Spalten je Breite, Escape, Gruppieren, Kachel-Filter.

## [1.3.1] – 2026-12-02

Team-Navigation auf Staging geprüft (AP-23, E-85). Nur Doku und Tests.

### Doku

- Prüfprotokoll: T-365 auf Staging bestanden (1.3.0, Testkonten BetreiberIn und Admin, Desktop, Tablet, Handy); T-364 um den gezielten Browser-Lauf nach dem Merge von `main` ergänzt. Konzept AP-23: Status.

### Geändert

- Browser-Durchlauf: Die Prüfung „Hover hebt den Bereich hervor“ liest erst nach dem Übergang und vergleicht die Deckkraft. Vorher konnte sie mitten im Übergang zwei Schreibweisen von „durchsichtig“ für einen Unterschied halten.

## [1.3.0] – 2026-12-02

Team-Navigation übersichtlicher (AP-23, E-85).

### Neu

- **Handy-Menü im Team-Bereich:** Unter 760 px steht statt der Reiterzeilen ein Menü-Knopf mit der aktuellen Stelle (z. B. „Verwaltung › Einstellungen“). Aufgeklappt zeigt er alle Seiten in zwei Gruppen: die gewählte Veranstaltung und „Alle Veranstaltungen“. Bereiche mit Unterseiten klappen als Zweige auf, immer nur einer. Funktioniert ohne JavaScript.
- **Hinweis, wofür ein Bereich gilt:** Die Unterzeile nennt rechts „Gilt für <Veranstaltung>“ bzw. „Gilt für alle Veranstaltungen“.
- Komponentenblatt: Abschnitt „Team-Navigation“. Icons Zahnrad, Menü und Winkel (Phosphor, wie die übrigen).

### Geändert

- **Reiter ab 760 px:** hellere Leiste (Markenblau) mit lila Abschlusslinie, der aktive Reiter lila gefüllt, Hover im Hauptmenü, ab 1000 px ein Pfeil an Bereichen mit Unterseiten.
- **Unterzeile** als dunkel-lila Streifen direkt am aktiven Reiter; die aktive Unterseite ist eine helle Fläche. Das Etikett „Bereich ›“ davor entfällt.
- **„Betrieb“ heißt „System“** und steht rechts abgesetzt mit Zahnrad. Die Unterseite „Betrieb“ heißt **„Technik“** (Adresse `/team/daten` bleibt). Alle Verweise in der Oberfläche heißen jetzt „System → …“ bzw. „System → Technik“.
- Aufgaben auf der Übersicht: Etikett und Text „System“ statt „Betrieb“. Protokoll: Die Art „Betrieb“ wird als „System“ angezeigt; gespeicherte Einträge bleiben unverändert.

### Behoben

- **Vorschau unter Verwaltung → Startseite** war in Safari (WebKit) bei schmalem Fenster manchmal 26 px breiter als ihr Rahmen, wenn das Skript vor dem Stylesheet lief. Sie passt sich jetzt nach dem vollständigen Laden noch einmal ein. Der Fehler bestand schon vorher und fiel bei der Browser-Prüfung dieser Änderung auf.

### Entfernt

- Reiterzeilen der Team-Navigation auf dem Handy; CSS-Klasse `team-unter-kopf`.

### Doku

- Konzept E-85, AP-23; betrieb.md (Menüpfade, Abschnitt 14 Navigation, Abschnitt 17 „Technik“); README (Funktionen, Bilder der Team-Seiten neu); Prüfprotokoll T-363 bis T-366.
- Tests: HTTP-Prüfungen der Navigation angepasst und erweitert (Bereich `konto_alles`); Browser-Durchlauf mit Klickwegen je Breite.
## [1.2.3] – 2026-12-02

Nur Doku: Prüfung auf Staging für E-84.

### Doku

- Prüfprotokoll T-362 (Staging 1.2.2 mit dem Testkonto der BetreiberIn) bestanden.

## [1.2.2] – 2026-12-02

Veranstaltungen gleich beim Anlegen eines Team-Kontos wählen (E-84).

### Neu

- **Team-Konten → Neues Team-Konto:** Bei Rolle Admin steht jetzt „Darf diese Veranstaltungen bearbeiten“ im Formular. Nichts ist vorgewählt; ohne „Alle“ oder mindestens eine Reihe oder Veranstaltung wird nichts angelegt. Bei BetreiberIn entfällt das Feld.
- Das Feld zeigt Reihen und Veranstaltungen hierarchisch (Variante C nach Mockup): je Reihe eine Zeile mit Haken für die ganze Reihe und Stand rechts, der Knopf daneben klappt ihre Veranstaltungen auf; am Ende „Ohne Reihe“. Eine angehakte Reihe hakt ihre Veranstaltungen gesperrt mit an („über die Reihe“).
- Lib: `feld_va_rechte()`, `va_rechte_auswahl()`, `va_rechte_pruefen()`, `va_rechte_abgeschlossen()`; Skript `assets/rechte.js`; Eintrag im Komponentenblatt.

### Geändert

- **Dialog „Veranstaltungen …“** nutzt dasselbe Feld statt der flachen Liste. Abgeschlossene Veranstaltungen stehen nicht mehr darin; Rechte daran bleiben beim Speichern erhalten und werden genannt. Eine leere Auswahl wird abgelehnt (bisher „keine“).
- Einzelrechte an Veranstaltungen einer gewählten Reihe werden nicht mehr zusätzlich gespeichert.

### Entfernt

- CSS-Klasse `.haken.einrueck` (nur von der alten Liste genutzt).

### Doku

- Konzept E-84; betrieb.md (Rechte je Veranstaltung, Neues Team-Mitglied); README; Prüfprotokoll T-359 bis T-362.
- Tests `lauf/23_team_konten.php`, HTTP-Bereiche `release` und Rechte erweitert; Browser-Durchlauf: Anlegen mit Reihe, Sperre ohne Wahl, BetreiberIn ohne Feld, Dialog.

## [1.2.1] – 2026-11-29

Passwort vergessen bei noch nicht fertigen Konten (AP-22 Nachtrag, E-83).

### Geändert

- **Passwort vergessen** schickt jetzt auch bei einer offenen Team-Einladung eine Mail: die Einladung mit frischem Einrichtungslink (der alte verfällt). Ein Teilnehmenden-Konto, dessen Adresse nie bestätigt wurde, bekommt den Bestätigungslink neu. Vorher kam in beiden Fällen nichts. Gesperrte Konten bekommen weiter nichts.
- Die Meldung auf der Seite nennt alle Fälle und bleibt für jede Adresse gleich (R-03).
- Aufräumen löscht ein unbestätigtes Teilnehmenden-Konto erst, wenn auch ein neu geschickter Bestätigungslink abgelaufen ist (betraf auch erneutes Registrieren).

### Doku

- Konzept E-83, AP-22 (Nachtrag 22d, Status nach Staging); betrieb.md (Passwort vergessen, auch veralteter Satz „nur für Teilnehmende“ korrigiert); Prüfprotokoll T-357 (Staging bestanden), T-358.
- Tests `lauf/24_passwort_vergessen.php`, HTTP-Bereich `mailings` erweitert.

## [1.2.0] – 2026-11-29

Team-Konten löschen, Name im Protokoll (AP-22, E-82).

### Neu

- **Team-Konto oder Einladung löschen:** Team-Konten → „Bearbeiten“ → „Konto löschen …“ bzw. „Einladung löschen …“ (nur BetreiberInnen). Eingerichtete Konten mit dem eigenen zweiten Faktor, nie eingerichtete Einladungen nur mit „Ja, löschen“; vorher sperren ist nicht nötig. Hat das Konto eine Anmeldung zur aktuellen Veranstaltung, wählt man: behalten (ohne Konto) oder stornieren. Keine Mail an die Person. Das eigene Konto und die letzte aktive BetreiberIn sind geschützt.
- `konto_team_loeschen()` in `konto_lib`; Tests `lauf/23_team_konten.php` und im HTTP-Bereich `release`; Beispieldaten `beispieldaten_einladung_offen()`; Browser-Durchlauf mit den Lösch-Dialogen.

### Geändert

- **Protokoll speichert den Namen** der handelnden Person in jedem Eintrag (Migration 26, Spalte `audit.wer`, ältere Einträge nachgetragen). Nach dem Löschen eines Kontos – Team oder Teilnehmende – zeigt das Protokoll (und „Letzte Änderung durch …“ unter Personen) den Namen mit „(gelöscht)“ statt „Konto N“.
- Rechte je Veranstaltung (`konto_veranstaltung`) haben jetzt einen Fremdschlüssel aufs Konto und gehen beim Löschen mit (Migration 26).

### Doku

- Konzept E-82, AP-22, E-24 ergänzt; betrieb.md (Team-Konten), README (Funktionen); Prüfprotokoll T-354 bis T-357.

## [1.1.1] – 2026-11-02

Nur Doku: Claude prüft selbst (E-81).

### Doku

- **CLAUDE.md:** Regel „Selbst prüfen“ – Claude prüft alles, was es kann, selbst (lokal, Staging mit Testkonten, Produktion ohne Anmeldung); Zugangsdaten der Staging-Testkonten aus `SYMPOSIUM_*` der Cloud-Umgebung. betrieb.md Abschnitt 17 entsprechend.
- Prüfprotokoll: T-352 Ersatz-Check für Lighthouse auf Staging (SEO-Punkte, Ladezeiten) bestanden, T-353 Abruf wie ein Messenger und Icon auf Staging mit dem Testkonto der BetreiberIn bestanden; offen nur noch Lighthouse selbst. Konzept E-81, AP-21 Status.

## [1.1.0] – 2026-11-02

Linkvorschau, Suchmaschinen und Icon je Veranstaltung (AP-21, E-78 bis E-80).

### Neu

- **Linkvorschau:** Geteilte Links zeigen in WhatsApp, Signal & Co. Titel, Beschreibung (Auflage, Datum, Zeit, Ort, CME) und Bild – automatisch aus den Einstellungen der Veranstaltung. Persönliche und interne Seiten zeigen nur eine allgemeine Vorschau ohne Namen, Inhalte oder Link-Schlüssel. Standard-Vorschaubild `assets/logo/vorschau.png` (lila Bildzeichen auf Nachtblau, 1200 × 630).
- **Suchmaschinen:** Beschreibung, `canonical`, strukturierte Daten schema.org „Event“ auf der Startseite, `/robots.txt` und `/sitemap.xml` – beide folgen dem Suchmaschinen-Schalter unter Betrieb (aus: alles gesperrt, keine Sitemap). Seitentitel der Startseite „<Name> <Jahr> – <Dachmarke>“.
- **Icon je Veranstaltung:** Einstellungen → Kachel „Icon“ (PNG, quadratisch, ab 512 px). Ersetzt auf den Seiten der Veranstaltung das Logo links oben, ist Favicon und App-Symbol und steht in der Vorschau geteilter Links. Kopien übernehmen es; die Sicherung nimmt es mit.
- Neue `vorschau_lib` (Präfixe `vorschau`, `robots`, `sitemap`); Tests `lauf/22_vorschau.php` und HTTP-Bereich `vorschau`; Beispieldaten `beispieldaten_icon()`.

### Geändert

- **Logo links oben ohne Unterzeile** („Fortbildung Notfallmedizin“ war kaum lesbar, E-80): Logo kompakt aus dem Branding-Repo; Fuß, Mails und PDFs unverändert.

### Doku

- Konzept AP-21, E-78 bis E-80, Präfix-Tabelle, Checkliste Anmeldestart (Search Console, Linkvorschau); betrieb.md (Abschnitte 10 und 17); README (Funktionen, Bilder neu); Prüfprotokoll T-350 bis T-353.

## [1.0.2] – 2026-11-02

README für alle, die die Software nutzen wollen (E-77).

### Neu

- **README neu:** wofür die Software da ist, Funktionen für Teilnehmende und Team, Bilder, Datenschutz und Sicherheit, Voraussetzungen, Installation in Kürze, Grenzen, Lizenz in klarer Sprache (Code AGPL-3.0, © Philipp Chadid; Logo und Name „[Marke]“ ausgenommen; fremde Bestandteile mit Lizenzen).
- **Bilder** in `docs/bilder/` mit erfundenen Beispieldaten und ohne Marke; neu erzeugen mit `node tools/browser/readme_bilder.js` (ersetzt Logo und Markennamen nur im Bild und bricht ab, wenn irgendwo noch „[Marke]“ steht).
- **SECURITY.md:** Sicherheitslücken privat über GitHub melden („Report a vulnerability“).
- Beispieldatensatz: `beispieldaten_neutral()` für die Bilder.

### Doku

- Konzept E-77, Prüfprotokoll T-348 und T-349, betrieb.md (Abschnitt Tests), CLAUDE.md (Bilder erneuern, wenn sich die Oberfläche deutlich ändert).

## [1.0.1] – 2026-11-02

Nur Doku: Release 1.0 läuft auf Produktion.

### Doku

- Prüfprotokoll T-347 (Produktion per Tag `v1.0.0`, Installer, Cron, Status grün, Testmail) und T-106 bestanden; Konzept: AP-1 abgenommen, AP-20 abgeschlossen, O-22 erledigt. Produktion braucht für diese Version kein neues Tag (kein geänderter Code).

## [1.0.0] – 2026-11-01

Erste Version für Produktion (E-76, AP-20). Produktion geht damit online, zunächst ohne Suchmaschinen; die Anmeldung öffnet über die Einstellung „Anmeldestart“.

### Neu

- **Suchmaschinen-Schalter** unter Betrieb → Betrieb (nur BetreiberInnen): Nach der Installation tragen alle Seiten „noindex“. Auf Produktion gibt „Suchmaschinen erlauben …“ Startseite, Anmeldung, Newsletter, Impressum und Datenschutz frei; Team-Bereich, Login, Konto und Links bleiben gesperrt. Auf Staging und in der Entwicklung bleibt immer alles gesperrt. Ein- und Ausschalten steht im Protokoll.
- **Adresse eines Team-Kontos ändern** (O-48): Team-Konten → „Bearbeiten“ → „Adresse ändern …“, nur BetreiberInnen, mit dem eigenen Code. Gilt sofort für Login und verknüpfte Anmeldungen; offene Einladungs- und Passwort-Links verfallen; die alte Adresse bekommt einen Hinweis (neue Mail „Deine Adresse im Team … wurde geändert“).

### Geändert

- **Login-Sperre** (O-47, Variante C): 5 falsche Passwörter für eine Adresse sperren den Passwort-Login weiter 15 Minuten, aber nicht mehr von einer IP, von der aus sich das Konto in den letzten 30 Tagen eingeloggt hat; dort gilt ein eigener Zähler je Konto und IP. Wer die Adresse kennt, kann so niemanden mehr von seinem eigenen Rechner aussperren. Gespeichert wird nur ein HMAC aus Konto und IP (Migration 25, Tabelle `login_bekannt`), gelöscht 30 Tage nach dem letzten Login.

### Doku

- betrieb.md: Besonderheiten auf Produktion (config.php ohne Umleitung und Testkonten, Reihenfolge beim ersten Mal), Tag über GitHub-Releases, Suchmaschinen, Login-Sperre, Adresse ändern.
- Konzept: E-76, AP-20, O-47 und O-48 entschieden, Checkliste Anmeldestart (Schalter, mail-tester), K-09 und K-10. Prüfprotokoll T-343 bis T-347 mit der Liste der Prüfungen für den Admin auf echten Geräten.

## [0.30.6] – 2026-11-01

### Behoben

- **Status → Umgebung: Fehlalarm „Anfragen kommen über einen Proxy“.** Auf Staging setzt der Hoster die Adresse der Besuchenden schon als Absenderadresse ein und schickt zusätzlich X-Forwarded-For mit (Merkmale aus 0.30.5: intern nein, letzter Eintrag ja). Die Prüfung warnt jetzt nur, wenn die Absenderadresse intern ist oder nicht dem letzten Eintrag in X-Forwarded-For entspricht; der Ratenschutz zählt dort jede Person einzeln.

### Doku

- Konzept E-74 (3) d geklärt, Prüfprotokoll T-341 (Browser-Prüfung der Status-Seite aus 0.30.5 nachgetragen) und T-342, betrieb.md (Status-Tabelle).

## [0.30.5] – 2026-11-01

Befunde aus dem Durchklicken von Staging (E-74 (3)).

### Neu

- **Status → Umgebung, Details:** drei Merkmale zur Proxy-Warnung, ohne Adressen anzuzeigen – Absenderadresse intern (ja/nein), Kopfzeile X-Forwarded-For (fehlt/vorhanden), Absender = letzter Eintrag darin (ja/nein). Damit lässt sich klären, ob der Ratenschutz die echten Adressen sieht (die Warnung kam auf Staging auch im Browser des Admins).

### Behoben

- **Einstellungen: „geändert“ ohne Änderung.** Wer eine Kachel öffnete und unverändert speicherte, bekam bei Art, Bausteinen, Zielgruppe und der Vorauswahl je Berufsgruppe „… Einstellungen geändert“ samt Protokolleintrag. Ursache: „Testdaten laden“ speicherte alle nicht gesetzten Einstellungen leer; die Auswahl zeigte den Startwert. Jetzt gilt eine leer gespeicherte Auswahl als ihr Startwert, eine leere Zuordnung als die Regel, die das Formular zeigt; eine leere Auswahl wird als Startwert gespeichert, und die Testdaten speichern nur, was sie setzen.
- Team-Testkonten auf Staging bekommen Wiederherstellungscodes; der rote Hinweis „0 Wiederherstellungscodes“ stand sonst auf jeder Team-Seite. Angezeigt werden die Codes nicht.

### Entfernt

- Diagnosezeile „Einstellungen: Reihe nicht übernommen …“ im Fehlerprotokoll (0.30.2): Die Ursache ist gefunden (0.30.3); die Zeile stand sonst bei jedem Admin, der die Kachel „Reihe & Zielgruppe“ speichert.

### Doku

- Konzept E-74 (3) mit Ergebnis des Durchklickens, Prüfprotokoll T-339 bis T-341, betrieb.md (Testkonten, Status → Umgebung).

## [0.30.4] – 2026-11-01

Passkey direkt abfragen (E-75).

### Neu

- **Passkey im Adressfeld:** Auf der Login-Seite bietet der Browser beim Tippen ins Feld „E-Mail-Adresse“ die Passkeys der Seite an (WebAuthn Conditional UI); ein Tipp plus Fingerabdruck, Gesicht oder PIN loggt ein. Für Team-Konten und Teilnehmende.
- **Das Gerät merkt sich den Passkey:** Nach einem Login mit Passkey geht die Passkey-Abfrage beim nächsten Öffnen der Login-Seite von selbst auf. Gespeichert wird im Browser nur „zuletzt mit Passkey“, ohne Name oder Adresse. Lässt der Browser das ohne Tipp nicht zu (Safari), steht der Knopf „Mit Passkey einloggen“ hervorgehoben oben. Abbrechen löscht den Merker, ebenso das Entfernen des letzten eigenen Passkeys unter „Mein Konto“; Ausloggen nicht.

### Geändert

- Je Sitzung gelten bis zu 3 offene Passkey-Herausforderungen je Zweck (vorher eine): Adressfeld, Knopf und ein zweiter Tab machen sich nicht mehr gegenseitig ungültig.
- Der Knopf „Mit Passkey einloggen“ bricht die Abfrage im Adressfeld vorher ab und holt eine frische Herausforderung.

### Doku

- betrieb.md (Passkeys), Konzept (E-75), Prüfprotokoll T-334 bis T-338; Browser-Durchlauf mit Merker, automatischer Abfrage, Abbrechen und Blockade.

## [0.30.3] – 2026-11-01

Ursache des Reihe-Fehlers auf Staging (E-72 (11)) gefunden und gründlich behoben; Staging lässt sich zurücksetzen (E-74).

### Neu

- **Staging zurücksetzen** (Betrieb → Betrieb, nur Staging und Entwicklung, mit Code): Stand wie nach der Installation, ohne Beispieldaten und Testkonten. Es bleiben die eigenen Team-Konten, Betriebs-Einstellungen, Hostnamen, Impressum, Datenschutz und die Reihe Wintersymposium mit einer leeren Veranstaltung; vorher automatische Sicherung. Wahlweise legt es danach die Testkonten aus der `config.php` neu an.
- `feld()`: Option `liste` für Auswahlfelder, deren Werte zugleich der Text sind (Berufsgruppen).

### Geändert

- `feld()` vermutet nicht mehr, ob `optionen` eine Textliste ist: die Schlüssel sind immer die Werte, auch bei 0, 1, 2 …; Berufsgruppen (Anmeldung, Statistik, Mailings) über `liste`. Ein Test in `konventionen.php` verhindert das Raten.

### Behoben

- **Reihe sprang beim Speichern auf „einzeln“ zurück** (Staging): Lagen die Nummern der Reihen alphabetisch hintereinander (1, 2, 3), hielt `feld()` die Auswahl samt „einzeln“ (0) für eine Textliste und schrieb den Namen statt der Nummer in die Optionen; der Server las den Namen als 0. Nicht browserabhängig. Ein Wert, der keine Nummer ist, wird jetzt mit „Unbekannte Reihe.“ abgewiesen.

### Doku

- betrieb.md (Staging zurücksetzen), Konzept (E-72 (11) Ursache, E-74), Prüfprotokoll T-332, T-333.

## [0.30.2] – 2026-11-01

Rückmeldungen vom Admin nach AP-18 und AP-19 (Staging).

### Neu

- **Startseite bearbeiten:**
  - „Verwerfen · Speichern“ schwebt am unteren Fensterrand; nach dem Speichern bleibt die Seite an der Stelle.
  - Vorschau mit Zoom (Einpassen, 50 %, 75 %, 100 %) und „Groß ansehen“ (füllt das Fenster, Esc schließt).
- **Überschrift „Merke · Fortbildungspunkte“** als Feld der Startseite (Migration 24 setzt den bisherigen Text; leer: Kasten ohne Überschrift).
- **Dozierende:** Suche nach Name und Funktion.
- **Newsletter-Mailing:** Postfach newsletter@ vorausgewählt, wenn eingerichtet, sonst Hinweis.
- **Feste Testkonten auf Staging:** BetreiberIn, Admin, Teilnehmende mit Passwort und zweitem Faktor aus der `config.php` (`testkonten`, nie im Repo); „Testdaten laden“ legt sie mit an, „Testkonten anlegen“ setzt sie einzeln zurück.
- **Browser-Durchlauf: Abbruch und Teilwiederholung (E-73):** Bricht eine Engine ab, zählt das als Fehler mit Seite und Zeile, und die übrigen Engines laufen weiter. `ergebnis.json` hält je Engine Status, Zahlen, Version und Code-Stand fest. `WS_WIEDERHOLEN=<ordner>` fährt nur die roten oder abgebrochenen Engines neu und übernimmt die grünen samt Fotos in einen gemeinsamen Bericht; geänderte Dateien seit dem alten Stand stehen im Bericht.
- **Diagnose:** Speichern der Kachel „Reihe & Zielgruppe“ nennt die gespeicherte Reihe; wird die Reihe nicht übernommen, steht der Grund im Fehlerprotokoll (Fehlerprotokoll-Zeile in 0.30.5 wieder entfernt).

### Geändert

- Über der Vorschau stehen nur noch die Warnung „Wort ohne Trennstelle getrennt“ und der Hinweis auf leere Kacheln; Größenstufe und gewollte Trennung entfallen.
- „[Marke]“ steht in allen Newsletter-Listen zuerst und ist hervorgehoben (Bestellen, Verwalten, Mein Konto, Mailings, Team → Newsletter).
- Das Komponentenblatt ist nicht mehr in der Navigation (Betrieb); es bleibt unter `/team/komponenten` für BetreiberInnen.

### Behoben

- Vorschau der Startseite in Firefox: Kamen zwei Aktualisierungen kurz nacheinander, ging eine verloren, und die Vorschau blieb leer. Jetzt wartet die zweite, bis die erste geladen ist.
- „Abbrechen“ in den Einstellungen schloss die Kachel nicht, wenn die Adresse schon auf die Kachel zeigte (`#anmeldung`): jetzt ein Knopf, der neu lädt. Enter speichert weiter.

### Doku

- betrieb.md (Startseite, Einstellungen, Newsletter, Dozierende, Testkonten, Komponentenblatt, Teilwiederholung des Browser-Durchlaufs), CLAUDE.md (Komponentenblatt-Adresse, Teilwiederholung), Konzept (E-72, E-73), Prüfprotokoll T-326 bis T-331.

## [0.30.1] – 2026-11-01

### Doku

- Konzept E-71 (12), (13) und Prüfprotokoll AP-19: zwei Punkte aus der Umsetzung vom Admin bestätigt (Reihe ändern nur BetreiberInnen; ohne gewähltes Interesse gilt die Vorauswahl der Berufsgruppe). Keine Code-Änderung.

## [0.30.0] – 2026-11-01

AP-19 Veranstaltungsreihen und Newsletter (E-71, O-50 bis O-54).

### Neu

- **Reihen:** Dachmarke ([Marke]) → Reihe (z. B. Wintersymposium über alle Jahre) → Veranstaltung.
  - Unter Betrieb → Veranstaltungen anlegen, bearbeiten und löschen. Löschen geht nur ohne Veranstaltungen; die Liste samt Abonnierenden geht mit, vorher eine Sicherung (O-51).
  - Eine neue Veranstaltung wählt ihre Reihe („wie die Vorlage“, „einzeln“, Reihe). Eine Kopie behält die Reihe; eine gewählte Reihe belegt den Kurznamen vor.
  - Einstellungen: Kachel „Reihe & Zielgruppe“.
- **Newsletter je Reihe:** Die Liste entsteht mit der Reihe und heißt wie sie. Team → Newsletter vermerkt „gehört zur Reihe …“.
- **[Marke] mit Interessen** Klinik, Präklinik oder beides (mindestens eins) auf „Newsletter bestellen“, „Verwalten“ und „Mein Konto“; Export mit Interessen; Einwilligungstext ergänzt (neue Fassung).
- **Zielgruppe je Veranstaltung** (Klinik, Präklinik, beide). Ein Mailing an [Marke] geht an alle, nur Klinik, nur Präklinik oder „wie die Zielgruppe einer Veranstaltung“; die Empfängerzahl zeigt der Editor.
- **Admin-Rechte je Reihe:** kombinierbar mit einzelnen Veranstaltungen; gilt auch für künftige Veranstaltungen der Reihe. Admins verschicken den Newsletter ihrer Reihen (O-52).
- **Anmeldung mit zwei Häkchen:**
  - Newsletter der Reihe („Infos zum nächsten …“).
  - [Marke] mit Interessen, vorausgewählt nach Berufsgruppe (O-50, je Berufsgruppe einstellbar in der Kachel Berufsgruppen).
  - Eine Bestätigungsmail für beide (O-54).
- **Migration 23:**
  - Je Kurzname eine Reihe (O-53); die Liste „Wintersymposium“ gehört der Reihe Wintersymposium.
  - Die Liste „[Marke]“ wird Dachmarke; bestehende Abos gelten für beides.
  - Tabellen `reihe` und `konto_reihe`; Spalten `veranstaltung.reihe_id`, `newsletter_liste.art`, `newsletter_abo.klinik`/`praeklinik`, `anmeldung.nl_interessen`; `rundmail.auswahl` auf 120 Zeichen.
- **Beispieldaten:** Reihen Wintersymposium (2026, 2027) und Fortbildungsabend; Nina (Klinik) und Otto (Präklinik) bei [Marke]; `beispieldaten_admin_reihe()` (Rita, Admin für die Reihe Fortbildungsabend).
- **Tests:** T-317 bis T-325 (`tools/tests/lauf/20_reihen.php`, HTTP-Bereich `ap19`, Browser: Vorauswahl der Interessen, Zielgruppe im Mailing-Editor).

### Geändert

- „Name der Reihe“ heißt **Dachmarke** (Betrieb → Absender); Wert und Wirkung bleiben (E-67).
- Seite „Newsletter“: Kopfzeile mit der Dachmarke.
- Statistik „Newsletter-Wunsch“ zählt beide Häkchen.
- S-5-Prüfung angepasst: Ein Admin für alle Veranstaltungen sieht seit O-52 auch Bilder der Reihen-Newsletter.

### Entfernt

- Listen-Option „Bei der Symposium-Anmeldung anbieten“ (Spalte `newsletter_liste.bei_anmeldung`, `nl_liste_anmeldung()`), ersetzt durch die zwei Häkchen.

### Doku

- betrieb.md: Reihen (Abschnitt 9), Einstellungen (10), Rechte je Reihe (14), Newsletter (15).
- Datenschutz-Vorschlag: Interessen und Newsletter der Reihen.
- Konzept: AP-19 mit status, fortschritt, ergebnis, probleme; E-71 ergänzt. Prüfprotokoll: T-317 bis T-325.

## [0.29.0] – 2026-11-01

AP-18 Startseite mit Vorschau, Einstellungen als Übersicht (E-70, Mockup Variante B).

### Neu

- **Seite „Startseite“** unter Verwaltung (wieder eine eigene Seite, E-70 (1)), mit den Abschnitten der Startseite:
  - **Kopf:** Zeile über dem Titel, **Titel**, Untertitel, Sticker.
  - **Worum es geht:** Zeile, Überschrift, drei Kacheln.
  - **Programm:** Zeile und Überschrift (bisher fest).
  - **Merke · Fortbildungspunkte.**
  - Leere Felder und Abschnitte erscheinen nicht. Eckdaten und Newsletter-Hinweis bleiben fest. Abgeschlossene Veranstaltung: nur ansehen.
- **Vorschau** der Startseite mit den noch nicht gespeicherten Werten:
  - Gerätewahl Desktop · Handy · Tablet (1440 / 390 / 768 px). Desktop ist vorausgewählt, in der schmalen Ansicht Handy (O-49).
  - Breit rechts und mitlaufend, schmal darunter und aufklappbar.
  - Hinweise zu Größenstufe, Trennung im Titel (Info oder Warnung) und leeren Kacheln.
  - Neuer Endpunkt `/team/startseite/vorschau` (POST mit CSRF, speichert nichts, nur in derselben Herkunft einbettbar); `assets/startseite.js`.
- **Titel der Startseite:**
  - Editor im Titel-Modus mit den Knöpfen **„Lila“** und **„Trennstelle“**; Bereinigungsprofil `titel` (nur `em` und weiches Trennzeichen).
  - Größenstufen XL/L/M/S nach dem längsten unteilbaren Teil, Mindestgröße 2rem. Getrennt wird nur an Trennstellen; der Browser trennt nur im Notfall.
- **Einstellungen als Übersicht:**
  - Je Gruppe eine Kachel mit Zusammenfassung (Grunddaten, Bausteine, Anmeldung, Warteliste, Stichtage, Fortbildungspunkte, Bescheinigung, Berufsgruppen).
  - „Bearbeiten“ öffnet eine Kachel zur Zeit, gespeichert wird je Kachel. Fehler öffnen ihre Kachel.
  - Kachel „Startseite“ mit Mini-Vorschau und Link.
- **Migration 22:** Zeile und Titel der Startseite leer (= automatisch); Zeilen und Überschriften der Abschnitte mit den bisher festen Texten.
- **Komponentenblatt:** neuer Abschnitt „Startseite“ (Titel-Stufen, Titel-Editor, Gerätewahl, Vorschau-Hinweise, Einstellungs-Kacheln).
- **Tests:** T-309 bis T-316 (`tools/tests/lauf/19_startseite.php`, HTTP-Bereich `ap18`, Browser-Durchlauf: Seite „Startseite“, Lila/Trennstelle, Vorschau, Kacheln der Einstellungen). Beispieldatensatz mit Trennstelle im Titel und leerer dritter Kachel.

### Geändert

- **Ohne aktuelle Veranstaltung:** Die Startseite zeigt als Titel die Dachmarke, und „Programm“ fehlt in der Navigation (E-70 (7)).
- **Zeile über dem Titel und Titel** sind wieder Felder; leer gelten Dachmarke · Kurzname bzw. der Name der Veranstaltung (ändert E-68 (1)).
- **Kopie einer Veranstaltung mit anderem Namen:** Der eigene Titel der Startseite wird geleert, damit der neue Name erscheint.
- **Neue Veranstaltung ohne Vorlage:** bekommt die Zeilen und Überschriften der Abschnitte als Startwerte.
- **Navigation:** Verwaltung hat die Unterseiten Einstellungen, Startseite, Protokoll.
- **Startseite** zeichnet sich aus `start_html()` (dieselbe Funktion wie die Vorschau); `editor_attr()` liefert die Editor-Attribute als Liste für `feld()`.

### Entfernt

- **Sperre der Einstellungen** („Entsperren“/„Wieder sperren“, Klassen `sperre*`): ersetzt durch „Bearbeiten“ je Kachel (Admin 2026-11-01).
- Startseiten-Felder in den Einstellungen, die Weiterleitung `/team/startseite` → Einstellungen und der Startseiten-Modus in `team_texte.php`.
- `va_titel_html()` (ersetzt durch `start_titel_html()`).

### Doku

- betrieb.md: Startseite mit Titel-Regeln und Vorschau (Abschnitt 7), keine aktuelle Veranstaltung (9), Einstellungen als Übersicht (10), Team-Bereich (14), Aufbau, Beispieldatensatz.
- Konzept: AP-18 status, fortschritt, ergebnis, probleme; E-70 und E-68 mit Stand. Prüfprotokoll: AP-18 mit T-309 bis T-316.

## [0.28.1] – 2026-11-01

### Behoben

- **Auslieferung nach 0.28.0 brach vor dem Abgleich ab:** Der neue Schritt im Prüf-Workflow installierte `poppler-utils` ohne aktuellen Paketindex, der Runner bekam 404 auf einen älteren Paketstand. Jetzt läuft vorher `apt-get update`. Übertragen wurde nichts; Staging blieb auf 0.27.0.

### Doku

- Prüfprotokoll und Konzept (AP-17, Probleme) zur abgebrochenen Auslieferung.

## [0.28.0] – 2026-11-01

AP-17 Vereinheitlichung, zweiter Teil und Abschluss (Unterpunkte 7 bis 12, E-69): reiner Umbau; Seiten und Abläufe bleiben gleich. Sichtbar anders sind nur die Protokolltexte (einheitliches Muster).

### Neu

- **JS-Basis `assets/basis.js`** (V-42 bis V-45), auf jeder Seite zuerst geladen: `window.ws` mit `csrf`, `post`, `get` (eine Antwortform `{ok, fehler, …}`), `melden`, `dialog`, `oeffnen`, Uhrzeiten und Base64url; enthält die Bestätigungsdialoge und die stehende Kopfleiste.
- **Link-Lib `server/lib/link_lib.php`** (V-1): ein System für alle Einmal-Links (Konto, Anmeldung, Newsletter) in einer Tabelle `link` (Migration 20, Altdaten übernommen). Token 32 Byte Base64url, ältere Links aus verschickten Mails gelten weiter.
- **Protokoll mit Objektbezug** (V-8, Migration 21): `audit.objekt_art`/`objekt_id`, Altdaten per Muster zugeordnet. Der Filter `?o=anmeldung-12` und „Letzte Änderung“ unter Personen arbeiten über den Bezug.
- **Neue Libs:** `kontext_lib` (`ctx()` statt `$GLOBALS`), `bild_lib` (ein Upload- und Auslieferungsweg für Fotos, Bilder und Dateien), `zweitfaktor_lib`, `zertifikat_lib`; `server/routen.php` mit den Routen.
- **Tests (V-50 bis V-53):**
  - Ein Bereich je Datei in `tools/tests/lauf/`, jeder beginnt mit `test_frisch()` (`tools/tests/basis.php`: frische DB, Installation, Beispieldatensatz). Auswahl mit `WS_TESTS=…`, im HTTP-Teil mit `WS_HTTP=…`.
  - Der HTTP-Teil hat 17 Bereiche mit frischem Stand.
  - Neue Fabrik-Funktionen im Beispieldatensatz (u. a. Warteliste, Fristen, Team-Anmeldung, Entwurf, CME-Nachweis, Sicherung).
  - Grep-Tests: Tests legen nur an, wo das Anlegen geprüft wird (Ausnahmen mit Grund); Ausnahmelisten ohne veraltete Einträge.
  - `tools/tests/totp_code.php` und `tools/tests/seiten.php` (Seitenliste aus den Routen) für HTTP-Tests und Browser-Durchlauf; `einloggenAls()` und eine Abdeckungsprüfung im Browser-Durchlauf.

### Geändert

- **Libs nach Präfix** (V-6, V-12, Konzept 5a K-h, maschinell geprüft):
  - `anmeldung_lib` heißt `login_lib`, `buchung_lib` heißt `anmeldung_lib`.
  - `efn_*` liegen in `format_lib`, die Export-Funktionen in `export_lib`.
  - Seiten-Logik in Libs: `team_link_weitergeben`, `zweitfaktor_codes_seite` und weitere.
  - `ich()` cacht das eingeloggte Konto je Anfrage; die Sitzungsschlüssel sind Konstanten `SITZUNG_SCHLUESSEL_*`.
- **Ein HTML-Bereiniger** `html_bereinigen($html, $profil)` mit den Profilen inline, block und mail (V-13).
- **Alle Skripte** nutzen `window.ws` und haben einen Codestil.
- **Protokolltexte** nach einem Muster („Anmeldung 12: storniert“), ohne Namen, Adressen oder Passkey-Bezeichnungen (R-02); `audit_schreiben` nur noch in Libs.
- **Tests:**
  - Viele Prüfungen sind schärfer: genaue Werte statt `>= 1` oder `!== []`, Schlupflöcher mit `||` entfernt, Zähler relativ zum Stand davor.
  - `lauf.php` hat 1047 Prüfungen (vorher 1038) und braucht etwa 2,5 Minuten.
- **Prüf-Workflow** installiert `poppler-utils`. Fehlt `pdftotext`, schlägt eine Prüfung fehl, statt die PDF-Prüfungen still zu überspringen.
- **Auslieferung:** Die FTP-Zielordner kommen aus den Repository-Variablen `FTP_ZIEL_STAGING` und `FTP_ZIEL_PRODUKTION` statt aus dem Workflow (R-10).

### Behoben

- **Der Klassen-Test aus 0.27.0 erkannte `class="…"` nicht** (Escape-Fehler im Muster) und prüfte nur 30 statt 329 Klassen; jetzt alle, ohne Funde.
- **Testprüfungen, die nichts bewiesen:**
  - „ohne Pfad“ in den Health-Daten konnte nie anschlagen (`json_encode` maskiert `/`).
  - Ein Zweig hing vom Zufall ab, daher lief eine Prüfung nie.
  - Drei Platzhalter `pruefe(false, …)` standen hinter `function_exists`-Wächtern.
  - Mehrere `||`-Bedingungen waren immer wahr.
  - Programm-Abfragen fanden das richtige Kürzel nur über die Reihenfolge der IDs.

### Entfernt

- Tabellen `konto_link`, `anmeldung_link` und `newsletter_link` (in `link` übernommen, E-69 (7)).
- `assets/dialog.js` und `assets/kopf.js` (in `basis.js`).
- Alle `$GLOBALS['ws_*']` und `$GLOBALS['programm_nachgerueckt']`.

### Doku

- Prüfprotokoll mit einem Abschnitt je Arbeitspaket (geplant, Ergebnisse, Noch zu prüfen); T-303 bis T-308.
- betrieb.md:
  - durchnummeriert (1 bis 20);
  - Aufbau mit `routen.php`, `basis.js` und den neuen Libs;
  - Aufbau der Tests;
  - Zielordner als Platzhalter (R-10, Admin 2026-11-01).
- CHANGELOG nur mit den Abschnitten Neu, Geändert, Behoben, Entfernt und Doku; E-18 nennt die Ziel-Dateien der übernommenen Bausteine.
- CLAUDE.md zu JavaScript, `ctx()` und dem Testaufbau.
- Konzept: AP-17 abgeschlossen (Ergebnis, Probleme); Review-Dokument mit den Zahlen nach AP-17.

## [0.27.0] – 2026-11-01

AP-17 Vereinheitlichung, erster Teil (Unterpunkte 1 bis 6, E-69 (5)): reiner Umbau; Seiten und Abläufe bleiben für Teilnehmende und Team gleich. Ausnahmen stehen unter „Geändert (sichtbar)“.

### Neu

- **Komponentenblatt** unter Betrieb → Komponenten (`/team/komponenten`, nur BetreiberInnen, E-64 (1)). Es zeigt jede Komponente mit Varianten und darunter den Aufruf: Typografie, Knöpfe, Felder, Kästen, Chips, Meldungen, Kacheln, Filter, Tabellen, Dialoge, Menüs. Die Seite ist Vorlage für neue Seiten und Regressionstest für das CSS im Browser-Durchlauf. Die Beispiel-Knöpfe ändern nichts.
- **`server/lib/formular_lib.php`** (V-15 bis V-25) bündelt die Bausteine für Formulare und Seiten:
  - Felder: `feld()` für alle Feldtypen, ein Markup mit `aria-describedby` auf Hilfe und Fehler; `wert()`; `profil_felder_html()` ersetzt fünf Kopien des Profilformulars.
  - Aktionen und Dialoge: `aktion_knopf()`, `bestaetigung_html()`.
  - Bausteine: `kachel()`, `chip()` mit den Status-Maps, `filter_leiste()`, `filter_chips()`, `leer_hinweis()`, `seiten_kopfzeile()`.
  - Seitenablauf: `ist_post()`, `aktion()`, `post_text()`, `post_zahl()`, `post_haken()`, `fertig()`, `fertig_oder_fehler()`.
- **Kleine Helfer** (V-2, V-3, V-9, V-11, V-48, V-49):
  - `db_lib`: `db_zeit`, `db_ts`, `db_tag`, `db_zahl`, `db_gibt_es`.
  - `format_lib`: `dauer_text`, `bytes_text`, `person_name`, `jetzt_text`, `jetzt_iso`; `datum_zeit_text(…, uhr: true)`.
  - Weitere: `rate_text` und `rate_warten_text`, `anm_nummer`, `konto_profil_setzen`, `anm_profil_setzen`.
  - `html_lib`: `meldung_html()` nimmt Text, Flash oder Liste; neu sind `NICHT_GESPEICHERT_TEXT`, die Option `seite_kopf(…, ['meldung' => true])` und `seite_ende()`.
- **Code-Konventionen** stehen im Konzept, Abschnitt 5a (K-a bis K-h, Präfix-Tabelle). Grep-Tests dazu liegen in `tools/tests/konventionen.php`: Typografie, Wortliste, `gmdate`, keine `db_*` in Seiten, keine Feld-Closures, keine Einknopf-Formulare von Hand, CSS-Klassen in beiden Richtungen.
- Phosphor-Icons `key`, `lock` und `lock-open` (V-41).

### Geändert

- **Alle Seiten nutzen die Helfer** (V-14 bis V-27):
  - Datenbankzugriffe aus den Seiten sind in Lib-Funktionen gewandert. Die Zählung auf Betrieb → Veranstaltungen braucht jetzt eine Abfrage statt einer je Zeile.
  - `teil_workshopwahl.php` und `teil_programm.php` sind nur noch Vorlagen von `anm_workshopwahl_html()` und `programm_html()`, mit festen Parametern.
  - Statt `$_GET` als Zustand gibt es `$modus`; statt `seite_fuss(); return;` gibt es `seite_ende()`.
  - Selbstgezeichnete SVGs sind durch `icon()` ersetzt.
- **site.css als ein System** (V-29 bis V-39):
  - Gegliedert nach Komponenten, mit Inhaltsverzeichnis.
  - Tokens für Scheine, Backdrop, Papier, Maße und Radien; keine `rgba`- und Hex-Werte mehr außerhalb von `:root`.
  - Etikett-Typografie als eine Regel (`.etikett`, `.etikett-mono`).
  - Eine Menü-Karte (`.menue-karte`) für Zeilen-Menü, Personen-Menü und Wechsler.
  - Aufklapper ohne Dreieck stehen in einer Regel (`details.schlicht`).
  - Kartenmodus der Tabellen als `.karten-immer`.
  - `.knopf.klein` statt `.klein-knopf`; `.gefahr-kasten` statt `.gefahrzone-kasten`; `.seitenkopf` statt `.form-kopf`.
  - Rollen als Chip (`.chip.rolle`, `.chip.rolle-leise` statt `.rolle-tag` und `.rolle-etikett`).
  - Die Töne der Meldungen stehen an einer Stelle.
- Feste Zahlen in Texten (72 Stunden, 15 Minuten, 4 MB …) kommen aus den Konstanten (V-9).

Sichtbar (gewollt):

- **Umbruchpunkte** (E-69 (6)): 760 und 1000 px statt sieben verschiedener. Folgen bei Zwischenbreiten:
  - 600 bis 759 px: Formularpaare stehen untereinander, der Bestätigungsdialog kommt von unten.
  - 900 bis 999 px: zweispaltige Raster (Team-Übersicht, Meine Anmeldung) sind einspaltig.
  - 960 bis 999 px: Tabellen zeigen Karten.
  - 1000 bis 1099 px: Die Namensspalte im Workshop-Raster ist 220 px breit.
- **Profilformulare:**
  - Überall „Bitte wählen“ als erste Berufsgruppe.
  - Auf öffentlichen Seiten „(freiwillig)“ an „Sonstige“ und der EFN-Hinweis wie auf /anmelden.
- **Texte:**
  - Wortliste (Konzept 5a K-f): „Ja, löschen“ statt „Endgültig löschen“ und „Ja, Konto löschen“; „Entfernen“ statt „Von der Liste nehmen“.
  - Sperr-Meldungen enden einheitlich auf „… und versuche es dann noch einmal.“
  - Einheitlicher Text „Nicht gespeichert. Bitte prüf die markierten Angaben.“
- **Darstellung:**
  - **Text in Knöpfen, Chips und Feldern sitzt mittig** (Rückmeldung 2026-11-01). Die Schrift Tajawal hat zwei unpassende Sätze vertikaler Metriken; macOS und Chromium setzten Großbuchstaben deshalb 2–4 px zu hoch. Jetzt gelten in allen Engines einheitliche Metriken über `ascent-override`, `descent-override` und `line-gap-override`. Die Zeilenhöhen bleiben gleich, Tajawal-Text sitzt in seiner Zeile optisch mittig.
  - Leer-Hinweise „Noch kein Passkey.“ und „Noch keine Veranstaltung.“ sind grau-kursiv wie alle anderen.
  - Das Rollen-Etikett unter „Mein Konto“ ist ein Chip (wenige Pixel höher).
  - Das Schloss in den Einstellungen und der Passkey-Knopf beim Einloggen zeigen Phosphor-Icons.

### Entfernt

- CSS-Regeln ohne Verwendung: `ablauf`, `angaben`, `cta`, `fussnote`, `hilfe-kasten`, `hilfe-liste`, `nav-name`, `nav-person`, `nowrap`, `rolle-wechsel`, `form-kopf`, `klein-knopf`, `gefahrzone-kasten`, `rolle-tag`, `rolle-etikett`. Dazu die Klassen ohne CSS im Markup: `eb-text`, `link-kasten`, `person-vorname`, `pg-block`, `status`.
- `betrieb_groesse_text()` (jetzt `bytes_text()`); `hm()` und `minuten()` liegen jetzt in `format_lib` statt in `programm_lib`.

### Doku

- Konzept 5a (Code-Konventionen) und AP-17 Fortschritt; E-69 (5) bis (8).
- betrieb.md zu Seiten, Bausteinen, Gestaltung und Grep-Tests; CLAUDE.md zum Komponentenblatt und zur CSS-Regel.
- `docs/mockups/README.md` (Archiv, E-64).
- Prüfprotokoll T-297 bis T-302.

## [0.26.3] – 2026-11-01

### Doku

- **Konzept:** E-70 (Startseite mit Vorschau für Desktop, Handy und Tablet, Titel mit „Lila“ und „Trennstelle“, Größe vor Trennung; Einstellungen als Übersicht mit Kacheln) und E-71 (Veranstaltungsreihen, Newsletter je Reihe, [Marke] mit Klinik/Präklinik, Zielgruppe je Veranstaltung, Admin-Rechte je Reihe); AP-18 und AP-19 geplant (nach AP-17); Punkte O-49 bis O-54 (wie vorgeschlagen entschieden). Prüfprotokoll: T-309 bis T-325 reserviert.

## [0.26.2] – 2026-11-01

### Doku

- **AP-17 Vereinheitlichung geplant** (E-69): die Review-Pakete AP-R3 bis AP-R9 als ein Paket mit zwölf Unterpunkten (Konventionen, Helfer, formular_lib, Seiten umstellen, CSS-Grundreinigung, Komponentenblatt, JS-Basis, Link-Lib, Protokoll mit Objektbezug, Lib-Aufteilung, Tests auf Beispieldaten, Abschluss); kommt vor dem Umbau von Einstellungen, Startseite und Newsletter; Prüfprotokoll reserviert T-297 bis T-308.

## [0.26.1] – 2026-11-01

### Doku

- **Prüfprotokoll:** voller Browser-Lauf für 0.25.0 nachgetragen (8016 ok, 0 Fehler).

## [0.26.0] – 2026-11-01

### Geändert

- Neues Skript `assets/zweitfaktor.js` (Knöpfe im Bestätigungsdialog), neue Aktion `bestaetigen` in `/passkey`; Ratenschutz-Töpfe `mailcode` und `mailcode_minute`.
- Test-Beispieldatensatz: `beispieldaten_review2()` (unbestätigte Anmeldung mit Adas Adresse, Lea auf der ausgeblendeten Liste „Referierende (intern)“); Browser-Durchlauf prüft Bestätigung mit Mail-Code und Passkey, Adas „Meine Anmeldung“ und Startseite ohne Veranstaltung.

### Behoben

AP-16, Review-Behebung 2:

- **B-4:** „Meine Anmeldung“ zeigt immer die aktuelle Veranstaltung. Vorher legte eine Team-Seite oder Archivseite einer alten Veranstaltung deren Anmeldung in die Sitzung. Der Sitzungseintrag kennt jetzt seine Veranstaltung; abgeleitet wird nur auf öffentlichen Seiten der aktuellen. Ein Einmal-Link (z. B. aus der Zertifikat-Mail) öffnet weiter die Anmeldung einer vergangenen Veranstaltung (E-58).
- **B-6:** Newsletter speichern („Mein Konto“, Verwalten-Link) meldet nicht mehr still von ausgeblendeten Listen ab; nichts angekreuzt in „Mein Konto“ meldet nur von den sichtbaren ab.
- **B-7 / S-4 / V-4:** Heikle Aktionen (Rolle ändern, zweiten Faktor zurücksetzen, Sperren, Sicherung herunterladen und wiederherstellen) gehen mit jedem zweiten Faktor: Code aus der App, Code aus der Mail („Code per E-Mail schicken“ direkt im Dialog) oder Wiederherstellungscode, mit Passkey über „Mit Passkey bestätigen“. Ein Helfer (`zweitfaktor_bestaetigen`, `zweitfaktor_bestaetigt`) statt Eigencode auf vier Seiten. Passwort ändern, Konto löschen, zweiten Faktor ändern und Passkey anlegen prüfen das Passwort mit Ratenschutz (`passwort_bestaetigen`, 5 Versuche je 15 Minuten).
- **S-3:** Team-Konten übernehmen nur die verknüpfte oder eine bestätigte Anmeldung mit ihrer Adresse; eine fremde, unbestätigte gilt nicht als eigene.
- **B-8:** Der Aufräum-Job löscht keine Fotos mehr, die vergangene Veranstaltungen (Archivseiten) oder Workshop-Termine noch zeigen.
- **B-12:** Nach „Restlichen Versand abbrechen“ stehen in der Empfängerliste nur noch die, die das Mailing bekommen haben.
- **B-14:** Fehler ohne Feldbezug in „Mein Konto → Profil“ erscheinen als Meldung; Speichern eines gelöschten Mailings ohne PHP-Warnung.
- **S-11:** Protokolltext zur Anwesenheit ohne Namen.
- **B-10:** Ohne aktuelle Veranstaltung kein Rückfall auf Veranstaltung 1: Startseite „Derzeit keine Veranstaltung“, keine Anmeldung möglich. Die letzte verbliebene Veranstaltung lässt sich nicht löschen.
- **S-5:** Mailing-Bilder sieht im Team-Bereich nur, wer sie hochgeladen hat oder das Mailing sehen darf.
- **S-9:** Codes per E-Mail höchstens einer je Minute und 10 je Stunde je Konto (statt je Sitzung).
- **S-6:** Status → Umgebung warnt, wenn Anfragen über einen Proxy kommen und `https_ueber_proxy` aus ist.
- **S-12:** geprüft, kein Fehler: eine erfundene Sitzungs-ID im Keks wird nicht übernommen (`use_strict_mode` wirkt); dazu ein Test.

### Doku

- Konzept: AP-16 umgesetzt (status, ergebnis, probleme); betrieb.md (zweiter Faktor beim Bestätigen, Mail-Code-Grenze, keine aktuelle Veranstaltung, Proxy-Warnung, Newsletter, Fotos); Prüfprotokoll T-288 bis T-296; Review-Dokument Abschnitt 5.

## [0.25.0] – 2026-10-31

### Geändert

- **Startseite aus der Veranstaltung** (E-68): Die Zeile über dem Titel ist „Name der Reihe · Kurzname“, der Titel der Name der Veranstaltung – ein Wort ganz lila, sonst das erste Wort weiß und der Rest lila. Die Textfelder „Zeile über dem Titel“ und „Titel“ entfallen.
- **Alles einer Veranstaltung auf einer Seite:** Untertitel, Sticker, Überschrift der Kacheln, **drei Kacheln** mit je Titel und Text und der Hinweis Fortbildungspunkte stehen bei Verwaltung → Einstellungen (Abschnitt „Startseite“, mit derselben Sperre). Die Seite „Startseite“ und ihr Reiter entfallen; alte Links führen zu den Einstellungen. Das frühere Feld „Infokästen“ wird beim ersten Speichern in die drei Kacheln übernommen.
- Lange Wörter im Titel der Startseite werden mit Trennstrich umbrochen (vorher lief „Fortbildungsabend“ auf breiten Bildschirmen über den Rand).

## [0.24.0] – 2026-10-31

### Geändert

- Neue Mail-Vorlage „Adresse geändert“ (an die alte Adresse); neue CSS-Regel für schreibgeschützte Felder (`.feld input[readonly]`).
- Test-Beispieldatensatz: `beispieldaten_warteliste()`; Browser-Durchlauf prüft Warte-Kästchen (Team und Teilnehmende) und Storno mit Konto.

### Behoben

AP-14, Review-Behebung 1:

- **S-1 / B-9:** Die Login-Adresse eines Team-Kontos lässt sich nicht mehr über eine Anmeldung ändern – weder vom Team unter „Personen“ noch von der Person unter „Meine Anmeldung → Daten“ oder über einen alten Bestätigungslink. Das Feld ist dort schreibgeschützt mit Hinweis. Ändert das Team die Adresse einer Anmeldung mit Teilnehmenden-Konto, bekommt die alte Adresse eine Hinweis-Mail; das Protokoll vermerkt „Konto N: Adresse vom Team geändert“.
- **B-1:** Newsletter-Mails in der Warteschlange gingen verloren, wenn eine Admin-Aktion den Versand anstieß. Mailings laden jetzt ohne Rechteprüfung (die Team-Seiten prüfen mit `rm_sichtbar()`); fehlt ein Mailing, ist das ein Fehler mit Wiederholung statt Löschen.
- **B-2 / B-3:** Wartelisten-Einträge gingen beim „Speichern“ verloren (Team-Modus; Termin inzwischen frei). Bestehende Einträge stehen jetzt immer als angekreuztes Kästchen im Formular.
- **S-2:** Adressänderungen (Meine Anmeldung, Mein Konto) haben einen Ratenschutz wie „Link per Mail“ (10 je Stunde und Herkunft, 3 je Zieladresse); nur ein offener Bestätigungslink; die Bestätigungsmail beginnt mit „Hallo,“ ohne Vornamen.
- **B-5:** Ein Storno auf „Meine Anmeldung“ loggt nicht mehr aus; Konto- und Team-Login bleiben (E-63).
- **B-13:** Die Vorlage „Daten übernehmen“ gilt 30 Minuten und ist nach dem Absenden der Anmeldung weg.

### Doku

- Konzept: AP-14 umgesetzt (status, ergebnis, probleme), Test zu Unterpunkt 4 korrigiert, O-48 (Adresse eines Team-Kontos ändern) neu; betrieb.md, Prüfprotokoll T-275 bis T-281, Review-Dokument Abschnitt 5.

## [0.23.3] – 2026-10-31

### Doku

- **AP-15 auf Staging abgenommen** (Admin 2026-10-31): Shell-Cronjob beim Hoster eingerichtet, alle Ampeln grün, Token-Anzeige, Fehlerprotokoll und `/health` geprüft; Prüfprotokoll T-282 bis T-287 und Konzept nachgetragen.
- **Konzept E-65:** die beim Zusammenführen mit 0.23.x verlorenen Punkte (5) bis (8) (vor der Umsetzung geklärt) wiederhergestellt.

## [0.23.2] – 2026-10-31

### Doku

- **Prüfprotokoll:** voller Browser-Lauf für 0.23.1 (7851 ok, 9 Fehler am Personen-Menü – behoben, Nachtest 590 ok, 0 Fehler) und Prüfweg für den Admin nachgetragen.

## [0.23.1] – 2026-10-31

### Geändert

- **Namen in Mails** (E-67): Mails zu einer Anmeldung tragen den Namen der Veranstaltung (Absender, Kicker, Gruß); Mails für alle Veranstaltungen (Team, Konto, Passwort, Code, Newsletter, Testmail) den Namen der Reihe „[Marke]“ statt „Wintersymposium“ – auch im Betreff. Der Name der Reihe ist eine Einstellung unter Betrieb → Absender und ersetzt dort das Feld „Absendername“ des System-Postfachs. Migration 19 (Absendername je Mail in der Warteschlange).
- **Personen-Menü:** Team-Konten sehen oben den Eintrag „Team-Bereich“, grün mit Symbol (Rückmeldung 2026-10-31; ersetzt „ohne Team-Bereich“ aus E-60).
- **Übersicht in der Mail nach Variante B** (Admin 2026-10-31): jede Zeile mit farbigem Streifen links und Kennung über dem Titel – „ABEND · 18:00–22:00“ lila, „WORKSHOP · 20:00–20:30“ rot wie im Programm, „ESSEN“ grau; Schilder rechts senkrecht mittig; keine leere Zeitspalte mehr.

## [0.23.0] – 2026-10-31

### Neu

- **Mails im Erscheinungsbild [Marke]** (O-40, E-66, Variante A): Alle automatischen Mails, Mailings und Newsletter kommen als HTML mit Textfassung – dunkler Kopf mit eingebettetem Logo, Überschrift, grüner Streifen, Übersicht der Plätze als Tabelle mit Schildern (bestätigt, Platzangebot, Warteliste mit Position), lila Knopf mit Ersatzadresse, Fuß mit Impressum und Datenschutz. Neue Datei `mail_html_lib.php`, Logo `assets/logo/mail-logo.png`, Migration 18 (HTML-Fassung in der Warteschlange).
- **Eigene Plätze im Programm** (O-41, E-66, Variante B): Wer eingeloggt ist oder über den Link kommt, sieht auf der Startseite am eigenen Termin einen weißen Rahmen und ein Schild („Dein Platz“, „Platzangebot“, „Warteliste N“), die Zeile des Workshops ist markiert („Du: …“); auch in der Handy-Liste.

### Geändert

- Begriff **„Platzangebot“** statt „Platz frei für dich“ in Mails, „Meine Anmeldung“ und Team-Bereich; Betreff der Angebotsmail „Platzangebot: …“.
- Knöpfe in Mailings sind lila wie auf der Webseite.

## [0.22.0] – 2026-10-31

### Neu

- **Status-Seite unter Betrieb** (AP-15, E-65; nur BetreiberInnen, erste Seite im Reiter Betrieb): Ampel für Cron, Jobs, Mailversand, Datenbank, Sicherung, Fehlerprotokoll und Umgebung; was Aufmerksamkeit braucht, steht oben. Details je Zeile zum Aufklappen, Knopf „Jetzt prüfen“.
- **Cron-Anleitung auf der Seite:** Zeitplan und Befehl für den Shell-Cronjob mit dem richtigen Zielordner und Knopf „Kopieren“; die URL mit Token für den Ausweichweg erst nach Klick, das Anzeigen steht im Protokoll (neue Art „Betrieb“).
- **Fehlerprotokoll im Team-Bereich:** Größe und Einträge seit dem letzten Leeren, letzte 30 Zeilen auf Abruf, Leeren mit Nachfrage und Protokolleintrag.
- **Übersicht:** Rote Status-Zeilen erscheinen BetreiberInnen unter „Zu erledigen“.

### Geändert

- **`/health`** liefert dieselben Ampeln wie die Status-Seite (`zeilen`, `ampel`); `status` ist `fehler`, sobald eine Zeile rot ist (HTTP bleibt 200). Die Felder `datenbank` und `jobs` sind entfallen. Nach einer Neuinstallation steht `status` deshalb auf `fehler`, bis Cron und erste automatische Sicherung gelaufen sind.
- **Seite Betrieb:** Der Kasten Mailversand zeigt nur noch Testmail und Umleitung; die Zahlen stehen unter Status.
- BetreiberInnen sehen die Mail-Aufgaben auf der Übersicht als Status-Zeile statt doppelt.

## [0.21.6] – 2026-10-31

### Doku

- **Code-Review** mit drei Zielstellungen (Bugs, Sicherheit, Vereinheitlichung) in `docs/review-2026-10-31.md`: 14 Bugs, 12 Sicherheitspunkte, 53 Vereinheitlichungspunkte, Vorschlag für Arbeitspakete. Noch keine Behebung.
- **Konzept:** E-63 (Review-Behebung: Adresse von Team-Konten nur über Team-Konten, Storno ohne Ausloggen, ein PR je Paket), E-64 (site.css als alleinige Design-Vorlage, Mockups Archiv, CLAUDE.md angepasst; Shell-Cronjob als Standard, betrieb.md Schritt 6; technische Grenzen bleiben Konstanten, R-11 ergänzt), E-65 (Status-Seite unter Betrieb). **AP-14** Review-Behebung 1, **AP-15** Status-Seite, **AP-16** Review-Behebung 2 geplant mit Unterpunkten und Tests; O-42 bis O-46 entschieden, O-47 offen; Prüfprotokoll reserviert T-275 bis T-296.

## [0.21.5] – 2026-10-31

### Geändert

- **Editor überall mit derselben Leiste** (Admin 2026-10-31): Alle mehrzeiligen Felder (Texte der Startseite, Impressum, Datenschutz, Programm-Beschreibung, Kurzbio, Mailings) haben B, I, H · Liste, 1. Liste, Link, Bild, Knopf · HTML. Die Leiste ist an einer Stelle festgelegt (`EDITOR_LEISTE`, `editor_attribute()` in `inhalt_lib.php`). Ausnahmen: Platzhalter nur in Mails, einzeilige Felder (Titel, Untertitel, Beschreibung einer Newsletter-Liste) nur fett, kursiv, Link.
- **Bilder und Knöpfe im Programm-Popup und in Kurzbios**; der Aufräum-Job sucht Text-Bilder jetzt auch im Programm, im veröffentlichten Stand und bei den Dozierenden.

## [0.21.4] – 2026-10-31

### Behoben

- **„Meine Anmeldung“ zeigte dem Team-Konto keinen Team-Bereich** in der Leiste (Rückmeldung 2026-10-31): Seiten, die die Anmeldung selbst übergeben, haben das Team-Login nicht geprüft. Der Seitenkopf prüft es jetzt immer.

## [0.21.3] – 2026-10-31

### Geändert

- Testserver (`lauf.php` und Browser-Durchlauf) laufen wie der Hoster ohne Ausgabepuffer (`output_buffering=0`), damit solche Fehler im Test auffallen. Der Browser-Durchlauf prüft die Startseite nach dem Team-Login direkt, über das Logo und nach Zurück/Vor.

- **Impressum und Datenschutz** haben dieselbe Werkzeugleiste wie die Mailings, mit Knopf (Link als Schaltfläche) und HTML-Quelltext (Admin 2026-10-31). Knöpfe bleiben auf der Webseite Knöpfe.
- **Mailings:** Der Hilfetext unter dem Editor ist kürzer und erklärt die Platzhalter `{vorname}`, `{nachname}`, `{workshops}` und `{link}`.

### Behoben

- **Startseite zeigte eingeloggt den ausgeloggten Kopf** (Rückmeldung 2026-10-31, Staging, alle Browser): Der Seitenkopf schickte den Anfang der Seite, bevor er die Sitzung öffnete. Beim Hoster ist der Ausgabepuffer aus, danach lässt sich keine Sitzung mehr starten. Die Erkennung von Login, Konto und Einmal-Link läuft jetzt vor der ersten Ausgabe.

### Doku

Offene Punkte im Konzept:

- O-40: Mails im Erscheinungsbild [Marke].
- O-41: Eigene Workshops (angemeldet, Warteliste) im Programm der Startseite markieren – Mockup mit 2–3 Varianten.

## [0.21.2] – 2026-10-31

### Geändert

- **Browser-Prüfung gestuft** (R-12, E-62): Stufe 1 `lauf.php` immer, Stufe 2 gezielt (`WS_STUFE=2 WS_SEITEN=…`, Chromium, Handy und breiter Desktop, ca. 1 Minute), Stufe 3 der volle Lauf bei Arbeitspaket-Ende, gemeinsamen Teilen, vor Produktion und spätestens nach 5 PRs. Der Durchlauf kennt dafür `WS_STUFE`, `WS_SEITEN` und `WS_BREITEN`.

## [0.21.1] – 2026-10-31

### Geändert

- **Knopf-Standard Variante A** (Entwurf 6): Zweit- und Gefahr-Knöpfe mit 2-px-Ring statt getönter Fläche, beim Hover leicht gefüllt (Admin 2026-10-31).
- Team-Bereich: der aktive Unterpunkt (z. B. Betrieb → Texte) ist eine lila Fläche statt eines dünnen Strichs.
- Statistik: die EFN-Zeile in der Kachel „Angemeldet“ entfällt.

## [0.21.0] – 2026-10-31

Team-Konten aufgeräumt, Meldungen auffälliger (AP-13, E-61).

### Geändert

- **Team-Konten:** je Zeile nur noch ein Knopf „Bearbeiten“ mit Menü (Veranstaltungen, Rolle ändern, Passwort-Link, zweiten Schritt zurücksetzen, Konto sperren); jede Aktion läuft im Dialog. Zurücksetzen und Sperren fragen jetzt nach.
- **Meldungen** (Fehler, Hinweis, Erfolg): volle Farbe mit dunkler Schrift und Icon statt eines schmalen Strichs; liegt eine Fehlermeldung außerhalb des Bildschirms, scrollt die Seite dorthin.

## [0.20.0] – 2026-10-31

Team-Navigation und Rechte je Veranstaltung (AP-12, E-60).

### Neu

- **Rechte je Veranstaltung:** Admins sind für alle (auch künftige) oder nur ausgewählte Veranstaltungen freigeschaltet (Betrieb → Team-Konten) und sehen überall nur diese – auch bei Personen, Konten und im Protokoll. BetreiberInnen sehen alles.
- **Wechsler** rechts neben dem Seitentitel statt der Leiste; BetreiberInnen mit „Neue Veranstaltung“.
- **Reiter Betrieb** (nur BetreiberInnen): Veranstaltungen, Team-Konten, Newsletter, Texte (Impressum, Datenschutz), Betrieb. Oben steht „Mailings“ statt „Kommunikation“; Startseiten-Texte unter Verwaltung → Startseite.
- **Veranstaltungen löschen** (nur BetreiberInnen, nicht die aktuelle): Kürzel eintippen, vorher automatische Sicherung; CME-Nachweise bleiben.
- **Protokoll** mit Veranstaltung und Filter (gewählte, alle, ohne Veranstaltung).
- **Personen-Menü** neu: Kopf zum Lesen, Punkte mit Icons (Phosphor, MIT), Hover-Ring; ohne Team-Bereich.
- **Mein Konto** neu sortiert: Profil (mit Rolle und Veranstaltungen), Deine Veranstaltungen, Newsletter; „Einloggen und Sicherheit“ in einer Kachel mit verständlichen Bezeichnungen.
- **Kopfleiste bleibt stehen**; auf dem Handy beim Scrollen nach unten nur ein „Menü“-Knopf.
- Beispieldaten: Ada (Admin nur für den Fortbildungsabend).

### Geändert

- **Knopf-Standard:** getönte Fläche statt Rand; alle Ränder in ganzen Pixeln (vorher 1,5 px, wirkte unrund).
- Team-Bereich grün in der Kopfleiste.
- Die Rolle heißt überall „BetreiberIn“.
- Mailings an Newsletter-Listen, Newsletter und sein Export nur für BetreiberInnen.
- Migration 17: `konto.alle_veranstaltungen`, `konto_veranstaltung`, `audit.veranstaltung_id`.

### Behoben

- Die Startseite erkannte eingeloggte Team-Konten nicht (Personen-Menü fehlte, Staging).
- Anmeldungen und Plätze anderer Veranstaltungen ließen sich im Team-Bereich über ihre Nummer öffnen.

## [0.19.1] – 2026-10-31

### Geändert

- Beispieldatensatz mit drei Veranstaltungen: neu ein abgeschlossener „Fortbildungsabend klinische Notfallmedizin“ (Vortragsabend ohne Essen und Workshops, mit Punkten; Lea und Kai da, Nora nicht erschienen); Browser-Durchlauf prüft seinen Rückblick.
- Teilnahmebescheinigung: Fußzeile in einer Zeile – links „Teilnahme vom Team erfasst · Nr.“, rechts die Webadresse, beides grün; ein langer Kammer-Hinweis steht darüber.

## [0.19.0] – 2026-10-31

Abschluss und Datenschutz (AP-9, E-59).

### Neu

- **Fristen automatisch** (Job `datenschutz`, stündlich): Anmeldungen ohne Konto werden 14 Monate nach der Veranstaltung geleert (Zahlen für die Statistik bleiben); Protokoll nach 14 Monaten, Logins nach 90 Tagen gelöscht.
- **CME-Nachweise:** vor dem Leeren werden Name, EFN und Punkte der anwesenden ÄrztInnen getrennt abgelegt und 10 Jahre aufbewahrt; Kasten mit Export unter Betrieb (nur Betreiber).
- **Automatische Sicherung** alle 3 Stunden mit Staffelung (alle der letzten 3 Tage, bis 7 Tage je Tag, bis 14 Tage je 3 Tage, bis 28 Tage je Woche); von Hand angelegte werden nach 90 Tagen gelöscht.
- **Textvorschlag Datenschutzerklärung** in `docs/datenschutz-vorschlag.md` (kein Rechtsrat).
- Tests: Gesamtablauf mit zwei Personen (T-202), Fristen, Sicherungsplan.

### Geändert

- Migration 16: Tabelle `cme_nachweis`, Spalte `anmeldung.anonymisiert_am`.
- Geleerte Anmeldungen erscheinen im Team-Bereich als „(Daten geleert)“.
- Automatische Sicherungen stehen nicht im Protokoll.
- Repo-Prüfung (T-204): Name des Hosters und Bezüge auf die frühere Organisation aus README, Konzept, Betriebsdoku, Prüfprotokoll und Code-Kommentaren entfernt.

## [0.18.0] – 2026-10-31

Mehrere Veranstaltungen (AP-11, E-58).

### Neu

- **Veranstaltungen:** Symposien und Abende mit demselben Grundmuster; immer eine aktuelle auf der Startseite, jede unter ihrem Kürzel (`/wintersymposium2027`) erreichbar.
- **Verwaltung → Veranstaltungen:** anlegen (leer oder als Kopie mit Einstellungen, Texten und Programm), aktuell machen, abschließen, Entwürfe löschen.
- **Auswahl im Team-Bereich:** Leiste unter der Navigation; alle Seiten gelten für die gewählte Veranstaltung.
- **Abgeschlossene Veranstaltungen** sind nur noch zum Ansehen da (Rückblick unter dem Kürzel, Team-Bereich ohne Speichern); Exporte und Zertifikate bleiben.
- **Mein Konto → Deine Veranstaltungen:** alle besuchten Veranstaltungen mit Zertifikat.
- **Daten übernehmen:** Wiederkehrende ohne Konto bekommen einen Link, mit dem das Anmeldeformular vorausgefüllt ist.
- Neue Einstellungen: Kürzel, Kurzname, Art, Bausteine (Essenswahl, Fortbildungspunkte, Teilnahmebescheinigung).
- „Zu erledigen“ erinnert nach dem Veranstaltungstag ans Abschließen.

### Geändert

- Migration 15: alle bisherigen Daten gehören zur Veranstaltung „wintersymposium2027“ (aktuell).
- Mails, Kopfzeilen und Seitentitel nennen den Kurznamen der Veranstaltung statt fest „Wintersymposium“.
- Die Unterschrift des Zertifikats liegt je Veranstaltung.

## [0.17.0] – 2026-10-30

Teilnahme und Zertifikate (AP-10, E-57).

### Neu

- **Team → Anmeldungen → Teilnahme:** Alle mit Platz gelten als anwesend; „nicht erschienen“ (und „doch da“) beim Symposium und je Workshop eintragen, auch auf dem Handy; Suche und Filter; alles im Protokoll.
- **Unterschriftenliste als PDF:** alle Teilnehmenden oder nur ÄrztInnen mit der EFN als Barcode (Code 128, `*EFN*`; ohne EFN ein Feld fürs Etikett), sortiert nach Nachname, Vorname oder Berufsgruppe.
- **Teilnahmebescheinigung** nach Entwurf C: Name, EFN, Vorträge, besuchte Workshops, Punkte, Kammer, VNR, Unterschrift als Bild, Nummer; hell und zu Hause druckbar.
- **Freischalten** einzeln oder für alle Anwesenden (ab dem Veranstaltungstag) mit Mail „Deine Teilnahmebescheinigung ist da“; Download unter „Meine Anmeldung“. Ohne Anwesenheit kein Zertifikat.
- Neue Einstellungen: Name und Auflage der Veranstaltung, CME-Kategorie, Name und Rolle unter der Unterschrift.
- Statistik: Kachel „Anwesenheit“ mit Zahlen.

### Geändert

- CME-Liste enthält nur noch anwesende ÄrztInnen.
- Die Sicherung enthält auch die Unterschrift des Zertifikats.

### Behoben

- **Rundmails blieben liegen**, sobald am Tag 4–9 Mails verschickt waren: Das Tageslimit wurde in der Datenbank als Text verglichen (Fehler seit 0.6.0).

## [0.16.0] – 2026-10-30

Export als Excel und PDF (E-56, O-35).

### Neu

- **Excel (xlsx)** für alle Exporte: Kopfzeile in Lila, beim Scrollen fest, mit Filter; Datum als echtes Datum; Texte werden nie als Formel ausgeführt.
- **PDF (A4) im Branding** zum Ausdrucken: Teilnehmende (quer, ohne E-Mail), Listen je Termin, Wartelisten, Essen, CME, Statistik – mit Logo, Stand, Filter und Seitenzahlen.
- **Liste je Termin für Dozierende:** je Termin eine Seite mit Ort, Leitung und Belegung, ohne E-Mail; auch einzeln unter „Workshops“.
- Knöpfe **CSV · Excel · PDF** unter Statistik, beim Termin und je Newsletter-Liste (dort ohne PDF).
- Fremdbestandteil tFPDF 1.34 (LGPL-2.1) in `server/lib/vendor/tfpdf/`, Schriften und Logo für die PDFs in `server/pdf/`.

### Geändert

- Das Protokoll nennt beim Export das Format.

## [0.15.0] – 2026-10-30

Passkeys (E-55, O-14).

### Neu

- **Mit Passkey einloggen:** ohne Passwort, mit Fingerabdruck, Gesicht oder Geräte-PIN; für Team-Konten ersetzt der Passkey Passwort und zweiten Faktor.
- **Mein Konto → Passkeys:** anlegen (mit Passwort bestätigt), umbenennen, entfernen; bis zu 10 je Konto.
- Erster Team-Login: „Passkey“ als erste Wahl für den zweiten Faktor, danach Wiederherstellungscodes.
- Prüfung nach WebAuthn (übernommen aus NAdoku, Signatur über OpenSSL): Nutzerprüfung verlangt, Zähler gegen kopierte Passkeys, keine Gerätedaten.

### Geändert

- Code per E-Mail lässt sich ausschalten, wenn App oder Passkey eingerichtet sind.
- Links, die eine Nachfrage öffnen („Entfernen“, „Entwurf löschen“), sehen wieder wie Links aus.

## [0.14.0] – 2026-10-30

Ein Editor, ein Konto, Navigation, Löschfrist (E-54).

### Neu

- **Ein Editor überall:** derselbe Editor wie bei den Mailings für Texte, Programm-Beschreibungen, Kurzbios und Listen-Beschreibungen; Knöpfe zeigen den Zustand und schalten an und aus; **nummerierte Liste**.
- **Ein Konto für alles:** eine Sitzung für Team und Teilnehmende; Team-Mitglieder melden sich mit dem eigenen Konto zum Symposium an.
- **Personen-Menü** oben rechts: Meine Anmeldung, Mein Konto, Team-Bereich, Ausloggen.
- **Team-Navigation** in sechs Bereichen mit angehängten Unterseiten.
- **Löschfrist:** Konten Teilnehmender nach 14 Monaten ohne Login gelöscht, Erinnerung 30 Tage vorher; Login setzt die Frist neu.

### Geändert

- Team-Konten fragen den zweiten Faktor direkt beim Login ab; „Mein Konto“ ist eine Seite für alle, der zweite Faktor unter `/konto/zweitfaktor`.
- Eingeloggt zeigt „Meine Anmeldung“ kein Login-Feld mehr.
- Texte werden als bereinigtes HTML gespeichert; die Markdown-Auszeichnung entfällt (Start-Texte einmal umgewandelt, Migration 12).

### Entfernt

- Werkzeugleiste für Markdown (`texte.js`) und der Reiter „Mein Konto“ im Team-Bereich (`/team/profil` leitet zu `/konto`).

## [0.13.0] – 2026-10-30

Rückmeldungen des Admins vom 30.10. (2): Programm (E-53).

### Neu

- **Ziehen mit dem Finger** auf Handy und Tablet; die Zeile läuft mit, am Rand rollt die Seite.
- **Dozierende je Termin**, wenn ein Termin vom Workshop abweicht; Startseite zeigt „mit …“.
- **Vorträge, Fallbesprechungen und Stationen in Workshop-Blöcken** (Feld oder Ziehen), im Zeitraster und in der Handy-Liste.
- Neue Termin-Zeilen mit „Entfernen“.

### Geändert

- Einfügelinie mittig zwischen zwei Einträgen, unter einem Block unter dem ganzen Block; Feld „Hierher ziehen: ans Ende“ entfällt.

### Behoben

- „Programmpunkt löschen“: Dialog erschien unten, „Ja, löschen“ wirkte nicht (betraf jeden Dialog, dessen Formular ein Feld „id“ hat).

## [0.12.0] – 2026-10-30

AP-7: Newsletter (E-52).

### Neu

- **Newsletter-Listen** „Wintersymposium“ und „[Marke]“ mit Double-Opt-In; Seite `/newsletter` (Link in der Fußzeile, Hinweis auf der Startseite).
- Bestätigen, Listen ändern und **Abmelden mit einem Klick** (Link in jeder Mail und List-Unsubscribe); Abgemeldete werden gelöscht.
- Häkchen bei der Symposium-Anmeldung: nach der Bestätigung eine eigene Newsletter-Bestätigung.
- **Team → Newsletter:** Listen, Abonnierende, Einladen, CSV; Statistik je Liste.
- Mailings an eine oder mehrere **Newsletter-Listen** (jede Person einmal, Absendername der Liste).
- „Mein Konto“ (Teilnehmende): Newsletter an- und abwählen.

## [0.11.0] – 2026-10-30

Rückmeldungen des Admins zu Staging (E-51).

### Neu

- **Einheitlicher Bestätigungsdialog** (Entwurf C): jede Nachfrage als Fenster über der Seite, grün bestätigen, rot löschen/verwerfen, lila Info; auf dem Handy von unten.
- **Zwei-Faktor-Authentifizierung per E-Mail-Code**, für alle frei wählbar; neuer Abschnitt unter „Mein Konto“ (App einrichten, Code per E-Mail, Wiederherstellungscodes).
- **Programm:** Workshops und Stationen ausdrücklich einem Block zuordnen (Feld oder auf den Block ziehen); „ans Ende“ ziehen.
- **Texte:** Auszeichnung nach CommonMark (Teilmenge), Werkzeugleiste und Bilder.
- **Protokoll:** Admins sehen nur ihre Bereiche; Betreiber können Einträge ausblenden; Filter als Knöpfe.
- **Einstellungen** sind gesperrt, bis man „Entsperren“ wählt.

### Geändert

- Navigation: grüner Knopf „Anmelden“ bzw. „Meine Anmeldung“; vor dem Anmeldestart Hinweis statt „Link per Mail“; kein „Team“-Link in der Fußzeile; kürzere Login-Texte.
- Programm: weiße Einfügemarke, ein Label „nicht veröffentlicht“, hellroter Hinweisbalken, „Programmpunkt löschen“ neben Speichern.
- Statistik ohne Kachel „EFN angegeben“; Abstand Kicker–Titel bei Umlauten; Rolle neben dem Namen mittig.

### Behoben

- Als Team-Mitglied wirkte „Deine Anmeldung“ wie ausgeloggt.

## [0.10.0] – 2026-10-30

AP-6: Mailings und Team-Mails (E-50).

### Neu

- **Mailings** (neuer Reiter): Rundmails an Teilnehmende mit Empfängerauswahl (alle Angemeldeten, Wartelisten, ohne Essen, je Workshop-Termin, optional Berufsgruppe), Editor mit Fett, Kursiv, Überschrift, Liste, Link, Knopf, Bild und Platzhaltern ({vorname}, {nachname}, {workshops}, {link}), HTML-Ansicht, Vorschau für Handy und Desktop, Testmail an mich, Planen, Senden mit Nachfrage, Abbrechen, Archiv mit Empfängerliste, „Als neue Mail kopieren“.
- Bilder werden hochgeladen, verkleinert und in die Mail eingebettet (keine fremden Server).
- Zweites Postfach **newsletter@** mit eigenem Tageslimit (config.php); Mailings verteilen sich auf mehrere Tage, Bestätigungen gehen vor.
- **Team-Mails:** Einladung neuer Team-Mitglieder per Mail; „Passwort vergessen?“ auch für Team-Konten.
- Betrieb: Stand und Absender je Postfach.

### Geändert

- Formularfelder bleiben auf dem Handy in der Breite des Bildschirms (WebKit).
- Testdaten enthalten zwei Mailings (gesendet und Entwurf mit Bild).

## [0.9.0] – 2026-10-29

AP-5: Team-Bereich (E-49).

### Neu

- **Übersicht** wie im Mockup: Kennzahlen, „Zu erledigen“ (freie Plätze mit Warteliste, Mail-Fehler, ablaufende Angebote, unveröffentlichtes Programm), Workshop-Termine, Essen.
- **Personen:** Suche, Filter mit Zahlen, Person auswählen und daneben bearbeiten – auch nach den Stichtagen. Überbuchen und Tausch nur nach Bestätigung. Platz geben, Angebot schicken, von der Warteliste nehmen, stornieren, Person anlegen, Einmal-Link senden; Konten: Passwort-Link, sperren, löschen, Rolle vergeben (Betreiber, mit Code). Mail an die Person, außer „ohne Mail“.
- **Workshops:** Termine mit Belegung, Teilnehmende und Warteliste je Termin, Aktionen und Liste als CSV.
- **Statistik** mit Filter nach Berufsgruppe (Kennzahlen, Verlauf, Termine, Berufsgruppen, Institutionen, Essen) und **Export** als CSV für Excel (Teilnehmende, Termine, Wartelisten, Essen, CME, Statistik).
- **Texte:** Startseite bearbeiten; Impressum und Datenschutz für Betreiber.
- **Protokoll:** Audit-Einträge mit Filter und Suche.
- **Betrieb** (vorher „Daten“): Hostnamen und Absender der System-Mails.

### Geändert

- „Anmeldungen“ heißt jetzt „Personen“ (alte Adresse leitet weiter).
- Tabellen zeigen in der Kartenansicht wieder ihre Spaltenbeschriftungen.
- Browser-Durchlauf: Prüfung auf Abgeschnittenes ohne Screenreader-Beschriftungen und Eingabefelder.

## [0.8.1] – 2026-10-29

Rückmeldungen des Admins.

### Neu

- Team-Bereich → „Daten“: Kasten „Mailversand“ mit Stand (eingerichtet, Absender, Warteschlange, letzter Fehler) und „Testmail an mich“, die sofort versendet und die Antwort des Mailservers zeigt.
- Versionsanzeige in der Fußzeile außerhalb der Produktion und auf der Team-Übersicht.

### Geändert

- Programm: Ziehen fügt jetzt **zwischen** zwei Punkte ein (grüne Linie zeigt davor oder dahinter). Der Punkt beginnt, wo der darüber endet; nachfolgende Vorträge, Fälle, Pausen und Workshop-Blöcke (samt Terminen und Stationen) rücken nach hinten, bis eine Lücke reicht.
- Abstand der Zwischentitel auf den Team-Seiten (z. B. „Workshop-Termine“, „Personen“).

## [0.8.0] – 2026-10-29

AP-4b: Konten für Teilnehmende (E-48).

### Neu

- Konto anlegen auf drei Wegen: Häkchen beim Anmelden (Passwort nach dem Bestätigungslink), „Konto anlegen?“ auf „Deine Anmeldung“, oder ohne Anmeldung unter `/konto/neu` mit Bestätigung per Mail (Spamschutz wie die Anmeldung).
- Ein Login für alle: `/einloggen` und Kasten „Einloggen“ auf „Deine Anmeldung“ (wie im Mockup). Teilnehmende ohne zweiten Faktor, Team-Konten weiter zum Code.
- „Mein Konto“ (`/konto`): Passwort festlegen und ändern (mindestens 10 Zeichen), Profil, neue Adresse (gilt nach Bestätigung, Anmeldung zieht mit), Konto löschen mit Wahl, ob die Anmeldung bleibt.
- „Passwort vergessen“ per Mail-Link (48 h, einmal).
- Bestätigte Konten und Anmeldungen mit gleicher Adresse werden verknüpft; eingeloggt anmelden ohne zweite Bestätigung, Angaben vorausgefüllt.
- Navigation mit „Mein Konto“; Team-Liste „Anmeldungen“ mit Spalte Konto.
- Job räumt unbestätigte Konten nach 48 h auf.
- Testdaten: Lea hat ein Konto (erfundenes Test-Passwort).

### Geändert

- `/einloggen` ist der Login für alle Konten (vorher nur Team).

## [0.7.0] – 2026-10-29

Sicherung, Wiederherstellung und Testdaten (E-47).

### Neu

- Team-Bereich → „Daten“ (nur Betreiber): Sicherung aller Daten (Tabellen und Fotos) als gzip-Datei auf dem Server, Liste mit Datum, Anlass und Größe; Herunterladen und Wiederherstellen nur mit dem eigenen Code aus der App; Wiederherstellen sichert vorher den jetzigen Stand und lehnt unvollständige oder neuere Sicherungen ab.
- „Testdaten laden“ (nur Staging und Entwicklung): ersetzt Programm, Dozierende, Anmeldungen und Einstellungen durch den Beispieldatensatz; Team-Konten bleiben; vorher automatische Sicherung.
- Mail-Umleitung für Staging: `mail.umleiten_an` in der `config.php` schickt alle Mails an eine Adresse, der Empfänger steht im Betreff.

### Geändert

- Der Test-Beispieldatensatz liegt jetzt in `server/testdaten/` (statt `tools/testdaten/`) und wird mit ausgeliefert, damit Staging ihn laden kann. Außerhalb des Webroots, nicht über das Web erreichbar.
- Ein Testfall zur Mail-Warteschlange wartet jetzt kurz auf den Vermerk in der Datenbank (lief vereinzelt zu früh).

## [0.6.0] – 2026-10-29

AP-4: Anmeldung, Einmal-Links, Warteliste und Nachrücken.

### Neu

- Anmeldung unter `/anmelden`: Vorname, Nachname, E-Mail, Berufsgruppe, Klinik/Institution, EFN (nur bei ÄrztInnen, freiwillig, mit Prüfziffer), Essen, Workshop-Wahl, Newsletter-Wunsch, Einwilligung. Workshop-Wahl wie im Mockup: je Workshop ein fester Termin, überschneidende Termine sofort gesperrt (mit Grund), volle Termine auf die Warteliste, Limit und Pflicht aus den Einstellungen. Ist das Symposium voll, geht die Anmeldung auf dessen Warteliste.
- Bestätigung per Mail: Erst der Klick auf den Link macht die Anmeldung gültig. Bis dahin hält sie ihre Plätze; neue Einstellung „Bestätigungsfrist“ (Start 48 h, Admin), danach verfällt sie.
- „Deine Anmeldung“ (`/deine-anmeldung`): Einstieg mit „Link per Mail“ (gleiche Antwort für jede Adresse), Übersicht mit Status und Wartelisten-Platz, Workshops, Essen und Daten ändern (neue Adresse erst nach Bestätigung), stornieren. Stichtage stehen am jeweiligen Knopf und sperren nach Ablauf.
- Einmal-Links: 48 Stunden gültig, einmal benutzbar, nur als Hash gespeichert; erst der Klick auf „Weiter“ verbraucht sie (Mail-Scanner entwerten sie nicht).
- Wartelisten je Workshop-Termin und für das Symposium; Nachrücken mit Angebot per Mail, Annahmefrist, Weitergabe ans Listenende bei Ablauf und Grenze vor der Veranstaltung. Überschneidet sich ein Angebot mit einem festen Termin oder betrifft es denselben Workshop, zeigt die Seite den Tausch und führt ihn erst nach Bestätigung aus.
- Gleiche Adresse zweimal: keine zweite Anmeldung; die Adresse bekommt den Link zur bestehenden.
- Spamschutz an den öffentlichen Formularen: Honigtopf, Mindestdauer, Rechenaufgabe im Browser (aus NAdoku), Ratenschutz, Liste von Wegwerfadressen.
- Mailversand (Grundlage aus AP-6 vorgezogen): SMTP mit TLS oder STARTTLS, Warteschlange mit Priorität, Tageslimit und Wiederholungen, Vorlagen für alle Anmelde-Mails; Versand direkt nach der Antwort und per Job; Inhalt und Empfänger nach dem Versand gelöscht. Konfiguration in `config.php` (Abschnitt `mail`).
- Jobs `anmeldung` (Fristen, Angebote, Nachrücken) und `mail` (Warteschlange).
- Startseite: „Jetzt anmelden“ und „Anmeldung ändern“, freie Plätze „X / Y“ aus den Anmeldungen; Navigation mit grünem „Anmelden“, „Deine Anmeldung“ und nach dem Link Name und „Ausloggen“. Workshop-Popups mit freien Plätzen, Wartenden und Knopf zur Anmeldung.
- Team-Reiter „Anmeldungen“ (nur lesen): Zahlen, Workshop-Termine mit Belegung und Warteliste, alle Anmeldungen mit Filter; Hinweis auf der Übersicht, wenn der Mailversand nicht eingerichtet ist.
- Test-Beispieldatensatz um Einstellungen (relativ zu heute) und Anmeldungen erweitert; Tests für Regeln, Links, Tausch, Nachrücken, Fristen, Paralleltest (20 gleichzeitige Anmeldungen auf 1 Platz) und den Ablauf über HTTP; Browser-Durchlauf mit Anmeldung, Mail, Bestätigung, Ändern, Angebot und Tausch.

### Geändert

- Programm: Belegte Plätze kommen aus den Anmeldungen. Veröffentlichen lehnt ab, wenn ein Termin mit vergebenen Plätzen fehlt oder zu klein ist, und entfernt Wartelisten entfallener Termine.
- Beispielprogramm im Testdatensatz: Termin WS 02 20:30 hat 2 Plätze (für Warteliste und Nachrücken).

## [0.5.1] – 2026-10-29

### Geändert

- Prüfprotokoll: Die AP-3-Prüfungen T-130 bis T-136 hatten dieselben Nummern wie die geplanten AP-4-Prüfungen. Sie heißen jetzt T-216 bis T-222 (T-130→T-216 Sperren und Sitzungen, T-131→T-217 Ratenschutz Login, T-132→T-218 Notweg Kommandozeile, T-133→T-219 Browser-Durchlauf, T-134→T-220 Notzugang im Browser, T-135→T-221 Bitwarden, T-136→T-222 Veranstaltungs-Einstellungen). Ältere Einträge in diesem Changelog nennen noch die alten Nummern.

## [0.5.0] – 2026-10-29

AP-3 Schritt 3: Programm.

### Neu

- Reiter „Programm“ im Team-Bereich: Tagesplan nach Uhrzeit mit Programmpunkten der Typen Vortrag, Fallbesprechung, Workshop (mit Terminen und Plätzen je Termin, „Bring“, Notiz vom Team), offene Station, Workshop-Block und Pause/Info. Ein Workshop-Block sammelt automatisch alle Workshop-Termine und Stationen in seiner Zeit.
- Speichern ist nicht Veröffentlichen: Änderungen sind im Plan markiert („neu“, „gespeichert · nicht veröffentlicht“), ein roter Banner zeigt den offenen Stand mit Vorschau, Verwerfen und „Jetzt veröffentlichen“. Die Startseite zeigt nur den veröffentlichten Stand. Ohne Uhrzeit lässt sich nicht veröffentlichen.
- Ziehen am Griff ⋮⋮: Ablegen auf einer Zeile schlägt deren Ende als neuen Beginn vor (auf einem Block dessen Beginn); die Dauer bleibt, ein Block nimmt seine Inhalte mit. Neue Punkte ohne Uhrzeit stehen oben hell-lila.
- Termine: „+ Termin“ und „Duplizieren“ (nächster Termin im Anschluss, gleiche Dauer und Plätze); Hinweis, wenn ein Raum doppelt belegt ist.
- Dozierende als eigene Liste (Name, Funktion, Kurzbio, Foto optional), mehreren Punkten zuordenbar. Fotos werden quadratisch auf 480 px verkleinert, ohne Metadaten gespeichert und unter `/bild/` ausgeliefert; verwaiste Fotos räumt der Job „aufraeumen“ weg.
- Startseite: Programm mit Popups für Vorträge, Fallbesprechungen, Workshops und Stationen (Dozierende, Termine mit freien Plätzen, Notiz-Zettel); Workshop-Block auf dem Desktop als Zeitraster, auf dem Handy als Liste.
- Test-Beispieldatensatz `tools/testdaten/beispieldaten.php`: erfundenes Programm für den Browser-Durchlauf; wächst mit jedem Arbeitspaket.
- Browser-Durchlauf: Programm-Pflege (Formular, Typwechsel, Termine, Ziehen, Verwerfen), Dozierende, Vorschau, Zeitraster und Liste, Bildschirmfotos geöffneter Popups. Die Prüfung auf Abgeschnittenes gilt jetzt für jeden Rahmen mit overflow, nicht nur für Tabellen.

### Behoben

- Test zum Wiederholungsschutz der Einmalcodes schlug zufällig fehl, wenn zwischen zwei Aufrufen eine 30-Sekunden-Grenze lag (Fehler im Test, nicht in der Anwendung).
- Kästchen in Formularfeldern bekamen die Maße der Textfelder.
- Browser-Durchlauf: Chromium und Firefox zeigten Datums- und Zeitfelder im US-Format (AM/PM), weil nur die Sprache, nicht die Umgebung des Browserprozesses deutsch war. Jetzt mit `LANG=de_DE.UTF-8`; die Bildschirmfotos zeigen 24 h und TT.MM.JJJJ.

### Entfernt

- Beispielprogramm auf der Startseite (`server/seiten/teil_beispielprogramm.php`, aus 0.2.2); ohne veröffentlichtes Programm steht dort ein Hinweis.

## [0.4.0] – 2026-10-29

AP-3 Schritt 2: Veranstaltungs-Einstellungen.

### Neu

- Reiter „Einstellungen“ im Team-Bereich (Admin und Betreiber): Veranstaltung (Datum, Beginn, Ende, Ort, Gesamtkapazität), Fortbildungspunkte (Anzeige, Punkte, Kammer, Veranstaltungsnummer), Anmeldung (Zeitraum, Workshops je Person, Workshop-Wahl), Nachrücken (Annahmefrist, Grenze), Stichtage für Workshops, Essen und Storno, Berufsgruppen. Ein Katalog in `lib/veranstaltung_lib.php` beschreibt Typ, Startwert und Grenzen jeder Einstellung.
- Prüfung beim Speichern mit Meldung am Feld (auch Zusammenhänge: Ende nach Beginn, Stichtage nicht nach der Veranstaltung); Zeiten in Ortszeit, gespeichert in UTC; Änderungen im Audit-Protokoll.
- Startseite: Eckdaten kommen aus den Einstellungen; Hinweis „Anmeldung ab …“, solange die Anmeldung noch nicht offen ist.
- Browser-Durchlauf: Einstellungsseite mit Fehlerfall und Speichern; Browser mit deutscher Sprache und Zeitzone.

### Geändert

- Team-Reiter brechen auf schmalen Bildschirmen in eine zweite Zeile um, statt rechts aus dem Bild zu laufen.

### Entfernt

- Fester Eckdaten-Platzhalter auf der Startseite (aus 0.2.1).

## [0.3.1] – 2026-10-29

### Neu

- Browser-Durchlauf prüft auf jeder Seite, dass Code-Felder ein solches Stichwort tragen und kein Passwortfeld sind.

### Behoben

- Bitwarden füllte den Code aus der Authenticator-App in Firefox nicht ein: Die Code-Felder heißen jetzt `totp` statt `code`. Firefox gibt `autocomplete="one-time-code"` nicht an Erweiterungen weiter, Bitwarden sucht dann nach Stichwörtern wie `totp` (Lösung aus dem Familien-Server, dort `docs/erkenntnis-bitwarden-einmalcode.md`).

## [0.3.0] – 2026-10-29

AP-3 Schritt 1: Konten und Team-Login.

### Neu

- Team-Login unter `/einloggen` (Link „Team“ in der Fußzeile): Passwort, dann Pflicht-Zweitfaktor mit einer Authenticator-App (TOTP nach RFC 6238). Beim ersten Login Einrichtung mit QR-Code oder Schlüssel zum Abtippen, danach zehn Wiederherstellungscodes (einmal angezeigt, nur als Hash gespeichert). Kein Code gilt zweimal. Kern übernommen aus NAdoku, Passkeys folgen später.
- Team-Bereich `/team` mit den Reitern Übersicht, Mein Konto (Passwort ändern, neue Wiederherstellungscodes) und Team-Konten (nur Betreiber). Name, Rolle und „Ausloggen“ in der Navigation.
- Team-Konten: Konto anlegen mit Einrichtungslink (72 h, einmal benutzbar, wird dem Betreiber angezeigt, solange es keinen Mailversand gibt), Passwort-Link, zweiten Faktor zurücksetzen, sperren, Rolle ändern nur mit eigenem Code. Das eigene Konto ist dort gesperrt, und es bleibt immer ein aktiver Betreiber.
- Ratenschutz für Login, Codes und Einrichtungslinks; gleiche Meldung und Laufzeit für bekannte und unbekannte Adressen.
- Notzugang für Betreiber unter `/notzugang` (O-34): mit dem Installationsschlüssel aus der config.php wird der zweite Faktor eines Betreiber-Kontos zurückgesetzt und ein Passwort-Link angezeigt; 3 Versuche je Stunde, Audit-Eintrag, nicht verlinkt.
- Notweg auf der Kommandozeile: `cli/konto.php` (Liste, Link erzeugen, zweiten Faktor zurücksetzen).
- Browser-Durchlauf (R-12): `tools/browser/einrichten.sh` richtet Chromium, Firefox und WebKit in der Sandbox ein, `tools/browser/durchlauf.js` prüft alle Seiten und Abläufe in den drei Engines auf Handy-, Tablet-, schmaler und breiter Desktopbreite, mit Auswahlfeldern, Aufklapp-Elementen, Popups, Überstand und Konsolenfehlern.
- QR-Code lokal erzeugt: `assets/vendor/qrcode.js` (qrcode-generator 2.0.4, MIT) und `assets/qr.js`, übernommen aus NAdoku.

### Geändert

- Datenbank (Migration 4): eine Tabelle `konto` mit Rollen (Teilnehmend, Admin, Betreiber) ersetzt `team_konto`; vorhandene Konten werden mit gleicher id übernommen und richten beim ersten Login den zweiten Faktor ein. Neue Tabellen `konto_code` (Wiederherstellungscodes) und `konto_link` (Einrichtungs- und Passwortlinks, nur Hash).
- Installer legt den ersten Betreiber in `konto` an und verweist danach auf das Einloggen.
- Login-Seiten sind wie der Team-Bereich von der Wartung ausgenommen.
- Tabellen im Team-Bereich (Klasse `.karten`) werden unter 960 px als Karten dargestellt statt rechts abgeschnitten.
- Aufräum-Job löscht abgelaufene Einrichtungslinks.

- Favicon besser erkennbar (Variante B): Auf hellen Oberflächen füllt das lila Bildzeichen die nachtblaue Kachel fast ganz aus statt nur zu drei Vierteln; bei 16 px war es vorher kaum zu erkennen. Auf dunklen Oberflächen unverändert. `favicon.ico` neu erzeugt.

## [0.2.1] – 2026-10-29

### Geändert

- Konzept: offene Punkte O-23 bis O-32 aus der Mockup-Runde entschieden und als E-42 eingetragen (Nachrücken bei Überschneidung, Statusfarben, grüner Anmelde-Knopf, „Anmelden“/„Einloggen“, Konten mit Rollen, Mailings und Newsletter, EFN-Barcode Code 128, Anwesenheit nur mit Ausnahmen, Empfängerliste im Mail-Archiv); R-02, E-22, E-40 und E-41 angepasst; O-33 (Löschfrist der Empfängerlisten) neu.
- Prüfprotokoll: AP-2 auf Staging abgenommen.
- Konzept: Team-Login (Konten-Tabelle mit Rollen, Passwort, zweiter Faktor) aus AP-5 in AP-3 vorgezogen; O-33 entschieden; Symposium als Abendveranstaltung 18:00–22:00 eingetragen.
- Startseite: Überschrift der Infokästen „Für alle, die da sind, wenn andere frei haben“ statt „… den Piepser tragen“ (passt für Notaufnahme und Rettungsdienst, Nächte und Wochenenden); Migration 3 ändert den Text, solange er noch nicht bearbeitet wurde. Mockup angepasst.
- Startseite: Infokasten „Für wen“ mit neuer Aufzählung der Zielgruppen (Pflegende, NotfallsanitäterInnen, MFA, ÄrztInnen, RettungssanitäterInnen, Studierende und alle Interessierten); ebenfalls über Migration 3.
- Startseite: Infokasten „Wie“ beschreibt die Abendveranstaltung (erst Vorträge, dann Bier, Snacks, Workshops und offene Stationen); ebenfalls über Migration 3.
- Startseite: Infokasten „Was es kostet“: nichts, dazu Snacks, Bier und Alkoholfreies (statt Mittagessen); ebenfalls über Migration 3.
- Startseite: Untertitel „Ein Abend für Rettungsdienst, Notaufnahme und Krankenhaus …“ statt „Ein Tag für …“; ebenfalls über Migration 3.
- Konzept (E-10): Essenswahl „keine speziellen Wünsche / vegetarisch / kein Essen“.
- Mockup und Konzept (E-42): Knopf „Anmelden“ in der Navigation ebenfalls grün.
- Favicon passt sich hellen und dunklen Oberflächen an (wie bei GitHub): hell nachtblaue Kachel mit lila Bildzeichen, dunkel lila Bildzeichen allein; `favicon.ico` als Kachel; SVG wird vor der .ico bevorzugt.
- Startseite: Beispielprogramm als Platzhalter bis AP-3 (ausgedacht, deutlich gekennzeichnet; Figuren aus der Sendung mit der Maus und die Tigerente als Dozierende), mit Programm-Darstellung nach Mockup in `site.css`.
- Startseite: Eckdaten als vorübergehender Platzhalter (Mi 20.01.2027, 18:00–22:00, CME beantragt, freie Plätze 240 / 240; Ort folgt), bis Einstellungen (AP-3) und Platzzählung (AP-4) stehen.

## [0.2.0] – 2026-10-29

AP-2 Design-Mockups und öffentliche Seiten.

### Neu

- Freigegebene Mockups (Variante A „Plakat“) in `docs/mockups/` – Vorlage für alle Seiten.
- Erscheinungsbild [Marke] im Code: `assets/site.css` mit Design-Tokens, Schriften Anton, Antonio, Tajawal und IBM Plex Mono als WOFF2 (selbst ausgeliefert, Lizenzen beigelegt), Logo als SVG, Favicon und App-Symbol.
- Seitenrahmen mit Logo, Navigation (Handy: aufklappbares Menü ohne JavaScript), Sprunglink und Fußzeile mit Impressum, Datenschutz und Quelltext-Link.
- Pflegbare Texte (Tabelle `inhalt`, Migration 2) mit einfacher Auszeichnung; Startwerte aus den Mockups. Bearbeitung folgt im Betreiber-Bereich (AP-5).
- Startseite mit Titel, Sticker, Eckdaten (sobald die Veranstaltungs-Einstellungen aus AP-3 gesetzt sind), Infokästen, Programmabschnitt und CME-Hinweis.
- Seiten `/impressum` und `/datenschutz`.

### Geändert

- Installer und Meldungsseiten im neuen Rahmen.

### Entfernt

- `assets/basis.css` (Übergangs-Stylesheet aus AP-1).

## [0.1.2] – 2026-10-29

### Doku

- Prüfprotokoll: Ergebnisse der Abnahme von AP-1 auf Staging (T-100, T-101, T-105 bis T-110) und verbleibende Prüfungen.
- Konzept: AP-1 auf Staging abgenommen; Hinweis auf das Hoster-Cookie für die Datenschutzerklärung (AP-2).

## [0.1.1] – 2026-10-29

### Behoben

- Auslieferung: Zielpfade gelten vom FTP-Login aus (der Zugang landet schon eine Ebene tiefer); der erste Lauf war mit curl 9 abgebrochen, ohne etwas zu übertragen.
- Auslieferung: Der Schritt „Zustandsdatei sicherstellen“ wertet curl-Fehler jetzt selbst aus (lief vorher mit `bash -e` und stieg ohne Erklärung aus) und meldet verständlich: Zielordner nicht erreichbar, Anmeldung abgelehnt oder anderer Code. Keine Server-Meldungen im öffentlichen Log.

## [0.1.0] – 2026-10-29

AP-1 Grundgerüst und Auslieferung.

### Neu

- Repo-Struktur `server/` (Webroot `server/public/`, Bibliotheken, Seiten, CLI), `tools/tests/`, `docs/betrieb.md`.
- Konfiguration über `config.php` (Vorlage `config.example.php`), DB-Schicht mit PDO ohne emulierte Prepares, Zeiten in UTC, verschachtelungsfeste Transaktionen.
- Migrationskatalog (Schritt 1: Einstellungen, Hosts, Team-Konten, Audit, Ratenschutz, Jobs); Migrationen laufen beim Installieren und automatisch nach einer Auslieferung.
- Installer `/install` mit Installationsschlüssel: legt Tabellen, Haupt-Host und ersten Betreiber an und sperrt sich danach (`var/install.lock`).
- Sitzungen in eigener Ablage (`var/sitzungen`) mit 30 min Leerlauf-Ablauf, CSRF-Schutz, Flash-Meldungen.
- Sicherheits-Kopfzeilen: CSP mit Nonce, HSTS (nur über HTTPS), nosniff, Referrer-Policy, X-Frame-Options, Permissions-Policy; HTTPS-Zwang in `.htaccess` und PHP.
- Mehrere Hostnamen (E-27): erlaubte Hosts in der Tabelle `host`, Basis-URL je Anfrage, fremde Hosts → 421.
- Ratenschutz-Kern (Fehlversuche je Topf und Herkunfts-Hash, Sperre, gleiche Antwortdauer).
- Audit-Protokoll (Tabelle `audit`).
- Wartungsmodus über `var/wartung.lock` (503 für öffentliche Seiten, Team/Health/Installer ausgenommen, Jobs pausieren).
- Health-Endpunkt `/health` mit Token (ohne Token 404).
- Job-Rahmen mit Cron-Auslöser per Kommandozeile (`cli/jobs.php`) oder URL mit Token (`/jobs?token=…`); erster Job „aufraeumen“ (Sitzungsdateien, Ratenschutz).
- GitHub Actions: „Prüfung“ (Syntax, Testlauf gegen MySQL 8.4) bei jedem PR; „Auslieferung“ per FTPS – Push auf `main` → Staging, Tag `vX.Y.Z` → Produktion (Tag muss zu `VERSION` passen und auf `main` liegen).
- Testlauf `tools/tests/lauf.php` (Formate, Hosts, Kopfzeilen, Migrationen, Transaktionen, Ratenschutz, Jobs, Sitzungsablage, HTTP-Durchlauf von Installer bis Wartung).
