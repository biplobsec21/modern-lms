<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\AuditAction;
use App\Models\User;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEvent;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;

/**
 * Sign-in and security events of the framework and packages, written to the
 * platform audit history and the security log (AUD-01, AUD-06, SEC-12).
 *
 * Only the mobile number as entered is kept for a failed or blocked sign-in,
 * never the password.
 */
class RecordSecurityEvents
{
    public function __construct(private readonly AuditLog $audit) {}

    public function handleLogin(Login $event): void
    {
        $this->forUser(AuditAction::SignedIn, $event->user, [
            'remember' => $event->remember,
            'via' => request()->route()?->getName(),
        ]);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user !== null) {
            $this->forUser(AuditAction::SignedOut, $event->user);
        }
    }

    public function handleFailed(Failed $event): void
    {
        $identifier = $event->credentials['mobile'] ?? null;

        $this->audit->recordPlatform(
            AuditAction::SignInFailed,
            $event->user instanceof User ? AuditSubject::for($event->user) : null,
            identifier: is_string($identifier) ? $identifier : null,
        );
    }

    public function handleLockout(Lockout $event): void
    {
        $identifier = $event->request->input('mobile');

        $this->audit->recordPlatform(
            AuditAction::SignInLockedOut,
            identifier: is_string($identifier) ? $identifier : null,
        );
    }

    public function handleTwoFactorEnabled(TwoFactorAuthenticationEnabled $event): void
    {
        $this->twoFactor(AuditAction::TwoFactorEnabled, $event);
    }

    public function handleTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->twoFactor(AuditAction::TwoFactorConfirmed, $event);
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $this->twoFactor(AuditAction::TwoFactorDisabled, $event);
    }

    public function handleRecoveryCodesGenerated(RecoveryCodesGenerated $event): void
    {
        $this->forUser(AuditAction::RecoveryCodesRegenerated, $event->user);
    }

    public function handlePasskeyRegistered(PasskeyRegistered $event): void
    {
        $this->forUser(AuditAction::PasskeyAdded, $event->user, ['passkey' => $event->passkey->name]);
    }

    public function handlePasskeyDeleted(PasskeyDeleted $event): void
    {
        $this->forUser(AuditAction::PasskeyRemoved, $event->user, ['passkey' => $event->passkey->name]);
    }

    private function twoFactor(AuditAction $action, TwoFactorAuthenticationEvent $event): void
    {
        $this->forUser($action, $event->user);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function forUser(AuditAction $action, mixed $user, array $metadata = []): void
    {
        if (! $user instanceof User) {
            return;
        }

        $this->audit->recordPlatform($action, AuditSubject::for($user), metadata: array_filter($metadata, fn ($value) => $value !== null), actor: $user);
    }
}
