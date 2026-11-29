<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Http\Middleware;

use Closure;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\ExpiredInitDataException;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\MissingBotTokenException;
use Hojjatjh\TelegramMiniAppAuth\TelegramMiniApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ValidateTelegramMiniApp
{
    public function __construct(private readonly TelegramMiniApp $miniApp)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $initData = $this->miniApp->fromRequest($request);
        } catch (InvalidInitDataException | ExpiredInitDataException | MissingBotTokenException) {
            return new JsonResponse(['message' => 'Unauthorized.'], 401);
        }

        // Verified data is attached to the request only; nothing is persisted.
        $request->attributes->set('telegram_init_data', $initData);

        return $next($request);
    }
}