<?php

namespace Mu7ic\SmartCaptcha\Tests;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mu7ic\SmartCaptcha\SmartCaptcha;
use PHPUnit\Framework\Attributes\TestWith;

class SmartCaptchaTest extends TestCase
{
    public function test_it_is_off_until_both_keys_are_set(): void
    {
        $captcha = app(SmartCaptcha::class);
        $this->assertFalse($captcha->enabled());

        config(['smartcaptcha.client_key' => 'ysc1_client']);
        $this->assertFalse($captcha->enabled());
        $this->assertNull($captcha->clientKey());

        $this->enableCaptcha();
        $this->assertTrue($captcha->enabled());
        $this->assertSame('ysc1_client', $captcha->clientKey());
    }

    public function test_a_confirmed_token_passes_and_the_server_key_and_ip_are_sent(): void
    {
        $this->enableCaptcha();
        Http::fake([SmartCaptcha::VALIDATE_URL => Http::response(['status' => 'ok', 'message' => '', 'host' => 'example.com'])]);

        $this->assertTrue(app(SmartCaptcha::class)->verify('token-1', '203.0.113.5'));

        Http::assertSent(fn (Request $request): bool => $request->url() === SmartCaptcha::VALIDATE_URL
            && $request->isForm()
            && $request['secret'] === 'ysc2_server'
            && $request['token'] === 'token-1'
            && $request['ip'] === '203.0.113.5');
    }

    public function test_a_rejected_token_fails(): void
    {
        $this->enableCaptcha();
        Http::fake([SmartCaptcha::VALIDATE_URL => Http::response(['status' => 'failed', 'message' => 'Invalid or expired Token.'])]);

        $this->assertFalse(app(SmartCaptcha::class)->verify('token-1'));
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith([['token']])]
    public function test_a_missing_token_fails_without_asking_yandex(mixed $token): void
    {
        $this->enableCaptcha();
        Http::fake();

        $this->assertFalse(app(SmartCaptcha::class)->verify($token));
        Http::assertNothingSent();
    }

    public function test_the_form_is_accepted_when_yandex_answers_with_an_http_error(): void
    {
        $this->enableCaptcha();
        Http::fake([SmartCaptcha::VALIDATE_URL => Http::response('Bad gateway', 502)]);

        $this->assertTrue(app(SmartCaptcha::class)->verify('token-1'));
    }

    public function test_the_form_is_accepted_when_yandex_cannot_be_reached(): void
    {
        $this->enableCaptcha();
        Http::fake(fn () => throw new ConnectionException('Timed out'));

        $this->assertTrue(app(SmartCaptcha::class)->verify('token-1'));
    }

    public function test_errors_can_reject_the_form_instead(): void
    {
        $this->enableCaptcha();
        config(['smartcaptcha.allow_on_error' => false]);
        Http::fake([SmartCaptcha::VALIDATE_URL => Http::response('Bad gateway', 502)]);

        $this->assertFalse(app(SmartCaptcha::class)->verify('token-1'));
    }

    public function test_the_widget_language_follows_the_supported_application_locale(): void
    {
        $captcha = app(SmartCaptcha::class);

        config(['app.locale' => 'ru']);
        $this->assertSame('ru', $captcha->language());

        config(['app.locale' => 'de']);
        $this->assertNull($captcha->language());

        config(['smartcaptcha.language' => 'en']);
        $this->assertSame('en', $captcha->language());
    }
}
