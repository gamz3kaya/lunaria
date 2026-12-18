<?php
/** @var array $atlas  payload for window.ATLAS   @var array $scripts  extra page scripts   @var bool $maps  load d3/topojson */
$atlas   = $atlas ?? atlas_payload(false, false);
$scripts = $scripts ?? [];
$maps    = $maps ?? false;
?>
<footer class="foot">
  <span>&copy; <?= date('Y') ?> <?= e($CONFIG['site_name']) ?></span>
  <span>All photographs taken by the author</span>
  <a href="#top" data-cursor="Top">Back to top &uarr;</a>
</footer>

<div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Photograph" hidden>
  <button class="lb__close" id="lbClose" aria-label="Close" data-cursor="Close">&times;</button>
  <button class="lb__nav lb__prev" id="lbPrev" aria-label="Previous photograph">&larr;</button>
  <figure class="lb__fig">
    <img id="lbImg" alt=""><figcaption id="lbCap"></figcaption>
    <div class="lb__social" id="lbSocial" hidden>
      <button type="button" class="lb__act" id="lbLike" aria-pressed="false" data-cursor="Like">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg>
        <span><b id="lbLikeN">0</b> <span id="lbLikeW">likes</span></span>
      </button>
      <button type="button" class="lb__act" id="lbCmBtn" aria-expanded="false" aria-controls="lbDrawer" data-cursor="Comments">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg>
        <span><b id="lbCmN">0</b> <span id="lbCmW">comments</span></span>
      </button>
    </div>
  </figure>
  <button class="lb__nav lb__next" id="lbNext" aria-label="Next photograph">&rarr;</button>
  <aside class="lb__drawer" id="lbDrawer" aria-label="Comments on this photograph" hidden>
    <header><h3>Comments</h3><button type="button" id="lbDrawerClose" aria-label="Close comments">&times;</button></header>
    <ul class="lb__list" id="lbCmList"></ul>
    <p class="lb__empty" id="lbCmEmpty" hidden>No comments yet. Be the first to say something about this photograph.</p>
    <form class="lb__form" id="lbForm" hidden>
      <textarea id="lbBody" rows="3" maxlength="1000" placeholder="Write a comment…" aria-label="Your comment"></textarea>
      <button type="submit" class="lb__post">Post comment</button>
    </form>
    <p class="lb__login" id="lbLogin" hidden><a href="login.php">Sign in</a> or <a href="register.php">create a free account</a> to like and comment.</p>
  </aside>
</div>

<script>window.ATLAS=<?= json_encode($atlas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js"></script>
<?php if ($maps): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/d3/7.9.0/d3.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/topojson/3.0.2/topojson.min.js"></script>
<?php endif ?>
<script src="assets/site.js"></script>
<script src="assets/photos.js"></script>
<?php foreach ($scripts as $s): ?><script src="assets/<?= e($s) ?>"></script>
<?php endforeach ?>
</body>
</html>
