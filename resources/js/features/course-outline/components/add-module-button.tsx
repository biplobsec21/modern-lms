import { Plus } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { ModuleDialog } from '@/features/course-outline/components/module-dialog';
import { useTranslation } from '@/hooks/use-translation';

export type AddModuleButtonProps = {
    /** The course's public id. */
    courseId: string;
    /** How many modules the course has now. */
    count: number;
    /** Most modules a course can have. */
    limit: number;
};

/**
 * "Add module" with its dialog. At the limit the button is off and says
 * why; the server refuses a module over the limit as well.
 */
export function AddModuleButton({
    courseId,
    count,
    limit,
}: AddModuleButtonProps) {
    const { t, locale } = useTranslation();
    const [open, setOpen] = useState(false);
    const button = useRef<HTMLButtonElement>(null);
    const full = count >= limit;

    return (
        <>
            {full ? (
                <p
                    id="add-module-limit"
                    className="text-xs text-muted-foreground"
                >
                    {t('A course can have at most :max modules.', {
                        max: new Intl.NumberFormat(locale).format(limit),
                    })}
                </p>
            ) : null}

            <Button
                ref={button}
                type="button"
                disabled={full}
                aria-describedby={full ? 'add-module-limit' : undefined}
                data-test="add-module"
                onClick={() => setOpen(true)}
            >
                <Plus aria-hidden="true" />
                {t('Add module')}
            </Button>

            <ModuleDialog
                courseId={courseId}
                module={null}
                open={open}
                onOpenChange={setOpen}
                returnFocusTo={() => button.current}
            />
        </>
    );
}
