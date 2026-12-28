<?php
require __DIR__ . '/includes/init.php';
require_login();
$month = valid_month(in('month'));
$first = "$month-01";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (in('action') === 'generate') {
        // the unique key plus INSERT IGNORE blocks duplicates
        $n = q("INSERT IGNORE INTO fee_records (student_id, fee_month, amount)
                SELECT id, ?, monthly_fee FROM students WHERE status = 'Active' AND admission_date <= LAST_DAY(?)", [$first, $first])->rowCount();
        flash("$n new fee record(s) generated.");
    } else {
        $id = (int) in('id'); $date = in('payment_date');
        if (!valid_date($date) || $date > date('Y-m-d')) flash('Choose a valid payment date, not in the future.', 'danger');
        else {
            db()->beginTransaction();
            if (q("UPDATE fee_records SET status = 'Paid' WHERE id = ? AND status = 'Unpaid'", [$id])->rowCount()) {
                q('INSERT INTO payments (fee_record_id, amount, payment_date) SELECT id, amount, ? FROM fee_records WHERE id = ?', [$date, $id]);
                flash('Payment recorded.');
            } else flash('This fee is already paid.', 'warning');
            db()->commit();
        }
    }
    redirect("fees.php?month=$month");
}
$rows = q('SELECT f.*, s.student_name, s.father_name, p.payment_date FROM fee_records f JOIN students s ON s.id = f.student_id
  LEFT JOIN payments p ON p.fee_record_id = f.id WHERE f.fee_month = ? ORDER BY s.student_name', [$first])->fetchAll();
$title = 'Fees'; require 'includes/header.php';
?>
<div class="d-flex flex-wrap gap-2 mb-3">
  <form class="d-flex gap-2"><input type="month" name="month" value="<?= $month ?>" class="form-control"><button class="btn btn-outline-dark">Show</button></form>
  <form method="post" action="fees.php?month=<?= $month ?>" data-confirm="Generate fees for <?= $month ?>?"><?= csrf() ?><input type="hidden" name="action" value="generate"><button class="btn btn-gold">Generate fee records</button></form>
</div>
<div class="table-responsive panel"><table class="table align-middle mb-0"><thead><tr><th>Student</th><th>Father</th><th>Amount</th><th>Status</th><th>Payment</th></tr></thead><tbody>
<?php foreach ($rows as $f): ?><tr>
  <td><a href="student_view.php?id=<?= $f['student_id'] ?>"><?= e($f['student_name']) ?></a></td><td><?= e($f['father_name']) ?></td><td><?= pkr($f['amount']) ?></td>
  <td><span class="badge text-bg-<?= $f['status'] === 'Paid' ? 'success' : 'danger' ?>"><?= $f['status'] ?></span></td>
  <td><?php if ($f['status'] === 'Paid'): echo e($f['payment_date']); else: ?>
    <form method="post" action="fees.php?month=<?= $month ?>" class="d-flex gap-2" data-confirm="Record full payment?"><?= csrf() ?><input type="hidden" name="id" value="<?= $f['id'] ?>">
    <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required><button class="btn btn-sm btn-gold text-nowrap">Mark paid</button></form>
  <?php endif; ?></td>
</tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5">No fee records for this month. Generate them first.</td></tr><?php endif; ?>
</tbody></table></div>
<?php require 'includes/footer.php';
