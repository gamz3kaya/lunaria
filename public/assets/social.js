/* Lunaria — social actions. Forms posting to api.php are upgraded to instant, in-place updates.
   Without this script everything still works through normal form submits and redirects. */
(function () {
  'use strict';
  var W = window.WA, $ = W.$, $$ = W.$$;
  var anim = W.hasGsap && !W.reduce;

  function toast(msg, type) {
    var t = document.createElement('div');
    t.className = 'toast toast--' + (type || 'ok'); t.setAttribute('role', 'status'); t.textContent = msg;
    document.body.appendChild(t);
    if (anim) gsap.fromTo(t, { y: 30, opacity: 0 }, { y: 0, opacity: 1, duration: .5, ease: 'power3.out' });
    setTimeout(function () {
      if (anim) gsap.to(t, { y: 20, opacity: 0, duration: .4, onComplete: function () { t.remove(); } }); else t.remove();
    }, 2800);
  }

  function send(form) {
    // getAttribute, not form.action: the form has an <input name="action"> that shadows the property
    return fetch(form.getAttribute('action'), {
      method: 'POST', body: new FormData(form), credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' }
    }).then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Something went wrong.' }; }); });
  }

  var plural = function (n, one, many) { return n === 1 ? one : many; };
  function setCommentCount(n) {
    $$('[data-comment-count]').forEach(function (c) { c.textContent = n; });
    $$('[data-comment-noun]').forEach(function (c) { c.textContent = plural(n, 'comment', 'comments'); });
  }

  document.addEventListener('submit', function (e) {
    var form = e.target.closest && e.target.closest('form[data-api]');
    if (!form || !window.fetch) return;            // no JS support: let the browser submit normally
    e.preventDefault();
    var kind = form.getAttribute('data-api');
    var btn = form.querySelector('button[type=submit]');
    if (btn) btn.disabled = true;

    send(form).then(function (res) {
      if (btn) btn.disabled = false;
      if (res.error === 'login') { location.href = res.login; return; }
      if (!res.ok) { toast(res.message || 'Something went wrong.', 'error'); return; }

      if (kind === 'like') {
        btn.classList.toggle('is-on', res.liked); btn.setAttribute('aria-pressed', res.liked);
        $('[data-count]', form).textContent = res.count; $('[data-noun]', form).textContent = plural(res.count, 'like', 'likes');
        if (anim && res.liked) gsap.fromTo($('svg', btn), { scale: .6 }, { scale: 1, duration: .7, ease: 'elastic.out(1,.4)' });
      } else if (kind === 'save') {
        btn.classList.toggle('is-on', res.saved); btn.setAttribute('aria-pressed', res.saved);
        var st = $('[data-state]', btn); if (st) st.textContent = res.saved ? 'Saved' : (btn.classList.contains('act__btn--compact') ? 'Save' : 'Save');
        toast(res.message);
      } else if (kind === 'follow') {
        btn.classList.toggle('is-on', res.following); btn.classList.toggle('btn--solid', !res.following);
        $('[data-state]', btn).textContent = res.following ? 'Following' : 'Follow';
        $$('[data-followers]').forEach(function (n) { n.textContent = res.followers; });
        toast(res.message);
      } else if (kind === 'comment') {
        var list = $('#commentList');
        list.insertAdjacentHTML('beforeend', res.html);
        form.reset(); var empty = $('#commentEmpty'); if (empty) empty.hidden = true;
        setCommentCount(res.count);
        var last = list.lastElementChild; if (anim && last) gsap.from(last, { y: 24, opacity: 0, duration: .6, ease: 'power3.out' });
      } else if (kind === 'uncomment') {
        var li = form.closest('.cm');
        var done = function () {
          li.remove();
          var n = $$('#commentList .cm').length;
          setCommentCount(n);
          var empty = $('#commentEmpty'); if (empty) empty.hidden = n > 0;
        };
        if (anim) gsap.to(li, { opacity: 0, x: 30, duration: .35, onComplete: done }); else done();
        toast(res.message);
      }
    }).catch(function () { if (btn) btn.disabled = false; toast('Connection problem. Please try again.', 'error'); });
  });

  // confirm before deleting a comment (also without JS: handled by the form's data-confirm)
  document.addEventListener('submit', function (e) {
    var f = e.target.closest && e.target.closest('form[data-api="uncomment"]');
    if (f && !confirm('Delete this comment?')) { e.preventDefault(); e.stopImmediatePropagation(); }
  }, true);

  // share: native share sheet on phones, otherwise copy the link
  var share = $('#shareBtn');
  if (share) share.addEventListener('click', function () {
    var url = new URL(share.getAttribute('data-url'), location.href).href;
    if (navigator.share) { navigator.share({ title: document.title, url: url }).catch(function () {}); return; }
    var done = function () { var s = $('[data-state]', share); s.textContent = 'Link copied'; setTimeout(function () { s.textContent = 'Share'; }, 2000); };
    if (navigator.clipboard) navigator.clipboard.writeText(url).then(done); else { prompt('Copy this link:', url); }
  });
})();
