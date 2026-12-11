-- Visit Booking tahap 2: harga tiket dan pembayaran (demo)
-- Jalankan SETELAH visit_booking.sql, di phpMyAdmin: pilih database db_glam_museummacan, tab SQL.
USE db_glam_museummacan;

ALTER TABLE kunjungan
  ADD COLUMN IF NOT EXISTS harga_per_orang INT UNSIGNED NOT NULL DEFAULT 0 AFTER jumlah_orang,
  ADD COLUMN IF NOT EXISTS total_harga     INT UNSIGNED NOT NULL DEFAULT 0 AFTER harga_per_orang,
  ADD COLUMN IF NOT EXISTS batas_bayar     DATE NULL AFTER total_harga,
  ADD COLUMN IF NOT EXISTS status_bayar    ENUM('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid' AFTER batas_bayar,
  ADD COLUMN IF NOT EXISTS metode_bayar    VARCHAR(30) NULL AFTER status_bayar,
  ADD COLUMN IF NOT EXISTS dibayar_pada    DATETIME NULL AFTER metode_bayar;

-- Pemesanan lama (jika ada) diberi harga dan tenggat bayar 10 hari sebelum kunjungan
UPDATE kunjungan
SET harga_per_orang = 100000,
    total_harga     = jumlah_orang * 100000,
    batas_bayar     = DATE_SUB(tanggal_kunjungan, INTERVAL 10 DAY)
WHERE batas_bayar IS NULL;
