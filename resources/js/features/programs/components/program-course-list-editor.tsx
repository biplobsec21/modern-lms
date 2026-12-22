import { useEffect, useId, useRef, useState } from 'react';
import { Field } from '@/components/form/field';
import { ProgramCoursePicker } from '@/features/programs/components/program-course-picker';
import { ProgramCourseRow } from '@/features/programs/components/program-course-row';
import type { ProgramCourseRowControl } from '@/features/programs/components/program-course-row';
import type { CourseRef, ProgramCourse } from '@/features/programs/types';
import { useTranslation } from '@/hooks/use-translation';

export type ProgramCourseListEditorProps = {
    /** Every course of the organization (`options.courses`). */
    available: CourseRef[];
    /** The program's courses, in program order. */
    value: ProgramCourse[];
    onChange: (courses: ProgramCourse[]) => void;
    /** Validation message for the list, shown under it. */
    error?: string;
    /** Name of the picker, so a failed submit can focus it. */
    name?: string;
};

/**
 * The courses of a program (CRS-03): an ordered list where each course can
 * be marked required or elective, moved up or down and removed, and under
 * it a picker that adds one of the courses not yet in the program. The
 * order of `value` is the order that is saved; the form submits `value`
 * itself. After a change focus follows the row, so the keyboard alone can
 * build and reorder the list.
 */
export function ProgramCourseListEditor({
    available,
    value,
    onChange,
    error,
    name = 'courses',
}: ProgramCourseListEditorProps) {
    const { t } = useTranslation();
    const baseId = useId();
    const [picked, setPicked] = useState('');
    const [announcement, setAnnouncement] = useState('');
    const focusAfterRender = useRef<string | null>(null);

    const pickerId = `${baseId}-picker`;
    const controlId = (index: number, control: ProgramCourseRowControl) =>
        `${baseId}-${index}-${control}`;

    const inProgram = new Set(value.map((course) => course.id));
    const remaining = available.filter((course) => !inProgram.has(course.id));

    // The control to focus is looked up by its new position once React has
    // rendered the changed list.
    useEffect(() => {
        if (focusAfterRender.current === null) {
            return;
        }

        document.getElementById(focusAfterRender.current)?.focus();
        focusAfterRender.current = null;
    });

    const add = () => {
        const course = remaining.find((item) => item.id === picked);

        if (!course) {
            return;
        }

        // Back to the picker for the next course; when none is left the
        // picker is disabled, so the new row takes focus.
        focusAfterRender.current =
            remaining.length > 1 ? pickerId : controlId(value.length, 'remove');
        setPicked('');
        setAnnouncement(
            t(':code added to the program.', { code: course.code }),
        );
        onChange([...value, { ...course, required: true }]);
    };

    const setRequired = (index: number, required: boolean) => {
        onChange(
            value.map((course, position) =>
                position === index ? { ...course, required } : course,
            ),
        );
    };

    const move = (index: number, direction: 'up' | 'down') => {
        const target = direction === 'up' ? index - 1 : index + 1;

        if (target < 0 || target >= value.length) {
            return;
        }

        const courses = [...value];
        [courses[index], courses[target]] = [courses[target], courses[index]];

        // The same button on the moved row, unless the row reached an end
        // and that button is now disabled: then the opposite one.
        const atEnd = target === 0 || target === courses.length - 1;
        const opposite = direction === 'up' ? 'down' : 'up';
        focusAfterRender.current = controlId(
            target,
            atEnd ? opposite : direction,
        );
        setAnnouncement(
            t(':code moved to position :position of :total.', {
                code: value[index].code,
                position: target + 1,
                total: courses.length,
            }),
        );
        onChange(courses);
    };

    const remove = (index: number) => {
        const courses = value.filter((_, position) => position !== index);

        focusAfterRender.current =
            courses.length === 0
                ? pickerId
                : controlId(Math.min(index, courses.length - 1), 'remove');
        setAnnouncement(
            t(':code removed from the program.', { code: value[index].code }),
        );
        onChange(courses);
    };

    const pickerHint =
        available.length === 0
            ? t('There are no courses yet. Create a course first.')
            : remaining.length === 0
              ? t('Every course is already in this program.')
              : undefined;

    return (
        <div data-slot="program-course-list-editor" className="grid gap-3">
            {value.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    {t('No courses added yet.')}
                </p>
            ) : (
                <ol className="grid gap-2">
                    {value.map((course, index) => (
                        <ProgramCourseRow
                            key={course.id}
                            course={course}
                            position={index + 1}
                            total={value.length}
                            controlId={(control) => controlId(index, control)}
                            onRequiredChange={(required) =>
                                setRequired(index, required)
                            }
                            onMove={(direction) => move(index, direction)}
                            onRemove={() => remove(index)}
                        />
                    ))}
                </ol>
            )}

            <Field
                id={pickerId}
                name={name}
                label={t('Course to add')}
                hint={pickerHint}
                error={error}
            >
                <ProgramCoursePicker
                    courses={remaining}
                    value={picked}
                    onChange={setPicked}
                    onAdd={add}
                />
            </Field>

            <p role="status" className="sr-only">
                {announcement}
            </p>
        </div>
    );
}
