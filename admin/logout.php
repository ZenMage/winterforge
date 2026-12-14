<?php
require __DIR__ . '/_admin.php';

if (is_post() && csrf_check($_POST['csrf'] ?? null)) {
    unset($_SESSION['admin_at'], $_SESSION['admin_last']);
    session_regenerate_id(true);
}
redirect('admin/login.php');
