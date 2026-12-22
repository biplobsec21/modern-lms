import { usePage } from '@inertiajs/react';
import { DetailItem } from '@/components/data/detail-item';
import { Field } from '@/components/form/field';
import { NativeSelect } from '@/components/form/native-select';
import { includeCurrent } from '@/features/courses/lib/include-current';
import type { Person } from '@/features/courses/types';
import { useTranslation } from '@/hooks/use-translation';

export type CourseOwnerFieldProps = {
    /** Members who may own a course. */
    owners: Person[];
    /** The course's owner when editing; undefined for a new course. */
    current?: Person | null;
    /** Whether the signed-in user may name the owner. */
    canAssign: boolean;
    error?: string;
};

/**
 * Who owns the course. With the right to assign it, a select named `owner`;
 * an empty value keeps things as they are (the creator owns a new course,
 * a course keeps the owner it has). Without that right the owner is only
 * shown, and the form sends the current one itself.
 */
export function CourseOwnerField({
    owners,
    current,
    canAssign,
    error,
}: CourseOwnerFieldProps) {
    const { t } = useTranslation();
    const self = usePage().props.auth.user.publicId;
    const creating = current === undefined;

    if (!canAssign) {
        return creating ? (
            <p className="text-sm text-muted-foreground">
                {t('You will own this course.')}
            </p>
        ) : (
            <dl>
                <DetailItem label={t('Owner')}>
                    {current?.name ?? (
                        <span className="text-muted-foreground">
                            {t('No current owner')}
                        </span>
                    )}
                </DetailItem>
            </dl>
        );
    }

    // A new course lists the creator once, as "Me".
    const choices = creating
        ? owners.filter((owner) => owner.id !== self)
        : includeCurrent(owners, current ? [current] : []);

    return (
        <Field
            name="owner"
            label={t('Owner')}
            error={error}
            hint={
                !creating && current === null
                    ? t('This course has no current owner. Choose who owns it.')
                    : undefined
            }
            className="sm:max-w-xs"
        >
            <NativeSelect
                defaultValue={current?.id ?? ''}
                data-test="course-owner"
            >
                {creating ? <option value="">{t('Me')}</option> : null}
                {!creating && current === null ? (
                    <option value="">{t('No current owner')}</option>
                ) : null}
                {choices.map((owner) => (
                    <option key={owner.id} value={owner.id}>
                        {owner.name}
                    </option>
                ))}
            </NativeSelect>
        </Field>
    );
}
