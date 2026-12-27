<?php

namespace Tests\Feature\Documents;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    private function pdf(string $name = 'returns.pdf'): UploadedFile
    {
        return new UploadedFile(base_path('tests/Fixtures/returns.pdf'), $name, null, null, true);
    }

    public function test_only_admin_can_upload(): void
    {
        $url = route('documents.store');
        $this->postJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson($url, ['title' => 'Returns', 'file' => $this->pdf()])->assertForbidden();
        $this->assertNothingStored();
    }

    public function test_admin_upload_creates_private_first_version_with_server_metadata(): void
    {
        $file = $this->pdf();
        $this->actingAs($this->admin)->postJson(route('documents.store'), [
            'title' => 'Returns', 'category' => 'policies', 'description' => 'Terms',
            'file' => $file, 'status' => 'archived', 'created_by' => 999,
            'uploaded_by' => 999, 'version_number' => 8, 'file_path' => 'public/test.pdf',
        ])->assertCreated()->assertJsonPath('data.status', 'active')->assertJsonMissingPath('data.file_path');

        $document = Document::sole();
        $this->assertSame($this->admin->id, $document->created_by);
        $this->assertSame('Terms', $document->description);
        $this->assertSame('policies', $document->category->value);
        $version = $document->versions()->sole();
        $this->assertSame(1, $version->version_number);
        $this->assertSame($this->admin->id, $version->uploaded_by);
        $this->assertSame('returns.pdf', $version->original_name);
        $this->assertSame('application/pdf', $version->mime_type);
        $this->assertSame($file->getSize(), $version->file_size);
        $this->assertMatchesRegularExpression('#^documents/[a-f0-9-]{36}\.pdf$#', $version->file_path);
        $this->assertSame($file->getContent(), Storage::disk('local')->get($version->file_path));
    }

    public function test_web_upload_does_not_overwrite_files_with_identical_names(): void
    {
        $this->actingAs($this->admin);
        foreach (['Returns', 'Shipping'] as $title) {
            $this->from('/dashboard')->post(route('documents.store'), ['title' => $title, 'file' => $this->pdf()])
                ->assertRedirect('/dashboard')->assertSessionHas('status');
        }
        $this->assertCount(2, Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('document_versions', 2);
    }

    public function test_invalid_attributes_and_files_are_rejected(): void
    {
        $this->actingAs($this->admin);
        $url = route('documents.store');
        $this->postJson($url, ['category' => 'invalid'])->assertJsonValidationErrors(['title', 'category', 'file']);
        $text = UploadedFile::fake()->createWithContent('text.txt', 'Plain text');
        foreach ([
            $this->pdf('wrong.txt'),
            new UploadedFile($text->getPathname(), 'fake.pdf', 'application/pdf', null, true),
            UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf'),
        ] as $file) {
            $this->postJson($url, ['title' => 'Test', 'file' => $file])->assertJsonValidationErrors('file');
        }
        $this->assertNothingStored();
    }

    public function test_version_failure_rolls_back_document_and_removes_file(): void
    {
        DocumentVersion::creating(function () {
            throw new RuntimeException('Simulated insert failure');
        });
        $this->actingAs($this->admin)->postJson(route('documents.store'), ['title' => 'Test', 'file' => $this->pdf()])
            ->assertStatus(500)->assertJsonMissing(['message' => 'Simulated insert failure']);
        $this->assertNothingStored();
    }

    public function test_disk_failure_does_not_create_records(): void
    {
        Storage::shouldReceive('disk')->with('local')->once()->andReturnSelf();
        Storage::shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('delete')->once()->andReturn(true);
        $this->actingAs($this->admin)->postJson(route('documents.store'), ['title' => 'Test', 'file' => $this->pdf()])->assertStatus(500);
        $this->assertDatabaseCount('documents', 0);
        $this->assertDatabaseCount('document_versions', 0);
    }

    private function assertNothingStored(): void
    {
        $this->assertDatabaseCount('documents', 0);
        $this->assertDatabaseCount('document_versions', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
