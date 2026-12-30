<?php

namespace BirchSeek\Laravel;

use BirchSeek\Laravel\Images\ImageLibrary;
use BirchSeek\Laravel\Setup\CheckCommand;
use BirchSeek\Laravel\Webhook\DeliverController;
use BirchSeek\Laravel\Webhook\DeliveryLog;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class BirchSeekServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/birchseek.php', 'birchseek');

        $this->app->when(ImageLibrary::class)->needs('$disk')->giveConfig('birchseek.disk');
        $this->app->when(ImageLibrary::class)->needs('$folder')->giveConfig('birchseek.folder');
        $this->app->bind(
            DeliveryLog::class,
            fn (Application $app) => new DeliveryLog($app->make('cache')->store($app->make('config')->get('birchseek.cache')))
        );
    }

    public function boot(): void
    {
        // No middleware group, so there is no session and no CSRF check: the signature proves the sender.
        Route::post((string) $this->app->make('config')->get('birchseek.path'), DeliverController::class)->name('birchseek.deliver');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'birchseek');

        if ($this->app->runningInConsole()) {
            $this->commands([CheckCommand::class]);
            $this->publishStubs();
        }
    }

    private function publishStubs(): void
    {
        $stubs = __DIR__.'/../stubs';

        $this->publishes([__DIR__.'/../config/birchseek.php' => $this->app->configPath('birchseek.php')], 'birchseek-config');

        $this->publishes([
            "$stubs/starter/BlogPost.php" => $this->app->path('Models/BlogPost.php'),
            "$stubs/starter/SaveBlogPost.php" => $this->app->path('BirchSeek/SaveBlogPost.php'),
            "$stubs/starter/show.blade.php" => $this->app->resourcePath('views/blog/show.blade.php'),
        ], 'birchseek-starter');
        $this->publishesMigrations(["$stubs/starter/migrations" => $this->app->databasePath('migrations')], 'birchseek-starter');

        $this->publishes(["$stubs/filament" => $this->app->path('Filament/Resources/BlogPosts')], 'birchseek-filament');
    }
}
