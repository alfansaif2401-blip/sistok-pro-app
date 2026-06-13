<?php
/**
 * SiStok Pro - Proses Tambah User
 */
require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
    $userModel = new User();
    $result = $userModel->create([
        'nama'     => trim($_POST['nama'] ?? ''),
        'username' => trim($_POST['username'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'email'    => trim($_POST['email'] ?? ''),
        'role'     => $_POST['role'] ?? Auth::ROLE_STAFF_GUDANG,
    ]);
    if ($result['success']) {
        $_SESSION['flash_success'] = $result['message'];
    } else {
        $_SESSION['flash_error'] = $result['message'];
    }
}

header('Location: ' . BASE_URL . '/users/index.php');
exit;
