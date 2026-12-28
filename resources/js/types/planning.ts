import type { Law } from '@/components/law';
import type { Row } from '@/types/shared';

/** Berechnete Sichten einer Planung (App\Services\PlanView). */
export type Staffing = Record<
    | 'fte'
    | 'lessons'
    | 'principal_fte'
    | 'pool_fte'
    | 'pool_lessons'
    | 'coordination_fte'
    | 'therapy_maximum_fte'
    | 'gsl_lessons'
    | 'classes_fte',
    number
>;

/** Veränderung der Schülerzahl nach dem Stichtag (ST-Z10). */
export type Growth = {
    students: number;
    fte: number;
    lessons: number;
    is_credit: boolean;
};

export type ResourceUsage = {
    resource_id: string;
    code: string;
    name: string;
    unit: string;
    is_calculated: boolean;
    is_cantonal: boolean;
    budget: number;
    required: number;
    planned: number;
    balance: number;
    released: number;
    released_balance: number;
    budget_fte: number;
    planned_fte: number;
    items: { staff_member_id: string; amount: number }[];
};

export type Finding = { key: string; text: string; law: Law | null };

export type Check = {
    level: 'error' | 'warning' | 'info';
    area: string;
    subject: string;
    text: string;
    law: Law | null;
    link: string;
};

export type Agreed = {
    percent: number;
    target_hours: number;
    actual_hours: number;
    difference_hours: number;
};

export type WorkloadSummary = {
    staff_member_id: string;
    name: string;
    short_name: string | null;
    age: number | null;
    vacation_days: number;
    net_annual_hours: number;
    lessons: number;
    teaching_hours: number;
    class_teacher_hours: number;
    additional_hours: number;
    compensated_hours: number;
    workload_percent: number;
    cantonal_percent: number;
    municipal_percent: number;
    other_percent: number;
    total_percent: number;
    teaching_share_percent: number;
    reserve_hours: number;
    agreed: Agreed | null;
    findings: Finding[];
};

type Item = {
    id: string;
    title: string;
    amount: number;
    unit: string;
    hours: number;
    employment_type: string;
};

export type Workload = Omit<WorkloadSummary, 'name' | 'short_name'> & {
    factor: number;
    net_hours: number;
    other_hours: number;
    flex_hours: number;
    areas: Record<string, { target: number; planned: number }>;
    assignments: (Item & { lessons: number; factor: number })[];
    positions: (Item & { percent: number })[];
    class_teacher: {
        class_id: string;
        code: string;
        hours: number;
        is_shared: boolean;
        lessons_in_class: number;
    }[];
    duties: {
        id: string;
        name: string;
        area: string;
        funding_type: string;
        hours: number;
        is_compensated: boolean;
    }[];
};

export type Snapshot = {
    lessons: number;
    hours: number;
    workload_percent: number;
    items: string[];
};

export type Release = Row & {
    staff_member_id: string;
    status: 'released' | 'employed' | 'withdrawn' | 'superseded';
    released_at: string;
    employed_at: string | null;
    changed_at: string | null;
    acknowledged_at: string | null;
    remark: string | null;
    administration_note: string | null;
    comparison: {
        is_changed: boolean;
        released: Snapshot;
        current: Snapshot;
        added: string[];
        removed: string[];
    };
};

export type ClassRecord = Row & {
    code: string;
    grade: number;
    track: string | null;
    student_count: number;
    previous_code: string | null;
    remark: string | null;
    lesson_table_id: string;
    teachers: { staff_member_id: string; hours: number | null }[];
};

export type ClassInfo = {
    size: { level: string; maximum: number | null; text: string };
    lessons: {
        student_target: number;
        student_planned: number;
        teacher_target: number;
        teacher_allocated: number;
    };
};
