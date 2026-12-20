<?php
declare(strict_types=1);

require __DIR__ . "/koneksi.php";
require __DIR__ . "/functions.php";

$sql = "SELECT
            k.nama AS kategori,
            COUNT(p.id) AS jumlah_produk,
            SUM(p.harga * p.stok) AS total_nilai_stok
        FROM kategori AS k
        LEFT JOIN produk AS p ON p.id_kategori = k.id
        GROUP BY k.id, k.nama
        ORDER BY k.nama";

$stmt = $pdo->query($sql);
$ringkasan = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Ringkasan Produk</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<main class="container">
    <h1>Ringkasan Produk per Kategori</h1>

    <table class="tabel-ringkasan">
        <thead>
            <tr>
                <th>Kategori</th>
                <th>Jumlah Produk</th>
                <th>Total Nilai Stok</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ringkasan as $item): ?>
                <tr>
                    <td><?= e($item["kategori"]) ?></td>
                    <td><?= (int) $item["jumlah_produk"] ?></td>
                    <td><?= formatRupiah((int) ($item["total_nilai_stok"] ?? 0)) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p><a href="index.php">Kembali ke katalog</a></p>
</main>

</body>
</html>
