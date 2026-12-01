/* SSI Endoskeleton — Eine Frage an Besucher (3.82.0). Holt beim Panel die eine Frage der Webseite (zwei bis drei Antworten) und zeigt sie als kleine Karte unten:
   frühestens nach 12 Sekunden oder wenn 40 % der Seite gerollt sind, nie solange jemand in ein Formularfeld schreibt. Kein Fenster, das die Seite sperrt: Die Karte nimmt
   keinen Fokus, lässt sich mit dem Kreuz oder Escape schließen und kommt nach Antwort oder Schließen nicht wieder. Nach dem Klick stehen der Satz und der Knopf, die im Panel
   zu dieser Antwort hinterlegt sind (Ziel nur auf der eigenen Webseite: #anker oder /pfad).
   Einbau, eine Zeile unmittelbar vor </body> (Domain klein und ohne www., wie im Panel unter „Meine Webseite“; frage.css liegt neben frage.js und wird von selbst geladen):
     <script src="frage.js" data-quelle="web:beispiel.at" defer></script>
   Liegt unten schon etwas (Cookie-Hinweis, Chat), wartet die Frage, solange es da ist: data-nicht-bei="<CSS-Selektor>" an der Zeile, z. B. data-nicht-bei="#hinweis.offen".
   Farben über CSS-Variablen der Seite (--bf-grund, --bf-text, --bf-linie, --bf-knopf, --bf-knopf-text, --bf-radius), siehe frage.css.
   Gezählt wird anonym beim Panel (POST /lp/frage/antwort, Felder frage und e = gezeigt | zu | a1 | a2 | a3): kein Cookie, keine Kennung des Besuchers. Im Web-Speicher des
   Browsers steht nur „frage-<Nummer>“ = 1, damit dieselbe Frage nicht wiederkommt. Gefragt wird nur auf der Domain selbst (oder www.<Domain>); Do Not Track, Global Privacy
   Control und data-frage="aus" am <body> schalten die Frage ab; jeder Fehler wird verschluckt, die Seite bleibt ohne dieses Skript voll nutzbar. */
(function () {
  'use strict';
  try {
    var skript = document.currentScript;
    var quelle = /^web:((?=.*\.)(?!.*\.\.)[a-z0-9][a-z0-9.-]{0,54}[a-z0-9])$/.exec(skript ? skript.dataset.quelle || '' : '');
    var domain = quelle && quelle[1], host = location.hostname;
    if (!domain || (host !== domain && host !== 'www.' + domain) || !navigator.sendBeacon || !window.fetch || navigator.doNotTrack === '1'
      || navigator.globalPrivacyControl === true || !document.body || document.body.dataset.frage === 'aus') { return; }
    var PANEL = 'https://panel.ssi.at', ZIEL = /^(#[A-Za-z0-9_-]{1,80}|\/(?!\/)[^\s\\]{0,119})$/;

    var erledigt = function (id, setzen) {
      try { if (setzen) { localStorage.setItem('frage-' + id, '1'); } return localStorage.getItem('frage-' + id) === '1'; } catch (e) { return false; }
    };
    var melden = function (id, was) {
      try { navigator.sendBeacon(PANEL + '/lp/frage/antwort', new URLSearchParams({ frage: String(id), e: was })); } catch (e) { /* die Frage darf die Seite nie stören */ }
    };
    var el = function (art, klasse, text) { var e = document.createElement(art); e.className = klasse; if (text) { e.textContent = text; } return e; };

    var zeigen = function (f) {
      var karte = el('aside', 'bf'), frage = el('p', 'bf-frage', f.frage.slice(0, 140)), knoepfe = el('div', 'bf-knoepfe'), folge = el('div', 'bf-folge'), zu = el('button', 'bf-zu', '×');
      var beantwortet = false;
      var weg = function () { karte.remove(); document.documentElement.classList.remove('bf-offen'); };
      var schliessen = function () { if (!beantwortet) { melden(f.id, 'zu'); } erledigt(f.id, true); weg(); };
      karte.setAttribute('role', 'region'); karte.setAttribute('aria-label', 'Eine kurze Frage');
      zu.type = 'button'; zu.setAttribute('aria-label', 'Frage schließen'); zu.addEventListener('click', schliessen);
      folge.setAttribute('aria-live', 'polite');
      karte.addEventListener('keydown', function (e) { if (e.key === 'Escape') { schliessen(); } });
      f.antworten.forEach(function (a, i) {
        var knopf = el('button', 'bf-knopf', String(a.text || '').slice(0, 40));
        knopf.type = 'button';
        knopf.addEventListener('click', function () {
          beantwortet = true; melden(f.id, 'a' + (i + 1)); erledigt(f.id, true);
          frage.hidden = true; knoepfe.remove();
          folge.append(el('p', 'bf-satz', String(a.folge || 'Danke für deine Antwort.').slice(0, 200)));
          if (a.knopf && ZIEL.test(a.ziel || '')) {   // weiterführen: nur auf die eigene Webseite
            var weiter = el('a', 'bf-weiter', String(a.knopf).slice(0, 40));
            weiter.setAttribute('href', a.ziel); weiter.addEventListener('click', function () { setTimeout(weg, 0); });
            folge.append(weiter); weiter.focus();
          } else { zu.focus(); setTimeout(weg, 9000); }
        });
        knoepfe.append(knopf);
      });
      karte.append(frage, knoepfe, folge, zu);
      document.body.append(karte); document.documentElement.classList.add('bf-offen');
      melden(f.id, 'gezeigt');
    };

    // Reif ist die Frage nach 12 Sekunden oder 40 % Rollweg; gezeigt wird sie erst, wenn der Tab sichtbar ist, niemand in einem Formularfeld steht und nichts von data-nicht-bei offen ist.
    var warten = function (f) {
      var reif = false, gezeigt = false;
      var versuch = function () {
        try {
          var feld = document.activeElement, sperre = skript.dataset.nichtBei;
          if (!reif || gezeigt || document.visibilityState !== 'visible' || (feld && /^(INPUT|TEXTAREA|SELECT)$/.test(feld.tagName)) || (sperre && document.querySelector(sperre))) { return; }
          gezeigt = true; zeigen(f);
        } catch (e) { /* die Frage darf die Seite nie stören */ }
      };
      setTimeout(function () { reif = true; versuch(); }, 12000);
      window.addEventListener('scroll', function () {
        var weg = document.documentElement.scrollHeight - window.innerHeight;
        if (weg > 0 && window.scrollY / weg >= 0.4) { reif = true; }
        versuch();
      }, { passive: true });
      document.addEventListener('focusout', function () { setTimeout(versuch, 0); });
      document.addEventListener('click', function () { setTimeout(versuch, 400); });
      document.addEventListener('visibilitychange', versuch);
    };

    fetch(PANEL + '/lp/frage?quelle=' + encodeURIComponent(quelle[0]), { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (f) {
      if (!f || typeof f.id !== 'number' || typeof f.frage !== 'string' || !Array.isArray(f.antworten) || f.antworten.length < 2 || f.antworten.length > 3 || erledigt(f.id)) { return; }
      var stil = document.createElement('link');
      stil.rel = 'stylesheet'; stil.href = String(skript.src || 'frage.js').replace(/frage\.js(\?[^#]*)?$/, 'frage.css$1');
      document.head.appendChild(stil);
      warten(f);
    }).catch(function () { /* ohne Panel keine Frage */ });
  } catch (e) { /* die Frage darf die Seite nie stören */ }
})();
