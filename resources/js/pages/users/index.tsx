import { Head, Link } from '@inertiajs/react';
import { UserPlus } from 'lucide-react';
import { PageHeader } from '@/components/data/page-header';
import { Button } from '@/components/ui/button';
import { Pagination } from '@/components/data/pagination';
import { UsersSearch } from '@/features/users/components/users-search';
import { UsersTable } from '@/features/users/components/users-table';
import { usersEmptyState } from '@/features/users/lib/users-empty-state';
import type {
    PaginatedUsers,
    UserAbilities,
    UserFilters,
} from '@/features/users/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { translate } from '@/lib/i18n';
import type { Translations } from '@/lib/i18n';
import { create, index } from '@/routes/users';
import type { RoleOption } from '@/types/roles';

/*
 * User administration: the list of the organization's users
 * (openspec: mobile-login-demo-users, capability user-administration).
 */

type Props = {
    users: PaginatedUsers;
    filters: UserFilters;
    assignableRoles: RoleOption[];
    can: UserAbilities;
};

export default function UsersIndex({ users, filters, can }: Props) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const empty = usersEmptyState(t, filters.search !== '', can.create);

    return (
        <>
            <Head title={t('Users')} />
            <div className="flex flex-1 flex-col gap-4">
                <PageHeader
                    title={t('Users')}
                    description={t(
                        'Manage the people in your organization and their roles.',
                    )}
                    actions={
                        can.create ? (
                            <Button asChild>
                                <Link href={create(organization)}>
                                    <UserPlus aria-hidden="true" />
                                    {t('Add user')}
                                </Link>
                            </Button>
                        ) : null
                    }
                />

                <UsersTable
                    users={users.data}
                    emptyTitle={empty.title}
                    emptyDescription={empty.description}
                    toolbar={<UsersSearch search={filters.search} />}
                />

                <Pagination meta={users.meta} emptyLabel={empty.title} />
            </div>
        </>
    );
}

UsersIndex.layout = (props: {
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
    ],
});
