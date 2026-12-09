#!/usr/bin/env python3
"""ETL: hotel_bookings.csv -> database_dataset.sql (skema aplikasi Hotel Nusantara).

Sumber data: Antonio, N., de Almeida, A., & Nunes, L. (2019). Hotel booking demand datasets.
Data in Brief, 22, 41-49. https://doi.org/10.1016/j.dib.2018.11.126 (CC BY 4.0).
Data diubah: dipilih satu hotel, 12 bulan terakhir, disampel, nama tamu fiktif, tanggal digeser
(kelipatan 7 hari, hanya untuk demo aplikasi). Analisis di notebook harus memakai CSV asli.

Pemakaian: python etl_hotel_bookings.py --csv hotel_bookings.csv --out ../database_dataset.sql
"""
import argparse, heapq, math, random
import datetime as dt
import pandas as pd

ap = argparse.ArgumentParser()
ap.add_argument('--csv', default='hotel_bookings.csv')          # boleh juga .zip berisi satu CSV
ap.add_argument('--out', default='database_dataset.sql')
ap.add_argument('--hotel', default='Resort Hotel')              # atau 'City Hotel'
ap.add_argument('--sample', type=float, default=0.15)           # proporsi baris yang dimasukkan
ap.add_argument('--kurs', type=int, default=17000)              # kurs DEMO EUR->IDR, bukan kurs aktual
ap.add_argument('--headroom', type=float, default=1.3)          # kapasitas kamar = puncak x headroom
ap.add_argument('--today', default=None)
ap.add_argument('--no-shift', action='store_true')              # pakai tanggal asli (2015-2017)
a = ap.parse_args()
random.seed(42)
today = dt.date.fromisoformat(a.today) if a.today else dt.date.today()

M = {m: i + 1 for i, m in enumerate("January February March April May June July August September October November December".split())}
df = pd.read_csv(a.csv)
df = df[df.hotel == a.hotel].copy()
df['ci'] = pd.to_datetime(dict(year=df.arrival_date_year, month=df.arrival_date_month.map(M), day=df.arrival_date_day_of_month))
df['malam'] = df.stays_in_weekend_nights + df.stays_in_week_nights
n_hotel = len(df)
df = df[(df.malam >= 1) & (df.adr > 0) & (df.adr <= 1000)]          # buang 0 malam, adr <= 0, outlier
n_clean = len(df)
df = df[df.ci >= df.ci.max() - pd.Timedelta(days=364)]               # 12 bulan terakhir
n_win = len(df)
df = df.sample(frac=a.sample, random_state=42)

