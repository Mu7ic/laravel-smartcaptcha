<?php

namespace Mu7ic\SmartCaptcha\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Mu7ic\SmartCaptcha\SmartCaptcha;

/**
 * The token from the SmartCaptcha widget must be confirmed by Yandex. The rule also runs when
 * the field is missing, and passes while the captcha keys are not configured.
 */
class SmartCaptchaToken implements ValidationRule
{
    public bool $implicit = true;

    public function __construct(private ?string $ip = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $captcha = app(SmartCaptcha::class);

        if (! $captcha->enabled()) {
            return;
        }

        if (! $captcha->verify($value, $this->ip ?? app(Request::class)->ip())) {
            $fail('smartcaptcha::validation.smartcaptcha')->translate();
        }
    }
}
