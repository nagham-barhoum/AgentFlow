<?php

namespace Tests\Feature\Documents;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentFileTest extends TestCase
{
    use RefreshDatabase;

    private Document $document;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->document = Document::create(['title' => 'Returns']);
    }

    private function addVersion(int $number, string $contents, string $name = 'returns.pdf'): void
    {
        $path = "documents/private-{$number}.pdf";
        Storage::disk('local')->put($path, $contents);
        $this->document->versions()->create([
            'version_number' => $number,
            'file_path' => $path,
            'original_name' => $name,
            'file_size' => strlen($contents),
            'mime_type' => 'application/pdf',
        ]);
    }

    public function test_both_routes_require_login(): void
    {
        foreach (['preview', 'download'] as $action) {
            $this->get(route("documents.$action", $this->document))->assertRedirect(route('login'));
        }
    }

    public function test_both_roles_receive_the_current_pdf_with_the_requested_disposition(): void
    {
        $pdf = file_get_contents(base_path('tests/Fixtures/returns.pdf'));
        $this->addVersion(2, $pdf);
        $this->addVersion(1, 'old');
        foreach ([UserRole::Staff, UserRole::Admin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach (['preview' => 'inline', 'download' => 'attachment'] as $action => $disposition) {
                $response = $this->get(route("documents.$action", $this->document))
                    ->assertOk()
                    ->assertHeader('Content-Type', 'application/pdf')
                    ->assertHeader('Content-Disposition', "$disposition; filename=returns.pdf")
                    ->assertHeader('X-Content-Type-Options', 'nosniff')
                    ->assertStreamedContent($pdf);
                $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
                $this->assertTrue($response->headers->hasCacheControlDirective('private'));
            }
        }
    }

    public function test_archived_file_retains_unicode_download_name(): void
    {
        $this->document->update(['status' => DocumentStatus::Archived]);
        $name = 'سياسة الإرجاع.pdf';
        $this->addVersion(1, 'archive', $name);
        $response = $this->actingAs(User::factory()->create())
            ->get(route('documents.download', $this->document))->assertOk()->assertStreamedContent('archive');
        $this->assertStringContainsString(rawurlencode($name), $response->headers->get('Content-Disposition'));
    }

    public function test_missing_document_or_version_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['preview', 'download'] as $action) {
            $this->get(route("documents.$action", $this->document))->assertNotFound();
            $this->get(route("documents.$action", 999))->assertNotFound();
        }
    }

    public function test_missing_current_file_never_falls_back_to_an_old_version(): void
    {
        $this->addVersion(1, 'old');
        $this->addVersion(2, 'new');
        Storage::disk('local')->delete('documents/private-2.pdf');
        $this->actingAs(User::factory()->create());
        foreach (['preview', 'download'] as $action) {
            $this->get(route("documents.$action", $this->document))->assertNotFound();
        }
    }
}
