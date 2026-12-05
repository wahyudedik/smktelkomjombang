# 🚀 Roadmap Pengembangan — SMK Telekomunikasi Darul Ulum

> Dokumen ini mencatat seluruh rencana pengembangan proyek, status implementasi, dan prioritas.
> Diperbarui: 2026-12-05

---

## 📊 Status Proyek

| Metrik | Nilai |
| -------- | ------- |
| Tech Stack | Laravel 12 + PHP 8.2 + MySQL |
| Total Controller | 62 konkret (63 class file: 54 di `app/Http/Controllers` termasuk abstrak `Controller.php` + 9 di `Auth/`) |
| Total Model | 47 |
| Total Migration | 90 |
| Total Route | **508** (478 deklarasi eksplisit + 16 auth + 14 ekspansi `Route::resource`) |
| Total Test | 51 file — baseline **1 failed / 436 passed / 1 skipped (1594 assertions)**; 0 bug terbuka, 1 kegagalan = keputusan produk |
| Total Factory | 14 |
| Total Artisan Command | 16 |
| Total Service Class | 17 (5 root + 1 Letter + 4 OSIS + 2 Sarpras + 5 ZKTeco) |
| Total View | 100+ Blade templates |
| Tema Aktif | Telkom, MAUDU |
| Status | 🟢 **PRODUCTION** |

---

## ✅ Fitur yang Sudah Selesai

### Tahap 1: Fondasi (Selesai)

- [x] Setup Laravel 12 + Vite + Tailwind + Alpine.js
- [x] Setup Spatie Permission (RBAC)
- [x] Setup Laravel Breeze (Auth)
- [x] Setup MySQL database
- [x] Setup deployment script (`deploy.sh`)

### Tahap 2: Modul Akademik (Selesai)

- [x] Guru Management (CRUD + Import/Export)
- [x] Siswa Management (CRUD + Import/Export)
- [x] Kelas & Jurusan Management
- [x] Mata Pelajaran & Ekstrakurikuler
- [x] Jadwal Pelajaran (CRUD + Calendar + Conflict Check)
- [x] E-Lulus/Kelulusan (CRUD + Certificate + Public Check)

### Tahap 3: Absensi ZKTeco (Selesai)

- [x] ZKTeco iClock Controller (cdata, getrequest, devicecmd)
- [x] IClockIngestService + IClockPayloadParser
- [x] IClockCommandQueue (pending/sent/done/failed)
- [x] UserSyncService (ADMS commands)
- [x] BiometricEnrollmentService (fingerprint/face/RFID)
- [x] AttendanceSync Artisan Command
- [x] Device Management
- [x] PIN Mapping
- [x] Raw Logs Viewer
- [x] Export Excel (harian/periode/summary/user)

### Tahap 4: Modul Lainnya (Selesai)

- [x] OSIS Voting (calon, pemilih, voting, anti-fraud, analytics)
- [x] E-Surat (surat masuk/keluar, auto-numbering, blocking logic)
- [x] Sarpras (kategori, barang, ruang, maintenance, barcode/QR)
- [x] CMS Pages (CRUD + versioning + menu management)
- [x] Berita (CRUD + public view)
- [x] Instagram Integration (OAuth, webhook, feed)
- [x] Testimonials (submit + approve/reject)
- [x] Partners & Events
- [x] Push Notifications (VAPID)
- [x] Multi-Language (EN, ID, AR)
- [x] Audit Logging
- [x] Dashboard & Analytics
- [x] System Health & Log Monitoring

### Tahap 5: Theme System (Selesai)

- [x] Theme registry (`config/themes.php`)
- [x] Theme config files (`config/themes/{theme}.php`)
- [x] ThemeHelper functions (theme_info, theme_image, theme_view, theme_config)
- [x] 3-tier favicon/logo resolution (tier global `site_setting_*` dihapus)
- [x] Convention-based view override
- [x] Theme settings admin (database-backed)
- [x] Theme preview, clone, import/export, comparison, analytics

### Tahap 5b: Theme System Audit & Fix (Selesai — 2026-08-16)

