<?php

namespace Tests\Feature\Documents;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class DocumentVersionUploadTest extends TestCase
{
    use RefreshDatabase;

    private Document $document;

    private User $admin;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->document = Document::create(['title' => 'Returns']);
        $this->url = route('documents.versions.store', $this->document);
        $this->document->versions()->create([
            'version_number' => 1,
            'file_path' => 'documents/first.pdf',
            'original_name' => 'returns.pdf',
            'file_size' => filesize(base_path('tests/Fixtures/returns.pdf')),
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk('local')->put('documents/first.pdf', file_get_contents(base_path('tests/Fixtures/returns.pdf')));
    }

    public function test_details_offer_version_upload_only_to_admin_on_active_documents(): void
    {
        $this->withoutVite();
        $url = route('documents.show', $this->document);
        $this->actingAs(User::factory()->create())->get($url)
            ->assertInertia(fn (Assert $page) => $page->where('canUploadVersion', false));
        $this->actingAs($this->admin)->get($url)
            ->assertInertia(fn (Assert $page) => $page->where('canUploadVersion', true)->where('maxFileKb', 10240));
        $this->document->update(['status' => DocumentStatus::Archived]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('canUploadVersion', false));
    }

    public function test_inertia_upload_returns_to_updated_history(): void
    {
        $this->withoutVite();
        $url = route('documents.show', $this->document);
        $this->actingAs($this->admin)->from($url)->post($this->url, [
            'file' => $this->pdf(),
            'change_notes' => 'Updated to 14 days',
        ], ['X-Inertia' => 'true'])->assertRedirect($url);

        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('documents/show')
            ->where('message', 'Document version uploaded.')
            ->has('document.versions', 2)
            ->where('document.versions.0.version_number', 2)
            ->where('document.versions.0.change_notes', 'Updated to 14 days')
            ->where('document.versions.1.version_number', 1));
    }

    public function test_invalid_inertia_upload_returns_to_history_with_field_errors(): void
    {
        $url = route('documents.show', $this->document);
        $this->actingAs($this->admin)->from($url)->post($this->url, [
            'change_notes' => str_repeat('x', 5001),
        ], ['X-Inertia' => 'true'])->assertRedirect($url)->assertSessionHasErrors(['file', 'change_notes']);
        $this->assertOnlyOriginal();
    }

    private function pdf(): UploadedFile
    {
        return new UploadedFile(base_path('tests/Fixtures/returns-v2.pdf'), 'returns.pdf', null, null, true);
    }

    public function test_admin_adds_version_and_existing_links_serve_new_bytes(): void
    {
        $file = $this->pdf();
        $this->actingAs($this->admin)->postJson($this->url, [
            'file' => $file,
            'change_notes' => '14 days',
            'version_number' => 99,
            'uploaded_by' => 999,
            'document_id' => 999,
            'file_path' => 'documents/first.pdf',
        ])->assertCreated()->assertJsonPath('data.version_number', 2)->assertJsonMissingPath('data.file_path');

        $this->assertDatabaseCount('documents', 1);
        $this->assertSame([2, 1], $this->document->versions->pluck('version_number')->all());
        $version = $this->document->currentVersion;
        $this->assertSame('14 days', $version->change_notes);
        $this->assertSame($this->admin->id, $version->uploaded_by);
        $this->assertNotSame('documents/first.pdf', $version->file_path);
        $this->assertSame(file_get_contents(base_path('tests/Fixtures/returns.pdf')), Storage::disk('local')->get('documents/first.pdf'));
        foreach (['preview', 'download'] as $action) {
            $this->get(route('documents.'.$action, $this->document))->assertOk()->assertStreamedContent($file->getContent());
        }
    }

    public function test_web_upload_increments_highest_number_and_notes_are_optional(): void
    {
        $this->document->versions()->update(['version_number' => 5]);
        $this->actingAs($this->admin)->from('/dashboard')->post($this->url, ['file' => $this->pdf()])
            ->assertRedirect('/dashboard')->assertSessionHas('status');
        $this->assertSame(6, $this->document->currentVersion->version_number);
        $this->assertNull($this->document->currentVersion->change_notes);
    }

    public function test_guests_and_staff_cannot_upload(): void
    {
        $this->postJson($this->url)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson($this->url, ['file' => $this->pdf()])->assertForbidden();
        $this->assertOnlyOriginal();
    }

    public function test_invalid_files_and_long_notes_are_rejected(): void
    {
        $this->actingAs($this->admin)->postJson($this->url, [
            'file' => UploadedFile::fake()->create('wrong.txt'),
            'change_notes' => str_repeat('x', 5001),
        ])->assertJsonValidationErrors(['file', 'change_notes']);
        $this->postJson($this->url, ['file' => UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf')])
            ->assertJsonValidationErrors('file');
        $this->assertOnlyOriginal();
    }

    public function test_archived_document_rejects_upload(): void
    {
        $this->document->update(['status' => DocumentStatus::Archived]);
        $this->actingAs($this->admin)->postJson($this->url, ['file' => $this->pdf()])->assertJsonValidationErrors('file');
        $this->assertOnlyOriginal();
    }

    public function test_insert_failure_preserves_previous_version(): void
    {
        DocumentVersion::creating(function () {
            throw new RuntimeException('Simulated failure');
        });
        $this->actingAs($this->admin)->postJson($this->url, ['file' => $this->pdf()])->assertStatus(500);
        $this->assertOnlyOriginal();
    }

    private function assertOnlyOriginal(): void
    {
        $this->assertDatabaseCount('document_versions', 1);
        $this->assertSame(1, $this->document->currentVersion->version_number);
        $this->assertSame(['documents/first.pdf'], Storage::disk('local')->allFiles());
    }
}
