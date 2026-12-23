import { OutcomeListEditor } from '@/components/form/outcome-list-editor';
import { useTranslation } from '@/hooks/use-translation';

export type LessonObjectivesEditorProps = {
    /** The objectives, in the order that is saved. */
    value: string[];
    onChange: (objectives: string[]) => void;
    /** The form's validation errors; rows read `objectives.N`. */
    errors?: Partial<Record<string, string>>;
    /** Most objectives a lesson may have. */
    max: number;
};

/**
 * A lesson's learning objectives (CRS-06): the shared ordered list editor,
 * worded for objectives. The objectives are plain strings, so the inputs
 * are named `objectives.N`, which is also the server's error key.
 */
export function LessonObjectivesEditor({
    value,
    onChange,
    errors,
    max,
}: LessonObjectivesEditorProps) {
    const { t } = useTranslation();

    return (
        <OutcomeListEditor
            name="objectives"
            fieldSuffix=""
            value={value.map((statement) => ({ id: null, statement }))}
            onChange={(items) => onChange(items.map((item) => item.statement))}
            errors={errors}
            max={max}
            labels={{
                item: (number) => t('Objective :number', { number }),
                add: t('Add objective'),
                empty: t('No objectives yet.'),
                limit: (limit) =>
                    t('You have reached the limit of :max objectives.', {
                        max: limit,
                    }),
                moveUp: (number) => t('Move objective :number up', { number }),
                moveDown: (number) =>
                    t('Move objective :number down', { number }),
                remove: (number) => t('Remove objective :number', { number }),
                moved: (position, total) =>
                    t('Objective moved to position :position of :total.', {
                        position,
                        total,
                    }),
                removed: (number) =>
                    t('Objective :number removed.', { number }),
            }}
        />
    );
}
