<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Tests erase their database, so check that it is the test one before anything else runs. */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $testHost = $this->databaseHost(config('database.connections.pgsql_test.url'));
        $devHost = $this->databaseHost(config('database.connections.pgsql.url'));

        if (config('database.default') !== 'pgsql_test' || ! $testHost) {
            throw new RuntimeException('Tests stopped: set TEST_DB_URL in backend/.env, then run "php artisan config:clear".');
        }

        if ($testHost === $devHost) {
            throw new RuntimeException('Tests stopped: TEST_DB_URL and DB_URL point to the same Neon branch.');
        }

        return $app;
    }

    /** Neon gives each branch its own host. The pooled address only adds "-pooler" to it. */
    private function databaseHost(?string $url): string
    {
        return str_replace('-pooler', '', (string) parse_url((string) $url, PHP_URL_HOST));
    }
}
