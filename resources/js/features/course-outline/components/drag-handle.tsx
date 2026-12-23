import { GripVertical } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';

export type DragHandleProps = {
    /** `data-control` value: the builder puts focus back on the grip after a drop. */
    control: string;
    /** Accessible name, with the item's title. Pass it through `t()`. */
    label: string;
    /** The `handleRef` of the row's `useSortable`. */
    ref: (element: Element | null) => void;
};

/**
 * The grip a module or lesson is dragged by. A real button, so it can be
 * reached and used from the keyboard (Space or Enter picks the item up,
 * the arrow keys move it); dnd-kit adds the instructions for that. Touch
 * scrolling is off on the grip itself so a finger can drag it.
 */
export function DragHandle({ control, label, ref }: DragHandleProps) {
    const { t } = useTranslation();

    return (
        <Button
            ref={ref}
            data-control={control}
            type="button"
            variant="ghost"
            size="icon-sm"
            aria-roledescription={t('draggable item')}
            data-test="outline-drag-handle"
            className="shrink-0 cursor-grab touch-none text-muted-foreground active:cursor-grabbing"
        >
            <GripVertical aria-hidden="true" />
            <span className="sr-only">{label}</span>
        </Button>
    );
}
