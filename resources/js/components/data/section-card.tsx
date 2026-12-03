import type { ReactNode } from 'react';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

export type SectionCardProps = {
    /** Rendered as the section's `<h2>`. */
    title: ReactNode;
    description?: ReactNode;
    children?: ReactNode;
};

/** A page section: a card with an `<h2>` heading, optional description and content. */
export function SectionCard({
    title,
    description,
    children,
}: SectionCardProps) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    <h2>{title}</h2>
                </CardTitle>
                {description ? (
                    <CardDescription>{description}</CardDescription>
                ) : null}
            </CardHeader>
            {children ? <CardContent>{children}</CardContent> : null}
        </Card>
    );
}
