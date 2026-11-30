<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Tests\Unit;

use Hojjatjh\TelegramMiniAppAuth\DTO\TelegramUser;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;
use PHPUnit\Framework\TestCase;

final class TelegramUserTest extends TestCase
{
    public function test_maps_all_fields(): void
    {
        $user = TelegramUser::fromArray([
            'id' => 42,
            'first_name' => 'Sara',
            'last_name' => 'Ahmadi',
            'username' => 'sara',
            'language_code' => 'fa',
            'is_premium' => true,
            'allows_write_to_pm' => true,
            'photo_url' => 'https://t.me/i/userpic/320/sara.jpg',
        ]);

        self::assertSame(42, $user->id);
        self::assertSame('Sara', $user->firstName);
        self::assertSame('Ahmadi', $user->lastName);
        self::assertSame('sara', $user->username);
        self::assertSame('fa', $user->languageCode);
        self::assertTrue($user->isPremium);
        self::assertTrue($user->allowsWriteToPm);
        self::assertSame('https://t.me/i/userpic/320/sara.jpg', $user->photoUrl);
        self::assertFalse($user->isBot);
    }

    public function test_defaults_for_optional_fields(): void
    {
        $user = TelegramUser::fromArray(['id' => 7, 'first_name' => 'Ali']);

        self::assertNull($user->username);
        self::assertNull($user->lastName);
        self::assertNull($user->allowsWriteToPm);
        self::assertFalse($user->isPremium);
    }

    public function test_rejects_malformed_payload(): void
    {
        $this->expectException(InvalidInitDataException::class);
        TelegramUser::fromArray(['first_name' => 'NoId']);
    }

    public function test_exposes_auth_identifier(): void
    {
        $user = TelegramUser::fromArray(['id' => 7, 'first_name' => 'Ali']);

        self::assertSame('id', $user->getAuthIdentifierName());
        self::assertSame(7, $user->getAuthIdentifier());
        self::assertSame('', $user->getAuthPassword());
        self::assertSame('', $user->getRememberToken());
    }
}