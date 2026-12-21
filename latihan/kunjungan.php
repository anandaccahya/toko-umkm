<?php
declare(strict_types=1);

session_start();

// ---------- Tombol reset ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $_SESSION = [];
    setcookie("jumlah_kunjungan", "", ["expires" => time() - 3600]);
    header("Location: kunjungan.php", true, 303);
    exit;
}

// ---------- SESSION: data disimpan di SERVER ----------
$_SESSION["kunjungan"] = ($_SESSION["kunjungan"] ?? 0) + 1;

// ---------- COOKIE: data disimpan di BROWSER ----------
// $_COOKIE berisi nilai yang dikirim browser pada permintaan INI.
$kunjunganCookie = (int) ($_COOKIE["jumlah_kunjungan"] ?? 0) + 1;
setcookie("jumlah_kunjungan", (string) $kunjunganCookie, [
    "expires"  => time() + 60 * 60 * 24 * 7, // berlaku 7 hari
    "httponly" => true,
    "samesite" => "Lax",
]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session vs Cookie</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <main class="wadah sempit">
        <h2>Session vs Cookie</h2>

        <table class="tabel">
            <tr>
                <th></th>
                <th>Session</th>
                <th>Cookie</th>
            </tr>
            <tr>
                <td>Jumlah kunjungan</td>
                <td><?= $_SESSION["kunjungan"] ?></td>
                <td><?= $kunjunganCookie ?></td>
            </tr>
            <tr>
                <td>Disimpan di</td>
                <td>Server (berkas sesi)</td>
                <td>Browser pengunjung</td>
            </tr>
            <tr>
                <td>Browser ditutup</td>
                <td>Mulai dari 1 lagi</td>
                <td>Tetap berlanjut (7 hari)</td>
            </tr>
        </table>

        <p class="info">Nomor sesi Anda: <code><?= htmlspecialchars(session_id()) ?></code></p>

        <form action="kunjungan.php" method="post">
            <button type="submit" class="tombol">Reset keduanya</button>
        </form>
    </main>
</body>
</html>