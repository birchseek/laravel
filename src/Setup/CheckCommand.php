<?php

namespace BirchSeek\Laravel\Setup;

use BirchSeek\Laravel\Webhook\DeliveryLog;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

final class CheckCommand extends Command
{
    protected $signature = 'birchseek:check';

    protected $description = 'Check the BirchSeek setup and show the last delivery';

    public function handle(Setup $setup, DeliveryLog $log): int
    {
        $this->components->twoColumnDetail('Endpoint URL', $setup->endpoint());
        $this->components->twoColumnDetail('Last delivery', $this->lastDelivery($log));

        $problems = $this->problems($setup);

        foreach ($problems as $problem) {
            $this->components->error($problem);
        }

        if ($problems) {
            return self::FAILURE;
        }

        $this->components->info('The setup is complete. In BirchSeek, click "Send a test" on the Webhook connector.');

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function problems(Setup $setup): array
    {
        $problems = $setup->secret() === ''
            ? ['Set BIRCHSEEK_SECRET in .env to the signing secret of the Webhook connector in BirchSeek.']
            : [];

        try {
            $setup->check();
        } catch (SetupError $e) {
            $problems[] = $e->getMessage();
        }

        return [...$problems, ...$setup->warnings()];
    }

    private function lastDelivery(DeliveryLog $log): string
    {
        $delivery = $log->latest();

        if ($delivery === null) {
            return 'No article received yet';
        }

        $result = $delivery['accepted'] ? $delivery['result']['status'] : 'failed: '.$delivery['result']['error'];

        return CarbonImmutable::createFromTimestampUTC($delivery['received'])->toDateTimeString()." UTC, \"{$delivery['title']}\", $result";
    }
}
