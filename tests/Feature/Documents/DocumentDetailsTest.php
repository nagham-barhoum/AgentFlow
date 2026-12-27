<?php

namespace Tests\Feature\Documents;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentDetailsTest extends TestCase
{
    use RefreshDatabase;

    private Document $doc;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->doc = $this->admin->createdDocuments()->create(['title' => 'Returns', 'description' => 'Policy']);
        foreach ([2 => 'returns-v2.pdf', 1 => 'returns.pdf'] as $number => $name) {
            $bytes = file_get_contents(base_path('tests/Fixtures/'.$name));
            Storage::disk('local')->put('documents/'.$name, $bytes);
            $this->doc->versions()->create([
                'version_number' => $number, 'original_name' => 'returns.pdf',
                'file_path' => 'documents/'.$name, 'file_size' => strlen($bytes), 'mime_type' => 'application/pdf',
                'uploaded_by' => $this->admin->id, 'change_notes' => $number === 2 ? '14 days' : null,
            ]);
        }
    }

    public function test_guests_cannot_open_history_or_files(): void
    {
        $this->get(route('documents.show', $this->doc))->assertRedirectToRoute('login');
        foreach (['preview', 'download'] as $action) {
            $this->get(route('documents.versions.'.$action, [$this->doc, $this->doc->versions->last()]))->assertRedirectToRoute('login');
        }
    }

    public function test_staff_see_descending_versions_and_public_metadata_only(): void
    {
        $this->actingAs(User::factory()->create())->get(route('documents.show', $this->doc))
            ->assertInertia(fn (Assert $page) => $page->component('documents/show')
                ->where('document.title', 'Returns')->where('document.description', 'Policy')
                ->where('document.creator', $this->admin->name)->has('document.versions', 2)
                ->where('document.versions.0.version_number', 2)
                ->where('document.versions.0.uploader', $this->admin->name)
                ->where('document.versions.0.change_notes', '14 days')
                ->where('document.versions.1.version_number', 1)
                ->missing('document.versions.0.file_path')->missing('document.versions.1.file_path'));
    }

    public function test_archived_history_survives_deleted_uploader(): void
    {
        $this->doc->update(['status' => 'archived']);
        $this->admin->delete();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))->get(route('documents.show', $this->doc))
            ->assertInertia(fn (Assert $page) => $page->where('document.status', 'archived')
                ->where('document.creator', null)->where('document.versions.0.uploader', null));
    }

    public function test_selected_revision_is_streamed_without_changing_latest(): void
    {
        $this->actingAs($this->admin);
        foreach (['preview' => 'inline', 'download' => 'attachment'] as $action => $disposition) {
            $this->get(route('documents.versions.'.$action, [$this->doc, $this->doc->versions->last()]))
                ->assertOk()->assertHeader('Content-Disposition', $disposition.'; filename=returns.pdf')
                ->assertStreamedContent(file_get_contents(base_path('tests/Fixtures/returns.pdf')));
            $this->get(route('documents.'.$action, $this->doc))->assertOk()
                ->assertStreamedContent(file_get_contents(base_path('tests/Fixtures/returns-v2.pdf')));
        }
    }

    public function test_version_must_belong_to_document_and_file_must_exist(): void
    {
        $other = Document::create(['title' => 'Shipping']);
        $this->actingAs(User::factory()->create());
        foreach (['preview', 'download'] as $action) {
            $this->get(route('documents.versions.'.$action, [$other, $this->doc->versions->last()]))->assertNotFound();
        }
        Storage::disk('local')->delete('documents/returns.pdf');
        $this->get(route('documents.versions.preview', [$this->doc, $this->doc->versions->last()]))->assertNotFound();
    }
}
