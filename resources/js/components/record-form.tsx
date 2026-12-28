import { usePage } from '@inertiajs/react';
import {
    Button,
    Checkbox,
    Combobox,
    Field,
    FieldError,
    IconButton,
    Input,
    NativeSelect,
    Textarea,
} from '@eduksx/ui';
import { Plus, Trash2 } from '@eduksx/ui/lucide';
import type { ButtonVariant } from '@eduksx/ui';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { ConfirmButton, FormDialog } from '@/components/kit';
import { etagOf } from '@/lib/api';
import { initialValues, payload } from '@/lib/record';
import type { Values } from '@/lib/record';
import type {
    Choice,
    FormField,
    FormSpec,
    PageProps,
    Row,
} from '@/types/shared';

/** Ab so vielen Einträgen eine Auswahl mit Suche statt einer Liste */
const SEARCH_FROM = 12;

/** Überschrift je Unterliste; die Beschriftung der Felder kommt vom Server. */
const LISTS: Record<string, { title: string; add: string }> = {
    age_bands: { title: 'Altersstufen', add: 'Altersstufe' },
    subjects: { title: 'Fächer', add: 'Fach' },
    templates: { title: 'Vorlagen', add: 'Vorlage' },
    coordinations: { title: 'Koordination', add: 'Person' },
    teachers: { title: 'Klassenlehrpersonen', add: 'Person' },
    allocations: { title: 'Zuteilung', add: 'Person' },
    participants: { title: 'Teilnahme', add: 'Person' },
    reports: { title: 'Gehaltene Lektionen', add: 'Tag' },
    answers: { title: 'Antworten auf eigene Fragen', add: 'Antwort' },
};

export function useForm(resource: string): FormSpec | null {
    return usePage<PageProps>().props.forms?.[resource] ?? null;
}

/** Werte, die sich aus anderen Eingaben ergeben oder nur zusammen Sinn haben. */
export type Visible = (name: string, values: Values) => boolean;

/**
 * Formular einer Ressource im Dialog. Felder, Hinweise und Auswahl beschreibt der Server (App\Api\Definition); hier
 * steht nur, welche Felder eine Seite zeigt.
 */
export function RecordButton({
    resource,
    record = null,
    defaults = {},
    fields: shown,
    hidden = [],
    visible,
    label,
    title,
    description,
    variant,
    ariaLabel,
    before,
    extra,
    done,
}: {
    resource: string;
    record?: Row | null;
    defaults?: Values;
    /** nur diese Felder, in dieser Reihenfolge */
    fields?: string[];
    hidden?: string[];
    visible?: Visible;
    label?: ReactNode;
    title?: string;
    description?: ReactNode;
    variant?: ButtonVariant;
    ariaLabel?: string;
    /** eigene Felder vor dem Formular */
    before?: (
        values: Values,
        set: (name: string, value: unknown) => void,
        errors: Record<string, string>,
    ) => ReactNode;
    /** zusätzliche Werte beim Speichern */
    extra?: (values: Values) => Values;
    done?: string;
}) {
    const { planning, options = {} } = usePage<PageProps>().props;
    const spec = useForm(resource);
    const [values, setValues] = useState<Values>({});
    if (!spec?.can_write) {
        return null;
    }
    const isEdit = record !== null;
    const fields = Object.fromEntries(
        (shown ?? Object.keys(spec.fields))
            .filter(
                (name) =>
                    spec.fields[name] &&
                    name !== 'staffing_plan_id' &&
                    name !== 'platform_id' &&
                    !hidden.includes(name),
            )
            .map((name) => [name, spec.fields[name]]),
    );
    const set = (name: string, value: unknown): void =>
        setValues((current) => ({ ...current, [name]: value }));

    return (
        <FormDialog
            label={label ?? (isEdit ? 'Ändern' : `${spec.label} erfassen`)}
            ariaLabel={ariaLabel}
            title={title ?? `${spec.label} ${isEdit ? 'ändern' : 'erfassen'}`}
            description={description}
            variant={variant ?? (isEdit ? 'ghost' : 'default')}
            size={isEdit ? 'sm' : 'default'}
            width="lg"
            onOpen={() =>
                setValues({
                    ...defaults,
                    ...initialValues(fields, record, {
                        school_id: planning?.plan?.school_id,
                        ...defaults,
                    }),
                })
            }
            save={(action) => {
                // Verborgene Felder gehen mit ihrem Stand mit, damit ein Wechsel der Regel nichts zurücklässt
                const body = {
                    ...payload(fields, values),
                    ...extra?.(values),
                    ...('staffing_plan_id' in spec.fields && !isEdit
                        ? { staffing_plan_id: planning?.plan?.id }
                        : {}),
                };

                return action.run(
                    isEdit ? 'PATCH' : 'POST',
                    `org/${resource}${isEdit ? `/${record.id}` : ''}`,
                    {
                        body,
                        etag: isEdit ? etagOf(record) : undefined,
                        done: done ?? 'Gespeichert',
                    },
                );
            }}
        >
            {({ errors }) => (
                <>
                    {before?.(values, set, errors)}
                    <RecordFields
                        fields={fields}
                        values={values}
                        set={set}
                        errors={errors}
                        options={options}
                        visible={visible}
                    />
                </>
            )}
        </FormDialog>
    );
}

