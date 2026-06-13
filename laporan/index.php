<?php
/**
 * SiStok Pro - Laporan Stok
 * Akses: Super Admin & Manager
 */

require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_MANAGER]);

$barangModel   = new Barang();
$kategoriModel = new Kategori();

$allBarang       = $barangModel->getAll();
$stokPerKategori = $barangModel->getStokPerKategori();
$barangKritis    = $barangModel->getBarangStokRendah(100);
$totalNilai      = $barangModel->getTotalNilaiStok();

// Filter kategori dari URL
$filterKat = (int)($_GET['kategori_id'] ?? 0);
$kategoriList = $kategoriModel->getAllSimple();

if ($filterKat) {
    $allBarang = array_filter($allBarang, fn($b) => $b['kategori_id'] == $filterKat);
}

$pageTitle   = 'Laporan Stok';
$breadcrumbs = [['label' => 'Laporan'], ['label' => 'Laporan Stok']];

include ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex">
    <?php include ROOT_PATH . '/includes/sidebar.php'; ?>
    <div class="main-content flex-fill">
        <?php include ROOT_PATH . '/includes/navbar.php'; ?>
        <main class="page-content">

            <div class="page-header">
                <div>
                    <h4><i class="fas fa-chart-bar text-primary me-2"></i>Laporan Stok Inventori</h4>
                    <p class="text-muted-sm mb-0">Ringkasan kondisi stok seluruh barang</p>
                </div>
                <div class="d-flex gap-2">
                    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-print me-1"></i> Cetak
                    </button>
                    <a href="<?= BASE_URL ?>/laporan/export.php" class="btn btn-success btn-sm">
                        <i class="fas fa-file-excel me-1"></i> Export CSV
                    </a>
                </div>
            </div>

            <!-- ── Summary ─────────────────────────────────────── -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-card blue">
                        <div class="stat-icon blue"><i class="fas fa-box-archive"></i></div>
                        <div class="stat-value"><?= count($allBarang) ?></div>
                        <div class="stat-label">Total Jenis Barang</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card red">
                        <div class="stat-icon red"><i class="fas fa-triangle-exclamation"></i></div>
                        <div class="stat-value"><?= count($barangKritis) ?></div>
                        <div class="stat-label">Barang Stok Kritis</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card green">
                        <div class="stat-icon green"><i class="fas fa-tags"></i></div>
                        <div class="stat-value"><?= count($stokPerKategori) ?></div>
                        <div class="stat-label">Total Kategori</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card orange">
                        <div class="stat-icon orange"><i class="fas fa-coins"></i></div>
                        <div class="stat-value" style="font-size:1rem;">
                            Rp <?= number_format($totalNilai, 0, ',', '.') ?>
                        </div>
                        <div class="stat-label">Total Nilai Inventori</div>
                    </div>
                </div>
            </div>

            <!-- ── Charts ──────────────────────────────────────── -->
            <div class="row g-3 mb-4">
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h6 class="card-title"><i class="fas fa-chart-pie text-primary me-2"></i>Komposisi Stok per Kategori</h6>
                        </div>
                        <div class="card-body d-flex justify-content-center">
                            <canvas id="chartPie" style="max-height:280px;"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <h6 class="card-title"><i class="fas fa-chart-bar text-success me-2"></i>Jumlah Barang per Kategori</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="chartBar" style="max-height:280px;"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Filter & Table ──────────────────────────────── -->
            <div class="card">
                <div class="card-header flex-wrap gap-2">
                    <h6 class="card-title"><i class="fas fa-table text-info me-2"></i>Detail Laporan Stok</h6>
                    <form method="GET" class="d-flex gap-2 align-items-center">
                        <select name="kategori_id" class="form-select form-select-sm" style="width:auto;"
                                onchange="this.form.submit()">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($kategoriList as $kat): ?>
                            <option value="<?= $kat['id'] ?>" <?= $filterKat == $kat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kat['nama']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($filterKat): ?>
                        <a href="<?= BASE_URL ?>/laporan/index.php" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-times"></i>
                        </a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="tableLaporan" class="table table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th>SKU</th>
                                    <th>Nama Barang</th>
                                    <th>Kategori</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-center">Stok</th>
                                    <th class="text-center">Min. Stok</th>
                                    <th class="text-end">Nilai Stok</th>
                                    <th>Status</th>
                                    <th>Lokasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allBarang as $item):
                                    $stokStatus = $item['stok'] == 0 ? 'critical' :
                                        ($item['stok'] <= $item['stok_minimum'] ? 'warning' : 'normal');
                                    $nilaiItem = $item['harga'] * $item['stok'];
                                ?>
                                <tr>
                                    <td><span class="sku-badge"><?= htmlspecialchars($item['sku']) ?></span></td>
                                    <td class="fw-medium"><?= htmlspecialchars($item['nama']) ?></td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary" style="font-size:.7rem;">
                                            <?= htmlspecialchars($item['kategori_nama'] ?? '—') ?>
                                        </span>
                                    </td>
                                    <td class="text-end" style="font-size:.8rem;">
                                        Rp <?= number_format($item['harga'], 0, ',', '.') ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="stock-badge <?= $stokStatus ?>"><?= number_format($item['stok']) ?></span>
                                    </td>
                                    <td class="text-center text-muted"><?= $item['stok_minimum'] ?></td>
                                    <td class="text-end fw-medium" style="font-size:.8rem;">
                                        Rp <?= number_format($nilaiItem, 0, ',', '.') ?>
                                    </td>
                                    <td>
                                        <?php if ($stokStatus === 'critical'): ?>
                                        <span class="badge bg-danger" style="font-size:.7rem;">Kritis</span>
                                        <?php elseif ($stokStatus === 'warning'): ?>
                                        <span class="badge bg-warning text-dark" style="font-size:.7rem;">Rendah</span>
                                        <?php else: ?>
                                        <span class="badge bg-success" style="font-size:.7rem;">Aman</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:.75rem;"><?= htmlspecialchars($item['lokasi_rak'] ?? '—') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="font-weight:700;background:#f8fafc;font-size:.8rem;">
                                    <td colspan="6" class="text-end">TOTAL NILAI INVENTORI:</td>
                                    <td class="text-end text-primary">
                                        Rp <?= number_format(array_sum(array_map(fn($b) => $b['harga'] * $b['stok'], $allBarang)), 0, ',', '.') ?>
                                    </td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php
