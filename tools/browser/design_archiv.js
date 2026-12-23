/*
 * Design-Archiv (AP-26, E-95): hält das Erscheinungsbild der App fest, damit es
 * ohne Server ansehbar bleibt. Mit dem Test-Beispieldatensatz entstehen:
 *
 *   komponenten.html   Komponentenblatt in einer Datei (CSS, Schriften, Bilder eingebettet)
 *   beispiele/         eine Mail (HTML) und die Teilnahmebescheinigung (PDF)
 *   bilder/            Fotos der wichtigsten Seiten, Handy (390 px) und Desktop (1440 px)
 *   original/          Kopien der Gestaltungsdateien in der Ordnerstruktur des Repos
 *
 * Einrichtung wie beim Browser-Durchlauf (bash tools/browser/einrichten.sh),
 * Testdatenbank über WS_TEST_DB_* (wird geleert!). Braucht pdftoppm und convert.
 *
 *   node tools/browser/design_archiv.js <zielordner>
 *
 * Der Zielordner darf noch keine dieser Teile enthalten: Ein Archiv wird nie überschrieben.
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
const OEFFENTLICH = path.join(WURZEL, 'server', 'public');
if (!process.argv[2]) {
  console.error('Aufruf: node tools/browser/design_archiv.js <zielordner>');
  process.exit(2);
}
const ZIEL = path.resolve(process.argv[2]);
for (const teil of ['komponenten.html', 'beispiele', 'bilder', 'original']) {
  if (fs.existsSync(path.join(ZIEL, teil))) {
    console.error('Im Zielordner liegt schon „' + teil + '“ – ein Archiv wird nicht überschrieben.');
    process.exit(2);
  }
}
const ROH = fs.mkdtempSync(path.join(os.tmpdir(), 'ws-archiv-'));

/** Dateien, die das Aussehen bestimmen: Website, Mails, PDF. */
const ORIGINALE = [
  'server/public/assets/site.css', 'server/public/assets/fonts', 'server/public/assets/logo', 'server/public/assets/icons',
  'server/public/favicon.ico', 'server/public/favicon.svg', 'server/public/apple-touch-icon.png', 'server/public/icon-512.png',
  'server/lib/html_lib.php', 'server/lib/formular_lib.php', 'server/lib/mail_html_lib.php', 'server/lib/zertifikat_lib.php',
  'server/seiten/team_komponenten.php', 'server/pdf',
];

const SEITEN = {
  gast: [['startseite', '/'], ['anmelden', '/anmelden'], ['einloggen', '/einloggen']],
  person: [['meine-anmeldung', '/deine-anmeldung']],
  team: [['team-uebersicht', '/team'], ['team-personen', '/team/personen'], ['team-programm', '/team/programm'], ['team-statistik', '/team/statistik'],
    ['team-mailings', '/team/mailings?id={mailing}'], ['team-einstellungen', '/team/einstellungen'], ['komponenten', '/team/komponenten']],
};
const BREITEN = { handy: [390, 844], desktop: [1440, 900] };

function php(args, config) {
  return execFileSync('php', args, { env: { ...process.env, WS_CONFIG: config }, encoding: 'utf8' });
}

const ARTEN = { '.woff2': 'font/woff2', '.svg': 'image/svg+xml', '.png': 'image/png', '.ico': 'image/x-icon' };
/** Datei unter public/ als data-Adresse. */
function eingebettet(rel) {
  const datei = path.join(OEFFENTLICH, rel.replace(/\?.*$/, ''));
  return 'data:' + ARTEN[path.extname(datei)] + ';base64,' + fs.readFileSync(datei).toString('base64');
}

