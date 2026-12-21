<?php
declare(strict_types=1);
require __DIR__ . "/../includes/init.php";

// 1. Tangkap id dari URL: produk-edit.php?id=3
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
$produk = is_int($id) ? ambilProdukById($pdo, $id) : null;

$judulHalaman = "Edit Produk";
$menuAktif = "produk";
$akar = "../";

// 2. Jika id tidak sah atau tidak ada: tampilkan 404 lalu berhenti
if ($produk === null) {
    http_response_code(404);
    require __DIR__ . "/../includes/header.php";
    echo '<main class="wadah sempit"><h2>Produk tidak ditemukan</h2>'
       . '<a class="tombol" href="index.php">Kembali ke daftar produk</a></main>';
    require __DIR__ . "/../includes/footer.php";
    exit;
}

$daftarKategori = ambilSemuaKategori($pdo);
$idKategoriValid = array_map("intval", array_column($daftarKategori, "id"));

// 3. Nilai awal form = data lama dari database
$input = [
    "kode"        => $produk["kode"],
    "nama"        => $produk["nama"],
    "id_kategori" => (string) $produk["id_kategori"],
    "harga"       => (string) $produk["harga"],
    "stok"        => (string) $produk["stok"],
    "deskripsi"   => $produk["deskripsi"] ?? "",
];
$kesalahan = [];

// 4. Proses POST saat tombol Simpan Perubahan diklik
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = ambilInputProduk();
    $kesalahan = validasiProduk($input, $idKategoriValid);

    // Kode boleh sama dengan miliknya sendiri ($id), tidak boleh sama dengan produk lain
    if (!isset($kesalahan["kode"]) && kodeProdukSudahDipakai($pdo, $input["kode"], $id)) {
        $kesalahan["kode"] = "Kode {$input['kode']} sudah dipakai produk lain.";
    }

    if (count($kesalahan) === 0) {
        ubahProduk($pdo, $id, $input); // UPDATE
        setFlash("sukses", "Produk {$input['kode']} berhasil diperbarui."); // P12
        header("Location: index.php", true, 303);
        exit;
    }
}

// 5. Tampilan memakai form bersama _form-produk.php
$aksiForm = "produk-edit.php?id=" . $id;
$labelTombol = "Simpan Perubahan";

require __DIR__ . "/../includes/header.php";
?>
<main class="wadah sempit">
    <div class="baris-judul">
        <h2>Edit Produk <?= e($produk["kode"]) ?></h2>
        <a class="tombol tombol--sekunder tombol--kecil" href="../produk.php?kode=<?= urlencode($produk["kode"]) ?>">Lihat di katalog</a>
    </div>
    <?php require __DIR__ . "/_form-produk.php"; ?>
</main>
<?php require __DIR__ . "/../includes/footer.php"; ?>


