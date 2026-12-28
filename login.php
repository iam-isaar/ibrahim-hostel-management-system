<?php
require __DIR__ . '/includes/init.php';
if (!empty($_SESSION['admin_id'])) redirect('dashboard.php');
$setup = !q('SELECT COUNT(*) FROM admins')->fetchColumn();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $user = in('username'); $pass = in('password');
    if ($setup) {
        if (strlen($user) < 3 || strlen($user) > 50 || strlen($pass) < 8) $error = 'Use a username of 3 to 50 characters and a password of at least 8.';
        else {
            // id is fixed at 1, so a second admin can never be created
            q('INSERT INTO admins (id, username, password_hash) VALUES (1, ?, ?)', [$user, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('Admin account created. Please log in.'); redirect('login.php');
        }
    } else {
        $a = q('SELECT * FROM admins WHERE username = ?', [$user])->fetch();
        if ($a && password_verify($pass, $a['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $a['id'];
            q('UPDATE admins SET last_login = NOW() WHERE id = ?', [$a['id']]);
            redirect('dashboard.php');
        }
        sleep(2);
        $error = 'Wrong username or password.';
    }
}
$flash = $_SESSION['flash'][0] ?? ''; unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet"></head>
<body class="d-flex align-items-center min-vh-100" style="background:var(--navy)">
<form method="post" class="panel p-4 mx-auto w-100" style="max-width:380px;border-top:5px solid var(--gold)">
  <h1 class="h4"><?= e(APP_NAME) ?></h1>
  <p><?= $setup ? 'Create your admin account (one time only).' : 'Admin login' ?></p>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>
  <?= csrf() ?>
  <label class="form-label">Username</label><input name="username" class="form-control mb-3" required>
  <label class="form-label">Password</label><input type="password" name="password" class="form-control mb-3" required>
  <button class="btn btn-gold w-100"><?= $setup ? 'Create account' : 'Log in' ?></button>
</form></body></html>
