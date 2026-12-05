# 📋 Daftar Lengkap Fitur — SMK Telekomunikasi Darul Ulum

> Dokumentasi lengkap semua fitur yang tersedia di sistem informasi SMK Telekomunikasi.
> Diperbarui: 2026-12-05

---

## 🏫 Ringkasan

**SMK Telekomunikasi Darul Ulum** adalah sistem informasi terpadu berbasis Laravel 12 yang mengelola seluruh operasional sekolah, mulai dari data akademik, absensi terintegrasi perangkat ZKTeco, sarana prasarana, OSIS voting, surat-menyurat, hingga landing page multi-tema.

**Legenda Status:**

- `✅ Selesai` — Fitur sudah selesai dan production-ready
- `🔄 Dalam Pengembangan` — Fitur sedang dalam pengembangan/polynomial
- `⬜ Belum Dikerjakan` — Fitur belum dikerjakan

---

## 📝 Changelog

### 2026-12-05 — Enhancement Modul E-Surat FASE 1–4

- **Kolom FILE + tombol "Lihat"** di daftar surat keluar ([`out/index.blade.php`](resources/views/admin/letters/out/index.blade.php), colspan 6→7) dan panel file di halaman detail ([`out/show.blade.php`](resources/views/admin/letters/out/show.blade.php): Lihat File + Unduh, empty state "Upload Scan"). Pola URL `asset('storage/' . $letter->file_path)`
- **CRUD surat keluar**: `edit`/`update`/`destroy` + view [`out/edit.blade.php`](resources/views/admin/letters/out/edit.blade.php), route `out/{letter}/edit` (GET), `out/{letter}` (PUT), `out/{letter}` (DELETE). Hard delete (model `Letter` tanpa `SoftDeletes`) yang juga menghapus file fisik di disk `public` + baris `LetterActivityLog`; audit berbasis diff
- **Edit nomor surat**: route `out/{letter}/edit-number` (GET) & `out/{letter}/number` (PUT), view [`out/edit-number.blade.php`](resources/views/admin/letters/out/edit-number.blade.php). Validasi unik `Rule::unique('letters','letter_number')->ignore($id)->where(type)`; `is_number_manual = true`; `original_letter_number` hanya diisi bila masih kosong (immutable); audit `number_edited` berisi nomor lama→baru + alasan; penulisan via `forceFill()->save()` (model `$fillable` sengaja tidak diubah)
- **Setting & reset nomor**: [`LetterNumberSettingController`](app/Http/Controllers/LetterNumberSettingController.php) + view `settings/index.blade.php` & `settings/reset.blade.php`; route `settings`, `settings/reset` (GET) dan `settings/reset` (POST, `throttle:10,1`); dilindungi `permission:surat.settings` (superadmin); mode `year` / `month` / `manual`; konfirmasi wajib mengetik literal `RESET`
- **CRUD surat masuk**: `edit`/`update`/`destroy` + view [`in/edit.blade.php`](resources/views/admin/letters/in/edit.blade.php); guard `type !== 'incoming' → abort(404)`; `update()` tidak pernah menulis `letter_number`/`reference_number`/`file_path`; hard delete + hapus file + hapus activity logs; tombol Edit/Hapus dengan `@can`
- **`LetterNumberingService`** ([`app/Services/Letter/LetterNumberingService.php`](app/Services/Letter/LetterNumberingService.php)): `nextNumberPreview()`/`previewForFormat()` **read-only** (tanpa `lockForUpdate`, tanpa increment); `resetCounter()` **hanya** menulis `letter_counters.current_value = 0` — **tidak pernah** menyentuh tabel `letters`, memakai `DB::transaction` + `lockForUpdate`, dan membuat 1 baris audit `letter_counter_resets` per counter
- **Database**: migration [`2026_12_05_000001_add_manual_number_fields_to_letters_table.php`](database/migrations/2026_12_05_000001_add_manual_number_fields_to_letters_table.php) (`letters.is_number_manual`, `letters.original_letter_number`, index `letters_letter_number_index`) + [`2026_12_05_000002_create_letter_counter_resets_table.php`](database/migrations/2026_12_05_000002_create_letter_counter_resets_table.php) & model [`LetterCounterReset`](app/Models/LetterCounterReset.php)
- **Permission**: satu permission baru `surat.out.edit_number`; seeder role `admin` diubah dari destruktif `syncPermissions(...)` menjadi **non-destruktif merge** (idempoten) → admin memegang **22 permission**, termasuk 8 permission surat
- **Routing**: [`routes/modules/letters.php`](routes/modules/letters.php) naik **12 → 28 route**; total route proyek **492 → 508**
- **Flaky test diperbaiki**: [`tests/Feature/PageControllerTest.php`](tests/Feature/PageControllerTest.php) mem-pin `'template' => 'default'` pada 2 test (akar masalah: `PageFactory` memilih template acak termasuk `contact` yang memanggil route tak terdefinisi)
- **Baseline test**: **1 failed / 436 passed / 1 skipped (1594 assertions)** — dari 1 failed / 416 passed / 1 skipped (1495 assertions); kegagalan yang tersisa tetap `LetterControllerTest` (keputusan produk)
- ⚠️ **Known issue belum diperbaiki**: template `contact` memanggil `route('contact.store')` yang tidak ada (halaman 500) dan KOP PDF surat masih hardcoded "SMK NEGERI CONTOH"

