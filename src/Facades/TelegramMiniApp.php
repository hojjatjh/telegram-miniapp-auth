<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Hojjatjh\TelegramMiniAppAuth\DTO\InitData validate(string $initData)
 * @method static \Hojjatjh\TelegramMiniAppAuth\DTO\TelegramUser|null user(string $initData)
 * @method static \Hojjatjh\TelegramMiniAppAuth\DTO\InitData fromRequest(\Illuminate\Http\Request $request)
 *
 * @see \Hojjatjh\TelegramMiniAppAuth\TelegramMiniApp
 */
final class TelegramMiniApp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Hojjatjh\TelegramMiniAppAuth\TelegramMiniApp::class;
    }
}