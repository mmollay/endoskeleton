#!/usr/bin/env node
/*
 * Browsertest von jahreszeiten.js + jahreszeiten.css (Jahreszeiten für Webseiten, seit 3.83.0) in echtem Chromium.
 * Die Seite kommt über eine Scheinadresse (https://beispiel.test/) von einer Attrappe, die die zwei Dateien aus dem Kit ausliefert; jede andere Adresse wird abgebrochen und gezählt.
 * Geprüft wird, was nur ein echter Browser zeigt: alle vier Jahreszeiten per ?jahreszeit=, die Ebene zeichnet wirklich, ist für Klicks und Scrollen durchsichtig und verschiebt nichts,
 * bei „weniger Bewegung“ bleibt es still, der Schalter (Maus und Tastatur) schaltet und merkt sich die Wahl, die Abschalter, hell und dunkel, höchstens 30 Bilder pro Sekunde,
 * Obergrenze der Teilchen am Rechner und am Handy, Ruhe im verdeckten Tab, kein Netzwerk, kein Cookie, keine Konsolenfehler. Die Datumsregel prüft tests/jahreszeiten.test.php.
 *
 * Aufruf (kein npm install im Endoskeleton — Playwright kommt von außen):
 *   ES_PLAYWRIGHT=/home/pawbot/projects/panel/node_modules/playwright node ci/browser-jahreszeiten.js
 * Für Fotos auf einer eigenen Seite (alles freiwillig; ES_JZ_ZEITEN=winter nur für diese Jahreszeit): ES_JZ_FOTOS=<Zielordner> ES_JZ_SEITE=<Ordner mit index.html, heller Grund> ES_JZ_SEITE_DUNKEL=<Ordner mit index.html, dunkler Grund>
 *   → je Jahreszeit, hell und dunkel, 1440 und 390 Pixel breit: <zeit>-<hell|dunkel>-<breite>.png. Die Seite bekommt data-theme="dark", wenn sie dunkel ist.
 */
'use strict';

const pw = require(process.env.ES_PLAYWRIGHT || '/home/pawbot/projects/panel/node_modules/playwright');
const fs = require('fs');
const path = require('path');

const KIT = path.join(__dirname, '..');
const FOTOS = process.env.ES_JZ_FOTOS || '';
const SEITEN = { hell: process.env.ES_JZ_SEITE || '', dunkel: process.env.ES_JZ_SEITE_DUNKEL || '' };
const ZEITEN = ['fruehling', 'sommer', 'herbst', 'winter'];
const ZEILE = '<script src="jahreszeiten.js" defer></script>\n';
const TYPEN = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.jpg': 'image/jpeg', '.webp': 'image/webp', '.woff2': 'font/woff2' };
const problem = [];
let pruefungen = 0;
const ok = (bedingung, was) => { pruefungen++; if (!bedingung) { problem.push(was); } };

// Spion in jeder Seite: zählt Bilder (clearRect), Teilchen je Bild (arc, ellipse, drawImage) und Zugriffe auf Cookies.
const SPION = `(() => {
  const s = window.__jz = { bilder: 0, teilchen: 0, hoechst: 0, cookie: 0 };
  const c = CanvasRenderingContext2D.prototype;
  const klar = c.clearRect;
  c.clearRect = function (...a) { s.bilder++; s.hoechst = Math.max(s.hoechst, s.teilchen); s.teilchen = 0; return klar.apply(this, a); };
  for (const m of ['arc', 'ellipse', 'drawImage']) { const alt = c[m]; c[m] = function (...a) { s.teilchen++; return alt.apply(this, a); }; }
  const k = Object.getOwnPropertyDescriptor(Document.prototype, 'cookie');
  Object.defineProperty(Document.prototype, 'cookie', { configurable: true, get() { s.cookie++; return k.get.call(this); }, set(v) { s.cookie++; k.set.call(this, v); } });
})();`;
const MUSTERSEITE = (zeile, body = '') => `<!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Testseite</title>
<style>body { margin: 0; font-family: sans-serif; } section, header, footer { min-height: 900px; padding: 24px; box-sizing: border-box; } section:nth-of-type(odd) { background: #eee; }
button, a { font-size: 1.25rem; }</style></head>
<body${body}><header><h1>Willkommen</h1><p><a id="link" href="#unten">Zum Ende</a> <button id="knopf" type="button">Zähler</button></p></header>
<main><section id="eins"><h2>Erster Abschnitt</h2></section><section><h2>Zweiter Abschnitt</h2></section><section id="unten"><h2>Ende</h2></section></main>
<footer><p>Fuß</p></footer>
<script>window.klicks = 0; document.getElementById('knopf').addEventListener('click', () => { window.klicks++; });</script>
${zeile}</body></html>`;

