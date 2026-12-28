<?php
require __DIR__ . '/includes/init.php';
require_login();
$s = q("SELECT COUNT(*) total, COALESCE(SUM(status='Active'),0) active FROM students")->fetch();
$f = q("SELECT COALESCE(SUM(IF(status='Paid',amount,0)),0) paid, COALESCE(SUM(IF(status='Unpaid',amount,0)),0) unpaid FROM fee_records")->fetch();
$cards = [
    'Total students' => $s['total'], 'Active students' => $s['active'],
    'Total rooms' => q('SELECT COUNT(*) FROM rooms')->fetchColumn(),
    'Paid fees (all time)' => pkr($f['paid']), 'Unpaid fees (all time)' => pkr($f['unpaid']),
    'Collected this month' => pkr(q("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date,'%Y-%m') = ?", [date('Y-m')])->fetchColumn()),
];
$title = 'Dashboard'; require 'includes/header.php';
echo '<div class="row g-3">';
foreach ($cards as $label => $value) echo '<div class="col-sm-6 col-xl-4"><div class="panel stat p-3">' . e($label) . '<strong>' . e($value) . '</strong></div></div>';
echo '</div>';
require 'includes/footer.php';
