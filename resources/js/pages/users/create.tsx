import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/data/page-header';
import { Card, CardContent } from '@/components/ui/card';
import { CreateUserForm } from '@/features/users/components/create-user-form';
import type { UserAbilities } from '@/features/users/types';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index } from '@/routes/users';
import type { RoleOption } from '@/types/roles';

/*
 * User administration: create a user (openspec: mobile-login-demo-users,
 * "Administrators create users"). There is no public signup, so this is the
 * only way an account comes to exist.
 */

type Props = {
    assignableRoles: RoleOption[];
    can: UserAbilities;
};

export default function UsersCreate({ assignableRoles }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Add user')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Add user')}
                    description={t(
                        'Create an account for someone in your organization. People cannot sign up on their own.',
                    )}
                />

                <Card className="max-w-2xl">
                    <CardContent>
                        <CreateUserForm assignableRoles={assignableRoles} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

UsersCreate.layout = (props: {
    currentOrganization?: { slug: string } | null;
    translations?: Translations;
}) => ({
    breadcrumbs: [
        {
            title: translate(props.translations, 'Users'),
            href: props.currentOrganization
                ? index(props.currentOrganization.slug)
                : '/',
        },
        {
            title: translate(props.translations, 'Add user'),
            href: props.currentOrganization
                ? create(props.currentOrganization.slug)
                : '/',
        },
    ],
});
