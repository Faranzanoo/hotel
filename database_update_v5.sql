-- Jalankan SETELAH database_update_v4.sql (cukup sekali).
CREATE TABLE pengaturan(kunci VARCHAR(40) PRIMARY KEY,nilai VARCHAR(255) NOT NULL) ENGINE=InnoDB;
INSERT INTO pengaturan(kunci,nilai) VALUES('nama_hotel','Hotel Nusantara'),('alamat','Jl. Contoh No. 1, Jakarta'),('telepon','021-1234567'),('email','info@hotelnusantara.test'),('jam_checkin','14:00'),('jam_checkout','12:00'),('batas_bayar_menit','30');
