import type { Editor } from '@tiptap/core';
import { Table } from 'lucide-react';
import { ToolbarMenu } from '@/components/rich-text/toolbar/toolbar-menu';
import type { ToolbarState } from '@/components/rich-text/toolbar/use-toolbar-state';
import {
    DropdownMenuCheckboxItem,
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/hooks/use-translation';

export type TableMenuProps = {
    editor: Editor;
    state: Pick<
        ToolbarState,
        | 'inTable'
        | 'canInsert'
        | 'tableRows'
        | 'tableColumns'
        | 'headerRow'
        | 'headerColumn'
    >;
};

/** The server refuses a table beyond these (DocumentRules). */
const MAX_ROWS = 100;
const MAX_COLUMNS = 20;

/**
 * The toolbar's table control (A11Y-09). A new table has three rows and
 * three columns and starts with a row of header cells. The other actions
 * apply to the table the cursor is in: add and delete rows and columns,
 * turn the header row or header column on and off, delete the table.
 * Cells cannot be merged, split or resized, and a table cannot be put
 * inside a table.
 */
export function TableMenu({ editor, state }: TableMenuProps) {
    const { t } = useTranslation();
    const outside = !state.inTable;
    const rowsFull = state.tableRows >= MAX_ROWS;
    const columnsFull = state.tableColumns >= MAX_COLUMNS;

    return (
        <ToolbarMenu
            editor={editor}
            name="table"
            icon={Table}
            label={t('Table')}
        >
            {(choose) => (
                <>
                    <DropdownMenuItem
                        disabled={state.inTable || !state.canInsert}
                        onSelect={() =>
                            choose(() =>
                                editor
                                    .chain()
                                    .insertTable({
                                        rows: 3,
                                        cols: 3,
                                        withHeaderRow: true,
                                    })
                                    .run(),
                            )
                        }
                        data-test="rt-table-insert"
                    >
                        {t('Insert table')}
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        disabled={outside || rowsFull}
                        onSelect={() =>
                            choose(() => editor.chain().addRowBefore().run())
                        }
                        data-test="rt-table-row-above"
                    >
                        {t('Add row above')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        disabled={outside || rowsFull}
                        onSelect={() =>
                            choose(() => editor.chain().addRowAfter().run())
                        }
                        data-test="rt-table-row-below"
                    >
                        {t('Add row below')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        disabled={outside}
                        onSelect={() =>
                            choose(() => editor.chain().deleteRow().run())
                        }
                        data-test="rt-table-row-delete"
                    >
                        {t('Delete row')}
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        disabled={outside || columnsFull}
                        onSelect={() =>
                            choose(() => editor.chain().addColumnBefore().run())
                        }
                        data-test="rt-table-column-before"
                    >
                        {t('Add column before')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        disabled={outside || columnsFull}
                        onSelect={() =>
                            choose(() => editor.chain().addColumnAfter().run())
                        }
                        data-test="rt-table-column-after"
                    >
                        {t('Add column after')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        disabled={outside}
                        onSelect={() =>
                            choose(() => editor.chain().deleteColumn().run())
                        }
                        data-test="rt-table-column-delete"
                    >
                        {t('Delete column')}
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuCheckboxItem
                        disabled={outside}
                        checked={state.headerRow}
                        onCheckedChange={() =>
                            choose(() => editor.chain().toggleHeaderRow().run())
                        }
                        data-test="rt-table-header-row"
                    >
                        {t('Header row')}
                    </DropdownMenuCheckboxItem>
                    <DropdownMenuCheckboxItem
                        disabled={outside}
                        checked={state.headerColumn}
                        onCheckedChange={() =>
                            choose(() =>
                                editor.chain().toggleHeaderColumn().run(),
                            )
                        }
                        data-test="rt-table-header-column"
                    >
                        {t('Header column')}
                    </DropdownMenuCheckboxItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        variant="destructive"
                        disabled={outside}
                        onSelect={() =>
                            choose(() => editor.chain().deleteTable().run())
                        }
                        data-test="rt-table-delete"
                    >
                        {t('Delete table')}
                    </DropdownMenuItem>
                </>
            )}
        </ToolbarMenu>
    );
}
