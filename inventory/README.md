# 📦 StoqMaster — Inventory Management System
## Sistem Manajemen Inventori Berbasis PHP + MySQL + Bootstrap 5

---

## 🗂️ STRUKTUR FOLDER

```
inventory/
├── config/
│   └── database.php        ← Konfigurasi koneksi MySQL
├── includes/
│   ├── auth.php             ← Session, role middleware, CSRF
│   ├── config.php           ← Global config & konstanta
│   ├── header.php           ← Layout: sidebar + topbar
│   └── footer.php           ← Layout: JS assets
├── pages/
│   ├── barang.php           ← CRUD Data Barang (Admin)
│   ├── masuk.php            ← Form Barang Masuk (Admin)
│   ├── keluar.php           ← Form Barang Keluar (Admin + User)
│   ├── laporan.php          ← Laporan + Export CSV (Admin)
│   └── users.php            ← Manajemen User (Admin)
├── database.sql             ← Script SQL untuk buat database
├── install.php              ← Script instalasi otomatis
├── index.php                ← Dashboard
├── login.php                ← Halaman Login
├── logout.php               ← Proses logout
└── README.md                ← Panduan ini
```

---

## ⚡ CARA INSTALASI (5 Menit)

### Prasyarat
- **XAMPP / WAMP / Laragon** terinstall
- PHP 7.4+ dengan ekstensi `mysqli`
- MySQL / MariaDB

### Langkah-langkah

1. **Copy folder** `inventory/` ke dalam:
   - XAMPP  → `C:\xampp\htdocs\inventory\`
   - WAMP   → `C:\wamp64\www\inventory\`
   - Laragon → `C:\laragon\www\inventory\`

2. **Jalankan XAMPP** → Start Apache + MySQL

3. **Buka browser**, akses:
   ```
   http://localhost/inventory/install.php
   ```

4. Klik tombol instalasi — database akan dibuat otomatis ✅

5. **Hapus `install.php`** setelah instalasi selesai (keamanan!)

6. Buka aplikasi:
   ```
   http://localhost/inventory/
   ```

---

## 🔐 AKUN DEFAULT

| Role  | Username | Password  | Akses |
|-------|----------|-----------|-------|
| 👑 Admin | `admin` | `admin123` | Full Access |
| 👤 User  | `user`  | `user123`  | Barang Keluar saja |

---

## 🔧 KONFIGURASI DATABASE

Edit file `config/database.php` jika username/password MySQL berbeda:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');     // ← Ganti jika perlu
define('DB_PASS', '');          // ← Isi password MySQL Anda
define('DB_NAME', 'inventory_db');
```

---

## 📋 FITUR LENGKAP

### 🏠 Dashboard
- Statistik: total barang, stok, stok menipis, transaksi hari ini
- Chart pergerakan stok 7 hari (Masuk vs Keluar) — Chart.js
- List barang stok rendah dengan progress bar
- Tabel transaksi terbaru

### 🔐 Autentikasi & Middleware
- Login/Logout dengan session
- **Role Middleware**: Admin (full) vs User (hanya keluar)
- CSRF token protection di setiap form
- Password di-hash dengan `password_hash()` (bcrypt)
- Session regeneration setelah login

### 📦 Data Barang (Admin)
- Tambah, edit, hapus barang
- Filter pencarian + filter kategori
- Indikator stok Normal/Menipis
- Kode barang auto-uppercase

### ⬇️ Barang Masuk (Admin)
- Form input dengan validasi
- Info stok saat ini otomatis tampil saat barang dipilih
- Riwayat 50 transaksi terbaru

### ⬆️ Barang Keluar (Admin + User)
- Validasi stok mencukupi
- Tombol **Simpan** atau **Simpan + Kirim WhatsApp**
- WhatsApp: redirect ke `wa.me` dengan pesan terformat otomatis
- Riwayat dengan tombol WA langsung

### 📊 Laporan & Export (Admin)
- Filter: periode tanggal, tipe transaksi, per barang
- Summary: total masuk, keluar, selisih, total record
- **Export CSV** dengan BOM UTF-8 (Excel-compatible)
- Tampil max 500 baris di layar

### 👥 Manajemen User (Admin)
- Tambah user baru
- Reset password
- Hapus user (tidak bisa hapus akun sendiri)

---

## 📱 WhatsApp Integration

Format pesan WhatsApp yang dikirim:
```
📦 NOTIFIKASI PENGIRIMAN BARANG

Kepada Yth. [Nama Penerima],

Berikut informasi pengeluaran barang:
━━━━━━━━━━━━━━━━
🏷️ Barang  : Laptop Asus VivoBook 14
📋 Kode   : BRG-001
📦 Jumlah : 1 unit
📅 Tanggal: 2024-01-15
🔖 Ref    : SO-2024-001
━━━━━━━━━━━━━━━━
✅ Stok sisa: 11 unit

Salam,
StoqMaster
Sistem Manajemen Inventori
```

---

## 🛡️ Keamanan

- Password di-hash dengan bcrypt (`PASSWORD_DEFAULT`)
- CSRF token pada setiap form POST
- Session regeneration setelah login
- `htmlspecialchars()` pada semua output dinamis
- Prepared statements untuk query database
- Middleware role check di setiap halaman

---

## 📝 Catatan

- Database disimpan di MySQL localhost
- Semua data tersimpan permanen (bukan localStorage)
- Kompatibel: PHP 7.4, 8.0, 8.1, 8.2, 8.3
- Bootstrap 5.3, Bootstrap Icons 1.11, Chart.js 4.4

---

© 2024 StoqMaster v1.0.0