function datei(ordner, pfad) {
  const ziel = path.join(ordner, pfad === '/' ? 'index.html' : decodeURIComponent(pfad));
  return ziel.startsWith(path.resolve(ordner)) && fs.existsSync(ziel) && fs.statSync(ziel).isFile() ? ziel : null;
}

/** Öffnet die Musterseite (oder die Fotoseite in o.ordner). Gesammelt: fremd (Anfragen außerhalb von beispiel.test), fehler (Konsole und unbehandelte Fehler). */
async function laden(browser, o = {}) {
  const kontext = await browser.newContext({ viewport: { width: o.breite || 1440, height: o.hoehe || 900 }, locale: 'de-AT', reducedMotion: o.still ? 'reduce' : 'no-preference', storageState: o.speicher });
  const stand = { fremd: [], fehler: [] };
  await kontext.addInitScript(SPION);
  for (const skript of o.init || []) { await kontext.addInitScript(skript); }
  await kontext.route('**/*', (r) => {
    const u = new URL(r.request().url());
    if (u.hostname !== 'beispiel.test') { stand.fremd.push(u.href); return r.abort(); }
    const name = path.basename(u.pathname);
    if (!o.ohne && ['jahreszeiten.js', 'jahreszeiten.css'].includes(name)) { return r.fulfill({ status: 200, contentType: TYPEN[path.extname(name)], body: fs.readFileSync(path.join(KIT, name)) }); }
    const lokal = o.ordner ? datei(o.ordner, u.pathname) : null;
    if (lokal !== null) {
      if (!lokal.endsWith('.html')) { return r.fulfill({ status: 200, contentType: TYPEN[path.extname(lokal)] || 'application/octet-stream', body: fs.readFileSync(lokal) }); }
      let html = fs.readFileSync(lokal, 'utf8').replace('</body>', (o.ohne ? '' : ZEILE) + '</body>');
      if (o.thema) { html = html.replace('<html ', `<html data-theme="${o.thema}" `); }
      return r.fulfill({ status: 200, contentType: TYPEN['.html'], body: html });
    }
    if (!o.ordner && u.pathname === '/') { return r.fulfill({ status: 200, contentType: TYPEN['.html'], body: MUSTERSEITE(o.ohne ? '' : ZEILE, o.body || '') }); }
    return r.fulfill({ status: 404, body: '' });
  });
  const page = await kontext.newPage();
  page.on('console', (m) => { if (['error', 'warning'].includes(m.type())) { stand.fehler.push(m.text()); } });
  page.on('pageerror', (e) => stand.fehler.push(String(e)));
  await page.goto('https://beispiel.test/' + (o.suche || ''));
  return { page, kontext, stand };
}
const an = (page) => page.waitForSelector('.jz-ebene.jz-an', { timeout: 4000 }).then(() => true, () => false);
const bilder = (page) => page.evaluate(() => window.__jz.bilder);
/** Zahl der nicht durchsichtigen Bildpunkte der Leinwand (so sieht man, dass wirklich gezeichnet wird). */
const gemalt = (page) => page.evaluate(() => {
  const c = document.querySelector('.jz-leinwand'); if (!c) { return -1; }
  const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data; let n = 0;
  for (let i = 3; i < d.length; i += 4) { if (d[i] > 0) { n++; } }
  return n;
});