- [x] Fix cache keys di LandingController → generic `landing_{theme}_*` prefix
- [x] Fix logo inconsistency di `config/themes/telkom.php` (logo-dark.png vs logo.png)
- [x] Tambah `ThemeSettingsSeeder` ke `deploy.sh` & `update.sh`
- [x] Tambah permission granular `themes.view` / `themes.edit` ke routes & RolePermissionSeeder
- [x] Refactor `ThemeSetting::getRegisteredThemes()` → reads from `config('themes.available')`
- [x] Fix header canvas menu logo → `theme_image()` (bukan hardcoded `asset()`)
- [x] Fix footer & header "Link Terkait" → render dari `theme_config('related_links')`
- [x] Update FEATURES.md & ROADMAP.md

### Tahap 6: Lengkapi View Report Absensi (Selesai — 2026-08-20)

- [x] View report mingguan (`attendance/report/weekly.blade.php`)
- [x] View report bulanan (`attendance/report/monthly.blade.php`)
- [x] View report keterlambatan (`attendance/report/latecomers.blade.php`)
- [x] View report user detail (`attendance/report/user-detail.blade.php`)

### Tahap 7: Sistem Izin/Sakit/Alpha (Selesai — 2026-08-20)

- [x] Migration `attendance_excuses` table
- [x] Model `AttendanceExcuse` (182 baris)
- [x] Controller `AttendanceExcuseController` (277 baris)
- [x] View CRUD izin/sakit (index, create, edit, show)
- [x] `MarkAlphaCommand` + scheduler (jam 23:00)
- [x] Integrasi dengan AttendanceSync

### Tahap 8: Notifikasi Absensi (Selesai — 2026-08-20)

- [x] Notification `AttendanceNotification`
- [x] `AttendanceNotifyCommand` + scheduler (summary + late + excuse)
- [x] Integrasi dengan AttendanceHelper

### Tahap 9: Export PDF Absensi (Selesai — 2026-08-20)

- [x] PDF view daily (`attendance/pdf/daily.blade.php`)
- [x] PDF view period (`attendance/pdf/period.blade.php`)
- [x] PDF view summary (`attendance/pdf/summary.blade.php`)
- [x] Update AttendanceExportService
- [x] Update AttendanceExportController

### Tahap 10: Config Attendance Terpusat (Selesai — 2026-08-20)

- [x] `config/attendance.php` (164 baris — centralized)
- [x] Semua env vars `ATTENDANCE_*` terdefinisi

### Tahap 11: MAUDU Theme Polish (Selesai — 2026-08-21)

- [x] Footer links validation (pastikan semua link aktif)
- [x] Login button visibility check
- [x] Menu config audit (semua menu routing benar)
- [x] MAUDU component review (header, footer, sidebar)
- [x] Breadcrumb MAUDU untuk semua halaman (`<x-maudu.breadcrumb>`)
- [x] Dual-theme testing (Telkom + MAUDU)

### Tahap 12: Documentation Sync (Selesai — 2026-08-21)

- [x] Sinkronisasi FEATURES.md dengan codebase
- [x] Sinkronisasi ROADMAP.md dengan codebase
- [x] Update README.md (judul, deskripsi, tech stack)
- [x] Update `.env.example` dengan semua env vars
- [x] Review & update AGENTS.md
- [x] Review & update semua plan docs di `plans/`

### Tahap 13: Security Hardening (Selesai — 2026-08-21)

- [x] Rate limiting untuk semua routes sensitif (42+ routes dilindungi throttle middleware)
- [x] Content Security Policy (CSP) headers via `SecurityHeaders` middleware
- [x] XSS audit semua form input + `ContentSanitizer` diperluas ke 5 controller
- [x] N+1 query audit
- [x] Security headers: X-Frame-Options, X-Content-Type-Options, HSTS, Referrer-Policy, Permissions-Policy
- [x] Session security hardening

### Tahap 14: Mobile Responsive Improvements (Selesai — 2026-08-21)

- [x] Audit responsive design di semua halaman admin (6 views)
- [x] Fix table overflow di mobile
- [x] Fix form layout di small screen
- [x] Touch-friendly buttons & links
- [x] Test di berbagai viewport (320px, 768px, 1024px)

