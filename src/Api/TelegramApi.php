<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Api;

use Hojjatjh\TelegramMiniAppAuth\Exceptions\MissingBotTokenException;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\TelegramApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Minimal Telegram Bot API client: one method, sendMessage.
 *
 * No keyboards, no media — a tiny surface for tests and simple flows.
 *
 * @see https://core.telegram.org/bots/api#sendmessage
 */
final class TelegramApi
{
    public function __construct(
        private readonly string $botToken,
    ) {
        if ($this->botToken === '') {
            throw new MissingBotTokenException();
        }
    }

    /**
     * Send a plain text message to a chat or user.
     *
     * @param  int|string  $chatId  Telegram chat or user id
     * @param  array<string, mixed>  $options  extra Bot API fields, e.g. ['parse_mode' => 'HTML']
     * @return array<string, mixed>  the decoded Telegram response
     *
     * @throws TelegramApiException when Telegram answers ok=false or is unreachable
     */
    public function sendMessage(int|string $chatId, string $text, array $options = []): array
    {
        try {
            $response = Http::asJson()->post(
                "https://api.telegram.org/bot{$this->botToken}/sendMessage",
                ['chat_id' => $chatId, 'text' => $text] + $options,
            );
        } catch (ConnectionException $e) {
            throw new TelegramApiException('Could not reach the Telegram Bot API.', 0, $e);
        }

        $payload = (array) $response->json();

        if (($payload['ok'] ?? false) !== true) {
            throw new TelegramApiException((string) ($payload['description'] ?? 'Telegram Bot API request failed.'));
        }

        return $payload;
    }
}