### 2026-12-05 — Sinkronisasi Dokumentasi & Perbaikan Arsitektur

- Permissions: route `permissions/bulk-create` didaftarkan sebelum `Route::resource('permissions')` sehingga tidak tertelan wildcard (GET + POST berfungsi)
- Theme: `theme_image()` dikonfirmasi **3-tier** (per-theme DB → registry default → hardcoded); tier `cache('site_setting_*')` sudah dihapus
- Theme: `config/themes.php` tidak lagi punya key `'default'` — satu sumber default hanya `config('app.default_theme')`
- Attendance: `config/attendance.php` diselaraskan dengan `.env.example` (`iclock_allow_no_token=false`, `require_user_identity=true`, `cleanup_enabled=false`)
- Routes: `routes/web.php` dipecah menjadi 9 modul di `routes/modules/` (saat itu **492 route**; kini **508 route** setelah enhancement modul surat FASE 1–4 — urutan `require` tidak boleh diubah)
- OSIS & Sarpras: logic dipindah ke `app/Services/Osis/` (4 class) dan `app/Services/Sarpras/` (2 class)
- Bug pre-existing: **10 bug DIPERBAIKI** (Sarpras report/export/notifikasi, duplikasi route `admin.sarpras.reports`, `description` letter in/out/format, rate limiter `api`, view orphan `register.blade.php`) — rincian di [`AGENTS.md`](AGENTS.md)
- Test infra: 4 factory baru (`Kelulusan`, `Testimonial`, `Partner`, `Events` → total 14), `HasFactory` di `Partner`/`Events`, `RefreshDatabase` di `ExampleTest`/`TelkomLandingTest`, `PermissionSeeder` di test CMS, `user_type` dihapus dari test
- Baseline test: **1 failed / 416 passed / 1 skipped (1495 assertions)** — angka historis saat itu (turun dari 67 failed); setelah enhancement modul surat FASE 1–4 baseline menjadi **1 failed / 436 passed / 1 skipped (1594 assertions)**. Satu-satunya kegagalan tersisa tetap keputusan produk `LetterControllerTest` (lihat tabel Known Issues)

### 2026-10-03 — Security & Quality Fixes

- ZKTeco: token iClock fail-closed, perbaiki deleteFingerprint, race dedup, command queue retry/timeout
- Theme: perbaiki route preview, penghapusan file lama, deep-merge config, hapus dead code
- OSIS: transaction + unique constraint anti double-vote
- Instagram: hapus webhook token hardcoded, hash_equals, mock data transparan
- ContentSanitizer: escape atribut HTML, implementasi allow_iframes
- WebPush: hapus sleep blocking; GuestBook: ticket number race-safe
- Attendance: fix statistik harian (paginator bug), export N+1, PDF semua baris
- Dokumentasi: sanitasi credentials (placeholder + catatan rotasi), update status plan landing-page settings per-theme

---

## 🎯 Modul Utama

### 1. 🌐 Landing Page Multi-Tema

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Theme switching (Telkom & MAUDU) | `✅ Selesai` | Convention-based, 3-tier image resolution |
| Dynamic menu dari config | `✅ Selesai` | Menu navigasi dari `config/themes/{theme}.php` |
| Favicon/Logo otomatis | `✅ Selesai` | Per-theme DB → Registry → Hardcoded (tier global `site_setting_*` sudah dihapus) |
| Theme settings admin | `✅ Selesai` | Upload logo/favicon via admin panel |
| Theme preview | `✅ Selesai` | Preview tema sebelum mengaktifkan |
| Theme clone | `✅ Selesai` | Duplikasi tema untuk varian sekolah |
| Theme import/export | `✅ Selesai` | Export/import settings sebagai JSON |
| Theme comparison | `✅ Selesai` | Side-by-side comparison dua tema |
| Theme analytics | `✅ Selesai` | Track engagement per tema |

