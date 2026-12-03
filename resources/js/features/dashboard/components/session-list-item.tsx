import { Clock, MapPin, Video } from 'lucide-react';
import type { UpcomingSession } from '@/features/dashboard/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type SessionListItemProps = {
    session: UpcomingSession;
};

/** One upcoming session: title, batch, start time, mode and place. */
export function SessionListItem({ session }: SessionListItemProps) {
    const { t } = useTranslation();
    const { dateTime } = useDateFormat();
    const ModeIcon = session.mode === 'online' ? Video : MapPin;

    return (
        <li className="flex flex-col gap-1 py-2.5 first:pt-0 last:pb-0">
            <div className="flex items-start justify-between gap-2">
                <span className="font-medium">{session.title}</span>
                <span className="shrink-0 text-xs text-muted-foreground">
                    {session.batch}
                </span>
            </div>
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                <span className="inline-flex items-center gap-1">
                    <Clock aria-hidden="true" className="size-3.5" />
                    <time dateTime={session.startsAt}>
                        {dateTime(session.startsAt)}
                    </time>
                </span>
                <span className="inline-flex items-center gap-1">
                    <ModeIcon aria-hidden="true" className="size-3.5" />
                    {session.mode === 'online' ? t('Online') : t('In person')}
                    {' · '}
                    {session.place}
                </span>
            </div>
        </li>
    );
}
