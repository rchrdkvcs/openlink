<?php

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Laravel\Fortify\Fortify;

class EmailVerifiedResponse implements VerifyEmailResponse
{
    public function toResponse($request): RedirectResponse
    {
        Inertia::flash('emailVerified', true);

        return redirect()->intended(Fortify::redirects('email-verification'));
    }
}
