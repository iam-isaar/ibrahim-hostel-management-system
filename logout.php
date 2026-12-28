<?php
require __DIR__ . '/includes/init.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $_SESSION = []; session_destroy(); }
redirect('login.php');
