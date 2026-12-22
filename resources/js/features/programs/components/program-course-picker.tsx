import { Plus } from 'lucide-react';
import { NativeSelect } from '@/components/form/native-select';
import { Button } from '@/components/ui/button';
import type { CourseRef } from '@/features/programs/types';
import { useTranslation } from '@/hooks/use-translation';

export type ProgramCoursePickerProps = {
    /** Set by `<Field>`; goes on the select so the label points at it. */
    id?: string;
    /** Set by `<Field>`; goes on the select. */
    name?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    /** The courses that can still be added. */
    courses: CourseRef[];
    /** Id of the chosen course, or '' when none is chosen. */
    value: string;
    onChange: (courseId: string) => void;
    onAdd: () => void;
};

/**
 * Chooses a course and adds it to the program: a select of the courses not
 * yet in the program with an "Add course" button. Use it inside `<Field>`.
 */
export function ProgramCoursePicker({
    id,
    name,
    'aria-invalid': ariaInvalid,
    'aria-describedby': ariaDescribedBy,
    courses,
    value,
    onChange,
    onAdd,
}: ProgramCoursePickerProps) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-wrap items-center gap-2">
            <NativeSelect
                id={id}
                name={name}
                aria-invalid={ariaInvalid}
                aria-describedby={ariaDescribedBy}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                disabled={courses.length === 0}
                data-test="program-course-picker"
                className="w-auto flex-1 basis-56"
            >
                <option value="">{t('Choose a course')}</option>
                {courses.map((course) => (
                    <option key={course.id} value={course.id}>
                        {course.code} {course.title}
                    </option>
                ))}
            </NativeSelect>
            <Button
                type="button"
                variant="outline"
                disabled={value === ''}
                data-test="program-course-add"
                onClick={onAdd}
            >
                <Plus aria-hidden="true" />
                {t('Add course')}
            </Button>
        </div>
    );
}
