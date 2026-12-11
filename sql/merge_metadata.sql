-- Penggabungan Metadata Entry ke Add Collection
-- Jalankan SATU KALI di phpMyAdmin: pilih database db_glam_museummacan, tab SQL.
USE db_glam_museummacan;

-- 1. Pembuat (creator) dan tag
CREATE TABLE IF NOT EXISTS pembuat (
  id_pembuat   INT NOT NULL AUTO_INCREMENT,
  nama_pembuat VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_pembuat),
  UNIQUE KEY uq_nama_pembuat (nama_pembuat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS tag (
  id_tag   INT NOT NULL AUTO_INCREMENT,
  nama_tag VARCHAR(50) NOT NULL,
  PRIMARY KEY (id_tag),
  UNIQUE KEY uq_nama_tag (nama_tag)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO tag (nama_tag) VALUES ('People'), ('Culture'), ('Daily Life');

-- 2. Kolom baru pada tabel utama
ALTER TABLE koleksi_museum
  ADD COLUMN IF NOT EXISTS id_pembuat    INT NULL AFTER id_medium,
  ADD COLUMN IF NOT EXISTS tgl_pembuatan DATE NULL AFTER id_pembuat,
  ADD COLUMN IF NOT EXISTS file_foto     VARCHAR(255) NULL AFTER tgl_pembuatan,
  ADD COLUMN IF NOT EXISTS dicatat_oleh  INT NULL AFTER file_foto;

-- 3. Foreign key (hanya bisa dijalankan sekali)
ALTER TABLE koleksi_museum
  ADD CONSTRAINT fk_koleksi_pembuat FOREIGN KEY (id_pembuat)
      REFERENCES pembuat (id_pembuat) ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT fk_koleksi_pencatat FOREIGN KEY (dicatat_oleh)
      REFERENCES pengguna (id_pengguna) ON UPDATE CASCADE ON DELETE SET NULL;

-- 4. Relasi many-to-many koleksi dan tag
CREATE TABLE IF NOT EXISTS koleksi_tag (
  id_koleksi INT NOT NULL,
  id_tag     INT NOT NULL,
  PRIMARY KEY (id_koleksi, id_tag),
  CONSTRAINT fk_koleksitag_koleksi FOREIGN KEY (id_koleksi)
      REFERENCES koleksi_museum (id_koleksi) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_koleksitag_tag FOREIGN KEY (id_tag)
      REFERENCES tag (id_tag) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
