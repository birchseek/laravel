<?php

namespace BirchSeek\Laravel;

/**
 * A claim of the article and the page that it cites.
 */
final readonly class Citation
{
    /**
     * @param  ?string  $quote  Text that BirchSeek found word for word on the source page
     */
    public function __construct(
        public string $claim,
        public string $sourceUrl,
        public string $sourceTitle,
        public ?string $quote,
        public string $status
    ) {}
}
