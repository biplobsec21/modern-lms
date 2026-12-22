import { Lock } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { FeatureStateBadge } from '@/features/feature-flags/components/feature-state-badge';
import type {
    OrganizationFeatureRow,
    OrganizationFeatureSource,
} from '@/features/feature-flags/types';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';

const sourceLabels: Record<OrganizationFeatureSource, TranslationKey> = {
    'platform-lock': 'Managed by the platform',
    'organization-choice': 'Chosen by your organization',
    'platform-default': 'Platform default',
    'catalogue-default': 'Platform default',
};

export type OrganizationFeatureItemProps = {
    feature: OrganizationFeatureRow;
    /** This module's change is in flight. */
    switching: boolean;
    /** Any change is in flight: no second one starts meanwhile. */
    disabled: boolean;
    onSwitch: (feature: OrganizationFeatureRow) => void;
};

/**
 * One optional module as the organization sees it: whether it is on, where
 * that comes from, and the switch when the platform has not locked it.
 */
export function OrganizationFeatureItem({
    feature,
    switching,
    disabled,
    onSwitch,
}: OrganizationFeatureItemProps) {
    const { t } = useTranslation();

    return (
        <li
            className="flex flex-wrap items-start justify-between gap-x-4 gap-y-2 py-4 first:pt-0 last:pb-0"
            data-test="organization-feature"
        >
            <div className="flex min-w-0 flex-1 flex-col gap-1">
                <div className="flex flex-wrap items-center gap-2">
                    <h3 className="text-sm font-semibold">{feature.label}</h3>
                    <FeatureStateBadge enabled={feature.enabled} />
                </div>
                <p className="text-sm text-muted-foreground">
                    {feature.summary}
                </p>
                <p className="flex items-center gap-1 text-xs text-muted-foreground">
                    {feature.locked ? (
                        <>
                            <Lock aria-hidden="true" className="size-3" />
                            {t('Managed by the platform')}
                        </>
                    ) : (
                        t(sourceLabels[feature.source])
                    )}
                </p>
            </div>

            {feature.locked ? null : (
                <Button
                    variant="outline"
                    size="sm"
                    aria-label={
                        feature.enabled
                            ? t('Switch off :feature', {
                                  feature: feature.label,
                              })
                            : t('Switch on :feature', {
                                  feature: feature.label,
                              })
                    }
                    data-test="organization-feature-switch"
                    disabled={disabled}
                    aria-busy={switching || undefined}
                    onClick={() => onSwitch(feature)}
                >
                    {switching ? <Spinner /> : null}
                    {feature.enabled ? t('Switch off') : t('Switch on')}
                </Button>
            )}
        </li>
    );
}