TYPE = {'A': 'Standard', 'B': 'Standard', 'C': 'Standard', 'D': 'Deluxe', 'E': 'Deluxe'}   # sisanya Suite
PFX = {'Standard': 'STD', 'Deluxe': 'DLX', 'Suite': 'STE'}
end = df.ci.max().date()
shift = 0 if a.no_shift else ((today + dt.timedelta(45) - end).days // 7) * 7
F = "Budi Siti Agus Dewi Rizki Putri Andi Rina Hendra Wulan Dimas Ayu Fajar Maya Eko Nadia Bayu Intan Rudi Lestari Yoga Sari Taufik Mega Arif Citra Galih Fitri Wahyu Anisa Joko Tri Bagus Lina Dedi Indah".split()
L = "Santoso Wijaya Pratama Lestari Hidayat Saputra Kusuma Nugroho Rahma Setiawan Purnama Firmansyah Utami Gunawan Maulana Permata Siregar Harahap Simanjuntak Wibowo Susanto Kurniawan Hartono".split()

recs = []
for r in df.itertuples():
    ci = r.ci.date() + dt.timedelta(days=shift); co = ci + dt.timedelta(days=int(r.malam))
    if r.reservation_status != 'Check-Out': st, by = 'batal', 'belum'    # Canceled & No-Show -> batal
    elif co <= today: st, by = 'checkout', 'lunas'
    elif ci <= today: st, by = 'checkin', 'lunas'
    else: st, by = 'dipesan', ('belum' if r.deposit_type == 'No Deposit' else 'lunas')
    cr = ci - dt.timedelta(days=int(r.lead_time))                         # tanggal pesan dari lead_time asli
    if cr > today: cr = today - dt.timedelta(days=random.randint(0, 14))
    cr = dt.datetime.combine(cr, dt.time(random.randint(7, 22), random.randint(0, 59)))
    recs.append(dict(nama=random.choice(F) + ' ' + random.choice(L), tipe=TYPE.get(r.reserved_room_type, 'Suite'),
                     ci=ci, co=co, n=int(r.malam), adr=float(r.adr), tot=int(round(r.adr * r.malam * a.kurs)),
                     st=st, by=by, cr=cr, u=None))

# alokasi kamar: jumlah kamar minimum (puncak okupansi) + headroom, tanpa tumpang tindih
rooms = {}
for t in PFX:
    act = sorted([x for x in recs if x['tipe'] == t and x['st'] != 'batal'], key=lambda x: x['ci'])
    heap, n = [], 0
    for x in act:
        if heap and heap[0][0] <= x['ci']: _, i = heapq.heappop(heap)
        else: i, n = n, n + 1
        x['i'] = i; heapq.heappush(heap, (x['co'], i))
    rooms[t] = max(1, math.ceil(n * a.headroom))
    for x in recs:
        if x['tipe'] == t and x['st'] == 'batal': x['i'] = random.randrange(rooms[t])
for x in recs: x['nomor'] = f"{PFX[x['tipe']]}-{x['i'] + 1:03d}"

# beberapa pesanan milik akun tamu demo
for s, k in [('checkout', 3), ('dipesan', 1), ('batal', 1)]:
    pool = [x for x in recs if x['st'] == s]
    for x in random.sample(pool, min(k, len(pool))): x['u'] = 1; x['nama'] = 'Tamu Demo'

# validasi: tidak ada tumpang tindih pada reservasi aktif
occ = {}
for x in sorted(recs, key=lambda x: x['ci']):
    if x['st'] != 'batal':
        assert occ.get(x['nomor'], dt.date.min) <= x['ci'], x['nomor']; occ[x['nomor']] = x['co']

recs.sort(key=lambda x: (x['ci'], x['nomor']))
harga = {t: int(round(sum(x['adr'] for x in recs if x['tipe'] == t) / max(1, sum(1 for x in recs if x['tipe'] == t)) * a.kurs / 10000) * 10000) for t in PFX}
tid = lambda t: f"(SELECT id FROM tipe_kamar WHERE nama='{t}')"
out = [f"-- Data dari dataset Hotel Booking Demand (Antonio, de Almeida & Nunes, 2019, CC BY 4.0), diolah oleh etl/etl_hotel_bookings.py",
       f"-- {a.hotel}, 12 bulan terakhir, sampel {a.sample:.0%}, tanggal digeser {shift} hari, kurs demo 1 EUR = Rp {a.kurs}. Nama tamu fiktif.",
       "-- Jalankan SETELAH database.sql. Menggantikan seluruh data kamar dan reservasi yang ada.",
       "DELETE FROM reservasi;", "DELETE FROM kamar;"]
out += [f"UPDATE tipe_kamar SET harga={h} WHERE nama='{t}';" for t, h in harga.items()]
krows = [f"('{PFX[t]}-{i + 1:03d}',{tid(t)},'aktif')" for t in PFX for i in range(rooms[t])]
out.append("INSERT INTO kamar(nomor,tipe_id,status) VALUES\n" + ",\n".join(krows) + ";")
def val(x):
    u = "(SELECT id FROM users WHERE email='tamu@demo.com')" if x['u'] else "NULL"
    return f"({u},'{x['nama']}',(SELECT id FROM kamar WHERE nomor='{x['nomor']}'),'{x['ci']}','{x['co']}',{x['n']},{x['tot']},'{x['st']}','{x['by']}','{x['cr']:%Y-%m-%d %H:%M:%S}')"
for i in range(0, len(recs), 200):
    out.append("INSERT INTO reservasi(user_id,nama_tamu,kamar_id,checkin,checkout,malam,total,status,bayar,created_at) VALUES\n" + ",\n".join(val(x) for x in recs[i:i + 200]) + ";")
open(a.out, 'w', encoding='utf8').write("\n".join(out) + "\n")

from collections import Counter
c = Counter(x['st'] for x in recs)
print(f"{a.hotel}: {n_hotel} baris -> bersih {n_clean} -> 12 bulan {n_win} -> sampel {len(recs)}")
print('status', dict(c), '| batal %.1f%%' % (c['batal'] / len(recs) * 100))
print('kamar', rooms, '| harga', harga, '| geser', shift, 'hari')
print('rentang checkin', recs[0]['ci'], 's/d', recs[-1]['ci'], '| today', today)
print('pendapatan lunas Rp', f"{sum(x['tot'] for x in recs if x['by'] == 'lunas' and x['st'] != 'batal'):,}")