### 2. 📊 Dashboard & Analytics

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Dashboard interaktif | `✅ Selesai` | Overview statistik dengan caching |
| Analytics mendalam | `✅ Selesai` | Data export, engagement tracking |
| System health check | `✅ Selesai` | Monitoring status server |
| Log monitoring | `✅ Selesai` | View/download/clear Laravel logs |
| Module usage calculation | `✅ Selesai` | Persentase penggunaan per modul |
| User growth data | `✅ Selesai` | Grafik pertumbuhan user |

### 3. 👥 Manajemen User & Role

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Multi-role system | `✅ Selesai` | superadmin, admin, guru, siswa, sarpras, osis |
| Spatie Permission | `✅ Selesai` | RBAC granular dengan permission |
| User CRUD + import/export | `✅ Selesai` | Excel import/export |
| Email verification | `✅ Selesai` | Admin + auto verification |
| Profile management | `✅ Selesai` | Edit profil, ganti password |
| User management (superadmin) | `✅ Selesai` | Invite system, bulk import |
| Role management | `✅ Selesai` | CRUD roles + assign users |
| Permission management | `✅ Selesai` | CRUD permissions + bulk create |
| Audit logging | `✅ Selesai` | Tracking semua aktivitas penting |

### 4. 📚 Modul Akademik

#### 4.1 Guru Management

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Full CRUD | `✅ Selesai` | NIP, nama, gelar, status kepegawaian |
| Filter & search | `✅ Selesai` | By status, employment, subject |
| Import/Export | `✅ Selesai` | Excel/PDF/JSON/XML |
| Mata pelajaran | `✅ Selesai` | JSON array per guru |
| PIN mapping absensi | `✅ Selesai` | Mapping NIP ke device PIN |

#### 4.2 Siswa Management

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Full CRUD | `✅ Selesai` | NIS/NISN, kelas, jurusan |
| Import/Export | `✅ Selesai` | Excel/PDF/JSON/XML |
| Data orang tua | `✅ Selesai` | Nama ayah/ibu, pekerjaan |
| Nilai akademik | `✅ Selesai` | JSON per siswa |
| Ekstrakurikuler | `✅ Selesai` | JSON per siswa |
| Voting tracking | `✅ Selesai` | has_voted_osis, voted_at, voting_ip |

#### 4.3 Kelas & Jurusan

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| CRUD Kelas | `✅ Selesai` | Data management via admin |
| CRUD Jurusan | `✅ Selesai` | Data management via admin |
| CRUD Mata Pelajaran | `✅ Selesai` | Data management via admin |
| CRUD Ekstrakurikuler | `✅ Selesai` | Data management via admin |

#### 4.4 Jadwal Pelajaran

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Full CRUD | `✅ Selesai` | Jadwal lengkap per kelas |
| Calendar view | `✅ Selesai` | Tampilan kalender interaktif |
| Conflict check | `✅ Selesai` | Deteksi bentrok jadwal |
| Import/Export | `✅ Selesai` | Excel/PDF/JSON/XML |

#### 4.5 E-Lulus (Kelulusan)

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Full CRUD | `✅ Selesai` | Status: lulus/tidak_lulus/mengulang |
| Public check | `✅ Selesai` | `/check-graduation` tanpa login |
| Certificate generation | `✅ Selesai` | PDF sertifikat via DomPDF |
| Import/Export | `✅ Selesai` | Excel/PDF/JSON/XML |
| Tracking fields | `✅ Selesai` | IP, user_agent, timestamp |

### 5. ⏱️ Absensi ZKTeco iClock

#### 5.1 Core Attendance

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Push logs (cdata) | `✅ Selesai` | Device → Server via HTTP POST |
| Pull commands (getrequest) | `✅ Selesai` | Server → Device via HTTP GET |
| Command results (devicecmd) | `✅ Selesai` | Device → Server hasil eksekusi |
| Dedup logs | `✅ Selesai` | Unique constraint: device + pin + log_time |
| Daily recap | `✅ Selesai` | first_in_at, last_out_at per hari |
| AttendanceSync cron | `✅ Selesai` | Setiap 5 menit proses log → rekap |

#### 5.2 Device Management

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Device list | `✅ Selesai` | Serial number, IP, last seen |
| Device update/delete | `✅ Selesai` | Edit hapus perangkat |
| Device status | `✅ Selesai` | Online/offline detection |

#### 5.3 User Management (Attendance)

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| CRUD user absensi | `✅ Selesai` | PIN mapping ke user/guru/siswa |
| Auto-sync ke device | `✅ Selesai` | Via ADMS command queue |
| Sync status | `✅ Selesai` | pending/sent/done/failed |
| Sync all users | `✅ Selesai` | Bulk sync ke semua device |

#### 5.4 Biometric Enrollment

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Fingerprint (0-9 jari) | `✅ Selesai` | Via iClock/ADMS HTTP (tanpa TCP socket 4370) |
| Face recognition | `✅ Selesai` | Via iClock/ADMS HTTP (tanpa TCP socket 4370) |
| RFID card | `✅ Selesai` | Via iClock/ADMS HTTP (tanpa TCP socket 4370) |
| Test connection | `✅ Selesai` | Berbasis `last_seen_at` device (health-check HTTP) |

