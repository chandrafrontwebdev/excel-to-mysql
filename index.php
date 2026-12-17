<?php
$judul = 'Data Produk';
require 'header.php';

$cari = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');

$stat = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) total, COALESCE(SUM(stok),0) stok, COALESCE(SUM(harga*stok),0) nilai,
            COUNT(DISTINCT kategori) kategori FROM tb_produk"));
$import_terakhir = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT * FROM tb_import_log ORDER BY id DESC LIMIT 1"));

$daftar_kategori = mysqli_query($koneksi,
    "SELECT DISTINCT kategori FROM tb_produk WHERE kategori <> '' ORDER BY kategori");

$sql = "SELECT * FROM tb_produk WHERE 1=1";
$param = [];
$tipe = '';
if ($cari !== '') {
    $sql .= " AND (sku LIKE ? OR nama LIKE ? OR kategori LIKE ?)";
    $like = "%$cari%";
    $param = [$like, $like, $like];
    $tipe = 'sss';
}
if ($kategori !== '') {
    $sql .= " AND kategori = ?";
    $param[] = $kategori;
    $tipe .= 's';
}
$sql .= " ORDER BY kategori, nama LIMIT 200";
$stmt = mysqli_prepare($koneksi, $sql);
if ($param) mysqli_stmt_bind_param($stmt, $tipe, ...$param);
mysqli_stmt_execute($stmt);
$produk = mysqli_stmt_get_result($stmt);
$jumlah_tampil = mysqli_num_rows($produk);
?>

<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
  <div>
    <h1 class="h3 mono mb-1">tb_produk</h1>
    <p class="kecil mb-0">Upload spreadsheet, map the columns, import ke MySQL. Duplikat kedeteksi sebelum masuk.</p>
  </div>
  <a href="upload.php" class="btn btn-aksen">+ import file</a>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat"><div class="nilai"><?= number_format($stat['total']) ?></div><div class="label">total produk</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat"><div class="nilai"><?= number_format($stat['stok']) ?></div><div class="label">total stok</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat"><div class="nilai"><?= number_format($stat['kategori']) ?></div><div class="label">kategori</div></div></div>
  <div class="col-6 col-lg-3"><div class="stat"><div class="nilai" style="font-size:1.25rem;padding-top:8px"><?= rupiah($stat['nilai']) ?></div><div class="label">nilai persediaan</div></div></div>
</div>

<?php if ($import_terakhir): ?>
<p class="kecil mono">last import: <?= e($import_terakhir['nama_file']) ?> —
  <span style="color:var(--aksen)">+<?= $import_terakhir['inserted'] ?> inserted</span>,
  <span style="color:var(--biru)"><?= $import_terakhir['updated'] ?> updated</span>,
  <span style="color:var(--kuning)"><?= $import_terakhir['skipped'] ?> skipped</span>,
  <span style="color:var(--merah)"><?= $import_terakhir['errors'] ?> errors</span>
  (<?= date('d M Y H:i', strtotime($import_terakhir['created_at'])) ?>)</p>
<?php endif; ?>

<div class="panel">
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-6">
      <input type="text" name="q" class="form-control" placeholder="search sku / nama / kategori..." value="<?= e($cari) ?>">
    </div>
    <div class="col-md-4">
      <select name="kategori" class="form-select">
        <option value="">semua kategori</option>
        <?php while ($k = mysqli_fetch_assoc($daftar_kategori)): ?>
          <option value="<?= e($k['kategori']) ?>" <?= $kategori === $k['kategori'] ? 'selected' : '' ?>><?= e($k['kategori']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button class="btn btn-garis">filter</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>SKU</th><th>Nama Produk</th><th>Kategori</th><th class="text-end">Harga</th><th class="text-end">Stok</th><th>Updated</th></tr></thead>
      <tbody>
      <?php if ($jumlah_tampil === 0): ?>
        <tr><td colspan="6" class="text-center py-4 kecil">Tidak ada data yang cocok. <a href="upload.php">Import file</a> atau reset filter.</td></tr>
      <?php endif; ?>
      <?php while ($p = mysqli_fetch_assoc($produk)): ?>
        <tr>
          <td class="mono" style="color:var(--kuning)"><?= e($p['sku']) ?></td>
          <td><?= e($p['nama']) ?></td>
          <td><span class="badge badge-kat"><?= e($p['kategori'] ?: '-') ?></span></td>
          <td class="text-end angka"><?= rupiah($p['harga']) ?></td>
          <td class="text-end angka"><?= number_format($p['stok']) ?></td>
          <td class="kecil mono"><?= date('d/m/Y H:i', strtotime($p['updated_at'])) ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <p class="kecil mono mt-3 mb-0"><?= $jumlah_tampil ?> row(s) shown</p>
</div>

<?php require 'footer.php'; ?>
