<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel audit untuk setiap aksi RESET counter nomor surat (Fase 3 / Fase 5 plan).
 *
 * Prinsip keamanan: tabel ini bersifat APPEND-ONLY. Reset hanya menggeser
 * `letter_counters.current_value`; tabel `letters` TIDAK pernah disentuh sehingga
 * nomor yang sudah terbit tetap utuh. Setiap baris di sini mendokumentasikan
 * "counter mana, periode mana, dari nilai berapa ke nilai berapa, oleh siapa, alasannya apa".
 *
 * Catatan nama kolom: mengikuti skema nyata `letter_counters`
 * (`letter_format_id`, `scope_unit_code`, `year`, `month`, `current_value`).
 * `scope_unit_code` ikut dicatat agar reset pada format ber-`counter_scope = unit`
 * dapat diaudit per unit (tanpa kolom ini dua unit dengan periode sama akan
 * menghasilkan baris audit yang tidak bisa dibedakan).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('letter_counter_resets')) {
            return;
        }

        Schema::create('letter_counter_resets', function (Blueprint $table) {
            $table->id();

            // Nullable: reset mode `manual` bisa mencakup semua format sekaligus,
            // dan baris audit tetap dibuat bila format dihapus di kemudian hari.
            $table->foreignId('letter_format_id')
                ->nullable()
                ->constrained('letter_formats')
                ->nullOnDelete();

            // Null untuk counter global; berisi kode unit untuk counter per unit.
            $table->string('scope_unit_code')->nullable();

            $table->integer('year')->nullable();
            $table->integer('month')->nullable();

            // Nilai `letter_counters.current_value` sebelum & sesudah reset.
            $table->integer('previous_value')->default(0);
            $table->integer('new_value')->default(0);

            // 'year' | 'month' | 'manual'
            $table->string('mode', 20);

            $table->string('reason', 255)->nullable();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Mempercepat filter riwayat reset per periode di halaman setting.
            $table->index(['year', 'month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_counter_resets');
    }
};
