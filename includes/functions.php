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
    $sql = "SELECT p.id, p.kode, p.nama, p.harga, p.stok, k.nama AS kategori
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

function buatKodePesanan(): string
{
    // Contoh hasil: PSN-3FA9C1 (6 karakter heksadesimal acak)
    return "PSN-" . strtoupper(bin2hex(random_bytes(3)));
}

// Menyimpan pesanan DAN mengurangi stok sebagai satu paket (transaksi).
// Mengembalikan kode pesanan; melempar RuntimeException jika stok tidak cukup.
function simpanPesanan(PDO $pdo, array $produk, array $input): string
{
    $kode = buatKodePesanan();
    $jumlah = (int) $input["jumlah"];

    $pdo->beginTransaction();
    try {
        // 1. CREATE: catat pesanan
        $stmt = $pdo->prepare(
            "INSERT INTO pesanan (kode, waktu, nama, whatsapp, id_produk, jumlah, harga_satuan, catatan)
             VALUES (:kode, :waktu, :nama, :whatsapp, :id_produk, :jumlah, :harga_satuan, :catatan)"
        );
        $stmt->execute([
            "kode"         => $kode,
            "waktu"        => date("Y-m-d H:i:s"),
            "nama"         => $input["nama"],
            "whatsapp"     => $input["whatsapp"],
            "id_produk"    => $produk["id"],
            "jumlah"       => $jumlah,
            "harga_satuan" => $produk["harga"],
            "catatan"      => $input["catatan"] === "" ? null : $input["catatan"],
        ]);

        // 2. UPDATE: kurangi stok, hanya jika stok masih cukup
        $stmt = $pdo->prepare(
            "UPDATE produk SET stok = stok - :jumlah
             WHERE id = :id AND stok >= :jumlah_cek"
        );
        $stmt->execute([
            "jumlah"     => $jumlah,
            "id"         => $produk["id"],
            "jumlah_cek" => $jumlah,
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException("Stok tidak mencukupi.");
        }

        $pdo->commit();
        return $kode;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Baru P11: dipakai halaman edit (parameter URL ?id=3)
function ambilProdukById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, kode, nama, id_kategori, harga, stok, deskripsi
         FROM produk
         WHERE id = :id"
    );
    $stmt->execute(["id" => $id]);
    $produk = $stmt->fetch();
    return $produk === false ? null : $produk;
}

// Baru P11: daftar pesanan dari tabel (menggantikan file JSON)
function ambilSemuaPesanan(PDO $pdo): array
{
    $sql = "SELECT ps.id, ps.kode, ps.waktu, ps.nama, ps.whatsapp, ps.jumlah,
                   ps.harga_satuan, ps.jumlah * ps.harga_satuan AS total,
                   ps.catatan, ps.status, pr.nama AS produk
            FROM pesanan AS ps
            JOIN produk AS pr ON pr.id = ps.id_produk
            ORDER BY ps.waktu DESC, ps.id DESC";
    return $pdo->query($sql)->fetchAll();
}

// Baru P11: menangkap isian form produk (dipakai halaman tambah DAN edit)
function ambilInputProduk(): array
{
    return [
        "kode"        => strtoupper(trim((string) filter_input(INPUT_POST, "kode"))),
        "nama"        => trim((string) filter_input(INPUT_POST, "nama")),
        "id_kategori" => (string) filter_input(INPUT_POST, "id_kategori"),
        "harga"       => trim((string) filter_input(INPUT_POST, "harga")),
        "stok"        => trim((string) filter_input(INPUT_POST, "stok")),
        "deskripsi"   => trim((string) filter_input(INPUT_POST, "deskripsi")),
    ];
}

// Baru P11: validasi form tambah/edit produk
function validasiProduk(array $input, array $idKategoriValid): array
{
    $kesalahan = [];

    if (!preg_match("/^[A-Z][A-Z0-9]{1,9}$/", $input["kode"])) {
        $kesalahan["kode"] = "Kode 2-10 karakter: huruf besar di depan, lalu huruf besar/angka (contoh P07).";
    }

    $panjangNama = mb_strlen($input["nama"]);
    if ($panjangNama < 3 || $panjangNama > 100) {
        $kesalahan["nama"] = "Nama produk harus 3-100 karakter.";
    }

    $idKategori = filter_var($input["id_kategori"], FILTER_VALIDATE_INT);
    if ($idKategori === false || !in_array($idKategori, $idKategoriValid, true)) {
        $kesalahan["id_kategori"] = "Pilih kategori dari daftar.";
    }

    $harga = filter_var($input["harga"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 500, "max_range" => 100000000],
    ]);
    if ($harga === false) {
        $kesalahan["harga"] = "Harga harus angka bulat, minimal 500.";
    }

    $stok = filter_var($input["stok"], FILTER_VALIDATE_INT, [
        "options" => ["min_range" => 0, "max_range" => 10000],
    ]);
    if ($stok === false) {
        $kesalahan["stok"] = "Stok harus angka bulat 0-10000.";
    }

    if (mb_strlen($input["deskripsi"]) > 1000) {
        $kesalahan["deskripsi"] = "Deskripsi maksimal 1000 karakter.";
    }

    return $kesalahan;
}

