<?php
/**
 * SiStok Pro - Riwayat Stok
 */

require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_MANAGER]);

$db = Database::getInstance();

// Filter tanggal
$dari = $_GET['dari'] ?? date('Y-m-01');
$ke   = $_GET['ke']   ?? date('Y-m-d');

$history = $db->fetchAll(
    "SELECT sh.*, b.nama AS barang_nama, b.sku, u.nama AS user_nama, k.nama AS kategori_nama
     FROM stock_history sh
     LEFT JOIN barang b ON sh.barang_id = b.id
     LEFT JOIN users u ON sh.user_id = u.id
     LEFT JOIN kategori k ON b.kategori_id = k.id
     WHERE DATE(sh.created_at) BETWEEN ? AND ?
     ORDER BY sh.created_at DESC",
    [$dari, $ke]
);

// Ringkasan
$totalMasuk  = array_sum(array_map(fn($h) => $h['jenis'] === 'masuk' ? $h['jumlah'] : 0, $history));
$totalKeluar = array_sum(array_map(fn($h) => $h['jenis'] === 'keluar' ? $h['jumlah'] : 0, $history));

$pageTitle   = 'Riwayat Stok';
$breadcrumbs = [['label' => 'Laporan'], ['label' => 'Riwayat Stok']];

include ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex">
    <?php include ROOT_PATH . '/includes/sidebar.php'; ?>
    <div class="main-content flex-fill">
        <?php include ROOT_PATH . '/includes/navbar.php'; ?>
        <main class="page-content">

            <div class="page-header">
                <div>
                    <h4><i class="fas fa-clock-rotate-left text-primary me-2"></i>Riwayat Mutasi Stok</h4>
                    <p class="text-muted-sm mb-0">Rekam jejak semua perubahan stok barang</p>
                </div>
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-print me-1"></i> Cetak
                </button>
            </div>

            <!-- Filter Tanggal -->
            <div class="card mb-4">
                <div class="card-body py-3">
                    <form method="GET" class="d-flex gap-3 align-items-end flex-wrap">
                        <div>
                            <label class="form-label mb-1">Dari Tanggal</label>
                            <input type="date" name="dari" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($dari) ?>">
                        </div>
                        <div>
                            <label class="form-label mb-1">Sampai Tanggal</label>
                            <input type="date" name="ke" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($ke) ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fas fa-filter me-1"></i> Filter
                        </button>
                        <a href="<?= BASE_URL ?>/laporan/history.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </form>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-card blue">
                        <div class="stat-icon blue"><i class="fas fa-list-check"></i></div>
                        <div class="stat-value"><?= count($history) ?></div>
                        <div class="stat-label">Total Transaksi</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card green">
                        <div class="stat-icon green"><i class="fas fa-arrow-down"></i></div>
                        <div class="stat-value"><?= number_format($totalMasuk) ?></div>
                        <div class="stat-label">Total Stok Masuk</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card red">
                        <div class="stat-icon red"><i class="fas fa-arrow-up"></i></div>
                        <div class="stat-value"><?= number_format($totalKeluar) ?></div>
                        <div class="stat-label">Total Stok Keluar</div>
                    </div>
                </div>
            </div>

            <!-- Tabel History -->
            <div class="table-container">
                <div class="p-3 border-bottom">
                    <h6 class="mb-0 fw-600">
                        Riwayat:
                        <?= date('d M Y', strtotime($dari)) ?> — <?= date('d M Y', strtotime($ke)) ?>
                        <span class="badge bg-primary-subtle text-primary ms-2"><?= count($history) ?> transaksi</span>
                    </h6>
                </div>
                <div class="table-responsive">
                    <table id="tableHistory" class="table table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>SKU</th>
                                <th>Barang</th>
                                <th>Kategori</th>
                                <th>Jenis</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-center">Stok Sebelum</th>
                                <th class="text-center">Stok Sesudah</th>
                                <th>Oleh</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($history)): ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted py-5">
                                    <i class="fas fa-inbox fa-3x mb-3 d-block opacity-25"></i>
                                    Tidak ada riwayat stok untuk periode ini.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($history as $h):
                                $jenisMap = [
                                    'masuk'      => ['success', 'arrow-down', 'Masuk'],
                                    'keluar'     => ['danger', 'arrow-up', 'Keluar'],
                                    'adjustment' => ['warning', 'sliders', 'Adjustment'],
                                ];
                                [$color, $icon, $label] = $jenisMap[$h['jenis']] ?? ['secondary', 'circle', $h['jenis']];
                            ?>
                            <tr>
                                <td style="white-space:nowrap;font-size:.75rem;">
                                    <?= date('d/m/Y', strtotime($h['created_at'])) ?><br>
                                    <span class="text-muted"><?= date('H:i:s', strtotime($h['created_at'])) ?></span>
                                </td>
                                <td><span class="sku-badge"><?= htmlspecialchars($h['sku'] ?? '—') ?></span></td>
                                <td class="fw-medium" style="font-size:.8rem;"><?= htmlspecialchars($h['barang_nama'] ?? '—') ?></td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary" style="font-size:.68rem;">
                                        <?= htmlspecialchars($h['kategori_nama'] ?? '—') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $color ?>-subtle text-<?= $color ?>" style="font-size:.7rem;">
                                        <i class="fas fa-<?= $icon ?> me-1"></i><?= $label ?>
                                    </span>
                                </td>
                                <td class="text-center fw-600"><?= number_format($h['jumlah']) ?></td>
                                <td class="text-center text-muted"><?= number_format($h['stok_sebelum']) ?></td>
                                <td class="text-center fw-medium"><?= number_format($h['stok_sesudah']) ?></td>
                                <td style="font-size:.78rem;"><?= htmlspecialchars($h['user_nama'] ?? 'System') ?></td>
                                <td style="font-size:.75rem;color:#64748b;max-width:150px;">
                                    <?= htmlspecialchars($h['keterangan'] ?? '—') ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>

<?php
$extraScripts = '
<script>
$(document).ready(function() {
    $("#tableHistory").DataTable({
        language: {
            search: "🔍 Cari:",
            paginate: { next: "›", previous: "‹" },
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ transaksi"
        },
        order: [[0, "desc"]],
        pageLength: 25
    });
});
</script>';
?>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