### Tahap 15: Siklus Perbaikan Desember 2026 (Selesai — 2026-12-05)

- [x] **Fix bug permissions**: `bulk-create` didaftarkan **sebelum** `Route::resource('permissions')` agar tidak ditelan `permissions/{permission}`; `PermissionController::create()` mengoper `$roles`; `show()`/`edit()` memuat role terkait; `index()` memakai cache `all_roles`
- [x] **Theme `theme_image()` dikembalikan ke 3 tier** — tier `cache('site_setting_*')` dihapus dari kode dan seluruh narasi dokumentasi
- [x] **Satu sumber default tema** — key `'default'` dihapus dari `config/themes.php`; hanya `config('app.default_theme')` ([`config/app.php`](config/app.php))
- [x] **Konsistensi config attendance** — `ATTENDANCE_ICLOCK_ALLOW_NO_TOKEN` (fail-closed `false`), `ATTENDANCE_REQUIRE_USER_IDENTITY=true`, `ATTENDANCE_CLEANUP_ENABLED=false` diselaraskan dengan `.env.example`
- [x] **Hapus dead code** — `PageManagementController`, `PageCategoryController`, `Auth/RegisterController`, `Auth/RegisteredUserController`
- [x] **Pecah `routes/web.php`** menjadi 9 modul di [`routes/modules/`](routes/modules) + urutan `require` dipertahankan
- [x] **Ekstraksi service OSIS & Sarpras** — `app/Services/Osis/` (4 class) dan `app/Services/Sarpras/` (2 class)
- [x] **Perbaiki 10 bug pre-existing** — status filter `SarprasReportService::dashboardStats()`, kolom `nama_kategori`/`nama_ruang` di `SarprasController::exportBarangXml()`, duplikasi route name `admin.sarpras.reports` (kini `admin.sarpras.reports.overview` di URI `admin/sarpras/reports/overview` → total route 492 saat itu; kini **508**), `description` di `LetterInController`/`LetterOutController`/`LetterFormatController`, status maintenance di `SendSarprasNotifications`, kolom `nama_kategori`/`nama_ruang` di `sarpras/barang-pdf.blade.php`, rate limiter `api` tanpa route, dan view orphan `auth/register.blade.php` (dihapus)
- [x] **Lengkapi infrastruktur test** — 4 factory baru (`Kelulusan`, `Testimonial` memakai `is_approved`, `Partner`, `Events` → total 14), `HasFactory` di model `Partner`/`Events`, `RefreshDatabase` di `ExampleTest`/`TelkomLandingTest`, `PermissionSeeder` di `EventControllerTest`/`SettingsControllerTest`/`PageControllerTest`, kolom `user_type` dihapus dari test, assertion tema `is_approved`, `KelulusanFlowTest` diselaraskan
- [x] **Sinkronisasi dokumentasi** — `AGENTS.md`, `ROADMAP.md`, `FEATURES.md`, `README.md`, `plans/project-onboarding-analysis.md`

> ✅ **Baseline test akhir Tahap 15: 1 failed / 416 passed / 1 skipped (1495 assertions)** — dari 67 failed / 350 passed / 1 skipped (1359 assertions) → 11 failed / 406 passed / 1 skipped (1484 assertions) → **1 failed / 416 passed / 1 skipped (1495 assertions)**. Baseline ini kemudian naik menjadi **1 failed / 436 passed / 1 skipped (1594 assertions)** pada Tahap 16.
>
> ✅ **Tidak ada lagi bug pre-existing terbuka (13 bug sudah diperbaiki).** Tiga bug terakhir — middleware [`CheckPermission`](app/Http/Middleware/CheckPermission.php:30) pipe-delimited (8 route `admin/settings*` kembali bisa diakses non-superadmin), view [`pages/show.blade.php`](resources/views/pages/show.blade.php) yang hilang (kini dibuat), dan assertion `SarprasTest::input_is_sanitized` — sudah diperbaiki pada 2026-12-05. Satu-satunya kegagalan test yang tersisa (`LetterControllerTest::outgoing letter sequence number increments`) adalah **aturan bisnis yang sengaja** — keputusan produk, bukan bug. Rincian di [`AGENTS.md`](AGENTS.md) bagian "Bug Pre-existing Sudah Diperbaiki" dan "Tidak Ada Lagi Bug Pre-existing Terbuka".

