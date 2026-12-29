<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use Throwable;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                ...$user->only(['id', 'name', 'email', 'email_verified_at', 'is_instance_admin']),
                'profile_avatar_url' => $user->profileAvatarUrl(),
            ],
            'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
            'workspaces' => $user->workspaces()
                ->orderBy('workspaces.created_at')
                ->orderBy('workspaces.id')
                ->get(['workspaces.id', 'workspaces.name', 'workspaces.slug'])
                ->map(fn ($workspace) => [
                    'id' => $workspace->id,
                    'name' => $workspace->name,
                    'slug' => $workspace->slug,
                    'role' => $workspace->pivot->role,
                ]),
        ]);
    }

    public function update(ProfileUpdateRequest $request): JsonResponse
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

        return response()->json([
            'user' => [
                ...$request->user()->only(['id', 'name', 'email', 'email_verified_at', 'is_instance_admin']),
                'profile_avatar_url' => $request->user()->profileAvatarUrl(),
            ],
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json(['message' => 'Password updated.']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Account deleted.']);
    }

    public function prepareTwoFactor(Request $request, EnableTwoFactorAuthentication $enable): JsonResponse
    {
        $user = $request->user();

        abort_if($user->hasEnabledTwoFactorAuthentication(), 422, 'Two-factor authentication is already enabled.');

        $enable($user, true);

        return response()->json([
            'secret' => Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
            'otpauth_url' => $user->twoFactorQrCodeUrl(),
        ]);
    }

    public function confirmTwoFactor(Request $request, ConfirmTwoFactorAuthentication $confirm): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $confirm($request->user(), $data['code']);

        return response()->json([
            'message' => 'Two-factor authentication enabled.',
            'recovery_codes' => $request->user()->recoveryCodes(),
        ]);
    }

    public function disableTwoFactor(Request $request, DisableTwoFactorAuthentication $disable): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $disable($request->user());

        return response()->json(['message' => 'Two-factor authentication disabled.']);
    }
}
