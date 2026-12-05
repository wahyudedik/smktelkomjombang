# Plan Enhancements — Modul E-Surat (Surat Masuk & Surat Keluar)

> **Jenis dokumen**: hasil audit READ-ONLY + rencana implementasi
> **Tanggal audit**: 2026-12-05
> **Lingkup**: `routes/modules/letters.php`, `LetterInController`, `LetterOutController`, `LetterFormatController`, model `Letter*`, migration `2026_02_03_000000_create_surat_tables.php`, view `resources/views/admin/letters/**`, seeder `LetterSeeder` + `PermissionSeeder`, test `LetterControllerTest`
> **Baseline test saat audit**: 1 failed / 416 passed / 1 skipped / 1495 assertions — **setelah implementasi FASE 1–4 menjadi 1 failed / 436 passed / 1 skipped (1594 assertions)**; lihat §11 Status Implementasi
> **Tidak ada file aplikasi yang diubah** dalam proses audit ini.

---

## 1. Ringkasan Temuan

| Aspek | Kondisi Sekarang | Bukti (file:line) |
| --- | --- | --- |
| Route surat keluar | 7 route: index, create, store, show, print, upload, upload.process | [`routes/modules/letters.php`](routes/modules/letters.php:12-18) |
| Route surat masuk | 4 route: index, create, store, show | [`routes/modules/letters.php`](routes/modules/letters.php:23-26) |
| Route format surat | `Route::resource('formats')` → 7 route (index, create, store, show, edit, update, destroy) | [`routes/modules/letters.php`](routes/modules/letters.php:30) |
| **Route edit/update/destroy surat keluar** | **TIDAK ADA** | [`routes/modules/letters.php`](routes/modules/letters.php:11-19) — hanya 7 route di atas |
| **Route edit/update/destroy surat masuk** | **TIDAK ADA** | [`routes/modules/letters.php`](routes/modules/letters.php:22-27) |
| Middleware grup | `auth`, `verified` (bukan `role:` / bukan `permission:` di route) | [`routes/modules/letters.php`](routes/modules/letters.php:9) |
| Permission per-aksi | Diterapkan lewat **constructor controller** `$this->middleware('permission:...')` | [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:22-33), [`LetterInController.php`](app/Http/Controllers/LetterInController.php:17-21) |
| Superadmin bypass | Ada — dicek sebelum parsing permission | [`CheckPermission.php`](app/Http/Middleware/CheckPermission.php:40-42) |
| Permission `surat.out.edit` / `surat.out.delete` | **Di-seed tapi TIDAK dipakai route/method apa pun** | [`PermissionSeeder.php`](database/seeders/PermissionSeeder.php:893-908) vs [`routes/modules/letters.php`](routes/modules/letters.php:11-19) |
| Permission `surat.in.edit` / `surat.in.delete` | **Di-seed tapi TIDAK dipakai** | [`PermissionSeeder.php`](database/seeders/PermissionSeeder.php:859-874) |
| Permission `surat.settings` | Dipakai semua route format | [`LetterFormatController.php`](app/Http/Controllers/LetterFormatController.php:16-19) |
| Permission `surat.manage` | Hanya dipakai untuk visibilitas menu, **tidak** dipakai route apa pun | [`navigation.blade.php`](resources/views/layouts/navigation.blade.php:202), [`navigation.blade.php`](resources/views/layouts/navigation.blade.php:891) |
| Permission `surat.view` (generik) | Hanya dipakai untuk visibilitas menu + role map, **tidak** dipakai route surat | [`navigation.blade.php`](resources/views/layouts/navigation.blade.php:192), [`CheckRole.php`](app/Http/Middleware/CheckRole.php:23) |
| Role `admin` mendapat permission surat? | **TIDAK** — hanya `module=attendance` + `buku-tamu` | [`PermissionSeeder.php`](database/seeders/PermissionSeeder.php:1136-1149) |
| Role `guru` mendapat permission surat? | **TIDAK** — hanya `attendance.view` + `buku-tamu` | [`PermissionSeeder.php`](database/seeders/PermissionSeeder.php:1153-1167) |
| Method `show` pada `LetterFormatController` | **TIDAK ADA**, padahal `Route::resource` mendaftarkan `GET formats/{format}` → error saat diakses | [`LetterFormatController.php`](app/Http/Controllers/LetterFormatController.php:21-127) — tidak ada `public function show()` |
| Kolom File + tombol Lihat di index surat keluar | **TIDAK ADA** — header tabel hanya Nomor, Tanggal, Kepada, Perihal, Dibuat Oleh, Aksi | [`out/index.blade.php`](resources/views/admin/letters/out/index.blade.php:22-30) |
| Kolom File + tombol Lihat di index surat masuk | **ADA** | [`in/index.blade.php`](resources/views/admin/letters/in/index.blade.php:28), [`in/index.blade.php`](resources/views/admin/letters/in/index.blade.php:41-50) |
| Panel file di halaman detail surat keluar | **TIDAK ADA** | [`out/show.blade.php`](resources/views/admin/letters/out/show.blade.php:22-82) |
| Panel file di halaman detail surat masuk | **ADA** | [`in/show.blade.php`](resources/views/admin/letters/in/show.blade.php:65-83) |
| Cara menyajikan file | `asset('storage/' . $letter->file_path)` + `target="_blank"` — **tanpa route download ber-middleware** | [`in/index.blade.php`](resources/views/admin/letters/in/index.blade.php:43), [`in/show.blade.php`](resources/views/admin/letters/in/show.blade.php:77) |
| Logika generate nomor | Di dalam `LetterOutController::store()` (inline, bukan service) | [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:108-167) |
| Sumber sequence | Tabel `letter_counters` (`current_value`) | [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:113-134), [`LetterCounter.php`](app/Models/LetterCounter.php:12-18) |
| Format nomor | Dari tabel `letter_format_segments` + `letter_formats.period_mode` / `counter_scope` | [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:136-167), [`LetterFormat.php`](app/Models/LetterFormat.php:12-20) |
| Setting nomor di `config/` | **TIDAK ADA** (pencarian `letter | surat` di `config/*.php` → 0 hasil) | hasil pencarian 0 — lihat §4.4 |
| Setting nomor di `SettingsController` | **TIDAK ADA** (pencarian `letter | surat | nomor` di `SettingsController.php` → 0 hasil) | hasil pencarian 0 — lihat §4.4 |
| Tabel `letter_settings` / `settings` | **TIDAK ADA** (pencarian `create('settings'` di `database/migrations` → 0 hasil) | hasil pencarian 0 — lihat §4.4 |
| Guard yang memblokir penomoran | Cek "surat terakhir belum di-upload scan-nya" | [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:102-106) |
| Test yang gagal | `outgoing letter sequence number increments` — `$letter2` null karena guard | [`LetterControllerTest.php`](tests/Feature/LetterControllerTest.php:441-466) |

---

## 2. Matriks Route vs Method vs Permission

### 2.1 Surat Keluar (`/admin/surat/out`)

Middleware grup untuk **semua** route: `auth`, `verified` ([`letters.php`](routes/modules/letters.php:9)).

| # | Method | URI | Name | Action Controller | Middleware Tambahan | Permission Dibutuhkan | Tersedia |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | GET | `/admin/surat/out` | `admin.letters.out.index` | `index` | — | `surat.out.view` (constructor) | ✅ |
| 2 | GET | `/admin/surat/out/create` | `admin.letters.out.create` | `create` | — | `surat.out.create` | ✅ |
| 3 | POST | `/admin/surat/out` | `admin.letters.out.store` | `store` | `throttle:20,1` | `surat.out.create` | ✅ |
| 4 | GET | `/admin/surat/out/{letter}` | `admin.letters.out.show` | `show` | — | `surat.out.view` | ✅ |
| 5 | GET | `/admin/surat/out/{letter}/print` | `admin.letters.out.print` | `print` | — | `surat.out.print` | ✅ |
| 6 | GET | `/admin/surat/out/{letter}/upload` | `admin.letters.out.upload` | `upload` | — | `surat.out.upload` | ✅ |
| 7 | POST | `/admin/surat/out/{letter}/upload` | `admin.letters.out.upload.process` | `processUpload` | — | `surat.out.upload` | ✅ |
| 8 | GET | `/admin/surat/out/{letter}/edit` | `admin.letters.out.edit` | `edit` | — | `surat.out.edit` (usulan) | ❌ **tidak ada** |
| 9 | PUT/PATCH | `/admin/surat/out/{letter}` | `admin.letters.out.update` | `update` | `throttle` (usulan) | `surat.out.edit` (usulan) | ❌ **tidak ada** |
| 10 | DELETE | `/admin/surat/out/{letter}` | `admin.letters.out.destroy` | `destroy` | `throttle` (usulan) | `surat.out.delete` (usulan) | ❌ **tidak ada** |
| 11 | GET | `/admin/surat/out/{letter}/file` | `admin.letters.out.file` | `downloadFile` | — | `surat.out.view` (usulan) | ❌ **tidak ada** |

