CREATE TABLE kategori (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(50) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_kategori_nama (nama)
) ENGINE = InnoDB;

CREATE TABLE produk (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode VARCHAR(10) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    id_kategori INT UNSIGNED NOT NULL,
    harga INT UNSIGNED NOT NULL,
    stok INT UNSIGNED NOT NULL DEFAULT 0,
    deskripsi TEXT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_produk_kode (kode),
    CONSTRAINT fk_produk_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE pesanan (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode VARCHAR(20) NOT NULL,
    waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nama VARCHAR(100) NOT NULL,
    whatsapp VARCHAR(20) NOT NULL,
    id_produk INT UNSIGNED NOT NULL,
    jumlah INT UNSIGNED NOT NULL,
    harga_satuan INT UNSIGNED NOT NULL,
    catatan TEXT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_pesanan_kode (kode),
    CONSTRAINT fk_pesanan_produk
        FOREIGN KEY (id_produk) REFERENCES produk (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE = InnoDB;