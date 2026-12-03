import { ExternalLink } from '@/features/welcome/components/external-link';
import { WelcomeResourceItem } from '@/features/welcome/components/welcome-resource-item';
import { useTranslation } from '@/hooks/use-translation';

/** The text panel: page heading, suggested resources and the deploy link. */
export function WelcomeIntro() {
    const { t } = useTranslation();

    return (
        <div className="flex-1 rounded-br-lg rounded-bl-lg bg-white p-6 pb-12 text-[13px] leading-[20px] shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] lg:rounded-tl-lg lg:rounded-br-none lg:p-20 dark:bg-[#161615] dark:text-[#EDEDEC] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]">
            <h1 className="mb-1 font-medium">{t("Let's get started")}</h1>
            <p className="mb-2 text-[#706f6c] dark:text-[#A1A09A]">
                {t('Laravel has an incredibly rich ecosystem.')}
                <br />
                {t('We suggest starting with the following.')}
            </p>
            <ul className="mb-4 flex flex-col lg:mb-6">
                <WelcomeResourceItem
                    href="https://laravel.com/docs"
                    label={t('Read the documentation')}
                    position="first"
                />
                <WelcomeResourceItem
                    href="https://laracasts.com"
                    label={t('Watch video tutorials at Laracasts')}
                    position="last"
                />
            </ul>
            <ul className="flex gap-3 text-sm leading-normal">
                <li>
                    <ExternalLink
                        href="https://cloud.laravel.com"
                        className="inline-block rounded-sm border border-black bg-[#1b1b18] px-5 py-1.5 text-sm leading-normal text-white hover:border-black hover:bg-black dark:border-[#eeeeec] dark:bg-[#eeeeec] dark:text-[#1C1C1A] dark:hover:border-white dark:hover:bg-white"
                    >
                        {t('Deploy now')}
                    </ExternalLink>
                </li>
            </ul>
        </div>
    );
}
