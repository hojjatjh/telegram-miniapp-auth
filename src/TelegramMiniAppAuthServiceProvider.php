<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth;

use Hojjatjh\TelegramMiniAppAuth\Api\TelegramApi;
use Hojjatjh\TelegramMiniAppAuth\Auth\TelegramMiniAppGuard;
use Hojjatjh\TelegramMiniAppAuth\Validation\InitDataValidator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

final class TelegramMiniAppAuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/telegram-miniapp.php', 'telegram-miniapp');

        $this->app->singleton(InitDataValidator::class, static fn ($app): InitDataValidator => new InitDataValidator(
            (string) $app['config']->get('telegram-miniapp.bot_token', ''),
            (int) $app['config']->get('telegram-miniapp.max_age', 86400),
        ));

        $this->app->singleton(TelegramMiniApp::class, static fn ($app): TelegramMiniApp => new TelegramMiniApp(
            $app->make(InitDataValidator::class),
        ));

        $this->app->singleton(TelegramApi::class, static fn ($app): TelegramApi => new TelegramApi(
            (string) $app['config']->get('telegram-miniapp.bot_token', ''),
        ));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/telegram-miniapp.php' => config_path('telegram-miniapp.php'),
            ], 'telegram-miniapp-config');
        }

        Auth::extend('telegram-miniapp', static fn ($app, string $name, array $config): TelegramMiniAppGuard => new TelegramMiniAppGuard(
            $app->make(TelegramMiniApp::class),
            $app['request'],
        ));
    }
}