### Tahap 16: Enhancement Modul E-Surat FASE 1–4 (Selesai — 2026-12-05)

- [x] **FASE 1 — Kolom FILE + tombol "Lihat"** di daftar surat keluar ([`out/index.blade.php`](resources/views/admin/letters/out/index.blade.php), colspan 6→7) dan panel file di [`out/show.blade.php`](resources/views/admin/letters/out/show.blade.php) (Lihat File + Unduh, empty state "Upload Scan"), pola URL `asset('storage/' . $letter->file_path)`
- [x] **FASE 2 — CRUD surat keluar** — `edit`/`update`/`destroy` + [`out/edit.blade.php`](resources/views/admin/letters/out/edit.blade.php); route `out/{letter}/edit` (GET), `out/{letter}` (PUT/DELETE); hard delete (tanpa `SoftDeletes`) yang menghapus file fisik di disk `public` + baris `LetterActivityLog`; audit berbasis diff
- [x] **FASE 3 — CRUD surat masuk** — `edit`/`update`/`destroy` + [`in/edit.blade.php`](resources/views/admin/letters/in/edit.blade.php); guard `type !== 'incoming' → abort(404)`; `update()` tidak pernah menulis `letter_number`/`reference_number`/`file_path`; hard delete + hapus file + hapus activity logs; tombol `@can` di index/show
- [x] **FASE 4A — Edit nomor surat** — `editNumber`/`updateNumber` + [`out/edit-number.blade.php`](resources/views/admin/letters/out/edit-number.blade.php); route `out/{letter}/edit-number` (GET) & `out/{letter}/number` (PUT); validasi unik `Rule::unique('letters','letter_number')->ignore($id)->where(type)`; `is_number_manual = true`; `original_letter_number` hanya diisi bila masih kosong (immutable); audit `number_edited` (nomor lama→baru + alasan); penulisan via `forceFill()->save()` (model `$fillable` sengaja tidak diubah)
- [x] **FASE 4B — Setting & reset nomor** — [`LetterNumberSettingController`](app/Http/Controllers/LetterNumberSettingController.php) (`index`/`resetForm`/`reset`) + [`settings/index.blade.php`](resources/views/admin/letters/settings/index.blade.php) & [`settings/reset.blade.php`](resources/views/admin/letters/settings/reset.blade.php); route `settings`, `settings/reset` (GET) dan `settings/reset` (POST, `throttle:10,1`); dilindungi `permission:surat.settings` (superadmin saja); mode reset `year`/`month`/`manual`; konfirmasi wajib mengetik literal `RESET`
- [x] **`LetterNumberingService`** — [`app/Services/Letter/LetterNumberingService.php`](app/Services/Letter/LetterNumberingService.php): `nextNumberPreview()`/`previewForFormat()` **read-only** (tanpa `lockForUpdate`, tanpa increment); `resetCounter()` **hanya** menulis `letter_counters.current_value = 0`, **tidak pernah** menyentuh tabel `letters`, memakai `DB::transaction` + `lockForUpdate()`, dan membuat 1 baris audit `letter_counter_resets` per counter
- [x] **Migration & model baru** — [`2026_12_05_000001_add_manual_number_fields_to_letters_table.php`](database/migrations/2026_12_05_000001_add_manual_number_fields_to_letters_table.php) (`letters.is_number_manual`, `letters.original_letter_number`, index `letters_letter_number_index`) dan [`2026_12_05_000002_create_letter_counter_resets_table.php`](database/migrations/2026_12_05_000002_create_letter_counter_resets_table.php) + model [`LetterCounterReset`](app/Models/LetterCounterReset.php)
- [x] **Permission & seeder** — permission baru hanya `surat.out.edit_number`; seeder role `admin` diubah dari destruktif `syncPermissions(...)` menjadi **non-destruktif merge** (idempoten) → admin memegang **22 permission** termasuk 8 permission surat
- [x] **Routing** — [`routes/modules/letters.php`](routes/modules/letters.php) naik **12 → 28 route**; total route proyek **492 → 508**
- [x] **Test** — 3 file test surat baru ([`LetterOutCrudTest`](tests/Feature/LetterOutCrudTest.php), [`LetterInCrudTest`](tests/Feature/LetterInCrudTest.php), [`LetterNumberSettingTest`](tests/Feature/LetterNumberSettingTest.php)); flaky test [`PageControllerTest`](tests/Feature/PageControllerTest.php) diperbaiki dengan mem-pin `'template' => 'default'`

