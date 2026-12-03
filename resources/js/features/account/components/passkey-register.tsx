import { usePasskeyRegister } from '@laravel/passkeys/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import type { Translate } from '@/lib/i18n';

type PasskeyRegistrationProps = {
    onSuccess: () => void;
};

/** A suggested passkey name such as "Chrome on Mac", from the user agent. */
function suggestedName(t: Translate): string {
    const ua = navigator.userAgent;

    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    const os = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    if (browser && os) {
        return t(':browser on :os', { browser, os });
    }

    return browser ?? os ?? '';
}

/** "Add passkey" button that opens a small form to name and register one. */
export function PasskeyRegistration({ onSuccess }: PasskeyRegistrationProps) {
    const { t } = useTranslation();
    const [name, setName] = useState(() => suggestedName(t));
    const [showForm, setShowForm] = useState(false);
    const { register, isLoading, error, isSupported } = usePasskeyRegister({
        onSuccess: () => {
            setName('');
            setShowForm(false);
            onSuccess();
        },
    });

    const handleSubmit = async (event: FormEvent) => {
        event.preventDefault();

        if (!name.trim()) {
            return;
        }

        await register(name);
    };

    const handleCancel = () => {
        setShowForm(false);
        setName('');
    };

    if (!isSupported) {
        return (
            <p className="text-sm text-muted-foreground">
                {t('Passkeys are not supported in this browser.')}
            </p>
        );
    }

    if (!showForm) {
        return (
            <Button variant="outline" onClick={() => setShowForm(true)}>
                {t('Add passkey')}
            </Button>
        );
    }

    return (
        <form
            onSubmit={handleSubmit}
            className="space-y-4 rounded-lg border border-border bg-muted/50 p-4"
        >
            <Field
                id="passkey-name"
                label={t('Passkey name')}
                hint={t('A name helps you identify this passkey later.')}
                error={error ?? undefined}
            >
                <Input
                    type="text"
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    placeholder={t('e.g., MacBook Pro, iPhone')}
                    className="border-foreground/20"
                    autoFocus
                />
            </Field>

            <div className="flex gap-2">
                <SubmitButton processing={isLoading} disabled={!name.trim()}>
                    {t('Register passkey')}
                </SubmitButton>
                <Button type="button" variant="ghost" onClick={handleCancel}>
                    {t('Cancel')}
                </Button>
            </div>
        </form>
    );
}
