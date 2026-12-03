<?php

namespace App\Notifications\Organizations;

use App\Models\Invitation as InvitationModel;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationInvitation extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public InvitationModel $invitation)
    {
        //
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
            'inviterName' => $this->invitation->inviter->name,
            'organizationName' => $this->invitation->organization->name,
            'url' => $this->link(),
        ]);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $organization = $this->invitation->organization;
        $inviter = $this->invitation->inviter;

        return (new MailMessage)
            ->subject(__("You've been invited to join :organizationName", ['organizationName' => $organization->name]))
            ->line(__(':inviterName has invited you to join the :organizationName organization.', [
                'inviterName' => $inviter->name,
                'organizationName' => $organization->name,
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
            'invitation_id' => $this->invitation->id,
            'organization_id' => $this->invitation->organization_id,
            'organization_name' => $this->invitation->organization->name,
            'role' => $this->invitation->role?->name,
        ];
    }

    private function link(): string
    {
        return route('login', ['invitation' => $this->invitation->code]);
    }
}
