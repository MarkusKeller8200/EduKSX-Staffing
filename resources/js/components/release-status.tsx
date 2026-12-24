import { Badge } from '@eduksx/ui';
import type { Release } from '@/types/planning';

/** Stand der Freigabe einer Person, immer als Text (nie nur Farbe). */
export default function ReleaseStatus({ release }: { release?: Release }) {
    return (
        <span className="flex flex-wrap gap-1">
            {!release ? (
                <Badge variant="outline">Nicht freigegeben</Badge>
            ) : release.status === 'employed' ? (
                <Badge variant="success">Angestellt</Badge>
            ) : (
                <Badge variant="info">Freigegeben</Badge>
            )}
            {release?.comparison.is_changed ? (
                <Badge variant="warning">
                    {release.acknowledged_at
                        ? 'Geändert, quittiert'
                        : 'Seither geändert'}
                </Badge>
            ) : null}
        </span>
    );
}
