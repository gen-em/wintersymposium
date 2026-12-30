/*
 * Bilder für die README (E-77): Startseite, Programm, Anmeldung, Meine
 * Anmeldung, Team-Übersicht, Programm-Pflege, Statistik, Mailing-Editor und
 * Teilnahmebescheinigung – mit dem Test-Beispieldatensatz. Name, Farben und
 * Bilder im Repo sind neutral; mit eingesetzten echten Werten bricht das Skript
 * ab, damit sie nicht in docs/bilder/ landen.
 *
 * Einrichtung wie beim Browser-Durchlauf (bash tools/browser/einrichten.sh),
 * Testdatenbank über WS_TEST_DB_* (wird geleert!). Braucht pdftoppm und
 * convert (ImageMagick) für die Bescheinigung und das Verkleinern.
 *
 *   node tools/browser/readme_bilder.js
 *
 * Schreibt nach docs/bilder/ (überschreibt die vorhandenen Bilder).
 */
'use strict';
if (require('fs').existsSync('/opt/ws-browsers')) {
  process.env.PLAYWRIGHT_BROWSERS_PATH = '/opt/ws-browsers';
}
const pw = require('playwright');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { spawn, execFileSync } = require('child_process');

const WURZEL = path.resolve(__dirname, '..', '..');
const ZIEL = path.join(WURZEL, 'docs', 'bilder');
const ROH = fs.mkdtempSync(path.join(os.tmpdir(), 'ws-readme-'));

function php(args, config) {
  return execFileSync('php', args, { env: { ...process.env, WS_CONFIG: config }, encoding: 'utf8' });
}
function totpCode(uri) {
  const geheim = new URL(uri.replace('otpauth://', 'http://')).searchParams.get('secret');
  return execFileSync('php', [path.join(WURZEL, 'tools/tests/totp_code.php'), geheim], { encoding: 'utf8' }).trim();
}

/** Foto: Fenster (oder Element), danach auf die Zielbreite verkleinert und als PNG mit 256 Farben gespeichert. */
async function foto(p, name, opt = {}) {
  await p.waitForTimeout(300);
  const roh = path.join(ROH, name + '.png');
  if (opt.element) {
    await p.evaluate(() => { document.querySelector('.kopf').style.position = 'static'; }); // stehende Kopfleiste nicht im Ausschnitt
    await p.locator(opt.element).first().screenshot({ path: roh });
  } else {
    await p.screenshot({ path: roh, fullPage: !!opt.ganz, clip: opt.clip });
  }
  const breite = opt.breite || 1200;
  execFileSync('convert', [roh, '-resize', breite + 'x>', '-strip', '+dither', '-colors', '256', 'PNG8:' + path.join(ZIEL, name + '.png')]);
  console.log('  ' + name + '.png');
}

