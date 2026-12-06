# AGENTS.md — AI Context untuk Project SMK Telekomunikasi

> File ini membantu AI assistant memahami project ini saat memulai chat baru atau pindah ke chat baru.
> Mirip dengan `CLAUDE.md`, `.cursorrules`, atau `copilot-instructions.md`.
> Diperbarui: 2026-12-05

---

## 🏫 Ringkasan Project

**SMK Telekomunikasi Darul Ulum** — Sistem informasi terpadu untuk SMK berbasis Laravel 12.
Project ini mengelola: landing page, data siswa/guru, absensi, OSIS voting, sarpras, surat-menyurat, Instagram integration, dan multi-theme support.

---

## 🛠 Tech Stack

| Layer | Teknologi |
| ------- | ----------- |
| Framework | Laravel 12 |
| PHP | ≥ 8.2 |
| Database | MySQL (`telkom_db`) |
| Frontend | Blade templates + Bootstrap 5 |
| CSS Framework | Tailwind (admin), Bootstrap (landing) |
| JS | Alpine.js, jQuery, Owl Carousel, WOW.js |
| Auth | Laravel Breeze (Jetstream-style) |
| Permission | Spatie Laravel-Permission |
| Security | SecurityHeaders middleware (CSP, HSTS, X-Frame-Options) |
| Autoload | PSR-4 (`App\` → `app/`) |

---

## 📁 Struktur Direktori Penting

```
app/
├── Http/Controllers/          # 62 controller konkret (54 file termasuk abstrak `Controller.php`) + 9 di `Auth/`
│   ├── LandingController.php  # ⭐ Controller utama landing page (generic, supports all themes)
│   ├── BeritaController.php   # Berita public (theme-aware)
│   ├── PageController.php     # Pages public (theme-aware)
│   ├── InstagramController.php # Kegiatan (theme-aware)
│   ├── KelulusanController.php # E-Lulus (theme-aware)
│   ├── DashboardController.php
│   ├── SettingsController.php
│   └── ThemeSettingController.php
├── Http/Middleware/
│   └── SecurityHeaders.php    # ⭐ CSP, HSTS, X-Frame-Options, dll
├── Models/                    # 47 model Eloquent
├── Services/                  # 17 service class
│   ├── InstagramService.php   # Instagram Graph API integration
│   ├── ContentSanitizer.php   # ⭐ XSS prevention — sanitize HTML content
│   ├── StaticPageGenerator.php # Generate halaman statis landing page
│   ├── WebPushService.php     # Push notification
│   ├── AttendanceExportService.php
│   ├── Letter/                # ⭐ LetterNumberingService — preview read-only + reset counter surat
│   ├── Osis/                  # ⭐ OsisVotingService, OsisResultService, OsisCalonService, OsisPemilihService
│   ├── Sarpras/               # ⭐ SarprasReportService, SarprasBarcodeService
│   └── ZKTeco/               # ZKTeco iClock attendance integration (5 file)
├── Helpers/                   # Custom helper functions
│   ├── ThemeHelper.php        # ⭐ theme_config(), theme_config_set(), current_theme(), theme_info(), available_themes(), theme_image(), theme_view(), resolve_theme_url()
│   ├── helpers.php            # General helpers
│   ├── RoleHelper.php         # Role-based helpers
│   ├── NotificationHelper.php # Notification dispatch helpers
│   └── i18n.php              # Internationalization helpers
config/
├── themes.php                 # ⭐ Theme registry — central definition semua tema
├── themes/                    # ⭐ Theme config files per tema
│   ├── telkom.php             #   (menu, contact, social, jurusan, dll)
│   └── maudu.php
database/
├── migrations/                # 90 migration files
├── seeders/                   # 26 seeder
├── factories/                 # 14 factory (termasuk Kelulusan, Testimonial, Partner, Events)
resources/
├── views/
│   ├── telkom.blade.php       # Landing page telkom
│   ├── maudu.blade.php        # Landing page maudu
│   ├── layouts/
│   │   ├── telkom.blade.php   # Layout telkom
│   │   ├── maudu.blade.php    # Layout maudu
│   │   ├── landing.blade.php  # Layout generic landing
│   │   ├── app.blade.php      # Admin layout
│   │   └── guest.blade.php    # Auth layout
│   ├── berita/public/         # Berita views (convention: index.blade.php, index-maudu.blade.php)
│   ├── pages/public/          # Pages views (convention: index.blade.php, show.blade.php)
│   └── components/            # Blade components (per tema: telkom/, maudu/, admin/)
├── public/
│   ├── assets_telkom/         # Static assets tema telkom
│   ├── assets_maudu/          # Static assets tema maudu
│   └── assets_{theme}/        # Static assets tema lainnya
routes/
├── web.php                    # ⭐ Hanya `require` modul — TIDAK berisi definisi route
├── auth.php                   # Auth Breeze (register dikomentari)
├── console.php                # Scheduler & command closure
└── modules/                   # Definisi route per domain (URUTAN PENTING)
    ├── public.php             # 21 route — landing, publik, absensi swalayan
    ├── api-webhooks.php       # 8 route — Instagram webhook + iClock
    ├── letters.php            # 30 route — e-surat (masuk/keluar/setting nomor/format/akses berkas)
    ├── attendance.php         # 53 route — absensi admin
    ├── admin-core.php         # 128 route — dashboard, superadmin, role/permission, settings, notifikasi
    ├── students.php           # 64 route — guru, siswa, kelulusan, jadwal
    ├── academic.php           # 58 route — sarpras, sarana, laporan
    ├── osis.php               # 47 route — OSIS admin + voting publik
    └── content.php            # 71 route — CMS pages, berita, events, buku tamu, testimoni, Instagram
plans/
├── theme-switching-maudu.md   # Dokumentasi detail sistem theme switching
├── theme-system-refactoring.md # ⭐ Plan refactoring theme system + panduan menambah tema
└── project-onboarding-analysis.md # ⭐ Analisis onboarding + angka terverifikasi
```

---

## 🎨 Sistem Theme Switching

Ini adalah fitur arsitektur utama yang HARUS dipahami oleh AI.

### Arsitektur (Setelah Refactoring)

```
config/themes.php          ← Theme Registry (metadata semua tema)
config/themes/{theme}.php  ← Theme Settings (per tema: menu, contact, dll)
Database theme_settings    ← Admin-editable overrides (upload logo/favicon)
config/app.php             ← Satu-satunya sumber default tema: config('app.default_theme')
                               (diisi dari env DEFAULT_THEME, fallback 'telkom')
```

**Priority**: Route Override (`config('app.theme_override')`) → `config('app.default_theme')`

> Registry [`config/themes.php`](config/themes.php) **tidak lagi** punya key `'default'`. Default tema hanya dibaca dari [`config/app.php`](config/app.php) `default_theme` agar tidak ada dua sumber kebenaran.

### Helper Functions (ThemeHelper.php)

| Fungsi | Deskripsi |
| -------- | ----------- |
| [`theme_config($key, $default)`](app/Helpers/ThemeHelper.php) | Ambil config tema (priority: DB `theme_settings` → Config file → Default) |
| [`theme_config_set($theme, $key, $value)`](app/Helpers/ThemeHelper.php) | Set config tema ke DB `theme_settings` + clear cache |
| [`current_theme()`](app/Helpers/ThemeHelper.php) | Get active theme (route override `app.theme_override` → `DEFAULT_THEME` env) |
| [`theme_info($key, $default)`](app/Helpers/ThemeHelper.php) | Ambil data dari registry `config/themes.php` |
| [`available_themes()`](app/Helpers/ThemeHelper.php) | List semua registered theme names |
| [`theme_image($key, $defaultPath)`](app/Helpers/ThemeHelper.php) | 3-tier resolution: per-theme (`theme_settings` DB → config file) → registry default → hardcoded |
| [`theme_view($base, $overrides)`](app/Helpers/ThemeHelper.php) | Convention-based: `{base}-{theme}.blade.php` → fallback `{base}.blade.php` |
| [`resolve_theme_url($url)`](app/Helpers/ThemeHelper.php) | Resolve `route:name` syntax dari config files (delimiter `\|` disarankan; `,` legacy) |

> Tautan sengaja **tanpa nomor baris** agar tidak stale saat [`app/Helpers/ThemeHelper.php`](app/Helpers/ThemeHelper.php) berubah.

### Controller Landing Page

[`LandingController`](app/Http/Controllers/LandingController.php) adalah controller utama (GENERIC — tidak hardcode tema):

- `index()` → route `GET /` → render berdasarkan `current_theme()`
- `telkom()` → route `GET /telkom` → set `config(['app.theme_override' => 'telkom'])` lalu render (deprecated)
- `maudu()` → route `GET /maudu` → set `config(['app.theme_override' => 'maudu'])` lalu render (deprecated)
- `buildData()` → private method yang mengumpulkan semua data untuk landing page

### Routes

```php
Route::get('/', [LandingController::class, 'index'])->name('landing');              // Default theme
Route::get('/telkom', [LandingController::class, 'telkom'])->name('landing.telkom'); // Backward compat (deprecated)
Route::get('/maudu', [LandingController::class, 'maudu'])->name('landing.maudu');    // Backward compat (deprecated)
Route::get('/theme/{theme}', function (string $theme) { ... })->name('landing.theme'); // Dynamic
```

> **Penting**: Route `GET /telkom` & `GET /maudu` (deprecated) kini **men-set [`config(['app.theme_override' => ...])`](app/Http/Controllers/LandingController.php)** per request di [`LandingController::telkom()`](app/Http/Controllers/LandingController.php) / [`LandingController::maudu()`](app/Http/Controllers/LandingController.php) — `GET /theme/{theme}` di [`routes/web.php`](routes/web.php) juga sama. Efeknya [`current_theme()`](app/Helpers/ThemeHelper.php) beserta [`theme_config()`](app/Helpers/ThemeHelper.php), [`theme_info()`](app/Helpers/ThemeHelper.php), [`theme_image()`](app/Helpers/ThemeHelper.php), [`theme_view()`](app/Helpers/ThemeHelper.php) selalu resolve ke tema yang diminta, meski `DEFAULT_THEME` berbeda.

### View Naming Convention

Pattern: `{path}/{base}-{theme}.blade.php` → fallback `{path}/{base}.blade.php`

| Path | Default | Tema Override |
| ------ | --------- | --------------- |
| `berita/public/` | `index.blade.php` | `index-maudu.blade.php` |
| `pages/public/` | `index.blade.php` | `index-telkom.blade.php` (jika ada) |
| `public/elulus/` | `check.blade.php` | `check-maudu.blade.php` |
| `instagram/` | `activities.blade.php` | `activities-maudu.blade.php` |

### Favicon/Logo Resolution (3-Tier)

`theme_image('favicon')` resolve dengan prioritas (lihat [`app/Helpers/ThemeHelper.php`](app/Helpers/ThemeHelper.php)):

1. **Per-theme config** — DB `theme_settings` (upload via Admin → Theme Settings), fallback [`config/themes/{theme}.php`](config/themes)
2. **Theme registry default** ([`config/themes.php`](config/themes.php) → `defaults.favicon` / `defaults.logo`)
3. **Hardcoded fallback** — parameter kedua `theme_image()`

> `theme_image()` **hanya punya 3 tier** — tidak ada tier tambahan/global. Tier `cache('site_setting_*')` sudah dihapus dari helper karena `SettingsController` tidak lagi menulis cache tersebut; data branding global kini dipindah ke `theme_settings` per tema.

> Favicon/logo otomatis benar di: landing page, dashboard admin, halaman login — sesuai tema aktif.

---

## 🔑 Konvensi Coding

### PHP & Laravel

- Gunakan **typed properties** dan **return types** di semua method
- Gunakan **Eloquent** untuk query (hindari raw query kecuali performance-critical)
- **Service classes** untuk logic kompleks (letakkan di `app/Services/`)
- **Helper functions** di `app/Helpers/` dengan pattern `if (!function_exists('...'))`
- **Cache** untuk data yang sering diakses (`Cache::remember()`)
- Gunakan **`safe()` helper pattern** untuk try-catch konsolidasi:

  ```php
  private function safe(callable $callback, mixed $fallback = null): mixed
  {
      try { return $callback(); }
      catch (\Exception $e) { return $fallback; }
  }
  ```

### Blade Templates

- Components di `resources/views/components/`
- Layout per tema: `layouts/telkom.blade.php`, `layouts/maudu.blade.php`
- Landing page views: `telkom.blade.php`, `maudu.blade.php`
- Gunakan `{{ theme_config('key') }}` untuk akses data tema
- Breadcrumb components per tema: `<x-telkom.breadcrumb>`, `<x-maudu.breadcrumb>`, `<x-admin.breadcrumb>`
- **Service layer** — logic kompleks per domain dipindah ke `app/Services/`: OSIS di `app/Services/Osis/` (4 class: Voting, Result, Calon, Pemilih) dan Sarpras di `app/Services/Sarpras/` (2 class: Report, Barcode). Controller cukup mengorkestrasi.

### Database

- MySQL dengan charset utf8mb4
- Session & cache di database (bukan Redis/file)
- Naming convention: `snake_case` untuk tabel dan kolom
- Foreign keys: `{model}_id`

---

## ⚙️ Environment Variables Penting

Daftar lengkap variabel + nilai default ada di [`.env.example`](.env.example) — **rujuk file tersebut, jangan menduplikasi nilainya di sini** agar tidak drift.

Variabel yang khas untuk project ini (perlu konteks tambahan):

- `DEFAULT_THEME` — menentukan default tema aktif landing page (`telkom` / `maudu`). Dibaca **hanya** lewat [`config/app.php`](config/app.php) (`default_theme`) → dipakai [`current_theme()`](app/Helpers/ThemeHelper.php). Registry tema di [`config/themes.php`](config/themes.php) hanya berisi metadata tema, **tanpa** key `default`.

---

## 🔒 Security

### Rate Limiting

Semua routes sensitif sudah dilindungi oleh `throttle` middleware. Total 42+ routes dilindungi:

| Rate Limit | Routes | Keterangan |
| ------------ | -------- | ------------ |
| `throttle:5,1` | User invite, user create, testimonial, Instagram/biometric test-connection, guest book check-in | 5 requests/menit |
| `throttle:login` | Login (`POST /login`) | Named limiter: 120 requests/menit per-IP + 10/menit per-email (aman untuk IP bersama lab sekolah) |
| `throttle:10,1` | Import/export semua modul, excuses store, bulk ops, role sync | 10 requests/menit |
| `throttle:20,1` | Excuses approve/reject | 20 requests/menit |
| `throttle:30,1` | Image upload, push subscribe/unsubscribe | 30 requests/menit |
| `throttle:3,1` | Password reset | 3 requests/menit |
| `throttle:6,1` | Email verification | 6 requests/menit |
| `throttle:voting` | OSIS voting (custom) | 5 votes/menit (anti-fraud) |
| `throttle:attendance-pin` | Attendance self-service (`POST /absensi/saya`) | 5/menit per-IP + 10/menit per-PIN + lockout sementara setelah 10 kali gagal |
| `throttle:webhook` | Instagram webhook (custom) | 120 requests/menit |
| `throttle:device-api` | ZKTeco iClock endpoints (custom) | 120 requests/menit |
| `throttle:bulk` | Bulk import/seed/clone/generate (custom) | 5 operations/menit |

> **Attendance self-service** (`/absensi/saya`): setelah PIN tervalidasi, identitas disimpan ke **sesi** (session-binding) — data absensi hanya dilayani dari sesi, PIN tidak pernah dikirim balik ke view/response. Lihat [`PublicAttendanceController`](app/Http/Controllers/PublicAttendanceController.php).

### Permissions (`CheckPermission` Middleware)

Middleware [`CheckPermission`](app/Http/Middleware/CheckPermission.php:30) mendukung **permission tunggal dan pipe-delimited dengan semantik OR**:

- `permission:settings.manage` → satu permission, perilaku sama seperti sebelumnya
- `permission:settings.view|settings.manage` → parameter dipecah `explode('|')` + `trim` + `array_filter`, lalu diuji dengan `$user->hasAnyPermission($permissions)` (cukup **salah satu** cocok)

Detail perilaku:

- **Bypass superadmin** (`$user->hasRole('superadmin')`) diperiksa lebih dulu, sebelum parsing permission.
- **Fail-closed**: `$permissions === []` (string kosong / hanya separator) → `abort(403, 'Insufficient permissions.')`.
- **`PermissionDoesNotExist`** dari Spatie ditangkap → `abort(403)`, bukan 500.
- **Campuran permission valid + tidak dikenal** → user tetap diloloskan selama satu permission valid cocok (konsisten dengan `hasAnyPermission` Spatie).
- **Semua permission tidak dikenal** → `PermissionDoesNotExist` → 403 (tetap fail-closed).

> ⚠️ **JANGAN mengubahnya kembali menjadi `$user->hasPermissionTo($permission)` tunggal** — itu mengembalikan bug 403 pada **8 route** pipe-delimited di [`routes/modules/admin-core.php`](routes/modules/admin-core.php) (group `/admin/settings*` baris 123; `settings.landing-page`/`.update`/`.reset` baris 153–155; Quick Menu Manager baris 158–165). Tidak ada route pipe-delimited di modul lain (`attendance`, `students`, `academic`, `osis`, `content`, `letters`, `public`).

### Security Headers (`SecurityHeaders` Middleware)

Middleware [`SecurityHeaders`](app/Http/Middleware/SecurityHeaders.php) otomatis menambahkan:

- **X-Frame-Options**: `DENY` — mencegah iframe embedding (clickjacking)
- **X-Content-Type-Options**: `nosniff` — mencegah MIME type sniffing
- **X-XSS-Protection**: `1; mode=block` — legacy XSS filter untuk browser lama
- **Referrer-Policy**: `strict-origin-when-cross-origin`
- **Permissions-Policy**: Disable camera, microphone, geolocation, payment, dll
- **Content-Security-Policy (CSP)**: Dasar CSP dengan whitelist CDN (cdnjs, jsdelivr, fonts.bunny.net). Hanya aktif di production.
- **Strict-Transport-Security (HSTS)**: `max-age=31536000; includeSubDomains` (hanya HTTPS)
- **X-Permitted-Cross-Domain-Policies**: `none`

> **Skip conditions**: API/JSON responses, Instagram webhook, iClock endpoints, file downloads (PDF, Excel, CSV)

### Content Sanitization

[`ContentSanitizer`](app/Services/ContentSanitizer.php) digunakan untuk mencegah XSS dari user input HTML:

| Controller | Field yang di-sanitize | Method |
| ------------ | ---------------------- | -------- |
| [`BeritaController`](app/Http/Controllers/BeritaController.php) | `content` | `sanitize()` |
| [`PageController`](app/Http/Controllers/PageController.php) | `content` | `sanitize()` |
| [`EventController`](app/Http/Controllers/EventController.php) | `description` | `sanitize()` |
| [`TestimonialController`](app/Http/Controllers/TestimonialController.php) | `testimonial` | `sanitizeSimple()` |
| [`SettingsController`](app/Http/Controllers/SettingsController.php) | Multiple HTML fields | `sanitize()` |

---

## 📋 Modul Aplikasi

| Modul | Controller | Deskripsi |
| ------- | ----------- | ----------- |
| Landing Page | `LandingController` | Multi-theme landing page |
| Dashboard | `DashboardController` | Admin dashboard dengan analytics |
| Siswa | `SiswaController` | CRUD data siswa + import |
| Guru | `GuruController` | CRUD data guru |
| Kelulusan | `KelulusanController` | Kelulusan siswa + sertifikat |
| OSIS Voting | `OSISController` | Pemilihan OSIS (calon, pemilih, voting) |
| Sarpras | `SarprasController` | Sarana prasarana + barcode |
| Sarana | `SaranaController` | Sarana sekolah |
| Surat Masuk | `LetterInController` | Surat masuk (CRUD penuh + guard `type !== 'incoming'`) |
| Surat Keluar | `LetterOutController` | Surat keluar (CRUD penuh, upload scan, print, edit nomor manual) |
| Letter Numbering Settings | `LetterNumberSettingController` | Setting & reset counter nomor surat (`surat.settings`, superadmin saja) |
| Instagram | `InstagramController` | Instagram feed integration |
| Events | `EventController` | Kegiatan/events |
| Testimonial | `TestimonialController` | Testimoni |
| Pages | `PageController` | CMS pages (CRUD + versioning) |
| Attendance | `AttendanceController` | Absensi (ZKTeco iClock) |
| Attendance Excuse | `AttendanceExcuseController` | Izin/sakit/alpha (CRUD + approve/reject) |
| Attendance Report | `AttendanceReportController` | Report absensi (daily, weekly, monthly, latecomers, user-detail) |
| Settings | `SettingsController` | Pengaturan umum + SEO |
| Theme Settings | `ThemeSettingController` | Pengaturan tema per theme |
| Notifications | `NotificationController` | Push notifications |
| Role Management | `RoleManagementController` | Role & permission |
| Superadmin | `SuperadminController` | User management |
| Log Monitoring | `LogMonitoringController` | Monitoring logs |
| System Health | `SystemHealthController` | Health check |

---

## 🛣️ Struktur Routes

[`routes/web.php`](routes/web.php) **hanya berisi `require`** — tidak ada definisi route di dalamnya. Definisi dipisah per domain di [`routes/modules/`](routes/modules):

| Urutan | Modul | Jumlah deklarasi | Cakupan |
| -------- | ------- | ------------------ | --------- |
| 1 | [`public.php`](routes/modules/public.php) | 21 | Landing, `/telkom`, `/maudu`, `/theme/{theme}`, `/welcome`, e-lulus publik, kegiatan, locale, absensi swalayan, buku tamu publik, `/offline` |
| 2 | [`api-webhooks.php`](routes/modules/api-webhooks.php) | 8 | Instagram OAuth callback + webhook, ZKTeco iClock (`cdata`, `getrequest`, `devicecmd`) + debug |
| 3 | [`letters.php`](routes/modules/letters.php) | 30 | E-surat masuk/keluar/format (`Route::resource('formats')`) + setting & reset nomor (`settings`, `settings/reset`) + `edit-number` + akses berkas ber-guard `out/{letter}/file` & `in/{letter}/file` |
| 4 | [`attendance.php`](routes/modules/attendance.php) | 53 | Absensi admin, device, mapping, report, excuses, biometric, export |
| 5 | [`admin-core.php`](routes/modules/admin-core.php) | 128 | Dashboard, profil, superadmin, permissions, role, settings, tema, analytics, log, notifikasi, push, user-management, role-permissions, email verify |
| 6 | [`students.php`](routes/modules/students.php) | 64 | Guru, siswa, kelulusan, jadwal pelajaran (admin + siswa) |
| 7 | [`academic.php`](routes/modules/academic.php) | 58 | Sarpras, sarana, barcode/QR, laporan (termasuk `admin/sarpras/reports/overview`) |
| 8 | [`osis.php`](routes/modules/osis.php) | 47 | OSIS admin, voting, hasil, publik OSIS |
| 9 | [`content.php`](routes/modules/content.php) | 71 | CMS pages, events, buku tamu, testimoni, Instagram admin, berita, docs, testimoni publik |
| — | [`auth.php`](routes/auth.php) | 16 + 14 (resource expansion) | Breeze auth — route `register` dikomentari |

**Total terverifikasi: 510 route** (480 deklarasi eksplisit + 16 auth + 14 hasil ekspansi `Route::resource`).

> Kenaikan 491 → 492 berasal dari perbaikan bug duplikasi route name `admin.sarpras.reports`: route [`SarprasController::reports()`](app/Http/Controllers/SarprasController.php) dipindah ke URI `admin/sarpras/reports/overview` dengan name `admin.sarpras.reports.overview` sehingga kedua route kini hidup berdampingan.
>
> Kenaikan 492 → **508** berasal dari enhancement modul surat FASE 1–4 (2026-12-05): [`letters.php`](routes/modules/letters.php) naik dari **12 → 28 route** (+16 = 5 route CRUD surat keluar, 3 route CRUD surat masuk, 3 route setting/reset nomor, 3 route edit nomor, 2 route upload/print yang sudah dihitung ulang dalam deklarasi). Rincian: 12 route surat keluar + 7 route surat masuk + 3 route setting + 6 route format = **28**.
>
> Kenaikan 508 → **510** berasal dari R12 (2026-12-05): `admin.letters.out.file` (`GET admin/surat/out/{letter}/file`) dan `admin.letters.in.file` (`GET admin/surat/in/{letter}/file`) ditambahkan ke [`letters.php`](routes/modules/letters.php) sehingga modul surat menjadi **30 route**. Verifikasi terukur: `php artisan route:list --path=admin/surat` mencetak `Showing [30] routes` (13 surat keluar + 8 surat masuk + 3 setting + 6 format).

> ⚠️ **URUTAN `require` TIDAK BOLEH DIUBAH.** Urutan modul mencerminkan urutan registrasi saat [`routes/web.php`](routes/web.php) masih monolit. Laravel memilih route pertama yang cocok, sehingga menukar urutan bisa membuat wildcard (mis. `admin/pages/{page}`) menelan URI statis modul lain.

---

## 📨 Modul Surat (E-Surat)

Modul surat menempati **30 route** di [`routes/modules/letters.php`](routes/modules/letters.php) (13 surat keluar + 8 surat masuk + 3 setting nomor + 6 format surat). Verifikasi terukur: `php artisan route:list --path=admin/surat` → `Showing [30] routes`. Controller: [`LetterOutController`](app/Http/Controllers/LetterOutController.php), [`LetterInController`](app/Http/Controllers/LetterInController.php), [`LetterNumberSettingController`](app/Http/Controllers/LetterNumberSettingController.php), [`LetterFormatController`](app/Http/Controllers/LetterFormatController.php).

### Fitur yang tersedia (FASE 1–4, 2026-12-05)

| # | Fitur | Implementasi |
| --- | --- | --- |
| 1 | **Kolom FILE + tombol "Lihat"** di daftar & detail surat keluar | [`out/index.blade.php`](resources/views/admin/letters/out/index.blade.php) (colspan 6→7), panel file di [`out/show.blade.php`](resources/views/admin/letters/out/show.blade.php) (Lihat File + Unduh, empty state "Upload Scan"). Pola URL (R12): `route('admin.letters.out.file', $letter->id)` — **bukan** lagi `asset('storage/' . $letter->file_path)` |
| 2 | **CRUD surat keluar** | [`LetterOutController::edit/update/destroy`](app/Http/Controllers/LetterOutController.php) + [`out/edit.blade.php`](resources/views/admin/letters/out/edit.blade.php). Route: `out/{letter}/edit` (GET), `out/{letter}` (PUT), `out/{letter}` (DELETE). **Hard delete** (model `Letter` TIDAK memakai `SoftDeletes`) yang juga menghapus file fisik di disk `public` dan baris `LetterActivityLog`. Audit berbasis diff (hanya dicatat saat ada perubahan nyata) |
| 3 | **Edit nomor surat yang sudah di-generate** | [`LetterOutController::editNumber/updateNumber`](app/Http/Controllers/LetterOutController.php) + [`out/edit-number.blade.php`](resources/views/admin/letters/out/edit-number.blade.php). Route: `out/{letter}/edit-number` (GET), `out/{letter}/number` (PUT). Validasi unik `Rule::unique('letters','letter_number')->ignore($id)->where(type)`; menyimpan `is_number_manual = true`; `original_letter_number` diisi **hanya jika masih kosong** (nomor asli tidak pernah ditimpa); `LetterActivityLog` action `number_edited` berisi nomor lama→baru + alasan. Memakai `forceFill()->save()` karena `$fillable` model sengaja tidak diubah |
| 4 | **Setting & reset nomor surat** | [`LetterNumberSettingController`](app/Http/Controllers/LetterNumberSettingController.php) (`index/resetForm/reset`) + [`settings/index.blade.php`](resources/views/admin/letters/settings/index.blade.php) & [`settings/reset.blade.php`](resources/views/admin/letters/settings/reset.blade.php). Route: `settings`, `settings/reset` (GET), `settings/reset` (POST, `throttle:10,1`). Dilindungi `permission:surat.settings` (superadmin saja). Mode reset: `year` (butuh `year`), `month` (butuh `year` + `month` 1..12), `all` (semua counter lintas tahun & bulan; R10), `manual` (alias lama `all`, dipertahankan demi kompatibilitas). **Konfirmasi wajib mengetik literal `RESET`** |
| 5 | **CRUD surat masuk** | [`LetterInController::edit/update/destroy`](app/Http/Controllers/LetterInController.php) + [`in/edit.blade.php`](resources/views/admin/letters/in/edit.blade.php). Guard `if ($letter->type !== 'incoming') abort(404)`. `update()` **tidak pernah** menulis `letter_number`/`reference_number`/`file_path`. Hard delete + hapus file + hapus activity logs. Tombol Edit/Hapus dengan `@can` di `in/index.blade.php` & `in/show.blade.php` |
| 6 | **`LetterNumberingService`** | [`app/Services/Letter/LetterNumberingService.php`](app/Services/Letter/LetterNumberingService.php) — lihat aturan keselamatan di bawah |
| 7 | **Guard wajib-scan (ATURAN BISNIS, bukan bug)** | [`LetterOutController::store()`](app/Http/Controllers/LetterOutController.php:118) — `if ($lastLetter && !$lastLetter->file_path) return back()->withErrors(['error' => ...])` (baris 118–120). Nomor surat baru **tidak terbit** sebelum scan surat sebelumnya diunggah, agar nomor tidak menumpuk tanpa arsip. Dikunci oleh test `outgoing letter number is blocked until previous letter scan is uploaded` & `outgoing letter number is issued after previous letter scan is uploaded` di [`tests/Feature/LetterControllerTest.php`](tests/Feature/LetterControllerTest.php) |

### Aturan keselamatan `LetterNumberingService`

- `nextNumberPreview()` / `previewForFormat()` bersifat **READ-ONLY** — hanya membaca `letter_counters` **tanpa** `lockForUpdate` dan **tanpa** increment; menduplikasi logika `renderNumber()` + `intToRoman()` dari `store()` sehingga preview = nomor yang akan terbit.
- `resetCounter()` **HANYA** menulis `letter_counters.current_value = 0`; **TIDAK PERNAH** meng-UPDATE/DELETE tabel `letters` (nomor yang sudah terbit tetap utuh di riwayat), tidak menghapus baris counter, memakai `DB::transaction` + `lockForUpdate()`, dan membuat **1 baris audit `letter_counter_resets` per counter** yang di-reset.

### 🔒 Integritas Penomoran (R9–R12, 2026-12-05)

Empat perbaikan struktural yang menutup sisa item audit penomoran di [`plans/surat-keluar-enhancement-plan.md`](plans/surat-keluar-enhancement-plan.md) bagian "STATUS IMPLEMENTASI":

| # | Item | Implementasi |
| --- | --- | --- |
| R9 | Unique index efektif `letter_counters` | Migration [`2026_12_05_000003_make_letter_counters_unique_effective.php`](database/migrations/2026_12_05_000003_make_letter_counters_unique_effective.php) — kolom **VIRTUAL generated** `scope_key = COALESCE(scope_unit_code,'')` + `month_key = COALESCE(month,0)`, unique `(letter_format_id, scope_key, year, month_key)` bernama `counter_unique_effective`; index lama `counter_unique` di-drop. VIRTUAL (bukan STORED) karena SQLite menolak `ALTER TABLE ADD COLUMN` untuk STORED generated column; MySQL 8 tetap mengizinkan unique index pada kolom VIRTUAL. Deteksi duplikat dijalankan **sebelum** pemasangan index: bila duplikat → `warn()` + `return`, index **TIDAK** dipasang, migrasi **tidak** throw. Semantik `month = NULL` **tidak diubah** (dipilih demi [`LetterSeeder`](database/seeders/LetterSeeder.php) & `lastIssuedLetter()`). `down()` idempoten |
| R10 | `period_mode='all'` kini benar-benar lintas tahun | [`LetterOutController::store()`](app/Http/Controllers/LetterOutController.php) + [`LetterNumberingService::previewForFormat()`](app/Services/Letter/LetterNumberingService.php) — filter tahun hanya diterapkan bila `period_mode !== 'all'`. `MODES = ['year','month','all','manual']`, validasi `in:year,month,all,manual`, normalisasi `all`/`manual` → `year = month = null`. Radio UI `manual` di [`settings/reset.blade.php`](resources/views/admin/letters/settings/reset.blade.php) diubah menjadi `all`. Bukti test: "reset mode all resets counters across years" PASS (counter 2025, 2026, 2026-03 → 0, 3 baris audit `mode='all'`), "reset mode year does not touch other years" PASS |
| R11 | `letters.letter_number` unique per `type` | Migration [`2026_12_05_000004_add_unique_letter_number_index.php`](database/migrations/2026_12_05_000004_add_unique_letter_number_index.php) — unique `(type, letter_number)` bernama `letters_letter_number_unique`, sejalan dengan `Rule::unique('letters','letter_number')->ignore($id)->where(fn ($q) => $q->where('type', ...))`. Bila duplikat (`GROUP BY type, letter_number HAVING COUNT(*) > 1`) → `warn()` + `return`, index tidak dipasang, migrasi tidak gagal. Audit **read-only**: `php artisan letters:duplicate-numbers` ([`FindDuplicateLetterNumbers`](app/Console/Commands/FindDuplicateLetterNumbers.php)) — exit `FAILURE` bila ada duplikat, cetak tabel + saran perbaikan lewat UI "Edit Nomor Surat" |
| R12 | File scan surat ber-guard otorisasi | Route `admin.letters.out.file` (`GET admin/surat/out/{letter}/file`, `permission:surat.out.view`) & `admin.letters.in.file` (`GET admin/surat/in/{letter}/file`, `permission:surat.in.view`), keduanya dideklarasikan **SEBELUM** wildcard `{letter}`. `showFile()` di [`LetterOutController`](app/Http/Controllers/LetterOutController.php) & [`LetterInController`](app/Http/Controllers/LetterInController.php) memakai `Storage::disk('public')->response()` + verifikasi tipe surat, `file_path` tidak kosong, dan file benar-benar ada di disk (selain itu `abort(404)`). 4 view (`out/index`, `out/show`, `in/index`, `in/show`) diganti dari `asset('storage/' . $letter->file_path)` → `route(...)`; [`LetterFileAccessTest`](tests/Feature/LetterFileAccessTest.php) 8 passed |

> 🔒 **Catatan keamanan (R12)**: `asset('storage/' . $letter->file_path)` sebelumnya dapat diakses **siapa pun** yang tahu URL-nya (storage symlink publik), tanpa login dan tanpa permission. Sekarang akses berkas scan wajib login **dan** memegang permission modul surat (`surat.out.view` / `surat.in.view`); ketidakcocokan tipe/nomor/keberadaan file → `404`. Risiko residual: berkas fisik tetap berada di disk `public` sehingga jalur `/storage/...` masih bisa terbuka bila symlink publik terbuka — mitigasi penuh (pindah ke disk `local` + streaming) sengaja ditunda agar tidak mengubah alur unggah yang sudah berjalan.

### Tabel & kolom baru

| Objek | Isi |
| --- | --- |
| Migration [`2026_12_05_000001_add_manual_number_fields_to_letters_table.php`](database/migrations/2026_12_05_000001_add_manual_number_fields_to_letters_table.php) | `letters.is_number_manual` (boolean, default false, setelah `letter_number`), `letters.original_letter_number` (string nullable), index `letters_letter_number_index` |
| Migration [`2026_12_05_000002_create_letter_counter_resets_table.php`](database/migrations/2026_12_05_000002_create_letter_counter_resets_table.php) + model [`LetterCounterReset`](app/Models/LetterCounterReset.php) | `letter_format_id` (nullOnDelete), `scope_unit_code`, `year`, `month`, `previous_value`, `new_value`, `mode`, `reason`, `user_id` (nullOnDelete), index `['year','month']` |

### Matriks permission modul surat

Permission baru pada siklus ini **hanya satu**: `surat.out.edit_number` ([`PermissionSeeder`](database/seeders/PermissionSeeder.php)).

| Permission | Admin | Superadmin | Keterangan |
| --- | --- | --- | --- |
| `surat.in.view`, `surat.in.create`, `surat.in.edit` | ✅ | ✅ | CRUD surat masuk (non-destruktif) |
| `surat.out.view`, `surat.out.create`, `surat.out.upload`, `surat.out.print`, `surat.out.edit` | ✅ | ✅ | Operasi surat keluar non-destruktif |
| `surat.in.delete` | ❌ | ✅ | Menghapus surat menghilangkan jejak audit |
| `surat.out.delete` | ❌ | ✅ | Idem — butuh otoritas tertinggi |
| `surat.out.edit_number` | ❌ | ✅ | Mengubah nomor terbit berisiko duplikasi penomoran resmi |
| `surat.settings` | ❌ | ✅ | Setting & reset counter nomor |

> Role `admin` **tidak** hanya memegang 22 permission surat/attendance. Seeder kini membentuk himpunan **deterministik 143 dari 147** permission total untuk role `admin`, sehingga hasil instalasi bersih **=** kondisi produksi. Lihat subbagian "Himpunan permission admin (deterministik 143)" di bawah.

#### Himpunan permission admin (deterministik 143)

| Aspek | Fakta |
| --- | --- |
| Sumber kebenaran | Himpunan eksplisit `$adminModulePermissionNames` (**143 nama**) di [`PermissionSeeder`](database/seeders/PermissionSeeder.php) baris ~1201–1304, disusun dari enumerasi gate `role:admin\|superadmin` di [`routes/modules/`](routes/modules) + permission operasional modul |
| Himpunan otoritatif (untuk pembersihan) | `PermissionSeeder::authoritativePermissionNames()` — **147 nama** = 129 dari `permissionDefinitions()` (PermissionSeeder) + 18 dari `RoleSeeder::permissionNames()` (`{module}.{action}` untuk instagram/pages/guru/siswa/osis/lulus/sarpras). Dipakai ulang oleh command [`permissions:prune-orphans`](app/Console/Commands/PruneOrphanPermissions.php) — **tidak** ada duplikasi daftar |
| Total permission — DB **bersih** | **147** (superadmin memegang seluruhnya) |
| Milik role `admin` — DB **bersih** | **143** = 147 − 4 permission surat khusus superadmin (`surat.settings`, `surat.out.delete`, `surat.out.edit_number`, `surat.in.delete`) |
| Total permission — DB **tercemar** (pernah menjalankan `RolePermissionSeeder`) | **151** = 147 deklarasi + 4 orphan (`themes.view`, `themes.edit`, `users.read`, `users.update`) |
| Milik role `admin` — DB **tercemar** (sebelum seeder diperbaiki) | **145** = 143 + `themes.view` + `themes.edit` (hanya `users.read`/`users.update` yang dulu dicabut) |
| Milik role `admin` — DB **tercemar** setelah `PermissionSeeder` dijalankan ulang | **143** — seeder mencabut SEMUA permission non-otoritatif (log: `Revoked non-authoritative permissions from admin role: themes.view, themes.edit`) |
| Superadmin di DB tercemar | tetap **151** selama baris orphan belum dihapus — superadmin memang memegang semua permission yang ADA di DB |
| Penghapusan baris orphan | **TIDAK** dilakukan seeder (seeder tidak menghapus baris `permissions`). Jalankan `php artisan permissions:prune-orphans --prune --force` → total kembali **147**, superadmin **147** |
| Warn `Admin module permissions NOT FOUND in DB (...)` | **Penanda bug gate**, bukan kegagalan seeder: route meminta nama permission yang belum dideklarasikan → `CheckPermission` → `PermissionDoesNotExist` → 403 |
| Artefak `RolePermissionSeeder` | `users.read` / `users.update` dicabut via `$adminLegacyArtifactNames`; **semua** nama non-otoritatif lain (mis. `themes.view`/`themes.edit`) dicabut otomatis via `reject(fn ($p) => !in_array($p->name, $authoritativeNames, true))` — sehingga orphan masa depan ikut bersih tanpa hardcode |
| Idempoten | Dijalankan 2× hasil tetap **143**; setelah `RolePermissionSeeder` tercemar, seeder ini **memulihkan** role admin ke 143 |
| Nama permission tema | **HANYA** singular: `theme.view` (lihat) & `theme.manage` (kelola). Bentuk plural `themes.view`/`themes.edit` sudah dihapus dari route maupun himpunan admin |

### ⚠️ Route ordering

Route statis `out/{letter}/file`, `out/{letter}/edit`, `out/{letter}/edit-number` dan `in/{letter}/file`, `in/{letter}/edit` **WAJIB** dideklarasikan **SEBELUM** wildcard `GET out/{letter}` / `GET in/{letter}`. Bila wildcard lebih dulu, URI `.../file` akan tertangkap sebagai `{letter}` bernilai `"file"` → `404` dari controller. Komentar penjaga urutan sudah ada di dalam [`letters.php`](routes/modules/letters.php).

### ✅ Known issue modul surat — SUDAH DIPERBAIKI (2026-12-05)

Dua cacat yang sebelumnya terdaftar sebagai "belum diperbaiki" kini **sudah diperbaiki**:

| # | Lokasi | Perbaikan |
| --- | --- | --- |
| 1 | [`resources/views/pages/templates/contact.blade.php`](resources/views/pages/templates/contact.blade.php) | **Tidak lagi** memanggil `route('contact.store')` yang tidak terdefinisi — halaman kini menjadi panel info-kontak berbasis `theme_config()` (`address` baris 89, `phone` 95, `email` 108, `working_hours` 121–122, `whatsapp` 127). Tidak ada lagi 500. |
| 2 | [`resources/views/admin/letters/out/pdf.blade.php`](resources/views/admin/letters/out/pdf.blade.php) | KOP kini memakai `theme_config('name')` ?: `config('app.name')` (baris 79), `theme_config('address')` (80), `theme_config('phone')` (81), `theme_config('email')` (82), `theme_config('kepala_sekolah.name')` (83) dengan **fallback ke string statis**. Identitas salah dan NIP fiktif `19800101 200001 1 001` sudah dihapus. |

### 🙈 Tombol Cetak Surat Disembunyikan (sementara)

Blok `@can('surat.out.print')` di [`resources/views/admin/letters/out/show.blade.php`](resources/views/admin/letters/out/show.blade.php:20) dibungkus **komentar Blade** (`{{-- ... --}}`, baris 20–29).

| Item | Status |
| --- | --- |
| Route `admin.letters.out.print` | ✅ **tetap ada** |
| `LetterOutController::print()` | ✅ **tetap ada** |
| Permission `surat.out.print` | ✅ **tetap ada** (admin & superadmin) |
| Tombol "Cetak" di UI | ❌ **tidak tampil** |

> Alasan: fokus sementara ke fitur penomoran surat. Untuk mengaktifkan kembali, hapus pembungkus komentar Blade tersebut — **tidak** perlu mengubah route, controller, atau permission.

---

## 🔧 Perintah Umum

```bash
# Jalankan server
php artisan serve

# Clear cache
php artisan cache:clear
php artisan view:clear
php artisan config:clear

# Seed theme defaults
php artisan tinker --execute="app(\App\Services\StaticPageGenerator::class)->generate()"

# Check syntax PHP
php -l app/Http/Controllers/LandingController.php

# Database migration
php artisan migrate
php artisan db:seed

# Modul surat — audit nomor duplikat (READ-ONLY, jalankan SETELAH update.sh / pull)
php artisan letters:duplicate-numbers

# Bersihkan permission yatim (sisa RolePermissionSeeder). Dry-run default:
php artisan permissions:prune-orphans
php artisan permissions:prune-orphans --prune --force   # benar-benar hapus

# Attendance commands
php artisan attendance:mark-alpha              # Tandai alpha otomatis (default: hari ini)
php artisan attendance:mark-alpha --date=2026-08-15  # Tandai alpha untuk tanggal tertentu
php artisan attendance:notify --summary        # Kirim rekap harian ke admin
php artisan attendance:notify --late           # Kirim notifikasi keterlambatan
php artisan attendance:notify --excuse         # Kirim notifikasi izin pending

# Scheduler (tambahkan di crontab production)
# * * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1

# Update produksi (SATU-SATUNYA jalur yang aman)
bash update.sh --theme telkom
# Seeder tambahan dijalankan manual SETELAH update.sh selesai
php artisan db:seed --class=PageSeeder --force
php artisan db:seed --class=PermissionSeeder --force
```

> ⚠️ **Jangan** menambahkan langkah deploy ad-hoc di luar [`update.sh`](update.sh) (mis. `git pull` manual + `composer install` manual). Script itu memegang guard, maintenance mode, trap rollback, dan smoke test `artisan about`. `RolePermissionSeeder` **tidak boleh** dipanggil dari mana pun.

---

## 🔁 Alur Update & Deploy

[`update.sh`](update.sh) adalah **satu-satunya jalur update produksi**. Jaminan yang dipegang script ini:

| Jaminan | Mekanisme |
| --- | --- |
| `git pull` tidak pernah gagal senyap | Guard perubahan lokal sebelum pull ([`update.sh`](update.sh) baris 406–485): perubahan **mode saja** → auto `git checkout -- <file>` (baris 464–465); perubahan **isi nyata** → script **BERHENTI** + instruksi `git stash push -u <file>` (baris 471–476). Konflik merge terdeteksi lebih awal (baris 416–423). |
| `php artisan` dijamin hidup setelah update | `bootstrap/cache/packages.php` + `services.php` dipurge **sebelum** `composer install` (baris 548–549, alasan di baris 535–544) dan sesudah `artisan down` (baris 555–558); `package:discover` dijalankan sesudahnya dengan retry sekali (baris 581–588); smoke test `artisan about` + auto-recover sekali (baris 597–603). |
| Situs tidak tertinggal maintenance | `artisan down` sebelum composer/migrate (baris 555–558); `trap` rollback ([`update.sh`](update.sh) baris 292–361) menjalankan `artisan up` di **jalur sukses maupun gagal** (baris 329–333 rollback, baris 780–786 jalur sukses). |

#### Urutan deploy modul surat (R11)

> ⚠️ **KOREKSI 2026-12-06 — urutan lama SALAH.** Dokumentasi sebelumnya menyuruh menjalankan `php artisan letters:duplicate-numbers` **SEBELUM** `update.sh`. Itu **mustahil**: perintahnya baru ada setelah commit di-pull. Di produksi perintah itu gagal dengan `There are no commands defined in the "letters" namespace` (bukti nyata dari deploy 2026-12-06).

**Urutan yang BENAR:**

```bash
bash update.sh --theme telkom              # menarik commit + memasang migrasi
                                           # (R11 fail-safe: warn+skip bila duplikat)
php artisan letters:duplicate-numbers      # audit SETELAH pull
                                           # BERSIH = index sudah terpasang
```

Penjelasan: `letters:duplicate-numbers` adalah **audit pasca-deploy**, bukan prasyarat. Migration R11 dijalankan oleh `update.sh` dan bersifat **fail-safe** — bila menemukan duplikat ia mencetak `warn()` lalu `return` tanpa memasang index, sehingga deploy produksi tidak pernah terblokir. Bila audit menemukan duplikat: migrasi R11 **sudah** skip index saat deploy; perbaiki nomor lewat UI "Edit Nomor Surat", lalu jalankan `php artisan migrate` ulang untuk memasang index.

Pemakaian:

```bash
bash update.sh --theme telkom     # atau: bash update.sh --theme maudu
PHP_BIN=/www/server/php/83/bin/php bash update.sh --theme maudu   # bila PHP tidak di PATH
```

> Seeder tambahan (mis. `PageSeeder`, `PermissionSeeder`) dijalankan **manual setelah** `update.sh` selesai — bukan di dalam script. Lihat aturan 28 di bagian Hal Penting.

#### Urutan pembersihan permission orphan (pasca-deploy, 2026-12-06)

DB produksi yang pernah menjalankan `RolePermissionSeeder` menyimpan 4 permission yatim (`themes.view`, `themes.edit`, `users.read`, `users.update`) sehingga total = **151** (bukan 147) dan role `admin` = **145** (bukan 143).

```bash
bash update.sh --theme telkom                              # 1. pull + migrate
php artisan db:seed --class=PermissionSeeder --force       # 2. cabut non-otoritatif dari admin → 143
php artisan permissions:prune-orphans                      # 3. dry-run: lihat 4 orphan
php artisan permissions:prune-orphans --prune --force      # 4. hapus baris orphan → total 147
```

> `PermissionSeeder` **hanya mencabut** orphan dari role admin (baris permission tetap ada). Penghapusan baris `permissions` dilakukan **terpisah** oleh `permissions:prune-orphans --prune --force`. Setelah keduanya: total = 147, admin = 143, superadmin = 147.

---

## 🧩 Konfirmasi Destruktif

Semua konfirmasi aksi destruktif memakai **modal aplikasi**, bukan `confirm()` / `alert()` native.

| Bagian | Implementasi |
| --- | --- |
| Komponen modal | [`resources/views/components/confirm-modal.blade.php`](resources/views/components/confirm-modal.blade.php) — `<x-confirm-modal />`, native `<dialog>` + `showModal()` (baris 255) + Alpine, CSS inline, **tanpa CDN baru** |
| Komponen toast | [`resources/views/components/app-toast.blade.php`](resources/views/components/app-toast.blade.php) — `window.appToast(message, type)` (baris 139) dan `window.appAlert(...)` (baris 174) |
| Cara pakai | `<form data-confirm="..." data-confirm-title="..." data-confirm-label="..." data-confirm-cancel-label="..." data-confirm-variant="danger">` atau `<a data-confirm="...">` (lihat dokumentasi di kepala komponen, baris 11–18) |
| Handler global | Mengintersepsi fase **capture** untuk `form[data-confirm]` (baris 354–383) dan link/tombol non-submit (baris 384–451); kompatibilitas inline `confirm()` lama diubah jadi `data-confirm` (baris 452–485) |
| Sifat **fail-closed** | Bila komponen modal tidak ada di halaman, konfirmasi **DITOLAK** + `console.error` — **tidak** fallback ke `confirm()` native |
| Layout terdaftar (7) | `layouts/app` (baris 106/109), `layouts/guest-book` (66/67), `layouts/guest` (31/32), `components/osis-public/layout` (61/62), `layouts/landing` (109/110), `layouts/telkom` (498/499), `layouts/maudu` (177/178) |

**Larangan**: jangan menambahkan `onclick="return confirm(...)"`, `onsubmit="return confirm(...)"`, atau `alert(...)` baru. Gunakan `data-confirm` + `<x-confirm-modal />` (lihat aturan 32).

---

## 🚀 Panduan: Menambah Tema Baru (Manual, Tanpa AI)

> **Prinsip**: Menambah tema baru = buat 4 file + set 1 env variable. Tidak perlu mengubah controller, routes, atau ThemeHelper.

### Step 1: Buat Config Tema

Buat file `config/themes/smk_xyz.php` (copy dari `config/themes/telkom.php`):

```php
<?php
// config/themes/smk_xyz.php
return [
    'name'        => 'SMK XYZ',
    'short_name'  => 'SMK XYZ',
    'type'        => 'SMK',
    'tagline'     => 'Sekolah Unggulan',
    'address'     => 'Jl. Contoh No.1, Kota',
    'phone'       => '0812-3456-7890',
    'whatsapp'    => '6281234567890',
    'email'       => 'info@smkxyz.sch.id',
    'ppdb_url'    => 'https://ppdb.smkxyz.sch.id/',

    // Social Media
    'facebook_url'  => 'https://facebook.com/smkxyz',
    'instagram_url' => 'https://instagram.com/smkxyz',
    'youtube_url'   => 'https://youtube.com/@smkxyz',

    // Assets
    'assets_path' => 'assets_smk_xyz',
    'favicon'     => 'assets_smk_xyz/images/favicon.png',
    'logo'        => 'assets_smk_xyz/images/logo.png',
    'logo_light'  => 'assets_smk_xyz/images/logo-light.png',

    // Jurusan
    'jurusan' => [
        ['name' => 'TKJ', 'full_name' => 'Teknik Komputer & Jaringan', 'desc' => '...', 'icon' => 'fas fa-network-wired'],
        ['name' => 'RPL', 'full_name' => 'Rekayasa Perangkat Lunak', 'desc' => '...', 'icon' => 'fas fa-code'],
    ],

    // Menu Navigasi (URL pakai format 'route:name' untuk route Laravel)
    'menu' => [
        [
            'label' => 'Profil',
            'url'   => '#',
            'children' => [
                ['label' => 'Tentang Kami', 'url' => 'route:pages.public.show,tentang-smk'],
                ['label' => 'Visi & Misi',  'url' => 'route:pages.public.show,visi-misi'],
            ],
        ],
        [
            'label' => 'Berita',
            'url'   => 'route:berita.public.index',
        ],
        [
            'label' => 'E-Lulus',
            'url'   => 'route:public.graduation.check',
        ],
    ],

    // CTA
    'cta_title'       => 'Pendaftaran Siswa Baru',
    'cta_button_url'  => 'https://ppdb.smkxyz.sch.id/',
    'cta_button_text' => 'Daftar Sekarang',

    // Working Hours
    'working_hours' => ['days' => 'Senin - Sabtu', 'hours' => '07:00 - 15:00 WIB'],
];
```

### Step 2: Register di Theme Registry

Buka `config/themes.php`, tambah entry di array `available`:

```php
// config/themes.php → available array
'smk_xyz' => [
    'name'        => 'SMK XYZ',
    'short_name'  => 'SMK XYZ',
    'type'        => 'SMK',
    'view'        => 'smk_xyz',           // nama view landing page
    'layout'      => 'layouts.smk_xyz',   // nama layout
    'assets_path' => 'assets_smk_xyz',
    'components'  => 'components.smk_xyz',
    'colors'      => ['primary' => '#ff0000', 'secondary' => '#cc0000'],
    'defaults'    => [
        'favicon'    => 'assets_smk_xyz/images/favicon.png',
        'logo'       => 'assets_smk_xyz/images/logo.png',
        'logo_light' => 'assets_smk_xyz/images/logo-light.png',
    ],
],
```

### Step 3: Buat Layout

Buat `resources/views/layouts/smk_xyz.blade.php` (copy dari `layouts/telkom.blade.php`, lalu customize):

```html
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle ?? theme_config('name') }} - {{ config('app.name') }}</title>

    <!-- ⭐ Favicon otomatis benar via theme_image() -->
    <link rel="icon" type="image/x-icon" href="{{ theme_image('favicon', theme_info('defaults.favicon')) }}">

    <!-- CSS tema -->
    <link rel="stylesheet" href="{{ asset(theme_info('assets_path') . '/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset(theme_info('assets_path') . '/css/style.css') }}">
