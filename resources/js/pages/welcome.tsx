import { Head } from '@inertiajs/react';
import { MainContent } from '@/components/a11y/main-content';
import { WelcomeArtworkPanel } from '@/features/welcome/components/welcome-artwork-panel';
import { WelcomeIntro } from '@/features/welcome/components/welcome-intro';
import { WelcomeNav } from '@/features/welcome/components/welcome-nav';
import { useTranslation } from '@/hooks/use-translation';

/** Public landing page (rendered without a layout, see `app.tsx`). */
export default function Welcome() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Welcome')} />
            <div className="flex min-h-screen flex-col items-center bg-[#FDFDFC] p-6 text-[#1b1b18] lg:justify-center lg:p-8 dark:bg-[#0a0a0a]">
                <WelcomeNav />
                <div className="flex w-full items-center justify-center opacity-100 transition-opacity duration-750 lg:grow starting:opacity-0">
                    <MainContent className="flex w-full max-w-[335px] flex-col-reverse lg:max-w-4xl lg:flex-row">
                        <WelcomeIntro />
                        <WelcomeArtworkPanel />
                    </MainContent>
                </div>
                <div className="hidden h-14.5 lg:block" />
            </div>
        </>
    );
}
