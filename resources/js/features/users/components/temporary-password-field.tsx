import { Check, Copy, Eye, EyeOff, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { generateTemporaryPassword } from '@/features/users/lib/temporary-password';
import { useClipboard } from '@/hooks/use-clipboard';
import { useTranslation } from '@/hooks/use-translation';

export type TemporaryPasswordFieldProps = {
    /** Set by `<Field>`. */
    id?: string;
    /** Set by `<Field>`; defaults to `password`. */
    name?: string;
    /** Set by `<Field>`. */
    'aria-invalid'?: boolean;
    /** Set by `<Field>` (hint and error ids). */
    'aria-describedby'?: string;
    value: string;
    onChange: (value: string) => void;
};

/**
 * Temporary password control for administrators: generate, show/hide and
 * copy. The server never shows the password again, so the administrator has
 * to be able to read and copy it before submitting. Use it inside `<Field>`,
 * which supplies the label, hint and error.
 */
export function TemporaryPasswordField({
    id,
    name = 'password',
    'aria-invalid': ariaInvalid,
    'aria-describedby': ariaDescribedBy,
    value,
    onChange,
}: TemporaryPasswordFieldProps) {
    const { t } = useTranslation();
    const [visible, setVisible] = useState(false);
    const [copyState, setCopyState] = useState<'idle' | 'copied' | 'failed'>(
        'idle',
    );
    const [, copy] = useClipboard();

    const noteId = id ? `${id}-note` : undefined;
    const describedBy =
        [ariaDescribedBy, noteId].filter(Boolean).join(' ') || undefined;

    const change = (next: string) => {
        setCopyState('idle');
        onChange(next);
    };

    const generate = () => {
        change(generateTemporaryPassword());
        setVisible(true);
    };

    const copyPassword = async () => {
        const copied = await copy(value);

        setCopyState(copied ? 'copied' : 'failed');

        if (!copied) {
            setVisible(true);
        }
    };

    return (
        <div className="grid gap-1.5">
            <div className="flex flex-wrap items-center gap-2">
                <Input
                    id={id}
                    name={name}
                    type={visible ? 'text' : 'password'}
                    value={value}
                    onChange={(event) => change(event.target.value)}
                    required
                    autoComplete="new-password"
                    autoCapitalize="none"
                    autoCorrect="off"
                    spellCheck={false}
                    dir="ltr"
                    className="min-w-40 flex-1 font-mono"
                    aria-invalid={ariaInvalid}
                    aria-describedby={describedBy}
                />
                <div className="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label={
                            visible ? t('Hide password') : t('Show password')
                        }
                        aria-pressed={visible}
                        onClick={() => setVisible((current) => !current)}
                    >
                        {visible ? (
                            <EyeOff aria-hidden="true" />
                        ) : (
                            <Eye aria-hidden="true" />
                        )}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label={t('Copy password')}
                        disabled={value === ''}
                        onClick={() => void copyPassword()}
                    >
                        {copyState === 'copied' ? (
                            <Check aria-hidden="true" />
                        ) : (
                            <Copy aria-hidden="true" />
                        )}
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        aria-label={t('Generate a password')}
                        onClick={generate}
                    >
                        <RefreshCw aria-hidden="true" />
                        {t('Generate')}
                    </Button>
                </div>
            </div>
            <p
                role="status"
                className="text-xs text-muted-foreground empty:hidden"
            >
                {copyState === 'copied' ? t('Password copied') : null}
                {copyState === 'failed'
                    ? t(
                          'Could not copy the password. Select it and copy it yourself.',
                      )
                    : null}
            </p>
            <p id={noteId} className="text-xs text-muted-foreground">
                {t(
                    'Copy this password and give it to the user before you save. It is not shown again.',
                )}
            </p>
        </div>
    );
}
