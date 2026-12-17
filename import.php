<?php
$judul = 'Import Report';
require 'header.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['import'])) {
    header('Location: upload.php');
    exit;
}

$data_import = $_SESSION['import'];
$map = $_POST['map'] ?? [];
$unique_key = in_array($_POST['unique_key'] ?? '', ['sku', 'nama']) ? $_POST['unique_key'] : 'sku';
$mode = ($_POST['mode'] ?? '') === 'update' ? 'update' : 'skip';

if (($map['sku'] ?? -1) < 0 || ($map['nama'] ?? -1) < 0) {
    $_SESSION['pesan_error'] = 'SKU dan Nama wajib dipetakan.';
    header('Location: upload.php?step=map');
    exit;
}

$log = [];
$inserted = $updated = $skipped = $errors = 0;
$sudah_di_file = [];

$stmt_cek = mysqli_prepare($koneksi, "SELECT id FROM tb_produk WHERE $unique_key = ? LIMIT 1");
$stmt_insert = mysqli_prepare($koneksi,
    "INSERT INTO tb_produk (sku, nama, kategori, harga, stok) VALUES (?, ?, ?, ?, ?)");
$stmt_update = mysqli_prepare($koneksi,
    "UPDATE tb_produk SET sku = ?, nama = ?, kategori = ?, harga = ?, stok = ? WHERE $unique_key = ?");

mysqli_begin_transaction($koneksi);
try {
    foreach ($data_import['data'] as $i => $baris) {
        $nomor = $i + 2;
        $ambil = function ($target) use ($map, $baris) {
            $idx = (int)($map[$target] ?? -1);
            return $idx >= 0 ? trim((string)($baris[$idx] ?? '')) : '';
        };

        $sku = $ambil('sku');
        $nama = $ambil('nama');
        $kategori = $ambil('kategori');
        $harga_raw = str_replace(['Rp', '.', ' '], '', $ambil('harga'));
        $harga_raw = str_replace(',', '.', $harga_raw);
        $stok_raw = str_replace(['.', ' '], '', $ambil('stok'));

        if ($sku === '' || $nama === '') {
            $errors++;
            $log[] = ['err', "row $nomor: sku/nama kosong, ditolak"];
            continue;
        }
        if ($harga_raw !== '' && !is_numeric($harga_raw)) {
            $errors++;
            $log[] = ['err', "row $nomor ($sku): harga \"$harga_raw\" bukan angka"];
            continue;
        }
        if ($stok_raw !== '' && !is_numeric($stok_raw)) {
            $errors++;
            $log[] = ['err', "row $nomor ($sku): stok \"$stok_raw\" bukan angka"];
            continue;
        }
        $harga = $harga_raw === '' ? 0 : (float)$harga_raw;
        $stok = $stok_raw === '' ? 0 : (int)$stok_raw;

        $kunci = strtolower($unique_key === 'sku' ? $sku : $nama);
        if (isset($sudah_di_file[$kunci])) {
            $skipped++;
            $log[] = ['skip', "row $nomor ($sku): duplikat di dalam file (pertama di row {$sudah_di_file[$kunci]}), diskip"];
            continue;
        }
        $sudah_di_file[$kunci] = $nomor;

        $nilai_kunci = $unique_key === 'sku' ? $sku : $nama;
        mysqli_stmt_bind_param($stmt_cek, 's', $nilai_kunci);
        mysqli_stmt_execute($stmt_cek);
        $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));

        if ($ada && $mode === 'skip') {
            $skipped++;
            $log[] = ['skip', "row $nomor ($sku): sudah ada di database, diskip"];
            continue;
        }
        if ($ada) {
            mysqli_stmt_bind_param($stmt_update, 'sssdis', $sku, $nama, $kategori, $harga, $stok, $nilai_kunci);
            mysqli_stmt_execute($stmt_update);
            $updated++;
            $log[] = ['upd', "row $nomor ($sku): data lama diupdate"];
        } else {
            mysqli_stmt_bind_param($stmt_insert, 'sssdi', $sku, $nama, $kategori, $harga, $stok);
            mysqli_stmt_execute($stmt_insert);
            $inserted++;
            $log[] = ['ok', "row $nomor ($sku): inserted"];
        }
    }

    $stmt_log = mysqli_prepare($koneksi,
        "INSERT INTO tb_import_log (nama_file, total_rows, inserted, updated, skipped, errors) VALUES (?, ?, ?, ?, ?, ?)");
    $total = count($data_import['data']);
    mysqli_stmt_bind_param($stmt_log, 'siiiii', $data_import['nama_file'], $total, $inserted, $updated, $skipped, $errors);
    mysqli_stmt_execute($stmt_log);

    mysqli_commit($koneksi);
} catch (Throwable $ex) {
    mysqli_rollback($koneksi);
    $log[] = ['err', 'transaksi dibatalkan: ' . $ex->getMessage()];
    $inserted = $updated = 0;
}

unset($_SESSION['import']);
?>

<h1 class="h3 mono mb-4">import report</h1>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat"><div class="nilai" style="color:var(--aksen)"><?= $inserted ?></div><div class="label">inserted</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat"><div class="nilai" style="color:var(--biru)"><?= $updated ?></div><div class="label">updated</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat"><div class="nilai" style="color:var(--kuning)"><?= $skipped ?></div><div class="label">skipped (duplikat)</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat"><div class="nilai" style="color:var(--merah)"><?= $errors ?></div><div class="label">errors</div></div></div>
</div>

<div class="panel mb-4">
  <h2>log — <?= e($data_import['nama_file']) ?> (unique key: <?= $unique_key ?>, mode: <?= $mode ?>)</h2>
  <div class="log">
    <?php foreach ($log as [$jenis, $pesan]): ?>
      <div class="<?= $jenis ?>"><?= $jenis === 'ok' ? '+' : ($jenis === 'upd' ? '~' : ($jenis === 'skip' ? '-' : '!')) ?> <?= e($pesan) ?></div>
    <?php endforeach; ?>
    <?php if (!$log): ?><div>tidak ada baris yang diproses</div><?php endif; ?>
  </div>
</div>

<a href="index.php" class="btn btn-aksen">lihat data →</a>
<a href="upload.php" class="btn btn-garis">import file lain</a>
<a href="export.php" class="btn btn-garis">export.csv</a>

<?php require 'footer.php'; ?>
