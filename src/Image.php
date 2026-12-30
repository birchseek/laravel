<?php

namespace BirchSeek\Laravel;

final readonly class Image
{
    /**
     * @param  string  $url  The address of the copy, or of BirchSeek when there is no copy
     * @param  ?string  $path  The file on the disk, or null when there is no copy
     * @param  ?string  $sha256  The hash of the file at BirchSeek
     */
    public function __construct(
        public string $url,
        public string $alt,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $sha256 = null,
        public ?string $path = null
    ) {}
}
