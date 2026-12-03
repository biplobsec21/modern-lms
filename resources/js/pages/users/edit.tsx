import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { StatusBadge } from '@/components/data/status-badge';
import { Button } from '@/components/ui/button';
import { MemberRolesCard } from '@/features/access/components/member-roles-card';
import { CorrectMobileForm } from '@/features/users/components/correct-mobile-form';
import { NothingToChangeCard } from '@/features/users/components/nothing-to-change-card';
import { ResetPasswordForm } from '@/features/users/components/reset-password-form';
import { UserDetailsCard } from '@/features/users/components/user-details-card';
import type { ManagedUser, UserAbilities } from '@/features/users/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { edit, index } from '@/routes/users';
import type { RoleOption } from '@/types/roles';

/*
 * User administration: manage one user (openspec: mobile-login-demo-users,
 * "Administrator-assisted recovery"; roles-and-permissions, ROL-04, ROL-05).
 * `can` is already narrowed by the server to this user; each form shows only
 * when its flag is true, and the server checks again on submit.
 */

type Props = {
    user: ManagedUser;
    assignableRoles: RoleOption[];
    /** Ids of the held roles the signed-in user may revoke. */
    revocableRoles: string[];
    can: UserAbilities;
};

export default function UsersEdit({
    user,
    assignableRoles,
    revocableRoles,
    can,
}: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    const nothingAllowed =
        !can.manageRoles && !can.resetPassword && !can.updateMobile;

    return (
        <>
            <Head title={t('Edit :name', { name: user.name })} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={
                        <span className="inline-flex flex-wrap items-center gap-2">
                            {user.name}
                            {user.is_self ? (
                                <StatusBadge tone="neutral">
                                    {t('You')}
                                </StatusBadge>
                            ) : null}
                            {user.status === 'suspended' ? (
                                <StatusBadge tone="danger">
                                    {t('Suspended')}
                                </StatusBadge>
                            ) : null}
                        </span>
                    }
                    description={t(
                        "Change this user's roles, password or mobile number.",
                    )}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={index(organization)}>
                                <ArrowLeft
                                    aria-hidden="true"
                                    className="rtl:rotate-180"
                                />
                                {t('Back to users')}
                            </Link>
                        </Button>
                    }
                />

                <div className="grid max-w-4xl gap-4">
                    <UserDetailsCard user={user} />

                    {nothingAllowed ? (
                        <NothingToChangeCard
                            isSelf={user.is_self}
                            suspended={user.status === 'suspended'}
                        />
                    ) : null}

                    {can.manageRoles ? (
                        <MemberRolesCard
                            userId={user.publicId}
                            userName={user.name}
                            roles={user.roles}
                            assignableRoles={assignableRoles}
                            revocableRoles={revocableRoles}
                        />
                    ) : null}

                    {can.resetPassword ? (
                        <ResetPasswordForm user={user} />
                    ) : null}

                    {can.updateMobile ? (
                        <CorrectMobileForm user={user} />
                    ) : null}
                </div>
            </div>
        </>
    );
}

UsersEdit.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
    user?: { publicId: string };
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Users'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
        {
            title: translate(props.translations, 'Edit user'),
            href:
                props.currentOrganization && props.user
                    ? edit([
                          props.currentOrganization.slug,
                          props.user.publicId,
                      ])
                    : '/',
        },
    ],
});
