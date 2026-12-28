import type { NavGroup, NavLink } from '@eduksx/ui';
import {
    BadgeCheck,
    Baby,
    BookOpen,
    CalendarDays,
    ClipboardList,
    ClipboardPen,
    FileSpreadsheet,
    FolderLock,
    Grid3x3,
    House,
    Layers,
    ListChecks,
    MessagesSquare,
    Printer,
    Repeat,
    School,
    Settings,
    Shuffle,
    SlidersHorizontal,
    TableProperties,
    Trash2,
    UserCog,
    UserRound,
    Users,
    Wallet,
    Wrench,
} from '@eduksx/ui/lucide';

type Can = Record<string, boolean>;

/** Menü nach Recht (KONZEPT-MODULVORLAGE): Wer etwas nicht darf, sieht es nicht. */
export function navGroups(can: Can): NavGroup[] {
    const plan = can['planning.read_school'];
    const groups: (Omit<NavGroup, 'items'> & {
        items: (NavLink | false | undefined)[];
    })[] = [
        {
            id: 'ich',
            label: 'Start',
            icon: <House />,
            items: [
                link('uebersicht', 'Übersicht', '/uebersicht', <House />),
                link(
                    'meine-umfrage',
                    'Meine Pensenumfrage',
                    '/meine/umfrage',
                    <ClipboardPen />,
                ),
                link(
                    'mein-pensum',
                    'Mein Pensum',
                    '/meine/pensum',
                    <UserRound />,
                ),
            ],
        },
        {
            id: 'planung',
            label: 'Planung',
            icon: <Layers />,
            items: [
                plan &&
                    link(
                        'stellenplan',
                        'Stellenplan',
                        '/planung/stellenplan',
                        <Layers />,
                    ),
                plan &&
                    link('klassen', 'Klassen', '/planung/klassen', <School />),
                plan &&
                    link(
                        'unterricht',
                        'Unterricht und Einsätze',
                        '/planung/unterricht',
                        <BookOpen />,
                    ),
                plan &&
                    link(
                        'matrix',
                        'Klasse, Fach, Lehrperson',
                        '/planung/matrix',
                        <Grid3x3 />,
                    ),
                plan &&
                    link(
                        'personen',
                        'Personen und Pensen',
                        '/planung/personen',
                        <Users />,
                    ),
                plan &&
                    link(
                        'berufsauftrag',
                        'Berufsauftrag',
                        '/planung/berufsauftrag',
                        <ListChecks />,
                    ),
                plan &&
                    link(
                        'ressourcen',
                        'Ressourcen',
                        '/planung/ressourcen',
                        <Wallet />,
                    ),
                plan &&
                    link(
                        'freigaben',
                        'Freigaben',
                        '/planung/freigaben',
                        <BadgeCheck />,
                    ),
                plan &&
                    link(
                        'listen',
                        'Listen zum Drucken',
                        '/planung/listen',
                        <Printer />,
                    ),
                plan &&
                    link(
                        'vze-tool',
                        'VZE-Tool (VSA)',
                        '/planung/vze-tool',
                        <FileSpreadsheet />,
                    ),
            ],
        },
        {
            id: 'ablaeufe',
            label: 'Abläufe',
            icon: <Repeat />,
            items: [
                plan &&
                    link(
                        'jahresablauf',
                        'Jahresablauf',
                        '/ablaeufe/jahresablauf',
                        <CalendarDays />,
                    ),
                can['surveys.manage'] &&
                    link(
                        'umfrage',
                        'Pensenumfrage',
                        '/ablaeufe/umfrage',
                        <ClipboardList />,
                    ),
                can['absences.read'] &&
                    link(
                        'stellvertretungen',
                        'Stellvertretungen',
                        '/ablaeufe/stellvertretungen',
                        <Repeat />,
                    ),
                plan &&
                    link(
                        'mutationen',
                        'Mutationen im Schuljahr',
                        '/ablaeufe/mutationen',
                        <Shuffle />,
                    ),
                can['care.read_school'] &&
                    link(
                        'tagesstrukturen',
                        'Tagesstrukturen',
                        '/ablaeufe/tagesstrukturen',
                        <Baby />,
                    ),
            ],
        },
        {
            id: 'personal',
            label: 'Personal',
            icon: <FolderLock />,
            items: [
                can['dossier.read'] &&
                    link(
                        'gespraeche',
                        'Gespräche',
                        '/personal/gespraeche',
                        <MessagesSquare />,
                    ),
                (can['dossier.read'] || can['dossier.employment']) &&
                    link(
                        'dossier',
                        'Personaldossier',
                        '/personal/dossier',
                        <FolderLock />,
                    ),
            ],
        },
        {
            id: 'einstellungen',
            label: 'Einstellungen',
            short: 'Einstell.',
            icon: <Settings />,
            items: [
                plan &&
                    link(
                        'vorgaben',
                        'Kantonale Vorgaben',
                        '/einstellungen/vorgaben',
                        <SlidersHorizontal />,
                    ),
                plan &&
                    link(
                        'lektionentafeln',
                        'Lektionentafeln und Fächer',
                        '/einstellungen/lektionentafeln',
                        <TableProperties />,
                    ),
                can['parameters.write'] &&
                    link(
                        'schuljahre',
                        'Schulen und Schuljahre',
                        '/einstellungen/schuljahre',
                        <School />,
                    ),
                TRASH.some((ability) => can[ability]) &&
                    link(
                        'papierkorb',
                        'Papierkorb',
                        '/einstellungen/papierkorb',
                        <Trash2 />,
                    ),
            ],
        },
        {
            id: 'admin',
            label: 'Administration',
            short: 'Admin',
            icon: <Wrench />,
            items: [
                can['accounts.manage'] &&
                    link('benutzer', 'Konten', '/admin/benutzer', <UserCog />),
                can['system.read'] &&
                    link('system', 'System', '/admin/system', <Wrench />),
            ],
        },
    ];

    return groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => typeof item === 'object'),
        }))
        .filter((group) => group.items.length > 0);
}

/** Wer etwas mit Papierkorb schreiben darf (routes/web.php). */
const TRASH = [
    'planning.write',
    'absences.write',
    'changes.write',
    'dossier.write',
    'dossier.employment',
];

const link = (
    id: string,
    label: string,
    href: string,
    icon: React.ReactNode,
): NavLink => ({ id, label, href, icon });

/** Eintrag zur Adresse; die längste passende Adresse gewinnt. */
export function currentEntry(
    groups: NavGroup[],
    path: string,
): { group: NavGroup; item: NavLink } | null {
    const hits = groups.flatMap((group) =>
        (group.items ?? [])
            .filter(
                ({ href }) =>
                    href && (path === href || path.startsWith(`${href}/`)),
            )
            .map((item) => ({ group, item })),
    );

    return (
        hits.sort(
            (a, b) => (b.item.href?.length ?? 0) - (a.item.href?.length ?? 0),
        )[0] ?? null
    );
}
