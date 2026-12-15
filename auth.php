<?php
// auth.php - Digunakan di halaman yang harus login
require_once __DIR__ . '/includes/session_helper.php';
dlsb_session_init();

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}
