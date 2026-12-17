<?php
require_once __DIR__ . '/auth.php';
wajib_login();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/functions.php';
$halaman = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Excel to MySQL') ?> — excel2mysql</title>
<link href="css/bootstrap.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">
</head>
<body>
<nav class="topbar">
  <div class="container d-flex align-items-center gap-4 flex-wrap">
    <a class="brand" href="index.php"><span class="prompt">&gt;_</span> excel<span class="aksen">2</span>mysql</a>
    <a class="navlink <?= $halaman === 'index.php' ? 'aktif' : '' ?>" href="index.php">data</a>
    <a class="navlink <?= $halaman === 'upload.php' ? 'aktif' : '' ?>" href="upload.php">import</a>
    <a class="navlink" href="export.php">export.csv</a>
    <a class="navlink" href="sample-products.csv" download>sample.csv</a>
    <span class="ms-auto status-db"><span class="dot"></span> mysql connected</span>
    <a class="navlink" href="logout.php">logout</a>
  </div>
</nav>
<main class="container py-4">
