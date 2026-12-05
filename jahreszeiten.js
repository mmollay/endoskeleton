/* SSI Endoskeleton — Jahreszeiten für Webseiten (3.83.0). Eine feste, durchsichtige Leinwand über der Seite zeigt je nach Datum leise bewegte Teilchen:
   Frühling (1.3.–31.5.) Blütenblätter und Pollen, Sommer (1.6.–31.8.) Staubkörner und Glühwürmchen, Herbst (1.9.–30.11.) fallende Blätter, Winter (1.12.–28./29.2.)
   weiche Schneeflocken und liegender Schnee am unteren Rand. Maßgeblich ist der Monat in Wien (meteorologische Jahreszeiten).
   Einbau, eine Zeile unmittelbar vor </body> (jahreszeiten.css liegt neben jahreszeiten.js und wird von selbst geladen, die Seite bleibt bis dahin unverändert):
     <script src="jahreszeiten.js" defer></script>
   Steuerung am <body>: data-jahreszeit="auto" (Vorgabe) | fruehling | sommer | herbst | winter | aus. Zum Ansehen: Adresse mit ?jahreszeit=winter (nur Anzeige, wird nicht gespeichert).
   Ein kleiner Schalter „Bewegung“ (unten links, per CSS-Variable verschiebbar) lässt Besucher die Bewegung aus- und einschalten; die Wahl steht im Web-Speicher
   (Schlüssel es.jahreszeit = an | aus), nur nach einem Klick, ohne Speicher bis zum Neuladen. Bei „weniger Bewegung“ und „Daten sparen“ bleibt es still, solange der Besucher nichts anderes wählt.
   Farben, Dichte und Tempo über CSS-Variablen --jz-…, siehe jahreszeiten.css. Kein Cookie, kein Netzwerk, keine Messung, kein Ton; die Leinwand fängt keinen Klick und kein Scrollen ab,
   gezeichnet wird mit requestAnimationFrame, höchstens 30 Bilder pro Sekunde, nie im verdeckten Tab; jeder Fehler wird verschluckt, die Seite funktioniert ohne dieses Skript. */
