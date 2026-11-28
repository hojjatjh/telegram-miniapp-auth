<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Validation;

use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;

final class InitDataParser
{
    /**
     * Parse the raw initData query string into a flat string map.
     *
     * @return array<string, string>
     */
    public function parse(string $initData): array
    {
        if (trim($initData) === '') {
            throw new InvalidInitDataException('Telegram initData is empty.');
        }

        parse_str($initData, $parsed);

        $data = [];
        foreach ($parsed as $key => $value) {
            // Nested or non-scalar fields are never part of valid initData.
            if (!is_string($key) || !is_string($value)) {
                throw new InvalidInitDataException('Telegram initData contains malformed fields.');
            }
            $data[$key] = $value;
        }

        if (!isset($data['hash']) || $data['hash'] === '') {
            throw new InvalidInitDataException('Telegram initData is missing the hash field.');
        }

        return $data;
    }
}