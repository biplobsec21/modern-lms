import { Link } from '@inertiajs/react';
import { ChevronDown, Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    RESOURCE_KIND_ORDER,
    RESOURCE_KINDS,
} from '@/features/resources/lib/resource-kinds';
import { useOrganizationSlug } from '@/hooks/use-organization-slug';
import { useTranslation } from '@/hooks/use-translation';
import { create } from '@/routes/organization/resources';

/**
 * "Add resource" (RES-01): a menu of the three kinds, each leading to the
 * form for that kind. Show it only when the server says resources may be
 * added.
 */
export function AddResourceMenu() {
    const { t } = useTranslation();
    const organization = useOrganizationSlug();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button type="button" data-test="add-resource">
                    <Plus aria-hidden="true" />
                    {t('Add resource')}
                    <ChevronDown aria-hidden="true" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {RESOURCE_KIND_ORDER.map((kind) => {
                    const Icon = RESOURCE_KINDS[kind].icon;

                    return (
                        <DropdownMenuItem key={kind} asChild>
                            <Link
                                href={create(organization, { query: { kind } })}
                                data-test={`add-resource-${kind}`}
                                className="flex w-full cursor-pointer items-center gap-2"
                            >
                                <Icon aria-hidden="true" />
                                {t(RESOURCE_KINDS[kind].action)}
                            </Link>
                        </DropdownMenuItem>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
