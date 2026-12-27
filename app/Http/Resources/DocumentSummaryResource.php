<?php

namespace App\Http\Resources;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Document */
class DocumentSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category->value,
            'status' => $this->status->value,
            'created_at' => $this->created_at,
            'current_version' => $this->currentVersion?->only([
                'id', 'version_number', 'original_name', 'file_size', 'mime_type', 'created_at',
            ]),
        ];
    }
}
