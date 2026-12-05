<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterActivityLog;
use App\Models\LetterFormat;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test CRUD surat keluar (fase 2) + edit nomor surat manual.
 *
 * Catatan: kelas ini TIDAK menyentuh `LetterControllerTest` dan TIDAK mengubah
 * perilaku `store()` / logika penomoran otomatis.
 */
class LetterOutCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;
    protected LetterFormat $format;
    protected Letter $letter;

    protected function setUp(): void
    {
        parent::setUp();

        // Seeder lengkap: membuat permission surat.* (termasuk surat.out.edit_number)
        // dan role superadmin dengan seluruh permission.
        $this->seed(PermissionSeeder::class);

        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');

        $this->format = LetterFormat::create([
            'name' => 'Surat Undangan',
            'description' => 'Format surat undangan',
            'type' => 'out',
            'period_mode' => 'year',
            'counter_scope' => 'global',
            'is_active' => true,
        ]);

        $this->letter = $this->makeOutgoingLetter('001/UND/2026');
    }

    /**
     * Helper membuat surat keluar sederhana.
     */
    protected function makeOutgoingLetter(string $number, ?string $subject = null): Letter
    {
        return Letter::create([
            'type' => 'outgoing',
            'letter_format_id' => $this->format->id,
            'letter_number' => $number,
            'sequence_number' => 1,
            'letter_date' => '2026-01-15',
            'recipient' => 'Orang Tua Siswa',
            'subject' => $subject ?? 'Undangan Rapat',
            'status' => 'draft',
            'created_by' => $this->superadmin->id,
        ]);
    }

    public function test_superadmin_can_edit_outgoing_letter(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get(route('admin.letters.out.edit', $this->letter));

        $response->assertStatus(200);
        $response->assertViewIs('admin.letters.out.edit');
        $response->assertSee($this->letter->letter_number);
    }

    public function test_superadmin_can_update_outgoing_letter(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->put(route('admin.letters.out.update', $this->letter), [
                'letter_date' => '2026-02-20',
                'recipient' => 'Kepala Dinas Pendidikan',
                'subject' => 'Undangan Rapat Koordinasi',
                'description' => 'Isi ringkas yang diperbarui.',
            ]);

        $response->assertRedirect(route('admin.letters.out.show', $this->letter));
        $response->assertSessionHas('success');

        $this->letter->refresh();
        $this->assertSame('Kepala Dinas Pendidikan', $this->letter->recipient);
        $this->assertSame('Undangan Rapat Koordinasi', $this->letter->subject);
        $this->assertSame('2026-02-20', $this->letter->letter_date->format('Y-m-d'));

        // Nomor surat TIDAK boleh berubah lewat endpoint update().
        $this->assertSame('001/UND/2026', $this->letter->letter_number);
        $this->assertFalse((bool) $this->letter->is_number_manual);
    }

    public function test_superadmin_can_delete_outgoing_letter(): void
    {
        $letterId = $this->letter->id;

        $response = $this->actingAs($this->superadmin)
            ->delete(route('admin.letters.out.destroy', $this->letter));

        $response->assertRedirect(route('admin.letters.out.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('letters', ['id' => $letterId]);
        // Log aktivitas terkait juga dibersihkan.
        $this->assertDatabaseMissing('letter_activity_logs', ['letter_id' => $letterId]);
    }

    public function test_superadmin_can_edit_letter_number(): void
    {
        $oldNumber = $this->letter->letter_number;

        $response = $this->actingAs($this->superadmin)
            ->put(route('admin.letters.out.update-number', $this->letter), [
                'letter_number' => '005/SK/SMK-IG/XII/2026',
                'reason' => 'Koreksi penomoran',
            ]);

        $response->assertRedirect(route('admin.letters.out.show', $this->letter));
        $response->assertSessionHas('success');

        $this->letter->refresh();
        $this->assertSame('005/SK/SMK-IG/XII/2026', $this->letter->letter_number);
        $this->assertTrue((bool) $this->letter->is_number_manual);
        $this->assertSame($oldNumber, $this->letter->original_letter_number);

        $this->assertDatabaseHas('letter_activity_logs', [
            'letter_id' => $this->letter->id,
            'user_id' => $this->superadmin->id,
            'action' => 'number_edited',
        ]);

        $log = LetterActivityLog::where('letter_id', $this->letter->id)
            ->where('action', 'number_edited')
            ->first();

        $this->assertNotNull($log);
        $this->assertStringContainsString($oldNumber, $log->details);
        $this->assertStringContainsString('005/SK/SMK-IG/XII/2026', $log->details);
        $this->assertStringContainsString('Koreksi penomoran', $log->details);

        // View show harus tetap render dan menampilkan penanda nomor manual + nomor asli.
        $this->actingAs($this->superadmin)
            ->get(route('admin.letters.out.show', $this->letter))
            ->assertStatus(200)
            ->assertSee('Manual')
            ->assertSee($oldNumber);
    }

    public function test_letter_number_must_be_unique(): void
    {
        // Surat lain memakai nomor yang akan dipakai untuk menimpa.
        $other = $this->makeOutgoingLetter('002/UND/2026', 'Surat Lain');

        $response = $this->actingAs($this->superadmin)
            ->from(route('admin.letters.out.edit-number', $this->letter))
            ->put(route('admin.letters.out.update-number', $this->letter), [
                'letter_number' => $other->letter_number,
            ]);

        $response->assertSessionHasErrors(['letter_number']);

        $this->letter->refresh();
        $this->assertSame('001/UND/2026', $this->letter->letter_number);
        $this->assertFalse((bool) $this->letter->is_number_manual);
    }

    public function test_user_without_permission_cannot_edit_letter_number(): void
    {
        $plainUser = User::factory()->create();
        // Beri akses lihat saja supaya bukan 403 karena izin view, tetapi tetap
        // tidak punya `surat.out.edit_number`.
        $plainUser->givePermissionTo('surat.out.view');

        $response = $this->actingAs($plainUser)
            ->get(route('admin.letters.out.edit-number', $this->letter));

        $response->assertStatus(403);

        $response2 = $this->actingAs($plainUser)
            ->put(route('admin.letters.out.update-number', $this->letter), [
                'letter_number' => '999/SK/2026',
            ]);

        $response2->assertStatus(403);

        $this->letter->refresh();
        $this->assertSame('001/UND/2026', $this->letter->letter_number);
    }

    public function test_edit_number_page_renders(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get(route('admin.letters.out.edit-number', $this->letter));

        $response->assertStatus(200);
        $response->assertViewIs('admin.letters.out.edit-number');
        $response->assertSee($this->letter->letter_number);
    }
}
