# Code-Review 2026-12-25 – Einzelheiten

Einzelheiten zu [`review-2026-12-25.md`](review-2026-12-25.md) unter demselben Kürzel. Einordnung, Schwere und Reihenfolge stehen dort. Die Berichte der fünf Prüfdurchgänge, wie sie am 2026-12-25 entstanden. Geändert: Status je Fund ergänzt (Stand 2026-12-26, Version 1.9.0), Teil „Sicherheit“ gekürzt, Verweise auf Prüfskripte entfernt. Tipps unter „Bis dahin“ sind bei behobenen Funden erledigt.

**Zeilennummern gelten für den geprüften Stand `9a79b89` (1.8.7).** Seitdem haben sich viele verschoben: vor der Umsetzung die Stelle über den Funktionsnamen suchen. Messwerte ebenso; die Startseite braucht seit C-1 schon deutlich weniger Abfragen.

# Sicherheit

Alle Lücken aus diesem Durchgang sind behoben und auf Produktion. Hier steht, was es war und wie es behoben ist; die Anleitungen zum Nachstellen sind bewusst nicht enthalten. Kritische oder hohe Lücken gab es keine, ebenso keinen direkten Zugriff auf fremde Daten von außen und kein Einschleusen von SQL oder JavaScript.

| Nr. | Fund | Schwere | Voraussetzung | Behebung | Status |
|---|---|---|---|---|---|
| S2-1 | Teilnehmenden-Konto übernehmen über die Adressänderung der eigenen Anmeldung | mittel | Klick des Opfers | Sitzungen und Links enden mit der neuen Adresse, ein vorhandenes Konto öffnet sich nur über Login oder Link (E-98 (3)) | 1.8.9 (30b) |
| S2-2 | Admin einer Veranstaltung ändert, sperrt oder löscht fremde Teilnehmenden-Konten | mittel | Konto als Admin | nur mit Rechten auf alle Veranstaltungen des Kontos (E-98 (2)) | 1.8.9 (30b) |
| S2-3 | Login-Sperre je Konto über andere Schreibweisen der Adresse umgehbar | mittel | – | Zähler am Konto, Adressen werden genau verglichen, IPv6 je Anschluss (E-98 (5)) | 1.8.9 (30b) |
| S-A1 | Alte Links galten nach einer Adresskorrektur durch das Team weiter | mittel | vertippte Adresse gehört jemandem | Links enden mit der Korrektur | 1.8.9 (30b) |
| S2-4 | Rechteprüfung je Veranstaltung bei doppelter Angabe umgehbar | niedrig | Konto als Admin | Angaben aus Adresse und Formular werden beide geprüft | 1.8.9 (30b) |
| S2-5 | Login-Adresse ändern ohne Passwort und ohne Hinweis | niedrig | offene Sitzung | Passwort und Hinweis an die bisherige Adresse (E-101 (1)) | 1.9.0 (30e) |
| S2-6 | Fremder Link im Vornamen stand klickbar in Mails | niedrig | – | Namen mit Link oder „@“ werden abgelehnt (E-101 (3)) | 1.9.0 (30e) |
| S2-7, A-15 | Mails ohne Begrenzung aus einer Teilnehmenden-Sitzung | niedrig | bestätigte Anmeldung | höchstens 20 je Anmeldung und Stunde (E-101 (4)) | 1.9.0 (30e) |
| S2-8 | BetreiberIn-Konto anlegen ohne zweiten Faktor | niedrig | offene Sitzung einer BetreiberIn | eigener Code, Mail an alle anderen BetreiberInnen (E-101 (2)) | 1.9.0 (30e) |
| S2-9 | Bilder aus Mailings anderer Veranstaltungen abrufbar | niedrig | Konto als Admin | beim Speichern bleiben nur Bilder, die das Konto sehen darf | 1.9.0 (30e) |
| S2-10 | Gleichzeitige Fehlversuche führten zu einer Fehlerseite; Absendername ohne Anführungszeichen (M-16) | Hinweis | – | Zählen in einer Anweisung; Name in Anführungszeichen | 1.9.0 (30e) |

**Entschieden (E-103, 1.10.4): ändern weiter alle, löschen nur mit Recht an allen Veranstaltungen der Person.** Damalige Frage: Admins mit nur einer Veranstaltung ändern und löschen auch Dozierende, die andere Veranstaltungen nutzen. E-58 (3) legt die Dozierenden bewusst als gemeinsam fest, die Rechte je Veranstaltung (E-60) kamen später. Soll das so bleiben?

**Geprüft ohne Befund:** Rollen und Rechte der Team-Seiten, Login und zweiter Faktor, Zugriff auf fremde Anmeldungen und Bescheinigungen, SQL (durchgehend Prepared Statements), Ausgabe in HTML und JavaScript, Kopfzeilen der Mails, Dateien und Bilder, CSRF, Umleitungen, die beiden mitgelieferten Bibliotheken.

---

# Fehlersuche Teil A: Anmeldung, Team, Programm, Konten (Stand 1.8.7, 9a79b89)

**Ergebnis:** 7 Funde (2 hoch, 5 mittel), alle sieben lokal nachgestellt, dazu kleinere Punkte und eine Sicherheitslücke (S-A1). Zuerst beheben: A-1 und A-2, beide vor dem 04.01.
„Über HTTP“ heißt: echter Seitenaufruf am PHP-Testserver, kein Browser. Ob das Symposium oder Workshops auf Produktion voll sind und welche Stichtage dort gelten, weiß ich nicht.

## Funde

### A-1 Team bearbeitet eine unbestätigte Anmeldung: Mail sagt „Platz bestätigt“, danach wird sie gelöscht – hoch
- **Status:** behoben in 1.8.9 (30b)
- **Stand:** nachgestellt über HTTP
- **Fundstelle:** `server/seiten/team_personen.php:51-54` (Mail ohne Blick auf den Status), `server/lib/anmeldung_lib.php:448-463` (`anm_platz_zeile`: „Platz bestätigt“ auch bei Unbestätigten), `:1029` (Job löscht)
- **Ablauf:** Rolf vertippt sich bei der Adresse. Das Team korrigiert sie unter Personen und speichert. Rolf bekommt „das Team hat deine Anmeldung aktualisiert … Platz beim Wintersymposium: Platz bestätigt“, ohne Bestätigungslink und ohne Hinweis auf die Frist. Nach Ablauf der 48 h ab Anmeldung löscht der Job die Anmeldung ohne Mail. Ausgabe: `Status: unbestaetigt` → `Rolf: (gelöscht), Mails an Rolf: 0`.
- **Gleiche Ursache:** „Platz geben“ an eine unbestätigte Person meldet „die Person bekommt eine Mail“, es geht keine raus, und der Platz verfällt mit der Anmeldung (`team_lib.php:371`). Einzeln bestätigen oder erinnern kann das Team nicht, nur alle zusammen („Erinnerung senden“).
- **Wahrscheinlich bis 20.01.:** hoch. Vertippte Adressen sind bei rund 240 Anmeldungen normal, und genau dafür gibt es die Kachel „Mail nicht zugestellt“. Folge: Jemand steht am 20.01. ohne Anmeldung da.
- **Behebung:** Bei Unbestätigten nach dem Speichern `anm_bestaetigung_erneut()` statt der Mail „geaendert“; in der Übersicht „reserviert, noch nicht bestätigt“; dazu in der Schublade „Bestätigungsmail erneut“ und „Von Hand bestätigen“.
- **Bis dahin:** nach jeder Korrektur an einer unbestätigten Anmeldung „Erinnerung senden“ drücken (geht an alle Unbestätigten, die Frist läuft für sie neu).

### A-2 Nach der Nachrück-Grenze überholen Neue die Warteliste – hoch
- **Status:** behoben in 1.8.9 (30b)
- **Stand:** nachgestellt
- **Fundstelle:** `server/lib/anmeldung_lib.php:679` (`$warteliste = anm_frei(0) <= 0`, wartende Personen zählen nicht), `:330 ff.` (`anm_wahl_pruefen`, dasselbe bei Workshops), `:929` (ab der Grenze keine Angebote)
- **Ablauf:** Symposium voll, eine Person wartet, jemand sagt ab. Wer sich danach unter `/anmelden` neu anmeldet, bekommt den Platz sofort fest; die wartende Person erfährt nichts und kann selbst nichts tun. Ausgabe: `Wartet: Symposium = warte`, `Neuling: Symposium = fest`. Bei Workshops ebenso; dort könnten Wartende den freien Termin zwar selbst wählen, bekommen aber keine Mail.
- **Ab wann:** letztes automatisches Angebot am 04.01.2027, 00:00 Uhr (14 Tage und 48 h vor dem 20.01., Startwerte). E-19 sagt für danach „nur noch manuell durch das Team“; eine Entscheidung, dass Neue vorgehen, habe ich im Konzept nicht gefunden. In kleinerem Maß gilt es auch vorher: nach mehr Kapazität bis zum nächsten Job-Lauf.
- **Wahrscheinlich bis 20.01.:** hoch, sobald etwas voll ist (Startwert der Kapazität 240, erwartet rund 240); kurz vorher häufen sich Absagen.
- **Behebung:** Neue nur dann fest buchen, wenn mehr Plätze frei sind, als bestätigte Personen warten; sonst auf die Warteliste. Für Workshops dieselbe Regel, wer schon wartet, darf weiter selbst wählen. Die Anzeige „n frei“ entsprechend anpassen.
- **Bis dahin:** ab 04.01. „Zu erledigen“ täglich ansehen und freie Plätze gleich vergeben oder den Anmeldeschluss vorziehen.

### A-3 „Speichern“ in der Personen-Schublade löscht inzwischen gebuchte Plätze – mittel
- **Status:** behoben in 1.8.10 (30c)
- **Stand:** nachgestellt über HTTP
- **Fundstelle:** `server/seiten/team_personen.php:42-49`, `server/lib/anmeldung_lib.php:749-761`
- **Ablauf:** Anna öffnet Paula. Paula nimmt währenddessen ihr Platzangebot an. Anna ändert nur die Institution und speichert. Das Formular schickt die Workshop-Wahl vom Öffnen mit: Der angenommene Platz ist weg, der getauschte alte wieder da. Die Meldung lautet „Gespeichert“. Essen und E-Mail-Adresse werden im selben Formular ebenfalls mit dem alten Stand überschrieben (im Code belegt). Ist der frei gewordene Platz schon neu vergeben, ist er verloren.
- **Wahrscheinlich bis 20.01.:** mittel; typisch, wenn jemand anruft und gleichzeitig selbst ändert, oder bei zwei Admins.
- **Behebung:** Stand beim Öffnen mitschicken (z. B. `geaendert_am` und Plätze); bei Abweichung nicht speichern, sondern neu anzeigen. Mindestens: Workshops nur setzen, wenn sie im Formular geändert wurden.

### A-4 Anmeldung geht nach einem Eingabefehler still verloren, wenn man schnell noch einmal absendet – mittel
- **Status:** behoben in 1.8.10 (30c)
- **Stand:** nachgestellt über HTTP
- **Fundstelle:** `server/lib/spamschutz_lib.php:118` (neuer Zeitstempel bei jeder Anzeige), `:43` (mindestens 4 s), `server/seiten/anmelden.php:47-79` (Spam-Antwort wie Erfolg)
- **Ablauf:** Häkchen „Einwilligung“ vergessen, Seite kommt ausgefüllt zurück, Häkchen setzen und nach 2 s absenden. Die Seite sagt „Schau in dein Postfach“. In der Datenbank: 0 Anmeldungen, 0 Mails. Das Formular ist `novalidate`, deshalb läuft jeder Vertipper über diesen Weg. `/konto/neu` nutzt denselben Zeitstempel.
- **Wahrscheinlich bis 20.01.:** mittel; trifft nur Schnelle (unter 4 s), fällt aber niemandem auf, weil nichts protokolliert wird.
- **Behebung:** Nach einem Eingabefehler den bisherigen, gültig signierten Zeitstempel wieder ins Formular setzen. Abgewiesene Anmeldungen ohne Personenbezug zählen und im Betrieb zeigen.

### A-5 Neue Uhrzeit eines gebuchten Workshops: kein Hinweis ans Team, keine Mail, überschneidende feste Plätze – mittel
- **Status:** behoben in 1.8.10 (30c)
- **Stand:** nachgestellt über HTTP
- **Fundstelle:** `server/lib/programm_lib.php:677-713` (prüft nur fehlende und zu kleine Termine), `:447` (`programm_hinweise` nur Raum und Block)
- **Ablauf:** Lea hat WS 01 19:30–20:15 und WS 02 20:30–21:00. WS 01 wird auf 20:15–21:00 gelegt und veröffentlicht: „Veröffentlicht.“, keine Mail an Lea, beide Plätze bleiben fest und überschneiden sich. Öffnet sie „Workshops ändern“ und speichert unverändert, kommt „überschneiden sich. Wähle einen davon“. Auch Ziehen im Plan kann einen Workshop-Block samt gebuchten Terminen nach hinten schieben (im Code belegt, `:607-618`).
- **Wahrscheinlich bis 20.01.:** hoch für Zeitänderungen, mittel für Überschneidungen.
- **Behebung:** Beim Veröffentlichen gebuchte Termine mit neuer Uhrzeit auflisten (Anzahl, Personen mit Überschneidung), bestätigen lassen und eine Mail anbieten.

