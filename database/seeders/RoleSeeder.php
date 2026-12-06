<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Helpers\RoleHelper;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    /**
     * Modul yang permission legacy `{module}.{action}`-nya dibuat seeder ini.
     *
     * @var array<int, string>
     */
    private const MODULES = [
        'instagram',
        'pages',
        'guru',
        'siswa',
        'osis',
        'lulus',
        'sarpras',
    ];

    /**
     * Aksi yang dibangkitkan untuk setiap modul.
     *
     * @var array<int, string>
     */
    private const ACTIONS = ['create', 'read', 'update', 'delete'];

    /**
     * Daftar nama permission OTORITATIF yang dibuat RoleSeeder (18 nama).
     *
     * Dipakai ulang oleh PermissionSeeder::authoritativePermissionNames() dan
     * command `permissions:prune-orphans` agar daftar tidak terduplikasi.
     *
     * @return array<int, string>
     */
    public static function permissionNames(): array
    {
        $names = [];

        foreach (self::MODULES as $module) {
            foreach (self::ACTIONS as $action) {
                $names[] = "{$module}.{$action}";
            }
        }

        return $names;
    }

    /**
     * Run the database seeds.
     *
     * This seeder creates CORE system roles only.
     * Custom roles can be created via admin interface at /admin/roles or /admin/role-permissions
     */
    public function run(): void
    {
        // Use transaction to ensure data consistency
        DB::transaction(function () {
            // Create core system roles (these cannot be deleted or renamed)
            $coreRoles = RoleHelper::getCoreRoles();

            foreach ($coreRoles as $roleName) {
                // Use updateOrCreate to ensure display_name is always set, even for existing roles
                Role::updateOrCreate([
                    'name' => $roleName,
                    'guard_name' => 'web'
                ], [
                    'display_name' => ucfirst($roleName),
                    'description' => 'Core system role - cannot be deleted or renamed'
                ]);
            }

            // Create permissions for each module (daftar otoritatif di permissionNames()).
            foreach (self::permissionNames() as $permissionName) {
                Permission::firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'web'
                ]);
            }

            // Assign all permissions to superadmin
            $superadminRole = Role::where('name', 'superadmin')->first();
            if ($superadminRole) {
                $superadminRole->givePermissionTo(Permission::all());
            }
        });
    }
}
