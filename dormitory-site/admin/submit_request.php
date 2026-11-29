<?php
// Public endpoint: tenants send maintenance requests from the website (no login needed).
include "config.php";
header('Content-Type: application/json; charset=utf-8');

function reply($ok, $msg, $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(false, 'Invalid request.', 405);
if (!empty($_POST['website'])) reply(true, 'Thank you.');          // hidden spam trap

$cats    = ['Plumbing', 'Electrical', 'Air conditioning', 'Furniture', 'Internet', 'Cleaning', 'Other'];
$name    = mb_substr(trim($_POST['name'] ?? ''), 0, 100);
$room    = mb_substr(trim($_POST['room'] ?? ''), 0, 20);
$contact = mb_substr(trim($_POST['contact'] ?? ''), 0, 50);
$cat     = in_array($_POST['category'] ?? '', $cats, true) ? $_POST['category'] : 'Other';
$details = mb_substr(trim($_POST['details'] ?? ''), 0, 1000);

if ($name === '' || $room === '' || $details === '') {
    reply(false, 'Please fill in your name, room number and what the problem is.', 422);
}

$stmt = $conn->prepare("INSERT INTO maintenance_requests (tenant_name, room_number, contact, category, details) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $name, $room, $contact, $cat, $details);
$stmt->execute();

reply(true, 'Thank you, ' . $name . '. Your request was sent. Maintenance will check it soon.');
