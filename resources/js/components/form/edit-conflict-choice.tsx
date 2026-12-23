import { Slot } from '@radix-ui/react-slot';
import { useId } from 'react';
import type { ReactElement, ReactNode } from 'react';

export type EditConflictChoiceProps = {
    /** What choosing it does, read out with the control. */
    description: ReactNode;
    /** Exactly one control: a button or a link styled as one. */
    children: ReactElement;
};

/**
 * One thing a person can do about an edit conflict: the control and, under
 * it, what it does. The control is described by that text.
 */
export function EditConflictChoice({
    description,
    children,
}: EditConflictChoiceProps) {
    const descriptionId = useId();

    return (
        <li className="grid content-start justify-items-start gap-1">
            <Slot aria-describedby={descriptionId}>{children}</Slot>
            <p id={descriptionId} className="text-xs leading-snug">
                {description}
            </p>
        </li>
    );
}
