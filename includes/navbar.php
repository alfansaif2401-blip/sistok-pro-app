<?php
/**
 * SiStok Pro - Komponen Navbar (Top Bar)
 * Menampilkan breadcrumb, info user, dan tombol logout.
 */
$currentUser  = Auth::user();
$roleBadge    = Auth::getRoleBadge($currentUser['role']);
$roleLabel    = Auth::getRoleLabel($currentUser['role']);
$initials     = Auth::getInitials($currentUser['nama']);
$pageTitle    = $pageTitle ?? 'Dashboard';
$breadcrumbs  = $breadcrumbs ?? [['label' => $pageTitle]];
?>

<header class="topbar" id="topbar">
    <div class="topbar-left d-flex align-items-center gap-3">
        <!-- Mobile Hamburger -->
        <button class="btn d-md-none p-1" id="sidebarToggle" onclick="toggleSidebar()">
            <i class="fas fa-bars text-secondary"></i>
        </button>

        <div>
            <h6 class="page-title mb-0"><?= htmlspecialchars($pageTitle) ?></h6>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="<?= BASE_URL ?>/dashboard.php" class="text-decoration-none text-muted" style="font-size:.7rem;">
                            <i class="fas fa-home"></i>
                        </a>
                    </li>
                    <?php foreach ($breadcrumbs as $i => $crumb): ?>
                        <?php if ($i === count($breadcrumbs) - 1): ?>
                            <li class="breadcrumb-item active" style="font-size:.7rem;">
                                <?= htmlspecialchars($crumb['label']) ?>
                            </li>
                        <?php else: ?>
                            <li class="breadcrumb-item" style="font-size:.7rem;">
                                <a href="<?= htmlspecialchars($crumb['url'] ?? '#') ?>" class="text-decoration-none text-muted">
                                    <?= htmlspecialchars($crumb['label']) ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ol>
            </nav>
        </div>
    </div>

    <div class="topbar-right">
        <!-- Notifikasi Stok Rendah -->
        <?php
        $barangModel = new Barang();
        $stokRendah  = $barangModel->getStokRendahCount();
        ?>
        <?php if ($stokRendah > 0): ?>
        <a href="<?= BASE_URL ?>/barang/index.php?filter=low_stock"
           class="topbar-icon-btn has-badge"
           title="<?= $stokRendah ?> barang stok kritis">
            <i class="fas fa-bell"></i>
        </a>
        <?php else: ?>
        <span class="topbar-icon-btn" title="Tidak ada notifikasi">
            <i class="fas fa-bell"></i>
        </span>
        <?php endif; ?>

        <!-- User Dropdown -->
        <div class="dropdown">
            <button class="user-dropdown-btn border-0" type="button"
                    data-bs-toggle="dropdown" aria-expanded="false">
                <div class="user-avatar"><?= $initials ?></div>
                <div class="user-info d-none d-md-block text-start">
                    <div class="user-name"><?= htmlspecialchars($currentUser['nama']) ?></div>
                    <div class="user-role"><?= $roleLabel ?></div>
                </div>
                <i class="fas fa-chevron-down text-secondary ms-1" style="font-size:.65rem;"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-1"
                style="min-width:200px;border-radius:12px;padding:.5rem;">
                <li>
                    <div class="px-3 py-2">
                        <div style="font-size:.8rem;font-weight:600;color:#1e293b;">
                            <?= htmlspecialchars($currentUser['nama']) ?>
                        </div>
                        <div style="font-size:.72rem;color:#64748b;">
                            @<?= htmlspecialchars($currentUser['username']) ?>
                        </div>
                        <span class="badge bg-<?= $roleBadge ?> mt-1" style="font-size:.65rem;">
                            <?= $roleLabel ?>
                        </span>
                    </div>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item rounded-2 py-2" href="#" style="font-size:.8rem;">
                        <i class="fas fa-user-circle me-2 text-primary"></i> Profil Saya
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item rounded-2 py-2 text-danger" href="#"
                       onclick="return confirmLogout(event);" style="font-size:.8rem;">
                        <i class="fas fa-right-from-bracket me-2"></i> Keluar
                    </a>
                </li>
            </ul>
        </div>
    </div>
</header>
