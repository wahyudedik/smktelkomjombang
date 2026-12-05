<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Edit Surat Masuk') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-slate-900">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-6">
                        <h2 class="text-xl font-semibold text-slate-800">Form Edit Surat Masuk</h2>
                        <a href="{{ route('admin.letters.in.show', $letter) }}"
                            class="text-slate-500 hover:text-slate-700">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                        </a>
                    </div>

                    @if ($errors->has('error'))
                        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative"
                            role="alert">
                            <strong class="font-bold">Gagal!</strong>
                            <span class="block sm:inline">{{ $errors->first('error') }}</span>
                        </div>
                    @endif

                    {{-- Nomor surat: READ-ONLY. Surat masuk memakai nomor dari pengirim. --}}
                    <div class="mb-6 bg-slate-50 border border-slate-200 rounded-lg p-4">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Surat (Dari
                            Pengirim)</label>
                        <input type="text" value="{{ $letter->reference_number }}" readonly disabled
                            class="w-full rounded-lg border-slate-300 bg-slate-100 text-slate-600 cursor-not-allowed">
                        <p class="mt-2 text-xs text-slate-400">Nomor surat masuk berasal dari pengirim dan tidak
                            digenerate oleh sistem, sehingga tidak dapat diubah dari form ini.</p>
                    </div>

                    <form action="{{ route('admin.letters.in.update', $letter) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Pengirim
                                        (Instansi/Perorangan)</label>
                                    <input type="text" name="sender" value="{{ old('sender', $letter->sender) }}"
                                        class="w-full rounded-lg border-slate-300 focus:ring-blue-500 focus:border-blue-500 @error('sender') border-red-400 @enderror"
                                        placeholder="Contoh: Dinas Pendidikan Provinsi" required>
                                    @error('sender')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Perihal</label>
                                <input type="text" name="subject" value="{{ old('subject', $letter->subject) }}"
                                    class="w-full rounded-lg border-slate-300 focus:ring-blue-500 focus:border-blue-500 @error('subject') border-red-400 @enderror"
                                    placeholder="Contoh: Pemberitahuan Lomba" required>
                                @error('subject')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Ringkasan Isi
                                    (Opsional)</label>
                                <textarea name="description" rows="3"
                                    class="w-full rounded-lg border-slate-300 focus:ring-blue-500 focus:border-blue-500 @error('description') border-red-400 @enderror">{{ old('description', $letter->description) }}</textarea>
                                @error('description')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-6 flex flex-col sm:flex-row sm:justify-end gap-2">
                            <a href="{{ route('admin.letters.in.show', $letter) }}"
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
