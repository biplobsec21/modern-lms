import { useRef, useState } from 'react';
import { EditPlatformFeatureDialog } from '@/features/feature-flags/components/edit-platform-feature-dialog';
import { PlatformFeaturesTable } from '@/features/feature-flags/components/platform-features-table';
import type {
    FeatureKey,
    PlatformFeatureRow,
} from '@/features/feature-flags/types';

export type PlatformFeaturesSectionProps = {
    features: PlatformFeatureRow[];
};

/** The table of optional modules with its edit dialog. */
export function PlatformFeaturesSection({
    features,
}: PlatformFeaturesSectionProps) {
    const [open, setOpen] = useState(false);
    // The module stays selected after the dialog closes, so its text does
    // not change while the closing animation runs. Only the key is kept:
    // the row itself comes from the page props, so it is never stale.
    const [selectedKey, setSelectedKey] = useState<FeatureKey | null>(null);
    const editButtonRef = useRef<HTMLButtonElement | null>(null);
    const selected =
        features.find((feature) => feature.key === selectedKey) ?? null;

    return (
        <>
            <PlatformFeaturesTable
                features={features}
                onEdit={(feature, button) => {
                    editButtonRef.current = button;
                    setSelectedKey(feature.key);
                    setOpen(true);
                }}
            />

            <EditPlatformFeatureDialog
                feature={selected}
                open={open}
                onOpenChange={setOpen}
                returnFocusRef={editButtonRef}
            />
        </>
    );
}
