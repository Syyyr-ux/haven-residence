<?php
include "config.php";

if (!empty($_SESSION['admin'])) {
    header("Location: " . BASE_URL . "/home.php");
    exit;
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, password_hash FROM admins WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row && password_verify($pass, $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $user;
        header("Location: " . BASE_URL . "/home.php");
        exit;
    }
    $error = "Wrong username or password.";
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#2f2e6b">
  <title>Admin login - Haven Residences</title>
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
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css?v=5">
</head>
<body>
  <div class="auth-split">
    <section class="auth-art" aria-hidden="true">
      <div class="brand"><img class="brand-mark" src="<?= BASE_URL ?>/../logo.png" alt=""> Haven Residences</div>
      <div>
        <h2>Welcome <em>back</em></h2>
        <p>Manage rooms, residents, reservations and maintenance in one calm place.</p>
      </div>
    </section>
    <section class="auth-side">
      <form class="auth-form" method="post">
        <h1>Admin login</h1>
        <p class="lead">Sign in to manage the dormitory.</p>

        <?php if ($error): ?>
          <div class="alert-soft bad"><i class="bi bi-exclamation-circle"></i> <?= e($error) ?></div>
        <?php endif; ?>

        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Username</label>
          <input type="text" class="form-control" name="username" required autofocus autocomplete="username">
        </div>
        <div class="mb-4">
          <label class="form-label">Password</label>
          <input type="password" class="form-control" name="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary w-100 py-2" type="submit">Log in</button>
        <a class="d-block text-center mt-3 small" href="../index.html">Back to website</a>
      </form>
    </section>
  </div>
</body>
</html>
