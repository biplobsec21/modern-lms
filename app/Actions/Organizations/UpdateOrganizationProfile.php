<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

use App\Domain\Organizations\ContactPhone;
use App\Domain\Organizations\InvalidOrganizationName;
use App\Domain\Organizations\InvalidOrganizationProfile;
use App\Domain\Organizations\OrganizationNaming;
use App\Enums\AuditAction;
use App\Events\Organizations\OrganizationRenamed;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit\AuditChanges;
use App\Support\Audit\AuditLog;
use App\Support\Audit\AuditSubject;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

class UpdateOrganizationProfile
{
    /** Profile fields other than the name, audited together. */
    private const array DETAILS = ['contact_email', 'contact_phone', 'contact_address', 'timezone', 'locale'];

    public function __construct(
        private readonly OrganizationNaming $naming,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Save the organization's profile on behalf of the given user (ORG-02,
     * ORG-03). The slug, and so every address, stays as it is (TEN-02).
     *
     * A name change is recorded as a rename, as before; changes to the other
     * fields as one "details updated" entry. Saving unchanged values records
     * nothing. The caller authorizes the actor.
     *
     * @throws InvalidOrganizationName
     * @throws InvalidOrganizationProfile
     */
    public function handle(User $actor, Organization $organization, OrganizationProfileData $data): Organization
    {
        $name = $this->naming->normalize($data->name);
        $this->naming->assertAcceptable($name);
        $details = $this->details($data);

        return DB::transaction(function () use ($actor, $organization, $name, $details) {
            $organization = Organization::whereKey($organization->id)->lockForUpdate()->firstOrFail();

            $previousName = $organization->name;
            $before = $organization->only(self::DETAILS);
            $changed = array_keys(array_filter($details, fn ($value, $key) => $before[$key] !== $value, ARRAY_FILTER_USE_BOTH));

            if ($previousName === $name && $changed === []) {
                return $organization;
            }

            $organization->update(['name' => $name, ...$details]);

            if ($previousName !== $name) {
                $this->audit->record(
                    $organization,
                    AuditAction::OrganizationRenamed,
                    AuditSubject::for($organization),
                    AuditChanges::between(['name' => $previousName], ['name' => $name]),
                    actor: $actor,
                );

                OrganizationRenamed::dispatch($organization->id, $actor->id, $previousName, $name);
            }

            if ($changed !== []) {
                $this->audit->record(
                    $organization,
                    AuditAction::OrganizationUpdated,
                    AuditSubject::for($organization),
                    AuditChanges::between(
                        array_intersect_key($before, array_flip($changed)),
                        array_intersect_key($details, array_flip($changed)),
                    ),
                    actor: $actor,
                );
            }

            return $organization;
        });
    }

    /**
     * The other fields in their stored form: blanks as null, the email in
     * lower case, the phone in E.164.
     *
     * @return array{contact_email: string|null, contact_phone: string|null, contact_address: string|null, timezone: string, locale: string}
     *
     * @throws InvalidOrganizationProfile
     */
    private function details(OrganizationProfileData $data): array
    {
        $blankToNull = fn (?string $value): ?string => ($value = trim((string) $value)) === '' ? null : $value;

        $phone = $blankToNull($data->contactPhone);
        $e164 = $phone === null ? null : ContactPhone::normalize($phone, config()->string('lms.phone_region'));

        if ($phone !== null && $e164 === null) {
            throw InvalidOrganizationProfile::phone();
        }

        if (! in_array($data->timezone, DateTimeZone::listIdentifiers(), true)) {
            throw InvalidOrganizationProfile::timezone();
        }

        if (! array_key_exists($data->locale, config()->array('lms.locales'))) {
            throw InvalidOrganizationProfile::locale();
        }

        $email = $blankToNull($data->contactEmail);

        return [
            'contact_email' => $email === null ? null : mb_strtolower($email),
            'contact_phone' => $e164,
            'contact_address' => $blankToNull($data->contactAddress),
            'timezone' => $data->timezone,
            'locale' => $data->locale,
        ];
    }
}
