# Yandex SmartCaptcha для Laravel

[![Tests](https://github.com/Mu7ic/laravel-smartcaptcha/actions/workflows/tests.yml/badge.svg)](https://github.com/Mu7ic/laravel-smartcaptcha/actions/workflows/tests.yml)
[![Latest version](https://img.shields.io/packagist/v/mu7ic/laravel-smartcaptcha.svg)](https://packagist.org/packages/mu7ic/laravel-smartcaptcha)
[![License](https://img.shields.io/github/license/Mu7ic/laravel-smartcaptcha)](LICENSE)

[English version](README.en.md)

Защита форм Laravel от спама с помощью [Yandex SmartCaptcha](https://yandex.cloud/ru/services/smartcaptcha):
Blade-компонент виджета, правило валидации и сообщения на русском и английском.

Поддерживаются Laravel 12 и 13 и PHP 8.2 и новее.

## Чем отличается от других пакетов

- **Одна строка в форме и одна в правилах.** `<x-smartcaptcha />` выводит виджет и подключает скрипт
  один раз на страницу, правило `smartcaptcha` проверяет токен у Яндекса.
- **Форма не теряет заявки, когда Яндекс недоступен.** Если сервис не ответил или вернул ошибку HTTP,
  форма принимается, как советует документация SmartCaptcha. Это поведение можно выключить.
- **Удобно в разработке и тестах.** Пока ключи не заданы, виджет не выводится, а правило пропускает
  форму. В тестах ответы Яндекса подменяются через `Http::fake()`.
- **Актуальные версии Laravel.** Laravel 12 и 13, проверка на каждой связке PHP и Laravel в CI,
  PHPStan на максимальном уровне.

## Установка

```bash
composer require mu7ic/laravel-smartcaptcha
```

Создайте капчу в [консоли Yandex Cloud](https://console.yandex.cloud), укажите домен сайта и добавьте
ключи в `.env`:

```dotenv
SMARTCAPTCHA_CLIENT_KEY=ysc1_...
SMARTCAPTCHA_SERVER_KEY=ysc2_...
```

## Использование

Виджет в форме:

```blade
<form method="POST" action="{{ route('contact.store') }}">
    @csrf
    {{-- поля формы --}}

    <x-smartcaptcha />
    @error('smart-token')
        <p>{{ $message }}</p>
    @enderror

    <button type="submit">Отправить</button>
</form>
```

Виджет сам кладёт токен в скрытое поле `smart-token`. Проверка в правилах:

```php
$request->validate([
    'email' => ['required', 'email'],
    'smart-token' => ['smartcaptcha'],
]);
```

Или объектом правила:

```php
use Mu7ic\SmartCaptcha\Rules\SmartCaptchaToken;

'smart-token' => [new SmartCaptchaToken],
```

`required` добавлять не нужно: правило срабатывает и тогда, когда поле не пришло.

Проверку можно вызвать и напрямую:

```php
use Mu7ic\SmartCaptcha\SmartCaptcha;

app(SmartCaptcha::class)->verify($request->input('smart-token'), $request->ip());
```

### Параметры виджета

```blade
<x-smartcaptcha id="contact-captcha" language="en" :script="false" />
```

- `language` — язык виджета: `ru`, `en`, `be`, `kk`, `tt`, `uk`, `uz` или `tr`. По умолчанию берётся
  локаль приложения, если виджет её поддерживает.
- `:script="false"` — не выводить тег скрипта, если вы подключаете
  `https://smartcaptcha.cloud.yandex.ru/captcha.js` в шаблоне сами.
- Остальные атрибуты, например `id` или `class`, добавляются к контейнеру виджета.

### Content-Security-Policy

Если на сайте настроен CSP, разрешите источник `https://smartcaptcha.cloud.yandex.ru` в `script-src`
и `frame-src`. Он же доступен как константа `Mu7ic\SmartCaptcha\SmartCaptcha::ORIGIN`.

## Настройки

```bash
php artisan vendor:publish --tag=smartcaptcha-config
```

| Параметр | Переменная окружения | По умолчанию | Назначение |
| --- | --- | --- | --- |
| `client_key` | `SMARTCAPTCHA_CLIENT_KEY` | — | ключ клиента для виджета |
| `server_key` | `SMARTCAPTCHA_SERVER_KEY` | — | ключ сервера для проверки |
| `language` | `SMARTCAPTCHA_LANGUAGE` | локаль приложения | язык виджета |
| `allow_on_error` | `SMARTCAPTCHA_ALLOW_ON_ERROR` | `true` | принимать форму, если Яндекс недоступен |
| `timeout` | — | `5` | сколько секунд ждать ответа Яндекса |

Сообщение об ошибке можно изменить ключом `smartcaptcha` в своём `lang/ru/validation.php` или
опубликовать переводы и шаблон виджета:

```bash
php artisan vendor:publish --tag=smartcaptcha-translations
php artisan vendor:publish --tag=smartcaptcha-views
```

## Тесты в приложении

```php
use Illuminate\Support\Facades\Http;
use Mu7ic\SmartCaptcha\SmartCaptcha;

config(['smartcaptcha.client_key' => 'ysc1_test', 'smartcaptcha.server_key' => 'ysc2_test']);
Http::fake([SmartCaptcha::VALIDATE_URL => Http::response(['status' => 'ok', 'message' => ''])]);

$this->post('/contact', [/* поля */ 'smart-token' => 'token'])->assertSessionHasNoErrors();
```

## Что важно знать

- Токен одноразовый и действует 5 минут. Если форма отправляется через JavaScript и сервер вернул
  ошибку, сбросьте виджет: `window.smartCaptcha.reset()`. При обычной отправке страница
  перезагружается, и виджет выдаёт новый токен сам.
- Ключ сервера — секрет. Храните его только в `.env` и не передавайте в браузер.
- В политике обработки персональных данных стоит упомянуть, что форма использует сервис
  Yandex SmartCaptcha и передаёт ему IP-адрес и сведения о браузере.

## Разработка

```bash
composer install
composer test
composer analyse
composer format
```

## Автор

Пакет написан и поддерживается [Mu7ic](https://devfolio.su) — разработка на Laravel под ключ:
веб-приложения, админки и интеграции. Если нужна помощь с проектом, пишите через
[devfolio.su](https://devfolio.su/contact).

## Лицензия

MIT, подробнее в файле [LICENSE](LICENSE).
