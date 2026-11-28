<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Exceptions;

use RuntimeException;

final class InvalidInitDataException extends RuntimeException
{
    public function __construct(string $message = 'Telegram initData is invalid or has been tampered with.')
    {
        parent::__construct($message);
    }
}