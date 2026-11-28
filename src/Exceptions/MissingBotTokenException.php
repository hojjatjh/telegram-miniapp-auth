<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Exceptions;

use RuntimeException;

final class MissingBotTokenException extends RuntimeException
{
    public function __construct(string $message = 'Telegram bot token is not configured. Set TELEGRAM_BOT_TOKEN in your .env file.')
    {
        parent::__construct($message);
    }
}