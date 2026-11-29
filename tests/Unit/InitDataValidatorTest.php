<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Tests\Unit;

use Hojjatjh\TelegramMiniAppAuth\Exceptions\ExpiredInitDataException;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\MissingBotTokenException;
use Hojjatjh\TelegramMiniAppAuth\Tests\Fixtures\InitDataFixture;
use Hojjatjh\TelegramMiniAppAuth\Validation\InitDataValidator;
use PHPUnit\Framework\TestCase;

final class InitDataValidatorTest extends TestCase
{
    public function test_accepts_valid_init_data(): void
    {
        $validator = new InitDataValidator(InitDataFixture::BOT_TOKEN, 0);

        $initData = $validator->validate(InitDataFixture::VALID_INIT_DATA);

        self::assertNotNull($initData->user);
        self::assertSame(InitDataFixture::USER_ID, $initData->user->id);
        self::assertSame('hojjatjh', $initData->user->username);
        self::assertSame('Hojjat', $initData->user->firstName);
        self::assertTrue($initData->user->isPremium);
        self::assertSame(1700000000, $initData->authDate);
        self::assertSame('AAHdF6IQAAAAAN0XohDhrOrc', $initData->queryId);
    }

    public function test_rejects_tampered_payload(): void
    {
        $tampered = str_replace('123456789', '999999999', InitDataFixture::VALID_INIT_DATA);
        $validator = new InitDataValidator(InitDataFixture::BOT_TOKEN, 0);

        $this->expectException(InvalidInitDataException::class);
        $validator->validate($tampered);
    }

    public function test_rejects_wrong_bot_token(): void
    {
        $validator = new InitDataValidator('987654321:AAWrongTokenWrongTokenWrongToken-000000', 0);

        $this->expectException(InvalidInitDataException::class);
        $validator->validate(InitDataFixture::VALID_INIT_DATA);
    }

    public function test_rejects_missing_hash(): void
    {
        $validator = new InitDataValidator(InitDataFixture::BOT_TOKEN, 0);

        $this->expectException(InvalidInitDataException::class);
        $validator->validate('auth_date=1700000000');
    }

    public function test_requires_bot_token(): void
    {
        $this->expectException(MissingBotTokenException::class);
        new InitDataValidator('');
    }

    public function test_rejects_expired_init_data(): void
    {
        $initData = InitDataFixture::sign([
            'auth_date' => (string) (time() - 7200),
            'user' => '{"id":123456789,"first_name":"Hojjat"}',
        ]);
        $validator = new InitDataValidator(InitDataFixture::BOT_TOKEN, 3600);

        $this->expectException(ExpiredInitDataException::class);
        $validator->validate($initData);
    }

    public function test_accepts_fresh_init_data(): void
    {
        $initData = InitDataFixture::sign([
            'auth_date' => (string) time(),
            'user' => '{"id":123456789,"first_name":"Hojjat"}',
        ]);
        $validator = new InitDataValidator(InitDataFixture::BOT_TOKEN, 3600);

        self::assertSame(InitDataFixture::USER_ID, $validator->validate($initData)->user?->id);
    }
    public function test_signature_field_is_part_of_the_hash(): void
    {
        // Real Telegram initData carries a signature field; it MUST stay in
        // the data-check-string and only hash is excluded.
        $fields = [
            'auth_date' => (string) time(),
            'query_id' => 'AAH-signature-test',
            'user' => '{"id":123456789,"first_name":"Hojjat"}',
            'signature' => 'C4s3vWE4OoTObvHbV66gkahC7p3IEXDZZ5aHrSbWLpQlnygJ9eehg8lbt-w-hlej7xEdLCAabpSuG3qIWDFdDw',
        ];
        ksort($fields);
        $pairs = [];
        foreach ($fields as $key => $value) {
            $pairs[] = $key . '=' . $value;
        }
        $secret = hash_hmac('sha256', InitDataFixture::BOT_TOKEN, 'WebAppData', true);
        $fields['hash'] = hash_hmac('sha256', implode("\n", $pairs), $secret);

        $validator = new InitDataValidator(InitDataFixture::BOT_TOKEN);

        self::assertSame(InitDataFixture::USER_ID, $validator->validate(http_build_query($fields))->user?->id);
    }
}
