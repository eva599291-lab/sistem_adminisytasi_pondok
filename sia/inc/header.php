<?php
$cur = basename($_SERVER['SCRIPT_NAME']);
$nav = ['index.php' => '🏠 Dashboard', 'asrama.php' => '🛏️ Asrama', 'santri.php' => '👥 Santri', 'pembayaran.php' => '💳 Pembayaran', 'saw.php' => '📊 Penilaian SAW'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($judul) ?> · SIA Pesantren</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="app">
        <aside>
            <div class="brand"><img src="assets/logo.png" alt="">
                <div><b>Nahdhatul Arifin</b><small>Ambulu · Jember</small></div>
            </div>
            <?php foreach ($nav as $f => $t): ?><a href="<?= $f ?>" class="<?= $cur == $f ? 'on' : '' ?>"><?= $t ?></a><?php endforeach; ?>
            <a href="password.php" class="<?= $cur == 'password.php' ? 'on' : '' ?> low">🔑 Ganti Password</a><a href="logout.php" class="low">⎋ Keluar</a>
        </aside>
        <main>
            <h1><?= e($judul) ?></h1>
            <?php if (!empty($_SESSION['flash'])): ?><div class="flash"><?= e($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']);
                                                                                                        endif; ?>