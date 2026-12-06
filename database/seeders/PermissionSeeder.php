<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Deklarasi permission inti (OTORITATIF) untuk PermissionSeeder.
     *
     * Dipisah ke method statis agar bisa dipakai ulang oleh command audit
     * `permissions:prune-orphans` TANPA menduplikasi daftar nama secara manual
     * (rawan drift). Seeder sendiri memakai method ini sehingga perilakunya
     * identik dengan sebelumnya.
     *
     * @return array<int, array<string, string>>
     */
    public static function permissionDefinitions(): array
    {
        return [
            // Dashboard permissions
            [
                'name' => 'dashboard.view',
                'display_name' => 'Dashboard - Lihat Data',
                'description' => 'Permission untuk melihat dashboard utama',
                'module' => 'dashboard',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'dashboard.manage',
                'display_name' => 'Dashboard - Kelola Penuh',
                'description' => 'Permission untuk mengelola dashboard sepenuhnya',
                'module' => 'dashboard',
                'action' => 'manage',
                'guard_name' => 'web'
            ],

            // User Management permissions
            [
                'name' => 'users.view',
                'display_name' => 'User Management - Lihat Data',
                'description' => 'Permission untuk melihat data user',
                'module' => 'users',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'users.create',
                'display_name' => 'User Management - Tambah Data',
                'description' => 'Permission untuk menambah user baru',
                'module' => 'users',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'users.edit',
                'display_name' => 'User Management - Edit Data',
                'description' => 'Permission untuk mengedit data user',
                'module' => 'users',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'users.delete',
                'display_name' => 'User Management - Hapus Data',
                'description' => 'Permission untuk menghapus user',
                'module' => 'users',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'users.export',
                'display_name' => 'User Management - Export Data',
                'description' => 'Permission untuk export data user',
                'module' => 'users',
                'action' => 'export',
                'guard_name' => 'web'
            ],
            [
                'name' => 'users.import',
                'display_name' => 'User Management - Import Data',
                'description' => 'Permission untuk import data user',
                'module' => 'users',
                'action' => 'import',
                'guard_name' => 'web'
            ],

            // Guru Management permissions
            [
                'name' => 'guru.view',
                'display_name' => 'Guru Management - Lihat Data',
                'description' => 'Permission untuk melihat data guru',
                'module' => 'guru',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'guru.create',
                'display_name' => 'Guru Management - Tambah Data',
                'description' => 'Permission untuk menambah data guru',
                'module' => 'guru',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'guru.edit',
                'display_name' => 'Guru Management - Edit Data',
                'description' => 'Permission untuk mengedit data guru',
                'module' => 'guru',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'guru.delete',
                'display_name' => 'Guru Management - Hapus Data',
                'description' => 'Permission untuk menghapus data guru',
                'module' => 'guru',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'guru.export',
                'display_name' => 'Guru Management - Export Data',
                'description' => 'Permission untuk export data guru',
                'module' => 'guru',
                'action' => 'export',
                'guard_name' => 'web'
            ],
            [
                'name' => 'guru.import',
                'display_name' => 'Guru Management - Import Data',
                'description' => 'Permission untuk import data guru',
                'module' => 'guru',
                'action' => 'import',
                'guard_name' => 'web'
            ],

            // Siswa Management permissions
            [
                'name' => 'siswa.view',
                'display_name' => 'Siswa Management - Lihat Data',
                'description' => 'Permission untuk melihat data siswa',
                'module' => 'siswa',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'siswa.create',
                'display_name' => 'Siswa Management - Tambah Data',
                'description' => 'Permission untuk menambah data siswa',
                'module' => 'siswa',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'siswa.edit',
                'display_name' => 'Siswa Management - Edit Data',
                'description' => 'Permission untuk mengedit data siswa',
                'module' => 'siswa',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'siswa.delete',
                'display_name' => 'Siswa Management - Hapus Data',
                'description' => 'Permission untuk menghapus data siswa',
                'module' => 'siswa',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'siswa.export',
                'display_name' => 'Siswa Management - Export Data',
                'description' => 'Permission untuk export data siswa',
                'module' => 'siswa',
                'action' => 'export',
                'guard_name' => 'web'
            ],
            [
                'name' => 'siswa.import',
                'display_name' => 'Siswa Management - Import Data',
                'description' => 'Permission untuk import data siswa',
                'module' => 'siswa',
                'action' => 'import',
                'guard_name' => 'web'
            ],

            // OSIS System permissions
            [
                'name' => 'osis.view',
                'display_name' => 'OSIS System - Lihat Data',
                'description' => 'Permission untuk melihat sistem OSIS',
                'module' => 'osis',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'osis.create',
                'display_name' => 'OSIS System - Tambah Data',
                'description' => 'Permission untuk menambah data OSIS',
                'module' => 'osis',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'osis.edit',
                'display_name' => 'OSIS System - Edit Data',
                'description' => 'Permission untuk mengedit data OSIS',
                'module' => 'osis',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'osis.delete',
                'display_name' => 'OSIS System - Hapus Data',
                'description' => 'Permission untuk menghapus data OSIS',
                'module' => 'osis',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'osis.manage',
                'display_name' => 'OSIS System - Kelola Penuh',
                'description' => 'Permission untuk mengelola sistem OSIS sepenuhnya',
                'module' => 'osis',
                'action' => 'manage',
                'guard_name' => 'web'
            ],

            // Sarpras Management permissions
            [
                'name' => 'sarpras.view',
                'display_name' => 'Sarpras Management - Lihat Data',
                'description' => 'Permission untuk melihat data sarpras',
                'module' => 'sarpras',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'sarpras.create',
                'display_name' => 'Sarpras Management - Tambah Data',
                'description' => 'Permission untuk menambah data sarpras',
                'module' => 'sarpras',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'sarpras.edit',
                'display_name' => 'Sarpras Management - Edit Data',
                'description' => 'Permission untuk mengedit data sarpras',
                'module' => 'sarpras',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'sarpras.delete',
                'display_name' => 'Sarpras Management - Hapus Data',
                'description' => 'Permission untuk menghapus data sarpras',
                'module' => 'sarpras',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'sarpras.export',
                'display_name' => 'Sarpras Management - Export Data',
                'description' => 'Permission untuk export data sarpras',
                'module' => 'sarpras',
                'action' => 'export',
                'guard_name' => 'web'
            ],
            [
                'name' => 'sarpras.import',
                'display_name' => 'Sarpras Management - Import Data',
                'description' => 'Permission untuk import data sarpras',
                'module' => 'sarpras',
                'action' => 'import',
                'guard_name' => 'web'
            ],

            // Kelulusan (E-Lulus) permissions
            [
                'name' => 'kelulusan.view',
                'display_name' => 'Kelulusan - Lihat Data',
                'description' => 'Permission untuk melihat data kelulusan',
                'module' => 'kelulusan',
                'action' => 'view',
                'guard_name' => 'web'
            ],

            // Testimonials permissions
            [
                'name' => 'testimonials.view',
                'display_name' => 'Testimonials - Lihat Data',
                'description' => 'Permission untuk melihat testimonials',
                'module' => 'testimonials',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'testimonials.create',
                'display_name' => 'Testimonials - Tambah Data',
                'description' => 'Permission untuk menambah testimonial',
                'module' => 'testimonials',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'testimonials.edit',
                'display_name' => 'Testimonials - Edit Data',
                'description' => 'Permission untuk mengedit testimonial',
                'module' => 'testimonials',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'testimonials.delete',
                'display_name' => 'Testimonials - Hapus Data',
                'description' => 'Permission untuk menghapus testimonial',
                'module' => 'testimonials',
                'action' => 'delete',
                'guard_name' => 'web'
            ],

            // Testimonial Links permissions
            [
                'name' => 'testimonial-links.view',
                'display_name' => 'Testimonial Links - Lihat Data',
                'description' => 'Permission untuk melihat testimonial links',
                'module' => 'testimonial-links',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'testimonial-links.create',
                'display_name' => 'Testimonial Links - Buat Link',
                'description' => 'Permission untuk membuat testimonial link',
                'module' => 'testimonial-links',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'testimonial-links.edit',
                'display_name' => 'Testimonial Links - Edit Link',
                'description' => 'Permission untuk mengedit testimonial link',
                'module' => 'testimonial-links',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'testimonial-links.delete',
                'display_name' => 'Testimonial Links - Hapus Link',
                'description' => 'Permission untuk menghapus testimonial link',
                'module' => 'testimonial-links',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'kelulusan.create',
                'display_name' => 'Kelulusan - Tambah Data',
                'description' => 'Permission untuk menambah data kelulusan',
                'module' => 'kelulusan',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'kelulusan.edit',
                'display_name' => 'Kelulusan - Edit Data',
                'description' => 'Permission untuk mengedit data kelulusan',
                'module' => 'kelulusan',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'kelulusan.delete',
                'display_name' => 'Kelulusan - Hapus Data',
                'description' => 'Permission untuk menghapus data kelulusan',
                'module' => 'kelulusan',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'kelulusan.export',
                'display_name' => 'Kelulusan - Export Data',
                'description' => 'Permission untuk export data kelulusan',
                'module' => 'kelulusan',
                'action' => 'export',
                'guard_name' => 'web'
            ],
            [
                'name' => 'kelulusan.import',
                'display_name' => 'Kelulusan - Import Data',
                'description' => 'Permission untuk import data kelulusan',
                'module' => 'kelulusan',
                'action' => 'import',
                'guard_name' => 'web'
            ],
            [
                'name' => 'kelulusan.certificate',
                'display_name' => 'Kelulusan - Generate Certificate',
                'description' => 'Permission untuk generate sertifikat kelulusan',
                'module' => 'kelulusan',
                'action' => 'certificate',
                'guard_name' => 'web'
            ],

            // Jadwal Pelajaran Management permissions
            [
                'name' => 'jadwal.view',
                'display_name' => 'Jadwal Pelajaran - Lihat Data',
                'description' => 'Permission untuk melihat jadwal pelajaran',
                'module' => 'jadwal',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'jadwal.create',
                'display_name' => 'Jadwal Pelajaran - Tambah Data',
                'description' => 'Permission untuk menambah jadwal pelajaran',
                'module' => 'jadwal',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'jadwal.edit',
                'display_name' => 'Jadwal Pelajaran - Edit Data',
                'description' => 'Permission untuk mengedit jadwal pelajaran',
                'module' => 'jadwal',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'jadwal.delete',
                'display_name' => 'Jadwal Pelajaran - Hapus Data',
                'description' => 'Permission untuk menghapus jadwal pelajaran',
                'module' => 'jadwal',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'jadwal.export',
                'display_name' => 'Jadwal Pelajaran - Export Data',
                'description' => 'Permission untuk export jadwal pelajaran',
                'module' => 'jadwal',
                'action' => 'export',
                'guard_name' => 'web'
            ],
            [
                'name' => 'jadwal.import',
                'display_name' => 'Jadwal Pelajaran - Import Data',
                'description' => 'Permission untuk import jadwal pelajaran',
                'module' => 'jadwal',
                'action' => 'import',
                'guard_name' => 'web'
            ],

            // Page Management permissions
            [
                'name' => 'pages.view',
                'display_name' => 'Page Management - Lihat Data',
                'description' => 'Permission untuk melihat halaman',
                'module' => 'pages',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'pages.create',
                'display_name' => 'Page Management - Tambah Data',
                'description' => 'Permission untuk membuat halaman baru',
                'module' => 'pages',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'pages.edit',
                'display_name' => 'Page Management - Edit Data',
                'description' => 'Permission untuk mengedit halaman',
                'module' => 'pages',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'pages.delete',
                'display_name' => 'Page Management - Hapus Data',
                'description' => 'Permission untuk menghapus halaman',
                'module' => 'pages',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'pages.publish',
                'display_name' => 'Page Management - Publish',
                'description' => 'Permission untuk publish halaman',
                'module' => 'pages',
                'action' => 'publish',
                'guard_name' => 'web'
            ],
            [
                'name' => 'pages.unpublish',
                'display_name' => 'Page Management - Unpublish',
                'description' => 'Permission untuk unpublish halaman',
                'module' => 'pages',
                'action' => 'unpublish',
                'guard_name' => 'web'
            ],

            // Instagram Integration permissions
            [
                'name' => 'instagram.view',
                'display_name' => 'Instagram Integration - Lihat Data',
                'description' => 'Permission untuk melihat integrasi Instagram',
                'module' => 'instagram',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'instagram.manage',
                'display_name' => 'Instagram Integration - Kelola Penuh',
                'description' => 'Permission untuk mengelola integrasi Instagram',
                'module' => 'instagram',
                'action' => 'manage',
                'guard_name' => 'web'
            ],

            // Settings permissions
            [
                'name' => 'settings.view',
                'display_name' => 'Settings - Lihat Data',
                'description' => 'Permission untuk melihat pengaturan',
                'module' => 'settings',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'settings.manage',
                'display_name' => 'Settings - Kelola Penuh',
                'description' => 'Permission untuk mengelola pengaturan sistem',
                'module' => 'settings',
                'action' => 'manage',
                'guard_name' => 'web'
            ],

            // Permission Management permissions
            [
                'name' => 'permissions.view',
                'display_name' => 'Permission Management - Lihat Data',
                'description' => 'Permission untuk melihat data permission',
                'module' => 'permissions',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'permissions.create',
                'display_name' => 'Permission Management - Tambah Data',
                'description' => 'Permission untuk membuat permission baru',
                'module' => 'permissions',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'permissions.edit',
                'display_name' => 'Permission Management - Edit Data',
                'description' => 'Permission untuk mengedit permission',
                'module' => 'permissions',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'permissions.delete',
                'display_name' => 'Permission Management - Hapus Data',
                'description' => 'Permission untuk menghapus permission',
                'module' => 'permissions',
                'action' => 'delete',
                'guard_name' => 'web'
            ],

            // Role Management permissions
            [
                'name' => 'roles.view',
                'display_name' => 'Role Management - Lihat Data',
                'description' => 'Permission untuk melihat data role',
                'module' => 'roles',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'roles.create',
                'display_name' => 'Role Management - Tambah Data',
                'description' => 'Permission untuk membuat role baru',
                'module' => 'roles',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'roles.edit',
                'display_name' => 'Role Management - Edit Data',
                'description' => 'Permission untuk mengedit role',
                'module' => 'roles',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'roles.delete',
                'display_name' => 'Role Management - Hapus Data',
                'description' => 'Permission untuk menghapus role',
                'module' => 'roles',
                'action' => 'delete',
                'guard_name' => 'web'
            ],

            // System permissions
            [
                'name' => 'system.analytics',
                'display_name' => 'System - Analytics',
                'description' => 'Permission untuk melihat analytics sistem',
                'module' => 'system',
                'action' => 'analytics',
                'guard_name' => 'web'
            ],
            [
                'name' => 'system.health',
                'display_name' => 'System - Health Monitor',
                'description' => 'Permission untuk melihat health monitor sistem',
                'module' => 'system',
                'action' => 'health',
                'guard_name' => 'web'
            ],
            [
                'name' => 'system.notifications',
                'display_name' => 'System - Notifications',
                'description' => 'Permission untuk mengelola notifikasi sistem',
                'module' => 'system',
                'action' => 'notifications',
                'guard_name' => 'web'
            ],

            // Sarpras Barcode permissions
            [
                'name' => 'sarpras.barcode',
                'display_name' => 'Sarpras - Barcode Management',
                'description' => 'Permission untuk mengelola barcode sarpras',
                'module' => 'sarpras',
                'action' => 'barcode',
                'guard_name' => 'web'
            ],
            [
                'name' => 'sarpras.maintenance',
                'display_name' => 'Sarpras - Maintenance',
                'description' => 'Permission untuk mengelola maintenance sarpras',
                'module' => 'sarpras',
                'action' => 'maintenance',
                'guard_name' => 'web'
            ],

            // OSIS Voting permissions
            [
                'name' => 'osis.vote',
                'display_name' => 'OSIS - Voting',
                'description' => 'Permission untuk voting OSIS',
                'module' => 'osis',
                'action' => 'vote',
                'guard_name' => 'web'
            ],
            [
                'name' => 'osis.results',
                'display_name' => 'OSIS - View Results',
                'description' => 'Permission untuk melihat hasil voting OSIS',
                'module' => 'osis',
                'action' => 'results',
                'guard_name' => 'web'
            ],

            // Profile permissions
            [
                'name' => 'profile.view',
                'display_name' => 'Profile - Lihat Data',
                'description' => 'Permission untuk melihat profil sendiri',
                'module' => 'profile',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'profile.edit',
                'display_name' => 'Profile - Edit Data',
                'description' => 'Permission untuk mengedit profil sendiri',
                'module' => 'profile',
                'action' => 'edit',
                'guard_name' => 'web'
            ],

            [
                'name' => 'attendance.view',
                'display_name' => 'Absensi - Lihat Data',
                'description' => 'Permission untuk melihat data absensi',
                'module' => 'attendance',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.sync',
                'display_name' => 'Absensi - Sinkronisasi',
                'description' => 'Permission untuk sinkronisasi data absensi dari perangkat',
                'module' => 'attendance',
                'action' => 'sync',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.devices.view',
                'display_name' => 'Absensi - Lihat Perangkat',
                'description' => 'Permission untuk melihat daftar perangkat absensi',
                'module' => 'attendance',
                'action' => 'devices.view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.devices.create',
                'display_name' => 'Absensi - Tambah Perangkat',
                'description' => 'Permission untuk menambah perangkat absensi',
                'module' => 'attendance',
                'action' => 'devices.create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.devices.edit',
                'display_name' => 'Absensi - Edit Perangkat',
                'description' => 'Permission untuk mengedit perangkat absensi',
                'module' => 'attendance',
                'action' => 'devices.edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.devices.delete',
                'display_name' => 'Absensi - Hapus Perangkat',
                'description' => 'Permission untuk menghapus perangkat absensi',
                'module' => 'attendance',
                'action' => 'devices.delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.mapping.manage',
                'display_name' => 'Absensi - Kelola Mapping PIN',
                'description' => 'Permission untuk mengelola mapping PIN perangkat ke guru/siswa',
                'module' => 'attendance',
                'action' => 'mapping.manage',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.export',
                'display_name' => 'Absensi - Export Data',
                'description' => 'Permission untuk export data absensi',
                'module' => 'attendance',
                'action' => 'export',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.users.manage',
                'display_name' => 'Absensi - Kelola User PIN',
                'description' => 'Mengelola mapping PIN attendance user',
                'module' => 'attendance',
                'action' => 'users.manage',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.excuses.view',
                'display_name' => 'Absensi - Lihat Izin',
                'description' => 'Melihat data izin/sakit/alpha',
                'module' => 'attendance',
                'action' => 'excuses.view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.excuses.create',
                'display_name' => 'Absensi - Buat Izin',
                'description' => 'Membuat/mengedit izin/sakit/alpha',
                'module' => 'attendance',
                'action' => 'excuses.create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.excuses.approve',
                'display_name' => 'Absensi - Approve Izin',
                'description' => 'Menyetujui/menolak izin/sakit/alpha',
                'module' => 'attendance',
                'action' => 'excuses.approve',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.report',
                'display_name' => 'Absensi - Lihat Report',
                'description' => 'Melihat laporan absensi',
                'module' => 'attendance',
                'action' => 'report',
                'guard_name' => 'web'
            ],
            [
                'name' => 'attendance.biometric.manage',
                'display_name' => 'Absensi - Kelola Biometric',
                'description' => 'Mengelola enrollment biometric',
                'module' => 'attendance',
                'action' => 'biometric.manage',
                'guard_name' => 'web'
            ],

            // Surat Management permissions
            [
                'name' => 'surat.view',
                'display_name' => 'Surat - Lihat Data',
                'description' => 'Permission untuk melihat surat',
                'module' => 'surat',
                'action' => 'view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.create',
                'display_name' => 'Surat - Buat Surat',
                'description' => 'Permission untuk membuat surat',
                'module' => 'surat',
                'action' => 'create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.edit',
                'display_name' => 'Surat - Edit Surat',
                'description' => 'Permission untuk mengedit surat',
                'module' => 'surat',
                'action' => 'edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.delete',
                'display_name' => 'Surat - Hapus Surat',
                'description' => 'Permission untuk menghapus surat',
                'module' => 'surat',
                'action' => 'delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.settings',
                'display_name' => 'Surat - Pengaturan',
                'description' => 'Permission untuk mengatur format surat',
                'module' => 'surat',
                'action' => 'settings',
                'guard_name' => 'web'
            ],

            // Surat Masuk specific
            [
                'name' => 'surat.in.view',
                'display_name' => 'Surat Masuk - Lihat Data',
                'description' => 'Permission untuk melihat surat masuk',
                'module' => 'surat',
                'action' => 'in.view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.in.create',
                'display_name' => 'Surat Masuk - Buat Surat',
                'description' => 'Permission untuk membuat surat masuk',
                'module' => 'surat',
                'action' => 'in.create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.in.edit',
                'display_name' => 'Surat Masuk - Edit Surat',
                'description' => 'Permission untuk mengedit surat masuk',
                'module' => 'surat',
                'action' => 'in.edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.in.delete',
                'display_name' => 'Surat Masuk - Hapus Surat',
                'description' => 'Permission untuk menghapus surat masuk',
                'module' => 'surat',
                'action' => 'in.delete',
                'guard_name' => 'web'
            ],

            // Surat Keluar specific
            [
                'name' => 'surat.out.view',
                'display_name' => 'Surat Keluar - Lihat Data',
                'description' => 'Permission untuk melihat surat keluar',
                'module' => 'surat',
                'action' => 'out.view',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.out.create',
                'display_name' => 'Surat Keluar - Buat Surat',
                'description' => 'Permission untuk membuat surat keluar',
                'module' => 'surat',
                'action' => 'out.create',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.out.edit',
                'display_name' => 'Surat Keluar - Edit Surat',
                'description' => 'Permission untuk mengedit surat keluar',
                'module' => 'surat',
                'action' => 'out.edit',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.out.delete',
                'display_name' => 'Surat Keluar - Hapus Surat',
                'description' => 'Permission untuk menghapus surat keluar',
                'module' => 'surat',
                'action' => 'out.delete',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.out.print',
                'display_name' => 'Surat Keluar - Cetak',
                'description' => 'Permission untuk mencetak surat keluar',
                'module' => 'surat',
                'action' => 'out.print',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.out.upload',
                'display_name' => 'Surat Keluar - Upload Scan',
                'description' => 'Permission untuk mengupload scan surat keluar',
                'module' => 'surat',
                'action' => 'out.upload',
                'guard_name' => 'web'
            ],
            [
                'name' => 'surat.out.edit_number',
                'display_name' => 'Surat Keluar - Edit Nomor Surat',
                'description' => 'Permission untuk mengubah nomor surat keluar yang sudah di-generate otomatis',
                'module' => 'surat',
                'action' => 'out.edit_number',
                'guard_name' => 'web'
            ],

            // Events / Kegiatan permissions
            [
                'name' => 'events.view',
                'display_name' => 'Events - Lihat Data',
                'description' => 'Permission untuk melihat daftar kegiatan sekolah',
                'module' => 'events',
                'action' => 'view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'events.create',
                'display_name' => 'Events - Tambah Data',
                'description' => 'Permission untuk menambah kegiatan sekolah baru',
                'module' => 'events',
                'action' => 'create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'events.edit',
                'display_name' => 'Events - Edit Data',
                'description' => 'Permission untuk mengedit data kegiatan sekolah',
                'module' => 'events',
                'action' => 'edit',
                'guard_name' => 'web',
            ],
            [
                'name' => 'events.delete',
                'display_name' => 'Events - Hapus Data',
                'description' => 'Permission untuk menghapus kegiatan sekolah',
                'module' => 'events',
                'action' => 'delete',
                'guard_name' => 'web',
            ],

            // Berita / News permissions
            [
                'name' => 'berita.view',
                'display_name' => 'Berita - Lihat Data',
                'description' => 'Permission untuk melihat daftar berita',
                'module' => 'berita',
                'action' => 'view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'berita.create',
                'display_name' => 'Berita - Tambah Data',
                'description' => 'Permission untuk menambah berita baru',
                'module' => 'berita',
                'action' => 'create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'berita.edit',
                'display_name' => 'Berita - Edit Data',
                'description' => 'Permission untuk mengedit data berita',
                'module' => 'berita',
                'action' => 'edit',
                'guard_name' => 'web',
            ],
            [
                'name' => 'berita.delete',
                'display_name' => 'Berita - Hapus Data',
                'description' => 'Permission untuk menghapus berita',
                'module' => 'berita',
                'action' => 'delete',
                'guard_name' => 'web',
            ],

            // Surat Management - Manage permission (format surat access)
            [
                'name' => 'surat.manage',
                'display_name' => 'Surat - Kelola Format & Pengaturan',
                'description' => 'Permission untuk mengelola format surat dan pengaturan surat',
                'module' => 'surat',
                'action' => 'manage',
                'guard_name' => 'web',
            ],

            // Notification Center permissions
            [
                'name' => 'notification.view',
                'display_name' => 'Notifikasi - Lihat Pusat Notifikasi',
                'description' => 'Permission untuk melihat pusat notifikasi',
                'module' => 'notification',
                'action' => 'view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'notification.manage',
                'display_name' => 'Notifikasi - Kelola Notifikasi',
                'description' => 'Permission untuk mengelola notifikasi sistem',
                'module' => 'notification',
                'action' => 'manage',
                'guard_name' => 'web',
            ],

            // Theme Management permissions (singular form for navigation checks)
            [
                'name' => 'theme.view',
                'display_name' => 'Tema - Lihat Tema',
                'description' => 'Permission untuk melihat tema aktif',
                'module' => 'theme',
                'action' => 'view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'theme.manage',
                'display_name' => 'Tema - Kelola Tema',
                'description' => 'Permission untuk mengelola tema sistem',
                'module' => 'theme',
                'action' => 'manage',
                'guard_name' => 'web',
            ],

            // Settings - Landing Page permission
            [
                'name' => 'settings.landing-page',
                'display_name' => 'Settings - Kelola Landing Page',
                'description' => 'Permission untuk mengelola pengaturan landing page',
                'module' => 'settings',
                'action' => 'landing-page',
                'guard_name' => 'web',
            ],

            // Buku Tamu permissions
            [
                'name' => 'buku-tamu.view',
                'display_name' => 'Buku Tamu - Lihat Data',
                'description' => 'Permission untuk melihat data buku tamu',
                'module' => 'buku-tamu',
                'action' => 'view',
                'guard_name' => 'web',
            ],
            [
                'name' => 'buku-tamu.create',
                'display_name' => 'Buku Tamu - Tambah Data',
                'description' => 'Permission untuk menambah data buku tamu',
                'module' => 'buku-tamu',
                'action' => 'create',
                'guard_name' => 'web',
            ],
            [
                'name' => 'buku-tamu.update',
                'display_name' => 'Buku Tamu - Edit Data',
                'description' => 'Permission untuk mengedit data buku tamu',
                'module' => 'buku-tamu',
                'action' => 'update',
                'guard_name' => 'web',
            ],
            [
                'name' => 'buku-tamu.delete',
                'display_name' => 'Buku Tamu - Hapus Data',
                'description' => 'Permission untuk menghapus data buku tamu',
                'module' => 'buku-tamu',
                'action' => 'delete',
                'guard_name' => 'web',
            ],
            [
                'name' => 'buku-tamu.export',
                'display_name' => 'Buku Tamu - Export Data',
                'description' => 'Permission untuk export data buku tamu',
                'module' => 'buku-tamu',
                'action' => 'export',
                'guard_name' => 'web',
            ],
            [
                'name' => 'buku-tamu.checkout',
                'display_name' => 'Buku Tamu - Checkout Tamu',
                'description' => 'Permission untuk melakukan checkout tamu',
                'module' => 'buku-tamu',
                'action' => 'checkout',
                'guard_name' => 'web',
            ],
        ];
    }

    /**
     * Gabungan nama permission OTORITATIF (satu-satunya sumber kebenaran).
     *
     * Sumber:
     *  - PermissionSeeder::permissionDefinitions() — permission inti (129 nama)
     *  - RoleSeeder::permissionNames()            — permission pembentuk modul
     *    legacy `{module}.{action}` (18 nama)
     *
     * Total pada instalasi bersih = 147. Nama yang TIDAK ada di daftar ini
     * adalah ORPHAN (mis. artefak RolePermissionSeeder @deprecated:
     * `themes.view`, `themes.edit`, `users.read`, `users.update`).
     *
     * @return array<int, string>
     */
    public static function authoritativePermissionNames(): array
    {
        $fromDefinitions = array_map(
            static fn (array $definition): string => $definition['name'],
            static::permissionDefinitions()
        );

        return array_values(array_unique(array_merge(
            $fromDefinitions,
            RoleSeeder::permissionNames()
        )));
    }

    public function run(): void
    {
        $permissions = static::permissionDefinitions();

        foreach ($permissions as $permissionData) {
            Permission::updateOrCreate(
                ['name' => $permissionData['name']],
                $permissionData
            );
        }

        // Create superadmin role if it doesn't exist
        $superadminRole = Role::firstOrCreate(
            ['name' => 'superadmin'],
            ['guard_name' => 'web']
        );

        // Assign permissions to roles (only superadmin gets all permissions)
        if ($superadminRole) {
            // Clear permission cache before assigning
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            // Get all permissions
            $allPermissions = Permission::all();

            // Assign permissions one by one to ensure they're assigned
            foreach ($allPermissions as $permission) {
                $superadminRole->givePermissionTo($permission);
            }

            // Clear cache again after assigning
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            $this->command->info('Assigned ' . $allPermissions->count() . ' permissions to superadmin role');
        } else {
            $this->command->error('Superadmin role not found!');
        }

        // Default permission assignment untuk role admin
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            // PENTING: JANGAN memakai syncPermissions($attendancePermissions) saja — bersifat
            // DESTRUKTIF terhadap permission lain yang mungkin sudah diberikan lewat
            // Role Management (mis. surat.*, settings.*), sehingga setiap `db:seed` menghapus
            // permission tersebut dan role admin mendapat 403 pada modul surat.
            // Pendekatan aman: gabungkan permission yang SUDAH dimiliki admin dengan default
            // attendance + surat yang relevan, lalu sync agar tidak ada duplikat.
            $attendancePermissions = Permission::where('module', 'attendance')->get();

            // Permission surat untuk role admin — hanya yang sudah ada di seeder (tidak membuat
            // permission baru). sengaja TIDAK memberi `surat.settings` (khusus pengelola setting).
            //
            // Keputusan konservatif untuk fase ini:
            //   - `surat.in.edit` DIBERIKAN ke admin (menyunting isi surat masuk bukan operasi
            //     destruktif — nomor surat dari pengirim & file tidak diubah oleh update()).
            //   - `surat.in.delete` TIDAK diberikan ke admin — hanya superadmin (konsisten dengan
            //     keputusan Fase 2 untuk `surat.out.delete`: menghapus surat menghilangkan jejak
            //     aktivitas sehingga butuh otoritas tertinggi).
            //   - `surat.out.edit` DIBERIKAN ke admin (menyunting isi surat bukan operasi destruktif).
            //   - `surat.out.delete` TIDAK diberikan ke admin — hanya superadmin. Menghapus surat
            //     menghilangkan nomor & jejak aktivitas sehingga butuh otoritas tertinggi.
            //   - `surat.out.edit_number` TIDAK diberikan ke admin — mengubah nomor surat yang sudah
            //     terbit berisiko duplikasi penomoran resmi; hanya superadmin.
            $suratPermissionNames = [
                'surat.in.view',
                'surat.in.create',
                'surat.in.edit',
                'surat.out.view',
                'surat.out.create',
                'surat.out.upload',
                'surat.out.print',
                'surat.out.edit',
            ];
            $suratPermissions = Permission::whereIn('name', $suratPermissionNames)->get();

            // ─────────────────────────────────────────────────────────────────────
            // HIMPUNAN PERMISSION ADMIN — EKSPLISIT & DETERMINISTIK
            // ─────────────────────────────────────────────────────────────────────
            // Permission yang WAJIB dimiliki role admin. Daftar ini berasal dari
            // enumerasi berbasis bukti terhadap gate route `role:admin|superadmin`
            // (dan `role:admin|...`) di routes/modules/*.php, ditambah permission
            // operasional modul yang memang harus tersedia bagi admin.
            //
            // Daftar ini bersifat OTORITATIF & DETERMINISTIK: hasil
            // `php artisan migrate:fresh --seed` WAJIB identik dengan kondisi
            // produksi (143 permission), TANPA bergantung pada RolePermissionSeeder
            // yang @deprecated & destruktif.
            //
            // Nama permission TEMA di sini sengaja HANYA bentuk singular
            // (`theme.view` / `theme.manage`) — sesuai deklarasi resmi di atas
            // dan sesuai gate route `admin/settings/themes/*`
            // (routes/modules/admin-core.php). Bentuk PLURAL (`themes.view` /
            // `themes.edit`) sudah DIHAPUS dari himpunan ini karena tidak pernah
            // dideklarasikan dan hanya lahir dari RolePermissionSeeder @deprecated;
            // mempertahankannya membuat seeder selalu mencetak warn NOT FOUND palsu.
            // Bila ada nama "NOT FOUND" saat seeding, itu penanda bug gate nyata.
            $adminModulePermissionNames = [
                // Dashboard
                'dashboard.view', 'dashboard.manage',

                // User (inert bagi admin: route user management dijaga gate role:superadmin)
                'users.view', 'users.create', 'users.edit', 'users.delete',
                'users.export', 'users.import',

                // Profile
                'profile.view', 'profile.edit',

                // Guru
                'guru.view', 'guru.create', 'guru.edit', 'guru.delete',
                'guru.export', 'guru.import', 'guru.read', 'guru.update',

                // Siswa
                'siswa.view', 'siswa.create', 'siswa.edit', 'siswa.delete',
                'siswa.export', 'siswa.import', 'siswa.read', 'siswa.update',

                // Jadwal Pelajaran
                'jadwal.view', 'jadwal.create', 'jadwal.edit', 'jadwal.delete',
                'jadwal.export', 'jadwal.import',

                // Kelulusan / E-Lulus
                'kelulusan.view', 'kelulusan.create', 'kelulusan.edit',
                'kelulusan.delete', 'kelulusan.export', 'kelulusan.import',
                'kelulusan.certificate',

                // Lulus (legacy RoleSeeder, tanpa gate route)
                'lulus.read', 'lulus.create', 'lulus.update', 'lulus.delete',

                // Pages (CMS)
                'pages.view', 'pages.create', 'pages.edit', 'pages.delete',
                'pages.publish', 'pages.unpublish', 'pages.read', 'pages.update',

                // Berita
                'berita.view', 'berita.create', 'berita.edit', 'berita.delete',

                // Events / Kegiatan
                'events.view', 'events.create', 'events.edit', 'events.delete',

                // Buku Tamu (termasuk delete: route grup role:admin|superadmin|satpam|guru
                // + GuestBookController@destroy meminta permission:buku-tamu.delete)
                'buku-tamu.view', 'buku-tamu.create', 'buku-tamu.update',
                'buku-tamu.delete', 'buku-tamu.export', 'buku-tamu.checkout',

                // Testimonials
                'testimonials.view', 'testimonials.create',
                'testimonials.edit', 'testimonials.delete',

                // Testimonial Links
                'testimonial-links.view', 'testimonial-links.create',
                'testimonial-links.edit', 'testimonial-links.delete',

                // Instagram
                'instagram.view', 'instagram.manage', 'instagram.read',
                'instagram.create', 'instagram.update', 'instagram.delete',

                // OSIS
                'osis.view', 'osis.create', 'osis.edit', 'osis.delete',
                'osis.results', 'osis.vote', 'osis.manage', 'osis.read', 'osis.update',

                // Sarpras
                'sarpras.view', 'sarpras.create', 'sarpras.edit', 'sarpras.delete',
                'sarpras.export', 'sarpras.import', 'sarpras.maintenance',
                'sarpras.barcode', 'sarpras.read', 'sarpras.update',

                // Surat — operasional saja (4 permission superadmin-only DITOLAK di bawah)
                'surat.in.view', 'surat.in.create', 'surat.in.edit',
                'surat.out.view', 'surat.out.create', 'surat.out.upload',
                'surat.out.print', 'surat.out.edit',
                // Surat — generic legacy (tanpa gate route, inert)
                'surat.view', 'surat.create', 'surat.edit',
                'surat.delete', 'surat.manage',

                // Settings
                'settings.view', 'settings.manage', 'settings.landing-page',

                // Theme — HANYA singular; gate route `settings/themes/*`
                // dan navigasi sama-sama memakai `theme.view` / `theme.manage`.
                'theme.view', 'theme.manage',

                // Attendance (14 permission, juga di-merge via module=attendance)
                'attendance.view', 'attendance.report', 'attendance.export',
                'attendance.sync', 'attendance.mapping.manage',
                'attendance.users.manage', 'attendance.biometric.manage',
                'attendance.devices.view', 'attendance.devices.create',
                'attendance.devices.edit', 'attendance.devices.delete',
                'attendance.excuses.view', 'attendance.excuses.create',
                'attendance.excuses.approve',

                // Notification Center
                'notification.view', 'notification.manage',

                // Permissions (resource route dijaga role:superadmin|admin)
                'permissions.view', 'permissions.create',
                'permissions.edit', 'permissions.delete',

                // Roles (inert bagi admin: route /admin/roles dijaga role:superadmin)
                'roles.view', 'roles.create', 'roles.edit', 'roles.delete',

                // System (analytics/health/notifications ada di grup role:admin|superadmin)
                'system.health', 'system.analytics', 'system.notifications',
            ];

            $adminModulePermissions = Permission::whereIn('name', $adminModulePermissionNames)->get();

            // Verifikasi daftar terhadap DB. Selisih berarti: typo, permission belum
            // dideklarasikan, atau gate route menunjuk permission yang tidak pernah
            // dibuat (bug gate). WARN keras, TIDAK abort — seeder harus tetap idempoten.
            $missingAdminModulePermissions = collect($adminModulePermissionNames)
                ->diff($adminModulePermissions->pluck('name'))
                ->values();

            if ($missingAdminModulePermissions->isNotEmpty()) {
                $this->command->warn(
                    'Admin module permissions NOT FOUND in DB (typo / belum dideklarasikan / gate menunjuk permission yang tidak pernah dibuat): '
                    . $missingAdminModulePermissions->implode(', ')
                );
            }

            // Permission surat yang HANYA boleh dimiliki superadmin. Daftar ini
            // bersifat OTORITATIF: bila role admin terlanjur memilikinya (mis. karena
            // RolePermissionSeeder yang @deprecated pernah dijalankan di server),
            // seeder ini akan MENCABUTNYA saat syncPermissions() — sehingga matriks
            // permission modul surat pulih hanya dengan menjalankan seeder ini.
            $superadminOnlySuratNames = [
                'surat.settings',
                'surat.out.delete',
                'surat.out.edit_number',
                'surat.in.delete',
            ];
            $revokedSuratPermissions = $adminRole->permissions()
                ->get()
                ->filter(fn ($permission) => in_array($permission->name, $superadminOnlySuratNames, true))
                ->values();

            // Artefak `RolePermissionSeeder` yang @deprecated: permission ini HANYA
            // dibuat oleh seeder destruktif tersebut, TIDAK dideklarasikan sebagai
            // permission resmi di seeder ini, dan TIDAK diminta gate route mana pun.
            // Tanpa pencabutan eksplisit, server yang pernah menjalankan
            // RolePermissionSeeder akan menyimpang dari hasil `migrate:fresh --seed`
            // (inilah penyebab 39 vs 143 yang tidak deterministik).
            $adminLegacyArtifactNames = [
                'users.read',
                'users.update',
            ];

            // Himpunan nama permission OTORITATIF (satu-satunya sumber kebenaran).
            // Dipakai untuk mencabut SEMUA permission non-otoritatif dari role admin,
            // sehingga orphan masa depan (mis. `themes.view` / `themes.edit` yang
            // dihapus dari $adminModulePermissionNames pada commit 3e8607d) otomatis
            // tercabut tanpa perlu menambahkannya ke daftar hardcode.
            $authoritativeNames = static::authoritativePermissionNames();

            // whereIn di atas otomatis melewati permission yang belum ter-seed (tidak error).
            //
            // Komposisi himpunan final role admin (DETERMINISTIK):
            //   (a) permission yang SUDAH dimiliki admin (dipertahankan — non-destruktif,
            //       sehingga penambahan permission manual oleh superadmin tidak hilang),
            //   (b) seluruh permission module=attendance,
            //   (c) 8 permission surat operasional,
            //   (d) $adminModulePermissions (daftar eksplisit hasil enumerasi gate route),
            // lalu unique('id'), cabut permission khusus superadmin, cabut artefak
            // RolePermissionSeeder, dan cabut SEMUA permission non-otoritatif.
            //
            // Invariant hasil: admin = (seluruh permission OTORITATIF di DB) − 4 surat
            // superadmin-only. DB bersih: 147 − 4 = 143. DB tercemar (pernah menjalankan
            // RolePermissionSeeder): orphan seperti `themes.view`/`themes.edit` TIDAK
            // ikut dipertahankan meski barisnya masih ada di tabel `permissions`.
            $adminDesiredPermissions = $adminRole->permissions()
                ->get()
                ->merge($attendancePermissions)
                ->merge($suratPermissions)
                ->merge($adminModulePermissions)
                ->unique('id')
                ->reject(fn ($permission) => in_array($permission->name, $superadminOnlySuratNames, true))
                ->reject(fn ($permission) => in_array($permission->name, $adminLegacyArtifactNames, true))
                ->reject(fn ($permission) => !in_array($permission->name, $authoritativeNames, true))
                ->values();

            // Snapshot permission admin SEBELUM sync — dipakai untuk melaporkan
            // permission non-otoritatif yang benar-benar tercabut.
            $adminPermissionsBeforeSync = $adminRole->permissions()->get();

            $revokedLegacyArtifacts = $adminPermissionsBeforeSync
                ->filter(fn ($permission) => in_array($permission->name, $adminLegacyArtifactNames, true))
                ->values();

            // Permission yang dipegang admin tetapi TIDAK otoritatif (orphan).
            $revokedNonAuthoritative = $adminPermissionsBeforeSync
                ->reject(fn ($permission) => in_array($permission->name, $authoritativeNames, true))
                ->reject(fn ($permission) => in_array($permission->name, $adminLegacyArtifactNames, true))
                ->values();

            $adminRole->syncPermissions($adminDesiredPermissions);

            if ($revokedLegacyArtifacts->isNotEmpty()) {
                $this->command->warn(
                    'Revoked deprecated RolePermissionSeeder artifacts from admin role: '
                    . $revokedLegacyArtifacts->pluck('name')->implode(', ')
                );
            }

            if ($revokedNonAuthoritative->isNotEmpty()) {
                $this->command->warn(
                    'Revoked non-authoritative permissions from admin role: '
                    . $revokedNonAuthoritative->pluck('name')->implode(', ')
                );
            }

            if ($revokedSuratPermissions->isNotEmpty()) {
                $this->command->warn(
                    'Revoked superadmin-only surat permissions from admin role: '
                    . $revokedSuratPermissions->pluck('name')->implode(', ')
                );
            }

            $this->command->info(
                'Assigned ' . $adminDesiredPermissions->count() . ' permissions to admin role'
                . ' (attendance: ' . $attendancePermissions->count()
                . ', surat: ' . $suratPermissions->count()
                . ', module eksplisit: ' . $adminModulePermissions->count() . ')'
            );

            // Assign buku-tamu permissions ke admin (kecuali delete)
            $adminBukuTamuPermissions = Permission::whereIn('name', [
                'buku-tamu.view',
                'buku-tamu.create',
                'buku-tamu.update',
                'buku-tamu.export',
                'buku-tamu.checkout',
            ])->pluck('id');
            $adminRole->givePermissionTo($adminBukuTamuPermissions);
        }

        // Default permission assignment untuk role guru
        $guruRole = Role::where('name', 'guru')->first();
        if ($guruRole) {
            $guruPermissions = Permission::whereIn('name', ['attendance.view'])->pluck('id');
            $guruRole->syncPermissions($guruPermissions);

            // Assign buku-tamu permissions ke guru: view (lihat data) + create (input mandiri)
            // Guru TIDAK boleh punya update/delete (hanya admin/superadmin)
            $guruBukuTamuPermissions = Permission::whereIn('name', [
                'buku-tamu.view',
                'buku-tamu.create',
            ])->get();
            $guruRole->givePermissionTo($guruBukuTamuPermissions);

            $this->command->info('Assigned buku-tamu permissions to guru role');
        }

        // Create satpam role if it doesn't exist (not a core role, created on-demand)
        $satpamRole = Role::firstOrCreate(
            ['name' => 'satpam', 'guard_name' => 'web'],
            ['display_name' => 'Satpam', 'description' => 'Security guard role for guest management']
        );

        // Default permission assignment untuk role satpam
        if ($satpamRole) {
            // Assign buku-tamu permissions ke satpam: view + create (check-in) + checkout
            // Satpam TIDAK boleh punya update/delete (hanya admin/superadmin)
            $satpamBukuTamuPermissions = Permission::whereIn('name', [
                'buku-tamu.view',
                'buku-tamu.create',
                'buku-tamu.checkout',
            ])->get();
            $satpamRole->givePermissionTo($satpamBukuTamuPermissions);

            $this->command->info('Assigned buku-tamu permissions to satpam role');
        }

        // Default permission assignment untuk role siswa (core role).
        // Tanpa ini, menu "OSIS Voting" (visibility: hasRole('siswa') || can('osis.vote'))
        // dan route /admin/osis/voting (role:siswa|guru + rolePermissionMap fallback
        // 'siswa' => ['osis.vote', 'osis.results', ...]) bisa gagal bila permission
        // tidak ter-assign ke role siswa di database production.
        $siswaRole = Role::where('name', 'siswa')->first();
        if ($siswaRole) {
            $siswaOsPermissions = Permission::whereIn('name', [
                'osis.vote',
                'osis.results',
            ])->pluck('id');
            $siswaRole->syncPermissions($siswaOsPermissions);

            $this->command->info('Assigned osis.vote/osis.results to siswa role');
        }

        // Other roles are created dynamically by superadmin
        // No default role assignments - superadmin will create custom roles as needed
    }
}