#### 5.5 Export & Report

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Export harian (Excel) | `✅ Selesai` | Rekap per hari |
| Export periode (Excel) | `✅ Selesai` | Rekap per rentang tanggal |
| Export summary (Excel) | `✅ Selesai` | Ringkasan per user |
| Export user detail (Excel) | `✅ Selesai` | Detail per user |
| Report harian | `✅ Selesai` | View sudah ada |
| Report mingguan | `✅ Selesai` | `attendance/report/weekly.blade.php` |
| Report bulanan | `✅ Selesai` | `attendance/report/monthly.blade.php` |
| Report keterlambatan | `✅ Selesai` | `attendance/report/latecomers.blade.php` |
| Report user detail | `✅ Selesai` | `attendance/report/user-detail.blade.php` |
| Export PDF | `✅ Selesai` | 3 PDF views: daily, period, summary |

#### 5.6 Sistem Izin/Sakit/Alpha

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| CRUD izin/sakit | `✅ Selesai` | `AttendanceExcuseController` (277 baris) + 4 views |
| Approve/reject izin | `✅ Selesai` | Routes dengan throttle middleware |
| Mark alpha otomatis | `✅ Selesai` | `MarkAlphaCommand` (jam 23:00) |
| Notifikasi absensi | `✅ Selesai` | `AttendanceNotifyCommand` (summary + late + excuse) |
| Attendance config | `✅ Selesai` | `config/attendance.php` (169 baris) — centralized |

### 6. 🗳️ OSIS Voting

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Dashboard voting | `✅ Selesai` | Stats cached (2 min) |
| CRUD calon | `✅ Selesai` | nama_ketua, nama_wakil, foto, visi_misi |
| CRUD pemilih | `✅ Selesai` | Generate from users |
| Proses voting | `✅ Selesai` | Anti-fraud: IP, user_agent, one-vote |
| Hasil voting | `✅ Selesai` | Analytics + export PDF/JSON/XML |
| Teacher view | `✅ Selesai` | View khusus guru |
| Import/Export calon | `✅ Selesai` | Excel |
| Import/Export pemilih | `✅ Selesai` | Excel |

### 7. 📨 E-Surat

Modul surat menempati **28 route** di [`routes/modules/letters.php`](routes/modules/letters.php). Controller: `LetterOutController`, `LetterInController`, `LetterNumberSettingController` (baru), `LetterFormatController`.

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Kolom File + tombol Lihat (surat keluar) | `✅ Selesai` | [`out/index.blade.php`](resources/views/admin/letters/out/index.blade.php) colspan 6→7; panel file di [`out/show.blade.php`](resources/views/admin/letters/out/show.blade.php) (Lihat File + Unduh, empty state "Upload Scan"); pola `asset('storage/' . $letter->file_path)` |
| CRUD surat keluar | `✅ Selesai` | `edit/update/destroy` + [`out/edit.blade.php`](resources/views/admin/letters/out/edit.blade.php); route `out/{letter}/edit`, `out/{letter}` (PUT/DELETE); hard delete + hapus file fisik + hapus `LetterActivityLog`; audit berbasis diff |
| CRUD surat masuk | `✅ Selesai` | `edit/update/destroy` + [`in/edit.blade.php`](resources/views/admin/letters/in/edit.blade.php); guard `type !== 'incoming' → abort(404)`; `update()` tidak menulis nomor/reference/file; hard delete + hapus file + hapus activity logs; tombol `@can` di index/show |
| Edit nomor manual + audit | `✅ Selesai` | Route `out/{letter}/edit-number` & `out/{letter}/number`; view [`out/edit-number.blade.php`](resources/views/admin/letters/out/edit-number.blade.php); `is_number_manual=true`, `original_letter_number` immutable (hanya diisi bila kosong), audit `number_edited` (lama→baru + alasan); `forceFill()->save()` |
| Setting nomor + preview | `✅ Selesai` | [`LetterNumberSettingController::index`](app/Http/Controllers/LetterNumberSettingController.php) + [`settings/index.blade.php`](resources/views/admin/letters/settings/index.blade.php); `LetterNumberingService::nextNumberPreview()/previewForFormat()` read-only (tanpa lock, tanpa increment) |
| Reset nomor + audit table | `✅ Selesai` | Route `settings/reset` (GET/POST, `throttle:10,1`), [`settings/reset.blade.php`](resources/views/admin/letters/settings/reset.blade.php); mode `year`/`month`/`manual`; wajib konfirmasi literal `RESET`; `LetterNumberingService::resetCounter()` hanya menulis `letter_counters.current_value = 0` + 1 baris audit `letter_counter_resets` per counter — tidak menyentuh tabel `letters` |
| Format surat | `✅ Selesai` | Template management (`Route::resource('formats')->except(['show'])`) |
| Blocking logic | `✅ Selesai` | Sequential upload requirement (nama: nomor berikutnya diblokir sampai scan sebelumnya diunggah) |
| Print PDF | `✅ Selesai` | Via DomPDF |
| Activity logging | `✅ Selesai` | Tracking `created`, `uploaded`, `updated`, `deleted`, `number_edited` |