### A-6 Gebuchte Workshop-Termine lassen sich ungeprüft aus dem Arbeitsstand löschen; danach hilft nur „Verwerfen“ – mittel
- **Status:** behoben in 1.8.10 (30c)
- **Stand:** nachgestellt über HTTP
- **Fundstelle:** `server/lib/programm_lib.php:375-379` (Prüfung nur bei Häkchen „entfernen“), `:546` (löscht alle Termine, die im Formular fehlen)
- **Ablauf, drei Wege:** (a) Typ eines gebuchten Workshops ändern, (b) Zeile eines gebuchten Termins leeren, (c) zwei Admins: A hat das Formular offen, B ergänzt einen Termin und veröffentlicht, jemand bucht, A speichert. Immer kommt „Gespeichert“. „Veröffentlichen“ scheitert dann mit „Ein Workshop-Termin mit n vergebenen Plätzen fehlt …“. Denselben Termin neu anlegen hilft nicht (neue Nummer); „Verwerfen“ hilft, nimmt aber alle übrigen unveröffentlichten Änderungen mit. Die Buchungen selbst bleiben erhalten.
- **Wahrscheinlich bis 20.01.:** mittel.
- **Behebung:** In `programm_punkt_pruefen()` alle vorhandenen Termine des Punkts, die nach dem Speichern fehlen würden, auf vergebene Plätze prüfen, auch bei Typwechsel.

### A-7 Fehler bei den Workshops, aber Name, Adresse und Essen sind schon gespeichert – mittel
- **Status:** behoben in 1.8.10 (30c)
- **Stand:** nachgestellt über HTTP
- **Fundstelle:** `server/seiten/team_personen.php:42-50`
- **Ablauf:** Das Team ändert Vorname, Adresse und Essen und wählt dazu einen vollen Workshop. Zu sehen ist nur „WS 02 … ist voll (2 / 2)“. Gespeichert sind die neuen Angaben trotzdem. Bricht das Team ab, gilt die neue Adresse, ohne dass die Person eine Mail bekommt.
- **Wahrscheinlich bis 20.01.:** mittel.
- **Behebung:** Alles in einer Transaktion, Workshops zuerst prüfen; oder die Teilspeicherung in der Meldung nennen.

## Sicherheit

### S-A1 Alte Links bleiben gültig, wenn das Team die Adresse einer Anmeldung ändert – mittel
- **Status:** behoben in 1.8.9 (30b)
- **Stand:** nachgestellt über HTTP
- **Fundstelle:** `server/lib/team_lib.php:270-276`; bei Team-Konten löscht `konto_adresse_aendern()` die Links (`server/lib/konto_lib.php:152`)
- **Ablauf:** Der Link ging an eine fremde, vertippte Adresse. Nach der Korrektur öffnet ihn die fremde Person: Die Anmeldung wird bestätigt, sie sieht Rolfs Daten und könnte sie ändern.
- **Wahrscheinlich bis 20.01.:** gering; nur, wenn die vertippte Adresse jemandem gehört.
- **Behebung:** Bei neuer Adresse alle Links der Anmeldung löschen, zusammen mit A-1.

## Kleinere Punkte (niedrig)

| Kürzel | Was passiert | Fundstelle | Stand |
|---|---|---|---|
| A-8 | Warteliste des Symposiums: Mail-Betreff „Deine Anmeldung … ist bestätigt“, mit Konto zusätzlich „Du bist angemeldet.“; die Warteliste steht nur in der Übersicht. Gefahr, dass jemand am 20.01. kommt | `mail_lib.php:594`, `anmelden.php:59` | nachgestellt; behoben in 1.8.10 (30c) |
| A-9 | Mit Konto doppelt auf „Anmelden“ geklickt: Die zweite Antwort verlangt einen Bestätigungslink, den es nicht gibt. Die Anmeldung ist gültig | `anmelden.php:71-73` | nachgestellt; behoben in 1.9.0 (30e) |
| A-10 | Nach dem Storno-Stichtag kann das Team „Konto löschen, Anmeldung auch stornieren“ nicht ausführen; es liest „Absagen geht nicht mehr selbst … schreib uns“. Umweg: erst stornieren, dann Konto löschen | `tnkonto_lib.php:378` | nachgestellt; behoben in 1.10.4 (30g) |
| A-11 | Falsche Meldungen: Passwort-Link an ein unbestätigtes Konto zeigt rot „ist unterwegs“, es geht nichts raus. Ein abgelaufenes Angebot ablehnen meldet „Angebot abgelehnt“, die Person bleibt auf der Warteliste | `team_personen.php:96`, `deine_anmeldung.php:141-143` | nachgestellt; behoben in 1.10.4 (30g) |
| A-12 | Schickt das Team in den letzten 48 h ein Angebot, endet die Frist nach der Veranstaltung; der Platz bleibt so lange blockiert. Besser „Platz geben“ nutzen | `team_lib.php:399` | nachgestellt; behoben in 1.9.0 (30e) |
| A-13 | Das Workshop-Limit lässt sich über ein offenes Angebot überschreiten. Nur bei Limit über 0 (Startwert 0) | `anmeldung_lib.php:330 ff.` | nachgestellt; behoben in 1.10.4 (30g) |
| A-14 | Nach einem Eingabefehler im Workshop-Formular sind die Häkchen „entfernen“ wieder leer | `team_programm.php:293` | im Code belegt; behoben in 1.10.4 (30g) |
| A-15 | Sicherheit: Essen, Workshops und „Mail noch einmal schicken“ lösen ohne Ratenschutz je eine Mail an die eigene Adresse aus; eine Person könnte so das gemeinsame Tageslimit (Startwert 450) aufbrauchen | `deine_anmeldung.php:75-104` | im Code belegt; behoben in 1.9.0 (30e) |

## Geprüft, ohne Befund
- **Platzvergabe:** Sperre und Transaktion an allen Stellen, Tausch, Ablehnen, abgelaufene Angebote.
- **Zeiten:** Umrechnung UTC und Ortszeit, Stichtage, Nachrück-Grenze, Jahreswechsel.
- **Links, Sitzungen, Login:** Einlösen nur per Klick und nur einmal, zweiter Faktor, Passwort vergessen, Adressänderung durch die Person selbst, Konto verknüpfen.
- **Team-Konten:** letzte BetreiberIn geschützt, eigener Code bei heiklen Aktionen.
- **Vortragsblock (E-94):** Gliederung, Zeit aus den Vorträgen, Ziehen, Typwechsel, Löschen.
- **Übriges:** Personen-Gruppen und Filter, Dozierende, Formular-Helfer, alle genannten JavaScript-Dateien. Ein Verdacht hat sich nicht bestätigt: „entfernen“ trifft auch nach „Duplizieren“ den richtigen Termin.

Diese Bereiche habe ich vollständig gelesen, aber nicht mit eigenen Skripten geprüft.

## Offen
- Nicht im Browser geprüft: Ziehen im Plan, Popups, Passkeys, Zurück-Taste nach dem Absenden.
- Keine eigenen Tests mit gleichzeitigen Anfragen; die Aussage zu den Sperren beruht auf dem Code.
- Zu klären mit dem Admin: Soll nach der Grenze die Warteliste Vorrang vor Neuen haben (A-2)? Ich lese E-19 so.

---

# Fehlersuche Teil B: Mail, Mailings, Teilnahme, Bescheinigung, Datenschutz, Sicherung

Stand: Commit 9a79b89, Version 1.8.7. Alle Dateien des Auftrags sind vollständig gelesen. Am Repo ist nichts geändert, es ging keine echte Mail raus und keine Anfrage an Staging oder Produktion.
Die Größe „240 Personen“ stammt aus E-86.

## Kurzfassung

- 17 Funde: 2 hoch, 8 mittel, 7 niedrig; dazu 7 kleinere Punkte, die nur im Code belegt oder vermutet sind.
- Vor dem 20.01. beheben: M-1 bis M-8. M-9 und M-10 sind kleine Änderungen und können mit.
- Ohne Codeänderung hilft bis dahin: die Veranstaltung nach dem Freischalten nicht abschließen (M-2) und in den 24 Stunden vor dem Freischalten kein großes Mailing senden (M-1).
- Der normale Ablauf vom Eintragen der Anwesenheit bis zu Bescheinigung und CME-Liste funktioniert.

## Hoch

### M-1 Zertifikat-Mails blockieren Login-Codes und Einmal-Links und reißen das Tageslimit
- **Status:** behoben in 1.8.10 (30c)
- Stand: nachgestellt
- Fundstelle: server/lib/zertifikat_lib.php:88 (reiht mit Priorität 1 ein), server/lib/mail_lib.php:206 (`ORDER BY prio, id`)
- Ablauf 1: „Alle freischalten“ bei 240 Personen, direkt danach fordert jemand einen Login-Code an (gilt 10 Minuten). Vor dem Code warten 235 Mails. Er geht erst mit dem Cron-Lauf nach etwa 30 Minuten raus und ist dann abgelaufen. Dasselbe gilt für Passwort-Links, Einmal-Links und Bestätigungen.
- Ablauf 2: Mailing an 240 und Zertifikate an 240 am selben Tag ergeben „heute gesendet: 480“ bei einem eingestellten Tageslimit von 450. System-Mails werden nie begrenzt. Laut K-02 liegt die Grenze beim Hoster bei 500 Empfängern in 24 Stunden; was darüber liegt, läuft in M-3.
- Wahrscheinlichkeit am 20.01.: Ablauf 1 fast sicher, Ablauf 2 bei einem Mailing am selben Tag.
- Behebung: eigene Priorität für Zertifikat-Mails (hinter Einzelmails, vor Mailings) und Tageslimit wie bei Mailings.

### M-2 Nach dem Abschließen kommt niemand ohne Konto mehr an die Bescheinigung
- **Status:** behoben in 1.8.10 (30c)
- Stand: nachgestellt
- Fundstelle: server/lib/anmeldung_lib.php:423 (sucht nur in der aktuellen Veranstaltung), server/seiten/deine_anmeldung.php:58, Text der Mail in server/lib/mail_lib.php:700
- Ablauf: Der Link aus der Zertifikat-Mail gilt einmal. Wer ihn am Handy öffnet und später am PC, sieht „Link abgelaufen“. Laut Mail kann man sich „jederzeit einen neuen schicken lassen“. Solange die Veranstaltung aktuell ist, klappt das. Nach dem Abschließen kommt die Meldung „… ist der Link unterwegs“, aber keine Mail (neue Mails: 0).
- Das Team kann nicht helfen: „Einmal-Link senden“ wird angezeigt, aber vom Schreibschutz abgewiesen. Abschließen lässt sich nicht zurücknehmen. Ein neues Konto hilft nach dem Code auch nicht, weil server/lib/tnkonto_lib.php:125 ebenfalls nur in der aktuellen Veranstaltung verknüpft.
- E-58 sagt, dass Zertifikate nach dem Abschluss bleiben; das Verhalten ist also nicht so entschieden.
- Wahrscheinlichkeit: hoch. Die Übersicht fordert nach dem Freischalten selbst dazu auf („Schließ sie ab“).
- Behebung: Ohne Treffer in der aktuellen Veranstaltung den Link zur letzten Anmeldung mit freigeschalteter Bescheinigung schicken; „Einmal-Link senden“ vom Schreibschutz ausnehmen.

## Mittel

### M-3 Nach einer Mailserver-Störung sind wartende Mails verloren
- **Status:** behoben in 1.9.0 (30e)
- Stand: nachgestellt: „nach 10 h Störung: status fehler, versuche 5, n 30“
- Fundstelle: server/lib/mail_lib.php:38 und :245
- Ablauf: Server nicht erreichbar oder Hoster-Limit erreicht. Jede Mail verbraucht ihre 5 Versuche in rund 8,6 Stunden und bleibt auf „fehler“. In der Oberfläche gibt es kein erneutes Senden, und nach 30 Tagen wird der Eintrag gelöscht. Betroffen sind auch Bestätigungen und Platzangebote mit Frist.
- Wahrscheinlichkeit am 20.01.: gering bis mittel, höher zusammen mit M-1.
- Behebung: Verbindungs-, Login- und Limitfehler nicht als Versuch der einzelnen Mail zählen; Knopf „Fehlgeschlagene erneut senden“ auf der Status-Seite. Umgekehrt eine unbekannte Adresse (550) sofort als endgültig werten; heute wird sie fünfmal versucht.

### M-4 Langsamer Mailserver: dieselbe Mail kommt bis zu fünfmal an
- **Status:** behoben in 1.8.10 (30c)
- Stand: nachgestellt mit lokalem Schein-Mailserver
- Fundstelle: server/lib/mail_lib.php:33 und :414 (5 Sekunden für den ganzen Dialog), :481 (Warten auf die Annahme)
- Ablauf: Der Server nimmt die Mail an, bestätigt aber erst nach 6 Sekunden. Die App wertet das als Abbruch und wiederholt. Ergebnis: 5-mal angenommen, Status „fehler“, Person als „Mail nicht zugestellt“ markiert. Bei Mailings mit Bildern zählt auch die Übertragungszeit mit.
- R-08 begründet nur den Standardwert des Hosters, nicht diese Grenze.
- Wahrscheinlichkeit am 20.01.: hängt vom Mailserver ab, den ich nicht messen konnte.
- Behebung: nach dem Senden des Inhalts ein eigenes, längeres Zeitlimit (im Job z. B. 60 Sekunden); bei Zeitüberschreitung an dieser Stelle nicht automatisch wiederholen.

### M-5 Doppelter Klick auf „Ja, jetzt senden“ verschickt ein neues Mailing zweimal
- **Status:** behoben in 1.8.10 (30c)
- Stand: nachgestellt in Chromium
- Fundstelle: server/seiten/team_mailings.php:45 und :79, server/public/assets/basis.js:165 (der Dialog bleibt nach dem Klick offen, der Knopf aktiv)
- Ablauf: neues Mailing schreiben, ohne Zwischenspeichern senden, zweiter Klick nach 250 ms bei 400 ms Netzlaufzeit. Ergebnis: 2 POST-Anfragen, 2 Mailings, jede Person bekommt beide. Ein sehr schneller Doppelklick ohne Netzlaufzeit löste nur eine Anfrage aus. Bei gespeicherten Entwürfen schützt nach dem Code die Statusprüfung.
- Wahrscheinlichkeit am 20.01.: gering bis mittel (Info- oder Dankesmail).
- Behebung: Knopf beim Absenden sperren und eine Einmal-Kennung im Formular prüfen.

