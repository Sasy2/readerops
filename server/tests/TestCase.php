<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Boot the app for a test, refusing to run against anything but in-memory SQLite.
     *
     * Runs before RefreshDatabase migrates, which drops every table: pointed at Supabase
     * by mistake (a DB_* in the shell, an edited phpunit.xml), it would wipe real data.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.$connection.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Tests must run on in-memory SQLite, never Supabase; got [$connection] [$database]. See CONTRIBUTING.md > How we test."
            );
        }

        return $app;
    }
}
