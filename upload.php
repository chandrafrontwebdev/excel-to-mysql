<?php
$judul = 'Import File';
require 'header.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload gagal, coba lagi.';
    } elseif (!in_array($ekstensi, ['csv', 'xlsx', 'txt'])) {
        $error = 'Format tidak didukung. Pakai .csv atau .xlsx ya.';
    } elseif ($file['size'] > 5 * 1024 * 1024) {
        $error = 'File kegedean, maksimal 5 MB untuk demo ini.';
    } else {
        $baris = $ekstensi === 'xlsx' ? baca_xlsx($file['tmp_name']) : baca_csv($file['tmp_name']);
        $baris = array_values(array_filter($baris, function ($b) {
            return implode('', $b) !== '';
        }));
        if (count($baris) < 2) {
            $error = 'File kosong atau cuma ada header. Minimal 1 baris data.';
        } else {
            $_SESSION['import'] = [
                'nama_file' => $file['name'],
                'header'    => $baris[0],
                'data'      => array_slice($baris, 1, 2000),
            ];
            header('Location: upload.php?step=map');
            exit;
        }
    }
}

$step = $_GET['step'] ?? '';
$data_import = $_SESSION['import'] ?? null;
?>

<h1 class="h3 mono mb-4">import</h1>

<?php if ($error): ?>
  <div class="alert" style="background:#2a1416;border:1px solid var(--merah);color:#ffb3b3"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($step === 'map' && $data_import): ?>
  <?php
    $header = $data_import['header'];
    $data = $data_import['data'];
    $tebakan = tebak_kolom($header);
  ?>
  <div class="panel mb-4">
    <h2>preview — <?= e($data_import['nama_file']) ?></h2>
    <p class="kecil"><?= count($data) ?> baris data terbaca. Cek 8 baris pertama, lalu petakan kolomnya di bawah.</p>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead><tr><th>#</th><?php foreach ($header as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach (array_slice($data, 0, 8) as $i => $b): ?>
          <tr><td class="mono kecil"><?= $i + 2 ?></td>
          <?php foreach ($header as $j => $h): ?><td><?= e($b[$j] ?? '') ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <form method="post" action="import.php" class="panel">
    <h2>column mapping</h2>
    <p class="kecil">Kolom yang sudah ketebak otomatis terpilih. SKU dan Nama wajib dipetakan.</p>
    <div class="row g-3">
      <?php foreach ($kolom_target as $target => $label): ?>
      <div class="col-md-4">
        <label class="form-label mono kecil">tb_produk.<?= $target ?> <?= in_array($target, ['sku', 'nama']) ? '<span style="color:var(--merah)">*</span>' : '' ?></label>
        <select name="map[<?= $target ?>]" class="form-select">
          <option value="-1">— tidak diimport —</option>
          <?php foreach ($header as $i => $h): ?>
            <option value="<?= $i ?>" <?= ($tebakan[$target] ?? -1) === $i ? 'selected' : '' ?>><?= e($h) ?> (kolom <?= $i + 1 ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endforeach; ?>
    </div>

    <hr style="border-color:var(--garis)">
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label mono kecil">unique key (deteksi duplikat)</label>
        <select name="unique_key" class="form-select">
          <option value="sku">sku</option>
          <option value="nama">nama</option>
        </select>
      </div>
      <div class="col-md-8">
        <label class="form-label mono kecil">kalau duplikat ketemu</label>
        <div class="d-flex gap-4 pt-2">
          <label class="form-check-label"><input type="radio" name="mode" value="skip" class="form-check-input" checked> skip barisnya</label>
          <label class="form-check-label"><input type="radio" name="mode" value="update" class="form-check-input"> update data lama</label>
        </div>
      </div>
    </div>

    <div class="d-flex gap-2 mt-4">
      <button class="btn btn-aksen">run import →</button>
      <a href="upload.php" class="btn btn-garis">ganti file</a>
    </div>
  </form>

<?php else: ?>
  <form method="post" enctype="multipart/form-data">
    <div class="dropzone mb-3">
      <div class="mono" style="font-size:2rem;color:var(--aksen)">&gt;_</div>
      <p class="mb-1">Pilih file <strong>.csv</strong> atau <strong>.xlsx</strong> dari Excel / Google Sheets</p>
      <p class="kecil">Baris pertama dianggap header. Delimiter koma atau titik koma dua-duanya kebaca. Maks 5 MB / 2.000 baris.</p>
      <input type="file" name="file" accept=".csv,.xlsx,.txt" class="form-control mx-auto" style="max-width:420px" required>
    </div>
    <button class="btn btn-aksen">upload &amp; preview →</button>
    <a href="sample-products.csv" download class="btn btn-garis">download sample.csv</a>
  </form>

  <div class="panel mt-4">
    <h3>format yang diharapkan</h3>
    <div class="log">sku,nama,kategori,harga,stok
BRG-001,Kopi Arabika 200g,Minuman,85000,40
BRG-002,Gula Aren Cair 500ml,Minuman,32000,120</div>
    <p class="kecil mt-3 mb-0">Nama kolom tidak harus persis sama — di langkah berikutnya kolom bisa dipetakan manual. Sample di atas sengaja berisi beberapa SKU yang sudah ada di database, jadi deteksi duplikatnya langsung kelihatan jalan.</p>
  </div>
<?php endif; ?>

<?php require 'footer.php'; ?>
