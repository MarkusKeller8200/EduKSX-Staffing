import {
    Alert,
    Badge,
    Checkbox,
    FieldGroup,
    CopyField,
    Dialog,
    Field,
    FieldError,
    Input,
    NativeSelect,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@eduksx/ui';
import { useState } from 'react';
import { ConfirmButton, FormDialog, Panel } from '@/components/kit';
import AppLayout from '@/layouts/app-layout';
import { etagOf } from '@/lib/api';
import { labelOf } from '@/lib/record';
import { day } from '@/lib/format';
import type { Choice, Row } from '@/types/shared';

type User = Row & {
    name: string;
    short_name: string | null;
    /** ohne E-Mail: Person der Planung ohne Anmeldung */
    email: string | null;
    role: string;
    school_ids: string[];
    has_two_factor: boolean;
    is_active: boolean;
    last_login_on: string | null;
};

type Choices = {
    schools: Choice[];
    roles: (Choice & { needs_school: boolean })[];
};

/** Konten (KONZEPT-ANMELDUNG §3): Es gibt keine Registrierung; das Passwort setzt die Person über einen Link. */
export default function Users({
    users,
    schools,
    roles,
    linkHours,
}: Choices & {
    users: User[];
    linkHours: number;
}) {
    const [link, setLink] = useState<{ name: string; url: string } | null>(
        null,
    );

    return (
        <AppLayout
            title="Konten"
            lead="Wer ein Konto hat, sieht nur, was die Rolle braucht. Schulleitung und Leitung Tagesstrukturen sehen nur ihre Schulen."
            actions={
                <UserForm
                    schools={schools}
                    roles={roles}
                    onCreated={(name, url) => setLink({ name, url })}
                />
            }
        >
            <Panel>
                <Table scrollLabel="Konten">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Name</TableHead>
                            <TableHead>Rolle</TableHead>
                            <TableHead>Zweiter Faktor</TableHead>
                            <TableHead>Letzte Anmeldung</TableHead>
                            <TableHead>
                                <span className="sr-only">Aktion</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {users.map((user) => (
                            <TableRow key={user.id}>
                                <TableCell>
                                    <span className="font-medium">
                                        {user.name}
                                    </span>
                                    {!user.is_active ? (
                                        <Badge
                                            variant="secondary"
                                            className="ml-2"
                                        >
                                            gesperrt
                                        </Badge>
                                    ) : null}
                                    <span className="block text-xs text-muted-foreground">
                                        {user.email ?? 'ohne Anmeldung'}
                                    </span>
                                </TableCell>
                                <TableCell>
                                    {labelOf(roles, user.role)}
                                    <span className="block text-xs text-muted-foreground">
                                        {user.school_ids
                                            .map((id) => labelOf(schools, id))
                                            .join(', ')}
                                    </span>
                                </TableCell>
                                <TableCell>
                                    {user.has_two_factor ? 'eingerichtet' : '–'}
                                </TableCell>
                                <TableCell>
                                    {user.last_login_on
                                        ? day(user.last_login_on)
                                        : 'noch nie'}
                                </TableCell>
                                <TableCell className="text-right">
                                    <div className="flex flex-wrap justify-end gap-1">
                                        <UserForm
                                            user={user}
                                            schools={schools}
                                            roles={roles}
                                        />
                                        {user.email !== null ? (
                                            <ConfirmButton
                                                label="Link"
                                                variant="ghost"
                                                ariaLabel={`Link zum Passwort für ${user.name}`}
                                                title={`Neuen Link für ${user.name} erstellen?`}
                                                description={`Damit setzt die Person ihr Passwort neu. Der Link gilt ${linkHours} Stunden und nur einmal.`}
                                                confirmLabel="Link erstellen"
                                                tone="default"
                                                run={async (action) => {
                                                    const result =
                                                        await action.run<{
                                                            setup_link: string;
                                                        }>(
                                                            'POST',
                                                            `org/users/${user.id}/setup-link`,
                                                            {
                                                                etag: etagOf(
                                                                    user,
                                                                ),
                                                            },
                                                        );
                                                    if (result?.data) {
                                                        setLink({
                                                            name: user.name,
                                                            url: result.data
                                                                .setup_link,
                                                        });
                                                    }

                                                    return result;
                                                }}
                                            />
                                        ) : null}
                                        {/* Administration: nur auf dem Server */}
                                        {user.has_two_factor &&
                                        user.role !== 'admin' ? (
                                            <ConfirmButton
                                                label="2FA zurücksetzen"
                                                variant="ghost"
                                                ariaLabel={`2FA zurücksetzen: ${user.name}`}
                                                title={`Zweiten Faktor von ${user.name} zurücksetzen?`}
                                                description="Bitte zuerst persönlich prüfen, wer fragt. Die Person richtet ihn bei der nächsten Anmeldung neu ein."
                                                confirmLabel="Zurücksetzen"
                                                run={(action) =>
                                                    action.run(
                                                        'DELETE',
                                                        `org/users/${user.id}/two-factor`,
                                                        {
                                                            etag: etagOf(user),
                                                            done: 'Zweiter Faktor zurückgesetzt',
                                                        },
                                                    )
                                                }
                                            />
                                        ) : null}
                                        <ConfirmButton
                                            label={
                                                user.is_active
                                                    ? 'Sperren'
                                                    : 'Entsperren'
                                            }
                                            variant="ghost"
                                            ariaLabel={`${user.name} ${user.is_active ? 'sperren' : 'entsperren'}`}
                                            title={`${user.name} ${user.is_active ? 'sperren' : 'entsperren'}?`}
                                            description={
                                                user.is_active
                                                    ? 'Die Person wird sofort überall abgemeldet. In der Planung bleibt sie erfasst.'
                                                    : undefined
                                            }
                                            confirmLabel={
                                                user.is_active
                                                    ? 'Sperren'
                                                    : 'Entsperren'
                                            }
                                            tone={
                                                user.is_active
                                                    ? 'destructive'
                                                    : 'default'
                                            }
                                            run={(action) =>
                                                action.run(
                                                    'PUT',
                                                    `org/users/${user.id}/active`,
                                                    {
                                                        body: {
                                                            is_active:
                                                                !user.is_active,
                                                        },
                                                        etag: etagOf(user),
                                                        done: user.is_active
                                                            ? 'Konto gesperrt'
                                                            : 'Konto entsperrt',
                                                    },
                                                )
                                            }
                                        />
                                    </div>
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Panel>
            <Dialog
                open={link !== null}
                onOpenChange={() => setLink(null)}
                title={`Link für ${link?.name ?? ''}`}
                description={`Gilt ${linkHours} Stunden und nur einmal.`}
            >
                <div className="flex flex-col gap-3">
                    <CopyField
                        label="Link zum Passwort"
                        value={link?.url ?? ''}
                    />
                    <Alert variant="warning">
                        Wer den Link hat, setzt das Passwort. Bitte nur direkt
                        an die Person senden.
                    </Alert>
                </div>
            </Dialog>
        </AppLayout>
    );
}

function UserForm({
    user,
    schools,
    roles,
    onCreated,
}: Choices & {
    user?: User;
    onCreated?: (name: string, url: string) => void;
}) {
    const initial = {
        name: user?.name ?? '',
        short_name: user?.short_name ?? '',
        email: user?.email ?? '',
        role: user?.role ?? 'reader',
        school_ids: user?.school_ids ?? [],
    };
    const [data, setData] = useState(initial);
    const needsSchool = roles.find(
        ({ value }) => value === data.role,
    )?.needs_school;

    return (
        <FormDialog
            label={user ? 'Ändern' : 'Neues Konto'}
            ariaLabel={user ? `${user.name} ändern` : undefined}
            title={user ? 'Konto ändern' : 'Neues Konto'}
            description={
                user
                    ? undefined
                    : 'Danach erhalten Sie einen Link, mit dem die Person ihr Passwort setzt.'
            }
            variant={user ? 'ghost' : 'default'}
            size={user ? 'sm' : 'default'}
            onOpen={() => setData(initial)}
            save={async (action) => {
                if (user) {
                    return action.run('PUT', `org/users/${user.id}`, {
                        body: data,
                        etag: etagOf(user),
                        done: 'Konto geändert',
                    });
                }
                const result = await action.run<{ setup_link: string | null }>(
                    'POST',
                    'org/users',
                    { body: data },
                );
                if (result?.data?.setup_link) {
                    onCreated?.(data.name, result.data.setup_link);
                }

                return result;
            }}
        >
            {({ errors }) => (
                <>
                    <Field label="Name" required error={errors.name}>
                        <Input
                            maxLength={120}
                            autoComplete="off"
                            value={data.name}
                            onChange={(e) =>
                                setData({ ...data, name: e.target.value })
                            }
                        />
                    </Field>
                    <Field
                        label="Kürzel"
                        error={errors.short_name}
                        hint="Erscheint im Stundenplan und in der Matrix."
                    >
                        <Input
                            maxLength={10}
                            autoComplete="off"
                            value={data.short_name}
                            onChange={(e) =>
                                setData({ ...data, short_name: e.target.value })
                            }
                        />
                    </Field>
                    <Field
                        label="E-Mail"
                        error={errors.email}
                        hint="Leer lassen, wenn sich die Person nicht anmelden soll."
                    >
                        <Input
                            type="email"
                            autoComplete="off"
                            value={data.email}
                            onChange={(e) =>
                                setData({ ...data, email: e.target.value })
                            }
                        />
                    </Field>
                    <Field
                        label="Rolle"
                        error={errors.role}
                        hint="Alle Rollen ausser Mitarbeitende brauchen einen zweiten Faktor."
                    >
                        <NativeSelect
                            value={data.role}
                            onChange={(e) =>
                                setData({
                                    ...data,
                                    role: e.target.value,
                                })
                            }
                        >
                            {roles.map(({ value, label }) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    {needsSchool ? (
                        <FieldGroup
                            title="Schulen"
                            description="Die Person sieht nur diese Schulen."
                        >
                            {schools.map(({ value, label }) => (
                                <Checkbox
                                    key={value}
                                    label={label}
                                    checked={data.school_ids.includes(value)}
                                    onChange={(e) =>
                                        setData({
                                            ...data,
                                            school_ids: e.target.checked
                                                ? [...data.school_ids, value]
                                                : data.school_ids.filter(
                                                      (id) => id !== value,
                                                  ),
                                        })
                                    }
                                />
                            ))}
                            {errors.school_ids ? (
                                <FieldError>{errors.school_ids}</FieldError>
                            ) : null}
                        </FieldGroup>
                    ) : null}
                </>
            )}
        </FormDialog>
    );
}
