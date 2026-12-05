<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * Mendukung permission tunggal (`permission:settings.manage`) maupun
     * pipe-delimited (`permission:settings.view|settings.manage`).
     *
     * Semantik pipe = OR (cukup salah satu), konsisten dengan konvensi
     * middleware `role:superadmin|admin` di project ini.
     *
     * Catatan: `enable_wildcard_permission` dinonaktifkan pada konfigurasi
     * Spatie project ini, sehingga Laravel mengirim seluruh string
     * `"settings.view|settings.manage"` sebagai SATU parameter. String itu
     * harus dipecah manual di sini — jika diteruskan mentah ke
     * `hasPermissionTo()` akan melempar PermissionDoesNotExist → 403.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $permission  Nama permission atau daftar dipisah `|` (OR)
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Superadmin bypass all permissions
        if ($user->hasRole('superadmin')) {
            return $next($request);
        }

        // Pecah parameter pipe-delimited menjadi daftar permission (OR).
        // Permission tunggal (tanpa `|`) tetap menghasilkan satu elemen,
        // sehingga perilakunya identik dengan sebelumnya.
        $permissions = array_values(array_filter(
            array_map('trim', explode('|', $permission)),
            static fn (string $item): bool => $item !== ''
        ));

        // Check if user has permission using Spatie (also supports custom permissions)
        // ⚠️ hasAnyPermission() throws PermissionDoesNotExist when a permission is not
        // seeded yet — catch it and deny (403) instead of letting it bubble into a 500.
        try {
            if ($permissions === [] || !$user->hasAnyPermission($permissions)) {
                abort(403, 'Insufficient permissions.');
            }
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist) {
            abort(403, 'Insufficient permissions.');
        }

        return $next($request);
    }
}
