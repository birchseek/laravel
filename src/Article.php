<?php

namespace BirchSeek\Laravel;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

/**
 * An article from BirchSeek. The body has no opening h1 with the title, because the page prints the title.
 */
final readonly class Article
{
    /**
     * @param  string  $id  A UUID. The same article has the same ID in each delivery
     * @param  list<string>  $tags
     * @param  ?CarbonImmutable  $refreshedOn  The day of the last refresh, or null before the first one
     * @param  list<Image>  $images  The images that are in the body
     * @param  list<array{question: string, answer: string}>  $faq  Also in the body
     * @param  list<Citation>  $citations  Also in the body, under "Sources"
     * @param  ?array<string, mixed>  $schema  The JSON-LD graph
     * @param  array<string, mixed>  $data  The article as BirchSeek sent it
     */
    private function __construct(
        public string $id,
        public string $title,
        public string $slug,
        public string $html,
        public string $markdown,
        public string $excerpt,
        public string $seoTitle,
        public string $seoDescription,
        public string $keyword,
        public string $locale,
        public string $author,
        public array $tags,
        public CarbonImmutable $publishedAt,
        public ?CarbonImmutable $refreshedOn,
        public ?Image $featuredImage,
        public array $images,
        public ?Video $video,
        public array $faq,
        public array $citations,
        public ?array $schema,
        public array $data
    ) {}

    /**
     * @param  mixed  $data  The key "article" of the payload
     *
     * @throws InvalidPayload
     */
    public static function fromPayload(mixed $data): self
    {
        if (! is_array($data)) {
            throw new InvalidPayload('The article is missing.');
        }
        $id = strtolower(self::text($data, 'id'));
        if (! preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', $id)) {
            throw new InvalidPayload('article.id is not a UUID.');
        }
        foreach (['title', 'slug', 'html', 'markdown'] as $field) {
            if (self::text($data, $field) === '') {
                throw new InvalidPayload("article.$field is missing.");
            }
        }
        $title = self::text($data, 'title');
        $meta = self::map($data, 'meta');

        return new self(
            id: $id,
            title: $title,
            slug: self::text($data, 'slug'),
            html: OpeningHeading::removeFromHtml(self::text($data, 'html'), $title),
            markdown: OpeningHeading::removeFromMarkdown(self::text($data, 'markdown'), $title),
            excerpt: self::text($data, 'excerpt'),
            seoTitle: self::text($meta, 'title') ?: $title,
            seoDescription: self::text($meta, 'description'),
            keyword: self::text($data, 'keyword'),
            locale: self::text($data, 'locale') ?: 'en',
            author: self::text($data, 'author'),
            tags: self::tags($data),
            publishedAt: self::date($data, 'published_at') ?? self::date($data, 'publish_date') ?? CarbonImmutable::now(),
            refreshedOn: self::date($data, 'updated_date'),
            featuredImage: self::image(self::map($data, 'featured_image')),
            images: array_values(array_filter(array_map(self::image(...), self::rows($data, 'images')))),
            video: self::video(self::map($data, 'video')),
            faq: array_map(
                static fn (array $row): array => ['question' => self::text($row, 'question'), 'answer' => self::text($row, 'answer')],
                self::rows($data, 'faq')
            ),
            citations: array_map(self::citation(...), self::rows($data, 'citations')),
            schema: self::map($data, 'schema') ?: null,
            data: $data
        );
    }

    /**
     * @internal
     *
     * @param  list<Image>  $images
     */
    public function withImages(string $html, string $markdown, ?Image $featuredImage, array $images): self
    {
        return new self(...array_replace(get_object_vars($this), compact('html', 'markdown', 'featuredImage', 'images')));
    }

    /**
     * @param  array<mixed>  $data
     */
    private static function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    /**
     * @param  array<mixed>  $data
     */
    private static function number(array $data, string $key): ?int
    {
        return is_int($data[$key] ?? null) ? $data[$key] : null;
    }

    /**
     * @param  array<mixed>  $data
     * @return array<string, mixed>
     */
    private static function map(array $data, string $key): array
    {
        return is_array($data[$key] ?? null) ? $data[$key] : [];
    }

    /**
     * @param  array<mixed>  $data
     * @return list<array<mixed>>
     */
    private static function rows(array $data, string $key): array
    {
        return array_values(array_filter(self::map($data, $key), is_array(...)));
    }

    /**
     * @param  array<mixed>  $data
     * @return list<string>
     */
    private static function tags(array $data): array
    {
        $tags = array_map(static fn (mixed $tag): string => is_string($tag) ? trim($tag) : '', self::map($data, 'tags'));

        return array_values(array_unique(array_filter($tags, static fn (string $tag): bool => $tag !== '')));
    }

    /**
     * @param  array<mixed>  $data
     */
    private static function date(array $data, string $key): ?CarbonImmutable
    {
        try {
            // Eloquent saves the clock time of a date, so the date must be in the time zone of the app.
            return self::text($data, $key) === ''
                ? null
                : CarbonImmutable::parse(self::text($data, $key))->setTimezone(date_default_timezone_get());
        } catch (InvalidFormatException) {
            return null;
        }
    }

    /**
     * @param  array<mixed>  $row
     */
    private static function image(array $row): ?Image
    {
        $url = self::text($row, 'url');
        $sha256 = strtolower(self::text($row, 'sha256'));

        return $url === '' ? null : new Image(
            $url,
            self::text($row, 'alt'),
            self::number($row, 'width'),
            self::number($row, 'height'),
            preg_match('/^[0-9a-f]{64}$/', $sha256) ? $sha256 : null
        );
    }

    /**
     * @param  array<mixed>  $row
     */
    private static function video(array $row): ?Video
    {
        $id = self::text($row, 'video_id');

        return $id === '' ? null : new Video($id, self::text($row, 'title'), self::text($row, 'url'), self::text($row, 'embed_url'));
    }

    /**
     * @param  array<mixed>  $row
     */
    private static function citation(array $row): Citation
    {
        return new Citation(
            self::text($row, 'claim_text'),
            self::text($row, 'source_url'),
            self::text($row, 'source_title'),
            self::text($row, 'verification_method') === 'substring' ? (self::text($row, 'source_quote') ?: null) : null,
            self::text($row, 'verification_status')
        );
    }
}
