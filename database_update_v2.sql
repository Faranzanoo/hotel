-- Jalankan SETELAH database.sql dan database_dataset.sql (cukup sekali).
ALTER TABLE tipe_kamar ADD COLUMN fasilitas VARCHAR(500) NULL AFTER deskripsi, ADD COLUMN luas SMALLINT NOT NULL DEFAULT 0 AFTER fasilitas, ADD COLUMN tempat_tidur VARCHAR(50) NULL AFTER luas;
ALTER TABLE kamar ADD COLUMN lantai TINYINT NOT NULL DEFAULT 1 AFTER tipe_id;
UPDATE tipe_kamar SET deskripsi='Kamar nyaman dan efisien untuk perjalanan singkat, dengan pemandangan taman hotel.',fasilitas='WiFi gratis, AC, TV layar datar, Kamar mandi dengan shower, Air panas, Pengering rambut, Teko listrik, Brankas',luas=24,tempat_tidur='1 Queen atau 2 Single' WHERE nama='Standard';
UPDATE tipe_kamar SET deskripsi='Kamar lebih luas dengan area duduk dan balkon pribadi yang menghadap kolam renang.',fasilitas='WiFi gratis, AC, Smart TV, Balkon pribadi, Bathtub, Minibar, Mesin kopi, Brankas, Sarapan untuk 2 orang',luas=36,tempat_tidur='1 King' WHERE nama='Deluxe';
UPDATE tipe_kamar SET deskripsi='Suite premium dengan ruang tamu terpisah, cocok untuk keluarga atau menginap lebih lama.',fasilitas='WiFi gratis, AC, Smart TV 55 inci, Ruang tamu terpisah, Bathtub, Minibar, Mesin kopi, Brankas, Sarapan untuk 4 orang, Akses lounge',luas=62,tempat_tidur='1 King + 1 Sofa bed' WHERE nama='Suite';
UPDATE kamar SET lantai=CASE LEFT(nomor,3) WHEN 'STD' THEN 1 WHEN 'DLX' THEN 4 WHEN 'STE' THEN 7 ELSE 1 END+(CAST(SUBSTRING(nomor,5) AS UNSIGNED)-1) DIV 10 WHERE nomor LIKE '%-%';
UPDATE kamar SET lantai=CAST(LEFT(nomor,1) AS UNSIGNED) WHERE nomor NOT LIKE '%-%';
