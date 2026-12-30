<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tags' => 'array', 'schema' => 'array', 'published_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at?->isPast() ?? false;
    }

    public function url(): string
    {
        return url("/blog/{$this->slug}");
    }

    public function html(): string
    {
        // The default list of Laravel also has iframe, which is the YouTube player of an article.
        $disallowed = ['title', 'textarea', 'style', 'xmp', 'noembed', 'noframes', 'script', 'plaintext'];

        return Str::markdown($this->markdown, ['disallowed_raw_html' => ['disallowed_tags' => $disallowed]]);
    }
}