$chartLabels  = json_encode(array_map(fn($k) => $k['kategori'] ?: 'Lainnya', $stokPerKategori));
$chartStok    = json_encode(array_map(fn($k) => (int)$k['total_stok'], $stokPerKategori));
$chartJumlah  = json_encode(array_map(fn($k) => (int)$k['jumlah_barang'], $stokPerKategori));
$chartColors  = json_encode(['#2563eb','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#ec4899','#84cc16','#f97316','#14b8a6']);

$extraScripts = "
<script>
document.addEventListener('DOMContentLoaded', function() {
    const labels = $chartLabels;
    const colors = $chartColors.slice(0, labels.length);
    const opts = { font: { family: 'Poppins', size: 11 } };

    new Chart(document.getElementById('chartPie'), {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{ data: $chartStok, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }]
        },
        options: {
            plugins: { legend: { position: 'bottom', labels: { font: opts.font, padding: 12 } } },
            cutout: '65%'
        }
    });

    new Chart(document.getElementById('chartBar'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Jumlah Barang',
                data: $chartJumlah,
                backgroundColor: colors.map(c => c + 'bb'),
                borderColor: colors,
                borderWidth: 2,
                borderRadius: 6
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: opts }, x: { ticks: opts, grid: { display: false } } }
        }
    });

    \$('#tableLaporan').DataTable({
        language: { search: '🔍 Cari:', paginate: { next: '›', previous: '‹' } },
        order: [[4, 'asc']],
        columnDefs: [{ orderable: false, targets: [8] }]
    });
});
</script>";
?>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