### M-6 Namen mit ş, ğ, ć, č, ř, ń, ő, İ erscheinen in PDF-Listen als Kästchen
- **Status:** behoben in 1.8.10 (30c)
- Stand: nachgestellt
- Fundstelle: Schrift Tajawal in server/pdf, benutzt in server/lib/zertifikat_lib.php:479 und server/lib/export_lib.php:313
- Ablauf: „Doğan“ wird zu „Do□an“, „Şahin“ zu „□ahin“, „Kovačević“ zu „Kova□evi□“. Betroffen sind Unterschriftenlisten und PDF-Exporte, auf der Bescheinigung die Vortragstitel und der Name unter der Unterschrift. Der große Name der Person auf der Bescheinigung ist in Ordnung (andere Schrift).
- Wahrscheinlichkeit am 20.01.: hoch, sobald eine Person so heißt.
- Behebung: Schriftdatei mit vollem lateinischem Zeichensatz oder Ersatzschrift für fehlende Zeichen.

### M-7 Unterschriftenliste sortiert Umlaute hinter Z
- **Status:** behoben in 1.8.10 (30c)
- Stand: nachgestellt: „… Zimmer, Äpfelbach, Özdemir, Übelhör, Šimek“
- Fundstelle: server/lib/teilnahme_lib.php:67; ebenso server/lib/team_lib.php:98 (Personen) und server/lib/export_lib.php:527 (Essensliste)
- Ablauf: Am Einlass steht „Özdemir“ nicht bei O, sondern am Listenende. Exporte, die die Datenbank sortiert, sind richtig.
- Wahrscheinlichkeit am 20.01.: sicher.
- Behebung: eine gemeinsame Sortierhilfe oder überall in der Datenbank sortieren.

### M-8 „Essen zu bestellen“ zählt die Warteliste mit
- **Status:** behoben in 1.8.10 (30c)
- Stand: nachgestellt: 9 mit festem Platz und 2 auf der Warteliste ergeben „11 Essen zu bestellen“, die Essensliste im Export hat 9
- Fundstelle: server/lib/statistik_lib.php:65 (Anzeige server/seiten/team_statistik.php:65), server/lib/team_lib.php:559 (Übersicht)
- Wahrscheinlichkeit am 20.01.: sicher, sobald es eine Symposium-Warteliste gibt; dann werden zu viele Essen bestellt.
- Behebung: nur Personen mit festem Symposium-Platz zählen, wie im Export.

### M-9 Volle Platte: abgeschnittene Sicherung gilt als erfolgreich
- **Status:** behoben in 1.8.10 (30c)
- Stand: nachgestellt mit kleinem Test-Laufwerk
- Fundstelle: server/lib/sicherung_lib.php:80, :117, :118 (Schreibfehler ungeprüft), :223 und :234 (Wiederherstellen verlässt sich auf die Vorher-Sicherung und löscht dann alle Tabellen)
- Ablauf: Job „ok“, Status-Seite „ok – gerade eben“, die Datei ist aber „unvollständig oder beschädigt“. Hält der Zustand an, verdrängen kaputte Sicherungen nach dem Aufbewahrungsplan die heilen.
- Wahrscheinlichkeit am 20.01.: gering, der Schaden wäre groß.
- Behebung: Schreiben und Schließen prüfen, die Datei vor dem Umbenennen und vor jedem Löschen der Tabellen testen.

### M-10 Datenschutz-Job bricht ab, wenn es ein Mailing nach der Veranstaltung gab
- **Status:** behoben in 1.11.0 (30g Teil 2)
- Stand: nachgestellt: „Duplicate entry '3-' for key 'rundmail_empfaenger.PRIMARY'“
- Fundstelle: server/lib/datenschutz_lib.php:73 (setzt die Adresse mehrerer Personen eines Mailings auf leer, sie ist aber Teil des Schlüssels)
- Ablauf: Dankesmail 5 Tage nach der Veranstaltung. Am 21.03.2028 wird die erste Person geleert, bei der zweiten bricht der Job ab. Bis 24.03.2028 bleiben Namen stehen, und die folgenden Löschungen laufen nicht. Danach löst es sich, weil das Mailing-Archiv gelöscht wird.
- Wahrscheinlichkeit: am 20.01. ohne Wirkung, 2028 bei jeder Dankesmail.
- Behebung: eindeutigen Platzhalter je Person setzen (z. B. `geleert-<Nummer>`), Fehler je Person abfangen.

## Niedrig

### M-11 Markierung „Mail nicht zugestellt“ bleibt nach erfolgreicher Zustellung
- **Status:** behoben in 1.9.0 (30e)
- Stand: nachgestellt
- Fundstelle: server/lib/mail_lib.php:502. Nach dem Versand wird die Adresse geleert, deshalb findet die Abfrage nur noch den alten Fehler (bis zu 30 Tage). E-86 (7) will das Gegenteil. Der Test in tools/tests/lauf/25_personen.php setzt den Status von Hand und bemerkt es nicht.
- Wahrscheinlichkeit am 20.01.: mittel, irreführend für das Team. Behebung: beim Versand alte Fehler derselben Adresse aufheben.

### M-12 Hochkant-Fotos vom Handy liegen quer
- **Status:** behoben in 1.9.0 (30e)
- Stand: nachgestellt
- Fundstelle: server/lib/bild_lib.php:116 (Drehung aus den Bilddaten wird nicht beachtet). Betrifft Fotos der Dozierenden, Bilder in Mailings und die Unterschrift.
- Wahrscheinlichkeit am 20.01.: mittel bei neuen Fotos. Behebung: Drehung vor dem Verkleinern anwenden.

### M-13 Zwei Personen drücken gleichzeitig „Alle freischalten“: jede Mail doppelt
- **Status:** behoben in 1.9.0 (30e)
- Stand: nachgestellt: 100 Personen, 200 Mails
- Fundstelle: server/lib/zertifikat_lib.php:65. Das Fenster beträgt lokal rund 4 Sekunden bei 239 Personen.
- Wahrscheinlichkeit am 20.01.: gering. Behebung: nur mailen und zählen, wenn das UPDATE wirklich eine Zeile geändert hat.

### M-14 Bescheinigung: sehr lange Namen und volle Programme sprengen das Layout
- **Status:** behoben in 1.9.0 (30e)
- Stand: nachgestellt
- Fundstelle: server/lib/zertifikat_lib.php:304 (kleinste Schrift 18 pt). Etwa ab 57 bis 60 Zeichen läuft der Name aus dem Blatt („Prof. Dr. med. Dr. rer. nat. Annemarie Hinterberger-Schwarzenbacher“: 179 von 159 mm). Bei 5 Vorträgen und 4 Workshops liegt der Stempel über der Unterschrift, bei etwa 10 Vorträgen und 4 Workshops ragt der Block in die Fußzeile.
- Wahrscheinlichkeit am 20.01.: gering. Behebung: Namen auf zwei Zeilen umbrechen; vorab eine Probe-Bescheinigung mit dem echten Programm ansehen.

### M-15 Archiv der Mailings zeigt nicht, was wirklich verschickt wurde
- **Status:** behoben in 1.11.0 (30g Teil 2)
- Stand: nachgestellt
- Fundstelle: server/lib/rundmail_lib.php:682 und :729, server/seiten/team_mailings.php:153
- Drei Fälle: (a) Nach 30 Tagen steht dort „vollständig gesendet“, auch wenn Mails gescheitert sind. (b) Wer vor dem Versand storniert hat, steht weiter als Empfänger in der Liste. (c) Ein Mailing, das beim Wiederherstellen einer Sicherung noch im Versand war, gilt sofort als vollständig gesendet.
- Dazu: Ändert jemand die Adresse zwischen Einreihen und Versand, geht das Mailing an die alte.
- Wahrscheinlichkeit am 20.01.: gering. Behebung: Zahlen für gesendet und fehlgeschlagen beim Abschluss am Mailing speichern; Adresse beim Versand neu lesen.

### M-16 Absendername mit Komma, Doppelpunkt oder @ ergibt eine ungültige Absenderzeile
- **Status:** behoben in 1.9.0 (30e)
- Stand: nachgestellt („Symposium, Kempten“ wird als zwei Adressen gelesen)
- Fundstelle: server/lib/mail_lib.php:357. Der geprüfte Name „Allgäuer Winter-Notfallsymposium“ ist in Ordnung.
- Wahrscheinlichkeit am 20.01.: gering, nur nach einer Umbenennung. Behebung: Namen in Anführungszeichen setzen.

### M-17 Harter Abbruch eines Jobs hält den Mailversand an, die Cron-Ampel bleibt grün
- **Status:** behoben in 1.9.0 (30e)
- Stand: nachgestellt mit künstlich kleinem Speicher (48 MB statt 512 MB)
- Fundstelle: server/lib/jobs_lib.php:81 (der Lauf wird erst nach dem Job vermerkt; `mail` ist der letzte Job)
- Ablauf: Drei Cron-Läufe brachen im selben Job ab, die wartende Mail blieb liegen. Status: Cron „ok“, Mail „ok“.
- Wahrscheinlichkeit am 20.01.: sehr gering. Behebung: Beginn vor dem Job vermerken und `mail` zuerst ausführen.

## Kleinere Punkte, nicht nachgestellt

Stand 1.10.4 (30g): Nr. 1 bis 6 behoben, Nr. 3 und 5 dabei nachgestellt. Nr. 7 bleibt so (E-103 (4)).

1. Im Code belegt: „Entwurf gelöscht.“ erscheint auch, wenn das Löschen scheitert (server/seiten/team_mailings.php:35).
2. Im Code belegt: „Geplant für …“ erscheint, auch wenn das Planen fehlschlägt (server/seiten/team_mailings.php:69).
3. Vermutet: Wird ein Entwurf währenddessen von jemand anderem gesendet, kann Speichern mit einem Fehler 500 enden (server/seiten/team_mailings.php:45 und :46).
4. Im Code belegt: Die Sicherung liest die Tabellen nacheinander ohne gemeinsamen Stand; bei gleichzeitigen Anmeldungen sind verwaiste Zeilen möglich.
5. Vermutet: Bricht das Wiederherstellen nach dem Löschen der Tabellen ab, gibt es keine Konten und damit keinen Login mehr. Einen Weg über die Kommandozeile gibt es nicht.
6. Im Code belegt: Die Warteliste je Termin in der Statistik ignoriert den Filter nach Berufsgruppe (server/lib/statistik_lib.php:54).
7. Vermutet: Excel zeigt die 15-stellige EFN aus der CSV-Datei als Zahl an; die xlsx-Datei ist in Ordnung.

Sicherheitslücken sind mir in diesem Teil nicht aufgefallen.

## Geprüft ohne Befund

- **Ablauf 20.01.:** 239 Personen freigeschaltet, 239 Mails in 6 Läufen; Umlaute, Logo, Link und Ortszeit in der Mail richtig. Nicht Erschienene und Warteliste bekommen nichts. „Doch erschienen“ lässt sich nachträglich freischalten. Ärztinnen und Ärzte ohne EFN stehen in der CME-Liste, eine nachgetragene EFN erscheint in Liste und PDF.
- **Mailformat:** Betreffe mit Umlauten, Emoji und Überlänge, Kodierung des Textes, Punkt am Zeilenanfang.
- **Warteschlange:** zwei gleichzeitige Läufe verschicken dieselbe Mail nicht doppelt.
- **Sicherung und Wiederherstellen im Normalfall:** 29 Tabellen und die Dateien danach identisch.
- **Durch Lesen geprüft:** Newsletter (Bestätigung, Abmelden mit einem Klick, Reihen, Interessen, Rechte), Zeitumrechnung, Migrationen, Löschfrist von 14 Monaten, Installer, Health, robots, sitemap, Protokoll, Texte, Startseite und die JavaScript-Dateien des Auftrags.

## Offen geblieben

- Antwortzeit und tatsächliches Limit des echten Mailservers (entscheidend für M-1 und M-4) sowie die Darstellung in echten Mailprogrammen.
- Browser-Klickwege außer M-5; Firefox und WebKit habe ich nicht benutzt.
- Verhalten mit echten Produktionsdaten und unter Last.

---

# Code-Qualität Wintersymposium (Stand 1.8.7, 9a79b89)

## Kurzfassung

- **Der Code ist insgesamt gut.** Die Hälfte der Funktionen hat höchstens 10 Zeilen, wörtliche Dubletten machen 1,0 % aus, und nur 4 Funktionen und 1 Konstante sind wirklich tot. Ein großer Umbau lohnt sich nicht.
- **Dringend ist ein Fehler, kein Umbau:** Über die Seite „Newsletter“ kommt keine Bestellung an, obwohl sie „Fast geschafft“ meldet (F-1, im Browser nachgestellt).
- **Größter technischer Gewinn sind weniger Datenbank-Abfragen:** Die Startseite braucht 386 Abfragen, 16 würden reichen. Eine einzige Zeile halbiert die Zahl (C-1). Ich habe die Änderungen in einer Kopie gebaut und getestet. Sie kosten zusammen rund 65 Zeilen, statt welche zu sparen.
- **Kürzer wird der Code vor allem durch Weglassen:** rund 95 Zeilen Rücksicht auf alte Datenbankstände (C-6) und rund 80 Zeilen Reste (C-8).
- **Der Testlauf lässt sich fast halbieren:** 3:37 auf 2:00 Minuten, bei gleich vielen Prüfungen (C-9).

„Getestet“ heißt: in einer Kopie gebaut, Testlauf dort ohne Fehler. „Gezählt“ heißt: an den Fundstellen nachgezählt. Alles andere ist geschätzt. Das Repo ist unverändert.

