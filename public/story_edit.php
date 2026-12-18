<?php
require __DIR__ . '/../app/bootstrap.php';

$me    = require_login();
$world = world_countries();
$id    = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$story = null;
if ($id) {
    $story = story_get($id);
    if (!$story || (int) $story['user_id'] !== (int) $me['id']) not_found('story');   // never reveal other people's drafts
}

$err = [];
$old = $story ?? ['title' => '', 'subtitle' => '', 'body' => '', 'country_iso' => '', 'city' => '', 'travel_start' => '', 'travel_end' => '', 'tips' => [], 'photos' => [], 'cover_id' => null, 'status' => 'draft'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    /* ---------- delete ---------- */
    if (($_POST['action'] ?? '') === 'delete' && $story) {
        story_delete((int) $story['id']);
        flash('ok', 'Your story has been deleted.');
        redirect('profile.php?u=' . urlencode($me['username']));
    }

    $publish = isset($_POST['publish']);
    $in = [
        'title'        => trim(preg_replace('~\s+~u', ' ', (string) ($_POST['title'] ?? ''))),
        'subtitle'     => trim(preg_replace('~\s+~u', ' ', (string) ($_POST['subtitle'] ?? ''))),
        'body'         => trim(str_replace("\r", '', (string) ($_POST['body'] ?? ''))),
        'country_iso'  => (string) ($_POST['country_iso'] ?? ''),
        'city'         => trim((string) ($_POST['city'] ?? '')),
        'travel_start' => (string) ($_POST['travel_start'] ?? ''),
        'travel_end'   => (string) ($_POST['travel_end'] ?? ''),
        'tips'         => array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', (string) ($_POST['tips'] ?? '')))))),
    ];
    $old = array_merge($old, $in);

    if (mb_strlen($in['title']) < 3 || mb_strlen($in['title']) > 120) $err['title'] = 'Give your story a title (3–120 characters).';
    if (mb_strlen($in['subtitle']) > 200) $err['subtitle'] = 'Keep the subtitle under 200 characters.';
    if (mb_strlen($in['body']) > 20000) $err['body'] = 'The story is too long (max. 20,000 characters).';
    if ($in['country_iso'] !== '' && !isset($world[$in['country_iso']])) $err['country_iso'] = 'Please choose a country from the list.';
    if (mb_strlen($in['city']) > 80) $err['city'] = 'That city name is too long.';
    $date = fn($d) => $d === '' || (preg_match('~^\d{4}-\d{2}-\d{2}$~', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4)));
    if (!$date($in['travel_start']) || !$date($in['travel_end'])) $err['dates'] = 'Please use valid dates.';
    elseif ($in['travel_start'] && $in['travel_end'] && $in['travel_end'] < $in['travel_start']) $err['dates'] = 'The trip cannot end before it starts.';
    if (count($in['tips']) > 8) $err['tips'] = 'Up to 8 recommendations, one per line.';
    foreach ($in['tips'] as $t) if (mb_strlen($t) > 160) { $err['tips'] = 'Keep each recommendation under 160 characters.'; break; }
    if ($publish) {
        if (mb_strlen($in['body']) < 150) $err['body'] = 'To publish, write at least a few sentences (150+ characters).';
        if ($in['country_iso'] === '') $err['country_iso'] = 'To publish, choose the country of your trip.';
    }

    if (!$err) {
        $now = date('Y-m-d H:i:s');
        $pdo = db();
        $vals = [$in['title'], $in['subtitle'] ?: null, $in['body'], $in['country_iso'] ?: null, $in['city'] ?: null,
                 story_match_city($in['city']), $in['travel_start'] ?: null, $in['travel_end'] ?: null, json_encode($in['tips'], JSON_UNESCAPED_UNICODE), $now];
        if ($story) {
            $pdo->prepare('UPDATE stories SET title=?, subtitle=?, body=?, country_iso=?, city=?, city_slug=?, travel_start=?, travel_end=?, tips=?, updated_at=? WHERE id=?')
                ->execute([...$vals, $story['id']]);
            $sid = (int) $story['id'];
        } else {
            $pdo->prepare('INSERT INTO stories (title, subtitle, body, country_iso, city, city_slug, travel_start, travel_end, tips, updated_at, user_id, created_at, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([...$vals, $me['id'], $now, 'draft']);
            $sid = (int) $pdo->lastInsertId();
        }

        /* existing photos: captions, order, deletions */
        $keep = 0;
        foreach (story_photos($sid) as $p) {
            $data = $_POST['photo'][$p['id']] ?? [];
            if (!empty($data['delete'])) {
                story_photo_delete($sid, $p['file']);
                $pdo->prepare('DELETE FROM story_photos WHERE id = ?')->execute([$p['id']]);
                continue;
            }
            $keep++;
            $pdo->prepare('UPDATE story_photos SET caption = ?, sort = ? WHERE id = ?')
                ->execute([mb_substr(trim((string) ($data['caption'] ?? '')), 0, 200) ?: null, (int) ($data['sort'] ?? $p['sort']), $p['id']]);
        }

        /* new uploads */
        $files = files_list($_FILES['photos'] ?? null);
        $room  = STORY_MAX_PHOTOS - $keep;
        if (count($files) > $room) { flash('info', 'A story can have up to ' . STORY_MAX_PHOTOS . ' photos — the extra ones were skipped.'); $files = array_slice($files, 0, max(0, $room)); }
        $sort = (int) $pdo->query('SELECT COALESCE(MAX(sort), 0) FROM story_photos WHERE story_id = ' . $sid)->fetchColumn();
        foreach ($files as $f) {
            [$saved, $e] = story_photo_save($sid, $f);
            if ($e) { flash('error', $e); continue; }
            $pdo->prepare('INSERT INTO story_photos (story_id, file, width, height, color, sort) VALUES (?,?,?,?,?,?)')
                ->execute([$sid, $saved['file'], $saved['width'], $saved['height'], $saved['color'], ++$sort]);
        }

        /* cover */
        $cover = (int) ($_POST['cover'] ?? 0);
        $chk = $pdo->prepare('SELECT id FROM story_photos WHERE id = ? AND story_id = ?');
        $chk->execute([$cover, $sid]);
        if (!$chk->fetchColumn()) $cover = (int) $pdo->query('SELECT id FROM story_photos WHERE story_id = ' . $sid . ' ORDER BY sort, id LIMIT 1')->fetchColumn();
        $pdo->prepare('UPDATE stories SET cover_id = ? WHERE id = ?')->execute([$cover ?: null, $sid]);

        /* status */
        $count = (int) $pdo->query('SELECT COUNT(*) FROM story_photos WHERE story_id = ' . $sid)->fetchColumn();
        if ($publish && $count === 0) {
            flash('error', 'Add at least one photograph to publish. Your story was saved as a draft.');
            redirect('story_edit.php?id=' . $sid);
        }
        if ($publish) {
            $pdo->prepare("UPDATE stories SET status = 'published', published_at = COALESCE(published_at, ?) WHERE id = ?")->execute([$now, $sid]);
            flash('ok', 'Your story is live!');
            redirect('story.php?id=' . $sid);
        }
        if (isset($_POST['unpublish'])) $pdo->prepare("UPDATE stories SET status = 'draft' WHERE id = ?")->execute([$sid]);
        flash('ok', isset($_POST['unpublish']) ? 'Your story is now a draft again (only you can see it).' : 'Draft saved.');
        redirect('story_edit.php?id=' . $sid);
    }
}

