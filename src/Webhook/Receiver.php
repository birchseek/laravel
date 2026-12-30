<?php

namespace BirchSeek\Laravel\Webhook;

use BirchSeek\Laravel\Article;
use BirchSeek\Laravel\Images\ImageLibrary;
use BirchSeek\Laravel\InvalidPayload;
use BirchSeek\Laravel\Setup\Setup;
use BirchSeek\Laravel\Setup\SetupError;
use Illuminate\Contracts\Debug\ExceptionHandler;

/**
 * Checks a delivery and gives the answer for it. The rules are at https://birchseek.com/docs/webhook/
 */
final class Receiver
{
    private const NAME = 'laravel/1.0.0';

    public function __construct(
        private readonly Setup $setup,
        private readonly ImageLibrary $images,
        private readonly DeliveryLog $log,
        private readonly ExceptionHandler $exceptions
    ) {}

    public function handle(string $signature, string $deliveryId, string $body): Answer
    {
        if (! Signature::isValid($signature, $body, $this->setup->secret(), time())) {
            return Answer::error(401, 'The signature is not valid.');
        }

        $payload = json_decode($body, true);

        if (! is_array($payload)) {
            return Answer::error(400, 'The body is not valid JSON.');
        }

        return match ($payload['event'] ?? null) {
            'ping' => Answer::ok(['receiver' => self::NAME]),
            'article.published' => $this->receiveArticle($payload, $deliveryId),
            default => Answer::error(400, 'The event is not known.'),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function receiveArticle(array $payload, string $deliveryId): Answer
    {
        try {
            $article = Article::fromPayload($payload['article'] ?? null);

            if (($payload['test'] ?? false) === true) {
                $this->setup->check();

                return Answer::ok(['test' => true]);
            }

            return $this->log->locked(fn () => $this->save($article, $deliveryId));
        } catch (InvalidPayload $e) {
            return Answer::error(400, $e->getMessage());
        } catch (SetupError $e) {
            return Answer::error(500, $e->getMessage());
        } catch (\Throwable $e) {
            $this->exceptions->report($e);

            return Answer::error(500, 'The site could not save the article.');
        }
    }

    private function save(Article $article, string $deliveryId): Answer
    {
        if ($result = $this->log->findResult($deliveryId)) {
            return Answer::ok($result);
        }

        try {
            $this->setup->check();
            $result = $this->setup->handler()->handle($this->images->localize($article))->toArray();
        } catch (\Throwable $e) {
            $this->log->addFailure($deliveryId, $article->title, $e->getMessage());

            throw $e;
        }

        $this->log->addSuccess($deliveryId, $article->title, $result);

        return Answer::ok($result);
    }
}
