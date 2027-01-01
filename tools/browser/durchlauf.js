/*
 * Browser-Durchlauf (Regel R-12): alle Seiten und Abläufe in Chromium,
 * Firefox und WebKit (Safari-Engine), je auf Handy-, Tablet-, schmaler und
 * breiter Desktopbreite. Prüft je Seite und Breite:
 *   - Antwort ohne Fehlerstatus
 *   - kein seitliches Scrollen (scrollWidth ≤ Fensterbreite)
 *   - keine Konsolen- und Skriptfehler
 *   - jedes Element liegt innerhalb der Fensterbreite
 *   - Code-Felder (autocomplete=one-time-code) tragen ein Stichwort wie
 *     totp in id oder Name, damit Bitwarden sie auch in Firefox erkennt
 *   - Bedienelemente auf jeder Seite: jedes Auswahlfeld mit jeder Option,
 *     jedes Aufklapp-Element (details) auf und zu, jedes Popup (dialog)
 *     über seinen Auslöser auf und mit Escape wieder zu
 *   - Klickwege: Menü auf dem Handy, Team-Reiter, Login mit zweitem Faktor,
 *     Konto anlegen über das Formular, Einrichtungslink, Ausloggen
 * Bildschirmfotos landen im Ausgabeordner, dazu bericht.txt.
 *
 * Einrichtung einmal je Sandbox: bash tools/browser/einrichten.sh
 * Lauf (Testdatenbank wird geleert, wie bei lauf.php):
 *   WS_TEST_DB_HOST=… WS_TEST_DB_NAME=… WS_TEST_DB_USER=… WS_TEST_DB_PASS=… \
 *   node tools/browser/durchlauf.js [Ausgabeordner]
 *
 * Stufen (R-12, Admin 2026-10-31; docs/betrieb.md Abschnitt 6):
 *   Stufe 3 (voll): ohne weitere Angaben – 3 Engines × 4 Breiten.
 *   Stufe 2 (gezielt): WS_STUFE=2 WS_SEITEN=team-konten,statistik – nur Chromium,
 *     Handy und breiter Desktop; volle Prüfung und Fotos nur für Seiten, deren
 *     Name mit einem der Einträge beginnt (Namen wie in bericht.txt). Die Abläufe
 *     dazwischen laufen trotzdem, weil spätere Seiten auf ihnen aufbauen.
 *   Einzeln überschreibbar: WS_ENGINES=webkit, WS_BREITEN=handy,tablet.
 *
 * Abbruch und Teilwiederholung (E-73):
 *   Bricht eine Engine ab (z. B. Zeitüberschreitung), zählt das als Fehler
 *   „abgebrochen“ mit Seite und Zeile; die übrigen Engines laufen weiter.
 *   Im Ausgabeordner steht ergebnis.json: je Engine grün, rot oder
 *   abgebrochen, mit Zahlen, Engine-Version und Code-Stand (Commit).
 *   WS_WIEDERHOLEN=<alter Ausgabeordner> fährt nur die Engines neu, die dort
 *   rot oder abgebrochen waren (gleiche Breiten und Seiten, frische
 *   Testdatenbank), übernimmt die grünen samt Fotos und schreibt einen
 *   gemeinsamen Bericht. Hat sich der Code seitdem geändert, nennt der
 *   Bericht die geänderten Dateien. Feiner als je Engine geht es nicht: die
 *   Abläufe innerhalb einer Engine bauen aufeinander auf.
 *   Zum Prüfen: WS_TEST_ABBRUCH=firefox bricht Firefox nach der ersten Seite ab.
 *
 * Schneller mit einer Datenbank je Engine (E-100):
 *   WS_TEST_DB_NAMES=ws_test1,ws_test2,ws_test3 node tools/browser/durchlauf.js
 *   startet je Engine einen eigenen Prozess: Chromium und Firefox gleichzeitig,
 *   WebKit danach allein – neben anderen Browsern bricht es mit internen
 *   Fehlern ab. Bericht, Fotos und ergebnis.json wie beim Lauf nacheinander,
 *   dazu <engine>.log. Ohne WS_TEST_DB_NAMES laufen alle in WS_TEST_DB_NAME.
 */
'use strict';
// Eigener Ordner mit allen drei Engines (tools/browser/einrichten.sh); die
// Sandbox gibt sonst /opt/pw-browsers vor, dort liegt nur Chromium.
if (require('fs').existsSync('/opt/ws-browsers')) {
  process.env.PLAYWRIGHT_BROWSERS_PATH = '/opt/ws-browsers';
}
const pw = require('playwright');
// Editor der Mailings (assets/editor.js, ein Editor überall)
const RM_FELD = '.feld:has(#rm-html)';
const RM_LEISTE = RM_FELD + ' .werkzeug';
const fs = require('fs');
const os = require('os');
const path = require('path');
const { spawn, execFileSync } = require('child_process');

const WURZEL = path.resolve(__dirname, '..', '..');
const AUS = path.resolve(process.argv[2] || path.join(os.tmpdir(), 'ws-browser-' + Date.now()));
// Teilwiederholung (E-73): Ergebnis des alten Laufs; Engines, Breiten und Seiten kommen von dort
const ALT_ORDNER = process.env.WS_WIEDERHOLEN ? path.resolve(process.env.WS_WIEDERHOLEN) : '';
const ALT = ALT_ORDNER ? JSON.parse(fs.readFileSync(path.join(ALT_ORDNER, 'ergebnis.json'), 'utf8')) : null;
if (ALT && (process.env.WS_ENGINES || process.env.WS_BREITEN || process.env.WS_SEITEN || process.env.WS_STUFE)) {
  console.log('WS_WIEDERHOLEN: WS_ENGINES, WS_BREITEN, WS_SEITEN und WS_STUFE werden ignoriert (Werte aus dem alten Lauf).');
}
// Feste Reihenfolge: danach richten sich die Testdaten je Engine (vorbereiten.php legt drei Sätze an)
const ALLE_ENGINES = ['chromium', 'firefox', 'webkit'];
// WS_ENGINES=webkit (kommagetrennt) prüft nur diese Engines, z. B. zur Fehlersuche
const STUFE2 = ALT ? ALT.stufe === 2 : process.env.WS_STUFE === '2';
const ENGINES_GESAMT = ALT ? ALT.engines_gesamt : (process.env.WS_ENGINES || (STUFE2 ? 'chromium' : 'chromium,firefox,webkit')).split(',');
const ENGINES = ALT ? ENGINES_GESAMT.filter(e => !ALT.engines[e] || ALT.engines[e].status !== 'gruen') : ENGINES_GESAMT;
const satz = engine => ALLE_ENGINES.indexOf(engine);
const ALLE_BREITEN = [
  ['handy', 390, 844],
  ['tablet', 768, 1024],
  ['desktop-schmal', 1024, 768],
  ['desktop-breit', 1440, 900],
];
const BREITEN_WAHL = ALT ? ALT.breiten : (process.env.WS_BREITEN || (STUFE2 ? 'handy,desktop-breit' : '')).split(',').filter(Boolean);
const BREITEN = BREITEN_WAHL.length ? ALLE_BREITEN.filter(b => BREITEN_WAHL.includes(b[0])) : ALLE_BREITEN;
// Stufe 2: nur diese Seiten voll prüfen und fotografieren (Präfixe der Seitennamen)
const SEITEN = ALT ? ALT.seiten : (process.env.WS_SEITEN || '').split(',').map(x => x.trim()).filter(Boolean);
// Mail an eine Adresse abwarten und den Treffer des Musters zurückgeben (leer = keine)
const mailSuchen = async (p, vor, an, muster) => {
  for (let i = 0; i < 40; i++) {
    for (const f of (fs.existsSync(vor.mails) ? fs.readdirSync(vor.mails) : [])) {
      const t = fs.readFileSync(path.join(vor.mails, f), 'utf8').replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_, x) => String.fromCharCode(parseInt(x, 16)));
      const m = t.includes(`To: <${an}>`) ? t.match(muster) : null;
      if (m) return m[0];
    }
    await p.waitForTimeout(150);
  }
  return '';
};
// Eine Datenbank je Engine: eigene Prozesse, siehe oben
const DBS = (process.env.WS_TEST_DB_NAMES || '').split(',').map(x => x.trim()).filter(Boolean);
const GETEILT = DBS.length >= ENGINES.length && ENGINES.length > 1;
if (DBS.length && !GETEILT && ENGINES.length > 1) {
  console.log(`WS_TEST_DB_NAMES nennt ${DBS.length} Datenbanken für ${ENGINES.length} Engines: Lauf nacheinander in WS_TEST_DB_NAME.`);
}
const seiteGewaehlt = name => SEITEN.length === 0 || SEITEN.some(x => name.startsWith(x));

fs.mkdirSync(AUS, { recursive: true });
const ergebnisse = [];
let zuletzt = '';
function notiere(engine, breite, seite, was, ok, info = '') {
  ergebnisse.push({ engine, breite, seite, was, ok, info });
  zuletzt = `${breite} ${seite}`;
  if (!ok) console.log(`  FEHLER ${engine} ${breite} ${seite}: ${was} ${info}`);
}

/** Code-Stand für ergebnis.json: Commit und Prüfsumme der nicht eingecheckten Änderungen. */
function codeStand() {
  const git = args => { try { return execFileSync('git', args, { cwd: WURZEL, encoding: 'utf8' }).trim(); } catch (e) { return ''; } };
  const diff = git(['diff', 'HEAD']);
  return { commit: git(['rev-parse', 'HEAD']), aenderungen: diff ? require('crypto').createHash('sha1').update(diff).digest('hex').slice(0, 12) : '' };
}

/** Dateien, die sich seit einem Code-Stand geändert haben (Teilwiederholung). */
function geaendertSeit(stand) {
  try {
    return execFileSync('git', ['diff', '--name-only', stand.commit], { cwd: WURZEL, encoding: 'utf8' }).trim().split('\n').filter(Boolean);
  } catch (e) {
    return ['(Commit ' + stand.commit.slice(0, 8) + ' nicht gefunden)'];
  }
}

/** TOTP-Code zum Geheimnis aus der otpauth-Adresse – über tools/tests/totp_code.php (dieselbe Rechnung wie die App, V-51). */
/** Seitenliste aus ROUTEN (tools/tests/seiten.php, V-52) und besuchte Pfade für die Abdeckung. */
const SEITENLISTE = JSON.parse(execFileSync('php', [path.join(WURZEL, 'tools/tests/seiten.php')], { encoding: 'utf8' }));
const besucht = new Set();

/** Mit Adresse und Passwort einloggen (erster Schritt; den zweiten Faktor macht der Aufrufer). */
async function einloggenAls(p, basis, wer) {
  await p.goto(basis + '/einloggen');
  await p.fill('#email', wer.email); await p.fill('#passwort', wer.passwort);
  await p.click('form:has(input[value=passwort]) button');
}

function totpCode(uri) {
  const geheim = new URL(uri.replace('otpauth://', 'http://')).searchParams.get('secret');
  return execFileSync('php', [path.join(WURZEL, 'tools/tests/totp_code.php'), geheim], { encoding: 'utf8' }).trim();
}

function php(args, config) {
  return execFileSync('php', args, { env: { ...process.env, WS_CONFIG: config }, encoding: 'utf8' });
}

/**
 * Wanda (AP-14) wieder auf die Warteliste ihres freien Termins setzen: Vor der
 * Nachrück-Grenze bietet ein früherer Schritt, der dort einen Platz freigibt,
 * ihr den Termin an. So entsteht der Stand nach der Grenze (Review B-3).
 */
function wandaWartet(vor) {
  php(['-r', `require '${path.join(WURZEL, 'server/bootstrap.php')}'; db_ausfuehren("UPDATE platz SET status = 'warte', angebot_bis = NULL WHERE anmeldung_id = ? AND termin_id = ?", [${vor.wanda_id}, ${vor.wanda_termin}]);`], vor.config);
}

/** Sichtbare Elemente, die rechts aus dem Fenster ragen. Läuft im Browser. */
function ueberstand() {
  return [...document.querySelectorAll('body *')].filter(e => {
    // Ausnahme nur für ausdrücklich scrollbare Bereiche (.scroll-erlaubt); Tabellen zählen mit.
    if (e.closest('.scroll-erlaubt')) return false;
    if (e.checkVisibility && !e.checkVisibility({ visibilityProperty: true })) return false;
    const r = e.getBoundingClientRect();
    return r.width > 0 && r.right > window.innerWidth + 1;
  }).slice(0, 3).map(e => e.tagName.toLowerCase() + (e.className ? '.' + String(e.className).split(' ')[0] : ''));
}

/** Felder nebeneinander (.paar, .felder), die nicht auf einer Höhe stehen oder von ihrer Beschriftung abrücken (E-117). Läuft im Browser. */
function schiefeFelder() {
  const schief = [];
  document.querySelectorAll('.paar, .felder').forEach(g => {
    const felder = [...g.children].filter(f => f.querySelector(':scope > .feld-innen') && f.getBoundingClientRect().height > 0)
      .map(f => ({ label: f.querySelector('label'), r: f.getBoundingClientRect(), innen: f.querySelector(':scope > .feld-innen').getBoundingClientRect() }));
    felder.forEach((a, i) => {
      if (Math.abs(a.innen.top - a.label.getBoundingClientRect().bottom - 6) > 1) schief.push('Abstand „' + a.label.textContent + '“');
      felder.slice(i + 1).forEach(b => {
        const nebeneinander = a.r.top < b.r.bottom - 1 && b.r.top < a.r.bottom - 1;
        if (nebeneinander && Math.abs(a.innen.top - b.innen.top) > 1) schief.push('„' + a.label.textContent + '“ / „' + b.label.textContent + '“');
      });
    });
  });
  return schief.slice(0, 3);
}

/**
 * Bedienelemente der Seite durchgehen: Auswahlfelder, Aufklapp-Elemente,
 * Popups. Lässt die Seite danach im Ausgangszustand (Werte zurückgesetzt).
 */
/** Jedes sichtbare Auswahlfeld im Bereich: jede Option wählen, Wert muss übernommen werden. */
async function pruefeAuswahl(bereich, engine, breite, name) {
  const selects = bereich.locator('select');
  for (let i = 0; i < await selects.count(); i++) {
    const sel = selects.nth(i);
    if (!await sel.isVisible()) continue; // in zugeklappten Bereichen: geprüft beim Aufklappen
    if (await sel.isDisabled()) continue; // gesperrt (Einstellungen): geprüft im entsperrten Zustand
    // schickt beim Umstellen sofort ab (Personen „Gruppieren“, AP-24): eigens im Ablauf geprüft; unter der Schublade verdeckt
    if (await sel.evaluate(e => e.hasAttribute('data-auto-senden') || (document.querySelector('.schublade') !== null && !e.closest('.schublade')))) continue;
    const id = (await sel.getAttribute('id')) || ('select-' + i);
    const werte = await sel.locator('option').evaluateAll(os => os.map(o => o.value));
    const vorher = await sel.inputValue();
    let ok = werte.length > 0;
    for (const w of werte) {
      await sel.selectOption(w);
      if (await sel.inputValue() !== w) ok = false;
    }
    await sel.selectOption(vorher);
    notiere(engine, breite, name, `Auswahlfeld ${id}: ${werte.length} Optionen wählbar`, ok);
  }
}

async function pruefeBedienung(p, engine, breite, name) {
  await pruefeAuswahl(p.locator('body'), engine, breite, name);
  // Aufklapp-Elemente (Menü, Infos, Rolle ändern): auf und zu
  const details = p.locator('details');
  for (let i = 0; i < await details.count(); i++) {
    const d = details.nth(i);
    const sum = d.locator(':scope > summary');
    if (!await sum.isVisible()) continue;
    // Unter einer offenen Schublade (Personen, AP-24) ist die Liste verdeckt und nicht bedienbar
    if (await d.evaluate(e => document.querySelector('.schublade') !== null && !e.closest('.schublade'))) continue;
    // Aufklapper in einem geschlossenen Aufklapper (Zweige im Handy-Menü des Team-Bereichs, E-85): WebKit meldet sie
    // nach dem Zuklappen weiter als sichtbar; sie werden mit ihrem Menü eigens geprüft
    if (await d.evaluate(e => { const a = e.parentElement.closest('details'); return a !== null && !a.open; })) continue;
    const label = ((await sum.textContent()) || '').trim().slice(0, 30);
    // Schon offen (z. B. für das Bildschirmfoto aufgeklappt): erst schließen, am Ende wieder öffnen
    const warOffen = await d.evaluate(e => e.open);
    if (warOffen) await sum.click();
    await sum.click();
    const offen = await d.evaluate(e => e.open);
    const inhaltSichtbar = await d.evaluate(e => [...e.children].some(c => c.tagName !== 'SUMMARY' && c.getBoundingClientRect().height > 0));
    const rausOffen = await p.evaluate(ueberstand);
    notiere(engine, breite, name, `Aufgeklappt „${label}“ innerhalb der Fensterbreite`, rausOffen.length === 0, rausOffen.join(', '));
    await pruefeAuswahl(d, engine, breite, name);
    await sum.click();
    const zu = await d.evaluate(e => !e.open);
    notiere(engine, breite, name, `Aufklappen „${label}“`, offen && inhaltSichtbar && zu);
    if (warOffen) await sum.click();
  }
  // Popups: Auslöser mit aria-haspopup="dialog" oder data-dialog öffnen dialog[open]
  const ausloeser = p.locator('[aria-haspopup="dialog"], [data-dialog]');
  for (let i = 0; i < await ausloeser.count(); i++) {
    const a = ausloeser.nth(i);
    if (!await a.isVisible()) continue;
    if (await a.evaluate(e => document.querySelector('.schublade') !== null && !e.closest('.schublade'))) continue;
    const label = ((await a.textContent()) || '').trim().slice(0, 30);
    await a.click();
    const auf = await p.locator('dialog[open]').count() === 1 && await p.isVisible('dialog[open]');
    const imFenster = auf ? await p.evaluate(() => { const r = document.querySelector('dialog[open]').getBoundingClientRect(); return r.left >= 0 && r.right <= window.innerWidth + 1; }) : false;
    if (auf) {
      const schief = await p.evaluate(schiefeFelder);
      notiere(engine, breite, name, `Popup „${label}“: Felder nebeneinander auf einer Höhe`, schief.length === 0, schief.join(', '));
      await pruefeAuswahl(p.locator('dialog[open]'), engine, breite, name);
    }
    await p.keyboard.press('Escape');
    await p.waitForTimeout(100);
    const zu = await p.locator('dialog[open]').count() === 0;
    notiere(engine, breite, name, `Popup „${label}“: öffnet im Fenster, Escape schließt`, auf && imFenster && zu);
  }
}

/** Ausloggen über das Personen-Menü oben rechts (Desktop). */
async function ausloggen(p) {
  await p.click('.nav-gross .person-menue summary');
  await Promise.all([p.waitForNavigation(), p.click('.nav-gross .person-ab')]);
}

/**
 * Wartet, bis im iframe ein Element mit dem Text steht (Vorschauen, AP-25, E-90). Beim Neuladen tauscht Firefox
 * das Dokument im iframe aus; eine Abfrage in diesem Moment bricht ab – dann einfach weiter abfragen.
 */
async function imRahmen(p, rahmen, auswahl, text, ms = 30000) {
  for (const bis = Date.now() + ms; Date.now() < bis;) {
    // count() kennt kein Zeitlimit: Trifft die Abfrage genau auf den Austausch, käme in Firefox nie eine Antwort
    const n = await Promise.race([p.frameLocator(rahmen).locator(auswahl).filter({ hasText: text }).count().catch(() => 0), p.waitForTimeout(3000).then(() => 0)]);
    if (n > 0) return true;
    await p.waitForTimeout(300);
  }
  return false;
}

/** Am Griff ziehen und über dem Ziel loslassen (Anteil = Höhe in der Zielzeile); waehrend() prüft die Anzeige vor dem Loslassen. */
async function ziehen(p, griff, ziel, anteil, waehrend) {
  const g = await griff.boundingBox();
  const z = await ziel.boundingBox();
  await p.mouse.move(g.x + g.width / 2, g.y + g.height / 2);
  await p.mouse.down();
  await p.mouse.move(z.x + 40, z.y + z.height * anteil, { steps: 8 });
  if (waehrend) await waehrend();
  await p.mouse.up();
}

/** Seite prüfen: Status, seitliches Scrollen, Fehler; Bildschirmfoto. */
/** bedienung = false: ein Popup ist offen, dahinter ist nichts bedienbar; dann nur die Auswahlfelder im Popup. */
async function pruefeSeite(p, fehler, engine, breite, name, url, bedienung = true) {
  fehler.length = 0;
  zuletzt = `${breite} ${name}`;
  if (!seiteGewaehlt(name)) {
    // Stufe 2: nicht gewählte Seite nur aufrufen (der Ablauf braucht sie), nicht prüfen
    if (url) await p.goto(url, { waitUntil: 'load' });
    return;
  }
  const antwort = url ? await p.goto(url, { waitUntil: 'load' }) : null;
  besucht.add(new URL(p.url()).pathname);
  await p.waitForTimeout(150);
  if (antwort) notiere(engine, breite, name, 'Status', antwort.status() < 400, String(antwort.status()));
  const m = await p.evaluate(() => ({ sw: document.documentElement.scrollWidth, iw: window.innerWidth,
    // Zur Fehlersuche: was rechts übersteht, auch unsichtbare Elemente
    raus: [...document.querySelectorAll('body *')].filter(e => e.getBoundingClientRect().right > window.innerWidth + 1).slice(-3)
      .map(e => e.tagName.toLowerCase() + (e.id ? '#' + e.id : '') + (e.className ? '.' + String(e.className).split(' ').join('.') : '') + ' ' + Math.round(e.getBoundingClientRect().right)) }));
  notiere(engine, breite, name, 'kein seitliches Scrollen', m.sw <= m.iw, `${m.sw} > ${m.iw} (${m.raus.join(', ')})`);
  if (m.sw > m.iw && process.env.WS_HTML) fs.writeFileSync(path.join(AUS, `${engine}-${breite}-${name}.html`), await p.content());
  // Elemente, die rechts aus dem Fenster ragen (außer in scrollbaren Tabellen)
  const raus = await p.evaluate(ueberstand);
  notiere(engine, breite, name, 'alles innerhalb der Fensterbreite', raus.length === 0, raus.join(', '));
  const schief = await p.evaluate(schiefeFelder);
  notiere(engine, breite, name, 'Felder nebeneinander auf einer Höhe', schief.length === 0, schief.join(', '));
  // Abgeschnittenes oder verdecktes Seitwärts-Scrollen in jedem Rahmen mit overflow (Tabellen, Kästen, Popups):
  // Inhalt breiter als der Rahmen. Ausnahmen: .scroll-erlaubt und bewusst gekürzter Text (text-overflow: ellipsis).
  const abgeschnitten = await p.evaluate(() => [...document.body.querySelectorAll('*')].filter(w => {
    // .sr: nur für Screenreader, absichtlich auf 1 px beschnitten
    // Eingabefelder: langer Text scrollt im Feld, das ist gewollt
    if (w.matches('input, textarea, select')) return false;
    if (!w.checkVisibility || !w.checkVisibility() || w.closest('.scroll-erlaubt') || w.closest('.sr')) return false;
    const st = getComputedStyle(w);
    if (st.overflowX === 'visible' || st.textOverflow === 'ellipsis') return false;
    return w.scrollWidth > w.clientWidth + 1;
  }).map(w => w.tagName.toLowerCase() + (w.className && typeof w.className === 'string' ? '.' + w.className.trim().split(/\s+/)[0] : '')));
  notiere(engine, breite, name, 'nichts abgeschnitten oder verdeckt seitwärts scrollbar', abgeschnitten.length === 0, [...new Set(abgeschnitten)].join(', '));
  // Code-Felder für Passwortmanager (Bitwarden in Firefox erkennt sie nur über Stichwörter,
  // siehe chodid/server-family docs/erkenntnis-bitwarden-einmalcode.md)
  const otp = await p.evaluate(() => [...document.querySelectorAll('input[autocomplete="one-time-code"]')].map(i => {
    const kennung = (i.id + ' ' + i.name + ' ' + (i.getAttribute('aria-label') || '')).toLowerCase().replace(/-/g, '');
    const stark = /totp|onetimecode|onetimepassword|twofactor|verificationcode|securitycode|mfacode|2facode/.test(kennung);
    const schlecht = i.type === 'password' || /backup|recovery/.test(kennung);
    return stark && !schlecht ? '' : (i.id || i.name || '?');
  }).filter(Boolean));
  notiere(engine, breite, name, 'Code-Felder für Passwortmanager erkennbar', otp.length === 0, otp.join(', '));
  await (bedienung ? pruefeBedienung(p, engine, breite, name) : pruefeAuswahl(p.locator('dialog[open]'), engine, breite, name));
  notiere(engine, breite, name, 'keine Konsolenfehler', fehler.length === 0, fehler.join(' | '));
  await fotoGanz(p, path.join(AUS, `${engine}-${breite}-${name}`));
}

