/* SSI Endoskeleton — Wo steigen Besucher aus (3.82.0). Merkt sich je Seitenaufruf, welche Abschnitte der Seite in der Mitte des Fensters waren und welcher der letzte war,
   und meldet das beim ersten Verlassen einmal anonym ans Panel (POST /lp/abschnitte, Felder liste, pfad, gesehen, plaetze, letzter). Das Panel zeigt daraus je Seite,
   bis wohin Besucher kommen und wo sie aussteigen. Ohne Cookies, ohne Web-Speicher, ohne Kennung des Besuchers, ohne Mausspur.
   Einbau, eine Zeile unmittelbar vor </body> (Domain klein und ohne www., wie im Panel unter „Meine Webseite“):
     <script src="abschnitte.js" data-quelle="web:beispiel.at" defer></script>
   Abschnitte sind die <section> der Seite (nicht ineinander), dazu <header> und <footer> direkt im <body> und ein Formular direkt in <main>; höchstens 16, von oben gezählt.
   Der Name eines Abschnitts ist seine id, sonst seine erste Überschrift, sonst „abschnitt-<Platz>“ — klein, nur a–z, 0–9 und Bindestrich, höchstens 18 Zeichen.
   Gesendet wird nur auf der Domain selbst (oder www.<Domain>); Do Not Track, Global Privacy Control und data-statistik="aus" am <body> schalten ab; jeder Fehler wird verschluckt. */
(function () {
  'use strict';
  try {
    var skript = document.currentScript;
    var quelle = /^web:((?=.*\.)(?!.*\.\.)[a-z0-9][a-z0-9.-]{0,54}[a-z0-9])$/.exec(skript ? skript.dataset.quelle || '' : '');
    var domain = quelle && quelle[1], host = location.hostname;
    if (!domain || (host !== domain && host !== 'www.' + domain) || !navigator.sendBeacon || !window.IntersectionObserver || navigator.doNotTrack === '1'
      || navigator.globalPrivacyControl === true || !document.body || document.body.dataset.statistik === 'aus') { return; }

    var kurz = function (text) {
      return String(text || '').toLowerCase().replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+/, '').slice(0, 18).replace(/-+$/, '');
    };
    var teile = Array.prototype.filter.call(document.querySelectorAll('section, main > form, body > header, body > footer'), function (e) {
      return !e.parentElement || !e.parentElement.closest('section');
    }).slice(0, 16);
    var namen = [], gesehen = [], letzter = -1, gesendet = false;
    teile.forEach(function (e, i) {
      var kopf = e.querySelector('h1, h2, h3'), name = kurz(e.id) || kurz(kopf && kopf.textContent);
      namen.push(name && namen.indexOf(name) < 0 ? name : 'abschnitt-' + (i + 1));
    });

    // „Gesehen“ heißt: Der Abschnitt hat das mittlere Fünftel des Fensters berührt. Der zuletzt so gesehene ist beim Verlassen der Ausstieg.
    var beobachter = new IntersectionObserver(function (liste) {
      liste.forEach(function (x) {
        var i = teile.indexOf(x.target);
        if (x.isIntersecting && i >= 0) { gesehen[i] = true; letzter = i; }
      });
    }, { rootMargin: '-40% 0px -40% 0px' });
    teile.forEach(function (e) { beobachter.observe(e); });

    var gehen = function () {
      try {
        if (gesendet || letzter < 0) { return; }
        gesendet = true;
        var plaetze = [];
        namen.forEach(function (n, i) { if (gesehen[i]) { plaetze.push(i + 1); } });
        navigator.sendBeacon('https://panel.ssi.at/lp/abschnitte', new URLSearchParams({
          liste: quelle[0], pfad: location.pathname.slice(0, 120), gesehen: plaetze.map(function (p) { return namen[p - 1]; }).join(','), plaetze: plaetze.join(','), letzter: namen[letzter]
        }));
      } catch (e) { /* die Messung darf das Verlassen nie stören */ }
    };
    window.addEventListener('pagehide', gehen);
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') { gehen(); } });
  } catch (e) { /* die Messung darf die Seite nie stören */ }
})();
