<?php
require __DIR__ . '/../app/bootstrap.php';

if (current_user()) redirect('account.php');

$old = ['username' => '', 'email' => '', 'display_name' => ''];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!empty($_POST['website'])) redirect('index.php');                // honeypot: only bots fill this hidden field

    $old['username']     = mb_strtolower(trim((string) ($_POST['username'] ?? '')));
    $old['email']        = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $old['display_name'] = trim(preg_replace('~\s+~u', ' ', (string) ($_POST['display_name'] ?? '')));
    $pass  = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password2'] ?? '');

    if ($m = validate_username($old['username'])) $err['username'] = $m;
    if ($m = validate_email($old['email']))       $err['email'] = $m;
    if (mb_strlen($old['display_name']) > 60)     $err['display_name'] = 'Keep your name under 60 characters.';
    if ($m = validate_password($pass))            $err['password'] = $m;
    elseif ($pass !== $pass2)                     $err['password2'] = 'The passwords do not match.';

    if (!$err) {
        $st = db()->prepare('INSERT INTO users (username, email, password_hash, display_name, favourites, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$old['username'], $old['email'], password_hash($pass, PASSWORD_DEFAULT),
            $old['display_name'] !== '' ? $old['display_name'] : $old['username'], '[]', date('Y-m-d H:i:s')]);
        login_user((int) db()->lastInsertId());
        flash('ok', 'Welcome to Lunaria! Add a photo and the countries you have visited.');
        redirect('account.php');
    }
}

$field = function (string $name, string $label, string $type = 'text', array $attr = []) use ($old, $err) {
    $a = '';
    foreach ($attr as $k => $v) $a .= ' ' . $k . '="' . e((string) $v) . '"';
    echo '<label class="field' . (isset($err[$name]) ? ' has-error' : '') . '"><span>' . e($label) . '</span>'
       . '<input type="' . $type . '" name="' . $name . '" value="' . ($type === 'password' ? '' : e($old[$name] ?? '')) . '"' . $a . '>'
       . (isset($err[$name]) ? '<small class="field__err">' . e($err[$name]) . '</small>' : '') . '</label>';
};

view('auth/shell', [
    'title'   => 'Create an account',
    'eyebrow' => 'Join the community · free',
    'heading' => 'Start your <em>atlas</em>',
    'sub'     => 'Map the countries you have visited, keep your travel stories and follow other travellers.',
    'form'    => function () use ($field) { ?>
      <form method="post" class="form" novalidate data-form>
        <?= csrf_field() ?>
        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <?php $field('display_name', 'Your name', 'text', ['autocomplete' => 'name', 'maxlength' => 60, 'placeholder' => 'How should we call you?']); ?>
        <?php $field('username', 'Username', 'text', ['autocomplete' => 'username', 'maxlength' => 24, 'required' => 'required', 'pattern' => '[a-z0-9_.]{3,24}', 'spellcheck' => 'false', 'autocapitalize' => 'none', 'placeholder' => 'e.g. traveller_99']); ?>
        <?php $field('email', 'Email', 'email', ['autocomplete' => 'email', 'required' => 'required', 'placeholder' => 'you@example.com']); ?>
        <div class="form__row">
          <?php $field('password', 'Password', 'password', ['autocomplete' => 'new-password', 'required' => 'required', 'minlength' => 8, 'data-strength' => '1']); ?>
          <?php $field('password2', 'Repeat password', 'password', ['autocomplete' => 'new-password', 'required' => 'required']); ?>
        </div>
        <div class="strength" aria-hidden="true"><i></i></div>
        <p class="form__hint">At least 8 characters, with letters and a number.</p>
        <button class="btn btn--solid btn--wide" type="submit">Create my account <span>&rarr;</span></button>
        <p class="form__alt">Already have an account? <a href="login.php">Sign in</a></p>
      </form>
    <?php },
]);
