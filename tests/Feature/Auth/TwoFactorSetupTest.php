<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorSetupTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    public function test_every_two_factor_action_requires_a_confirmed_password(): void
    {
        $user = User::factory()->withTwoFactor(self::SECRET)->create();
        $this->actingAs($user);

        $this->postJson(route('two-factor.enable'))->assertStatus(423);
        $this->postJson(route('two-factor.confirm'))->assertStatus(423);
        $this->deleteJson(route('two-factor.disable'))->assertStatus(423);
        $this->getJson(route('two-factor.qr-code'))->assertStatus(423);
        $this->getJson(route('two-factor.secret-key'))->assertStatus(423);
        $this->getJson(route('two-factor.recovery-codes'))->assertStatus(423);
        $this->postJson(route('two-factor.regenerate-recovery-codes'))->assertStatus(423);

        $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_two_factor_can_be_set_up_and_turned_off(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->postJson(route('password.confirm.store'), ['password' => 'password'])->assertCreated();
        $this->postJson(route('two-factor.enable'))->assertOk();
        $this->assertFalse($user->fresh()->hasEnabledTwoFactorAuthentication());

        $secret = $this->getJson(route('two-factor.secret-key'))->assertOk()->json('secretKey');
        $this->getJson(route('two-factor.qr-code'))->assertOk()->assertJsonStructure(['svg', 'url']);

        $this->post(route('two-factor.confirm'), ['code' => 'nope'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');
        $this->post(route('two-factor.confirm'), ['code' => (new Google2FA)->getCurrentOtp($secret)])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());
        $this->getJson(route('two-factor.recovery-codes'))->assertOk()->assertJsonCount(8);

        $this->delete(route('two-factor.disable'))->assertRedirect();
        $this->assertFalse($user->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_accounts_without_a_password_can_manage_two_factor(): void
    {
        $user = User::factory()->create(['password' => null]);
        $this->actingAs($user);

        $this->postJson(route('two-factor.enable'))->assertOk();
        $this->getJson(route('two-factor.secret-key'))->assertOk();
    }

    public function test_the_account_page_never_exposes_the_secret(): void
    {
        $user = User::factory()->withTwoFactor(self::SECRET)->create(['two_factor_confirmed_at' => null]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertDontSee(self::SECRET)
            ->assertInertia(fn (Assert $page) => $page
                ->where('twoFactor', ['enabled' => false, 'requiresPassword' => true]));
    }
}
