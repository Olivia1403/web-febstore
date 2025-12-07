<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUserId   = $_SESSION['user_id']   ?? null;
$currentUserName = $_SESSION['user_name'] ?? null;
$currentUserRole = $_SESSION['role']      ?? null;
