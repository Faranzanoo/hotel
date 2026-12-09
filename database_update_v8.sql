-- Jalankan SETELAH database_update_v7.sql (cukup sekali).
ALTER TABLE kamar ADD COLUMN kebersihan ENUM('siap','kotor','dibersihkan') NOT NULL DEFAULT 'siap';
CREATE TABLE folio(id INT AUTO_INCREMENT PRIMARY KEY,reservasi_id INT NOT NULL,jenis ENUM('layanan','perpanjangan','pindah') NOT NULL DEFAULT 'layanan',item VARCHAR(100) NOT NULL,qty SMALLINT NOT NULL DEFAULT 1,harga INT NOT NULL,lunas TINYINT NOT NULL DEFAULT 0,dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,oleh VARCHAR(100) NULL,FOREIGN KEY(reservasi_id) REFERENCES reservasi(id) ON DELETE CASCADE) ENGINE=InnoDB;
INSERT INTO role_permission(role,permission) VALUES('admin','housekeeping'),('resepsionis','housekeeping');
-- contoh status kebersihan (data demo)
UPDATE kamar SET kebersihan='kotor' WHERE nomor IN('STD-029','STD-028','STD-027');
UPDATE kamar SET kebersihan='dibersihkan' WHERE nomor='DLX-023';
