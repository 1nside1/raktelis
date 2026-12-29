<?php

namespace Tests\Feature;

use Tests\TestCase;

/** These tests need no working database: "broken" is a connection that does not exist. */
class HealthTest extends TestCase
{
    public function test_health_works_when_database_session_and_cache_are_broken(): void
    {
        config(['database.default' => 'broken', 'session.driver' => 'broken', 'cache.default' => 'broken']);

        $this->getJson('/api/health')->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_database_health_reports_a_broken_database_without_details(): void
    {
        config(['database.default' => 'broken']);

        $this->getJson('/api/health/db')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'error', 'database' => 'unavailable']);
    }

    public function test_database_health_is_rate_limited(): void
    {
        config(['database.default' => 'broken']);

        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/health/db')->assertStatus(503);
        }

        $this->getJson('/api/health/db')->assertStatus(429);
    }

    public function test_unknown_api_address_returns_json_404(): void
    {
        $this->get('/api/does-not-exist')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }
}
