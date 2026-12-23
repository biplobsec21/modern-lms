import { Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    RESOURCE_KIND_ORDER,
    RESOURCE_KINDS,
} from '@/features/resources/lib/resource-kinds';
import type { ResourceKind } from '@/features/resources/types';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { create } from '@/routes/organization/resources';

export type ResourceKindSwitchProps = {
    /** The kind the form is for now. */
    kind: ResourceKind;
};

/**
 * The three kinds of resource as links on the create page (RES-01): the
 * one being added is marked, the others open the form for that kind. A
 * kind is chosen before the form is filled in: switching starts it afresh.
 */
export function ResourceKindSwitch({ kind }: ResourceKindSwitchProps) {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <nav aria-label={t('Kind of resource')}>
            <ul className="flex flex-wrap gap-2">
                {RESOURCE_KIND_ORDER.map((option) => {
                    const Icon = RESOURCE_KINDS[option].icon;
                    const current = option === kind;

                    return (
                        <li key={option}>
                            <Button
                                variant={current ? 'secondary' : 'outline'}
                                asChild
                            >
                                <Link
                                    href={create(organization, {
                                        query: { kind: option },
                                    })}
                                    aria-current={current ? 'page' : undefined}
                                    data-test={`resource-kind-${option}`}
                                >
                                    {current ? (
                                        <Check aria-hidden="true" />
                                    ) : (
                                        <Icon aria-hidden="true" />
                                    )}
                                    {t(RESOURCE_KINDS[option].action)}
                                </Link>
                            </Button>
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}
