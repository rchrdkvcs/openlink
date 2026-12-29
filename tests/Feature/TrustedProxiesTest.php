<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    #[DataProvider('proxies')]
    public function test_forwarded_client_ip_is_only_read_from_configured_proxies(string $proxies, string $expected): void
    {
        config(['trustedproxy.proxies' => $proxies]);
        Route::post('/__client-ip', fn (Request $request) => $request->ip());

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeader('X-Forwarded-For', '203.0.113.7')
            ->post('/__client-ip')
            ->assertSeeText($expected);
    }

    public static function proxies(): array
    {
        return [
            'any proxy' => ['*', '203.0.113.7'],
            'listed proxy' => ['10.0.0.4, 10.0.0.5', '203.0.113.7'],
            'unlisted proxy' => ['10.0.0.4', '10.0.0.5'],
        ];
    }
}
