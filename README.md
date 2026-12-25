<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

```markdown
# MyLaundry API (Backend)

RESTful API Backend untuk aplikasi mobile **MyLaundry**, dibangun menggunakan **PHP Laravel 11+**, **PostgreSQL**, **Laravel Sanctum**, dan **Laravel Queues** (untuk pengiriman *push notification* asinkron melalui **Expo Push Service API**).

## Fitur Utama
- **Autentikasi & Otorisasi (RBAC):** Registrasi pelanggan (`role = customer`), login satu pintu (`customer` & `admin`) berbasis nomor telepon/WhatsApp (otomatis dinormalkan dari `08...` ke `628...`), serta proteksi rute dengan **Laravel Sanctum** dan **Middleware Role Admin**.
- **Manajemen Layanan & Tarif:** Katalog layanan laundry (`kg`/`pcs`) yang dapat diakses pelanggan serta CRUD penuh khusus Admin.
- **Transaksi Pesanan & Nota Digital:** Pembuatan kode nota otomatis harian (`ML-YYYYMMDD-XXX`), kalkulasi harga di sisi server, penyimpanan koordinat GPS antar-jemput, dan riwayat audit perubahan status (`order_status_logs`).
- **Push Notification Asinkron:** Pembaruan status pesanan (`queued` → `processing` → `ready` → `completed`) memicu *Background Queue Job* (`ShouldQueue`) ke Expo Push Service API tanpa memblokir respons API ke Admin.

## Prasyarat Sistem
- **PHP** >= 8.2 (ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `curl` aktif di `php.ini`)
- **Composer**
- **PostgreSQL**
- **Git**

## Panduan Setup & Instalasi

### 1. Clone Repositori & Instal Dependensi
```bash
git clone <url-repo-kamu>
cd backend-my-laundry
composer install
```

### 2. Konfigurasi Environment (`.env`)
Salin file `.env.example` menjadi `.env`, lalu buat *application key*:
```bash
cp .env.example .env
php artisan key:generate
```

Pastikan Anda sudah membuat database kosong bernama `mylaundry` di PostgreSQL (melalui SQL Shell `psql` atau pgAdmin):
```sql
CREATE DATABASE mylaundry;
```

Sesuaikan konfigurasi database dan queue pada file `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=mylaundry
DB_USERNAME=postgres
DB_PASSWORD=password_kamu

QUEUE_CONNECTION=database
```

### 3. Pastikan Zona Waktu Lokal
Pastikan di `config/app.php` zona waktu disetel ke `Asia/Jakarta` agar stempel waktu dan reset kode nota harian sinkron:
```php
'timezone' => 'Asia/Jakarta',
```

### 4. Jalankan Migrasi & Seeder
Perintah ini akan membuat seluruh tabel (`users`, `services`, `orders`, `order_status_logs`, dan tabel bawaan Laravel/Sanctum/Queues) serta mengisi data awal akun Admin dan katalog layanan:
```bash
php artisan migrate:fresh --seed
```

#### Akun Admin Bawaan (Hasil Seeder)
- **Nomor WhatsApp:** `6281234567890`
- **Kata Sandi:** `admin12345` *(ubah melalui `DEFAULT_ADMIN_PASSWORD` di `.env` untuk produksi)*

## Menjalankan Aplikasi

Untuk pengembangan dan pengujian lokal, jalankan **2 terminal** secara bersamaan:

- **Terminal 1 — REST API Server:**
  ```bash
  php artisan serve
  ```
  API akan berjalan di `http://127.0.0.1:8000/api`

- **Terminal 2 — Queue Worker (Push Notification):**
  ```bash
  php artisan queue:work
  ```

## Ringkasan Endpoint API

Seluruh respons menggunakan format JSON seragam `{ "status", "message", "data" }`.

| Method | Endpoint | Akses | Deskripsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Publik | Registrasi pelanggan baru & terbitkan token |
| `POST` | `/api/auth/login` | Publik | Login satu pintu (Admin / Customer) |
| `PUT` | `/api/auth/push-token` | Auth | Perbarui `expo_push_token` perangkat |
| `POST` | `/api/auth/logout` | Auth | Cabut token aktif & hapus `expo_push_token` |
| `GET` | `/api/services` | Auth | Daftar layanan dan tarif terbaru |
| `POST` | `/api/services` | Admin | Tambah layanan baru |
| `PUT` | `/api/services/{id}` | Admin | Perbarui data/tarif layanan |
| `DELETE` | `/api/services/{id}` | Admin | Hapus layanan (jika belum dipakai transaksi) |
| `GET` | `/api/orders` | Auth | Daftar pesanan (Admin: semua, Customer: milik sendiri) |
| `POST` | `/api/orders` | Auth | Buat pesanan baru & log awal `queued` |
| `GET` | `/api/orders/{id}` | Auth | Detail nota digital & riwayat `status_logs` |
| `PATCH` | `/api/orders/{id}/status` | Admin | Perbarui status berurutan & picu push notification |

## Catatan Troubleshooting (Windows / Laragon)
- **Error `could not find driver` saat migrasi:** Buka file `php.ini` (cek lokasi via `php --ini`), hapus tanda `;` pada baris `extension=pdo_pgsql` dan `extension=pgsql`, lalu jalankan ulang `php artisan migrate`.
- **Error SSL `cURL error 60` pada Queue Worker di lokal:** Di `app/Jobs/SendOrderStatusPushNotification.php`, verifikasi SSL sudah dinonaktifkan khusus untuk environment `local` menggunakan `->when(app()->environment('local'), fn ($http) =>$http->withoutVerifying())`.
- **Perubahan kode Job tidak berefek:** Hentikan (`Ctrl+C`) dan jalankan ulang `php artisan queue:work` setiap kali mengubah file di dalam `app/Jobs/`.

## License
Proyek ini menggunakan lisensi [MIT license](https://opensource.org/licenses/MIT).
