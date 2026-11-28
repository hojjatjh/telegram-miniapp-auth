<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\DTO;

use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;

final class InitData
{
    /**
     * @param array<string, string> $raw
     */
    public function __construct(
        public readonly ?TelegramUser $user,
        public readonly int $authDate,
        public readonly ?string $queryId = null,
        public readonly ?string $startParam = null,
        public readonly ?string $chatType = null,
        public readonly ?string $chatInstance = null,
        public readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, string> $data
     */
    public static function fromArray(array $data): self
    {
        $user = null;

        if (isset($data['user']) && $data['user'] !== '') {
            $decoded = json_decode($data['user'], true);
            if (!is_array($decoded)) {
                throw new InvalidInitDataException('Telegram user payload is not valid JSON.');
            }
            $user = TelegramUser::fromArray($decoded);
        }

        return new self(
            user: $user,
            authDate: (int) ($data['auth_date'] ?? 0),
            queryId: $data['query_id'] ?? null,
            startParam: $data['start_param'] ?? null,
            chatType: $data['chat_type'] ?? null,
            chatInstance: $data['chat_instance'] ?? null,
            raw: $data,
        );
    }
}