<?php

namespace Mu7ic\SmartCaptcha\View;

use Illuminate\View\Component;
use Mu7ic\SmartCaptcha\SmartCaptcha;

/**
 * The SmartCaptcha widget, <x-smartcaptcha />. Renders nothing while the keys are not configured.
 */
class Widget extends Component
{
    public ?string $clientKey;

    public ?string $widgetLanguage;

    public string $scriptUrl = SmartCaptcha::SCRIPT_URL;

    public function __construct(
        private SmartCaptcha $captcha,
        public bool $script = true,
        ?string $language = null,
    ) {
        $this->clientKey = $captcha->clientKey();
        $this->widgetLanguage = $language ?? $captcha->language();
    }

    public function shouldRender(): bool
    {
        return $this->captcha->enabled();
    }

    public function render(): string
    {
        return 'smartcaptcha::widget';
    }
}
