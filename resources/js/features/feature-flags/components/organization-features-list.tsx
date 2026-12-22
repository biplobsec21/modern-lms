import { router } from '@inertiajs/react';
import { useState } from 'react';
import { OrganizationFeatureItem } from '@/features/feature-flags/components/organization-feature-item';
import type {
    FeatureKey,
    OrganizationFeatureRow,
} from '@/features/feature-flags/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { update } from '@/routes/organization/features';

export type OrganizationFeaturesListProps = {
    /** The modules offered to organizations, in catalogue order. */
    features: OrganizationFeatureRow[];
};

/**
 * The organization's optional modules with their switches (ORG-11). The
 * server answers a switch with a toast: done, or refused because the
 * platform locked the module meanwhile.
 */
export function OrganizationFeaturesList({
    features,
}: OrganizationFeaturesListProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    const [switchingKey, setSwitchingKey] = useState<FeatureKey | null>(null);

    const switchFeature = (feature: OrganizationFeatureRow) => {
        router.visit(update([organization, feature.key]), {
            data: { enabled: !feature.enabled },
            preserveScroll: true,
            onStart: () => setSwitchingKey(feature.key),
            onFinish: () => setSwitchingKey(null),
        });
    };

    if (features.length === 0) {
        return (
            <div className="rounded-lg border border-dashed px-card py-8 text-center">
                <p className="text-sm font-medium">
                    {t('No optional features are available yet.')}
                </p>
            </div>
        );
    }

    return (
        <ul className="divide-y">
            {features.map((feature) => (
                <OrganizationFeatureItem
                    key={feature.key}
                    feature={feature}
                    switching={switchingKey === feature.key}
                    disabled={switchingKey !== null}
                    onSwitch={switchFeature}
                />
            ))}
        </ul>
    );
}