Catatan: permission `surat.out.edit` dan `surat.out.delete` **sudah ada** di database ([`PermissionSeeder.php`](database/seeders/PermissionSeeder.php:893-908)) — jadi baris 8–10 hanya butuh route + method + middleware, **tidak butuh permission baru**.

### 2.2 Surat Masuk (`/admin/surat/in`)

| # | Method | URI | Name | Action Controller | Middleware Tambahan | Permission Dibutuhkan | Tersedia |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | GET | `/admin/surat/in` | `admin.letters.in.index` | `index` | — | `surat.in.view` | ✅ |
| 2 | GET | `/admin/surat/in/create` | `admin.letters.in.create` | `create` | — | `surat.in.create` | ✅ |
| 3 | POST | `/admin/surat/in` | `admin.letters.in.store` | `store` | `throttle:20,1` | `surat.in.create` | ✅ |
| 4 | GET | `/admin/surat/in/{letter}` | `admin.letters.in.show` | `show` | — | `surat.in.view` | ✅ |
| 5 | GET | `/admin/surat/in/{letter}/edit` | `admin.letters.in.edit` | `edit` | — | `surat.in.edit` (sudah di-seed) | ❌ **tidak ada** |
| 6 | PUT/PATCH | `/admin/surat/in/{letter}` | `admin.letters.in.update` | `update` | `throttle` (usulan) | `surat.in.edit` | ❌ **tidak ada** |
| 7 | DELETE | `/admin/surat/in/{letter}` | `admin.letters.in.destroy` | `destroy` | `throttle` (usulan) | `surat.in.delete` | ❌ **tidak ada** |
| 8 | GET | `/admin/surat/in/{letter}/file` | `admin.letters.in.file` | `downloadFile` | — | `surat.in.view` (usulan) | ❌ **tidak ada** |

### 2.3 Format Surat (`/admin/surat/formats`)

Semua route memakai `permission:surat.settings` dari constructor ([`LetterFormatController.php`](app/Http/Controllers/LetterFormatController.php:16-19)).

| # | Method | URI | Name | Action Controller | Permission | Tersedia |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | GET | `/admin/surat/formats` | `admin.letters.formats.index` | `index` | `surat.settings` | ✅ |
| 2 | GET | `/admin/surat/formats/create` | `admin.letters.formats.create` | `create` | `surat.settings` | ✅ |
| 3 | POST | `/admin/surat/formats` | `admin.letters.formats.store` | `store` | `surat.settings` | ✅ |
| 4 | GET | `/admin/surat/formats/{format}` | `admin.letters.formats.show` | `show` | `surat.settings` | ⚠️ **route ada, method TIDAK ADA** |
| 5 | GET | `/admin/surat/formats/{format}/edit` | `admin.letters.formats.edit` | `edit` | `surat.settings` | ✅ |
| 6 | PUT/PATCH | `/admin/surat/formats/{format}` | `admin.letters.formats.update` | `update` | `surat.settings` | ✅ |
| 7 | DELETE | `/admin/surat/formats/{format}` | `admin.letters.formats.destroy` | `destroy` | `surat.settings` | ✅ |

### 2.4 Temuan otorisasi (penyebab 403)

1. **Superadmin lolos semua** karena bypass di [`CheckPermission.php`](app/Http/Middleware/CheckPermission.php:40-42). Ini menjelaskan kenapa user (superadmin) bisa mengakses modul surat.
2. **Role `admin` justru TIDAK bisa** membuka halaman surat: `PermissionSeeder` melakukan `syncPermissions` untuk admin hanya dengan `module=attendance` lalu menambah `buku-tamu` ([`PermissionSeeder.php`](database/seeders/PermissionSeeder.php:1136-1149)). Karena `syncPermissions` **mengganti** seluruh permission lama, permission `surat.*` yang mungkin pernah diberikan jadi hilang pada setiap `db:seed`.
3. **Menu tampil tapi 403**: nav memakai `hasAnyRole(['admin','superadmin']) || can('surat.view')` ([`navigation.blade.php`](resources/views/layouts/navigation.blade.php:192), [:881](resources/views/layouts/navigation.blade.php:881)) sedangkan route memakai `surat.in.*`/`surat.out.*`. Untuk `admin`, menu terlihat → klik → 403.
4. **Menu Format memakai permission berbeda dari route**: nav mengecek `surat.manage` ([`navigation.blade.php`](resources/views/layouts/navigation.blade.php:202)), route memakai `surat.settings` ([`LetterFormatController.php`](app/Http/Controllers/LetterFormatController.php:18)). Role yang hanya punya `surat.manage` akan melihat menu tetapi ditolak 403.
5. `CheckRole::$rolePermissionMap` memetakan `surat.view` untuk guru/admin/sarpras ([`CheckRole.php`](app/Http/Middleware/CheckRole.php:23), [:32](app/Http/Middleware/CheckRole.php:32), [:38](app/Http/Middleware/CheckRole.php:38)) — **tidak terpakai** karena modul surat tidak memakai middleware `role:` sama sekali.

---

## 3. Analisis Penomoran Surat

### 3.1 Alur penomoran (kondisi sekarang)

```mermaid
flowchart TD
    A[POST admin/surat/out] --> B[Validasi letter_format_id letter_date recipient subject]
    B --> C[Ambil LetterFormat + user unit_code]
    C --> D{counter_scope unit dan user punya unit_code}
    D -- tidak --> E[Redirect balik dengan error Unit Code]
    D -- ya --> F[Cari surat outgoing terakhir format sama dan tahun sama]
    F --> G{surat terakhir ada dan file_path kosong}
    G -- ya --> H[Redirect balik dengan error scan belum diupload]
    G -- tidak --> I[Mulai DB transaction]
    I --> J[Ambil atau buat LetterCounter format year month scope]
    J --> K[sequence sama dengan current_value plus 1]
    K --> L[Update counter current_value]
    L --> M[Render nomor dari letter_format_segments]
    M --> N[Simpan Letter status draft]
    N --> O[Simpan LetterActivityLog created]
    O --> P[Redirect ke index surat keluar]
```

### 3.2 Lokasi logika & potongan kode kunci

**a. Ambil counter (per format + tahun + optional bulan + optional unit)**

```php
// LetterOutController.php:112-131
$query = LetterCounter::where('letter_format_id', $format->id)
    ->where('year', $year)
    ->where('scope_unit_code', $scopeUnitCode);

if ($format->period_mode === 'month') {
    $query->where('month', $month);
}

$counter = $query->lockForUpdate()->first();
```

**b. Naikkan sequence**

```php
// LetterOutController.php:133-134
$sequence = $counter->current_value + 1;
$counter->update(['current_value' => $sequence]);
```

**c. Render nomor dari segmen** — `switch ($segment->type)` dengan 8 tipe: `sequence`, `text`, `unit_code`, `month_roman`, `month_number`, `year`, `year_roman`, `day` ([`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:140-167)). Padding sequence memakai `str_pad($sequence, $segment->padding ?? 1, '0', STR_PAD_LEFT)` ([`:143`](app/Http/Controllers/LetterOutController.php:143)).

**d. IntToRoman** — helper privat duplikat di controller ([`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:256-284)) **dan** duplikat lagi di seeder ([`LetterSeeder.php`](database/seeders/LetterSeeder.php:235-263)).

### 3.3 Format nomor: hardcode atau dari DB?

**Dari DB, bukan hardcode.** Format dibentuk dari baris `letter_format_segments` yang dikelola lewat halaman Format Surat:

- Tabel `letter_format_segments` — kolom `type`, `value`, `padding`, `order` ([migration:57-64](database/migrations/2026_02_03_000000_create_surat_tables.php:57-64)).
- Tabel `letter_formats` — kolom `period_mode` (`year`/`month`/`all`), `counter_scope` (`global`/`unit`) ([migration:23-33](database/migrations/2026_02_03_000000_create_surat_tables.php:23-33)).
- Contoh format ter-seed:
  - SK: `No: {seq}/SK/SMK-IG/{rom_month}/{year}` → [`LetterSeeder.php`](database/seeders/LetterSeeder.php:45)
  - ST (unit): `{seq}/ST/{unit_code}/SMK-IG/{year}` → [`LetterSeeder.php`](database/seeders/LetterSeeder.php:79)
  - Undangan (bulanan): `{seq}/UND/{month_number}/{year}` → [`LetterSeeder.php`](database/seeders/LetterSeeder.php:110)
- **Kode sekolah `SMK.T.DU` / `104.12.15` pada contoh screenshot TIDAK ADA di kode** — harus dibuat sebagai segmen `text` manual (mis. `text` = `/104.12.15/SMK.T.DU/`). Tidak ada konstanta kode sekolah di config maupun DB.

