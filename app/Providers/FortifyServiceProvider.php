<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Responses\EmailVerifiedResponse;
use App\Models\InviteLink;
use App\Services\ApplicationHost;
use App\Services\InstanceSettings;
use App\Services\OAuth\OAuthProviderRegistry;
use App\Services\Registration\AccountRegistration;
use App\Services\Registration\SendVerificationEmailAfterResponse;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['fortify.domain' => $this->app->make(ApplicationHost::class)->host()]);

        $this->app->bind(SendEmailVerificationNotification::class, SendVerificationEmailAfterResponse::class);
        $this->app->singleton(VerifyEmailResponse::class, EmailVerifiedResponse::class);
    }

    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    private function configureActions(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
    }

    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'canRegister' => app(AccountRegistration::class)->allowsNewUser(),
            'oauthProviders' => app(OAuthProviderRegistry::class)->availableProviders(),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn (Request $request) => $this->registerView($request));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));
    }

    private function registerView(Request $request): Response
    {
        $registration = app(AccountRegistration::class);
        $inviteLink = $this->usableInviteLink($request->query('invite'));

        if (! $registration->allowsNewUser($inviteLink)) {
            return Inertia::render('auth/RegistrationUnavailable', [
                'mode' => app(InstanceSettings::class)->get('registration_mode'),
            ]);
        }

        return Inertia::render('auth/Register', [
            'invite' => $registration->acceptsInvite($inviteLink) ? [
                'token' => $inviteLink->token,
                'workspace' => $inviteLink->workspace->name,
                'role' => $inviteLink->role,
            ] : null,
            'oauthProviders' => app(OAuthProviderRegistry::class)->availableProviders(),
        ]);
    }

    private function usableInviteLink(mixed $token): ?InviteLink
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        $inviteLink = InviteLink::query()->where('token', $token)->first();

        return $inviteLink?->isUsable() ? $inviteLink->load('workspace:id,name') : null;
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)
            ->by((string) $request->session()->get('login.id'))
            ->response(function (Request $request, array $headers): never {
                $seconds = (int) ($headers['Retry-After'] ?? 60);

                throw ValidationException::withMessages([
                    $request->filled('recovery_code') ? 'recovery_code' : 'code' => trans('auth.throttle', [
                        'seconds' => $seconds,
                        'minutes' => (int) ceil($seconds / 60),
                    ]),
                ])->status(429);
            }));
    }
}
