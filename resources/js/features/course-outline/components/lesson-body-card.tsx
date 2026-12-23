import { SectionCard } from '@/components/data/section-card';
import { RichTextView } from '@/components/rich-text/rich-text-view';
import type {
    RichTextDocument,
    RichTextImages,
} from '@/components/rich-text/types';
import { useTranslation } from '@/hooks/use-translation';

export type LessonBodyCardProps = {
    body: RichTextDocument | null;
    /** The body's images by file id. */
    images: RichTextImages;
};

/** A lesson's body, shown as the rich-text document it is (CRS-06, CRS-21). */
export function LessonBodyCard({ body, images }: LessonBodyCardProps) {
    const { t } = useTranslation();

    return (
        <SectionCard title={t('Content')}>
            {body ? (
                <div data-test="lesson-body">
                    <RichTextView document={body} images={images} />
                </div>
            ) : (
                <p className="text-sm text-muted-foreground">
                    {t('No content yet.')}
                </p>
            )}
        </SectionCard>
    );
}
