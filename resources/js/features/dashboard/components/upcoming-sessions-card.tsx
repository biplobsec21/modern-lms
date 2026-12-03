import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { SessionListItem } from '@/features/dashboard/components/session-list-item';
import type { UpcomingSession } from '@/features/dashboard/types';
import { useTranslation } from '@/hooks/use-translation';

export type UpcomingSessionsCardProps = {
    sessions: UpcomingSession[];
};

/** The next sessions on the calendar. */
export function UpcomingSessionsCard({ sessions }: UpcomingSessionsCardProps) {
    const { t, locale } = useTranslation();
    const dateTimeFormat = new Intl.DateTimeFormat(locale, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        hour: 'numeric',
        minute: '2-digit',
    });

    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    <h2>{t('Upcoming sessions')}</h2>
                </CardTitle>
                <CardDescription>
                    {t('The next sessions on the calendar.')}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <ul className="flex flex-col divide-y divide-border">
                    {sessions.map((session) => (
                        <SessionListItem
                            key={session.id}
                            session={session}
                            dateTimeFormat={dateTimeFormat}
                        />
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}
