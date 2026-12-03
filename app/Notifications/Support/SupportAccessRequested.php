<?php

declare(strict_types=1);

namespace App\Notifications\Support;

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
 * Tells an owner that platform staff asked to look at their organization
 * (PRV-16). It carries plain values, not the grant, and its link only opens
 * the Support access page, which needs sign-in and the owner role: the
 * message grants nothing by itself. It names the requester and the reason,
 * so the payload is encrypted on the queue (OPS-06).
 */
#[Queue(QueueName::Notifications)]
#[Tries(3)]
#[Backoff([10, 60, 300])]
#[Timeout(30)]
class SupportAccessRequested extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $requesterName,
        public readonly string $organizationName,
        public readonly string $organizationSlug,
        public readonly string $reason,
        public readonly int $hours,
    ) {}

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
        return __(':requester from platform support asks for :hours hours of read-only access to :organization: ":reason". Approve or deny: :url', [
            'requester' => $this->requesterName,
            'hours' => $this->hours,
            'organization' => $this->organizationName,
            'reason' => mb_strimwidth($this->reason, 0, 80, '...'),
            'url' => $this->link(),
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Support access requested for :organization', ['organization' => $this->organizationName]))
            ->line(__(':requester from platform support asks for read-only access to :organization for :hours hours.', [
                'requester' => $this->requesterName,
                'organization' => $this->organizationName,
                'hours' => $this->hours,
            ]))
            ->line(__('Reason: :reason', ['reason' => $this->reason]))
            ->line(__('Nothing is shared until an owner approves. You can end the access at any time.'))
            ->action(__('Review the request'), $this->link());
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'organization' => $this->organizationSlug,
            'requester' => $this->requesterName,
            'hours' => $this->hours,
        ];
    }

    private function link(): string
    {
        return route('organization.support-access.index', ['organization' => $this->organizationSlug]);
    }
}
