import { Form } from '@inertiajs/react';
import { Heading } from '@/components/common/heading';
import { Field } from '@/components/form/field';
import { SubmitButton } from '@/components/form/submit-button';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import { focusFirstError } from '@/lib/focus-first-error';
import { update } from '@/routes/teams';
import type { Team } from '@/types';

type TeamNameFormProps = {
    team: Team;
};

/** "Team settings" section: renames the team. */
export function TeamNameForm({ team }: TeamNameFormProps) {
    const { t } = useTranslation();

    return (
        <section className="space-y-6">
            <Heading
                variant="small"
                title={t('Team settings')}
                description={t('Update your team name and settings')}
            />

            <Form
                {...update.form(team.slug)}
                className="space-y-6"
                onError={focusFirstError}
            >
                {({ errors, processing }) => (
                    <>
                        <Field
                            name="name"
                            label={t('Team name')}
                            error={errors.name}
                        >
                            <Input
                                data-test="team-name-input"
                                defaultValue={team.name}
                                required
                            />
                        </Field>

                        <div className="flex items-center gap-4">
                            <SubmitButton
                                data-test="team-save-button"
                                processing={processing}
                            >
                                {t('Save')}
                            </SubmitButton>
                        </div>
                    </>
                )}
            </Form>
        </section>
    );
}
