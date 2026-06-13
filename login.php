<?php
/**
 * SiStok Pro - Halaman Login
 * ===========================
 * Halaman autentikasi dengan desain premium glassmorphism.
 */

require_once __DIR__ . '/config.php';
require_once ROOT_PATH . '/classes/Database.php';
require_once ROOT_PATH . '/classes/Auth.php';

// Jika sudah login, redirect ke dashboard
if (!empty($_SESSION['logged_in'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$error   = '';
$success = '';

// Handle logout flash message
if (isset($_GET['logout'])) {
    $success = 'Anda berhasil keluar dari sistem.';
}
// Proses form login (POST) - MULTI BYPASS DEMO ACCOUNTS ACTIVE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputUsername = $_POST['username'] ?? '';
    $inputPassword = $_POST['password'] ?? '';

    // 1. BYPASS SUPER ADMIN
    if ($inputUsername === 'superadmin' && $inputPassword === 'admin123') {
        $_SESSION['logged_in'] = true;
        $_SESSION['user_id']   = 1;
        $_SESSION['role']      = 'super_admin';
        $_SESSION['username']  = 'superadmin';

        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
    // 2. BYPASS STAFF GUDANG
    elseif ($inputUsername === 'staff1' && $inputPassword === 'staff123') {
        $_SESSION['logged_in'] = true;
        $_SESSION['user_id']   = 2;
        $_SESSION['role']      = 'staff_gudang'; // Menyesuaikan role di database kamu
        $_SESSION['username']  = 'staff1';

        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
    // 3. BYPASS MANAGER
    elseif ($inputUsername === 'manager1' && $inputPassword === 'manager123') {
        $_SESSION['logged_in'] = true;
        $_SESSION['user_id']   = 3;
        $_SESSION['role']      = 'manager'; // Menyesuaikan role di database kamu
        $_SESSION['username']  = 'manager1';

        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
    // AKUN LAINNYA (Jalur normal cek ke Database asli)
    else {
        $auth   = new Auth();
        $result = $auth->login($inputUsername, $inputPassword);

        if ($result['success']) {
            $redirect = $_GET['redirect'] ?? BASE_URL . '/dashboard.php';
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/custom.css" rel="stylesheet">

    <style>
    /* Extra particles for login page */
    .particles { position: absolute; inset: 0; pointer-events: none; overflow: hidden; }
    .particle {
        position: absolute;
        width: 2px; height: 2px;
        background: rgba(255,255,255,.3);
        border-radius: 50%;
        animation: particleFloat linear infinite;
    }
    @keyframes particleFloat {
        from { transform: translateY(100vh) rotate(0deg); opacity: 0; }
        10%  { opacity: 1; }
        90%  { opacity: 1; }
        to   { transform: translateY(-100px) rotate(720deg); opacity: 0; }
    }
    .grid-bg {
        position: absolute; inset: 0;
        background-image: linear-gradient(rgba(255,255,255,.03) 1px, transparent 1px),
                          linear-gradient(90deg, rgba(255,255,255,.03) 1px, transparent 1px);
        background-size: 50px 50px;
        pointer-events: none;
    }
    </style>
</head>
<body class="login-page">

    <!-- Background decorations -->
    <div class="grid-bg"></div>
    <div class="particles" id="particles"></div>

    <div class="login-card">
        <!-- Logo & Branding -->
        <div class="login-logo">
            <div class="logo-icon">
                <i class="fas fa-boxes-stacked"></i>
            </div>
            <h1><?= APP_NAME ?></h1>
            <p><?= APP_TAGLINE ?></p>
        </div>

        <!-- Alert Messages -->
        <?php if ($error): ?>
        <div class="alert" style="background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#fca5a5;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.8rem;">
            <i class="fas fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert" style="background:rgba(16,185,129,.15);border:1px solid rgba(16,185,129,.3);color:#6ee7b7;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.8rem;">
            <i class="fas fa-circle-check me-2"></i><?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text"
                          style="background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-right:none;color:rgba(255,255,255,.4);">
                        <i class="fas fa-user" style="font-size:.8rem;"></i>
                    </span>
                    <input type="text" class="form-control"
                           name="username"
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                           placeholder="Masukkan username"
                           autocomplete="username"
                           required autofocus
                           style="border-left:none;">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"
                          style="background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-right:none;color:rgba(255,255,255,.4);">
                        <i class="fas fa-lock" style="font-size:.8rem;"></i>
                    </span>
                    <input type="password" class="form-control"
                           name="password"
                           id="passwordInput"
                           placeholder="Masukkan password"
                           autocomplete="current-password"
                           required
                           style="border-right:none;">
                    <button class="input-group-text border-0"
                            type="button"
                            onclick="togglePassword()"
                            style="background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-left:none;cursor:pointer;color:rgba(255,255,255,.4);"
                            id="togglePwdBtn">
                        <i class="fas fa-eye" style="font-size:.8rem;"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-login">
                <i class="fas fa-right-to-bracket me-2"></i>Masuk ke Sistem
            </button>
        </form>

        <!-- Demo Credentials Info -->
        <div class="login-divider"></div>

        <div class="login-demo-info">
            <p><i class="fas fa-info-circle me-1"></i> Akun Demo — Siap Pakai:</p>
            <div class="demo-item">
                <span>Super Admin</span>
                <code>superadmin / admin123</code>
            </div>
            <div class="demo-item">
                <span>Staff Gudang</span>
                <code>staff1 / staff123</code>
            </div>
            <div class="demo-item">
                <span>Manager</span>
                <code>manager1 / manager123</code>
            </div>
        </div>

        <div class="text-center mt-3" style="color:rgba(255,255,255,.2);font-size:.65rem;">
            <?= APP_NAME ?> v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Toggle show/hide password
    function togglePassword() {
        const input = document.getElementById('passwordInput');
        const icon  = document.querySelector('#togglePwdBtn i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'fas fa-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'fas fa-eye';
        }
    }

    // Generate floating particles
    const container = document.getElementById('particles');
    for (let i = 0; i < 40; i++) {
        const p = document.createElement('div');
        p.className = 'particle';
        p.style.cssText = `
            left: ${Math.random() * 100}%;
            width: ${Math.random() * 3 + 1}px;
            height: ${Math.random() * 3 + 1}px;
            animation-duration: ${Math.random() * 20 + 10}s;
            animation-delay: ${Math.random() * -20}s;
            opacity: ${Math.random() * 0.5};
        `;
        container.appendChild(p);
    }
    </script>
</body>
</html>
