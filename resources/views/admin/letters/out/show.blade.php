<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Detail Surat Keluar') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-slate-900">
                    <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center gap-3 mb-6">
                        <h2 class="text-xl font-semibold text-slate-800">Detail Surat #{{ $letter->letter_number }}</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.letters.out.index') }}"
                                class="text-slate-500 hover:text-slate-700 px-3 py-2">
                                <i class="fas fa-arrow-left mr-1"></i> Kembali
                            </a>

                            {{-- Tombol Cetak disembunyikan sementara: fokus dulu ke penomoran surat.
                                 Hidupkan lagi (hapus pembungkus komentar ini) bila fitur cetak sudah siap dipakai.
                                 Route `admin.letters.out.print` + permission `surat.out.print` TETAP ADA.
                            @can('surat.out.print')
                                <a href="{{ route('admin.letters.out.print', $letter) }}" target="_blank"
                                    class="inline-flex items-center bg-slate-600 text-white px-3 py-2 rounded-lg text-sm hover:bg-slate-700 transition-colors">
                                    <i class="fas fa-print mr-2"></i> Cetak
                                </a>
                            @endcan
                            --}}

                            @can('surat.out.edit')
                                <a href="{{ route('admin.letters.out.edit', $letter) }}"
                                    class="inline-flex items-center bg-teal-600 text-white px-3 py-2 rounded-lg text-sm hover:bg-teal-700 transition-colors">
                                    <i class="fas fa-pen mr-2"></i> Edit Surat
                                </a>
                            @endcan

                            @can('surat.out.edit_number')
                                <a href="{{ route('admin.letters.out.edit-number', $letter) }}"
                                    class="inline-flex items-center bg-purple-600 text-white px-3 py-2 rounded-lg text-sm hover:bg-purple-700 transition-colors">
                                    <i class="fas fa-hashtag mr-2"></i> Ubah Nomor
                                </a>
                            @endcan

                            @can('surat.out.delete')
                                <form action="{{ route('admin.letters.out.destroy', $letter) }}" method="POST"
                                    class="inline"
                                    data-confirm="Yakin ingin menghapus surat {{ $letter->letter_number ? addslashes($letter->letter_number) : '#' }}? Tindakan ini tidak dapat dibatalkan."
                                    data-confirm-title="Hapus Surat Keluar"
                                    data-confirm-label="Ya, Hapus"
                                    data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center bg-red-600 text-white px-3 py-2 rounded-lg text-sm hover:bg-red-700 transition-colors">
                                        <i class="fas fa-trash mr-2"></i> Hapus
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-slate-50 p-4 rounded-lg">
                            <h3 class="text-sm font-semibold text-slate-500 uppercase mb-3">Informasi Surat</h3>
                            <div class="space-y-3">
                                <div>
                                    <span class="block text-xs text-slate-400">Nomor Surat</span>
                                    <span class="block text-slate-800 font-medium">
                                        {{ $letter->letter_number }}
                                        @if ($letter->is_number_manual)
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800 ml-1">Manual</span>
                                        @endif
                                    </span>
                                    @if ($letter->original_letter_number)
                                        <span class="block text-xs text-slate-400 mt-1">
                                            Nomor asli: {{ $letter->original_letter_number }}
                                        </span>
                                    @endif
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400">Tanggal</span>
                                    <span
                                        class="block text-slate-800 font-medium">{{ $letter->letter_date->translatedFormat('d F Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400">Format Surat</span>
                                    <span class="block text-slate-800">{{ $letter->format->name ?? '-' }}</span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400">Dibuat Oleh</span>
                                    <span class="block text-slate-800">{{ $letter->creator->name ?? '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-50 p-4 rounded-lg">
                            <h3 class="text-sm font-semibold text-slate-500 uppercase mb-3">Tujuan & Isi</h3>
                            <div class="space-y-3">
                                <div>
                                    <span class="block text-xs text-slate-400">Kepada</span>
                                    <span class="block text-slate-800 font-medium">{{ $letter->recipient }}</span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400">Perihal</span>
                                    <span class="block text-slate-800 font-medium">{{ $letter->subject }}</span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400">Ringkasan/Isi</span>
                                    <p class="text-slate-800 text-sm whitespace-pre-line">
                                        {{ $letter->description ?? '-' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Panel File Scan --}}
                    @if ($letter->file_path)
                        <div class="mt-6">
                            <h3 class="text-sm font-semibold text-slate-500 uppercase mb-3">File Scan Surat</h3>
                            <div
                                class="bg-blue-50 border border-blue-100 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="flex items-center">
                                    <i class="fas fa-file-pdf text-red-500 text-2xl mr-3"></i>
                                    <div>
                                        <p class="text-sm font-medium text-blue-900">
                                            {{ basename($letter->file_path) }}</p>
                                        <p class="text-xs text-blue-700">Klik tombol di kanan untuk melihat file</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    {{-- R12: file dilayani route ber-otorisasi (permission:surat.out.view) --}}
                                    <a href="{{ route('admin.letters.out.file', $letter->id) }}" target="_blank"
                                        class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700 transition-colors">
                                        <i class="fas fa-eye mr-2"></i> Lihat File
                                    </a>
                                    <a href="{{ route('admin.letters.out.file', $letter->id) }}" download
                                        class="bg-slate-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-slate-700 transition-colors">
                                        <i class="fas fa-download mr-2"></i> Unduh
                                    </a>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="mt-6">
                            <h3 class="text-sm font-semibold text-slate-500 uppercase mb-3">File Scan Surat</h3>
                            <div
                                class="bg-yellow-50 border border-yellow-100 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="flex items-center">
                                    <i class="fas fa-file-excel text-yellow-500 text-2xl mr-3"></i>
                                    <div>
                                        <p class="text-sm font-medium text-yellow-900">Belum ada file scan</p>
                                        <p class="text-xs text-yellow-700">Upload hasil scan surat yang sudah ditandatangani
                                        </p>
                                    </div>
                                </div>
                                @can('surat.out.upload')
                                    <a href="{{ route('admin.letters.out.upload', $letter->id) }}"
                                        class="bg-yellow-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-yellow-700 transition-colors">
                                        <i class="fas fa-upload mr-2"></i> Upload Scan
                                    </a>
                                @endcan
                            </div>
                        </div>
                    @endif

                    <div class="mt-8 border-t border-slate-100 pt-6">
                        <h3 class="text-sm font-semibold text-slate-500 uppercase mb-4">Riwayat Aktivitas</h3>
                        <div class="space-y-4">
                            @foreach ($letter->activityLogs->sortByDesc('created_at') as $log)
                                <div class="flex items-start">
                                    <div class="flex-shrink-0 w-2 h-2 mt-2 rounded-full bg-blue-500 mr-3"></div>
                                    <div>
                                        <p class="text-sm text-slate-800">{{ $log->details }}</p>
                                        <p class="text-xs text-slate-400">
                                            Oleh {{ $log->user->name ?? 'System' }} &bull;
                                            {{ $log->created_at->diffForHumans() }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
