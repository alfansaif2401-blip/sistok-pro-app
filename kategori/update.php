<?php
require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole(Auth::ROLE_SUPER_ADMIN);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::verifyCsrf($_POST['csrf_token'] ?? '')) {
    $model  = new Kategori();
    $result = $model->update((int)$_POST['id'], ['nama' => trim($_POST['nama'] ?? ''), 'deskripsi' => trim($_POST['deskripsi'] ?? '')]);
    $_SESSION[$result['success'] ? 'flash_success' : 'flash_error'] = $result['message'];
}

header('Location: ' . BASE_URL . '/kategori/index.php');
exit;
