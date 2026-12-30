<?php

namespace BirchSeek\Laravel;

/**
 * What the site did with an article. BirchSeek starts its index checks when the entry is published.
 */
final readonly class Stored
{
    private function __construct(public string $id, public string $status, public ?string $url) {}

    /**
     * @param  int|string  $id  The ID of the entry on your site
     * @param  ?string  $url  The public address that the entry gets
     */
    public static function draft(int|string $id, ?string $url = null): self
    {
        return new self((string) $id, 'draft', $url);
    }

    /**
     * @param  int|string  $id  The ID of the entry on your site
     * @param  string  $url  The public address of the entry
     */
    public static function published(int|string $id, string $url): self
    {
        return new self((string) $id, 'published', $url);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return array_filter(['id' => $this->id, 'status' => $this->status, 'url' => $this->url], is_string(...));
    }
}
