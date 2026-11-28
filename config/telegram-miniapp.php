<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Bot token
    |--------------------------------------------------------------------------
    | The token of the bot that owns the Mini App. Used to derive the HMAC
    | secret key and verify that initData really comes from Telegram.
    */
    'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Max age (seconds)
    |--------------------------------------------------------------------------
    | Reject initData older than this many seconds to limit replay attacks.
    | Set to 0 to disable the freshness check (not recommended).
    */
    'max_age' => (int) env('TELEGRAM_MINIAPP_MAX_AGE', 86400),
];