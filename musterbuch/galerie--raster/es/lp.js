/* SSI Endoskeleton — Landingpage-Baukasten: Video erst nach Klick, vergangene Termine ausblenden, Formular und Rückmeldung. */
(function () {
  'use strict';

  // Video: bis zum Klick keine Anfrage an den Anbieter; danach youtube-nocookie im selben Rahmen.
  document.querySelectorAll('.lp-video-start').forEach(function (knopf) {
    knopf.addEventListener('click', function () {
      var f = document.createElement('iframe');
      f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(knopf.dataset.lpKennung) + '?autoplay=1';
      f.title = knopf.dataset.lpTitel;
      f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
      f.allowFullscreen = true;
      knopf.replaceWith(f);
      f.focus();
    });
  });

  // Knopf nach dem Video (3.75.0) und Abspielknopf (3.81.0): Jeder Rahmen eines eigenen Videos trägt einen Abspielknopf (im HTML hidden). Bis zum Start
  // zeigt ihn das Skript und nimmt die Bedienleiste des Browsers weg (ohne JavaScript bleibt sie der Weg zum Video); das Startbild zeichnet das CSS dann ganz
  // leicht weich (:has() auf den sichtbaren Knopf, keine Klasse von JS). Rahmen mit Überlagerung (video_ende_knopf im Kopfbereich, ende_knopf im Baustein
  // „video“) zeigen am Ende wieder das Startbild (load() mit preload="none" lädt nichts nach), darüber den Knopf (ein Link — den Sprung ins erste Feld macht
  // der Handler „Sprung zum Formular“ weiter unten) und „Nochmal ansehen“. Solange die Überlagerung steht, ist das Video gesperrt (inert).
  // Nichts startet von selbst: Das Video läuft nur nach dem Klick auf den Abspielknopf, auf „Nochmal ansehen“ oder auf seine eigene Bedienleiste.
  document.querySelectorAll('.lp-video-rahmen').forEach(function (rahmen) {
    var video = rahmen.querySelector('video'), start = rahmen.querySelector('.lp-video-play'), ende = rahmen.querySelector('.lp-video-ende');
    if (!video || !start) { return; }
    // zustand: 'start' (Abspielknopf), 'laeuft' (Bedienleiste) oder 'ende' (Überlagerung)
    function schalten(zustand) {
      start.hidden = zustand !== 'start';
      video.controls = zustand === 'laeuft';
      if (ende) {
        ende.hidden = zustand !== 'ende';
        video.inert = zustand === 'ende';
      }
    }
    function abspielen() {
      schalten('laeuft');
      video.play().catch(function () {});
      video.focus({ preventScroll: true });
    }
    schalten('start');
    start.addEventListener('click', abspielen);
    video.addEventListener('play', function () { schalten('laeuft'); });
    if (!ende) { return; }
    video.addEventListener('ended', function () {
      var hatteFokus = rahmen.contains(document.activeElement);
      // Im Vollbild liegt nur das Video obenauf, die Überlagerung wäre unsichtbar: zuerst zurück ins Fenster.
      if (document.fullscreenElement) { document.exitFullscreen().catch(function () {}); } else if (video.webkitDisplayingFullscreen) { video.webkitExitFullscreen(); }
      video.load();
      schalten('ende');
      if (hatteFokus) { ende.querySelector('.lp-video-ende-knopf').focus({ preventScroll: true }); }
    });
    ende.querySelector('.lp-video-nochmal').addEventListener('click', abspielen);
  });

  // Bildergalerie (3.91.0): Der Knopf eines Bildes zeigt die Großansicht (<dialog>, showModal — Escape schließt ihn von selbst), die Pfeiltasten
  // blättern, ein Klick neben das Bild schließt. Danach liegt der Fokus auf dem Knopf des zuletzt gezeigten Bildes. Ohne showModal (sehr alte
  // Browser) bleibt es beim Raster.
  document.querySelectorAll('.lp-galerie').forEach(function (galerie) {
    var dialog = galerie.querySelector('.lp-galerie-dialog');
    var knoepfe = Array.from(galerie.querySelectorAll('.lp-galerie-knopf'));
    if (!dialog || typeof dialog.showModal !== 'function' || !knoepfe.length) { return; }
    var gross = dialog.querySelector('.lp-galerie-gross'), text = dialog.querySelector('.lp-galerie-text'), zaehler = dialog.querySelector('.lp-galerie-zaehler');
    var jetzt = 0;
    function zeigen(i) {
      jetzt = (i + knoepfe.length) % knoepfe.length;
      var bild = knoepfe[jetzt].querySelector('img'), unterschrift = knoepfe[jetzt].parentNode.querySelector('.lp-galerie-unterschrift');
      gross.removeAttribute('srcset');   // erst die Fassungen weg, dann die Quelle: sonst lädt der Browser kurz das vorige Bild
      gross.src = bild.getAttribute('src');
      gross.srcset = bild.getAttribute('srcset') || '';
      gross.sizes = '100vw';
      gross.setAttribute('width', bild.getAttribute('width'));
      gross.setAttribute('height', bild.getAttribute('height'));
      gross.alt = bild.alt;
      text.textContent = unterschrift ? unterschrift.textContent : '';
      zaehler.textContent = 'Bild ' + (jetzt + 1) + ' von ' + knoepfe.length;
    }
    knoepfe.forEach(function (knopf, i) {
      knopf.addEventListener('click', function () {
        zeigen(i);
        dialog.showModal();
        dialog.querySelector('.lp-galerie-schliessen').focus();
      });
    });
    dialog.addEventListener('click', function (ereignis) {
      var rolle = ereignis.target.closest('[data-lp-g]');
      if (dialog === ereignis.target || (rolle && rolle.dataset.lpG === 'schliessen')) { dialog.close(); return; }
      if (rolle) { zeigen(jetzt + (rolle.dataset.lpG === 'weiter' ? 1 : -1)); }
    });
    dialog.addEventListener('keydown', function (ereignis) {
      if (ereignis.key === 'ArrowLeft' || ereignis.key === 'ArrowRight') {
        ereignis.preventDefault();
        zeigen(jetzt + (ereignis.key === 'ArrowRight' ? 1 : -1));
      }
    });
    // Einen Takt später: Der Browser gibt den Fokus beim Schließen selbst an den öffnenden Knopf zurück, danach erst an das zuletzt gezeigte Bild.
    dialog.addEventListener('close', function () { setTimeout(function () { knoepfe[jetzt].focus(); }, 0); });
  });

  // Druck (3.70.0): Auf Papier lässt sich nichts aufklappen — für den Druck sind alle Fragen offen, danach wieder wie vorher.
  var zugeklappt = [];
  window.addEventListener('beforeprint', function () {
    zugeklappt = Array.from(document.querySelectorAll('details:not([open])'));
    zugeklappt.forEach(function (d) { d.open = true; });
  });
  window.addEventListener('afterprint', function () {
    zugeklappt.forEach(function (d) { d.open = false; });
    zugeklappt = [];
  });

  // Termine: vergangene ausblenden; ist keiner mehr offen, den Ersatztext zeigen.
  var jetzt = Date.now();
  document.querySelectorAll('.lp-termin').forEach(function (block) {
    var offen = 0;
    block.querySelectorAll('[data-lp-ende]').forEach(function (t) {
      if (Date.parse(t.dataset.lpEnde) < jetzt) { t.hidden = true; } else { offen++; }
    });
    if (offen === 0) {
      block.querySelectorAll('.lp-termin-liste, .lp-termin-ort, .lp-termin-preis, .lp-knopf').forEach(function (e) { e.hidden = true; });
      block.querySelector('.lp-termin-leer').hidden = false;
    }
  });

  // Zeit bis zum Termin im Kopfbereich (3.80.0): Der Bau schreibt je Termin ein <time> (das erste sichtbar) und eine leere, verborgene Uhr mit aria-hidden —
  // vorgelesen wird nur das Datum, nie das Zählen. Hier wird der nächste Termin in der Zukunft gewählt und die Ziffern der vier Kästchen gesetzt (Tage, Stunden, Minuten, Sekunden);
  // bei prefers-reduced-motion ohne Sekunden und nur jede halbe Minute. Ist kein Termin mehr offen, verschwindet die Zeile.
  document.querySelectorAll('.lp-countdown').forEach(function (zeile) {
    var uhr = zeile.querySelector('.lp-countdown-uhr'), zeiten = zeile.querySelectorAll('time'), ziel = null, takt = null;
    var ruhig = !!window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var zellen = Array.prototype.slice.call(uhr.querySelectorAll('.lp-countdown-teil'));
    if (ruhig && zellen.length === 4) { zellen.pop().hidden = true; }
    function zeigen() {
      var nun = Date.now();
      if (ziel === null || ziel <= nun) {
        ziel = null;
        zeiten.forEach(function (t) {
          var beginn = Date.parse(t.dateTime);
          t.hidden = ziel !== null || !(beginn > nun);
          if (!t.hidden) { ziel = beginn; }
        });
      }
      if (ziel === null) {
        zeile.hidden = true;
        if (takt !== null) { clearInterval(takt); }
        return;
      }
      var s = Math.floor((ziel - nun) / 1000), werte = [Math.floor(s / 86400), Math.floor(s % 86400 / 3600), Math.floor(s % 3600 / 60), s % 60];
      zellen.forEach(function (z, i) {
        z.firstChild.textContent = i === 0 ? String(werte[0]) : ('0' + werte[i]).slice(-2);
        if (i === 0) { z.lastChild.textContent = werte[0] === 1 ? 'Tag' : 'Tage'; }
      });
      uhr.hidden = false;
    }
    zeigen();
    if (ziel !== null) { takt = setInterval(zeigen, ruhig ? 30000 : 1000); }
  });

  // Mitlaufender Anmeldeknopf (3.80.0): im HTML verborgen. Sichtbar nur, solange der Kopfbereich (mit seinem eigenen Knopf) aus dem Bild ist und der Abschnitt
  // Anmeldung noch weiter unten liegt — ab dem Abschnitt und darunter nie (er verdeckt weder das Formular noch die Fußzeile). Ohne IntersectionObserver bleibt er weg.
  document.querySelectorAll('.lp-mitlaufknopf').forEach(function (knopf) {
    var abschnitt = knopf.closest('section'), kopf = document.querySelector('.lp-hero');
    if (!abschnitt || !('IntersectionObserver' in window)) { return; }
    var kopfImBild = true, erreicht = false;
    function schalten() { knopf.hidden = kopfImBild || erreicht; }
    new IntersectionObserver(function (e) {
      var letzter = e[e.length - 1];
      erreicht = letzter.isIntersecting || letzter.boundingClientRect.top < 0;
      schalten();
    }).observe(abschnitt);
    if (kopf) {
      new IntersectionObserver(function (e) { kopfImBild = e[e.length - 1].isIntersecting; schalten(); }).observe(kopf);
    } else {
      kopfImBild = false;
    }
  });

  // Knopf 2 der Schnellwahl (3.77.0): Die Adresse der Erfolgsberichte je Kampagne — passt utm_campaign der Einstiegsadresse (klein geschrieben) zu einem
  // Eintrag aus data-lp-ziele, nimmt der Knopf dessen Adresse, aber nur eine https-Adresse. Sonst bleibt die Vorgabe aus dem HTML. Gleiches Fenster.
  // fbclid (3.77.0): Kommt der Besucher über eine Meta-Anzeige, trägt das versteckte Formularfeld die Klick-Kennung aus der Adresse (nur erlaubte Zeichen,
  // höchstens 500) — das Panel meldet damit nach der Anmeldung ein Lead-Ereignis an Meta, ohne Adresse und Namen. Kein Cookie, kein Speicher.
  try {
    var einstieg = new URLSearchParams(location.search);
    var kampagne = (einstieg.get('utm_campaign') || '').trim().toLowerCase();
    document.querySelectorAll('a[data-lp-ziele]').forEach(function (a) {
      var ziele = JSON.parse(a.dataset.lpZiele), ziel = kampagne && Object.prototype.hasOwnProperty.call(ziele, kampagne) ? ziele[kampagne] : '';
      if (typeof ziel === 'string' && /^https:\/\//.test(ziel)) { a.href = ziel; }
    });
    var fbclid = einstieg.get('fbclid') || '';
    if (/^[A-Za-z0-9_-]{1,500}$/.test(fbclid)) {
      document.querySelectorAll('form.lp-formular input[name="fbclid"]').forEach(function (feld) { feld.value = fbclid; });
    }
  } catch (e) { /* Vorgabe bleibt */ }

  // Titel: Schriftstufe nach Textmenge (3.59.0). Die Schwellen setzt der Bau in data-lp-stufen (Kontext::TITEL_STUFEN, die einzige Liste), die Stufe
  // von Anfang an data-lp-groesse; hier läuft dieselbe Regel nur nach, wenn sich der Text ändert (Tippen im Bild, Escape). Gezählt wird in Zeichen
  // (Array.from, wie mb_strlen), Leerraum am Rand zählt nicht.
  document.querySelectorAll('[data-lp-stufen]').forEach(function (titel) {
    var grenzen = titel.dataset.lpStufen.split(' ').map(Number);
    new MutationObserver(function () {
      var n = Array.from(titel.textContent.trim()).length;
      titel.dataset.lpGroesse = grenzen.filter(function (g) { return n > g; }).length;
    }).observe(titel, { childList: true, characterData: true, subtree: true });
  });

  // Rückmeldung der Weiterleitungsstelle (?anmeldung=ok|fehler|voll#anmeldung, bei ok je nach Liste &grund=sofort|sofortmail): Meldung zeigen und fokussieren, bei ok und voll ohne
  // Felder; andere Werte wirken nicht. „geschlossen“ (3.54.5): Ist die Anmeldefrist der Liste abgelaufen, kommt ?anmeldung=fehler&grund=geschlossen;
  // dann steht statt des Fehlertexts „Die Anmeldung ist im Moment geschlossen“ da, ohne Felder — die Angaben des Besuchers waren ja in Ordnung.
  // Nur dieser eine Wert von grund wirkt; fehlt der Absatz (Seite aus einer älteren Marke), bleibt es beim bisherigen Fehlertext. „bereits“ gilt als ok (Abwehr in der Tiefe, falls eine Weiterleitungsstelle es
  // noch schickt): Die Seite verrät nicht, ob eine Adresse schon auf der Liste steht. „voll“ (3.52.0) hängt nicht an der
  // Adresse, nur an der Platzgrenze der Liste. Parameter und Sprungmarke verschwinden aus der Adresse — sonst nimmt Chrome
  // beim Sprung zu #anmeldung den Fokus wieder weg, und eine geteilte Adresse zeigte die Meldung statt des Formulars. Damit
  // springt der Browser nicht mehr zur Sprungmarke: Ins Bild bringt die Meldung allein focus() (ohne preventScroll).
  var meldungen = { ok: '.lp-anmeldung-danke', bereits: '.lp-anmeldung-danke', fehler: '.lp-anmeldung-fehler', voll: '.lp-anmeldung-voll' };
  var adresse = new URL(location.href), zustand = adresse.searchParams.get('anmeldung');
  var rueckmeldung = Object.prototype.hasOwnProperty.call(meldungen, zustand);
  var geschlossen = zustand === 'fehler' && adresse.searchParams.get('grund') === 'geschlossen' && document.querySelector('.lp-anmeldung-geschlossen') !== null;
  // „sofort“ und „sofortmail“ (3.79.0): Eine Liste mit Anmeldung ohne Bestätigungsmail schickt ?anmeldung=ok&grund=sofortmail (danach geht eine E-Mail hinaus) oder &grund=sofort (keine Mail) — dann steht
  // der passende Dankesatz („Du bist angemeldet …“) da statt der Bitte um Bestätigung. Nur zu ok (nie bei fehler, voll, bereits); fehlt der Absatz (Seite aus einer älteren Marke) oder kommt ein anderer
  // grund, bleibt es beim bisherigen Dank. Der Grund hängt an der Liste und an der Seite, nie an der Person.
  var sofortAbsaetze = { sofort: '.lp-anmeldung-sofort', sofortmail: '.lp-anmeldung-sofortmail' }, sofortGrund = adresse.searchParams.get('grund');
  var sofort = zustand === 'ok' && Object.prototype.hasOwnProperty.call(sofortAbsaetze, sofortGrund) && document.querySelector(sofortAbsaetze[sofortGrund]) !== null ? sofortAbsaetze[sofortGrund] : '';

  // Meta-Pixel (3.73.0): nur mit Einwilligung. Ohne Banner (Seite ohne Pixel-ID) passiert hier nichts. Bis zum Klick auf „Zustimmen“ geht keine
  // Anfrage an Meta hinaus; gespeichert wird die Wahl erst nach einem Klick (Web-Speicher je Pixel-ID, jeder Zugriff in try — ohne Speicher gilt
  // sie nur bis zum Verlassen der Seite). Ohne gespeicherte Wahl erscheint das Banner, ohne den Fokus an sich zu ziehen (es steht gleich nach dem
  // Sprunglink). „Cookie-Einstellungen“ in der Fußzeile öffnet es wieder (Widerruf) und gibt den Fokus danach dorthin zurück. Nach der Zustimmung:
  // PageView, auf der Rückkehrseite einer Anmeldung (?anmeldung=ok) zusätzlich Lead. Ablehnen nach einer Zustimmung entzieht sie (consent revoke)
  // und löscht die Cookies des Pixels.
  // Google Analytics 4 (3.87.0, data-lp-ga4): dasselbe Banner, dieselbe Wahl. Erst „Zustimmen“ lädt gtag.js (kein Tag Manager) mit der Mess-ID; nach einer
  // Anmeldung zusätzlich generate_lead. Die Wahl wird je Pixel UND Mess-ID gespeichert: Eine alte Zustimmung nur für das Pixel gilt nicht für GA4 (Banner
  // erscheint neu). Ablehnen nach einer Zustimmung schaltet GA4 ab (ga-disable, consent denied) und löscht seine Cookies.
  var einwilligung = document.getElementById('lp-banner');
  var pixel = einwilligung && /^[0-9]{10,20}$/.test(einwilligung.dataset.lpPixel || '') ? einwilligung.dataset.lpPixel : '';
  var ga4 = einwilligung && /^G-[A-Z0-9]{4,12}$/.test(einwilligung.dataset.lpGa4 || '') ? einwilligung.dataset.lpGa4 : '';
  if (pixel || ga4) {
    var schluessel = (pixel ? 'lp-meta-pixel-' + pixel : '') + (ga4 ? (pixel ? '+' : '') + 'lp-ga4-' + ga4 : ''), geladen = false, zurueck = null;
    var aendern = document.querySelector('.lp-fuss-banner');
    var lead = zustand === 'ok' || zustand === 'bereits';
    var lesen = function () { try { return localStorage.getItem(schluessel); } catch (e) { return null; } };
    var merken = function (wahl) { try { localStorage.setItem(schluessel, wahl); } catch (e) { /* ohne Web-Speicher gilt die Wahl nur hier */ } };
    var laden = function () {
      if (geladen) {
        if (pixel) { window.fbq('consent', 'grant'); }
        if (ga4) { window['ga-disable-' + ga4] = false; window.gtag('consent', 'update', { analytics_storage: 'granted' }); }
        return;
      }
      geladen = true;
      if (ga4) {
        window['ga-disable-' + ga4] = false;
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        var gtagSkript = document.createElement('script');
        gtagSkript.async = true;
        gtagSkript.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga4);
        document.head.appendChild(gtagSkript);
        window.gtag('js', new Date());
        window.gtag('config', ga4);
        if (lead) { window.gtag('event', 'generate_lead'); }
      }
      if (!pixel) { return; }
      var fbq = window.fbq = function () { if (fbq.callMethod) { fbq.callMethod.apply(fbq, arguments); } else { fbq.queue.push(arguments); } };
      if (!window._fbq) { window._fbq = fbq; }
      fbq.push = fbq; fbq.loaded = true; fbq.version = '2.0'; fbq.queue = [];
      var skript = document.createElement('script');
      skript.async = true;
      skript.src = 'https://connect.facebook.net/en_US/fbevents.js';
      document.head.appendChild(skript);
      fbq('init', pixel);
      fbq('track', 'PageView');
      if (lead) { fbq('track', 'Lead'); }
    };
    var entziehen = function () {
      if (geladen && pixel) { window.fbq('consent', 'revoke'); }
      if (ga4) {
        window['ga-disable-' + ga4] = true;
        if (geladen) { window.gtag('consent', 'update', { analytics_storage: 'denied' }); }
      }
      var teile = location.hostname.split('.'), domains = [''];
      for (var i = 0; i < teile.length - 1; i++) { domains.push('; domain=.' + teile.slice(i).join('.')); }
      (pixel ? ['_fbp', '_fbc'] : []).concat(ga4 ? ['_ga', '_ga_' + ga4.slice(2), '_gid'] : []).forEach(function (name) {
        domains.forEach(function (d) { document.cookie = name + '=; Max-Age=0; path=/' + d; });
      });
    };
    var zeigen = function (fokus) {
      einwilligung.hidden = false;
      document.documentElement.dataset.lpBanner = 'offen';
      if (aendern) { aendern.setAttribute('aria-expanded', 'true'); }
      if (fokus) { einwilligung.querySelector('[data-lp-wahl]').focus(); }
    };
    // Fokus nie unter dem offenen Banner (WCAG 2.4.11): scroll-padding beachtet nicht jeder Browser beim Tabben — dann rückt die Seite nach.
    document.addEventListener('focusin', function (ereignis) {
      if (einwilligung.hidden || einwilligung.contains(ereignis.target) || !ereignis.target.getBoundingClientRect) { return; }
      var unten = ereignis.target.getBoundingClientRect().bottom, oben = einwilligung.getBoundingClientRect().top;
      if (unten > oben) { window.scrollBy({ top: unten - oben + 16, behavior: 'instant' }); }
    });
    einwilligung.addEventListener('click', function (ereignis) {
      var knopf = ereignis.target.closest && ereignis.target.closest('[data-lp-wahl]');
      if (!knopf) { return; }
      var ja = knopf.dataset.lpWahl === 'ja';
      merken(ja ? 'ja' : 'nein');
      if (ja) { laden(); } else { entziehen(); }
      einwilligung.hidden = true;
      delete document.documentElement.dataset.lpBanner;
      if (aendern) { aendern.setAttribute('aria-expanded', 'false'); }
      if (zurueck) { zurueck.focus(); zurueck = null; }
    });
    if (aendern) {
      aendern.hidden = false;
      aendern.addEventListener('click', function () { zurueck = aendern; zeigen(true); });
    }
    var gewaehlt = lesen();
    if (gewaehlt === 'ja') { laden(); } else if (gewaehlt !== 'nein') { zeigen(false); }
  }

  // Formular: Pflichtfelder prüfen, Fehler am Feld zeigen, das erste Fehlerfeld fokussieren.
  // Ohne JavaScript prüft der Browser selbst (required); mit JavaScript übernehmen die eigenen Meldungen.
  document.querySelectorAll('form.lp-formular').forEach(function (form) {
    var meldung = rueckmeldung && form.querySelector(geschlossen ? '.lp-anmeldung-geschlossen' : sofort || meldungen[zustand]);
    if (meldung) {
      meldung.hidden = false;
      if (zustand !== 'fehler' || geschlossen) { form.querySelector('fieldset').hidden = true; }
      adresse.searchParams.delete('anmeldung'); adresse.searchParams.delete('grund'); adresse.hash = '';
      try { history.replaceState(history.state, '', adresse.href); } catch (e) { /* ohne Verlauf nur ohne Fokus */ }
      meldung.focus();
    }
    form.noValidate = true;
    form.addEventListener('submit', function (ereignis) {
      var erstes = null;
      form.querySelectorAll('[required]').forEach(function (feld) {
        var ok = feld.type === 'checkbox' ? feld.checked : feld.value.trim() !== '' && feld.checkValidity();
        feld.setAttribute('aria-invalid', ok ? 'false' : 'true');
        var fehler = document.getElementById(feld.id + '-fehler');
        if (fehler) { fehler.hidden = ok; }
        if (ok) { feld.removeAttribute('aria-describedby'); } else if (fehler) { feld.setAttribute('aria-describedby', fehler.id); }
        if (!ok && !erstes) { erstes = feld; }
      });
      if (erstes) { ereignis.preventDefault(); erstes.focus(); }
    });
  });

  // Sprung zum Formular (3.59.0): Wer auf einen Knopf oder Link zum Formular (#anmeldung) klickt, bekommt den Cursor gleich ins erste Feld
  // und spart sich einen Klick. Nur nach diesem Klick — nie beim Laden und nie nach einer Rückmeldung (dort fokussiert die Meldung). Der Fokus
  // kommt erst, wenn der Sprung steht (das sanfte Scrollen läuft noch; bei „weniger Bewegung“ gleich) und scrollt nicht selbst (preventScroll).
  // Ziel muss der Anmeldeabschnitt selbst sein (.lp-anmeldung): Der Link „Zum Inhalt springen“ zeigt auf <main id="inhalt">, das das Formular
  // nur enthält — dorthin darf der Cursor nicht (WCAG 2.4.1).
  // Erstes Feld = erstes sichtbares, bedienbares Eingabefeld, nie der Honigtopf; ohne ein solches (Fieldset gesperrt oder nach der
  // Rückmeldung ausgeblendet) passiert nichts. Ein Klick, den das Panel im Bearbeiten-Modus abfängt (defaultPrevented), tut nichts.
  // selbstFokus: Die Statistik unten zählt diesen Fokus nicht als Formularbeginn.
  var selbstFokus = false;
  var ersteFeld = function (form) {
    return Array.from(form.elements).find(function (feld) {
      return /^(INPUT|SELECT|TEXTAREA)$/.test(feld.tagName) && !feld.matches(':disabled') && !feld.closest('.form-hp') && feld.getClientRects().length > 0;
    });
  };
  document.addEventListener('click', function (ereignis) {
    var link = ereignis.target.closest && ereignis.target.closest('a[href^="#"]');
    if (!link || ereignis.defaultPrevented || ereignis.button !== 0 || ereignis.metaKey || ereignis.ctrlKey || ereignis.shiftKey || ereignis.altKey) { return; }
    var ziel = document.getElementById(link.getAttribute('href').slice(1));
    var form = ziel && ziel.matches('.lp-anmeldung') && ziel.querySelector('form.lp-formular'); // nur der Anmeldeabschnitt, nicht <main id="inhalt"> des Skip-Links
    if (!form) { return; }
    var fokussieren = function () {
      var feld = ersteFeld(form), aktiv = document.activeElement;
      if (!feld || (aktiv && aktiv !== document.body && aktiv !== link)) { return; } // Wer schon selbst ein Feld gewählt hat, behält es.
      selbstFokus = true;
      try { feld.focus({ preventScroll: true }); } finally { selbstFokus = false; }
    };
    var stabil = 0, zuletzt = -1, spaetestens = performance.now() + 1500;
    var abwarten = function () {
      stabil = window.scrollY === zuletzt ? stabil + 1 : 0;
      zuletzt = window.scrollY;
      if (stabil >= 6 || performance.now() > spaetestens) { fokussieren(); } else { requestAnimationFrame(abwarten); }
    };
    if (getComputedStyle(document.documentElement).scrollBehavior === 'smooth') { requestAnimationFrame(abwarten); } else { setTimeout(fokussieren, 0); }
  });

  // Plätze (3.52.0): Ist die Anmeldung begrenzt, fragt die Seite den Stand beim Panel ab — nur Zahlen, ohne Cookies. Der Host
  // kommt aus dem Formularziel (data-lp-plaetze-quelle), nie fest aus diesem Skript. Bei „voll“ verschwinden die Felder;
  // scheitert die Abfrage (Netz, Drosselung, Sperre), bleibt der feste Text „Begrenzt auf N Plätze.“ stehen. Nach einer
  // Rückmeldung ohne Felder (ok, bereits, voll, geschlossen) ist die Zahl überholt: keine Abfrage, keine Anzeige — /lp/plaetze ist im
  // Panel bis 60 s zwischengespeichert, /lp/anmelden zählt live, und sonst stünde „Noch 1 … frei“ neben „ausgebucht“.
  // Nach „fehler“ wird gefragt; ist die Liste voll, ersetzt die Meldung „ausgebucht“ die Aufforderung, es noch einmal zu versuchen.
  document.querySelectorAll('.lp-anmeldung-plaetze[data-lp-plaetze-quelle]').forEach(function (anzeige) {
    if (rueckmeldung && (zustand !== 'fehler' || geschlossen)) { anzeige.hidden = true; return; }
    if (!window.fetch) { return; }
    var form = anzeige.closest('form');
    fetch(anzeige.dataset.lpPlaetzeQuelle + '?liste=' + encodeURIComponent(anzeige.dataset.lpPlaetzeListe), { credentials: 'omit' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || typeof d.frei !== 'number' || typeof d.gesamt !== 'number') { return; }
        if (d.voll === true) {
          var felder = form && form.querySelector('fieldset');
          if (felder) { felder.hidden = true; }
          var fehler = form && form.querySelector('.lp-anmeldung-fehler'), voll = form && form.querySelector('.lp-anmeldung-voll');
          if (fehler && voll && !fehler.hidden) {
            fehler.hidden = true; anzeige.hidden = true; voll.hidden = false; voll.focus();
            return;
          }
          anzeige.textContent = 'Ausgebucht';
          return;
        }
        anzeige.textContent = 'Noch ' + d.frei + ' von ' + d.gesamt + (d.gesamt === 1 ? ' Platz' : ' Plätzen') + ' frei';
      })
      .catch(function () { /* der feste Text bleibt stehen */ });
  });

  // Statistik (3.56.0): Zählt anonym Aufruf, Formularbeginn und Absenden beim Panel — ohne Cookies, ohne Web-Speicher (die
  // Einmal-Sperren sind Variablen dieser Seite) und ohne Kennung des Besuchers: nur Verweiser-Host, UTM und Breite. Die Adresse
  // kommt aus dem Formularziel (…/lp/anmelden → …/lp/treffer); eine Seite ohne Anmeldeformular nimmt Liste und Adresse vom <body> (3.88.0) und sendet ohne beides nichts. Do Not Track,
  // Global Privacy Control und data-lp-statistik="aus" am body schalten die Messung ab. Jeder Fehler wird verschluckt. Das
  // Absenden zählt erst, wenn die Prüfung oben es durchgelassen hat (dieser Block steht nach ihr); die Rückkehrseite einer
  // Anmeldung (?anmeldung=…) ist schon gezählt. Vertrag v2 Teil 1 (3.65.0): aufruf, formular und absenden gehen je Seitenaufruf einmal hinaus.
  // Verlassen (3.57.0, mehrfach seit 3.65.0): Bei jedem pagehide oder Verstecken des Tabs geht „verlassen“ mit dauer (ganze Sekunden sichtbarer
  // Zeit seit dem letzten Senden, mindestens 1, alle zusammen höchstens 3600) und tiefe (bisher weitester unterer Fensterrand in Prozent der
  // Seitenhöhe, auf 0|25|50|75|100 gerundet) hinaus, nie zweimal ohne Rückkehr dazwischen; ohne gezählten aufruf (nie sichtbar, Rückkehrseite) nichts.
  // Ist der Tab nach über 60 Sekunden wieder sichtbar, geht ein „da“ ohne dauer und tiefe hinaus.
  // Heatmap (3.89.0): beim ersten Verlassen geht EINMAL „heatmap“ hinaus — dasselbe Format wie das Heatmap-Skript der SSI-Webseiten (siehe unten).
  try {
    var form = document.querySelector('form.lp-formular'), liste = form && form.querySelector('input[name="liste"]');
    var aktion = form && form.getAttribute('action'), ziel = aktion && new URL(aktion, location.href), am = document.body.dataset;
    if (liste && ziel && /\/anmelden$/.test(ziel.pathname)) {
      ziel.pathname = ziel.pathname.replace(/anmelden$/, 'treffer'); ziel.search = ''; ziel.hash = '';
    } else if (!form) {
      // Ohne Formular (3.88.0): Liste und Zähl-Adresse stehen am <body> (data-lp-liste, data-lp-zaehlen — der Rahmen gibt sie aus, wenn der Bau sie kennt).
      liste = am.lpListe ? { value: am.lpListe } : null; ziel = liste && am.lpZaehlen ? new URL(am.lpZaehlen, location.href) : null;
      if (ziel && !/\/treffer$/.test(ziel.pathname)) { ziel = null; }
    } else {
      ziel = null;   // ein Formular ohne Zähl-Ziel (Anbindung fehlt, fremdes Ziel) zählt wie bisher nichts
    }
    if (liste && ziel && navigator.sendBeacon && navigator.doNotTrack !== '1'
      && navigator.globalPrivacyControl !== true && document.body.dataset.lpStatistik !== 'aus') {
      var suche = new URLSearchParams(location.search), gesendet = {}, aufgerufen = false, seit = null, weg = 0, summe = 0, unten = 0;
      var utm = function (name) { return (suche.get('utm_' + name) || '').replace(/[^A-Za-z0-9 _.-]/g, '').slice(0, 60); };
      var melden = function (art, dauer, tiefe, knopf) {
        if (art !== 'verlassen' && art !== 'da' && art !== 'klick') {
          if (gesendet[art]) { return; }
          gesendet[art] = true;
        }
        try {
          var verweiser = document.referrer ? new URL(document.referrer).hostname : '';
          navigator.sendBeacon(ziel.href, new Blob([JSON.stringify({
            v: 2, liste: liste.value.slice(0, 60), art: art, pfad: location.pathname.slice(0, 120),
            ref: verweiser === location.hostname ? '' : verweiser.slice(0, 100),
            utm: { quelle: utm('source'), medium: utm('medium'), kampagne: utm('campaign') }, breite: window.innerWidth,
            dauer: dauer, tiefe: tiefe, knopf: knopf
          })], { type: 'text/plain;charset=UTF-8' }));
        } catch (e) { /* die Statistik darf die Anmeldung nie stören */ }
      };
      // Sichtbar: die Uhr läuft. Das erste Mal ist der Aufruf (ein vorab geladener Tab zählt nicht), später nach über 60 s Abwesenheit ein „da“.
      var sichtbar = function () {
        if (document.visibilityState !== 'visible' || seit !== null) { return; }
        seit = performance.now();
        if (!aufgerufen) { aufgerufen = true; melden('aufruf'); } else if (seit - weg > 60000) { melden('da'); }
      };
      if (!rueckmeldung) { document.addEventListener('visibilitychange', sichtbar); sichtbar(); }
      // Formularbeginn: erster Fokus, erstes Tippen oder Anklicken durch den Besucher (auch im schon aktiven Feld); der Fokus nach dem Sprung (selbstFokus) zählt nicht.
      // Ohne Formular (3.88.0) gibt es beides nicht: nur aufruf, verlassen, da und die Knöpfe.
      if (form) {
        ['focusin', 'input', 'click'].forEach(function (name) {
          form.addEventListener(name, function (ereignis) { if (!selbstFokus && ereignis.target.closest && !ereignis.target.closest('.form-hp')) { melden('formular'); } });
        });
        form.addEventListener('submit', function (ereignis) { if (!ereignis.defaultPrevented) { melden('absenden'); } });
      }
      // Schnellwahl (3.76.0): Klick auf einen der drei Knöpfe oben — einmal je Knopf und Seitenaufruf, nur sein Name (seit 3.77.0 anmelden|bericht|aufzeichnung).
      var geklickt = {};
      document.addEventListener('click', function (ereignis) {
        var knopf = ereignis.target.closest && ereignis.target.closest('[data-lp-knopf]'), name = knopf && knopf.dataset.lpKnopf;
        if (name && !geklickt[name]) { geklickt[name] = true; melden('klick', undefined, undefined, name); }
      });
      // Heatmap (3.89.0): Klicks als Anteil der Breite (Prozent) und der Seitenhöhe (Promille) — so liegen sie bei jeder Fensterbreite ungefähr an derselben
      // Stelle des Inhalts —, dazu der Name des geklickten Links oder Knopfs (data-heatmap, id oder sein Text, höchstens 40 Zeichen; Eingabefelder nie:
      // kein Inhalt, keine Feldnamen). Höchstens 30 Klicks und 12 Namen; nichts davon kennt den Besucher. Gesendet wird beim ersten Verlassen (gehen).
      var klicks = [], namen = [], heatGesendet = false;
      var sauber = function (t) { return String(t || '').replace(/\s+/g, ' ').replace(/[<>"\]]/g, '').trim().slice(0, 40).trim(); };
      var heatName = function (el) {
        var tag = el.tagName.toLowerCase(), eigen = el.getAttribute('data-heatmap');
        if (eigen && sauber(eigen)) { return tag + '[data-heatmap=' + sauber(eigen) + ']'; }
        if (el.id && /^[A-Za-z0-9_-]{1,40}$/.test(el.id)) { return tag + '#' + el.id; }
        if (tag === 'input' || tag === 'select' || tag === 'textarea') { return null; }
        var text = sauber(el.getAttribute('aria-label') || el.textContent);
        return text ? tag + ': ' + text : null;
      };
      document.addEventListener('click', function (ereignis) {
        try {
          if (klicks.length >= 30) { return; }
          var x = Math.floor(ereignis.pageX / Math.max(1, document.documentElement.clientWidth || window.innerWidth) * 100);
          var y = Math.floor(ereignis.pageY / Math.max(1, document.documentElement.scrollHeight) * 1000);
          if (!(x >= 0) || !(y >= 0)) { return; }
          var el = ereignis.target && ereignis.target.closest ? ereignis.target.closest('a, button, summary, [role="button"], [data-heatmap], input[type="submit"], input[type="button"]') : null;
          var n = el ? heatName(el) : null, i = -1;
          if (n) { i = namen.indexOf(n); if (i < 0 && namen.length < 12) { namen.push(n); i = namen.length - 1; } }
          klicks.push([Math.min(99, x), Math.min(999, y), i]);
        } catch (e) { /* die Heatmap darf keinen Klick stören */ }
      }, { capture: true, passive: true });
      var heatmap = function (hoehe) {
        if (heatGesendet) { return; }
        heatGesendet = true;
        try {
          var n = { v: 2, liste: liste.value.slice(0, 60), art: 'heatmap', pfad: location.pathname.slice(0, 120), breite: window.innerWidth,
            tiefe: Math.round(Math.min(1, unten / hoehe) * 20) * 5, k: klicks, e: namen }, text = JSON.stringify(n);
          if (new Blob([text]).size > 2000) {   // zu groß für die Annahme: ohne Namen, die Klicks bleiben
            n.e = []; n.k = klicks.map(function (k) { return [k[0], k[1], -1]; }); text = JSON.stringify(n);
          }
          navigator.sendBeacon(ziel.href, new Blob([text], { type: 'text/plain;charset=UTF-8' }));
        } catch (e) { /* die Heatmap darf das Verlassen nie stören */ }
      };
      // Scroll-Ereignisse kommen höchstens einmal je Bildwechsel; gelesen wird nur die Position, die Seitenhöhe erst beim Verlassen.
      var tiefer = function () { unten = Math.max(unten, window.scrollY + window.innerHeight); };
      // Danach steht die Uhr bis zur Rückkehr: Verstecken und pagehide hintereinander senden einmal.
      var gehen = function () {
        try {
          if (seit === null) { return; }
          tiefer();
          var hoehe = Math.max(1, document.documentElement.scrollHeight), tiefe = Math.round(Math.min(1, unten / hoehe) * 4) * 25, jetzt = performance.now();
          var dauer = Math.min(3600 - summe, Math.max(1, Math.round((jetzt - seit) / 1000)));
          summe += dauer; seit = null; weg = jetzt;
          melden('verlassen', dauer, tiefe);
          heatmap(hoehe);   // einmal je Seitenaufruf, mit derselben Höhe
        } catch (e) { /* die Statistik darf das Verlassen nie stören */ }
      };
      window.addEventListener('scroll', tiefer, { passive: true });
      window.addEventListener('pagehide', gehen);
      document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') { gehen(); } });
    }
  } catch (e) { /* die Statistik darf die Seite nie stören */ }
})();