(async () => {
  const browser = await pw.chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required'] });
  let messung = '';

  // 1. Alle vier Jahreszeiten per Adresse: die Ebene erscheint, zeichnet, ist durchsichtig für Klicks und Scrollen, der Schalter steht da; keine Konsolenfehler, nichts nach außen, kein Cookie.
  for (const zeit of ZEITEN) {
    const { page, kontext, stand } = await laden(browser, { suche: `?jahreszeit=${zeit}` });
    ok(await an(page), `${zeit}: die Ebene blendet ein`);
    await page.waitForTimeout(1500);
    const e = await page.evaluate(() => { const z = document.querySelector('.jz-ebene'), s = getComputedStyle(z), l = getComputedStyle(document.querySelector('.jz-leinwand')); return { zeit: z.dataset.jz, aria: z.getAttribute('aria-hidden'), pos: s.position, klick: s.pointerEvents, klickL: l.pointerEvents, ebenen: document.querySelectorAll('.jz-ebene').length, schalter: document.querySelectorAll('.jz-schalter').length }; });
    ok(e.zeit === zeit && e.aria === 'true' && e.pos === 'fixed' && e.klick === 'none' && e.klickL === 'none' && e.ebenen === 1 && e.schalter === 1, `${zeit}: Ebene fest, aria-hidden, ohne Klicks (${JSON.stringify(e)})`);
    const n = await gemalt(page);
    ok(n > 40, `${zeit}: es wird gezeichnet (${n} Bildpunkte)`);
    // Klick auf den Knopf und Link unter der Ebene, Scrollen mit dem Rad
    await page.click('#knopf'); await page.click('#link');
    ok(await page.evaluate(() => window.klicks) === 1, `${zeit}: der Knopf unter der Ebene reagiert`);
    ok(await page.evaluate(() => location.hash) === '#unten', `${zeit}: der Link unter der Ebene reagiert`);
    await page.evaluate(() => window.scrollTo(0, 0)); await page.mouse.move(700, 400); await page.mouse.wheel(0, 600); await page.waitForTimeout(300);
    ok(await page.evaluate(() => window.scrollY) > 100, `${zeit}: Scrollen mit dem Rad funktioniert`);
    ok(stand.fehler.length === 0, `${zeit}: keine Konsolenfehler (${stand.fehler.join(' | ')})`);
    ok(stand.fremd.length === 0, `${zeit}: keine fremde Adresse (${stand.fremd.join(' ')})`);
    ok((await kontext.cookies()).length === 0 && await page.evaluate(() => window.__jz.cookie) === 0, `${zeit}: kein Cookie`);
    await kontext.close();
  }

  // 2. Kein Layout-Sprung: dieselben Maße mit und ohne Skript.
  {
    const maße = async (ohne) => { const { page, kontext } = await laden(browser, { suche: '?jahreszeit=winter', ohne }); await page.waitForTimeout(1800); const r = await page.evaluate(() => ({ h: document.documentElement.scrollHeight, w: document.documentElement.scrollWidth, a: JSON.stringify(document.querySelector('#eins h2').getBoundingClientRect()) })); await kontext.close(); return JSON.stringify(r); };
    ok(await maße(true) === await maße(false), 'mit und ohne Skript sind alle Maße der Seite gleich (kein Layout-Sprung)');
  }

  // 3. Obergrenzen und Takt (Winter, Rechner und Handy), Messung der Last.
  for (const [was, breite, hoehe, grenze] of [['Rechner 1440', 1440, 900, 90], ['Handy 390', 390, 844, 40]]) {
    const { page, kontext } = await laden(browser, { suche: '?jahreszeit=winter', breite, hoehe });
    await an(page); await page.waitForTimeout(800);
    const cdp = await kontext.newCDPSession(page); await cdp.send('Performance.enable');
    const holen = async () => Object.fromEntries((await cdp.send('Performance.getMetrics')).metrics.map((m) => [m.name, m.value]));
    const b0 = await bilder(page), m0 = await holen(), t0 = Date.now();
    await page.waitForTimeout(4000);
    const sek = (Date.now() - t0) / 1000, b1 = await bilder(page), m1 = await holen();
    const fps = (b1 - b0) / sek, cpu = (m1.TaskDuration - m0.TaskDuration) / ((m1.Timestamp - m0.Timestamp) || sek) * 100;
    const mass = await page.evaluate(() => window.__jz.hoechst);
    ok(fps <= 31.5 && fps >= 12, `${was}: ${fps.toFixed(1)} Bilder pro Sekunde (höchstens 30)`);
    ok(mass > 0 && mass <= grenze, `${was}: höchstens ${grenze} Teilchen, gezeichnet bis zu ${mass}`);
    messung += `${was}: ${fps.toFixed(1)} B/s, ${mass} Teilchen, Hauptfaden ${cpu.toFixed(1)} %; `;
    const sch = await page.evaluate(() => { const x = getComputedStyle(document.querySelector('.jz-ebene'), '::after'); return { h: parseFloat(x.height), d: parseFloat(x.opacity), maske: /gradient/.test(x.maskImage || x.webkitMaskImage || '') }; });
    ok(sch.d <= 0.5 && sch.maske && (breite > 700 || sch.h <= 0.05 * hoehe + 1), `${was}: liegender Schnee höchstens Deckkraft 0,5 (${sch.d}), weicher Auslauf nach oben, am Handy höchstens 5 % Höhe (${sch.h} px)`);
    await kontext.close();
  }

  // 4. Ruhe im verdeckten Tab: kein Bild; danach geht es weiter.
  {
    const { page, kontext } = await laden(browser, { suche: '?jahreszeit=herbst' });
    await an(page); await page.waitForTimeout(500);
    await page.evaluate(() => { Object.defineProperty(document, 'hidden', { configurable: true, get: () => true }); document.dispatchEvent(new Event('visibilitychange')); });
    await page.waitForTimeout(150); const b0 = await bilder(page); await page.waitForTimeout(700);
    ok(await bilder(page) === b0, 'im verdeckten Tab wird nichts mehr gezeichnet');
    await page.evaluate(() => { delete document.hidden; document.dispatchEvent(new Event('visibilitychange')); });
    await page.waitForTimeout(500);
    ok(await bilder(page) > b0, 'nach der Rückkehr läuft es weiter');
    await kontext.close();
  }

  // 5. „Weniger Bewegung“: still. Der Schalter lädt zum Einschalten ein (Maus), die Wahl bleibt nach dem Neuladen, mit der Tastatur wieder aus.
  {
    const { page, kontext, stand } = await laden(browser, { suche: '?jahreszeit=winter', still: true });
    await page.waitForSelector('.jz-schalter', { timeout: 4000 }); await page.waitForTimeout(1500);
    ok(await page.locator('.jz-ebene.jz-an').count() === 0 && await bilder(page) === 0 && await gemalt(page) === 0, 'weniger Bewegung: nichts wird gezeichnet');
    ok(await page.getAttribute('.jz-schalter', 'aria-pressed') === 'false', 'weniger Bewegung: der Schalter steht auf „aus“ (aria-pressed=false)');
    ok(await page.evaluate(() => localStorage.getItem('es.jahreszeit')) === null, 'ohne Klick wird nichts gespeichert');
    await page.click('.jz-schalter');
    ok(await an(page) && await page.getAttribute('.jz-schalter', 'aria-pressed') === 'true', 'ein Klick schaltet auch bei weniger Bewegung ein');
    ok(await page.evaluate(() => localStorage.getItem('es.jahreszeit')) === 'an', 'die Wahl „an“ steht im Web-Speicher');
    await page.reload(); await page.waitForSelector('.jz-schalter');
    ok(await an(page), 'nach dem Neuladen gilt die gemerkte Wahl vor „weniger Bewegung“');
    await page.focus('.jz-schalter'); await page.keyboard.press('Space');
    await page.waitForFunction(() => !document.querySelector('.jz-ebene').classList.contains('jz-an'));
    ok(await page.getAttribute('.jz-schalter', 'aria-pressed') === 'false' && await page.evaluate(() => localStorage.getItem('es.jahreszeit')) === 'aus', 'Leertaste schaltet aus und merkt es');
    await page.keyboard.press('Enter');
    ok(await an(page) && await page.getAttribute('.jz-schalter', 'aria-pressed') === 'true', 'Enter schaltet wieder ein');
    const fokus = await page.evaluate(() => { const s = getComputedStyle(document.querySelector('.jz-schalter')); return { w: s.outlineWidth, st: s.outlineStyle, h: document.querySelector('.jz-schalter').getBoundingClientRect().height }; });
    ok(fokus.st === 'solid' && fokus.w === '2px' && fokus.h >= 44, `sichtbarer Fokus und mindestens 44 px hoch (${JSON.stringify(fokus)})`);
    ok(stand.fehler.length === 0, `weniger Bewegung: keine Konsolenfehler (${stand.fehler.join(' | ')})`);
    await kontext.close();
  }

  // 6. Ohne Bewegungswunsch: ausschalten per Klick, nach dem Neuladen bleibt es aus; bei gesperrtem Web-Speicher gilt es bis zum Neuladen, ohne Fehler.
  {
    const { page, kontext } = await laden(browser, { suche: '?jahreszeit=sommer' });
    await an(page); await page.click('.jz-schalter');
    await page.waitForFunction(() => !document.querySelector('.jz-ebene').classList.contains('jz-an'));
    await page.waitForTimeout(1700);
    const b0 = await bilder(page); await page.waitForTimeout(400);
    ok(await bilder(page) === b0 && await gemalt(page) === 0, 'nach „aus“ ruht die Ebene und die Leinwand ist leer');
    await page.reload(); await page.waitForSelector('.jz-schalter'); await page.waitForTimeout(1200);
    ok(await page.locator('.jz-ebene.jz-an').count() === 0, 'nach dem Neuladen bleibt es aus (gemerkte Wahl)');
    await kontext.close();
    const sperre = `Object.defineProperty(window, 'localStorage', { configurable: true, get() { throw new DOMException('gesperrt', 'SecurityError'); } });`;
    const z = await laden(browser, { suche: '?jahreszeit=sommer', init: [sperre] });
    await an(z.page); await z.page.click('.jz-schalter'); await z.page.waitForFunction(() => !document.querySelector('.jz-ebene').classList.contains('jz-an'));
    ok(z.stand.fehler.length === 0 && await z.page.getAttribute('.jz-schalter', 'aria-pressed') === 'false', `ohne Web-Speicher: Schalter geht, kein Fehler (${z.stand.fehler.join(' | ')})`);
    await z.kontext.close();
  }

  // 7. Abschalter und Steuerung: data-jahreszeit am body, die Adresse geht vor, Unsinn = auto, „aus“ = nichts, auch kein Schalter.
  {
    for (const [was, o, erwartet] of [
      ['data-jahreszeit="aus"', { body: ' data-jahreszeit="aus"' }, null], ['?jahreszeit=aus', { suche: '?jahreszeit=aus' }, null], ['data-jahreszeit="herbst"', { body: ' data-jahreszeit="herbst"' }, 'herbst'],
      ['Adresse vor Attribut', { body: ' data-jahreszeit="aus"', suche: '?jahreszeit=sommer' }, 'sommer'], ['Unsinn in der Adresse = auto', { suche: '?jahreszeit=sturm' }, 'auto'], ['ohne Attribut = auto', {}, 'auto'],
    ]) {
      const { page, kontext, stand } = await laden(browser, o);
      await page.waitForTimeout(1500);
      const ist = await page.evaluate(() => { const z = document.querySelector('.jz-ebene'); return { zeit: z ? z.dataset.jz : null, schalter: document.querySelectorAll('.jz-schalter').length, heute: window.EndoJahreszeit.fuer(new Date()) }; });
      const soll = erwartet === 'auto' ? ist.heute : erwartet;
      ok(ist.zeit === soll && ist.schalter === (soll === null ? 0 : 1), `${was}: ${soll === null ? 'nichts, auch kein Schalter' : soll} (ist ${JSON.stringify(ist)})`);
      ok(stand.fehler.length === 0, `${was}: keine Konsolenfehler`);
      await kontext.close();
    }
  }

  // 8. Hell und dunkel: im dunklen Thema (data-theme) keine Kontur um die Flocken, im hellen eine feine; der Schalter ist in beiden lesbar.
  {
    const { page, kontext } = await laden(browser, { suche: '?jahreszeit=winter' });
    await an(page);
    const stil = () => page.evaluate(() => { const s = getComputedStyle(document.querySelector('.jz-ebene')), k = getComputedStyle(document.querySelector('.jz-schalter')); return { glow: s.getPropertyValue('--jz-rand').trim(), hang: s.getPropertyValue('--jz-hang').trim(), kern: s.getPropertyValue('--jz-f1').trim(), schalterGrund: k.backgroundColor, schalterText: k.color }; });
    const hell = await stil();
    await page.evaluate(() => { document.documentElement.dataset.theme = 'dark'; });
    const dunkel = await stil();
    ok(hell.glow !== dunkel.glow && hell.kern !== dunkel.kern, `Flocken: je ein Glühen für hell und dunkel (${hell.glow} / ${dunkel.glow})`);
    ok(hell.hang !== dunkel.hang && hell.schalterGrund !== dunkel.schalterGrund && hell.schalterText !== dunkel.schalterText, 'Schimmer und Schalter haben je eine helle und eine dunkle Fassung');
    // Liegender Schnee: etwa 8 % der Höhe, fängt keine Klicks, einstellbar und abschaltbar.
    const schnee = () => page.evaluate(() => { const s = getComputedStyle(document.querySelector('.jz-ebene'), '::after'); return { h: parseFloat(s.height), klick: s.pointerEvents, deckkraft: s.opacity, bg: s.backgroundImage.split('radial-gradient').length - 1 }; });
    let sn = await schnee();
    ok(Math.abs(sn.h - 72) < 2 && sn.klick === 'none' && sn.bg === 6, `liegender Schnee: 8 % der Höhe (${sn.h} px), ohne Klicks, sechs Hügel (${JSON.stringify(sn)})`);
    ok(parseFloat(sn.deckkraft) <= 0.5, `liegender Schnee: Deckkraft höchstens 0,5 (${sn.deckkraft}), Inhalt darunter bleibt lesbar`);
    await page.addStyleTag({ content: ':root { --jz-schnee-hoehe: 0px; }' });
    sn = await schnee();
    ok(sn.h === 0, `--jz-schnee-hoehe: 0px schaltet den liegenden Schnee ab (${sn.h})`);
    // Eine Seite darf Farben und Dichte über Variablen abstimmen (hier: Dichte 0 = keine Teilchen).
    await page.addStyleTag({ content: ':root { --jz-dichte: 0; --jz-winter-1: #ff0000; }' });
    await page.waitForTimeout(100);
    const farbe = await page.evaluate(() => getComputedStyle(document.querySelector('.jz-ebene')).getPropertyValue('--jz-f1').trim());
    ok(farbe === '#ff0000', `die Seite stimmt die Flockenfarbe über --jz-winter-1 ab (${farbe})`);
    await kontext.close();
  }

  // 9. Fotos (nur mit ES_JZ_FOTOS): je Jahreszeit, hell und dunkel, 1440 und 390 Pixel breit.
  if (FOTOS !== '') {
    fs.mkdirSync(FOTOS, { recursive: true });
    for (const zeit of (process.env.ES_JZ_ZEITEN ? process.env.ES_JZ_ZEITEN.split(',') : ZEITEN)) {
      for (const ton of ['hell', 'dunkel']) {
        for (const [breite, hoehe] of [[1440, 900], [390, 844]]) {
          const { page, kontext } = await laden(browser, { suche: `?jahreszeit=${zeit}`, breite, hoehe, ordner: SEITEN[ton] || undefined, thema: ton === 'dunkel' ? 'dark' : undefined });
          await an(page); await page.waitForTimeout(4500);
          await page.screenshot({ path: path.join(FOTOS, `${zeit}-${ton}-${breite}.png`) });
          await kontext.close();
        }
      }
    }
  }

  await browser.close();
  console.log('Messung (Winter, vier Sekunden, Chromium ohne Grafikkarte): ' + messung);
  if (problem.length > 0) {
    console.log(`FEHLER — ${problem.length} Problem(e), ${pruefungen - problem.length} Prüfung(en) bestanden\n` + problem.map((p) => '  ✗ ' + p).join('\n'));
    process.exit(1);
  }
  console.log(`OK — ${pruefungen} Prüfung(en) bestanden (jahreszeiten.js und jahreszeiten.css in Chromium)`);
})().catch((e) => { console.error('Abbruch: ' + (e && e.stack || e)); process.exit(2); });