// Baru P11: cek kode produk agar tidak kembar
function kodeProdukSudahDipakai(PDO $pdo, string $kode, int $kecualiId = 0): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE kode = :kode AND id <> :id");
    $stmt->execute(["kode" => $kode, "id" => $kecualiId]);
    return (int) $stmt->fetchColumn() > 0;
}

// Baru P11: CREATE produk baru
function tambahProduk(PDO $pdo, array $data): int
{
    $sql = "INSERT INTO produk (kode, nama, id_kategori, harga, stok, deskripsi)
            VALUES (:kode, :nama, :id_kategori, :harga, :stok, :deskripsi)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "kode"        => $data["kode"],
        "nama"        => $data["nama"],
        "id_kategori" => (int) $data["id_kategori"],
        "harga"       => (int) $data["harga"],
        "stok"        => (int) $data["stok"],
        "deskripsi"   => $data["deskripsi"] === "" ? null : $data["deskripsi"],
    ]);
    return (int) $pdo->lastInsertId();
}

function ubahProduk(PDO $pdo, int $id, array $data): void
{
    $sql = "UPDATE produk 
            SET kode = :kode,
                nama = :nama,
                id_kategori = :id_kategori,
                harga = :harga,
                stok = :stok,
                deskripsi = :deskripsi
            WHERE id = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "kode"        => $data["kode"],
        "nama"        => $data["nama"],
        "id_kategori" => (int) $data["id_kategori"],
        "harga"       => (int) $data["harga"],
        "stok"        => (int) $data["stok"],
        "deskripsi"   => $data["deskripsi"] === "" ? null : $data["deskripsi"],
        "id"          => $id,
    ]);
}

function namaKategoriSudahDipakai(PDO $pdo, string $nama): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM kategori WHERE LOWER(nama) = LOWER(:nama)");
    $stmt->execute(["nama" => $nama]);
    return (int) $stmt->fetchColumn() > 0;
}

function tambahKategori(PDO $pdo, string $nama): int
{
    $stmt = $pdo->prepare("INSERT INTO kategori (nama) VALUES (:nama)");
    $stmt->execute(["nama" => $nama]);
    return (int) $pdo->lastInsertId();
}

function tambahStokProduk(PDO $pdo, int $id, int $jumlah = 10): void
{
    $stmt = $pdo->prepare("UPDATE produk SET stok = stok + :jumlah WHERE id = :id");
    $stmt->execute([
        "jumlah" => $jumlah,
        "id"     => $id,
    ]);
}

function ubahStatusPesanan(PDO $pdo, int $id, string $status): void
{
    $stmt = $pdo->prepare("UPDATE pesanan SET status = :status WHERE id = :id");
    $stmt->execute([
        "status" => $status,
        "id"     => $id,
    ]);
}

function pesanStatusProduk(string $status, string $kode): string
{
    $pesan = match ($status) {
        "ditambah" => "Produk %s berhasil ditambahkan.",
        "diubah"   => "Produk %s berhasil diperbarui.",
        "stok"     => "Stok produk %s berhasil ditambah 10.",
        default    => "",
    };

    return $pesan === "" ? "" : sprintf($pesan, $kode);
}

// ------------------------------------------------------------------
// DELETE (baru di Pertemuan 12)
// ------------------------------------------------------------------

// Berapa pesanan yang merujuk produk ini? (FOREIGN KEY ON DELETE RESTRICT)
function hitungPesananProduk(PDO $pdo, int $idProduk): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE id_produk = :id");
    $stmt->execute(["id" => $idProduk]);
    return (int) $stmt->fetchColumn();
}

// Mengembalikan true jika tepat satu baris terhapus.
function hapusProduk(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare("DELETE FROM produk WHERE id = :id"); // WHERE wajib!
    $stmt->execute(["id" => $id]);
    return $stmt->rowCount() === 1;
}

// ------------------------------------------------------------------
// Latihan Mandiri: Hapus Kategori
// ------------------------------------------------------------------

function ambilKategoriById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT id, nama FROM kategori WHERE id = :id");
    $stmt->execute(["id" => $id]);
    $kategori = $stmt->fetch();
    return $kategori === false ? null : $kategori;
}

function hitungProdukKategori(PDO $pdo, int $idKategori): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE id_kategori = :id");
    $stmt->execute(["id" => $idKategori]);
    return (int) $stmt->fetchColumn();
}

function hapusKategori(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare("DELETE FROM kategori WHERE id = :id");
    $stmt->execute(["id" => $id]);
    return $stmt->rowCount() === 1;
}
