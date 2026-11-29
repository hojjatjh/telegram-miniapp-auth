<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Tests\Fixtures;

/**
 * Deterministic initData fixture signed with an independent implementation,
 * plus a helper to sign fresh payloads for expiry tests.
 */
final class InitDataFixture
{
    public const BOT_TOKEN = '123456789:AAFakeTestTokenForUnitTestsOnly-000000';

    public const VALID_INIT_DATA = 'auth_date=1700000000&query_id=AAHdF6IQAAAAAN0XohDhrOrc&user=%7B%22id%22%3A123456789%2C%22first_name%22%3A%22Hojjat%22%2C%22last_name%22%3A%22J%22%2C%22username%22%3A%22hojjatjh%22%2C%22language_code%22%3A%22fa%22%2C%22is_premium%22%3Atrue%2C%22allows_write_to_pm%22%3Atrue%7D&hash=5aa0dac0e1cef03ed86b3e71b80bcebad7f8c71115e698e136098eb231cf256d';

    public const USER_ID = 123456789;

    /**
     * @param array<string, string> $fields
     */
    public static function sign(array $fields, string $botToken = self::BOT_TOKEN): string
    {
        ksort($fields);

        $pairs = [];
        foreach ($fields as $key => $value) {
            $pairs[] = $key . '=' . $value;
        }

        $secret = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $fields['hash'] = hash_hmac('sha256', implode("\n", $pairs), $secret);

        return http_build_query($fields);
    }
}