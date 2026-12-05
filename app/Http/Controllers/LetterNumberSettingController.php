<?php

namespace App\Http\Controllers;

use App\Models\LetterCounterReset;
use App\Models\LetterFormat;
use App\Services\Letter\LetterNumberingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

use Illuminate\Routing\Controller as BaseController;

/**
 * Setting & reset nomor surat (Fase 3).
 *
 * Semua method dilindungi `permission:surat.settings` (superadmin saja per seeder;
 * permission ini sengaja TIDAK diberikan ke role `admin`).
 *
 * Controller ini tidak menyentuh `LetterOutController::store()` maupun tabel `letters`.
 */
class LetterNumberSettingController extends BaseController
{
    /**
     * Service penomoran (read-only preview + reset counter).
     */
    private LetterNumberingService $numberingService;

    public function __construct(LetterNumberingService $numberingService)
    {
        $this->numberingService = $numberingService;

        $this->middleware('permission:surat.settings');
    }

    /**
     * Halaman utama setting nomor surat:
     * format + segmen, counter aktif, preview nomor berikutnya, riwayat reset.
     */
    public function index(): View
    {
        $formats = LetterFormat::with(['segments' => fn ($q) => $q->orderBy('order')])
            ->orderBy('name')
            ->get();

        // Preview nomor berikutnya per format (read-only, tidak menaikkan counter).
        $previews = $formats->mapWithKeys(function (LetterFormat $format) {
            return [$format->id => $this->numberingService->previewForFormat($format)];
        });

        $counters = $this->numberingService->currentCounters();

        $resets = LetterCounterReset::with(['letterFormat', 'user'])
            ->latest()
            ->paginate(20);

        return view('admin.letters.settings.index', [
            'formats' => $formats,
            'previews' => $previews,
            'counters' => $counters,
            'resets' => $resets,
        ]);
    }

    /**
     * Form reset counter nomor surat.
     */
    public function resetForm(): View
    {
        $formats = LetterFormat::with(['segments' => fn ($q) => $q->orderBy('order')])
            ->orderBy('name')
            ->get();

        return view('admin.letters.settings.reset', compact('formats'));
    }

    /**
     * Eksekusi reset counter.
     *
     * Konfirmasi literal `RESET` wajib agar tidak ada reset keliru.
     */
    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // R10: `all` = reset SEMUA counter lintas tahun/bulan. `manual` dipertahankan
            // sebagai alias lama agar link/form lama tidak rusak.
            'mode' => ['required', 'in:year,month,all,manual'],
            'year' => ['required_if:mode,year,month', 'nullable', 'integer', 'between:2000,2100'],
            'month' => ['required_if:mode,month', 'nullable', 'integer', 'between:1,12'],
            'reason' => ['required', 'string', 'max:255'],
            'confirmation' => ['required', 'string', 'in:RESET'],
            'letter_format_id' => ['nullable', 'integer', 'exists:letter_formats,id'],
        ], [
            'confirmation.in' => 'Ketik persis RESET (huruf kapital) untuk mengonfirmasi.',
        ]);

        $mode = $validated['mode'];
        $year = $validated['year'] ?? null;
        $month = $validated['month'] ?? null;

        // Normalisasi periode sesuai mode.
        if ($mode === 'all' || $mode === 'manual') {
            $year = null;
            $month = null;
        } elseif ($mode === 'year') {
            $month = null;
        }

        $audits = $this->numberingService->resetCounter(
            $mode,
            $year !== null ? (int) $year : null,
            $month !== null ? (int) $month : null,
            $validated['reason'],
            isset($validated['letter_format_id']) ? (int) $validated['letter_format_id'] : null,
            (int) Auth::id()
        );

        $count = $audits->count();

        if ($count === 0) {
            return redirect()
                ->route('admin.letters.settings.index')
                ->with('warning', 'Tidak ada counter yang cocok dengan periode/format yang dipilih — tidak ada yang direset.');
        }

        return redirect()
            ->route('admin.letters.settings.index')
            ->with('success', "Reset berhasil. {$count} counter nomor surat digeser ke 0. Nomor surat yang sudah terbit TIDAK berubah.");
    }
}
