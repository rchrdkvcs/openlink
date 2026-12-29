<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_factor_can_be_set_up_and_turned_off(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $secret = $this->postJson('/api/v1/me/two-factor')
            ->assertOk()
            ->assertJsonStructure(['secret', 'otpauth_url'])
            ->json('secret');

        $this->postJson('/api/v1/me/two-factor/confirm', ['code' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
        $this->postJson('/api/v1/me/two-factor/confirm', ['code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertOk()
            ->assertJsonCount(8, 'recovery_codes');
        $this->getJson('/api/v1/me')->assertJsonPath('two_factor_enabled', true);

        $this->deleteJson('/api/v1/me/two-factor', ['password' => 'password'])->assertOk();
        $this->assertFalse($user->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_an_active_setup_cannot_be_replaced_without_turning_it_off(): void
    {
        $user = User::factory()->withTwoFactor('JBSWY3DPEHPK3PXP')->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/me/two-factor')->assertUnprocessable();

        $this->assertSame('JBSWY3DPEHPK3PXP', decrypt($user->fresh()->two_factor_secret));
    }
}
