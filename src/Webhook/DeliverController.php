<?php

namespace BirchSeek\Laravel\Webhook;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeliverController
{
    public function __invoke(Request $request, Receiver $receiver): JsonResponse
    {
        $answer = $receiver->handle(
            (string) $request->header('X-BirchSeek-Signature'),
            (string) $request->header('X-BirchSeek-Delivery-Id'),
            $request->getContent()
        );

        return new JsonResponse(
            $answer->body,
            $answer->status,
            ['Cache-Control' => 'no-store'],
            JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }
}
