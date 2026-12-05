#!/usr/bin/env node
/*
 * Führt nur den reinen Teil von jahreszeiten.js aus — die Datumsregel (Monat in Wien → Jahreszeit) — in einer leeren Attrappe (kein Dokument, kein Körper) und schreibt
 * das Ergebnis als JSON auf die Standardausgabe. Node genügt, keine Abhängigkeiten. Die Prüfungen stehen in tests/jahreszeiten.test.php, den echten Browser prüft ci/browser-jahreszeiten.js.
 */
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';

const ORDNER = path.join(path.dirname(fileURLToPath(import.meta.url)), '..');
const FAELLE = [   // [Zeitpunkt, erwartete Jahreszeit]; die Versätze sind die Wiener Zeit (Winter +01:00, Sommer +02:00)
  ['2027-02-28T12:00:00+01:00', 'winter'], ['2027-02-28T23:59:59+01:00', 'winter'], ['2027-03-01T00:00:00+01:00', 'fruehling'], ['2027-03-01T12:00:00+01:00', 'fruehling'],
  ['2028-02-28T12:00:00+01:00', 'winter'], ['2028-02-29T12:00:00+01:00', 'winter'], ['2028-02-29T23:59:59+01:00', 'winter'], ['2028-03-01T00:00:00+01:00', 'fruehling'],
  ['2027-05-31T12:00:00+02:00', 'fruehling'], ['2027-05-31T23:59:59+02:00', 'fruehling'], ['2027-06-01T00:00:00+02:00', 'sommer'], ['2027-06-01T12:00:00+02:00', 'sommer'],
  ['2027-08-31T12:00:00+02:00', 'sommer'], ['2027-08-31T23:59:59+02:00', 'sommer'], ['2027-09-01T00:00:00+02:00', 'herbst'], ['2027-09-01T12:00:00+02:00', 'herbst'],
  ['2027-11-30T12:00:00+01:00', 'herbst'], ['2027-11-30T23:59:59+01:00', 'herbst'], ['2027-12-01T00:00:00+01:00', 'winter'], ['2027-12-01T12:00:00+01:00', 'winter'],
  ['2027-12-31T12:00:00+01:00', 'winter'], ['2028-01-01T12:00:00+01:00', 'winter'], ['2027-04-15T12:00:00+02:00', 'fruehling'], ['2027-07-15T12:00:00+02:00', 'sommer'], ['2027-10-15T12:00:00+02:00', 'herbst'],
  // Der Monatswechsel gilt nach Wiener Zeit, nicht nach der Weltzeit des Zeitpunkts:
  ['2027-05-31T22:30:00Z', 'sommer'], ['2027-02-28T23:30:00Z', 'fruehling'], ['2027-11-30T23:30:00Z', 'winter'], ['2027-08-31T22:30:00Z', 'herbst'],
];
const fenster = { location: { search: '' } };
const kontext = vm.createContext({ window: fenster, document: { currentScript: null, body: null }, Intl, Date, URLSearchParams, location: fenster.location });
vm.runInContext(fs.readFileSync(path.join(ORDNER, 'jahreszeiten.js'), 'utf8'), kontext);
const fuer = fenster.EndoJahreszeit && fenster.EndoJahreszeit.fuer;
console.log(JSON.stringify({
  vorhanden: typeof fuer === 'function',
  faelle: FAELLE.map(([zeit, erwartet]) => ({ zeit, erwartet, ist: typeof fuer === 'function' ? fuer(new Date(zeit)) : null })),
  neueGlobale: Object.keys(fenster).filter((n) => n !== 'location' && n !== 'EndoJahreszeit'),
}));
