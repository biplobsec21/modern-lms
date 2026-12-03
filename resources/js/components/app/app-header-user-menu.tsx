import { usePage } from '@inertiajs/react';
import { UserMenuContent } from '@/components/app/user-menu-content';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/hooks/use-translation';

/** Header layout: avatar button opening the user menu. */
export function AppHeaderUserMenu() {
    const { auth } = usePage().props;
    const { t } = useTranslation();
    const getInitials = useInitials();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    className="size-control rounded-full p-0"
                >
                    <span className="sr-only">{t('User menu')}</span>
                    <Avatar className="size-7 overflow-hidden rounded-full">
                        <AvatarImage src={auth.user.avatar} alt="" />
                        <AvatarFallback className="rounded-full bg-muted text-xs font-semibold text-foreground">
                            {getInitials(auth.user.name)}
                        </AvatarFallback>
                    </Avatar>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent className="w-56" align="end">
                <UserMenuContent user={auth.user} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
