<?php
/** Split layout for the sign-in / sign-up pages.
 *  @var string $title  @var string $heading  @var string $sub  @var callable $form  */
$cities = array_values(atlas_cities());
$pick   = $cities ? $cities[random_int(0, count($cities) - 1)] : null;
$lm     = $pick && $pick['landmarks'] ? $pick['landmarks'][random_int(0, count($pick['landmarks']) - 1)] : null;
$photo  = $lm['photo'] ?? ($pick['cover'] ?? null);
view('layout/head', ['title' => $title . ' · Lunaria', 'page' => 'auth', 'desc' => $sub]);
?>
<main id="top" class="auth">
  <aside class="auth__visual" aria-hidden="true">
    <img src="<?= e(media($photo, 1280)) ?>" alt="">
    <?php if ($pick): ?>
      <p class="auth__caption"><span class="eyebrow"><?= e($lm['name'] ?? $pick['name']) ?></span><?= e($pick['name']) ?>, <?= e(atlas_country($pick['country'])['name']) ?></p>
    <?php endif ?>
  </aside>
  <section class="auth__panel">
    <div class="auth__box">
      <p class="eyebrow"><?= e($eyebrow ?? 'Lunaria') ?></p>
      <h1 class="auth__title"><?= $heading ?></h1>
      <p class="auth__sub"><?= e($sub) ?></p>
      <?php foreach (flashes() as [$type, $msg]): ?>
        <p class="alert alert--<?= e($type) ?>" role="status"><?= e($msg) ?></p>
      <?php endforeach ?>
      <?php $form(); ?>
    </div>
  </section>
</main>
<?php view('layout/foot', ['scripts' => ['pages.js']]);
