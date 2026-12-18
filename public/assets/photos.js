/* Lunaria — likes and comments on the author's photographs, inside the shared lightbox.
   site.js announces the photograph on screen with the "lb:photo" event (id = "country/city/file"). */
(function () {
  'use strict';
  var W = window.WA;
  if (!W || !document.getElementById('lbSocial')) return;
  var $ = W.$, esc = W.esc;

  var bar = $('#lbSocial'), likeBtn = $('#lbLike'), cmBtn = $('#lbCmBtn'), drawer = $('#lbDrawer');
  var list = $('#lbCmList'), empty = $('#lbCmEmpty'), form = $('#lbForm'), body = $('#lbBody'), login = $('#lbLogin');
  var cur = null, info = null, drawerOpen = false;

  function plural(n, one, many) { return n === 1 ? one : many; }
  function here() { return location.pathname.split('/').pop() + location.search; }
  function toast(msg) {
    var t = document.createElement('div');
    t.className = 'lb__toast'; t.setAttribute('role', 'status'); t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 3200);
  }

  function renderComment(c) {
    var av = c.avatar ? '<img src="' + esc(c.avatar) + '" alt="">' : esc(c.initials);
    return '<li class="lbc" data-id="' + c.id + '">' +
      '<a class="lbc__av" href="profile.php?u=' + encodeURIComponent(c.username) + '" tabindex="-1" aria-hidden="true">' + av + '</a>' +
      '<div class="lbc__main"><p class="lbc__head"><a href="profile.php?u=' + encodeURIComponent(c.username) + '"><b>' + esc(c.name) + '</b></a> <time>' + esc(c.time) + '</time></p>' +
      '<p class="lbc__body">' + esc(c.body).replace(/\n/g, '<br>') + '</p></div>' +
      (c.mine ? '<button type="button" class="lbc__x" data-del="' + c.id + '" aria-label="Delete comment" title="Delete comment">&times;</button>' : '') +
      '</li>';
  }

  function render() {
    if (!info) return;
    $('#lbLikeN').textContent = info.likes; $('#lbLikeW').textContent = plural(info.likes, 'like', 'likes');
    likeBtn.classList.toggle('is-on', !!info.liked); likeBtn.setAttribute('aria-pressed', !!info.liked);
    $('#lbCmN').textContent = info.comments.length; $('#lbCmW').textContent = plural(info.comments.length, 'comment', 'comments');
    list.innerHTML = info.comments.map(renderComment).join('');
    empty.hidden = info.comments.length > 0;
    form.hidden = !info.loggedIn; login.hidden = !!info.loggedIn;
    var next = encodeURIComponent(here());
    $$a(login).forEach(function (a) { a.href = (a.textContent.indexOf('Sign') === 0 ? 'login.php' : 'register.php') + '?next=' + next; });
  }
  function $$a(el) { return Array.prototype.slice.call(el.querySelectorAll('a')); }

  function setDrawer(open) {
    drawerOpen = open;
    drawer.hidden = !open;
    cmBtn.setAttribute('aria-expanded', open);
    document.getElementById('lb').classList.toggle('has-drawer', open);
    if (open) list.scrollTop = list.scrollHeight;
  }

  function load(id) {
    info = null;
    fetch('api.php?action=photo_info&id=' + encodeURIComponent(id), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (res) {
        if (id !== cur) return;                       // the viewer moved on to another photograph
        if (!res || !res.ok) { bar.hidden = true; return; }
        info = res; render(); bar.hidden = false;
      })
      .catch(function () { if (id === cur) bar.hidden = true; });
  }

  function post(fields) {
    var fd = new FormData();
    Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
    fd.append('csrf', info.csrf); fd.append('back', here());
    return fetch('api.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Something went wrong.' }; }); });
  }

  document.addEventListener('lb:photo', function (e) {
    cur = e.detail.id;
    if (!cur) { bar.hidden = true; setDrawer(false); return; }
    bar.hidden = true;                                // shown again once the data has arrived
    load(cur);
  });
  document.addEventListener('lb:close', function () { cur = null; info = null; setDrawer(false); });

  likeBtn.addEventListener('click', function () {
    if (!info) return;
    if (!info.loggedIn) { location.href = 'login.php?next=' + encodeURIComponent(here()); return; }
    var id = cur;
    post({ action: 'photo_like', photo: id }).then(function (res) {
      if (id !== cur) return;
      if (!res.ok) { toast(res.message || 'Something went wrong.'); return; }
      info.liked = res.liked; info.likes = res.count; render();
      if (W.hasGsap && !W.reduce && res.liked) gsap.fromTo(likeBtn.querySelector('svg'), { scale: .6 }, { scale: 1, duration: .7, ease: 'elastic.out(1,.4)' });
    });
  });

  cmBtn.addEventListener('click', function () { setDrawer(!drawerOpen); if (drawerOpen && info && info.loggedIn) body.focus(); });
  $('#lbDrawerClose').addEventListener('click', function () { setDrawer(false); });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!info || !info.loggedIn) return;
    var text = body.value.trim(), id = cur, btn = form.querySelector('button');
    if (!text) { body.focus(); return; }
    btn.disabled = true;
    post({ action: 'photo_comment', photo: id, body: text }).then(function (res) {
      btn.disabled = false;
      if (id !== cur) return;
      if (!res.ok) { toast(res.message || 'Something went wrong.'); return; }
      info.likes = res.likes; info.liked = res.liked; info.comments = res.comments; body.value = ''; render();
      list.scrollTop = list.scrollHeight;
    }).catch(function () { btn.disabled = false; toast('Connection problem. Please try again.'); });
  });

  list.addEventListener('click', function (e) {
    var b = e.target.closest('[data-del]');
    if (!b || !info || !confirm('Delete this comment?')) return;
    var id = cur, cid = b.getAttribute('data-del');
    post({ action: 'photo_uncomment', comment: cid }).then(function (res) {
      if (id !== cur) return;
      if (!res.ok) { toast(res.message || 'Something went wrong.'); return; }
      info.comments = info.comments.filter(function (c) { return String(c.id) !== cid; }); render();
    });
  });

  // Escape closes the comments first, then the lightbox (site.js handles the second step)
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && drawerOpen && document.activeElement && document.activeElement.id === 'lbBody') { e.stopPropagation(); setDrawer(false); }
  }, true);
})();
