<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Setting Nomor Surat') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Flash message --}}
            @if (session('success'))
                <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                </div>
            @endif
            @if (session('warning'))
                <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded-lg">
                    <i class="fas fa-exclamation-triangle mr-2"></i>{{ session('warning') }}
                </div>
            @endif

            {{-- Aturan keamanan --}}
            <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-lg text-sm">
                <i class="fas fa-shield-alt mr-2"></i>
                Reset hanya menggeser <strong>counter</strong> ke depan. Nomor surat yang sudah terbit
                <strong>TIDAK berubah</strong> dan <strong>TIDAK dihapus</strong>.
            </div>

            {{-- (a) Preview nomor berikutnya --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-4">
                        <h3 class="text-lg font-semibold text-slate-800">Preview Nomor Berikutnya</h3>
                        <a href="{{ route('admin.letters.settings.reset-form') }}"
                            class="inline-flex items-center bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                            <i class="fas fa-rotate-left mr-2"></i>Reset Nomor
                        </a>
                    </div>

                    @forelse ($formats as $format)
                        <div class="border border-slate-200 rounded-lg p-4 mb-3 last:mb-0">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <div>
                                    <span class="font-semibold text-slate-800">{{ $format->name }}</span>
                                    <span class="text-xs text-slate-500 ml-2">({{ $format->type }})</span>
                                </div>
                                <div class="text-xs text-slate-500">
                                    periode: <span class="font-medium">{{ $format->period_mode }}</span>
                                    · scope: <span class="font-medium">{{ $format->counter_scope }}</span>
                                </div>
                            </div>

                            <div class="text-2xl font-mono font-bold text-blue-700 break-all">
                                {{ $previews[$format->id] ?? '-' }}
                            </div>
                            <div class="text-xs text-slate-400 mt-1">Nomor yang akan dipakai pada penerbitan berikutnya.</div>

                            @if ($format->segments->count() === 0)
                                <div class="mt-2 text-xs text-orange-600">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                    Format ini belum punya segmen — nomor tidak akan terbentuk dengan benar.
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-slate-500">Belum ada format surat.</p>
                    @endforelse
                </div>
            </div>

            {{-- (b) Tabel counter aktif --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4">Counter Aktif</h3>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-sm uppercase">
                                    <th class="px-4 py-3 font-semibold">Format</th>
                                    <th class="px-4 py-3 font-semibold">Periode</th>
                                    <th class="px-4 py-3 font-semibold">Unit</th>
                                    <th class="px-4 py-3 font-semibold text-right">Nilai Sekarang</th>
                                    <th class="px-4 py-3 font-semibold text-right">Berikutnya</th>
                                    <th class="px-4 py-3 font-semibold">Nomor Terakhir Terbit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($counters as $counter)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-4 py-3 font-medium text-slate-800">{{ $counter['format_name'] }}</td>
                                        <td class="px-4 py-3 text-slate-600">
                                            {{ $counter['year'] }}
                                            @if ($counter['month'])
                                                / {{ str_pad((string) $counter['month'], 2, '0', STR_PAD_LEFT) }}
                                            @endif
                                            <span class="text-xs text-slate-400">({{ $counter['period_mode'] }})</span>
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">{{ $counter['scope_unit_code'] ?? 'global' }}</td>
                                        <td class="px-4 py-3 text-right font-mono">{{ $counter['current_value'] }}</td>
                                        <td class="px-4 py-3 text-right font-mono text-blue-700">{{ $counter['next_value'] }}</td>
                                        <td class="px-4 py-3 text-slate-600">
                                            {{ $counter['last_number'] ?? '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                            Belum ada counter. Counter dibuat otomatis saat surat pertama diterbitkan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- (c) Riwayat reset --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4">Riwayat Reset Terakhir</h3>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-sm uppercase">
                                    <th class="px-4 py-3 font-semibold">Waktu</th>
                                    <th class="px-4 py-3 font-semibold">Format</th>
                                    <th class="px-4 py-3 font-semibold">Periode</th>
                                    <th class="px-4 py-3 font-semibold">Mode</th>
                                    <th class="px-4 py-3 font-semibold text-right">Nilai</th>
                                    <th class="px-4 py-3 font-semibold">Alasan</th>
                                    <th class="px-4 py-3 font-semibold">Oleh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($resets as $reset)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-4 py-3 text-slate-600 text-sm">
                                            {{ $reset->created_at?->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-800">
                                            {{ $reset->letterFormat->name ?? '(format dihapus)' }}
                                            @if ($reset->scope_unit_code)
                                                <span class="text-xs text-slate-400">/ {{ $reset->scope_unit_code }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">
                                            {{ $reset->year ?? '-' }}
                                            @if ($reset->month)
                                                / {{ str_pad((string) $reset->month, 2, '0', STR_PAD_LEFT) }}
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700">
                                                {{ $reset->mode }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono text-sm">
                                            {{ $reset->previous_value }} → {{ $reset->new_value }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-600 text-sm">{{ Str::limit($reset->reason, 40) }}</td>
                                        <td class="px-4 py-3 text-slate-600 text-sm">{{ $reset->user->name ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                            Belum ada riwayat reset.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $resets->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
