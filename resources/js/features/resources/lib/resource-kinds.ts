import { BookMarked, Link2, Upload } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ResourceKind } from '@/features/resources/types';
import type { TranslationKey } from '@/lib/i18n';

/** The three kinds in the order they are offered. */
export const RESOURCE_KIND_ORDER: ResourceKind[] = [
    'file',
    'link',
    'reference',
];

/** How each kind of resource is offered when one is added. */
export const RESOURCE_KINDS: Record<
    ResourceKind,
    {
        /** What the person does: the menu entry and the kind switch. */
        action: TranslationKey;
        /** What the kind is for, under the create page's heading. */
        description: TranslationKey;
        icon: LucideIcon;
    }
> = {
    file: {
        action: 'Upload a file',
        description:
            'A file is kept in the library and checked before anyone can download it.',
        icon: Upload,
    },
    link: {
        action: 'Add a link',
        description: 'A link points to a page on another site.',
        icon: Link2,
    },
    reference: {
        action: 'Add a catalog reference',
        description:
            'A catalog reference names a book or other item by its ISBN or catalog number. Nothing is uploaded.',
        icon: BookMarked,
    },
};
