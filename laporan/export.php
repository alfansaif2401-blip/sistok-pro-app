<?php
/**
 * SiStok Pro - Export Laporan ke CSV
 */

require_once __DIR__ . '/../config.php';
Auth::check();
Auth::requireRole([Auth::ROLE_SUPER_ADMIN, Auth::ROLE_MANAGER]);

$barangModel = new Barang();
$allBarang   = $barangModel->getAll();

$filename = 'laporan-stok-' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// BOM UTF-8 agar Excel bisa baca karakter Indonesia
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');

// Header CSV
fputcsv($output, [
    'No', 'SKU', 'Nama Barang', 'Kategori', 'Harga', 'Stok', 'Stok Minimum',
    'Nilai Stok', 'Satuan', 'Lokasi Rak', 'Status', 'Tanggal Dibuat'
], ';');

$no = 1;
foreach ($allBarang as $item) {
    $status = $item['stok'] == 0 ? 'HABIS' :
        ($item['stok'] <= $item['stok_minimum'] ? 'KRITIS' : 'AMAN');
    $nilaiStok = $item['harga'] * $item['stok'];

    fputcsv($output, [
        $no++,
        $item['sku'],
        $item['nama'],
        $item['kategori_nama'] ?? '-',
        $item['harga'],
        $item['stok'],
        $item['stok_minimum'],
        $nilaiStok,
        $item['satuan'],
        $item['lokasi_rak'] ?? '-',
        $status,
        date('d/m/Y H:i', strtotime($item['created_at']))
    ], ';');
}

fclose($output);
exit;
