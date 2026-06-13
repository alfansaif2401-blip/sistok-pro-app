<?php
/**
 * SiStok Pro - Daftar Barang
 * ===========================
 * Menampilkan semua data barang dengan DataTables, filter stok rendah,
 * dan tombol aksi CRUD.
 */

require_once __DIR__ . '/../config.php';
Auth::check();

$barangModel = new Barang();
$allBarang   = $barangModel->getAll();

// Filter stok rendah dari URL parameter
$filterLowStock = isset($_GET['filter']) && $_GET['filter'] === 'low_stock';

$pageTitle   = 'Data Barang';
$breadcrumbs = [
    ['label' => 'Data Barang', 'url' => BASE_URL . '/barang/index.php'],
    ['label' => $filterLowStock ? 'Stok Kritis' : 'Semua Barang']
];

include ROOT_PATH . '/includes/header.php';
?>

<div class="d-flex">
    <?php include ROOT_PATH . '/includes/sidebar.php'; ?>

    <div class="main-content flex-fill">
        <?php include ROOT_PATH . '/includes/navbar.php'; ?>

        <main class="page-content">

            <!-- ── Page Header ───────────────────────────────────── -->
            <div class="page-header">
                <div>
                    <h4>
                        <i class="fas fa-box-archive text-primary me-2"></i>
                        Data Barang
                    </h4>
                    <p class="text-muted-sm mb-0">
                        Kelola seluruh data inventori barang gudang
                    </p>
                </div>
                <?php if (Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_STAFF_GUDANG])): ?>
                <a href="<?= BASE_URL ?>/barang/create.php" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Tambah Barang
                </a>
                <?php endif; ?>
            </div>

            <!-- ── Summary Stats Strip ───────────────────────────── -->
            <?php
            $totalCount = count($allBarang);
            $lowCount   = count(array_filter($allBarang, fn($b) => $b['stok'] <= $b['stok_minimum']));
            $nilaiTotal = array_sum(array_map(fn($b) => $b['harga'] * $b['stok'], $allBarang));
            ?>
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card text-center p-3">
                        <div class="fw-bold text-primary" style="font-size:1.5rem;"><?= number_format($totalCount) ?></div>
                        <div class="text-muted-sm">Total Barang</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center p-3">
                        <div class="fw-bold text-danger" style="font-size:1.5rem;"><?= number_format($lowCount) ?></div>
                        <div class="text-muted-sm">Stok Kritis</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center p-3">
                        <div class="fw-bold text-success" style="font-size:1.5rem;"><?= number_format($totalCount - $lowCount) ?></div>
                        <div class="text-muted-sm">Stok Aman</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center p-3">
                        <div class="fw-bold text-warning" style="font-size:1.1rem;">
                            Rp <?= number_format($nilaiTotal, 0, ',', '.') ?>
                        </div>
                        <div class="text-muted-sm">Total Nilai</div>
                    </div>
                </div>
            </div>

            <!-- ── Filter Buttons ────────────────────────────────── -->
            <div class="mb-3 d-flex gap-2 flex-wrap">
                <a href="<?= BASE_URL ?>/barang/index.php"
                   class="btn btn-sm <?= !$filterLowStock ? 'btn-primary' : 'btn-outline-secondary' ?>">
                    <i class="fas fa-list me-1"></i> Semua Barang
                </a>
                <a href="<?= BASE_URL ?>/barang/index.php?filter=low_stock"
                   class="btn btn-sm <?= $filterLowStock ? 'btn-danger' : 'btn-outline-danger' ?>">
                    <i class="fas fa-triangle-exclamation me-1"></i>
                    Stok Kritis
                    <?php if ($lowCount > 0): ?>
                        <span class="badge bg-white text-danger ms-1"><?= $lowCount ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- ── Data Table ─────────────────────────────────────── -->
            <div class="table-container">
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h6 class="mb-0" style="font-weight:600;color:#1e293b;">
                        <?= $filterLowStock ? '⚠️ Barang Stok Kritis' : '📦 Daftar Semua Barang' ?>
                    </h6>
                    <?php if (Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_STAFF_GUDANG])): ?>
                    <a href="<?= BASE_URL ?>/barang/create.php" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i> Tambah
                    </a>
                    <?php endif; ?>
                </div>

                <div class="table-responsive">
                    <table id="tableBarang" class="table table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>SKU</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Min. Stok</th>
                                <th>Lokasi Rak</th>
                                <th>Satuan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            foreach ($allBarang as $item):
                                // Jika filter aktif, skip yang stoknya aman
                                if ($filterLowStock && $item['stok'] > $item['stok_minimum']) continue;

                                // Tentukan status stok
                                $stokStatus = $item['stok'] == 0 ? 'critical' :
                                    ($item['stok'] <= $item['stok_minimum'] ? ($item['stok'] <= 5 ? 'critical' : 'warning') : 'normal');
                            ?>
                            <tr class="<?= $stokStatus === 'critical' ? 'table-danger' : ($stokStatus === 'warning' ? 'table-warning' : '') ?>" style="opacity:.9;">
                                <td><?= $no++ ?></td>
                                <td>
                                    <span class="sku-badge"><?= htmlspecialchars($item['sku']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-medium"><?= htmlspecialchars($item['nama']) ?></div>
                                    <?php if (!empty($item['deskripsi'])): ?>
                                    <small class="text-muted" style="font-size:.7rem;">
                                        <?= htmlspecialchars(substr($item['deskripsi'], 0, 50)) ?>
                                        <?= strlen($item['deskripsi']) > 50 ? '...' : '' ?>
                                    </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['kategori_nama']): ?>
                                    <span class="badge bg-primary-subtle text-primary" style="font-size:.7rem;">
                                        <?= htmlspecialchars($item['kategori_nama']) ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="text-muted" style="font-size:.75rem;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-size:.82rem;font-weight:500;">
                                        Rp <?= number_format($item['harga'], 0, ',', '.') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="stock-badge <?= $stokStatus ?>">
                                        <?= number_format($item['stok']) ?>
                                    </span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= number_format($item['stok_minimum']) ?></small>
                                </td>
                                <td>
                                    <?php if ($item['lokasi_rak']): ?>
                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size:.7rem;">
                                        <i class="fas fa-location-dot me-1"></i>
                                        <?= htmlspecialchars($item['lokasi_rak']) ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="text-muted" style="font-size:.75rem;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="text-muted" style="font-size:.75rem;">
                                        <?= htmlspecialchars($item['satuan']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <!-- Tombol Detail / Lihat -->
                                        <a href="<?= BASE_URL ?>/barang/detail.php?id=<?= $item['id'] ?>"
                                           class="btn btn-action btn-sm btn-outline-info"
                                           title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        <?php if (Auth::hasAnyRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_STAFF_GUDANG])): ?>
                                        <!-- Tombol Edit -->
                                        <a href="<?= BASE_URL ?>/barang/edit.php?id=<?= $item['id'] ?>"
                                           class="btn btn-action btn-sm btn-outline-primary"
                                           title="Edit">
                                            <i class="fas fa-pen-to-square"></i>
                                        </a>

                                        <!-- Tombol Update Stok -->
                                        <a href="<?= BASE_URL ?>/barang/stock_update.php?id=<?= $item['id'] ?>"
                                           class="btn btn-action btn-sm btn-outline-success"
                                           title="Update Stok">
                                            <i class="fas fa-arrows-rotate"></i>
                                        </a>
                                        <?php endif; ?>

                                        <?php if (Auth::hasRole(Auth::ROLE_SUPER_ADMIN)): ?>
                                        <!-- Tombol Hapus (Super Admin Only) -->
                                        <button class="btn btn-action btn-sm btn-outline-danger"
                                                title="Hapus"
                                                onclick="confirmDelete('<?= BASE_URL ?>/barang/delete.php?id=<?= $item['id'] ?>', '<?= addslashes(htmlspecialchars($item['nama'])) ?>')">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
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
    $("#tableBarang").DataTable({
        language: {
            search:       "🔍 Cari:",
            lengthMenu:   "Tampilkan _MENU_ baris",
            info:         "Menampilkan _START_ - _END_ dari _TOTAL_ barang",
            infoEmpty:    "Tidak ada data",
            infoFiltered: "(disaring dari _MAX_ total)",
            zeroRecords:  "Tidak ada barang yang cocok",
            paginate: {
                first: "Pertama", last: "Terakhir",
                next: "›", previous: "‹"
            }
        },
        pageLength: 15,
        order: [[0, "asc"]],
        responsive: true,
        columnDefs: [
            { orderable: false, targets: [9] }  // Kolom Aksi tidak bisa diurutkan
        ]
    });
});
</script>';
?>

<?php include ROOT_PATH . '/includes/footer.php'; ?>
