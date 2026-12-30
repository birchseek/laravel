<?php

namespace BirchSeek\Laravel\Tests;

use BirchSeek\Laravel\Article;
use BirchSeek\Laravel\InvalidPayload;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArticleTest extends TestCase
{
    private const VALID = ['id' => '0197F9C8-1a2b-7d4e-8f3c-5b6a7c8d9e0f', 'title' => ' Title ', 'slug' => 'title', 'html' => '<p>Text</p>', 'markdown' => 'Text'];

    public function test_reads_the_fields(): void
    {
        $article = Article::fromPayload(json_decode((string) file_get_contents(__DIR__.'/article.json'), true)['article']);

        self::assertSame('How to choose a reporting tool', $article->title);
        self::assertStringStartsWith('<p>A team', $article->html);
        self::assertStringStartsWith('A team', $article->markdown);
        self::assertSame('How to choose a reporting tool: a test you can do in a day', $article->seoTitle);
        self::assertSame(['reporting', 'buying guides'], $article->tags);
        self::assertSame('2026-12-27T09:30:00+00:00', $article->publishedAt->utc()->toIso8601String());
        self::assertNull($article->refreshedOn);
        self::assertSame(1376, $article->featuredImage?->width);
        self::assertSame('A draft on its way to a website', $article->images[0]->alt);
        self::assertSame('dQw4w9WgXcQ', $article->video?->id);
        self::assertSame('Two weeks shows most of the weekly tasks.', $article->faq[0]['answer']);
        self::assertSame('IANA', $article->citations[0]->sourceTitle);
        self::assertSame('https://schema.org', $article->schema['@context'] ?? null);
        self::assertArrayHasKey('frontmatter', $article->data);
    }

    public function test_missing_fields_are_empty(): void
    {
        $article = Article::fromPayload(self::VALID + ['tags' => ['a', ' a ', '', 3, 'b'], 'images' => ['broken', ['alt' => 'no address']], 'published_at' => 'broken']);

        self::assertSame('0197f9c8-1a2b-7d4e-8f3c-5b6a7c8d9e0f', $article->id);
        self::assertSame('Title', $article->seoTitle);
        self::assertSame(['a', 'b'], $article->tags);
        self::assertSame([], $article->images);
        self::assertNull($article->schema);
        self::assertEqualsWithDelta(time(), $article->publishedAt->getTimestamp(), 5);
    }

    public function test_dates_are_in_the_time_zone_of_the_app(): void
    {
        $before = date_default_timezone_get();
        date_default_timezone_set('Asia/Tokyo');

        try {
            $article = Article::fromPayload(self::VALID + ['published_at' => '2026-01-02T20:00:00.000Z', 'updated_date' => '2026-02-03']);
        } finally {
            date_default_timezone_set($before);
        }

        self::assertSame('2026-01-03 05:00:00', $article->publishedAt->toDateTimeString());
        self::assertSame('2026-02-03 00:00:00', $article->refreshedOn?->toDateTimeString());
    }

    public function test_gives_a_quote_only_when_it_is_on_the_source_page(): void
    {
        $citation = ['claim_text' => 'Claim', 'source_quote' => 'Quote'];
        $article = Article::fromPayload(self::VALID + ['citations' => [
            ['verification_method' => 'substring'] + $citation,
            ['verification_method' => 'model'] + $citation,
        ]]);

        self::assertSame(['Quote', null], array_column($article->citations, 'quote'));
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function headings(): iterable
    {
        yield 'the title' => ["Tom & Jerry's", 'html', "<h1>Tom &amp; jerry's</h1>\n<p>Text</p>", '<p>Text</p>'];
        yield 'another h1' => ['Title', 'html', '<h1>Other</h1><p>Text</p>', '<h1>Other</h1><p>Text</p>'];
        yield 'a later h1' => ['Title', 'html', '<p>Text</p><h1>Title</h1>', '<p>Text</p><h1>Title</h1>'];
        yield 'the title in Markdown' => ['Learn C#', 'markdown', "# learn C# ##\n\nText", 'Text'];
        yield 'an entity in Markdown' => ['Use <b> & co', 'markdown', "# Use &lt;b> & co\n\nText", 'Text'];
        yield 'another h1 in Markdown' => ['Title', 'markdown', "# Other\n\nText", "# Other\n\nText"];
        yield 'an h2 in Markdown' => ['Title', 'markdown', "## Title\n\nText", "## Title\n\nText"];
    }

    #[DataProvider('headings')]
    public function test_takes_out_an_opening_h1_that_repeats_the_title(string $title, string $field, string $body, string $expected): void
    {
        self::assertSame($expected, Article::fromPayload(['title' => $title, $field => $body] + self::VALID)->$field);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalid(): iterable
    {
        yield 'no article' => [null];
        yield 'bad id' => [['id' => '1'] + self::VALID];
        yield 'no title' => [['title' => ' '] + self::VALID];
        yield 'html is a list' => [['html' => []] + self::VALID];
    }

    #[DataProvider('invalid')]
    public function test_refuses_a_bad_article(mixed $data): void
    {
        $this->expectException(InvalidPayload::class);
        Article::fromPayload($data);
    }
}
