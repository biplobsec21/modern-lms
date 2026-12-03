<?php

declare(strict_types=1);

namespace App\Notifications\Organizations;

use App\Models\Invitation as InvitationModel;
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
 * Tells an invitee who invited them, to which organization, and where to
 * sign in (ORG-05).
 *
 * It reads plain values when it is created, inside the inviting
 * organization: the invitation is organization-owned, so restoring the model
 * on a queue worker, where no organization is selected yet, would fail
 * closed. The sign-in link carries the invitation code, so the payload is
 * encrypted on the queue (OPS-06).
 */
#[Queue(QueueName::Notifications)]
#[Tries(3)]
#[Backoff([10, 60, 300])]
#[Timeout(30)]
class OrganizationInvitation extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public readonly string $inviterName;

    public readonly string $organizationName;

    public readonly string $invitationPublicId;

    public readonly string $code;

    public function __construct(InvitationModel $invitation)
    {
        $this->inviterName = $invitation->inviter->name;
        $this->organizationName = $invitation->organization->name;
        $this->invitationPublicId = $invitation->public_id;
        $this->code = $invitation->code;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // Every account has a mobile number; email is optional (ACC-01).
        $channels = [SmsChannel::class];

        if ($notifiable instanceof User && filled($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * The SMS text: who invited, to which organization, and where to sign in.
     * It names no role permissions and no organization data.
     */
    public function toSms(object $notifiable): string
    {
        return __(':inviterName invited you to join :organizationName. Sign in to accept or decline: :url', [
            'inviterName' => $this->inviterName,
            'organizationName' => $this->organizationName,
            'url' => $this->link(),
        ]);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__("You've been invited to join :organizationName", ['organizationName' => $this->organizationName]))
            ->line(__(':inviterName has invited you to join the :organizationName organization.', [
                'inviterName' => $this->inviterName,
                'organizationName' => $this->organizationName,
            ]))
            ->line(__('Log in and visit your dashboard to accept or decline this invitation.'))
            ->action(
                __('Log in'),
                $this->link(),
            );
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'invitation' => $this->invitationPublicId,
            'organization_name' => $this->organizationName,
        ];
    }

    private function link(): string
    {
        return route('login', ['invitation' => $this->code]);
    }
}
