import type { ReactNode } from 'react';

export type DetailItemProps = {
    label: string;
    children: ReactNode;
};

/** One term/value pair inside a `<dl>`. */
export function DetailItem({ label, children }: DetailItemProps) {
    return (
        <div className="flex min-w-0 flex-col gap-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm break-words">{children}</dd>
        </div>
    );
}
