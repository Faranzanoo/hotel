-- Jalankan SETELAH database_update_v8.sql (cukup sekali).
CREATE TABLE blokir_kamar(id INT AUTO_INCREMENT PRIMARY KEY,kamar_id INT NOT NULL,dari DATE NOT NULL,sampai DATE NOT NULL,alasan VARCHAR(150) NOT NULL,dibuat_oleh VARCHAR(100) NULL,dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(kamar_id) REFERENCES kamar(id) ON DELETE CASCADE,INDEX(kamar_id,dari,sampai)) ENGINE=InnoDB;
CREATE TABLE tarif_musim(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(80) NOT NULL,dari DATE NOT NULL,sampai DATE NOT NULL,persen SMALLINT NOT NULL,INDEX(dari,sampai)) ENGINE=InnoDB;
ALTER TABLE folio ADD COLUMN malam SMALLINT NULL;
UPDATE folio SET malam=qty WHERE jenis='perpanjangan';
INSERT INTO pengaturan(kunci,nilai) VALUES('weekend_persen','20');
INSERT INTO role_permission(role,permission) VALUES('admin','blokir'),('resepsionis','blokir'),('admin','tarif');
-- Tarif musiman awal. Rentang = malam yang terkena kenaikan. Sumber hari libur: SKB 3 Menteri 2027 (setneg.go.id). Persentase hanyalah asumsi demo, silakan ubah di menu Tarif Musiman.
INSERT INTO tarif_musim(nama,dari,sampai,persen) VALUES
('Libur Natal & Tahun Baru','2026-12-24','2027-01-02',40),
('Isra Mikraj 2027','2027-01-04','2027-01-04',15),
('Libur Imlek 2027','2027-02-04','2027-02-06',20),
('Libur Nyepi 2027','2027-03-06','2027-03-07',20),
('Libur Lebaran 2027','2027-03-08','2027-03-14',50),
('Libur Paskah 2027','2027-03-24','2027-03-27',25),
('Kenaikan Yesus Kristus 2027','2027-05-05','2027-05-06',15),
('Idul Adha & Waisak 2027','2027-05-14','2027-05-19',40),
('Hari Lahir Pancasila 2027','2027-05-31','2027-05-31',15),
('Libur sekolah (perkiraan)','2027-06-26','2027-07-11',25),
('HUT RI & Maulid 2027','2027-08-15','2027-08-16',20),
('Libur Natal 2027','2027-12-23','2027-12-26',40);
-- contoh blokir (data demo)
INSERT INTO blokir_kamar(kamar_id,dari,sampai,alasan,dibuat_oleh) SELECT id,DATE_ADD(CURDATE(),INTERVAL 7 DAY),DATE_ADD(CURDATE(),INTERVAL 10 DAY),'AC dalam perbaikan','Sistem (data demo)' FROM kamar WHERE nomor='STD-026';