</head>
<body>
    {{-- Header --}}
    @include('components.smk_xyz.header')

    {{-- Content --}}
    @yield('content')

    {{-- Footer --}}
    @include('components.smk_xyz.footer')

    <!-- JS -->
    <script src="{{ asset(theme_info('assets_path') . '/js/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
```

### Step 4: Buat Landing Page

Buat `resources/views/smk_xyz.blade.php`:

```html
@extends(theme_info('layout'))

@section('content')
    {{-- Hero Section --}}
    <section class="hero">
        <h1>{{ theme_config('name') }}</h1>
        <p>{{ theme_config('tagline') }}</p>
        <a href="{{ theme_config('cta_button_url') }}">{{ theme_config('cta_button_text') }}</a>
    </section>

    {{-- Jurusan/Program --}}
    @foreach(theme_config('jurusan', []) as $j)
        <div class="card">
            <i class="{{ $j['icon'] }}"></i>
            <h3>{{ $j['full_name'] }}</h3>
            <p>{{ $j['desc'] }}</p>
        </div>
    @endforeach
@endsection
```

### Step 5: Buat Header & Footer Components

```bash
mkdir -p resources/views/components/smk_xyz
```

Buat `resources/views/components/smk_xyz/header.blade.php` — menu otomatis render dari `theme_config('menu')`:

```html
<header>
    <a href="{{ route('landing') }}">
        <!-- ⭐ Logo otomatis benar via theme_image() -->
        <img src="{{ theme_image('logo', theme_info('defaults.logo')) }}" alt="{{ theme_config('name') }}">
    </a>
    <nav>
        <ul>
            <li><a href="{{ route('landing') }}">Beranda</a></li>
            @foreach(theme_config('menu', []) as $item)
                @if(isset($item['children']) && count($item['children']) > 0)
                    <li class="dropdown">
                        <a href="{{ resolve_theme_url($item['url'] ?? '#') }}">{{ $item['label'] }}</a>
                        <ul>
                            @foreach($item['children'] as $child)
                                <li><a href="{{ resolve_theme_url($child['url'] ?? '#') }}">{{ $child['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li><a href="{{ resolve_theme_url($item['url'] ?? '#') }}">{{ $item['label'] }}</a></li>
                @endif
            @endforeach
        </ul>
    </nav>
</header>
```

Buat `resources/views/components/smk_xyz/footer.blade.php`:

```html
<footer>
    <img src="{{ theme_image('logo_light', theme_info('defaults.logo_light')) }}" alt="{{ theme_config('name') }}">
    <p>{{ theme_config('address') }}</p>
    <p>{{ theme_config('phone') }}</p>
</footer>
```

### Step 6: Buat Breadcrumb Component (Opsional)

Buat `resources/views/components/smk_xyz/breadcrumb.blade.php`:

```html
@props([
    'title'  => '',
    'image'  => null,
    'items'  => [],
])
<section class="breadcrumb-area" style="background: linear-gradient(135deg, #your-primary 0%, #your-secondary 100%); padding: 80px 0;">
    <div class="container">
        <h1>{{ $title }}</h1>
        @if(count($items) > 0)
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    @foreach($items as $index => $item)
                        @if($index === count($items) - 1)
                            <li class="breadcrumb-item active">{{ $item['label'] }}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>
</section>
```

Usage: `<x-smk_xyz.breadcrumb title="Berita" :items="[['label' => 'Beranda', 'url' => route('landing')], ['label' => 'Berita']]" />`

### Step 7: Buat Assets

```bash
mkdir -p public/assets_smk_xyz/css
mkdir -p public/assets_smk_xyz/js
mkdir -p public/assets_smk_xyz/images
```

Siapkan file-file:

- `public/assets_smk_xyz/css/style.css` — CSS utama
- `public/assets_smk_xyz/css/bootstrap.min.css` — Bootstrap (atau CDN)
- `public/assets_smk_xyz/js/bootstrap.bundle.min.js` — JS Bootstrap
- `public/assets_smk_xyz/images/logo.png` — Logo dark
- `public/assets_smk_xyz/images/logo-light.png` — Logo light
- `public/assets_smk_xyz/images/favicon.png` — Favicon

### Step 8: Set Environment

Edit `.env`:

```env
DEFAULT_THEME=smk_xyz
```

### Step 9: (Optional) View Overrides

Jika ingin custom view untuk halaman tertentu (berita, pages, dll), buat file dengan naming convention:

```
resources/views/berita/public/index-smk_xyz.blade.php    ← override berita index
resources/views/berita/public/show-smk_xyz.blade.php     ← override berita show
resources/views/pages/public/index-smk_xyz.blade.php     ← override pages index
```

> **Tanpa override**: otomatis fallback ke view default (e.g., `berita/public/index.blade.php`)

### Step 10: Upload Branding via Admin (Opsional)

```
Admin → Theme Settings → SMK XYZ → General
├── Upload favicon    → otomatis tampil di semua halaman
├── Upload logo       → otomatis tampil di header/footer
├── Upload logo_light → otomatis tampil di footer
└── Lainnya (headmaster_photo, video_thumbnail, dll)
```

### Step 11: Clear Cache & Test

```bash
php artisan config:clear
php artisan view:clear
php artisan cache:clear
php artisan serve
```

**Testing Checklist:**

- [ ] Landing page (`GET /`)
- [ ] Berita index (`GET /berita`)
- [ ] Berita detail (`GET /berita/{slug}`)
- [ ] Pages index (`GET /pages`)
- [ ] Kegiatan (`GET /kegiatan`)
- [ ] E-Lulus check (`GET /check-graduation`)
- [ ] Header navigation links
- [ ] Footer links
- [ ] Login button
- [ ] Responsive design
- [ ] **Favicon di dashboard admin** (`/admin`)
- [ ] **Favicon di halaman login** (`/login`)
- [ ] **Logo di halaman login**
- [ ] **Favicon di landing page**
- [ ] **Upload favicon via Theme Settings** — muncul di semua halaman

---

## ⚠️ Hal Penting yang Harus Diperhatikan AI

1. **Jangan hapus import yang masih dipakai** — Cek semua usage sebelum menghapus `use` statement
2. **Theme system punya 3-tier image resolution** — Selalu gunakan `theme_image()` untuk favicon/logo. Tier "global site setting" sudah dihapus
3. **`View::share()` digunakan** untuk sharing data global ke semua Blade views
4. **Static pages** di-generate oleh `StaticPageGenerator`, bukan di controller langsung
5. **Partner logos** punya fallback system (lihat `getPartners()` di LandingController)
6. **Storage symlink** harus ada: `php artisan storage:link`
7. **Assets per tema**: `public/assets_telkom/`, `public/assets_maudu/`, `public/assets_{theme}/` — jangan campur aduk
8. **Menu URL format**: Gunakan `route:name` syntax di config (e.g., `'route:berita.public.index'`), bukan `route()` langsung
9. **View naming**: Pattern `{base}-{theme}.blade.php` untuk override per tema
10. **Content Sanitization** — Selalu gunakan [`ContentSanitizer`](app/Services/ContentSanitizer.php) untuk sanitize HTML content CMS sebelum disimpan (mencegah XSS). Sudah diimplementasikan di: BeritaController, PageController, EventController, TestimonialController, SettingsController
11. **Rate Limiting** — Routes sensitif sudah dilindungi throttle middleware (42+ routes). Lihat section Security untuk detail rate limit per route
12. **Security Headers** — Middleware [`SecurityHeaders`](app/Http/Middleware/SecurityHeaders.php) otomatis menambahkan CSP, X-Frame-Options, HSTS, dll. Skip untuk API, webhook, dan file downloads
13. **Attendance Config** — Semua config absensi di [`config/attendance.php`](config/attendance.php), override via env vars `ATTENDANCE_*`. Default yang sudah diselaraskan dengan [`.env.example`](.env.example): `iclock_allow_no_token = false` (fail-closed), `require_user_identity = true`, `cleanup_enabled = false` (fail-safe, karena cleanup menghapus data)
14. **Attendance Scheduler** — `attendance:mark-alpha` berjalan jam 23:00, `attendance:notify --summary` jam 16:00
15. **Breadcrumb Components** — Tersedia per tema: `<x-telkom.breadcrumb>`, `<x-maudu.breadcrumb>`, `<x-admin.breadcrumb>`
16. **Attendance `overtime_minutes`** — Kolom [`attendances.overtime_minutes`](database/migrations/2026_10_22_000001_add_overtime_minutes_to_attendances_table.php) (menit, default 0) diisi otomatis oleh [`AttendanceSync`](app/Console/Commands/AttendanceSync.php) saat lembur terdeteksi, ikut diekspor oleh [`AttendanceExportService`](app/Services/AttendanceExportService.php)
17. **ZKTeco tanpa socket 4370** — Komunikasi device via iClock HTTP (device poll `/iclock/getrequest` → server balas command → `/iclock/devicecmd`); health-check [`BiometricEnrollmentService::testConnection()`](app/Services/ZKTeco/BiometricEnrollmentService.php) berbasis `last_seen_at`. Socket legacy port 4370 sudah dipensiunkan — jangan menambahkan kode yang membuka koneksi TCP ke port 4370
18. **JANGAN menambah definisi route di [`routes/web.php`](routes/web.php)** — file itu hanya berisi `require`. Tambahkan route ke modul domain yang sesuai di [`routes/modules/`](routes/modules)
19. **JANGAN mengubah urutan `require`** di [`routes/web.php`](routes/web.php) — urutan mempengaruhi resolusi wildcard/URI duplikat
20. **JANGAN memakai narasi "4-tier"** untuk `theme_image()` — hanya ada 3 tier; tier `cache('site_setting_*')` sudah dihapus
21. **JANGAN menambah sumber default tema baru** — satu-satunya sumber adalah `config('app.default_theme')` ([`config/app.php`](config/app.php)); registry [`config/themes.php`](config/themes.php) tidak punya key `default`
22. **3 bug terakhir SUDAH DIPERBAIKI (2026-12-05)** — [`CheckPermission`](app/Http/Middleware/CheckPermission.php:30) kini mendukung permission pipe-delimited (semantik OR), [`resources/views/pages/show.blade.php`](resources/views/pages/show.blade.php) kini ADA, dan assertion `tests/Feature/SarprasTest.php::input_is_sanitized` sudah memakai `<script>`/`<iframe>`. **Jangan regresikan ketiganya** — jangan kembalikan `CheckPermission` ke `hasPermissionTo()` tunggal, jangan hapus view `pages/show.blade.php` tanpa alasan, dan jangan ubah assertion kembali ke tag `<b>`
23. **Baseline test suite adalah 0 failed / 448 passed / 1 skipped (1637 assertions)** (diukur ulang 2026-12-06 setelah test aturan wajib-upload scan surat; baseline sebelumnya 1 failed / 446 passed / 1 skipped / 1621 assertions). Suite kini **100% hijau** — test `outgoing letter sequence number increments` yang lama sudah diganti dua test yang mengunci aturan bisnis wajib-scan. Setiap klaim perbaikan harus menyebut baseline baru yang terukur
24. **JANGAN PERNAH** membuat [`LetterNumberingService::resetCounter()`](app/Services/Letter/LetterNumberingService.php) menyentuh (UPDATE/DELETE) tabel `letters` — reset **hanya** menggeser `letter_counters.current_value = 0`. Nomor yang sudah terbit harus tetap utuh di riwayat
25. **JANGAN mengubah urutan route** statis vs wildcard di [`routes/modules/letters.php`](routes/modules/letters.php): `out/{letter}/file`, `out/{letter}/edit` & `out/{letter}/edit-number` harus **sebelum** `GET out/{letter}`; idem `in/{letter}/file` & `in/{letter}/edit` sebelum `GET in/{letter}`
26. **`Letter::$fillable` sengaja TIDAK diperluas** — kolom `is_number_manual` & `original_letter_number` ditulis lewat `forceFill()->save()` di [`LetterOutController::updateNumber()`](app/Http/Controllers/LetterOutController.php). Jangan menambahkannya ke `$fillable` tanpa keputusan eksplisit
27. **Reset nomor surat WAJIB konfirmasi literal `RESET`** (validasi `in:RESET` di [`LetterNumberSettingController::reset()`](app/Http/Controllers/LetterNumberSettingController.php)) — jangan melonggarkan validasi ini
28. **JANGAN memanggil `RolePermissionSeeder` dari script deploy** ([`update.sh`](update.sh) / [`deploy.sh`](deploy.sh)) — seeder itu `@deprecated` dan **DESTRUKTIF**: ia memberi role `admin` semua permission kecuali `users.*` (≈147), sehingga admin mendapat `surat.settings` / `surat.out.delete` / `surat.out.edit_number` / `surat.in.delete` yang seharusnya khusus superadmin. Script deploy hanya boleh menjalankan urutan `RoleSeeder` → `PermissionSeeder` → `AttendanceSettingSeeder`. Bila `RolePermissionSeeder` terlanjur dijalankan di server, jalankan ulang `php artisan db:seed --class=PermissionSeeder --force` untuk mencabut kebocoran (daftar superadmin-only di [`PermissionSeeder`](database/seeders/PermissionSeeder.php) bersifat **otoritatif** — `reject()` saat `syncPermissions`)
29. **`.env.production.telkom` & `.env.production.maudu` HARUS tetap ter-track git** — isinya **100% PLACEHOLDER** (tidak ada nilai rahasia) dan [`deploy.sh`](deploy.sh) baris 132/139/165–167 memakainya sebagai template `.env` untuk instalasi baru. Jangan meng-`git rm --cached` keduanya tanpa mengganti mekanisme template di `deploy.sh`. Keduanya dikecualikan eksplisit di [`.gitignore`](.gitignore) (`!.env.production.telkom`, `!.env.production.maudu`)
30. **Satu kemampuan = satu nama permission** — Jangan menambah nama permission baru di route tanpa mendeklarasikannya di [`PermissionSeeder`](database/seeders/PermissionSeeder.php). Akibatnya `CheckPermission` → `PermissionDoesNotExist` → **403** (bug gate nyata, seperti kasus `themes.view`/`themes.edit` vs `theme.view`/`theme.manage` yang sudah diperbaiki 2026-12-05). Nama permission tema **hanya** singular: `theme.view` & `theme.manage`
31. **Himpunan permission `admin` bersifat deterministik (143)** — Jangan menambah permission ke role `admin` lewat `RolePermissionSeeder` atau script ad-hoc. Sumbernya adalah `$adminModulePermissionNames` + merge non-destruktif, lalu disaring `reject(fn ($p) => !in_array($p->name, PermissionSeeder::authoritativePermissionNames(), true))` di [`PermissionSeeder`](database/seeders/PermissionSeeder.php) sehingga orphan (mis. `themes.view`/`themes.edit` sisa `RolePermissionSeeder`) otomatis dicabut. Verifikasi: `migrate:fresh --seed` harus menghasilkan 143 untuk admin dan 147 untuk superadmin, **tanpa** warn `NOT FOUND`
32. **JANGAN membuat `confirm()`/`alert()` native baru** — Pakai `data-confirm` + `<x-confirm-modal />` (`resources/views/components/confirm-modal.blade.php`) dan `window.appToast()`/`appAlert()` (`resources/views/components/app-toast.blade.php`). Konfirmasi bersifat **fail-closed**: bila komponen tidak ada di layout, aksi ditolak + `console.error`, bukan fallback ke dialog native
33. **JANGAN mengubah kolom `month` di `letter_counters` menjadi `0` untuk menutup `NULL`** — unique index efektif (R9) memakai kolom **VIRTUAL** `scope_key`/`month_key`, sehingga semantik `month = NULL` tetap sah. [`LetterSeeder`](database/seeders/LetterSeeder.php) (`'month' => $format->period_mode == 'month' ? $month : null`) dan `LetterNumberingService::lastIssuedLetter()` (memeriksa `$counter->month !== null`) **tidak boleh** diubah hanya untuk "merapikan" NULL — ubah keduanya hanya dengan keputusan eksplisit
34. **Migration unique index `letters_letter_number_unique` (R11) bersifat fail-safe** — bila duplikat ada, migration mencetak `warn()` + `return`, **TIDAK** throw. Jangan mengubahnya menjadi throw: itu akan memblokir deploy produksi. Urutan yang benar: `bash update.sh --theme telkom` (migrasi R11 jalan, skip bila duplikat) → `php artisan letters:duplicate-numbers` (audit pasca-pull) → bila ada duplikat, perbaiki nomor lewat UI "Edit Nomor Surat" → `php artisan migrate` ulang
35. **Route file surat WAJIB ber-guard permission** (`surat.out.view` / `surat.in.view`) **dan dideklarasikan sebelum wildcard `{letter}`** — jangan mengembalikan penggunaan `asset('storage/' . $letter->file_path)` di Blade mana pun. Akses berkas harus lewat `route('admin.letters.out.file', $letter->id)` / `route('admin.letters.in.file', $letter->id)` → `showFile()` → `Storage::disk('public')->response()` dengan verifikasi tipe surat + keberadaan file
36. **Guard wajib-scan di [`LetterOutController::store()`](app/Http/Controllers/LetterOutController.php:118) adalah ATURAN BISNIS, bukan bug** — nomor surat baru diblokir sampai scan surat sebelumnya diunggah agar nomor tidak menumpuk. Jangan melepas guard ini; bila perilaku diubah, itu keputusan produk eksplisit dan harus disertai perubahan test
37. **Permission yang tidak dideklarasikan seeder adalah ORPHAN** — jangan biarkan menempel di role mana pun. Seeder mencabut otomatis dari admin; baris permission-nya dihapus lewat `php artisan permissions:prune-orphans --prune --force`. Jangan hardcode nama orphan, gunakan [`PermissionSeeder::authoritativePermissionNames()`](database/seeders/PermissionSeeder.php) sebagai satu-satunya sumber kebenaran (147 nama = 129 `permissionDefinitions()` + 18 `RoleSeeder::permissionNames()`)
38. **Audit `letters:duplicate-numbers` dijalankan SETELAH `update.sh`, bukan sebelum** — command-nya baru ada setelah commit di-pull. Urutan lama di dokumentasi pernah salah dan di produksi gagal dengan `There are no commands defined in the "letters" namespace` (2026-12-06)

> 📌 **Catatan terpisah — `npm audit` (BELUM ditangani, di luar release ini):** deploy produksi melaporkan `25 vulnerabilities (5 moderate, 17 high, 3 critical)` dari `npm audit`. Dicatat sebagai item terpisah dan **tidak** termasuk dalam perbaikan permission orphan ini.

### ✅ Dead Code Sudah Dihapus (siklus 2026-12-05)

Keempat controller mati berikut **sudah DIHAPUS** pada siklus perbaikan ini — `git status` mencatat status `D` untuk semuanya, dan **tidak ada referensi aktif tersisa**:

- `app/Http/Controllers/PageManagementController.php`
- `app/Http/Controllers/PageCategoryController.php`
- `app/Http/Controllers/Auth/RegisterController.php`
- `app/Http/Controllers/Auth/RegisteredUserController.php`

Import yatim `use App\Http\Controllers\Auth\RegisteredUserController;` di [`routes/auth.php`](routes/auth.php) dan blok komentar "Registration Routes" di [`routes/modules/admin-core.php`](routes/modules/admin-core.php) juga sudah dibersihkan. Route `register` tetap dikomentari.

View orphan `resources/views/auth/register.blade.php` **juga sudah dihapus** pada siklus yang sama — tidak ada lagi sisa view registrasi mandiri.

Sebaliknya, [`resources/views/pages/show.blade.php`](resources/views/pages/show.blade.php) kini **ADA** (DIBUAT pada siklus 2026-12-05). Sebelumnya file ini hilang sehingga [`PageController::show()`](app/Http/Controllers/PageController.php) (route `admin.pages.show`) gagal dengan `View [pages.show] not found`. View ini adalah tampilan **admin** (bukan pengunjung) dan mengikuti konvensi `<x-app-layout>` + `<x-slot name="header">` seperti `pages/admin.blade.php` & `pages/edit.blade.php`; tampilan publik tetap `pages/public/show.blade.php`.

### ✅ Bug Pre-existing Sudah Diperbaiki (siklus 2026-12-05)

Tiga belas bug pre-existing berikut **sudah DIPERBAIKI dan diverifikasi** pada siklus 2026-12-05:

| # | Lokasi | Masalah lama | Perbaikan |
| --- | --- | --- | --- |
| 1 | [`SarprasReportService::dashboardStats()`](app/Services/Sarpras/SarprasReportService.php) | Filter `whereIn('status', ['pending','dalam_proses'])` — status tidak valid, maintenance berjalan selalu 0 | Filter status valid: `['dijadwalkan','sedang_dikerjakan','dalam_proses']` |
| 2 | [`SarprasController::exportBarangXml()`](app/Http/Controllers/SarprasController.php:1228) | `$barang->kategori->nama` / `$barang->ruang->nama` — kolom tidak ada | `$barang->kategori?->nama_kategori` / `$barang->ruang?->nama_ruang` (null-safe) |
| 3 | [`routes/modules/academic.php`](routes/modules/academic.php:14) | Duplikasi route name `admin.sarpras.reports` dengan URI identik → route pertama hilang | `SarprasController::reports()` dipindah ke URI `admin/sarpras/reports/overview`, name `admin.sarpras.reports.overview` → total route 491 → **492** |
| 4 | [`LetterInController`](app/Http/Controllers/LetterInController.php:69) | `Undefined array key "description"` | `'description' => $validated['description'] ?? null` |
| 5 | [`LetterOutController`](app/Http/Controllers/LetterOutController.php:180) | Bug identik dengan #4 | `'description' => $validated['description'] ?? null` |
| 6 | [`SendSarprasNotifications`](app/Console/Commands/SendSarprasNotifications.php:38) | Status maintenance tidak valid (bug identik dengan #1) | Daftar status diselaraskan dengan status valid |
| 7 | [`resources/views/sarpras/barang-pdf.blade.php`](resources/views/sarpras/barang-pdf.blade.php:120) | `->nama` pada kategori/ruang | `?->nama_kategori` / `?->nama_ruang` |
| 8 | [`LetterFormatController`](app/Http/Controllers/LetterFormatController.php:51) | Akses key yang bisa absen dari `validate()` | Fallback `?? null` (baris 51, 99) dan `$segment['value'] ?? ''` (baris 141) |
| 9 | [`AppServiceProvider`](app/Providers/AppServiceProvider.php) | Rate limiter `api` tidak terpakai (tanpa `routes/api.php`) | `RateLimiter::for('api', ...)` **dihapus**, diganti komentar penjelas |
| 10 | `resources/views/auth/register.blade.php` | View orphan registrasi mandiri | File **dihapus** (controller sudah dihapus, route `register` dikomentari) |
| 11 | [`CheckPermission::handle()`](app/Http/Middleware/CheckPermission.php:30) | Parameter `string $permission` diteruskan **mentah** ke `$user->hasPermissionTo()`; route `permission:settings.view\|settings.manage` menjadi satu string → `PermissionDoesNotExist` → 403. **8 route `admin/settings*` selalu 403 untuk non-superadmin** (bug fungsional produksi) | Parameter dipecah `explode('\|', $permission)` + `trim` + `array_filter`, lalu `$user->hasAnyPermission($permissions)` (pipe = **OR**). Guard `$permissions === []` → 403 (fail-closed), `catch (PermissionDoesNotExist)` → 403, bypass superadmin dipertahankan. Signature `handle(Request $request, Closure $next, string $permission): Response` tidak berubah; permission tunggal berperilaku identik |
| 12 | [`resources/views/pages/show.blade.php`](resources/views/pages/show.blade.php) | View tidak ada → [`PageController::show()`](app/Http/Controllers/PageController.php) gagal `View [pages.show] not found` (route `admin.pages.show`) | File **DIBUAT** mengikuti konvensi project (`<x-app-layout>` + `<x-slot name="header">`, sama seperti `pages/admin.blade.php` & `pages/edit.blade.php`): header judul+slug, tombol Edit/Kembali, panel excerpt+content, sidebar metadata (status, template, kategori, author, timestamp), tautan "Lihat di publik" hanya untuk status `published`. `PageController::show()` **tidak diubah** |
| 13 | `tests/Feature/SarprasTest::input_is_sanitized` | Assertion mengharapkan `<b>` dihapus, padahal [`ContentSanitizer::ALLOWED_TAGS`](app/Services/ContentSanitizer.php) **sengaja mengizinkan** `<b>`; assertion test yang keliru, bukan perilaku aplikasi | Input `deskripsi` kini juga memuat `<iframe src="https://evil.example/xss">`; assert TIDAK mengandung `<script` dan TIDAK mengandung `<iframe`, teks asli (`Test Kategori`, `Bold text`) dipertahankan, assert `<b>Bold text</b>` tetap ada (mendokumentasikan sengaja-diizinkan). `ContentSanitizer`/`ALLOWED_TAGS` **tidak disentuh** |

Infrastruktur test yang juga dilengkapi pada siklus yang sama:

- **4 factory baru**: [`KelulusanFactory`](database/factories/KelulusanFactory.php), [`TestimonialFactory`](database/factories/TestimonialFactory.php) (memakai kolom `is_approved`, bukan `status`), [`PartnerFactory`](database/factories/PartnerFactory.php), [`EventsFactory`](database/factories/EventsFactory.php) → total **14 factory**.
- `HasFactory` ditambahkan ke model [`Partner`](app/Models/Partner.php) dan [`Events`](app/Models/Events.php).
- `RefreshDatabase` ditambahkan ke `tests/Feature/ExampleTest.php` dan `TelkomLandingTest.php`.
- `PermissionSeeder` disisipkan ke `EventControllerTest`, `SettingsControllerTest`, `PageControllerTest`.
- Kolom `user_type` (sudah di-drop dari skema) dihapus dari `SarprasTest`, `RolePermissionTest`, `UserManagementTest` — diganti assertion Spatie role (`hasRole()`).
- `LandingControllerComprehensiveTest`: `'status' => 'approved'` → `'is_approved' => true`.
- `KelulusanFlowTest`: seeding permission `kelulusan.*`, `tahun_ajaran` int → string, `assertSessionHas('error')`.

### ✅ Tidak Ada Lagi Bug Pre-existing Terbuka (2026-12-05)

Per 2026-12-05 **tidak ada bug pre-existing yang terbuka**. Tiga bug terakhir — middleware [`CheckPermission`](app/Http/Middleware/CheckPermission.php:30) pipe-delimited, view `pages/show` yang hilang, dan assertion `SarprasTest::input_is_sanitized` — sudah diperbaiki dan masuk ke tabel 13 item di atas.

Test lama `LetterControllerTest::outgoing letter sequence number increments` sudah **DITULIS ULANG** (2026-12-06). Aturan bisnisnya **tetap berlaku** dan sekarang **dikunci oleh test**: `outgoing letter number is blocked until previous letter scan is uploaded` (surat kedua tidak tercipta, `assertSessionHasErrors(['error'])`, counter tidak naik) + `outgoing letter number is issued after previous letter scan is uploaded` (surat kedua terbit dengan `sequence_number` 2 dan counter naik ke 2 setelah `file_path` surat pertama terisi).

### 🐛 Bug Gate Tema Sudah Diperbaiki (2026-12-05)

| # | Lokasi | Masalah lama | Perbaikan |
| --- | --- | --- | --- |
| 1 | [`routes/modules/admin-core.php`](routes/modules/admin-core.php:170) | Group `admin/settings/themes*` memakai `permission:themes.view` / `permission:themes.edit` (**PLURAL**) yang **tidak pernah dideklarasikan** di `PermissionSeeder` → `PermissionDoesNotExist` → **403**; admin tidak bisa membuka menu Tema pada instalasi bersih | Seluruh 13 route diganti ke nama **singular** yang terbukti dideklarasikan: `theme.view` (7 route baca) & `theme.manage` (6 route ubah/kelola). Komentar penjaga ditambahkan di dalam blok route |
| 2 | [`database/seeders/PermissionSeeder.php`](database/seeders/PermissionSeeder.php) baris ~1279 | Himpunan `$adminModulePermissionNames` masih memuat `'themes.view', 'themes.edit'` → seeder **selalu** mencetak warn `NOT FOUND` palsu | Dua entri plural **dihapus** (145 → **143** nama). Karena keempat permission surat superadmin-only memang tidak ada di himpunan, hasil akhir role `admin` tetap **143**. Seeder kini bersih tanpa warn |

Bukti verifikasi: `php artisan route:list --path=admin/settings/themes` mencetak `CheckPermission:theme.view` (7) dan `CheckPermission:theme.manage` (6); `hasAnyPermission(['theme.view'])` & `hasAnyPermission(['theme.manage'])` bernilai **true** untuk role `admin` maupun `superadmin` pada DB SQLite hasil `migrate:fresh --seed`.

> Item struktural penomoran **R9–R12 sudah SELESAI** (2026-12-05) — lihat subbagian "🔒 Integritas Penomoran (R9–R12)" di bagian Modul Surat dan [`plans/surat-keluar-enhancement-plan.md`](plans/surat-keluar-enhancement-plan.md) bagian "Item struktural R9–R12 — ✅ SELESAI". Risiko residual yang masih terbuka hanyalah berkas fisik pada disk `public` (lihat catatan keamanan R12).

### 🧪 Baseline Test Suite (pembanding masa depan)

Full test suite terakhir (2026-12-06, setelah perbaikan permission non-otoritatif + command `permissions:prune-orphans`): **0 failed / 455 passed / 1 skipped (1683 assertions)** — diukur dengan `php artisan test` (durasi 373,03 detik). **Suite 100% hijau** — tidak ada lagi kegagalan yang tersisa.

Riwayat tahap:

| Tahap | Hasil |
| --- | --- |
| Sebelum siklus perbaikan Desember 2026 dimulai | 67 failed / 350 passed / 1 skipped (1359 assertions) |
| Setelah perbaikan 10 bug + infrastruktur test | 11 failed / 406 passed / 1 skipped (1484 assertions) |
| Setelah perbaikan 3 bug terakhir | 1 failed / 416 passed / 1 skipped (1495 assertions) |
| Setelah enhancement modul surat FASE 1–4 (+20 test) | **1 failed / 436 passed / 1 skipped (1594 assertions)** |
| Setelah R9–R12 (integritas penomoran surat) | **1 failed / 446 passed / 1 skipped (1621 assertions)** |
| Setelah test aturan wajib-upload scan surat (2026-12-06) | **0 failed / 448 passed / 1 skipped (1637 assertions)** |
| Setelah perbaikan permission non-otoritatif + `permissions:prune-orphans` (2026-12-06) | **0 failed / 455 passed / 1 skipped (1683 assertions)** |

Kegagalan terakhir (`LetterControllerTest::outgoing letter sequence number increments`) **sudah beres** (2026-12-06) dengan cara **memperbaiki test**, bukan melonggarkan aturan bisnis. Test lama mengunci perilaku yang salah: ia membaca `$letter2->sequence_number` padahal sistem — sesuai aturan bisnis — sengaja memblokir penerbitan nomor baru sampai scan surat sebelumnya diunggah (`LetterOutController::store()` baris 118–120). Test itu dipecah menjadi dua:

- `outgoing letter number is blocked until previous letter scan is uploaded` — surat kedua **tidak tercipta**, `assertSessionHasErrors(['error'])`, jumlah baris `letters` `type='outgoing'` tidak bertambah, dan `letter_counters.current_value` tetap 1 (nomor tidak "dibakar").
- `outgoing letter number is issued after previous letter scan is uploaded` — setelah `file_path` surat pertama terisi (scan diunggah), surat kedua terbit dengan `sequence_number` 2, `letter_number` berbeda (`/002/UND/2026`), dan `letter_counters.current_value` naik ke 2.

**Perbandingan dengan baseline sebelumnya (0 failed / 448 passed / 1 skipped / 1637 assertions):** selisih menjadi **0 failed / 455 passed / 1 skipped / 1683 assertions**. [`tests/Feature/PermissionPruneOrphanTest.php`](tests/Feature/PermissionPruneOrphanTest.php) menambah **7 test** (+7 passed: 448 → 455) dan **46 assertions** (1637 → 1683). `1 skipped` adalah pre-existing dan tidak berubah.

> ✅ Suite **100% hijau** — tidak ada kegagalan tersisa. Rincian per item ada di [`plans/project-onboarding-analysis.md`](plans/project-onboarding-analysis.md) bagian "Pembaruan: Siklus Perbaikan (Desember 2026)".

#### Filter test yang dijalankan pada siklus perbaikan gate tema (2026-12-05) — SEMUA HIJAU

| Filter | Hasil |
| --- | --- |
| `--filter=Permission` | **19 passed** (34 assertions) |
| `--filter=RolePermissionTest` | **10 passed** (19 assertions) |
| `--filter=SettingsControllerTest` | **9 passed** (17 assertions) |
| `--filter=SarprasTest` | 18 passed |
| `--filter=EventControllerTest` | 14 passed |
| `--filter=PageControllerTest` | 16 passed |
| `--filter=LetterOutCrudTest` | 7 passed |
| `--filter=LetterInCrudTest` | 6 passed |

> Full suite **tidak** dijalankan pada siklus gate tema ini (hanya filter di atas) — jangan mengklaim full suite hijau dari siklus tersebut. Setelah perbaikan permission non-otoritatif + command `permissions:prune-orphans` (2026-12-06), full suite **diukur ulang**: **0 failed / 455 passed / 1 skipped (1683 assertions)** (lihat bagian atas).

### ⚠️ Risiko Deploy: Classmap Composer Stale

`vendor/composer/autoload_classmap.php` masih menyimpan entri untuk 4 controller yang sudah dihapus. Saat ini **aman** karena autoloader dioptimasi tanpa `classmap-authoritative`, dan [`update.sh`](update.sh) menjalankan `composer install --optimize-autoloader` saat deploy. Disarankan menjalankan `composer dump-autoload -o` sebelum commit agar classmap bersih.

---

## 📚 Dokumentasi Terkait

- [`plans/theme-system-refactoring.md`](plans/theme-system-refactoring.md) — Plan lengkap refactoring theme system + panduan menambah tema
- [`plans/theme-switching-maudu.md`](plans/theme-switching-maudu.md) — Dokumentasi detail sistem theme switching (sebelum refactor)
- [`plans/attendance-features-plan.md`](plans/attendance-features-plan.md) — Plan lengkap fitur absensi (excuse, notification, report, config)
- [`plans/maudu-public-features-complete.md`](plans/maudu-public-features-complete.md) — Plan lengkap fitur publik tema MAUDU
- [`plans/surat-keluar-enhancement-plan.md`](plans/surat-keluar-enhancement-plan.md) — Audit + plan enhancement modul E-Surat (FASE 1–4) + status implementasi
- [`README.md`](README.md) — Readme project
- [`ROADMAP.md`](ROADMAP.md) — Roadmap pengembangan proyek
- [`FEATURES.md`](FEATURES.md) — Daftar lengkap fitur yang sudah diimplementasi
- [`.kiro/hooks/laravel-expert.kiro.hook`](.kiro/hooks/laravel-expert.kiro.hook) — Laravel best practices hook