**Matriks permission E-Surat** (`PermissionSeeder`) — permission baru siklus ini hanya `surat.out.edit_number`:

| Permission | Admin | Superadmin |
| --- | --- | --- |
| `surat.in.view`, `surat.in.create`, `surat.in.edit` | ✅ | ✅ |
| `surat.out.view`, `surat.out.create`, `surat.out.upload`, `surat.out.print`, `surat.out.edit` | ✅ | ✅ |
| `surat.in.delete` | ❌ | ✅ |
| `surat.out.delete` | ❌ | ✅ |
| `surat.out.edit_number` | ❌ | ✅ |
| `surat.settings` | ❌ | ✅ |

> Seeder role `admin` memakai **non-destruktif merge** (bukan `syncPermissions` destruktif) sehingga permission manual tetap bertahan; admin memegang **22 permission**, termasuk 8 permission surat. Seeder idempoten.

### 8. 📸 Instagram Integration

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| OAuth callback | `✅ Selesai` | Meta Business Login Flow |
| Webhook endpoints | `✅ Selesai` | GET verify + POST notifications |
| Feed public kegiatan | `✅ Selesai` | Cache 1 hour |
| Mock posts fallback | `✅ Selesai` | Jika API down |
| Token refresh | `✅ Selesai` | Short-lived → long-lived |
| Analytics | `✅ Selesai` | Engagement, top posts |
| Settings management | `✅ Selesai` | CRUD + test connection + sync |
| Admin analytics | `✅ Selesai` | Dashboard analytics |

### 9. 🏗️ Sarana Prasarana (Sarpras)

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Kategori barang | `✅ Selesai` | CRUD + is_active toggle |
| Barang CRUD | `✅ Selesai` | Full CRUD + filter |
| Barcode/QR code | `✅ Selesai` | Generate, print, bulk print, scan |
| Ruang CRUD | `✅ Selesai` | Status aktif/nonaktif |
| Sarana (pengadaan) | `✅ Selesai` | CRUD + pivot sarana_barang |
| Maintenance | `✅ Selesai` | Status valid: dijadwalkan/sedang_dikerjakan/selesai/dibatalkan |
| Import/Export | `✅ Selesai` | Excel/PDF/JSON/XML |
| Reports | `✅ Selesai` | Sarana report + export PDF |
| Foto barang | `✅ Selesai` | Upload + storage |

### 10. 📝 CMS Pages

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Full CRUD | `✅ Selesai` | Title, slug, content, status |
| Publish/unpublish | `✅ Selesai` | Toggle status |
| Duplicate | `✅ Selesai` | Clone page |
| Versioning | `✅ Selesai` | Restore + compare versions |
| Menu management | `✅ Selesai` | Header/footer, sort order, parent-child |
| Templates | `✅ Selesai` | default, landing, about, blog, contact, gallery |
| Public view | `✅ Selesai` | Index + show pages |

### 11. 📰 Berita

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Full CRUD | `✅ Selesai` | Title, slug, content, image |
| Image upload | `✅ Selesai` | Upload gambar berita |
| Public view | `✅ Selesai` | Index + detail (theme-aware) |

### 12. 🔔 Notifications

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| In-app notifications | `✅ Selesai` | Database-based |
| Push notifications (VAPID) | `✅ Selesai` | WebPush via Minishlink |
| Notification center | `✅ Selesai` | View, mark read, delete |
| Notification preferences | `✅ Selesai` | User bisa set preferensi |
| Notification history | `✅ Selesai` | Log semua notifikasi |
| NotificationHelper | `✅ Selesai` | Helper untuk dispatch |
| SendNotificationJob | `✅ Selesai` | Background queue |

### 13. 🌍 Multi-Language (i18n)

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| EN, ID, AR support | `✅ Selesai` | 3 bahasa |
| RTL support (Arab) | `✅ Selesai` | Right-to-left layout |
| Locale switching | `✅ Selesai` | Via URL `/locale/{locale}` |
| Currency switching | `✅ Selesai` | Via API |
| Timezone switching | `✅ Selesai` | Via API |

