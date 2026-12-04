<?php

namespace Mu7ic\SmartCaptcha\Tests;

use Illuminate\Foundation\Application;
use Mu7ic\SmartCaptcha\SmartCaptchaServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [SmartCaptchaServiceProvider::class];
    }

    protected function enableCaptcha(): void
    {
        config(['smartcaptcha.client_key' => 'ysc1_client', 'smartcaptcha.server_key' => 'ysc2_server']);
    }
}
