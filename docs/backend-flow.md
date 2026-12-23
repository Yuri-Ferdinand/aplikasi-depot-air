# Alur Backend Pemesanan Depot

Dokumen ini menjadi acuan satu file untuk anggota tim yang mengerjakan backend.

## 1. Tujuan

Backend harus mendukung dua cara menentukan depot:

1. Pelanggan memasukkan depot langganan melalui nama dan nomor WhatsApp.
2. Pelanggan mengizinkan lokasi dan mencari depot dalam radius maksimal 3 km.

Setelah depot dipilih, backend menyiapkan data pesanan dan teks WhatsApp.
Pelanggan tetap menekan tombol **Kirim** pada WhatsApp.

## 2. Struktur data minimum

### Tabel `pelanggan`

```text
id
nama
nomor_whatsapp
created_at
updated_at
```

### Tabel `depot`

```text
id
nama
alamat
nomor_whatsapp
latitude
longitude
status_operasional
is_verified
created_at
updated_at
```

Status operasional yang disarankan:

```text
buka
tutup
tidak_aktif
```

### Tabel `depot_langganan`

```text
id
pelanggan_id
nama_depot
nomor_whatsapp
depot_id nullable
created_at
```

Jika depot sudah terdaftar, `depot_id` diisi.
Jika depot belum terdaftar, nama dan WhatsApp tetap disimpan sebagai teks.

### Tabel `produk_depot`

```text
id
depot_id
nama_produk
jenis_produk
harga
is_available
```

### Tabel `pesanan`

```text
id
pelanggan_id
depot_id nullable
nama_depot
nomor_whatsapp_depot
nama_penerima
nomor_whatsapp_pelanggan
alamat_pengiriman
catatan
metode_pembayaran
total
pesan_whatsapp
status
created_at
```

Status pesanan yang disarankan:

```text
disiapkan
menunggu_konfirmasi_depot
dikonfirmasi
dibatalkan
```

Status `disiapkan` berarti pesan sudah dibuat, tetapi belum diketahui apakah pelanggan menekan Kirim di WhatsApp.

## 3. Endpoint backend

### A. Simpan depot langganan

```text
POST /api/depot-langganan
```

Request:

```json
{
  "nama_depot": "Depot Air Segar",
  "nomor_whatsapp": "081234567890"
}
```

Backend:

1. Validasi nama depot.
2. Normalisasi nomor WhatsApp menjadi format internasional.
3. Jika nomor diawali `0`, ubah menjadi `62`.
4. Jika nomor diawali `8`, tambahkan `62`.
5. Cari depot terdaftar berdasarkan nama dan nomor WhatsApp.
6. Jika ditemukan, isi `depot_id`.
7. Simpan ke `depot_langganan`.

Response:

```json
{
  "success": true,
  "depot": {
    "id": 12,
    "nama": "Depot Air Segar",
    "nomor_whatsapp": "6281234567890",
    "status_operasional": "buka",
    "terdaftar": true
  }
}
```

### B. Ambil depot langganan

```text
GET /api/depot-langganan
```

Backend mengembalikan depot langganan milik pelanggan yang sedang login.

### C. Cari depot terdekat

```text
POST /api/depot-terdekat
```

Request:

```json
{
  "latitude": -1.0456,
  "longitude": 104.0305,
  "radius_km": 3
}
```

Backend:

1. Validasi koordinat.
2. Batasi radius maksimum menjadi 3 km.
3. Cari depot dari database dengan jarak <= radius.
4. Panggil Overpass API untuk mencari depot dari OpenStreetMap.
5. Gabungkan hasil database dan OSM.
6. Hapus duplikat.
7. Urutkan berdasarkan jarak terdekat.
8. Jangan mengirim koordinat pelanggan kepada depot.

Response:

