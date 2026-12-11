-- Sinkronisasi halaman Photography Collection dengan database
-- Jalankan SATU KALI di phpMyAdmin: pilih database db_glam_museummacan, tab SQL.
-- (Jalankan SETELAH merge_metadata.sql.)
--
-- Setelah ini halaman Photography Collection (collection.php) dan halaman detail (detail.php)
-- membaca data dari tabel koleksi_museum, jadi Add / Update / Delete langsung terlihat di sana.
-- Skrip ini memastikan 27 foto lama di halaman tersebut ada di database:
--   * foto yang judulnya sudah ada di database  -> hanya diisi file fotonya
--   * foto yang belum ada di database           -> ditambahkan (nomor inventaris MMC-xxx-Lnn)
USE db_glam_museummacan;

ALTER TABLE koleksi_museum
  ADD COLUMN IF NOT EXISTS orang_terkait VARCHAR(255) NULL AFTER file_foto;

-- 1. Tambahkan foto lama yang belum ada di database
INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-PRT-L01', 'Jang Wonyoung', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Portrait%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'wony.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Jang Wonyoung');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-PRT-L02', 'Cho Miyeon', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Portrait%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'miyeon.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Cho Miyeon');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-PRT-L03', 'Pham Hanni', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Portrait%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'hanni.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Pham Hanni');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-PRT-L04', 'Kim Jiwon', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Portrait%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'liz.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Kim Jiwon');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-PRT-L05', 'Eom Seonghyeon', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Portrait%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'sean.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Eom Seonghyeon');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-PRT-L06', 'Hong Jisoo', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Portrait%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'josh.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Hong Jisoo');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-DOC-L01', 'Colors of Tradition', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Documentary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'documentary 1.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Colors of Tradition');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-DOC-L02', 'Life on the Street', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Documentary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'documentary 2.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Life on the Street');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-DOC-L03', 'Shared Ground', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Documentary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'documentary 3.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Shared Ground');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-DOC-L04', 'Everyday Moments', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Documentary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'documentary 4.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Everyday Moments');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-DOC-L05', 'Working in Rhythm', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Documentary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'documentary 5.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Working in Rhythm');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-DOC-L06', 'Still in Italy', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Documentary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), NULL, 'documentary 6.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Still in Italy');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-CON-L01', 'Fragments of Becoming', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Contemporary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Digital Print%' LIMIT 1), NULL, 'contemporary 1.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Fragments of Becoming');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-CON-L02', 'Between Realities', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Contemporary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Digital Print%' LIMIT 1), NULL, 'contemporary 2.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Between Realities');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-CON-L03', 'Where Light Falls', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Contemporary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Digital Print%' LIMIT 1), NULL, 'contemporary 3.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Where Light Falls');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-CON-L04', 'Stillness in Motion', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Contemporary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Digital Print%' LIMIT 1), NULL, 'contemporary 4.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Stillness in Motion');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-CON-L05', 'Beneath the Vertical', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Contemporary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Digital Print%' LIMIT 1), NULL, 'contemporary 5.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'Beneath the Vertical');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-CON-L06', 'After the Image', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Contemporary%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Digital Print%' LIMIT 1), NULL, 'contemporary 6.jpeg', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'After the Image');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-SPC-L01', '4trio', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Special%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), '2026-05-22', 'special1.jpeg', 'Rifa, Tyar, Ziyan, Olivia'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = '4trio');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-SPC-L02', 'duatiga', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Special%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), '2026-03-18', 'special2.jpeg', 'Jessica, Balqis, Aisyah, Gaitsa, Kupit, Firda, Ziyan'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'duatiga');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-SPC-L03', '🧍🏻‍♀️🧍🏻‍♀️🧍🏻‍♀️', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Special%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), '2026-09-07', 'special3.jpeg', 'Ziyan, Sonya, Gebril'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = '🧍🏻‍♀️🧍🏻‍♀️🧍🏻‍♀️');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-SPC-L04', '5+1', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Special%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), '2026-05-25', 'special4.jpeg', 'Naki, Najma, Yumna, Ziyan, Neisya, Kiya'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = '5+1');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-SPC-L05', '14.06', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Special%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), '2026-06-03', 'special5.jpeg', 'Hana & Ziyan'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = '14.06');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-SPC-L06', 'fourfold', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Special%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), '2026-07-12', 'special6.jpeg', 'Kiya, Ayya, Ziyan, Ayya''s boyfriend'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'fourfold');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-SPC-L07', 'do-fun', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Special%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), '2026-07-15', 'special7.jpeg', 'Meisi, Sheryl, Chika, Ziyan, Aurel'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'do-fun');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-SPC-L08', 'all here', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Special%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), '2026-09-24', 'special8.jpeg', 'Ziyan, Aryn, Reyka, Rey, Chihana, Yuma, Nanami, Urara'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'all here');

INSERT IGNORE INTO koleksi_museum
  (nomor_inventaris, judul_koleksi, tahun_perolehan, tanggal_masuk, id_kategori, id_medium, tgl_pembuatan, file_foto, orang_terkait)
