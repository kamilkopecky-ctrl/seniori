/* E-Bezpečí pro seniory */
(function () {
  'use strict';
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

  /* ---------- Přepínání témat ---------- */
  var views = Array.prototype.slice.call(document.querySelectorAll('.view'));
  var ids = views.map(function (v) { return v.id; });
  function show(hash, focus) {
    var id = (hash || '').replace('#', '');
    var target = null;
    if (id === 'temata') { id = 'uvod'; target = document.getElementById('temata'); }
    if (ids.indexOf(id) === -1) id = 'uvod';
    views.forEach(function (v) { v.classList.toggle('active', v.id === id); });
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

  /* ---------- Ukázky: záložky a nápověda ---------- */
  var tabs = document.querySelectorAll('.tab');
  tabs.forEach(function (t) {
    t.addEventListener('click', function () {
      tabs.forEach(function (o) {
        var on = o === t;
        o.setAttribute('aria-selected', on ? 'true' : 'false');
        document.getElementById(o.getAttribute('aria-controls')).hidden = !on;
      });
    });
  });
  document.querySelectorAll('[data-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var on = document.getElementById(btn.dataset.toggle).classList.toggle('show-flags');
      btn.textContent = on ? t('napoveda-skryt') : t('napoveda-ukazat');
    });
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

  /* ---------- Kvíz ---------- */
  var Q = ((window.TEXTY && window.TEXTY.kviz) || []).map(function (q) {
    return { src: q.situace, msg: q.zprava, bad: !!q['je-podvod'], why: q.vysvetleni };
  });
  var box = document.getElementById('quiz');
  var i = 0, results = [];
  function dots() {
    return '<div class="qdots" aria-hidden="true">' + Q.map(function (_, k) {
      var c = results[k] === true ? 'right' : results[k] === false ? 'wrong' : '';
      if (k === i && results[k] === undefined) c += ' now';
      return '<i class="' + c + '"></i>';
    }).join('') + '</div>';
  }
  function render() {
    if (i >= Q.length) {
      var ok = results.filter(Boolean).length;
      var msg = ok === Q.length ? t('kviz-vysledek-vse')
        : ok >= Q.length - 2 ? t('kviz-vysledek-dobre')
        : t('kviz-vysledek-slabsi');
      box.innerHTML = '<div class="qprog"><span>' + t('kviz-hotovo') + '</span>' + dots() + '</div>' +
        '<div class="qdone"><span class="score">' + t('kviz-skore', { spravne: ok, celkem: Q.length }) + '</span><p>' + msg + '</p>' +
        '<button class="btn primary" type="button" id="qagain">' + t('kviz-znovu') + '</button></div>';
      document.getElementById('qagain').onclick = function () { i = 0; results = []; render(); };
      return;
    }
    var q = Q[i];
    box.innerHTML = '<div class="qprog"><span>' + t('kviz-otazka', { cislo: i + 1, celkem: Q.length }) + '</span>' + dots() + '</div>' +
      '<div class="qcard"><span class="src">' + q.src + '</span><p class="msg">' + q.msg + '</p></div>' +
      '<div class="qbtns"><button type="button" class="bad" id="qbad">' + t('kviz-podezrele') + '</button><button type="button" class="good" id="qgood">' + t('kviz-v-poradku') + '</button></div>' +
      '<div id="qout"></div>';
    document.getElementById('qbad').onclick = function () { answer(true, this); };
    document.getElementById('qgood').onclick = function () { answer(false, this); };
  }
  function answer(saidBad, el) {
    var q = Q[i], right = saidBad === q.bad;
    results[i] = right;
    box.querySelectorAll('.qbtns button').forEach(function (b) { b.disabled = true; });
    el.classList.add('picked');
    box.querySelector('.qdots').outerHTML = dots();
    document.getElementById('qout').innerHTML =
      '<div class="qfeed ' + (right ? 'right' : 'wrong') + '"><b>' +
      (right ? t('kviz-spravne') : t('kviz-spatne')) + ' ' + (q.bad ? t('kviz-situace-podezrela') : t('kviz-situace-v-poradku')) +
      '</b><span>' + q.why + '</span></div>' +
      '<div class="qnav"><button class="btn primary" type="button" id="qnext">' +
      (i === Q.length - 1 ? t('kviz-zobrazit-vysledek') : t('kviz-dalsi')) + '</button></div>';
    var nx = document.getElementById('qnext');
    nx.onclick = function () { i++; render(); box.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' }); };
    nx.focus({ preventScroll: true });
  }
  if (box && Q.length) render();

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
