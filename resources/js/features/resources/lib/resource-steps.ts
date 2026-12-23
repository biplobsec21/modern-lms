import { Archive, ArchiveRestore, Trash2 } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ResourceAbilities } from '@/features/resources/types';
import type { TranslationKey } from '@/lib/i18n';
import { archive, destroy, restore } from '@/routes/organization/resources';

/** A step on a resource that is confirmed in a dialog first. */
export type ResourceStepName = 'archive' | 'restore' | 'delete';

export type ResourceStep = {
    /** The ability that offers the step. */
    ability: keyof ResourceAbilities;
    /** The button on the page. */
    button: TranslationKey;
    /** The dialog's title and its confirm button. */
    action: TranslationKey;
    /** What the step does; `:title` is the resource's title. */
    description: TranslationKey;
    /** The button that closes the dialog without acting. */
    cancel: TranslationKey;
    icon: LucideIcon;
    destructive: boolean;
    route: typeof archive | typeof restore | typeof destroy;
};

/** The steps in the order their buttons are shown. */
export const RESOURCE_STEP_ORDER: ResourceStepName[] = [
    'archive',
    'restore',
    'delete',
];

/**
 * What differs between the steps: one entry each, one dialog for all (the
 * rule of the course lifecycle).
 */
export const RESOURCE_STEPS: Record<ResourceStepName, ResourceStep> = {
    archive: {
        ability: 'archive',
        button: 'Archive',
        action: 'Archive resource',
        description:
            'Archive :title? It leaves the library list and cannot be changed until it is restored. Its versions and files are kept.',
        cancel: 'Keep it',
        icon: Archive,
        destructive: false,
        route: archive,
    },
    restore: {
        ability: 'restore',
        button: 'Restore',
        action: 'Restore resource',
        description:
            'Restore :title? It comes back to the library list and can be changed again.',
        cancel: 'Keep it archived',
        icon: ArchiveRestore,
        destructive: false,
        route: restore,
    },
    delete: {
        ability: 'delete',
        button: 'Delete',
        action: 'Delete resource',
        description:
            'Delete :title? The resource, its versions and its files are removed. This cannot be undone.',
        cancel: 'Keep resource',
        icon: Trash2,
        destructive: true,
        route: destroy,
    },
};