> ✅ **Baseline test suite: 1 failed / 436 passed / 1 skipped (1594 assertions)** — dari 1 failed / 416 passed / 1 skipped (1495 assertions). Kegagalan yang tersisa tetap `LetterControllerTest::outgoing letter sequence number increments` (**keputusan produk, bukan bug**; nomor surat baru diblokir sampai scan surat sebelumnya diunggah sehingga `$letter2->sequence_number` bernilai `null`; test sengaja tidak diubah).
>
> ⚠️ **Known issue belum diperbaiki** (di luar lingkup FASE 1–4): template `contact` di [`pages/templates/contact.blade.php`](resources/views/pages/templates/contact.blade.php) memanggil `route('contact.store')` yang tidak terdefinisi (halaman 500), dan KOP di [`admin/letters/out/pdf.blade.php`](resources/views/admin/letters/out/pdf.blade.php) masih hardcoded "SMK NEGERI CONTOH" / "Jalan Pendidikan No. 123". Sisa item struktural penomoran (R9/R10/R11) didokumentasikan di [`plans/surat-keluar-enhancement-plan.md`](plans/surat-keluar-enhancement-plan.md) bagian "STATUS IMPLEMENTASI".

---

## 🔄 Fitur yang Sedang Dikerjakan

_(Kosong — semua tahap sudah selesai)_

---

## 📋 Fitur yang Belum Dikerjakan

### Kategori Prioritas Sedang (🟡)

1. ~~**MAUDU Theme Polish**~~ ✅ Selesai
2. ~~**Security Hardening**~~ ✅ Selesai
3. ~~**Mobile Responsive**~~ ✅ Selesai
4. **Theme Inheritance** — Base → child themes
5. **Performance Optimization** — CDN, eager loading audit

### Kategori Prioritas Rendah (🟢)

1. **Admin UI Modernization** — Chart.js, Alpine.js interactivity
2. **Dark Mode** — Toggle light/dark
3. **Comprehensive Test Suite** — Target 80% coverage (infrastruktur test sudah selesai: 14 factory, `RefreshDatabase`, `PermissionSeeder`; 0 bug terbuka — sisa 1 kegagalan adalah keputusan produk)
4. **Compliance & Accessibility** — WCAG 2.1 AA
5. **Internationalization Expansion** — Tambah bahasa baru

---

## 🎯 Milestones

### Milestone 1: Attendance Complete — ✅ TERCAPAI (2026-08-20)

- [x] Lengkapi semua view report absensi (weekly, monthly, latecomers, user-detail)
- [x] Sistem izin/sakit/alpha (CRUD + approve/reject + MarkAlphaCommand)
- [x] Export PDF absensi (daily, period, summary)
- [x] Notifikasi absensi (AttendanceNotifyCommand)
- [x] Config attendance terpusat (`config/attendance.php`)

### Milestone 2: MAUDU Theme Complete — ✅ TERCAPAI (2026-08-21)

- [x] Theme-aware controllers (generic `LandingController`)
- [x] Semua view publik MAUDU (berita, pages, instagram, elulus)
- [x] Fix component MAUDU (header/footer review)
- [x] Breadcrumb MAUDU untuk semua halaman
- [x] Dual-theme testing

### Milestone 3: Security & Quality — ✅ TERCAPAI (2026-08-21)

