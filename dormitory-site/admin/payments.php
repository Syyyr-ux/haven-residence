<?php
include "config.php";
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $student = (int)($_POST['student_id'] ?? 0);
        $amount  = (float)($_POST['amount'] ?? 0);
        $date    = $_POST['paid_on'] ?? '';
        $note    = trim($_POST['note'] ?? '');

        $validDate = DateTime::createFromFormat('Y-m-d', $date) !== false;
        if ($student < 1 || $amount <= 0 || !$validDate) {
            flash("Choose a resident, a positive amount and a valid date.", "error");
        } else {
            $st = $conn->prepare("INSERT INTO payments (student_id, amount, paid_on, note) VALUES (?,?,?,?)");
            $st->bind_param("idss", $student, $amount, $date, $note);
            $st->execute();
            flash("Payment recorded.");
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $conn->prepare("DELETE FROM payments WHERE id=?");
        $st->bind_param("i", $id);
        $st->execute();
        flash("Payment deleted.");
    }
    header("Location: " . BASE_URL . "/payments.php");
    exit;
}

$students = $conn->query("SELECT id, full_name FROM students ORDER BY full_name");
$list = $conn->query("SELECT p.*, s.full_name
                      FROM payments p JOIN students s ON s.id = p.student_id
                      ORDER BY p.paid_on DESC, p.id DESC");

$page_title = "Payments";
$active = "payments";
include "includes/header.php";
?>

<div class="page-head">
  <div>
    <h1>Payments</h1>
    <div class="sub">Rent and other payments received</div>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="bi bi-plus-lg"></i> Record payment
  </button>
</div>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-hover align-middle stack">
      <thead><tr><th>Date</th><th>Resident</th><th>Amount</th><th>Note</th><th></th></tr></thead>
      <tbody>
      <?php if ($list->num_rows === 0): ?>
        <tr><td colspan="5" class="empty-row">No payments recorded yet.</td></tr>
      <?php endif; ?>
      <?php while ($p = $list->fetch_assoc()): ?>
        <tr>
          <td data-label="Date"><?= e($p['paid_on']) ?></td>
          <td data-label="Resident"><?= e($p['full_name']) ?></td>
          <td data-label="Amount"><b><?= number_format($p['amount'], 2) ?></b></td>
          <td class="text-secondary" data-label="Note"><?= e($p['note']) ?></td>
          <td class="actions">
            <form method="post" data-confirm="Delete this payment?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button class="btn btn-soft-danger btn-sm" type="submit" title="Delete"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Record payment modal -->
<div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Record a payment</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <div class="mb-3">
          <label class="form-label">Resident</label>
          <select class="form-select" name="student_id" required>
            <option value="">Select resident</option>
            <?php while ($s = $students->fetch_assoc()): ?>
              <option value="<?= (int)$s['id'] ?>"><?= e($s['full_name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-label">Amount</label>
            <input type="number" class="form-control" name="amount" min="0.01" step="0.01" required>
          </div>
          <div class="col-6">
            <label class="form-label">Date paid</label>
            <input type="date" class="form-control" name="paid_on" required value="<?= date('Y-m-d') ?>">
          </div>
        </div>
        <div>
          <label class="form-label">Note (optional)</label>
          <input type="text" class="form-control" name="note" placeholder="e.g. November rent">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save payment</button>
      </div>
    </form>
  </div>
</div>

<?php include "includes/footer.php"; ?>
