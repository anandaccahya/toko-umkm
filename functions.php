<?php
declare(strict_types=1);

// Fungsi untuk membaca semua kategori dari database
function ambilSemuaKategori(PDO $pdo): array
{
    $sql = "SELECT k.id, k.nama, COUNT(p.id) AS jumlah_produk
            FROM kategori AS k
            LEFT JOIN produk AS p ON p.id_kategori = k.id
            GROUP BY k.id, k.nama
            ORDER BY k.nama";

    return $pdo->query($sql)->fetchAll();
}

// Fungsi untuk membaca produk dan melakukan pencarian/filter/pengurutan
function ambilProduk(PDO $pdo, string $kataKunci = "", string $kategori = "Semua", string $urut = "termurah"): array
{
    $sql = "SELECT p.kode, p.nama, p.harga, p.stok, k.nama AS kategori
            FROM produk AS p
            JOIN kategori AS k ON k.id = p.id_kategori";

    $kondisi = [];
    $parameter = [];

    if ($kataKunci !== "") {
        $kondisi[] = "(p.nama LIKE :cari OR p.deskripsi LIKE :cari2)";
        $parameter["cari"] = "%" . $kataKunci . "%";
        $parameter["cari2"] = "%" . $kataKunci . "%";
    }

    if ($kategori !== "Semua") {
        $kondisi[] = "k.nama = :kategori";
        $parameter["kategori"] = $kategori;
    }

    if (count($kondisi) > 0) {
        $sql .= " WHERE " . implode(" AND ", $kondisi);
    }

    // Pilihan pengurutan produk
    $pengurutan = [
        "termurah" => "p.harga ASC",
        "termahal" => "p.harga DESC",
        "nama" => "p.nama ASC"
    ];

    $orderBy = $pengurutan[$urut] ?? $pengurutan["termurah"];

    $sql .= " ORDER BY " . $orderBy;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameter);

    return $stmt->fetchAll();
}

// Fungsi untuk mengamankan output HTML
function e(?string $teks): string
{
    return htmlspecialchars($teks ?? "", ENT_QUOTES, "UTF-8");
}

// Fungsi untuk mengubah angka menjadi format Rupiah
function formatRupiah(int $harga): string
{
    return "Rp " . number_format($harga, 0, ",", ".");
}

// Fungsi untuk menentukan status stok
function statusStok(int $stok): string
{
    if ($stok <= 0) {
        return "Habis";
    } elseif ($stok <= 5) {
        return "Stok sedikit";
    }

    return "Tersedia";
}

// Fungsi untuk menentukan warna badge stok
function kelasBadge(string $status): string
{
    return match ($status) {
        "Habis" => "badge badge--habis",
        "Stok sedikit" => "badge badge--menipis",
        default => "badge badge--aman",
    };
}

// Fungsi untuk membaca satu produk berdasarkan kode
function ambilProdukByKode(PDO $pdo, string $kode): ?array
{
    $sql = "SELECT p.id, p.id_kategori, p.kode, p.nama, p.harga, p.stok, p.berat_gram, p.deskripsi,
        k.nama AS kategori
        FROM produk AS p
        JOIN kategori AS k ON k.id = p.id_kategori
        WHERE p.kode = :kode";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(["kode" => $kode]);
    $produk = $stmt->fetch();

    return $produk === false ? null : $produk;
}

function ambilProdukLainSekategori(PDO $pdo, int $idKategori, int $idProduk): array
{
    $sql = "SELECT p.id, p.kode, p.nama, p.harga, p.stok,
                   k.nama AS kategori
            FROM produk AS p
            JOIN kategori AS k ON k.id = p.id_kategori
            WHERE p.id_kategori = :id_kategori
              AND p.id != :id_produk
            LIMIT 3";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "id_kategori" => $idKategori,
        "id_produk" => $idProduk
    ]);

    return $stmt->fetchAll();
}

// Fungsi untuk memvalidasi pesanan
function validasiPesanan(array $input, ?array $produk): array
{
    $kesalahan = [];

    if ($input["nama"] === "") {
        $kesalahan["nama"] = "Nama wajib diisi.";
    }

    if ($input["whatsapp"] === "") {
        $kesalahan["whatsapp"] = "Nomor WhatsApp wajib diisi.";
    } elseif (!preg_match("/^[0-9]{10,15}$/", $input["whatsapp"])) {
        $kesalahan["whatsapp"] = "Nomor WhatsApp tidak valid.";
    }

    if ($produk === null) {
        $kesalahan["kode_produk"] = "Pilih produk dari daftar.";
    } elseif ((int) $produk["stok"] === 0) {
        $kesalahan["kode_produk"] = "Maaf, stok produk ini habis.";
    }

    $jumlah = filter_var($input["jumlah"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 1, "max_range" => 20],
    ]);

    if ($jumlah === false) {
        $kesalahan["jumlah"] = "Jumlah harus angka 1-20.";
    } elseif (
        $produk !== null &&
        (int) $produk["stok"] > 0 &&
        $jumlah > (int) $produk["stok"]
    ) {
        $kesalahan["jumlah"] = "Jumlah melebihi stok (tersisa {$produk['stok']}).";
    }

    return $kesalahan;
}

function simpanPesanan(PDO $pdo, array $pesananBaru): void
{
    $sql = "INSERT INTO pesanan
            (kode, nama, whatsapp, alamat, metode_pengambilan,
             id_produk, jumlah, harga_satuan, catatan)
            VALUES
            (:kode, :nama, :whatsapp, :alamat, :metode_pengambilan,
             :id_produk, :jumlah, :harga_satuan, :catatan)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        "kode" => $pesananBaru["kode"],
        "nama" => $pesananBaru["nama"],
        "whatsapp" => $pesananBaru["whatsapp"],
        "alamat" => $pesananBaru["alamat"],
        "metode_pengambilan" => $pesananBaru["metode_pengambilan"],
        "id_produk" => $pesananBaru["id_produk"],
        "jumlah" => $pesananBaru["jumlah"],
        "harga_satuan" => $pesananBaru["harga"],
        "catatan" => $pesananBaru["catatan"],
    ]);
}

function bacaPesanan(PDO $pdo): array
{
    $sql = "SELECT pesanan.*, produk.nama AS produk,
                   (pesanan.harga_satuan * pesanan.jumlah) AS total
            FROM pesanan
            JOIN produk ON produk.id = pesanan.id_produk
            ORDER BY pesanan.id DESC";

    return $pdo->query($sql)->fetchAll();
}

function buatKodePesanan(PDO $pdo): string
{
    $stmt = $pdo->query("SELECT MAX(id) AS nomor FROM pesanan");
    $nomor = (int) $stmt->fetch()["nomor"] + 1;

    return sprintf("PSN-%04d", $nomor);
}
