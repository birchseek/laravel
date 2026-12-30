<?php

namespace BirchSeek\Laravel\Tests;

use App\BirchSeek\SaveBlogPost;
use App\Models\BlogPost;
use BirchSeek\Laravel\Article;
use BirchSeek\Laravel\ArticleHandler;
use BirchSeek\Laravel\Stored;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

final class DeliveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Http::fake(['*' => Http::response('', 404)]);
    }

    public function test_refuses_a_bad_request(): void
    {
        $this->get('/birchseek/deliver')->assertStatus(405);
        $this->deliver(['event' => 'ping'], secret: 'whsec_wrong')->assertStatus(401);
        $this->deliver(['event' => 'other'])->assertStatus(400);
        $this->deliver(['event' => 'article.published', 'article' => ['id' => '1']])->assertStatus(400);
        config(['birchseek.secret' => null]);
        $this->deliver(['event' => 'ping'], secret: '')->assertStatus(401);
    }

    public function test_answers_a_ping(): void
    {
        $this->deliver(['event' => 'ping'])->assertOk()->assertExactJson(['ok' => true, 'receiver' => 'laravel/1.0.1']);
    }

    public function test_a_test_event_checks_the_setup_and_writes_nothing(): void
    {
        $this->deliver(['test' => true] + $this->payload())->assertOk()->assertExactJson(['ok' => true, 'test' => true]);
        self::assertSame(0, BlogPost::count());

        config(['birchseek.handler' => null]);
        $this->deliver(['test' => true] + $this->payload())->assertStatus(500)->assertJsonPath('ok', false);
    }

    public function test_a_new_article_is_a_draft_with_all_its_fields(): void
    {
        $this->deliver($this->payload())->assertOk()->assertExactJson([
            'ok' => true, 'id' => '1', 'status' => 'draft', 'url' => 'https://example.com/blog/how-to-choose-a-reporting-tool',
        ]);

        $post = BlogPost::sole();
        self::assertNull($post->published_at);
        self::assertSame(['reporting', 'buying guides'], $post->tags);
        self::assertStringContainsString('<iframe src="https://www.youtube-nocookie.com/embed/', $post->html());
        self::assertStringContainsString('<table>', $post->html());
        self::assertStringNotContainsString('<h1>', $post->html());
    }

    public function test_an_update_keeps_what_a_person_set(): void
    {
        $this->deliver($this->payload());
        BlogPost::sole()->update(['slug' => 'mine', 'author' => 'Me', 'tags' => ['mine'], 'published_at' => '2026-01-01', 'title' => 'Old']);

        $this->deliver($this->payload())->assertJson(['id' => '1', 'status' => 'published', 'url' => 'https://example.com/blog/mine']);

        $post = BlogPost::sole();
        self::assertSame(['How to choose a reporting tool', 'Me', ['mine']], [$post->title, $post->author, $post->tags]);
    }

    public function test_a_deleted_entry_comes_back_and_a_taken_slug_gets_a_number(): void
    {
        $this->deliver($this->payload());
        BlogPost::sole()->update(['birchseek_id' => null]);

        $this->deliver($this->payload())->assertJson(['status' => 'draft', 'url' => 'https://example.com/blog/how-to-choose-a-reporting-tool-2']);
    }

    public function test_a_repeated_delivery_writes_nothing(): void
    {
        $first = $this->deliver($this->payload(), id: 'a')->json();
        BlogPost::sole()->update(['title' => 'Mine']);

        self::assertSame($first, $this->deliver($this->payload(), id: 'a')->json());
        self::assertSame('Mine', BlogPost::sole()->title);
    }

    public function test_an_error_answers_500_with_no_detail_and_the_next_try_works(): void
    {
        $this->app->bind(FailingHandler::class);
        config(['birchseek.handler' => FailingHandler::class]);
        $this->deliver($this->payload(), id: 'a')->assertStatus(500)->assertDontSee('password');

        config(['birchseek.handler' => SaveBlogPost::class]);
        $this->deliver($this->payload(), id: 'a')->assertOk();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function deliver(array $payload, ?string $id = null, string $secret = self::SECRET): TestResponse
    {
        $body = (string) json_encode($payload);
        $time = time();

        return $this->call('POST', '/birchseek/deliver', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_BIRCHSEEK_SIGNATURE' => "t=$time,v1=".hash_hmac('sha256', "$time.$body", $secret),
            'HTTP_X_BIRCHSEEK_DELIVERY_ID' => $id ?? uniqid(),
        ], content: $body);
    }
}

final class FailingHandler implements ArticleHandler
{
    public function handle(Article $article): Stored
    {
        throw new \RuntimeException('password=1');
    }
}
