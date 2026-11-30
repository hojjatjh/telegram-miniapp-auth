# Telegram Mini App Auth for Laravel

[![Latest Version on Packagist](https://img.shields.io/packagist/v/hojjatjh/telegram-miniapp-auth.svg?style=flat-square)](https://packagist.org/packages/hojjatjh/telegram-miniapp-auth)
[![Total Downloads](https://img.shields.io/packagist/dt/hojjatjh/telegram-miniapp-auth.svg?style=flat-square)](https://packagist.org/packages/hojjatjh/telegram-miniapp-auth)
[![License](https://img.shields.io/packagist/l/hojjatjh/telegram-miniapp-auth.svg?style=flat-square)](LICENSE)
![PHP Version](https://img.shields.io/badge/php-%3E%3D8.1-777bb3?style=flat-square)
![Laravel](https://img.shields.io/badge/laravel-10%20%7C%2011%20%7C%2012%20%7C%2013-f9322c?style=flat-square)

**Stateless authentication for [Telegram Mini Apps](https://core.telegram.org/bots/webapps) in Laravel.**

Every request from a Mini App carries Telegram's signed `initData`. This package verifies that
signature against your bot token on each request and exposes the Telegram user as a regular Laravel
authenticated user — with zero persistence.

> **Nothing is ever stored.** No database table, no migration, no session, no cache.
> The request itself is the only source of truth, exactly as Telegram designed it.

### Why this package?

- 🔐 **Secure by default** — HMAC-SHA256 verification per the official Telegram algorithm, constant-time comparison, replay protection.
- 🧩 **Native Laravel auth** — a real guard driver: `auth:tma`, `Auth::user()`, `Auth::id()`, policies, everything works.
- 🗄️ **Truly stateless** — no users table to maintain, no stale sessions, nothing to leak.
- 📦 **Modern PHP** — readonly DTOs, full type hints, PHP 8.1+; Laravel 10 through 13.
- 🪶 **Tiny surface** — a parser, a validator, a guard and a middleware. Nothing else.

📖 **Interactive documentation:** [`docs/index.html`](docs/index.html) — dark & light mode.

---

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [How It Works](#how-it-works)
- [Usage](#usage)
- [API Reference](#api-reference)
- [Data Objects](#data-objects)
- [Exceptions](#exceptions)
- [Security](#security)
- [Testing](#testing)
- [FAQ](#faq)
- [فارسی](#فارسی)
- [License](#license)

## Requirements

| Dependency | Version |
|------------|---------|
| PHP        | `>= 8.1` |
| Laravel    | `10.x`, `11.x`, `12.x`, `13.x` |

## Installation

```bash
composer require hojjatjh/telegram-miniapp-auth
```

The service provider and the `TelegramMiniApp` facade are auto-discovered. Set the token of the bot
that **owns** the Mini App in your `.env`:

```env
TELEGRAM_BOT_TOKEN=123456789:AA...your-bot-token
```

## Configuration

| Environment variable       | Default  | Description                                                        |
|----------------------------|----------|--------------------------------------------------------------------|
| `TELEGRAM_BOT_TOKEN`       | *(empty)*| Bot token used to derive the HMAC secret. **Required.**            |
| `TELEGRAM_MINIAPP_MAX_AGE` | `86400`  | Maximum age of `auth_date` in seconds. `0` disables the check.     |

Optionally publish the config file:

```bash
php artisan vendor:publish --tag=telegram-miniapp-config
```

## How It Works

Verification follows the [official Telegram algorithm](https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app):

1. Parse `initData` (a URL-encoded query string) and reject malformed or nested fields.
2. Remove `hash` — the `signature` field, when present, stays in the check string — and sort the remaining fields alphabetically.
3. Build the data-check string: `key=value` pairs joined with `\n`.
4. Derive the secret key: `HMAC_SHA256(bot_token, "WebAppData")`.
5. Compute `HMAC_SHA256(data_check_string, secret_key)` and compare with `hash` using `hash_equals`.
6. Reject the payload if `auth_date` is older than `max_age` seconds (replay protection).

Only after all checks pass is the user considered authenticated.

## Usage

### 1. Register the guard

In `config/auth.php`:

```php
'guards' => [
    // ...
    'tma' => [
        'driver' => 'telegram-miniapp',
        'provider' => null,
    ],
],
```

### 2. Send initData from the Mini App

Use Telegram's recommended `Authorization: tma` scheme on every request:

```js
const tg = window.Telegram.WebApp;
tg.ready();

fetch('/api/me', {
    headers: { Authorization: `tma ${tg.initData}` },
});
```

### 3. Protect routes

It is just normal Laravel auth:

```php
use Illuminate\Support\Facades\Auth;

Route::middleware('auth:tma')->get('/api/me', function () {
    /** @var \Hojjatjh\TelegramMiniAppAuth\DTO\TelegramUser $user */
    $user = Auth::guard('tma')->user();

    return [
        'id'         => $user->id,
        'name'       => $user->firstName,
        'username'   => $user->username,
        'is_premium' => $user->isPremium,
    ];
});
```

### Standalone middleware

If you prefer not to use a guard, the middleware validates the request and attaches the verified
data to it:

```php
use Hojjatjh\TelegramMiniAppAuth\Http\Middleware\ValidateTelegramMiniApp;

Route::post('/api/order', OrderController::class)->middleware(ValidateTelegramMiniApp::class);
```

```php
// Inside the controller:
$initData = $request->attributes->get('telegram_init_data'); // Hojjatjh\TelegramMiniAppAuth\DTO\InitData
$telegramUserId = $initData->user?->id;
```

Invalid or missing data gets a `401` JSON response automatically.

### Manual validation

```php
use TelegramMiniApp; // facade

$initData = TelegramMiniApp::validate($rawInitDataString);
$user     = TelegramMiniApp::user($rawInitDataString);
$initData = TelegramMiniApp::fromRequest($request);
```

### Sending messages (sendMessage)

The package ships a tiny Bot API client for sending plain text messages back to the user —
no keyboards, no media, just `sendMessage` for simple flows and tests:

```php
use Hojjatjh\TelegramMiniAppAuth\Api\TelegramApi;

$telegram = app(TelegramApi::class); // bot token comes from the package config

$telegram->sendMessage($telegramUser->id, 'Your order was received ✔');
```

It throws `Hojjatjh\TelegramMiniAppAuth\Exceptions\TelegramApiException` when Telegram answers `ok=false`.

### Supported transports

Checked in this order:

1. `Authorization: tma <initData>` header *(recommended by Telegram)*
2. `X-Telegram-Init-Data` header
3. `initData` request field (query or body)

## API Reference

### `TelegramMiniApp` (service / facade)

| Method | Returns | Description |
|--------|---------|-------------|
| `validate(string $initData)` | `InitData` | Verify signature + freshness. Throws on failure. |
| `user(string $initData)` | `?TelegramUser` | Validate and return the user (null if absent). |
| `fromRequest(Request $request)` | `InitData` | Extract initData from the request, then validate. |
| `extractInitData(Request $request)` *(static)* | `string` | Extract raw initData without validating. |

### `InitDataValidator`

| Method | Returns | Description |
|--------|---------|-------------|
| `__construct(string $botToken, int $maxAge = 86400)` | — | Throws `MissingBotTokenException` on empty token. |
| `validate(string $initData)` | `InitData` | Full verification pipeline. |

### `TelegramApi` (Bot API client)

| Method | Returns | Description |
|--------|---------|-------------|
| `sendMessage(int\|string $chatId, string $text, array $options = [])` | `array` | Sends a plain text message; throws `TelegramApiException` on failure. |

### Auth guard (`telegram-miniapp`)

Implements `Illuminate\Contracts\Auth\Guard`: `check()`, `guest()`, `user()`, `id()`,
`validate(['init_data' => $raw])`, `hasUser()`, `setUser()`.

## Data Objects

### `DTO\TelegramUser` (readonly, implements `Authenticatable`)

| Property | Type | Telegram field |
|----------|------|----------------|
| `$id` | `int` | `id` |
| `$firstName` | `string` | `first_name` |
| `$isBot` | `bool` | `is_bot` |
| `$lastName` | `?string` | `last_name` |
| `$username` | `?string` | `username` |
| `$languageCode` | `?string` | `language_code` |
| `$isPremium` | `bool` | `is_premium` |
| `$allowsWriteToPm` | `?bool` | `allows_write_to_pm` |
| `$photoUrl` | `?string` | `photo_url` |

### `DTO\InitData` (readonly)

| Property | Type | Description |
|----------|------|-------------|
| `$user` | `?TelegramUser` | The Telegram user, if present. |
| `$authDate` | `int` | Unix timestamp of authentication. |
| `$queryId` | `?string` | Query ID for `answerWebAppQuery`. |
| `$startParam` | `?string` | `startapp` parameter value. |
| `$chatType` | `?string` | Chat type (sender chats). |
| `$chatInstance` | `?string` | Chat instance identifier. |
| `$raw` | `array` | All verified fields as received. |

## Exceptions

All exceptions live in `Hojjatjh\TelegramMiniAppAuth\Exceptions` and extend `RuntimeException`.

| Exception | Thrown when |
|-----------|-------------|
| `InvalidInitDataException` | Signature mismatch, malformed/missing fields, no initData in request. |
| `ExpiredInitDataException` | `auth_date` is older than `max_age` seconds. |
| `MissingBotTokenException` | `TELEGRAM_BOT_TOKEN` is not configured. |

The guard and middleware catch these internally and behave like normal failed auth (`guest`, `401`).

## Security

- **Signature verification** — HMAC-SHA256 with the Telegram-derived secret; a request is trusted only if it was signed by Telegram for *your* bot.
- **Constant-time comparison** — `hash_equals` prevents timing side-channels.
- **Replay protection** — stale `auth_date` is rejected (default 24h; lower it for sensitive apps).
- **Strict parsing** — nested, non-scalar or missing fields are rejected before hashing.
- **Fails closed** — a missing token or invalid payload never authenticates anyone.
- **Stateless by design** — no persisted user data means no stale sessions and nothing to leak from storage.
- **Keep the bot token secret** — anyone holding it can forge `initData`. Never expose it to the frontend.

## Testing

```bash
composer install
vendor/bin/phpunit
```

The suite covers the parser, HMAC validation (with an independently generated fixture), expiry,
DTO mapping, the auth guard and the middleware end-to-end via Orchestra Testbench.

## FAQ

**Do I need a users table or migrations?**
No. The package is fully stateless. If you want to link Telegram users to your own models, map
`$user->id` yourself after authentication.

**Can I use it with Sanctum / SPA cookies?**
The guard replaces session auth for Mini App endpoints. Keep `auth:tma` on those routes and your
regular guards elsewhere.

**Why is my request rejected with 401?**
Check: correct bot token (the Mini App's owner bot), `initData` sent unmodified, clock skew, and
`TELEGRAM_MINIAPP_MAX_AGE` (reopening an old Mini App session can exceed it).

**Does it verify the `signature` field (third-party validation)?**
This package implements the bot-token HMAC method, which is the recommended approach when your
backend owns the bot.

---

## فارسی

**احراز هویت بدون ذخیره‌سازی برای مینی‌اپ‌های تلگرام در لاراول.**

هر درخواستی که از مینی‌اپ می‌آید، `initData` امضاشده‌ی تلگرام را همراه دارد. این پکیج در هر درخواست،
امضا را با توکن ربات شما بررسی می‌کند و کاربر تلگرام را مثل یک کاربر لاگین‌شده‌ی معمولی لاراول در
اختیارتان می‌گذارد — بدون هیچ ذخیره‌سازی.

> **هیچ داده‌ای ذخیره نمی‌شود.** نه جدول دیتابیس، نه مایگریشن، نه سشن، نه کش.
> منبع حقیقت خودِ درخواست است؛ دقیقاً همان‌طور که تلگرام طراحی کرده.

### چرا این پکیج؟

- 🔐 **امنیت پیش‌فرض** — بررسی HMAC-SHA256 طبق الگوریتم رسمی تلگرام، مقایسه در زمان ثابت، محافظت در برابر حمله‌ی replay.
- 🧩 **احراز هویت بومی لاراول** — یک گارد واقعی: `auth:tma`، `Auth::user()`، `Auth::id()` و policyها همه کار می‌کنند.
- 🗄️ **واقعاً بدون ذخیره‌سازی** — نه جدول کاربرانی برای نگهداری، نه سشن‌های کهنه، نه چیزی برای نشت.
- 📦 **PHP مدرن** — DTOهای تغییرناپذیر، type hint کامل، PHP 8.1 به بالا؛ لاراول ۱۰ تا ۱۳.
- 🪶 **سطح کوچک** — یک پارسر، یک اعتبارسنج، یک گارد و یک میدلور. همین.

### نیازمندی‌ها

| وابستگی | نسخه |
|---------|------|
| PHP | `>= 8.1` |
| Laravel | `10.x`، `11.x`، `12.x`، `13.x` |

### نصب

```bash
composer require hojjatjh/telegram-miniapp-auth
```

سرویس‌پروایدر و Facade `TelegramMiniApp` به‌صورت خودکار شناسایی می‌شوند. توکن رباتی که مینی‌اپ
**متعلق به آن** است را در `.env` قرار دهید:

```env
TELEGRAM_BOT_TOKEN=123456789:AA...توکن-ربات
```

### پیکربندی

| متغیر محیطی | پیش‌فرض | توضیح |
|-------------|---------|-------|
| `TELEGRAM_BOT_TOKEN` | *(خالی)* | توکن ربات برای ساخت کلید HMAC. **الزامی.** |
| `TELEGRAM_MINIAPP_MAX_AGE` | `86400` | حداکثر عمر `auth_date` به ثانیه. مقدار `0` بررسی را غیرفعال می‌کند. |

در صورت نیاز فایل کانفیگ را منتشر کنید:

```bash
php artisan vendor:publish --tag=telegram-miniapp-config
```

### روش کار

اعتبارسنجی دقیقاً از [الگوریتم رسمی تلگرام](https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app) پیروی می‌کند:

۱. `initData` (یک query string کدشده) پارس می‌شود و فیلدهای بدشکل یا تودرتو رد می‌شوند.
۲. فیلد `hash` حذف می‌شود (`signature` در صورت وجود در رشتهـی بررسی باقی می‌ماند) و بقیه به‌ترتیب الفبا مرتب می‌شوند.
۳. رشته‌ی بررسی ساخته می‌شود: جفت‌های `key=value` که با `\n`.join شده‌اند.
۴. کلید مخفی ساخته می‌شود: `HMAC_SHA256(bot_token, "WebAppData")`.
۵. مقدار `HMAC_SHA256(data_check_string, secret_key)` محاسبه و با `hash_equals` مقایسه می‌شود.
۶. اگر `auth_date` قدیمی‌تر از `max_age` ثانیه باشد، داده رد می‌شود (محافظت replay).

کاربر تنها پس از موفقیت همه‌ی این بررسی‌ها احراز هویت می‌شود.

### استفاده

**۱. ثبت گارد** در `config/auth.php`:

```php
'guards' => [
    'tma' => [
        'driver' => 'telegram-miniapp',
        'provider' => null,
    ],
],
```

**۲. ارسال initData از مینی‌اپ** — با هر درخواست، به روش پیشنهادی تلگرام:

```js
const tg = window.Telegram.WebApp;
tg.ready();

fetch('/api/me', {
    headers: { Authorization: `tma ${tg.initData}` },
});
```

**۳. محافظت از مسیرها** — مثل احراز هویت معمولی لاراول:

```php
Route::middleware('auth:tma')->get('/api/me', function () {
    $user = auth('tma')->user();

    return [
        'id'         => $user->id,
        'name'       => $user->firstName,
        'username'   => $user->username,
        'is_premium' => $user->isPremium,
    ];
});
```

### میدلور مستقل

اگر نمی‌خواهید از گارد استفاده کنید، میدلور درخواست را اعتبارسنجی می‌کند و داده‌ی تأییدشده را به آن
متصل می‌کند:

```php
use Hojjatjh\TelegramMiniAppAuth\Http\Middleware\ValidateTelegramMiniApp;

Route::post('/api/order', OrderController::class)->middleware(ValidateTelegramMiniApp::class);
```

```php
// داخل کنترلر:
$initData = $request->attributes->get('telegram_init_data');
$telegramUserId = $initData->user?->id;
```

داده‌ی نامعتبر یا غایب به‌صورت خودکار پاسخ `401` می‌گیرد.

### اعتبارسنجی دستی

```php
use TelegramMiniApp; // Facade

$initData = TelegramMiniApp::validate($rawInitDataString);
$user     = TelegramMiniApp::user($rawInitDataString);
$initData = TelegramMiniApp::fromRequest($request);
```

### ارسال پیام (sendMessage)

پکیج یک کلاینت کوچک Bot API برای ارسال پیام متنی ساده دارد — بدون دکمه و بدون رسانه؛ فقط برای تست و جریان‌های ساده:

```php
use Hojjatjh\TelegramMiniAppAuth\Api\TelegramApi;

$telegram = app(TelegramApi::class); // توکن ربات از کانفیگ پکیج خوانده می‌شود

$telegram->sendMessage($user->id, 'سفارش شما ثبت شد ✔');
```

اگر تلگرام پاسخ `ok=false` بدهد، استثنای `Hojjatjh\TelegramMiniAppAuth\Exceptions\TelegramApiException` پرتاب می‌شود.

### روش‌های ارسال پشتیبانی‌شده

به‌ترتیب بررسی می‌شوند:

۱. هدر `Authorization: tma <initData>` *(پیشنهاد تلگرام)*
۲. هدر `X-Telegram-Init-Data`
۳. فیلد `initData` در درخواست (query یا body)

### مرجع API

**سرویس / Facade `TelegramMiniApp`:**

| متد | خروجی | توضیح |
|-----|-------|-------|
| `validate(string $initData)` | `InitData` | بررسی امضا و تازگی؛ در صورت خطا استثنا پرتاب می‌شود. |
| `user(string $initData)` | `?TelegramUser` | اعتبارسنجی و بازگرداندن کاربر (اگر نباشد null). |
| `fromRequest(Request $request)` | `InitData` | استخراج initData از درخواست و سپس اعتبارسنجی. |
| `extractInitData(Request $request)` *(static)* | `string` | استخراج initData بدون اعتبارسنجی. |

**`TelegramApi` (کلاینت Bot API):**

| متد | خروجی | توضیح |
|-----|-------|-------|
| `sendMessage(int\|string $chatId, string $text, array $options = [])` | `array` | ارسال پیام متنی ساده؛ در صورت خطا `TelegramApiException` پرتاب می‌شود. |

**گارد `telegram-miniapp`:** رابط `Illuminate\Contracts\Auth\Guard` را پیاده‌سازی می‌کند:
`check()`، `guest()`، `user()`، `id()`، `validate(['init_data' => $raw])`، `hasUser()`، `setUser()`.

### اشیای داده

**`DTO\TelegramUser`** (تغییرناپذیر، پیاده‌ساز `Authenticatable`):

| ویژگی | نوع | فیلد تلگرام |
|-------|-----|-------------|
| `$id` | `int` | `id` |
| `$firstName` | `string` | `first_name` |
| `$isBot` | `bool` | `is_bot` |
| `$lastName` | `?string` | `last_name` |
| `$username` | `?string` | `username` |
| `$languageCode` | `?string` | `language_code` |
| `$isPremium` | `bool` | `is_premium` |
| `$allowsWriteToPm` | `?bool` | `allows_write_to_pm` |
| `$photoUrl` | `?string` | `photo_url` |

**`DTO\InitData`** (تغییرناپذیر):

| ویژگی | نوع | توضیح |
|-------|-----|-------|
| `$user` | `?TelegramUser` | کاربر تلگرام، در صورت وجود. |
| `$authDate` | `int` | زمان احراز هویت (Unix timestamp). |
| `$queryId` | `?string` | شناسه‌ی کوئری برای `answerWebAppQuery`. |
| `$startParam` | `?string` | مقدار پارامتر `startapp`. |
| `$chatType` | `?string` | نوع چت. |
| `$chatInstance` | `?string` | شناسه‌ی نمونه‌ی چت. |
| `$raw` | `array` | همه‌ی فیلدهای تأییدشده. |

### استثناها

همه‌ی استثناها در فضای نام `Hojjatjh\TelegramMiniAppAuth\Exceptions` قرار دارند و از `RuntimeException` ارث می‌برند.

| استثنا | زمان وقوع |
|--------|-----------|
| `InvalidInitDataException` | عدم تطابق امضا، فیلدهای بدشکل یا غایب، نبود initData در درخواست. |
| `ExpiredInitDataException` | قدیمی‌تر بودن `auth_date` از `max_age` ثانیه. |
| `MissingBotTokenException` | تنظیم نبودن `TELEGRAM_BOT_TOKEN`. |

گارد و میدلور این استثناها را داخلی مدیریت می‌کنند و مثل شکست معمولی احراز هویت رفتار می‌کنند (`guest`، `401`).

### امنیت

- **بررسی امضا** — HMAC-SHA256 با کلید مشتق‌شده از توکن ربات؛ درخواست تنها زمانی معتبر است که تلگرام آن را برای ربات *شما* امضا کرده باشد.
- **مقایسه در زمان ثابت** — `hash_equals` جلوی نشتی زمانی را می‌گیرد.
- **محافظت replay** — داده‌ی قدیمی رد می‌شود (پیش‌فرض ۲۴ ساعت؛ برای برنامه‌های حساس کمترش کنید).
- **پارس سخت‌گیرانه** — فیلدهای تودرتو، غیررشته‌ای یا غایب پیش از هش رد می‌شوند.
- **شکست ایمن** — نبود توکن یا داده‌ی نامعتبر هرگز باعث احراز هویت نمی‌شود.
- **بدون ذخیره‌سازی** — چیزی انبار نمی‌شود که نشت کند.
- **توکن ربات را محرمانه نگه دارید** — هرکس آن را داشته باشد می‌تواند `initData` جعل کند؛ هرگز به فرانت‌اند نفرستید.

### اجرای تست‌ها

```bash
composer install
vendor/bin/phpunit
```

مجموعه‌ی تست، پارسر، اعتبارسنجی HMAC (با یک fixture تولیدشده به‌صورت مستقل)، انقضا، نگاشت DTOها،
گارد احراز هویت و میدلور را به‌صورت end-to-end با Orchestra Testbench پوشش می‌دهد.

### سوالات متداول

**آیا به جدول کاربران یا مایگریشن نیاز دارم؟**
خیر. پکیج کاملاً بدون ذخیره‌سازی است. اگر می‌خواهید کاربر تلگرام را به مدل‌های خودتان متصل کنید،
بعد از احراز هویت `id` کاربر را خودتان نگاشت کنید.

**آیا کنار Sanctum هم کار می‌کند؟**
بله. روی مسیرهای مینی‌اپ از `auth:tma` استفاده کنید و گاردهای معمولی خود را در بقیه‌ی مسیرها نگه دارید.

**چرا درخواستم با 401 رد می‌شود؟**
این‌ها را بررسی کنید: توکن رباتِ صاحب مینی‌اپ، دست‌نخورده بودن `initData`، اختلاف ساعت سرور، و
مقدار `TELEGRAM_MINIAPP_MAX_AGE` (بازکردن یک نشست قدیمی مینی‌اپ می‌تواند از آن عبور کند).

**آیا فیلد `signature` (اعتبارسنجی شخص ثالث) هم بررسی می‌شود؟**
این پکیج روش HMAC با توکن ربات را پیاده‌سازی می‌کند؛ روش پیشنهادی وقتی بک‌اند شما صاحب ربات است.

---

## License

The MIT License (MIT). See [LICENSE](LICENSE).