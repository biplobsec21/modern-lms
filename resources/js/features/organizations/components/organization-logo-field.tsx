import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { FileField } from '@/components/form/file-field';
import { UploadStatus } from '@/components/data/upload-status';
import type { PendingUpload } from '@/types/files';
import { OrganizationMark } from '@/features/organizations/components/organization-mark';
import { RemoveOrganizationLogoModal } from '@/features/organizations/components/remove-organization-logo-modal';
import { useLogoUploadPolling } from '@/features/organizations/hooks/use-logo-upload-polling';
import type { OrganizationLogo } from '@/features/organizations/types';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { store as storeLogo } from '@/routes/organization/logo';
import type { OrganizationSummary } from '@/types';

/** Must match the organization logo purpose (App\Domain\Files\FilePurpose). */
const ACCEPTED_TYPES = 'image/png,image/jpeg,image/webp';

type OrganizationLogoFieldProps = {
    organization: OrganizationSummary;
    logo: OrganizationLogo | null;
    /** The newest logo upload not in use yet (only sent to people who can update). */
    logoUpload: PendingUpload | null;
    canUpdate: boolean;
};

/**
 * The organization logo on the profile card (ORG-09): preview (or initials),
 * upload, remove, and where a new upload stands. A new logo is checked in the
 * background (SEC-08) and replaces the current one only when it is clean, so
 * the page polls while it is being checked. Its own form: the profile form
 * stays a plain PATCH.
 */
export function OrganizationLogoField({
    organization,
    logo,
    logoUpload,
    canUpdate,
}: OrganizationLogoFieldProps) {
    const { t } = useTranslation();
    const [hasFile, setHasFile] = useState(false);
    // Remounts the file input after an upload, which clears its file name.
    const [inputKey, setInputKey] = useState(0);
    const [confirmingRemove, setConfirmingRemove] = useState(false);

    useLogoUploadPolling(canUpdate ? logoUpload : null);

    return (
        <div className="flex items-start gap-4" data-test="organization-logo">
            <OrganizationMark
                organization={{
                    name: organization.name,
                    logoUrl: logo?.url ?? null,
                }}
                alt={t('Current logo')}
                className="size-16 rounded-lg border border-border text-lg"
            />

            <div className="grid min-w-0 flex-1 gap-2">
                {canUpdate ? (
                    <Form
                        {...storeLogo.form(organization.slug)}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        onSuccess={() => {
                            setHasFile(false);
                            setInputKey((key) => key + 1);
                        }}
                        onError={focusFirstError}
                        className="grid gap-2"
                    >
                        {({ errors, processing }) => (
                            <>
                                <FileField
                                    key={inputKey}
                                    name="logo"
                                    label={t('Logo')}
                                    error={errors.logo}
                                    hint={t('PNG, JPEG or WebP, up to 2 MB.')}
                                    accept={ACCEPTED_TYPES}
                                    required
                                    onFileChange={(file) =>
                                        setHasFile(file !== null)
                                    }
                                    inputTestId="organization-logo-input"
                                    className="max-w-sm"
                                />

                                <div className="flex flex-wrap items-center gap-2">
                                    <SubmitButton
                                        size="sm"
                                        variant="outline"
                                        processing={processing}
                                        disabled={!hasFile}
                                        data-test="organization-logo-upload-button"
                                    >
                                        {t('Upload logo')}
                                    </SubmitButton>

                                    {logo ? (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            className="text-danger hover:text-danger"
                                            data-test="organization-logo-remove-button"
                                            onClick={() =>
                                                setConfirmingRemove(true)
                                            }
                                        >
                                            {t('Remove logo')}
                                        </Button>
                                    ) : null}
                                </div>
                            </>
                        )}
                    </Form>
                ) : (
                    <p className="text-sm font-medium">{t('Logo')}</p>
                )}

                {canUpdate ? <UploadStatus upload={logoUpload} /> : null}
            </div>

            {canUpdate ? (
                <RemoveOrganizationLogoModal
                    organization={organization}
                    open={confirmingRemove}
                    onOpenChange={setConfirmingRemove}
                />
            ) : null}
        </div>
    );
}
