<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorLoginTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    public function test_sign_in_completes_with_an_authentication_code(): void
    {
        $user = $this->challengedUser();

        $this->assertGuest();
        $this->get(route('two-factor.login'))
            ->assertInertia(fn (Assert $page) => $page->component('auth/TwoFactorChallenge'));

        $this->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp(self::SECRET)])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_invalid_code_is_rejected(): void
    {
        $this->challengedUser();

        $this->post(route('two-factor.login.store'), ['code' => 'nope'])
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_recovery_code_signs_in_only_once(): void
    {
        $user = $this->challengedUser();

        $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertCount(1, $user->fresh()->recoveryCodes());
        $this->assertNotContains('recovery-code-1', $user->fresh()->recoveryCodes());
    }

    public function test_repeated_failures_lock_the_challenge(): void
    {
        $this->challengedUser();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('two-factor.login.store'), ['code' => 'nope']);
        }

        $this->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp(self::SECRET)])
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_the_challenge_requires_a_pending_sign_in(): void
    {
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_an_unconfirmed_setup_does_not_challenge_the_user(): void
    {
        $user = User::factory()->withTwoFactor(self::SECRET)->create(['two_factor_confirmed_at' => null]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    private function challengedUser(): User
    {
        $user = User::factory()->withTwoFactor(self::SECRET)->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));

        return $user;
    }
}
