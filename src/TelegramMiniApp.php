<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth;

use Hojjatjh\TelegramMiniAppAuth\DTO\InitData;
use Hojjatjh\TelegramMiniAppAuth\DTO\TelegramUser;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;
use Hojjatjh\TelegramMiniAppAuth\Validation\InitDataValidator;
use Illuminate\Http\Request;

final class TelegramMiniApp
{
    public function __construct(private readonly InitDataValidator $validator)
    {
    }

    public function validate(string $initData): InitData
    {
        return $this->validator->validate($initData);
    }

    public function user(string $initData): ?TelegramUser
    {
        return $this->validate($initData)->user;
    }

    public function fromRequest(Request $request): InitData
    {
        return $this->validate(self::extractInitData($request));
    }

    /**
     * Telegram recommends "Authorization: tma <initData>"; the custom header
     * and body field are supported as fallbacks for older clients.
     */
    public static function extractInitData(Request $request): string
    {
        $authorization = (string) $request->headers->get('Authorization', '');
        if (str_starts_with($authorization, 'tma ')) {
            return substr($authorization, 4);
        }

        $header = $request->headers->get('X-Telegram-Init-Data');
        if (is_string($header) && $header !== '') {
            return $header;
        }

        $input = $request->input('initData');
        if (is_string($input) && $input !== '') {
            return $input;
        }

        throw new InvalidInitDataException('No Telegram initData found in the request.');
    }
}