<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Detail Permission</h1>
                <p class="text-slate-600 mt-1 font-mono">{{ $permission->name }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.permissions.edit', $permission) }}" class="btn btn-primary">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    Edit
                </a>
                <a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Permission Info -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200">
                <div class="p-6">
                    <h2 class="text-lg font-medium text-slate-900 mb-4">Informasi Permission</h2>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm font-medium text-slate-500">Name</dt>
                            <dd class="mt-1 text-sm text-slate-900 font-mono">{{ $permission->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-slate-500">Display Name</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ $permission->display_name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-slate-500">Module</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ $permission->module ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-slate-500">Action</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ $permission->action ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-slate-500">Guard</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ $permission->guard_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-slate-500">Dibuat</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ $permission->created_at?->format('d M Y H:i') ?? '-' }}</dd>
                        </div>
                        @if ($permission->description)
                            <div class="md:col-span-2">
                                <dt class="text-sm font-medium text-slate-500">Description</dt>
                                <dd class="mt-1 text-sm text-slate-900">{{ $permission->description }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>

            <!-- Roles -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200">
                <div class="p-6">
                    <h2 class="text-lg font-medium text-slate-900 mb-4">Role Terkait</h2>
                    <div class="flex flex-wrap gap-2">
                        @forelse ($permission->roles as $role)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                {{ $role->name }}
                            </span>
                        @empty
                            <p class="text-sm text-slate-500">Belum ada role yang terkait dengan permission ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Users -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200">
                <div class="p-6">
                    <h2 class="text-lg font-medium text-slate-900 mb-4">User Terkait</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Nama</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Email</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-200">
                                @forelse ($users as $user)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-slate-900">{{ $user->name }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-slate-500">{{ $user->email }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="px-4 py-8 text-center text-sm text-slate-500">
                                            Belum ada user yang memiliki permission ini secara langsung.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($users->hasPages())
                        <div class="mt-4">
                            {{ $users->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
