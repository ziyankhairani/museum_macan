-- Tugas 13 - tabel pengguna untuk login (pengelolaan sesi)
-- Jalankan SETELAH kueri_glam_250911720677.sql (Tugas 12).
USE db_glam_museummacan;

CREATE TABLE IF NOT EXISTS pengguna (
  id_pengguna   INT NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  nama_lengkap  VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_pengguna),
  UNIQUE KEY uq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Akun uji: username = admin | password = admin123 (disimpan sebagai hash bcrypt)
INSERT IGNORE INTO pengguna (username, password_hash, nama_lengkap)
VALUES ('admin', '$2y$10$Bi.dqhBHqCM5y6xDJxm3COHOe17ldVqT65so6CWAxNd.MeNL4Nz8q', 'Ziyan Khairani');

-- Nomor inventaris harus unik agar form tidak menyimpan data ganda.
ALTER TABLE koleksi_museum ADD UNIQUE KEY IF NOT EXISTS uq_nomor_inventaris (nomor_inventaris);
