import { usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown, Plus, Users } from 'lucide-react';
import type { ComponentType, PropsWithChildren } from 'react';
import { useSwitchTeam } from '@/components/app/use-switch-team';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useIsMobile } from '@/hooks/use-mobile';
import { useTranslation } from '@/hooks/use-translation';

/**
 * A dialog that wraps its child as the trigger, e.g. the teams feature's
 * `CreateTeamModal`. Passed in by the layout so the shell does not import
 * from a feature.
 */
export type CreateTeamDialog = ComponentType<PropsWithChildren>;

type TeamSwitcherProps = {
    inHeader?: boolean;
    /** Adds a "New team" entry that opens this dialog. */
    createTeamDialog?: CreateTeamDialog;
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

/** Shows the current team and switches to another of the user's teams. */
export function TeamSwitcher({
    inHeader = false,
    createTeamDialog: CreateTeamDialog,
}: TeamSwitcherProps) {
    const { currentTeam, teams } = usePage().props;
    const isMobile = useIsMobile();
    const { t } = useTranslation();
    const switchTeam = useSwitchTeam();
    const style = inHeader ? styles.header : styles.sidebar;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    data-test="team-switcher-trigger"
                    className={style.trigger}
                >
                    <Users aria-hidden="true" className={style.icon} />
                    <div className={style.text}>
                        <span className={style.name}>
                            {currentTeam?.name ?? t('Select team')}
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
                    {t('Teams')}
                </DropdownMenuLabel>
                {teams.map((team) => (
                    <DropdownMenuItem
                        key={team.id}
                        data-test="team-switcher-item"
                        className="cursor-pointer gap-2"
                        aria-current={
                            currentTeam?.id === team.id ? 'true' : undefined
                        }
                        onSelect={() => switchTeam(team)}
                    >
                        {team.name}
                        {currentTeam?.id === team.id && (
                            <Check
                                aria-hidden="true"
                                className="ms-auto size-4"
                            />
                        )}
                    </DropdownMenuItem>
                ))}
                {CreateTeamDialog ? (
                    <>
                        <DropdownMenuSeparator />
                        <CreateTeamDialog>
                            <DropdownMenuItem
                                data-test="team-switcher-new-team"
                                className="cursor-pointer gap-2"
                                onSelect={(event) => event.preventDefault()}
                            >
                                <Plus aria-hidden="true" className="size-4" />
                                <span className="text-muted-foreground">
                                    {t('New team')}
                                </span>
                            </DropdownMenuItem>
                        </CreateTeamDialog>
                    </>
                ) : null}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
