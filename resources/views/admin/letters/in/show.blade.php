<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Detail Surat Masuk') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-slate-900">
                    <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center gap-3 mb-6">
                        <h2 class="text-xl font-semibold text-slate-800">Detail Surat Masuk</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.letters.in.index') }}"
                                class="text-slate-500 hover:text-slate-700 px-3 py-2">
                                <i class="fas fa-arrow-left mr-1"></i> Kembali
                            </a>

                            @can('surat.in.edit')
                                <a href="{{ route('admin.letters.in.edit', $letter) }}"
                                    class="inline-flex items-center bg-teal-600 text-white px-3 py-2 rounded-lg text-sm hover:bg-teal-700 transition-colors">
                                    <i class="fas fa-pen mr-2"></i> Edit Surat
                                </a>
                            @endcan

                            @can('surat.in.delete')
                                <form action="{{ route('admin.letters.in.destroy', $letter) }}" method="POST"
                                    class="inline"
                                    data-confirm="Yakin ingin menghapus surat masuk {{ $letter->reference_number ? addslashes($letter->reference_number) : '#' }}? Tindakan ini tidak dapat dibatalkan."
                                    data-confirm-title="Hapus Surat Masuk"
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
                                    <span class="block text-xs text-slate-400">Nomor Surat (Pengirim)</span>
                                    <span
                                        class="block text-slate-800 font-medium">{{ $letter->reference_number }}</span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400">Tanggal Surat</span>
                                    <span
                                        class="block text-slate-800 font-medium">{{ $letter->letter_date->translatedFormat('d F Y') }}</span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400">Dicatat Tanggal</span>
                                    <span
                                        class="block text-slate-800">{{ $letter->created_at->translatedFormat('d F Y H:i') }}</span>
                                </div>
                                <div>
                                    <span class="block text-xs text-slate-400">Dicatat Oleh</span>
                                    <span class="block text-slate-800">{{ $letter->creator->name ?? '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-slate-50 p-4 rounded-lg">
                            <h3 class="text-sm font-semibold text-slate-500 uppercase mb-3">Pengirim & Isi</h3>
                            <div class="space-y-3">
                                <div>
                                    <span class="block text-xs text-slate-400">Pengirim</span>
                                    <span class="block text-slate-800 font-medium">{{ $letter->sender }}</span>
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

                    @if ($letter->file_path)
                        <div class="mt-6">
                            <h3 class="text-sm font-semibold text-slate-500 uppercase mb-3">File Lampiran</h3>
                            <div
                                class="bg-blue-50 border border-blue-100 rounded-lg p-4 flex items-center justify-between">
                                <div class="flex items-center">
                                    <i class="fas fa-file-pdf text-red-500 text-2xl mr-3"></i>
                                    <div>
                                        <p class="text-sm font-medium text-blue-900">Scan Surat Masuk</p>
                                        <p class="text-xs text-blue-700">Klik tombol di kanan untuk melihat file</p>
                                    </div>
                                </div>
                                {{-- R12: file dilayani route ber-otorisasi (permission:surat.in.view) --}}
                                <a href="{{ route('admin.letters.in.file', $letter->id) }}" target="_blank"
                                    class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700 transition-colors">
                                    <i class="fas fa-eye mr-2"></i> Lihat File
                                </a>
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
