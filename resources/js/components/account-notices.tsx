import { Alert } from '@eduksx/ui';
import { day, localDate } from '@/lib/format';

export type AccountNotice = { id: string; occurred_at: string; text: string };

/** Jemand anderes hat das eigene Konto geändert. Der Hinweis bleibt 30 Tage und lässt sich nicht wegklicken. */
export default function AccountNotices({
    notices,
}: {
    notices: AccountNotice[];
}) {
    return notices.length > 0 ? (
        <Alert variant="warning" title="Ihr Konto wurde geändert">
            <ul className="list-disc pl-5">
                {notices.map(({ id, occurred_at, text }) => (
                    <li key={id}>
                        {day(localDate(occurred_at))}: {text}
                    </li>
                ))}
            </ul>
            <p className="mt-2">
                Haben Sie das nicht erwartet? Bitte fragen Sie sofort bei der
                Administration und der Schulverwaltung nach.
            </p>
        </Alert>
    ) : null;
}
