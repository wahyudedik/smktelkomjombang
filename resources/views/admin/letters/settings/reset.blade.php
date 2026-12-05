<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Reset Nomor Surat') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Peringatan keamanan (tegas) --}}
            <div class="bg-red-50 border-l-4 border-red-600 text-red-800 px-4 py-4 rounded-lg">
                <div class="font-bold mb-1">
                    <i class="fas fa-triangle-exclamation mr-2"></i>PERHATIAN
                </div>
                <p class="text-sm">
                    Reset hanya menggeser counter ke depan. Nomor yang sudah terbit
                    <strong>TIDAK berubah</strong> dan <strong>TIDAK dihapus</strong>.
                    Reset pada periode yang sudah punya surat berisiko menghasilkan
                    <strong>nomor kembar</strong> — pastikan periode yang dipilih belum memakai nomor.
                </p>
            </div>

            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <form method="POST" action="{{ route('admin.letters.settings.reset') }}" class="p-6 space-y-6">
                    @csrf

                    {{-- Format (opsional) --}}
                    <div>
                        <label for="letter_format_id" class="block text-sm font-medium text-slate-700 mb-1">
                            Format Surat <span class="text-slate-400 font-normal">(opsional — kosong = semua format)</span>
                        </label>
                        <select name="letter_format_id" id="letter_format_id"
                            class="w-full border-slate-300 rounded-lg focus:border-blue-500 focus:ring-blue-500">
                            <option value="">— Semua Format —</option>
                            @foreach ($formats as $format)
                                <option value="{{ $format->id }}" @selected(old('letter_format_id') == $format->id)>
                                    {{ $format->name }} ({{ $format->period_mode }})
                                </option>
                            @endforeach
                        </select>
                        @error('letter_format_id')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Mode reset --}}
                    <div>
                        <span class="block text-sm font-medium text-slate-700 mb-2">Mode Reset</span>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="radio" name="mode" value="year" @checked(old('mode', 'year') === 'year')
                                    class="text-blue-600 focus:ring-blue-500">
                                <span><strong>Per tahun</strong> — reset semua counter pada tahun terpilih (semua bulan).</span>
                            </label>
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="radio" name="mode" value="month" @checked(old('mode') === 'month')
                                    class="text-blue-600 focus:ring-blue-500">
                                <span><strong>Per bulan</strong> — reset counter pada tahun & bulan terpilih saja.</span>
                            </label>
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="radio" name="mode" value="all" @checked(old('mode') === 'all')
                                    class="text-blue-600 focus:ring-blue-500">
                                <span><strong>Semua Periode</strong> — reset <em>SEMUA</em> counter lintas tahun & bulan (semua format).</span>
                            </label>
                        </div>
                        @error('mode')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Tahun & Bulan --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="year" class="block text-sm font-medium text-slate-700 mb-1">Tahun</label>
                            <select name="year" id="year"
                                class="w-full border-slate-300 rounded-lg focus:border-blue-500 focus:ring-blue-500">
                                <option value="">— Pilih Tahun —</option>
                                @for ($y = 2000; $y <= now()->year + 1; $y++)
                                    <option value="{{ $y }}" @selected((string) old('year', now()->year) === (string) $y)>
                                        {{ $y }}
                                    </option>
                                @endfor
                            </select>
                            @error('year')
                                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-xs text-slate-400 mt-1">Wajib untuk mode <em>per tahun</em> & <em>per bulan</em>.</p>
                        </div>

                        <div>
                            <label for="month" class="block text-sm font-medium text-slate-700 mb-1">Bulan</label>
                            <select name="month" id="month"
                                class="w-full border-slate-300 rounded-lg focus:border-blue-500 focus:ring-blue-500">
                                <option value="">— Pilih Bulan —</option>
                                @foreach (range(1, 12) as $m)
                                    <option value="{{ $m }}" @selected((string) old('month') === (string) $m)>
                                        {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                    </option>
                                @endforeach
                            </select>
                            @error('month')
                                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-xs text-slate-400 mt-1">Hanya dipakai untuk mode <em>per bulan</em>.</p>
                        </div>
                    </div>

                    {{-- Alasan --}}
                    <div>
                        <label for="reason" class="block text-sm font-medium text-slate-700 mb-1">
                            Alasan Reset <span class="text-red-500">*</span>
                        </label>
                        <textarea name="reason" id="reason" rows="3" maxlength="255"
                            class="w-full border-slate-300 rounded-lg focus:border-blue-500 focus:ring-blue-500"
                            placeholder="Contoh: Tahun ajaran 2026/2027 dimulai Juli">{{ old('reason') }}</textarea>
                        @error('reason')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Konfirmasi --}}
                    <div>
                        <label for="confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                            Ketik <code class="bg-slate-100 px-1 rounded">RESET</code> untuk konfirmasi <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="confirmation" id="confirmation" autocomplete="off"
                            value="{{ old('confirmation') }}"
                            class="w-full border-slate-300 rounded-lg focus:border-blue-500 focus:ring-blue-500"
                            placeholder="RESET">
                        @error('confirmation')
                            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 pt-2">
                        {{-- Validasi literal "RESET" tetap ditangani server (in:RESET) di atas modal ini --}}
                        <button type="submit"
                            class="inline-flex items-center justify-center bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors"
                            data-confirm="Yakin ingin melakukan reset counter? Nomor surat yang sudah terbit tidak berubah, tetapi nomor berikutnya bisa kembar bila periode sudah terpakai."
                            data-confirm-title="Reset Counter Nomor Surat"
                            data-confirm-label="Ya, Reset Counter"
                            data-confirm-variant="danger">
                            <i class="fas fa-rotate-left mr-2"></i>Lakukan Reset
                        </button>
                        <a href="{{ route('admin.letters.settings.index') }}"
                            class="inline-flex items-center justify-center bg-slate-100 text-slate-700 px-4 py-2 rounded-lg hover:bg-slate-200 transition-colors">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
