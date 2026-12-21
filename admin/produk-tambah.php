<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

// 1. Data untuk dropdown dan daftar putih kategori
$daftarKategori = ambilSemuaKategori($pdo);
$idKategoriValid = array_map("intval", array_column($daftarKategori, "id"));

// 2. Nilai awal form (kosong)
$input = ["kode" => "", "nama" => "", "id_kategori" => "", "harga" => "", "stok" => "0", "deskripsi" => ""];
$kesalahan = [];

// 3. Proses POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $input = ambilInputProduk();
    $kesalahan = validasiProduk($input, $idKategoriValid);

    // Kode harus unik: cek ke database
    if (!isset($kesalahan["kode"]) && kodeProdukSudahDipakai($pdo, $input["kode"])) {
        $kesalahan["kode"] = "Kode {$input['kode']} sudah dipakai produk lain.";
    }

    if (count($kesalahan) === 0) {
        tambahProduk($pdo, $input); // CREATE
        setFlash("sukses", "Produk {$input['kode']} berhasil ditambahkan."); // P12
        header("Location: index.php", true, 303);
        exit;
    }
}

// 4. Tampilan
$judulHalaman = "Tambah Produk";
$menuAktif = "produk";
$akar = "../";
$aksiForm = "produk-tambah.php";
$labelTombol = "Simpan Produk";
require __DIR__ . "/../includes/header.php";
?>

<main class="wadah sempit">
    <h2>Tambah Produk</h2>
    <?php require __DIR__ . "/_form-produk.php"; ?>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>