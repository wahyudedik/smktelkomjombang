<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan dukungan "edit nomor surat manual" pada tabel `letters`.
 *
 * - `is_number_manual`      : penanda nomor diubah manual (agar tidak dianggap hasil generate).
 * - `original_letter_number`: nomor hasil generate otomatis SEBELUM diedit manual (jejak audit,
 *                             hanya diisi sekali — perubahan berikutnya tidak menimpa).
 * - index `letters_letter_number_index`: mempercepat pengecekan duplikat di level aplikasi
 *                             (`Rule::unique(...)->ignore($id)`). Index TIDAK unik karena
 *                             tabel `letters` menampung surat masuk (yang memakai
 *                             `reference_number`, `letter_number` = NULL) dan surat keluar;
 *                             unique parsial tidak didukung MySQL lama.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            if (!Schema::hasColumn('letters', 'is_number_manual')) {
                $table->boolean('is_number_manual')->default(false)->after('letter_number');
            }

            if (!Schema::hasColumn('letters', 'original_letter_number')) {
                $table->string('original_letter_number')->nullable()->after('is_number_manual');
            }
        });

        // Index biasa (bukan unik) pada letter_number — dipakai untuk lookup duplikat.
        if (!Schema::hasIndex('letters', 'letters_letter_number_index')) {
            Schema::table('letters', function (Blueprint $table) {
                $table->index('letter_number');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('letters', 'letters_letter_number_index')) {
            Schema::table('letters', function (Blueprint $table) {
                $table->dropIndex(['letter_number']);
            });
        }

        Schema::table('letters', function (Blueprint $table) {
            if (Schema::hasColumn('letters', 'original_letter_number')) {
                $table->dropColumn('original_letter_number');
            }

            if (Schema::hasColumn('letters', 'is_number_manual')) {
                $table->dropColumn('is_number_manual');
            }
        });
    }
};
