import { Info } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';

export type LessonNoticeProps = {
    /** The notice, already translated by the server. */
    children: string;
};

/**
 * What an activity lesson says until its activity exists ("The quiz is not
 * set up yet."). It is part of the page, not an alert, so it is a note.
 */
export function LessonNotice({ children }: LessonNoticeProps) {
    return (
        <Alert
            role="note"
            className="border-info/40 bg-info-soft text-info"
            data-test="lesson-notice"
        >
            <Info aria-hidden="true" />
            <AlertDescription className="text-info">
                {children}
            </AlertDescription>
        </Alert>
    );
}
