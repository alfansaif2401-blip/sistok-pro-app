<?php
/**
 * SiStok Pro - Dashboard Utama
 * ==============================
 * Hanya bisa diakses oleh Super Admin dan Manager.
 * Staff Gudang akan diredirect ke halaman barang.
 */

require_once __DIR__ . '/config.php';
Auth::check();

// Staff Gudang tidak punya akses ke dashboard — redirect ke barang
if (Auth::hasRole(Auth::ROLE_STAFF_GUDANG)) {
    header('Location: ' . BASE_URL . '/barang/index.php');
    exit;
}

// ── Ambil Data Statistik ─────────────────────────────────────
$barangModel   = new Barang();
$kategoriModel = new Kategori();
$userModel     = new User();

$totalBarang     = $barangModel->getTotalBarang();
$stokRendah      = $barangModel->getStokRendahCount();
$totalKategori   = $kategoriModel->getTotalKategori();
$nilaiStok       = $barangModel->getTotalNilaiStok();
$totalUser       = $userModel->getTotalUsers();
$barangKritis    = $barangModel->getBarangStokRendah(8);
$stokPerKategori = $barangModel->getStokPerKategori();
$recentHistory   = $barangModel->getRecentHistory(10);

// ── Variabel Halaman ─────────────────────────────────────────
$pageTitle   = 'Dashboard';
$breadcrumbs = [['label' => 'Dashboard']];

include ROOT_PATH . '/includes/header.php';
?>