- [x] Security hardening (CSP via SecurityHeaders middleware, rate limiting 42+ routes)
- [x] XSS audit + ContentSanitizer diperluas (BeritaController, EventController, PageController, TestimonialController, SettingsController)
- [x] Security headers (X-Frame-Options, X-Content-Type-Options, HSTS, Referrer-Policy, Permissions-Policy)
- [x] N+1 query audit
- [x] Documentation update (FEATURES.md, ROADMAP.md, README.md, .env.example, AGENTS.md)
- [x] Infrastruktur test (14 factory, `RefreshDatabase`, `PermissionSeeder`) — 2026-12-05
- [ ] Comprehensive test suite (target 80% coverage — milestone berikutnya; 0 bug terbuka, sisa 1 kegagalan adalah keputusan produk yang terdokumentasi)

### Milestone 4: Enhancement (Target: November 2026)

- [ ] Admin UI modernization
- [ ] Dark mode
- [ ] Performance optimization
- [ ] CDN integration
- [ ] Theme inheritance

---

## 📝 Changelog / Recent Updates

### 2026-12-05 — Enhancement Modul E-Surat FASE 1–4

- ✅ **FASE 1**: kolom FILE + tombol "Lihat" di daftar surat keluar (colspan 6→7) dan panel file (Lihat File + Unduh, empty state "Upload Scan") di halaman detail
- ✅ **FASE 2**: CRUD surat keluar (`edit`/`update`/`destroy`, route `out/{letter}/edit`, `out/{letter}` PUT/DELETE) — hard delete yang membersihkan file fisik + `LetterActivityLog`, audit berbasis diff
- ✅ **FASE 3**: CRUD surat masuk (`edit`/`update`/`destroy`) dengan guard `type !== 'incoming' → abort(404)`; `update()` tidak menulis nomor/reference/file
- ✅ **FASE 4**: edit nomor surat terbit (`out/{letter}/edit-number`, `out/{letter}/number`) dengan `is_number_manual`, `original_letter_number` immutable, audit `number_edited`; plus setting & reset counter (`settings`, `settings/reset` GET/POST) dengan mode `year`/`month`/`manual` dan konfirmasi literal `RESET`
- ✅ **Service baru**: [`LetterNumberingService`](app/Services/Letter/LetterNumberingService.php) — preview **read-only**; `resetCounter()` hanya menulis `letter_counters.current_value = 0` (tidak pernah menyentuh tabel `letters`) + 1 baris audit `letter_counter_resets` per counter
- ✅ **DB**: migration `2026_12_05_000001_add_manual_number_fields_to_letters_table.php` dan `2026_12_05_000002_create_letter_counter_resets_table.php` + model [`LetterCounterReset`](app/Models/LetterCounterReset.php)
- ✅ **Permission**: hanya satu permission baru `surat.out.edit_number`; seeder role `admin` jadi **non-destruktif merge** → admin 22 permission (8 di antaranya surat), `surat.settings`/`surat.out.delete`/`surat.out.edit_number`/`surat.in.delete` tetap superadmin
- ✅ **Route**: `letters.php` **12 → 28**; total route proyek **492 → 508**
- ✅ **Baseline test**: **1 failed / 436 passed / 1 skipped (1594 assertions)** (dari 1F/416P/1S — 1495). Kegagalan tersisa tetap keputusan produk `LetterControllerTest`
- ⚠️ **Known issue belum diperbaiki**: template `contact` memanggil `route('contact.store')` yang tidak ada; KOP PDF surat keluar masih hardcoded "SMK NEGERI CONTOH"

### 2026-12-05 — Sinkronisasi Dokumentasi & Perbaikan Arsitektur