/** Löschen mit Rückfrage; mit Papierkorb steht das im Text. */
export function DeleteRecordButton({
    resource,
    record,
    name,
    description,
}: {
    resource: string;
    record: Row;
    /** Bezeichnung der Zeile, z. B. «Klasse 1A» */
    name: string;
    description?: string;
}) {
    const spec = useForm(resource);
    if (!spec?.can_write) {
        return null;
    }

    return (
        <ConfirmButton
            label="Löschen"
            variant="ghost"
            ariaLabel={`${name} löschen`}
            title={`${name} löschen?`}
            description={
                description ??
                (spec.has_trash
                    ? 'Der Eintrag kommt in den Papierkorb und lässt sich dort wiederherstellen.'
                    : 'Das lässt sich nicht rückgängig machen.')
            }
            confirmLabel="Löschen"
            run={(action) =>
                action.run('DELETE', `org/${resource}/${record.id}`, {
                    etag: etagOf(record),
                    done: 'Gelöscht',
                })
            }
        />
    );
}

/** Alle Felder; kurze stehen zu zweit nebeneinander. */
export function RecordFields({
    fields,
    values,
    set,
    errors,
    options,
    visible = () => true,
}: {
    fields: Record<string, FormField>;
    values: Values;
    set: (name: string, value: unknown) => void;
    errors: Record<string, string>;
    options: Record<string, Choice[]>;
    visible?: Visible;
}) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            {Object.entries(fields)
                .filter(([name]) => visible(name, values))
                .map(([name, field]) =>
                    field.type === 'list' ? (
                        <ListField
                            key={name}
                            name={name}
                            field={field}
                            rows={(values[name] ?? []) as Values[]}
                            onChange={(rows) => set(name, rows)}
                            errors={errors}
                            options={options}
                        />
                    ) : (
                        <ValueField
                            key={name}
                            field={field}
                            value={values[name]}
                            onChange={(value) => set(name, value)}
                            error={errors[name]}
                            options={options}
                        />
                    ),
                )}
        </div>
    );
}

function ValueField({
    field,
    value,
    onChange,
    error,
    options,
}: {
    field: FormField;
    value: unknown;
    onChange: (value: unknown) => void;
    error?: string;
    options: Record<string, Choice[]>;
}) {
    const text = typeof value === 'string' ? value : '';
    const isWide =
        field.type === 'text' ||
        (field.type === 'string' && (field.maxLength ?? 0) >= 300);
    if (field.type === 'boolean') {
        return (
            <Checkbox
                className="self-end"
                label={field.label}
                hint={field.hint}
                error={error}
                checked={value === true}
                onChange={(e) => onChange(e.target.checked)}
            />
        );
    }

    return (
        <Field
            label={field.label}
            hint={field.hint}
            error={error}
            required={field.required}
            className={isWide ? 'sm:col-span-2' : undefined}
        >
            <Control
                field={field}
                text={text}
                isWide={isWide}
                onChange={onChange}
                options={options}
            />
        </Field>
    );
}

