<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Validation;

use Hojjatjh\TelegramMiniAppAuth\DTO\InitData;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\MissingBotTokenException;

final class InitDataValidator
{
    public function __construct(
        private readonly string $botToken,
        private readonly InitDataParser $parser = new InitDataParser(),
    ) {
        if ($this->botToken === '') {
            throw new MissingBotTokenException();
        }
    }

    /**
     * Verify the HMAC signature of raw initData.
     *
     * @see https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app
     */
    public function validate(string $initData): InitData
    {
        $data = $this->parser->parse($initData);

        $hash = $data['hash'];
        unset($data['hash']);
        ksort($data);

        $pairs = [];
        foreach ($data as $key => $value) {
            $pairs[] = $key . '=' . $value;
        }
        $checkString = implode("\n", $pairs);

        $secret = hash_hmac('sha256', $this->botToken, 'WebAppData', true);
        $expected = hash_hmac('sha256', $checkString, $secret);

        if (!hash_equals($expected, $hash)) {
            throw new InvalidInitDataException();
        }

        return InitData::fromArray($data);
    }
}