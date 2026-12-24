import {
    normalizeSearch,
    SearchField,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { EmptyRow, Panel } from '@/components/kit';

export type Column<T> = {
    key: string;
    title: ReactNode;
    numeric?: boolean;
    render: (row: T) => ReactNode;
    /** Wert zum Sortieren; ohne ihn ist die Spalte nicht sortierbar */
    sort?: (row: T) => string | number;
    /** auf schmalen Bildschirmen weglassen */
    wideOnly?: boolean;
};

type Sorting = { key: string; dir: 'asc' | 'desc' } | null;

/** Tabelle mit Sortierung, Suche und eigenem Inhalt je Zelle. `actions` steht rechts, mit Beschriftung je Zeile. */
export default function DataList<T extends { id: string }>({
    label,
    columns,
    rows,
    empty,
    actions,
    search,
    toolbar,
    footer,
}: {
    /** Name der Tabelle für Bildschirmleser */
    label: string;
    columns: Column<T>[];
    rows: T[];
    empty: ReactNode;
    actions?: (row: T) => ReactNode;
    /** Text einer Zeile für die Suche; ohne ihn gibt es kein Suchfeld */
    search?: (row: T) => string;
    toolbar?: ReactNode;
    footer?: ReactNode;
}) {
    const [query, setQuery] = useState('');
    const [sorting, setSorting] = useState<Sorting>(null);
    const needle = normalizeSearch(query);
    const visible =
        search && needle !== ''
            ? rows.filter((row) =>
                  normalizeSearch(search(row)).includes(needle),
              )
            : rows;
    const sortColumn = columns.find(({ key }) => key === sorting?.key);
    const by = sortColumn?.sort;
    const sorted = by
        ? visible.toSorted((a, b) => {
              const [x, y] = [by(a), by(b)];
              const order =
                  typeof x === 'number' && typeof y === 'number'
                      ? x - y
                      : String(x).localeCompare(String(y), 'de', {
                            numeric: true,
                        });

              return sorting?.dir === 'desc' ? -order : order;
          })
        : visible;
    const wide = (column: Column<T>): string | undefined =>
        column.wideOnly ? 'hidden lg:table-cell' : undefined;

    return (
        <div className="flex flex-col gap-3">
            {search || toolbar ? (
                <div className="flex flex-wrap items-center gap-2 print:hidden">
                    {search ? (
                        <SearchField
                            aria-label={`${label} durchsuchen`}
                            placeholder="Suchen"
                            value={query}
                            onValueChange={setQuery}
                            className="w-full sm:w-64"
                        />
                    ) : null}
                    {toolbar}
                </div>
            ) : null}
            <Panel>
                <Table scrollLabel={label}>
                    <TableHeader>
                        <TableRow>
                            {columns.map((column) => (
                                <TableHead
                                    key={column.key}
                                    numeric={column.numeric}
                                    className={wide(column)}
                                    sort={
                                        column.sort
                                            ? sorting?.key === column.key
                                                ? sorting.dir
                                                : 'none'
                                            : undefined
                                    }
                                    onSort={
                                        column.sort
                                            ? () =>
                                                  setSorting({
                                                      key: column.key,
                                                      dir:
                                                          sorting?.key ===
                                                              column.key &&
                                                          sorting.dir === 'asc'
                                                              ? 'desc'
                                                              : 'asc',
                                                  })
                                            : undefined
                                    }
                                >
                                    {column.title}
                                </TableHead>
                            ))}
                            {actions ? (
                                <TableHead className="print:hidden">
                                    <span className="sr-only">Aktionen</span>
                                </TableHead>
                            ) : null}
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {sorted.length === 0 ? (
                            <EmptyRow
                                columns={columns.length + (actions ? 1 : 0)}
                            >
                                {rows.length === 0 ? empty : 'Nichts gefunden.'}
                            </EmptyRow>
                        ) : (
                            sorted.map((row) => (
                                <TableRow key={row.id}>
                                    {columns.map((column) => (
                                        <TableCell
                                            key={column.key}
                                            numeric={column.numeric}
                                            className={wide(column)}
                                        >
                                            {column.render(row)}
                                        </TableCell>
                                    ))}
                                    {actions ? (
                                        <TableCell className="print:hidden">
                                            <div className="flex justify-end gap-1">
                                                {actions(row)}
                                            </div>
                                        </TableCell>
                                    ) : null}
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                    {footer}
                </Table>
            </Panel>
        </div>
    );
}
