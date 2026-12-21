<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";
wajibLogin();

$adminSesi = adminLogin();
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $passwordLama = (string) filter_input(INPUT_POST, "password_lama");
    $passwordBaru = (string) filter_input(INPUT_POST, "password_baru");
    $konfirmasi = (string) filter_input(INPUT_POST, "konfirmasi_password");

    // Password TIDAK di-trim agar spasi yang disengaja tetap dihitung
    if ($passwordLama === "" || $passwordBaru === "" || $konfirmasi === "") {
        $errors[] = "Semua kolom password wajib diisi.";
    }

    if ($passwordBaru !== "" && strlen($passwordBaru) < 8) {
        $errors[] = "Password baru minimal 8 karakter.";
    }

    if ($passwordBaru !== "" && $konfirmasi !== "" && $passwordBaru !== $konfirmasi) {
        $errors[] = "Konfirmasi password baru tidak sama.";
    }

    if ($passwordLama !== "" && $passwordBaru !== "" && $passwordLama === $passwordBaru) {
        $errors[] = "Password baru harus berbeda dari password lama.";
    }

    if ($errors === []) {
        $adminDb = cariAdminByUsername($pdo, $adminSesi["username"]);

        if ($adminDb === null || !password_verify($passwordLama, $adminDb["password_hash"])) {
            $errors[] = "Password lama salah.";
        } else {
            ubahPasswordAdmin($pdo, (int) $adminDb["id"], $passwordBaru);
            session_regenerate_id(true); // perbarui ID sesi setelah kredensial berubah

            setFlash("sukses", "Password berhasil diubah.");
            header("Location: index.php", true, 303);
            exit;
        }
    }
}

$judulHalaman = "Ganti Password";
$menuAktif = "ganti-password";
$akar = "../";
require __DIR__ . "/../includes/header.php";
?>

<main class="wadah sangat-sempit">
    <h2>Ganti Password</h2>

    <?php require __DIR__ . "/../includes/flash.php"; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert--gagal">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="ganti-password.php" method="post" class="form" novalidate>
        <div class="isian">
            <label for="password_lama">Password Lama</label>
            <input type="password" id="password_lama" name="password_lama"
                   autocomplete="current-password">
        </div>

        <div class="isian">
            <label for="password_baru">Password Baru</label>
            <input type="password" id="password_baru" name="password_baru"
                   autocomplete="new-password">
        </div>

        <div class="isian">
            <label for="konfirmasi_password">Ulangi Password Baru</label>
            <input type="password" id="konfirmasi_password" name="konfirmasi_password"
                   autocomplete="new-password">
        </div>

        <button type="submit" class="tombol">Simpan Password</button>
        <a href="index.php" class="tombol tombol--sekunder">Batal</a>
    </form>
</main>

<?php require __DIR__ . "/../includes/footer.php"; ?>