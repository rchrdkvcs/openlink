<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\OAuth\OAuthProviderRegistry;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request, OAuthProviderRegistry $providers): Response
    {
        $user = $request->user();
        $user->refreshProfileAvatarSource();
        $socialAccounts = $user->socialAccounts()
            ->orderBy('provider')
            ->get()
            ->map(fn ($account) => [
                'id' => $account->id,
                'provider' => $account->provider,
                'email' => $account->email,
                'email_verified' => $account->email_verified,
                'avatar_url' => $account->avatar_url,
                'is_valid' => $user->isValidConnectedIdentity($account),
                'is_avatar_source' => $user->profile_avatar_social_account_id === $account->id,
                'created_at' => $account->created_at,
            ]);

        return Inertia::render('settings/profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'profileAvatar' => [
                'url' => $user->profileAvatarUrl(),
                'source_id' => $user->profile_avatar_social_account_id,
            ],
            'connectedIdentities' => $socialAccounts,
            'oauthProviders' => $providers->availableProviders(),
            'apiTokens' => $user->tokens()
                ->latest()
                ->get(['id', 'name', 'last_used_at', 'created_at']),
            'newApiToken' => session('newApiToken'),
            'canCreateApiTokens' => $user->hasVerifiedEmail(),
            'twoFactor' => [
                'enabled' => $user->hasEnabledTwoFactorAuthentication(),
                'requiresPassword' => $user->hasPassword(),
            ],
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());
        $emailChanged = $request->user()->isDirty('email');

        if ($emailChanged) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();
        $request->user()->refreshProfileAvatarSource();

        if ($emailChanged && $request->user() instanceof MustVerifyEmail) {
            $user = $request->user();

            app()->terminating(function () use ($user): void {
                try {
                    $user->sendEmailVerificationNotification();
                } catch (Throwable $exception) {
                    report($exception);
                }
            });
        }

        return Redirect::route('profile.edit');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
