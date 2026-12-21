<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";
wajibLogin();

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
$kategori = is_int($id) ? ambilKategoriById($pdo, $id) : null;

$judulHalaman = "Hapus Kategori";
$menuAktif = "kategori";
$akar = "../";

if ($kategori === null) {
    http_response_code(404);
    require __DIR__ . "/../includes/header.php";
    echo '<main class="wadah sempit"><h2>Kategori tidak ditemukan</h2>'
        . '<a class="tombol" href="kategori.php">Kembali ke daftar kategori</a></main>';
    require __DIR__ . "/../includes/footer.php";
    exit;
}

$jumlahProduk = hitungProdukKategori($pdo, $id);
$nama = $kategori["nama"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($jumlahProduk > 0) {
        setFlash("gagal", "Kategori $nama tidak dapat dihapus karena masih dipakai oleh $jumlahProduk produk.");
    } else {
        try {
            if (hapusKategori($pdo, $id)) {
                setFlash("sukses", "Kategori $nama berhasil dihapus.");
            } else {
                setFlash("gagal", "Kategori sudah tidak ada.");
            }
        } catch (PDOException $e) {
            error_log("Hapus kategori gagal: " . $e->getMessage());
            setFlash("gagal", "Kategori $nama tidak dapat dihapus karena masih dipakai data lain.");
        }
    }
    header("Location: kategori.php", true, 303);
    exit;
}

require __DIR__ . "/../includes/header.php";
?>
<main class="wadah sempit">
    <h2>Hapus Kategori?</h2>

    <div class="kartu konfirmasi">
        <p><strong><?= e($nama) ?></strong></p>
        <p>Jumlah produk terkait: <?= $jumlahProduk ?></p>
    </div>

    <?php if ($jumlahProduk > 0): ?>
        <p class="alert alert--gagal">
            Kategori ini masih dipakai oleh <?= $jumlahProduk ?> produk, sehingga tidak dapat dihapus.
        </p>
        <a class="tombol tombol--sekunder" href="kategori.php">Kembali</a>
    <?php else: ?>
        <p class="alert alert--peringatan">
            Data yang dihapus tidak dapat dikembalikan. Lanjutkan?
        </p>
        <form action="kategori-hapus.php?id=<?= $id ?>" method="post" class="aksi-hapus">
            <button type="submit" class="tombol tombol--bahaya">Ya, hapus</button>
            <a class="tombol tombol--sekunder" href="kategori.php">Batal</a>
        </form>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/../includes/footer.php"; ?>