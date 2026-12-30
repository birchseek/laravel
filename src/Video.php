<?php

namespace BirchSeek\Laravel;

/**
 * The YouTube video of an article. The body has its player already.
 */
final readonly class Video
{
    public function __construct(
        public string $id,
        public string $title,
        public string $url,
        public string $embedUrl
    ) {}
}
