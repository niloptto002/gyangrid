
<?php
require_once __DIR__ . '/functions.php';
$me = current_user();
$theme = $me['theme'] ?? 'light';
$pageTitle = $pageTitle ?? 'GyanGrid';
?>
<!doctype html>
<html lang="en" data-bs-theme="<?= e($theme) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <meta name="base" content="<?= e(BASE_URL) ?>">
  <title><?= e($pageTitle) ?> | GyanGrid</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=2">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="<?= url('index.php') ?>"><i class="bi bi-grid-3x3-gap-fill text-primary"></i> GyanGrid</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>" href="<?= url('index.php') ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'browse.php' ? 'active' : '' ?>" href="<?= url('browse.php') ?>">Browse</a></li>
        <?php if ($me): ?>
          <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'upload.php' ? 'active' : '' ?>" href="<?= url('upload.php') ?>">Upload</a></li>
          <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'my-uploads.php' ? 'active' : '' ?>" href="<?= url('my-uploads.php') ?>">My Uploads</a></li>
          <li class="nav-item"><a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'bookmarks.php' ? 'active' : '' ?>" href="<?= url('bookmarks.php') ?>">Bookmarks</a></li>
        <?php endif; ?>
        <?php if ($me && $me['role'] === 'admin'): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Admin</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= url('admin/dashboard.php') ?>">Dashboard</a></li>
              <li><a class="dropdown-item" href="<?= url('admin/review.php') ?>">Review Queue</a></li>
              <li><a class="dropdown-item" href="<?= url('admin/users.php') ?>">Users</a></li>
              <li><a class="dropdown-item" href="<?= url('admin/reports.php') ?>">Reports</a></li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <?php if ($me): $n = unread_count(); ?>
          <button class="btn btn-sm btn-outline-secondary" id="themeToggle" title="Toggle dark mode"><i class="bi bi-moon-stars"></i></button>
          <a class="btn btn-sm btn-outline-secondary position-relative" href="<?= url('notifications.php') ?>" title="Notifications">
            <i class="bi bi-bell"></i>
            <?php if ($n): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $n ?></span><?php endif; ?>
          </a>
          <a class="btn btn-sm btn-outline-primary" href="<?= url('profile.php') ?>"><i class="bi bi-person-circle"></i> <?= e(explode(' ', $me['full_name'])[0]) ?></a>
          <a class="btn btn-sm btn-primary" href="<?= url('logout.php') ?>">Logout</a>
        <?php else: ?>
          <a class="btn btn-sm btn-outline-primary" href="<?= url('login.php') ?>">Login</a>
          <a class="btn btn-sm btn-primary" href="<?= url('signup.php') ?>">Sign up</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<main class="container py-4 flex-grow-1">
<?php foreach (flashes() as [$type, $msg]): ?>
  <div class="alert alert-<?= e($type) ?> alert-dismissible fade show" role="alert"><?= e($msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
<?php endforeach; ?>
