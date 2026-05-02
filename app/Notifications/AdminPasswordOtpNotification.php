<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminPasswordOtpNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $otp,
        private readonly int $expiresInMinutes,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Password Reset OTP')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('An administrator has requested a one-time password reset code for your account.')
            ->line('OTP: '.$this->otp)
            ->line('This code expires in '.$this->expiresInMinutes.' minutes.')
            ->line('Use this OTP as the `token` value in the reset password API.');
    }

    public function otp(): string
    {
        return $this->otp;
    }
}