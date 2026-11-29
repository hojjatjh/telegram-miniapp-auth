<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Tests\Feature;

use Hojjatjh\TelegramMiniAppAuth\Http\Middleware\ValidateTelegramMiniApp;
use Hojjatjh\TelegramMiniAppAuth\Tests\Fixtures\InitDataFixture;
use Hojjatjh\TelegramMiniAppAuth\Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

final class GuardTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        $router->get('/_test/me', static fn (): array => [
            'id' => Auth::guard('tma')->id(),
            'username' => Auth::guard('tma')->user()?->username,
        ])->middleware('auth:tma');

        $router->get('/_test/open', static fn (): array => [
            'guest' => Auth::guard('tma')->guest(),
        ]);

        $router->post('/_test/mw', static fn (Request $request): array => [
            'id' => $request->attributes->get('telegram_init_data')?->user?->id,
        ])->middleware(ValidateTelegramMiniApp::class);
    }

    public function test_authenticates_with_tma_authorization_header(): void
    {
        $this->withHeaders(['Authorization' => 'tma ' . InitDataFixture::VALID_INIT_DATA])
            ->getJson('/_test/me')
            ->assertOk()
            ->assertJson(['id' => InitDataFixture::USER_ID, 'username' => 'hojjatjh']);
    }

    public function test_authenticates_with_custom_header(): void
    {
        $this->withHeaders(['X-Telegram-Init-Data' => InitDataFixture::VALID_INIT_DATA])
            ->getJson('/_test/me')
            ->assertOk()
            ->assertJson(['id' => InitDataFixture::USER_ID]);
    }

    public function test_rejects_tampered_init_data(): void
    {
        $tampered = str_replace('123456789', '999999999', InitDataFixture::VALID_INIT_DATA);

        $this->withHeaders(['Authorization' => 'tma ' . $tampered])
            ->getJson('/_test/me')
            ->assertUnauthorized();
    }

    public function test_rejects_request_without_init_data(): void
    {
        $this->getJson('/_test/me')->assertUnauthorized();
    }

    public function test_guest_on_open_route(): void
    {
        $this->getJson('/_test/open')
            ->assertOk()
            ->assertJson(['guest' => true]);
    }

    public function test_middleware_attaches_verified_data(): void
    {
        $this->withHeaders(['Authorization' => 'tma ' . InitDataFixture::VALID_INIT_DATA])
            ->postJson('/_test/mw')
            ->assertOk()
            ->assertJson(['id' => InitDataFixture::USER_ID]);
    }

    public function test_middleware_rejects_invalid_data(): void
    {
        $this->withHeaders(['Authorization' => 'tma garbage'])
            ->postJson('/_test/mw')
            ->assertUnauthorized();
    }
}