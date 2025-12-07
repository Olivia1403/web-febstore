<?php
require_once __DIR__ . '/../config/auth.php';

if (!$currentUserId) {
    // simpan URL tujuan supaya bisa balik lagi (optional)
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/febstore/index.php';
    header('Location: /febstore/auth/login.php');
    exit;
}
