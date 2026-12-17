<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

if (sudah_login()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (password_verify($password, $hash_password_demo)) {
        session_regenerate_id(true);
        $_SESSION['login_demo'] = true;
        header('Location: index.php');
        exit;
    }
    $error = 'Password salah, coba lagi.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — excel2mysql</title>
<link href="css/bootstrap.min.css" rel="stylesheet">
<link href="style.css" rel="stylesheet">
</head>
<body>
<main class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
      <div class="panel mt-5">
        <div class="brand mb-3"><span class="prompt">&gt;_</span> excel<span class="aksen">2</span>mysql</div>
        <h2>login demo</h2>
        <p class="kecil">Masukkan password demo untuk membuka tool ini. Password-nya <code>demo123</code> — memang sengaja ditulis terbuka, ini cuma gerbang biar data demo nggak diacak orang iseng.</p>
        <?php if ($error !== ''): ?>
          <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label class="form-label kecil" for="password">password</label>
            <input class="form-control" type="password" id="password" name="password" placeholder="demo123" autofocus required>
          </div>
          <button class="btn btn-aksen w-100" type="submit">masuk</button>
        </form>
      </div>
    </div>
  </div>
</main>
</body>
</html>
