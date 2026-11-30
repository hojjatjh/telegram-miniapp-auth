<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Tests\Unit;

use Hojjatjh\TelegramMiniAppAuth\Api\TelegramApi;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\MissingBotTokenException;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\TelegramApiException;
use Hojjatjh\TelegramMiniAppAuth\Tests\TestCase;
use Illuminate\Support\Facades\Http;

final class TelegramApiTest extends TestCase
{
    public function test_sends_a_plain_message(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 7]]),
        ]);

        $result = (new TelegramApi('123456:AAExampleToken'))->sendMessage(759869599, 'order received');

        self::assertTrue($result['ok']);
        Http::assertSent(function ($request): bool {
            return str_ends_with($request->url(), '/bot123456:AAExampleToken/sendMessage')
                && $request['chat_id'] === 759869599
                && $request['text'] === 'order received';
        });
    }

    public function test_throws_when_telegram_rejects_the_message(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Bad Request: chat not found'], 400),
        ]);

        $this->expectException(TelegramApiException::class);
        $this->expectExceptionMessage('Bad Request: chat not found');

        (new TelegramApi('123456:AAExampleToken'))->sendMessage(759869599, 'hi');
    }

    public function test_requires_a_bot_token(): void
    {
        $this->expectException(MissingBotTokenException::class);

        new TelegramApi('');
    }
}