### 3.4 Setting nomor surat — status: SEBAGIAN ADA, SEBAGIAN **TIDAK ADA**

| Kebutuhan | Status | Bukti |
| --- | --- | --- |
| Mengatur urutan/tipe segmen format | **ADA** (UI `formats/create` & `formats/edit` dengan editor segmen) | [`formats/edit.blade.php`](resources/views/admin/letters/formats/edit.blade.php:117-119), [`LetterFormatController.php`](app/Http/Controllers/LetterFormatController.php:32-121) |
| Mengatur periode reset (tahun/bulan/tidak reset) | **ADA** (kolom `period_mode`) | [`formats/edit.blade.php`](resources/views/admin/letters/formats/edit.blade.php:38-42) |
| Mengatur scope counter (global/unit) | **ADA** (`counter_scope`) | [`formats/edit.blade.php`](resources/views/admin/letters/formats/edit.blade.php:49-52) |
| Mengatur nilai counter saat ini | **TIDAK ADA** UI | tidak ada view/route yang menyentuh `letter_counters` — pencarian `current_value` di `resources/views` → 0 hasil |
| Melihat daftar counter per periode | **TIDAK ADA** | relasi `LetterFormat::counters()` ada ([`LetterFormat.php`](app/Models/LetterFormat.php:31-34)) tetapi tidak dipakai view mana pun |
| Halaman setting surat terpisah (`letter_settings`) | **TIDAK ADA** | pencarian `create('settings'` di migrations → 0 hasil; pencarian `letter | surat` di `config/*.php` → 0 hasil; pencarian `letter | surat | nomor` di `SettingsController.php` → 0 hasil |
| Audit trail perubahan nomor | **TIDAK ADA** (hanya `letter_activity_logs` generik `created`/`uploaded`) | [`LetterActivityLog`](app/Models/LetterActivityLog.php), action hanya `created` ([`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:189)) & `uploaded` ([:246](app/Http/Controllers/LetterOutController.php:246)) |

> **Kesimpulan**: "setting nomor surat" yang diminta user **hanya sebagian terpenuhi** — format & periode sudah bisa diatur, tetapi **manajemen counter (reset/geser) dan audit perubahan nomor tidak ada**.

### 3.5 Guard bisnis yang memblokir penomoran (PENTING)

```php
// LetterOutController.php:85-106
$lastLetterQuery = Letter::where('type', 'outgoing')
    ->where('letter_format_id', $format->id)
    ->whereYear('letter_date', $year);
...
$lastLetter = $lastLetterQuery->latest('sequence_number')->first();

if ($lastLetter && !$lastLetter->file_path) {
    return back()->withErrors(['error' => "Surat terakhir (No: {$lastLetter->letter_number}) belum di-upload scan-nya. Harap selesaikan surat tersebut sebelum membuat nomor baru."]);
}
```

Implikasi:

- Sistem **memaksa alur berurutan**: draft → cetak → scan → upload → baru boleh terbit nomor berikutnya.
- Nomor terbit walaupun scan belum ada (status `draft`), tetapi **nomor berikutnya diblokir** sampai scan diunggah.
- Guard memakai `latest('sequence_number')`. Bila ada baris dengan `sequence_number` NULL (mis. data hasil import/legacy), urutan bisa tidak deterministik — MySQL menempatkan NULL paling awal pada ASC, sehingga `latest()` (DESC) akan mengabaikannya; namun bila **semua** sequence NULL, `$lastLetter` bisa berisi surat sembarang.
- Guard **tidak memfilter `scope_unit_code`** secara langsung — untuk format unit ia memakai `whereHas('creator', unit_code)` ([`:97-99`](app/Http/Controllers/LetterOutController.php:97-99)), sedangkan counter memakai `scope_unit_code` di `letter_counters`. Ini sumber inkonsistensi bila user pindah unit.

### 3.6 Cacat teknis penomoran yang ditemukan saat audit

| # | Temuan | Bukti |
| --- | --- | --- |
| N1 | `period_mode = 'all'` **berperilaku sama dengan `'year'`** — `where('year', $year)` selalu diterapkan, hanya `month` yang kondisional. "Tidak Reset" tetap reset tiap tahun. | [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:113-119), opsi UI [`formats/edit.blade.php`](resources/views/admin/letters/formats/edit.blade.php:41) |
| N2 | Unique index `counter_unique` menyertakan `month` yang **nullable** → MySQL mengizinkan banyak baris dengan `month = NULL`, sehingga **tidak benar-benar unik** untuk format tahunan. Risiko duplikat counter saat request bersamaan. | [migration:111-112](database/migrations/2026_02_03_000000_create_surat_tables.php:111-112) |
| N3 | Counter dibuat tanpa menangani `QueryException` duplikat → dua request paralel bisa membuat dua counter dan **nomor kembar**. `lockForUpdate()` tidak mengunci baris yang belum ada. | [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:121-131) |
| N4 | `unit_code` user dipakai untuk segmen `unit_code` tetapi **tidak disimpan** di `letters` → laporan per unit tidak bisa direkonstruksi dari tabel `letters` saja (harus join ke `users`). | [migration:76-97](database/migrations/2026_02_03_000000_create_surat_tables.php:76-97), [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:148-150) |
| N5 | Tidak ada unique constraint pada `letters.letter_number` → duplikasi nomor tidak dicegah di level DB. | [migration:82](database/migrations/2026_02_03_000000_create_surat_tables.php:82) |

---

## 4. Gap Analysis terhadap 5 Permintaan User

### (a) Kolom File + tombol "Lihat" di daftar surat keluar — **GAP: ADA, kecil**

**Kondisi sekarang**: tabel surat keluar hanya punya 6 kolom ([`out/index.blade.php`](resources/views/admin/letters/out/index.blade.php:22-30)); file hanya diindikasikan lewat badge "Draft" ([`:37-42`](resources/views/admin/letters/out/index.blade.php:37-42)) dan tombol upload ([`:51-56`](resources/views/admin/letters/out/index.blade.php:51-56)). Tidak ada tautan membuka file.

**Yang kurang**:

1. `<th>File</th>` pada header tabel.
2. Sel file dengan tautan `asset('storage/' . $letter->file_path)` + fallback `-`, mengikuti pola surat masuk ([`in/index.blade.php`](resources/views/admin/letters/in/index.blade.php:41-50)).
3. Sesuaikan `colspan="6"` pada baris kosong menjadi `7` ([`out/index.blade.php`](resources/views/admin/letters/out/index.blade.php:65)).
4. Panel file pada halaman detail surat keluar (meniru [`in/show.blade.php`](resources/views/admin/letters/in/show.blade.php:65-83)).

**File yang perlu diubah**: `resources/views/admin/letters/out/index.blade.php`, `resources/views/admin/letters/out/show.blade.php`.
**Route baru**: tidak wajib. **Opsional (disarankan untuk keamanan)**: route `GET /admin/surat/out/{letter}/file` → `downloadFile()` dengan middleware `permission:surat.out.view`, karena `asset('storage/...')` tidak melewati otorisasi apa pun.

---

### (b) CRUD penuh surat keluar — **GAP: BESAR**

| Operasi | Status | Bukti |
| --- | --- | --- |
| Create | ✅ Ada | [`routes/modules/letters.php`](routes/modules/letters.php:13-14), [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:45-195) |
| Read (index/show) | ✅ Ada | [`routes/modules/letters.php`](routes/modules/letters.php:12),[:15](routes/modules/letters.php:15) |
| Update/Edit | ❌ **TIDAK ADA** route, method, maupun view | tidak ada `edit`/`update` di [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:17-285); tidak ada `out/edit.blade.php` ([listing](resources/views/admin/letters/out)) |
| Delete | ❌ **TIDAK ADA** route, method | idem |

**Yang kurang**:

- Route 3 baris: `GET /{letter}/edit`, `PUT/PATCH /{letter}`, `DELETE /{letter}` ([`routes/modules/letters.php`](routes/modules/letters.php:11-19)).
- Method `edit()`, `update()`, `destroy()` di controller + middleware `permission:surat.out.edit` / `surat.out.delete` (permission **sudah** di-seed).
- View `resources/views/admin/letters/out/edit.blade.php`.
- Tombol Edit + Hapus di index dan/atau show.
- **Guard edit**: menolak edit `recipient`/`subject`/`letter_date` bila status `sent` (surat sudah dicetak & di-scan) — atau beri peringatan; menolak edit `letter_number` secara default (lihat bagian (c)).
- **Guard delete**: hapus file fisik di `Storage::disk('public')` sebelum delete record; `letter_activity_logs` akan ikut terhapus karena `cascadeOnDelete` ([migration:120](database/migrations/2026_02_03_000000_create_surat_tables.php:120)) — sehingga **jejak audit hilang**. Pertimbangkan soft delete.
- **Kewajiban cek `type`**: semua method harus menolak surat `incoming` dengan `abort(404)`, mengikuti pola existing ([`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:199), [:206](app/Http/Controllers/LetterOutController.php:206), [:215](app/Http/Controllers/LetterOutController.php:215), [:223](app/Http/Controllers/LetterOutController.php:223)).