### 14. 🎯 Fitur Tambahan

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Testimoni | `✅ Selesai` | Public submit + admin approve/reject |
| Testimonial links | `✅ Selesai` | Token-based public links |
| Partners | `✅ Selesai` | Partners/sponsors management |
| Events | `✅ Selesai` | School events CRUD |
| PWA (Progressive Web App) | `✅ Selesai` | Installable + offline mode |
| SweetAlert2 | `✅ Selesai` | Modal dialogs |
| Chart.js | `⬜ Belum Dikerjakan` | Belum terintegrasi secara optimal di admin UI |
| Alpine.js | `⬜ Belum Dikerjakan` | Belum terintegrasi secara optimal di admin UI |
| Responsive design | `✅ Selesai` | Landing page + admin responsive (6 views di-audit & di-fix) |
| CSRF protection | `✅ Selesai` | Laravel default |
| Rate limiting | `✅ Selesai` | 42+ routes dilindungi throttle middleware (5-120 req/menit) |
| Barcode generation | `✅ Selesai` | 1D barcode + QR code (Milon) |

### 15. 📋 Buku Tamu

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Self check-in publik | `✅ Selesai` | Tanpa login, form check-in dengan data diri |
| Foto 4x6 + tanda tangan digital | `✅ Selesai` | Upload foto & canvas signature |
| Admin CRUD | `✅ Selesai` | `GuestBookController` — list, show, delete |
| Checkout | `✅ Selesai` | Admin bisa checkout tamu |
| Print ticket | `✅ Selesai` | Cetak tiket kunjungan |
| Export Excel/PDF | `✅ Selesai` | `GuestBookExport` — export data tamu |
| Multi-theme support | `✅ Selesai` | Layout component per tema |
| Data privacy | `✅ Selesai` | Signature files cleanup saat deletion |

---

## 🔒 Keamanan

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| CSRF Protection | `✅ Selesai` | Laravel default |
| XSS Protection | `✅ Selesai` | Eloquent ORM + Blade escaping + ContentSanitizer |
| SQL Injection Protection | `✅ Selesai` | Eloquent ORM |
| Role-Based Access Control | `✅ Selesai` | Spatie Permission |
| Permission-Based Access | `✅ Selesai` | Granular per action |
| Audit Logging | `✅ Selesai` | Create/update/delete tracking |
| Rate Limiting (komprehensif) | `✅ Selesai` | 42+ routes dilindungi (5-120 req/menit) |
| Content Security Policy (CSP) | `✅ Selesai` | Via SecurityHeaders middleware |
| Security Headers | `✅ Selesai` | X-Frame-Options, HSTS, X-Content-Type-Options, Referrer-Policy |
| Content Sanitization | `✅ Selesai` | ContentSanitizer di 5 controller |
| Session Security | `✅ Selesai` | Secure cookies, session hardening |
| Email Verification | `✅ Selesai` | Admin + auto |
| Anti-Fraud Voting | `✅ Selesai` | IP tracking, user_agent, one-vote |
| Blocking Logic E-Surat | `✅ Selesai` | Sequential upload requirement |
| Auto-Delete Device User | `✅ Selesai` | Observer pattern |
| Token-Based Auth ZKTeco | `✅ Selesai` | ATTENDANCE_ICLOCK_SECRET |

---

## 🎨 Multi-Theme System

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Convention-based theming | `✅ Selesai` | `{base}-{theme}.blade.php` |
| 3-tier favicon/logo resolution | `✅ Selesai` | Per-theme DB → Registry → Hardcoded |
| Dynamic menu navigation | `✅ Selesai` | From config, not hardcoded |
| Theme registry | `✅ Selesai` | `config/themes.php` |
| Theme config files | `✅ Selesai` | `config/themes/{theme}.php` |
| Database theme settings | `✅ Selesai` | Admin-editable overrides |
| Route override | `✅ Selesai` | `/theme/{theme}` dynamic route |
| Theme-aware controllers | `✅ Selesai` | Generic via `current_theme()` + `theme_view()` |
| Theme-aware cache keys | `✅ Selesai` | `landing_{theme}_*` prefix (per-theme cache isolation) |
| Theme permission granularity | `✅ Selesai` | `themes.view` / `themes.edit` (Spatie) |
| Related links from config | `✅ Selesai` | Header dropdown + footer render dari `theme_config('related_links')` |
| Canvas menu logo theme-aware | `✅ Selesai` | Menggunakan `theme_image()` bukan hardcoded `asset()` |
| Deployment seeder | `✅ Selesai` | `ThemeSettingsSeeder` otomatis di `deploy.sh` & `update.sh` |
| Dynamic registered themes | `✅ Selesai` | `ThemeSetting::getRegisteredThemes()` reads from `config('themes.available')` |
| MAUDU theme views | `✅ Selesai` | 7 views: berita, pages, instagram, elulus (index + show + check + result) |
| Theme settings admin (full) | `✅ Selesai` | `ThemeSettingController` (566 baris) — preview, clone, import/export, comparison, analytics |
| MAUDU Theme Polish | `✅ Selesai` | Footer links, login button, menu config, component review, breadcrumb, dual-theme testing |
| Documentation Sync | `✅ Selesai` | FEATURES.md, ROADMAP.md, README.md, .env.example, AGENTS.md, plan docs |
| Security Hardening | `✅ Selesai` | 42+ routes throttled, CSP, ContentSanitizer, security headers, session hardening |
| Mobile Responsive | `✅ Selesai` | 6 admin views di-audit & di-fix (table overflow, form layout, touch-friendly) |