/** Gerendertes Komponentenblatt in eine Datei ohne Server umbauen. */
function ohneServer(html) {
  const css = fs.readFileSync(path.join(OEFFENTLICH, 'assets/site.css'), 'utf8')
    .replace(/url\("?([^")]+)"?\)/g, (_, u) => 'url("' + eingebettet(u.startsWith('/') ? u : 'assets/' + u) + '")');
  const skripte = [...html.matchAll(/<script src="\/(assets\/[^"?]+)[^"]*"[^>]*><\/script>/g)].map(m => m[1]);
  const js = skripte.map(s => fs.readFileSync(path.join(OEFFENTLICH, s), 'utf8')).join('\n');
  if (/<\/script/i.test(js)) throw new Error('Ein Skript enthält </script> und lässt sich nicht einbetten.');
  // Knöpfe und Links sind Beispiele: nichts absenden, nur Sprünge auf der Seite
  const still = 'document.addEventListener("submit",function(e){e.preventDefault();});'
    + 'document.addEventListener("click",function(e){var a=e.target.closest("a[href]");if(a&&a.getAttribute("href").charAt(0)!=="#"){e.preventDefault();}});';
  // basis.js springt beim Laden zur ersten Fehlermeldung; im Komponentenblatt ist sie nur ein Beispiel
  const oben = 'window.addEventListener("load",function(){if(!location.hash){setTimeout(function(){window.scrollTo(0,0);},0);}});';
  html = html
    .replace(/<link rel="stylesheet"[^>]*>/, () => '<style>' + css + '</style>')
    .replace(/<script src="[^"]*"[^>]*><\/script>/g, '')
    .replace(/<meta name="csrf"[^>]*>/g, '')
    .replace(/<input type="hidden" name="csrf"[^>]*>/g, '')
    .replace(/(src|href)="\/((?:assets\/|favicon|apple-touch|icon-)[^"]*)"/g, (_, a, u) => a + '="' + eingebettet(u) + '"');
  const rest = html.replace(/<pre[\s\S]*?<\/pre>/g, '').match(/(?:src="|url\("?)(?!data:)[^")]+/g);
  if (rest) throw new Error('Nicht eingebettet: ' + [...new Set(rest)].join(', '));
  if (/name="csrf"/.test(html)) throw new Error('Im Komponentenblatt steht noch ein CSRF-Wert.');
  return html.replace('</body>', () => '<script>' + still + '\n' + js + '\n' + oben + '</script></body>');
}

(async () => {
  for (const o of ORIGINALE) fs.cpSync(path.join(WURZEL, o), path.join(ZIEL, 'original', o), { recursive: true });
  fs.mkdirSync(path.join(ZIEL, 'bilder'), { recursive: true });
  fs.mkdirSync(path.join(ZIEL, 'beispiele'), { recursive: true });

  const vor = JSON.parse(php([path.join(WURZEL, 'tools/browser/vorbereiten.php'), ROH], ''));
  // Bescheinigung, Bestätigungsmail von Lea (Workshops) und ein realistischer Verlauf für die Statistik
  const lib = `require '${WURZEL}/server/bootstrap.php'; require '${WURZEL}/server/testdaten/beispieldaten.php';`;
  php(['-r', `${lib}
    file_put_contents('${ZIEL}/beispiele/zertifikat.pdf', zertifikat_pdf(zertifikat_beispiel()));
    db_ausfuehren('UPDATE anmeldung SET erstellt_am = erstellt_am - INTERVAL (id * 3) DAY, bestaetigt_am = bestaetigt_am - INTERVAL (id * 3) DAY WHERE bestaetigt_am IS NOT NULL');
    mail_vorlage_einreihen('${vor.lea.email}', 'bestaetigt', ['vorname' => 'Lea', 'uebersicht' => anm_uebersicht_text(${Number(vor.lea_id)})]);
    $m = db_wert('SELECT html FROM mail_ausgang ORDER BY id DESC LIMIT 1');
    file_put_contents('${ZIEL}/beispiele/mail.html', mail_logo_einsetzen((string)$m, 'data:image/png;base64,' . base64_encode((string)file_get_contents(mail_logo()[1]))));
    db_ausfuehren('DELETE FROM mail_ausgang');`], vor.config);
  php([path.join(WURZEL, 'server/cli/jobs.php')], vor.config);
  const klein = (roh, name, breite) => {
    execFileSync('convert', [roh, '-resize', breite + 'x>', '-strip', '+dither', '-colors', '256', 'PNG8:' + path.join(ZIEL, 'bilder', name + '.png')]);
    console.log('  bilder/' + name + '.png');
  };
  execFileSync('pdftoppm', ['-png', '-r', '110', '-singlefile', path.join(ZIEL, 'beispiele/zertifikat.pdf'), path.join(ROH, 'zertifikat')]);
  klein(path.join(ROH, 'zertifikat.png'), 'zertifikat', 1000);

  const port = 19000 + Math.floor(Math.random() * 900);
  const basis = `http://127.0.0.1:${port}`;
  const server = spawn('php', ['-d', 'output_buffering=0', '-S', `127.0.0.1:${port}`, '-t', OEFFENTLICH, path.join(OEFFENTLICH, 'index.php')],
    { env: { ...process.env, WS_CONFIG: vor.config }, stdio: 'ignore' });
  await new Promise(r => setTimeout(r, 700));
  const browser = await pw.chromium.launch({ args: ['--lang=de-DE'], env: { ...process.env, LANG: 'de_DE.UTF-8', LANGUAGE: 'de_DE:de', LC_ALL: 'de_DE.UTF-8' } });
  try {
    const ctx = {};
    for (const wer of Object.keys(SEITEN)) ctx[wer] = await browser.newContext({ locale: 'de-DE', timezoneId: 'Europe/Berlin' });
    const einloggen = async (c, mail, passwort) => {
      const p = await c.newPage();
      await p.goto(basis + '/einloggen');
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
    await t.goto(basis + '/team');

    const blatt = await ctx.team.request.get(basis + '/team/komponenten');
    if (!blatt.ok()) throw new Error('Komponentenblatt: HTTP ' + blatt.status());
    fs.writeFileSync(path.join(ZIEL, 'komponenten.html'), ohneServer(await blatt.text()));
    console.log('  komponenten.html');

    for (const [geraet, [w, h]] of Object.entries(BREITEN)) {
      for (const [wer, seiten] of Object.entries(SEITEN)) {
        for (const [name, adresse] of seiten) {
          const p = await ctx[wer].newPage();
          await p.setViewportSize({ width: w, height: h });
          const antwort = await p.goto(basis + adresse.replace('{mailing}', vor.mailing_entwurf));
          if (!antwort.ok()) throw new Error(adresse + ': HTTP ' + antwort.status());
          await p.evaluate(() => document.fonts.ready);
          await p.waitForTimeout(name === 'team-mailings' ? 900 : 250);
          await p.evaluate(() => window.scrollTo(0, 0));
          const roh = path.join(ROH, name + '-' + geraet + '.png');
          await p.screenshot({ path: roh, fullPage: true });
          klein(roh, name + '-' + geraet, w);
          await p.close();
        }
      }
    }
    // Mail wie im Mailprogramm und Nachweis, dass das Komponentenblatt ohne Server steht
    const p = await browser.newPage({ viewport: { width: 700, height: 900 } });
    const fehler = [];
    p.on('console', m => { if (m.type() === 'error') fehler.push(m.text()); });
    p.on('pageerror', e => fehler.push(String(e)));
    p.on('request', r => { if (!/^(file|data|blob):/.test(r.url())) fehler.push('Abruf ' + r.url()); });
    await p.goto('file://' + path.join(ZIEL, 'beispiele/mail.html'));
    await p.screenshot({ path: path.join(ROH, 'mail.png'), fullPage: true });
    klein(path.join(ROH, 'mail.png'), 'mail', 700);
    await p.setViewportSize({ width: 1440, height: 900 });
    await p.goto('file://' + path.join(ZIEL, 'komponenten.html'));
    const schriften = await p.evaluate(async () => {
      await document.fonts.ready;
      return [...document.fonts].filter(f => f.status === 'loaded').map(f => f.family.replace(/"/g, '') + ' ' + f.weight);
    });
    await p.waitForTimeout(250);
    if (await p.evaluate(() => window.scrollY) !== 0) fehler.push('Seite beginnt nicht oben');
    await p.screenshot({ path: path.join(ROH, 'ohne-server.png'), fullPage: true });
    console.log('  ohne Server geöffnet: ' + schriften.length + ' Schriftschnitte geladen, ' + fehler.length + ' Fehler; Foto ' + path.join(ROH, 'ohne-server.png'));
    if (fehler.length > 0 || schriften.length === 0) throw new Error('Komponentenblatt ohne Server: ' + fehler.join(' | '));
  } finally {
    await browser.close();
    server.kill();
  }
  console.log('Archiv in ' + ZIEL);
})().catch(e => { console.error(e); process.exit(1); });
