import { Field } from '@/components/form/field';
import type { FieldProps } from '@/components/form/field';
import { FileInput } from '@/components/form/file-input';

export type FileFieldProps = Omit<FieldProps, 'children'> & {
    /** Accepted media types, e.g. "image/png,image/jpeg". */
    accept?: string;
    required?: boolean;
    disabled?: boolean;
    /** Called with the chosen file, or null when the choice is cleared. */
    onFileChange?: (file: File | null) => void;
    /** `data-test` hook for the input. */
    inputTestId?: string;
};

/**
 * A labelled file field: label, styled file input, the accepted types and
 * size limit as the hint, and the error. The server checks every upload
 * again, so `accept` only helps the file picker.
 *
 *     <FileField name="logo" label={t('Logo')} error={errors.logo}
 *         accept="image/png,image/jpeg" hint={t('PNG or JPEG, up to 2 MB.')} />
 */
export function FileField({
    accept,
    required,
    disabled,
    onFileChange,
    inputTestId,
    ...fieldProps
}: FileFieldProps) {
    return (
        <Field {...fieldProps}>
            <FileInput
                accept={accept}
                required={required}
                disabled={disabled}
                onFileChange={onFileChange}
                data-test={inputTestId}
            />
        </Field>
    );
}
