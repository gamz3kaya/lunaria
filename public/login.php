<?php
require __DIR__ . '/../app/bootstrap.php';

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null, '');
if ($u = current_user()) redirect($next ?: 'profile.php?u=' . urlencode($u['username']));

$login = '';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim((string) ($_POST['login'] ?? ''));
    $pass  = (string) ($_POST['password'] ?? '');

    if ($login === '' || $pass === '') {
        $error = 'Please enter your email or username and your password.';
    } elseif (login_blocked($login)) {
        $error = 'Too many attempts. Please wait 15 minutes and try again.';
    } else {
        $user = user_by_login($login);
        // verify against a dummy hash when the user does not exist, so both cases take the same time
        $hash = $user['password_hash'] ?? '$2y$10$1mpPQl38yQ7L/BJV5mwjSOVJm2xtjT2ToUPB6YWJ3xGZsJqn/Tk5W';
        if (password_verify($pass, $hash) && $user) {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $user['id']]);
            }
            login_clear($login);
            login_user((int) $user['id']);
            flash('ok', 'Welcome back, ' . $user['display_name'] . '!');
            redirect($next ?: 'profile.php?u=' . urlencode($user['username']));
        }
        login_failed($login);
        $error = 'That email/username and password do not match.';
    }
}

view('auth/shell', [
    'title'   => 'Sign in',
    'eyebrow' => 'Welcome back',
    'heading' => 'Sign <em>in</em>',
    'sub'     => 'Continue your travel atlas.',
    'form'    => function () use ($login, $error, $next) { ?>
      <form method="post" class="form" novalidate data-form>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <?php if ($error): ?><p class="alert alert--error" role="alert"><?= e($error) ?></p><?php endif ?>
        <label class="field"><span>Email or username</span>
          <input type="text" name="login" value="<?= e($login) ?>" autocomplete="username" required autocapitalize="none" spellcheck="false"></label>
        <label class="field"><span>Password</span>
          <input type="password" name="password" autocomplete="current-password" required></label>
        <button class="btn btn--solid btn--wide" type="submit">Sign in <span>&rarr;</span></button>
        <p class="form__alt">New here? <a href="register.php">Create a free account</a></p>
      </form>
    <?php },
]);
