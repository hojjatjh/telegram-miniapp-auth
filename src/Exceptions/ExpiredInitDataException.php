<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Exceptions;

use RuntimeException;

final class ExpiredInitDataException extends RuntimeException
{
    public function __construct(string $message = 'Telegram initData has expired.')
    {
        parent::__construct($message);
    }
}