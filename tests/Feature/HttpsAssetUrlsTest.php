<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class HttpsAssetUrlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_route_and_vite_output_use_https_for_a_request_over_plain_http_when_forced(): void
    {
        config(['app.url' => 'https://busy-hub.test', 'app.force_https' => true]);
        (new AppServiceProvider($this->app))->applyForcedHttps();

        $this->assertStringStartsWith('https://', asset('build/assets/app.css'));
        $this->assertStringStartsWith('https://', route('listings.index'));
        $this->assertStringStartsWith('https://', (string) Vite::asset('resources/css/app.css'));

        $response = $this->get('/');

        $response->assertOk();
        preg_match('/(?:href|src)="([^"]*build\/assets\/[^"]*)"/', (string) $response->getContent(), $matches);
        $this->assertNotFalse($matches, 'The rendered page should reference a built asset.');
        $this->assertStringStartsWith('https://', $matches[1]);
    }

    public function test_asset_route_and_vite_output_stay_http_when_not_forced_and_app_url_is_http(): void
    {
        config(['app.url' => 'http://localhost:8000', 'app.force_https' => false]);
        (new AppServiceProvider($this->app))->applyForcedHttps();

        $this->assertStringStartsWith('http://', asset('build/assets/app.css'));
        $this->assertStringStartsWith('http://', route('listings.index'));
        $this->assertStringStartsWith('http://', (string) Vite::asset('resources/css/app.css'));
    }
}
