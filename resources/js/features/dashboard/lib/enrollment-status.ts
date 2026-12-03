import type { StatusTone } from '@/components/data/status-badge';
import type { EnrollmentStatus } from '@/features/dashboard/types';
import type { TranslationKey } from '@/lib/i18n';

export const enrollmentStatusTone: Record<EnrollmentStatus, StatusTone> = {
    active: 'success',
    pending: 'info',
    waitlisted: 'warning',
    withdrawn: 'danger',
};

export const enrollmentStatusLabel: Record<EnrollmentStatus, TranslationKey> = {
    active: 'Active',
    pending: 'Pending',
    waitlisted: 'Waitlisted',
    withdrawn: 'Withdrawn',
};
