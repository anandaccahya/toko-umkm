<?php
declare(strict_types=1);
require __DIR__ . "/../includes/init.php";
wajibLogin();

$nama = "";
$kesalahan = "";

// Proses POST: tambah kategori baru
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama = trim((string) filter_input(INPUT_POST, "nama"));

    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 50) {
        $kesalahan = "Nama kategori harus 2-50 karakter.";
    } elseif (namaKategoriSudahDipakai($pdo, $nama)) {
        $kesalahan = "Kategori {$nama} sudah ada.";
    } else {
        tambahKategori($pdo, $nama);
        setFlash("sukses", "Kategori {$nama} berhasil ditambahkan.");
        header("Location: kategori.php", true, 303);
        exit;
    }
}

$daftarKategori = ambilSemuaKategori($pdo);

$judulHalaman = "Admin: Kategori";
$menuAktif = "kategori";
$akar = "../";
require __DIR__ . "/../includes/header.php";
?>
<main class="wadah sempit">
    <h2>Kelola Kategori</h2>

    <?php require __DIR__ . "/../includes/flash.php"; ?>

    <form action="kategori.php" method="post" class="form" novalidate>
        <div class="isian">
            <label for="nama">Tambah kategori baru</label>
            <input type="text" id="nama" name="nama" maxlength="50" value="<?= e($nama) ?>" placeholder="Misal: Kerajinan">
            <?php if ($kesalahan !== ""): ?>
                <small class="galat"><?= e($kesalahan) ?></small>
            <?php endif; ?>
        </div>
        <button type="submit" class="tombol">+ Tambah Kategori</button>
    </form>

    <table class="tabel" style="margin-top: 20px;">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama Kategori</th>
                <th>Jumlah Produk</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($daftarKategori as $kategori): ?>
                <tr>
                    <td><?= $kategori["id"] ?></td>
                    <td><?= e($kategori["nama"]) ?></td>
                    <td><?= $kategori["jumlah_produk"] ?></td>
                    <td>
                        <a class="tombol tombol--kecil tombol--bahaya"
                           href="kategori-hapus.php?id=<?= $kategori["id"] ?>">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>
<?php require __DIR__ . "/../includes/footer.php"; ?>