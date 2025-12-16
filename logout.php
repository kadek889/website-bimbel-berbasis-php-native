<?php
/**
 * Logout Handler
 * Sistem Informasi Bimbingan Belajar
 */

require_once __DIR__ . '/config/config.php';

// Destroy session
session_unset();
session_destroy();

// Redirect to login
header("Location: " . BASE_URL . "/login.php");
exit();
?>