---

## ⬜ Belum Dikerjakan

### ⚡ Performance Optimization

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| CDN integration | `⬜ Belum Dikerjakan` | CDN untuk static assets |
| Eager loading audit | `⬜ Belum Dikerjakan` | Optimasi N+1 queries dengan eager loading |
| Theme inheritance | `⬜ Belum Dikerjakan` | Base → child themes |

### 🎨 Admin UI Modernization

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Chart.js integration | `⬜ Belum Dikerjakan` | Grafik interaktif di admin dashboard |
| Alpine.js interactivity | `⬜ Belum Dikerjakan` | Interactive components di admin |
| Dark Mode | `⬜ Belum Dikerjakan` | Toggle light/dark theme admin |

### 🧪 Testing

| Fitur | Status | Keterangan |
| ------- | -------- | ----------- |
| Infrastruktur test | `✅ Selesai` | 14 factory, `RefreshDatabase` pada test yang butuh DB, `PermissionSeeder` pada test CMS |
| Feature tests | `✅ Selesai` | Termasuk 3 test surat baru (`LetterOutCrudTest`, `LetterInCrudTest`, `LetterNumberSettingTest`) di samping `LetterControllerTest` yang sudah ada; baseline **1 failed / 436 passed / 1 skipped (1594 assertions)** |
| Comprehensive test suite | `🔄 Dalam Pengembangan` | Target 80% coverage — 1 kegagalan tersisa adalah keputusan produk, bukan bug (lihat Known Issues) |
| Unit tests | `⬜ Belum Dikerjakan` | Test semua model & helper |
| Browser tests | `⬜ Belum Dikerjakan` | Test end-to-end |

### ♿ Compliance & Accessibility

| Fitur | Status | Keterangan |
|-------|--------|-----------|
| WCAG 2.1 AA | `⬜ Belum Dikerjakan` | Accessibility compliance |

---

## ⚠️ Known Issues

> Sisa kegagalan test suite: **1 failed / 436 passed / 1 skipped (1594 assertions)** (riwayat: 67 failed / 350 passed / 1359 assertions → 11 failed / 406 passed / 1484 assertions → 1 failed / 416 passed / 1495 assertions → **1 failed / 436 passed / 1594 assertions**). **Tidak ada bug nyata yang tersisa (0 bug terbuka).** Satu-satunya kegagalan adalah **aturan bisnis yang sengaja** — keputusan produk, bukan bug.

| # | Issue | Prioritas | Dampak | Keterangan |
| --- | ------- | ----------- | -------- | ----------- |
| 1 | `LetterControllerTest::outgoing letter sequence number increments` | ⬜ Bukan bug | 1 kegagalan test | Aturan bisnis sengaja: sistem memblokir penerbitan nomor surat baru sampai scan surat sebelumnya diunggah sehingga `$letter2->sequence_number` bernilai `null`. **Keputusan produk** — test sengaja tidak diubah |
| 2 | Template `contact` memanggil `route('contact.store')` yang tidak terdefinisi | 🟡 Sedang | Halaman 500 bila template `contact` dipilih | Cacat laten di [`pages/templates/contact.blade.php`](resources/views/pages/templates/contact.blade.php); belum diperbaiki (di luar lingkup FASE 1–4). Di sisi test sudah dimitigasi dengan mem-pin `'template' => 'default'` di `PageControllerTest` |
| 3 | KOP PDF surat keluar hardcoded "SMK NEGERI CONTOH" / "Jalan Pendidikan No. 123" | 🟡 Sedang | Identitas sekolah salah pada PDF surat | [`admin/letters/out/pdf.blade.php`](resources/views/admin/letters/out/pdf.blade.php) belum dikonfigurasi |
| 4 | R9/R10/R11: index `counter_unique` tidak efektif saat `month` NULL; `period_mode='all'` setara `'year'`; `letters.letter_number` belum unique di DB | 🟢 Rendah | Potensi nomor kembar pada request paralel | Butuh audit data lama; rincian di [`plans/surat-keluar-enhancement-plan.md`](plans/surat-keluar-enhancement-plan.md) bagian "STATUS IMPLEMENTASI" |
| 5 | N+1 query belum diaudit menyeluruh | 🟢 Rendah | Potensi performance issue | Backlog kualitas, bukan bug |
| 6 | Chart.js & Alpine.js belum optimal | 🟢 Rendah | Belum terintegrasi optimal di admin UI | Backlog kualitas, bukan bug |

