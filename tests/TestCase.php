<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication(): Application
    {
        // Set environment variables BEFORE Laravel loads config
        $_ENV['DB_DATABASE'] = 'lawnapp_testing';
        $_SERVER['DB_DATABASE'] = 'lawnapp_testing';
        putenv('DB_DATABASE=lawnapp_testing');
        
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
