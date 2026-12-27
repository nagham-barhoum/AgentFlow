<?php

namespace Tests\Feature\Documents;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_documents(): void
    {
        $this->getJson(route('documents.index'))->assertUnauthorized();
    }

    public function test_staff_see_only_highest_version_metadata_without_storage_path(): void
    {
        $staff = User::factory()->create();
        $doc = Document::create(['title' => 'Returns']);
        foreach ([2, 1] as $number) {
            $doc->versions()->create([
                'version_number' => $number,
                'original_name' => "v{$number}.pdf",
                'file_path' => "documents/private{$number}.pdf",
                'file_size' => 4096,
                'mime_type' => 'application/pdf',
            ]);
        }

        $this->actingAs($staff)->getJson(route('documents.index'))
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.current_version.version_number', 2)
            ->assertJsonPath('data.0.current_version.original_name', 'v2.pdf')
            ->assertJsonMissingPath('data.0.current_version.file_path')
            ->assertJsonMissingPath('data.0.versions');
    }

    public function test_admin_can_combine_title_category_and_status(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $match = ['title' => 'Return Policy', 'category' => 'policies', 'status' => 'archived'];
        $document = Document::create($match);
        Document::create(['title' => 'Shipping'] + $match);
        Document::create(['category' => 'manuals'] + $match);
        Document::create(['status' => 'active'] + $match);

        $this->actingAs($admin)->getJson(route('documents.index'))
            ->assertOk()->assertJsonPath('meta.total', 4);
        $this->getJson(route('documents.index', ['search' => 'TuRn', 'category' => 'policies', 'status' => 'archived']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $document->id)
            ->assertJsonPath('data.0.current_version', null);
    }

    public function test_search_treats_wildcards_literally_and_only_matches_titles(): void
    {
        Document::create(['title' => 'Discount 50%_!']);
        Document::create(['title' => 'Discount 500X!', 'description' => '50%_!']);
        $this->actingAs(User::factory()->create())->getJson(route('documents.index', ['search' => '50%_!']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Discount 50%_!');
        $this->getJson(route('documents.index', ['search' => 'missing']))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_newest_first_and_filters_survive_pagination(): void
    {
        $this->freezeTime();
        foreach (range(1, 16) as $i) {
            Document::create(['title' => "Guide $i"]);
        }
        Document::create(['title' => 'Unrelated']);
        $filters = ['search' => 'Guide', 'status' => 'active', 'category' => 'general'];
        $first = $this->actingAs(User::factory()->create())->getJson(route('documents.index', $filters))
            ->assertOk()->assertJsonCount(15, 'data')->assertJsonPath('data.0.title', 'Guide 16');
        $this->getJson($first->json('links.next'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Guide 1');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())->getJson(route('documents.index', [
            'category' => 'unknown', 'status' => 'deleted', 'search' => str_repeat('x', 256), 'page' => 0,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['category', 'status', 'search', 'page']);
    }
}
