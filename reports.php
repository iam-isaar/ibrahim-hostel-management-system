<?php
require __DIR__ . '/includes/init.php';
require_login();
$types = ['students' => 'Student report', 'monthly' => 'Monthly fee report', 'paid' => 'Paid students', 'unpaid' => 'Unpaid students', 'rooms' => 'Room report'];
$type = isset($types[in('type')]) ? in('type') : 'students';
$month = valid_month(in('month'));
$title = 'Reports'; require 'includes/header.php';
?>
<form class="d-flex flex-wrap gap-2 mb-3 no-print">
  <select name="type" class="form-select w-auto"><?php foreach ($types as $k => $l) echo "<option value=\"$k\"" . ($k === $type ? ' selected' : '') . ">$l</option>"; ?></select>
  <input type="month" name="month" value="<?= $month ?>" class="form-control w-auto">
  <button class="btn btn-gold">Show report</button>
  <button type="button" class="btn btn-outline-dark" onclick="window.print()">Print</button>
</form>
<h3 class="h5"><?= e(APP_NAME . ': ' . $types[$type]) ?></h3>
<p>Printed <?= date('d M Y') ?><?= in_array($type, ['monthly', 'paid', 'unpaid']) ? ', fee month ' . date('F Y', strtotime("$month-01")) : '' ?></p>
<?php
if ($type === 'students') {
    $r = q('SELECT s.*, r.room_number FROM students s LEFT JOIN rooms r ON r.id = s.room_id ORDER BY s.student_name')->fetchAll();
    table(['Name', 'Father', 'Contact', 'Room', 'Admitted', 'Fee', 'Status'], array_map(fn($s) => [$s['student_name'], $s['father_name'], $s['contact_number'], $s['room_number'] ?? 'None', $s['admission_date'], pkr($s['monthly_fee']), $s['status']], $r));
} elseif ($type === 'rooms') {
    $r = q('SELECT r.room_number, r.capacity, COUNT(s.id) used FROM rooms r LEFT JOIN students s ON s.room_id = r.id GROUP BY r.id ORDER BY r.room_number')->fetchAll();
    table(['Room', 'Capacity', 'Occupied', 'Available'], array_map(fn($x) => [$x['room_number'], $x['capacity'], $x['used'], $x['capacity'] - $x['used']], $r));
} else {
    $sql = 'SELECT s.student_name, s.father_name, s.contact_number, f.amount, f.status, p.payment_date FROM fee_records f
      JOIN students s ON s.id = f.student_id LEFT JOIN payments p ON p.fee_record_id = f.id WHERE f.fee_month = ?';
    $args = ["$month-01"];
    if ($type !== 'monthly') { $sql .= ' AND f.status = ?'; $args[] = ucfirst($type); }
    $r = q($sql . ' ORDER BY s.student_name', $args)->fetchAll();
    table(['Name', 'Father', 'Contact', 'Amount', 'Status', 'Paid on'], array_map(fn($x) => [$x['student_name'], $x['father_name'], $x['contact_number'], pkr($x['amount']), $x['status'], $x['payment_date'] ?? ''], $r));
    $total = array_sum(array_column($r, 'amount'));
    $paid = array_sum(array_column(array_filter($r, fn($x) => $x['status'] === 'Paid'), 'amount'));
    echo '<p class="mt-3 fw-bold">Total ' . pkr($total) . ', collected ' . pkr($paid) . ', outstanding ' . pkr($total - $paid) . '</p>';
}
require 'includes/footer.php';
