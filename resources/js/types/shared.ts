import type { AppFooterProps } from '@eduksx/ui';

/** Gemeinsame Angaben aller Seiten (App\Http\Middleware\HandleInertiaRequests). */
export type SharedProps = {
    name: string;
    auth: {
        user: { id: string; name: string };
        can: Record<string, boolean>;
    } | null;
    flash: { status: string | null };
    footer: Omit<AppFooterProps, 'widthClassName' | 'className'>;
    /** Erfundene Testdaten (staffing:demo) */
    demo: boolean;
    shell: {
        organization: string;
        roleLabel: string;
    } | null;
};

export type Choice = { value: string; label: string };

/** Gewählte Planung (App\Http\PlanContext); fehlt auf Seiten ohne Planung. */
export type Planning = {
    plan: PlanRecord | null;
    school: string | null;
    school_year: string | null;
    choices: Choice[];
    has_parameters: boolean;
    /** Kantonale Vorgaben mit dem Original abgeglichen (STF-P-01) */
    is_verified: boolean;
};

/** Zeile einer Ressource der API (App\Api\Definitions). */
export type Row = { id: string; lock_version: number } & Record<
    string,
    unknown
>;

export type PlanRecord = Row & {
    school_id: string;
    school_year_id: string;
    student_count: number;
    updated_student_count: number | null;
    social_index: number;
    gsl_first_year_count: number;
    gsl_following_year_count: number;
    therapy_fte: number;
    status: string;
    is_budget_locked: boolean;
    is_care_released: boolean;
    coordinations: { staff_member_id: string; fte: number }[];
};

/** Feld eines Formulars, beschrieben vom Server (Definition::form). */
export type FormField = {
    type:
        | 'string'
        | 'text'
        | 'integer'
        | 'decimal'
        | 'boolean'
        | 'date'
        | 'time'
        | 'enum'
        | 'ref'
        | 'uuid'
        | 'json'
        | 'list';
    label: string;
    hint?: string;
    required?: boolean;
    default?: unknown;
    maxLength?: number;
    scale?: number;
    reference?: string;
    options?: Choice[];
    /** Unterliste */
    fields?: Record<string, FormField>;
};

export type FormSpec = {
    label: string;
    can_write: boolean;
    has_trash: boolean;
    fields: Record<string, FormField>;
};

export type PageProps = SharedProps & {
    planning?: Planning;
    forms?: Record<string, FormSpec>;
    options?: Record<string, Choice[]>;
};

export type Names = Record<string, string>;
