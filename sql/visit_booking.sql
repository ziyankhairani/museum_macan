-- Visit Booking - tabel untuk sisi PENGUNJUNG (login, create, update, search, remove)
-- Jalankan di phpMyAdmin: pilih database db_glam_museummacan, tab SQL.
USE db_glam_museummacan;

-- 1. Akun pengunjung
CREATE TABLE IF NOT EXISTS pengunjung (
  id_pengunjung INT NOT NULL AUTO_INCREMENT,
  nama_lengkap  VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  dibuat_pada   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pengunjung),
  UNIQUE KEY uq_email_pengunjung (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Sesi kunjungan (tabel referensi)
CREATE TABLE IF NOT EXISTS sesi_kunjungan (
  id_sesi     INT NOT NULL AUTO_INCREMENT,
  nama_sesi   VARCHAR(30) NOT NULL,
  jam_mulai   TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  PRIMARY KEY (id_sesi),
  UNIQUE KEY uq_nama_sesi (nama_sesi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO sesi_kunjungan (nama_sesi, jam_mulai, jam_selesai) VALUES
  ('Morning',        '10:00:00', '13:00:00'),
  ('Afternoon',      '13:00:00', '16:00:00'),
  ('Late Afternoon', '16:00:00', '19:00:00');

-- 3. Pemesanan kunjungan
CREATE TABLE IF NOT EXISTS kunjungan (
  id_kunjungan      INT NOT NULL AUTO_INCREMENT,
  kode_booking      VARCHAR(12) NOT NULL,
  id_pengunjung     INT NOT NULL,
  id_sesi           INT NOT NULL,
  tanggal_kunjungan DATE NOT NULL,
  jumlah_orang      TINYINT UNSIGNED NOT NULL,
  catatan           VARCHAR(200) DEFAULT NULL,
  dibuat_pada       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_kunjungan),
  UNIQUE KEY uq_kode_booking (kode_booking),
  UNIQUE KEY uq_pengunjung_slot (id_pengunjung, tanggal_kunjungan, id_sesi),
  KEY idx_kunjungan_tanggal (tanggal_kunjungan),
  CONSTRAINT fk_kunjungan_pengunjung FOREIGN KEY (id_pengunjung)
      REFERENCES pengunjung (id_pengunjung) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_kunjungan_sesi FOREIGN KEY (id_sesi)
      REFERENCES sesi_kunjungan (id_sesi) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Akun uji pengunjung: email = visitor@example.com | password = visitor123 (hash bcrypt)
INSERT IGNORE INTO pengunjung (nama_lengkap, email, password_hash)
VALUES ('Demo Visitor', 'visitor@example.com', '$2y$12$JgmJ.WCwY5AqAHScZ3acqO1NQ457580gCgrHjGbAvnsxhY.N5g/om');
