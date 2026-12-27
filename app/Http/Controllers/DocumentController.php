<?php

namespace App\Http\Controllers;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Http\Requests\Documents\ListDocumentsRequest;
use App\Http\Requests\Documents\StoreDocumentRequest;
use App\Http\Requests\Documents\StoreDocumentVersionRequest;
use App\Http\Requests\Documents\UpdateDocumentStatusRequest;
use App\Http\Resources\DocumentSummaryResource;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\DocumentService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentController extends Controller
{
    public function index(ListDocumentsRequest $request, DocumentService $service): AnonymousResourceCollection|Response
    {
        $documents = DocumentSummaryResource::collection($service->paginate($request->validated()));
        if ($request->expectsJson()) {
            return $documents;
        }

        return Inertia::render('documents/index', [
            'documents' => $documents,
            'canCreate' => $request->user()->can('create', Document::class),
            'message' => $request->session()->get('status'),
            'filters' => $request->safe()->only(['search', 'category', 'status']),
            'categories' => array_column(DocumentCategory::cases(), 'value'),
            'statuses' => array_column(DocumentStatus::cases(), 'value'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('documents/create', [
            'categories' => array_column(DocumentCategory::cases(), 'value'),
            'maxFileKb' => StoreDocumentRequest::MAX_FILE_KB,
        ]);
    }

    public function show(Request $request, Document $document): Response
    {
        $document->load(['creator:id,name', 'versions.uploader:id,name']);

        return Inertia::render('documents/show', [
            'canChangeStatus' => $request->user()->can('changeStatus', $document),
            'canUploadVersion' => $document->status === DocumentStatus::Active && $request->user()->can('uploadVersion', $document),
            'maxFileKb' => StoreDocumentVersionRequest::MAX_FILE_KB,
            'message' => $request->session()->get('status'),
            'document' => [
                'id' => $document->id,
                'title' => $document->title,
                'description' => $document->description,
                'category' => $document->category->value,
                'status' => $document->status->value,
                'creator' => $document->creator?->name,
                'created_at' => $document->created_at,
                'versions' => $document->versions->map(fn (DocumentVersion $version) => [
                    ...$version->only(['id', 'version_number', 'original_name', 'file_size', 'change_notes', 'created_at']),
                    'uploader' => $version->uploader?->name,
                ]),
            ],
        ]);
    }

    public function previewVersion(Document $document, DocumentVersion $version): StreamedResponse
    {
        return $this->streamFile($version, 'inline');
    }

    public function downloadVersion(Document $document, DocumentVersion $version): StreamedResponse
    {
        return $this->streamFile($version, 'attachment');
    }

    public function preview(Document $document): StreamedResponse
    {
        return $this->streamFile($document->currentVersion, 'inline');
    }

    public function download(Document $document): StreamedResponse
    {
        return $this->streamFile($document->currentVersion, 'attachment');
    }

    private function streamFile(?DocumentVersion $version, string $disposition): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_if(! $version || $disk->missing($version->file_path), 404);

        return $disk->response($version->file_path, $version->original_name, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $disposition);
    }

    public function updateStatus(UpdateDocumentStatusRequest $request, Document $document, DocumentService $service): JsonResponse|RedirectResponse
    {
        $target = DocumentStatus::from($request->validated('status'));
        $updated = $service->changeStatus($document, $target);

        if ($request->expectsJson()) {
            return response()->json(['data' => $updated->only(['id', 'status'])]);
        }

        return back()->with('status', match ($target) {
            DocumentStatus::Archived => __('Document archived.'),
            DocumentStatus::Active => __('Document restored.'),
        });
    }

    public function storeVersion(StoreDocumentVersionRequest $request, Document $document, DocumentService $service): JsonResponse|RedirectResponse
    {
        try {
            $version = $service->addVersion($document, $request->user(), $request->file('file'), $request->validated('change_notes'));
        } catch (ValidationException|ModelNotFoundException $error) {
            throw $error;
        } catch (Throwable $error) {
            return $this->uploadFailed($request->expectsJson(), $error);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $version->only(['id', 'document_id', 'version_number', 'change_notes', 'original_name'])], 201);
        }

        return back()->with('status', __('Document version uploaded.'));
    }

    private function uploadFailed(bool $json, Throwable $error): JsonResponse|RedirectResponse
    {
        report($error);
        $message = __('Document upload failed. Please try again.');

        return $json
            ? response()->json(['message' => $message], 500)
            : back()->withErrors(['file' => $message])->withInput();
    }

    public function store(StoreDocumentRequest $request, DocumentService $service): JsonResponse|RedirectResponse
    {
        try {
            $document = $service->create($request->user(), $request->safe()->except('file'), $request->file('file'));
        } catch (Throwable $error) {
            return $this->uploadFailed($request->expectsJson(), $error);
        }

        if ($request->expectsJson()) {
            return response()->json(['data' => $document->only(['id', 'title', 'category', 'status'])], 201);
        }

        $redirect = $request->header('X-Inertia') ? to_route('documents.index') : back();

        return $redirect->with('status', __('Document uploaded.'));
    }
}
