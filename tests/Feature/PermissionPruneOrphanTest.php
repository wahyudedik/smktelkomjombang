<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regresi untuk temuan deploy produksi (2026-12-06):
 * DB yang pernah menjalankan RolePermissionSeeder (@deprecated) menyimpan
 * permission orphan (`themes.view`, `themes.edit`, `users.read`,
 * `users.update`) sehingga total permission 151 (bukan 147) dan role admin
 * memegang 145 (bukan 143).
 *
 * Test ini mengunci dua jaminan:
 *  1. PermissionSeeder mencabut SEMUA permission non-otoritatif dari admin.
 *  2. Command `permissions:prune-orphans` aman (dry-run default) dan mampu
 *     menghapus baris permission orphan.
 */
class PermissionPruneOrphanTest extends TestCase
{
    use RefreshDatabase;

    private const ORPHAN_NAMES = [
        'themes.view',
        'themes.edit',
        'users.read',
        'users.update',
    ];

    private const SUPERADMIN_ONLY_SURAT = [
        'surat.settings',
        'surat.in.delete',
        'surat.out.delete',
        'surat.out.edit_number',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    private function adminRole(): Role
    {
        return Role::findByName('admin', 'web');
    }

    private function superadminRole(): Role
    {
        return Role::findByName('superadmin', 'web');
    }

    /**
     * Membuat kondisi DB "tercemar" seperti di produksi: 4 permission orphan
     * dibuat dan ditempelkan ke role admin.
     */
    private function polluteWithOrphans(): void
    {
        foreach (self::ORPHAN_NAMES as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $this->adminRole()->givePermissionTo(self::ORPHAN_NAMES);

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_fresh_seed_yields_147_permissions_and_143_for_admin(): void
    {
        $this->assertSame(147, Permission::count(), 'Total permission hasil seed harus 147.');
        $this->assertSame(143, $this->adminRole()->permissions()->count(), 'Role admin harus memegang 143 permission.');
        $this->assertSame(147, $this->superadminRole()->permissions()->count(), 'Superadmin harus memegang semua permission.');
    }

    public function test_seeder_revokes_non_authoritative_permissions_from_admin(): void
    {
        $this->polluteWithOrphans();

        $admin = $this->adminRole();
        $this->assertSame(147, $admin->permissions()->count(), 'Prasyarat: admin tercemar memegang 147.');

        $this->seed(PermissionSeeder::class);

        $admin = $this->adminRole();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertSame(143, $admin->permissions()->count(), 'Admin harus kembali tepat 143.');
        $this->assertSame(151, Permission::count(), 'Seeder TIDAK menghapus baris permission (tetap 151).');

        foreach (['themes.view', 'themes.edit'] as $name) {
            $permissionId = Permission::where('name', $name)->value('id');

            $this->assertFalse(
                DB::table('role_has_permissions')
                    ->where('role_id', $admin->id)
                    ->where('permission_id', $permissionId)
                    ->exists(),
                "Permission {$name} harus tercabut dari role admin."
            );
        }
    }

    public function test_seeder_does_not_revoke_superadmin_only_surat_permissions_from_superadmin(): void
    {
        $this->assertSame(143, $this->adminRole()->permissions()->count());

        foreach (self::SUPERADMIN_ONLY_SURAT as $name) {
            $permissionId = Permission::where('name', $name)->value('id');

            $this->assertNotNull($permissionId, "Permission {$name} harus ada di DB.");

            $this->assertFalse(
                DB::table('role_has_permissions')
                    ->where('role_id', $this->adminRole()->id)
                    ->where('permission_id', $permissionId)
                    ->exists(),
                "Permission {$name} TIDAK boleh dipegang admin."
            );

            $this->assertTrue(
                DB::table('role_has_permissions')
                    ->where('role_id', $this->superadminRole()->id)
                    ->where('permission_id', $permissionId)
                    ->exists(),
                "Permission {$name} harus dipegang superadmin."
            );
        }
    }

    public function test_command_dry_run_reports_orphans_without_changing_anything(): void
    {
        $this->polluteWithOrphans();

        $before = Permission::count();
        $this->assertSame(151, $before);

        $this->artisan('permissions:prune-orphans')
            ->expectsOutputToContain('DRY-RUN')
            ->assertExitCode(0);

        $this->assertSame($before, Permission::count(), 'Dry-run tidak boleh mengubah tabel permissions.');

        foreach (self::ORPHAN_NAMES as $name) {
            $this->assertDatabaseHas('permissions', ['name' => $name]);
        }

        $this->assertSame(
            4,
            DB::table('role_has_permissions')
                ->whereIn('permission_id', Permission::whereIn('name', self::ORPHAN_NAMES)->pluck('id'))
                ->count(),
            'Dry-run tidak boleh melepas relasi role.'
        );
    }

    public function test_command_prune_force_deletes_orphan_rows_and_detaches_roles(): void
    {
        $this->polluteWithOrphans();

        $this->artisan('permissions:prune-orphans', ['--prune' => true, '--force' => true])
            ->assertExitCode(0);

        $this->assertSame(147, Permission::count(), 'Setelah prune, total permission harus 147.');

        foreach (self::ORPHAN_NAMES as $name) {
            $this->assertDatabaseMissing('permissions', ['name' => $name]);
        }

        $this->assertSame(143, $this->adminRole()->permissions()->count());
    }

    public function test_command_prune_declined_confirmation_changes_nothing(): void
    {
        $this->polluteWithOrphans();

        $this->artisan('permissions:prune-orphans', ['--prune' => true])
            ->expectsConfirmation('Lanjutkan menghapus permission orphan?', 'no')
            ->assertExitCode(0);

        $this->assertSame(151, Permission::count(), 'Penolakan konfirmasi tidak boleh menghapus apa pun.');
    }

    public function test_authoritative_names_cover_fresh_seed_permissions(): void
    {
        $authoritative = PermissionSeeder::authoritativePermissionNames();

        $this->assertCount(147, $authoritative, 'Himpunan otoritatif harus 147 nama (129 + 18).');

        $this->assertSame(
            [],
            array_values(array_diff(Permission::pluck('name')->all(), $authoritative)),
            'Tidak boleh ada permission hasil seed yang tidak otoritatif.'
        );

        foreach (self::ORPHAN_NAMES as $name) {
            $this->assertNotContains($name, $authoritative, "{$name} tidak boleh otoritatif.");
        }
    }
}
