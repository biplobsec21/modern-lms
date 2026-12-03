import type { Translate, TranslationKey } from '@/lib/i18n';

/*
 * The server sends team role labels in English only (`TeamRole::label()`), so the
 * known roles are translated here. An unknown role falls back to the label
 * the server sent.
 */
const roleKeys: Partial<Record<string, TranslationKey>> = {
    owner: 'Owner',
    admin: 'Admin',
    member: 'Member',
};

export function roleLabel(
    t: Translate,
    role: string,
    fallback: string,
): string {
    const key = roleKeys[role];

    return key ? t(key) : fallback;
}
