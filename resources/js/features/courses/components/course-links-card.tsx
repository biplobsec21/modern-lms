import type { InertiaLinkProps } from '@inertiajs/react';
import { SectionCard } from '@/components/data/section-card';
import { TextLink } from '@/components/common/text-link';
import type { CourseRef } from '@/features/courses/types';

export type CourseLinksCardProps = {
    title: string;
    description?: string;
    /** Courses or programs, each shown as its code and title. */
    items: CourseRef[];
    hrefFor: (item: CourseRef) => NonNullable<InertiaLinkProps['href']>;
    /** Shown when `items` is empty (translated). */
    emptyText: string;
    /** `data-test` hook on each list item. */
    itemTestId?: string;
};

/**
 * A section listing related courses or programs as links: prerequisites,
 * the courses that require this one, the programs it is part of.
 */
export function CourseLinksCard({
    title,
    description,
    items,
    hrefFor,
    emptyText,
    itemTestId,
}: CourseLinksCardProps) {
    return (
        <SectionCard title={title} description={description}>
            {items.length === 0 ? (
                <p className="text-sm text-muted-foreground">{emptyText}</p>
            ) : (
                <ul className="grid gap-1.5 text-sm">
                    {items.map((item) => (
                        <li
                            key={item.id}
                            data-test={itemTestId}
                            className="flex min-w-0 flex-wrap items-baseline gap-x-2"
                        >
                            <span className="tabular text-xs text-muted-foreground">
                                {item.code}
                            </span>
                            <TextLink href={hrefFor(item)}>
                                {item.title}
                            </TextLink>
                        </li>
                    ))}
                </ul>
            )}
        </SectionCard>
    );
}
