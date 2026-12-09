-- Jalankan SETELAH database_update_v9.sql (cukup sekali).
CREATE TABLE foto(id INT AUTO_INCREMENT PRIMARY KEY,kategori ENUM('kamar','fasilitas','landscape','suasana') NOT NULL,tipe_id INT NULL,file VARCHAR(80) NOT NULL,keterangan VARCHAR(120) NULL,urutan INT NOT NULL DEFAULT 0,dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(tipe_id) REFERENCES tipe_kamar(id) ON DELETE CASCADE,INDEX(kategori,tipe_id,urutan)) ENGINE=InnoDB;
INSERT INTO foto(kategori,tipe_id,file,keterangan,urutan) VALUES
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Standard'),'standard-1.jpg','Kamar tidur',1),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Standard'),'standard-2.jpg','Area kerja dan TV',2),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Standard'),'standard-3.jpg','Kamar mandi dengan shower',3),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Standard'),'standard-4.jpg','Lemari dan brankas',4),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Standard'),'standard-5.jpg','Teko listrik dan minuman',5),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Deluxe'),'deluxe-1.jpg','Tempat tidur king',1),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Deluxe'),'deluxe-2.jpg','Area duduk dan jendela besar',2),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Deluxe'),'deluxe-3.jpg','Balkon menghadap kolam renang',3),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Deluxe'),'deluxe-4.jpg','Kamar mandi dengan shower',4),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Deluxe'),'deluxe-5.jpg','Lemari dan minibar',5),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Suite'),'suite-1.jpg','Kamar tidur utama',1),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Suite'),'suite-2.jpg','Ruang tamu terpisah',2),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Suite'),'suite-3.jpg','Balkon dan area santai',3),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Suite'),'suite-4.jpg','Pantry dan meja makan',4),
('kamar',(SELECT id FROM tipe_kamar WHERE nama='Suite'),'suite-5.jpg','Kamar mandi dengan bathtub',5),
('landscape',NULL,'landscape-hero.jpg','Gedung hotel dan kolam renang',1),
('landscape',NULL,'landscape-kolam.jpg','Kolam renang dan sayap kamar',2),
('landscape',NULL,'landscape-entrance.jpg','Pintu masuk hotel',3),
('fasilitas',NULL,'fasilitas-restoran.jpg','Restoran',1),
('fasilitas',NULL,'fasilitas-lobi.jpg','Lobi',2),
('fasilitas',NULL,'fasilitas-sarapan-kolam.jpg','Sarapan terapung di kolam renang',3),
('fasilitas',NULL,'fasilitas-gym.jpg','Pusat kebugaran',4),
('fasilitas',NULL,'fasilitas-spa.jpg','Spa',5),
('fasilitas',NULL,'fasilitas-meeting.jpg','Ruang pertemuan',6),
('suasana',NULL,'suasana-koridor.jpg','Koridor kamar',1),
('suasana',NULL,'suasana-lift.jpg','Area lift',2),
('suasana',NULL,'suasana-nomor.jpg','Penanda nomor kamar',3),
('suasana',NULL,'suasana-kartu.jpg','Kartu kunci kamar',4);
INSERT INTO role_permission(role,permission) VALUES('admin','galeri');
UPDATE pengaturan SET nilai='Faran''z Hotel' WHERE kunci='nama_hotel';
INSERT INTO pengaturan(kunci,nilai) VALUES('weekend_hari','5,6,7') ON DUPLICATE KEY UPDATE nilai=VALUES(nilai);
UPDATE tipe_kamar SET fasilitas='WiFi gratis, AC, Smart TV 55 inci, Ruang tamu terpisah, Balkon dan area santai, Bathtub, Pantry dengan kulkas dan microwave, Mesin kopi, Brankas, Sarapan untuk 4 orang, Akses lounge' WHERE nama='Suite';
