<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterActivityLog;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test CRUD surat masuk (fase 4).
 *
 * Catatan: kelas ini TIDAK menyentuh `LetterControllerTest`, TIDAK mengubah
 * `LetterInController::store()` dan TIDAK mengubah `LetterOutController`.
 */
class LetterInCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;
    protected Letter $letter;

    protected function setUp(): void
    {
        parent::setUp();

        // Seeder lengkap: membuat permission surat.* (termasuk surat.in.edit &
        // surat.in.delete) dan role superadmin dengan seluruh permission.
        $this->seed(PermissionSeeder::class);

        $this->superadmin = User::factory()->create();
        $this->superadmin->assignRole('superadmin');

        $this->letter = $this->makeIncomingLetter('421.5/123/DISDIK/2026');
    }

    /**
     * Helper membuat surat masuk sederhana (nomor dari pengirim).
     */
    protected function makeIncomingLetter(string $referenceNumber, ?string $subject = null): Letter
    {
        return Letter::create([
            'type' => 'incoming',
            'reference_number' => $referenceNumber,
            'letter_date' => '2026-01-15',
            'sender' => 'Dinas Pendidikan Provinsi',
            'subject' => $subject ?? 'Pemberitahuan Lomba',
            'description' => 'Isi ringkas awal.',
            'status' => 'received',
            'created_by' => $this->superadmin->id,
        ]);
    }

    public function test_superadmin_can_view_edit_incoming_letter_form(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->get(route('admin.letters.in.edit', $this->letter));

        $response->assertStatus(200);
        $response->assertViewIs('admin.letters.in.edit');
        $response->assertSee($this->letter->reference_number);
    }

    public function test_superadmin_can_update_incoming_letter(): void
    {
        $response = $this->actingAs($this->superadmin)
            ->put(route('admin.letters.in.update', $this->letter), [
                'letter_date' => '2026-02-20',
                'sender' => 'Dinas Pendidikan Provinsi Jawa Timur',
                'subject' => 'Pemberitahuan Lomba Diperbarui',
                'description' => 'Isi ringkas yang diperbarui.',
            ]);

        $response->assertRedirect(route('admin.letters.in.show', $this->letter));
        $response->assertSessionHas('success');

        $this->letter->refresh();
        $this->assertSame('Dinas Pendidikan Provinsi Jawa Timur', $this->letter->sender);
        $this->assertSame('Pemberitahuan Lomba Diperbarui', $this->letter->subject);
        $this->assertSame('2026-02-20', $this->letter->letter_date->format('Y-m-d'));

        // Jejak audit tercatat karena ada perubahan nyata.
        $this->assertDatabaseHas('letter_activity_logs', [
            'letter_id' => $this->letter->id,
            'user_id' => $this->superadmin->id,
            'action' => 'updated',
        ]);
    }

    public function test_superadmin_can_delete_incoming_letter(): void
    {
        $letterId = $this->letter->id;

        // Buat satu baris log agar penghapusan cascade terverifikasi.
        LetterActivityLog::create([
            'letter_id' => $letterId,
            'user_id' => $this->superadmin->id,
            'action' => 'created',
            'details' => 'Surat masuk dicatat dari Dinas Pendidikan Provinsi',
        ]);

        $response = $this->actingAs($this->superadmin)
            ->delete(route('admin.letters.in.destroy', $this->letter));

        $response->assertRedirect(route('admin.letters.in.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('letters', ['id' => $letterId]);
        // Log aktivitas terkait juga dibersihkan.
        $this->assertDatabaseMissing('letter_activity_logs', ['letter_id' => $letterId]);
    }

    public function test_update_does_not_change_letter_number(): void
    {
        // Surat masuk biasanya tidak punya `letter_number` (nomor dari pengirim
        // berada di `reference_number`). Pastikan update tidak pernah menyentuhnya
        // bahkan bila request mencoba mengirim nilai `letter_number`.
        $originalReference = $this->letter->reference_number;
        $this->assertNull($this->letter->letter_number);

        $response = $this->actingAs($this->superadmin)
            ->put(route('admin.letters.in.update', $this->letter), [
                'letter_date' => '2026-03-01',
                'sender' => 'Pengirim Baru',
                'subject' => 'Perihal Baru',
                'description' => null,
                'letter_number' => '999/FAKE/2026',
                'reference_number' => '999/FAKE/2026',
            ]);

        $response->assertRedirect(route('admin.letters.in.show', $this->letter));

        $this->letter->refresh();
        // Nomor surat masuk TIDAK berubah (tetap null) dan nomor referensi tetap.
        $this->assertNull($this->letter->letter_number);
        $this->assertSame($originalReference, $this->letter->reference_number);
    }

    public function test_user_without_permission_cannot_update_incoming_letter(): void
    {
        $plainUser = User::factory()->create();
        // Beri akses lihat saja supaya 403 berasal dari izin edit, bukan view.
        $plainUser->givePermissionTo('surat.in.view');

        $response = $this->actingAs($plainUser)
            ->put(route('admin.letters.in.update', $this->letter), [
                'letter_date' => '2026-02-20',
                'sender' => 'Penyusup',
                'subject' => 'Percobaan Tanpa Izin',
                'description' => null,
            ]);

        $response->assertStatus(403);

        $this->letter->refresh();
        $this->assertSame('Dinas Pendidikan Provinsi', $this->letter->sender);
        $this->assertSame('Pemberitahuan Lomba', $this->letter->subject);
    }

    public function test_edit_returns_404_for_outgoing_letter(): void
    {
        $outgoing = Letter::create([
            'type' => 'outgoing',
            'letter_number' => '001/UND/2026',
            'sequence_number' => 1,
            'letter_date' => '2026-01-15',
            'recipient' => 'Orang Tua Siswa',
            'subject' => 'Undangan Rapat',
            'status' => 'draft',
            'created_by' => $this->superadmin->id,
        ]);

        $this->actingAs($this->superadmin)
            ->get(route('admin.letters.in.edit', $outgoing))
            ->assertStatus(404);

        $this->actingAs($this->superadmin)
            ->put(route('admin.letters.in.update', $outgoing), [
                'letter_date' => '2026-02-20',
                'sender' => 'X',
                'subject' => 'Y',
                'description' => null,
            ])
            ->assertStatus(404);

        $this->actingAs($this->superadmin)
            ->delete(route('admin.letters.in.destroy', $outgoing))
            ->assertStatus(404);

        // Surat keluar TIDAK terhapus oleh endpoint surat masuk.
        $this->assertDatabaseHas('letters', ['id' => $outgoing->id]);
    }
}
