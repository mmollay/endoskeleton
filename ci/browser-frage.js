#!/usr/bin/env node
/*
 * Browsertest von frage.js + frage.css (eine Frage an Besucher) und abschnitte.js (wo steigen Besucher aus), seit 3.82.0, in echtem Chromium.
 * Die Seite kommt über eine Scheinadresse (https://beispiel.test/) von einer Attrappe, die die drei Dateien aus dem Kit ausliefert; das Panel ist ebenfalls
 * eine Attrappe (GET /lp/frage liefert die Frage, jede Meldung wird abgefangen und mit 204 beantwortet) — es geht nie etwas hinaus.
 * Geprüft wird, was nur ein echter Browser zeigt: Die Karte erscheint nach Rollen oder Zeit, liegt unten und nie über der Mitte, nimmt keinen Fokus, ist mit
 * der Tastatur bedienbar, kommt nach Antwort oder Schließen nicht wieder; die Meldungen gehen als Formularfelder; die Abschnitte werden beim Verlassen gemeldet.
 * Die Logik im Einzelnen (Grenzen, Stör-Fälle) prüft tests/frage.test.php.
 *
 * Aufruf (kein npm install im Endoskeleton — Playwright kommt von außen):
 *   ES_PLAYWRIGHT=/home/pawbot/projects/panel/node_modules/playwright node ci/browser-frage.js
 * Für Fotos auf einer eigenen Seite (alles freiwillig; ES_FRAGE_HINWEIS=<Selektor des Knopfs, der einen Hinweis der Seite schließt>): ES_FRAGE_SEITE=<Ordner mit index.html> ES_FRAGE_HOST=<Domain der Seite> ES_FRAGE_JSON=<Datei mit der Frage>
 *   ES_FRAGE_FOTOS=<Zielordner> ES_FRAGE_REST=weiter (Dateien, die im Ordner fehlen, und fremde Adressen wie Schriften aus dem Netz holen; das Panel bleibt Attrappe).
 */
'use strict';

const pw = require(process.env.ES_PLAYWRIGHT || '/home/pawbot/projects/panel/node_modules/playwright');
const fs = require('fs');
const path = require('path');

const KIT = path.join(__dirname, '..');
const HOST = process.env.ES_FRAGE_HOST || 'beispiel.test';
const ORDNER = process.env.ES_FRAGE_SEITE || '';
const FOTOS = process.env.ES_FRAGE_FOTOS || '';
const REST = process.env.ES_FRAGE_REST === 'weiter';
const HINWEIS = process.env.ES_FRAGE_HINWEIS || '';   // Knopf, der einen Hinweis der eigenen Seite schließt (z. B. Cookie-Hinweis): Solange er offen ist, darf die Frage nicht kommen.
const FRAGE = process.env.ES_FRAGE_JSON ? JSON.parse(fs.readFileSync(process.env.ES_FRAGE_JSON, 'utf8')) : { id: 7, frage: 'Warst du schon einmal hier?', antworten: [
  { text: 'Ja', folge: 'Schön, dass du wieder da bist.', knopf: 'Zu den Terminen', ziel: '#termine' },
  { text: 'Nein', folge: 'Dann lies zuerst, wie es abläuft.', knopf: 'So läuft es ab', ziel: '#ablauf' },
] };
const ZEILEN = `<script src="frage.js" data-quelle="web:${HOST}" defer></script>\n<script src="abschnitte.js" data-quelle="web:${HOST}" defer></script>\n`;
const TYPEN = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.jpg': 'image/jpeg', '.webp': 'image/webp', '.woff2': 'font/woff2' };
const problem = [];
let pruefungen = 0;
const ok = (bedingung, was) => { pruefungen++; if (!bedingung) { problem.push(was); } };

