<?php

declare(strict_types=1);

namespace App\Notifications\Users;

use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Support\Queue\QueueName;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;

/**
 * Tells a person that an administrator set a temporary password on their
 * account, so a reset they did not ask for is noticed (ACC-03). It never
 * carries the password: the administrator hands that over themselves.
 */
#[Queue(QueueName::Notifications)]
#[Tries(3)]
#[Backoff([10, 60, 300])]
#[Timeout(30)]
class TemporaryPasswordSet extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $organizationName) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = [SmsChannel::class];

        if ($notifiable instanceof User && filled($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toSms(object $notifiable): string
    {
        return __('An administrator of :organization set a temporary password for your account. Choose your own when you sign in: :url If you did not expect this, contact platform support.', [
            'organization' => $this->organizationName,
            'url' => route('login'),
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('A temporary password was set for your account'))
            ->line(__('An administrator of :organization set a temporary password for your account and signed you out everywhere.', [
                'organization' => $this->organizationName,
            ]))
            ->line(__('You must choose your own password the next time you sign in.'))
            ->line(__('If you did not expect this, contact platform support.'))
            ->action(__('Log in'), route('login'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['organization_name' => $this->organizationName];
    }
}