**Reihenfolge, die ich empfehle:** (1) F-1 bis F-5 mit C-2, (2) C-1 und C-3 bis C-5, (3) C-6 bis C-8, (4) C-9, (5) C-10 bis C-17 als kleine Pakete. Den Rest nur, wenn die Datei ohnehin angefasst wird.

## Vorschläge, sortiert nach Nutzen zu Aufwand

### C-1 Zwischenspeicher der aktuellen Veranstaltung greift nie
- **Status:** behoben in 1.8.10 (30c)
- **Fundstelle:** `lib/veranstaltung_lib.php:160`. Geprüft wird `$GLOBALS`, geschrieben wird in `ctx()`. Das verletzt auch K-e.
- **Wirkung (gemessen):** Dieselbe Abfrage läuft auf der Startseite 204-mal. Mit der Änderung sinkt die Startseite von 386 auf 183 Abfragen, „Anmelden“ von 136 auf 72.
- **Nutzen** hoch, **Aufwand** eine Zeile, **Risiko** gering, **Zeilen** 0.
```php
// vorher
if (!array_key_exists('ws_va_aktuell', $GLOBALS)) {
// nachher
if (!ctx_da('va_aktuell')) {
```

### C-2 Aktionen geben `bool` statt Fehlertext zurück (K-a)
- **Status:** behoben in 1.10.4 (30g)
- **Fundstellen:** `seiten/team_daten.php:31`, `team_mailings.php:35`, `team_newsletter.php:40`, `team_personen.php:83`, `:97`, `:119`, `team_teilnahme.php:45`, `team_workshops.php:36`. Schlägt die Aktion fehl, steht dort der Erfolgstext in Rot (F-2).
- **Vorschlag:** Die Funktionen geben `?string` zurück, die Seiten nutzen `fertig_oder_fehler()`. Dieselbe Abweichung haben unter anderem `rm_planen`, `programm_punkt_loeschen`, `programm_zuordnen`, `nl_person_loeschen` und `host_aendern`. Dazu ein Grep-Test in `konventionen.php`, der `fertig(… ? 'ok' : 'fehler', '<fester Text>'` meldet.
- **Nutzen** hoch, **Aufwand** klein bis mittel, **Risiko** gering, **Zeilen** etwa 0.
```php
// vorher
fertig(rm_loeschen($id, $ich) ? 'ok' : 'fehler', 'Entwurf gelöscht.', '/team/mailings');
// nachher: rm_loeschen(): ?string, null = gelöscht
fertig_oder_fehler(rm_loeschen($id, $ich), 'Entwurf gelöscht.', '/team/mailings');
```

### C-3 Einstellungen und Veranstaltung einmal je Anfrage lesen (getestet)
- **Status:** umgesetzt in 1.12.1 (30f Teil 1)
- **Fundstellen:** `va_zeile` `veranstaltung_lib:168`, `va_icon_name` `:747`, `einstellung` `db_lib:127`. Jeder Aufruf fragt einzeln ab.
- **Wirkung (gemessen, mit C-1):** Summe aller gemessenen Seiten 3611 → 1836 Abfragen, Startseite 386 → 56.
- **Nutzen** hoch, **Aufwand** klein, **Risiko** gering bis mittel: Nach jedem Schreiben muss `va_stand_weg()` laufen (rund zehn Stellen). Nach einem Rollback oder in einem langen Job kann ein Wert kurz veraltet sein. **Zeilen** +27 (gezählt).
```php
// vorher, bei jedem Aufruf
return db_zeile('SELECT * FROM veranstaltung WHERE id = ?', [$id ?? va_id()]);
// nachher
function va_stand(int $id): array {
    $alle = ctx('va_stand') ?? [];
    if (!isset($alle[$id])) {
        $alle[$id] = ['zeile' => db_zeile('SELECT * FROM veranstaltung WHERE id = ?', [$id]),
            'werte' => array_column(db_zeilen('SELECT schluessel, wert FROM va_einstellung WHERE veranstaltung_id = ?', [$id]), 'wert', 'schluessel')];
        ctx_setzen('va_stand', $alle);
    }
    return $alle[$id];
}
return va_stand($id ?? va_id())['zeile'];            // va_zeile()
return va_stand(va_id())['werte'][$schluessel] ?? null; // einstellung()
```

### C-4 Zahlen je Termin, Programm und Texte gesammelt laden (getestet)
- **Status:** umgesetzt in 1.12.1 (30f Teil 1) bis auf `teil_programm.php` und `programm_veroeffentlicht()`; die folgen nach den visuellen Änderungen
- **Fundstellen:** `team_termine` `team_lib:437`, `seiten/teil_programm.php`, `programm_veroeffentlicht` `programm_lib:124`, `inhalt` `inhalt_lib:25`.
- **Vorschlag:** Eine Abfrage für alle Termine, dazu Programm und Texte je Anfrage merken.
- **Wirkung (gemessen, mit C-3):** Startseite 56 → 16, `/team` 105 → 70, Statistik 59 → 42.
- **Wichtig:** `anm_belegt()` und `anm_frei()` bleiben für Prüfungen unter der Sperre frische Abfragen.
- **Nutzen** hoch, **Aufwand** klein, **Risiko** gering, **Zeilen** +40 zusammen mit C-5 (gezählt).
```php
// vorher, je Termin drei Abfragen
'belegt' => anm_belegt($tid), 'warte' => anm_wartend($tid), 'angebote' => db_zahl('SELECT COUNT(*) …', [va_id(), $tid]),
// nachher, eine Abfrage für alle Termine
$zahlen = anm_termin_zahlen(); // GROUP BY termin_id, status
$z = $zahlen[$tid] ?? ['belegt' => 0, 'warte' => 0, 'angebote' => 0];
```

### C-5 Exporte ohne Abfrage je Person (getestet)
- **Status:** umgesetzt in 1.12.1 (30f Teil 1), auch „CME“
- **Fundstellen:** `export_lib:482`, `:486`, `:507`, `:523`.
- **Wirkung (gemessen, 249 Anmeldungen):** Export „Teilnehmende“ 359 → 18 Abfragen und 99 → 20 ms, Export „Essen“ 234 → 17. Die Zahl wächst nicht mehr mit den Anmeldungen. Die CSV-Dateien sind inhaltsgleich, xlsx habe ich nicht verglichen.
- **Offen:** „CME“ bleibt bei 57 Abfragen (`tn_anwesend` je Person).
- **Nutzen** mittel, **Aufwand** klein, **Risiko** gering, **Zeilen** siehe C-4.
```php
// vorher
if ($bg !== '' && db_wert('SELECT berufsgruppe FROM anmeldung WHERE id = ?', [$pl['anmeldung_id']]) !== $bg) {
// nachher, der Wert ist schon geladen
if ($bg !== '' && $pl['berufsgruppe'] !== $bg) {
```

### C-6 „Gibt es die Tabelle schon?“ entfernen (mit stillgelegten Prüfungen getestet)
- **Status:** umgesetzt in 1.13.2 (30f Teil 2); `va_tabellen_da()` bleibt bis Teil 3 für `html_lib` und `vorschau_lib`
- **Fundstellen:** `va_tabellen_da` 21 Aufrufe (unter anderem `veranstaltung_lib:145`–`222`, `html_lib:109`/`285`/`311`, `inhalt_lib:21`/`31`/`42`), `va_reihen_da` 8, `va_rechte_da` 7, `db_tabelle_da`/`db_spalte_da` 12 Treffer, dazu `function_exists('anm_workshops')` `sicherung_lib:272`/`410` und `function_exists('va_rechte_da')` `audit_lib:45`.
- **Beleg:** `index.php`, Jobs, Kommandozeile, Installer und Wiederherstellung wenden die Migrationen an, bevor sie die Tabellen nutzen. Mit allen fünf Prüffunktionen auf `return true` läuft der volle Testlauf durch (1493 ok).
- **Behalten:** `installiert() && …` in `html_lib:396` und `vorschau_lib:70` für den Zustand vor der Installation. Ein Test nutzt `db_spalte_da` (`23_team_konten:22`).
- **Nutzen** mittel (4 bis 7 Abfragen je Anfrage weniger), **Aufwand** klein, **Risiko** gering, **Zeilen** etwa −95.
```php
// vorher, audit_schreiben(): zwei INSERT-Varianten, Spalten werden je Eintrag nachgesehen
$mitObjekt = db_spalte_da('audit', 'objekt_art');
$mitWer = db_spalte_da('audit', 'wer');
db_ausfuehren('INSERT INTO audit (…' . ($mitObjekt ? ', objekt_art, objekt_id' : '') . ($mitWer ? ', wer' : '') . ') …');
// nachher
db_ausfuehren('INSERT INTO audit (zeit, konto_id, art, text, veranstaltung_id, objekt_art, objekt_id, wer) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', […]);
```

### C-7 Protokoll: Objekt und Nummer nur einmal angeben
- **Status:** offen, 30f Teil 3 (braucht `programm_lib`)
- **Fundstellen:** 76 der 106 Aufrufe von `audit_schreiben` nutzen `audit_text`, alle 76 geben auch `$bezug` an. Bei 75 stehen Objekt und Nummer doppelt, zum Beispiel `anmeldung_lib:569`, `konto_lib:84`, `programm_lib:551`, `rundmail_lib:632`, `team_lib:280`.
- **Vorschlag:** `audit_schreiben` setzt den Vorsatz selbst, `audit_text` entfällt. Den einen abweichenden Aufruf einzeln prüfen.
- **Nutzen** mittel, **Aufwand** klein (mechanisch), **Risiko** gering, die Texte bleiben gleich. **Zeilen** etwa −5, dafür 76 kürzere Zeilen.
```php
// vorher
audit_schreiben('konto', audit_text('konto', $id, 'Adresse bestätigt'), $id, ['konto' => $id]);
// nachher
audit_schreiben('konto', 'Adresse bestätigt', $id, ['konto' => $id]);
```

### C-8 Toter Code und Reste
- **Status:** umgesetzt in 1.12.1 (30f Teil 1) bis auf Reste in `html_lib` und `programm_lib`
- **Löschen (ohne Aufrufer in server, tools und Strings):** `audit_liste` `audit_lib:65`, `sitzung_wechseln` `sitzung_lib:101`, `kopf_nonce_attr` `kopfzeilen_lib:20`, `zertifikat_umbruch` `zertifikat_lib:428`, `START_ABSCHNITTE` `inhalt_lib:305`. Zusammen 42 Zeilen (gezählt).
- **Sitzungsarten „team“ und „link“ sind gleich** (`sitzung_lib:18`): Der Parameter von `sitzung_starten` kann weg (4 weitere Aufrufer).
- **Leere Überschriften:** sechs am Ende von `teilnahme_lib` (ab `:116`), „CSV“ `team_lib:549`, „Fotos der Dozierenden“ `programm_lib:868`.
- **Verwaiste oder veraltete Kommentare:** `db_lib:104`–`112`, `export_lib:5` (nennt `statistik_lib`, die Funktion steht in derselben Datei), `html_lib:6`, der Kommentar zu `tk_link` in `tnkonto_lib`.
- **Nicht tot:** `betrieb_zeile_*` (dynamisch aufgerufen). `/team/anmeldungen` und `/team/profil` leiten nur noch um. Im Code verweist nichts mehr darauf, nur Tests. Für alte Lesezeichen können sie bleiben.
- **Nutzen** mittel, **Aufwand** klein, **Risiko** sehr gering, **Zeilen** etwa −80.
```php
// vorher
sitzung_starten('link');
// nachher
sitzung_starten();
```

### C-9 Testdatenbank merken statt jedes Mal neu bauen (getestet)
- **Status:** erledigt in 1.8.11 (30d)
- **Fundstelle:** `test_frisch()` in `tools/tests/basis.php`. Je Aufruf rund 1,7 s, davon etwa 0,9 s für die Migrationen. Es gibt 65 Aufrufstellen (mit `http_frisch`).
- **Vorschlag:** Beim ersten Mal wie heute aufbauen, danach Zeilen und Bilddateien aus dem Speicher zurückspielen. Weicht der Tabellenaufbau ab, wird neu aufgebaut.
- **Wirkung (gemessen, gleiche Last):** 3:37 → 2:00 Minuten, 1493 ok in beiden Fällen.
- **Nutzen** hoch bei jedem PR, **Aufwand** klein, **Risiko** gering, **Zeilen** +64 (nur Tests).
```php
// nachher, am Anfang von test_frisch()
$k = json_encode([$opt['beispiel'] ?? true, !empty($opt['warteliste'])]);
if (isset($stand[$k]) && test_stand_laden($stand[$k]['tabellen'])) {
    return $stand[$k]['erg']; // dazu die Bilddateien zurücklegen
}
```

### C-10 „Link erzeugen und Mail einreihen“ an einer Stelle
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- **Fundstellen:** `anm_link_erzeugen` mit Mail `anmeldung_lib:522`/`581`/`711`/`840`/`950`, `team_lib:402`, `zertifikat_lib:95`, `seiten/deine_anmeldung.php:78`. `tk_link` mit Mail `team_lib:525`, `tnkonto_lib:184`/`188`/`224`/`228`/`365`. `anm_uebernehmen_senden` (`:515`) und `anm_zugang_senden` (`:574`) sind fast gleich.
- **Vorschlag:** `anm_link_senden()` und `tk_link_senden()`. Die Seite `deine_anmeldung` baut dann keine Mail mehr selbst.
- **Nutzen** mittel, **Aufwand** mittel, **Risiko** gering bis mittel (Gültigkeit und Zweck je Aufruf erhalten), **Zeilen** etwa −25.
```php
// vorher, team_passwort_link()
$l = tk_link($kontoId, 'passwort');
mail_vorlage_einreihen($k['email'], 'konto_passwort', ['vorname' => tk_namen($k)['vorname'], 'link' => $l['url'], 'gueltig' => $l['gueltig']]);
// nachher
tk_link_senden($k, 'passwort', 'konto_passwort');
```

