<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorSecretMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXP';

    public function test_existing_two_factor_users_keep_their_authenticator_app(): void
    {
        $this->migration()->down();
        $this->assertFalse(Schema::hasColumn('users', 'two_factor_recovery_codes'));

        $enrolled = User::factory()->create([
            'two_factor_secret' => Crypt::encryptString(self::SECRET),
            'two_factor_confirmed_at' => now(),
        ]);
        $unreadable = User::factory()->create(['two_factor_secret' => 'unreadable']);

        $this->migration()->up();

        $this->assertSame('unreadable', $this->storedSecret($unreadable));
        $this->post('/login', ['email' => $enrolled->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));
        $this->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp(self::SECRET)])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($enrolled);
    }

    public function test_rolling_back_restores_the_previous_secret_format(): void
    {
        $user = User::factory()->withTwoFactor(self::SECRET)->create();

        $this->migration()->down();

        $this->assertSame(self::SECRET, Crypt::decryptString($this->storedSecret($user)));

        $this->migration()->up();
    }

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_29_000000_prepare_two_factor_for_fortify.php');
    }

    private function storedSecret(User $user): string
    {
        return DB::table('users')->where('id', $user->id)->value('two_factor_secret');
    }
}
