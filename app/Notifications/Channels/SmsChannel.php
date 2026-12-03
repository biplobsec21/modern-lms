<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Models\User;
use App\Support\Sms\SmsSender;
use Illuminate\Notifications\Notification;
use LogicException;

/**
 * Sends a notification's `toSms()` text to the account's mobile number
 * through the configured SMS driver.
 */
final class SmsChannel
{
    public function __construct(private readonly SmsSender $sms) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! method_exists($notification, 'toSms')) {
            throw new LogicException('SMS notifications go to a user and must define toSms().');
        }

        $mobile = $notifiable->mobile;

        if ($mobile === null || $mobile === '') {
            return;
        }

        $this->sms->send($mobile, (string) $notification->toSms($notifiable));
    }
}
