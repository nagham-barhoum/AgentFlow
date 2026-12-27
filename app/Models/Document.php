<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends Model
{
    protected $fillable = ['title', 'description', 'category', 'status'];

    protected $attributes = [
        'category' => DocumentCategory::General->value,
        'status' => DocumentStatus::Active->value,
    ];

    protected function casts(): array
    {
        return ['category' => DocumentCategory::class, 'status' => DocumentStatus::class];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version_number');
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(DocumentVersion::class)->ofMany('version_number', 'max');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', DocumentStatus::Active->value);
    }
}
