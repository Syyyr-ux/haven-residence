<?php
include "config.php";
$page_title = "Search & Reports";
$active = "reports";
include "includes/header.php";

$one = fn($sql) => $conn->query($sql)->fetch_assoc();
$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';

$results = ['students' => null, 'rooms' => null, 'payments' => null, 'requests' => null];
if ($q !== '') {
    $st = $conn->prepare("SELECT s.full_name, s.contact, r.room_number FROM students s LEFT JOIN rooms r ON r.id = s.room_id
                          WHERE s.full_name LIKE ? OR s.contact LIKE ? OR r.room_number LIKE ? ORDER BY s.full_name LIMIT 25");
    $st->bind_param("sss", $like, $like, $like); $st->execute();
    $results['students'] = $st->get_result();

    $st = $conn->prepare("SELECT r.room_number, r.capacity, r.monthly_rate, COUNT(s.id) occupied FROM rooms r
                          LEFT JOIN students s ON s.room_id = r.id WHERE r.room_number LIKE ? GROUP BY r.id ORDER BY r.room_number LIMIT 25");
    $st->bind_param("s", $like); $st->execute();
    $results['rooms'] = $st->get_result();

    $st = $conn->prepare("SELECT p.amount, p.paid_on, p.note, s.full_name FROM payments p JOIN students s ON s.id = p.student_id
                          WHERE s.full_name LIKE ? OR p.note LIKE ? ORDER BY p.paid_on DESC LIMIT 25");
    $st->bind_param("ss", $like, $like); $st->execute();
    $results['payments'] = $st->get_result();

    $st = $conn->prepare("SELECT tenant_name, room_number, category, details, status FROM maintenance_requests
                          WHERE tenant_name LIKE ? OR room_number LIKE ? OR category LIKE ? OR details LIKE ? ORDER BY created_at DESC LIMIT 25");
    $st->bind_param("ssss", $like, $like, $like, $like); $st->execute();
    $results['requests'] = $st->get_result();
}

// Summary report
$rooms    = $one("SELECT COUNT(*) c, COALESCE(SUM(capacity),0) cap FROM rooms");
$students = (int)$one("SELECT COUNT(*) c FROM students")['c'];
$housed   = (int)$one("SELECT COUNT(*) c FROM students WHERE room_id IS NOT NULL")['c'];
$total    = (float)$one("SELECT COALESCE(SUM(amount),0) s FROM payments")['s'];
$month    = (float)$one("SELECT COALESCE(SUM(amount),0) s FROM payments WHERE YEAR(paid_on)=YEAR(CURDATE()) AND MONTH(paid_on)=MONTH(CURDATE())")['s'];
$byStatus = $conn->query("SELECT status, COUNT(*) c FROM maintenance_requests GROUP BY status");
$cap = (int)$rooms['cap'];
$occPct = $cap > 0 ? round($housed / $cap * 100) : 0;
?>
<div class="page-head">
  <div>
    <h1>Search &amp; Reports</h1>
    <div class="sub">Search residents, rooms, payments and requests, or review the summary below.</div>
  </div>
  <div class="quick"><button type="button" class="btn btn-soft" onclick="window.print()"><i class="bi bi-printer"></i> Print report</button></div>
</div>

<form class="panel" method="get">
  <div class="input-group">
    <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search by name, room number, contact, note..." autofocus>
    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
  </div>
</form>

<?php if ($q !== ''): ?>
  <?php
  $sections = [
    'students' => ['Residents', ['Name','Contact','Room'], fn($r) => [e($r['full_name']), e($r['contact']), $r['room_number'] ? e($r['room_number']) : 'Unassigned']],
    'rooms'    => ['Rooms', ['Room','Occupied','Rate'], fn($r) => [e($r['room_number']), (int)$r['occupied'] . ' / ' . (int)$r['capacity'], '&#8369;' . number_format((float)$r['monthly_rate'], 2)]],
    'payments' => ['Payments', ['Resident','Amount','Date','Note'], fn($r) => [e($r['full_name']), '&#8369;' . number_format((float)$r['amount'], 2), e(date('M j, Y', strtotime($r['paid_on']))), e($r['note'])]],
    'requests' => ['Maintenance requests', ['Tenant','Room','Issue','Status'], fn($r) => [e($r['tenant_name']), e($r['room_number']), e($r['category']) . ' - ' . e(mb_strimwidth($r['details'], 0, 50, '...')), e($r['status'])]],
  ];
  foreach ($sections as $key => [$title, $heads, $row]): $res = $results[$key]; ?>
  <div class="panel">
    <div class="panel-head"><h2><?= $title ?> <small class="text-muted">(<?= $res->num_rows ?>)</small></h2></div>
    <div class="table-wrap"><table class="table mini align-middle">
      <thead><tr><?php foreach ($heads as $h) echo '<th>' . $h . '</th>'; ?></tr></thead>
      <tbody>
      <?php if ($res->num_rows === 0): ?><tr><td colspan="<?= count($heads) ?>" class="empty-row">No matches.</td></tr><?php endif; ?>
      <?php foreach ($res as $r): ?><tr><?php foreach ($row($r) as $cell) echo '<td>' . $cell . '</td>'; ?></tr><?php endforeach; ?>
      </tbody></table></div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon"><i class="bi bi-people"></i></div><div><div class="stat-num"><?= $students ?></div><div class="stat-label">Residents</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card tone-green"><div class="stat-icon"><i class="bi bi-house-check"></i></div><div><div class="stat-num"><?= $occPct ?>%</div><div class="stat-label">Occupancy (<?= $housed ?>/<?= $cap ?> beds)</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card tone-amber"><div class="stat-icon"><i class="bi bi-cash-stack"></i></div><div><div class="stat-num">&#8369;<?= number_format($month, 0) ?></div><div class="stat-label">Collected this month</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card tone-coral"><div class="stat-icon"><i class="bi bi-cash-coin"></i></div><div><div class="stat-num">&#8369;<?= number_format($total, 0) ?></div><div class="stat-label">Collected all time</div></div></div></div>
</div>

<div class="panel">
  <div class="panel-head"><h2>Maintenance requests by status</h2></div>
  <?php if ($byStatus->num_rows === 0): ?><p class="empty-row">No requests yet.</p><?php endif; ?>
  <?php foreach ($byStatus as $b): ?>
    <div class="occ"><div class="top"><b><?= e($b['status']) ?></b><span><?= (int)$b['c'] ?></span></div></div>
  <?php endforeach; ?>
</div>
<?php include "includes/footer.php"; ?>
