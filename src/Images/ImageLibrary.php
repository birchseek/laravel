<?php

namespace BirchSeek\Laravel\Images;

use BirchSeek\Laravel\Article;
use BirchSeek\Laravel\Image;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Client\Factory as Http;
use Psr\Log\LoggerInterface;

/**
 * Copies the images of an article to a filesystem disk and puts the new addresses in the article.
 */
final class ImageLibrary
{
    private const HOST = 'api.birchseek.com';

    private const EXTENSIONS = [
        'image/webp' => 'webp',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024;

    private const TIMEOUT_SECONDS = 10;

    // BirchSeek waits 30 seconds for the answer, and the last download can start at the end of this time.
    private const TOTAL_SECONDS = 15;

    public function __construct(
        private readonly Factory $disks,
        private readonly Http $http,
        private readonly LoggerInterface $log,
        private readonly ?string $disk,
        private readonly string $folder
    ) {}

    /**
     * An image keeps its BirchSeek address when the copy fails.
     */
    public function localize(Article $article): Article
    {
        if ($this->disk === null) {
            return $article;
        }

        $deadline = microtime(true) + self::TOTAL_SECONDS;
        $paths = [];

        foreach ($this->hashesByUrl($article) as $url => $sha256) {
            try {
                $paths[$url] = $this->copy($url, $sha256, $deadline);
            } catch (\Throwable $e) {
                $this->log->warning("BirchSeek could not copy the image $url", ['exception' => $e]);
            }
        }

        $disk = $this->disk();
        $html = $article->html;
        $markdown = $article->markdown;

        foreach ($paths as $url => $path) {
            $copy = $disk->url($path);
            $html = self::replaceUrl($html, $url, e($copy));
            $markdown = self::replaceUrl($markdown, $url, $copy);
        }

        $move = static fn (Image $image): Image => isset($paths[$image->url])
            ? new Image($disk->url($paths[$image->url]), $image->alt, $image->width, $image->height, $image->sha256, $paths[$image->url])
            : $image;

        return $article->withImages(
            $html,
            $markdown,
            $article->featuredImage ? $move($article->featuredImage) : null,
            array_map($move, $article->images)
        );
    }

    public static function isAllowed(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && ($parts['host'] ?? '') === self::HOST
            && ! isset($parts['port'])
            && ! isset($parts['user']);
    }

    /**
     * @return array<string, ?string>
     */
    private function hashesByUrl(Article $article): array
    {
        $hashes = [];

        foreach (array_filter([$article->featuredImage, ...$article->images]) as $image) {
            $hashes[$image->url] = $image->sha256;
        }

        preg_match_all('~<img\b[^>]*?\ssrc\s*=\s*(["\'])(.*?)\1~is', $article->html, $matches);

        foreach ($matches[2] as $src) {
            $hashes += [html_entity_decode($src, ENT_QUOTES | ENT_HTML5, 'UTF-8') => null];
        }

        return array_filter($hashes, self::isAllowed(...), ARRAY_FILTER_USE_KEY);
    }

    /**
     * @return string The path on the disk
     */
    private function copy(string $url, ?string $sha256, float $deadline): string
    {
        if ($sha256 !== null && $path = $this->find($sha256)) {
            return $path;
        }

        $bytes = $this->download($url, $deadline);
        $extension = self::EXTENSIONS[getimagesizefromstring($bytes)['mime'] ?? '']
            ?? throw new \RuntimeException('The file is not an allowed image type.');
        $name = hash('sha256', $bytes);

        if ($path = $this->find($name)) {
            return $path;
        }

        $path = $this->path("$name.$extension");

        if (! $this->disk()->put($path, $bytes)) {
            throw new \RuntimeException("The disk {$this->disk} is not writable.");
        }

        return $path;
    }

    private function find(string $name): ?string
    {
        foreach (self::EXTENSIONS as $extension) {
            if ($this->disk()->exists($path = $this->path("$name.$extension"))) {
                return $path;
            }
        }

        return null;
    }

    private function download(string $url, float $deadline): string
    {
        if (microtime(true) > $deadline) {
            throw new \RuntimeException('There is no time left for this delivery.');
        }

        $response = $this->http->withoutRedirecting()
            ->timeout(self::TIMEOUT_SECONDS)
            ->accept(implode(', ', array_keys(self::EXTENSIONS)))
            ->withOptions(['progress' => static function (int $total, int $received): void {
                if ($received > self::MAX_BYTES) {
                    throw new \RuntimeException('The file is larger than 10 MB.');
                }
            }])
            ->get($url);

        if ($response->status() !== 200) {
            throw new \RuntimeException('HTTP status '.$response->status());
        }

        return $response->body();
    }

    private function path(string $file): string
    {
        return ltrim(trim($this->folder, '/')."/$file", '/');
    }

    private function disk(): FilesystemAdapter
    {
        $disk = $this->disks->disk($this->disk);

        return $disk instanceof FilesystemAdapter ? $disk : throw new \RuntimeException("The disk {$this->disk} has no public addresses.");
    }

    private static function replaceUrl(string $text, string $url, string $copy): string
    {
        // The lookahead keeps a longer address that starts with this one.
        return (string) preg_replace_callback('~'.preg_quote($url, '~').'(?![\w./-])~', static fn (): string => $copy, $text);
    }
}
