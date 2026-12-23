import { DetailItem } from '@/components/data/detail-item';
import { SectionCard } from '@/components/data/section-card';
import { Badge } from '@/components/ui/badge';
import type { ResourceDetails } from '@/features/resources/types';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';

export type ResourceDetailsCardProps = {
    resource: ResourceDetails;
};

/**
 * A resource's facts (RES-02): author or source, language, who it is for,
 * tags, description, and who added it and when. A fact nobody gave is left
 * out. Everything but the labels is organization content, shown as entered.
 */
export function ResourceDetailsCard({ resource }: ResourceDetailsCardProps) {
    const { t } = useTranslation();
    const { dateTime } = useDateFormat();

    const added =
        resource.addedAt !== null && resource.addedBy !== null
            ? t(':date by :name', {
                  date: dateTime(resource.addedAt),
                  name: resource.addedBy,
              })
            : resource.addedAt !== null
              ? dateTime(resource.addedAt)
              : resource.addedBy;

    return (
        <SectionCard title={t('Details')}>
            <dl
                className="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3"
                data-test="resource-details"
            >
                {resource.author ? (
                    <DetailItem label={t('Author or source')}>
                        {resource.author}
                    </DetailItem>
                ) : null}
                {resource.language ? (
                    <DetailItem label={t('Language')}>
                        <span lang={resource.language.code}>
                            {resource.language.label}
                        </span>
                    </DetailItem>
                ) : null}
                {resource.audience ? (
                    <DetailItem label={t('Who it is for')}>
                        {resource.audience}
                    </DetailItem>
                ) : null}
                {resource.tags.length > 0 ? (
                    <DetailItem label={t('Tags')}>
                        <span className="inline-flex flex-wrap gap-1">
                            {resource.tags.map((tag) => (
                                <Badge
                                    key={tag}
                                    variant="secondary"
                                    className="max-w-full whitespace-normal"
                                >
                                    {tag}
                                </Badge>
                            ))}
                        </span>
                    </DetailItem>
                ) : null}
                {added ? (
                    <DetailItem label={t('Added')}>{added}</DetailItem>
                ) : null}
                {resource.description ? (
                    <div className="sm:col-span-2 lg:col-span-3">
                        <DetailItem label={t('Description')}>
                            <span className="whitespace-pre-line">
                                {resource.description}
                            </span>
                        </DetailItem>
                    </div>
                ) : null}
            </dl>
        </SectionCard>
    );
}
