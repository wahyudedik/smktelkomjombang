<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterActivityLog;
use App\Services\ContentSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

use Illuminate\Routing\Controller as BaseController;

class LetterInController extends BaseController
{
    /**
     * Constructor to apply permission middleware.
     */
    public function __construct()
    {
        // `showFile` = akses file scan ber-otorisasi (R12) — permission lihat surat masuk.
        $this->middleware('permission:surat.in.view')->only(['index', 'show', 'showFile']);
        $this->middleware('permission:surat.in.create')->only(['create', 'store']);

        // Surat Masuk Edit / Delete Permissions (fase 4: CRUD penuh surat masuk)
        $this->middleware('permission:surat.in.edit')->only(['edit', 'update']);
        $this->middleware('permission:surat.in.delete')->only(['destroy']);
    }

    public function index()
    {
        $letters = Letter::where('type', 'incoming')
            ->with('creator')
            ->latest()
            ->paginate(10);

        return view('admin.letters.in.index', compact('letters'));
    }

    public function create()
    {
        return view('admin.letters.in.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'reference_number' => 'required|string|max:255',
            'letter_date' => 'required|date',
            'sender' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        // Sanitize text fields
        $sanitizer = app(ContentSanitizer::class);
        $validated['subject'] = $sanitizer->sanitizeText($validated['subject']);
        if (!empty($validated['description'])) {
            $validated['description'] = $sanitizer->sanitizeSimple($validated['description']);
        }

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('letters/incoming', 'public');
        }

        $letter = Letter::create([
            'type' => 'incoming',
            'reference_number' => $validated['reference_number'],
            'letter_date' => $validated['letter_date'],
            'sender' => $validated['sender'],
            'subject' => $validated['subject'],
            // 'description' => 'nullable' sehingga key ini TIDAK ada di $validated
            // bila field dikosongkan. Gunakan null sebagai default, jangan akses langsung.
            'description' => $validated['description'] ?? null,
            'file_path' => $filePath,
            'created_by' => Auth::id(),
            'status' => 'received'
        ]);

        // Log
        \App\Models\LetterActivityLog::create([
            'letter_id' => $letter->id,
            'user_id' => Auth::id(),
            'action' => 'created',
            'details' => 'Surat masuk dicatat dari ' . $validated['sender']
        ]);

        return redirect()->route('admin.letters.in.index')->with('success', 'Surat masuk berhasil dicatat');
    }

    public function show(Letter $letter)
    {
        if ($letter->type !== 'incoming') abort(404);
        $letter->load('activityLogs.user');
        return view('admin.letters.in.show', compact('letter'));
    }

    /**
     * R12 — Sajikan file scan surat masuk lewat route ber-otorisasi.
     *
     * Menggantikan pola `asset('storage/' . $letter->file_path)` yang dapat diakses
     * tanpa login/permission. Middleware `permission:surat.in.view` dijalankan lebih
     * dulu, lalu file dialirkan dari disk `public`.
     *
     * Risiko residual (sama dengan surat keluar): file lama masih dapat diakses
     * langsung via `/storage/...` selama disk `public` diekspos `storage:link`.
     */
    public function showFile(Letter $letter)
    {
        if ($letter->type !== 'incoming') {
            abort(404);
        }

        if (empty($letter->file_path)) {
            abort(404);
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        if (!$disk->exists($letter->file_path)) {
            abort(404, 'File scan tidak ditemukan di penyimpanan.');
        }

        return $disk->response($letter->file_path);
    }

    /**
     * Form edit field surat masuk.
     *
     * Nomor surat masuk (`reference_number`) berasal dari pengirim sehingga
     * TIDAK dapat diubah dari form ini — dan sistem memang tidak men-generate
     * nomor untuk surat masuk. Field yang dapat diubah: tanggal, pengirim,
     * perihal, dan ringkasan isi.
     */
    public function edit(Letter $letter)
    {
        if ($letter->type !== 'incoming') abort(404);

        return view('admin.letters.in.edit', compact('letter'));
    }

    /**
     * Simpan perubahan surat masuk.
     *
     * `reference_number` dan `letter_number` sengaja TIDAK disentuh di sini.
     * `file_path` juga tidak disentuh — file scan punya alur upload tersendiri.
     */
    public function update(Request $request, Letter $letter)
    {
        if ($letter->type !== 'incoming') abort(404);

        $validated = $request->validate([
            'letter_date' => ['required', 'date'],
            'sender' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $sanitizer = app(ContentSanitizer::class);
        $validated['subject'] = $sanitizer->sanitizeText($validated['subject']);
        if (!empty($validated['description'])) {
            // `description` surat masuk adalah ringkasan teks, sehingga memakai
            // sanitizer sederhana (selaras dengan store()).
            $validated['description'] = $sanitizer->sanitizeSimple($validated['description']);
        }

        // Catat perubahan yang benar-benar terjadi untuk jejak audit.
        $changes = [];
        foreach (['letter_date', 'sender', 'subject', 'description'] as $field) {
            $newValue = $validated[$field] ?? null;
            $oldValue = $field === 'letter_date'
                ? optional($letter->letter_date)->format('Y-m-d')
                : $letter->{$field};

            if ((string) $oldValue !== (string) $newValue) {
                $changes[] = $field;
            }
        }

        DB::transaction(function () use ($letter, $validated, $changes) {
            $letter->update([
                'letter_date' => $validated['letter_date'],
                'sender' => $validated['sender'],
                'subject' => $validated['subject'],
                'description' => $validated['description'] ?? null,
            ]);

            if (!empty($changes)) {
                LetterActivityLog::create([
                    'letter_id' => $letter->id,
                    'user_id' => Auth::id(),
                    'action' => 'updated',
                    'details' => 'Data surat masuk diperbarui (' . implode(', ', $changes) . ').',
                ]);
            }
        });

        return redirect()
            ->route('admin.letters.in.show', $letter)
            ->with('success', 'Data surat masuk berhasil diperbarui.');
    }

    /**
     * Hapus surat masuk.
     *
     * Model `Letter` BELUM memakai SoftDeletes, sehingga dilakukan hard delete
     * dengan pembersihan manual:
     *   - file scan fisik di disk `public`,
     *   - baris `letter_activity_logs` terkait.
     * (FK `letter_activity_logs.letter_id` memakai `cascadeOnDelete`, tetapi
     * penghapusan eksplisit tetap dilakukan agar tetap benar meski FK dimatikan
     * pada sebagian driver/database legacy.)
     */
    public function destroy(Letter $letter)
    {
        if ($letter->type !== 'incoming') abort(404);

        $referenceNumber = $letter->reference_number;

        DB::transaction(function () use ($letter) {
            if ($letter->file_path) {
                Storage::disk('public')->delete($letter->file_path);
            }

            $letter->activityLogs()->delete();
            $letter->delete();
        });

        return redirect()
            ->route('admin.letters.in.index')
            ->with('success', 'Surat masuk ' . ($referenceNumber ?: '#') . ' berhasil dihapus.');
    }
}
