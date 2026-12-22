# MDN Printing — Laravel MVC Starter (Full Website)

Paket ini adalah **source-code tambahan/overlay** untuk proyek Laravel 12 yang baru dibuat. Ini bukan folder Laravel vendor lengkap dan bukan aplikasi yang bisa dijalankan hanya dengan membuka file ZIP.

## Fitur dalam paket
- Beranda MDN Printing
- Halaman Tentang Kami dengan struktur referensi BikinCetak
- Katalog dan detail produk dari database
- Keranjang berbasis session
- Checkout sederhana dan pembuatan nomor pesanan
- Cek status pesanan
- Halaman kontak
- Login admin
- Dashboard admin, CRUD produk, daftar dan update status pesanan
- Migration dan seeder contoh produk
- Layout responsif desktop/mobile

## A. Persyaratan
- PHP 8.2+
- Composer
- Laravel 12
- MySQL 8+
- Node.js/NPM (opsional jika ingin mengembangkan asset lebih lanjut)

## B. Cara instalasi paling aman

1. Buat proyek Laravel baru:
   ```bash
   composer create-project laravel/laravel mdn-printing
   cd mdn-printing
   ```

2. Ekstrak ZIP paket ini. Salin **isi folder `mdn-printing-laravel-mvc/`** ke root proyek Laravel (`mdn-printing/`). Gabungkan folder; jangan menimpa `bootstrap/app.php` atau `routes/web.php` secara membabi buta jika sudah ada kode sendiri.

3. Atur database di `.env`:
   ```env
   APP_NAME="MDN Printing"
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=mdn_printing
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Buat database `mdn_printing` melalui phpMyAdmin atau MySQL.

5. Tambahkan alias middleware admin di `bootstrap/app.php`. Di dalam callback `withMiddleware`, tambahkan:
   ```php
   $middleware->alias([
       'admin' => \App\Http\Middleware\AdminMiddleware::class,
   ]);
   ```
   Jika callback `withMiddleware` sudah ada, cukup tambahkan alias tersebut ke callback yang sama. Jangan membuat callback kedua. Pada Laravel 12, bentuk umumnya adalah `->withMiddleware(function (\Illuminate\Foundation\Configuration\Middleware $middleware) { ... })`.

6. Jalankan:
   ```bash
   php artisan optimize:clear
   php artisan migrate --seed
   php artisan serve
   ```

7. Buka:
   - Beranda: http://127.0.0.1:8000/
   - Tentang Kami: http://127.0.0.1:8000/tentang-kami
   - Produk: http://127.0.0.1:8000/produk
   - Kontak: http://127.0.0.1:8000/kontak
   - Cek pesanan: http://127.0.0.1:8000/cek-pesanan
   - Admin: http://127.0.0.1:8000/admin/login

Jika file `routes/web.php` proyek Anda sudah berisi route lain, gabungkan seluruh route dari paket ke file tersebut. Untuk proyek Laravel baru yang masih kosong, Anda dapat mengganti isi `routes/web.php` dengan file paket.

## C. Login admin demo
Seeder membuat akun:
- Email: `admin@mdnprinting.test`
- Password: `password`

**Ganti password ini segera** sebelum website dipublikasikan. Jangan gunakan akun demo di server produksi.

## D. Urutan pengujian
1. Login admin.
2. Tambahkan produk dari menu Produk.
3. Buka katalog pelanggan.
4. Masukkan produk ke keranjang.
5. Checkout dengan data pelanggan.
6. Catat kode pesanan yang ditampilkan.
7. Buka Cek Pesanan dan masukkan kode tersebut.
8. Login admin dan ubah status pesanan untuk menguji tracking.

## E. Catatan penting sebelum produksi
- Checkout saat ini membuat pesanan berstatus `Menunggu konfirmasi`; **belum terhubung payment gateway**.
- Belum ada integrasi kurir/resi otomatis, WhatsApp API, email transaksional, atau upload file artwork.
- Harga disimpan sebagai snapshot di item pesanan. Tambahkan aturan kalkulator harga percetakan (bahan, ukuran, finishing, tier kuantitas) sebelum menerima order kompleks.
- Batasi jenis dan ukuran file jika menambahkan upload artwork. Simpan file privat, jangan di folder publik.
- Atur HTTPS, APP_DEBUG=false, backup database, email, payment webhook, rate limiting, dan audit log sebelum go-live.
- Ganti nomor WhatsApp, email, alamat, logo, foto, harga, dan kebijakan toko dengan data resmi MDN Printing.
- Tampilan dan susunan halaman dibuat sebagai implementasi orisinal yang terinspirasi struktur halaman referensi, bukan salinan aset/identitas BikinCetak.

## F. Bila muncul 404
Jalankan:
```bash
php artisan route:list
php artisan optimize:clear
```
Pastikan `routes/web.php` dari paket sudah digabung ke proyek dan nama route tampil di `route:list`. Pastikan URL dibuka pada host/port yang sama dengan `php artisan serve`.
