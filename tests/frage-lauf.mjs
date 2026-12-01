#!/usr/bin/env node
/*
 * Führt frage.js (eine Frage an Besucher) und abschnitte.js (wo steigen Besucher aus) in einer Attrappe der Seite aus und schreibt die Ergebnisse als JSON auf die
 * Standardausgabe. Node genügt, keine Abhängigkeiten (kein npm install). Die Prüfungen stehen in tests/frage.test.php; den echten Browser prüft ci/browser-frage.js.
 * Die Attrappe fängt jeden Abruf (fetch) und jede Nachricht (sendBeacon) ab und zählt jeden Zugriff auf Cookies — es geht nie etwas hinaus.
 */
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';

const ORDNER = path.join(path.dirname(fileURLToPath(import.meta.url)), '..');
const FRAGE = fs.readFileSync(path.join(ORDNER, 'frage.js'), 'utf8'), ABSCHNITTE = fs.readFileSync(path.join(ORDNER, 'abschnitte.js'), 'utf8');
const ruhe = () => new Promise((fertig) => setImmediate(fertig));
const MUSTER = { id: 7, frage: 'Warst du schon einmal hier?', antworten: [
  { text: 'Ja', folge: 'Schön, dass du wieder da bist.', knopf: 'Zu den Terminen', ziel: '#termine' },
  { text: 'Nein', folge: 'Dann lies zuerst, wie es abläuft.', knopf: 'So läuft es ab', ziel: '/ablauf.html' },
  { text: 'Weiß nicht', folge: '', knopf: '', ziel: '' },
] };