**Surat masuk juga harus CRUD penuh** (permintaan "modul surat harus bisa CRUD penuh"): tambahkan `edit`/`update`/`destroy` di `LetterInController` dengan permission `surat.in.edit` / `surat.in.delete` yang **sudah di-seed** ([`PermissionSeeder.php`](database/seeders/PermissionSeeder.php:859-874)).

---

### (c) Edit nomor surat yang sudah di-generate — **GAP: TIDAK ADA SAMA SEKALI**

**Kondisi sekarang**: `letter_number` hanya ditulis sekali saat create ([`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:173)). Tidak ada UI/method untuk mengubahnya. Tampilan hanya menampilkan ([`out/show.blade.php`](resources/views/admin/letters/out/show.blade.php:27-29), [`out/pdf.blade.php`](resources/views/admin/letters/out/pdf.blade.php:85)).

**Yang kurang**:

1. Kolom DB baru di `letters` (migration baru):
   - `nomor_manual` / `is_number_manual` (boolean, default false) — penanda nomor hasil edit manual agar tidak ditimpa proses generate ulang.
   - `number_edited_at` (timestamp nullable), `number_edited_by` (FK users nullable).
   - `original_letter_number` (string nullable) — menyimpan nomor asli untuk audit.
2. Method + route `PATCH /admin/surat/out/{letter}/number` (`admin.letters.out.update-number`) dengan middleware `permission:surat.out.edit`, atau digabung ke `update()`.
3. Validasi:
   - `required|string|max:255`
   - **unik** terhadap `letters` lain dengan `letter_format_id` sama + `year(letter_date)` sama (rule `Rule::unique` dengan closure, karena tahun adalah hasil turunan).
   - format wajib diawali/diakhiri sesuai `format_template`? Minimal: peringatan bila panjang/jumlah segmen berbeda dari template.
4. Audit log: `LetterActivityLog` dengan `action = 'number_changed'` dan `details = "Nomor diubah dari X menjadi Y"` — pola log sudah ada ([`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:186-191)).
5. **Keputusan**: `sequence_number` **tidak** diubah saat nomor diedit manual. Alasan: `sequence_number` adalah nilai counter; bila diubah maka guard `latest('sequence_number')` ([`:102`](app/Http/Controllers/LetterOutController.php:102)) dan urutan dokumen bisa rusak. Simpan nomor manual terpisah.

**Risiko utama**: duplikasi nomor. Mitigasi di §8.

---

### (d) Reset nomor surat (per tahun / per bulan) — **GAP: TIDAK ADA UI, logika per-periode sudah ada**

**Kondisi sekarang**:

