<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Config;

abstract class TestCase extends BaseTestCase
{
    /**
     * Set up the test environment before each test.
     * Override database configuration to ensure tests use testing database.
     */
    protected function setUp(): void
    {
        parent::setUp();
        
        // Force testing database configuration
        // This ensures tests use taskapp_testing regardless of .env settings
        Config::set('database.connections.mysql.database', 'taskapp_testing');
    }
}
