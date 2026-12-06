<?php

namespace App\Console\Commands;

use Database\Seeders\PermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bersihkan permission ORPHAN — permission yang barisnya masih ada di tabel
 * `permissions` tetapi namanya TIDAK dideklarasikan oleh seeder yang masih
 * aktif (PermissionSeeder + RoleSeeder).
 *
 * Latar belakang: role `admin` di server yang pernah menjalankan
 * `RolePermissionSeeder` (@deprecated & destruktif) bisa menyimpan permission
 * yatim seperti `themes.view`, `themes.edit`, `users.read`, `users.update`.
 * PermissionSeeder kini mencabut semuanya dari role admin, tetapi baris
 * `permissions` tetap ada sehingga total permission menyimpang dari hasil
 * `migrate:fresh --seed` (151 vs 147). Command ini menutup selisih itu.
 *
 * Perilaku:
 *  - DEFAULT (tanpa --prune): hanya MELAPORKAN orphan + instruksi. READ-ONLY
 *    terhadap seluruh tabel, exit SUCCESS.
 *  - --prune: menampilkan daftar yang AKAN dihapus, minta konfirmasi interaktif
 *    (`yes`), lalu dalam satu DB::transaction melepas dari role/user dan
 *    menghapus baris `permissions`.
 *  - --prune --no-interaction tanpa --force: DITOLAK (fail-closed).
 *  - --prune --force: melewati konfirmasi (untuk CI / deploy terotomasi).
 *
 * Command ini READ-ONLY terhadap tabel selain `permissions`,
 * `role_has_permissions`, dan `model_has_permissions`.
 */
class PruneOrphanPermissions extends Command
{
    protected $signature = 'permissions:prune-orphans
                            {--prune : Benar-benar hapus orphan (default hanya melaporkan)}
                            {--force : Lewati konfirmasi interaktif (wajib pada --no-interaction)}';

    protected $description = 'Laporkan/hapus permission yatim (tidak dideklarasikan seeder aktif) — dry-run default';

    public function handle(): int
    {
        if (!Schema::hasTable('permissions')) {
            $this->error('Tabel `permissions` tidak ditemukan pada koneksi ini.');
            return self::FAILURE;
        }

        $authoritativeNames = PermissionSeeder::authoritativePermissionNames();

        $orphans = DB::table('permissions')
            ->whereNotIn('name', $authoritativeNames)
            ->orderBy('name')
            ->get();

        $this->newLine();
        $this->info('=== AUDIT PERMISSION ORPHAN ===');
        $this->line('Permission otoritatif (deklarasi seeder aktif) : ' . count($authoritativeNames));
        $this->line('Total permission di DB                          : ' . DB::table('permissions')->count());
        $this->line('Permission orphan                               : ' . $orphans->count());

        if ($orphans->isEmpty()) {
            $this->newLine();
            $this->info('Bersih — tidak ada permission yatim. Total permission sesuai deklarasi seeder.');
            $this->newLine();

            return self::SUCCESS;
        }

        $rows = [];

        foreach ($orphans as $orphan) {
            $roleCount = DB::table('role_has_permissions')
                ->where('permission_id', $orphan->id)
                ->count();

            $userCount = DB::table('model_has_permissions')
                ->where('permission_id', $orphan->id)
                ->count();

            $rows[] = [
                $orphan->name,
                $roleCount,
                $userCount,
            ];
        }

        $this->newLine();
        $this->table(
            ['Nama Permission (orphan)', 'Role', 'User (direct)'],
            $rows
        );

        if (!$this->option('prune')) {
            $this->newLine();
            $this->warn('DRY-RUN: tidak ada yang diubah.');
            $this->line('Untuk benar-benar menghapus, jalankan:');
            $this->line('  php artisan permissions:prune-orphans --prune');
            $this->line('  php artisan permissions:prune-orphans --prune --force   # non-interaktif');
            $this->newLine();

            return self::SUCCESS;
        }

        // ── Mode --prune ────────────────────────────────────────────────────
        $nonInteractive = !$this->input->isInteractive();

        if ($nonInteractive && !$this->option('force')) {
            $this->newLine();
            $this->error('DITOLAK: mode --no-interaction tanpa --force (fail-closed).');
            $this->line('Tambahkan --force untuk menghapus tanpa konfirmasi.');
            $this->newLine();

            return self::FAILURE;
        }

        if (!$this->option('force')) {
            $this->newLine();
            $this->warn('Perintah ini akan MENGHAPUS ' . $orphans->count() . ' baris permission di atas');
            $this->warn('beserta keterkaitannya di role_has_permissions & model_has_permissions.');

            if (!$this->confirm('Lanjutkan menghapus permission orphan?', false)) {
                $this->newLine();
                $this->info('Dibatalkan — tidak ada yang diubah.');

                return self::SUCCESS;
            }
        }

        $orphanIds = $orphans->pluck('id')->all();
        $orphanNames = $orphans->pluck('name')->all();

        $detachedRoles = 0;
        $detachedUsers = 0;
        $deleted = 0;

        DB::transaction(function () use ($orphanIds, &$detachedRoles, &$detachedUsers, &$deleted): void {
            $detachedRoles = DB::table('role_has_permissions')
                ->whereIn('permission_id', $orphanIds)
                ->delete();

            $detachedUsers = DB::table('model_has_permissions')
                ->whereIn('permission_id', $orphanIds)
                ->delete();

            $deleted = DB::table('permissions')
                ->whereIn('id', $orphanIds)
                ->delete();
        });

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->newLine();
        $this->info('Penghapusan selesai.');
        $this->line('Permission dihapus          : ' . $deleted);
        $this->line('Relasi role dilepas         : ' . $detachedRoles);
        $this->line('Relasi user langsung dilepas: ' . $detachedUsers);
        $this->line('Total permission di DB kini  : ' . DB::table('permissions')->count());
        $this->line('Nama dihapus                : ' . implode(', ', $orphanNames));
        $this->newLine();

        return self::SUCCESS;
    }
}
