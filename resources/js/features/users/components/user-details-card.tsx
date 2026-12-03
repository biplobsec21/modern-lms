import { DetailItem } from '@/components/data/detail-item';
import { RoleBadges } from '@/components/data/role-badges';
import { SectionCard } from '@/components/data/section-card';
import { UserStatusBadge } from '@/features/users/components/user-status-badge';
import type { ManagedUser } from '@/features/users/types';
import { useTranslation } from '@/hooks/use-translation';

export type UserDetailsCardProps = {
    user: ManagedUser;
};

/** Read-only account details of one user. */
export function UserDetailsCard({ user }: UserDetailsCardProps) {
    const { t, locale } = useTranslation();
    const dateFormat = new Intl.DateTimeFormat(locale, { dateStyle: 'medium' });
    const formatDate = (value: string | null) =>
        value ? dateFormat.format(new Date(value)) : null;

    return (
        <SectionCard title={t('Account details')}>
            <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
                <DetailItem label={t('Name')}>{user.name}</DetailItem>
                <DetailItem label={t('Mobile number')}>
                    <span dir="ltr" className="tabular">
                        {user.mobile}
                    </span>
                </DetailItem>
                <DetailItem label={t('Email')}>
                    {user.email ?? (
                        <span className="text-muted-foreground">
                            {t('Not provided')}
                        </span>
                    )}
                </DetailItem>
                <DetailItem label={t('Roles')}>
                    <RoleBadges roles={user.roles} />
                </DetailItem>
                <DetailItem label={t('Status')}>
                    <UserStatusBadge user={user} />
                </DetailItem>
                <DetailItem label={t('Created')}>
                    {formatDate(user.created_at) ?? '—'}
                </DetailItem>
                <DetailItem label={t('First signed in')}>
                    {formatDate(user.first_signed_in_at) ?? (
                        <span className="text-muted-foreground">
                            {t('Not signed in yet')}
                        </span>
                    )}
                </DetailItem>
            </dl>
        </SectionCard>
    );
}