### C-11 Bremse für „Link anfordern“ und Weiterleitung nach dem Login
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- **Fundstellen:** Bremse `deine_anmeldung:51`–`65`, `konto_passwort_vergessen:13`–`23`, ähnlich `konto_neu:45`, `newsletter:32`–`40`. Login-Block wortgleich in `deine_anmeldung:37`–`45` und `einloggen:38`–`47`, das Ziel noch einmal in `passkey.php:64`.
- **Vorschlag:** `rate_link_erlaubt($email)` (prüft und zählt) und `login_weiter($konto): never`.
- **Nutzen** mittel: Eine Sicherheitsregel steht nur noch einmal da. **Aufwand** klein, **Risiko** gering, **Zeilen** etwa −10.

### C-12 `va_von()` über `va_mit()`
- **Status:** umgesetzt in 1.12.1 (30f Teil 1)
- `veranstaltung_lib:188`–`201` wiederholt `va_mit()` (`:204`). Neu: `return va_mit($id, fn() => va($schluessel));`
- **Nutzen** klein, **Aufwand** sehr klein, **Risiko** keins erkennbar, **Zeilen** −12.

### C-13 Zwei bis drei kleine DB-Helfer
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- `db_ids()` für `array_map('intval', array_column(…))` (15-mal, zum Beispiel `veranstaltung_lib:1049`, `rundmail_lib:128`) und `db_spalte()` für `array_column(db_zeilen(…))` (17-mal).
- `db_einfuegen($tabelle, $werte): int` für INSERT mit `lastInsertId` (rund 16 Stellen). Es lohnt sich vor allem bei langen Platzhalterlisten: `programm_lib:515`/`750`/`792`, `anmeldung_lib:692`, `team_lib:306`.
- **Nutzen** mittel, **Aufwand** klein, **Risiko** gering, **Zeilen** etwa −15.

### C-14 Kleine Text- und Pfadhelfer
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- `text_zeile()` für Leerraum zusammenfassen (17-mal), `programm_name($p)` für Kürzel und Titel (11-mal, zum Beispiel `programm_lib:467`, `team_programm:121`), `programm_format_html($p)` für das Format-Kürzel (3 Closures: `teil_programm:39`, `team_programm:180`, `team_dozierende:72`), `pfad_mit()` für `http_build_query(array_filter())` (6 Seiten).
- **Nutzen** mittel, **Aufwand** klein, **Risiko** gering, **Zeilen** etwa −25.

### C-15 Sicherung: gemeinsamer Block
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- `sicherung_lib:227`–`236` und `365`–`374` sind wortgleich (Sperren holen, Tabellen löschen). Vorschlag: `db_sperren()` und `db_tabellen_loeschen()`. Das behebt auch, dass schon geholte Sperren hängen bleiben, wenn eine spätere scheitert.
- **Nutzen** mittel, **Aufwand** klein, **Risiko** mittel (heikler Ablauf, Test vorhanden), **Zeilen** etwa −12.

### C-16 Nachrück-Angebot
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- `anm_nachruecken` `anmeldung_lib:946`–`956` und `team_angebot` `team_lib:397`–`405` schicken dasselbe Angebot. Vorschlag: `anm_angebot_senden($platz, $jetzt)`. Die Prüfungen davor bleiben getrennt.
- **Nutzen** mittel, **Aufwand** klein, **Risiko** gering, **Zeilen** etwa −8.

### C-17 Platz-Aktionen in „Personen“ und „Workshops“
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- `team_personen:69`–`83` und `team_workshops:21`–`36`, dazu der Kasten „Bitte bestätigen“ (`:260` und `:78`). Vorschlag: eine Funktion für beide Seiten.
- **Nutzen** mittel, **Aufwand** klein, **Risiko** gering, **Zeilen** etwa −15.

### C-18 Weitere mehrfache Abfragen
- **Status:** umgesetzt in 1.12.1 (30f Teil 1); Rechte und Passkeys auf `/team/konten` bleiben frische Abfragen (Sicherheit vor Tempo)
- `stat_daten` (`statistik_lib:20`): je Berufsgruppe eine Abfrage und mehrere Einzelzahlen; zwei Abfragen mit `GROUP BY` genügen.
- `/team` ruft `team_termine` und `mail_stand` je zweimal auf. `/team/konten` bleibt bei 62 Abfragen (`va_alle` 7-mal, Passkey-Zahl 14-mal für 3 Konten).
- **Nutzen** klein bis mittel, **Aufwand** klein, **Risiko** gering, **Zeilen** etwa 0.

### C-19 Kleinere Dubletten
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- App-Einrichtung mit QR-Code: `einloggen:128` und `konto_zweitfaktor:56`.
- `pk_ursprung()` mit Null-Prüfung 5-mal (`passkey_lib:479`/`498`/`511`/`558`/`588`): eine Variante, die den Fehler selbst wirft.
- Seite „Link abgelaufen“ 3-mal: `link:42`, `konto_link:29`, `newsletter_bestaetigen:25`.
- **Nutzen** klein, **Aufwand** klein, **Risiko** gering, **Zeilen** etwa −20.

### C-20 JavaScript: Vorschau und Passkey
- **Status:** offen, 30f Teil 3
- `vorschau.js:18`–`54` und `startseite.js:78`–`97` samt `:167`–`173` enthalten dieselbe Vorschau mit derselben Firefox-Lösung. Vorschlag: `ws.vorschau(form, frame, nachher)`.
- `passkey.js:77` und `zweitfaktor.js:58` packen die Antwort gleich ein, auch „abgebrochen“ wird doppelt erkannt. Vorschlag: `ws.pkAntwort(c)` und `ws.pkAbgebrochen(e)`.
- **Nutzen** mittel, **Aufwand** klein, **Risiko** mittel: gemeinsame Teile, also voller Browser-Lauf. **Zeilen** etwa −30.

### C-21 Große Funktionen: nur diese fünf teilen
- **Status:** umgesetzt in 1.13.2 (30f Teil 2) für `export_erzeugen`, `zertifikat_pdf` und `va_pruefen`; `seite_kopf` und `programm_punkt_pruefen` in Teil 3
| Funktion | Zeilen | Tiefe | Verzweigungen | Teilung |
|---|---|---|---|---|
| `programm_punkt_pruefen` `programm_lib:286` | 122 | 4 | 71 | Prüfung der Termine herausziehen |
| `va_pruefen` `veranstaltung_lib:471` | 117 | 4 | 58 | Einzelwert je Art, danach Zusammenhänge |
| `seite_kopf` `html_lib:45` | 110 | 3 | 60 | Metaangaben, Navigation, Personen-Menü |
| `export_erzeugen` `export_lib:465` | 113 | 4 | 55 | je Exportart eine Funktion, Auswahl per `match` |
| `zertifikat_pdf` `zertifikat_lib:206` | 220 | 2 | 27 | nach Abschnitten der Seite |

- **Nutzen** mittel, **Aufwand** mittel, **Risiko** gering bis mittel, **Zeilen** etwa +20.

### C-22 `veranstaltung_lib` (1248 Zeilen) teilen
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- Rechte (rund 290 Zeilen) und Reihen (rund 170) in eigene Dateien, das Icon (rund 130) wahlweise dazu. Bei `inhalt_lib` ließe sich der Startseiten-Teil (rund 300) abtrennen. `anmeldung_lib` und `rundmail_lib` sind groß, aber in sich geschlossen.
- **Nutzen** klein bis mittel, **Aufwand** klein, **Risiko** sehr gering, **Zeilen** 0.

### C-23 Regel K-b passt nicht zum Code (Entscheidung nötig)
- **Status:** umgesetzt in 1.13.2 (30f Teil 2): Regel angepasst, Name überall `$durch` mit Grep-Test; `programm_lib` in Teil 3
- `konzept.md:271` schreibt `?int $durch` mit Standardwert `akteur()` vor. `akteur()` gibt es nicht. 45 Parameter heißen `$kontoId`, 18 `$durch`.
- **Empfehlung:** Namen vereinheitlichen und per Grep prüfen, den Standardwert aus der Regel streichen. Ein ausdrücklich übergebener Akteur ist sicherer als ein stiller Standard, und die Seiten übergeben ihn meist schon.
- **Nutzen** mittel, **Aufwand** klein bis mittel, **Risiko** gering, **Zeilen** 0.

### C-24 Überlange Zeilen
- **Status:** umgesetzt in 1.13.2 (30f Teil 2)
- 471 Zeilen sind länger als 200 Zeichen, 109 länger als 300. Sinnvoll sind `team_mailings:201`/`215`, `team_personen:179`, `team_protokoll:55`, jeweils beim nächsten Anfassen. Das Komponentenblatt (32 davon) kann so bleiben.
- PHP 8.3: `match` und benannte Argumente helfen punktuell (C-21, `audit_suchen` und `link_erzeugen` mit je 7 Parametern). Für Enums, `readonly` oder Klassen habe ich keine Stelle gefunden, an der der Gewinn den Umbau trägt.

### C-25 Lücken in den Tests
- **Status:** Newsletter und Konventionen teilweise in 30a und 30d, Bremse und Angebote in 30f Teil 2; offen: Newsletter-Bestellung im Browserlauf, 30f Teil 3
- **Newsletter:** Der HTTP-Test (`http_tests.php` ab `:1484`) löst die Rechenaufgabe selbst, der Browser-Lauf öffnet `/newsletter` nur. Deshalb blieb F-1 unbemerkt. Nötig: im Browser-Lauf wirklich bestellen, dazu ein Grep-Test „wer `spam_felder()` nutzt, hat `data-pow` und `data-pow-zustand`“.
- **Fehlerfälle:** Kein Test prüft den Meldungstext, wenn eine Aktion scheitert (F-2).
- **Konventionen:** Der Grep-Test deckt K-a, K-b und K-e nicht ab.

## Nicht zusammenlegen

- **`anm_anlegen` und `team_anlegen`**, ebenso `anm_daten_setzen` und `team_anm_daten`, `anm_angebot_annehmen` und `team_platz_geben`: Die Regeln sind verschieden (Fristen, Überbuchen, Bestätigung). Teilen lässt sich nur das INSERT.
- **`editor_knoten` und `rm_knoten`:** Sie sehen ähnlich aus, aber gespeicherte Mailings müssen unverändert bleiben, und `rm_knoten` erzeugt zusätzlich Mail-HTML und Text.
- **PDF von Zertifikat, Export und Unterschriftenliste:** Die Layouts sind verschieden. Ein gemeinsamer PDF-Baukasten wäre komplizierter als die drei Funktionen.
- **`migration_katalog`, `mail_vorlage_roh`, `smtp_senden`:** Sie sind lang, aber reine Daten oder ein fester Ablauf.
- **Die Passkey-Prüfungen und die Zweige des zweiten Faktors in `einloggen.php`:** Hier zählt, dass jeder Schritt einzeln lesbar ist.
- **Die einzeiligen Hüllen um `link_lib`** und die kleinen Seiten (robots, sitemap, health, jobs, Vorschauen).
- **Zwischenspeicher für `anm_belegt` und `anm_frei`:** Unter der Sperre müssen sie frisch lesen, sonst drohen doppelt vergebene Plätze.

## Schon gut

- `link_lib`, `ratelimit_lib`, `db_lib`, `jobs_lib`, `formular_lib` und `gestaltung_lib` sind klare, gemeinsame Bausteine.
- `anm_sperre` mit Transaktion schützt die Platzvergabe an einer Stelle.
- Einstellungen und Startseitentexte stehen in Katalogen (`VA_KATALOG`, `START_TEXTE`) statt verstreut im Code.
- Keine Seite ruft `db_*` auf (K-d). Kommentare nennen den Grund einer Lösung.
- `basis.js` wird überall genutzt, es gibt keine eigenen fetch-Kopien mehr.
- Die Indizes passen zu den häufigen Abfragen; ich empfehle keinen neuen.
- Der Testlauf mit Beispieldaten war gut genug, um die Umbauten C-3 bis C-6 abzusichern.

## Messwerte

Grundlage: 249 Anmeldungen, 366 Plätze, 6 Termine, 3 Veranstaltungen, lokale Datenbank, zweiter Aufruf je Seite. Millisekunden schwanken mit der Last. Liegt die Datenbank beim Hoster auf einem anderen Rechner, zählt jede gesparte Abfrage mehr; das ist eine Annahme, nicht gemessen.

| Seite | Abfragen heute | mit C-1, C-3 | dazu C-4, C-5 | ms |
|---|---|---|---|---|
| Startseite | 386 | 56 | 16 | 55 → 14 → 7 |
| Startseite, eingeloggt | 396 | 61 | 20 | 63 → 14 → 8 |
| Export Teilnehmende | 359 | 360 | 18 | 99 → 80 → 20 |
| Export Essen | 234 | 235 | 17 | 39 → 39 → 13 |
| Einstellungen | 167 | 40 | 25 | 30 → 12 → 9,5 |
| Konten | 156 | 62 | 62 | 29 → 17 → 15 |
| Team-Übersicht | 138 | 105 | 70 | 31 → 25 → 19 |
| Anmelden | 136 | 16 | 16 | 24 → 7 → 7 |
| Deine Anmeldung | 105 | 21 | 21 | 20 → 7 → 7 |
| Statistik | 89 | 59 | 42 | – |
| **alle gemessenen Seiten** | **3611** | **1836** | **993** | – |

