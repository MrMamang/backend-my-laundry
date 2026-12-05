# MyLaundry Backend API (Laravel 11 + Sanctum + PostgreSQL)

Backend RESTful API resmi untuk aplikasi mobile **MyLaundry** milik **Team Sigmas** (Proyek PjBL Pemrograman Mobile). Backend ini mengelola autentikasi berbasis nomor WhatsApp, katalog layanan laundry, pemesanan nota digital beserta koordinat GPS antar-jemput, pelacakan status 4 tahap dengan audit log, kontrol akses berbasis peran (RBAC), serta pengiriman push notification secara asinkron.

- **Frontend Repository:** https://github.com/MrMamang/frontend-my-laundry
- **Dokumentasi Proyek (Drive):** https://drive.google.com/drive/folders/1nK2AxV49GuIHUVF1Smwr4ypuaQ69snH3?hl=ID

---

## Arsitektur & Tech Stack
- **Bahasa & Framework:** PHP 8.2+ & Laravel 11 (`^11.0`)
- **Autentikasi & Keamanan:** Laravel Sanctum (`^4.0`) Personal Access Token (`Bearer`), hashing password `bcrypt`, normalisasi nomor HP (`08...` / `+628...` -> `628...`), serta middleware RBAC `EnsureAdminRole` (`admin`)
- **Database:** PostgreSQL (produksi) / SQLite `:memory:` (automated feature test)
- **Validasi & Serialisasi DTO:** Laravel `FormRequest` (`StoreOrderRequest`, `UpdateOrderStatusRequest`, `StoreServiceRequest`) dan `JsonResource` (`OrderResource`, `ServiceResource`) dengan format respons konsisten `{ status, message, data }`
- **Pemrosesan Asinkron:** Laravel Queue Worker (`SendOrderStatusPushNotification implements ShouldQueue`) untuk mengirim notifikasi ke Expo Push API (`https://exp.host/--/api/v2/push/send`) tanpa memblokir HTTP response

---

## Skema Database Utama
1. **`users`**: `id`, `name`, `phone_number` (unik), `password` (`hashed`), `role` (`customer` | `admin`), `expo_push_token` (nullable), `timestamps`
2. **`services`**: `id`, `service_name`, `unit` (`kg` | `pcs`), `price_per_unit`, `estimated_hours`, `timestamps`
3. **`orders`**: `id`, `order_code` (unik `ML-YYYYMMDD-XXX`), `customer_id` (FK `users`), `service_id` (FK `services`), `weight_or_qty`, `total_price`, `status` (`queued` | `processing` | `ready` | `completed`), `is_delivery`, `pickup_latitude`, `pickup_longitude`, `address_notes`, `timestamps`
4. **`order_status_logs`**: `id`, `order_id` (FK `orders` cascade delete), `status`, `changed_by` (FK `users`), `created_at`
5. **`personal_access_tokens`**: tabel token Laravel Sanctum

---

## Daftar Endpoint REST API

### Autentikasi (`/api/auth`)
| Method | Endpoint | Auth | Deskripsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Publik | Registrasi akun `customer`, normalisasi nomor `08...` -> `628...`, dan terbit token Sanctum (`201`) |
| `POST` | `/api/auth/login` | Publik | Autentikasi nomor WhatsApp + password, simpan `expo_push_token`, dan kembalikan data user + token |
| `POST` | `/api/auth/logout` | `auth:sanctum` | Menghapus token akses aktif dan mengosongkan `expo_push_token` agar notifikasi berhenti pasca-logout |

