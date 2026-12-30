<?php

namespace BirchSeek\Laravel\Setup;

use BirchSeek\Laravel\ArticleHandler;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * Reads config/birchseek.php and finds what is wrong with it.
 */
final class Setup
{
    public function __construct(
        private readonly Repository $config,
        private readonly Container $container,
        private readonly UrlGenerator $urls
    ) {}

    public function secret(): string
    {
        return trim((string) $this->config->get('birchseek.secret'));
    }

    public function endpoint(): string
    {
        // BirchSeek posts over https only.
        return (string) preg_replace('~^http:~', 'https:', $this->urls->to((string) $this->config->get('birchseek.path')));
    }

    /**
     * @throws SetupError
     */
    public function handler(): ArticleHandler
    {
        $class = (string) $this->config->get('birchseek.handler');

        if (! is_a($class, ArticleHandler::class, true)) {
            throw new SetupError('Set "handler" in config/birchseek.php to a class that implements '.ArticleHandler::class.'.');
        }

        return $this->container->make($class);
    }

    /**
     * What stops an article. Without these, a delivery can work.
     *
     * @throws SetupError
     */
    public function check(): void
    {
        $this->handler();
        $disk = $this->config->get('birchseek.disk');

        if ($disk !== null && ! is_array($this->config->get("filesystems.disks.$disk"))) {
            throw new SetupError("Set \"disk\" in config/birchseek.php to a disk of config/filesystems.php. \"$disk\" is not one.");
        }
    }

    /**
     * What makes a wrong page, or saves an article again, although a delivery works.
     *
     * @return list<string>
     */
    public function warnings(): array
    {
        $warnings = [];
        $host = (string) parse_url($this->endpoint(), PHP_URL_HOST);

        if ($host === 'localhost' || ! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP)) {
            $warnings[] = "Set APP_URL to the public address of the site. BirchSeek cannot reach \"$host\".";
        }

        $store = $this->config->get('birchseek.cache') ?? $this->config->get('cache.default');
        $driver = $this->config->get("cache.stores.$store.driver");

        if (in_array($driver, [null, 'array', 'null'], true)) {
            $warnings[] = "The cache store \"$store\" forgets each delivery. Set \"cache\" in config/birchseek.php to a store that lasts.";
        }

        $root = $this->config->get('filesystems.disks.'.$this->config->get('birchseek.disk').'.root');

        foreach ((array) $this->config->get('filesystems.links', []) as $link => $target) {
            if ($target === $root && ! file_exists($link)) {
                $warnings[] = 'The site cannot show the copied images. Run: php artisan storage:link';
            }
        }

        return $warnings;
    }
}
