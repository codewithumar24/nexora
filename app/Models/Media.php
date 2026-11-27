<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'uuid',
        'uploaded_by',
        'collection',
        'name',
        'file_name',
        'path',
        'mime_type',
        'size',
        'width',
        'height',
        'alt_text',
        'attachable_type',
        'attachable_id',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    protected static function booted(): void
    {
        static::creating(fn ($m) => $m->uuid ??= (string) \Illuminate\Support\Str::uuid());
    }

    public function attachable()
    {
        return $this->morphTo();
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/'.ltrim($this->path, '/'));
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
