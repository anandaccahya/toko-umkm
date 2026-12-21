<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";
wajibLogin();

// Proses POST: tambah stok +10
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idProduk = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $kodeInput = (string) filter_input(INPUT_POST, "kode");

    if (is_int($idProduk)) {
        tambahStokProduk($pdo, $idProduk, 10);
        setFlash("sukses", "Stok produk {$kodeInput} berhasil ditambah +10."); // P12: pesan flash
        header("Location: index.php", true, 303);
        exit;
    }
}

$daftarProduk = ambilProduk($pdo);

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

    <?php require __DIR__ . "/../includes/flash.php"; ?>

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
                        <a class="tombol tombol--kecil tombol--bahaya" href="produk-hapus.php?id=<?= $produk["id"] ?>">Hapus</a>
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