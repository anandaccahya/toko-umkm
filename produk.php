<?php
declare(strict_types=1);

require __DIR__ . "/includes/init.php";

// ---------- 1. Ambil kode dari URL: produk.php?kode=P03 ----------
$kode = (string) filter_input(INPUT_GET, "kode");

// ---------- 2. Baca SATU produk dari database ----------
$produk = ambilProdukByKode($pdo, $kode);

// ---------- 3. Tidak ditemukan: kirim status 404 ----------
if ($produk === null) {
    http_response_code(404);
} else {
    $produkLain = ambilProdukLainSekategori(
        $pdo,
        (int) $produk["id_kategori"],
        (int) $produk["id"]
    );
}

// ---------- 4. Tampilan: header bersama ----------
$judulHalaman = $produk ? $produk["nama"] : "Produk tidak ditemukan";
$menuAktif = "katalog";
require __DIR__ . "/includes/header.php"; 
?>

<main class="wadah sempit">
    <?php if ($produk === null): ?>
        <h2>Produk tidak ditemukan</h2>
        <p class="kosong">Kode produk "<?= e($kode) ?>" tidak ada di katalog.</p>
        <a class="tombol" href="index.php">Kembali ke katalog</a>
    <?php else: ?>
        <?php $status = statusStok($produk["stok"]); ?>
        <article class="kartu detail">
            <span class="<?= kelasBadge($status) ?>"><?= $status ?></span>
            <h2><?= e($produk["nama"]) ?></h2>
            <p class="kategori"><?= e($produk["kategori"]) ?> · <?= e($produk["kode"]) ?></p>
            <p class="harga"><?= formatRupiah((int) $produk["harga"]) ?></p>
            <p><?= nl2br(e($produk["deskripsi"] ?? "")) ?></p>
            <p class="info">Stok tersedia: <?= $produk["stok"] ?></p>

            <?php if ($produk["berat_gram"] !== null): ?>
                <p class="info">Berat produk: <?= (int) $produk["berat_gram"] ?> gram</p>
            <?php endif; ?>
            <?php if ($produk["stok"] > 0): ?>
                <a class="tombol" href="pesan.php?produk=<?= urlencode($produk["kode"]) ?>">Pesan Sekarang</a>
            <?php endif; ?>
            <a href="index.php">← Kembali ke katalog</a>
        </article>
     
        <?php if (count($produkLain) > 0): ?>
            <section class="kartu" style="margin-top: 16px;">
                <h2>Produk lain di kategori ini</h2>
                <div class="grid">
                    <?php foreach ($produkLain as $item): ?>
                        <article class="kartu">
                            <h3><?= e($item["nama"]) ?></h3>
                            <p class="harga"><?= formatRupiah((int) $item["harga"]) ?></p>
                            <p class="kategori"><?= e($item["kategori"]) ?></p>
                            <p>Stok: <?= (int) $item["stok"] ?></p>
                            <a class="tombol" href="produk.php?kode=<?= urlencode($item["kode"]) ?>">
                                Lihat Detail
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require __DIR__ . "/includes/footer.php"; ?>