<?php
declare(strict_types=1);
const BATAS_DIAM = 1800; // 30 menit (30 x 60 detik)

const COOKIE_USERNAME = "ingat_username";

// ---------------------------------------------------------------------
// Login
// ---------------------------------------------------------------------
function cariAdminByUsername(PDO $pdo, string $username): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, username, password_hash, nama
         FROM admin
         WHERE username = :username"
    );
    $stmt->execute(["username" => $username]);
    $admin = $stmt->fetch();

    return $admin === false ? null : $admin;
}

// Mengembalikan data admin jika username DAN password cocok, selain itu null.
function cobaLogin(PDO $pdo, string $username, string $password): ?array
{
    $admin = cariAdminByUsername($pdo, $username);

    if ($admin === null || !password_verify($password, $admin["password_hash"])) {
        return null; // pesan yang sama untuk username salah maupun password salah
    }

    return $admin;
}

function simpanLogin(array $admin): void
{
    session_regenerate_id(true); // nomor sesi baru setelah login

    $_SESSION["admin"] = [
        "id"       => (int) $admin["id"],
        "username" => $admin["username"],
        "nama"     => $admin["nama"],
    ];
}

function adminLogin(): ?array
{
    return $_SESSION["admin"] ?? null;
}

// ---------------------------------------------------------------------
// Logout
// ---------------------------------------------------------------------
function keluar(): void
{
    $_SESSION = []; // kosongkan isi sesi

    $p = session_get_cookie_params();
    setcookie(session_name(), "", [ // hapus cookie PHPSESSID di browser
        "expires"  => time() - 3600,
        "path"     => $p["path"],
        "httponly" => true,
        "samesite" => "Lax",
    ]);

    session_destroy(); // hapus berkas sesi di server
}

// ---------------------------------------------------------------------
// Cookie "ingat username" (hanya username, TIDAK PERNAH password)
// ---------------------------------------------------------------------
function ingatUsername(string $username): void
{
    setcookie(COOKIE_USERNAME, $username, [
        "expires"  => time() + 60 * 60 * 24 * 30, // 30 hari
        "path"     => "/",
        "httponly" => true,
        "samesite" => "Lax",
    ]);
}

function lupakanUsername(): void
{
    setcookie(COOKIE_USERNAME, "", ["expires" => time() - 3600, "path" => "/"]);
}

// ---------------------------------------------------------------------
// Pesan flash: disimpan sebelum redirect, tampil SEKALI di halaman tujuan
// ---------------------------------------------------------------------
function setFlash(string $jenis, string $pesan): void
{
    $_SESSION["flash"] = ["jenis" => $jenis, "pesan" => $pesan];
}

function ambilFlash(): ?array
{
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]); // dibaca sekali lalu dibuang

    return $flash;
}

function wajibLogin(): void
{
    if (adminLogin() === null) {
        setFlash("peringatan", "Silakan login terlebih dahulu.");
        header("Location: login.php", true, 303);
        exit;
    }

    $sekarang = time();
    if (
        isset($_SESSION["terakhir_aktif"]) &&
        ($sekarang - (int) $_SESSION["terakhir_aktif"]) > BATAS_DIAM
    ) {
        keluar();
        header("Location: login.php?alasan=berakhir", true, 303);
        exit;
    }

    $_SESSION["terakhir_aktif"] = $sekarang;
}

function ubahPasswordAdmin(PDO $pdo, int $idAdmin, string $passwordBaru): void
{
    $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        "UPDATE admin
         SET password_hash = :hash
         WHERE id = :id"
    );
    $stmt->execute([
        "hash" => $hashBaru,
        "id"   => $idAdmin,
    ]);
}