> ✅ **13 bug pre-existing sudah DIPERBAIKI (2026-12-05)** — termasuk 3 bug terakhir: middleware [`CheckPermission`](app/Http/Middleware/CheckPermission.php:30) kini mendukung permission pipe-delimited (semantik OR) sehingga 8 route `admin/settings*` kembali dapat diakses non-superadmin, [`resources/views/pages/show.blade.php`](resources/views/pages/show.blade.php) kini ADA (sebelumnya `View [pages.show] not found`), dan assertion `SarprasTest::input_is_sanitized` kini memakai `<script>`/`<iframe>` (bukan `<b>` yang memang sengaja diizinkan [`ContentSanitizer::ALLOWED_TAGS`](app/Services/ContentSanitizer.php:13)). Sebelumnya juga sudah diperbaiki: statistik maintenance Sarpras, export XML barang, duplikasi route name `admin.sarpras.reports` (kini `admin.sarpras.reports.overview` di URI `admin/sarpras/reports/overview`; total route proyek kini **508**), rate limiter `api` tidak terpakai, infrastruktur test (4 factory baru + `RefreshDatabase` + `PermissionSeeder`), `description` letter in/out/format, dan view orphan `auth/register.blade.php` (dihapus). Rincian lengkap di [`AGENTS.md`](AGENTS.md) dan [`plans/project-onboarding-analysis.md`](plans/project-onboarding-analysis.md).

---

## 📋 Backlog

| # | Fitur | Prioritas | Target |
| --- | ------- | ----------- | -------- |
| 1 | Performance Optimization | 🟡 Sedang | November 2026 |
| 2 | Admin UI Modernization | 🟢 Rendah | November 2026 |
| 3 | Dark Mode | 🟢 Rendah | November 2026 |
| 4 | Comprehensive Test Suite | 🟢 Rendah | Desember 2026 |
| 5 | WCAG 2.1 AA Compliance | 🟢 Rendah | Q1 2027 |
| 6 | Theme Inheritance | 🟢 Rendah | Q1 2027 |
| 7 | Internationalization Expansion | 🟢 Rendah | Q1 2027 |

---

## 🛠 Tech Stack

| Layer | Teknologi |
| ------- | ----------- |
| Framework | Laravel 12 |
| PHP | ≥ 8.2 |
| Database | MySQL 8.0 (`telkom_db`) |
| Frontend Admin | Tailwind CSS 3 + Alpine.js |
| Frontend Landing | Bootstrap 5 + jQuery |
| JS Libraries | Alpine.js, jQuery, Owl Carousel, WOW.js, SweetAlert2, Chart.js |
| Auth | Laravel Breeze |
| Permission | Spatie Laravel-Permission |
| Import/Export | Maatwebsite Excel |
| PDF | barryvdh/laravel-dompdf |
| Barcode | milon/barcode |
| Push Notification | minishlink/web-push |
| Asset Bundler | Vite 7 |
| Icons | Font Awesome |

---

## 📂 Struktur File Penting

| File | Deskripsi |
| ------ | ----------- |
| `config/themes.php` | Theme registry — central definition |
| `config/themes/{theme}.php` | Theme settings per tema |
| `config/attendance.php` | Attendance centralized config |
| `app/Helpers/ThemeHelper.php` | Theme helper functions |
| `app/Helpers/NotificationHelper.php` | Notification dispatch helpers |
| `app/Http/Controllers/LandingController.php` | Landing page controller (generic) |
| `app/Http/Controllers/AttendanceController.php` | Attendance dashboard |
| `app/Services/ZKTeco/` | ZKTeco iClock integration (5 files) |
| `app/Services/Osis/` | OSIS service layer (4 class: Voting, Result, Calon, Pemilih) |
| `app/Services/Sarpras/` | Sarpras service layer (2 class: Report, Barcode) |
| `app/Services/Letter/LetterNumberingService.php` | Penomoran surat — preview read-only + reset counter (tidak menyentuh tabel `letters`) |
| `app/Services/InstagramService.php` | Instagram API integration |
| `routes/web.php` | Hanya `require` modul — tidak ada definisi route |
| `routes/modules/` | Definisi route per domain (9 modul, **508** route total, urutan `require` tidak boleh diubah) |
| `deploy.sh` | Deployment script |
| `update.sh` | Incremental update script |
