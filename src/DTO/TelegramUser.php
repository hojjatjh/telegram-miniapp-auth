<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\DTO;

use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;
use Illuminate\Contracts\Auth\Authenticatable;

final class TelegramUser implements Authenticatable
{
    public function __construct(
        public readonly int $id,
        public readonly string $firstName,
        public readonly bool $isBot = false,
        public readonly ?string $lastName = null,
        public readonly ?string $username = null,
        public readonly ?string $languageCode = null,
        public readonly bool $isPremium = false,
        public readonly ?bool $allowsWriteToPm = null,
        public readonly ?string $photoUrl = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['id']) || !is_numeric($data['id']) || !isset($data['first_name']) || !is_string($data['first_name'])) {
            throw new InvalidInitDataException('Telegram user payload is malformed.');
        }

        return new self(
            id: (int) $data['id'],
            firstName: $data['first_name'],
            isBot: (bool) ($data['is_bot'] ?? false),
            lastName: self::optionalString($data, 'last_name'),
            username: self::optionalString($data, 'username'),
            languageCode: self::optionalString($data, 'language_code'),
            isPremium: (bool) ($data['is_premium'] ?? false),
            allowsWriteToPm: isset($data['allows_write_to_pm']) ? (bool) $data['allows_write_to_pm'] : null,
            photoUrl: self::optionalString($data, 'photo_url'),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function optionalString(array $data, string $key): ?string
    {
        return isset($data[$key]) && is_string($data[$key]) ? $data[$key] : null;
    }

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthIdentifier(): int
    {
        return $this->id;
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getRememberToken(): string
    {
        return '';
    }

    public function setRememberToken($value): void
    {
        // Stateless user: remember tokens are never persisted.
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}