import { Lock } from 'lucide-react';
import { DataTable } from '@/components/data/data-table';
import type { DataTableColumn } from '@/components/data/data-table';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { FeatureStateBadge } from '@/features/feature-flags/components/feature-state-badge';
import type { PlatformFeatureRow } from '@/features/feature-flags/types';
import { useTranslation } from '@/hooks/use-translation';

export type PlatformFeaturesTableProps = {
    /** Every module of the catalogue, in catalogue order. */
    features: PlatformFeatureRow[];
    /** `button` is the row's Edit button, to return focus to afterwards. */
    onEdit: (feature: PlatformFeatureRow, button: HTMLButtonElement) => void;
};

/**
 * The optional modules with their catalogue default, the platform default
 * in force and whether the platform locked them (ORG-11).
 */
export function PlatformFeaturesTable({
    features,
    onEdit,
}: PlatformFeaturesTableProps) {
    const { t } = useTranslation();

    const columns: DataTableColumn<PlatformFeatureRow>[] = [
        {
            key: 'feature',
            header: t('Feature'),
            className: 'min-w-72 whitespace-normal',
            cell: (row) => (
                <span className="flex flex-col gap-0.5">
                    <span className="flex flex-wrap items-center gap-1.5">
                        <span className="font-medium">{row.label}</span>
                        {row.available ? null : (
                            <Badge variant="secondary">
                                {t('Not built yet')}
                            </Badge>
                        )}
                        {row.platformOnly ? (
                            <Badge variant="outline">
                                {t('Platform only')}
                            </Badge>
                        ) : null}
                    </span>
                    <span className="text-xs text-muted-foreground">
                        {row.summary}
                    </span>
                </span>
            ),
        },
        {
            key: 'requirements',
            header: t('Requirements'),
            className: 'whitespace-normal',
            cell: (row) => (
                <span
                    dir="ltr"
                    className="font-mono text-xs text-muted-foreground"
                >
                    {row.requirements.length > 0
                        ? row.requirements.join(', ')
                        : '—'}
                </span>
            ),
        },
        {
            key: 'catalogueDefault',
            header: t('Catalogue default'),
            cell: (row) => (
                <span className="text-muted-foreground">
                    {row.catalogueDefault ? t('On') : t('Off')}
                </span>
            ),
        },
        {
            key: 'platformDefault',
            header: t('Platform default'),
            cell: (row) => <FeatureStateBadge enabled={row.enabled} />,
        },
        {
            key: 'locked',
            header: t('Locked'),
            cell: (row) =>
                row.locked ? (
                    <Badge variant="outline">
                        <Lock aria-hidden="true" />
                        {t('Locked')}
                    </Badge>
                ) : (
                    <span className="text-muted-foreground">
                        <span aria-hidden="true">—</span>
                        <span className="sr-only">{t('Not locked')}</span>
                    </span>
                ),
        },
        {
            key: 'actions',
            header: t('Actions'),
            align: 'right',
            className: 'w-px',
            cell: (row) => (
                <Button
                    variant="outline"
                    size="sm"
                    aria-label={t('Edit :feature', { feature: row.label })}
                    data-test="platform-feature-edit"
                    onClick={(event) => onEdit(row, event.currentTarget)}
                >
                    {t('Edit')}
                </Button>
            ),
        },
    ];

    return (
        <DataTable
            caption={t('Features')}
            columns={columns}
            rows={features}
            getRowKey={(row) => row.key}
            emptyTitle={t('No optional features are available yet.')}
        />
    );
}
