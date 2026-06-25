<?php
// middleware/require_admin.php

if (session_status() === PHP_SESSION_NONE) {
    session_name('admin_session');
    session_start();
}

if (!isset($_SESSION['admin']['id'])) {
    header('Location: /admin/admin_login.php');
    exit;
}
