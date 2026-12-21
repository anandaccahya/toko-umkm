<?php
// includes/header.php — bagian atas yang sama di setiap halaman
$akar = $akar ?? "";
$menuAktif = $menuAktif ?? "";
$admin = adminLogin();

$daftarMenu = [
    "katalog" => ["Katalog", "index.php"],
    "pesan"   => ["Pesan", "pesan.php"],
];

if ($admin !== null) {
    $daftarMenu["produk"]   = ["Admin: Produk", "admin/index.php"];
    $daftarMenu["pesanan"]  = ["Admin: Pesanan", "admin/pesanan.php"];
    $daftarMenu["kategori"] = ["Admin: Kategori", "admin/kategori.php"];
    $daftarMenu["ganti-password"] = ["Ganti Password", "admin/ganti-password.php"];
} else {
    $daftarMenu["login"] = ["Login Admin", "admin/login.php"];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judulHalaman) ?> - <?= e($namaToko) ?></title>
    <link rel="stylesheet" href="<?= $akar ?>style.css">
</head>
<body>
<header class="kepala">
    <h1><a href="<?= $akar ?>index.php"><?= e($namaToko) ?></a></h1>
    <nav class="menu">
        <?php foreach ($daftarMenu as $kunci => [$label, $tautan]): ?>
            <a href="<?= $akar . $tautan ?>" class="<?= $kunci === $menuAktif ? "aktif" : "" ?>">
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>

        <?php if ($admin !== null): ?>
            <form method="post" action="<?= $akar ?>admin/logout.php" class="form-keluar">
                <span class="pengguna"><?= e($admin["nama"]) ?></span>
                <button type="submit" class="tombol tombol--kecil tombol--sekunder">Keluar</button>
            </form>
        <?php endif; ?>
    </nav>
</header>