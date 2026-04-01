<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Sentinel\LaravelClient\Facades\Sentinel;
use Tests\TestCase;

class SentinelLaravelClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_package_posts_events_to_sentinel(): void
    {
        config()->set('sentinel-client.endpoint', 'https://sentinel.example.test');
        config()->set('sentinel-client.project_key', 'sentinel_test_key');
        config()->set('sentinel-client.service_name', 'billing');

        Http::fake([
            'https://sentinel.example.test/ingest/events' => Http::response([], 202),
        ]);

        Sentinel::report(new RuntimeException('Package boom'), [
            'tags' => ['channel' => 'billing'],
            'context' => ['order_id' => 1234],
        ]);
        Sentinel::flush();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://sentinel.example.test/ingest/events'
                && $request->hasHeader('X-Project-Key', 'sentinel_test_key')
                && $request['message'] === 'Package boom'
                && $request['context']['service'] === 'billing';
        });
    }
}