- **Gleiche Ausgabe:** 48 Antworten (HTML und CSV) vor und nach dem Umbau verglichen. Zwei weichen ab, nur bei Sicherungsgröße und laufenden Statuswerten.
- **Testlauf der Variante mit C-1 und C-3 bis C-5:** Zuerst 5 Fehler, weil der Testprozess seine eigenen Einstellungen zwischenspeichert. Nötig ist eine Zeile in `http_anfrage()` (`va_zwischenspeicher_leeren();`). Danach mit C-6 1493 ok, 0 Fehler.
- **EXPLAIN mit 1500 Mails:** Drei Zählungen in `mail_stand` lesen alle offenen Mails. Bei dieser Größe ist das unkritisch.
- **Umfang:** lib 15 964 Zeilen, Seiten 5 742, JavaScript 2 146, Tests 5 990. 923 Funktionen mit Tests, davon 58 länger als 60 Zeilen und 26 länger als 100.

## Nebenbei gefundene Fehler

**Nachgestellt**

- _[behoben in 1.8.8 (30a)]_ **F-1 (schwer) Newsletter-Bestellung kommt nicht an.** `seiten/newsletter.php:51` fehlen `data-pow`, `data-pow-bits` und `data-pow-worker`, dem Knopf (`:65`) `data-pow-knopf`, und die Zustandszeile `data-pow-zustand` fehlt ganz. `pow.js` startet deshalb nicht, die Bestellung wird als Spam verworfen, die Seite meldet trotzdem „Fast geschafft“. In Chromium ohne die Angaben: keine Mail, keine Person angelegt. Mit den Angaben: Mail da, Person angelegt. Die Newsletter-Häkchen bei der Anmeldung laufen über ein anderes Formular, das die Angaben hat.
- _[behoben in 1.10.4 (30g)]_ **F-2 Erfolgstext in Rot bei gescheiterter Aktion** (8 Stellen, siehe C-2). Nachgestellt für „Entwurf gelöscht.“, „Aus allen Listen gelöscht.“, „Passwort-Link ist unterwegs.“, „Gespeichert.“ und „Eintrag entfernt“. Letzteres geht nur mit einer von Hand gebauten Anfrage; eine unbekannte Nummer ergibt vorher 404.
- _[behoben in 1.9.0 (30e)]_ **F-3 Adresse bleibt als „nicht zustellbar“ markiert,** auch wenn eine spätere Mail ankommt (`mail_lib:502`). Grund: Nach dem Versand wird die Adresse geleert (`:241`), die Abfrage findet den Erfolg nicht mehr.
- _[behoben in 1.10.4 (30g)]_ **F-4 Neue Adresse über den Konto-Link** (`tnkonto_lib`, `tk_link_einloesen`) ändert nur die Anmeldung der aktuellen Veranstaltung. Zwei weitere behielten im Versuch die alte Adresse. `konto_adresse_aendern` (`konto_lib:127`) ändert dagegen alle. Bitte entscheiden, was gelten soll.
- _[behoben in 1.10.4 (30g)]_ **F-5 Zweite Fehlermeldung ohne Grund** in den Einstellungen (`veranstaltung_lib:558`, `:572`): Bei ungültigem Beginn erscheint auch „Ende muss nach Beginn liegen“. `!isset($a, $b)` prüft nur, ob nicht beide Fehler da sind.

**Nur gelesen, nicht nachgestellt**

- _[behoben in 1.10.4 (30g)]_ **F-6** `team_mailings:69` wertet das Ergebnis von `rm_planen()` nicht aus.
- _[behoben in 1.8.10 (30c)]_ **F-7** `team_personen:37`–`59` speichert Daten, Essen und Workshops ohne gemeinsame Transaktion. Scheitern die Workshops, ist der Rest schon gespeichert, ohne Mail.
- _[behoben in 1.9.0 (30e)]_ **F-8** Die Mail „platz_erhalten“ schreibt „du hast den Platz angenommen“, auch wenn das Team ihn vergeben hat.
- _[Bremse behoben in 1.9.0 (30e), Rest in 1.10.4 (30g)]_ **F-9** Kleinigkeiten: „Bestätigungsmail erneut“ in `deine_anmeldung` hat keine Bremse. `team_veranstaltungen` vergisst die gewählte Veranstaltung auch, wenn das Löschen scheitert.

## Grenzen der Prüfung

Nicht vollständig gelesen: Teile von `team_konten`, `team_daten`, `team_komponenten` und `team_newsletter`, außerdem `cli/konto.php`, `beispieldaten.php` und die meisten einzelnen Testdateien. Die geänderten Kopien liefen durch den PHP-Testlauf, nicht durch den Browser-Lauf. C-7, C-8 und C-10 bis C-24 sind Vorschläge ohne Probeumbau.

---

# Gestaltung: Wie einheitlich, wie zentral, wie bereit für AP-29?

Stand `9a79b89`, Version 1.8.7. Nichts am Repo geändert. CSS = `server/public/assets/site.css`, Seiten = `server/seiten/`, Libs = `server/lib/`.

## Antwort auf die Kernfrage

**Farben der Grundflächen lassen sich heute schon an einer Stelle tauschen. Status-Farben, Formen, Schriftgrößen, Mails und PDF noch nicht.**

- **Probe:** Komponentenblatt ohne Datenbank gerendert, 1200 px breit (ausgelassen: das Rechte-Feld, es braucht die Datenbank). Dann nur 11 Rollen-Tokens auf hell gestellt, dazu `color-scheme`. **363 von 372 Textstellen bleiben lesbar (WCAG AA), 9 fallen durch.** Grenzen: nur sichtbarer Text; Hover, Fokus, zugeklappte Menüs, Kopfleiste und Programmraster sind nicht dabei und nur im Code gelesen (D-3).
- **Was im Weg steht, nach Gewicht:**
  1. 169 Stellen im CSS greifen direkt zur Palette (`--lila`, `--rot` …) statt zu einer Aufgabe. `--rot` hat fünf Bedeutungen (D-1).
  2. Formen haben kaum Tokens: 41 Schriftgrößen, 31 Abstände, Kästen und Felder ganz ohne Rundungs-Token (D-2).
  3. Farbnamen steuern Verhalten und stehen in sichtbaren Texten (D-4, D-5).
  4. Mails und PDF teilen mit der Website Farbwerte, aber keine Rollen (D-6, D-7).

**Empfehlung bei der kurzen Frist (2027-01-20):** vorher nur D-1, D-2 Teil a, D-4, D-6, D-9 Teil a und D-10. Sie ändern nichts Sichtbares und verkleinern 29a und 29d. Prüfen lässt sich das mit `tools/browser/bildvergleich.js` (Bilder, Mails, PDF, Excel). Zwei Grenzen: Hover und Fokus vergleicht das Skript nicht, und umbenannte Klassen (D-4, D-9 a) meldet es als Abweichung im Markup, dort zählen dann nur die Bilder. Alles andere beim Anfassen der jeweiligen Seite oder gar nicht.

| Kürzel | Thema | Nutzen | Aufwand | Risiko | Zeitpunkt |
|---|---|---|---|---|---|
| D-1 | Rollen-Tokens statt Palette | sehr hoch | mittel | gering | VOR |
| D-2 | Formen, Größen, Ebenen als Tokens | sehr hoch | a klein, b groß | a gering, b mittel | a VOR, b IN |
| D-3 | Stellen, die Dunkel voraussetzen | hoch | klein | gering | IN (29a) |
| D-4 | Arten nach Aufgabe benennen | hoch | klein | gering | VOR |
| D-5 | Ein Ton je Status, Web und Mail | hoch | klein | gering | IN (29a) |
| D-6 | Mail-Stile an einer Stelle | hoch | klein | gering | VOR |
| D-7 | PDF: Schriftrollen, Farbrollen | mittel | klein | gering | IN (29d) |
| D-8 | Ein Formularsystem, Lücken in `feld()` | hoch | mittel | mittel | IN (29a/29b) |
| D-9 | Fehlende Bausteine | mittel | mittel | gering | a VOR, b IN |
| D-10 | Tests gegen Wildwuchs | hoch | klein | keins | VOR |
| D-11 | Komponentenblatt vervollständigen | hoch | mittel | keins | IN (29a) |
| D-12 | Gleiche Aktion, gleiches Aussehen | mittel | klein | gering | IN (29c) |
| D-13 | Zustände: gesperrt, lädt, aria | mittel | klein | gering | IN, aria jederzeit |
| D-14 | Zielgrößen, Kontrast der Ränder, Tastatur | mittel | klein | gering | IN |
| D-15 | Marke: App-Name, Icons, Bilder | mittel | klein | gering | IN (29d) |
| D-16 | Toter Akzent „Rot“ samt zweitem Logo | klein | klein | keins | VOR oder 29a |
| D-17 | CSS-Reste und Doppelungen | klein | klein | gering | IN (29e) |
| D-18 | Form der Helfer | klein | mittel | mittel | lassen |

---

## Vorschläge

### D-1 Rollen-Tokens statt Palette (VOR AP-29)
- **Status:** erledigt in 1.8.11 (30d)

**Befund:** 169 direkte Zugriffe auf die Palette außerhalb von `:root` (Rollen-Tokens: 374). Verteilung: `--lila` 32, `--rot` 32, `--nachtblau` 29, `--gruen` 24, `--weiss` 16, `--schwarz` 8, `--rot-300` 7, `--lila-200` 6, `--lila-600` 5, `--lila-100` 4, `--lila-900` 2, `--papier-grau` 2, `--rot-700` 1, `--papier` 1.

`--rot` heißt je nach Stelle:

| Bedeutung | CSS-Zeilen |
|---|---|
| Fehler, Gefahr | 223, 224, 258, 290, 379, 413, 417, 426, 517, 660, 675, 938, 939 |
| Warteliste | 278, 280, 398, 404, 427, 811 |
| Workshop, Fallbesprechung | 389, 639, 750, 774, 775 |
| Nicht veröffentlicht | 394, 408, 883 |
| Ersetzt, alt | 369, 817 |

Auf der Startseite sind deshalb Workshop-Kürzel und Wartelisten-Chip gleich rot. `--nachtblau` steht meist als Schrift auf einer Farbfläche (z. B. 222, 389, 413, 415, 774, 811), `--lila` 5× als `accent-color` (245, 257, 272, 285, 313).

**Vorschlag:** Je Aufgabe drei Tokens: Fläche, Schrift auf der Fläche, Schrift auf dem Grund.

```
--ok / --auf-ok / --ok-text                 --fehler / --auf-fehler / --fehler-text
--hinweis / --auf-hinweis                   --warteliste / --auf-warteliste / --warteliste-text
--angebot / --auf-angebot                   --entwurf (nicht veröffentlicht)
--workshop / --auf-workshop                 --vortrag / --auf-vortrag        --station
--haupt / --auf-haupt (grüner Knopf)        --fokus   --schatten-farbe
```

Heute zeigen sie auf dieselben Palettenwerte, also ohne sichtbare Änderung. Danach steht die Palette nur noch in `:root`.

**Warum „-text“ nötig ist:** Als Schrift auf Weiß erreichen Lila 2,58, Rot 3,05 und Grün 2,05 (nötig 4,5). Ein Wert je Status reicht nur im dunklen Design.

**Nutzen** sehr hoch: neue Status-Farben ändern nur `:root`. **Aufwand** mittel: 169 Stellen, je eine Entscheidung. **Risiko** gering, der Bildvergleich deckt alles außer Hover und Fokus ab. **Ausnahmen:** QR (808, 809), Schreibfeld (995–1000), Mail-Vorschau (1008, 1010) bleiben fest hell.

### D-2 Formen, Größen und Ebenen als Tokens
- **Status:** Teil a erledigt in 1.8.11 (30d), Teil b in AP-29

**Befund** (nachgezählt):

| Wert | Verschiedene | Stellen | Token heute |
|---|---|---|---|
| Schriftgröße | 41 (34 feste, 7 `clamp`) | 140 | keiner |
| davon zwischen 10,2 und 15,7 px | 19 | 94 | keiner |
| Abstand (padding, margin, gap) | 31 | 571 | keiner |
| padding-Kombinationen | 71 | – | keiner |
| Rundung | 9 | 23 | 4 |
| Schatten | 20 | 27 | keiner |
| Übergang | 9 | 15 | keiner |
| z-index | 11 | 12 | keiner |
| Laufweite | 11 | 44 | 1, genutzt 4×; derselbe Wert .06em steht 11× ausgeschrieben |

Fast gleiche Nachbarn: .74/.75/.76, .84/.85/.86/.88/.9, .64/.66/.68/.7/.72 rem; Abstände 7/8/9/10/11 und 14/16/18/20/22 px.

**Größte Lücke:** Kästen, Felder, Kacheln und Tabellen haben gar keine Rundung. 47 Regeln zeichnen Rand plus Fläche ohne `border-radius`, z. B. 269, 339, 350, 436, 638, 759, 852, 995. Ein neues Design mit runden Kästen müsste jede davon einzeln anfassen. Feste Höhen neben den Tokens: 40 px (292, 293, 853), 38 (928), 34 (990), 52 (310, 608).

**Teil a, VOR AP-29:** Gerüst mit heutigen Werten.
- `--radius-kasten: 0`, `--radius-feld: 0`, `--linie-breite`, `--schatten-karte`, `--schatten-dialog`, `--dauer`, sechs benannte Ebenen für z-index.
- Einbau an den 47 Flächen, 27 Schatten, 12 z-index. Pixelgleich prüfbar.

**Teil b, IN AP-29 (29a, Reihe aus 28c):** Schriftgrößen auf etwa 8 Stufen, Abstände auf etwa 8. Das ändert das Aussehen und gehört laut Konzept zu AP-28. Bitte in 28c gleich eine Zuordnung alt → Stufe mitliefern, dann ist der Umbau fast mechanisch.

**Nutzen** sehr hoch. **Aufwand** a klein, b groß (711 Stellen). **Risiko** a gering, b mittel (Umbrüche auf dem Handy, Stufe 3).

### D-3 Stellen, die einen dunklen Grund voraussetzen (IN 29a)
- **Status:** AP-29

Nur nötig, wenn das neue Design hell wird oder beides kann. D-1 erledigt etwa die Hälfte.

