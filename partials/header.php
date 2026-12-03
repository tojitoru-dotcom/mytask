<?php
$pageTitle = $pageTitle ?? 'MyTask';
$user = current_user();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | MyTask</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= is_logged_in() ? ($user['role'] === 'lecturer' ? 'lecturer.php' : 'student.php') : 'login.php' ?>">
    <span class="brand-mark">M</span><span>MyTask</span>
  </a>
  <?php if (is_logged_in()): ?>
    <nav>
      <span class="user-label"><?= e($user['name']) ?> · <?= $user['role'] === 'lecturer' ? 'Dosen' : 'Mahasiswa' ?></span>
      <a class="nav-link" href="logout.php">Keluar</a>
    </nav>
  <?php endif; ?>
</header>
<main class="container">
<?php show_flash(); ?>
