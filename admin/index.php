<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

// Proses POST: tambah stok +10
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idProduk = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $kodeInput = (string) filter_input(INPUT_POST, "kode");

    if (is_int($idProduk)) {
        tambahStokProduk($pdo, $idProduk, 10);
        header("Location: index.php?status=stok&kode=" . urlencode($kodeInput), true, 303);
        exit;
    }
}

$daftarProduk = ambilProduk($pdo);

// Pesan setelah redirect (PRG) menggunakan fungsi pesanStatusProduk()
$status = (string) filter_input(INPUT_GET, "status");
$kodeProduk = filter_input(INPUT_GET, "kode", FILTER_VALIDATE_REGEXP, [
    "options" => ["regexp" => "/^[A-Z][A-Z0-9]{1,9}$/"],
]);

$pesanSukses = is_string($kodeProduk) ? pesanStatusProduk($status, $kodeProduk) : "";

$judulHalaman = "Admin: Produk";
$menuAktif = "produk";
$akar = "../";
require __DIR__ . "/../includes/header.php";
?>

<main class="wadah">
    <div class="baris-judul">
        <h2>Kelola Produk</h2>
        <a class="tombol" href="produk-tambah.php">+ Tambah Produk</a>
    </div>

    <?php if ($pesanSukses !== ""): ?>
        <p class="alert alert--sukses"><?= e($pesanSukses) ?></p>
    <?php endif; ?>

    <p class="alert alert--peringatan">
        Halaman admin belum dilindungi login. Login ditambahkan di Pertemuan 12.
    </p>

    <table class="tabel">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($daftarProduk as $produk): ?>
                <tr>
                    <td><?= e($produk["kode"]) ?></td>
                    <td><?= e($produk["nama"]) ?></td>
                    <td><?= e($produk["kategori"]) ?></td>
                    <td><?= formatRupiah((int) $produk["harga"]) ?></td>
                    <td><?= $produk["stok"] ?></td>
                    <td>
                        <a class="tombol tombol--kecil" href="produk-edit.php?id=<?= $produk["id"] ?>">Edit</a>
                        <form action="index.php" method="post" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $produk["id"] ?>">
                            <input type="hidden" name="kode" value="<?= e($produk["kode"]) ?>">
                            <button type="submit" class="tombol tombol--kecil tombol--sekunder">+10 stok</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>