| Was | Fundstellen |
|---|---|
| `color-scheme: dark` | CSS 111 |
| Hover hellt mit Weiß auf | CSS 217, 222, 403, 687 |
| Weißer Fokusring, auf Weiß unsichtbar | CSS 218, 494, 551 |
| Weiße Schrift beim Zeigen | CSS 517 |
| Weiße Markierungen | CSS 782, 791, 886 |
| Helles Lila als Schrift | CSS 526, 531, 536, 540, 546, 550, 786, 790, 880 |
| Grün als Schrift | CSS 532, 562, 564, 599 |
| Rot als Schrift | CSS 223, 224, 290, 426, 516, 602, 939 |
| `--linie-hell`, `--backdrop` mit fester Mischung | CSS `:root` |
| Feste dunkle Flächen | CSS 1065, 1082 |
| Logos „negativ“, `theme-color` | gestaltung_lib.php:22–25, html_lib.php:90 |

**In der Probe durchgefallen:** `.knopf.gefahr` und `.feldfehler` (3,05), `.menue-punkt.rot` (2,00), `.chip.rolle-leise` (2,81), aktiver Unterreiter `.team-unter a` (1,34, praktisch unsichtbar).

**Nutzen** hoch. **Aufwand** klein nach D-1. **Risiko** gering.

### D-4 Arten nach Aufgabe benennen statt nach Farbe (VOR AP-29)
- **Status:** erledigt in 1.8.11 (30d)

**Befund:** Die Farbe im Namen steuert auch Verhalten. In `basis.js:136, 139, 144` entscheidet `art === "lila"` über „Schließen“ oder „Verstanden“, `art === "rot"` über die Vorauswahl von „Abbrechen“.

| Heute | Vorschlag | Fundstellen |
|---|---|---|
| Knopf `gruen` | `haupt` | formular_lib.php:245 |
| Dialog `rot`, `gruen`, `lila` | `gefahr`, `bestaetigen`, `info` | formular_lib.php:392 ff., basis.js:115–144, CSS 675–677; gesetzt 5× `gruen`, 2× `lila` in PHP/JS, 4× `data-art="lila"` von Hand |
| `PROGRAMM_TYPEN[…]['farbe']` | `ton` = `workshop`, `vortrag`, `station` | programm_lib.php:20–27, teil_programm.php:47, 200, 206, team_programm.php:184, team_dozierende.php:76, teil_workshopwahl.php:65 |
| `.menue-punkt.rot` | `.gefahr` | team_konten.php:162, 163 |
| Editor-Befehl `lila` | `betont` | inhalt_lib.php:72, editor.js:35, 38, 69, 177, 353 |

**Texte, die mit neuen Farben falsch werden** (6 Stellen): teil_programm.php:197 („Weißer Rahmen … grün … lila“), team_personen.php:179 („grün fest, rot (W)“), team_programm.php:145 („weiße Linie“, „grün umrandet“, „hell-lila“), inhalt_lib.php:287 („Lila“ färbt), editor.js:35, team_einstellungen.php:169 („auf Nachtblau“). Besser ohne Farbwort: „umrandet = dein Termin“, „fest, (W) Warteliste, (A) Angebot“, Knopf „Betonen“. Diese Texte dürfen auch erst in 29 folgen, dann aber auf der Liste.

**Nutzen** hoch: sonst heißt im neuen Design ein blauer Knopf „gruen“. **Aufwand** klein. **Risiko** gering; Tests mit den alten Namen anpassen (`tools/tests/formular_helfer.php`).

### D-5 Ein Ton je Status, gleich in Web und Mail (IN 29a)
- **Status:** AP-29

**Befund:** Das Platzangebot ist je nach Ort rot oder lila.

| Status | Chip (Team, Meine Anmeldung) | Schild im Programm | Mail |
|---|---|---|---|
| Angebot | rot (`wl`), formular_lib.php:427 | lila, CSS 789 | lila, mail_html_lib.php:81 |
| Warteliste | rot gefüllt, CSS 398 | gestrichelt lila, CSS 790 | gestrichelt lila, mail_html_lib.php:78 |

Der Ton `wl` steht zusätzlich für alles „Schlechte“: Fehler im Betrieb (formular_lib.php:430), Mail nicht zustellbar (team_personen.php:214), nicht erschienen (team_teilnahme.php:140, 147), überbucht (team_workshops.php:59), nicht lesbar (team_daten.php:211), „Manuell/System“ (team.php:41). 15 Zeilen außerhalb von formular_lib nennen den Ton `wl`.

**Vorschlag:** Töne `ok, offen, warteliste, angebot, fehler, gesperrt, hinweis`. Eine Zuordnung Status → Ton, die Chip, Schild und Mail nutzen. Das macht AP-28d zur Entscheidung, 29a setzt sie um.

**Nutzen** hoch für Nutzende. **Aufwand** klein. **Risiko** gering, aber sichtbar.

### D-6 Mail-Stile an einer Stelle (VOR AP-29)
- **Status:** erledigt in 1.8.11 (30d)

**Befund:**
- Der Knopf ist zweimal gebaut, gleiche Werte: mail_html_lib.php:62–63 und rundmail_lib.php:314. Link-Stil ebenso: mail_html_lib.php:135, rundmail_lib.php:315.
- Die Schriftkette Arial steht 5× ausgeschrieben (mail_html_lib.php:63, 72, 120, 218, 248).
- 9 echte Schriftgrößen (11 bis 30 px), Rundungen 3, 6, 8 und 999 px als Literale.
- Der Editor zeigt nicht, was ankommt: dort dunkles Lila mit weißer Schrift und 6 px Rundung (CSS 1000), in der Mail helles Lila mit dunkler Schrift als Pille.

**Vorschlag:** In `gestaltung_lib.php` eine Konstante `MAIL` mit Rollen: `schrift`, `text`, `meta`, `knopf_flaeche`, `knopf_schrift`, `radius_knopf`, `kopf_flaeche` usw. Dazu eine Funktion `mail_stil('knopf')`, die beide Dateien nutzen. Die Farbe des Schreibfeld-Knopfs aus denselben Werten nehmen.

**Nutzen** hoch: 29d ändert eine Tabelle statt 30 Zeilen mit `farbe()`. **Aufwand** klein. **Risiko** gering, `bildvergleich.js` vergleicht Mails mit.

### D-7 PDF: Schriften und Farben nach Rolle (IN 29d)
- **Status:** AP-29

**Befund:** 41 `SetFont`-Aufrufe (zertifikat_lib 30, export_lib 11) nennen die Schrift beim Namen, dazu 24 verschiedene Kombinationen aus Schrift, Schnitt und Größe. `PDF_FARBEN` (export_lib.php:211) ist gut, aber zertifikat_lib greift in 9 Zeilen direkt zu Farbnamen. Schriften an zwei Orten: 8 woff2 für das Web, 5 ttf in `server/pdf/`, geladen nur in export_lib.php:280–284.

**Vorschlag:** `pdf_schrift($pdf, 'titel'|'zwischen'|'text'|'fett'|'mono', $groesse)`. Dann ändert ein Schriftwechsel nur die fünf `AddFont`-Zeilen und die Zuordnung. `PDF_FARBEN` um `grund`, `haken`, `band`, `fussnote` ergänzen. Das Layout des Zertifikats bleibt von Hand.

**Nutzen** mittel. **Aufwand** klein. **Risiko** gering. Nicht vorher, weil 29d diese Zeilen ohnehin anfasst.

### D-8 Ein Formularsystem und weniger Lücken in `feld()` (IN 29a/29b)
- **Status:** AP-29

**Befund:**
- Zwei Systeme nebeneinander: `.formular` (Feldgrund = Kastenfläche, Knopf über `.formular button`) und `.form` mit `.feld` (Feldgrund = Seitengrund). Dazu `.zg-form`, `.pg-formular`, `.einst-form`, `.filterzeile`.
- Sichtbar an den zwei Logins: `/einloggen` mit helleren Feldern und „Weiter“, `/deine-anmeldung` mit dunkleren Feldern und „Einloggen“.
- 30 Feldrahmen, 4 `<select>`, 4 `<textarea>`, 31 `<label>` und 13 Feldfehler stehen von Hand in Seiten, obwohl `feld()` 135× benutzt wird. Häufungen: team_mailings.php:196, 200, 214, 218, 226, 232 und team_programm.php:233, 257, 270, 276.
- Gründe: `feld()` kann keine gruppierten Optionen, keine gesperrten Optionen, keine Haken-Gruppe und kein Dateifeld mit Zusatz.
- Kein Rahmen-Helfer für Formulare: 56× `<form` mit 56× `csrf_feld()`, 39 versteckte Felder von Hand neben 22× `versteckt_html()`.

**Vorschlag:** (1) ein Stil für alle Felder. (2) `feld()` um `gruppen`, `gesperrt` und Typ `haken-gruppe` erweitern. (3) `feld_rahmen($label, $inhaltHtml, $opt)` für zusammengesetzte Felder. (4) `formular_auf($ziel, $aktion, $versteckt)` mit CSRF. Schritt 2 bis 4 sind rein ergänzend und dürfen früher kommen, wenn Zeit ist.

**Nutzen** hoch: Felder sind der häufigste Baustein. **Aufwand** mittel. **Risiko** mittel, weil jede Anmeldung daran hängt; deshalb nicht kurz vor dem Termin nachziehen.

### D-9 Fehlende Bausteine
- **Status:** Teil a erledigt in 1.8.11 (30d), Teil b in AP-29

**Teil a, VOR AP-29** (viele Stellen, sehr einfach):

| Baustein | Fundstellen |
|---|---|
| Überschrift im Kasten: `klein-titel` (12×) und `klein-zwischen` (22×), gleiche Größe, nur der Abstand oben anders (CSS 204, 206) | 34 Stellen; als Option `titel` von `kasten_auf()` |
| Programm-Kürzel, dieselbe Bedingung überall | teil_programm.php:42, 47, team_programm.php:182, 184, team_dozierende.php:74, 76, teil_workshopwahl.php:65 |
| Einzelner Balken, dreimal von Hand; `stat_balken()` zeichnet nur ganze Listen und kann denselben Helfer nutzen | team_statistik.php:48, team_programm.php:164, team_personen.php:197 (Muster: statistik_lib.php:93) |

**Teil b, IN AP-29** beim Anfassen der Seite:

| Baustein | Fundstellen |
|---|---|
| Schublade (Grund und Kopf) | team_personen.php:234, 238, 253; team_programm.php:224, 226; team_dozierende.php:105, 107 |
| Rückfrage beim Tausch, zweimal wortgleich | team_workshops.php:77, team_personen.php:259, deine_anmeldung.php:317 |
| Rückfrage als `details.bestaetigen` von Hand | team_konten.php:167, 176, 185, team_veranstaltungen.php:138 |
| Meldung von Hand statt `meldung_html()`, die beiden letzten ohne `role` | html_lib.php:315, 318, team_mailings.php:221, team_daten.php:156 |
| Gerätewahl, zwei Bauarten | `.geraet-wahl` in team_startseite, `.zweit` umschalten in mailings.js:83 |
| Foto oder Platzhalter | team_dozierende.php:71 (2×), 118, programm_lib.php:939 |
| Dialog im Editor statt `ws.dialog` | editor.js:61–119, `.rm-dialog` CSS 664 |

**Nutzen** mittel. **Aufwand** a klein, b mittel. **Risiko** gering.

### D-10 Tests, die Wildwuchs nach AP-29 verhindern (VOR AP-29)
- **Status:** erledigt in 1.8.11 (30d)

**Was `tools/tests/konventionen.php` heute entgeht:**
- Farben nur in PHP geprüft, nicht im CSS außerhalb `:root` und nicht in JS (heute 0 Funde, aber ungesichert).
- Palette außerhalb `:root` (169), feste Größen, z-index, Umbruchpunkte und `!important` ungeprüft.
- „Jede neue Klasse mit Eintrag im Komponentenblatt“ steht in CLAUDE.md, wird aber nicht geprüft: **229 von 438 Klassen fehlen dort.**
- `konv_bausteine()` (Zeile 270) kennt 5 Bausteine, nur in PHP. Meldung, Feldfehler, Auswahl und `<button>` ohne Klasse (install.php:92) fallen durch.
- Klassen, die nur das Komponentenblatt benutzt, gelten als verwendet (`.etikett-mono`, `.st.neu`). Tote Tokens (`--fuss`) fallen nicht auf.

**Vorschlag: Höchstzahlen, die nur sinken dürfen.** Der Test kennt je Regel den heutigen Stand und schlägt fehl, wenn er steigt.

| Prüfung | Start | Ziel nach 29e |
|---|---|---|
| Farbliterale außerhalb `:root`, auch JS | 0 | 0 |
| Palette außerhalb `:root` | 169 | nur begründete Ausnahmen |
| Schriftgrößen ohne Token | 140 | 0 außer Titelstufen |
| Rundung, Schatten, z-index ohne Token | 9, 27, 12 | 0 |
| Klassen ohne Eintrag im Komponentenblatt | 229 | 0 mit Ausnahmeliste |
| `<button>`, `<select>`, Meldung von Hand | 25, 4, 5 | sinkend, mit Begründung |
| Umbruchpunkte außer 760 und 1000 | 0 | 0 |
| Tokens ohne Verwendung | 1 | 0 |
| Kontrast der Token-Paare (Schrift auf Fläche), gerechnet | – | alle AA |

Der Kontrasttest ist die nützlichste Ergänzung: Er prüft jede neue Farbe sofort, ohne Browser.

**Nutzen** hoch. **Aufwand** klein. **Risiko** keins.

### D-11 Komponentenblatt als Abnahme für 29a (IN 29a)
- **Status:** AP-29

