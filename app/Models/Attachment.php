<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Attachment extends Model
{
    protected $fillable = ['attachable_type', 'attachable_id', 'disk', 'path', 'original_name', 'mime', 'size', 'uploaded_by'];

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Public files are built from the current request's host (not APP_URL), like
     * Client::logo_url. Files on a private disk need their own download route.
     */
    public function getUrlAttribute(): string
    {
        return $this->disk === 'public'
            ? asset('storage/'.$this->path)
            : Storage::disk($this->disk)->url($this->path);
    }

    public function isImage(): bool
    {
        return Str::startsWith((string) $this->mime, 'image/');
    }

    public function isVideo(): bool
    {
        return Str::startsWith((string) $this->mime, 'video/');
    }

    protected static function booted(): void
    {
        static::deleting(fn (Attachment $a) => Storage::disk($a->disk)->delete($a->path));
    }
}
