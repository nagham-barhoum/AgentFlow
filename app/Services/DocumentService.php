<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class DocumentService
{
    /**
     * @param  array{search?: ?string, category?: ?string, status?: ?string, page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, Document>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Document::query()->with('currentVersion');
        $search = $filters['search'] ?? '';

        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $query->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
        }

        foreach (['category', 'status'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query->latest()->latest('id')
            ->paginate(15, page: (int) ($filters['page'] ?? 1))
            ->appends(array_intersect_key($filters, array_flip(['search', 'category', 'status'])));
    }

    /** @param array{title: string, description?: ?string, category?: string} $attributes */
    public function create(User $actor, array $attributes, UploadedFile $file): Document
    {
        return $this->storePdf($actor, $file, function (array $metadata) use ($actor, $attributes) {
            $document = $actor->createdDocuments()->create($attributes);
            $document->versions()->create($metadata + ['version_number' => 1]);

            return $document;
        });
    }

    public function changeStatus(Document $document, DocumentStatus $target): Document
    {
        return DB::transaction(function () use ($document, $target) {
            // Coordinate with version uploads on the same document row.
            $locked = Document::query()->lockForUpdate()->findOrFail($document->id);
            if ($locked->status !== $target) {
                $locked->update(['status' => $target]);
            }

            return $locked;
        }, 3);
    }

    public function addVersion(Document $document, User $actor, UploadedFile $file, ?string $notes): DocumentVersion
    {
        return $this->storePdf($actor, $file, function (array $metadata) use ($document, $notes) {
            // Serialize version allocation on the parent, including when no versions exist.
            $locked = Document::query()->lockForUpdate()->findOrFail($document->id);
            if ($locked->status !== DocumentStatus::Active) {
                throw ValidationException::withMessages(['file' => __('Restore the document before uploading a new version.')]);
            }

            $number = (int) $locked->versions()->reorder()->max('version_number') + 1;

            return $locked->versions()->create($metadata + [
                'version_number' => $number,
                'change_notes' => $notes,
            ]);
        });
    }

    private function storePdf(User $actor, UploadedFile $file, callable $persist): Document|DocumentVersion
    {
        $disk = Storage::disk('local');
        $name = Str::uuid().'.pdf';
        $path = 'documents/'.$name;

        try {
            if ($disk->putFileAs('documents', $file, $name) === false) {
                throw new RuntimeException('Could not store the document.');
            }

            $metadata = [
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'uploaded_by' => $actor->id,
            ];

            return DB::transaction(fn () => $persist($metadata), 3);
        } catch (Throwable $error) {
            // Rolling back SQL cannot remove a file already written to disk.
            try {
                if (! $disk->delete($path)) {
                    report(new RuntimeException('Failed to clean up '.$path));
                }
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }

            throw $error;
        }
    }
}
