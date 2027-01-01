<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class HealthEndpointTest extends TestCase
{
    public function test_health_endpoint_returns_json_when_database_is_reachable(): void
    {
        DB::shouldReceive('select')->once()->with('SELECT 1')->andReturn([]);
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('success', true)->assertJsonPath('data.database', 'reachable');
    }
}
