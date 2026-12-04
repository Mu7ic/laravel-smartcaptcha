<?php

namespace Mu7ic\SmartCaptcha\Tests;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Mu7ic\SmartCaptcha\Rules\SmartCaptchaToken;
use Mu7ic\SmartCaptcha\SmartCaptcha;

class ValidationAndWidgetTest extends TestCase
{
    public function test_the_string_rule_passes_a_confirmed_token(): void
    {
        $this->enableCaptcha();
        Http::fake([SmartCaptcha::VALIDATE_URL => Http::response(['status' => 'ok', 'message' => '', 'host' => 'example.com'])]);

        $validator = Validator::make(['smart-token' => 'token-1'], ['smart-token' => 'smartcaptcha']);

        $this->assertTrue($validator->passes());
    }

    public function test_the_string_rule_rejects_a_missing_token_with_a_translated_message(): void
    {
        $this->enableCaptcha();
        Http::fake();
        App::setLocale('ru');

        $validator = Validator::make([], ['smart-token' => 'smartcaptcha']);

        $this->assertTrue($validator->fails());
        $this->assertSame('Подтвердите, что вы не робот, и отправьте форму ещё раз.', $validator->errors()->first('smart-token'));
    }

    public function test_the_rule_object_rejects_a_token_yandex_does_not_confirm(): void
    {
        $this->enableCaptcha();
        Http::fake([SmartCaptcha::VALIDATE_URL => Http::response(['status' => 'failed', 'message' => ''])]);
        App::setLocale('en');

        $validator = Validator::make(['smart-token' => 'forged'], ['smart-token' => [new SmartCaptchaToken]]);

        $this->assertTrue($validator->fails());
        $this->assertSame('Please confirm that you are not a robot and submit the form again.', $validator->errors()->first('smart-token'));
    }

    public function test_the_rules_pass_while_the_keys_are_not_configured(): void
    {
        Http::fake();

        $this->assertTrue(Validator::make([], ['smart-token' => 'smartcaptcha'])->passes());
        $this->assertTrue(Validator::make([], ['smart-token' => [new SmartCaptchaToken]])->passes());
        Http::assertNothingSent();
    }

    public function test_the_application_can_override_the_message(): void
    {
        $this->enableCaptcha();
        Http::fake();

        $validator = Validator::make([], ['smart-token' => 'smartcaptcha'], ['smartcaptcha' => 'Custom message']);

        $this->assertSame('Custom message', $validator->errors()->first('smart-token'));
    }

    public function test_the_widget_renders_the_container_and_the_script_once(): void
    {
        $this->enableCaptcha();
        App::setLocale('ru');

        $html = Blade::render('<x-smartcaptcha id="captcha" /><x-smartcaptcha />');

        $this->assertStringContainsString('class="smart-captcha"', $html);
        $this->assertStringContainsString('id="captcha"', $html);
        $this->assertStringContainsString('data-sitekey="ysc1_client"', $html);
        $this->assertStringContainsString('data-hl="ru"', $html);
        $this->assertSame(1, substr_count($html, SmartCaptcha::SCRIPT_URL));
    }

    public function test_the_widget_can_leave_the_script_to_the_layout(): void
    {
        $this->enableCaptcha();

        $html = Blade::render('<x-smartcaptcha :script="false" language="en" />');

        $this->assertStringContainsString('data-hl="en"', $html);
        $this->assertStringNotContainsString(SmartCaptcha::SCRIPT_URL, $html);
    }

    public function test_the_widget_renders_nothing_while_the_keys_are_not_configured(): void
    {
        $this->assertSame('', trim(Blade::render('<x-smartcaptcha />')));
    }
}
