# Panduan Menjalankan Sistem Absensi di XAMPP

## Isi folder
```
absensi-smk/
├── index.html          ← halaman utama (tampilan)
├── config.php          ← pengaturan koneksi database
├── database.sql        ← struktur database (untuk di-import)
├── api/
│   ├── get_records.php   ← ambil semua data
│   ├── save_record.php   ← simpan data baru
│   └── delete_record.php ← hapus data
└── PANDUAN_XAMPP.md
```

## Langkah 1 — Salin folder ke htdocs
1. Buka folder instalasi XAMPP, biasanya `C:\xampp\htdocs\` (Windows) atau `/Applications/XAMPP/htdocs/` (Mac).
2. Salin (copy-paste) seluruh folder **absensi-smk** ke dalam `htdocs`, sehingga menjadi:
   `C:\xampp\htdocs\absensi-smk\`

## Langkah 2 — Nyalakan Apache & MySQL
1. Buka **XAMPP Control Panel**.
2. Klik **Start** pada baris **Apache**.
3. Klik **Start** pada baris **MySQL**.
4. Pastikan keduanya berwarna hijau / status "Running".

## Langkah 3 — Buat database lewat phpMyAdmin
1. Buka browser, akses: `http://localhost/phpmyadmin`
2. Klik tab **Import** di bagian atas.
3. Klik **Choose File**, pilih file `database.sql` dari folder proyek.
4. Klik tombol **Go / Kirim** di bagian bawah halaman.
5. Setelah berhasil, akan muncul database baru bernama **db_absensi_smk** berisi **48 tabel** di panel kiri (lihat penjelasan di bawah).

> Alternatif tanpa import: buka phpMyAdmin → klik **New** di panel kiri → beri nama database `db_absensi_smk` → buat, lalu buka tab **SQL** dan tempel isi `database.sql`, lalu klik **Go**.

## Struktur database (dipisah per kategori & per bulan)
Database ini sekarang dipisah menjadi **48 tabel terpisah**: 4 kategori data × 12 bulan tahun ajaran (Juli 2026 – Juni 2027). Formatnya `{kategori}_{tahun}_{bulan}`, misalnya `siswa_2026_07` untuk data siswa bulan Juli 2026.

| Kategori | Prefix tabel | Contoh nama tabel |
|---|---|---|
| Absensi Siswa | `siswa_` | `siswa_2026_07` s.d. `siswa_2027_06` |
| Absensi Guru | `guru_` | `guru_2026_07` s.d. `guru_2027_06` |
| Boking Lab | `lab_` | `lab_2026_07` s.d. `lab_2027_06` |
| Uang Kas | `kas_` | `kas_2026_07` s.d. `kas_2027_06` |

Bulan yang tersedia: **Juli, Agustus, September, Oktober, November, Desember 2026** dan **Januari, Februari, Maret, April, Mei, Juni 2027**.

Saat data disimpan, sistem otomatis memilih tabel sesuai kategori formulir dan bulan pada tanggal yang diisi (mis. mengisi Kehadiran Siswa tanggal 15 Agustus 2026 akan tersimpan ke tabel `siswa_2026_08`). Jika tanggal yang diisi di luar rentang Juli 2026 – Juni 2027, data akan ditolak dengan pesan error.

Halaman web (`index.html`) tetap menampilkan semua data seolah dari satu sumber — penggabungan 48 tabel ini otomatis dilakukan oleh `api/get_records.php`, jadi tidak ada perubahan cara pakai di sisi tampilan.

### Menambah tahun ajaran baru
Untuk menambah bulan/tahun ajaran berikutnya (misalnya Juli 2027 dan seterusnya):
1. Tambahkan baris `CREATE TABLE` baru di `database.sql` mengikuti pola tabel yang sudah ada, lalu import ulang (atau jalankan lewat tab SQL di phpMyAdmin).
2. Buka `config.php`, tambahkan key bulan baru (format `'YYYY_MM'`) ke dalam array `$VALID_MONTHS`.

## Langkah 4 — Cek pengaturan koneksi (config.php)
Buka file `config.php`. Untuk instalasi XAMPP default, pengaturan ini **biasanya sudah benar dan tidak perlu diubah**:
```php
$db_host = 'localhost';
$db_name = 'db_absensi_smk';
$db_user = 'root';
$db_pass = '';
```
Ubah `$db_user` / `$db_pass` hanya jika Anda pernah mengatur username/password MySQL sendiri (bukan default XAMPP).

## Langkah 5 — Buka website
Di browser, akses:
```
http://localhost/absensi-smk/index.html
```
Website akan otomatis mengambil data dari database lewat file-file di folder `api/`. Semua data yang diinput (kehadiran siswa, guru, booking lab, uang kas) langsung tersimpan ke MySQL dan akan tetap ada meski browser ditutup atau komputer dimatikan.

## Cara kerja koneksi (ringkas)
- `index.html` = tampilan yang dibuka lewat browser. Ia memanggil file PHP di folder `api/` menggunakan JavaScript `fetch()`.
- `api/get_records.php` = dipanggil setiap kali halaman dibuka / data diperbarui, mengambil baris dari **48 tabel** lalu menggabungkannya jadi satu daftar JSON.
- `api/save_record.php` = dipanggil saat form disubmit (Simpan Kehadiran, Booking Lab, dll). Sistem otomatis menentukan tabel tujuan dari kategori data + bulan pada tanggal yang diisi, lalu menyisipkan satu baris baru ke tabel tersebut.
- `api/delete_record.php` = dipanggil saat tombol tempat sampah (🗑) ditekan, menghapus satu baris dari tabel yang sesuai (tabel ditentukan otomatis dari ID gabungan `namatabel:id`).
- `config.php` = file yang dipanggil oleh ketiga file di atas untuk membuka koneksi ke MySQL (`mysqli`), dan berisi daftar 48 nama tabel yang sah (`$VALID_MONTHS`, `$VALID_CATEGORIES`).

## Troubleshooting
| Masalah | Penyebab umum | Solusi |
|---|---|---|
| Halaman blank / "Koneksi database gagal" | MySQL belum menyala, atau database belum dibuat | Nyalakan MySQL di XAMPP Control Panel, pastikan `db_absensi_smk` sudah ada |
| Data tidak muncul / error di console browser | Mengakses lewat `file://` bukan `http://localhost/...` | Selalu buka lewat `http://localhost/absensi-smk/index.html`, bukan klik dua kali file HTML |
| "Access denied for user 'root'@'localhost'" | Password MySQL Anda bukan kosong | Sesuaikan `$db_pass` di `config.php` dengan password MySQL Anda |
| Port 80/3306 bentrok saat Start Apache/MySQL | Ada aplikasi lain memakai port yang sama (mis. Skype, aplikasi MySQL lain) | Matikan aplikasi tersebut, atau ganti port Apache/MySQL lewat menu Config di XAMPP |

## Mengganti PIN akses data
PIN untuk membuka tombol "🔒 Data" (di tab Siswa & Guru) diatur langsung di `index.html`, cari baris:
```js
const DATA_PIN = '131990';
```
Ganti angka `'131990'` dengan PIN pilihan Anda, lalu simpan file.

## Menambah/mengubah daftar nama siswa
Daftar nama siswa muncul di tiga tempat pada `index.html` (form Kehadiran Siswa, form Ketidakhadiran Siswa, form Kas) sebagai baris-baris `<option>Nama...</option>`. Tambah, hapus, atau ubah nama langsung di ketiga tempat tersebut agar tetap konsisten.
