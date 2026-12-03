import { LaravelWordmark } from '@/features/welcome/components/laravel-wordmark';
import { VersionArtwork } from '@/features/welcome/components/version-artwork';

/** The decorative panel beside the text: wordmark over the "13" artwork. */
export function WelcomeArtworkPanel() {
    return (
        <div className="relative -mb-px aspect-[335/364] w-full shrink-0 overflow-hidden rounded-t-lg bg-[#fff2f2] lg:mb-0 lg:-ml-px lg:aspect-auto lg:w-[438px] lg:rounded-t-none lg:rounded-r-lg dark:bg-[#1D0002]">
            <LaravelWordmark />
            <VersionArtwork />
            <div className="absolute inset-0 rounded-t-lg shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] lg:rounded-t-none lg:rounded-r-lg dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]" />
        </div>
    );
}
