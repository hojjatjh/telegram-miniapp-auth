<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth;

use Illuminate\Support\ServiceProvider;

final class TelegramMiniAppAuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/telegram-miniapp.php', 'telegram-miniapp');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/telegram-miniapp.php' => config_path('telegram-miniapp.php'),
            ], 'telegram-miniapp-config');
        }
    }
}