import type { ComponentProps } from 'react';
import { NativeSelect } from '@/components/form/native-select';
import type { Person, ProgramDetails } from '@/features/programs/types';
import { useTranslation } from '@/hooks/use-translation';

export type ProgramOwnerSelectProps = Omit<
    ComponentProps<typeof NativeSelect>,
    'children' | 'defaultValue' | 'value'
> & {
    /** Active members who can manage programs (`options.owners`). */
    owners: Person[];
    /** Public id of the signed-in user. */
    me: string;
    /** The program being edited; leave out when creating one. */
    program?: Pick<ProgramDetails, 'owner'>;
};

/**
 * Who owns the program. The empty choice lets the server decide: the
 * signed-in user for a new program ("Me"), and no change for an existing
 * one. An existing program offers the empty choice only when its owner
 * cannot be chosen from the list (no current owner, or one who can no
 * longer manage programs). Use it inside `<Field>`.
 */
export function ProgramOwnerSelect({
    owners,
    me,
    program,
    ...props
}: ProgramOwnerSelectProps) {
    const { t } = useTranslation();

    if (!program) {
        return (
            <NativeSelect defaultValue="" {...props}>
                <option value="">{t('Me')}</option>
                {owners
                    .filter((owner) => owner.id !== me)
                    .map((owner) => (
                        <option key={owner.id} value={owner.id}>
                            {owner.name}
                        </option>
                    ))}
            </NativeSelect>
        );
    }

    const current = program.owner;
    const selectable =
        current !== null && owners.some((owner) => owner.id === current.id);

    return (
        <NativeSelect defaultValue={selectable ? current.id : ''} {...props}>
            {selectable ? null : (
                <option value="">
                    {current ? current.name : t('No current owner')}
                </option>
            )}
            {owners.map((owner) => (
                <option key={owner.id} value={owner.id}>
                    {owner.name}
                </option>
            ))}
        </NativeSelect>
    );
}
