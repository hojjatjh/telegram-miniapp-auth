<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Tests;

use Hojjatjh\TelegramMiniAppAuth\TelegramMiniAppAuthServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [TelegramMiniAppAuthServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('telegram-miniapp.bot_token', Fixtures\InitDataFixture::BOT_TOKEN);
        $app['config']->set('telegram-miniapp.max_age', 0);
        $app['config']->set('auth.guards.tma', ['driver' => 'telegram-miniapp', 'provider' => null]);
    }
}