<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\LetterActivityLog;
use App\Models\LetterFormat;
use App\Models\LetterCounter;
use App\Services\ContentSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

use Illuminate\Routing\Controller as BaseController;

class LetterOutController extends BaseController
{
    /**
     * Constructor to apply permission middleware.
     */
    public function __construct()
    {
        // Surat View Permissions (termasuk akses file scan ber-otorisasi — R12)
        $this->middleware('permission:surat.out.view')->only(['index', 'show', 'showFile']);

        // Surat Create/Upload Permissions
        $this->middleware('permission:surat.out.create')->only(['create', 'store']);
        $this->middleware('permission:surat.out.upload')->only(['upload', 'processUpload']);

        // Surat Print Permissions
        $this->middleware('permission:surat.out.print')->only(['print']);

        // Surat Edit / Delete Permissions (fase 2: CRUD penuh surat keluar)
        $this->middleware('permission:surat.out.edit')->only(['edit', 'update']);
        $this->middleware('permission:surat.out.delete')->only(['destroy']);

        // Edit nomor surat yang sudah di-generate (permission terpisah & lebih ketat)
        $this->middleware('permission:surat.out.edit_number')->only(['editNumber', 'updateNumber']);
    }

    public function index()
    {
        $letters = Letter::where('type', 'outgoing')
            ->with(['creator', 'format'])
            ->latest()
            ->paginate(10);

        return view('admin.letters.out.index', compact('letters'));
    }

