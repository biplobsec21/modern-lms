import type { Translate } from '@/lib/i18n';

/**
 * Turns a password rules string in the HTML `passwordrules` syntax (for
 * example `minlength: 12; required: lower; required: upper; required: digit;`)
 * into sentences a person can read.
 */
export function describePasswordRules(rules: string, t: Translate): string[] {
    const requirements: string[] = [];

    for (const rule of rules.split(';')) {
        const [name, value] = rule.split(':').map((part) => part.trim());

        if (name === 'minlength' && value) {
            requirements.push(
                t('At least :count characters', { count: value }),
            );
        } else if (name === 'maxlength' && value) {
            requirements.push(t('At most :count characters', { count: value }));
        } else if (name === 'required' && value === 'lower') {
            requirements.push(t('A lowercase letter'));
        } else if (name === 'required' && value === 'upper') {
            requirements.push(t('An uppercase letter'));
        } else if (name === 'required' && value === 'digit') {
            requirements.push(t('A number'));
        } else if (name === 'required' && value === 'special') {
            requirements.push(t('A symbol'));
        }
    }

    return requirements;
}
