<?php
/**
 * SiStok Pro - Proses Update User
 */
require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
    $userModel = new User();
    $result = $userModel->update((int)($_POST['id'] ?? 0), [
        'nama'      => trim($_POST['nama'] ?? ''),
        'username'  => trim($_POST['username'] ?? ''),
        'password'  => $_POST['password'] ?? '',
        'email'     => trim($_POST['email'] ?? ''),
        'role'      => $_POST['role'] ?? '',
        'is_active' => (int)($_POST['is_active'] ?? 1),
    ]);
    if ($result['success']) {
        $_SESSION['flash_success'] = $result['message'];
    } else {
        $_SESSION['flash_error'] = $result['message'];
    }
}

header('Location: ' . BASE_URL . '/users/index.php');
exit;
