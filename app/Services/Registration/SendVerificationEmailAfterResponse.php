<?php

namespace App\Services\Registration;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Throwable;

class SendVerificationEmailAfterResponse extends SendEmailVerificationNotification
{
    public function handle(Registered $event): void
    {
        app()->terminating(function () use ($event): void {
            try {
                parent::handle($event);
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
