<?php
require __DIR__ . '/includes/init.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = in('action'); $id = (int) in('id');
    db()->beginTransaction();
    $cap = q('SELECT capacity FROM rooms WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
    $used = (int) q('SELECT COUNT(*) FROM students WHERE room_id = ?', [$id])->fetchColumn();
    $msg = ''; $type = 'success';
    if ($action === 'save') {
        $no = in('room_number'); $new = (int) in('capacity');
        if ($no === '' || strlen($no) > 20 || $new < 1 || $new > 50) [$msg, $type] = ['Enter a room number and a capacity from 1 to 50.', 'danger'];
        elseif ($new < $used) [$msg, $type] = ["Capacity cannot be below $used occupied beds.", 'danger'];
        elseif (q('SELECT COUNT(*) FROM rooms WHERE room_number = ? AND id <> ?', [$no, $id])->fetchColumn()) [$msg, $type] = ['That room number already exists.', 'danger'];
        else {
            $id ? q('UPDATE rooms SET room_number=?, capacity=? WHERE id=?', [$no, $new, $id]) : q('INSERT INTO rooms (room_number, capacity) VALUES (?,?)', [$no, $new]);
            $msg = 'Room saved.';
        }
    } elseif ($action === 'delete') {
        if ($used) [$msg, $type] = ['Only empty rooms can be deleted.', 'danger'];
        else { q('DELETE FROM rooms WHERE id = ?', [$id]); $msg = 'Room deleted.'; }
    } elseif ($action === 'assign') {
        if ($cap === false || $used >= $cap) [$msg, $type] = ['That room is full or missing.', 'danger'];
        else { q("UPDATE students SET room_id = ? WHERE id = ? AND status <> 'Left'", [$id, (int) in('student_id')]); $msg = 'Student assigned.'; }
    }
    db()->commit(); flash($msg, $type); redirect('rooms.php');
}
$rooms = q('SELECT r.*, COUNT(s.id) used FROM rooms r LEFT JOIN students s ON s.room_id = r.id GROUP BY r.id ORDER BY r.room_number')->fetchAll();
$students = q("SELECT s.id, s.student_name, s.father_name, r.room_number FROM students s LEFT JOIN rooms r ON r.id = s.room_id WHERE s.status <> 'Left' ORDER BY s.student_name")->fetchAll();
$title = 'Rooms'; require 'includes/header.php';
?>
<form method="post" class="panel p-3 row g-2 mx-0 mb-3"><?= csrf() ?><input type="hidden" name="action" value="save">
  <div class="col-md-5"><input name="room_number" class="form-control" placeholder="Room number" required></div>
  <div class="col-md-4"><input type="number" name="capacity" min="1" max="50" class="form-control" placeholder="Capacity" required></div>
  <div class="col-md-3"><button class="btn btn-gold w-100">Add room</button></div></form>
<form method="post" class="panel p-3 row g-2 mx-0 mb-3"><?= csrf() ?><input type="hidden" name="action" value="assign">
  <div class="col-md-5"><select name="student_id" class="form-select" required><option value="">Choose student</option>
  <?php foreach ($students as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['student_name'] . ' s/o ' . $s['father_name'] . ($s['room_number'] ? ' (room ' . $s['room_number'] . ')' : '')) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><select name="id" class="form-select" required><option value="">Choose room</option>
  <?php foreach ($rooms as $r) if ($r['used'] < $r['capacity']) echo '<option value="' . $r['id'] . '">' . e($r['room_number']) . '</option>'; ?></select></div>
  <div class="col-md-3"><button class="btn btn-outline-dark w-100">Assign to room</button></div></form>
<div class="row g-3"><?php foreach ($rooms as $r): ?><div class="col-md-6 col-xl-4"><div class="panel stat p-3">
  <p><?= (int) $r['used'] ?> occupied, <?= $r['capacity'] - $r['used'] ?> available</p>
  <form method="post" class="d-flex gap-2 mb-2"><?= csrf() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $r['id'] ?>">
    <input name="room_number" value="<?= e($r['room_number']) ?>" class="form-control" aria-label="Room number" required>
    <input type="number" name="capacity" value="<?= $r['capacity'] ?>" min="1" max="50" class="form-control" aria-label="Capacity" required>
    <button class="btn btn-gold btn-sm">Update</button></form>
  <?php if (!$r['used']): ?><form method="post" data-confirm="Delete this room?"><?= csrf() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif; ?>
</div></div><?php endforeach; ?></div>
<?php require 'includes/footer.php';
