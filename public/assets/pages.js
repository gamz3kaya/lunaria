/* Lunaria — city, country and discover pages (uses window.WA from site.js) */
(function () {
  'use strict';
  var W = window.WA, $ = W.$, $$ = W.$$, A = W.A, src = W.src, esc = W.esc;
  var anim = W.hasGsap && !W.reduce;
  var P = A.page || {};

  /* ---------- hero: letters rise, photo settles ---------- */
  $$('[data-split]').forEach(function (h) {
    // split text nodes into letters, keep <em> etc. intact as single words
    var html = '';
    h.childNodes.forEach(function (n) {
      // letters are grouped per word (.wd, nowrap) so a line can only break between words
      if (n.nodeType === 3) html += n.textContent.split(/(\s+)/).map(function (word) {
        if (/^\s*$/.test(word)) return word ? ' ' : '';
        return '<span class="wd">' + word.split('').map(function (ch) { return '<span class="lt"><span>' + esc(ch) + '</span></span>'; }).join('') + '</span>';
      }).join('');
      else html += '<span class="lt"><span>' + n.outerHTML + '</span></span>';
    });
    h.innerHTML = html;
  });
  if (anim) {
    var heroImg = $('[data-hero-img]');
    var tl = gsap.timeline({ delay: document.documentElement.classList.contains('is-arriving') ? .55 : .15 });
    tl.from('[data-split] .lt > span', { yPercent: 110, duration: 1.2, stagger: .035, ease: 'power4.out' })
      .from(['.cp-hero__inner .eyebrow', '.cp-hero__tag', '.crumbs', '.dc__sub', '.dc__filter', '.dc__head .eyebrow'], { y: 24, opacity: 0, duration: .9, stagger: .06, ease: 'power3.out' }, '-=.8')
      .from('.cp-facts > div', { y: 30, opacity: 0, duration: .8, stagger: .06, ease: 'power3.out' }, '-=.7');
    if (heroImg) {
      gsap.fromTo(heroImg, { scale: 1.2 }, { scale: 1, duration: 2.4, ease: 'power3.out' });
      gsap.to('.cp-hero__img', { yPercent: 18, ease: 'none', scrollTrigger: { trigger: '.cp-hero', start: 'top top', end: 'bottom top', scrub: true } });
      gsap.to('.cp-hero__inner', { yPercent: -30, opacity: 0, ease: 'none', scrollTrigger: { trigger: '.cp-hero', start: '20% top', end: 'bottom top', scrub: true } });
    }
  }

  /* ---------- intro: words light up as you read ---------- */
  $$('[data-words]').forEach(function (p) {
    p.innerHTML = p.textContent.trim().split(/\s+/).map(function (w) { return '<span class="w">' + esc(w) + '</span>'; }).join(' ');
    if (anim) gsap.fromTo($$('.w', p), { opacity: .15 }, { opacity: 1, stagger: .06, ease: 'none',
      scrollTrigger: { trigger: p, start: 'top 80%', end: 'bottom 50%', scrub: true } });
  });

  /* ---------- timeline: the big year follows the list ---------- */
  var bigYear = $('#bigYear');
  if (bigYear) {
    var items = $$('.cp-time__list li');
    var fit = function (y) { bigYear.classList.toggle('is-long', y.length > 5); };
    fit(bigYear.textContent);
    var setYear = function (li) {
      items.forEach(function (x) { x.classList.toggle('on', x === li); });
      var y = li.getAttribute('data-year');
      if (bigYear.textContent === y) return;
      if (anim) {
        gsap.to(bigYear, { yPercent: -40, opacity: 0, duration: .25, ease: 'power2.in', onComplete: function () {
          bigYear.textContent = y; fit(y); gsap.fromTo(bigYear, { yPercent: 40, opacity: 0 }, { yPercent: 0, opacity: 1, duration: .45, ease: 'power3.out' });
        } });
      } else { bigYear.textContent = y; fit(y); }
    };
    if (anim) items.forEach(function (li) {
      ScrollTrigger.create({ trigger: li, start: 'top 60%', end: 'bottom 60%', onToggle: function (s) { if (s.isActive) setYear(li); } });
      gsap.from(li.children, { x: 60, opacity: 0, duration: 1, stagger: .06, ease: 'power3.out', scrollTrigger: { trigger: li, start: 'top 88%' } });
    });
    else if ('IntersectionObserver' in window) {
      var tio = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) setYear(e.target); }); }, { rootMargin: '-45% 0px -50% 0px' });
      items.forEach(function (li) { tio.observe(li); });
    }
    if (items[0]) items[0].classList.add('on');
  }

  /* ---------- landmarks: drag or use the arrows ---------- */
  var row = $('#sightsRow');
  if (row) {
    $$('.cp-sights__nav .round').forEach(function (b) {
      b.addEventListener('click', function () {
        var card = $('.sight', row); var step = card ? card.getBoundingClientRect().width + 24 : 400;
        row.scrollBy({ left: step * +b.getAttribute('data-dir'), behavior: W.reduce ? 'auto' : 'smooth' });
      });
    });
    if (W.fine) {
      var d = null;
      row.addEventListener('pointerdown', function (e) { if (e.button !== 0) return; d = { x: e.clientX, l: row.scrollLeft, moved: false }; row.classList.add('grabbing'); });
      window.addEventListener('pointermove', function (e) {
        if (!d) return; var dx = e.clientX - d.x; if (Math.abs(dx) > 4) d.moved = true; row.scrollLeft = d.l - dx;
      });
      window.addEventListener('pointerup', function () { if (d) row.classList.remove('grabbing'); d = null; });
      row.addEventListener('dragstart', function (e) { e.preventDefault(); });
    }
    if (anim) gsap.from($$('.sight', row), { x: 120, opacity: 0, duration: 1.1, stagger: .08, ease: 'power3.out', scrollTrigger: { trigger: row, start: 'top 85%' } });
  }

  /* ---------- gallery (city page) ---------- */
  var gal = $('#gallery');
  if (gal && P.photos) {
    var shown = 0, BATCH = 24, more = $('#galMore');
    var addBatch = function () {
      var html = '';
      P.photos.slice(shown, shown + BATCH).forEach(function (p, i) {
        var k = shown + i;
        html += '<a href="#" class="gi' + (p[4] ? '' : ' gi--tall') + '" data-k="' + k + '" data-cursor="View" style="background:' + p[5] + '">' +
          '<img src="' + src(p[0] + '/' + p[1] + '/' + p[2], 640) + '" loading="lazy" alt="' + esc((W.CITY[p[1]] || {}).name || '') + ', ' + p[3].slice(0, 10) + '">' +
          '<span>' + p[3].slice(0, 10) + ' · ' + p[3].slice(11, 16) + '</span></a>';
      });
      var start = shown;
      gal.insertAdjacentHTML('beforeend', html);
      shown = Math.min(P.photos.length, shown + BATCH);
      more.hidden = shown >= P.photos.length;
      more.innerHTML = 'Show more photographs <span>' + (P.photos.length - shown) + ' left</span>';
      if (anim) {
        gsap.from($$('.gi', gal).slice(start), { y: 60, opacity: 0, duration: .9, stagger: .03, ease: 'power3.out' });
        ScrollTrigger.refresh();
      }
    };
    addBatch();
    more.addEventListener('click', addBatch);
    gal.addEventListener('click', function (e) {
      var a = e.target.closest('.gi'); if (!a) return;
      e.preventDefault(); e.stopPropagation();
      W.lightbox(P.photos, +a.getAttribute('data-k'));
    });
  }

  /* ---------- country map ---------- */
  var cmap = $('#countryMap');
  if (cmap && window.d3 && window.topojson) {
    var iso = cmap.getAttribute('data-iso');
    var cities = A.cities.filter(function (c) { return c.country === P.country && c.ll; });
    fetch('https://cdn.jsdelivr.net/npm/world-atlas@2.0.2/countries-50m.json').then(function (r) { return r.json(); }).then(function (t) {
      var feats = topojson.feature(t, t.objects.countries).features;
      var me = feats.filter(function (f) { return String(f.id) === iso; })[0];
      if (!me) return;
      var w = cmap.clientWidth || 500, h = cmap.clientHeight || 420;
      var svg = d3.select(cmap).append('svg').attr('viewBox', '0 0 ' + w + ' ' + h);
      var proj = d3.geoMercator().fitExtent([[20, 20], [w - 20, h - 20]], me), path = d3.geoPath(proj);
      svg.append('g').selectAll('path').data(feats).join('path').attr('d', path).attr('class', function (f) { return 'land' + (f === me ? ' me' : ''); });
      var g = svg.append('g').selectAll('a').data(cities).join('a').attr('href', function (c) { return 'city.php?c=' + encodeURIComponent(c.id); })
        .attr('data-label', function (c) { return c.name; }).attr('data-cursor', 'Open')
        .attr('transform', function (c) { var p = proj(c.ll); return 'translate(' + p[0] + ',' + p[1] + ')'; });
      g.append('circle').attr('class', 'halo').attr('r', 14);
      g.append('circle').attr('class', 'core').attr('r', 5);
      g.append('text').attr('x', 12).attr('y', 4).text(function (c) { return c.name; });
      if (anim) gsap.from(cmap.querySelector('path.me'), { opacity: 0, duration: 1.2, ease: 'power2.out' });
    }).catch(function () { cmap.hidden = true; });
  } else if (cmap) cmap.hidden = true;

  /* ---------- discover: live filter ---------- */
  var filter = $('#dcFilter');
  if (filter) {
    var norm = function (s) { return (s || '').toLowerCase().replace(/ł/g, 'l').normalize('NFD').replace(/[̀-ͯ]/g, ''); };
    filter.addEventListener('input', function () {
      var q = norm(filter.value.trim()), any = false;
      $$('.dc__country').forEach(function (sec) {
        var countryHit = !q || norm(sec.getAttribute('data-filter')).split(' ').slice(0, 1).join(' ').indexOf(q) > -1;
        var shownCities = 0;
        $$('.ccard', sec).forEach(function (c) {
          var hit = !q || countryHit || norm(c.getAttribute('data-filter')).indexOf(q) > -1;
          c.hidden = !hit; if (hit) shownCities++;
        });
        sec.hidden = shownCities === 0; if (shownCities) any = true;
      });
      $('#dcEmpty').hidden = any;
      if (W.hasGsap) ScrollTrigger.refresh();
    });
    if (anim) $$('.dc__country').forEach(function (sec) {
      gsap.from($$('.ccard', sec), { y: 70, opacity: 0, duration: 1, stagger: .08, ease: 'power3.out', scrollTrigger: { trigger: sec, start: 'top 85%' } });
      gsap.from($('.dc__cname', sec), { x: -60, opacity: 0, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: sec, start: 'top 85%' } });
    });
  }

  /* ---------- next-city link: photo follows the cursor ---------- */
  $$('.cp-next__link').forEach(function (a) {
    var img = $('img', a);
    if (!anim || !W.fine || !img) return;
    a.addEventListener('mousemove', function (e) {
      var r = a.getBoundingClientRect();
      gsap.to(img, { x: (e.clientX - r.left - r.width / 2) * .06, y: (e.clientY - r.top - r.height / 2) * .06, scale: 1.08, duration: .8, ease: 'power3.out' });
    });
    a.addEventListener('mouseleave', function () { gsap.to(img, { x: 0, y: 0, scale: 1, duration: 1, ease: 'power3.out' }); });
  });

  // arriving with a #hash (e.g. city.php?c=krakow#guide)
  if (location.hash && $(location.hash)) setTimeout(function () { W.goTo(location.hash); }, 900);
})();

