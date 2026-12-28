<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/functions.php';
set_exception_handler(function (Throwable $ex) {
    http_response_code(500);
    exit('Something went wrong. ' . (APP_DEBUG ? e($ex->getMessage()) : ''));
});
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function in(string $k, string $d = ''): string { $v = $_POST[$k] ?? $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function csrf(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', in('csrf'))) {
        http_response_code(400); exit('Form expired. Go back, reload the page and try again.');
    }
}
function flash(string $msg, string $type = 'success'): void { $_SESSION['flash'] = [$msg, $type]; }
function require_login(): void { if (empty($_SESSION['admin_id'])) redirect('login.php'); check_csrf(); }
function valid_date(string $d): bool { $x = DateTime::createFromFormat('!Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function valid_month(string $m): string { return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m) ? $m : date('Y-m'); }
function table(array $head, array $rows): void {
    echo '<div class="table-responsive panel"><table class="table table-hover align-middle mb-0"><thead><tr>';
    foreach ($head as $h) echo '<th>' . e($h) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) { echo '<tr>'; foreach ($r as $c) echo '<td>' . e($c) . '</td>'; echo '</tr>'; }
    if (!$rows) echo '<tr><td colspan="' . count($head) . '" class="text-muted">No records yet.</td></tr>';
    echo '</tbody></table></div>';
}