(function () {
  'use strict';
  try {
    var ZEITEN = ['winter', 'winter', 'fruehling', 'fruehling', 'fruehling', 'sommer', 'sommer', 'sommer', 'herbst', 'herbst', 'herbst', 'winter'];   // Januar … Dezember
    var monat = function (d) {
      try { return Number(new Intl.DateTimeFormat('de-AT', { timeZone: 'Europe/Vienna', month: 'numeric' }).format(d)); } catch (e) { return d.getMonth() + 1; }
    };
    var jahreszeitFuer = function (datum) { return ZEITEN[monat(datum) - 1]; };
    window.EndoJahreszeit = { fuer: jahreszeitFuer };   // rein und prüfbar (tests/jahreszeiten.test.php)

    var skript = document.currentScript, body = document.body;
    if (!body || !skript || !window.requestAnimationFrame) { return; }
    var WERTE = ['auto', 'fruehling', 'sommer', 'herbst', 'winter', 'aus'];
    var wert = new URLSearchParams(location.search).get('jahreszeit') || body.dataset.jahreszeit || 'auto';
    wert = WERTE.indexOf(wert) < 0 ? 'auto' : wert;
    if (wert === 'aus') { return; }
    var zeit = wert === 'auto' ? jahreszeitFuer(new Date()) : wert;

    // Die Wahl des Besuchers geht vor; ohne Wahl gilt: still bei „weniger Bewegung“ und „Daten sparen“.
    var SCHLUESSEL = 'es.jahreszeit', gemerkt = '';
    var wahl = function () { try { var w = localStorage.getItem(SCHLUESSEL); if (w === 'an' || w === 'aus') { return w; } } catch (e) { /* kein Speicher */ } return gemerkt; };
    var merken = function (w) { gemerkt = w; try { localStorage.setItem(SCHLUESSEL, w); } catch (e) { /* gilt bis zum Neuladen */ } };
    var reduziert = window.matchMedia('(prefers-reduced-motion: reduce)');
    var soll = function () {
      var w = wahl();
      return w !== '' ? w === 'an' : !(reduziert.matches || (navigator.connection && navigator.connection.saveData === true));
    };

    var MAX = { rechner: 90, handy: 40 }, ANTEIL = { winter: 1, fruehling: 0.7, sommer: 0.3, herbst: 0.5 };
    var TAKT = 30, DPR = Math.min(window.devicePixelRatio || 1, 1.5);
    var ebene, leinwand, ctx, schalter, zustand, teilchen = [], b = 0, h = 0, lauf = 0, letzte = 0, ausblenden = 0, handy = null;
    var farben = ['#fff', '#fff', '#fff'], rand = '', randBreite = 0, tempo = 1, dichte = 1, bild = 0, flocken = [], flockenKey = '';
    var KERN = [1.8, 3.2, 5.2];   // Winter: Halbmesser des weißen Kerns der drei Flockentiefen (Pixel)

    // Fester Zufall (mulberry32): dieselbe Seite sieht immer gleich aus, nichts hängt an Math.random.
    var zufall = function (saat) { return function () { saat = (saat + 0x6D2B79F5) | 0; var t = Math.imul(saat ^ (saat >>> 15), 1 | saat); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; };
    var zwischen = function (z, von, bis) { return von + (bis - von) * z(); };

    var neu = function (z) {   // ein Teilchen der aktuellen Jahreszeit; Ort in 0…1 (wächst mit dem Fenster), Maße in Pixeln
      var t = { x: z(), y: z(), ph: z() * 6.28, rot: z() * 6.28, f: 0, a: 1, art: 0 }, r = z();
      if (zeit === 'winter') {
        var s = r < 0.5 ? 0 : r < 0.85 ? 1 : 2;   // drei Tiefen: ferne Flocken sind klein, blass und langsam, nahe groß, weich und schneller
        t.s = s; t.v = [16, 30, 50][s] * zwischen(z, 0.85, 1.15); t.sw = [6, 10, 16][s]; t.sp = zwischen(z, 0.6, 1.4); t.a = [0.55, 0.8, 0.95][s]; t.w = 4;
      } else if (zeit === 'fruehling') {
        if (r < 0.2) { t.art = 1; t.r = zwischen(z, 1, 1.6); t.v = zwischen(z, 6, 12); t.sw = 10; t.f = 2; t.a = 0.75; t.w = 3; }   // Pollen
        else { t.r = zwischen(z, 4, 7); t.v = zwischen(z, 14, 28); t.sw = zwischen(z, 20, 40); t.f = r < 0.65 ? 0 : 1; t.a = 0.9; t.w = 6; }   // Blütenblatt
        t.sp = zwischen(z, 0.5, 1); t.vr = zwischen(z, -1.2, 1.2);
      } else if (zeit === 'sommer') {
        if (r < 0.14) { t.art = 2; t.r = zwischen(z, 2.5, 3.5); t.v = zwischen(z, -3, 3); t.sw = 28; t.sp = zwischen(z, 0.2, 0.45); t.f = 1; t.w = 2; }   // Glühwürmchen
        else { t.r = zwischen(z, 0.9, 1.8); t.v = zwischen(z, -6, -2); t.sw = 8; t.sp = zwischen(z, 0.4, 0.9); t.f = 0; t.w = 1; }   // Staubkorn
      } else {
        t.r = zwischen(z, 5, 9); t.v = zwischen(z, 28, 50); t.sw = zwischen(z, 30, 55); t.sp = zwischen(z, 0.5, 1.1); t.vr = zwischen(z, -1.6, 1.6);
        t.f = r < 0.4 ? 0 : r < 0.75 ? 1 : 2; t.a = 0.92; t.w = 10;
      }
      return t;
    };
    var aufbauen = function () {
      var max = handy ? MAX.handy : MAX.rechner, z = zufall(zeit.length * 7919 + 17);
      teilchen = [];
      for (var i = 0, n = Math.min(max, Math.round(max * ANTEIL[zeit] * dichte)); i < n; i++) { teilchen.push(neu(z)); }
    };

    // Winter: weiche, gefüllte Flocken. Jede Tiefe wird einmal auf eine kleine Fläche gemalt (weißer Kern mit weichem Rand, darunter ein Glühen in der Konturfarbe) und dann nur noch gestempelt.
    var farbton = function (farbe, a) {
      var k = document.createElement('canvas').getContext('2d'), w;
      k.fillStyle = '#fff'; k.fillStyle = farbe; w = String(k.fillStyle);
      w = w.charAt(0) === '#' ? [parseInt(w.substr(1, 2), 16), parseInt(w.substr(3, 2), 16), parseInt(w.substr(5, 2), 16), 1] : (w.match(/[\d.]+/g) || [255, 255, 255, 1]).map(Number);
      return 'rgba(' + w[0] + ',' + w[1] + ',' + w[2] + ',' + (w[3] * a).toFixed(3) + ')';
    };
    var flockenMalen = function () {
      var HART = [0.25, 0.2, 0.1], REICH = [1.0, 1.15, 1.3];   // fern: scharf; nah: weicher, größerer Rand
      flocken = KERN.map(function (r, i) {
        var R = Math.ceil(r * 2.8), px = Math.ceil(2 * R * DPR), m = px / 2, k = r / R, c = document.createElement('canvas'), g, gr;
        c.width = c.height = px; g = c.getContext('2d');
        gr = g.createRadialGradient(m, m, 0, m, m, m);   // Glühen
        gr.addColorStop(0, farbton(rand, 0.75)); gr.addColorStop(k, farbton(rand, 0.6)); gr.addColorStop(k * 1.8, farbton(rand, 0.2)); gr.addColorStop(1, farbton(rand, 0));
        g.fillStyle = gr; g.fillRect(0, 0, px, px);
        gr = g.createRadialGradient(m, m, 0, m, m, m);   // Kern
        gr.addColorStop(0, farbton(farben[0], 1)); gr.addColorStop(k * HART[i], farbton(farben[0], 1)); gr.addColorStop(Math.min(1, k * REICH[i]), farbton(farben[0], 0)); gr.addColorStop(1, farbton(farben[0], 0));
        g.fillStyle = gr; g.fillRect(0, 0, px, px);
        return { bild: c, r: R };
      });
    };

    var einlesen = function () {   // Farben, Dichte, Tempo kommen aus den CSS-Variablen der Ebene (hell und dunkel getrennt über data-theme)
      var s = getComputedStyle(ebene), v = function (n) { return s.getPropertyValue(n).trim(); }, zahl = function (n, von, bis, vor) { var x = parseFloat(v(n)); return isNaN(x) ? vor : Math.min(bis, Math.max(von, x)); };
      farben = [v('--jz-f1') || '#fff', v('--jz-f2') || '#fff', v('--jz-f3') || '#fff']; rand = v('--jz-rand'); randBreite = zahl('--jz-rand-breite', 0, 3, 0.75);
      dichte = zahl('--jz-dichte', 0, 2, 1); tempo = zahl('--jz-tempo', 0.2, 3, 1);
      if (zeit === 'winter' && flockenKey !== farben[0] + '|' + rand) { flockenKey = farben[0] + '|' + rand; flockenMalen(); }
    };
    var groesse = function () {
      var w = window.innerWidth, hoch = window.innerHeight, neuHandy = w <= 700;
      if (w !== b || hoch !== h) { b = w; h = hoch; leinwand.width = Math.round(b * DPR); leinwand.height = Math.round(h * DPR); }
      if (neuHandy !== handy) { handy = neuHandy; aufbauen(); }
    };

    var zeichnen = function (t) {
      var e, x, y, s, k, a;
      ctx.setTransform(DPR, 0, 0, DPR, 0, 0); ctx.clearRect(0, 0, b, h); ctx.lineWidth = randBreite; ctx.strokeStyle = rand;
      for (var i = 0; i < teilchen.length; i++) {
        e = teilchen[i]; x = e.x * b + Math.sin(e.ph) * e.sw; y = e.y * h; ctx.globalAlpha = e.a; ctx.fillStyle = farben[e.f];
        if (zeit === 'winter') {
          k = flocken[e.s]; ctx.drawImage(k.bild, x - k.r, y - k.r, 2 * k.r, 2 * k.r);
        } else if (e.art === 1 || (zeit === 'sommer' && e.art === 0)) {
          ctx.beginPath(); ctx.arc(x, y, e.r, 0, 6.2832); ctx.fill(); if (randBreite > 0) { ctx.stroke(); }
        } else if (e.art === 2) {   // Glühwürmchen: weicher Hof aus drei Kreisen, der sanft pulst
          a = 0.5 + 0.5 * Math.sin(e.ph * 2.3);
          for (k = 3; k > 0; k--) { ctx.globalAlpha = a * 0.16 * (4 - k); ctx.beginPath(); ctx.arc(x, y, e.r * (0.6 + k * 1.1), 0, 6.2832); ctx.fill(); }
        } else {
          s = Math.max(0.25, Math.abs(Math.cos(e.ph * 1.3))) * (e.vr > 0 ? 1 : -1);   // Blatt und Blütenblatt kippen beim Schwingen
          a = Math.cos(e.rot); k = Math.sin(e.rot);
          ctx.setTransform(DPR * a * s, DPR * k * s, -DPR * k, DPR * a, DPR * x, DPR * y); ctx.beginPath();
          if (zeit === 'herbst') { ctx.moveTo(0, -e.r); ctx.quadraticCurveTo(e.r * 0.95, -e.r * 0.2, 0, e.r); ctx.quadraticCurveTo(-e.r * 0.95, -e.r * 0.2, 0, -e.r); }
          else { ctx.ellipse(0, 0, e.r, e.r * 0.55, 0, 0, 6.2832); }
          ctx.fill(); if (randBreite > 0) { ctx.stroke(); }
        }
      }
      ctx.globalAlpha = 1;
    };
    var schritt = function (t) {
      lauf = requestAnimationFrame(schritt);
      if (t - letzte < 30) { return; }   // höchstens 30 Bilder pro Sekunde
      var dt = Math.min((t - letzte) / 1000, 0.1) * tempo, e, i;
      letzte = t;
      for (i = 0; i < teilchen.length; i++) {
        e = teilchen[i]; e.ph += e.sp * dt; e.y += e.v * dt / h; e.x += e.w * dt / b;
        if (e.rot !== undefined && e.vr) { e.rot += e.vr * dt; }
        if (e.y > 1.03) { e.y -= 1.06; } else if (e.y < -0.03) { e.y += 1.06; }
        if (e.x > 1.03) { e.x -= 1.06; }
      }
      if (++bild % 90 === 0) { einlesen(); }   // Farbwechsel hell/dunkel nach dem Umschalten übernehmen
      zeichnen(t);
    };
    var starten = function () { if (lauf === 0 && !document.hidden) { letzte = performance.now(); lauf = requestAnimationFrame(schritt); } };
    var anhalten = function () { if (lauf !== 0) { cancelAnimationFrame(lauf); lauf = 0; } };

    var anzeigen = function () {
      clearTimeout(ausblenden); einlesen(); groesse(); aufbauen(); ebene.classList.add('jz-an'); starten();
    };
    var verbergen = function () {
      if (!ebene.classList.contains('jz-an')) { return; }   // war nie an: nichts zu tun
      ebene.classList.remove('jz-an');
      clearTimeout(ausblenden); ausblenden = setTimeout(function () { anhalten(); ctx.setTransform(1, 0, 0, 1, 0, 0); ctx.clearRect(0, 0, leinwand.width, leinwand.height); }, 1400);   // erst nach dem Ausblenden ruhen
    };
    var abgleichen = function () {
      var an = soll();
      schalter.setAttribute('aria-pressed', String(an)); zustand.textContent = an ? 'an' : 'aus';
      if (an) { anzeigen(); } else { verbergen(); }
    };

    var bauen = function () {
      ebene = document.createElement('div'); ebene.className = 'jz-ebene'; ebene.setAttribute('aria-hidden', 'true'); ebene.dataset.jz = zeit;
      leinwand = document.createElement('canvas'); leinwand.className = 'jz-leinwand'; ebene.append(leinwand);
      ctx = leinwand.getContext('2d'); if (!ctx) { return; }
      schalter = document.createElement('button'); schalter.type = 'button'; schalter.className = 'jz-schalter'; schalter.append('Bewegung ');
      zustand = document.createElement('span'); zustand.className = 'jz-zustand'; zustand.setAttribute('aria-hidden', 'true'); schalter.append(zustand);
      schalter.addEventListener('click', function () { merken(soll() ? 'aus' : 'an'); abgleichen(); });
      body.append(ebene, schalter);
      window.addEventListener('resize', function () { if (lauf !== 0 || ebene.classList.contains('jz-an')) { groesse(); } }, { passive: true });
      document.addEventListener('visibilitychange', function () { if (document.hidden) { anhalten(); } else if (ebene.classList.contains('jz-an')) { starten(); } });
      try { reduziert.addEventListener('change', abgleichen); } catch (e) { /* ältere Browser: gilt beim nächsten Laden */ }
      abgleichen();
    };

    // jahreszeiten.css liegt neben dem Skript; erst wenn sie da ist, kommt die Ebene — so springt nichts.
    if (getComputedStyle(document.documentElement).getPropertyValue('--jz-geladen').trim() === '1') { bauen(); return; }
    var stil = document.createElement('link');
    stil.rel = 'stylesheet'; stil.href = String(skript.src || 'jahreszeiten.js').replace(/jahreszeiten\.js(\?[^#]*)?$/, 'jahreszeiten.css$1');
    stil.addEventListener('load', function () { try { bauen(); } catch (e) { /* die Jahreszeiten dürfen die Seite nie stören */ } });
    document.head.appendChild(stil);
  } catch (e) { /* die Jahreszeiten dürfen die Seite nie stören */ }
})();