```json
{
  "success": true,
  "results": [
    {
      "source": "database",
      "depot_id": 12,
      "nama": "Depot Air Segar",
      "alamat": "Jl. Pelita Batam Centre",
      "nomor_whatsapp": "6281234567890",
      "latitude": -1.0449,
      "longitude": 104.0311,
      "jarak_km": 0.8,
      "status_operasional": "buka",
      "terdaftar": true
    },
    {
      "source": "openstreetmap",
      "osm_id": "node/123456",
      "nama": "Depot Tirta Murni",
      "alamat": null,
      "nomor_whatsapp": null,
      "latitude": -1.0470,
      "longitude": 104.0290,
      "jarak_km": 1.6,
      "status_operasional": "tidak_diketahui",
      "terdaftar": false
    }
  ]
}
```

### D. Konfirmasi depot

```text
POST /api/depot/konfirmasi
```

Request:

```json
{
  "depot_id": 12,
  "source": "database"
}
```

Atau untuk depot OSM:

```json
{
  "source": "openstreetmap",
  "osm_id": "node/123456",
  "nama": "Depot Tirta Murni",
  "nomor_whatsapp": "081234567890"
}
```

Backend:

1. Validasi depot.
2. Jika sumber database, ambil data dari tabel `depot`.
3. Jika sumber OSM, pastikan nama dan WhatsApp dikonfirmasi pengguna.
4. Jangan menandai depot OSM sebagai terverifikasi.
5. Kembalikan data depot yang akan dipakai pada formulir.

### E. Ambil produk depot

```text
GET /api/depot/{depot_id}/produk
```

Response berisi produk, jenis, harga, dan ketersediaan.

Jika depot berasal dari OSM dan belum terdaftar, backend tidak boleh mengambil produk dari database.
Pada kasus tersebut, pengguna hanya dapat mengirim pesan dengan produk yang ditulis manual.

### F. Siapkan pesanan WhatsApp

```text
POST /api/pesanan/siapkan
```

Request:

```json
{
  "depot_id": 12,
  "nama_depot": "Depot Air Segar",
  "nomor_whatsapp_depot": "6281234567890",
  "nama_penerima": "Raihan Nawawi",
  "nomor_whatsapp_pelanggan": "081234567890",
  "alamat_pengiriman": "Perumahan Citra Indah Blok B No. 12",
  "catatan": "Rumah cat biru",
  "items": [
    {
      "produk": "Aqua (19L)",
      "jumlah": 2,
      "harga": 18000
    },
    {
      "produk": "Gas Melon 3 kg",
      "jumlah": 1,
      "harga": 22000
    }
  ],
  "metode_pembayaran": "COD"
}
```

Backend:

1. Validasi seluruh field.
2. Normalisasi nomor WhatsApp pelanggan dan depot.
3. Jika depot terdaftar, cek produk dan harga dari database.
4. Hitung ulang total di server.
5. Buat teks pesan WhatsApp.
6. Simpan pesanan dengan status `disiapkan`.
7. Buat URL `wa.me`.

Response:

```json
{
  "success": true,
  "pesanan_id": 99,
  "status": "disiapkan",
  "total": 58000,
  "pesan_whatsapp": "Halo Depot Air Segar,...",
  "wa_url": "https://wa.me/6281234567890?text=..."
}
```

Frontend kemudian membuka `wa_url`.

## 4. Alur pencarian depot

```text
Pelanggan menekan Cari Depot Terdekat
        ↓
Browser meminta izin lokasi
        ↓
Browser mengirim latitude dan longitude
        ↓
Backend memvalidasi koordinat
        ↓
Backend mencari depot database
        ↓
Backend memanggil Overpass API
        ↓
Backend menggabungkan hasil
        ↓
Backend menghapus duplikat
        ↓
Backend mengurutkan berdasarkan jarak
        ↓
Frontend menampilkan seluruh hasil
```

## 5. Penggabungan hasil database dan OSM

Dua hasil dianggap depot yang sama jika memenuhi salah satu kondisi:

- Jarak koordinat kurang dari 50–100 meter.
- Nama depot memiliki kemiripan.
- Alamat atau nama jalan cocok.

Jika dianggap sama:

- Simpan hasil database sebagai data utama.
- Tambahkan sumber `database + openstreetmap`.
- Gunakan nomor WhatsApp dari database jika tersedia.

Jika tidak yakin:

