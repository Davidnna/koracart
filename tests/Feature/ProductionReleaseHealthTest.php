<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductionReleaseHealthTest extends TestCase
{
    public function test_release_health_endpoint_returns_only_status_and_commit(): void
    {
        config(['app.release_commit' => str_repeat('a', 40)]);

        $this->getJson('/health/release')
            ->assertOk()
            ->assertExactJson([
                'status' => 'ok',
                'commit' => str_repeat('a', 40),
            ])
            ->assertHeader('Cache-Control', 'no-store, private');
    }
}
