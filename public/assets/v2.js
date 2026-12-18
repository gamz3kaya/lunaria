/* Lunaria — home page.
   Rendered from window.ATLAS, which index.php fills from the database (see app/atlas.php).
   Shared behaviour (scroll, menu, search, lightbox, transitions) lives in site.js -> window.WA. */
(function () {
  'use strict';

  var W = window.WA;
  var $ = W.$, $$ = W.$$, A = W.A, src = W.src, esc = W.esc, cName = W.cName;
  var root = document.documentElement;
  var reduce = W.reduce, fine = W.fine, hasGsap = W.hasGsap;
  var pad2 = function (n) { return ('0' + n).slice(-2); };
  var cityUrl = function (id, hash) { return 'city.php?c=' + encodeURIComponent(id) + (hash ? '#' + hash : ''); };

  /* =====================================================
     Data helpers
     ===================================================== */
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var WORDS = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty'];
  var word = function (n, cap) { var w = n <= 20 ? WORDS[n] : String(n); return cap ? w.charAt(0).toUpperCase() + w.slice(1) : w; };
  var plural = function (n, one, many) { return n === 1 ? one : (many || one + 's'); };
  var rangeLabel = function (d) { return W.rangeLabel(d); };
  var shortRange = function (d) { return W.rangeLabel(d, true); };

  var CITIES = A.cities, CITY = W.CITY, COUNTRY = A.countries;
  var countryOrder = [];
  CITIES.forEach(function (c) { if (countryOrder.indexOf(c.country) < 0) countryOrder.push(c.country); });
  var VISITED_ISO = countryOrder.map(function (k) { return COUNTRY[k] && COUNTRY[k].iso; }).filter(Boolean);
  var nCountries = countryOrder.length, nCities = CITIES.length, nPhotos = A.photos.length;
  var travelDays = CITIES.reduce(function (s, c) { return s + c.stats.days; }, 0);
  var geoDist = function (a, b) {
    var r = Math.PI / 180, dLat = (b[1] - a[1]) * r, dLon = (b[0] - a[0]) * r;
    var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a[1] * r) * Math.cos(b[1] * r) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
    return 6371 * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
  };
  var HOME = A.home && A.home.ll ? A.home : null;
  CITIES.forEach(function (c) { c.km = HOME && c.ll ? Math.round(geoDist(HOME.ll, c.ll)) : 0; });

  /* =====================================================
     Render: data-driven text
     ===================================================== */
  (function renderTexts() {
    $('#heroTop').textContent = nCountries <= 4
      ? 'A travel atlas · ' + countryOrder.map(cName).join(' · ')
      : 'A travel atlas · ' + nCountries + ' countries and counting';
    if (A.hero && A.hero.taken) {
      var t = A.hero.taken, d = t.slice(0, 10).split('-');
      $('#heroWhen').textContent = (CITY[A.hero.city] ? CITY[A.hero.city].name : '') + ' · ' + +d[2] + ' ' + MONTHS[+d[1] - 1] + ' ' + d[0] + ' · ' + t.slice(11, 16);
    }
    $('#heroSub').textContent = word(nCountries, true) + ' ' + plural(nCountries, 'country', 'countries') + '. ' +
      word(nCities, true) + ' ' + plural(nCities, 'city', 'cities') + '. ' + nPhotos + ' photographs. ' +
      'A travel journal, a city guide and a community of travellers.';
    $('#routeCounts').innerHTML = '<b>' + nCountries + '</b> ' + plural(nCountries, 'country', 'countries') + ' <i>·</i> <b>' + nCities + '</b> ' + plural(nCities, 'city', 'cities') + ' <i>·</i> <b>' + nPhotos + '</b> photos';
    var marq = CITIES.map(function (c) { return '<span>' + esc(c.name) + '</span><i>✦</i>'; }).join('') + '<span>Next</span><i>✦</i>';
    $('#finMarq').innerHTML = marq + marq;
    $('#passStats').innerHTML = [['Countries', nCountries], ['Cities', nCities], ['Photos', nPhotos], ['Travel days', travelDays]]
      .map(function (x) { return '<div><dt>' + x[0] + '</dt><dd>' + x[1] + '</dd></div>'; }).join('');
    $('#passStamp').textContent = CITIES.length <= 4 ? CITIES.map(function (c) { return c.name; }).join(' · ') : nCities + ' cities stamped';
  })();

  /* ---------- loader: one stop per country ---------- */
  (function renderLoader() {
    var svg = $('#loaderSvg'), names = $('#loaderNames');
    var n = Math.max(1, nCountries), pts = [];
    for (var i = 0; i < n; i++) {
      var x = n === 1 ? 300 : 40 + i * (520 / (n - 1));
      var y = n === 1 ? 60 : (i % 2 ? 30 : 90);
      pts.push([x, y]);
    }
    var d = 'M ' + (n === 1 ? '40 60 L 300 60' : pts[0][0] + ' ' + pts[0][1]);
    for (i = 1; i < n; i++) {
      var p = pts[i - 1], q = pts[i], dx = (q[0] - p[0]) / 2;
      d += ' C ' + (p[0] + dx) + ' ' + p[1] + ', ' + (q[0] - dx) + ' ' + q[1] + ', ' + q[0] + ' ' + q[1];
    }
    svg.innerHTML = '<path id="loaderPath" d="' + d + '"/>' + pts.map(function (p) { return '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="5"/>'; }).join('');
    names.innerHTML = countryOrder.map(function (k, i) {
      return '<span style="left:' + (pts[i][0] / 6) + '%">' + esc(cName(k)) + '</span>';
    }).join('');
    if (n > 6) names.classList.add('is-dense');
  })();

  /* ---------- cities ---------- */
  (function renderChapters() {
    $('#chapTrack').innerHTML = CITIES.map(function (c, i) {
      var s = c.stats;
      return '<article class="ch" data-city="' + c.id + '">' +
        '<div class="ch__ghost" aria-hidden="true">' + esc(c.name) + '</div>' +
        '<figure class="ch__photo"><a href="' + cityUrl(c.id) + '" data-cursor="Explore" data-label="' + esc(c.name) + '" tabindex="-1"><img src="' + src(c.cover, 2200) + '" loading="lazy" alt="' + esc(c.name) + ', ' + esc(cName(c.country)) + '"></a></figure>' +
        '<div class="ch__info">' +
          '<p class="ch__no">City ' + pad2(i + 1) + ' · ' + esc(cName(c.country)) + '</p>' +
          '<h2 class="ch__name">' + esc(c.name) + '</h2>' +
          (c.tagline ? '<p class="ch__tag">' + esc(c.tagline) + '</p>' : '') +
          '<dl class="ch__stats">' +
            '<div><dt>Photographs</dt><dd>' + s.count + '</dd></div>' +
            '<div><dt>' + plural(s.days, 'Day', 'Days') + '</dt><dd>' + s.days + '</dd></div>' +
            '<div><dt>Visited</dt><dd>' + esc(shortRange(s.dates)) + '</dd></div>' +
          '</dl>' +
          (c.highlights && c.highlights.length ? '<ul class="ch__list">' + c.highlights.map(function (h) { return '<li>' + esc(h) + '</li>'; }).join('') + '</ul>' : '') +
          '<a class="btn btn--solid ch__go" href="' + cityUrl(c.id) + '" data-cursor="Open" data-label="' + esc(c.name) + '">Explore ' + esc(c.name) + ' <span>&rarr;</span></a>' +
        '</div></article>';
    }).join('');
  })();

  /* ---------- field notes ---------- */
  (function renderNotes() {
    var notes = A.notes || [];
    $('#notesTitle').innerHTML = (notes.length ? word(notes.length, true) + ' stories' : 'Stories') + '<br>the <em>guidebooks</em> skip';
    $('#nTot').textContent = '/ ' + pad2(notes.length);
    $('#notesFrame').insertAdjacentHTML('afterbegin', notes.map(function (n, i) {
      return '<div class="ns' + (i === 0 ? ' is-on' : '') + '"><img src="' + src(n.photo, 2200) + '"' + (i ? ' loading="lazy"' : '') + ' alt=""></div>';
    }).join(''));
    $('#notesList').innerHTML = notes.map(function (n, i) {
      var c = CITY[n.city];
      return '<li class="note' + (i === 0 ? ' is-on' : '') + '" id="note-' + (i + 1) + '">' +
        '<p class="note__loc"><span>' + pad2(i + 1) + '</span><a href="' + cityUrl(c.id) + '" data-label="' + esc(c.name) + '">' + esc(c.name) + '</a> · ' + esc(cName(c.country)) + '</p>' +
        '<h3 class="note__title">' + n.title + '</h3>' +
        '<p class="note__txt">' + esc(n.text) + '</p></li>';
    }).join('');
    if (!notes.length) $('#notes').hidden = true;
  })();

  /* ---------- archive filters (by country) ---------- */
  (function renderFilters() {
    var count = {}; A.photos.forEach(function (p) { count[p[0]] = (count[p[0]] || 0) + 1; });
    $('#arcFilters').innerHTML = '<button class="chip is-on" data-f="all">All <sup>' + nPhotos + '</sup></button>' +
      countryOrder.map(function (k) { return '<button class="chip" data-f="' + k + '">' + esc(cName(k)) + ' <sup>' + (count[k] || 0) + '</sup></button>'; }).join('');
  })();

  /* =====================================================
     City guide (preview of the full guide on each city page)
     ===================================================== */
  var guideCities = CITIES.filter(function (c) { return c.guide && c.guide.length; });
  $('#guideTabs').insertAdjacentHTML('beforeend', guideCities.map(function (c, i) {
    return '<button role="tab" data-city="' + c.id + '" aria-selected="' + (i === 0) + '"' + (i === 0 ? ' class="is-on"' : '') + '>' + esc(c.name) + '</button>';
  }).join(''));
  function renderGuide(id, animate) {
    var c = CITY[id]; if (!c) return;
    $('#guideCards').innerHTML = c.guide.map(function (g, i) {
      return '<article class="gcard"><p class="gcard__k"><i>' + pad2(i + 1) + '</i>' + esc(g[0]) + '</p><ul>' +
        g[1].map(function (li) { return '<li>' + li + '</li>'; }).join('') + '</ul></article>';
    }).join('');
    var img = $('#guideImg'); img.src = src(c.guideCover || c.cover); img.alt = c.name + ' — guide cover photograph';
    $('#guideName').textContent = c.name;
    $('#guideMeta').textContent = cName(c.country) + ' · visited ' + rangeLabel(c.stats.dates);
    var more = $('#guideMore');
    if (more) { more.href = cityUrl(c.id, 'guide'); more.setAttribute('data-label', c.name); more.innerHTML = 'Open the full ' + esc(c.name) + ' guide <span>&rarr;</span>'; }
    $$('#guideTabs button').forEach(function (b) {
      var on = b.getAttribute('data-city') === id;
      b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on);
    });
    movePill();
    if (animate && hasGsap && !reduce) {
      gsap.fromTo('.gcard', { y: 30, opacity: 0 }, { y: 0, opacity: 1, duration: .7, stagger: .06, ease: 'power3.out' });
      gsap.fromTo('#guideImg', { scale: 1.15, opacity: .2 }, { scale: 1, opacity: 1, duration: 1.1, ease: 'power3.out' });
    }
  }
  function movePill() {
    var b = $('#guideTabs button.is-on'), pill = $('.guide__pill');
    if (!b || !pill) return;
    pill.style.width = b.offsetWidth + 'px';
    pill.style.transform = 'translateX(' + b.offsetLeft + 'px)';
  }
  $('#guideTabs').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) renderGuide(b.getAttribute('data-city'), true); });
  window.addEventListener('resize', movePill);
  if (guideCities.length) renderGuide(guideCities[0].id, false); else $('#guide').hidden = true;

  /* =====================================================
     World data
     ===================================================== */
  var worldP = (window.d3 && window.topojson)
    ? fetch('https://cdn.jsdelivr.net/npm/world-atlas@2.0.2/countries-50m.json').then(function (r) { return r.json(); })
        .then(function (t) { return topojson.feature(t, t.objects.countries).features; }).catch(function () { return []; })
    : Promise.resolve([]);

  /* =====================================================
     Travel map: every trip is an arc from home
     ===================================================== */
  var mapCities = CITIES.filter(function (c) { return c.ll; });
  var route = { ready: false, last: 0, setProgress: function () {} };
  $('#route').style.height = Math.min(700, 160 + mapCities.length * 70) + 'vh';
  $('#routeSteps').innerHTML = mapCities.map(function (c, i) {
    return '<li><b>' + pad2(i + 1) + '</b><span>' + esc(c.name) + '</span><small>' + esc(shortRange(c.stats.dates)) + ' · ' + esc(cName(c.country)) + (c.km ? ' · ' + c.km + ' km' : '') + '</small></li>';
  }).join('');

  function buildRoute(features) {
    var el = $('#map');
    if (!window.d3 || !mapCities.length) return;
    el.innerHTML = '';
    var w = el.clientWidth, h = el.clientHeight, mobile = w < 860;
    var svg = d3.select(el).append('svg').attr('viewBox', '0 0 ' + w + ' ' + h).attr('preserveAspectRatio', 'xMidYMid slice');
    var pts = mapCities.map(function (c) { return c.ll; }).concat(HOME ? [HOME.ll] : []);
    var lons = pts.map(function (p) { return p[0]; }), lats = pts.map(function (p) { return p[1]; });
    var x0 = Math.min.apply(null, lons), x1 = Math.max.apply(null, lons), y0 = Math.min.apply(null, lats), y1 = Math.max.apply(null, lats);
    var mx = Math.max(0, (7 - (x1 - x0)) / 2) + 1.2, my = Math.max(0, (3.6 - (y1 - y0)) / 2) + .8;
    var box = { type: 'MultiPoint', coordinates: [[x0 - mx, y0 - my], [x1 + mx, y1 + my]] };
    var ext = mobile ? [[40, 90], [w - 80, h * .6 - 10]] : [[w * .42, 90], [w - 70, h - 70]];
    var proj = d3.geoMercator().fitExtent(ext, box);
    var path = d3.geoPath(proj);
    svg.append('path').attr('class', 'grat').attr('d', path(d3.geoGraticule().step([2, 2])()));
    var lands = svg.append('g').selectAll('path').data(features).join('path')
      .attr('class', function (d) { return 'land' + (VISITED_ISO.indexOf(String(d.id)) > -1 ? ' visited' : ''); })
      .attr('d', path);
    features.filter(function (f) { return VISITED_ISO.indexOf(String(f.id)) > -1; }).forEach(function (f) {
      var k = countryOrder.filter(function (x) { return COUNTRY[x].iso === String(f.id); })[0];
      var c = path.centroid(f); if (!isFinite(c[0])) return;
      svg.append('text').attr('class', 'cap').attr('x', c[0]).attr('y', c[1]).attr('text-anchor', 'middle').text(cName(k));
    });

    var home = HOME ? proj(HOME.ll) : null;
    var P = mapCities.map(function (c) { return proj(c.ll); });
    var arcs = [], lens = [];
    var g = svg.append('g');
    /* Legs of the journey. Each trip in ATLAS.trips starts at home and visits its stops in order
       (home -> stop 1 -> stop 2 ...), and goes back home if "return" is set. Cities that are in no
       trip get a one-way leg from home. */
    var idxById = {}, used = {}, legs = [];
    mapCities.forEach(function (c, i) { idxById[c.id] = i; });
    (A.trips || []).forEach(function (t) {
      var chain = (t.stops || []).filter(function (id) { return idxById[id] !== undefined && !used[id]; });
      var prev = -1;   // -1 = home
      chain.forEach(function (id) { used[id] = 1; legs.push({ a: prev, b: idxById[id] }); prev = idxById[id]; });
      if (t.return && chain.length && home) legs.push({ a: prev, b: -1 });
    });
    mapCities.forEach(function (c, i) { if (!used[c.id]) legs.push({ a: -1, b: i }); });
    legs.forEach(function (lg) {
      var from = lg.a < 0 ? (HOME ? HOME.ll : mapCities[lg.b].ll) : mapCities[lg.a].ll;
      var to = lg.b < 0 ? HOME.ll : mapCities[lg.b].ll;
      lg.km = geoDist(from, to);
    });
    legs.forEach(function (lg, i) {
      var p = lg.b < 0 ? home : P[lg.b];
      var a = lg.a < 0 ? (home || p) : P[lg.a];
      var dx = p[0] - a[0], dy = p[1] - a[1], bend = (i % 2 ? -.28 : .28);
      var d = 'M ' + a[0] + ' ' + a[1] + ' Q ' + ((a[0] + p[0]) / 2 - dy * bend) + ' ' + ((a[1] + p[1]) / 2 + dx * bend) + ' ' + p[0] + ' ' + p[1];
      g.append('path').attr('class', 'path-bg').attr('d', d);
      var node = g.append('path').attr('class', 'path').attr('d', d).node();
      var L = node.getTotalLength() || 1;
      node.style.strokeDasharray = L; node.style.strokeDashoffset = L;
      arcs.push(node); lens.push(L);
    });
    var trav = svg.append('circle').attr('class', 'traveller').attr('r', 4).attr('cx', home ? home[0] : P[0][0]).attr('cy', home ? home[1] : P[0][1]);
    if (home) {
      var hg = svg.append('g').attr('class', 'home').attr('transform', 'translate(' + home[0] + ',' + home[1] + ')');
      hg.append('rect').attr('x', -5).attr('y', -5).attr('width', 10).attr('height', 10).attr('transform', 'rotate(45)');
      hg.append('text').attr('x', 0).attr('y', 24).attr('text-anchor', 'middle').text(HOME.label || 'Home');
    }
    var cities = svg.append('g').selectAll('g').data(mapCities).join('g').attr('class', 'city').attr('data-cursor', 'Open')
      .attr('transform', function (c, i) { return 'translate(' + P[i][0] + ',' + P[i][1] + ')'; });
    cities.append('circle').attr('class', 'halo').attr('r', 16);
    cities.append('circle').attr('class', 'core').attr('r', 6);
    cities.append('text')
      .attr('x', function (c, i) { return home && P[i][0] < home[0] ? -14 : 14; })
      .attr('y', function (c, i) { return home && P[i][1] < home[1] ? -10 : 22; })
      .attr('text-anchor', function (c, i) { return home && P[i][0] < home[0] ? 'end' : 'start'; })
      .text(function (c) { return c.name; });

    var tip = $('#mapTip');
    cities.on('mouseenter', function (e, c) {
      var r = this.getBoundingClientRect(), pr = el.getBoundingClientRect();
      $('img', tip).src = src(c.cover, 640);
      $('p', tip).textContent = c.name + ' · ' + shortRange(c.stats.dates) + (c.km ? ' · ' + c.km + ' km' : '');
      tip.style.left = (r.left + r.width / 2 - pr.left) + 'px'; tip.style.top = (r.top - pr.top) + 'px';
      tip.classList.add('on');
    }).on('mouseleave', function () { tip.classList.remove('on'); })
      .on('click', function (e, c) { W.go(cityUrl(c.id), c.name); });

    var steps = $$('#routeSteps li'), stepsBox = $('#routeSteps'), n = arcs.length;
    route.setProgress = function (p) {
      p = Math.max(0, Math.min(1, p));
      var f = p * n, cur = Math.min(n - 1, Math.floor(f)), t = f - cur, kmSum = 0, active = -1;
      arcs.forEach(function (a, i) {
        var lt = p >= 1 ? 1 : i < cur ? 1 : i > cur ? 0 : t;
        a.style.strokeDashoffset = lens[i] * (1 - lt);
        kmSum += legs[i].km * lt;
        if (lt > .97 && legs[i].b >= 0) active = Math.max(active, legs[i].b);   // furthest city reached
      });
      var pt = arcs[cur].getPointAtLength(lens[cur] * (p >= 1 ? 1 : t));
      trav.attr('cx', pt.x).attr('cy', pt.y);
      cities.classed('on', function (c, i) { return i <= active; });
      steps.forEach(function (s, i) { s.classList.toggle('on', i <= active); s.classList.toggle('cur', i === active); });
      var activeIso = mapCities.slice(0, active + 1).map(function (c) { return COUNTRY[c.country].iso; });
      lands.classed('lit', function (ft) { return activeIso.indexOf(String(ft.id)) > -1; });
      $('#km').textContent = Math.round(kmSum).toLocaleString('en');
      var on = steps[Math.max(0, active)];
      if (on && stepsBox.scrollHeight > stepsBox.clientHeight + 2) stepsBox.scrollTop = on.offsetTop - stepsBox.clientHeight / 2;
    };
    route.ready = true;
    route.setProgress(root.classList.contains('static') ? 1 : route.last);
  }

  function buildPassport(features) {
    var el = $('#passMap');
    if (!window.d3 || !features.length) return;
    el.innerHTML = '';
    var w = el.clientWidth || 320, h = el.clientHeight || 190;
    var svg = d3.select(el).append('svg').attr('viewBox', '0 0 ' + w + ' ' + h);
    var lls = mapCities.map(function (c) { return c.ll; });
    var lo = Math.min.apply(null, lls.map(function (p) { return p[0]; }).concat([-10])), hi = Math.max.apply(null, lls.map(function (p) { return p[0]; }).concat([32]));
    var la = Math.min.apply(null, lls.map(function (p) { return p[1]; }).concat([36])), lb = Math.max.apply(null, lls.map(function (p) { return p[1]; }).concat([60]));
    var proj = d3.geoMercator().fitExtent([[6, 6], [w - 6, h - 6]], { type: 'MultiPoint', coordinates: [[lo, la], [hi, lb]] });
    svg.append('g').selectAll('path').data(features).join('path')
      .attr('class', function (d) { return 'land' + (VISITED_ISO.indexOf(String(d.id)) > -1 ? ' visited' : ''); }).attr('d', d3.geoPath(proj));
  }

  worldP.then(function (features) {
    buildRoute(features);
    buildPassport(features);
    if (hasGsap) ScrollTrigger.refresh();
  });
  var rT;
  window.addEventListener('resize', function () { clearTimeout(rT); rT = setTimeout(function () { worldP.then(buildRoute); }, 250); });

  /* =====================================================
     One day flipbook
     ===================================================== */
  var DAY = A.day || { frames: [] };
  var colorOf = {}; A.photos.forEach(function (p) { colorOf[p[0] + '/' + p[1] + '/' + p[2]] = p[5]; });
  var frames = (DAY.frames || []).map(function (f) { return { id: f[0], time: f[1], url: src(f[0], 1280), ok: false }; });
  var dayImg = $('#dayImg'), dayClock = $('#dayClock'), daySky = $('#daySky'), dayRail = $('#dayRail');
  var h0 = 7, h1 = 20;
  (function renderDay() {
    if (!frames.length) { $('#day').hidden = true; return; }
    var c = CITY[DAY.city], d = DAY.date.split('-');
    $('#dayEyebrow').textContent = 'One day in ' + (c ? c.name : DAY.city) + ' · ' + +d[2] + ' ' + MONTHS[+d[1] - 1];
    var first = frames[0].time, lastT = frames[frames.length - 1].time;
    var mins = (+lastT.slice(0, 2) * 60 + +lastT.slice(3)) - (+first.slice(0, 2) * 60 + +first.slice(3));
    var hours = Math.max(1, Math.round(mins / 60));
    $('#dayTitle').innerHTML = DAY.count + ' photographs.<br><em>' + word(hours, true) + '</em> ' + plural(hours, 'hour') + '.';
    h0 = +first.slice(0, 2); h1 = Math.max(h0 + 1, +lastT.slice(0, 2) + 1);
    var labels = [];
    for (var i = 0; i < 4; i++) labels.push(pad2(Math.round(h0 + (h1 - h0) * i / 3)) + ':00');
    $('#dayRailWrap').insertAdjacentHTML('beforeend', labels.map(function (l) { return '<span>' + l + '</span>'; }).join(''));
    dayImg.src = frames[0].url; dayClock.textContent = first;
  })();
  var preloaded = false, curFrame = -1;
  function preloadDay() {
    if (preloaded) return; preloaded = true;
    frames.forEach(function (f) { var im = new Image(); im.onload = function () { f.ok = true; }; im.src = f.url; });
  }
  function setDay(p) {
    if (!frames.length) return;
    var i = Math.min(frames.length - 1, Math.max(0, Math.floor(p * frames.length)));
    if (i === curFrame) return;
    var j = i;
    while (j > 0 && !frames[j].ok && preloaded) j--;
    if (!frames[j].ok && preloaded) j = i;
    curFrame = i;
    dayImg.src = frames[j].url;
    dayClock.textContent = frames[i].time;
    var col = colorOf[frames[i].id]; if (col) daySky.style.backgroundColor = col;
    var hh = +frames[i].time.slice(0, 2) + (+frames[i].time.slice(3, 5)) / 60;
    dayRail.style.transform = 'scaleX(' + Math.max(0, Math.min(1, (hh - h0) / (h1 - h0))) + ')';
  }

  /* =====================================================
     Archive: draggable field
     ===================================================== */
  var arc = $('#archive'), view = $('#arcView'), field = $('#arcField');
  var list = [], pos = { x: 0, y: 0 }, bounds = { minX: 0, minY: 0 }, io = null, curFilter = 'all';
  var cityName = function (id) { return CITY[id] ? CITY[id].name : id; };
  function layoutArchive(filter) {
    curFilter = filter;
    list = A.photos.filter(function (p) { return filter === 'all' || p[0] === filter; });
    var vw = view.clientWidth, vh = view.clientHeight;
    var tw = vw < 700 ? 132 : 210, gap = vw < 700 ? 10 : 18;
    var cols = Math.max(4, Math.round(Math.sqrt(list.length * (filter === 'all' ? 1.9 : 2.4))));
    var heights = []; for (var c = 0; c < cols; c++) heights.push(c % 2 ? tw * .45 : 0);
    var html = '';
    list.forEach(function (p, k) {
      var col = heights.indexOf(Math.min.apply(null, heights));
      var th = p[4] ? Math.round(tw * .68) : Math.round(tw * 1.34);
      var x = col * (tw + gap), y = heights[col];
      heights[col] += th + gap;
      html += '<div class="tile" role="button" tabindex="0" data-k="' + k + '" style="left:' + x + 'px;top:' + y + 'px;width:' + tw + 'px;height:' + th + 'px;background:' + p[5] + '">' +
        '<img data-src="' + src(p[0] + '/' + p[1] + '/' + p[2], 640) + '" alt="' + esc(cityName(p[1])) + ', ' + p[3].slice(0, 10) + '"><span>' + esc(cityName(p[1])) + ' · ' + p[3].slice(11, 16) + '</span></div>';
    });
    var Wd = cols * (tw + gap) - gap, H = Math.max.apply(null, heights) - gap;
    field.innerHTML = html;
    field.style.width = Wd + 'px'; field.style.height = H + 'px';
    bounds.minX = Math.min(0, vw - Wd - 40); bounds.minY = Math.min(0, vh - H - 40);
    pos.x = Math.min(40, Math.max(bounds.minX, Math.round((vw - Wd) / 2)));
    pos.y = Math.min(40, Math.max(bounds.minY, Math.round((vh - H) / 2)));
    if (fine) applyPos(); else { field.style.transform = 'none'; view.scrollLeft = -pos.x; view.scrollTop = -pos.y; }
    observeTiles();
  }
  function applyPos() { field.style.transform = 'translate3d(' + pos.x + 'px,' + pos.y + 'px,0)'; }
  function observeTiles() {
    if (io) io.disconnect();
    io = new IntersectionObserver(function (es) {
      es.forEach(function (e) {
        if (!e.isIntersecting) return;
        var t = e.target, im = $('img', t);
        if (im.getAttribute('data-src')) { im.src = im.getAttribute('data-src'); im.removeAttribute('data-src'); }
        t.classList.add('in'); io.unobserve(t);
      });
    }, { root: view, rootMargin: '300px' });
    $$('.tile', field).forEach(function (t) { io.observe(t); });
  }
  if (fine) {
    var drag = null, vel = { x: 0, y: 0 }, raf = null;
    var clampP = function () {
      pos.x = Math.min(40, Math.max(bounds.minX, pos.x));
      pos.y = Math.min(40, Math.max(bounds.minY, pos.y));
    };
    view.addEventListener('pointerdown', function (e) {
      if (e.button !== 0) return;
      cancelAnimationFrame(raf);
      drag = { x: e.clientX, y: e.clientY, sx: e.clientX, sy: e.clientY, t: performance.now(), moved: false };
      view.setPointerCapture(e.pointerId);
    });
    view.addEventListener('pointermove', function (e) {
      if (!drag) return;
      var dx = e.clientX - drag.x, dy = e.clientY - drag.y, now = performance.now(), dt = Math.max(1, now - drag.t);
      if (Math.abs(e.clientX - drag.sx) + Math.abs(e.clientY - drag.sy) > 6) { drag.moved = true; arc.classList.add('dragging'); }
      pos.x += dx; pos.y += dy; clampP(); applyPos();
      vel.x = dx / dt * 16; vel.y = dy / dt * 16;
      drag.x = e.clientX; drag.y = e.clientY; drag.t = now;
    });
    view.addEventListener('pointerup', function (e) {
      if (!drag) return;
      var wasMoved = drag.moved; drag = null;
      arc.classList.remove('dragging');
      if (!wasMoved) {
        var under = document.elementFromPoint(e.clientX, e.clientY);
        var t = under && under.closest('.tile'); if (t) W.lightbox(list, +t.getAttribute('data-k'));
        return;
      }
      (function glide() {
        vel.x *= .93; vel.y *= .93;
        pos.x += vel.x; pos.y += vel.y; clampP(); applyPos();
        if (Math.abs(vel.x) + Math.abs(vel.y) > .3) raf = requestAnimationFrame(glide);
      })();
    });
    view.addEventListener('pointercancel', function () { drag = null; arc.classList.remove('dragging'); });
  }
  field.addEventListener('click', function (e) {
    e.preventDefault(); e.stopPropagation();
    if (fine) return;
    var t = e.target.closest('.tile'); if (t) W.lightbox(list, +t.getAttribute('data-k'));
  });
  field.addEventListener('keydown', function (e) {   // tiles are focusable buttons: Enter / Space opens the photo
    if (e.key !== 'Enter' && e.key !== ' ') return;
    var t = e.target.closest && e.target.closest('.tile'); if (!t) return;
    e.preventDefault(); W.lightbox(list, +t.getAttribute('data-k'));
  });
  $('#arcFilters').addEventListener('click', function (e) {
    var b = e.target.closest('.chip'); if (!b) return;
    $$('.chip').forEach(function (x) { x.classList.toggle('is-on', x === b); });
    layoutArchive(b.getAttribute('data-f'));
  });
  var archiveBuilt = false;
  function buildArchiveOnce() { if (archiveBuilt) return; archiveBuilt = true; layoutArchive('all'); }
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (es, o) { if (es[0].isIntersecting) { buildArchiveOnce(); o.disconnect(); } }, { rootMargin: '600px' }).observe(arc);
  } else buildArchiveOnce();
  var aT;
  window.addEventListener('resize', function () { clearTimeout(aT); aT = setTimeout(function () { if (archiveBuilt) layoutArchive(curFilter); }, 250); });

  /* =====================================================
     Field notes
     ===================================================== */
  var nScenes = $$('.ns'), nItems = $$('.note'), nCur = 0;
  function showNote(i) {
    if (i === nCur || !nScenes[i]) return;
    var prev = nScenes[nCur], next = nScenes[i], dir = i > nCur ? 1 : -1;
    nCur = i;
    nItems.forEach(function (n, k) { n.classList.toggle('is-on', k === i); });
    $('#nIdx').textContent = pad2(i + 1);
    if (!hasGsap || reduce) {
      nScenes.forEach(function (s, k) { s.classList.toggle('is-on', k === i); s.style.clipPath = k === i ? 'inset(0 0 0 0)' : ''; });
      return;
    }
    nScenes.forEach(function (s) { if (s !== prev && s !== next) { gsap.set(s, { clipPath: 'inset(100% 0 0 0)', zIndex: 1 }); s.classList.remove('is-on'); } });
    var im = $('img', next);
    gsap.killTweensOf([next, im]);
    gsap.set(next, { zIndex: 3, clipPath: dir > 0 ? 'inset(100% 0 0 0)' : 'inset(0 0 100% 0)' });
    next.classList.add('is-on');
    gsap.to(next, { clipPath: 'inset(0% 0 0% 0)', duration: 1.1, ease: 'power4.inOut', onComplete: function () {
      gsap.set(prev, { clipPath: 'inset(100% 0 0 0)', zIndex: 1 }); prev.classList.remove('is-on'); gsap.set(next, { zIndex: 2 });
    } });
    gsap.fromTo(im, { scale: 1.25 }, { scale: 1.08, duration: 1.8, ease: 'power3.out' });
  }

  var pass = $('.pass');
  if (pass && fine && hasGsap && !reduce) {
    pass.addEventListener('mousemove', function (e) {
      var r = pass.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
      gsap.to(pass, { rotateY: x * 14, rotateX: -y * 14, transformPerspective: 900, duration: .6, ease: 'power3.out' });
    });
    pass.addEventListener('mouseleave', function () { gsap.to(pass, { rotateX: 0, rotateY: 0, duration: 1, ease: 'elastic.out(1,.5)' }); });
  }

  /* =====================================================
     Static fallback (reduced motion / no libraries)
     ===================================================== */
  if (!hasGsap || reduce) {
    var l = $('#loader'); if (l) l.remove();
    W.arrive();
    preloadDay();
    if ('IntersectionObserver' in window) {
      var nio = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) showNote(nItems.indexOf(e.target)); }); }, { rootMargin: '-45% 0px -45% 0px' });
      nItems.forEach(function (n) { nio.observe(n); });
    }
    setDay(.98);
    return;
  }

  /* =====================================================
     Scroll scenes
     ===================================================== */
  function scenes() {
    var mm = gsap.matchMedia();
    gsap.to('#barProg', { scaleX: 1, ease: 'none', scrollTrigger: { start: 0, end: 'max', scrub: .3 } });

    var heroTl = null;
    (function () {
      var words = $$('.hx__words');
      var spanL = $('.hx__mask .hx__words span:last-child');
      var wr = $('.hx__mask .hx__words').getBoundingClientRect();
      var range = document.createRange(); range.setStart(spanL.firstChild, 0); range.setEnd(spanL.firstChild, 1);
      var r = range.getBoundingClientRect();
      var ox = (r.left - wr.left) + r.width * .2, oy = (r.top - wr.top) + r.height * .5;
      words.forEach(function (w) { w.style.transformOrigin = ox + 'px ' + oy + 'px'; });
      heroTl = gsap.timeline({ scrollTrigger: { trigger: '.hx', start: 'top top', end: 'bottom bottom', scrub: 1 } });
      heroTl
        .to(words, { scale: 26, ease: 'power3.in', duration: .62 }, 0)
        .to('.hx__img img', { scale: 1.02, ease: 'none', duration: 1 }, 0)
        .to('.hx__img img', { filter: 'brightness(.95) contrast(1.06) saturate(1.05)', ease: 'none', duration: .3 }, .4)
        .to(['.hx__top', '.hx__hint'], { opacity: 0, duration: .1 }, 0)
        .to('.hx__stroke', { opacity: 0, duration: .25 }, .05)
        .to('.hx__mask', { opacity: 0, duration: .18, ease: 'none' }, .46)
        .to('.hx__copy', { autoAlpha: 1, duration: .2 }, .68)
        .from('.hx__copy > *', { y: 60, stagger: .04, duration: .22, ease: 'power3.out' }, .68);
    })();

    ScrollTrigger.create({ trigger: '.route', start: 'top top', end: 'bottom bottom', scrub: true,
      onUpdate: function (s) { var p = Math.min(1, s.progress / .85); route.last = p; if (route.ready) route.setProgress(p); } });
    gsap.from('.route__info > *', { y: 50, opacity: 0, stagger: .1, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: '.route', start: 'top 60%' } });

    mm.add('(min-width: 861px)', function () {
      var chap = $('.chap'), track = $('.chap__track');
      chap.classList.add('is-h');
      var dist = function () { return track.scrollWidth - window.innerWidth; };
      var tween = gsap.to(track, { x: function () { return -dist(); }, ease: 'none',
        scrollTrigger: { trigger: chap, start: 'top top', end: function () { return '+=' + dist(); }, pin: true, scrub: 1, invalidateOnRefresh: true, anticipatePin: 1,
          onUpdate: function (s) { gsap.set('#chapProg', { scaleX: s.progress }); } } });
      $$('.ch').forEach(function (c) {
        gsap.fromTo($('.ch__photo img', c), { xPercent: -7 }, { xPercent: 7, ease: 'none',
          scrollTrigger: { trigger: c, containerAnimation: tween, start: 'left right', end: 'right left', scrub: true } });
        gsap.fromTo($('.ch__ghost', c), { xPercent: -30 }, { xPercent: -70, ease: 'none',
          scrollTrigger: { trigger: c, containerAnimation: tween, start: 'left right', end: 'right left', scrub: true } });
        gsap.from($$('.ch__info > *', c), { y: 70, opacity: 0, stagger: .08, duration: 1, ease: 'power3.out',
          scrollTrigger: { trigger: c, containerAnimation: tween, start: 'left 65%', toggleActions: 'play none none reverse' } });
        gsap.from($('.ch__photo', c), { clipPath: 'inset(12% 12% 12% 12%)', ease: 'none',
          scrollTrigger: { trigger: c, containerAnimation: tween, start: 'left right', end: 'left 30%', scrub: true } });
      });
      return function () { chap.classList.remove('is-h'); gsap.set(track, { x: 0 }); };
    });
    mm.add('(max-width: 860px)', function () {
      $$('.ch').forEach(function (c) {
        gsap.fromTo($('.ch__photo img', c), { yPercent: -5 }, { yPercent: 5, ease: 'none', scrollTrigger: { trigger: c, start: 'top bottom', end: 'bottom top', scrub: true } });
        gsap.from($$('.ch__info > *', c), { y: 40, opacity: 0, stagger: .08, duration: .9, ease: 'power3.out', scrollTrigger: { trigger: $('.ch__info', c), start: 'top 85%' } });
      });
    });

    gsap.from('.guide__head > *', { y: 50, opacity: 0, stagger: .1, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: '.guide', start: 'top 75%' } });
    gsap.from('.guide__hero', { clipPath: 'inset(0 0 100% 0)', duration: 1.3, ease: 'power4.out', scrollTrigger: { trigger: '.guide__body', start: 'top 80%' } });
    gsap.from('#guideCards', { y: 60, opacity: 0, duration: 1.1, ease: 'power3.out', scrollTrigger: { trigger: '.guide__body', start: 'top 80%' } });

    if (frames.length) {
      ScrollTrigger.create({ trigger: '.day', start: 'top bottom+=1200', once: true, onEnter: preloadDay });
      ScrollTrigger.create({ trigger: '.day', start: 'top top', end: 'bottom bottom', scrub: true, onUpdate: function (s) { setDay(Math.min(1, s.progress / .9)); } });
      gsap.from('.day__text > *', { y: 50, opacity: 0, stagger: .1, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: '.day', start: 'top 55%' } });
      gsap.from('.day__frame', { scale: .85, opacity: 0, duration: 1.2, ease: 'power3.out', scrollTrigger: { trigger: '.day', start: 'top 55%' } });
    }

    gsap.from('.notes__head > *', { y: 60, opacity: 0, stagger: .12, duration: 1.1, ease: 'power3.out', scrollTrigger: { trigger: '.notes__head', start: 'top 85%' } });
    nItems.forEach(function (n, i) {
      ScrollTrigger.create({ trigger: n, start: 'top 55%', end: 'bottom 55%', onToggle: function (s) { if (s.isActive) showNote(i); } });
    });

    gsap.from('.arc__head > *', { y: 50, opacity: 0, stagger: .1, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: '.arc', start: 'top 75%' } });
    gsap.from('.com__intro > *', { y: 50, opacity: 0, stagger: .1, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: '.com', start: 'top 70%' } });
    gsap.from('.pass', { y: 90, rotate: -6, opacity: 0, duration: 1.3, ease: 'power3.out', scrollTrigger: { trigger: '.com__grid', start: 'top 80%' } });
    gsap.from('.feat li', { x: 40, opacity: 0, stagger: .12, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: '.feat', start: 'top 80%' } });
    gsap.fromTo('.fin__img img', { yPercent: -6 }, { yPercent: 6, ease: 'none', scrollTrigger: { trigger: '.fin', start: 'top bottom', end: 'bottom top', scrub: true } });
    gsap.from('.fin__title span', { yPercent: 100, opacity: 0, stagger: .12, duration: 1.3, ease: 'power4.out', scrollTrigger: { trigger: '.fin', start: 'top 55%' } });
    gsap.from(['.fin__inner .eyebrow', '.fin__sub', '.fin .btn'], { y: 30, opacity: 0, stagger: .1, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: '.fin', start: 'top 50%' } });

    // "Start the journey again": scrolling the whole page back up replays the hero's 26x zoom and the browser
    // leaves broken tiles on screen. Fade out, jump to the top with the hero reset, fade back in.
    var again = $('.fin .btn[href="#top"]');
    if (again) again.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();
      if (again.getAttribute('data-busy')) return;
      again.setAttribute('data-busy', '1');
      gsap.to('main', { opacity: 0, duration: .45, ease: 'power2.in', onComplete: function () {
        if (heroTl) heroTl.progress(0);
        if (W.lenis) W.lenis.scrollTo(0, { immediate: true, force: true }); else window.scrollTo(0, 0);
        ScrollTrigger.update();
        if (heroTl) heroTl.progress(0);
        requestAnimationFrame(function () {
          gsap.to('main', { opacity: 1, duration: .8, ease: 'power2.out', clearProps: 'opacity', onComplete: function () { again.removeAttribute('data-busy'); } });
        });
      } });
    });

    // jump to a #hash we arrived with (e.g. index.php#archive from another page)
    if (location.hash && $(location.hash)) setTimeout(function () { W.goTo(location.hash); }, 300);
  }

  function heroIntro() {
    return gsap.timeline()
      .from('.hx__words', { yPercent: 18, opacity: 0, duration: 1.6, ease: 'power4.out' })
      .from(['.hx__top', '.hx__hint', '.bar'], { opacity: 0, duration: 1 }, '-=1');
  }

  /* =====================================================
     Loader (first visit of the session) or curtain (coming from another page)
     ===================================================== */
  var loader = $('#loader');
  var fontsReady = document.fonts ? document.fonts.ready : Promise.resolve();
  if (!W.firstVisit) {
    loader.remove();
    fontsReady.then(function () { scenes(); ScrollTrigger.refresh(); W.arrive(); heroIntro(); });
    return;
  }
  W.store.set('wa-loaded', '1');
  W.store.del('wa-trans'); root.classList.remove('is-arriving');

  var lPath = $('#loaderPath'), lNum = $('#loaderNum');
  var Lp = lPath.getTotalLength();
  lPath.style.strokeDasharray = Lp; lPath.style.strokeDashoffset = Lp;
  var lDots = $$('#loaderSvg circle'), lNames = $$('#loaderNames span');
  var heroImg = $('#heroImg');
  var o = { v: 0 }, imgReady = heroImg.complete, minDone = false, done = false;
  if (!imgReady) { heroImg.addEventListener('load', function () { imgReady = true; maybe(); }); heroImg.addEventListener('error', function () { imgReady = true; maybe(); }); }
  gsap.to(o, { v: 1, duration: 1.6 + Math.min(1.2, nCountries * .15), ease: 'power2.inOut', onUpdate: function () {
    lPath.style.strokeDashoffset = Lp * (1 - o.v); lNum.textContent = Math.round(o.v * 100);
    var reached = lDots.length > 1 ? Math.floor(o.v * (lDots.length - 1) + .02) : (o.v > .98 ? 0 : -1);
    lDots.forEach(function (c, i) { c.classList.toggle('on', i <= reached); });
    lNames.forEach(function (s, i) { s.classList.toggle('on', i <= reached); });
  }, onComplete: function () { minDone = true; maybe(); } });
  setTimeout(function () { imgReady = true; minDone = true; maybe(); }, 7000);
  function maybe() {
    if (done || !imgReady || !minDone) return;
    done = true;
    fontsReady.then(function () {
      scenes();
      ScrollTrigger.refresh();
      gsap.timeline({ onComplete: function () { loader.remove(); } })
        .to('.loader > *', { opacity: 0, y: -20, duration: .5, stagger: .05 })
        .to(loader, { clipPath: 'inset(0 0 100% 0)', duration: 1.1, ease: 'power4.inOut' })
        .add(heroIntro(), '-=.6');
    });
  }
  window.addEventListener('load', function () { if (done) ScrollTrigger.refresh(); });
})();
