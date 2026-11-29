<?php
include "config.php";
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id      = (int)($_POST['id'] ?? 0);
        $name    = trim($_POST['full_name'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $room_id = (int)($_POST['room_id'] ?? 0);
        $room_id = $room_id > 0 ? $room_id : null;

        $ok = true;
        if ($name === '') {
            flash("Resident name is required.", "error");
            $ok = false;
        }

        // Check the room still has a free bed (ignore this student's own bed)
        if ($ok && $room_id !== null) {
            $st = $conn->prepare("SELECT r.capacity,
                (SELECT COUNT(*) FROM students s WHERE s.room_id = r.id AND s.id <> ?) occupied
                FROM rooms r WHERE r.id = ?");
            $st->bind_param("ii", $id, $room_id);
            $st->execute();
            $info = $st->get_result()->fetch_assoc();
            if (!$info || $info['occupied'] >= $info['capacity']) {
                flash("That room is full or does not exist.", "error");
                $ok = false;
            }
        }

        if ($ok) {
            if ($id > 0) {
                $st = $conn->prepare("UPDATE students SET full_name=?, contact=?, room_id=? WHERE id=?");
                $st->bind_param("ssii", $name, $contact, $room_id, $id);
                $st->execute();
                flash("Resident updated.");
            } else {
                $st = $conn->prepare("INSERT INTO students (full_name, contact, room_id) VALUES (?,?,?)");
                $st->bind_param("ssi", $name, $contact, $room_id);
                $st->execute();
                flash("Resident added.");
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $conn->prepare("DELETE FROM students WHERE id=?");
        $st->bind_param("i", $id);
        $st->execute();
        flash("Resident deleted.");
    }
    header("Location: " . BASE_URL . "/students.php");
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = $conn->prepare("SELECT * FROM students WHERE id=?");
    $eid = (int)$_GET['edit'];
    $st->bind_param("i", $eid);
    $st->execute();
    $edit = $st->get_result()->fetch_assoc();
}

$room_options = $conn->query("SELECT id, room_number FROM rooms ORDER BY room_number");
$list = $conn->query("SELECT s.*, r.room_number
                      FROM students s LEFT JOIN rooms r ON r.id = s.room_id
                      ORDER BY s.full_name");

$page_title = "Residents";
$active = "students";
include "includes/header.php";
?>

<div class="page-head">
  <div>
    <h1>Residents</h1>
    <div class="sub">Residents and their room assignments</div>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#formModal">
    <i class="bi bi-plus-lg"></i> Add resident
  </button>
</div>

<div class="panel">
  <div class="mb-3" style="max-width: 320px">
    <input type="text" class="form-control" data-search="studentsTable" placeholder="Search residents...">
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle stack" id="studentsTable">
      <thead><tr><th>Name</th><th>Contact</th><th>Room</th><th></th></tr></thead>
      <tbody>
      <?php if ($list->num_rows === 0): ?>
        <tr><td colspan="4" class="empty-row">No residents yet. Click "Add resident" to create one.</td></tr>
      <?php endif; ?>
      <?php while ($s = $list->fetch_assoc()): ?>
        <tr>
          <td data-label="Name"><?= e($s['full_name']) ?></td>
          <td data-label="Contact"><?= e($s['contact']) ?></td>
          <td data-label="Room">
            <?php if ($s['room_number']): ?>
              <span class="badge-soft ok"><?= e($s['room_number']) ?></span>
            <?php else: ?>
              <span class="text-secondary">Unassigned</span>
            <?php endif; ?>
          </td>
          <td class="actions">
            <a class="btn btn-soft btn-sm" href="students.php?edit=<?= (int)$s['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></a>
            <form method="post" data-confirm="Delete <?= e($s['full_name']) ?>? Their payments are deleted too.">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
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
     <?= $edit ? 'data-autoshow="1" data-return="students.php"' : '' ?>>
  <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= $edit ? "Edit resident" : "Add a resident" ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="mb-3">
          <label class="form-label">Full name</label>
          <input type="text" class="form-control" name="full_name" required value="<?= e($edit['full_name'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Contact</label>
          <input type="text" class="form-control" name="contact" value="<?= e($edit['contact'] ?? '') ?>">
        </div>
        <div>
          <label class="form-label">Room</label>
          <select class="form-select" name="room_id">
            <option value="0">Unassigned</option>
            <?php while ($o = $room_options->fetch_assoc()): ?>
              <option value="<?= (int)$o['id'] ?>" <?= ($edit['room_id'] ?? null) == $o['id'] ? 'selected' : '' ?>>
                <?= e($o['room_number']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary"><?= $edit ? "Update" : "Add resident" ?></button>
      </div>
    </form>
  </div>
</div>

<?php include "includes/footer.php"; ?>