/* ---------- accounts: forms, country picker, profile world map ---------- */
(function () {
  'use strict';
  var W = window.WA, $ = W.$, $$ = W.$$, esc = W.esc;
  var anim = W.hasGsap && !W.reduce;

  // password strength (length + variety); purely a hint, the server enforces the rules
  $$('input[data-strength]').forEach(function (inp) {
    var bar = inp.closest('form').querySelector('.strength i');
    if (!bar) return;
    inp.addEventListener('input', function () {
      var v = inp.value, s = 0;
      if (v.length >= 8) s++; if (v.length >= 12) s++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
      var cols = ['#e6645a', '#e6645a', '#e9a75a', '#e9c75a', '#8fd6a1', '#8fd6a1'];
      bar.style.width = (v ? Math.max(8, s * 20) : 0) + '%';
      bar.style.background = cols[s];
    });
  });

  // character counter for textareas
  $$('[data-count-for]').forEach(function (c) {
    var ta = document.getElementById(c.getAttribute('data-count-for'));
    var max = +ta.getAttribute('maxlength');
    var upd = function () { c.textContent = ta.value.length + ' / ' + max; };
    ta.addEventListener('input', upd); upd();
  });

  // avatar preview before uploading
  var ai = $('#avatarInput'), ap = $('#avatarPreview');
  if (ai && ap) ai.addEventListener('change', function () {
    var f = ai.files && ai.files[0];
    if (!f) return;
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { alert('Please choose a JPG, PNG or WebP image.'); ai.value = ''; return; }
    if (f.size > 5 * 1024 * 1024) { alert('Please choose an image under 5 MB.'); ai.value = ''; return; }
    var url = URL.createObjectURL(f);
    ap.innerHTML = '<img src="' + url + '" alt="">';
    if (anim) gsap.fromTo(ap, { scale: .8 }, { scale: 1, duration: .6, ease: 'back.out(2)' });
  });

  // prevent double submits and show progress
  $$('form[data-form]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type=submit]');
      if (b) { setTimeout(function () { b.disabled = true; }, 0); b.style.opacity = '.6'; }
    });
  });

  // country picker: live search + chips of the selected countries
  var list = $('#ccList');
  if (list) {
    var filter = $('#ccFilter'), chosen = $('#ccChosen'), count = $('#ccCount');
    var norm = function (s) { return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
    var items = $$('.cpick__item', list);
    var renderChips = function () {
      var on = items.filter(function (it) { return $('input', it).checked; });
      count.textContent = on.length;
      chosen.innerHTML = on.map(function (it) {
        var i = $('input', it); return '<button type="button" data-iso="' + esc(i.value) + '">' + esc($('span', it).textContent) + '</button>';
      }).join('');
    };
    list.addEventListener('change', renderChips);
    chosen.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) return;
      var i = list.querySelector('input[value="' + b.getAttribute('data-iso') + '"]'); if (i) { i.checked = false; renderChips(); }
    });
    filter.addEventListener('input', function () {
      var q = norm(filter.value.trim());
      items.forEach(function (it) { it.hidden = q && norm($('span', it).textContent).indexOf(q) < 0; });
    });
    filter.addEventListener('keydown', function (e) {   // Enter ticks the first match
      if (e.key !== 'Enter') return; e.preventDefault();
      var first = items.filter(function (it) { return !it.hidden; })[0];
      if (first) { var i = $('input', first); i.checked = !i.checked; renderChips(); filter.select(); }
    });
    renderChips();
  }

  // profile: world map with the visited countries lit up
  var wm = $('#worldMap');
  if (wm && window.d3 && window.topojson) {
    var visited = (wm.getAttribute('data-visited') || '').split(',').filter(Boolean);
    var tip = $('#wmapTip');
    fetch('https://cdn.jsdelivr.net/npm/world-atlas@2.0.2/countries-50m.json').then(function (r) { return r.json(); }).then(function (t) {
      var feats = topojson.feature(t, t.objects.countries).features.filter(function (f) { return f.id !== '010'; }); // drop Antarctica
      var w = wm.clientWidth || 900, h = wm.clientHeight || 500;
      var proj = d3.geoNaturalEarth1().fitExtent([[10, 10], [w - 10, h - 10]], { type: 'FeatureCollection', features: feats });
      var path = d3.geoPath(proj);
      var svg = d3.select(wm).insert('svg', ':first-child').attr('viewBox', '0 0 ' + w + ' ' + h);
      svg.append('path').attr('class', 'grat').attr('d', path(d3.geoGraticule10()));
      var lands = svg.append('g').selectAll('path').data(feats).join('path').attr('d', path)
        .attr('class', function (f) { return 'land' + (visited.indexOf(String(f.id)) > -1 ? ' on' : ''); });
      lands.on('mousemove', function (e, f) {
        var r = wm.getBoundingClientRect();
        tip.hidden = false; tip.textContent = f.properties.name + (visited.indexOf(String(f.id)) > -1 ? ' ✓ visited' : '');
        tip.style.left = (e.clientX - r.left) + 'px'; tip.style.top = (e.clientY - r.top) + 'px';
      }).on('mouseleave', function () { tip.hidden = true; });
      if (anim) {
        var on = wm.querySelectorAll('.land.on');
        gsap.from(on, { opacity: 0, duration: .8, stagger: .05, ease: 'power2.out', scrollTrigger: { trigger: wm, start: 'top 75%' } });
      }
    }).catch(function () { wm.hidden = true; });
  }
})();
/* ---------- stories: lightbox on the story page, editor helpers ---------- */
(function () {
  'use strict';
  var W = window.WA, $ = W.$, $$ = W.$$, esc = W.esc;
  var P = (W.A && W.A.page) || {};

  // story page: open photos in the shared lightbox
  if (P.lightbox) document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-lb]');
    if (!a) return;
    e.preventDefault(); e.stopPropagation();
    W.lightbox(P.lightbox, +a.getAttribute('data-lb'));
  }, true);

  // editor
  var form = $('#storyForm');
  if (!form) return;
  var MAX = 12;

  // textarea grows with the text
  $$('textarea[data-autogrow]', form).forEach(function (t) {
    var fit = function () { t.style.height = 'auto'; t.style.height = Math.max(320, t.scrollHeight + 4) + 'px'; };
    t.addEventListener('input', fit); fit();
  });

  // new photos: previews + count, drag & drop onto the drop zone
  var input = $('#photoInput'), drop = $('#drop'), box = $('#newPhotos'), count = $('#photoCount');
  var existing = function () { return $$('#photoList .ph').filter(function (li) { return !li.querySelector('.check--danger input').checked; }).length; };
  var refresh = function () {
    var files = Array.prototype.slice.call(input.files || []);
    var bad = files.filter(function (f) { return !/^image\/(jpeg|png|webp)$/.test(f.type) || f.size > 15 * 1024 * 1024; });
    box.innerHTML = files.map(function (f, i) {
      var ok = bad.indexOf(f) < 0;
      return '<figure>' + (ok ? '<img src="' + URL.createObjectURL(f) + '" alt="">' : '') + '<figcaption>' + (ok ? (i + existing() < MAX ? 'New' : 'Over limit') : 'Not allowed') + '</figcaption></figure>';
    }).join('');
    count.textContent = Math.min(MAX, existing() + files.length) + ' / ' + MAX + (existing() + files.length > MAX ? ' — only the first ' + MAX + ' will be kept' : '');
  };
  input.addEventListener('change', refresh);
  ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.remove('is-over'); }); });
  drop.addEventListener('drop', function (e) {
    e.preventDefault();
    if (e.dataTransfer && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; refresh(); }
  });
  form.addEventListener('change', function (e) { if (e.target.closest('.check--danger')) refresh(); });

  // existing photos: move up / down (updates the hidden sort fields)
  var list = $('#photoList');
  if (list) {
    var renumber = function () { $$('.ph', list).forEach(function (li, i) { li.querySelector('.ph__sort').value = i + 1; }); };
    list.addEventListener('click', function (e) {
      var b = e.target.closest('.ph__mv'); if (!b) return;
      var li = b.closest('.ph'), dir = +b.getAttribute('data-dir');
      var sib = dir < 0 ? li.previousElementSibling : li.nextElementSibling;
      if (!sib) return;
      if (dir < 0) list.insertBefore(li, sib); else list.insertBefore(sib, li);
      renumber();
      if (W.hasGsap && !W.reduce) gsap.fromTo(li, { scale: .97, opacity: .6 }, { scale: 1, opacity: 1, duration: .4, ease: 'power2.out' });
    });
    renumber();
  }

  // warn before leaving with unsaved changes
  var dirty = false;
  form.addEventListener('input', function () { dirty = true; });
  form.addEventListener('change', function () { dirty = true; });
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();