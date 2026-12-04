# E-Service Tracking

Sistem Layanan Service Elektronik & Tracking Status — **Laravel 13 + Breeze + Sanctum (API) + RBAC**.
Dibuat berdasarkan dokumen *Perancangan E-Service Tracking* (16 tabel, 4 role, alur status 13 tahap).

## 1. Cara Menjalankan (Laragon / XAMPP / manual)

Syarat: PHP 8.3+, Composer, MySQL 8 (atau MariaDB 10.4+), ekstensi `gd`, `mbstring`, `pdo_mysql`, `bcmath`.

```bash
composer install
cp .env.example .env            # Windows: copy .env.example .env
# edit .env -> DB_DATABASE, DB_USERNAME, DB_PASSWORD (buat database kosong: e_service_tracking)
php artisan key:generate
php artisan migrate --seed      # membuat 16 tabel + data master + akun & data demo
php artisan serve               # buka http://localhost:8000
```
Aset front-end **sudah ter-build** (`public/build`). Hanya jika ingin mengubah CSS/JS:
`npm install && npm run dev` (atau `npm run build`).

Uji otomatis (SQLite in-memory): `php artisan test`

## 2. Akun Demo (password semua: `Password#123`)

| Role | Email | Dialihkan ke |
|---|---|---|
| Admin | admin@eservice.test | /admin |
| Owner | owner@eservice.test | /owner |
| Teknisi | teknisi1@eservice.test, teknisi2@eservice.test | /technician |
| Pelanggan | pelanggan1@eservice.test, pelanggan2@eservice.test | /customer |

> Hapus/ganti akun demo sebelum production. Seeder demo otomatis dilewati bila `APP_ENV=production`.

## 3. Alur Halaman
`/` (landing bergaya dashboard + animasi 3D) → **Login / Daftar** → `/dashboard` otomatis mengarahkan sesuai role.
Registrasi publik **selalu** membuat role *customer*; akun admin/teknisi/owner hanya dibuat admin/seeder.

## 4. Fitur per Role (RBAC)
- **Pelanggan**: kelola perangkat, ajukan service online + foto, tracking stepper animasi, setujui/tolak estimasi, lihat pembayaran, ulasan, notifikasi.
- **Admin**: konfirmasi/tolak pengajuan, catat service offline, tugaskan teknisi, status administratif, estimasi, respons estimasi offline, biaya final, pembayaran (cicilan, pending→paid/failed), nota cetak, data master, pelanggan/teknisi, hubungkan profil offline ke akun, laporan (filter, cetak, CSV).
- **Teknisi**: hanya tugas miliknya; diagnosis, estimasi, progres, unggah foto.
- **Owner**: dashboard ringkasan, grafik pendapatan, performa teknisi, laporan penuh (read-only).

RBAC berlapis: `role:` middleware (siapa) → Gate permission per role (`Role::permissions()`) → Policy kepemilikan (milik siapa) → state machine status (`ServiceStatus`).

## 5. Peta Keamanan
| Ancaman | Penanganan |
|---|---|
| **SQL Injection** | Eloquent/Query Builder (parameter binding); kolom `ORDER BY` di-*whitelist*; karakter LIKE di-escape; validasi `exists`/`in`/enum |
| **XSS** | Blade `{{ }}` selalu escape; middleware `SanitizeInput` (strip tag); **CSP** ketat (`script-src 'self'`, tanpa inline script/eval); regex validasi nama/model; foto di-*re-encode* GD |
| **CSRF** | `@csrf` semua form web, token + `SameSite=Lax`; API memakai Bearer token (stateless) |
| **IDOR** | Query ter-scope ke pemilik (`$customer->devices()->findOrFail`), Policy tiap resource, route key tiket tidak berurutan (`SRV-YYYYMMDD-NNN`), foto privat dilayani lewat controller + policy, notifikasi ter-scope user |
| **Mass assignment / privilege escalation** | `role` & `is_active` tidak *fillable*; role registrasi dipaksa `customer` |
| **Session / auth** | Regenerasi sesi saat login, sesi terenkripsi di DB, cookie HttpOnly, rate-limit login (5 gagal/menit per email+IP) & register, akun nonaktif langsung ditolak, token API kedaluwarsa (`API_TOKEN_DAYS`), pesan login seragam (anti user-enumeration) |
| **Upload** | `image`+`mimes`+`max 4MB`+`dimensions`, nama acak, disk privat, maks. 20 foto/order, rate-limit upload |
| **Integritas data** | Transaksi DB + `lockForUpdate` (tiket & pembayaran), UNIQUE + retry, CHECK constraint, FK `restrict`, riwayat/pembayaran **append-only** (tak bisa dihapus/diubah), total estimasi dihitung server, tak boleh bayar melebihi tagihan |
| **Lainnya** | Header keamanan (HSTS, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy), CSV *formula-injection* guard, validasi Indonesia |

## 6. API (Sanctum) — prefix `/api/v1`
```bash
# login → token
curl -X POST http://localhost:8000/api/v1/auth/login -H "Accept: application/json" \
  -d "email=pelanggan1@eservice.test&password=Password#123"
# pakai token
curl http://localhost:8000/api/v1/orders -H "Accept: application/json" -H "Authorization: Bearer <TOKEN>"
```
| Method | Endpoint | Role |
|---|---|---|
| POST | `/auth/register`, `/auth/login` | publik (throttle) |
| GET/POST | `/auth/me`, `/auth/logout` | semua |
| GET | `/master` | semua |
| GET | `/orders`, `/orders/{ticket}`, `/orders/{ticket}/tracking` | semua (data ter-scope per role) |
| GET/POST | `/devices` | customer |
| POST | `/orders` | customer |
| POST | `/orders/{ticket}/estimates/{id}` (`decision=approve|reject`) | customer |
| POST | `/orders/{ticket}/status` | admin, teknisi (sesuai state machine) |
| POST | `/orders/{ticket}/payments` | admin |

## 7. Struktur Penting
```
app/Enums            Role (RBAC), ServiceStatus (state machine), dll
app/Models           16 model + trait AppendOnly / PreventsDeletion
app/Policies         ServiceOrder, Device, ServiceImage
app/Services         ServiceOrderService, PaymentService, TrackingService, TicketNumberService, ImageService, ReportService
app/Http/Middleware  EnsureRole, EnsureAccountActive, SecurityHeaders, SanitizeInput
app/Http/Controllers Auth (Breeze) · Customer · Admin · Technician · Owner · Api
resources/views      layouts, components, partials, per-role views
routes/web.php, routes/api.php
database/migrations, database/seeders (master + akun + data demo)
```
