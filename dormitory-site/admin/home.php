<?php
include "config.php";
$page_title = "Dashboard";
$active = "home";
include "includes/header.php";

$one = fn($sql) => $conn->query($sql)->fetch_assoc();
$rooms     = $one("SELECT COUNT(*) c, COALESCE(SUM(capacity),0) cap FROM rooms");
$students  = (int)$one("SELECT COUNT(*) c FROM students")['c'];
$housed    = (int)$one("SELECT COUNT(*) c FROM students WHERE room_id IS NOT NULL")['c'];
$month     = $one("SELECT COALESCE(SUM(amount),0) s FROM payments WHERE YEAR(paid_on)=YEAR(CURDATE()) AND MONTH(paid_on)=MONTH(CURDATE())")['s'];
$available = max(0, (int)$rooms['cap'] - $housed);
$pendRes   = (int)$one("SELECT COUNT(*) c FROM reservations WHERE status='Pending'")['c'];
$openReq   = (int)$one("SELECT COUNT(*) c FROM maintenance_requests WHERE status<>'Done'")['c'];

$resList = $conn->query("SELECT * FROM reservations ORDER BY FIELD(status,'Pending','Confirmed','Cancelled'), created_at DESC LIMIT 5");
$reqList = $conn->query("SELECT * FROM maintenance_requests WHERE status<>'Done' ORDER BY created_at DESC LIMIT 5");
$payList = $conn->query("SELECT p.amount, p.paid_on, s.full_name FROM payments p JOIN students s ON s.id = p.student_id ORDER BY p.paid_on DESC, p.id DESC LIMIT 5");
$occ     = $conn->query("SELECT r.room_number, r.capacity, COUNT(s.id) occupied FROM rooms r LEFT JOIN students s ON s.room_id = r.id GROUP BY r.id ORDER BY r.room_number LIMIT 8");

function pill($s) { return '<span class="pill s-' . e(strtolower(str_replace(' ', '-', $s))) . '">' . e($s) . '</span>'; }
$h = (int)date('G');
$greet = $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
?>
<div class="page-head">
  <div>
    <h1><?= $greet ?>, <?= e($_SESSION['admin']) ?></h1>
    <div class="sub"><?= date('l, F j, Y') ?> &middot; here is what is happening in your dormitory.</div>
  </div>
  <div class="quick">
    <a class="btn btn-primary" href="<?= BASE_URL ?>/students.php"><i class="bi bi-person-plus"></i> Residents</a>
    <a class="btn btn-soft" href="<?= BASE_URL ?>/payments.php"><i class="bi bi-cash-coin"></i> Payments</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-4"><div class="stat-card"><div class="stat-icon"><i class="bi bi-door-open"></i></div><div><div class="stat-num"><?= (int)$rooms['c'] ?></div><div class="stat-label">Rooms</div></div></div></div>
  <div class="col-6 col-xl-4"><div class="stat-card"><div class="stat-icon"><i class="bi bi-people"></i></div><div><div class="stat-num"><?= $students ?></div><div class="stat-label">Residents</div></div></div></div>
  <div class="col-6 col-xl-4"><div class="stat-card tone-green"><div class="stat-icon"><i class="bi bi-house-check"></i></div><div><div class="stat-num"><?= $available ?></div><div class="stat-label">Beds available</div></div></div></div>
  <div class="col-6 col-xl-4"><div class="stat-card tone-amber"><div class="stat-icon"><i class="bi bi-cash-stack"></i></div><div><div class="stat-num">&#8369;<?= number_format((float)$month, 0) ?></div><div class="stat-label">Collected this month</div></div></div></div>
  <div class="col-6 col-xl-4"><div class="stat-card tone-coral"><div class="stat-icon"><i class="bi bi-calendar-check"></i></div><div><div class="stat-num"><?= $pendRes ?></div><div class="stat-label">Pending reservations</div></div></div></div>
  <div class="col-6 col-xl-4"><div class="stat-card tone-coral"><div class="stat-icon"><i class="bi bi-wrench"></i></div><div><div class="stat-num"><?= $openReq ?></div><div class="stat-label">Open requests</div></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="panel h-100">
      <div class="panel-head"><h2>Latest reservations</h2><a href="<?= BASE_URL ?>/reservations.php">View all</a></div>
      <div class="table-wrap"><table class="table mini align-middle">
        <thead><tr><th>Name</th><th>Room</th><th>Move in</th><th>Status</th></tr></thead>
        <tbody>
        <?php if ($resList->num_rows === 0): ?><tr><td colspan="4" class="empty-row">No reservations yet.</td></tr><?php endif; ?>
        <?php foreach ($resList as $r): ?>
          <tr><td><?= e($r['full_name']) ?><br><small><?= e($r['contact']) ?></small></td>
              <td><?= e($r['room_name']) ?><br><small><?= (int)$r['persons'] ?> persons</small></td>
              <td class="text-nowrap"><?= e(date('M j, Y', strtotime($r['move_in']))) ?></td>
              <td><?= pill($r['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="panel h-100">
      <div class="panel-head"><h2>Room occupancy</h2><a href="<?= BASE_URL ?>/rooms.php">Manage</a></div>
      <?php if ($occ->num_rows === 0): ?><p class="empty-row">No rooms yet.</p><?php endif; ?>
      <?php foreach ($occ as $o): $pct = $o['capacity'] > 0 ? min(100, round($o['occupied'] / $o['capacity'] * 100)) : 0; ?>
        <div class="occ">
          <div class="top"><b>Room <?= e($o['room_number']) ?></b><span><?= (int)$o['occupied'] ?> / <?= (int)$o['capacity'] ?></span></div>
          <div class="progress" role="progressbar" aria-label="Room <?= e($o['room_number']) ?> occupancy" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="panel h-100">
      <div class="panel-head"><h2>Open maintenance requests</h2><a href="<?= BASE_URL ?>/requests.php">View all</a></div>
      <div class="table-wrap"><table class="table mini align-middle">
        <thead><tr><th>Issue</th><th>Room</th><th>Tenant</th><th>Status</th></tr></thead>
        <tbody>
        <?php if ($reqList->num_rows === 0): ?><tr><td colspan="4" class="empty-row">Nothing to fix right now.</td></tr><?php endif; ?>
        <?php foreach ($reqList as $r): ?>
          <tr><td><b><?= e($r['category']) ?></b><br><small><?= e(mb_strimwidth($r['details'], 0, 46, '...')) ?></small></td>
              <td><?= e($r['room_number']) ?></td><td><?= e($r['tenant_name']) ?></td><td><?= pill($r['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="panel h-100">
      <div class="panel-head"><h2>Recent payments</h2><a href="<?= BASE_URL ?>/payments.php">View all</a></div>
      <div class="table-wrap"><table class="table mini align-middle">
        <thead><tr><th>Resident</th><th>Amount</th><th>Date</th></tr></thead>
        <tbody>
        <?php if ($payList->num_rows === 0): ?><tr><td colspan="3" class="empty-row">No payments yet.</td></tr><?php endif; ?>
        <?php foreach ($payList as $p): ?>
          <tr><td><?= e($p['full_name']) ?></td><td>&#8369;<?= number_format((float)$p['amount'], 2) ?></td><td class="text-nowrap"><?= e(date('M j', strtotime($p['paid_on']))) ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </div>
  </div>
</div>
<?php include "includes/footer.php"; ?>
