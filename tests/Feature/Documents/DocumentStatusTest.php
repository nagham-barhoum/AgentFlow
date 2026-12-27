<?php

namespace Tests\Feature\Documents;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentStatusTest extends TestCase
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
        $this->document = $this->admin->createdDocuments()->create(['title' => 'Returns']);
        $this->url = route('documents.status.update', $this->document);
    }

    private function pdf(string $name): UploadedFile
    {
        return new UploadedFile(base_path('tests/Fixtures/'.$name), 'returns.pdf', null, null, true);
    }

    public function test_archive_and_restore_preserve_history_and_control_version_uploads(): void
    {
        $this->actingAs($this->admin);
        $upload = route('documents.versions.store', $this->document);
        foreach (['returns.pdf', 'returns-v2.pdf'] as $name) {
            $this->postJson($upload, ['file' => $this->pdf($name)])->assertCreated();
        }
        $versions = $this->document->versions()->get();
        $files = Storage::disk('local');
        $latest = $this->pdf('returns-v2.pdf')->getContent();

        $this->patchJson($this->url, ['status' => 'archived', 'title' => 'Changed'])
            ->assertExactJson(['data' => ['id' => $this->document->id, 'status' => 'archived']]);
        $this->assertFalse(Document::active()->whereKey($this->document->id)->exists());
        $this->getJson(route('documents.index', ['status' => 'archived']))->assertJsonPath('data.0.id', $this->document->id);
        $this->postJson($upload, ['file' => $this->pdf('returns.pdf')])->assertJsonValidationErrors('file');
        $this->actingAs(User::factory()->create())->get(route('documents.preview', $this->document))
            ->assertOk()->assertStreamedContent($latest);

        $this->actingAs($this->admin)->patchJson($this->url, ['status' => 'active'])->assertOk()->assertJsonPath('data.status', 'active');
        $this->assertTrue(Document::active()->whereKey($this->document->id)->exists());
        $this->assertSame('Returns', $this->document->refresh()->title);
        $this->assertSame($versions->toArray(), $this->document->versions()->get()->toArray());
        $this->assertCount(2, $files->allFiles());
        $this->assertSame($latest, $files->get($versions[0]->file_path));
        $this->assertSame($this->pdf('returns.pdf')->getContent(), $files->get($versions[1]->file_path));
        $this->postJson($upload, ['file' => $this->pdf('returns.pdf')])->assertCreated()->assertJsonPath('data.version_number', 3);
    }

    public function test_guests_and_staff_cannot_archive_or_restore(): void
    {
        $this->patchJson($this->url, ['status' => 'archived'])->assertUnauthorized();
        $this->actingAs(User::factory()->create())->patchJson($this->url, ['status' => 'archived'])->assertForbidden();
        $this->assertSame(DocumentStatus::Active, $this->document->refresh()->status);
        $this->document->update(['status' => DocumentStatus::Archived]);
        $this->patchJson($this->url, ['status' => 'active'])->assertForbidden();
        $this->assertSame(DocumentStatus::Archived, $this->document->refresh()->status);
    }

    public function test_invalid_status_and_unknown_document_are_rejected(): void
    {
        $this->actingAs($this->admin);
        foreach ([null, 'deleted', ['active']] as $status) {
            $this->patchJson($this->url, ['status' => $status])->assertJsonValidationErrors('status');
        }
        $this->patchJson(route('documents.status.update', 999), ['status' => 'active'])->assertNotFound();
        $this->assertSame(DocumentStatus::Active, $this->document->refresh()->status);
    }

    public function test_repeating_a_request_does_not_toggle_or_touch_the_document(): void
    {
        $this->actingAs($this->admin);
        foreach (['archived', 'active'] as $status) {
            $this->patchJson($this->url, compact('status'))->assertOk();
            $time = $this->document->refresh()->updated_at;
            $this->travel(1)->minute();
            $this->patchJson($this->url, compact('status'))->assertOk()->assertJsonPath('data.status', $status);
            $this->assertTrue($this->document->refresh()->updated_at->equalTo($time));
        }
    }

    public function test_admin_can_archive_and_restore_from_details_with_updated_permissions(): void
    {
        $this->withoutVite();
        $details = route('documents.show', $this->document);
        $this->actingAs($this->admin)->get($details)->assertInertia(fn (Assert $page) => $page
            ->where('canChangeStatus', true)
            ->where('canUploadVersion', true));

        foreach (['archived' => 'Document archived.', 'active' => 'Document restored.'] as $status => $message) {
            $this->from($details)->patch($this->url, compact('status'), ['X-Inertia' => 'true'])
                ->assertStatus(303)->assertRedirect($details);
            $this->get($details)->assertInertia(fn (Assert $page) => $page
                ->component('documents/show')
                ->where('document.status', $status)
                ->where('canChangeStatus', true)
                ->where('canUploadVersion', $status === 'active')
                ->where('message', $message));
        }
    }

    public function test_staff_have_read_only_details_in_both_states(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());
        foreach (DocumentStatus::cases() as $status) {
            $this->document->update(['status' => $status]);
            $this->get(route('documents.show', $this->document))->assertInertia(fn (Assert $page) => $page
                ->where('document.status', $status->value)
                ->where('canChangeStatus', false)
                ->where('canUploadVersion', false));
        }
    }

    public function test_web_requests_redirect_back_with_feedback(): void
    {
        $this->actingAs($this->admin);
        foreach (['archived' => 'Document archived.', 'active' => 'Document restored.'] as $status => $message) {
            $this->from('/documents?page=2')->patch($this->url, compact('status'))
                ->assertRedirect('/documents?page=2')->assertSessionHas('status', __($message));
        }
    }
}
