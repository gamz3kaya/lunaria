<?php
require __DIR__ . '/../app/bootstrap.php';

$me    = require_login();
$world = world_countries();
$err   = [];
$tab   = 'profile';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $tab = $action;

    /* ---------- profile ---------- */
    if ($action === 'profile') {
        $name  = trim(preg_replace('~\s+~u', ' ', (string) ($_POST['display_name'] ?? '')));
        $uname = mb_strtolower(trim((string) ($_POST['username'] ?? '')));
        $bio   = trim(str_replace("\r", '', (string) ($_POST['bio'] ?? '')));
        $home  = trim((string) ($_POST['home_city'] ?? ''));
        $favs  = array_values(array_filter(array_map(fn($s) => mb_substr(trim($s), 0, 40), explode(',', (string) ($_POST['favourites'] ?? '')))));

        if ($name === '' || mb_strlen($name) > 60) $err['display_name'] = 'Please enter a name (max. 60 characters).';
        if ($uname !== $me['username'] && ($m = validate_username($uname, (int) $me['id']))) $err['username'] = $m;
        if (mb_strlen($bio) > 400)  $err['bio'] = 'Keep your bio under 400 characters.';
        if (mb_strlen($home) > 80)  $err['home_city'] = 'That is a very long city name.';
        if (count($favs) > 6)       $err['favourites'] = 'Choose up to 6 favourite places.';

        [$avatar, $aErr] = avatar_save($_FILES['avatar'] ?? []);
        if ($aErr) $err['avatar'] = $aErr;

        if (!$err) {
            $newAvatar = $me['avatar'];
            if ($avatar || !empty($_POST['remove_avatar'])) { avatar_delete($me['avatar']); $newAvatar = $avatar; }
            db()->prepare('UPDATE users SET display_name = ?, username = ?, bio = ?, home_city = ?, favourites = ?, avatar = ? WHERE id = ?')
                ->execute([$name, $uname, $bio ?: null, $home ?: null, json_encode($favs, JSON_UNESCAPED_UNICODE), $newAvatar, $me['id']]);
            flash('ok', 'Your profile has been updated.');
            redirect('account.php');
        } elseif ($avatar) {
            avatar_delete($avatar);   // do not keep an upload if the rest of the form was invalid
        }
    }

    /* ---------- visited countries ---------- */
    if ($action === 'countries') {
        $picked = array_values(array_unique(array_filter((array) ($_POST['countries'] ?? []), fn($iso) => isset($world[$iso]))));
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM user_countries WHERE user_id = ?')->execute([$me['id']]);
        $ins = $pdo->prepare('INSERT INTO user_countries (user_id, iso) VALUES (?, ?)');
        foreach ($picked as $iso) $ins->execute([$me['id'], $iso]);
        $pdo->commit();
        flash('ok', count($picked) . ' ' . (count($picked) === 1 ? 'country' : 'countries') . ' saved to your map.');
        redirect('account.php#countries');
    }

    /* ---------- email & password ---------- */
    if ($action === 'security') {
        $current = (string) ($_POST['current_password'] ?? '');
        $email   = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $new     = (string) ($_POST['new_password'] ?? '');
        $new2    = (string) ($_POST['new_password2'] ?? '');
        if (!password_verify($current, $me['password_hash'])) $err['current_password'] = 'Your current password is not correct.';
        if ($email !== $me['email'] && ($m = validate_email($email, (int) $me['id']))) $err['email'] = $m;
        if ($new !== '') {
            if ($m = validate_password($new)) $err['new_password'] = $m;
            elseif ($new !== $new2) $err['new_password2'] = 'The new passwords do not match.';
        }
        if (!$err) {
            db()->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$email, $me['id']]);
            if ($new !== '') {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
                login_user((int) $me['id']);     // fresh session id after a password change
            }
            flash('ok', 'Your account details have been saved.');
            redirect('account.php#security');
        }
    }

    /* ---------- delete account ---------- */
    if ($action === 'delete') {
        if (!password_verify((string) ($_POST['confirm_password'] ?? ''), $me['password_hash']) || ($_POST['confirm_text'] ?? '') !== 'DELETE') {
            $err['delete'] = 'Type DELETE and your password to confirm.';
        } else {
            user_delete($me);
            logout_user();
            session_boot();
            flash('ok', 'Your account and all of its data have been deleted.');
            redirect('login.php');
        }
    }
}

