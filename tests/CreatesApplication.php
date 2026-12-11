<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * Refuses to boot when the configuration is cached or the environment is not
     * "testing": a cached config ignores .env.testing and phpunit.xml, so
     * RefreshDatabase would run migrate:fresh against the development database.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        if ($app->configurationIsCached()) {
            throw new RuntimeException(
                'Configuration is cached, so tests would run against the development database. '
                .'Run `vendor/bin/sail artisan config:clear` and try again.'
            );
        }

        $app->make(Kernel::class)->bootstrap();

        if (! $app->environment('testing')) {
            throw new RuntimeException(
                "Tests must run in the \"testing\" environment, but the app booted as \"{$app->environment()}\"."
            );
        }

        return $app;
    }
}
