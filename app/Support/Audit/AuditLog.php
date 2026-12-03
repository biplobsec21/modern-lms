<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Enums\AuditAction;
use App\Models\AuditEntry;
use App\Models\Organization;
use App\Models\PlatformAuditEntry;
use App\Models\User;
use App\Support\Access\SupportVisit;
use App\Support\RequestId;
use App\Support\Tenancy\CurrentOrganization;
use App\Support\Tenancy\OrganizationMismatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Writes audit entries (AUD-01, AUD-02, AUD-07).
 *
 * Call it inside the Action's own transaction, after the change was written:
 * the entry then commits or rolls back together with the change, so a failed
 * action never leaves an entry saying it happened.
 *
 * Organization actions name their organization explicitly, because Actions
 * receive it as an argument; account and sign-in events go to the platform
 * history with recordPlatform().
 */
final class AuditLog
{
    public function __construct(
        private readonly CurrentOrganization $current,
        private readonly SupportVisit $supportVisit,
    ) {}

    /**
     * @param  array<string, mixed>  $changes  usually AuditChanges::between()
     * @param  array<string, mixed>  $metadata
     *
     * @throws AuditKeyMissing
     * @throws OrganizationMismatch
     */
    public function record(
        Organization $organization,
        AuditAction $action,
        ?AuditSubject $subject = null,
        array $changes = [],
        ?string $reason = null,
        array $metadata = [],
        ?User $actor = null,
    ): AuditEntry {
        if ($action->isPlatform()) {
            throw new InvalidArgumentException("[{$action->value}] belongs to the platform history; use recordPlatform().");
        }

        if ($this->current->has() && ! $this->current->isCrossOrganization() && $this->current->id() !== $organization->id) {
            throw OrganizationMismatch::onWrite();
        }

        return $this->current->runAs($organization, function () use ($organization, $action, $subject, $changes, $reason, $metadata, $actor): AuditEntry {
            $entry = new AuditEntry;
            $entry->organization_id = $organization->id;

            $this->write($entry, AuditChain::forOrganization($organization->id), $action, $subject, $changes, $reason, $metadata, $actor);

            return $entry;
        });
    }

    /**
     * @param  array<string, mixed>  $changes
     * @param  array<string, mixed>  $metadata
     * @param  string|null  $identifier  the mobile number as entered, for a sign-in without a known user
     *
     * @throws AuditKeyMissing
     */
    public function recordPlatform(
        AuditAction $action,
        ?AuditSubject $subject = null,
        array $changes = [],
        ?string $reason = null,
        array $metadata = [],
        ?User $actor = null,
        ?string $identifier = null,
    ): PlatformAuditEntry {
        if (! $action->isPlatform()) {
            throw new InvalidArgumentException("[{$action->value}] belongs to an organization history; use record().");
        }

        $entry = new PlatformAuditEntry;
        $entry->identifier = $identifier === null ? null : mb_substr($identifier, 0, 32);

        $this->write($entry, AuditChain::PLATFORM, $action, $subject, $changes, $reason, $metadata, $actor);

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @param  array<string, mixed>  $metadata
     */
    private function write(
        AuditEntry|PlatformAuditEntry $entry,
        string $chain,
        AuditAction $action,
        ?AuditSubject $subject,
        array $changes,
        ?string $reason,
        array $metadata,
        ?User $actor,
    ): void {
        // Fails before anything is written when the key is missing.
        $keyVersion = AuditChain::currentKeyVersion();

        // Set here rather than on "creating", because the hash covers it.
        $entry->public_id = (string) Str::ulid();
        $entry->action = $action->value;
        $this->fillActor($entry, $actor);
        $entry->subject_type = $subject?->type;
        $entry->subject_public_id = $subject?->publicId;
        $entry->subject_label = $subject?->label === null ? null : mb_substr($subject->label, 0, 255);
        $entry->changes = $changes === [] ? null : AuditChanges::clean($changes);
        $entry->reason = $reason === null || trim($reason) === '' ? null : mb_substr($reason, 0, AuditChanges::MAX_VALUE_LENGTH);
        $entry->metadata = $metadata === [] ? null : AuditChanges::clean($metadata);
        $this->fillRequest($entry);
        // An entry written while platform staff act under a support grant
        // names the grant (AUD-08). Platform entries never do.
        $entry->support_grant_id = $entry instanceof AuditEntry
            ? $this->supportVisit->grantFor($entry->organization_id)?->id
            : null;
        $entry->key_version = $keyVersion;

        DB::transaction(function () use ($entry, $chain): void {
            $head = $this->lockHead($chain);

            $entry->sequence = $head->sequence + 1;
            $entry->previous_hash = $head->hash;
            $entry->occurred_at = now();
            $entry->hash = AuditChain::hash($entry);
            $entry->save();

            DB::table('audit_chain_heads')->where('chain', $chain)->update([
                'sequence' => $entry->sequence,
                'hash' => $entry->hash,
                'updated_at' => now(),
            ]);
        });

        if ($action->isSecurityEvent()) {
            // Only once the whole action has committed (SEC-12).
            DB::afterCommit(fn () => SecurityLog::entry($entry));
        }
    }

    private function fillActor(AuditEntry|PlatformAuditEntry $entry, ?User $actor): void
    {
        $actor ??= Auth::user() instanceof User ? Auth::user() : null;

        if ($actor !== null) {
            $entry->actor_type = 'user';
            $entry->actor_id = $actor->id;
            $entry->actor_public_id = $actor->public_id;
            $entry->actor_name = $actor->name;

            return;
        }

        // A request without a signed-in person (a failed sign-in) is a guest;
        // scheduled work and console commands are the system.
        $entry->actor_type = $this->request() !== null ? 'guest' : 'system';
    }

    private function fillRequest(AuditEntry|PlatformAuditEntry $entry): void
    {
        $entry->request_id = RequestId::current();

        $request = $this->request();

        if ($request === null) {
            return;
        }

        $entry->ip_address = $request->ip();
        $userAgent = $request->userAgent();
        $entry->user_agent = $userAgent === null || $userAgent === '' ? null : mb_substr($userAgent, 0, 512);
    }

    /**
     * The HTTP request being handled, or null in a console command or job.
     */
    private function request(): ?Request
    {
        if (! app()->bound('request')) {
            return null;
        }

        $request = request();

        return $request->route() !== null ? $request : null;
    }

    /**
     * Lock this chain's head row for the rest of the transaction, so entries
     * of one history are numbered one at a time.
     */
    private function lockHead(string $chain): ChainHead
    {
        $head = DB::table('audit_chain_heads')->where('chain', $chain)->lockForUpdate()->first();

        if ($head === null) {
            DB::table('audit_chain_heads')->insertOrIgnore([
                'chain' => $chain,
                'sequence' => 0,
                'hash' => AuditChain::GENESIS,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $head = DB::table('audit_chain_heads')->where('chain', $chain)->lockForUpdate()->firstOrFail();
        }

        return new ChainHead((int) $head->sequence, (string) $head->hash);
    }
}
