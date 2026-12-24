import { Link, router, usePage } from '@inertiajs/react';
import { Badge, NativeSelect } from '@eduksx/ui';
import { useId } from 'react';
import type { Planning } from '@/types/shared';

/** Schule und Schuljahr der Planung wählen (STF-F-25); die Wahl bleibt für die Sitzung. */
export default function PlanPicker({ planning }: { planning: Planning }) {
    const id = useId();
    const path = usePage().url.split('?')[0];
    if (planning.plan === null) {
        return null;
    }
    // Eine einzelne Person gehört zu einer Planung: beim Wechsel zurück zur Liste
    const target = path.startsWith('/planung/personen/')
        ? '/planung/personen'
        : path;

    return (
        <div className="flex flex-wrap items-center gap-2 text-sm print:hidden">
            <label htmlFor={id} className="text-muted-foreground">
                Planung
            </label>
            <NativeSelect
                id={id}
                className="w-auto max-w-full"
                value={planning.plan.id}
                onChange={(e) =>
                    router.visit(`${target}?planung=${e.target.value}`)
                }
            >
                {planning.choices.map(({ value, label }) => (
                    <option key={value} value={value}>
                        {label}
                    </option>
                ))}
            </NativeSelect>
            {planning.is_verified ? null : (
                <Link
                    href="/einstellungen/vorgaben"
                    title="Die kantonalen Werte dieses Schuljahrs sind noch nicht mit den Originaldokumenten verglichen."
                >
                    <Badge variant="warning">Vorgaben ungeprüft</Badge>
                </Link>
            )}
        </div>
    );
}
