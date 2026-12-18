<?php
require __DIR__ . '/../app/bootstrap.php';

// Signing out changes state, so it only works as a POST with a valid CSRF token.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_check();
logout_user();
session_boot();
flash('ok', 'You have been signed out. See you on the road!');
redirect('login.php');
