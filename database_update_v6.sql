-- Jalankan SETELAH database_update_v5.sql (cukup sekali).
CREATE TABLE roles(nama VARCHAR(20) PRIMARY KEY,keterangan VARCHAR(100) NOT NULL DEFAULT '',bawaan TINYINT NOT NULL DEFAULT 0) ENGINE=InnoDB;
CREATE TABLE role_permission(role VARCHAR(20) NOT NULL,permission VARCHAR(40) NOT NULL,PRIMARY KEY(role,permission),FOREIGN KEY(role) REFERENCES roles(nama) ON DELETE CASCADE ON UPDATE CASCADE) ENGINE=InnoDB;
INSERT INTO roles(nama,keterangan,bawaan) VALUES('admin','Administrator sistem',1),('resepsionis','Petugas front desk',1),('tamu','Tamu hotel (pemesan online)',1);
INSERT INTO role_permission(role,permission) VALUES
('admin','dashboard'),('admin','laporan'),('admin','audit'),('admin','rbac'),('admin','user'),('admin','pengaturan'),('admin','tipe'),('admin','kamar'),('admin','reservasi.kelola'),('admin','reservasi.hapus'),
('resepsionis','reservasi.kelola'),('tamu','reservasi.sendiri');
ALTER TABLE users MODIFY role VARCHAR(20) NOT NULL DEFAULT 'tamu';
ALTER TABLE users ADD CONSTRAINT fk_users_role FOREIGN KEY(role) REFERENCES roles(nama) ON UPDATE CASCADE;
CREATE TABLE audit_log(id BIGINT AUTO_INCREMENT PRIMARY KEY,waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,user_id INT NULL,user_nama VARCHAR(100),halaman VARCHAR(60),aksi VARCHAR(30),detail TEXT,kode SMALLINT,ip VARCHAR(45),INDEX(waktu),INDEX(user_id)) ENGINE=InnoDB;
