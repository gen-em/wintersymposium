/*
 * Bildvergleich (AP-27): Sieht die App noch genauso aus wie vorher?
 *
 * Der alte Stand (Git-Stand als Parameter) läuft in einem eigenen Worktree
 * neben dem aktuellen Arbeitsstand, beide gegen dieselbe Testdatenbank und
 * mit derselben Sitzung. Jede Abweichung kommt damit vom Code, nicht von den Daten.
 *
 * Verglichen werden alle Seiten für Gäste, Teilnehmende und BetreiberInnen auf
 * Handy (390 px) und Desktop (1440 px), je zugeklappt und mit allen
 * Aufklapp-Elementen und Popups offen, dazu alle Mails, PDFs und Excel-Listen.
 * Außerdem die Bedienelemente (Links, Knöpfe, Felder, Aufklapp-Köpfe) mit ihren
 * Attributen: Ein Schild, das zum Knopf wird, sieht gleich aus, verhält sich aber anders.
 *
 *   node tools/browser/bildvergleich.js <git-stand> [ausgabeordner]
 *   WS_SEITEN=team-konten,konto   nur Seiten, deren Name so beginnt
 *   WS_BILDER=1                   auch Fotos ohne Abweichung ablegen (nur neuer Stand)
 *
 * Einrichtung wie beim Browser-Durchlauf, Testdatenbank über WS_TEST_DB_*
 * (wird geleert!). Endet mit Fehler, wenn etwas abweicht; im Ausgabeordner
 * liegen dann je Abweichung alt, neu und der Unterschied als Bild.
 * Ein Datenbank-Schema, das sich zwischen den Ständen ändert, kann der Vergleich nicht.
 */
'use strict';
if (require('fs').existsSync('/opt/ws-browsers')) {
  process.env.PLAYWRIGHT_BROWSERS_PATH = '/opt/ws-browsers';
}
const pw = require('playwright');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { spawn, execFileSync, spawnSync } = require('child_process');

const WURZEL = path.resolve(__dirname, '..', '..');
const STAND = process.argv[2];
if (!STAND) {
  console.error('Aufruf: node tools/browser/bildvergleich.js <git-stand> [ausgabeordner]');
  process.exit(2);
}
const AUS = path.resolve(process.argv[3] || fs.mkdtempSync(path.join(os.tmpdir(), 'ws-vergleich-')));
fs.mkdirSync(AUS, { recursive: true });
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'ws-vergleich-tmp-'));
const ALT = path.join(TMP, 'alt');
const NUR = (process.env.WS_SEITEN || '').split(',').map(x => x.trim()).filter(Boolean);
const BREITEN = { handy: [390, 844], desktop: [1440, 900] };
const ARBEITER = Math.max(2, Math.min(4, os.cpus().length));

const git = (...a) => execFileSync('git', ['-C', WURZEL, ...a], { encoding: 'utf8' }).trim();
const php = (args, config) => execFileSync('php', args, { env: { ...process.env, WS_CONFIG: config }, encoding: 'utf8', stdio: ['ignore', 'pipe', 'inherit'] });
const warten = ms => new Promise(r => setTimeout(r, ms));