/** Die gemeinsame Attrappe: Fenster, Dokument, Uhr, Speicher. o.elemente = was querySelectorAll liefert (nur abschnitte.js). */
function seite(o = {}) {
  const gesendet = [], abrufe = [], zugriffe = [], hoerer = {}, uhr = [], speicher = { ...(o.speicher ?? {}) }, beobachter = [];
  let jetzt = 0, sicht = o.sichtbar === false ? 'hidden' : 'visible', sperre = o.sperre === true;
  const gefragt = [], ziel = (name) => ({ addEventListener: (art, f) => { (hoerer[name + art] ||= []).push(f); } });
  class El {
    constructor(tag) { this.tagName = tag.toUpperCase(); this.kinder = []; this.attribute = {}; this.hoerer = {}; this.className = ''; this.textContent = ''; this.hidden = false; this.eltern = null; }
    setAttribute(n, w) { this.attribute[n] = String(w); }
    append(...neu) { for (const k of neu) { k.eltern = this; this.kinder.push(k); } }
    appendChild(k) { this.append(k); return k; }
    remove() { if (this.eltern) { this.eltern.kinder = this.eltern.kinder.filter((k) => k !== this); this.eltern = null; } if (dokument.activeElement === this) { dokument.activeElement = dokument.body; } }
    addEventListener(art, f) { (this.hoerer[art] ||= []).push(f); }
    focus() { dokument.activeElement = this; }
    feuer(art, e = {}) { for (const f of this.hoerer[art] || []) { f(e); } }
    baum() { return { tag: this.tagName.toLowerCase(), klasse: this.className, text: this.textContent, attribute: { ...this.attribute, ...(this.rel ? { rel: this.rel, href: this.href } : {}), ...(this.type ? { type: this.type } : {}) }, hidden: this.hidden, kinder: this.kinder.map((k) => k.baum()) }; }
    finde(klasse) { return this.className === klasse ? [this] : this.kinder.flatMap((k) => k.finde(klasse)); }
  }
  const klassen = new Set();
  const dokument = {
    ...ziel('d'),
    currentScript: o.skript !== undefined ? o.skript : { dataset: { quelle: o.quelle ?? 'web:beispiel.test', ...(o.nichtBei ? { nichtBei: o.nichtBei } : {}) }, src: o.src ?? 'https://beispiel.test/js/frage.js?v=3' },
    head: new El('head'), createElement: (tag) => new El(tag),
    documentElement: { scrollHeight: o.hoehe ?? 4000, classList: { add: (k) => klassen.add(k), remove: (k) => klassen.delete(k) } },
    querySelectorAll: () => o.elemente ?? [], querySelector: (wahl) => { if (wahl === '!!') { throw new Error('ungültiger Selektor'); } gefragt.push(wahl); return sperre ? {} : null; },
  };
  dokument.body = o.ohneBody ? null : Object.assign(new El('body'), { dataset: o.body ?? {} });
  dokument.activeElement = dokument.body;
  Object.defineProperty(dokument, 'visibilityState', { get: () => sicht });
  Object.defineProperty(dokument, 'cookie', { get() { zugriffe.push('cookie'); return ''; }, set() { zugriffe.push('cookie'); } });
  const fenster = {
    ...ziel('w'), scrollY: 0, innerWidth: 390, innerHeight: o.innen ?? 800, document: dokument, URLSearchParams,
    location: { hostname: o.host ?? 'beispiel.test', pathname: o.pfad ?? '/seite/', search: '' },
    navigator: { doNotTrack: o.dnt ?? null, globalPrivacyControl: o.gpc, sendBeacon: o.beacon === 'fehlt' ? undefined : (adresse, daten) => {
      if (o.beacon === 'wirft') { throw new Error('Beacon kaputt'); }
      gesendet.push({ adresse, art: daten.constructor.name, text: String(daten), felder: Object.fromEntries(daten) });
      return true;
    } },
    setTimeout: (f, ms) => { uhr.push({ f, um: jetzt + ms }); },
    fetch: (adresse, opt) => {
      abrufe.push({ adresse, opt });
      if (o.abruf === 'wirft') { return Promise.reject(new Error('kein Netz')); }
      return Promise.resolve({ ok: o.abruf !== 'fehler', json: () => (o.abruf === 'kaputt' ? Promise.reject(new Error('kein JSON')) : Promise.resolve('antwort' in o ? o.antwort : MUSTER)) });
    },
    IntersectionObserver: o.ohneBeobachter ? undefined : class { constructor(f, opt) { this.f = f; this.opt = opt; this.ziele = []; beobachter.push(this); } observe(e) { this.ziele.push(e); } },
  };
  fenster.window = fenster;
  Object.defineProperty(fenster, 'localStorage', { get() {
    if (o.speicherWirft) { throw new Error('Speicher gesperrt'); }
    return { getItem: (k) => (k in speicher ? speicher[k] : null), setItem: (k, w) => { speicher[k] = String(w); } };
  } });
  Object.defineProperty(fenster, 'sessionStorage', { get() { zugriffe.push('sessionStorage'); return {}; } });
  const karte = () => dokument.body?.kinder.find((k) => k.className === 'bf') ?? null;
  const s = {
    zeit: (ms) => { jetzt += ms; for (const t of uhr.splice(0).sort((a, b) => a.um - b.um)) { if (t.um <= jetzt) { t.f(); } else { uhr.push(t); } } },
    rollen: (y) => { fenster.scrollY = y; s.feuer('w', 'scroll'); },
    feuer: (wo, art) => { for (const f of hoerer[wo + art] || []) { f({}); } },
    sichtbar: (ja) => { sicht = ja ? 'visible' : 'hidden'; s.feuer('d', 'visibilitychange'); },
    feld: (tag) => { dokument.activeElement = tag ? { tagName: tag } : dokument.body; if (!tag) { s.feuer('d', 'focusout'); s.zeit(0); } },
    entsperren: () => { sperre = false; s.feuer('d', 'click'); s.zeit(400); }, gefragt,
    karte, klick: (klasse, nr = 0) => karte().finde(klasse)[nr].feuer('click'), taste: (key) => karte().feuer('keydown', { key }),
    sehen: (...nummern) => beobachter[0].f(nummern.map((n) => ({ target: beobachter[0].ziele[Math.abs(n)], isIntersecting: n >= 0 }))),
  };
  return { fenster, s, ergebnis: (fehler) => ({ gesendet, abrufe, zugriffe, speicher, fehler, karte: karte()?.baum() ?? null, kopf: dokument.head.kinder.map((k) => k.baum()), offen: klassen.has('bf-offen'),
    fokus: dokument.activeElement?.className ?? null, beobachtet: beobachter[0]?.ziele.length ?? 0, rand: beobachter[0]?.opt?.rootMargin ?? null }) };
}

async function lauf(quelltext, o = {}) {
  const { fenster, s, ergebnis } = seite(o);
  const kontext = vm.createContext(fenster), vorher = new Set(Object.keys(fenster));
  let fehler = null;
  try { vm.runInContext(quelltext, kontext); await ruhe(); await o.ablauf?.(s); await ruhe(); } catch (e) { fehler = String(e); }   // ein Fehler hier wäre in der Seite ein unbehandelter Fehler
  return { ...ergebnis(fehler), neueGlobale: Object.keys(fenster).filter((k) => !vorher.has(k)) };
}

/** Ein Abschnitt der Seite für abschnitte.js: id, Überschrift, ob er in einem anderen <section> steckt. */
const teil = (id, kopf = '', innen = false) => ({ id, parentElement: { closest: () => (innen ? {} : null) }, querySelector: () => (kopf === '' ? null : { textContent: kopf }) });
const DREI = [teil('titel'), teil('', 'Über die Größe & Maße'), teil('')];
const reif = (s) => s.zeit(12000);

