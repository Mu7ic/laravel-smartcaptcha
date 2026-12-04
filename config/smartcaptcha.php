<?php

return [

    /*
     * Keys of the captcha from the Yandex Cloud console. The client key is public and goes into
     * the page; the server key is a secret. The captcha is off until both are set.
     */
    'client_key' => env('SMARTCAPTCHA_CLIENT_KEY'),

    'server_key' => env('SMARTCAPTCHA_SERVER_KEY'),

    /*
     * Widget language: ru, en, be, kk, tt, uk, uz or tr. Null follows the application locale
     * when it is one of these, and the browser language otherwise.
     */
    'language' => env('SMARTCAPTCHA_LANGUAGE'),

    /*
     * Whether to accept the form when Yandex cannot be reached or answers with an HTTP error,
     * as the SmartCaptcha documentation recommends. A token that Yandex rejects always fails.
     */
    'allow_on_error' => env('SMARTCAPTCHA_ALLOW_ON_ERROR', true),

    /*
     * Seconds to wait for Yandex when checking a token.
     */
    'timeout' => 5,

];
