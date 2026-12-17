<?php
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

$kolom_target = [
    'sku'      => 'SKU',
    'nama'     => 'Nama Produk',
    'kategori' => 'Kategori',
    'harga'    => 'Harga',
    'stok'     => 'Stok',
];

function baca_csv($path) {
    $baris = [];
    $handle = fopen($path, 'r');
    if (!$handle) return $baris;
    $sampel = fread($handle, 4096);
    rewind($handle);
    $delimiter = substr_count($sampel, ';') > substr_count($sampel, ',') ? ';' : ',';
    while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
        $baris[] = array_map(fn($v) => trim((string)$v), $data);
    }
    fclose($handle);
    return $baris;
}

function baca_xlsx($path) {
    if (!class_exists('ZipArchive')) return [];
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return [];

    $shared = [];
    $isi_shared = $zip->getFromName('xl/sharedStrings.xml');
    if ($isi_shared !== false) {
        $xml = simplexml_load_string($isi_shared);
        foreach ($xml->si as $si) {
            $teks = '';
            if (isset($si->t)) {
                $teks = (string)$si->t;
            } else {
                foreach ($si->r as $r) $teks .= (string)$r->t;
            }
            $shared[] = $teks;
        }
    }

    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheet === false) {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $nama)) {
                $sheet = $zip->getFromName($nama);
                break;
            }
        }
    }
    $zip->close();
    if ($sheet === false) return [];

    $xml = simplexml_load_string($sheet);
    $baris = [];
    foreach ($xml->sheetData->row as $row) {
        $sel = [];
        $maks = 0;
        foreach ($row->c as $c) {
            $ref = (string)$c['r'];
            preg_match('/^([A-Z]+)/', $ref, $m);
            $kolom = 0;
            foreach (str_split($m[1]) as $huruf) {
                $kolom = $kolom * 26 + (ord($huruf) - 64);
            }
            $kolom--;
            $tipe = (string)$c['t'];
            if ($tipe === 's') {
                $nilai = $shared[(int)$c->v] ?? '';
            } elseif ($tipe === 'inlineStr') {
                $nilai = (string)$c->is->t;
            } else {
                $nilai = isset($c->v) ? (string)$c->v : '';
            }
            $sel[$kolom] = trim($nilai);
            if ($kolom > $maks) $maks = $kolom;
        }
        $penuh = [];
        for ($i = 0; $i <= $maks; $i++) $penuh[] = $sel[$i] ?? '';
        $baris[] = $penuh;
    }
    return $baris;
}

function tebak_kolom($header) {
    $peta = [
        'sku'      => ['sku', 'kode', 'code', 'id produk', 'barcode'],
        'nama'     => ['nama', 'name', 'produk', 'product', 'item', 'nama produk'],
        'kategori' => ['kategori', 'category', 'jenis', 'group'],
        'harga'    => ['harga', 'price', 'harga jual', 'satuan harga'],
        'stok'     => ['stok', 'stock', 'qty', 'jumlah', 'quantity', 'persediaan'],
    ];
    $hasil = [];
    foreach ($header as $i => $judul) {
        $judul = strtolower(trim($judul));
        foreach ($peta as $target => $alias) {
            if (in_array($judul, $alias) && !isset($hasil[$target])) {
                $hasil[$target] = $i;
            }
        }
    }
    return $hasil;
}