- Tampilkan sebagai dua hasil berbeda.
- Jangan menggabungkan secara otomatis.

## 6. Aturan untuk depot OSM

Depot yang ditemukan dari OSM:

- Tidak boleh dianggap terverifikasi.
- Tidak boleh langsung menerima pesanan.
- Harus memiliki nomor WhatsApp sebelum dapat digunakan.
- Nomor WhatsApp harus dikonfirmasi pelanggan.
- Status operasional harus ditampilkan sebagai `tidak_diketahui`.
- Tidak boleh mengambil produk atau harga dari database.

Jika OSM tidak memiliki nomor WhatsApp, frontend menampilkan:

```text
Nomor WhatsApp depot belum tersedia.
Masukkan nomor WhatsApp depot untuk melanjutkan.
```

## 7. Aturan untuk depot langganan

Depot langganan dapat:

- Sudah terdaftar di aplikasi.
- Belum terdaftar tetapi memiliki nama dan WhatsApp.

Jika depot sudah terdaftar:

- Gunakan `depot_id`.
- Ambil produk dan harga dari database.
- Tampilkan status operasional.

Jika belum terdaftar:

- Simpan nama dan WhatsApp sebagai teks.
- Jangan mengambil produk dari database.
- Gunakan daftar produk manual atau pesanan teks bebas.

## 8. Alur pembuatan pesan

```text
Frontend mengirim data pesanan
        ↓
Backend memvalidasi data
        ↓
Backend menghitung ulang total
        ↓
Backend membuat teks pesan
        ↓
Backend menyimpan status disiapkan
        ↓
Backend mengembalikan wa_url
        ↓
Frontend membuka WhatsApp
        ↓
Pelanggan menekan Kirim
```

Contoh teks:

```text
Halo Depot Air Segar,

Saya ingin memesan melalui Hydro Flow.

Nama pelanggan: Raihan Nawawi
WhatsApp pelanggan: 6281234567890

Alamat pengiriman:
Perumahan Citra Indah Blok B No. 12

Pesanan:
- 2 x Aqua (19L) — Rp36.000
- 1 x Gas Melon 3 kg — Rp22.000

Total: Rp58.000
Metode pembayaran: COD
Catatan: Rumah cat biru

Mohon konfirmasi ketersediaan dan estimasi pengiriman.
Terima kasih.
```

## 9. Keamanan dan validasi

- Gunakan prepared statement atau ORM.
- Jangan mempercayai harga dari frontend.
- Hitung total kembali di server.
- Validasi nomor WhatsApp.
- Batasi radius maksimal 3 km.
- Batasi jumlah hasil pencarian.
- Tambahkan timeout untuk Overpass API.
- Catat kegagalan API OSM.
- Jangan menyimpan lokasi pengguna secara permanen.
- Jangan mengirim koordinat pelanggan kepada depot.
- Gunakan CSRF protection untuk endpoint berbasis session.
- Gunakan authentication untuk data pelanggan dan depot langganan.

## 10. Urutan pengerjaan backend

1. Buat tabel `depot`, `produk_depot`, `depot_langganan`, dan `pesanan`.
2. Buat endpoint normalisasi dan penyimpanan depot langganan.
3. Buat endpoint pencarian depot database.
4. Tambahkan panggilan Overpass API.
5. Gabungkan dan deduplikasi hasil.
6. Buat endpoint konfirmasi depot.
7. Buat endpoint produk depot.
8. Buat endpoint siapkan pesanan.
9. Hitung ulang total dan buat teks WhatsApp.
10. Simpan pesanan dengan status `disiapkan`.
11. Kembalikan `wa_url` ke frontend.
12. Uji alur dengan depot database, depot OSM, dan depot tanpa WhatsApp.

## 11. Status yang tidak boleh digunakan

Jangan menampilkan status:

```text
Pesanan terkirim
```

sebelum pelanggan benar-benar menekan tombol **Kirim** di WhatsApp.

Status yang tepat adalah:

```text
Pesanan disiapkan
Menunggu pelanggan mengirim melalui WhatsApp
```
