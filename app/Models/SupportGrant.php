<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Enums\SupportGrantEndReason;
use App\Enums\SupportGrantState;
use App\Enums\SupportGrantStatus;
use App\Support\Tenancy\BelongsToOrganization;
use Carbon\CarbonInterface;
use Database\Factories\SupportGrantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A platform staff member's time-boxed, owner-approved, read-only access to
 * one organization (PRV-16, ROL-12).
 *
 * Every field is set by the support grant Actions; nothing is mass-assigned.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int $requested_by
 * @property string $reason
 * @property int $duration_hours
 * @property Carbon $requested_at
 * @property SupportGrantStatus $status
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $ended_at
 * @property int|null $ended_by
 * @property SupportGrantEndReason|null $end_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $requester
 * @property-read User|null $decider
 * @property-read User|null $ender
 */
class SupportGrant extends Model
{
    /** @use HasFactory<SupportGrantFactory> */
    use BelongsToOrganization, HasFactory, HasPublicId;

    /** Longest grant a person may request (PRV-16). */
    public const MAX_HOURS = 24;

    /** An undecided request lapses after this many hours. */
    public const PENDING_HOURS = 24;

    /** @var list<string> */
    protected $guarded = ['*'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_hours' => 'integer',
            'requested_at' => 'datetime',
            'status' => SupportGrantStatus::class,
            'decided_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'ended_at' => 'datetime',
            'end_reason' => SupportGrantEndReason::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function ender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    /**
     * The grant as people see it now (or at the given moment).
     */
    public function state(?CarbonInterface $at = null): SupportGrantState
    {
        $at ??= now();

        return match ($this->status) {
            SupportGrantStatus::Pending => $at->lt($this->requested_at->copy()->addHours(self::PENDING_HOURS))
                ? SupportGrantState::Pending
                : SupportGrantState::Lapsed,
            SupportGrantStatus::Approved => $this->ends_at !== null && $at->lt($this->ends_at)
                ? SupportGrantState::Active
                : SupportGrantState::Expired,
            SupportGrantStatus::Denied => SupportGrantState::Denied,
            SupportGrantStatus::Cancelled => SupportGrantState::Cancelled,
            SupportGrantStatus::Ended => SupportGrantState::Ended,
        };
    }

    /**
     * Grants that let their holder in right now: approved and within their
     * time box.
     *
     * @param  Builder<SupportGrant>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $now = now();

        $query->where('status', SupportGrantStatus::Approved->value)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>', $now);
    }

    /**
     * Pending (not yet lapsed) or active grants.
     *
     * @param  Builder<SupportGrant>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where(function (Builder $inner): void {
            $inner->where(fn (Builder $pending) => $pending
                ->where('status', SupportGrantStatus::Pending->value)
                ->where('requested_at', '>', now()->subHours(self::PENDING_HOURS)))
                ->orWhere(fn (Builder $active) => $active
                    ->where('status', SupportGrantStatus::Approved->value)
                    ->where('ends_at', '>', now()));
        });
    }
}
