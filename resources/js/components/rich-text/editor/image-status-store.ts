import type {
    RichTextImages,
    RichTextImageState,
} from '@/components/rich-text/types';

/** Where one image stands, as the editor shows it. */
export type ImageEntry = {
    state: RichTextImageState;
    url: string | null;
    /** Still pending after the waiting time: the author can ask again. */
    stalled: boolean;
};

/** Asks the server where images stand; null when no answer could be had. */
export type ImageStatusLoader = (
    ids: string[],
) => Promise<RichTextImages | null>;

/** The status route takes at most this many ids at once. */
const IDS_PER_REQUEST = 30;

/** Stop asking about a pending image after two minutes. */
const GIVE_UP_AFTER = 120_000;

/** A fresh link that fails this soon after it was fetched is not retried. */
const REFRESH_AGAIN_AFTER = 30_000;

const key = (id: string) => id.toUpperCase();

/** Every 2 seconds at first, slowing to every 10. */
function delayAfter(elapsed: number): number {
    if (elapsed < 20_000) {
        return 2_000;
    }

    return elapsed < 60_000 ? 5_000 : 10_000;
}

/**
 * What the editor knows about the images of its document (CRS-06; openspec:
 * lesson-content, "Images that are not clean"). It starts from what the
 * page was given, asks the status route about images it does not know, and
 * keeps asking about images that are still being checked: every 2 seconds,
 * slowing to 10, and giving up after 2 minutes until the author asks again.
 *
 * It is a plain store, not React state: each image in the text subscribes
 * to its own entry, and nothing runs between `stop()` and `start()`.
 */
export class ImageStatusStore {
    private readonly entries = new Map<string, ImageEntry>();

    private readonly listeners = new Set<() => void>();

    /** How many images in the text show each file. */
    private readonly watched = new Map<string, number>();

    /** When each pending image started to be asked about. */
    private readonly since = new Map<string, number>();

    /** When a fresh link was last fetched for an image that failed to load. */
    private readonly refreshed = new Map<string, number>();

    /** Watched images nothing is known about yet. */
    private readonly unknown = new Set<string>();

    private loader: ImageStatusLoader = () => Promise.resolve(null);

    private active = false;

    private busy = false;

    private pollTimer: number | null = null;

    private lookupTimer: number | null = null;

    constructor(initial: RichTextImages) {
        for (const [id, image] of Object.entries(initial)) {
            this.entries.set(key(id), {
                state: image.state,
                url: image.url,
                stalled: false,
            });
        }
    }

    setLoader(loader: ImageStatusLoader): void {
        this.loader = loader;
    }

    /** Begin (or resume) asking the server. */
    start(): void {
        this.active = true;
        this.scheduleLookup();
        this.schedulePoll();
    }

    /** Stop every timer; called when the editor leaves the page. */
    stop(): void {
        this.active = false;

        if (this.pollTimer !== null) {
            window.clearTimeout(this.pollTimer);
            this.pollTimer = null;
        }

        if (this.lookupTimer !== null) {
            window.clearTimeout(this.lookupTimer);
            this.lookupTimer = null;
        }
    }

    subscribe = (listener: () => void): (() => void) => {
        this.listeners.add(listener);

        return () => {
            this.listeners.delete(listener);
        };
    };

    /** The entry for a file, or undefined while nothing is known. */
    get = (id: string): ImageEntry | undefined => this.entries.get(key(id));

    /**
     * An image in the text shows this file. Returns how to say that it no
     * longer does.
     */
    watch(id: string): () => void {
        const file = key(id);

        this.watched.set(file, (this.watched.get(file) ?? 0) + 1);

        if (this.entries.has(file)) {
            this.schedulePoll();
        } else {
            this.unknown.add(file);
            this.scheduleLookup();
        }

        return () => {
            const count = (this.watched.get(file) ?? 1) - 1;

            if (count > 0) {
                this.watched.set(file, count);
            } else {
                this.watched.delete(file);
            }
        };
    }

    /** Records the answer to an upload. */
    put(id: string, image: { state: RichTextImageState; url: string | null }) {
        this.apply({ [id]: image }, true);
        this.schedulePoll();
    }

    /** The author asks again about an image that stayed pending. */
    retry(id: string): void {
        const file = key(id);
        const entry = this.entries.get(file);

        if (!entry || entry.state !== 'pending') {
            return;
        }

        this.since.set(file, Date.now());
        this.entries.set(file, { ...entry, stalled: false });
        this.emit();
        void this.poll();
    }

    /**
     * An image did not load from this link, most likely because the link
     * expired: fetch a fresh one. A fresh link that fails as well means the
     * image cannot be shown.
     */
    async refresh(id: string, failedUrl: string): Promise<void> {
        const file = key(id);
        const entry = this.entries.get(file);

        if (!entry || entry.state !== 'ready' || entry.url !== failedUrl) {
            return;
        }

        const last = this.refreshed.get(file);

        if (last !== undefined && Date.now() - last < REFRESH_AGAIN_AFTER) {
            this.entries.set(file, {
                state: 'unavailable',
                url: null,
                stalled: false,
            });
            this.emit();

            return;
        }

        this.refreshed.set(file, Date.now());

        const answer = (await this.load([file]))?.[file];

        if (!answer || (answer.state === 'ready' && answer.url === failedUrl)) {
            this.apply({ [file]: { state: 'unavailable', url: null } }, true);
        } else {
            this.apply({ [file]: answer }, true);
        }

        this.schedulePoll();
    }

