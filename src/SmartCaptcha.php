<?php

namespace Mu7ic\SmartCaptcha;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Checks Yandex SmartCaptcha tokens with the server key.
 */
class SmartCaptcha
{
    /**
     * Origin of the widget script and its frames, for the Content-Security-Policy.
     */
    public const ORIGIN = 'https://smartcaptcha.cloud.yandex.ru';

    public const SCRIPT_URL = self::ORIGIN.'/captcha.js';

    public const VALIDATE_URL = self::ORIGIN.'/validate';

    /**
     * Name of the hidden field the widget puts the token into.
     */
    public const TOKEN_FIELD = 'smart-token';

    public const LANGUAGES = ['ru', 'en', 'be', 'kk', 'tt', 'uk', 'uz', 'tr'];

    private const MAX_TOKEN_LENGTH = 4096;

    public function __construct(private Repository $config, private Http $http) {}

    /**
     * Whether both keys are configured. Until then the widget is not shown and the rule passes.
     */
    public function enabled(): bool
    {
        return filled($this->config->get('smartcaptcha.client_key'))
            && filled($this->config->get('smartcaptcha.server_key'));
    }

    public function clientKey(): ?string
    {
        $key = $this->config->get('smartcaptcha.client_key');

        return $this->enabled() && is_string($key) ? $key : null;
    }

    /**
     * Widget language: the configured one, else the application locale if the widget supports it.
     */
    public function language(): ?string
    {
        $language = $this->config->get('smartcaptcha.language');
        $language = filled($language) ? $language : $this->config->get('app.locale');

        return is_string($language) && in_array($language, self::LANGUAGES, true) ? $language : null;
    }

    /**
     * Whether Yandex confirms the token. A token can be checked only once.
     */
    public function verify(mixed $token, ?string $ip = null): bool
    {
        if (! is_string($token) || $token === '' || strlen($token) > self::MAX_TOKEN_LENGTH) {
            return false;
        }

        $timeout = $this->config->get('smartcaptcha.timeout');
        $timeout = is_numeric($timeout) ? (int) $timeout : 5;

        try {
            $response = $this->http->asForm()->connectTimeout(min(3, $timeout))->timeout($timeout)->post(self::VALIDATE_URL, array_filter([
                'secret' => $this->config->get('smartcaptcha.server_key'),
                'token' => $token,
                'ip' => $ip,
            ], fn (mixed $value): bool => $value !== null));
        } catch (Throwable $exception) {
            return $this->unavailable(['exception' => $exception::class]);
        }

        if ($response->status() !== 200) {
            return $this->unavailable(['status' => $response->status()]);
        }

        return $response->json('status') === 'ok';
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function unavailable(array $context): bool
    {
        $allow = (bool) $this->config->get('smartcaptcha.allow_on_error', true);

        Log::warning($allow
            ? 'SmartCaptcha could not check the token; the form was accepted.'
            : 'SmartCaptcha could not check the token; the form was rejected.', $context);

        return $allow;
    }
}
