<?php

namespace Tests\Feature\Documents;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentIndexPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('documents.index'))->assertRedirectToRoute('login');
    }

    public function test_admin_can_open_empty_index(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get(route('documents.index'))
            ->assertInertia(fn (Assert $page) => $page->component('documents/index')
                ->has('documents.data', 0)
                ->where('documents.meta.total', 0)
                ->where('statuses', ['active', 'archived'])
                ->has('categories', 5));
    }

    public function test_staff_can_page_through_filtered_documents_with_current_file_metadata(): void
    {
        $this->withoutVite();
        $this->freezeTime();
        $filters = ['search' => 'Return', 'category' => 'policies', 'status' => 'archived'];
        $attributes = ['title' => 'Return policy', 'category' => 'policies', 'status' => 'archived'];
        $doc = Document::create($attributes);
        foreach ([1, 2] as $number) {
            $doc->versions()->create([
                'version_number' => $number, 'original_name' => 'returns.pdf',
                'file_path' => "documents/v{$number}.pdf", 'file_size' => 100, 'mime_type' => 'application/pdf',
            ]);
        }
        for ($i = 0; $i < 15; $i++) {
            Document::create($attributes);
        }
        Document::create(['title' => 'Shipping'] + $attributes);
        $this->actingAs(User::factory()->create())->get(route('documents.index', $filters + ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page->component('documents/index')
                ->where('filters', $filters)
                ->where('documents.meta.current_page', 2)
                ->where('documents.meta.total', 16)
                ->where('documents.links.prev', route('documents.index', $filters + ['page' => 1]))
                ->where('documents.links.next', null)
                ->has('documents.data', 1)
                ->where('documents.data.0.id', $doc->id)
                ->where('documents.data.0.current_version.version_number', 2)
                ->missing('documents.data.0.current_version.file_path'));
    }
}
