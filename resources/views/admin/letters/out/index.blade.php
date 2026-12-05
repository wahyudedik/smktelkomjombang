<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-slate-800 leading-tight">
            {{ __('Surat Keluar') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-slate-900">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-6">
                        <h2 class="text-xl font-semibold text-slate-800">Daftar Surat Keluar</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            @can('surat.settings')
                                <a href="{{ route('admin.letters.settings.index') }}"
                                    class="inline-flex items-center bg-slate-100 text-slate-700 px-4 py-2 rounded-lg hover:bg-slate-200 transition-colors">
                                    <i class="fas fa-hashtag mr-2"></i>Setting Nomor Surat
                                </a>
                            @endcan
                            <a href="{{ route('admin.letters.out.create') }}"
                                class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-plus mr-2"></i>Buat Surat Keluar
                            </a>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-sm uppercase">
                                    <th class="px-4 py-3 font-semibold">Nomor Surat</th>
                                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                                    <th class="px-4 py-3 font-semibold">Kepada</th>
                                    <th class="px-4 py-3 font-semibold">Perihal</th>
                                    <th class="px-4 py-3 font-semibold">File</th>
                                    <th class="px-4 py-3 font-semibold">Dibuat Oleh</th>
                                    <th class="px-4 py-3 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($letters as $letter)
                                    <tr class="hover:bg-slate-50 transition-colors">
                                        <td class="px-4 py-3 font-medium text-slate-800">
                                            {{ $letter->letter_number }}
                                            @if ($letter->is_number_manual)
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800 ml-2"
                                                    title="Nomor diubah manual{{ $letter->original_letter_number ? ' (asli: ' . $letter->original_letter_number . ')' : '' }}">
                                                    Manual
                                                </span>
                                            @endif
                                            @if (!$letter->file_path)
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800 ml-2">
                                                    Draft
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">{{ $letter->letter_date->format('d/m/Y') }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">{{ $letter->recipient }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ Str::limit($letter->subject, 30) }}</td>
                                        <td class="px-4 py-3">
                                            @if ($letter->file_path)
                                                {{-- R12: akses file ber-otorisasi (permission:surat.out.view) --}}
                                                <a href="{{ route('admin.letters.out.file', $letter->id) }}" target="_blank"
                                                    class="text-blue-600 hover:underline text-sm">
                                                    <i class="fas fa-paperclip mr-1"></i> Lihat
                                                </a>
                                            @else
                                                <span class="text-slate-400 text-sm">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-600 text-sm">{{ $letter->creator->name ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <div class="inline-flex items-center gap-3 whitespace-nowrap">
                                                @if (!$letter->file_path)
                                                    <a href="{{ route('admin.letters.out.upload', $letter->id) }}"
                                                        class="text-orange-600 hover:text-orange-800" title="Upload Scan">
                                                        <i class="fas fa-upload"></i>
                                                    </a>
                                                @endif
                                                <a href="{{ route('admin.letters.out.show', $letter->id) }}"
                                                    class="text-blue-600 hover:text-blue-800" title="Lihat Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @can('surat.out.edit')
                                                    <a href="{{ route('admin.letters.out.edit', $letter->id) }}"
                                                        class="text-teal-600 hover:text-teal-800" title="Edit Surat">
                                                        <i class="fas fa-pen"></i>
                                                    </a>
                                                @endcan
                                                @can('surat.out.edit_number')
                                                    <a href="{{ route('admin.letters.out.edit-number', $letter->id) }}"
                                                        class="text-purple-600 hover:text-purple-800" title="Ubah Nomor">
                                                        <i class="fas fa-hashtag"></i>
                                                    </a>
                                                @endcan
                                                @can('surat.out.delete')
                                                    <form action="{{ route('admin.letters.out.destroy', $letter->id) }}"
                                                        method="POST" class="inline"
                                                        data-confirm="Yakin ingin menghapus surat {{ $letter->letter_number ? addslashes($letter->letter_number) : '#' }}? Tindakan ini tidak dapat dibatalkan."
                                                        data-confirm-title="Hapus Surat Keluar"
                                                        data-confirm-label="Ya, Hapus"
                                                        data-confirm-variant="danger">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 hover:text-red-800"
                                                            title="Hapus Surat">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada surat
                                            keluar.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $letters->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
