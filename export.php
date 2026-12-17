<?php
require_once __DIR__ . '/auth.php';
wajib_login();
require_once __DIR__ . '/koneksi.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="produk-' . date('Ymd-His') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['sku', 'nama', 'kategori', 'harga', 'stok']);

$result = mysqli_query($koneksi, "SELECT sku, nama, kategori, harga, stok FROM tb_produk ORDER BY kategori, nama");
while ($row = mysqli_fetch_assoc($result)) {
    fputcsv($out, [$row['sku'], $row['nama'], $row['kategori'], (int)$row['harga'], (int)$row['stok']]);
}
fclose($out);
