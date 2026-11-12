<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailWithOtp extends VerifyEmail
{
    public function __construct(private readonly string $code)
    {
    }

    public function toMail($notifiable): MailMessage
    {
        $verifyUrl = static::verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verify Your Email Address')
            ->line('Click the button below to verify your email address.')
            ->action('Verify Email Address', $verifyUrl)
            ->line('Or, enter this code on the verification page instead:')
            ->line("**{$this->code}**")
            ->line('This code expires in 10 minutes.')
            ->line('If you did not create an account, no further action is required.');
    }
}
