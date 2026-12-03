import { Link, usePage } from '@inertiajs/react';
import { Eye } from 'lucide-react';
import { useDateFormat } from '@/hooks/use-date-format';
import { useTranslation } from '@/hooks/use-translation';
import { index as supportIndex } from '@/routes/platform/support';

/**
 * Persistent notice while platform staff look at an organization under a
 * support grant (PRV-16). It cannot be dismissed: the person must always
 * see that the view is read-only and when it ends.
 */
export function SupportBanner() {
    const { supportVisit } = usePage().props;
    const { t } = useTranslation();
    const { dateTimeIn } = useDateFormat();

    if (!supportVisit) {
        return null;
    }

    const message = supportVisit.endsAt
        ? t('Read-only support view of :organization. Access ends :time.', {
              organization: supportVisit.organizationName,
              time: dateTimeIn(supportVisit.endsAt, supportVisit.timezone),
          })
        : t('Read-only support view of :organization.', {
              organization: supportVisit.organizationName,
          });

    return (
        <div
            role="status"
            data-test="support-banner"
            className="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-warning/40 bg-warning-soft px-4 py-2 text-sm text-warning sm:px-gutter"
        >
            <Eye aria-hidden="true" className="size-4 shrink-0" />
            <p className="min-w-0 flex-1 font-medium">{message}</p>
            <Link
                href={supportIndex()}
                className="font-semibold underline underline-offset-4"
            >
                {t('Leave support view')}
            </Link>
        </div>
    );
}
