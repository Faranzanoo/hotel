SET NAMES utf8mb4;
CREATE TABLE users(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(100) NOT NULL,email VARCHAR(100) NOT NULL UNIQUE,password VARCHAR(255) NOT NULL,role ENUM('admin','resepsionis','tamu') NOT NULL DEFAULT 'tamu',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE tipe_kamar(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(50) NOT NULL,harga INT NOT NULL,kapasitas TINYINT NOT NULL DEFAULT 2,deskripsi VARCHAR(255)) ENGINE=InnoDB;
CREATE TABLE kamar(id INT AUTO_INCREMENT PRIMARY KEY,nomor VARCHAR(10) NOT NULL UNIQUE,tipe_id INT NOT NULL,status ENUM('aktif','perawatan') NOT NULL DEFAULT 'aktif',FOREIGN KEY(tipe_id) REFERENCES tipe_kamar(id)) ENGINE=InnoDB;
CREATE TABLE reservasi(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NULL,nama_tamu VARCHAR(100) NOT NULL,kamar_id INT NOT NULL,checkin DATE NOT NULL,checkout DATE NOT NULL,malam INT NOT NULL,total INT NOT NULL,status ENUM('dipesan','checkin','checkout','batal') NOT NULL DEFAULT 'dipesan',bayar ENUM('belum','lunas') NOT NULL DEFAULT 'belum',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,FOREIGN KEY(kamar_id) REFERENCES kamar(id),INDEX(kamar_id,checkin,checkout)) ENGINE=InnoDB;
-- password semua akun demo: password
INSERT INTO users(nama,email,password,role) VALUES
('Admin Demo','admin@demo.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
('Resepsionis Demo','resepsionis@demo.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','resepsionis'),
('Tamu Demo','tamu@demo.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','tamu');
INSERT INTO tipe_kamar(nama,harga,kapasitas,deskripsi) VALUES('Standard',350000,2,'Kamar nyaman dengan AC dan TV'),('Deluxe',550000,3,'Kamar luas dengan balkon'),('Suite',950000,4,'Suite dengan ruang tamu terpisah');
INSERT INTO kamar(nomor,tipe_id) VALUES('101',1),('102',1),('103',1),('201',2),('202',2),('301',3);
