<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Edit Surat Keluar') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-slate-900">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-6">
                        <h2 class="text-xl font-semibold text-slate-800">Form Edit Surat Keluar</h2>
                        <a href="{{ route('admin.letters.out.show', $letter) }}"
                            class="text-slate-500 hover:text-slate-700">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                        </a>
                    </div>

                    @if ($letter->status !== 'draft')
                        <div class="mb-4 bg-yellow-50 border border-yellow-300 text-yellow-800 px-4 py-3 rounded relative"
                            role="alert">
                            <strong class="font-bold">Perhatian!</strong>
                            <span class="block sm:inline">Surat ini sudah berstatus
                                <span class="font-semibold">{{ $letter->status }}</span>. Perubahan pada surat yang
                                sudah diterbitkan dapat menyebabkan ketidaksesuaian dengan arsip fisik.</span>
                        </div>
                    @endif

                    @if ($errors->has('error'))
                        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative"
                            role="alert">
                            <strong class="font-bold">Gagal!</strong>
                            <span class="block sm:inline">{{ $errors->first('error') }}</span>
                        </div>
                    @endif

                    {{-- Nomor surat: READ-ONLY. Perubahan nomor lewat halaman terpisah. --}}
                    <div class="mb-6 bg-slate-50 border border-slate-200 rounded-lg p-4">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Surat</label>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                            <input type="text" value="{{ $letter->letter_number }}" readonly disabled
                                class="w-full sm:flex-1 rounded-lg border-slate-300 bg-slate-100 text-slate-600 cursor-not-allowed">
                            @can('surat.out.edit_number')
                                <a href="{{ route('admin.letters.out.edit-number', $letter) }}"
                                    class="inline-flex items-center justify-center bg-orange-600 text-white px-3 py-2 rounded-lg text-sm hover:bg-orange-700 transition-colors">
                                    <i class="fas fa-hashtag mr-2"></i> Edit Nomor
                                </a>
                            @endcan
                        </div>
                        @if ($letter->is_number_manual && $letter->original_letter_number)
                            <p class="mt-2 text-xs text-slate-500">
                                Nomor asli hasil generate: <span
                                    class="font-medium text-slate-700">{{ $letter->original_letter_number }}</span>
                            </p>
                        @endif
                        <p class="mt-2 text-xs text-slate-400">Nomor surat tidak dapat diubah dari form ini.</p>
                    </div>

                    <form action="{{ route('admin.letters.out.update', $letter) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Surat</label>
                                <input type="date" name="letter_date"
                                    value="{{ old('letter_date', $letter->letter_date?->format('Y-m-d')) }}"
                                    class="w-full rounded-lg border-slate-300 focus:ring-blue-500 focus:border-blue-500 @error('letter_date') border-red-400 @enderror"
                                    required>
                                @error('letter_date')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Tujuan / Kepada</label>
                                <input type="text" name="recipient"
                                    value="{{ old('recipient', $letter->recipient) }}"
                                    class="w-full rounded-lg border-slate-300 focus:ring-blue-500 focus:border-blue-500 @error('recipient') border-red-400 @enderror"
                                    placeholder="Contoh: Kepala Dinas Pendidikan" required>
                                @error('recipient')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Perihal</label>
                                <input type="text" name="subject" value="{{ old('subject', $letter->subject) }}"
                                    class="w-full rounded-lg border-slate-300 focus:ring-blue-500 focus:border-blue-500 @error('subject') border-red-400 @enderror"
                                    placeholder="Contoh: Undangan Rapat Koordinasi" required>
                                @error('subject')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Isi Ringkas / Keterangan
                                    (Opsional)</label>
                                <textarea name="description" rows="3"
                                    class="w-full rounded-lg border-slate-300 focus:ring-blue-500 focus:border-blue-500 @error('description') border-red-400 @enderror">{{ old('description', $letter->description) }}</textarea>
                                @error('description')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-6 flex flex-col sm:flex-row sm:justify-end gap-2">
                            <a href="{{ route('admin.letters.out.show', $letter) }}"
                                class="inline-flex items-center justify-center bg-slate-200 text-slate-700 px-4 py-2 rounded-lg hover:bg-slate-300 transition-colors">
                                Batal
                            </a>
                            <button type="submit"
                                class="inline-flex items-center justify-center bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-save mr-2"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
