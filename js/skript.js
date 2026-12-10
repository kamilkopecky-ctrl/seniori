/* E-Bezpečí pro seniory */
(function () {
  'use strict';
  // Anonymní statistika (jen počty po hodinách, každá událost nejvýš jednou za návštěvu)
  var ping = function (k) {
    try { if (sessionStorage.getItem('st-' + k)) return; sessionStorage.setItem('st-' + k, '1'); } catch (e) {}
    if (location.protocol === 'file:') return;
    try { if (navigator.sendBeacon) navigator.sendBeacon('stat.php?k=' + encodeURIComponent(k)); else fetch('stat.php?k=' + encodeURIComponent(k), { keepalive: true }); } catch (e) {}
  };
  window.ebsPing = ping;
  var root = document.documentElement;
  /* Texty jsou v souboru texty.json, stránka je dostane jako window.TEXTY */
  var TX = (window.TEXTY && window.TEXTY.skript) || {};
  function t(klic, hodnoty) {
    var s = TX[klic] || '';
    if (hodnoty) Object.keys(hodnoty).forEach(function (k) { s = s.split('{' + k + '}').join(hodnoty[k]); });
    return s;
  }
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Velikost písma ---------- */
  var sizeBtns = document.querySelectorAll('.sizer .tbtn');
  function setSize(n) {
    root.setAttribute('data-size', n);
    sizeBtns.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.size === String(n) ? 'true' : 'false'); });
    try { localStorage.setItem('pismo', String(n)); } catch (e) {}
    if (typeof fitMenu === 'function') setTimeout(fitMenu, 0);
  }
  setSize(root.getAttribute('data-size') || '1');
  sizeBtns.forEach(function (b) { b.addEventListener('click', function () { setSize(b.dataset.size); }); });

  /* ---------- Světlý / tmavý režim (výchozí je světlý) ---------- */
  var themeBtn = document.getElementById('themeBtn');
  var themeLabel = document.getElementById('themeLabel');
  function isDark() { return root.getAttribute('data-theme') === 'dark'; }
  function syncTheme() {
    var d = isDark();
    themeBtn.setAttribute('aria-pressed', d ? 'true' : 'false');
    var lbl = d ? t('rezim-svetly') : t('rezim-tmavy');
    themeLabel.textContent = lbl;
    themeBtn.setAttribute('aria-label', lbl);
    themeBtn.setAttribute('title', lbl);
  }
  themeBtn.addEventListener('click', function () {
    var next = isDark() ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('rezim', next); } catch (e) {}
    syncTheme();
  });
  syncTheme();


  /* ---------- Hlas dědy Ládi (krátké hlášky, jen po kliknutí, dá se vypnout) ---------- */
  var voiceBtn = document.getElementById('voiceBtn');
  var hlasZap = true; try { hlasZap = localStorage.getItem('hlas-dedy') !== 'off'; } catch (e) {}
  var hlasAudio = null;
  function syncVoice() {
    if (!voiceBtn) return;
    voiceBtn.setAttribute('aria-pressed', hlasZap ? 'true' : 'false');
    var lbl = hlasZap ? t('hlas-vypnout') : t('hlas-zapnout');
    voiceBtn.setAttribute('aria-label', lbl); voiceBtn.setAttribute('title', lbl);
  }
  window.dedaHlas = function (jmeno, el, vzdy) {
    if (!hlasZap && !vzdy) return;
    if (vzdy) ping('hlas-pusten');
    try {
      if (hlasAudio) { hlasAudio.onended = null; hlasAudio.pause(); }
      var fronta = String(jmeno).split(',');
      hlasAudio = new Audio('zvuk/deda/' + fronta[0] + '.mp3');
      hlasVlastnik = el || null;
      var img = el && (el.querySelector ? el.querySelector('img') : null);
      if (img) img.classList.add('mluvi');
      hlasAudio.onpause = function () { if (img) img.classList.remove('mluvi'); if (!hlasPokracuje) syncRepro(); };
      hlasAudio.onended = function () {
        if (fronta.length > 1) { hlasPokracuje = true; window.dedaHlas(fronta.slice(1).join(','), el, true); hlasPokracuje = false; return; }
        if (img) img.classList.remove('mluvi'); syncRepro();
      };
      hlasAudio.onplay = syncRepro;
      var pr = hlasAudio.play(); if (pr && pr.catch) pr.catch(function () { syncRepro(); });
    } catch (e) {}
  };
  // Přepínač: když děda právě mluví, klik na jeho reproduktor ho zastaví; další klik ho pustí znovu.
  var hlasVlastnik = null, hlasPokracuje = false;
  var dedaMluvi = function () { return !!(hlasAudio && !hlasAudio.paused && !hlasAudio.ended); };
  var patriK = function (box) { return !!(hlasVlastnik && box && (hlasVlastnik === box || box.contains(hlasVlastnik) || hlasVlastnik.contains(box))); };
  window.dedaStop = function () { if (hlasAudio) { hlasAudio.onended = null; hlasAudio.pause(); } syncRepro(); };
  var IKONA_HRAJ = '<svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z"></path><path d="M15.5 9a4 4 0 0 1 0 6M18 6.5a7.5 7.5 0 0 1 0 11"></path></svg>';
  var IKONA_STOP = '<svg aria-hidden="true" viewBox="0 0 24 24"><rect x="6.5" y="6.5" width="11" height="11" rx="2" fill="currentColor" stroke="none"></rect></svg>';
  function syncRepro() {
    var hraje = dedaMluvi();
    document.querySelectorAll('.deda-repro').forEach(function (b) {
      var on = hraje && patriK(b.closest('.guide, .deda-say, .ava-wrap'));
      if (b.classList.contains('hraje') === on) return;
      b.classList.toggle('hraje', on);
      b.innerHTML = on ? IKONA_STOP : IKONA_HRAJ;
      var l = on ? t('hlas-zastavit') : t('hlas-pustit'); b.setAttribute('aria-label', l); b.title = l;
    });
  }
  window.dedaPrepni = function (jmeno, el, box) {
    if (dedaMluvi() && patriK(box || el)) { window.dedaStop(); return; }
    window.dedaHlas(jmeno, el, true);
  };
  window.dedaHlasJednou = function (jmeno, el, klic) {
    var k = 'hlas-' + (klic || jmeno); try { if (sessionStorage.getItem(k)) return; sessionStorage.setItem(k, '1'); } catch (e) {}
    window.dedaHlas(jmeno, el);
  };
  if (voiceBtn) voiceBtn.addEventListener('click', function () {
    hlasZap = !hlasZap; try { localStorage.setItem('hlas-dedy', hlasZap ? 'on' : 'off'); } catch (e) {}
    if (!hlasZap && hlasAudio) hlasAudio.pause();
    syncVoice();
  });
  syncVoice();
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.deda-play');
    if (b) window.dedaPrepni(b.dataset.hlas, b.closest('.guide') || b, b.closest('.guide') || b);
  });


  /* ---------- Lupa na snímcích ukázek (myš i prst) ---------- */
  (function () {
    var ZOOM = 2;
    document.querySelectorAll('.shot2').forEach(function (fig) {
      var box = fig.querySelector('.shot2-in'), frame = fig.querySelector('.shot2-frame'), img = frame && frame.querySelector('img');
      if (!box || !img) return;
      var lens = document.createElement('span'); lens.className = 'lupa'; lens.setAttribute('aria-hidden', 'true'); box.appendChild(lens);
      var tip = document.createElement('p'); tip.className = 'lupa-tip'; tip.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"></circle><path d="M15.5 15.5L21 21M8 10.5h5M10.5 8v5"></path></svg>' + t('lupa-tip');
      fig.parentNode.insertBefore(tip, fig.nextSibling);
      function ukaz(cx, cy, dotyk) {
        var ri = img.getBoundingClientRect(), rb = box.getBoundingClientRect();
        var x = Math.max(0, Math.min(ri.width, cx - ri.left)), y = Math.max(0, Math.min(ri.height, cy - ri.top));
        var rw = (lens.offsetWidth || 320) / 2, rh = (lens.offsetHeight || 130) / 2;
        lens.style.backgroundImage = 'url("' + (img.currentSrc || img.src) + '")';
        lens.style.backgroundSize = (ri.width * ZOOM) + 'px ' + (ri.height * ZOOM) + 'px';
        lens.style.backgroundPosition = (rw - x * ZOOM) + 'px ' + (rh - y * ZOOM) + 'px';
        var lx = ri.left - rb.left + x - rw, ly = ri.top - rb.top + y - rh + (dotyk === 'pod' ? rh + 26 : dotyk ? -(rh + 40) : 0);
        lx = Math.max(-rb.width * 0.15, Math.min(rb.width * 1.15 - 2 * rw, lx));
        lens.style.left = lx + 'px'; lens.style.top = ly + 'px';
        lens.classList.add('on'); ping('lupa');
      }
      function skryj() { lens.classList.remove('on'); }
      function uvnitr(cx, cy) { var ri = img.getBoundingClientRect(); return cx >= ri.left && cx <= ri.right && cy >= ri.top && cy <= ri.bottom; }
      box.addEventListener('pointermove', function (e) {
        if (e.pointerType === 'touch') return;
        if (uvnitr(e.clientX, e.clientY)) ukaz(e.clientX, e.clientY, false); else skryj();
      });
      box.addEventListener('pointerleave', function (e) { if (e.pointerType !== 'touch') skryj(); });
      box.addEventListener('touchstart', function (e) { var p = e.touches[0]; if (e.target.closest('mark.side') || !uvnitr(p.clientX, p.clientY)) return; ukaz(p.clientX, p.clientY, true); }, { passive: true });
      box.addEventListener('touchmove', function (e) { var p = e.touches[0]; if (!lens.classList.contains('on')) return; e.preventDefault(); ukaz(p.clientX, p.clientY, true); }, { passive: false });
      box.addEventListener('touchend', function () { setTimeout(skryj, 900); });
      // po výběru varovného čísla ukáže lupu na jeho řádku
      fig.addEventListener('ebs-znak', function (e) {
        var ri = img.getBoundingClientRect(); ukaz(ri.left + ri.width * 0.45, e.detail.y, 'pod');
        clearTimeout(fig._lt); fig._lt = setTimeout(skryj, 4000);
      });
    });
  })();


  /* ---------- Občasné hlášky dědy Ládi (bublina vlevo dole + hlas, jen po první interakci) ---------- */
  var HLASKY = [['previtu-je-plny-internet', 'hlaska-previtu'], ['nenechte-se-nachytat', 'hlaska-nachytat'], ['nudit-nebudete', 'hlaska-nudit'], ['heslo-ani-vnukovi', 'hlaska-heslo'], ['kdyz-spechaji', 'hlaska-spechaji'], ['banka-nevola', 'hlaska-banka'], ['zaveste-a-zavolejte', 'hlaska-zaveste'], ['neklikejte-v-sms', 'hlaska-sms'], ['pin-klice', 'hlaska-pin'], ['moc-vyhodne', 'hlaska-vyhodne'], ['zeptejte-se-v-chatu', 'hlaska-chat', 'chat'], ['zeptejte-se-vnoucat', 'hlaska-vnoucata', 'chat'], ['policie-ucet', 'hlaska-policie'], ['kod-z-sms', 'hlaska-kod'], ['slecna-letenka', 'hlaska-slecna'], ['nespecha', 'hlaska-nespecha'], ['umela-inteligence', 'hlaska-ai'], ['pripady', 'hlaska-pripady'], ['dezinformace', 'hlaska-dezinfo'], ['lez-ublizi', 'hlaska-lez'], ['bublina-009', 'hlaska-pet-minut']];
  var hlaskyZbyva = [];
  var hlaskaPosledni = 0, hlaskaPocet = 0, interakce = false;
  document.addEventListener('pointerdown', function () { interakce = true; }, { once: true });
  document.addEventListener('keydown', function () { interakce = true; }, { once: true });
  // je už nějaký děda vidět? (průvodce nebo bublina v obsahu) – pak druhého neukazujeme
  function dedaNaObrazovce() {
    var vh = window.innerHeight || document.documentElement.clientHeight;
    return Array.prototype.some.call(document.querySelectorAll('.guide, .deda-say'), function (g) {
      if (!g.offsetParent && getComputedStyle(g).position !== 'fixed') return false;
      var r = g.getBoundingClientRect(); return r.height > 0 && r.bottom > 40 && r.top < vh - 40;
    });
  }
  // když se při posouvání objeví děda v obsahu, bublina vlevo dole zmizí
  window.addEventListener('scroll', function () {
    var el = document.getElementById('dedaToast');
    if (el && el.classList.contains('on') && dedaNaObrazovce()) { el.classList.remove('on'); setTimeout(function () { el.remove(); }, 400); }
  }, { passive: true });
  window.dedaHlaska = function (vynutit) {
    var ted = Date.now();
    if (!vynutit) {
      if (!interakce || hlaskaPocet >= 4 || ted - hlaskaPosledni < 90000 || Math.random() < 0.45) return;
      if (document.body.classList.contains('chat-open')) return;
    }
    if (dedaNaObrazovce()) return;
    hlaskaPosledni = ted; hlaskaPocet++;
    if (!hlaskyZbyva.length) hlaskyZbyva = HLASKY.slice().sort(function () { return Math.random() - 0.5; });
    var fabEl = document.getElementById('chatFab');
    if (!fabEl || fabEl.hidden) hlaskyZbyva = hlaskyZbyva.filter(function (x) { return x[2] !== 'chat'; });
    if (!hlaskyZbyva.length) return;
    var h = hlaskyZbyva.pop();
    var old = document.getElementById('dedaToast'); if (old) old.remove();
    var el = document.createElement('div'); el.id = 'dedaToast'; el.className = 'deda-toast'; el.setAttribute('role', 'status');
    el.innerHTML = '<img alt="" src="obrazky/dedecek/pratelsky.png"><p><b>' + t('hlaska-kdo') + '</b> ' + t(h[1]) + (h[2] === 'chat' ? '<span class="toast-akce"><a class="btn primary" href="#" data-otevri-chat>' + t('hlaska-chat-btn') + '</a></span>' : '') + '<button type="button" class="toast-x" aria-label="' + t('hlaska-zavrit') + '">×</button></p>';
    document.body.appendChild(el);
    requestAnimationFrame(function () { el.classList.add('on'); });
    var pryc = function () { el.classList.remove('on'); setTimeout(function () { el.remove(); }, 400); };
    el.querySelector('.toast-x').onclick = pryc; setTimeout(pryc, h[2] === 'chat' ? 11000 : 7000);
    var oc = el.querySelector('[data-otevri-chat]');
    if (oc) oc.onclick = function (e) { e.preventDefault(); pryc(); if (fabEl) fabEl.click(); };
    window.dedaRepro(el, h[0]);
    if (window.dedaHlas) window.dedaHlas(h[0], el);
  };


  /* ---------- Blikající reproduktor u dědy: po klepnutí řekne svou hlášku ---------- */
  window.dedaRepro = function (box, hlas) {
    if (!box || !hlas) return;
    box.setAttribute('data-hlas', hlas);
    var img = box.querySelector('img'); if (!img || box.querySelector('.deda-repro')) return;
    var wrap = document.createElement('span'); wrap.className = 'ava-wrap';
    img.parentNode.insertBefore(wrap, img); wrap.appendChild(img);
    var b = document.createElement('button'); b.type = 'button'; b.className = 'deda-repro';
    b.setAttribute('aria-label', t('hlas-pustit')); b.title = t('hlas-pustit');
    b.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z"></path><path d="M15.5 9a4 4 0 0 1 0 6M18 6.5a7.5 7.5 0 0 1 0 11"></path></svg>';
    b.addEventListener('click', function (e) { e.stopPropagation(); b.classList.add('hrano'); window.dedaPrepni(box.getAttribute('data-hlas'), wrap, box); });
    wrap.appendChild(b);
  };
  document.querySelectorAll('.guide[data-hlas]').forEach(function (g) { window.dedaRepro(g, g.getAttribute('data-hlas')); });
  try { new MutationObserver(function () {
    document.querySelectorAll('.deda-say[data-hlas]').forEach(function (g) { if (!g.querySelector('.deda-repro')) window.dedaRepro(g, g.getAttribute('data-hlas')); });
  }).observe(document.body, { childList: true, subtree: true }); } catch (e) {}


  /* ---------- Odběr novinek e-mailem ---------- */
  (function () {
    var f = document.getElementById('odber'); if (!f) return;
    var msg = f.querySelector('.odber-msg'), inp = f.querySelector('#odberEmail'), btn = f.querySelector('button');
    if (location.protocol !== 'file:') fetch('odber.php?stav=1', { cache: 'no-store' })
      .then(function (r) { return (r.headers.get('content-type') || '').indexOf('json') > -1 ? r.json() : null; })
      .then(function (d) { if (d && d.zapnuto === false) f.hidden = true; }).catch(function () {});
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var email = inp.value.trim();
      msg.className = 'odber-msg';
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) { msg.textContent = t('odber-email'); msg.classList.add('chyba'); inp.focus(); return; }
      btn.disabled = true;
      fetch('odber.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: email, web: f.web.value }) })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (x) {
          if (x.ok && x.d.ok) { msg.textContent = x.d.uz ? t('odber-uz') : (x.d.odeslano ? t('odber-ok') : t('odber-zapsano')); msg.classList.add('ok'); inp.value = ''; }
          else { msg.textContent = x.d && x.d.chyba === 'email' ? t('odber-email') : t('odber-chyba'); msg.classList.add('chyba'); }
        })
        .catch(function () { msg.textContent = t('odber-chyba'); msg.classList.add('chyba'); })
        .then(function () { btn.disabled = false; });
    });
  })();

  /* ---------- Vzkaz redakci (stránka Zdroje, vzkaz.php) ---------- */
  (function () {
    var f = document.getElementById('vzkaz'); if (!f) return;
    var msg = f.querySelector('.odber-msg'), btn = f.querySelector('button');
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var txt = f.zprava.value.trim(), email = f.email.value.trim();
      msg.className = 'odber-msg';
      if (txt.length < 5) { msg.textContent = t('vzkaz-kratky'); msg.classList.add('chyba'); f.zprava.focus(); return; }
      if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) { msg.textContent = t('odber-email'); msg.classList.add('chyba'); f.email.focus(); return; }
      btn.disabled = true;
      fetch('vzkaz.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ zprava: txt, email: email, web: f.web.value, stranka: location.hash }) })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (x) {
          if (x.ok && x.d.ok) { msg.textContent = t('vzkaz-ok'); msg.classList.add('ok'); f.reset(); }
          else { msg.textContent = t(x.d && x.d.chyba === 'limit' ? 'vzkaz-limit' : x.d && x.d.chyba === 'email' ? 'odber-email' : x.d && x.d.chyba === 'kratky' ? 'vzkaz-kratky' : 'vzkaz-chyba'); msg.classList.add('chyba'); }
        })
        .catch(function () { msg.textContent = t('vzkaz-chyba'); msg.classList.add('chyba'); })
        .then(function () { btn.disabled = false; });
    });
  })();

  /* ---------- Odkazy na konkrétní ukázku (data-tab) ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-tab]'); if (!a) return;
    var tab = a.getAttribute('data-tab');
    setTimeout(function () { var b = document.getElementById('tab-' + tab); if (b) { b.click(); var ex = document.getElementById('ex-' + tab); if (ex) ex.scrollIntoView({ behavior: 'smooth', block: 'start' }); } }, 80);
  });


  /* ---------- Prověření e-shopu (seznam rizikových e-shopů ČOI přes eshopy.php) ---------- */
  (function () {
    var forms = document.querySelectorAll('.eshop-check'); if (!forms.length) return;
    var e2 = function (x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var naplnInfo = function (d) { if (!d || !d.pocet) return; forms.forEach(function (f) { var i = f.querySelector('.eshop-info'); if (i) i.textContent = t('eshop-info', { pocet: d.pocet.toLocaleString('cs-CZ'), datum: d.aktualizace }); }); };
    if (location.protocol !== 'file:') fetch('eshopy.php?stav=1', { cache: 'no-store' }).then(function (r) { return r.ok ? r.json() : null; }).then(naplnInfo).catch(function () {});
    forms.forEach(function (f) {
      var inp = f.querySelector('input'), out = f.querySelector('.eshop-out'), btn = f.querySelector('button');
      f.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var q = inp.value.trim();
        out.className = 'eshop-out';
        if (!/[a-z0-9-]+\.[a-z]{2,}/i.test(q)) { out.innerHTML = '<p>' + e2(t('eshop-adresa')) + '</p>'; out.classList.add('info'); inp.focus(); return; }
        btn.disabled = true;
        fetch('eshopy.php?q=' + encodeURIComponent(q), { cache: 'no-store' })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            naplnInfo(d);
            if (d.chyba) { out.innerHTML = '<p>' + e2(t('eshop-adresa')) + '</p>'; out.classList.add('info'); return; }
            if (d.nalezeno) {
              var z = d.zaznam || {};
              out.innerHTML = '<p class="eshop-h">' + e2(t('eshop-riziko', { web: d.dotaz })) + '</p>' +
                (z.duvod ? '<p><b>' + e2(t('eshop-duvod')) + '</b> ' + e2(z.duvod) + '</p>' : '') +
                (z.datum ? '<p><b>' + e2(t('eshop-datum')) + '</b> ' + e2(z.datum) + '</p>' : '') +
                '<p>' + e2(t('eshop-riziko-rada')) + '</p>';
              out.classList.add('riziko');
            } else {
              out.innerHTML = '<p class="eshop-h">' + e2(t('eshop-ne', { web: d.dotaz })) + '</p><p>' + e2(t('eshop-ne-rada')) + '</p>' +
                (d.podobne && d.podobne.length ? '<p><b>' + e2(t('eshop-podobne')) + '</b> ' + d.podobne.map(function (p) { return e2(p.web); }).join(', ') + '</p>' : '');
              out.classList.add('ne');
            }
          })
          .catch(function () { out.innerHTML = '<p>' + e2(t('eshop-chyba')) + ' <a href="https://coi.gov.cz/pro-spotrebitele/rizikove-e-shopy/" rel="noopener" target="_blank">coi.gov.cz</a></p>'; out.classList.add('info'); })
          .then(function () { btn.disabled = false; });
      });
    });
  })();

  /* ---------- Ozubené kolečko s nastavením ---------- */
  (function () {
    var g = document.getElementById('gearBtn'), pnl = document.getElementById('setPanel'); if (!g || !pnl) return;
    var otevri = function (on) { pnl.hidden = !on; g.setAttribute('aria-expanded', on ? 'true' : 'false'); };
    g.addEventListener('click', function (e) { e.stopPropagation(); otevri(pnl.hidden); });
    document.addEventListener('click', function (e) { if (!pnl.hidden && !pnl.contains(e.target) && e.target !== g) otevri(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pnl.hidden) { otevri(false); g.focus(); } });
  })();

  /* ---------- Horní menu ---------- */
  var topbar = document.getElementById('topbar');
  var menuBtn = document.getElementById('menuBtn');
  var menuLabel = document.getElementById('menuLabel');
  var nav = document.getElementById('mainnav');
  function closeMenu() {
    if (!topbar) return;
    topbar.classList.remove('open');
    menuBtn.setAttribute('aria-expanded', 'false');
    menuLabel.textContent = t('menu-otevrit');
  }
  // v mobilním menu zobrazíme obě řady (podvody a kritické čtení) pod sebou
  if (nav) nav.querySelectorAll('.mnav-grp').forEach(function (g) {
    var src = document.getElementById(g.getAttribute('data-z'));
    if (!src) return;
    var l = src.querySelector('.subnav-l'), u = src.querySelector('ul');
    g.innerHTML = '<p class="mnav-h">' + (l ? l.textContent.replace(/:\s*$/, '') : '') + '</p>';
    g.appendChild(u.cloneNode(true));
  });
  // Na počítači: dvě rozbalovací tlačítka v hlavním menu (obsah se bere z řad #podnav a #subnav)
  if (nav) (function () {
    var help = nav.querySelector('.help-btn'), box = document.createElement('div'); box.className = 'ddnav';
    var otevrene = null;
    var zavri = function () { if (!otevrene) return; otevrene.classList.remove('open'); otevrene.querySelector('.dd-btn').setAttribute('aria-expanded', 'false'); otevrene = null; };
    ['podnav', 'subnav'].forEach(function (zid) {
      var src = document.getElementById(zid); if (!src) return;
      var l = src.querySelector('.subnav-l'), u = src.querySelector('ul');
      var dd = document.createElement('div'); dd.className = 'dd dd-' + zid;
      var b = document.createElement('button'); b.type = 'button'; b.className = 'dd-btn'; b.setAttribute('aria-expanded', 'false'); b.setAttribute('aria-controls', 'dd-' + zid);
      b.innerHTML = '<span>' + (l ? l.textContent.replace(/:\s*$/, '') : '') + '</span><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>';
      var p = document.createElement('div'); p.className = 'dd-panel'; p.id = 'dd-' + zid;
      var uu = u.cloneNode(true); p.appendChild(uu);
      dd.appendChild(b); dd.appendChild(p); box.appendChild(dd);
      b.addEventListener('click', function (e) { e.stopPropagation(); var byl = otevrene === dd; zavri(); if (!byl) { dd.classList.add('open'); b.setAttribute('aria-expanded', 'true'); otevrene = dd; } });
      uu.addEventListener('click', function (e) { if (e.target.closest('a')) zavri(); });
    });
    nav.insertBefore(box, help);
    document.addEventListener('click', function (e) { if (!e.target.closest('.ddnav')) zavri(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') zavri(); });
    window.addEventListener('hashchange', zavri);
  })();
  function fitMenu() {
    if (!topbar) return;
    var tooWide = window.innerWidth < 1060;
    topbar.classList.toggle('compact', tooWide);
    if (!tooWide) closeMenu();
  }
  if (topbar) {
    menuBtn.addEventListener('click', function () {
      var open = !topbar.classList.contains('open');
      topbar.classList.toggle('open', open);
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      menuLabel.textContent = open ? t('menu-zavrit') : t('menu-otevrit');
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
    window.addEventListener('resize', fitMenu);
    if (window.ResizeObserver) new ResizeObserver(fitMenu).observe(document.documentElement);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitMenu);
    fitMenu();
    var onScroll = function () { topbar.classList.toggle('scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- Přepínání témat ---------- */
  var views = Array.prototype.slice.call(document.querySelectorAll('.view'));
  var ids = views.map(function (v) { return v.id; });
  function show(hash, focus) {
    var id = (hash || '').replace('#', '');
    var target = null;
    if (id === 'temata') { id = 'uvod'; target = document.getElementById('temata'); }
    if (id === 'mapa') { id = 'novinky'; target = document.getElementById('mapa'); }
    if (ids.indexOf(id) === -1) id = 'uvod';
    views.forEach(function (v) { v.classList.toggle('active', v.id === id); });
    document.body.setAttribute('data-view', id);
    ping(id);
    document.querySelectorAll('[data-view]').forEach(function (a) {
      if (a.getAttribute('data-view') === id) a.setAttribute('aria-current', 'page');
      else a.removeAttribute('aria-current');
    });
    closeMenu();
    // při prvním vstupu do kapitoly děda přečte text své bubliny (stejný zvuk jako reproduktor)
    var kritDeda = window.dedaKritView && window.dedaKritView(id);
    var gUvod = document.querySelector('#' + id + ' .guide[data-hlas]');
    if (kritDeda) {}
    else if (id !== 'uvod' && gUvod && window.dedaHlasJednou && interakce) setTimeout(function () { window.dedaHlasJednou(gUvod.getAttribute('data-hlas'), gUvod, 'kapitola-' + id); }, 900);
    else if (id !== 'uvod' && id !== 'kviz' && window.dedaHlaska) setTimeout(function () { window.dedaHlaska(); }, 2500);
    if (target) {
      setTimeout(function () { target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' }); }, 30);
    } else {
      window.scrollTo(0, 0);
      if (focus) {
        var h = document.querySelector('#' + id + ' h1');
        if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: true }); }
      }
    }
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href^="#"]');
    if (!a) return;
    var hash = a.getAttribute('href');
    e.preventDefault();
    try { if (location.hash !== hash) location.hash = hash; } catch (err) {}
    show(hash, true);
  });
  window.addEventListener('hashchange', function () { show(location.hash, true); });
  show(location.hash, false);
  // prohlížeč při načtení s #kotvou skočí na začátek kapitoly pod lištu – vrátíme stránku nahoru
  window.addEventListener('load', function () { var h = (location.hash || '').slice(1); if (ids.indexOf(h) !== -1) setTimeout(function () { window.scrollTo(0, 0); }, 0); });

  /* ---------- Střídání fotek v pozadí úvodu ---------- */
  (function () {
    var box = document.getElementById('heroSlides');
    if (!box || reduce) return;
    var imgs = Array.prototype.slice.call(box.querySelectorAll('.hero-bg'));
    if (imgs.length < 2) return;
    var i = 0, timer = null;
    // další fotky se načtou až po načtení stránky
    window.addEventListener('load', function () {
      imgs.forEach(function (im) { if (im.dataset.src) { im.src = im.dataset.src; im.removeAttribute('data-src'); } });
    });
    var next = function () {
      var uvod = document.getElementById('uvod');
      if (document.hidden || (uvod && !uvod.classList.contains('active'))) return;
      var n = (i + 1) % imgs.length;
      if (!imgs[n].complete || !imgs[n].naturalWidth) return; // fotka ještě není načtená
      imgs[i].classList.remove('on');
      imgs[n].classList.add('on');
      i = n;
    };
    timer = setInterval(next, 7000);
  })();

  /* ---------- Vyhledávání ---------- */
  (function () {
  var form = document.getElementById('hledat');
  if (!form) return;
  {
    var q = document.getElementById('q'), box = document.getElementById('vysledky'),
        list = document.getElementById('seznam'), count = document.getElementById('pocet');
    var index = null, hits = [];
    var norm = function (x) { return (x || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
    var esc = function (x) { return x.replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var BLOCK = /^(P|LI|H1|H2|H3|H4|SUMMARY|FIGCAPTION|BLOCKQUOTE|DD|DT|TD|TH|LABEL|BUTTON|DIV|SPAN)$/;
    var clean = function (x) { return (x || '').replace(/\s+/g, ' ').replace(/\s*[+−]\s*$/, '').trim(); };
    var buildIndex = function () {
      index = [];
      views.forEach(function (v) {
        if (v.id === 'uvod') return;
        var navA = document.querySelector('.mainnav [data-view="' + v.id + '"]');
        var h1 = v.querySelector('h1');
        var chapter = clean(navA ? navA.textContent : (h1 ? h1.textContent : v.id));
        var lastHead = h1 ? clean(h1.textContent) : chapter;
        var done = new Set();
        var walker = document.createTreeWalker(v, NodeFilter.SHOW_TEXT);
        var node;
        while ((node = walker.nextNode())) {
          if (node.nodeValue.replace(/\s/g, '').length < 2) continue;
          var el = node.parentElement;
          if (!el || el.closest('.sr, script, style, .back, [aria-hidden="true"], button.tab, .quiz')) continue;
          // najít nejbližší „blok“ textu (odstavec, položku seznamu, nadpis…)
          while (el && el !== v && !BLOCK.test(el.tagName)) el = el.parentElement;
          if (!el || el === v) continue;
          if (el.tagName === 'SPAN' || el.tagName === 'DIV') {
            var up = el.parentElement && el.parentElement.closest('p, li, h1, h2, h3, h4, summary, blockquote, figcaption');
            if (up && v.contains(up)) el = up;
          }
          if (done.has(el)) continue;
          done.add(el);
          var txt = clean(el.textContent);
          if (txt.length < 3) continue;
          var isHead = /^(H[1-4]|SUMMARY)$/.test(el.tagName);
          if (/^H[1-3]$/.test(el.tagName)) lastHead = txt;
          var title = lastHead;
          var det = el.closest('details');
          if (det && det.querySelector('summary')) title = clean(det.querySelector('summary').textContent);
          else {
            var card = el.closest('article, .card, .case, figure');
            if (card && card !== v) {
              var ch = card.querySelector('h2, h3, h4, strong, b, .tag');
              if (ch) title = clean(ch.textContent);
            }
          }
          if (isHead) title = txt;
          index.push({ el: el, view: v.id, chapter: chapter, heading: title, text: txt, n: norm(txt), nh: norm(title), head: isHead });
        }
      });
    };
    var snippet = function (text, words) {
      var n = norm(text), pos = n.indexOf(words[0]);
      var start = Math.max(0, pos - 50), end = Math.min(text.length, Math.max(pos, 0) + 110);
      var part = (start > 0 ? '…' : '') + text.slice(start, end) + (end < text.length ? '…' : '');
      var out = esc(part), nOut = norm(out);
      // zvýraznit první výskyt každého slova (bez ohledu na diakritiku)
      words.forEach(function (w) {
        var i = norm(out).indexOf(w);
        if (i >= 0 && w.length > 1) out = out.slice(0, i) + '<mark>' + out.slice(i, i + w.length) + '</mark>' + out.slice(i + w.length);
      });
      return out;
    };
    var run = function () {
      var raw = q.value.trim();
      if (!raw) { box.hidden = true; return; }
      if (!index) buildIndex();
      // jednoduché české skloňování: u delších slov stačí shoda začátku (bankéř → bankéře, bankéřem)
      var words = norm(raw).replace(/deep ?fake/g, 'falesne video').split(/\s+/).filter(Boolean).map(function (w) { return w.length > 6 ? w.slice(0, -2) : w.length > 4 ? w.slice(0, -1) : w; });
      list.innerHTML = '';
      if (raw.length < 2) { count.textContent = t('hledat-kratke'); box.hidden = false; return; }
      var sig = words.filter(function (w) { return w.length > 2; });
      if (!sig.length) sig = words;
      var need = Math.max(1, Math.ceil(sig.length * 0.6));
      var best = {};
      index.forEach(function (it) {
        var matched = 0, sc = 0;
        sig.forEach(function (w) {
          var inT = it.n.indexOf(w) > -1, inH = it.nh.indexOf(w) > -1;
          if (inT || inH) matched++;
          if (inT) sc += it.head ? 5 : 2;
          if (inH) sc += 3;
        });
        if (matched < need || (sc === 0)) return;
        sc += matched * 10;
        var key = it.view + '|' + it.heading;
        if (!best[key] || best[key].sc < sc) best[key] = { it: it, sc: sc };
      });
      hits = Object.keys(best).map(function (k) { return best[k]; })
        .sort(function (a, b) { return b.sc - a.sc; }).slice(0, 8);
      words = sig;
      count.textContent = hits.length ? t('hledat-pocet', { n: hits.length }) : t('hledat-nic');
      hits.forEach(function (h, i) {
        var li = document.createElement('li');
        li.innerHTML = '<a href="#' + h.it.view + '" data-hit="' + i + '"><span class="s-ch">' + esc(h.it.chapter) + '</span>' +
          '<span class="s-h">' + esc(h.it.heading.length > 90 ? h.it.heading.slice(0, 88) + '…' : h.it.heading) + '</span>' +
          (h.it.text !== h.it.heading ? '<span class="s-snip">' + snippet(h.it.text, words) + '</span>' : '') + '</a>';
        list.appendChild(li);
      });
      box.hidden = false;
    };
    var reveal = function (el) {
      var panel = el.closest('[role="tabpanel"][hidden], [hidden]');
      if (panel && panel.id) {
        var tab = document.querySelector('[aria-controls="' + panel.id + '"]');
        if (tab) tab.click();
      }
      var target = el;
      while (target && target.offsetParent === null && target !== document.body) target = target.parentElement;
      return target || el;
    };
    var timer;
    q.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 150); if (q.value.trim().length > 2) ping('hledani'); });
    q.addEventListener('focus', function () { if (q.value.trim()) run(); });
    form.addEventListener('submit', function (e) {
      e.preventDefault(); run();
      var first = list.querySelector('a'); if (first) first.focus();
    });
    list.addEventListener('click', function (e) {
      var a = e.target.closest('a[data-hit]'); if (!a) return;
      e.preventDefault(); e.stopPropagation();
      var h = hits[+a.getAttribute('data-hit')]; if (!h) return;
      box.hidden = true;
      try { history.pushState(null, '', '#' + h.it.view); } catch (err) {}
      show('#' + h.it.view, false);
      setTimeout(function () {
        var el = reveal(h.it.el);
        el.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
        el.classList.remove('search-hit'); void el.offsetWidth; el.classList.add('search-hit');
        setTimeout(function () { el.classList.remove('search-hit'); }, 2400);
      }, 120);
    });
    document.addEventListener('click', function (e) { if (!form.contains(e.target)) box.hidden = true; });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !box.hidden) { box.hidden = true; q.focus(); }
      if (!box.hidden && (e.key === 'ArrowDown' || e.key === 'ArrowUp') && form.contains(document.activeElement)) {
        var links = Array.prototype.slice.call(list.querySelectorAll('a'));
        if (!links.length) return;
        e.preventDefault();
        var i = links.indexOf(document.activeElement);
        i = e.key === 'ArrowDown' ? Math.min(links.length - 1, i + 1) : i - 1;
        if (i < 0) q.focus(); else links[i].focus();
      }
    });
    document.querySelectorAll('.chip').forEach(function (c) {
      c.addEventListener('click', function () { q.value = c.textContent.trim(); run(); q.focus(); });
    });
    var sb = document.getElementById('searchBtn');
    if (sb) sb.addEventListener('click', function () {
      if (location.hash && location.hash !== '#uvod') { try { history.pushState(null, '', '#uvod'); } catch (err) {} }
      show('#uvod', false);
      setTimeout(function () { q.focus({ preventScroll: true }); form.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' }); }, 60);
    });
  }
  })();

  /* ---------- Články z hlavního webu E-Bezpečí (veřejné API, načítá se v prohlížeči) ---------- */
  window.ebClanky = (function () {
    var p = null;
    return function () {
      if (!p) p = (window.fetch ? fetch('https://www.e-bezpeci.cz/api/clanky?druh=article,news,kitchen&jazyk=cs&limit=8', { credentials: 'omit' })
        .then(function (r) { return r.ok ? r.json() : {}; }).then(function (d) { return ((d && d.items) || []).filter(function (it) { return !/senior/i.test((it.url || '') + ' ' + (it.title || '')); }); }).catch(function () { return []; }) : Promise.resolve([]));
      return p;
    };
  })();
  (function () {
    var ul = document.getElementById('ebNovinky');
    if (!ul) return;
    var esc = function (x) { return String(x || '').replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    window.ebClanky().then(function (items) {
      items = items.filter(function (it) { return /^https:\/\/(www\.)?e-bezpeci\.cz\//.test(it.url || ''); }).slice(0, 5);
      if (!items.length) return;
      ul.innerHTML = items.map(function (it) {
        var d = new Date(String(it.published_at || '').replace(' ', 'T') + 'Z');
        return '<li><a href="' + esc(it.url) + '" target="_blank" rel="noopener">' + esc(it.title) + '</a>' + (isNaN(d) ? '' : '<span>' + d.getDate() + '. ' + (d.getMonth() + 1) + '. ' + d.getFullYear() + '</span>') + '</li>';
      }).join('');
      ul.closest('.eb-novinky').hidden = false;
    });
  })();

  /* ---------- Zpravodajská lišta dole (jen na počítači) ---------- */
  (function () {
    var bar = document.getElementById('ticker'), pas = document.getElementById('tickerPas');
    if (!bar || !pas || !window.fetch || !window.matchMedia) return;
    var mq = window.matchMedia('(min-width: 900px) and (pointer: fine)');
    var zavreno = false;
    try { zavreno = sessionStorage.getItem('ebs-ticker') === 'skryto'; } catch (e) {}
    if (zavreno) return;
    var esc = function (x) { return String(x || '').replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var datum = function (iso) { var d = new Date(iso + 'T12:00:00'); return isNaN(d) ? '' : d.getDate() + '. ' + (d.getMonth() + 1) + '.'; };
    var nacti = function (u) { return fetch(u, { cache: 'no-cache' }).then(function (r) { return r.ok ? r.json() : {}; }).catch(function () { return {}; }); };
    Promise.all([nacti('novinky.json'), nacti('lista.json'), window.ebClanky ? window.ebClanky() : []])
      .then(function (res) {
        var pol = ((res[0] && res[0].polozky) || []).slice().sort(function (a, b) { return (b.datum || '').localeCompare(a.datum || ''); }).slice(0, 10).map(function (it) {
          return '<a class="ticker-z" href="#novinky"><span class="ticker-st st-policie">' + esc(t('lista-policie')) + '</span><span class="ticker-d">' + esc(datum(it.datum)) + (it.kraj ? ' · ' + esc(it.kraj) : '') + '</span>' + esc(it.nadpis) + '</a>';
        });
        var zaj = ((res[1] && res[1].polozky) || []).map(function (it) {
          var st = /^(tip|vite|nove)$/.test(it.stitek) ? it.stitek : 'tip';
          var href = /^#[a-z0-9-]+$/.test(it.odkaz || '') || /^https:\/\//.test(it.odkaz || '') ? it.odkaz : '#uvod';
          return '<a class="ticker-z" href="' + esc(href) + '"' + (href.charAt(0) === '#' ? '' : ' target="_blank" rel="noopener"') + '><span class="ticker-st st-' + st + '">' + esc(t('lista-' + st)) + '</span>' + esc(it.text) + '</a>';
        });
        var eb = (res[2] || []).filter(function (it) { return /^https:\/\/(www\.)?e-bezpeci\.cz\//.test(it.url || ''); }).slice(0, 6).map(function (it) {
          return '<a class="ticker-z" href="' + esc(it.url) + '" target="_blank" rel="noopener"><span class="ticker-st st-ebezpeci">' + esc(t('lista-ebezpeci')) + '</span>' + esc(it.title) + '</a>';
        });
        var items = [];
        for (var k = 0; k < Math.max(pol.length, zaj.length, eb.length); k++) { if (pol[k]) items.push(pol[k]); if (zaj[k]) items.push(zaj[k]); if (eb[k]) items.push(eb[k]); }
        if (!items.length) return;
        var html = items.join('<span class="ticker-sep" aria-hidden="true">●</span>');
        pas.innerHTML = '<div class="ticker-in">' + html + '<span class="ticker-sep" aria-hidden="true">●</span></div><div class="ticker-in" aria-hidden="true">' + html.replace(/<a /g, '<a tabindex="-1" ') + '<span class="ticker-sep">●</span></div>';
        var nastav = function () {
          var on = mq.matches;
          bar.hidden = !on;
          document.body.classList.toggle('has-ticker', on);
          if (on) { var w = pas.firstChild.offsetWidth; pas.style.setProperty('--ticker-dur', Math.max(40, Math.round(w / 45)) + 's'); }
        };
        nastav();
        if (mq.addEventListener) mq.addEventListener('change', nastav);
        var pauza = document.getElementById('tickerPauza');
        pauza.addEventListener('click', function () {
          var p = bar.classList.toggle('stop');
          pauza.setAttribute('aria-pressed', p ? 'true' : 'false');
        });
        document.getElementById('tickerZavri').addEventListener('click', function () {
          bar.hidden = true; document.body.classList.remove('has-ticker');
          try { sessionStorage.setItem('ebs-ticker', 'skryto'); } catch (e) {}
          if (mq.removeEventListener) mq.removeEventListener('change', nastav);
        });
      })
      .catch(function () {});
  })();

  /* ---------- Ze sociálních sítí: rozbory příspěvků (soubor rozbory.json) ---------- */
  (function () {
    var box = document.querySelector('.rozbory');
    if (!box || !window.fetch) return;
    var esc = function (x) { return String(x || '').replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var tucne = function (x) { return esc(x).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>'); };
    var odkaz = function (u) { return /^https:\/\//.test(u || '') ? u : ''; };
    var obr = function (u) { return /^obrazky\/[a-z0-9\/._-]+$/i.test(u || '') ? u : ''; };
    var datum = function (iso) { var d = new Date(iso + 'T12:00:00'); return isNaN(d) ? '' : d.getDate() + '. ' + (d.getMonth() + 1) + '. ' + d.getFullYear(); };
    fetch('rozbory.json', { cache: 'no-cache' })
      .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
      .then(function (data) {
        var items = (data && data.polozky) || [];
        if (!items.length) return;
        items.sort(function (a, b) { return (b.datum || '').localeCompare(a.datum || ''); });
        box.innerHTML = items.map(function (it) {
          var v = /^(nepravda|zavadejici|bez-kontextu|pravda|podvod|satira)$/.test(it.verdikt) ? it.verdikt : 'nepravda';
          var img = obr(it.obrazek);
          var zdroje = (it.zdroje || []).filter(function (z) { return odkaz(z.odkaz); }).map(function (z) { return '<li><a href="' + esc(z.odkaz) + '" target="_blank" rel="noopener">' + esc(z.nazev || z.odkaz) + '</a></li>'; }).join('');
          return '<details class="rozbor card lift" id="rozbor-' + esc(it.id || '') + '"><summary>' +
            (img ? '<span class="rozbor-img"><img src="' + esc(img) + '" alt="' + esc(it.obrazek_popis || '') + '" loading="lazy"></span>' : '') +
            '<span class="rozbor-hlava"><span class="rozbor-meta"><span class="verdikt-stitek v-' + v + '">' + esc(t('rozbor-' + v)) + '</span>' + esc(it.sit || '') + (it.datum ? ' · ' + datum(it.datum) : '') + '</span>' +
            '<span class="rozbor-tvrzeni">„' + esc(it.tvrzeni) + '“</span></span><span aria-hidden="true" class="plus">+</span></summary>' +
            '<div class="more">' + (img ? '<a class="rozbor-velky" href="' + esc(img) + '" target="_blank" rel="noopener"><img src="' + esc(img) + '" alt="' + esc(it.obrazek_popis || '') + '" loading="lazy"></a>' : '') + (it.shrnuti ? '<p class="rozbor-shrnuti">' + tucne(it.shrnuti) + '</p>' : '') +
            (it.rozbor || []).map(function (p) { return '<p>' + tucne(p) + '</p>'; }).join('') +
            (it.jak_poznat ? '<div class="tell"><b>' + esc(t('rozbor-jak-poznat')) + '</b> ' + tucne(it.jak_poznat) + '</div>' : '') +
            (zdroje ? '<div class="rozbor-zdroje"><b>' + esc(t('rozbor-zdroje')) + '</b><ul>' + zdroje + '</ul></div>' : '') +
            '</div></details>';
        }).join('');
        if (location.hash.indexOf('#rozbor-') === 0) { var d = document.getElementById(location.hash.slice(1)); if (d) { d.open = true; } }
      })
      .catch(function () {});
  })();

  /* ---------- Novinky od policie (soubor novinky.json) ---------- */
  (function () {
    var lists = document.querySelectorAll('.news-list');
    if (!lists.length || !window.fetch) return;
    var esc = function (x) { return String(x || '').replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var datum = function (iso) {
      var d = new Date(iso + 'T12:00:00');
      return isNaN(d) ? esc(iso) : d.getDate() + '. ' + (d.getMonth() + 1) + '. ' + d.getFullYear();
    };
    var bezpecnyOdkaz = function (u) { return /^https:\/\//.test(u || '') ? u : ''; };
    // Mapa podvodů: body podle pole "mista" v novinkách
    var kreslitMapu = function (items) {
      var box = document.querySelector('.map-box'), panel = document.getElementById('mapPanel');
      if (!box || !panel) return;
      var svg = box.querySelector('svg'), g = svg.querySelector('.pins'), NS = 'http://www.w3.org/2000/svg';
      var lon0 = +svg.dataset.lon0, lat0 = +svg.dataset.lat0, k = +svg.dataset.k, sc = +svg.dataset.sc;
      var bod = function (lon, lat) { return [(lon - lon0) * k * sc, (lat0 - lat) * sc]; };
      var list = box.closest('.map-wrap') && document.querySelector('#novinky .news-list');
      var rada = list ? list.getAttribute('data-rada') : '', cela = list ? list.getAttribute('data-cela') : '';
      var pocty = {};
      items.forEach(function (it) { pocty[it.kraj] = (pocty[it.kraj] || 0) + 1; });
      svg.querySelectorAll('.kraj').forEach(function (p) {
        var n = pocty[p.getAttribute('data-kraj')] || 0;
        p.classList.toggle('ma', n > 0);
        if (n > 1) p.classList.add('ma2');
      });
      var ukaz = function (it, misto, pin) {
        svg.querySelectorAll('.pin.on').forEach(function (x) { x.classList.remove('on'); });
        if (pin) pin.classList.add('on');
        var url = /^https:\/\//.test(it.odkaz || '') ? it.odkaz : '';
        panel.innerHTML = '<p class="news-meta"><span class="news-tag">' + esc(it.stitek) + '</span><time>' + datum(it.datum) + '</time></p>' +
          '<p class="map-place">' + esc(misto) + ' · ' + esc(it.kraj) + '</p>' +
          '<h3>' + esc(it.nadpis) + '</h3><p>' + esc(it.text) + '</p>' +
          (it.rada ? '<p class="news-tip"><b>' + esc(rada) + '</b> ' + esc(it.rada) + '</p>' : '') +
          (url ? '<p><a class="btn small" href="' + esc(url) + '" rel="noopener" target="_blank">' + esc(cela) + '</a></p>' : '');
        panel.classList.add('filled');
      };
      g.innerHTML = '';
      items.slice().reverse().forEach(function (it, idx) {
        (it.mista || []).forEach(function (m) {
          if (typeof m.lat !== 'number' || typeof m.lon !== 'number') return;
          var xy = bod(m.lon, m.lat);
          var pin = document.createElementNS(NS, 'g');
          pin.setAttribute('class', 'pin');
          pin.setAttribute('tabindex', '0');
          pin.setAttribute('role', 'button');
          pin.setAttribute('aria-label', box.dataset.pripad + ' ' + it.nadpis + ', ' + m.nazev + ', ' + datum(it.datum));
          pin.setAttribute('transform', 'translate(' + xy[0].toFixed(1) + ',' + xy[1].toFixed(1) + ')');
          pin.innerHTML = '<circle class="halo" r="22"></circle><circle class="dot" r="11"></circle><title>' + esc(m.nazev + ': ' + it.nadpis) + '</title>';
          var go = function () { ukaz(it, m.nazev, pin); };
          pin.addEventListener('click', go);
          pin.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
          g.appendChild(pin);
        });
      });
    };
    fetch('novinky.json', { cache: 'no-cache' })
      .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
      .then(function (data) {
        var items = (data && data.polozky) || [];
        items.sort(function (a, b) { return (b.datum || '').localeCompare(a.datum || ''); });
        document.querySelectorAll('.news-date').forEach(function (el) { el.textContent = datum(data.aktualizovano || (items[0] && items[0].datum) || ''); });
        kreslitMapu(items);
        var zp = document.getElementById('zdrojePolicie');
        if (zp) zp.innerHTML = items.filter(function (it) { return bezpecnyOdkaz(it.odkaz); }).map(function (it) { return '<li><a href="' + esc(it.odkaz) + '" target="_blank" rel="noopener">' + esc(it.zdroj || 'Policie ČR') + ' – ' + esc(it.nadpis) + '</a> <span>(' + datum(it.datum) + ')</span></li>'; }).join('');
        lists.forEach(function (list) {
          var limit = +list.getAttribute('data-limit') || items.length;
          list.innerHTML = items.slice(0, limit).map(function (it) {
            var url = bezpecnyOdkaz(it.odkaz);
            return '<article class="news-card">' +
              '<p class="news-meta"><span class="news-tag">' + esc(it.stitek) + '</span><time datetime="' + esc(it.datum) + '">' + datum(it.datum) + '</time><span>' + esc(it.kraj) + '</span></p>' +
              '<h3>' + esc(it.nadpis) + '</h3>' +
              '<p>' + esc(it.text) + '</p>' +
              (it.rada ? '<p class="news-tip"><b>' + esc(list.getAttribute('data-rada')) + '</b> ' + esc(it.rada) + '</p>' : '') +
              (url ? '<p class="news-src"><img alt="" class="src-logo" height="20" src="obrazky/logo-policie.png" width="20"> ' + esc(list.getAttribute('data-zdroj')) + ' ' + esc(it.zdroj) + ' · <a href="' + esc(url) + '" rel="noopener" target="_blank">' + esc(list.getAttribute('data-cela')) + '</a></p>' : '') +
              '</article>';
          }).join('');
        });
      })
      .catch(function () {
        lists.forEach(function (list) { list.innerHTML = '<p class="news-err">' + esc(list.getAttribute('data-chyba')) + '</p>'; });
      });
  })();

  /* ---------- Poradce E-Bezpečí (chat přes chat.php) ---------- */
  (function () {
    var fab = document.getElementById('chatFab'), panel = document.getElementById('chat');
    if (!fab || !panel) return;
    var log = document.getElementById('chatLog'), form = document.getElementById('chatForm'),
        input = document.getElementById('chatInput'), sugg = document.getElementById('chatSugg'),
        closeBtn = document.getElementById('chatClose');
    var history = [], busy = false;
    var relace = ''; try { relace = sessionStorage.getItem('chat-relace') || ''; } catch (e) {}
    if (!/^[a-f0-9]{16}$/.test(relace)) { relace = Array.from({ length: 16 }, function () { return '0123456789abcdef'[Math.floor(Math.random() * 16)]; }).join(''); try { sessionStorage.setItem('chat-relace', relace); } catch (e) {} }
    var esc = function (x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    // jednoduché formátování odpovědi: odstavce, odrážky, tučné písmo a odkazy
    var format = function (txt) {
      return esc(txt).split(/\n{2,}/).map(function (blk) {
        var lines = blk.split('\n');
        var isList = lines.every(function (l) { return /^\s*([-*•]|\d+[.)])\s+/.test(l); });
        var inline = function (l) {
          return l.replace(/\*\*(.+?)\*\*/g, '<b>$1</b>')
            .replace(/(https?:\/\/[^\s<]+[^\s<.,;:!?)])/g, '<a href="$1" rel="noopener" target="_blank">$1</a>')
            .replace(/(^|[\s(])(www\.[a-z0-9-]+\.[a-z.]{2,}[^\s<]*[^\s<.,;:!?)])/gi, '$1<a href="https://$2" rel="noopener" target="_blank">$2</a>');
        };
        if (isList) return '<ul>' + lines.map(function (l) { return '<li>' + inline(l.replace(/^\s*([-*•]|\d+[.)])\s+/, '')) + '</li>'; }).join('') + '</ul>';
        return '<p>' + lines.map(inline).join('<br>') + '</p>';
      }).join('');
    };
    var add = function (who, html) {
      var d = document.createElement('div');
      d.className = 'msg ' + who;
      d.innerHTML = '<span class="sr">' + esc(t(who === 'me' ? 'chat-ty' : 'chat-on')) + '</span>' + html;
      log.appendChild(d);
      log.scrollTop = log.scrollHeight;
      return d;
    };
    var open = function (on) {
      panel.hidden = !on;
      fab.setAttribute('aria-expanded', on ? 'true' : 'false');
      document.body.classList.toggle('chat-open', on);
      if (on) setTimeout(function () { input.focus(); }, 50); else fab.focus();
      if (on) ping('chat-otevren');
      if (on && window.dedaHlasJednou) window.dedaHlasJednou('nazdarek', panel.querySelector('.chat-ava') || panel);
    };
    // Když je chatbot v config.php vypnutý, tlačítko se schová
    if (location.protocol !== 'file:') {
      fetch('chat.php?stav=1', { cache: 'no-store' })
        .then(function (r) { return (r.headers.get('content-type') || '').indexOf('json') > -1 ? r.json() : null; })
        .then(function (d) {
          if (d && d.zapnuto === false) fab.hidden = true;
          if (d && d.ukladani) { var note = panel.querySelector('.chat-ai span'); if (note) note.insertAdjacentHTML('beforeend', ' ' + t('chat-ukladani')); }
        })
        .catch(function () {});
    }
    fab.addEventListener('click', function () { open(panel.hidden); });
    closeBtn.addEventListener('click', function () { open(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) open(false); });
    var send = function (text) {
      text = text.trim();
      if (!text || busy) return;
      if (sugg) { sugg.remove(); sugg = null; }
      add('me', '<p>' + esc(text) + '</p>');
      history.push({ role: 'user', text: text });
      input.value = '';
      busy = true; form.classList.add('busy');
      var wait = add('bot wait', '<p><span class="dots"><i></i><i></i><i></i></span> ' + esc(t('chat-pise')) + '</p>');
      var done = function (html, ok) { wait.remove(); add(ok ? 'bot' : 'bot err', html); busy = false; form.classList.remove('busy'); input.focus(); };
      if (location.protocol === 'file:') { done('<p>' + esc(t('chat-server')) + '</p>'); return; }
      fetch('chat.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ zpravy: history.slice(-12), relace: relace }) })
        .then(function (r) {
          var ct = r.headers.get('content-type') || '';
          if (ct.indexOf('json') === -1) throw { kod: 'server' };
          return r.json().then(function (d) { if (!r.ok) throw { kod: d && d.chyba }; return d; });
        })
        .then(function (d) {
          history.push({ role: 'assistant', text: d.odpoved });
          done(format(d.odpoved), true);
        })
        .catch(function (e) {
          history.pop();
          var k = e && e.kod;
          done('<p>' + esc(k === 'limit' || k === 'denni-limit' ? t('chat-limit') : (k === 'server' || k === 'nenastaveno' || k === 'vypnuto') ? t('chat-server') : t('chat-chyba')) + '</p>');
        });
    };
    form.addEventListener('submit', function (e) { e.preventDefault(); send(input.value); });
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(input.value); } });
    if (sugg) sugg.querySelectorAll('button').forEach(function (b) { b.addEventListener('click', function () { send(b.textContent); }); });

    // Vzkaz redakci přímo z chatu (posílá se do vzkaz.php, čte ho člověk)
    var vzBtn = document.getElementById('chatVzBtn'), vz = document.getElementById('chatVz'), uvod = document.getElementById('chatVzUvod');
    if (vzBtn && vz) {
      var vzMsg = null;
      var rezim = function (on) {
        vz.hidden = !on; form.hidden = on; panel.classList.toggle('vz-on', on); vzBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
        if (on) { if (sugg) { sugg.remove(); sugg = null; } if (uvod) add('bot vz', uvod.innerHTML); setTimeout(function () { vz.zprava.focus(); }, 50); }
        else input.focus();
      };
      vzBtn.addEventListener('click', function () { rezim(vz.hidden); });
      vz.querySelector('.chat-vz-zpet').addEventListener('click', function () { rezim(false); });
      vz.addEventListener('submit', function (e) {
        e.preventDefault();
        var txt = vz.zprava.value.trim(), email = vz.email.value.trim(), b = vz.querySelector('button[type=submit]');
        var chyba = function (k) { if (vzMsg) vzMsg.remove(); vzMsg = add('bot err', '<p>' + esc(t(k)) + '</p>'); };
        if (txt.length < 5) { chyba('vzkaz-kratky'); vz.zprava.focus(); return; }
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) { chyba('odber-email'); vz.email.focus(); return; }
        if (location.protocol === 'file:') { chyba('vzkaz-chyba'); return; }
        b.disabled = true;
        fetch('vzkaz.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ zprava: txt, email: email, web: vz.web.value, stranka: 'chat' + (location.hash ? '-' + location.hash.slice(1) : '') }) })
          .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
          .then(function (x) {
            if (x.ok && x.d.ok) { if (vzMsg) vzMsg.remove(); vzMsg = null; add('me', '<p>' + esc(txt) + '</p>'); add('bot', '<p>' + esc(t('vzkaz-chat-ok')) + '</p>'); vz.reset(); rezim(false); }
            else chyba(x.d && x.d.chyba === 'limit' ? 'vzkaz-limit' : x.d && x.d.chyba === 'email' ? 'odber-email' : 'vzkaz-chyba');
          })
          .catch(function () { chyba('vzkaz-chyba'); })
          .then(function () { b.disabled = false; });
      });
    }
  })();

  /* ---------- Slovníček: filtrování ---------- */
  (function () {
    var q = document.getElementById('glq'), dl = document.getElementById('glossary'), empty = document.getElementById('glEmpty');
    if (!q || !dl) return;
    var norm = function (x) { return (x || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
    var items = Array.prototype.slice.call(dl.querySelectorAll('.gl-item'));
    q.addEventListener('input', function () {
      var v = norm(q.value.trim()), n = 0;
      items.forEach(function (it) {
        var dt = norm(it.querySelector('dt').textContent), dd = norm(it.querySelector('dd').textContent);
        var ok = !v || dt.indexOf(v) > -1 || dd.indexOf(v) > -1;
        it.hidden = !ok; if (ok) n++;
      });
      empty.hidden = n > 0;
    });
  })();

  /* ---------- Nahrávka telefonátu s křivkou hlasu ---------- */
  (function () {
    var card = document.getElementById('callAudio');
    if (!card || !window.fetch) return;
    var au = document.getElementById('apAudio'), btn = document.getElementById('apPlay'), lbl = document.getElementById('apLabel'),
        cv = document.getElementById('apWave'), tm = document.getElementById('apTime');
    var lines = Array.prototype.slice.call(document.querySelectorAll('.call [data-seg]'));
    var data = null;
    var css = function (n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); };
    var fmt = function (x) { x = Math.max(0, Math.floor(x)); return Math.floor(x / 60) + ':' + ('0' + x % 60).slice(-2); };
    var segAt = function (t) { for (var i = 0; i < data.useky.length; i++) if (t >= data.useky[i].od && t < data.useky[i].do) return i; return -1; };
    var draw = function () {
      if (!data) return;
      var dpr = Math.min(window.devicePixelRatio || 1, 2), w = cv.clientWidth, h = cv.clientHeight;
      if (cv.width !== Math.round(w * dpr)) { cv.width = Math.round(w * dpr); cv.height = Math.round(h * dpr); }
      var c = cv.getContext('2d'); c.setTransform(dpr, 0, 0, dpr, 0, 0); c.clearRect(0, 0, w, h);
      var k = data.krivka, n = k.length, bw = w / n, pos = au.currentTime / data.delka;
      var col = { volajici: css('--c8') || '#E04148', marie: css('--c3') || '#179E73', ring: css('--muted'), busy: css('--muted') };
      for (var i = 0; i < n; i++) {
        var t = (i + .5) / n * data.delka, si = segAt(t), who = si > -1 ? data.useky[si].kdo : 'ring';
        var v = Math.max(.04, k[i]) * (h / 2 - 2), x = i * bw;
        c.globalAlpha = (i / n) <= pos ? 1 : .32;
        c.fillStyle = col[who];
        c.fillRect(x + bw * .15, h / 2 - v, Math.max(1, bw * .7), v * 2);
      }
      c.globalAlpha = 1; c.fillStyle = css('--ink'); c.fillRect(pos * w - 1, 0, 2, h);
      tm.textContent = fmt(au.currentTime) + ' / ' + fmt(data.delka);
      var si2 = segAt(au.currentTime);
      lines.forEach(function (l) { l.classList.toggle('speaking', !au.paused && si2 > -1 && +l.dataset.seg === si2); });
    };
    var raf = null;
    var loop = function () { draw(); raf = au.paused ? null : requestAnimationFrame(loop); };
    var setBtn = function () { var on = !au.paused; card.classList.toggle('playing', on); lbl.textContent = on ? btn.dataset.pause : btn.dataset.play; btn.setAttribute('aria-label', lbl.textContent); };
    fetch('zvuk/telefonat.json').then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (d) {
      data = d; card.hidden = false; requestAnimationFrame(draw);
      btn.addEventListener('click', function () { if (au.paused) au.play(); else au.pause(); });
      au.addEventListener('play', function () { setBtn(); if (!raf) loop(); ping('telefonat-prehran'); var dt = window.dedaTelefon; if (dt && dt.getAttribute('data-hlas') !== 'bublina-006' && window.dedaNastav) window.dedaNastav(dt, t('deda-telefon-hovor'), 'bublina-006', false); });
      au.addEventListener('pause', function () { setBtn(); draw(); });
      au.addEventListener('ended', function () { setBtn(); draw(); if (window.dedaNastav && window.dedaTelefon) window.dedaNastav(window.dedaTelefon, '<b>' + t('hlaska-nachytat') + '</b> ' + t('hlaska-zaveste'), 'nenechte-se-nachytat,zaveste-a-zavolejte', true); });
      au.addEventListener('seeked', draw);
      cv.addEventListener('click', function (e) { var r = cv.getBoundingClientRect(); au.currentTime = (e.clientX - r.left) / r.width * data.delka; if (au.paused) au.play(); });
      lines.forEach(function (l) {
        l.tabIndex = 0; l.setAttribute('role', 'button');
        var go = function () { var sg = data.useky[+l.dataset.seg]; if (sg) { au.currentTime = sg.od; au.play(); } };
        l.addEventListener('click', go);
        l.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
      });
      window.addEventListener('resize', draw);
    }).catch(function () {});
  })();

  /* ---------- Děda Láďa občas mrkne (jen u obrázků, které mají verzi se zavřenýma očima) ---------- */
  (function () {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var MRK = ['dezinformace', 'hoaxy', 'mava', 'penize2', 'rozcileny', 'sedi-varuje', 'telefon', 'ukazuje-vpravo', 'vydeseny', 'stoji'];
    var nacteno = {};
    var mrkni = function () {
      var imgs = document.querySelectorAll('img[src*="obrazky/dedecek/"]');
      imgs.forEach(function (im) {
        if (!im.offsetParent || im.dataset.mrka) return;
        var m = /obrazky\/dedecek\/([a-z0-9-]+)\.png/.exec(im.getAttribute('src') || '');
        if (!m || MRK.indexOf(m[1]) < 0) return;
        var orig = im.getAttribute('src'), zav = 'obrazky/dedecek/' + m[1] + '-mrk.png';
        if (!nacteno[zav]) { var p = new Image(); p.src = zav; nacteno[zav] = p; return; }
        if (!nacteno[zav].complete) return;
        im.dataset.mrka = '1'; im.setAttribute('src', zav);
        setTimeout(function () { if (im.getAttribute('src') === zav) im.setAttribute('src', orig); delete im.dataset.mrka; }, 150);
      });
      setTimeout(mrkni, 3500 + Math.random() * 4000);
    };
    setTimeout(mrkni, 2500);
  })();

  /* ---------- Simulace podvodných telefonátů (vishing): záložky a přehrávače s křivkou ---------- */
  (function () {
    var sec = document.getElementById('vishing'); if (!sec || !window.fetch) return;
    var css = function (n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); };
    var fmt = function (x) { x = Math.max(0, Math.floor(x)); return Math.floor(x / 60) + ':' + ('0' + x % 60).slice(-2); };
    var hraci = [];
    var tabs = sec.querySelectorAll('.vish-tab'), panels = sec.querySelectorAll('.vish-panel');
    tabs.forEach(function (tb) {
      tb.addEventListener('click', function () {
        hraci.forEach(function (h) { h.au.pause(); });
        tabs.forEach(function (o) { o.setAttribute('aria-selected', o === tb ? 'true' : 'false'); });
        panels.forEach(function (p) { p.hidden = p.dataset.vish !== tb.dataset.vish; if (!p.hidden) { var h = hraci.filter(function (x) { return x.panel === p; })[0]; if (h) requestAnimationFrame(h.draw); } });
      });
    });
    panels.forEach(function (panel) {
      var card = panel.querySelector('.vish-audio'), au = card.querySelector('audio'), btn = card.querySelector('.ap-play'), lbl = card.querySelector('.ap-label'),
          cv = card.querySelector('.ap-wave'), tm = card.querySelector('.ap-time');
      var lines = Array.prototype.slice.call(panel.querySelectorAll('.call [data-seg]')), data = null, raf = null;
      var segAt = function (tt) { for (var i = 0; i < data.useky.length; i++) if (tt >= data.useky[i].od && tt < data.useky[i].do) return i; return -1; };
      var draw = function () {
        if (!data || panel.hidden) return;
        var dpr = Math.min(window.devicePixelRatio || 1, 2), w = cv.clientWidth, h = cv.clientHeight; if (!w) return;
        if (cv.width !== Math.round(w * dpr)) { cv.width = Math.round(w * dpr); cv.height = Math.round(h * dpr); }
        var c = cv.getContext('2d'); c.setTransform(dpr, 0, 0, dpr, 0, 0); c.clearRect(0, 0, w, h);
        var k = data.krivka, n = k.length, bw = w / n, pos = au.currentTime / data.delka;
        var col = { volajici: css('--c8') || '#E04148', marie: css('--c3') || '#179E73', ring: css('--muted'), busy: css('--muted') };
        for (var i = 0; i < n; i++) {
          var si = segAt((i + .5) / n * data.delka), who = si > -1 ? data.useky[si].kdo : 'ring', v = Math.max(.04, k[i]) * (h / 2 - 2);
          c.globalAlpha = (i / n) <= pos ? 1 : .32; c.fillStyle = col[who]; c.fillRect(i * bw + bw * .15, h / 2 - v, Math.max(1, bw * .7), v * 2);
        }
        c.globalAlpha = 1; c.fillStyle = css('--ink'); c.fillRect(pos * w - 1, 0, 2, h);
        tm.textContent = fmt(au.currentTime) + ' / ' + fmt(data.delka);
        var s2 = segAt(au.currentTime);
        lines.forEach(function (l) { l.classList.toggle('speaking', !au.paused && s2 > -1 && +l.dataset.seg === s2); });
      };
      var loop = function () { draw(); raf = au.paused ? null : requestAnimationFrame(loop); };
      var setBtn = function () { var on = !au.paused; card.classList.toggle('playing', on); lbl.textContent = on ? btn.dataset.pause : btn.dataset.play; btn.setAttribute('aria-label', lbl.textContent); };
      hraci.push({ panel: panel, au: au, draw: draw });
      fetch(card.dataset.json).then(function (r) { if (!r.ok) throw 0; return r.json(); }).then(function (d) {
        data = d; requestAnimationFrame(draw);
        btn.addEventListener('click', function () { if (au.paused) { hraci.forEach(function (h) { if (h.au !== au) h.au.pause(); }); var a0 = document.getElementById('apAudio'); if (a0) a0.pause(); au.play(); } else au.pause(); });
        au.addEventListener('play', function () { setBtn(); if (!raf) loop(); ping('vishing-' + panel.dataset.vish); });
        au.addEventListener('pause', function () { setBtn(); draw(); });
        au.addEventListener('ended', function () { setBtn(); draw(); if (window.dedaNastav && window.dedaTelefon) window.dedaNastav(window.dedaTelefon, '<b>' + t('hlaska-nachytat') + '</b> ' + t('hlaska-zaveste'), 'nenechte-se-nachytat,zaveste-a-zavolejte', true); });
        au.addEventListener('seeked', draw);
        cv.addEventListener('click', function (e) { var r = cv.getBoundingClientRect(); au.currentTime = (e.clientX - r.left) / r.width * data.delka; if (au.paused) btn.click(); });
        lines.forEach(function (l) {
          l.tabIndex = 0; l.setAttribute('role', 'button');
          var go = function () { var sg = data.useky[+l.dataset.seg]; if (sg) { au.currentTime = sg.od; if (au.paused) btn.click(); } };
          l.addEventListener('click', go);
          l.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
        });
        window.addEventListener('resize', draw);
      }).catch(function () { card.hidden = true; });
    });
    // když se původní telefonát pustí, ostatní hovory se zastaví
    var a0 = document.getElementById('apAudio'); if (a0) a0.addEventListener('play', function () { hraci.forEach(function (h) { h.au.pause(); }); });
  })();

  /* ---------- Ukázky: záložky a nápověda ---------- */
  /* Děda v ukázkách je připevněný vlevo dole a komentuje vybranou ukázku */
  var ZALOZKA_HLAS = { sms: 'neklikejte-v-sms', mail: 'email-z-banky', bazar: 'bazar-kuryr', post: 'previtu-je-plny-internet', zas: 'zasilka', mami: 'ahoj-mami', invest: 'moc-vyhodne', web: 'falesny-web' };
  /* Připevněný děda (Ukázky, Telefonát): změní bublinu a případně promluví */
  var dedaNastav = function (el, html, hlas, mluv) {
    if (!el) return;
    var p = el.querySelector('.guide-bubble');
    p.innerHTML = '<span class="sr">' + t('deda-radi') + '</span>' + html;
    el.classList.remove('zavreno'); el.classList.remove('nove'); void el.offsetWidth; el.classList.add('nove');
    if (hlas) { el.setAttribute('data-hlas', hlas); var r = el.querySelector('.deda-repro'); if (r) r.classList.remove('hrano'); if (mluv && window.dedaHlas) window.dedaHlas(hlas, el.querySelector('.ava-wrap') || el); }
  };
  var dedaPripevni = function (el) {
    if (!el) return;
    document.body.appendChild(el);
    var zb = document.createElement('button'); zb.type = 'button'; zb.className = 'guide-x'; zb.setAttribute('aria-label', t('deda-skryt')); zb.textContent = '×';
    zb.addEventListener('click', function (e) { e.stopPropagation(); el.classList.add('zavreno'); });
    el.appendChild(zb);
    el.addEventListener('click', function (e) { if (el.classList.contains('zavreno') && !e.target.closest('.deda-repro')) el.classList.remove('zavreno'); });
  };
  var dedaU = document.getElementById('dedaUkazky');
  var dedaFix = function (html, hlas, mluv) { dedaNastav(dedaU, html, hlas, mluv); };
  dedaPripevni(dedaU);
  document.querySelectorAll('.guide-fix[data-pohled]').forEach(dedaPripevni);
  window.dedaTelefon = document.getElementById('dedaTelefon');
  dedaPripevni(window.dedaTelefon);
  window.dedaNastav = dedaNastav;
  // Děda v kritickém čtení: při přechodu na jinou stránku změní bublinu a řekne ji
  window.dedaKrit = document.getElementById('dedaKrit');
  dedaPripevni(window.dedaKrit);
  var dkPuvodni = window.dedaKrit ? window.dedaKrit.querySelector('.guide-bubble').innerHTML.replace(/<span class="sr">.*?<\/span>/, '') : '';
  var DK = { dezinformace: ['krit-emoce', 'krit-emoce', 'dezinformace'], hoaxy: ['krit-hoaxy', 'krit-hoaxy', 'hoaxy'], konspirace: ['krit-konspirace', 'krit-konspirace', 'nastvany-pocitac'], valka: ['krit-valka', 'krit-valka', 'rozcileny'], 'ze-siti': ['krit-ze-siti', 'krit-ze-siti', 'dezinformace'], historie: ['krit-historie', 'krit-historie', 'kniha'], politici: ['krit-politici', 'krit-politici', 'dezinformace'] };
  var dkSlysel = {};
  window.dedaKritView = function (id) {
    var d = DK[id], el = window.dedaKrit;
    if (!d || !el) return false;
    var mluv = interakce && !dkSlysel[id];
    dkSlysel[id] = true;
    dedaNastav(el, d[0] ? t('deda-' + d[0]) : dkPuvodni, d[1], false);
    var im = el.querySelector('.guide-img'); if (im && d[2]) { im.src = 'obrazky/dedecek/' + d[2] + '.png'; im.removeAttribute('width'); im.removeAttribute('height'); }
    if (mluv && window.dedaHlasJednou) setTimeout(function () { window.dedaHlasJednou(d[1], el.querySelector('.ava-wrap') || el, 'krit-' + id); }, 900);
    return true;
  };
  if (window.dedaKritView) window.dedaKritView(document.body.getAttribute('data-view') || '');
  var tabs = document.querySelectorAll('.tab');
  tabs.forEach(function (tb) {
    tb.addEventListener('click', function () {
      tabs.forEach(function (o) {
        var on = o === tb;
        o.setAttribute('aria-selected', on ? 'true' : 'false');
        document.getElementById(o.getAttribute('aria-controls')).hidden = !on;
      });
      var tab = (tb.id || '').replace('tab-', '');
      if (ZALOZKA_HLAS[tab]) dedaFix(t('zalozka-' + tab), ZALOZKA_HLAS[tab], true);
    });
  });
  document.querySelectorAll('[data-toggle]').forEach(function (btn) {
    var ex0 = document.getElementById(btn.dataset.toggle);
    if (ex0) { var on0 = ex0.classList.contains('show-flags'); btn.textContent = on0 ? t('napoveda-skryt') : t('napoveda-ukazat'); btn.setAttribute('aria-pressed', on0 ? 'true' : 'false'); }
    btn.addEventListener('click', function () {
      var on = document.getElementById(btn.dataset.toggle).classList.toggle('show-flags');
      btn.textContent = on ? t('napoveda-skryt') : t('napoveda-ukazat');
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      if (on) ping('napoveda');
      var ex = document.getElementById(btn.dataset.toggle), host = btn.closest('.explain') || ex;
      var old = host.querySelector('.deda-say'); if (old) old.remove();
      ex.querySelectorAll('.hl-band').forEach(function (b) { b.remove(); });
      ex.querySelectorAll('.flags li.on, mark.hot.on').forEach(function (l) { l.classList.remove('on'); });
      if (on && dedaU && ex.closest('#ukazky')) { dedaFix(t('deda-napoveda'), 'bublina-napoveda', false); }
      else if (on) {
        var w = document.createElement('div'); w.innerHTML = deda('ukazuje-vpravo', t('deda-napoveda'), 'hint', 'bublina-napoveda');
        var bub = w.firstChild; host.insertBefore(bub, host.querySelector('.verdikt') || host.querySelector('.flags') || host.firstChild);
        var HL = { 'ex-mami': 'ahoj-mami', 'ex-video': 'deepfake', 'ex-zas': 'zasilka', 'ex-web': 'moc-vyhodne', 'ex-bazar': 'bazar-kuryr', 'ex-mail': 'email-z-banky', 'ex-sms': 'neklikejte-v-sms', 'ex-post': 'previtu-je-plny-internet', 'ex-invest': 'moc-vyhodne' };
        window.dedaRepro(bub, 'bublina-napoveda');
        if (window.dedaHlasJednou) window.dedaHlasJednou(HL[btn.dataset.toggle] || 'typicky-podvod', bub, btn.dataset.toggle);
      }
    });
  });

  /* Klepnutí na číslo varovného znaku: děda ho vysvětlí */
  document.addEventListener('click', function (e) {
    var f = e.target.closest && e.target.closest('.show-flags mark.flag, .show-flags .flags li');
    if (!f) return;
    var ex = f.closest('.example') || f.closest('.view');
    var n = f.dataset.n || (f.querySelector('.n') && f.querySelector('.n').textContent);
    if (!n || !ex) return;
    var li = Array.prototype.slice.call(ex.querySelectorAll('.flags li')).filter(function (l) { return l.querySelector('.n').textContent.trim() === String(n).trim(); })[0];
    var vUkazkach = dedaU && ex.closest('#ukazky');
    var say = vUkazkach ? dedaU.querySelector('.guide-bubble') : ex.querySelector('.deda-say.hint p');
    if (!li || !say) return;
    ex.querySelectorAll('.flags li.on, mark.hot.on').forEach(function (l) { l.classList.remove('on'); });
    li.classList.add('on');
    var hp = ex.querySelector('mark.hot[data-n="' + n + '"]'); if (hp) hp.classList.add('on');
    var box2 = ex.querySelector('.shot2-in');
    if (box2 && hp) {
      var band = box2.querySelector('.hl-band');
      if (!band) { band = document.createElement('span'); band.className = 'hl-band'; band.setAttribute('aria-hidden', 'true'); box2.appendChild(band); }
      var r1 = hp.getBoundingClientRect(), r2 = box2.getBoundingClientRect();
      band.style.top = ((r1.top + r1.height / 2 - r2.top) / r2.height * 100) + '%';
      try { box2.closest('.shot2').dispatchEvent(new CustomEvent('ebs-znak', { detail: { y: r1.top + r1.height / 2 } })); } catch (e2) {}
    }
    if (vUkazkach) dedaFix('<b>' + t('deda-znak', { n: n }) + '</b> ' + li.querySelector('span').innerHTML, null, false);
    else {
      say.innerHTML = '<b>' + t('deda-znak', { n: n }) + '</b> ' + li.querySelector('span').innerHTML;
      if (f.tagName === 'MARK') say.closest('.deda-say').scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
    }
  });

  /* ---------- Skutečná podvodná videa ---------- */
  var moreVids = document.getElementById('moreVids');
  if (moreVids) {
    moreVids.addEventListener('click', function () {
      var hidden = document.querySelectorAll('.vid[data-more][hidden]');
      var showAll = hidden.length > 0;
      document.querySelectorAll('.vid[data-more]').forEach(function (v) { v.hidden = !showAll; });
      moreVids.textContent = showAll ? t('videa-skryt') : t('videa-ukazat');
    });
  }
  /* Když se pustí jedno video, ostatní se zastaví */
  document.addEventListener('play', function (e) {
    if (e.target.tagName !== 'VIDEO') return;
    document.querySelectorAll('.vid video').forEach(function (v) { if (v !== e.target) v.pause(); });
  }, true);

  /* ---------- Děda Láďa reaguje ---------- */
  var deda = function (poza, text, cls, hlas) {
    return '<div class="deda-say ' + (cls || '') + '"' + (hlas ? ' data-hlas="' + hlas + '"' : '') + '><img alt="" src="obrazky/dedecek/' + poza + '.png" width="347" height="520"><p>' + text + '</p></div>';
  };
  var nahodne = function (k, n) { return t(k + '-' + (1 + Math.floor(Math.random() * n))); };

  /* ---------- Kvízy (o podvodech a „Pravda, nebo hoax?“) ---------- */
  function spustKviz(box, Q, c) {
    if (!box || !Q.length) return;
    var i = 0, results = [];
    var pick = function (arr) { return arr[Math.floor(Math.random() * arr.length)]; };
    function dots() {
      return '<div class="qdots" aria-hidden="true">' + Q.map(function (_, k) {
        var cl = results[k] === true ? 'right' : results[k] === false ? 'wrong' : '';
        if (k === i && results[k] === undefined) cl += ' now';
        return '<i class="' + cl + '"></i>';
      }).join('') + '</div>';
    }
    function render() {
      if (i >= Q.length) {
        var ok = results.filter(Boolean).length;
        var u = ok === Q.length ? 'vse' : ok >= Q.length - 2 ? 'dobre' : 'slabsi';
        box.innerHTML = '<div class="qprog"><span>' + t('kviz-hotovo') + '</span>' + dots() + '</div>' +
          deda(u === 'vse' ? 'mava' : u === 'dobre' ? 'pratelsky' : 'kniha', t(c.p + 'deda-konec-' + u), 'big', c.hp + 'konec-' + u) +
          '<div class="qdone"><span class="score">' + t('kviz-skore', { spravne: ok, celkem: Q.length }) + '</span><p>' + t(c.p + 'kviz-vysledek-' + u) + '</p>' +
          '<button class="btn primary" type="button">' + t('kviz-znovu') + '</button></div>';
        if (c.hlasDobre && ok >= Q.length - 2 && window.dedaHlas) window.dedaHlas(c.hlasDobre, box.querySelector('.deda-say'));
        ping(c.ping + '-hotovo');
        box.querySelector('.qdone button').onclick = function () { i = 0; results = []; render(); };
        return;
      }
      var q = Q[i];
      box.innerHTML = '<div class="qprog"><span>' + t('kviz-otazka', { cislo: i + 1, celkem: Q.length }) + '</span>' + dots() + '</div>' +
        '<div class="qcard"><span class="src">' + q.src + '</span>' + (q.img ? '<img class="qimg" src="' + q.img + '" alt="" loading="lazy">' : '') + '<p class="msg">' + q.msg + '</p></div>' +
        '<div class="qbtns"><button type="button" class="bad">' + t(c.p + 'kviz-podezrele') + '</button><button type="button" class="good">' + t(c.p + 'kviz-v-poradku') + '</button></div>' +
        '<div class="qout">' + (i === 0 ? deda('pocitac2', t(c.p + 'deda-start'), '', c.hp + 'start') : '') + '</div>';
      box.querySelector('.qbtns .bad').onclick = function () { answer(true, this); };
      box.querySelector('.qbtns .good').onclick = function () { answer(false, this); };
    }
    function answer(saidBad, el) {
      var q = Q[i], right = saidBad === q.bad;
      results[i] = right;
      box.querySelectorAll('.qbtns button').forEach(function (b) { b.disabled = true; });
      el.classList.add('picked');
      box.querySelector('.qdots').outerHTML = dots();
      var k = right ? pick(c.spravne) : pick(c.spatne);
      box.querySelector('.qout').innerHTML =
        deda(right ? 'mava' : 'vydeseny', t('deda-' + k), right ? 'ok' : 'oops', 'kviz-' + k) +
        '<div class="qfeed ' + (right ? 'right' : 'wrong') + '"><b>' +
        (right ? t('kviz-spravne') : t('kviz-spatne')) + ' ' + (q.bad ? t(c.p + 'kviz-situace-podezrela') : t(c.p + 'kviz-situace-v-poradku')) +
        '</b><span>' + q.why + '</span></div>' +
        '<div class="qnav"><button class="btn primary" type="button">' +
        (i === Q.length - 1 ? t('kviz-zobrazit-vysledek') : t('kviz-dalsi')) + '</button></div>';
      var nx = box.querySelector('.qnav button');
      nx.onclick = function () { i++; render(); box.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' }); };
      nx.focus({ preventScroll: true });
    }
    render();
  }
  var T = window.TEXTY || {};
  spustKviz(document.getElementById('quiz'), (T.kviz || []).map(function (q) {
    return { src: q.situace, msg: q.zprava, bad: !!q['je-podvod'], why: q.vysvetleni };
  }), { p: '', hp: 'kviz-', ping: 'kviz', hlasDobre: 'nas-nenachytate', spravne: ['spravne-1', 'spravne-2', 'spravne-3'], spatne: ['spatne-1', 'spatne-2', 'spatne-3'] });
  spustKviz(document.getElementById('quizHoax'), (T.kvizHoaxy || []).map(function (q) {
    return { src: q.situace, msg: q.zprava, img: q.obrazek ? 'obrazky/kviz-hoaxy/' + q.obrazek : '', bad: !!q['je-podvod'], why: q.vysvetleni };
  }), { p: 'hoax-', hp: 'kviz-hoax-', ping: 'kviz-hoaxy', hlasDobre: '', spravne: ['spravne-1', 'spravne-3'], spatne: ['spatne-1', 'spatne-2'] });

  /* ---------- Počítadlo návštěv (funguje na serveru s PHP) ---------- */
  (function () {
    var box = document.getElementById('visits');
    if (!box || !window.fetch || location.protocol === 'file:') return;
    fetch('pocitadlo.php', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
      .then(function (d) {
        var n = parseInt(d && d.pocet, 10);
        if (!n || n < 1) return;
        var txt = n === 1 ? t('pocitadlo-1') : (n >= 2 && n <= 4) ? t('pocitadlo-2-4') : t('pocitadlo-5');
        document.getElementById('visitNum').textContent = n.toLocaleString('cs-CZ');
        document.getElementById('visitText').textContent = txt;
        box.hidden = false;
      })
      .catch(function () { /* bez serveru se počítadlo nezobrazí */ });
  })();

  /* ---------- Jemné částice v pozadí ---------- */
  var cv = document.getElementById('particles');
  if (!cv || !cv.getContext) return;
  var ctx = cv.getContext('2d');
  var W = 0, H = 0, dpr = 1, parts = [], raf = null;
  function resize() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    W = window.innerWidth; H = window.innerHeight;
    cv.width = W * dpr; cv.height = H * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    var n = Math.max(18, Math.min(55, Math.round(W * H / 26000)));
    parts = [];
    for (var k = 0; k < n; k++) {
      parts.push({
        x: Math.random() * W, y: Math.random() * H,
        r: 1.5 + Math.random() * 4,
        vx: (Math.random() - .5) * .25, vy: (Math.random() - .5) * .25,
        c: (function (r) { return r < .35 ? 'b' : r < .6 ? 'l' : r < .8 ? 'd' : 'o'; })(Math.random()), a: .18 + Math.random() * .3
      });
    }
  }
  function colour(p, alpha) {
    var dark = isDark();
    if (p.c === 'b') return dark ? 'rgba(120,170,240,' + alpha + ')' : 'rgba(47,116,208,' + alpha + ')';
    if (p.c === 'l') return dark ? 'rgba(150,200,250,' + alpha + ')' : 'rgba(91,149,222,' + alpha + ')';
    if (p.c === 'd') return dark ? 'rgba(90,130,210,' + alpha + ')' : 'rgba(23,74,140,' + alpha + ')';
    return dark ? 'rgba(255,170,100,' + alpha + ')' : 'rgba(240,124,30,' + alpha + ')';
  }
  function draw() {
    ctx.clearRect(0, 0, W, H);
    for (var a = 0; a < parts.length; a++) {
      for (var b = a + 1; b < parts.length; b++) {
        var dx = parts[a].x - parts[b].x, dy = parts[a].y - parts[b].y, d = dx * dx + dy * dy;
        if (d < 16000) {
          ctx.strokeStyle = colour(parts[a], (1 - d / 16000) * .12);
          ctx.lineWidth = 1;
          ctx.beginPath(); ctx.moveTo(parts[a].x, parts[a].y); ctx.lineTo(parts[b].x, parts[b].y); ctx.stroke();
        }
      }
    }
    parts.forEach(function (p) {
      ctx.fillStyle = colour(p, p.a);
      ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.fill();
    });
  }
  function step() {
    parts.forEach(function (p) {
      p.x += p.vx; p.y += p.vy;
      if (p.x < -10) p.x = W + 10; if (p.x > W + 10) p.x = -10;
      if (p.y < -10) p.y = H + 10; if (p.y > H + 10) p.y = -10;
    });
    draw();
    raf = requestAnimationFrame(step);
  }
  resize();
  if (reduce) { draw(); } else { raf = requestAnimationFrame(step); }
  window.addEventListener('resize', function () { resize(); if (reduce) draw(); });
  document.addEventListener('visibilitychange', function () {
    if (reduce) return;
    if (document.hidden) { cancelAnimationFrame(raf); raf = null; }
    else if (!raf) { raf = requestAnimationFrame(step); }
  });
  themeBtn.addEventListener('click', function () { if (reduce) draw(); });
})();
