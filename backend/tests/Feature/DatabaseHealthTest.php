<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** RefreshDatabase erases the test branch and runs all migrations on it. */
class DatabaseHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_is_connected_and_pg_trgm_is_enabled(): void
    {
        $this->getJson('/api/health/db')
            ->assertOk()
            ->assertExactJson(['status' => 'ok', 'database' => 'connected', 'pg_trgm' => true]);
    }
}
