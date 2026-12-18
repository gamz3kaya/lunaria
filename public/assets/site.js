/* Lunaria — shared behaviour for every page:
   smooth scroll, cursor, menu, search, page transitions, lightbox, scroll reveals.
   Page scripts (v2.js, city.js …) use it through window.WA. */
(function () {
  'use strict';

  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = window.matchMedia('(hover:hover) and (pointer:fine)').matches;
  var hasGsap = !!(window.gsap && window.ScrollTrigger);
  var A = window.ATLAS || { cities: [], countries: {}, notes: [], photos: [] };
  var MEDIA = 'media/';
  var src = function (id, w) { return id ? MEDIA + id + '-' + (w || 1280) + '.webp' : ''; };
  var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var store = {
    get: function (k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} },
    del: function (k) { try { sessionStorage.removeItem(k); } catch (e) {} }
  };
  if (!hasGsap || reduce) root.classList.add('static');

  var CITY = {}; A.cities.forEach(function (c) { CITY[c.id] = c; });
  var cName = function (k) { return (A.countries[k] && A.countries[k].name) || k; };
  var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function rangeLabel(dates, noYear) {
    if (!dates || !dates.length) return '';
    var a = dates[0].split('-'), b = dates[dates.length - 1].split('-'), s;
    if (dates.length === 1) s = +a[2] + ' ' + MONTHS[+a[1] - 1];
    else if (a[0] === b[0] && a[1] === b[1]) s = +a[2] + '–' + +b[2] + ' ' + MONTHS[+a[1] - 1];
    else s = +a[2] + ' ' + MONTHS[+a[1] - 1] + ' – ' + +b[2] + ' ' + MONTHS[+b[1] - 1];
    return noYear ? s : s + ' ' + b[0];
  }

  /* ---------- smooth scroll ---------- */
  var lenis = null;
  if (hasGsap) gsap.registerPlugin(ScrollTrigger);
  if (hasGsap && !reduce && window.Lenis) {
    lenis = new Lenis({ duration: 1.15, smoothWheel: true });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function (t) { lenis.raf(t * 1000); });
    gsap.ticker.lagSmoothing(0);
  }
  function lock(on) {
    if (lenis) { on ? lenis.stop() : lenis.start(); }
    document.body.style.overflow = on ? 'hidden' : '';
  }
  function goTo(target) {
    if (typeof target === 'string') target = (target === '#top' || target === '#') ? 0 : $(target);
    if (target === null || target === undefined) return;
    if (lenis) lenis.scrollTo(target, { duration: 1.6 });
    else if (target === 0) window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    else target.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth' });
  }

  /* ---------- cursor ---------- */
  var cursor = $('.cursor');
  if (cursor && hasGsap && fine && !reduce) {
    var cx = gsap.quickTo(cursor, 'x', { duration: .3, ease: 'power3' });
    var cy = gsap.quickTo(cursor, 'y', { duration: .3, ease: 'power3' });
    window.addEventListener('mousemove', function (e) { cx(e.clientX); cy(e.clientY); });
    var label = $('.cursor__label');
    document.addEventListener('mouseover', function (e) {
      var el = e.target.closest && e.target.closest('[data-cursor]');
      /* Small header buttons get a small ring (no label): the big labelled bubble would cover their text. */
      var inBar = !!(el && el.closest('.bar'));
      cursor.classList.toggle('is-mini', inBar);
      cursor.classList.toggle('is-drag', !!(el && el.getAttribute('data-cursor') === 'Drag'));
      if (el && !inBar) { label.textContent = el.getAttribute('data-cursor'); cursor.classList.add('is-on'); }
      else cursor.classList.remove('is-on');
    });
  }

  /* ---------- menu ---------- */
  var menu = $('#menu'), menuBtn = $('#menuBtn');
  function setMenu(open) {
    menu.classList.toggle('open', open);
    menuBtn.setAttribute('aria-expanded', open);
    $('.bar__menuText').textContent = open ? 'Close' : 'Menu';
    lock(open);
  }
  menuBtn.addEventListener('click', function () { setMenu(!menu.classList.contains('open')); });
  var menuImg = $('.menu__media img');
  $$('.menu a[data-img]').forEach(function (a) {
    a.addEventListener('mouseenter', function () { var s = a.getAttribute('data-img'); if (s) menuImg.src = s; });
  });

  /* ---------- page transitions ---------- */
  var curtain = $('.curtain');
  function samePage(u) {
    var p = function (x) { return x.replace(/\/index\.php$/, '/'); };
    return u.origin === location.origin && p(u.pathname) === p(location.pathname) && u.search === location.search;
  }
  function leave(href, labelText) {
    if (!hasGsap || reduce) { location.href = href; return; }
    store.set('wa-trans', '1');
    $('.curtain__label').textContent = labelText || '';
    gsap.fromTo(curtain, { clipPath: 'inset(100% 0 0 0)' }, { clipPath: 'inset(0% 0 0 0)', duration: .75, ease: 'power4.inOut',
      onComplete: function () { location.href = href; } });
    gsap.fromTo('.curtain__label', { y: 40, opacity: 0 }, { y: 0, opacity: 1, duration: .6, delay: .3, ease: 'power3.out' });
  }
  function arrive() {
    if (!root.classList.contains('is-arriving')) return;
    store.del('wa-trans');
    if (!hasGsap || reduce) { root.classList.remove('is-arriving'); return; }
    gsap.set(curtain, { clipPath: 'inset(0 0 0% 0)' });
    root.classList.remove('is-arriving');
    gsap.to(curtain, { clipPath: 'inset(0 0 100% 0)', duration: 1, ease: 'power4.inOut', delay: .1 });
  }
  window.addEventListener('pageshow', function (e) {  // back/forward cache: never leave the curtain closed
    if (e.persisted && hasGsap) gsap.set(curtain, { clipPath: 'inset(100% 0 0 0)' });
  });

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.target === '_blank' || a.hasAttribute('download') || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button) return;
    var href = a.getAttribute('href');
    if (href === '#') { e.preventDefault(); return; }
    var u = new URL(a.href, location.href);
    if (u.origin !== location.origin) return;
    if (samePage(u) && (u.hash || href.charAt(0) === '#')) {          // in-page anchor
      var t = u.hash ? $(u.hash) : null;
      if (u.hash && u.hash !== '#top' && !t) return;
      e.preventDefault();
      var wasOpen = menu.classList.contains('open');
      if (wasOpen) setMenu(false);
      if (!$('#search').hidden) closeSearch();
      setTimeout(function () { goTo(u.hash === '#top' ? 0 : t); }, wasOpen ? 500 : 0);
      return;
    }
    if (/\.php$|\/$/.test(u.pathname)) {                                  // another page of the site
      e.preventDefault();
      leave(a.href, a.getAttribute('data-label') || (a.textContent || '').replace(/[→↑←]/g, '').trim().slice(0, 40));
    }
  });

  /* ---------- search ---------- */
  var search = $('#search'), sInput = $('#searchInput'), sList = $('#searchList');
  var INDEX = [];
  var strip = function (h) { return String(h).replace(/<[^>]+>/g, '').replace(/&mdash;/g, '—').replace(/&amp;/g, '&'); };
  var order = []; A.cities.forEach(function (c) { if (order.indexOf(c.country) < 0) order.push(c.country); });
  order.forEach(function (k) {
    var cs = A.cities.filter(function (c) { return c.country === k; });
    INDEX.push({ t: cName(k), s: 'Country · ' + cs.map(function (c) { return c.name; }).join(', '), img: src(cs[0].cover, 640), kind: 1,
      href: 'country.php?c=' + encodeURIComponent(k) });
  });
  A.cities.forEach(function (c) {
    INDEX.push({ t: c.name, s: 'City · ' + cName(c.country) + ' · ' + rangeLabel(c.stats.dates), img: src(c.cover, 640), kind: 1,
      text: (c.tagline || '') + ' ' + (c.highlights || []).join(' '), href: 'city.php?c=' + encodeURIComponent(c.id) });
    (c.guide || []).forEach(function (g) {
      var txt = strip(g[1].join(' '));
      INDEX.push({ t: c.name + ' — ' + g[0], s: 'City guide · ' + txt.slice(0, 72) + '…', img: src(c.guideCover || c.cover, 640), text: txt,
        href: 'city.php?c=' + encodeURIComponent(c.id) + '#guide' });
    });
  });
  (A.notes || []).forEach(function (n, i) {
    INDEX.push({ t: strip(n.title), s: 'Field note · ' + (CITY[n.city] ? CITY[n.city].name : ''), img: src(n.photo, 640), text: n.text, kind: 2,
      href: 'index.php#note-' + (i + 1) });
  });
  [['Discover', 'All countries and cities', 'discover.php'], ['The map', 'Every trip on one map', 'index.php#route'], ['One day', 'Scroll-driven flipbook', 'index.php#day'],
   ['The archive', 'Every photograph', 'index.php#archive'], ['Community', 'Profiles, stories, follows and saved places', 'index.php#community']]
    .forEach(function (x) { INDEX.push({ t: x[0], s: x[1], img: '', href: x[2] }); });

  var sActive = 0, sResults = [];
  function norm(s) { return (s || '').toLowerCase().replace(/ł/g, 'l').normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function renderSearch() {
    var q = norm(sInput.value.trim());
    sResults = (!q ? INDEX.filter(function (x) { return x.kind; }) :
      INDEX.filter(function (x) { return norm(x.t + ' ' + x.s + ' ' + (x.text || '')).indexOf(q) > -1; })).slice(0, 14);
    sActive = 0;
    sList.innerHTML = sResults.length ? sResults.map(function (x, i) {
      return '<li><a href="' + esc(x.href) + '" data-i="' + i + '" data-label="' + esc(x.t) + '" class="' + (i === 0 ? 'is-active' : '') + '">' +
        (x.img ? '<img src="' + x.img + '" alt="" loading="lazy">' : '<img alt="">') +
        '<span><b>' + esc(x.t) + '</b><small>' + esc(x.s) + '</small></span></a></li>';
    }).join('') : '<li class="empty">Nothing yet for “' + esc(sInput.value) + '”. More countries are on the way.</li>';
  }
  function openSearch() { search.hidden = false; lock(true); sInput.value = ''; renderSearch(); setTimeout(function () { sInput.focus(); }, 30); }
  function closeSearch() { search.hidden = true; lock(false); }
  $('#searchBtn').addEventListener('click', openSearch);
  sInput.addEventListener('input', renderSearch);
  search.addEventListener('click', function (e) { if (e.target === search) closeSearch(); });
  sInput.addEventListener('keydown', function (e) {
    var links = $$('a', sList);
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      sActive = (sActive + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % Math.max(1, links.length);
      links.forEach(function (a, i) { a.classList.toggle('is-active', i === sActive); if (i === sActive) a.scrollIntoView({ block: 'nearest' }); });
    } else if (e.key === 'Enter' && links[sActive]) { e.preventDefault(); links[sActive].click(); }
  });

  /* ---------- lightbox (used by archive and galleries) ---------- */
  var lb = $('#lb'), lbImg = $('#lbImg'), lbCap = $('#lbCap'), lbList = [], lbI = 0;
  function showLb(k) {
    lbI = (k + lbList.length) % lbList.length;
    var p = lbList[lbI];
    // tell photos.js which photograph is showing (null for story photos, which have their own comments)
    document.dispatchEvent(new CustomEvent('lb:photo', { detail: { id: Array.isArray(p) ? p[0] + '/' + p[1] + '/' + p[2] : null } }));
    if (!Array.isArray(p)) {                       // user photos: { src, thumb, caption }
      lbImg.src = p.thumb || p.src;
      var full = new Image(); full.onload = function () { if (lbList[lbI] === p) lbImg.src = full.src; }; full.src = p.src;
      lbImg.alt = p.caption || 'Story photograph';
      lbCap.innerHTML = (p.caption ? esc(p.caption) + ' · ' : '') + (lbI + 1) + ' / ' + lbList.length;
      return;
    }
    var id = p[0] + '/' + p[1] + '/' + p[2];
    lbImg.src = src(id, 1280);
    var big = new Image(); big.onload = function () { if (lbList[lbI] === p) lbImg.src = big.src; }; big.src = src(id, 2200);
    var city = CITY[p[1]] ? CITY[p[1]].name : p[1];
    lbImg.alt = city + ' photograph';
    lbCap.innerHTML = '<b>' + esc(city) + '</b> · ' + esc(cName(p[0])) + ' · ' + p[3].slice(0, 10) + ' · ' + p[3].slice(11, 16) + ' · ' + (lbI + 1) + ' / ' + lbList.length;
  }
  function openLb(list, k) { if (!list || !list.length) return; lbList = list; showLb(k || 0); lb.hidden = false; lock(true); $('#lbClose').focus(); }
  function closeLb() { lb.hidden = true; lock(false); document.dispatchEvent(new CustomEvent('lb:close')); }
  $('#lbClose').addEventListener('click', closeLb);
  $('#lbPrev').addEventListener('click', function () { showLb(lbI - 1); });
  $('#lbNext').addEventListener('click', function () { showLb(lbI + 1); });
  lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('lb__fig')) closeLb(); });

  document.addEventListener('keydown', function (e) {
    var typing = /input|textarea/i.test((document.activeElement || {}).tagName || '');
    if (e.key === '/' && !typing && search.hidden) { e.preventDefault(); openSearch(); }
    if (e.key === 'Escape') {
      if (!search.hidden) closeSearch();
      else if (!lb.hidden) closeLb();
      else if (menu.classList.contains('open')) setMenu(false);
    }
    if (!lb.hidden && !typing && e.key === 'ArrowLeft') showLb(lbI - 1);
    if (!lb.hidden && !typing && e.key === 'ArrowRight') showLb(lbI + 1);
  });

  /* ---------- generic scroll reveals + progress bar ---------- */
  function reveals() {
    if (!hasGsap || reduce) return;
    gsap.to('#barProg', { scaleX: 1, ease: 'none', scrollTrigger: { start: 0, end: 'max', scrub: .3 } });
    $$('[data-reveal]').forEach(function (el) {
      var kids = el.getAttribute('data-reveal') === 'kids' ? el.children : el;
      gsap.from(kids, { y: 50, opacity: 0, duration: 1.1, stagger: .08, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 85%' } });
    });
    $$('[data-parallax]').forEach(function (el) {
      var amt = parseFloat(el.getAttribute('data-parallax')) || 8;
      gsap.fromTo(el, { yPercent: -amt }, { yPercent: amt, ease: 'none', scrollTrigger: { trigger: el.parentNode, start: 'top bottom', end: 'bottom top', scrub: true } });
    });
  }

  window.WA = {
    $: $, $$: $$, A: A, CITY: CITY, cName: cName, src: src, esc: esc, rangeLabel: rangeLabel,
    reduce: reduce, fine: fine, hasGsap: hasGsap, lenis: lenis, lock: lock, goTo: goTo, store: store,
    lightbox: openLb, reveals: reveals, arrive: arrive, go: leave,
    firstVisit: !store.get('wa-loaded')
  };
  // Pages that have their own intro (the home loader) call WA.arrive() themselves.
  if (!document.body.classList.contains('p-home')) {
    arrive();
    (document.fonts ? document.fonts.ready : Promise.resolve()).then(function () {
      reveals();
      if (hasGsap) ScrollTrigger.refresh();
    });
  }
})();
