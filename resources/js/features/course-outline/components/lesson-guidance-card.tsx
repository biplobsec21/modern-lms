import { EyeOff } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useTranslation } from '@/hooks/use-translation';

export type LessonGuidanceCardProps = {
    guidance: string | null;
};

/**
 * The guidance for instructors (CRS-06), set apart from what learners will
 * see: a dashed, tinted card that says in words who it is for.
 */
export function LessonGuidanceCard({ guidance }: LessonGuidanceCardProps) {
    const { t } = useTranslation();

    return (
        <Card
            className="border-dashed border-muted-foreground/50 bg-muted"
            data-test="lesson-guidance"
        >
            <CardHeader>
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <CardTitle>
                        <h2>{t('For instructors')}</h2>
                    </CardTitle>
                    <Badge variant="outline" className="bg-card">
                        <EyeOff aria-hidden="true" />
                        {t('Staff only')}
                    </Badge>
                </div>
                <CardDescription>
                    {t('Only staff see this. Learners never do.')}
                </CardDescription>
            </CardHeader>
            <CardContent>
                {guidance ? (
                    <p className="text-sm break-words whitespace-pre-line">
                        {guidance}
                    </p>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {t('No guidance yet.')}
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
