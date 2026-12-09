-- Data demo SINTETIS (bukan dari dataset): pemakaian promo dan tagihan tambahan. Jalankan sekali saja.
UPDATE reservasi SET kode_promo='HEMAT10',diskon=ROUND(total*0.1),total=total-diskon WHERE user_id IS NULL AND kode_promo IS NULL AND MOD(id,9)=0;
UPDATE reservasi SET kode_promo='LIBURAN100',diskon=100000,total=total-100000 WHERE user_id IS NULL AND kode_promo IS NULL AND malam>=2 AND MOD(id,40)=0;
UPDATE pembayaran p JOIN reservasi r ON r.id=p.reservasi_id SET p.jumlah=r.total WHERE r.kode_promo IS NOT NULL AND r.user_id IS NULL;
UPDATE promo p SET terpakai=(SELECT COUNT(*) FROM reservasi r WHERE r.kode_promo=p.kode);
INSERT INTO folio(reservasi_id,jenis,item,qty,harga,lunas,dibuat,oleh) SELECT id,'layanan',IF(MOD(id,2)=0,'Laundry','Room service'),1+MOD(id,3),IF(MOD(id,2)=0,50000,85000),1,checkout,'Data demo' FROM reservasi WHERE status='checkout' AND user_id IS NULL AND MOD(id,11)=0;
INSERT INTO folio(reservasi_id,jenis,item,qty,harga,lunas,dibuat,oleh) SELECT id,'late','Late check-out',1,500000,1,checkout,'Data demo' FROM reservasi WHERE status='checkout' AND user_id IS NULL AND MOD(id,53)=0;
INSERT INTO folio(reservasi_id,jenis,item,qty,harga,kategori,lunas,dibuat,oleh) SELECT r.id,'denda',j.nama,1,j.nominal,j.kategori,1,r.checkout,'Data demo' FROM reservasi r JOIN jenis_denda j ON j.id=1+MOD(r.id DIV 31,4) WHERE r.status='checkout' AND r.user_id IS NULL AND MOD(r.id,31)=0;
INSERT INTO pembayaran(reservasi_id,metode,kode,jumlah,status,dibayar) SELECT reservasi_id,'TUNAI',CONCAT('DMO',id),qty*harga,'berhasil',dibuat FROM folio WHERE oleh='Data demo';