    public function create()
    {
        $formats = LetterFormat::where('is_active', true)->get();
        return view('admin.letters.out.create', compact('formats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'letter_format_id' => 'required|exists:letter_formats,id',
            'letter_date' => 'required|date',
            'recipient' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        // Sanitize text fields
        $sanitizer = app(ContentSanitizer::class);
        $validated['subject'] = $sanitizer->sanitizeText($validated['subject']);
        if (!empty($validated['description'])) {
            $validated['description'] = $sanitizer->sanitizeSimple($validated['description']);
        }

        // 0. BLOCKING LOGIC: Check if previous letter of this format/scope has a file uploaded
        $format = LetterFormat::findOrFail($validated['letter_format_id']);
        $user = Auth::user();

        $scopeUnitCode = null;
        if ($format->counter_scope === 'unit') {
            if (!$user->unit_code) {
                return back()->withErrors(['error' => "Format ini memerlukan Unit Code pada user anda."]);
            }
            $scopeUnitCode = $user->unit_code;
        }

        // Find the latest letter for this context to check if it is completed
        // Context matches the counter logic: Same Format + Same Year + Same Scope
        $year = date('Y', strtotime($validated['letter_date']));
        // Note: strict sequential check usually implies simply "the last letter created by this system for this scope"

        $lastLetterQuery = Letter::where('type', 'outgoing')
            ->where('letter_format_id', $format->id);

        // R10: `period_mode = 'all'` tidak memfilter tahun — counter berjalan terus lintas
        // tahun, sehingga pengecekan "surat terakhir" juga harus lintas tahun.
        if ($format->period_mode !== 'all') {
            $lastLetterQuery->whereYear('letter_date', $year);
        }

        if ($scopeUnitCode) {
            // If unit scoped, we only care about letters from this unit?
            // The counter is unit scoped, so the sequence is unit scoped.
            // We should check the last letter generated for this unit.
            // Since we don't store unit_code on letter directly, we check creator's unit or infer from counter logic.
            // However, simpler is: if counter_scope is unit, we check letters created by users of that unit?
            // Or more robustly, we rely on the sequence number.
            // Let's assume for now we check the latest letter created by THIS user (or users in same unit) for this format.
            $lastLetterQuery->whereHas('creator', function ($q) use ($scopeUnitCode) {
                $q->where('unit_code', $scopeUnitCode);
            });
        }

        $lastLetter = $lastLetterQuery->latest('sequence_number')->first();

        if ($lastLetter && !$lastLetter->file_path) {
            return back()->withErrors(['error' => "Surat terakhir (No: {$lastLetter->letter_number}) belum di-upload scan-nya. Harap selesaikan surat tersebut sebelum membuat nomor baru."]);
        }

        DB::transaction(function () use ($validated, $format, $user, $year, $scopeUnitCode) {
            // 1. Determine Counter
            $month = date('n', strtotime($validated['letter_date']));

            // Find or Create Counter
            //
            // R10: hanya `month` yang memfilter tahun+bulan, `year` memfilter tahun, dan
            // `all` tidak memfilter periode sama sekali (satu counter lintas tahun).
            $query = LetterCounter::where('letter_format_id', $format->id)
                ->where('scope_unit_code', $scopeUnitCode);

            if ($format->period_mode === 'month') {
                $query->where('year', $year)->where('month', $month);
            } elseif ($format->period_mode !== 'all') {
                $query->where('year', $year);
            }

            $counter = $query->lockForUpdate()->orderByDesc('id')->first();

            if (!$counter) {
                $counter = LetterCounter::create([
                    'letter_format_id' => $format->id,
                    'year' => $year,
                    'month' => $format->period_mode === 'month' ? $month : null,
                    'scope_unit_code' => $scopeUnitCode,
                    'current_value' => 0
                ]);
            }

            $sequence = $counter->current_value + 1;
            $counter->update(['current_value' => $sequence]);

            // 2. Generate Number using Segments
            $number = '';
            $segments = $format->segments()->orderBy('order')->get();

            foreach ($segments as $segment) {
                switch ($segment->type) {
                    case 'sequence':
                        $number .= str_pad($sequence, $segment->padding ?? 1, '0', STR_PAD_LEFT);
                        break;
                    case 'text':
                        $number .= $segment->value;
                        break;
                    case 'unit_code':
                        $number .= $user->unit_code ?? 'GEN';
                        break;
                    case 'month_roman':
                        $number .= $this->intToRoman($month);
                        break;
                    case 'month_number':
                        $number .= str_pad($month, 2, '0', STR_PAD_LEFT);
                        break;
                    case 'year':
                        $number .= $year;
                        break;
                    case 'year_roman':
                        $number .= $this->intToRoman($year);
                        break;
                    case 'day':
                        $number .= date('d', strtotime($validated['letter_date']));
                        break;
                }
            }

            // 3. Create Letter
            $letter = Letter::create([
                'type' => 'outgoing',
                'letter_format_id' => $format->id,
                'letter_number' => $number,
                'sequence_number' => $sequence,
                'letter_date' => $validated['letter_date'],
                'recipient' => $validated['recipient'],
                'subject' => $validated['subject'],
                // 'description' => 'nullable' sehingga key ini TIDAK ada di $validated
                // bila field dikosongkan. Gunakan null sebagai default.
                'description' => $validated['description'] ?? null,
                'created_by' => $user->id,
                'status' => 'draft' // Changed to draft until uploaded
            ]);

            // Log
            \App\Models\LetterActivityLog::create([
                'letter_id' => $letter->id,
                'user_id' => $user->id,
                'action' => 'created',
                'details' => 'Draft surat keluar dibuat dengan nomor ' . $number
            ]);
        });

        return redirect()->route('admin.letters.out.index')->with('success', 'Draft surat berhasil dibuat. Silakan cetak, scan, lalu upload untuk menyelesaikan.');
    }

    public function show(Letter $letter)
    {
        if ($letter->type !== 'outgoing') abort(404);
        $letter->load('activityLogs.user');
        return view('admin.letters.out.show', compact('letter'));
    }

    /**
     * R12 — Sajikan file scan surat keluar lewat route ber-otorisasi.
     *
     * Sebelumnya view memakai `asset('storage/' . $letter->file_path)`, sehingga
     * siapa pun yang tahu URL `/storage/letters/...` dapat mengunduh dokumen tanpa
     * login/permission. Endpoint ini memaksa middleware `permission:surat.out.view`
     * sebelum file dialirkan dari disk `public`.
     *
     * Catatan risiko residual: file lama tetap dapat diakses langsung via
     * `/storage/...` selama disk `public` diekspos `storage:link`. Mitigasi
     * menyeluruh (pindah disk ke `local` + streaming) sengaja TIDAK dilakukan
     * pada fase ini agar tidak memutus tautan lama.
     */
    public function showFile(Letter $letter)
    {
        if ($letter->type !== 'outgoing') {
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
     * Form edit field NON-NOMOR surat keluar.
     *
     * Nomor surat sengaja TIDAK dapat diubah dari sini — nomor punya endpoint
     * terpisah (`editNumber`/`updateNumber`) dengan permission lebih ketat agar
     * setiap perubahan nomor tercatat sebagai aksi audit tersendiri.
     *
     * Keputusan konservatif: edit diizinkan untuk semua status, tetapi view
     * menampilkan peringatan bila surat sudah bukan `draft`.
     */
    public function edit(Letter $letter)
    {
        if ($letter->type !== 'outgoing') abort(404);

        return view('admin.letters.out.edit', compact('letter'));
    }

    /**
     * Simpan perubahan field NON-NOMOR (tanggal, kepada, perihal, isi).
     *
     * `letter_number` TIDAK disentuh di sini — lihat `updateNumber()`.
     */
    public function update(Request $request, Letter $letter)
    {
        if ($letter->type !== 'outgoing') abort(404);

        $validated = $request->validate([
            'letter_date' => ['required', 'date'],
            'recipient' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $sanitizer = app(ContentSanitizer::class);
        $validated['subject'] = $sanitizer->sanitizeText($validated['subject']);
        if (!empty($validated['description'])) {
            // `description` di form surat keluar adalah teks ringkas / keterangan,
            // sehingga memakai sanitizer sederhana (selaras dengan store()).
            $validated['description'] = $sanitizer->sanitizeSimple($validated['description']);
        }

        // Catat perubahan yang benar-benar terjadi untuk jejak audit.
        $changes = [];
        foreach (['letter_date', 'recipient', 'subject', 'description'] as $field) {
            $newValue = $validated[$field] ?? null;
            $oldValue = $field === 'letter_date'
                ? optional($letter->letter_date)->format('Y-m-d')
                : $letter->{$field};

            if ((string) $oldValue !== (string) $newValue) {
                $changes[] = $field;
            }
        }

        $letter->update([
            'letter_date' => $validated['letter_date'],
            'recipient' => $validated['recipient'],
            'subject' => $validated['subject'],
            'description' => $validated['description'] ?? null,
        ]);

        if (!empty($changes)) {
            LetterActivityLog::create([
                'letter_id' => $letter->id,
                'user_id' => Auth::id(),
                'action' => 'updated',
                'details' => 'Data surat diperbarui (' . implode(', ', $changes) . ').',
            ]);
        }

        return redirect()
            ->route('admin.letters.out.show', $letter)
            ->with('success', 'Data surat berhasil diperbarui.');
    }

    /**
     * Hapus surat keluar.
     *
     * Model `Letter` BELUM memakai SoftDeletes dan fase ini sengaja tidak
     * menambahkannya. Karena itu dilakukan hard delete dengan pembersihan manual:
     *   - file scan fisik di disk `public`,
     *   - baris `letter_activity_logs` terkait.
     * (FK `letter_activity_logs.letter_id` memakai `cascadeOnDelete`, tetapi
     * penghapusan eksplisit tetap dilakukan agar tetap benar meski FK dimatikan
     * pada sebagian driver/database legacy.)
     */
    public function destroy(Letter $letter)
    {
        if ($letter->type !== 'outgoing') abort(404);

        $letterNumber = $letter->letter_number;

        DB::transaction(function () use ($letter) {
            if ($letter->file_path) {
                Storage::disk('public')->delete($letter->file_path);
            }

            $letter->activityLogs()->delete();
            $letter->delete();
        });

        return redirect()
            ->route('admin.letters.out.index')
            ->with('success', 'Surat keluar ' . ($letterNumber ?: '#') . ' berhasil dihapus.');
    }

    /**
     * Form khusus untuk mengubah nomor surat yang sudah di-generate otomatis.
     */
    public function editNumber(Letter $letter)
    {
        if ($letter->type !== 'outgoing') abort(404);

        return view('admin.letters.out.edit-number', compact('letter'));
    }

    /**
     * Perbarui nomor surat secara manual.
     *
     * Aturan penting:
     *   - `original_letter_number` hanya diisi SEKALI (jejak audit pertama).
     *   - `sequence_number` TIDAK diubah — nilainya milik counter dan dipakai
     *     guard "surat terakhir wajib di-upload" di store().
     *   - Validasi unik memakai Rule::unique (bukan raw SQL) dan di-scope ke
     *     `type` yang sama agar surat masuk tidak ikut dianggap bentrok.
     */
    public function updateNumber(Request $request, Letter $letter)
    {
        if ($letter->type !== 'outgoing') abort(404);

        $validated = $request->validate([
            'letter_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('letters', 'letter_number')
                    ->ignore($letter->id)
                    ->where(fn ($query) => $query->where('type', $letter->type)),
            ],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $newNumber = trim($validated['letter_number']);
        $oldNumber = $letter->letter_number;
        $reason = trim((string) ($validated['reason'] ?? ''));

        DB::transaction(function () use ($letter, $newNumber, $oldNumber, $reason) {
            $data = [
                'letter_number' => $newNumber,
                'is_number_manual' => true,
            ];

            // Simpan nomor asli HANYA bila belum pernah disimpan, agar audit
            // pertama tidak tertimpa pada perubahan nomor berikutnya.
            if (empty($letter->original_letter_number)) {
                $data['original_letter_number'] = $oldNumber;
            }

            // `forceFill()` dipakai karena `is_number_manual` &
            // `original_letter_number` sengaja tidak berada di `$fillable`
            // model Letter (model di luar lingkup perubahan fase ini).
            $letter->forceFill($data)->save();

            LetterActivityLog::create([
                'letter_id' => $letter->id,
                'user_id' => Auth::id(),
                'action' => 'number_edited',
                'details' => 'Nomor surat diubah dari "' . ($oldNumber ?: '-') . '" menjadi "' . $newNumber . '"'
                    . ($reason !== '' ? '. Alasan: ' . $reason : '.')
                    . ' (oleh user #' . Auth::id() . ')',
            ]);
        });

        return redirect()
            ->route('admin.letters.out.show', $letter)
            ->with('success', 'Nomor surat berhasil diperbarui menjadi ' . $newNumber . '.');
    }

    public function print(Letter $letter)
    {
        if ($letter->type !== 'outgoing') abort(404);

        $pdf = Pdf::loadView('admin.letters.out.pdf', compact('letter'));
        return $pdf->stream('Surat-' . str_replace('/', '-', $letter->letter_number) . '.pdf');
    }

    // Show Upload Form
    public function upload(Letter $letter)
    {
        if ($letter->type !== 'outgoing') abort(404);
        // Ensure user has permission or is creator? For now let admin/creator do it.
        return view('admin.letters.out.upload', compact('letter'));
    }

    // Process Upload
    public function processUpload(Request $request, Letter $letter)
    {
        if ($letter->type !== 'outgoing') abort(404);

        $request->validate([
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // Max 5MB
        ]);

        if ($request->hasFile('file')) {
            // Delete old file if exists
            if ($letter->file_path) {
                Storage::disk('public')->delete($letter->file_path);
            }

            $path = $request->file('file')->store('letters/outgoing', 'public');

            $letter->update([
                'file_path' => $path,
                'status' => 'sent' // Mark as complete/sent
            ]);

            // Log
            \App\Models\LetterActivityLog::create([
                'letter_id' => $letter->id,
                'user_id' => Auth::id(),
                'action' => 'uploaded',
                'details' => 'File scan diupload. Status diubah menjadi Sent.'
            ]);

            return redirect()->route('admin.letters.out.index')->with('success', 'File scan berhasil diupload.');
        }

        return back()->withErrors(['file' => 'Gagal mengupload file.']);
    }

    private function intToRoman($number)
    {
        $map = [
            'M' => 1000,
            'CM' => 900,
            'D' => 500,
            'CD' => 400,
            'C' => 100,
            'XC' => 90,
            'L' => 50,
            'XL' => 40,
            'X' => 10,
            'IX' => 9,
            'V' => 5,
            'IV' => 4,
            'I' => 1
        ];
        $returnValue = '';
        while ($number > 0) {
            foreach ($map as $roman => $int) {
                if ($number >= $int) {
                    $number -= $int;
                    $returnValue .= $roman;
                    break;
                }
            }
        }
        return $returnValue;
    }
}
