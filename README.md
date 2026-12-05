# MyLaundry Backend API (Laravel 11 + Sanctum + PostgreSQL)

Backend RESTful API untuk proyek **MyLaundry** (**Team Sigmas** — Pemrograman Mobile PjBL).

- **Frontend Repository:** https://github.com/MrMamang/frontend-my-laundry

## Fitur Utama
- **Autentikasi Sanctum & Normalisasi WhatsApp:** `POST /api/auth/register`, `POST /api/auth/login`, `POST /api/auth/logout` (normalisasi `08...` ke `628...`, password `bcrypt`, revokasi token & `expo_push_token` saat logout).
- **Katalog Layanan & Tarif:** `GET /api/services` serta CRUD admin (`POST/PUT/DELETE /api/services`).
- **Pesanan & Audit Log:** `GET /api/orders`, `POST /api/orders` (kalkulasi `total_price` di server + kode `ML-YYYYMMDD-XXX`), `GET /api/orders/{id}`, `PATCH /api/orders/{id}/status` (Middleware RBAC `admin` + `order_status_logs`).
- **Push Notification Asinkron:** Job `SendOrderStatusPushNotification` (`ShouldQueue`) mengirim notifikasi Expo Push API di background tanpa memblokir HTTP response.

## Menjalankan Feature Test
```bash
composer install
php artisan test
```
