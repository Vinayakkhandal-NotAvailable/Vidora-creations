<?php
// middleware/require_creator.php

if (session_status() === PHP_SESSION_NONE) {
    session_name('creator_session');
    session_start();
}

if (!isset($_SESSION['creator']['id'])) {
    header('Location: /auth/login.php');
    exit;
}

if (empty($_SESSION['creator']['verified'])) {
    header('Location: /auth/verify.php');
    exit;
}
