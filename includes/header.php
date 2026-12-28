<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head><body>
<nav class="brand-bar d-lg-none p-2"><button class="btn btn-gold btn-sm" data-bs-toggle="offcanvas" data-bs-target="#side">Menu</button> <?= e(APP_NAME) ?></nav>
<aside class="offcanvas-lg offcanvas-start sidebar" id="side" tabindex="-1">
  <div class="offcanvas-body flex-column p-3">
    <h1 class="h5 mb-4"><?= e(APP_NAME) ?></h1>
    <?php foreach (['dashboard' => 'Dashboard', 'students' => 'Students', 'rooms' => 'Rooms', 'fees' => 'Fees', 'reports' => 'Reports'] as $page => $label): ?>
      <a class="side-link <?= basename($_SERVER['PHP_SELF']) === "$page.php" ? 'active' : '' ?>" href="<?= $page ?>.php"><?= $label ?></a>
    <?php endforeach; ?>
    <form method="post" action="logout.php" class="mt-4"><?= csrf() ?><button class="btn btn-outline-light btn-sm">Log out</button></form>
  </div>
</aside>
<main class="content p-3 p-md-4">
<h2 class="h4 mb-3"><?= e($title) ?></h2>
<?php if (!empty($_SESSION['flash'])): [$m, $t] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert alert-<?= e($t) ?>"><?= e($m) ?></div>
<?php endif; ?>
