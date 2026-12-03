import { Link, usePage } from '@inertiajs/react';
import { Building2, Check, ChevronsUpDown } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useIsMobile } from '@/hooks/use-mobile';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import type { OrganizationMarkComponent } from '@/types';

type OrganizationSwitcherProps = {
    inHeader?: boolean;
    /** Renders an organization's logo or initials. */
    organizationMark: OrganizationMarkComponent;
};

const styles = {
    sidebar: {
        trigger:
            'h-control w-full justify-start gap-2 border border-sidebar-border px-2.5 font-medium text-sidebar-foreground group-data-[collapsible=icon]:size-control group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-0 has-[>svg]:px-2.5 group-data-[collapsible=icon]:has-[>svg]:px-0 data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground',
        icon: 'hidden size-4 shrink-0 group-data-[collapsible=icon]:block',
        text: 'grid min-w-0 flex-1 text-start text-sm leading-tight group-data-[collapsible=icon]:sr-only',
        name: 'truncate font-medium',
        chevron:
            'ms-auto text-muted-foreground group-data-[collapsible=icon]:hidden',
        content: 'w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg',
    },
    header: {
        trigger: 'h-control gap-1 px-2',
        icon: 'hidden',
        text: 'grid min-w-0 flex-1 text-start text-sm leading-tight',
        name: 'max-w-[120px] truncate font-medium',
        chevron: 'size-4 text-muted-foreground',
        content: 'w-56',
    },
} as const;

/**
 * Shows the current organization and links to the dashboard of each other
 * organization the user is an active member of. Opening an organization's
 * address selects it, so switching needs no request of its own. Hidden when
 * there is nothing to switch to.
 */
export function OrganizationSwitcher({
    inHeader = false,
    organizationMark: OrganizationMark,
}: OrganizationSwitcherProps) {
    const { currentOrganization, organizations } = usePage().props;
    const isMobile = useIsMobile();
    const { t } = useTranslation();
    const style = inHeader ? styles.header : styles.sidebar;

    if (organizations.length <= 1) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    data-test="organization-switcher-trigger"
                    className={style.trigger}
                >
                    {currentOrganization ? (
                        <OrganizationMark
                            organization={currentOrganization}
                            className={cn(style.icon, 'rounded-sm')}
                            fallback={
                                <Building2
                                    aria-hidden="true"
                                    className={style.icon}
                                />
                            }
                        />
                    ) : (
                        <Building2 aria-hidden="true" className={style.icon} />
                    )}
                    <div className={style.text}>
                        <span className={style.name}>
                            {currentOrganization?.name ??
                                t('Select organization')}
                        </span>
                    </div>
                    <ChevronsUpDown
                        aria-hidden="true"
                        className={style.chevron}
                    />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                className={style.content}
                side={inHeader ? undefined : isMobile ? 'bottom' : 'right'}
                align={inHeader ? 'end' : 'start'}
                sideOffset={inHeader ? undefined : 4}
            >
                <DropdownMenuLabel className="text-xs text-muted-foreground">
                    {t('Organizations')}
                </DropdownMenuLabel>
                {organizations.map((organization) => {
                    const isCurrent =
                        currentOrganization?.publicId === organization.publicId;

                    return (
                        <DropdownMenuItem
                            key={organization.publicId}
                            asChild
                            className="cursor-pointer gap-2"
                        >
                            <Link
                                href={dashboard(organization.slug)}
                                data-test="organization-switcher-item"
                                aria-current={isCurrent ? 'true' : undefined}
                            >
                                <OrganizationMark
                                    organization={organization}
                                    className="size-5 rounded-md text-[0.625rem]"
                                />
                                <span className="truncate">
                                    {organization.name}
                                </span>
                                {isCurrent ? (
                                    <Check
                                        aria-hidden="true"
                                        className="ms-auto size-4"
                                    />
                                ) : null}
                            </Link>
                        </DropdownMenuItem>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
