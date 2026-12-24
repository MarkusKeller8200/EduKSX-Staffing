import type { Choice, FormField } from '@/types/shared';

/** Werte eines Formulars: Zahlen bleiben Text, bis gespeichert wird; Unterlisten sind Zeilen. */
export type Values = Record<string, unknown>;

const isText = (field: FormField): boolean =>
    !['boolean', 'list', 'json'].includes(field.type);

/** Ausgangsstand eines Formulars: Zeile, sonst Vorgabe des Servers. */
export function initialValues(
    fields: Record<string, FormField>,
    record: Values | null,
    defaults: Values = {},
): Values {
    return Object.fromEntries(
        Object.entries(fields).map(([name, field]) => {
            const value = record?.[name] ?? defaults[name] ?? field.default;
            if (field.type === 'list') {
                return [
                    name,
                    ((value ?? []) as Values[]).map((entry) =>
                        initialValues(field.fields ?? {}, entry),
                    ),
                ];
            }
            if (field.type === 'boolean') {
                return [name, value === true];
            }
            if (field.type === 'json') {
                return [name, sizesText(value)];
            }

            return [
                name,
                typeof value === 'number' || typeof value === 'string'
                    ? String(value)
                    : '',
            ];
        }),
    );
}

/** Eingaben für die API: leer heisst «nicht angegeben», Dezimalkomma und Tausenderzeichen sind erlaubt. */
export function payload(
    fields: Record<string, FormField>,
    values: Values,
): Values {
    return Object.fromEntries(
        Object.entries(fields).map(([name, field]) => {
            const value = values[name];
            if (field.type === 'list') {
                return [
                    name,
                    ((value ?? []) as Values[]).map((entry) =>
                        payload(field.fields ?? {}, entry),
                    ),
                ];
            }
            if (field.type === 'json') {
                return [
                    name,
                    parseSizes(typeof value === 'string' ? value : ''),
                ];
            }
            if (!isText(field) || typeof value !== 'string') {
                return [name, value];
            }
            const text = value.trim();
            if (text === '') {
                return [name, null];
            }

            return [
                name,
                field.type === 'decimal' || field.type === 'integer'
                    ? text.replaceAll(/['’\s]/g, '').replace(',', '.')
                    : text,
            ];
        }),
    );
}

/** Höchstzahlen je Abteilung als «A: 25, B: 23»; ohne Abteilung gilt «alle: 25». */
export function sizesText(value: unknown): string {
    return typeof value === 'object' && value !== null
        ? Object.entries(value as Record<string, number>)
              .map(([track, size]) => `${track || 'alle'}: ${size}`)
              .join(', ')
        : '';
}

export function parseSizes(text: string): Record<string, number> {
    return Object.fromEntries(
        text
            .split(/[,;\n]/)
            .map((part) => part.split(':').map((x) => x.trim()))
            .filter(
                ([track, size]) =>
                    track && size !== undefined && /^\d+$/.test(size),
            )
            .map(([track, size]) => [
                track.toLowerCase() === 'alle' ? '' : track,
                Number(size),
            ]),
    );
}

export const labelOf = (
    options: Choice[] | undefined,
    value: unknown,
): string => options?.find((option) => option.value === value)?.label ?? '–';
