<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PageControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
        ]);
        $adminRole = $this->getOrCreateRole('admin');
        $this->admin->syncRoles([$adminRole]);
    }

    /** @test */
    public function admin_can_view_pages_index(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.pages.index'));

        $response->assertStatus(200);
        $response->assertViewIs('pages.admin');
    }

    /** @test */
    public function admin_can_view_create_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.pages.create'));

        $response->assertStatus(200);
        $response->assertViewIs('pages.create');
    }

    /** @test */
    public function admin_can_store_page(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.pages.store'), [
            'title' => 'Tentang Kami',
            'content' => '<p>Ini adalah halaman tentang kami</p>',
            'template' => 'about',
            'status' => 'draft',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pages', [
            'title' => 'Tentang Kami',
            'slug' => 'tentang-kami',
            'status' => 'draft',
        ]);
    }

    /** @test */
    public function admin_can_store_published_page(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.pages.store'), [
            'title' => 'Berita Terbaru',
            'content' => '<p>Konten berita</p>',
            'template' => 'blog',
            'status' => 'published',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pages', [
            'title' => 'Berita Terbaru',
            'status' => 'published',
        ]);
    }

    /** @test */
    public function admin_can_view_page(): void
    {
        // Admin biasa TIDAK boleh melihat page draft (PageController::show hanya
        // mengizinkan superadmin untuk draft), jadi page dibuat published agar
        // request benar-benar sampai ke pengecekan view.
        $page = Page::factory()->create([
            'title' => 'Detail Page',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.pages.show', $page));

        $response->assertStatus(200);
        $response->assertViewIs('pages.show');
    }

    /** @test */
    public function admin_can_view_edit_form(): void
    {
        $page = Page::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.pages.edit', $page));

        $response->assertStatus(200);
        $response->assertViewIs('pages.edit');
    }

    /** @test */
    public function admin_can_update_page(): void
    {
        $page = Page::factory()->create(['title' => 'Old Title']);

        $response = $this->actingAs($this->admin)->put(route('admin.pages.update', $page), [
            'title' => 'New Title',
            'content' => '<p>Updated content</p>',
            'template' => 'default',
            'status' => 'published',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pages', ['id' => $page->id, 'title' => 'New Title']);
    }

    /** @test */
    public function admin_can_delete_page(): void
    {
        $page = Page::factory()->create();

        $response = $this->actingAs($this->admin)->delete(route('admin.pages.destroy', $page));

        $response->assertRedirect();
        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
    }

    /** @test */
    public function admin_can_publish_page(): void
    {
        $page = Page::factory()->create(['status' => 'draft']);

        $response = $this->actingAs($this->admin)->post(route('admin.pages.publish', $page));

        $response->assertRedirect();
        $this->assertDatabaseHas('pages', ['id' => $page->id, 'status' => 'published']);
    }

    /** @test */
    public function admin_can_unpublish_page(): void
    {
        $page = Page::factory()->create(['status' => 'published']);

        $response = $this->actingAs($this->admin)->post(route('admin.pages.unpublish', $page));

        $response->assertRedirect();
        $this->assertDatabaseHas('pages', ['id' => $page->id, 'status' => 'draft']);
    }

    /** @test */
    public function admin_can_duplicate_page(): void
    {
        $page = Page::factory()->create(['title' => 'Original Page', 'content' => '<p>Content</p>']);

        $response = $this->actingAs($this->admin)->post(route('admin.pages.duplicate', $page));

        $response->assertRedirect();

        // PageController::duplicate() memberi suffix " (Copy)" pada title dan
        // menghasilkan page baru berstatus draft. Total page = 2, title asli tetap 1.
        $this->assertEquals(2, Page::count());
        $this->assertEquals(1, Page::where('title', 'Original Page')->count());
        $this->assertEquals(1, Page::where('title', 'Original Page (Copy)')->count());
        $this->assertDatabaseHas('pages', [
            'title' => 'Original Page (Copy)',
            'status' => 'draft',
        ]);
    }

    /** @test */
    public function store_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.pages.store'), []);

        $response->assertSessionHasErrors(['title', 'content', 'template', 'status']);
    }

    /** @test */
    public function public_can_view_published_pages(): void
    {
        $page = Page::factory()->create([
            'status' => 'published',
            'published_at' => now()->subDay(),
            'slug' => 'public-page',
            // Pin template secara eksplisit: `PageFactory` memilih template
            // secara ACAK (`fake()->randomElement(['default', 'about', 'blog',
            // 'contact', 'gallery', 'landing'])`). Template `contact`
            // (resources/views/pages/templates/contact.blade.php:80) memanggil
            // `route('contact.store')` yang TIDAK terdefinisi di aplikasi ini,
            // sehingga render melempar RouteNotFoundException -> HTTP 500.
            // Itulah penyebab flaky "public can view published pages"
            // (gagal hanya ketika factory kebetulan memilih 'contact'),
            // bukan cache dan bukan urutan eksekusi test.
            'template' => 'default',
        ]);

        // Route publik detail page adalah `GET /page/{slug}` (pages.public.show),
        // bukan `/pages/{slug}` (itu halaman index publik).
        $response = $this->get(route('pages.public.show', $page->slug));

        $response->assertStatus(200);
    }

    /** @test */
    public function public_cannot_view_draft_pages(): void
    {
        $page = Page::factory()->create([
            'status' => 'draft',
            'slug' => 'draft-page',
            // Pin template agar 404 yang diuji benar-benar berasal dari status
            // draft, bukan dari error render template (lihat catatan pada
            // `public_can_view_published_pages`).
            'template' => 'default',
        ]);

        $response = $this->get(route('pages.public.show', $page->slug));

        $response->assertStatus(404);
    }

    /** @test */
    public function admin_can_view_page_versions(): void
    {
        $page = Page::factory()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.pages.versions', $page));

        $response->assertStatus(200);
        $response->assertViewIs('pages.versions');
    }

    /** @test */
    public function unauthenticated_user_cannot_access_admin_pages(): void
    {
        $page = Page::factory()->create();

        $response = $this->get(route('admin.pages.index'));

        $response->assertRedirect('/login');
    }
}
