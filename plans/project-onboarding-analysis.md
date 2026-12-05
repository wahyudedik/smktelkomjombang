# Project Onboarding Analysis — SMK Telekomunikasi Darul Ulum

> Dokumen hasil verifikasi langsung terhadap kode di `e:/PROJEKU/telkom` (read-only).
> Tujuan: memverifikasi dan melengkapi gambaran yang ada di [`AGENTS.md`](AGENTS.md), bukan menyalinnya.
> Basis verifikasi: pembacaan `composer.json`, `package.json`, `bootstrap/app.php`, `routes/*`, `app/**`, `config/**`, `database/**`, `resources/views/**`, `tests/**`, `phpunit.xml`, `.env.example`.
> Setiap item yang tidak dapat dipastikan dari kode ditandai **belum terverifikasi**.
>
> ⚠️ **PENTING — Angka di badan analisis ini sudah sebagian USANG.** Isi §1–§14 dipertahankan apa adanya sebagai rekam jejak. Untuk angka & status terkini, **selalu rujuk bagian [`## Pembaruan: Siklus Perbaikan (Desember 2026)`](#pembaruan-siklus-perbaikan-desember-2026) di akhir dokumen** (62 controller konkret, **508 route**, `routes/web.php` 29 baris, 17 service class, **14 factory**, baseline test **1 failed / 436 passed / 1 skipped** / 1594 assertions, **13 bug pre-existing diperbaiki**, **0 bug terbuka**). Angka 492 route / 1495 assertions / 16 service class di bawah adalah kondisi **sebelum** enhancement modul surat FASE 1–4 (2026-12-05).

---

## 1. Ringkasan Eksekutif

Proyek ini adalah aplikasi monolit Laravel 12 (PHP >= 8.2) untuk SMK Telekomunikasi Darul Ulum yang menggabungkan landing page multi-tema, CMS halaman/berita, modul akademik (siswa, guru, kelas, jurusan, jadwal), absensi berbasis ZKTeco **iClock/ADMS via HTTP** (tanpa socket TCP 4370), OSIS voting, sarpras, e-surat, e-lulus, Instagram feed, dan push notification dalam satu basis kode. Arsitektur paling khas adalah **theme system berbasis konvensi**: satu `LandingController` generik, registry `config/themes.php`, config per tema di `config/themes/{theme}.php`, override dari tabel `theme_settings`, dan resolusi view `{base}-{theme}.blade.php` ([`app/Helpers/ThemeHelper.php`](app/Helpers/ThemeHelper.php), [`config/themes.php`](config/themes.php)). Keamanan sudah berlapis: middleware [`SecurityHeaders`](app/Http/Middleware/SecurityHeaders.php), [`ContentSanitizer`](app/Services/ContentSanitizer.php) yang dipakai di 13 controller, dan 9 named rate limiter di [`AppServiceProvider`](app/Providers/AppServiceProvider.php). Skala nyata kode: **65 controller konkret, 46 model, 88 migration, 16 artisan command, 10 service, 6 middleware, 3 provider, 48 file test**. Sejumlah drift terhadap `AGENTS.md` dan `ROADMAP.md` ditemukan (angka dokumen usang, tier fallback gambar yang sudah mati, duplikasi config default theme, mismatch default `.env.example` vs `config/attendance.php`, serta controller/model yatim) dan dirangkum di bagian 12.

---

## 2. Tech Stack Terverifikasi

Sumber: [`composer.json`](composer.json), [`package.json`](package.json), [`phpunit.xml`](phpunit.xml).

### Backend

| Komponen | Versi / Keterangan | Bukti |
| --- | --- | --- |
| PHP | `^8.2` | [`composer.json`](composer.json:12) |
| Laravel Framework | `^12.0` | [`composer.json`](composer.json:15) |
| laravel/tinker | `^2.10.1` | [`composer.json`](composer.json:18) |
| spatie/laravel-permission | `^6.21` | [`composer.json`](composer.json:19) |
| maatwebsite/excel | `^3.1` | [`composer.json`](composer.json:16) |
| barryvdh/laravel-dompdf | `^3.1` | [`composer.json`](composer.json:13) |
| milon/barcode | `^12.0` | [`composer.json`](composer.json:17) |
| minishlink/web-push | `^9.0` | [`composer.json`](composer.json:14) |
| laravel/breeze (dev) | `^2.3` | [`composer.json`](composer.json:24) |
| laravel/pint (dev) | `^1.13` | [`composer.json`](composer.json:27) |
| phpunit/phpunit (dev) | `^11.5.3` | [`composer.json`](composer.json:30) |
| laravel/pail (dev) | `^1.2.2` | [`composer.json`](composer.json:25) |
| barryvdh/laravel-debugbar (dev) | `^3.16` | [`composer.json`](composer.json:22) |

Autoload `files` yang wajib ada (fungsi global): `app/Helpers/helpers.php`, `app/Helpers/i18n.php`, `app/Helpers/ThemeHelper.php`, `app/Helpers/AttendanceHelper.php` ([`composer.json`](composer.json:38-43)).

### Frontend

| Komponen | Versi / Keterangan | Bukti |
| --- | --- | --- |
| Vite | `^7.0.4` + `laravel-vite-plugin ^2.0.0` | [`package.json`](package.json:9-22) |
| Tailwind CSS | `^3.1.0` **plus** `@tailwindcss/vite ^4.0.0` | [`package.json`](package.json:20) |
| Alpine.js | `^3.4.2` + `@alpinejs/collapse ^3.15.12` | [`package.json`](package.json:10-13) |
| SweetAlert2 | `^11.26.3` | [`package.json`](package.json:24) |
| axios / postcss / autoprefixer | `^1.11.0` / `^8.4.31` / `^10.4.2` | [`package.json`](package.json:9-22) |
| puppeteer (dev) | `^25.12.0` | [`package.json`](package.json:17) |
| concurrently (dev) | `^9.0.1` | [`package.json`](package.json:14) |

Landing page memakai aset statis lokal per tema (`public/assets_telkom/`, `public/assets_maudu/`) berisi jQuery, Owl Carousel, WOW.js, dan plugin lain — bukan bundel Vite. Jadi Vite/Tailwind terutama untuk area admin.

> **Catatan drift**: `tailwindcss ^3.1.0` dipasang bersama `@tailwindcss/vite ^4.0.0`. Ini kombinasi mayor yang berbeda dan perlu dikonfirmasi apakah `tailwind.config.js` masih dipakai atau sudah migrasi ke CSS-first config v4 — **belum terverifikasi**.

### Runtime / Environment

| Variabel | Nilai default di `.env.example` | Bukti |
| --- | --- | --- |
| `DEFAULT_THEME` | `telkom` | [`.env.example`](.env.example) |
| `DB_CONNECTION` | `mysql` (database `telkom_db`) | [`.env.example`](.env.example) |
| Session / Queue / Cache driver | `database` | [`.env.example`](.env.example) |
| Timezone / Locale / Currency | `Asia/Jakarta` / `id` / `IDR` | [`.env.example`](.env.example) |

Test environment: `APP_ENV=testing`, SQLite `:memory:`, cache/mail/session `array`, queue `sync` ([`phpunit.xml`](phpunit.xml)).

---

## 3. Peta Direktori & Tanggung Jawab

```
e:/PROJEKU/telkom
├── app/
│   ├── Http/Controllers/        65 controller konkret  → orkestrasi request, tipis-sedang (beberapa gemuk)
│   ├── Http/Middleware/          6 middleware          → security headers, locale, timezone, role/permission, verified
│   ├── Models/                  46 model Eloquent      → domain data + relasi
│   ├── Services/                10 service             → integrasi & logic berat (Instagram, ZKTeco, sanitizer, export, webpush)
│   ├── Helpers/                  6 helper (global fn)  → theme, role, notifikasi, absensi, i18n, general
│   ├── Console/Commands/        16 command             → absensi, instagram, theme, VAPID, sarpras
│   ├── Providers/                3 provider            → App, Auth, Menu (View::share menu)
│   ├── Observers/                2                     → UserObserver, AttendanceIdentityObserver
│   ├── Policies/                18                     → otorisasi per model
│   ├── Jobs/                     5                     → bulk email, excel export/import, notifikasi
│   ├── Exports/                 11                     → Excel export per modul
│   ├── Imports/                 11                     → Excel import per modul
│   ├── Notifications/            3                     → attendance, email verification, system
│   ├── Traits/                   3                     → AttendanceAuthorization, Auditable, ExportableTrait
│   └── View/Components/          4                     → AppLayout, GuestLayout, GuestBookLayout, LandingLayout
├── routes/                      → web.php (monolit), auth.php, console.php  (TIDAK ada api.php)
├── config/                      → themes.php + themes/{telkom,maudu}.php, attendance.php, app.php
├── database/migrations/        88 file
├── database/seeders/           26 seeder
├── resources/views/            → landing per tema, admin, public per domain, components per tema
├── public/                     → assets_telkom/, assets_maudu/, sw.js, manifest.json
├── tests/                     48 file saat itu (Feature 40 + Feature/Auth 6 + Unit 2); kini 51 file setelah 3 test surat baru
├── plans/                     23 dokumen plan/analisis
└── docs/                       8 dokumen setup/deployment
```

Tanggung jawab per lapisan:

- **Controller** tidak menyimpan logic integrasi; integrasi ada di `app/Services/`. Namun beberapa controller tetap gemuk (lihat bagian 12).
- **Service** tunggal untuk tiap integrasi eksternal + utilitas lintas modul ([`ContentSanitizer`](app/Services/ContentSanitizer.php), [`AttendanceExportService`](app/Services/AttendanceExportService.php), [`StaticPageGenerator`](app/Services/StaticPageGenerator.php), [`InstagramService`](app/Services/InstagramService.php), [`WebPushService`](app/Services/WebPushService.php)).
- **Helper global** dipakai langsung di Blade (`theme_config()`, `resolve_theme_url()`, `theme_image()`), sehingga logic theme bocor ke view layer secara sengaja.

---

## 4. Inventarisasi Modul

| Modul | Controller | Model terkait | View utama | Route prefix | Catatan |
| --- | --- | --- | --- | --- | --- |
| Landing page | [`LandingController`](app/Http/Controllers/LandingController.php) | Page, Testimonial, Partner, Events, InstagramSetting, Siswa, Kelulusan | `telkom.blade.php`, `maudu.blade.php` | `/`, `/telkom`, `/maudu`, `/theme/{theme}` | Generik; `buildData()` meng-cache hitungan siswa/kelulusan 86400s ([`LandingController.php`](app/Http/Controllers/LandingController.php:84-108)) |
| Berita (CMS publik) | [`BeritaController`](app/Http/Controllers/BeritaController.php) | Page, PageCategory | `berita/public/{index,show}` + varian `-maudu` | `/berita` | Pakai `theme_view()` |
| Halaman statis | [`PageController`](app/Http/Controllers/PageController.php), [`PageManagementController`](app/Http/Controllers/PageManagementController.php) | Page, PageVersion, PageCategory | `pages/public/*`, `pages/admin/*` | `/pages`, `admin/pages` | `PageManagementController` **tidak terdaftar di routes** |
| Kategori halaman | [`PageCategoryController`](app/Http/Controllers/PageCategoryController.php) | PageCategory | `pages/*` | — | **Tidak ada route** — kandidat dead code |
| Dashboard admin | [`DashboardController`](app/Http/Controllers/DashboardController.php) | Siswa, Guru, Attendance, Letter | `dashboards/admin/*` | `/admin`, `/admin/dashboard` | — |
| Siswa | [`SiswaController`](app/Http/Controllers/SiswaController.php) | Siswa, Kelas, Jurusan | `siswa/*` | `admin/siswa` | CRUD + import/export (`throttle:10,1`) |
| Guru | [`GuruController`](app/Http/Controllers/GuruController.php) | Guru, MataPelajaran | `guru/*` | `admin/guru` | CRUD + import/export |
| Kelas / Jurusan / Mapel | (dikelola via Siswa/Guru + seeder) | Kelas, MataPelajaran | `siswa/*`, `guru/*` | — | Model `Jurusan` & `Ekstrakurikuler` **tidak ada** walau tabelnya ada |
| Jadwal pelajaran | [`JadwalPelajaranController`](app/Http/Controllers/JadwalPelajaranController.php) | JadwalPelajaran, Kelas, MataPelajaran | `jadwal-pelajaran/*` | `admin/jadwal-pelajaran`, `/jadwal-pelajaran` | Ada view kalender; akses siswa |
| Absensi (admin) | [`AttendanceController`](app/Http/Controllers/AttendanceController.php), [`AttendanceDeviceController`](app/Http/Controllers/AttendanceDeviceController.php) | Attendance, AttendanceLog, AttendanceDevice, AttendanceIdentity, AttendanceSetting | `attendance/{index,logs,devices,mapping,settings}` | `admin/absensi` | Role `guru | admin | superadmin` |
| Absensi (publik) | [`PublicAttendanceController`](app/Http/Controllers/PublicAttendanceController.php) | AttendanceIdentity, AttendanceLog | `attendance/public/check` | `/absensi/saya` | Session-bound setelah PIN valid; PIN tidak dikirim balik ([`PublicAttendanceController.php`](app/Http/Controllers/PublicAttendanceController.php:34-118)) |
| Absensi report | [`AttendanceReportController`](app/Http/Controllers/AttendanceReportController.php) | Attendance, AttendanceExcuse | `attendance/report/{daily,weekly,monthly,user-detail,latecomers}` | `admin/absensi/reports` | — |
| Izin/sakit/alpha | [`AttendanceExcuseController`](app/Http/Controllers/AttendanceExcuseController.php) | AttendanceExcuse | `attendance/excuses/*` | `admin/absensi/excuses` | Approve/reject `throttle:20,1` |
| Biometric enrollment | [`BiometricEnrollmentController`](app/Http/Controllers/BiometricEnrollmentController.php) | AttendanceDevice, AttendanceCommand | `attendance/biometric/*` | `admin/absensi/biometric` | ADMS command, **tanpa socket 4370** |
| iClock ingest | [`IClockController`](app/Http/Controllers/IClockController.php) | AttendanceLog, AttendanceDevice | — (JSON) | `/iclock/*` | `throttle:device-api` |
| OSIS (admin) | [`OSISController`](app/Http/Controllers/OSISController.php) | OsisElection, Calon, Pemilih, Voting | `osis/*` | `admin/osis`, `admin/osis/elections` | ± 60 route, controller sangat gemuk |
| OSIS (voting siswa) | [`OsisVotingController`](app/Http/Controllers/OsisVotingController.php) | Voting, Calon, Pemilih | `osis/*` | `/osis` (public + auth) | `throttle:voting`, `throttle:osis-public` |
| E-Lulus | [`KelulusanController`](app/Http/Controllers/KelulusanController.php) | Kelulusan, Siswa | `lulus/*`, `public/elulus/check{-maudu}` | `/check-graduation`, `admin/lulus` | Permission-scoped, `throttle:10,1` |
| Sarpras | [`SarprasController`](app/Http/Controllers/SarprasController.php), [`SaranaController`](app/Http/Controllers/SaranaController.php) | Barang, KategoriSarpras, Ruang, Maintenance, Sarana | `sarpras/*` | `admin/sarpras` | `SarprasController` ± 1332 baris |
| E-Surat | [`LetterInController`](app/Http/Controllers/LetterInController.php), [`LetterOutController`](app/Http/Controllers/LetterOutController.php) | Letter, LetterFormat, LetterFormatSegment, LetterCounter, LetterActivityLog | `surat/*` | `admin/surat` | PDF via dompdf, `throttle:20,1` |
| Buku tamu | [`GuestBookController`](app/Http/Controllers/GuestBookController.php) | GuestBook | `guest-book/*` | `guest-book` (publik), `admin/buku-tamu` | Publik `throttle:5,1` |
| Instagram | [`InstagramController`](app/Http/Controllers/InstagramController.php) | InstagramSetting | `instagram/{activities,activities-maudu,analytics}` | `/kegiatan`, `admin/instagram` | Webhook `throttle:webhook`, CSRF except |
| Events / Kegiatan | [`EventController`](app/Http/Controllers/EventController.php) | Events | `events/*` | `admin/events` | Sanitize `description` |
| Testimoni | [`TestimonialController`](app/Http/Controllers/TestimonialController.php) | Testimonial, TestimonialLink | `testimonials/*` | `admin/testimonials`, publik | `throttle:5,1` |
| Partner | [`PartnerController`](app/Http/Controllers/PartnerController.php) | Partner | `partners/*` | `admin/partners` | Fallback logo di `LandingController::getPartners()` |
| Pengaturan umum | [`SettingsController`](app/Http/Controllers/SettingsController.php) | User | `settings/*` | `admin/settings` | Permission `settings.*` |
| Theme settings | [`ThemeSettingController`](app/Http/Controllers/ThemeSettingController.php) | ThemeSetting | `settings/theme*` | `admin/themes` | preview/clone/import/export/compare/analytics |
| Notifikasi | [`NotificationController`](app/Http/Controllers/NotificationController.php) | NotificationHistory, PushSubscription | `notifications/*` | `admin/notifications` | Web Push VAPID |
| Push subscription | [`PushSubscriptionController`](app/Http/Controllers/PushSubscriptionController.php) | PushSubscription | — | `/push` | `throttle:30,1` |
| Role & permission | [`RoleManagementController`](app/Http/Controllers/RoleManagementController.php), [`PermissionController`](app/Http/Controllers/PermissionController.php) | Role, Permission, ModuleAccess | `role-management/*`, `permissions/*` | `admin/roles`, `admin/permissions` | Superadmin only untuk sebagian |
| Superadmin / user | [`SuperadminController`](app/Http/Controllers/SuperadminController.php), [`UserManagementController`](app/Http/Controllers/UserManagementController.php) | User, UserImport, AsyncJob | `superadmin/*` | `admin/superadmin` | Import via queue |
| Audit log | [`AuditLogController`](app/Http/Controllers/AuditLogController.php) | AuditLog | `audit-logs/*` | `admin/audit-logs` | Trait `Auditable` |
| Log & health | [`LogMonitoringController`](app/Http/Controllers/LogMonitoringController.php), [`SystemHealthController`](app/Http/Controllers/SystemHealthController.php) | — | `log-monitoring/*`, `system/*` | `admin/logs`, `admin/system-health` | — |
| Auth (Breeze) | `app/Http/Controllers/Auth/*` (11) | User | `auth/*` | `/login`, `/password/*`, `/verify-email` | Route register **dikomentari** |

> Controller yang ada file tapi **tidak punya route**: [`PageManagementController`](app/Http/Controllers/PageManagementController.php), [`PageCategoryController`](app/Http/Controllers/PageCategoryController.php), `Auth/RegisterController`, `Auth/RegisteredUserController`. Lihat bagian 12.

---

## 5. Arsitektur Theme System

### 5.1 Alur resolusi (terverifikasi dari kode)

```mermaid
flowchart TD
    A[Request masuk] --> B{Apakah config app.theme_override di-set}
    B -- Ya, mis. route /telkom /maudu /theme/slug --> C[Gunakan theme_override]
    B -- Tidak --> D[config app.default_theme dari env DEFAULT_THEME]
    C --> E[current_theme]
    D --> E
    E --> F[theme_config key]
    F --> G[Cache theme_settings_THEME 3600s]
    G --> H[DB theme_settings deep-merge di atas config themes.THEME]
    H --> I[Fallback default parameter]
    E --> J[theme_view base]
    J --> K{Cari base-THEME.blade.php}
    K -- Ada --> L[Render override tema]
    K -- Tidak --> M[Render base.blade.php]
    E --> N[theme_image key]
    N --> O[Tier 1 theme_settings]
    O --> P[Tier 2 cache site_setting_KEY]
    P --> Q[Tier 3 registry defaults]
    Q --> R[Tier 4 hardcoded default]
```

### 5.2 Tema terdaftar (`config/themes.php`)

| Key | Nama | Tipe | View landing | Layout | Assets | Warna primer/sekunder |
| --- | --- | --- | --- | --- | --- | --- |
| `telkom` | SMK Telekomunikasi Darul Ulum | SMK | `telkom` | `layouts.telkom` | `assets_telkom` | `#00529C` / `#003366` |
| `maudu` | MA Unggulan Darul Ulum Rejoso | MA | `maudu` | `layouts.maudu` | `assets_maudu` | `#1a5632` / `#0d3d21` |

Hanya **2 tema** aktif. Template komentar `smk_xyz` tersedia di [`config/themes.php`](config/themes.php) sebagai contoh penambahan tema.

### 5.3 Mekanisme kunci

- `theme_config($key, $default)`: cache `theme_settings_{theme}` TTL 3600s, hasil `ThemeSetting::getThemeConfig` di-*deep merge* di atas `config("themes.{$theme}")`; array asosiatif di-merge, list numerik diganti total ([`app/Helpers/ThemeHelper.php`](app/Helpers/ThemeHelper.php:34-75)).
- `current_theme()`: `config('app.theme_override')` bila ada di `available_themes()`, jika tidak `config('app.default_theme')` ([`app/Helpers/ThemeHelper.php`](app/Helpers/ThemeHelper.php:107-116)).
- `theme_view($base, $overrides)`: cek override eksplisit → cek file `{base}-{theme}` → fallback base.
- `resolve_theme_url()`: mendukung sintaks `route:nama` dengan parameter dipisah `|` (disarankan) atau `,` (legacy) ([`app/Helpers/ThemeHelper.php`](app/Helpers/ThemeHelper.php:281-308)).
- Route `/theme/{theme}` memvalidasi `available_themes()` sebelum men-set `app.theme_override` ([`routes/web.php`](routes/web.php)).
- Landing view di-render dinamis: `view($theme, ...)` dari [`LandingController::index()`](app/Http/Controllers/LandingController.php:25-36), bukan mapping hardcoded.
- `MenuServiceProvider` + seeder `Menu` + `SeedThemeMenus` command menyediakan fallback menu berbasis DB.

### 5.4 Override view yang benar-benar ada di repo

| Base | Override tema | Status |
| --- | --- | --- |
| `berita/public/index` | `berita/public/index-maudu.blade.php` | Ada |
| `berita/public/show` | `berita/public/show-maudu.blade.php` | Ada |
| `pages/public/index` | `pages/public/index-maudu.blade.php` | Ada |
| `pages/public/show` | `pages/public/show-maudu.blade.php` | Ada |
| `public/elulus/check` | `public/elulus/check-maudu.blade.php` | Ada |
| `instagram/activities` | `instagram/activities-maudu.blade.php` | Ada |
| `pages/public/index` (telkom) | `index-telkom.blade.php` | **Tidak ada** (hanya fallback default) |

---

## 6. Security & Performance

### 6.1 Named rate limiter (terverifikasi di [`AppServiceProvider`](app/Providers/AppServiceProvider.php:34-85))

| Nama limiter | Batas | Basis key |
| --- | --- | --- |
| `api` | 60/menit | IP |
| `webhook` | 120/menit | IP |
| `device-api` | 120/menit | IP |
| `voting` | 5/menit | user id atau IP |
| `bulk` | 5/menit | user id atau IP |
| `email-verify` | 3/menit | IP |
| `osis-public` | 10/menit | IP |
| `login` | 120/menit per IP **dan** 10/menit per email | key `login-ip\|<ip>` + `login-email\|<email>` |
| `attendance-pin` | 5/menit per IP **dan** 10/menit per PIN (SHA-256) | `attendance-pin-attempt\|...` |

Rate limit inline (di route) yang terverifikasi: `throttle:5,1` (invite user, test connection Instagram/biometric, guest book, sync-all), `throttle:10,1` (import/export & store surat), `throttle:20,1` (approve/reject excuse, store surat), `throttle:30,1` (upload gambar, push subscribe), `throttle:3,1` (password reset), `throttle:6,1` (verifikasi email).

### 6.2 Security headers ([`app/Http/Middleware/SecurityHeaders.php`](app/Http/Middleware/SecurityHeaders.php))

- `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `X-XSS-Protection: 1; mode=block`.
- `Referrer-Policy: strict-origin-when-cross-origin`.
- `Permissions-Policy`: camera, microphone, geolocation, payment, usb, magnetometer, gyroscope, accelerometer dinonaktifkan.
- CSP hanya di non-local/non-development: `default-src 'self'`; `script-src` memuat `'unsafe-inline'` dan `'unsafe-eval'` + CDN (cdnjs, jsdelivr, fonts.bunny.net, code.jquery.com, quill, ckeditor); `frame-ancestors 'none'`; `base-uri 'self'`; `form-action 'self'`.
- HSTS `max-age=31536000; includeSubDomains` hanya saat request secure.
- `X-Permitted-Cross-Domain-Policies: none`; `Cache-Control: no-store` untuk `text/html`.
- Skip: response JSON, path `api/*`, `instagram/*`, `iclock/*`, dan konten biner (pdf, zip, image, csv).

### 6.3 Sanitasi konten ([`app/Services/ContentSanitizer.php`](app/Services/ContentSanitizer.php:13-292))

Pipeline 8 langkah: decode entity → strip komentar → strip tag/atribut di luar whitelist → sanitize URL → sandbox iframe → hapus event handler. `iframe` **tidak** diizinkan kecuali opsi `allow_iframes`. Dipakai di **13 controller**: Berita, Siswa, Settings, Sarpras, Page, LetterOut, LetterIn, Kelulusan, Guru, GuestBook, Event, Testimonial, dan pengelolaan halaman lain. Varian: `sanitize()`, `sanitizeSimple()`, `sanitizeText()`.

### 6.4 CSRF & middleware global ([`bootstrap/app.php`](bootstrap/app.php))

- Global append: `SetLocale`, `SetTimezone`, `SecurityHeaders`.
- CSRF except: `instagram/webhook`, `iclock/cdata` (endpoint mesin).
- Alias: `role`, `permission`, `verified.email`, `throttle`.
- Health endpoint `/up` didaftarkan via `withRouting(health: '/up')`.

### 6.5 Performance

- Cache: `theme_settings_{theme}` 3600s; landing counters (`landing_siswa_count`, `landing_kelulusan_percentage`) 86400s; `landing_testimonials`; menu & site settings ter-cache.
- Index DB: `2025_11_04_050000_add_performance_indexes`, `2026_07_13_010000_add_additional_performance_indexes`.
- Async heavy work: `AsyncJob` + queue jobs (`ImportUsersJob`, `ProcessExcelImportJob`, `GenerateExcelExportJob`, `SendNotificationJob`, `BulkEmailJob`).
- Asset strategy: CSS/JS landing dimuat langsung dari `public/assets_{theme}` (tanpa build step).

---

## 7. Modul Absensi (ZKTeco iClock)

### 7.1 Alur perangkat → database

```mermaid
sequenceDiagram
    participant Device as Mesin ZKTeco
    participant IClock as Endpoint /iclock
    participant Ingest as IClockIngestService
    participant Parser as IClockPayloadParser
    participant DB as MySQL
    Device->>IClock: POST /iclock/cdata dengan payload absensi
    IClock->>Ingest: ingest serialNumber payload ip
    Ingest->>Parser: parse baris tab-separated
    Parser-->>Ingest: PIN waktu status
    Ingest->>DB: firstOrCreate AttendanceDevice lalu AttendanceLog dalam transaksi
    Ingest->>DB: touchDevice last_seen_at
    Device->>IClock: GET /iclock/getrequest
    IClock-->>Device: daftar command ADMS dari IClockCommandQueue
    Device->>IClock: POST /iclock/devicecmd
```

Terverifikasi di [`IClockIngestService`](app/Services/ZKTeco/IClockIngestService.php:19-135) dan [`routes/web.php`](routes/web.php). Tidak ada koneksi TCP ke port 4370 — hanya komentar penanda bahwa jalur itu dipensiunkan ([`BiometricEnrollmentService.php`](app/Services/ZKTeco/BiometricEnrollmentService.php:15-16), [`BiometricEnrollmentController.php`](app/Http/Controllers/BiometricEnrollmentController.php:205-207)). Health-check perangkat memakai `last_seen_at`.

### 7.2 Konfigurasi terpusat ([`config/attendance.php`](config/attendance.php))

| Key | Default di config | Catatan |
| --- | --- | --- |
| `iclock_secret` | dari env | Token endpoint iClock |
| `require_user_identity` | `true` | `.env.example` mengeset `false` → mismatch |
| `require_user_verified` | `false` | konsisten dengan `.env.example` |
| `sync_enabled` / `sync_interval` / `sync_batch_size` | `true` / 5 / 100 | Sinkronisasi berkala |
| `work_hours` / `late_threshold` / `late_grace_minutes` | `07:00-15:00` / `07:30` / `0` | Dasar status terlambat |
| `alpha_mark_time` | `23:00` | Sama dengan jadwal command |
| `overtime_enabled` / `overtime_start` / `overtime_rate_per_hour` | `false` / `16:00` / `0` | Fitur lembur opsional |
| `export_format` / `export_logo` / `export_institution` | `xlsx` / (path) / `SMK Telekomunikasi Darul Ulum` | Export |
| `notify.*` | enabled `true`, summary `16:00`, alpha `23:00`, late/alpha `true`, target `admin` | Notifikasi |
| `report.*` | hari kerja 6/minggu, 25/bulan, foto & chart aktif, format `d/m/Y`, `H:i` | Report |
| `biometric_mode` / `multi_template` | `fingerprint` / `true` | Enrollment |
| `cleanup_enabled` / `cleanup_retention_days` | `true` / `365` | `.env.example` mengeset `false` → mismatch |

### 7.3 Command absensi (dari [`app/Console/Commands`](app/Console/Commands))

`AttendanceSync`, `MarkAlphaCommand`, `AttendanceNotifyCommand`, `AttendanceCleanupCommand`, `AttendanceBackfillOvertime`, `AutoMapIdentitiesCommand`, `LinkSiswaUsers`, `OsisElectionCommand`, `SeedThemeMenus`, `SyncThemeSettings`, `SeedThemeMenus`, `InstagramSyncPosts`, `RefreshInstagramToken`, `SendSarprasNotifications`, `GenerateVapidKeys`, `CleanupMultipleRoles`, `FixUserRoles` (total 16 file).

### 7.4 Scheduler ([`routes/console.php`](routes/console.php))

| Jadwal | Tugas |
| --- | --- |
| tiap 5 menit | `instagram:sync`, `attendance:sync` |
| tiap 10 menit | closure `iclock-command-queue-recovery` → `IClockCommandQueue::recoverStaleCommands(60)` |
| tiap jam 08:00-17:00 | `attendance:notify --excuse` |
| harian 02:00 | `attendance:cleanup`, `instagram:refresh-token` (bulanan tgl 1) |
| harian 03:00 | closure `cleanup-old-jobs` (AsyncJob > 7 hari + file) |
| harian 08:00 | `sarpras:send-notifications --daily` |
| harian 16:00 | `attendance:notify --summary` (nilai dari `config('attendance.notify.daily_summary_time')`) |
| harian 23:00 | `attendance:mark-alpha` |

### 7.5 Absensi swalayan publik

[`PublicAttendanceController`](app/Http/Controllers/PublicAttendanceController.php) menyimpan identitas di session setelah PIN valid; PIN tidak pernah dikirim balik ke view. Ada `pinFailCacheKey()`, `lockoutCacheKey()`, `lockoutMessage()` untuk lockout sementara setelah 10 kegagalan ([`PublicAttendanceController.php`](app/Http/Controllers/PublicAttendanceController.php:178-197)).

---

## 8. Database

### 8.1 Pengelompokan migration (88 file)

| Domain | Jumlah (perkiraan blok) | Contoh file |
| --- | --- | --- |
| Baseline framework | 3 | `users`, `cache`, `jobs` |
| RBAC & audit | 6 | `role_permissions`, `module_access`, `audit_logs` |
| CMS (pages) | 5 | `add_menu_fields_to_pages`, `add_theme_to_pages`, `add_views_count` |
| Akademik | 7 | `kelas`, `jurusan`, `ekstrakurikuler`, `mata_pelajaran`, `jadwal_pelajaran` |
| OSIS | 8+ | `calons`, `pemilihs`, `votings`, `osis_elections` + alter gender/user/election |
| Kelulusan | 3 | `kelulusans` + tracking + tahun_ajaran/status |
| Sarpras | 7 | `kategori_sarpras`, `ruang`, `barang`, `maintenance`, `sarana`, `sarana_barang`, barcode |
| Instagram | 3 | `instagram_settings` + platform API + webhook token |
| Notification | 3 | `notifications`, `notification_history`, `notification_preferences` |
| Testimoni | 2 | `testimonials`, `testimonial_links` |
| Surat | 1 | `2026_02_03_000000_create_surat_tables` |
| Absensi | 6 | `create_attendance_tables`, `attendance_commands`, `attendance_settings`, `attendance_excuses`, `add_retry_count`, `add_overtime_minutes` |
| Theme | 3 | `theme_settings`, `theme_analytics`, `migrate_landing_page_settings_to_theme_settings` |
| Guest book | 4 | tabel buku tamu + alter |
| Async job / import | 2 | `async_jobs`, `user_import` |
| Partner / events / i18n / perf index | 6 | `partners` + alter, `events`, `i18n_fields`, 2 index migration |

> Angka "jumlah" adalah perkiraan pengelompokan dari daftar nama file; jumlah total file migration **88** adalah hasil hitung langsung direktori. Rincian per file tunggal **belum terverifikasi** semua isinya satu per satu.

### 8.2 Seeder (26)

`Database`, `Role`, `Permission`, `RolePermission`, `AssignRoles`, `User`, `Siswa`, `Guru`, `MataPelajaran`, `Menu`, `Page`, `Berita`, `Event`, `Partner`, `TestimonialLinksPermission`, `Letter`, `Kelulusan`, `OSIS`, `Sarpras`, `Attendance`, `AttendanceSetting`, `ThemeSettings`, `Notification`, `DataManagement`, `BeritaPermission`, `EventPermission`.

### 8.3 Model penting & relasi

- **User** → punya role/permission Spatie, `AttendanceIdentity`, `PushSubscription`; diobservasi [`UserObserver`](app/Observers/UserObserver.php).
- **AttendanceIdentity** ↔ **AttendanceLog** (1:N), **AttendanceDevice** dan **AttendanceCommand** untuk ADMS; diobservasi [`AttendanceIdentityObserver`](app/Observers/AttendanceIdentityObserver.php).
- **OsisElection** → **Calon**, **Pemilih**, **Voting** (voting terhubung ke siswa/pemilih + election).
- **Siswa** → `Kelas`, `Kelulusan`, dan user opsional (relasi via `linkSiswaUsers`).
- **Page** → **PageVersion**, **PageCategory** (versioning CMS).
- **Letter** → **LetterFormat** → **LetterFormatSegment**, **LetterCounter**, **LetterActivityLog**.
- **ThemeSetting** dipakai lintas tema dengan key per tema.
- **AsyncJob** menampung pekerjaan berat lintas modul.

Model **tidak ada** padahal tabel ada: `jurusan`, `ekstrakurikuler`, `theme_analytics` (tabel `theme_analytics` hanya diakses via query/DB, bukan Eloquent).

---

## 9. Routing

- File route: [`routes/web.php`](routes/web.php) (1022 baris), [`routes/auth.php`](routes/auth.php), [`routes/console.php`](routes/console.php). **Tidak ada `routes/api.php`** dan tidak didaftarkan di [`bootstrap/app.php`](bootstrap/app.php).
- Semua route aplikasi memakai stack `web`; middleware umum: `auth`, `verified`, `role:*`, `permission:*`, `throttle:*`.
- Grup besar: landing/publik, autentikasi (Breeze), absensi admin+publik, iClock, OSIS (admin + voting), sarpras, surat, buku tamu, CMS pages/berita, pengaturan & tema, notifikasi, superadmin/role, audit & monitoring.
- Jumlah deklarasi route: **belum terverifikasi presisi** — pencarian `Route::` menghasilkan 70 blok hasil gabungan pada `web.php` + `auth.php`, cukup untuk menyimpulkan "ratusan route" tetapi bukan hitungan final.
- Route legacy/aneh yang perlu perhatian:
  - `/welcome` berupa closure dengan query DB langsung (bukan controller) — [`routes/web.php`](routes/web.php).
  - `/seed-static-pages` berupa **GET** yang menulis data (dibatasi `role:superadmin`).
  - `/locale/{locale}`, `/currency/{currency}`, `/timezone` mengubah preferensi user dalam session.
  - Route `register` dikomentari pada web.php dan auth.php → fitur registrasi mandiri tidak aktif.
- Named route penting: `landing`, `landing.telkom`, `landing.maudu`, `landing.theme`, `berita.public.index`, `berita.public.show`, `pages.public.show`, `public.graduation.check`, `osis.*`, `admin.absensi.*`, `admin.themes.*`, `logout`, `logout.get`.

---

## 10. Daftar View per Domain & Pola Override

### 10.1 Root landing

- `resources/views/telkom.blade.php`, `resources/views/maudu.blade.php` — landing per tema (dirender dinamis oleh `LandingController`).
- `resources/views/welcome.blade.php`, `resources/views/offline.blade.php` — fallback & PWA offline.

### 10.2 Layout

`layouts/app.blade.php` (admin), `layouts/guest.blade.php` (auth), `layouts/guest-book.blade.php`, `layouts/landing.blade.php`, `layouts/telkom.blade.php`, `layouts/maudu.blade.php`, `layouts/navigation.blade.php`.

### 10.3 Komponen

- `components/telkom/*`, `components/maudu/*`, `components/landing/*`, `components/osis-public/layout`, `components/shared/*`.
- Blade class component di `app/View/Components/`: `AppLayout`, `GuestLayout`, `GuestBookLayout`, `LandingLayout`.

### 10.4 Domain view

| Domain | Direktori |
| --- | --- |
| Admin umum | `admin/`, `dashboards/admin/`, `settings/`, `system/`, `analytics/`, `audit-logs/`, `log-monitoring/`, `role-management/`, `permissions/`, `superadmin/` |
| Absensi | `attendance/{index,logs,devices,mapping,settings}`, `attendance/report/*`, `attendance/excuses/*`, `attendance/biometric/*`, `attendance/export/*`, `attendance/pdf/*`, `attendance/public/check`, `attendance/users/*` |
| Akademik | `siswa/`, `guru/`, `jadwal-pelajaran/`, `kelulusan/`, `lulus/` |
| OSIS | `osis/` (+ layout publik `components/osis-public`) |
| Sarpras | `sarpras/*` |
| Surat | `surat/*` (masuk/keluar/format) |
| Buku tamu | `guest-book/*` |
| CMS | `pages/{admin,create,edit,compare,versions,templates,public}`, `berita/{admin,public}`, `events/`, `testimonials/`, `instagram/` |
| Notifikasi | `notifications/{index,history,preferences}`, `emails/` |
| Auth & profil | `auth/`, `profile/`, `errors/`, `docs/` |
| Publik kelulusan | `public/elulus/check`, `public/result`, plus varian `-maudu` |

### 10.5 Pola override tema

Konvensi: `{path}/{base}-{theme}.blade.php` → fallback `{path}/{base}.blade.php`, diresolusi oleh `theme_view()` ([`ThemeHelper.php`](app/Helpers/ThemeHelper.php:239-257)). File override yang benar-benar ada: `berita/public/index-maudu.blade.php`, `berita/public/show-maudu.blade.php`, `pages/public/index-maudu.blade.php`, `pages/public/show-maudu.blade.php`, `public/elulus/check-maudu.blade.php`, `instagram/activities-maudu.blade.php`.

### 10.6 Assets

`public/assets_telkom/` (style.css/less, images, plugins jQuery/Owl/WOW) dan `public/assets_maudu/`. PWA: `public/sw.js`, `public/manifest.json`, `public/robots.txt`, `public/favicon.ico`.

---

## 11. Testing & Tooling

### 11.1 Status nyata

| Aspek | Kondisi terverifikasi |
| --- | --- |
| Jumlah file test | **48** — `tests/Feature` 40, `tests/Feature/Auth` 6, `tests/Unit` 2 |
| Framework | PHPUnit `^11.5.3`, `phpunit.xml` dengan suita Unit + Feature |
| Database test | SQLite `:memory:`, cache/mail/session `array`, queue `sync` |
| Coverage absensi | Kuat: `AttendanceIClockIngestTest`, `AttendanceOvertimePersistenceTest`, `AttendanceReportOvertimeTest`, `AttendanceStatusDisplayTest`, `BiometricEnrollmentWithoutSocketTest`, `PublicAttendanceSelfServiceTest` |
| Coverage landing/theme | `LandingControllerComprehensiveTest`, `LandingThemeOverrideTest`, `LandingCacheKeyTest`, `LandingBlogPaginationTest`, `TelkomLandingTest` |
| Coverage OSIS | 9 file (`OSISVotingFlow`, `OSISVotePersistence`, `PublicOsisVoting`, `GuruVotingAccess`, dll) |
| Coverage security | `SecurityTest`, `LoginRateLimitTest`, `RolePermissionTest` |
| Coverage lain | `GuestBook(Public)Test`, `KelulusanAccessFlowTest`, `LetterControllerTest`, `SarprasTest`, `UserImportQueueTest`, `SettingsControllerTest`, `PageControllerTest`, `DashboardControllerTest` |
| Command | `composer test` = `artisan config:clear` lalu `artisan test` ([`composer.json`](composer.json:71-74)) |
| Dev | `composer dev` menjalankan `serve`, `queue:listen`, `pail`, `npm run dev` paralel |
| Lint | `laravel/pint ^1.13` tersedia; **tidak ada skrip `pint`** di `composer.json` → dijalankan manual |
| Static analysis | Tidak ditemukan PHPStan/Psalm/Larastan di `composer.json` → **belum ada** |
| CI | Tidak ditemukan konfigurasi GitHub Actions/GitLab CI di root → **belum terverifikasi/tidak ada** |
| E2E | `puppeteer` ada di devDependencies tetapi tidak ada skrip test E2E yang terlihat |

**Penilaian jujur**: test suite cukup serius untuk modul absensi, voting, dan landing; namun tidak ada static analysis, tidak ada pipeline CI terlihat, dan modul besar (Sarpras, Surat) coverage-nya tipis dibanding ukuran controller.

### 11.2 Dokumentasi pendukung

- `AGENTS.md` (656 baris) — konteks AI, cukup akurat secara konsep.
- `README.md`, `ROADMAP.md`, `FEATURES.md` — narasi fitur + roadmap.
- `plans/` **23 dokumen**, `docs/` **8 dokumen** — inventaris satu baris:

**plans/**

| File | Isi (satu baris) |
| --- | --- |
| `architecture-analysis.md` | Analisis arsitektur aplikasi secara menyeluruh |
| `attendance-features-plan.md` | Rencana fitur absensi (excuse, notifikasi, report, config) |
| `audit-and-fix-modules.md` | Audit & perbaikan lintas modul |
| `buku-tamu-analysis.md` | Analisis modul buku tamu |
| `landing-page-settings-per-theme.md` | Rencana setting landing page per tema |
| `maudu-design-update.md` | Pembaruan desain tema MAUDU |
| `maudu-fixes-round2.md` | Perbaikan lanjutan tema MAUDU |
| `maudu-public-features-complete.md` | Fitur publik MAUDU (lengkap) |
| `menu-theme-integration-architecture.md` | Arsitektur integrasi menu & tema |
| `multi-theme-audit-and-fix.md` | Audit & perbaikan multi-tema |
| `multi-theme-settings.md` | Pengaturan multi-tema |
| `php-error-fix.md` | Perbaikan error PHP |
| `priority3-quality-ux.md` | Prioritas 3: kualitas & UX |
| `proyek-ringkasan.md` | Ringkasan proyek |
| `roadmap-2026.md` | Roadmap 2026 |
| `telkom-design-update.md` | Pembaruan desain tema telkom |
| `telkom-hero-slider-update.md` | Pembaruan hero slider telkom |
| `telkom-template-audit-2026-08-16.md` | Audit template telkom (tanggal tertentu) |
| `telkom-template-sync-plan.md` | Rencana sinkronisasi template telkom |
| `theme-settings-gap-analysis.md` | Analisis gap theme settings |
| `theme-switching-maudu.md` | Detail sistem theme switching (pra-refactor) |
| `theme-system-refactoring.md` | Refactoring theme system + panduan tambah tema |
| `vps-deployment-commands.md` | Perintah deployment VPS |

**docs/**

| File | Isi (satu baris) |
| --- | --- |
| `AAPANEL-MAUDU-SETUP.md` | Setup tema MAUDU di aaPanel |
| `CRON-SUPERVISOR-SETUP.md` | Konfigurasi cron & supervisor |
| `README.md` | Indeks dokumentasi |
| `SUMMARY-ZKTECO-FIX.md` | Ringkasan perbaikan integrasi ZKTeco |
| `VPS-DEPLOY.md` | Panduan deploy VPS |
| `ZKTECO-CORRECTIONS.md` | Koreksi implementasi ZKTeco |
| `ZKTECO-QUICK-FIX.md` | Perbaikan cepat ZKTeco |
| `ZKTECO-SETUP.md` | Setup integrasi ZKTeco |

---

## 12. Risiko, Technical Debt & Ketidaksesuaian dengan AGENTS.md

### 12.1 Drift dokumentasi vs kode (paling penting)

1. **Angka di `ROADMAP.md` usang.** Tabel Status Proyek ([`ROADMAP.md`](ROADMAP.md:10-20)) menyebut 47 controller, 41 model, 70+ migration, 822 baris route, 15 test. Aktual: **65 controller konkret, 46 model, 88 migration, 1022 baris `routes/web.php`, 48 file test**. `AGENTS.md` sendiri menyebut "47 controller", "41 model", "60+ migration" ([`AGENTS.md`](AGENTS.md:37), [`AGENTS.md`](AGENTS.md:48), [`AGENTS.md`](AGENTS.md:68)) → juga perlu dikoreksi ke angka nyata.
2. **Tier 2 `theme_image()` kemungkinan mati.** [`ThemeHelper.php`](app/Helpers/ThemeHelper.php:177-213) membaca `cache("site_setting_{key}")`, tetapi [`SettingsController.php`](app/Http/Controllers/SettingsController.php:390) menyatakan `cache('site_setting_*')` **sudah tidak diisi** karena data pindah ke `theme_settings`. Konsekuensi: fallback tier 2 tidak berfungsi, dan dokumentasi "4-tier" di `AGENTS.md` ([`AGENTS.md`](AGENTS.md:151-159)) hanya efektif 3 tier.
3. **Duplikasi konfigurasi default tema.** `config/themes.php:21` mendefinisikan `'default'` tetapi tidak dipakai; `current_theme()` membaca `config('app.default_theme')` dari [`config/app.php`](config/app.php:136). Dua sumber kebenaran untuk satu nilai.
4. **Mismatch default `.env.example` vs `config/attendance.php`.** `.env.example` mengeset `ATTENDANCE_REQUIRE_USER_IDENTITY=false` dan `ATTENDANCE_CLEANUP_ENABLED=false`, sedangkan `config/attendance.php` default `true` untuk keduanya. Perilaku berbeda antara instalasi baru vs tanpa `.env`.
5. **Config key yatim di `phpunit.xml`.** `ATTENDANCE_ICLOCK_ALLOW_NO_TOKEN=true` ([`phpunit.xml`](phpunit.xml:33)) tidak memiliki padanan di `config/attendance.php` (yang hanya punya `iclock_secret`). Apakah key ini benar-benar dipakai **belum terverifikasi** — jika tidak, test iClock berjalan dengan asumsi yang salah.
6. **Rate limiter `api` tanpa route API.** [`AppServiceProvider`](app/Providers/AppServiceProvider.php:34-85) mendefinisikan limiter `api` 60/menit, tetapi `routes/api.php` tidak ada dan tidak didaftarkan di [`bootstrap/app.php`](bootstrap/app.php). Limiter tidak terpakai.
7. **`AGENTS.md` menyebut layout `layouts/landing.blade.php` & `layouts/app.blade.php`** — keduanya benar ada, tetapi daftar di `AGENTS.md` tidak menyebut `layouts/guest-book.blade.php` dan `layouts/navigation.blade.php` yang juga dipakai.
8. **`AGENTS.md` menyebut komponen per tema `telkom/`, `maudu/`, `admin/`** — folder `components/admin/` **tidak ditemukan**; yang ada `components/shared/`, `components/landing/`, `components/osis-public/`, `components/telkom/`, `components/maudu/`.

### 12.2 Dead code / yatim

1. **Controller tanpa route**: [`PageManagementController`](app/Http/Controllers/PageManagementController.php), [`PageCategoryController`](app/Http/Controllers/PageCategoryController.php); `Auth/RegisterController` dan `Auth/RegisteredUserController` (route `register` dikomentari di [`routes/web.php`](routes/web.php) dan [`routes/auth.php`](routes/auth.php)).
2. **Model hilang untuk tabel yang ada**: `jurusan`, `ekstrakurikuler`, `theme_analytics`. Akses data kemungkinan lewat query builder — menyulitkan konsistensi relasi dan otorisasi.
3. **UserObserver** terdaftar di [`AppServiceProvider`](app/Providers/AppServiceProvider.php:28-85) namun isinya minimal/ kosong menurut pembacaan sebelumnya → perlu konfirmasi apakah memang intentional (**belum terverifikasi penuh**).

### 12.3 Arsitektur & maintainability

 1. **`routes/web.php` monolit 1022 baris** dengan ratusan deklarasi. Sulit di-review, rawan konflik, dan middleware per grup mudah tidak konsisten. Layak dipecah per domain (`routes/admin/*.php`, `routes/public/*.php`, `routes/api.php` bila perlu).
 2. **Controller gemuk**: `OSISController` ± 1186 baris dan `SarprasController` ± 1332 baris. Melanggar prinsip "service untuk logic kompleks" yang ditulis sendiri di `AGENTS.md`.
 3. **Route `/seed-static-pages` memakai GET untuk operasi tulis.** Meski dibatasi `role:superadmin`, pola ini rawan ter-trigger oleh prefetch/crawler. Seharusnya POST + CSRF.
 4. **`/welcome` masih closure dengan query DB langsung** — duplikasi logic `LandingController::buildData()`.
 5. **CSP lemah**: `script-src 'unsafe-inline'` dan `'unsafe-eval'` ([`SecurityHeaders.php`](app/Http/Middleware/SecurityHeaders.php:73-131)) mengurangi efektivitas mitigasi XSS, meski sanitizer sudah membantu di sisi server.
 6. **Kombinasi Tailwind v3 dependency + `@tailwindcss/vite` v4** di [`package.json`](package.json) berisiko membingungkan build; perlu dipastikan hanya satu jalur yang aktif.
 7. **Tidak ada static analysis maupun CI** yang terlihat → regresi hanya tertangkap lewat 48 test manual.

### 12.4 Hal yang justru sudah baik (agar tidak salah persepsi)

- Absensi benar-benar **hanya iClock/ADMS HTTP**; tidak ada kode membuka socket 4370 (hanya komentar penanda deprecation) — konsisten dengan klaim di `AGENTS.md`.
- `ContentSanitizer` dipakai nyata di 13 controller, bukan sekadar dokumentasi.
- Theme system generik: menambah tema tidak perlu menyentuh controller/route (hanya registry + config + view + assets + env).
- `PublicAttendanceController` menerapkan session-binding dan tidak memantulkan PIN.
- 9 named rate limiter berjalan dengan basis key yang dipisah IP/identitas (baik untuk lab sekolah dengan IP bersama).

---

## 13. Rekomendasi Langkah Berikutnya (Prioritas)

1. **Sinkronkan angka dokumentasi.** Perbarui `ROADMAP.md` ([`ROADMAP.md`](ROADMAP.md:10-20)) dan `AGENTS.md` ([`AGENTS.md`](AGENTS.md:37), `:48`, `:68`) ke angka nyata: 65 controller, 46 model, 88 migration, 1022 baris `web.php`, 48 test. Tambahkan catatan bahwa angka ini harus di-generate ulang secara berkala agar tidak drift lagi.
2. **Benahi tier fallback gambar tema.** Hapus tier 2 `cache("site_setting_{key}")` di `theme_image()` **atau** isi kembali cache tersebut; lalu perbarui narasi "4-tier" di `AGENTS.md` agar sesuai perilaku nyata ([`app/Helpers/ThemeHelper.php`](app/Helpers/ThemeHelper.php:177-213)).
3. **Satukan sumber default tema.** Hapus `config/themes.php:21` `'default'` atau ubah `current_theme()` agar membacanya, sehingga hanya ada satu sumber kebenaran.
4. **Selaraskan `.env.example` dengan `config/attendance.php`.** Putuskan default yang benar untuk `ATTENDANCE_REQUIRE_USER_IDENTITY` dan `ATTENDANCE_CLEANUP_ENABLED`, lalu samakan keduanya. Hapus atau implementasikan `ATTENDANCE_ICLOCK_ALLOW_NO_TOKEN` agar tidak menjadi key yatim di [`phpunit.xml`](phpunit.xml:33).
5. **Bersihkan dead code.** Hapus/route-kan `PageManagementController`, `PageCategoryController`, `RegisterController`, `RegisteredUserController`; buat model untuk `jurusan`, `ekstrakurikuler`, `theme_analytics` atau dokumentasikan bahwa aksesnya memang query builder.
6. **Pecah `routes/web.php`** menjadi beberapa file per domain dan daftarkan lewat `bootstrap/app.php`; sekaligus audit konsistensi middleware `role`/`permission`/`throttle` per grup.
7. **Refactor dua controller terbesar** (`OSISController`, `SarprasController`) dengan memindahkan logic ke service/action class, mengikuti konvensi yang sudah ditulis di `AGENTS.md`.
8. **Perkuat QA**: tambahkan skrip `composer lint` (Pint) dan `composer stan` (Larastan), lalu CI minimal yang menjalankan `composer test` + Pint. Tambah test untuk modul Surat dan Sarpras yang coverage-nya tipis.
9. **Perbaiki metode HTTP `/seed-static-pages`** menjadi POST, dan migrasikan `/welcome` agar memakai `LandingController` (hindari duplikasi query).
10. **Tinjau ulang CSP** untuk menghapus `'unsafe-eval'`, lalu ganti `'unsafe-inline'` dengan nonce/hash bila memungkinkan.

---

## 14. Angka Ringkas (untuk referensi cepat)

> ⚠️ Kolom di bawah adalah angka **saat analisis dibuat**. Untuk angka final, rujuk §2 ("Koreksi angka") — khususnya **controller konkret 62**, **service class 17**, **factory 14**, dan **total route 508** (angka 61 / 16 / 492 adalah kondisi setelah siklus perbaikan Desember 2026 **sebelum** enhancement modul surat FASE 1–4).

| Metrik | Nilai saat analisis (sebagian sudah dikoreksi di §2) |
| --- | --- |
| Controller konkret | 65 → **dikoreksi: 61 konkret / 62 class file** (lihat §2) |
| Model Eloquent | 46 |
| Migration | 88 |
| Seeder | 26 |
| Artisan command | 16 |
| Service class | 10 → **dikoreksi: 16** (5 root + 4 `Osis/` + 2 `Sarpras/` + 5 `ZKTeco/`) |
| Middleware | 6 |
| Provider | 3 |
| Policy | 18 |
| Job | 5 |
| Export / Import | 11 / 11 |
| Notification class | 3 |
| Trait | 3 |
| File test | 48 |
| Factory | 14 (10 lama + `Kelulusan`, `Testimonial`, `Partner`, `Events`) |
| Total route | **508** (478 deklarasi eksplisit + 16 auth + 14 ekspansi `Route::resource`) — 492 sebelum enhancement modul surat FASE 1–4 |
| Tema terdaftar | 2 (`telkom`, `maudu`) |
| Dokumen `plans/` | 24 |
| Dokumen `docs/` | 8 |
| Baris `routes/web.php` | Hanya `require` (definisi dipindah ke `routes/modules/`) |

> Angka "route" **kini terverifikasi: 508** (lihat §2 dan §6.1 pada pembaruan siklus Desember 2026). Riwayat: 491 → 492 berasal dari pemisahan route `admin.sarpras.reports` menjadi `admin.sarpras.reports.overview`; 492 → **508** berasal dari enhancement modul surat FASE 1–4 ([`letters.php`](routes/modules/letters.php) 12 → 28 route).
>
> **Baseline test terkini (2026-12-05, setelah enhancement modul surat FASE 1–4):** **1 failed / 436 passed / 1 skipped (1594 assertions)** — lihat §6 pada bagian pembaruan. Baseline sebelumnya adalah 1 failed / 416 passed / 1 skipped (1495 assertions). Satu-satunya kegagalan tersisa adalah keputusan produk (`LetterControllerTest::outgoing letter sequence number increments`).

---

## Pembaruan: Siklus Perbaikan (Desember 2026)

Bagian ini **ditambahkan** pada 2026-12-05. Analisis di atas **tidak dihapus** dan masih berguna sebagai rekam jejak; bagian ini mencatat apa yang **sudah diperbaiki** sejak analisis dibuat, beserta kondisi akhir yang terverifikasi dari kode.

### 1. Yang sudah diperbaiki (terverifikasi dari file aktual)

| # | Temuan lama | Status sekarang | Bukti di kode |
| --- | --- | --- | --- |
| 1 | §12.1 poin 2: tier `cache("site_setting_{key}")` mati sehingga "4-tier" hanya efektif 3 tier | **Diperbaiki** — tier global dihapus total, `theme_image()` resmi **3-tier** | [`ThemeHelper.php`](app/Helpers/ThemeHelper.php:180-210) — alur: per-theme DB → `config/themes/{theme}.php` → registry default → hardcoded |
| 2 | §12.1 poin 3: `config/themes.php` punya key `'default'` yang tidak dipakai (dua sumber kebenaran) | **Diperbaiki** — key `'default'` dihapus dari registry; satu sumber hanya `config('app.default_theme')` | [`config/themes.php`](config/themes.php) (tanpa key `default`) & [`config/app.php`](config/app.php) `default_theme` ← env `DEFAULT_THEME` |
| 3 | §12.1 poin 4: default `.env.example` vs `config/attendance.php` tidak konsisten | **Diperbaiki** — default diselaraskan | [`config/attendance.php`](config/attendance.php:15) `iclock_allow_no_token=false` (fail-closed), [`:18`](config/attendance.php:18) `require_user_identity=true`, [`:163`](config/attendance.php:163) `cleanup_enabled=false` (fail-safe) |
| 4 | §12.1 poin 5: key `ATTENDANCE_ICLOCK_ALLOW_NO_TOKEN` yatim | **Diperbaiki** — key kini ada di config | [`config/attendance.php`](config/attendance.php:15) |
| 5 | §12.1 poin 6: rate limiter `api` tidak terpakai | **Diperbaiki (2026-12-05)** — `RateLimiter::for('api', ...)` dihapus dari `AppServiceProvider`, diganti komentar penjelas | [`AppServiceProvider.php`](app/Providers/AppServiceProvider.php) — tidak ada lagi definisi limiter `api` |
| 6 | §12.3 poin 1 / §9: `routes/web.php` monolit 1022 baris | **Diperbaiki** — `web.php` kini hanya `require` (29 baris) + 9 modul di `routes/modules/`; total 492 route saat itu, kini **508 route** setelah enhancement modul surat FASE 1–4 | [`routes/web.php`](routes/web.php) & [`routes/modules/`](routes/modules) |
| 7 | §12.3 poin 2: `OSISController` & `SarprasController` gemuk | **Diperbaiki sebagian** — logic diekstrak ke service layer | [`app/Services/Osis/`](app/Services/Osis) (4 class) & [`app/Services/Sarpras/`](app/Services/Sarpras) (2 class); controller kini mengorkestrasi |
| 8 | Bug permissions: route `permissions/bulk-create` tertelan `Route::resource('permissions')` | **Diperbaiki** — didaftarkan **sebelum** resource, plus view `bulk-create` / `edit` / `show` tersedia | [`routes/modules/admin-core.php`](routes/modules/admin-core.php:90-96); [`PermissionController::bulkCreate()`](app/Http/Controllers/PermissionController.php:222) & [`bulkStore()`](app/Http/Controllers/PermissionController.php:235) |

### 2. Koreksi angka (menggantikan §12.1 poin 1 dan §14)

| Metrik | Angka di analisis lama | Angka terverifikasi (2026-12-05) |
| --- | --- | --- |
| Controller konkret | 65 (54 + 11 di `Auth/`) | **62 konkret / 63 class file** (54 file di `app/Http/Controllers` termasuk abstrak `Controller.php` = 53 konkret, + 9 di `Auth/`) — 61/62 sebelum FASE 1–4 |
| Total route | belum terverifikasi | **508** (478 deklarasi eksplisit + 16 auth + 14 hasil ekspansi `Route::resource`) — 492 sebelum FASE 1–4 |
| Baris `routes/web.php` | 1022 | **29** (hanya `require`) |
| Service class | 10 (5 root + 5 ZKTeco) | **16** (5 root + 4 `Osis/` + 2 `Sarpras/` + 5 `ZKTeco/`) |
| Factory | 10 | **14** (+ `Kelulusan`, `Testimonial`, `Partner`, `Events`) |
| Model / Migration / Seeder / Command | 46 / 88 / 26 / 16 | tetap sama (terkonfirmasi) |
| File test | 48 | tetap 48 (+`TestCase.php`) |

Rincian route per modul: `public` 21, `api-webhooks` 8, `letters` 12, `attendance` 53, `admin-core` 128, `students` 64, `academic` **58**, `osis` 47, `content` 71 → jumlah **462** deklarasi eksplisit.

> Kenaikan 491 → 492 berasal dari perbaikan bug duplikasi route name `admin.sarpras.reports`: route [`SarprasController::reports()`](app/Http/Controllers/SarprasController.php) dipindah dari URI `admin/sarpras/reports` ke `admin/sarpras/reports/overview` dengan name `admin.sarpras.reports.overview` (lihat [`routes/modules/academic.php`](routes/modules/academic.php:14)) sehingga kedua route kini hidup berdampingan.

### 3a. Bug pre-existing yang SUDAH DIPERBAIKI (2026-12-05)

| # | Temuan | Status | Perubahan |
| --- | --- | --- | --- |
| 1 | [`SarprasReportService::dashboardStats()`](app/Services/Sarpras/SarprasReportService.php) filter `['pending','dalam_proses']` (status tidak valid) | ✅ FIXED 2026-12-05 | Filter diganti `['dijadwalkan','sedang_dikerjakan','dalam_proses']` — hitungan maintenance berjalan tidak lagi 0 |
| 2 | [`SarprasController::exportBarangXml()`](app/Http/Controllers/SarprasController.php:1228) `$barang->kategori->nama` / `$barang->ruang->nama` | ✅ FIXED 2026-12-05 | Diganti `$barang->kategori?->nama_kategori` / `$barang->ruang?->nama_ruang` (null-safe) |
| 3 | Duplikasi route name `admin.sarpras.reports` dengan URI identik | ✅ FIXED 2026-12-05 | [`SarprasController::reports()`](app/Http/Controllers/SarprasController.php) dipindah ke `/reports/overview` + name `admin.sarpras.reports.overview`; total route 491 → **492** |
| 4 | [`LetterInController.php`](app/Http/Controllers/LetterInController.php:69) `Undefined array key "description"` | ✅ FIXED 2026-12-05 | `'description' => $validated['description'] ?? null` |
| 5 | [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:180) bug identik #4 | ✅ FIXED 2026-12-05 | `'description' => $validated['description'] ?? null` |
| 6 | [`SendSarprasNotifications.php`](app/Console/Commands/SendSarprasNotifications.php:38) status maintenance tidak valid (identik #1) | ✅ FIXED 2026-12-05 | Daftar status diselaraskan dengan status valid |
| 7 | [`resources/views/sarpras/barang-pdf.blade.php`](resources/views/sarpras/barang-pdf.blade.php:120) `->nama` pada kategori/ruang | ✅ FIXED 2026-12-05 | `?->nama_kategori` / `?->nama_ruang` |
| 8 | [`LetterFormatController.php`](app/Http/Controllers/LetterFormatController.php:51) akses key yang bisa absen | ✅ FIXED 2026-12-05 | Fallback `?? null` (baris 51, 99) dan `$segment['value'] ?? ''` (baris 141) |
| 9 | Rate limiter `api` tidak terpakai | ✅ FIXED 2026-12-05 | `RateLimiter::for('api', ...)` dihapus dari [`AppServiceProvider`](app/Providers/AppServiceProvider.php), diganti komentar |
| 10 | View orphan [`resources/views/auth/register.blade.php`](resources/views/auth/register.blade.php) | ✅ FIXED 2026-12-05 | File **dihapus** |
| 11 | Infrastruktur test kurang (10 factory, tanpa `RefreshDatabase`, tanpa `PermissionSeeder`, kolom `user_type` usang) | ✅ FIXED 2026-12-05 | 4 factory baru ([`KelulusanFactory`](database/factories/KelulusanFactory.php), [`TestimonialFactory`](database/factories/TestimonialFactory.php) yang memakai `is_approved` bukan `status`, [`PartnerFactory`](database/factories/PartnerFactory.php), [`EventsFactory`](database/factories/EventsFactory.php)) → **14 factory**; `HasFactory` di model `Partner` & `Events`; `RefreshDatabase` di `ExampleTest` & `TelkomLandingTest`; `PermissionSeeder` di `EventControllerTest`, `SettingsControllerTest`, `PageControllerTest`; `user_type` dihapus dari `SarprasTest`, `RolePermissionTest`, `UserManagementTest` (diganti `hasRole()`) |
| 12 | [`CheckPermission::handle()`](app/Http/Middleware/CheckPermission.php:30) meneruskan parameter `string $permission` **mentah** ke `$user->hasPermissionTo()` — route `permission:settings.view\|settings.manage` menjadi satu string → `PermissionDoesNotExist` → 403. **8 route `admin/settings*` selalu 403 untuk non-superadmin** (bug fungsional produksi, bukan hanya test) | ✅ FIXED 2026-12-05 | Parameter dipecah `array_values(array_filter(array_map('trim', explode('\|', $permission)), fn ($i) => $i !== ''))`, lalu `$user->hasAnyPermission($permissions)` (pipe = **OR**); guard `$permissions === []` → 403 (fail-closed); `catch (PermissionDoesNotExist)` → 403 dipertahankan; bypass superadmin dipertahankan; signature `handle(Request $request, Closure $next, string $permission): Response` **tidak berubah** — permission tunggal berperilaku identik |
| 13 | [`resources/views/pages/show.blade.php`](resources/views/pages/show.blade.php) tidak ada → [`PageController::show()`](app/Http/Controllers/PageController.php) (route `admin.pages.show`) gagal `View [pages.show] not found` | ✅ FIXED 2026-12-05 | File **DIBUAT** mengikuti konvensi project (`<x-app-layout>` + `<x-slot name="header">`, sama seperti `pages/admin.blade.php` & `pages/edit.blade.php`): header judul+slug, tombol Edit/Kembali, panel excerpt+content, sidebar metadata (status, template, kategori, author, timestamp), tautan "Lihat di publik" hanya untuk status `published`. `PageController::show()` **tidak diubah** |
| 14 | `tests/Feature/SarprasTest::input_is_sanitized` mengharapkan `<b>` dihapus, padahal [`ContentSanitizer::ALLOWED_TAGS`](app/Services/ContentSanitizer.php) **sengaja mengizinkan** `<b>` — assertion test keliru, bukan perilaku aplikasi | ✅ FIXED 2026-12-05 | Input `deskripsi` kini juga memuat `<iframe src="https://evil.example/xss">`; assert TIDAK mengandung `<script` dan TIDAK mengandung `<iframe`, teks asli (`Test Kategori`, `Bold text`) dipertahankan, assert `<b>Bold text</b>` tetap ada (mendokumentasikan sengaja-diizinkan). `ContentSanitizer`/`ALLOWED_TAGS` **tidak disentuh** |

### 3b. Bug pre-existing yang masih terbuka — ✅ KOSONG (semua FIXED 2026-12-05)

**Tidak ada lagi bug pre-existing yang terbuka.** Ketiga item terakhir yang sebelumnya tercatat di sini sudah diperbaiki dan diverifikasi (masuk sebagai baris #12–#14 pada tabel §3a di atas):

1. **Middleware `permission:` pipe-delimited** → **✅ FIXED 2026-12-05.** Patch yang akhirnya dipakai: parameter dipecah `explode('|', $permission)` + `trim` + `array_filter`, lalu `$user->hasAnyPermission($permissions)` (semantik pipe = OR). Guard `$permissions === []` → 403 (fail-closed), `catch (PermissionDoesNotExist)` → 403, bypass superadmin dipertahankan. Signature tidak berubah. **Dampak yang hilang:** 8 route `/admin/settings*` dan Quick Menu Manager di [`routes/modules/admin-core.php`](routes/modules/admin-core.php:123) kembali dapat diakses non-superadmin (dan 8 kegagalan `SettingsControllerTest` hilang).
2. **View `pages.show` tidak ada** → **✅ FIXED 2026-12-05.** Patch yang dipakai: **membuat** [`resources/views/pages/show.blade.php`](resources/views/pages/show.blade.php) sebagai tampilan admin (opsi kedua dari usulan), mengikuti konvensi `<x-app-layout>`; `PageController::show()` tidak diubah. **Dampak yang hilang:** 1 kegagalan `PageControllerTest` (`View [pages.show] not found`).
3. **Assertion `SarprasTest::input_is_sanitized` usang** → **✅ FIXED 2026-12-05.** Patch yang dipakai: assertion diarahkan ke tag yang benar-benar dilarang (`<script>`, `<iframe>`) dan menambahkan assert bahwa `<b>` **tetap ada**; `ContentSanitizer` tidak disentuh. **Dampak yang hilang:** 1 kegagalan `SarprasTest`.

> Catatan: 1 kegagalan `LetterControllerTest::outgoing letter sequence number increments` **bukan bug dan tidak pernah masuk daftar ini** — aturan bisnis sengaja (nomor surat baru diblokir sampai scan surat sebelumnya diunggah sehingga `$letter2->sequence_number` bernilai `null`). Keputusan produk.

### 4. Rekomendasi §13 yang sudah selesai

Dari 10 rekomendasi prioritas di §13, yang sudah dieksekusi: **#1** (sinkronisasi angka dokumentasi), **#2** (tier fallback gambar tema), **#3** (satu sumber default tema), **#4** (selaraskan `.env.example` dengan `config/attendance.php`), **#5** (bersihkan dead code — lihat di bawah), **#6** (pecah `routes/web.php`), **#7 sebagian** (ekstraksi service OSIS/Sarpras), dan **#8 sebagian** (perbaikan bug pre-existing Sarpras, letter, route duplikat, permission pipe-delimited, view `pages.show`, assertion SarprasTest, serta pelengkapan infrastruktur test yang menaikkan pass rate dari 350 → **416**).

Yang **sudah dieksekusi**: **#5** — keempat controller dead code **TERKONFIRMASI DIHAPUS** (`git status` = `D`) beserta pembersihan import yatim di [`routes/auth.php`](routes/auth.php) dan blok komentar "Registration Routes" di [`routes/modules/admin-core.php`](routes/modules/admin-core.php):

- `app/Http/Controllers/PageManagementController.php`
- `app/Http/Controllers/PageCategoryController.php`
- `app/Http/Controllers/Auth/RegisterController.php`
- `app/Http/Controllers/Auth/RegisteredUserController.php`

Yang belum dieksekusi dari daftar **rekomendasi §13**: **#8** (lint/stan/CI), **#9** (GET `/seed-static-pages` → POST, `/welcome` duplikat), **#10** (CSP `unsafe-eval`/`unsafe-inline`). Ketiganya adalah **utang teknis / backlog peningkatan (technical debt)**, **bukan bug pre-existing** — daftar bug pre-existing sendiri sudah **KOSONG** (0 bug terbuka, lihat §3b).

### 5. Peringatan operasional penting

- **Jangan menambah definisi route di [`routes/web.php`](routes/web.php)** — tambahkan ke modul domain yang sesuai di `routes/modules/`.
- **Jangan mengubah urutan `require`** di `routes/web.php`; urutan mencerminkan urutan registrasi monolit sebelumnya dan menentukan resolusi route pertama yang cocok.
- Saat menambah tema, jangan membuat sumber default tema baru — satu-satunya sumber adalah `config('app.default_theme')`.

### 6. Baseline Test Suite & Tabel Kegagalan Pre-existing

Full test suite terakhir (2026-12-05, setelah enhancement modul surat FASE 1–4): **1 failed / 436 passed / 1 skipped (1594 assertions)**.

Riwayat empat tahap:

| Tahap | Hasil |
| --- | --- |
| Sebelum siklus perbaikan dimulai | 67 failed / 350 passed / 1 skipped (1359 assertions) |
| Setelah perbaikan 10 bug + infrastruktur test | 11 failed / 406 passed / 1 skipped (1484 assertions) |
| Setelah perbaikan 3 bug terakhir | 1 failed / 416 passed / 1 skipped (1495 assertions) |
| Setelah enhancement modul surat FASE 1–4 (+20 test) | **1 failed / 436 passed / 1 skipped (1594 assertions)** |

Seluruh 66 kegagalan berhasil dieliminasi. Satu kegagalan yang tersisa adalah **keputusan produk**, bukan regresi:

| Test class | Jumlah gagal | Penyebab | Status |
| --- | --- | --- | --- |
| `SettingsControllerTest` | 0 (sebelumnya 8) | Middleware `permission:` pipe-delimited — kini `hasAnyPermission()` | ✅ FIXED 2026-12-05 |
| `PageControllerTest` | 0 (sebelumnya 1) | View `pages.show` kini ADA | ✅ FIXED 2026-12-05 |
| `SarprasTest` | 0 (sebelumnya 1) | Assertion memakai `<script>`/`<iframe>` | ✅ FIXED 2026-12-05 |
| `LetterControllerTest` | 1 | `outgoing letter sequence number increments` — aturan bisnis sengaja (nomor baru diblokir sampai scan surat sebelumnya diunggah sehingga `$letter2->sequence_number` = `null`) | ✅ BUKAN bug — keputusan produk, test tidak diubah |

> Total gabungan terverifikasi: **1 failed / 436 passed / 1 skipped (1594 assertions)**. Satu-satunya kegagalan tersisa adalah keputusan produk, bukan regresi. Rincian tiap item ada di bagian [`### 3a`](#3a-bug-pre-existing-yang-sudah-diperbaiki-2026-12-05) di atas.

### 7. Risiko Deploy: Classmap Composer Stale

`vendor/composer/autoload_classmap.php` masih menyimpan entri stale untuk 4 controller yang sudah dihapus. Saat ini **aman** karena autoloader dioptimasi tanpa `classmap-authoritative`, dan [`update.sh`](update.sh) menjalankan `composer install --optimize-autoloader` saat deploy. Disarankan menjalankan `composer dump-autoload -o` sebelum commit agar classmap bersih.
