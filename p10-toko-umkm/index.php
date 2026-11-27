<?php
declare(strict_types=1);

require __DIR__ . "/data.php";
require __DIR__ . "/koneksi.php";
require __DIR__ . "/functions.php";

// ---------- 1. Tangkap parameter GET (sama seperti P9) ----------
$kataKunci = trim((string) filter_input(INPUT_GET, "q"));
$kategoriDipilih = (string) filter_input(INPUT_GET, "kategori");
$urut = (string) filter_input(INPUT_GET, "urut");
// ---------- 2. Daftar kategori kini dibaca dari database ----------
$dataKategori = ambilSemuaKategori($pdo);

$jumlahPerKategori = array_column(
    $dataKategori,
    "jumlah_produk",
    "nama"
);

$daftarKategori = array_merge(
    ["Semua"],
    array_column($dataKategori, "nama")
);

if (!in_array($kategoriDipilih, $daftarKategori, true)) {
    $kategoriDipilih = "Semua";
}

// ---------- 3. Validasi pengurutan ----------
$daftarUrutan = ["termurah", "termahal", "nama"];

if (!in_array($urut, $daftarUrutan, true)) {
    $urut = "termurah";
}

// ---------- 4. Pencarian, filter, dan pengurutan ----------
$produkTampil = ambilProduk($pdo, $kataKunci, $kategoriDipilih, $urut);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog · <?= e($namaToko) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="kepala">
    <h1><?= e($namaToko) ?></h1>
    <nav class="menu">
        <a href="index.php" class="aktif">Katalog</a>
        <a href="pesan.php">Pesan</a>
        <a href="daftar-pesanan.php">Daftar Pesanan</a>
    </nav>
</header>

<main class="wadah">
    <form action="index.php" method="get" class="cari">
        <input type="search" name="q" placeholder="Cari produk..." value="<?= e($kataKunci) ?>">
        <select name="kategori">
            <?php foreach ($daftarKategori as $kategori): ?>
                <option value="<?= e($kategori) ?>" <?= $kategori === $kategoriDipilih ? "selected" : "" ?>>
                    <?= e(
                        $kategori === "Semua"
                            ? $kategori
                            : $kategori . " (" . $jumlahPerKategori[$kategori] . ")"
                    ) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="urut">
            <option value="termurah" <?= $urut === "termurah" ? "selected" : "" ?>>Harga Termurah</option>
            <option value="termahal" <?= $urut === "termahal" ? "selected" : "" ?>>Harga Termahal</option>
            <option value="nama" <?= $urut === "nama" ? "selected" : "" ?>>Nama Produk</option>
    </select>
        <button type="submit">Cari</button>
    </form>

    <p class="info"><?= count($produkTampil) ?> produk ditemukan.</p>

    <section class="grid">
        <?php if (count($produkTampil) === 0): ?>
            <p class="kosong">Produk tidak ditemukan.</p>
        <?php endif; ?>

        <?php foreach ($produkTampil as $produk): ?>
            <?php $status = statusStok($produk["stok"]); ?>
            <article class="kartu">
                <span class="<?= kelasBadge($status) ?>"><?= $status ?></span>
                <h2>
                    <a href="produk.php?kode=<?= urlencode($produk["kode"]) ?>">
                        <?= e($produk["nama"]) ?>
                    </a>
                </h2>
                <p class="kategori"><?= e($produk["kategori"]) ?> · <?= e($produk["kode"]) ?></p>
                <p class="harga"><?= formatRupiah($produk["harga"]) ?></p>
                <?php if ($produk["stok"] > 0): ?>
                    <a class="tombol" href="pesan.php?produk=<?= urlencode($produk["kode"]) ?>">Pesan</a>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
</main>

<footer class="kaki">
    <p>&copy; <?= date("Y") ?> Pemrograman Web · Informatika TSU</p>
</footer>
</body>
</html>
