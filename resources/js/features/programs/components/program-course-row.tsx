import { ArrowDown, ArrowUp, X } from 'lucide-react';
import { IconButton } from '@/components/common/icon-button';
import { Field } from '@/components/form/field';
import { Checkbox } from '@/components/ui/checkbox';
import type { ProgramCourse } from '@/features/programs/types';
import { useTranslation } from '@/hooks/use-translation';

export type ProgramCourseRowControl = 'required' | 'up' | 'down' | 'remove';

export type ProgramCourseRowProps = {
    course: ProgramCourse;
    /** 1-based place in the program. */
    position: number;
    /** Number of courses in the program. */
    total: number;
    /** Id of each control, so the list can move focus to it. */
    controlId: (control: ProgramCourseRowControl) => string;
    onRequiredChange: (required: boolean) => void;
    onMove: (direction: 'up' | 'down') => void;
    onRemove: () => void;
};

/**
 * One course of the program being edited: its place, code and title, a
 * "Required" checkbox (unchecked means elective) and buttons to move it up
 * or down and to remove it. Every control is named after the course code.
 */
export function ProgramCourseRow({
    course,
    position,
    total,
    controlId,
    onRequiredChange,
    onMove,
    onRemove,
}: ProgramCourseRowProps) {
    const { t } = useTranslation();
    const code = course.code;

    return (
        <li
            data-test="program-course-row"
            className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border px-3 py-1.5"
        >
            <span className="flex min-w-0 flex-1 basis-48 items-baseline gap-2 text-sm">
                <span
                    aria-hidden="true"
                    className="tabular text-muted-foreground"
                >
                    {position}.
                </span>
                <span className="min-w-0 break-words">
                    <span className="tabular font-medium">{code}</span>{' '}
                    {course.title}
                </span>
            </span>

            <Field
                id={controlId('required')}
                label={t('Required')}
                className="flex flex-row-reverse items-center gap-2"
            >
                <Checkbox
                    aria-label={t('Required: :code', { code })}
                    checked={course.required}
                    onCheckedChange={(checked) =>
                        onRequiredChange(checked === true)
                    }
                />
            </Field>

            <span className="flex items-center gap-0.5">
                <IconButton
                    type="button"
                    id={controlId('up')}
                    icon={ArrowUp}
                    label={t('Move :code up', { code })}
                    disabled={position === 1}
                    onClick={() => onMove('up')}
                />
                <IconButton
                    type="button"
                    id={controlId('down')}
                    icon={ArrowDown}
                    label={t('Move :code down', { code })}
                    disabled={position === total}
                    onClick={() => onMove('down')}
                />
                <IconButton
                    type="button"
                    id={controlId('remove')}
                    icon={X}
                    label={t('Remove :code from the program', { code })}
                    onClick={onRemove}
                />
            </span>
        </li>
    );
}
