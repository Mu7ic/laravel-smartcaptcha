<?php

namespace Mu7ic\SmartCaptcha;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Validator;
use Mu7ic\SmartCaptcha\View\Widget;

/**
 * Registers the configuration, the 'smartcaptcha' validation rule and the <x-smartcaptcha /> component.
 */
class SmartCaptchaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/smartcaptcha.php', 'smartcaptcha');
        $this->app->singleton(SmartCaptcha::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'smartcaptcha');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'smartcaptcha');
        Blade::component('smartcaptcha', Widget::class);

        $this->publishes([__DIR__.'/../config/smartcaptcha.php' => $this->app->configPath('smartcaptcha.php')], 'smartcaptcha-config');
        $this->publishes([__DIR__.'/../lang' => $this->app->langPath('vendor/smartcaptcha')], 'smartcaptcha-translations');
        $this->publishes([__DIR__.'/../resources/views' => $this->app->resourcePath('views/vendor/smartcaptcha')], 'smartcaptcha-views');

        $this->callAfterResolving('validator', function (Factory $validator): void {
            // Implicit, so a form submitted without the token fails instead of skipping the rule.
            $validator->extendImplicit('smartcaptcha', function (string $attribute, mixed $value, array $parameters, Validator $validation): bool {
                $message = $this->app->make(Translator::class)->get('smartcaptcha::validation.smartcaptcha');
                $validation->fallbackMessages['smartcaptcha'] ??= is_string($message) ? $message : 'smartcaptcha';

                $captcha = $this->app->make(SmartCaptcha::class);

                return ! $captcha->enabled() || $captcha->verify($value, $this->app->make(Request::class)->ip());
            });
        });
    }
}
