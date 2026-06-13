<?php
/**
 * SiStok Pro - Detail Barang
 */

require_once __DIR__ . '/../config.php';
Auth::check();

$barangModel = new Barang();
$id = (int)($_GET['id'] ?? 0);

if (!$id || !($barang = $barangModel->getById($id))) {
    $_SESSION['flash_error'] = 'Barang tidak ditemukan.';
    header('Location: ' . BASE_URL . '/barang/index.php');
    exit;
}

// Ambil history stok untuk barang ini
$db      = Database::getInstance();
$history = $db->fetchAll(
    "SELECT sh.*, u.nama AS user_nama FROM stock_history sh
     LEFT JOIN users u ON sh.user_id = u.id
     WHERE sh.barang_id = ?
     ORDER BY sh.created_at DESC LIMIT 20",
    [$id]
);

$stokStatus = $barang['stok'] == 0 ? 'critical' :
    ($barang['stok'] <= $barang['stok_minimum'] ? 'warning' : 'normal');

$pageTitle   = 'Detail Barang';
$breadcrumbs = [
    ['label' => 'Data Barang', 'url' => BASE_URL . '/barang/index.php'],
    ['label' => $barang['nama']]
];

include ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex">
    <?php include ROOT_PATH . '/includes/sidebar.php'; ?>

    <div class="main-content flex-fill">
        <?php include ROOT_PATH . '/includes/navbar.php'; ?>

        <main class="page-content">
            <div class="page-header">
                <div>
                    <h4><i class="fas fa-magnifying-glass text-primary me-2"></i>Detail Barang</h4>
                    <p class="text-muted-sm mb-0"><?= htmlspecialchars($barang['nama']) ?></p>
                </div>
                <div class="d-flex gap-2">
                    <?php if (Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_STAFF_GUDANG])): ?>
                    <a href="<?= BASE_URL ?>/barang/edit.php?id=<?= $id ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-pen me-1"></i> Edit
                    </a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/barang/index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>

            <div class="row g-4">
                <!-- Info Barang -->
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title"><i class="fas fa-box text-primary me-2"></i>Informasi Barang</h6>
                        </div>
                        <div class="card-body">
                            <!-- Stock Status Banner -->
                            <?php if ($stokStatus !== 'normal'): ?>
                            <div class="stock-alert-banner mb-3" style="font-size:.78rem;">
                                <i class="fas fa-triangle-exclamation"></i>
                                <span>
                                    <?= $barang['stok'] == 0 ? 'Stok HABIS! Segera lakukan restock.' : 'Stok mendekati batas minimum.' ?>
                                </span>
                            </div>
                            <?php endif; ?>

                            <table class="table table-sm" style="font-size:.82rem;">
                                <tr>
                                    <td class="text-muted fw-500" style="width:130px;">SKU</td>
                                    <td><span class="sku-badge"><?= htmlspecialchars($barang['sku']) ?></span></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Nama Barang</td>
                                    <td class="fw-medium"><?= htmlspecialchars($barang['nama']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Kategori</td>
                                    <td>
                                        <?php if ($barang['kategori_nama']): ?>
                                        <span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($barang['kategori_nama']) ?></span>
                                        <?php else: ?>—<?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Satuan</td>
                                    <td><?= htmlspecialchars($barang['satuan']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Harga Satuan</td>
                                    <td class="fw-medium">Rp <?= number_format($barang['harga'], 0, ',', '.') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Lokasi Rak</td>
                                    <td>
                                        <?php if ($barang['lokasi_rak']): ?>
                                        <span class="badge bg-secondary-subtle text-secondary">
                                            <i class="fas fa-location-dot me-1"></i>
                                            <?= htmlspecialchars($barang['lokasi_rak']) ?>
                                        </span>
                                        <?php else: ?>—<?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Deskripsi</td>
                                    <td><?= nl2br(htmlspecialchars($barang['deskripsi'] ?? '—')) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Ditambahkan</td>
                                    <td><?= date('d M Y H:i', strtotime($barang['created_at'])) ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Stok Info -->
                <div class="col-lg-7">
                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <div class="stat-card <?= $stokStatus === 'normal' ? 'green' : ($stokStatus === 'warning' ? 'orange' : 'red') ?>">
                                <div class="stat-icon <?= $stokStatus === 'normal' ? 'green' : ($stokStatus === 'warning' ? 'orange' : 'red') ?>">
                                    <i class="fas fa-cubes"></i>
                                </div>
                                <div class="stat-value"><?= number_format($barang['stok']) ?></div>
                                <div class="stat-label">Stok Saat Ini</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="stat-card blue">
                                <div class="stat-icon blue"><i class="fas fa-coins"></i></div>
                                <div class="stat-value" style="font-size:1.2rem;">
                                    Rp <?= number_format($barang['harga'] * $barang['stok'], 0, ',', '.') ?>
                                </div>
                                <div class="stat-label">Total Nilai Stok</div>
                            </div>
                        </div>
                    </div>

                    <!-- History Stok -->
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title"><i class="fas fa-clock-rotate-left text-info me-2"></i>Riwayat Stok Terakhir</h6>
                            <?php if (Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_STAFF_GUDANG])): ?>
                            <a href="<?= BASE_URL ?>/barang/stock_update.php?id=<?= $id ?>" class="btn btn-sm btn-success">
                                <i class="fas fa-arrows-rotate me-1"></i> Update Stok
                            </a>
                            <?php endif; ?>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($history)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                <small>Belum ada riwayat stok.</small>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0" style="font-size:.78rem;">
                                    <thead>
                                        <tr>
                                            <th>Waktu</th>
                                            <th>Jenis</th>
                                            <th class="text-center">Jumlah</th>
                                            <th class="text-center">Sesudah</th>
                                            <th>Oleh</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($history as $h):
                                            $jenisMap = [
                                                'masuk'      => ['success', 'Masuk'],
                                                'keluar'     => ['danger', 'Keluar'],
                                                'adjustment' => ['warning', 'Adjust'],
                                            ];
                                            [$color, $label] = $jenisMap[$h['jenis']] ?? ['secondary', $h['jenis']];
                                        ?>
                                        <tr>
                                            <td style="white-space:nowrap;">
                                                <?= date('d/m/Y H:i', strtotime($h['created_at'])) ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $color ?>-subtle text-<?= $color ?>"><?= $label ?></span>
                                            </td>
                                            <td class="text-center fw-medium"><?= number_format($h['jumlah']) ?></td>
                                            <td class="text-center"><?= number_format($h['stok_sesudah']) ?></td>
                                            <td><?= htmlspecialchars($h['user_nama'] ?? 'System') ?></td>
                                            <td class="text-muted"><?= htmlspecialchars($h['keterangan'] ?? '—') ?></td>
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
        </main>
    </div>
</div>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
