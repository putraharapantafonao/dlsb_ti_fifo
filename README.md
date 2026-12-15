# DLSB FIFO — Digitalisasi Layanan Sirkulasi Barang

Aplikasi web manajemen inventaris dan sirkulasi peminjaman/pengembalian barang berbasis **PHP** dan **MySQL** dengan antarmuka modern dan responsif.

---

## Fitur Utama

- **Autentikasi Multi-Peran**: Login terpisah untuk **Administrator** dan **Mahasiswa** (mendukung session lokal maupun *signed cookie* untuk deployment serverless).
- **Dashboard Administrator**: Ringkasan statistik real-time (total mahasiswa, jenis barang, barang sedang dipinjam, total transaksi), daftar 10 transaksi terbaru dengan pencarian cepat, serta fitur **Export Laporan ke Excel (`.xls`)** per rentang tanggal atau bulanan.
- **Manajemen Data Mahasiswa**: Tambah akun mahasiswa, ubah password langsung pada tabel, reset password ke NIM default, dan hapus data.
- **Manajemen Data Barang**: Kelola kode barang, nama, kategori, lokasi penyimpanan, satuan, dan stok dengan indikator ketersediaan.
- **Peminjaman & Pengembalian**: Validasi otomatis sisa stok yang tersedia terhadap unit yang sedang dipinjam, pencatatan waktu pinjam/kembali, serta konfirmasi pengembalian.
- **Detail Transaksi & Cetak Bukti**: Halaman ringkasan transaksi lengkap dengan durasi peminjaman dan dukungan cetak (`Print`).

---

## Teknologi

- **Backend**: PHP 8+ (`mysqli`)
- **Database**: MySQL / MariaDB
- **Frontend**: HTML5, CSS3 (Custom Design System), Vanilla JavaScript
- **Deployment**: XAMPP (Lokal) / Vercel (`vercel-php@0.7.2`) + Cloud MySQL (Aiven)

---

## Cara Menjalankan di Lokal (XAMPP)

1. Salin folder project ke `C:\xampp\htdocs\dlsb_ti_fifo`.
2. Nyalakan **Apache** dan **MySQL** melalui **XAMPP Control Panel**.
3. Buka `http://localhost/phpmyadmin`, buat database baru bernama **`dlsb_ti_fifo`**.
4. Buka di browser:
   - Jalankan `http://localhost/dlsb_ti_fifo/setup_db.php` sekali untuk membuat tabel otomatis.
   - Setelah berhasil, buka `http://localhost/dlsb_ti_fifo/login.php`.

---

## Cara Deploy ke Vercel

1. Siapkan database MySQL Cloud (misalnya **Aiven**, **TiDB Cloud**, atau **Railway**) dan buat database `dlsb_ti_fifo`.
2. Push repository ke GitHub, lalu import project di [vercel.com](https://vercel.com).
3. Tambahkan **Environment Variables** pada pengaturan project Vercel:
   - `DB_HOST` = Host MySQL Cloud
   - `DB_PORT` = Port MySQL Cloud (contoh: `3306` atau `14316`)
   - `DB_USER` = Username MySQL
   - `DB_PASS` = Password MySQL
   - `DB_NAME` = `dlsb_ti_fifo`
4. Setelah deploy selesai, akses `https://<domain-anda>.vercel.app/setup_db.php` sekali untuk membuat tabel, lalu hapus `setup_db.php` demi keamanan.

---

## Akun Default Administrator

- **Peran**: Administrator
- **Username**: `admin_ti`
- **Password**: `admin123`