/** Seiten je Zugang: [Name, Adresse]. Alle GET-Seiten (tools/tests/seiten.php), dazu Zustände mit Parametern. */
function seitenliste(vor) {
  const alle = JSON.parse(execFileSync('php', [path.join(WURZEL, 'tools/tests/seiten.php')], { encoding: 'utf8' }));
  const name = pfad => pfad === '/' ? 'start' : pfad.slice(1).replace(/\//g, '-');
  const liste = pfade => pfade.map(x => [name(x), x]);
  return {
    gast: [...liste(alle.oeffentlich), ['nicht-gefunden', '/gibt-es-nicht'], ['newsletter-verwalten', vor.nl_verwalten],
      ['newsletter-abmelden', vor.nl_verwalten.replace('verwalten', 'abmelden')], ['newsletter-bestaetigen', vor.link_nl],
      ['link', vor.wanda_links[0]], ['konto-link', vor.link_konto], ['einrichten', vor.link_team], ['link-ungueltig', '/link?t=falsch'], ['konto-link-ungueltig', '/konto/link?t=falsch'], ['newsletter-bestaetigen-ungueltig', '/newsletter/bestaetigen?t=falsch']],
    person: [['deine-anmeldung-lea', '/deine-anmeldung'], ['konto-lea', '/konto'], ['anmelden-lea', '/anmelden'],
      ...['workshops', 'essen', 'daten'].map(x => ['deine-anmeldung-' + x, '/deine-anmeldung?aendern=' + x])],
    angebot: [['deine-anmeldung-angebot', '/deine-anmeldung']],
    halb: [['einloggen-code', '/einloggen']],
    einrichtung: [['einloggen-einrichtung', '/einloggen']],
    team: [...liste([...alle.team, ...alle.betreiber]),
      ['team-personen-person', '/team/personen?a=' + vor.lea_id], ['team-personen-neu', '/team/personen?neu=1'], ['team-personen-termin', '/team/personen?g=termin'],
      ['team-programm-neu', '/team/programm?neu=1'], ['team-programm-punkt', '/team/programm?id=' + vor.punkt_id], ['team-dozierende-person', '/team/dozierende?id=' + vor.dozent_id],
      ['team-mailings-entwurf', '/team/mailings?id=' + vor.mailing_entwurf], ['team-mailings-gesendet', '/team/mailings?id=' + vor.mailing_gesendet],
      ['team-mailings-vorschau', '/team/mailings/vorschau?id=' + vor.mailing_entwurf]],
  };
}

/** Alles aufklappen: details und Popups in den Seitenfluss legen, damit ein Foto alles zeigt. */
function aufklappen() {
  document.querySelectorAll('details').forEach(d => { d.removeAttribute('name'); d.open = true; });
  document.querySelectorAll('dialog').forEach(d => d.setAttribute('open', ''));
  const s = document.createElement('style');
  s.textContent = 'dialog{position:static!important;display:block!important;max-height:none!important;margin:12px 0!important}';
  document.documentElement.appendChild(s);
}

/** Läuft im Browser: alle Bedienelemente mit Attributen, unabhängig von der Reihenfolge der Attribute und Klassen. */
function bedienelemente() {
  const ordnen = a => a.name === 'class' ? a.value.trim().split(/\s+/).sort().join(' ') : a.value.replaceAll(location.origin, '').replace(/^(dlg-form-\d+)-\w+$/, '$1');   // Zufallsteil der Dialog-Formulare
  return [...document.querySelectorAll('a, button, summary, details, form, input, select, textarea, label, dialog, .knopf, .kasten, table, th, [id], [data-zu]')].map(e => '<' + e.tagName.toLowerCase() + ' '
    + [...e.attributes].filter(a => !(['csrf', 'pow_aufgabe', 'pow_loesung', 'cron-kommando'].includes(e.name) && a.name === 'value')).map(a => a.name + '="' + ordnen(a) + '"').sort().join(' ') + '>' + (e.closest('summary') && e.tagName !== 'SUMMARY' ? ' in summary' : ''));
}

(async () => {
  const start = Date.now();
  git('worktree', 'add', '--detach', ALT, STAND);
  let aufraeumen = () => { spawnSync('git', ['-C', WURZEL, 'worktree', 'remove', '--force', ALT]); };
  const server = [];
  let browser = null;
  const abweichungen = [];
  let verglichen = 0;
  try {
    // Gleiche Version in beiden: sie steht im Fuß und an den Adressen von CSS und Skripten
    fs.copyFileSync(path.join(WURZEL, 'VERSION'), path.join(ALT, 'VERSION'));
    const vor = JSON.parse(php([path.join(WURZEL, 'tools/browser/vorbereiten.php'), TMP], ''));
    Object.assign(vor, JSON.parse(php(['-r', `require '${WURZEL}/server/bootstrap.php';
      echo json_encode(['punkt_id' => (int)db_wert("SELECT MIN(id) FROM programmpunkt"), 'dozent_id' => (int)db_wert('SELECT MIN(id) FROM dozent'),
        'link_konto' => '/konto/link?t=' . konto_link_erzeugen((int)konto_per_email('${vor.lea.email}')['id'], 'passwort'),
        'link_team' => '/einrichten?t=' . konto_link_erzeugen(${vor.admin_id}, 'einrichten'),
        'link_nl' => '/newsletter/bestaetigen?t=' . nl_link_erzeugen((int)db_wert('SELECT MIN(id) FROM newsletter_person'), 'bestaetigen')]);`], vor.config)));
    php([path.join(WURZEL, 'server/cli/jobs.php')], vor.config);
    const wurzeln = { alt: ALT, neu: WURZEL };

    // Mails, PDFs, Excel: ohne Zeitstempel der Datei; bei Abweichung einmal wiederholen (Minutenwechsel im „Stand …“)
    const inhalt = datei => {
      if (datei.endsWith('.xlsx')) return Buffer.from(execFileSync('unzip', ['-p', datei], { encoding: 'utf8', maxBuffer: 1 << 28 }).replace(/<dcterms:\w+[^>]*>[^<]*/g, ''));
      const b = fs.readFileSync(datei);
      return datei.endsWith('.pdf') ? Buffer.from(b.toString('latin1').replace(/\/CreationDate \([^)]*\)/g, ''), 'latin1') : b;
    };
    const dateien = () => {
      for (const [s, w] of Object.entries(wurzeln)) {
        fs.mkdirSync(path.join(AUS, 'dateien-' + s), { recursive: true });
        php([path.join(WURZEL, 'tools/browser/vergleich_dateien.php'), w, path.join(AUS, 'dateien-' + s)], vor.config);
      }
      const namen = [...new Set(['alt', 'neu'].flatMap(s => fs.readdirSync(path.join(AUS, 'dateien-' + s))))];
      return [namen, namen.filter(n => {
        const [a, b] = ['alt', 'neu'].map(s => path.join(AUS, 'dateien-' + s, n));
        return !fs.existsSync(a) || !fs.existsSync(b) || !inhalt(a).equals(inhalt(b));
      })];
    };
    if (!NUR.length) {
      let [namen, anders] = dateien();
      if (anders.length) [namen, anders] = dateien();
      verglichen += namen.length;
      anders.forEach(n => abweichungen.push('Datei ' + n));
      console.log(`Dateien (Mails, PDF, Excel): ${namen.length} verglichen, ${anders.length} anders`);
    }

    const port = 20000 + Math.floor(Math.random() * 900);
    const basis = { alt: `http://127.0.0.1:${port}`, neu: `http://127.0.0.1:${port + 1}` };
    for (const [s, w] of Object.entries(wurzeln)) {
      server.push(spawn('php', ['-S', basis[s].slice(7), '-t', path.join(w, 'server/public'), path.join(w, 'server/public/index.php')],
        { env: { ...process.env, WS_CONFIG: vor.config, PHP_CLI_SERVER_WORKERS: '4' }, stdio: 'ignore', detached: true }));
    }
    await warten(900);
    browser = await pw.chromium.launch({ args: ['--lang=de-DE'], env: { ...process.env, LANG: 'de_DE.UTF-8', LANGUAGE: 'de_DE:de', LC_ALL: 'de_DE.UTF-8' } });
    const ctx = {};
    const OPT = { locale: 'de-DE', timezoneId: 'Europe/Berlin', reducedMotion: 'reduce' };
    for (const wer of ['person', 'angebot', 'halb', 'einrichtung', 'team']) ctx[wer] = await browser.newContext(OPT);
    const einloggen = async (c, mail, passwort) => {
      const p = await c.newPage();
      await p.goto(basis.neu + '/einloggen');
      await p.fill('#email', mail); await p.fill('#passwort', passwort);
      await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=passwort]) button')]);
      return p;
    };
    await (await einloggen(ctx.person, vor.lea.email, vor.lea.passwort)).close();
    const t = await einloggen(ctx.team, vor.betreiber, vor.passwort);
    await t.waitForSelector('svg.qr[data-qr]', { timeout: 5000 });
    const geheim = new URL((await t.getAttribute('svg.qr', 'data-qr')).replace('otpauth://', 'http://')).searchParams.get('secret');
    await t.fill('#totp', execFileSync('php', [path.join(WURZEL, 'tools/tests/totp_code.php'), geheim], { encoding: 'utf8' }).trim());
    await Promise.all([t.waitForNavigation(), t.click('form:has(input[value=einrichten]) button')]);
    await t.goto(basis.neu + '/team');
    await t.close();
    // Zwischenzustände: Einmal-Link eingelöst (Nachrück-Angebot), zweiter Login-Schritt mit Code bzw. vor der Einrichtung
    const ang = await ctx.angebot.newPage();
    await ang.goto(basis.neu + vor.paula_links[0]);
    await Promise.all([ang.waitForNavigation(), ang.click('form:has(input[value=einloesen]) button')]);
    await ang.reload();
    await ang.close();
    await (await einloggen(ctx.halb, vor.betreiber, vor.passwort)).close();
    await (await einloggen(ctx.einrichtung, vor.ada.email, vor.ada.passwort)).close();

    const aufnehmen = async (wer, adresse, groesse, s) => {
      // Gäste: je Foto eine eigene Sitzung, sonst verbraucht ein Stand die Einmal-Meldung des anderen
      const c = wer === 'gast' ? await browser.newContext(OPT) : ctx[wer];
      const p = await c.newPage();
      try {
        await p.setViewportSize({ width: groesse[0], height: groesse[1] });
        const antwort = await p.goto(basis[s] + adresse);
        const ziel = p.url().replace(basis[s], '');
        await p.evaluate(() => document.fonts.ready);
        // Der Ordner des Codes steht auf der Statusseite (Cron-Befehl): in beiden Ständen gleich benennen
        await p.evaluate(ordner => document.querySelectorAll('input').forEach(i => { if (i.value.includes(ordner)) i.value = i.value.replace(ordner, '/code'); }), wurzeln[s]);
        await warten(await p.locator('iframe').count() ? 1000 : 200);
        const elemente = await p.evaluate(bedienelemente);
        await p.evaluate(() => window.scrollTo(0, 0));
        const zu = await p.screenshot({ fullPage: true });
        await p.evaluate(aufklappen);
        await warten(120);
        await p.evaluate(() => window.scrollTo(0, 0));
        const auf = await p.screenshot({ fullPage: true });
        return { status: antwort.status(), ziel, zu, auf, elemente };
      } finally { await (wer === 'gast' ? c : p).close(); }
    };
    const auftraege = [];
    for (const [wer, seiten] of Object.entries(seitenliste(vor))) {
      for (const [name, adresse] of seiten) {
        if (NUR.length && !NUR.some(x => name.startsWith(x))) continue;
        for (const [b, groesse] of Object.entries(BREITEN)) auftraege.push({ wer, name, adresse, b, groesse });
      }
    }
    if (!auftraege.length) throw new Error('Keine Seite passt zu WS_SEITEN.');
    const bilder = path.join(AUS, 'bilder');
    fs.mkdirSync(bilder, { recursive: true });
    const eins = async a => {
      let alt; let neu; let anders = [];
      // Bei Abweichung einmal wiederholen: Uhrzeit auf der Seite kann zwischen den Fotos umspringen
      for (let v = 0; v < 2; v++) {
        [alt, neu] = await Promise.all([aufnehmen(a.wer, a.adresse, a.groesse, 'alt'), aufnehmen(a.wer, a.adresse, a.groesse, 'neu')]);
        anders = ['zu', 'auf'].filter(z => !alt[z].equals(neu[z]));
        if (!anders.length) break;
      }
      verglichen += 2;
      if (process.env.WS_BILDER) fs.writeFileSync(path.join(bilder, `${a.name}-${a.b}.png`), neu.zu);
      if (alt.status !== neu.status || alt.ziel !== neu.ziel) abweichungen.push(`${a.name} ${a.b}: Antwort ${alt.status} ${alt.ziel} → ${neu.status} ${neu.ziel}`);
      if (['person', 'team'].includes(a.wer) && neu.ziel.startsWith('/einloggen')) abweichungen.push(`${a.name}: nicht eingeloggt`);
      if (neu.status >= 500) abweichungen.push(`${a.name}: HTTP ${neu.status}`);
      const stelle = neu.elemente.findIndex((x, i) => x !== alt.elemente[i]);
      if (stelle >= 0 || alt.elemente.length !== neu.elemente.length) {
        const i = stelle >= 0 ? stelle : neu.elemente.length;
        abweichungen.push(`${a.name} ${a.b} Bedienelemente: ${alt.elemente[i] ?? '(fehlt)'} → ${neu.elemente[i] ?? '(fehlt)'}`);
      }
      for (const z of anders) {
        const f = s => path.join(bilder, `${a.name}-${a.b}-${z}-${s}.png`);
        fs.writeFileSync(f('alt'), alt[z]); fs.writeFileSync(f('neu'), neu[z]);
        const r = spawnSync('compare', ['-metric', 'AE', f('alt'), f('neu'), f('unterschied')], { encoding: 'utf8' });
        abweichungen.push(`${a.name} ${a.b} ${z}: ${String(r.stderr).trim()} Pixel`);
      }
    };
    await Promise.all(Array.from({ length: ARBEITER }, async () => { for (let a = auftraege.shift(); a; a = auftraege.shift()) await eins(a); }));
  } finally {
    if (browser) await browser.close();
    server.forEach(s => { try { process.kill(-s.pid); } catch (e) { /* schon beendet */ } });
    aufraeumen();
  }
  abweichungen.sort().forEach(x => console.log('  ANDERS ' + x));
  console.log(`${verglichen} verglichen, ${abweichungen.length} Abweichungen gegen ${git('rev-parse', '--short', STAND)} (${Math.round((Date.now() - start) / 1000)} s)` + (abweichungen.length ? '; Bilder in ' + AUS : ''));
  process.exit(abweichungen.length ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
