<?php
include "config.php";
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id       = (int)($_POST['id'] ?? 0);
        $number   = trim($_POST['room_number'] ?? '');
        $capacity = max(1, (int)($_POST['capacity'] ?? 1));
        $rate     = max(0, (float)($_POST['monthly_rate'] ?? 0));

        if ($number === '') {
            flash("Room number is required.", "error");
        } else {
            try {
                if ($id > 0) {
                    $st = $conn->prepare("UPDATE rooms SET room_number=?, capacity=?, monthly_rate=? WHERE id=?");
                    $st->bind_param("sidi", $number, $capacity, $rate, $id);
                    $st->execute();
                    flash("Room updated.");
                } else {
                    $st = $conn->prepare("INSERT INTO rooms (room_number, capacity, monthly_rate) VALUES (?,?,?)");
                    $st->bind_param("sid", $number, $capacity, $rate);
                    $st->execute();
                    flash("Room added.");
                }
            } catch (mysqli_sql_exception $ex) {
                flash("That room number already exists.", "error");
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $conn->prepare("DELETE FROM rooms WHERE id=?");
        $st->bind_param("i", $id);
        $st->execute();
        flash("Room deleted. Its residents are now unassigned.");
    }
    header("Location: " . BASE_URL . "/rooms.php");
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $conn->prepare("SELECT * FROM rooms WHERE id=?");
    $eid = (int)$_GET['edit'];
    $st->bind_param("i", $eid);
    $st->execute();
    $edit = $st->get_result()->fetch_assoc();
}

$list = $conn->query("SELECT r.*, COUNT(s.id) occupied
                      FROM rooms r LEFT JOIN students s ON s.room_id = r.id
                      GROUP BY r.id ORDER BY r.room_number");

$page_title = "Rooms";
$active = "rooms";
include "includes/header.php";
?>

<div class="page-head">
  <div>
    <h1>Rooms</h1>
    <div class="sub">Manage rooms, beds and monthly rates</div>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="bi bi-plus-lg"></i> Add room
  </button>
</div>

<div class="panel">
  <div class="table-responsive">
    <table class="table table-hover align-middle stack">
      <thead><tr><th>Room</th><th>Occupancy</th><th>Monthly rate</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if ($list->num_rows === 0): ?>
        <tr><td colspan="5" class="empty-row">No rooms yet. Click "Add room" to create one.</td></tr>
      <?php endif; ?>
      <?php while ($r = $list->fetch_assoc()): $full = $r['occupied'] >= $r['capacity']; ?>
        <tr>
          <td data-label="Room"><b><?= e($r['room_number']) ?></b></td>
          <td data-label="Occupancy"><?= (int)$r['occupied'] ?> / <?= (int)$r['capacity'] ?></td>
          <td data-label="Monthly rate"><?= number_format($r['monthly_rate'], 2) ?></td>
          <td data-label="Status"><span class="badge-soft <?= $full ? 'full' : 'ok' ?>"><?= $full ? 'Full' : 'Available' ?></span></td>
          <td class="actions">
            <a class="btn btn-soft btn-sm" href="rooms.php?edit=<?= (int)$r['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></a>
            <form method="post" data-confirm="Delete room <?= e($r['room_number']) ?>?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-soft-danger btn-sm" type="submit" title="Delete"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add / edit modal -->
<div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true"
     <?= $edit ? 'data-autoshow="1" data-return="rooms.php"' : '' ?>>
  <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= $edit ? "Edit room" : "Add a room" ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="mb-3">
          <label class="form-label">Room number</label>
          <input type="text" class="form-control" name="room_number" required value="<?= e($edit['room_number'] ?? '') ?>">
        </div>
        <div class="row g-3">
          <div class="col-6">
            <label class="form-label">Capacity (beds)</label>
            <input type="number" class="form-control" name="capacity" min="1" required value="<?= e($edit['capacity'] ?? 2) ?>">
          </div>
          <div class="col-6">
            <label class="form-label">Monthly rate</label>
            <input type="number" class="form-control" name="monthly_rate" min="0" step="0.01" required value="<?= e($edit['monthly_rate'] ?? '') ?>">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary"><?= $edit ? "Update" : "Add room" ?></button>
      </div>
    </form>
  </div>
</div>

<?php include "includes/footer.php"; ?>
