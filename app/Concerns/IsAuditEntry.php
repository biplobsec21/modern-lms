<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Support\Audit\AuditEntryImmutable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared shape and guards of an audit entry (AUD-02, AUD-03, AUD-08).
 *
 * Entries are written once by App\Support\Audit\AuditLog and never changed:
 * saving an existing entry or deleting one throws here, before the database
 * triggers would refuse it too. The retention run removes old entries with a
 * query on its own connection, which does not go through these models.
 *
 * @property int $id
 * @property string $public_id
 * @property int $sequence
 * @property string $action
 * @property string $actor_type
 * @property int|null $actor_id
 * @property string|null $actor_public_id
 * @property string|null $actor_name
 * @property string|null $subject_type
 * @property string|null $subject_public_id
 * @property string|null $subject_label
 * @property array<string, mixed>|null $changes
 * @property string|null $reason
 * @property array<string, mixed>|null $metadata
 * @property string|null $request_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property int|null $impersonator_id
 * @property int|null $support_grant_id
 * @property CarbonImmutable $occurred_at
 * @property int $key_version
 * @property string $previous_hash
 * @property string $hash
 */
trait IsAuditEntry
{
    use HasPublicId;

    public static function bootIsAuditEntry(): void
    {
        static::updating(fn (Model $entry) => throw AuditEntryImmutable::onUpdate());
        static::deleting(fn (Model $entry) => throw AuditEntryImmutable::onDelete());
    }

    public function initializeIsAuditEntry(): void
    {
        $this->timestamps = false;
        $this->dateFormat = 'Y-m-d H:i:s.u';
        $this->guarded = [];
        $this->mergeCasts([
            'changes' => 'array',
            'metadata' => 'array',
            'occurred_at' => 'datetime',
            'sequence' => 'integer',
            'key_version' => 'integer',
        ]);
    }
}
