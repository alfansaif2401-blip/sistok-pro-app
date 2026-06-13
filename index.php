<?php
/**
 * SiStok Pro - Entry Point
 * Redirect ke dashboard jika sudah login, atau ke halaman login.
 */
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['logged_in'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
