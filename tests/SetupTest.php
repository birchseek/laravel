<?php

namespace BirchSeek\Laravel\Tests;

use BirchSeek\Laravel\Webhook\DeliveryLog;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;

final class SetupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'file', 'filesystems.links' => []]);
    }

    public function test_a_complete_setup_passes(): void
    {
        $this->artisan('birchseek:check')
            ->expectsOutputToContain('https://example.com/birchseek/deliver')
            ->assertSuccessful();
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function problems(): iterable
    {
        yield 'no secret' => [['birchseek.secret' => null], 'BIRCHSEEK_SECRET'];
        yield 'no handler' => [['birchseek.handler' => null], 'handler'];
        yield 'a class that is no handler' => [['birchseek.handler' => self::class], 'handler'];
        yield 'an unknown disk' => [['birchseek.disk' => 'nope'], 'nope'];
        yield 'a cache that forgets' => [['birchseek.cache' => 'array'], 'array'];
        yield 'no storage link' => [['filesystems.links' => ['/nope' => '/files'], 'filesystems.disks.public.root' => '/files'], 'storage:link'];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    #[DataProvider('problems')]
    public function test_names_a_problem(array $config, string $expected): void
    {
        config($config);

        $this->artisan('birchseek:check')->expectsOutputToContain($expected)->assertFailed();
    }

    public function test_names_an_address_that_birch_seek_cannot_reach(): void
    {
        url()->forceRootUrl('http://localhost');

        $this->artisan('birchseek:check')->expectsOutputToContain('APP_URL')->assertFailed();
    }

    public function test_keeps_the_last_100_deliveries(): void
    {
        $log = new DeliveryLog(cache()->store('array'));

        foreach (range(1, 101) as $number) {
            $log->addSuccess("d$number", 'Title', ['id' => (string) $number]);
        }
        $log->addFailure('failed', 'Title', 'No');

        self::assertNull($log->findResult('d1'));
        self::assertNull($log->findResult('d2'));
        self::assertSame(['id' => '3'], $log->findResult('d3'));
        self::assertNull($log->findResult('failed'));
        self::assertNull($log->findResult(''));
        self::assertSame('failed', $log->latest()['id'] ?? null);
    }

    public function test_the_head_component_escapes_its_values(): void
    {
        $html = Blade::render('<x-birchseek::head :$title :$schema />', ['title' => 'A "b"', 'schema' => ['name' => '</script><b>']]);

        self::assertStringContainsString('{"name":"\u003C/script\u003E\u003Cb\u003E"}</script>', $html);
        self::assertStringContainsString('content="A &quot;b&quot;"', $html);
        self::assertStringNotContainsString('canonical', $html);
    }
}
