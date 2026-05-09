# Azzura Scarf - E-Commerce Website

Website e-commerce hijab premium dengan Bootstrap 5, PHP, dan MySQL.

---

## 📦 Struktur Proyek

```
azzura-scarf/
├── index.php               # Halaman utama / beranda
├── products.php            # Daftar produk + filter
├── product.php             # Detail produk
├── cart.php                # Keranjang belanja
├── cart-action.php         # Handler AJAX keranjang
├── checkout.php            # Proses checkout
├── order-success.php       # Konfirmasi pesanan berhasil
├── orders.php              # Riwayat pesanan (user)
├── order-detail.php        # Detail pesanan (user)
├── login.php               # Halaman login
├── register.php            # Halaman daftar
├── logout.php              # Proses logout
├── account.php             # Profil pengguna
├── wishlist.php            # Daftar wishlist
├── wishlist-action.php     # Handler AJAX wishlist
├── review-action.php       # Handler ulasan produk
├── about.php               # Tentang kami
├── contact.php             # Kontak
├── database.sql            # Schema + sample data
│
├── includes/
│   ├── config.php          # Konfigurasi DB & helper
│   ├── header.php          # Header navbar
│   ├── footer.php          # Footer
│   └── product-card.php    # Komponen kartu produk
│
├── assets/
│   ├── css/style.css       # Stylesheet utama
│   ├── js/main.js          # JavaScript utama
│   └── images/             # Gambar statis
│
├── admin/
│   ├── index.php           # Dashboard admin
│   ├── products.php        # Manajemen produk
│   ├── product-add.php     # Tambah produk
│   ├── product-edit.php    # Edit produk
│   ├── orders.php          # Manajemen pesanan
│   ├── order-edit.php      # Edit/detail pesanan
│   ├── categories.php      # Manajemen kategori
│   ├── users.php           # Daftar pelanggan
│   ├── coupons.php         # Manajemen kupon
│   ├── admin-header.php    # Header admin
│   └── admin-footer.php    # Footer admin
│
└── uploads/
    └── products/           # Upload gambar produk
```

---

## 🚀 Instalasi

### Persyaratan
- PHP 7.4 atau lebih baru
- MySQL 5.7 / MariaDB 10.3 atau lebih baru
- Web server: Apache/Nginx (atau XAMPP/Laragon)
- Ekstensi PHP: PDO, PDO_MySQL, GD, fileinfo

### Langkah Instalasi

**1. Letakkan folder di web server**
```
Untuk XAMPP: C:/xampp/htdocs/azzura-scarf/
Untuk Laragon: C:/laragon/www/azzura-scarf/
```

**2. Buat database**
```sql
-- Di phpMyAdmin atau MySQL CLI:
CREATE DATABASE azzura_scarf;
```

**3. Import database**
```
Buka phpMyAdmin → pilih database azzura_scarf → Import → pilih database.sql
```

**4. Konfigurasi database**
Edit file `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // username MySQL Anda
define('DB_PASS', '');           // password MySQL Anda
define('DB_NAME', 'azzura_scarf');

define('APP_URL', 'http://localhost/azzura-scarf');  // sesuaikan URL
```

**5. Buat folder upload writable**
```
Pastikan folder uploads/products/ bisa ditulis (permission 755 atau 777)
```

**6. Akses website**
```
Frontend: http://localhost/azzura-scarf/
Admin:    http://localhost/azzura-scarf/admin/
```

---

## 👥 Akun Demo

| Role     | Email                      | Password |
|----------|----------------------------|----------|
| Admin    | admin@azzura-scarf.com     | password |
| Customer | siti@example.com           | 123456   |

> ⚠️ **Catatan:** Hash password `admin@azzura-scarf.com` menggunakan `password` (bukan `admin123`). Gunakan password `password` untuk login.

Untuk membuat password hash baru, jalankan:
```php
<?php echo password_hash('passwordbaru', PASSWORD_DEFAULT); ?>
```

---

## ✨ Fitur

### Frontend (Customer)
- ✅ Beranda dengan hero, kategori, produk unggulan, promo, testimoni
- ✅ Katalog produk dengan filter kategori, harga, dan sort
- ✅ Pencarian produk
- ✅ Detail produk dengan galeri gambar
- ✅ Keranjang belanja (AJAX, tanpa reload)
- ✅ Wishlist produk
- ✅ Checkout dengan form lengkap
- ✅ Berbagai metode pembayaran
- ✅ Kode kupon diskon
- ✅ Riwayat & detail pesanan
- ✅ Halaman profil & ganti password
- ✅ Ulasan produk
- ✅ Responsive mobile-first
- ✅ Toast notification
- ✅ Back to top button

### Admin Panel
- ✅ Dashboard dengan statistik
- ✅ Notifikasi pesanan pending
- ✅ CRUD produk (dengan upload gambar)
- ✅ CRUD kategori
- ✅ Manajemen pesanan & update status
- ✅ Daftar pelanggan
- ✅ Manajemen kupon diskon

---

## 🔒 Keamanan
- Password di-hash dengan `password_hash()` (bcrypt)
- Input dibersihkan dengan `htmlspecialchars()` & `strip_tags()`
- Query menggunakan PDO Prepared Statements (anti SQL Injection)
- Session-based authentication
- Role-based access control (admin/customer)

---

## 🎨 Tech Stack
- **Frontend:** Bootstrap 5.3, Bootstrap Icons, Cormorant Garamond + DM Sans
- **Backend:** PHP 7.4+ (procedural + PDO)
- **Database:** MySQL / MariaDB
- **AJAX:** Fetch API (vanilla JS)

---

## 📞 Support
Jika ada pertanyaan seputar instalasi atau pengembangan, hubungi:
- WhatsApp: +62 812-3456-7890
- Email: hello@azzura-scarf.com
