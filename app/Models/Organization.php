<?php

namespace App\Models;

use App\Concerns\HasPublicId;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Enums\SystemRole;
use App\Support\Access\MemberRoles;
use App\Support\Tenancy\CurrentOrganization;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
 * @property Carbon|null $status_changed_at
 * @property int|null $status_changed_by
 * @property string $timezone
 * @property string $locale
 * @property string|null $contact_email
 * @property string|null $contact_phone
 * @property string|null $contact_address
 * @property int|null $logo_media_file_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Invitation> $invitations
 * @property-read Collection<int, Membership> $memberships
 * @property-read Collection<int, User> $members
 * @property-read Collection<int, Branch> $branches
 * @property-read MediaFile|null $logoFile
 */
#[Fillable(['name', 'slug', 'status', 'timezone', 'locale', 'contact_email', 'contact_phone', 'contact_address'])]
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
     * Add a person to this organization with a first role (a template or one
     * of this organization's custom roles). Runs inside the organization, so
     * it needs no cross-organization access. Records no audit entry: Actions
     * that add people record their own.
     */
    public function addMember(User $user, SystemRole|Role|null $role = SystemRole::Learner, MembershipStatus $status = MembershipStatus::Active): Membership
    {
        $membership = app(CurrentOrganization::class)->runAs($this, fn (): Membership => Membership::query()->create([
            'organization_id' => $this->id,
            'user_id' => $user->id,
            'status' => $status,
        ]));

        if ($role !== null) {
            $roles = app(MemberRoles::class);
            $roles->grant($this, $user, $role instanceof SystemRole ? $roles->template($role) : $role);
        }

        return $membership;
    }

    /**
     * Get an owner of the organization (the earliest added).
     */
    public function owner(): ?User
    {
        $roles = app(MemberRoles::class);

        return $roles->holdersQuery($this, $roles->template(SystemRole::Owner))->orderBy('id')->first();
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
            ->withPivot(['status'])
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
     * The clean logo in use (ORG-09). Set and cleared only by the logo
     * Actions, never by mass assignment.
     *
     * @return BelongsTo<MediaFile, $this>
     */
    public function logoFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'logo_media_file_id');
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
            'status_changed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
