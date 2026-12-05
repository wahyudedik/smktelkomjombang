<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\LetterFormat;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Test akses berkas scan surat (R12).
 *
 * Tujuan: memastikan berkas TIDAK lagi disajikan lewat `asset('storage/...')`
 * (tanpa otorisasi), melainkan lewat route ber-guard `admin.letters.{out,in}.file`
 * yang memeriksa permission `surat.out.view` / `surat.in.view`.
 */
class LetterFileAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;
    protected LetterFormat $format;

    protected function setUp(): void
    {
        parent::setUp();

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
    }

    protected function makeLetter(string $type, ?string $number, ?string $filePath): Letter
    {
        return Letter::create([
            'type' => $type,
            'letter_format_id' => $this->format->id,
            'letter_number' => $number,
            'sequence_number' => $type === 'outgoing' ? 1 : null,
            'reference_number' => $type === 'incoming' ? ($number ?? 'REF/001') : null,
            'letter_date' => '2026-01-15',
            'recipient' => 'Orang Tua Siswa',
            'subject' => 'Undangan Rapat',
            'status' => 'draft',
            'file_path' => $filePath,
            'created_by' => $this->superadmin->id,
        ]);
    }

    public function test_outgoing_file_route_serves_existing_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('letters/scan-out.pdf', 'PDF-CONTENT');

        $letter = $this->makeLetter('outgoing', '001/UND/2026', 'letters/scan-out.pdf');

        $response = $this->actingAs($this->superadmin)
            ->get(route('admin.letters.out.file', $letter));

        $response->assertStatus(200);
        $this->assertSame('PDF-CONTENT', $response->streamedContent());
    }

    public function test_outgoing_file_route_404_when_file_missing_on_disk(): void
    {
        Storage::fake('public');

        $letter = $this->makeLetter('outgoing', '002/UND/2026', 'letters/hilang.pdf');

        $this->actingAs($this->superadmin)
            ->get(route('admin.letters.out.file', $letter))
            ->assertStatus(404);
    }

    public function test_outgoing_file_route_404_when_file_path_empty(): void
    {
        Storage::fake('public');

        $letter = $this->makeLetter('outgoing', '003/UND/2026', null);

        $this->actingAs($this->superadmin)
            ->get(route('admin.letters.out.file', $letter))
            ->assertStatus(404);
    }

    public function test_outgoing_file_route_404_for_incoming_letter(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('letters/scan-in.pdf', 'X');

        $letter = $this->makeLetter('incoming', null, 'letters/scan-in.pdf');

        $this->actingAs($this->superadmin)
            ->get(route('admin.letters.out.file', $letter))
            ->assertStatus(404);
    }

    public function test_incoming_file_route_serves_existing_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('letters/scan-in.pdf', 'PDF-IN');

        $letter = $this->makeLetter('incoming', null, 'letters/scan-in.pdf');

        $response = $this->actingAs($this->superadmin)
            ->get(route('admin.letters.in.file', $letter));

        $response->assertStatus(200);
        $this->assertSame('PDF-IN', $response->streamedContent());
    }

    public function test_incoming_file_route_404_for_outgoing_letter(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('letters/scan-out2.pdf', 'X');

        $letter = $this->makeLetter('outgoing', '004/UND/2026', 'letters/scan-out2.pdf');

        $this->actingAs($this->superadmin)
            ->get(route('admin.letters.in.file', $letter))
            ->assertStatus(404);
    }

    public function test_guest_cannot_access_letter_file_routes(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('letters/scan-out3.pdf', 'X');

        $letter = $this->makeLetter('outgoing', '005/UND/2026', 'letters/scan-out3.pdf');

        $this->get(route('admin.letters.out.file', $letter))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_letter_permission_cannot_access_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('letters/scan-out4.pdf', 'X');

        $letter = $this->makeLetter('outgoing', '006/UND/2026', 'letters/scan-out4.pdf');

        // User tanpa role & tanpa permission apa pun: gate harus menolak (fail-closed).
        $plain = User::factory()->create();

        $this->assertCount(0, $plain->roles);
        $this->assertFalse($plain->hasAnyPermission(['surat.out.view', 'surat.in.view']));

        $this->actingAs($plain)
            ->get(route('admin.letters.out.file', $letter))
            ->assertStatus(403);

        $this->actingAs($plain)
            ->get(route('admin.letters.in.file', $letter))
            ->assertStatus(403);
    }
}
