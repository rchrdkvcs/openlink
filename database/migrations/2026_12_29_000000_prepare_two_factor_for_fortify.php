<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_recovery_codes')->nullable();
        });

        $this->reencryptSecrets(fn (string $secret): string => Crypt::encrypt(Crypt::decryptString($secret)));
    }

    public function down(): void
    {
        $this->reencryptSecrets(fn (string $secret): string => Crypt::encryptString(Crypt::decrypt($secret)));

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('two_factor_recovery_codes');
        });
    }

    private function reencryptSecrets(Closure $reencrypt): void
    {
        DB::table('users')
            ->whereNotNull('two_factor_secret')
            ->select(['id', 'two_factor_secret'])
            ->lazyById()
            ->each(function (object $user) use ($reencrypt): void {
                try {
                    $secret = $reencrypt($user->two_factor_secret);
                } catch (DecryptException) {
                    return;
                }

                DB::table('users')->where('id', $user->id)->update(['two_factor_secret' => $secret]);
            });
    }
};
