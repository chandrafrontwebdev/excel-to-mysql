<?php
if (session_status() === PHP_SESSION_NONE) session_start();

$hash_password_demo = '$2y$10$2FRkmMtQqYH1gcdVZJPVEeGLnLxZFrUb1M8gnopjisY1x05OEvzP.';

function sudah_login(): bool
{
    return !empty($_SESSION['login_demo']);
}

function wajib_login(): void
{
    if (!sudah_login()) {
        header('Location: login.php');
        exit;
    }
}