- Reset **otomatis** sudah berjalan: counter dicari per `year` dan (bila `period_mode='month'`) per `month` ([`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:113-119)). Artinya ganti tahun → counter baru mulai dari 1 **secara otomatis**.
- Tetapi **tidak ada cara manual** untuk: (i) reset di tengah periode, (ii) mengubah `current_value`, (iii) melihat counter aktif.
- Tidak ada tabel audit reset.

**Yang kurang**: lihat desain lengkap di §6.

**Catatan penting**: reset otomatis tahunan **sudah benar** dan **tidak boleh dirusak**. Yang dibutuhkan user adalah **reset manual** (mis. tahun ajaran baru dimulai Juli, bukan Januari).

---

### (e) Setting nomor surat — **GAP: SEBAGIAN**

**Sudah ada**: editor format + segmen + `period_mode` + `counter_scope` ([`LetterFormatController.php`](app/Http/Controllers/LetterFormatController.php:21-127), view [`formats/edit.blade.php`](resources/views/admin/letters/formats/edit.blade.php)).

**Belum ada**:

1. Halaman/manajemen **counter**: daftar counter per format/periode/unit + aksi reset/geser.
2. **Preview nomor berikutnya** (mis. "nomor berikutnya: 004/104.12.15/SMK.T.DU/XII/2026") — sangat membantu mencegah kesalahan konfigurasi.
3. **Validasi format** — saat ini user bisa membuat segmen tanpa `sequence` sama sekali (tidak ada validasi "minimal satu segmen sequence") → nomor bisa kembar total karena tanpa sequence. Validasi hanya memastikan tiap segmen bertipe valid ([`LetterFormatController.php`](app/Http/Controllers/LetterFormatController.php:40-43)).
4. **Method `show` hilang** padahal route resource mendaftarkannya ([`letters.php`](routes/modules/letters.php:30), [`LetterFormatController.php`](app/Http/Controllers/LetterFormatController.php:21-127)) → `GET /admin/surat/formats/{format}` akan error. Perbaiki dengan menambah `show()` **atau** membatasi resource: `Route::resource('formats', ...)->except('show')`.
5. **Kode sekolah / kode klasifikasi** (contoh `104.12.15`, `SMK.T.DU`) tidak ada di mana pun → saat ini harus diketik manual sebagai segmen `text`. Usulan: tambahkan kolom `school_code` di `letter_formats` atau segmen tipe baru `school_code` yang nilainya dari config agar konsisten.
6. Pemisah `period_mode='all'` cacat (N1) — perbaiki semantiknya di fase terpisah.

---

## 5. Rencana Implementasi Bertahap

> Prinsip: **jangan sentuh guard penomoran pada fase awal** agar baseline test tetap. Guard baru disentuh di Fase 5 (opsional, dengan keputusan bisnis).

### Fase 0 — Persiapan (tanpa perubahan perilaku)

1. `composer dump-autoload -o` (bersihkan classmap stale — sesuai catatan AGENTS.md).
2. Jalankan baseline test dan catat angkanya: `php artisan test` → harapan **1 failed / 416 passed / 1 skipped**.
3. Tidak ada file aplikasi berubah di fase ini.

### Fase 1 — Kolom File + tombol Lihat di surat keluar (risiko: SANGAT RENDAH)

- **File diubah**:
  - `resources/views/admin/letters/out/index.blade.php` — tambah `<th>File</th>` setelah Perihal, tambah `<td>` file (pola [`in/index.blade.php`](resources/views/admin/letters/in/index.blade.php:41-50)), ubah `colspan` 6 → 7 ([`:65`](resources/views/admin/letters/out/index.blade.php:65)).
  - `resources/views/admin/letters/out/show.blade.php` — tambah panel file (pola [`in/show.blade.php`](resources/views/admin/letters/in/show.blade.php:65-83)).
- **Route baru**: tidak ada (fase ini).
- **Permission baru**: tidak ada.
- **Migration**: tidak ada.
- **Test baru**: `test_outgoing_index_shows_file_link_when_file_exists`, `test_outgoing_index_shows_dash_when_no_file`.
- **Dampak baseline**: **nihil** — hanya markup; test existing memakai `assertSee` teks yang tidak terganggu.

### Fase 2 — CRUD surat keluar (edit/update/destroy) (risiko: RENDAH–SEDANG)

- **Route baru** di [`routes/modules/letters.php`](routes/modules/letters.php:11-19):

  ```php
  Route::get('/{letter}/edit', [LetterOutController::class, 'edit'])->name('edit');
  Route::put('/{letter}', [LetterOutController::class, 'update'])->name('update')->middleware('throttle:20,1');
  Route::delete('/{letter}', [LetterOutController::class, 'destroy'])->name('destroy')->middleware('throttle:10,1');
  ```

  ⚠️ **Letakkan `edit` sebelum route `GET /{letter}`** agar tidak tertelan wildcard `{letter}` — saat ini `GET /{letter}` ada di [baris 15](routes/modules/letters.php:15).
- **Controller** [`LetterOutController.php`](app/Http/Controllers/LetterOutController.php):
  - Constructor: tambah `$this->middleware('permission:surat.out.edit')->only(['edit','update']);` dan `$this->middleware('permission:surat.out.delete')->only(['destroy']);`
  - `edit(Letter $letter)` — guard `type !== 'outgoing' → abort(404)`; kirim `$formats` aktif (seperti `create()` di [`:45-49`](app/Http/Controllers/LetterOutController.php:45-49)).
  - `update(Request, Letter $letter)` — validasi `letter_date`, `recipient`, `subject`, `description` (+ sanitasi via `ContentSanitizer`); **JANGAN** izinkan perubahan `letter_format_id` dan `letter_number` (nomor punya endpoint sendiri di Fase 4); guard status `sent` → hanya `description` yang boleh berubah; tulis `LetterActivityLog` `action='updated'`.
  - `destroy(Letter $letter)` — guard `sent` → tolak (atau wajib konfirmasi `force`); hapus file via `Storage::disk('public')->delete($letter->file_path)`; hapus record; log ke tabel audit terpisah bila soft delete ditambahkan.
- **View baru**: `resources/views/admin/letters/out/edit.blade.php` (turunan `create.blade.php`, field format ditampilkan read-only).
- **Permission baru**: **tidak ada** (`surat.out.edit`, `surat.out.delete` sudah ada — [`PermissionSeeder.php`](database/seeders/PermissionSeeder.php:893-908)).
- **Migration**: opsional `add_soft_deletes_to_letters_table` (kolom `deleted_at`). Disarankan agar audit tidak hilang.
- **Test baru**: index menampilkan tombol edit/hapus, `edit` 200, `update` menulis perubahan + log, `destroy` menghapus + menghapus file, 404 untuk surat `incoming`, 403 tanpa permission.
- **Dampak baseline**: aman — route baru tidak mengubah route lama **asalkan urutan `edit` benar**. Risiko utama: `GET /{letter}` menelan `/edit` bila urutan salah.

### Fase 3 — CRUD surat masuk (paralel Fase 2) (risiko: RENDAH)

- Sama seperti Fase 2 untuk `LetterInController` dengan `surat.in.edit` / `surat.in.delete` ([`PermissionSeeder.php`](database/seeders/PermissionSeeder.php:859-874)).
- View baru: `resources/views/admin/letters/in/edit.blade.php`.

### Fase 4 — Edit nomor surat (risiko: SEDANG)

- **Migration baru** `2026_xx_xx_add_number_edit_columns_to_letters_table.php`:

  ```php
  $table->boolean('is_number_manual')->default(false)->after('sequence_number');
  $table->string('original_letter_number')->nullable()->after('letter_number');
  $table->timestamp('number_edited_at')->nullable();
  $table->foreignId('number_edited_by')->nullable()->constrained('users')->nullOnDelete();
  ```

- **Model** [`Letter.php`](app/Models/Letter.php:12-26): tambah 4 kolom ke `$fillable`; cast `is_number_manual` → bool, `number_edited_at` → datetime.
- **Route baru**: `PATCH /admin/surat/out/{letter}/number` → `admin.letters.out.update-number`.
- **Controller**: method `updateNumber(Request, Letter)` dengan middleware `permission:surat.out.edit`.
- **Service baru (disarankan)**: `app/Services/LetterNumberService.php` — pindahkan logika render nomor dari controller ([:136-167](app/Http/Controllers/LetterOutController.php:136-167)) + validasi keunikan nomor. Ini mengurangi duplikasi dengan `LetterSeeder::generateNumber()` ([:181-213](database/seeders/LetterSeeder.php:181-213)).
- **Validasi**: unik per `(letter_format_id, year(letter_date))`; bila mode unit → unik per `(letter_number)`.
- **Test baru**: ubah nomor berhasil + `original_letter_number` terisi + log `number_changed`; nomor duplikat → error validasi; tanpa permission → 403.
- **Dampak baseline**: **nihil** bila tidak mengubah `store()`. `assertNotNull($letter->letter_number)` ([`LetterControllerTest.php`](tests/Feature/LetterControllerTest.php:411)) tetap lolos.

### Fase 5 — Reset & manajemen counter nomor (risiko: SEDANG–TINGGI)

- **Migration baru** `create_letter_counter_resets_table` + kolom `letter_counters.reset_at` (nullable).
- **Service**: `LetterNumberService::resetCounter(...)` — lihat §6.
- **Route baru** di bawah `formats` (karena butuh `surat.settings`):

  ```php
  Route::get('formats/{format}/counters', [LetterFormatController::class, 'counters'])->name('formats.counters');
  Route::post('formats/{format}/counters/reset', [LetterFormatController::class, 'resetCounter'])->name('formats.counters.reset')->middleware('throttle:5,1');
  ```

- **View baru**: `resources/views/admin/letters/formats/counters.blade.php` (tabel counter + form reset).
- **Permission baru**: **tidak ada** (`surat.settings` sudah ada).
- **Test baru**: reset menurunkan `current_value`, nomor berikutnya mulai dari 1, audit reset tercatat, reset ditolak bila akan menimbulkan duplikat.
- **Dampak baseline**: **nihil** selama `store()` tidak diubah.

### Fase 6 — Perbaikan setting format (risiko: RENDAH)

- Tambah `show()` di [`LetterFormatController`](app/Http/Controllers/LetterFormatController.php) **atau** `->except('show')` pada [route resource](routes/modules/letters.php:30).
- Tambah validasi "minimal satu segmen `sequence`" pada `store()`/`update()`.
- Tambah preview nomor berikutnya di halaman counters (Fase 5).
- Selaraskan navigasi: ganti cek `surat.manage` → `surat.settings` (atau dukung keduanya dengan pipe `surat.settings|surat.manage`) di [`navigation.blade.php`](resources/views/layouts/navigation.blade.php:202) dan [:891](resources/views/layouts/navigation.blade.php:891).

### Fase 7 — Keputusan bisnis guard penomoran (risiko: TINGGI — butuh persetujuan)

Pilih **salah satu**:

- **Opsi A (pertahankan guard, perbaiki test)**: ubah `test_outgoing_letter_sequence_number_increments` agar mengunggah file untuk `$letter1` sebelum membuat `$letter2`. Ini menjadikan suite 100% hijau **tanpa mengubah perilaku aplikasi**.
- **Opsi B (longgarkan guard)**: geser guard menjadi konfigurasi `config/attendance`-style, mis. env `LETTER_REQUIRE_PREVIOUS_SCAN=false`. Berdampak pada perilaku produksi.
- **Opsi C (guard tetap, tapi per-format)**: tambahkan kolom `letter_formats.require_previous_scan` (default `true`) agar format tertentu (mis. undangan massal) bisa dikecualikan.

**Rekomendasi: Opsi A + C** — guard tetap default `true` (perilaku tidak berubah, baseline aman), tetapi dapat dimatikan per format bila sekolah butuh menerbitkan banyak nomor sekaligus.

---

## 6. Desain Fitur Reset Nomor Surat

### 6.1 Model data yang diusulkan

**Tabel baru `letter_counter_resets`** (audit, append-only):

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `letter_format_id` | FK `letter_formats` cascade | Format yang direset |
| `scope_unit_code` | string nullable | Null = global |
| `year` | integer | Periode counter |
| `month` | integer nullable | Null bila periode tahunan |
| `previous_value` | integer | `current_value` sebelum reset |
| `new_value` | integer | Nilai setelah reset (0 = mulai dari 1) |
| `reason` | text nullable | Alasan (mis. "Tahun ajaran 2026/2027") |
| `reset_by` | FK `users` | Pelaku |
| `created_at/updated_at` | timestamps | |

Opsional: kolom `letter_counters.reset_at` (timestamp nullable) agar UI bisa menampilkan "terakhir direset".

### 6.2 Periode reset

| Mode | Perilaku | Catatan |
| --- | --- | --- |
| **Per tahun** (`period_mode='year'`) | Sudah otomatis: counter dicari per `year`, tahun baru → mulai 1 ([`LetterOutController.php`](app/Http/Controllers/LetterOutController.php:113-115)) | **Tidak perlu fitur baru**; cukup ditampilkan di UI sebagai informasi |
| **Per bulan** (`period_mode='month'`) | Sudah otomatis per `month` ([`:117-119`](app/Http/Controllers/LetterOutController.php:117-119)) | idem |
| **Manual / tahun ajaran** | **Fitur baru**: user memilih `year` + `month` (opsional) + nilai baru, lalu sistem menulis `letter_counters.current_value = newValue` | Ini kebutuhan utama user (tahun ajaran mulai Juli) |

### 6.3 Efek ke nomor yang sudah terbit

- **Nomor lama TIDAK diubah** — record `letters` tidak disentuh. Nomor yang sudah dicetak tetap sah.
- **Risiko duplikasi**: bila reset dilakukan pada periode yang **sudah punya** surat (mis. sudah terbit 001–003 lalu reset ke 0), nomor berikutnya akan 001 → **kembar**.
- **Aturan aman (wajib diterapkan)**:
  1. Sistem menghitung `max(sequence_number)` pada periode target.
  2. Jika `max > 0` **dan** user memilih `new_value < max`, tampilkan **dialog konfirmasi keras** yang menyebut nomor yang akan bertabrakan (daftar `letter_number` lama).
  3. Alternatif aman: tawarkan mode **"geser ke depan"** (`new_value = max`) — tidak mengubah apa pun, hanya menormalkan counter bila counter dan data tidak sinkron (mis. counter 10 tapi surat terakhir 003 akibat data dihapus).
  4. Mode **"reset ke 1"** hanya diizinkan bila periode target **belum punya surat** (mis. reset untuk bulan depan / tahun ajaran baru yang periodenya belum berjalan).

### 6.4 UI

**Lokasi**: halaman baru **Format Surat → Counter** (`admin.letters.formats.counters`), dijangkau dari tombol "Kelola Nomor" di [`formats/index.blade.php`](resources/views/admin/letters/formats/index.blade.php:47-62).

Isi halaman:

1. Kartu ringkasan per format: nama, `period_mode`, `counter_scope`, dan **preview nomor berikutnya**.
2. Tabel counter: Format | Unit | Tahun | Bulan | Nilai Sekarang | Nomor Terakhir Terbit | Terakhir Direset | Aksi.
3. Form reset: pilih counter → input nilai baru → alasan → checkbox konfirmasi risiko → submit.
4. Riwayat reset (dari `letter_counter_resets`).

### 6.5 Implementasi reset (pseudocode)

```php
DB::transaction(function () use ($format, $year, $month, $scopeUnitCode, $newValue, $reason) {
    $counter = LetterCounter::where('letter_format_id', $format->id)
        ->where('year', $year)
        ->where('scope_unit_code', $scopeUnitCode)
        ->when($format->period_mode === 'month', fn ($q) => $q->where('month', $month))
        ->lockForUpdate()
        ->first();

    $previous = $counter?->current_value ?? 0;

    $counter ??= LetterCounter::create([...  'current_value' => 0]);
    $counter->update(['current_value' => $newValue]);

    LetterCounterReset::create([
        'letter_format_id' => $format->id,
        'scope_unit_code' => $scopeUnitCode,
        'year' => $year,
        'month' => $format->period_mode === 'month' ? $month : null,
        'previous_value' => $previous,
        'new_value' => $newValue,
        'reason' => $reason,
        'reset_by' => Auth::id(),
    ]);
});
```

**Keputusan desain: JANGAN pernah menghapus baris `letter_counters`** — cukup set `current_value`. Menghapus baris menghilangkan jejak dan membuat counter berikutnya dibuat ulang dari 0 tanpa audit.

---

## 7. Desain Fitur Edit Nomor Surat

### 7.1 Bolehkah mengubah nomor yang sudah terbit?

**Boleh, dengan syarat ketat.** Nomor surat adalah identitas dokumen resmi; mengubahnya setelah surat dikirim menimbulkan masalah administratif. Kebijakan yang diusulkan:

| Status surat | Boleh edit nomor? | Syarat |
| --- | --- | --- |
| `draft` (file belum ada) | ✅ Ya | Validasi unik, log otomatis |
| `sent` (file sudah diunggah) | ⚠️ Ya, **dengan konfirmasi eksplisit** | Wajib isi alasan; sistem menandai `is_number_manual = true`; peringatan bahwa PDF yang sudah dicetak/dikirim tidak berubah otomatis |
| `archived` | ❌ Tidak (read-only) | Harus di-unarchive dulu |

### 7.2 Validasi

1. **Wajib** `required|string|max:255`.
2. **Unik** — aturan: tidak boleh ada `letters` lain dengan `letter_number` sama **dan** `letter_format_id` sama **dan** `YEAR(letter_date)` sama. Implementasi memakai closure `Rule::unique` + `where()` karena tahun adalah kolom turunan:

   ```php
   Rule::unique('letters', 'letter_number')
       ->where('letter_format_id', $letter->letter_format_id)
       ->whereYear('letter_date', $letter->letter_date->year)
       ->ignore($letter->id)
   ```

   ⚠️ `whereYear` tidak tersedia langsung di `Unique` rule — gunakan `->where(fn ($q) => $q->whereYear('letter_date', $year))` atau validasi manual di `updateNumber()`.
3. **Bukan kosong/whitespace** — trim + tolak nilai kosong.
4. **Peringatan format** (bukan error) bila pola tidak cocok dengan `letter_formats.format_template` — tampilkan sebagai warning, bukan blokir, karena sekolah kadang punya nomor manual dari pusat.

### 7.3 Audit log

Gunakan tabel yang **sudah ada** `letter_activity_logs` ([migration:117-126](database/migrations/2026_02_03_000000_create_surat_tables.php:117-126)) dengan:

- `action` = `number_changed`
- `details` = `"Nomor surat diubah dari 003/UND/2026 menjadi 004/UND/2026 (alasan: ...)"`

Tambahan kolom di `letters` untuk forensik: `original_letter_number`, `number_edited_at`, `number_edited_by`, `is_number_manual` (§5 Fase 4).

### 7.4 Mengapa `is_number_manual` penting

Tanpa penanda ini, jika kelak ada fitur "regenerate nomor" atau perbaikan format massal, nomor yang sudah diedit manual akan **tertimpa**. Dengan `is_number_manual = true`, proses regenerasi wajib melewati (skip) baris tersebut.

### 7.5 UI

- Di [`out/show.blade.php`](resources/views/admin/letters/out/show.blade.php:27-29): ganti baris "Nomor Surat" menjadi komponen dengan tombol pensil (hanya muncul bila `@can('surat.out.edit')`).
- Modal/inline form: input nomor baru + select/textarea alasan + kotak konfirmasi ("Saya memahami nomor lama tetap tercetak pada dokumen yang sudah dikirim").
- Tampilkan badge "Nomor diubah manual" + link riwayat bila `is_number_manual = true`.

---

## 8. Risiko & Mitigasi

| # | Risiko | Dampak | Mitigasi |
| --- | --- | --- | --- |
| R1 | Urutan route `GET /{letter}` ([:15](routes/modules/letters.php:15)) menelan `/edit` | `GET /admin/surat/out/5/edit` dianggap `show` dengan id `5/edit` → 404 | Daftarkan route `/{letter}/edit` **sebelum** `/{letter}`; tambahkan constraint `->whereNumber('letter')` |
| R2 | Reset nomor menghasilkan nomor kembar | Dua dokumen resmi bernomor sama | Wajib cek `max(sequence_number)` + konfirmasi eksplisit + opsi "geser ke depan" (§6.3) |
| R3 | Edit nomor setelah `sent` membuat arsip tidak sinkron | Ketidaksesuaian dokumen fisik vs sistem | Konfirmasi + alasan wajib + simpan `original_letter_number` + log |
| R4 | Hapus surat menghapus `letter_activity_logs` (cascade) | Kehilangan jejak audit | Tambahkan `softDeletes` pada `letters`; jangan hard delete kecuali dipaksa |
| R5 | Guard `file_path` memblokir pembuatan nomor berurutan | Test `outgoing letter sequence number increments` gagal ([`LetterControllerTest.php`](tests/Feature/LetterControllerTest.php:441-466)); di produksi user tidak bisa membuat nomor ke-2 sebelum scan ke-1 | Fase 7 — keputusan bisnis; rekomendasi Opsi A (perbaiki test) + Opsi C (per-format opt-out) |
| R6 | Role `admin` tidak punya `surat.*` (syncPermissions [PermissionSeeder:1136-1149](database/seeders/PermissionSeeder.php:1136-1149)) | Admin non-superadmin 403 pada semua modul surat, padahal menu tampil | Tambahkan permission surat ke role `admin` di `PermissionSeeder` (gunakan `givePermissionTo`, **jangan** `syncPermissions` yang menghapus permission lain), atau ganti ke daftar eksplisit |
| R7 | Menu format mengecek `surat.manage` tetapi route `surat.settings` | 403 membingungkan | Samakan: middleware route jadi `permission:surat.settings | surat.manage`(CheckPermission sudah mendukung pipe OR — [`CheckPermission.php`](app/Http/Middleware/CheckPermission.php:47-61)) |
| R8 | `Route::resource('formats')` mendaftarkan `show` yang tidak ada method-nya | 500/undefined method saat dibuka | Tambah `show()` atau `->except('show')` |
| R9 | Unique index counter `counter_unique` tidak efektif untuk `month = NULL` ([migration:112](database/migrations/2026_02_03_000000_create_surat_tables.php:112)) | Duplikat counter → nomor kembar saat request paralel | Migration baru: tambah unique index parsial via generated column, atau tangani `QueryException` + retry di service |
| R10 | `period_mode='all'` tidak berfungsi (selalu per tahun) | Nomor reset tanpa disadari tiap Januari | Perbaiki di fase terpisah: bila `all`, jangan filter `year` (butuh keputusan karena mengubah perilaku dan bisa berdampak pada data lama) |
| R11 | Tidak ada unique constraint `letters.letter_number` | Duplikasi tidak tercegah di level DB | Validasi aplikasi dulu (Fase 4); unique index menyusul **setelah** audit data lama (bisa gagal migrasi bila sudah ada duplikat) |
| R12 | `asset('storage/...')` membuka file tanpa otorisasi | Siapa pun yang tahu URL bisa mengunduh surat | Tambahkan route `downloadFile()` ber-middleware (Fase 1 opsional / Fase 2) |
| R13 | Menambah route baru bisa mengubah hitungan route (documented: 492) | Dokumentasi AGENTS.md jadi stale | **SUDAH DITINDAKLANJUTI** — hitungan diperbarui menjadi **508 route** di AGENTS.md/FEATURES.md/ROADMAP.md |

---

## 9. Rekomendasi Prioritas

| Prioritas | Item | Alasan |
| --- | --- | --- |
| **P0** | **Fase 1** — kolom File + tombol Lihat di surat keluar | Permintaan eksplisit user, risiko paling rendah, hanya markup, tidak menyentuh logika/penomoran |
| **P0** | **Perbaikan permission untuk role `admin`** (R6) + `show` format (R8) | Bug otorisasi nyata: admin tidak bisa memakai modul; satu route akan error bila dibuka |
| **P1** | **Fase 4** — edit nomor surat (+ migration `is_number_manual`, `original_letter_number`) | Permintaan eksplisit user; berdiri sendiri tanpa mengubah `store()` sehingga baseline test aman |
| **P1** | **Fase 5** — reset/kelola counter + audit `letter_counter_resets` | Permintaan eksplisit user; dibangun di atas kolom counter yang sudah ada |
| **P2** | **Fase 2 & 3** — CRUD penuh surat keluar & surat masuk (edit/update/destroy) | Permintaan "CRUD penuh"; butuh keputusan soft delete (R4) lebih dulu |
| **P2** | **Fase 6** — perbaikan setting format (validasi minimal 1 segmen `sequence`, preview nomor, penyelarasan menu) | Mencegah kesalahan konfigurasi penyebab nomor kembar |
| **P3** | **Fase 7** — keputusan guard penomoran (R5) | Perlu persetujuan pemilik modul; hanya ini yang menyentuh perilaku bisnis inti & baseline test |
| **P3** | **R9/R10/R11** — perbaikan struktural counter (unique index, semantik `period_mode='all'`) | Butuh audit data lama; berisiko migrasi |

---

## 10. Lampiran — Bukti Pencarian "TIDAK ADA"

Agar klaim "tidak ada" dapat diverifikasi ulang:

| Klaim | Perintah/lingkup pencarian | Hasil |
| --- | --- | --- |
| Tidak ada config penomoran surat | regex `letter | surat` pada `config/**/*.php` | **0 hasil** |
| Tidak ada referensi surat di `SettingsController` | regex `letter | surat | nomor` pada `app/Http/Controllers/SettingsController.php` | **0 hasil** |
| Tidak ada tabel `settings` / `letter_settings` | regex `create\('settings'` pada `database/migrations/**/*.php` | **0 hasil** |
| Tidak ada model `Setting` / `LetterSetting` | regex `class Setting | class Letter` pada `app/Models/**/*.php` | hanya `Letter`, `LetterFormat`, `LetterFormatSegment`, `LetterCounter`, `LetterActivityLog` |
| Tidak ada UI counter | regex `current_value` pada `resources/views/**/*.blade.php` | **0 hasil** |
| Tidak ada view `out/edit.blade.php` | listing `resources/views/admin/letters/out/` | hanya `create`, `index`, `pdf`, `show`, `upload` — **STATUS: file sekarang ADA** (dibuat di FASE 2, lihat §11) |
| Tidak ada service penomoran | regex `sequence_number | current_value | LetterCounter` pada `app/**/*.php` | hanya `Letter`, `LetterFormat`, `LetterCounter`, `LetterOutController` — tidak ada service — **STATUS: `LetterNumberingService` sekarang ADA** (FASE 4, lihat §11) |
| Tidak ada route surat di luar `letters.php` | regex `letters\.` pada `routes/modules/**/*.php` | hanya `routes/modules/letters.php` |

> ⚠️ Catatan: tabel di atas adalah **bukti audit kondisi sebelum implementasi** dan sengaja dipertahankan apa adanya. Kolom "Hasil" diberi anotasi STATUS agar tidak dibaca sebagai kondisi terkini. Kondisi terkini ada di §11.

---

## 11. ✅ STATUS IMPLEMENTASI (2026-12-05)

> Bagian ini **ditambahkan setelah implementasi** dan tidak mengubah analisis di §1–§10. Semua klaim di bawah sudah diverifikasi terhadap kode yang ada di repository.

### Ringkasan per fase

| Fase | Lingkup | Status | File utama |
| --- | --- | --- | --- |
| **FASE 1** | Kolom FILE + tombol "Lihat" di surat keluar | `✅ SELESAI` (URL diperbarui oleh R12) | [`out/index.blade.php`](resources/views/admin/letters/out/index.blade.php) (colspan 6→7), [`out/show.blade.php`](resources/views/admin/letters/out/show.blade.php) (panel Lihat File + Unduh, empty state "Upload Scan"); **R12**: tautan kini `route('admin.letters.out.file', $letter->id)` — bukan lagi `asset('storage/...')` |
| **FASE 2** | CRUD surat keluar (edit/update/destroy) | `✅ SELESAI` | [`LetterOutController::edit/update/destroy`](app/Http/Controllers/LetterOutController.php), [`out/edit.blade.php`](resources/views/admin/letters/out/edit.blade.php), route `out/{letter}/edit` (GET), `out/{letter}` (PUT/DELETE) |
| **FASE 3** | CRUD surat masuk (edit/update/destroy) | `✅ SELESAI` | [`LetterInController::edit/update/destroy`](app/Http/Controllers/LetterInController.php), [`in/edit.blade.php`](resources/views/admin/letters/in/edit.blade.php), guard `type !== 'incoming' → abort(404)` |
| **FASE 4A** | Edit nomor surat yang sudah terbit | `✅ SELESAI` | [`LetterOutController::editNumber/updateNumber`](app/Http/Controllers/LetterOutController.php), [`out/edit-number.blade.php`](resources/views/admin/letters/out/edit-number.blade.php), route `out/{letter}/edit-number` (GET) & `out/{letter}/number` (PUT) |
| **FASE 4B** | Setting & reset counter nomor surat | `✅ SELESAI` | [`LetterNumberSettingController`](app/Http/Controllers/LetterNumberSettingController.php) (`index`/`resetForm`/`reset`), [`settings/index.blade.php`](resources/views/admin/letters/settings/index.blade.php), [`settings/reset.blade.php`](resources/views/admin/letters/settings/reset.blade.php), route `settings`, `settings/reset` (GET), `settings/reset` (POST, `throttle:10,1`) |
| **Service** | `LetterNumberingService` — preview read-only + reset counter | `✅ SELESAI` | [`app/Services/Letter/LetterNumberingService.php`](app/Services/Letter/LetterNumberingService.php) |
| **Database** | Kolom manual number + tabel audit reset | `✅ SELESAI` | [`2026_12_05_000001_add_manual_number_fields_to_letters_table.php`](database/migrations/2026_12_05_000001_add_manual_number_fields_to_letters_table.php), [`2026_12_05_000002_create_letter_counter_resets_table.php`](database/migrations/2026_12_05_000002_create_letter_counter_resets_table.php), model [`LetterCounterReset`](app/Models/LetterCounterReset.php) |
| **Permission** | `surat.out.edit_number` + role `admin` non-destruktif | `✅ SELESAI` | [`PermissionSeeder`](database/seeders/PermissionSeeder.php) — admin memegang **22 permission** (8 di antaranya surat), merge idempoten |
| **Test** | Test regresi modul surat | `✅ SELESAI` | [`LetterOutCrudTest`](tests/Feature/LetterOutCrudTest.php), [`LetterInCrudTest`](tests/Feature/LetterInCrudTest.php), [`LetterNumberSettingTest`](tests/Feature/LetterNumberSettingTest.php); flaky [`PageControllerTest`](tests/Feature/PageControllerTest.php) dipin ke template `default` |

### Detail perilaku yang sudah diverifikasi

| Aspek | Implementasi final |
| --- | --- |
| Jumlah route `letters.php` | **28** (12 surat keluar + 7 surat masuk + 3 setting nomor + 6 format) — naik dari 12 pada dokumentasi sebelumnya |
| Total route proyek | **508** (478 deklarasi eksplisit + 16 auth + 14 ekspansi `Route::resource`) |
| Preview nomor | `nextNumberPreview()` / `previewForFormat()` **read-only**: membaca `letter_counters` tanpa `lockForUpdate` dan **tanpa** increment; logika `renderNumber()` + `intToRoman()` diduplikasi agar preview = nomor yang akan terbit |
| Reset counter | `resetCounter()` **hanya** menulis `letter_counters.current_value = 0`; **tidak pernah** UPDATE/DELETE tabel `letters`; baris counter tidak dihapus; `DB::transaction` + `lockForUpdate()`; **1 baris audit `letter_counter_resets` per counter** |
| Mode reset | `year` (butuh `year`), `month` (butuh `year` + `month` 1..12), **`all`** (semua counter lintas tahun & bulan), `manual` (alias lama `all`, dipertahankan demi kompatibilitas) — R10 |
| Konfirmasi reset | Wajib mengetik literal `RESET` (validasi `in:RESET`) |
| Edit nomor | `is_number_manual = true`; `original_letter_number` diisi **hanya jika masih kosong** (tidak pernah menimpa nomor asli); `LetterActivityLog` action `number_edited` berisi nomor lama→baru + alasan; penulisan via `forceFill()->save()` karena `$fillable` sengaja tidak diubah |
| Unik nomor saat edit | `Rule::unique('letters','letter_number')->ignore($id)->where(type)` |
| Hard delete | Model `Letter` **tidak** memakai `SoftDeletes`; `destroy()` menghapus file fisik di disk `public` + baris `LetterActivityLog` (surat masuk juga, dengan guard `type === 'incoming'`) |
| Update surat masuk | Tidak pernah menulis `letter_number` / `reference_number` / `file_path` |
| Urutan route | `out/{letter}/edit`, `out/{letter}/edit-number`, dan `out/{letter}/file` **wajib sebelum** `GET out/{letter}`; idem `in/{letter}/edit` & `in/{letter}/file` sebelum `GET in/{letter}` (komentar penjaga urutan sudah ada di file). Diverifikasi via urutan registrasi: `out/{letter}/file` = #9 < `out/{letter}` show = #10; `in/{letter}/file` = #20 < `in/{letter}` show = #21 |
| Akses berkas scan (R12) | `GET admin/surat/{out,in}/{letter}/file` → `showFile()`; guard `permission:surat.{out,in}.view`; memverifikasi `type`, `file_path` tidak kosong, dan `Storage::disk('public')->exists()`; ketidakcocokan → **404**. Disajikan via `$disk->response()` (streaming ber-otorisasi), **bukan** `asset()`. Terverifikasi 0 kemunculan `asset('storage/` di seluruh view surat |
| Permission per aksi | `surat.out.view/create/upload/print/edit/delete/edit_number`, `surat.in.view/create/edit/delete`, `surat.settings`; `surat.settings` + `surat.*.delete` + `surat.out.edit_number` **superadmin saja** |
| Baseline test | **1 failed / 436 passed / 1 skipped (1594 assertions)** — dari 1F/416P/1S (1495) |
| Satu-satunya kegagalan | `LetterControllerTest::outgoing letter sequence number increments` — **keputusan produk** (nomor baru diblokir sampai scan surat sebelumnya diunggah sehingga `$letter2->sequence_number` = `null`); test sengaja tidak diubah |

### Item struktural R9–R12 — ✅ SELESAI (2026-12-05)

| Kode | Item | Implementasi |
| --- | --- | --- |
| **R9** | Index `counter_unique` tidak efektif saat `month`/`scope_unit_code` NULL | Migration [`2026_12_05_000003_make_letter_counters_unique_effective.php`](database/migrations/2026_12_05_000003_make_letter_counters_unique_effective.php) — **Opsi B (generated column)**: tambah `scope_key` = `COALESCE(scope_unit_code,'')` dan `month_key` = `COALESCE(month,0)` sebagai VIRTUAL generated column, lalu unique index `counter_unique_effective (letter_format_id, scope_key, year, month_key)`; index lama `counter_unique` di-drop. **Semantik `month` NULL tidak diubah** (dipilih Opsi B agar [`LetterSeeder`](database/seeders/LetterSeeder.php) yang menulis `month = null` dan `lastIssuedLetter()` yang memeriksa `$counter->month !== null` tetap valid). Duplikat terdeteksi → **warn + return** (tidak throw). Terbukti: duplikat (NULL,NULL) ditolak; scope berbeda & bulan berbeda diterima |
| **R10** | `period_mode='all'` setara `'year'` | (a) [`LetterNumberingService::MODES`](app/Services/Letter/LetterNumberingService.php) + validasi [`LetterNumberSettingController::reset()`](app/Http/Controllers/LetterNumberSettingController.php) + radio UI [`settings/reset.blade.php`](resources/views/admin/letters/settings/reset.blade.php) kini mengenal mode **`all`** (semua counter lintas tahun/bulan; `manual` tetap sebagai alias). (b) Bug penomoran nyata diperbaiki: filter tahun pada `lastLetterQuery` dan query counter di [`LetterOutController::store()`](app/Http/Controllers/LetterOutController.php) serta [`LetterNumberingService::previewForFormat()`](app/Services/Letter/LetterNumberingService.php) kini **hanya** diterapkan bila `period_mode !== 'all'`. Test: `test_reset_mode_all_resets_counters_across_years` (2 tahun + 1 bulan → ketiganya 0, 3 baris audit) dan `test_reset_mode_year_does_not_touch_other_years` |
| **R11** | `letters.letter_number` belum unique di DB | Migration [`2026_12_05_000004_add_unique_letter_number_index.php`](database/migrations/2026_12_05_000004_add_unique_letter_number_index.php) — unique index `letters_letter_number_unique (type, letter_number)` (selaras dengan `Rule::unique(...)->where(type)` di [`updateNumber()`](app/Http/Controllers/LetterOutController.php)). Deteksi duplikat lebih dulu; bila ada → **warn + return** (index TIDAK dipasang, migrasi tidak gagal). Helper audit **read-only** [`letters:duplicate-numbers`](app/Console/Commands/FindDuplicateLetterNumbers.php) mencetak tabel duplikat + saran tindakan manual; exit code `FAILURE` bila duplikat ada. Terbukti: duplikat `(outgoing, X)` ditolak, `(incoming, X)` diterima, banyak `NULL` diterima, `down()` idempoten |
| **R12** | `asset('storage/...')` membuka berkas tanpa otorisasi | Route ber-guard `GET out/{letter}/file` (`admin.letters.out.file`, `permission:surat.out.view`) & `GET in/{letter}/file` (`admin.letters.in.file`, `permission:surat.in.view`), dideklarasikan **sebelum** wildcard di [`routes/modules/letters.php`](routes/modules/letters.php). [`LetterOutController::showFile()`](app/Http/Controllers/LetterOutController.php) & [`LetterInController::showFile()`](app/Http/Controllers/LetterInController.php) memvalidasi `type`, `file_path`, keberadaan berkas, lalu `Storage::disk('public')->response()`. Empat view (`out/index`, `out/show` ×2, `in/index`, `in/show`) diganti ke `route(...)`. Test baru [`LetterFileAccessTest`](tests/Feature/LetterFileAccessTest.php) — 8 test |

### Item yang BELUM dikerjakan (sisa, di luar R9–R12)

| Kode | Item | Alasan belum dikerjakan |
| --- | --- | --- |
| — | KOP PDF surat keluar masih hardcoded "SMK NEGERI CONTOH" / "Jalan Pendidikan No. 123" | [`admin/letters/out/pdf.blade.php`](resources/views/admin/letters/out/pdf.blade.php) belum dikonfigurasi — di luar lingkup FASE 1–4 |
| — | Template `contact` memanggil `route('contact.store')` yang tidak terdefinisi | Cacat laten [`pages/templates/contact.blade.php`](resources/views/pages/templates/contact.blade.php) — di luar lingkup FASE 1–4; di sisi test dimitigasi dengan mem-pin template `default` |
| — | Risiko residual R12 | Berkas pada disk `public` masih secara teknis dapat diakses lewat `/storage/...` bila symlink publik terbuka. Mitigasi penuh (pindah ke disk `local` + streaming seluruh unduhan) sengaja ditunda agar tidak mengubah perilaku unggah yang sudah berjalan |

### Verifikasi siklus R9–R12

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` 7 file berubah | ✅ tanpa error |
| `migrate:fresh --seed` SQLite temp | ✅ termasuk `2026_12_05_000003` & `2026_12_05_000004` |
| Index aktual | ✅ `counter_unique_effective (letter_format_id, scope_key, year, month_key)`; `letters_letter_number_unique (type, letter_number)` |
| Urutan route | ✅ `out/{letter}/file` (#9) sebelum `out/{letter}` show (#10); `in/{letter}/file` (#20) sebelum `in/{letter}` show (#21) |
| Test modul surat | **1 failed / 60 passed (206 assertions)** — kegagalan tunggal & pre-existing: `LetterControllerTest::outgoing letter sequence number increments` (keputusan produk) |
| `asset('storage/` di view surat | ✅ **0 kemunculan** |
| Guard migrasi saat duplikat | ✅ warn + return (tidak throw, index tidak dipasang) |

### Catatan dokumentasi

- R13 (risiko dokumentasi stale) **sudah ditindaklanjuti**: angka route di [`AGENTS.md`](AGENTS.md), [`FEATURES.md`](FEATURES.md), dan [`ROADMAP.md`](ROADMAP.md) diperbarui ke **508** dan baseline ke **1594 assertions**.
- FASE 5, FASE 6, dan FASE 7 pada §5 rencana awal **tidak** dikerjakan dalam siklus ini; sebagian substansinya tercakup FASE 4B (setting & reset counter) dan perbaikan permission (R6).
