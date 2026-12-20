<?php
// admin/_form-produk.php — potongan form yang dipakai BERSAMA oleh
// produk-tambah.php dan produk-edit.php (nama diawali _ = bukan halaman)
?>
<?php if (count($kesalahan) > 0): ?>
    <p class="alert alert--gagal">Periksa kembali isian yang ditandai merah.</p>
<?php endif; ?>

<form action="<?= e($aksiForm) ?>" method="post" class="form" novalidate>
    <div class="isian">
        <label for="kode">Kode produk</label>
        <input type="text" id="kode" name="kode" maxlength="10" placeholder="P07"
               value="<?= e($input["kode"]) ?>">
        <?php if (isset($kesalahan["kode"])): ?>
            <small class="galat"><?= e($kesalahan["kode"]) ?></small>
        <?php endif; ?>
    </div>

    <div class="isian">
        <label for="nama">Nama produk</label>
        <input type="text" id="nama" name="nama" maxlength="100" value="<?= e($input["nama"]) ?>">
        <?php if (isset($kesalahan["nama"])): ?>
            <small class="galat"><?= e($kesalahan["nama"]) ?></small>
        <?php endif; ?>
    </div>

    <div class="isian">
        <label for="id_kategori">Kategori</label>
        <select id="id_kategori" name="id_kategori">
            <option value="">-- pilih kategori --</option>
            <?php foreach ($daftarKategori as $kategori): ?>
                <option value="<?= $kategori["id"] ?>"
                    <?= (string) $kategori["id"] === $input["id_kategori"] ? "selected" : "" ?>>
                    <?= e($kategori["nama"]) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($kesalahan["id_kategori"])): ?>
            <small class="galat"><?= e($kesalahan["id_kategori"]) ?></small>
        <?php endif; ?>
    </div>

    <div class="isian-ganda">
        <div class="isian">
            <label for="harga">Harga (Rp)</label>
            <input type="number" id="harga" name="harga" min="500" value="<?= e($input["harga"]) ?>">
            <?php if (isset($kesalahan["harga"])): ?>
                <small class="galat"><?= e($kesalahan["harga"]) ?></small>
            <?php endif; ?>
        </div>
        <div class="isian">
            <label for="stok">Stok</label>
            <input type="number" id="stok" name="stok" min="0" value="<?= e($input["stok"]) ?>">
            <?php if (isset($kesalahan["stok"])): ?>
                <small class="galat"><?= e($kesalahan["stok"]) ?></small>
            <?php endif; ?>
        </div>
    </div>

    <div class="isian">
        <label for="deskripsi">Deskripsi (opsional)</label>
        <textarea id="deskripsi" name="deskripsi" rows="4"><?= e($input["deskripsi"]) ?></textarea>
        <?php if (isset($kesalahan["deskripsi"])): ?>
            <small class="galat"><?= e($kesalahan["deskripsi"]) ?></small>
        <?php endif; ?>
    </div>

    <button type="submit" class="tombol"><?= e($labelTombol) ?></button>
    <a class="tombol tombol--sekunder" href="index.php">Batal</a>
</form>