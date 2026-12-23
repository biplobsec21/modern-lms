import { Download, ExternalLink } from 'lucide-react';
import { FileState } from '@/features/resources/components/file-state';
import { formatFileSize } from '@/features/resources/lib/file-size';
import type { ResourceVersion } from '@/features/resources/types';
import { useTranslation } from '@/hooks/use-translation';
import { isWebAddress } from '@/lib/web-address';

export type VersionContentProps = {
    version: ResourceVersion;
    /**
     * The viewer is one of the people who may change the resource: they
     * are told why a file was refused.
     */
    canChange: boolean;
    /**
     * Say that a refused file can be superseded or deleted. Only for the
     * current version, and only to someone who may supersede.
     */
    supersedeHint?: boolean;
};

/**
 * What one version offers (RES-05, RES-07): a file to download once its
 * check has passed, or where that check stands; a link's address, which
 * opens in a new tab; nothing for a catalog reference, whose number its
 * card shows.
 *
 * The download is a plain link, not an Inertia one: the address is a
 * signed link to a route that sends the file as an attachment.
 */
export function VersionContent({
    version,
    canChange,
    supersedeHint = false,
}: VersionContentProps) {
    const { t, locale } = useTranslation();
    const { file, url } = version;

    if (file !== null) {
        return (
            <div className="grid gap-1 text-sm">
                <p className="flex flex-wrap items-baseline gap-x-2">
                    <span className="font-medium break-all">{file.name}</span>
                    <span className="tabular text-xs whitespace-nowrap text-muted-foreground">
                        {formatFileSize(file.size, locale)}
                    </span>
                </p>
                {file.state === 'clean' && file.downloadUrl !== null ? (
                    <a
                        href={file.downloadUrl}
                        aria-label={t('Download :name, version :number', {
                            name: file.name,
                            number: new Intl.NumberFormat(locale).format(
                                version.number,
                            ),
                        })}
                        data-test="version-download"
                        className="inline-flex min-h-6 w-fit items-center gap-1.5 font-medium text-accent-strong underline underline-offset-4"
                    >
                        <Download
                            aria-hidden="true"
                            className="size-3.5 shrink-0"
                        />
                        {t('Download')}
                    </a>
                ) : (
                    <FileState
                        state={file.state}
                        canChange={canChange}
                        supersedeHint={supersedeHint}
                    />
                )}
            </div>
        );
    }

    if (url !== null) {
        return isWebAddress(url) ? (
            <a
                href={url}
                target="_blank"
                rel="noopener noreferrer"
                data-test="resource-address"
                className="inline-flex min-h-6 w-fit max-w-full items-start gap-1.5 text-sm font-medium text-accent-strong underline underline-offset-4"
            >
                <ExternalLink
                    aria-hidden="true"
                    className="mt-1 size-3.5 shrink-0"
                />
                <span className="min-w-0 break-all">{url}</span>
                <span className="sr-only"> {t('(opens in a new tab)')}</span>
            </a>
        ) : (
            <span className="text-sm break-all" data-test="resource-address">
                {url}
            </span>
        );
    }

    return null;
}
