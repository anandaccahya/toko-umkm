<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

const MAKS_GAGAL_LOGIN = 3;
const DURASI_KUNCI_DETIK = 60;

// Cek apakah sesi sedang dikunci karena terlalu banyak gagal login
$sisaWaktu = 0;
if (isset($_SESSION["login_terkunci_sampai"])) {
    $sisaWaktu = (int) $_SESSION["login_terkunci_sampai"] - time();
    if ($sisaWaktu <= 0) {
        // Masa tunggu 60 detik sudah habis, reset hitungan
        unset($_SESSION["login_terkunci_sampai"], $_SESSION["login_gagal"]);
        $sisaWaktu = 0;
    }
}

// Sudah login? Tidak perlu melihat form lagi.
if (adminLogin() !== null) {
    header("Location: index.php", true, 303);
    exit;
}

// Nilai awal username: dari cookie "ingat username" (jika pernah dicentang)
$username = $_COOKIE[COOKIE_USERNAME] ?? "";
$ingat = $username !== "";
$pesanGagal = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim((string) filter_input(INPUT_POST, "username"));
    $password = (string) filter_input(INPUT_POST, "password"); // password TIDAK di-trim
    $ingat = filter_input(INPUT_POST, "ingat") === "1";

    if ($sisaWaktu > 0) {
        // Tolak langsung selama masih terkunci (meski password benar)
        $pesanGagal = "Terlalu banyak percobaan gagal. Coba lagi dalam {$sisaWaktu} detik.";
    } elseif ($username === "" || $password === "") {
        // Form kosong tidak dihitung sebagai percobaan gagal
        $pesanGagal = "Username dan password wajib diisi.";
    } else {
        $admin = cobaLogin($pdo, $username, $password);

        if ($admin === null) {
            // Tambah hitungan gagal
            $gagal = (int) ($_SESSION["login_gagal"] ?? 0) + 1;
            $_SESSION["login_gagal"] = $gagal;

            if ($gagal >= MAKS_GAGAL_LOGIN) {
                $_SESSION["login_terkunci_sampai"] = time() + DURASI_KUNCI_DETIK;
                $sisaWaktu = DURASI_KUNCI_DETIK;
                $pesanGagal = "Terlalu banyak percobaan gagal. Login dikunci selama " . DURASI_KUNCI_DETIK . " detik.";
            } else {
                $sisaPercobaan = MAKS_GAGAL_LOGIN - $gagal;
                $pesanGagal = "Username atau password salah. (Sisa percobaan: {$sisaPercobaan})";
            }
        } else {
            // Login berhasil: bersihkan hitungan gagal dan kunci
            unset($_SESSION["login_gagal"], $_SESSION["login_terkunci_sampai"]);

            simpanLogin($admin);
            $_SESSION["terakhir_aktif"] = time(); // catat waktu aktif awal (Latihan 3)

            if ($ingat) {
                ingatUsername($admin["username"]);
            } else {
                lupakanUsername();
            }

            setFlash("sukses", "Selamat datang, {$admin['nama']}.");
            header("Location: index.php", true, 303);
            exit;
        }
    }
}

// Jika halaman di-refresh saat masih terkunci, tetap tampilkan sisa waktunya
if ($sisaWaktu > 0 && $pesanGagal === "") {
    $pesanGagal = "Terlalu banyak percobaan gagal. Coba lagi dalam {$sisaWaktu} detik.";
}

$sudahKeluar = filter_input(INPUT_GET, "keluar") === "1";
$sesiBerakhir = filter_input(INPUT_GET, "alasan") === "berakhir";

$judulHalaman = "Login Admin";
$menuAktif = "login";
$akar = "../";
require __DIR__ . "/../includes/header.php";
?>

<main class="wadah sangat-sempit">
    <h2>Login Admin</h2>

    <?php require __DIR__ . "/../includes/flash.php"; ?>

    <?php if ($sudahKeluar): ?>
        <p class="alert alert--sukses">Anda sudah keluar. Sampai jumpa.</p>
    <?php endif; ?>

    <?php if ($sesiBerakhir): ?>
        <p class="alert alert--peringatan">Sesi berakhir. Silakan login kembali.</p>
    <?php endif; ?>

    <?php if ($pesanGagal !== ""): ?>
        <p class="alert alert--gagal"><?= e($pesanGagal) ?></p>
    <?php endif; ?>

    <form action="login.php" method="post" class="form" novalidate>
        <div class="isian">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" maxlength="30"
                   autocomplete="username" value="<?= e($username) ?>">
        </div>

        <div class="isian">
            <label for="password">Password</label>
            <!-- value password TIDAK pernah diisi ulang -->
            <input type="password" id="password" name="password" autocomplete="current-password">
        </div>

        <label class="centang">
            <input type="checkbox" name="ingat" value="1" <?= $ingat ? "checked" : "" ?>>
            Ingat username saya di komputer ini
        </label>

        <button type="submit" class="tombol" <?= $sisaWaktu > 0 ? "disabled" : "" ?>>Masuk</button>
    </form>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>