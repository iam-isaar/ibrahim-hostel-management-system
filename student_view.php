<?php
require __DIR__ . '/includes/init.php';
require_login();
$id = (int) in('id');
$s = q('SELECT s.*, r.room_number FROM students s LEFT JOIN rooms r ON r.id = s.room_id WHERE s.id = ?', [$id])->fetch();
if (!$s) redirect('students.php');
$title = $s['student_name']; require 'includes/header.php';
if ($s['photo']) echo '<img src="uploads/students/' . e($s['photo']) . '" alt="Student photo" class="img-thumbnail mb-3" style="max-width:160px">';
$rows = [];
foreach (['father_name' => 'Father', 'cnic' => 'CNIC', 'bform_number' => 'B-Form', 'contact_number' => 'Contact', 'guardian_name' => 'Guardian',
  'guardian_contact' => 'Guardian contact', 'address' => 'Address', 'room_number' => 'Room', 'admission_date' => 'Admission date', 'status' => 'Status'] as $k => $l) $rows[] = [$l, $s[$k] ?? 'None'];
$rows[] = ['Monthly fee', pkr($s['monthly_fee'])];
table(['Detail', 'Value'], $rows);
echo '<h3 class="h5 mt-4">Fee history</h3>';
$h = q('SELECT f.*, p.payment_date FROM fee_records f LEFT JOIN payments p ON p.fee_record_id = f.id WHERE student_id = ? ORDER BY fee_month DESC', [$id])->fetchAll();
table(['Month', 'Amount', 'Status', 'Paid on'], array_map(fn($f) => [date('M Y', strtotime($f['fee_month'])), pkr($f['amount']), $f['status'], $f['payment_date'] ?? ''], $h));
require 'includes/footer.php';
