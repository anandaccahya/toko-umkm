<?php
declare(strict_types=1);
require __DIR__ . "/../includes/init.php";

$daftarStatus = ["Baru", "Diproses", "Selesai"];

// Proses POST: ubah status pesanan
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idPesanan = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    $statusBaru = (string) filter_input(INPUT_POST, "status");

    if (is_int($idPesanan) && in_array($statusBaru, $daftarStatus, true)) {
        ubahStatusPesanan($pdo, $idPesanan, $statusBaru);
        header("Location: pesanan.php?updated=1", true, 303);
        exit;
    }
}

$daftarPesanan = ambilSemuaPesanan($pdo);
$totalOmzet = array_sum(array_column($daftarPesanan, "total"));
$updated = (string) filter_input(INPUT_GET, "updated");

$judulHalaman = "Admin: Pesanan";
$menuAktif = "pesanan";
$akar = "../";
require __DIR__ . "/../includes/header.php";
?>
<main class="wadah">
    <h2>Daftar Pesanan</h2>
    <p class="info"><?= count($daftarPesanan) ?> pesanan · Total <?= formatRupiah((int) $totalOmzet) ?></p>

    <?php if ($updated === "1"): ?>
        <p class="alert alert--sukses">Status pesanan berhasil diperbarui.</p>
    <?php endif; ?>

    <?php if (count($daftarPesanan) === 0): ?>
        <p class="kosong">Belum ada pesanan.</p>
    <?php else: ?>
        <table class="tabel">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Waktu</th>
                    <th>Nama</th>
                    <th>Produk</th>
                    <th>Jumlah</th>
                    <th>Total</th>
                    <th>Catatan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarPesanan as $pesanan): ?>
                    <tr>
                        <td><?= e($pesanan["kode"]) ?></td>
                        <td><?= e(substr($pesanan["waktu"], 0, 16)) ?></td>
                        <td><?= e($pesanan["nama"]) ?></td>
                        <td><?= e($pesanan["produk"]) ?></td>
                        <td><?= $pesanan["jumlah"] ?></td>
                        <td><?= formatRupiah((int) $pesanan["total"]) ?></td>
                        <td><?= e($pesanan["catatan"] ?? "") ?></td>
                        <td>
                            <form action="pesanan.php" method="post" style="display:flex; gap:6px; align-items:center;">
                                <input type="hidden" name="id" value="<?= $pesanan["id"] ?>">
                                <select name="status">
                                    <?php foreach ($daftarStatus as $opsi): ?>
                                        <option value="<?= e($opsi) ?>" <?= $pesanan["status"] === $opsi ? "selected" : "" ?>>
                                            <?= e($opsi) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="tombol tombol--kecil">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
<?php require __DIR__ . "/../includes/footer.php"; ?>