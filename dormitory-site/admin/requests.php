<?php
include "config.php";
require_login();

$statuses = ['Pending', 'In progress', 'Done'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id     = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'status' && in_array($_POST['status'] ?? '', $statuses, true)) {
        $s  = $_POST['status'];
        $st = $conn->prepare("UPDATE maintenance_requests SET status = ? WHERE id = ?");
        $st->bind_param("si", $s, $id);
        $st->execute();
        flash("Request marked " . $s . ".");
    } elseif ($action === 'delete') {
        $st = $conn->prepare("DELETE FROM maintenance_requests WHERE id = ?");
        $st->bind_param("i", $id);
        $st->execute();
        flash("Request deleted.");
    }
    $back = in_array($_GET['status'] ?? '', $statuses, true) ? '?status=' . urlencode($_GET['status']) : '';
    header("Location: " . BASE_URL . "/requests.php" . $back);
    exit;
}

$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';

$counts = ['' => 0, 'Pending' => 0, 'In progress' => 0, 'Done' => 0];
foreach ($conn->query("SELECT status, COUNT(*) c FROM maintenance_requests GROUP BY status") as $r) {
    $counts[$r['status']] = (int)$r['c'];
    $counts[''] += (int)$r['c'];
}

if ($filter !== '') {
    $st = $conn->prepare("SELECT * FROM maintenance_requests WHERE status = ? ORDER BY created_at DESC");
    $st->bind_param("s", $filter);
    $st->execute();
    $rows = $st->get_result();
} else {
    $rows = $conn->query("SELECT * FROM maintenance_requests ORDER BY FIELD(status,'Pending','In progress','Done'), created_at DESC");
}

$page_title = 'Maintenance Requests';
$active = 'requests';
include "includes/header.php";
?>
<div class="page-head"><div><h1>Maintenance Requests</h1><div class="sub">Problems sent by tenants from the website.</div></div></div>
<div>

  <div class="d-flex flex-wrap gap-2 mb-3">
    <?php foreach ([''=>'All'] + array_combine($statuses, $statuses) as $key => $label): ?>
      <a class="btn btn-sm <?= $filter === $key ? 'btn-primary' : 'btn-soft' ?>"
         href="<?= BASE_URL ?>/requests.php<?= $key !== '' ? '?status=' . urlencode($key) : '' ?>">
        <?= e($label) ?> (<?= $counts[$key] ?>)
      </a>
    <?php endforeach; ?>
  </div>

  <div class="table-responsive panel">
    <table class="table align-middle mb-0">
      <thead><tr><th>Date</th><th>Tenant</th><th>Room</th><th>Issue</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if ($rows->num_rows === 0): ?>
        <tr><td colspan="6" class="text-center py-4 text-secondary">No requests here.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r):
        $badge = ['Pending' => '#fde7e2;color:#b4412c', 'In progress' => '#fff1cf;color:#8a6410', 'Done' => '#dcefe6;color:#2d6b53'][$r['status']] ?? '#eee;color:#333'; ?>
        <tr>
          <td class="small text-nowrap"><?= e(date('M j, g:i A', strtotime($r['created_at']))) ?></td>
          <td><?= e($r['tenant_name']) ?><div class="small text-secondary"><?= e($r['contact']) ?></div></td>
          <td><?= e($r['room_number']) ?></td>
          <td style="max-width:320px"><b><?= e($r['category']) ?></b><div class="small text-secondary"><?= nl2br(e($r['details'])) ?></div></td>
          <td>
            <form method="post" class="d-flex align-items-center gap-2">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="status">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <select name="status" class="form-select form-select-sm" style="min-width:120px" onchange="this.form.submit()" aria-label="Status">
                <?php foreach ($statuses as $s): ?>
                  <option <?= $r['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
              <span class="pill s-<?= e(strtolower(str_replace(' ', '-', $r['status']))) ?> d-none d-lg-inline-flex"><?= e($r['status']) ?></span>
            </form>
          </td>
          <td class="text-end">
            <form method="post" onsubmit="return confirm('Delete this request?')">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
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
