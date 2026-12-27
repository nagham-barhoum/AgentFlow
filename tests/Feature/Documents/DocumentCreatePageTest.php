<?php

namespace Tests\Feature\Documents;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentCreatePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_page_requires_admin_and_staff_do_not_get_the_action(): void
    {
        $this->withoutVite();
        $url = route('documents.create');
        $this->get($url)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->get(route('documents.index'))->assertInertia(fn (Assert $page) => $page->where('canCreate', false));
    }

    public function test_admin_receives_upload_options_and_returns_to_first_version(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->get(route('documents.create'))->assertInertia(fn (Assert $page) => $page
            ->component('documents/create')
            ->where('maxFileKb', 10240)
            ->has('categories', 5));

        $this->from(route('documents.create'))->post(route('documents.store'), [
            'title' => 'Returns',
            'category' => 'policies',
            'description' => 'Return period',
            'file' => new UploadedFile(base_path('tests/Fixtures/returns.pdf'), 'returns.pdf', null, null, true),
        ], ['X-Inertia' => 'true'])->assertRedirectToRoute('documents.index');

        $this->get(route('documents.index'))->assertInertia(fn (Assert $page) => $page
            ->component('documents/index')
            ->where('canCreate', true)
            ->where('message', 'Document uploaded.')
            ->where('documents.data.0.title', 'Returns')
            ->where('documents.data.0.current_version.version_number', 1));
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_invalid_inertia_upload_returns_to_form_with_errors(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->from(route('documents.create'))
            ->post(route('documents.store'), ['category' => 'unknown'], ['X-Inertia' => 'true'])
            ->assertRedirectToRoute('documents.create')
            ->assertSessionHasErrors(['title', 'category', 'file']);
        $this->assertDatabaseCount('documents', 0);
    }
}