$me = user_by_id((int) $me['id']);            // fresh data after any change
$v  = fn(string $k) => e((string) ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST[$k]) && $k !== 'current_password' ? $_POST[$k] : ($me[$k] ?? '')));
$ef = fn(string $k) => isset($err[$k]) ? '<small class="field__err">' . e($err[$k]) . '</small>' : '';
$ec = fn(string $k) => isset($err[$k]) ? ' has-error' : '';

view('layout/head', ['title' => 'Your account · Lunaria', 'page' => 'account']);
?>
<main id="top" class="acc">
  <header class="acc__head">
    <div class="acc__who">
      <span class="avatar avatar--lg"><?php if ($me['avatar']): ?><img src="<?= e(avatar_url($me)) ?>" alt=""><?php else: ?><?= e(initials($me)) ?><?php endif ?></span>
      <div>
        <p class="eyebrow">Your account</p>
        <h1 class="acc__title"><?= e($me['display_name']) ?></h1>
        <p class="acc__meta">@<?= e($me['username']) ?> · member since <?= e(date('F Y', strtotime($me['created_at']))) ?></p>
      </div>
    </div>
    <div class="acc__actions">
      <a class="btn" href="profile.php?u=<?= e(urlencode($me['username'])) ?>">View my profile <span>&rarr;</span></a>
      <form method="post" action="logout.php"><?= csrf_field() ?><button class="btn btn--ghost" type="submit">Sign out</button></form>
    </div>
  </header>

  <?php foreach (flashes() as [$type, $msg]): ?><p class="alert alert--<?= e($type) ?>" role="status"><?= e($msg) ?></p><?php endforeach ?>
  <?php if ($err): ?><p class="alert alert--error" role="alert">Please check the highlighted fields.</p><?php endif ?>

  <nav class="acc__tabs" aria-label="Account sections">
    <a href="#profile">Profile</a><a href="#countries">Countries</a><a href="#security">Email &amp; password</a><a href="#danger">Delete account</a>
  </nav>

  <!-- PROFILE -->
  <section class="acc__card" id="profile">
    <header><h2>Profile</h2><p>This is what other travellers see on your public profile.</p></header>
    <form method="post" enctype="multipart/form-data" class="form" data-form>
      <?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <div class="avatar-edit<?= $ec('avatar') ?>">
        <span class="avatar avatar--xl" id="avatarPreview"><?php if ($me['avatar']): ?><img src="<?= e(avatar_url($me)) ?>" alt=""><?php else: ?><?= e(initials($me)) ?><?php endif ?></span>
        <div>
          <label class="btn btn--small">Choose a photo<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" id="avatarInput" hidden></label>
          <?php if ($me['avatar']): ?><label class="check"><input type="checkbox" name="remove_avatar" value="1"> Remove current photo</label><?php endif ?>
          <p class="form__hint">JPG, PNG or WebP, up to 5 MB. It will be cropped to a square.</p>
          <?= $ef('avatar') ?>
        </div>
      </div>
      <div class="form__row">
        <label class="field<?= $ec('display_name') ?>"><span>Name</span><input name="display_name" value="<?= $v('display_name') ?>" maxlength="60" required><?= $ef('display_name') ?></label>
        <label class="field<?= $ec('username') ?>"><span>Username</span><input name="username" value="<?= $v('username') ?>" maxlength="24" pattern="[a-z0-9_.]{3,24}" autocapitalize="none" spellcheck="false" required><?= $ef('username') ?></label>
      </div>
      <label class="field<?= $ec('bio') ?>"><span>Bio <em class="count" data-count-for="bio">0 / 400</em></span><textarea name="bio" id="bio" rows="4" maxlength="400" placeholder="Where are you from, how do you like to travel?"><?= $v('bio') ?></textarea><?= $ef('bio') ?></label>
      <div class="form__row">
        <label class="field<?= $ec('home_city') ?>"><span>Home city</span><input name="home_city" value="<?= $v('home_city') ?>" maxlength="80" placeholder="e.g. Opole"><?= $ef('home_city') ?></label>
        <label class="field<?= $ec('favourites') ?>"><span>Favourite places <small>(comma separated, up to 6)</small></span>
          <input name="favourites" value="<?= e($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['favourites']) ? (string) $_POST['favourites'] : implode(', ', $me['favourites'])) ?>" placeholder="Praha, Lisbon, Kyoto"><?= $ef('favourites') ?></label>
      </div>
      <button class="btn btn--solid" type="submit">Save profile</button>
    </form>
  </section>

  <!-- COUNTRIES -->
  <section class="acc__card" id="countries">
    <header><h2>Countries you have visited</h2><p>They light up on the map on your profile. <b id="ccCount"><?= count($me['countries']) ?></b> selected.</p></header>
    <form method="post" class="form" data-form>
      <?= csrf_field() ?><input type="hidden" name="action" value="countries">
      <div class="cpick">
        <label class="cpick__search"><svg viewBox="0 0 24 24" width="16" height="16"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg><input type="search" id="ccFilter" placeholder="Search countries…" autocomplete="off"></label>
        <div class="cpick__chosen" id="ccChosen" aria-live="polite"></div>
        <div class="cpick__list" id="ccList">
          <?php foreach ($world as $iso => $name): ?>
            <label class="cpick__item"><input type="checkbox" name="countries[]" value="<?= e((string) $iso) ?>"<?= in_array((string) $iso, $me['countries'], true) ? ' checked' : '' ?>><span><?= e($name) ?></span></label>
          <?php endforeach ?>
        </div>
      </div>
      <button class="btn btn--solid" type="submit">Save countries</button>
    </form>
  </section>

  <!-- SECURITY -->
  <section class="acc__card" id="security">
    <header><h2>Email &amp; password</h2><p>Confirm with your current password to save changes.</p></header>
    <form method="post" class="form" data-form>
      <?= csrf_field() ?><input type="hidden" name="action" value="security">
      <label class="field<?= $ec('email') ?>"><span>Email</span><input type="email" name="email" value="<?= $v('email') ?>" autocomplete="email" required><?= $ef('email') ?></label>
      <div class="form__row">
        <label class="field<?= $ec('new_password') ?>"><span>New password <small>(optional)</small></span><input type="password" name="new_password" autocomplete="new-password" data-strength="1"><?= $ef('new_password') ?></label>
        <label class="field<?= $ec('new_password2') ?>"><span>Repeat new password</span><input type="password" name="new_password2" autocomplete="new-password"><?= $ef('new_password2') ?></label>
      </div>
      <div class="strength" aria-hidden="true"><i></i></div>
      <label class="field<?= $ec('current_password') ?>"><span>Current password</span><input type="password" name="current_password" autocomplete="current-password" required><?= $ef('current_password') ?></label>
      <button class="btn btn--solid" type="submit">Save changes</button>
    </form>
  </section>

  <!-- DELETE -->
  <section class="acc__card acc__card--danger" id="danger">
    <header><h2>Delete account</h2><p>This permanently removes your profile, photo and map. It cannot be undone.</p></header>
    <form method="post" class="form" data-form>
      <?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <div class="form__row">
        <label class="field<?= $ec('delete') ?>"><span>Type DELETE</span><input name="confirm_text" autocomplete="off" placeholder="DELETE"></label>
        <label class="field<?= $ec('delete') ?>"><span>Your password</span><input type="password" name="confirm_password" autocomplete="current-password"></label>
      </div>
      <?= $ef('delete') ?>
      <button class="btn btn--danger" type="submit">Delete my account permanently</button>
    </form>
  </section>
</main>
<?php view('layout/foot', ['scripts' => ['pages.js']]);