### Layanan (`/api/services`)
| Method | Endpoint | Auth / Role | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/services` | Publik | Mengambil daftar layanan & tarif (`kg`/`pcs`) |
| `POST` | `/api/services` | `auth:sanctum` + `admin` | Menambahkan layanan baru (`StoreServiceRequest`) |
| `PUT` | `/api/services/{service}` | `auth:sanctum` + `admin` | Memperbarui data layanan |
| `DELETE` | `/api/services/{service}` | `auth:sanctum` + `admin` | Menghapus layanan |

### Pesanan & Pelacakan (`/api/orders`)
| Method | Endpoint | Auth / Role | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/orders` | `auth:sanctum` | Customer hanya melihat pesanannya sendiri; Admin melihat seluruh pesanan beserta relasi & log |
| `POST` | `/api/orders` | `auth:sanctum` | Membuat pesanan dalam `DB::transaction`: hitung `total_price` di server, buat `ML-YYYYMMDD-XXX`, status awal `queued`, dan log awal |
| `GET` | `/api/orders/{order}` | `auth:sanctum` | Detail nota digital (dibatasi pemilik pesanan atau `admin`, selain itu `403`) |
| `PATCH` | `/api/orders/{order}/status` | `auth:sanctum` + `admin` | Memperbarui status (`queued`/`processing`/`ready`/`completed`), menulis `order_status_logs`, dan men-dispatch job push notification asinkron |

---

## Struktur Direktori Utama
```text
backend-my-laundry/
├── app/
│   ├── Http/
│   │   ├── Controllers/Api/
│   │   │   ├── AuthController.php              # Register, login, & logout + normalisasi nomor HP
│   │   │   ├── ServiceController.php           # Katalog & manajemen layanan (Admin)
│   │   │   └── OrderController.php             # Pemesanan nota digital, scoping, & update status
│   │   ├── Middleware/EnsureAdminRole.php      # Middleware RBAC role === 'admin' (HTTP 403)
│   │   ├── Requests/
│   │   │   ├── StoreOrderRequest.php           # Input DTO validasi pesanan & koordinat GPS
│   │   │   ├── StoreServiceRequest.php         # Input DTO validasi layanan
│   │   │   └── UpdateOrderStatusRequest.php    # Input DTO validasi enum 4 status
│   │   └── Resources/
│   │       ├── OrderResource.php               # Output DTO pesanan, relasi, & status_logs
│   │       └── ServiceResource.php             # Output DTO layanan
│   ├── Jobs/SendOrderStatusPushNotification.php # Job asinkron (ShouldQueue, 3x tries) ke Expo Push API
│   └── Models/                                 # User (HasApiTokens), Service, Order, OrderStatusLog
├── bootstrap/app.php                           # Registrasi routes/api.php & alias middleware 'admin'
├── database/migrations/                        # Skema tabel users, services, orders, logs, & sanctum tokens
├── routes/api.php                              # Definisi routing REST API
└── tests/Feature/MyLaundryApiTest.php          # Suite pengujian otomatis API, RBAC, DTO, & Queue
```

---

## Instalasi & Menjalankan Pengujian Otomatis

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Untuk menjalankan worker antrean notifikasi secara lokal:
```bash
php artisan queue:work
```

Untuk menjalankan suite pengujian otomatis (`phpunit.xml` memakai SQLite `:memory:`):
```bash
php artisan test
```

### Hasil Eksekusi `php artisan test` Terakhir
- **Total:** **7 passed (24 assertions)** dalam **29.81s**
- Mencakup `Tests\Unit\ExampleTest`, `Tests\Feature\ExampleTest`, serta `Tests\Feature\MyLaundryApiTest`:
  1. `test_customer_can_register_normalize_phone_and_receive_sanctum_token` (`201`, `0812-3456-7890` -> `6281234567890`)
  2. `test_unauthenticated_request_returns_401` (`401` pada `/api/orders` tanpa token)
  3. `test_customer_can_create_order_with_gps_and_cannot_access_admin_endpoints` (`201` order GPS `ML-YYYYMMDD-XXX` & `403` saat customer akses route admin)
  4. `test_admin_can_update_order_status_write_audit_log_and_dispatch_async_push_job` (`200`, `order_status_logs`, & `Queue::assertPushed(SendOrderStatusPushNotification)`)
  5. `test_validation_422_and_logout_revokes_token_and_clears_push_token` (`422` validation & token revocation saat logout)

---

## Anggota Tim (Team Sigmas)
- **Moch. Musa Chusnaini** — Ketua / Brain Dump, TDD, & UI/UX Design
- **Muhammad Hafidzal Rahmadi** — SRS & Backend Architecture
- **Ariel Ardianyah** — Frontend Resilience, Testing, & Profiling
- **Faris Ramadhan Riyanto** — Backend API & Database Integration
- **Lalu Irgi Nabil Farhan** — Frontend UI Components & Integration
