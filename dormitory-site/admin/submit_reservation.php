<?php
// Public endpoint: visitors reserve a bed from the website (no login needed).
include "config.php";
header('Content-Type: application/json; charset=utf-8');
function reply($ok, $msg, $code = 200) { http_response_code($code); echo json_encode(['ok' => $ok, 'message' => $msg]); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(false, 'Invalid request.', 405);
if (!empty($_POST['website'])) reply(true, 'Thank you.');

$rooms   = ['Comfort Twin' => 2, 'Study Twin' => 2, 'Social Studio' => 4, 'Garden Quad' => 4];   // keep in sync with src/App.tsx
$name    = mb_substr(trim($_POST['name'] ?? ''), 0, 100);
$contact = mb_substr(trim($_POST['contact'] ?? ''), 0, 50);
$room    = $_POST['room'] ?? '';
$date    = $_POST['date'] ?? '';
$months  = (int)($_POST['months'] ?? 0);

$d = DateTime::createFromFormat('Y-m-d', $date);
if ($name === '' || $contact === '' || !isset($rooms[$room]) || !$d || $d->format('Y-m-d') !== $date || $months < 1 || $months > 36) {
    reply(false, 'Please choose a room and fill in your name, contact number and move-in date.', 422);
}
$persons = $rooms[$room];
$stmt = $conn->prepare("INSERT INTO reservations (full_name, contact, room_name, persons, move_in, months) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssisi", $name, $contact, $room, $persons, $date, $months);
$stmt->execute();
reply(true, 'Thank you, ' . $name . '. Your reservation for the ' . $room . ' was received. We will contact you to confirm.');
