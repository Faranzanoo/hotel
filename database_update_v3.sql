-- Jalankan SETELAH database_update_v2.sql (cukup sekali).
ALTER TABLE reservasi ADD COLUMN jumlah_tamu TINYINT NOT NULL DEFAULT 1 AFTER malam, ADD COLUMN permintaan VARCHAR(255) NULL AFTER jumlah_tamu, ADD COLUMN bayar_batas DATETIME NULL AFTER bayar;
CREATE TABLE pembayaran(id INT AUTO_INCREMENT PRIMARY KEY,reservasi_id INT NOT NULL,metode VARCHAR(20) NOT NULL,kode VARCHAR(30) NOT NULL UNIQUE,jumlah INT NOT NULL,status ENUM('menunggu','berhasil','kadaluarsa') NOT NULL DEFAULT 'menunggu',dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,dibayar DATETIME NULL,FOREIGN KEY(reservasi_id) REFERENCES reservasi(id) ON DELETE CASCADE) ENGINE=InnoDB;
-- riwayat pembayaran untuk reservasi yang sudah lunas
INSERT INTO pembayaran(reservasi_id,metode,kode,jumlah,status,dibayar) SELECT id,'QRIS',CONCAT('TRX',LPAD(id,8,'0')),total,'berhasil',created_at FROM reservasi WHERE bayar='lunas' AND status<>'batal';