<!-- Layout Wrapper -->
<div class="d-flex">
    <?php include ROOT_PATH . '/includes/sidebar.php'; ?>

    <div class="main-content flex-fill">
        <?php include ROOT_PATH . '/includes/navbar.php'; ?>

        <main class="page-content">

            <!-- ── Welcome Banner ──────────────────────────────── -->
            <div class="mb-4 p-4 rounded-3"
                 style="background:linear-gradient(135deg,#1e40af,#0284c7);color:white;position:relative;overflow:hidden;">
                <div style="position:absolute;right:-30px;top:-30px;width:150px;height:150px;background:rgba(255,255,255,.05);border-radius:50%;"></div>
                <div style="position:absolute;right:60px;bottom:-50px;width:200px;height:200px;background:rgba(255,255,255,.03);border-radius:50%;"></div>
                <div class="position-relative">
                    <h5 class="fw-bold mb-1">
                        Selamat Datang, <?= htmlspecialchars(Auth::user()['nama']) ?>! 👋
                    </h5>
                    <p class="mb-0 opacity-75" style="font-size:.82rem;">
                        <?= date('l, d F Y') ?> &nbsp;·&nbsp; <?= APP_NAME ?> — Integrated Inventory & Logistics System
                    </p>
                </div>
            </div>

            <!-- ── Critical Stock Alert ────────────────────────── -->
            <?php if ($stokRendah > 0): ?>
            <div class="stock-alert-banner mb-4">
                <i class="fas fa-triangle-exclamation fa-lg"></i>
                <div>
                    <strong>Peringatan Stok Kritis!</strong>
                    Terdapat <strong><?= $stokRendah ?> barang</strong> dengan stok di bawah batas minimum.
                    <a href="<?= BASE_URL ?>/barang/index.php?filter=low_stock"
                       class="ms-2 fw-bold text-decoration-none" style="color:#991b1b;">
                        Lihat Sekarang →
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <!-- ── Stat Cards Row ───────────────────────────────── -->
            <div class="row g-3 mb-4">

                <!-- Total Barang -->
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card blue">
                        <div class="stat-icon blue">
                            <i class="fas fa-box-archive"></i>
                        </div>
                        <div class="stat-value"><?= number_format($totalBarang) ?></div>
                        <div class="stat-label">Total Jenis Barang</div>
                        <div class="stat-change up">
                            <i class="fas fa-arrow-trend-up"></i>
                            <span>Semua barang aktif</span>
                        </div>
                    </div>
                </div>

                <!-- Stok Rendah -->
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card red">
                        <div class="stat-icon red">
                            <i class="fas fa-circle-exclamation"></i>
                        </div>
                        <div class="stat-value"><?= number_format($stokRendah) ?></div>
                        <div class="stat-label">Stok Kritis (≤ Minimum)</div>
                        <div class="stat-change <?= $stokRendah > 0 ? 'down' : 'up' ?>">
                            <i class="fas fa-<?= $stokRendah > 0 ? 'arrow-trend-down' : 'check-circle' ?>"></i>
                            <span><?= $stokRendah > 0 ? 'Perlu restock segera' : 'Semua stok aman' ?></span>
                        </div>
                    </div>
                </div>

                <!-- Total Kategori -->
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card green">
                        <div class="stat-icon green">
                            <i class="fas fa-tags"></i>
                        </div>
                        <div class="stat-value"><?= number_format($totalKategori) ?></div>
                        <div class="stat-label">Total Kategori</div>
                        <div class="stat-change up">
                            <i class="fas fa-layer-group"></i>
                            <span>Kategori terdaftar</span>
                        </div>
                    </div>
                </div>

                <!-- Nilai Stok -->
                <div class="col-sm-6 col-xl-3">
                    <div class="stat-card orange">
                        <div class="stat-icon orange">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="stat-value" style="font-size:1.3rem;">
                            Rp <?= number_format($nilaiStok, 0, ',', '.') ?>
                        </div>
                        <div class="stat-label">Total Nilai Inventori</div>
                        <div class="stat-change up">
                            <i class="fas fa-chart-line"></i>
                            <span>Nilai total stok aktif</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ── Charts & Tables Row ──────────────────────────── -->
            <div class="row g-3 mb-4">

                <!-- Chart: Stok per Kategori -->
                <div class="col-lg-7">
                    <div class="card h-100">
                        <div class="card-header">
                            <h6 class="card-title">
                                <i class="fas fa-chart-bar text-primary me-2"></i>
                                Distribusi Stok per Kategori
                            </h6>
                        </div>
                        <div class="card-body">
                            <canvas id="chartKategori" height="250"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Barang Stok Kritis -->
                <div class="col-lg-5">
                    <div class="card h-100">
                        <div class="card-header">
                            <h6 class="card-title">
                                <i class="fas fa-circle-exclamation text-danger me-2"></i>
                                Barang Stok Kritis
                            </h6>
                            <a href="<?= BASE_URL ?>/barang/index.php" class="btn btn-sm btn-outline-primary">
                                Lihat Semua
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($barangKritis)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-check-circle text-success fa-2x mb-2 d-block"></i>
                                <small>Semua stok dalam kondisi aman!</small>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Barang</th>
                                            <th class="text-center">Stok</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($barangKritis as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-medium" style="font-size:.78rem;">
                                                    <?= htmlspecialchars($item['nama']) ?>
                                                </div>
                                                <span class="sku-badge"><?= htmlspecialchars($item['sku']) ?></span>
                                            </td>
                                            <td class="text-center">
                                                <?php
                                                $stokClass = $item['stok'] == 0 ? 'critical' : ($item['stok'] <= 5 ? 'critical' : 'warning');
                                                ?>
                                                <span class="stock-badge <?= $stokClass ?>">
                                                    <?= $item['stok'] ?> <?= htmlspecialchars($item['satuan']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ── Riwayat Stok Terbaru ─────────────────────────── -->
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title">
                        <i class="fas fa-clock-rotate-left text-info me-2"></i>
                        Aktivitas Stok Terbaru
                    </h6>
                    <a href="<?= BASE_URL ?>/laporan/history.php" class="btn btn-sm btn-outline-primary">
                        Lihat Semua
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Barang</th>
                                    <th>Jenis</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="text-center">Stok Sesudah</th>
                                    <th>Oleh</th>
                                    <th>Keterangan</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentHistory)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        Belum ada aktivitas stok.
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($recentHistory as $h): ?>
                                <tr>
                                    <td>
                                        <div class="fw-medium"><?= htmlspecialchars($h['barang_nama'] ?? '-') ?></div>
                                        <span class="sku-badge"><?= htmlspecialchars($h['sku'] ?? '') ?></span>
                                    </td>
                                    <td>
                                        <?php
                                        $jenisMap = [
                                            'masuk'      => ['success', 'arrow-up', 'Masuk'],
                                            'keluar'     => ['danger',  'arrow-down', 'Keluar'],
                                            'adjustment' => ['warning', 'sliders', 'Adjust'],
                                        ];
                                        [$color, $icon, $label] = $jenisMap[$h['jenis']] ?? ['secondary', 'circle', $h['jenis']];
                                        ?>
                                        <span class="badge bg-<?= $color ?>-subtle text-<?= $color ?>" style="font-size:.7rem;">
                                            <i class="fas fa-<?= $icon ?> me-1"></i><?= $label ?>
                                        </span>
                                    </td>
                                    <td class="text-center fw-600"><?= number_format($h['jumlah']) ?></td>
                                    <td class="text-center"><?= number_format($h['stok_sesudah']) ?></td>
                                    <td><?= htmlspecialchars($h['user_nama'] ?? 'System') ?></td>
                                    <td style="font-size:.75rem;color:#64748b;max-width:150px;">
                                        <?= htmlspecialchars($h['keterangan'] ?? '-') ?>
                                    </td>
                                    <td style="font-size:.75rem;color:#64748b;white-space:nowrap;">
                                        <?= date('d M Y, H:i', strtotime($h['created_at'])) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div><!-- /.main-content -->
</div><!-- /.d-flex -->

<?php
// ── Data Chart untuk JavaScript ───────────────────────────────
$chartLabels = array_column($stokPerKategori, 'kategori');
$chartData   = array_column($stokPerKategori, 'total_stok');
$chartColors = ['#2563eb','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#ec4899','#84cc16'];

$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", function() {
    const labels  = ' . json_encode(array_map(fn($l) => $l ?: "Tanpa Kategori", $chartLabels)) . ';
    const data    = ' . json_encode(array_map('intval', $chartData)) . ';
    const colors  = ' . json_encode(array_slice($chartColors, 0, count($chartData))) . ';

    new Chart(document.getElementById("chartKategori"), {
        type: "bar",
        data: {
            labels: labels,
            datasets: [{
                label: "Total Stok",
                data: data,
                backgroundColor: colors.map(c => c + "cc"),
                borderColor: colors,
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => " " + ctx.parsed.y.toLocaleString("id-ID") + " unit"
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: "#f1f5f9" },
                    ticks: { font: { family: "Poppins", size: 11 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { family: "Poppins", size: 11 } }
                }
            }
        }
    });
});
</script>';
?>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