const ergebnis = {
  frage: {
    vorDerZeit: await lauf(FRAGE, { ablauf: (s) => s.zeit(11999) }),
    normal: await lauf(FRAGE, { ablauf: reif }),
    mitWww: await lauf(FRAGE, { host: 'www.beispiel.test', ablauf: reif }),
    gerollt: await lauf(FRAGE, { ablauf: (s) => { s.rollen(1279); const vorher = s.karte() !== null; s.rollen(1280); return vorher && Promise.reject(new Error('zu früh')); } }),
    kurzeSeite: await lauf(FRAGE, { hoehe: 700, ablauf: (s) => s.rollen(10) }),
    antwort1: await lauf(FRAGE, { ablauf: (s) => { reif(s); s.klick('bf-knopf', 0); } }),
    antwort2Weiter: await lauf(FRAGE, { ablauf: (s) => { reif(s); s.klick('bf-knopf', 1); s.klick('bf-weiter'); s.zeit(0); } }),
    antwort3: await lauf(FRAGE, { ablauf: (s) => { reif(s); s.klick('bf-knopf', 2); } }),
    antwort3Spaeter: await lauf(FRAGE, { ablauf: (s) => { reif(s); s.klick('bf-knopf', 2); s.zeit(9000); } }),
    zu: await lauf(FRAGE, { ablauf: (s) => { reif(s); s.klick('bf-zu'); } }),
    escape: await lauf(FRAGE, { ablauf: (s) => { reif(s); s.taste('Enter'); s.taste('Escape'); } }),
    zuNachAntwort: await lauf(FRAGE, { ablauf: (s) => { reif(s); s.klick('bf-knopf', 0); s.klick('bf-zu'); } }),
    schonErledigt: await lauf(FRAGE, { speicher: { 'frage-7': '1' }, ablauf: reif }),
    andereErledigt: await lauf(FRAGE, { speicher: { 'frage-6': '1' }, ablauf: reif }),
    imFeld: await lauf(FRAGE, { ablauf: (s) => { s.feld('INPUT'); reif(s); s.rollen(3000); } }),
    feldVerlassen: await lauf(FRAGE, { ablauf: (s) => { s.feld('TEXTAREA'); reif(s); s.feld(null); } }),
    gesperrt: await lauf(FRAGE, { nichtBei: '#hinweis.offen', sperre: true, ablauf: (s) => { reif(s); s.rollen(3000); if (s.gefragt.some((w) => w !== '#hinweis.offen')) { throw new Error('falscher Selektor'); } } }),
    entsperrt: await lauf(FRAGE, { nichtBei: '#hinweis.offen', sperre: true, ablauf: (s) => { reif(s); s.entsperren(); } }),
    sperreFrei: await lauf(FRAGE, { nichtBei: '#hinweis.offen', ablauf: reif }),
    sperreKaputt: await lauf(FRAGE, { nichtBei: '!!', ablauf: (s) => { reif(s); s.rollen(3000); } }),
    versteckt: await lauf(FRAGE, { sichtbar: false, ablauf: reif }),
    wiederSichtbar: await lauf(FRAGE, { sichtbar: false, ablauf: (s) => { reif(s); s.sichtbar(true); s.sichtbar(false); s.sichtbar(true); } }),
    speicherWirft: await lauf(FRAGE, { speicherWirft: true, ablauf: (s) => { reif(s); s.klick('bf-knopf', 0); } }),
    beaconWirft: await lauf(FRAGE, { beacon: 'wirft', ablauf: (s) => { reif(s); s.klick('bf-knopf', 0); } }),
    leer: await lauf(FRAGE, { antwort: {}, ablauf: reif }),
    kaputt: Object.fromEntries(await Promise.all(Object.entries({
      nichts: null, text: 'x', ohneNummer: { ...MUSTER, id: '7' }, eineAntwort: { ...MUSTER, antworten: MUSTER.antworten.slice(0, 1) },
      vierAntworten: { ...MUSTER, antworten: [...MUSTER.antworten, MUSTER.antworten[0]] }, ohneFrage: { ...MUSTER, frage: null }, keineListe: { ...MUSTER, antworten: 'ja' },
    }).map(async ([name, antwort]) => [name, await lauf(FRAGE, { antwort, ablauf: reif })]))),
    abruf: Object.fromEntries(await Promise.all(['wirft', 'fehler', 'kaputt'].map(async (abruf) => [abruf, await lauf(FRAGE, { abruf, ablauf: reif })]))),
    ziele: Object.fromEntries(await Promise.all(['#termine', '/ablauf.html', '/a/b.html#c', '//fremd.example/x', 'https://fremd.example/', 'javascript:alert(1)', '/a b', '', '#', '\\\\fremd.example', 'termine'].map(async (ziel) =>
      [ziel, await lauf(FRAGE, { antwort: { ...MUSTER, antworten: [{ text: 'Ja', folge: 'Gut.', knopf: 'Weiter', ziel }, MUSTER.antworten[1]] }, ablauf: (s) => { reif(s); s.klick('bf-knopf', 0); } })]))),
    lang: await lauf(FRAGE, { antwort: { id: 9, frage: 'f'.repeat(500), antworten: [{ text: 't'.repeat(90), folge: 's'.repeat(900), knopf: 'k'.repeat(90), ziel: '#a' }, { text: '<b>fett</b>' }] }, ablauf: (s) => { reif(s); s.klick('bf-knopf', 0); } }),
    fremd: Object.fromEntries(await Promise.all(['develop.beispiel.test', 'localhost', 'beispiel.test.example', 'xbeispiel.test', ''].map(async (host) => [host, await lauf(FRAGE, { host, ablauf: reif })]))),
    aus: {
      dnt: await lauf(FRAGE, { dnt: '1', ablauf: reif }), gpc: await lauf(FRAGE, { gpc: true, ablauf: reif }), body: await lauf(FRAGE, { body: { frage: 'aus' }, ablauf: reif }),
      ohneBody: await lauf(FRAGE, { ohneBody: true, ablauf: reif }), ohneSkript: await lauf(FRAGE, { skript: null, ablauf: reif }), falscheQuelle: await lauf(FRAGE, { quelle: 'lp:beispiel.test', ablauf: reif }),
      beaconFehlt: await lauf(FRAGE, { beacon: 'fehlt', ablauf: reif }),
    },
  },
  abschnitte: {
    normal: await lauf(ABSCHNITTE, { elemente: DREI, pfad: '/angebot.html', ablauf: (s) => { s.sehen(0); s.sehen(1); s.sehen(-1); s.feuer('w', 'pagehide'); s.sichtbar(false); s.feuer('w', 'pagehide'); } }),
    zurueck: await lauf(ABSCHNITTE, { elemente: DREI, ablauf: (s) => { s.sehen(0); s.sehen(1); s.sehen(2); s.sehen(0); s.sichtbar(false); } }),
    nichtsGesehen: await lauf(ABSCHNITTE, { elemente: DREI, ablauf: (s) => { s.sehen(-1); s.feuer('w', 'pagehide'); } }),
    ohneAbschnitte: await lauf(ABSCHNITTE, { elemente: [], ablauf: (s) => s.feuer('w', 'pagehide') }),
    namen: await lauf(ABSCHNITTE, {
      elemente: [teil('Über-UNS  2'), teil('', '  Preise & Termine für das ganze Jahr 2027 '), teil(''), teil('---'), teil('preise-termine-fuer'), teil('innen', '', true), teil('', 'Größe')],
      ablauf: (s) => { s.sehen(0, 1, 2, 3, 4, 5); s.sichtbar(false); },
    }),
    viele: await lauf(ABSCHNITTE, { elemente: Array.from({ length: 30 }, (_, i) => teil('x'.repeat(30) + i)), pfad: '/' + 'p'.repeat(300), ablauf: (s) => { s.sehen(...Array.from({ length: 16 }, (_, i) => i)); s.sichtbar(false); } }),
    beaconWirft: await lauf(ABSCHNITTE, { elemente: DREI, beacon: 'wirft', ablauf: (s) => { s.sehen(0); s.feuer('w', 'pagehide'); } }),
    fremd: await lauf(ABSCHNITTE, { elemente: DREI, host: 'develop.beispiel.test', ablauf: (s) => s.feuer('w', 'pagehide') }),
    aus: {
      dnt: await lauf(ABSCHNITTE, { elemente: DREI, dnt: '1' }), gpc: await lauf(ABSCHNITTE, { elemente: DREI, gpc: true }), body: await lauf(ABSCHNITTE, { elemente: DREI, body: { statistik: 'aus' } }),
      ohneBeobachter: await lauf(ABSCHNITTE, { elemente: DREI, ohneBeobachter: true }), falscheQuelle: await lauf(ABSCHNITTE, { elemente: DREI, quelle: 'web:ohnepunkt' }),
    },
  },
};
process.stdout.write(JSON.stringify(ergebnis));
