import { Link, router } from '@inertiajs/react';
import { Pencil, Replace } from 'lucide-react';
import { useRef, useState } from 'react';
import { ConfirmDialog } from '@/components/common/confirm-dialog';
import { Button } from '@/components/ui/button';
import {
    RESOURCE_STEP_ORDER,
    RESOURCE_STEPS,
} from '@/features/resources/lib/resource-steps';
import type { ResourceStepName } from '@/features/resources/lib/resource-steps';
import type {
    ResourceAbilities,
    ResourceDetails,
} from '@/features/resources/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { edit } from '@/routes/organization/resources';
import { create as supersede } from '@/routes/organization/resources/versions';

export type ResourceActionsProps = {
    resource: Pick<ResourceDetails, 'id' | 'title'>;
    /** What the server allows this viewer on this resource now. */
    can: ResourceAbilities;
};

/**
 * What the viewer may do with a resource (RES-05, RES-06): edit it,
 * supersede it, and archive, restore or delete it after a confirmation.
 * Each control is shown only when the server offers it, and the server
 * checks again. One dialog serves the three confirmed steps; when it
 * closes, focus goes back to the button that opened it, or to the group
 * when that button is no longer offered (after archiving, "Archive" is
 * gone).
 */
export function ResourceActions({ resource, can }: ResourceActionsProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();
    // The step stays chosen after its dialog closes, so the text does not
    // change while the closing animation runs.
    const [step, setStep] = useState<ResourceStepName | null>(null);
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);
    const group = useRef<HTMLDivElement>(null);
    const buttons = useRef<
        Partial<Record<ResourceStepName, HTMLButtonElement | null>>
    >({});
    const steps = RESOURCE_STEP_ORDER.filter(
        (name) => can[RESOURCE_STEPS[name].ability],
    );

    if (!can.update && !can.supersede && steps.length === 0) {
        return null;
    }

    const confirm = (name: ResourceStepName) => {
        router.visit(RESOURCE_STEPS[name].route([organization, resource.id]), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setOpen(false);
            },
        });
    };

    return (
        <div
            ref={group}
            role="group"
            aria-label={t('Resource actions')}
            tabIndex={-1}
            className="flex flex-wrap items-center gap-2"
        >
            {can.update ? (
                <Button asChild>
                    <Link
                        href={edit([organization, resource.id])}
                        data-test="edit-resource"
                    >
                        <Pencil aria-hidden="true" />
                        {t('Edit')}
                    </Link>
                </Button>
            ) : null}
            {can.supersede ? (
                <Button variant="outline" asChild>
                    <Link
                        href={supersede([organization, resource.id])}
                        data-test="supersede-resource"
                    >
                        <Replace aria-hidden="true" />
                        {t('Supersede')}
                    </Link>
                </Button>
            ) : null}
            {steps.map((name) => {
                const Icon = RESOURCE_STEPS[name].icon;

                return (
                    <Button
                        key={name}
                        ref={(node) => {
                            buttons.current[name] = node;
                        }}
                        type="button"
                        variant="outline"
                        data-test={`${name}-resource`}
                        onClick={() => {
                            setStep(name);
                            setOpen(true);
                        }}
                    >
                        <Icon aria-hidden="true" />
                        {t(RESOURCE_STEPS[name].button)}
                    </Button>
                );
            })}

            {step !== null ? (
                <ConfirmDialog
                    open={open}
                    onOpenChange={setOpen}
                    title={t(RESOURCE_STEPS[step].action)}
                    description={t(RESOURCE_STEPS[step].description, {
                        title: resource.title,
                    })}
                    cancelLabel={t(RESOURCE_STEPS[step].cancel)}
                    confirmLabel={t(RESOURCE_STEPS[step].action)}
                    confirmVariant={
                        RESOURCE_STEPS[step].destructive
                            ? 'destructive'
                            : 'default'
                    }
                    confirmTestId={`${step}-resource-confirm`}
                    processing={processing}
                    onConfirm={() => confirm(step)}
                    returnFocusTo={() => buttons.current[step] ?? group.current}
                />
            ) : null}
        </div>
    );
}
