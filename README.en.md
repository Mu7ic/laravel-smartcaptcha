# Yandex SmartCaptcha for Laravel

[![Tests](https://github.com/Mu7ic/laravel-smartcaptcha/actions/workflows/tests.yml/badge.svg)](https://github.com/Mu7ic/laravel-smartcaptcha/actions/workflows/tests.yml)
[![Latest version](https://img.shields.io/packagist/v/mu7ic/laravel-smartcaptcha.svg)](https://packagist.org/packages/mu7ic/laravel-smartcaptcha)
[![License](https://img.shields.io/github/license/Mu7ic/laravel-smartcaptcha)](LICENSE)

[Русская версия](README.md)

Spam protection for Laravel forms with [Yandex SmartCaptcha](https://yandex.cloud/en/services/smartcaptcha):
a Blade widget component, a validation rule, and messages in Russian and English.

Supports Laravel 12 and 13 on PHP 8.2 or newer.

## How it differs from other packages

- **One line in the form, one in the rules.** `<x-smartcaptcha />` renders the widget and adds the
  script once per page; the `smartcaptcha` rule checks the token with Yandex.
- **No lost submissions when Yandex is down.** If the service does not answer or returns an HTTP
  error, the form is accepted, as the SmartCaptcha documentation recommends. This can be turned off.
- **Easy in development and tests.** Without keys the widget is not rendered and the rule passes.
  In tests, fake Yandex responses with `Http::fake()`.
- **Current Laravel versions.** Laravel 12 and 13, every PHP and Laravel combination tested in CI,
  PHPStan at the max level.

## Installation

```bash
composer require mu7ic/laravel-smartcaptcha
```

Create a captcha in the [Yandex Cloud console](https://console.yandex.cloud), add your domain, and
put the keys into `.env`:

```dotenv
SMARTCAPTCHA_CLIENT_KEY=ysc1_...
SMARTCAPTCHA_SERVER_KEY=ysc2_...
```

## Usage

```blade
<form method="POST" action="{{ route('contact.store') }}">
    @csrf
    {{-- form fields --}}

    <x-smartcaptcha />
    @error('smart-token')
        <p>{{ $message }}</p>
    @enderror

    <button type="submit">Send</button>
</form>
```

The widget puts its token into the hidden `smart-token` field:

```php
use Mu7ic\SmartCaptcha\Rules\SmartCaptchaToken;

$request->validate([
    'email' => ['required', 'email'],
    'smart-token' => ['smartcaptcha'],   // or [new SmartCaptchaToken]
]);
```

No `required` is needed: the rule also runs when the field is missing. To check a token directly,
call `app(Mu7ic\SmartCaptcha\SmartCaptcha::class)->verify($token, $ip)`.

Widget options: `<x-smartcaptcha language="en" :script="false" id="captcha" />`. `language` is one of
`ru`, `en`, `be`, `kk`, `tt`, `uk`, `uz`, `tr` and defaults to the application locale when supported.
`:script="false"` leaves the `captcha.js` script tag to your layout. Other attributes go to the container.

With a Content-Security-Policy, allow `https://smartcaptcha.cloud.yandex.ru` in `script-src` and
`frame-src` (also available as `SmartCaptcha::ORIGIN`).

## Configuration

Publish with `php artisan vendor:publish --tag=smartcaptcha-config`.

| Key | Environment variable | Default | Purpose |
| --- | --- | --- | --- |
| `client_key` | `SMARTCAPTCHA_CLIENT_KEY` | — | client key for the widget |
| `server_key` | `SMARTCAPTCHA_SERVER_KEY` | — | server key for checks |
| `language` | `SMARTCAPTCHA_LANGUAGE` | app locale | widget language |
| `allow_on_error` | `SMARTCAPTCHA_ALLOW_ON_ERROR` | `true` | accept the form when Yandex is unavailable |
| `timeout` | — | `5` | seconds to wait for Yandex |

Override the message with a `smartcaptcha` key in your `lang/{locale}/validation.php`, or publish
the translations and the widget view with the `smartcaptcha-translations` and `smartcaptcha-views` tags.

## Testing your application

```php
config(['smartcaptcha.client_key' => 'ysc1_test', 'smartcaptcha.server_key' => 'ysc2_test']);
Http::fake([SmartCaptcha::VALIDATE_URL => Http::response(['status' => 'ok', 'message' => ''])]);
```

## Good to know

- A token can be checked once and is valid for 5 minutes. If a form is sent with JavaScript and the
  server returns errors, reset the widget with `window.smartCaptcha.reset()`.
- The server key is a secret: keep it in `.env` only.

## Author

Built and maintained by [Mu7ic](https://devfolio.su), a Laravel developer for web applications,
admin panels and integrations. Need help with a project? Get in touch at
[devfolio.su](https://devfolio.su/contact).

## License

MIT, see [LICENSE](LICENSE).