- ✅ **Permissions**: route `permissions/bulk-create` didaftarkan sebelum resource (bug route tertelan wildcard), `create()` mengoper `$roles`, `show()` + `edit()` memuat relasi role, `index()` memakai cache `all_roles`
- ✅ **Theme**: `theme_image()` kembali 3 tier (tier global `site_setting_*` dihapus); `config/themes.php` tidak lagi punya key `default` — satu sumber hanya `config('app.default_theme')`
- ✅ **Attendance config**: `iclock_allow_no_token=false` (fail-closed), `require_user_identity=true`, `cleanup_enabled=false` (fail-safe) selaras dengan `.env.example`
- ✅ **Arsitektur**: `routes/web.php` dipecah menjadi 9 modul; service OSIS (4 class) & Sarpras (2 class) diekstrak dari controller
- ✅ **Dead code**: `PageManagementController`, `PageCategoryController`, `Auth/RegisterController`, `Auth/RegisteredUserController` dihapus (termasuk view orphan `auth/register.blade.php`)
- ✅ **Dokumentasi**: angka metrik saat itu diperbarui (61 controller konkret, 46 model, 88 migration, **492 route**, 48 test, 16 command, 16 service, **14 factory**); narasi 4-tier dihapus. Angka ini **disusul** oleh enhancement E-Surat FASE 1–4 (62 controller, 47 model, 90 migration, **508 route**, 51 test, **17 service**)
- ✅ **Perbaikan 10 bug pre-existing**: status filter [`SarprasReportService::dashboardStats()`](app/Services/Sarpras/SarprasReportService.php:47), kolom `nama_kategori`/`nama_ruang` di [`SarprasController::exportBarangXml()`](app/Http/Controllers/SarprasController.php:1228) & `sarpras/barang-pdf.blade.php`, duplikasi route name `admin.sarpras.reports` (dipindah ke URI `admin/sarpras/reports/overview` → route 491 → **492**), `description` di [`LetterInController`](app/Http/Controllers/LetterInController.php:69) / [`LetterOutController`](app/Http/Controllers/LetterOutController.php:180) / [`LetterFormatController`](app/Http/Controllers/LetterFormatController.php:51), status maintenance di `SendSarprasNotifications`, rate limiter `api` dihapus dari `AppServiceProvider`, view orphan `register.blade.php` dihapus
- ✅ **Infrastruktur test dilengkapi**: 4 factory baru ([`KelulusanFactory`](database/factories/KelulusanFactory.php), [`TestimonialFactory`](database/factories/TestimonialFactory.php) memakai `is_approved`, [`PartnerFactory`](database/factories/PartnerFactory.php), [`EventsFactory`](database/factories/EventsFactory.php)) → total **14 factory**; `HasFactory` ditambahkan ke model `Partner` & `Events`; `RefreshDatabase` di `ExampleTest` & `TelkomLandingTest`; `PermissionSeeder` di `EventControllerTest`, `SettingsControllerTest`, `PageControllerTest`; kolom `user_type` dihapus dari `SarprasTest`/`RolePermissionTest`/`UserManagementTest`; `LandingControllerComprehensiveTest` memakai `is_approved`; `KelulusanFlowTest` diselaraskan
- ✅ **Baseline test suite (tahap antara): `11 failed / 406 passed / 1 skipped` (1484 assertions)** — turun dari `67 failed / 350 passed / 1 skipped` (1359 assertions); 56 kegagalan berhasil dieliminasi. Rincian per kelas di [`plans/project-onboarding-analysis.md`](plans/project-onboarding-analysis.md)
- ✅ **Perbaikan 3 bug terakhir (lanjutan siklus 2026-12-05)**: [`CheckPermission`](app/Http/Middleware/CheckPermission.php:30) kini mendukung permission **pipe-delimited dengan semantik OR** (`explode('\|')` + `trim` + `array_filter` + `hasAnyPermission()`), fail-closed untuk daftar kosong dan `PermissionDoesNotExist` → 403, bypass superadmin dipertahankan → **8 route `admin/settings*` kembali dapat diakses non-superadmin** (group `/admin/settings*` baris 123, `settings.landing-page`/`.update`/`.reset` baris 153–155, Quick Menu Manager baris 158–165 di [`routes/modules/admin-core.php`](routes/modules/admin-core.php)); [`resources/views/pages/show.blade.php`](resources/views/pages/show.blade.php) **dibuat** sebagai tampilan admin (`<x-app-layout>` + `<x-slot name="header">`, header judul+slug, tombol Edit/Kembali, panel excerpt+content, sidebar metadata, tautan "Lihat di publik" hanya untuk `published`) sehingga `View [pages.show] not found` tidak muncul lagi; assertion `SarprasTest::input_is_sanitized` diperbarui memakai `<script>`/`<iframe>` dan `<b>` dipertahankan sebagai sengaja-diizinkan
- ✅ **Baseline test suite Tahap 15: `1 failed / 416 passed / 1 skipped` (1495 assertions)** — angka historis, disusul Tahap 16 menjadi **1 failed / 436 passed / 1 skipped (1594 assertions)**. 66 kegagalan berhasil dieliminasi dari baseline awal `67 failed / 350 passed / 1 skipped` (1359 assertions). **0 bug pre-existing terbuka (13 bug diperbaiki).** Satu-satunya kegagalan tersisa adalah `LetterControllerTest::outgoing letter sequence number increments` — **keputusan produk, bukan bug** (nomor surat baru diblokir sampai scan surat sebelumnya diunggah sehingga `$letter2->sequence_number` bernilai `null`); test sengaja tidak diubah
- ⚠️ **Risiko deploy**: classmap Composer stale (entri 4 controller terhapus) — aman karena `optimize-autoloader` tanpa `classmap-authoritative`; disarankan `composer dump-autoload -o` sebelum commit
- ✅ **Tidak ada lagi bug pre-existing terbuka (2026-12-05)** — tiga bug terakhir sudah diperbaiki; jangan regresikan: jangan kembalikan [`CheckPermission`](app/Http/Middleware/CheckPermission.php:30) ke `hasPermissionTo()` tunggal, jangan hapus [`resources/views/pages/show.blade.php`](resources/views/pages/show.blade.php), dan jangan ubah assertion `SarprasTest` kembali ke `<b>`. Satu-satunya kegagalan test yang tersisa (`LetterControllerTest`) adalah **keputusan produk** — didokumentasikan di [`AGENTS.md`](AGENTS.md)

