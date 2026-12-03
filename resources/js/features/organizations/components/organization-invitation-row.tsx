import { Phone, RotateCw, X } from 'lucide-react';
import { IconButton } from '@/components/common/icon-button';
import { StatusBadge } from '@/components/data/status-badge';
import { useTranslation } from '@/hooks/use-translation';
import type { OrganizationInvitation } from '@/types';

type OrganizationInvitationRowProps = {
    invitation: OrganizationInvitation;
    canResend: boolean;
    canCancel: boolean;
    /** A resend of this invitation is in flight. */
    resending: boolean;
    onResend: (invitation: OrganizationInvitation) => void;
    onCancel: (invitation: OrganizationInvitation) => void;
};

/**
 * One pending invitation: the invitee's mobile number, the offered role, its
 * expiry, and the resend and cancel actions the server allows.
 */
export function OrganizationInvitationRow({
    invitation,
    canResend,
    canCancel,
    resending,
    onResend,
    onCancel,
}: OrganizationInvitationRowProps) {
    const { t, locale } = useTranslation();
    const dateFormat = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

    return (
        <li
            data-test="invitation-row"
            className="flex items-center justify-between gap-3 rounded-lg border p-3"
        >
            <div className="flex min-w-0 items-center gap-3">
                <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted">
                    <Phone
                        aria-hidden="true"
                        className="size-4 text-muted-foreground"
                    />
                </div>
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <span dir="ltr" className="font-medium tabular-nums">
                            {invitation.mobile}
                        </span>
                        {invitation.expired ? (
                            <StatusBadge tone="danger">
                                {t('Expired')}
                            </StatusBadge>
                        ) : null}
                    </div>
                    <div className="text-sm text-muted-foreground">
                        {invitation.role?.name ?? t('No role')}
                        {invitation.expiresAt ? (
                            <>
                                <span aria-hidden="true"> · </span>
                                {invitation.expired
                                    ? t('Expired on :date', {
                                          date: dateFormat.format(
                                              new Date(invitation.expiresAt),
                                          ),
                                      })
                                    : t('Expires on :date', {
                                          date: dateFormat.format(
                                              new Date(invitation.expiresAt),
                                          ),
                                      })}
                            </>
                        ) : null}
                    </div>
                </div>
            </div>

            <div className="flex shrink-0 items-center gap-1">
                {canResend ? (
                    <IconButton
                        icon={RotateCw}
                        label={t('Resend invitation to :mobile', {
                            mobile: invitation.mobile,
                        })}
                        data-test="invitation-resend-button"
                        disabled={resending}
                        aria-busy={resending || undefined}
                        onClick={() => onResend(invitation)}
                    />
                ) : null}

                {canCancel ? (
                    <IconButton
                        icon={X}
                        label={t('Cancel invitation for :mobile', {
                            mobile: invitation.mobile,
                        })}
                        data-test="invitation-cancel-button"
                        onClick={() => onCancel(invitation)}
                    />
                ) : null}
            </div>
        </li>
    );
}
