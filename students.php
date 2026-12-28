<?php
require __DIR__ . '/includes/init.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) in('id');
    $st = q('SELECT photo FROM students WHERE id = ?', [$id])->fetch();
    if (q('SELECT COUNT(*) FROM fee_records WHERE student_id = ?', [$id])->fetchColumn()) {
        flash('This student has fee history. Edit him and set the status to Left.', 'warning');
    } elseif ($st) {
        q('DELETE FROM students WHERE id = ?', [$id]);
        if ($st['photo']) @unlink(__DIR__ . '/uploads/students/' . basename($st['photo']));
        flash('Student deleted.');
    }
    redirect('students.php');
}
$search = in('search'); $like = "%$search%";
$list = q('SELECT s.*, r.room_number FROM students s LEFT JOIN rooms r ON r.id = s.room_id
  WHERE s.student_name LIKE ? OR s.father_name LIKE ? OR s.cnic LIKE ? OR s.bform_number LIKE ? OR s.contact_number LIKE ? OR r.room_number LIKE ?
  ORDER BY s.student_name', array_fill(0, 6, $like))->fetchAll();
$title = 'Students'; require 'includes/header.php';
?>
<form class="d-flex gap-2 mb-3"><input name="search" value="<?= e($search) ?>" class="form-control" placeholder="Name, CNIC, B-Form, phone or room">
<button class="btn btn-outline-dark">Search</button><a href="student_form.php" class="btn btn-gold text-nowrap">Add student</a></form>
<div class="table-responsive panel"><table class="table align-middle mb-0">
<thead><tr><th>Name</th><th>Father</th><th>Contact</th><th>Room</th><th>Fee</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($list as $s): ?><tr>
  <td><?= e($s['student_name']) ?></td><td><?= e($s['father_name']) ?></td><td><?= e($s['contact_number']) ?></td>
  <td><?= e($s['room_number'] ?? 'None') ?></td><td><?= pkr($s['monthly_fee']) ?></td><td><?= e($s['status']) ?></td>
  <td class="text-nowrap"><a class="btn btn-sm btn-outline-dark" href="student_view.php?id=<?= $s['id'] ?>">View</a>
    <a class="btn btn-sm btn-gold" href="student_form.php?id=<?= $s['id'] ?>">Edit</a>
    <form method="post" class="d-inline" data-confirm="Delete this student?"><?= csrf() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td>
</tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="7">No students found.</td></tr><?php endif; ?>
</tbody></table></div>
<?php require 'includes/footer.php';
