import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import type { User, UserOrganization } from '@/types';

export function UserInfo({
    user,
    showContact = false,
    organization = null,
}: {
    user: User;
    /** Show the mobile number, and the email address when there is one. */
    showContact?: boolean;
    organization?: UserOrganization | null;
}) {
    const getInitials = useInitials();
    const showAvatar = Boolean(user.avatar && user.avatar !== '');

    return (
        <>
            <Avatar className="size-8 overflow-hidden rounded-full">
                {showAvatar ? (
                    <AvatarImage src={user.avatar} alt={user.name} />
                ) : null}
                <AvatarFallback className="rounded-full bg-muted text-xs font-semibold text-foreground">
                    {getInitials(user.name)}
                </AvatarFallback>
            </Avatar>
            <div className="grid min-w-0 flex-1 text-start text-sm leading-tight">
                <span className="truncate font-semibold">{user.name}</span>
                {organization ? (
                    <span className="truncate text-xs text-muted-foreground">
                        {organization.name}
                    </span>
                ) : null}
                {!organization && showContact ? (
                    <>
                        <span
                            dir="ltr"
                            className="truncate text-start text-xs text-muted-foreground"
                        >
                            {user.mobile}
                        </span>
                        {user.email ? (
                            <span className="truncate text-xs text-muted-foreground">
                                {user.email}
                            </span>
                        ) : null}
                    </>
                ) : null}
            </div>
        </>
    );
}
