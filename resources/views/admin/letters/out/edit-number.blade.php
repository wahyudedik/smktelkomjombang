<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Edit Nomor Surat Keluar') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-slate-900">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-6">
                        <h2 class="text-xl font-semibold text-slate-800">Ubah Nomor Surat</h2>
                        <a href="{{ route('admin.letters.out.show', $letter) }}"
                            class="text-slate-500 hover:text-slate-700">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                        </a>
                    </div>

                    {{-- Peringatan tegas: perubahan nomor surat berisiko duplikasi --}}
                    <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-triangle text-red-600 mt-0.5"></i>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-semibold text-red-800">Perubahan Berisiko</h3>
                                <p class="mt-1 text-sm text-red-700">
                                    Mengubah nomor surat yang sudah terbit <span class="font-semibold">berisiko
                                        menimbulkan duplikasi nomor</span> dan ketidaksesuaian dengan arsip fisik
                                    maupun pencatatan eksternal. Lakukan hanya bila benar-benar diperlukan dan
                                    pastikan nomor baru belum pernah dipakai.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Info nomor saat ini & nomor asli (bila pernah diubah) --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div class="bg-slate-50 border border-slate-200 rounded-lg p-4">
                            <span class="block text-xs font-medium text-slate-400 uppercase">Nomor Saat Ini</span>
                            <span class="block text-slate-800 font-semibold mt-1 break-all">
                                {{ $letter->letter_number ?: '-' }}
                            </span>
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-lg p-4">
                            <span class="block text-xs font-medium text-slate-400 uppercase">Nomor Asli (Generate)</span>
                            <span class="block text-slate-700 font-medium mt-1 break-all">
                                {{ $letter->original_letter_number ?: 'Belum pernah diubah manual' }}
                            </span>
                        </div>
                    </div>

                    <form action="{{ route('admin.letters.out.update-number', $letter) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">
                                    Nomor Surat Baru <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="letter_number"
                                    value="{{ old('letter_number', $letter->letter_number) }}"
                                    class="w-full rounded-lg border-slate-300 focus:ring-blue-500 focus:border-blue-500 @error('letter_number') border-red-400 @enderror"
                                    placeholder="Contoh: 005/SK/SMK-IG/XII/2026" maxlength="100" required>
                                @error('letter_number')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                                <p class="mt-1 text-xs text-slate-400">Maksimal 100 karakter. Harus unik antar surat
                                    keluar.</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Alasan Perubahan
                                    (Opsional)</label>
                                <input type="text" name="reason" value="{{ old('reason') }}"
                                    class="w-full rounded-lg border-slate-300 focus:ring-blue-500 focus:border-blue-500 @error('reason') border-red-400 @enderror"
                                    placeholder="Contoh: Koreksi salah input nomor" maxlength="255">
                                @error('reason')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                                <p class="mt-1 text-xs text-slate-400">Alasan akan dicatat pada riwayat aktivitas
                                    surat.</p>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-col sm:flex-row sm:justify-end gap-2">
                            <a href="{{ route('admin.letters.out.show', $letter) }}"
                                class="inline-flex items-center justify-center bg-slate-200 text-slate-700 px-4 py-2 rounded-lg hover:bg-slate-300 transition-colors">
                                Batal
                            </a>
                            <button type="submit"
                                class="inline-flex items-center justify-center bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                                <i class="fas fa-exchange-alt mr-2"></i> Ubah Nomor Surat
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
