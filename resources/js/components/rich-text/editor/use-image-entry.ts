import { useEffect, useSyncExternalStore } from 'react';
import type {
    ImageEntry,
    ImageStatusStore,
} from '@/components/rich-text/editor/image-status-store';

const NOTHING = () => undefined;

const NO_STORE = () => () => {};

/**
 * Where the file of one image in the text stands, kept up to date. While
 * the image is in the text the store asks the server about it as needed;
 * that stops when the image is removed or the editor leaves the page.
 */
export function useImageEntry(
    store: ImageStatusStore | undefined,
    file: string,
): ImageEntry | undefined {
    const entry = useSyncExternalStore(
        store ? store.subscribe : NO_STORE,
        store ? () => store.get(file) : NOTHING,
        NOTHING,
    );

    useEffect(() => store?.watch(file), [store, file]);

    return entry;
}