/**
 * Foto der ganzen Seite. Firefox und WebKit brechen über 32767 px Höhe ab
 * (Komponentenblatt auf dem Handy); höhere Seiten kommen in Teilen (-1, -2 …).
 */
async function fotoGanz(p, basis) {
  const teil = 16000;
  const [breit, hoch] = await p.evaluate(() => [window.innerWidth, document.documentElement.scrollHeight]);
  if (hoch <= 32000) {
    await p.screenshot({ path: `${basis}.png`, fullPage: true });
    return;
  }
  for (let i = 0; i * teil < hoch; i++) {
    await p.screenshot({ path: `${basis}-${i + 1}.png`, fullPage: true, clip: { x: 0, y: i * teil, width: breit, height: Math.min(teil, hoch - i * teil) } });
  }
}

/** Eine Engine als eigener Prozess in ihrer Datenbank; übernimmt Ergebnis und Fotos in den gemeinsamen Ordner. */
async function engineProzess(engine, db, engineInfo) {
  const ordner = path.join(AUS, 'teil-' + engine);
  const umgebung = { ...process.env, WS_TEST_DB_NAME: db, WS_ENGINES: engine, WS_STUFE: STUFE2 ? '2' : '3', WS_BREITEN: BREITEN.map(b => b[0]).join(','), WS_SEITEN: SEITEN.join(',') };
  delete umgebung.WS_TEST_DB_NAMES;
  delete umgebung.WS_WIEDERHOLEN;
  const start = Date.now();
  const log = fs.openSync(path.join(AUS, engine + '.log'), 'w');
  await new Promise(fertig => spawn(process.execPath, [__filename, ordner], { env: umgebung, stdio: ['ignore', log, log] }).on('close', fertig));
  const datei = path.join(ordner, 'ergebnis.json');
  if (!fs.existsSync(datei)) {
    // Nicht einmal gestartet (Datenbank, Browser): zählt als Abbruch
    notiere(engine, '-', 'abbruch', 'Lauf der Engine abgebrochen', false, `kein Ergebnis, siehe ${engine}.log`);
    engineInfo[engine] = { status: 'abgebrochen', ok: 0, fehler: 1, version: '', abbruch: `kein Ergebnis, siehe ${engine}.log`, stand: codeStand(), ordner: AUS, zeit: new Date().toISOString() };
    return;
  }
  const teil = JSON.parse(fs.readFileSync(datei, 'utf8'));
  engineInfo[engine] = { ...teil.engines[engine], ordner: AUS };
  ergebnisse.push(...teil.ergebnisse);
  teil.ergebnisse.filter(x => !x.ok).forEach(x => console.log(`  FEHLER ${engine} ${x.breite} ${x.seite}: ${x.was} ${x.info}`));
  fs.readdirSync(ordner).filter(d => d.startsWith(engine + '-')).forEach(d => fs.renameSync(path.join(ordner, d), path.join(AUS, d)));
  fs.rmSync(ordner, { recursive: true });
  console.log(`== ${engine}: ${engineInfo[engine].status}, ${Math.round((Date.now() - start) / 1000)} s`);
}