const DNT = `Object.defineProperty(Navigator.prototype, 'doNotTrack', { configurable: true, get: () => '1' });`;
const MUSTERSEITE = `<!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Testseite</title>
<style>body { margin: 0; font-family: sans-serif; } section, header, footer { min-height: 900px; padding: 24px; box-sizing: border-box; } section:nth-of-type(odd) { background: #eee; }</style></head>
<body><header><h1>Willkommen</h1></header>
<main><section id="ablauf"><h2>So läuft es ab</h2></section><section><h2>Preise &amp; Größen</h2></section>
<section id="termine"><h2>Termine</h2><form><label>Name <input id="feld" type="text"></label></form></section><section><p>Ohne Überschrift</p></section></main>
<footer><p>Fuß</p></footer>
${ZEILEN}</body></html>`;

function datei(pfad) {
  if (ORDNER === '') { return null; }
  const ziel = path.join(ORDNER, pfad === '/' ? 'index.html' : decodeURIComponent(pfad));
  return ziel.startsWith(path.resolve(ORDNER)) && fs.existsSync(ziel) && fs.statSync(ziel).isFile() ? ziel : null;
}

/** Öffnet die Seite. Gesammelt: meldungen (Pfad, Inhaltstyp, Felder), abrufe (GET ans Panel), fehler (Konsole und unbehandelte Fehler). */
async function laden(browser, o = {}) {
  const kontext = await browser.newContext({ viewport: { width: o.breite || 1440, height: o.hoehe || 900 }, locale: 'de-AT' });
  const stand = { meldungen: [], abrufe: [], fehler: [] };
  for (const skript of o.init || []) { await kontext.addInitScript(skript); }
  await kontext.route('**/*', (r) => {
    const anfrage = r.request(), u = new URL(anfrage.url());
    if (u.hostname === 'panel.ssi.at') {
      if (anfrage.method() === 'GET' && u.pathname === '/lp/frage') {
        stand.abrufe.push(u.search);
        return r.fulfill({ status: 200, contentType: 'application/json', headers: { 'access-control-allow-origin': anfrage.headers().origin || '', vary: 'Origin' }, body: JSON.stringify(o.frage === undefined ? FRAGE : o.frage) });
      }
      if (/^\/lp\/(frage\/antwort|abschnitte)$/.test(u.pathname)) stand.meldungen.push({ pfad: u.pathname, methode: anfrage.method(), typ: anfrage.headers()['content-type'] || '', felder: Object.fromEntries(new URLSearchParams(anfrage.postData() || '')) });
      return r.fulfill({ status: 204, body: '' });
    }
    if (u.hostname.replace(/^(www|develop)\./, '') === HOST) {
      const name = path.basename(u.pathname);
      if (['frage.js', 'frage.css', 'abschnitte.js'].includes(name)) { return r.fulfill({ status: 200, contentType: TYPEN[path.extname(name)], body: fs.readFileSync(path.join(KIT, name)) }); }
      const lokal = datei(u.pathname);
      if (lokal !== null && lokal.endsWith('.html')) {
        const html = fs.readFileSync(lokal, 'utf8');
        return r.fulfill({ status: 200, contentType: TYPEN['.html'], body: html.includes('frage.js') ? html : html.replace('</body>', ZEILEN + '</body>') });
      }
      if (lokal !== null) { return r.fulfill({ status: 200, contentType: TYPEN[path.extname(lokal)] || 'application/octet-stream', body: fs.readFileSync(lokal) }); }
      if (ORDNER === '' && u.pathname === '/') { return r.fulfill({ status: 200, contentType: TYPEN['.html'], body: MUSTERSEITE }); }
    }
    return REST ? r.continue() : r.abort();
  });
  const page = await kontext.newPage();
  page.on('pageerror', (e) => stand.fehler.push(String(e)));
  if (o.uhr) { await page.clock.install(); }
  await page.goto(`https://${o.host || HOST}/`, { waitUntil: 'load' });
  await page.waitForTimeout(400);
  if (HINWEIS !== '' && !o.hinweisOffen && await page.locator(HINWEIS).count() > 0) { await page.click(HINWEIS); await page.waitForTimeout(500); }
  return { page, kontext, stand };
}
const rollen = (page, anteil) => page.evaluate((a) => window.scrollTo(0, (document.documentElement.scrollHeight - window.innerHeight) * a), anteil);
const ereignisse = (stand) => stand.meldungen.filter((m) => m.pfad === '/lp/frage/antwort').map((m) => m.felder.e).join(',');
const foto = async (page, name) => { if (FOTOS !== '') { fs.mkdirSync(FOTOS, { recursive: true }); await page.screenshot({ path: path.join(FOTOS, name + '.png') }); } };

