<?php
// Database + shared helpers
session_start();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!function_exists('mb_substr')) { function mb_substr($s, $a, $l = null) { return substr($s, $a, $l); } }
if (!function_exists('mb_strimwidth')) { function mb_strimwidth($s, $a, $w, $t = '') { return strlen($s) > $w ? substr($s, $a, $w) . $t : $s; } }

define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));

try {
    $conn = new mysqli("localhost", "root", "", "dormitory_db");
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("<p style='font-family:Arial;padding:20px'>Database not ready. Open
         <a href='" . BASE_URL . "/setup.php'>setup.php</a> first.</p>");
}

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

$conn->query("CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    contact VARCHAR(50) NOT NULL,
    room_name VARCHAR(50) NOT NULL,
    persons TINYINT NOT NULL,
    move_in DATE NOT NULL,
    months TINYINT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function require_login() {
    if (empty($_SESSION['admin'])) {
        header("Location: " . BASE_URL . "/login.php");
        exit;
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf() {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) {
        http_response_code(400);
        die("Invalid request. Go back and try again.");
    }
}

function flash($msg, $type = 'success') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $bad  = ($f['type'] === 'error');
        $icon = $bad ? 'bi-exclamation-circle' : 'bi-check-circle';
        echo '<div class="alert-soft ' . ($bad ? 'bad' : 'ok') . '"><i class="bi ' . $icon . '"></i> '
           . e($f['msg']) . '</div>';
    }
}
