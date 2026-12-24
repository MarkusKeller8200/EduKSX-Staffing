import { cn } from '@eduksx/ui';
import { signed } from '@/lib/format';

/** Saldo mit Vorzeichen; ein Minus steht zusätzlich als Text für Bildschirmleser. */
export default function Balance({
    value,
    unit,
}: {
    value: number;
    unit?: string;
}) {
    const isShort = value < -0.005;

    return (
        <span
            className={cn(
                isShort && 'font-semibold text-destructive-foreground',
            )}
        >
            {signed(value)}
            {unit ? ` ${unit}` : ''}
            {isShort ? <span className="sr-only"> (zu wenig)</span> : null}
        </span>
    );
}
