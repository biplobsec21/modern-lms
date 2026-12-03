<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use App\Support\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $user_id
 * @property MembershipStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable(['organization_id', 'user_id', 'status'])]
class Membership extends Pivot
{
    use BelongsToOrganization;

    /**
     * @var string
     */
    protected $table = 'organization_memberships';

    /**
     * @var bool
     */
    public $incrementing = true;

    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === MembershipStatus::Active;
    }

    /**
     * The membership status of a user loaded through `Organization::members()`.
     */
    public static function statusOf(User $member): MembershipStatus
    {
        /** @var self $membership */
        $membership = $member->getRelation('pivot');

        return $membership->status;
    }

    /**
     * @param  Builder<Membership>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), MembershipStatus::Active->value);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
        ];
    }
}
