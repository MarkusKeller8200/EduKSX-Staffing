import { Link, usePage } from '@inertiajs/react';
import { buttonClasses, EmptyState } from '@eduksx/ui';
import AppLayout from '@/layouts/app-layout';
import type { PageProps } from '@/types/shared';

/** Noch keine Planung oder keine Vorgaben für das Schuljahr. */
export default function NoPlan() {
    const { auth, planning } = usePage<PageProps>().props;
    const isMissingParameters = planning?.has_parameters === false;
    const canFix = auth?.can['parameters.write'];
    const target = isMissingParameters
        ? {
              href: '/einstellungen/vorgaben',
              label: 'Kantonale Vorgaben erfassen',
          }
        : {
              href: '/einstellungen/schuljahre',
              label: 'Schule und Planung anlegen',
          };

    return (
        <AppLayout title="Planung">
            <EmptyState
                title={
                    isMissingParameters
                        ? 'Für dieses Schuljahr fehlen die kantonalen Vorgaben'
                        : 'Noch keine Planung'
                }
                description={
                    canFix
                        ? 'Danach erscheinen hier Stellenplan, Klassen und Pensen.'
                        : 'Die Schulverwaltung legt sie an und weist Ihnen Ihre Schule zu.'
                }
                action={
                    canFix ? (
                        <Link href={target.href} className={buttonClasses({})}>
                            {target.label}
                        </Link>
                    ) : undefined
                }
            />
        </AppLayout>
    );
}
