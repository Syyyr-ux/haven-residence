<?php
if (!defined('BASE_URL')) define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
// Run once: http://localhost/dormitory/setup.php  (safe to run again)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli("localhost", "root", "");
$conn->query("CREATE DATABASE IF NOT EXISTS dormitory_db CHARACTER SET utf8mb4");
$conn->select_db("dormitory_db");

$conn->query("CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
)");

$conn->query("CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(10) NOT NULL UNIQUE,
    capacity INT NOT NULL DEFAULT 2,
    monthly_rate DECIMAL(10,2) NOT NULL DEFAULT 0
)");

$conn->query("CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    contact VARCHAR(50),
    room_id INT NULL,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
)");

$conn->query("CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    paid_on DATE NOT NULL,
    note VARCHAR(150),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
)");

$conn->query("CREATE TABLE IF NOT EXISTS maintenance_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_name VARCHAR(100) NOT NULL,
    room_number VARCHAR(20) NOT NULL,
    contact VARCHAR(50),
    category VARCHAR(30) NOT NULL DEFAULT 'Other',
    details TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$res = $conn->query("SELECT COUNT(*) c FROM admins")->fetch_assoc();
$created = false;
if ($res['c'] == 0) {
    $hash = password_hash("admin123", PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO admins (username, password_hash) VALUES ('admin', ?)");
    $stmt->bind_param("s", $hash);
    $stmt->execute();
    $created = true;
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#43806f">
  <title>Setup - Haven Residences</title>
  <script>
    try {
      var t = localStorage.getItem("theme");
      if (!t) t = matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
      document.documentElement.setAttribute("data-bs-theme", t);
    } catch (e) {}
  </script>
  <link href="<?= BASE_URL ?>/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body>
  <div class="auth-wrap">
    <div class="auth-card text-center">
      <div class="auth-logo"><i class="bi bi-check2-circle"></i></div>
      <h1>Setup complete</h1>
      <p>Database <b>dormitory_db</b> and all tables are ready.</p>
      <?php if ($created): ?>
        <p>Default admin created:<br>Username <b>admin</b><br>Password <b>admin123</b></p>
        <p class="text-secondary small">Change this password after your first login.</p>
      <?php else: ?>
        <p>An admin account already exists.</p>
      <?php endif; ?>
      <a class="btn btn-primary w-100" href="<?= BASE_URL ?>/login.php">Go to login</a>
    </div>
  </div>
</body>
</html>
