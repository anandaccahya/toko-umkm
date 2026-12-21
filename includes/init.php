<?php
declare(strict_types=1);

require __DIR__ . "/config.php";
require __DIR__ . "/koneksi.php";
require __DIR__ . "/functions.php";
require __DIR__ . "/auth.php"; // P12: login, logout, pesan flash

// P12: mulai session di SEMUA halaman, sebelum ada output HTML.
session_start([
    "cookie_httponly" => true,  // cookie sesi tidak bisa dibaca JavaScript
    "cookie_samesite" => "Lax", // tidak ikut terkirim dari form situs lain
    "use_strict_mode" => true,  // tolak nomor sesi karangan
]);