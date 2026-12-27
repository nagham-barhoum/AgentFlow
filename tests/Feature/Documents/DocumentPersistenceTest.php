<?php

namespace Tests\Feature\Documents;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function version(Document $document, int $number, string $path, User $user): DocumentVersion
    {
        return $document->versions()->create([
            'version_number' => $number,
            'file_path' => $path,
            'original_name' => 'returns.pdf',
            'file_size' => 4096,
            'mime_type' => 'application/pdf',
            'uploaded_by' => $user->id,
        ]);
    }

    public function test_defaults_and_creator_relationship(): void
    {
        $user = User::factory()->create();
        $doc = $user->createdDocuments()->create(['title' => 'Returns'])->refresh();
        $this->assertSame(DocumentCategory::General, $doc->category);
        $this->assertSame(DocumentStatus::Active, $doc->status);
        $this->assertTrue($doc->creator->is($user));
        $this->assertNull($doc->currentVersion);
    }

    public function test_highest_number_wins_per_document_and_archiving_preserves_history(): void
    {
        $user = User::factory()->create();
        $doc = $user->createdDocuments()->create(['title' => 'Returns', 'category' => DocumentCategory::Policies]);
        $other = $user->createdDocuments()->create(['title' => 'Shipping']);
        $latest = $this->version($doc, 2, 'two.pdf', $user);
        $this->version($doc, 1, 'one.pdf', $user);
        $this->version($other, 1, 'shipping.pdf', $user);
        $this->assertTrue($latest->document->is($doc));
        $this->assertTrue($latest->uploader->is($user));
        $this->assertCount(3, $user->uploadedDocumentVersions);
        $this->assertSame(DocumentCategory::Policies, $doc->refresh()->category);
        $this->assertTrue($doc->currentVersion->is($latest));
        $doc->update(['status' => DocumentStatus::Archived]);
        $this->assertSame([$other->id], Document::active()->pluck('id')->all());
        $this->assertSame([2, 1], $doc->fresh()->versions->pluck('version_number')->all());
    }

    public function test_duplicate_version_number_is_rejected(): void
    {
        $user = User::factory()->create();
        $doc = $user->createdDocuments()->create(['title' => 'Returns']);
        $this->version($doc, 1, 'one.pdf', $user);
        $this->expectException(QueryException::class);
        $this->version($doc, 1, 'duplicate.pdf', $user);
    }

    public function test_file_path_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $doc = $user->createdDocuments()->create(['title' => 'Returns']);
        $this->version($doc, 1, 'one.pdf', $user);
        $this->expectException(QueryException::class);
        $this->version($doc, 2, 'one.pdf', $user);
    }

    public function test_document_with_versions_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $doc = $user->createdDocuments()->create(['title' => 'Returns']);
        $this->version($doc, 1, 'one.pdf', $user);
        $this->expectException(QueryException::class);
        $doc->delete();
    }

    public function test_deleting_employee_preserves_document_and_file_metadata(): void
    {
        $user = User::factory()->create();
        $doc = $user->createdDocuments()->create(['title' => 'Returns']);
        $version = $this->version($doc, 1, 'one.pdf', $user);
        $user->delete();
        $this->assertNull($doc->refresh()->created_by);
        $this->assertNull($version->refresh()->uploaded_by);
        $this->assertTrue($doc->currentVersion->is($version));
    }
}
