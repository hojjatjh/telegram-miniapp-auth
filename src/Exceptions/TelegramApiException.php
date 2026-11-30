<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Exceptions;

use RuntimeException;

final class TelegramApiException extends RuntimeException
{
    public function __construct(
        string $message = 'Telegram Bot API request failed.',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
