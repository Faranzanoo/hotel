-- Jalankan SETELAH database_update_v3.sql (cukup sekali).
ALTER TABLE reservasi ADD COLUMN sumber ENUM('online','walkin') NOT NULL DEFAULT 'walkin' AFTER nama_tamu, ADD COLUMN no_identitas VARCHAR(30) NULL AFTER permintaan, ADD COLUMN checkin_at DATETIME NULL, ADD COLUMN checkout_at DATETIME NULL, ADD INDEX(checkin), ADD INDEX(checkout), ADD INDEX(status);
-- data historis: sebagian ditandai walk-in (pembagian demo 30%), sisanya online
UPDATE reservasi SET sumber='online' WHERE user_id IS NOT NULL OR MOD(id,10)>=3;
