import { Accessibility } from '@dnd-kit/dom';
import type { DragDropManagerInput } from '@dnd-kit/dom';
import { isSortable } from '@dnd-kit/react/sortable';
import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import { translate } from '@/lib/i18n';

type DragPlugins = NonNullable<DragDropManagerInput['plugins']>;

/** The plugin's options, which the package does not export by name. */
type AccessibilityOptions = NonNullable<
    ConstructorParameters<typeof Accessibility>[1]
>;

/**
 * The title a module or lesson was registered with (the `data` of its
 * `useSortable`), for an announcement.
 */
function titleOf(entity: { id: unknown; data?: { title?: string } }): string {
    return entity.data?.title ?? String(entity.id);
}

/**
 * dnd-kit's own screen reader texts in the active language (A11Y-05): the
 * instructions read on a drag handle and what is announced while an item is
 * picked up, moved over another and dropped. Pass the result to
 * `<DragDropProvider plugins>`.
 *
 * A drop that moved the item is not announced here: the builder announces
 * the new position itself, the same way as for the move buttons.
 *
 * The result only changes with the translations, so the provider does not
 * set its plugins up again on every render.
 */
export function useDragAccessibility(): DragPlugins {
    const { translations } = usePage().props;

    return useMemo(() => {
        const options: AccessibilityOptions = {
            screenReaderInstructions: {
                draggable: translate(
                    translations,
                    'To pick up this item, press Space or Enter. While dragging, use the arrow keys to move it. Press Space or Enter again to drop it, or press Escape to cancel.',
                ),
            },
            announcements: {
                dragstart({ operation: { source } }) {
                    return source
                        ? translate(translations, 'Picked up :title.', {
                              title: titleOf(source),
                          })
                        : undefined;
                },
                dragover({ operation: { source, target } }) {
                    if (!source || !target || source.id === target.id) {
                        return undefined;
                    }

                    return translate(translations, ':title is over :target.', {
                        title: titleOf(source),
                        target: titleOf(target),
                    });
                },
                dragend({ operation: { source }, canceled }) {
                    if (!source) {
                        return undefined;
                    }

                    if (canceled) {
                        return translate(
                            translations,
                            'Moving :title was cancelled.',
                            { title: titleOf(source) },
                        );
                    }

                    const moved =
                        isSortable(source) &&
                        (source.index !== source.initialIndex ||
                            source.group !== source.initialGroup);

                    return moved
                        ? undefined
                        : translate(
                              translations,
                              ':title was dropped where it started.',
                              { title: titleOf(source) },
                          );
                },
            },
        };
        const accessibility = Accessibility.configure(options);

        return (defaults) => [...defaults, accessibility];
    }, [translations]);
}
