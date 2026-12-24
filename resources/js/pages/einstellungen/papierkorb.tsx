import DataList from '@/components/data-list';
import { ConfirmButton } from '@/components/kit';
import AppLayout from '@/layouts/app-layout';
import { day } from '@/lib/format';

type Deleted = {
    resource: string;
    id: string;
    type: string;
    title: string;
    deleted_at: string;
};

/** Gelöschte Einträge wiederherstellen; danach löscht sie der nächtliche Lauf endgültig. */
export default function Trash({
    rows,
    days,
}: {
    rows: Deleted[];
    days: number;
}) {
    return (
        <AppLayout
            title="Papierkorb"
            lead={`Gelöschte Einträge bleiben ${days} Tage hier.`}
        >
            <DataList
                label="Gelöschte Einträge"
                rows={rows}
                empty="Der Papierkorb ist leer."
                search={(row) => `${row.type} ${row.title}`}
                columns={[
                    {
                        key: 'type',
                        title: 'Art',
                        sort: (row) => row.type,
                        render: (row) => row.type,
                    },
                    {
                        key: 'title',
                        title: 'Bezeichnung',
                        sort: (row) => row.title,
                        render: (row) => (
                            <span className="font-medium">{row.title}</span>
                        ),
                    },
                    {
                        key: 'deleted_at',
                        title: 'Gelöscht am',
                        sort: (row) => row.deleted_at,
                        render: (row) => day(row.deleted_at),
                    },
                ]}
                actions={(row) => (
                    <ConfirmButton
                        label="Wiederherstellen"
                        variant="ghost"
                        ariaLabel={`${row.title} wiederherstellen`}
                        title={`${row.type} «${row.title}» wiederherstellen?`}
                        confirmLabel="Wiederherstellen"
                        tone="default"
                        run={(action) =>
                            action.run(
                                'POST',
                                `org/${row.resource}/${row.id}/restoration`,
                                { done: 'Wiederhergestellt' },
                            )
                        }
                    />
                )}
            />
        </AppLayout>
    );
}
