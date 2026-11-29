<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Auth;

use Hojjatjh\TelegramMiniAppAuth\Exceptions\ExpiredInitDataException;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;
use Hojjatjh\TelegramMiniAppAuth\Exceptions\MissingBotTokenException;
use Hojjatjh\TelegramMiniAppAuth\TelegramMiniApp;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;

final class TelegramMiniAppGuard implements Guard
{
    private ?Authenticatable $user = null;
    private bool $resolved = false;

    public function __construct(
        private readonly TelegramMiniApp $miniApp,
        private readonly Request $request,
    ) {
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function user(): ?Authenticatable
    {
        if ($this->resolved) {
            return $this->user;
        }

        $this->resolved = true;

        try {
            $this->user = $this->miniApp->fromRequest($this->request)->user;
        } catch (InvalidInitDataException | ExpiredInitDataException | MissingBotTokenException) {
            $this->user = null;
        }

        return $this->user;
    }

    public function id(): int|string|null
    {
        return $this->user()?->getAuthIdentifier();
    }

    /**
     * @param array<string, mixed> $credentials
     */
    public function validate(array $credentials = []): bool
    {
        $initData = $credentials['init_data'] ?? null;
        if (!is_string($initData)) {
            return false;
        }

        try {
            return $this->miniApp->validate($initData)->user !== null;
        } catch (InvalidInitDataException | ExpiredInitDataException | MissingBotTokenException) {
            return false;
        }
    }

    public function hasUser(): bool
    {
        return $this->user !== null;
    }

    public function setUser(Authenticatable $user): static
    {
        $this->user = $user;
        $this->resolved = true;

        return $this;
    }
}