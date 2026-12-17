<?php
$host = 'sqlXXX.infinityfree.com';
$user = 'if0_XXXXXXXX';
$pass = 'password_database_kamu';
$db   = 'if0_XXXXXXXX_excel';

$koneksi = mysqli_connect($host, $user, $pass, $db);
if (!$koneksi) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}
mysqli_set_charset($koneksi, 'utf8mb4');