    private emit(): void {
        this.listeners.forEach((listener) => listener());
    }

    /**
     * Takes in answers from the server. A link that is already shown is
     * kept unless `replaceLinks` is set, so that an image does not reload
     * each time a new link for it arrives.
     */
    private apply(images: RichTextImages, replaceLinks = false): void {
        let changed = false;

        for (const [id, image] of Object.entries(images)) {
            const file = key(id);
            const previous = this.entries.get(file);

            if (image.state === 'pending') {
                if (!this.since.has(file)) {
                    this.since.set(file, Date.now());
                }
            } else {
                this.since.delete(file);
            }

            const keepLink =
                !replaceLinks &&
                previous?.state === 'ready' &&
                image.state === 'ready' &&
                previous.url !== null;

            const next: ImageEntry = {
                state: image.state,
                url: keepLink ? previous.url : image.url,
                stalled:
                    image.state === 'pending' && previous?.stalled === true,
            };

            if (
                !previous ||
                previous.state !== next.state ||
                previous.url !== next.url ||
                previous.stalled !== next.stalled
            ) {
                this.entries.set(file, next);
                changed = true;
            }
        }

        if (changed) {
            this.emit();
        }
    }

    /** One request per 30 ids; null when any of them could not be made. */
    private async load(ids: string[]): Promise<RichTextImages | null> {
        const images: RichTextImages = {};

        try {
            for (let at = 0; at < ids.length; at += IDS_PER_REQUEST) {
                const answer = await this.loader(
                    ids.slice(at, at + IDS_PER_REQUEST),
                );

                if (answer === null) {
                    return null;
                }

                Object.assign(images, answer);
            }
        } catch {
            return null;
        }

        return images;
    }

    /**
     * The pending images in the text that are still worth asking about, and
     * how long the newest of them has been waiting. Images that waited too
     * long are marked as stalled on the way.
     */
    private pollable(): { ids: string[]; elapsed: number } {
        const now = Date.now();
        const ids: string[] = [];
        let elapsed = Number.POSITIVE_INFINITY;
        let changed = false;

        for (const file of this.watched.keys()) {
            const entry = this.entries.get(file);

            if (!entry || entry.state !== 'pending' || entry.stalled) {
                continue;
            }

            const since = this.since.get(file) ?? now;

            this.since.set(file, since);

            if (now - since >= GIVE_UP_AFTER) {
                this.entries.set(file, { ...entry, stalled: true });
                changed = true;

                continue;
            }

            ids.push(file);
            elapsed = Math.min(elapsed, now - since);
        }

        if (changed) {
            this.emit();
        }

        return { ids, elapsed };
    }

    private schedulePoll(): void {
        if (!this.active || this.busy || this.pollTimer !== null) {
            return;
        }

        const { ids, elapsed } = this.pollable();

        if (ids.length === 0) {
            return;
        }

        this.pollTimer = window.setTimeout(() => {
            this.pollTimer = null;
            void this.poll();
        }, delayAfter(elapsed));
    }

    private async poll(): Promise<void> {
        if (!this.active || this.busy) {
            return;
        }

        const { ids } = this.pollable();

        if (ids.length === 0) {
            return;
        }

        this.busy = true;

        try {
            const answer = await this.load(ids);

            if (answer) {
                this.apply(answer);
            }
        } finally {
            this.busy = false;
        }

        this.schedulePoll();
    }

    /** Asks once about watched images nothing is known about. */
    private scheduleLookup(): void {
        if (
            !this.active ||
            this.lookupTimer !== null ||
            this.unknown.size === 0
        ) {
            return;
        }

        // On the next task, so that images that appear together (a pasted
        // passage, the first render) are asked about in one request.
        this.lookupTimer = window.setTimeout(() => {
            this.lookupTimer = null;
            void this.lookup();
        }, 0);
    }

    private async lookup(): Promise<void> {
        const ids = [...this.unknown];

        this.unknown.clear();

        const answer = (await this.load(ids)) ?? {};
        const images: RichTextImages = {};

        for (const file of ids) {
            // An id the server did not answer for stays "being checked"
            // with the offer to ask again.
            images[file] = answer[file] ?? { state: 'pending', url: null };
        }

        this.apply(images, true);

        let changed = false;

        for (const file of ids) {
            const entry = this.entries.get(file);

            if (entry && !(file in answer) && !entry.stalled) {
                this.entries.set(file, { ...entry, stalled: true });
                changed = true;
            }
        }

        if (changed) {
            this.emit();
        }

        this.schedulePoll();
    }
}
