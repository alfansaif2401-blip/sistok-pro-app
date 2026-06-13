<?php
/**
 * SiStok Pro - Komponen Sidebar Navigasi
 * Menampilkan menu berdasarkan role user yang sedang login.
 */

// Ambil data user dari session
$currentUser = Auth::user();
$currentRole = $currentUser['role'];
$currentUri  = $_SERVER['REQUEST_URI'] ?? '';

// Helper: Cek apakah URL saat ini cocok dengan path tertentu
$isActive = function(string $path) use ($currentUri): string {
    return str_contains($currentUri, $path) ? 'active' : '';
};

// Hitung barang stok rendah untuk badge
$barangModel = new Barang();
$stokRendahCount = $barangModel->getStokRendahCount();
?>

<nav class="sidebar" id="sidebar">
    <!-- Brand Logo -->
    <a href="<?= BASE_URL ?>/dashboard.php" class="sidebar-brand text-decoration-none">
        <div class="brand-icon">
            <i class="fas fa-boxes-stacked"></i>
        </div>
        <div class="brand-text">
            <h2><?= APP_NAME ?></h2>
            <span>Inventory System</span>
        </div>
    </a>

    <!-- Navigation Menu -->
    <div class="sidebar-nav">

        <!-- ── MENU UTAMA ─────────────────────────────────── -->
        <div class="sidebar-section-title">Menu Utama</div>

        <?php if (Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_MANAGER])): ?>
        <a href="<?= BASE_URL ?>/dashboard.php"
           class="<?= $isActive('/dashboard') ?>">
            <span class="nav-icon"><i class="fas fa-gauge-high"></i></span>
            Dashboard
        </a>
        <?php endif; ?>

        <?php if (Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_STAFF_GUDANG])): ?>
        <a href="<?= BASE_URL ?>/barang/index.php"
           class="<?= $isActive('/barang/') ?>">
            <span class="nav-icon"><i class="fas fa-box-archive"></i></span>
            Data Barang
            <?php if ($stokRendahCount > 0): ?>
                <span class="nav-badge"><?= $stokRendahCount ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <!-- Staff Gudang: Tambahan dashboard sederhana -->
        <?php if (Auth::hasRole(Auth::ROLE_STAFF_GUDANG)): ?>
        <a href="<?= BASE_URL ?>/barang/stock_update.php"
           class="<?= $isActive('/barang/stock_update') ?>">
            <span class="nav-icon"><i class="fas fa-arrow-right-arrow-left"></i></span>
            Update Stok
        </a>
        <?php endif; ?>

        <!-- Manager: Dashboard saja + laporan -->
        <?php if (Auth::hasRole(Auth::ROLE_MANAGER)): ?>
        <a href="<?= BASE_URL ?>/barang/index.php"
           class="<?= $isActive('/barang/') ?>">
            <span class="nav-icon"><i class="fas fa-box-archive"></i></span>
            Data Barang
            <?php if ($stokRendahCount > 0): ?>
                <span class="nav-badge"><?= $stokRendahCount ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <!-- ── MANAJEMEN (Super Admin Only) ──────────────── -->
        <?php if (Auth::hasRole(Auth::ROLE_SUPER_ADMIN)): ?>
        <div class="sidebar-section-title">Manajemen</div>

        <a href="<?= BASE_URL ?>/users/index.php"
           class="<?= $isActive('/users/') ?>">
            <span class="nav-icon"><i class="fas fa-users-gear"></i></span>
            Manajemen User
        </a>

        <a href="<?= BASE_URL ?>/kategori/index.php"
           class="<?= $isActive('/kategori/') ?>">
            <span class="nav-icon"><i class="fas fa-tags"></i></span>
            Kategori Barang
        </a>
        <?php endif; ?>

        <!-- ── LAPORAN ─────────────────────────────────────── -->
        <?php if (Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_MANAGER])): ?>
        <div class="sidebar-section-title">Laporan</div>

        <a href="<?= BASE_URL ?>/laporan/index.php"
           class="<?= $isActive('/laporan/') ?>">
            <span class="nav-icon"><i class="fas fa-chart-bar"></i></span>
            Laporan Stok
        </a>

        <a href="<?= BASE_URL ?>/laporan/history.php"
           class="<?= $isActive('/laporan/history') ?>">
            <span class="nav-icon"><i class="fas fa-clock-rotate-left"></i></span>
            Riwayat Stok
        </a>
        <?php endif; ?>

        <!-- ── AKUN ───────────────────────────────────────── -->
        <div class="sidebar-section-title">Akun</div>

        <a href="<?= BASE_URL ?>/logout.php"
           id="btnLogout"
           onclick="return confirmLogout(event);">
            <span class="nav-icon"><i class="fas fa-right-from-bracket"></i></span>
            Keluar
        </a>

    </div>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="user-avatar" style="width:28px;height:28px;font-size:.65rem;">
                <?= Auth::getInitials($currentUser['nama']) ?>
            </div>
            <div>
                <div style="color:#e2e8f0;font-size:.72rem;font-weight:600;">
                    <?= htmlspecialchars($currentUser['nama']) ?>
                </div>
                <div style="color:rgba(255,255,255,.3);font-size:.62rem;">
                    <?= Auth::getRoleLabel($currentRole) ?>
                </div>
            </div>
        </div>
        <div class="version-info">v<?= APP_VERSION ?> &nbsp;·&nbsp; <?= APP_NAME ?></div>
    </div>
</nav>

<script>
function confirmLogout(e) {
    e.preventDefault();
    Swal.fire({
        title: 'Konfirmasi Keluar',
        text: 'Apakah Anda yakin ingin keluar dari sistem?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fas fa-right-from-bracket me-1"></i> Ya, Keluar',
        cancelButtonText: 'Batal',
        customClass: { popup: 'rounded-3' }
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '<?= BASE_URL ?>/logout.php';
        }
    });
}
</script>
