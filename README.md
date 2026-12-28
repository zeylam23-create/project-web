# Bale Rasa Indonesia

### Sistem Katalog dan Pemesanan Kuliner UMKM

Bale Rasa Indonesia adalah aplikasi web restoran untuk menampilkan katalog menu, menerima pesanan pelanggan, dan membantu admin mengelola produk, kategori, serta status pesanan.

Proyek ini dibuat untuk Tugas Proyek mata kuliah **Pemrograman Web Dasar**.

## Fitur

### Pelanggan
- Melihat dan mencari menu serta memfilter menu berdasarkan kategori.
- Memesan menu tanpa harus login.
- Melihat status pesanan menggunakan nomor WhatsApp.
- Mendaftar sebagai pelanggan jika ingin menggunakan akun.

### Admin
- Login ke dashboard admin.
- Mengelola produk dan kategori (tambah, lihat, ubah, dan hapus).
- Mengelola foto menu.
- Melihat pesanan masuk dan memperbarui statusnya menjadi **Pending**, **Diproses**, atau **Selesai**.

## Teknologi

- HTML5 semantik dan CSS3 native (Flexbox, Grid, dan media queries).
- PHP native dengan MySQLi.
- MySQL.
- Prepared statements, `password_hash()`, `password_verify()`, dan `htmlspecialchars()`.

## Instalasi di Localhost

1. Ekstrak ZIP, lalu letakkan folder `project-web` di `C:\xampp\htdocs\`.
2. Buka XAMPP Control Panel dan jalankan **Apache** serta **MySQL**.
3. Buka `http://localhost/phpmyadmin/`.
4. Pilih menu **Import**, pilih `project-web/database.sql`, lalu klik **Import**.
5. Buka aplikasi di `http://localhost/project-web/`.

**Catatan database:** Skrip `database.sql` menghapus dan membuat ulang database `db_toko_umkm` sebelum mengisi data awal. Jika database tersebut telah berisi data, lakukan pencadangan sebelum menjalankan skrip.

## Akun Demo Admin

| Username | Password |
| --- | --- |
| `admin` | `5d8858bebf980f8b3d92ff9ec9f8efdc` |

Pelanggan dapat memesan tanpa login. Akun pelanggan dapat dibuat melalui halaman **Masuk**.

## Struktur Proyek

```text
project-web/
├── assets/
│   ├── css/style.css
│   ├── images/
│   └── uploads/
├── auth/
│   ├── login.php
│   ├── logout.php
│   └── register.php
├── config/koneksi.php
├── pages/
│   ├── dashboard.php
│   ├── tambah.php
│   ├── edit.php
│   ├── hapus.php
│   ├── kategori.php
│   ├── pesan.php
│   └── pesanan_saya.php
├── database.sql
├── index.php
└── README.md
```

## Pengumpulan

Kumpulkan source code beserta `database.sql` melalui repositori GitHub atau file ZIP sesuai ketentuan tugas. Sertakan README ini agar proyek dapat dipasang dan diuji di localhost.
