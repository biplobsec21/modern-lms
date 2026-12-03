import { Head } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import type { PendingUpload } from '@/types/files';
import { OrganizationMark } from '@/features/organizations/components/organization-mark';
import { OrganizationInvitationsList } from '@/features/organizations/components/organization-invitations-list';
import { OrganizationMembersList } from '@/features/organizations/components/organization-members-list';
import { OrganizationProfileForm } from '@/features/organizations/components/organization-profile-form';
import type {
    LocaleOption,
    OrganizationProfile,
} from '@/features/organizations/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit } from '@/routes/organization/settings';
import type {
    OrganizationAbilities,
    OrganizationInvitation,
    OrganizationMember,
    OrganizationSummary,
    RoleOption,
} from '@/types';

/*
 * Settings of the organization in the address: its profile (logo, name,
 * contact details, time zone, language), members and pending invitations. Organizations are created and archived by operators,
 * so there is no create, delete or leave action here.
 */

type Props = {
    organization: OrganizationSummary;
    profile: OrganizationProfile;
    /** The newest logo upload not in use yet; null for people who cannot update. */
    logoUpload: PendingUpload | null;
    /** IANA time zone identifiers for the profile form. */
    timezones: string[];
    locales: LocaleOption[];
    members: OrganizationMember[];
    invitations: OrganizationInvitation[];
    can: OrganizationAbilities;
    /** Roles the signed-in user may offer in an invitation. */
    availableRoles: RoleOption[];
};

export default function OrganizationSettings({
    organization,
    profile,
    logoUpload,
    timezones,
    locales,
    members,
    invitations,
    can,
    availableRoles,
}: Props) {
    const { t } = useTranslation();
    const pageTitle = t('Organization');

    return (
        <>
            <Head title={pageTitle} />

            <h1 className="sr-only">{pageTitle}</h1>

            <div className="flex flex-col space-y-10">
                {can.update ? (
                    <OrganizationProfileForm
                        organization={organization}
                        profile={profile}
                        timezones={timezones}
                        locales={locales}
                        logoUpload={logoUpload}
                        canUpdate={can.update}
                    />
                ) : (
                    <div className="flex items-center gap-3">
                        <OrganizationMark
                            organization={{
                                name: organization.name,
                                logoUrl: profile.logo?.url ?? null,
                            }}
                            className="size-10 rounded-lg border border-border"
                        />
                        <Heading variant="small" title={organization.name} />
                    </div>
                )}

                <OrganizationMembersList
                    organization={organization}
                    members={members}
                    canInvite={can.inviteMember}
                    availableRoles={availableRoles}
                />

                <OrganizationInvitationsList
                    organization={organization}
                    invitations={invitations}
                    canResendInvitation={can.inviteMember}
                    canCancelInvitation={can.cancelInvitation}
                />
            </div>
        </>
    );
}

// Layout props are resolved outside React, so use the pure `translate()`
// helper with the shared `translations` prop instead of the hook.
OrganizationSettings.layout = (props: {
    organization: { slug: string };
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Organization'),
            href: edit(props.organization.slug),
        },
    ],
});
