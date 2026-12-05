<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit append-only untuk aksi reset counter nomor surat.
 *
 * Model ini TIDAK dipakai untuk mengubah `letters`. Reset hanya menggeser
 * `letter_counters.current_value`; setiap baris di sini mencatat jejak
 * (format, unit, periode, nilai sebelum/sesudah, mode, alasan, pelaku).
 */
class LetterCounterReset extends Model
{
    use HasFactory;

    /**
     * Kolom yang boleh diisi massal.
     */
    protected $fillable = [
        'letter_format_id',
        'scope_unit_code',
        'year',
        'month',
        'previous_value',
        'new_value',
        'mode',
        'reason',
        'user_id',
    ];

    /**
     * Casting tipe data agar konsisten saat dibaca di view/test.
     */
    protected $casts = [
        'letter_format_id' => 'integer',
        'year' => 'integer',
        'month' => 'integer',
        'previous_value' => 'integer',
        'new_value' => 'integer',
        'user_id' => 'integer',
    ];

    /**
     * Pelaku reset.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Format surat yang counternya direset (bisa null bila format dihapus).
     */
    public function letterFormat(): BelongsTo
    {
        return $this->belongsTo(LetterFormat::class, 'letter_format_id');
    }
}
