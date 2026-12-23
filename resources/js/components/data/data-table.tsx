import { MoreVertical } from 'lucide-react';
import { useId } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

export type DataTableColumn<T> = {
    /** Stable, unique column id. */
    key: string;
    /** Column header content (translated). */
    header: ReactNode;
    cell: (row: T) => ReactNode;
    align?: 'left' | 'center' | 'right';
    /** Applied to both the header cell and the body cells of the column. */
    className?: string;
};

type RowActionsProps<T> =
    | {
          rowActions?: undefined;
          rowActionsLabel?: undefined;
          actionsHeader?: undefined;
      }
    | {
          /** `<DropdownMenuItem>`s for the row's actions menu. */
          rowActions: (row: T) => ReactNode;
          /** Accessible name of the row's menu button, e.g. "Actions for Rahim". */
          rowActionsLabel: (row: T) => string;
          /** Header text of the actions column, e.g. "Actions". */
          actionsHeader: string;
      };

export type DataTableProps<T> = {
    columns: DataTableColumn<T>[];
    rows: T[];
    getRowKey: (row: T) => string | number;
    /** Names the table for screen readers (visually hidden caption). */
    caption: string;
    emptyTitle: string;
    emptyDescription?: string;
    /** A control under the empty text, e.g. "Clear filters". */
    emptyAction?: ReactNode;
    /** `data-test` hook of the empty state. */
    emptyTestId?: string;
    /** `data-test` hook of each body row. */
    rowTestId?: string;
    /** Shows skeleton rows instead of `rows`. */
    loading?: boolean;
    /** Announced to screen readers while loading, e.g. "Loading…". */
    loadingLabel?: string;
    /** Number of skeleton rows (default 5). */
    loadingRows?: number;
    /** Toolbar: heading above the table. */
    title?: ReactNode;
    /** Heading level of `title` (default `h2`). */
    titleAs?: 'h2' | 'h3';
    /** Toolbar: muted line under the title. */
    description?: ReactNode;
    /** Toolbar: right-aligned slot for search, filters and buttons. */
    toolbar?: ReactNode;
    className?: string;
} & RowActionsProps<T>;

const alignments = {
    left: 'text-left',
    center: 'text-center',
    right: 'text-right',
} as const;

/**
 * Compact presentational table: a card with an optional toolbar, a semantic
 * table with 40px rows, an optional actions menu per row, and empty and
 * loading states. Sorting, filtering and paging belong to the page.
 */
export function DataTable<T>({
    columns,
    rows,
    getRowKey,
    caption,
    emptyTitle,
    emptyDescription,
    emptyAction,
    emptyTestId,
    rowTestId,
    loading = false,
    loadingLabel,
    loadingRows = 5,
    title,
    titleAs: Title = 'h2',
    description,
    toolbar,
    rowActions,
    rowActionsLabel,
    actionsHeader,
    className,
}: DataTableProps<T>) {
    const captionId = useId();
    const hasToolbar = Boolean(title || description || toolbar);
    const columnCount = columns.length + (rowActions ? 1 : 0);

    return (
        <div
            data-slot="data-table"
            className={cn(
                'flex min-w-0 flex-col overflow-hidden rounded-xl border bg-card text-card-foreground',
                className,
            )}
        >
            {hasToolbar ? (
                <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b p-card">
                    <div className="flex min-w-0 flex-col gap-0.5">
                        {title ? (
                            <Title className="text-base leading-snug font-semibold">
                                {title}
                            </Title>
                        ) : null}
                        {description ? (
                            <p className="text-xs text-muted-foreground">
                                {description}
                            </p>
                        ) : null}
                    </div>
                    {toolbar ? (
                        <div className="flex flex-wrap items-center gap-2">
                            {toolbar}
                        </div>
                    ) : null}
                </div>
            ) : null}

            {/* Scrolls sideways inside the card, never the page body. It is
                focusable so keyboard users can scroll it. */}
            <div
                role="region"
                aria-labelledby={captionId}
                tabIndex={0}
                className="overflow-x-auto"
            >
                <table
                    aria-busy={loading || undefined}
                    className="w-full border-collapse text-sm"
                >
                    <caption id={captionId} className="sr-only">
                        {caption}
                    </caption>
                    <thead>
                        <tr className="h-9 border-b bg-muted/60">
                            {columns.map((column) => (
                                <th
                                    key={column.key}
                                    scope="col"
                                    className={cn(
                                        'px-2.5 text-xs font-medium whitespace-nowrap text-muted-foreground first:pl-card last:pr-card',
                                        alignments[column.align ?? 'left'],
                                        column.className,
                                    )}
                                >
                                    {column.header}
                                </th>
                            ))}
                            {rowActions ? (
                                <th
                                    scope="col"
                                    className="w-px px-2.5 text-right text-xs font-medium whitespace-nowrap text-muted-foreground first:pl-card last:pr-card"
                                >
                                    {actionsHeader}
                                </th>
                            ) : null}
                        </tr>
                    </thead>
                    <tbody>
                        {loading ? (
                            Array.from({ length: loadingRows }, (_, index) => (
                                <tr
                                    key={index}
                                    className="h-row border-b last:border-b-0"
                                >
                                    {Array.from(
                                        { length: columnCount },
                                        (_, cellIndex) => (
                                            <td
                                                key={cellIndex}
                                                className="px-2.5 py-1.5 first:pl-card last:pr-card"
                                            >
                                                <Skeleton className="h-4 w-full max-w-32" />
                                            </td>
                                        ),
                                    )}
                                </tr>
                            ))
                        ) : rows.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={columnCount}
                                    data-test={emptyTestId}
                                    className="px-card py-10 text-center"
                                >
                                    <p className="text-sm font-medium">
                                        {emptyTitle}
                                    </p>
                                    {emptyDescription ? (
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {emptyDescription}
                                        </p>
                                    ) : null}
                                    {emptyAction ? (
                                        <div className="mt-3 flex justify-center">
                                            {emptyAction}
                                        </div>
                                    ) : null}
                                </td>
                            </tr>
                        ) : (
                            rows.map((row) => (
                                <tr
                                    key={getRowKey(row)}
                                    data-test={rowTestId}
                                    className="h-row border-b transition-colors last:border-b-0 hover:bg-muted/50"
                                >
                                    {columns.map((column) => (
                                        <td
                                            key={column.key}
                                            className={cn(
                                                'px-2.5 py-1.5 whitespace-nowrap first:pl-card last:pr-card',
                                                alignments[
                                                    column.align ?? 'left'
                                                ],
                                                column.className,
                                            )}
                                        >
                                            {column.cell(row)}
                                        </td>
                                    ))}
                                    {rowActions ? (
                                        <td className="w-px px-2.5 py-1 text-right first:pl-card last:pr-card">
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        aria-label={rowActionsLabel(
                                                            row,
                                                        )}
                                                    >
                                                        <MoreVertical aria-hidden="true" />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    {rowActions(row)}
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        </td>
                                    ) : null}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
            <span role="status" className="sr-only">
                {loading ? loadingLabel : null}
            </span>
        </div>
    );
}
