<?php
$flash = ambilFlash();
$jenisFlash = ["sukses", "gagal", "peringatan"]; // daftar putih kelas CSS
?>
<?php if ($flash !== null && in_array($flash["jenis"], $jenisFlash, true)): ?>
    <p class="alert alert--<?= $flash["jenis"] ?>"><?= e($flash["pesan"]) ?></p>
<?php endif; ?>