(async () => {
  if (!fs.readFileSync(path.join(WURZEL, 'server/lib/gestaltung_lib.php'), 'utf8').includes("MARKE_NAME = 'Musterakademie'")) throw new Error('Hier sind die echten Werte eingesetzt: keine Bilder für die README.');
  fs.mkdirSync(ZIEL, { recursive: true });
  const vor = JSON.parse(php([path.join(WURZEL, 'tools/browser/vorbereiten.php'), ROH], ''));
  // Teilnahmebescheinigung als Bild
  php(['-r', `require '${path.join(WURZEL, 'server/bootstrap.php')}'; require '${path.join(WURZEL, 'server/testdaten/beispieldaten.php')}';
    file_put_contents('${path.join(ROH, 'zertifikat.pdf')}', zertifikat_pdf(zertifikat_beispiel()));
    db_ausfuehren('UPDATE anmeldung SET erstellt_am = erstellt_am - INTERVAL (id * 3) DAY, bestaetigt_am = bestaetigt_am - INTERVAL (id * 3) DAY WHERE bestaetigt_am IS NOT NULL');`], vor.config);
  // Hintergrund-Jobs einmal laufen lassen: sonst meldet die Übersicht „Cron noch nie gelaufen“
  php([path.join(WURZEL, 'server/cli/jobs.php')], vor.config);
  execFileSync('pdftoppm', ['-png', '-r', '110', '-singlefile', path.join(ROH, 'zertifikat.pdf'), path.join(ROH, 'zertifikat-roh')]);
  execFileSync('convert', [path.join(ROH, 'zertifikat-roh.png'), '-resize', '700x>', '-strip', '+dither', '-colors', '256', 'PNG8:' + path.join(ZIEL, 'zertifikat.png')]);
  console.log('  zertifikat.png');

  const port = 19000 + Math.floor(Math.random() * 900);
  const basis = `http://127.0.0.1:${port}`;
  const server = spawn('php', ['-d', 'output_buffering=0', '-S', `127.0.0.1:${port}`, '-t', path.join(WURZEL, 'server/public'), path.join(WURZEL, 'server/public/index.php')],
    { env: { ...process.env, WS_CONFIG: vor.config }, stdio: 'ignore' });
  await new Promise(r => setTimeout(r, 700));
  const deUmgebung = { ...process.env, LANG: 'de_DE.UTF-8', LANGUAGE: 'de_DE:de', LC_ALL: 'de_DE.UTF-8' };
  const browser = await pw.chromium.launch({ args: ['--lang=de-DE'], env: deUmgebung });
  try {
    const neuerKontext = (w, h) => browser.newContext({ viewport: { width: w, height: h }, locale: 'de-DE', timezoneId: 'Europe/Berlin' });

    // Öffentlich: Startseite (Desktop und Handy), Programm, Anmeldung
    let ctx = await neuerKontext(1440, 900);
    let p = await ctx.newPage();
    await p.goto(basis + '/');
    await foto(p, 'startseite');
    await foto(p, 'programm', { element: '.kapitel-liste' });
    await p.goto(basis + '/anmelden');
    await p.locator('#workshops').scrollIntoViewIfNeeded();
    await p.evaluate(() => window.scrollBy(0, -120));
    await foto(p, 'anmeldung');
    await ctx.close();

    ctx = await neuerKontext(390, 844);
    p = await ctx.newPage();
    await p.goto(basis + '/');
    await foto(p, 'startseite-handy', { breite: 390 });
    await ctx.close();

    // Teilnehmende: Meine Anmeldung (Lea mit Konto)
    ctx = await neuerKontext(1440, 900);
    p = await ctx.newPage();
    await p.goto(basis + '/einloggen');
    await p.fill('#email', vor.lea.email); await p.fill('#passwort', vor.lea.passwort);
    await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=passwort]) button')]);
    await p.goto(basis + '/deine-anmeldung');
    await foto(p, 'meine-anmeldung');
    await ctx.close();

    // Team: BetreiberIn mit Einrichtung des zweiten Faktors
    ctx = await neuerKontext(1440, 900);
    p = await ctx.newPage();
    await p.goto(basis + '/einloggen');
    await p.fill('#email', vor.betreiber); await p.fill('#passwort', vor.passwort);
    await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=passwort]) button')]);
    await p.waitForSelector('svg.qr[data-qr]', { timeout: 5000 });
    await p.fill('#totp', totpCode(await p.getAttribute('svg.qr', 'data-qr')));
    await Promise.all([p.waitForNavigation(), p.click('form:has(input[value=einrichten]) button')]);
    await p.goto(basis + '/team');
    await foto(p, 'team-uebersicht');
    // Programm-Pflege (AP-25): Tagesplan über die volle Breite
    await p.goto(basis + '/team/programm');
    await foto(p, 'team-programm', { element: '.pg-plan' });
    await p.goto(basis + '/team/statistik');
    await foto(p, 'team-statistik');
    await p.goto(basis + '/team/mailings?id=' + vor.mailing_entwurf);
    await p.waitForTimeout(800); // Vorschau im iframe
    await foto(p, 'team-mailing');
    await ctx.close();
  } finally {
    await browser.close();
    server.kill();
  }
  console.log('Bilder in ' + path.relative(WURZEL, ZIEL) + '/');
})().catch(e => { console.error(e); process.exit(1); });