**Befund:** Es nutzt die echten Helfer, ist also eine gute Grundlage. Es fehlen unter anderem Dialog in offenem Zustand, Popup, Programmraster, Personenmenü, Veranstaltungs-Wechsler, Rechte-Feld offen, Editor, Unterschrift, `eckdaten`, `danke`. Es fehlen auch Zustände: per `disabled` gesperrt, Fokus, lädt, leere Tabelle. Überholt: `st neu` (Zeile 81), im Betrieb nie gesetzt (team_programm.php:112).

**Vorschlag:** Vor dem Umfärben je Baustein ergänzen, den 29a anfasst, samt Zustandsreihe. Seiten-eigene Klassen (Programmraster, Status-Protokoll) mit einem Satz auf eine Ausnahmeliste statt eines Musters.

**Nutzen** hoch: Admin sieht das neue Design auf einer Seite. **Aufwand** mittel. **Risiko** keins.

### D-12 Gleiche Aktion, gleiches Aussehen und Wort (IN 29c)
- **Status:** „Entfernen“ mit Rückfrage behoben in 1.8.10 (30c), Rest in AP-29

| Befund | Fundstellen |
|---|---|
| **Löschen in vier Formen:** roter Ring, roter Ring klein, lila Ring klein, Textlink | team_dozierende.php:127, team_programm.php:309 · konto.php:327, team_personen.php:340 · team_daten.php:218, team_newsletter.php:75 · team_konten.php:207, team_mailings.php:245, team_veranstaltungen.php:98, 147 |
| **Fester Platz entfernen:** einmal mit Rückfrage und „ohne Mail“, einmal sofort | team_workshops.php:93, team_personen.php:305 |
| **Roter Dialog für Harmloses** (Vorgabe ist rot) | team_teilnahme.php:104, team_veranstaltungen.php:90 |
| **„…“ vor Dialogen** (K-f): 4 von 31 Auslösern; 3 weitere über Menüpunkte mit „…“ | ohne z. B. team_daten.php:127, 129, 216, konto.php:288, 290, team_personen.php:322, 335 |
| **Filterknopf:** Suchen, Zeigen, Anzeigen, Filtern | team_personen.php:175, team_teilnahme.php:127, team_statistik.php:18 |
| **Speichern als Nebenknopf** | team_daten.php:190 |
| **„Bescheinigung (PDF)“ und „Zertifikat herunterladen (PDF)“** für dasselbe Dokument | konto.php:206, 221, deine_anmeldung.php:387 |
| **„Notfall-Codes“ und „Wiederherstellungscodes“** | konto.php:273; konto_zweitfaktor.php:66, team.php:23, notzugang.php:48 |
| **„Zweiter Schritt“ und „Zweiter Faktor“** | „Schritt“: team_konten.php:195, konto.php:268; „Faktor“: team_konten.php:65, 143, konto_zweitfaktor.php:32 |

**Der wichtigste Punkt ist das Entfernen ohne Rückfrage in team_personen.php:305.** Das ist Verhalten, nicht Gestaltung, und sollte nicht auf AP-29 warten.

**Vorschlag:** Regel im Komponentenblatt: Löschen ist immer `gefahr`, in Listen klein; Dialog-Art muss angegeben werden statt Vorgabe rot. Wörter in K-f ergänzen.

**Nutzen** mittel. **Aufwand** klein. **Risiko** gering; Wortwahl entscheidet der Admin.

### D-13 Zustände und aria (IN AP-29, aria-Lücken jederzeit)
- **Status:** AP-29

- **Gesperrt:** Nur `.knopf.gesperrt` hat einen Stil (CSS 231). Skripte sperren aber per `disabled` (pow.js:45, zweitfaktor.js:37, passkey.js:123, 150, 169, 196). Der Knopf sieht dabei unverändert aus, während im Hintergrund gerechnet oder gesendet wird. Vier Deckkraft-Werte für „gesperrt“ (.45, .5, .7, .75).
- **Lädt:** Es gibt keinen Zustand. Betroffen vor allem die Prüfung vor dem Absenden der Anmeldung (pow.js).
- **aria:** `feld()` verbindet bei `radio` und `radio-reihe` Hilfe und Fehler nicht mit dem Feld; `pflicht` wirkt dort und beim Haken nicht. Fehler ohne `role` in rechte.js:24 und startseite.js:144.

**Vorschlag:** `.knopf:disabled` wie `.gesperrt`, `.knopf[aria-busy=true]` mit Anzeige, beides in basis.js über einen Helfer `ws.warten(knopf, an)`.

**Nutzen** mittel. **Aufwand** klein. **Risiko** gering.

### D-14 Barrierefreiheit, die das neue Design überlebt (IN AP-29)
- **Status:** AP-29

- **Textkontrast heute:** AA eingehalten, im Komponentenblatt 0 von 372 Stellen darunter. Knapp nur Lila (4,32) und Rot (3,65) auf `--flaeche2`; diese Paare meiden.
- **Ränder:** `--linie` hat auf der Fläche 1,16, auf dem Grund 1,35. Auswahlkarten (`.wahl label`, CSS 269; `.tag-wahl`, 243) sind nur daran erkennbar; empfohlen sind 3,0. Textfelder sind gut (6,5 bis 7,6).
- **Zielgröße:** R-06 verlangt 44 px. Darunter liegen kleine Knöpfe, `.mini` und `.tag-wahl` (36), Filterzeile und Popup-Schließen (40), Termin-Raster (38), Editor-Leiste (34), Textlinks als Knopf (rund 30). Entweder R-06 für den Team-Bereich auf 36 px festlegen oder die Fläche unsichtbar vergrößern. Die Frage gehört in 28d.
- **Tastatur:** `role="menu"` ohne Pfeiltasten (team_konten.php:155–163, Personenmenü). Einfachste Lösung: die Rolle weglassen, dann sind es normale Knöpfe in einem Aufklapper.
- **Nur im Titel-Attribut erklärt:** „✓“ in der Programmpflege (team_programm.php:169). Auf dem Handy nicht lesbar.

**Nutzen** mittel. **Aufwand** klein. **Risiko** gering.

### D-15 Marke: Name der App, Symbole, Bilder (IN 29d)
- **Status:** AP-29

- „Wintersymposium“ als Rückfallname steht fest in 12 Codezeilen aus 7 Dateien: export_lib.php:157, 285–287, passkey_lib.php:485, mail_lib.php:56, html_lib.php:396, 398, link.php:42, 50, teilnahme_lib.php:18, veranstaltung_lib.php:98. Besser eine Konstante `APP_NAME`; der Test sucht heute nur „Allgäu Akut“.
- Pfade zu Favicon und App-Symbol fest in html_lib.php:88 f., nicht in `gestaltung_lib`.
- Für 29d von Hand neu: favicon.ico, favicon.svg, apple-touch-icon.png, icon-512.png, 4 Dateien in `assets/logo/`, 2 PNG und 5 ttf in `server/pdf/`, 8 woff2. Ein Skript, das Vorschaubild und Symbole aus einer Quelle erzeugt, habe ich im Repo nicht gefunden. Diese Liste ins Konzept unter 29d übernehmen.

**Nutzen** mittel. **Aufwand** klein. **Risiko** gering.

### D-16 Toter Akzent „Rot“ (VOR oder als Erstes in 29a)
- **Status:** AP-29

`seite_kopf()` kennt `akzent => 'rot'` (html_lib.php:31, 49, 95), aber **keine Seite setzt es**. Damit sind CSS 113, 481, 482 tot, und jede Seite lädt trotzdem das zweite Logo (html_lib.php:103, gestaltung_lib.php:24, 5 KB). E-23 nennt „einzelne Seiten in Signalrot“; umgesetzt ist das nur im Popup (CSS 639). Vorher kurz fragen, ob das neue Design einen zweiten Akzent bekommt. Wenn nein, entfernen.

### D-17 CSS-Reste (IN 29e)
- **Status:** AP-29

- **Unbenutzt:** `--fuss`, `.etikett-mono` (383, nur Komponentenblatt), `.st.neu` (395), Schnitt Tajawal-Light (43, keine Regel mit 300). Antonio-Regular dient nur `.pp.pause h3` (732).
- **Fehlende Schnitte:** `font-weight` 500 (415) und 600 (536, 546, 990) ohne passende Datei, der Browser weicht aus.
- **Direkt überschrieben:** 731/732, 768/784, 872/873, 954/955, 1013/1016. Kartenmodus doppelt: 442–449 und 463–469.
- **Fast gleich:** 7 Raster (139, 142, 146, 155, 163, 1045, 1078), drei Namen für Gefahr (`.gefahr-kasten` 379, `.gefahrzone` 348, `.gefahrenzone` 938).
- **Veraltet:** Kopfkommentar Zeile 6 nennt das alte Branding-Repo.
- **Außerhalb des CSS:** `zertifikat_umbruch()` (zertifikat_lib.php:428) wird nie aufgerufen. `install.php:92` hat einen Knopf ohne Klasse und hängt an `.formular button`; bei D-8 mit umstellen.

Die Datei ist mit 93,5 KB (20,3 KB komprimiert) und 1.109 Zeilen in Ordnung. Aufteilen lohnt nicht.

### D-18 Form der Helfer (lassen)
- **Status:** bleibt so

Uneinheitlich, aber harmlos: `knopf($text, $art)` gegen `chip($ton, $text)`; Roh-HTML heißt je nach Helfer `html`, `text_html`, `knopf_html`, `frage_html`, `inhalt_html`; `knopfklasse` und `ja_klasse` sind Arten, keine Klassen; `bestaetigung_html()` hat 14 Optionen; `kasten_zu('section')` muss zum Öffnen passen. Ein Umbau träfe über 300 Aufrufe ohne sichtbaren Gewinn. Nur neue Helfer nach einer Regel: `$art` ist die zweite Angabe, Roh-HTML endet auf `_html`.

---

## Gut so

- 0 Farbliterale im CSS außerhalb von `:root` und keine in JavaScript.
- Knopf, Kasten, Tabelle, Chip und Kachel kommen fast vollständig aus Helfern (knopf 84, kasten_auf 77, chip 65, knopf_link 59, aktion_knopf 41, bestaetigung_html 31).
- Nur zwei Umbruchpunkte, 3 `!important`, keine `style`-Angaben in Seiten.
- Rollen-Tokens für Grund, Fläche, Schrift, Linie und Akzent tragen, wie die Probe zeigt.
- Marke, Logos und Farben für Mail und PDF an einer Stelle, mit Test gegen Abweichungen vom CSS.
- Ein gemeinsamer Mail-Rahmen und `PDF_FARBEN` nach Rollen.
- `bildvergleich.js` macht Umbauten ohne sichtbare Änderung prüfbar, auch für Mails und PDF.
- Aufklapper funktionieren ohne JavaScript, `prefers-reduced-motion` wird beachtet, `feld()` verknüpft Hilfe und Fehler bei Textfeldern richtig.

## Nicht vereinheitlichen

- **Programmraster und Tagesplan** (`.gantt`, `.gz`, `.gl`, `.gb`, `.ws-mobil`, `.pg-*`, `table.pg-termine`): eigene Aufgabe, E-95 (3). Nur ihre Farben über Rollen (D-1).
- **Kästen mit eigenem Aussehen** (V-34, V-36): als eigene Klassen lassen.
- **Zertifikat-Layout**, Unterschriftenliste, Barcode, Zettel: gestaltete Einzelstücke.
- **Tabellengerüst und Arial in Mails:** nötig für Outlook und Gmail. Nur die Werte zentral (D-6).
- **QR-Code, Schreibfeld, Mail-Vorschau:** bleiben immer hell.
- **Titelstufen der Startseite** (`clamp`, CSS 707–710): hängen an der Wortlänge, gehören nicht in die Größenreihe.
- **Farbwerte aus einer gemeinsamen Datei erzeugen:** Die 8 doppelten Werte sind durch den Test gesichert, ein Bauschritt lohnt nicht.

## Messwerte

| Größe | Wert |
|---|---|
| CSS | 93.545 Byte, gzip 20.309, 1.109 Zeilen, 864 Regeln, 994 Selektoren, 2.656 Deklarationen |
| Klassen | 438, davon 229 nicht im Komponentenblatt |
| Medienabfragen | 44: min 760 ×16, min 1000 ×11, max 759 ×10, max 999 ×3, reduced-motion ×4 |
| px-Angaben außerhalb `:root` | 957 |
| Token-Nutzung für Farben | Rollen 374, Palette 169 |
| Häufigste Abstände | 12 px 86×, 10 px 83×, 8 px 68×, 6 px 66×, 14 px 54×, 4 px 47×, 16 px 39×, 18 px 33× |
| Linienstärken | 1 px 85×, 2 px 22×, 3 px 9×, 4 px 5× |
| Markup von Hand (ohne Komponentenblatt) | button 25, form 56, Feldrahmen 30, label 31, Feldfehler 13, Meldung 5, select 4, textarea 4 |
| Kontrast dunkel auf Grund / Fläche / Fläche 2 | Schrift 14,98 / 12,87 / 9,91; Nebentext 7,59 / 6,52 / 5,02; Lila 6,53 / 5,61 / 4,32; Rot 5,52 / 4,74 / 3,65; Grün 8,22 / 7,06 / 5,43 |
| Dieselben Farben als Schrift auf Weiß | Lila 2,58; Rot 3,05; Grün 2,05; Lila-200 1,56; Lila-600 6,09; Rot-700 6,54 |
| Mail und PDF auf Papier | 4,89 bis 9,69 und 5,33 bis 6,34, alle AA |
| Probe hell | 372 Textstellen, 9 unter AA; dunkel 0 |

**Nicht geprüft:** echte Geräte, echte Mailprogramme, Vorleseprogramme. Kontraste auf den laufenden Seiten wurden nur gerechnet und auf Bildschirmfotos angesehen (Chromium, breiter Desktop), nicht Element für Element gemessen.
