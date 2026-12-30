<?php

namespace BirchSeek\Laravel\Tests;

use BirchSeek\Laravel\Article;
use BirchSeek\Laravel\Images\ImageLibrary;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

final class ImageLibraryTest extends TestCase
{
    private const GIF = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    /**
     * @return iterable<array{string, bool}>
     */
    public static function urls(): iterable
    {
        yield ['https://api.birchseek.com/m/a.webp', true];
        yield ['http://api.birchseek.com/m/a.webp', false];
        yield ['https://api.birchseek.com:8443/m/a.webp', false];
        yield ['https://user@api.birchseek.com/m/a.webp', false];
        yield ['https://api.birchseek.com@example.com/a.webp', false];
        yield ['https://api.birchseek.com.example.com/a.webp', false];
        yield ['https://169.254.169.254/', false];
        yield ['file:///etc/passwd', false];
        yield ['', false];
    }

    #[DataProvider('urls')]
    public function test_allows_the_birch_seek_host_only(string $url, bool $expected): void
    {
        self::assertSame($expected, ImageLibrary::isAllowed($url));
    }

    public function test_copies_each_image_and_changes_the_addresses(): void
    {
        Storage::fake('public');
        Http::fake(['*' => Http::response((string) base64_decode(self::GIF))]);
        $path = 'birchseek/'.hash('sha256', (string) base64_decode(self::GIF)).'.gif';

        $article = $this->localize();

        Storage::disk('public')->assertExists($path);
        self::assertSame($path, $article->featuredImage?->path);
        self::assertSame(Storage::disk('public')->url($path), $article->featuredImage->url);
        self::assertStringContainsString($article->images[0]->url, $article->html);
        self::assertStringContainsString($article->images[0]->url, $article->markdown);
        self::assertStringNotContainsString('api.birchseek.com', $article->html.$article->markdown);
        Http::assertSentCount(2);
    }

    public function test_a_known_file_is_not_copied_again(): void
    {
        Storage::fake('public');
        Http::fake();

        foreach ([$this->article()->featuredImage, ...$this->article()->images] as $image) {
            Storage::disk('public')->put("birchseek/{$image?->sha256}.webp", 'file');
        }

        self::assertStringNotContainsString('api.birchseek.com', $this->localize()->html);
        Http::assertNothingSent();
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function badFiles(): iterable
    {
        yield 'an error' => [(string) base64_decode(self::GIF), 404];
        yield 'a redirect' => [(string) base64_decode(self::GIF), 302];
        yield 'another type' => ['<svg xmlns="http://www.w3.org/2000/svg"/>', 200];
    }

    #[DataProvider('badFiles')]
    public function test_a_failed_copy_keeps_the_address(string $body, int $status): void
    {
        Storage::fake('public');
        Http::fake(['*' => Http::response($body, $status)]);

        $article = $this->localize();

        self::assertStringContainsString('https://api.birchseek.com/m/', $article->html);
        self::assertStringStartsWith('https://api.birchseek.com/m/', (string) $article->featuredImage?->url);
        self::assertNull($article->featuredImage->path);
        self::assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_no_disk_keeps_the_addresses(): void
    {
        Http::fake();
        config(['birchseek.disk' => null]);

        self::assertStringContainsString('https://api.birchseek.com/m/', $this->localize()->html);
        Http::assertNothingSent();
    }

    private function article(): Article
    {
        return Article::fromPayload($this->payload()['article']);
    }

    private function localize(): Article
    {
        return $this->app->make(ImageLibrary::class)->localize($this->article());
    }
}