SELECT 'MMC-SPC-L09', 'sisterhood', 2026, NOW(),
  (SELECT id_kategori FROM kategori WHERE nama_kategori LIKE '%Special%' LIMIT 1),
  (SELECT id_medium FROM medium WHERE nama_medium LIKE '%Photograph%' ORDER BY CHAR_LENGTH(nama_medium) LIMIT 1), '2026-03-24', 'special9.jpeg', 'Syifa, Sela, Ziyan'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM koleksi_museum WHERE judul_koleksi = 'sisterhood');

-- 2. Lengkapi foto / orang terkait untuk baris lama yang judulnya sama
UPDATE koleksi_museum SET file_foto = 'wony.jpeg' WHERE judul_koleksi = 'Jang Wonyoung' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'miyeon.jpeg' WHERE judul_koleksi = 'Cho Miyeon' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'hanni.jpeg' WHERE judul_koleksi = 'Pham Hanni' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'liz.jpeg' WHERE judul_koleksi = 'Kim Jiwon' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'sean.jpeg' WHERE judul_koleksi = 'Eom Seonghyeon' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'josh.jpeg' WHERE judul_koleksi = 'Hong Jisoo' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'documentary 1.jpeg' WHERE judul_koleksi = 'Colors of Tradition' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'documentary 2.jpeg' WHERE judul_koleksi = 'Life on the Street' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'documentary 3.jpeg' WHERE judul_koleksi = 'Shared Ground' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'documentary 4.jpeg' WHERE judul_koleksi = 'Everyday Moments' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'documentary 5.jpeg' WHERE judul_koleksi = 'Working in Rhythm' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'documentary 6.jpeg' WHERE judul_koleksi = 'Still in Italy' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'contemporary 1.jpeg' WHERE judul_koleksi = 'Fragments of Becoming' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'contemporary 2.jpeg' WHERE judul_koleksi = 'Between Realities' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'contemporary 3.jpeg' WHERE judul_koleksi = 'Where Light Falls' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'contemporary 4.jpeg' WHERE judul_koleksi = 'Stillness in Motion' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'contemporary 5.jpeg' WHERE judul_koleksi = 'Beneath the Vertical' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'contemporary 6.jpeg' WHERE judul_koleksi = 'After the Image' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'special1.jpeg', orang_terkait = COALESCE(orang_terkait, 'Rifa, Tyar, Ziyan, Olivia'), tgl_pembuatan = COALESCE(tgl_pembuatan, '2026-05-22') WHERE judul_koleksi = '4trio' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'special2.jpeg', orang_terkait = COALESCE(orang_terkait, 'Jessica, Balqis, Aisyah, Gaitsa, Kupit, Firda, Ziyan'), tgl_pembuatan = COALESCE(tgl_pembuatan, '2026-03-18') WHERE judul_koleksi = 'duatiga' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'special3.jpeg', orang_terkait = COALESCE(orang_terkait, 'Ziyan, Sonya, Gebril'), tgl_pembuatan = COALESCE(tgl_pembuatan, '2026-09-07') WHERE judul_koleksi = '🧍🏻‍♀️🧍🏻‍♀️🧍🏻‍♀️' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'special4.jpeg', orang_terkait = COALESCE(orang_terkait, 'Naki, Najma, Yumna, Ziyan, Neisya, Kiya'), tgl_pembuatan = COALESCE(tgl_pembuatan, '2026-05-25') WHERE judul_koleksi = '5+1' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'special5.jpeg', orang_terkait = COALESCE(orang_terkait, 'Hana & Ziyan'), tgl_pembuatan = COALESCE(tgl_pembuatan, '2026-06-03') WHERE judul_koleksi = '14.06' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'special6.jpeg', orang_terkait = COALESCE(orang_terkait, 'Kiya, Ayya, Ziyan, Ayya''s boyfriend'), tgl_pembuatan = COALESCE(tgl_pembuatan, '2026-07-12') WHERE judul_koleksi = 'fourfold' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'special7.jpeg', orang_terkait = COALESCE(orang_terkait, 'Meisi, Sheryl, Chika, Ziyan, Aurel'), tgl_pembuatan = COALESCE(tgl_pembuatan, '2026-07-15') WHERE judul_koleksi = 'do-fun' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'special8.jpeg', orang_terkait = COALESCE(orang_terkait, 'Ziyan, Aryn, Reyka, Rey, Chihana, Yuma, Nanami, Urara'), tgl_pembuatan = COALESCE(tgl_pembuatan, '2026-09-24') WHERE judul_koleksi = 'all here' AND file_foto IS NULL;
UPDATE koleksi_museum SET file_foto = 'special9.jpeg', orang_terkait = COALESCE(orang_terkait, 'Syifa, Sela, Ziyan'), tgl_pembuatan = COALESCE(tgl_pembuatan, '2026-03-24') WHERE judul_koleksi = 'sisterhood' AND file_foto IS NULL;

-- Cek hasilnya: harus 0 baris (semua koleksi punya foto)
SELECT id_koleksi, judul_koleksi FROM koleksi_museum WHERE file_foto IS NULL;
