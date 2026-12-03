<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Support\Tenancy\CurrentOrganization;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * The tenant root (TEN-01). Not itself organization-scoped.
 *
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string $slug
 * @property OrganizationStatus $status
 * @property string $timezone
 * @property string $locale
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Invitation> $invitations
 * @property-read Collection<int, Membership> $memberships
 * @property-read Collection<int, User> $members
 * @property-read Collection<int, Branch> $branches
 */
#[Fillable(['name', 'slug', 'status', 'timezone', 'locale'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, HasPublicId, SoftDeletes;

    protected $attributes = [
        'status' => 'active',
    ];

    protected static function booted(): void
    {
        static::creating(function (Organization $organization): void {
            $organization->timezone ??= (string) config('lms.default_timezone');
            $organization->locale ??= (string) config('app.locale');
        });

        // The slug is part of every address of the organization (TEN-02).
        static::updating(function (Organization $organization): void {
            if ($organization->isDirty('slug')) {
                throw new LogicException('An organization slug cannot change after creation.');
            }
        });
    }

    public function isActive(): bool
    {
        return $this->status === OrganizationStatus::Active;
    }

    /**
     * Add a person to this organization. Runs inside the organization, so it
     * needs no cross-organization access.
     */
    public function addMember(User $user, OrganizationRole $role, MembershipStatus $status = MembershipStatus::Active): Membership
    {
        return app(CurrentOrganization::class)->runAs($this, fn (): Membership => Membership::query()->create([
            'organization_id' => $this->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => $status,
        ]));
    }

    /**
     * Get the organization owner.
     */
    public function owner(): ?User
    {
        return $this->members()
            ->wherePivot('role', OrganizationRole::Owner->value)
            ->first();
    }

    /**
     * People with a membership of this organization (any status). Read-only:
     * add people with addMember().
     *
     * @return BelongsToMany<User, $this, Membership, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_memberships', 'organization_id', 'user_id')
            ->using(Membership::class)
            ->withPivot(['role', 'status'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrganizationStatus::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
