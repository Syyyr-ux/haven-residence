<?php
// Expects config.php already included. Set $page_title and $active before including.
require_login();
$page_title = $page_title ?? 'Haven Residences';
$active = $active ?? '';

$nav = [
    'home'     => ['home.php',     'bi-grid-1x2',  'Dashboard'],
    'features' => ['features.php', 'bi-stars',     'Features'],
    'rooms'    => ['rooms.php',    'bi-door-open', 'Rooms'],
    'students' => ['students.php', 'bi-people',    'Residents'],
    'payments' => ['payments.php', 'bi-cash-coin', 'Payments'],
    'reservations' => ['reservations.php', 'bi-calendar-check', 'Reservations'],
    'requests' => ['requests.php', 'bi-wrench',    'Requests'],
    'reports'  => ['reports.php',  'bi-search',    'Search & Reports'],
];

$badges = [
    'reservations' => (int)$conn->query("SELECT COUNT(*) c FROM reservations WHERE status='Pending'")->fetch_assoc()['c'],
    'requests'     => (int)$conn->query("SELECT COUNT(*) c FROM maintenance_requests WHERE status<>'Done'")->fetch_assoc()['c'],
];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#2f2e6b">
  <title><?= e($page_title) ?> - Haven Residences</title>
  <script>
    try {
      var t = localStorage.getItem("theme");
      if (!t) t = matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
      document.documentElement.setAttribute("data-bs-theme", t);
    } catch (e) {}
  </script>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/../favicon.png">
  <link rel="shortcut icon" href="<?= BASE_URL ?>/../favicon.ico">
  <link rel="apple-touch-icon" href="<?= BASE_URL ?>/../apple-touch-icon.png">
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="<?= BASE_URL ?>/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css?v=6">
</head>
<body>
<div class="app">

  <aside class="sidebar" id="sidebar">
    <div class="sb-brand"><img class="brand-mark" src="<?= BASE_URL ?>/../logo.png" alt=""> Haven Residences</div>

    <nav class="sb-nav">
      <?php foreach ($nav as $key => [$file, $ico, $text]): ?>
        <a class="sb-link <?= $active === $key ? 'active' : '' ?>" href="<?= BASE_URL ?>/<?= $file ?>">
          <i class="bi <?= $ico ?>"></i> <span><?= $text ?></span>
          <?php if (!empty($badges[$key])): ?><span class="sb-badge"><?= $badges[$key] ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="sb-footer">
      <button type="button" class="sb-link" id="themeToggle">
        <i class="bi bi-moon-stars" id="themeIcon"></i> <span id="themeLabel">Dark mode</span>
      </button>
      <div class="sb-user"><i class="bi bi-person-circle"></i> <?= e($_SESSION['admin']) ?></div>
      <a class="sb-link" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-left"></i> <span>Logout</span></a>
    </div>
  </aside>
  <div class="sb-backdrop" id="sbBackdrop"></div>

  <div class="content">
    <div class="mobile-bar">
      <button type="button" class="btn btn-soft btn-sm" id="sbOpen" aria-label="Open menu"><i class="bi bi-list"></i></button>
      <span><?= e($page_title) ?></span>
    </div>
    <div class="topbar">
      <div class="crumb">Haven Residences admin / <?= e($page_title) ?></div>
      <div class="who"><span class="avatar"><?= e(strtoupper(substr($_SESSION['admin'], 0, 1))) ?></span><?= e($_SESSION['admin']) ?></div>
    </div>
    <main>
      <?php show_flash(); ?>