$photos = $story ? story_photos((int) $story['id']) : [];
$ef = fn(string $k) => isset($err[$k]) ? '<small class="field__err">' . e($err[$k]) . '</small>' : '';
$ec = fn(string $k) => isset($err[$k]) ? ' has-error' : '';
$cityNames = array_map(fn($c) => $c['name'], atlas_cities());

view('layout/head', ['title' => ($story ? 'Edit story' : 'Write a story') . ' · Lunaria', 'page' => 'editor']);
?>
<main id="top" class="ed">
  <header class="ed__head">
    <div>
      <p class="eyebrow"><?= $story ? ($story['status'] === 'published' ? 'Editing · published' : 'Editing · draft') : 'New travel story' ?></p>
      <h1 class="ed__title"><?= $story ? 'Edit your <em>story</em>' : 'Tell your <em>story</em>' ?></h1>
    </div>
    <?php if ($story && $story['status'] === 'published'): ?><a class="btn" href="<?= e(story_url($story)) ?>">View story <span>&rarr;</span></a><?php endif ?>
  </header>

  <?php foreach (flashes() as [$type, $msg]): ?><p class="alert alert--<?= e($type) ?>" role="status"><?= e($msg) ?></p><?php endforeach ?>
  <?php if ($err): ?><p class="alert alert--error" role="alert">Please check the highlighted fields.</p><?php endif ?>

  <form method="post" enctype="multipart/form-data" class="form ed__form" id="storyForm" data-form>
    <?= csrf_field() ?>
    <?php if ($story): ?><input type="hidden" name="id" value="<?= (int) $story['id'] ?>"><?php endif ?>

    <div class="ed__main">
      <label class="field ed__t<?= $ec('title') ?>"><span>Title</span>
        <input name="title" value="<?= e($old['title']) ?>" maxlength="120" required placeholder="Three days of rain in Lisbon"><?= $ef('title') ?></label>
      <label class="field<?= $ec('subtitle') ?>"><span>Subtitle <small>optional</small></span>
        <input name="subtitle" value="<?= e((string) $old['subtitle']) ?>" maxlength="200" placeholder="One sentence that makes people want to read on"><?= $ef('subtitle') ?></label>
      <label class="field<?= $ec('body') ?>"><span>Your story <em class="count" data-count-for="body">0 / 20000</em></span>
        <textarea name="body" id="body" rows="16" maxlength="20000" data-autogrow placeholder="Start where the trip started…"><?= e($old['body']) ?></textarea><?= $ef('body') ?></label>
      <p class="form__hint">Leave an empty line between paragraphs. Start a line with <code>## </code> for a subheading, use <code>**bold**</code> and <code>*italic*</code>.</p>

      <section class="ed__photos">
        <h2>Photographs <small id="photoCount"><?= count($photos) ?> / <?= STORY_MAX_PHOTOS ?></small></h2>
        <label class="drop" id="drop" data-cursor="Add">
          <input type="file" name="photos[]" id="photoInput" accept="image/jpeg,image/png,image/webp" multiple>
          <b>Drop photos here</b> or click to choose · JPG, PNG or WebP, up to 15 MB each
        </label>
        <div class="ed__new" id="newPhotos" aria-live="polite"></div>
        <?php if ($photos): ?>
        <ol class="ed__list" id="photoList">
          <?php foreach ($photos as $p): ?>
            <li class="ph">
              <img src="<?= e(story_photo_url((int) $story['id'], $p['file'], 640)) ?>" alt="" style="background:<?= e($p['color']) ?>">
              <div class="ph__body">
                <input class="ph__cap" name="photo[<?= (int) $p['id'] ?>][caption]" value="<?= e((string) $p['caption']) ?>" maxlength="200" placeholder="Caption (optional)">
                <input type="hidden" name="photo[<?= (int) $p['id'] ?>][sort]" value="<?= (int) $p['sort'] ?>" class="ph__sort">
                <div class="ph__tools">
                  <label class="check"><input type="radio" name="cover" value="<?= (int) $p['id'] ?>"<?= (int) ($story['cover']['id'] ?? 0) === (int) $p['id'] ? ' checked' : '' ?>> Cover</label>
                  <button type="button" class="ph__mv" data-dir="-1" aria-label="Move up">&uarr;</button>
                  <button type="button" class="ph__mv" data-dir="1" aria-label="Move down">&darr;</button>
                  <label class="check check--danger"><input type="checkbox" name="photo[<?= (int) $p['id'] ?>][delete]" value="1"> Remove</label>
                </div>
              </div>
            </li>
          <?php endforeach ?>
        </ol>
        <?php endif ?>
      </section>
    </div>

    <aside class="ed__side">
      <div class="ed__card">
        <h2>Where &amp; when</h2>
        <label class="field<?= $ec('country_iso') ?>"><span>Country</span>
          <select name="country_iso">
            <option value="">Choose a country…</option>
            <?php foreach ($world as $iso => $n): ?><option value="<?= e((string) $iso) ?>"<?= (string) $old['country_iso'] === (string) $iso ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach ?>
          </select><?= $ef('country_iso') ?></label>
        <label class="field<?= $ec('city') ?>"><span>City or place</span>
          <input name="city" value="<?= e((string) $old['city']) ?>" maxlength="80" list="atlasCities" placeholder="e.g. Kraków"><?= $ef('city') ?></label>
        <datalist id="atlasCities"><?php foreach ($cityNames as $n): ?><option value="<?= e($n) ?>"><?php endforeach ?></datalist>
        <div class="form__row form__row--tight<?= $ec('dates') ?>">
          <label class="field"><span>From</span><input type="date" name="travel_start" value="<?= e((string) $old['travel_start']) ?>"></label>
          <label class="field"><span>To</span><input type="date" name="travel_end" value="<?= e((string) $old['travel_end']) ?>"></label>
        </div><?= $ef('dates') ?>
      </div>
      <div class="ed__card">
        <h2>Recommendations</h2>
        <label class="field<?= $ec('tips') ?>"><span>One per line · up to 8</span>
          <textarea name="tips" rows="5" placeholder="Go to the castle before 9 am&#10;Try the pierogi at …"><?= e(implode("\n", $old['tips'])) ?></textarea><?= $ef('tips') ?></label>
      </div>
      <div class="ed__card ed__actions">
        <button class="btn btn--solid btn--wide" type="submit" name="publish" value="1"><?= ($story && $story['status'] === 'published') ? 'Update story' : 'Publish story' ?> <span>&rarr;</span></button>
        <button class="btn btn--wide" type="submit" name="draft" value="1">Save draft</button>
        <?php if ($story && $story['status'] === 'published'): ?><button class="btn btn--ghost btn--wide" type="submit" name="unpublish" value="1">Unpublish (back to draft)</button><?php endif ?>
        <p class="form__hint">Drafts are only visible to you.</p>
      </div>
    </aside>
  </form>

  <?php if ($story): ?>
  <form method="post" class="ed__delete" onsubmit="return confirm('Delete this story and all of its photos? This cannot be undone.');">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $story['id'] ?>"><input type="hidden" name="action" value="delete">
    <button class="btn btn--danger" type="submit">Delete this story</button>
  </form>
  <?php endif ?>
</main>
<?php view('layout/foot', ['scripts' => ['pages.js']]);
