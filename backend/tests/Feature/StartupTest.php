<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class StartupTest extends TestCase
{
    /** Behind Render's proxy, Apache would redirect "/store/" to its own inner port, which nobody can reach. */
    public function test_apache_does_not_redirect_addresses(): void
    {
        $this->assertDoesNotMatchRegularExpression('/^\s*RewriteRule.*\[.*\bR\b/m', file_get_contents(public_path('.htaccess')));
    }

    /**
     * Render builds the image without DB_URL and with Laravel's default settings, which keep the cache and the
     * session in the database. A new process is needed: this one has already started, with the test settings.
     */
    public function test_laravel_starts_without_a_database(): void
    {
        $result = Process::path(base_path())
            ->env([
                'APP_ENV' => 'production',
                'DB_CONNECTION' => 'pgsql',
                'DB_URL' => '',
                'CACHE_STORE' => 'database',
                'SESSION_DRIVER' => 'database',
            ])
            ->run([PHP_BINARY, 'artisan', 'package:discover']);

        $this->assertTrue($result->successful(), $result->output().$result->errorOutput());
    }
}
