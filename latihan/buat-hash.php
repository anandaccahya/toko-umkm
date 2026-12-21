<?php
declare(strict_types=1);

$password = (string) filter_input(INPUT_POST, "password");
$hash1 = $hash2 = "";

if ($password !== "") {
    $hash1 = password_hash($password, PASSWORD_DEFAULT);
    $hash2 = password_hash($password, PASSWORD_DEFAULT); // password sama, hash berbeda
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>password_hash() dan password_verify()</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <main class="wadah sempit">
        <h2>password_hash() dan password_verify()</h2>

        <form action="buat-hash.php" method="post" class="form">
            <div class="isian">
                <label for="password">Password percobaan</label>
                <input type="text" id="password" name="password" value="<?= htmlspecialchars($password) ?>" placeholder="Contoh: Sekar@2026">
            </div>
            <button type="submit" class="tombol">Buat hash</button>
        </form>

        <?php if ($hash1 !== ""): ?>
            <table class="tabel" style="margin-top: 16px;">
                <tr>
                    <th>Percobaan</th>
                    <th>Hasil</th>
                </tr>
                <tr>
                    <td>Hash ke-1</td>
                    <td><code><?= htmlspecialchars($hash1) ?></code></td>
                </tr>
                <tr>
                    <td>Hash ke-2</td>
                    <td><code><?= htmlspecialchars($hash2) ?></code></td>
                </tr>
                <tr>
                    <td>password_verify(password, hash ke-1)</td>
                    <td><?= password_verify($password, $hash1) ? "true (cocok)" : "false (tidak cocok)" ?></td>
                </tr>
                <tr>
                    <td>password_verify(password, hash ke-2)</td>
                    <td><?= password_verify($password, $hash2) ? "true (cocok)" : "false (tidak cocok)" ?></td>
                </tr>
                <tr>
                    <td>password_verify("salah123", hash ke-1)</td>
                    <td><?= password_verify("salah123", $hash1) ? "true (cocok)" : "false (tidak cocok)" ?></td>
                </tr>
                <tr>
                    <td>md5 (JANGAN dipakai)</td>
                    <td><code><?= md5($password) ?></code><br><small>selalu sama, mudah ditebak</small></td>
                </tr>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>