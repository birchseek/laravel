<?php

namespace BirchSeek\Laravel\Tests;

use App\BirchSeek\SaveBlogPost;
use BirchSeek\Laravel\BirchSeekServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    use RefreshDatabase;

    protected const SECRET = 'whsec_test';

    protected function setUp(): void
    {
        parent::setUp();
        url()->forceRootUrl('https://example.com');
        url()->forceScheme('https');
    }

    protected function getPackageProviders($app): array
    {
        return [BirchSeekServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'database.default' => 'testing',
            'birchseek.secret' => self::SECRET,
            'birchseek.handler' => SaveBlogPost::class,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../stubs/starter/migrations');
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/article.json'), true);
    }
}
