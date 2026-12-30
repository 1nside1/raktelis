<?php

namespace Tests;

use RuntimeException;

/** Tests erase their database, so everything that runs tests calls check() before touching it. */
class TestDatabase
{
    public static function check(): void
    {
        $testHost = self::host(config('database.connections.pgsql_test.url'));
        $devHost = self::host(config('database.connections.pgsql.url'));

        if (config('database.default') !== 'pgsql_test' || ! $testHost) {
            throw new RuntimeException('Tests stopped: set TEST_DB_URL in backend/.env, then run "php artisan config:clear".');
        }

        if ($testHost === $devHost) {
            throw new RuntimeException('Tests stopped: TEST_DB_URL and DB_URL point to the same Neon branch.');
        }
    }

    /** Neon gives each branch its own host. The pooled address only adds "-pooler" to it. */
    private static function host(?string $url): string
    {
        return str_replace('-pooler', '', (string) parse_url((string) $url, PHP_URL_HOST));
    }
}
