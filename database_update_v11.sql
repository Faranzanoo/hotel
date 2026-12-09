-- Jalankan SETELAH database_update_v10.sql (cukup sekali).
ALTER TABLE reservasi ADD COLUMN late_waived TINYINT NOT NULL DEFAULT 0;
ALTER TABLE folio MODIFY jenis ENUM('layanan','perpanjangan','pindah','late','denda') NOT NULL DEFAULT 'layanan', ADD COLUMN kategori VARCHAR(20) NULL, ADD COLUMN foto VARCHAR(80) NULL;
CREATE TABLE jenis_denda(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(80) NOT NULL,kategori ENUM('kerusakan','kekotoran','kehilangan','pelanggaran') NOT NULL,nominal INT NOT NULL,aktif TINYINT NOT NULL DEFAULT 1) ENGINE=InnoDB;
CREATE TABLE deposit(id INT AUTO_INCREMENT PRIMARY KEY,reservasi_id INT NOT NULL UNIQUE,jumlah INT NOT NULL,dipotong INT NOT NULL DEFAULT 0,status ENUM('ditahan','dikembalikan') NOT NULL DEFAULT 'ditahan',dikembalikan INT NOT NULL DEFAULT 0,diterima_at DATETIME NOT NULL,dikembalikan_at DATETIME NULL,oleh VARCHAR(100) NULL,FOREIGN KEY(reservasi_id) REFERENCES reservasi(id) ON DELETE CASCADE) ENGINE=InnoDB;
INSERT INTO pengaturan(kunci,nilai) VALUES('late_batas','18:00'),('late_persen_1','50'),('late_persen_2','100'),('deposit_nominal','500000'),('denda_susulan_hari','2');
INSERT INTO role_permission(role,permission) VALUES('admin','denda'),('resepsionis','denda'),('admin','denda.master');
INSERT INTO jenis_denda(nama,kategori,nominal) VALUES
('Handuk hilang','kehilangan',150000),('Remote TV hilang','kehilangan',250000),('Kartu kunci hilang','kehilangan',100000),('Perlengkapan mandi (amenities) hilang','kehilangan',75000),
('Noda pada sprei / selimut','kekotoran',350000),('Noda pada karpet / sofa','kekotoran',500000),('Muntah / kekotoran berat','kekotoran',600000),
('Gelas / peralatan pecah','kerusakan',100000),('Perabot rusak','kerusakan',750000),('Merokok di kamar','pelanggaran',1000000);