/** Engines nacheinander in einem Prozess und einer Datenbank. */
async function engines(engineInfo, STAND) {
  // Vorbereitung: Datenbank, Installation, Server
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'ws-durchlauf-'));
  const vor = JSON.parse(php([path.join(WURZEL, 'tools/browser/vorbereiten.php'), tmp], ''));
  const port = 19000 + process.pid % 900; // Prozesse je Engine haben verschiedene Nummern
  const basis = `http://127.0.0.1:${port}`;
  const server = spawn('php', ['-d', 'output_buffering=0', '-S', `127.0.0.1:${port}`, '-t', path.join(WURZEL, 'server/public'), path.join(WURZEL, 'server/public/index.php')],
    { env: { ...process.env, WS_CONFIG: vor.config }, stdio: ['ignore', fs.openSync(path.join(tmp, 'server.log'), 'a'), fs.openSync(path.join(tmp, 'server.log'), 'a')] });
  await new Promise(r => setTimeout(r, 700));

  if (ENGINES.length === 0) console.log('Nichts zu wiederholen: im alten Lauf waren alle Engines grün.');
  try {
    // Eine Engine: alle Seiten und Abläufe. merk hält Browser und Seite für den Abbruch fest.
    const engineLauf = async (engine, merk) => {
      console.log(`== ${engine}`);
      // Jede Engine richtet den zweiten Faktor frisch ein.
      php([path.join(WURZEL, 'server/cli/konto.php'), 'zweitfaktor', vor.betreiber], vor.config);
      php([path.join(WURZEL, 'server/cli/konto.php'), 'zweitfaktor', vor.ada.email], vor.config);
      // Deutsche Oberfläche wie bei den Nutzenden: Datums- und Zeitfelder zeigen dann TT.MM.JJJJ und 24 h.
      // Die Sprache allein reicht nicht: Chromium und Firefox formatieren die Felder nach der Umgebung
      // des Browserprozesses (LANG), Firefox nur, wenn er die Systemeinstellung übernehmen darf.
      const deUmgebung = { ...process.env, LANG: 'de_DE.UTF-8', LANGUAGE: 'de_DE:de', LC_ALL: 'de_DE.UTF-8' };
      const browser = await pw[engine].launch(engine === 'chromium' ? { args: ['--lang=de-DE'], env: deUmgebung }
        : engine === 'firefox' ? { env: deUmgebung, firefoxUserPrefs: { 'intl.locale.requested': 'de-DE', 'intl.accept_languages': 'de-DE, de', 'intl.regional_prefs.use_os_locales': true } }
        : { env: deUmgebung });
      merk.browser = browser;
      const version = browser.version();
      merk.version = version;
      const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, locale: 'de-DE', timezoneId: 'Europe/Berlin' });
      // Zwischenablage für „Kopieren“ auf der Status-Seite (AP-15); nur Chromium kennt diese Rechte
      if (engine === 'chromium') { await ctx.grantPermissions(['clipboard-read', 'clipboard-write']); }
      const p = await ctx.newPage();
      merk.p = p;
      const fehler = [];
      p.on('console', m => { if (m.type() === 'error') fehler.push(m.text()); });
      p.on('pageerror', e => fehler.push(String(e)));

      // Öffentliche Seiten in allen Breiten, mit Klickwegen
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        // E-58: abgeschlossene Vorjahres-Veranstaltung unter ihrem Kürzel (nur Rückblick)
        await pruefeSeite(p, fehler, engine, breite, 'archiv', basis + '/wintersymposium2026');
        // Prüfschalter für Abbruch und Teilwiederholung (E-73): WS_TEST_ABBRUCH=firefox
        if (process.env.WS_TEST_ABBRUCH === engine) await p.waitForSelector('#gibt-es-nicht', { timeout: 500 });
        notiere(engine, breite, 'archiv', 'Rückblick ohne Anmeldung', (await p.textContent('body')).includes('Diese Veranstaltung ist vorbei') && !await p.isVisible('.held-anmelden'));
        // Fortbildungsabend (Vortragsabend ohne Workshops und Essen, Beispieldaten 2026-10-31)
        await pruefeSeite(p, fehler, engine, breite, 'archiv-abend', basis + '/fortbildungsabend-notfallmedizin');
        notiere(engine, breite, 'archiv-abend', 'Abend: Rückblick mit Vorträgen', (await p.textContent('body')).includes('Hyperkaliämie') && (await p.textContent('body')).includes('Diese Veranstaltung ist vorbei'));
        await pruefeSeite(p, fehler, engine, breite, 'start', basis + '/');
        // Kliniklogo im dunklen Teil des Farbbalkens (E-112): geladen, unverzerrt, rundum ein Viertel der Höhe frei; der Balken scrollt ganz weg
        const kl = await p.evaluate(async () => {
          const b = document.querySelector('.farbbalken img'), r = b.getBoundingClientRect(), f = b.parentElement.getBoundingClientRect();
          const frei = Math.min(r.top - f.top, f.bottom - r.bottom, r.left - f.left, f.right - r.right);
          window.scrollTo(0, 60);
          await new Promise(x => requestAnimationFrame(() => requestAnimationFrame(x)));
          const rest = document.querySelector('.farbbalken').getBoundingClientRect().bottom;
          window.scrollTo(0, 0);
          await new Promise(x => requestAnimationFrame(() => requestAnimationFrame(x)));
          return { geladen: b.complete && b.naturalWidth > 0, hoehe: r.height, seiten: r.width / r.height, frei, rest };
        });
        notiere(engine, breite, 'start', 'Kliniklogo im Farbbalken lesbar und mit Schutzzone', kl.geladen && kl.hoehe >= (w < 760 ? 26 : 42) && Math.abs(kl.seiten - 425 / 131) < .05 && kl.frei >= kl.hoehe / 4, JSON.stringify(kl));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-kopf-kliniklogo.png`) });
        notiere(engine, breite, 'start', 'Farbbalken scrollt weg, die Kopfleiste bleibt', w < 760 ? kl.rest <= 1 : Math.abs(kl.rest - 4) <= 1, JSON.stringify(kl));
        if (breite === 'desktop-breit') {
          // Großer Bildschirm (Admin 2026-12-26): Balken, Titelfläche, Bild und Kacheln enden bei 1440 px, der Text steht in einer Linie
          await p.setViewportSize({ width: 2000, height: 1100 });
          const m = await p.evaluate(() => {
            const r = q => { const k = document.querySelector(q).getBoundingClientRect(); return [Math.round(k.left), Math.round(k.right)]; };
            const text = q => { const e = document.querySelector(q); return Math.round(e.getBoundingClientRect().left + parseFloat(getComputedStyle(e).paddingLeft)); };
            return { balken: r('.farbbalken')[1], flaechen: ['.held', '.start-bild', '.start-kacheln'].map(q => r(q).join('-')), text: [r('.kopf-name')[0], text('.held-titel'), text('.start-kachel')], quer: document.documentElement.scrollWidth > document.documentElement.clientWidth };
          });
          const [l, re] = m.flaechen[0].split('-').map(Number);
          notiere(engine, 'desktop-2000', 'start', 'Flächen 1440 px breit und bündig mit dem Farbbalken, Text in einer Linie', re - l === 1440 && new Set(m.flaechen).size === 1 && Math.abs(m.balken - re) <= 1 && Math.max(...m.text) - Math.min(...m.text) <= 1 && !m.quer, JSON.stringify(m));
          await p.screenshot({ path: path.join(AUS, `${engine}-desktop-2000-start.png`), fullPage: true });
          await p.setViewportSize({ width: w, height: h });
        }
        notiere(engine, breite, 'start', w < 760 ? 'Menü-Knopf sichtbar, Liste versteckt' : 'Navigation sichtbar',
          w < 760 ? (await p.isVisible('.menue summary') && !await p.isVisible('.nav-gross a')) : await p.isVisible('.nav-gross a'));
        // Programm: Raster ab 760 px, Liste darunter
        const raster = await p.isVisible('.gantt-wrap');
        const liste = await p.isVisible('.ws-mobil');
        notiere(engine, breite, 'start', w >= 760 ? 'Workshop-Block als Zeitraster' : 'Workshop-Block als Liste', w >= 760 ? (raster && !liste) : (liste && !raster));
        const route = await p.locator('main a[href*="google.com/maps"]').first().evaluate(a => ({ href: a.href, ziel: a.target, sichtbar: a.getBoundingClientRect().width > 0 })).catch(() => null);
        notiere(engine, breite, 'start', '„Route planen“ unter dem Ort (E-92)', !!route && route.sichtbar && route.ziel === '_blank' && route.href.startsWith('https://www.google.com/maps/search/'), JSON.stringify(route));
        notiere(engine, breite, 'start', 'Fallbesprechung im Block sichtbar', w >= 760 ? await p.locator('.gb.vt').first().isVisible() : await p.locator('.ws-mobil li.im-block').first().isVisible());
        // Vortragsblock (E-94): Vorträge untereinander im Kasten, in jeder Breite, ohne Zeitraster
        const vb = await p.evaluate(() => { const l = document.querySelector('.vb-liste'); if (!l) return null; const r = [...l.children].map(c => c.getBoundingClientRect());
          return { zahl: r.length, unter: r.length > 1 && r[1].top >= r[0].bottom - 1, zeiten: l.parentElement.querySelectorAll(':scope > .zeit').length }; });
        notiere(engine, breite, 'start', 'Vortragsblock: Vorträge untereinander', !!vb && vb.zahl === 2 && vb.unter && vb.zeiten === 0, JSON.stringify(vb));
        // Kapitel (E-106): farbige Bänder in der Breite der Liste, Startzeit in jedem Workshop-Feld
        const kap = await p.evaluate(() => { const liste = document.querySelector('.kapitel-liste').getBoundingClientRect();
          return [...document.querySelectorAll('.kapitel-kopf')].map(k => ({ titel: k.querySelector('h3').textContent, zeit: /\d\d:\d\d/.test(k.textContent), farbe: getComputedStyle(k).backgroundColor, breit: Math.abs(k.getBoundingClientRect().width - liste.width) <= 1 })); });
        notiere(engine, breite, 'start', 'Programm in Kapiteln mit farbigem Band', kap.length === 3 && kap.every(k => k.breit && k.farbe !== 'rgba(0, 0, 0, 0)') && kap[0].farbe === kap[2].farbe && kap[0].farbe !== kap[1].farbe && !kap.some(k => k.zeit), JSON.stringify(kap));
        if (w >= 760) notiere(engine, breite, 'start', 'Workshop-Felder und Stationen nennen die Startzeit', await p.evaluate(() => { const f = [...document.querySelectorAll('.gb.termin b, .gb.offen b')]; return document.querySelectorAll('.gb.offen').length === document.querySelectorAll('.gb.offen b').length && f.length > 0 && f.every(b => /^\d\d:\d\d$/.test(b.textContent) && b.getBoundingClientRect().right <= b.parentElement.getBoundingClientRect().right); }));
        if (w >= 760) {
          const balken = await p.evaluate(() => [...document.querySelectorAll('.gb')].every(b => b.getBoundingClientRect().width > 8));
          notiere(engine, breite, 'start', 'Balken im Zeitraster gesetzt', balken);
        }
        // Geöffnete Popups als Bildschirmfoto (zum Ansehen: Vortrag mit Dozierenden, Workshop mit Terminen und Zettel)
        for (const [titel, name] of [['Sepsis', 'popup-vortrag'], ['Atemweg', 'popup-workshop']]) {
          const ausloeser = p.locator('[data-dialog]:visible', { hasText: titel }).first();
          await ausloeser.click();
          await p.waitForSelector('dialog[open]');
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-${name}.png`) });
          if (name === 'popup-workshop') notiere(engine, breite, 'start', 'Termin mit abweichenden Dozierenden im Popup', ((await p.textContent('dialog[open]')) || '').includes('mit Dr. Erika Muster'));
          await p.click('dialog[open] [data-schliessen]');
          notiere(engine, breite, 'start', `${name}: ✕ schließt`, await p.locator('dialog[open]').count() === 0);
        }
        // Infoplakette (E-110): am Namen beim Überfahren und mit der Tastatur, auf dem Handy per Tipp am unteren Rand
        const wer = p.locator('.pp [data-plakette]:visible', { hasText: 'Dr. Erika Muster' }).first();
        const plaketten = () => p.locator('dialog.plakette[open]').count();
        const imBild = () => p.locator('dialog.plakette[open]').evaluate(d => { const r = d.getBoundingClientRect(); return r.left >= 0 && r.top >= 0 && r.right <= innerWidth + 1 && r.bottom <= innerHeight + 1; });
        await wer.scrollIntoViewIfNeeded();
        if (w >= 760) {
          await p.mouse.move(2, 2);
          await wer.hover();
          await p.waitForSelector('dialog.plakette[open]');
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-plakette.png`) });
          const da = await imBild() && ((await p.textContent('dialog.plakette[open]')) || '').includes('Auch im Programm') && await wer.getAttribute('aria-expanded') === 'true'
            && await p.evaluate(() => { const d = document.querySelector('dialog.plakette[open]'); return [...d.closest('.pp-wer').querySelectorAll('.wer-name')].every(n => n.getBoundingClientRect().bottom <= d.getBoundingClientRect().top + 8); });
          await p.locator('dialog.plakette[open] .plakette-kopf').hover();
          await p.waitForTimeout(450);
          const bleibt = await plaketten() === 1;
          await p.mouse.move(2, 2);
          await p.waitForTimeout(450);
          notiere(engine, breite, 'start', 'Plakette beim Überfahren: im Fenster, bleibt unter der Maus, geht danach zu', da && bleibt && await plaketten() === 0 && await wer.getAttribute('aria-expanded') === 'false');
          // Name am unteren Fensterrand: Plakette darüber
          await wer.evaluate(k => window.scrollBy(0, k.getBoundingClientRect().bottom - innerHeight + 20));
          await wer.hover();
          await p.waitForSelector('dialog.plakette[open]');
          notiere(engine, breite, 'start', 'Plakette am unteren Rand: über dem Namen', await imBild() && await p.evaluate(() => { const d = document.querySelector('dialog.plakette[open]'); return d.getBoundingClientRect().bottom <= d.parentElement.querySelector('[data-plakette]').getBoundingClientRect().top; }));
          await p.keyboard.press('Escape');
          await p.mouse.move(2, 2);
        } else {
          await wer.click();
          await p.waitForSelector('dialog.plakette[open]');
          await p.waitForTimeout(200);
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-plakette.png`) });
          const unten = await p.locator('dialog.plakette[open]').evaluate((d) => { const r = d.getBoundingClientRect(); return d.matches(':modal') && Math.abs(r.bottom - innerHeight) <= 1 && Math.abs(r.width - document.documentElement.clientWidth) <= 1; });
          await p.click('dialog.plakette[open] [data-schliessen]');
          notiere(engine, breite, 'start', 'Plakette per Tipp am unteren Rand, „Schließen“ schließt', unten && await plaketten() === 0);
        }
        // Im Workshop-Popup beim Termin mit anderer Leitung: Escape schließt zuerst nur die Plakette
        await p.locator('[data-dialog]:visible', { hasText: 'Atemweg' }).first().click();
        await p.locator('dialog.popup[open] [data-plakette]').first().click();
        const beide = await p.locator('dialog[open]').count() === 2 && await imBild();
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-plakette-popup.png`) });
        await p.keyboard.press('Escape');
        await p.waitForTimeout(100);
        const nurPopup = await plaketten() === 0 && await p.locator('dialog.popup[open]').count() === 1;
        await p.keyboard.press('Escape');
        await p.waitForTimeout(100);
        notiere(engine, breite, 'start', 'Plakette im Popup: Escape schließt erst sie, dann das Popup', beide && nurPopup && await p.locator('dialog[open]').count() === 0);
        // Öffentliche Seiten aus der Seitenliste, die kein eigener Ablauf unten prüft
        for (const pfad of SEITENLISTE.oeffentlich.filter(x => !['/', '/anmelden', '/deine-anmeldung', '/konto', '/konto/neu', '/konto/passwort-vergessen', '/newsletter'].includes(x))) {
          await pruefeSeite(p, fehler, engine, breite, pfad.slice(1).replace(/\//g, '-'), basis + pfad);
        }
      }

      // ---- Anmeldung (AP-4) ----
      // Formular und Einstieg in allen Breiten: EFN-/Sonstige-Feld je Berufsgruppe, Sperre bei Überschneidung
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'anmelden', basis + '/anmelden');
        await p.selectOption('#berufsgruppe', 'ÄrztIn');
        const efnAn = await p.isVisible('#efn');
        await p.selectOption('#berufsgruppe', 'StudentIn');
        const efnAus = !await p.isVisible('#efn') && !await p.isVisible('#beruf_sonstige');
        await p.selectOption('#berufsgruppe', 'Sonstige');
        notiere(engine, breite, 'anmelden', 'EFN nur bei ÄrztIn, Freitext nur bei Sonstige', efnAn && efnAus && await p.isVisible('#beruf_sonstige'));
        // E-102: Newsletter der Reihe als Häkchen, Dachmarke nur über Klinik/Präklinik, nichts vorausgewählt – auch nicht nach Berufsgruppe
        const nlAn = async () => (await p.locator('input[name=newsletter]:checked, .nl-interessen input:checked').count());
        const nlVorher = await nlAn();
        await p.selectOption('#berufsgruppe', 'NotfallsanitäterIn');
        notiere(engine, breite, 'anmelden', 'Newsletter: Reihe, Klinik und Präklinik einzeln, ohne Vorauswahl', await p.isVisible('input[name=newsletter]') && await p.locator('.nl-interessen input:visible').count() === 2 && await p.locator('input[name=nl_dachmarke]').count() === 0 && nlVorher === 0 && await nlAn() === 0, String(nlVorher));
        await p.selectOption('#berufsgruppe', 'Sonstige');
        await p.locator('.ws-gruppe', { hasText: 'Atemweg' }).locator('label', { hasText: '19:30–20:15' }).click();
        const gesperrt = await p.locator('.ws-gruppe', { hasText: 'Kleine' }).locator('label', { hasText: '19:30–20:00' }).locator('input').isDisabled();
        const grund = await p.locator('.ws-gruppe', { hasText: 'Kleine' }).locator('label', { hasText: '19:30–20:00' }).textContent();
        notiere(engine, breite, 'anmelden', 'Überschneidender Termin gesperrt, mit Grund', gesperrt && grund.includes('Überschneidet sich mit WS 01'));
        await pruefeSeite(p, fehler, engine, breite, 'deine-anmeldung-einstieg', basis + '/deine-anmeldung');
        // E-116: nebeneinander stehen Titel und Knöpfe der Wege auf gleicher Höhe (ab 1000 px alle drei, ab 760 px die ersten zwei)
        const hoehen = await p.evaluate(() => [".zwischen", ".zg-form", ".knopf"].map(s => [...document.querySelectorAll(".zg-raster > .zg")].map(z => Math.round(z.querySelector(s).getBoundingClientRect().top))));
        const breit = p.viewportSize().width;
        const neben = breit >= 1000 ? 3 : breit >= 760 ? 2 : 0;
        notiere(engine, breite, 'deine-anmeldung-einstieg', 'Drei Wege auf gleicher Höhe', hoehen.every(r => r.length === 3 && r.slice(0, neben).every(x => Math.abs(x - r[0]) <= 1)), JSON.stringify(hoehen));
      }
      // Anmelden wie eine Person (Handy), Mail lesen, bestätigen
      await p.setViewportSize({ width: 390, height: 844 });
      const mailAdresse = `browser-${engine}@example.org`;
      await p.goto(basis + '/anmelden');
      await p.fill('#vorname', 'Bruno'); await p.fill('#nachname', 'Browser ' + engine); await p.fill('#email', mailAdresse);
      await p.selectOption('#berufsgruppe', 'ÄrztIn'); await p.fill('#institution', 'Klinikum Teststadt'); await p.fill('#efn', '802760012345673');
      await p.locator('.ws-gruppe', { hasText: 'Atemweg' }).locator('label', { hasText: '19:30–20:15' }).click();
      const wl = p.locator('.ws-gruppe', { hasText: 'Kleine' }).locator('label.wl-zeile', { hasText: '20:30–21:00' });
      await wl.click();
      notiere(engine, 'handy', 'anmelden', 'Warteliste umschalten', (await wl.textContent()).includes('auf der Warteliste'));
      await p.locator('label.haken', { hasText: 'Datenschutzerklärung' }).locator('input').check();
      // E-120: ohne Essenswahl geht es nicht weiter; der Hinweis steht an der Auswahl, die übrigen Angaben bleiben
      await Promise.all([p.waitForNavigation({ timeout: 20000 }), p.click('button[data-pow-knopf]')]);
      notiere(engine, 'handy', 'anmelden', 'Ohne Essenswahl: nicht angemeldet, Hinweis an der Auswahl, Angaben noch da', (await p.textContent('body')).includes('Noch nicht angemeldet')
        && await p.locator('.feldfehler:visible').count() === 1 && await p.locator('fieldset[aria-invalid=true] input[name=essen]').count() === 3 && await p.locator('input[name=essen]:checked').count() === 0
        && await p.inputValue('#email') === mailAdresse && await wl.locator('input').isChecked());
      await pruefeSeite(p, fehler, engine, 'handy', 'anmelden-ohne-essen', null);
      await p.locator('label', { hasText: 'Vegetarisch' }).click();
      if (!await p.locator('label.haken', { hasText: 'Datenschutzerklärung' }).locator('input').isChecked()) await p.locator('label.haken', { hasText: 'Datenschutzerklärung' }).locator('input').check();
      // Seite lag länger als die Sitzung offen (E-109): Eingaben kommen wieder, ein zweites Absenden genügt
      await p.locator('form[data-pow] input[name=csrf]').evaluate(e => { e.value = '0'.repeat(64); });
      await Promise.all([p.waitForNavigation({ timeout: 20000 }), p.click('button[data-pow-knopf]')]);
      notiere(engine, 'handy', 'anmelden', 'Sitzung abgelaufen: Hinweis, alle Eingaben und die Workshop-Wahl noch da', (await p.textContent('body')).includes('Deine Angaben sind noch da')
        && await p.inputValue('#email') === mailAdresse && await p.inputValue('#berufsgruppe') === 'ÄrztIn' && await p.locator('label', { hasText: 'Vegetarisch' }).locator('input').isChecked()
        && await p.locator('.ws-gruppe', { hasText: 'Atemweg' }).locator('label', { hasText: '19:30–20:15' }).locator('input').isChecked());
      await pruefeSeite(p, fehler, engine, 'handy', 'anmelden-abgelaufen', null);
      if (!await p.locator('label.haken', { hasText: 'Datenschutzerklärung' }).locator('input').isChecked()) await p.locator('label.haken', { hasText: 'Datenschutzerklärung' }).locator('input').check();
      await Promise.all([p.waitForNavigation({ timeout: 20000 }), p.click('button[data-pow-knopf]')]);
      notiere(engine, 'handy', 'anmelden', 'Absenden mit Sicherheitsprüfung → „Schau in dein Postfach“', (await p.textContent('body')).includes('Schau in dein Postfach'));
      await pruefeSeite(p, fehler, engine, 'handy', 'anmelden-danke', null);
      let mailText = '';
      for (let i = 0; i < 40 && !mailText; i++) {
        for (const f of (fs.existsSync(vor.mails) ? fs.readdirSync(vor.mails) : []).sort().reverse()) {
          const t = fs.readFileSync(path.join(vor.mails, f), 'utf8').replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_, x) => String.fromCharCode(parseInt(x, 16)));
          if (t.includes(`To: <${mailAdresse}>`)) { mailText = t; break; }
        }
        if (!mailText) await p.waitForTimeout(150);
      }
      const linkPfad = (mailText.match(/\/link\?t=[A-Za-z0-9_-]{43}/) || [''])[0];
      notiere(engine, 'handy', 'anmelden', 'Bestätigungsmail mit Link', linkPfad !== '');
      await pruefeSeite(p, fehler, engine, 'handy', 'link', basis + linkPfad);
      await Promise.all([p.waitForNavigation(), p.click('button:has-text("Anmeldung bestätigen")')]);
      notiere(engine, 'handy', 'deine-anmeldung', 'Bestätigt, Name in der Navigation', (await p.textContent('body')).includes('Anmeldung bestätigt') && (await p.textContent('.nav-gross, .menue')).includes('Bruno'));
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'deine-anmeldung', basis + '/deine-anmeldung');
        await pruefeSeite(p, fehler, engine, breite, 'deine-anmeldung-workshops', basis + '/deine-anmeldung?aendern=workshops');
        await pruefeSeite(p, fehler, engine, breite, 'deine-anmeldung-daten', basis + '/deine-anmeldung?aendern=daten');
      }
      // Workshops ändern: Termin wechseln
      await p.goto(basis + '/deine-anmeldung?aendern=workshops');
      await p.locator('.ws-gruppe', { hasText: 'Atemweg' }).locator('label', { hasText: '20:30–21:15' }).click();
      await Promise.all([p.waitForNavigation(), p.click('button:has-text("Speichern")')]);
      notiere(engine, 'desktop-breit', 'deine-anmeldung', 'Workshop-Termin gewechselt', (await p.textContent('.liste-def')).includes('20:30–21:15'));
      // Paula: offenes Angebot mit Tausch (nur ansehen und abbrechen, damit es für die nächste Engine bleibt)
      await p.goto(basis + vor.paula_links[satz(engine)]);
      await Promise.all([p.waitForNavigation(), p.click('button:has-text("Weiter")')]);
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'deine-anmeldung-angebot', basis + '/deine-anmeldung');
        notiere(engine, breite, 'deine-anmeldung-angebot', 'Angebot mit Tausch-Hinweis', await p.isVisible('.angebot .ersetzt'));
        await Promise.all([p.waitForNavigation(), p.click('.angebot button:has-text("Platz annehmen")')]);
        notiere(engine, breite, 'deine-anmeldung-angebot', 'Annehmen fragt nach (Tausch bestätigen)', await p.isVisible('.tausch-bestaetigen') && (await p.textContent('.tausch-bestaetigen')).includes('Wird storniert'));
        await pruefeSeite(p, fehler, engine, breite, 'deine-anmeldung-tausch', null);
        await p.click('.tausch-bestaetigen a:has-text("Abbrechen")');
        await p.waitForLoadState('load');
      }
      await p.setViewportSize({ width: 1440, height: 900 });
      await ausloggen(p);
      notiere(engine, 'desktop-breit', 'deine-anmeldung', 'Ausloggen über das Personen-Menü', (await p.textContent('body')).includes('Wie willst du rein?'));

      // AP-14 (B-3): Wanda steht auf der Warteliste eines Termins mit freien Plätzen
      // Vor der Nachrück-Grenze bietet ein früherer Schritt (frei gewordener Platz) Wanda den Termin an;
      // für die Prüfung den Stand nach der Grenze herstellen: wieder auf der Warteliste
      wandaWartet(vor);
      await p.goto(basis + vor.wanda_links[satz(engine)]);
      await Promise.all([p.waitForNavigation(), p.click('button:has-text("Weiter")')]);
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'deine-anmeldung-warte', basis + '/deine-anmeldung?aendern=workshops');
        const wl = p.locator(`input[name="wl[]"][value="${vor.wanda_termin}"]`);
        notiere(engine, breite, 'deine-anmeldung-warte', 'Warte-Eintrag bei freiem Termin sichtbar, angekreuzt, mit Hinweis',
          await wl.count() === 1 && await wl.isChecked() && await p.locator('label.wl-zeile.an').isVisible() && (await p.textContent('#workshops')).includes('fest wählen oder auf der Warteliste bleiben'));
      }
      await p.setViewportSize({ width: 1440, height: 900 });
      await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=workshops]) button[type=submit]')]);
      const meldungWarte = (await p.locator('.meldung').allTextContents()).join(' | ');
      await p.goto(basis + '/deine-anmeldung?aendern=workshops');
      notiere(engine, 'desktop-breit', 'deine-anmeldung-warte', 'Speichern ohne Änderung: Warte-Eintrag bleibt', await p.locator(`input[name="wl[]"][value="${vor.wanda_termin}"]`).isChecked(), meldungWarte);
      await ausloggen(p);
      // AP-14 (B-5): Storno mit Konto – danach weiter eingeloggt
      await p.goto(basis + '/deine-anmeldung');
      await p.fill('#zg-lmail', vor.storno[satz(engine)]); await p.fill('#zg-pw', vor.passwort);
      await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=einloggen]) button[type=submit]')]);
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-storno-login.png`) });
      const stornoKnopf = p.locator('button[aria-haspopup=dialog]:has-text("Anmeldung stornieren")');
      if (await stornoKnopf.count() === 0) {
        notiere(engine, 'desktop-breit', 'storno', 'Storno-Knopf nach dem Login da', false, p.url() + ' ' + (await p.textContent('main')).replace(/\s+/g, ' ').slice(0, 300));
      } else {
      await stornoKnopf.click();
      await p.waitForTimeout(300);
      notiere(engine, 'desktop-breit', 'storno', 'Storno fragt im Dialog (rot)', await p.isVisible('dialog[open] button:has-text("Ja, stornieren")'));
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-storno-frage.png`) });
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, stornieren")')]);
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-storno-danach.png`) });
      const nachStorno = await p.textContent('body');
      notiere(engine, 'desktop-breit', 'storno', 'Storno: Meldung, weiter eingeloggt, „Jetzt anmelden“',
        nachStorno.includes('ist storniert') && nachStorno.includes('Eingeloggt als Sina Storno') && await p.locator('.person-menue').count() > 0 && await p.locator('a[href="/anmelden"]').count() > 0, new URL(p.url()).pathname);
      }
      await ausloggen(p);

      // ---- Newsletter bestellen und Konto anlegen wie eine Person (AP-30): Rechenaufgabe im Browser, Mail, Link ----
      await p.setViewportSize({ width: 390, height: 844 });
      const mailPfad = (an, muster) => mailSuchen(p, vor, an, muster);
      // Ohne Pause: Die Seite wartet selbst, bis die Mindestdauer des Spamschutzes um ist (E-109)
      const absendenGleich = async knopf => {
        await Promise.all([p.waitForNavigation({ timeout: 20000 }), p.click(knopf)]);
      };
      const nlAdresse = `newsletter-${engine}@example.org`;
      await p.goto(basis + '/newsletter');
      // Beim Tippen bleibt die Sitzung offen: nach 5 Minuten meldet sich die Seite einmal (E-109)
      let wach = 0;
      const wachZaehlen = r => { if (new URL(r.url()).pathname === '/wach') wach++; };
      p.on('request', wachZaehlen);
      await p.evaluate(() => { const echt = Date.now; Date.now = () => echt() + 6 * 60000; });
      await p.locator('#nl-vorname').pressSequentially('Nora');
      await p.waitForTimeout(100);
      p.off('request', wachZaehlen);
      notiere(engine, 'handy', 'newsletter', 'Tippen hält die Sitzung offen: eine Anfrage, nicht je Taste', wach === 1, String(wach));
      await p.goto(basis + '/newsletter');
      await p.fill('#nl-email', nlAdresse); await p.fill('#nl-vorname', 'Nora');
      // Nur die Reihe: Die Dachmarke würde die Empfängerzahlen der Mailing-Prüfungen verschieben
      await p.check('label:has(strong:text-is("Wintersymposium")) input[name="listen[]"]');
      await p.check('input[name=einwilligung]');
      await absendenGleich('button:has-text("Newsletter bestellen")');
      notiere(engine, 'handy', 'newsletter', 'Bestellen → „Schau in dein Postfach“', (await p.textContent('body')).includes('Schau in dein Postfach'));
      const nlLink = await mailPfad(nlAdresse, /\/newsletter\/bestaetigen\?t=[A-Za-z0-9_-]{43}/);
      notiere(engine, 'handy', 'newsletter', 'Bestätigungsmail mit Link kommt an', nlLink !== '');
      if (nlLink) {
        await pruefeSeite(p, fehler, engine, 'handy', 'newsletter-bestaetigen', basis + nlLink);
        await Promise.all([p.waitForNavigation(), p.click('main button:has-text("Bestätigen")')]);
        await pruefeSeite(p, fehler, engine, 'handy', 'newsletter-bestaetigt', null);
      }
      const neuAdresse = `konto-${engine}@example.org`;
      await p.goto(basis + '/konto/neu');
      await p.fill('#vorname', 'Karla'); await p.fill('#nachname', 'Konto'); await p.fill('#email', neuAdresse);
      await p.check('input[name=einwilligung]');
      await absendenGleich('button:has-text("Konto anlegen")');
      notiere(engine, 'handy', 'konto-neu', 'Konto anlegen: Mail mit Link kommt an', await mailPfad(neuAdresse, /\/konto\/link\?t=[A-Za-z0-9_-]{43}/) !== '');

      // ---- Konten für Teilnehmende (AP-4b) ----
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'konto-neu', basis + '/konto/neu');
        await pruefeSeite(p, fehler, engine, breite, 'konto-passwort-vergessen', basis + '/konto/passwort-vergessen');
      }
      // Lea loggt sich im Kasten auf „Deine Anmeldung“ ein
      await p.setViewportSize({ width: 390, height: 844 });
      await p.goto(basis + '/deine-anmeldung');
      await p.fill('#zg-lmail', vor.lea.email); await p.fill('#zg-pw', vor.lea.passwort);
      await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=einloggen]) button[type=submit]')]);
      notiere(engine, 'handy', 'konto', 'Login im Kasten → Deine Anmeldung', (await p.textContent('body')).includes('Hallo Lea') && (await p.textContent('body')).includes('Mit Konto eingeloggt'));
      // Eigene Plätze im Programm (O-41, Variante B): Handy-Liste und Zeitraster am Desktop
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'start-meine-plaetze', basis + '/');
        const raster = await p.isVisible('.gantt-wrap');
        notiere(engine, breite, 'start-meine-plaetze', 'eigene Termine markiert (Schild „Dein Platz“)',
          (raster ? await p.locator('.gb.meins .schild').count() === 2 && await p.isVisible('.gz .du-zeile') : await p.locator('.ws-zeile.meins .schild').count() === 2));
        if (raster) {
          await p.locator('.gantt-wrap').scrollIntoViewIfNeeded();
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-start-meine-plaetze-raster.png`) });
        }
      }
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'konto', basis + '/konto');
        await pruefeSeite(p, fehler, engine, breite, 'konto-profil', basis + '/konto?aendern=profil');
        await pruefeSeite(p, fehler, engine, breite, 'deine-anmeldung-konto', basis + '/deine-anmeldung');
      }
      // E-101: neue Adresse nur mit Passwort (falsches Passwort, Lea bleibt unverändert)
      for (const [breite, w, h] of [['handy', 390, 844], ['desktop-breit', 1440, 900]]) {
        await p.setViewportSize({ width: w, height: h });
        await p.goto(basis + '/konto');
        await p.click('summary:has-text("E-Mail-Adresse ändern")');
        await p.fill('#neue-email', 'lea.neu@example.org');
        await p.fill('#email-passwort', 'falsch-falsch');
        await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=email]) button[type=submit]')]);
        notiere(engine, breite, 'konto', 'Adresse ändern mit falschem Passwort: Meldung am Feld, offen, Adresse bleibt stehen', await p.isVisible('#email-passwort') && await p.locator('form:has(input[value=email]) .feldfehler').count() === 1 && (await p.inputValue('#neue-email')) === 'lea.neu@example.org' && (await p.inputValue('#email-passwort')) === '');
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-konto-adresse.png`), fullPage: true });
      }
      await p.goto(basis + '/deine-anmeldung?aendern=daten');
      notiere(engine, 'desktop-breit', 'deine-anmeldung-konto', 'Adresse steht fest, Hinweis auf „Mein Konto“', await p.locator('input[name=email][readonly]').count() === 1 && (await p.textContent('body')).includes('änderst du unter „Mein Konto“'));
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-anmeldung-adresse.png`), fullPage: true });
      // E-58: Rückblick unter „Mein Konto“ – Vorjahr mit Zertifikat
      await p.setViewportSize({ width: 390, height: 844 });
      await p.goto(basis + '/konto');
      notiere(engine, 'handy', 'konto', 'Deine Veranstaltungen: drei mit Zertifikat', await p.isVisible('#veranstaltungen') && (await p.textContent('#veranstaltungen')).includes('teilgenommen') && await p.locator('#veranstaltungen a[href^="/konto/zertifikat"]').count() === 3);
      {
        const [dl] = await Promise.all([p.waitForEvent('download'), p.click('#veranstaltungen a[href^="/konto/zertifikat"] >> nth=1')]);
        const ziel = path.join(AUS, `${engine}-zertifikat-vorjahr.pdf`);
        await dl.saveAs(ziel);
        notiere(engine, 'handy', 'konto', 'Zertifikat des Vorjahrs heruntergeladen', fs.readFileSync(ziel).subarray(0, 5).toString('latin1') === '%PDF-');
      }
      // AP-10: Leas Zertifikat ist im Beispieldatensatz freigeschaltet – Knopf und Download
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.goto(basis + '/deine-anmeldung');
      notiere(engine, 'desktop-breit', 'deine-anmeldung-konto', 'Zertifikat: Knopf zum Herunterladen', await p.isVisible('a[href="/deine-anmeldung/zertifikat"]'));
      {
        const [dl] = await Promise.all([p.waitForEvent('download'), p.click('a[href="/deine-anmeldung/zertifikat"]')]);
        const ziel = path.join(AUS, `${engine}-zertifikat-lea.pdf`);
        await dl.saveAs(ziel);
        notiere(engine, 'desktop-breit', 'deine-anmeldung-konto', 'Zertifikat als PDF heruntergeladen', fs.readFileSync(ziel).subarray(0, 5).toString('latin1') === '%PDF-' && dl.suggestedFilename().startsWith('Teilnahmebescheinigung-Beispiel'), dl.suggestedFilename());
      }
      await p.goto(basis + '/konto');
      await p.click('.nav-gross .person-menue summary');
      notiere(engine, 'desktop-breit', 'konto', '„Mein Konto“ im Personen-Menü', await p.isVisible('.nav-gross .person-liste a[href="/konto"]'));
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-personen-menue.png`) });
      await p.click('.nav-gross .person-menue summary');
      await ausloggen(p);
      notiere(engine, 'desktop-breit', 'konto', 'Ausloggen', (await p.textContent('body')).includes('Wie willst du rein?'));

      // ---- Passkeys (E-55): Chromium mit simuliertem Gerät (WebAuthn über CDP); Firefox/WebKit: Knopf sichtbar ----
      // Passkeys brauchen eine Domain: localhost statt 127.0.0.1
      const lokal = basis.replace('127.0.0.1', 'localhost');
      await p.setViewportSize({ width: 1440, height: 900 });
      fehler.length = 0;
      await p.goto(lokal + '/einloggen');
      await p.waitForTimeout(1000);
      // Dem WebKit von Playwright fehlt navigator.credentials (Safari hat es): Dort darf kein Knopf ohne Wirkung stehen
      const kannPasskey = await p.evaluate(() => !!window.PublicKeyCredential && !!navigator.credentials);
      notiere(engine, 'desktop-breit', 'passkey', 'Knopf „Mit Passkey einloggen“ genau dann sichtbar, wenn der Browser Passkeys kann', await p.isVisible('[data-passkey-los]') === kannPasskey && (kannPasskey || engine === 'webkit'), `Browser kann Passkeys: ${kannPasskey}`);
      notiere(engine, 'desktop-breit', 'passkey', 'E-75: Adressfeld mit autocomplete="username webauthn"', await p.getAttribute('#email', 'autocomplete') === 'username webauthn');
      notiere(engine, 'desktop-breit', 'passkey', 'E-75: ohne Merker öffnet sich nichts von selbst, keine Konsolenfehler', new URL(p.url()).pathname === '/einloggen' && fehler.length === 0, fehler.join(' | '));
      if (engine === 'chromium') {
        // E-75: Abfragen mitschreiben (sessionStorage, übersteht das Neuladen). Chromiums simuliertes Gerät beantwortet
        // eine Abfrage im Adressfeld sofort; ein echter Browser wartet auf die Wahl. Deshalb steuert „ws-test-pk“:
        //   still      Adressfeld-Abfrage bleibt offen (wie im echten Browser), normale Abfragen gehen ans Gerät
        //   blockiert  normale Abfrage sofort abgelehnt (wie Safari ohne Tipp)
        //   abbrechen  normale Abfrage nach 1,5 s abgelehnt (wie „Abbrechen“ im Dialog)
        //   (leer)     alles geht ans Gerät
        await ctx.addInitScript(() => {
          if (!navigator.credentials || !navigator.credentials.get) return;
          const echt = navigator.credentials.get.bind(navigator.credentials);
          navigator.credentials.get = function (opt) {
            const art = opt && opt.mediation === 'conditional' ? 'adressfeld' : 'normal';
            const modus = sessionStorage.getItem('ws-test-pk') || '';
            sessionStorage.setItem('ws-test-pk-aufrufe', (sessionStorage.getItem('ws-test-pk-aufrufe') || '') + art + ' ');
            const nein = (n) => new DOMException('Test', n);
            if (art === 'adressfeld' && modus) {
              return new Promise((_, ab) => { if (opt.signal) opt.signal.addEventListener('abort', () => ab(nein('AbortError'))); });
            }
            if (art === 'normal' && modus === 'blockiert') return Promise.reject(nein('NotAllowedError'));
            if (art === 'normal' && modus === 'abbrechen') return new Promise((_, ab) => setTimeout(() => ab(nein('NotAllowedError')), 1500));
            return echt(opt);
          };
        });
        const pkTest = async (modus) => p.evaluate((m) => { sessionStorage.setItem('ws-test-pk', m); sessionStorage.setItem('ws-test-pk-aufrufe', ''); }, modus);
        const aufrufe = async () => p.evaluate(() => (sessionStorage.getItem('ws-test-pk-aufrufe') || '').trim());
        const merker = async () => p.evaluate(() => localStorage.getItem('ws-passkey'));
        const cdp = await ctx.newCDPSession(p);
        await cdp.send('WebAuthn.enable');
        const { authenticatorId } = await cdp.send('WebAuthn.addVirtualAuthenticator', { options: { protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true, isUserVerified: true, automaticPresenceSimulation: true } });
        await pkTest('still');
        await p.fill('#email', vor.lea.email); await p.fill('#passwort', vor.lea.passwort);
        await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=passwort]) button')]);
        await p.goto(lokal + '/konto');
        await p.click('[data-passkey-anlage] > summary');
        await p.fill('#pk-bez', 'Browser-Test'); await p.fill('#pk-pw', vor.lea.passwort);
        await Promise.all([p.waitForNavigation({ timeout: 10000 }).catch(() => {}), p.click('[data-passkey-anlegen] button[type=submit]')]);
        await p.waitForLoadState('load');
        notiere(engine, 'desktop-breit', 'passkey', 'Passkey anlegen (simuliertes Gerät mit Fingerabdruck)', ((await p.textContent('#passkeys')) || '').includes('Browser-Test'), ((await p.textContent('[data-passkey-meldung]').catch(() => '')) || '') + ' ' + p.url());
        await p.locator('#passkeys').screenshot({ path: path.join(AUS, `${engine}-desktop-breit-passkeys.png`) });
        await ausloggen(p);
        fehler.length = 0;
        // Ohne Merker: nur die stille Abfrage im Adressfeld
        await p.goto(lokal + '/einloggen');
        // Abfrage dieses Aufrufs abwarten: sie kommt nach dem Laden und zählte sonst nach dem Zurücksetzen mit
        await p.waitForTimeout(1000);
        await pkTest('still');
        await p.reload();
        await p.waitForTimeout(1000);
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: ohne Merker nur die Abfrage im Adressfeld', new URL(p.url()).pathname === '/einloggen' && await aufrufe() === 'adressfeld' && await merker() === null, await aufrufe());
        // Knopf: bricht die Abfrage im Adressfeld ab, normale Abfrage, Login setzt den Merker
        await Promise.all([p.waitForNavigation({ timeout: 10000 }).catch(() => {}), p.click('[data-passkey-los]')]);
        await p.waitForLoadState('load');
        notiere(engine, 'desktop-breit', 'passkey', 'Einloggen mit Passkey ohne Passwort (Knopf)', new URL(p.url()).pathname === '/deine-anmeldung' && (await p.textContent('body')).includes('Hallo Lea'), p.url());
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: Knopf bricht die Abfrage im Adressfeld vorher ab', await aufrufe() === 'adressfeld normal', await aufrufe());
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: Passkey-Login setzt den Merker', await merker() === '1', String(await merker()));
        await ausloggen(p);
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: Ausloggen lässt den Merker stehen', await merker() === '1', String(await merker()));
        // Mit Merker: normale Abfrage beim Öffnen, ohne Klick
        await pkTest('still');
        await p.goto(lokal + '/einloggen');
        await p.waitForURL(u => new URL(u).pathname === '/deine-anmeldung', { timeout: 10000 }).catch(() => {});
        await p.waitForLoadState('load');
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: mit Merker geht die Abfrage von selbst auf (normal) und loggt ein', new URL(p.url()).pathname === '/deine-anmeldung' && (await aufrufe()).startsWith('normal'), p.url() + ' ' + await aufrufe());
        await ausloggen(p);
        // Browser lehnt ohne Tipp ab (Safari): Knopf hervorgehoben oben, Merker bleibt, Adressfeld-Abfrage läuft
        await p.setViewportSize({ width: 390, height: 844 });
        await pkTest('blockiert');
        await p.goto(lokal + '/einloggen');
        await p.waitForTimeout(800);
        const oben = await p.evaluate(() => {
          const b = document.querySelector('[data-passkey-login]'), f = document.querySelector('form:has(input[value=passwort])');
          return !!(b && f && (b.compareDocumentPosition(f) & Node.DOCUMENT_POSITION_FOLLOWING)) && !document.querySelector('[data-passkey-los]').classList.contains('zweit');
        });
        notiere(engine, 'handy', 'passkey', 'E-75: vom Browser abgelehnt → Knopf hervorgehoben oben', oben);
        notiere(engine, 'handy', 'passkey', 'E-75: vom Browser abgelehnt → Merker bleibt, Adressfeld-Abfrage läuft', await merker() === '1' && await aufrufe() === 'normal adressfeld', await aufrufe());
        await p.screenshot({ path: path.join(AUS, `${engine}-handy-passkey-oben.png`) });
        await p.setViewportSize({ width: 1440, height: 900 });
        // Abbrechen löscht den Merker
        await pkTest('abbrechen');
        await p.reload();
        await p.waitForFunction(() => (sessionStorage.getItem('ws-test-pk-aufrufe') || '').includes('adressfeld'), null, { timeout: 5000 }).catch(() => {});
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: Abbrechen der automatischen Abfrage löscht den Merker', await merker() === null && await aufrufe() === 'normal adressfeld' && new URL(p.url()).pathname === '/einloggen', String(await merker()) + ' ' + await aufrufe());
        await pkTest('still');
        await p.reload();
        await p.waitForTimeout(1000);
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: danach öffnet sich nichts von selbst', await aufrufe() === 'adressfeld' && new URL(p.url()).pathname === '/einloggen', await aufrufe());
        // Adressfeld (Conditional UI): das simulierte Gerät wählt sofort den Passkey
        await pkTest('');
        await Promise.all([p.waitForURL(u => new URL(u).pathname === '/deine-anmeldung', { timeout: 10000 }).catch(() => {}), p.reload()]);
        await p.waitForLoadState('load');
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: Passkey im Adressfeld loggt ein (Conditional UI), Merker gesetzt', new URL(p.url()).pathname === '/deine-anmeldung' && (await aufrufe()).startsWith('adressfeld') && await merker() === '1', p.url() + ' ' + await aufrufe());
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: keine Konsolenfehler', fehler.length === 0, fehler.join(' | '));
        // Letzten Passkey entfernen löscht den Merker
        await pkTest('still');
        await p.goto(lokal + '/konto');
        await p.locator('#passkeys button[aria-haspopup="dialog"]', { hasText: 'Entfernen' }).first().click();
        await p.waitForSelector('dialog[open]');
        await Promise.all([p.waitForNavigation(), p.click('dialog[open] .dlg-ja')]);
        await p.waitForLoadState('load');
        notiere(engine, 'desktop-breit', 'passkey', 'E-75: letzten Passkey entfernen löscht den Merker', ((await p.textContent('#passkeys')) || '').includes('Noch kein Passkey') && await merker() === null, String(await merker()));
        await ausloggen(p);
        await pkTest('');
        await cdp.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId });
      }

      // Login mit Einrichtung des zweiten Faktors (Handybreite)
      await p.setViewportSize({ width: 390, height: 844 });
      await einloggenAls(p, basis, { email: vor.betreiber, passwort: vor.passwort });
      await p.waitForSelector('svg.qr:not([hidden]) path', { timeout: 5000 }).catch(() => {});
      notiere(engine, 'handy', 'einrichtung', 'QR-Code gezeichnet', await p.isVisible('svg.qr path'));
      await pruefeSeite(p, fehler, engine, 'handy', 'einrichtung', null);
      const uri = await p.getAttribute('svg.qr', 'data-qr');
      await p.fill('#totp', totpCode(uri));
      await p.click('form:has(input[value=einrichten]) button');
      await p.waitForLoadState('load');
      const codes = await p.locator('ul.codes li').allTextContents();
      notiere(engine, 'handy', 'codes', 'zehn Wiederherstellungscodes', codes.length === 10, String(codes.length));
      await pruefeSeite(p, fehler, engine, 'handy', 'codes', null);
      await p.click('a.knopf');
      await p.waitForLoadState('load');
      notiere(engine, 'handy', 'team', 'eingeloggt mit Name', (await p.textContent('body')).includes('Bea Betreiberin'));
      // Rückmeldung 2026-10-31: Startseite zeigt eingeloggt das Personen-Menü – direkt und über den Namen im Kopf
      await p.goto(basis + '/');
      notiere(engine, 'handy', 'start-eingeloggt', 'Startseite direkt: eingeloggt', await p.locator('.person-menue').count() > 0 && await p.locator('a.person-knopf[href="/einloggen"]').count() === 0);
      await p.goto(basis + '/team');
      await Promise.all([p.waitForNavigation(), p.click('header.kopf a.kopf-name')]);
      notiere(engine, 'handy', 'start-eingeloggt', 'Startseite über den Namen: eingeloggt', await p.locator('.person-menue').count() > 0 && await p.locator('a.person-knopf[href="/einloggen"]').count() === 0);
      await p.goBack(); await p.goForward();
      notiere(engine, 'handy', 'start-eingeloggt', 'Startseite nach Zurück/Vor: eingeloggt', await p.locator('.person-menue').count() > 0 && await p.locator('a.person-knopf[href="/einloggen"]').count() === 0);

      // Team-Seiten in allen Breiten, Reiter anklicken
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'team', basis + '/team');
        // Team-Navigation (AP-31, E-107): Seitenleiste, bei zu wenig Platz der Menü-Knopf mit zwei Gruppen
        const handyMenue = await p.isVisible('.team-menue > summary');
        notiere(engine, breite, 'team', w < 1280 ? 'Menü-Knopf statt Seitenleiste' : 'Seitenleiste statt Menü-Knopf', handyMenue === (w < 1280) && await p.isVisible('.team-leiste') === (w >= 1280));
        if (handyMenue) {
          await p.click('.team-menue > summary');
          const gruppen = await p.locator('.team-menue-liste .team-gruppe').allTextContents();
          notiere(engine, breite, 'team', 'Menü: Gruppe der Veranstaltung und „Alle Veranstaltungen“', gruppen.length === 2 && gruppen[1] === 'Alle Veranstaltungen' && await p.isVisible('.team-menue-liste a:has-text("Technik")'), gruppen.join(' | '));
          await p.click('.team-zweig > summary:has-text("Anmeldungen")');
          await p.click('.team-zweig > summary:has-text("Programm")');
          notiere(engine, breite, 'team', 'Menü: immer nur ein Zweig offen', await p.locator('.team-zweig[open]').count() === 1 && await p.isVisible('.team-kinder a:has-text("Dozierende")') && !await p.isVisible('.team-kinder a:has-text("Workshops")'));
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-menue-offen.png`), fullPage: true });
          await p.click('.team-menue > summary');
        } else {
          const kaesten = await p.evaluate(() => [...document.querySelectorAll('.team-leiste .team-block')].map(b => [...b.querySelectorAll('a')].map(a => a.textContent).join()));
          notiere(engine, breite, 'team', 'Seitenleiste: zwei Kästen, Einzelseiten zuerst, aktive Seite markiert', kaesten.length === 2 && kaesten[0].startsWith('Übersicht,Mailings,Statistik,Personen') && kaesten[1].startsWith('Status,Veranstaltungen') && await p.locator('.team-leiste a[aria-current=page]').textContent() === 'Übersicht', kaesten.join(' | '));
          await p.hover('.team-leiste a:has-text("Dozierende")');
          // Erst nach dem Übergang lesen (0,12 s) und die Deckkraft vergleichen: mitten im Übergang liefert Chromium
          // „oklab(0 0 0 / 0)“ – eine andere Schreibweise von durchsichtig, die als Unterschied durchging (T-365)
          await p.waitForTimeout(300);
          const linien = await p.evaluate(() => {
            const deckkraft = f => { const c = document.createElement('canvas').getContext('2d'); c.fillStyle = f; c.fillRect(0, 0, 1, 1); return c.getImageData(0, 0, 1, 1).data[3]; };
            return [document.querySelector('.team-leiste a:hover'), document.querySelector('.team-leiste a:not(:hover):not([aria-current])')].map(e => deckkraft(getComputedStyle(e).backgroundColor));
          });
          notiere(engine, breite, 'team', 'Seitenleiste: Überfahren hinterlegt die Zeile', linien[0] > 0 && linien[1] === 0, linien.join(' / '));
          await p.mouse.move(0, 0);
        }
        // [Bereich, Unterseite oder null, Ziel, Name]: über das Menü bzw. die Seitenleiste
        const teamGehe = async (bereich, seite, ziel) => {
          if (handyMenue) {
            await p.click('.team-menue > summary');
            const link = p.locator(`.team-menue-liste a[href="${ziel}"]`);
            if (!await link.isVisible()) await p.click(`.team-zweig > summary:has-text("${bereich}")`);
            await link.click();
          } else {
            await p.click(`.team-leiste a[href="${ziel}"]`);
          }
          await p.waitForLoadState('load');
        };
        for (const [bereich, seite, ziel, name] of [['Anmeldungen', null, '/team/personen', 'team-personen'], ['Anmeldungen', 'Workshops', '/team/workshops', 'team-workshops'], ['Anmeldungen', 'Teilnahme', '/team/teilnahme', 'team-teilnahme'],
          ['Programm', null, '/team/programm', 'team-programm'], ['Programm', 'Dozierende', '/team/dozierende', 'team-dozierende'],
          ['Mailings', null, '/team/mailings', 'team-mailings'],
          ['Statistik', null, '/team/statistik', 'team-statistik'],
          ['Verwaltung', null, '/team/einstellungen', 'team-einstellungen'], ['Verwaltung', 'Startseite', '/team/startseite', 'team-startseite'], ['Verwaltung', 'Protokoll', '/team/protokoll', 'team-protokoll'],
          // Bereich System (nur BetreiberInnen; bis E-85 „Betrieb“)
          ['System', null, '/team/status', 'team-status'], ['System', 'Veranstaltungen', '/team/veranstaltungen', 'team-veranstaltungen'], ['System', 'Team-Konten', '/team/konten', 'team-konten'], ['System', 'Newsletter', '/team/newsletter', 'team-newsletter'], ['System', 'Texte und Bilder', '/team/texte', 'team-texte'], ['System', 'Technik', '/team/daten', 'team-daten']]) {
          await teamGehe(bereich, seite, ziel);
          notiere(engine, breite, name, 'Navigation führt zur Seite', new URL(p.url()).pathname === ziel, p.url());
          await pruefeSeite(p, fehler, engine, breite, name, null);
        }
        if (!handyMenue) {
          // An der Grenze: Leiste neben dem Inhalt, nichts ragt seitlich hinaus (AP-31)
          for (const [b2, ziel] of [[1280, '/team/programm'], [1280, '/team/personen'], [1280, '/team/startseite'], [1920, '/team/einstellungen']]) {
            await p.setViewportSize({ width: b2, height: h });
            await p.goto(basis + ziel);
            const lage = await p.evaluate(() => { const l = document.querySelector('.team-leiste').getBoundingClientRect(), i = document.querySelector('.team-inhalt').getBoundingClientRect(), d = document.documentElement; return [l.width > 0 && l.right < i.left, d.scrollWidth - d.clientWidth]; });
            notiere(engine, breite, 'team', `Seitenleiste bei ${b2} px neben dem Inhalt (${ziel})`, lage[0] && lage[1] <= 0, lage.join());
          }
          await p.setViewportSize({ width: w, height: h });
        }
        // AP-17 Unterpunkt 6: Komponentenblatt (Regressionstest für das CSS); seit der Rückmeldung nach AP-19 nur über die Adresse
        await pruefeSeite(p, fehler, engine, breite, 'team-komponenten', basis + '/team/komponenten');
        // AP-12: Wechsler der Veranstaltung aufklappen
        await pruefeSeite(p, fehler, engine, breite, 'team-wechsler', basis + '/team/personen');
        await p.click('.va-wechsler > summary');
        notiere(engine, breite, 'team-wechsler', 'Wechsler klappt auf, mit „Neue Veranstaltung“', await p.isVisible('.va-menue') && await p.locator('.va-menue .va-eintrag').count() >= 3 && await p.isVisible('.va-aktionen a[href="/team/veranstaltungen#neu"]'));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-wechsler-offen.png`) });
        await Promise.all([p.waitForNavigation(), p.click('.va-menue .va-eintrag:not([aria-current]) >> nth=0')]);
        notiere(engine, breite, 'team-wechsler', 'Eintrag wechselt die Veranstaltung', new URL(p.url()).searchParams.has('va') && await p.isVisible('.va-hinweis'));
        await p.goto(basis + '/team/personen?va=' + vor.aktuell_id);
        // Personen-Menü (Entwurf A): Team-Bereich oben (Rückmeldung 2026-10-31)
        if (w >= 760) {
          await p.click('.nav-gross .person-menue > summary');
          notiere(engine, breite, 'person-menue', 'Personen-Menü: Kopf, Punkte, Team-Bereich oben', await p.isVisible('.nav-gross .person-liste .person-kopf') && await p.locator('.nav-gross .person-liste a.person-punkt').count() >= 3 && await p.locator('.nav-gross .person-liste a.person-punkt').first().getAttribute('href') === '/team');
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-person-menue-offen.png`) });
          // Rückmeldung 2026-12-02: Klick daneben und Escape schließen das Menü (auch den Wechsler)
          await p.mouse.click(20, h - 20);
          const zuNachKlick = await p.evaluate(() => !document.querySelector('.nav-gross .person-menue').open);
          await p.click('.nav-gross .person-menue > summary');
          await p.keyboard.press('Escape');
          const zuNachEscape = await p.evaluate(() => !document.querySelector('.nav-gross .person-menue').open);
          await p.click('.va-wechsler > summary');
          await p.mouse.click(20, h - 20);
          notiere(engine, breite, 'person-menue', 'Klick daneben und Escape schließen Personen-Menü und Wechsler', zuNachKlick && zuNachEscape && await p.evaluate(() => !document.querySelector('.va-wechsler').open));
          await p.click('.nav-gross .person-menue > summary');
          await p.click('.nav-gross .person-menue > summary');
          notiere(engine, breite, 'person-menue', 'Team-Bereich in der Leiste', await p.locator('.nav-gross > li > a[href="/team"]').count() === 1);
        }
        // Stehende Kopfleiste: Desktop bleibt oben, Handy blendet aus und zeigt „Menü“
        await p.goto(basis + '/');
        await p.evaluate(() => window.scrollTo(0, 900));
        await p.waitForTimeout(450);
        if (w >= 760) {
          notiere(engine, breite, 'kopf-scroll', 'Kopfleiste bleibt beim Scrollen sichtbar', await p.evaluate(() => { const n = document.querySelector('.nav-gross').getBoundingClientRect(), k = document.querySelector('.kopf-name').getBoundingClientRect(); return n.top >= 0 && n.bottom <= 70 && k.top >= 0 && k.height < 60; }) && await p.isVisible('.nav-gross'));
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-kopf-scroll.png`) });
        } else {
          notiere(engine, breite, 'kopf-scroll', 'Handy: Leiste weg, „Menü“-Knopf da', await p.evaluate(() => document.querySelector('header.kopf').getBoundingClientRect().bottom <= 1) && await p.isVisible('.kopf-menue-knopf'));
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-kopf-scroll.png`) });
          await p.click('.kopf-menue-knopf');
          await p.waitForTimeout(300);
          notiere(engine, breite, 'kopf-scroll', '„Menü“-Knopf öffnet das Menü', await p.evaluate(() => document.querySelector('details.menue').open) && await p.isVisible('.menue .nav-liste'));
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-kopf-scroll-menue.png`) });
          await p.evaluate(() => { document.querySelector('details.menue').open = false; });
        }
        // Mein Konto des Team-Kontos (ein Konto für alles, E-54) und Zwei-Faktor
        await pruefeSeite(p, fehler, engine, breite, 'team-mein-konto', basis + '/konto');
        notiere(engine, breite, 'team-mein-konto', 'Mein Konto nach Entwurf 7: Rolle, Einloggen und Sicherheit', await p.isVisible('.rechte-liste') && await p.isVisible('.pflicht-balken') && await p.isVisible('.sicherheit'));
        notiere(engine, breite, 'team-mein-konto', 'Team-Konto mit Zwei-Faktor, ohne Löschen', (await p.textContent('body')).includes('Team-Konto') && await p.locator('a[href="/konto/zweitfaktor"]').count() >= 1);
        await pruefeSeite(p, fehler, engine, breite, 'team-zweitfaktor', basis + '/konto/zweitfaktor');
      }

      // AP-5: ausgewählte Person, voller Termin, Person anlegen
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'team-person', basis + '/team/personen?a=' + vor.lea_id);
        // AP-24: Schublade rechts über der Liste, auf dem Handy über die ganze Breite
        const sb = await p.locator('.schublade').boundingBox();
        notiere(engine, breite, 'team-person', 'Schublade rechts, Liste dahinter', sb !== null && Math.abs(sb.x + sb.width - w) <= 2 && (w < 760 ? sb.width >= w - 2 : sb.width <= 602 && sb.x > 0) && await p.isVisible('.schublade-grund'),
          sb ? `${Math.round(sb.x)} + ${Math.round(sb.width)} / ${w}` : 'fehlt');
        // AP-24: gruppiert nach Workshop-Termin, Spalten je Breite
        await pruefeSeite(p, fehler, engine, breite, 'team-personen-termin', basis + '/team/personen?g=termin&o=t' + vor.voll_termin);
        const spalten = await p.locator('details[open] table.pz-tabelle thead th').evaluateAll(t => t.filter(e => e.getBoundingClientRect().width > 0).map(e => e.textContent));
        const erwartet = w < 760 ? ['Name', 'Workshops', 'Status'] : w < 1000 ? ['Name', 'Institution', 'Berufsgruppe', 'Workshops', 'Status'] : ['Name', 'Adresse', 'Institution', 'Berufsgruppe', 'Essen', 'Workshops', 'Status'];
        notiere(engine, breite, 'team-personen-termin', 'Spalten passend zur Breite, Gruppe offen', spalten.join() === erwartet.join(), spalten.join());
        await pruefeSeite(p, fehler, engine, breite, 'team-person-neu', basis + '/team/personen?neu=1');
        // AP-14 (B-2): Warte-Eintrag im Team-Modus als vorangekreuztes Kästchen
        wandaWartet(vor);
        await pruefeSeite(p, fehler, engine, breite, 'team-person-warte', basis + '/team/personen?a=' + vor.wanda_id);
        const twl = p.locator(`input[name="wl[]"][value="${vor.wanda_termin}"]`);
        notiere(engine, breite, 'team-person-warte', 'Team: Warte-Eintrag sichtbar und angekreuzt', await twl.count() === 1 && await twl.isChecked() && await p.locator('label.wl-zeile.an').isVisible());
        await pruefeSeite(p, fehler, engine, breite, 'team-termin', basis + '/team/workshops?t=' + vor.voll_termin);
        // AP-6: Mailing-Entwurf (Editor, Vorschau) und gesendetes Mailing (Archiv)
        await pruefeSeite(p, fehler, engine, breite, 'team-mailing-entwurf', basis + '/team/mailings?id=' + vor.mailing_entwurf);
        await pruefeSeite(p, fehler, engine, breite, 'team-mailing-gesendet', basis + '/team/mailings?id=' + vor.mailing_gesendet);
        // AP-7: öffentliche Newsletter-Seiten
        await pruefeSeite(p, fehler, engine, breite, 'newsletter', basis + '/newsletter');
        await pruefeSeite(p, fehler, engine, breite, 'newsletter-verwalten', basis + vor.nl_verwalten);
      }
      // Export (O-35): Knöpfe CSV, Excel, PDF; Dateien herunterladen und prüfen
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.goto(basis + '/team/statistik');
      notiere(engine, 'desktop-breit', 'team-statistik', 'E-119: Verlauf reicht über die ganze Breite bis heute',
        await p.evaluate(() => { const s = document.querySelector('.verlauf-svg'), l = s.querySelector('.verlauf-linie'); return Math.abs(l.getBBox().width - 600) < 1 && s.parentElement.textContent.includes('heute:'); }));
      notiere(engine, 'desktop-breit', 'team-statistik', 'Export: je Liste CSV, Excel, PDF (Newsletter ohne PDF)',
        await p.locator('.export-knoepfe a[href*="format=xlsx"]').count() === 7 && await p.locator('.export-knoepfe a[href*="format=pdf"]').count() === 6);
      for (const [art, endung, anfang] of [['teilnehmende', 'pdf', '%PDF-'], ['termine', 'pdf', '%PDF-'], ['wartelisten', 'pdf', '%PDF-'], ['essen', 'pdf', '%PDF-'], ['statistik', 'pdf', '%PDF-'], ['cme', 'xlsx', 'PK'], ['teilnehmende', 'xlsx', 'PK']]) {
        const [dl] = await Promise.all([p.waitForEvent('download'), p.click(`.export-knoepfe a[href*="art=${art}"][href*="format=${endung}"]`)]);
        const ziel = path.join(AUS, `${engine}-export-${art}.${endung}`);
        await dl.saveAs(ziel);
        const kopf = fs.readFileSync(ziel).subarray(0, 5).toString('latin1');
        notiere(engine, 'desktop-breit', 'team-statistik', `Export ${art} als ${endung}`, kopf.startsWith(anfang) && dl.suggestedFilename().endsWith('.' + endung), dl.suggestedFilename());
      }
      await p.goto(basis + '/team/workshops?t=' + vor.voll_termin);
      {
        const [dl] = await Promise.all([p.waitForEvent('download'), p.click('.export-knoepfe a[href*="format=pdf"]')]);
        const ziel = path.join(AUS, `${engine}-export-termin.pdf`);
        await dl.saveAs(ziel);
        notiere(engine, 'desktop-breit', 'team-termin', 'Liste des Termins als PDF', fs.readFileSync(ziel).subarray(0, 5).toString('latin1') === '%PDF-');
      }
      // AP-10: Teilnahme – nicht erschienen eintragen, Listen und Vorschau als PDF
      await p.setViewportSize({ width: 390, height: 844 });
      await p.goto(basis + '/team/teilnahme');
      notiere(engine, 'handy', 'team-teilnahme', 'Paula: Workshop „nicht erschienen“ aus dem Datensatz', (await p.textContent('#a' + vor.paula_id)).includes('nicht erschienen'));
      await Promise.all([p.waitForNavigation(), p.click('#a' + vor.lea_id + ' td[data-label="Symposium"] button')]);
      notiere(engine, 'handy', 'team-teilnahme', 'Lea als nicht erschienen eintragen (Handy)', (await p.textContent('#a' + vor.lea_id)).includes('keins (nicht erschienen)'));
      await pruefeSeite(p, fehler, engine, 'handy', 'team-teilnahme-fehlt', null);
      await Promise.all([p.waitForNavigation(), p.click('#a' + vor.lea_id + ' td[data-label="Symposium"] button')]);
      notiere(engine, 'handy', 'team-teilnahme', 'Doch da', (await p.textContent('#a' + vor.lea_id)).includes('freigeschaltet'));
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.goto(basis + '/team/teilnahme');
      for (const [liste, sort] of [['alle', 'vorname'], ['aerzte', 'nachname']]) {
        await p.selectOption('#liste', liste);
        await p.selectOption('#sort', sort);
        const [dl] = await Promise.all([p.waitForEvent('download'), p.click('form[action="/team/teilnahme/liste"] button')]);
        const ziel = path.join(AUS, `${engine}-unterschriften-${liste}.pdf`);
        await dl.saveAs(ziel);
        notiere(engine, 'desktop-breit', 'team-teilnahme', `Unterschriftenliste ${liste} als PDF`, fs.readFileSync(ziel).subarray(0, 5).toString('latin1') === '%PDF-');
      }
      notiere(engine, 'desktop-breit', 'team-teilnahme', 'Unterschrift sichtbar, Freischalten erst ab dem Veranstaltungstag', await p.isVisible('img.unterschrift-bild') && (await p.textContent('#zertifikat')).includes('ab dem Veranstaltungstag'));
      {
        const r = await p.request.get(basis + '/team/teilnahme/zertifikat?beispiel=1');
        notiere(engine, 'desktop-breit', 'team-teilnahme', 'Vorschau mit Beispiel (PDF)', r.ok() && (await r.body()).subarray(0, 5).toString('latin1') === '%PDF-');
      }
      // Mailings: Empfängerart Newsletter blendet die Listen ein
      await p.goto(basis + '/team/mailings?neu=1');
      notiere(engine, 'desktop-breit', 'team-mailing-neu', 'Listen erst bei „Newsletter-Listen“', !await p.isVisible('.rm-listen'));
      await p.check('input[name=art][value=newsletter]');
      await p.check('.rm-listen input[name="listen[]"] >> nth=0');
      await p.waitForTimeout(500);
      notiere(engine, 'desktop-breit', 'team-mailing-neu', 'Newsletter: Listen sichtbar, Zahl der Abonnierenden', await p.isVisible('.rm-listen') && !await p.isVisible('#auswahl') && Number(await p.textContent('#rm-zahl')) >= 1, await p.textContent('#rm-zahl'));
      // AP-19: Zielgruppe nur mit der Dachmarke; Klinik zählt nur Nina
      await p.uncheck('.rm-listen input[name="listen[]"] >> nth=0');
      const zielVorher = await p.isVisible('#nl_ziel');
      await p.check('.rm-listen input[data-dachmarke]');
      await p.selectOption('#nl_ziel', 'klinik');
      await p.waitForTimeout(500);
      notiere(engine, 'desktop-breit', 'team-mailing-neu', 'Zielgruppe erst mit der Dachmarke, Zahl je Zielgruppe', !zielVorher && await p.isVisible('#nl_ziel') && await p.textContent('#rm-zahl') === '1', await p.textContent('#rm-zahl'));
      // Mailings: Editor bedienen (Desktop)
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.goto(basis + '/team/mailings?id=' + vor.mailing_entwurf);
      // Schnell umgestellt: Die verspätete Antwort auf eine frühere Auswahl darf Zahl und Liste nicht überschreiben
      const auswahlVorher = await p.inputValue('#auswahl');
      const zahlVorher = await p.textContent('#rm-zahl');
      const anders = (await p.locator('#auswahl option').evaluateAll(o => o.map(x => x.value))).filter(x => x !== auswahlVorher).pop();
      let ersteAntwort = true; let spaetDa;
      const spaet = new Promise(ok => { spaetDa = ok; });
      await p.route('**/team/mailings/empfaenger*', async r => {
        if (!ersteAntwort) return r.continue();
        ersteAntwort = false;
        await new Promise(ok => setTimeout(ok, 700));
        await r.fulfill({ json: { ok: true, zahl: 987, namen: ['Veraltet'] } });
        spaetDa();
      });
      await p.selectOption('#auswahl', anders);
      await p.selectOption('#auswahl', auswahlVorher);
      await spaet;
      await p.waitForTimeout(200);
      await p.unroute('**/team/mailings/empfaenger*');
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Empfängerzahl gehört zur letzten Auswahl', await p.textContent('#rm-zahl') === zahlVorher && !(await p.textContent('#rm-liste')).includes('Veraltet'), await p.textContent('#rm-zahl'));
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Schreibfeld statt HTML-Feld', await p.isVisible('#rm-html-feld') && !await p.isVisible('#rm-html') && await p.isVisible(RM_LEISTE));
      const vorschau = p.frameLocator('iframe.ml-vorschau-frame');
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Vorschau: Zeile mit Von, An und Betreff (O-59)', /^\s*Von: .+ · An: .+/.test(await vorschau.locator('body > div').first().textContent({ timeout: 5000 }).catch(() => '')) && await vorschau.locator('body > div strong').first().isVisible());
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Vorschau mit Name und Bild', (await vorschau.locator('body').textContent({ timeout: 5000 }).catch(() => '')).includes('Hallo Lea') && await vorschau.locator('img[alt=Lageplan]').evaluate(i => i.complete && i.naturalWidth > 0).catch(() => false));
      await p.click('#rm-html-feld p:last-child');
      await p.keyboard.press('End');
      await p.click(RM_LEISTE + ' [data-platzhalter="{nachname}"]');
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Platzhalter eingefügt', (await p.textContent('#rm-html-feld')).includes('{nachname}'));
      await p.click(RM_LEISTE + ' [data-befehl=knopf]');
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Knopf-Dialog öffnet', await p.isVisible(RM_FELD + ' .rm-dialog'));
      await p.locator(RM_FELD + ' .rm-dialog input[type=text]').nth(0).fill('Programm ' + engine);
      await p.locator(RM_FELD + ' .rm-dialog input[type=text]').nth(1).fill('https://example.org/programm');
      await p.click(RM_FELD + ' .rm-dialog [data-ok]');
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Knopf eingefügt', await p.locator('#rm-html-feld a.knopf', { hasText: 'Programm ' + engine }).count() === 1);
      await p.setInputFiles(RM_FELD + ' input[type=file][aria-label="Bild hochladen"]', { name: 'test.png', mimeType: 'image/png', buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAACgAAAAUCAIAAABwJOjsAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAJ0lEQVRIiWPc0vOfYSAA04DYOmrxqMWjFo9aPGrxqMWjFo9aPCAAAP6CAmf8hOaeAAAAAElFTkSuQmCC', 'base64') });
      await p.waitForFunction(() => document.querySelectorAll('#rm-html-feld img').length >= 2, null, { timeout: 8000 }).catch(() => {});
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Bild hochgeladen und eingefügt', await p.locator('#rm-html-feld img').count() >= 2, await p.textContent(RM_FELD + ' .editor-status'));
      await p.click(RM_LEISTE + ' [data-befehl=html]');
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'HTML-Ansicht', await p.isVisible('#rm-html') && (await p.inputValue('#rm-html')).includes('class="knopf"'));
      await p.click(RM_LEISTE + ' [data-befehl=html]');
      await p.selectOption('#berufsgruppe', 'ÄrztIn');
      await p.waitForFunction(() => document.getElementById('rm-senden').textContent.trim() !== '', null, { timeout: 3000 }).catch(() => {});
      await p.waitForTimeout(400);
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Empfängerzahl folgt der Auswahl', (await p.textContent('#rm-zahl')).trim() === '1' && (await p.textContent('#rm-senden')).includes('An 1 senden'), await p.textContent('#rm-zahl'));
      await p.selectOption('#berufsgruppe', '');
      await Promise.all([p.waitForNavigation(), p.click('button[value=speichern]')]);
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Entwurf gespeichert, Vorschau zeigt Knopf', (await p.textContent('.meldung')).includes('gespeichert') && (await vorschau.locator('body').textContent({ timeout: 5000 }).catch(() => '')).includes('Programm ' + engine));
      await p.click('#rm-senden');
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Senden fragt im Dialog (grün)', await p.isVisible('dialog.dlg-bestaetigen[open] button[value=senden]'));
      await p.waitForTimeout(400);
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-dialog-senden.png`) });
      await p.keyboard.press('Escape');
      await p.click('button[data-breite=desktop]');
      notiere(engine, 'desktop-breit', 'team-mailing-entwurf', 'Vorschau Desktop-Breite', (await p.getAttribute('#rm-vorschau', 'class')).includes('desktop'));
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.goto(basis + '/team/personen');
      await p.fill('#suche', 'paula'); await Promise.all([p.waitForNavigation(), p.click('.filterzeile button[type=submit]')]);
      notiere(engine, 'desktop-breit', 'team-personen', 'Suche findet Paula', (await p.locator('table.personen tbody tr').count()) === 1 && (await p.textContent('table.personen')).includes('Paula Probe'));
      await Promise.all([p.waitForNavigation(), p.click('table.personen a:has-text("Paula Probe")')]);
      notiere(engine, 'desktop-breit', 'team-personen', 'Auswahl zeigt Angebot und Aktionen', (await p.textContent('.detail')).includes('Platzangebot') && await p.isVisible('.detail button:has-text("Platz geben")'));
      // AP-24: Escape schließt die Schublade, die Gruppe der Person bleibt offen
      await Promise.all([p.waitForNavigation(), p.keyboard.press('Escape')]);
      const nachZu = new URL(p.url());
      notiere(engine, 'desktop-breit', 'team-personen', 'Escape schließt die Schublade, Gruppe offen', !nachZu.searchParams.has('a') && nachZu.searchParams.has('o') && nachZu.hash === '#p-anm-' + vor.paula_id
        && await p.locator('.schublade').count() === 0 && await p.locator('details.pz-gruppe[open] tr#p-anm-' + vor.paula_id).count() === 1, p.url());
      // AP-24: „Gruppieren nach“ schickt sofort ab; Kachel filtert
      await p.goto(basis + '/team/personen');
      notiere(engine, 'desktop-breit', 'team-personen', 'Gruppen anfangs zu', await p.locator('details.pz-gruppe').count() >= 2 && await p.locator('details.pz-gruppe[open]').count() === 0);
      // E-118: Balken und Zahl stehen in allen Gruppen an derselben Stelle, in jeder Gruppierung und Breite
      for (const g of ['status', 'termin', 'beruf', 'institution']) {
        await p.goto(basis + '/team/personen?g=' + g);
        for (const breite of [1440, 1024, 768, 390]) {
          await p.setViewportSize({ width: breite, height: 900 });
          const lage = await p.evaluate(() => Array.from(document.querySelectorAll('.pz-gruppe > summary')).map((s) => {
            const b = s.querySelector('.pz-balken').getBoundingClientRect(); const z = s.querySelector('.pz-zahl');
            return [b.left, b.width, z.getBoundingClientRect().left].map(Math.round).join('/') + (z.scrollWidth > z.clientWidth + 1 ? ' zu breit' : '');
          }));
          notiere(engine, 'desktop-breit', 'team-personen', `Balken gleich (${g}, ${breite} px)`, lage.length >= 2 && new Set(lage).size === 1 && !lage[0].includes('zu breit'), lage.join(' | '));
          if (breite === 1440 || breite === 390) { await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-personen-${g}.png`) }); }
        }
      }
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.goto(basis + '/team/personen');
      await Promise.all([p.waitForNavigation(), p.selectOption('#gruppe', 'beruf')]);
      notiere(engine, 'desktop-breit', 'team-personen', 'Gruppieren nach Berufsgruppe ohne Knopf', new URL(p.url()).searchParams.get('g') === 'beruf' && (await p.textContent('.pz-gruppen')).includes('ÄrztIn'));
      await Promise.all([p.waitForNavigation(), p.click('.kachel:has-text("Mail nicht bestätigt") a')]);
      notiere(engine, 'desktop-breit', 'team-personen', 'Kachel „Mail nicht bestätigt“ filtert, Gruppen offen', new URL(p.url()).searchParams.get('f') === 'unbestaetigt' && new URL(p.url()).searchParams.get('g') === 'beruf'
        && (await p.textContent('.pz-gruppen')).includes('Tom Test') && !(await p.textContent('.pz-gruppen')).includes('Lea Beispiel') && await p.locator('details.pz-gruppe:not([open])').count() === 0);
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-team-personen-gefiltert.png`), fullPage: true });

      // AP-30: unbestätigte Anmeldung – Bestätigungsmail erneut, Adresse berichtigen, von Hand bestätigen (jeweils bis zur Mail)
      const offen = vor.offen[satz(engine)];
      const offenAlt = `${offen.vorname.toLowerCase()}@example.org`, offenNeu = `${offen.vorname.toLowerCase()}.neu@example.org`;
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'team-person-unbestaetigt', basis + '/team/personen?a=' + offen.id);
        notiere(engine, breite, 'team-person-unbestaetigt', 'Unbestätigt: Frist und zwei Knöpfe, Platz nur reserviert', (await p.textContent('.detail')).includes('Noch nicht bestätigt')
          && await p.isVisible('.detail button:has-text("Bestätigungsmail erneut")') && await p.isVisible('.detail summary:has-text("Von Hand bestätigen"), .detail button:has-text("Von Hand bestätigen")')
          && (await p.textContent('.detail')).includes('reserviert, noch nicht bestätigt'));
      }
      await Promise.all([p.waitForNavigation(), p.click('.detail button:has-text("Bestätigungsmail erneut")')]);
      const offenLink = await mailSuchen(p, vor, offenAlt, /\/link\?t=[A-Za-z0-9_-]{43}/);
      notiere(engine, 'desktop-breit', 'team-person-unbestaetigt', 'Bestätigungsmail erneut: Meldung und Mail mit Link', (await p.textContent('.meldung')).includes('noch einmal unterwegs') && offenLink !== '');
      await p.fill('.detail input[name=email]', offenNeu);
      await Promise.all([p.waitForNavigation(), p.click('.detail button:has-text("Speichern")')]);
      notiere(engine, 'desktop-breit', 'team-person-unbestaetigt', 'Adresse berichtigt: neuer Bestätigungslink an die richtige Adresse', (await p.textContent('.meldung')).includes('neuer Bestätigungslink')
        && (await mailSuchen(p, vor, offenNeu, /\/link\?t=[A-Za-z0-9_-]{43}/)) !== '', await p.textContent('.meldung'));
      await p.click('.detail summary:has-text("Von Hand bestätigen"), .detail button:has-text("Von Hand bestätigen")');
      notiere(engine, 'desktop-breit', 'team-person-unbestaetigt', 'Von Hand bestätigen fragt im Dialog (grün) mit der Adresse', await p.isVisible('dialog.dlg-bestaetigen[open]') && (await p.textContent('dialog[open]')).includes(offenNeu));
      await p.waitForTimeout(400);
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-dialog-bestaetigen.png`) });
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, bestätigen")')]);
      notiere(engine, 'desktop-breit', 'team-person-unbestaetigt', 'Von Hand bestätigt: Meldung, Mail, keine Knöpfe mehr', (await p.textContent('.meldung')).includes('Anmeldung bestätigt') && !(await p.textContent('.detail')).includes('Noch nicht bestätigt')
        && (await mailSuchen(p, vor, offenNeu, /Platz best.{1,4}tigt/)) !== '');

      // Programm: Punkt bearbeiten (Formular, Termine), Dozierende, Vorschau in allen Breiten
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await p.goto(basis + '/team/programm');
        // AP-25 (E-89): Spalten der Liste je Breite (auf dem Handy steht der Status unter dem Titel)
        const pgSpalten = await p.locator('.pg-kopf > span').evaluateAll(t => t.filter(e => e.getBoundingClientRect().width > 0 && e.textContent).map(e => e.textContent));
        const pgErwartet = w < 760 ? ['Zeit', 'Titel'] : w < 1000 ? ['Zeit', 'Titel', 'Plätze', 'Status'] : ['Zeit', 'Titel', 'Ort', 'Dozierende', 'Plätze', 'Status'];
        notiere(engine, breite, 'team-programm', 'Liste: Spalten passend zur Breite', pgSpalten.join() === pgErwartet.join(), pgSpalten.join());
        await p.click('.pg-link:has-text("Atemweg")');
        await p.waitForLoadState('load');
        // AP-25: Bearbeiten in der Schublade; AP-31: Vorschau (Code der Startseite) über den Umschalter im Kopf
        notiere(engine, breite, 'team-programm-workshop', 'Zuerst das Formular, Vorschau zu, „Weitere Angaben“ mit den gesetzten Werten', await p.isVisible('#pg-titel') && !await p.isVisible('iframe[name="pg-vorschau"]') && !await p.isVisible('#pg-kuerzel')
          && (await p.textContent('#pg-mehr-text')).startsWith('Workshop · Kürzel WS 01 · Block'), await p.textContent('#pg-mehr-text'));
        await p.click('[data-ansicht="vorschau"]');
        const vorschauDa = await imRahmen(p, 'iframe[name="pg-vorschau"]', '.popup-statisch .titel', 'Atemweg');
        notiere(engine, breite, 'team-programm-workshop', 'Schublade mit Vorschau (Block und Popup)', await p.isVisible('.schublade.breit') && vorschauDa && await imRahmen(p, 'iframe[name="pg-vorschau"]', '.wsblock', 'Workshops und offene Stationen'));
        const skala = await p.frameLocator('iframe[name="pg-vorschau"]').locator('.gantt-wrap').evaluate(g => ({ raster: g.getBoundingClientRect().height > 0, skala: g.querySelector('.skala span').getBoundingClientRect().height > 0 }));
        notiere(engine, breite, 'team-programm-workshop', 'Vorschau: Uhrzeiten über dem Zeitraster', !skala.raster || skala.skala, JSON.stringify(skala));
        await p.waitForTimeout(300);
        const rahmenHoehe = await p.locator('iframe[name="pg-vorschau"]').evaluate(f => [f.clientHeight, f.contentDocument.documentElement.scrollHeight]);
        notiere(engine, breite, 'team-programm-workshop', 'Vorschau ganz zu sehen, Formular zu', rahmenHoehe[0] >= rahmenHoehe[1] && !await p.isVisible('#pg-titel'), rahmenHoehe.join('/'));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-programmpunkt-vorschau.png`) });
        await p.click('[data-ansicht="formular"]');
        await p.click('.pg-mehr > summary');
        await pruefeSeite(p, fehler, engine, breite, 'team-programm-workshop', null);
        // AP-31: Knopfzeile bleibt beim Scrollen stehen; auf dem Handy steht Löschen am Ende des Formulars
        const zeileY = () => p.locator('.schublade > .knopfzeile').boundingBox();
        await p.locator('.schublade .rollt').evaluate(e => { e.scrollTop = 0; });
        const oben = await zeileY();
        await p.locator('.schublade .rollt').evaluate(e => { e.scrollTop = e.scrollHeight; });
        const unten = await zeileY();
        notiere(engine, breite, 'team-programm-workshop', 'Knopfzeile steht fest am unteren Rand', oben.y === unten.y && Math.abs(oben.y + oben.height - h) <= 1 && await p.isVisible('#pg-loeschen') === (w >= 760) && await p.isVisible('#pg-loeschen-unten') === (w < 760), JSON.stringify([oben, unten]));
        const pgStand = () => p.textContent('.schublade .knopfzeile-stand');
        const standVorher = await pgStand();
        const vorher = await p.locator('#pg-termine tr').count();
        await p.click('#pg-termin-neu');
        await p.locator('#pg-termine tr').first().locator('[data-duplizieren]').click();
        const nachher = await p.locator('#pg-termine tr').count();
        const dup = await p.locator('#pg-termine tr').last().locator('[name="t_beginn[]"]').inputValue();
        const anschluss = await p.locator('#pg-termine tr').nth(vorher).locator('input:not([type=hidden]):not([type=checkbox])').evaluateAll(f => f.map(e => e.value).join());
        notiere(engine, breite, 'team-programm-workshop', 'Termin hinzufügen (im Anschluss an den letzten) und Duplizieren (Anschluss 20:15), keine leere Zeile', nachher === vorher + 2 && dup === '20:15' && /^21:15,22:00,\d+$/.test(anschluss), `${vorher}→${nachher}, ${dup}, ${anschluss}`);
        // Neue Zeilen lassen sich entfernen; Dozierende je Termin (Rückmeldung 2026-10-30)
        await p.locator('#pg-termine tr').last().locator('[data-entfernen]').click();
        notiere(engine, breite, 'team-programm-workshop', 'Neue Termin-Zeile entfernen', await p.locator('#pg-termine tr').count() === nachher - 1);
        // AP-31: neue Termin-Zeile zählt als Änderung, wieder entfernt nicht mehr; der Editor ebenso; Schließen fragt nach
        const standMit = await pgStand();
        await p.locator('#pg-termine tr').last().locator('[data-entfernen]').click();
        await p.waitForTimeout(100);
        const standOhne = await pgStand();
        await p.locator('#pg-beschreibung-feld').click();
        await p.keyboard.type('x');
        await p.waitForTimeout(300);
        const standEditor = await pgStand();
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-programmpunkt-ungespeichert.png`) });
        notiere(engine, breite, 'team-programm-workshop', '„Noch nicht gespeichert“ bei neuem Termin und im Editor', standVorher === '' && standMit === 'Noch nicht gespeichert' && standOhne === '' && standEditor === 'Noch nicht gespeichert', JSON.stringify([standVorher, standMit, standOhne, standEditor]));
        const adresse = p.url();
        for (const weg of ['.schublade .knopfzeile a', '.schublade-kopf a']) {
          await p.click(weg);
          notiere(engine, breite, 'team-programm-workshop', 'Schließen mit Änderungen fragt nach: ' + weg, await p.isVisible('dialog.dlg[open]:has-text("Änderungen verwerfen?")') && p.url() === adresse);
          await p.click('dialog.dlg[open] button:has-text("Weiter bearbeiten")');
        }
        notiere(engine, breite, 'team-programm-workshop', 'Zweiter Termin mit abweichenden Dozierenden', ((await p.locator('#pg-termine tr').nth(1).locator('.t-doz summary').textContent()) || '').includes('Erika Muster')
          && ((await p.locator('#pg-termine tr').nth(0).locator('.t-doz summary').textContent()) || '').includes('wie Workshop'));
        await pruefeSeite(p, fehler, engine, breite, 'team-dozierende', basis + '/team/dozierende?id=1');
        // AP-25: Dozierende in der Schublade mit Vorschau, die dem Tippen folgt
        await p.fill('#d-funktion', 'Funktion ' + breite);
        notiere(engine, breite, 'team-dozierende', 'Vorschau folgt dem Tippen', await imRahmen(p, 'iframe[name="doz-vorschau"]', '.doz', 'Funktion ' + breite));
        await pruefeSeite(p, fehler, engine, breite, 'team-dozierende-liste', basis + '/team/dozierende');
        notiere(engine, breite, 'team-dozierende-liste', 'Tabelle mit Programmpunkten', await p.locator('table.doz-tabelle tbody tr').count() >= 2 && await p.locator('.doz-punkte .format').count() >= 3);
        await pruefeSeite(p, fehler, engine, breite, 'team-programm-vorschau', basis + '/team/programm/vorschau');
      }
      // Neuer Punkt ohne Uhrzeit, dann an seine Stelle ziehen (Desktop)
      await p.setViewportSize({ width: 1440, height: 900 });
      // AP-31: „+ Programmpunkt“ fragt zuerst nach der Art, auf jeder Breite
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await p.goto(basis + '/team/programm');
        await Promise.all([p.waitForNavigation(), p.click('.filterzeile a:has-text("+ Programmpunkt")')]);
        notiere(engine, breite, 'team-programm-neu', 'Neu: zuerst die Art wählen (7 Arten)', await p.locator('.schublade .pg-arten a').count() === 7 && await p.locator('#pg-formular').count() === 0);
        await pruefeSeite(p, fehler, engine, breite, 'team-programm-neu', null);
      }
      await p.setViewportSize({ width: 1440, height: 900 });
      await Promise.all([p.waitForNavigation(), p.click('.pg-arten a:has-text("Workshop"):has-text("Anmeldung")')]);
      notiere(engine, 'desktop-breit', 'team-programm', 'Neuer Workshop: eine leere Termin-Zeile, nichts geändert', await p.locator('#pg-termine tr').count() === 1 && await p.textContent('.schublade .knopfzeile-stand') === '' && !await p.isVisible('#pg-beginn'));
      // Gespeicherter Termin ohne Buchung: „Entfernen“ streicht durch, „Rückgängig“ nimmt es zurück, gelöscht beim Speichern; gebuchte haben kein „Entfernen“
      await p.fill('#pg-titel', 'Termine ' + engine);
      for (const [i, wert] of ['22:00', '22:20', '5'].entries()) { await p.locator('#pg-termine tr input:not([type=hidden]):not([type=checkbox])').nth(i).fill(wert); }
      await p.click('#pg-termin-neu');
      await Promise.all([p.waitForNavigation(), p.click('.schublade .knopfzeile button[type=submit]')]);
      const zweiter = p.locator('#pg-termine tr').nth(1);
      await zweiter.locator('[data-entfernen]').click();
      const durch = await zweiter.evaluate(z => z.classList.contains('weg')) && await p.textContent('.schublade .knopfzeile-stand') === 'Noch nicht gespeichert';
      await p.screenshot({ path: path.join(AUS, `${engine}-termin-entfernt.png`) });
      await zweiter.locator('button:has-text("Rückgängig")').click();
      await p.waitForTimeout(100);
      const zurueck = !await zweiter.evaluate(z => z.classList.contains('weg')) && await p.textContent('.schublade .knopfzeile-stand') === '';
      await zweiter.locator('[data-entfernen]').click();
      await Promise.all([p.waitForNavigation(), p.click('.schublade .knopfzeile button[type=submit]')]);
      notiere(engine, 'desktop-breit', 'team-programm', 'Termin entfernen: durchgestrichen, Rückgängig, weg nach dem Speichern', durch && zurueck && await p.locator('#pg-termine tr').count() === 1, `${durch} ${zurueck}`);
      await p.goto(basis + '/team/programm');
      await Promise.all([p.waitForNavigation(), p.click('.pg-link:has-text("Atemweg")')]);
      const gebucht = await p.locator('#pg-termine tr').evaluateAll(z => z.map(r => [Number(r.querySelector('.n').textContent) > 0, !!r.querySelector('[data-entfernen]')]));
      notiere(engine, 'desktop-breit', 'team-programm', 'Termin mit vergebenen Plätzen: kein „Entfernen“', gebucht.some(g => g[0]) && gebucht.every(g => g[0] !== g[1]), JSON.stringify(gebucht));
      await p.goto(basis + '/team/programm?neu=vortrag');
      await p.click('.pg-mehr > summary');
      await p.selectOption('#pg-typ', 'pause');
      notiere(engine, 'desktop-breit', 'team-programm', 'Typwechsel blendet Felder aus', !await p.isVisible('#pg-kuerzel') && !await p.isVisible('#pg-bring'));
      await p.click('[data-ansicht="vorschau"]');
      await p.click('[data-ansicht="formular"]');
      await p.fill('#pg-titel', 'Pause ' + engine);
      await p.click('[data-ansicht="vorschau"]');
      notiere(engine, 'desktop-breit', 'team-programm', 'Vorschau zeigt den Stand vor dem Speichern (neuer Punkt)', await imRahmen(p, 'iframe[name="pg-vorschau"]', '.pp', 'Pause ' + engine));
      await p.click('.schublade .knopfzeile button[type=submit]');
      await p.waitForLoadState('load');
      // Nach dem Speichern bleibt die Schublade offen (wie bei Personen); zum Ziehen zurück zur Liste
      notiere(engine, 'desktop-breit', 'team-programm', 'Nach dem Speichern: Schublade mit dem neuen Punkt', await p.isVisible('.schublade #pg-formular') && (await p.inputValue('#pg-titel')) === 'Pause ' + engine);
      await p.goto(basis + '/team/programm');
      const neuZeile = p.locator('.pg-zeile.pg-neu-punkt', { hasText: 'Pause ' + engine });
      notiere(engine, 'desktop-breit', 'team-programm', 'neuer Punkt oben hervorgehoben', await neuZeile.count() === 1);
      const zielZeile = p.locator('.pg-zeile', { hasText: 'Fall #1' }).first();
      // Ziehen mit der Maus (Zeiger-Ereignisse, in allen drei Engines echt); untere Hälfte: nach Fall #1 einfügen
      await p.setViewportSize({ width: 1440, height: 1800 });
      await Promise.all([p.waitForNavigation(), ziehen(p, neuZeile.locator('.griff'), zielZeile, 0.85, async () => {
        notiere(engine, 'desktop-breit', 'team-programm', 'Einfügelinie beim Ziehen sichtbar', await p.locator('li.ziel-nach').count() === 1);
      })]);
      await p.waitForLoadState('load');
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-team-programm-gezogen.png`), fullPage: true });
      notiere(engine, 'desktop-breit', 'team-programm', 'Ziehen schlägt Uhrzeit vor (19:15–19:45)', (await p.textContent('body')).includes('Neue Uhrzeit vorgeschlagen: 19:15–19:45') && (await p.textContent('body')).includes('2 Punkte rücken dahinter nach hinten'),
        (await p.locator('.meldung').allTextContents()).join(' | ') + ' ' + p.url());
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.click('.entwurf-banner button:has-text("Verwerfen")');
      notiere(engine, 'desktop-breit', 'team-programm', 'Verwerfen fragt im einheitlichen Dialog (rot)', await p.isVisible('dialog.dlg-gefahr[open]'));
      await p.waitForTimeout(400);
      const dlgBox = await p.locator('dialog[open]').boundingBox();
      const fensterH = p.viewportSize().height;
      notiere(engine, 'desktop-breit', 'team-programm', 'Dialog mittig im Fenster', dlgBox !== null && Math.abs((dlgBox.y + dlgBox.height / 2) - fensterH / 2) < 40, JSON.stringify(dlgBox) + ' / ' + fensterH);
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-dialog-verwerfen.png`) });
      await p.click('dialog[open] button:has-text("Ja, verwerfen")');
      await p.waitForLoadState('load');
      notiere(engine, 'desktop-breit', 'team-programm', 'Verwerfen über den Banner', (await p.textContent('body')).includes('Verworfen'));

      // E-111: Angaben zu Dozierenden geändert – Band mit Grund oben auf „Dozierende“, Verwerfen warnt; danach zurück
      await p.goto(basis + '/team/dozierende?id=1');
      await p.fill('#d-funktion', 'Neue Funktion ' + engine);
      await Promise.all([p.waitForNavigation(), p.click('.schublade button:has-text("Speichern")')]);
      notiere(engine, 'desktop-breit', 'team-dozierende-band', 'Gespeichert, noch nicht veröffentlicht', (await p.textContent('.schublade .meldung')).includes('noch nicht veröffentlicht'));
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'team-dozierende-band', basis + '/team/dozierende');
        notiere(engine, breite, 'team-dozierende-band', 'Band nennt die Person', /Angaben zu Dozierenden sind geändert: .+\(.*VT 01/.test(await p.textContent('.entwurf-banner')));
        await p.click('.entwurf-banner button:has-text("Verwerfen")');
        notiere(engine, breite, 'team-dozierende-band', 'Verwerfen warnt vor dem Verlust der Angaben', (await p.textContent('dialog.dlg-gefahr[open]')).includes('Auch neue Angaben zu Dozierenden gehen verloren'));
        await p.waitForTimeout(400);
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-dialog-dozierende-verwerfen.png`) });
        await p.keyboard.press('Escape');
      }
      await p.setViewportSize({ width: 1440, height: 900 });
      await Promise.all([p.waitForNavigation(), p.click('.entwurf-banner button:has-text("Jetzt veröffentlichen")')]);
      notiere(engine, 'desktop-breit', 'team-dozierende-band', 'Veröffentlichen führt zurück zu „Dozierende“, Band weg', p.url().endsWith('/team/dozierende') && await p.locator('.entwurf-banner').count() === 0 && (await p.textContent('.meldung')).includes('Veröffentlicht'), p.url());

      // Station auf die Mitte des Workshop-Blocks ziehen: zuordnen (Rückmeldung 2026-10-30), auf dem Handy mit dem Finger
      await p.setViewportSize({ width: 390, height: 844 });
      await p.goto(basis + '/team/programm');
      const stationVorher = await p.locator('.pg-kinder .pg-zeile[data-typ="station"]').count();
      await p.locator('.pg-zeile.block').first().scrollIntoViewIfNeeded();
      await Promise.all([p.waitForNavigation(), p.evaluate(() => {
        // Finger: Zeiger-Ereignisse mit pointerType "touch" (Playwright kann Finger-Ziehen nicht selbst auslösen)
        const griff = document.querySelector('.pg-zeile[data-typ="station"] .griff');
        const ziel = document.querySelector('.pg-zeile.block');
        const g = griff.getBoundingClientRect(), r = ziel.getBoundingClientRect();
        const ev = (typ, el, x, y) => el.dispatchEvent(new PointerEvent(typ, { bubbles: true, cancelable: true, pointerId: 7, pointerType: 'touch', isPrimary: true, clientX: x, clientY: y, button: 0 }));
        ev('pointerdown', griff, g.left + 4, g.top + 4);
        ev('pointermove', griff, r.left + 40, r.top + r.height / 2);
        ev('pointerup', griff, r.left + 40, r.top + r.height / 2);
      })]);
      await p.setViewportSize({ width: 1440, height: 900 });
      notiere(engine, 'handy', 'team-programm', 'Station mit dem Finger auf den Block gezogen: zugeordnet', (await p.textContent('body')).includes('Zugeordnet') && await p.locator('.pg-kinder .pg-zeile[data-typ="station"]').count() >= stationVorher, `${stationVorher}`);
      await p.click('.entwurf-banner button:has-text("Verwerfen")');
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, verwerfen")')]);

      // AP-30 (E-99): gebuchten Workshop verlegen – Dialog mit Betroffenen und Überschneidung, Mail; danach zurück ohne Mail
      const verlegt = vor.verlegt[satz(engine)];
      const verlegen = async (beginn, ende) => {
        await p.goto(basis + '/team/programm');
        await Promise.all([p.waitForNavigation(), p.click('.pg-link:has-text("Atemweg")')]);
        await p.locator('#pg-termine tr').nth(1).locator('[name="t_beginn[]"]').fill(beginn);
        await p.locator('#pg-termine tr').nth(1).locator('[name="t_ende[]"]').fill(ende);
        await Promise.all([p.waitForNavigation(), p.click('.schublade .knopfzeile button[type=submit]')]);
        await p.goto(basis + '/team/programm');
      };
      await verlegen('20:10', '20:55');
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await p.goto(basis + '/team/programm');
        await p.click('.entwurf-banner summary:has-text("Jetzt veröffentlichen"), .entwurf-banner button:has-text("Jetzt veröffentlichen")');
        const dlg = await p.isVisible('dialog.dlg-bestaetigen[open]') ? await p.textContent('dialog[open]') : '';
        notiere(engine, breite, 'team-programm-neue-zeit', 'Dialog: neue und alte Uhrzeit, Überschneidung, Mail vorausgewählt', dlg.includes('Neue Uhrzeiten veröffentlichen?') && /20:10–20:55 statt 20:30–21:15 \(\d+ Personen\)/.test(dlg)
          && dlg.includes('überschneiden sich') && dlg.includes(verlegt.vorname) && await p.isChecked('dialog[open] input[name=mail]'), dlg.slice(0, 300));
        await p.waitForTimeout(400);
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-dialog-neue-zeit.png`) });
        await p.keyboard.press('Escape');
      }
      await p.click('.entwurf-banner summary:has-text("Jetzt veröffentlichen"), .entwurf-banner button:has-text("Jetzt veröffentlichen")');
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, veröffentlichen")')]);
      notiere(engine, 'desktop-breit', 'team-programm-neue-zeit', 'Veröffentlicht, Mail an die Betroffenen mit Hinweis auf die Überschneidung', /\d+ Personen bekommen eine Mail zur neuen Uhrzeit/.test(await p.textContent('.meldung'))
        && (await mailSuchen(p, vor, verlegt.vorname.toLowerCase() + '@example.org', /statt 20:30/)) !== '' && (await mailSuchen(p, vor, verlegt.vorname.toLowerCase() + '@example.org', /schneidet sich/)) !== '', await p.textContent('.meldung'));
      // Platz entfernen fragt nach; danach die alte Uhrzeit wieder
      await p.goto(basis + '/team/personen?a=' + verlegt.id);
      await p.click('.detail .liste-def div:has-text("WS 02") :is(summary, button):has-text("Entfernen")');
      notiere(engine, 'desktop-breit', 'team-person-entfernen', 'Entfernen fragt im Dialog (rot), ohne Mail wählbar', await p.isVisible('dialog.dlg-gefahr[open]') && (await p.textContent('dialog[open]')).includes('Platz entfernen?') && await p.isVisible('dialog[open] input[name=ohne_mail]'));
      await p.waitForTimeout(400);
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-dialog-entfernen.png`) });
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, entfernen")')]);
      notiere(engine, 'desktop-breit', 'team-person-entfernen', 'Platz entfernt', !(await p.textContent('.detail .liste-def')).includes('WS 02'), (await p.locator('.meldung').allTextContents()).join(' | '));
      await verlegen('20:30', '21:15');
      await p.click('.entwurf-banner summary:has-text("Jetzt veröffentlichen"), .entwurf-banner button:has-text("Jetzt veröffentlichen")');
      await p.uncheck('dialog[open] input[name=mail]');
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, veröffentlichen")')]);
      notiere(engine, 'desktop-breit', 'team-programm-neue-zeit', 'Ohne Haken: veröffentlicht ohne Mail', (await p.textContent('.meldung')).includes('Veröffentlicht') && !(await p.textContent('.meldung')).includes('Mail'), await p.textContent('.meldung'));

      // AP-30: zwei Fenster mit derselben Person – das zweite Speichern überschreibt nichts, dann klappt es
      await p.goto(basis + '/team/personen?a=' + verlegt.id);
      const fenster2 = await p.context().newPage();
      await fenster2.goto(basis + '/team/personen?a=' + verlegt.id);
      await fenster2.fill('.detail input[name=institution]', 'Zweites Fenster');
      await Promise.all([fenster2.waitForNavigation(), fenster2.click('.detail button:has-text("Speichern")')]);
      await fenster2.close();
      await p.fill('.detail input[name=nachname]', 'Verlegt');
      await Promise.all([p.waitForNavigation(), p.click('.detail button:has-text("Speichern")')]);
      notiere(engine, 'desktop-breit', 'team-person-veraltet', 'Inzwischen geändert: Hinweis, neuer Stand im Formular', (await p.textContent('.meldung')).includes('hat sich geändert') && await p.inputValue('.detail input[name=institution]') === 'Zweites Fenster');
      // Die Meldung steht in der Schublade, nicht dahinter (Handy: sonst unsichtbar)
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        notiere(engine, breite, 'team-person-veraltet', 'Meldung in der Schublade sichtbar', await p.evaluate(() => {
          const m = document.querySelector('.schublade .meldung');
          if (!m) return false;
          m.scrollIntoView({ block: 'center' });
          const r = m.getBoundingClientRect();
          return m.contains(document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2));
        }));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-meldung-schublade.png`) });
        await pruefeSeite(p, fehler, engine, breite, 'team-person-veraltet', null);
      }
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.fill('.detail input[name=nachname]', 'Verlegt');
      await Promise.all([p.waitForNavigation(), p.click('.detail button:has-text("Speichern")')]);
      notiere(engine, 'desktop-breit', 'team-person-veraltet', 'Noch einmal gespeichert', (await p.textContent('.meldung')).includes('Gespeichert') && (await p.textContent('.detail')).includes('Verlegt'));

      // AP-30: Doppelklick auf „senden“ im Dialog – ein Mailing, nicht zwei
      const doppelt = 'Doppelklick ' + engine;
      await p.goto(basis + '/team/mailings?neu=1');
      await p.fill('input[name=betreff]', doppelt);
      await p.click('#rm-html-feld');
      await p.keyboard.type('Hallo');
      await p.selectOption('#berufsgruppe', 'ÄrztIn');
      await p.waitForTimeout(600);
      await p.click('#rm-senden');
      await Promise.all([p.waitForNavigation(), p.dblclick('dialog[open] button[value=senden]')]);
      await p.goto(basis + '/team/mailings');
      const nDoppelt = await p.locator('table tbody tr', { hasText: doppelt }).count();
      notiere(engine, 'desktop-breit', 'team-mailing-doppelklick', 'Doppelklick auf Senden: genau ein Mailing', nDoppelt === 1, String(nDoppelt));

      // Vortragsblock (E-94): neu anlegen, Vortrag auf den leeren Block ziehen; eine Station passt nicht hinein
      await p.goto(basis + '/team/programm?neu=vblock');
      notiere(engine, 'desktop-breit', 'team-programm', 'Vortragsblock: Zeit automatisch, keine Felder dafür', !await p.isVisible('#pg-beginn') && !await p.isVisible('#pg-ort') && await p.isVisible('#pg-untertitel'));
      await p.fill('#pg-titel', 'Block ' + engine);
      await Promise.all([p.waitForNavigation(), p.click('.schublade .knopfzeile button[type=submit]')]);
      await p.setViewportSize({ width: 1440, height: 1800 });
      await p.goto(basis + '/team/programm');
      const vbNeu = p.locator('.pg-zeile.vblock', { hasText: 'Block ' + engine });
      await ziehen(p, p.locator('.pg-zeile[data-typ="station"] .griff').first(), vbNeu, 0.5, async () => {
        notiere(engine, 'desktop-breit', 'team-programm', 'Station: Vortragsblock ist kein Ziel', await p.locator('.vblock.ziel-in').count() === 0);
        await p.keyboard.press('Escape');
      });
      await Promise.all([p.waitForNavigation(), ziehen(p, p.locator('.pg-zeile', { hasText: 'Sepsis' }).first().locator('.griff'), vbNeu, 0.5, async () => {
        notiere(engine, 'desktop-breit', 'team-programm', 'Vortrag: leerer Vortragsblock ist Ziel', await p.locator('.vblock.ziel-in').count() === 1);
      })]);
      await p.waitForLoadState('load');
      const vbText = await vbNeu.textContent();
      notiere(engine, 'desktop-breit', 'team-programm', 'Vortrag im Block, Zeit des Blocks folgt', vbText.includes('18:15–18:45') && vbText.includes('1 Vortrag') && await p.locator('.pg-kinder.vblock .pg-zeile', { hasText: 'Sepsis' }).count() === 1, vbText);
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-team-programm-vortragsblock.png`), fullPage: true });
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.click('.entwurf-banner button:has-text("Verwerfen")');
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, verwerfen")')]);

      // Programmpunkt löschen über den Dialog (Rückmeldung 2026-10-30: Knopf ging nicht, Dialog unten)
      await p.goto(basis + '/team/programm');
      await p.click('.pg-link:has-text("Sepsis")');
      await p.waitForLoadState('load');
      await p.click('#pg-loeschen');
      await p.waitForTimeout(400);
      const lBox = await p.locator('dialog[open]').boundingBox();
      notiere(engine, 'desktop-breit', 'team-programm', 'Löschen-Dialog mittig', lBox !== null && Math.abs((lBox.y + lBox.height / 2) - 450) < 40, JSON.stringify(lBox));
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, löschen")')]);
      notiere(engine, 'desktop-breit', 'team-programm', '„Ja, löschen“ löscht', (await p.textContent('body')).includes('Gelöscht'));
      await p.click('.entwurf-banner button:has-text("Verwerfen")');
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, verwerfen")')]);

      // System → Status (AP-15): Zeile aufklappen, Befehl kopieren, Token erst nach Klick
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await pruefeSeite(p, fehler, engine, breite, 'team-status', basis + '/team/status');
        await p.click('#zeile-cron details > summary');
        notiere(engine, breite, 'team-status', 'Cron-Zeile klappt auf, Befehl sichtbar', await p.isVisible('#cron-kommando') && (await p.inputValue('#cron-kommando')).endsWith('/cli/jobs.php'));
        await p.click('button[data-kopieren="cron-kommando"]');
        await p.waitForTimeout(300);
        const rueck = await p.textContent('[data-kopiert="cron-kommando"]');
        // Chromium mit erlaubter Zwischenablage: „Kopiert“; sonst markiert der Ausweichweg das Feld
        notiere(engine, breite, 'team-status', 'Kopieren meldet „Kopiert“ (sonst Feld markiert)', engine === 'chromium' ? rueck === 'Kopiert' : /^(Kopiert|Markiert)/.test(rueck || ''), rueck);
        notiere(engine, breite, 'team-status', 'URL ohne Token', (await p.inputValue('#cron-url')).endsWith('token=<jobs_token>'));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-status-cron.png`), fullPage: true });
      }
      // AP-30: fehlgeschlagene Mails erneut senden (mit Rückfrage), Zeile „Formulare“
      php(['-r', `require '${path.join(WURZEL, 'server/bootstrap.php')}'; mail_einreihen('wieder-${engine}@example.org', 'Test', 'Noch einmal'); db_ausfuehren("UPDATE mail_ausgang SET status = 'fehler', fehler = 'Server antwortete 550' WHERE an = ?", ['wieder-${engine}@example.org']);`], vor.config);
      for (const [breite, w, h] of [['handy', 390, 844], ['desktop-breit', 1440, 900]]) {
        await p.setViewportSize({ width: w, height: h });
        await p.goto(basis + '/team/status');
        notiere(engine, breite, 'team-status', 'Zeile „Formulare“', await p.isVisible('#zeile-formulare'));
        if (!await p.isVisible('#zeile-mail details[open]')) await p.click('#zeile-mail details > summary');
        await p.click('#zeile-mail button:has-text("Erneut senden")');
        await p.waitForTimeout(300);
        notiere(engine, breite, 'team-status', 'Erneut senden fragt im Dialog nach', await p.isVisible('dialog[open] button:has-text("Ja, senden")') && !(await p.isVisible('dialog.dlg-gefahr[open]')));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-status-erneut.png`) });
        if (breite === 'handy') await p.keyboard.press('Escape');
      }
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, senden")')]);
      notiere(engine, 'desktop-breit', 'team-status', 'Mail wird erneut gesendet', (await p.textContent('.meldung')).includes('Eine Mail wird erneut gesendet.') && await mailPfad(`wieder-${engine}@example.org`, /Noch einmal/) !== '');
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.goto(basis + '/team/status');
      await p.click('#zeile-cron details > summary');
      await Promise.all([p.waitForNavigation(), p.click('#zeile-cron button:has-text("URL mit Token anzeigen")')]);
      notiere(engine, 'desktop-breit', 'team-status', 'Token nach Klick sichtbar, Zeile offen', !(await p.inputValue('#cron-url')).includes('<jobs_token>') && await p.isVisible('#cron-url'));
      await p.click('#zeile-fehlerlog details > summary');
      await Promise.all([p.waitForNavigation(), p.click('#zeile-fehlerlog button:has-text("Zeilen anzeigen")')]);
      notiere(engine, 'desktop-breit', 'team-status', 'Fehlerprotokoll auf Abruf', await p.isVisible('#zeile-fehlerlog details[open]'));
      await p.click('#zeile-fehlerlog button:has-text("Leeren")');
      await p.waitForTimeout(300);
      notiere(engine, 'desktop-breit', 'team-status', 'Leeren fragt im Dialog nach', await p.isVisible('dialog.dlg-gefahr[open]'));
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, leeren")')]);
      notiere(engine, 'desktop-breit', 'team-status', 'Leeren meldet Erfolg', (await p.textContent('body')).includes('Fehlerprotokoll geleert'));
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-team-status-geleert.png`), fullPage: true });

      // Dialog auf dem Handy: von unten, Knöpfe untereinander
      await p.setViewportSize({ width: 390, height: 844 });
      await p.goto(basis + '/team/daten');
      await p.click('button:has-text("Testdaten laden")');
      await p.waitForTimeout(400);
      const unten = await p.locator('dialog[open]').boundingBox();
      notiere(engine, 'handy', 'team-daten', 'Dialog kommt von unten (rot)', unten !== null && Math.abs(unten.y + unten.height - 844) < 4 && await p.isVisible('dialog.dlg-gefahr[open]'), JSON.stringify(unten));
      await p.screenshot({ path: path.join(AUS, `${engine}-handy-dialog-testdaten.png`) });
      await p.keyboard.press('Escape');
      // Staging zurücksetzen (Admin 2026-11-01): Dialog mit Code-Feld, hier nur öffnen und schließen
      await p.click('button:has-text("Staging zurücksetzen")');
      await p.waitForSelector('dialog[open]');
      await p.waitForTimeout(400);
      notiere(engine, 'handy', 'team-daten', 'Zurücksetzen fragt im roten Dialog nach dem Code', await p.isVisible('dialog.dlg-gefahr[open] input[name=totp]') && await p.isVisible('dialog[open] button:has-text("Ja, zurücksetzen")'));
      await p.screenshot({ path: path.join(AUS, `${engine}-handy-dialog-zuruecksetzen.png`) });
      await p.keyboard.press('Escape');
      await p.setViewportSize({ width: 1440, height: 900 });

      // AP-18: Seite „Startseite“ mit Vorschau (E-70)
      const vorschauH1 = () => p.frameLocator('iframe.vorschau-frame').locator('.held .titel');
      const vorschauNeu = async (tun) => {
        const geladen = p.waitForEvent('requestfinished', r => r.url().endsWith('/team/startseite/vorschau'));
        await tun();
        await geladen;
        // Die Antwort ist da; warten, bis das iframe sie anzeigt (Firefox lädt unter Last spürbar später)
        await p.waitForFunction(() => { const f = document.querySelector('iframe.vorschau-frame'); return f && f.contentDocument && f.contentDocument.readyState === 'complete' && f.contentDocument.querySelector('.held .titel'); }, null, { timeout: 15000 }).catch(() => {});
        await p.waitForTimeout(250);
      };
      await vorschauNeu(() => p.goto(basis + '/team/startseite'));
      notiere(engine, 'desktop-breit', 'team-startseite', 'Vorschau rechts, Desktop vorausgewählt, Titel mit Trennstelle (Beispieldaten)',
        await p.isVisible('.vorschau-frame') && await p.getAttribute('.geraet-wahl [data-geraet=desktop]', 'aria-pressed') === 'true'
        && (await vorschauH1().getAttribute('class')).includes('titel-xl') && await p.locator('#start_titel-feld .trennstelle').count() === 1);
      notiere(engine, 'desktop-breit', 'team-startseite', 'Hinweise: nur leere Kachel 3, keine Größenangabe', (await p.textContent('#st-hinweise')).includes('Kachel 3') && !(await p.textContent('#st-hinweise')).includes('Größe'));
      // Rückmeldung nach AP-19: Zoom und „Groß ansehen“, Speichern schwebt
      await p.click('[data-zoom="1"]');
      const zoomOk = await p.evaluate(() => { const r = document.querySelector('.vorschau-rahmen'); return r.classList.contains('zoom') && r.scrollWidth > r.clientWidth + 100; });
      await p.click('[data-zoom="0"]');
      await p.click('#st-gross');
      const gross = await p.evaluate(() => { const b = document.getElementById('st-vorschau').getBoundingClientRect(); return document.getElementById('st-vorschau').classList.contains('vorschau-gross') && b.width >= window.innerWidth - 2; });
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-startseite-gross.png`) });
      await p.keyboard.press('Escape');
      const zu = !await p.evaluate(() => document.getElementById('st-vorschau').classList.contains('vorschau-gross'));
      notiere(engine, 'desktop-breit', 'team-startseite', 'Zoom 100 % scrollt seitlich, „Groß ansehen“ füllt das Fenster, Esc schließt', zoomOk && gross && zu);
      await p.evaluate(() => window.scrollTo(0, 600));
      const knopfUnten = await p.evaluate(() => { const r = document.querySelector('.st-knoepfe').getBoundingClientRect(); return r.bottom <= window.innerHeight + 1 && r.bottom >= window.innerHeight - 90; });
      notiere(engine, 'desktop-breit', 'team-startseite', 'Speichern schwebt am unteren Fensterrand', knopfUnten);
      await p.evaluate(() => window.scrollTo(0, 0));
      await p.click('.geraet-wahl [data-geraet=handy]');
      await p.waitForTimeout(300);
      const handyBreite = await p.frameLocator('iframe.vorschau-frame').locator('body').evaluate(b => b.ownerDocument.defaultView.innerWidth);
      notiere(engine, 'desktop-breit', 'team-startseite', 'Gerätewahl Handy: 390 px, keine Warnung', handyBreite === 390 && await p.locator('#st-hinweise .meldung.fehler').count() === 0, String(handyBreite));
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-startseite-vorschau-handy.png`) });
      // Titel tippen: Vorschau folgt; Betonung und Trennstelle setzen und entfernen
      const titel = p.locator('#start_titel-feld');
      const leiste = p.locator('.feld:has(#start_titel) .werkzeug');
      await vorschauNeu(async () => {
        await titel.click();
        await p.keyboard.press(process.platform === 'darwin' ? 'Meta+A' : 'Control+A');
        await p.keyboard.type('Kurzer Testtitel');
      });
      // Tippen lädt die Vorschau mehrmals neu; Firefox tauscht dabei das Dokument im iframe aus. Ein Lesen in
      // diesem Moment bricht ab (so meldete die Prüfung „kein Titel“, obwohl die Vorschau kurz danach stimmte –
      // Diagnose 2026-12-03). Daher bis 30 s wiederholt lesen, bis der getippte Titel dasteht.
      let vorschauText = '';
      for (const bis = Date.now() + 30000; Date.now() < bis;) {
        // Direkt aus dem Dokument im iframe: Playwrights Rahmen-Bezug bleibt in Firefox nach mehrfachem Neuladen
        // manchmal hängen und liefert nichts, obwohl der Titel dasteht (Diagnose 2026-12-23)
        vorschauText = await p.evaluate(() => { const f = document.querySelector('iframe.vorschau-frame'); const h = f && f.contentDocument && f.contentDocument.querySelector('.held .titel'); return h ? h.textContent : ''; }).catch(() => '');
        if (vorschauText.trim() === 'Kurzer Testtitel') break;
        await p.waitForTimeout(300);
      }
      if (vorschauText.trim() === '') {
        // Bei Abweichung festhalten, was das iframe zeigt (statt abzubrechen)
        vorschauText = 'kein Titel; iframe: ' + await p.evaluate(() => { const f = document.querySelector('iframe.vorschau-frame'); const d = f && f.contentDocument; return d ? (d.location.href + ' | ' + (d.body ? d.body.innerText.slice(0, 160) : 'ohne body')) : 'kein Dokument'; });
      }
      notiere(engine, 'desktop-breit', 'team-startseite', 'Vorschau folgt dem Tippen', vorschauText.trim() === 'Kurzer Testtitel', vorschauText.trim());
      // Zur Fehlersuche (Firefox, E-90): bei Abweichung Inhalt und Foto des iframe festhalten
      if (vorschauText.trim() !== 'Kurzer Testtitel') {
        const diag = await p.evaluate(() => { const f = document.querySelector('iframe.vorschau-frame'); const d = f && f.contentDocument;
          return { feld: (document.querySelector('#start_titel-feld') || {}).innerHTML, wert: (document.querySelector('#start_titel') || {}).value, laden: d ? d.readyState : '-', html: d ? d.documentElement.outerHTML : '' }; });
        fs.writeFileSync(path.join(AUS, `${engine}-vorschau-diag.json`), JSON.stringify(diag, null, 1));
        await p.screenshot({ path: path.join(AUS, `${engine}-vorschau-diag.png`), fullPage: true });
      }
      await titel.press('End');
      for (let i = 0; i < 9; i++) await p.keyboard.press('Shift+ArrowLeft');
      await leiste.locator('[data-befehl=betonen]').click();
      const betontAn = await titel.locator('em, i').count() === 1 && await leiste.locator('[data-befehl=betonen]').getAttribute('aria-pressed') === 'true';
      await leiste.locator('[data-befehl=betonen]').click();
      const betontAus = await titel.locator('em, i').count() === 0;
      notiere(engine, 'desktop-breit', 'team-startseite', 'Knopf „Betonen“ setzt und entfernt', betontAn && betontAus, await titel.innerHTML());
      await titel.press('End');
      for (let i = 0; i < 5; i++) await p.keyboard.press('ArrowLeft');
      await leiste.locator('[data-befehl=trennstelle]').click();
      const trennAn = await titel.locator('.trennstelle').count() === 1 && await leiste.locator('[data-befehl=trennstelle]').getAttribute('aria-pressed') === 'true';
      await leiste.locator('[data-befehl=trennstelle]').click();
      notiere(engine, 'desktop-breit', 'team-startseite', 'Knopf „Trennstelle“ setzt und entfernt', trennAn && await titel.locator('.trennstelle').count() === 0, await titel.innerHTML());
      // Wort ohne Trennstelle, das auf dem Handy nicht passt: Warnung
      await vorschauNeu(async () => {
        await titel.click();
        await p.keyboard.press(process.platform === 'darwin' ? 'Meta+A' : 'Control+A');
        await p.keyboard.type('Donaudampfschifffahrtsgesellschaftskapitän');
      });
      notiere(engine, 'desktop-breit', 'team-startseite', 'zu langes Wort: Warnung über der Vorschau', await p.locator('#st-hinweise .meldung.fehler').count() === 1);
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-startseite-warnung.png`) });
      await Promise.all([p.waitForNavigation(), p.click('.st-knoepfe a:has-text("Verwerfen")')]);
      notiere(engine, 'desktop-breit', 'team-startseite', 'Verwerfen: gespeicherter Titel bleibt', await p.locator('#start_titel-feld .trennstelle').count() === 1);
      // Texte: derselbe Editor; Fett schaltet an und aus, nummerierte Liste (Rückmeldung 2026-10-30 (2))
      const cme = p.locator('#start_cme-feld');
      const cmeLeiste = p.locator('.feld:has(#start_cme) .werkzeug');
      await cme.click();
      await p.keyboard.press(process.platform === 'darwin' ? 'Meta+A' : 'Control+A');
      await p.keyboard.type('Wort');
      await p.keyboard.press(process.platform === 'darwin' ? 'Meta+A' : 'Control+A');
      await cmeLeiste.locator('[data-befehl=fett]').click();
      const fettAn = await cme.locator('b, strong').count() === 1 && await cmeLeiste.locator('[data-befehl=fett]').getAttribute('aria-pressed') === 'true';
      await cmeLeiste.locator('[data-befehl=fett]').click();
      const fettAus = await cme.locator('b, strong').count() === 0 && await cmeLeiste.locator('[data-befehl=fett]').getAttribute('aria-pressed') === 'false';
      notiere(engine, 'desktop-breit', 'team-texte', 'Editor: Fett schaltet an und wieder aus', fettAn && fettAus, await cme.innerHTML());
      await cmeLeiste.locator('[data-befehl=nliste]').click();
      notiere(engine, 'desktop-breit', 'team-texte', 'Editor: nummerierte Liste', await cme.locator('ol li').count() === 1, await cme.innerHTML());
      notiere(engine, 'desktop-breit', 'team-texte', 'Einzeilige Felder mit Editor (Untertitel)', await p.isVisible('#start_unter-feld'));
      // Handy: Vorschau unter dem Formular, aufklappbar, Handy vorausgewählt (O-49)
      await p.setViewportSize({ width: 390, height: 844 });
      await vorschauNeu(() => p.goto(basis + '/team/startseite'));
      notiere(engine, 'handy', 'team-startseite', 'Vorschau unter dem Formular, Handy vorausgewählt', await p.isVisible('.st-vorschau > summary') && await p.getAttribute('.geraet-wahl [data-geraet=handy]', 'aria-pressed') === 'true'
        && (await p.locator('.st-vorschau').boundingBox()).y > (await p.locator('.st-felder').boundingBox()).y);
      await p.locator('.st-vorschau').scrollIntoViewIfNeeded();
      await p.screenshot({ path: path.join(AUS, `${engine}-handy-startseite-vorschau.png`) });

      // Einstellungen als Übersicht (AP-18): Bearbeiten im Popup, Änderungen, Fehler, Speichern je Kachel (AP-31)
      const popup = '#veranstaltung dialog[open]';
      const bearbeiten = g => p.click(`#${g} .einst-kopf button`);
      const stand = () => p.locator('dialog.popup-formular[open] .knopfzeile').evaluate(k => ({ text: k.querySelector('.knopfzeile-stand').textContent, farbe: getComputedStyle(k.querySelector('.knopf')).backgroundColor }));
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await p.goto(basis + '/team/einstellungen');
        const seiteVorher = await p.evaluate(() => [...document.querySelectorAll('.einst-kachel')].map(k => Math.round(k.getBoundingClientRect().height)).join());
        await bearbeiten('veranstaltung');
        const kasten = await p.locator(popup + ' .popup-innen').boundingBox();
        const zeile = await p.locator(popup + ' .knopfzeile').boundingBox();
        notiere(engine, breite, 'team-einstellungen', 'Popup im Fenster, Knopfzeile ohne Scrollen sichtbar, Kacheln unverändert', kasten.y >= 0 && kasten.y + kasten.height <= h + 1 && zeile.y + zeile.height <= h + 1 && (w >= 760 || kasten.width >= w - 1)
          && await p.evaluate(() => [...document.querySelectorAll('.einst-kachel')].map(k => Math.round(k.getBoundingClientRect().height)).join()) === seiteVorher, JSON.stringify([kasten, zeile]));
        await pruefeSeite(p, fehler, engine, breite, 'team-einstellungen-popup', null, false);
        // Ändern: Speichern hervorgehoben und Text; zurückgenommen: wieder wie vorher
        const ort = await p.inputValue('#veranstaltung_ort');
        await p.waitForTimeout(300); // Farbwechsel der Auswahlprüfung davor ausklingen lassen
        const ohne = await stand();
        await p.fill('#veranstaltung_ort', 'Anderer Ort');
        await p.waitForTimeout(300);
        const mit = await stand();
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-einstellungen-ungespeichert.png`) });
        await p.fill('#veranstaltung_ort', ort);
        await p.waitForTimeout(300);
        const zurueck = await stand();
        notiere(engine, breite, 'team-einstellungen', 'Änderung: Speichern hervorgehoben, zurückgenommen wieder wie vorher', ohne.text === '' && mit.text === 'Noch nicht gespeichert' && mit.farbe !== ohne.farbe && zurueck.text === '' && zurueck.farbe === ohne.farbe, JSON.stringify([ohne, mit, zurueck]));
        // Schließen mit Änderungen fragt nach: Escape, Klick daneben, Schließen, Abbrechen
        await p.fill('#veranstaltung_ort', 'Anderer Ort');
        const wege = { Escape: () => p.keyboard.press('Escape'), Schließen: () => p.click(popup + ' .popup-kopf button'), Abbrechen: () => p.click(popup + ' button[value=abbrechen]') };
        if (w >= 1000) wege['Klick daneben'] = () => p.mouse.click(5, h / 2);
        for (const [weg, tun] of Object.entries(wege)) {
          await tun();
          await p.waitForTimeout(100);
          const fragt = await p.isVisible('dialog.dlg[open]:has-text("Änderungen verwerfen?")');
          if (fragt) await p.click('dialog.dlg[open] button:has-text("Weiter bearbeiten")');
          notiere(engine, breite, 'team-einstellungen', `${weg} mit Änderungen: Rückfrage, „Weiter bearbeiten“ behält sie`, fragt && await p.isVisible(popup) && await p.inputValue('#veranstaltung_ort') === 'Anderer Ort');
        }
        await p.keyboard.press('Escape');
        await p.click('dialog.dlg[open] button:has-text("Verwerfen")');
        await p.waitForTimeout(100);
        notiere(engine, breite, 'team-einstellungen', 'Verwerfen schließt, alter Wert wieder da, Fokus auf „Bearbeiten“', await p.locator('dialog[open]').count() === 0 && await p.inputValue('#veranstaltung_ort') === ort
          && await p.evaluate(() => document.activeElement === document.querySelector('#veranstaltung .einst-kopf button')));
      }
      await p.setViewportSize({ width: 390, height: 844 });
      await bearbeiten('icon');
      notiere(engine, 'handy', 'team-einstellungen', 'Icon: Hochladen im Popup', await p.isVisible('#icon dialog[open] input[type=file]') && await p.isVisible('#icon dialog[open] button:has-text("Hochladen")'));
      await p.keyboard.press('Escape');
      // AP-33: Bild der Startseite hochladen, ansehen, entfernen (danach gilt wieder das mitgelieferte)
      await bearbeiten('bild-titel');
      await pruefeSeite(p, fehler, engine, 'handy', 'team-einstellungen-bild', null, false);
      await p.setInputFiles('#bild-titel-datei', path.join(__dirname, '../../server/public/assets/bilder/notaufnahme.jpg'));
      await p.fill('#bild-titel-alt', 'Rettungswagen im Schnee');
      await Promise.all([p.waitForNavigation(), p.click('#bild-titel .knopfzeile button[type=submit]:not([value=abbrechen])')]);
      notiere(engine, 'handy', 'team-einstellungen', 'Titelbild hochgeladen, Kachel zeigt es', (await p.textContent('.meldung')).includes('Titelbild gespeichert') && (await p.textContent('#bild-titel .einst-zus')).includes('Eigenes Bild')
        && await p.locator('#bild-titel .einst-zus img').evaluate(async b => { b.scrollIntoView(); await b.decode(); return b.naturalWidth > 0 && b.getAttribute('src').startsWith('/bild/platz-'); }));
      await p.goto(basis + '/');
      notiere(engine, 'handy', 'start', 'Startseite zeigt das eigene Titelbild', await p.locator('.held-bild img').evaluate(async b => { await b.decode(); return b.alt === 'Rettungswagen im Schnee' && b.naturalWidth === 1400; }));
      await p.screenshot({ path: path.join(AUS, `${engine}-handy-start-eigenes-bild.png`) });
      await p.goto(basis + '/team/einstellungen');
      await bearbeiten('bild-titel');
      await Promise.all([p.waitForNavigation(), p.click('#bild-titel button[value=bild_weg]')]);
      notiere(engine, 'handy', 'team-einstellungen', 'Titelbild entfernt: mitgeliefertes gilt wieder', (await p.textContent('#bild-titel .einst-zus')).includes('mitgelieferte'));
      await bearbeiten('veranstaltung');
      await p.fill('#veranstaltung_ende', '17:00');
      // Auf die neue Seite warten: waitForLoadState allein gilt schon für die alte (E-94, WebKit unter Last)
      await Promise.all([p.waitForNavigation(), p.click('#veranstaltung button[type=submit]')]);
      await p.waitForSelector(popup);
      notiere(engine, 'handy', 'team-einstellungen', 'Fehler markiert, Popup offen, Eingabe bleibt', await p.isVisible('#veranstaltung_ende[aria-invalid="true"]') && await p.inputValue('#veranstaltung_ende') === '17:00'
        && await p.isVisible(popup + ' .meldung.fehler') && (await stand()).text === 'Noch nicht gespeichert');
      await pruefeSeite(p, fehler, engine, 'handy', 'team-einstellungen-fehler', null, false);
      // Nach einem Fehler lädt „Verwerfen“ den gespeicherten Stand
      await p.click(popup + ' button[value=abbrechen]');
      await Promise.all([p.waitForNavigation(), p.click('dialog.dlg[open] button:has-text("Verwerfen")')]);
      notiere(engine, 'handy', 'team-einstellungen', 'Nach einem Fehler verwerfen: gespeicherter Stand', await p.locator('dialog[open]').count() === 0 && await p.inputValue('#veranstaltung_ende') !== '17:00');
      await bearbeiten('veranstaltung');
      await p.fill('#veranstaltung_ort', 'Ort ' + engine);
      await Promise.all([p.waitForNavigation(), p.click('#veranstaltung button[type=submit]')]);
      notiere(engine, 'handy', 'team-einstellungen', 'gespeichert, Zusammenfassung zeigt den Ort', (await p.textContent('body')).includes('Gespeichert') && (await p.textContent('#veranstaltung .einst-zus')).includes('Ort ' + engine));
      await bearbeiten('anmeldung');
      await p.selectOption('#workshop_pflicht', 'pflicht');
      await Promise.all([p.waitForNavigation(), p.click('#anmeldung button[type=submit]')]);
      notiere(engine, 'handy', 'team-einstellungen', 'Kachel Anmeldung: Auswahl übernommen', (await p.textContent('#anmeldung .einst-zus')).includes('Pflicht'));
      // Rückmeldung Staging (nach AP-19): Reihe auf „einzeln“ und zurück zur Reihe
      for (const ziel of ['einzeln', 'Wintersymposium']) {
        await bearbeiten('reihe');
        await p.selectOption('#reihe_id', { label: ziel === 'einzeln' ? 'einzeln (keine Reihe)' : ziel });
        await Promise.all([p.waitForNavigation(), p.click('#reihe button[type=submit]')]);
        notiere(engine, 'handy', 'team-einstellungen', 'Reihe gespeichert: ' + ziel, (await p.textContent('#reihe .einst-zus')).includes(ziel) && (await p.textContent('body')).includes('Gespeichert'), (await p.textContent('.meldung')).trim());
      }
      await p.goto(basis + '/');
      notiere(engine, 'handy', 'start', 'Startseite zeigt neuen Ort', (await p.textContent('.datum-kasten')).includes('Ort ' + engine));

      // Lange Texte im Programm (auf Produktion aufgefallen, 1.10.2): Pfeil nie allein, Notiz ganz lesbar, Station mit Hinweis unter dem Titel
      php(['-r', `require '${path.join(WURZEL, 'server/bootstrap.php')}'; require_once '${path.join(WURZEL, 'server/testdaten/beispieldaten.php')}'; beispieldaten_lange_texte();`], vor.config);
      for (const [breite, w, h] of BREITEN) {
        await p.setViewportSize({ width: w, height: h });
        await p.goto(basis + '/');
        const m = await p.evaluate(() => {
          const da = q => [...document.querySelectorAll(q)].filter(e => e.offsetParent);
          const r = e => e.getBoundingClientRect();
          return {
            pfeile: da('.mit-pfeil').length, allein: da('.mit-pfeil').filter(e => e.getClientRects().length > 1).length,
            notizen: da('.notiz').length, gekuerzt: da('.notiz').filter(e => e.scrollWidth > e.clientWidth + 1).length,
            station: da('.ws-mobil li.offen').every(l => r(l.children[2]).top >= r(l.children[1]).bottom - 1 && r(l.children[0]).right <= r(l.children[1]).left),
            quer: document.documentElement.scrollWidth > document.documentElement.clientWidth,
          };
        });
        notiere(engine, breite, 'start', 'Lange Texte: Pfeil am letzten Wort, Notiz ungekürzt, Station ohne Gedränge', m.pfeile > 0 && m.allein === 0 && m.notizen > 0 && m.gekuerzt === 0 && m.station && !m.quer, JSON.stringify(m));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-start-lang.png`), fullPage: true });
      }

      // Konto über das Formular anlegen (Auswahlfeld Rolle), Link erscheint
      await p.setViewportSize({ width: 390, height: 844 });
      await p.goto(basis + '/team/konten');
      await p.fill('#name', 'Neu ' + engine); await p.fill('#email', `neu-${engine}@example.org`);
      await p.selectOption('#rolle', 'betreiber');
      await p.check('input[name=nur_anzeigen]');
      // E-101: anlegen nur mit eigenem Code; „Code per E-Mail schicken“ steht im Formular bereit
      notiere(engine, 'handy', 'team-konten', 'Anlegen: Feld für den eigenen Code, Weg per E-Mail', await p.isVisible('#totp-neu') && await p.isVisible('form:has(input[value=anlegen]) [data-zf-mailcode]'));
      await p.fill('#totp-neu', '000000');
      await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=anlegen]) button[type=submit]')]);
      notiere(engine, 'handy', 'team-konten', 'Anlegen mit falschem Code: abgelehnt, Eingaben bleiben', (await p.textContent('body')).includes('Kein Konto angelegt') && (await p.inputValue('#name')) === 'Neu ' + engine && (await p.inputValue('#totp-neu')) === '');
      await p.screenshot({ path: path.join(AUS, `${engine}-handy-team-konten-anlegen-code.png`), fullPage: true });
      await p.check('input[name=nur_anzeigen]');
      await p.fill('#totp-neu', codes[8]);
      await p.click('form:has(input[value=anlegen]) button[type=submit]');
      await p.waitForLoadState('load');
      notiere(engine, 'handy', 'team-konten', 'Konto über Formular angelegt, Link angezeigt („keine Mail“)', (await p.textContent('body')).includes('/einrichten?t='));
      // Veranstaltungen beim Anlegen (Variante C, Admin 2026-12-02): nichts vorgewählt, Absenden ohne Wahl gesperrt,
      // Haken an der Reihe hakt ihre Veranstaltungen gesperrt mit an, BetreiberIn blendet das Feld aus
      await p.fill('#name', 'Mail ' + engine); await p.fill('#email', `mail-${engine}@example.org`);
      await p.fill('#totp-neu', codes[9]);
      const rechte = p.locator('#rechte-neu');
      notiere(engine, 'handy', 'team-konten', 'Anlegen: Feld Veranstaltungen sichtbar, nichts vorgewählt, Reihen zugeklappt', await rechte.isVisible() && await rechte.locator('input:checked').count() === 0 && await rechte.locator('.va-rechte-innen:visible').count() === 0);
      await p.click('form:has(input[value=anlegen]) button[type=submit]');
      await p.waitForTimeout(200);
      notiere(engine, 'handy', 'team-konten', 'Anlegen ohne Wahl: Hinweis am Feld, kein Absenden', await rechte.locator('.feldfehler').isVisible() && (await p.inputValue('#name')) === 'Mail ' + engine);
      await p.selectOption('#rolle', 'betreiber');
      notiere(engine, 'handy', 'team-konten', 'BetreiberIn: Feld ausgeblendet, Hinweis „sehen immer alle“', !(await rechte.isVisible()) && await p.isVisible('#rechte-neu-betreiber'));
      await p.selectOption('#rolle', 'admin');
      const winter = rechte.locator('.va-rechte-gruppe', { hasText: 'Reihe Wintersymposium' });
      await winter.locator('.va-rechte-reihe input').check();
      await winter.locator('.va-rechte-auf').click();
      notiere(engine, 'handy', 'team-konten', 'Reihe angehakt: aufgeklappt, Veranstaltungen gesperrt angehakt, Stand „ganze Reihe“',
        await winter.locator('.va-rechte-innen').isVisible() && await winter.locator('input[name="va[]"]:checked:disabled').count() === await winter.locator('input[name="va[]"]').count()
        && (await winter.locator('.va-rechte-stand').textContent()) === 'ganze Reihe' && await rechte.locator('input[value=auswahl]').isChecked());
      await p.screenshot({ path: path.join(AUS, `${engine}-handy-team-konten-anlegen-rechte.png`), fullPage: true });
      await p.click('form:has(input[value=anlegen]) button[type=submit]');
      await p.waitForLoadState('load');
      notiere(engine, 'handy', 'team-konten', 'Einladung per Mail (AP-6)', (await p.textContent('.meldung')).includes(`Einladung an mail-${engine}@example.org geschickt`) && !(await p.textContent('body')).includes('/einrichten?t='));
      notiere(engine, 'handy', 'team-konten', 'angelegt mit der gewählten Reihe', (await p.locator('tr', { hasText: `mail-${engine}@example.org` }).locator('td').nth(2).textContent()).includes('Reihe Wintersymposium'));
      notiere(engine, 'handy', 'team-konten', 'gewählte Rolle gespeichert', await p.locator('tr', { hasText: `neu-${engine}@example.org` }).locator('td').nth(1).textContent() === 'BetreiberIn');
      // AP-13: Aktionen je Zeile im Menü „Bearbeiten“, jede Aktion als Dialog
      for (const [breite, w, h] of [['handy', 390, 844], ['desktop-breit', 1440, 900]]) {
        await p.setViewportSize({ width: w, height: h });
        await p.goto(basis + '/team/konten');
        const zeile = p.locator('tr', { hasText: 'ada.abend@example.org' });
        notiere(engine, breite, 'team-konten', 'je Zeile nur ein Knopf „Bearbeiten“', await zeile.locator('.aktionen-zelle > .knopf, .aktionen-zelle > form').count() === 0 && await zeile.locator('.zeilen-menue > summary').isVisible());
        await zeile.locator('.zeilen-menue > summary').click();
        notiere(engine, breite, 'team-konten', 'Menü mit Veranstaltungen, Rolle, Zugang, Sperren', await zeile.locator('.zeilen-liste').isVisible() && await zeile.locator('.menue-punkt:visible').count() >= 4);
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-konten-menue.png`) });
        await zeile.locator('.menue-punkt', { hasText: 'Veranstaltungen' }).click();
        await p.waitForTimeout(250);
        notiere(engine, breite, 'team-konten', 'Veranstaltungen im Dialog, Menü zu', await p.isVisible('dialog[open] input[name="umfang"][value="auswahl"]') && !(await zeile.locator('.zeilen-menue').evaluate(d => d.open)));
        notiere(engine, breite, 'team-konten', 'Dialog Veranstaltungen: Reihen mit Haken und Aufklapp-Knopf, Stand', await p.locator('dialog[open] .va-rechte-gruppe').count() >= 2 && await p.isVisible('dialog[open] .va-rechte-reihe input') && await p.isVisible('dialog[open] .va-rechte-auf'));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-konten-dialog.png`) });
        await p.keyboard.press('Escape');
        // Release 1.0 (O-48): Adresse ändern im Dialog, mit Feld und eigenem Code
        await zeile.locator('.zeilen-menue > summary').click();
        await zeile.locator('.menue-punkt', { hasText: 'Adresse ändern' }).click();
        await p.waitForTimeout(250);
        notiere(engine, breite, 'team-konten', 'Adresse ändern im Dialog: Feld und Code', await p.isVisible('dialog[open] input[type=email][name=email]') && await p.isVisible('dialog[open] input[name=totp]') && await p.isVisible('dialog[open] button:has-text("Adresse ändern")'));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-konten-adresse.png`) });
        await p.keyboard.press('Escape');
        // E-82: eingerichtetes Konto löschen – Dialog mit eigenem Code (nicht ausgeführt)
        await zeile.locator('.zeilen-menue > summary').click();
        await zeile.locator('.menue-punkt', { hasText: 'Konto löschen' }).click();
        await p.waitForTimeout(250);
        notiere(engine, breite, 'team-konten', 'Konto löschen im Dialog: Code und „Ja, löschen“', await p.isVisible('dialog[open] input[name=totp]') && await p.isVisible('dialog[open] button:has-text("Ja, löschen")'));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-konten-loeschen.png`) });
        await p.keyboard.press('Escape');
        // E-82: Olaf (Einladung mit Anmeldung) – Dialog ohne Code, mit Wahl für die Anmeldung
        const olaf = p.locator('tr', { hasText: 'olaf.orga@example.org' });
        await olaf.locator('.zeilen-menue > summary').click();
        await olaf.locator('.menue-punkt', { hasText: 'Einladung löschen' }).click();
        await p.waitForTimeout(250);
        notiere(engine, breite, 'team-konten', 'Einladung löschen: ohne Code, Wahl für die Anmeldung', !(await p.isVisible('dialog[open] input[name=totp]')) && await p.isVisible('dialog[open] input[name=anmeldung][value=stornieren]') && await p.isVisible('dialog[open] button:has-text("Ja, löschen")'));
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-team-konten-einladung-loeschen.png`) });
        await p.keyboard.press('Escape');
      }
      // E-82: die Einladung „Mail <engine>“ wirklich löschen
      await p.setViewportSize({ width: 390, height: 844 });
      await p.goto(basis + '/team/konten');
      const einl = p.locator('tr', { hasText: `mail-${engine}@example.org` });
      await einl.locator('.zeilen-menue > summary').click();
      await einl.locator('.menue-punkt', { hasText: 'Einladung löschen' }).click();
      await p.waitForTimeout(250);
      await Promise.all([p.waitForNavigation(), p.click('dialog[open] button:has-text("Ja, löschen")')]);
      notiere(engine, 'handy', 'team-konten', 'Einladung gelöscht: Meldung, Zeile weg', (await p.textContent('.meldung')).includes('Mail ' + engine + ' gelöscht') && await p.locator('tr', { hasText: `mail-${engine}@example.org` }).count() === 0);
      // Release 1.0: Kasten Suchmaschinen unter System → Technik (in der Entwicklung ohne Schalter)
      await p.goto(basis + '/team/daten');
      notiere(engine, 'handy', 'team-daten', 'Kasten Suchmaschinen: gesperrt, Schalter nur auf Produktion', await p.isVisible('#suchmaschinen') && (await p.textContent('#suchmaschinen')).includes('nur auf Produktion'));
      await p.setViewportSize({ width: 390, height: 844 });

      // Einrichtungslink des Admin-Kontos öffnen (zweites Fenster), Passwort setzen
      const link = php([path.join(WURZEL, 'server/cli/konto.php'), 'link', 'anna@example.org'], vor.config).trim()
        .replace(/^https?:\/\/[^/]+/, basis);
      const ctx2 = await browser.newContext({ viewport: { width: 390, height: 844 }, locale: 'de-DE', timezoneId: 'Europe/Berlin' });
      const p2 = await ctx2.newPage();
      const fehler2 = [];
      p2.on('console', m => { if (m.type() === 'error') fehler2.push(m.text()); });
      p2.on('pageerror', e => fehler2.push(String(e)));
      await pruefeSeite(p2, fehler2, engine, 'handy', 'einrichten-link', link);
      await p2.fill('#passwort', 'anna-browser-passwort'); await p2.fill('#passwort2', 'anna-browser-passwort');
      await p2.click('form button');
      await p2.waitForLoadState('load');
      notiere(engine, 'handy', 'einrichten-link', 'weiter zur Einrichtung des zweiten Faktors', await p2.isVisible('svg.qr'));
      await ctx2.close();

      // Ausloggen über den Knopf in der Navigation (Desktop) und Login mit Wiederherstellungscode
      await p.setViewportSize({ width: 1440, height: 900 });
      await p.goto(basis + '/team');
      await ausloggen(p);
      notiere(engine, 'desktop-breit', 'ausloggen', 'ausgeloggt', new URL(p.url()).pathname === '/einloggen' && (await p.textContent('body')).includes('ausgeloggt'));
      await p.fill('#email', vor.betreiber); await p.fill('#passwort', vor.passwort);
      await p.click('form:has(input[value=passwort]) button');
      await p.waitForLoadState('load');
      await p.fill('#totp', codes[0]);
      await p.click('form:has(input[value=code]) button');
      await p.waitForLoadState('load');
      notiere(engine, 'desktop-breit', 'code-login', 'Login mit Wiederherstellungscode', new URL(p.url()).pathname === '/team');

      // ---- AP-16 (Review B-7): Herunterladen bestätigen mit Code aus der Mail, in Chromium auch mit Passkey ----
      const mailAnBea = () => (fs.existsSync(vor.mails) ? fs.readdirSync(vor.mails) : []).sort().reverse()
        .map(f => fs.readFileSync(path.join(vor.mails, f), 'utf8').replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_, x) => String.fromCharCode(parseInt(x, 16))))
        .filter(t => t.includes(`To: <${vor.betreiber}>`) && t.includes('Er gilt 10 Minuten'));
      await pruefeSeite(p, fehler, engine, 'desktop-breit', 'zf-bestaetigen', basis + '/team/daten');
      await p.locator('button[aria-haspopup="dialog"]', { hasText: 'Herunterladen' }).first().click();
      await p.waitForSelector('dialog[open]');
      notiere(engine, 'desktop-breit', 'zf-bestaetigen', 'Dialog: Code-Feld und „Code per E-Mail schicken“', await p.isVisible('dialog[open] input[name=totp]') && await p.isVisible('dialog[open] [data-zf-mailcode]') && !await p.isVisible('dialog[open] [data-zf-passkey]'));
      const mailsVorher = mailAnBea().length;
      await p.click('dialog[open] [data-zf-mailcode]');
      await p.waitForSelector('dialog[open] [data-zf-meldung]:not([hidden])', { timeout: 5000 }).catch(() => {});
      notiere(engine, 'desktop-breit', 'zf-bestaetigen', 'Code angefordert, Meldung im Dialog', ((await p.textContent('dialog[open] [data-zf-meldung]')) || '').includes('unterwegs'), (await p.textContent('dialog[open] [data-zf-meldung]').catch(() => '')) || '');
      await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-zf-mailcode.png`) });
      let zfCode = '';
      for (let i = 0; i < 40 && !zfCode; i++) {
        const m = mailAnBea();
        if (m.length > mailsVorher) zfCode = (m[0].match(/^\s+(\d{6})\s*$/m) || ['', ''])[1];
        if (!zfCode) await p.waitForTimeout(150);
      }
      await p.fill('dialog[open] input[name=totp]', zfCode);
      const [zfDl] = await Promise.all([p.waitForEvent('download', { timeout: 10000 }).catch(() => null), p.click('dialog[open] .dlg-ja')]);
      notiere(engine, 'desktop-breit', 'zf-bestaetigen', 'Herunterladen mit dem Code aus der Mail', zfCode !== '' && zfDl !== null && zfDl.suggestedFilename().endsWith('.gz'), zfCode);
      // Ein Download lädt die Seite nicht neu: der Dialog bleibt offen, bis man ihn schließt
      if (await p.locator('dialog[open]').count()) await p.keyboard.press('Escape');
      if (engine === 'chromium') {
        const cdpZ = await ctx.newCDPSession(p);
        await cdpZ.send('WebAuthn.enable');
        const { authenticatorId: zfGeraet } = await cdpZ.send('WebAuthn.addVirtualAuthenticator', { options: { protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true, isUserVerified: true, automaticPresenceSimulation: true } });
        await einloggenAls(p, lokal, { email: vor.betreiber, passwort: vor.passwort });
        await p.waitForLoadState('load');
        await p.fill('#totp', codes[1]);
        await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=code]) button')]);
        await p.goto(lokal + '/konto');
        await p.click('[data-passkey-anlage] > summary');
        await p.fill('#pk-bez', 'Bea Browser'); await p.fill('#pk-pw', vor.passwort);
        await Promise.all([p.waitForNavigation({ timeout: 10000 }).catch(() => {}), p.click('[data-passkey-anlegen] button[type=submit]')]);
        await p.waitForLoadState('load');
        await p.goto(lokal + '/team/daten');
        await p.locator('button[aria-haspopup="dialog"]', { hasText: 'Herunterladen' }).first().click();
        await p.waitForSelector('dialog[open]');
        notiere(engine, 'desktop-breit', 'zf-bestaetigen', 'mit Passkey: Knopf „Mit Passkey bestätigen“', await p.isVisible('dialog[open] [data-zf-passkey]'));
        await p.screenshot({ path: path.join(AUS, `${engine}-desktop-breit-zf-passkey.png`) });
        const [pkDl] = await Promise.all([p.waitForEvent('download', { timeout: 10000 }).catch(() => null), p.click('dialog[open] [data-zf-passkey]')]);
        notiere(engine, 'desktop-breit', 'zf-bestaetigen', 'Herunterladen mit Passkey bestätigt', pkDl !== null && pkDl.suggestedFilename().endsWith('.gz'), (await p.textContent('dialog[open] [data-zf-meldung]').catch(() => '')) || '');
        await cdpZ.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId: zfGeraet });
        await p.goto(basis + '/team');
      }

      // AP-12: Ada ist Admin nur für den Fortbildungsabend
      await ausloggen(p);
      for (const [breite, w, h] of [['handy', 390, 844], ['desktop-breit', 1440, 900]]) {
        await p.setViewportSize({ width: w, height: h });
        if (breite === 'handy') {
          await einloggenAls(p, basis, { email: vor.ada.email, passwort: vor.ada.passwort });
          await p.waitForSelector('svg.qr:not([hidden]) path', { timeout: 5000 }).catch(() => {});
          const uriA = await p.getAttribute('svg.qr', 'data-qr');
          await p.fill('#totp', totpCode(uriA));
          await p.click('form:has(input[value=einrichten]) button');
          await p.waitForLoadState('load');
          await p.click('a.knopf');
          await p.waitForLoadState('load');
        }
        await pruefeSeite(p, fehler, engine, breite, 'admin-team', basis + '/team');
        await p.click('.va-wechsler > summary');
        notiere(engine, breite, 'admin-team', 'Admin: nur der Fortbildungsabend, kein Kasten „Alle Veranstaltungen“', await p.locator('.va-menue .va-eintrag').count() === 1 && (await p.textContent('.va-menue')).includes('Fortbildungsabend') && await p.locator('.team-block.alle').count() === 0 && await p.locator('.team-menue-liste .team-gruppe.alle').count() === 0 && await p.locator('.va-aktionen').count() === 0);
        await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-admin-wechsler-offen.png`) });
        await p.click('.va-wechsler > summary');
        await pruefeSeite(p, fehler, engine, breite, 'admin-konto', basis + '/konto');
        // AP-30 (E-103 (3)): Erika steht im Programm des Wintersymposiums, das Ada nicht bearbeiten darf
        await pruefeSeite(p, fehler, engine, breite, 'admin-dozierende', basis + '/team/dozierende?id=1');
        notiere(engine, breite, 'admin-dozierende', 'Fremde Dozierende: Hinweis statt „Person löschen“', (await p.textContent('.schublade')).includes('Löschen kann sie nur eine BetreiberIn') && await p.locator('.schublade :text("Person löschen")').count() === 0);
        await p.goto(basis + '/konto');
        notiere(engine, breite, 'admin-konto', 'Mein Konto: „Admin für“ den Abend', (await p.textContent('.rechte-liste')).includes('Fortbildungsabend'));
        // AP-16 (Review S-3): unbestätigte Anmeldung mit Adas Adresse (Beispieldaten) ist nicht „Meine Anmeldung“
        await pruefeSeite(p, fehler, engine, breite, 'admin-anmeldung', basis + '/deine-anmeldung');
        notiere(engine, breite, 'admin-anmeldung', 'Fremde unbestätigte Anmeldung mit Team-Adresse nicht als eigene', (await p.textContent('body')).includes('Eingeloggt als Ada') && !(await p.textContent('body')).includes('Hallo Ada'));
      }

      // AP-16 (Review B-10): ohne aktuelle Veranstaltung kein Rückfall auf Veranstaltung 1
      const vaStatus = st => php(['-r', `require '${path.join(WURZEL, 'server/bootstrap.php')}'; db_ausfuehren("UPDATE veranstaltung SET status = '${st}' WHERE id = ?", [${vor.aktuell_id}]);`], vor.config);
      vaStatus('abgeschlossen');
      try {
        for (const [breite, w, h] of BREITEN) {
          await p.setViewportSize({ width: w, height: h });
          await pruefeSeite(p, fehler, engine, breite, 'start-ohne-va', basis + '/');
          notiere(engine, breite, 'start-ohne-va', 'Startseite: „Derzeit keine Veranstaltung“, keine Anmeldung, keine Eckdaten', (await p.textContent('body')).includes('Derzeit keine Veranstaltung') && !await p.isVisible('.held-anmelden') && !await p.isVisible('dl.eckdaten'));
          await pruefeSeite(p, fehler, engine, breite, 'anmelden-ohne-va', basis + '/anmelden');
          notiere(engine, breite, 'anmelden-ohne-va', '/anmelden mit Hinweis, ohne Formular', (await p.textContent('body')).includes('Derzeit gibt es keine Veranstaltung') && !await p.isVisible('input[name=vorname]'));
        }
      } finally {
        vaStatus('aktuell');
      }

      // AP-30 (E-104): Wartungsseite während einer Auslieferung, auch im Team-Bereich (Sperrdatei wie im Workflow)
      const sperre = path.join(path.dirname(vor.config), 'auslieferung.lock');
      fs.writeFileSync(sperre, '');
      try {
        for (const [breite, w, h] of BREITEN) {
          await p.setViewportSize({ width: w, height: h });
          for (const pfad of ['/', '/team']) {
            fehler.length = 0;
            const antwort = await p.goto(basis + pfad, { waitUntil: 'load' });
            const m = await p.evaluate(async () => { await document.fonts.ready; const s = getComputedStyle(document.querySelector('h1.titel'));
              return { h1: document.querySelector('h1.titel').textContent, passt: document.documentElement.scrollWidth <= window.innerWidth, schrift: [...document.fonts].some(f => f.status === 'loaded'), groesse: parseFloat(s.fontSize) }; });
            // Den Status 503 selbst melden Browser als Fehler, das ist hier gewollt
            const andere = fehler.filter(f => !/503/.test(f));
            notiere(engine, breite, 'auslieferung', `${pfad}: Wartungsseite im Erscheinungsbild`, antwort.status() === 503 && m.h1 === 'Wartung' && m.passt && m.schrift && m.groesse > 24 && andere.length === 0, JSON.stringify([antwort.status(), m, andere]));
          }
          await p.screenshot({ path: path.join(AUS, `${engine}-${breite}-auslieferung.png`), fullPage: true });
        }
      } finally {
        fs.unlinkSync(sperre);
      }

      // Abdeckung (V-52): jede HTML-Seite aus ROUTEN wurde in dieser Engine aufgerufen (nicht bei Stufe 2 mit Seitenauswahl)
      if (!SEITEN.length) {
        const fehlt = [...SEITENLISTE.oeffentlich, ...SEITENLISTE.team, ...SEITENLISTE.betreiber].filter(x => !besucht.has(x));
        notiere(engine, '-', 'abdeckung', 'jede Seite aus ROUTEN besucht', fehlt.length === 0, fehlt.join(', '));
      }
      besucht.clear();
      notiere(engine, '-', '-', 'Engine ' + version, true);
    };

    for (const engine of ENGINES) {
      const merk = {};
      const start = ergebnisse.length;
      let abbruch = '';
      try {
        await engineLauf(engine, merk);
      } catch (e) {
        // Abbruch zählt als Fehler mit Ort; die nächste Engine läuft trotzdem
        const zeile = (String(e.stack || '').match(/durchlauf\.js:(\d+)/) || [])[1];
        abbruch = `${String(e.message || e).split('\n')[0]} (bei ${zuletzt || '-'}${zeile ? ', durchlauf.js Zeile ' + zeile : ''})`;
        notiere(engine, '-', 'abbruch', 'Lauf der Engine abgebrochen', false, abbruch);
        if (merk.p) await merk.p.screenshot({ path: path.join(AUS, `${engine}-abbruch.png`), fullPage: true }).catch(() => {});
        console.error(e);
      } finally {
        besucht.clear();
        if (merk.browser) await merk.browser.close().catch(() => {});
      }
      const eigene = ergebnisse.slice(start);
      const fz = eigene.filter(x => !x.ok).length;
      engineInfo[engine] = { status: abbruch ? 'abgebrochen' : fz ? 'rot' : 'gruen', ok: eigene.length - fz, fehler: fz,
        version: merk.version || '', abbruch, stand: STAND, ordner: AUS, zeit: new Date().toISOString() };
    }
  } finally {
    server.kill();
  }
}

(async () => {
  const STAND = codeStand();
  const engineInfo = {};
  if (GETEILT) {
    const db = engine => DBS[ENGINES.indexOf(engine)];
    await Promise.all(ENGINES.filter(e => e !== 'webkit').map(e => engineProzess(e, db(e), engineInfo)));
    if (ENGINES.includes('webkit')) await engineProzess('webkit', db('webkit'), engineInfo);
  } else {
    await engines(engineInfo, STAND);
  }

  // Teilwiederholung: grüne Engines aus dem alten Lauf übernehmen (Einträge und Fotos)
  const kopf = [];
  if (ALT) {
    for (const engine of ENGINES_GESAMT.filter(e => !ENGINES.includes(e))) {
      engineInfo[engine] = ALT.engines[engine];
      ergebnisse.push(...ALT.ergebnisse.filter(x => x.engine === engine));
      for (const datei of fs.readdirSync(ALT_ORDNER).filter(d => d.startsWith(engine + '-'))) {
        fs.copyFileSync(path.join(ALT_ORDNER, datei), path.join(AUS, datei));
      }
    }
    kopf.push(`Teilwiederholung von ${ALT_ORDNER}: neu ${ENGINES.join(', ') || '-'}; übernommen ${ENGINES_GESAMT.filter(e => !ENGINES.includes(e)).join(', ') || '-'}`);
  }
  ergebnisse.sort((a, b) => ENGINES_GESAMT.indexOf(a.engine) - ENGINES_GESAMT.indexOf(b.engine));
  for (const engine of ENGINES_GESAMT) {
    const i = engineInfo[engine];
    if (!i) continue;
    const anders = i.stand.commit !== STAND.commit || i.stand.aenderungen !== STAND.aenderungen;
    kopf.push(`${engine.padEnd(8)} ${i.status.padEnd(11)} ${i.ok} ok, ${i.fehler} Fehler · ${i.version} · Stand ${i.stand.commit.slice(0, 8)}${i.stand.aenderungen ? '+' + i.stand.aenderungen : ''}${i.abbruch ? ' · Abbruch: ' + i.abbruch : ''}`);
    if (anders) kopf.push(`         geändert gegenüber Commit ${i.stand.commit.slice(0, 8)}: ${geaendertSeit(i.stand).join(', ') || '(nur nicht eingecheckte Änderungen)'}`);
  }
  fs.writeFileSync(path.join(AUS, 'ergebnis.json'), JSON.stringify({ stufe: STUFE2 ? 2 : 3, engines_gesamt: ENGINES_GESAMT,
    breiten: BREITEN.map(b => b[0]), seiten: SEITEN, stand: STAND, engines: engineInfo, ergebnisse }, null, 1));

  const fehlerZahl = ergebnisse.filter(e => !e.ok).length;
  const zeilen = ergebnisse.map(e => `${e.ok ? 'ok    ' : 'FEHLER'} ${e.engine.padEnd(8)} ${e.breite.padEnd(15)} ${e.seite.padEnd(16)} ${e.was}${e.ok ? '' : ' – ' + e.info}`);
  const zusammen = `${ergebnisse.length - fehlerZahl} ok, ${fehlerZahl} Fehler (${ENGINES_GESAMT.length} Engines × ${BREITEN.length} Breiten${SEITEN.length ? '; Stufe 2, Seiten: ' + SEITEN.join(', ') : ''})`;
  fs.writeFileSync(path.join(AUS, 'bericht.txt'), zeilen.join('\n') + '\n\n' + kopf.join('\n') + '\n\n' + zusammen + '\n');
  console.log('\n' + kopf.join('\n') + '\n\n' + zusammen + '\nBericht und Bildschirmfotos: ' + AUS);
  process.exit(fehlerZahl === 0 ? 0 : 1);
})().catch(e => { console.error(e); process.exit(2); });