(async () => {
  const browser = await pw.chromium.launch();

  // 1. Je Breite: erscheint nach Rollen, liegt unten, nimmt keinen Fokus; Antwort führt weiter; kommt nicht wieder; Abschnitte beim Verlassen.
  for (const [breite, hoehe] of [[1440, 900], [390, 844]]) {
    const w = `${breite}px`;
    const { page, kontext, stand } = await laden(browser, { breite, hoehe });
    ok(await page.locator('.bf').count() === 0, `${w}: gleich nach dem Laden steht noch keine Karte da`);
    ok(stand.abrufe.length === 1 && stand.abrufe[0] === '?quelle=' + encodeURIComponent('web:' + HOST), `${w}: genau ein Abruf der Frage (${stand.abrufe.join(' ')})`);
    await rollen(page, 0.45);
    await page.waitForSelector('.bf', { timeout: 4000 }).catch(() => {});
    await page.waitForTimeout(500);
    const lage = await page.evaluate(() => {
      const k = document.querySelector('.bf'); if (!k) { return null; }
      const r = k.getBoundingClientRect(), stil = getComputedStyle(k);
      return { oben: r.top, unten: r.bottom, links: r.left, rechts: r.right, hoehe: r.height, fest: stil.position, fokus: document.activeElement === document.body, quer: document.documentElement.scrollWidth - window.innerWidth,
        knoepfe: [...k.querySelectorAll('button')].map((b) => b.getBoundingClientRect().height), rolle: k.getAttribute('role'), fuss: parseFloat(getComputedStyle(document.body).paddingBottom) };
    });
    ok(lage !== null, `${w}: nach 45 % Rollweg steht die Karte da`);
    if (lage !== null) {
      ok(lage.fest === 'fixed' && lage.rolle === 'region', `${w}: frage.css ist geladen (position ${lage.fest}), die Karte ist ein Bereich`);
      ok(lage.unten <= hoehe + 1 && lage.oben >= hoehe * 0.5, `${w}: die Karte liegt in der unteren Hälfte (oben ${Math.round(lage.oben)}, unten ${Math.round(lage.unten)} von ${hoehe})`);
      ok(lage.links >= 0 && lage.rechts <= breite + 1 && lage.quer <= 0, `${w}: nichts ragt seitlich hinaus (quer ${lage.quer})`);
      ok(breite > 640 ? lage.rechts - lage.links <= 380 && lage.links > breite / 2 : lage.hoehe <= hoehe * 0.45 && lage.fuss >= lage.hoehe - 1, breite > 640
        ? `${w}: schmale Karte rechts (${Math.round(lage.rechts - lage.links)} px breit)` : `${w}: flaches Band (${Math.round(lage.hoehe)} px), das Seitenende bleibt darüber frei (${lage.fuss} px Luft)`);
      ok(lage.fokus, `${w}: der Fokus bleibt auf der Seite`);
      ok(lage.knoepfe.every((h) => h >= 43.5), `${w}: alle Knöpfe mindestens 44 px hoch (${lage.knoepfe.map(Math.round).join(', ')})`);
      await foto(page, `frage-${breite}-1-frage`);
      await page.focus('.bf-knopf');
      await page.keyboard.press('Enter');
      await page.waitForTimeout(400);
      const danach = await page.evaluate(() => ({ satz: document.querySelector('.bf-satz')?.textContent, weiter: document.querySelector('.bf-weiter')?.getAttribute('href'), fokus: document.activeElement?.className,
        knoepfe: document.querySelectorAll('.bf-knopf').length, frage: document.querySelector('.bf-frage')?.offsetHeight }));
      ok(danach.satz === FRAGE.antworten[0].folge && danach.weiter === FRAGE.antworten[0].ziel, `${w}: nach der Antwort (Enter) stehen Satz und Link (${danach.satz} → ${danach.weiter})`);
      ok(danach.fokus === 'bf-weiter' && danach.knoepfe === 0 && danach.frage === 0, `${w}: Fokus auf dem Link, Antwortknöpfe und Frage sind weg`);
      await foto(page, `frage-${breite}-2-antwort`);
      ok(ereignisse(stand) === 'gezeigt,a1', `${w}: gemeldet wurden gezeigt und a1 (${ereignisse(stand)})`);
      ok(stand.meldungen.every((m) => m.methode === 'POST' && m.typ.startsWith('application/x-www-form-urlencoded') && m.felder.frage === String(FRAGE.id)), `${w}: Meldungen als Formularfelder mit der Nummer der Frage`);
      ok(ORDNER !== '' || (await kontext.cookies()).length === 0, `${w}: kein Cookie`);   // eine eigene Seite darf ihre eigenen Cookies und Einträge haben
      ok(await page.evaluate(([id, nur]) => (!nur || localStorage.length === 1) && localStorage.getItem('frage-' + id) === '1', [FRAGE.id, ORDNER === '']), `${w}: im Web-Speicher steht (auf der Musterseite: nur) frage-${FRAGE.id} = 1`);
      await page.click('.bf-weiter');
      await page.waitForTimeout(300);
      ok(await page.locator('.bf').count() === 0 && new URL(page.url()).hash === FRAGE.antworten[0].ziel, `${w}: der Link führt weiter (${page.url()}), die Karte ist weg`);
    }
    await page.reload({ waitUntil: 'load' });
    await rollen(page, 0.6);
    await page.waitForTimeout(900);
    ok(await page.locator('.bf').count() === 0 && ereignisse(stand) === 'gezeigt,a1', `${w}: nach dem Neuladen kommt die beantwortete Frage nicht wieder`);
    await page.goto('about:blank');
    await page.waitForTimeout(400);
    const ab = stand.meldungen.filter((m) => m.pfad === '/lp/abschnitte');
    ok(ab.length >= 1 && ab.every((m) => m.felder.liste === 'web:' + HOST && m.felder.gesehen !== '' && m.felder.gesehen.split(',').includes(m.felder.letzter)
      && m.felder.gesehen.split(',').length === m.felder.plaetze.split(',').length && Object.values(m.felder).every((f) => f.length <= 400)),
    `${w}: beim Verlassen je Seitenaufruf eine Meldung der Abschnitte (${JSON.stringify(ab.map((m) => m.felder))})`);
    ok(stand.fehler.length === 0, `${w}: kein Fehler in der Seite (${stand.fehler.join(' | ')})`);
    await kontext.close();
  }

  // 1b. Eigene Seite mit Hinweis (ES_FRAGE_HINWEIS): Solange er offen ist, kommt die Frage nicht; nach dem Schließen kommt sie.
  if (HINWEIS !== '') {
    const { page, kontext, stand } = await laden(browser, { hinweisOffen: true });
    await rollen(page, 0.45);
    await page.waitForTimeout(900);
    ok(await page.locator('.bf').count() === 0 && ereignisse(stand) === '', 'solange der Hinweis der Seite offen ist, erscheint die Frage nicht');
    await foto(page, 'frage-1440-0-hinweis-offen');
    await page.click(HINWEIS);
    await page.waitForSelector('.bf', { timeout: 3000 }).catch(() => {});
    ok(await page.locator('.bf').count() === 1, 'nach dem Schließen des Hinweises erscheint sie');
    await kontext.close();
  }

  // 2. Nach 12 Sekunden ohne Rollen (gefälschte Uhr); Escape schließt und meldet „zu“.
  {
    const { page, kontext, stand } = await laden(browser, { uhr: true });
    await page.clock.fastForward(9000);
    ok(await page.locator('.bf').count() === 0, 'nach 9 Sekunden noch keine Karte');
    await page.clock.fastForward(3500);
    await page.waitForSelector('.bf', { timeout: 3000 }).catch(() => {});
    ok(await page.locator('.bf').count() === 1 && ereignisse(stand) === 'gezeigt', `nach 12 Sekunden steht die Karte da (${ereignisse(stand)})`);
    await page.keyboard.press('Escape');
    ok(await page.locator('.bf').count() === 1, 'Escape außerhalb der Karte schließt sie nicht (die Seite behält ihre Taste)');
    await page.focus('.bf-zu');
    await page.keyboard.press('Escape');
    await page.waitForTimeout(200);
    ok(await page.locator('.bf').count() === 0 && ereignisse(stand) === 'gezeigt,zu', `Escape in der Karte schließt und meldet „zu“ (${ereignisse(stand)})`);
    await kontext.close();
  }

  // 3. Solange jemand in ein Formularfeld schreibt, erscheint nichts; danach schon. Nur auf der Musterseite (sie hat das Feld #feld).
  if (ORDNER === '') {
    const { page, kontext, stand } = await laden(browser);
    await page.focus('#feld');
    await rollen(page, 0.8);
    await page.waitForTimeout(700);
    ok(await page.locator('.bf').count() === 0 && ereignisse(stand) === '', 'mit Fokus im Eingabefeld erscheint die Karte nicht');
    await page.evaluate(() => document.activeElement.blur());
    await page.waitForSelector('.bf', { timeout: 3000 }).catch(() => {});
    ok(await page.locator('.bf').count() === 1, 'nach dem Verlassen des Felds erscheint sie');
    await kontext.close();
  }

  // 4. Abschalter und fremder Host: kein Abruf, keine Karte, keine Meldung. Ohne Frage beim Panel: kein Stil, keine Karte.
  for (const [was, o] of [['Do Not Track', { init: [DNT] }], ['Vorschau-Host develop.' + HOST, { host: 'develop.' + HOST }]]) {
    const { page, kontext, stand } = await laden(browser, o);
    await rollen(page, 0.8);
    await page.waitForTimeout(600);
    await page.goto('about:blank');
    await page.waitForTimeout(300);
    ok(stand.abrufe.length === 0 && stand.meldungen.length === 0, `${was}: nichts geht ans Panel (${stand.abrufe.length} Abrufe, ${stand.meldungen.length} Meldungen)`);
    await kontext.close();
  }
  {
    const { page, kontext, stand } = await laden(browser, { frage: {} });
    await rollen(page, 0.8);
    await page.waitForTimeout(600);
    ok(await page.locator('.bf').count() === 0 && await page.locator('link[href*="frage.css"]').count() === 0 && ereignisse(stand) === '', 'ohne Frage beim Panel: keine Karte, kein Stil, keine Meldung');
    await kontext.close();
  }

  await browser.close();
  if (problem.length > 0) {
    console.log(`FEHLER — ${problem.length} Problem(e), ${pruefungen - problem.length} Prüfung(en) bestanden\n` + problem.map((p) => '  ✗ ' + p).join('\n'));
    process.exit(1);
  }
  console.log(`OK — ${pruefungen} Prüfung(en) bestanden (frage.js, frage.css, abschnitte.js in Chromium)`);
})().catch((e) => { console.error('Abbruch: ' + (e && e.stack || e)); process.exit(2); });
