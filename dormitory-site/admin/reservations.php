<?php
include "config.php";
require_login();
$statuses = ['Pending', 'Confirmed', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'status' && in_array($_POST['status'] ?? '', $statuses, true)) {
        $s = $_POST['status'];
        $st = $conn->prepare("UPDATE reservations SET status = ? WHERE id = ?");
        $st->bind_param("si", $s, $id); $st->execute();
        flash("Reservation marked " . $s . ".");
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $st = $conn->prepare("DELETE FROM reservations WHERE id = ?");
        $st->bind_param("i", $id); $st->execute();
        flash("Reservation deleted.");
    }
    $back = in_array($_GET['status'] ?? '', $statuses, true) ? '?status=' . urlencode($_GET['status']) : '';
    header("Location: " . BASE_URL . "/reservations.php" . $back);
    exit;
}

$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$counts = ['' => 0, 'Pending' => 0, 'Confirmed' => 0, 'Cancelled' => 0];
foreach ($conn->query("SELECT status, COUNT(*) c FROM reservations GROUP BY status") as $r) {
    $counts[$r['status']] = (int)$r['c']; $counts[''] += (int)$r['c'];
}
if ($filter !== '') {
    $st = $conn->prepare("SELECT * FROM reservations WHERE status = ? ORDER BY created_at DESC");
    $st->bind_param("s", $filter); $st->execute(); $rows = $st->get_result();
} else {
    $rows = $conn->query("SELECT * FROM reservations ORDER BY FIELD(status,'Pending','Confirmed','Cancelled'), created_at DESC");
}
$page_title = 'Reservations'; $active = 'reservations';
include "includes/header.php";
?>
<div class="page-head"><div><h1>Reservations</h1><div class="sub">Bed reservations sent from the website. Contact the person, then mark it Confirmed.</div></div></div>
<div>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ([''=>'All'] + array_combine($statuses, $statuses) as $key => $label): ?>
      <a class="btn btn-sm <?= $filter === $key ? 'btn-primary' : 'btn-soft' ?>" href="<?= BASE_URL ?>/reservations.php<?= $key !== '' ? '?status=' . urlencode($key) : '' ?>"><?= e($label) ?> (<?= $counts[$key] ?>)</a>
    <?php endforeach; ?>
  </div>
  <div class="table-responsive panel">
    <table class="table align-middle mb-0">
      <thead><tr><th>Sent</th><th>Name</th><th>Room</th><th>Move in</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if ($rows->num_rows === 0): ?><tr><td colspan="6" class="text-center py-4 text-secondary">No reservations here.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="small text-nowrap"><?= e(date('M j, g:i A', strtotime($r['created_at']))) ?></td>
          <td><?= e($r['full_name']) ?><div class="small text-secondary"><?= e($r['contact']) ?></div></td>
          <td><b><?= e($r['room_name']) ?></b><div class="small text-secondary"><?= (int)$r['persons'] ?> persons per room</div></td>
          <td class="text-nowrap"><?= e(date('M j, Y', strtotime($r['move_in']))) ?><div class="small text-secondary"><?= (int)$r['months'] ?> month<?= $r['months'] > 1 ? 's' : '' ?></div></td>
          <td>
            <form method="post">
              <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <select name="status" class="form-select form-select-sm" style="min-width:120px" onchange="this.form.submit()" aria-label="Status">
                <?php foreach ($statuses as $s): ?><option <?= $r['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
              </select>
            </form>
            <span class="pill s-<?= e(strtolower($r['status'])) ?> mt-2 d-inline-flex"><?= e($r['status']) ?></span>
          </td>
          <td class="text-end">
            <form method="post" onsubmit="return confirm('Delete this reservation?')">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-soft" aria-label="Delete"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include "includes/footer.php"; ?>