function Control({
    field,
    text,
    isWide = false,
    onChange,
    options,
    ariaLabel,
}: {
    field: FormField;
    text: string;
    isWide?: boolean;
    onChange: (value: unknown) => void;
    options: Record<string, Choice[]>;
    ariaLabel?: string;
}) {
    const choices =
        field.type === 'ref'
            ? (options[field.reference ?? ''] ?? [])
            : field.type === 'enum'
              ? (field.options ?? [])
              : null;
    if (choices && choices.length >= SEARCH_FROM && !ariaLabel) {
        return (
            <Combobox
                options={choices}
                value={text || null}
                onChange={(value) => onChange(value ?? '')}
                placeholder="Suchen und wählen"
            />
        );
    }
    if (choices) {
        return (
            <NativeSelect
                aria-label={ariaLabel}
                value={text}
                onChange={(e) => onChange(e.target.value)}
            >
                <option value="">
                    {field.required ? 'Bitte wählen' : 'Keine Angabe'}
                </option>
                {choices.map((choice) => (
                    <option key={choice.value} value={choice.value}>
                        {choice.label}
                    </option>
                ))}
            </NativeSelect>
        );
    }
    if (isWide) {
        return (
            <Textarea
                rows={field.type === 'text' ? 6 : 2}
                maxLength={field.maxLength}
                value={text}
                onChange={(e) => onChange(e.target.value)}
            />
        );
    }
    const isNumber = field.type === 'decimal' || field.type === 'integer';

    return (
        <Input
            aria-label={ariaLabel}
            type={
                field.type === 'date' || field.type === 'time'
                    ? field.type
                    : 'text'
            }
            inputMode={isNumber ? 'decimal' : undefined}
            autoComplete="off"
            maxLength={field.maxLength}
            value={text}
            onChange={(e) => onChange(e.target.value)}
        />
    );
}

function ListField({
    name,
    field,
    rows,
    onChange,
    errors,
    options,
}: {
    name: string;
    field: FormField;
    rows: Values[];
    onChange: (rows: Values[]) => void;
    errors: Record<string, string>;
    options: Record<string, Choice[]>;
}) {
    const list = LISTS[name] ?? { title: field.label, add: 'Zeile' };
    const columns = Object.entries(field.fields ?? {});
    const isEmpty = rows.length === 0;

    return (
        <fieldset className="flex flex-col gap-2 rounded-lg border border-border p-3 sm:col-span-2">
            <legend className="px-1 text-sm font-medium">{list.title}</legend>
            {isEmpty ? (
                <p className="text-sm text-muted-foreground">
                    Noch nichts erfasst.
                </p>
            ) : (
                <div
                    aria-hidden="true"
                    className="flex gap-2 pr-11 text-xs text-muted-foreground"
                >
                    {columns.map(([key, column]) => (
                        <span key={key} className="min-w-0 flex-1">
                            {column.label}
                        </span>
                    ))}
                </div>
            )}
            {rows.map((row, i) => {
                const update = (key: string, value: unknown): void =>
                    onChange(
                        rows.map((entry, j) =>
                            j === i ? { ...entry, [key]: value } : entry,
                        ),
                    );
                const messages = columns
                    .map(([key]) => errors[`${name}.${i}.${key}`])
                    .filter(Boolean);

                return (
                    // Zeilen haben bis zum Speichern keine Kennung
                    // eslint-disable-next-line react/no-array-index-key
                    <div key={i} className="flex flex-col gap-1">
                        <div className="flex items-center gap-2">
                            {columns.map(([key, column]) => (
                                <div key={key} className="min-w-0 flex-1">
                                    {column.type === 'boolean' ? (
                                        <Checkbox
                                            label={
                                                <span className="sr-only">
                                                    {column.label}, Zeile{' '}
                                                    {i + 1}
                                                </span>
                                            }
                                            checked={row[key] === true}
                                            onChange={(e) =>
                                                update(key, e.target.checked)
                                            }
                                        />
                                    ) : (
                                        <Control
                                            field={column}
                                            ariaLabel={`${column.label}, Zeile ${i + 1}`}
                                            text={
                                                typeof row[key] === 'string'
                                                    ? row[key]
                                                    : ''
                                            }
                                            onChange={(value) =>
                                                update(key, value)
                                            }
                                            options={options}
                                        />
                                    )}
                                </div>
                            ))}
                            <IconButton
                                variant="ghost"
                                label={`Zeile ${i + 1} entfernen`}
                                icon={<Trash2 />}
                                onClick={() =>
                                    onChange(rows.filter((_, j) => j !== i))
                                }
                            />
                        </div>
                        {messages.map((message) => (
                            <FieldError key={message}>{message}</FieldError>
                        ))}
                    </div>
                );
            })}
            {errors[name] ? <FieldError>{errors[name]}</FieldError> : null}
            <Button
                variant="outline"
                size="sm"
                className="w-fit"
                onClick={() =>
                    onChange([...rows, initialValues(field.fields ?? {}, null)])
                }
            >
                <Plus aria-hidden="true" /> {list.add} hinzufügen
            </Button>
        </fieldset>
    );
}
