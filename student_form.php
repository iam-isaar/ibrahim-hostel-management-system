<?php
require __DIR__ . '/includes/init.php';
require_login();
$id = (int) in('id');
$fields = ['student_name' => 'Student name', 'father_name' => 'Father name', 'cnic' => 'Student CNIC', 'bform_number' => 'B-Form number',
  'contact_number' => 'Contact number', 'guardian_name' => 'Guardian name', 'guardian_contact' => 'Guardian contact', 'address' => 'Address',
  'admission_date' => 'Admission date', 'monthly_fee' => 'Monthly fee (PKR)'];
$s = $id ? q('SELECT * FROM students WHERE id = ?', [$id])->fetch() : [];
if ($id && !$s) redirect('students.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $k => $l) {
        $s[$k] = in($k);
        if ($s[$k] === '' && $k !== 'cnic' && $k !== 'bform_number') $error = "$l is required.";
    }
    $s['status'] = in('status'); $s['room_id'] = (int) in('room_id') ?: null;
    if ($s['status'] === 'Left') $s['room_id'] = null; // leaving frees the bed
    $new = null;
    if (!$error) {
        if ($s['cnic'] === '' && $s['bform_number'] === '') $error = 'Enter a CNIC or a B-Form number.';
        foreach (['cnic', 'bform_number'] as $k) if ($s[$k] !== '' && !preg_match('/^\d{5}-?\d{7}-?\d$/', $s[$k])) $error = $fields[$k] . ' must have 13 digits.';
        foreach (['contact_number', 'guardian_contact'] as $k) if (!preg_match('/^\+?[\d-]{10,15}$/', $s[$k])) $error = $fields[$k] . ' is not a valid phone number.';
        if (!valid_date($s['admission_date'])) $error = 'Enter a valid admission date.';
        if (!is_numeric($s['monthly_fee']) || $s['monthly_fee'] < 0 || $s['monthly_fee'] > 9999999) $error = 'Enter a valid monthly fee.';
        if (!in_array($s['status'], ['Active', 'Inactive', 'Left'], true)) $error = 'Choose a status.';
    }
    $file = $_FILES['photo'] ?? null;
    if (!$error && $file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = $file['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
        if (!isset($types[$mime]) || $file['size'] > 2097152) $error = 'Photo must be JPG, PNG or WEBP, up to 2 MB.';
        else {
            $new = bin2hex(random_bytes(12)) . '.' . $types[$mime];
            if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/uploads/students/$new")) { $error = 'Photo could not be saved.'; $new = null; }
        }
    }
    if (!$error) {
        // same CNIC with or without dashes counts as one
        foreach (['cnic', 'bform_number'] as $k) { $d = str_replace('-', '', $s[$k]); $s[$k] = $d === '' ? null : substr($d, 0, 5) . '-' . substr($d, 5, 7) . '-' . substr($d, 12); }
        try {
            db()->beginTransaction();
            if ($s['room_id']) {
                $cap = q('SELECT capacity FROM rooms WHERE id = ? FOR UPDATE', [$s['room_id']])->fetchColumn();
                $used = q('SELECT COUNT(*) FROM students WHERE room_id = ? AND id <> ?', [$s['room_id'], $id])->fetchColumn();
                if ($cap === false || $used >= $cap) throw new RuntimeException('That room is full.');
            }
            $cols = array_merge(array_keys($fields), ['status', 'room_id', 'photo']);
            $old = $s['photo'] ?? null; $s['photo'] = $new ?? $old;
            $vals = array_map(fn($c) => $s[$c], $cols);
            if ($id) q('UPDATE students SET ' . implode('=?, ', $cols) . '=? WHERE id=?', [...$vals, $id]);
            else q('INSERT INTO students (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', $vals);
            db()->commit();
            if ($new && $old) @unlink(__DIR__ . '/uploads/students/' . basename($old));
            flash('Student saved.'); redirect('students.php');
        } catch (RuntimeException $ex) { // PDOException is a RuntimeException too
            db()->rollBack();
            if ($new) { @unlink(__DIR__ . "/uploads/students/$new"); $s['photo'] = $old ?? null; }
            if ($ex instanceof PDOException && $ex->getCode() !== '23000') throw $ex;
            $error = $ex instanceof PDOException ? 'This CNIC or B-Form is already registered.' : $ex->getMessage();
        }
    }
}
$rooms = q('SELECT r.id, r.room_number, r.capacity - COUNT(s.id) free FROM rooms r LEFT JOIN students s ON s.room_id = r.id GROUP BY r.id, r.room_number, r.capacity ORDER BY r.room_number')->fetchAll();
$title = $id ? 'Edit student' : 'Add student'; require 'includes/header.php';
if ($error) echo '<div class="alert alert-danger">' . e($error) . '</div>';
?>
<form method="post" enctype="multipart/form-data" class="panel p-3 row g-3 mx-0"><?= csrf() ?>
<?php foreach ($fields as $k => $l): $type = $k === 'admission_date' ? 'date' : ($k === 'monthly_fee' ? 'number' : 'text'); ?>
  <div class="col-md-6"><label class="form-label"><?= $l ?></label><input type="<?= $type ?>" name="<?= $k ?>" value="<?= e($s[$k] ?? '') ?>" class="form-control" <?= $k === 'cnic' || $k === 'bform_number' ? '' : 'required' ?> <?= $type === 'number' ? 'min="0" step="0.01"' : '' ?>></div>
<?php endforeach; ?>
  <div class="col-md-6"><label class="form-label">Room</label><select name="room_id" class="form-select"><option value="">No room</option>
  <?php foreach ($rooms as $r): $mine = ($s['room_id'] ?? 0) == $r['id']; ?><option value="<?= $r['id'] ?>" <?= $mine ? 'selected' : ($r['free'] > 0 ? '' : 'disabled') ?>><?= e($r['room_number']) ?> (<?= (int) $r['free'] ?> free)</option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select">
  <?php foreach (['Active', 'Inactive', 'Left'] as $o): ?><option <?= ($s['status'] ?? '') === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Student photo</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
  <div class="col-12"><button class="btn btn-gold">Save student</button> <a href="students.php" class="btn btn-link">Cancel</a></div>
</form>
<?php require 'includes/footer.php';
