<?php
declare(strict_types=1);

require __DIR__ . "/../includes/init.php";

// Logout hanya lewat POST (tombol "Keluar" di header).
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php", true, 303);
    exit;
}

keluar();
header("Location: login.php?keluar=1", true, 303);
exit;