import { use } from 'react';
import type { ReactNode } from 'react';
import type { RichTextNode } from '@/components/rich-text/types';
import {
    TABLE_CELL_CLASS,
    TABLE_CLASS,
    TABLE_HEADER_CLASS,
} from '@/components/rich-text/view/classes';
import { RichTextViewContext } from '@/components/rich-text/view/view-context';
import { useTranslation } from '@/hooks/use-translation';

export type TableViewProps = {
    node: RichTextNode;
    /** Renders the blocks inside one cell. */
    renderBlocks: (nodes: RichTextNode[] | undefined) => ReactNode;
};

const isHeader = (cell: RichTextNode) => cell.type === 'tableHeader';

/** The rows of a table as lists of cells; anything else is left out. */
function cellRows(table: RichTextNode): RichTextNode[][] {
    const rows = Array.isArray(table.content) ? table.content : [];

    return rows
        .filter((row) => row.type === 'tableRow')
        .map((row) =>
            (Array.isArray(row.content) ? row.content : []).filter(
                (cell) => isHeader(cell) || cell.type === 'tableCell',
            ),
        )
        .filter((cells) => cells.length > 0);
}

/**
 * A table of a document (CRS-21, A11Y-09). A first row made only of header
 * cells is the table's head and names its columns; a header cell that starts
 * any other row names that row. The table scrolls sideways inside a region
 * that the keyboard can reach, so a wide table never widens the page.
 */
export function TableView({ node, renderBlocks }: TableViewProps) {
    const { t, locale } = useTranslation();
    const { tableNumbers } = use(RichTextViewContext);
    const rows = cellRows(node);

    if (rows.length === 0) {
        return null;
    }

    const hasHead = rows[0].every(isHeader);
    const bodyRows = hasHead ? rows.slice(1) : rows;
    const number = new Intl.NumberFormat(locale).format(
        tableNumbers.get(node) ?? 1,
    );

    // A stored document does not change while it is shown, so a row's or a
    // cell's position identifies it.
    const renderRow = (
        cells: RichTextNode[],
        key: number,
        scopeOf: (column: number) => 'col' | 'row',
    ) => (
        <tr key={key}>
            {cells.map((cell, column) =>
                isHeader(cell) ? (
                    <th
                        key={column}
                        scope={scopeOf(column)}
                        className={TABLE_HEADER_CLASS}
                    >
                        {renderBlocks(cell.content)}
                    </th>
                ) : (
                    <td key={column} className={TABLE_CELL_CLASS}>
                        {renderBlocks(cell.content)}
                    </td>
                ),
            )}
        </tr>
    );

    return (
        <div
            role="region"
            aria-label={t('Table :number', { number })}
            tabIndex={0}
            className="overflow-x-auto"
            data-test="rich-text-table"
        >
            <table className={TABLE_CLASS}>
                {hasHead ? (
                    <thead>{renderRow(rows[0], 0, () => 'col')}</thead>
                ) : null}
                {bodyRows.length > 0 ? (
                    <tbody>
                        {bodyRows.map((cells, index) =>
                            renderRow(cells, index, (column) =>
                                // In a first row that is not a head, a header
                                // cell names its column, except the one that
                                // starts the row: that is a header column.
                                !hasHead && index === 0 && column > 0
                                    ? 'col'
                                    : 'row',
                            ),
                        )}
                    </tbody>
                ) : null}
            </table>
        </div>
    );
}