### 2026-10-03

- ✅ **Security & Quality Fixes batch**: ZKTeco (token fail-closed, deleteFingerprint, race dedup, command queue retry/timeout), Theme (route preview, penghapusan file lama, deep-merge config), OSIS (transaction anti double-vote), Instagram (hapus webhook token hardcoded, hash_equals), ContentSanitizer (escape atribut, allow_iframes), WebPush (hapus sleep blocking), GuestBook (ticket race-safe), Attendance (fix statistik harian, export N+1)
- 🔐 **Dokumentasi**: sanitasi credentials di file dokumentasi (token ZKTeco & password DB diganti placeholder + catatan rotasi), update status `plans/landing-page-settings-per-theme.md` → Implemented
- ⬜ **Sisa backlog**: view legacy `landing.welcome` masih baca cache `site_setting_*` (belum diperbaiki)

### 2026-08-21

- ✅ **Tahap 11 selesai**: MAUDU Theme Polish — breadcrumb, component review, dual-theme testing
- ✅ **Tahap 12 selesai**: Documentation Sync — sinkronisasi ROADMAP, FEATURES, AGENTS, .env.example
- ✅ **Tahap 13 selesai**: Security Hardening — 42+ routes dilindungi throttle, CSP headers, ContentSanitizer diperluas ke 5 controller
- ✅ **Tahap 14 selesai**: Mobile Responsive — 6 admin views di-audit dan di-fix
- ✅ **Milestone 2 & 3 tercapai**: MAUDU Theme Complete dan Security & Quality
- 🔧 Update `.env.production`, `.env.production.telkom`, `.env.production.maudu` — pastikan semua env vars lengkap

### 2026-08-20

- ✅ **Tahap 6-10 selesai**: Lengkapi view report, sistem izin, notifikasi, export PDF, config attendance

### 2026-08-16

- ✅ **Tahap 5b selesai**: Theme System Audit & Fix

---

## 📝 Catatan Pengembangan

### Aturan Eksekusi

1. **Maksimal 10 file per tahap** — Mencegah code corrupt
2. **Incremental execution** — Selesaikan tahap sebelum lanjut
3. **Tidak merusak migration production** — Selalu buat migration baru
4. **Database transaction** — Operasi multi-tabel harus pakai `DB::transaction`
5. **Update deployment script** — Setiap perubahan dependency
6. **Update dokumentasi** — Sinkron setiap perubahan

### Git Hygiene

- Commit atomic dengan pesan deskriptif
- Format: `type(scope): description`
- Contoh: `fix(attendance): add missing report views`

### Testing

- Jalankan `php artisan test` setiap perubahan
- Test dual-theme (Telkom + MAUDU)
- Test semua role akses
- Test empty state dan null input
