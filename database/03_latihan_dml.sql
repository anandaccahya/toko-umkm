-- 3. Menyaring dengan WHERE
SELECT kode, nama, stok
FROM produk
WHERE stok <= 10;

-- Coba Ubah 1. Produk dengan harga di bawah Rp30.000
SELECT kode, nama, harga
FROM produk
WHERE harga < 30000
ORDER BY harga ASC;

-- Coba Ubah 2. Total nilai stok per kategori
SELECT k.nama AS kategori,
       SUM(p.harga * p.stok) AS total_nilai_stok
FROM kategori AS k
JOIN produk AS p ON p.id_kategori = k.id
GROUP BY k.id, k.nama;

-- Coba Ubah 3. Menampilkan pesanan atas nama Siti
SELECT ps.kode,
       ps.nama AS pemesan,
       pr.nama AS produk,
       ps.jumlah,
       ps.harga_satuan,
       ps.jumlah * ps.harga_satuan AS total
FROM pesanan AS ps
JOIN produk AS pr ON pr.id = ps.id_produk
WHERE ps.nama LIKE '%Siti%';

-- 4. Mencari sebagian nama dengan LIKE
SELECT kode, nama
FROM produk
WHERE nama LIKE '%kopi%';

-- 5. Menggabungkan tabel dengan JOIN: tampilkan nama kategori
SELECT p.kode, p.nama, k.nama AS kategori, p.harga
FROM produk AS p
JOIN kategori AS k ON k.id = p.id_kategori
ORDER BY k.nama, p.nama;

-- 6. Menghitung per kategori dengan GROUP BY
SELECT k.nama AS kategori, COUNT(p.id) AS jumlah_produk, SUM(p.stok) AS total_stok
FROM kategori AS k
LEFT JOIN produk AS p ON p.id_kategori = k.id
GROUP BY k.id, k.nama;

-- 7. Pesanan lengkap dengan nama produk dan total (dihitung, tidak disimpan)
SELECT ps.kode,
       ps.nama AS pemesan,
       pr.nama AS produk,
       ps.jumlah,
       ps.harga_satuan,
       ps.jumlah * ps.harga_satuan AS total
FROM pesanan AS ps
JOIN produk AS pr ON pr.id = ps.id_produk
ORDER BY ps.waktu DESC;

-- 8. UPDATE: restock Sambal Bawang. SELALU pakai WHERE!
UPDATE produk
SET stok = 20
WHERE kode = 'P02';

-- 9. INSERT lalu DELETE satu baris percobaan
INSERT INTO kategori (nama) VALUES ('Kerajinan');
DELETE FROM kategori WHERE nama = 'Kerajinan';

-- 10. Menguji Foreign Key
DELETE FROM kategori WHERE nama = 'Makanan';

-- 11. Mengembalikan stok Sambal Bawang
UPDATE produk
SET stok = 0
WHERE kode = 'P02';